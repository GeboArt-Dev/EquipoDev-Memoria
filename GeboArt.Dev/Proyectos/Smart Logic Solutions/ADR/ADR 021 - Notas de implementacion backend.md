---
tags: [smart-logic-solutions, adr, implementacion]
---
# ADR 021 - Notas de implementacion backend

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. ADR rector: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 021 - Transferencia si llego y asignacion con recepcion|ADR 021]]. Rama `feat/295-297-transferencia-llego-asignacion-recepcion` (sin commit ni push; version y novedades las hacen otros roles).

## Migraciones
- **064** (#297): `sp_Factura_Funciones_Asignacion` con la regla de recepcion (51436 / 51437; el CATCH devuelve ORDEN_NO_RECIBIDA_RECEPCION y ORDEN_NO_ASIGNABLE). Correccion de datos en dos transacciones con respaldo `MIG064_ORDEN_RECEPCION_RESPALDO` (marca RECIBIDA_POR = Migración 064 (#297)); el down revierte solo lo marcado y lo que no cambio despues. Compuertas 51445 (up) y 51446 (down, reservada).
- **065** (#295): tabla inmutable `CAJA_TRANSFERENCIA_SI_LLEGO` (2 indices unicos, trigger 51444), `fn_Caja_Transferencia_Si_Llego`, `sp_Caja_Transferencia_Si_Llego` (Informar I + Confirmar + metodo ORIGEN C + vinculo + E69 + auditoria, una transaccion), Verificar con dos columnas al final (SI_LLEGO_TRANSFERENCIA_ID, PUEDE_SI_LLEGO), CK de auditoria con TRANSFERENCIA_SI_LLEGO. Compuertas 51447 (up) y 51448 (down con registros).
- Referencias del down: `Tests/Referencias/*.pre064.sql` y `*.pre065.sql`.

## Decisiones de implementacion
- Informar, Confirmar, No_Recibida, fn_Caja_Pago_Metodo y el trigger de transiciones no se tocan: el SP nuevo los anida.
- El metodo nuevo (ORIGEN C) reemplaza al vigente; sin metodo vigente (entregada desde el panel) se deriva del monto (mixto o todo transferencia).
- `CONFIRMADA_EN` del SP sale en hora RD; el controlador lo entrega en UTC con `HoraRD.AUtc`.
- La confirmacion interna se registra con DONDE = COLA cuando la pantalla es HISTORIAL; la pantalla real queda en la tabla de vinculo.
- Capa de datos con `ConexionAutor`; validacion en C# antes del SP (VALIDACION, TRANSFERENCIA_MOTIVO); permiso `EsInterno() && PuedeConfirmar`.
- Se ajusto `Test_Trazabilidad 034 TU7` (10 a 11 acciones con ErrorJson en el bloque) por la accion nueva.

## Contratos para el frontend
- POST `Cierre_Caja/Caja_Transferencia_Si_Llego` (`transferenciaId`, `motivo` 10-500, `donde` RECEPCION|VERIFICAR|HISTORIAL): `{success, data:{siLlegoId, transferenciaNoRecibidaId, transferenciaId, nFactura, codigoId, asignacionId, estado:"CONFIRMADA", monto, metodo:"TRANSFERENCIA|MIXTO", efectivo, transferencia, confirmadaEn(UTC)}}`; error `{success:false, codigo, message}`. Ruta `Caja_Transferencia_Si_Llego` en `_ConfiguracionRutas`.
- Verificar: cada item agrega `siLlegoTransferenciaId` y `puedeSiLlego` (regla del servidor y permiso).
- Asignar individual: sin cambio de firma; `codigo` puede ser ORDEN_NO_RECIBIDA_RECEPCION u ORDEN_NO_ASIGNABLE con HTTP 200.

## Pruebas
- LocalDB: `migracion_064.ps1` 18 OK; `migracion_065.ps1` 14 OK (casos S-01..S-16, S-20: 25 OK; S-17 y S-18 en el ps1).
- CI: WhatsAppUnitTests 3305 aprobados, 0 fallidos (12 pruebas nuevas: `Tests/Asignacion/AsignacionRecepcion064Tests.cs`, `Tests/Transferencia/SiLlego065Tests.cs`); `node --test` 826 aprobados.
