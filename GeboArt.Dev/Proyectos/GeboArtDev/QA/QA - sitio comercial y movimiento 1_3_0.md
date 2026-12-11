---
tipo: qa
proyecto: GeboArtDev
fecha: 2026-12-11
autor: qa-engineer
tema: geboartdev 1.3.0
plugin: geboartdev-core 1.1.0
spec: Spec - sitio comercial y movimiento 1_3_0
adr: ADR 006
veredicto: APROBADO (vuelta 3)
tags: [GeboArtDev, qa]
---

# QA - sitio comercial y movimiento (tema 1.3.0, plugin 1.1.0)

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · Insumos: [[Spec - sitio comercial y movimiento 1_3_0]] · [[UX - sitio comercial y movimiento 1_3_0]] · [[ADR 006 - sitio comercial y movimiento 1_3_0]] · [[Precios y plazos LATAM 2026-12]] · [[Implementacion - sitio comercial y movimiento 1_3_0]]

## Veredicto: RECHAZADO

3 defectos de severidad Media/Baja incumplen criterios Must de la spec (HU-08 E4, HU-10 E2) o la garantía "nunca un botón sin destino" del ADR §5.2. Ninguno es Bloqueante ni afecta a precios, accesibilidad automática, presupuestos o integridad del contenido. Los tres son correcciones de CSS, de una cadena de patrón y de un filtro de escape (< 1 h). Tras corregirlos, bastan los 4 tests marcados `test.fail` (se invierten solos al corregir) y una pasada de `test:all`.

## Resultados de ejecución

| Suite | Resultado |
|---|---|
| `npm run lint:php` | 45 archivos, 0 errores (PHP 8.2.36) |
| `npm run build:zip` | tema 1.3.0 = 2505 KB (tope 3072), plugin 1.1.0 = 9 KB |
| Unitarias (`npm test`) | 416 / 416 en verde |
| Integración (Playground WP 7.2, puerto 9400) | 304 originales + 55 nuevas de QA = **359 en verde** (4 son fallos esperados `test.fail` que documentan los 3 defectos) |
| Total | 775 pruebas, 0 rojas no documentadas |

Specs añadidas (no tocan código de producción): `tests/integration/qa-1-3-0.spec.mjs` (38), `qa-1-3-0-rest.spec.mjs` (8, arranque A propio en el puerto 9406) y `qa-1-3-0-estados.spec.mjs` (3).

Medidas propias (1440×900, `reduce`, método de la spec): Inicio 347 palabras en `main` (tope 650) y 8 bandas; hero 41 (H1 9, subtítulo 15), enrutador 35, paquetes 110, proyectos 61, pasos 39, FAQ 18, cierre 18; Servicios 271 (tope 331). Altura: Inicio 4543 px a 1440 (tope 6000) y 9747 px a 390 (tope 10000, margen de solo 253 px). Medido en navegador con gzip real: `theme.js` ≈ 4,1 KB, JS propio total (con el script en línea) ≈ 5,5 KB (tope 7), CSS de la portada ≤ 26 KB (aserción en verde; el dev reporta ≈ 17,5 KB).

