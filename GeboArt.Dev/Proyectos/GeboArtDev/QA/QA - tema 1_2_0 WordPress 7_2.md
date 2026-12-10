---
tags: [GeboArtDev, qa]
tipo: qa
version: 1.2.0
fecha: 2026-12-09
veredicto: APROBADO
---
# QA - tema `geboartdev` 1.2.0 (WordPress 7.2)

Proyecto: [[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev]] · ADR: [[ADR 004 - aprovechamiento WordPress 7_2]] · Implementación: [[Implementacion - tema 1_2_0 WordPress 7_2]] · QA previo: [[QA - rediseno visual tema FDE]] · [[MASTER]]

## Veredicto: **APROBADO**
0 bloqueantes, 0 mayores. 2 menores y 2 observaciones (ninguna impide el G1). Pendientes manuales (NVDA y resultados enriquecidos de Google, `drift-check` contra producción) siguen abiertos y no son de este rol.

## Cifras reales
| Suite | Resultado |
|---|---|
| `npm run test:all` (lint PHP, zip, unitarias y QA estático, integración en WP 7.2, arranque A sin Yoast) | exit 0 |
| Unitarias + QA estático (`node --test`) | **336 / 336** |
| Integración Playwright (WP 7.2) | **205 / 205** (16,4 min) |
| `migas.spec` con Yoast 29.0 (`GAD_YOAST=1`, arranque B) | **29 / 29** |
| Nuevo `qa-1-2-0.spec.mjs` (axe a 4 anchos, overflow, reglas especulativas, F34) | **14 / 14** |
| Presupuestos medidos por QA (gzip nivel 9, sumando todo el CSS y JS del tema, incluido editor) | CSS 21,4 KB (≤ 26) · JS 4,6 KB (≤ 7). Los tests del repo miden 14,9 KB y 2,9 KB |
| Altura de portada (suite `altura`) | 7.470 px a 1440, 7.494 px a 1280 (≤ 7.500); móvil 11.138 px (≤ 12.000) |

## Tabla de verificación (criterios ADR 004 §9 / §9.3)
| Criterio | Test asociado | Resultado |
|---|---|---|
| A. Versión 1.2.0, mínimo 7.2, Tested up to 7.2 | `revision.test`; zip: `style.css`, `readme.txt` y `GAD_VERSION` leídos del zip | OK |
| `$schema` 7.2 válido | `theme-json-schema.test` (ajv) | OK |
| B. Sombra de texto/sangría bloqueadas; 0 controles libres | `theme-json.test`; `wp72.spec` (ajustes efectivos del editor y panel del bloque) | OK |
| C. Estados de campo con tokens, AA en 3 modos | `campos-texto.test`, `no-hardcoded`, `wp72.spec` (3 modos), axe | OK |
| D. Presupuestos CSS/JS | `budget.test` + medición QA | OK |
| E. Carga especulativa prefetch + moderate, sin prerender, sin `?s=` ni `?tipo=` | `rendimiento.test`, `wp72.spec` y `qa-1-2-0.spec` (JSON inspeccionado en portada, entrada y archivo) | OK |
| F. `drift-check` v2 | `drift-check.test`, `ops`; ejecución contra producción NO realizada (requiere credenciales del dueño) | OK (unitario) / pendiente manual |
| G. ADR 003 §11 con 7.2 (axe, altura, movimiento, sin JS, peticiones, responsive) | Suite de integración 205/205 | OK |
| H. Sin menciones a agentes de IA ni cifras/testimonios nuevos | `forbidden-strings.test` (0 coincidencias) | OK |
| I. README y `readme.txt` en 1.2.0 | README (actualizado por QA) y `readme.txt` del zip | OK |
| J1. Migas nativas en single/archive/page-legal y no en portada, blog, marketing, búsqueda ni 404 | `migas-plantillas.test`, `migas.spec` (7 URL con y 5 URL sin migas, x3 modos) | OK |
| J2. `nav` con aria-label en español, `aria-current="page"` en el último | `migas.spec` (A y B) | OK |
| J3. Exactamente 1 `BreadcrumbList` (`@id` termina en `#migas`), 0 microdatos, sin Yoast y con Yoast | `migas.spec` A 28/28 y B 29/29 | OK |
| J4. Visible = JSON-LD (niveles, texto, URL, orden) | `migas.spec` | OK |
| J5. Escapado seguro (`</script>`, comillas, otro host, menos de 2 elementos) | `migas.test` (10, arnés PHP), `migas.spec` (título con HTML escapado) | OK |
| J6. Con Yoast: `WebPage.breadcrumb` ausente y grafo restante intacto | `migas.spec` B | OK |
| J7. Tema funciona sin Yoast; 0 dependencias de Yoast | `sin-yoast.test`, `migas.spec` A | OK |
| F34. `autoRegister` de `logo` y `selector-modo` en editor y front | `bloques.test`; nuevo `qa-1-2-0.spec` (insertador con título en español, selects por enum, 0 errores de consola; el front pinta logo y 3 radios) | OK |
| Drift-check v2 (schema de salida, solo lectura, códigos 0/2/1) | `drift-check.test` | OK |
| Regresión: axe WCAG 2.1 AA, 3 modos x 7 páginas x 320/768/1280/1440 | nuevo `qa-1-2-0.spec` (12 pruebas, 84 combinaciones) | OK |
| Regresión: sin overflow horizontal a 320 px | `qa-1-2-0.spec`, `migas.spec` (título largo), `modos-y-responsive` | OK |
| Zip instalable y limpio | Inspección del zip (abajo) | OK |

