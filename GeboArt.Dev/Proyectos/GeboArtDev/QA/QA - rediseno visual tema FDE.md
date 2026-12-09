---
tags: [GeboArtDev, qa]
fecha: 2026-12-08
version_tema: 1.1.0
veredicto: APROBADO (re-QA 2, revisión 3)
---
# QA - rediseño visual del tema FDE 1.1.0

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · [[ADR 003 - rediseno visual tema FDE]] · [[Implementacion - rediseno visual tema FDE]] · [[Implementacion - imagenes de proyectos]]

**Veredicto: RECHAZADO.** 1 Bloqueante, 3 Mayores, 9 Menores. El resto del rediseño cumple: la portada se lee por capítulos, con ancla visual en cada banda, y la honestidad del contenido está intacta. Vuelve al paso 5 (frontend-dev).

## 1. Ejecución real

`npm --prefix tools/theme run test:all` → EXIT 0, en frío:
- `lint:php`: 40 archivos, 0 errores (PHP 8.2.36).
- `build:zip`: `geboartdev.zip` de 1.456 KB.
- Unitarias + QA estático: 278 pass, 0 fail.
- Integración Playwright (Playground, WP latest): 142 pass, 0 fail, en 11,5 min. Incluye axe, altura, rollback, blog y proyectos.

Pruebas nuevas del QA: `tools/theme/tests/integration/qa-rediseno.spec.mjs`, 16 casos sobre lo que la suite del dev no cubría (§8.2 del ADR: contraste en degradado, movimiento, teclado, 320 px, tablas, honestidad). Resultado: 13 pass, **3 fail**, y los 3 son bugs reales (B-1, M-2, m-1). Mientras el dev no los corrija, `test:all` queda en rojo: es intencional.

No ejecutado por el QA: matriz WP 6.9 (se acepta el dato del dev, subconjunto de 52 en verde), NVDA manual y Lighthouse.

## 2. Criterios A-K

| Criterio | Evidencia | Resultado |
|---|---|---|
| A. Versión y compatibilidad | `style.css` 1.1.0 y `Requires at least: 6.9`, `readme.txt` igual, `GAD_VERSION` 1.1.0. Alias CSS de `banda`, `cinta`, `franja`, `franja-pasos` y `gad-lead` presentes en `group.css`, `list.css`, `columns.css` y `base.css`. WP 6.9: dato del dev, no re-ejecutado. Los alias solo están verificados en el CSS, no renderizados | OK (con reserva) |
| B. Altura de portada | 1440×900: **7.432 px** (límite 7.000) y 390×844: 11.128 px (límite 12.000). Diferencia entre modos 0 %. Bandas de escritorio sobre su techo: problema 777/700, fde 698/620, banda-oferta 1.296/980, banda-encaje 918/720, pilares 532/480. Móvil: banda-encaje 2.057/1.350 y proceso 680/650. Ningún H2 perdido (15 H2, 1 H1). Ver M-1 | FALLA |
| C. Revelado | 0 `wp:accordion` y 0 `wp:tabs`. Solo "Secretos y accesos" lleva `showContent`. Sin JS los `details` abren (prueba del dev). Con JS, Enter y Espacio abren y cierran, y 0 `[inert]` (mi prueba). Precio, SLA y CTA quedan fuera de `details`. El teléfono sí está dentro de 3 `details` (m-9), y además visible fuera | OK (con reserva) |
| D. Iconos y marcas | Sprite autoalojado (17 KB), trazo 1,5, 13 máscaras. Lucide 1.89.0 anotado en `readme.txt`. Licencias ISC y CC0 presentes. `stack-marcas.json`: los 9 logos son `solo-texto` (AWS incluido), con URL y fecha, y no se incluye ningún logo de marca | OK |
| E. Estilos y tokens | `theme-json`, `tokens-master` y `no-hardcoded` en verde: 21 tamaños, 11 espaciados, `padding` por presets. `estilos-bloque` en verde. Igualdad editor/front no verificada visualmente | OK |
| F. Accesibilidad | axe: 15 URL × 3 modos, `details` cerrados y abiertos, y móvil: 0 violaciones. Contraste sobre degradado, en los dos extremos y en 3 modos × 3 páginas: 0 fallos (mi prueba). Foco visible recorriendo con Tab en 3 modos: OK. Índice `nav` con nombre y `aria-current` por clic: OK. Carruseles de 390 px: enfocables y operables con flecha; en 1440 px, 0 con `tabindex`. **Falla** el reflow a 320 px (M-2). NVDA: pendiente | FALLA |
| G. Movimiento | `reduced-motion`: 0 animaciones en curso, 3 líneas de terminal con opacidad 1 y bandas en 1 (mi prueba). `topologia.js` no existe | OK |
| H. Rendimiento | `budget.test` en verde. Portada en navegador: 0 hosts externos, 0 Interactivity API, 0 jQuery (mi prueba). Lighthouse sin registrar (pendiente hasta G3) | OK |
| I. Contenido | `copy-v3`, `forbidden-strings` y precios 700/600/650 en verde. SEM "incluye US$150" coincide con el copy; teléfono +1 (849) 201-9391 y SLA (1 h, 4 h, mismo día hábil, 1 día hábil) coinciden. Un único aviso de emergencias, idéntico en todas sus apariciones | OK |
| J. Operación | `ops-drafts-actualizar` (13 pruebas con `fetch` simulado) en verde. No se ejecutó `--confirm`. `--restaurar` no se probó en Playground, solo con `fetch` simulado | OK (con reserva) |
| K. Documentación | README 1.1.0 y `readme.txt` presentes; DocBlocks en `inc/render.php`. Esta nota. El README no lo toco: el DoD pide la sección de capacidades al APROBAR | OK (README del QA pendiente) |

