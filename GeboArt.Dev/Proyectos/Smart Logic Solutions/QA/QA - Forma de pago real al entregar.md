---
tags: [smart-logic-solutions, qa]
tipo: qa
feature: forma-de-pago-real-al-entregar
version: 2.29.0
fecha: 2026-12-15
veredicto: APROBADO
---

**Renumeración de eventos (15/12/2026).** El #269 ya usa E59 y E60 en el Historial del bot. Los eventos de esta feature pasan a ser E61 (método registrado al entregar), E62 (corrección), E63 (incidencia abierta) y E64 (incidencia resuelta). Donde este documento dice E59, E60, E61 o E62 para esta feature, léase E61, E62, E63 o E64.


# QA - Forma de pago real al entregar

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Spec: [[Spec - Forma de pago real al entregar]] · ADR: [[ADR 019 - Forma de pago real al entregar]] · Notas backend: [[ADR 019 - Notas de implementacion backend]] · UX: [[UX - Forma de pago real al entregar]]

Rama `feat/forma-pago-entrega` (sin commit), migración 058 sobre development 2.28.0.

## REVALIDACION (15/12/2026, tras correcciones y development 2.28.1 con la 059): **APROBADO**

- B1 corregido: Pago_Confirmar / Pago_No_Recibida responden JSON INCIDENCIA_ABIERTA; el caso HU9-d2 pasa.
- B2 levantado: el dueno aprobo ADR D-6 («como hoy») y la spec se corrigio en HU-6 y HU-9.
- B3 corregido: la 2.29.0 incluye el punto de las ordenes entregadas y el efectivo a llevar a caja.
- Integracion (todas las migraciones 001 a 059 desde cero): **76 OK, 0 FALLAS**.
- Migracion en orden real de produccion (059 y despues 058; `migracion_058.ps1` reescrito): **13 OK, 0 FALLAS**. La 058 no altera los 6 SP de la 059 (sp_SLS_WA_Mensaje_Estado_Aplicar, sp_SLS_WA_Mensaje_Registrar, sp_SLS_WA_Orden_Resultado_Envio, sp_SLS_WA_Plantilla_Ritmo_Consultar, sp_SLS_WhatsApp_Mensaje_Guardar, sp_SLS_WhatsApp_Mensaje_ActualizarEstado) ni el indice IX_SLS_WhatsApp_Mensajes_Plantillas24h (huella SHA-256 identica antes, despues del up y despues del down); el down restaura los 5 objetos anteriores y el up de nuevo y repetido funcionan; compuertas 51441 y 51440 correctas.
- Suite C#: **3159 aprobadas, 0 fallidas**. JS: **1251/1251**.
- Pendiente al aprobar: secciones del README (Nuevas Capacidades y Referencia Tecnica) a cargo del dev/orquestador; pruebas manuales en navegador de la seccion anterior siguen vigentes.
- Bases qa019_* borradas.

## Veredicto de la primera ronda: RECHAZADO (historico)

Motivos (2 bugs de severidad media y 1 baja; el resto de la feature cumple):
1. **B1 (media)**: Confirmar o marcar «No recibida» una transferencia de una orden con incidencia abierta lanza una excepción sin manejar (HTTP 500) en lugar de un JSON controlado.
2. **B2 (media, decisión del dueño)**: la spec exige que el intento sin permiso «quede registrado» (HU-6 y HU-9); el ADR 019 D-6 lo cambió a «como hoy, sin registro nuevo» y el código no registra nada. Criterio de la spec sin cumplir.
3. **B3 (baja)**: las novedades 2.29.0 no mencionan la lista «Entregadas por entregar en caja» para Delivery (HU-8).

Ningún bug pone en riesgo datos de dinero: el trigger 51420 y los SP rechazan en el servidor.

## Resultados de ejecución

