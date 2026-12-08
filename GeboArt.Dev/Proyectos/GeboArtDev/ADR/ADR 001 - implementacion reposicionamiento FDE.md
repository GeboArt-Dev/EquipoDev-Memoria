---
tipo: adr
proyecto: GeboArtDev
numero: 001
estado: propuesto-pendiente-aprobacion-del-dueno
fecha: 2026-11-29
autor: architect
tags: [GeboArtDev, adr]
---
> **Cancelado / reemplazado por ADR 002** ([[ADR 002 - tema WordPress FDE]], 2026-11-30, por la [[Decision - tema WordPress Stitch 2026-11-30]]). El mu-plugin `gad-fde-bridge` no se sube. Este documento queda solo como referencia de hallazgos técnicos.

# ADR 001 - Implementación del reposicionamiento FDE en geboartdev.com

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]]
Insumos: [[Contexto - 2026-11-28 - inventario sitio para reposicionamiento FDE]] · [[Decision - aprobacion copy y diseno FDE 2026-11-28]] (VINCULANTE) · [[Decision - aprobacion estrategia FDE 2026-11-28]] (VINCULANTE) · [[Copy - sitio FDE]] (en curso) · [[UX - rediseno sitio FDE]] (solo estructura, accesibilidad y rendimiento)

**Diagnóstico.** El reposicionamiento se puede hacer sin tocar el tema ni instalar dependencias. Elementor 3.30 ya expone `_elementor_data` en la REST con control de permisos. Solo faltan tres piezas: escribir las metas de Yoast, regenerar el CSS y el contenido plano de Elementor, y purgar la caché de páginas atec. Para eso basta un mu-plugin temporal de unas 120 líneas que se retira al terminar.

Convenciones de rutas (sin letras de unidad):
- `<repo>` es la raíz del repositorio local del sitio, la carpeta `GeboArtDev.com`.
- `<workspace>` es su carpeta padre. En la máquina del dueño `<workspace>/backups/geboartdev/<fecha>/` equivale a la carpeta de respaldos que propuso.
- `<vault>` es `$OBSIDIAN_VAULT_PATH`.

---

## 0. Pre-flight y grounding

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas Baseline antes que JS de terceros; LCP < 2,5 s; INP < 150 ms). Ninguna alternativa de este ADR coincide con un patrón invalidado. HV-FE-001 se aplica en la sección 3 (FAQ con `<details>` nativo y cero JS nuevo).
- [Seguro] El proyecto no tiene ADR previos, así que este es el **ADR 001**.
- [Seguro] El repo no tiene `CLAUDE.md` de proyecto con un stack declarado. El stack vigente es el del inventario y el código: WordPress con Hello Elementor 3.5.2 (sin child theme), Elementor 3.30.0 **Free** (no hay `elementor-pro` en `wp-content/plugins`), Header-Footer Elementor (HFE), Essential Addons Lite, ElementsKit Lite, Yoast SEO Free, Jetpack, atec-cache-apcu y Chatway.
- La decisión del dueño es vinculante:
  - se mantienen el diseño actual y el Kit de Elementor;
  - la marca es solo "GeboArt.Dev";
  - primero se trabaja en borradores y no se publica nada sin su OK;
  - el blog y WP Automatic no se tocan;
  - los precios son SEO 700, SEM 600 y WEBSAFE 650.

### 0.1 Hallazgos verificados en el código local (cambian la premisa del inventario)

| # | Hallazgo | Evidencia | Certeza |
|---|---|---|---|
| H1 | Elementor ≥ 3.27 registra `_elementor_data`, `_elementor_edit_mode`, `_elementor_template_type` y `_elementor_page_settings` con `show_in_rest` (contexto `edit`) y un `auth_callback` que exige `is_editable_by_current_user()`, en todos los tipos de contenido que soportan `elementor`. **No hace falta un mu-plugin para escribir `_elementor_data`.** | `wp-content/plugins/elementor/modules/wp-rest/classes/elementor-post-meta.php`, registrado en `rest_api_init` sin condición | [Seguro] en el código del repo. [Probable] en producción: el inventario pudo leer `meta._elementor_data` con `context=edit`, y eso solo ocurre si la meta está registrada |
| H2 | `_elementor_version`, `_yoast_wpseo_title` y `_yoast_wpseo_metadesc` **no** están registradas en la REST. Yoast no registra ninguna meta (`register_meta` no aparece en `wordpress-seo/src`). | grep | [Seguro] |
| H3 | Al escribir la meta en bruto no se regeneran `_elementor_css`, `_elementor_element_cache` (caché de HTML renderizado), `_elementor_page_assets` ni `post_content` (texto plano). Elementor sí lo hace en `Document::save_elements()` con `Plugin::$instance->db->save_plain_text()`. | `core/base/document.php` líneas 1354-1394; `includes/db.php` línea 225 | [Seguro] |
| H4 | La caché de páginas de atec (APCu) solo se invalida automáticamente con hooks de wp-admin (`is_real_admin`). Las escrituras por REST **no la purgan**. Los usuarios con sesión iniciada la saltan (`X-Cache: SKIP:LOGGED_IN`), así que la vista previa del dueño siempre está fresca. | `atec-cache-apcu.php` líneas 30-113; `includes/atec-wpca-pcache.php` línea 32 | [Seguro] |
| H5 | El servidor es LiteSpeed: `.htaccess` tiene el bloque `LSCACHE` con `CacheLookup on`, aunque el plugin LiteSpeed Cache no está en el repo. Puede haber caché de servidor residual. | `<repo>/.htaccess` líneas 2-30 | [Seguro] el bloque existe; [Probable] que no cachee HTML sin el plugin |
| H6 | La regla Softaculous "bot protection" redirige a `http://no.access/` todo User-Agent que contenga `python-requests`, `extract`, `grab`, `harvest` o `miner`. **Un script Python con `requests` por defecto queda bloqueado.** | `<repo>/.htaccess` líneas 91-95 | [Seguro] |
| H7 | La plantilla HFE (`elementor-hf`) se registra **sin** `show_in_rest`, con `edit_post => manage_options`. `elementor_library` sí está en la REST, pero Elementor la bloquea a quien no tiene `manage_options` con `rest_authorization_required_code()`, que devuelve **401 solo si la petición no está autenticada** (403 si lo está). | `header-footer-elementor/admin/class-hfe-admin.php` líneas 451-478; `elementor/includes/template-library/sources/local.php` línea 1762 | [Seguro] el código; [Probable] que el 401 del inventario viniera de peticiones sin credenciales o de un usuario no reconocido. Se verifica en T0 |
| H8 | No existe `wp-content/mu-plugins/` en el repo. No hay Jetpack Boost ni WP Super Cache: Jetpack no tiene caché de páginas que purgar. | Glob | [Seguro] en el repo; [Probable] en producción |
| H9 | La regla `.env` de `.gitignore` está **sin commitear** (git status: `M .gitignore`). Funciona en local, pero no se propaga a otros clones. | git status | [Seguro] |
| H10 | `.htaccess` no bloquea `.env`. Si alguna vía de despliegue copiara `<repo>` al servidor, el `.env` quedaría público. | `.htaccess` líneas 86-90 | [Seguro] la regla falta; [Especulando] sobre el mecanismo de despliegue, que es desconocido |

---

## 1. Contexto

Este ADR implementa en el sitio en vivo el copy aprobado ([[Copy - sitio FDE]]) sobre el diseño actual:

| Página | ID | Alcance |
|---|---|---|
| Portada | 168 | Hero con frase ancla y UVP, problema, qué es un FDE, 3 pilares, 4 paquetes FDE, bloque secundario SEO/SEM/WEBSAFE, proceso en 5 pasos, para quién, FAQ y CTA final. Erratas 1, 2, 4, 5 y 7-14 |
| Servicios | 560 | 4 paquetes, servicios secundarios con precios vigentes y **mensajes de WhatsApp corregidos**. Se retira "ISO 27001" |
| Sobre mí | 420 | Bio en primera persona **sin nombre propio** (decisión 3). Se retiran las barras de porcentaje y el widget HTML del timeline con `body{}` |
| Contratar | 254 | Auditoría de Producción, "Qué pasa después" y otras vías |
| Página nueva | — | `/forward-deployed-engineer/` |
| Global | — | Metas Yoast de las 5 páginas, menú 5, eslogan del sitio y corrección de los mensajes de WhatsApp en todas las fuentes |

Fuera de alcance: el blog (página 5730 y las 2712 entradas), WP Automatic, el Kit de Elementor (globales y "Estilo del tema"), los archivos del tema y la paleta y tipografía del UX.

---

## 2. Decisión

### 2.1 Resumen

