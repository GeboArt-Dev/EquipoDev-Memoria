---
tags: [smart-logic-solutions, dev]
---
# Dev - Rediseno mensajes de coordinacion v3 (backend B1-B13)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] | ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 014 - Rediseno mensajes de coordinacion v3|ADR 014]] | Rama `feat/162-mensajes-coordinacion-v3` (worktree feat-162), sin commit ni push.

## Resultado
- MSBuild Debug de SLS_MVC.sln: 0 errores, 0 advertencias.
- Suite C# (harness csc como el workflow): 2318 aprobadas, 0 fallidas (2150 previas + 168 nuevas).
- Node (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): 628 aprobadas, 0 fallidas.
- `DbMigrator validate`: 37 migraciones validas. Migracion 037 probada en LocalDB: up repetible, down/up, casos `037_mensajes_coordinacion_v3_casos.sql` OK.

## Migracion 037 (up/down)
`SLS_WA_TEXTO` (PK CLAVE+GENERACION, sembrada: CONFIRMACION, PAGO_PREGUNTA, PAGO_EFECTIVO, COMPROBANTE_ACUSE y formas de pago derivadas del texto vigente con 4 reemplazos, origen MIGRACION o REVISAR), `SLS_WA_PLANTILLA.GENERACION_TEXTOS`, plantillas `delivery_coordination_first_v3` y `_v3b` en PENDING, `SLS_WA_AVISO_RUTA`, `SLS_WA_PAGO_CONFIRMACION`, funcion `fn_SLS_WA_PagoEstado`, SP: Texto_Listar, AvisoRuta_Registrar/Reclamar/Contexto/Resultado, Pagos_Por_Confirmar, Pago_Confirmar, Pago_Estado, Orden_Reiniciar; eventos E51 a E55; errores 51220 a 51223. Compuertas 51200 (up) y 51291 (down).

## Diseno
- Generacion de textos = generacion de la T1 en uso (`GeneracionTextos.Activa`); T1 v3 aprobada activa la 3, pausa o rechazo vuelve a la 2. Textos v3 en `TextosBotV3` (no se tocan los de `TextosBot`); texto faltante en gen 3 usa la constante v3, nunca el de la gen 2.
- `MaquinaBot` gen 3: sin ordenes activas silencio; texto libre responde B23 (estado) con intervalo MENU_INTERVALO_MIN y evento E54; menu apagado = silencio con E13 MENU_APAGADO; boton RUTAS abre B17; el pin ya no inicia pregunta de pago; B2/B8/B13/B6/B7 sin baja.
- Aviso en ruta B20 (`ProcesadorAvisoRuta`, paso AVISO_RUTA): se registra al pasar a EN_RUTA con nueva asignacion; variante A (con pregunta de pago) o C; compuertas, reintento unico, INCIERTO sin reenvio.
- Reinicio de coordinacion tras devolucion aceptada (gen 3) con `Orden_Reiniciar`.
- Capacidades opcionales por interfaces separadas (IRepositorioTextos, IRepositorioAvisoRuta, IRepositorioReinicio, IRepositorioPagoEstado, IRepositorioPagosPanel).

## Contratos para el frontend (F1-F7)
- GET `WhatsAppBot/Pagos_Por_Confirmar` -> `{success, data:[{CodigoId, NFactura, Cliente, Empresa, MensajeroNombre, DeliveryId, Total, Pago, PorCobrar, ComprobanteCantidad, ComprobanteUltimoUtc, Comprobantes:[{ComprobanteId, GuardadoUtc, Mime}]}]}`. Permiso: interno con FACTURA_DELIVERY_ASIGNAR o administrador.
- POST `WhatsAppBot/Pago_Confirmar(codigoId, nota<=300)` con antiforgery -> `{success, codigoId, nFactura, estado:"CONFIRMADO"}`; errores `{success:false, codigo}`: VALIDACION, NO_EXISTE_PAGO, NO_POR_CONFIRMAR, YA_CONFIRMADO, NO_DEVUELTA.
- `WhatsAppBot/Configuracion` agrega `textosV3` y `generacionEnUso`; `Plantillas` agrega `generacionEnUso`.
- GET `Mensajero/Tiempo_Real_Token` -> `{resultado, token, expiraEl}` o `{resultado:false, codigo:"SIN_TIEMPO_REAL"}`. Hub `mensajeroHub` (query `t=<token>`), solo servidor a cliente, metodo de cliente `pagoEstado({nFactura, estado, secuencia})` con estado PENDIENTE, POR_CONFIRMAR o CONFIRMADO; descartar avisos con `secuencia` menor a la ultima.
- `Mensajero_Factura` agrega CODIGO_ID, PAGO_ESTADO, PAGO_FORMA, PAGO_CONFIRMADO_UTC (SP `sp_Mensajero_Facturas`).
- Historial de traza: eventos nuevos E51 a E55; solo E54 tiene vista en `WA_Traza.js` (agregada para mantener verde `wa-contrato`); faltan E51, E52, E53 y E55 (frontend).

