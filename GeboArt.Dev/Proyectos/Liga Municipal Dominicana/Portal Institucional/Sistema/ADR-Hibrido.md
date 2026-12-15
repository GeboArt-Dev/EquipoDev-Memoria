---
tipo: adr-hibrido
proyecto: "Portal Institucional LMD"
etapa_respira: "Sistema"
estado: "aprobado"
fecha: "2026-11-19"
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
seguridad_pii: "SHA-256"
tags: ["portal-institucional-lmd","sistema","adr-hibrido","tracking"]
---

# ADR Híbrido: Sistema y Tracking — Portal Institucional LMD

## Revisión 2026-11-19

El dueño aprobó este ADR el 2026-11-19 y ajustó la medición. Ver [[Decision - Aprobacion ADR Sistema 2026-11-19]].
- **Cambio:** la analítica es **Google Analytics 4 (GA4)**. Matomo queda sustituido por GA4 por decisión del dueño. Al ser un servicio de Google no hay alojamiento propio que decidir ni coste de infraestructura.
- **Carga:** la hace el tema padre con Consent Mode v2, solo tras el consentimiento (modo básico propuesto). No se usa Site Kit hasta auditar ese plugin.
- **ID de medición:** constante de configuración `LMD_GA4_MEASUREMENT_ID` en `wp-config.php`. No va en `lmd_portal_options` ni en el esquema `medicion`.
- **Privacidad:** ningún evento antes del consentimiento; sin PII ni texto libre; IP anonimizada; permisos de publicidad (`ad_storage`, `ad_user_data`, `ad_personalization`) denegados siempre; sin eventos de tamaño de texto ni de contraste (pueden inferir una discapacidad).
- **Razón:** la LMD usa servicios de Google y no dispone de infraestructura propia para alojar Matomo. Los eventos concretos están en [[Matriz de Eventos de Medicion]], ya ajustada a GA4.
- **Otras decisiones:** Q2 se refiere al bloque de noticias, con estilo intercambiable (carrusel o destacada con lista) desde el Customizer.

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Estructura: [[Estructura/Narrativa-y-UX]] · [[Direccion de Arte - Big Idea]] · [[Copy - UVP Voz y Pilares]] · Revelación: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Decisiones: [[Decision - Aprobacion Revelacion 2026-11-19]] · [[Decision - Aprobacion Estructura 2026-11-19]] · Datos: [[Datos Institucionales Oficiales]] · Normas: [[Brechas - A2 2023 y B2 2017]] · [[Brechas - A4 2024 y E1 2026]] · [[Brechas - A3 2018]] · Medición: [[Matriz de Eventos de Medicion]]

**Diagnóstico técnico.** La base WordPress del portal se puede reutilizar: PHP 8.2, un cliente M2M con METM bien construido, una REST `lmd/v1` que ya cumple 16 de los 48 requisitos de A4 y un combobox WAI-ARIA 1.2 completo. Lo que no es reutilizable son tres decisiones estructurales:
- El padre depende de una ruta del hijo.
- Todo lo editorial vive en `theme_mods`, que se pierden al cambiar de tema activo.
- La resiliencia se resuelve con datos simulados.

Este ADR fija la frontera padre/hijo, el modelo de datos sin mock, los contratos de API y una capa de medición con consentimiento en lugar de CAPI publicitaria.

Taxonomía: `[Seguro]` verificado en el código del repositorio, en el vault o en documentación oficial · `[Probable]` inferencia con evidencia parcial · `[Especulando]` hipótesis sin validar.

Pre-flight de memoria: se consultó `Aprendizajes/Hipotesis-Validadas.md`. Aplica **[HV-FE-001]** (primitivas Baseline nativas antes que JS de terceros), recogida en §2.3. Ningún patrón de este ADR coincide con una hipótesis invalidada.

---

## 1. Contexto y Objetivos del Sistema Híbrido

### 1.1 Contexto

- **Meta del proyecto:** recertificar NORTIC en este orden: A2:2023 + B2 (AA contra WCAG 2.2), E1:2026, renovación de A3 antes del 01/04/2027 y A4 al final `[Seguro]` ([[Decision - Aprobacion Revelacion 2026-11-19]]). El dueño declaró que A4 y E1 **no son obligatorias**: solo se aplican los requisitos que aporten al portal `[Seguro]`.
- **Alcance:** `lmd.gob.do` y sus páginas internas WordPress. `/transparencia` (Joomla) queda fuera; solo se garantiza el enlace. METM es un proyecto propio de la LMD, por lo que el intercambio con él es intrainstitucional `[Seguro]`.
- **Estado del código** (rama `Development`), verificado en el repositorio:
  - `front-page.php:7` decide si abrir `<main>` comparando la ruta de `header.php` con la ruta literal del hijo. Es una dependencia invertida `[Seguro]`.
  - `inc/assets.php:66-71` encola `get_stylesheet_uri()` como `lmd-style`. Con el hijo activo, eso carga el `style.css` del hijo, que el hijo vuelve a encolar como `lmd-child-style` (`child/functions.php:17-22`). Resultado: doble carga y la hoja del padre nunca se carga `[Seguro]`.
  - `child/header.php:7-13` sustituye al `header.php` del padre, que contiene la meta description, el Open Graph y el canonical (`header.php:38-66`). Con el hijo activo esos metadatos desaparecen `[Seguro]`.
  - `inc/home.php:173-178` e `inc/customizer.php:698-729` tienen como valores por defecto cifras sin fuente ("158", "235", "98.4%", "+1,420") `[Seguro]`.
  - `inc/customizer.php:89-110` trae por defecto `info@ogtic.gob.do`, teléfonos sin confirmar y `#` como URL legal `[Seguro]`.
  - `inc/directory-api.php:708-715`: si no hay red ni caché, devuelve provincias simuladas con `data_source: 'origin'`. Además `:835-841` permite activar un fallback de entidades simuladas mediante un filtro `[Seguro]`.
  - `inc/directory-api.php:640-641` ejecuta dos `delete_transient` en cada consulta de provincias. `:760-762` crea dos transients por cada combinación de búsqueda libre, sin tope `[Seguro]`.
  - `inc/directory-api.php:167` lee la clave M2M desde `get_option` en claro y `:169-170` la envía duplicada (Bearer y X-API-Key) `[Seguro]`.
  - `inc/theme-github-updater.php:79` lee el token desde `get_option`. `:307` imprime el valor del token en el `value` del campo de administración. `:184-195` adjunta el token a **cualquier** petición HTTP de WordPress hacia `github.com`, `api.github.com` u `objects.githubusercontent.com`, aunque provenga de otro plugin `[Seguro]`.
  - `inc/assets.php:107-113` carga `official-header@latest` sin SRI, `:33-38` carga `ssd-lib` sin versión y `:191-197` carga Tailwind Play CDN bloqueante en el `<head>`. `:309` hace depender `home-portal.js` del script de Tailwind `[Seguro]`.
  - `inc/home.php:51-63` guarda en un transient **objetos `WP_Query` serializados** `[Seguro]`. Es frágil y pesado `[Probable]`.
  - `template-parts/certifications/stamps.php:6-31` publica cualquier sello, sin comprobar su vigencia, y escribe "No hay certificaciones registradas." `[Seguro]`.
  - `assets/js/home-portal.js:396-397, 843-844` envía `X-WP-Nonce` en GET públicos. Con caché de página, un nonce caducado provoca un 403 `rest_cookie_invalid_nonce` a usuarios anónimos `[Probable]` (comportamiento de `rest_cookie_check_errors` del núcleo).
- **Producción** usa hoy el tema **padre** `[Seguro]` según el dueño. Se gestiona solo en lectura. No hay datos de tráfico, TTFB ni Core Web Vitals `[Seguro]`.

### 1.2 Objetivos del sistema

| # | Objetivo | Métrica verificable |
|---|---|---|
| O1 | Integridad: ninguna ruta de código publica datos ficticios, cifras sin fuente y fecha, ni sellos vencidos | 0 coincidencias de fixtures o relleno en el artefacto (CA-01, CA-02) |
| O2 | Arquitectura padre/hijo con frontera explícita: el hijo es el tema activo y toda la lógica está en el padre | 0 referencias al hijo desde el padre; el `functions.php` del hijo sin lógica (CA-03, CA-04) |
| O3 | Conformidad A2/B2 en las piezas que dependen del sistema: metadatos, sitemap, mapa del sitio, búsqueda con conteo, migas, herramientas y JSON-LD | E3, E5, E6, E8, E11, U13, U19, U20 y A22 en Cumple |
| O4 | API `lmd/v1` con contrato tipado, error uniforme y degradación honesta | OpenAPI 3.1 publicado; 503 tipificado sin mock (CA-07) |
| O5 | Rendimiento y cadena de suministro: sin Tailwind CDN, terceros fijados con SRI, tipografía e íconos autoalojados | ≤ 2 dominios de terceros; presupuestos de §2.11 |
| O6 | Medición con consentimiento (Ley 172-13, A2 5.04.3), sin PII en analítica | 0 cookies de medición antes del consentimiento (CA-12) |
| O7 | Secretos fuera de la base de datos | 0 secretos leídos desde `wp_options` (CA-09) |

### 1.3 Restricciones (vinculantes)

1. Tema **hijo activo** y lógica en el **padre**. El padre expone funciones, hooks, template parts y tokens; el hijo solo sobrescribe plantillas y estilos.
2. La ficha de municipio enlaza a **METM**: es un enlace externo avisado y no hay página interna `/directorio/{slug}/`.
3. Carrusel y "noticia destacada + lista" son **estilos intercambiables** desde las opciones del tema (Customizer).
4. Big Idea "Cada municipio cuenta". Poppins como tipografía única. `tokens.css` en el padre. Sin Tailwind por CDN.
5. Barra de herramientas debajo de las migas, fuera de la cabecera (A2 3.02.b).
6. A4 y E1 no son obligatorias: solo se aplica lo que aporte.
7. No hay acceso a OGTIC ni al backoffice de datos.gob.do.
8. **Sin datos mock ni cifras sin fuente.** Si falta un dato, se declara su ausencia o el bloque no se renderiza (A2 4.01.h).
9. Stack del proyecto: PHP ≥ 8.2, WordPress ≥ 6.4, MySQL 8.0 o MariaDB 10.6, WordPress Coding Standards, prefijo `lmd_` en funciones y `lmd-` en clases CSS; se conservan las clases SDD/OGTIC `[Seguro]` (instrucciones del proyecto).
10. Hoy no se instalan dependencias ni se ejecuta código fuera de un entorno aislado autorizado. Commit, deploy, release y rotación de credenciales son **Nivel 3** (los aprueba el dueño).

### 1.4 Decisiones previas que este ADR hereda

D1 (Big Idea), D2 (paleta AA), D3 (Poppins), D4 (orden Territorio → Dato → Servicio → Rendición → Actualidad), D5 (carrusel y destacada intercambiables), D6 (barra de herramientas bajo las migas), P-UX1 (ficha en METM con aviso) y la regla de logo provisional ([[Decision - Aprobacion Estructura 2026-11-19]]).

### 1.5 Registro de decisiones (formato ADR: contexto → decisión → consecuencias)

| ID | Contexto | Decisión | Consecuencias |
|---|---|---|---|
| **DS-01** Frontera padre/hijo | Dependencia invertida en `front-page.php:7`; el hijo duplica cabecera y plantillas y pierde metadatos | El padre es la **única** fuente de lógica y expone un catálogo de hooks y template tags (§2.2). El hijo solo contiene plantillas, `style.css` con overrides de `--lmd-*` y un `functions.php` que encola su hoja. Los metadatos SEO pasan a `wp_head` (el hijo los hereda sin copiarlos). `<main>` lo abren y cierran las plantillas mediante `lmd_main_open()` y `lmd_main_close()`, nunca `header.php` | (+) El hijo deja de romper SEO y landmarks; el padre sigue funcionando solo (es el tema de producción hoy). (−) Hay que reescribir `child/header.php`, `footer.php`, `page.php`, `single.php` e `index.php` para que llamen a los hooks |
| **DS-02** Opciones independientes del tema | Los `theme_mods` se guardan por tema: al activar el hijo, el núcleo solo traslada las ubicaciones de menú `[Probable]` (`switch_theme()`) | Las opciones del portal pasan a **una sola opción** `lmd_portal_options` (esquema en §2.4), editada desde el Customizer con `type => option`. Una rutina de migración idempotente con `--dry-run` copia desde los `theme_mods` del padre **solo los valores guardados explícitamente**, nunca los defaults ficticios | (+) Cambiar de tema activo no pierde configuración. (−) Requiere migración controlada en producción (Nivel 3) |
| **DS-03** Sin mock | Fixtures y relleno se publican como oficiales | Se eliminan del artefacto productivo `lmd_directory_get_mock_fixtures()`, `lmd_directory_mock_upstream_provider()`, los filtros `lmd_directory_upstream_response` y `lmd_directory_use_mock_fallback`, y el relleno de `banner-carrusel.php` y `section-news.php`. Las pruebas simulan METM con el filtro **del núcleo** `pre_http_request` | (+) Cumple A4 6.03.f y A2 4.01.h. (−) Si METM cae y no hay caché, el directorio muestra un error honesto |
| **DS-04** Caché acotada | `delete_transient` en cada petición; transients sin tope | Limpieza de claves v1 en una rutina de versión (una sola vez). Transients solo para un espacio de claves finito (provincias y listados por provincia). La búsqueda libre solo usa object cache si existe. Se añade circuit breaker (§2.6) | (+) Crecimiento de `wp_options` acotado. (−) Sin object cache, la búsqueda libre no tiene respaldo stale en el servidor |
| **DS-05** Identificador de provincia | `provincia_id` significa a la vez código ONE y Term ID de METM (A4-17/18) | El **código ONE** (`^[0-9]{2}$`) es el identificador público canónico. El Term ID de METM es interno y se resuelve en el servidor. En v1.1 se añade `codigo_one` y `id` queda deprecado; en v2 se retira | (+) Contrato independiente de la plataforma. (−) El cliente JS debe pasar a enviar `codigo_one` |
| **DS-06** Ficha en METM | P-UX1 | La ficha es un enlace externo con aviso de pestaña nueva. La URL solo se acepta si su host está en la allowlist de METM (no basta con cualquier `.gob.do`) y usa `https`. Sin URL válida: "Ficha no disponible en línea" | (+) Evita open redirect y enlaces a terceros. (−) Depende de que METM entregue `ficha_oficial_url` |
| **DS-07** Estilos de Actualidad | D5 | La opción `portada.noticias.estilo` acepta `carrusel` o `destacada` (el "estilo de hero" del encargo). Ambos se renderizan con el mismo template part de datos y dos vistas. El carrusel es manual por defecto, sin movimiento automático ni bucle; si se activa una opción de autoplay, el botón Pausa es obligatorio (2026-11-21); sin JS se ve como lista | (+) Conmutación sin código. (−) Hay que probar dos vistas en QA |
| **DS-08** Cifras con procedencia | Cifras en `theme_mods` sin fuente | Nuevo CPT no público `lmd_indicador` con revisiones (traza de auditoría) y metadatos obligatorios de fuente y fecha de corte. Si falta un campo, la cifra no se renderiza. El Customizer solo elige cuáles se destacan (máximo 4) | (+) Auditable y con historial. (−) Comunicaciones o Planificación debe cargar los datos |
| **DS-09** Sellos con vigencia | Sello A2 vencido visible | Nuevos metadatos del CPT `certificacion`: norma, emisión, vencimiento, fecha de verificación manual y responsable. Se renderiza solo si `hoy ≤ vencimiento`, evaluado en cada render. Solo aparecen en el pie | (+) Ningún sello vencido. (−) Exige verificación manual fechada |
| **DS-10** Activos | Tailwind CDN, 4 familias tipográficas, ~8 dominios de terceros | `tokens.css` en el padre. Poppins woff2 autoalojada. Sprite SVG autoalojado. Bootstrap 5.2.1 vendorizado de forma temporal. `sdd-lib` y `official-header` fijados a un commit o tag con SRI. CSS nativo sin build obligatorio | (+) ≤ 2 dominios de terceros y sin render bloqueante externo. (−) Hay que reescribir las utilidades Tailwind de los template parts a clases `lmd-` |
| **DS-11** Secretos | Tokens en `wp_options` | Solo constantes de `wp-config.php` (o variables de entorno leídas con `getenv`). Se retiran los `get_option` de secretos y la página que reimprime el token | (+) 0 secretos en la base de datos. (−) Hay que rotar los tokens que estuvieron en la base de datos (Nivel 3) |
| **DS-12** Actualizador GitHub | Riesgo de cadena de suministro y fuga del token | En producción queda **desactivado** (`LMD_GITHUB_UPDATER_ENABLED=false`): el despliegue es manual y controlado con artefacto verificado por checksum. Opción P2: actualizador endurecido (§2.8) | (+) Elimina instalaciones automáticas no revisadas. (−) Las actualizaciones pasan a ser manuales |
| **DS-13** Medición | Sin analítica; A2 5.04.3 la exige; no hay paid media | Sin CAPI ni píxeles publicitarios. Analítica con consentimiento previo: **GA4 con Consent Mode v2** cargado por el tema padre (§4.2). SHA-256 en modo HMAC solo donde haya PII. **Revisada el 2026-11-19: GA4 sustituye a Matomo, por decisión del dueño** | (+) Ley 172-13 y A2 5.04.3; sin infraestructura propia. (−) Datos en Google (transferencia internacional, la valida Jurídica); mide solo a quien consiente |
| **DS-14** CRM | No hay CRM comercial | No se integra HubSpot ni Klaviyo. Boletín y alertas por municipio quedan para P2, con proveedor por decidir, doble opt-in y webhooks firmados (§5) | (+) Sin PII en P1. (−) La retención sigue en Rojo hasta P2 |
| **DS-15** PDF | P-UX6 | "Guardar como PDF" usa el diálogo de impresión del navegador con una hoja `@media print`, sin generar PDF en el servidor | (+) 0 dependencias y 0 CPU en el servidor. (−) El resultado depende del navegador |

