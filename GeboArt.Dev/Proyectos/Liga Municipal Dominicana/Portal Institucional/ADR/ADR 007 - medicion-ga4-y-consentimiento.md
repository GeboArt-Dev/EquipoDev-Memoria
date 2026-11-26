---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - medicion-ga4-y-consentimiento]]"
ux: "[[UX - medicion-ga4-y-consentimiento]]"
historias: [HU-17.1, HU-17.2, HU-17.3, HU-17.4]
criterios: [CA-12, CA-13]
---
# ADR 007 - Medición con GA4 y banner de consentimiento

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - medicion-ga4-y-consentimiento]] · UX: [[UX - medicion-ga4-y-consentimiento]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido]] (DS-13; §4.2, §4.3, §4.5) · Medición: [[Matriz de Eventos de Medicion]] · Texto: [[Politica de Cookies y Banner]] (borrador, Jurídica) · Decisión: [[Decision - Aprobacion ADR Sistema 2026-11-19]] · Relacionados: [[ADR 005 - cabecera-pie-migas-y-herramientas]] · [[ADR 006 - seo-busqueda-y-mapa-del-sitio]] · Índice: [[Indice de ADR P1 - Parte 2]]

**Diagnóstico.** El tema no tiene ninguna herramienta estadística ni mecanismo de consentimiento: 0 coincidencias de `gtag`, `dataLayer`, `cookie` o consentimiento en el código `[Seguro]`. El bloqueo HU-00.2 está resuelto: el marco y la Matriz ya describen GA4 con Consent Mode v2 y el ID en la constante `LMD_GA4_MEASUREMENT_ID` `[Seguro]`. La solución es un banner propio renderizado en el servidor y gobernado en el cliente (compatible con caché de página), que carga `gtag.js` **solo** tras "Aceptar", y un módulo de medición que se descarga también **solo** tras el consentimiento y aplica una lista blanca de eventos y parámetros.

Rutas relativas a `wp-content/themes/`. `P/` = padre, `H/` = hijo. Pre-flight de memoria: [HV-FE-001] aplica (sin CMP de terceros, primitivas nativas); sin coincidencias con hipótesis invalidadas.

---

## 1. Contexto

| Historia | Prioridad · Sprint | Resuelve |
|---|---|---|
| HU-17.1 Banner propio | Must · S6 | `components/consentimiento.php`, `consent.js` (UI), botón del pie |
| HU-17.2 GA4 tras consentimiento | Must · S7 | Cargador Consent Mode v2 en `consent.js`; constante; revocación (**CA-12**) |
| HU-17.3 Eventos P0 | Must · S7 | `medicion.js` con lista blanca y red de seguridad PII; puntos de emisión (**CA-13**) |
| HU-17.4 Eventos P1 | Should · S9 | Herramientas (imprimir, PDF, correo), enlaces externos, `noticia_vista` |

### 1.1 Decisiones de equipo aplicadas (y desviaciones de la Spec)
| Tema | Spec | Decisión aplicada | Motivo |
|---|---|---|---|
| Etiquetas del banner | "Aceptar medición" / "Solo necesarias" | **"Aceptar" / "Rechazar"**, nombres accesibles "Aceptar cookies de medición" / "Rechazar cookies de medición" | Decisión de equipo y borrador legal; product-owner debe actualizar el texto del criterio de HU-17.1 |
| Rol del banner | nombre "Preferencias de privacidad" | `<section role="region" aria-label="Preferencias de privacidad">` con `<h2>` visible | Decisión de equipo (UX P2): un diálogo no modal que no recibe foco confunde a los lectores |
| Término de búsqueda (HU-17.3, criterio 3) | Redactar `[correo]`/`[cedula]`/`[telefono]` y enviar ≤ 100 caracteres | **El término no se envía nunca**, ni redactado; solo `longitud_termino` (rango) y `resultado_conteo` | El marco §4.5 y la Matriz §1.6 (aprobados) lo prohíben "en ninguna forma (ni redactados)". Es más estricto que la Spec y la cumple por exceso: QA verifica 0 apariciones del término. Se pide a product-owner ajustar el criterio |
| Enlace del pie | — | "Preferencias de privacidad" | Decisión de equipo |
| Política de cookies | sin opción | `paginas.cookies` | Decisión de equipo |
| Duración de la decisión | ≤ 12 meses (marco) / 6 meses (borrador) | **180 días** por defecto, filtro `lmd_consent_max_age_days` acotado a [1, 365] | El valor más prudente hasta que decida Jurídica; cambiarlo no exige código |
| K17 (Spec P2) | — | **Sin contador en servidor en P1**; K17 se estima con la alternativa de la Matriz §4.1 | El contador requiere aprobación de Jurídica y una escritura pública; no es necesario para CA-12/CA-13 |
| Fecha en "Estado actual" | dd/mm/aaaa (UX) | "21 de noviembre de 2026" con `<time datetime="2026-11-21">` | Decisión de equipo sobre fechas |
| Site Kit (Spec P3) | — | El tema no desactiva plugins; Site Health marca **crítico** si Site Kit u otro plugin de analítica está activo | Desactivar en producción es Nivel 3 |

---

## 2. Decisión

