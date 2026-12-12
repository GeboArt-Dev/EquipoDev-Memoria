---
tags: [Smart Logic Solutions, dev]
---

# Dev - Retiro parcial de efectivo (backend, issue #130)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Base: ADR 012 (aprobado) y Spec aprobada. Rama `feat/130-retiro-parcial-efectivo`, worktree `D:\GeboArt.Dev\SLS-wt-130`. Sin commit ni push.

## Migración

Número **033** (`033_retiro_parcial_efectivo.up.sql` y `.down.sql`, en `mssql_database/Migrations`). El ADR decía 032, pero la 032 ya la ocupa #134 (`032_cierre_caja_torre_faltante`).

- Tablas nuevas: `CIERRE_CAJA_RETIRO` (correlativo sin IDENTITY, MAX+1 bajo candado, estados V/A) y `CIERRE_CAJA_RETIRO_GUARDADO` (solo inserción).
- Triggers: no borrar retiros, solo transición V a A (cambiar cualquier otra columna hace rollback y 51168), retiros guardados inmutables.
- `CIERRE_CAJA`: `RETIROS_CANTIDAD` y `RETIROS_MONTO` (DEFAULT 0, CHECK). `CIERRE_CAJA_AUDITORIA`: `RETIRO_ID`, índice y 4 acciones nuevas (`RETIRO_REGISTRO`, `RETIRO_ANULACION`, `RETIRO_IMPRESION`, `RETIRO_RECHAZO`) en el CHECK.
- `fn_Cierre_Caja_Retiros` y `fn_Cierre_Caja_Totales` (RET_CANTIDAD, RET_MONTO, EFECTIVO_ESPERADO, TOTAL_ESPERADO; el sello incluye los retiros).
- SP nuevos (9): `sp_Cierre_Caja_Retiro_Registrar`, `_Anular`, `_Disponible`, `_Usuarios`, `_Listar`, `_Comprobante` y los internos `_Validar_Interno`, `_Insertar_Interno`, `_Anular_Interno`.
- SP modificados (9): `Auditoria_Registrar` y `Autorizacion_Verificar` (solo parámetros opcionales), `Generar`, `Guardar`, `Rehacer`, `Detalle`, `Listar_Por_Rango`, `sp_Factura_Reporte_Conciliacion_Pagos`, `sp_Dashboard_Administrativo`.
- Compuertas up 51330 (031 y 032 aplicadas), 51331 (índice único con filtro LEGADO), 51332 (poscondición); down 51394 (no aplicada) y 51395 (ya hay retiros: no revierte). El up no actualiza ni borra datos existentes.
- El down restaura textualmente los 10 objetos desde `Tests/Referencias/*.pre033.sql` (los textos de la 031/032; un test comprueba que coinciden).
- Aplicada y probada en LocalDB desechable (031 + 032 + 033): up, down, up, up repetido (idempotente) y down con retiros (rechaza con 51395). Esa base ya se eliminó.

## Archivos

Nuevos: `CapaEntidad/Cierre_Caja_Retiro.cs`, `CapaDatos/CD_Cierre_Caja_Retiro.cs`, `CapaNegocio/ReglasRetiro.cs`, `CapaNegocio/CN_Cierre_Caja_Retiro.cs`, `Tests/CierreCaja/RetiroEfectivoTests.cs`, `mssql_database/tests/033_retiro_parcial_efectivo_casos.sql`, migración 033 up/down, 10 `Tests/Referencias/*.pre033.sql`, volcados UTF-16 (2 tablas, `fn_Cierre_Caja_Retiros` y 9 SP nuevos).
Modificados: `Cierre_Caja.cs`, `Dashboard_Administrativo.cs`, `Factura_Reporte.cs`, `ReglaNegocioException.cs` (códigos 51150-51167), `TraductorErroresSql.cs`, `CD_Cierre_Caja.cs`, `CN_Cierre_Caja.cs`, `Cierre_CajaController.cs`, `Cierre_CajaVista.cs`, los 3 csproj de capas, `WhatsAppUnitTests.cs`, `CierreCajaAutorizacionTests.cs` y `CierreFechaRecepcionTests.cs` (los volcados se comparan con la 033 para lo que ella redefine), `.github/workflows/backend-iis-deploy.yml` (compila `RetiroEfectivoTests.cs`) y los volcados de los objetos modificados.
No se tocaron `Js/Notas_Version.js`, `README.md`, `VERSION` ni `Inicio.md`.