### 1.6 Alternativas rechazadas

| Alternativa | Motivo del rechazo |
|---|---|
| Mantener el **padre como tema activo** y el hijo como reserva | Contradice la decisión del dueño (Decisión Revelación, punto 4) `[Seguro]` |
| Mover la lógica al **hijo** | Contradice la decisión del dueño y deja al padre sin capacidad de funcionar solo `[Seguro]` |
| Migrar a **tema de bloques (FSE)** con `theme.json` | Reescritura completa de plantillas en plena ventana de recertificación (P1 cierra el 2027-02-28). El riesgo para B2 y el plazo no compensan `[Probable]` |
| **Compilar Tailwind** en build en lugar de retirarlo | Mantendría un cuarto sistema visual junto al SDD (contra A2 1.05 y 2.01.f) y exigiría un toolchain Node que el proyecto no tiene `[Probable]` |
| **Librería UI** (DaisyUI, FlyonUI, Shadcn o Mantine) | El SDD es un design system impuesto por la norma. Otra librería añade un sistema visual y peso sin beneficio verificable ([[Estructura/Narrativa-y-UX]] §4.1) `[Probable]` |
| **Página interna de ficha** `/directorio/{slug}/` | La rechazó el dueño (P-UX1) `[Seguro]` |
| **Mock "honesto"** etiquetado como ejemplo en producción | Contradice la restricción 8; ni con etiqueta se publican datos de prueba `[Seguro]` |
| **Generar PDF en el servidor** (dompdf o Chromium sin interfaz) | Añade una dependencia, coste de CPU y superficie de ataque, para una necesidad que el diálogo de impresión ya cubre `[Probable]` |
| **CAPI de Meta o Enhanced Conversions de Google Ads** | No hay paid media ni objetivo de conversión publicitaria. Enviar PII hasheada a anunciantes sería un tratamiento sin finalidad legítima (Ley 172-13) `[Probable]` |
| **CMP de terceros** (OneTrust, Cookiebot) | Añade un dominio externo y coste recurrente para dos categorías de cookies que un banner propio resuelve `[Probable]` |
| **Autoactualización desde GitHub tal como está** | Instala zips no verificados y filtra el token a otros flujos HTTP `[Seguro]` |

### 1.7 Consecuencias globales

- **Positivas:** el portal se puede auditar (cada cifra y cada sello llevan procedencia), el hijo puede evolucionar sin romper lógica, la API cumple los requisitos de A4 que aportan valor (contrato, error uniforme, versionado e ID canónico), se reducen los terceros y desaparecen los secretos de la base de datos.
- **Negativas:**
  - Hay que reescribir las plantillas del hijo y los template parts de la portada (retirar Tailwind).
  - Hay que migrar opciones y rotar tokens en producción (Nivel 3).
  - La medición con GA4 necesita aprobación de Jurídica (transferencia internacional de datos) y la propiedad y el ID de medición, que son Nivel 3.
  - Si METM cae y no hay caché, el directorio queda en estado de error, de forma explícita.

---

## 2. Arquitectura de Software y Modelado de Datos (Esquemas)

### 2.1 Vista de componentes

```mermaid
flowchart LR
  subgraph Navegador
    UI[Plantillas del HIJO<br/>header, footer, page, single, index, 404]
    JS[home-portal.js · toolbar.js · consent.js · carousel.js]
  end
  subgraph Padre["Tema PADRE: lógica y contratos"]
    TT[Template tags lmd_*<br/>hooks lmd_*]
    TP[template-parts/*]
    OPT[(lmd_portal_options)]
    CPT[(CPT lmd_indicador<br/>CPT certificacion<br/>post meta noticias)]
    SEO[seo: meta, OG, JSON-LD,<br/>migas, sitemap, búsqueda]
    REST[REST lmd/v1<br/>directorio · cifras · openapi]
    DIR[Cliente METM<br/>caché acotada + circuit breaker]
    CACHE[(transients acotados /<br/>object cache opcional)]
    PRIV[consent + adaptador analítica<br/>lmd_pii_hash]
  end
  METM[(METM<br/>municipalidades/v1)]
  AN[(GA4 con Consent Mode v2,<br/>solo tras consentimiento)]
  UI --> TT --> TP
  TP --> OPT & CPT
  UI -. wp_head .-> SEO
  JS -->|GET público sin nonce| REST
  REST --> DIR --> CACHE
  DIR -->|HTTPS, 1 cabecera de auth, timeout 4 s| METM
  JS -->|solo con consentimiento| AN
  PRIV --> AN
```

### 2.2 Frontera padre/hijo (contrato)

**Reglas de frontera** (las comprueba code-reviewer con grep):

1. El **padre nunca referencia al hijo**: 0 apariciones de `liga-municipal-dominicana-child` en el padre. Para sus propios recursos usa siempre `get_template_directory()` y `get_template_directory_uri()`. `get_stylesheet_*` solo se usa cuando se busca, de forma deliberada, un override del hijo mediante `locate_template()`.
2. El **`functions.php` del hijo** contiene solo el encolado de su `style.css` (dependiente de `lmd-base`). Sin `add_filter`, sin `register_*`, sin consultas y sin `get_option` ni `get_theme_mod`.
3. Las **plantillas del hijo** solo llaman a template tags `lmd_*`, a `get_template_part()` y a template tags del núcleo. No hacen `WP_Query` propios ni leen opciones directamente.
4. Toda plantilla, del padre o del hijo, conserva `wp_head()`, `wp_body_open()`, `wp_footer()` y los hooks `lmd_*` del catálogo. Si un override omite un hook obligatorio, es un hallazgo **Bloqueante** de revisión.
5. Los **tokens** se declaran en `tokens.css` del padre. El hijo solo puede sobrescribir propiedades `--lmd-*`, nunca las primitivas del SDD.

**Catálogo de hooks y template tags que expone el padre:**

| Nombre | Tipo | Propósito | Lo usa |
|---|---|---|---|
| `lmd_main_open( array $args = [] )` / `lmd_main_close()` | template tag | Emite `<main id="contenido" tabindex="-1">` una sola vez por página. Sustituye la lógica de `front-page.php:7` | Todas las plantillas |
| `lmd_skip_link()` | template tag | "Saltar al contenido" hacia `#contenido` | `header.php` (padre e hijo) |
| `lmd_breadcrumbs()` | template tag | Migas con `<nav aria-label="Migas de pan">`, `aria-current` y JSON-LD `BreadcrumbList` | Plantillas internas |
| `lmd_toolbar()` | template tag | Barra de herramientas (Imprimir, PDF, Correo, tamaño de texto y contraste) | Debajo de las migas; en portada, después de Territorio |
| `lmd_external_link( string $url, string $label, array $args )` | template tag | Enlace externo con aviso "(se abre en una pestaña nueva)" y `rel="noopener"` | Directorio, pie, sellos |
| `lmd_get_option( string $path, mixed $default = null )` | función | Lectura tipada de `lmd_portal_options` (ruta con puntos) | Padre (template parts) |
| `lmd_get_indicadores_destacados(): array` | función | Indicadores válidos (§2.5) | `section-dato` |
| `lmd_get_sellos_vigentes(): array` | función | Sellos vigentes (§2.5) | `footer.php` |
| `lmd_home_sections` | filtro | Orden de las secciones de portada (por defecto, D4) | `front-page.php` |
| `lmd_after_header` | acción | Punto de inserción tras `</header>` (aviso sin conexión, banner de consentimiento) | `header.php` |
| `lmd_before_footer` | acción | Punto de inserción antes del pie | `footer.php` |
| `lmd_directory_upstream_failed` | acción | Señal de observabilidad: código, latencia y endpoint, sin PII | Monitoreo opcional |

**Estructura de carpetas objetivo** (rutas relativas a `wp-content/themes/`). En P1 se **añaden** módulos nuevos sin mover los existentes; la reorganización completa de `inc/` es opcional en P2 (EP-35), para no generar churn durante la recertificación.

```
liga-municipal-dominicana/                 PADRE: lógica, contratos y tokens (funciona solo)
├─ functions.php                           bootstrap: solo require de inc/
├─ style.css                               cabecera del tema (sin reglas)
├─ front-page.php · index.php · page.php · single.php · archive.php
├─ search.php                              NUEVO: conteo y estados (§2.10)
├─ page-mapa-del-sitio.php                 NUEVO: /mapa-del-sitio/
├─ 404.php
├─ inc/
│  ├─ upgrade.php                          NUEVO: versión de esquema, migración y limpieza v1 (una vez)
│  ├─ options.php                          NUEVO: lmd_portal_options (registro, esquema, sanitización, getters)
│  ├─ customizer.php                       REESCRITO: controles type=option; sin defaults ficticios
│  ├─ post-types.php · post-meta.php       + CPT lmd_indicador; register_post_meta tipados
│  ├─ directory-api.php                    REFACTOR: sin mock; caché acotada; breaker; ONE canónico
│  ├─ rest-errors.php · rest-cifras.php · rest-openapi.php   NUEVOS
│  ├─ seo.php                              NUEVO: meta, OG, canonical, JSON-LD y robots en wp_head
│  ├─ sitemap.php                          NUEVO: /sitemap.xml → wp-sitemap; exclusiones
│  ├─ template-tags.php                    NUEVO: catálogo de §2.2
│  ├─ assets.php                           REESCRITO: tokens, fuentes locales, SRI, sin Tailwind
│  ├─ privacy.php                          NUEVO: consentimiento, adaptador de analítica, lmd_pii_hash()
│  ├─ site-health.php · logging.php        NUEVOS: observabilidad (§2.13)
│  └─ theme-github-updater.php             DESACTIVABLE por constante; sin token en BD
├─ template-parts/
│  ├─ home/section-{territorio,dato,servicio,rendicion,actualidad}.php
│  ├─ home/actualidad-{carrusel,destacada}.php      dos vistas, un mismo origen de datos
│  ├─ components/{tarjeta-dato,sello,migas,toolbar,aviso-externo,consentimiento}.php
│  └─ certifications/stamps.php            REESCRITO: solo vigentes, solo en el pie
├─ assets/
│  ├─ css/tokens.css · base.css · layout.css · components/*.css · print.css
│  ├─ js/home-portal.js · toolbar.js · consent.js · carousel.js
│  ├─ fonts/poppins/{400,500,600,700}.woff2 + OFL.txt
│  ├─ icons/sprite.svg + LICENSE
│  └─ vendor/bootstrap/5.2.1/bootstrap.min.css   (temporal; solo rejilla)
├─ api/openapi-lmd-v1.json                 artefacto servido en GET /lmd/v1/openapi
└─ tests/                                  EXCLUIDO del artefacto (export-ignore)
   ├─ php/  (PHPUnit)   ├─ js/ (node)   └─ fixtures/ (solo pruebas)

liga-municipal-dominicana-child/           HIJO ACTIVO: solo plantillas y estilos
├─ style.css        cabecera + overrides de --lmd-*
├─ functions.php    solo encola style.css del hijo
└─ header.php · footer.php · page.php · single.php · index.php · 404.php · searchform.php
   (overrides intencionales que llaman al catálogo de §2.2)
```

**Correcciones de carga obligatorias** `[Seguro]` en código: el padre deja de encolar `get_stylesheet_uri()` y encola su CSS por handles propios (`lmd-tokens` → `sdd` → `lmd-base` → componentes). El hijo encola su `style.css` una sola vez, dependiente de `lmd-base`. `home-portal.js` deja de depender de `lmd-tailwind-cdn`. Se elimina la doble localización `lmdDirectorySettings` y `lmdDirectoryConfig`.

### 2.3 Decisión de stack visual y UI