### 2.1 Resumen
1. **Interruptor doble**: GA4 solo está disponible si `lmd_portal_options.medicion.proveedor === 'ga4'` **y** la constante `LMD_GA4_MEASUREMENT_ID` existe y es válida. Si falta cualquiera: proveedor efectivo `ninguno`, **ni banner ni botón del pie** (UX §6), 0 JS de consentimiento.
2. **Banner del servidor, decisión del cliente**: el HTML del banner se imprime siempre `hidden` en `lmd_after_header`; `consent.js` lee la cookie `lmd_consent` y decide si mostrarlo. El servidor nunca lee la cookie, así que la caché de página sirve el mismo HTML a todos `[Probable]`.
3. **Modo básico de Consent Mode v2**: antes de la decisión solo existe el comando local `gtag('consent','default', …denied)` en `dataLayer`; 0 peticiones a Google, 0 cookies `_ga*`. Tras "Aceptar": `consent update analytics_storage=granted`, carga de `gtag.js`, `config` con señales de publicidad denegadas y `send_page_view: false`, y `page_view` propio con URL y título saneados.
4. **Medición desacoplada**: los módulos del tema (`home-portal.js`, `toolbar.js`, plantillas) solo emiten `CustomEvent('lmd:medicion')` o exponen atributos `data-lmd-*`; el único que escucha es `medicion.js`, que se inyecta tras el consentimiento. Antes de consentir no hay ningún listener de medición (Matriz §3.1).
5. **Revocación**: `analytics_storage=denied`, `window['ga-disable-<ID>'] = true`, borrado de `_ga` y `_ga_*` en todos los dominios candidatos y detención de `medicion.js`.

### 2.2 Archivos

| Archivo | Acción | Contenido |
|---|---|---|
| `P/inc/privacy.php` | NUEVO (previsto en el marco §2.2) | Funciones PHP de §2.3; `lmd_pii_hash()` queda para P2 (no se implementa en esta feature) |
| `P/functions.php` | MODIFICAR | `require_once` de `inc/privacy.php` |
| `P/template-parts/components/consentimiento.php` | NUEVO | Banner, panel y región `role="status"` persistente (§2.4) |
| `P/assets/js/consent.js` | NUEVO | Cookie, UI del banner, cargador GA4, revocación (§2.5) |
| `P/assets/js/medicion.js` | NUEVO | Lista blanca, red de seguridad PII, listeners delegados (§2.6) |
| `P/assets/css/components/consentimiento.css` | NUEVO | Tokens de UX §8; alto contraste; `@media print { display: none }` |
| `P/template-parts/footer/site-footer.php` | MODIFICAR (lo crea ADR 005) | Llama `lmd_privacy_preferences_button()` en "Infórmate" |
| `P/assets/js/home-portal.js` | MODIFICAR | Añade `lmdEmitir( evento, params )` (solo `document.dispatchEvent`) en los 6 puntos P0 del directorio; **sin** `gtag` ni `dataLayer` |
| `P/assets/js/toolbar.js` | MODIFICAR (S9, lo crea ADR 005) | Emite `herramienta_imprimir`, `herramienta_pdf`, `herramienta_correo`; nunca tamaño ni contraste |
| `P/404.php`, `P/search.php`, `P/single.php` | MODIFICAR | Atributos `data-lmd-pagina-tipo`, `data-lmd-plantilla` y los de búsqueda (ADR 006 §2.6.3) en `<main>` vía `lmd_main_open( [ 'data' => … ] )` (ADR 001) |
| `P/README.md` | MODIFICAR | Documenta el **nombre** de la constante, su formato y el interruptor doble; nunca un valor |
| `H/` | Sin cambios | El hijo no participa (regla de frontera 2) |

### 2.3 Funciones PHP (`P/inc/privacy.php`)
| Firma | Hook | Contrato |
|---|---|---|
| `lmd_ga4_measurement_id(): ?string` | — | Orden constante `LMD_GA4_MEASUREMENT_ID` → `getenv( 'LMD_GA4_MEASUREMENT_ID' )` → `null` (DS-11). Valida `^G-[A-Z0-9]{4,16}$`; inválido → `null` |
| `lmd_measurement_provider(): string` | — | `'ga4'` si `lmd_get_option( 'medicion.proveedor' ) === 'ga4'` y `lmd_ga4_measurement_id() !== null`; si no, `'ninguno'` |
| `lmd_consent_version(): string` | — | `medicion.consentimiento_version` (`^[0-9]+$`, por defecto `"1"`) |
| `lmd_consent_max_age_days(): int` | — | Filtro `lmd_consent_max_age_days` (por defecto 180), acotado a [1, 365] |
| `lmd_consent_client_config(): array` | — | Contrato §5.2 |
| `lmd_enqueue_consent_assets(): void` | `wp_enqueue_scripts` | Solo si proveedor `ga4`: encola `lmd-consent` (`consent.js`, `in_footer`, `strategy => defer`) y su CSS; añade `window.lmdConsentConfig = {…}` con `wp_add_inline_script( 'lmd-consent', …, 'before' )` y `wp_json_encode` (`JSON_HEX_TAG`). `medicion.js` **no** se encola: su URL va en la configuración y la inyecta `consent.js` tras aceptar |
| `lmd_render_consent_banner(): void` | `lmd_after_header` | Solo si proveedor `ga4`: `get_template_part( 'template-parts/components/consentimiento' )` |
| `lmd_privacy_preferences_button(): void` | template tag | Solo si proveedor `ga4`: `<li><button type="button" class="lmd-footer-link" data-lmd-consent-open aria-controls="lmd-consent">Preferencias de privacidad</button></li>`; visible solo con `html.lmd-js` (ADR 005) |
| `lmd_privacy_site_health_tests( array $tests ): array` | `site_status_tests` | (a) **Crítico** si `defined('GOOGLESITEKIT_VERSION')` o `defined('MONSTERINSIGHTS_VERSION')` o `defined('EXACTMETRICS_VERSION')` (carga paralela sin consentimiento, RS-9). (b) Recomendado si `proveedor = ga4` y la constante falta o es inválida. (c) Informativo: proveedor efectivo y versión del consentimiento. Nunca imprime el ID |

