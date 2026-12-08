---
tipo: implementacion
proyecto: GeboArtDev
fecha: 2026-11-29
autor: frontend-dev
tags: [GeboArtDev, implementacion]
---

# Implementación: borradores del reposicionamiento FDE

Proyecto: [[Proyectos/GeboArtDev/GeboArtDev]] · ADR: [[ADR 001 - implementacion reposicionamiento FDE]] · Copy usado: [[Copy - sitio FDE]] v2.2 (SLA, WEBSAFE, Operación Responsable y FAQ de SLA escritos con la v2.2)

Estado: **todo en borrador (`draft`)**. No se publicó nada, no se modificó ninguna página publicada, ni el blog, ni WP Automatic, ni el Kit, ni el tema. Verificado con `verify-drafts.mjs`: las 9 páginas publicadas conservan el mismo SHA-256 de `_elementor_data` y el mismo `modified_gmt` del respaldo (testigo: 5730 blog).

## Original → borrador → vista previa (requiere sesión iniciada en wp-admin)

| Original | Borrador | Slug previsto | Vista previa |
|---|---|---|---|
| 168 inicio | 8104 | inicio (swap en sitio) | https://geboartdev.com/?page_id=8104&preview=true |
| 560 servicios | 8105 | servicios (swap en sitio) | https://geboartdev.com/?page_id=8105&preview=true |
| 420 sobre-mi | 8106 | sobre-mi (swap en sitio) | https://geboartdev.com/?page_id=8106&preview=true |
| 254 contratar | 8107 | contratar (swap en sitio) | https://geboartdev.com/?page_id=8107&preview=true |
| nueva (clon de 560) | 8108 | forward-deployed-engineer | https://geboartdev.com/?page_id=8108&preview=true |
| nueva (clon de 560) | 8109 | como-trabajo | https://geboartdev.com/?page_id=8109&preview=true |
| nueva (clon de 560) | 8110 | para-agencias | https://geboartdev.com/?page_id=8110&preview=true |

Los borradores 8105 y 8108-8110 nacen de la 560 para heredar estilo y Kit. El borrador desechable de T4 (clon de 254) se envió a la papelera.

## Respaldos

