---
tags: [GeboArtDev, implementacion]
estado: COMPLETA (despliegue manual pendiente)
version_tema: 1.2.1
version_plugin: 1.0.0
fecha: 2026-12-09
---
# Implementación: plugin `geboartdev-core` 1.0.0 y tema `geboartdev` 1.2.1

Proyecto: [[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]] · ADR [[ADR 005 - plugin geboartdev-core]] (revisión 2, D1-D3) · base [[Implementacion - tema 1_2_0 WordPress 7_2]] · review [[Review - tema WordPress FDE]] (sección "Review 1.2.0", m1-m4).

Nada se tocó en producción (sin REST de escritura, sin `--confirm`), no se leyó `.env` ni `wp-config.php`, y no hay commit ni push. Zips: `tools/theme/dist/geboartdev.zip` (1.2.1, 1.474 KB) y `tools/theme/dist/geboartdev-core.zip` (1.0.0, 7 KB, raíz `geboartdev-core/`).

## Estado por tarea del ADR

| # | Tarea | Estado | Cambios |
|---|---|---|---|
| 1 | Plugin: cabecera, proyectos, flush | Hecha | `wp-content/plugins/geboartdev-core/` con `geboartdev-core.php` (Requires at least 7.2, Requires PHP 8.2.35, `Update URI: false`, GPL-2.0-or-later), `includes/proyectos.php` (CPT, taxonomía, meta `gad_url` con esquema `maxLength 200`, 404 individual con `nocache_headers`), activación y desactivación con `flush_rewrite_rules( false )`, `readme.txt`. Espacio de nombres `GeboArtDev\Core`, sin `uninstall.php`. |
| 2 | Plugin: ajustes | Hecha | `includes/ajustes.php`: valores por defecto, saneado por campo idempotente (errores deduplicados por código), `register_setting` con el esquema REST del contrato 5.1, pantalla `gad-ajustes` con `manage_options` y `settings_fields`. Misma clave, grupo, slug y campos: sin migración. |
| 3 | Tema 1.2.1 | Hecha | Se borra `inc/cpt-proyecto.php` y el 404 de `query-filters.php`; `inc/settings.php` queda con `gad_ajustes_defaults`, `gad_ajustes` y `gad_ajuste`; guarda `taxonomy_exists` en `gad_tipo_solicitado()`; aviso de wp-admin en `inc/plugin-core.php`; versión 1.2.1 en `style.css`, `readme.txt`, `GAD_VERSION`, `package.json` y README. |
| 4 | Scripts de ops | Hecha | `lib.mjs`: `Api.options`, `Api.getTodo` (pagina con `X-WP-TotalPages`), `verificaProyectosRest` (solo GET y OPTIONS) y `hayPluginCore`. `seed-projects` verifica la REST también en dry-run; `backup` y `drift-check` avisan `proyectos: omitido (geboartdev-core inactivo)` y siguen (D3); `drift-check` pagina y avisa `posible truncado en <ruta>` (m3). |
| 5 | Zips, lint y Playground | Hecha | `build-zip.mjs` genera los dos zips; `lint-php.mjs` incluye el plugin (43 archivos); `playground.mjs` monta y activa el plugin antes del tema y de `seed.php` (A y E1) y `GAD_PLUGIN=0` es el arranque C. |
| 6 | m4 | Hecha | El editor de 7.2 ofrecía duotono libre (`color.customDuotone: true`); `theme.json` pasa a `customDuotone: false` y `wp72.spec` lo comprueba. |
| 7 | Pruebas unitarias y estáticas | Hecha | Ver abajo. |
| 8 | Integración E1, A y C | Hecha | Ver abajo. |
| 9 | README y test:all | Hecha | README con 1.2.1, plugin, ajustes en el plugin y orden de despliegue. |

Menores de la review: m1 `qa-1-2-0.spec` usa `header .gad-logo img`; m2 el arnés de migas gana el caso `singular` con `wp_get_canonical_url` simulado; m3 paginación de drift-check; m4 duotono.