## Contrato de endpoints (todos POST en `Cierre_Caja/`, JSON camelCase, fechas dd/mm/yyyy, fecha y hora dd/mm/yyyy HH:mm)

Éxito: `{ success: true, data }`. Error de negocio: HTTP 200 `{ success: false, codigo, message, ...datos }`. Sin permiso: 403 sin cuerpo (mismo control que el resto del cierre). El ejecutor sale de la sesión; el cliente nunca envía ejecutor ni hash. Todo texto de error es para el usuario, sin detalle técnico.

1. `Cierre_Caja_Retiro_Formulario` (sin parámetros) -> `{ hoy, disponible:{hoy, recibido, retirosCantidad, retirosMonto, disponible, calculadoEn}, cierreHoy:{cierreId, usuario, hora}|null, usuarios:[{id, nombre}], actual:{id, nombre}, destinos:[{codigo, texto}], capacidades }`.
2. `Cierre_Caja_Retiro_Disponible` (sin parámetros) -> `{ disponible:{...igual que arriba}, cierreHoy|null }`. Para refrescar el efectivo disponible al abrir o reintentar.
3. `Cierre_Caja_Retiro_Listar` `fecha?` (dd/mm/yyyy, vacío = hoy) -> `{ fecha, hoy, retiros:[retiro], retirosCantidad, retirosMonto, disponible|null (solo hoy), cierre:{cierreId, usuario, hora}|null, anulacion:{dentroPlazo, nivel:"SUPERVISOR"|"ADMIN"|"NINGUNO", autorizaPropia} }`.
   - `retiro` = `{ retiroId, fechaDia, fechaHora, monto, destino, destinoTexto, referencia, motivo, entrega, recibeTipo ("I"|"E"), recibe, recibeDocumento (enmascarado: cuatro puntos y últimos 4), registradoPor, autorizo, autorizacionPropia, estado ("V"|"A"), anuladoEn, anuladoPor, anulacionAutorizo, motivoAnulacion, puedeAnularPlazo, cierreRehechoId, anulacionCierreId }`.
4. `Cierre_Caja_Retiro_Registrar` cuerpo `{ monto, entregaId, recibe:{tipo:"I"|"E", usuarioId?, nombre?, documento?}, destino:"CAJA_FUERTE"|"DEPOSITO"|"OFICINA", referencia?, motivo?, fecha? (si viene debe ser hoy), autorizacion:{propia:bool, usuario?, clave} }` -> `{ retiroId, monto, fechaHora, disponible }` (disponible = lo que queda tras el retiro). Siempre exige autorización de supervisor o administrador (sin ella: `REQUIERE_AUTORIZACION`).
5. `Cierre_Caja_Retiro_Anular` cuerpo `{ retiroId, motivo (10 a 500), autorizacion }` -> `{ retiroId, fecha, disponible|null }`. Hoy autoriza un supervisor; de 1 a 31 días, un administrador.
6. `Cierre_Caja_Retiro_Comprobante` `retiroId` -> comprobante `{ retiroId, fechaDia, fechaHora, monto, destino, destinoTexto, referencia, motivo, entrega, recibeTipo, recibe, recibeDocumento (COMPLETO), registradoPor, autorizo, autorizacionPropia, estado, anuladoEn, anuladoPor, anulacionAutorizo, motivoAnulacion, cierreRehechoId, anulacionCierreId, marca, impresoPor, impresoEn }`. `marca`: `null` = original (primera impresión de un retiro válido), `"COPIA"` desde la segunda, `"ANULADO"` si está anulado. El servidor decide la marca y audita cada impresión antes de devolver; el frontend no debe cachear ni imprimir sin llamar. Es la única salida con el documento completo.