### 2.4 Banner (`components/consentimiento.php`, HU-17.1)
Estructura (microcopy del borrador de [[Politica de Cookies y Banner]], **provisional hasta HU-04.1**; todo con `esc_html__`/`esc_attr__`):
- `<section id="lmd-consent" class="lmd-consent" role="region" aria-label="Preferencias de privacidad" hidden data-lmd-consent>` situado justo después de `</header>` y antes de `<main>`.
  - `<h2 id="lmd-consent-titulo" tabindex="-1">Su privacidad y las cookies</h2>`
  - `<div class="lmd-consent-texto">` cuerpo (región desplazable con `tabindex="0"` y `aria-label="Texto sobre cookies"` que `consent.js` añade solo si hay desbordamiento).
  - Botones **idénticos** (misma clase `lmd-consent-btn`, 48 px, mismo color y peso): `<button type="button" data-lmd-consent-accion="aceptar" aria-label="Aceptar cookies de medición">Aceptar</button>` y `… "rechazar" … "Rechazar cookies de medición">Rechazar</button>`.
  - `<button type="button" aria-expanded="false" aria-controls="lmd-consent-panel" data-lmd-consent-configurar>Configurar preferencias</button>`
  - Enlaces "Política de cookies" (`lmd_get_legal_page_url( 'cookies' )`) y "Política de privacidad" (`lmd_get_legal_page_url( 'privacidad' )`); cada uno ausente si no hay página.
  - `<div id="lmd-consent-panel" hidden>`: "Necesarias · Siempre activas" (texto, no control); "Medición (Google Analytics)" con `<button type="button" role="switch" aria-checked="false" aria-labelledby="lmd-consent-medicion-nombre">` + texto "Activada"/"Desactivada"; `<p data-lmd-consent-estado hidden>` ("Medición: aceptada el <time datetime="…">21 de noviembre de 2026</time>"); botones idénticos "Guardar preferencias", "Aceptar todas", "Rechazar todas"; "Cerrar" (solo en reapertura).
- Fuera del `<section>`: `<p role="status" class="lmd-visually-hidden" data-lmd-consent-anuncio></p>` (persistente, siempre en el DOM).
- **Prohibido**: casillas premarcadas, "X" que cierre sin decidir en la primera visita, colores distintos entre Aceptar y Rechazar, textos de presión.

### 2.5 `consent.js` (HU-17.1, HU-17.2)

#### 2.5.1 Estado y cookie
- Nombre `lmd_consent`; valor `v{versión}.m{0|1}.{AAAAMMDD}` (marco §4.3); atributos `Path=/; Max-Age={días × 86400}; SameSite=Lax` y `Secure` **cuando `location.protocol === 'https:'`** (en `lmd.local` por HTTP no se añade: si se añadiera, el navegador no guardaría la cookie y el banner reaparecería siempre).
- Lectura estricta con `^v(\d{1,4})\.m([01])\.(\d{8})$`; valor inválido = sin decisión. Versión distinta de `config.version` = sin decisión (vuelve el banner).
- Tras escribir, se relee: si no está (cookies bloqueadas), anuncio "No pudimos guardar su preferencia porque su navegador bloquea las cookies. La medición sigue desactivada.", banner oculto en esta página, **sin** medición.

#### 2.5.2 Secuencia
```mermaid
sequenceDiagram
  participant P as Página (HTML cacheable)
  participant C as consent.js
  participant G as googletagmanager.com
  P->>C: DOMContentLoaded (defer)
  C->>C: dataLayer = []; gtag('consent','default', todo denied) [local, sin red]
  C->>C: leer lmd_consent
  alt sin decisión o versión vieja
    C->>P: mostrar banner (quita hidden), medir alto → --lmd-consent-h
    Note over C,G: 0 peticiones, 0 cookies _ga*
  else m0
    C->>C: nada más
  else m1
    C->>C: cargarGa4()
  end
  P->>C: clic Aceptar
  C->>C: escribir cookie m1 → anuncio → ocultar → foco a #contenido si estaba en el banner
  C->>C: cargarGa4()
  C->>G: GET gtag/js?id=… (async)
  C->>C: inyectar medicion.js (mismo origen) → pagina_vista
  P->>C: clic Rechazar / revocar
  C->>C: cookie m0; gtag('consent','update',{analytics_storage:'denied'}); ga-disable; borrar _ga*; medicion.detener()
```

