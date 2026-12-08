---
tags: [smart-logic-solutions, spec]
tipo: spec
fecha: 2026-12-08
version: 4.3
estado: aprobada
aprobacion: "APROBADA (v4.3) por el dueño el 08/12/2026: aprobó la v4.2 con una corrección ('NO. El ultimo mensaje debe salir a las 05:55 PM' / 'Aprobado todo lo demás'). v3.1 aprobada 07/12/2026; modelo base aceptado 08/12/2026"
---

# Spec - Bot WhatsApp de coordinación de entrega

**Estado: APROBADA (v4.3, 08/12/2026).**
- El dueño aprobó la v4.2 con una corrección: "NO. El ultimo mensaje debe salir a las 05:55 PM" / "Aprobado todo lo demás". La v4.3 aplica esa corrección.
- La v3.1 se aprobó el 07/12/2026.
- El modelo base de rutas automáticas se aceptó el 08/12/2026 ("Sí, acepto el modelo"). Análisis: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Analisis - Modelo de rutas automaticas|Analisis - Modelo de rutas automaticas]].
- No queda ninguna decisión del dueño abierta. Los datos que debe confirmar el architect están en la sección 11.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[Specs/Spec - integracion-whatsapp-backend]] · [[ADR/001-integracion-whatsapp-backend]] · [[Fixes/Fix - WhatsApp-Estados-Factura]] · [[Fixes/Fix - recepcion-asignada-temporal]] · [[Fixes/Fix - Anticipo disponible en vista empresa]] · [[Decision-Meta-App-Review-No-Requerido]] · [[Legal/Legal - Condiciones-del-Servicio]] · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX rev. 4]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 rev. 7]] (ambos deben actualizarse a la v4.3)

## 0. Cambios
### 0.1 v4.3 (aprobación del dueño con corrección, 08/12/2026)
- **El último mensaje del día sale a las 17:55.** Textual: "NO. El ultimo mensaje debe salir a las 05:55 PM".
- **Se separan dos parámetros configurables:**
  - **(a) Margen de envío.** El T1 que ofrece una ruta puede salir hasta este número de minutos antes de la salida de esa ruta. Por defecto: **5 min**.
  - **(b) Corte de la ruta.** Una orden entra en una ruta si el pin llega antes de la salida menos este número de minutos. Por defecto pasa de 30 min a **0 min**: el pin debe llegar antes de la hora de salida.
- **Regla resultante:** el T1 de una ruta sale hasta 5 minutos antes de su salida, y la orden entra en esa ruta si el cliente envía la ubicación antes de la hora de salida.
- **Por qué se ajustó el corte.** Con el corte de 30 min, un T1 enviado a las 17:55 ofrecería una R4 ya cerrada desde las 17:30. Con el corte en 0, ese cliente aún tiene 5 minutos para entrar en R4.
- **Validación:** el margen de envío debe ser mayor que el corte.
- **Parámetro retirado:** el "tiempo mínimo de respuesta". Su función la cubre ahora el margen de envío.
- **Fuera de hora:** las órdenes que entran después de las 17:55 se contactan a las **08:00 del día siguiente** para R1.

### 0.2 v4.2
- **Víspera:** no hay aviso de víspera ni envíos nocturnos.
- **Devoluciones:** el retorno al almacén lo hace el proceso de devolución existente. El bot hace 1 recoordinación y se retira la marca "Entrega fallida 2 veces".
- **Avisos al comercio:** pasan a la siguiente etapa (S9). En esta etapa la gestión es interna: marca + "Completar datos", sin el plazo de 24 h.

### 0.3 v4.1
- El pin es la confirmación.
- No hay estados de factura nuevos.
- Las rutas operan los 7 días y los feriados son configurables.
- Tratamiento de "usted" y marca "Smart Logistic Solution".

### 0.4 v4 (modelo base)
- El cliente no elige ruta.
- Máximo 3 plantillas.
- Paso de ruta silencioso.
- 48 h desde el primer contacto aceptado.
- Retirados D5, "Reprogramar", `route1..4`, `next_day`, D20 y D21.

## 1. Objetivo
SLS se compromete a contactar al destinatario en menos de 1 hora y a **entregar en la primera ruta disponible**. Hoy esa coordinación es manual.

Esta spec define un bot que:
- inicia la conversación por WhatsApp;
- obtiene la ubicación (pin), que vale como confirmación;
- asigna automáticamente la primera ruta disponible;
- reintenta con límites antispam;
- a las 48 h sin coordinación deja de contactar y marca la orden para gestión manual;
- deja una **traza cronológica por factura**.

Mientras el bot pueda coordinarla, ninguna orden espera una acción manual para avanzar. Beneficiarios: despacho, mensajeros y clientes finales.

## 2. Contexto verificado
### 2.1 Caminos de la factura
- `[Seguro]` Recorrido de estados: FACTURADA → DESPACHADA → PENDIENTE (almacén; las facturas de la API nacen aquí) → ASIGNADA → E. CLIENTE → RECIBIDA. ANULADA existe, pero ningún SP la asigna.
- `[Seguro]` **Proceso existente de retorno a SLS (devolución).**
  - El mensajero crea una solicitud, que queda POR REVISAR.
  - La oficina la revisa con `sp_Factura_Delivery_Devolucion_Revisar`. Si la ACEPTA, la factura pasa de **ASIGNADA a PENDIENTE**. Los otros desenlaces son RECHAZADA y CANCELADA.
  - Fuente: ADR 005 rev. 7, §1.2.
  - HU-18 reacciona a este cambio.
- `[Probable]` El vault no indica si la solicitud guarda un motivo (sección 11).
- `[Seguro]` La migración 008 (temporal) permite pasar de ASIGNADA a RECIBIDA en la recepción.
  - `[Probable]` Riesgo: si un paquete devuelto entra por esa vía, el bot lo da por cerrado (sección 11).
- `[Seguro]` No existe un estado de retorno al comercio y esta iteración **no crea estados de factura nuevos**.
- `[Seguro]` El sistema no gestiona rutas. El dueño acepta el riesgo de que operaciones no cumpla la ruta prometida.
- `[Seguro]` Existe la vista de empresa (`Home_Empresas`). Los avisos al comercio en esa vista son de la siguiente etapa (S9).
- `[Seguro]` La UX rev. 4 ya diseña la acción **"Completar datos"** para el personal interno (§3.3, §4.3b: franja "Datos incompletos" y evento E27).
  - `[Probable]` El destino técnico lo define el ADR.