## 3. Hallazgos

### Bloqueante

**B-1. Tabla "Comparativa" de /forward-deployed-engineer/ rota a ≥ 1024 px (encabezado superpuesto sobre las filas).**
- Reproducir: abrir `/forward-deployed-engineer/` a 1440 px (cualquier modo) y hacer scroll hasta "Comparativa".
- Esperado: encabezado "Modelo | Qué entrega | Hasta dónde llega" encima de las filas.
- Obtenido: la fila de encabezado queda vacía y su texto cae 96 px más abajo, encima de "Freelance" y "Agencia". "Agencia" queda cortada y "Código" se lee "Códiao". El modo estrecho (390 px) sale bien.
- Causa: `assets/css/blocks/table.css:15`. `thead th { position: sticky; top: var(--…scroll-padding) }` sobre `.is-style-destacada`, dentro de un `figure` con su propio overflow.
- Evidencia: `tools/theme/screenshots/fde-oscuro-escritorio.png`, y mi prueba `qa-rediseno.spec.mjs` › "encabezado de tabla en su sitio": `{headTop:96, filaTop:61, textoSobreFilas:true}`.
- axe no lo detecta. Es el componente central de la página de la tesis FDE, y el dev lo dejó en su propia captura.

### Mayores

**M-1. Altura de escritorio sobre el límite vinculante y 5 bandas sobre su techo.**
- Medido: 7.432 px contra 7.000 (+6,2 %). Bandas: ver criterio B.
- La implementación declara 7.486; la medida real es 7.432.
- `altura.spec.mjs` mide a 1280×800 (el ADR pide 1440×900) y registra los techos por banda sin exigirlos.
- El tope de 7.500 lo aceptó el orquestador, no el dueño: requiere su decisión explícita (palanca L2-L4) o corrección.

**M-2. Scroll horizontal a 320 px (WCAG 1.4.10 Reflow, AA).**
- Reproducir: viewport 320 px en `/` (324 px de ancho), `/servicios/` (341), `/contratar/`, `/como-trabajo/` y `/para-agencias/` (324).
- Esperado: sin scroll horizontal. Obtenido: el botón del teléfono "+1 (849) 201-9391" del aviso de emergencias mide 208 px y termina en x=324 (en Servicios, 341).
- Evidencia: mi prueba "sin texto cortado ni desborde horizontal…". La suite del dev prueba 360/390/…, no 320 (el ADR §8.2 lo exige).