#### 2.5.3 Cargador `cargarGa4()` (contrato, no implementación)
Orden obligatorio de comandos sobre `window.dataLayer` (función `gtag` estándar):
1. `consent default` (si no se hizo): `analytics_storage`, `ad_storage`, `ad_user_data`, `ad_personalization` = `denied`.
2. `set`: `ads_data_redaction: true`, `url_passthrough: false`.
3. `consent update`: solo `analytics_storage: 'granted'`. Las tres señales de publicidad **nunca** cambian.
4. `set`: `page_location`, `page_referrer` y `page_title` saneados (§2.6.2). Así los recoge cualquier evento posterior, incluido lo que GA4 recoja automáticamente `[Probable]`.
5. `js` + `config(ID, { send_page_view: false, allow_google_signals: false, allow_ad_personalization_signals: false })`.
6. Inserción de `<script async src="https://www.googletagmanager.com/gtag/js?id={ID}">` (ID de `config.measurementId`, validado otra vez con el patrón).
7. Inyección de `config.medicionUrl` (mismo origen) → `medicion.js` envía `page_view`.

No hay SRI posible para `gtag.js` (contenido dinámico de Google) `[Seguro]`; se compensa con CSP recomendada a TIC (§6).

#### 2.5.4 Revocación y borrado de cookies
- `gtag('consent','update',{ analytics_storage: 'denied' })`, `window['ga-disable-' + ID] = true` (mecanismo oficial de exclusión), `lmdMedicion.detener()` (quita listeners).
- Borrado: para cada nombre de `document.cookie` que cumpla `^_ga($|_)`, expirar con `Path=/` y `Domain` en cada sufijo del host con al menos dos etiquetas (p. ej. `lmd.gob.do`, `.lmd.gob.do`, `gob.do` se intenta y el navegador lo ignora si no aplica) y sin `Domain`.
- Anuncio "Su preferencia se guardó. La medición quedó desactivada." El `gtag.js` ya cargado queda inerte en esa página; desde la siguiente navegación no se carga.

#### 2.5.5 Comportamiento de la UI
- No mueve el foco al aparecer; no es modal; no atrapa el foco.
- Compensación: `ResizeObserver` → `--lmd-consent-h` en `<html>`; CSS `body { padding-bottom: var(--lmd-consent-h, 0) }` y `html { scroll-padding-bottom: var(--lmd-consent-h, 0) }` (WCAG 2.4.11).
- Panel: "Configurar preferencias" alterna `aria-expanded` y `hidden`; el interruptor alterna `aria-checked` y el texto; "Guardar preferencias" aplica el estado del interruptor.
- Reapertura (`[data-lmd-consent-open]`): muestra el banner con el panel abierto, el estado actual y "Cerrar"; foco al `<h2>`; Escape o "Cerrar" ocultan sin cambiar la decisión y devuelven el foco al botón del pie.
- Fecha del estado: `Intl.DateTimeFormat('es-DO', { day: 'numeric', month: 'long', year: 'numeric' })` sobre la fecha de la cookie, dentro de `<time datetime="AAAA-MM-DD">` (decisión de equipo).
- **No emite eventos** de ningún tipo (CA-13; `consentimiento_decision` es solo el registro local de la cookie).

### 2.6 `medicion.js` (HU-17.3, HU-17.4)

#### 2.6.1 API interna
- `window.lmdMedicion = { enviar( nombre, params ), detener() }`; solo existe tras el consentimiento.
- Escucha `document.addEventListener( 'lmd:medicion', e => enviar( e.detail.evento, e.detail.params ) )`.
- Listeners delegados en `document` (fase de captura, un solo listener por tipo): `a[href^="tel:"]` → `contacto_clic_tel`; `a[href^="mailto:"]` → `contacto_clic_mail`; enlaces con extensión `pdf|xlsx|xls|csv|ods|doc|docx|zip` → `descarga_archivo`; (S9) enlaces con host distinto → `enlace_externo_clic`; `form[role="search"]` `submit` → guarda `origen` en `sessionStorage['lmd.busq.origen']` (solo existe con consentimiento) para el `busqueda_sitio` de la página siguiente.
- Al cargar: `page_view` (= `pagina_vista` de la Matriz); en `search.php`, `busqueda_sitio` y, si conteo 0, `busqueda_sin_resultados` (de `data-lmd-busqueda-*` y `sessionStorage`, que se borra tras leerse); en 404, `pagina_404` (`referencia_tipo` desde `document.referrer`: `interna`/`externa`/`directa`); (S9) en noticia, `noticia_vista` con `completitud_campos` de `data-lmd-completitud` (lo calcula `P/single.php` en servidor con 5 campos).
- `ubicacion` sale del ancestro `[data-lmd-ubicacion]` (`pie`, `contacto`, `menu_interes`, `contenido`…) que ponen las plantillas de ADR 005.

#### 2.6.2 Saneado común
- `ruta_normalizada` = `location.pathname` (sin `?` ni `#`), máximo 100 caracteres.
- `page_location` = `location.origin + ruta_normalizada`; `page_referrer` = mismo origen → origen + ruta; externo → solo origen; vacío → se omite.
- `page_title`: en `pagina_tipo = busqueda` → "Búsqueda"; en `404` → "Página no encontrada"; en el resto `document.title` recortado a 100 y descartado si falla la red de seguridad PII. **Motivo** `[Seguro]`: el `<title>` de búsqueda contiene el término (ADR 006) y GA4 recoge el título por defecto.
- Parámetros comunes: `schema_version "1.0"`, `pagina_tipo`, `plantilla` (de `data-lmd-*` en `<main>`), `dispositivo` (por ancho: < 640 `movil`, < 1024 `tablet`, resto `escritorio`), `idioma "es"`, `consentimiento "medicion"`.