## Tabla de verificación (criterios Gherkin)

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 E1 prueba de 5 s | No automatizable (PA-4, requiere 5 personas); ADR §7.3 la registra aparte | PENDIENTE (no bloquea; la ejecuta el dueño) |
| HU-01 E2 hero ≤45 palabras, H1 ≤10, sub ≤20, todo sin scroll en 1440×900 y 390×844 | `qa-1-3-0` topes estrictos ×3 modos; hero sin scroll ×2 | OK |
| HU-01 E3 hero agnóstico (sin "WordPress" ni "Forward Deployed Engineer") | `sitio-comercial` hero collage + `patterns.test` | OK |
| HU-01 E4 collage de 2-3 capturas reales | `sitio-comercial` hero collage (3 capturas, prioridad alta/baja) | OK |
| HU-01 E5 confianza sin logos ni testimonios | `qa-1-3-0` texto limpio ×6 páginas; fila "+10 años" | OK |
| HU-02 E1 enrutador 2.ª/3.ª banda, 3 tarjetas | `qa-1-3-0` enrutador | OK |
| HU-02 E2 destino único con respuesta 200 y Enter | `qa-1-3-0` enrutador 200 + Enter | OK |
| HU-02 E3 ≤45 palabras | `qa-1-3-0` topes (35) | OK |
| HU-02 E4 evento identifica la tarjeta | `sitio-comercial` eventos (`enrutador_seleccion` con `opcion`) | OK |
| HU-03 E1 nombre, público, precio, plazo y botón por paquete | `sitio-comercial` precios Inicio y Servicios | OK |
| HU-03 E2 valores = documento de precios aprobado | `qa-estatico`, `bindings.test`, fixture `precios-aprobados.json`; revisión manual de defaults plugin/tema (690, 590, 890, 2490, 2490, 4490, 7990, 11990, 5990, 1490, 349) | OK |
| HU-03 E3 sin aprobación no hay cifra provisional (0 = "A cotizar", nunca US$0) | `qa-1-3-0-rest` precio 0 | OK |
| HU-03 E4 el dueño cambia precio y plazo y cambian Inicio, Servicios y WhatsApp a la vez | `qa-1-3-0-rest` (2790 / "5-9 semanas") | OK |
| HU-03 E5 bloque de paquetes ≤120 palabras | `qa-1-3-0` topes (110) | OK |
| HU-04 E1 6 vivos con captura, sector y "Ver el sitio" | `sitio-comercial` portada 6 vivos con sector | OK |
| HU-04 E2 0 en desarrollo en la portada | `qa-1-3-0` portada sin CheckIn/SLS/Kelor | OK |
| HU-04 E3 bloque "En desarrollo" con rótulo en 3 modos y 320-1440 | `qa-1-3-0` portafolio 3 modos × 320/768/1440 | OK |
| HU-04 E4 nota "no implica respaldo" | `sitio-comercial` portada | OK |
| HU-04 E5 enlaces sin DNS/4xx/5xx/"Coming soon" el día de publicar | `ops-*.test` de `verificar-enlaces` (red simulada); verificación real pendiente del día de publicar (no se hicieron peticiones a sitios de terceros) | OK (unitario) / pendiente día de publicar |
| HU-04 E6 galería ≤90 palabras | `qa-1-3-0` topes (61) | OK |
| HU-05 E1 pausa por hover, foco y botón ≥44×44 con `aria-pressed` | `sitio-comercial` franja | OK |
| HU-05 E2 con `reduce` lista estática sin botón | `sitio-comercial` + `qa-1-3-0` reduce ×6 páginas | OK |
| HU-05 E3 sin enfocables; copia `aria-hidden` + `inert`; cada tecnología una vez | `qa-1-3-0` franja + `sitio-comercial` | OK |
| HU-05 E4 WordPress una más; solo texto, 0 logos | `qa-1-3-0` franja (0 `img`/`svg`) | OK |
| HU-05 E5 sin logos de clientes | `qa-1-3-0` franja | OK |
| HU-06 E1 3 pasos y ≤40 palabras | `qa-1-3-0` HU-06 | OK |
| HU-06 E2 paso 2 no promete nada no aprobado ("Por escrito, con alcance y precio") | revisión de `portada-pasos.php` | OK |
| HU-07 E1 FAQ ≤5 preguntas cerradas, ≤40 palabras | `qa-1-3-0` HU-07 (18) | OK |
| HU-07 E2 respuesta de stack agnóstica | `qa-1-2-2-tecnologias.spec` | OK |
| HU-07 E3 pago/moneda solo con dato aprobado (la pregunta no se publica) | revisión: 5 preguntas, ninguna de pago | OK |
| HU-08 E1 CTA primario WhatsApp, mismo texto y destino en hero, paquetes y cierre | `sitio-comercial` cabecera/hero/cierre; cascada `qa-1-3-0-rest` | OK |
| HU-08 E1 último escalón de la cascada (/contratar/) | `qa-1-3-0-rest` (fallo esperado) | **FALLA** (DEF-QA-02, Baja) |
| HU-08 E2 cierre con agenda + WhatsApp + teléfono | `qa-1-3-0-rest` (agenda configurada) | OK |
| HU-08 E3 destinos desde Ajustes y 3 eventos distintos | `qa-1-3-0-rest` (`contacto_agenda`, `contacto_telefono`, `contacto_whatsapp`, sin datos personales) | OK |
| HU-08 E4 ≤1 enlace "Ver más" por sección | `qa-1-3-0` "Ver más" (fallo esperado) | **FALLA** (DEF-QA-01, Media) |
| HU-09 E1 Inicio ≤650 y 8 secciones | `sitio-comercial` + `qa-1-3-0` (347 / 8) | OK |
| HU-09 E2 Servicios ≤331 | `sitio-comercial` (271) | OK |
| HU-09 E3 precios, teléfono, SLA y CTA fuera de acordeones | `patterns.test` / `recipes.test` | OK |
| HU-09 E4 aviso de emergencias ≤1 por página | `qa-1-3-0` aviso | OK |
| HU-09 E5 la prueba falla si se superan los topes | `sitio-comercial` palabras (aserciones ≤650 / ≤331) | OK |
| HU-10 E1 aparición ≤500 ms, sin JS/IO todo visible | `sitio-comercial` M1; `sitio-comercial-1-3.test` | OK |
| HU-10 E2 mismo cambio de estado con puntero y con foco (enrutador, paquete, proyecto) | `qa-1-3-0-estados` | **FALLA** enrutador y paquete (DEF-QA-03, Media); proyecto OK |
| HU-10 E3 recorrido de captura solo con puntero fino y sin `reduce` | `sitio-comercial` recorrido y móvil estático | OK |
| HU-10 E4 cabecera compacta a >80 px sin mover contenido ni logo | `sitio-comercial` cabecera | OK |
| HU-10 E5/E6 transiciones de página y de modo (Could) | `qa-1-3-0` (`@view-transition` solo en `no-preference`, cabecera excluida; cambio de modo sin errores) | OK |
| HU-10 E7 `reduce`: sin animaciones, escalas ni scroll-linked en todas las páginas | `qa-1-3-0` reduce ×6 páginas | OK |
| HU-10 E8 ≤2 animaciones, H1/LCP/logo sin animar | `qa-1-3-0` (desplazando de 100 en 100 px: máx. 2 @keyframes en 1440 y 390) | OK (ver observación O-1) |
| HU-10 E9 sin contadores animados | `qa-1-3-0` texto limpio; revisión de patrones | OK |
| HU-11 E1 "Agencias" → /para-agencias/ 200 en escritorio y móvil | `sitio-comercial` menú; `estado-y-estructura` | OK |
| HU-11 E2 menú editable en wp-admin | Menú clásico (ubicación `cabecera`), no código | OK |
| HU-12 E1 0 menciones a los 6 retirados | `qa-1-3-0` ×6 páginas + `forbidden-strings.test` (tema, plugin, gen, recetas, manifest) | OK |
| HU-12 E2 verificador de enlaces | `ops-*.test` (red simulada) | OK (ver HU-04 E5) |
| HU-13 E1 todo editable desde wp-admin | `qa-1-3-0-rest` (precios, plazos, estado, sector, WhatsApp, agenda) | OK |
| HU-13 E2 sin plugin degrada sin errores | `plugin-core-sin-plugin.spec` (arranque C, puerto 9403) | OK |
| NF-01 WCAG 2.1 AA en 3 modos, con y sin `reduce` | `axe.spec` + `qa-1-3-0`/`sitio-comercial` axe con movimiento tras revelar (5 páginas × 3 modos) | OK (0 violaciones) |
| NF-02 JS ≤7 KB gzip | `budget.test` + `qa-1-3-0` medición en navegador | OK |
| NF-03 CSS ≤26 KB gzip | `budget.test` + `qa-1-3-0` medición en navegador | OK |
| NF-04 altura ≤6000 / ≤10000 px | `altura.spec` ×3 anchos × 3 modos (4543 / 9747) | OK |
| NF-05 sin CDN | `qa-1-3-0` 0 peticiones externas ×6 páginas + `qa-rediseno` | OK |
| NF-06 sin agentes de IA | `qa-1-3-0` + `forbidden-strings.test` | OK |
| NF-07 sin métricas, testimonios ni logos inventados | `qa-1-3-0` + `forbidden-strings.test` (la frase "aún no muestro testimonios" de Cómo trabajo es una aclaración, no un testimonio) | OK |
| NF-08 sin Yoast | `sin-yoast.test`, `migas.spec` (A con y sin Yoast) | OK |
| NF-09 CLS ≤0,1 y hero nunca oculto | `sitio-comercial` cabecera/M1 (H1 y captura con opacidad 1, 0 animaciones) | OK |
| NF-10 WordPress 7.2 | `wp72.spec` | OK |
| NF-11 regresión y blog intacto | 304 de integración originales + 416 unitarias | OK |

