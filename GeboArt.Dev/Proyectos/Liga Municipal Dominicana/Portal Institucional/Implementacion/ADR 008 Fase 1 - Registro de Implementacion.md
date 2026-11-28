---
tags: [portal-institucional-lmd, implementacion]
fase: ADR 008 Fase 1
fecha: 2026-11-27
rol: backend-dev
rama: Development
base: 4cf6e85
version: 2.2.0-dev
estado: Implementado sin commit, pendiente de QA y revisión
---
# ADR 008 Fase 1 - Registro de Implementación

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - adr-008-fase-1-dato-gestionado]] · ADR: [[ADR - propuesta-actualizacion-automatica-de-datos]] (§3, §5, §6 y fila Fase 1 de §7) · Antecedente: [[Fix - fase-0-conector-directorio-adr-008]]

Capa de dato gestionado en modo solo manual: cero llamadas remotas, cero WP-Cron, sin manejador `admin-post` de actualización. DP-1 confirmada por el dueño (2026-11-26); DP-2 a DP-6 tal cual la spec. Validado solo en WordPress local (lmd.local), no en producción. Sin commit ni push.

## Archivos (tema padre `liga-municipal-dominicana/`)
| Archivo | Cambio |
|---|---|
| `inc/datos.php` (nuevo) | `lmd_datos_registro()` (6 ids, modo `manual`, tipo, campos, etiquetas de aval, descriptivas, valor por defecto de "mostrar sin verificar", sección), `lmd_dato()` (esquema Dato §5.3, 11 propiedades), `lmd_dato_campo()`, `lmd_dato_publicable()`; saneamiento de fecha (AAAA-MM-DD real, no futura) y URL (`https` sin credenciales); guardias de capacidad en `pre_update_option_*`; autoría e historial (10 entradas, solo `user_id`) vía `update_option_lmd_home_content`, `update_option_lmd_datos_*` y `customize_save_after`; `autoload = no` forzado en `added_option` |
| `inc/datos-admin.php` (nuevo) | Controles del Personalizador por dato (fuente, enlace, fecha con `edit_theme_options`; "mostrar sin verificar" con `manage_options`) y submenú Theme LMD → "Fuentes de datos" de solo lectura (9 columnas, resumen "N de 6", enlace a la sección, todo escapado) |
| `functions.php` | Carga de los dos archivos; `LMD_VERSION` 2.2.0-dev |
| `inc/home-content.php` | Meta `gestionado => <id>` en los campos gobernados |
| `inc/home.php` | `lmd_home_stats()` lee valor y etiqueta con `lmd_dato_campo()`; el filtro `lmd_home_stats_data` conserva `{cutoff, items}` |
| `template-parts/home/section-transparency.php` | Sello y recuadro de calificación vía `lmd_dato_campo( 'sello_cumplimiento', … )` |
| `template-parts/home/section-directory-sig.php` | `dir_text` y `map_count` vía `lmd_dato_campo()` |
| `template-parts/home/section-stats.php` | Solo comentario: ya lee a través de `lmd_home_stats()`; el marcado no cambia |
| `style.css`, `README.md` | Versión 2.2.0-dev; sección de uso "Fuentes de datos (ADR 008, Fase 1)" |
| `tests/php/cases/adr-008-fase1-dato-gestionado.php` (nuevo) | 27 casos |
| `tests/php/support/portada-fase0/*.php` (nuevo) | Copias de referencia de las 3 secciones previas a la fase, para CA-8.1 |

El tema hijo no sobrescribe ninguna de las tres secciones ni lee campos gobernados (verificado por prueba, CA-8.5).

## Criterios cubiertos
43 de 43 criterios (HU-08.1 a HU-08.10) cubiertos por casos del runner PHP. HU-08.11 es Won't y no se implementa.