### 2.2 Historial de estados
- `[Seguro]` No existe una tabla de historial de estados.
- Crearla es un requisito previo de HU-11. Las facturas anteriores se muestran con "historial parcial".

### 2.3 WhatsApp
- `[Seguro]` Plantillas:
  - el primer contacto requiere una plantilla aprobada y cada plantilla se cobra;
  - `[Probable]` una plantilla de Marketing cuesta unas 6,5 veces lo que una de Utilidad;
  - `[Probable]` las de Utilidad enviadas dentro de la ventana de 24 h son gratis (verificar el cambio de octubre de 2026).
- `[Seguro]` Mensajes y botones:
  - en la ventana de 24 h se pueden enviar textos e interactivos libres;
  - los interactivos admiten como máximo 3 botones de 20 caracteres o menos;
  - existe la solicitud de ubicación;
  - el pin también puede llegar sin que el cliente pulse un botón.
- `[Probable]` Límites por verificar:
  - el botón de plantilla admite 25 caracteres o menos, y "Enviar ubicación para confirmar" tiene 31 (alternativa: "Enviar ubicación");
  - la ubicación en tiempo real no llega por la Cloud API.
- `[Seguro]` Errores y calidad:
  - 131026: no entregable;
  - 131049/131066: límite de Marketing;
  - 131050: baja de Marketing;
  - muchas plantillas sin respuesta bajan la calidad del número.
- Las respuestas del cliente no cambian el estado de la factura (migración 015).

### 2.4 Rutas, calendario y estado de la orden
| Ruta | Salida | Corte por defecto (salida − 0 min, configurable) | Último envío de T1 que la ofrece (salida − 5 min, configurable) |
|---|---|---|---|
| R1 | 11:30 AM | 11:30 AM | 11:25 AM |
| R2 | 1:30 PM | 1:30 PM | 1:25 PM |
| R3 | 3:30 PM | 3:30 PM | 3:25 PM |
| R4 | 6:00 PM | 6:00 PM | **5:55 PM** |

- **Regla de envío y corte:** el T1 de una ruta sale hasta 5 minutos antes de su salida, y la orden entra en esa ruta si el cliente envía la ubicación antes de la hora de salida. Ambos valores son configurables y el margen de envío siempre es mayor que el corte.
- **Días hábiles:** los 7 días, salvo los feriados configurados.
- **Ventana de envío de plantillas:** de 08:00 a la salida de R4 menos el margen de envío (**17:55** por defecto). Fuera de ella no se envía ninguna plantilla.
- **Orden lista:** tiene una ubicación válida y el paquete está en el almacén (PENDIENTE).
- **Ruta ofrecida:** la primera cuyo último envío de T1 (salida − margen) aún no ha pasado en el momento del envío.
- **Ruta asignada:** la primera cuyo corte no ha pasado cuando la orden queda lista.
- **Plazo:** desde el primer contacto aceptado + 48 h, con pausa en feriados y redondeado al siguiente corte.
- **Estados de la orden en el bot** (no son estados de factura):
  - **Coordinación:** `NUEVA`, `DATOS_INCOMPLETOS`, `PROGRAMADA`, `CONTACTANDO`, `EN_CONVERSACION`, `NO_DISPONIBLE_HOY`, `PAUSA_AYUDA`, `SIN_WHATSAPP`.
  - **Ruta:** `LISTA_PARA_RUTA`, `EN_RUTA`.
  - **Devolución:** `DEVUELTA_A_SLS`.
  - **Cierre:** `ENTREGADA`, `SIN_COORDINACION`, `CANCELADA`.

## 3. Disparadores y decisiones
### 3.1 Disparadores
| Evento | Mensaje | Condición |
|---|---|---|
| Factura pasa a DESPACHADA o PENDIENTE (lo primero que ocurra) | T1 `delivery_coordination_first` (Utilidad) | Una vez por orden y solo con los 3 datos obligatorios. De inmediato si aún se puede ofrecer una ruta de hoy (hasta las 17:55); si no, a las 08:00 del siguiente día hábil |
| Sin respuesta | T2 `delivery_coordination_reminder` / T3 `delivery_coordination_last_notice` | HU-15. Máximo 3 plantillas |
| Corte de ruta | **Ninguno** | Paso silencioso |
| Vence el plazo sin orden lista | **Ninguno**; se aplica la marca "Sin coordinación 48 h" | HU-16 |
| Devolución aceptada | Recoordinación | 1 vez por orden (HU-18) |
| E. CLIENTE | `nps_post_delivery` (Marketing) | Una vez, en horario y nunca a quien se dio de baja |
| RECIBIDA | Ninguno | D3 |
| El cliente escribe o pulsa un botón | Respuestas del bot | Inmediatas a cualquier hora, dentro de la ventana de 24 h |

### 3.2 Decisiones vigentes
- **D1-D4, D6-D8, D10, D12, D14-D19, D22-D26.** Sin cambios. ~~D5, D20, D21~~ retiradas.
- **D9.** Sin WhatsApp: marca interna; el aviso al comercio queda para la siguiente etapa.
- **D11 (v4.3).** Las plantillas salen entre las 08:00 y las 17:55 (salida de R4 − margen de envío), los 7 días salvo feriados. No hay víspera ni envíos nocturnos. Las respuestas del bot son inmediatas.
- **D13.** Una devolución aceptada abre 1 recoordinación.
- **D27-D31.** Sin cambios.
- **D32.** Las devoluciones las gestiona el proceso existente; el bot solo reacciona.
- **D33.** "Datos incompletos" y "sin WhatsApp" se gestionan solo internamente.
- **D34 (v4.3).** Hay dos parámetros independientes: el margen de envío (5 min por defecto) y el corte de la ruta (0 min por defecto). El margen debe ser mayor que el corte.

## 4. Requisitos previos
1. Historial de cambios de estado de la factura (2.2).
2. **Administrador de WhatsApp (dueño):**
   - aprobar las 3 plantillas de HU-20 (WABA real y de pruebas);
   - verificar el botón de 31 caracteres;
   - retirar `route1..4` y `next_day`;
   - confirmar `nps_post_delivery` como Marketing.