- **Componentes:** Kit SDD (clases `header-light`, `topbar`, `menu-grid`, `search-bar`, `card`, `footer-light` y `nortic-seals`) más la capa `--lmd-*` y clases `lmd-`. **Ninguna librería UI adicional** (§1.6).
- **Primitivas Baseline nativas [HV-FE-001]:**
  - `<details>`/`<summary>` para los acordeones del pie en móvil `[Seguro]` (Baseline amplio).
  - CSS scroll-snap con botones para el carrusel manual `[Seguro]`.
  - `<dialog>` solo si hiciera falta un modal (no se prevé ninguno).
  - Popover API para el panel de enlaces de interés `[Probable]` (Baseline amplio en 2026). Antes de usarla, frontend-dev debe confirmarla con `modern-web-guidance search` (si el dueño autoriza `npx`) o con la documentación de MDN y web.dev. Mientras tanto se mantiene el `button[aria-expanded]` con JS mínimo.
  - Bootstrap JS (dropdown y collapse) se retira de forma progresiva. En P1 se conserva solo `bootstrap.min.css` 5.2.1 vendorizado como rejilla, porque el navwalker y el kit lo usan `[Probable]`. Su retiro total se evalúa en P2.
- **Iconografía:** un sprite SVG lineal autoalojado. Base: Remix Icon, en versión fijada **con la licencia verificada en el `LICENSE` de esa versión** antes de vendorizarlo. Hay indicios de un cambio de licencia en versiones recientes `[Especulando]`. Los logotipos oficiales de redes sociales van a color, ≤ 16 px.
- **Gráficos:** **ninguno en P1**. La tarjeta de dato comunica en texto ([[Estructura/Narrativa-y-UX]] §4.1).
- **Layout:** mobile-first con rejilla 4/8/12 y contenedor de 1200 px. No se usa App Shell, sidebar ni bento: es un portal público, no un panel. Como el SDD no tiene modo oscuro, no hay selector dark/light; el "alto contraste" de la barra de herramientas cubre A2 7.01.v.
- **Dependencias autorizadas por este ADR** (para `frontend-dev`; son archivos estáticos, no paquetes npm):
  - Poppins woff2 400/500/600/700, subconjunto latin y latin-ext, licencia SIL OFL 1.1 `[Seguro]` (Google Fonts).
  - Sprite de Remix Icon en versión fijada (con licencia verificada).
  - Bootstrap 5.2.1 CSS (MIT) vendorizado.
  - `sdd-lib` y `official-header` de OGTIC, fijados a commit o tag con SRI.

  Las dependencias **de desarrollo** (PHPUnit, PHPCS/WPCS, Playwright, axe-core, Lighthouse CI y Lightning CSS) quedan **condicionadas a la autorización del dueño** para instalarlas en un entorno aislado (restricción 10).

### 2.4 Opciones del tema: `lmd_portal_options` (esquema)

- Opción única, `autoload = yes` (tamaño < 8 KB `[Probable]`), registrada con `register_setting( 'lmd_portal', 'lmd_portal_options', [ 'type' => 'object', 'sanitize_callback' => 'lmd_sanitize_portal_options', 'show_in_rest' => false ] )`.
- Se edita en el Customizer, panel **"Portal LMD"**, con controles `lmd_portal_options[<ruta>]`, `capability => edit_theme_options` y `validate_callback` que devuelve `WP_Error` con mensaje en español.
- **Sin valores por defecto ficticios:** los textos de contacto, URL y cifras arrancan vacíos y, si están vacíos, el bloque no se renderiza.

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:lmd_portal_options:1.0.0",
  "type": "object",
  "additionalProperties": false,
  "required": ["schema_version", "portada", "institucional", "enlaces_legales", "directorio", "medicion", "visibilidad"],
  "properties": {
    "schema_version": { "const": "1.0.0" },
    "portada": {
      "type": "object", "additionalProperties": false,
      "properties": {
        "texto_hero": { "type": "string", "maxLength": 160, "description": "Frase paraguas A o B aprobada (Copy §1). Vacío = solo H1" },
        "noticias": {
          "type": "object", "additionalProperties": false,
          "properties": {
            "estilo": { "enum": ["carrusel", "destacada"], "default": "destacada" },
            "categoria_id": { "type": "integer", "minimum": 0, "default": 0 },
            "carrusel_cantidad": { "type": "integer", "minimum": 2, "maximum": 5, "default": 4 },
            "lista_cantidad": { "type": "integer", "minimum": 0, "maximum": 3, "default": 3 }
          }
        },
        "indicadores_destacados": { "type": "array", "items": { "type": "integer", "minimum": 1 }, "maxItems": 4, "uniqueItems": true, "description": "IDs de posts lmd_indicador; los inválidos se ignoran al renderizar" },
        "servicios_cantidad": { "type": "integer", "minimum": 0, "maximum": 8, "default": 4 }
      }
    },
    "institucional": {
      "type": "object", "additionalProperties": false,
      "properties": {
        "nombre_legal": { "type": "string", "maxLength": 120 },
        "siglas": { "type": "string", "maxLength": 10 },
        "telefono": { "type": "string", "pattern": "^\\+?[0-9 ().-]{7,20}$" },
        "fax": { "type": "string", "pattern": "^\\+?[0-9 ().-]{7,20}$" },
        "correo": { "type": "string", "format": "email", "description": "Rechaza dominios distintos de lmd.gob.do salvo autorización" },
        "direccion": { "type": "string", "maxLength": 240 },
        "horario": { "type": "string", "maxLength": 120 },
        "redes": {
          "type": "object", "additionalProperties": false,
          "properties": {
            "facebook": { "type": "string", "format": "uri", "pattern": "^https://(www\\.)?facebook\\.com/" },
            "instagram": { "type": "string", "format": "uri", "pattern": "^https://(www\\.)?instagram\\.com/" },
            "x": { "type": "string", "format": "uri", "pattern": "^https://(www\\.)?x\\.com/" },
            "youtube": { "type": "string", "format": "uri", "pattern": "^https://(www\\.)?youtube\\.com/" },
            "threads": { "type": "string", "format": "uri", "pattern": "^https://(www\\.)?threads\\.(com|net)/" }
          }
        }
      }
    },
    "enlaces_legales": {
      "type": "object", "additionalProperties": false,
      "description": "IDs de página, no URL libres: elimina href=\"#\" por diseño. Rutas equivalentes de página: paginas.cookies, paginas.privacidad, paginas.terminos, paginas.accesibilidad",
      "properties": {
        "terminos_page_id": { "type": "integer", "minimum": 0 },
        "cookies_page_id": { "type": "integer", "minimum": 0, "description": "Política de cookies (decisión 2026-11-21: ruta paginas.cookies; coexiste con privacidad, terminos y accesibilidad, ya presentes en este bloque como *_page_id)" },
        "privacidad_page_id": { "type": "integer", "minimum": 0 },
        "faq_page_id": { "type": "integer", "minimum": 0 },
        "accesibilidad_page_id": { "type": "integer", "minimum": 0 },
        "como_publicamos_page_id": { "type": "integer", "minimum": 0 }
      }
    },
    "directorio": {
      "type": "object", "additionalProperties": false,
      "properties": {
        "metm_portal_url": { "type": "string", "format": "uri", "pattern": "^https://([a-z0-9-]+\\.)*municipalidadentusmanos\\.gob\\.do(/.*)?$" },
        "sig_url": { "type": "string", "format": "uri", "pattern": "^https://([a-z0-9-]+\\.)*gob\\.do(/.*)?$" },
        "datos_abiertos_org_url": { "type": "string", "format": "uri", "pattern": "^https://datos\\.gob\\.do/" }
      }
    },
    "medicion": {
      "type": "object", "additionalProperties": false,
      "properties": {
        "proveedor": { "enum": ["ninguno", "ga4"], "default": "ninguno", "description": "ga4 solo se activa con la constante LMD_GA4_MEASUREMENT_ID definida en wp-config.php (el ID de medición no se guarda en esta opción). Matomo sustituido por GA4 (2026-11-19)" },
        "consentimiento_version": { "type": "string", "pattern": "^[0-9]+$", "default": "1" }
      }
    },
    "visibilidad": {
      "type": "object", "additionalProperties": false,
      "description": "Solo interruptores que no rompen requisitos normativos (la barra de herramientas y el Identificador Oficial no son desactivables)",
      "properties": {
        "mostrar_agenda": { "type": "boolean", "default": false },
        "mostrar_testimonios": { "type": "boolean", "default": false },
        "mostrar_visor_sig": { "type": "boolean", "default": true },
        "mostrar_boletin": { "type": "boolean", "default": false }
      }
    }
  }
}
```

**Migración** (rutina en `inc/upgrade.php`, también expuesta como comando WP-CLI `wp lmd migrar-opciones [--dry-run]`):
- Se mapean **solo** las claves de `theme_mods_liga-municipal-dominicana` guardadas de forma explícita: contacto, redes, `lmd_slideshow_category` → `portada.noticias.categoria_id` y `lmd_home_map_url` → `directorio.sig_url`, cuando pasen la validación.
- **No se migran** `lmd_stats_*`, `lmd_contact_email` con dominio `ogtic.gob.do`, las URL `#` ni las agendas sin fecha.
- Los valores de [[Datos Institucionales Oficiales]] los carga el dueño desde el Customizer (Nivel 3 en producción).

### 2.5 Modelo de datos

```mermaid
erDiagram
  LMD_PORTAL_OPTIONS ||--o{ LMD_INDICADOR : "destaca (máx. 4)"
  POST ||--o{ POST_META_NOTICIA : tiene
  CERTIFICACION ||--|| META_CERTIFICACION : tiene
  LMD_INDICADOR ||--|| META_INDICADOR : tiene
  TRANSIENT_DIRECTORIO }o--|| METM : "cachea respuestas de"
```

**CPT `lmd_indicador`** (nuevo): `public => false`, `show_ui => true`, `supports => [title, revisions]` y capacidades mapeadas a `edit_pages` (rol Editor) `[Probable]`, a confirmar con el dueño. Metadatos registrados con `register_post_meta( 'lmd_indicador', …, [ 'single' => true, 'type' => …, 'sanitize_callback' => …, 'auth_callback' => fn() => current_user_can( 'edit_pages' ), 'show_in_rest' => false ] )`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:indicador:1.0.0",
  "type": "object",
  "required": ["etiqueta", "valor", "fuente_nombre", "fuente_url", "fecha_corte", "estado"],
  "properties": {
    "etiqueta": { "type": "string", "maxLength": 90, "description": "post_title" },
    "valor": { "type": "number" },
    "unidad": { "type": "string", "maxLength": 30 },
    "formato": { "enum": ["entero", "decimal_1", "porcentaje"], "default": "entero" },
    "fuente_nombre": { "type": "string", "minLength": 2, "maxLength": 120 },
    "fuente_url": { "type": "string", "format": "uri", "pattern": "^https://" },
    "fecha_corte": { "type": "string", "format": "date" },
    "fecha_publicacion": { "type": "string", "format": "date" },
    "umbral_frescura_dias": { "type": "integer", "minimum": 1, "maximum": 1825, "description": "Lo define data-analyst por indicador" },
    "metodologia_url": { "type": "string", "format": "uri" },
    "estado": { "enum": ["publicado", "en_revision"] }
  }
}
```

**Regla de render** `[Seguro]` según la nota de arte §5.3 y la restricción 8:
- **No se renderiza** si se cumple cualquiera de estas condiciones: falta algún campo `required`, `estado ≠ publicado`, `fecha_corte > hoy` o `fuente_url` no es `https`.
- **Se muestra como "Último dato disponible"** (chip stale) si `hoy − fecha_corte > umbral_frescura_dias`.
- Si no queda ningún indicador válido, la sección Dato no se renderiza.

**Metadatos del CPT `certificacion`** (se añaden a los existentes `iframe_url`, `tooltip` y `verificacion_url`):

| Meta | Tipo | Regla |
|---|---|---|
| `lmd_cert_norma` | string | Requerido. Patrón `^NORTIC [A-Z][0-9](-[0-9]{4}\|:[0-9]{4})$` `[Probable]` |
| `lmd_cert_fecha_emision` | date | Requerido |
| `lmd_cert_fecha_vencimiento` | date | Requerido. Se renderiza solo si `hoy ≤ vencimiento` |
| `lmd_cert_fecha_verificacion` | date | Requerido. Es la verificación manual en la OGTIC (el estado lo controla solo la OGTIC) |
| `lmd_cert_verificado_por` | integer (user ID) | Se asigna automáticamente al guardar |
| `iframe_url`, `verificacion_url` | uri | Allowlist de hosts `nortic.ogtic.gob.do` y `digeig.gob.do` `[Probable]`, a confirmar con las URL reales |

Si un sello no cumple la regla, no se muestra (sin texto "vencido"). Sin sellos vigentes, el bloque no existe. Noventa días antes del vencimiento se muestra un **aviso solo interno** en el administrador y en Site Health.

**Metadatos de noticias** (`post`), A2 4.02.d: `lmd_lugar` (string ≤ 80, requerido para publicar en portada), `lmd_fuente_autor` (string ≤ 120). El pie de foto sale del `caption` del adjunto, que debe incluir lugar, fecha y autor. Una noticia sin `lmd_lugar` no entra en la portada, aunque sí en el archivo `[Probable]`, a confirmar con Comunicaciones.

**Transients y caché** (inventario cerrado; cualquier clave nueva requiere ADR):

| Clave | Contenido | TTL | Cardinalidad máxima | Invalidación |
|---|---|---|---|---|
| `lmd_dir_prov_v2` | Provincias normalizadas | 24 h | 1 | TTL |
| `lmd_dir_prov_stale_v2` | Copia stale de provincias | 30 d | 1 | Se sobrescribe en cada éxito |
| `lmd_dir_lp_{hash}` | Entidades por (provincia ONE o todas, page ≤ 20, per_page ∈ {5, 10, 20}) **sin `q`** | 1 h | 33 × 20 × 3 = 1.980 (en la práctica ≤ 200) `[Probable]` | TTL |
| `lmd_dir_lp_st_{hash}` | Copia stale de lo anterior | 7 d | Ídem | Se sobrescribe en cada éxito |
| Búsqueda con `q` | **Solo** `wp_cache_*` (grupo `lmd_dir`, TTL 600 s) cuando `wp_using_ext_object_cache()`. Sin object cache **no se persiste** | 10 min | Acotada por la política de memoria del object cache | TTL |
| `lmd_dir_cb` | Estado del circuit breaker `{fallos, abierto_hasta}` | 120 s | 1 | Se reinicia con un éxito |
| `lmd_home_ids_{service\|post}` | **Arrays de IDs** (no objetos `WP_Query`) | 12 h | 2 | `save_post`, `trashed_post`, `before_delete_post` |
| `lmd_cifras_v1` | IDs de indicadores válidos | 1 h (la vigencia se evalúa en cada render) | 1 | `save_post_lmd_indicador` |
| `lmd_sellos_v1` | IDs y metadatos de certificaciones | 12 h (la vigencia se evalúa en cada render) | 1 | `save_post_certificacion` |
| `lmd_mapa_sitio_v1` | Árbol del mapa del sitio | 12 h | 1 | `save_post`, `wp_update_nav_menu` |

**Limpieza de legados:** `lmd_dir_prov_v1`, `lmd_dir_prov_stale_v1` y los `lmd_dir_q_*`/`lmd_dir_st_*` de búsqueda libre se borran **una sola vez** en `inc/upgrade.php` cuando sube `lmd_portal_db_version`. El borrado masivo por prefijo usa `$wpdb->delete` con `LIKE` preparado (Nivel 3 en producción, `--dry-run` primero). WordPress elimina a diario los transients caducados con `delete_expired_transients` `[Seguro]` (núcleo ≥ 4.9).

### 2.6 Directorio: flujo de consulta, caché y degradación

```mermaid
sequenceDiagram
  participant B as Navegador (home-portal.js)
  participant R as REST lmd/v1/directorio/entidades
  participant C as Caché acotada
  participant K as Circuit breaker (lmd_dir_cb)
  participant M as METM municipalidades/v1
  B->>R: GET ?provincia=25&page=1&per_page=5 (sin X-WP-Nonce)
  R->>R: validar args (esquema §3.3) → 400 tipificado si falla
  R->>C: get(clave acotada)
  alt hit fresco
    C-->>R: datos + actualizado_en
    R-->>B: 200 meta.frescura=vigente, Cache-Control public 300/600
  else miss
    R->>K: ¿abierto?
    alt cerrado
      R->>M: GET entidades (timeout 4 s, 1 cabecera de auth)
      alt 2xx JSON válido
        M-->>R: entidades
        R->>C: set fresco (1 h) + stale (7 d)
        R->>K: reset
        R-->>B: 200 meta.frescura=vigente
      else error / timeout / JSON inválido
        R->>K: fallos+1 (abre 60 s al 3.er fallo consecutivo)
        R->>C: get(stale)
        alt hay stale
          R-->>B: 200 status=stale, meta.frescura=desactualizado, aviso, Cache-Control public 60
        else sin stale
          R-->>B: 503 lmd_directorio_no_disponible + Retry-After 30, no-store
        end
      end
    else abierto
      R->>C: get(stale) → 200 desactualizado o 503 inmediato (sin esperar 4 s)
    end
  end
