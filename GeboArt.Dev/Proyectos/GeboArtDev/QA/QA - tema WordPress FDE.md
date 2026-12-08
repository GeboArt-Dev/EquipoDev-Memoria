---
tipo: qa
proyecto: GeboArtDev
fecha: 2026-12-01
autor: qa-engineer
tema: geboartdev 1.0.0
spec: Spec - tema WordPress FDE
adr: ADR 002
tags: [GeboArtDev, qa]
---

# QA - tema WordPress FDE (`geboartdev` 1.0.0)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Insumos: [[Spec - tema WordPress FDE]] · [[ADR 002 - tema WordPress FDE]] · [[Decision - tema WordPress Stitch 2026-11-30]] · [[UX - tema WordPress FDE]] · [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] · [[Copy - sitio FDE]] (v2.3) · [[Implementacion - tema WordPress FDE]]

Alcance: solo local. No se activó el tema, no se subió nada, no se escribió en el sitio en vivo, no se leyeron `wp-config.php` ni `.env`.

## Veredicto final: **APROBADO** (revisión 2, ver "Re-QA"). La revisión 1 fue RECHAZADO por M1.

Veredicto de la revisión 1 (histórico): **RECHAZADO**

Motivo: 1 hallazgo Mayor (el 404 no enlaza al blog, criterio literal de H-07) con test propio en rojo. No hay Bloqueantes. El arreglo es de una línea en `templates/404.html`; tras corregirlo y repetir `npm --prefix tools/theme run test:all` y `node --test tests/qa/`, el veredicto pasaría a APROBADO para G1 (subida del zip sin activar). G1b (servidor real) sigue pendiente y no bloquea G1.

## 1. Ejecución real

| Suite | Resultado |
|---|---|
| `npm --prefix tools/theme run test:all` (lint PHP + unitarias + Playwright/axe en Playground) | exit 0 de la cadena hasta integración; integración **90 de 92** en la corrida completa (4,7 min). Las 2 fallas (`axe: oscuro: portada` y `captura portada oscuro movil`) son de arranque en frío: Playground devolvió "WordPress is not ready yet" a las primeras peticiones y el `webServer` de Playwright da por listo cualquier 200. Con el servidor caliente, repetidas: 17 de 17 en verde. No es defecto del tema (Menor, M3). |
| Unitarias propias de QA `tests/qa/qa-estatico.test.mjs` | 14 casos; 13 OK, 1 FALLA (404 sin enlace a `/blog/`) |
| Integración propia `tests/qa/blog.spec.mjs` (config `tests/qa/playwright.qa.config.mjs`) | 7 casos; 6 OK, 1 FALLA (mismo hallazgo) |

La nota de implementación declara "92 de 92"; el resultado real de una corrida limpia fue 90 de 92 por la causa de arriba.

## 2. Matriz de criterios

Leyenda: **OK** verificado con test o evidencia; **FALLA**; **G1b** = depende del servidor real (Yoast, GTranslate, Chatway, caché, migración, Lighthouse), pendiente y no es falla. Tests: `U:` unitaria existente, `I:` integración existente, `QA-` test propio de esta revisión.

