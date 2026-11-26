---
tags: [portal-institucional-lmd, revision]
fecha: 2026-11-23
alcance: f54218e..7688f37 (29 commits) - cierre S5, HU-16.2, Sprint 6, fix diseño original y correcciones QA
veredicto: APROBADO CON OBSERVACIONES (0 Bloqueantes)
---
# Revision - portada-y-sprints-5-6
Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · QA: [[QA - restaurar-diseno-original-portada-y-sprints-5-6]], [[QA - reverificacion-correcciones-portada-s6]] · Fixes: [[Fix - restaurar-diseno-original-portada]], [[Fix - correcciones-qa-portada-s6]]

Revisor: code-reviewer (solo lectura). Rama Development, HEAD 7688f37. Nota persistida por el orquestador a partir del informe del revisor (el revisor no tiene herramienta de escritura).

## Veredicto: APROBADO CON OBSERVACIONES (0 Bloqueantes)
El revisor no pudo ejecutar el runner PHP ni las suites node (permiso denegado en su sesión); solo `php -l` sobre 95 PHP, 0 errores. Condición del revisor: confirmar los resultados de QA (164 casos / 1907 aserciones / 0 fallos; 16 suites node con salida 0). QA los obtuvo en el mismo HEAD 7688f37 (ver [[QA - reverificacion-correcciones-portada-s6]]); una re-ejecución independiente sigue siendo recomendable antes de Production.

## Seguridad: sin hallazgos bloqueantes
- Actualizador (HU-16.2): apagado por defecto; token solo vía `lmd_get_secret`, nunca impreso; auth solo https + api.github.com + prefijo del repo; Authorization retirada en redirecciones a otro host; SHA-256 con `hash_equals` antes de instalar y fallo cerrado; solo SemVer estable; mayores no se instalan solos; pantalla con `manage_options` + nonce.
- `official-header-guard.js`: acotado al host `official-header`; el script oficial y su SRI quedan intactos.
- Consentimiento/GA4: interruptor doble; gtag.js se inyecta tras aceptar; señales publicitarias denegadas; revocar borra `_ga*`.
- SVG nuevos: sin scripts, manejadores `on*`, `<image>`, `data:` ni URL externas.
- Escape correcto en plantillas nuevas, `seo.php` y meta box de noticia (nonce + `edit_post` + saneado). Sin SQL directo ni secretos.
- Correcciones del cierre de S5 verificadas en el código.

## Importantes (no bloquean Development; cerrar antes de HU-17.3 o de Production)
1. `assets/js/medicion.js:416`: `dataLayer.push(['event','page_view',{...}])` empuja un Array; gtag.js solo procesa objetos `arguments`, así que el `page_view` nunca llega a GA4. Sin riesgo de privacidad, pero incumple ADR 007 §2.5 paso 7. Solución: exponer `window.gtag` en `consent.js:178` y usarlo en medicion.js; añadir prueba que falle si se empuja un Array.
2. `inc/navwalker/class-wp-bootstrap-navwalker.php:219-222` + `assets/css/header-a2.css:199-209`: un padre de nivel 0 con URL e hijos se imprime como `<a>` sin conmutador; bajo 1024 px su submenú es inalcanzable por toque y teclado (WCAG 2.1.1). Hoy no se reproduce con la BD local. Solución: enlace + `<button class="lmd-submenu-toggle" aria-expanded aria-controls>` o submenú abierto en móvil; ajustar la prueba de `z-correcciones-qa-portada.php`.
3. Desviación D-2 del Fix de restauración: `tokens.css:23,25,28,32` reintroduce `#002d5d`, `#bb001e`, `#0284c7`, `#059669`, retirados por ADR 003 §5.1 y CA-10. Falta nota en `Decisiones/` y enmienda del ADR 003 (colores permitidos solo como `--lmd-orig-*` en `tokens.css`).
4. Trazabilidad (DoD): no hay registro de implementación de S5 ni S6 en `Implementacion/`.

## Menores
1. `official-header-guard.js:22-44`: `sanitize()` no cubre el propio nodo añadido ni `append`/`insertBefore`/`innerHTML`; documentar que un cambio de versión del script exige repetir `medir-portada-cdp.js red`.
2. `inc/theme-github-updater.php:247`: sin token la instalación falla por hash (falla cerrado); documentar que el token es obligatorio o fijar `Accept: octet-stream` sin token.
3. `theme-github-updater.php:599`: `strip_auth_on_redirect` es global; limitarlo a peticiones del actualizador.
4. `theme-github-updater.php`: funciones `LMD_theme_*`, slug `metm-…` y clases `metm-admin-*` heredadas de METM (WPCS pide `lmd_`).
5. ADR 005 §2.3: `localStorage['lmd.pref.v1']` vs dos claves (`lmd-text-size`, `lmd-contrast`); desviación sin registrar.
6. `README.md:133` y `:229` desactualizados (DM Sans/Tailwind; Remix Icon desde jsDelivr, ahora local).
7. `inc/home.php:117-121`: con `delete_post_meta_by_key('lmd_lugar')` el `$object_id` llega vacío y el transient no se invalida.
8. `consent.js:201`: `decodeURIComponent` sin try/catch; cookie malformada impide mostrar el banner.
9. `inc/template-tags.php:283`: entidades HTML en el asunto del `mailto`; usar `html_entity_decode`.
10. `child/header.php:131,164`: con el respaldo `wp_page_menu`, `aria-controls` apunta a un id inexistente.

## Sugerencias
- `header.js:106`: proteger `addEventListener` de `MediaQueryList` (Safari < 14).
- Optimizar `dominican-flag.svg` (203 681 bytes) si CA-18 (S8) lo exige.
- `child/header.php:70-122`: `<div>` dentro de `<ul>` (previo); se resuelve con HU-20.3/EP-35.
- `main.js:74-101`: sondeo de 40 intentos del shadow DOM; revisar junto con el guard.

## Desviaciones documentadas (13 + N-1/N-2/N-3)
Justificadas y registradas, salvo la parte de D-2 (Importante 3). N-1 aceptable. N-2 (3 SVG sin licencia declarada): técnicamente seguros, decisión de la CEO pendiente y no bloqueante. N-3 (Bootstrap JS hasta EP-35): transitoria; el `LMD_Menu_Walker` del ADR 005 tampoco se hizo (Importante 2). No registrada: clave de `localStorage` (Menor 5). Pendientes de la CEO: P-UX7 y criterio 2.4.11 si la cabecera pasa a fija.

## No verificado
Navegador real, lectores de pantalla, flujo real del actualizador contra GitHub, GA4 con ID real, comportamiento real de gtag.js con el push de Array, Customizer en navegador, producción.

## Pendientes para Production
Condiciones de Nivel 3 de la revisión del Sprint 5 (token de METM, `LMD_METM_AUTH_SCHEME`, rotar y borrar `LMD_github_token`/`lmd_directory_api_key`); excluir `tests/` del artefacto (ADR 004); activar el actualizador o GA4 es Nivel 3.