| Prueba | Resultado |
|---|---|
| Suite C# completa (`pruebas.ps1`) | **3089 aprobadas, 0 fallidas** |
| `node --test` por carpeta (11 carpetas con JS: CierreCaja 338, Empresas 41, Etiquetas 31, Liquidacion 74, Mensajero 124, Notas 64, Ordenes 56, Recepcion 26, Recogida 3, Seguridad 32, WhatsAppBot 460) | **1249/1249 en verde** |
| Integración controladores + SP reales en LocalDB (`Tests/FormaPago/Integracion/FormaPago058Integracion.cs`) | **75 OK, 1 FALLA** (la falla es B1, intencional: documenta el bug) |
| Migración (`Tests/FormaPago/Integracion/migracion_058.ps1`) | **9 OK, 0 FALLAS** |

### Base de pruebas
Las 58 migraciones se aplicaron **desde cero** con `DbMigrator.exe` sobre una base LocalDB vacía: primero el esquema base del repositorio (`mssql_database/Tables`, `Views`, `Store Procedure`, que es lo que la 001 exige) y después `001` a `058` en orden (58 aplicadas, 0 errores). Las bases `qa019_*` se borraron al terminar. No se usó ninguna base real.

### Migración 058 (migracion_058.ps1)
- M0 partida con los 11 objetos nuevos; M1 `down` sin datos los quita; M2 el `down` restaura textualmente los 5 objetos anteriores (`Tests/Referencias/*.pre058.sql`); M3 el CK de origen vuelve a M y B.
- M4 `up` de nuevo recrea los 11 objetos; M5 `up` repetido no hace nada (idempotente).
- M6 `down` con un método registrado se detiene con la compuerta 51441 y no quita nada; M7 el `up` sobre una base sin la 057/044/048/051 se detiene con la compuerta 51440.

## Tabla de verificación

Pruebas con prefijo `F58-` = casos de `FormaPago058Integracion.cs` (id entre corchetes). `U` = pruebas unitarias existentes (`Tests/FormaPago/FormaPagoEntrega058Tests.cs`, `Tests/Mensajero/mensajero-forma-pago.test.js`, `Tests/WhatsAppBot/wa-pago-metodo.test.js`, `Tests/CierreCaja/recepcion-pago-orden-019.test.js`).