## Verificaciones específicas pedidas

- **Precios, plazos y leyenda:** valores por defecto de plugin y tema = `precios-aprobados.json` = tabla aprobada (formato `US$2,490`, `US$890/mes`, `US$5,990/ciclo`); leyenda "Precios en USD, sin impuestos" en Inicio y Servicios; 0 cifras literales en patrones (solo bindings y marcadores). WebSafe: `precio_websafe` (defecto 890) y gana el valor guardado (probado con 650); no existen "Operación Responsable", "Operación y mantenimiento" ni "Despliegue Embebido" en el texto renderizado de las 6 páginas.
- **Saneado del plugin:** REST rechaza -5, 12.5, 1234567 y texto con 400; `gad_estado` fuera del enum y `gad_sector` de 41 caracteres con 400; un sector con HTML se guarda como texto plano. El rechazo de `"1e3"` por el saneador se prueba en el arnés PHP unitario (vía `options.php`); por REST el núcleo lo normaliza a entero 1000 antes del saneador (comportamiento de WordPress, dentro del rango y sin riesgo).
- **Retirar un proyecto:** `gad_estado=retirado` quita la tarjeta de la galería (6 → 5), del collage y de /portafolio/; sin ningún vivo la banda desaparece y queda 7 secciones; todo restaurado al terminar.
- **Degradación sin plugin:** arranque C en verde (sin Fatal/Warning, con aviso en wp-admin).
- **Versiones coherentes:** `style.css` 1.3.0, `GAD_VERSION` 1.3.0, `readme.txt` (Stable tag 1.3.0 y changelog), `tools/theme/package.json` 1.3.0, plugin header 1.1.0, `VERSION` 1.1.0, `readme.txt` del plugin 1.1.0, README.md del repo 1.3.0 / 1.1.0.
- **`gen/v23/portafolio-otros.php`:** el archivo sigue existiendo, pero su línea 16 ya no contiene los 6 nombres retirados (solo la nota genérica "no implica que estas organizaciones respalden mi marca"); `paginas-a.mjs` solo usa ese párrafo. Es lo que prevé el ADR §2.3/H11 (borrar la línea, no el archivo). `forbidden.json` incluye el grupo `retirados`. Los nombres siguen en `drift-check.mjs`, sus tests y `fixtures/forbidden.json` (detectores, esperado) y en `tools/theme/mockups/capture*.mjs`, `tools/fde/` y el tema heredado `stitch_*` (fuera del ámbito del tema, del plugin y del zip).
- **Calidad Visual (DoD):** sitio de conversión; el ADR §3 descarta App Shell, Bento Grid de dashboard y gráficos (no hay métricas publicables, HU-10 E9). Iconografía Lucide vectorial coherente, tarjetas con tokens del MASTER, 0 texto crudo analítico. Los 5 estados aplican así: carga (imágenes con `width/height`, sin CLS), vacío (banda de proyectos y precio 0 degradan, probado), error (404 y sin plugin, probados), éxito (n/a, sin formularios), deshabilitado (n/a). Contraste de hover y foco ≥4,5:1 en 3 modos.