3. **UX (actualizar a la v4.3):**
   - estado y ruta de la orden, y "Listas por ruta";
   - marcas "Sin coordinación" (con motivo), "Datos incompletos", "Sin WhatsApp" y "No disponible hoy";
   - "Completar datos" también para corregir el celular;
   - pantalla de feriados;
   - configuración de salidas, **margen de envío** y **corte**;
   - textos en "usted";
   - retirar la lista de rutas y "Reprogramar".
4. **Parámetros configurables:**
   - inicio de la ventana: 08:00;
   - feriados;
   - salidas de R1 a R4;
   - **margen de envío: 5 min** (entero de 1 a 120);
   - **corte: 0 min** (entero de 0 a 119; debe ser menor que el margen);
   - plazo de la orden: 48 h.
5. **Operaciones:** validar que pueden cargar en la ruta una orden confirmada justo antes de la salida. Si no pueden, suben el corte (por ejemplo, a 3 min), siempre por debajo del margen.
6. **Architect:** confirmar los puntos de la sección 11.

## 5. Historias de usuario y criterios de aceptación

### HU-01 Primer contacto automático, T1 (Must)
Como despachador, quiero que el bot escriba al cliente en cuanto su pedido esté listo para salir, para coordinar sin llamar.

```gherkin
Escenario: Con ruta disponible hoy
  Dado una factura con CLIENTE "Ana Pérez", empresa "Tienda X", dirección y celular "(809) 555-1234"
  Y son las 09:40 de un día hábil
  Cuando pasa a DESPACHADA
  Entonces en 5 minutos o menos se envía T1 a "18095551234" con cutoff_time "11:30 AM", delivery_day "hoy" y route_time "11:30 AM"
  Y quedan registrados el wamid, NFacturaAsociada, la ruta ofrecida y el estado de la orden "CONTACTANDO"
  Y el plazo empieza a contar desde la aceptación de Meta

Escenario: Margen de envío
  Cuando se envía T1 a las 11:25
  Entonces la ruta ofrecida es R1
  Cuando se envía T1 a las 11:26
  Entonces la ruta ofrecida es R2, porque la salida de R1 está a menos de 5 minutos

Escenario: Todavía alcanza R4 del mismo día
  Cuando una factura pasa a PENDIENTE a las 17:50 con la configuración por defecto
  Entonces T1 se envía a más tardar a las 17:55, ofreciendo R4 de hoy (cutoff_time "6:00 PM", route_time "6:00 PM", delivery_day "hoy")

Escenario: El envío no llega a tiempo para la ruta
  Dado una factura que pasa a PENDIENTE a las 17:54
  Cuando el envío no se puede hacer a más tardar a las 17:55
  Entonces no se envía ese día y la orden queda en "PROGRAMADA" para las 08:00 del día siguiente
  Y ningún T1 sale después de las 17:55

Escenario: Ya no alcanza R4
  Cuando una factura pasa a PENDIENTE a las 17:56 o a las 18:30
  Entonces la orden queda en "PROGRAMADA" y no se le escribe ese día
  Y T1 se envía el día siguiente (si es hábil) entre 8:00 y 8:05, ofreciendo R1 con delivery_day "hoy"
  Y el plazo no empieza hasta que Meta acepta T1

Escenario: De noche
  Cuando una factura pasa a PENDIENTE a las 22:00
  Entonces T1 se envía el siguiente día hábil entre 8:00 y 8:05

Escenario: Sábado y domingo
  Cuando una factura pasa a PENDIENTE un domingo a las 09:00 que no es feriado
  Entonces T1 se envía en 5 minutos o menos ofreciendo R1 de ese domingo

Escenario: Feriado
  Dado que el miércoles está configurado como feriado
  Cuando una factura pasa a PENDIENTE el martes a las 21:00
  Entonces T1 se envía el jueves entre 8:00 y 8:05

Escenario: T1 no se repite
  Dado una orden con T1 enviado al pasar a DESPACHADA
  Cuando pasa a PENDIENTE
  Entonces no se envía otro T1

Escenario: Operación masiva
  Dado 20 facturas elegibles de 20 celulares distintos que cambian a la vez
  Entonces hay exactamente 20 envíos de T1

Escenario: La operación no depende de WhatsApp
  Dado que Meta no responde o devuelve error
  Entonces el cambio de estado se completa igual que hoy, sin error visible y con no más de 1 segundo extra por factura
```

### HU-02 Conversación de coordinación (Must)
Como despachador, quiero que el bot obtenga la ubicación (que vale como confirmación), registre cuándo el cliente no puede recibir y pase a una persona si pide ayuda, para que la orden quede lista sin llamadas.

- **Menú libre:** "Enviar ubicación" / "No estaré disponible" / "Pedir ayuda".
- **Tono:** tratamiento de "usted" y marca "Smart Logistic Solution".
- **Línea de baja:** "Responda BAJA si no desea recibir más mensajes".

```gherkin
Escenario: Pulsa "Enviar ubicación para confirmar" (plantilla) o "Enviar ubicación" (menú)
  Cuando el cliente pulsa el botón
  Entonces en 1 minuto o menos el bot envía una solicitud de ubicación interactiva: "Comparta la ubicación donde va a recibir su paquete"
  Y la orden pasa a "EN_CONVERSACION"
  Y pulsar el botón no confirma por sí solo

Escenario: Envía el pin (con o sin botón)
  Cuando el cliente envía una ubicación válida (lat -90..90, lng -180..180)
  Entonces se anota con al menos 6 decimales en la NOTA y en la traza, sin cambiar el estado de la factura
  Y cuenta como confirmación (una sola constancia)
  Y la orden se evalúa como lista (HU-14)

Escenario: Pin fuera de rango
  Entonces no se anota, se registra un WARN y el bot pide la ubicación de nuevo una sola vez

Escenario: Ubicación en tiempo real
  Cuando Meta no la entrega como pin
  Entonces el bot pide "Envíe su ubicación fija (no en tiempo real)" como máximo 1 vez

Escenario: No estaré disponible
  Cuando el cliente pulsa "No estaré disponible" a las 10:00
  Entonces la orden pasa a "NO_DISPONIBLE_HOY", sale de las rutas de ese día y el bot responde en 1 minuto o menos que le escribiremos al día siguiente a las 8:00 AM
  Y ese día no recibe ningún otro mensaje proactivo
  Y el siguiente día hábil, entre 8:00 y 8:05, recibe un mensaje libre si la ventana sigue abierta, o una plantilla (que cuenta en el máximo de 3) si no

Escenario: Pin en "NO_DISPONIBLE_HOY"
  Entonces la orden queda lista en la primera ruta con corte abierto (HU-14)

Escenario: Texto libre
  Entonces se guarda en la traza y el bot responde con el menú, como máximo 1 vez cada 30 minutos por orden

Escenario: Pedir ayuda
  Cuando el cliente pulsa "Pedir ayuda"
  Entonces la orden pasa a "PAUSA_AYUDA", el despacho la ve marcada y el bot responde M9 (en horario) o M9b "Le contactaremos a partir de las 08:00 AM"
  Y el pin se sigue anotando, sin respuesta automática

Escenario: Baja
  Cuando el cliente escribe "BAJA" o "STOP"
  Entonces se registra la baja, el bot confirma una vez y no se envía ninguna plantilla más
  Y el plazo sigue contando

Escenario: Factura no activa
  Dado F1 ANULADA, E. CLIENTE, RECIBIDA o liquidada
  Cuando el cliente escribe
  Entonces se guarda en la traza, no se anota en la factura y el bot responde M13 como máximo 1 vez cada 30 min

Escenario: Fuera de la ventana de 24 h
  Entonces el bot no envía mensajes libres por iniciativa propia
```

