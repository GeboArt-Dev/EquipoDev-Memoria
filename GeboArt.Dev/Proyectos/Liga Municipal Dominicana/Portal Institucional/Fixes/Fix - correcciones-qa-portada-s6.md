---
tags: [portal-institucional-lmd, fix]
fecha: 2026-11-23
rol: frontend-dev
commits: [22fb4ae, e21e51b, d915695, 8f87fa9, 10e618c, 683ec9a, 7688f37, cd03727, a962ea1]
---
# Fix - correcciones del QA de la portada y del Sprint 6

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · QA: [[QA - restaurar-diseno-original-portada-y-sprints-5-6]] · Fix previo: [[Fix - restaurar-diseno-original-portada]] · Spec: [[Spec - cabecera-pie-migas-y-herramientas]] · ADR: [[ADR 005 - cabecera-pie-migas-y-herramientas]]

Todo lo validado es WordPress local (lmd.local, Local en ejecución en :10011), no producción. Se siguió sobre el código actual de `Development` (decisión de la CEO: no restaurar 82ac2bd).

## Estado por defecto
| # | Estado | Causa | Solución | Evidencia |
|---|---|---|---|---|
| D-1 | Corregido | `.lmd-home-portal` redefinía `--lmd-link` y `--lmd-action-primary` en el propio elemento (gana al valor heredado de `html[data-lmd-contrast]`) y `home-original.css` usaba primitivas fijas (`--lmd-color-surface`, `ink`, `muted`...) y `--lmd-orig-*` | Esas dos variables solo bajo `html:not([data-lmd-contrast="alto"])`; `tokens.css` redefine en alto contraste cada `--lmd-orig-*` y añade `--lmd-orig-navy-text` y `red-text`; el CSS usa tokens semánticos; reglas propias de alto contraste (bordes blancos, fondos negros, naranja `#ffba00`); el contenedor hereda `--lmd-text` (el "Noticia 1 de 3" salía a 1,23:1) | `medir-portada-cdp.js contraste`: 78 textos a 320/768/1280 px, 0 bajo 4,5:1, sin desborde; capturas a 3 anchos; `test-alto-contraste.js` 14/14 |
| D-2 | Corregido (con desviación) | El script oficial pinneado inserta en su shadow DOM `<link>` de Google Fonts y 3 `<img>` de `raw.githubusercontent.com/.../master` | `official-header-guard.js` (dependencia previa, `defer`) envuelve `ShadowRoot.appendChild` solo para `official-header`: retira los `<link>` de Google y reescribe los iconos a `assets/icons/official-header/` antes de insertar (el contenido de un `<template>` es inerte, no hay petición). El script oficial y su SRI no se tocan | CDP con caché y cookies limpias: 48 peticiones, 0 a Google ni a raw.githubusercontent.com; único host externo `cdn.jsdelivr.net`; `test-sin-terceros.js` 47/47 (simulación del guard) |
| D-3 | Corregido (parcial, ver límites) | HU-20.2 estaba a medias: `custom-logo` de 130 px, buscador 277, menú 44, sin botón de menú móvil, sin acordeones, `href="#"` en el hijo, en los parciales del padre y en el navwalker (padre sin destino) | Enlace único `lmd-brand` (logo <= 40 px + nombre), menú 56 y buscador 246x40 desde 1024 px, botón de menú 42x44 con `aria-expanded` y `aria-controls`, Escape y retorno de foco; `<button>` para ▦ y padres sin destino (navwalker); `header.js`; acordeones del pie bajo 1024 px; submenú de escritorio visible (antes lo recortaba `overflow`) | CDP: logo 40 px, buscador 246x40, menú 56 a 1280; botón 42x44 a 320; 0 `href="#"`; Escape devuelve el foco; `test-cabecera-pie.js` 22/22; casos PHP `D-3` |
| D-4 | Corregido | `overflow-x:auto` mostraba la barra; el estado final solo dependía del IntersectionObserver | `scrollbar-width:none`; listener de scroll marca la última noticia; estilo visual del botón deshabilitado | CDP: sin barra (altura 0), Siguiente `aria-disabled=true` en 3 de 3 por clic y por scroll manual |
| D-5 | Corregido | Rejilla 5/7 fija con la columna SIG vacía | Clase `lmd-territorio__grid--sin-sig`: el panel ocupa el ancho en dos columnas internas (encabezado y texto / formulario) | Captura a 1280 |
| D-6 | Corregido | `lmd_home_clear_cache` solo en `save_post`; un `update_post_meta` posterior de `lmd_lugar` no invalidaba | Hooks `added_post_meta`, `updated_post_meta` y `deleted_post_meta` solo para `lmd_lugar` | Caso `D-6` (falla sin el fix, pasa con él); otras claves no invalidan |
| D-7 | Observación | Estado del sitio local (estilo carrusel, autoplay, categoría 552, `texto_hero`) | Sin cambio de código; no se modificaron las opciones | - |