## Desviaciones y pendientes
- El volcado UTF-16 `sp_Mensajero_Facturas` de `mssql_database/Store Procedure/` no se regenero (lo genera otra herramienta); la migracion 037 es la fuente.
- README y `Notas_Version.js`/`Tutor.js` quedan para el lider o frontend (cambio visible al lanzar).
- Hallazgos corregidos con las pruebas: orden de inicializacion estatica de `TextosBotV3` (NRE al primer uso) y aviso al mensajero en `Pago_Confirmar` ahora de mejor esfuerzo (captura excepciones).
- Pruebas nuevas: BotMensajesV3Tests, BotAvisoRutaTests, BotPagoConfirmacionTests, BotMensajeroTiempoRealTests (registradas en Main y en el workflow).

## Correccion tras QA (rechazo de #162)
- QA-01 (Alto): en `MaquinaBot.DecidirGrupo` la fila 5b/6b (todo en PAUSA_AYUDA) llamaba a `EstadoV3` sin pasar por la compuerta de `MenuONada`. Ahora exige `MenuActivo` y que ninguna orden en pausa tenga `UltimoMenu` dentro de `MenuIntervaloMin`. El otro camino a B23 (`MenuONada`) ya respetaba ambas reglas; no hay mas llamadas a `EstadoV3`.
- QA-03: README con 2338 pruebas C# y la entrada 2.16.0 con la parte del bot y el servidor; volcado UTF-16 de `sp_Mensajero_Facturas` regenerado desde la 037; la prueba `Viaje 003` compara el volcado con la definicion vigente (037) en lugar de la 026.
- Resultado: MSBuild 0 errores; C# 2338 aprobadas, 0 fallidas (incluye las 2 de BotQaV3Tests sin tocar); node 688 aprobadas.

## Integración con development (v2.15.5) y renumeración a 038
- Se integró origin/development (fixes #163 y #169) en feat-162; conflictos resueltos en WhatsAppBot.css (se conservan ambos bloques), Notas_Version.js (2.16.0 por encima de 2.15.5 y 2.15.4), Tutor.js (NOVEDADES Interno y Delivery `2026-12-v2160`) y README.md.
- Migración renumerada a `038_mensajes_coordinacion_v3` (up, down y casos) con todas las referencias (CapaDatos, DTOs, TextosBotV3, pruebas y README). La `037_atencion_nota_opcional` de development redefine solo `sp_SLS_WA_Atencion_Resolver`, que la 038 no toca: no hubo definiciones que reconciliar.
- Verificación: LocalDB nueva `sls038_qa` (restaurada de la copia de la 022, migraciones 023 a 038 en orden): up repetible, down y up de nuevo, casos 038 y casos 037_atencion OK; `DbMigrator validate`: 38 migraciones válidas. MSBuild 0 errores; C# 2356 aprobadas; node 697 aprobadas.
- Ajustes por el merge en pruebas JS: `wa-pagos.test.js` busca el orden de los scripts por etiqueta `<script ...?v=` (un comentario de development nombra WA_Panel.js antes) y un comentario de `WA_Traza.js` ya no dice «traza» (`wa-sin-traza`).