## Bugs encontrados

### DEF-QA-01 (Media): más de un enlace "Ver…" en la banda de paquetes (HU-08 E4)
- **Dónde:** `wp-content/themes/geboartdev/patterns/portada-paquetes.php:150` ("Ver detalle"), `:159` ("Ver todos los paquetes") y `wp-content/themes/geboartdev/parts/aviso-emergencias-corto.html:9` ("Ver SLA"), dentro de `#paquetes`.
- **Pasos:** abrir `/`, contar los enlaces "Ver…" de `#paquetes` que no son tarjetas.
- **Esperado:** ≤1 enlace "Ver más" o equivalente por sección. **Obtenido:** 3.
- **Sugerencia:** conservar "Ver todos los paquetes" y convertir "Ver detalle" y "Ver SLA" en texto sin enlace (el SLA ya está en Servicios; la presencia mensual se ve en la tabla). Test: `qa-1-3-0.spec.mjs` ("Inicio: cada seccion tiene como maximo 1 enlace…", hoy `test.fail`).

### DEF-QA-02 (Baja): CTA primario con `href=""` cuando WhatsApp y agenda están vacíos en un sitio http (ADR §5.2 "nunca vacío")
- **Dónde:** `wp-content/themes/geboartdev/inc/bindings.php:241`: `esc_url( $valor, array( 'https', 'tel', 'mailto' ) )` descarta el fallback `home_url('/contratar/')` si el sitio es http (Playground).
- **Pasos:** en Playground, guardar `whatsapp_enlace=""` y `agenda_url=""`; abrir `/` y leer el `href` del CTA de la cabecera.
- **Esperado:** `…/contratar/`. **Obtenido:** `href=""` (también hero y cierre).
- **Impacto:** en producción (https) no se manifiesta; sí en entornos http y en las pruebas. Sugerencia: permitir `http` solo cuando el valor sea `home_url()`, o devolver ruta relativa `/contratar/`. Test: `qa-1-3-0-rest.spec.mjs` (`test.fail`).

