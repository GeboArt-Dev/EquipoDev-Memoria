---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: t1-con-si-o-no-y-pregunta-de-forma-de-pago
estado: aprobada
fecha: 2026-12-10
aprobacion: "APROBADA por el dueño el 10/12/2026 con D1-D2 y P1-P10 resueltas (T2, T3, mensajes libres y recoordinación pasan a Sí/No; se mantiene la cadencia vigente; textos aprobados: 'Excelente. Procesa todo')"
---

# Spec - T1 con Sí o No y pregunta de forma de pago

**Estado: APROBADA (10/12/2026).** Todos los textos están aprobados y no queda ninguna decisión abierta.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp (v4.3)]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Ventana de pruebas e Historial en todas las consultas|Spec - Ventana de pruebas e Historial]]

Pedido del dueño (10/12/2026, textual): "Entonces cambiemos el mensaje para condicionarlo con botones Si o No. [...] El mensaje de confirmación cambiarlo a: [...] Para evitar enviar el mensaje con las cuentas bancarias y evitar roce con los clientes y que no crean que le estamos cobrando, si la factura no está paga: [...]".

## 1. Objetivo
Meta no permite el botón "enviar ubicación" dentro de una plantilla, y hoy los mensajes de coordinación piden la ubicación de forma directa. Además, las cuentas bancarias llegan a todo cliente que no pagó, y algunos lo leen como un cobro.
Esta iteración hace que todos los mensajes de coordinación (T1, T2, T3, sus equivalentes libres y la recoordinación) pregunten si el cliente puede recibir en el horario de la ruta (Sí o No), cambia el texto de confirmación y pregunta la forma de pago antes de enviar las cuentas. Beneficiarios: clientes finales, despacho y mensajeros.

## 2. Contexto verificado
- `[Seguro]` Hoy T1 (`delivery_coordination_first`, Utilidad, es_DO) tiene el encabezado "Hola {{customer_name}}, somos Smart Logistic Solution." y 2 botones de respuesta rápida: "Enviar ubicación para confirmar" y "No estaré disponible" (spec v4.3, HU-20). `customer_name` es el primer nombre del CLIENTE y `company_name` es la EMPRESA (comercio).
- `[Seguro]` Textos aprobados vigentes (spec v4.3, HU-20), con los mismos 2 botones:
  - T2 `delivery_coordination_reminder`: "Aún no hemos coordinado la entrega de su paquete de {{company_name}}. Envíenos su ubicación antes de las {{cutoff_time}} para confirmar y sale {{delivery_day}} en la ruta de las {{route_time}}." Sin encabezado.
  - T3 `delivery_coordination_last_notice`: "Este es nuestro último aviso sobre su paquete de {{company_name}}. Envíenos su ubicación antes de las {{deadline_time}} del {{deadline_date}} para programar la entrega. Después de esa hora no podremos programarla automáticamente."
- `[Seguro]` Mensajes libres vigentes (dentro de la ventana de 24 h):
  - B6: "Buenos días, {cliente}. ¿Podemos entregarle hoy su paquete de {empresa}? Envíenos su ubicación antes de las {corte} y sale en la ruta de las {salida}.", con el menú "Enviar ubicación" / "No estaré disponible" / "Pedir ayuda". Sustituye a T2/T3 si la ventana está abierta.
  - B7: "Solo falta su ubicación para que su paquete salga en la ruta de las {salida}. Envíela antes de las {corte}." (solicitud de ubicación). Es el aviso libre a quien respondió sin pin: 1 por ruta, 45 min antes de su corte, como máximo 2 por día.
  - B11 (recoordinación tras devolución): "No pudimos entregar su paquete de {empresa}. Si desea recibirlo, envíenos de nuevo su ubicación para confirmar y sale en la primera ruta disponible." (solicitud de ubicación). Con la ventana cerrada se usa una plantilla de Utilidad dentro del máximo de 3.
