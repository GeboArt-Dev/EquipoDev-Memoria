---
tags: [metm, fix]
fecha: 2026-11-19
estado: implementado-pendiente-QA-reviewer
---
# Fix - PARTICIPA, scroll y obras complementarias

[[Municipalidad En Tus Manos]]

## RCA
1. html forzaba overflow-y:scroll mientras Bootstrap solo bloqueaba body, manteniendo una segunda barra junto al modal.
2. Obras Complementarias usaba auto-fit minmax(165px,1fr) que colapsaba a una columna en el panel estrecho.
3. El grid Ninja Forms forzaba captcha y submit a filas completas; errores heredaban tamaño global y campos HTML con whitespace dejaban filas vacías.
4. No existía asociación persistida de formularios con post de origen; ver [[Fix - participa-asociacion-contexto]].

## Parche
- assets/css/victor.css: bloqueo raíz mientras modal-open, modal formulario sin scroll externo, layout footer responsive, errores compactos, obras 2x2 con minmax(0,1fr), flex-wrap y texto contenido.
- parts/shared/block_infraestructura_peatonal.php: retirado grid inline auto-fit conflictivo.
- parts/shared/block_participa.php: identifica HTML vacío con whitespace al renderizar/abrir, sin ocultar contenido multimedia.
- README/style/package/package-lock: 4.3.44; enqueue asset_version incrementado de .19 a .20.
- Cambios previos Gemini preservados. Baseline de seis archivos existente en C:/Users/geboa/AppData/Local/Temp/metm-participa-baseline-20261119. Sin commit ni despliegue.

## Verificación Dev
- tests/test-participa-layout.cjs Chrome real con CSS del proyecto e inline de infraestructura: baseline cuatro fallos; parche seis casos verdes (scroll raíz, 2x2 a 270px, texto, footer desktop, errores, móvil). PLAYWRIGHT_MODULE=C:/Users/geboa/AppData/Local/npm-cache/_npx/9833c18b2d85bc59/node_modules/playwright.
- php -d zend.assertions=1 tests/run-tests.php: suite completa verde. PHP C:/Users/geboa/AppData/Roaming/Local/lightning-services/php-8.2.35+0/bin/win64/php.exe. Sin zend.assertions=1 no tomar resultado como evidencia.
- node --test tests/test-participa-transport.cjs: 1/1 verde.
- Backend pruebas: php tests/test-participa-context.php; ver nota específica.
- WordPress vivo en http://metm.local/junta-municipal/junta-de-distrito-municipal-de-villa-elisa-d-m/?tab_active=gestion, Chrome 1280x900 y 375x740: root overflow hidden, modal overflow hidden, captcha/submit base alineada desktop, móvil modal width/scrollWidth 375 y modal-body 349 sin desborde horizontal.
- before:submit ejecutado sin envío en modelo NF real: post_id 2467 y firma presentes.
- Capturas temporales: metm-participa-desktop.png y metm-participa-mobile.png en Temp.
- No envío real, correo ni escritura submissions. QA y reviewer pendientes del orquestador.
## Verificación WordPress final
- Chrome móvil 375px: Obras Complementarias ancho/scrollWidth 269px; cuatro tarjetas en dos filas (top 1838/1951, left 53/194); ninguna tarjeta con overflow horizontal. Captura Temp/metm-obras-mobile.png.
- Los dos campos HTML vacíos renderizados tarde por NF ahora tienen display:none mediante observador acotado a formularios. Captura móvil actualizada.