### HU-03 Pedido de opinión al entregar (Must)
El comportamiento no cambia:
- **Plantilla:** `nps_post_delivery` (Marketing), con 3 botones y comentario opcional.
- **Envío:** una vez por factura, al pasar a E. CLIENTE, en horario y nunca a quien se dio de baja.
- **Límite de Marketing:** si Meta lo aplica, no se reintenta y queda en la traza.
- RECIBIDA no envía nada.
- Textos en "usted".

### HU-04 a HU-06 y HU-09 (Must)
Sin cambios respecto de la v4.1:
- Todo saliente queda ligado a su factura o a las facturas de su grupo.
- Los estados se registran en orden y tolerando duplicados.
- La atribución sigue el orden `context.id` → BSUID → teléfono.
- Un pin agrupado se aplica a todas las facturas activas del grupo.
- Ninguna respuesta del cliente se pierde.

### HU-07 Elegibilidad, teléfono y "sin WhatsApp": gestión interna (Must)
Como despachador, quiero ver en el panel interno qué facturas no se pueden contactar por datos incompletos o por un número sin WhatsApp, para corregirlas con "Completar datos" y que el bot las retome.

```gherkin
Escenario: Datos obligatorios incompletos
  Dado una factura sin nombre, dirección o celular válido al llegar al estado disparador
  Entonces no se envía T1, la orden pasa a "DATOS_INCOMPLETOS" y el plazo no empieza
  Y en 5 minutos o menos la factura muestra la marca "Datos incompletos" en la Consulta y en la traza, con los datos que faltan y la acción "Completar datos"
  Y no se envía ningún aviso al comercio ni ningún mensaje al cliente
  Y la marca se mantiene, sin vencimiento, hasta que el personal complete los datos o la factura deje de estar activa

Escenario: Datos completados por el personal
  Cuando un usuario con permiso completa los datos que faltan con "Completar datos"
  Entonces la marca desaparece, la traza registra quién lo hizo y cuándo, y T1 se envía según HU-01

Escenario: Número sin WhatsApp (131026)
  Entonces la orden pasa a "SIN_WHATSAPP" y no se reintenta
  Y la factura muestra la marca "Sin WhatsApp" en la Consulta y en la traza, con "Completar datos" para corregir el celular
  Y no se envía ningún aviso al comercio

Escenario: Celular corregido por el personal
  Cuando un usuario corrige el celular con "Completar datos"
  Entonces se envía T1 al nuevo número según HU-01, sin superar el máximo de 3 plantillas

Escenario: Filtro de gestión interna
  Cuando un despachador filtra la Consulta por "Datos incompletos" o "Sin WhatsApp"
  Entonces ve todas las facturas activas con esa marca

Escenario: Un solo envío por tipo de plantilla y orden
  Entonces hay como máximo 1 envío exitoso de T1, de T2 y de T3 por orden, también con operaciones simultáneas

Escenario: Factura anulada o liquidada
  Entonces no se envía ningún mensaje proactivo y los envíos programados se cancelan, con el motivo en la traza
```
- La normalización del teléfono no cambia (v3.1, D25).
- Se retira el plazo de 24 h que tenía el comercio para corregir, porque en esta etapa el comercio no recibe aviso.

### HU-08 Fallos y alertas sin bloquear la operación (Must)
Sin cambios, salvo este escenario nuevo:

```gherkin
Escenario: Sin envío posible, el plazo no corre
  Dado una plantilla de coordinación en pausa o recategorizada, o el bot apagado
  Cuando una orden debería recibir T1
  Entonces no se envía, el plazo no empieza y se alerta al administrador
```

### HU-10 Horario, calendario y configuración (Must)
```gherkin
Escenario: Ventana de plantillas
  Entonces se envían 0 plantillas antes de las 08:00 o después de las 17:55 (salida de R4 − margen de envío)
  Y se envían 0 plantillas en feriados

Escenario: Los 7 días son hábiles
  Entonces se ofrecen rutas y se envían plantillas de lunes a domingo, salvo los feriados configurados

Escenario: Pantalla de feriados
  Cuando el dueño (o un administrador) agrega, edita o quita una fecha
  Entonces esa fecha no ofrece rutas, no envía plantillas y no cuenta para el plazo
  Y el cambio queda registrado con usuario y fecha
  Y no se puede guardar una fecha pasada ni duplicada

Escenario: Margen de envío configurable
  Cuando un administrador cambia el margen de envío de 5 a 10 minutos
  Entonces el último T1 que ofrece R1 sale a las 11:20, el último del día sale a las 17:50 y los cálculos siguientes usan el valor nuevo
  Y el valor se valida como un entero entre 1 y 120

Escenario: Corte configurable
  Cuando un administrador cambia el corte de 0 a 3 minutos
  Entonces una orden entra en R1 solo si el pin llega antes de las 11:27
  Y el valor se valida como un entero entre 0 y 119

Escenario: Coherencia entre margen y corte
  Cuando un administrador intenta guardar un corte mayor o igual que el margen de envío
  Entonces no se guarda y se muestra un error que indica que el corte debe ser menor que el margen de envío

Escenario: La orden cambia mientras espera
  Cuando antes de la hora de envío la factura se anula, pasa a E. CLIENTE o el cliente se da de baja
  Entonces la plantilla no se envía y la traza registra el motivo

Escenario: Las respuestas no esperan
  Dado que son las 23:00
  Cuando el cliente escribe
  Entonces el bot responde en 1 minuto o menos

Escenario: Configuración auditada
  Entonces todo cambio de ventana, salidas, margen de envío, corte o plazos queda registrado con usuario y fecha
```

