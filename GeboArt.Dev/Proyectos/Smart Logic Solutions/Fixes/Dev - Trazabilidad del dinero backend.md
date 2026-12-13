---
tags: [Smart Logic Solutions, dev]
---

# Dev - Trazabilidad del dinero (backend, issue 124)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Fuente: ADR 013 (aprobado) y su spec. Rama `feat/124-trazabilidad-dinero`, worktree `D:\GeboArt.Dev\SLS-wt-124`. Sin commit ni push. No se tocaron `Notas_Version.js`, `Tutor.js`, `README.md`, `VERSION` ni `Web.config`.

## Migración 034_trazabilidad_dinero (up/down)

- Archivos: `mssql_database/Migrations/034_trazabilidad_dinero.up.sql` y `.down.sql` (UTF-8 con BOM, CRLF, sin USE). Idempotentes. Compuertas up 51340 (no hay 033), 51341, 51342; down 51396 (no aplicada) y 51397 (hay datos de recepciones/movimientos).
- Tablas nuevas: CAJA_RECEPCION, CAJA_RECEPCION_ORDEN, CAJA_MOVIMIENTO, CIERRE_CAJA_MOVIMIENTO, CIERRE_CAJA_RECEPCION (con triggers de inmutabilidad). Tipos de tabla TT_CAJA_RECEPCION_ORDEN(ASIGNACION_ID, FECHA_COBRO, EFECTIVO, TRANSFERENCIA) y TT_CAJA_COBRO(MEDIO, MONTO, FECHA_COBRO).
- Columnas nuevas: CIERRE_CAJA (DETALLE_COMPLETO, RECEPCIONES_CANTIDAD, MOVIMIENTOS_CANTIDAD, DIF_MENSAJEROS, ORDENES_PAGADAS), CIERRE_CAJA_FACTURA (resumen de orden: origen, recepción, pendiente, fechas), CIERRE_CAJA_AUDITORIA (RECEPCION_ID, MOVIMIENTO_ID y 4 acciones; el CHECK pasa de 14 a 18 acciones).
- Funciones nuevas: fn_Cierre_Caja_Ordenes, fn_Cierre_Caja_Movimientos, fn_Cierre_Caja_Recepciones, fn_Caja_Recepcion_Ordenes; modificadas fn_Cierre_Caja_Totales y fn_Cierre_Caja_Anteriores.
- SP nuevos: sp_Caja_Recepcion_Consultar / _Validar_Interno / _Registrar / _Listar / _Detalle, sp_Caja_Movimiento_Anular / _Anular_Interno, sp_Caja_Trazabilidad_Orden, sp_Caja_Diferencias_Mensajero. SP redefinidos: sp_Cierre_Caja_Generar / Guardar / Rehacer / Anular / Detalle / Listar_Por_Rango / Insertar / Auditoria_Registrar / Autorizacion_Verificar / Retiro_Insertar_Interno y sp_Factura_Reporte_Conciliacion_Pagos. El down restaura estos 13 objetos al texto previo (referencias `Tests/Referencias/*.pre034.sql`).
- Códigos THROW: 51170 monto inválido, 51171 sin órdenes, 51172 datos cambiaron, 51173 orden ya recibida, 51174 fecha de cobro, 51175 diferencia requiere autorización, 51176 cobro inexacto, 51177 orden no recibible, 51178 recepción ocupada, 51179 a 51184 movimiento/recepción (no encontrado, ya anulado, fuera de plazo, en cierre, reemplazo inválido, recepción no encontrada), 51185 operación de cobro inválida, 51186 Insertar compat, 51188 triggers, 51189 interno. Datos extra con separador `||`. El 51148 ahora dice «Detalle completo no disponible: cierre anterior a la trazabilidad del dinero.».

## Archivos del código

