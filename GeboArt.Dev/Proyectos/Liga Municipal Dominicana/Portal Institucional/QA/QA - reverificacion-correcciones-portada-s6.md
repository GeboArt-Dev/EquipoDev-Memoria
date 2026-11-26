---
tags: [portal-institucional-lmd, qa]
fecha: 2026-11-23
alcance: re-verificación de 22fb4ae, e21e51b, d915695, 8f87fa9, 10e618c (más 0b260eb y 78e0b92)
---
# QA - re-verificación de las correcciones de la portada y del Sprint 6

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · QA previo: [[QA - restaurar-diseno-original-portada-y-sprints-5-6]] · Fix: [[Fix - correcciones-qa-portada-s6]] · Spec: [[Spec - cabecera-pie-migas-y-herramientas]], [[Spec - activos-base-y-portada-d4]], [[Spec - medicion-ga4-y-consentimiento]]

Todo es WordPress local (lmd.local, Local en :10011, HTTP 200), NO producción. Rama `Development`, HEAD 10e618c. Sin commits, push ni cambios de código de producción. Verificación con CDP propio (no el del dev) y siembra temporal.

## Veredicto: **RECHAZADO en la primera ronda; APROBADO en la segunda (ver "Segunda ronda")**
D-1, D-2, D-4, D-5 y D-6 quedan corregidos y D-3 casi. Pero la propia corrección de D-3 introduce dos regresiones observables en la portada: el nombre "Liga Municipal Dominicana" de la cabecera sale en naranja `#ffba00` sobre blanco (1,71:1) en alto contraste, y a 320 px el botón de menú se sale 8,5 px del viewport. Son arreglos pequeños; después, re-QA acotado.

## 1. Defecto previo -> resultado -> evidencia
| Defecto | Resultado | Evidencia propia |
|---|---|---|
| D-1 alto contraste | **OK en el contenido de la portada; FALLA en cabecera (D-8)** | Con 4 servicios y 4 noticias sembrados, estilo carrusel y destacada, alto contraste a 320/768/1280: 75-90 textos medidos recorriendo todos los nodos de texto (no solo `.lmd-home-portal`) con fondo compuesto por alfa; títulos, botones, barra de herramientas, selector de provincia, tarjetas y "Noticia N de M" >= 4,5:1; controles con borde/fondo >= 3:1 salvo el buscador de cabecera (borde 2,14:1, observación). Sin desborde (scrollWidth = clientWidth). Capturas revisadas a 320 y 1280. Modo normal: 0 textos bajo 4,5:1 y aspecto original (tarjetas blancas, iconos pastel, panel navy) |
| D-2 red | **OK** | CDP, caché y cookies limpias, antes de consentimiento, 48 peticiones: 0 a `fonts.googleapis.com`, `fonts.gstatic.com`, `raw.githubusercontent.com` (y 0 a cdnjs, flagcdn, tailwind, `@latest`, Google). Hosts: `lmd.local` 45, `cdn.jsdelivr.net` 2 (`ssd-lib@68e9a100…` y `official-header@2f4bdcdd…`, ambos con `integrity` sha384 y `crossorigin`), `blob:` 1 (local). 0 cookies. Shadow DOM de la franja: 0 `<link>` y 3 `<img>` apuntando al tema. Igual a 320 sin caché, en `/noticias/` y en `/?s=prueba` |
| D-3 HU-20.2 | **PARCIAL** (D-8, D-9, D-10) | Ver sección 3 |
| D-4 carrusel | **OK** | Pista con `scrollbar-width:none` y altura de cliente = de oferta; Siguiente `aria-disabled=true` al llegar al final por clic (2 clics) y por desplazamiento manual; Anterior deshabilitado al inicio; vuelve a habilitar al regresar. 320 y 1280 |
| D-5 directorio sin SIG | **OK** | Clase `--sin-sig`; panel 249/641/1137 px dentro de rejilla 273/689/1201 a 320/768/1280, sin desborde; captura a 1280 con panel a ancho completo |
| D-6 caché | **OK** | PHP real: sin lugar no entra; `add` de `lmd_lugar` entra; vaciar sale; `update` entra; `delete_post_meta` sale. Otra clave no invalida el transient |
| Casos QA incorporados | **OK** | `z-zqa-sprint6-limites.php` corre dentro del runner |