- `[Seguro]` La solicitud de ubicación (botón con el pin) solo se puede enviar como mensaje libre dentro de la ventana de 24 h. Pulsar un botón de la plantilla abre esa ventana.
- `[Seguro]` Al pulsar el botón 0, el bot envía B2: "Comparta la ubicación donde va a recibir su paquete. Puede enviar su ubicación actual o elegir otro punto en el mapa." El pin es la confirmación (D29); pulsar un botón no confirma por sí solo.
- `[Seguro]` Al pulsar "No estaré disponible", la orden pasa a `NO_DISPONIBLE_HOY` y el bot responde B5 ("Le escribiremos mañana a partir de las 08:00 AM...").
- `[Seguro]` Rutas y salidas: R1 11:30 AM, R2 1:30 PM, R3 3:30 PM, R4 6:00 PM. La ruta que ofrece una plantilla es la primera cuya salida menos el margen (5 min) aún no pasó. Sin respuesta, el paso a la ruta siguiente es silencioso (0 mensajes).
- `[Seguro]` Tras un pin válido el bot responde B3 (orden `LISTA_PARA_RUTA`, con la hora de la ruta) o B4 (paquete aún en DESPACHADA). B12 (orden sin coordinación) no cambia.
- `[Seguro]` Tras B3 o B4 el bot envía B14 (formas de pago con cuentas bancarias) si la factura no está pagada. Regla de pagada vigente: TOTAL y PAGO presentes y TOTAL <= PAGO. Si PAGO está vacío o es parcial, la factura cuenta como no pagada. Se envía una vez por orden o por grupo y respeta el interruptor del mensaje de pago.
- `[Seguro]` Los comprobantes solo se guardan si la orden ya recibió B14 (Spec Formas de pago, HU-07).
- `[Seguro]` Los mensajes libres con botones admiten como máximo 3 botones de 20 caracteres o menos.
- `[Probable]` Los botones de respuesta rápida de una plantilla admiten como máximo 25 caracteres. "Sí" y "No" cumplen.
- `[Probable]` Un mensaje de lista (dentro de la ventana) admite hasta 10 opciones de 24 caracteres o menos.

### 2.1 Rangos con la configuración actual (salida + 3 h)
| Ruta | Rango |
|---|---|
| R1 | 11:30 AM a 2:30 PM |
| R2 | 1:30 PM a 4:30 PM |
| R3 | 3:30 PM a 6:30 PM |
| R4 | 6:00 PM a 9:00 PM |

`[Seguro]` El dueño confirmó (10/12/2026) que la empresa entrega hasta las 9:00 PM: el rango de R4 es válido y la duración por defecto es 3 h.

### 2.2 Cadencia (v4.3, se mantiene sin cambios por decisión del dueño)
- **Día 1:** T1 al estar lista la orden (por ejemplo, lunes 09:40, ofreciendo R1). Sin respuesta, la orden pasa en silencio a R2, R3 y R4 sin más mensajes ese día.
- **Día 2:** T2 entre 8:00 y 8:05, ofreciendo R1 de ese día.
- **Día 3 (día del vencimiento):** T3 entre 8:00 y 8:05, ofreciendo R1 y avisando del vencimiento (por ejemplo, "antes de las 11:30 AM del miércoles").
- **Vencimiento:** 48 h después de T1, redondeado al siguiente corte. La orden pasa a "Sin coordinación".
- **Reglas:** como máximo 1 plantilla por celular al día, al menos 12 h entre 2 plantillas de la misma orden y como máximo 3 plantillas por orden.
- **Ventana abierta:** quien ya respondió recibe el mensaje libre equivalente en lugar de T2 o T3, y además hasta 2 avisos libres al día (45 min antes del corte de cada ruta).

## 3. Textos (todos aprobados por el dueño el 10/12/2026)

### 3.1 T1 nueva (plantilla Utilidad, es_DO, requiere aprobación nueva de Meta)
```text
Hola {{customer_name}}
Tenemos un paquete de {{company_name}} listo para entregar. ¿Estarás disponible para recibirlo entre las {{rango_inicio}} y las {{rango_fin}}?
```
- Botones de respuesta rápida: índice 0 "Sí"; índice 1 "No".
- `customer_name` = primer nombre del cliente y `company_name` = comercio (EMPRESA o lista agrupada), igual que hoy (D1). Ejemplo: "Hola Kelvin / Tenemos un paquete de MANDADOS SLS listo para entregar...".
- `rango_inicio` = salida de la ruta ofrecida; `rango_fin` = salida + duración del rango (3 h por defecto).
- Es una plantilla nueva (D2). El nombre técnico lo define el architect. Mientras Meta no la apruebe, el bot sigue enviando la T1 actual; el cambio ocurre solo cuando la nueva está aprobada.

