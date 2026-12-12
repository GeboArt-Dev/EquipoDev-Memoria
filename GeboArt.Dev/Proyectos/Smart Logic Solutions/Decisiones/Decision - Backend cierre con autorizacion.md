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

## 7. Correcciones tras QA (12/12/2026)

QA rechazo el issue #122 (ver [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/QA - Modificar cierre de caja con autorizacion|QA]]). Correcciones hechas en la migracion 031 (aun sin aplicar en ningun entorno), sin cambiar contratos:

- **H-1 (Bloqueante).** `sp_Cierre_Caja_Rehacer` y `sp_Cierre_Caja_Anular` registran `RECHAZO_CONCURRENCIA` (con `CIERRE_ID`, ejecutor y `DETALLE` Rehacer o Anular) antes de lanzar 51132 o 51135 sobre un cierre ya reemplazado o anulado. La prevalidacion ocurre antes de `BEGIN TRANSACTION`, asi que el THROW no revierte la auditoria. No toca los contadores de intentos fallidos. Volcados UTF-16 de ambos SP actualizados.
- **H-2 (decision de la spec: RN-15 y HU-11).** `CIERRES_CAMBIADOS_24H` de `sp_Dashboard_Administrativo` suma tambien `CREACION_FECHA_PASADA`. Para no contar dos veces, `FALTANTES_AUTORIZADOS_24H` queda solo con `CREACION` y `CREACION_FALTANTE` con faltante. Volcado actualizado.
- **H-3.** `cierre-caja-estatico.test.js` ya no fija `2.12.0` ni `v2120`: busca la nota por su contenido y comprueba que la clave del Tutor corresponda a una nota existente.
- **H-4.** El aviso de la Torre dice «Cierres de caja modificados o anulados: N» (texto de la spec) y enlaza al Historial.
- **H-5.** El motivo y la observacion de faltante exigen 10 caracteres sin contar espacios en blanco (espacios, tabuladores, saltos de linea) al inicio y al final. Nueva `fn_Cierre_Caja_Largo_Texto` (SQL, usada en Guardar, Rehacer y Anular; el `down` la elimina), `CK_CIERRE_CAJA_FALTANTE` con la misma regla en linea y `CN_Cierre_Caja.Preparar` (parametro `pideMotivo`: Rehacer y Anular usan `ReglasCierre.TextoValido` y lanzan `MOTIVO_CORTO`). El JS ya recortaba con `trim()`; solo se aclaro el comentario. En Guardar el motivo sigue exigiendose solo en fecha pasada (lo valida el SP).
- **H-6.** `sp_Factura_Reporte_Conciliacion_Pagos` agrega una fila `ESTADO = 'S'`, `ESTADO_CUADRE = 'SIN CIERRE'`, `CIERRE_ID = 0` y todo en cero por cada fecha del rango con solo cierres anulados. `Conciliacion_Pago.js` la muestra con insignia «SIN CIERRE», sin boton de imprimir y sin contarla en los indicadores, la impresion ni el Excel.
- **H-7.** El validador se invoca asi: `node <skill>/scripts/validar-nota.mjs validar --archivo <nota.md> --audiencia usuario --proyecto "Smart Logic Solutions" --version 2.12.0` (la nota en formato `Versión X.Y.Z` con categorias; `--audiencia` es obligatorio). Nota 2.12.0: 0 infracciones (exit 0).
- **H-8.** Cabecera del `down`: indica que sin la 031 aplicada se detiene con 51392 sin cambiar nada.

Pruebas nuevas (fallan sin la correccion):
- H-1: casos SQL C27a-c; C# `Test_Cierre031_Correccion_H1_*`; QA `QA-CONC-audita-rechazo`.
- H-2: caso SQL C4e; C# `Test_Cierre031_Correccion_H2_*`; JS S9; QA `QA-RN15-fecha-pasada`.
- H-5: casos SQL C2b2 y C28a-d; C# `Test_Cierre031_Correccion_H5_*` (Rehacer y Anular con tabuladores, saltos de linea y 9 caracteres); JS de reglas; QA `QA-RN4-motivo-tabs`.
- H-6: caso SQL C18b y C18c; JS S9b; QA `QA-HU6-conciliacion-sin-cierre`.

Resultados tras las correcciones: MSBuild Debug 0 errores y 0 advertencias; C# 2064 aprobadas, 0 fallidas; Node (8 carpetas) 513 aprobadas, 0 fallidas; casos SQL del dev 79 de 79; QA integracion 87 de 87; QA migracion 18 de 18 (LocalDB, bases `qa122_*` desechables ya borradas).

## 5. Correcciones tras revision (12/12/2026)