### HU-11 Traza cronológica por factura (Must)
Mantiene lo definido en la v3.1:
- contenido e historial parcial;
- retención de 90 días;
- carga en 3 s o menos;
- sin secretos;
- acceso para todos los usuarios internos.

Eventos nuevos:

| Evento nuevo |
|---|
| Ruta ofrecida y ruta asignada ("asignada por el sistema", con la hora de salida) |
| Paso de ruta sin mensaje: "Pasa a R{n}: salida de R{m} sin coordinar" |
| Cambio de estado de la orden en el bot |
| Plazo: inicio, vencimiento calculado y congelaciones |
| Marcas "Sin coordinación" (motivo: 48 h sin respuesta / no disponible / sin WhatsApp, o 2.ª devolución), "Datos incompletos" y "Sin WhatsApp" |
| Datos completados o celular corregido por el personal |
| Devolución aceptada y recoordinación |
| Envíos omitidos por las reglas antispam o por pasarse del margen de envío |

### HU-12 Mejoras (Should)
- Confirmar los datos de la entrega: dirección y monto.
- Alerta cuando el pin queda lejos de la dirección.

### HU-13 Extras (Could)
- Aviso "va en camino".
- Traza visible para la empresa.

### HU-14 Asignación automática de la primera ruta disponible (Must)
Como despachador, quiero que cada orden con ubicación quede asignada sola a la primera ruta cuyo corte no haya pasado, para cumplir la promesa "primera ruta disponible".

```gherkin
Escenario: Lista antes de la salida
  Dado una factura en PENDIENTE
  Cuando el cliente envía un pin válido a las 11:28
  Entonces la orden pasa a "LISTA_PARA_RUTA" con R1 de hoy (corte por defecto: antes de las 11:30)
  Y en 1 minuto o menos el bot responde "Listo, {cliente}. Su paquete sale hoy en la ruta de las 11:30 AM hacia la ubicación que nos envió."

Escenario: Lista después de la salida
  Cuando el pin llega a las 11:30 o más tarde, antes de la 1:30 PM
  Entonces se asigna R2 y el bot indica que la ruta de las 11:30 AM ya salió y que su paquete sale a la 1:30 PM

Escenario: Lista después de la última salida
  Cuando el pin llega a las 18:05 (la respuesta es inmediata aunque a esa hora no se envíen plantillas)
  Entonces se asigna R1 del siguiente día hábil y el bot dice "el {día} {dd/mm} a las 11:30 AM"

Escenario: Paquete aún no está en el almacén
  Dado una factura en DESPACHADA con pin válido
  Entonces no se asigna ruta y el bot responde "Su paquete sale en la primera ruta disponible cuando llegue a nuestro almacén"
  Cuando la factura pasa a PENDIENTE
  Entonces la orden pasa a "LISTA_PARA_RUTA" en la primera ruta con corte abierto
  Y el bot lo comunica con un mensaje libre si la ventana sigue abierta; si no, solo lo ve el despacho

Escenario: Sin respuesta, paso silencioso
  Dado una orden en "CONTACTANDO" a la que se ofreció R1
  Cuando llega el corte de R1
  Entonces pasa a ser candidata de R2, queda en la traza y se envían 0 mensajes

Escenario: Lista y no asignada a tiempo
  Dado una orden "LISTA_PARA_RUTA" en R2
  Cuando llega la salida de R2 sin factura ASIGNADA
  Entonces pasa a R3, se genera una alerta "promesa incumplida" para el despacho y el cliente recibe un aviso libre solo si la ventana está abierta

Escenario: Vista del despacho
  Cuando un despachador abre "Listas por ruta"
  Entonces ve, por cada ruta de hoy, la salida, el corte y las órdenes listas (factura, cliente y pin) en 3 segundos o menos

Escenario: Solo lo coordinado
  Dado una orden sin pin válido o con el paquete fuera del almacén
  Entonces no aparece en "Listas por ruta"

Escenario: Asignada
  Cuando la factura pasa a ASIGNADA
  Entonces la orden pasa a "EN_RUTA"
```

### HU-15 Cadencia de contacto T1-T3 (Must)
Como dueño, quiero que el bot reintente el contacto sin intervención manual y con un límite, para maximizar las entregas sin acosar al cliente.

```gherkin
Escenario: Sin ninguna respuesta
  Dado T1 aceptado el lunes a las 09:40 y el cliente nunca responde
  Entonces T2 se envía el martes entre 8:00 y 8:05
  Y T3 se envía el miércoles entre 8:00 y 8:05 con deadline_time "11:30 AM" y deadline_date "miércoles {dd/mm}"
  Y no se envía ninguna plantilla de coordinación más

Escenario: Separación mínima
  Entonces entre dos plantillas de la misma orden pasan al menos 12 h

Escenario: Respondió y la ventana sigue abierta
  Entonces en lugar de T2 o T3 se envía un mensaje libre equivalente

Escenario: Respondió, pero la ventana ya se cerró
  Dado que el cliente respondió el lunes sin enviar el pin
  Cuando llega la hora de T3 con la ventana cerrada
  Entonces se envía T3

Escenario: Avisos libres a quien respondió
  Dado una orden en "EN_CONVERSACION" sin pin
  Entonces el bot envía como máximo 1 aviso libre por ruta, 45 minutos antes de su corte, y como máximo 2 por día

Escenario: Tope duro
  Entonces ninguna orden recibe más de 3 plantillas ni más de 7 mensajes proactivos

Escenario: Fin del contacto
  Cuando la orden pasa a "LISTA_PARA_RUTA", "EN_RUTA", "ENTREGADA", "CANCELADA" o "SIN_COORDINACION"
  Entonces se cancelan las plantillas pendientes
```