### 3.1b T2 nueva, recordatorio (plantilla Utilidad, es_DO; texto aprobado, P10)
```text
Hola {{customer_name}}
Aún no hemos coordinado la entrega de tu paquete de {{company_name}}. ¿Estarás disponible para recibirlo hoy entre las {{rango_inicio}} y las {{rango_fin}}?
```
- Botones de respuesta rápida: índice 0 "Sí"; índice 1 "No".
- Sale la mañana del día siguiente a T1 (8:00-8:05) y ofrece R1 de ese día, por eso dice "hoy".
- Plantilla nueva que requiere aprobación de Meta. Mientras no se apruebe, sale la T2 actual.

### 3.1c T3 nueva, último aviso (plantilla Utilidad, es_DO; texto aprobado, P10)
```text
Hola {{customer_name}}
Este es nuestro último aviso sobre tu paquete de {{company_name}}. ¿Estarás disponible para recibirlo hoy entre las {{rango_inicio}} y las {{rango_fin}}? Si no coordinamos la entrega antes de las {{deadline_time}} del {{deadline_date}}, no podremos programarla automáticamente.
```
- Botones de respuesta rápida: índice 0 "Sí"; índice 1 "No".
- Sale la mañana del día del vencimiento (8:00-8:05) y ofrece R1 de ese día. `deadline_time` y `deadline_date` = vencimiento del plazo de 48 h, como hoy.
- Plantilla nueva que requiere aprobación de Meta. Mientras no se apruebe, sale la T3 actual.

### 3.2 Respuesta a "No" (mensaje libre con lista de opciones)
```text
Entendido. Estas son las próximas rutas disponibles:
```
Seguido de una opción por cada rango disponible y "Otro día" (HU-03).

### 3.3 Confirmación tras el pin (texto literal del dueño; reemplaza a B3 y B4)
```text
📦✅ ¡Gracias por la información!

Uno de nuestros mensajeros se estará comunicando con usted dentro de nuestro horario de servicio para coordinar y realizar la entrega de su pedido. 🚚

📱 Por favor, manténgase atento(a) a las llamadas o mensajes en el número registrado, ya que será nuestro principal medio de contacto.

🙏 ¡Gracias por su confianza y preferencia!✨
```

### 3.4 Pregunta de forma de pago (texto literal del dueño)
```text
Notamos que tu orden es para *pagar al recibir*. ¿Cómo vas a pagar?
```
- Botones: "Efectivo" y "Transferencia".

### 3.5 Respuesta a "Efectivo" (aprobada por el dueño tal como está)
```text
💵 ¡Perfecto! Ten el efectivo listo al recibir tu pedido. Mantente atento(a) a tu teléfono: el mensajero te contactará para coordinar la entrega. 🚚
```

### 3.6 Respuesta a "Transferencia"
El mensaje vigente de formas de pago con las cuentas bancarias (B14, Spec Formas de pago 3.1), sin cambios.

### 3.7 Mensajes libres con Sí / No (textos aprobados, P10)
Son mensajes libres con botones de respuesta "Sí" / "No" (no requieren aprobación de Meta) y solo salen con la ventana de 24 h abierta.

| Sustituye a | Uso | Texto |
|---|---|---|
| B6 | En lugar de T2 con la ventana abierta | "Hola {cliente}. Aún no hemos coordinado la entrega de tu paquete de {empresa}. ¿Estarás disponible para recibirlo hoy entre las {rango_inicio} y las {rango_fin}?" |
| B6 (último aviso) | En lugar de T3 con la ventana abierta | "Hola {cliente}. Este es nuestro último aviso sobre tu paquete de {empresa}. ¿Estarás disponible para recibirlo hoy entre las {rango_inicio} y las {rango_fin}? Si no coordinamos la entrega antes de las {deadline_time} del {deadline_date}, no podremos programarla automáticamente." |
| B7 | Aviso a quien respondió sin enviar el pin | "Aún falta coordinar tu paquete de {empresa}. ¿Estarás disponible para recibirlo hoy entre las {rango_inicio} y las {rango_fin}?" |
| B11 | Recoordinación tras devolución | "No pudimos entregar tu paquete de {empresa}. ¿Estarás disponible para recibirlo entre las {rango_inicio} y las {rango_fin}?" |