**M-3. Las tarjetas de proyecto no enlazan al sitio.**
- Reproducir: `/` (banda de proyectos) y `/portafolio/`.
- Esperado (ADR §2.7, §5.4 y §8.2): botón "Ver el sitio ↗" ligado a `gad_url`. Obtenido: ninguna tarjeta lo tiene; el botón solo existe en la plantilla del editor del CPT (`inc/cpt-proyecto.php:53`). El visitante no puede comprobar lo que dice "Qué puedes verificar".
- Además, las 2 fichas con texto de `FICHA` dicen "puedes revisarlo en /portafolio/", y eso se lee dentro de /portafolio/.
- No hay prueba del dev para T0-c en `proyectos.spec.mjs`.

### Menores

| # | Hallazgo | Evidencia |
|---|---|---|
| m-1 | El carrusel de proyectos de la portada es un `<ul>` sin `role="region"` (ADR §5.2). Tiene `tabindex` y `aria-label`, pero se anuncia como lista | Mi prueba de carruseles; los otros 6 sí llevan `region` |
| m-2 | Hero: la terminal ilustrativa mide 225 px, va arriba a la derecha y deja vacía la mitad derecha (3 modos). En móvil no ocupa el ancho | `portada-*-escritorio.png`, `portada-*-movil.png` |
| m-3 | Ritmo vertical comprimido por la palanca L1. Los subtítulos tocan el contenido (~10 px). Casos: "Lo que hago…" → tarjetas, la frase "Un freelance entrega código…" sobre las tarjetas FDE, "+10 años" pegado a las tarjetas, "Alcance por escrito" pegado al H1 | Capturas de portada (oscuro y claro) y Servicios |
| m-4 | Tarjetas de proyecto en portada: el marco recorta la maqueta a una franja de unos 140 px (solo se ve la cabecera del sitio). La 3.ª tarjeta es más corta. En /portafolio/, Kelor queda sola en la última fila. El pie "Interfaz ilustrativa" tapa parte de la maqueta | `real_proyectos` y `portafolio-oscuro-escritorio.png` |
| m-5 | Las capturas de `capturas.spec` son engañosas: salen de página completa sin scroll y muestran los marcos de proyecto vacíos (rejilla). En navegación real las 3 imágenes cargan (verificado) | Mi prueba de imágenes (0 sin cargar, 0 deformadas, 0 marcos vacíos) |
| m-6 | Servicios repite texto dentro de la tarjeta: "Precio fijo…" dos veces, y "Resultado" repite el subtítulo. El aviso de emergencias se comprime en la columna estrecha (9 líneas) | `servicios-oscuro-escritorio.png` |
| m-7 | Índice de FDE: "Preguntas" (última sección) nunca queda con `aria-current`; tras el clic sigue "Responsabilidad" (la página no alcanza el rootMargin) | Mi prueba de índice |
| m-8 | Pie: la columna "Servicios" mezcla enlaces de 1 y 2 líneas y quedan desalineados. "¿Es para ti?": las dos tarjetas quedan desalineadas ~10 px | Capturas de portada |
| m-9 | El teléfono aparece dentro de 3 `details` (FAQ de emergencia en portada y Cómo trabajo, y "Si no contesto…"), contra la letra del criterio C. El copy v3 lo incluye y el teléfono sigue visible fuera. Pide aclarar el criterio | Análisis de `patterns/*.php` |

Pendiente del dev (ya declarado): blog sin el motivo "/<>" en tarjetas sin imagen.

## 4. Revisión visual (capturas, a tamaño completo y por tramos)

