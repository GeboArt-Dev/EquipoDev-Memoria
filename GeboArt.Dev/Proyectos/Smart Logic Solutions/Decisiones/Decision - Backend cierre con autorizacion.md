---
tags: [Smart Logic Solutions, decision]
---

# Decision - Backend cierre con autorizacion (ADR 011, issue #122)

Volver al indice: [[Proyectos/Smart Logic Solutions/Inicio]]

Parte servidor de ADR 011 implementada en el worktree `D:\GeboArt.Dev\SLS-wt-122` (rama `fix/122-cierre-caja-unico` desde `origin/development` v2.11.11). Sin commit ni push. Pendiente del frontend: `Cierre_Caja.js`, `Cierre_Caja_Historial.js`, modal, vistas de pantalla, ticket, `Notas_Version.js`, `Tutor.js`, README.

## 1. Que se hizo

- Migracion `031_cierre_caja_autorizacion` (up 34 batches, down 16 batches), idempotente y con compuertas 51300-51304 (up) y 51392/51393 (down).
- 8 SP nuevos (Guardar, Rehacer, Anular, Detalle, Auditoria_Listar, Auditoria_Acceso_Denegado, Autorizacion_Verificar, Auditoria_Registrar), 4 funciones (`fn_Cierre_Caja_Ahora/Hoy/Totales/Anteriores`), 3 tablas, 3 triggers, indice unico filtrado `UX_CIERRE_CAJA_FECHA_VALIDO`.
- 9 SP redefinidos (Generar, Insertar de compatibilidad, Listar_Por_Rango, Conciliacion, Dashboard, Usuarios x4). Sus versiones anteriores quedan en `Tests/Referencias/*.pre031.sql` y el down las restaura textualmente.
- Script manual `mssql_database/scripts/031_permisos_cierre_iniciales.sql` (vista previa con `@CONFIRMAR = 0`, 1 usuario activo con restricciones por nombre, Stiven no administrador, transaccion unica, `LOG_EVENTOS`).
- Casos SQL `mssql_database/tests/031_cierre_caja_autorizacion_casos.sql` (68 comprobaciones; solo en base desechable, con guarda `$(BD_PRUEBAS)` y THROW 51299).
- Volcados UTF-16 de 3 tablas nuevas (con triggers), 2 tablas modificadas, 4 funciones y 17 SP.
- C#: `ReglasCierre`, `CN_Cierre_Caja`, `CD_Cierre_Caja`, entidades nuevas, `CodigoDeNumero`, `TraductorErroresSql` (51132), `Cierre_CajaController` + `Cierre_CajaVista`, `Factura_ReporteController` (S-3), `BaseController.PuedeOperarCierre` e `InvalidarPermisos`, `_Menu`, pantalla de permisos, `Global.marcarTodos`, `CN_Usuarios`/`CD_Usuario`/`UsuarioController`.

## 2. Decisiones de implementacion

- El servidor recalcula los totales dentro de la transaccion con `fn_Cierre_Caja_Totales` y compara el `SELLO_TOTALES` (SHA-256 hex en minuscula de un texto canonico). Si no cuadra: 51133 (y la lista de dias anteriores se verifica contra los `ANT_*`).
- El verificador de autorizacion se llama fuera de la transaccion de negocio y tiene su propia transaccion (los intentos fallidos sobreviven al rollback). Los rechazos 51127/51132 y 51133 se auditan despues del ROLLBACK (`RECHAZO_CONCURRENCIA`, `RECHAZO_DATOS_CAMBIARON`) y se relanza el error original.
- La contraseña se copia a una variable local y el parametro se pone en NULL; no se recorta, no se registra ni se devuelve. Nivel: dias = 0 con faltante, supervisor (permiso Autorizar o administrador); dias 1 a 31, solo administrador; 32 o mas y fecha futura se rechazan (51134, 51139).
- Bloqueo 5 fallos en 15 min por nombre escrito (tambien para nombres que no existen, con la misma respuesta) y limite S-1 de 10 fallos por ejecutor en 15 min.
- Los permisos se leen en vivo en los SP (la cache de 2 minutos de `BaseController` solo afecta al menu y al control del controlador). Al guardar un usuario se invalida su entrada en este servidor (`InvalidarPermisos`).
- `CIERRE_CAJA = 0` fuerza `CIERRE_CAJA_AUTORIZAR = 0` en `sp_Usuarios_Modificar` y un CHECK impide Autorizar sin Cierre de caja.
- Solo un administrador cambia las dos banderas; para los demas `CN_Usuarios` las envia como NULL (= no cambiar). Cada cambio escribe `LOG_EVENTOS` (accion `PERMISO_CIERRE`).
- El dashboard solo lo ve el administrador (`DashboardController.Permitido`), por eso los dos contadores nuevos no necesitan filtro adicional.
- Fechas JSON: `dd/mm/yyyy`; fecha y hora: `dd/mm/yyyy hh:mm`. Montos como numero. Nunca se devuelve clave ni hash.

## 3. Desviaciones respecto al ADR