- El pie "Responde BAJA si no deseas recibir más mensajes" se mantiene en los 4.
- Con la ventana cerrada, la recoordinación sigue usando una plantilla (T2 nueva si aún no se envió) dentro del máximo de 3, igual que hoy.

## 4. Historias de usuario y criterios de aceptación

### HU-01 Primer mensaje con pregunta Sí o No (Must)
Como despachador, quiero que el primer mensaje pregunte si el cliente puede recibir en el horario de la ruta, para que responda con un toque y sin que la plantilla dependa del botón de ubicación.

```gherkin
Escenario: Envío con ruta de hoy
  Dado la plantilla nueva APROBADA en Meta
  Y una factura con CLIENTE "Kelvin Gómez" y EMPRESA "MANDADOS SLS" elegible para T1 a las 09:40 de un día hábil
  Cuando el bot envía T1
  Entonces usa la plantilla nueva (3.1) con customer_name "Kelvin", company_name "MANDADOS SLS", rango_inicio "11:30 AM" y rango_fin "2:30 PM"
  Y lleva 2 botones: "Sí" (índice 0) y "No" (índice 1)
  Y el resto de reglas de T1 no cambia (horario 08:00-17:55, máximo 3 plantillas, 1 plantilla por celular al día, plazo de 48 h)

Escenario: Rango de la última ruta
  Cuando T1 se envía a las 17:50
  Entonces rango_inicio = "6:00 PM" y rango_fin = "9:00 PM"

Escenario: Orden agrupada
  Dado 2 órdenes del mismo celular agrupadas
  Entonces company_name vale "Tienda X y Tienda Y" (o "2 comercios"), igual que hoy

Escenario: Plantilla nueva aún sin aprobar (D2)
  Dado que la plantilla nueva no está APROBADA en Meta (pendiente, rechazada o en pausa)
  Entonces el bot envía la T1 actual y la orden sigue el flujo actual
  Y 0 órdenes reciben la plantilla nueva

Escenario: Cambio al aprobarse (D2)
  Cuando la plantilla nueva pasa a APROBADA
  Entonces todo T1 que se envía desde ese momento usa la plantilla nueva
  Y las órdenes que ya recibieron la T1 actual no reciben otro T1
```

### HU-01b Recordatorio (T2) y último aviso (T3) con Sí o No (Must)
Como despachador, quiero que el recordatorio y el último aviso también pregunten Sí o No con el rango de la ruta, para que el cliente responda igual en las 3 plantillas.

```gherkin
Escenario: T2 el día siguiente
  Dado la T2 nueva APROBADA en Meta
  Y una orden con T1 aceptado el lunes a las 09:40 y sin respuesta
  Cuando el martes entre 8:00 y 8:05 se envía T2
  Entonces usa 3.1b con customer_name, company_name, rango_inicio "11:30 AM" y rango_fin "2:30 PM"
  Y lleva 2 botones: "Sí" (índice 0) y "No" (índice 1)

Escenario: T3 el día del vencimiento
  Dado la T3 nueva APROBADA en Meta y el vencimiento el miércoles a las 11:30
  Cuando el miércoles entre 8:00 y 8:05 se envía T3
  Entonces usa 3.1c con rango_inicio "11:30 AM", rango_fin "2:30 PM", deadline_time "11:30 AM" y deadline_date "miércoles {dd/mm}"
  Y lleva 2 botones: "Sí" (índice 0) y "No" (índice 1)

Escenario: Mismo comportamiento que T1
  Cuando el cliente pulsa "Sí" o "No" en T2 o T3
  Entonces el bot responde igual que en T1 (HU-02 y HU-03)

Escenario: "Otro día" tras T3
  Dado que el cliente pulsa "No" en T3 y elige "Otro día"
  Entonces se aplica el flujo de "No estaré disponible" y el vencimiento de 48 h no cambia (HU-16 de la v4.3)

Escenario: Plantillas nuevas aún sin aprobar
  Dado que la T2 o la T3 nueva no está APROBADA en Meta
  Entonces se envía la T2 o la T3 actual y sus botones funcionan como hoy
  Y la aprobación de cada plantilla es independiente: una T2 nueva aprobada se usa aunque la T3 nueva siga pendiente

Escenario: La cadencia no cambia
  Entonces los horarios de T2 y T3, la separación mínima de 12 h, 1 plantilla por celular al día, el máximo de 3 plantillas, la parada por falta de entrega y el plazo de 48 h siguen como en la v4.3
```