## 2. Decisiones técnicas pedidas
**jsDelivr (`cdn.jsdelivr.net`): no incumple CA-10 ni CA-12.** Texto exacto de la Spec de activos, CA-10: "0 peticiones a `fonts.googleapis.com`, `fonts.gstatic.com`, `cdnjs.cloudflare.com` y `flagcdn.com`" y "ssd-lib y official-header ... usan una versión fija con `integrity` y `crossorigin`, y hay 0 referencias a `@latest`". La Spec de medición, CA-12: "0 peticiones a dominios de Google y 0 cookies `_ga*`". jsDelivr no figura en ninguna lista prohibida y la Spec exige precisamente cargar esos dos activos desde ahí con versión fija y SRI, que es lo observado. Es una excepción ya contemplada, no hace falta decisión de la CEO (queda como riesgo de terceros: disponibilidad y privacidad de IP hacia jsDelivr, a nivel informativo).

**N-1 (guard sobre `ShadowRoot.appendChild`): aceptable.** Solo actúa si el host es `official-header`, elimina únicamente `<link>` de Google y reescribe solo `<img>` con prefijo `raw.githubusercontent.com/ogticrd/official-header/` a archivos `[a-z-]+.svg` locales; si no reconoce el nombre, quita el `src` (falla cerrado). No toca el script ni su SRI. Observado en navegador real: funciona. Riesgo: un cambio de versión del script pinneado exige repetir la medición de red; la prueba `test-sin-terceros.js` solo simula el guard.

**N-2 (3 SVG): aceptable técnicamente; la conformidad con la OGTIC es informativa.** Los 3 son vectores puros (sin `<script>`, `<image>`, base64 ni enlaces externos); la API de GitHub confirma `license: null` en `ogticrd/official-header` (el repo ya no responde bajo `opticrd`, 301). `dominican-flag.svg` pesa 203 681 bytes (rutas); es un coste de peso solo en la franja, no bloquea. Decisión para la CEO (no bloqueante): aceptar el uso sin licencia declarada o pedir la autorización a la OGTIC; optimizar la bandera si el presupuesto de peso (CA-18, S8) la pide.

## 3. HU-20.2 punto por punto contra la Spec
| Criterio de la Spec | Resultado | Evidencia |
|---|---|---|
| Identificador Oficial/"Saltar al contenido" primero, logo + nombre como único enlace, 0 selector de idioma | OK | Orden de tabulación: `lmd-skip-link`, `lmd-brand` ("Liga Municipal Dominicana"), Buscar; logo 51x40 |
| Escritorio: logo <= 40 px, menú 56 px, buscador 246x40 | OK | 1280: logo 40, menú 56, buscador 246x40 |
| Móvil: logo <= 44, botón de menú 42x44 | **FALLA parcial** | Botón 42x44 con `aria-expanded`, `aria-controls`, "Abrir menú", pero a 320 px su borde derecho está en x=328,5 > 320 (D-9) |
| Pie con Conócenos, Contáctanos, Búscanos e Infórmate | **PARCIAL / no verificado con datos** | Local solo muestra Contáctanos y Búscanos: Conócenos e Infórmate se imprimen solo con menú asignado o enlaces legales, y la BD local no los tiene; no los sembré. Los títulos son "CONTÁCTENOS", "BÚSQUENOS", "INFÓRMESE" y la Spec dice Contáctanos, Búscanos, Infórmate (P-UX7 abierta, ya declarada) |
| 0 `href="#"` | **FALLA parcial** | 0 en las páginas servidas (`/`, noticias, servicios, transparencia, búsqueda, contacto) y en cabecera, pie, navwalker y parciales del padre. `git grep`: quedan `card-simple.php:90` (demo sin uso, declarado) y **`inc/shortcodes.php:282 y 285`** (D-10, no declarado) |
| Acordeones del pie con teclado y estado | OK | 320 y 768: botones con `aria-expanded` y `aria-controls`; Enter alterna false->true->false |
| Escape cierra y devuelve el foco (menú móvil y panel ▦) | OK | Real con Input CDP: menú móvil Enter abre (378 px), Escape cierra y foco en el botón; ▦ igual a 320 y 1280; Espacio abre |
| Foco no tapado con cabecera fija (WCAG 2.4.11) | **Fuera de alcance real hoy (no es defecto)** | El criterio es condicional ("Dada la cabecera fija"). `.topbar` es `sticky` pero tras desplazar 1500 px su `top` es -1473 (-1417 a 1280): la cabecera no queda fija. Si en el futuro se fija, el criterio pasa a ser exigible en S6 según la Spec |
| HU-20.3 (panel de 3 secciones, redes) | Fuera de alcance de S6 | La Spec lo asigna a S7 |
| P-UX7 (nombres A2) | Pregunta abierta de la CEO | La Spec la lista como pregunta; no se puede cerrar por código |