### DEF-QA-03 (Media): sin paridad puntero/foco en tarjetas (HU-10 E2)
- **Dónde:** `wp-content/themes/geboartdev/assets/css/blocks/group-comercial.css:24` (borde con `:hover` y `:has(:focus-visible)`) y `:46` (elevación solo con `:hover`); la tarjeta de paquete (`:28-32`) no tiene ninguna regla `:hover`/foco de borde.
- **Pasos:** a 1440 px con `no-preference`, comparar la tarjeta del enrutador y la de paquete en reposo, con `:hover` y con foco por Tab.
- **Esperado:** el mismo cambio visible (borde/elevación) con puntero y con foco. **Obtenido:** enrutador → hover cambia borde + elevación, foco solo borde; paquete → hover solo eleva, foco no cambia nada en la tarjeta (queda únicamente el anillo del botón interno). Tarjeta de proyecto: OK.
- **Sugerencia:** añadir `:has(:focus-visible)` a la regla de elevación (`:46`) y una regla de borde para `.is-style-tarjeta-paquete:is(:hover, :has(:focus-visible))`. Test: `qa-1-3-0-estados.spec.mjs` (`test.fail` en enrutador y paquete).

### Observaciones (no bloquean)
- **O-1:** con un recorrido de scroll de 100 px por paso se mide un máximo de 2 animaciones; con un salto brusco al final de la página se revelan a la vez `como-empezamos`, `preguntas` y `contacto-final` (3), y en 1 de 3 corridas se midieron 3 transiciones simultáneas al inicio (compactación de cabecera + 2 revelados). El ADR cuenta grupos escalonados como uno, pero no define las bandas simultáneas; riesgo bajo, sin riesgo WCAG (≤500 ms, desactivado con `reduce`).
- **O-2:** el margen de altura móvil es de 253 px (9747 de 10000); cualquier contenido añadido en 390 px lo agota.
- **O-3:** `qa-1-3-0.spec` y `sitio-comercial.spec` no cubren `view-transitions.spec` del ADR §7.2 como archivo propio; la cobertura Could se hizo de forma estática y funcional (sin medir ≤300 ms).
- **O-4:** `readme.txt` del tema repite dos veces la línea del changelog 1.1.0 (anterior a esta versión).
- **O-5:** el DocBlock de `bindings.php`, `render.php`, `collage/render.php`, funciones de `theme.js` y `ops/` (ADR §7 Q3) no se revisó ni se modificó (fuera del alcance de QA según rol).

## Valoración de las desviaciones declaradas

| # | Desviación | Valoración |
|---|---|---|
| 1 | Tabla de Servicios sin columna "Resultado" para cumplir ≤331 palabras | **Aceptable.** La UX S2 define 3 columnas (Paquete 50 % / Desde 22 % / Plazo 28 %); el "resultado" vive en las fichas. Servicios mide 271 palabras |
| 2 | `stack` y `LICENSE-simple-icons` del sprite no eliminados | **Aceptable (Baja).** `stack.svg` ya no está en `assets/icons/`; solo quedan el generador (`build-icons.mjs`), `stack-marcas.json` y `LICENSE-simple-icons.md`, y `readme.txt` aclara que no se incluye ningún logo. El ADR §3 pedía retirar también la licencia: recomendado como limpieza, no bloquea |
| 3 | Alturas por banda orientativas; solo el total es vinculante | **Aceptable.** El ADR §5.8 lo declara orientativo ("techo orientativo"); el total se mide en 3 anchos × 3 modos |
| 4 | Specs de ADR §7.2 consolidadas en `sitio-comercial.spec.mjs` | **Aceptable con reserva.** Cubren movimiento, franja, cabecera, precios, proyectos, eventos y contraste, pero con holguras (topes por banda ×1,6) y sin eventos de agenda/teléfono, estados de foco ni `view-transitions`; QA lo completó con 55 pruebas nuevas |