### HU-01c Mensajes libres y recoordinación con Sí o No (Must)
Como despachador, quiero que los mensajes libres que sustituyen a T2 y T3, el aviso a quien respondió sin pin y la recoordinación tras una devolución también pregunten Sí o No, para que el cliente vea siempre la misma pregunta.

```gherkin
Escenario: En lugar de T2 o T3 con la ventana abierta
  Dado una orden cuya ventana de 24 h está abierta cuando le toca T2 o T3
  Entonces se envía el mensaje libre equivalente de 3.7 con los botones "Sí" y "No" (sin plantilla), en el mismo horario
  Y cuenta igual que hoy en el tope de 7 mensajes proactivos y no en el de 3 plantillas

Escenario: Aviso a quien respondió sin pin
  Dado una orden en "EN_CONVERSACION" sin pin
  Cuando le toca el aviso libre de una ruta (45 min antes de su corte)
  Entonces recibe el texto de 3.7 (sustituye a B7) con "Sí" y "No" y el rango de esa ruta
  Y se mantienen los límites vigentes: 1 por ruta y como máximo 2 por día

Escenario: Recoordinación tras devolución con la ventana abierta
  Dado una primera devolución aceptada y la ventana de 24 h abierta
  Entonces el cliente recibe el texto de 3.7 (sustituye a B11) con "Sí" y "No" y el rango de la primera ruta disponible

Escenario: Recoordinación con la ventana cerrada
  Entonces se usa la T2 nueva si aún no se envió (o la T2 actual si la nueva no está aprobada), dentro del máximo de 3 plantillas, como hoy

Escenario: Respuestas
  Cuando el cliente pulsa "Sí" o "No" en cualquiera de estos mensajes
  Entonces el bot responde igual que en T1 (HU-02 y HU-03)

Escenario: Formato
  Entonces cada botón tiene 20 caracteres o menos y el cuerpo 1.024 o menos
```

### HU-02 "Sí": el bot pide la ubicación (Must)
Como cliente, quiero que al pulsar "Sí" me llegue el botón para enviar mi ubicación, para confirmar en un paso.

```gherkin
Escenario: Pulsa Sí a tiempo
  Cuando el cliente pulsa "Sí" en T1, T2, T3 o un mensaje libre de 3.7 antes de la salida menos el margen de la ruta ofrecida
  Entonces en 1 minuto o menos el bot envía la solicitud de ubicación B2 (sin cambios)
  Y la orden pasa a "EN_CONVERSACION"
  Y pulsar "Sí" no confirma la entrega; la confirmación sigue siendo el pin

Escenario: Pin después de la salida de la ruta ofrecida
  Dado que el cliente pulsó "Sí" a tiempo para R1
  Cuando envía el pin a las 11:45
  Entonces la orden se asigna a R2 (regla vigente de primera ruta disponible) y recibe la confirmación (3.3)

Escenario: Pulsa Sí cuando la ruta ofrecida ya salió y quedan rutas hoy
  Dado que el mensaje ofreció R1 y el cliente pulsa "Sí" a las 12:10
  Entonces el bot no envía B2 y responde con la lista de HU-03: "1:30 PM a 4:30 PM", "3:30 PM a 6:30 PM", "6:00 PM a 9:00 PM" y "Otro día"

Escenario: Pulsa Sí cuando ya no quedan rutas hoy
  Dado que el mensaje ofreció R1 y el cliente pulsa "Sí" a las 19:00 (o al día siguiente)
  Entonces el bot responde con los 4 rangos del siguiente día hábil, con su día, y "Otro día" (HU-03)

Escenario: Historial
  Entonces el Historial registra "Respondió Sí" y, si la ruta ya había salido, "Ruta ofrecida ya salió: se mostraron rangos"
```

### HU-03 "No": el cliente elige un rango de las siguientes rutas (Must)
Como cliente, quiero ver y elegir los horarios de las siguientes rutas cuando no puedo en el ofrecido, para recibir cuando me conviene.

Decisión P1: el cliente elige un rango (o "Otro día") y la orden respeta el rango elegido. Sustituye, solo para este caso, la regla de la v4.3 "el cliente no elige ruta".