- CapaEntidad: `Caja_Recepcion.cs` (nuevo), `Cierre_Caja.cs`, `ReglaNegocioException.cs`.
- CapaDatos: `CD_Caja_Recepcion.cs` (nuevo), `CD_Cierre_Caja.cs`, `TraductorErroresSql.cs`.
- CapaNegocio: `CN_Caja_Recepcion.cs` y `ReglasRecepcion.cs` (nuevos), `CN_Cierre_Caja.cs`, `ReglasCierre.cs`.
- CapaPresentacionAdmin: `Controllers/Cierre_CajaController.cs`, `Controllers/Cierre_CajaVista.cs`, `Controllers/Factura_AsignacionController.cs`.
- Volcados UTF-16: 5 tablas nuevas, 3 modificadas (CIERRE_CAJA, CIERRE_CAJA_FACTURA, CIERRE_CAJA_AUDITORIA), 4 funciones nuevas y 2 modificadas, 9 SP nuevos y 11 modificados.
- Pruebas: `Tests/CierreCaja/TrazabilidadDineroTests.cs` (nuevo; agregado a `.github/workflows/backend-iis-deploy.yml` y a `Tests/WhatsAppUnitTests.cs`), ajustes en `CierreCajaAutorizacionTests.cs`, `RetiroEfectivoTests.cs`, `CierreFechaRecepcionTests.cs`; SQL `mssql_database/tests/034_trazabilidad_dinero_casos.sql` (72 comprobaciones) y ajustes a `031_cierre_caja_autorizacion_casos.sql` y `031_cierre_caja_qa_integracion.ps1` (Generar devuelve 11 conjuntos).

## Contratos de los endpoints (todos POST en `Cierre_Caja/`)

Convenciones: JSON camelCase; fechas `dd/mm/yyyy`, fecha y hora `dd/mm/yyyy HH:mm`; éxito `{ success: true, data }`; error de negocio HTTP 200 `{ success: false, codigo, mensaje, datos? }` (vía ErrorJson); sin permiso HTTP 403. Todas exigen "Cierre de caja" o administrador (filtro del controlador). El ejecutor sale de la sesión; la clave nunca llega como hash desde el cliente (`autorizacion: { propia, usuario, clave }`).