Revision: [[Proyectos/Smart Logic Solutions/QA/Review - Modificar cierre de caja con autorizacion]]. La 031 no esta aplicada en ningun entorno, por eso se edito en su sitio (up, volcados y casos); el `down` no cambia. Sin commit ni push.

- **Importante 1 (51135 en Anular):** el CATCH de `sp_Cierre_Caja_Anular` audita ahora `IN (51127, 51132, 51135)` como `RECHAZO_CONCURRENCIA`. `sp_Cierre_Caja_Rehacer` no tenia el hueco: dentro de su TRY solo salen 51132 y 51133 (el 51135 sale antes de la transaccion y ya se audita) y `sp_Cierre_Caja_Guardar` cubre 51127 y 51132. Volcado `dbo.sp_Cierre_Caja_Anular.StoredProcedure.sql` actualizado (UTF-16 con BOM). Pruebas: casos SQL `C27d`/`C27e` (la verificacion de autorizacion se sustituye un instante por una version que anula el cierre, simulando a la otra persona; falla con el codigo anterior), prueba de integracion `QA-HU3-concurrencia-anular` (dos conexiones, candado de la fecha retenido de verdad) y el test C# `Test_Cierre031_Revision_Anular_AuditaRechazoConcurrencia`, que exige que todo `THROW 51127|51132|51135` dentro del TRY de los 3 SP este en la lista del CATCH.
- **Menor 3 (tarjeta de Conciliacion):** `Factura_Reporte.cshtml` muestra la tarjeta solo con `SessionHelper.GetTipo() == "Interno" && (CIERRE_CAJA || HOME_ADMINISTRATIVO)` (igual que el servidor y el menu). `Conciliacion_Pago.js` maneja `ajax.error`: 401 vuelve al login, 403 muestra «No tiene permiso para ver la Conciliación de pagos. Pida acceso a un administrador.» y otro fallo muestra un aviso generico; ya no sale el error de DataTables. Prueba JS `S14`.
- **Menor 4 (volcado):** nuevo `mssql_database/Tables/dbo.fn_Cierre_Caja_Largo_Texto.UserDefinedFunction.sql` (UTF-16 con BOM, generado del texto de la up). El test `Volcados` ahora comprueba 5 funciones y un test nuevo compara el volcado con la up.
- **Menor 5 (motivo y espacios Unicode):**
  - `CN_Cierre_Caja.Cierre_Caja_Guardar` exige `ReglasCierre.TextoValido(Motivo)` (`MOTIVO_CORTO`) cuando la fecha es anterior a hoy (`HoyRD`); el SQL repite la regla.
  - Lista unica de blancos: controles 9 a 13, espacio, U+0085, U+00A0, U+1680, U+2000 a U+200B, U+2028, U+2029, U+202F, U+205F, U+3000 y U+FEFF. C#: `ReglasCierre.EsBlanco` y `LargoSinBlancos`. JS: expresion de extremos en `textoValido`. SQL: `fn_Cierre_Caja_Largo_Texto` y `CK_CIERRE_CAJA_FALTANTE` (y su volcado en `dbo.CIERRE_CAJA.Table.sql`). U+200C, U+200D y similares no cuentan como blanco (igual que `Trim()` de .NET y de JS, salvo U+200B y U+0085 que se añadieron a proposito).
  - Hallazgo al probar: con la intercalacion `SQL_Latin1_General_CP1_CI_AS`, `REPLACE` no sustituye U+1680 ni U+202F al final del texto. Por eso cada `REPLACE` lleva `COLLATE Latin1_General_BIN2` (comparacion por codigo). Un `DECLARE @T ... COLLATE` no sirve porque la variable vuelve a la intercalacion de la base.
  - Pruebas: casos SQL `C29a` a `C29d` (funcion, los 26 blancos al inicio y al final, Guardar con motivo de U+2003, CHECK del faltante), test C# de la lista completa en C#/SQL/JS, test C# de Guardar con fecha pasada y prueba JS `R1b`.
- **Menor 6 (CSS de `#ccEstilos`):** vive solo en `Cierre_Caja_Reglas.js` como `ESTILOS` y lo reutilizan `Cierre_Caja_Autorizacion.js`, `Cierre_Caja_Detalle.js` y `Cierre_Caja_Impresion.js`. Desviacion de la solucion propuesta (exportarlo desde `CierreCajaAutorizacion`): la Conciliacion de pagos carga Impresion sin Autorizacion, y Reglas se carga en todas las pantallas del cierre. Prueba JS `S13`.
- **Ajuste de una prueba existente:** `Test_Err_05c` usaba la fecha fija 11/12/2026 sin motivo; ahora usa la fecha de hoy para llegar a la capa de datos.
- **Resultados:** C# 2068 aprobadas y 0 fallidas (CI en Debug); node 516 de 516 en las 8 carpetas; casos SQL 85 comprobaciones; integracion QA 88 y 0 fallidas; migracion QA 18 y 0 fallidas (incluye up, down y up); validador de notas: 0 infracciones. README con 2068 pruebas. El Importante 2 de la revision (C-PRE-1 y C-PRE-2 contra staging) sigue como paso previo al merge.