```gherkin
Escenario: Quedan rutas hoy
  Dado que el mensaje ofreció R1 y son las 10:00
  Cuando el cliente pulsa "No"
  Entonces en 1 minuto o menos el bot envía 3.2 con las opciones "1:30 PM a 4:30 PM", "3:30 PM a 6:30 PM", "6:00 PM a 9:00 PM" y "Otro día"
  Y no se muestra ninguna ruta cuya salida menos el margen ya pasó

Escenario: No quedan rutas hoy
  Dado que el mensaje ofreció R4
  Cuando el cliente pulsa "No" a las 17:58
  Entonces las opciones son los 4 rangos del siguiente día hábil con su día (por ejemplo "Jue 11/12 11:30 AM-2:30 PM") y "Otro día"
  Y cada opción tiene 24 caracteres o menos

Escenario: Elige un rango
  Cuando el cliente elige "3:30 PM a 6:30 PM"
  Entonces el bot envía la solicitud de ubicación B2
  Y si el pin llega antes de las 3:30 PM, la orden queda en R3 aunque R2 tenga corte abierto
  Y si el pin llega a las 3:30 PM o después, se asigna la primera ruta disponible

Escenario: Elige "Otro día"
  Entonces se aplica el flujo vigente de "No estaré disponible": la orden pasa a "NO_DISPONIBLE_HOY" y el bot responde B5

Escenario: No elige nada
  Entonces la orden sigue en "EN_CONVERSACION" y aplican los avisos y la cadencia vigentes (HU-15 de la v4.3)
  Y si envía un pin sin elegir, se asigna la primera ruta disponible

Escenario: Historial
  Entonces el Historial registra "Respondió No" y, si elige, "Eligió rango: <rango>"
```

### HU-04 Nueva confirmación tras la ubicación (Must)
Como cliente, quiero un mensaje claro tras enviar mi ubicación, para saber que el mensajero me contactará.

```gherkin
Escenario: Pin válido con el paquete en el almacén
  Cuando el cliente envía un pin válido y la orden queda "LISTA_PARA_RUTA"
  Entonces en 1 minuto o menos el bot envía el texto 3.3 en lugar de B3
  Y la ruta asignada se sigue registrando en el Historial y en "Listas por ruta"

Escenario: Pin válido con el paquete en DESPACHADA
  Entonces el bot envía el texto 3.3 en lugar de B4

Escenario: Formato
  Entonces el texto llega con los mismos saltos de línea y emojis de 3.3, sin caracteres dañados

Escenario: Sin cambios
  Entonces B12, B4b, B10 y la respuesta a "Misma ubicación" (B13) siguen su regla vigente, salvo que B13 confirme con 3.3 donde hoy confirma con B3
```

### HU-05 Pregunta de forma de pago en lugar de las cuentas automáticas (Must)
Como dueño, quiero preguntar cómo pagará el cliente antes de enviar las cuentas, para no dar la impresión de que le estamos cobrando.

```gherkin
Escenario: Factura no pagada
  Dado una factura con TOTAL > PAGO o con PAGO vacío
  Cuando el cliente envía un pin válido
  Entonces el bot envía 3.3 y, después de que Meta lo acepte, la pregunta 3.4 con los botones "Efectivo" y "Transferencia"
  Y no envía las cuentas bancarias (B14) en ese momento

Escenario: Factura pagada
  Dado TOTAL <= PAGO
  Entonces el bot envía 3.3 y 0 preguntas de pago y 0 mensajes con cuentas

Escenario: Una vez por orden o grupo
  Cuando el cliente envía otro pin o Meta repite el webhook
  Entonces se envía como máximo 1 pregunta de pago por orden (y 1 por grupo del mismo envío)

Escenario: Interruptor
  Dado el mensaje de pago desactivado en Opciones > Bot WhatsApp
  Entonces no se envía la pregunta ni las cuentas

Escenario: El cliente no responde
  Entonces el bot no reenvía la pregunta ni envía las cuentas
  Y la orden, su ruta y el cobro al entregar no cambian

Escenario: No cuenta como mensaje proactivo
  Entonces la pregunta y sus respuestas no suman al máximo de 3 plantillas ni al de 7 mensajes proactivos
```

### HU-06 Respuestas a "Efectivo" y "Transferencia" (Must)
Como cliente, quiero recibir solo la información de la forma de pago que elegí, para tener claro qué hacer.