1. `CIERRE_CAJA_FACTURA` tiene la columna extra `ASIGNACION_ID` y la PK es `(CIERRE_ID, GRUPO, ASIGNACION_ID)`. Motivo: `DELIVERY_ASIGNACION` no es unica por (NFACTURA, EMPRESA_ID) y la PK del ADR podia impedir guardar.
2. SP auxiliar `sp_Cierre_Caja_Auditoria_Registrar` (no listado en el ADR).
3. Compuertas propias: 51300 a 51304 (up) y 51392/51393 (down). La compuerta 51302 aborta si una `FECHA_CIERRE` no se puede leer; 51303 si 1230 y 1231 difieren; 51304 si otra fecha tiene mas de un cierre.
4. `sp_Cierre_Caja_Insertar` (compatibilidad con la app anterior) tambien escribe auditoria con `ORIGEN = 'COMPAT'`. Riesgo R9: permite un faltante sin autorizacion; la app nueva ya no lo llama.
5. Se elimino el endpoint `Cierre_Caja_Insertar` del controlador y `Buscar_Id_Por_Fecha` de CD (saltaban la autorizacion). `CIERRE_EXISTENTE_ID` desaparece del DTO: el cierre existente viaja en `vigente` y `validos`.
6. `Listar_Por_Rango` filtra por `FECHA_DIA` (ya no usa la conversion OR de textos).
7. 51132 sale del SP como `texto||nombre||hh:mm`; la capa de datos deja el texto en `message` y el resto en `modificadoPor` y `modificadoA`.
8. Se mantiene la accion `Cierre_Caja_Historial` sin parametros (vista parcial) ademas de `Historial`, para no romper el frontend actual; el frontend puede dejar una sola copia.
9. El esquema minimo de base usado para probar es solo de pruebas (fuera del repo).

## 4. Contratos JSON (respuesta `{ success, data }`; error de negocio HTTP 200 `{ success:false, codigo, message, ...datos }`; sin permiso 403 sin cuerpo)

Cuerpo de las peticiones POST: JSON (o formulario) con los nombres en camelCase. `autorizacion: { propia: bool, usuario: string (max 50, obligatorio si propia = false), clave: string (1 a 128, no se recorta) }`. El servidor ignora cualquier ejecutor o hash que envie el cliente.

