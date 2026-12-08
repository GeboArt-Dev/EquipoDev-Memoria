---
tags: [SLS, qa]
tipo: qa
fecha: 2026-12-04
version: 2.2.0
veredicto: APROBADO (vuelta 2, B-01 cerrado)
---

# QA - Etiquetas de despacho multi-tamaño

Proyecto: [[SLS]] · Spec: [[Spec - Etiquetas de despacho multi-tamaño|Spec]] · ADR: [[ADR 003 - Etiquetas de despacho multi-tamaño|ADR 003]] · UX: [[UX - Etiquetas de despacho multi-tamaño|UX]] · Implementación: [[Implementacion - Etiquetas de despacho multi-tamaño|Implementación]]

## Veredicto: **APROBADO**

Todos los criterios automatizables pasan. Hay 1 observación (B-01, severidad Baja) y un checklist manual con etiquetadora real que queda pendiente para el dueño (sección 6). HU-06 (4x6) se trató como Must.

## 1. Resultados de ejecución

| Suite | Comando | Resultado |
|---|---|---|
| Q-01 modelo puro | `node --test "Tests/Etiquetas/*.test.js"` | 28/28 OK (18 del dev + 10 añadidos por QA) |
| Q-02 estructurales C# | Build `MSBuild SLS_MVC.sln -p:Configuration=Debug` + `csc` como en `.github/workflows/backend-iis-deploy.yml` + `WhatsAppUnitTests.exe` | 51 aprobados, 0 fallidos (5 son `Test_Etiquetas003_*`) |
| Verificación visual automatizada (Chrome y Edge headless, JS/CSS reales) | `run.js` (ver sección 4) | 54 ejecuciones (27 Chrome + 27 Edge): 54/54 PDF de 1 página con el tamaño exacto; 0 elementos fuera del marco; 0 bloques recortados; 1 solo bloque de pago |

Tests añadidos por QA en `Tests/Etiquetas/etiqueta-despacho-modelo.test.js`: CA-04.1/04.2/04.3 vía `construir` (sin total ni abono), CA-10.1, CA-03.1/03.6, CA-03.3 (el modelo no recorta), entrada nula, CA-09.2, CA-01.1, QR ≥ 0,75 mm/módulo en 3x4 y coherencia CSS-modelo (medidas, QR, monto, zona y límites de líneas de la spec P-05, texto ≥ 7 pt). En `Tests/WhatsAppUnitTests.cs`: parcial con 3 tamaños, un único bloque de pago y plantilla sin `style` ni `id`; vistas viejas eliminadas, 4 archivos nuevos en disco y en el csproj, ruta única `etiqueta_despacho`; sin `imprimirEtiqueta`, `width: 45, height: 45`, `#txtFecha`, `sls_etiqueta_tamano`, `innerHTML =` ni `.html(`; CSS sin px y con medidas/QR/líneas esperadas; orden de carga CSS, modelo, render, Home_Empresas.js.

