---
tags: [portal-institucional-lmd, revision]
fecha: 2026-11-24
rama: test-78ab576eca74bb38715e4aa9e5ca830e850d0840
head: d43b20b
commits: e4413e6, 9bc4f57, d2ee3c8, 9c5e9bf, 678512a, 2770d4d, e720ad3, 6050612, d43b20b
version_tema: 2.1.0-dev
veredicto: APROBADO CON OBSERVACIONES
---
# Revision - rama test-78ab576: normativa y contenido editable

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Inicio]] · Entradas: [[Fix - adaptar-diseno-inicial-a-normativa-y-contenido-editable]], [[QA - rama-test-78ab576-normativa-y-contenido-editable]], [[Aprendizaje - inventario-diseno-inicial-78ab576]]

Alcance: `git diff 58b2e4e..HEAD` (66 archivos, +5323/-1426). Revisión de solo lectura. Nota persistida por el orquestador a partir del informe del revisor.

## Veredicto: APROBADO CON OBSERVACIONES
0 Bloqueantes · 2 Importantes · 8 Menores · 4 Sugerencias.

## Pruebas del revisor (HEAD d43b20b, lmd.local)
| Prueba | Resultado |
|---|---|
| `php -l` en PHP añadidos o modificados | 0 errores |
| Runner PHP con el php.ini del sitio | 51 casos, 1195 aserciones, 0 fallos |
| Suites node (frontera padre-hijo, plantillas y terceros, caché y reactividad del directorio, reinicio de provincia) | 98/98, 221/221, 27/27, 23/23, 6 escenarios OK |
| ¿La prueba de migas (D-14) falla sin el arreglo? | Sí |
| Páginas por slug (solo lectura) | `contacto` existe con plantilla elementor_header_footer; las otras 4 no existen en local; tema activo: el hijo |

No probado por el revisor: navegador, lectores de pantalla, Personalizador con sesión, producción.

## Conforme
- Registro único `lmd_home_content_fields()` (198 campos), `sanitize_callback` por tipo, `edit_theme_options` en cada ajuste; `lmd_home_url` rechaza `#`, `javascript:`, `data:`, `vbscript:`, `//host`, credenciales y espacios.
- Salida escapada; `tel:`/`mailto:` con protocolos explícitos; sin formularios nuevos, `wp_mail`, SQL directo ni secretos.
- CA-10: terceros solo desde jsDelivr con versión fija y SRI sha384; CA-12: guard de la franja OGTIC retira Google y GitHub; 0 `href="#"`.
- Piezas copiadas de Development son blobs idénticos; sin rastro del rediseño D4 ni `home-original`.
- Estructura conservada salvo desviaciones documentadas; parciales muertos retirados; versión 2.1.0-dev coherente.
- Pendientes de la CEO listados y sin resolver en silencio: teléfono, excepción del iframe del sello OGTIC (D-6), D-8 a D-11.
- 0 menciones a la herramienta de IA en el árbol y en los 9 commits.

## Importantes
- **I-1.** Las plantillas `page-contacto.php`, `page-transparencia.php`, `page-carta-compromiso.php`, `page-preguntas-frecuentes.php` y `page-mapa-del-sitio.php` se aplican solas a cualquier página con ese slug (WordPress busca `page-{slug}.php` en el padre antes de `page.php` del hijo). En producción la elección se haría sola, anticipándose a la decisión de la CEO. Solución: moverlas a `page-templates/plantilla-<nombre>.php` con `Template Name`, o documentar la excepción y verificar slugs en producción.
- **I-2.** `assets/fonts/LICENCIAS.txt` no incluye los textos de OFL 1.1 (Poppins, DM Sans) ni Apache 2.0 (Material Symbols). Añadir `OFL.txt` por familia con su copyright y `LICENSE` de Apache 2.0.

## Menores
- M-1: `page-carta-compromiso.php:26,46` el aviso vacío nunca aparece (`$lmd_tiene_algo` siempre verdadero).
- M-2: `header.css:1048` `:focus-within` muestra el submenú con `aria-expanded="false"` (WCAG 4.1.2); sincronizar en `nav-submenus.js`.
- M-3: `stamps.php:23` iframe del sello sin `referrerpolicy`/`sandbox` ni lista blanca de hosts (ligado a D-6).
- M-4: `home-content.php:278` `attachment_url_to_postid()` sin caché en cada petición.
- M-5: `caso-14-contenido-portada.php:84-98` solo prueba `javascript:`; añadir `data:`, `//host`, `vbscript:`, `#`.
- M-6: docblock desplazado en `class-wp-bootstrap-navwalker.php:56-64`.
- M-7: `migas.php:34-36` incluye ancestros no publicados.
- M-8: `dominican-flag.svg` (204 KB) en todas las páginas para un icono de 24x18.

## Sugerencias
- S-1 unificar `lmd_get_portales_interes()` con `lmd_get_portales_from_customizer()`; S-2 selector de idioma sin `aria-expanded`; S-3 documentar límites de 200/600 caracteres; S-4 documentar regeneración del subconjunto de iconos.