Revisadas la portada en los 3 modos (escritorio y móvil), Servicios, FDE y portafolio. Cumple:
- ¿Es escaneable? **Sí**. La portada pasa de un muro de texto a 10 bandas con fondo alterno. Cada banda tiene H2 grande, un ancla visual y un componente propio:
  - terminal;
  - 5 tarjetas con icono;
  - cifra "45 %";
  - pull-quote de marca;
  - 4 tarjetas de definición;
  - 3 pilares;
  - 4 paquetes;
  - 3 precios en grande;
  - línea de tiempo de 5 pasos;
  - marcos de proyecto;
  - 6 compromisos;
  - 2 columnas "es para ti";
  - FAQ en 2 columnas;
  - banda de marca final.
- Iconografía Lucide coherente. El detalle largo queda tras "Ver más". El diagnóstico "mucho texto, poco atractivo" queda resuelto en la portada.
- Servicios y FDE siguen más densos (con índice lateral y tabla). Servicios repite texto (m-6).
- Sin solapes salvo B-1. Sin texto cortado salvo B-1. Sin imágenes deformadas ni marcos vacíos en uso real.
- El contraste del degradado de marca y del naranja es correcto en los 3 modos.
- Las visualizaciones son HTML/CSS: el ADR decidió no usar librería de gráficos porque no hay métricas publicables, y eso es coherente.

## 5. Honestidad del contenido (toda la superficie renderizada, 15 URL)

- Maquetas: los 5 ilustrativos (CheckIn ×2, SLS ×2, Kelor) llevan el pie "Interfaz ilustrativa del proyecto en desarrollo"; las capturas reales no. Escenarios y terminal con "Ejemplo ilustrativo". **OK**
- 0 testimonios, 0 clientes y 0 cifras inventadas. La única frase sobre el tema es "Aún no muestro testimonios". Las cifras son las aprobadas: 45 % (Veracode, con fuente y límite), +10 años, precios y SLA. **OK**
- 0 menciones a agentes de IA, ChatGPT, Copilot o Claude. **OK**
- Precios US$700/600/650 con importes coincidentes en los botones de WhatsApp (prueba del dev), SEM con US$150 de pauta, SLA y teléfono idénticos al copy v3. **OK**
- Retirados (PwnedDRSecurity, TeteCreativa, KOMFORK, Llanesarias, ContactAmerica, RogalConstruction): 0 apariciones en el HTML de las 15 URL ni en el tema. Solo quedan en archivos de herramientas (`gen/v23/portafolio-otros.php`, que ya no se usa salvo su párrafo de aviso, y pruebas/capturas): sin salida al sitio. **OK**

## 6. Accesibilidad: teclado, foco y movimiento

- Acordeones (`details`): Enter y Espacio abren y cierran, con foco visible y sin `inert`. OK
- Carruseles: región con nombre y `tabindex=0` en 390 px. La flecha derecha desplaza, con foco visible. En 1440 px no hay parada de Tab de más. m-1 es la excepción de rol.
- Foco visible: 18 paradas de Tab × 3 modos sin elemento sin anillo. OK
- Reduced motion: 0 animaciones en curso. OK
- Pendientes: NVDA (portada, Servicios, Cómo trabajo) y Lighthouse.

## 7. Verificación por criterio Gherkin

| Criterio | Test asociado | Resultado |
|---|---|---|
| B (altura) | `qa-rediseno` › altura real (7.500 aceptado) + `altura.spec` | FALLA contra 7.000 |
| C (revelado y teclado) | `qa-rediseno` › details Enter/Espacio; `estado-y-estructura` › sin JS | OK |
| D (iconos y marcas) | `iconos.test`, `qa-estatico` | OK |
| F (AA, foco, índice, contraste degradado, reflow) | `axe.spec`, `qa-rediseno` (3 casos) | FALLA (reflow 320 px) |
| G (movimiento) | `qa-rediseno` › reduced motion | OK |
| H (peticiones) | `qa-rediseno` › 0 externos | OK |
| I (honestidad) | `qa-rediseno` › 3 casos de contenido + `copy-v3` + `forbidden-strings` | OK |
| Tabla FDE (visual) | `qa-rediseno` › tablas | FALLA (B-1) |
| Ficha de proyecto con enlace (§8.2) | sin test del dev | FALLA (M-3) |