## 6. Anexo A implementado (duplicados historicos)

Decisiones del dueño: la 031 no anula ni modifica ningun cierre (tampoco el 1231); SA-1 rehacer en una fecha duplicada anula tambien los demas con casilla, administrador y una fila de auditoria por cada uno; SA-2 nota condicionada en el Historial; SA-3 insignia tambien en la Conciliacion.

- **Esquema:** `CIERRE_CAJA.LEGADO bit NOT NULL DEFAULT 0` (1 = VALIDO que compartia fecha con otro VALIDO al aplicar la 031), `CK_CIERRE_CAJA_LEGADO` (LEGADO = 1 solo con CREADO_EN NULL) y el indice `UX_CIERRE_CAJA_FECHA_VALIDO` filtrado por `ESTADO = 'V' AND LEGADO = 0` (si una 031 anterior lo dejo sin LEGADO, se recrea). Solo la migracion escribe LEGADO. La 031 imprime cuantas filas y fechas marco; la poscondicion 51304 queda solo como defensa y el 51303 desaparece.
- **Rehacer:** parametro `@ANULAR_OTROS_VALIDOS`. Sin confirmar y con otros VALIDOS lanza 51142 (texto `||id1,id2`) antes de verificar la autorizacion, asi no consume intento. Dentro de la transaccion relee el elegido y los otros con UPDLOCK y HOLDLOCK; si aparece un VALIDO con LEGADO = 0 responde 51132. Anula los otros con `REEMPLAZADO_POR_ID` = nuevo y escribe una fila `ANULACION` por cada uno; el resultado trae `ANULADOS_JUNTO`. Anular, Guardar e Insertar (compat) no cambian y no miran LEGADO.
- **Lecturas:** Generar RS4 trae LEGADO y va por CIERRE_ID ascendente; Detalle trae LEGADO, DUPLICADO y OTROS_VALIDOS; Listar RS1 trae LEGADO y RS2 `FECHAS_DUPLICADO_LEGADO` (fechas del rango con mas de un VALIDO legado); la Conciliacion trae DUPLICADO. Volcados UTF-16 regenerados (4 SP, Conciliacion y la tabla).
- **C#:** `TraductorErroresSql` convierte el 51142 en `Datos["otrosValidos"]` (con `ListaDeNumeros`); `Cierre_CajaVista` con `legado`, `otrosValidos`, `duplicadoLegado` (vigente null con mas de un VALIDO) y `fechasDuplicadoLegado`; la respuesta de Rehacer trae `anuladosJunto`.
- **Frontend:** constante `VERSION_CIERRE_UNICO` y textos de la insignia solo en `Cierre_Caja_Reglas.js`; `accionesCierre` (plazo primero; con duplicado dentro del plazo se puede rehacer y anular cada uno, fuera solo ver y reimprimir); aviso B-EXISTE con una fila de acciones por cierre; `Iniciar_Rehacer(id)`; casilla obligatoria en el modal con los N.º de los otros; insignia en Historial, detalle y Conciliacion; nota SA-2 oculta por defecto y visible solo si el rango trae fechas duplicadas. Novedad Interno en Mejorado («Los cierres duplicados de antes se marcan y se pueden corregir.») con 0 infracciones del validador; no cambia la clave del Tutor.
- **Pruebas nuevas:** casos SQL C30z, C30a-h (106 comprobaciones); migracion QA con L1-L6 y el patron real (88 filas, 36 fechas, 6 con 3 cierres; up, down, up/down/up); integracion QA-ANEXOA-* (indice, Guardar 51127, Generar RS4, Detalle, Listar RS1/RS2, Conciliacion, Rehacer 51142, Rehacer con confirmacion y Rehacer a la vez en 2 conexiones); C# U-A1, U-A2, S-A1 y S4/S5 ajustadas; node `cierre-caja-duplicados.test.js` (A1-A6, J-A1 a J-A5) y R13 ajustada.
- **Resultados:** C# 2071 aprobadas y 0 fallidas (compilado como el CI, Debug); node 533 de 533 en las 8 carpetas; casos SQL 106 comprobaciones; integracion QA 98 y 0 fallidas; migracion QA 26 y 0 fallidas; validador de notas 0 infracciones; MSBuild Debug sin errores. README con 2071 pruebas y la nota de despliegue (C-PRE-1 informativa, foto de los indicadores y copia de seguridad obligatoria).