## Nota de desviaciones
Las migas pasan a verse en todas las páginas internas del hijo; conviene que conste en la tabla de desviaciones visuales del Fix.

## Tanda de correcciones (commits 2eef633, ba01d2b, d90ecb7 · HEAD d90ecb7)
Veredicto de la tanda: **APROBADO** (0 Bloqueantes, 0 Importantes). Revisión de solo lectura del diff `d43b20b..HEAD` (15 archivos, +468/-22).

| Id | Estado | Evidencia |
|---|---|---|
| I-1 | Cerrado | Las 5 plantillas en `page-templates/plantilla-<nombre>.php` con `Template Name` y `Template Post Type: page`; ninguna `page-{slug}.php` residual; sin referencias a los nombres antiguos; README y guía del Fix actualizados; pruebas con rutas nuevas |
| I-2 | Cerrado | `poppins/OFL.txt` y `dm-sans/OFL.txt` (OFL 1.1 completa) con copyright correcto por familia; `material-symbols/LICENSE` (Apache 2.0 completa); `LICENCIAS.txt` coherente, sin texto inventado |
| M-1 | Cerrado | Estado vacío de la Carta con `wp_count_posts( 'lmd_carta_reporte' )->publish` u opciones de texto/PDF/libro |
| M-2 | Cerrado | `nav-submenus.js:89-113`: `aria-expanded` sigue al foco solo con teclado; sin prueba en navegador por parte del revisor |
| M-5 | Cerrado | Caso PHP con aserciones reales; no falla en la base porque el saneamiento no cambió (protección ante regresiones) |
| M-6 | Cerrado | Propiedad y docblock reubicados en el navwalker |
| M-7 | Cerrado | Migas omiten ancestros no publicados |

Regresión (ejecutada por el revisor): `php -l` 0 errores; runner PHP 52 casos, 1215 aserciones, 0 fallos; node 98/98, 231/231, 27/27, 23/23 y escenarios de provincia en verde; las pruebas de I-1, I-2, M-1, M-2 y M-7 fallan sobre el árbol de d43b20b. 0 menciones a la herramienta de IA en el árbol y en los 12 commits.

Observaciones residuales (no bloquean):
- S-5: antes de publicar, confirmar en producción que ninguna página tenga guardada como plantilla `page-contacto.php` (o una de las otras cuatro): quedaría sin plantilla. En local ninguna.
- S-6: la comprobación de M-6 pasa también en la base; podría exigir la posición del docblock.
- Siguen abiertas M-3, M-4, M-8, S-1 a S-4 y las decisiones de la CEO (teléfono, excepción del sello OGTIC, D-8 a D-11).

## Tanda de decisiones de la CEO (commits cba648f, 7a21d6e, 995de98, fc3135a, 9d9e408 · HEAD 9d9e408)
Veredicto: **APROBADO CON OBSERVACIONES** (0 Bloqueantes, 0 Importantes, 6 Menores, 2 Sugerencias). Diff `d90ecb7..HEAD` (22 archivos, +707/-161).

Pruebas del revisor: `php -l` 0 errores; runner PHP 55 casos, 1348 aserciones, 0 fallos; node 98/98, 343/343, 27/27, 23/23 y escenarios de provincia; el test de plantillas de HEAD sobre el árbol de d90ecb7 falla 19 de 340 comprobaciones (una por fix). 0 menciones a la herramienta de IA en el árbol y en los 17 commits.

Conforme:
- Contacto editable: un solo origen (`institucional.*`), teléfono/correo/redes validados, salida escapada, sin datos fijos en los pies.
- Sello: https obligatorio, sin credenciales, hosts exactos (`nortic.ogtic.gob.do`, `be.nortic.ogtic.gob.do`) sin bypass por sufijo, `sandbox=""`, `no-referrer`, degradación a enlace de texto.
- Personalizador: mensajes fijos traducibles que no repiten lo escrito (sin XSS).
- Caché de adjuntos: estática más `wp_cache` 1 h; el saneamiento vuelve a comprobar el ID.
- Bandera de 563 bytes sin scripts. Pantallas de estado solo al elegirlas, con 503/403/410, `noindex` y `nocache_headers`; la 404 conserva su código.
- `.collapse` de Tailwind retirada sin efecto sobre el `.collapse` de Bootstrap.

Menores:
- M-9: 404 del hijo idéntica a la del padre (duplicación, ADR 001).
- M-10: prueba de `h1` debilitada.
- M-11: prueba PHP con `remove_all_filters`.
- M-12: `mailto:` con `esc_attr` en vez de `esc_url`.
- M-13: redes con clave pero sin icono (Threads) y retirada de LinkedIn, TikTok, WhatsApp, Foro y Formulario de Contacto sin registrar.
- M-14: el contenido del editor en pantallas de estado pasa por `wp_kses_post`.

Sugerencias: S-7 (valorar `noindex` en Gracias), S-8 (invalidar caché de adjuntos en `add_attachment`/`delete_attachment`).

Abiertas: teléfono de la mesa de ayuda, D-8, D-10, O-2 a O-6, S-1 a S-6, y O-5 (revisar en producción plantillas asignadas con el nombre antiguo).