| Criterio | Test o evidencia | Resultado |
|---|---|---|
| H-01.1 Orden, jerarquía, rejilla y radios frente a Stitch a 1440/768/360 | 6 capturas (sección 4); radios 6/12/16/24/9999 en `QA-H02`; sin capturas Stitch ni aprobación del dueño de diferencias | **G1b** (revisión visual con el dueño) |
| H-01.2 Textos del copy aprobado, no de Stitch | `QA-H12` (0 cadenas prohibidas, 0 cifras/casos Stitch); `U: forbidden-strings` | OK |
| H-01.3 Modal inspector y acordeones (Escape, botón) | Inspector fuera de alcance (ADR 2.6.3); FAQ `core/details` nativo; `I: sin JS ... acordeon operable`; menú `<dialog>` con Escape (`I`) | OK (inspector: N/A por decisión) |
| H-02.1 0 valores literales fuera de theme.json | `U: no-hardcoded` | OK |
| H-02.2 Tokens = MASTER (21 colores, 15 tipos, 8 espaciados, 5 radios, 3 movimientos) | `QA-H02` primitivas (17, nombre y valor vs MASTER 2.1 parseado) + semánticos de los 3 modos vs MASTER 2.2 (≥30 comparaciones) + 15/8/5/≥3; `U: tokens-master` | OK |
| H-02.3 Cambiar `flush-orange` cambia todo | Todos los consumos pasan por `var(--gad-*)` (`U: no-hardcoded`); sin prueba de ida y vuelta en servidor | OK (estático) |
| H-02.4 Logo local (variante oscura y clara), sin URL externas | 5 SVG del tema; `QA-H11` sin URL externas; desviación A6 (ver sección 5) | OK |
| H-03.1 Textos de portada, Proyectos y Contratar editables | Bloques core + patrones; sin HTML obligatorio; sin prueba de edición en wp-admin | **G1b** |
| H-03.2 Casos (CPT) crean, reordenan, despublican; sin métricas no hay bloque | `cpt-proyecto.php` (`menu_order`, thumbnail); seed de Playground; `U: ops` | **G1b** (alta real) |
| H-03.3 Sección vacía no aparece | `I: un canal vacio no se pinta`; `gad-si-vacio` | OK |
| H-03.4 Contacto y precios en un único lugar | Bindings en partes y patrones; `QA-H06/H05`; `I: precios coherentes` | OK |
| H-03.5 0 campos exigen marcado | Revisión de patrones: solo bloques | OK |
| H-04.1 ≥ 3 ubicaciones de menú | 4 ubicaciones (`cabecera`, `pie-navegacion`, `pie-servicios`, `legales`); `I: menus, logo y pie` | OK |
| H-04.2 Main (5) y Footer (6) asignados con `[gtranslate]` | Desviación A2 (menús nuevos, aprobada en decisión 6) | OK por desviación aprobada; `[gtranslate]` **G1b** |
| H-04.3 Ancla `/#faq` desde página interior | `U: patterns` (anclas); enlaces del menú | **G1b** (menú real) |
| H-04.4 Menú móvil con teclado y `aria-expanded` | `I: menu movil (dialog): abre, Escape cierra y devuelve el foco` | OK |
| H-05.1 CTA de reserva abre canal configurado, sin confirmación falsa | Sin formulario ni confirmaciones; `agenda_url` vacío por defecto (se oculta). Ver M2 | OK con reserva (M2) |
| H-05.2 /contratar/ con teléfono, WhatsApp, correos y aviso `tel:` | `QA-H06/H05` (+1 (849) 201-9391, `tel:+18492019391`); correos vacíos → ocultos | OK (correos: pendiente del dueño) |
| H-05.3 Formulario (Could) | Fuera de alcance (decisión 6) | N/A |
| H-06.1 SEO 700, SEM 600 (150 de pauta), WEBSAFE 650; WhatsApp con mismo importe | `QA-H06/H05`; `I: precios 700, 600 y 650: texto y enlaces de WhatsApp coinciden`; 0 importes distintos en el tema | OK |
| H-06.2 WEBSAFE con aviso de emergencias | Parte `secundarios` + `aviso-emergencias` | OK |
| H-07.1 2.712 entradas: muestra de 50 + top 10 | `I: entradas de prueba con HTML dificil` (25 fixtures) + `QA blog: single` | **G1b** (entradas reales) |
| H-07.2 /blog/ y categorías paginan sin 404 ni duplicados | `QA blog: paginacion` (recorre hasta la última, 0 duplicados, `/blog/page/999/` = 404) | OK (fixtures); 8 categorías reales **G1b** |
| H-07.3 Búsqueda con y sin resultados con plantilla propia | `QA blog: busqueda` + `QA-H07` (`query-no-results`, buscador) | OK |
| H-07.4 404 con plantilla propia y enlaces a portada **y blog** | 404 real (`QA blog: 404`); enlaza a `/` y categorías, **no a /blog/** en el cuerpo (el menú de cabecera sí) | **FALLA** (M1 Mayor) |
| H-07.5 WP Automatic publica y se ve bien | Plantillas por `core/query`; sin prueba con WP Automatic | **G1b** |
| H-07.6 0 cambios de enlaces permanentes | `rewrite:false` del CPT; sitemaps antes/después | **G1b** |
| H-07.7 Sin desbordamiento a 360 px en contenido de entradas | `I: sin scroll horizontal` 6 anchos; `QA blog: categoria 360`; `post-content.css` | OK |
| H-08.1 Yoast: 1 title, description, canonical, OG, JSON-LD | `QA-H08` (el tema no imprime ninguno; `title-tag`); migas `yoast-seo/breadcrumbs` | **G1b** |
| H-08.2 GTranslate con teclado | Sin plugin en Playground | **G1b** |
| H-08.3 Chatway visible, no tapa CTA a 360 px | Token `chat-safe-area`; sin plugin | **G1b** |
| H-08.4 Jetpack, Site Kit, Akismet, Pojo, atec, Marker.io | `I: Marker.io no se imprime para anonimos`; `cache.php` con filtro de tipos | **G1b** (resto) |
| H-09.1 0 errores AA automáticos y teclado | `I: axe` 15 URL × 3 modos + portada móvil; en la corrida completa 14 de 15 pasaron en frío y el 15.º pasó repetido | OK; NVDA **G1b** |
| H-09.2 Contraste 4,5:1 / 3:1 en cada modo | `QA-H09` calcula desde theme.json: text, text-muted, accent-text × bg/surface/control × 3 modos, border-strong y focus ≥ 3, selected, on-accent, on-brand; naranja claro corregido (`#A84F00`); excepción documentada medio accent-text/control (3,52) | OK |
| H-09.3 Modales: foco, Escape, devolución, nombre accesible | `I: menu movil (dialog)` | OK |
| H-09.4 Movimiento: reduced motion y pausa | `I: reduced motion`; `I: canvas con boton de pausa`; cinta estática (desviación 3) | OK |
| H-09.5 Sin JS todo el texto visible | `I: sin JavaScript` | OK |
| H-09.6 1 H1, sin saltos, 1 enlace de salto, `lang`, foco visible | `I: responde y tiene 1 H1, 1 enlace de salto y lang es`; `I: sin saltos de nivel`; `QA-H09` ≤ 1 H1 por plantilla | OK |
| H-09.7 Botones de selección anuncian estado | Radios nativos (`QA-H15`); `I: selector funciona con teclado ... anuncia el estado` | OK |
| H-10.1 Sin scroll horizontal 360–1440 | `I: responsive` 6 anchos | OK |
| H-10.2 Títulos > 32 px usan token `-mobile` | `fluid.min` = token móvil (`U: theme-json`); captura móvil legible | OK |
| H-10.3 Tablas con scroll propio | `theme.js` (`role=region`, `tabindex`), `table.css` | OK (sin prueba de tabla real a 360) |
| H-10.4 Áreas táctiles 44×44 | `I: objetivos tactiles de 44 px`; `QA blog: selector 44 px` | OK |
| H-11.1 Lighthouse móvil ≥ 90/95/95/95 | Sin Lighthouse en local | **G1b** (post-G1) |
| H-11.2 LCP/INP/CLS | Sin datos | **G1b** |
| H-11.3 Peso del tema ≤ 500 KB y 0 CDN | `U: budget`; `QA-H11` (0 CDN en el tema; zip de 445 KB incluye 2 WOFF2); `I: 0 peticiones externas` | OK |
| H-11.4 HTML con todo el texto sin JS | `I: sin JavaScript` | OK |
| H-12.1 0 "agente(s)", agentic, multi-agente, "AI agent", gebaort.dev, "13 sitios", cupos, clientes Stitch, cifras Stitch | `QA-H12` sobre el tema y sobre el zip extraído (0 hallazgos). Alcance fijado por decisión 1: IA y "Auditoría" se mantienen. Los nombres propios distintos de GeboArt.Dev no se pueden demostrar con regex; revisé visualmente las 6 capturas y no se ve ninguno | OK |
| H-12.2 Inventario 2.3 retirado | Cubierto por `QA-H12` (casos ADUANA, RAG-pipeline) | OK |
| H-12.3 No se tocan las entradas | El tema no escribe contenido; `ops` en dry-run | OK |
| H-13.1 Vista previa sin activar | Live Preview nativa; `wp_theme_preview` en T0 | **G1b** |
| H-13.2 Activación: 9 páginas, /blog/, 3 categorías, 20 entradas en 200 | `smoke.mjs` solo con `fetch` simulado | **G1b** (G2) |
| H-13.3 Vuelta atrás ≤ 10 min | `rollback.mjs` probado con simulacro de `fetch`; E1 sin hacer | **G1b** (E1, requisito de G2) |
| H-13.4 Borradores 8104-8110, `gad-fde-bridge` | Nada se toca; swap con `--confirm` | **G1b** |
| H-14.1 HTML semántico, `width`/`height` y `alt` | `main`, `header`, `footer` en plantillas; axe sin violaciones; SVG con dimensiones | OK |
| H-14.2 Metas Yoast del copy §6 | Dependen del dueño en el editor | **G1b** |
| H-14.3 Search Console 28 días | Post-activación | **G1b** |
| H-15.1 Selector recuerda preferencia; tokens aprobados; AA en cada modo | `I: persiste al navegar`; `I: localStorage invalido se ignora`; axe × 3 modos; `QA-H15` | OK |
| H-15.2 Modo por defecto configurable | `modo_por_defecto` en ajustes; `I: sin preferencia guardada` (prefers-color-scheme) | OK |
| H-16 Formulario de 16 campos (Could) | Fuera de la iteración | N/A |
| H-17 ≥ 6 bloques/patrones reutilizables | 51 patrones (`pagina-cabecera`, `franja-pasos`, `rejilla-tarjetas`, `faq`, `banda-cta`, `aviso`, `tabla-precios`, `ficha-proyecto`) | OK |

Totales (excluyendo N/A): OK = 41, FALLA = 1, G1b = 17.

## 3. Verificaciones independientes pedidas

| Verificación | Resultado |
|---|---|
| Cadenas prohibidas en tema y en zip (agente/agentic/multi-agente/AI agent, gebaort, "13 sitios", cupos, Grupo Caribeño, Metropol, "Formulario de 2 minutos", cifras Stitch) | 0 hallazgos. Los únicos aciertos de un grep ingenuo son falsos positivos ("ocupo" contiene "cupo"). |
| Colores de theme.json = MASTER y manual (Orient `#006884`, Blue Stone `#005468`, Flush Orange `#FF7B00`) | 17 de 17 primitivas coinciden en nombre y valor; semánticos de los 3 modos coinciden con MASTER 2.2 |
| Contraste AA en los 3 modos | Todos los pares ≥ 4,5:1 (texto) y ≥ 3:1 (borde, foco); única excepción documentada en MASTER |
| Zip sin Gilroy, Stitch, `.env`, secretos, `.map`, `.ai`/`.pdf` | Limpio. Solo contiene el directorio vacío `assets/fonts/gilroy/` (sin archivos de fuente ni LEEME). `theme.json` del zip idéntico al del tema (no desactualizado) |
| Peticiones externas / CDN | 0 en el código del tema y 0 en la integración. Enlaces editoriales permitidos: Veracode, Pragmatic Engineer, wa.me, redes (son `href`, no cargan recursos). Marker.io solo con sesión |
| Precios 700/600/650 (+150) y teléfono +1 (849) 201-9391 | OK en ajustes por defecto, sin importes ni teléfonos distintos en el tema |
| Selector de modo con teclado y sin parpadeo | Radios nativos en `fieldset`, `data-theme` fijado por script en el `<head>` (≤ 1 KB, `try/catch`) antes del primer stylesheet; con modo guardado `claro` el atributo existe antes de `DOMContentLoaded`; flechas cambian el modo; etiqueta ≥ 44 px |
| Blog: single, archivo, búsqueda, 404, paginación | OK salvo el enlace a `/blog/` en el 404 (M1) |

## 4. Revisión de las 6 capturas (`tools/theme/screenshots/`)

Las capturas son de página completa (1440×13476 y 390×23494); recorté zonas a tamaño real para evaluarlas. No hay capturas de las pantallas Stitch en el repo, así que la comparación con la plantilla se hizo contra el manual y MASTER: la fidelidad pixel a pixel con Stitch (H-01.1) la valida el dueño en G1b.

Conforme: logo "GeboArt.Dev" a color de marca con punto naranja; paleta de los 3 modos coherente con el manual (fondo ink, Blue Stone, claro); H1 con énfasis en cursiva naranja; eyebrow mono con punto naranja; CTA naranja con texto oscuro; selector de 3 modos en píldora con estado activo naranja y check; acordeón FAQ legible; banda CTA con degradado Orient → Blue Stone y texto blanco; móvil sin desbordes, botones de ancho completo.

Defectos visibles (todos Menores):
- V1. Escritorio, hero: la mitad derecha queda vacía; en la captura no aparece la red animada/topología de Stitch (canvas decorativo "Should", que se carga tras `load` y solo ≥ 768 px). Verificar en vista previa que se dibuja; si no, el hero pierde el contrapeso visual de Stitch.
- V2. Modo claro, escritorio: hueco en blanco de unos 200 px entre "La IA no es el problema…" y la sección "¿Qué es un Forward Deployed Engineer?". Probablemente una animación de entrada sin disparar en captura de página completa; confirmar en navegador real.
- V3. Banda CTA final: bloque de unos 800 px, centrado, con esquinas rectas, más estrecho que el contenedor de 1280 px y sin los radios de MASTER. Confirmar con el dueño que es el diseño de Stitch.
- V4. Botón secundario "Escribirme por WhatsApp" sobre el degradado: sin borde ni relleno visibles, parece texto suelto (poca affordance, aunque el contraste es suficiente).
- V5. Líneas de apoyo de texto pequeño en la portada (microcopy y nota de Veracode) con interlineado y tamaño ajustados en claro; legibles pero densas.

## 5. Desviaciones declaradas frente al ADR 002

| # | Desviación | Evaluación |
|---|---|---|
| 1 | Secciones repetidas como partes de plantilla en vez de patrones sincronizados | **Aceptable.** Misma experiencia de edición única (Editor del sitio) sin sembrar `wp_block`; `cache.php` ya purga en `wp_template_part`. Riesgo de deriva cubierto por `drift-check.mjs`. Los patrones `banda-cta`, `secundarios` etc. siguen existiendo como plantilla de partida; documentarlo en el README del tema |
| 2 | Menú de escritorio desde 1280 px, `<dialog>` por debajo | **Aceptable.** No contradice H-04/H-10 y protege los 44 px; 1024–1279 px usa el menú móvil. El ADR no fija el punto de corte |
| 3 | Cinta de tecnologías estática | **Aceptable.** Cumple H-09 (2.2.2) por construcción y elimina la pausa; pierde el movimiento de Stitch (confirmar con el dueño en G1b). El canvas conserva pausa y reduced motion |
| 4 | `<dialog>` armado con bloques HTML de apertura y cierre | **Aceptable.** Limitación del editor; `I: menu movil` verifica foco, Escape y devolución. Fragilidad si el dueño edita la parte `header` fuera de `contentOnly`: mantener el bloqueo |
| 5 | CPT `publicly_queryable` con `rewrite:false` y URL individual 404 | **Aceptable.** `public:false` se mantiene, así Yoast no lo añade al sitemap; `I: proyecto individual responde 404`. Probar sitemaps de Yoast en G1b |
| 6 | Filtro de proyectos por `fetch` sin prueba de integración propia | **Aceptable con reserva.** Con un solo tipo el bloque no se pinta; añadir prueba cuando haya ≥ 2 tipos |
| 7 | Teléfonos dentro de prosa (FAQ, SLA) como texto fijo | **Hallazgo Menor (M4).** Contradice "se actualizan en todas las apariciones" (H-03.4) si el número cambia. Aceptable si el dueño lo asume; mencionarlo en el README |
| 8 | Sin isotipo decorativo en tarjetas de blog sin imagen destacada (ADR 2.6.4) | **Hallazgo Menor (M5).** Es una omisión del ADR, no una decisión; no rompe ningún criterio de la Spec |

Desviaciones aprobadas de antemano (A2 menús nuevos, A6 logo desde el tema, A7 sin "13 sitios" ni "Formulario de 2 minutos", A8 sin formulario, A9 Marker.io con sesión): consistentes con el código.

## 6. Hallazgos

| ID | Severidad | Hallazgo | Pasos / evidencia | Esperado vs obtenido |
|---|---|---|---|---|
| M1 | **Mayor** | El 404 no enlaza al blog | `GET /esta-pagina-no-existe/` → enlaces de `main`: `/`, categorías. Test: `tests/qa/blog.spec.mjs` ("404 real ...") y `qa-estatico.test.mjs` ("el 404 enlaza al blog") | Spec H-07: "enlaces a la portada y al blog". Obtenido: solo portada y categorías (el menú de cabecera sí enlaza a Blog). Arreglo: añadir un botón "Ir al blog" (`/blog/`) en `templates/404.html` |
| M2 | Menor | `agenda_url` vacío por defecto: el CTA de agenda no se pinta | `gad_ajustes_defaults()` → `'agenda_url' => ''` | Spec H-05: por defecto, el enlace actual de Google Calendar. Obtenido: oculto hasta que el dueño lo cargue. No hay confirmación falsa; el dueño debe cargarlo antes de G2 |
| M3 | Menor | La readiness del harness acepta la respuesta "WordPress is not ready yet" | Primera corrida en frío: 2 fallas de `data-theme` ausente que desaparecen con el servidor caliente | `scripts/playground.mjs`/`webServer.url` debe esperar a HTML con `<html` (o a `/wp-login.php`); evita falsos rojos en CI |
| M4 | Menor | Teléfonos en prosa como texto fijo (desviación 7) | Ver desviaciones | Cambio en Ajustes no actualiza FAQ ni SLA |
| M5 | Menor | Falta isotipo decorativo en tarjetas de blog sin imagen | Desviación 8 | ADR 2.6.4 |
| M6 | Menor | Defectos visuales V1–V5 | Sección 4 | Confirmar en vista previa (G1b) |
| M7 | Menor | Legales 801/820/1129 sin receta: conversión manual (1 clic por página) | Nota de implementación | Riesgo operativo en G2: debe quedar en el runbook |
| M8 | Menor | La nota de implementación declara 92 de 92 | Corrida real 90 de 92 (M3) | Corregir el dato en la nota |

Sin Bloqueantes: no se encontraron cadenas prohibidas, secretos, Gilroy, recursos externos, ni violaciones de contraste o axe atribuibles al tema.

## 7. Pendiente G1b (servidor real; no es falla)

Yoast (1 title/description/canonical/OG/JSON-LD en portada, página, entrada y categoría), GTranslate (`[gtranslate]` en el menú, teclado), Chatway (a 360 px), Jetpack/Site Kit/Akismet/Pojo (1 enlace de salto), atec/LiteSpeed (`X-Cache`, purga), Lighthouse móvil en 5 URL, Core Web Vitals, NVDA en portada/contratar/entrada, 50 + 10 entradas reales y paginación de las 8 categorías, sitemaps de Yoast antes/después, SHA de `content.raw` en 20 entradas, simulacro cronometrado E1 (activación y vuelta atrás ≤ 10 min), `legacy-scan`, alta real de proyectos en wp-admin y revisión del dueño de las diferencias con Stitch (H-01.1).

## 8. Archivos de test añadidos

- `tools/theme/tests/qa/qa-estatico.test.mjs` (node --test): `node --test tests/qa/`
- `tools/theme/tests/qa/blog.spec.mjs` y `tools/theme/tests/qa/playwright.qa.config.mjs`: `npx playwright test -c tests/qa/playwright.qa.config.mjs` (requiere Playground caliente)

No se modificó código de producción ni el `README.md` (el README del repo ya documenta el tema 1.0.0; la actualización de la sección de nuevas capacidades se hará al pasar a APROBADO, tras corregir M1).

## Re-QA (revisión 2, 2026-12-01)

Veredicto: **APROBADO** para G1 (subir el zip sin activar). No se tocó código de producción.

| Comprobación | Evidencia | Resultado |
|---|---|---|
| `test:all` en frío (Playground detenido antes de empezar) | lint PHP 69 archivos OK; unitarias + `tests/qa` **265 de 265**; integración **110 de 110** (4,5 min), 0 falsos rojos. El globalSetup espera HTML real del tema | OK (M3 cerrado, M8 corregido en la nota) |
| M1: el 404 enlaza a `/blog/` | `tests/qa` 14 de 14 (antes 13 de 14); `revision2.spec.mjs`: 404 real con enlaces a `/` y `/blog/` | OK (M1 cerrado) |
| V1 hero a dos columnas | Captura oscuro escritorio: H1 a la izquierda; a la derecha red de nodos, terminal "Ejemplo ilustrativo" y chips Estable / Segura / Preparada para crecer. Sin cifras ni imágenes ficticias | OK |
| V2 hueco entre secciones | Claro escritorio: separación visible ≈ 105 px entre "La IA no es el problema…" y "¿Qué es un Forward Deployed Engineer?" (antes ≈ 200 px) | OK |
| V3 banda CTA | Tarjeta de 1280 px con radio 24 px y degradado Orient → Blue Stone, alineada al contenedor | OK |
| V4 botón de WhatsApp | Botón blanco con texto Orient (6,34:1), visible sobre el degradado; axe 0 violaciones en los 3 modos | OK |
| M4: marcador `%telefono%` | `bindings.php` lo sustituye por `esc_html(` teléfono de Ajustes `)` al renderizar (con respaldo "el teléfono de contacto" si está vacío); `revision2.spec.mjs`: 0 apariciones del literal en 15 rutas renderizadas (portada, portafolio, contratar, servicios, cómo trabajo, sobre mí, FDE, agencias, legal, blog, categoría, entrada, 2 búsquedas, 404) y la FAQ muestra +1 (849) 201-9391 sin `<script>` | OK (M4 cerrado) |
| M5: isotipo en tarjetas sin imagen | `integrations.php` filtra `core/post-featured-image`: 2 `<img>` (blanco y color) con `alt=""` y `aria-hidden`; integración existente `correcciones.spec.mjs:71` en verde (mi comprobación equivalente usó selectores equivocados y quedó omitida, sin efecto) | OK (M5 cerrado) |
| Zip regenerado, limpio, sin cadenas prohibidas | `dist/geboartdev.zip` reconstruido en la corrida (10:07, 149 archivos, 664 KB descomprimido); `qa-estatico`: sin Gilroy/Stitch/.env/secretos, 0 cadenas prohibidas, `theme.json` idéntico al del tema | OK |

Defectos residuales (Menores, no bloquean):
- R1. Hero de escritorio: bajo los chips queda la columna derecha vacía hasta el final del H1 (≈ 250 px); revisar en la vista previa si el canvas animado la rellena.
- R2. La terminal ilustrativa muestra "security: 0 critical", un dato con aspecto de métrica; está rotulada "Ejemplo ilustrativo" y viene del copy v2.3, pero conviene que el dueño la confirme.
- R3. Siguen abiertos M2 (agenda_url vacío, dato del dueño), M7 (legales sin receta, runbook de G2) y V5 (microcopy denso); todo G1b sin cambios (Yoast, GTranslate, Chatway, caché, Lighthouse, NVDA, entradas reales, E1).

Archivos de test añadidos en esta revisión: `tools/theme/tests/qa/revision2.spec.mjs`.

[[Proyectos/GeboArtDev/GeboArtDev]]