### Historias

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-1 Pregunta obligatoria: entrega sin método con saldo se rechaza y la orden no cambia | F58 [HU1-a], [HU1-b]; U mensajero-forma-pago | OK |
| HU-1 Pregunta con monto, botones gris/azul, ninguno marcado | `Mensajero_Pago.js` `htmlHojaEntregar` (radios sin `checked`, `btn-outline-secondary` / `btn-outline-primary`); U mensajero-forma-pago | OK (estático; ver pruebas manuales) |
| HU-1 Efectivo: estado de hoy, Método E 1,650, Recibir dinero exige 1,650 | F58 [HU1-c], [HU1-e] | OK |
| HU-1 Transferencia sin comprobante: T, Pendiente, aparece en Pagos por confirmar con origen «Informada por el mensajero al entregar» | F58 [HU1-j], [HU1-k] | OK |
| HU-1 Los estados y el pago adelantado no cambian | F58 [HU1-c], [REG-d] | OK |
| HU-1 Lo del bot no decide; el Historial conserva lo elegido | F58 [HU1-d] (FORMA_BOT = TRANSFERENCIA con Método E) | OK |
| HU-1 Sin cambio posterior del mensajero (app y servidor) | F58 [HU1-f], [HU1-g], [HU1-h] (METODO_YA_REGISTRADO; trigger 51421) | OK |
| HU-2 Mixto válido 500 + 1,500, diferencia 0.00, transferencia Pendiente | F58 [HU2-a] | OK |
| HU-2 Montos inválidos (0, negativo, ≥ saldo, >2 decimales, vacío) y mensaje «mayor que 0 y menor que RD$ 2,000.00» | F58 [HU2-c] x6, [HU2-d]; U | OK |
| HU-2 Recepción exige 1,500 tras confirmar | F58 [HU2-b] | OK |
| HU-2 Mixto con comprobante pendiente: sustituye al del bot, 1 fila, sin incidencia | F58 [HU2-e] | OK |
| HU-3 Comprobante pendiente + Transferencia: 1 sola transferencia, 1 vez en la cola | F58 [HU3-a] | OK |
| HU-3 Comprobante confirmado + Transferencia: sigue Confirmada, sin otra fila | F58 [HU3-b] | OK |
| HU-3 Comprobante confirmado + Efectivo: sin incidencia, efectivo = saldo − confirmada | F58 [HU3-c] | OK |
| HU-4 Sin saldo: no se pregunta ni se registra método | F58 [HU4-a] | OK |
| HU-4 Pago parcial: la pregunta aparece con saldo 600 | F58 [HU4-b] | OK |
| HU-4 Devolver antes de entregar no pregunta método | F58 [HU4-c] (el SP de devolver no menciona método; la 058 no lo redefine) | OK |
| HU-4 Orden entregada no se devuelve desde la app | F58 [HU4-d] | OK |
| HU-4 Orden de la API: mismas reglas | Mismo SP y mismas tablas para panel y API (no hay rama por origen); no se probó una orden creada por el endpoint de la API | OK (por diseño) |
| HU-5 Sin botón «El cliente pagó por transferencia» ni ruta | `grep` en Views/Js/Controllers: sin ruta `transferencia_informar` ni acción `Pago_Transferencia_Informar`; U mensajero-forma-pago | OK |
| HU-6 De «Sin registrar»/Efectivo a Transferencia: Pendiente, origen «Registrada por <usuario>», recepción deja de exigir, estados sin cambio | F58 [HU6-pre], [HU6-c], [HU6-d], [HU6-r] | OK |
| HU-6 Historial con antes/después, montos, quién, cuándo y motivo | F58 [HU6-e] (CAJA_PAGO_METODO origen C + evento E60) | OK |
| HU-6 De transferencia pendiente a Efectivo: la transferencia pasa a No recibida con motivo y sin borrarse | F58 [HU6-h] | OK |
| HU-6 A pago mixto: validaciones de HU-2 | F58 [HU6-i] x5, [HU6-j] | OK |
| HU-6 Comprobante del bot sin fila: a Efectivo (fila No recibida) y a Mixto (1 sola fila) | F58 [HU6-p], [HU6-q] | OK |
| HU-6 Transferencia confirmada: no disponible; solo administrador la pasa a No recibida | F58 [HU6-k], [HU6-l], [HU6-o] | OK |
| HU-6 Con incidencia abierta: no disponible | F58 [HU6-a] | OK |
| HU-6 Orden ya recibida en caja: no disponible | F58 [HU6-n] | OK |
| HU-6 Sin permiso (mensajero, cliente, sin sesión): acceso denegado y nada cambia | F58 [HU6-m] (403) | OK |
| HU-6 Sin permiso: **«queda registrado el intento»** | Sin test posible: el código no lo registra (ver B2) | **FALLA** |
| HU-6 Motivo de menos de 10 caracteres | F58 [HU6-b] | OK |
| HU-6 Datos obsoletos / método igual (defensas del servidor) | F58 [HU6-f], [HU6-g] | OK |
| HU-7 Consulta de entregas: columnas Método y Transferencia, filtros Método, Confirmación y «Con incidencia» | Código: `Home_A_F_D_Consulta.js` (2 columnas), `WA_Pago_Metodo.js` (filtros con `aria-pressed`); U wa-pago-metodo; sin navegador | NO VERIFICABLE en pantalla (ver manuales) |
| HU-7 Sin «Pago: Pendiente / Pagada» | `grep` en JS nuevos y modificados: 0 coincidencias | OK |
| HU-7 Historial cronológico (método, correcciones, incidencia, recepción) | F58 [HU7-d] (tipos METODO_PAGO y RECEPCION) | OK |
| HU-7 App del mensajero: lista «Entregadas por entregar en caja» con total de efectivo | F58 [HU7-a] (`entregadasCaja`: cantidad, efectivoAEntregar, órdenes con método y confirmación); [HU7-b] totales | OK |
| HU-7 Cambio de confirmación visible en la app en ≤ 10 s | Aviso por hub `PagoEstado` cableado en `AvisarMetodo`; sin SignalR en la prueba | NO VERIFICABLE |
| HU-7 Recibir dinero muestra método y confirmación; Cierre muestra origen | `Cierre_CajaVista.ConPagos`, `origen` en Verificar; U recepcion-pago-orden-019 | OK (datos); pantalla NO VERIFICABLE |
| HU-7 Liquidación: no entran pendientes, con incidencia ni sin efectivo recibido; sí las recibidas | F58 [LIQ-a], [LIQ-b] (`sp_Entrega_Domicilio_Liquidacion_Detallada`) | OK |
| HU-7 Colores: sin rojo ni verde en etiquetas/botones de la feature | CSS añadido: 101 líneas, 0 rojos/verdes por tono; los `btn-success` de Confirmar y el `alert-success` del aviso en `WA_Pagos.js` ya existían en HEAD | OK |
| HU-8 Novedades: lenguaje sencillo, «Dónde:», ≤ 120 caracteres, por tipo de usuario | Revisión manual de `Notas_Version.js` y `Tutor.js` (ver sección Novedades); U Tests/Notas 64/64 | OK con observación (B3) |
| HU-9 Se abre sola: Método E 1,200, comprobante intacto, 1 incidencia, estados sin cambio | F58 [HU9-a], [HU9-n] | OK |
| HU-9 Sin incidencia (confirmada, mixto) | F58 [HU3-b], [HU3-c], [HU2-e] | OK |
| HU-9 Aparece en Pagos por confirmar primero y suma al contador | F58 [HU9-b] | OK |
| HU-9 Consulta, Historial y Recibir dinero muestran la marca | Datos: `Pago_Metodos` (IncidenciaId), `ConPagos` (incidenciaAbierta); marca visual NO VERIFICABLE | OK (datos) |
| HU-9 Qué ve quien la revisa (orden, empresa, mensajero, bot, comprobante, montos, hora de entrega, Caso A/B) | Datos de `sp_SLS_WA_Pagos_Por_Confirmar` (ORIGEN_DETALLE, EFECTIVO_REPORTADO, MONTO_COMPROBANTE, ENTREGADA_EN); F58 [HU9-b] | OK (datos); diálogo NO VERIFICABLE |
| HU-9 Recibir dinero con la incidencia abierta: no entra | F58 [HU9-c] | OK |
| HU-9 Bloqueo por trigger con la incidencia abierta | F58 [HU9-d] (51420 en insert; Confirmar y No recibida no cambian nada) | OK |
| HU-9 Caso A: No recibida con motivo, incidencia resuelta, entra a Recibir dinero con 1,200 en efectivo | F58 [HU9-h], [HU9-i] | OK |
| HU-9 Caso B: Confirmada, doble cobro 1,200 a nombre del mensajero, entra con efectivo 0 | F58 [HU9-l], [HU9-m] | OK |
| HU-9 Liquidación: no entra abierta; entra resuelta y recibida | F58 [LIQ-a], [LIQ-b], [REG-b] | OK |
| HU-9 Quién la resuelve: sin permiso, 403 y nada cambia (controlador y SP 51136) | F58 [HU9-e], [HU9-f] | OK |
| HU-9 Quién la resuelve: **«queda registrado el intento»** | Sin test posible (ver B2) | **FALLA** |
| HU-9 Auditoría: no se borra, motivo ≥ 10, resolver dos veces falla | F58 [HU9-g], [HU9-j], [HU9-k] (51429) | OK |
| HU-9 Confirmar / No recibida desde la cola con la incidencia abierta responden con error controlado | F58 [HU9-d2] | **FALLA** (B1) |

