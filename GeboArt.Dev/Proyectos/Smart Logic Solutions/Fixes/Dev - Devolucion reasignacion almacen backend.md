---
tags: [SLS, dev]
---
# Dev - Devolucion reasignacion almacen backend (issue #202, ADR 018)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. ADR rector: ADR 018 - Devolucion reasignacion almacen.

## Resultado
Backend completo. Pruebas C# 2647 en verde (15 nuevas), JS 1020 en verde, 56 casos SQL en verde sobre una base desechable. Sin commit ni push.

## Migracion 048 (orden acordado: 045 #212, 048 #214, 047 #208, 048 #202)
- Archivos: `mssql_database/Migrations/046_devolucion_almacen.up.sql` y `.down.sql`; casos `mssql_database/tests/046_devolucion_almacen_casos.sql` y previo de solo lectura `046_devoluciones_huerfanas_previa.sql`.
- Esquema: estados de devolucion (PENDIENTE ALMACEN, EN ALMACEN, DEVUELTA COMERCIO, CANCELADA, REASIGNADA), indice unico filtrado `UX_DELIVERY_DEVOLUCION_ABIERTA`, CHECK de estado, tabla `DELIVERY_DEVOLUCION_EVENTO`, columnas de almacen y comercio, estados de orden EN ALMACEN y DEVUELTA AL COMERCIO.
- Candado por orden `sp_Orden_Bloquear_Interno` (`sp_getapplock`, 5 s) en los 7 escritores; la masiva bloquea en orden ascendente y asigna con UPDATE OUTPUT.
- `fn_Factura_Bloqueos_Asignacion` con reglas 10, 20, 40 y 45; la 30 no se usa y la 50 queda reservada para #145 (comentario en la funcion).
- Aceptar deja PENDIENTE ALMACEN y la orden sigue ASIGNADA al mensajero que la pidio (invariante). Recibir la pasa a EN ALMACEN sin mensajero; Asignar desde almacen escribe REASIGNADA_ALMACEN; Devolver al comercio cierra la orden y pone FACTURA_API en 5.
- Correccion de huerfanas a REASIGNADA con evento CORRECCION (predicado unico, igual en el previo y en el up).
- Verificado en LocalDB: up, up repetido, down, siembra de huerfanas y up de nuevo (2 cerradas con evento).

## Codigo
- CapaEntidad: `Devolucion_Almacen.cs`, `WhatsAppBot_EstadoFactura.cs` (EstadoFacturaBot, EstadosDevolucion), `RespuestaAccion.Codigo`, campos nuevos en `Mensajero.cs`, `BotTraza.Devoluciones`.
- CapaDatos: `CD_Devolucion_Almacen.cs`, `CD_Mensajero` y `CD_Factura_Asignacion` leen `@CODIGO`, la masiva lee omitidas con QueryMultiple, `CD_WhatsAppBot` normaliza el estado y trae `Devoluciones` en la traza.
- CapaNegocio: `CN_Devolucion_Almacen.cs`, `ReglasDevolucion.cs`, `CN_Mensajero.Contar_Por_Entregar`, aviso afinado de recepcion en `CN_Caja_Recepcion`, reglas del bot (EvaluarDevolucion, ReaccionesFactura, FacturaCerrada, SinAsignar).
- Presentacion: `Almacen_DevolucionesController` (solo administradores, 403, antiforgery y AJAX en POST), `Filters/FotosEvidencia.cs` compartido con `MensajeroController`, `Cierre_Caja/Devoluciones_Excluidas`, Q7 en las tres acciones del portal, codigos en las respuestas, omitidas por grupo en la asignacion masiva, fotos del historial convertidas a rutas del sitio.

## Desviaciones del ADR
- Objetos auxiliares nuevos: `fn_Devolucion_Estado_Texto` y `sp_Devolucion_Evento_Interno`.
- La masiva tiene dos OUTPUT opcionales (`@ASIGNADAS`, `@TOTAL`) y la lista de omitidas como conjunto de resultados; una orden inexistente sale como NO_PENDIENTE con estado "NO ENCONTRADA". No devuelve `@CODIGO`.
- `sp_Factura_Delivery_Devolucion_Revisar` conserva el parametro `@CODIGO_ID`.
- `sp_Mensajero_Facturas` agrega 4 columnas al final; `sp_Mensajero_Devoluciones` y `sp_Factura_Delivery_Devoluciones` traen columnas extra.
- Los CATCH de los SP devuelven mensaje generico con CODIGO ERROR.
- `Recibir` y `Devolver_Comercio` agregan `data` consultando la devolucion (no sale del SP).
- Fecha de las acciones en formato ISO con Z.

## Pendientes y observaciones
- Cerrado en la misma 048: `sp_SLS_Factura_Delivery_Asignacion_Entregar` (el personal marca E. CLIENTE) toma el candado y rechaza con DEV_POR_REVISAR o ENTREGA_DEV_ALMACEN; devuelve `@CODIGO` y el controlador `codigo`. El cuerpo del volcado usaba columnas y tablas inexistentes (CODIGO, pedidos web), asi que se reescribio con las columnas actuales; su down intenta restaurar el volcado y, si no compila, deja la version 048.
- Cerrado: `sp_Dashboard_Administrativo` (Sin asignar viejas) cuenta tambien EN ALMACEN. Las tarjetas de la Consulta salen de las filas (ESTADO_ID 6 y 7 ya llegan).
- Pendiente: R3 del ADR (sp_Mensajero_Ruta / Torre) fuera de alcance.
- Pruebas de dos sesiones (CONFLICTO tras 5 s y Aceptar contra Recepcion) las hace QA (Q-5).
- Para compilar en el worktree se enlazo `packages` (junction) a la carpeta del repo principal; esta ignorado por git.

## Ajustes tras QA
- B1: el down deja sp_SLS_Factura_Delivery_Asignacion_Entregar con el cuerpo equivalente sin candado ni bloqueo de devolucion; probado down + llamada al SP (resultado 1) en LocalDB.
- B3: nota 2.21.0 con item Corregido. B4: la prueba del Tutor ya no fija la clave.
- Cruce: solo la 045 (#212) existe en remoto; redefine sp_SLS_WA_Sin_Coordinar_Listar y sp_SLS_WA_Config_SinRespuesta_Guardar, sin coincidir con las 13 de la 048.

## Correcciones de la revision (ronda 1)
- Bloqueante: el SP de entrega del personal (up y down) exige ASIGNADA tras el candado (DEV_ESTADO_CAMBIO) y en los UPDATE; casos SQL H13a/b (RECIBIDA y E. TERMINAL no vuelven a E. CLIENTE).
- Mayores: EntregarFactura con EsInterno, antiforgery, AJAX, nombre Guid y ruta de evidencia validada; XSS de la columna comercio con render.text(); ramas integradas con development (v2.20.6) conservando ambas notas.
- Menores: ES_API con TIPO_FACTURA = 2; devolucionId int? con VALIDACION; Devolucion_Revisar con antiforgery y AJAX (token desde Home_Administrativo.js); recibir en almacen rechaza transferencia P/C ligada (DEV_ORDEN_NO_COINCIDE, casos H13c/d); maxRequestLength 40960 solo en la ruta Recibir; restos de la numeracion anterior limpiados.
- Resultado: C# 2693, JS 1030, SQL 60 casos, DbMigrator validate OK.