```gherkin
Escenario: Efectivo
  Cuando el cliente pulsa "Efectivo"
  Entonces en 1 minuto o menos el bot envía 3.5 y 0 mensajes con cuentas
  Y el Historial registra "Forma de pago elegida: Efectivo"

Escenario: Transferencia
  Cuando el cliente pulsa "Transferencia"
  Entonces en 1 minuto o menos el bot envía el mensaje de cuentas (B14) vigente
  Y el Historial registra "Forma de pago elegida: Transferencia" y "Formas de pago enviadas"
  Y desde ese momento los comprobantes se reciben y guardan con las reglas vigentes

Escenario: Cambia de opción
  Dado que el cliente pulsó "Efectivo"
  Cuando después pulsa "Transferencia"
  Entonces recibe B14 (como máximo 1 vez por orden) y el Historial registra el cambio
  Y cada botón produce como máximo 1 respuesta por orden

Escenario: Comprobante sin haber pedido transferencia
  Dado un cliente que eligió "Efectivo" o no respondió
  Cuando envía una imagen o un PDF
  Entonces se comporta como hoy cuando no hubo B14 (Historial y menú B1, sin guardar el archivo)
```

### HU-07 Transición y botones antiguos (Must)
Como despachador, quiero que los clientes que recibieron los mensajes anteriores puedan seguir respondiendo, para no perder órdenes durante el cambio.

```gherkin
Escenario: Botones de los mensajes anteriores
  Cuando un cliente pulsa "Enviar ubicación para confirmar" o "No estaré disponible" de una T1, T2 o T3 anterior, o un botón del menú B6 anterior
  Entonces el bot responde como hoy (B2, B5 o M9)

Escenario: Orden que mezcla plantillas
  Dado una orden que recibió la T1 actual y, ya aprobada la T2 nueva, recibe la T2 nueva
  Entonces cada botón responde según el mensaje del que viene, y el máximo de 3 plantillas por orden no cambia
```

### HU-08 Duración del rango configurable (Should)
Como administrador del bot, quiero fijar la duración del rango, para ajustar la promesa de horario sin una nueva versión.

```gherkin
Escenario: Valor por defecto
  Entonces la duración es 180 minutos

Escenario: Cambio
  Cuando un administrador la cambia a 120 minutos en Opciones > Bot WhatsApp
  Entonces el siguiente mensaje de coordinación que ofrece R1 muestra "11:30 AM" y "1:30 PM"
  Y el cambio queda en el historial de cambios con usuario y fecha

Escenario: Validación
  Cuando intenta guardar un valor que no es un entero entre 30 y 360
  Entonces no se guarda y se muestra el error
```

### HU-09 Textos editables (Could)
Como administrador del bot, quiero editar la pregunta de pago y la respuesta a "Efectivo", para ajustar el tono sin una nueva versión.
```gherkin
Escenario: Editar
  Cuando un administrador cambia uno de los dos textos y guarda
  Entonces el siguiente envío usa el texto nuevo, con las mismas reglas de validación e historial que el texto de pago vigente
```

### HU-10 Novedades y versión (Must)
- Entradas para `Notas_Version.js` con `para: ["Interno"]`:
  - "Nuevo: los mensajes de coordinación preguntan al cliente si puede recibir en el horario de la ruta (Sí/No). Dónde: Bot WhatsApp."
  - "Nuevo: si el cliente responde No, el bot le muestra los horarios de las siguientes rutas. Dónde: Bot WhatsApp."
  - "Mejorado: nuevo mensaje de confirmación al recibir la ubicación del cliente. Dónde: Bot WhatsApp."
  - "Mejorado: las cuentas bancarias solo se envían si el cliente elige pagar por transferencia. Dónde: Bot WhatsApp."
- Se cambia la clave de `NOVEDADES` y se actualizan el README y los tests de novedades según las reglas del proyecto.

## 5. Prioridad MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01, HU-01b, HU-01c, HU-02 a HU-07, HU-10 |
| Should | HU-08 |
| Could | HU-09 |
| Won't (esta iteración) | Cadencia por rutas del mismo día (T2 en una ruta intermedia y T3 en R4; propuesta HU-11 descartada por el dueño el 10/12/2026: se mantiene la cadencia vigente); más de 3 plantillas por orden; botón de ubicación dentro de la plantilla (Meta no lo permite); recordatorio de la pregunta de pago; mostrar montos; marcar la factura como pagada por la respuesta del cliente; aviso al mensajero de la forma de pago elegida fuera del Historial |

