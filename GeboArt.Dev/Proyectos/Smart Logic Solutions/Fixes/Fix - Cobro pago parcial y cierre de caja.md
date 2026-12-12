---
tags: [Smart Logic Solutions, fix]
---
# Fix - Cobro de facturas con pago parcial y total esperado del cierre de caja

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #116 · Rama `fix/116-cobro-pago-parcial-cierre-caja` (sin commit) · Versión 2.11.9 (parche) · Migración 029
Fecha: 11/12/2026

## Causa raíz
Código original de julio; ningún cambio reciente lo introdujo.
- `FACTURA_DELIVERY.PAGO` es lo que el cliente pagó por adelantado; lo pendiente de cobro es `max(TOTAL - PAGO, 0)` (igual que `COBRAR` en `CapaEntidad/Despacho.cs`). EFECTIVO y TRANSFERENCIA son lo cobrado al recibir.
- Recepción individual (`Home_A_F_D_Asignacion.js`): el modal mostraba y validaba contra el TOTAL (pedía cobrar de más) y `sp_Factura_Delivery_Recibir_NFactura` guardaba lo tecleado sin validar.
- Recepción masiva: `sp_Factura_Delivery_Recibir_Masivo` repartía en cascada hasta el TOTAL e ignoraba el PAGO; el modal de "Recibir todas" pedía la suma de TOTAL (`sp_Factura_Delivery_Asignacion_Consultar_Total`).
- Cierre (`Cierre_Caja.js`): el esperado era `TOTAL - PAGO` en lugar de `TOTAL_RECOLECTADO` (= EFECTIVO + TRANSFERENCIA), se guardaba ese valor, la DIFERENCIA se guardaba sin signo (se leía del texto "RD$ X (Faltante)") y se comparaban decimales con `===`.

## Cambios
- Cierre: esperado y valor guardado = `TOTAL_RECOLECTADO` del SP; DIFERENCIA = físico - esperado con signo (negativo = faltante); comparaciones redondeadas a 2 decimales (`GestionCierre_Caja.Utiles`); el mensaje del ticket (CUADRADO/FALTANTE/SOBRANTE) se calcula con números, no comparando textos. Historial, Conciliación de pagos y `sp_Factura_Reporte_Conciliacion_Pagos` ya trataban el signo y no cambian. Los cierres ya guardados no se migran. La regla existente que impide guardar un cierre con faltante se conserva.
- Recepción individual: el modal muestra Total factura, Pagado por adelantado y Pendiente a cobrar; exige que EF + TR sea exactamente el pendiente. Decisión: no se conserva ningún margen por mayores, porque el modal no tenía cálculo de vuelto ni otro motivo funcional; un monto mayor se rechaza.
- Migración `029_cobro_pago_parcial` (ALTER, con down): `sp_Factura_Delivery_Recibir_NFactura` valida en el servidor (RESULTADO 0 y mensaje en español, antes de la transacción); `sp_Factura_Delivery_Recibir_Masivo` reparte hasta el pendiente; `sp_Factura_Delivery_Asignacion_Consultar_Total` suma el pendiente. Down = definiciones de la 008 (iguales al volcado anterior). Volcados de los 3 SP actualizados (UTF-16).
- Las variantes `_Pagada` no se tocan. CN/CD de entrega no validaban montos más allá de "mayor que 0"; no se cambiaron.
- Novedades v2.11.9 en `Notas_Version.js` y clave `2026-12-v2119` en `Tutor.js`; README actualizado. Posible choque con la nota 2.11.9 de la rama del #114 (mismo número y misma clave).

## Ajustes tras la revisión de código
- `sp_Factura_Delivery_Recibir_Masivo` rechaza (RESULTADO 0, antes de la transacción) un efectivo + transferencia distinto del pendiente total del rango; "Recibir todas" exige igualdad exacta redondeada a 2 decimales con mensaje de menor o mayor.
- `Consultar_Total` y el masivo comparten el filtro `TOTAL > PAGO + EFECTIVO + TRANSFERENCIA` con ISNULL.
- `sp_Factura_Delivery_Recibir_NFactura` rechaza una factura con TOTAL nulo ("no tiene total registrado"); si la factura no existe sigue el mensaje de "no existe".
- `CN_Cierre_Caja.CalcularDiferencia` recalcula DIFERENCIA en el servidor. El bloqueo de guardar con faltante se conserva; la nota de versión y el README ya no dicen que guarda el faltante.
- Fuera de alcance: `Conciliacion_Pago.js` líneas 248-250 (fix aparte).

## Pruebas
- `Tests/Recepcion/RecepcionPagoParcialTests.cs` (19 casos nuevos de C#: validación del individual, reparto masivo, total pendiente, down textual, volcados, validación offline del DbMigrator y 4 batches, sin validación de signo en CN/SP del cierre) y `Tests/Recepcion/recibo-pago-parcial.test.js` (16 casos: pago parcial, sin pago, pagada, PAGO > TOTAL, redondeo, signo de la diferencia, esperado y guardado del cierre).
- Resultado: 1988 de C# y 436 de JS en verde; compilación Debug sin errores.
- Pendiente: prueba manual en localhost tras aplicar la 029 (no se ejecutó nada contra base de datos).