### HU-16 Cierre del contacto a las 48 h: "Sin coordinación 48 h" (Must)
Como despachador, quiero que la orden que no se coordina en 48 h deje de recibir mensajes y quede marcada, para gestionarla a mano sin que el bot insista.

```gherkin
Escenario: Cálculo del plazo
  Dado T1 aceptado el lunes a las 09:40, sin feriados
  Entonces el vencimiento es el miércoles a las 11:30 (48 h, redondeado al siguiente corte)

Escenario: Pausa en feriados
  Dado T1 aceptado el lunes a las 09:40 y el martes es feriado
  Entonces el vencimiento es el jueves a las 11:30

Escenario: Vence sin coordinar
  Dado una orden en "CONTACTANDO", "EN_CONVERSACION", "NO_DISPONIBLE_HOY" o "SIN_WHATSAPP" al llegar su vencimiento
  Entonces en 5 minutos o menos la orden pasa a "SIN_COORDINACION"
  Y la factura conserva su estado (PENDIENTE si está en el almacén) y muestra la marca "Sin coordinación 48 h" con su motivo en la Consulta y en la traza
  Y se envían 0 plantillas y 0 mensajes proactivos más
  Y no se crea ningún estado de factura nuevo

Escenario: Filtro de gestión manual
  Cuando un despachador filtra la Consulta por "Sin coordinación"
  Entonces ve todas las facturas con esa marca y su motivo (48 h o 2.ª devolución)

Escenario: Orden lista o en ruta al vencer
  Entonces el vencimiento no aplica

Escenario: Pedir ayuda congela el cierre
  Dado una atención pendiente al llegar el vencimiento
  Entonces el cierre se aplaza hasta que se resuelva la atención, como máximo 24 h

Escenario: El cliente escribe después del cierre
  Dado una orden en "SIN_COORDINACION"
  Cuando el cliente envía un pin válido
  Entonces se anota en la factura y en la traza, la marca pasa a "Sin coordinación · ubicación recibida" y el bot responde una vez "Recibimos su ubicación. Nuestro equipo coordinará su entrega."
  Y la orden no se asigna automáticamente a una ruta

Escenario: Sin bot no hay cierre
  Dado una orden cuyo T1 nunca aceptó Meta
  Entonces no pasa a "SIN_COORDINACION"

Escenario: El despacho la retoma
  Cuando un usuario con permiso de asignación la marca como gestionada (con una nota)
  Entonces la marca se quita y la acción queda en la traza
```

### HU-17 Avisos al comercio (siguiente etapa)
El dueño la aplazó: "Si hay posibilidad pero pospondremos eso para otra etapa" / "Verificaremos eso para una segunda etapa".
- Queda registrada como S9.
- En esta etapa, esos casos se gestionan internamente (HU-07).

### HU-18 Recoordinación tras una devolución a SLS (Must)
Como despachador, quiero que, cuando un paquete vuelva al almacén por el proceso de devolución existente, el bot intente coordinar otra vez, una sola vez, para no perder la orden.

Según el dueño: "El mensajero solo lo retornara y ya el sistema contempla un proceso de retorno a SLS de ese paquete."
- El bot no crea solicitudes de devolución.
- El bot no acepta devoluciones.
- El bot no cambia el estado de la factura.

```gherkin
Escenario: Primera devolución aceptada
  Dado una orden "EN_RUTA"
  Cuando se acepta la solicitud de devolución y la factura pasa de ASIGNADA a PENDIENTE
  Entonces la orden pasa a "DEVUELTA_A_SLS" y luego a "EN_CONVERSACION", y se borra la ruta asignada anterior
  Y el cliente recibe un mensaje que indica que no se pudo entregar y que puede enviar de nuevo su ubicación para confirmar
  Y ese mensaje es libre (a cualquier hora) si la ventana de 24 h está abierta; si no, es una plantilla de Utilidad dentro de la ventana de plantillas, que cuenta en el máximo de 3
  Y el vencimiento es el más tardío entre el vigente y la devolución + 24 h
  Y al recibir el pin, la orden se asigna a la primera ruta disponible (HU-14)

Escenario: Solicitud rechazada o cancelada
  Entonces el bot no hace nada (la factura sigue ASIGNADA)

Escenario: Segunda devolución aceptada
  Cuando se acepta una segunda devolución de la misma orden
  Entonces el bot no vuelve a contactar
  Y la orden pasa a "SIN_COORDINACION" con la marca "Sin coordinación" y el motivo "2.ª devolución", en la Consulta y en la traza
  Y la factura queda en PENDIENTE, sin estados nuevos

Escenario: Máximo de plantillas agotado
  Dado que la orden ya recibió 3 plantillas
  Cuando se acepta la primera devolución y la ventana de 24 h está cerrada
  Entonces no se envía la plantilla, la orden pasa a "SIN_COORDINACION" con el motivo "devolución sin contacto posible" y queda en la traza
```
Se retira la marca "Entrega fallida 2 veces": la marca "Sin coordinación" con el motivo "2.ª devolución" ya cubre la necesidad del despacho.

### HU-19 Reglas antispam (Must)
```gherkin
Escenario: Una plantilla por celular y día
  Dado un celular con 2 órdenes que deben recibir plantilla el mismo día
  Entonces se envía 1 plantilla agrupada con {{company_name}} "Tienda X y Tienda Y" (o "2 comercios")
  Y 1 pin vale para todas las órdenes del grupo que estén en el almacén

Escenario: Orden nueva con la ventana abierta
  Entonces se envía un mensaje libre ("Llegó otro paquete de Tienda Y. ¿Lo enviamos junto a la misma ubicación?") en lugar de una plantilla

Escenario: Horario
  Entonces se envían 0 plantillas fuera de la ventana de HU-10 o en feriados

Escenario: Parada por falta de entrega
  Dado que T1 y T2 no llegaron a "delivered"
  Entonces no se envía T3

Escenario: Calidad del número
  Cuando Meta informa calidad media
  Entonces se suspenden los T2 y se alerta al administrador
  Cuando Meta informa calidad baja
  Entonces solo se envía T1 y se alerta al administrador

Escenario: Umbral de bajas
  Cuando las bajas superan el 2 % de los contactados en una semana
  Entonces se alerta al administrador
```

### HU-20 Plantillas de coordinación nuevas (Must)
Como dueño, quiero plantillas que indiquen la hora límite y la de salida y que permitan confirmar en un solo paso, para que el mensaje sea cierto a cualquier hora en que se lea.