1. **Vía de escritura recomendada: REST nativa más un mu-plugin puente temporal** (`gad-fde-bridge.php`).
   - `_elementor_data`, `_elementor_page_settings`, `_elementor_edit_mode` y `_elementor_template_type` se escriben con la REST nativa de Elementor (H1).
   - El mu-plugin cubre solo lo que falta:
     - registra `_yoast_wpseo_title`, `_yoast_wpseo_metadesc` y `_elementor_version` para administradores;
     - expone `POST /gad-fde/v1/refresh/{id}`, que regenera el CSS, la caché de elementos, `post_content` y el indexable de Yoast, y purga atec, la caché de objetos y LiteSpeed;
     - opcionalmente, y desactivado por defecto, expone las plantillas HFE.
   - Lleva fecha de caducidad incorporada y se retira al cerrar el ADR.
2. **Todo se construye en borradores** (duplicados en `draft`) y se revisa con la vista previa autenticada.
3. **Publicación por "swap en sitio"**: el contenido aprobado se copia sobre la página original. Se conservan **id, slug, URL, metas Yoast históricas, enlaces del menú e historial**. Antes se crea una instantánea interna `[RESPALDO pre-FDE]`.
4. **Edición del JSON con un script local en Node.js ≥ 20, sin dependencias.** Trabaja con manifiestos de operaciones por id de widget y clona secciones existentes para heredar el estilo.
5. **Respaldos fuera del repo y del vault**, en `<workspace>/backups/geboartdev/<fecha>/`, con checksums SHA-256. Antes de la ventana de publicación se hace además un respaldo completo del hosting.

### 2.2 Diagrama del flujo

```mermaid
flowchart TD
  A[T0 Pre-checks solo lectura] --> B{G0 Dueño aprueba ADR<br/>e instalación del mu-plugin}
  B -->|OK| C[T1 Subir mu-plugin<br/>verificar /status]
  C --> D[T3 Backup completo + Lighthouse antes]
  D --> E[T4 Prueba de ida y vuelta<br/>en borrador desechable]
  E --> F[T5 Duplicar 168, 560, 420, 254 en draft<br/>+ página FDE nueva]
  F --> G[T6 Manifiestos → edit-elementor.mjs<br/>validar → escribir borradores → refresh]
  G --> H[T7 Metas Yoast en borradores + a11y]
  H --> I[T8 QA sobre vista previa]
  I --> J{G1 Dueño aprueba<br/>cada vista previa}
  J -->|Cambios| G
  J -->|OK| K{G2 Ventana de publicación<br/>backup de hosting}
  K --> L[T9 Instantánea RESPALDO → swap en sitio<br/>→ publicar FDE → menú → eslogan → refresh/purga]
  L --> M[T10 QA post-publicación + Lighthouse después]
  M -->|Falla| R[Rollback §5]
  M -->|OK| N{G3 Retirar mu-plugin<br/>revocar contraseña de aplicación}
```

### 2.3 Archivos a crear o modificar

| Artefacto | Ubicación | Responsable | ¿Va al repo? |
|---|---|---|---|
| `gad-fde-bridge.php` (mu-plugin temporal) | Servidor: `wp-content/mu-plugins/`. Fuente de referencia: sección 6.3 de este ADR | backend-dev | **No.** Se sube por SFTP o el gestor de archivos del hosting y se borra al terminar. No entra en la rama Production, para que no se despliegue de forma permanente |
| Herramientas `fde-sync` (`lib.mjs`, `backup.mjs`, `clone-draft.mjs`, `edit-elementor.mjs`, `scan-whatsapp.mjs`, `swap.mjs`, `restore.mjs`, `menu.mjs`) | `<workspace>/tools/geboartdev-fde/` | backend-dev (cliente HTTP, respaldo y restauración), frontend-dev (edición y escaneo) | **No.** Fuera de `<repo>`, porque `<repo>` es la raíz web y cualquier archivo ahí podría acabar publicado |
| Manifiestos de edición `manifests/<id>-<slug>.json` | `<workspace>/tools/geboartdev-fde/manifests/` | frontend-dev | No |
| Respaldos | `<workspace>/backups/geboartdev/<YYYY-MM-DD>/` | backend-dev | No (contienen datos de contacto) |
| `.env` | `<repo>/.env` (ignorado) | dueño | Nunca |
| `.gitignore` (commit de la regla `.env`) | `<repo>` | backend-dev, con el OK del dueño | Sí |
| Nota de QA | `<vault>/GeboArt.Dev/Proyectos/GeboArtDev/QA/QA - implementacion reposicionamiento FDE.md` | qa-engineer | Vault |
| Índice de respaldos (rutas y checksums, sin contenido) | `<vault>/.../GeboArtDev/Contexto/Contexto - respaldos FDE <fecha>.md` | backend-dev | Vault |

---

## 3. Stack visual y UI

| Eje | Decisión | Justificación |
|---|---|---|
| **Librería de componentes UI** | **Widgets ya presentes en las páginas actuales** (Elementor Free: Heading, Text Editor, Button, Icon Box, Image Box, Icon List y los de EA Lite o ElementsKit Lite que ya se usan). Las secciones nuevas se crean **clonando secciones existentes**. No se introduce FlyonUI, DaisyUI, Shadcn ni ninguna otra librería | La decisión vinculante mantiene el diseño actual. Clonar hereda `__globals__`, tipografías, colores, espaciados y clases del Kit sin tocarlo |
| **Iconografía** | La biblioteca que ya usan los widgets del sitio (Font Awesome Free, incluida en Elementor). No se habilita la subida de SVG | Cero peso nuevo; la subida de SVG sin filtrar contradice el pilar "Segura" |
| **Gráficos** | Ninguno | El sitio no muestra KPIs. La regla de honestidad prohíbe publicar métricas no verificadas |
| **Layout shell** | Se conservan Hello Elementor y el header y footer HFE actuales. **No aplican** la sidebar fija, el selector dark/light ni el Bento Grid | Es un sitio de marketing con diseño aprobado. Un selector de tema exigiría JS y CSS globales nuevos y cambiaría el diseño, contra la decisión 2 |
| **Primitivas nativas (HV-FE-001)** | FAQ con `<details>`/`<summary>`. Si el experimento *Flexbox Container* está activo, se usa el acordeón anidado de Elementor Free, que renderiza `<details>`. Si no, se usa un Text Editor con el marcado `<details>` nativo. Sin animaciones de entrada nuevas, sin carruseles y sin popups | Cero JS adicional y teclado y lector de pantalla nativos |
| **Hero** | El "efecto C++" actual se **reutiliza como estilo** para el terminal ilustrativo del copy (`tests: passed · security: 0 critical · deploy: ok`), con la etiqueta visible "Ejemplo ilustrativo" | Conserva el ADN visual actual (decisión 2) y aplica el copy aprobado |
| **Autorización de dependencias** | **Ninguna dependencia nueva** (ni plugins ni paquetes npm en el sitio). El único artefacto nuevo es el mu-plugin temporal de la sección 6.3. Las herramientas locales usan solo la librería estándar de Node ≥ 20 (`fetch`, `crypto`, `fs`) | Gasto $0 y superficie mínima |

Mejoras permitidas por la decisión 2, que frontend-dev aplica solo **dentro de los borradores**: jerarquía (un H1 por página, sin saltos), espaciado, contraste AA usando los **colores globales existentes** del Kit con la combinación que cumpla, textos de enlace descriptivos y la corrección del widget HTML del timeline (se elimina el `body{}`).

---

## 4. Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| **mu-plugin que vuelva a registrar `_elementor_data`** | Innecesario y conflictivo: Elementor ya lo registra (H1). Registrarlo dos veces sustituiría el `auth_callback` de Elementor |
| **WP-CLI por SSH** como vía principal | [Probable] es un hosting compartido Softaculous con SSH sin confirmar. Obligaría a subir el JSON al servidor (con datos personales en `/tmp`) y a escapar el JSON en la shell, y no deja el rastro reproducible del pipeline local. **Se mantiene como plan B** si la REST o el WAF bloquean las escrituras (riesgo R3): `wp eval-file` con un script que llama a `Document::save()`, más `wp elementor flush-css` |
| **Publicar el borrador y cambiar `page_on_front` o el slug** | Cambia el id: se pierden las metas Yoast, los `object_id` del menú, los enlaces internos, el historial de Jetpack Stats y las señales de SEO. Además exige redirecciones |
| **Better Search Replace** (ya instalado) | Reemplaza por toda la base de datos sin entender el JSON escapado de Elementor (`\/`, `á`). Podría tocar las 2712 entradas del blog |
| **Edición manual completa en el editor de Elementor** | No es auditable, no da un diff de textos y tiene mayor riesgo de error en decenas de cambios. **Se permite solo** para ajustes visuales finos en los borradores. Después, el script vuelve a leer la página y genera el diff |
| **Script en Python con `requests`** | El User-Agent `python-requests` está bloqueado por `.htaccess` (H6). Node 20 da `fetch` nativo sin dependencias, y el ecosistema ya usa `.mjs` |
| **Plugin "Code Snippets" o similar para el puente** | Es una dependencia nueva y permanente, con más superficie que un mu-plugin de un solo archivo con caducidad |