```

- **Sin mock:** en provincias, la rama "sin red y sin caché" pasa de fixtures `origin` a 503 tipificado `[Seguro]` (cambio sobre `directory-api.php:708-715`).
- **Catálogo de provincias para el `<select>`:** la lista estática de 32 demarcaciones (`inc/home.php:307-340`) **no es mock**: es la división territorial oficial. Se conserva como catálogo de referencia con estas condiciones:
  - Clave = código ONE.
  - Fuente y fecha declaradas en el diccionario de datos.
  - Verificada contra la ONE por data-analyst `[Probable]` (hoy está indexada por Term ID de METM y debe pasar al código ONE).
  - Solo alimenta el selector; nunca resultados de entidades.
- **Mensajes:** los textos de error y caché son los de [[Copy - UVP Voz y Pilares]] §4.5. El canal alterno es el correo institucional de [[Datos Institucionales Oficiales]] (leído de `lmd_portal_options.institucional.correo`, nunca fijo en el código).
- **Nonce:** los GET públicos del directorio **no envían** `X-WP-Nonce` y `wp_create_nonce` no se localiza para usuarios anónimos. Evita un 403 con páginas cacheadas más antiguas que la vida del nonce `[Probable]`.

### 2.7 Manejo de errores (sin mock)

| Situación | Comportamiento del servidor | Comportamiento de la interfaz |
|---|---|---|
| METM caído con caché stale | 200 `status: stale`, `meta.frescura: desactualizado`, `meta.actualizado_en` | Chip "Mostrando la última consulta guardada el {fecha}" |
| METM caído sin caché | 503 `lmd_directorio_no_disponible`, `Retry-After: 30`, `Cache-Control: no-store` | `role="alert"`, Reintentar y canal alterno |
| JSON inválido de METM | Igual que METM caído; se registra `lmd_directory_upstream_failed` con `codigo=json_invalido` | Ídem |
| Indicador incompleto o vencido | Se excluye; el log interno queda en nivel `notice` | La tarjeta no se renderiza; si no queda ninguna, desaparece la sección |
| Sello vencido o sin verificar | Se excluye | No se muestra |
| Opción sin valor (contacto, URL legal) | `lmd_get_option()` devuelve `null` | El ítem no se renderiza (sin `#`) |
| Fallo de PHP inesperado en REST | 500 `lmd_error_interno` sin traza ni mensaje técnico (A4-34) | Mensaje genérico de error |
| Sección editorial sin contenido | — | No se renderiza ni aparece en el menú (A2 4.01.h) |
| Mantenimiento | Solo del sitio completo, con 503 y `Retry-After`. **Se elimina el mantenimiento por página** (`inc/hooks/page-maintenance.php`, `meta-boxes/page-maintenance-meta.php`) | Página con identidad ([[Estructura/Narrativa-y-UX]] §5.7) |

### 2.8 Secretos y actualizador GitHub

**Constantes de `wp-config.php`** (aquí solo se documentan los nombres, nunca los valores):

| Constante | Uso | Sustituye a |
|---|---|---|
| `LMD_METM_API_TOKEN` | Token M2M hacia METM | `get_option('lmd_directory_api_key')`. Se aceptan **temporalmente** `METM_API_DIRECTORIO_TOKEN` y `LMD_DIRECTORY_API_KEY` durante una versión menor, con aviso en Site Health |
| `LMD_METM_API_BASE_URL` | URL base de METM (opcional) | `METM_API_BASE_URL` y `LMD_DIRECTORY_API_BASE_URL` (aceptadas temporalmente) |
| `LMD_METM_AUTH_SCHEME` | `bearer` o `x-api-key`: **una sola** cabecera, la que valide METM | Envío duplicado actual |
| `LMD_THEME_GITHUB_TOKEN` | Token de solo lectura (fine-grained, `contents:read` del repositorio) si se usa el actualizador | `get_option('LMD_github_token')` y la constante genérica `GITHUB_TOKEN` |
| `LMD_GITHUB_UPDATER_ENABLED` | `false` en producción | — |
| `LMD_PII_HASH_KEY` | Clave HMAC para identificadores de PII (§4.5). Solo P2 | — |

También se acepta leerlas desde el entorno con `getenv()` cuando el hosting inyecta variables. El orden es constante → `getenv` → nada; **nunca** `get_option`.

**Acciones:**
- Retirar la página de administración que imprime el token (`theme-github-updater.php:257-322`) o sustituirla por un indicador "Configurado por constante: sí/no".
- Limitar el filtro `http_request_args` a las URL exactas del endpoint de releases y del asset del repositorio fijado (owner/repo), en lugar de todo `github.com`.
- **Rotar** la clave de METM y el token de GitHub que estuvieron en `wp_options`, con acta, y borrar después esas opciones. Es Nivel 3.

**Opciones para el actualizador:**

| Opción | Descripción | Riesgo | Recomendación |
|---|---|---|---|
| A. **Desactivado en producción** | El despliegue lo hace TIC con un zip generado desde un tag firmado. Se publica su SHA-256 y se compara antes de instalar | Bajo | **Elegida para P1** |
| B. Actualizador endurecido | Se mantiene en el administrador, pero: sin actualización automática (`auto_update_theme` = false), repositorio fijado, verificación del checksum o de la firma del asset en `upgrader_pre_download` antes de instalar, y token de solo lectura en constante | Medio | Opcional en P2 si el dueño quiere actualizar desde el panel |
| C. Retirarlo del código | Se elimina el módulo | Bajo | Equivalente a A, pero sin la opción B en el futuro |

### 2.9 Fijación de CDN, SRI y build de CSS

| Recurso actual | Decisión | Dominio resultante |
|---|---|---|
| `cdn.tailwindcss.com` | **Se retira**; las utilidades pasan a clases `lmd-` | — |
| Google Fonts (DM Sans, Material Symbols) | **Se retiran**; Poppins autoalojada | — |
| `remixicon@2.5.0` como fuente en jsDelivr | **Se retira**; sprite SVG autoalojado | — |
| `highlight.js` en cdnjs | **Se retira** (no hay bloques de código en un portal institucional `[Probable]`) | — |
| `flagcdn.com` (selector de idioma) | **Se retira** junto con el selector (U11) | — |
| `lh3.googleusercontent.com` (vista previa del SIG) | **Se retira**; miniatura autoalojada o solo el enlace | — |
| Bootstrap 5.2.1 CSS y JS | CSS **vendorizado** en `assets/vendor/`; JS retirado de forma progresiva | — |
| `opticrd/ssd-lib` y `opticrd/official-header@latest` | **Se fijan** a un commit SHA o tag inmutable de jsDelivr con `integrity="sha384-…"` y `crossorigin="anonymous"`. Revisión trimestral de nuevas versiones (TIC). La URL exacta y el hash los calcula backend-dev sobre el archivo descargado | `cdn.jsdelivr.net` |

- **Resultado:** 1 dominio de terceros fijo (`cdn.jsdelivr.net`) y, 1 adicional de analítica (`googletagmanager.com`, GA4), que se carga solo tras el consentimiento `[Probable]`.
- La discrepancia `ssd-lib` frente a `sdd-lib` se resuelve con la nota de arte: la plantilla oficial del kit usa `ssd-lib`, así que se conserva el nombre del repositorio oficial y lo importante es fijar versión y SRI `[Probable]`.
- **Build de CSS:** **sin toolchain obligatorio en P1**. CSS nativo con `@layer` (`tokens, sdd, base, layout, components, utilities, print`) y custom properties, servido en ≤ 6 hojas con `filemtime` como versión (HTTP/2) `[Probable]`. En P2, opcionalmente, concatenación y minificación con Lightning CSS en CI, como dependencia de desarrollo (requiere autorización), que generaría `assets/dist/*.min.css` en el artefacto.

### 2.10 SEO y navegación

| Pieza | Diseño | Brecha |
|---|---|---|
| Meta description, canonical, OG y Twitter Card | Se generan en `inc/seo.php` dentro de `wp_head` (prioridad 1); `header.php` del padre deja de imprimirlos. Descripción: extracto o primeras 155 letras → `portada.texto_hero` en la portada → `bloginfo('description')`. `og:image`: imagen destacada o logo institucional. Si hay un plugin SEO activo, `lmd_seo_enabled` se desactiva para evitar duplicados | E3, E5 |
| `<title>` | `add_theme_support('title-tag')` con el filtro `document_title_parts`. En portada, solo "Liga Municipal Dominicana (LMD)" (A2 7.01.m). En el resto, "Página · Liga Municipal Dominicana". En búsqueda, "{n} resultados para '{término}' · Búsqueda · Liga Municipal Dominicana" | E1 |
| JSON-LD | `GovernmentOrganization` en todas las páginas: `name`, `alternateName` "LMD", `url`, `logo`, `address`, `telephone`, `email` y `sameAs` (las 5 redes de [[Datos Institucionales Oficiales]]), todo leído de opciones. `WebSite` con `SearchAction` (`/?s={search_term_string}`) en la portada. `BreadcrumbList` en páginas internas. `NewsArticle` en noticias (`headline`, `datePublished`, `dateModified`, `author`, `image`, `contentLocation` desde `lmd_lugar`). Se imprime con `wp_json_encode` y `JSON_UNESCAPED_SLASHES \| JSON_HEX_TAG` | E11 |
| `sitemap.xml` | Se usa el sitemap del núcleo (`/wp-sitemap.xml`, WP ≥ 5.5) `[Seguro]`. `/sitemap.xml` responde 301 a `/wp-sitemap.xml` mediante una regla de reescritura del tema. Se excluyen los CPT no públicos (`certificacion`, `testimonial`, `lmd_indicador`) con `wp_sitemaps_post_types`. Línea `Sitemap:` en `robots.txt` con el filtro `robots_txt` | E8 |
| `/mapa-del-sitio/` | Plantilla `page-mapa-del-sitio.php` en el padre, asignada a la página con slug `mapa-del-sitio` (la crea el dueño, Nivel 3). Renderiza el menú `primary`, el árbol de páginas, las categorías de noticias y los enlaces del pie. Cache `lmd_mapa_sitio_v1` | E6 |
| `search.php` | `found_posts` como conteo total. Conteo por tipo (Páginas y Noticias) con consultas `fields => ids`, `posts_per_page => 1` y `no_found_rows => false`, cacheadas 10 min por término normalizado en object cache (sin object cache, sin persistencia). Consulta vacía (`s` presente pero vacío tras `trim`): se renderiza `search.php` con "Escriba una palabra para buscar." sin ejecutar la consulta. `noindex` con `wp_robots`. `maxlength="100"` y `required` en todos los formularios. El grupo "Directorio" queda en P2 (P-UX3) | U19, U20, E9 |
| Migas | `lmd_breadcrumbs()`: Inicio › ancestros › actual. Noticias: Inicio › Noticias › {título corto}. Búsqueda: Inicio › Búsqueda. 404: Inicio › Página no encontrada | U4 |
| Barra de herramientas | `lmd_toolbar()`. Imprimir y PDF usan `window.print()` (DS-15). Correo usa `mailto:` con el asunto y la URL canónica codificados. Tamaño de texto y contraste usan `localStorage` (`lmd.pref.v1`); un script inline mínimo en `<head>` (antes de las hojas) aplica `data-lmd-text-size` y `data-lmd-contrast` para evitar parpadeo. Si se adopta CSP, ese script lleva nonce o hash | U13, A22 |
| RSS | `add_theme_support('automatic-feed-links')` para declarar `/feed/` del núcleo `[Probable]`: verificar que ya esté en `theme-setup.php` | Pilar 4 |

### 2.11 Rendimiento y presupuestos

No hay línea base `[Seguro]`, así que los presupuestos son **objetivos de diseño** `[Probable]`. Los umbrales de Core Web Vitals son los "buenos" publicados en web.dev `[Seguro]`.

| Métrica (móvil, p75) | Presupuesto |
|---|---|
| LCP | ≤ 2,5 s |
| INP | ≤ 200 ms |
| CLS | ≤ 0,1 |
| TTFB (HTML de portada) | ≤ 0,8 s, sujeto a servidor y caché de página (fuera del tema) |
| CSS propio (gzip) | ≤ 60 KB en total |
| JS propio en portada (gzip, sin `official-header`) | ≤ 40 KB |
| Fuentes | 4 woff2 ≤ 100 KB en total; `preload` solo del peso 400 |
| Dominios de terceros | ≤ 2 |
| Recursos de terceros bloqueantes en `<head>` | 0 |
| Imagen LCP | `fetchpriority="high"`, `width`/`height` y `srcset`; resto con `loading="lazy"` |
| Llamadas a METM por vista de portada | 0 en el render del servidor (el directorio se hidrata en el cliente) |

Medición: Lighthouse CI en entorno aislado (EP-18) y analítica de campo con Web Vitals solo si hay consentimiento ([[Matriz de Eventos de Medicion]]). Esto alimenta el sistema de métricas de A2 5.04.2.

### 2.12 Seguridad