| Plantilla (es_DO, Utilidad) | Uso | Cuerpo (usted) |
|---|---|---|
| `delivery_coordination_first` | T1 | "Tenemos su paquete de {{company_name}} listo para entregar. Envíenos su ubicación antes de las {{cutoff_time}} para confirmar y sale {{delivery_day}} en la ruta de las {{route_time}}. Si la envía más tarde, sale en la siguiente ruta disponible." |
| `delivery_coordination_reminder` | T2 | "Aún no hemos coordinado la entrega de su paquete de {{company_name}}. Envíenos su ubicación antes de las {{cutoff_time}} para confirmar y sale {{delivery_day}} en la ruta de las {{route_time}}." |
| `delivery_coordination_last_notice` | T3 | "Este es nuestro último aviso sobre su paquete de {{company_name}}. Envíenos su ubicación antes de las {{deadline_time}} del {{deadline_date}} para programar la entrega. Después de esa hora no podremos programarla automáticamente." |

- **Encabezado:** "Hola {{customer_name}}, somos Smart Logistic Solution."
- **Botones:** índice 0, "Enviar ubicación para confirmar"; índice 1, "No estaré disponible".
  - Riesgo: el índice 0 tiene 31 caracteres. Si no se admite, se usa "Enviar ubicación".
- **Variables de corte y salida:** con el corte por defecto (0 min), `cutoff_time` y `route_time` tienen el mismo valor. El texto aprobado sigue siendo correcto y no cambia.
  - `cutoff_time` se calcula siempre como la salida menos el corte, de modo que un cambio del corte se refleja solo.
- **Recoordinación (HU-18):** se usa T2 si aún no se envió; si ya se envió, otra plantilla de Utilidad dentro del máximo de 3.

```gherkin
Escenario: Variables correctas
  Cuando se envía T1 a las 09:40 de un día hábil
  Entonces cutoff_time = "11:30 AM", route_time = "11:30 AM" y delivery_day = "hoy"

Escenario: Siempre "hoy" en T1
  Entonces, como no hay aviso de víspera, delivery_day vale "hoy"
  Y ninguna plantilla contiene "mañana"

Escenario: Botones
  Cuando el cliente pulsa el índice 0
  Entonces el bot responde con la solicitud de ubicación (HU-02)
  Cuando pulsa el índice 1
  Entonces se trata como "No estaré disponible" (HU-02)

Escenario: Plantillas retiradas
  Entonces no se envía ninguna "delivery_coordination_route1..4" ni "delivery_coordination_next_day"
  Y si el cliente pulsa tarde "Reprogramar" o "Confirmar y enviar ubicación", el bot responde con la solicitud de ubicación
```

## 6. MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01 a HU-11, HU-14 a HU-16, HU-18 a HU-20 |
| Should | HU-12 |
| Could | HU-13 |
| Won't (esta iteración) | HU-17 y la sección 12; que el cliente elija fecha o ruta; envíos de víspera o nocturnos; capacidad por ruta; evento de salida real; campo de modalidad; mensajes por RECIBIDA; facturas nacionales; números fuera de NANP; IA; chat para operadores; reportes de NPS; mensajes de anulación; ubicación en tiempo real; que el bot gestione las devoluciones |

## 7. Plantillas y variables
| Plantilla | Categoría | Variable | Fuente | Si está vacía |
|---|---|---|---|---|
| T1/T2/T3 | Utilidad | `customer_name` (encabezado) | Primer nombre de CLIENTE | No se envía |
| T1/T2/T3 | Utilidad | `company_name` | EMPRESA (o lista agrupada) | "Smart Logistic Solution" |
| T1/T2 | Utilidad | `cutoff_time` (salida − corte), `route_time`, `delivery_day` | Ruta ofrecida | — |
| T3 | Utilidad | `deadline_time`, `deadline_date` | Vencimiento | — |
| `nps_post_delivery` | Marketing | 3 botones | — | — |
| ~~`route1..4`, `next_day`, `coordinacion_entrega`, `encuesta_nps`~~ | — | Retiradas | — | — |

## 8. Métricas de éxito
**Contacto**
- El 100 % de las órdenes elegibles recibe T1 en 5 minutos o menos desde el disparo, si aún alcanza una ruta del día. Si no, lo recibe en 5 minutos o menos desde las 08:00 del siguiente día hábil.
- 0 T1 enviados después de la salida de su ruta menos el margen de envío.

**Antispam**
- 0 órdenes con más de 3 plantillas.
- 0 celulares con más de 1 plantilla al día.
- **0 plantillas antes de las 08:00, después de las 17:55 o en feriados.**
- 0 mensajes por paso de ruta.

**Rutas y gestión**
- Al menos el 95 % de las órdenes listas sale en su ruta asignada.
- El 0 % de las órdenes necesita una acción manual dentro de su plazo, salvo las que tienen las marcas internas.
- El 100 % de las órdenes vencidas queda marcado en 5 minutos o menos.
- 0 mensajes proactivos después de la marca.
- 0 marcas en órdenes sin T1 aceptado.
- El 100 % de los casos de datos incompletos o de error 131026 queda marcado en 5 minutos o menos.
- El 100 % de los corregidos recibe T1.

**Devoluciones**
- El 100 % de las primeras devoluciones aceptadas recibe 1 recoordinación.
- El 100 % de las segundas queda marcado "Sin coordinación · 2.ª devolución".
- 0 recoordinaciones por devoluciones rechazadas o canceladas.

**Costo y calidad**
- 1,6 plantillas o menos por orden entregada.
- Bajas del 2 % o menos por semana.
- Calidad del número en verde el 100 % de las semanas.
- Se mantienen las métricas técnicas de la v3.1.

**Seguimiento de 4 semanas (sin meta)**
- Entrega en 48 h.
- Respuesta a T1, T2 y T3.
- % de "Sin coordinación" por motivo.
- % de marcas internas y tiempo hasta su corrección (dimensiona S9).
- % de pines recibidos en los últimos 5 minutos antes de la salida, y cuántos de ellos salen de verdad en esa ruta. Sirve para validar el corte de 0 min.
- % de órdenes que entran después de las 17:55.
- Distribución por ruta.
- % de "No estaré disponible" repetido.
- % de pines enviados sin botón.
- D4.

