---
tags: [Smart Logic Solutions, dev]
---

# Dev - Conteo ciego backend (issue #136, partes 1 y 4)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Cambio rapido aprobado por el dueño sin spec ni ADR; este documento es el diseño. Rama `feat/136-conteo-ciego` (worktree `SLS-wt-124`). Migracion 035. Sin commit ni push. No fija el numero de version.

## 1. Reglas aprobadas

1. Mientras se cuenta, nadie (ni administradores) ve nada calculado por el sistema: efectivo y transferencias esperados, efectivo del sistema, diferencia, lectura teorica en dinero, "Dinero de los mensajeros" y el "efectivo disponible" del panel de retiros. Las cantidades (ordenes, recepciones) si. El servidor no envia esos montos al navegador antes de confirmar el conteo. El tope del retiro se sigue aplicando en el servidor y, al excederlo, el mensaje no dice el monto.
2. Al confirmar el conteo, la caja escribe el efectivo y las transferencias contados. Queda registrado (inmutable, con usuario y hora del servidor). Desde ahi Generar devuelve lo esperado y la diferencia. Con diferencia, guardar sigue exigiendo observacion y autorizacion como hasta ahora.
3. Todo cambio del conteo despues de confirmado queda registrado (valor anterior, nuevo, quien, cuando). El cierre guardado y su ticket conservan el primer conteo y las correcciones hasta el momento de guardarlo.
4. La recepcion de dinero de mensajeros ("Recibir todas", modo M) tambien es ciega: no recibe ni muestra el pendiente en dinero ni "Efectivo que debe entregar"; "Efectivo entregado" no se prellena. El servidor calcula al registrar: sin diferencia registra como hoy; con diferencia responde la diferencia y exige observacion y autorizacion (flujo existente). El primer intento con diferencia queda registrado aunque despues se cambien los montos.
5. Con el cierre guardado (o la recepcion registrada) el recibo, Historial, Conciliacion, consultas de administracion y ticket muestran todo como hoy.

## 1b. Ajustes posteriores del dueño (v2)