### Reglas de negocio

| Regla | Evidencia | Resultado |
|---|---|---|
| RN-1 Estados sin cambios | F58 [HU1-c], [HU9-a]; `sp_Mensajero_Entregar` mantiene los 4 UPDATE de hoy | OK |
| RN-2 Pregunta obligatoria, servidor la exige | F58 [HU1-a]; migración 058 líneas 457-462 | OK |
| RN-3 Efectivo | F58 [HU1-c], [HU1-e] | OK |
| RN-4 Transferencia (conserva Confirmada) | F58 [HU1-j], [HU3-b] | OK |
| RN-5 Sin saldo no se registra | F58 [HU4-a] | OK |
| RN-6 Manda el mensajero | F58 [HU1-d] | OK |
| RN-7 Una sola transferencia por orden | F58 [HU3-a], [HU2-e], [HU6-q]; migración líneas 315-316 (51411) | OK |
| RN-8 Sin rojo ni verde | Revisión estática de CSS y JS de la feature | OK (confirmar en navegador) |
| RN-9 Se quita el botón opcional | `grep`; `CN/CD.Informar` y endpoint retirados | OK |
| RN-10 Devolver no pregunta método | F58 [HU4-c] | OK |
| RN-11 Panel y API igual | Mismo SP | OK (por diseño) |
| RN-12 Auditoría del método (anterior, nuevo, montos, quién, cuándo, motivo) | F58 [HU6-e]; `CAJA_PAGO_METODO` + trigger 51421 | OK |
| RN-13 Obligatoriedad, permisos, una transferencia e incidencia en el servidor | F58 [HU1-a], [HU9-d], [HU9-e], [HU9-f] | OK |
| RN-14 Pago mixto | F58 [HU2-a], [HU2-c] | OK |
| RN-15 «No recibida» como hoy; el método no se borra | F58 [HU9-i], [HU6-h] | OK |
| RN-16 Sin cambios en pago adelantado ni cierre | F58 [REG-c], [REG-d] | OK |
| RN-17 Quién corrige: personal interno | F58 [HU6-c] (interno sin permisos especiales), [HU6-m] (mensajero, cliente, sin sesión: 403) | OK |
| RN-18 Pago doble con transferencia ya confirmada | F58 [HU3-c] | OK |
| RN-19 / RN-28 Liquidación sin regla nueva | F58 [LIQ-a], [LIQ-b]; el SP de liquidación no está en el diff | OK |
| RN-20 El mensajero no cambia su respuesta | F58 [HU1-g] | OK |
| RN-21 Devolución y cancelación igual | F58 [HU4-d]; los SP de devolver/cancelar no están en el diff | OK |
| RN-22 Órdenes anteriores «Sin registrar», se corrigen | F58 [HU6-pre], [HU6-c] | OK |
| RN-23 Incidencia sola, método Efectivo, transferencia y comprobante intactos | F58 [HU9-a] | OK |
| RN-24 Obliga a revisión | F58 [HU9-c], [HU9-d] | OK |
| RN-25 Casos A y B | F58 [HU9-h], [HU9-l] | OK |
| RN-26 Auditoría de la incidencia (apertura, montos, caso, motivo, quién, cuándo; no se borra) | F58 [HU9-h], [HU9-k] | OK |
| RN-27 Corregir confirmada solo administrador; sin cambio de monto | F58 [HU6-k], [HU6-l] | OK |
| RN-29 Recibir dinero con incidencia abierta | F58 [HU9-c], [HU9-i], [HU9-m] | OK |
| RN-30 Quién resuelve = quien confirma | F58 [HU9-e], [HU9-f] | OK |
| RN-31 Mixto con comprobante pendiente | F58 [HU2-e] | OK |
| RN-32 Doble cobro solo se registra | F58 [HU9-l], [REG-b] | OK |
| RN-33 Contador de Pagos por confirmar, sin plazo ni avisos | F58 [HU9-b]; no hay avisos nuevos | OK |