## Decisiones e interpretaciones de HU-20.2 (puntos ambiguos, se eligió lo mínimo)
- Nombre visible junto al logo desde 640 px (el logo provisional lleva el nombre a un tamaño ilegible a 40 px); bajo 640 px queda el texto accesible oculto.
- Móvil = menos de 1024 px (ADR 005 §2.8 para acordeones; el menú sigue el mismo corte). El tramo 768-1023 pasa de menú en varias filas a menú plegable.
- Se mantiene Bootstrap JS en los desplegables (▦ y submenús) hasta EP-35; el ADR 005 pedía retirarlo. Desviación del ADR, ya prevista como transitoria.
- Los títulos del pie siguen "CONTÁCTENOS", "BÚSQUENOS" e "INFÓRMESE" (P-UX7 abierta); la Spec dice "Contáctanos", "Búscanos" e "Infórmate". Pasan a `<h2>`.
- Un ítem de menú sin destino real ('' o '#', p. ej. "Sobre Nosotros" en la BD local) se imprime como `<button>` si tiene hijos y como `<a>` sin `href` si no.
- Se aplicó el mismo cambio de botones a `header-light.php` y `header-dark.php` del padre (fallback del tema sin hijo). `card-simple.php` conserva un `href="#"` en una plantilla de demostración sin uso.

## Segunda ronda (re-QA [[QA - reverificacion-correcciones-portada-s6]])
| # | Estado | Causa | Solución | Evidencia |
|---|---|---|---|---|
| D-8 | Corregido | `.lmd-brand__nombre` usaba `--lmd-link`, naranja `#ffba00` en alto contraste sobre la cabecera blanca (1,71:1) | En alto contraste el nombre y el foco de la cabecera son `#000000` (21:1), porque las reglas heredadas con `!important` mantienen la cabecera clara; borde del buscador `#6a86a3` (3,78:1; antes 2,14:1) y 2 px negro en alto contraste | `medir-portada-cdp.js contraste` recorre todos los textos de la página (cabecera, portada y pie, 35/36/48 a 320/768/1280) en normal y alto contraste: 0 bajo 4,5:1; borde medido 3,78:1 |
| D-9 | Corregido | Márgenes de escritorio (14 y 30 px) y relleno del botón ▦ sumaban 8,5 px de más a 320 px | Bajo 428 px se anulan esos márgenes y el relleno (`gap` 4 px) | `cabecera`: botón 42x44 con derecha 290 de 305 px, sin desborde (`reflujo` 305/305) |
| D-10 | Corregido | `inc/shortcodes.php` emitía `href="#"` en "Descargar" y "Visualizar" sin PDF | Los dos enlaces solo se imprimen si hay PDF | Caso de `test-cabecera-pie.js`; `git grep 'href="#"'` solo da `card-simple.php:90` |
| O-1 / O-2 | Atendidas | Borde del buscador y medición limitada a la portada | Ver D-8; el selector del contraste pasó a toda la página | - |

`card-simple.php:90` es una plantilla de demostración (los bloques están entre comentarios) que ningún archivo incluye: se deja y se declara. La Spec pide 0 `href="#"` en el sitio servido, y eso se cumple.

Pruebas de esta ronda: runner PHP 164 casos y 1907 aserciones, 0 fallos; 14 suites node con salida 0 (`test-cabecera-pie` 27/27); `medir-reflujo.js` sin desborde en `/` y `/noticias/`; `medir-portada-cdp.js red`, `contraste` y `cabecera` en verde. Sin siembra en esta ronda (la anterior se había retirado: `wp_posts` 4811). Límite: el contraste se mide sobre texto y el borde del buscador; el resto de bordes decorativos no.