## 8. Veredicto

**RECHAZADO.** Correcciones para volver a QA:
1. **B-1** (Bloqueante): arreglar el encabezado de tabla (`table.css:15`).
2. **M-2:** que el botón del teléfono no desborde a 320 px.
3. **M-3:** añadir el botón "Ver el sitio" a las tarjetas, y quitar "/portafolio/" del texto de la ficha.
4. **M-1:** corregir la altura, o que el dueño acepte 7.432 px; en ambos casos, medir `altura.spec` a 1440×900.
5. **m-1** (de paso): `role="region"` en el carrusel de proyectos.

Con B-1, M-2, m-1 y la tabla corregidos, mi `qa-rediseno.spec.mjs` pasa a verde. Al APROBAR, el QA añadirá al README las secciones "Nuevas Capacidades y Cambios (rediseño visual)" y "Referencia Técnica de Funciones y Hooks".

Playground no queda en ejecución (el runner de Playwright lo cierra al terminar y no hay procesos escuchando en 9400).

## 9. Re-QA de la revisión 2 (2026-12-09)

**Veredicto re-QA: RECHAZADO.** B-1, M-1, M-2 y M-3 quedan corregidos. Aparece 1 regresión Bloqueante nueva (N-1) por el recorte de las imágenes.

**Pruebas.** `test:all` completo una vez: 278 unitarias en verde y 164 de integración. 161 pasaron de inmediato. Los otros 3 (axe del blog en modo medio y 2 capturas) fallaron por timeout porque el equipo estuvo suspendido unas 8,7 h (el reloj de esa ejecución marca 9,0 h). Los reejecuté solos y pasan: 164/164. Mis 16 casos de `qa-rediseno.spec.mjs` pasan, sin debilitar. Añadí 1 caso (`pie de maquetas visible`), que falla por N-1.

| Hallazgo | Estado | Evidencia |
|---|---|---|
| B-1 tabla FDE | Corregido | `position: static`; `thead` termina en y=1334 y la primera fila empieza en 1334. Prueba "tablas" en verde. Captura `fde-oscuro-escritorio.png`: encabezado "Modelo / Qué entrega / Hasta dónde llega" sobre las filas, sin superposición |
| M-1 altura | Corregido contra el tope de 7.500 (Decisión punto 15, Enmienda 1) | Escritorio 1440: 7.470 px; móvil 390: 11.138 px (≤ 12.000) |
| M-2 reflow 320 px | Corregido | Prueba de desborde a 320/390/768/1440 en 7 páginas, en verde: 0 scroll horizontal |
| M-3 "Ver el sitio" | Corregido | Portafolio: 6 enlaces https `target=_blank` con `aria-label` ("Ver el sitio de X (se abre en otra pestaña)"). Las 3 maquetas sin URL no pintan botón. Portada: 1 (OftalmologiaRD). Ya no dice "/portafolio/" |
| m-1 | Corregido | Prueba de carruseles en verde (todos con `role="region"`) |
| m-2, m-4, m-5, m-6 | Corregidos | m-4: portafolio de 9 tarjetas en 3 columnas, sin huérfana. m-2: terminal a ancho de columna |
| m-3, m-7, m-8 | Documentados por el dev, aceptados como Menores | — |
| m-9 | Cerrado con el criterio nuevo | Teléfono visible fuera de `details`: 2 apariciones en portada, 3 en Servicios, 3 en Contratar, 3 en Cómo trabajo, 1 en Portafolio. Precio visible fuera (4 en portada y 4 en Servicios) |

### Regresión nueva

