---
tipo: decision
proyecto: Smart Logic Solutions
fecha: 2026-12-08
estado: ACEPTADA (coordinador, 08/12/2026)
tags: [Smart Logic Solutions, decision]
---

# Decision - Bot WhatsApp: elecciones de implementacion (primera tanda)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 - Bot WhatsApp coordinacion de entrega]] (rev. 8)

Opciones conservadoras que `backend-dev` tomo donde el ADR es ambiguo o se contradice. Quedan aceptadas; si el dueño prefiere otra, solo cambia una constante o una funcion pura.

| # | Tema (ADR) | Eleccion | Motivo |
|---|---|---|---|
| 1 | Regex de ids de botones (§10.2) | Se usa `\z` y no `$` | En .NET `$` acepta un salto de linea final |
| 2 | `TelefonoE164` (§12) | Un numero de 11 digitos que empieza por 1 es valido solo si el codigo de area no empieza por 0 ni 1 | Esos codigos no existen en NANP; rechazar evita envios imposibles |
| 3 | Codigos de `ValidadorConfigBot` (§13.7) | Se anaden `FORMATO_HORA` (hora mal escrita, fuera de multiplos de 5 o pasada de 23:55) y `MENU_RANGO` (intervalo de menu fuera de 5-240) | El ADR no nombra codigo para esos errores |
| 4 | Plazo tras la 1.ª devolucion (§5.4, §6.3) | `max(vigente, Redondear(devolucion + 24 h))` sin descontar feriados | La spec solo dice "+ 24 h" |
| 5 | Formato de `deadline_date` (§11.1) | "miercoles 16/12": dia y mes sin cero inicial, nombre del dia en espanol | El ADR no fija el cero inicial |
| 6 | Error 131051 (§8.4) | Se clasifica como `DEFINITIVO` | Esta en los hechos de Meta (mensajes entrantes `unsupported`) pero no en la tabla de errores de envio |
| 7 | Autor del cambio (§4) | `ConexionAutor` lee el autor de `HttpContext.Items` (lo guarda `FiltroAutorCambio`) o de un bloque `Usar()`; si un CD abre la conexion en un `Task.Run` sin contexto, no hay autor y el trigger lo deduce de la fila | `HttpContext.Current` no viaja a hilos sin contexto |
| 8 | Autor en la API publica (§4) | Tipo `API`, id 0 y nombre = ruta de la peticion | La empresa solo se conoce despues de leer el cuerpo |
| 9 | Autor de una persona con "Actuar como" (§4) | Siempre el usuario real de la sesion | La auditoria debe senalar quien hizo el cambio |
| 10 | Despertar del worker (§8.1) | `ConexionAutor.Despertar` es un gancho vacio hasta que exista `BotDespachador` (B11); aun no se invoca desde los CD | El worker no existe todavia |
| 11 | Idioma de plantillas antiguas (§11.4) | `coordinacion_entrega` y `encuesta_nps` reciben `idioma` como parametro opcional con valor `es` | Se elimina el `es` fijo del DTO sin romper a quien las usa |
| 12 | Autor deducido de la fila en el trigger 017 (§4) | Solo `RECIBIDA` con `RECIBIDA_POR` (tipo INTERNO, fuente F); lo demas es SISTEMA (fuente N) | No hay otra columna fiable del actor |
| 13 | `down` de la 017 (§14.1) | Compuerta 51290 si el historial tiene filas; en development se vacia a proposito antes | El historial es la unica traza de estados |
| 14 | Conexion de los CD (§4) | Solo los CD con SP que cambian el estado abren con `ConexionAutor`; las consultas no | Evita un viaje extra por lectura |
| 15 | `PlanificadorOrden` (§7) | T3 tiene prioridad el dia del vencimiento; el libre equivalente (B6) sale una vez al dia; los plazos y topes se recalculan con los datos que recibe la funcion | El ADR no define el empate T2/T3 ni la repeticion del libre |

## Tanda 3 (018/019)

Elecciones de `backend-dev` en las migraciones 018 (modelo) y 019 (procedimientos). Quedan aceptadas por el coordinador salvo que el dueño indique otra.

| # | Tema | Eleccion | Motivo |
|---|---|---|---|
| 16 | Plantilla `nps_post_delivery` | Se siembra sin parametros | La encuesta no lleva variables; el cuerpo es fijo |
| 17 | Encuesta en `RECIBIDA` | La encola el worker con `Encuesta_Encolar`, no el trigger; la rama 4 del trigger no depende de `ENCOLAR_ACTIVO` | El trigger solo señala; la decision y los topes viven en el worker |
| 18 | `Coordinacion_Consulta` | Recibe `@EstadoTexto` (texto del estado de la orden) | La UI filtra por chip y no por id numerico |
| 19 | Parametros auxiliares de prueba en SP de consulta | `@SoloFilas`, `@SoloContadores`, `@SinContadores`, `@SinFacturas`, `@SoloCabecera`, `@IncluirFeriados`; la capa de datos usa los valores por defecto | Permiten medir y probar cada parte; no estan en el ADR |
| 20 | Transaccion ya abierta | Los SP usan `SAVE TRAN` si hay una transaccion abierta | Se pueden llamar dentro de una transaccion del llamador sin romperla |
| 21 | Bandeja `ENTRANTE` | `LEASE_HASTA_UTC` hace de espera de reintento | Evita una columna nueva |
| 22 | `Reanudar` | Levanta las 3 pausas | Plantilla, calidad y bot quedan consistentes tras reanudar |
| 23 | Compatibilidad de la 019 | Exige nivel >= 130 (compuerta 51200) | Usa funciones de SQL Server 2016 o posterior |

Elecciones de `backend-dev` al aplicar el anexo O4 sec. 9 (018, 019, B6 y reglas de B9; 08/12/2026):