## Tercera ronda (revisión de código, 4 Importantes autorizados por la CEO)
| # | Estado | Solución | Evidencia |
|---|---|---|---|
| Imp. 1 `page_view` | Corregido (cd03727) | `consent.js` expone `window.gtag` (solo función local antes del consentimiento) y `medicion.js` envía `gtag('event','page_view',...)`; sin consentimiento no hay gtag.js ni envío | `test-medicion.js` falla sin el fix (elemento empujado = Array) y pasa con él; `test-consentimiento.js` exige `window.gtag` |
| Imp. 2 submenú | Corregido (a962ea1) | El navwalker emite el enlace más `<button class="lmd-submenu-toggle" aria-expanded aria-controls="submenu-{ID}">` para padres con URL e hijos; el submenú de nivel 0 lleva `id="submenu-{ID}"`; `header.js` alterna con Enter/Espacio, Escape cierra y devuelve el foco (también descarta el submenú de escritorio por hover y focus-within); el padre sin destino también declara `aria-controls`; el submenú conserva fondo claro en alto contraste | Menú temporal sembrado en Local (padre con enlace y 2 hijos): 320/768/1280, Enter, Espacio y Escape correctos; botón de 44x44 bajo 1024 px y 28x44 en escritorio; sin desborde; 0 textos bajo 4,5:1 en normal y alto contraste (47/48/52 textos); siembra retirada: `wp_posts` 4811, 0 `_qa_tmp`; casos PHP y `test-cabecera-pie.js` 31/31 |
| Imp. 3 colores ADR 003 | Registrado | Decisión y enmienda fechada del ADR 003 | [[Decision - Restaurar diseno original portada 2026-11-23]] y sección "Enmiendas" del ADR |
| Imp. 4 registros | Registrado | [[Sprint 5 - Registro de Implementacion]] y [[Sprint 6 - Registro de Implementacion]] | Enlazados en Inicio |

Nota de entorno: al cerrar la ronda el árbol de trabajo estaba en otra rama (`test-9e63795...`, HEAD desprendido en 98f463c, con un stash de GitHub Desktop) cambiada por otro proceso; no se tocó. Las pruebas finales de esta ronda se ejecutaron en `Development` antes del cambio (HEAD a962ea1: runner PHP 164 casos y 1911 aserciones, 0 fallos; 15 suites node con salida 0; `medir-reflujo.js` y `medir-portada-cdp.js` red, contraste y cabecera sin fallos).

## Desviaciones nuevas
| # | Desviación | Razón |
|---|---|---|
| N-1 | Guard que intercepta `ShadowRoot.appendChild` en lugar de autoalojar o modificar el script oficial | Menor alcance: conserva el script pinneado y su SRI. Cargar la franja tras el consentimiento la retiraría de la primera visita (A2) |
| N-2 | 3 SVG de iconos copiados de `ogticrd/official-header` (commit pinneado) al tema; el repositorio no declara licencia | Son los mismos activos que ya servía la OGTIC; riesgo bajo, pero conviene la conformidad de la OGTIC. `dominican-flag.svg` pesa 200 KB |
| N-3 | Bootstrap JS se mantiene en cabecera | Transitorio hasta EP-35 |

## Desviaciones menores no documentadas del fix de restauración (reconciliación)
El Fix previo listaba D-1 a D-10 (10); el encargo decía 8 y el QA observó 3 más, por lo que el total es **10 + 3 = 13**. Las 3 nuevas (numeración propia, no confundir con D-1..D-7 del QA):
| # | Original | Nuevo | Razón |
|---|---|---|---|
| D-11 | Radio del panel del directorio 14 px (medido en 82ac2bd) | 16 px | Se tomó el valor de la tarjeta contenedora; diferencia visual mínima |
| D-12 | "Servicios Clave a Municipios" | "Servicios clave a municipios" | Criterio editorial de oración usado en el resto del portal |
| D-13 | Título de sección 28 px a 768 px | 32 px a 768 px | Escala por breakpoints (24/28/32) |

## Pruebas y validación (entorno local, PHP 8.4.28, MySQL 8.0.35 de Local)
- `php -l` sin errores en todos los PHP modificados. Runner PHP: 164 casos, 1905 aserciones, 0 fallos (antes 160/1877). El archivo de QA `z-zqa-sprint6-limites.php` es válido y se incorporó con ese nombre.
- Node: test-alto-contraste 14/14, test-cabecera-pie 22/22, test-sin-terceros 47/47, activos-portada 62/62, frontera 98/98, integridad 18/18, seguridad 13/13, terceros-fijados 27/27, y barra, consentimiento, directory-503 y los 3 de `tests/` con salida 0.
- `medir-reflujo.js` en `/` y `/noticias/`: 320/768/1280 sin desplazamiento horizontal, centrado a 1280. Nuevo `medir-portada-cdp.js [red|contraste|cabecera]`.
- Siembra temporal (4 servicios y 4 noticias con `_qa_tmp`) retirada: `wp_posts` 4811 igual al inicial, 0 metadatos `_qa_tmp`. No se levantó mysqld ni PHP propios (Local en :10011); sin procesos huérfanos; perfiles temporales de Chrome borrados.

## Límites
Solo Chrome headless; sin lectores de pantalla ni otros navegadores; el alto contraste se midió en texto (bordes e iconos por cálculo); el foco no tapado con cabecera fija (WCAG 2.4.11) y el panel de enlaces de interés con 3 secciones (HU-20.3) quedan fuera; no se validó en producción. El pie sigue sin la sección Conócenos sin menú asignado y sin nombres A2 definitivos (P-UX7).