## 2. Tabla de verificación

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| CA-01.1 Primera vez 4x4 y 3 opciones | Q-01 `normalizarTamano`, `CA-01.1`; Q-02 parcial (3 radios); visual: `localStorage` vacío abre 4x4 | OK |
| CA-01.2 Recuerda el tamaño | Visual: tras Imprimir `localStorage` = tamaño elegido (27/27); lectura con lista blanca en Q-01 | OK (recarga real pendiente en 6.5) |
| CA-01.3 Cambio de tamaño sin cerrar modal | Código `CambiarTamano` (render sin recargar); no medido en tiempo con humano | OK parcial (ver 6.5) |
| CA-01.4 Procesar y tabla muestran lo mismo | Q-02: ambas funciones delegan en `EtiquetaDespacho.Abrir` | OK |
| CA-02.1 / CA-02.4 Nada fuera del marco (3 tamaños, datos al máximo) | Visual: 8 casos x 3 tamaños x 2 navegadores, medición geométrica y PNG revisados | OK (B-01 aparte) |
| CA-02.2 / CA-02.5 Mismo estilo que la 4x4 | Revisión de PNG: mismos logos, iconos, bordes redondeados, pastilla negra | OK (validación del dueño pendiente, 6.8) |
| CA-02.3 / CA-05.3 Tamaño en papel ±1 mm | Visual: MediaBox 216x288 / 288x288 / 288x432 pt en 54/54 PDF | OK |
| CA-03.1 Cuatro datos con rótulo | Visual PNG + Q-01 `construir` | OK |
| CA-03.2 Zona/Notas vacías ocultan la fila | Q-01 `construir`; PNG caso `dom-minimo` | OK |
| CA-03.3 Límites de líneas y "…" | Q-01 coherencia CSS-modelo (1/1/2, 2/2/3, 1/2/2, 2/2/3); PNG con 100/300/60/250 caracteres muestran "…" | OK |
| CA-03.4 Zona es el texto mayor del destinatario | Q-01 `dimensiones` (zona 11/12/16 pt > destinatario 9/10,5/12 pt en CSS) | OK |
| CA-03.5 Reimpresión = Procesar | Q-01 `Procesar y Reimpresion ... mismo modelo` | OK |
| CA-03.6 Nacional sin Notas | Q-01 + PNG `nacional` y `nac-max` | OK |
| CA-04.1 PAGO 0 solo COBRAR | Q-01 + visual (`pagos=1`, variante COD) | OK |
| CA-04.2 PAGO >= TOTAL solo PAGADA | Q-01 + visual (`dom-pagada`, `dom-max-pagada`) | OK |
| CA-04.3 Parcial 1500/500 = RD$ 1,000.00 | Q-01 (3 tests) + PNG | OK |
| CA-04.4 Nacional sin bloque de cobro | Q-01 + visual (`pagos=0`) | OK |
| CA-04.5 Bloque de pago entero dentro del marco | Visual: `pagoDentro=true` en todos | OK (B-01 aparte) |
| CA-05.1 3x4 completa (2 logos, QR, etc.) | PNG 3x4 | OK |
| CA-05.2 Datos >= 7 pt, monto >= 14 pt | Visual: datos 7,5 pt; monto 14 pt (3x4) | OK (B-01: no cabe con montos de 7 cifras) |
| CA-06.1 4x6 completa, una página | PNG + PDF 288x432 pt, 1 página | OK |
| CA-06.2 / CA-06.3 Monto, zona y QR >= 4x4 | Q-01 `dimensiones` | OK |
| CA-07.1 QR 10/10 con lector real | No automatizable | PENDIENTE (6.7) |
| CA-07.2 QR >= 20 mm en 3x4 | Q-01 `dimensiones` y coherencia CSS | OK |
| CA-08.1 / CA-08.2 Una página, sin blancos | Visual: 54/54 PDF con 1 página vía `Page.printToPDF` con `preferCSSPageSize` | OK (diálogo real pendiente, 6.2) |
| CA-09.1 Vista previa fiel | Misma CSS y mismo nodo; PNG de modal vs impresión equivalentes | OK |
| CA-09.2 4x6 entera en 1366x768 sin scroll | Visual: escala 73 %, sin scroll en modal ni cuerpo (`scrollModal=false`) | OK |
| CA-10.1 Fecha de la factura | Q-01 `normalizarFecha`, `construir`; Q-02 sin `#txtFecha` | OK |
| Q-04/Q-05 README, versión, cabeceras | README sección 9 y registro v2.2.0; `VERSION` y `Web.config` en 2.2.0; cabeceras presentes en los 2 JS | OK |

## 3. Visual Definition of Done (modal sobre Home Empresas)

- Layout: modal Bootstrap con selector, ayuda, vista previa y pie; no aplica Bento/App Shell ni gráficas (ADR 003 sección 3).
- Iconografía vectorial coherente (Font Awesome SVG) visible en el PDF; pastilla COBRAR/PAGADA negra rellena.
- Estados: carga ("Preparando…" con spinner y botón deshabilitado), vacío (filas ocultas, `dom-minimo`), error (aviso de QR / desborde, `Global.notificar_error`), éxito (modal se cierra tras `print()`), deshabilitado (botón mientras prepara). Revisado en código; no se forzó el estado de error del QR ni del logo roto en navegador.
- Accesibilidad: `role="radiogroup"` con rótulo, `aria-live`, botones de 44 px, foco al abrir y al cerrar (código). Contraste y navegación por teclado no medidos con herramienta (ver 6.10).