## Pendientes fuera de QA (dueño / día de publicar)

- Prueba de 5 s del hero (HU-01 E1, PA-4).
- `verificar-enlaces.mjs` real contra los 6 sitios y `drift-check` el día de publicar (G2); no se hicieron peticiones a sitios de terceros ni a producción.
- Confirmar en GA4 DebugView que llegan los 6 eventos.
- Guardar en Ajustes SEO 690 y SEM 590 y decidir el precio final de WebSafe (G1-A).

## Documentación

README.md del repo actualizado con `### 📦 Nuevas Capacidades y Cambios (sitio comercial y movimiento 1.3.0)` y `### 🔧 Referencia Técnica de Funciones y Hooks (sitio comercial y movimiento 1.3.0)`.

Procesos: Playground cerrado (solo `Stop-Process -Id` sobre PIDs propios) y puertos 9400-9406 libres.

## Re-QA vuelta 2 (2026-12-11)

**Veredicto final de la vuelta 2: RECHAZADO** por un único punto pendiente (DEF-QA-01). DEF-QA-02 y DEF-QA-03 quedan corregidos.

| Defecto | Estado | Evidencia |
|---|---|---|
| DEF-QA-01 (HU-08 E4) | **NO corregido** | `gen/home.mjs:70` y `gen/partes.mjs:18` solo cambian el rótulo ("Detalle de SEO y SEM", "Condiciones del SLA"); siguen siendo 3 enlaces secundarios en `#paquetes` junto a "Ver todos los paquetes". El renombrado evita mi regex "Ver…", no el criterio ("Ver más o equivalente"). Reescribí el test para contar todo enlace secundario sin importar el rótulo: falla con `paquetes: Detalle de SEO y SEM \| Condiciones del SLA \| Ver todos los paquetes` (3 > 1). Las demás bandas cumplen. Salida: dejar 1 enlace (convertir los otros dos en texto) o que el dueño acepte por escrito que los enlaces descriptivos no cuentan y se reformule el criterio |
| DEF-QA-02 | Corregido | `bindings.php`: el fallback `/contratar/` se escapa sin restringir protocolo; `qa-1-3-0-rest` pasa sin `test.fail` |
| DEF-QA-03 | Corregido | `group-comercial.css`: borde hover/foco en paquete y elevación con `:has(:focus-visible)`; `qa-1-3-0-estados` pasa en los 3 tipos sin `test.fail` |

**Las 4 pruebas que tenían `test.fail`:** 3 pasan (CTA /contratar/, paridad enrutador y paquete); la 4.ª ("Ver…" ≤1) pasaba solo por el renombrado y con el test endurecido vuelve a fallar.

**Investigaciones**
1. **Unitarias 416 → 415:** desapareció exactamente `sin valores literales de diseño fuera de theme.json: assets/icons/LICENSE-simple-icons.md` (test parametrizado por archivo, comparación de listas completas). Es legítimo: el archivo se eliminó; no hay pérdida de cobertura.
2. **Zip del tema "2505 → 2565 KB":** no hubo crecimiento. El archivo mide 2.564.845 bytes = 2505 KiB (el script `build-zip` imprime 2505); 2565 es el mismo valor en kB decimales. Límite 3 MB (3072 KiB) cumplido; lo mayor son 6 capturas WebP, `screenshot.png` y `og-default.png`.

**Suite completa (tema, plugin, integración):** `lint:php` 45 archivos 0 errores; unitarias 415/415; integración 359 de 359 ejecutadas en verde salvo (a) el test de "Ver…" endurecido y (b) dos specs que fallaron una vez por tiempo de arranque de Playground auxiliar (`qa-gad-url-extra`, `rollback`) y pasaron al repetirlas (2/2). Sin regresión: palabras (tests de topes estrictos), altura (`altura.spec` 1440/1280/390 en 3 modos; móvil sigue ≤10000), axe en 3 modos con y sin `reduce`, presupuestos y degradación sin plugin.