- **Entradas:** argumentos REST con `validate_callback` y `sanitize_callback` según el esquema de §3. En `$_POST` y `$_GET`, siempre `wp_unslash` antes de sanitizar (corrige `organigrama-meta.php:157,176` y `carta-reporte-meta.php:119-128`) `[Seguro]`. Opciones con `sanitize_callback` por clave y allowlists de host.
- **Salidas:** `esc_html`, `esc_attr`, `esc_url` y `wp_kses_post` según el contexto; JSON-LD con `wp_json_encode`.
- **Escrituras privilegiadas:** nonce y `current_user_can` (ya presentes en los meta-boxes `[Seguro]`); el CPT `lmd_indicador` con capacidades explícitas.
- **REST:** solo GET públicos. `permission_callback` con nombre (`lmd_rest_permiso_lectura_publica`) y excepción documentada en OpenAPI: datos públicos de solo lectura, sin autenticación (respuesta a A4-30, que no es obligatoria). El rate limiting se aplica en el servidor web o el WAF (TIC), no en el tema, porque contar en la base de datos costaría escrituras `[Probable]`.
- **SSRF:** `wp_remote_get` con `reject_unsafe_urls` (ya presente `[Seguro]`) y base URL solo desde constante.
- **Cabeceras** (servidor; el tema solo las recomienda): `Content-Security-Policy` primero en `Report-Only`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` restrictiva, `X-Content-Type-Options: nosniff` y HSTS.
- **Artefacto productivo:** sin `tests/`, fixtures ni scripts de QA en vivo (A4 6.03.f), mediante `.gitattributes` con `export-ignore` o una lista de exclusión en el empaquetado.
- **Higiene:** se retira el acceso a `wp-login` desde el tema (ya cumple `[Seguro]`). El prefijo `LMD_` pasa a `lmd_` en P2 (EP-35) con alias deprecados durante una versión.

### 2.13 Observabilidad

- **Logs estructurados:** la función `lmd_log( string $nivel, string $evento, array $contexto )` escribe una línea JSON en `error_log` solo si `WP_DEBUG_LOG` está activo o si `LMD_LOG_LEVEL` está definido. Nunca registra PII, tokens ni la consulta completa (solo longitud y si había provincia).
- **Eventos internos:** acción `lmd_directory_upstream_failed` (código, latencia en ms, endpoint) y apertura del circuit breaker.
- **Site Health** (`site_status_tests`):
  - METM accesible (llamada real con timeout de 4 s, solo en la prueba asíncrona).
  - Secretos definidos como constantes y ninguno en `wp_options`.
  - Actualizador desactivado en producción.
  - Sellos que vencen en ≤ 90 días.
  - Indicadores que superan su umbral de frescura.
  - Plugin SEO o de analítica duplicando las salidas del tema.
- **Monitoreo externo** (TIC): uptime de `/wp-json/lmd/v1/directorio/provincias` con alerta si hay un 503 sostenido > 10 min.

### 2.14 Estrategia de pruebas

| Capa | Herramienta | Alcance | Estado |
|---|---|---|---|
| Sintaxis | `php -l` en cada archivo PHP modificado | Obligatorio (instrucciones del proyecto) | Disponible si hay PHP |
| Estándar | PHPCS con WordPress-Coding-Standards | Todo `inc/` y las plantillas | Requiere autorización para Composer de desarrollo |
| Unidad e integración PHP | PHPUnit con la librería de pruebas de WordPress (`wp-env` en Docker o WordPress local aislado con base de datos de pruebas) y Yoast PHPUnit Polyfills `[Probable]` | Ver casos abajo | Requiere autorización (entorno aislado) |
| JS estático (existente) | `node tests/js/test-qa-directory-reactive.js`, `test-qa-directory-cache.js`, `test-directory-province-reset.js` (aserciones con `fs`) `[Seguro]` | Combobox, LRU, reinicio de provincia | Disponible; se mueven a `tests/js/` |
| E2E y accesibilidad | Playwright + axe-core; Nu Html Checker; pruebas manuales con NVDA y VoiceOver; zoom al 200 % y reflujo a 320 px | Portada (ambos estilos de Actualidad), directorio (estados), búsqueda, noticia, 404, toolbar y banner | Requiere autorización |
| Rendimiento | Lighthouse CI con los presupuestos de §2.11 | Portada, noticia, búsqueda | Requiere autorización |
| Legado moderno | `npx modern-web-guidance@latest legacy-scan .` [HV-FE-001] | Plantillas y JS | Requiere autorización (`npx`) |
| Integración en vivo con METM | `tests/test-live-metm-qa.php` | Solo en staging y de forma manual | Fuera del artefacto |

**Casos PHPUnit mínimos** (METM simulado con `pre_http_request` del núcleo):
1. `normalize_entity` con variantes de nombres.
2. `resolve_provincia`: ONE → Term ID.
3. Upstream caído sin caché → 503 tipificado y **sin fixtures** (provincias y entidades).
4. Upstream caído con stale → 200 `desactualizado`.
5. Circuit breaker abierto → no hay llamada HTTP.
6. JSON inválido → 503.
7. Allowlist de ficha (host METM y `https`).
8. Una búsqueda con `q` no crea transients.
9. Ninguna petición de provincias ejecuta `delete_transient`.
10. Indicador incompleto o futuro → excluido.
11. Sello vencido → excluido.
12. Sanitización de `lmd_portal_options` (rechaza `#`, dominios no permitidos y claves extra).
13. Migración `--dry-run` sin escrituras.
14. Secretos: con la opción presente y sin constante, el token **no** se usa.
15. `/sitemap.xml` redirige con 301.
16. `search.php` con consulta vacía no ejecuta `WP_Query`.
17. JSON-LD válido (decodificable y con los tipos esperados).
18. Las plantillas del hijo emiten un solo `<main>`.

---

## 3. Contratos de API y Endpoints de Integración

### 3.1 Principios de la API `lmd/v1`

- **Base:** `https://lmd.gob.do/wp-json/lmd/v1`. Solo GET, JSON en objeto, UTF-8, sin estado (A4-24 a A4-38 ya en Cumple `[Seguro]`).
- **Versionado:** versión mayor en la ruta (`v1`). Versión semántica de la API en `info.version` del OpenAPI (sube de `1.0.0` a **`1.1.0`** con este ADR). **No hay versión en parámetros ni cabeceras** (A4-43).
- **Política de cambio:** cambios aditivos → versión menor. Retirar un campo → se marca `deprecated` en OpenAPI durante al menos una versión menor y se retira solo en `v2`. Al publicarse `v2`, `v1` se mantiene 6 meses `[Probable]`, plazo a aprobar por el dueño (A4-44).
- **Consumidores conocidos:** el propio portal (`home-portal.js`) `[Seguro]`. Cualquier tercero es consumidor no registrado.
- **Licencia de los datos:** ODbL-1.0 `[Probable]`, por coherencia con los conjuntos de datos.gob.do (A4-06); la confirma Jurídica.
- **Contrato publicado:** `GET /lmd/v1/openapi` devuelve `api/openapi-lmd-v1.json`. Además, cada ruta declara `schema` en `register_rest_route` (diccionario de datos, A4-19), visible con `OPTIONS`.

**Cabeceras de respuesta por caso:**

| Caso | Status | `Cache-Control` | Otras |
|---|---|---|---|
| Éxito, dato vigente | 200 | `public, max-age=300, stale-while-revalidate=600` | `Content-Type: application/json; charset=UTF-8` |
| Éxito con caché stale | 200 | `public, max-age=60` | — |
| Error de validación | 400 | `no-store` | — |
| No encontrado | 404 | `public, max-age=60` | — |
| Servicio no disponible | 503 | `no-store` | `Retry-After: 30` |
| Error interno | 500 | `no-store` | — |
| `GET /openapi` | 200 | `public, max-age=3600` | — |

Se **retira** la cabecera `X-LMD-Data-Source` y el campo `data_source` se marca `deprecated` (A4-34). La información útil para el usuario se expresa en `meta.frescura` y `meta.actualizado_en`.

### 3.2 Esquema de error tipificado (uniforme para todo `lmd/v1`)

Se conserva el sobre de WordPress (`code`, `message`, `data`) para que los errores del núcleo (`rest_invalid_param`) se normalicen con el mismo formato. El filtro `rest_request_after_callbacks` solo actúa en el namespace `lmd/v1`.

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:api-error:1.0.0",
  "type": "object",
  "additionalProperties": false,
  "required": ["code", "message", "data"],
  "properties": {
    "code": { "type": "string", "pattern": "^lmd_[a-z0-9_]+$" },
    "message": { "type": "string", "description": "Español, sin detalles técnicos internos" },
    "data": {
      "type": "object",
      "additionalProperties": false,
      "required": ["status", "type"],
      "properties": {
        "status": { "type": "integer", "enum": [400, 404, 429, 500, 502, 503] },
        "type": { "type": "string", "pattern": "^urn:lmd:api:error:[a-z0-9-]+$" },
        "errors": {
          "type": "array",
          "items": {
            "type": "object", "required": ["campo", "motivo"],
            "properties": { "campo": { "type": "string" }, "motivo": { "type": "string" } }
          }
        },
        "retry_after": { "type": "integer", "minimum": 1 },
        "alternativa_url": { "type": "string", "format": "uri" }
      }
    }
  }
}
```

**Catálogo de errores:**

| HTTP | `code` | `type` | Cuándo |
|---|---|---|---|
| 400 | `lmd_parametro_invalido` | `urn:lmd:api:error:parametro-invalido` | Falla la validación de argumentos (incluye `rest_invalid_param` normalizado, con `errors[]`) |
| 404 | `lmd_entidad_no_encontrada` | `urn:lmd:api:error:entidad-no-encontrada` | `/entidades/{id}` no existe en METM |
| 429 | `lmd_demasiadas_solicitudes` | `urn:lmd:api:error:limite` | Solo si TIC activa un límite en el servidor y lo propaga |
| 500 | `lmd_error_interno` | `urn:lmd:api:error:interno` | Excepción no controlada (sin traza) |
| 502 | `lmd_origen_respuesta_invalida` | `urn:lmd:api:error:origen-invalido` | Uso interno; hacia el público se expone como 503 |
| 503 | `lmd_directorio_no_disponible` | `urn:lmd:api:error:no-disponible` | METM no responde y no hay stale; incluye `retry_after: 30` y `alternativa_url` (portal METM) |

Ejemplo:

```json
{ "code": "lmd_directorio_no_disponible", "message": "El directorio no está disponible en este momento.", "data": { "status": 503, "type": "urn:lmd:api:error:no-disponible", "retry_after": 30, "alternativa_url": "https://municipalidadentusmanos.gob.do" } }
```

### 3.3 `GET /directorio/provincias` (existente → v1.1)

Request: sin parámetros.

Response 200:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:provincias-respuesta:1.1.0",
  "type": "object",
  "required": ["status", "meta", "provincias"],
  "properties": {
    "status": { "enum": ["success", "stale"] },
    "meta": { "$ref": "#/$defs/meta" },
    "provincias": {
      "type": "array", "maxItems": 32,
      "items": {
        "type": "object",
        "required": ["codigo_one", "nombre"],
        "properties": {
          "codigo_one": { "type": "string", "pattern": "^[0-9]{2}$" },
          "nombre": { "type": "string" },
          "slug": { "type": "string", "pattern": "^[a-z0-9-]+$" },
          "id": { "type": "string", "deprecated": true, "description": "Term ID interno de METM; se retira en v2" }
        }
      }
    },
    "data_source": { "type": "string", "deprecated": true },
    "timestamp": { "type": "integer", "deprecated": true },
    "notice": { "type": "string", "deprecated": true, "description": "Sustituido por meta.aviso" }
  },
  "$defs": {
    "meta": {
      "type": "object",
      "required": ["frescura", "actualizado_en", "fuente"],
      "properties": {
        "frescura": { "enum": ["vigente", "desactualizado"] },
        "actualizado_en": { "type": "string", "format": "date-time", "description": "Momento en que el dato se obtuvo de METM" },
        "fuente": {
          "type": "object", "required": ["nombre", "url"],
          "properties": { "nombre": { "const": "Municipalidad en tus Manos (METM), sistema de la LMD" }, "url": { "type": "string", "format": "uri" } }
        },
        "aviso": { "type": ["string", "null"] }
      }
    }
  }
}
```

Errores: 503 `lmd_directorio_no_disponible` (§3.2). **Ya no hay fixtures.**

### 3.4 `GET /directorio/entidades` (existente → v1.1)

Request (query), con esquema equivalente a los `args` actuales más `codigo_one`:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:entidades-consulta:1.1.0",
  "type": "object",
  "additionalProperties": false,
  "properties": {
    "q": { "type": "string", "maxLength": 100, "description": "Se cachea en el servidor solo con object cache" },
    "provincia": { "type": "string", "pattern": "^[0-9]{2}$", "description": "Código ONE. Durante v1 también acepta slug o Term ID (deprecado)" },
    "page": { "type": "integer", "minimum": 1, "maximum": 100, "default": 1 },
    "per_page": { "type": "integer", "enum": [5, 10, 20, 50], "default": 5 }
  }
}
```

Response 200:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:entidades-respuesta:1.1.0",
  "type": "object",
  "required": ["status", "meta", "pagination", "entidades"],
  "properties": {
    "status": { "enum": ["success", "stale"] },
    "meta": { "$ref": "urn:lmd:schema:provincias-respuesta:1.1.0#/$defs/meta" },
    "pagination": {
      "type": "object",
      "required": ["total_items", "total_pages", "current_page", "per_page", "has_more"],
      "properties": {
        "total_items": { "type": "integer", "minimum": 0 },
        "total_pages": { "type": "integer", "minimum": 1 },
        "current_page": { "type": "integer", "minimum": 1 },
        "per_page": { "type": "integer" },
        "has_more": { "type": "boolean" }
      }
    },
    "entidades": { "type": "array", "items": { "$ref": "#/$defs/entidad" } }
  },
  "$defs": {
    "entidad": {
      "type": "object",
      "required": ["id", "nombre", "tipo", "tipo_label", "provincia_codigo_one", "provincia_nombre", "has_ficha"],
      "properties": {
        "id": { "type": "string", "pattern": "^[A-Za-z0-9_-]{1,64}$" },
        "nombre": { "type": "string" },
        "tipo": { "enum": ["ayuntamiento", "junta_distrito"] },
        "tipo_label": { "enum": ["Ayuntamiento", "Junta de distrito municipal"] },
        "municipio": { "type": "string" },
        "provincia_codigo_one": { "type": "string", "pattern": "^[0-9]{2}$" },
        "provincia_nombre": { "type": "string" },
        "provincia_id": { "type": "string", "deprecated": true },
        "has_ficha": { "type": "boolean" },
        "ficha_url": { "type": "string", "description": "Vacío o URL https con host en la allowlist de METM" },
        "ficha": {
          "type": ["object", "null"],
          "required": ["url", "externa", "destino"],
          "properties": {
            "url": { "type": "string", "format": "uri", "pattern": "^https://([a-z0-9-]+\\.)*municipalidadentusmanos\\.gob\\.do/" },
            "externa": { "const": true },
            "destino": { "const": "Municipalidad en tus Manos (METM)" }
          }
        }
      }
    }
  }
}
```

Errores: 400 `lmd_parametro_invalido` (por ejemplo, `{ "campo": "per_page", "motivo": "Debe ser 5, 10, 20 o 50." }`) y 503 `lmd_directorio_no_disponible`.

