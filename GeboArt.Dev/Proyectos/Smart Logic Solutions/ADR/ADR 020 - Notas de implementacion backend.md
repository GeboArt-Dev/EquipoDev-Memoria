---
tags: [smart-logic-solutions, adr]
---
# ADR 020 - Notas de implementacion backend (issue #287)

Enlace: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[ADR 020 - Pago aplicado en devolucion y reasignacion]]

Estado: backend implementado en la rama `feat/287-pago-aplicado-devolucion` (sin commit). Migracion **062**; eventos del historial del bot **E65** (conservado), **E66** (trasladado), **E67** (aplicado al entregar), **E68** (devuelto al comercio).

## Errores
| SQL | Codigo en la API | Cuando |
|---|---|---|
| 51432 | PAGO_APLICADO_INMUTABLE | UPDATE o DELETE del historial de eventos |
| 51433 | PAGO_APLICADO_TRASLADO_INVALIDO | cambio de asignacion o mensajero de una C sin evento T/D que lo respalde |
| 51434 | PAGO_APLICADO_DUPLICADO | dos transferencias C en espera de la misma orden (Asignar, Devolver, Entregar) |
| 51435 | PAGO_APLICADO_COMERCIO_NO_RECIBIDA | No recibida sobre una orden devuelta al comercio (D-4) |
| 51442 / 51443 | REGLA | compuertas del up / down |
Tambien se usan 51101 (no cobrado distinto), 51105 (app anterior con no cobrado de devoluciones) y los codigos de respuesta DEV_TRANSFERENCIA_POR_CONFIRMAR y METODO_REQUERIDO.

## Contratos (respuesta JSON)
- `POST Home/Recibir_Almacen` -> `{ resultado, codigo, mensaje, data:{ nFactura, pagoAplicado:number|null } }`. Con transferencia por confirmar: `codigo = DEV_TRANSFERENCIA_POR_CONFIRMAR` (resultado false).
- `POST Home/Devolver_Comercio_Almacen` -> `data:{ nFactura, pagoAplicado, mensajeroServicio }`. Ya no se bloquea por la transferencia; `pagoAplicado` es lo cobrable por el mensajero de servicio.
- `POST Factura_Asignacion/Factura_Funciones_Asignacion` -> agrega `pagoAplicado`; 403 si no es interno con `HOME_ADMINISTRATIVO` o `FACTURA_DELIVERY_ASIGNAR` (solo funcion 1, asignar). `codigo` admite PAGO_APLICADO_DUPLICADO.
- `POST Factura_Asignacion/Factura_Delivery_Envios_Asignacion_Masiva` -> agrega `trasladados:[{ nFactura, pagoAplicado }]` y `omitidas.pagoAplicado:[{ nFactura, codigo }]`; mismo 403.
- `POST Mensajero/Entregar` -> `data` agrega `porCobrar`, `pagoAplicado`, `pagoAplicadoId`. Con pago aplicado que cubre el saldo no hace falta metodo; si falta cobrar y no hay metodo: `METODO_REQUERIDO` (resultado false) con `data.porCobrar` y `data.pagoAplicado`. Reintento: `YA_ENTREGADA` con resultado true.
- `GET Mensajero/Facturas` y `Historial`: filas agregan `PAGO_APLICADO`, `POR_COBRAR` (facturas) y `DEVUELTA_COMERCIO`, `PAGO_APLICADO` (entregas).
- `GET WhatsAppBot/Pagos_Aplicados?codigoIds=1,2,3` (permiso de `Pago_Metodos`, 1 a 500 ids) -> `{ success, data:[{ CodigoId, NFactura, TransferenciaId, Monto, ConfirmadaEn, ConfirmadaPor, Ubicacion:"ALMACEN|ASIGNADA|ENTREGADA|RECIBIDA|COMERCIO", RecibidaCaja, Mensajero, Saldo, PorCobrar, UltimoEvento:"C|T|E|D", UltimoEventoEn, LiquidacionId }] }`. Ruta `API_URLS.pagosAplicados`.
- `Pago_Metodos`, `Caja_Recepcion_Consultar`: cada pago agrega `pagoAplicado`, `devueltaComercio`, `porCobrar`; origen = «Pago aplicado de una devolución» o «Pago aplicado de una orden devuelta al comercio».
- Almacen (Listar via `sp_Devolucion_Almacen_Listar`): vista R agrega `TR_ESTADO` (POR_CONFIRMAR|CONFIRMADA) y `TR_MONTO`; vista A agrega `PAGO_APLICADO`, `POR_COBRAR`, `PAGO_CONFIRMADO_EN`, `MENSAJERO_SERVICIO`. Recibibles de "Recibir todas" agrega `pagoAplicado`.
- Liquidacion: resumen agrega `NO_COBRADO_DEVOLUCION` y `CANT_DEVUELTAS_COMERCIO`; filas agregan `DEVUELTA_COMERCIO` y `NO_COBRADO` (`TOTAL` es lo cobrado); `presentacion.Devueltas` { Visible, Titulo «Órdenes devueltas al comercio (N)», Monto, Subtexto «No cobrado al cliente RD$ X…» }. `Entrega_Liquidacion_Insertar` acepta `NO_COBRADO_DEVOLUCION` (texto con punto decimal; opcional, el servidor lo fija y el SP lo compara con 51101).

## Desviaciones frente al ADR
- No existe `Almacen_DevolucionesController`: las acciones estan en `HomeController`.
- `sp_Entrega_Domicilio_Liquidacion_Detallada` no se toco (ningun JS ni vista lo usa).
- Los casos SQL no usan transaccion por caso (los SP llevan su propia transaccion); base desechable con guarda `BD_PRUEBAS`.
- Pendiente para QA: S-27 (concurrencia) y S-29 (copia de development, orden K-FD19101057).
- El bot no se toca: reacciona al estado de la factura, que sigue DEVUELTA AL COMERCIO.