---

## 5. Estrategia de borradores, vista previa, swap y rollback

### 5.1 Duplicados en borrador

Para cada página P en {168, 560, 420, 254}, `clone-draft.mjs` hace lo siguiente:
1. `GET /wp/v2/pages/P?context=edit` y guarda el resultado en el respaldo del día (tiene que existir antes; si no, aborta).
2. `POST /wp/v2/pages` con:
   - `status: "draft"`;
   - `title: "[FDE borrador] <título>"`;
   - `slug: "fde-borrador-<slug>"`;
   - `template` (equivale a `_wp_page_template`) y `content.raw` copiados del original;
   - `meta`: `_elementor_data`, `_elementor_page_settings`, `_elementor_edit_mode` y `_elementor_template_type` (REST nativa), más `_elementor_version` (mu-plugin).
3. `POST /gad-fde/v1/refresh/{draftId}` con `purge:false`.
4. Comprueba que el SHA-256 de `_elementor_data` del borrador es igual al del original.
5. Registra `{original, draft}` en `<workspace>/tools/geboartdev-fde/state/drafts.json`.

**Página nueva `/forward-deployed-engineer/`:**
- se crea como borrador clonando el `_elementor_data` de la **página 560**, que tiene tarjetas, títulos y CTA reutilizables;
- después se transforma con un manifiesto;
- el slug final se fija desde el borrador, porque WordPress no lo reserva hasta publicar y no hay conflicto.

### 5.2 Vista previa

- URL: `https://geboartdev.com/?page_id=<draftId>&preview=true`. Exige sesión iniciada: el dueño entra en wp-admin y abre los enlaces.
- La caché atec no aplica a usuarios con sesión (H4).
- Elementor genera el CSS del borrador con `refresh`.
- Limitación [Seguro]: el borrador de la portada se ve como página interior. Las anclas del menú (`/#servicios`) apuntan a la portada en vivo, no al borrador. QA valida las anclas por id (sección 9).
- Los borradores no aparecen en sitemaps, búsqueda ni feeds, y no los indexa Jetpack Search.

### 5.3 Swap seguro al publicar (recomendado: actualizar la original en sitio)

Lo ejecuta `swap.mjs --page P` dentro de la ventana G2:
1. **Control de deriva:** compara el `modified_gmt` actual de P con el del respaldo. Si cambió (alguien la editó), aborta, rehace el respaldo y vuelve a generar el diff.
2. **Instantánea interna:** clona P en un borrador `[RESPALDO pre-FDE] <título>` con slug `fde-respaldo-<slug>`. Es una segunda capa de rollback dentro de WordPress.
3. `POST /wp/v2/pages/P` con `meta` (los 4 campos de Elementor del borrador aprobado, `_yoast_wpseo_title` y `_yoast_wpseo_metadesc`), `template` y `content`. **No se envían `slug`, `status`, `parent` ni `date`.** Se conservan id, slug, URL, `menu_order` y la fecha de publicación.
4. `POST /gad-fde/v1/refresh/P` con `purge:true`, que regenera el CSS, `post_content` y el indexable de Yoast, y purga.
5. Verifica que el SHA-256 de `_elementor_data` de P es igual al del borrador aprobado y que `yoast_head_json.title` y `.description` coinciden con lo esperado.
6. El borrador de trabajo pasa a la papelera **después** de QA post-publicación. Las instantáneas `[RESPALDO pre-FDE]` se conservan 30 días.

Para la **página nueva**: `POST /wp/v2/pages/{id}` con `status:"publish"` y slug `forward-deployed-engineer`, y después `refresh`.

Orden de publicación recomendado, de menor a mayor exposición: 254 → 420 → 560 → página FDE → 168 → menú → eslogan.

### 5.4 Respaldo

`backup.mjs --date YYYY-MM-DD` escribe en `<workspace>/backups/geboartdev/<YYYY-MM-DD>/`:

```
manifest.json                      # fecha, URL, versión de Elementor, usuario (solo el rol), lista de archivos + sha256
pages/<id>-<slug>.json             # GET /wp/v2/pages/<id>?context=edit completo (title.raw, content.raw, slug, status, template, modified_gmt, meta, yoast_head_json)
pages/<id>-<slug>.elementor_data.raw.txt   # cadena exacta de _elementor_data (restauración byte a byte)
pages/<id>-<slug>.elementor_data.pretty.json  # solo para diff humano
menus/menu-5-items.json, menus/menu-6-items.json   # GET /wp/v2/menu-items?menus=N&context=edit&per_page=100
settings.json                      # GET /wp/v2/settings (title, description, page_on_front)
html/<slug>.html                   # HTML anónimo de cada URL pública (para el escaneo de WhatsApp y el diff visual)
lighthouse/before/*.json           # baseline
```

- Páginas respaldadas: **las 9 publicadas** (aunque solo se editen 4, porque la 5730 sirve de testigo del blog), más el Kit activo (`elementor_library`, id de la opción `elementor_active_kit`) si la REST lo permite, como testigo de "Kit sin cambios".
- Los respaldos se hacen con el mu-plugin **ya instalado**, para que incluyan las metas Yoast.
- Antes de G2 el dueño hace además un **respaldo completo del hosting** (Softaculous o cPanel: archivos y base de datos). No cuesta nada.
- Al vault solo va una nota índice con rutas relativas a `<workspace>` y checksums, nunca el contenido.

### 5.5 Restauración (rollback)

`restore.mjs --date <fecha> --page <id> [--dry-run]`:
1. Con `--dry-run`, muestra el diff de textos entre la página actual y el respaldo, y no escribe nada.
2. `POST /wp/v2/pages/<id>` con `meta` (`_elementor_data` leído de `.raw.txt`, `_elementor_page_settings`, `_elementor_edit_mode`, `_elementor_template_type`, `_yoast_wpseo_title` y `_yoast_wpseo_metadesc`), `title`, `content` y `template` del respaldo.
3. `POST /gad-fde/v1/refresh/<id>` con `purge:true`.
4. Verifica el SHA-256 contra `manifest.json`. Si no coincide, sale con código ≠ 0 y alerta.
5. Menú: `menu.mjs restore --date <fecha>` actualiza cada ítem del respaldo, borra los ítems creados después y recrea los borrados.
6. Eslogan: `POST /wp/v2/settings {description}` desde `settings.json`.
7. Comprobación anónima: `curl -I` sin query string y sin sesión. Se espera `X-Cache: MISS` y después `HIT` con el contenido restaurado.

Si la REST no está disponible (mu-plugin retirado o REST caída):
- Capa 2: copiar en wp-admin la instantánea `[RESPALDO pre-FDE]` con el editor de Elementor (Exportar/Importar plantilla) o volver a subir el mu-plugin.
- Capa 3: restaurar el respaldo del hosting (lo decide el dueño).

Objetivo de RTO: ≤ 15 min por página con la capa 1.

---

## 6. Vía de escritura y contratos

### 6.1 Comparativa

| Opción | Escribe `_elementor_data` | Metas Yoast | CSS y caché | Requisitos | Veredicto |
|---|---|---|---|---|---|
| A. Solo REST nativa | Sí (H1) | No | No (H3, H4) | Contraseña de aplicación de administrador | Insuficiente |
| **B. REST nativa + mu-plugin puente** | Sí | Sí | Sí, con `refresh` | Subir 1 archivo una vez (SFTP o gestor de archivos) | **Recomendada** |
| C. WP-CLI | Sí | Sí | Sí (`wp elementor flush-css`) | SSH (sin confirmar) | Plan B |
| D. Editor manual | Sí | Sí (metabox de Yoast) | Sí (Herramientas > Regenerar CSS) | Ninguno | Solo para ajustes finos o si no hay acceso a archivos. En ese caso el dueño fija las metas Yoast a mano y purga desde la barra de administración de atec |

### 6.2 Endpoints nativos usados (todos con autenticación Basic y contraseña de aplicación de **administrador**)