#### 2.6.3 Lista blanca (CA-13)
Tabla de verdad en un objeto `EVENTOS = { nombre: [params permitidos] }` derivado de la Matriz §2. Fase P0 (S7):

| Evento | Parámetros específicos permitidos |
|---|---|
| `page_view` | `ruta_normalizada` (+ `page_location`, `page_referrer`, `page_title` saneados) |
| `directorio_inicio` | `contexto` |
| `directorio_provincia_seleccion` | `provincia_one` |
| `directorio_busqueda` | `provincia_one`, `longitud_termino`, `resultado_conteo`, `frescura`, `latencia_ms`, `pagina_resultados` |
| `directorio_sin_resultados` | `provincia_one`, `longitud_termino`, `accion_ofrecida` |
| `directorio_ficha_apertura` | `provincia_one`, `entidad_id`, `tipo_entidad`, `destino`, `metodo`, `ms_hasta_ficha`, `frescura` |
| `directorio_error_api` | `endpoint`, `estado_http`, `frescura`, `latencia_ms` |
| `contacto_clic_tel`, `contacto_clic_mail` | `ubicacion`, `entidad_id` |
| `descarga_archivo` | `tipo_archivo`, `categoria`, `nombre_archivo`, `tamano_kb`, `ubicacion` |
| `busqueda_sitio` | `longitud_termino`, `resultado_conteo`, `origen`, `filtro` |
| `busqueda_sin_resultados` | `longitud_termino`, `origen` |
| `pagina_404` | `referencia_tipo`, `ruta_normalizada` |

Fase P1 (S9, HU-17.4): `herramienta_imprimir` (`pagina_tipo`), `herramienta_pdf` (`pagina_tipo`, `mecanismo = impresion_navegador`), `herramienta_correo` (`pagina_tipo`), `enlace_externo_clic` (`destino_dominio`, `ubicacion`, `categoria`), `noticia_vista` (`categoria`, `completitud_campos`). Los demás P1/P2 de la Matriz quedan fuera de esta feature.

Reglas de validación por evento (en este orden; cualquier fallo **descarta el evento completo**, no se redacta):
1. Nombre en `EVENTOS` y ≤ 40 caracteres.
2. Se descartan parámetros fuera de la lista del evento y de los comunes.
3. Tipos: enteros como `Number.isInteger`; `si`/`no` como cadenas; `provincia_one` `^[0-9]{2}$|^todas$`; `entidad_id` `^[0-9]{1,12}$` (si METM entrega IDs no numéricos, el parámetro se omite); `longitud_termino` ∈ {`0`,`1`,`2-3`,`4+`}; `ruta_normalizada` sin `?` ni `#`; `latencia_ms` redondeado a 50; `ms_hasta_ficha` a 500.
4. Cadenas ≤ 100 caracteres; ≤ 25 parámetros en total.
5. **Red de seguridad PII** sobre cada valor de cadena (marco §4.5): `[^\s@]+@[^\s@]+`, `\b\d{3}-?\d{7}-?\d\b`, `\b(\+?1)?[ -]?\(?8[024]9\)?[ -]?\d{3}[ -]?\d{4}\b`.
6. **Nunca** se aceptan parámetros llamados `termino`, `q`, `s`, `search_term`, `texto` ni similares: no están en ninguna lista.
7. Un evento por acción: los emisores del directorio llaman una vez por consulta efectiva (tras el debounce), no por tecla.

Eventos **prohibidos** por diseño: tamaño de texto, contraste, `consentimiento_decision` hacia GA4.

#### 2.6.4 Puntos de emisión en `home-portal.js` (P0)
`lmdEmitir()` = `document.dispatchEvent( new CustomEvent( 'lmd:medicion', { detail: { evento, params } } ) )`. Puntos (ya existen como enganches según la Matriz §7.6): primera interacción con el formulario → `directorio_inicio`; `change` del `<select>` → `directorio_provincia_seleccion` (código ONE, DS-05 de [[ADR 002 - integridad-de-datos-sellos-y-directorio]]); render de lista tras ≥ 2 letras → `directorio_busqueda`; 0 coincidencias → `directorio_sin_resultados`; selección de ficha → `directorio_ficha_apertura` (antes de abrir la pestaña); estado de error → `directorio_error_api` (`frescura = error`). `frescura` sale de `meta.frescura`. Sin consentimiento, el evento se despacha y nadie lo escucha.

---

## 3. Decisión de stack visual y UI
- **Banner propio** con clases `lmd-` y tokens de UX §8; **sin CMP de terceros** (marco §1.6) y **sin librería UI**.
- Primitivas nativas [HV-FE-001]: `hidden`, `button[role="switch"]`, `aria-expanded`, `ResizeObserver`, `Intl.DateTimeFormat`, `CustomEvent`. Sin `<dialog>` (no es modal).
- Iconografía: ninguna obligatoria (texto). Sin gráficos. Sin layout shell (componente fijo abajo, contenedor 1200 px).
- **Dependencias autorizadas**: ninguna de código. **Servicio externo autorizado**: `googletagmanager.com` (y los colectores de Google Analytics que use `gtag.js`), solo tras consentimiento (marco §2.9).

