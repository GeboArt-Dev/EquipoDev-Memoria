---
tags: [smart-logic-solutions, qa]
tipo: qa
fecha: 2026-12-10
version: 2.10.0
veredicto: APROBADO
---

# QA - T1 con Sí o No y pregunta de forma de pago

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · [[Smart Logic Solutions]] · Spec: [[Specs/Spec - T1 con Si o No y pregunta de forma de pago]] · ADR: [[ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago]]

Rama `feat/t1-si-no-forma-pago` (sin commit), worktree `.claude/worktrees/t1-si-no`. Base v2.9.1, entrega v2.10.0, migración 025.

## Veredicto: **APROBADO**
0 bloqueantes, 0 mayores, 2 menores (no impiden el despliegue). Falta solo la verificación manual en producción (sección final).

## Ejecución (réplica de CI `backend-iis-deploy.yml`)
| Paso | Resultado |
| --- | --- |
| MSBuild Debug de `SLS_MVC.sln` | exit 0, sin errores |
| csc (Roslyn 4.1.0 de `packages`) con la lista del workflow, incluye `BotPlantillasSiNoTests.cs` y `BotPreguntaPagoTests.cs` | exit 0 (warnings CS0219/CS0649 sin relación) |
| `WhatsAppUnitTests.exe` | **1814 APROBADOS, 0 FALLIDOS** (antes 1650: +164); incluye `Test_QAC_*` (contrato fixture vs C#) sin reconciliar nada |
| `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot` | **377 pass, 0 fail** (antes 359: +18; `wa-primer-mensaje.test.js` nuevo) |
| `DbMigrator validate --dir mssql_database/Migrations` | 25 migraciones válidas (025 SHA-256 402e82c5...da836e3) |
| LocalDB `sls023_vh` (tiene 017 a 024): 025 down, up, up repetido, casos 022, 023, 024 y 025, down y up de nuevo, casos 024 y 025 | todos `OK: casos ...`; down con la 025 ausente responde la compuerta 51291 (esperado); up repetible |

Nota de método: los scripts se ejecutan con `sqlcmd -I` (QUOTED_IDENTIFIER ON, igual que SqlClient del DbMigrator). Sin `-I` los procedimientos quedan con QUOTED_IDENTIFIER OFF y los casos C4 fallan por la vista indexada: es del cliente de prueba, no de la migración.

## Tabla de verificación
Cada fila: 1 caso feliz y 1 o 2 críticos. "C#" = `WhatsAppUnitTests.exe`, "JS" = node, "SQL" = casos 025.

| Criterio Gherkin | Test Asociado | Resultado |
| --- | --- | --- |
| HU-01 T1 nueva solo con plantilla APROBADA; PENDING/REJECTED/PAUSED mantienen la actual | `Test_SiNo_Selector_De_Plantilla`, SQL C1 (v2 sembradas PENDING, prioridad 10) | OK |
| HU-01 Parámetros `customer_name`, `company_name`, `rango_inicio` y `rango_fin`; botones Sí (0) y No (1) con payload de paso, ruta y fecha | `Test_SiNo_Payload_De_Boton_En_La_Solicitud`, SQL C1 (botones DISPONIBLE_SI y DISPONIBLE_NO, `Sí` y `No`) | OK |
| HU-01 Rango de la última ruta 6:00 PM a 9:00 PM | `Test_SiNo_Calendario_Rangos` (duración 180), `Test_SiNo_Interprete_Lista_Y_Config` | OK |
| HU-01 Orden agrupada: `company_name` de la lista agrupada | `Test_SiNo_Payload_De_Boton_En_La_Solicitud` (EMPRESA_O_GRUPO) y regresión `BotProcesadorOrdenTests` | OK |
| HU-01 Cambio al aprobarse: la v2 gana por prioridad; pausada o rechazada vuelve a la actual | `Test_SiNo_Selector_De_Plantilla`, `Test_SiNo_Webhook_Estado_De_Plantilla`, SQL C2 (cambio, repetición, plantilla ausente) | OK |
| HU-01b T2 y T3 v2 independientes (T2 aprobada con T3 pendiente), T3 con `deadline_time` y `deadline_date` | `Test_SiNo_Selector_De_Plantilla` (por paso), SQL C1 (parámetros de T3), texto ADR 9.1-9.3 = spec 3.1/3.1b/3.1c | OK |
| HU-01b La cadencia no cambia (T2/T3, 12 h, 1 al día, máximo 3, 48 h) | `PlanificadorOrden` sin cambios de reglas (solo `RutaElegida` para B7) y regresión completa `BotPlanificadorTests`, `BotProcesadorOrdenTests` en verde | OK |
| HU-01c B6, B6U, B7 y B11 con botones Sí y No (B6 y B6U más "Pedir ayuda"), 20 caracteres o menos, cuerpo de 1024 o menos, pie BAJA | `Test_SiNo_Textos_B6_B7_B11_B16_B17_B18_B19` | OK |
| HU-01c B7: 45 min antes del corte, 1 por ruta, máximo 2 al día | `PlanificadorOrden.MinutosAvisoLibreAntesDelCorte = 45` + `BotPlanificadorTests` | OK |
| HU-01c B11 con ventana abierta lleva la primera ruta elegible; con ventana cerrada usa plantilla | `BotProcesadorOrdenTests` (B11 con Sí/No), `Test_SiNo_Textos_*` | OK |
| HU-02 Sí a tiempo: B2, guarda la ruta elegida, orden en EN_CONVERSACION, E46 con `vigente:true` | `Test_SiNo_Maquina_S1_Si_Vigente` (T1, B7 libre, ruta de mañana) | OK |
| HU-02 Sí tardío: no B2; lista B17 con los rangos que quedan y "Otro día", prefijo "La ruta de las 11:30 AM ya salió.", E46 `vigente:false` | `Test_SiNo_Maquina_S2_Si_Tarde_Y_N1_No` | OK |
| HU-02 Sin rutas hoy: 4 rangos del siguiente día hábil, con feriados | `Test_SiNo_Calendario_Rangos`, `Test_SiNo_Maquina_S2_Si_Tarde_Y_N1_No` (No a R4 da las 4 del día 20261209) | OK |
| HU-02 Pin después de la salida ofrecida: se asigna la primera ruta disponible y se confirma | `Test_SiNo_Maquina_OtroDia_Y_Pin_Con_Eleccion` (pin 11:40 con R1 elegida, reasigna a R2) | OK |
| HU-03 No con rutas hoy: lista de rutas posteriores sin ninguna cerrada, títulos de 24 caracteres o menos, botón de lista de 20 o menos | `Test_SiNo_Maquina_S2_Si_Tarde_Y_N1_No`, `Test_SiNo_Calendario_Rangos` (RangosTrasNo) | OK |
| HU-03 Elegir un rango: guarda la ruta, pide ubicación; con pin y almacén asigna y confirma; el pin antes de la salida respeta la ruta elegida | `Test_SiNo_Maquina_Rango_R1_R2_R3`, `Test_SiNo_Calendario_Eleccion_Y_Reasignacion`, SQL C4 | OK |
| HU-03 Rango vencido: B17 con "Ese horario ya no está disponible." y E47 `vencido:true` | `Test_SiNo_Maquina_Rango_R1_R2_R3` (R2) | OK |
| HU-03 Otro día equivale a No estaré disponible (E39, B5, NO_DISPONIBLE_HOY) y borra el rango | `Test_SiNo_Maquina_OtroDia_Y_Pin_Con_Eleccion` | OK |
| HU-03 No elige nada: pin sin elegir asigna la primera ruta; un No limpia la elección anterior | `Test_SiNo_Maquina_OtroDia_Y_Pin_Con_Eleccion` (LimpiarRutaElegida) | OK |
| HU-03 Ids manipulados (ruta 7, paso T4, origen B9, fecha inválida) se rechazan o caen en el comportamiento legado | `Test_SiNo_Ids_Interactivos`, `Test_SiNo_Maquina_Todo_En_Ruta_Y_Ids_Manipulados` | OK |
| HU-04 Pin tardío con ruta elegida cerrada: B16 con el aviso B16R delante, ruta reasignada, E30 `reasignada:true` y `rutaAnterior` | `Test_SiNo_Maquina_OtroDia_Y_Pin_Con_Eleccion`, `Test_SiNo_Textos_*` (B16R) | OK |
| HU-04 B16 reemplaza a B3 y B4, literal 3.3 byte a byte, saltos de línea y emojis, texto configurable | `Test_BotB7_Textos_B16_Exacto_Por_Defecto`, `Test_BotB7_*` (B16 en lugar de B3) y comparación directa semilla SQL, constante C# y spec (366 caracteres idénticos) | OK |
| HU-04 B12, B4b, B10 y B13 sin cambios | `BotMaquinaTests` en verde (regresión) | OK |
| HU-05 Factura no pagada: B16 y luego B18 con Efectivo y Transferencia; sin cuentas bancarias; literal 3.4 | `Test_Pregunta_B16_Antes_Que_B18_Y_Sin_B14` + comparación de 67 caracteres con la spec | OK |
| HU-05 Factura pagada (TOTAL <= PAGO): sin pregunta y E49 `FACTURA_PAGADA`; grupo mixto pregunta solo por las pendientes | `Test_Pregunta_Compuertas` | OK |
| HU-05 Una vez por orden o grupo y webhook repetido: la reserva rechazada no envía otra | `Test_Pregunta_Ventana_Y_Reserva`, SQL C5 (reservar, no re-reservar) | OK |
| HU-05 Interruptor apagado: ni pregunta ni cuentas, E49 `DESACTIVADO` | `Test_Pregunta_Compuertas` | OK |
| HU-05 Sin respuesta: no se reenvía; un fallo temporal se reintenta una sola vez (TEMPORAL_AGOTADO); INCIERTO y FUERA_VENTANA no se reenvían | `Test_Pregunta_Ventana_Y_Reserva`, `Test_Pregunta_Reintento_Unico`, `Test_Pregunta_Reintento_Repite_Compuertas` | OK |
| HU-05 No cuenta como proactivo (ni 3 plantillas ni 7 proactivos) | `Test_Pregunta_*`: B18 se envía por el enviador libre sin tocar contadores; sin cambios en `PlanificadorOrden` | OK |
| HU-06 Efectivo: B19 con literal 3.5 una sola vez, sin B14, E50; segunda pulsación no repite | `Test_Pregunta_Efectivo_Responde_B19_Una_Vez` + comparación de 148 caracteres, SQL C5 | OK |
| HU-06 Transferencia: B14 vigente, reservado una vez por orden con el flujo de siempre, E50 | `Test_Pregunta_Transferencia_Envia_B14`, SQL C5 (cambio a Transferencia) | OK |
| HU-06 Comprobantes solo después de B14: con Efectivo o sin responder, el archivo no se guarda y responde B1 | `Comp maquina` y `Comp entrada` (`BotComprobantesTests`, regla sin cambios: B14 es lo único que marca PAGO_INFO ENVIADO) y `Test_Pregunta_Efectivo_*` (0 llamadas a B14) | OK |
| HU-06 Id de pago de otra orden o sin pregunta enviada no aplica | `Test_SiNo_Maquina_Todo_En_Ruta_Y_Ids_Manipulados` (P1) | OK |
| HU-07 Botones antiguos ("Enviar ubicación para confirmar", "No estaré disponible", menú B6 anterior) responden como antes (B2, B5, M9) | `Test_SiNo_Ids_Interactivos` (payload desconocido = legado), `BotMaquinaTests` legado, regex del menú `SLS|B|` intactas | OK |
| HU-07 Orden que mezcla plantillas: cada payload es autosuficiente (paso, ruta, fecha) | `Test_SiNo_Payload_De_Boton_En_La_Solicitud`, `Test_SiNo_Ids_Interactivos` | OK |
| HU-08 Duración 180 por defecto, 30 a 360, cambio con historial de usuario y fecha | `Test_SiNo_Validador_Y_Respuesta_De_Configuracion`, `Test_SiNo_Config_Guardar_Pasa_Los_Campos`, SQL C3 (29, 361 y válidos) y JS "Validacion de la duracion", "Historial de configuracion" | OK |
| HU-09 Textos editables con las mismas validaciones (vacío, largo 4096, 1024, 4096, caracteres de control) y "Restaurar texto" | SQL C3, `Test_SiNo_Validador_*`, JS "Restaurar texto", "Seccion Primer mensaje y pago" | OK |
| HU-10 Novedades 2.10.0 en `Notas_Version.js` y clave `2026-12-v2100` en `Tutor.js` | `Tests/Notas` en verde (nota vigente <= versión, sin fijar número) | OK |
| Historial E46 a E50 y E30 ampliado | `Test_SiNo_Maquina_*` (datos), `Test_Pregunta_*` (E49 autor BOT), JS "E46", "E47", "E48 y E49", "E50", "E30", "E08 B6, B7, B11, B16, B17-B19" | OK |
| Estado de plantilla en Meta: webhook `message_template_status_update` y "Comprobar en Meta" (errores `ESPERE`, `NO_ENCONTRADA_EN_META`, `META_SIN_PERMISO`, 30 s) | `Test_SiNo_Webhook_Estado_De_Plantilla`, `Test_SiNo_Consultor_Meta`, `Test_SiNo_Comprobar_Meta_Caso_De_Uso`, JS "Comprobar en Meta", "Plantillas: columna Estado en Meta" | OK |
| Contrato cliente-servidor (fixture) | `Test_QAC_*` y `wa-contrato.test.js` en verde sin tocar el fixture | OK |
| Migración 025 up/down/up repetible, casos C1 a C5, 022 a 024 sin regresión | LocalDB, ver tabla de ejecución | OK |
| Textos literales de la spec | Semillas de la base (3.3, 3.4, 3.5) y constantes de `TextosBot` (3.2 a 3.5) comparadas con los bloques de la spec: IGUAL en las 4; cuerpos de plantillas en ADR sección 9 = spec 3.1, 3.1b y 3.1c (IGUAL); botones Sí y No de la 025 | OK |

### Textos para enviar a Meta (ADR sección 9)
Los tres cuerpos de la sección 9 del ADR 009 coinciden carácter por carácter con la spec (3.1, 3.1b y 3.1c, comprobado por script). Configuración común: categoría UTILITY, idioma es_DO, variables con nombre, encabezado `Hola {{customer_name}}` (ejemplo `Kelvin`), botones de respuesta rápida `Sí` y `No`, sin pie. El informe del backend no estaba disponible como archivo para esta revisión; la comparación se hizo contra la sección 9 del ADR, que es el texto que se copia a Meta.

## Calidad visual (UI de Opciones > Bot WhatsApp)
La pantalla ya existente se amplía (no es un dashboard analítico: no aplican Bento Grid, KPI ni gráficos).
- Layout: la sección "Primer mensaje y pago" y la columna "Estado en Meta" siguen el patrón de tarjetas con icono, título y ayuda de la v2.9.0; sin librerías nuevas.
- Estados: cargando (botón "Comprobar en Meta" con `aria-busy`), vacío (n/a: la tabla siempre tiene las plantillas sembradas), error (texto por código del servidor en el campo, `textoErrorComprobar`), éxito (`textoResultadoComprobar`), deshabilitado (botón solo con permiso; "Restaurar texto" solo si el texto difiere del defecto). Cubiertos por los tests JS.
- Accesibilidad: etiquetas, contadores con su máximo, objetivos táctiles y texto escapado (sin HTML del servidor) comprobados por JS. No se pudo validar con renderizado real de navegador: queda en la lista manual.

## Bugs encontrados
Ninguno Bloqueante ni Mayor.

| ID | Severidad | Dónde | Pasos | Esperado | Obtenido |
| --- | --- | --- | --- | --- | --- |
| M-1 | Menor | `CapaNegocio/WhatsAppBot/ProcesadorEntrada.cs:354-358` | Un pin válido con factura no pagada y Meta rechaza o falla el envío de B16 (E06 y `Respondida=false`); la ventana sigue abierta | La spec dice B18 "después de que Meta lo acepte": sin B16 aceptada no debería salir la pregunta | La condición del paso 6 no mira el resultado de `ResponderAsync`, así que B18 sale igual y B16 no se reintenta. Mismo patrón heredado de B14 tras B3 (v2.7.0); baja probabilidad (el error de ventana 131047 falla también B18) |
| M-2 | Menor | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Traza.js:105` y `:113` | Cliente responde Sí o No al último aviso libre con ventana abierta (B6U) | El Historial dice "Respondió a: mensaje de recordatorio" y nombra el mensaje B6U | `Datos.origen` y el código de E08 llegan como `B6U` (el contrato 009 sección 6 solo lista B6, B7 y B11); `ORIGEN_RESPUESTA` y la tabla de códigos no tienen `B6U`: el E46 sale sin la línea "Respondió a" y el E08 con nombre genérico. Solo cosmético |

Observaciones sin severidad:
- La lista B17 de otro día muestra el día en el título de sección ("Miércoles 09/12") y la fila solo el rango ("11:30 AM a 2:30 PM", 18 caracteres); la spec da "Jue 11/12 11:30 AM-2:30 PM" como ejemplo ("por ejemplo") y el requisito de 24 caracteres se cumple.
- B6, B7 y B11 de otro día añaden "el jueves 10/12" al texto (la spec solo define el texto de hoy); es razonable y está probado.
- ADR 009 tabla de B7 menciona 30 min antes del corte; la spec y el código usan 45 min (la spec manda). Conviene corregir el ADR.
- `README.md` de la rama traía la lista de csc sin `BotEntradaPermitidosTests.cs` (ya estaba en el workflow); no se tocó esa línea.

## README.md
Actualizado en la rama: entrada `v2.10.0` encima de `v2.9.1` en el registro de cambios, 1650 a 1814 pruebas de C# (secciones 3 y 5), `BotPlantillasSiNoTests.cs` y `BotPreguntaPagoTests.cs` en la lista de csc y nueva sección 13 con "Nuevas Capacidades y Cambios" y "Referencia Técnica de Funciones y Hooks" (30 identificadores).

## Lista manual en producción (no automatizable)
Hacerla en este orden; mientras Meta no apruebe, el bot sigue usando las plantillas actuales.
1. Desplegar v2.10.0 (la migración 025 corre sola; queda `ESTADO_META = PENDING` y `Prioridad = 10`). En `Opciones > Bot WhatsApp > Plantillas` confirmar que las tres v2 aparecen como "Pendiente" y que la insignia "En uso" sigue en T1, T2 y T3 actuales.
2. En el Administrador de WhatsApp de Meta crear las tres plantillas con los textos de la sección 9 del ADR 009 (UTILITY, es_DO, variables con nombre, encabezado `Hola {{customer_name}}` con ejemplo `Kelvin`, botones `Sí` y `No`, sin pie): `delivery_coordination_first_v2`, `delivery_coordination_reminder_v2` y `delivery_coordination_last_notice_v2`.
3. Suscribir `message_template_status_update` en el webhook de la app de producción (y de cada entorno de prueba).
4. Con las plantillas aprobadas por Meta, pulsar "Comprobar en Meta" en cada fila (administrador). Esperado: el estado pasa a "Aprobada", la insignia "En uso" se mueve a la v2 y las anteriores quedan de respaldo. Si responde `ESPERE`, esperar 30 s; `META_SIN_PERMISO` indica que falta el permiso de lectura de plantillas en el token; `NO_ENCONTRADA_EN_META` indica nombre o idioma distintos.
5. Con la ventana de pruebas y `WhatsApp_Bot_TelefonosPermitidos` (solo teléfonos permitidos), probar con un pedido real de prueba:
   - T1 llega con "Hola <nombre>", el comercio y el rango correcto (por ejemplo 11:30 AM a 2:30 PM).
   - "Sí" a tiempo: llega B2 con el botón de ubicación; después del pin llega la confirmación nueva y, si la factura no está pagada, la pregunta de pago.
   - "Sí" tarde (después de la salida menos 5 min): llega la lista de rangos con "Otro día" y el aviso "La ruta de las ... ya salió.".
   - "No": llega la lista de rangos posteriores; elegir uno y enviar el pin antes de su salida: la orden queda en esa ruta (ver "Listas por ruta").
   - "Otro día": llega B5 y la orden queda NO_DISPONIBLE_HOY.
   - Efectivo: llega el mensaje 3.5 y ninguna cuenta; Transferencia: llegan las cuentas (B14) y después un comprobante se guarda; con Efectivo un comprobante no se guarda.
   - Factura pagada: confirmación sin pregunta de pago.
   - Botones de un T1 viejo ("Enviar ubicación para confirmar" y "No estaré disponible") siguen funcionando.
   - Revisar el Historial (E46 a E50, E30 con ruta elegida o reasignada) y la pantalla en el navegador (estados, teclado y contraste).
6. Cambiar la duración a 120 min en `Opciones > Bot WhatsApp` y comprobar que el siguiente mensaje muestra 11:30 AM a 1:30 PM; volver a 180.
7. Ante cualquier problema: pausar la plantilla v2 en el panel (el bot vuelve a la anterior) o ejecutar `025_plantillas_si_no_pregunta_pago.down.sql`.
