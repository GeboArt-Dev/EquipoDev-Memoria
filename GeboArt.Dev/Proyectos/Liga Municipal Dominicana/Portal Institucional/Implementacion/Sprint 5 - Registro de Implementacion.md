---
tags: [portal-institucional-lmd, implementacion]
sprint: S5
fecha: 2026-11-23
---
# Sprint 5 - Registro de Implementación

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[ADR 002 - integridad-de-datos-sellos-y-directorio]], [[ADR 003 - activos-base-y-portada-d4]], [[ADR 004 - seguridad-pruebas-y-artefacto-de-release]], [[ADR 005 - cabecera-pie-migas-y-herramientas]] · Formato: [[Sprint 4 - Registro de Implementacion]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

Registro reconstruido el 2026-11-23 a partir de `git log` y de los informes de QA y revisión (no existía en su momento; lo pidió la revisión de código, Importante 4). Todo lo validado es WordPress local (lmd.local), **no** producción. Rama `Development`, sin push.

## Historias y commits (locales)
| Hash | Historia | Contenido |
|---|---|---|
| 4dfacef, 28d04d2, 177d9af, 7b8a8dc | HU-11.1 (S4b) | Directorio sin datos simulados, 503 honesto con mensaje neutral, respuesta 200 con forma de error de METM y lista no secuencial = fallo sin caché |
| 16cd326 | HU-13.1 | Tokens, base, Poppins autoalojada y sprite `lmd_icon()` |
| d0b3ea0 | HU-16.1 | Secretos solo en constantes o entorno y una cabecera hacia METM |
| 6fef365 | HU-11.2 | Sellos con vigencia y verificación solo en el pie |
| c9ee407 | HU-11.3 | CPT `lmd_indicador` con fuente, fecha de corte y traza |
| 6d9fd76, e9f7dd4 | HU-15.2 | Migas con `BreadcrumbList`; JSON-LD con banderas `JSON_HEX_*` |
| 82ac2bd | HU-13.3 | `ssd-lib`, `official-header` y `d3` fijados con SRI |
| 872b044 | HU-13.2 | Retiro de Tailwind y piezas de portada con clases `lmd-` |
| 8b96dcb, 3070361 | CA-09 | Actualizador sin leer ni imprimir el token; la prueba vigila todo el tema |
| 8dae770, fe823e9, adb6308 | Higiene | Retiro de `test-live-metm-qa.php`, guardia `PHP_SAPI` en los casos, retiro de `banner-default` |
| b1b386f, f54218e | QA | Casos de QA del Sprint 5; README sin la palabra `GITHUB_TOKEN` (CA-09 literal en 0) |
| 8664985, 0facc91, a77a9f1, d5cea6c, f97cb1c, eb42fd7, 509f85c | Cierre S5 (review) | Token que no sigue a otro host ni rutas con `..`/`%2e`; petición a METM sin redirecciones; sellos con capacidades de página; iframe del sello en sandbox mínimo y meta box con `is_scalar`; `d3-org-chart` fijado a la ruta exacta; traza e invalidación de caché de indicadores; una prueba por corrección |

## Decisiones
- Un solo dominio de terceros en la página: `cdn.jsdelivr.net` (ssd-lib, official-header, d3), todo con SRI sha384 y versión inmutable (`lmd_pinned_assets()`).
- Remix Icon se autoaloja (2.5.0, Apache-2.0) en el Sprint 6 (84f9404); en S5 seguía en jsDelivr.
- Los secretos solo por constante o entorno (`lmd_get_secret`); nunca en la BD ni impresos.

## Desviaciones
- La portada con Tailwind (82ac2bd) se retiró aquí (872b044) y la CEO pidió luego restaurar su aspecto: ver [[Decision - Restaurar diseno original portada 2026-11-23]] (enmienda al ADR 003) y [[Fix - restaurar-diseno-original-portada]].
- Preferencias de lectura (HU-15.3, S6): ver el registro del Sprint 6 (clave de `localStorage`).

## Pruebas
QA aprobó S4, S4b, S5 y el fix de CA-09 ([[QA - Sprint 4 ADR 001]]); la revisión del Sprint 5 condicionó el cierre a los 7 commits finales de la tabla ([[Review - Sprint 4 ADR 001]]). Cifras actuales de la suite completa: ver [[Sprint 6 - Registro de Implementacion]].

## Pendiente
- Condiciones de Nivel 3 de la revisión: token de METM, `LMD_METM_AUTH_SCHEME`, rotar y borrar `LMD_github_token` y `lmd_directory_api_key`.
- Excluir `tests/` del artefacto de release (ADR 004).
- Sin validar: navegador real salvo Chrome headless, lectores de pantalla, METM real, producción.