Extensiones de endpoints existentes:
- `Cierre_Caja_Generar`: `totales` suma `retirosCantidad`, `retirosMonto`, `efectivoEsperado`, `totalEsperado` (la diferencia del cierre = contado - `totalEsperado`; `totalRecolectado` sigue bruto); nuevas listas `retiros` (válidos de la fecha: `retiroId, fechaHora, monto, destino, destinoTexto, referencia, entrega, recibeTipo, recibe`) y `retirosGuardados` (los del cierre vigente).
- Cierre (`vigente`, `validos`, historial): `retirosCantidad` y `retirosMonto`. Indicadores del historial: `retirosMonto`. `Cierre_Caja_Detalle`: `retiros` (con destino, referencia, entrega y recibe solo en el modo `DETALLE_ANTERIORES`).
- `Cierre_Caja_Rehacer`: `solicitud.retiro` opcional: `{ operacion:"REGISTRAR", ...mismos campos de registrar }` o `{ operacion:"ANULAR", retiroId }`. Usa la autorización y el motivo del cierre (una sola autorización). Respuesta: se añade `retiroId` (nulo si no hubo cambio de retiro).
- Torre de control (`Dashboard_Atencion`): `RETIROS_ANULADOS_24H`, `RETIRO_ANULADO_ULTIMO_ID`, `RETIRO_ANULADO_ULTIMO_FECHA` (dd/mm/yyyy). Los retiros registrados no avisan, solo los anulados.
- Conciliación (`Factura_Reporte_Conciliacion_Pagos`): `RETIROS_CANTIDAD`, `RETIROS_MONTO`; `ESTADO_CUADRE` compara lo contado con recolectado menos retiros.

Códigos de error nuevos (campo `codigo`; datos extra entre paréntesis): `RETIRO_MONTO_INVALIDO` 51150, `RETIRO_SUPERA_DISPONIBLE` 51151 (`disponible`), `RETIRO_CIERRE_GUARDADO` 51152 (`guardadoPor`, `guardadoA`, `cierreId`), `RETIRO_REHACER_CIERRE` 51153 (`cierreId`), `RETIRO_FECHA_NO_HOY` 51154, `RETIRO_NO_ENCONTRADO` 51155, `RETIRO_YA_ANULADO` 51156 (`anuladoPor`, `anuladoA`), `RETIRO_FUERA_PLAZO` 51157, `RETIRO_ENTREGA_INVALIDA` 51158, `RETIRO_RECIBE_INVALIDO` 51159, `RETIRO_MISMA_PERSONA` 51160, `RETIRO_EXTERNO_NOMBRE` 51161, `RETIRO_EXTERNO_DOCUMENTO` 51162, `RETIRO_DESTINO_INVALIDO` 51163, `RETIRO_TEXTO_LARGO` 51164, `RETIRO_OPERACION_INVALIDA` 51165, `RETIRO_FECHA_DISTINTA` 51166, `RETIRO_OCUPADO` 51167; 51168 y 51169 salen como `REGLA`. Se reutilizan `AUTORIZACION_NO_VALIDA`, `AUTORIZACION_BLOQUEADA`, `REQUIERE_AUTORIZACION`, `MOTIVO_CORTO`, `SIN_PERMISO`, `DATOS_CAMBIARON`, `CONCURRENCIA`. Si el monto supera el disponible se rechaza antes de pedir o consumir la autorización (no cuenta como intento fallido).

## Desviaciones del ADR

