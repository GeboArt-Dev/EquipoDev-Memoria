---
tags: [smart-logic-solutions, dev]
---
# Dev - Entrega 2 Cierre contratos (backend frente a frontend)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Backend en [[Fixes/Dev - Entrega 2 Cierre backend]]; frontend en [[Fixes/Dev - Entrega 2 Cierre frontend]].

## Emitido exactamente como lo espera el frontend
1. `Mensajero/Facturas`: `TRANSFERENCIA_ID`, `TRANSFERENCIA_MONTO`, `TRANSFERENCIA_ESTADO` y `PAGO_ESTADO` (PENDIENTE, POR_CONFIRMAR, CONFIRMADO o NO_RECIBIDA). Propiedades planas en mayúsculas, sin objeto anidado.
2. `Cierre_Caja_Transferencias_Verificar`: cada item lleva `transferenciaId`, `codigoId`, `asignacionId`, `cierreId`, además de `acciones {confirmar, noRecibida}` y `puedeMarcarNoRecibida` (por fila); la respuesta incluye `puedeConfirmar` y `puedeMarcarNoRecibida` (administrador). Enmienda 1: ya no se envían `puedeAnular` ni `acciones.anular`. En una fila CONFIRMADA de «suman» `acciones.noRecibida` y `puedeMarcarNoRecibida` son true solo para administradores; en una por confirmar `noRecibida` sigue siendo de quien puede confirmar.
3. `Caja_Recepcion_Consultar`: si todas las órdenes están por confirmar responde éxito con `ordenes` vacío y `transferencias {confirmadas {total, items}, porConfirmar [], noRecibidas []}`; incluye `puedeConfirmar`; a ciegas el `pendiente` de las por confirmar va en null. Cada orden trae `transferenciaConfirmada` y `efectivoOrden` (no a ciegas).
4. `Pagos_Por_Confirmar`: añade `TransferenciaId`, `AsignacionId`, `MontoTransferencia`, `EfectivoRestante`, `Origen`, `FormaBot`, `ConComprobante`.
5. Confirmar sin monto; No recibida con motivo de 10 a 500; una confirmada pasa a No recibida solo por un administrador (misma ruta `Caja_Transferencia_No_Recibida`); con la orden en un cierre válido responde `TRANSFERENCIA_EN_CIERRE` con `cierreId` y la pantalla abre Rehacer con `transferencia { operacion: "NO_RECIBIDA", transferenciaId, motivo }` (el motivo propio, si viene, reemplaza al del cierre; la autorización es del cierre y de nivel ADMIN).

## Rutas nuevas
- `Cierre_Caja/Caja_Transferencia_Confirmar` (POST): `transferenciaId?`, `asignacionId?`, `codigoId?`, `donde?` (opcional). Respuesta `{success, data {transferenciaId, nFactura, codigoId, estado, monto}}`.
- `Cierre_Caja/Caja_Transferencia_No_Recibida` (POST): igual más `motivo`. Por confirmar: cualquiera con permiso de confirmar. Confirmada: solo administrador (sin permiso: `SIN_PERMISO` y 403 sin constancia de acceso); con cierre: `TRANSFERENCIA_EN_CIERRE`. Respuesta `{success, data {transferenciaId, nFactura, codigoId, estado: NO_RECIBIDA, monto}}`; el mensajero recibe el aviso NO_RECIBIDA solo si la orden no estaba recibida.
- `Caja_Transferencia_Anular` ya NO existe (enmienda 1, migración 044).
- `Mensajero/Pago_Transferencia_Informar` (POST): `nfactura`, `monto?`. Respuesta `{resultado, data {transferenciaId, nFactura, estado, monto, efectivoRestante}}` o `{resultado:false, mensaje}`.
- `WhatsAppBot/Pago_No_Recibida` (POST): `codigoId`, `motivo`. `Pago_Confirmar` ahora devuelve `monto` y `transferenciaId`. `Comprobante` lo ve cualquier interno.

