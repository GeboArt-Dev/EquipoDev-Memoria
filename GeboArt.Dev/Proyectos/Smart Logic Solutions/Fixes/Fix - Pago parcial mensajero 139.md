---
tags: [smart-logic-solutions, fix]
---
# Fix - Pago parcial mensajero 139

Índice: [[Proyectos/Smart Logic Solutions/Inicio]]

Issue #139: en /Delivery/Home (Por entregar) una factura con pago parcial (ej. MG-D18995) mostraba "Cobrar al cliente RD$ 1,525.00" sin descontar lo pagado.
Worktree `quizzical-golick-ef0315`, rama `fix/139-pago-parcial-mensajero` (sobre v2.20.2). Sin commit ni push.

## RCA
- Verificado en el código: el formulario envía `PAGO` (`Home_Empresas.js`), `sp_Factura_Delivery_Guardar` (001) lo inserta y actualiza, y ningún SP/migración lo pone en cero (recepción, asignación, "Quitar"/reasignación solo leen `PAGO`). El SP vigente de la lista es el de la 043 (sobrescribe la 026 y la 038) y calcula `COBRAR_CLIENTE = TOTAL - ISNULL(PAGO,0)`. El cobro de la recepción ya exige el pendiente desde la 029.
- No se pudo reproducir con datos reales de MG-D18995 (sin acceso a la BD de development). Si en esa orden `PAGO` quedó en 0, el origen es el dato guardado, no la lista: la causa de código encontrada es el campo "Monto Pago Parcial", que usaba la clase `solo-numeros` (borra el punto decimal): un pago con centavos (525.50) se guardaba como 52550, y la validación `pagoFinal >= total` lo rechazaba o el valor quedaba mal.
- Además la tarjeta del mensajero mostraba un único recuadro "Cobrar al cliente", sin total ni pagado, por lo que el mensajero no podía comprobar el descuento.
- Pendiente de confirmar con el dueño: el valor de `FACTURA_DELIVERY.PAGO` de MG-D18995 en la BD (`SELECT TOTAL, PAGO FROM FACTURA_DELIVERY WHERE NFACTURA = 'MG-D18995'`).

## Cambio
- `Js/Mensajero/Mensajero_Pago.js`: `montosDe` (total, pagado, pendiente = TOTAL - PAGO mínimo 0, respaldo en COBRAR_CLIENTE), `htmlCobro` (Total, Pagado anteriormente, Cobrar al cliente; "Ya está pagada" si no hay pendiente) y `textoCobro` (frase de la confirmación al entregar con el pendiente); `pendienteDe` usa `montosDe`.
- `Js/Mensajero/Mensajero.js`: la tarjeta y el diálogo de Entregar usan esas funciones; la hoja de transferencia usa el pendiente.
- `CSS/Mensajero/Mensajero.css`: `.mj-cobro-detalle`.
- `Views/Home_Empresas/_Registrar_Editar_Factura_Delivery.cshtml`: `txtPagoParcial_F_D_R_M` pasa de `solo-numeros` a `solo-decimales`.
- Novedades: `Js/Notas_Version.js` (entrada 2.20.3, Corregido; pago parcial con centavos para Cliente e Interno, "Dónde: Registro de orden › Entrega a domicilio") y clave `NOVEDADES` de `Js/Tutor.js` (Cliente, Interno y Delivery `2026-12-v2203`; `notas-version.test.js` ya no fija la clave Cliente). README: registro v2.20.3 y 2631 pruebas. `validar-nota.mjs` no arrancó (error de subcomando del script); se revisaron a mano límite de 120 caracteres y términos prohibidos.

## Migración
Ninguna (el SP ya era correcto). No se usó número de migración; la siguiente libre sigue siendo la 045.

## Tests
- `Tests/Mensajero/mensajero-pago.test.js`: 7 pruebas nuevas (#139).
- `Tests/WhatsAppUnitTests.cs`: `Test_Mensajero139_PagoParcial_Total_Pagado_Pendiente`.
- MSBuild Debug: OK. C# (WhatsAppUnitTests): 2631 aprobados, 0 fallidos. JS (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja, Ordenes): 950 pass, 0 fail.

## Prueba en development (2026-12-14, v2.20.5)
- Factura de prueba SLS-D19485 (MANDADOS SLS): total 1,525.00, pago parcial 525.50 (centavos aceptados).
- Hoja de despacho: "cobrar RD$ 999.50". Tras recepción, PAGO sigue en 525.50.
- Asignada a geboartdev: tarjeta muestra Total 1,525.00, Pagado anteriormente 525.50, Cobrar al cliente 999.50.
- Entregar propone "Cobra RD$ 999.50 (el cliente ya pagó RD$ 525.50)" (cancelado, sin entregar).
- MG-D18995 no existe en development (dato de producción): causa original sin confirmar.
