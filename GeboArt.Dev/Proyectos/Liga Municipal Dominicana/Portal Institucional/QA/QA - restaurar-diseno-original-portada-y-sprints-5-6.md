---
tags: [portal-institucional-lmd, qa]
fecha: 2026-11-23
alcance: fix 0b260eb/78e0b92 + cierre S5 + actualizador (HU-16.2) + Sprint 6
---
# QA - restaurar diseño original de la portada, cierre S5, actualizador y Sprint 6

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Fix: [[Fix - restaurar-diseno-original-portada]] · QA previo: [[QA - Sprint 4 ADR 001]] (S4, S4b, S5 y fix CA-09 aprobados) · Review: [[Review - Sprint 4 ADR 001]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

**Todo lo validado es WordPress local (lmd.local, Local en ejecución, HTTP 200 en :10011), NO producción.** Rama `Development` (HEAD 78e0b92). Sin commit, push ni cambios de código de producción. Solo se añadió un archivo de pruebas sin versionar.

## Veredicto: **RECHAZADO**
La restauración visual de Servicios, Directorio y Noticias cumple (parecido alto con 82ac2bd y desviaciones justificadas), pero la misma restauración rompe el **alto contraste** de la portada (D-1), el Sprint 6 incumple en lo observable CA-12/CA-10 (D-2) y HU-20.2 está incompleta (D-3). Vuelve al dev.

## Commits cubiertos (desde el último QA aprobado, b1b386f/f54218e)
Cierre S5: 8664985, 0facc91, a77a9f1, d5cea6c, f97cb1c, eb42fd7, 509f85c · HU-16.2: d9cac13 · S6: 9dc2000 (HU-14.1/14.2), 0d18e7a (HU-14.4), fcb4d0a (HU-15.1), 2271430 (H-1), 4b00bb7 (HU-15.3), 84f9404 (Remix local), ef564db (HU-20.2/13.2 parcial), 99fcefe (HU-17.1/17.2), cff3df1 (HU-14.3) · fixes 46e7f5c, 8c79d74, 36148ff, 0b260eb, 78e0b92. No existe registro de implementación de S5/S6 en `Implementacion/`; los criterios salen de las Specs y de los mensajes de commit.

## 1. Pruebas automáticas
| Prueba | Resultado |
|---|---|
| `php -l` a los 93 PHP versionados | 0 errores |
| Runner PHP (`php -c <php.ini del sitio> tests/php/run.php`) | 158 casos / 1863 aserciones / 0 fallos; con mi archivo: **160 / 1877 / 0** |
| Node: province-reset, cache 27/27, reactive 23/23, activos-portada 62/62, barra, consentimiento, directory-503, frontera 98/98, integridad 18/18, seguridad 13/13, sin-terceros 38/38, terceros-fijados 27/27 | todos en verde |
| `medir-reflujo.js` en `/` y `/noticias/` (320, 768, 1280) | sin desplazamiento horizontal; centrado a 1280 |
| CDP propio con datos sembrados (4 servicios, 4 noticias; modos carrusel y destacada), 320/768/1280 | scrollWidth = clientWidth en los 3 anchos y en ambos modos |

## 2. Fix de restauración del diseño (línea base 82ac2bd)
Método: 82ac2bd extraído a un tema temporal + mu-plugin con `?qa_orig=1` (sin tocar opciones), capturas CDP a 3 anchos y lectura de estilos computados; ambos retirados al terminar.

| Criterio | Resultado | Evidencia |
|---|---|---|
| Servicios se parece al original (eyebrow rojo, título navy, tarjeta blanca, icono pastel de 4 colores, CTA con chevron) | OK | Eyebrow `rgb(187,0,30)`; tarjeta blanca, borde `#E2E8F0`, radio 14 px; 4 iconos pastel; 4 columnas a 1280, 2 a 768, 1 a 320 |
| Directorio (panel `#003660`, icono circular rojo, entradas blancas, tarjeta contenedora) | OK con observación | Panel `rgb(0,54,96)`; la columna del mapa queda vacía sin URL SIG (D-5) |
| Noticias (encabezado con subtítulo, píldora "Ver todas", rejilla 1/2/4, imagen, etiqueta, fecha, barra Leer más) | OK | Capturas destacada a 1280/768/320; el carrusel reutiliza la misma tarjeta |
| Sin Tailwind ni terceros en la portada | OK | 0 `tailwind`/`googleusercontent`/`DM Sans` en el CSS nuevo (solo una palabra en un comentario). Terceros de la cabecera OGTIC: ver D-2 |
| Poppins autoalojada | OK | `font-family: Poppins` computada en body y títulos |
| Accesibilidad: foco visible y enlace único por tarjeta | OK | Tab real: contorno de 2 px en la tarjeta (`:focus-within`), enlace de 46x237 px |
| Accesibilidad: alto contraste | **FALLA** | D-1 |
| Estados vacíos (sin servicios o noticias no se imprime la sección) | OK | Home sin datos: solo Territorio y Rendición en el HTML |
| Orden D4 | OK | Territorio, (Dato), Servicio, Rendición, Actualidad |
| Las desviaciones documentadas son las únicas (la nota lista 10, D-1 a D-10; el encargo decía 8) | **PARCIAL** | Observadas sin documentar, menores: radio del panel 16 px (original medido 14), copia en minúsculas ("Servicios clave a municipios" frente a "Servicios Clave a Municipios"), título 32 px a 768 |
| Mejora frente al original | informativo | El original desborda a 320 px (scrollWidth 426 > 305); el nuevo no |

## 3. Cierre S5 y actualizador (HU-16.2)
| Criterio | Resultado | Evidencia |
|---|---|---|
| Cierre S5 (1)-(6): METM sin redirecciones, token no sigue a otro host, `capability_type page`, iframe con sandbox, d3-org-chart con ruta exacta, traza e invalidación de caché, meta box con `is_scalar` | OK | `z-cierre-s5.php` y suites node en verde; lectura de `theme-github-updater.php` |
| HU-16.2: apagado por defecto = 0 filtros y 0 peticiones | OK | Runner "apagado por defecto..." |
| HU-16.2: token solo por `lmd_get_secret`, sin imprimirlo; solo a `api.github.com/repos/{owner}/{repo}/releases/`; sin `..` ni `%2e` | OK | Runner + mi caso `qa-s6` (puerto 444, `%2E%2e`, URL ajena) |
| HU-16.2: SHA-256 verificado, solo estables, mayor sin auto-actualizar | OK | Runner (13 casos) + mi caso: SHA256SUMS con hash de otro archivo o con `./` no se acepta, digest `sha1:` ignorado, `SHA256:` en mayúsculas se normaliza, paquete ajeno no se intercepta |
| HU-16.2: otra petición a GitHub no lleva el token | OK | Runner "el token solo viaja a la API del repositorio" |

## 4. Sprint 6
| Criterio | Test asociado | Resultado |
|---|---|---|
| HU-14.1 orden D4; sección sin contenido no existe; 1 solo H1; sin "CUMPLIMIENTO" ni sellos | curl/CDP en `/` con y sin datos | OK |
| HU-14.2 / CA-11 conmutar carrusel-destacada sin código | Opción `portada.noticias.estilo` cambiada y revertida (hash c50a3176 idéntico) + capturas | OK |
| HU-14.2 carrusel: sin movimiento en 30 s por defecto, Anterior/Siguiente con teclado, sin bucle, Pausa si hay autoplay, sin JS = lista, reduced-motion sin animación | CDP con `Input` real: 31 s sin avance con autoplay apagado; Enter avanza 1, 2, 3 y se detiene; con autoplay avanza a los 8 s y Pausa lo detiene; sin JS: pista de 1201 px y sin botones; `scroll-behavior:auto` | OK |
| HU-14.2 menos noticias que lo configurado: solo las existentes | Carrusel de 3 configurado = "1 de 3"; destacada con 4 | OK |
| HU-14.4 lugar y fuente visibles; sin lugar no entra en portada pero sí en archivo | Runner `qa-s6` (sin lugar, lugar de espacios, con lugar) + curl | OK |
| HU-14.3 selectores de indicador | Runner (caso actualizado en cff3df1) | OK solo por runner (Customizer no probado en navegador) |
| HU-15.1 / CA-16: 1 description, 1 canonical, OG, 1 bloque `GovernmentOrganization`, título exacto de portada, `NewsArticle` en noticia, búsqueda con noindex | curl a portada, página, noticia, búsqueda, búsqueda vacía, 404, categoría, archivo, autor | OK (JSON-LD parseable; validador schema.org no ejecutado) |
| HU-15.3 / CA-17 imprimir y PDF abren impresión; correo; tamaños 112,5 % y 125 % persisten; botones >= 44 px y `aria-pressed`; ubicación | CDP: `print()` llamado 2 veces; 16, 18 y 20 px; persistencia a otra página; botones de 44 px; barra tras Territorio y en la fila de migas en interiores | OK (el `mailto:` solo por test node) |
| HU-15.3 alto contraste conservado y usable | CDP + captura | **FALLA** (D-1) |
| HU-17.1 banner (Aceptar/Rechazar idénticos, `role=region`, cookie propia, reapertura, versión) | Runner + `test-consentimiento.js` con DOM simulado | OK por prueba simulada; **no visible en lmd.local** (interruptor doble apagado) |
| HU-17.2 / CA-12: primera visita con 0 peticiones a dominios de Google y 0 cookies `_ga*` | CDP con cookies limpias y registro de red | **FALLA** (D-2): 0 cookies, pero 1 petición a `fonts.googleapis.com` |
| CA-10 (HU-13.2/13.3): 0 Tailwind, 0 `@latest`, jsDelivr fijado con SRI | curl al HTML + red | OK en HTML; **FALLA** en red por D-2 |
| HU-20.2 cabecera y pie según Kit SDD | CDP a 320 y 1280 | **FALLA** (D-3) |
| H-1 pies del padre sin `theme_mods` ni datos fijos | Runner (3 casos) + HTML del pie | OK |
| HU-13.2 / 84f9404 Remix autoalojado | Red: sin CDN de Remix | OK |
| CA-18 (LCP, CLS, peso) | no ejecutado (HU-18.4, S8) | No aplica |

## 5. Defectos
| # | Severidad | Descripción | Reproducir | Esperado / Obtenido |
|---|---|---|---|---|
| D-1 | **Alta** (regresión del fix 0b260eb; A2 7.01.v, WCAG 1.4.3) | `home-original.css` líneas 9-10 redefine `--lmd-action-primary` y `--lmd-link` en `.lmd-home-portal` y fija colores `--lmd-orig-*` en títulos y eyebrows; el alto contraste (`html[data-lmd-contrast="alto"]` en `tokens.css`) solo cambia los tokens `--lmd-*` | Portada con servicios o noticias, pulsar "Alto contraste" | Esperado: texto blanco o naranja sobre negro, legible. Obtenido: títulos y botones navy (`#002d5d`) sobre tarjetas negras; barra de herramientas y selector de provincia ilegibles |
| D-2 | **Alta** (CA-12 literal; CA-10) | El script pinneado de `official-header` (OGTIC) inyecta `https://fonts.googleapis.com/css2?family=Poppins` y carga 3 iconos de `raw.githubusercontent.com/ogticrd/official-header/master/...` (rama móvil, sin SRI) antes de cualquier decisión. El QA anterior solo miró el HTML servido | CDP en `/` con cookies limpias, registrar `Network.requestWillBeSent` | Esperado: 0 peticiones a Google y 0 a `fonts.googleapis`/`gstatic`. Obtenido: 1 a `fonts.googleapis.com` y 3 a `raw.githubusercontent.com`. Opciones: autoalojar los iconos y bloquear la inyección, o que el dueño/PO acepte por escrito la excepción por ser componente oficial de la OGTIC |
| D-3 | **Media-Alta** (HU-20.2 es Must de S6; ef564db la cubre solo en parte) | A 1280 el logo es el `custom-logo` de WordPress (130 px de ancho; la Spec exige <= 40 px de alto y el nombre "Liga Municipal Dominicana" como enlace único); buscador 277x40 (Spec 246x40); menú 44 px (Spec 56). El pie solo tiene Contáctenos y Búsquenos (faltan Conócenos e Infórmate), sin acordeones en móvil ni botón de menú móvil (≡ en `display:none` a 320 px; el menú se apila). Siguen 2 `href="#"` en la cabecera del hijo (`header.php` líneas 61 y 126) más un ítem de menú con `#`, contra "0 `href="#"`" de la DoD | CDP a 1280 y 320 sobre `/` | Ver Spec HU-20.2. Los criterios de Escape y foco no tapado no son verificables sin menú móvil |
| D-4 | Media | El carrusel muestra la barra de desplazamiento nativa y "Siguiente" no se deshabilita en la última noticia | Estilo carrusel a 1280 | Esperado: controles propios sin barra; obtenido: barra horizontal visible bajo la tarjeta |
| D-5 | Baja (visual) | Sin URL SIG la tarjeta del Directorio deja ~60 % vacío a 1280 | Portada sin `directorio.sig_url` | Esperado: panel que ocupe el ancho; obtenido: media tarjeta blanca vacía |
| D-6 | Baja | `lmd_home_clear_cache` borra los IDs de portada en `save_post`, pero un `update_post_meta('lmd_lugar')` posterior (importación o código) no invalida el caché de 12 h | Crear post, añadir `lmd_lugar` por código, ver portada | Esperado: aparece; obtenido: ausente hasta 12 h (se vio en mi siembra). Desde el meta box no ocurre (prioridad 99) |
| D-7 | Informativa | Estado previo del sitio local: Portal LMD con estilo carrusel, autoplay activado, categoría 552 y `texto_hero` "Texto de prueba local" (el Fix declaraba haber revertido la opción) | `get_option('lmd_portal_options')` | No es defecto del tema; conviene reiniciar el sitio local antes de la próxima ronda |

## 6. Siembra temporal y limpieza
Sembré 4 servicios y 4 noticias (más 2 de prueba) con meta `_qa_tmp`. Cambié `portada.noticias.estilo` a `destacada` y lo restauré (hash `c50a3176…` antes y después). Retirado: contenido sembrado (conteo de `wp_posts` 4811, igual al inicial), usuario temporal, mu-plugin, tema temporal de 82ac2bd y su opción `theme_mods_zz-lmd-orig-qa-tmp`, perfiles temporales de Chrome. Diferencias residuales en `cron` y `wpforo_stat_1` por actividad normal de WordPress. No levanté mysqld ni PHP propios: usé el Local en ejecución, sin procesos huérfanos míos. Tema activo: hijo.
Queda sin versionar `liga-municipal-dominicana/tests/php/cases/z-zqa-sprint6-limites.php` (2 casos, 14 aserciones) para que el dev lo commitee; `.vscode/settings.json` sin tocar.

## 7. No validado
Otros navegadores (solo Chrome headless), lectores de pantalla, navegación con teclado fuera de lo medido, banner de consentimiento real (interruptor doble apagado), GA4 con ID real, validador schema.org y vnu, Lighthouse, `mailto:` en un cliente real, Customizer en el navegador, WP-CLI, nginx real para reescrituras, flujo real del actualizador contra GitHub, contraste medido de todo el CSS y producción.

## 8. Para aprobar
Corregir D-1 (aplicar los tokens de alto contraste también bajo `.lmd-home-portal` y a los `--lmd-orig-*`, con prueba de contraste), decidir D-2 (corregir o aceptar por escrito) y cerrar o replanificar D-3. D-4 a D-6 pueden ir en el mismo ciclo. Después, re-QA del alto contraste a 3 anchos y de la red de la portada.
