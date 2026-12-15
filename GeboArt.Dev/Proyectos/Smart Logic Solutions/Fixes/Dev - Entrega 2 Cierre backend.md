---
tags: [smart-logic-solutions, dev]
---
# Dev - Entrega 2 Cierre backend (ADR 015, transferencia desde la entrega)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `feat/136-entrega2-transferencias`, worktree `SLS-wt-136e2` (desde development v2.18.0). Sin commit ni push. Contratos con el frontend en [[Fixes/Dev - Entrega 2 Cierre contratos]].

## Migración 043_transferencia_en_entrega (041 intacta)
- Tabla `CAJA_TRANSFERENCIA` (estados P, C, N, A; una sola activa P/C por asignación; triggers: no borrar y solo transiciones P->C, P->N, C->A). `CIERRE_CAJA_AUDITORIA.TRANSFERENCIA_ID` y 24 acciones en el CK.
- SP nuevos: `sp_Caja_Transferencia_Informar`, `_Confirmar` (sin monto), `_No_Recibida`, `_Anular` y `sp_SLS_WA_Pago_No_Recibida` (envoltorio del bot).
- 19 objetos redefinidos con referencias exactas `Tests/Referencias/*.pre043.sql`: el down los restaura textualmente. Compuertas 51346 (up), 51350 y 51348 (down: no baja con datos).
- Errores 51410-51419 (monto, ya informada, no encontrada, estado, motivo 10-500, orden no válida, recepción con transferencia por confirmar, ya confirmada, en cierre con cierreId, recepción sin confirmar).
- Verificado en LocalDB: up, up otra vez, down, up; down con datos se detiene en 51348; 79 casos SQL en verde (`mssql_database/tests/043_transferencia_en_entrega_casos.sql`).

## Capas C#
- Entidad: `Caja_Transferencia.cs`, `Caja_Recepcion.cs` (confirmadas / por confirmar / no recibidas), `Cierre_Caja.cs` (`Transferencia` en Rehacer), `Mensajero.cs`, DTO del bot, códigos de error.
- Datos: `CD_Caja_Transferencia.cs`, traductores de errores (SQL y bot), `LlamadasBot`, `CD_WhatsAppBot`.
- Negocio: `ReglasTransferencia`, `CN_Caja_Transferencia`, `CN_Cierre_Caja` (Rehacer ANULAR), `PermisosPanelBot` (`ComprobanteVer` = cualquier interno), `PagoNoRecibidaAsync`.
- Presentación: `Cierre_CajaController` (`Caja_Transferencia_Confirmar`, `_No_Recibida`, `_Anular`), `MensajeroController.Pago_Transferencia_Informar`, `WhatsAppBotController.Pago_No_Recibida`, vistas JSON de Verificar y Consultar.

## Desviaciones y decisiones donde el ADR dejaba hueco
- Sesión de mensajero: su id es `DELIVERY.CODIGO_ID`; Informar exige `@EJECUTOR_ID = @DELIVERY_ID` (mensajero activo) y guarda el usuario real aparte. Solo sesiones de tipo Delivery informan.
- Confirmar/No recibida: usuario interno activo con administrador o asignar delivery. Anular suelto: solo administrador, con límite de 31 días si la orden ya se recibió; Rehacer ANULAR exige autorizador de nivel administrador.
- Confirmaciones legadas sin monto (tabla de pagos del bot) se tratan como efectivo en la recepción; informar sigue permitido.
- Un monto confirmado mayor que el pendiente actual no se recorta: la recepción falla con 51419.
- `sp_Caja_Diferencias_Mensajero` ahora resta las confirmaciones anuladas.
- El endpoint de confirmar acepta `donde` (RECEPCION o VERIFICAR; por defecto VERIFICAR) solo para auditoría; la cola del bot usa COLA. El frontend actual no lo envía.
- Motivo del bot: se rechazan caracteres de control (VALIDACION).
- Volcados de `Store Procedure/` y `Tables/` no regenerados para la 043 (los tests vigentes no los exigen); pendiente si el dueño quiere mantenerlos.
- Entorno: se copió `packages` del repo principal al worktree para poder compilar (ignorado por git).