| # | Tema | Eleccion | Motivo |
|---|---|---|---|
| 24 | Rama D del trigger | Va antes de la rama 1, sale con `RETURN` y detecta el DELETE con `NOT EXISTS (SELECT 1 FROM inserted)`; escribe `OPERACION = 'D'`, `ESTADO_A` nulo y `FUENTE_AUTOR` `C` o `N` segun haya contexto de autor | `UPDATE()` no sirve en un DELETE; la 017 admite `'D'` sin cambios |
| 25 | Empresa en devoluciones | Una devolucion cuenta si `D.EMPRESA_ID` es nulo, o la de la orden es nula, o coinciden | `sp_Mensajero_Devolver` toma la empresa de `DELIVERY_ASIGNACION`, que puede ser nula en facturas manuales |
| 26 | Fuente de las devoluciones del contexto | Salen de la orden (`NFACTURA` y `EMPRESA_ID` de `SLS_WA_ORDEN`), no de `FACTURA_DELIVERY` | Siguen disponibles si la factura se borro (rama D) |
| 27 | `FACTURA_API_ESTADO` | `OUTER APPLY TOP 1` por `NFACTURA` y empresa (de la factura o, si se borro, de la orden), la mas reciente | Evita duplicar filas del contexto si hubiera dos filas de la API |
| 28 | Alerta `RECIBIDA_CON_DEVOLUCION` | Tambien acotada por empresa y base de la orden | Era el otro SP que unia devoluciones solo por `NFACTURA` |
| 29 | Conjunto 12 del contexto | Una fila (la orden anterior con menor `CODIGO_ID` mas cercano, misma `NFACTURA` y empresa, igualando nulos); DTO `BotOrdenAnterior` | `CODIGO_ID` es identity: el mayor menor que el actual es la anterior |
| 30 | Casos 018/019 | Se agregan C11, C12 (018) y C16 (019). El conjunto multiple del contexto no se puede capturar en T-SQL: C16 ejecuta el SP sin error y la lectura de los conjuntos 1, 3 y 12 se comprobo a mano en una LocalDB descartable | `INSERT ... EXEC` solo admite un conjunto de resultados |
| 31 | Checksums de `DbMigrator` | No hay checksums guardados en el repo (se calculan del archivo y quedan en `Migraciones_Historial`); como 018 y 019 no estaban aplicadas, solo cambian sus hashes al aplicarlas | Se valido 017 -> 018 -> 019 up, down x2 y up en LocalDB |
| 32 | Reglas de cierre de B9 | Clase pura `ReglasCierreOrden` (factura API 5 o borrada -> `CANCELADA` con `DEVUELTA_AL_COMERCIO` o `ELIMINADA`; motivo de la devolucion antes del conteo; herencia; encuesta en RECIBIDA) separada de `ProcesadorOrden` | Se prueba sin base ni red y `ProcesadorOrden` la consume |
| 33 | Motivo desconocido | `SIN_COORDINACION` con motivo `DEVOLUCION_SIN_CONTACTO` y submotivo `MOTIVO_DESCONOCIDO`; la herencia lo trata igual | El anexo solo fija el submotivo; se reutiliza un motivo del sec. 6.4 |
| 34 | Herencia (D-O4-7) | Hereda `RECHAZO_CLIENTE`, `SEGUNDA_DEVOLUCION`, motivo desconocido, `DEVUELTA_AL_COMERCIO` y `ELIMINADA` con 1 devolucion aceptada; submotivo `HEREDADO_DE_<id>`; un `PLAZO_48H` o una entrega previa no se heredan; con 1 devolucion aceptada y sin cierre se hereda solo el contador | Cumple el anexo sec. 9.3 fila "El comercio vuelve a enviar la factura" |
| 35 | Encuesta en RECIBIDA | La fecha de asignacion sale del historial del lote o de `ESTADO_UTC` si la orden esta `EN_RUTA`; sin fecha se omite con `RECIBIDA_TARDIA`; apagada o sin transicion no deja E05; solo `POR REVISAR` y `RECHAZADA` bloquean | El historial del contexto solo trae lo posterior a `ULT_HIST_ID` |

Elecciones de `backend-dev` en `ProcesadorOrden`, `ProcesadorEncuesta` y los adaptadores (B9; 08/12/2026):