## Pruebas
- Runner: 113 casos, 2384 aserciones, 0 fallos (base anterior 86 casos, 1671 aserciones).
- `php -l` sin errores en los 12 archivos PHP tocados o nuevos.
- Portada local por HTTP: 200, 0 avisos PHP; sin fuentes cargadas no aparecen "98.4", "DIGEIG", "100% COBERTURA" ni "CUMPLIMIENTO 100%"; "RED NACIONAL" y "Datos consolidados a …" se mantienen.
- BD local: las opciones `lmd_datos_manual_meta`, `lmd_datos_config` y `lmd_datos_estado` no existen tras la suite (las pruebas restauran el estado; `lmd_home_content` tampoco existía antes).

## Correcciones al retomar
- El caso del Personalizador de la fase registraba `lmd_customize_register_portal()` y apilaba filtros `customize_sanitize_*`, lo que rompía un caso posterior del caso 12. Se quitó esa llamada (el panel no es necesario).
- CA-10.3 comparaba `lmd_home_content` con el filtro `pre_option_*` aún activo; la comparación pasó a hacerse después de retirarlo.

## Correcciones tras el rechazo de QA (2026-11-27)
Informe: [[QA - adr-008-fase-1-dato-gestionado]].
- **B-1** `inc/datos-admin.php`: los settings de fuente, enlace, fecha y "mostrar sin verificar" declaran `'autoload' => false`; además `inc/datos.php` fuerza `autoload = no` en `updated_option`, no solo en `added_option`.
- **B-2** `inc/datos.php`: nueva guardia `lmd_datos_guardia_saneado()` en `sanitize_option_lmd_datos_manual_meta` y `sanitize_option_lmd_datos_config` (prioridad 20). Sin la capacidad, `add_option` y `update_option` conservan lo guardado (o un arreglo vacío si la opción no existía).
- **Hallazgo al corregir B-2**: con `'default' => array()` en `register_setting`, `update_option()` sobre una opción guardada vacía se desviaba a `add_option()` (sin ganchos `update_option_*` y con la caché de la petición desfasada). Se quitó ese `default`; el código siempre pasa `array()` como valor por defecto a `get_option()`.
- **B-4** `lmd_datos_meta_leer()` descarta al leer una fecha de corte posterior a hoy.
- **B-3** `assets/css/home-portal.css`: solo hasta 480 px, una cifra por fila (`grid-template-columns: minmax(0, 1fr)`), `min-width: 0` en la tarjeta y etiqueta con ajuste de línea. El HTML no cambia, así que CA-8.1 sigue igual; 768 y 1280 px no se ven afectados.
- Casos nuevos en `adr-008-fase1-dato-gestionado.php`: B-2 (`add_option` sin capacidad), B-4 (fecha futura y fecha de hoy) y B-3 (regla CSS limitada a 480 px). No se modificó el caso de QA `qa-adr-008-fase1-autoload-personalizador.php`.
- **Validación incompleta**: la última corrida antes de quitar `default` dio 117 casos, 2403 aserciones y 1 fallo (el caso B-2, que reveló el hallazgo anterior; el caso de QA de autoload ya pasaba). Después el sitio Local se detuvo (sin mysqld ni nginx, "Error establishing a database connection") y no se levantaron servicios. Falta repetir la suite completa y comprobar la BD; el estado previo era que no existían las opciones `lmd_datos_*` ni `lmd_home_content`. `php -l` sin errores en los archivos tocados. No se verificó B-3 en navegador.

## Desviaciones y riesgos
- El proyecto no tiene `Inicio.md`; el índice es [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] y la entrada se añadió ahí.
- Las guardias de capacidad sobre las opciones solo actúan con usuario identificado; escrituras desde CLI o código sin usuario (id 0) no se bloquean, como el resto de opciones del tema.
- CA-8.1 compara contra copias de referencia de las plantillas en `tests/php/support/portada-fase0/`, no contra el historial de git.
- CA-9.1 detecta peticiones que pasan por la API HTTP de WordPress; además se revisa el código de la capa en busca de funciones de red o programación.
- Al desplegar sin fuentes cargadas, la portada pierde la cifra 3, el sello y el recuadro DIGEIG y las dos etiquetas de aval (efecto buscado por DP-1): comunicarlo a la CEO y a la OAI antes de publicar.
- Siguiente paso del flujo: qa-engineer y code-reviewer.