## Pruebas

- Unitarias y QA estático: **369 en verde** (antes 337). Nuevas: `plugin-core` (11: cabecera, sin símbolos globales `gad_`/`GAD_`, sin `uninstall.php`, flush solo al activar y desactivar, contrato 5.1, pantalla, tema sin registros, aviso, raíz del zip, versiones), `plugin-ajustes` (8 con arnés PHP: válido, inválido que conserva, no escalares, doble pasada idempotente, redes, recortes, igualdad de valores por defecto plugin y tema, lectura del tema), `ops-paginacion` (getTodo con 1 y 3 páginas y sin cabecera, `verificaProyectosRest`), `ops-flujos` ampliada (dry-run solo GET y OPTIONS, 404 en `types` da salida 1 con `geboartdev-core`, backup y drift sin plugin) y m2 en `migas.test`. `forbidden-strings`, `no-hardcoded`, `php-escape` y `qa-estatico` incluyen el plugin.
- Integración en Playground 7.2 con `npm run test:all`: **251 en verde** (24,6 min), incluida la ruta de vuelta atrás E1 (10,0 min, ahora con el plugin activo). Escenarios nuevos, cada uno en su propio Playground:
  - `plugin-core-e1.spec` (E1, Hello + plugin, puerto 9402): REST de proyectos y OPTIONS con `gad_url`; `gad_url` http queda vacío, https se conserva y más de 200 caracteres se rechazan; URL individual 404 (`?post_type=gad_proyecto&p=`, `?gad_proyecto=` y slug); dry-run de seed con 0 escrituras; Ajustes > GeboArt.Dev guarda valores válidos y `/wp/v2/settings` los devuelve; un valor inválido conserva el anterior y muestra su error una sola vez; POST a `options.php` sin nonce o con nonce falso da 403 y no guarda; REST de ajustes con clave desconocida o modo inválido da 400 y sin sesión 401; un editor no ve el menú, no abre la URL (403) y la REST de ajustes le da 403.
  - `plugin-core-front.spec` (A propio, puerto 9404): tras cambiar los ajustes, el front muestra el precio, el teléfono, el enlace `wa.me` de cotizar y la agenda nuevos, y la purga por `update_option_gad_ajustes` se dispara (contador en `playground/mu-rest-local.php`).
  - `plugin-core-sin-plugin.spec` (C, `GAD_PLUGIN=0`, puerto 9403): 8 URL del front sin `Fatal error`, `Warning` ni `Notice`; wp-admin con 200 y el aviso; sin menú Ajustes > GeboArt.Dev; bindings con los valores por defecto; REST de proyectos 404; `seed-projects` (dry-run y `--confirm`) sale con 1 y solo hace GET y OPTIONS.
- Arranque B (Yoast 29.0): `migas.spec` **29 en verde** con `GAD_YOAST=1`.
- Presupuestos: JS 2,9 KB gzip (tope 7); CSS dentro del tope de 26 KB gzip y portada ≤ 24 KB (prueba `presupuestos` en verde); `breadcrumbs.css` ≤ 512 B. Altura de portada ≤ 7.500 px (`altura.spec` en verde en 3 modos y 2 anchos de escritorio).

## Desviaciones y hallazgos