| # | Tema | Eleccion | Motivo |
|---|---|---|---|
| 36 | Libre equivalente ya enviado hoy (`PlanificadorOrden`) | `UltimoLibreEquivalente` sale de `SLS_WA_CONVERSACION.ULTIMO_SALIENTE_UTC` si es de hoy; el worker anota el saliente tras cada libre | No hay columna propia; el efecto es conservador (a lo sumo menos mensajes) y evita repetir B6 en cada tick |
| 37 | `AVISOS_LIBRES_RUTAS` | Mascara de bits: el bit `ruta - 1` marca que esa ruta ya recibio B7 ese dia; `AVISOS_LIBRES_HOY` cuenta los del dia | El ADR no define el formato del TINYINT |
| 38 | Lecturas del contexto | 1.a sin telefono (cierres, devolucion, encuesta y reacciones no lo necesitan); 2.a con el telefono de la factura (bajas, celular-dia, otras ordenes); 3.a inmediatamente antes del HTTP (reverificacion: `FACTURA_API_ESTADO`, borrada, baja TODO, factura cerrada) | `Orden_Contexto` recibe el telefono como parametro y la API puede devolverse entre la lectura y el envio |
| 39 | Comprobacion final del margen (§5.3) | Se hace antes de reservar el paso, no despues | La 019 no permite liberar un paso ya reservado: un paso `FALLIDA` (salvo 131026) no se puede volver a reservar |
| 40 | Error temporal (§8.4) | Un reintento en la misma pasada tras `EsperaReintentoTemporal` (5 s por defecto, configurable), repitiendo el margen; despues el paso queda `FALLIDA` | El reintento a los 5 min no es ejecutable con la reserva de la 019 (solo reusa `FALLIDA`/131026); requiere una migracion nueva |
| 41 | Pasos cerrados por error no reintentable | `FALLIDA` con liberacion del celular-dia (131026, `PLANTILLA_INVALIDA`, definitivo) o `INCIERTA` (timeout); la orden queda sin proxima revision y el SP de alertas la ve | Evita bucles; reanudar una plantilla pausada no reabre el paso (pendiente de la migracion 020) |
| 42 | Envio aceptado sin registro en la orden | Si hay mas pasos `ENVIADA`/`ENTREGADA` que `PLANTILLAS_USADAS`, la pasada no reenvia: cuenta la plantilla, inicia el plazo y deja E04 con clave `ord:{id}:E04:{paso}:rec` | Un conflicto de VERSION despues del HTTP no debe reenviar |
| 43 | Idempotencia de eventos | Clave `ord:{id}:{tipo}:v{version}:{n}`; E38 y E05 de entorno por dia o por motivo; los del envio por paso | Una misma pasada repetida (mismo contexto) produce las mismas claves |
| 44 | Agrupacion por celular (HU-19) | `AgrupadorCelular` no se cablea todavia: cada orden envia por su cuenta y la PK celular-dia hace que la 2.a quede en E38 AGRUPADA y pase al siguiente dia habil | Requiere evaluar a la vez las ordenes del mismo celular; queda para la siguiente iteracion |
| 45 | Recoordinacion tras la 1.a devolucion | Ventana abierta: B11 libre a cualquier hora; si no, T2 y despues T3 dentro del horario, del tope de 3 y de la calidad (amarilla sin T2, roja ninguna); no exige 12 h entre plantillas; sin plantilla posible y tope agotado: `SIN_COORDINACION`/`DEVOLUCION_SIN_CONTACTO`; el plazo vencido en `DEVUELTA_A_SLS` cierra por `PLAZO_48H` | El ADR §6.3.4 no habla de las 12 h; el planificador no conoce `DEVUELTA_A_SLS` |
| 46 | Reacciones al estado de la factura (§6.2) | Clase pura `ReaccionesFactura`: ASIGNADA -> EN_RUTA (desde cualquier no final); "Quitar" -> LISTA_PARA_RUTA con pin o EN_CONVERSACION; DESPACHADA -> PENDIENTE con pin -> LISTA_PARA_RUTA (+ B4b con ventana abierta); E. CLIENTE -> ENTREGADA; RECIBIDA -> ENTREGADA/`SIN_ENTREGA_CONFIRMADA` (alerta E36 si hay devolucion POR REVISAR); ANULADA y liquidada -> CANCELADA con etiquetas `ANULADA` y `LIQUIDADA` | El ADR lo pide al worker y no estaba implementado; las etiquetas nuevas no estan en el ADR |
| 47 | Encuesta (cola) | Hasta 10 intentos de la cola (cada espera por horario o pausa cuenta uno; al agotarse, E05 `ESPERA_AGOTADA`); baja por telefono (sin BSUID); feriados solo los de `Config_Obtener`; sin celular-dia; `customer_name` solo si la plantilla lo siembra | `Encuesta_Resultado` suma un intento en `REINTENTO`/`PENDIENTE` |
| 48 | Adaptadores | `RepositorioBot` implementa las tres interfaces de repositorio sobre `CD_WhatsAppBot`; 3 consultas sin SP (origen del mensaje, ultimo pin del celular, nota de la factura con el patron de la 015) viven en la CD con SQL parametrizado; `WhatsAppClientService` gana `EnviarBotonesAsync` y `WhatsAppOutboundResponse` lleva `CodigoMeta`, `SinRespuesta` y `TimeoutDespuesDeEnviar` (timeout = incierto; otro fallo sin respuesta = red = temporal) | El ADR no incluia el envio de botones libres ni el codigo de Meta en la respuesta; el envio solo por BSUID (sin telefono) aun no esta soportado |


> **08/12/2026:** las decisiones 39, 40 y 41 quedan **sustituidas** por [[ADR 005 - Anexo B9 ajustes 019 y agrupacion]] (reintento temporal con FALLIDA_REINTENTABLE, reanudación tras error de plantilla y margen con Liberar_Reserva).

Elecciones de `backend-dev` en los ajustes del anexo B9 y en B11 (08/12/2026):