| Método | Ruta | Uso | Request (resumen) | Respuesta esperada | Errores tipados |
|---|---|---|---|---|---|
| GET | `/wp/v2/users/me?context=edit` | T0: confirmar el rol | — | `200 {roles:["administrator"]}` | `401 rest_not_logged_in` (credenciales) |
| GET | `/wp/v2/pages/{id}?context=edit` | Respaldo y lectura | — | `200` página con `meta` | `401`, `403 rest_forbidden_context`, `404 rest_post_invalid_id` |
| POST | `/wp/v2/pages` | Crear un borrador | ver el esquema `DraftCreate` | `201` página | `400 rest_invalid_param` (meta o plantilla), `403 rest_cannot_create`, `403 rest_cannot_update` (meta sin permiso) |
| POST | `/wp/v2/pages/{id}` | Escribir en el borrador, hacer el swap o restaurar | ver el esquema `PageUpdate` | `200` página | `400`, `403 rest_cannot_edit`, `404`, `403`/`406` del WAF (riesgo R3) |
| GET / POST | `/wp/v2/menu-items?menus=5&context=edit` · `/wp/v2/menu-items/{id}` | Menú | `{title, url}` o `{type:"post_type", object:"page", object_id, menu_order, menus:5, status:"publish"}` | `200`/`201` | `403 rest_cannot_manage_menus` (falta `edit_theme_options`) |
| POST | `/wp/v2/settings` | Eslogan | `{description}` | `200` | `403 rest_forbidden` |