Regresión: [REG-a] Recibir dinero registra F-300 (1,650 efectivo) como hoy y pasa a RECIBIDA; [REG-b] recibir F-340 (Caso A, efectivo) y F-341 (Caso B, con transferencia); [REG-c] el cierre guarda con efectivo 2,850 y transferencia 1,200.

## Bugs encontrados

### B1 - Confirmar / No recibida con incidencia abierta lanza excepción sin manejar (severidad **media**)
- **Dónde**: `CapaPresentacionAdmin/Controllers/WhatsAppBotController.cs:466` (`Pago_Confirmar`) y `:483` (`Pago_No_Recibida`); sin `try/catch`. La excepción nace en `CapaDatos/CD_WhatsAppBot.cs:47` (`LeerAsync`: `throw TraductorErroresSql.Traducir(ex)`) porque el trigger 51420 ahora se traduce a `ReglaNegocioException`.
- **Pasos**: (1) orden con comprobante del bot pendiente; (2) el mensajero la entrega marcando Efectivo (se abre la incidencia); (3) un interno con permiso llama `Pago_Confirmar` o `Pago_No_Recibida` con el `codigoId` de esa orden (por ejemplo, desde una cola abierta antes de la entrega: la fila aún no mostraba la incidencia y sí los botones).
- **Esperado**: JSON `{ success:false, codigo, message }` (como `Pago_Metodo_Corregir`, que usa `ErrorJson`).
- **Obtenido**: `ReglaNegocioException` sin manejar (HTTP 500 con la pantalla de error). No cambia ningún dato.
- **Reproducción**: [HU9-d2] en `FormaPago058Integracion.cs`.
- **Arreglo sugerido**: envolver ambas acciones en `try/catch (Exception ex) { return ErrorJson(ex); }` o hacer que `CD_WhatsAppBot.LeerAsync` devuelva falla para 51420.