1. `Caja_Recepcion_Consultar` — params `deliveryId`, `fechaI`, `fechaF` (rango por fecha de asignación) o `nFactura` (una orden). Respuesta: `{ hoy, ahora, mensajero { id, nombre }, ordenes[ordenRecibible], pendienteTotal, cantidadPagadas, cantidadPorCobrar, selloOrdenes, capacidades { recibir } }`. ordenRecibible: `asignacionId, nFactura, empresa, cliente, fechaAsignacion, total, pago, pendiente, pagada, fechaEntregaCelular, fechaCobroInicial, fechaCobroEditable`. El modo rango excluye órdenes ya recibidas; el modo nFactura lanza 51173/51177.
2. `Caja_Recepcion_Registrar` — body (JSON) `{ deliveryId, modo: "M"|"I", rango { desde, hasta } (solo M), ordenes[{ asignacionId, fechaCobro?, efectivo?, transferencia? }], transferenciaInformada?, efectivoEntregado?, referencia?, nota?, observacion?, selloOrdenes, autorizacion? }`. En M los montos por orden se ignoran y el efectivo se reparte en cascada (más antigua primero); en I es una sola orden y efectivo + transferencia = pendiente. Con diferencia (solo M) hace falta `observacion` de 10 a 500 caracteres y `autorizacion`. Respuesta: `{ recepcionId, fechaHora, esperado { efectivo, transferencia, total }, entregado { efectivo, transferencia }, diferencia, ordenes, pagadas, movimientos[movimiento] }`. Errores: VALIDACION, RECEPCION_MONTO_INVALIDO (datos.pendiente), RECEPCION_SIN_ORDENES, RECEPCION_DATOS_CAMBIARON (volver a consultar), RECEPCION_ORDEN_YA_RECIBIDA (datos nFactura, recepcionId), RECEPCION_FECHA_COBRO (asignacionId), RECEPCION_DIFERENCIA_REQUIERE (diferencia), RECEPCION_COBRO_INEXACTO (pendiente), RECEPCION_ORDEN_NO_RECIBIBLE (nFactura), RECEPCION_OCUPADA, y los de autorización de la 031.
3. `Caja_Recepcion_Listar` — params `fecha?` (hoy por defecto), `deliveryId?`, `desde?`, `hasta?`. Con `deliveryId` mayor que 0 solo administradores (403 si no). Respuesta: `{ recepciones[recepcion], totales { efectivo, transferencia, esperado, diferencia } }`. recepcion: `recepcionId, fechaHora, deliveryId, mensajero, modo, ordenes, pagadas, esperado, entregadoEfectivo, entregadoTransferencia, diferencia, esperadoVigente, diferenciaVigente, repartoAutomatico, receptor, autorizo, observacion, cierreId, puedeAnular`.
4. `Caja_Recepcion_Detalle` — param `recepcionId`. Respuesta `{ recepcion, ordenes[ordenRecibida], movimientos[movimiento] }`. ordenRecibida: `asignacionId, nFactura, empresa, cliente, fechaAsignacion, total, pago, pendiente, pagada, fechaEntregaCelular, fechaCobro, origenFechaCobro, diasConMensajero, cierreId, cobrado`. movimiento: `movimientoId, asignacionId, nFactura, medio ("E"|"T"), monto, mensajero, fechaCobro, fechaHoraRecepcion, receptor, repartoAutomatico, estado ("V"|"A"), reemplazaA, anuladoEn, anuladoPor, anulacionAutorizo, motivoAnulacion, cierreId`. Error 51184 si no existe.
5. `Caja_Cobro_Anular` — body `{ asignacionId, operacion: "ANULAR", motivo (10 a 500), reemplazo[{ medio: "E"|"T", monto, fechaCobro }], autorizacion }`. Solo orden recibida sin cierre; el reemplazo debe sumar el mismo total (D-T3 a). Respuesta `{ asignacionId, anulados[ids], reemplazos[movimiento], diferenciaRecepcion }`. Errores: COBRO_OPERACION_INVALIDA, MOVIMIENTO_NO_ENCONTRADO, MOVIMIENTO_YA_ANULADO (anuladoPor, anuladoA), MOVIMIENTO_FUERA_PLAZO, MOVIMIENTO_EN_CIERRE (cierreId; hay que usar Rehacer con `cobro`), MOVIMIENTO_REEMPLAZO_INVALIDO (monto). Con cierre guardado el mismo cambio viaja en Rehacer.
6. `Caja_Trazabilidad_Orden` — param `nFactura`; solo administradores (403). Respuesta `{ nFactura, eventos[{ fechaHora, tipo, texto, monto, medio, mensajero, usuario, recepcionId, movimientoId, cierreId, estado }] }` ordenados en el tiempo.
7. `Caja_Diferencias_Mensajero` — params `desde`, `hasta`; solo administradores (403). Respuesta `{ filas[{ deliveryId, mensajero, recepciones, entregado, esperado, diferencia }], total{...} }`.

Cambios en endpoints existentes:
- `Cierre_Caja_Generar`: `data.totales` suma `ordenesPagadas, recepcionesCantidad, movimientosCantidad, difMensajeros`; en la raíz `ordenes[], movimientos[], porMensajero[], recepciones[]` (fila de orden: `asignacionId, nFactura, empresaId, grupo, origen, fechaAsignacion, mensajero, total, pago, pendiente, efectivo, transferencia, cobrado, recepcionId, fechaHoraRecepcion, receptor, fechaEntregaCelular, fechaCobro, diasConMensajero`). Efectivo esperado = cobrado en efectivo − retiros ± diferencias de mensajeros (D-T2 b).
- `Cierre_Caja_Rehacer`: acepta `cobro { asignacionId, operacion, motivo, reemplazo[] }` (excluyente con retiro) y responde además `cobroAnulado { asignacionId, anulados, reemplazos, diferenciaRecepcion } | null`.
- Detalle / impresión: `cierre.detalleCompleto`, `recepcionesCantidad`, `movimientosCantidad`, `difMensajeros`, `ordenesPagadas`; en impresión `detalleDisponible.completo`, `ordenes`, `movimientos`, `recepciones`, `porMensajero` (solo en modo de detalle completo) y `motivoNoDisponibleCompleto`.
- `Factura_AsignacionController`: Index fija `ViewBag.PuedeRecibir`. Las 5 acciones antiguas (`Factura_Delivery_Asignacion_Recibir_NFactura`, `Factura_Delivery_Recibir_NFactura_Pagada`, `Factura_Delivery_Asignacion_Consultar_Total`, `Factura_Delivery_Recibir_Masivo`, `Factura_Delivery_Recibir_Masivo_Pagada`) ya no llaman al SP y devuelven `{ status:false, success:false, mensaje, message }` con «La recepción cambió. Actualice la página (Ctrl+F5).».