## Diferencias a cotejar
- Sin 403 vacío: sin permiso las tres acciones responden 403 y dejan constancia de acceso.
- Códigos de error nuevos del servidor: TRANSFERENCIA_MONTO_INVALIDO, _YA_INFORMADA, _NO_ENCONTRADA, _ESTADO_INVALIDO, _MOTIVO (ADR 015; antes salia como _MOTIVO_INVALIDO y la pantalla no lo reconocia), _ORDEN_NO_VALIDA, TRANSFERENCIA_YA_CONFIRMADA, TRANSFERENCIA_EN_CIERRE (con `cierreId`), RECEPCION_TRANSFERENCIA_POR_CONFIRMAR (con `nFactura`), RECEPCION_TRANSFERENCIA_NO_CONFIRMADA.
- `donde`: el frontend ya lo envía desde la recepción (RECEPCION).
- Tras confirmar o marcar no recibida el servidor avisa al mensajero por el hub (mejor esfuerzo) con estado CONFIRMADO o NO_RECIBIDA.

## Contrato real capturado (ronda de correccion tras QA)
- `Tests/CierreCaja/Integracion/Entrega2ContratoIntegracion.cs` (+ `ejecutar_043_contrato.ps1 -Base qa136_x`) invoca los controladores reales sobre LocalDB y escribe en `Tests/CierreCaja/contrato/`: `informar`, `informar-error`, `mensajero-facturas` (y `-resuelto`, `-final`), `verificar-043`, `verificar-con-cierre`, `pagos-por-confirmar`, `recepcion-consultar-mixta`, `recepcion-consultar-todo-por-confirmar`, `transferencia-confirmar`, `-no-recibida`, `-no-recibida-error`, `-no-recibida-confirmada`, `-no-recibida-confirmada-sin-permiso`, `-no-recibida-en-cierre`, `-sin-permiso`, `rehacer-no-recibida` (borradas: `transferencia-anular*` y `rehacer-anular`).
- `Tests/CierreCaja/entrega2-contrato-real.test.js` (12 pruebas) pasa esos JSON por el JS real de Mensajero, Verificar, Recepcion y Pagos por confirmar.
- Hallazgo del contrato real: el codigo 51414 salia como `TRANSFERENCIA_MOTIVO_INVALIDO` y las pantallas (y el ADR 015) esperan `TRANSFERENCIA_MOTIVO`; corregido en el servidor.

## Frontend, Enmienda 1 (sin Anular) - supuestos del frontend
- Verificar: la fila CONFIRMADA ofrece «Marcar no recibida» solo si `acciones.noRecibida` es true y la respuesta trae `puedeAnular` (o `puedeMarcarNoRecibida`) en true (administrador). Llama a `Caja_Transferencia_No_Recibida { transferenciaId, codigoId, asignacionId, motivo }`.
- Con `cierreId` en la fila, o si el servidor responde `TRANSFERENCIA_EN_CIERRE` (con `cierreId`), abre Rehacer enviando `transferencia: { operacion: "NO_RECIBIDA", transferenciaId, motivo }`.
- Ya no existe `Caja_Transferencia_Anular` en rutas ni `ANULAR` en Rehacer. `entrega2-contrato-real.test.js` (E2R-4, E2R-5, E2R-10, E2R-11, E2R-12) reescrito por el backend contra las fixtures nuevas (12 de 12 en verde).

## Enmienda 1 (13/12/2026) - contrato final del backend
- Nombre final del permiso: `puedeMarcarNoRecibida` (raíz de la respuesta de Verificar y por fila). `puedeAnular` ya no se envía.
- Código si la fecha ya tiene cierre: `TRANSFERENCIA_EN_CIERRE` (el existente, 51418) con `cierreId` en la raíz; mensaje «Esta orden está en el cierre N.º X. Para marcarla como no recibida hay que rehacer ese cierre con autorización.».
- Rehacer: `Cierre_Caja_Rehacer` con `transferencia { operacion: "NO_RECIBIDA", transferenciaId, motivo? }`; `ANULAR` responde `COBRO_OPERACION_INVALIDA`. Excluyente con retiro y con cobro; autorización de nivel ADMIN; el cobro por transferencia de la orden pasa a efectivo (`cobroAnulado` con un reemplazo `E`).
- Chip: la confirmada marcada no recibida sale `NO_RECIBIDA` (nunca `ANULADA`; el grupo `anuladas` de Verificar queda solo para filas anteriores a la 044, vacío en bases nuevas).
- Orden ya recibida: el cobro T pasa a E y el monto queda como faltante del mensajero en la diferencia vigente; no se avisa al mensajero (`AvisaNoRecibidaAlMensajero`).

> Renumeración: las migraciones de la entrega 2 pasaron de 042/043 a 043/044 por la colisión con `042_datos_faltantes_ordenes` de development (los números de este documento ya están actualizados; `.pre042.sql` ahora es `.pre043.sql`).