---

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| CMP de terceros (Cookiebot, OneTrust) | Dominio y cookies antes de decidir (contra CA-12) y coste recurrente (marco §1.6) |
| Modo **avanzado** de Consent Mode (pings sin cookies antes de decidir) | Envía peticiones a Google antes del consentimiento: incumple CA-12 y la Matriz V1 `[Seguro]` |
| Site Kit como cargador | No auditado; su carga no se subordina a este banner (decisión del dueño) |
| Google Tag Manager (contenedor) | Añade un segundo nivel de configuración fuera del repositorio donde se podrían activar etiquetas sin revisión; `gtag.js` directo basta para 1 propiedad `[Probable]` |
| Decidir la visibilidad del banner en PHP leyendo la cookie | Rompe la caché de página (HTML distinto por visitante) y obliga a `Vary: Cookie` `[Probable]` |
| Encolar `medicion.js` siempre | Habría código y listeners de medición antes del consentimiento (Matriz §3.1) |
| Enviar el término de búsqueda redactado | Prohibido por el marco §4.5 y la Matriz §1.6 |
| Measurement Protocol desde el servidor | Sin consentimiento de navegador asociado (Matriz §2.6); fuera de alcance |
| Guardar el ID en `lmd_portal_options` | Prohibido por la decisión del dueño (constante de configuración) |

---

## 5. Contratos

### 5.1 Endpoints
**Ninguno propio.** El tema no recibe datos de consentimiento ni de medición (0 escrituras, 0 endpoints públicos nuevos). Única comunicación externa: `GET https://www.googletagmanager.com/gtag/js?id={ID}` y las peticiones que emite `gtag.js`, **solo** con `lmd_consent = m1`.

### 5.2 Configuración inyectada (`window.lmdConsentConfig`)
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:consent-config:1.0.0",
  "type": "object",
  "additionalProperties": false,
  "required": ["proveedor", "version", "cookie", "maxAgeDias", "measurementId", "medicionUrl"],
  "properties": {
    "proveedor": { "const": "ga4", "description": "Si el proveedor efectivo es 'ninguno', este objeto no se imprime" },
    "version": { "type": "string", "pattern": "^[0-9]+$" },
    "cookie": { "const": "lmd_consent" },
    "maxAgeDias": { "type": "integer", "minimum": 1, "maximum": 365 },
    "measurementId": { "type": "string", "pattern": "^G-[A-Z0-9]{4,16}$", "description": "Leído de la constante; público por naturaleza, nunca versionado" },
    "medicionUrl": { "type": "string", "format": "uri", "description": "URL de P/assets/js/medicion.js con versión filemtime, mismo origen" }
  }
}
```

### 5.3 Cookie `lmd_consent`
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:lmd-consent-cookie:1.0.0",
  "type": "string",
  "pattern": "^v[0-9]{1,4}\\.m[01]\\.[0-9]{8}$",
  "description": "v{consentimiento_version}.m{1 acepta | 0 rechaza}.{AAAAMMDD}. Primera parte, necesaria, Path=/, SameSite=Lax, Secure en https, Max-Age ≤ 365 d (180 por defecto). Sin identificador de persona; el servidor no la lee",
  "examples": ["v1.m0.20261121"]
}
```

### 5.4 Evento interno `lmd:medicion`
```json
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "$id": "urn:lmd:schema:evento-medicion-interno:1.0.0",
  "type": "object",
  "required": ["evento", "params"],
  "properties": {
    "evento": { "type": "string", "pattern": "^[a-z][a-z0-9_]{0,39}$" },
    "params": { "type": "object", "maxProperties": 25, "additionalProperties": { "type": ["string", "integer"] } }
  }
}
```
La carga final a GA4 sigue el esquema de la Matriz §3.1.

### 5.5 Datos y migraciones
Sin migraciones. Lee `medicion.proveedor` y `medicion.consentimiento_version` (esquema del marco §2.4, ADR 001) y `paginas.cookies`, `enlaces_legales.privacidad_page_id` (vía ADR 005). Constante documentada solo por nombre: `LMD_GA4_MEASUREMENT_ID`.

---

## 6. Seguridad y privacidad
- **Autenticación/autorización**: no hay escrituras; cambiar `medicion.*` exige la capacidad del panel "Portal LMD" (ADR 001). Definir la constante es acceso a `wp-config.php` (TIC).
- **Nonces**: no aplican (sin formularios ni AJAX). La cookie no es secreta y no es `HttpOnly` porque la lee JS.
- **Validación**: ID con patrón en PHP y en JS; cookie con patrón estricto; parámetros con lista blanca y red PII; `sessionStorage` solo con valores de la lista (`cabecera`, `pagina`, `404`).
- **Escape**: banner con `esc_html__`/`esc_attr__`/`esc_url`; configuración con `wp_json_encode` + `JSON_HEX_TAG`; JS solo `textContent`.
- **Privacidad (Ley 172-13)**: 0 peticiones y 0 cookies de medición antes de "Aceptar"; señales de publicidad siempre denegadas; sin User-ID, sin Google Signals, `send_page_view: false`; URL sin query; título saneado; sin texto libre. Configuración de la propiedad (Signals, medición mejorada desactivada, retención mínima, dimensiones de la Matriz §3.3) es Nivel 3 (HU-T9/HU-04.2).
- **CSP recomendada a TIC** (cuando se active): `script-src 'self' https://www.googletagmanager.com` + nonce para inline; `connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://*.googletagmanager.com`; `img-src` con los mismos dominios `[Probable]` (verificar en `Report-Only`).
- **Secretos**: ninguno (el ID de medición es público, pero se trata como configuración y no se versiona).

---