## Desviaciones respecto al ADR

1. Objetos auxiliares adicionales: fn_Cierre_Caja_Recepciones, fn_Caja_Recepcion_Ordenes y sp_Caja_Recepcion_Validar_Interno.
2. Un solo trigger AFTER UPDATE, DELETE en CAJA_RECEPCION_ORDEN (el ADR decía INSTEAD OF DELETE + AFTER UPDATE): borrar una orden recibida aparece como error de FK 547 antes que 51188. El trigger sale sin hacer nada si la sentencia no toca filas.
3. sp_Cierre_Caja_Retiro_Insertar_Interno calcula lo recibido como efectivo + DIF_MENSAJEROS (D-T2 b).
4. Consultar por rango excluye órdenes ya recibidas; en modo nFactura lanza 51173/51177 y usa la última asignación; 51173 también para una orden reasignada con movimientos vigentes.
5. En el reemplazo de una orden con origen de fecha del celular, la fecha de cobro debe ser la del celular.
6. PENDIENTE de órdenes legadas (grupo L) queda NULL; el caso A no toca FE.EFECTIVO/TRANSFERENCIA/CONFIRMACION.
7. Rehacer con cobro: 51182 si la orden no está en ese cierre; sus filas de auditoría MOVIMIENTO_ANULACION llevan CIERRE_ID nulo y se enlazan con CAJA_MOVIMIENTO.ANULACION_CIERRE_ID.
8. sp_Caja_Recepcion_Listar no valida administrador; lo hace el controlador. Registrar nombra @FECHA_I/@FECHA_F y @SELLO_ORDENES (sello sobre los ids enviados; en modo M el conjunto enviado debe ser el vivo).
9. Generar devuelve 11 conjuntos de resultados; se adaptaron los casos 031 y el QA de integración 031.
10. Pendiente fuera de alcance: `031_cierre_caja_qa_migracion.ps1` falla 6 comprobaciones desde la 033 (corre `down --steps 1` creyendo que revierte la 031); no se corrigió.

## Resultados (corridos sobre bases LocalDB desechables, ya eliminadas)

- MSBuild Debug de SLS_MVC.sln: sin errores.
- Suite C# (csc con la lista del workflow): `RESULTADOS QA: 2112 APROBADOS, 0 FALLIDOS`.
- `node --test` de Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion y CierreCaja: 572 pasan, 0 fallan.
- DbMigrator: `validate` ok; up 031 a 034 (4 aplicadas), down 034 (1 revertida), up otra vez (1 aplicada) y reaplicado directo del up sin error.
- SQL: casos 031 `OK: casos 031 (107 comprobaciones).`; 032 `Casos 032: todos correctos.`; 033 `OK: casos 033 (67 comprobaciones).`; 034 `Casos: 72; fallidos: 0`.
- Integración: `QA 031: 106 comprobaciones, 0 fallidas` (base qa122_*) y `QA 033: 61 comprobaciones, 0 fallidas` (base qa130_*).

## Correcciones de la revisión

Fuente: [[Review - Trazabilidad del dinero]]. Todo dentro de la propia 034 (nunca se aplicó a una base persistente), volcados en `mssql_database/Store Procedure` regenerados desde la migración (UTF-16 CRLF). No se tocaron 001-033 ni las referencias `pre034`. El borrado del código muerto de `CN/CD_Factura_Asignacion` sigue pendiente en un issue aparte.