- `POST Cierre_Caja/Cierre_Caja_Generar` `{ fecha }` -> `data`: `fecha, hoy, dias, dentroPlazo, totales{cantidadFacturas, subtotal, costoEnvios, total, pago, montoDelivery, retencionIsr, totalNeto, efectivo, transferencia, totalRecolectado}, grupos{delDia{cantidad,total,pago,efectivo,transferencia,cobrado}, anteriores{... , fechaDesde, fechaHasta}, asignacionFechaInvalida}, anterioresPorFecha[{fechaAsignacion,cantidad,total,cobrado}], anteriores[{nfactura,empresaId,fechaAsignacion,mensajero,total,pago,efectivo,transferencia,cobrado}], selloTotales, vigente|null, validos[], anuladoSinReemplazoId|null, tardias{cantidad,cobrado}|null, capacidades{operar, autorizaPropioFaltante, autorizaPropioFechaPasada, verAuditoria, verSeguridad}`.
- `POST Cierre_Caja_Guardar` `{ fecha, fisicoEfectivo, fisicoTransferencia, observaciones, motivo?, selloTotales, autorizacion? }` -> `{ cierreId, faltanteAutorizado }`.
- `POST Cierre_Caja_Rehacer` `{ cierreId, fecha?, fisicoEfectivo, fisicoTransferencia, observaciones, motivo, selloTotales, autorizacion }` -> `{ cierreId, reemplazaA }`.
- `POST Cierre_Caja_Anular` `{ cierreId, motivo, autorizacion }` -> `{ cierreId, fecha }`.
- `GET Cierre_Caja_Historial?desde&hasta&estado=V|A|T` (fechas `dd/mm/yyyy` o `yyyy-mm-dd`) -> `{ filas[cierre], indicadores{cantidadCierres, fisicoEfectivo, fisicoTransferencia, fisicoTotalRecibido, totalRecolectado, diferencia, cierresFaltante, cierresSobrante, cierresCuadrados} }` (indicadores solo de VALIDOS).
- `POST Cierre_Caja_Detalle` `{ cierreId, modo? }` (modo: `RESUMEN` por defecto, `DETALLE_ANTERIORES`, `DETALLE_COMPLETO`) -> `{ cierre, anterioresPorFecha, facturas|null, modo, detalleDisponible{resumen, anteriores, completo}, motivoNoDisponible|null }`. Modo desconocido: `VALIDACION`. `DETALLE_COMPLETO`: `MODO_NO_DISPONIBLE`. `DETALLE_ANTERIORES` sin lista: `DETALLE_NO_GUARDADO`.
- `POST Cierre_Caja_Auditoria` `{ cierreId }` -> lista `{ id, fechaHora, accion, cierreId, cierreNuevoId, fechaDia, ejecutorId, ejecutor, ejecutorRealId, ejecutorTipo, autorizadorId, autorizador, autorizacionPropia, usuarioIndicado, faltante, motivo, observacion, cambios (JSON), detalle, origen, esSeguridad }`. 403 si no puede autorizar ni es administrador; los eventos de seguridad solo se incluyen para administradores.
- `cierre` (en `vigente`, `validos`, `filas`, `Detalle`): `cierreId, fecha, hora, fechaDia, cantidadFacturas, subtotal, envio, total, pago, efectivo, transferencia, totalRecolectado, fisicoEfectivo, fisicoTransferencia, fisicoTotalRecibido, diferencia, observaciones, usuarioId, usuario, estado (V|A), reemplazaAId, reemplazadoPorId, motivo, autorizo, autorizacionPropia, faltanteAutorizado, creadoEn, anuladoEn, anuladoPor, anulacionAutorizo, motivoAnulacion, antCantidad, antTotal, antPago, antEfectivo, antTransferencia, antCobrado, antFechaDesde, antFechaHasta, detalleGuardado, duplicado` (los `ant*` son null en cierres anteriores a la 031).
- `POST Factura_Reporte/ObtenerReporteConciliacionPagos`: igual que antes (`resultado`, `data`, `mensaje`), solo cierres VALIDOS y con los campos nuevos `FECHA_DIA, ESTADO, REEMPLAZA_A_ID, FALTANTE_AUTORIZADO, AUTORIZO_NOMBRE, AUTORIZACION_PROPIA, MOTIVO, ANT_CANTIDAD, ANT_COBRADO, DETALLE_GUARDADO`. Ahora exige Interno y acceso al cierre.
- `GET Dashboard/Datos`: `ATENCION.CIERRES_CAMBIADOS_24H` y `ATENCION.FALTANTES_AUTORIZADOS_24H`.
- Codigos de `codigo` en errores: `VALIDACION, AUTORIZACION_NO_VALIDA, AUTORIZACION_BLOQUEADA, CONCURRENCIA (con modificadoPor y modificadoA), DATOS_CAMBIARON, FUERA_PLAZO, YA_ANULADO, SIN_PERMISO, MOTIVO_CORTO, OBSERVACION_FALTANTE, FECHA_FUTURA, SIN_FACTURAS, REQUIERE_AUTORIZACION, DUPLICADO_PENDIENTE, NO_ENCONTRADO, FECHA_NO_EDITABLE, MONTO_INVALIDO, MODO_NO_DISPONIBLE, DETALLE_NO_GUARDADO, REGLA`.
- Vistas: sin permiso devuelven `_SinPermiso` con 403; `Cierre_Caja`, `Historial` y la vista parcial `Cierre_Caja_Historial`.
- Pantalla de permisos: ids `R.CIERRE_CAJA` y `R.CIERRE_CAJA_AUTORIZAR` (este con `data-excluir-marcar-todo="true"`, que `Global.marcarTodos` respeta). El frontend debe ocultar o deshabilitar estos dos para quien no sea administrador (el servidor igual los ignora).

## 5. Resultados de pruebas

- Casos SQL en LocalDB (SQL Server 2019, instancia MSSQLLocalDB, base desechable creada fuera del repo): 68 de 68 correctos (C1 a C16, C18, C20 a C26; C17 y C19 se verifican aparte).
- Migracion: up, down, up y down de nuevo sin errores; despues del down las 9 definiciones coinciden con las anteriores (salvo cabecera y lineas en blanco). Casos de permisos iniciales probados: vista previa, aplicacion, Stiven administrador (51323) y nombre duplicado (51322).
- `DbMigrator validate`: correcto.
- Compilacion MSBuild Debug de `SLS_MVC.sln`: sin errores.
- C# (`WhatsAppUnitTests.exe`, igual que el CI): 2058 aprobadas, 0 fallidas (26 pruebas nuevas en `Tests/CierreCaja/CierreCajaAutorizacionTests.cs` y 6 pruebas existentes de los cierres 029/030 y de errores adaptadas al nuevo flujo).
- Node (`node --test` sobre Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion): 456 aprobadas, 0 fallidas.
- No se tocaron bases reales ni servidores. Se uso LocalDB solo en local.

## 6. Riesgos y pendientes

- R9: `sp_Cierre_Caja_Insertar` de compatibilidad permite faltante sin autorizacion; retirarlo cuando la app antigua deje de usarse.
- La cache de permisos de 2 minutos sigue por servidor (se invalida al guardar un usuario en ese servidor; los SP leen en vivo).
- Puede haber filas duplicadas en `DELIVERY_ASIGNACION` por factura; la lista de dias anteriores las guarda una por asignacion.
- Frontend: llamar a los contratos de arriba, quitar el uso de `CIERRE_EXISTENTE_ID` y del endpoint `Cierre_Caja_Insertar`, unificar el ticket y escribir novedades, version y README.
- Antes de aplicar en produccion: aprobacion del dueño, copia de seguridad y ejecucion manual de `031_permisos_cierre_iniciales.sql` con `@CONFIRMAR = 0` primero.
