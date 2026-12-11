---
tags: [GeboArtDev, qa]
version_tema: 1.2.1
version_plugin: 1.0.0
fecha: 2026-12-11
---
# QA - plugin geboartdev-core 1.0.0 y tema 1.2.1

Proyecto: [[GeboArtDev]] · ADR [[ADR 005 - plugin geboartdev-core]] (rev. 2) · [[Implementacion - plugin geboartdev-core y tema 1_2_1]]

## Ejecución
`npm run test:all` (lint PHP 43 archivos, build de zips, 370 unitarias/estáticas, 251 de integración en Playground 7.2): **EXIT 0, 370/370 y 251/251, 18,9 min**. Migas con Yoast (arranque B, `migas.spec`) incluidas en la suite, en verde. Sin procesos Playground abiertos al terminar. No se tocó producción, `.env` ni `wp-config.php`; sin commit. No se escribieron tests nuevos (cobertura suficiente).

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| E1: REST /wp/v2/gad-proyectos, rest_base, OPTIONS gad_url | plugin-core-e1 (proyectos; gad_url) | OK |
| E1: 404 URL individual con Hello | plugin-core-e1 (URL individual 404, 3 variantes) | OK |
| E1: ajustes guarda, devuelve /settings | plugin-core-e1 (ajustes admin) | OK |
| E1: valor inválido conserva y error único | plugin-core-e1 (inválido) | OK |
| E1: POST sin nonce / nonce falso no guarda | plugin-core-e1 (options.php) | OK |
| E1: editor rechazado (menú, URL 403, REST 403); clave desconocida 400; sin sesión 401 | plugin-core-e1 | OK |
| A: front muestra ajustes, proyectos, filtro ?tipo= | plugin-core-front + proyectos.spec | OK |
| C: sin fatales/avisos PHP (8 URL), aviso wp-admin, sin menú, REST 404 | plugin-core-sin-plugin | OK |
| Valores por defecto plugin = tema | plugin-ajustes (igualdad) + qa-estatico | OK |
| Sin doble registro ni símbolos globales gad_* en plugin; tema sin register_* | plugin-core (unit) + Grep manual | OK |
| Sin uninstall.php; flush solo al activar/desactivar | plugin-core (unit) | OK |
| Scripts: seed dry-run con plugin lista y "REST OK"; sin plugin sale 1 con geboartdev-core; solo GET/OPTIONS (Playground local) | plugin-core-e1, plugin-core-sin-plugin, ops-flujos | OK |
| backup y drift-check avisan "omitido" y siguen; getTodo 1/3 páginas/sin cabecera | ops-flujos, ops-paginacion | OK |
| Purga: +1 exacto en primer y segundo guardado | plugin-core-front, revision.test (ambos ganchos) | OK |
| Menores m1-m4 (m4 customDuotone false, verificado en theme.json) | qa-1-2-0.spec, migas.test, ops-paginacion, wp72.spec | OK |
| axe WCAG 2.1 AA 3 modos | axe.spec | OK |
| CSS ≤26 KB / JS ≤7 KB gzip | budget.test + presupuestos | OK |
| Altura portada ≤7.500 px; overflow a 320 | altura.spec; modos-y-responsive.spec | OK |
| Sin menciones a agentes de IA | forbidden-strings | OK |
| Zips: tema 1.2.1 sin archivos de desarrollo (157 entradas, solo `geboartdev/`); plugin raíz `geboartdev-core/`, cabecera 1.0.0, PHP 8.2.35, Update URI false; instalables en Playground | inspección del zip + plugin-core (zip) + arranques de la suite | OK |

## Bugs / hallazgos
- Crítico, Alto, Medio: ninguno.
- Bajo (observación): `patterns/fde-pagina.php:106` cita a empresas "OpenAI y Anthropic" en contenido editorial sobre el rol FDE; no es mención a agentes y `forbidden-strings` lo acepta. Solo informativo.
- Bajo (observación): la instalación manual de los zips en wp-admin real depende del dueño (orden ADR §9); en QA se validó vía Playground y contenido de los zips.

## Veredicto: **APROBADO**

## Re-QA Fix gad_url (2026-12-11)

Fix: [[Fix - gad_url solo https]] · [[GeboArtDev]]

| Verificación | Resultado |
|---|---|
| `npm test` (373 unitarias) | OK (373/373) |
| `npm run lint:php` | OK (43 archivos, 0 errores) |
| Playground 7.2: E1 (`plugin-core-e1`), A ajustes, `plugin-core-front`, C sin plugin, `proyectos` (Ver el sitio solo con https real) | OK (29/29) |
| REST extra `HTTPS://X.COM` | OK: 201, guarda `https://X.COM` (esquema https, host válido) |
| REST extra `https://` sin host | OK: 201, `gad_url` vacío |
| REST extra URL con espacios | OK: 201, `https://x.com/a%20b` (codificada, sin espacios) |
| REST extra `https://x.com/ruta?a=1#b` | OK: se conserva íntegra |
| REST extra >200 caracteres (224) | OK: 400 `rest_too_long`; 200 exactos se aceptan |
| Zip `dist/geboartdev-core.zip` | OK: `proyectos.php` (con `wp_parse_url`) y `ajustes.php` idénticos al repo |
| Playgrounds al cierre | Ninguno abierto (puertos 9400-9404 libres) |

Test añadido: `tools/theme/tests/integration/qa-gad-url-extra.spec.mjs` (casos extra por REST, puerto 9404).

Bugs: ninguno. Observación (Baja): `HTTPS://X.COM` se guarda con esquema/host en mayúsculas; es válido y no es un riesgo.

### Veredicto Re-QA: **APROBADO**