1. **Orden de candados.** `sp_Caja_Movimiento_Anular_Interno` solo exige el candado de `@FECHA_CANDADO` (`@DIA` en Rehacer) y PENDIENTES. Se eliminó el candado `CIERRE_CAJA|<fecha de la recepción>` que Rehacer tomaba después de PENDIENTES. Ahora Rehacer toma solo la fecha del cierre y PENDIENTES (ADR §4).
2. **31 días en Rehacer.** `sp_Cierre_Caja_Rehacer` valida `DATEDIFF(DAY, RO.FECHA_DIA, hoy) > 31` con 51181 (misma fecha que la anulación suelta). Casos TC18g (32 días, 51181, nada cambia) y TC18h (31 días exactos, sí).
3. **README.** Sección 17: párrafo «Despliegue». Entrada v2.14.0: conteo de pruebas (C# 2114, JS 586) y regla de recibir actualizada.
4. **H-1.** `ReglasRecepcion.FechaListadoPermitida` / `PuedeVerRecepcion`; Listar ignora la fecha si no es administrador y Detalle de otro día responde 403 (con constancia de acceso denegado). Prueba C# TU10.
5. **Instantánea única.** Nuevo `sp_Cierre_Caja_Instantanea_Interno` (exige transacción y los dos candados, 51189): lee `fn_Cierre_Caja_Ordenes` una sola vez en `#SNAP_ORD` y deriva `#SNAP_MOV`, `#SNAP_REC` y `#SNAP_TOT` (el mismo cálculo de `fn_Cierre_Caja_Totales`). Guardar y Rehacer sacan totales, detalle y punteros de ahí; tras anular un cobro en Rehacer se refrescan solo los cobros por medio (`@RELEER = 0`). El down borra el procedimiento nuevo. Casos TC18b (instantánea = funciones), TC18c/d/e (una recepción confirmada a mitad de Rehacer y de Guardar queda para el siguiente cierre; con el código anterior daba 51133, comprobado).
6. **FECHA_ASIGNACION NULL.** `sp_Caja_Recepcion_Validar_Interno` ya no da 51174 por fecha de asignación vacía: se acepta `FECHA_COBRO <= hoy` (sin fecha de cobro o futura sigue siendo 51174). Mismo criterio en los reemplazos de `sp_Caja_Movimiento_Anular_Interno`, `sp_Caja_Movimiento_Anular` y Rehacer. Casos TC18i-TC18l.
7. **Regla única de recibir.** `ReglasCierre.PuedeRecibirDinero`: administrador, o «Cierre de caja» + `FACTURA_DELIVERY_RECIBIR`. `BaseController.PuedeRecibirDinero()` alimenta `ViewBag.PuedeRecibir` (HomeController, Factura_AsignacionController), la vista `_Home_A_Delivery_Asignacion.cshtml` (ya no combina por su cuenta), `capacidades.recibir` y el 403 de `Caja_Recepcion_Consultar` y `Caja_Recepcion_Registrar`. Decisión: el administrador no se bloquea aunque no tenga `FACTURA_DELIVERY_RECIBIR` (antes la vista sí lo ocultaba).
8. **PracticaFilter.** Se quitó `Factura_Delivery_Asignacion_Consultar_Total` y se añadieron a `CONSULTAS_POST` las 5 consultas (Consultar, Listar, Detalle, Trazabilidad_Orden, Diferencias_Mensajero). Registrar y Cobro_Anular siguen bloqueadas.
9. **ReglasRecepcion.** ADR y spec no fijan un tope de líneas de reemplazo; el código (4: cada medio con su fecha de cobro) es el que ya usan SP y UI, así que se corrigió el comentario («hasta 4 líneas»).

Otros: las migraciones up y down quedaron en CRLF (lo exige TS1). Pruebas nuevas: TU10 y TS5 (C#), TC18 (SQL, 84 casos en total).

Resultados (bases LocalDB desechables, ya eliminadas): MSBuild Debug sin errores; C# `RESULTADOS QA: 2114 APROBADOS, 0 FALLIDOS`; `node --test` 586 pasan, 0 fallan; DbMigrator 031→034 up, down y up, y up directo repetido sin error; casos 031 (107), 032, 033 (67) y 034 (`Casos: 84; fallidos: 0`); integración QA 031 (106/0), QA 033 (61/0), QA 034 (103/0) y QA migración 031 (26/0).