## 6. Fuera de alcance
- Crear o aprobar las plantillas en Meta (lo hace el dueño).
- Cambiar rutas, margen, corte, la cadencia T1-T3, la separación de 12 h, 1 plantilla por celular al día, el plazo de 48 h o el máximo de 3 plantillas.
- Cambiar el estado o los montos de la factura por las respuestas del cliente.
- Cambiar el texto de B14, el acuse del comprobante o la regla de factura pagada.
- Mostrar el día en el texto de T1: en producción T1 siempre ofrece una ruta de hoy. En la ventana de pruebas el texto saldrá sin el día.

## 7. Métricas de éxito
- 0 T1, T2 o T3 nuevas antes de su aprobación en Meta, y el 100 % de las enviadas después de la aprobación usa la plantilla nueva con el rango correcto (revisión del Historial, 2 semanas).
- El 100 % de los mensajes libres de coordinación (3.7) lleva los botones "Sí" y "No".
- El 100 % de los "Sí" a tiempo recibe la solicitud de ubicación en 1 minuto o menos, y el 100 % de los "Sí" tardíos recibe los rangos en vez de B2.
- El 100 % de los "No" recibe los rangos en 1 minuto o menos, con 0 rutas ya cerradas.
- El 100 % de las órdenes con rango elegido y pin antes de su salida queda en la ruta elegida.
- 0 mensajes con cuentas bancarias a clientes que no pulsaron "Transferencia".
- 0 preguntas de pago a facturas pagadas; 0 órdenes con más de 1 pregunta de pago.
- 0 órdenes con más de 3 plantillas; 0 celulares con más de 1 plantilla al día.
- Seguimiento de 4 semanas, comparado con las 4 semanas anteriores (sin meta):
  - % de respuesta a T1, T2 y T3;
  - % de pines recibidos tras cada mensaje;
  - reparto Efectivo / Transferencia / sin respuesta;
  - % de órdenes con comprobante.

## 8. Decisiones del dueño (10/12/2026)
| # | Decisión |
|---|---|
| D1 | "Hola [EL NOMBRE DE LA EMPRESA]" fue un error: el saludo lleva el nombre del cliente y después el del comercio, igual que hoy ("Hola Kelvin ... un paquete de MANDADOS SLS"). |
| D2 | La T1 nueva es una plantilla nueva que requiere aprobación de Meta. Mientras tanto el bot usa la plantilla actual y el cambio ocurre solo cuando la nueva esté aprobada. |
| P1 | Con "No", el cliente elige un rango (más "Otro día") y la orden respeta el rango elegido. |
| P2 | T2 y T3 también pasan a Sí/No en este mismo cambio, con el mismo comportamiento que T1. Cada una es una plantilla nueva que requiere aprobación de Meta; hasta entonces salen las actuales. |
| P2b | Los mensajes libres que sustituyen a T2/T3 (B6), el aviso a quien respondió sin pin (B7) y la recoordinación tras devolución (B11) también siguen el flujo Sí/No (HU-01c). |
| P3 | La nueva confirmación reemplaza a B3 y a B4. |
| P4 | Se mantienen los textos literales (mezcla de "tú" y "usted"). |
| P5 | Se aprueba la respuesta a "Efectivo" tal como está (3.5). Si el cliente no responde, no se reenvía la pregunta de pago. |
| P6-P9 | Se mantiene la cadencia vigente: T2 el día siguiente, T3 el día del vencimiento, 12 h de separación, 1 plantilla por celular al día y máximo 3 por orden. La cadencia por rutas del mismo día pasa a Won't. La T3 conserva la frase del vencimiento de 48 h. |
| P10 | Textos de T2 (3.1b), T3 (3.1c) y mensajes libres (3.7) aprobados tal como están. Textual: "Excelente. Procesa todo". |
| R4 | La empresa entrega hasta las 9:00 PM: el rango de R4 (6:00 a 9:00 PM) es válido; duración por defecto 3 h. |

**Decisiones abiertas del dueño: ninguna.**

---
Spec APROBADA por el dueño el 10/12/2026.