### 3.5 Endpoint de ficha: `GET /directorio/entidades/{id}` (nuevo, P2; resuelve A4-28)

Devuelve la entidad y su ficha en METM. **No hay página interna** (P-UX1). La interfaz sigue usando `ficha` del listado; este recurso es para enlaces profundos, para la búsqueda general (P-UX3) y para cumplir "URI que identifica un único recurso".

- **Request:** `id` en la ruta, con `pattern ^[A-Za-z0-9_-]{1,64}$`.
- **Response 200:** objeto `{ "meta": {…}, "entidad": <$defs/entidad de §3.4> }`.
- **Errores:**
  - 404 `lmd_entidad_no_encontrada`.
  - 503 `lmd_directorio_no_disponible`.
  - Si la entidad existe pero no tiene ficha válida: 200 con `has_ficha: false` y `ficha: null`. No se trata como error: es un estado del dato.
- **Caché:** transient por ID solo con object cache; sin él, sin persistencia (cardinalidad no acotada).
- **Dependencia:** METM expone `GET {base}/entidades/{id}` `[Probable]` (referenciado en `tests/test-live-metm-qa.php:467-469`). Se confirma en EP-03.

### 3.6 `GET /cifras` (nuevo, P1)

Indicadores válidos según la regla de §2.5. La portada los renderiza en el servidor con la misma función PHP (sin ida y vuelta REST). El endpoint los expone para terceros y para auditoría.

- **Request:** `destacados` (boolean, default `true`). Con `false` devuelve todos los publicados y válidos (máximo 50).
- **Response 200:**

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:cifras-respuesta:1.0.0",
  "type": "object",
  "required": ["meta", "items"],
  "properties": {
    "meta": {
      "type": "object", "required": ["generado_en", "total"],
      "properties": { "generado_en": { "type": "string", "format": "date-time" }, "total": { "type": "integer", "minimum": 0 } }
    },
    "items": {
      "type": "array", "maxItems": 50,
      "items": {
        "type": "object",
        "required": ["id", "etiqueta", "valor", "valor_formateado", "fuente", "fecha_corte", "estado_frescura"],
        "properties": {
          "id": { "type": "integer" },
          "etiqueta": { "type": "string" },
          "valor": { "type": "number" },
          "unidad": { "type": ["string", "null"] },
          "valor_formateado": { "type": "string", "description": "Formateado con number_format_i18n según el locale del sitio" },
          "fuente": { "type": "object", "required": ["nombre", "url"], "properties": { "nombre": { "type": "string" }, "url": { "type": "string", "format": "uri" } } },
          "fecha_corte": { "type": "string", "format": "date" },
          "fecha_publicacion": { "type": ["string", "null"], "format": "date" },
          "estado_frescura": { "enum": ["vigente", "desactualizado"] },
          "metodologia_url": { "type": ["string", "null"], "format": "uri" }
        }
      }
    }
  }
}
```

- **Lista vacía:** `items: []` con status 200. **Nunca** se rellena.
- **Errores:** 400 `lmd_parametro_invalido`; 500 `lmd_error_interno`.
- **Indicadores calculados desde METM** (por ejemplo, "Entidades registradas en el directorio"): **solo en P2** y solo si METM expone una **fecha de actualización del dato** (no basta con la fecha de la consulta). Sin fecha de corte del origen, la cifra no se publica `[Seguro]` según la regla de Copy §2.3.

### 3.7 `GET /openapi` (nuevo, P2; el archivo se redacta en P1)

Esqueleto (el archivo completo lo genera backend-dev a partir de los esquemas de este ADR):

```yaml
openapi: 3.1.0
info:
  title: API pública del Portal LMD
  version: 1.1.0
  description: Datos públicos de solo lectura. Sin autenticación (excepción documentada a A4 6.02.e.ii).
  license: { name: ODbL-1.0, identifier: ODbL-1.0 }   # a confirmar con Jurídica
  contact: { email: info@lmd.gob.do }
servers:
  - url: https://lmd.gob.do/wp-json/lmd/v1
paths:
  /directorio/provincias:
    get:
      operationId: listarProvincias
      responses:
        '200': { description: Catálogo, content: { application/json: { schema: { $ref: '#/components/schemas/ProvinciasRespuesta' } } } }
        '503': { $ref: '#/components/responses/NoDisponible' }
  /directorio/entidades:
    get:
      operationId: buscarEntidades
      parameters:
        - { name: q, in: query, schema: { type: string, maxLength: 100 } }
        - { name: provincia, in: query, schema: { type: string, pattern: '^[0-9]{2}$' } }
        - { name: page, in: query, schema: { type: integer, minimum: 1, maximum: 100, default: 1 } }
        - { name: per_page, in: query, schema: { type: integer, enum: [5, 10, 20, 50], default: 5 } }
      responses:
        '200': { description: Resultados, content: { application/json: { schema: { $ref: '#/components/schemas/EntidadesRespuesta' } } } }
        '400': { $ref: '#/components/responses/ParametroInvalido' }
        '503': { $ref: '#/components/responses/NoDisponible' }
  /directorio/entidades/{id}:
    get:
      operationId: obtenerEntidad
      parameters: [ { name: id, in: path, required: true, schema: { type: string, pattern: '^[A-Za-z0-9_-]{1,64}$' } } ]
      responses:
        '200': { description: Entidad y ficha METM }
        '404': { $ref: '#/components/responses/NoEncontrada' }
        '503': { $ref: '#/components/responses/NoDisponible' }
  /cifras:
    get:
      operationId: listarCifras
      responses:
        '200': { description: Indicadores con fuente y fecha de corte, content: { application/json: { schema: { $ref: '#/components/schemas/CifrasRespuesta' } } } }
components:
  schemas: { ProvinciasRespuesta: {}, EntidadesRespuesta: {}, CifrasRespuesta: {}, Error: {} }   # §3.2–3.6
  responses:
    NoDisponible: { description: Servicio no disponible, headers: { Retry-After: { schema: { type: integer } } }, content: { application/json: { schema: { $ref: '#/components/schemas/Error' } } } }
    ParametroInvalido: { description: Parámetro inválido, content: { application/json: { schema: { $ref: '#/components/schemas/Error' } } } }
    NoEncontrada: { description: No encontrada, content: { application/json: { schema: { $ref: '#/components/schemas/Error' } } } }
```

### 3.8 Contrato con METM (la LMD como consumidora)

| Aspecto | Contrato |
|---|---|
| Base | Constante `LMD_METM_API_BASE_URL` (por defecto el namespace `municipalidades/v1` de METM) `[Seguro]` en código |
| Autenticación | **Una** cabecera según `LMD_METM_AUTH_SCHEME` (`Authorization: Bearer` o `X-API-Key`), la que valide METM (EP-03) |
| Cabeceras de solicitud | `Accept: application/json`, `User-Agent: LMD-Portal/<versión>`. Sin cuerpo (GET) |
| Timeout | 4 s; sin reintentos síncronos; circuit breaker de 3 fallos → 60 s |
| `GET provincias` | Campos consumidos: `id` (Term ID), `nombre`, `codigo_oficial` (ONE), `slug` |
| `GET entidades` | Parámetros enviados: `search`, `provincia_id` (Term ID resuelto), `page` y `per_page`. **Se deja de enviar** `q` y `provincia` duplicados cuando METM confirme sus nombres. Campos consumidos: `id`, `nombre`, `tipo`, `municipio{id,nombre}`, `provincia{id,nombre,codigo_oficial}`, `ficha_oficial_url`, `pagination{total,total_pages,page}` |
| `GET entidades/{id}` | Mismos campos (P2) |
| Campos pedidos a METM (EP-03) | `actualizado_en` por respuesta o por registro (para la frescura real y para cifras derivadas); confirmar que `codigo_oficial` está siempre presente |
| ID de provincia | Público: **código ONE**. Interno: Term ID de METM. El mapa ONE → Term ID se obtiene de `codigo_oficial` en la caché de provincias; el diccionario estático es solo respaldo y se verifica en una prueba (A4-17/18) |
| Ficha | `ficha_oficial_url` solo se acepta con `https` y host en `LMD_METM_FICHA_HOSTS` (por defecto el dominio de METM) |
| Degradación | §2.6: stale (provincias 30 d, listados por provincia 7 d) → 503 tipificado con `alternativa_url` hacia el portal METM. **Nunca fixtures** |
| Redistribución | Los datos son de la propia LMD, así que el riesgo A4-07 queda mitigado `[Probable]`. Se documenta la licencia en OpenAPI |

```mermaid
sequenceDiagram
  participant P as Portal LMD (padre)
  participant M as METM
  P->>M: GET /provincias (auth 1 cabecera)
  M-->>P: [{id, nombre, codigo_oficial, slug}]
  P->>P: mapa ONE→Term ID; caché 24 h / stale 30 d
  P->>M: GET /entidades?search=&provincia_id=<TermID>&page&per_page
  M-->>P: {entidades[], pagination}
  P->>P: normalizar (ONE canónico, allowlist de ficha, tipo_label)
```

---

## 4. Especificación Server-Side CAPI (Meta / Google) con Algoritmo SHA-256 para PII

### 4.1 Declaración de no aplicabilidad de CAPI

- La LMD **no tiene inversión en medios pagados** ni objetivos de conversión publicitaria `[Probable]` (Perfil-Cliente §2.2: "Paid media no aplica a una entidad pública"; confirmado en el encargo).
- Por lo tanto **no aplican**: Meta Conversions API, Meta Pixel, Google Ads Enhanced Conversions, ni tags de remarketing.
- **Queda prohibido** instalar píxeles publicitarios en el portal: añadirían terceros (A2 5.04.2.ii) y tratamiento de datos sin finalidad (Ley 172-13).
- Si en el futuro hubiera campañas pagadas, se necesitaría un ADR nuevo con base legal aprobada por Jurídica.

La sección se adapta a lo que sí aplica: **medición institucional con consentimiento** (A2 5.04.3: herramienta estadística con informes al CIGETIC) y **tratamiento de PII con SHA-256** donde exista.

### 4.2 Herramienta de analítica: GA4 (decisión del dueño)

**Decisión del dueño (2026-11-19):** se usa **Google Analytics 4**. **Matomo queda sustituido por GA4** (la recomendación anterior se retira). Al ser un servicio de Google no hay alojamiento propio ni coste de infraestructura que decidir. Referencia: [[Decision - Aprobacion ADR Sistema 2026-11-19]].

| Aspecto | Resolución |
|---|---|
| Carga | El tema padre carga `gtag.js` con **Consent Mode v2**, solo tras el consentimiento (modo **básico** propuesto: ningún tag ni solicitud a Google antes de aceptar). No se usa Site Kit hasta auditar ese plugin (su estado en producción se verifica en EP-01) |
| ID de medición | Constante de configuración `LMD_GA4_MEASUREMENT_ID` en `wp-config.php` `[Probable]` como nombre. **No** va en `lmd_portal_options`, ni en el esquema `medicion`, ni en el código versionado. Lo entrega la LMD |
| Consentimiento | Por defecto `analytics_storage`, `ad_storage`, `ad_user_data` y `ad_personalization` = `denied`. Solo `analytics_storage` pasa a `granted` al aceptar. Los permisos de publicidad se **deniegan siempre** |
| Privacidad | Ningún evento antes del consentimiento. Sin PII ni texto libre en eventos. IP anonimizada (GA4 no almacena IP completas). Sin User-ID, Google Signals ni remarketing |
| Eventos excluidos | No se miden eventos de tamaño de texto ni de contraste (pueden inferir una discapacidad) |
| Terceros | +1 dominio (`googletagmanager.com`), solo tras el consentimiento |
| Informes para el CIGETIC (A2 5.04.3) | Informes, exploraciones y Looker Studio; exportables |
| Riesgos asumidos `[Probable]` | Datos en Google (transferencia internacional, la valida Jurídica); mide solo a quien consiente; retención y muestreo limitados en exploraciones |
| Activación | Nivel 3: crear la propiedad y obtener el ID de medición requieren confirmación del dueño. Mientras no exista la constante, `medicion.proveedor = "ninguno"` |

### 4.3 Consentimiento (Ley 172-13) y banner

```mermaid
flowchart TD
  A[Primera visita] --> B{¿lmd_consent con versión vigente?}
  B -- No --> C[Banner no modal bajo la cabecera<br/>Aceptar · Rechazar · Ver política]
  B -- Sí, medición=1 --> D[Cargar gtag.js y pasar analytics_storage a granted]
  B -- Sí, medición=0 --> E[Sin medición]
  C -- Aceptar --> F[Guardar consentimiento v=N, medicion=1, fecha] --> D
  C -- Rechazar --> G[Guardar medicion=0] --> E
  C -- Sin elección --> E
  J[Pie: Preferencias de privacidad] --> C