## 7. Rendimiento
- Sin consentimiento: `consent.js` ≤ 4 KB gzip, 0 peticiones de terceros, 0 bloqueo de render (`defer`).
- Con consentimiento: + `medicion.js` ≤ 6 KB gzip (mismo origen) + `gtag.js` async de Google (fuera del presupuesto propio; V10 de la Matriz mide LCP/TBT antes y después).
- Banner fijo abajo: no desplaza el contenido superior (CLS ≈ 0) `[Probable]`; la compensación es `padding-bottom`.
- Listeners delegados: 3-4 en `document`, independientes del número de enlaces.

---

## 8. Plan de pruebas
| # | Prueba | Herramienta | Criterio |
|---|---|---|---|
| T1 | Sintaxis | `<PHP_CLI_LOCAL> -l P/inc/privacy.php` y plantillas | 0 errores |
| T2 | `tests/js/test-consent-cookie.js` | `node` (vm + stub de `document.cookie`, `location`, `createElement`) | Parseo/serialización; versión vieja = sin decisión; `Secure` solo en https; **0 `<script>` hacia Google sin m1**; m1 inserta 1 `gtag.js`; orden de comandos de §2.5.3; revocación borra `_ga`/`_ga_X` y fija `ga-disable` |
| T3 | `tests/js/test-medicion-whitelist.js` (**CA-13**) | `node` | Parámetros fuera de lista descartados; `@`, cédula y teléfono descartan el evento; `ruta_normalizada` sin `?`; nombre ≤ 40; ≤ 25 parámetros; cadenas ≤ 100; `page_title` = "Búsqueda" en búsqueda; término con correo/cédula/teléfono: 0 apariciones en cualquier carga |
| T4 | `tests/js/test-medicion-sin-eventos-a11y.js` | `node` sobre `toolbar.js` + `medicion.js` | Tamaño y contraste: 0 `CustomEvent`, 0 `gtag` |
| T5 | Interruptor doble | `lmd.local`: sin constante / con constante y `proveedor = ninguno` / ambos | Solo el tercer caso imprime banner, botón y `consent.js` |
| T6 | **CA-12** (Matriz V1) | Perfil limpio, DevTools Network + Application en `http://localhost:10011/` | Antes de decidir: 0 peticiones a `googletagmanager.com`, `google-analytics.com`, `analytics.google.com`; 0 cookies `_ga*` |
| T7 | Matriz V2 | "Rechazar" + 5 páginas; luego aceptar y revocar | 0 peticiones tras rechazar; tras revocar, 0 `_ga*` y 0 peticiones nuevas |
| T8 | Matriz V3 + HU-17.1 | Revisión visual, teclado, NVDA | Botones idénticos; región "Preferencias de privacidad"; foco no tapado; reapertura desde el pie; Escape en reapertura; versión nueva (`consentimiento_version` 1 → 2) vuelve a mostrar el banner |
| T9 | Matriz V4-V5 (recorrido F1) | Consola (`dataLayer`) y, con propiedad de staging (HU-04.2), DebugView | 1 evento por acción, ninguno por tecla; 100 % de P0 emitidos |
| T10 | Accesibilidad del banner | axe-core y Nu Html Checker (HU-18.3 de ADR 005) | 0 críticos, 0 errores |
| T11 | Site Health | Definir `GOOGLESITEKIT_VERSION` en un mu-plugin local temporal | Prueba crítica visible; sin ID impreso |
| T12 | Barrido | `rg 'G-[A-Z0-9]{6,}'` en `P/` y `H/` | 0 coincidencias (el ID no está en el código) |

En `lmd.local` la constante se define en el `wp-config.php` local (no versionado) con el ID de la propiedad de staging si HU-04.2 lo entregó; si no, con un ID sintácticamente válido de prueba y sin afirmar recepción de datos en GA4. Lo validado es comportamiento local, no de producción.

---

## 9. Migración y reversa
**Migración (`lmd.local`)**: exportar BD → definir la constante local → `medicion.proveedor = ga4` en "Portal LMD" → páginas de privacidad y cookies asignadas → T1-T12.
**Producción** (Nivel 3, HU-T9): propiedad GA4 configurada según la Matriz §3.3, constante en `wp-config.php`, `proveedor = ga4`, inventario de plugins de analítica (HU-01.1), textos aprobados por Jurídica (HU-04.1) y QA de datos en 48 h (V12).
**Reversa inmediata sin despliegue** (interruptor de emergencia): `medicion.proveedor = ninguno` en el Customizer o retirar la constante → desaparecen banner, botón y scripts en la siguiente petición. Las cookies `_ga*` existentes caducan solas o se borran al revocar; un cambio de `consentimiento_version` fuerza una nueva decisión. Reversa de código: `git revert` del commit de la historia.

---