## 9. Fuera de alcance
- La fila Won't y la sección 12.
- Crear o aprobar plantillas en Meta.
- Cambiar el estado de la factura por respuestas del cliente.
- Estados de factura nuevos (D30).
- Gestionar devoluciones desde el bot (D32).
- Avisos al comercio (D33, S9).
- Retención de datos fuera del bot.

## 10. Decisiones del dueño
Al aceptar el modelo base (08/12/2026) quedaron resueltas: el cliente no elige ruta, máximo 3 plantillas, paso de ruta silencioso y plazo de 48 h desde el primer contacto aceptado.

| # | Decisión | Recomendación del PO | Respuesta del dueño (textual) | Estado |
|---|---|---|---|---|
| 1 | Víspera | Enviar la víspera (17:00-20:00) | "si se escribe al cliente antes de la salida de la ruta de la 06, es ... porque su paquete sera entregado a partir de las 6 PM del mismo dia. Ahora bien Si ya pasaron de las 6 PM y se le escribe al cliente, si pasa a la siguiente ruta disponible el siguiente dia." / "Si la orden entra despues de las 6 PM" | Resuelta: sin víspera. Precisada por la decisión 9 |
| 2 | Corte y tiempo mínimo de respuesta | 30/30 min | "Corte: por defecto 30 min antes de la salida, con un campo configurable para los minutos." | **Sustituida por la decisión 9 (v4.3):** corte de 0 min por defecto (sigue siendo configurable); se retira el tiempo mínimo de respuesta |
| 2b | ¿Sábado hábil? | Confirmar | "Sábado y domingo SON hábiles: las rutas operan los 7 días." | Resuelta |
| 2c | Feriados | Calendario configurable | "Feriados: no hábiles, pero configurables por el dueño (pantalla para mantener el calendario)." | Resuelta |
| 3 | Requisito para salir a ruta | Confirmación + pin + almacén | "Enviar la ubicación (pin desde WhatsApp) ES la confirmación. […] Si el cliente envía el pin sin pulsar el botón, también cuenta." | Resuelta (D29) |
| 4 | Retorno y rescate | POR RETORNAR / RETORNADA | "Retorno con estados nuevos (POR RETORNAR/RETORNADA) y el rescate: pasan a PENDIENTES para una etapa posterior. […] No se crean estados nuevos." | Resuelta (D30) |
| 5 | Fallo en la puerta | 1 recoordinación | "Debe volver a almacen (SLS)" / "El mensajero solo lo retornara y ya el sistema contempla un proceso de retorno a SLS de ese paquete." | Resuelta (D32, HU-18) |
| 6 | Plantillas y comunicación | 3 plantillas | Botones "Enviar ubicación para confirmar" / "No estaré disponible"; "Smart Logistic Solution" y "usted" | Resuelta (HU-20, D31) |
| 7 | Costo y canal del retorno | Regla comercial | "PENDIENTE para otra etapa, después de terminar el bot del primer contacto." | Diferida (S3) |
| 8 | Avisos al comercio en `Home_Empresas` | Usar la vista existente | "Si hay posibilidad pero pospondremos eso para otra etapa" / "Verificaremos eso para una segunda etapa" | Diferida (S9); en esta etapa, gestión interna (D33) |
| 9 | **Hora del último mensaje** (aprobación de la v4.2) | Último T1 a las 17:00 (corte 30 + respuesta 30) | "NO. El ultimo mensaje debe salir a las 05:55 PM" / "Aprobado todo lo demás." | **Resuelta (v4.3, D34):** margen de envío de 5 min (último T1 a las 17:55) y corte de 0 min (la orden entra si el pin llega antes de la salida); ambos configurables |

**Decisiones abiertas del dueño: ninguna.**

## 11. Datos que debe confirmar el architect (no bloquean)
1. **Devolución:**
   - si `sp_Factura_Delivery_Devolucion_Revisar` es el único camino del "retorno a SLS";
   - si guarda un motivo. Un "rechazo del cliente" se excluye de la recoordinación.
2. **Recepción 008:** si algún paquete devuelto entra por ASIGNADA → RECIBIDA.
3. **"Completar datos":** si sirve para corregir un celular marcado "Sin WhatsApp" y si reactiva T1. El destino técnico lo define el ADR.
4. **Envío dentro del margen:** que un T1 disparado en los últimos minutos (por ejemplo, a las 17:54) pueda enviarse antes de las 17:55; si no puede, pasa al día siguiente.
5. **Meta:**
   - el límite del botón de 31 caracteres;
   - las variables de hora y día;
   - la tarifa vigente en República Dominicana;
   - la ubicación en tiempo real.

**Preguntas de negocio que no bloquean:**
- ¿Las salidas son las mismas los 7 días?
- ¿Hay un tope de entregas por mensajero y ruta?
- P6: ¿qué se hace con la traza pasados 90 días?

**Riesgo `[Probable]`:** con el corte en 0 min, una orden confirmada a las 17:59 queda asignada a R4. Si operaciones no puede cargarla, se generará la alerta "promesa incumplida". Mitigación: subir el corte (sección 4, punto 5) y seguirlo con la métrica de pines de último minuto (sección 8).

## 12. Pendientes (siguiente etapa)
Se abordan después de terminar el bot del primer contacto.

| # | Pendiente | Origen |
|---|---|---|
| S1 | Estados POR RETORNAR / RETORNADA y retorno al comercio | Decisión 4 |
| S2 | Rescate automático de órdenes vencidas | Decisión 4 |
| S3 | Costo, transporte y canal del retorno | Decisión 7 |
| S4 | Avisos al comercio ligados al retorno | Decisión 7 |
| S5 | Destino final de las órdenes en gestión manual ("Sin coordinación", "Datos incompletos", "Sin WhatsApp") | Decisiones 4, 5 y 8 |
| S6 | T3 con mención al retorno | Decisión 4 |
| S7 | "Disponible a partir del día…" si "No estaré disponible" repetido supera el 10 % | Análisis M12 |
| S8 | Capacidad por ruta y evento de salida real | Análisis RO1, RO8 |
| S9 | Avisos al comercio en `Home_Empresas` por "datos incompletos" y "sin WhatsApp", con posible plazo de corrección. Según el dueño es viable ("Si hay posibilidad"); se verifica en la segunda etapa | Decisión 8 |

---
Spec v4.3 APROBADA por el dueño el 08/12/2026.