```

- **Banner:**
  - Componente propio (`template-parts/components/consentimiento.php` y `consent.js`), sin CMP de terceros.
  - Microcopy de [[Copy - UVP Voz y Pilares]] §4.2, con dos botones del **mismo peso visual**.
  - `role="region"` con `aria-label="Preferencias de privacidad"`, operable con teclado y sin tapar el foco (WCAG 2.4.11). No bloquea el contenido.
- **Registro del consentimiento:** cookie de primera parte **necesaria** `lmd_consent`. Valor `v{versión}.m{0|1}.{AAAAMMDD}`, `Secure`, `SameSite=Lax`, máximo 12 meses. No se guarda en el servidor ni se asocia a personas. Si sube `medicion.consentimiento_version`, se vuelve a preguntar.
- **Antes del consentimiento:** **ningún** script, evento ni cookie de medición, ni solicitud a Google. El estado `denied` por defecto de Consent Mode v2 se declara solo en local, sin red. `consentimiento_decision` es un registro local, no un evento de GA4.
- **Retirar el consentimiento:** el enlace "Preferencias de privacidad" en el pie reabre el banner. Si se revoca, `analytics_storage` pasa a `denied`, se borran las cookies `_ga*` del dominio y se dejan de emitir eventos.
- **Política de privacidad:** la tabla de cookies se completa tras el inventario de producción (EP-01) y la aprueba Jurídica.
- **Detalle de eventos:** nombres, parámetros, disparadores y embudo del directorio en **[[Matriz de Eventos de Medicion]]**. Este ADR solo fija las reglas de transporte y privacidad.

### 4.4 Medición del lado del servidor (opcional, P2)

- **Propósito:** contar el uso agregado de la API del directorio (consultas por provincia, porcentaje de respuestas stale o 503) y la disponibilidad, sin depender del navegador.
- **Mecanismo:** contadores agregados por hora en object cache, conservados en el servidor propio de la LMD y expuestos en un informe interno (sin identificador de usuario, sin IP y sin user agent). **No se envían a GA4**: Measurement Protocol queda fuera, porque no hay consentimiento de navegador asociado (Matriz de Eventos 2.6). Sin object cache se descarta, para no escribir en `wp_options` en cada petición.
- **Base legal:** datos agregados no personales `[Probable]`; Jurídica lo confirma antes de activarlo.
- **Secretos:** GA4 no requiere secreto en esta capa (el ID de medición `LMD_GA4_MEASUREMENT_ID` es público, pero se mantiene como constante de configuración). Matomo y su token de servidor quedan sustituidos por GA4.

### 4.5 Algoritmo SHA-256 para PII

**Inventario de puntos con PII:**

| Punto | Ola | PII | Tratamiento |
|---|---|---|---|
| Suscripción al boletín y alertas | P2 | Correo, preferencias (municipios y audiencias) | El correo va **solo** al proveedor del boletín (§5). En WordPress solo existe el identificador HMAC |
| "Reportar un dato incorrecto" | P2 | Correo opcional | Igual que el boletín; el canal receptor lo define el CIGETIC |
| Búsqueda del sitio y del directorio | P1 | PII **incidental** (la persona puede escribir nombres, cédulas o teléfonos) | El texto buscado **no se envía** a analítica: solo `longitud_termino` (rango) y `resultado_conteo` (abajo) |
| Logs del servidor (IP) | Infraestructura | IP | Retención y anonimización a cargo de TIC; fuera del tema |

**Normalización y hash** (función `lmd_pii_hash( string $valor, string $tipo = 'email' ): string` en `inc/privacy.php`):

1. `trim()` de espacios y saltos de línea.
2. Normalización Unicode NFC con `Normalizer::normalize` si la extensión `intl` está disponible `[Probable]`; si no, se omite.
3. `mb_strtolower( $valor, 'UTF-8' )`.
4. Validación (`is_email` para correo). Si no es válido, no se genera hash y se rechaza la entrada.
5. **HMAC-SHA-256** con la clave `LMD_PII_HASH_KEY` (constante de `wp-config.php`), salida hexadecimal de 64 caracteres con prefijo de versión: `v1:<hex>`.

Ejemplo ilustrativo del contrato, no es implementación: `'v1:' . hash_hmac( 'sha256', mb_strtolower( trim( $email ), 'UTF-8' ), LMD_PII_HASH_KEY )`.

- **Por qué HMAC y no SHA-256 a secas:** el SHA-256 sin clave de un correo se puede revertir con diccionarios de correos conocidos `[Seguro]`, así que no seudonimiza de verdad. El HMAC con clave secreta sí `[Probable]`. **SHA-256 sin clave** solo se usaría si un encargado del tratamiento lo exigiera por contrato. No hay ninguno en el alcance.
- **Usos permitidos del hash:**
  - Clave de deduplicación e idempotencia de envíos (transient de 24 h).
  - Correlación en logs internos.
  - `event_id` de webhooks.
  - **Nunca** como `user_id` en analítica.
- **Rotación de la clave:** cambia el prefijo `v2:`. Los hashes `v1` caducan con sus transients (no hay almacenamiento persistente).

**Reglas de "nunca PII en claro en analítica":**
- **Prohibido** enviar correo, nombre, teléfono, cédula o dirección en URL, título, parámetros de evento o dimensiones.
- Los formularios usan POST (sin PII en la URL).
- **Sin texto libre:** los términos de búsqueda no se envían a analítica en ninguna forma (ni redactados). Solo se envían `longitud_termino` (rango) y `resultado_conteo`. Las URL se envían sin query string (`page_location` y `page_referrer` normalizados).
- **Red de seguridad:** una lista blanca de parámetros descarta en el cliente todo campo no permitido. Las coincidencias de `[^\s@]+@[^\s@]+`, `\b\d{3}-?\d{7}-?\d\b` y `\b(\+?1)?[ -]?\(?8[024]9\)?[ -]?\d{3}[ -]?\d{4}\b` en cualquier valor hacen que se descarte el evento (se prueba en CA-13).
- **GA4:** sin User-ID, Google Signals desactivado, IP anonimizada (GA4 no almacena IP completas), permisos de publicidad denegados siempre y retención de datos de evento al mínimo `[por definir con Jurídica]`. Matomo (anonimización de 2 bytes, retención de 13 meses) queda sustituido por GA4.

---

## 5. Mapeo de Eventos y Webhooks hacia CRM (HubSpot / Klaviyo)

### 5.1 Declaración de no aplicabilidad del CRM comercial

- La LMD **no tiene embudo comercial ni CRM** `[Seguro]` (Perfil-Cliente §2.4). HubSpot y Klaviyo **no aplican**: no hay leads, pipeline ni compras.
- Klaviyo está orientado a e-commerce y HubSpot a ventas; ninguno se ajusta a un portal de gobierno `[Probable]`.
- Lo que sí aplica, y solo en **P2**, es la **retención institucional**: boletín, alertas por municipio y por audiencia, y RSS (Copy §3.4).
- En P1 solo se habilita el RSS del núcleo (§2.10). **No se recoge ninguna PII en P1.**

### 5.2 Requisitos del proveedor de boletín (proveedor por decidir, Nivel 3)

| Requisito | Detalle |
|---|---|
| Doble opt-in | Lo envía y registra el proveedor (fecha de solicitud y de confirmación, versión del texto de consentimiento). Sin confirmación no se envía nada (Copy §2.3) |
| Baja en un clic | Enlace en cada envío y cabeceras `List-Unsubscribe` y `List-Unsubscribe-Post` (RFC 8058) |
| Webhooks salientes firmados | Eventos `suscripcion.confirmada`, `suscripcion.baja`, `correo.rebotado` y `correo.queja`, firmados con HMAC-SHA-256 y marca de tiempo |
| API con clave limitada | Permiso solo para crear suscriptores pendientes y actualizar preferencias. La clave va en la constante `LMD_BOLETIN_API_KEY` (solo el nombre) |
| Segmentación | Por municipio (código canónico, ver Q8) y por audiencia (ciudadanía, alcaldes y directores, servidores ICAM, prensa) |
| Datos y contrato | Contrato de encargo del tratamiento, ubicación de los datos declarada, exportación y borrado a petición (derechos de la Ley 172-13) |
| Entregabilidad | SPF, DKIM y DMARC en `lmd.gob.do` (TIC) |
| Accesibilidad | Plantillas de correo con HTML semántico y versión de texto plano |

**Candidatas a evaluar** (sin preferencia hasta conocer el presupuesto): autoalojadas (listmonk, o MailPoet como plugin de WordPress) frente a SaaS (Brevo, Mailchimp) `[Especulando]` en cuanto a idoneidad. Cualquier coste > $0 es Nivel 3.

### 5.3 Flujo de suscripción (P2)

```mermaid
sequenceDiagram
  participant U as Persona
  participant W as Portal (POST /lmd/v1/boletin/suscripciones)
  participant P as Proveedor de boletín
  U->>W: correo + preferencias + casilla de consentimiento (sin marcar por defecto)
  W->>W: validar, honeypot, límite por IP en servidor/WAF, normalizar + lmd_pii_hash (dedupe 24 h)
  W->>P: crear suscriptor PENDIENTE (API con clave limitada)
  P-->>W: 202 aceptado
  W-->>U: "Revise su correo y confirme su suscripción…"
  P->>U: correo de confirmación (doble opt-in)
  U->>P: confirma
  P->>W: webhook suscripcion.confirmada (firma HMAC, timestamp)
  W->>W: verificar firma y ventana de 5 min; idempotencia por event_id; registrar en log sin PII
```

**`POST /lmd/v1/boletin/suscripciones`** (P2). Es la única ruta de escritura pública, con `permission_callback` público y verificación de nonce **solo** si la página no está cacheada. Para páginas cacheadas se usa un token anti-CSRF de corta duración obtenido por un GET sin caché `[Probable]`; el diseño final lo cierra backend-dev en el ADR de la feature.

Request:

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:boletin-suscripcion-req:1.0.0",
  "type": "object",
  "additionalProperties": false,
  "required": ["correo", "consentimiento", "consentimiento_version"],
  "properties": {
    "correo": { "type": "string", "format": "email", "maxLength": 254 },
    "audiencias": { "type": "array", "items": { "enum": ["ciudadania", "autoridades", "servidores_icam", "prensa"] }, "uniqueItems": true, "maxItems": 4 },
    "municipios": { "type": "array", "items": { "type": "string", "pattern": "^[A-Za-z0-9_-]{1,64}$" }, "uniqueItems": true, "maxItems": 10 },
    "consentimiento": { "const": true },
    "consentimiento_version": { "type": "string", "pattern": "^[0-9]+$" },
    "sitio_web": { "type": "string", "maxLength": 0, "description": "Honeypot: debe llegar vacío" }
  }
}
```

Response 202: `{ "estado": "pendiente_confirmacion", "mensaje": "Revise su correo y confirme su suscripción. Hasta entonces no le enviaremos nada." }`. Es la misma respuesta si el correo ya existía, para no revelar quién está suscrito.

Errores: 400 `lmd_parametro_invalido` (con `errors[]`), 429 `lmd_demasiadas_solicitudes` y 503 `lmd_boletin_no_disponible` (proveedor caído; **no** se guarda el correo localmente para reintentar, se pide a la persona que lo intente más tarde).

**`POST /lmd/v1/webhooks/boletin`** (entrante, P2):
- **Cabeceras:** `X-LMD-Firma: sha256=<hex>` (HMAC del cuerpo crudo con `LMD_BOLETIN_WEBHOOK_SECRET`) y `X-LMD-Timestamp`.
- **Rechazos:**
  - Firma inválida → 401.
  - Timestamp fuera de ±300 s → 401.
  - `event_id` repetido (transient de 24 h) → 200 sin efecto.

```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:boletin-webhook:1.0.0",
  "type": "object",
  "required": ["event_id", "tipo", "ocurrido_en", "suscriptor_ref"],
  "properties": {
    "event_id": { "type": "string", "maxLength": 64 },
    "tipo": { "enum": ["suscripcion.confirmada", "suscripcion.baja", "correo.rebotado", "correo.queja"] },
    "ocurrido_en": { "type": "string", "format": "date-time" },
    "suscriptor_ref": { "type": "string", "description": "ID opaco del proveedor; nunca el correo" }
  }
}
```

Respuestas: 200 `{ "recibido": true }`, 401 `lmd_firma_invalida` y 400 `lmd_parametro_invalido`.

Como el portal no almacena suscriptores, el webhook solo sirve para **observabilidad y métricas agregadas** (confirmaciones y bajas por día). Si se decide que WordPress no necesita ni eso, el webhook se omite y la métrica se lee en el proveedor.

### 5.4 Mapeo de eventos (agnóstico al proveedor)

| Evento del portal | Disparador | Destino | Datos enviados (minimizados) | Ola |
|---|---|---|---|---|
| `boletin_suscripcion_solicitada` | POST de suscripción válido | Proveedor (API) | Correo, audiencias, municipios, versión del consentimiento | P2 |
| `boletin_suscripcion_confirmada` | Webhook del proveedor | Log interno y métrica agregada | `event_id` y fecha (sin correo) | P2 |
| `boletin_baja` | Webhook del proveedor | Log interno y métrica agregada | `event_id` y fecha | P2 |
| `noticia_publicada_municipio` | `transition_post_status` → `publish` de una noticia con término de la taxonomía `lmd_municipio` | Proveedor: envío al segmento del municipio (programado con WP-Cron o Action Scheduler, con reintentos) | ID de la noticia, URL canónica, título y códigos de municipio | P2 |
| `noticia_publicada_audiencia` | Igual que el anterior, con la taxonomía `lmd_audiencia` | Proveedor: segmento de audiencia | Igual que el anterior | P2 |
| `ficha_municipio_actualizada` | Cambio en la ficha en METM | Proveedor | Requiere webhooks **en METM** (otro proyecto) | Diferido (fuera de P2 hasta un ADR conjunto con METM) |
| Eventos de analítica (directorio, búsqueda, herramientas) | Interacción del usuario con consentimiento | GA4 (solo tras consentimiento) | Según [[Matriz de Eventos de Medicion]] | P1 |

### 5.5 Qué se difiere (explícito)

- Elegir proveedor de boletín y su coste (Nivel 3), y las taxonomías `lmd_municipio` y `lmd_audiencia` en noticias (requiere ADR de feature).
- Alertas por cambios en la ficha (dependen de METM).
- Sincronizar a alcaldes y técnicos como "contactos": no se hace mientras no haya base legal ni finalidad aprobadas.
- Cualquier CRM, scoring o automatización comercial: **no aplica**.

---

## Backlog de épicas por olas (entrada para `/planificacion`)

Responsables: **backend-dev** (PHP, REST, datos, DevOps y empaquetado), **frontend-dev** (plantillas, CSS, JS, accesibilidad), **qa-engineer** (pruebas, README y documentación de funciones y hooks), **dueño** (decisiones y todo lo de Nivel 3). Cada épica de código sigue el flujo `/feature` o `/fix` (Spec → UX si tiene interfaz → ADR de feature → implementación → QA → revisión).

**Ola P0: decisiones e insumos, sin código (hasta el 2026-12-31)**

| ID | Épica | Responsable | Depende de | Salida |
|---|---|---|---|---|
| EP-00 | Aprobar este ADR y sus decisiones DS-01 a DS-15 | Dueño | — | Nota de decisión en `Decisiones/` |
| EP-01 | Inventario de producción en solo lectura: export de `theme_mods`, menús, plugins (Site Kit, SEO), CPT `certificacion` publicados, existencia de constantes (sin valores) | Dueño, account-lead, architect | EP-00 | Inventario en el vault |
| EP-02 | Plan de rotación de secretos y acta (clave METM, token GitHub) | Dueño, TIC | EP-01 | Acta (Nivel 3) |
| EP-03 | Acuerdo técnico con METM: cabecera de auth, nombres de parámetros, `actualizado_en`, `codigo_oficial` siempre presente, `entidades/{id}`, host de ficha | Architect, equipo METM | EP-00 | Contrato confirmado (anexo a §3.8) |
| EP-04 | Medición con GA4 (decidido 2026-11-19): crear la propiedad y entregar el ID de medición como constante `LMD_GA4_MEASUREMENT_ID` (Nivel 3), confirmar el modo básico de Consent Mode v2 y los textos de privacidad, con visto bueno de Jurídica (Ley 172-13) | Dueño, Jurídica, data-analyst | EP-01 | Decisión y política de privacidad |
| EP-05 | Definir 3-4 indicadores con fuente, fecha de corte y umbral de frescura; verificar el catálogo ONE de provincias | Data-analyst, Planificación LMD | EP-00 | Ficha de cada indicador |

**Ola P1: código para la recertificación A2/B2 (enero y febrero de 2027)**