### B2 - El intento sin permiso no queda registrado (severidad **media**; requiere decisión del dueño)
- **Spec**: HU-6 «Sin permiso» y HU-9 «Quién la resuelve (RN-30)»: «se rechaza con acceso denegado, nada cambia y **queda registrado el intento**».
- **ADR 019 D-6** (aprobado): «Los intentos sin permiso se tratan como hoy (403 en el controlador y 51136 en el SP, sin registro nuevo)». El ADR contradice a la spec.
- **Obtenido**: `WhatsAppBotController.cs:564` y `:605` devuelven `AccesoDenegado()` sin dejar constancia. Tras 7 intentos denegados en la prueba, `CIERRE_CAJA_AUDITORIA` no tiene ninguna fila de `ACCESO_DENEGADO` de esos endpoints (el controlador de Cierre sí las crea con `DejarConstanciaDeAcceso`).
- **Salida**: o el dueño ajusta la spec a «como hoy» (y esta falla se levanta), o el dev registra el intento en las dos acciones.

### B3 - Novedades 2.29.0 incompletas para Delivery (severidad **baja**)
- HU-8 pide explicar «la lista de entregadas por entregar en caja» para Delivery. Ni `Notas_Version.js` ni `Tutor.js` la mencionan (sí cubren la pregunta, el pago mixto, la salida del botón y el desglose cobrado).
- **Arreglo**: añadir un punto «Nuevo» para Delivery, por ejemplo «Ves las entregas que aún debes pasar por caja y cuánto efectivo debes llevar. Dónde: Mis entregas.» (≤ 120 caracteres).

### Observaciones (sin impacto funcional)
- O1: `CapaPresentacionAdmin/Views/Home/Home_Administrador.cshtml` aparece con 655 líneas cambiadas; el cambio real es 1 línea (`<script src=".../WA_Pago_Metodo.js">`). Es solo conversión de fin de línea: conviene restaurar CRLF para que el diff sea revisable.
- O2: la prueba `FormaPago058Integracion.cs` no forma parte del CI (necesita SQL Server), igual que las demás integraciones del repositorio. Mientras B1 siga abierto, el caso [HU9-d2] sale en FALLA a propósito.
- O3: `Corregir` a «Transferencia» una orden con comprobante del bot sin fila responde `METODO_IGUAL` porque el método derivado ya es Transferencia: es lo correcto (no hay nada que cambiar).