Esquema `DraftCreate` (contrato):

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "gad-fde/draft-create.v1",
  "type": "object",
  "required": ["status", "title", "slug", "meta"],
  "additionalProperties": false,
  "properties": {
    "status": { "const": "draft" },
    "title": { "type": "string", "pattern": "^\\[FDE borrador\\] .+" },
    "slug": { "type": "string", "pattern": "^fde-(borrador|respaldo)-[a-z0-9-]+$|^forward-deployed-engineer$" },
    "template": { "type": "string" },
    "content": { "type": "string" },
    "meta": {
      "type": "object",
      "required": ["_elementor_data", "_elementor_edit_mode", "_elementor_template_type"],
      "properties": {
        "_elementor_data": { "type": "string", "minLength": 2, "description": "JSON serializado; debe ser un array al parsearlo" },
        "_elementor_edit_mode": { "const": "builder" },
        "_elementor_template_type": { "const": "wp-page" },
        "_elementor_page_settings": { "type": "object" },
        "_elementor_version": { "type": "string", "pattern": "^\\d+\\.\\d+\\.\\d+$" },
        "_yoast_wpseo_title": { "type": "string", "maxLength": 70 },
        "_yoast_wpseo_metadesc": { "type": "string", "maxLength": 160 }
      }
    }
  }
}
```

`PageUpdate` tiene las mismas `meta` (todas opcionales) más `title`, `content` y `template`. **Prohibido** enviar `slug`, `status`, `parent` o `date` en el swap. La única excepción es publicar la página nueva.

### 6.3 mu-plugin `gad-fde-bridge.php` (código exacto)

Responsable: backend-dev. Instalación: crear `wp-content/mu-plugins/` en el servidor si no existe y subir este único archivo. No requiere activación.

```php
<?php
/**
 * Plugin Name: GAD FDE Bridge (temporal, ADR 001)
 * Description: Puente REST temporal para el reposicionamiento FDE. Solo administradores. Retirar al cerrar el ADR 001.
 * Version: 0.1.0
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

// Caducidad: pasada esta fecha (UTC) el plugin no registra nada aunque siga en el servidor.
const GAD_FDE_EXPIRES_UTC = '2027-01-31';
// Exponer plantillas HFE (header/footer) en la REST. Solo se activa con aprobación del dueño (ver 8.2).
const GAD_FDE_EXPOSE_HFE = false;

if ( gmdate( 'Y-m-d' ) > GAD_FDE_EXPIRES_UTC ) {
	return;
}

function gad_fde_can_edit( $post_id ) {
	return current_user_can( 'manage_options' ) && current_user_can( 'edit_post', (int) $post_id );
}

// 1) Metas que Elementor y Yoast no exponen en la REST.
add_action( 'init', function () {
	foreach ( array( '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_elementor_version' ) as $key ) {
		register_post_meta( 'page', $key, array(
			'type'              => 'string',
			'single'            => true,
			'sanitize_callback' => 'sanitize_text_field',
			'show_in_rest'      => array( 'schema' => array( 'type' => 'string', 'context' => array( 'edit' ) ) ),
			'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
				return gad_fde_can_edit( $post_id );
			},
		) );
	}
} );

// 2) Exposición opcional de plantillas HFE (desactivada por defecto).
add_filter( 'register_post_type_args', function ( $args, $post_type ) {
	if ( GAD_FDE_EXPOSE_HFE && 'elementor-hf' === $post_type ) {
		$args['show_in_rest'] = true;
		$args['rest_base']    = 'elementor-hf';
	}
	return $args;
}, 10, 2 );

add_filter( 'rest_pre_dispatch', function ( $result, $server, $request ) {
	if ( GAD_FDE_EXPOSE_HFE && 0 === strpos( $request->get_route(), '/wp/v2/elementor-hf' ) && ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'rest_forbidden', 'Solo administradores.', array( 'status' => rest_authorization_required_code() ) );
	}
	return $result;
}, 10, 3 );

// 3) Endpoints.
add_action( 'rest_api_init', function () {
	register_rest_route( 'gad-fde/v1', '/status', array(
		'methods'             => 'GET',
		'permission_callback' => function () { return current_user_can( 'manage_options' ); },
		'callback'            => function () {
			return array(
				'plugin'      => 'gad-fde-bridge',
				'version'     => '0.1.0',
				'expires_utc' => GAD_FDE_EXPIRES_UTC,
				'elementor'   => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : null,
				'hfe_exposed' => GAD_FDE_EXPOSE_HFE,
			);
		},
	) );

	register_rest_route( 'gad-fde/v1', '/refresh/(?P<id>\d+)', array(
		'methods'             => 'POST',
		'permission_callback' => function ( WP_REST_Request $request ) { return gad_fde_can_edit( $request['id'] ); },
		'args'                => array(
			'id'    => array( 'type' => 'integer', 'required' => true, 'minimum' => 1 ),
			'purge' => array( 'type' => 'boolean', 'default' => true ),
		),
		'callback'            => 'gad_fde_refresh',
	) );
} );

function gad_fde_refresh( WP_REST_Request $request ) {
	$id   = (int) $request['id'];
	$post = get_post( $id );
	if ( ! $post || ! in_array( $post->post_type, array( 'page', 'elementor-hf' ), true ) ) {
		return new WP_Error( 'gad_fde_not_found', 'Contenido no encontrado.', array( 'status' => 404 ) );
	}
	if ( ! defined( 'ELEMENTOR_VERSION' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return new WP_Error( 'gad_fde_elementor_inactive', 'Elementor no está activo.', array( 'status' => 503 ) );
	}
	if ( ! is_array( json_decode( (string) get_post_meta( $id, '_elementor_data', true ), true ) ) ) {
		return new WP_Error( 'gad_fde_invalid_elementor_data', '_elementor_data no es JSON válido.', array( 'status' => 422 ) );
	}

	foreach ( array( '_elementor_css', '_elementor_element_cache', '_elementor_page_assets' ) as $key ) {
		delete_post_meta( $id, $key );
	}
	update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
	// Regenera post_content (texto plano) con wp_update_post, que dispara wp_insert_post y reconstruye el indexable de Yoast.
	\Elementor\Plugin::$instance->db->save_plain_text( $id );
	$css = \Elementor\Core\Files\CSS\Post::create( $id );
	$css->update();

	$purged   = $request['purge'] ? gad_fde_purge( $id ) : array();
	$response = rest_ensure_response( array(
		'id'                => $id,
		'status'            => get_post_status( $id ),
		'elementor_version' => ELEMENTOR_VERSION,
		'css_status'        => $css->get_meta( 'status' ),
		'css_url'           => $css->get_url(),
		'purged'            => $purged,
		'modified_gmt'      => get_post_field( 'post_modified_gmt', $id ),
	) );
	if ( $request['purge'] ) {
		$response->header( 'X-LiteSpeed-Purge', '*' ); // Inocuo si el servidor no es LiteSpeed.
	}
	return $response;
}

function gad_fde_purge( $id ) {
	$done = array();
	clean_post_cache( $id );
	$done[] = 'wp-object-cache:post';

	$tools = WP_PLUGIN_DIR . '/atec-cache-apcu/includes/atec-wpca-pcache-tools.php';
	if ( function_exists( 'apcu_enabled' ) && apcu_enabled() && class_exists( '\ATEC\WPCA' ) ) {
		if ( ! class_exists( '\ATEC_WPCA\Tools' ) && is_readable( $tools ) ) {
			require_once $tools;
		}
		if ( class_exists( '\ATEC_WPCA\Tools' ) ) {
			\ATEC_WPCA\Tools::delete_page_cache_all();
			$done[] = 'atec-page-cache:all';
		}
	}
	if ( has_action( 'litespeed_purge_all' ) ) {
		do_action( 'litespeed_purge_all' );
		$done[] = 'litespeed-plugin:all';
	}
	$done[] = 'litespeed-header:*';
	return $done;
}
```

Notas del contrato:
- La purga de atec es **total** a propósito. El sufijo de la portada en la clave APCu no está verificado, y regenerar la caché de un sitio de este tamaño es barato.
- [Seguro] Jetpack no tiene caché de páginas en este stack (H8). Su CDN de imágenes no sirve el CSS de Elementor, que además se versiona con `?ver=`. **No hace falta ninguna acción de Jetpack**; solo se comprueba que Jetpack Search refleje los cambios en 24 h (sincronización automática).
- Regeneración global (solo si cambia algo compartido, lo que este ADR no prevé): wp-admin > Elementor > Herramientas > "Regenerar archivos y datos", que equivale a `files_manager->clear_cache()`. No se expone por REST para no invalidar el CSS de todo el sitio, incluido el blog.

Contrato de `/gad-fde/v1/refresh/{id}`:

| Campo | Valor |
|---|---|
| Método y ruta | `POST /wp-json/gad-fde/v1/refresh/{id}` |
| Request | `{ "purge": boolean }` (por defecto `true`) |
| Response 200 | `{ "id": int, "status": "draft"\|"publish", "elementor_version": "3.30.0", "css_status": "file"\|"inline"\|"empty", "css_url": string, "purged": string[], "modified_gmt": string }` |
| Errores | `401 rest_not_logged_in` · `403 rest_forbidden` (no es administrador o no puede editar) · `404 gad_fde_not_found` · `422 gad_fde_invalid_elementor_data` · `503 gad_fde_elementor_inactive` |

`GET /wp-json/gad-fde/v1/status` devuelve `200 {plugin, version, expires_utc, elementor, hfe_exposed}`, o `403` si el usuario no es administrador.

### 6.4 Retirada del mu-plugin (G3)

1. Borrar `wp-content/mu-plugins/gad-fde-bridge.php` en el servidor (SFTP o gestor de archivos).
2. Verificar que `GET /wp-json/gad-fde/v1/status` devuelve `404 rest_no_route` y que `GET /wp/v2/pages/168?context=edit` ya no lista `_yoast_wpseo_title` en `meta`. Los valores siguen en la base de datos y Yoast los usa con normalidad.
3. Revocar la contraseña de aplicación `fde-adr-001` (Usuarios > Perfil > Contraseñas de aplicación).
4. Anotar la fecha de retirada en la nota de QA. Si se olvida, la caducidad del 2027-01-31 lo desactiva igualmente.

---

## 7. Edición del JSON de Elementor

### 7.1 Herramienta `edit-elementor.mjs` (Node ≥ 20, sin dependencias)

Flujo: `pull` (GET del borrador) → `apply <manifiesto>` en memoria → **validaciones** → `report` (diff) → `push` (POST al borrador) → `refresh`. Por defecto se ejecuta en modo `--dry-run`. Hace falta `--write` para escribir, y el script **rechaza escribir en ids que no figuren en `state/drafts.json`**: las originales solo se tocan con `swap.mjs`.

Contrato del manifiesto:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "gad-fde/edit-manifest.v1",
  "type": "object",
  "required": ["source_page", "draft_page", "base_sha256", "operations"],
  "properties": {
    "source_page": { "type": "integer" },
    "draft_page": { "type": "integer" },
    "base_sha256": { "type": "string", "pattern": "^[a-f0-9]{64}$" },
    "operations": {
      "type": "array",
      "items": {
        "oneOf": [
          { "type": "object", "required": ["op", "id", "path", "expect", "value"],
            "properties": { "op": { "const": "set" }, "id": { "type": "string", "pattern": "^[a-z0-9]{6,8}$" },
              "path": { "type": "string", "description": "ruta dentro de settings, p. ej. title, editor, text, link.url, icon_list.2.text" },
              "expect": { "type": "string", "description": "texto actual exacto; si no coincide, la operación falla (protege contra la deriva)" },
              "value": { "type": "string" } } },
          { "type": "object", "required": ["op", "source", "after", "alias"],
            "properties": { "op": { "const": "clone" }, "source": { "type": "string" }, "after": { "type": "string" },
              "alias": { "type": "string" }, "anchor": { "type": "string", "pattern": "^[a-z0-9-]+$" },
              "set": { "type": "array", "items": { "type": "object", "required": ["of", "path", "value"],
                "properties": { "of": { "type": "string", "description": "id ORIGINAL del descendiente clonado" }, "path": { "type": "string" }, "value": { "type": "string" } } } },
              "drop": { "type": "array", "items": { "type": "string" }, "description": "ids originales de descendientes que no se copian" } } },
          { "type": "object", "required": ["op", "id", "reason"],
            "properties": { "op": { "const": "remove" }, "id": { "type": "string" }, "reason": { "type": "string", "minLength": 5 } } },
          { "type": "object", "required": ["op", "id", "after"],
            "properties": { "op": { "const": "move" }, "id": { "type": "string" }, "after": { "type": "string" } } }
        ]
      }
    }
  }
}
```

Reglas de `clone`:
- copia en profundidad la sección o contenedor `source` (con `settings`, `__globals__` y `_css_classes`) y regenera **todos** los ids descendientes con 7 caracteres hexadecimales únicos en el documento;
- aplica los `set` resolviendo `of` contra el mapa id original → id nuevo;
- fija `settings._element_id = anchor` si se indica;
- lo inserta después de `after`.

Así las secciones nuevas (Problema, Qué es un FDE, Pilares, Proceso, Para quién y FAQ) heredan el estilo de las secciones actuales más parecidas.

### 7.2 Validaciones bloqueantes (exit ≠ 0 si alguna falla)

1. **JSON válido:** `JSON.parse` correcto, la raíz es un array y la serialización de ida y vuelta es estable.
2. **Estructura:** cada nodo tiene `id`, `elType` ∈ {section, column, container, widget} y `settings` como objeto. Los `widget` tienen `widgetType`, y las `column` solo cuelgan de una `section`.
3. **Ids:**
   - (a) no hay ids duplicados;
   - (b) `ids(original) − ids(resultado)` = exactamente los ids de las operaciones `remove` (y sus descendientes). **Ningún id se pierde sin una operación explícita**;
   - (c) los ids nuevos solo vienen de `clone`.
4. **Deriva:** el SHA-256 del `_elementor_data` actual del borrador coincide con `base_sha256`, y cada `set.expect` coincide con el texto actual.
5. **Marcadores y marca** (en todas las cadenas, decodificando entidades y URLs). Bloquean: `\[PENDIENTE`, `PENDIENTE DUEÑO`, `Arturo`, `ISO 27001`, `Lorem`, `​`, `SErvicios` y `gebaort`. Solo avisan: `nosotros|Nuestro|usted`.
6. **Precios:** cada enlace de WhatsApp de la sección 10 decodificado contiene el precio de su servicio (SEO → `US$700`, SEM → `US$600`, WEBSAFE → `US$650`), igual al precio visible del widget hermano. Nunca aparecen `US$600` asociado a SEO, `US$500` ni `US$350`.
7. **Anclas:** existen `_element_id` para todas las anclas que use el menú 5 después del cambio (`inicio` y `servicios` como mínimo).
8. **Accesibilidad estructural:** un solo `header_size: h1` por página y sin saltos de nivel en los Heading; ningún botón con el texto "Leer más" a secas.
9. **HTML de los Text Editor:** etiquetas equilibradas y sin `<script>`, `<style>` ni `style=` con selectores globales. El widget `html` del timeline queda eliminado.

### 7.3 Diff de textos

`report/<id>-<fecha>.md` (en `<workspace>/tools/geboartdev-fde/report/`) incluye:
- una tabla `id | widgetType | path | antes | después`, con el texto plano sin HTML;
- los ids eliminados y su motivo;
- los ids creados y su clon de origen;
- un recuento de operaciones.

Se adjunta a la nota de QA y lo revisa el dueño junto con la vista previa (G1).

### 7.4 Credenciales

- `lib.mjs` se ejecuta con `node --env-file=<repo>/.env` y lee `WP_URL`, `WP_USER` y `WP_APP_PASSWORD`. La contraseña nunca va como argumento de línea de comandos, porque quedaría en el historial y en la lista de procesos.
- La cabecera `Authorization` se construye en memoria. **Ni la contraseña ni la cabecera se imprimen.** Los errores pasan por un `redact()` que sustituye ambos valores por `***`, y no se registran las cabeceras de las peticiones.
- Respaldos y reportes no guardan nunca el `.env` ni las cabeceras.
- User-Agent fijo y genérico `gad-fde-sync/1.0`, que evita la regla H6 y no incluye datos personales.
- Si recibe un `401`, se detiene en el **primer** fallo: no hay reintentos, para no disparar el bloqueo de Loginizer.
- La contraseña de aplicación se llama `fde-adr-001`, es de un usuario **administrador** y se revoca en G3.
- Antes de cada ejecución: `git check-ignore <repo>/.env` debe devolver la ruta. Si no, aborta.

---

## 8. SEO, menú, header y WhatsApp

### 8.1 Yoast y redirecciones

- Las metas `_yoast_wpseo_title` y `_yoast_wpseo_metadesc` se escriben en los **borradores** (T7) y se copian a la original en el swap. `refresh` reconstruye el indexable: Yoast lo hace en `wp_insert_post` (`indexable-post-watcher.php` línea 133), que en una petición REST se dispara **antes** de guardar las metas. Por eso `save_plain_text()` hace un segundo `wp_update_post`.
- Verificación: `GET /wp/v2/pages/{id}` → `yoast_head_json.title` y `.description`.
- Formato del título: un título personalizado de Yoast **sustituye** a la plantilla. Para conservar el sufijo actual se guarda como `<título> %%sep%% %%sitename%%`. [Seguro, aritmética] El de la portada (51 caracteres) con el sufijo " - GeboArt.Dev" llega a 65 y supera los 60: el copywriter o el dueño deciden si se guarda sin sufijo.
- **Bloqueo de copy:** el meta title y la description de Sobre mí contienen "Arturo Bueno" y contradicen la decisión 3. El copywriter debe reescribirlos antes de T7, y el validador 7.2.5 los rechazaría de todos modos.
- **Redirecciones:**
  - No se cambia ningún slug existente (168 `inicio`, 560 `servicios`, 420 `sobre-mi`, 254 `contratar`), así que **no hacen falta redirecciones**.
  - La página `/forward-deployed-engineer/` es una URL nueva y no las necesita.
  - Los slugs temporales `fde-borrador-*` y `fde-respaldo-*` nunca se publican.
  - Si el dueño decide renombrar algún slug, Yoast Free no gestiona redirecciones. Se añade un `Redirect 301 /antiguo/ /nuevo/` en `.htaccess` **antes** de `# BEGIN WordPress` (requiere acceso a archivos y el OK del dueño), y se actualizan el menú y los enlaces internos con el manifiesto.
  - No se usa `_wp_old_slug` para páginas: [Especulando] no garantiza la redirección en páginas jerárquicas.

### 8.2 Menú 5 y header y footer HFE

- **Menú 5:**
  - Se respalda en `menus/menu-5-items.json` y se modifica con `menu.mjs` a través de `/wp/v2/menu-items`.
  - Los cambios en el menú **son en vivo al instante** (no hay borrador de menús), así que solo se aplican en la ventana G2, después del swap de la portada.
  - `menu.mjs` exige `--confirm` y vuelve a comprobar con un GET el estado anterior.
  - La REST no dispara la purga automática de atec (H4), así que después se llama a `refresh` sobre la 168 con `purge:true`.
- **Propuesta de menú** (requiere el OK del dueño en G1):
  - Inicio (`/#inicio`)
  - Forward Deployed Engineer (página nueva)
  - Servicios (página 560, en lugar de `/#servicios`)
  - Proyectos (2063)
  - Sobre mí (420, con tilde, en lugar de `/#sobre-mi`)
  - Blog (5730, sin cambios)
  - Solicitar Auditoría (254, sustituye a "Contratar")
  - `[gtranslate]` (sin cambios)
  - El menú Footer (6) no cambia.
- **Plantillas HFE** (header y footer, que se aplican a todo el sitio, incluido el blog):
  - Fase 1: **no se tocan**. El header refleja el menú 5, si confirma que su widget de navegación usa ese menú (T0: los `menu-item-<id>` del HTML de la portada coinciden con los ids de `/wp/v2/menu-items?menus=5`).
  - Si el header o el footer tienen textos que contradicen el copy (marca, nombre propio, "Contratar" en un botón, el eslogan antiguo), hay dos opciones con el OK del dueño:
    - **(a) Recomendada:** se cambia `GAD_FDE_EXPOSE_HFE` a `true`, se respalda la plantilla con `GET /wp/v2/elementor-hf/{id}?context=edit` y se edita con el mismo pipeline. Como no hay borrador de plantilla activa, se edita directamente en la ventana G2 con el rollback de la sección 5.5.
    - **(b)** El dueño o frontend-dev la edita en el editor de Elementor después de exportar la plantilla (Exportar → JSON en la carpeta del respaldo).
  - Las dos opciones requieren respaldo y verificar el blog después.
- **Eslogan:** `POST /wp/v2/settings {description:"Ingeniero responsable de producción para software hecho con IA."}` en G2. Afecta al título de la portada y a los feeds, así que requiere el OK del dueño.

### 8.3 Mensajes de WhatsApp con precios incorrectos

Posibles fuentes, en orden de probabilidad:

| Fuente | Dónde vive | Cómo se detecta | Cómo se corrige | Responsable |
|---|---|---|---|---|
| Botones "OBTENER" y "COTIZAR" de Servicios (560), y quizá de la portada (168) | `_elementor_data` → `settings.link.url` de widgets button, icon-box o image-box (`https://wa.me/<n>?text=…`, `https://api.whatsapp.com/send?phone=…&text=…`, `whatsapp://send?text=…`) | `scan-whatsapp.mjs` recorre todas las cadenas del JSON de las 9 páginas | Operación `set` sobre `link.url` en el **borrador**. Se decodifica `text` con `decodeURIComponent` (convirtiendo `+` en espacio), se sustituye **solo el importe y el nombre del servicio** (SEO US$600 → US$700/mes; SEM US$500 → US$600/mes; "Mantenimiento US$350" → "WEBSAFE US$650/mes"), se vuelve a codificar con `encodeURIComponent` y se valida con la regla 7.2.6 | frontend-dev |
| Header o footer HFE, o el botón flotante de Elementor (`e-floating-buttons`) | Plantillas fuera de la REST | `scan-whatsapp.mjs --html` busca en el HTML anónimo de las 9 URL y de 3 entradas del blog | Según la sección 8.2 (a) o (b) | frontend-dev, con el OK del dueño |
| Chatway (canal WhatsApp del widget) | Panel SaaS de Chatway; WordPress solo guarda el token | Prueba manual: abrir la burbuja y pulsar WhatsApp | Editar el mensaje en el panel de Chatway | **Dueño** (no hay credenciales de Chatway en el equipo) |
| Enlace corto `wa.me/message/CLY74P3LTSI7B1` (CTA "CONTRATAR" de la portada) | Mensaje predefinido en WhatsApp Business (Herramientas para la empresa > Enlace corto) | Abrir el enlace desde un móvil | Editarlo en la app si menciona precios | **Dueño** |

Pendiente de confirmación del dueño ([[Copy - sitio FDE]] errata 18): si el SEM es "/mes". Mientras no se confirme, el mensaje usa el mismo literal que el precio visible aprobado.

---

## 9. Seguridad

- **Autenticación:** Basic con contraseña de aplicación por HTTPS. `.htaccess` ya propaga `HTTP_AUTHORIZATION`.
- **Autorización:**
  - las metas Yoast y `_elementor_version` y los endpoints `gad-fde/v1` exigen `manage_options` y `edit_post`;
  - las metas nativas de Elementor exigen `is_editable_by_current_user()`;
  - los menús y los ajustes exigen `edit_theme_options` y `manage_options`;
  - las metas nuevas solo se exponen en el contexto `edit`, no en el público.
- **Validación de entradas:**
  - en el servidor, `sanitize_text_field` en las metas, el esquema de argumentos en `refresh` y el JSON válido de `_elementor_data`;
  - en el cliente, las validaciones de la sección 7.2 antes de cualquier POST.
- **Secretos:** solo en `<repo>/.env` (ignorado) con redacción en los logs (7.4). Acciones con el OK del dueño:
  - commitear la regla `.env` de `.gitignore` (H9);
  - añadir a `.htaccess` del servidor una regla que deniegue `^\.env` como defensa en profundidad (H10).
- **Superficie temporal:** el mu-plugin tiene caducidad, se retira en G3 y la contraseña de aplicación se revoca. La exposición de HFE está desactivada por defecto.
- **Gobernanza nivel 3 (compuertas humanas):** G0 (instalación del mu-plugin y escrituras en borradores), G1 (vista previa), G2 (swap, menú, eslogan y HFE, que son mutaciones en vivo) y G3 (retirada). Gasto: $0.

---

## 10. Plan de implementación

Las tareas se ejecutan en orden. Cada una termina con evidencia en la nota de QA.

| # | Tarea | Responsable | Depende de | Hecho cuando |
|---|---|---|---|---|
| T0 | **Pre-checks de solo lectura:**<br>- `users/me` tiene el rol administrator;<br>- versión de Elementor en producción ≥ 3.27 (meta `generator` del HTML o `/gad-fde/v1/status` después de T1);<br>- experimentos *Flexbox Container* y *Nested Elements* (wp-admin);<br>- cabeceras `X-Cache` y `x-litespeed-cache` en la portada anónima;<br>- tipo de GTranslate (widget JS o proxy);<br>- método de acceso a archivos (SFTP, gestor de archivos o SSH) y disponibilidad de WP-CLI;<br>- el header HFE usa el menú 5;<br>- ¿el `401` de `elementor_library` persiste autenticado? | backend-dev | ADR aprobado (G0) | Tabla de resultados en la nota de QA. Si el usuario no es administrador, **se detiene** y se pide al dueño una contraseña de aplicación de administrador |
| T1 | Subir `gad-fde-bridge.php`. Verificar `/status` (200 como administrador; 401/403 anónimo) y que `meta._yoast_wpseo_title` aparece en `pages/168?context=edit` | backend-dev (o el dueño si solo él tiene acceso a archivos) | G0, T0 | Evidencia de las 3 respuestas |
| T2 | Herramientas `fde-sync`: `lib.mjs` (env, User-Agent, redacción, parada en 401), `backup.mjs`, `restore.mjs`, `clone-draft.mjs`, `swap.mjs`, `menu.mjs` | backend-dev | T1 | Pruebas unitarias de `redact()`, del cálculo de SHA-256 y del parser de manifiestos |
| T3 | Respaldo completo del día + Lighthouse **antes** (móvil y escritorio) de `/`, `/servicios/`, `/sobre-mi/`, `/contratar/` y 1 entrada del blog | backend-dev (respaldo), qa-engineer (Lighthouse) | T2 | `manifest.json` con checksums e informes en `lighthouse/before/` |
| T4 | **Prueba de ida y vuelta** en un borrador desechable (clon de la 254):<br>- escribir `_elementor_data` con un cambio mínimo;<br>- releer y comparar el SHA-256;<br>- llamar a `refresh`;<br>- comprobar que no hay 403 ni 406 del WAF;<br>- mandar el borrador a la papelera | backend-dev | T3 | Si falla, se activa el plan B (WP-CLI) o la vía D, y se avisa al dueño |
| T5 | `clone-draft.mjs` de 168, 560, 420 y 254 + borrador de `/forward-deployed-engineer/` (clon de la 560) | frontend-dev | T4 | 5 borradores con el SHA-256 igual al de su origen |
| T6 | `scan-whatsapp.mjs` (JSON + HTML) → inventario de enlaces. Manifiestos por página a partir del copy aprobado:<br>- `set` por id de widget;<br>- `clone` de secciones para Problema, FDE, Pilares, Proceso, Para quién y FAQ;<br>- `remove` del widget HTML del timeline, las barras de porcentaje y la tarjeta con nombre propio;<br>- corrección de los WhatsApp.<br>`edit-elementor.mjs --dry-run` → reporte → `--write` → `refresh` | frontend-dev | T5 y copy cerrado (sin "Arturo Bueno") | Validaciones 7.2 en verde y reporte de diff por página |
| T7 | Metas Yoast en los borradores. Mejoras de a11y: un H1, jerarquía, contraste AA con los globales existentes, textos de enlace, `<details>` en la FAQ. Ajustes visuales finos en el editor, solo en borradores, seguidos de `pull` y una nueva validación | frontend-dev | T6 | Validaciones en verde y vista previa móvil y escritorio |
| T8 | QA sobre las vistas previas (criterios de la sección 11, bloques A-D) | qa-engineer | T7 | Nota de QA APROBADO para la vista previa |
| G1 | **El dueño revisa las vistas previas y el diff.** Aprueba página por página, la propuesta de menú y el eslogan | dueño | T8 | OK por escrito registrado en `<vault>/.../Decisiones/` |
| T9 | Ventana G2:<br>- respaldo del hosting (dueño);<br>- nuevo `backup.mjs` y control de deriva;<br>- `swap.mjs` en el orden de la sección 5.3;<br>- publicar la página FDE;<br>- `menu.mjs --confirm`;<br>- eslogan;<br>- HFE si se aprobó;<br>- `refresh` con purga | backend-dev (scripts) y frontend-dev (verificación visual) | G1 | Pruebas rápidas: 200, contenido nuevo para el visitante anónimo y SHA-256 iguales |
| T10 | QA posterior a la publicación (criterios completos de la sección 11) + Lighthouse **después** | qa-engineer | T9 | Nota de QA APROBADO, o rollback (5.5) |
| T11 | Borradores de trabajo a la papelera. Retirada del mu-plugin y revocación de la contraseña de aplicación (G3). Nota índice de respaldos en el vault | backend-dev | T10 y G3 | `/status` devuelve 404 y la contraseña figura como revocada |
| T12 | Documentación: README del repo (si existe) con el cambio y la versión menor, y pruebas esenciales de las herramientas | qa-engineer | T10 | Definition of Done |

---

## 11. Criterios de aceptación para qa-engineer

**A. Enlaces**
- Todos los `href` internos de las 5 páginas devuelven 200 o 301 a un destino 200.
- Cada `/#ancla` existe como `_element_id`.
- No hay U+200B en ninguna URL.
- Los `wa.me` y `api.whatsapp.com` decodificados tienen los precios 700/600/650 iguales al precio visible.
- Los CTA "Solicitar Auditoría" llevan a `/contratar/`.
- Google Calendar y el CV, si se conserva, responden.

**B. Responsive**
- A 360 × 640, 768 × 1024 y 1280 × 800 no hay scroll horizontal y no hay contenido cortado.
- El CTA principal del hero queda dentro del primer viewport a 360 × 640.
- Ningún CTA queda bajo la burbuja de Chatway.

**C. Accesibilidad**
- Contraste ≥ 4,5:1 en texto normal y ≥ 3:1 en texto grande y en componentes, en cada par texto/fondo de las secciones nuevas o modificadas (los colores se miden con el inspector y se registran en una tabla).
- Un solo H1 y jerarquía sin saltos.
- Foco visible y orden de tabulación lógico.
- FAQ operable con teclado.
- Textos de enlace descriptivos.
- Lighthouse Accessibility ≥ al valor de antes y ≥ 90.

**D. Contenido e integridad**
- Cero coincidencias en el HTML anónimo para `\[PENDIENTE|PENDIENTE DUEÑO|Arturo|ISO 27001|Lorem|SErvicios|gebaort`.
- Voz en primera persona del singular.
- La marca visible es solo "GeboArt.Dev".
- No hay testimonios, logos ni métricas no autorizados.
- Las secciones con contenido pendiente están omitidas, no vacías.

**E. Metas y caché**
- `yoast_head_json.title` y `.description` iguales a los esperados en las 5 páginas.
- `_elementor_version` presente.
- `refresh.css_status` ∈ {file, inline} y `css_url` responde 200.
- `post_content` no vacío.
- Visitante anónimo sin query string: primero `X-Cache: MISS` y después `HIT` con el contenido nuevo.
- La respuesta no lleva `x-litespeed-cache: hit` con contenido viejo.
- GTranslate (si funciona por proxy) muestra el texto nuevo.

**F. Blog intacto**
- SHA-256 de `_elementor_data` y `modified_gmt` de la página 5730 iguales al respaldo.
- Kit activo sin cambios (checksum).
- WP Automatic sigue activo.
- 5 entradas de cada categoría (Trucos, InfoTech, CryptoTech), el archivo y el buscador renderizan con 200 y el mismo header y footer, o el aprobado.
- El número de entradas solo crece por WP Automatic.

**G. Rendimiento**
- Lighthouse móvil antes y después en las 5 URL.
- Sin regresión de más de 5 puntos en Performance.
- LCP < 2,5 s y CLS < 0,1 en la portada (objetivo HV-FE-001), o una justificación documentada si el valor de partida ya lo incumplía.
- `npx modern-web-guidance@latest legacy-scan` sobre el HTML y CSS propios añadidos.

**H. Operación**
- Rollback probado al menos una vez en un borrador (`restore.mjs --dry-run` y una restauración real del borrador desechable de T4).
- mu-plugin retirado y contraseña de aplicación revocada (T11).

---

## 12. Riesgos y consecuencias

| # | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R1 | La versión de Elementor en producción es < 3.27 y `_elementor_data` no se puede escribir por la REST | Baja [Probable] | Alto | T0 lo verifica. Alternativas: ampliar el mu-plugin con `register_post_meta('page','_elementor_data', …)` reutilizando `gad_fde_can_edit`, o el plan B con WP-CLI |
| R2 | El usuario de la contraseña de aplicación no es administrador (el 401 del inventario) | Media | Alto | T0 se detiene. El dueño emite una contraseña de aplicación de administrador |
| R3 | El WAF o ModSecurity del hosting bloquea un POST con JSON grande o HTML | Media [Especulando] | Alto | T4 lo detecta antes de tocar nada real. Alternativas: WP-CLI, editor manual o pedir una excepción al hosting |
| R4 | Escribir la meta deja las cachés de Elementor o atec obsoletas | Alta sin `refresh` | Medio | Se llama a `refresh` siempre después de cada escritura. QA comprueba el bloque E |
| R5 | Se pierde la barra invertida del JSON al escribir (`wp_unslash`) | Baja [Probable] (la REST de metas aplica `wp_slash`) | Alto | La prueba de ida y vuelta con SHA-256 de T4 lo detecta. Si falla, `refresh` se amplía para guardar con `Document::save()` |
| R6 | Alguien edita la página original durante el trabajo | Media | Medio | Control de deriva por `modified_gmt` y `base_sha256`. El dueño congela las ediciones durante la ventana G2 |
| R7 | Un cambio en el menú o en HFE altera el blog | Media | Medio | Solo dentro de G2, con respaldo y el bloque F de QA. HFE está desactivado por defecto |
| R8 | El copy en curso contradice la decisión 3 (nombre propio en Sobre mí, metas y botón B del formulario) | Alta | Medio | T6 espera al copy cerrado. El validador bloquea "Arturo" |
| R9 | El mu-plugin queda olvidado en el servidor | Media | Bajo | Caducidad incorporada, G3 y verificación con `/status` 404 |
| R10 | Fuga de credenciales | Baja | Alto | `.env` ignorado (commitear H9), redacción en logs, nada en argumentos de línea de comandos, denegar `.env` en `.htaccess` (H10) y revocar en G3 |
| R11 | Mensajes de WhatsApp fuera de WordPress (Chatway o enlace corto) con precios viejos | Media | Medio | Tareas manuales del dueño (8.3) y prueba manual de QA |
| R12 | Caché residual de LiteSpeed o del proxy de GTranslate | Baja | Medio | Cabecera `X-LiteSpeed-Purge: *`. Purga en el panel del hosting o de GTranslate si QA lo detecta |
| R13 | El formulario de 16 campos del copy no se implementa en esta fase. Jetpack Forms requiere una decisión sobre privacidad | — | Medio | Hasta que el dueño apruebe Jetpack Forms (ya instalado; no es una dependencia nueva), Contratar mantiene WhatsApp, Calendar y correo. El microcopy "Formulario de 2 minutos" **no se publica** sin formulario |

**Consecuencias positivas:**
- Se conservan id, slug y señales de SEO.
- No entran dependencias nuevas.
- El cambio es reversible por página en minutos.
- Queda un diff auditable de cada texto.
- El diseño actual se conserva por clonación.
- El blog queda aislado.

**Consecuencias negativas:**
- Hay que subir un archivo al servidor dos veces (alta y baja).
- La vista previa de la portada como página interior no reproduce las anclas del menú.
- Los cambios de menú y HFE no tienen borrador y dependen de la ventana G2.
- Las herramientas locales son código nuevo que hay que mantener mientras dure el proyecto.

---

## 13. Bloqueos y decisiones pendientes del dueño

1. **G0:** aprobar este ADR, autorizar la subida del mu-plugin e indicar el acceso a archivos (SFTP, gestor de archivos o SSH). También emitir una contraseña de aplicación de **administrador** `fde-adr-001` en `<repo>/.env`.
2. Respaldo completo del hosting antes de G2.
3. G1: aprobar cada vista previa, la propuesta de menú (8.2) y el eslogan.
4. Si se modifica el header o el footer HFE, y por qué vía (8.2 a/b).
5. Corregir los mensajes de WhatsApp de Chatway y del enlace corto de WhatsApp Business (8.3). Confirmar si el SEM es "/mes".
6. Jetpack Forms para Contratar: sí o no (R13).
7. Commitear la regla `.env` de `.gitignore` y añadir la denegación de `.env` en el `.htaccess` del servidor.
8. El copywriter cierra el copy sin nombre propio (Sobre mí, metas, botón B y firma de correo) antes de T6.

[[Proyectos/GeboArtDev/GeboArtDev]]

---

## Enmienda 2026-11-29 (review)

Origen: [[Review - codigo FDE]]. Sustituye el código del §6.3 por `tools/fde/mu-plugin/gad-fde-bridge.php` **v0.2.0**, con SHA-256 `3a22a6792dc00d05fb20c1231e049ef51e030a75702180f5aaa23b3724d634bc` (PHP 8.1 `php -l` sin errores). La versión 0.1.0 (SHA `a60414518622...`) queda obsoleta y no debe subirse.

Cambios en §6.3:
1. **I1:** `/refresh` solo acepta `page`; `elementor-hf` únicamente si `GAD_FDE_EXPOSE_HFE` es true.
2. **I2:** antes de borrar ninguna meta se comprueba que existan `Plugin::$instance->db->save_plain_text` y `Core\Files\CSS\Post::create`; si faltan, responde 501 `gad_fde_api_unavailable`. Todo el regenerado y la purga van dentro de `try/catch \Throwable` que responde 500 `gad_fde_refresh_failed` sin el mensaje de la excepción (solo la clase en el log del servidor). La purga de ATEC comprueba también `method_exists`.
3. **Guarda de doble carga:** `GAD_FDE_LOADED`.
4. **`_elementor_version`:** el saneador (`gad_fde_sanitize_meta`) solo acepta `^\d+\.\d+\.\d+$`; si no, guarda vacío.
5. Versión 0.2.0 en `/status`.

Cambios en las herramientas (§5.3, §5.4, §5.5, §7.1):
- Nuevos `swap.mjs`, `restore.mjs` y `menu.mjs`: dry-run por defecto y escritura solo con `--confirm`. Control de deriva (`modified_gmt` y SHA), instantánea `fde-respaldo-<slug>` con validador propio, payload en lista blanca (sin `slug`, `status`, `parent` ni `date`), `refresh` con purga que exige `css_status` file o inline, verificación de SHA y de `yoast_head_json`, y salida distinta de 0 ante cualquier fallo. `swap.mjs --publish-new <id>` es la única vía que envía `status` y `slug`.
- `backup.mjs` falla antes de escribir si faltan las metas de Yoast y marca `yoast_meta_present`; `swap.mjs` se niega a operar con un respaldo sin esa marca. `restore` escribe `''` cuando el original no tenía valor.
- `lib.mjs`: timeout de 30 s y reintentos solo de GET ante 429, 502, 503 y 504 (1, 2 y 4 s). `apply-yoast.mjs`, `reset-draft.mjs` y `edit-elementor.mjs` usan `assertWritableDraft` (comprueba `draft` en vivo); `reset-draft` y `backup-drafts` exigen `--date` y verifican tras escribir.
- Nuevas compuertas antes del primer swap: refresh en 200 con `css_status` file o inline en los 7 borradores (lista en `mu-plugin/CHECKLIST.md`) y respaldo nuevo con el plugin instalado.

### Enmienda 2026-11-29 (re-review): mu-plugin v0.3.0

El mu-plugin pasa a **v0.3.0**, SHA-256 `e21000384f5cfbaf872f0c572854b94e5ae3a5c0804d2bf15c7f0c9965ac1cd4` (`php -l` sin errores). Sustituye a la v0.2.0 (`3a22a679...`), que no debe subirse. Cambios sobre §6.3:
- Cada función va envuelta en `function_exists` (la guarda `GAD_FDE_LOADED` sola no evitaba el redeclare).
- `get_meta` y `get_url` del CSS van dentro del `try` y protegidas con `method_exists`.

Cambios en herramientas (re-review):
- `swap.mjs --publish-new`: lista blanca propia (`status`, `slug`, `title`, metas Yoast; nunca `parent` ni `date`), quita el prefijo "[FDE borrador] " del título y `verifyPage` rechaza cualquier título que empiece por "[FDE".
- `swap.mjs` aborta si el SHA del borrador difiere de `base_sha256` (contenido aprobado por QA) y valida con las anclas requeridas de `PAGES[original].required` y el mapa de páginas; si el refresh o la verificación fallan tras escribir, el error indica que la página ya se escribió y el comando `restore.mjs` exacto.
- `restore.mjs` exige `yoast_meta_present`; `backup.mjs` aborta si ya existe `manifest.json` en esa fecha; `menu.mjs restore` crea primero los padres y reasigna el `parent` de los hijos a los ids nuevos.
