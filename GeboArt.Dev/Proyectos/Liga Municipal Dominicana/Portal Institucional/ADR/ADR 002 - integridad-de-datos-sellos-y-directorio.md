---
tags: [portal-institucional-lmd, adr]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
spec: "[[Spec - integridad-de-datos-sellos-y-directorio]]"
ux: "[[UX - integridad-de-datos-sellos-y-directorio]]"
historias: [HU-11.1, HU-11.2, HU-11.3, HU-11.4, HU-12.1, HU-12.2, HU-12.3, HU-19.1, HU-19.2]
criterios: [CA-01, CA-02, CA-06, CA-07, CA-08]
sprint: S4 a S8
---
# ADR 002 - Integridad de datos, sellos y directorio

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - integridad-de-datos-sellos-y-directorio]] · UX: [[UX - integridad-de-datos-sellos-y-directorio]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-03 a DS-06, DS-08, DS-09; §2.5 a §2.7, §2.13, §3.2 a §3.4, §3.8) · Depende de: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] · Índice: [[Indice de ADR P1 - Parte 1]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

**Diagnóstico.** El directorio publica fixtures como `data_source: origin` cuando METM cae, borra caché en cada petición y crea transients sin tope. Las cifras y los sellos se publican sin procedencia ni vigencia. Este ADR elimina el mock, acota la caché con un circuit breaker, normaliza los errores de `lmd/v1`, crea el CPT `lmd_indicador` con traza auditable y filtra los sellos por vigencia en cada render.

Pre-flight de memoria: solo aplica [HV-FE-001] (en el cliente, primitivas nativas). No coincide con ningún patrón invalidado. Tokens de entorno (`<LOCAL_PHP>`, `<WP_ROOT>`): ver [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] §0.

## 1. Contexto

| Historia | Alcance aquí | CA | Sprint |
|---|---|---|---|
| HU-11.1 | Sin fixtures, sin relleno, 503 tipificado | CA-01, CA-02, CA-06 | S4 |
| HU-11.2 | Sellos vigentes y verificados, solo en el pie, aviso a 90 días | CA-08 | S5 |
| HU-11.3 | CPT `lmd_indicador` con fuente, fecha de corte, historial y capacidades | caso 10 | S5 |
| HU-11.4 | Solo mantenimiento de sitio completo (503 + `Retry-After`) | — | S8 |
| HU-12.1 | Caché acotada, limpieza única de legados, circuit breaker y copia guardada | CA-07 | S8 |
| HU-12.2 | Código ONE canónico, error 400 tipificado y `data_source` obsoleto | — | S8 |
| HU-12.3 | Sin nonce, ficha avisada en METM, trato de usted, listbox limpio, Limpiar 44 × 44 | casos 7 | S7 |
| HU-19.1 | `lmd_log()` sin PII | — | S8 |
| HU-19.2 | 6 comprobaciones en Salud del sitio | — | S8 |

Hallazgos verificados en el código (`liga-municipal-dominicana/`):
- `[Seguro]` `inc/directory-api.php`:
  - `:142` filtro `lmd_directory_upstream_response`; `:220` `lmd_directory_get_mock_fixtures()`; `:395` `lmd_directory_mock_upstream_provider()`.
  - `:708-715` fixtures como `origin`; `:835-841` `lmd_directory_use_mock_fallback`.
  - `:640-641` hace `delete_transient` en cada petición; `:760-762` claves por cada `q`.
  - `:167-171` clave leída de `get_option`, enviada en dos cabeceras. Su corrección está en el [[ADR 004 - seguridad-pruebas-y-artefacto-de-release]].
  - `:26-57` acepta cualquier host `.gob.do` y `http`; `:949` y `:986` envían `X-LMD-Data-Source`; `:929` admite `per_page` de 1 a 50 sin enumeración.
- `[Seguro]` `inc/home.php:173-178` y `inc/customizer.php:699-724` traen cifras por defecto. `template-parts/home/section-stats.php:58,70`, `section-transparency.php:20,39` y `template-parts/banners/banner-carrusel.php:29` las imprimen. `README.md:84,184` contiene "A+", y **CA-02 cubre también el README** porque forma parte del tema.
- `[Seguro]` `template-parts/certifications/stamps.php:6-31`:
  - hace `WP_Query` sin filtrar la vigencia;
  - escribe "No hay certificaciones registradas.";
  - incrusta `iframe` sin allowlist.
- `[Seguro]` El CPT `certificacion` es `public => true` con `rewrite certificaciones` y `show_in_rest => true` (`inc/post-types.php:86-91`). Cada sello, también los vencidos, tiene URL pública y aparece en `/wp/v2/certificacion`. Este hallazgo no estaba en el ADR-Hibrido.
- `[Seguro]` `front-page.php:20` incluye los sellos en la portada.
- `[Seguro]` `assets/js/home-portal.js:397,844` envían `X-WP-Nonce`; `inc/assets.php:344-345` localiza dos veces la configuración; `:332-341` tiene textos en tuteo y sin fecha.
- `[Seguro]` Mantenimiento por página: `inc/hooks/page-maintenance.php` (cargado en `inc/hooks.php:3`) e `inc/meta-boxes/page-maintenance-meta.php`.

Decisión de equipo del ciclo aplicada: las fechas visibles se escriben "21 de noviembre de 2026" con `datetime` ISO, mediante `lmd_time()` (ADR 001). Esto **resuelve la pregunta 2 de la UX**: el sello y el chip usan el mismo formato, en lugar de `dd/mm/aaaa` y "12 mar. 2026".

## 2. Decisión
1. **Sin mock en el artefacto.** Se eliminan las dos funciones de fixtures y los dos filtros de simulación. Las pruebas simulan METM **solo** con `pre_http_request` del núcleo. Sin red y sin caché, provincias y entidades responden 503 `lmd_directorio_no_disponible`.
2. **Caché acotada** según el inventario cerrado de §2.5 del ADR-Hibrido. Se persisten provincias y listados por provincia sin `q`. La búsqueda libre va solo a object cache, y sin él no se persiste. El circuit breaker abre 60 s tras 3 fallos. Los legados se limpian una sola vez por CLI.
3. **Contrato `lmd/v1` v1.1:**
   - `codigo_one` canónico y `meta.frescura`;
   - errores uniformes normalizados en `rest_post_dispatch`;
   - `per_page ∈ {5,10,20,50}`;
   - sin `X-LMD-Data-Source`;
   - `data_source` marcado como obsoleto.
4. **Ficha en METM:** solo `https` y host en `LMD_METM_FICHA_HOSTS`. Si no, `has_ficha: false`.
5. **Indicadores:** CPT no público `lmd_indicador`. La **traza de auditoría** es una instantánea JSON en `post_content`, versionada por las revisiones nativas. Los metadatos tipados sirven para consultar.
6. **Sellos:** CPT `certificacion` pasa a **no público**. Tiene metadatos de vigencia y verificación, se evalúa en cada render y aparece **solo en el pie**.
7. **Mantenimiento:** se retira el de página. Para el sitio completo se usa la constante `LMD_MANTENIMIENTO`.
8. **Observabilidad:** `lmd_log()` con contexto en allowlist y 6 pruebas de Salud del sitio.

## 3. Decisión de stack visual y UI
- **Componentes:** Kit SDD + `--lmd-*` + clases `lmd-`, sin librería nueva. Así lo pidió la UX §2 y lo justifica el ADR-Hibrido §1.6. El combobox WAI-ARIA 1.2 existente se conserva y solo se corrigen sus brechas.
- **Iconos:** el sprite autoalojado del ADR 003 (`lmd_icon()`) para reloj, alerta, ubicación y cierre.
- **Gráficos:** ninguno.
- **Layout:** banda Territorio en rejilla 4/8/12 (UX §4.3). No hay sidebar ni selector dark/light (el SDD no tiene modo oscuro; el alto contraste es de la barra de herramientas).
- **Dependencias autorizadas:** ninguna nueva.

## 4. Alternativas rechazadas
| Alternativa | Motivo |
|---|---|
| Mock "honesto" etiquetado como ejemplo | Restricción 8 del ADR-Hibrido `[Seguro]` |
| Mantener `lmd_directory_upstream_response` solo con `WP_DEBUG` | Seguiría en el artefacto (CA-01). `pre_http_request` del núcleo cubre la necesidad de prueba `[Seguro]` |
| Persistir la búsqueda libre en transients con tope LRU propio | Cada actualización del índice LRU es una escritura en `wp_options` por consulta; reintroduce el problema `[Probable]` |
| Normalizar errores en `rest_request_after_callbacks` (ADR-Hibrido §3.2) | **Ajuste de este ADR:** se usa `rest_post_dispatch`, que recibe todas las respuestas del namespace, incluidas las de validación de argumentos y las de ruta inexistente, y permite fijar cabeceras en un solo punto `[Probable]` |
| Confiar en `revisions_enabled` de `register_post_meta` (WP ≥ 6.4) como única traza | La copia del meta se toma al crear la revisión, que ocurre antes de que el meta box guarde (`post_updated` → `save_post`). La revisión podría reflejar el valor anterior y no el nuevo `[Especulando]`. La instantánea en `post_content` se construye en `wp_insert_post_data`, antes de la revisión, y es determinista `[Probable]` |
| Sello mediante `iframe` de la OGTIC como opción por defecto | Añade un dominio de terceros por página y no permite `alt` ni dimensiones estables. Se prefiere una imagen local, y el `iframe` queda como respaldo con allowlist `[Probable]` |
| Modo de mantenimiento en `lmd_portal_options` | Lo podría activar cualquier editor del Customizer. Cerrar el sitio es una decisión operativa de TIC: constante en `wp-config.php` `[Probable]` |

## 5. Diseño concreto

### 5.1 Directorio (`liga-municipal-dominicana/inc/directory-api.php`, refactor)

**Se eliminan:** `lmd_directory_get_mock_fixtures()`, `lmd_directory_mock_upstream_provider()`, `apply_filters( 'lmd_directory_upstream_response' … )`, `apply_filters( 'lmd_directory_use_mock_fallback' … )`, los dos `delete_transient` de `:640-641`, las claves `lmd_dir_q_*` y `lmd_dir_st_*`, y las cabeceras `X-LMD-Data-Source`.

**Funciones nuevas o modificadas:**

| Firma | Contrato |
|---|---|
| `lmd_directory_catalogo_one(): array<string, array{nombre: string, slug: string, metm_term_id: string}>` | Catálogo estático de las 32 demarcaciones, con el **código ONE como clave**. Fusiona `slug_to_term_map` (`:478+`) y `lmd_home_provinces()`. Declara la fuente y la fecha en el docblock. La verificación contra la ONE la hace data-analyst (HU-05.2) |
| `lmd_directory_resolve_provincia( string $input ): array{one: string, term_id: string}\|null` | Acepta ONE `^[0-9]{1,2}$` (rellena a 2 dígitos), slug o Term ID (deprecado). Mira primero el mapa de la caché de provincias (`codigo_oficial`) y después el catálogo. Sustituye a `lmd_directory_resolve_provincia_term_id()`, que queda como envoltorio deprecado una versión menor |
| `lmd_directory_validate_ficha_url( mixed $raw ): string` | `https`, sin credenciales en la URL, y host igual a uno de `lmd_directory_ficha_hosts()` o subdominio suyo. Sustituye a `lmd_directory_validate_gov_url()`, que se elimina |
| `lmd_directory_ficha_hosts(): array` | `LMD_METM_FICHA_HOSTS` (cadena separada por comas en `wp-config.php`). Si no existe, `['municipalidadentusmanos.gob.do']`. Pendiente de HU-03.1 |
| `lmd_directory_normalize_entity( array $raw ): array` | Añade `provincia_codigo_one` y el objeto `ficha` `{url, externa: true, destino: "Municipalidad en tus Manos (METM)"}` o `null`. `tipo_label` pasa a "Junta de distrito municipal". Conserva `provincia_id` (deprecado) |
| `lmd_directory_fetch_upstream( string $endpoint, array $query_args = array() ): array\|WP_Error` | Sin filtro de preempt. Mide la latencia con `hrtime( true )`. Si falla, dispara `do_action( 'lmd_directory_upstream_failed', array( 'codigo' => …, 'latencia_ms' => …, 'endpoint' => $endpoint ) )` y registra el fallo en el breaker. Si acierta, reinicia el breaker. Base URL y autenticación: ADR 004 |
| `lmd_directory_breaker_is_open(): bool` | Lee `lmd_dir_cb` `{fallos: int, abierto_hasta: int}` |
| `lmd_directory_breaker_record_failure(): void` | `fallos + 1`. Al llegar a 3, `abierto_hasta = time() + 60`. TTL del transient: 120 s |
| `lmd_directory_breaker_reset(): void` | Borra `lmd_dir_cb` **solo si existe** (0 escrituras en el camino normal) |
| `lmd_directory_get_provincias(): array\|WP_Error` | Fresca (24 h) → si el breaker está cerrado, origen → stale (30 d) → `WP_Error` 503. Cada éxito guarda `obtenido_en` (timestamp de obtención) |
| `lmd_directory_search_entidades( string $q, string $provincia, int $page, int $per_page ): array\|WP_Error` | Si `q === ''`, `page ≤ 20` y `per_page ∈ {5,10,20}`: transients `lmd_dir_lp_{md5(one\|page\|per_page)}` (1 h) y `lmd_dir_lp_st_{…}` (7 d). Si hay `q`: `wp_cache_get/set` en el grupo `lmd_dir` (600 s) **solo** con `wp_using_ext_object_cache()`; sin object cache no se persiste nada. Parámetros hacia METM: `search`, `provincia_id` (Term ID resuelto), `page` y `per_page`. Se dejan de enviar `q` y `provincia` duplicados; depende de HU-03.1 y, si METM no lo confirma, se reactivan por constante `LMD_METM_PARAMS_LEGADOS` |
| `lmd_directory_build_meta( array $cached, bool $stale ): array` | `{frescura: vigente\|desactualizado, actualizado_en: ISO 8601 desde obtenido_en, fuente: {nombre, url}, aviso}`. `aviso` = "Mostrando la última consulta guardada el {lmd_fecha_texto}." o `null` |
| `lmd_rest_get_directory_provincias( WP_REST_Request $r ): WP_REST_Response\|WP_Error` | Devuelve `WP_Error` cuando no hay datos (ya no hay fixtures) |
| `lmd_rest_get_directory_entidades( WP_REST_Request $r ): WP_REST_Response\|WP_Error` | `provincia` validada con `^[0-9]{2}$` o, durante v1, slug o Term ID. `per_page` con `'enum' => array( 5, 10, 20, 50 )`. `page` de 1 a 100 |

### 5.2 Errores uniformes (`liga-municipal-dominicana/inc/rest-errors.php`, nuevo)

| Firma | Contrato |
|---|---|
| `lmd_rest_error( string $code, int $status, array $extra = array() ): WP_Error` | Fábrica con `message` en español y `data.type = urn:lmd:api:error:<slug>` según el catálogo de §3.2 del ADR-Hibrido |
| `lmd_rest_motivos(): array` | `per_page` → "Debe ser 5, 10, 20 o 50."; `page` → "Debe ser un número entre 1 y 100."; `provincia` → "Debe ser un código ONE de dos dígitos."; `q` → "Debe tener 100 caracteres o menos."; `destacados` → "Debe ser verdadero o falso." |
| `lmd_rest_normalize_response( WP_HTTP_Response $result, WP_REST_Server $server, WP_REST_Request $request ): WP_HTTP_Response` | En `rest_post_dispatch`, solo si `str_starts_with( $request->get_route(), '/lmd/v1' )`. Hace tres cosas: `rest_invalid_param`/`rest_missing_callback_param` → 400 `lmd_parametro_invalido` con `errors[]`; cualquier código que no empiece por `lmd_` → 500 `lmd_error_interno` sin mensaje técnico; cabeceras según la tabla de §3.1 del ADR-Hibrido (`no-store` en 4xx y 5xx salvo 404, y `Retry-After: 30` en 503) |
| `lmd_rest_permiso_lectura_publica(): bool` | `return true;`. Es el `permission_callback` con nombre, documentado como excepción en OpenAPI |

### 5.3 Indicadores (`inc/post-types.php`, `inc/post-meta.php` nuevo, `inc/indicadores.php` nuevo)
- **CPT:** `register_post_type( 'lmd_indicador', array( 'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'supports' => array( 'title', 'revisions' ), 'capability_type' => 'page', 'map_meta_cap' => true, 'menu_icon' => 'dashicons-chart-bar' ) )`. Con `capability_type page` lo editan el rol Editor y los administradores, pendiente de Q4 `[Probable]`.
- **Meta** (`register_post_meta( 'lmd_indicador', 'lmd_ind_<campo>', array( 'single' => true, 'type' => …, 'sanitize_callback' => …, 'auth_callback' => 'lmd_meta_auth_edit_pages', 'show_in_rest' => false, 'revisions_enabled' => true ) )`): campos `valor` (number), `unidad`, `formato`, `fuente_nombre`, `fuente_url`, `fecha_corte`, `fecha_publicacion`, `umbral_frescura_dias`, `metodologia_url` y `estado`. El título del post es la etiqueta.
- **Meta box** `lmd_indicador_meta_box( WP_Post $post ): void`:
  - nonce `lmd_indicador_guardar` / campo `lmd_indicador_nonce`;
  - calcula el estado mostrado con `lmd_indicador_es_valido()` y escribe "Esta cifra no se publicará porque falta: {campos}." sin usar transients.
- **Guardado:**
  - `lmd_indicador_snapshot_content( array $data, array $postarr ): array` en `wp_insert_post_data`, solo para `lmd_indicador`. Verifica el nonce y `current_user_can( 'edit_post', $id )`, y escribe en `post_content` el JSON (`wp_json_encode`, claves ordenadas) de los campos saneados. **Es la traza auditable**: cada cambio produce una revisión con el valor anterior y el nuevo, visible en la pantalla de revisiones nativa.
  - `lmd_indicador_save_meta( int $post_id ): void` en `save_post_lmd_indicador`. Con nonce, capacidad, `wp_unslash` y saneado, escribe los metadatos e invalida `lmd_cifras_v1`.
- **Lectura** (`inc/indicadores.php`):

| Firma | Contrato |
|---|---|
| `lmd_indicador_es_valido( int $id, string $hoy ): array{valido: bool, faltan: string[]}` | Regla de §2.5 del ADR-Hibrido: los 6 campos requeridos, `estado = publicado`, `fecha_corte ≤ hoy` y `fuente_url` en `https` |
| `lmd_indicador_to_array( int $id, string $hoy ): array` | Esquema de ítem de `/cifras` (§3.6 del ADR-Hibrido). `valor_formateado` con `number_format_i18n` (Q9 abierta). `estado_frescura` = `desactualizado` si `hoy − fecha_corte > umbral_frescura_dias` |
| `lmd_get_indicadores_validos( int $max = 50 ): array` | IDs desde `lmd_cifras_v1` (1 h, solo IDs). La validez y la frescura se evalúan **en cada llamada** con `wp_date( 'Y-m-d' )` |
| `lmd_get_indicadores_destacados(): array` | Cruza `lmd_get_option( 'portada.indicadores_destacados' )` con los válidos, en el orden configurado, máximo 4. Los IDs inválidos se ignoran |

El render (sección Dato) y `GET /cifras` los define el [[ADR 003 - activos-base-y-portada-d4]].

### 5.4 Sellos (`inc/post-types.php`, `inc/meta-boxes/certificaciones.php`, `inc/sellos.php` nuevo, `template-parts/certifications/stamps.php` reescrito)
- **CPT `certificacion`:** `public => false`, `publicly_queryable => false`, `show_ui => true`, `show_in_rest => false`, sin `rewrite`. Así ningún sello vencido tiene URL pública ni aparece en la REST. El paso de upgrade `lmd_upgrade_v2_flush_rewrite()` llama una vez a `flush_rewrite_rules( false )`.
- **Meta nuevos** (además de `iframe_url`, `tooltip` y `verificacion_url`):

| Meta | Regla |
|---|---|
| `lmd_cert_norma` | Requerido. `^NORTIC [A-Z][0-9](-[0-9]{4}\|:[0-9]{4})$` `[Probable]` |
| `lmd_cert_fecha_emision` | Requerido. `Y-m-d` |
| `lmd_cert_fecha_vencimiento` | Requerido. `Y-m-d`, posterior a la emisión |
| `lmd_cert_fecha_verificacion` | Requerido. `Y-m-d`, no posterior a hoy |
| `lmd_cert_verificado_por` | Se asigna `get_current_user_id()` cuando cambia la fecha de verificación. No es editable |
| `lmd_cert_imagen_id` | Adjunto con la imagen oficial del sello (preferido) |

- **URLs** (`iframe_url`, `verificacion_url`): `https` y host en `lmd_sellos_hosts()`. Por defecto `nortic.ogtic.gob.do` y `digeig.gob.do` `[Probable]`, a confirmar con las URL reales. Si no cumplen, el meta se guarda vacío y el meta box avisa. **Corrección:** `lmd_render_certificaciones_meta_box` deja de escapar antes de tiempo y pasa a escapar en la salida.

| Firma | Contrato |
|---|---|
| `lmd_sello_es_vigente( int $id, string $hoy ): bool` | Todos los campos requeridos presentes, `verificacion ≤ hoy ≤ vencimiento`, `verificacion_url` válida y (`imagen_id` o `iframe_url` válido) |
| `lmd_get_sellos_vigentes(): array<int, array{id, norma, imagen_id, iframe_url, verificacion_url, vence, verificado}>` | IDs desde `lmd_sellos_v1` (12 h). La vigencia se evalúa **en cada llamada** |
| `lmd_sellos_por_vencer( int $dias = 90 ): array` | Para el aviso interno y Salud del sitio |
| `lmd_sellos_admin_notice(): void` | `admin_notices`, solo con `current_user_can( 'manage_options' )` y en el escritorio o en `edit-certificacion`. Texto: "El sello {norma} vence el {fecha}. Verifíquelo en la OGTIC." Nunca es público |

- **`stamps.php`:** sin `WP_Query` propio. Si `lmd_get_sellos_vigentes()` está vacío, **no imprime nada**, ni el contenedor (CA-08). Cada sello lleva:
  - `<img width="100" height="100" alt="Sello NORTIC {norma}">` (`wp_get_attachment_image`), o como respaldo un `iframe` con `title`;
  - "Vigente hasta {lmd_time(vence)}" y "Verificado el {lmd_time(verificado)}";
  - `lmd_external_link( $verificacion_url, 'Verificar en OGTIC' )`.
- **Contenedor del pie:** lo dibuja el ADR de pie (Parte 2), con el botón móvil "Sellos NORTIC vigentes" y `<details>`/`<summary>` o `button[aria-expanded]`. Debe llamar a `lmd_get_sellos_vigentes()` **antes** de imprimir el contenedor, para que el bloque no exista con 0 sellos.
- `front-page.php`: se retira `get_template_part( 'template-parts/certifications/stamps' )`, así hay 0 sellos en la portada.

### 5.5 Retiro de relleno y cifras sin fuente (CA-02)
- Se eliminan `template-parts/home/section-stats.php` y `template-parts/banners/banner-carrusel.php`, si un grep confirma que no hay otras referencias. Los sustituyen `section-dato.php` y `section-actualidad.php` del ADR 003.
- De `inc/home.php` se eliminan `lmd_home_stats()`, `lmd_home_slides()`, `lmd_home_agenda_events()` y `lmd_home_helpdesk_data()`, que traen defaults inventados (`809-533-3141`, `wa.me/18295005631`). `lmd_home_transparency_pillars()` se sustituye en el ADR 003.
- `section-transparency.php` deja de existir. Su sucesora `section-rendicion.php` no tiene "CUMPLIMIENTO 100%" ni "A+".
- `README.md:84,184` se reescribe sin "A+".

### 5.6 Mantenimiento de sitio completo (`inc/maintenance.php`, nuevo)
- **Se eliminan** `inc/hooks/page-maintenance.php`, el `require` de `inc/hooks.php:3` e `inc/meta-boxes/page-maintenance-meta.php`. Los metas `_lmd_page_maintenance_*` quedan en la base de datos. Su borrado es opcional y de Nivel 3: `wp post meta delete-all` no se usa; si se decide, el ADR 004 añade un subcomando.
- `lmd_maintenance_maybe_render(): void` en `template_redirect` con prioridad 0:
  - actúa si `defined( 'LMD_MANTENIMIENTO' ) && LMD_MANTENIMIENTO`;
  - excluye a quien tiene `current_user_can( 'edit_theme_options' )`, a `wp-login`, al administrador, a la REST y a `wp-cron`;
  - envía `status_header( 503 )`, `nocache_headers()` y `Retry-After`: segundos hasta `LMD_MANTENIMIENTO_REGRESO` (ISO 8601), o 3600 si no está definida;
  - renderiza `template-parts/system/mantenimiento.php` (UX §4.6, sin menú) y hace `exit`.
- El canal urgente se lee de `lmd_get_option( 'institucional.telefono' )` y `institucional.correo`.

### 5.7 Observabilidad (`inc/logging.php` y `inc/site-health.php`, nuevos)
- `lmd_log( string $nivel, string $evento, array $contexto = array() ): void`:
  - `$nivel` admite `debug`, `info`, `notice`, `warning` y `error`;
  - escribe solo si `WP_DEBUG_LOG` está activo o `LMD_LOG_LEVEL` está definido y permite el nivel;
  - `$contexto` pasa por la **allowlist** `codigo`, `latencia_ms`, `endpoint` (`provincias` o `entidades`, nunca una URL), `http_status`, `longitud_q`, `con_provincia` y `breaker`, y el resto se descarta;
  - formato: `error_log( 'lmd ' . wp_json_encode( … ) )`.
- `lmd_log_upstream_failure( array $ctx ): void` está enganchada a `lmd_directory_upstream_failed`.
- `lmd_site_health_tests( array $tests ): array` en `site_status_tests`. Cada prueba devuelve `label`, `status` (`good`, `recommended` o `critical`), `badge` `{label: 'Portal LMD', color: 'blue'}`, `description` y `actions` en español. Son 6:
  1. `lmd_metm` (prueba **asíncrona**, `async`): `wp_remote_get` a provincias con timeout de 4 s. La ruta REST la registra el núcleo con `register_rest_route( 'lmd/v1', '/salud/metm', … )` y `permission_callback` `current_user_can( 'view_site_health_checks' )`.
  2. `lmd_secretos`: el ADR 004 la completa.
  3. `lmd_actualizador`: el ADR 004 la completa.
  4. `lmd_sellos`: sellos que vencen en ≤ 90 días.
  5. `lmd_indicadores`: indicadores por encima de su umbral.
  6. `lmd_duplicados`: plugins activos que duplican salidas. SEO: `wordpress-seo`, `seo-by-rank-math`, `all-in-one-seo-pack`, `wp-seopress`. Analítica: `google-site-kit`, `google-analytics-for-wordpress`. Accesibilidad: `wp-accessibility`, que en lmd.local está instalado `[Seguro]` y puede duplicar la barra de herramientas y el contraste.

### 5.8 Cliente del directorio (`assets/js/home-portal.js`, `template-parts/home/section-directory-sig.php` → `section-territorio.php`, `inc/assets.php`)
- **Localización única** `wp_localize_script( 'lmd-home-portal', 'lmdDirectorio', … )`:
  - `provinciasUrl`, `entidadesUrl`, `metmPortalUrl` (desde la opción) y `correo` (`institucional.correo`);
  - `i18n` con los textos de la UX §7.
  - **Sin `nonce`**. Se retiran `lmdDirectorySettings` y `lmdDirectoryConfig`.
- JS:
  - no envía `X-WP-Nonce`;
  - los `<option>` del `<select>` llevan `value` = código ONE;
  - el chip de copia guardada se muestra si `meta.frescura === 'desactualizado'`;
  - en 503 muestra `role="alert"` sin entidades, con Reintentar y el correo;
  - distingue 400 (mensaje del `errors[0].motivo`) de 503;
  - escucha `offline`/`online` (1 reintento automático);
  - el listbox contiene solo `role="option"`, y estado, Reintentar y Ver más van como hermanos;
  - la opción sin ficha lleva `aria-disabled="true"` y anuncia "Ficha no disponible en línea. Puede escribirnos a {correo}.";
  - el botón Limpiar mide 44 × 44, sin `tabindex="-1"`, con `aria-label` "Borrar el texto escrito".
- Sin JS: el campo de texto lleva la clase `lmd-js-only` y se ve `lmd_external_link( metm_portal_url, 'Abrir el directorio en METM' )` con la clase `lmd-no-js-only`. El mecanismo de clases lo define el ADR 003.
- Se mantiene el fix de HU-T7 (provincia limpia el municipio) y su prueba `test-directory-province-reset.js`.

## 6. Contratos
Se aplican **sin cambios** los esquemas del ADR-Hibrido §3.2 (error), §3.3 (provincias v1.1) y §3.4 (entidades v1.1, consulta y respuesta), con estas precisiones de implementación:

| Endpoint | Request | 200 | Errores |
|---|---|---|---|
| `GET /wp-json/lmd/v1/directorio/provincias` | sin parámetros | `{status, meta{frescura, actualizado_en, fuente, aviso}, provincias[{codigo_one, nombre, slug, id(deprecado)}], data_source(deprecado), timestamp(deprecado)}`. `Cache-Control` `public, max-age=300, stale-while-revalidate=600`, o `public, max-age=60` si es stale | 503 `lmd_directorio_no_disponible` (`Retry-After: 30`, `no-store`, `data.retry_after`, `data.alternativa_url`); 500 `lmd_error_interno` |
| `GET /wp-json/lmd/v1/directorio/entidades` | `q` ≤ 100, `provincia` `^[0-9]{2}$` (v1 admite también slug o Term ID), `page` 1-100, `per_page` ∈ {5,10,20,50} | `{status, meta, pagination{total_items, total_pages, current_page, per_page, has_more}, entidades[{id, nombre, tipo, tipo_label, municipio, provincia_codigo_one, provincia_nombre, provincia_id(deprecado), has_ficha, ficha_url, ficha}]}` | 400 `lmd_parametro_invalido` con `data.errors[{campo, motivo}]`; 503; 500 |
| `GET /wp-json/lmd/v1/salud/metm` (interno) | — | Formato de prueba asíncrona de Salud del sitio | 401/403 del núcleo si falta la capacidad |

Ejemplo de 400:
```json
{ "code": "lmd_parametro_invalido", "message": "Revise los datos de la consulta.", "data": { "status": 400, "type": "urn:lmd:api:error:parametro-invalido", "errors": [ { "campo": "per_page", "motivo": "Debe ser 5, 10, 20 o 50." } ] } }
```

**Datos:**
- No hay migración de esquema SQL.
- Metas nuevos: `lmd_ind_*` y `lmd_cert_*`.
- Transients: los del inventario cerrado del ADR-Hibrido §2.5, más `lmd_dir_cb`.
- **SQL imprescindible** (solo en la limpieza única por CLI, con `$wpdb->prepare` y `$wpdb->esc_like`): `DELETE FROM {$wpdb->options} WHERE option_name LIKE %s` para los prefijos `_transient_lmd_dir_q_`, `_transient_timeout_lmd_dir_q_`, `_transient_lmd_dir_st_` y `_transient_timeout_lmd_dir_st_`. La simulación usa `SELECT COUNT(*)` con los mismos predicados. Si `wp_using_ext_object_cache()`, el paso se omite.

## 7. Seguridad
- **REST:** solo GET públicos con `lmd_rest_permiso_lectura_publica`. Cada argumento con `validate_callback` y `sanitize_callback`. Sin nonce en lecturas públicas, para evitar el 403 con caché de página `[Probable]`. La ruta `/salud/metm` exige `view_site_health_checks`.
- **SSRF:** `reject_unsafe_urls` y base URL solo desde constante (ADR 004).
- **Open redirect / enlaces de terceros:** la ficha solo admite hosts de METM en `https`. Los sellos, solo hosts de la OGTIC y DIGEIG.
- **Escrituras privilegiadas:**
  - en los meta boxes de indicador y sello: nonce, `current_user_can( 'edit_post', $id )`, rechazo de autoguardado y `wp_unslash` antes de sanear;
  - en el CPT `lmd_indicador`: `capability_type page`;
  - en los metas: `auth_callback`.
- **Salidas:** `esc_html`, `esc_attr` y `esc_url`, más `lmd_external_link()` y `lmd_time()`. El JSON del indicador se codifica con `wp_json_encode`.
- **PII:** `lmd_log` nunca registra `q`, IP ni tokens (HU-19.1).

## 8. Rendimiento
- 0 llamadas a METM en el render del servidor de la portada: el directorio se hidrata en el cliente.
- Provincias: 0 escrituras en el camino caliente (CA-07). Búsqueda libre sin object cache: 0 filas nuevas.
- Breaker abierto: respuesta inmediata, sin esperar los 4 s de timeout.
- Indicadores y sellos: 1 transient de IDs más `get_post_meta` con la caché de metadatos que prima `update_meta_cache` en una sola consulta (`update_postmeta_cache`).
- Crecimiento esperado de `wp_options` por el directorio: ≤ 2 × 200 claves en la práctica `[Probable]`.

## 9. Plan de pruebas

| Capa | Comando | Qué verifica |
|---|---|---|
| Sintaxis | `"<LOCAL_PHP>" -l` en `inc/directory-api.php`, `inc/rest-errors.php`, `inc/post-types.php`, `inc/post-meta.php`, `inc/indicadores.php`, `inc/sellos.php`, `inc/maintenance.php`, `inc/logging.php`, `inc/site-health.php`, `inc/meta-boxes/certificaciones.php`, `inc/home.php`, `inc/hooks.php`, `template-parts/certifications/stamps.php`, `template-parts/system/mantenimiento.php` y `front-page.php` | 0 errores |
| Estático (node), existentes | `node liga-municipal-dominicana/tests/js/test-qa-directory-reactive.js`, `test-qa-directory-cache.js` y `test-directory-province-reset.js`, después de moverlos (ADR 004) | El combobox, la caché del cliente y el reinicio de provincia siguen en verde. Las aserciones que hoy esperan `X-WP-Nonce` o `lmdDirectoryConfig` se **actualizan** al nuevo contrato |
| Estático (node), nuevo | `node liga-municipal-dominicana/tests/js/test-integridad.js` | CA-01: 0 coincidencias de `lmd_directory_get_mock_fixtures\|lmd_directory_mock_upstream_provider\|lmd_directory_upstream_response\|lmd_directory_use_mock_fallback` fuera de `tests/`. CA-02: 0 coincidencias de `98\.4%\|CUMPLIMIENTO 100\|A\+\|\+1,420\|info@ogtic` en padre e hijo (sin `tests/` ni `assets/img/*.svg`, con justificación en el script). 0 `page-maintenance`. 0 `X-WP-Nonce` en `home-portal.js`. 0 `No hay certificaciones registradas`. 0 tuteos ("SELECCIONA", "Escribe", "Revisa") |
| Integración en lmd.local (runner del ADR 004, METM simulado con `pre_http_request`) | `wp eval-file liga-municipal-dominicana/tests/php/run.php --grep=directorio\|indicador\|sello` | Casos 1 a 11 del ADR-Hibrido §2.14: `normalize_entity`; ONE → Term ID; caído sin caché → 503 tipificado sin fixtures (CA-06); caído con stale → 200 `desactualizado`; breaker abierto → 0 llamadas HTTP (contador en el filtro); JSON inválido → 503; allowlist de ficha; búsqueda con `q` sin object cache → 0 filas nuevas (`SELECT COUNT(*)` en `wp_options` antes y después, CA-07); provincias sin `delete_transient` (contador en la acción `delete_transient_{clave}`, CA-07); indicador incompleto o futuro excluido; sello vencido o sin verificación excluido (CA-08) |
| Integración HTTP en lmd.local | `curl -i "http://localhost:10011/wp-json/lmd/v1/directorio/entidades?per_page=7"` | 400 `lmd_parametro_invalido` con `errors[0].campo = per_page`. Sin cabecera `X-LMD-Data-Source` |
| Integración HTML en lmd.local | Crear un sello vencido y otro vigente; `curl` a la portada y a una página | CA-08: 0 sellos en la portada; en el pie, solo el vigente con 2 `<time datetime>`. Sin sellos vigentes, 0 `stamp`/`lmd-sellos` en el HTML |
| Mantenimiento en lmd.local | `define( 'LMD_MANTENIMIENTO', true )` en el `wp-config.php` **local**; `curl -i` anónimo | 503 + `Retry-After`. Con sesión de administrador, la página normal |
| Salud del sitio | Herramientas → Salud del sitio en lmd.local | Aparecen las 6 pruebas en español |
| Log | `LMD_LOG_LEVEL` local y fallo simulado | Línea con `codigo`, `latencia_ms` y `endpoint`, y 0 `q`/IP/token |

Lo que se valida en lmd.local es comportamiento local y no implica nada sobre producción.

## 10. Migración y reversa
- **Upgrade automático** (`admin_init`, no destructivo): `lmd_upgrade_v2_flush_rewrite()` y el borrado **por nombre** de `lmd_dir_prov_v1` y `lmd_dir_prov_stale_v1` (2 claves, una sola vez).
- **Limpieza por prefijo:** `wp lmd limpiar-cache-directorio` hace la simulación y muestra el recuento; con `--ejecutar` borra. En producción es Nivel 3. Una segunda ejecución borra 0 claves.
- **Sellos existentes:** tras el despliegue quedan **ocultos** hasta que alguien cargue norma, fechas y verificación. Es el comportamiento deseado (RS-3).
- **Reversa:**
  - Volver al commit anterior. El CPT `certificacion` recupera su visibilidad pública.
  - Los transients `lmd_dir_lp_*` caducan solos.
  - Las metas nuevas no estorban al código anterior.
  - Los metas de mantenimiento por página se conservan, así que el módulo se puede restaurar.

## 11. Tareas de implementación

| # | Tarea | Rol | HU | Sprint |
|---|---|---|---|---|
| 1 | Eliminar mock y filtros; 503 tipificado en provincias y entidades | backend-dev | HU-11.1 | S4 |
| 2 | Retirar relleno y cifras: `section-stats.php`, `banner-carrusel.php`, funciones de `inc/home.php`, defaults del Customizer (coordinado con el ADR 001) y README | backend-dev | HU-11.1 | S4 |
| 3 | Pruebas `test-integridad.js` (CA-01, CA-02) | qa-engineer | HU-11.1 | S4 |
| 4 | CPT `certificacion` no público, metas, meta box saneado, `inc/sellos.php`, `stamps.php` reescrito, aviso de 90 días y retiro de la portada | backend-dev | HU-11.2 | S5 |
| 5 | Estilo del sello en el pie según UX §4.5 (con el ADR de pie de la Parte 2) | frontend-dev | HU-11.2 | S5 |
| 6 | CPT `lmd_indicador`, metas, meta box, instantánea en `post_content`, `inc/indicadores.php` | backend-dev | HU-11.3 | S5 |
| 7 | Cliente: sin nonce, `lmdDirectorio` único, ONE, estados de la UX §4.2, listbox limpio, Limpiar 44 × 44, textos en usted y modo sin JS | frontend-dev | HU-12.3 | S7 |
| 8 | Ficha con allowlist, `normalize_entity` v1.1 y `tipo_label` | backend-dev | HU-12.3 | S7 |
| 9 | Caché acotada, breaker, `meta.frescura`, limpieza de legados (upgrade + CLI) | backend-dev | HU-12.1 | S8 |
| 10 | `codigo_one`, catálogo ONE, `rest-errors.php`, `per_page` enumerado, sin `X-LMD-Data-Source` | backend-dev | HU-12.2 | S8 |
| 11 | Mantenimiento de sitio completo y retiro del de página | backend-dev | HU-11.4 | S8 |
| 12 | Plantilla `template-parts/system/mantenimiento.php` (UX §4.6) | frontend-dev | HU-11.4 | S8 |
| 13 | `lmd_log` y Salud del sitio (6 pruebas; las de secretos y actualizador, con el ADR 004) | backend-dev | HU-19.1, HU-19.2 | S8 |
| 14 | Casos PHP 1 a 11 en el runner y QA en lmd.local | qa-engineer | todas | S4 a S8 |

## 12. Riesgos y consecuencias
| Riesgo o consecuencia | Certeza | Mitigación |
|---|---|---|
| (+) 0 datos simulados, cifras y sellos auditables, crecimiento de `wp_options` acotado | `[Seguro]` | — |
| METM caído sin copia: el directorio queda en error (RS-4) | `[Seguro]` por diseño | Mensaje honesto, canal alterno y monitoreo de TIC (Spec, pregunta 3) |
| METM no envía `codigo_oficial` ni acepta los parámetros sin duplicar (R2, HU-03.1) | `[Probable]` | Catálogo ONE estático verificado y constante `LMD_METM_PARAMS_LEGADOS` |
| Hosts de ficha distintos de `municipalidadentusmanos.gob.do` | `[Probable]` | `LMD_METM_FICHA_HOSTS` sin cambiar código |
| Sellos ocultos hasta su verificación manual (RS-3, Q4) | `[Probable]` | Aviso de 90 días y Salud del sitio. Responsable por decidir |
| La instantánea JSON en `post_content` resulta poco legible en el comparador de revisiones | `[Probable]` | JSON con claves ordenadas y una por línea (`JSON_PRETTY_PRINT`) |
| Hacer `certificacion` no pública rompe enlaces externos a `/certificaciones/<slug>/` | `[Especulando]` | Se aceptan los 404: esos enlaces mostraban sellos sin control de vigencia |
| Carrera en el breaker (lectura y escritura no atómicas) | `[Probable]` | Impacto acotado: como mucho, una llamada extra a METM |
| `wp-accessibility` activo en lmd.local duplica herramientas | `[Seguro]` en local | Prueba `lmd_duplicados`. Decisión en el ADR de barra de herramientas |

## 13. Criterios de aceptación trazados
| CA | Diseño | Prueba |
|---|---|---|
| CA-01 | §5.1 (eliminación) | `test-integridad.js` |
| CA-02 | §5.5 | `test-integridad.js` |
| CA-06 | `lmd_directory_get_provincias`/`search_entidades` → `lmd_rest_error( 'lmd_directorio_no_disponible', 503 )` y `rest_post_dispatch` | Caso 3 en lmd.local y estado de error de la UX |
| CA-07 | §5.1 (sin `delete_transient`; `q` sin persistencia) | Casos 8 y 9 en lmd.local |
| CA-08 | §5.4 | Caso 11 y HTML en lmd.local |
| HU-11.3 (caso 10) | §5.3 | Runner en lmd.local y revisión visible en el administrador |
| HU-12.2 | §5.1, §5.2 | `curl` con `per_page=7` |
| HU-12.3 (caso 7) | §5.1, §5.8 | Runner y revisión manual con teclado |
| HU-19.1, HU-19.2 | §5.7 | Log y Salud del sitio en lmd.local |