1. Migración 033 en lugar de 032 (la 032 es #134). La compuerta 51330 exige además la 032 (el Dashboard parte de su versión, con `CIERRES_CAMBIADOS_FALTANTE_24H`).
2. No hay `MontoEnLetras` ni `montoEnLetras` en el comprobante: el dueño respondió "No es necesario ponerlo en letras" a D-R12 (se omite la prueba RU5 de letras; un test comprueba que no existe).
3. Parámetros de texto de los SP declarados `NVARCHAR(4000)` y el monto `DECIMAL(19,4)` (no 100/50/500 ni 18,2) para que el SP detecte el exceso o un tercer decimal y rechace (51150, 51161, 51162, 51164) en lugar de truncar en silencio.
4. SP interno extra `sp_Cierre_Caja_Retiro_Validar_Interno` (validación compartida por Registrar y Rehacer): 9 SP nuevos en total.
5. Registrar, Anular y Comprobante comprueban el permiso (51136) antes de buscar el retiro. Comprobante toma un candado `CIERRE_CAJA_RETIRO|IMPRESION|<id>` para que solo exista un original aunque se imprima a la vez.
6. `MOTIVO_ANULACION` usa la misma expresión de blancos Unicode que el CHECK del faltante de la 031.
7. El tope se comprueba también dentro de la transacción de Rehacer, que inserta primero el cierre nuevo y después el retiro (para enlazarlo con `CIERRE_REHECHO_ID` o `ANULACION_CIERRE_ID`).

## Resultados

- Compilación: `MSBuild.exe SLS_MVC.sln /p:Configuration=Debug` sin errores (CapaEntidad, CapaDatos, CapaNegocio, CapaPresentacionAdmin y DbMigrator compilados). Los paquetes NuGet se copiaron al worktree desde el repositorio principal (carpeta ignorada por git) porque no hay `nuget` instalado.
- Pruebas unitarias C# (`WhatsAppUnitTests.exe`, compilado con el mismo `csc` y lista de archivos del CI): 2099 aprobadas, 0 fallidas (2078 anteriores + 21 nuevas `Retiro 033 RU1-RU12 y RS1-RS9`). No fijan el número de versión.
- Pruebas Node (`Tests/Etiquetas`, `Tests/Notas`, `Tests/CierreCaja`): 143 aprobadas, 0 fallidas.
- Casos SQL `033_retiro_parcial_efectivo_casos.sql` en LocalDB desechable con 031+032+033: 65 comprobaciones, todas en OK (tope inclusivo, autorización, triggers, guardar con retiros, rehacer registrando y anulando, comprobante con original/copia/anulado, correlativo, Torre).

## Pendiente para otros roles

Vistas `.cshtml`, JS y estilos (frontend-dev), novedades en `Js/Notas_Version.js`, aviso `NOVEDADES` de `Js/Tutor.js`, README y versión, y la nueva columna de retiros en el reporte de conciliación y en el ticket del cierre.

## Correcciones de la revisión

Sobre `Review - Retiro parcial de efectivo`. Sin commit ni push. El CSRF no se toca (riesgo transversal R7 aceptado).

1. **Aviso de retiros que superan el efectivo** (ADR §4.3, §6.2, §7.6, R-R1): `Cierre_CajaVista.Generacion` añade `totales.retirosSuperanEfectivo = EFECTIVO_ESPERADO < 0`. Regla pura nueva `Cierre_Caja_Reglas.retirosSuperanEfectivo(efectivo, retirosMonto)`. La pantalla muestra «Atención: los retiros superan el efectivo del sistema» (`#ccRetirosAviso`, bajo «Retiros del día», oculto por defecto y al limpiar; se calcula con los retiros actuales, incluido el cambio pendiente de un rehecho). El ticket (`armarModelo` -> `retirosSuperanEfectivo`, `renderRetiros`) imprime la misma línea; el borrador envía `cierre.efectivo`, y sin ese dato (cierres antiguos) no avisa. Novedad añadida a `Notas_Version.js` y README (v2.13.0). Pruebas: C# (RU10 comprueba false sin exceso y true con efectivo esperado negativo) y JS RJ30, RJ31, RJ32.
2. **Nombres nulos**: en la 033, `sp_Cierre_Caja_Retiro_Insertar_Interno` (entrega y recibe interno) y `sp_Cierre_Caja_Retiro_Usuarios` usan `COALESCE(NULLIF(LTRIM(RTRIM(U.NOMBRE)), ''), NULLIF(LTRIM(RTRIM(U.USUARIO)), ''), N'Usuario ' + CAST(U.CODIGO_ID AS NVARCHAR(12)))` (superconjunto de lo pedido: también cubre USUARIO nulo o vacío). Volcados actualizados (Insertar_Interno, Usuarios). Casos SQL RC18a y RC18b con un usuario de NOMBRE NULL y otro en blanco.
3. **Comprobante**: se relee `ESTADO` dentro de la transacción, tras `sp_getapplock` y antes de calcular `@MARCA` (033 y volcado).
4. **Test 031**: `RETIROS_MONTO` movido tras `TOTAL_RECOLECTADO` en `#LR2`.
5. **README**: pruebas JS 564 -> 572 (única mención en la entrada v2.13.0); C# sigue en 2099 (las comprobaciones nuevas entran en RU10).

### Resultados
- MSBuild Debug de `SLS_MVC.sln`: sin errores (exit 0).
- C# (csc + lista del workflow): `RESULTADOS QA: 2099 APROBADOS, 0 FALLIDOS`.
- Node (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): tests 572, pass 572, fail 0.
- LocalDB desechable (restaurada de la base anterior a la 031 + baseline 030): up 031/032/033, down 033, up, up repetido (0 aplicadas), y down de las 3 + up: todos EXITO.
- Casos SQL: 031 `OK: casos 031 (106 comprobaciones)`; 032 `Casos 032: todos correctos`; 033 `OK: casos 033 (67 comprobaciones)`.
- Integración QA: `QA 033: 61 comprobaciones, 0 fallidas`; `QA 031: 106 comprobaciones, 0 fallidas`.
- Bases desechables eliminadas.