## Reglas especulativas emitidas (1 solo `<script type="speculationrules">`)
```json
{"prefetch":[{"source":"document","where":{"and":[{"href_matches":"/*"},{"not":{"href_matches":["/wp-*.php","/wp-admin/*","/wp-content/uploads/*","/wp-content/*","/wp-content/plugins/*","/wp-content/themes/geboartdev/*","/*\\?(.+)","/*\\?s=*","/*\\?tipo=*","/wp-*"]}},{"not":{"selector_matches":"a[rel~=\"nofollow\"]"}},{"not":{"selector_matches":".no-prefetch, .no-prefetch a"}}]},"eagerness":"moderate"}]}
```
Sin `prerender`; `?s=` y `?tipo=` excluidos (además de `/*\?(.+)` del núcleo, que ya cubre cualquier consulta).

## Zip `tools/theme/dist/geboartdev.zip` (1.476 KB, 157 entradas)
- Carpeta única `geboartdev/`; `style.css`: Version 1.2.0, Requires at least 7.2, Tested up to 7.2, Requires PHP 8.2.35; `readme.txt`: Stable tag 1.2.0; `GAD_VERSION` 1.2.0.
- Sin `node_modules`, `.env`, tests, `tools/`, `gen/`, fixtures, `package*.json`, mapas ni `.git`. Presentes `editor.asset.php` de 3 bloques que conservan `editorScript` (legítimos) y `LICENSE-simple-icons.md` (licencia).
- `logo` y `selector-modo` sin `editor.js`, con `autoRegister`.

## Hallazgo 4: `--gad-r` vacío (evaluado, no corregido)
Verificado en el código: `base.css` define `--gad-r: var(--wp--custom--gad--radius--DEFAULT)` y WordPress publica la clave como `--default`; la variable queda vacía y el radio computado es 0. MASTER §5 fija `DEFAULT` = 12 px ("Acordeón FAQ, inputs, botones de opción").

| Uso de `var(--gad-r)` | Radio esperado (MASTER) | Radio actual | Impacto |
|---|---|---|---|
| `details.css` L23 (`.wp-block-details` base) y L28 (`summary` de `is-style-faq`) | 12 px (acordeón FAQ) | 0 | Visible: acordeones FAQ con esquinas rectas frente a tarjetas de 16-24 px |
| `theme.json` `elements.textInput` (campo de búsqueda) | 12 px (inputs) | 0 | Visible: el input de búsqueda es recto; el botón de búsqueda y el resto de controles son píldora |
| `group.css` L110 (`is-style-aviso` y `aviso-emergencia`) | No definido en MASTER (por analogía, DEFAULT 12 px) | 0 | Menor: avisos rectos |
| `quote.css` L4 (cita) | No definido (por analogía, DEFAULT 12 px) | 0 | Menor: cita con barra lateral y esquinas rectas |
| `base.css` L80 (enlace de salto) | No definido | 0 | Nulo en la práctica (aparece solo con foco) |

- **Los botones NO están afectados**: `button.css` usa `--gad-r-full`, como pide MASTER (CTA en píldora). La nota de implementación los incluye por error entre los 5 usos.
- Los "botones de opción" (selector de modo) usan `--gad-r-full`; MASTER dice DEFAULT 12 px para ellos. Divergencia adicional de documentación vs. diseño, no del bug.
- Desde 1.1.0 el aspecto aprobado (QA APROBADO rev. 3) y las capturas son con radio 0 en estos 5 puntos. Corregir cambia el aspecto de 5 componentes (decisión de diseño del dueño); la corrección técnica es de una línea (`--default`). Ninguna prueba actual lo detecta: `tokens-master.test` no valida el radio computado.

## Hallazgos por severidad
| ID | Severidad | Hallazgo | Acción |
|---|---|---|---|
| M-1 | Menor | `--gad-r` vacío (ver arriba): acordeones FAQ, input de búsqueda, avisos y citas sin radio | Dueño decide: corregir a `--default` (12 px, MASTER) o ajustar MASTER a "0". Añadir test del radio computado |
| M-2 | Menor | El README no tenía la sección `📦 Nuevas Capacidades y Cambios` de 1.2.0 ni 4 funciones nuevas en la tabla de referencia | Corregido por QA en `README.md` (única edición de documentación permitida) |
| O-1 | Observación | La nota de implementación dice que `--gad-r` afecta a botones; es incorrecto (botones usan `--gad-r-full`) | Corregir la nota |
| O-2 | Observación | `defaultTextShadowPresets: false` solo oculta el control; WP sigue emitiendo `--wp--preset--text-shadow--*` (desviación 1 documentada). 31 KB de global styles sin recorte | Aceptado; `drift-check` detecta `sombra-texto` |
| O-3 | Observación | Cobertura que faltaba y añadida: axe a 320/768/1280/1440 (antes solo 1280 y 390), F34 en editor/front y JSON de reglas especulativas. Fichero `tools/theme/tests/integration/qa-1-2-0.spec.mjs` | Incorporado a la suite (`test:integration`) |

Bugs que impiden el G1: ninguno.

## Pendientes (no automatizables)
- Revisión con NVDA de las migas; prueba de resultados enriquecidos de Google sobre una entrada (G1b').
- `drift-check` v2 contra producción (solo lectura): no ejecutado (credenciales del dueño; fuera de alcance de QA).
- Se probó solo con WordPress 7.2 en Playground (matriz de una versión, por ADR). El texto de "ADR 004 §9.3-F" queda pendiente de adjuntar la salida real.

## Ejecución
Playground cerrado al terminar (puerto 9400 libre, sin procesos propios en segundo plano). No se tocó producción, ni `.env`/`wp-config.php`, ni hubo commit/push. Cambios de QA: `tests/integration/qa-1-2-0.spec.mjs`, `README.md` y esta nota.