1. **`settings_errors()` no se llama en la pantalla.** El núcleo (`options-head.php`) ya imprime los avisos de las páginas bajo Ajustes; llamar `settings_errors( 'gad_ajustes' )` como indicaba el ADR los duplicaba (lo detectó la prueba E1). La 1.2.0 tenía el mismo defecto latente. Una prueba prohíbe la llamada.
2. **Error de `gad_url` de más de 200 caracteres:** WordPress responde `400 rest_too_long` y no `rest_invalid_param`. El estado y el rechazo son los esperados.
3. **Primer guardado de `gad_ajustes` (corregido a petición del coordinador):** con la fila inexistente WordPress dispara `add_option`, no `update_option_gad_ajustes`, así que no se purgaba. `cache.php` engancha ahora también `add_option_gad_ajustes`; la purga sigue siendo una por petición. Regresión: `plugin-core-front.spec` exige +1 exacto en el primer guardado y +1 exacto en el segundo, y `revision.test` comprueba los dos ganchos.
4. **Aviso del tema** en `inc/plugin-core.php` (archivo nuevo, cargado desde `functions.php`) y no dentro de `settings.php`, para que este quede solo con lectura.
5. `playground/mu-rest-local.php` gana una ruta local de solo pruebas (`/gad-test/purgas`), protegida por el mismo guardia de host 127.0.0.1 o localhost.
6. Los Playground auxiliares de E1, A y C se levantan desde los propios specs (puertos 9402, 9404 y 9403) con `tests/integration/aux-playground.mjs`; no hay procesos que dejar corriendo.

## Pendiente (manual del dueño)

Orden de despliegue del ADR 005 §9: comprobar PHP ≥ 8.2.35, subir y activar `geboartdev-core.zip`, revisar Ajustes > GeboArt.Dev, `seed-projects` (dry-run y luego `--confirm`), subir `geboartdev.zip` 1.2.1 reemplazando sin activar, y opcionalmente `backup` y `drift-check`. QA y code-reviewer siguen pendientes para esta implementación.

[[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]]

## Parche de purga en el primer guardado (2026-12-10, retomado tras la pausa)
- **RCA:** con la fila `gad_ajustes` inexistente WordPress ejecuta `add_option`, que dispara `add_option_gad_ajustes` y no `update_option_gad_ajustes`; `cache.php` solo escuchaba el segundo, así que el primer guardado no purgaba (igual que en 1.2.0; sin efecto en producción con el tema inactivo).
- **Arreglo:** `inc/cache.php` engancha ambos ganchos; la purga sigue siendo una por petición (`static $hecho`), así que un guardado no purga dos veces.
- **Regresión:** `plugin-core-front.spec` exige +1 exacto en `/gad-test/purgas` en el primer guardado y +1 exacto en el segundo; `revision.test` comprueba los dos ganchos. Revirtiendo temporalmente el parche la prueba falla (esperado 2, recibido 1); con el parche pasa.
- **Resultado:** 370 unitarias y 251 de integración en verde con `npm run test:all`, `migas.spec` con Yoast en verde, zips regenerados (`geboartdev.zip` 1.2.1 y `geboartdev-core.zip` 1.0.0).
- Producción sin cambios: tema 1.2.0 inactivo, Hello activo, proyectos no creados y plugin no subido. Pendiente del dueño: subir y activar el plugin, rellenar ajustes, seed dry-run y `--confirm`, subir el tema 1.2.1 sin activar. Después, QA 1.2.1 y code-reviewer. Sin commit.

## Despliegue en producción (2026-12-11, ejecutado por el dueño, verificado por REST)
- Plugin geboartdev-core 1.0.0 activo. Ajustes guardados (faltan correos de contacto y URL de agenda).
- Tema geboartdev 1.2.1 subido e inactivo; Hello Elementor activo; front 200.
- 9 proyectos en borrador: ids 8166–8174 (gad_url en 6; CheckIn, Smart Logic Solutions y Kelor sin URL).
- Borradores de vista previa 8144–8151 actualizados el 2026-12-10 (respaldo en D:\GeboArt.Dev\backups\geboartdev\2026-12-09\borradores).
- Incidencia: primer intento de subir el tema falló por elegir geboartdev-core.zip en "Subir tema"; seed dry-run ejecutado antes de activar el plugin (aviso correcto). Ambos resueltos.
- Siguiente: revisión G1b en el servidor; G2 (activación con respaldo completo del hosting). Sin commit.