## 4. Evidencias

Carpeta en el vault: `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\SLS\QA\Evidencias-Etiquetas-despacho\` (muestra; incluye `run.js`, `harness.html` y `resultados-chrome.json` / `resultados-edge.json`). Conjunto completo (54 PDF, 108 PNG, 54 HTML capturados) en `C:\Users\geboa\AppData\Local\Temp\claude\s\324628437535\scratchpad\qa-etiquetas\{pdf,png,html}\`.

Método: `harness.html` carga `Content/bootstrap.css`, `CSS/Etiqueta_Despacho.css`, jQuery, Bootstrap, Font Awesome SVG y `qrcode.min.js` reales, el parcial real (Razor reducido a quitar comentarios y `~/`) y el `Etiqueta_Despacho.js` real. Con Chrome 147 y Edge headless (CDP) se abre cada tamaño x caso, se mide, se pulsa Imprimir, se captura el documento exacto que el módulo escribe en el iframe (mismo `@page`, `<base>`, CSS y hoja) y ese documento se pasa a PDF (`printToPDF`, `preferCSSPageSize`) y PNG (medios `print`, 4x). Casos: `dom-cod-parcial`, `dom-pagada`, `nacional`, `dom-max-cod`, `dom-max-pagada`, `nac-max`, `dom-max-sinespacios` (cadenas sin espacios), `dom-monto-6cifras`, `dom-minimo`. Máximos: Descripción 100, Notas 300, Zona 60, Dirección 250, Destinatario 60.

PNG representativos (impresión, Chrome):
- 3x4: `...\Evidencias-Etiquetas-despacho\chrome-3x4-dom-max-cod-impresion.png`
- 4x4: `...\Evidencias-Etiquetas-despacho\chrome-4x4-dom-max-cod-impresion.png`
- 4x6: `...\Evidencias-Etiquetas-despacho\chrome-4x6-dom-max-cod-impresion.png`
- Vista previa 4x6 en 1366x768: `...\chrome-4x6-dom-cod-parcial-modal.png`

## 5. Bugs / observaciones

**B-01 (Baja): el monto de COBRAR no cabe en la 3x4 con 7 cifras.**
- Pasos: abrir etiqueta de domicilio, tamaño 3x4, TOTAL 1,234,567.89 y PAGO 0,01 (saldo RD$ 1,234,567.88) o TOTAL 123,456.00 y PAGO 0.
- Esperado: todo el bloque de pago dentro del marco (CA-02.4, CA-04.5) con monto >= 14 pt (CA-05.2).
- Obtenido: con 7 cifras el texto (`scrollWidth` 178 px frente a `clientWidth` 156 px) cruza el borde derecho del marco; con 6 cifras (RD$ 123,456.00) queda a ras del borde del bloque (160 vs 156 px) sin cruzar. En 4x4 y 4x6 el monto se reduce y cabe. Evidencia: `chrome-3x4-dom-max-cod-impresion.png` y `chrome-3x4-dom-monto-6cifras-impresion.png`.
- Causa probable: `ajustarFuentes` (`Etiqueta_Despacho.js` 192-205) no baja del mínimo `data-etq-min-pt="14"` (`_Etiqueta_Despacho.cshtml` línea 124) y `.etq-pago__monto` es `white-space: nowrap` (`Etiqueta_Despacho.css` 290-296); además `resolverDesborde` no detecta este desborde horizontal (no avisa).
- Severidad Baja: un pedido de RD$ 1.000.000 o más es poco realista; no bloquea. Sugerencia: permitir bajar a ~11 pt cuando el monto tenga 7 o más cifras, o avisar con el `alert-warning` existente.

Observaciones sin severidad: (a) `dom-minimo` sin logo de la empresa deja el logo SLS a la derecha y el hueco a la izquierda (comportamiento del ADR); (b) la medición `truncado` del script marca true en textos de una línea por redondeo de subpíxel, sin recorte visible en los PNG; (c) el README citaba "actualmente 2.1.0" y se corrigió a 2.2.0.

## 6. Qué NO se pudo verificar y checklist manual para el dueño

Sin etiquetadora real ni diálogo de impresión del sistema (`print()` se interceptó para capturar el documento; el PDF lo generó el motor de Chrome/Edge, no un driver):

1. [ ] Imprimir en la etiquetadora real los 3 tamaños: sin páginas en blanco, sin desalineación del rollo, márgenes no imprimibles del driver (riesgo R-02), escala 100 %.
2. [ ] Diálogo de impresión en Chrome y Edge con impresora PDF fijada a cada tamaño: vista previa de 1 página vertical (CA-08.2).
3. [ ] Medir en el papel: 76,2 x 101,6, 101,6 x 101,6 y 101,6 x 152,4 mm (±1 mm) y QR de 20/22/30 mm.
4. [ ] Legibilidad en térmica (203 dpi): texto de 7,5 pt, rótulos de 6 pt y la pastilla negra rellena.
5. [ ] Selector en la app real: primera vez 4x4, recordar 4x6 tras recargar, cambio de tamaño sin cerrar el modal (< 1 s), Escape cierra, foco vuelve al botón Imprimir.
6. [ ] Reimpresión desde la tabla vs "Procesar" con datos reales (la fila de `sp_Factura_*_Consultar` trae `ZONA`, `DESCRIPCION`, `NOTA`; depende de que producción tenga la migración 001), fecha de la factura.
7. [ ] QR: escanear 10/10 con el lector de SLS desde un impreso 3x4 (CA-07.1), con NFACTURA reales (más de 14 caracteres usan versión 2, riesgo R-03).
8. [ ] Validar las capturas antes/después de la 4x4 y las de 3x4 y 4x6 (CA-02.2, CA-02.5).
9. [ ] Logo de cliente inexistente: se oculta y no bloquea Imprimir más de 3 s (no forzado en navegador).
10. [ ] Accesibilidad con lector de pantalla y teclado; vista previa 4x6 en una pantalla real de 1366x768 (la escala depende del alto útil del navegador, aquí 73 %).
11. [ ] Safari/Firefox no están en el alcance (spec P-10: Chrome y Edge).

Archivos de producción no modificados por QA. Cambios de QA: `Tests/Etiquetas/etiqueta-despacho-modelo.test.js`, `Tests/WhatsAppUnitTests.cs`, `README.md`, y la versión 2.2.0 en `VERSION` y `CapaPresentacionAdmin/Web.config` (mismo efecto de `scripts/bump-version.ps1` sin commit ni tag; el script en dry-run reporta `current_version=2.2.0`, y en CI sería override manual `v2.2.0`). Sin commit ni push.

## Vuelta 2 (post-review: B-01, M-01, M-02, nits)

**Veredicto vuelta 2: APROBADO.** B-01 queda cerrado; sin bugs nuevos. El checklist manual de la sección 6 sigue pendiente para el dueño.

| Verificación | Resultado |
|---|---|
| `node --test "Tests/Etiquetas/*.test.js"` | 28/28 OK |
| Build `MSBuild SLS_MVC.sln Debug` + `csc` + `WhatsAppUnitTests.exe` (como el workflow) | 51 aprobados, 0 fallidos |
| 54 ejecuciones (3 tamaños x 9 casos x Chrome 147 / Edge), JS/CSS actuales | 54/54 PDF de 1 página con MediaBox exacto (216x288, 288x288, 288x432 pt); `fuera`=0, `textoFuera`=0, `recortados`=0 (modal e impresión); bloque de pago único (1 en domicilio, 0 en nacional); tamaño guardado en `localStorage` 54/54; sin scroll en modal |
| B-01: 3x4 `dom-max-cod` (RD$ 1,234,567.88) y `dom-monto-6cifras` (RD$ 123,456.00) | OK: monto completo dentro del marco en Chrome y Edge (PNG revisados). `scrollWidth` ya no excede `clientWidth`; el monto queda en 14 pt (CA-05.2 cumplido) y se parte en dos líneas ("RD$" / cifra) dentro del bloque, con `pagoDentro=true` |
| M-01: Imprimir con la nueva espera del `<link>` (`enlaceCss.sheet` / load / error con límite) | OK: documento capturado con `<link ...Etiqueta_Despacho.css>` y hoja; PNG de impresión con estilos completos (54/54) |
| M-02: impresiones repetidas (`dbl.js`) | OK en Chrome y Edge: 3 ciclos Abrir/Imprimir seguidos sin error ni notificación; el iframe se reemplaza (siempre 1, no se acumula); doble `Imprimir()` inmediato: una sola impresión, sin error |

Observación menor (no bloquea): el monto de 7 cifras en 3x4 se resuelve partiendo en dos líneas ("RD$" / cifra); es legible y queda dentro del marco, pero conviene validarlo en la térmica real (6.4). El iframe de la última impresión permanece hasta `afterprint` o 120 s (diseño de M-02); el stub de `print()` del harness no dispara `afterprint`, por lo que la limpieza por ese evento no se midió.

Evidencias vuelta 2 (vault `QA\Evidencias-Etiquetas-despacho\`): `chrome-3x4-dom-max-cod-impresion.png`, `edge-3x4-dom-max-cod-impresion.png`, `chrome-3x4-dom-monto-6cifras-impresion.png`, `edge-3x4-dom-monto-6cifras-impresion.png`, `run.js`, `dbl.js`, `resultados-*.json`. Conjunto completo en `C:\Users\geboa\AppData\Local\Temp\claude\s\324628437535\scratchpad\qa-etiquetas\{pdf,png,html}\`. Sin cambios en código de producción.


## Vuelta 3: ajuste de diseño del dueño (aire entre campos y pie "¡GRACIAS POR TU COMPRA!")

**Veredicto vuelta 3: APROBADO.** Sin bugs nuevos.

| Verificación | Resultado |
|---|---|
| `node --test "Tests/Etiquetas/*.test.js"` | 28/28 OK |
| Build `MSBuild SLS_MVC.sln Debug` + `csc` + `WhatsAppUnitTests.exe` | 51 aprobados, 0 fallidos |
| 54 ejecuciones (3 tamaños x 9 casos x Chrome / Edge) | 54/54 PDF de 1 página con MediaBox exacto; `fuera`=0, `textoFuera`=0, `recortados`=0, desbordes=0 (modal e impresión); pago único (1 domicilio / 0 nacional); sin avisos de desborde; tamaño guardado 54/54 |
| (a) Pie visible con datos normales/cortos y espacio repartido | OK: pie visible en 54/54 (domicilio y nacional, 3 tamaños). Hueco máximo entre campos en casos normales: 11-33 px en 3x4/4x4 y 28-42 px en 4x6, repartido entre todos los campos (PNG revisados), sin bloque vacío concentrado. Caso `dom-minimo` (sin zona, nota, contenido ni celular): hueco de 102-166 px, esperable al faltar campos; no es caso real |
| (b) Pie ocultado por la escalera (`etq-red-pie`) | Ninguno: 0/54 casos activan algún escalón de la escalera (ni siquiera con campos al máximo) |
| (c) Truncado con campos al máximo vs vuelta 2 | Sin regresión: ninguna caja de líneas con `truncado` nuevo ni con menos líneas que en vuelta 2 (comparación automática caso a caso, Chrome y Edge). El mínimo hueco con campos máximos en 4x4 es 2,8 px (justo, pero sin desborde) |

Observación menor (no bloquea): en 4x4 con campos al máximo el margen entre campos es de solo ~3 px; cualquier fuente de impresora con métricas mayores activaría primero el ocultado del pie (comportamiento previsto). Validar en térmica real (checklist sección 6 sigue pendiente).

Evidencias: `C:\Users\geboa\AppData\Local\Temp\claude\s\324628437535\scratchpad\qa-etiquetas\{pdf,png,html}\`, `an.js`, `run.js` (ampliado con medición de pie, escalera y huecos), `resultados-*.json`. Sin cambios en código de producción.
