---
tags: [portal-institucional-lmd, fix]
fecha: 2026-11-25
rol: backend-dev
commits: [7a9ca34, 5a0b4b8]
---
# Fix - Fase 0 del ADR 008: conector del directorio (METM) y vigencia de sellos

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Inicio]] · Base: [[ADR - propuesta-actualizacion-automatica-de-datos]] (la CEO aprobó solo la Fase 0) · [[ADR 002 - integridad-de-datos-sellos-y-directorio]] · [[Decision - Token METM y Actualizador 2026-11-22]]

Rama `Development` (base c37cf67). Sin Fase 1, Fase 2 ni WP-Cron. Sin cambio visual en ninguna página.

## 1. Defectos, causa y solución
| # | Defecto | Solución |
|---|---|---|
| 1 | Sin red ni caché, `lmd_directory_get_provincias()` devolvía las provincias de prueba como `data_source: origin`; `lmd_directory_use_mock_fallback` hacía lo mismo con entidades | Ambas devuelven `WP_Error` `lmd_directory_unavailable` (503). REST responde 503 y el JS ya cae al catálogo estático. Fixtures y proveedor simulado movidos a `tests/php/support/directory-fixtures.php` (no se cargan en el tema). Con caché antigua se sirve el último valor bueno con `data_source: stale-cache`, `notice` y `stale_age` (segundos) |
| 2 | Token también desde `get_option('lmd_directory_api_key')` y `LMD_DIRECTORY_API_KEY`, enviado en `Authorization` y `X-API-Key` | `lmd_get_secret()` (nuevo) lee solo constantes; `lmd_directory_get_token()` usa solo `METM_API_DIRECTORIO_TOKEN` (8 a 512 caracteres imprimibles). Una sola cabecera `Authorization: Bearer`. Sin token no se hace la petición. Un token en la BD se ignora y el escritorio avisa (sin leerlo en texto ni imprimirlo) |
| 3 | `lmd_directory_validate_gov_url()` y el origen aceptaban cualquier `.gob.do` y `http` | `lmd_directory_allowed_hosts()`: lista cerrada de hosts exactos (por defecto `municipalidadentusmanos.gob.do`; constante `LMD_DIRECTORY_ALLOWED_HOSTS` o filtro; descarta comodines, IP y localhost). `lmd_directory_check_url()`: https obligatorio, sin credenciales, sin puerto distinto de 443, sin IP ni localhost. Petición con `wp_safe_remote_get`, `reject_unsafe_urls`, `redirection => 0` (una 3xx es error). Endpoint limitado a `provincias`/`entidades` |
| 4 | Sin límites de tiempo ni tamaño ni validación | `timeout` 6 s, `limit_response_size` 1 MB (y rechazo si el cuerpo o `Content-Length` llegan a 1 MB), `Content-Type` JSON obligatorio, `json_decode` con profundidad 12 y excepción, validación de esquema (lista, nombre en texto, identificadores escalares, paginación numérica, máximo 100/200 registros). La respuesta anómala se descarta y no toca la caché |
| 5 | `delete_transient` en cada petición; sin cortocircuito, sin aviso | Quitado. Caché fresca 24 h/1 h y stale 30 d/7 d (ya existía). Cortocircuito: 3 fallos seguidos pausan 5 min (opción `lmd_directory_health`, sin autoload, sin secretos). Registro: una línea genérica por minuto (`codigo`, `http`, `fallos`); jamás URL, token ni cuerpo. Avisos a `manage_options` en Escritorio, Temas y Certificaciones: token ausente, token en la BD, origen caído |
| 6 | Sellos sin vigencia, CPT público y en REST | Meta `lmd_cert_fecha_vencimiento` (Y-m-d, vigente hasta ese día inclusive) editable en el meta-box. Pie y shortcode omiten los vencidos; sin fecha se sigue mostrando (decisión conservadora para no ocultar sellos actuales) y se avisa. CPT: `public`, `publicly_queryable`, `show_in_rest` y `rewrite` en false |

Nota: no existe una "caché de sellos"; `stamps.php` consulta en cada render, así que la vigencia se evalúa siempre.