## 4. Defectos nuevos
| # | Severidad | Descripción | Reproducir | Esperado / obtenido |
|---|---|---|---|---|
| D-8 | **Media-Alta** (regresión de 10e618c; WCAG 1.4.3, A2 7.01.v) | `header-a2.css:25-31`: `.lmd-brand__nombre` usa `var(--lmd-link)`, que en alto contraste es `#ffba00` mientras la cabecera sigue blanca | Portada >= 768 px, pulsar "Alto contraste" | Esperado: >= 4,5:1; obtenido 1,71:1 en el nombre del organismo (en todas las páginas) |
| D-9 | **Media** (regresión de 10e618c; WCAG 1.4.10/2.5.8) | A 320 px el botón de menú 42x44 queda con `right` = 328,5 px y se corta en el borde (capturas) | CDP a 320 px en `/`, `getBoundingClientRect` del `.lmd-menu-toggle` | Esperado: dentro del viewport; obtenido: 8,5 px fuera |
| D-10 | Baja (DoD de la Spec: "0 `href="#"` en todo el sitio") | `inc/shortcodes.php` líneas 282 y 285 emiten `href="#"` si no hay PDF de informe | `git grep 'href="#"'`; shortcode de informes sin PDF | Esperado: sin enlace o sin href; obtenido `#`. No lo ve la portada; declarar o corregir |
| O-1 | Observación | Buscador de cabecera con borde a 2,14:1 sobre blanco (alto contraste y normal), bajo 3:1 para el límite del control; no verificado si es previo | `.search-bar input` | No bloqueante por sí solo |
| O-2 | Observación | `medir-portada-cdp.js contraste` mide solo `.lmd-home-portal` y sin datos sembrados (22 textos) por eso no detectó D-8; el Fix menciona 78 textos | Ejecutar sin siembra | Conviene ampliar el selector a toda la página |

## 5. Regresiones
| Prueba | Resultado |
|---|---|
| `php -l` a los 95 PHP versionados | 0 errores |
| Runner PHP (PHP 8.4.28, php.ini del sitio) | **164 casos / 1907 aserciones / 0 fallos** |
| Node (3 en `tests/` y 13 en `tests/js/`: alto contraste 14/14, cabecera-pie 22/22, sin-terceros 47/47, activos 62/62, frontera 98/98, integridad 18/18, seguridad 13/13, terceros-fijados 27/27, barra, consentimiento, directory-503, province-reset, cache, reactive) | todos salida 0 |
| `medir-reflujo.js` 320/768/1280 | sin desplazamiento horizontal; centrado |
| `medir-portada-cdp.js` red / contraste / cabecera | los 3 OK (su alcance es más estrecho, ver O-2) |
| Secciones restauradas (Servicios, Directorio, Noticias), orden D4, HU-14.x, HU-15.x, HU-16.2, consentimiento/GA4 | OK por runner y suites node; visual de Servicios, Directorio y Noticias revisado en capturas; HU-17.1/17.2 por prueba simulada y 0 cookies/0 Google observados en red real |

## 6. Decisiones para la CEO
1. N-2: aceptar los 3 SVG sin licencia declarada o pedir conformidad a la OGTIC (no bloqueante).
2. P-UX7: nombres exactos del pie y del menú según A2 ("Contáctanos"/"Contáctenos", "Infórmate"/"Infórmese").
3. D-10: corregir el shortcode ahora o declarar la excepción por escrito.
4. Si se planea fijar la cabecera (sticky real), se activa el criterio 2.4.11 de S6.

## 7. Siembra, limpieza y no validado
Sembré 4 servicios y 4 noticias (meta `_qa_tmp`, categoría configurada), cambié `portada.noticias.estilo` a destacada y lo restauré. Estado final: `wp_posts` 4811, 0 metadatos `_qa_tmp`, hash de `lmd_portal_options` `c50a3176` igual al inicial, tema hijo activo. Usé el Local en ejecución: no levanté mysqld ni PHP servidor. Perfiles temporales de Chrome retirados (también el `lmd-cdp-*` que deja el script del dev), sin mu-plugins ni temas temporales, `.vscode/settings.json` sin tocar; un proceso `python` colgado que lancé por error fue terminado.
No validado: otros navegadores, lectores de pantalla, Conócenos/Infórmate con menú y enlaces legales asignados, consentimiento real (interruptor apagado) y GA4 con ID real, Lighthouse/CA-18, producción, el borde de iconos y bordes decorativos de todo el CSS (medí texto y controles), `mailto:` en cliente real, Customizer.

## Segunda ronda (commits 683ec9a y 7688f37, HEAD 7688f37)
**Veredicto final: APROBADO.** D-8, D-9 y D-10 corregidos; D-1, D-2, D-4, D-5 y D-6 siguen OK. Local :10011, no producción.

| Defecto | Resultado | Evidencia propia |
|---|---|---|
| D-8 | OK | CDP propio con siembra: texto de toda la página (cabecera, portada y pie), 74-90 nodos por ancho a 320/768/1280, modo normal y alto contraste, carrusel y destacada: 0 bajo 4,5:1. El nombre de la cabecera ya es negro sobre blanco (captura a 1280). Foco de marca y del botón de menú: contorno sólido de 2 px, 21:1. El buscador ya no sale bajo 3:1 (la prueba del dev da 3,78:1). Modo normal sin cambios (mismos resultados que en la primera ronda) |
| D-9 | OK | Botón 42x44 con borde derecho en 290/330/345/398 px frente a un viewport útil de 305/345/360/413 (anchos 320/360/375/428), sin desborde. Enter abre el menú, Escape lo cierra y devuelve el foco al botón. Nota: la Spec fija 42x44 (A2 3.04.a), por eso el ancho es 42 y no 44; cumple la Spec y WCAG 2.5.8 |
| D-10 | OK | `git grep 'href="#"'` en código de producción: solo `card-simple.php:90`. `card-simple` no aparece referenciado en ningún archivo (ni `include`, ni `get_template_part`, ni ruta con `cards/`): es demo sin uso. 0 `href="#"` servidos en `/`, noticias, servicios, transparencia, búsqueda, contacto y carta-compromiso. El diff del shortcode no emite ningún enlace sin PDF |
| D-1 | OK | Alto contraste en portada sin textos bajo 4,5:1 en ambos estilos de noticias |
| D-2 | OK | 48 peticiones, 0 a Google ni a raw.githubusercontent; solo jsDelivr (2) con SRI; 0 cookies; 0 prohibidas a 320 sin caché, en `/noticias/` y en la búsqueda; `medir-portada-cdp.js red` también OK |
| D-4 | OK | Siguiente deshabilitado al final por clic y por scroll; Anterior al inicio; a 320 y 1280 |
| D-5 | OK | Panel a ancho completo a 3 anchos, sin desborde |
| D-6 | OK | add, update y delete de `lmd_lugar` invalidan; otra clave no |

Regresión: `php -l` 95 archivos, 0 errores; runner PHP 164 casos / 1907 aserciones / 0 fallos; 16 suites node con salida 0; `medir-reflujo.js` 320/768/1280 sin desborde; `medir-portada-cdp.js` red, contraste (ahora toda la página, normal y alto) y cabecera (incluye botón dentro del viewport y borde del buscador): todos OK.

Pendientes no bloqueantes (sin cambio): decisiones de la CEO N-2, P-UX7 y activación de 2.4.11 si se fija la cabecera; pie con Conócenos e Infórmate no verificado con datos; otros navegadores y lectores de pantalla; producción.

Limpieza: `wp_posts` 4811, 0 metadatos `_qa_tmp`, hash de opciones `c50a3176` y estilo carrusel restaurados; perfiles de Chrome retirados; sin commits ni cambios en `.vscode/settings.json` más allá del que ya estaba modificado.