## 10. Plan de implementación
| # | Tarea | Rol | HU | Sprint | Depende de |
|---|---|---|---|---|---|
| 1 | `P/inc/privacy.php`: ID, proveedor efectivo, versión, duración, configuración, encolado, Site Health | backend-dev | HU-17.2 | S6 | ADR 001 (`lmd_get_option()`) |
| 2 | `components/consentimiento.php`, `consentimiento.css`, `lmd_render_consent_banner()` en `lmd_after_header`, `lmd_privacy_preferences_button()` en el pie | frontend-dev | HU-17.1 | S6 | 1, ADR 005 (cabecera, pie, `html.lmd-js`) |
| 3 | `consent.js`: cookie, UI, compensación, reapertura, anuncios + T2 (parte UI) | frontend-dev | HU-17.1 | S6 | 2 |
| 4 | `consent.js`: cargador Consent Mode v2, revocación y borrado de `_ga*` + T2 | frontend-dev | HU-17.2 | S7 | 3 |
| 5 | `medicion.js`: lista blanca, saneado, red PII, `page_view`, listeners delegados, búsqueda y 404 + T3 | frontend-dev | HU-17.3 | S7 | 4, ADR 006 (atributos `data-lmd-busqueda-*`) |
| 6 | `home-portal.js`: `lmdEmitir()` en los 6 puntos P0 con `codigo_one` y `meta.frescura` | frontend-dev | HU-17.3 | S7 | 5, ADR 002 (DS-05, `meta.frescura`) |
| 7 | Atributos `data-lmd-pagina-tipo`/`plantilla` en `<main>` de las plantillas | backend-dev | HU-17.3 | S7 | ADR 001 (`lmd_main_open( $args )`) |
| 8 | T1, T5-T12, `QA/QA - medicion-ga4-y-consentimiento.md`, README (constante por nombre, interruptor doble, versión menor), documentación de funciones y del evento `lmd:medicion` | qa-engineer | HU-17.1 a HU-17.3 | S7 | 1-7 |
| 9 | Eventos P1: herramientas en `toolbar.js`, `enlace_externo_clic`, `noticia_vista` (`data-lmd-completitud` en `P/single.php`) + T4 | frontend-dev | HU-17.4 | S9 | 5, ADR 005 |
| 10 | QA de HU-17.4 y actualización del README | qa-engineer | HU-17.4 | S9 | 9 |

---

## 11. Riesgos y consecuencias
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R6 / RC-4 | Jurídica aprueba tarde (HU-04.1) y A2 5.04.3 queda abierto | `[Probable]` · Medio | Código listo con proveedor `ninguno`; textos marcados provisionales; cambiar el texto sube `consentimiento_version` |
| RS-9 | Site Kit u otro plugin carga GA4 sin consentimiento | `[Especulando]` · Alto | Site Health crítico; HU-01.1; desactivación Nivel 3 |
| RS-10 | Transferencia internacional sin tratamiento legal | `[Probable]` · Medio | Texto de privacidad de HU-04.1 |
| R-07-1 | Spec y decisión divergen (etiquetas, término de búsqueda) | `[Seguro]` · Bajo | Documentado en §1.1; product-owner ajusta los criterios antes de QA |
| R-07-2 | GA4 recoge automáticamente datos no previstos (título, URL) | `[Probable]` · Alto | `set` de `page_location`/`page_referrer`/`page_title` antes de `config`; medición mejorada desactivada en la propiedad (Nivel 3); T3 |
| R-07-3 | El borrado de `_ga*` falla en dominios con configuración atípica | `[Probable]` · Bajo | Intento en todos los sufijos; `ga-disable` impide nuevos envíos aunque quede una cookie |
| R-07-4 | Cookie `Secure` en HTTP local no se guarda | `[Seguro]` · Bajo | `Secure` condicionado a https |
| R-07-5 | Caché de página con HTML antiguo tras subir `consentimiento_version` | `[Probable]` · Bajo | La versión viaja en la configuración inline; purgar caché al cambiarla (TIC) |
| (+) | Cumple Ley 172-13 y A2 5.04.3 sin infraestructura propia; desactivable sin despliegue; 0 código de medición antes de consentir | `[Probable]` | — |
| (−) | Mide solo a quien consiente (K17); datos en Google | `[Seguro]` | Informar cobertura en cada reporte (Matriz §4.1) |

---

## 12. Criterios de aceptación trazados
| Criterio | Diseño | Prueba |
|---|---|---|
| **CA-12** 0 peticiones a Google y 0 `_ga*` sin decisión | §2.1 (3), §2.5.2, §2.5.3 | T2, T6 |
| HU-17.2 0 eventos tras rechazar en 5 páginas | §2.5.2 (m0) | T7 |
| HU-17.2 revocación borra `_ga*` y detiene eventos | §2.5.4 | T2, T7 |
| HU-17.2 ID 0 veces en el código; sin constante no hay GA4 | §2.3, §5.2 | T5, T12 |
| HU-17.2 sin User-ID, sin Signals, sin publicidad | §2.5.3, §6 | T2; auditoría de propiedad (Nivel 3) |
| **CA-13** 0 campos fuera de lista, 0 `@`, 0 teléfonos/cédulas, 0 `?` en ruta | §2.6.2, §2.6.3 | T3 |
| HU-17.3 1 evento por acción en F1 | §2.6.4 | T9 |
| HU-17.3 término con PII no llega a GA4 | §1.1 (no se envía), §2.6.2 (título) | T3 |
| HU-17.1 botones idénticos, teclado, foco no tapado, no bloqueante, nombre "Preferencias de privacidad", enlace a privacidad, reapertura, nueva versión, cookie ≤ 12 meses sin identificar | §2.4, §2.5.1, §2.5.5, §5.3 | T8, T10 |
| HU-17.4 herramientas emiten; tamaño y contraste 0 eventos | §2.6.3 (P1) | T4 |

ADR listo para implementación (aprobado por autonomía, [[Decision - Autonomia de Ejecucion 2026-11-19]]). La activación con el ID real en producción sigue siendo Nivel 3.