## Novedades 2.29.0 (Notas_Version.js y Tutor.js)

| Punto | Para | Largo | Resultado |
|---|---|---|---|
| «Al entregar, indica cómo pagó el cliente: efectivo, transferencia o ambos. Dónde: Por entregar.» | Delivery, Interno | 95 | OK |
| «Corrige el método de pago de una orden entregada, con su motivo. Dónde: Consulta de entregas.» | Interno | 93 | OK |
| «Aviso «Posible conflicto de pago» si hay efectivo y comprobante; elige cuál vale. Dónde: Pagos por confirmar.» | Interno | 109 | OK |
| «Ves cuánto cobraste en efectivo y por transferencia. Dónde: Historial y Mi dinero.» | Delivery, Interno | 82 | OK |
| «Ya no hay botón aparte de transferencia: eliges el método al entregar. Dónde: Por entregar.» | Delivery, Interno | 91 | OK |

- Todos llevan «Dónde:», están por tipo de usuario, tienen ≤ 120 caracteres y no contienen términos técnicos (sin incidencia técnica, SP, endpoint, ni identificadores).
- `Tutor.js`: `NOVEDADES` pasa a `2026-12-v2290` para Interno y Delivery (Cliente queda igual, correcto: no le afecta). Los textos del aviso tienen 96 a 181 caracteres, dentro de la convención del archivo (otros avisos vigentes llegan a 234); el límite de 120 aplica a `Notas_Version.js`.
- Falta la lista «Entregadas por entregar en caja» (B3).

## Para probar a mano en el navegador
1. App del mensajero: hoja «¿Cómo realizó el pago el cliente?» (Efectivo gris, Transferencia azul, ninguno marcado, «Una parte de cada uno»); orden sin saldo no la muestra; escaneo de QR usa la misma hoja; foco, lector de pantalla, 44 px, escritorio y celular.
2. Mixto: resumen «RD$ 500.00 transferencia + RD$ 1,500.00 efectivo» antes de confirmar y el mensaje de monto inválido.
3. Lista «Entregadas por entregar en caja»: total de efectivo, chips de método y confirmación; cambio de confirmación visto en ≤ 10 s por el hub.
4. Consulta de entregas (Home Administrativo): columnas Método y Transferencia, filtros (incluido «Sin registrar» y «Con incidencia de pago»), modal «Corregir método de pago» y sus mensajes (confirmada, incidencia, ya recibida).
5. Pagos por confirmar: incidencia primero, borde ámbar, un solo botón «Revisar», diálogo con comprobante, Caso A y Caso B, motivo de 10 caracteres; y (B1) probar con una cola abierta antes de la entrega.
6. Recibir dinero: método y confirmación por orden y el texto que remite a Pagos por confirmar; Cierre: origen en «Verificar con el banco».
7. Historial de la orden: orden cronológico (método, correcciones, incidencia, recepción).
8. Estados de interfaz (carga, vacío, error, éxito, deshabilitado) y contraste WCAG 2.1 AA de las etiquetas nuevas; confirmar que no hay rojo ni verde.

## Archivos de prueba nuevos
- `Tests/FormaPago/Integracion/FormaPago058Integracion.cs` y `ejecutar_058.ps1` (base `qa019_*` con las migraciones 001 a 058, sin uso previo).
- `Tests/FormaPago/Integracion/migracion_058.ps1` (base `qa019_*` recién migrada).

## Documentación del README
No se añadieron las secciones «Nuevas Capacidades y Cambios» ni «Referencia Técnica de Funciones y Hooks» porque el veredicto es RECHAZADO; se añaden al aprobar. El README ya trae la versión 2.29.0 y el conteo de 3089 pruebas.