**N-1 (Bloqueante). El pie "Interfaz ilustrativa del proyecto en desarrollo" queda recortado y no se ve en las 3 maquetas.**
- Reproducir: `/portafolio/` (1440 y 390 px) y `/` a 1440 px.
- Esperado: pie visible sobre CheckIn, Smart Logic Solutions y Kelor, que son interfaces ilustrativas (honestidad del contenido; ADR §11 I).
- Obtenido: el `figcaption.gad-pie-ilustrativa` está en el DOM (23 px), pero el marco con `overflow:hidden` lo recorta tras el cambio a 8/3 en portada y la rejilla de 3 columnas en portafolio. En `portafolio-oscuro-escritorio.png` y `portada-oscuro-escritorio.png` no se ve ningún pie. En la ronda 1 sí se veía.
- Por qué pasó desapercibido: mi prueba de la ronda 1 y la del dev leen el texto del DOM. Es mi fallo de cobertura, ya corregido: el caso nuevo exige que el pie quede dentro del marco visible. Falla ahora.
- Arreglo: mover el pie fuera del marco recortado, bajo la imagen, o dejar espacio dentro de él.

### Revisión visual de las capturas regeneradas
- Portada oscuro 1440 y FDE: bandas ordenadas, tarjetas de proyecto con "Ver el sitio" en OftalmologiaRD, tabla correcta. La 3.ª tarjeta sigue algo más corta (Menor).
- Portafolio: rejilla de 3 columnas pareja, con "Ver el sitio" en las 6 publicadas. Sin pie en las 3 maquetas (N-1).
- Móvil claro: revisado el recorte; no hay solapes ni desbordes nuevos.

### Archivos `_alt.mjs` y `_k.mjs`
No son míos. Los creó el dev (20:08 del 2026-12-08): son scripts de medición de altura. Pido que los borre él. Tampoco los borré yo: mi intento de eliminarlos fue denegado y no lo reintento.

### Veredicto de la re-QA
**RECHAZADO** hasta corregir N-1. Con N-1 en verde (mi caso nuevo), la revisión pasa a APROBADO; entonces el QA añade al README "Nuevas Capacidades y Cambios (rediseño visual)" y la tabla "Referencia Técnica de Funciones y Hooks". Playground no queda en ejecución: Playwright lo cierra al terminar y no hay procesos escuchando en 9400.

## 10. Re-QA 2 (revisión 3, 2026-12-09)

**Veredicto final: APROBADO.** N-1 corregido y B-1, M-1, M-2 y M-3 siguen cerrados. 0 Bloqueantes, 0 Mayores abiertos.

- **`test:all` completo una vez:** 286 unitarias en verde y 166 de integración (165 + mi caso del pie, que se verificó aparte tras endurecerlo). Cero fallos reales. Duración 16 min.
- **N-1:** el pie "Interfaz ilustrativa del proyecto en desarrollo" va ahora bajo la imagen, dentro de la tarjeta. Endurecí mi caso: 3 modos × 320/390/1024/1440 px × portada y portafolio. Mide que el texto quepa en su caja, que ningún ancestro con overflow lo recorte, que esté dentro del viewport (los carruseles se desplazan antes de medir) y que haya 3 pies en el portafolio. Pasa. Se ve en `portafolio-oscuro-escritorio.png` (CheckIn y SLS; Kelor en su fila) y en `portada-oscuro-escritorio.png`.
- **Sin reaperturas:** mis casos de tabla (B-1), alturas ≤ 7.500 en escritorio y 12.000 en móvil (M-1), desborde a 320 px (M-2), carruseles con región, contraste en degradado, foco y reduced-motion pasan. "Ver el sitio" sigue visible en OftalmologiaRD (portada) y en las 6 publicadas (portafolio) (M-3).
- **Ojo:** portada y portafolio regenerados, 3 columnas parejas, sin solapes ni recortes. La alineación vertical de las tarjetas sigue algo irregular (Menor, ya documentado).
- **Pendientes que no bloquean:** NVDA manual, Lighthouse y la matriz WP 6.9 (se acepta el dato del dev). Para 1.1.1, los m1 y m6 del dev.
- **README:** actualizado con "Nuevas Capacidades y Cambios (rediseño visual 1.1.0)" y la tabla "Referencia Técnica de Funciones y Hooks".
- `_alt.mjs` y `_k.mjs` siguen siendo del dev. Playground no queda en ejecución (nada escucha en 9400).

[[Proyectos/GeboArtDev/GeboArtDev]]