**Para APROBAR:** resolver DEF-QA-01 y repetir `qa-1-3-0.spec.mjs` (una prueba).

Procesos: sin Playground abierto y puertos 9400-9406 libres.

## Re-QA vuelta 3 (2026-12-11)

**Veredicto final: APROBADO.** DEF-QA-01, 02 y 03 quedan corregidos; no hay defectos abiertos.

- **DEF-QA-01:** "Detalle de SEO y SEM" (`gen/home.mjs:70`) y "Condiciones del SLA" (`gen/partes.mjs:18`) ya son texto plano. `qa-1-3-0.spec.mjs` sin modificar (43 pruebas, incluida la de enlaces secundarios por banda, ya sin `test.fail`) pasa en verde.
- **SLA en Servicios:** no se perdió ningún enlace necesario. Servicios conserva la sección `#sla` con su propia nota enlazada (`servicios-pagina.php:439`) y el enlace "Ver SLA" a /como-trabajo/#sla (`:577`); solo se quitó el enlace redundante del aviso corto.
- **Regresión rápida** (`qa-1-3-0`, `altura`, `axe` y `sitio-comercial`: 140 pruebas en verde, axe en 3 modos con y sin `reduce`): Inicio **345 palabras** en `main` (tope 650; hero 41, enrutador 35, paquetes 108, proyectos 61, pasos 39, FAQ 18, cierre 18); Servicios 271 (tope 331). Altura de Inicio: 4543 px a 1440, 4504 a 1280 y 9747 a 390 (tope 10000, margen 253 px, sin cambio).
- **Zip regenerado** (tema 2505 KiB, plugin 9 KB): contiene `patterns/portada-paquetes.php` y `parts/aviso-emergencias-corto.html` sin los dos enlaces ("Detalle de SEO y SEM" y "Condiciones del SLA" ya no son `<a>`).
- Unitarias y suite completa de la vuelta 2 siguen vigentes (415 unitarias; integración sin otros cambios). Playground cerrado y puertos 9400-9406 libres.

## Verificación correcciones del review (2026-12-11)

**Veredicto: APROBADO.** M1, m1, m2 y s3 verificados; sin regresión.

- **Suite completa:** `lint:php` 45 archivos 0 errores; unitarias 415/415; integración 376/376 en verde (incluye las 4 pruebas nuevas del dev). Añadí `tests/integration/qa-1-3-0-correcciones.spec.mjs` (13 pruebas, todas en verde): total de integración 389.
- **M1 (ADR 006 §2.4, garantía 2):** en los 3 modos, con `no-preference`, todo `.gad-entra` visible al cargar tiene opacidad 1, sin transform y sin animaciones desde el primer fotograma, y lo que está fuera de pantalla sigue ocultándose y revelándose por tiempo. Con `reduce` (3 modos, Inicio y Servicios): sin `gad-mov`, opacidad 1, sin transform, 0 animaciones y sin botón de pausa; no cambia nada.
- **m1 (garantía 5):** tras saltos bruscos (final, mitad, final) en 1440 y 390, modos oscuro y claro, el máximo es 2 @keyframes simultáneos y todo el contenido acaba visible.
- **m2, botón de pausa:** en 3 modos tiene nombre accesible "Pausar"/"Reanudar", `aria-pressed` que alterna, icono SVG `<use>` (`#i-pause` ↔ `#i-play`, `aria-hidden`, visible), 44×44 mínimo, foco visible (contorno ≥2 px), funciona con Enter y Espacio, pausa la animación y axe en la franja da 0 violaciones.
- **s3:** cubierto por los tests del dev sin fallos.
- **Regresión:** Inicio 345 palabras (tope 650), Servicios 271 (tope 331); altura 4543 / 4504 / 9747 px a 1440 / 1280 / 390 (iguales que antes); `theme.js` 4,5 KB gzip y JS total medido en navegador ≤7 KB (test `qa-1-3-0` en verde); axe en 3 modos con y sin `reduce` en verde.
- **Zip regenerado** (tema 2505 KiB): `theme.js` y `base.css` idénticos byte a byte a los del tema y con `gad-entra--inicial`.
- Procesos propios cerrados por PID; puertos 9400-9406 libres.

[[Proyectos/GeboArtDev/GeboArtDev]]