1. **Un primer conteo con diferencia siempre pasa por supervisor.** Si el PRIMER conteo confirmado de la fecha tuvo diferencia (faltante o sobrante), guardar el cierre exige observación (10 a 500 caracteres) y autorización de supervisor aunque el conteo final cuadre. Así no se puede ajustar hasta cuadrar sin un supervisor (caso del sobrante oculto del #136). La diferencia se calcula al confirmar (primer conteo contra lo que el servidor calcula en ese momento) y se guarda en `CIERRE_CAJA_CONTEO.DIFERENCIA_INICIAL` (inmutable). El ticket y la impresión la muestran junto con el primer conteo y las correcciones (`conteo.primero.diferencia`). La auditoría de creación del cierre agrega "primer conteo con diferencia RD$ x". Orden de validación de Guardar: sin observación válida, 51138; sin autorización, 51141. Rehacer no cambia (ya exige autorización siempre).
2. **Recepciones de una fecha sin revelar** (sin conteo confirmado ni cierre válido): `Caja_Recepcion_Listar` no devuelve totales agregados (efectivo, transferencia, esperado, diferencia) ni esperado/diferencia por recepción; sí número, hora, mensajero, número de órdenes, entregado (lo que contó la caja), quién recibió, quién autorizó, estado. `Caja_Recepcion_Detalle` igual: sin esperado ni diferencia (el cobrado por orden y los movimientos se mantienen porque hacen falta para anular un cobro). Aplica a todos, también administradores. Siguen completas y solo de administrador: `Caja_Recepcion_Intentos`, `Caja_Trazabilidad_Orden`, `Caja_Diferencias_Mensajero`. Con la fecha revelada, todo como hoy. La regla se evalúa en el servidor, por recepción (fecha de la recepción).

## 2. Diseño

### 2.1 Cuando una fecha esta "revelada"

`fn_Cierre_Caja_Conteo_Revelado(@DIA)` = 1 si la fecha tiene un conteo confirmado o un cierre VALIDO. Es la unica regla; la usan Generar, el panel de retiros y la anulacion de retiros.

- Hay un solo conteo por fecha (UNIQUE) y persiste aunque el cierre se anule: anular un cierre no vuelve a ocultar (el cajero ya vio los montos).
- Cierres anteriores a la 035 (sin conteo) quedan revelados por tener un cierre valido; si se rehacen, el conteo se crea en ese momento con origen `L` (legado) a partir del cierre que se rehace.

### 2.2 Flujo

1. `Cierre_Caja_Generar` (sin cambio de URL): la CN llama primero `sp_Cierre_Caja_Conteo_Estado`. Si no esta revelado, llama `sp_Cierre_Caja_Generar_Ciego` (solo cantidades y los retiros VALIDOS que escribio una persona) y responde `ciego: true`. Si esta revelado, responde la generacion completa de siempre mas `conteo`.
2. `Cierre_Caja_Conteo_Confirmar`: registra el conteo y devuelve la generacion completa.
3. `Cierre_Caja_Conteo_Corregir`: corrige el conteo (solo sin cierre valido); queda como correccion registrada.
4. `Cierre_Caja_Guardar`: el SP exige el conteo (51190). Si lo que se guarda difiere del ultimo valor, registra una correccion de origen `GUARDAR`. El cierre guarda `CONTEO_ID` y `CONTEO_CAMBIO_HASTA` (hasta que correccion lo conserva).
5. `Cierre_Caja_Rehacer`: mantiene su flujo de autorizacion. Parte del ultimo conteo; si el monto contado cambia registra una correccion de origen `REHACER`. Rehacer siempre tiene un cierre, por lo tanto la fecha esta revelada.
6. Recepcion "Recibir todas": la consulta por rango sale ciega; el efectivo entregado es obligatorio; al registrar el servidor calcula. Cada diferencia (tipo `D`) o monto no valido (tipo `M`) deja un intento en `CAJA_RECEPCION_INTENTO` con lo escrito, quien y cuando. Al registrarse la recepcion, los intentos de esas mismas ordenes (mismo mensajero y mismo sello) se vinculan a ella (`RECEPCION_ID`), una sola vez.

### 2.3 Datos (migracion 035)

| Objeto | Detalle |
|---|---|
| `CIERRE_CAJA_CONTEO` | CONTEO_ID, FECHA_DIA (UNIQUE), EFECTIVO, TRANSFERENCIA, DIFERENCIA_INICIAL (diferencia del primer conteo, no cambia con las correcciones; en un conteo de origen L es la diferencia del cierre legado), ORIGEN (C confirmado, L legado), USUARIO_ID, USUARIO_REAL_ID, FECHA_HORA. Trigger INSTEAD OF UPDATE/DELETE con THROW 51188. |
| `CIERRE_CAJA_CONTEO_CAMBIO` | CAMBIO_ID, CONTEO_ID (FK), antes y nuevo (efectivo y transferencia), ORIGEN (CORREGIR, GUARDAR, REHACER), usuario, hora. CHECK: los valores deben diferir. Inmutable (51188). |
| `CAJA_RECEPCION_INTENTO` | TIPO (D o M), DELIVERY_ID, MENSAJERO, MODO, RANGO, SELLO_ORDENES, TRANSFERENCIA_INFORMADA, EFECTIVO_ENTREGADO, ESPERADO_TOTAL, DIFERENCIA, usuario, hora, RECEPCION_ID (NULL hasta que se registra). No se borra; solo se puede vincular una vez (RECEPCION_ID de NULL a un valor). |
| `CIERRE_CAJA` | Columnas nuevas `CONTEO_ID` (FK) y `CONTEO_CAMBIO_HASTA`. |
| Auditoria | El CHECK pasa de 18 a 20 acciones: `CONTEO_CONFIRMADO` y `CONTEO_CORRECCION` (con el monto en el detalle). |
| `fn_Cierre_Caja_Conteo_Revelado` | Regla unica de ciego. |
| SP nuevos | `sp_Cierre_Caja_Conteo_Aplicar_Interno`, `_Confirmar`, `_Corregir`, `_Estado`, `_Detalle`, `sp_Cierre_Caja_Generar_Ciego`, `sp_Caja_Recepcion_Intento_Interno`, `sp_Caja_Recepcion_Intentos_Listar`. |
| SP redefinidos | `sp_Cierre_Caja_Guardar`, `sp_Cierre_Caja_Rehacer`, `sp_Caja_Recepcion_Registrar` (el down restaura el texto de la 034 desde `Tests/Referencias/*.pre035.sql`). |

Compuertas: up 51343 (034 no aplicada) y 51344 (CHECK de auditoria distinto del que dejo la 034); down 51398 (035 no aplicada) y 51399 (ya hay conteos, intentos, cierres con conteo o auditoria nueva: el down no destruye datos).

Candados (ADR 013 §4): primero `CIERRE_CAJA|<fecha yyyy-mm-dd>` y despues `CIERRE_CAJA|PENDIENTES`. `Conteo_Aplicar_Interno` exige transaccion y candado de la fecha (si no, 51195, error interno). El registro del intento se hace fuera de la transaccion de Registrar para que no se revierta cuando Registrar lanza el error 51175.

El sello de totales (`selloTotales`) no cambia: sigue calculandose igual y viaja con la generacion completa.

### 2.4 Codigos de error (rango libre 51190-51197)

| Numero | Codigo | Cuando |
|---|---|---|
| 51138 / 51141 | (existentes) | Guardar con primer conteo con diferencia: sin observación válida / sin autorización |
| 51190 | `CONTEO_REQUERIDO` | Guardar sin conteo confirmado de la fecha (si hay un cierre valido de esa fecha gana 51127, como antes) |
| 51191 | `CONTEO_YA_CONFIRMADO` | Confirmar con montos distintos a los del conteo existente (mismos montos: idempotente) |
| 51192 | `CONTEO_NO_CONFIRMADO` | Corregir sin conteo |
| 51193 | `CONTEO_CIERRE_GUARDADO` | Confirmar o corregir con un cierre valido de la fecha (se rehace) |
| 51195 | (REGLA) | Interno: Aplicar_Interno sin transaccion o sin candado |
| 51196, 51197 | reservados | Sin uso |
| RECEPCION_EFECTIVO_REQUERIDO | solo C# | Recibir todas sin efectivo entregado (el SP conserva NULL = esperado por compatibilidad) |

Validaciones heredadas de Confirmar: 51110 fecha, 51136 permiso, 51139 fecha futura, 51134 mas de 31 dias, 51145 monto, 51140 sin facturas. En C#, `MONTO_INVALIDO` (negativo, mas de 2 decimales o mayor de 999,999,999,999.99).

## 3. Contratos de los endpoints (para frontend-dev)

Todos POST, sesion del servidor como ejecutor, JSON camelCase, fechas `dd/mm/yyyy`, fecha-hora `dd/mm/yyyy HH:mm`. Errores de negocio: HTTP 200 `{ success:false, codigo, message, ...datos }` (así lo devuelve `BaseController.ErrorJson`: el texto va en `message` y los datos del error, como `diferencia`, van aplanados en el nivel superior, no dentro de `datos`); sin permiso: 403.

### 3.1 `Cierre_Caja_Generar` (fecha)

Siempre trae `ciego` (bool). **Con `ciego: true`** solo estas claves: `ciego, fecha, hoy, dias, dentroPlazo, cantidades{facturas, delDia, anteriores, ordenesPagadas, recepciones, cobros, retiros, asignacionFechaInvalida}, anterioresFechaDesde, anterioresFechaHasta, anterioresPorFecha[{fechaAsignacion, cantidad}], porMensajero[{deliveryId, mensajero, ordenes, recepciones}], retiros[...] (retiros validos, los escribio una persona), anuladoSinReemplazoId, conteo (siempre null), capacidades`. No hay `totales`, `esperado`, `diferencia`, lectura teorica ni dinero de mensajeros: el frontend debe mostrar el formulario de conteo (efectivo y transferencias contados) y llamar a Confirmar. **Con `ciego: false`** la generacion es la de siempre mas `conteo` (puede ser null en un cierre anterior a la 035).

`conteo` = `{ conteoId, fecha, primero{efectivo, transferencia, total, diferencia (diferencia original del primer conteo: negativa faltante, positiva sobrante), usuarioId, usuario, fechaHora, origen}, actual{efectivo, transferencia, total}, correcciones[{cambioId, antes{efectivo, transferencia}, nuevo{efectivo, transferencia}, origen, usuarioId, usuario, fechaHora}] }`.

### 3.2 `Cierre_Caja_Conteo_Confirmar` (`{ fecha, efectivo, transferencia }`)

OK: `{ success:true, data:{ yaConfirmado, generacion } }`, donde `generacion` es la completa (`ciego:false`, con esperado, diferencia y `conteo`). Idempotente con los mismos montos (`yaConfirmado:true`, no cambia el usuario). Errores: `CONTEO_YA_CONFIRMADO`, `CONTEO_CIERRE_GUARDADO`, `MONTO_INVALIDO`, y los heredados (permiso, fecha, sin facturas).

### 3.3 `Cierre_Caja_Conteo_Corregir` (`{ fecha, efectivo, transferencia }`)

OK: `{ success:true, data:{ cambioId, generacion } }` (`cambioId` null si los montos son los del ultimo valor: no se registra nada). Errores: `CONTEO_NO_CONFIRMADO`, `CONTEO_CIERRE_GUARDADO` (con cierre guardado, el cambio viaja en Rehacer).

### 3.4 `Cierre_Caja_Guardar` / `Rehacer`

Mismo contrato. Guardar devuelve `CONTEO_REQUERIDO` si la fecha no tiene conteo. Si `conteo.primero.diferencia` es distinta de 0, la pantalla debe pedir observación (10 o más caracteres) y autorización de supervisor aunque el conteo vigente cuadre; sin ellas, `OBSERVACION_FALTANTE` (51138, el mensaje habla de la diferencia del primer conteo) o `REQUIERE_AUTORIZACION` (51141). Los `fisico*` enviados son el conteo final: si difieren del ultimo conteo se registra una correccion automaticamente (origen `GUARDAR` o `REHACER`), sin cambios en la UI. Nota para frontend: pre-llenar fisico con `conteo.actual`.

### 3.5 `Cierre_Caja_Detalle` / impresion (ticket)

El objeto de impresion trae `conteo` (misma forma que 3.1; null si el cierre es anterior a la 035): primer conteo y solo las correcciones hasta el guardado de ese cierre (un cierre rehecho conserva las suyas y las nuevas).

### 3.6 Retiros

- `Cierre_Caja_Retiro_Formulario` y `Cierre_Caja_Retiro_Disponible`: `disponible` viene completo si la fecha de hoy esta revelada; si no: `{ hoy, oculto:true, retirosCantidad, retirosMonto, calculadoEn }` (sin recibido ni disponible). `cierreHoy` no cambia.
- `Cierre_Caja_Retiro_Registrar`: `disponible` es null y `disponibleOculto:true` mientras no este revelado. Si supera el tope: `RETIRO_SUPERA_DISPONIBLE` con el mensaje "El retiro supera el efectivo disponible." sin monto y sin `datos`.
- `Cierre_Caja_Retiro_Anular`: igual con la fecha del retiro anulado (`disponible` null y `disponibleOculto`).

### 3.7 Recepcion de dinero

- `Caja_Recepcion_Consultar` por mensajero y rango (sin nFactura): `ciego:true`, sin `pendienteTotal` (null) y sin `total`, `pago` ni `pendiente` en cada orden; conserva `cantidadOrdenes`, `cantidadPagadas`, `cantidadPorCobrar`, `selloOrdenes`, `pagada`, fechas. Por factura (una orden): igual que hoy, con el monto de esa orden (decision documentada: la recepcion individual no tiene diferencia por D-T4).
- `Caja_Recepcion_Registrar` modo M: `efectivoEntregado` obligatorio (`RECEPCION_EFECTIVO_REQUERIDO`, sin montos en el mensaje). Sin diferencia: igual que hoy. Con diferencia sin observacion/autorizacion: `RECEPCION_DIFERENCIA_REQUIERE` con `datos.diferencia`. `RECEPCION_MONTO_INVALIDO` en M ya no dice el pendiente ni trae `datos.pendiente`.
- `Caja_Recepcion_Listar` (fecha o mensajero y rango): ahora trae `totalesOculto` (bool) y cada recepción trae `oculto` (bool). Con `oculto:true` la recepción NO lleva `esperado`, `diferencia`, `esperadoVigente` ni `diferenciaVigente` (sí `recepcionId, fechaHora, deliveryId, mensajero, modo, ordenes, pagadas, entregadoEfectivo, entregadoTransferencia, repartoAutomatico, receptor, autorizo, observacion, cierreId, puedeAnular`). Con `totalesOculto:true`, `totales` es null (hay al menos una recepción de fecha sin revelar). Revelada: todo como antes.
- `Caja_Recepcion_Detalle`: `recepcion.oculto` igual que arriba; sin esperado ni diferencia mientras la fecha no esté revelada; `ordenes` (con `cobrado`) y `movimientos` no cambian. Además trae `intentos[{intentoId, fechaHora, tipo, deliveryId, mensajero, modo, rango, transferenciaInformada, efectivoEntregado, esperado, diferencia, usuarioId, usuario, recepcionId}]` (solo administradores; mientras la fecha no esté revelada `esperado` y `diferencia` van en `null`).
- Nuevo `Caja_Recepcion_Intentos` (`desde`, `hasta`, `deliveryId` opcional): solo administradores (403 si no); `{ success:true, data:{ intentos:[...] } }` con la misma forma; `esperado` y `diferencia` de cada intento van en `null` mientras la fecha de ese intento no esté revelada (conteo confirmado o cierre válido) y completos cuando lo está.

## 4. Decisiones que el dueño debe conocer

1. Una correccion que quita un faltante no pide autorizacion (la regla "como hoy" se evalua con el conteo final). El primer conteo y todas las correcciones quedan en el cierre y el ticket.
2. Un solo conteo por fecha; persiste aunque el cierre se anule (anular no vuelve a ocultar).
3. Rehacer parte del ultimo conteo y registra la diferencia como correccion (origen `REHACER`); un cierre anterior a la 035 que se rehace crea su conteo en ese momento (origen `L`).
4. Recepcion individual (una orden, sin diferencia D-T4): conserva el monto de esa orden.
5. El dueño del dinero puede sondear la diferencia intentando montos: cada intento queda registrado (revision por administradores con `Caja_Recepcion_Intentos`). El `datos.diferencia` del 51175 se mantiene por diseño.

## 5. Riesgos residuales

- Aunque el listado y el detalle ya no traen esperado ni diferencia mientras no hay conteo, quien sume lo entregado por las recepciones (efectivo y transferencia entregados) y el cobrado por orden del detalle puede estimar lo que el sistema espera de ese día: el entregado es lo que la caja contó (se debe mostrar) y el cobrado por orden hace falta para anular cobros. El sondeo de montos en Recibir todas queda registrado como intento.
- La diferencia del primer conteo se calcula contra lo esperado en el momento de confirmar; si después entran más recepciones, el esperado cambia, pero la regla del supervisor sigue basándose en la diferencia del primer conteo.
- El Dashboard administrativo ya no entrega lo cobrado de hoy a ciegas (ver sección 9); POR_LIQUIDAR_EMPRESAS y POR_PAGAR_MENSAJEROS son saldos acumulados de varios días y siguen visibles. La Conciliación solo lista cierres ya guardados y no calcula nada de hoy.
- Un cajero con acceso a los intentos de otro dia no se limita: es solo administrador.

## 6. Pruebas y resultados

- Archivos nuevos: `Tests/CierreCaja/ConteoCiegoTests.cs` (13 pruebas, en el CI), `mssql_database/tests/035_conteo_ciego_casos.sql` (62 casos; CB4f, CB4g y CB10a-d cubren el primer conteo con sobrante, la corrección a cero y el guardado con autorización).
- Ajustados: casos SQL 031, 033 y 034 (envoltorio temporal `#guardar` que confirma el conteo antes de `sp_Cierre_Caja_Guardar`; en los scripts de integración el conteo se confirma con lo esperado para no cambiar su semántica; 031 C30c4 espera la auditoria extra del conteo creado al rehacer un legado), scripts de integracion 031, 033 y 034 (confirman el conteo antes de guardar), y pruebas C# de volcados 031/033/034 y TU7/TU10 de la 034 (8 acciones; la consulta ciega).
- Migracion 031 a 035 en LocalDB: up, up repetido (0 aplicadas, 35 omitidas, esquema identico), down (restaura el esquema de la 034; solo difiere el nombre autogenerado de una PK del tipo de tabla) y up (identico al primer up).

Resultados literales (v2):

- MSBuild Debug `SLS_MVC.sln`: exit 0, 0 errores.
- Suite C# (`RESULTADOS QA`): 2127 APROBADOS, 0 FALLIDOS.
- `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): tests 590, pass 590, fail 0.
- Casos SQL: 031 "OK: casos 031 (107 comprobaciones)", 033 "OK: casos 033 (67 comprobaciones)", 034 "Casos: 84; fallidos: 0", 035 "Casos 035: 62 en verde".
- Integración: 031 "QA 031: 106 comprobaciones, 0 fallidas", 033 "QA 033: 61 comprobaciones, 0 fallidas", 034 "QA 034: 103 comprobaciones, 0 fallidas".
- Migración 031 a 035 en LocalDB: up, up repetido (Aplicadas 0, Omitidas 35, esquema idéntico), down (restaura la 034; solo difiere el nombre autogenerado de una PK del tipo de tabla) y up (idéntico al primero).
- Bases temporales eliminadas.

## 7. Archivos tocados

- SQL: `mssql_database/Migrations/035_conteo_ciego.up.sql` y `.down.sql`; `Tests/Referencias/sp_Cierre_Caja_Guardar.pre035.sql`, `sp_Cierre_Caja_Rehacer.pre035.sql`, `sp_Caja_Recepcion_Registrar.pre035.sql`; volcados UTF-16 en `Store Procedure` (11) y `Tables` (3 tablas nuevas, la funcion, y `CIERRE_CAJA` y `CIERRE_CAJA_AUDITORIA` actualizadas).
- C#: `CapaEntidad` (`Cierre_Caja_Conteo.cs`, `Cierre_Caja.cs`, `Caja_Recepcion.cs`, `ReglaNegocioException.cs`, `CapaEntidad.csproj`), `CapaDatos` (`CD_Cierre_Caja.cs`, `CD_Caja_Recepcion.cs`), `CapaNegocio` (`CN_Cierre_Caja.cs`, `CN_Caja_Recepcion.cs`, `CN_Cierre_Caja_Retiro.cs`, `ReglasCierre.cs`, `ReglasRecepcion.cs`), `CapaPresentacionAdmin/Controllers` (`Cierre_CajaController.cs`, `Cierre_CajaVista.cs`).
- Pruebas y CI: `Tests/CierreCaja/ConteoCiegoTests.cs`, `Tests/WhatsAppUnitTests.cs`, `Tests/CierreCaja/{CierreCajaAutorizacion,RetiroEfectivo,TrazabilidadDinero}Tests.cs`, `.github/workflows/backend-iis-deploy.yml`, casos e integracion SQL 031/033/034/035.
- Sin cambios mios al inicio (v1): `Notas_Version.js`, `Tutor.js`, `README.md` (en la v3 se ajustaron por pedido de QA, ver sección 9), `VERSION`, `Web.config`, migraciones 001-034, ningun `.cshtml` ni JS de interfaz.

## 8. Pendiente para frontend-dev

Formulario de conteo (efectivo y transferencias contados) antes de mostrar lo calculado; manejo de `ciego` en Generar, Retiros (`oculto`/`disponibleOculto`) y "Recibir todas" (sin pendiente, efectivo obligatorio y sin prellenar); mostrar `conteo` y correcciones en el recibo y el ticket; vista de intentos para administradores; notas de version y aviso (`Notas_Version.js`, `Tutor.js`), README y version.

## 9. Correcciones de QA y revisión (v3)

QA RECHAZADO (H-1, H-2) y revisión CAMBIOS REQUERIDOS. La 035 no está aplicada en ningún entorno, así que todo se corrigió dentro de la 035 (up, down, referencias, volcados).

**Bloqueantes**
1. Oráculo del tope del retiro (H-2 / bloqueante 1). `sp_Cierre_Caja_Retiro_Registrar` se redefine en la 035: con la fecha a ciegas (`fn_Cierre_Caja_Conteo_Revelado(@HOY) = 0`) ya no hay prechequeo del tope; primero se valida la autorización real (51141 sin credenciales, 51131 bloqueo, 51130 inválida) y solo después el tope, que aplica `Retiro_Insertar_Interno` dentro de la transacción (51151). Todo rechazo por tope tras una autorización válida queda en la auditoría (`RETIRO_RECHAZO`, detalle `TOPE`, ya lo hace el CATCH). Con la fecha revelada se conserva el comportamiento anterior. Referencia: `Tests/Referencias/sp_Cierre_Caja_Retiro_Registrar.pre035.sql` (texto de la 033); el down la restaura; volcado actualizado. Casos SQL CB11a-c y 033 RC2z; C# CU10 y CAP-4a (clave inventada y monto sobre el tope: AUTORIZACION_NO_VALIDA, no el tope).
2. Torre de control. `sp_Dashboard_Administrativo` (texto de la 033 como base): `EFECTIVO_HOY` y `TRANSFERENCIA_HOY` van en NULL mientras la fecha no esté revelada. `Dashboard_Hoy` pasa a `decimal?`; `Js/Dashboard/Dashboard.js` muestra «Se verá al confirmar el conteo» en «Recibido hoy» y en los anillos del dinero. Referencia `sp_Dashboard_Administrativo.pre035.sql`, down y volcado. Prueba real CAP35-23b/25b. Conciliación (`sp_Factura_Reporte_Conciliacion_Pagos`): revisada, solo lista cierres VALIDOS guardados y filas «SIN CIERRE» sin importes; no calcula el esperado de hoy y no cambia (prueba CU10).
3. H-1. `Cierre_CajaVista.Intentos` recibe el conjunto de fechas reveladas: sin revelar, `esperado` y `diferencia` van en null en `Caja_Recepcion_Detalle` (para todos) y en `Caja_Recepcion_Intentos` (el controlador consulta `Reveladas`); revelada, completo. CAP35-22 en verde, CAP35-23c nueva.

**Menores**
4. `Guardar` relee `DIFERENCIA_INICIAL` con el candado (después de `Aplicar_Interno`) y lanza 51133 si ahora exige autorización y quien guarda no la había dado.
5. El enlace de intentos con la recepción filtra `MODO = @MODO` y solo en modo M.
6. `fn_Cierre_Caja_Conteo_Revelado` considera revelada la fecha con cualquier cierre anterior a la 035 (`CONTEO_ID IS NULL`), vigente o anulado. Consecuencia atendida: sin conteo y con un cierre anterior anulado la fecha queda revelada y el conteo no se podría confirmar a ciegas; `Guardar` ya solo exige el conteo si la fecha no está revelada y `Aplicar_Interno` crea el conteo (origen L, sin diferencia inicial, auditado) con lo que se guarda. Casos CB13a-c.
7. `Confirmar` con un conteo ya existente: si los montos difieren o ya hubo correcciones responde 51191 «El conteo de esta fecha ya está confirmado. Para cambiar los montos use «Corregir conteo»: el cambio queda registrado.»; con los mismos montos y sin correcciones sigue siendo idempotente. Caso CB12a.
8. Contrato de errores alineado (sección 3): `message` y datos aplanados.
9. Novedad 2.15.0: se quitó «Corregir el conteo hasta cuadrar requiere la autorización de un supervisor» (imprecisa) y la ya existente «Si el primer conteo tuvo diferencia, guardar pide supervisor aunque lo corrijas hasta cuadrar» cubre la regla; se añadió «La Torre de control no muestra lo cobrado de hoy hasta confirmar el conteo». Validada con `validar-nota.mjs`: válida. README y número de pruebas actualizados (2128).

Riesgo residual (sin cambio de decisión): con credenciales reales de un supervisor aún se puede sondear el tope, pero cada rechazo queda auditado.

**Resultados literales (v3)**
- MSBuild Debug: exit 0, 0 errores.
- Suite C#: `RESULTADOS QA: 2128 APROBADOS, 0 FALLIDOS`.
- `node --test` (8 suites): tests 614, pass 614, fail 0.
- Casos SQL: 031 «OK: casos 031 (107 comprobaciones)», 033 «OK: casos 033 (68 comprobaciones)», 034 «Casos: 84; fallidos: 0», 035 «Casos 035: 70 en verde».
- Integración: 031 «QA 031: 106 comprobaciones, 0 fallidas», 033 «QA 033: 62 comprobaciones, 0 fallidas», 034 «QA 034: 103 comprobaciones, 0 fallidas», 035 «QA 035: 16 comprobaciones, 0 fallidas», `031_cierre_caja_qa_migracion.ps1` «QA migracion 031: 26 comprobaciones, 0 fallidas».
- Recorridos por capas: `ejecutar_035.ps1` «RESULTADO INTEGRACION CAPAS 035: 43 OK, 0 FALLAS»; `ejecutar.ps1` (#130) «RESULTADO INTEGRACION CAPAS: 27 OK, 0 FALLAS».
- Migración 031 a 035: up, up repetido (Aplicadas 0, Omitidas 35, esquema idéntico), down (restaura el esquema de la 034; solo cambia el nombre autogenerado de una PK) y up (idéntico al primero).
- Bases temporales eliminadas.

## 10. Correcciones de la segunda revisión

1. **`RECIBIDO_AYER` (bloqueante).** `sp_Dashboard_Administrativo` devuelve `RECIBIDO_AYER` en NULL si `fn_Cierre_Caja_Conteo_Revelado(@AYER) = 0` (si no, ayer menos retiros revelaría su esperado). `Dashboard_Hoy.RECIBIDO_AYER` pasa a `decimal?`. `Dashboard.js`: con `RECIBIDO_AYER` nulo no se llama a `TC_Delta` y se muestra «Ayer: se verá al confirmar su conteo». Volcado y down actualizados; caso SQL CB11e; CAP35-23b (hoy y ayer nulos a ciegas) y CAP35-25b (hoy confirmado con valor y ayer, sin conteo, sigue nulo). Novedad 2.15.0: «La Torre de control no muestra lo cobrado de hoy ni de ayer hasta confirmar su conteo. Dónde: Torre de control.»; `validar-nota.mjs`: válida.
2. **`Caja_Cobro_Anular`.** `diferenciaRecepcion` va en null si la fecha de la recepción no está revelada (el controlador toma la fecha de `FECHA_HORA_RECEPCION` de los cobros anulados, o hoy si no hay, y consulta `Reveladas`; `Cierre_CajaVista.CobroAnulado(c, revelado)`). El JS no usa ese campo, por lo que lo tolera. Prueba CU10.
3. Comentario de `sp_Cierre_Caja_Retiro_Registrar` corregido: con la fecha revelada el tope se comprueba sin candado antes de la autorización; a ciegas solo después, bajo el candado. Volcado actualizado.
4. **Accesibilidad de intentos a ciegas.** `textoIntento` devuelve `oculto` (esperado y diferencia nulos); `Caja_Recepcion.js` y `Cierre_Caja_Trazabilidad.js` pintan `<span aria-hidden="true">—</span><span class="visually-hidden">` + `RR.MSG.SE_VERA`. Prueba JS `Tests/CierreCaja/cierre-caja-conteo-ciego-revision.test.js`.

**Riesgos residuales documentados (el dueño debe aceptarlos o decidir):** `POR_LIQUIDAR_EMPRESAS` (acumulado de facturas recibidas sin liquidar, incluye lo de hoy; no se tocó) y la suma de lo recibido por mensajero/orden (entregado y cobrado por orden) permiten estimar el esperado.

**Resultados literales**
- MSBuild Debug: exit 0, 0 errores. Suite C#: `RESULTADOS QA: 2128 APROBADOS, 0 FALLIDOS`. `node --test` (8 suites): tests 618, pass 618, fail 0.
- SQL: 031 «OK: casos 031 (107 comprobaciones)», 033 «OK: casos 033 (68 comprobaciones)», 034 «Casos: 84; fallidos: 0», 035 «Casos 035: 71 en verde».
- Integración: «QA 031: 106 comprobaciones, 0 fallidas», «QA 033: 62 comprobaciones, 0 fallidas», «QA 034: 103 comprobaciones, 0 fallidas», «QA 035: 16 comprobaciones, 0 fallidas»; `ejecutar_035.ps1` «43 OK, 0 FALLAS»; `ejecutar.ps1` «27 OK, 0 FALLAS».
- Migración: up (5 aplicadas), up repetido (Aplicadas 0, Omitidas 35, esquema idéntico), down (esquema de la 034; solo cambia el nombre autogenerado de una PK) y up (idéntico).

**Ajuste final (tercera revisión, APROBADO):** `Caja_Cobro_Anular` ahora entrega siempre `diferenciaRecepcion = null` (el SP no devuelve la fecha de la recepción y el JS no usa el campo); se quitó del controlador el cálculo de fechas y `CobroAnulado` tiene una sola firma (CU10 lo cubre). El comentario de `sp_Cierre_Caja_Retiro_Registrar` (up y volcado) dice «Con la fecha revelada, el tope se comprueba sin candado antes de la autorización y otra vez bajo el candado.» Verificado: MSBuild exit 0; `RESULTADOS QA: 2128 APROBADOS, 0 FALLIDOS`; node tests 618 pass 0 fail; `Casos 035: 71 en verde.`; CS3 (volcados) PASS.

## Decisión del dueño (13/12/2026)
Aceptados como riesgo conocido, sin ocultarlos: «Por liquidar a empresas» en la Torre de control (acumulado que permite deducir lo cobrado del día por diferencia) y la suma de lo entregado en las recepciones del día y del cobrado por orden. Motivo: requieren anotar y restar cifras a propósito, y recepciones e intentos quedan registrados.