## Pruebas
- Suite C#: 2553 en verde, 0 fallidas (línea base 2373). Nuevas en `Tests/CierreCaja/Entrega2Transferencia043Tests.cs`, registradas en el workflow.
- Ajustadas por cambios de contrato: lista de llamadas del bot, QAC-2 (14 POST), Panel-5, comprobante, TU4, TU7, TU10, CU5, CU6.

## Ronda de correccion tras QA (B-1 y B-2)
- Casos SQL 034, 035 y 041 y scripts 034/035 (`mssql_database/tests/*_qa_integracion.ps1`): sello nuevo (`...|TR_CONFIRMADA`, sin las por confirmar) y la transferencia se prepara con informar + confirmar (SQL: envoltorio `#transf`; scripts: `dbo.qa_transf_prep` creado en la base de pruebas, reproduce el reparto de antes y confirma cada tramo). El fallo de `034_..._integracion.ps1` (objeto nulo) era `$rec` nulo: la primera recepcion fallaba por el sello viejo.
- Resultado: 031 (107), 032, 033 (68), 034 (84), 035 (71), 041 (52), 043 (79) en verde; scripts 031 (106), 033 (62), 034 (103), 035 (17), `ejecutar.ps1` (27) y `ejecutar_043_contrato.ps1` (20) en verde. `ejecutar_035.ps1`: 51 OK y 2 fallas abiertas (CAP35-15 y CAP35-23), ver abajo.
- Asserts que hubo que cambiar porque el producto cambio por diseno (ADR 015: quien recibe no escribe la transferencia, sin cascada ni reparto automatico), pendientes de visto bueno: 034 TC1b/TC1c (`REPARTO_AUTOMATICO` 1 -> 0), TC3a (E200+T700 -> 51176 con 300.00), TC6c (51170 -> 51419 con 0.00); 035 CB8e (monto no valido pasa a ser un efectivo negativo) y CB8h (rango de efectivo de los intentos); scripts 034: A3 (51170 -> 51419 en las 3 transferencias), B1/B3 (marca de reparto automatico), C3 (nA 51176 -> 51419).
- Abierto: CAP35-15 y CAP35-23 esperan 2 intentos (D y M). La aplicacion ya no puede producir el intento M (el efectivo no valido lo corta la capa de negocio y la transferencia ya no se escribe); el M sigue cubierto por el caso SQL CB8e. Hace falta decidir si esos dos asserts pasan a 1 intento.

## Ronda de correccion tras la revision de codigo
- M2: `Cierre_CajaVista.TransferenciasDeConsulta` manda `noRecibidas[].monto = null` mientras la fecha esta a ciegas (con la transferencia de toda la orden igualaba el efectivo esperado). Prueba C# (E4) y aserto en el contrato real (`recepcion-consultar-mixta` recapturado; `verificar.json` de la entrega 1 intacto).
- m1: el comentario del down dice 19 objetos.
- m2: `Caja_Transferencia_Anular` solo avisa NO_RECIBIDA al mensajero si la orden no estaba recibida (`AvisaAnulacionAlMensajero`: `ANULADA_MONTO_COBRO` sin valor). Prueba C# (E4).
- Resultado: C# 2553 en verde, JS 863 en verde.