`D:\GeboArt.Dev\backups\geboartdev\2026-11-29\` (41 archivos, con `manifest.json` y SHA-256 de cada uno). Incluye las 9 páginas publicadas (con la 5730 como testigo), menús 5 y 6, ajustes, HTML anónimo de cada URL y el índice de la biblioteca de Elementor. No incluye Lighthouse (pendiente, T3).

## T0 y hallazgos

- Usuario de la contraseña de aplicación: administrador.
- **Elementor en producción: 4.4.2** (el ADR asumía 3.30). `_elementor_data` se escribe por REST sin mu-plugin: prueba de ida y vuelta en borrador desechable con SHA-256 igual, incluidas barras invertidas, comillas y tildes (T4 en verde, sin bloqueo del WAF).
- El mu-plugin se probó solo con `php -l` y fue escrito contra la API de Elementor 3.30 (`Plugin::$instance->db->save_plain_text`, `Core\Files\CSS\Post`). **No está verificado contra 4.4.2**: si `/refresh` devuelve 500 en la primera llamada, hay que adaptar esas dos llamadas.
- `X-Cache: HIT/GZIP` en la portada anónima (caché atec activa). La sesión iniciada la salta.
- El header HFE usa el menú 5 (los `menu-item-` del HTML coinciden con los ids de `/wp/v2/menu-items?menus=5`). `elementor_library` y `/wp/v2/templates` responden 200 al administrador.
- Las anclas `inicio` y `servicios` no existían como tal en la portada: se añadieron (`inicio` en el hero, `servicios` en el bloque de paquetes). El mailto de Contratar tenía U+200B y se corrigió.
- `content.rendered` de la REST devuelve el `post_content` viejo hasta ejecutar `refresh` (H3 del ADR): por eso no se puede validar el HTML renderizado todavía.

## mu-plugin (no subido)

`D:\GeboArt.Dev\GeboArtDev.com\tools\fde\mu-plugin\gad-fde-bridge.php` (SHA-256 `a60414518622091dc97aafa5b2b900a986242ec016eaf2d25bef936a50b094a1`), idéntico al apartado 6.3 del ADR. Instrucciones en `mu-plugin\INSTRUCCIONES.txt`:

1. En el gestor de archivos del hosting abre `wp-content/` y crea `mu-plugins` si no existe.
2. Sube allí `gad-fde-bridge.php` sin editarlo (no requiere activación).
3. Comprueba que existe `wp-content/mu-plugins/gad-fde-bridge.php` y avisa al equipo.
4. El equipo verifica `/wp-json/gad-fde/v1/status` y solo entonces escribe metas Yoast y regenera CSS de los borradores.
5. Caduca el 2027-01-31; se borra al cerrar el ADR (G3) y se revoca la contraseña de aplicación.

Preparado y **sin ejecutar**: `manifests/bridge-pendiente.json` y `apply-yoast.mjs` (metas Yoast de los 7 borradores y `refresh` sin purga). Los metas se guardan con el sufijo `%%sep%% %%sitename%%` solo si el título total cabe en 60 caracteres (aplica a Contratar y Cómo trabajo).

## Qué se construyó y decisiones de diseño

- Diseño actual y Kit intactos: toda sección nueva es un **clon** de una sección existente (cabecera etiqueta + título + texto, tarjetas image-box, botón, lista de iconos); ids regenerados y `_element_id` limpiados en el clon.
- Mejoras de contraste AA con colores globales existentes: etiquetas y textos de las secciones tocadas pasan de naranja `primary` (2,6:1) y gris `text` (4,3:1) a `accent` #006884 (6,0:1) y `secondary` #404040 (9,9:1); botones perfilados de SEO/SEM/WEBSAFE usan `secondary`/`accent`. Los botones rellenos ya eran blanco sobre #006884 (6,3:1).
- Un solo H1 por página y jerarquía H1 > H2 > H3; FAQ con `<details>/<summary>` nativo (cero JS), `summary` de 44 px mínimo; tablas con `caption` y `scope`.
- Hero: se reutiliza el estilo de línea de código como terminal ilustrativo (fondo negro y texto blanco globales) con la etiqueta visible "Ejemplo ilustrativo". Se retiran el botón Descargar CV y el efecto C++.
- Sobre mí: se conservó el timeline de experiencia (decisión del encargo: se retira solo el CSS global); se eliminó `body{...}`, el `<link href="style.css">` inexistente, `<title>` vacío y las etiquetas `DOCTYPE/header/body/html` del widget (era HTML inválido). Se retiraron barras de porcentaje, la tarjeta con nombre propio, el LinkedIn personal y la tarjeta oculta con teléfono y correo. **Divergencia con el ADR** (que eliminaba el widget): decidir si el timeline se queda.
- Servicios: 4 paquetes, SEO/SEM/WEBSAFE en sitio (precios 700/600/650, "/ mes"), WhatsApp de los tres botones con mensajes corregidos (`SEO US$700`, `SEM US$600`, `WEBSAFE US$650`), sin ISO 27001.
- Operación Responsable y WEBSAFE: con la v2.2 (críticos 24/7 con primera respuesta en 1 hora o menos; fines de semana y feriados solo por llamada al +1 (849) 201-9391; tiempos de primera respuesta, no de resolución).

## Validaciones (antes de cada escritura y en vivo)

JSON válido, estructura Elementor, ids únicos sin pérdidas sin `remove`, cero `[PENDIENTE`, `Arturo`, `ISO 27001`, `Lorem`, U+200B y erratas, precios 700/600/650 en mensajes y textos, anclas y enlaces internos entre los 7 borradores, un H1 y sin saltos, HTML balanceado y sin CSS global. Resultado en vivo: 0 errores en los 7 borradores. Reportes de diff por página en `tools/fde/report/<id>-2026-11-29.md`.

## Tests

`cd tools/fde && node --test tests/`: **31 pruebas, 31 en verde** (redact y SHA-256, carga de entorno, motor de operaciones set/clone/remove/move/insert y deriva, todos los validadores, parser de manifiestos, payload de borradores, metas Yoast y los 7 constructores contra los respaldos reales). Código en `D:\GeboArt.Dev\GeboArtDev.com\tools\fde\` (ignorado por git).

## Pendiente

1. El dueño sube el mu-plugin; luego `apply-yoast.mjs` y `refresh` para regenerar CSS y contenido plano, y revisar las vistas previas (hasta entonces las vistas previas pueden mostrar CSS lazy-generado).
2. **No verificado visualmente**: no hay forma de renderizar la vista previa autenticada desde el equipo; hay que revisar en móvil y escritorio, sobre todo: CTA del hero dentro del primer viewport a 360×640, tarjetas de 2 columnas, terminal del hero y contraste de las tarjetas de precios (fondo no inspeccionado).
3. Formulario de 16 campos y microcopy "Formulario de 2 minutos": no se publican (R13); Contratar mantiene Calendar, WhatsApp, teléfono y correos. La meta description de Contratar omite "Formulario breve".
4. Copy contiene "ISO 27001" en la exclusión de la Auditoría: el validador lo bloquea; se publicó "PCI DSS o SOC 2". Confirmar con el copywriter.
5. Textos añadidos sin estar en el copy: etiquetas y títulos de sección (p. ej. "Evidencia", "Trayectoria", "Importante") y la frase de la sección de recorrido de Sobre mí; revisar.
6. Menú (propuesta del ADR 8.2), eslogan, WhatsApp Business/Chatway y publicación: G1/G2, sin tocar. Lighthouse antes (T3) y nota de QA pendientes.
7. README del repo y versión: se actualizan al publicar (las herramientas están fuera de git).

## Correcciones tras el QA (2026-11-29, borradores 8104-8110; nada publicado)

Respaldos JSON de cada borrador: antes `backups\geboartdev\2026-11-29\drafts-pre-qa\`, despues `...\drafts-post-qa-fix\`. Las 9 paginas publicadas siguen intactas (verify-drafts).

- **B1 (8105):** la tarjeta WEBSAFE (fondo #FF7B00) pasa a texto, iconos, precio y boton en negro global #000000 (8,09:1); borde del boton negro (>=3:1); hover del boton con fondo blanco y texto negro. Kit sin cambios.
- **B2 (8106):** timeline conservado con nombres reales (decision del dueno). El validador no bloquea nombres de organizaciones (se probo con un test). Ortografia corregida (sociedad, creacion, tecnologias, analisis, "a alumnos", informacion, actualizacion, bases de datos), `@media` valido y ancho fluido (`width:100%; max-width:662px`, columnas al 45%, `overflow-wrap`). Se quito el widget testimonial "La costumbre se hace ley."
- **M1 (8104):** se retira la cifra "13 sitios" (el portafolio 2063 lista 12 y la portada nombra 11); queda "Mas de 10 anos ... Ver los proyectos publicados".
- **ISO 27001 (8109):** vuelve el texto exacto del copy v2.2 ("PCI DSS, SOC 2 o ISO 27001"); el validador solo lo permite dentro de esa frase de exclusion, y "ISO 27001" suelto sigue bloqueado.
- **Contratar (8107):** sin formulario; la frase ambigua se cambia por "Para emergencias criticas en fin de semana o feriado, llama al +1 (849) 201-9391." Se retira el enlace de Skype (y el de LinkedIn, ya retirado).
- **Menores:** erratas SEO/SEM ("Analisis", "Revision y analisis", "Incluye US$150 de pauta"); gris #7A7A7A en listas y textos de SEO/SEM pasa a #404040; los precios dejan de ser H2 (ahora `div`, bajo el H3 del plan); alt informativo en el retrato de Sobre mi y alt vacio explicito en las imagenes decorativas (el alt efectivo depende de la biblioteca de medios: verificar en el render); bloque "Conoce mis inicios" de la portada eliminado; la imagen `geboart_selfy_rigth` (403, sin arreglo por REST: es un archivo de uploads) se quito del hero de 8104.
- **Efecto lateral:** al quitar ese bloque se perdia la ancla `#sobre-mi` que usa el menu 5 actual; se movio a la seccion "Lo que puedes exigirme" de la portada (validada como ancla requerida). Revisar al decidir el menu en G1.
- **Tests:** 33 de 33 en verde (se anadieron ISO en contexto, nombres reales del timeline y ortografia/@media/ancho fluido).

## Correcciones tras el review de código (2026-11-29)

Origen: [[Review - codigo FDE]]. Solo en `tools/fde/`; no se escribió en el sitio.

- **mu-plugin v0.2.0:** SHA-256 `3a22a6792dc00d05fb20c1231e049ef51e030a75702180f5aaa23b3724d634bc` (sustituye al `a6041451...`; `php -l` sin errores). Incluye filtro de tipos de HFE (I1), guardas `method_exists`/`class_exists` con 501 y `try/catch` con 500 sin mensaje (I2), guarda `GAD_FDE_LOADED` y saneador de `_elementor_version`. Subir **este** archivo; comprobar el SHA antes de subirlo. Lista de verificación manual: `mu-plugin\CHECKLIST.md`.
- **B1:** `swap.mjs`, `restore.mjs` y `menu.mjs` (más `manifests/menu-5-propuesta.json`), con dry-run por defecto, `--confirm`, deriva, instantánea `fde-respaldo-<slug>`, lista blanca, `refresh` con purga, verificación de SHA y Yoast, y salida distinta de 0 en cualquier fallo. No ejecutados contra el sitio.
- **B2:** `backup.mjs` falla si faltan las metas de Yoast (no se ejecutó el respaldo nuevo: depende de subir el plugin; usar una fecha nueva, el de 2026-11-29 queda como respaldo sin Yoast y `swap` lo rechaza).
- **I3-I6 y menores:** `apply-yoast` omite lo que ya no es draft; `lib.mjs` con timeout y reintentos de GET; `assertWritableDraft` puro y compartido; `reset-draft` exige respaldo y verifica; `--date` obligatorio en `backup-drafts`, `reset-draft` y `backup`.
- **Tests:** `node --test tests/` -> **53 de 53 en verde**, las herramientas nuevas con `fetch` simulado (WordPress en memoria), sin tocar la red.
- **Compuertas antes de G2:** subir plugin -> `refresh` 200 con CSS `file` o `inline` en los 7 borradores -> `backup.mjs --date <G2>` -> respaldo del hosting -> `swap.mjs --page 254 --date <G2>` (dry-run primero).

## Correcciones tras el re-review (2026-11-29)

- **mu-plugin v0.3.0:** SHA-256 `e21000384f5cfbaf872f0c572854b94e5ae3a5c0804d2bf15c7f0c9965ac1cd4` (`php -l` sin errores). Sustituye a la v0.2.0; subir solo este archivo y comprobar el SHA. `function_exists` en cada función; `get_meta` y `get_url` dentro del `try` con `method_exists`.
- **Bloqueante:** `--publish-new` quita el prefijo "[FDE borrador] " del título (lista blanca propia) y `verifyPage` rechaza títulos que empiecen por "[FDE".
- **Importantes:** `swap` aborta si el SHA del borrador no coincide con `base_sha256` y valida con las anclas de `PAGES[original].required` y el mapa de páginas; `restore` exige `yoast_meta_present`.
- **Menores:** `backup.mjs` no sobrescribe una fecha existente; error de `swap` tras escribir indica el comando de restore; `menu restore` reasigna `parent` a los ids nuevos.
- **Tests:** `node --test tests/` -> **62 de 62 en verde** (fetch simulado). Nada se ejecutó contra el sitio.