| ID | Épica | Responsable | Depende de |
|---|---|---|---|
| EP-10 | Frontera padre/hijo: catálogo de §2.2, `lmd_main_open()`, retiro de `front-page.php:7`, hijo reescrito, doble carga de `style.css` corregida, `lmd_portal_options` + Customizer + migración `--dry-run` | Backend-dev (opciones y migración), frontend-dev (plantillas) | EP-00, EP-01 |
| EP-11 | Integridad: retiro de fixtures, filtros mock y relleno; 503 honesto; sellos con vigencia; CPT `lmd_indicador`; retiro del mantenimiento por página; `tests/` fuera del artefacto | Backend-dev | EP-10 |
| EP-12 | Directorio: caché acotada, limpieza v1 una sola vez, circuit breaker, ONE canónico (v1.1), allowlist de ficha con aviso, sin nonce en GET anónimos, error tipificado, `schema` en las rutas | Backend-dev; frontend-dev (ajustes del cliente JS y textos de UX §4.6) | EP-03, EP-11 |
| EP-13 | Activos: `tokens.css`, Poppins, sprite SVG, retiro de Tailwind, Google Fonts, Remix como fuente, highlight.js y flagcdn; Bootstrap vendorizado; SDD y official-header fijados con SRI | Frontend-dev; backend-dev (SRI y encolado) | EP-10 |
| EP-14 | Portada D4: secciones, Actualidad `carrusel\|destacada` conmutable, sección Dato desde `lmd_indicador`, `GET /cifras` | Frontend-dev, backend-dev | EP-10, EP-11, EP-13, EP-05 |
| EP-15 | SEO y navegación: `inc/seo.php` (meta, OG, canonical, JSON-LD), migas, toolbar con impresión a PDF, `search.php` con conteo, `/sitemap.xml` y `/mapa-del-sitio/` | Backend-dev (SEO y sitemap), frontend-dev (migas, toolbar, búsqueda) | EP-10 |
| EP-16 | Seguridad: secretos solo en constantes, actualizador desactivado en producción y filtro de token acotado, `wp_unslash`, cabeceras recomendadas a TIC | Backend-dev | EP-02 |
| EP-17 | Medición con consentimiento: banner, cargador de GA4 con Consent Mode v2 desde el tema padre (sin Site Kit), lista blanca de parámetros (sin texto libre ni PII) y eventos de [[Matriz de Eventos de Medicion]] | Frontend-dev, backend-dev, data-analyst | EP-04, EP-15 |
| EP-18 | Pruebas: PHPUnit aislado (casos de §2.14), tests node en `tests/js/`, axe, validador HTML, Lighthouse CI; README y documentación de hooks y funciones | Qa-engineer; backend-dev (entorno) | Autorización de entorno aislado; empieza en paralelo a EP-10 |
| EP-19 | Observabilidad: `lmd_log`, pruebas de Site Health, aviso interno de vencimiento de sellos | Backend-dev | EP-11, EP-12 |
| EP-20 | Cabecera y pie según el SDD (P1-3 del perfil), sobre el catálogo de §2.2 | Ux-designer, frontend-dev | EP-10, EP-13, logo de Comunicaciones |

**Ola P2: madurez (desde abril de 2027)**

| ID | Épica | Responsable | Depende de |
|---|---|---|---|
| EP-30 | OpenAPI 3.1 publicado (`/openapi`), diccionario de datos, política de versionado y baja, licencia de datos | Backend-dev, Jurídica | EP-12 |
| EP-31 | `GET /directorio/entidades/{id}` y grupo "Directorio" en la búsqueda (P-UX3) | Backend-dev, frontend-dev | EP-03, EP-15 |
| EP-32 | Boletín y alertas: proveedor, doble opt-in, `POST /boletin/suscripciones`, webhooks firmados, `lmd_pii_hash` | Backend-dev, frontend-dev, strategy-consultant | EP-04, decisión de proveedor (Nivel 3) |
| EP-33 | Dataset del directorio en datos.gob.do | Data-analyst, Oficial OAI | Acceso al backoffice (hoy no disponible) |
| EP-34 | Medición del lado del servidor agregada (§4.4) | Backend-dev | EP-17, object cache, Jurídica |
| EP-35 | Saneamiento: prefijo `lmd_`, reorganización de `inc/`, retiro de Bootstrap JS y CSS, actualizador endurecido (opción B) si se pide | Backend-dev, frontend-dev, code-reviewer | EP-10 a EP-19 |
| EP-36 | Minificación de CSS en CI con Lightning CSS (opcional) | Backend-dev | Autorización de dependencias de desarrollo |
| EP-37 | Indicadores derivados de METM con fecha de corte de origen | Backend-dev, data-analyst | EP-03 (`actualizado_en`) |

```mermaid
flowchart LR
  EP00[EP-00 Aprobación] --> EP01[EP-01 Inventario] --> EP10[EP-10 Frontera]
  EP00 --> EP03[EP-03 METM] --> EP12[EP-12 Directorio]
  EP00 --> EP05[EP-05 Indicadores] --> EP14[EP-14 Portada]
  EP01 --> EP02[EP-02 Rotación] --> EP16[EP-16 Seguridad]
  EP01 --> EP04[EP-04 Medición] --> EP17[EP-17 Consentimiento]
  EP10 --> EP11[EP-11 Integridad] --> EP12
  EP10 --> EP13[EP-13 Activos] --> EP14
  EP11 --> EP14
  EP10 --> EP15[EP-15 SEO] --> EP17
  EP10 --> EP20[EP-20 Cabecera y pie]
  EP12 --> EP30[EP-30 OpenAPI] & EP31[EP-31 entidades/id]
  EP17 --> EP34[EP-34 Server-side]
  EP04 --> EP32[EP-32 Boletín]
```

## Riesgos y consecuencias

| # | Riesgo | Probabilidad e impacto | Mitigación |
|---|---|---|---|
| R1 | Al activar el hijo en producción se pierden configuraciones (los `theme_mods` son por tema) | `[Probable]` · Alto | DS-02: `lmd_portal_options` y migración con `--dry-run`; inventario EP-01; activación con Nivel 3 y plan de vuelta atrás (reactivar el padre) |
| R2 | METM no expone `actualizado_en` ni `codigo_oficial` estable | `[Probable]` · Medio | `meta.actualizado_en` = momento de obtención (declarado así en el diccionario); sin cifras derivadas hasta tenerlo (EP-37) |
| R3 | Sin object cache, la búsqueda libre no tiene respaldo stale | `[Seguro]` por diseño · Medio | LRU en el cliente; listados por provincia sí cacheados; recomendar object cache (Redis) a TIC (con coste → Nivel 3) |
| R4 | Fijar `official-header` impide recibir correcciones de OGTIC | `[Probable]` · Medio | Revisión trimestral (TIC) y prueba de SRI en CI |
| R5 | Reescribir las clases Tailwind de los template parts rompe el aspecto de la portada | `[Probable]` · Medio | EP-13 antes de EP-14; regresión visual manual con capturas en QA |
| R6 | Jurídica tarda en aprobar la medición y A2 5.04.3 queda abierto en la solicitud | `[Probable]` · Medio | Iniciar EP-04 en diciembre; dejar el adaptador listo con `proveedor = ninguno` |
| R7 | Rotar tokens rompe la integración METM en producción | `[Probable]` · Alto | Ventana coordinada con METM y prueba en staging; Nivel 3 |
| R8 | Plugin SEO activo en producción que duplica meta y JSON-LD | `[Especulando]` · Bajo | `lmd_seo_enabled` se desactiva si se detecta el plugin; prueba en Site Health |
| R9 | Remix Icon con licencia incompatible en la versión elegida | `[Especulando]` · Bajo | Verificar `LICENSE`; alternativa: Tabler Icons (MIT) `[Seguro]` en cuanto a licencia MIT |
| R10 | Las pruebas no se pueden ejecutar por falta de entorno aislado autorizado | `[Probable]` · Alto | Pedir autorización en EP-18; mientras tanto, `php -l` y tests node; no afirmar validación en runtime |
| R11 | La OGTIC exige `/transparencia` dentro de A2 | `[Probable]` · Alto | Fuera de este ADR (P2-6 del perfil); la arquitectura no lo impide |
| R12 | Activar el hijo cambia URL de recursos o plantillas cacheadas en el CDN o el servidor | `[Especulando]` · Bajo | Purga de caché coordinada con TIC tras el deploy |
| R13 | GA4 transfiere datos a Google (transferencia internacional) y mide solo a quien consiente (sesgo de cobertura) | `[Probable]` · Medio | Jurídica valida la base legal y el texto del banner; Consent Mode v2 básico; IP anonimizada; sin PII ni texto libre; se reporta la cobertura (K17) |
| R14 | Site Kit u otro GA4 ya activo en producción duplica o carga etiquetas antes del consentimiento | `[Especulando]` · Medio | Inventario EP-01; desactivar o auditar Site Kit antes de cargar GA4 desde el tema; prueba V1 de la Matriz (0 solicitudes antes del consentimiento) |

## Preguntas abiertas para el dueño

1. **Q1 (resuelta 2026-11-19):** ¿Aprueba DS-01 a DS-15, en especial DS-02 y DS-12? Aprobado por el dueño con el ADR.
2. **Q2 (resuelta 2026-11-19):** el "estilo" se refiere al **bloque de noticias**, con dos estilos intercambiables desde el Customizer: (1) carrusel; (2) noticia destacada con lista.
3. **Q3 (resuelta 2026-11-19):** medición con **GA4** y Consent Mode v2 (modo básico propuesto); Matomo queda sustituido por GA4. Pendiente de verificación en EP-01 (no es decisión): si Site Kit está activo en producción, se desactiva o se audita antes de cargar GA4 desde el tema.
4. **Q4:** ¿Quién carga y mantiene los indicadores (rol Editor de Comunicaciones o de Planificación) y quién verifica a mano los sellos en la OGTIC y con qué frecuencia?
5. **Q5:** ¿Autoriza un entorno aislado con dependencias de desarrollo (Composer y npm) para PHPUnit, PHPCS, Playwright, axe y Lighthouse CI?
6. **Q6:** ¿Hay object cache (Redis o Memcached) disponible o contratable en el hosting de producción?
7. **Q7:** Plazo de convivencia de `v1` cuando exista `v2` (propuesta: 6 meses) y licencia de los datos de la API (propuesta: ODbL).
8. **Q8:** ¿Qué código de municipio usará la LMD para alertas y taxonomías: código ONE municipal o ID de METM?
9. **Q9:** Formato numérico de las cifras (separadores de miles y decimales) para fijar el locale del sitio.
10. **Q10:** ¿Se confirma que el correo de canal alterno y de contacto de prensa es `info@lmd.gob.do` u otro?

## Criterios de aceptación verificables

| ID | Criterio | Verificación |
|---|---|---|
| CA-01 | No existen fixtures ni filtros mock en el artefacto | `grep -rE "get_mock_fixtures\|mock_upstream_provider\|use_mock_fallback\|upstream_response" liga-municipal-dominicana --exclude-dir=tests` → 0 |
| CA-02 | No hay cifras ni textos de relleno | `grep -rE "98\.4%\|CUMPLIMIENTO 100\|A\+\|\+1,420\|info@ogtic" liga-municipal-dominicana liga-municipal-dominicana-child --exclude-dir=tests` → 0 |
| CA-03 | El padre no referencia al hijo | `grep -r "liga-municipal-dominicana-child" liga-municipal-dominicana` → 0 |
| CA-04 | El `functions.php` del hijo no tiene lógica | Solo contiene un `add_action('wp_enqueue_scripts', …)` que encola su `style.css`; 0 coincidencias de `add_filter\|register_\|WP_Query\|get_option\|get_theme_mod` |
| CA-05 | Un solo `<main>` y un solo H1 por página, con el hijo activo | Validador HTML y axe sin errores en portada, página, noticia, búsqueda y 404 |
| CA-06 | Con METM caído y sin caché, `/directorio/provincias` y `/directorio/entidades` devuelven 503 con el esquema de §3.2 y `Retry-After: 30` | Prueba PHPUnit con `pre_http_request` devolviendo `WP_Error` |
| CA-07 | Ninguna petición de provincias ejecuta `delete_transient`, y una búsqueda con `q` no crea transients | Prueba PHPUnit contando escrituras en `wp_options` |
| CA-08 | Los sellos vencidos o sin fecha de verificación no se renderizan y no aparece "No hay certificaciones registradas." | Prueba PHPUnit y revisión visual del pie |
| CA-09 | Ningún secreto se lee desde `wp_options` | `grep -rE "get_option\(\s*'(lmd_directory_api_key\|LMD_github_token)'" liga-municipal-dominicana` → 0; con la opción presente y sin constante, la petición a METM sale sin cabecera de auth |
| CA-10 | 0 recursos de `cdn.tailwindcss.com`, `fonts.googleapis.com`, `fonts.gstatic.com`, `cdnjs.cloudflare.com` o `flagcdn.com`; todo `cdn.jsdelivr.net` con `integrity` y versión fijada | Inspección del HTML renderizado y `grep` en `inc/assets.php` |
| CA-11 | La opción `portada.noticias.estilo` alterna entre `carrusel` y `destacada` sin tocar código; el carrusel no avanza solo por defecto (con autoplay activado, el botón Pausa es obligatorio) y sin JS se ve como lista | Prueba E2E en ambos estilos con JS activado y desactivado |
| CA-12 | 0 cookies de medición y 0 peticiones a la herramienta de analítica antes del consentimiento | DevTools o Playwright: cookies y red en la primera carga |
| CA-13 | Ningún evento de analítica (GA4) contiene PII ni texto libre: sin correo, cédula, teléfono ni término de búsqueda; URL sin query; sin eventos de tamaño de texto ni contraste; permisos de publicidad siempre `denied` | Prueba de la lista blanca de parámetros y de los tres patrones de PII; revisión de la carga útil en DebugView |
| CA-14 | `/sitemap.xml` responde 301 a `/wp-sitemap.xml` (200), `/mapa-del-sitio/` responde 200 con el menú principal, y `robots.txt` incluye `Sitemap:` | `curl -I` en staging |
| CA-15 | `search.php` muestra "{n} resultados para '{término}'", conteo por tipo y, con consulta vacía, "Escriba una palabra para buscar." con `noindex` | E2E y revisión del HTML |
| CA-16 | Meta description, canonical, OG y JSON-LD `GovernmentOrganization` presentes con el hijo activo; JSON-LD sin errores en el validador de schema.org | Revisión del `<head>` y validador |
| CA-17 | Toolbar: Imprimir y PDF abren el diálogo de impresión, Correo genera un `mailto` con título y URL, y tamaño de texto y contraste persisten en `localStorage` sin parpadeo | E2E |
| CA-18 | Presupuestos de §2.11 en Lighthouse CI (móvil) para portada y noticia | Informe de Lighthouse CI |
| CA-19 | `php -l` sin errores en todos los PHP modificados y suite PHPUnit en verde | Salida de CI o del entorno aislado |
| CA-20 | El artefacto de release no contiene `tests/` | Listado del zip generado |

---

**Estado:** aprobado por el dueño el 2026-11-19 (Etapa S); Q1 a Q3 resueltas (ver [[Decision - Aprobacion ADR Sistema 2026-11-19]]). Siguiente paso: `/planificacion`. Son de Nivel 3, y no se ejecutan sin confirmación: la activación del hijo en producción, la migración de opciones, la rotación de secretos, el borrado de opciones y transients en producción, la propiedad GA4 y el ID de medición, object cache o proveedor de boletín, y cualquier deploy o release. Producción sigue en solo lectura.