## Enmienda 1 del ADR 015: sin Anular (migracion 044)
- Migracion nueva `044_transferencia_sin_anular.up/down.sql` (la 043 no se toco). Compuertas 51351 (up), 51352 y 51353 (down: se detiene si hay confirmadas marcadas como no recibidas). Verificada con `DbMigrator validate`, up/down/up en base vacia y con datos de la 043 (incluidas filas A heredadas) y la compuerta del down con datos.
- Modelo: `CAJA_TRANSFERENCIA` con CK `CK_CAJA_TRANSFERENCIA_ESTADO_V2` (la N puede venir de una C y conserva su confirmacion; el estado A y la accion `TRANSFERENCIA_ANULADA` de la auditoria se conservan solo para leer historial: nada los produce) y trigger de transiciones P->C, P->N, C->N (ya no C->A). `ANULADA_MONTO_COBRO` guarda, en una N que venia de C con la orden ya recibida, lo cobrado por transferencia que paso a efectivo.
- SP: nuevo `sp_Caja_Transferencia_No_Recibida_Interno` (C->N); `sp_Caja_Transferencia_No_Recibida` admite la C solo para administradores (51136), con la orden en un cierre responde 51418 con el numero del cierre, y el parametro `@SOLO_POR_CONFIRMAR` hace que el SP del bot (`sp_SLS_WA_Pago_No_Recibida`) nunca toque una confirmada (51221); `sp_Cierre_Caja_Rehacer` usa la operacion `NO_RECIBIDA` (nivel ADMIN, `@TRANSFERENCIA_OPERACION VARCHAR(12)`); borrados `sp_Caja_Transferencia_Anular` y `_Anular_Interno`; `fn_Cierre_Caja_Recepciones`, `sp_Cierre_Caja_Instantanea_Interno`, `sp_Caja_Recepcion_Listar`, `_Detalle` y `sp_Caja_Diferencias_Mensajero` descuentan tambien las N (`T.ESTADO IN ('A', 'N')`).
- Regla conservadora (orden ya recibida): no se inventa efectivo ni se auto-corrige nada fuera del cobro de esa orden. El cobro T pasa a E por el mismo total (misma maquinaria que anular un cobro, con su 51181 a 31 dias y los candados de fecha y PENDIENTES), el monto queda como diferencia vigente negativa a nombre del mensajero (faltante en la conciliacion) y NO se le avisa al mensajero (ya entrego). Orden sin recibir: solo cambia el estado y se le avisa NO_RECIBIDA (debe el efectivo).
- C#: se quitan `CN/CD.Anular`, `Caja_Transferencia_Anular`, `ReglasTransferencia.PuedeAnular` (ahora `PuedeMarcarNoRecibidaConfirmada`) y `OperacionTransferencia.ANULAR` (ahora `NO_RECIBIDA`); `Cierre_Caja_Transferencia_Cambio.Motivo` opcional; `AvisaNoRecibidaAlMensajero`; Verificar envia `puedeMarcarNoRecibida` (raiz y por fila) y `acciones.noRecibida` tambien para la confirmada del administrador.
- Pruebas: `Tests/CierreCaja/Entrega2Transferencia044Tests.cs` (G1 a G4, registrada en el CI), ajustes en las pruebas 043 (E3, E4, E5), 041 (R4) y 034 (TU7); casos SQL `mssql_database/tests/044_transferencia_sin_anular_casos.sql` (43; los de la 043 siguen corriendo en una base con la 043 y sin la 044); contrato real recapturado con `ejecutar_043_contrato.ps1` (20 OK) y `entrega2-contrato-real.test.js` reescrito.
- Resultado: C# 2557 en verde, JS 877 en verde, casos SQL 031/032/033/034/035/041 en verde sobre 044; scripts 031 (106), 033 (62), 034 (103), 035 (17), `ejecutar.ps1` (27), `ejecutar_035.ps1` (53 OK, 0 fallas: CAP35-15 y CAP35-23 ya no quedan abiertas).

> Renumeración: las migraciones de la entrega 2 pasaron de 042/043 a 043/044 por la colisión con `042_datos_faltantes_ordenes` de development (los números de este documento ya están actualizados; `.pre042.sql` ahora es `.pre043.sql`).