| # | Tema | Eleccion | Motivo |
|---|---|---|---|
| 49 | Casos 019 con `FALLIDA_REINTENTABLE` | C7 pasa a reutilizar un paso `FALLIDA_REINTENTABLE`; `#rs` gana la columna `INTENTOS`; C20 apaga `XACT_ABORT` mientras prueba el error 51204 (con `ON` la transaccion queda condenada); C25 comprueba el predicado del conjunto 8 con un SELECT espejo y ejecuta el SP (no se puede capturar un conjunto multiple) | `INSERT ... EXEC` solo admite un conjunto |
| 50 | C26 (alerta `ENVIO_FALLIDO`) | Antes de insertar el T1 `FALLIDA` pasa a `ENVIADA` los T1 `FALLIDA`/`INCIERTA` de los casos previos, dentro de la transaccion que se revierte | Que el conteo "1 orden" no dependa de lo que dejaron C7 y C18 |
| 51 | Encuesta y reintento de la misma pasada | `OpcionesProcesadorOrden.ReintentosTemporales = 0` (ordenes); la encuesta usa `ReintentosEncuesta = 1` | La encuesta no reserva pasos: su reintento en la pasada sigue siendo valido y sus pruebas no cambian |
| 52 | `BotReserva.Intentos` | `byte?` (NULL en las salidas tempranas); si falta o es 0 el procesador usa 1 | Coincide con `TINYINT` del SP y evita conversiones de Dapper |
| 53 | Proxima revision tras un cierre por error | T1 sin plazo: `NULL` (la alerta lo muestra); T2/T3 o T1 con plazo: la del planificador o `+REINTENTO_MIN` si no hay | Cumple anexo 3.2 sin dejar la orden sin revision en la recoordinacion |
| 54 | Error 131026 en el envio | Paso `FALLIDA_REINTENTABLE` + `SIN_WHATSAPP`, sin proxima revision (como antes); al completar datos el paso se reserva de nuevo | Anexo C4 |
| 55 | `statuses.failed` (C8) | Clase pura `ReglasEstadoMensaje` (estado del paso, `PlantillasDelta = -1` con 131026, pausa de plantilla) para que la use B12; no se cablea porque el webhook esta pendiente | El webhook (B12) aun no aplica estados con el procesador del bot |
| 56 | `BotOrdenOtra.CreadaUtc` del anexo | El DTO real se llama `BotOtraOrden`; se le agregan `CreadaUtc` y `FacturaEmpresa` | Nombre del anexo distinto del codigo |
| 57 | Agrupacion HU-19 | `CoordinadorGrupoCelular.FormarAsync(LiderGrupo, paso)` evalua hasta 19 candidatos del conjunto 8 con `EvaluarCandidato` pura; el grupo se forma despues del margen y antes de la reserva; si el paso del lider es posterior, envia el del grupo y el lider recibe E38 `AGRUPADA`; el reintento por `PASO_NO_DISPONIBLE` reduce el grupo al lider sin marcar a los demas; la clave de agrupacion esta en `ClaveAgrupacion(telefono, bsuid)` (hoy solo el telefono) | Anexo 3.5 y mensaje del coordinador sobre el BSUID |
| 58 | Espera de agrupacion | En `EnviarPlantillaAsync`: T1 de una orden `NUEVA` con `CREADA_UTC` de menos de 60 s no envia, anula la ruta del plan y revisa en `CREADA_UTC + 60 s` | Anexo C5a; `AgrupacionEsperaSeg` en las opciones |
| 59 | `BotDespachador` | Referencia a `System.Web` en CapaNegocio; `Iniciar()` hace `RegisterObject` y encola un solo bucle (tick de 30 s con `Despertar()` por semaforo) y arranca `KeepAliveService`; `Stop` lo detiene con su ping de relevo; el tick (`TickAsync`) es lo que se prueba. Applock en `CD_BotWorker` con conexion dedicada; la guarda compara `DB_NAME()` con `WhatsApp_Bot_BaseDatosEsperada` y sin esa clave no corre | El anexo no fija el detalle; `QueueBackgroundWorkItem` por tick ataria cada tick al apagado de IIS |
| 60 | Bandeja y encuestas con el bot apagado | Con `WhatsApp_Bot_Activo = false` no se procesan entrantes ni encuestas; las ordenes se reclaman igual (transiciones sin envio) | ADR 8.1: solo el interruptor impide responder |
| 61 | Avisos `ESTADO_RUTA` y publicacion | `AvisosEstadoRuta` es un delegado vacio y `INotificadorListas` solo una interfaz; `ProcesadorOrden.Avisar` ya publica los avisos de las ordenes del grupo con cambio de estado | El hub SignalR (B17) queda fuera de esta tanda |

Elecciones de `backend-dev` en la relacion celular - BSUID (anexo B9 sec. BSUID, D-B9-1; 08/12/2026):