## 2. Decisiones donde el ADR chocaba con el código o una decisión posterior
- ADR propone `lmd_get_secret()`; no existía en esta rama. Se creó solo con constantes (la decisión del 2026-11-22 excluye variables de entorno y BD).
- La decisión nombra `METM_API_DIRECTORIO_TOKEN`; se retiró el alias `LMD_DIRECTORY_API_KEY` (segunda fuente no decidida).
- `lmd_directory_validate_gov_url()` valida enlaces de fichas, no el origen: se restringió igual a https + host exacto de la lista (filtro `lmd_directory_ficha_hosts` para ampliar). Si METM publicara fichas en otro host, no se enlazarán hasta añadirlo.
- Sin token no se consulta (el token puede ser obligatorio en METM). Si METM tuviera endpoints públicos, habría que relajarlo.
- El filtro `lmd_directory_upstream_response` se mantiene para pruebas, pero su resultado también pasa por la validación de esquema.
- CPT sin REST: el editor de certificaciones pasa a editor clásico (admin, sin efecto público).

## 3. Pruebas
- `tests/php/run.php` (php.ini de Local, PHP 8.4.28): de 56 casos/1390 aserciones a **70 casos/1531 aserciones/0 fallos**. El caso nuevo `adr-008-fase0-directorio.php` (14 casos, 141 aserciones) contra el código anterior falla en 35 o más aserciones (hosts, X-API-Key, token duplicado, redirección, tamaño, content-type, esquema, 503).
- Cubre: host no permitido, http, credenciales, IP/localhost/IPv6, puerto, subdominio y sufijo engañoso, redirección, 5xx, tamaño (cuerpo y `Content-Length`), content-type, JSON inválido, 6 esquemas inválidos, paginación, token solo de la constante (el de BD nunca viaja), cabecera única, sin token (proceso hijo, 0 peticiones), lista blanca por constante (proceso hijo), stale-if-error, estado vacío con el filtro de mock activo, cortocircuito y reinicio, registro sin secretos, avisos y permisos, fichas, CPT, vigencia, render del pie/shortcode con sellos sembrados (borrados al final; conteo igual).
- Toda la red con `pre_http_request`; transients en memoria (`wp_using_ext_object_cache`); la opción de salud se respalda y restaura.
- `php -l` en todos los PHP tocados; suites node: 92, 353, 27 y 23 comprobaciones en verde (más la de provincias).
- Local: portada y búsqueda 200 sin avisos PHP. No se llamó a METM (no se consultó la REST del directorio para no disparar red real).
- `tests/test-live-metm-qa.php` (script con red real, no ejecutado): actualizado (sin `X-API-Key`, carga las fixtures de pruebas, T3.2 espera 503). Sin verificar.

## 4. Riesgos
- Sin `METM_API_DIRECTORIO_TOKEN` el directorio queda en 503 y el visor usa la lista estática de provincias. En Local la constante existe.
- La lista blanca por defecto es un solo host; si METM usa otro dominio hay que definir `LMD_DIRECTORY_ALLOWED_HOSTS`.
- El cortocircuito de 5 min escribe una opción en cada fallo (acotado por la pausa).
- Los sellos sin fecha siguen visibles hasta que se registre su vencimiento: la CEO/OAI debe completarlas.
- Tras desplegar, guardar Ajustes > Enlaces permanentes para limpiar las reglas del CPT de sellos (las URLs `/certificaciones/<slug>/` dan 404).
- `.vscode/settings.json` apareció modificado durante la sesión (no por este trabajo); no se incluyó en ningún commit.

## 5. Pendientes para la Fase 1 y 2 (no implementados)
- Fase 1: capa de dato gestionado (`lmd_dato()`, fuente, fecha de corte, autoría), regla "verificado", página Fuentes de datos, `lmd_home_stats()` sin cifras inventadas.
- Sellos (ADR 002 §5.4 completo): campos obligatorios de norma, emisión, verificación y verificador, imagen, caché `lmd_sellos_v1`, Salud del sitio, sello solo en el pie.
- Directorio (ADR 002): caché de entidades con tope (hoy un transient por combinación de búsqueda), normalización de errores REST `lmd/v1`, `lmd_log()` con lista de contexto, metadatos de frescura en la respuesta, parámetros duplicados `q`/`provincia`.
- Actualizador del tema (`inc/theme-github-updater.php`): en esta línea aún lee el token de la BD (`LMD_github_token`); la decisión pide constante y verificación SHA-256. Fuera del alcance de la Fase 0.
- Fase 2: conteos de municipios/distritos desde METM (P2), WP-Cron/cron del sistema, botón "Actualizar ahora", pruebas de rango y variación.
- Sin respuesta de la CEO aún: P1 a P8 de la propuesta.