| # | Tema | Eleccion | Motivo |
|---|---|---|---|
| 62 | Webhook (E10) | El webhook B12 sigue sin cablearse (decision 55). Se entrega la lectura pura `ContactosMeta` (remitente y BSUID de un mensaje desde `contacts[]`, contactos de los `statuses`, mensaje `user_changed_user_id`), las llamadas `Contacto_Registrar` y `Contacto_Cambiar_Id` en `LlamadasBot`/`CD_WhatsAppBot` y `RegistrarContactoAsync`/`CambiarIdContactoAsync` en `RepositorioBot`; B12 solo debe invocarlas | Evita tocar el webhook en produccion antes de que existan 018/019 |
| 63 | `Contacto_Registrar` | Validacion con `COLLATE Latin1_General_100_BIN2` (`[A-Z]` no admite minusculas aunque la base sea insensible) y `LEN >= 4`; un `UPDATE` pone `VIGENTE = 1`; solo se bajan a `VIGENTE = 0` las otras filas del telefono que estaban vigentes; `@VistoUtc` solo lo usan los casos (el C# no lo envia) | El anexo dice `LIKE '[A-Z][A-Z].%'` y con una coleccion CI `xx.1` pasaria |
| 64 | `Contacto_Cambiar_Id` | Valida los dos BSUID con el mismo patron y que sean distintos; si el BSUID anterior nunca se vio, solo inserta el nuevo sin telefono; los otros BSUID del mismo telefono pasan a `VIGENTE = 0` | Coherente con una sola fila vigente por telefono |
| 65 | `Factura_Resolver` | La columna `TELEFONO_E164` se devuelve siempre (el recibido o el de la relacion), tambien cuando la orden se resolvio por `context.id` o por BSUID | `ProcesadorEntrada` la necesita para anotar, dar de baja y responder |
| 66 | Columnas de 150 | `SLS_WA_EVENTO` no tiene columna BSUID (el anexo lista 4 columnas y son las 4 que se ampliaron) | Verificado en la 018 |
| 67 | Formato del BSUID | `^[A-Z]{2}\.[A-Za-z0-9]{1,128}\z`; en las pruebas "129 caracteres" se interpreta como 129 alfanumericos despues de `CC.` | El anexo no precisa si cuenta el prefijo |
| 68 | `DestinoWhatsApp` | `Elegir` devuelve null sin telefono ni BSUID validos; si hay telefono descarta el BSUID. `Enmascarado()` da `***` y los 4 ultimos digitos del telefono, o `DO.***` | B.4: ni telefono ni BSUID completos en logs |
| 69 | Logs del envio | `EnviarHttpAsync` recibe el destino enmascarado; los envios antiguos tambien enmascaran el celular; el payload de los logs de `SLS_WhatsApp_Logs` pasa por `Bsuid.EnmascararRecipientEnJson`; `PayloadJson` de `SLS_WhatsApp_Mensajes` conserva el JSON completo (se purga a los 90 dias) | El anexo lo dice asi |
| 70 | Registro saliente por BSUID | `Mensaje_GuardarAsync` gana `bsuid`: el SP de la 006 no lo trae, asi que tras el `INSERT` se hace un `UPDATE ... SET Bsuid` parametrizado; con BSUID el log de error no vuelca el payload. `WhatsAppClientService.RegistroOutboundDe` es la parte pura que se prueba | No se edita la 006 |
| 71 | Pruebas del adaptador | `EnviadorLibreWhatsApp` recibe `IEnvioLibreWhatsApp` (la implementa `WhatsAppClientService`) para probarlo sin red | Los metodos del servicio no son virtuales |
| 72 | Sin destino | `ResultadoEnvioLibre.SinDestino`; `ProcesadorEntrada` deja E06 con `error = "SIN_DESTINO"` | Anexo B.3 |
| 73 | `ProcesadorEntrada` | Orden: mensaje de sistema `user_changed_user_id` (solo `CambiarIdContactoAsync`, resultado vacio) -> telefono del mensaje o de `BotEntrante.Remitente` -> BSUID valido (uno invalido se descarta con WARN sin datos) -> `RegistrarContactoAsync` -> resolver -> telefono de la relacion o de la resolucion. El entrante se registra con `Remitente = telefono` | E8 |
| 74 | Texto libre | `EnviarTextoDirectoAsync(string)` delega en `Elegir` y usa `ConstructorMensajesBot.Texto` (telefono invalido o texto vacio o de mas de 4096 caracteres: 400 local sin llamar a Meta) | Antes no validaba nada |
| 75 | Idempotencia de `user_changed_user_id` | La de la bandeja por `wamid` es del SP (caso C13); la prueba la modela con una bandeja falsa que no reclama dos veces un PROCESADO; `Contacto_Cambiar_Id` es repetible (caso C30) | No hay base en las pruebas de C# |
| 76 | `ClaveAgrupacion` | Sin cambio: solo el telefono (el anexo prohibe el BSUID en la agrupacion) | B.3 |
| 77 | Casos 019 C27-C34 | C30 y C33 apagan `XACT_ABORT` mientras prueban 51204; C31 registra un BSUID nuevo (`DO.444`) sin conversacion para que el resuelto sea por telefono; C32 agrega una baja guardada solo por telefono para el sentido inverso | El BSUID de C30 ya tiene conversacion |

## Tanda 4 (B12 webhook, B13 panel, B14 configuracion y CI)

| # | Tema | Eleccion | Motivo |
|---|---|---|---|
| 78 | Camino del webhook | `DespachoWebhook.ProcesarAsync`: firma HMAC primero (401). Con `WhatsApp_Bot_Activo = true` va al bot (`ProcesadorWebhook`); apagado (valor por defecto) va al camino anterior (`CN_WhatsApp.ProcesarPayloadWebhookAsync`) sin cambios, 200 siempre | El camino anterior escribe en tablas que el bot reemplaza (`Entrega_Confirmar` cambiaba estados); con el bot apagado nada debe cambiar en produccion |
| 79 | Respuestas del webhook del bot | JSON ilegible = 400; algo no guardado = 500 (Meta reintenta; todo es idempotente); lo demas 200. El motivo se registra con `RegistrarLogSeguroAsync` | ADR 13.9: "500 solo si algo no se persistio" |
| 80 | Filtro de entorno | `EntornoMeta`: `entry.id` = `WhatsApp_WabaId` y, en `messages`, `metadata.phone_number_id` = `WhatsApp_PhoneNumberId`. Sin ambos configurados (o con valor de ejemplo) no se acepta nada: 200 sin guardar | Cierra por defecto; el ADR dice "si no, INFO y 200 sin guardar" |
| 81 | Mensajes en la bandeja | Se guarda el JSON del mensaje tal como llego (campos desconocidos incluidos), `Remitente` = `from` o `wa_id` del contacto, `Bsuid` valido o NULL, hora de Meta en UTC. Sin `wamid` o con mas de 150 caracteres: se ignora con WARN (sin idempotencia no se puede guardar) | El worker deserializa `MetaMessage`; Q2 pide ver payloads reales |
| 82 | `user_changed_user_id` | No se aplica inline: entra a la bandeja como un mensaje mas y `ProcesadorEntrada` llama a `Contacto_Cambiar_Id` en el worker (decision 73). El webhook solo registra contactos de los `statuses` | Evita dos caminos para lo mismo; el anexo B9 B.2 lo pone en el worker |
| 83 | `statuses.failed` | Solo si `Mensaje_Estado_Aplicar` devuelve `Aplicado` (primera vez): 131026 llama a `Orden_Aplicar(PlantillasDelta = -1)` por cada orden del paso (reintenta hasta 3 veces si la version cambio); un error de plantilla invalida llama a `Plantilla_Error_Pausar`. Un fallo entre el estado y el delta lo corrige `ReconciliarAsync` (invariante `PLANTILLAS_USADAS`) | Reentregas de Meta no deben restar dos veces |
| 84 | Otros campos de Meta | `phone_number_quality_update` solo aplica calidad si trae `quality_rating`/`current_quality_rating`/`new_quality_rating` (GREEN/YELLOW/RED); `template_category_update` (`message_template_name`, `new_category`); `user_preferences[]` (`wa_id`/`user_id`, `category = marketing_messages`, `value = stop/resume`). Cualquier otra forma se ignora con INFO | [Probable] hasta Q2: la documentacion de Meta de `phone_number_quality_update` habla de `event`/`current_limit` (nivel), no de calidad |
| 85 | Antiforgery | `[ValidarAntiForgeryAjax]` (el filtro del proyecto) en cada POST, no `[ValidateAntiForgeryToken]` | El ADR 13 lo fija; el estandar solo lee el campo de formulario y las pantallas envian JSON con cabecera |
| 86 | Acciones del panel | `Traza`, `Coordinacion_Consulta`, `Orden_Estados`, `Atencion_Facturas`, `Atencion_Resolver`, `Orden_Marcar_Gestionada`, `Factura_Completar_Datos`, `Plantillas`, `Plantilla_Pausar`, `Plantilla_Reanudar`. "Reanudar y pausar" = plantillas (administrador); `Conversacion_Pausar` es B16 (Could) y queda pendiente. Configuracion, feriados, alertas, activar y listas por ruta quedan para F6, F7, F5 y B17 | Alcance del encargo |
| 87 | Permisos | `PermisosPanelBot.Puede` (pura): traza y consulta = CONSULTAR; `Orden_Estados` = CONSULTAR o ASIGNAR; resolver atencion y gestionada = ASIGNAR; completar datos = MODIFICAR; plantillas = administrador; todo exige personal interno | ADR 15 |
| 88 | Errores y fechas del panel | Errores de negocio en HTTP 200 `{ success:false, codigo, message, errores }`; sin permiso 403. Fechas en ISO UTC con `Z` (no `-04:00`: las columnas mezclan UTC y hora de RD y el front las convierte) | El ADR pide `-04:00`; se difiere a F1/F3 |
| 89 | Arranque del worker | `Global.asax` arranca `BotDespachador` (`IRegisteredObject`) despues de las migraciones, siempre; sin `WhatsApp_Bot_BaseDatosEsperada` el tick no hace nada (`BASE_NO_CONFIGURADA`). Conecta `ConexionAutor.Despertar` a `BotDespachador.DespertarActual`. Un fallo al arrancar se registra y no tumba la aplicacion | El keep-alive debe correr aunque el bot este apagado |
| 90 | Claves del Web.config | Solo las que el codigo lee: `WhatsApp_Bot_Activo=false`, `TelefonosPermitidos` y `BaseDatosEsperada` vacias, `KEEPALIVE_URL/ALLOWED_HOSTS/INTERVAL_MS` vacias. Las de ajuste (`WorkerIntervaloSeg`, `LoteTamano`, `LeaseSeg`, `HttpTimeoutSeg`) y las de SignalR no se agregan: el despachador usa constantes (decision 59) y SignalR es B17. No hay transformaciones: `Web.Release.config` no cambia el apagado por defecto | No declarar claves que nada lee |
| 91 | CI | Compila `BotWebhookPanelTests.cs`; el paso JS suma `Tests/WhatsAppBot/*.test.js` si existen; paso "Verify keep-alive milestone" (Windows PowerShell + `System.Data.SqlClient`, secreto `DB_MIGRACION_CONN`) espera hasta 6 min un `KEEPALIVE_ULTIMO_OK` posterior al inicio del paso. Solo corre con la variable de repositorio `KEEPALIVE_CHECK = true`; en produccion falla el flujo y dispara el rollback, en staging solo marca el paso | Sin la variable, un sitio sin keep-alive configurado fallaria siempre |
| 92 | Tests con Newtonsoft | `JToken.ToString(Formatting)` no existe en la version que carga el ejecutable de pruebas (MissingMethodException); se usa `JsonConvert.SerializeObject` | Hallazgo en las pruebas |


## B16 y B17 (09/12/2026)

| # | Tema | Decision | Motivo |
|---|---|---|---|
| 93 | Versiones de OWIN | `Microsoft.AspNet.SignalR` 2.4.3 depende de `Microsoft.Owin`, `Host.SystemWeb` y `Security` **2.1.0** y `Owin` 1.0 (no 3.x); se fijan esas versiones en `packages.config`. Referencias con HintPath a `net45` (Owin a `net40`). Sin binding redirects nuevos de Owin: todo es 2.1.0. El unico necesario es Newtonsoft 6.0 a 13.0, que el Web.config ya tiene | El ADR hablaba de redirects de `Microsoft.Owin*`; no hacen falta |
| 94 | Cliente JS | `jquery.signalR-2.4.3.js` y `.min.js` copiados del paquete a `CapaPresentacionAdmin/Scripts` e incluidos como Content (los usara F8) | ADR 3 y 14 |
| 95 | Token del hub | `OpcionesListas` lee `SignalR_ListasTokenKey` (solo `_secrets`), `SignalR_ListasTokenMin` (15, rango 1-60) y `SignalR_ConnectionTimeoutSeg` (90, rango 30-100); un valor fuera de rango vuelve al defecto. Sin clave, `Listas_Ruta_Token` responde `SIN_TIEMPO_REAL` y el hub rechaza todo; la pantalla sigue con "Actualizar". `AutorizarListasAttribute` acepta solo tokens de tipo `Interno`, lee el token de la consulta `t`, y un error al leer la clave deniega | ADR 13.12 |
| 96 | Avisos | `AvisoListas` con `[JsonProperty]` en minuscula inicial (SignalR 2 no cambia las mayusculas); campos vacios no viajan. `pasoRuta` sale cuando `AvisoOrden.Ruta` difiere de `RutaAnterior` (se agregaron ambos campos a `AvisoOrden` y `ProcesadorOrden` los llena en E37); si no, `ordenLista` (Listas) y/o `cambioMarca`. `secuencia` = `{arranqueUtc yyyyMMddHHmmss}-{n}`; `Listas_Ruta` devuelve la ultima emitida, leida **antes** que los datos | El cliente descarta avisos con secuencia igual o anterior |
| 97 | `estadoRuta` | `AvisadorEstadoRuta` (paso 5 del tick) recuerda el estado de cada ruta; la primera observacion de cada dia solo se anota (los clientes recargan al conectar), publica al pasar a CERRADA o SALIO, una vez, y no en feriado. Usa `RepositorioBot.ConfigAsync` | Decision 61 |
| 98 | Cableado | `ArranqueBot.CrearDespachador(leer, notificador)` y `CrearWebhook(leer, repo, notificador)` asignan `Avisar` a `ProcesadorEntrada`, `ProcesadorOrden` y `ProcesadorWebhook`, y `AvisosEstadoRuta`; `NotificadorListasSignalR.Compartido` es unico por proceso. `INotificadorListas` suma `PublicarEstadoRuta(int)` y `PublicarConfig()`. `Orden_Marcar_Gestionada` y `Conversacion_Pausar` publican tras guardar. `PublicarConfig()` queda listo pero **nadie lo llama aun**: `Configuracion_Guardar` y `Feriado_*` son F6/F7 | Alcance del encargo |
| 99 | `Listas_Ruta` | `ListasRutaRespuesta` segun ADR 13.4 (`fecha`, `feriado`, `generadoEl`, `secuencia`, `rutas[]` con `ruta`, `salida`, `corte` HH:mm, `estado`, `total`, `sinAsignar`, `ordenes[]`). Fechas con `-04:00` (aqui si, como en el aviso; la decision 88 queda para el resto del panel). Cualquier fallo de lectura = `ERROR_CARGA` sin detalle. Cache `no-store` en `Listas_Ruta` y en el token | UX 19.3 |
| 100 | Pruebas con SignalR | El ejecutable de pruebas lleva `Tests/WhatsAppUnitTests.exe.config` (redirect de Newtonsoft a 13) que el CI copia a `Tests/bin`; sin el, `GlobalHost` falla con `FileLoadException` | Hallazgo |
| 101 | CI | Compila `BotListasRutaTests.cs` y `BotConversacionPausarTests.cs` con referencias a SignalR.Core, Owin y Microsoft.Owin; paso "Verify SignalR assemblies in package" que exige en `admin.zip` las 6 DLL, `CapaPresentacionAdmin.dll` y `jquery.signalR-2.4.3.min.js`. Verificado en local con el mismo comando de empaquetado: las DLL entran y no entran `.pdb` | Pedido del encargo |
| 102 | B16 | `Conversacion_Pausar` = abrir una atencion `MANUAL` (ya prevista en la 019) y dejar la orden en `PAUSA_AYUDA` (reusa la maquina de estados: el worker deja de escribir y `Atencion_Resolver` la reanuda con E15). Migracion nueva `020` (la 019 no se edita) con `sp_SLS_WA_Conversacion_Pausar`: errores 51210 `YA_PAUSADA` (ya en `PAUSA_AYUDA` o atencion abierta), 51211 `BAJA` (baja `TODO` por celular, BSUID o contacto), 51212 `SIN_ORDEN` (no existe o `ENTREGADA`/`CANCELADA`/`SIN_COORDINACION`); nota obligatoria 1-500; eventos E32 (cambio de estado) y E14 con `{ origen: MANUAL, nota }`. El ADR solo daba la firma; "pausa" tambien es el verbo de plantillas (administrador) | Se evita una columna nueva y un segundo mecanismo de pausa |
| 103 | `acciones.pausar` de la traza | El backend actual no devuelve `acciones` en la traza (ni en el SP ni en el DTO); si F2/F3 muestran el boton "Pausar", deben decidirlo en el cliente con el permiso ASIGNAR y la orden activa, o se agrega `acciones` en otra tanda | Fuera del encargo |

## F1-F5 (09/12/2026, frontend)

| # | Tema | Decision | Motivo |
|---|---|---|---|
| 104 | Forma de las respuestas | El front lee PascalCase (el controlador no usa camelCase: `Cabecera`, `Eventos`, `Filas`, `Contadores`, `AtencionGlobal`) y acepta camelCase por si se cambia. Los modulos puros (`WA_Chips`, `WA_Traza`, `WA_Alertas`) son UMD sin DOM y `WA_Panel` es el unico con jQuery | El ADR 13.2/13.3 describe objetos con `chip`, `orden`, `acciones` que el backend no devuelve; se arma el chip en el cliente con `EstadoOrden`, `MotivoSinCoord`, `Submotivo`, `ConPin` |
| 105 | Fechas | Columnas `*_UTC` y eventos con `Z` pasan a hora de RD (-04:00 fijo); columnas DATE (`FECHA_RUTA_*`, `NO_DISPONIBLE_FECHA`, `FECHA_D`) toman solo el dia sin convertir; fechas sin zona de los datos de eventos (`salida`, `retomaEl`) ya son hora de RD | Decision 88: las columnas mezclan UTC y hora de RD |
| 106 | Hora de salida de R{n} | No viene en `Coordinacion_Consulta` ni en `Traza`; se toma una vez de `Listas_Ruta` (`rutas[].salida`) y, si falla o es feriado, el chip muestra solo `R{n}` | No inventar endpoint; hueco: agregar la salida al chip o exponer `Configuracion` |
| 107 | Chip 'Ubicacion · espera almacen' | `EN_CONVERSACION` + `ConPin` + `ESTADO_TEXTO` de la factura = `DESPACHADA` (ADR 7.3: en DESPACHADA espera almacen) | La fila de coordinacion no trae el estado del paquete |
| 108 | Chip 'Programada' | `Programada · 08:00`; con el E40 de la traza, `Programada · {dd/mm} 08:00` | La fila de coordinacion no trae la fecha programada |
| 109 | Sin coordinacion | `RECHAZO_CLIENTE` se muestra como 'El cliente no quiere el producto: devolver al comercio' (regla del dueño) en chip, franja y E34/E36; 'ubicacion recibida' = `ConPin` en SIN_COORDINACION; una gestionada pasa a chip gris 'Sin coordinacion · gestionada' y la traza muestra quien y la nota | La sub-marca `UBICACION_TRAS_CIERRE_UTC` no se expone; la UX no define el chip de una gestionada |
| 110 | Una sola marca | Si hay Promesa incumplida y Baja, se pinta la Promesa y la baja queda en su `title` | UX 19.1: 1 marca como mucho |
| 111 | Historial de estados | Las filas de `Historial` de la traza se muestran como E01 (o E02 si no hay estado anterior) mezcladas por hora con los eventos del bot | Ningun codigo escribe E01/E02 en `SLS_WA_EVENTO` |
| 112 | Acciones de la traza | Permisos del cliente: `puedeAsignar_Delivery` (resolver, gestionada) y `puedeModificar_Delivery` (completar datos, variable nueva en `Home_Administrador`); sin permiso se muestra 'Un despachador debe completar esta accion.'; el servidor vuelve a validar. 'Completar datos' abre un mini formulario con los 3 campos y habilita solo los que faltan (con SIN_WHATSAPP, solo Celular) | Decision 103: la traza no devuelve `acciones` |
| 113 | Modal de la traza y SweetAlert | El modal se abre con `focus:false` y enfoca su titulo | La trampa de foco de Bootstrap impide el teclado en SweetAlert, que vive fuera del modal |
| 114 | Alertas del bot | `WA_Alertas` consume `Alertas_Bot` (ADR 13.1) solo si `esAdministrador_Bot`; si el endpoint no existe o falla, no se pinta nada. Textos propios salvo la recategorizacion (UX 4.4); sin 'Revisar plantillas' hasta F6 | `Alertas_Bot` no esta en `WhatsAppBotController` (CD `AlertasAsync` y `BotAlerta` si existen) |
| 115 | Filtros de la Consulta | Se filtra en el cliente con `ext.search` y la misma regla de los contadores del SP; la peticion usa el texto del estado de la factura (`ESTADO_ID` = PENDIENTE, ASIGNADA, E. CLIENTE, RECIBIDA) y las fechas aaaa-mm-dd. Nota: `Coordinacion_Consulta` filtra por `FECHA_D` y la tabla por la fecha de la factura | Contrato real del controlador (`FECHAI`, `FECHAF`, `ESTADO_ID` texto) |
| 116 | Prueba de carga de scripts | `WA_Panel.js` espera a `DOMContentLoaded` si jQuery aun no existe (patron de `Empresa_Anticipo.js`) | `carga-jquery-diferida.test.js` |

## Huecos del panel para el frontend (09/12/2026, backend)

| N | Tema | Decision | Motivo |
|---|---|---|---|
| 117 | `Alertas_Bot` | GET solo administrador (`AccionPanelBot.AlertasBot`), sin cache; `{ success, data:[{ Tipo, Detalle, Desde }] }` en PascalCase con `Desde` en UTC (Z); pasa tal cual lo que devuelve `sp_SLS_WA_Alertas` (incluye `ENVIO_FALLIDO`); 403 sin permiso | Contrato del ADR 13.1 y lo que ya consume `WA_Alertas.js` (acepta PascalCase y camelCase) |
| 118 | Forma de las respuestas | Se mantiene PascalCase y no se calculan chip, orden ni acciones en el servidor; solo se anaden propiedades | Decision 103 y siguientes: el frontend los arma; no se rompe lo que ya consume |
| 119 | Hora de salida de la ruta | `SalidaRutaAsignada` ("HH:mm") en cada fila de `Coordinacion_Consulta` y en la cabecera de `Traza`, calculada en negocio con `RutasSalida` de la configuracion (no en SQL); null sin ruta asignada, ruta fuera de 1 a 4, fecha de la ruta en feriado (feriados proximos de `Config_Obtener`) o configuracion ilegible. La configuracion solo se lee si hay alguna ruta asignada y un fallo de lectura no tumba la consulta | Evita parsear el texto de salidas en SQL y mantiene una sola fuente (`InterpreteEntrada.ConfigDe`) |
| 120 | Fechas de la orden en la fila | `ProximaRevisionUtc` (en PROGRAMADA es la apertura del envio, para "Programada · dd/mm 08:00") y `SinCoordUtc` (cierre, para el title de "Sin coordinacion") en fila y cabecera; ambas en UTC y nulas si no aplican | El frontend (decision 115 y chips) las necesitaba para sus textos |
| 121 | Ubicacion tras el cierre | `UbicacionTrasCierreUtc` (fecha/hora) y `UbicacionTrasCierre` (bool) en fila y cabecera; vienen de `UBICACION_TRAS_CIERRE_UTC` | Pedido del frontend para mostrar que el cliente envio el pin despues del cierre |
| 122 | Filtro de `Coordinacion_Consulta` | `FECHA_D` es la fecha de la factura (fecha de `FECHA` como DATE, trigger de la migracion 001), la misma que usa la tabla; la diferencia real era `ESTADO = 1` y el `JOIN` con `EMPRESAS` que la tabla aplica. Se alinean ambos en `sp_SLS_WA_Coordinacion_Consulta` (019 editada en sitio: no esta aplicada en ninguna base); las facturas ocultas dejan de contarse | Los contadores y filas deben coincidir con lo que el usuario ve en la tabla; coste cero (misma tabla y indice por fecha) |
| 123 | Maximo de eventos de la traza | Parametro opcional `maxEventos` en `Traza` (0 o ausente = 500; 1 a 1000; fuera de rango = VALIDACION con campo `maxEventos`); el SP y la capa de datos ya lo soportaban | Trivial y util para la carga bajo demanda |
