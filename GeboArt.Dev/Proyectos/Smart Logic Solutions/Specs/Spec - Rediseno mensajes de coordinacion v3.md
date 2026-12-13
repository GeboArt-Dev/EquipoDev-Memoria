---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: rediseno-mensajes-de-coordinacion-v3
estado: propuesta
fecha: 2026-12-13
---

# Spec - Rediseño de los mensajes de coordinación (v3)

**Estado: PROPUESTA (13/12/2026).** Pendiente de aprobación del dueño. Rev. 2 (13/12/2026): el dueño decidió P-05, P-07 y P-14 (ver §9.1).

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - T1 con Si o No y pregunta de forma de pago|Spec - T1 con Si o No y pregunta de forma de pago]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago|ADR 009]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 010 - Delivery Iniciar viaje y WhatsApp|ADR 010]]

Origen: prueba en vivo del 12/12/2026 (7:42 a 7:45 PM) y decisiones del dueño del 13/12/2026.

## 1. Objetivo
En la prueba en vivo, el cliente recibió 7 mensajes con problemas:
- el primero no decía qué día era la entrega;
- el pie "Responde BAJA..." se repitió en cada mensaje;
- se habló del mensajero y del pago antes de que el paquete saliera;
- llegó un aviso de almacén que no aportaba nada.

Esta iteración deja un mensaje inicial con el día, un agradecimiento corto al recibir la ubicación y un único aviso "en ruta" que da el nombre del mensajero y hace la pregunta de pago. Beneficiarios: el cliente final (menos mensajes y más claros), despacho y mensajeros (el pago se acuerda cuando la orden ya va en camino).

## 2. Contexto verificado

### 2.1 Conversación real (12/12/2026, 7:42 a 7:45 PM)
| # | Emisor | Mensaje | Código actual |
|---|---|---|---|
| 1 | Bot (plantilla) | "Hola Alejandro, somos Smart Logistic Solution 👋🚚 Tenemos un paquete de MANDADOS SLS listo para entregar. 🕒 ¿Estarás disponible para recibirlo entre las 11:30 AM y las 2:30 PM? 👇 Toca una opción para responder." [Sí] [No] | T1 v2 |
| 2 | Cliente → Bot | No → "Entendido. Estas son las próximas rutas disponibles:" (lista "Ver horarios", opción "3:30 PM a 6:30 PM") + pie BAJA | B17 |
| 3 | Bot | Solicitud de ubicación + pie BAJA; el cliente envía el pin | B2 |
| 4 | Bot | "📦✅ ¡Gracias por la información! Uno de nuestros mensajeros se estará comunicando con usted…" | B16 |
| 5 | Bot | "Notamos que tu orden es para pagar al recibir. ¿Cómo vas a pagar?" [Efectivo] [Transferencia] + pie BAJA → Efectivo → B19 | B18 / B19 |
| 6 | Cliente | Stickers → menú B1 por error | Fuera de alcance (lo corrige otro equipo) |
| 7 | Bot | "Su paquete ya está en nuestro almacén y sale el domingo 13/12 en la ruta de las 3:30 PM." | B4b |

### 2.2 Estado actual del bot
- `[Seguro]` La T1 v2 (`delivery_coordination_first_v2`) ofrece el rango con `rango_inicio` y `rango_fin` y **no dice el día** (ADR 009 §2.9, D-A10; riesgo listado en ADR 009 §10). En el mensaje 1 se ofreció de noche el rango de la mañana siguiente sin decir "mañana".
- `[Seguro]` El cuerpo que ve el cliente lo aprobó Meta (Anexo del ADR 009). El código solo depende de los nombres de las variables, no del cuerpo. La plantilla se elige por `ESTADO_META = APPROVED`, activa y con mayor `PRIORIDAD` (migración 025, `SelectorPlantilla`). Hoy el cambio a una plantilla nueva es automático al aprobarla Meta, y "Pausar" fuerza la anterior (ADR 009, D-A1).
- `[Seguro]` Ya existe la fuente de variable `DIA_ENTREGA` y el formato de fecha "domingo 13/12" (`VariablesPlantilla.FechaCorta`, días en minúscula).
- `[Seguro]` Las filas de la lista B17 muestran solo el rango ("3:30 PM a 6:30 PM"). El día va en el título de la sección ("Hoy" o "Jueves 11/12"; ADR 009 D-A9).
- `[Seguro]` El pie de baja aparece en B1, B2, B6, B6U, B7, B8, B11, B13, B17 y B18 (`TextosBot.cs`), en dos versiones: "Responda BAJA si no desea recibir más mensajes" (usted) y "Responde BAJA si no deseas recibir más mensajes" (tú). Las plantillas v2 no tienen pie (ADR 009 §9).
- `[Seguro]` B16 (confirmación tras el pin) se puede editar (`SLS_WA_CONFIG.CONFIRMACION_TEXTO`, sembrado por la 025). El valor guardado tiene prioridad sobre el texto por defecto.
- `[Seguro]` Hoy B18 (pregunta de pago) sale después de B16, tras el pin válido. Se envía 1 vez por orden y por grupo, con la ventana de 24 h abierta y si la factura no está pagada (`TOTAL` y `PAGO` presentes y `TOTAL <= PAGO`). Respeta el interruptor `PAGO_MENSAJE_ACTIVO` (ADR 009 §2.7).
- `[Seguro]` "Transferencia" dispara B14 (cuentas). Los comprobantes solo se guardan si B14 quedó `ENVIADO` (ADR 007 §2.3). Quien ya recibió B14 no recibe B18 (`YA_INFORMADO`, D-A8).
- `[Seguro]` B4b ("Su paquete ya está en nuestro almacén y sale {día} en la ruta de las {hora}.") se envía cuando la factura pasa a PENDIENTE (llega al almacén) con el pin ya recibido y la ventana abierta (`ReaccionesFactura`, `AvisoB4b`).
- `[Seguro]` Cuando la factura pasa a ASIGNADA (paquete asignado a un mensajero), la orden pasa a `EN_RUTA` **sin enviar mensaje** (`ReaccionesFactura`). Si se quita la asignación ("Quitar"), vuelve a `LISTA_PARA_RUTA` o `EN_CONVERSACION`.
- `[Seguro]` Decisión del dueño (P-05): el nombre del mensajero sale de la relación orden–mensajero que la base de datos guarda al asignar la orden a un delivery. `[Probable]` Esa relación ya se lee para la vista del mensajero (`MENSAJERO_NOMBRE`, ADR 010, migración 026).
- `[Seguro]` El dueño confirmó que **sí se entrega los domingos** y que el calendario de rutas está bien.
- `[Probable]` El mensaje 1 salió a las 7:42 PM porque estaba activa la ventana de pruebas (ADR 008). En producción la T1 sale de 08:00 a 17:55, pero fuera de las rutas de hoy ofrece la R1 del siguiente día de entrega. Por eso el problema del día también existe en producción.
- `[Seguro]` Decisión del dueño (P-07): la conversación arranca cuando el paquete se retira en el comercio, para ganar tiempo durante el traslado a SLS. El cliente no debe enterarse de la llegada al almacén.

## 3. Textos propuestos

### 3.1 Plantilla T1 v3 (nueva; requiere aprobación de Meta)
- **Nombre propuesto:** `delivery_coordination_first_v3` (lo confirma el architect).
- **Categoría:** UTILITY. **Idioma:** Spanish (DOM), `es_DO`.
- **Sin encabezado. Cuerpo** (variables numeradas):

```text
Hola {{1}}, somos Smart Logistic Solution 👋🚚

Tenemos un paquete de {{2}} listo para entregar.

🕒 ¿Estarás disponible para recibirlo {{3}} entre las {{4}} y las {{5}}?

👇 Toca una opción para responder.
```

- **Pie** (texto fijo, sin variables; propuesta de HU-04, P-03): `Responde BAJA si no deseas recibir más mensajes`.
- **Botones de respuesta rápida:** 1 `Sí`, 2 `No` (los mismos de la v2).

| Variable | Contenido | Origen | Ejemplo para Meta |
|---|---|---|---|
| `{{1}}` | Primer nombre del cliente | Igual que `customer_name` de la v2 | `Alejandro` |
| `{{2}}` | Comercio o grupo | Igual que `company_name` de la v2 | `MANDADOS SLS` |
| `{{3}}` | Día de la entrega de la ruta ofrecida | Nuevo (regla de 3.1.1) | `mañana domingo 13/12` |
| `{{4}}` | Inicio del rango | Igual que `rango_inicio` | `11:30 AM` |
| `{{5}}` | Fin del rango | Igual que `rango_fin` | `2:30 PM` |

Ejemplo completo para la revisión de Meta: "Hola Alejandro, somos Smart Logistic Solution 👋🚚 / Tenemos un paquete de MANDADOS SLS listo para entregar. / 🕒 ¿Estarás disponible para recibirlo mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM? / 👇 Toca una opción para responder."

- `[Seguro]` Respecto a lo que ve hoy el cliente, el texto solo añade `{{3}}`. El nombre "Smart Logistic Solution" se mantiene (decisión del dueño).
- `[Probable]` Meta exige que el cuerpo no empiece ni termine con una variable. Esta propuesta cumple.
- `[Especulando]` Meta puede considerar que 5 variables son muchas para un texto tan corto y rechazar la plantilla. La alternativa está en P-02.
- Formato de las variables: la v2 usa variables con nombre (`NAMED`). Si el architect mantiene ese formato, se usan `{{customer_name}}`, `{{company_name}}`, `{{dia_entrega}}`, `{{rango_inicio}}` y `{{rango_fin}}` con el mismo orden y los mismos ejemplos.

#### 3.1.1 Regla del día (`{{3}}`)
| Fecha de la ruta ofrecida respecto a la fecha del envío (hora de RD) | Valor | Ejemplo |
|---|---|---|
| El mismo día | `hoy {día} {d/m}` | `hoy sábado 12/12` |
| El día siguiente | `mañana {día} {d/m}` | `mañana domingo 13/12` |
| Más adelante (por ejemplo, tras un feriado) | `el {día} {d/m}` | `el martes 15/12` |

El día de la semana va en minúscula y la fecha con el formato vigente (`FechaCorta`: "domingo 13/12").

### 3.2 Filas de la lista de rutas (B17)
- **Formato de cada fila:** `{Día abreviado} {d/m} · {inicio}–{fin} {AM/PM}`, por ejemplo `Dom 13/12 · 3:30–6:30 PM`.
- **Abreviaturas:** Lun, Mar, Mié, Jue, Vie, Sáb y Dom.
- `[Seguro]` Límite de una fila: 24 caracteres. `Dom 13/12 · 3:30–6:30 PM` y `Dom 13/12 · 6:00–9:00 PM` tienen 24. `Dom 13/12 · 1:30–4:30 PM` cabe.
- `[Seguro]` **Problema:** el rango de R1 cruza el mediodía. `Dom 13/12 · 11:30 AM–2:30 PM` tiene 28 caracteres y no cabe. Con 2 días de 2 cifras ("13/12") tampoco cabe ninguna variante que repita AM y PM. Formato alternativo en P-01.
- El texto del mensaje ("Entendido. Estas son las próximas rutas disponibles:"), el botón "Ver horarios" y la opción "Otro día" no cambian.

### 3.3 Agradecimiento tras recibir la ubicación (reemplaza el texto de B16)
Se quitan los 2 párrafos que hablan del mensajero y se conservan las frases del dueño:
```text
📦✅ ¡Gracias por la información!

🙏 ¡Gracias por su confianza y preferencia!✨
```
- Si la ruta se reasignó, el aviso B16R ("La ruta de las {hora} ya salió. Su entrega queda en la ruta de {inicio} a {fin}{día}.") se mantiene delante del agradecimiento, como hoy.
- Texto pendiente de aprobación del dueño (P-09).

### 3.4 Aviso "en ruta" (mensaje nuevo; código provisional B20)
**Variante A: orden contra entrega** (no pagada), con los botones [Efectivo] [Transferencia]:
```text
🚚 Tu orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.

Notamos que tu orden es para *pagar al recibir*. ¿Cómo vas a pagar?
```

**Variante B: orden ya pagada**, sin botones (propuesta, P-09):
```text
🚚 Tu orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.

✅ Tu orden ya está pagada: no tienes que pagar nada al recibirla.
```

**Variante C: sin pregunta de pago**, sin botones. Se usa cuando la pregunta ya se hizo, el cliente ya recibió las cuentas (B14) o el interruptor de pago está apagado:
```text
🚚 Tu orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.
```

- `{NOMBRE_MENSAJERO}` = nombre del mensajero de la relación orden–mensajero guardada al asignar la orden a un delivery (DECIDIDO, P-05). Formato: primer nombre (PROPUESTA, P-05).
- Sin nombre (PROPUESTA, P-05): "🚚 Tu orden está en ruta con nuestro mensajero."
- La segunda línea de la variante A es el texto actual de B18. Se puede editar desde Opciones, como hoy (`PAGO_PREGUNTA_TEXTO`).

### 3.5 Respuestas a la pregunta de pago
- **Efectivo:** B19 vigente ("💵 ¡Perfecto! Ten el efectivo listo al recibir tu pedido. Mantente atento(a) a tu teléfono: el mensajero te contactará para coordinar la entrega. 🚚"). Si conviene ajustarlo ahora que la orden ya va en ruta, se decide en P-10.
- **Transferencia:** B14 vigente (cuentas bancarias). Después, el flujo de confirmación de transferencia de 3.6 (P-14).

### 3.6 Confirmación de la transferencia (P-14)
**DECIDIDO por el dueño (el qué):** el cliente envía el comprobante al bot → la orden queda "transferencia por confirmar" → el personal interno la confirma → se notifica al mensajero.

**PROPUESTA del Tech Lead (el cómo, pendiente de aprobación del dueño):**
- **Estado de pago separado del de la orden:** PENDIENTE → POR_CONFIRMAR → CONFIRMADO o RECHAZADO. La orden sigue `EN_RUTA` en todo momento.
- **Bandeja "Pagos por confirmar"** en el panel, con el comprobante, el monto y las acciones Confirmar y Rechazar.
- **Al recibir el comprobante**, el bot responde:
  ```text
  Recibimos tu comprobante, lo estamos validando.
  ```
- **Al confirmar:** la orden del mensajero muestra "Pagado" y el cliente recibe:
  ```text
  ✅ Recibimos tu pago
  ```
- **Al rechazar:** el mensajero ve "Cobrar en efectivo" y el cliente recibe:
  ```text
  No pudimos confirmar tu pago: envía otro comprobante o paga en efectivo al recibir
  ```
- **Regla:** el mensajero no entrega una orden contra entrega con una transferencia sin confirmar. En ese caso ve "Por confirmar: llama a oficina".

## 4. Historias de usuario y criterios de aceptación

### HU-01 Plantilla inicial con el día de la entrega (Must)
Como cliente, quiero que el primer mensaje diga qué día es la entrega, para no confundir "entre las 11:30 AM y las 2:30 PM" de mañana con hoy.

```gherkin
Escenario: Envío por la noche con ruta del día siguiente
  Dado la T1 v3 APROBADA en Meta y en uso
  Y una orden de "Alejandro Pérez" de "MANDADOS SLS" cuya ruta ofrecida es R1 del domingo 13/12
  Cuando el bot envía la T1 el sábado 12/12 a las 19:42
  Entonces el cuerpo dice "¿Estarás disponible para recibirlo mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM?"
  Y empieza con "Hola Alejandro, somos Smart Logistic Solution 👋🚚"
  Y lleva 2 botones: "Sí" (índice 0) y "No" (índice 1)

Escenario: Ruta del mismo día
  Dado una ruta ofrecida R3 del sábado 12/12
  Cuando la T1 v3 se envía el sábado 12/12 a las 09:40
  Entonces {{3}} vale "hoy sábado 12/12"

Escenario: Ruta tras un feriado
  Dado que el lunes 14/12 es feriado y la ruta ofrecida es R1 del martes 15/12
  Cuando la T1 v3 se envía el domingo 13/12 a las 19:00
  Entonces {{3}} vale "el martes 15/12"

Escenario: Domingo como día de entrega
  Dado que la ruta ofrecida es del domingo
  Entonces {{3}} muestra "domingo" y el rango de esa ruta (el calendario actual no cambia)

Escenario: Coherencia con los botones
  Cuando el cliente pulsa "Sí" o "No" en la T1 v3
  Entonces el bot responde igual que con la T1 v2 (HU-02 y HU-03 de la spec T1 Sí/No), con la ruta y la fecha que vio el cliente

Escenario: Ventana de pruebas
  Dado la ventana de pruebas activa y la T1 v3 en uso
  Entonces la T1 v3 también dice el día (deja de aplicar la excepción D-A10 del ADR 009 para la v3)
```

### HU-02 Convivencia de la T1 v2 y la v3 (Must)
Como dueño, quiero seguir usando la plantilla actual mientras Meta revisa la v3 y cambiar desde la configuración cuando esté aprobada, para no detener la coordinación.

```gherkin
Escenario: v3 sin aprobar
  Dado la T1 v3 en estado PENDING, REJECTED, PAUSED o DISABLED en Meta
  Cuando se envía una T1
  Entonces se usa la T1 v2
  Y 0 órdenes reciben la T1 v3

Escenario: v3 aprobada y activada
  Dado la T1 v3 APPROVED en Meta y activada en Opciones > Bot WhatsApp > Plantillas
  Cuando se envía una T1
  Entonces se usa la T1 v3 en el 100 % de los envíos desde ese momento
  Y las órdenes que ya recibieron la T1 v2 no reciben otra T1

Escenario: Marcha atrás
  Dado la T1 v3 en uso
  Cuando un administrador la pausa, o Meta la pausa o la rechaza
  Entonces el siguiente envío usa la T1 v2, sin una nueva versión del sistema

Escenario: Botones de ambas versiones
  Cuando un cliente pulsa "Sí" o "No" de una T1 v2 enviada antes del cambio
  Entonces el bot responde según la ruta y la fecha de ese mensaje

Escenario: El cambio queda registrado
  Cuando cambia la plantilla en uso
  Entonces el historial de configuración registra la plantilla anterior, la nueva, el usuario (o "Meta") y la fecha
```
El modo de activación (automático al aprobar Meta, como la v2, o manual por un administrador) se decide en P-04.

### HU-03 Lista de rutas con el día en cada opción (Must)
Como cliente, quiero ver el día en cada horario de la lista, para elegir sin dudar de qué fecha es.

```gherkin
Escenario: Rutas del día siguiente
  Dado que el cliente pulsa "No" el sábado 12/12 a las 19:43 sobre una oferta de R1 del domingo 13/12
  Cuando el bot envía la lista B17
  Entonces cada fila de horario empieza con el día abreviado y la fecha, por ejemplo "Dom 13/12 · 3:30–6:30 PM"
  Y la opción "Otro día" se mantiene

Escenario: Rutas de hoy
  Dado rutas disponibles hoy sábado 12/12
  Entonces las filas muestran "Sáb 12/12 · …" (no la palabra "Hoy" en lugar de la fecha)

Escenario: Límite de longitud
  Entonces el título de cada fila tiene 24 caracteres o menos
  Y en el 100 % de las filas el cliente ve el día y el rango completo (inicio y fin con AM/PM), en el título o en la descripción según P-01

Escenario: Sin cambio de reglas
  Entonces las rutas que se ofrecen, el orden, "Otro día" y lo que pasa al elegir siguen las reglas vigentes (HU-03 de la spec T1 Sí/No)
```

### HU-04 Pie "Responde BAJA" una sola vez (Must)
Como cliente, quiero ver la opción de darme de baja una vez y no en cada mensaje, para que la conversación no parezca repetitiva.

```gherkin
Escenario: Con la T1 v3 (pie en la plantilla)
  Dado una conversación que empezó con la T1 v3
  Cuando el bot envía B17, B2, B8, B18 o el aviso en ruta
  Entonces ninguno de esos mensajes lleva la línea de baja

Escenario: Con la T1 v2 (sin pie)
  Dado una conversación que empezó con la T1 v2
  Cuando el bot envía su primer mensaje libre de esa coordinación
  Entonces ese mensaje lleva la línea de baja una sola vez
  Y los mensajes siguientes de esa coordinación no la llevan

Escenario: Conteo
  Entonces en cada coordinación de una orden (o grupo) la línea de baja aparece exactamente 1 vez, contando plantilla y mensajes libres

Escenario: BAJA sigue funcionando
  Dado un mensaje sin la línea de baja
  Cuando el cliente escribe "BAJA"
  Entonces se aplica la baja vigente y el bot responde M10
```
Qué cuenta como "coordinación" en los mensajes de seguimiento de otros días (T2, T3, B6, B6U, B7, B11, B13) queda en P-03.

### HU-05 Agradecimiento al recibir la ubicación, sin hablar del mensajero (Must)
Como cliente, quiero un agradecimiento corto al enviar mi ubicación, para no esperar una llamada del mensajero antes de tiempo.

```gherkin
Escenario: Pin válido
  Cuando el cliente envía un pin válido y la orden queda lista para ruta o con el paquete aún sin llegar al almacén
  Entonces en 1 minuto o menos el bot envía el texto 3.3
  Y el texto no contiene las palabras "mensajero" ni "comunicando"

Escenario: Pin tras el corte de la ruta elegida
  Entonces el mensaje es B16R seguido del texto 3.3, en un solo mensaje, como hoy

Escenario: Confirmación por "Sí, misma ubicación" (B13)
  Entonces se confirma con el mismo texto 3.3

Escenario: Texto editable ya guardado
  Dado que CONFIRMACION_TEXTO tiene guardado el texto anterior
  Cuando se publica este cambio
  Entonces el bot envía el texto 3.3 (la forma de hacerlo y qué pasa si un administrador lo editó: P-08)
```

### HU-06 La pregunta de pago ya no sale tras la ubicación (Must)
Como dueño, quiero que el pago no se pregunte al recibir la ubicación, para preguntarlo cuando la orden ya va en camino.

```gherkin
Escenario: Pin válido de una orden no pagada
  Cuando el cliente envía un pin válido
  Entonces el bot envía solo el texto 3.3
  Y 0 preguntas de pago (B18) y 0 mensajes con cuentas (B14)

Escenario: Medición
  Entonces desde el despliegue el 0 % de las B18 se envía en respuesta a un pin
```

### HU-07 Aviso "en ruta" con el mensajero y la pregunta de pago (Must)
Como cliente, quiero saber que mi orden salió y con qué mensajero, y en ese momento decir cómo voy a pagar, para tener el pago listo al recibir.

```gherkin
Escenario: Orden contra entrega asignada a un mensajero
  Dado una orden coordinada (con pin) cuya factura no está pagada (PAGO vacío o TOTAL > PAGO)
  Y el interruptor de pago encendido
  Cuando la factura pasa a ASIGNADA con el mensajero "Juan Pérez"
  Entonces se envía un único mensaje con la variante A (3.4), el nombre del mensajero y los botones "Efectivo" y "Transferencia"
  Y el Historial registra el aviso en ruta y la pregunta de pago enviada

Escenario: Origen del nombre del mensajero (DECIDIDO, P-05)
  Entonces {NOMBRE_MENSAJERO} sale de la relación orden–mensajero guardada al asignar la orden a un delivery
  Y con la propuesta de P-05 se muestra el primer nombre ("Juan")

Escenario: Sin nombre del mensajero (PROPUESTA, P-05)
  Dado que la relación orden–mensajero no tiene nombre
  Entonces el aviso dice "🚚 Tu orden está en ruta con nuestro mensajero."

Escenario: Una sola pregunta por orden
  Dado que la orden ya recibió la pregunta de pago o las cuentas (B14)
  Cuando la factura pasa a ASIGNADA
  Entonces se envía la variante C (sin pregunta ni botones)
  Y como máximo 1 pregunta de pago por orden y 1 por grupo

Escenario: Interruptor de pago apagado
  Dado el mensaje de pago desactivado en Opciones > Bot WhatsApp
  Entonces el aviso no incluye la pregunta ni los botones (variante C), si el aviso se envía (P-11)

Escenario: Órdenes agrupadas
  Dado 2 órdenes del mismo celular agrupadas y asignadas al mismo mensajero en la misma asignación
  Entonces el cliente recibe 1 solo aviso en ruta y como máximo 1 pregunta de pago

Escenario: Reintentos de Meta y repeticiones
  Cuando el cambio a ASIGNADA se procesa más de una vez
  Entonces el cliente recibe como máximo 1 aviso en ruta por asignación

Escenario: Ventana de 24 h cerrada
  Dado que el último mensaje del cliente tiene más de 24 h
  Entonces el aviso solo sale si existe una plantilla aprobada para este caso (HU-12)
  Y si no existe, no se envía y el Historial registra el motivo "fuera de ventana"

Escenario: Tiempo
  Entonces el aviso se envía en 5 minutos o menos desde que la factura pasa a ASIGNADA (umbral pendiente de confirmar, P-12)

Escenario: Sin cambios en la orden
  Entonces el aviso y la respuesta del cliente no cambian el estado de la orden, su ruta, los montos ni la factura
```

### HU-08 Aviso "en ruta" para órdenes ya pagadas (Must)
Como cliente que ya pagó, quiero que el aviso no me pregunte cómo voy a pagar, para no creer que me cobran dos veces.

```gherkin
Escenario: Factura pagada
  Dado TOTAL y PAGO presentes y TOTAL <= PAGO
  Cuando la factura pasa a ASIGNADA
  Entonces se envía la variante B, sin botones
  Y 0 preguntas de pago y 0 mensajes con cuentas
```

### HU-09 Efectivo, Transferencia y comprobantes desde el aviso en ruta (Must)
Como cliente, quiero que al elegir la forma de pago me llegue lo mismo que hoy, para pagar sin pasos nuevos.

```gherkin
Escenario: Efectivo
  Cuando el cliente pulsa "Efectivo" en el aviso en ruta
  Entonces en 1 minuto o menos recibe B19 una sola vez y 0 mensajes con cuentas
  Y el Historial registra "Forma de pago elegida: Efectivo"

Escenario: Transferencia
  Cuando el cliente pulsa "Transferencia"
  Entonces en 1 minuto o menos recibe B14 (como máximo 1 vez por orden)
  Y desde ese momento sus comprobantes se guardan y se ven en el Historial con las reglas de ADR 007
  Y cada comprobante sigue el flujo de confirmación de HU-14

Escenario: Cambia de opción
  Dado que pulsó "Efectivo"
  Cuando después pulsa "Transferencia"
  Entonces recibe B14 y el Historial registra el cambio (regla vigente)

Escenario: Comprobante sin haber elegido Transferencia
  Cuando el cliente envía una imagen o un PDF sin haber recibido B14
  Entonces se comporta como hoy (no se guarda)
```

### HU-10 No avisar al cliente de la llegada al almacén (Must)
Como cliente, quiero no recibir un aviso de almacén que repite lo que ya sé, para recibir solo mensajes útiles.

Decisión del dueño (P-07): la conversación arranca cuando el paquete se retira en el comercio, y el cliente no debe enterarse de la llegada al almacén.

```gherkin
Escenario: El paquete llega al almacén con el pin ya recibido (DECIDIDO, P-07)
  Dado una orden con pin y la factura que pasa a PENDIENTE
  Entonces la orden queda lista para ruta con la regla vigente
  Y el bot envía 0 mensajes (ni B4b ni otro aviso)

Escenario: El paquete llega tarde para la ruta elegida (PROPUESTA, P-07)
  Dado una orden con pin cuya ruta elegida (o asignada) ya salió o pasó su corte cuando el paquete llega al almacén
  Cuando la orden se asigna a la siguiente ruta disponible
  Entonces el cliente recibe 1 aviso de cambio de ruta con el nuevo día y la nueva hora
  Y es la única excepción a la regla de 0 mensajes al llegar al almacén

Escenario: Medición
  Entonces desde el despliegue se envían 0 mensajes B4b
```

### HU-11 Transición de las órdenes en curso (Must)
Como despachador, quiero que las órdenes que ya están a mitad de la coordinación al publicar el cambio terminen sin mensajes repetidos, para no confundir a los clientes.

```gherkin
Escenario: Orden que ya recibió la pregunta de pago
  Dado una orden que recibió B18 antes del despliegue
  Cuando su factura pasa a ASIGNADA
  Entonces recibe la variante C (sin una segunda pregunta)

Escenario: Orden con pin y sin pregunta
  Dado una orden con pin sin B18 (por ejemplo, porque falló o la ventana estaba cerrada)
  Cuando su factura pasa a ASIGNADA
  Entonces recibe la variante A o la B según su estado de pago

Escenario: Botones antiguos
  Cuando un cliente pulsa "Efectivo" o "Transferencia" de una B18 enviada antes del despliegue
  Entonces el bot responde como hoy (B19 o B14)
```

### HU-12 Plantilla aprobada para el aviso en ruta fuera de la ventana de 24 h (Should)
Como dueño, quiero que el aviso en ruta llegue aunque el cliente no haya escrito en las últimas 24 h, para que ningún cliente contra entrega se quede sin la pregunta de pago.

```gherkin
Escenario: Ventana cerrada con plantilla aprobada
  Dado una plantilla UTILITY del aviso en ruta APROBADA en Meta (variantes A y B, con los botones Efectivo/Transferencia en la A)
  Y la ventana de 24 h cerrada
  Cuando la factura pasa a ASIGNADA
  Entonces el aviso se envía con la plantilla y los botones funcionan igual que en el mensaje libre

Escenario: Plantilla sin aprobar
  Entonces se aplica el escenario "Ventana de 24 h cerrada" de HU-07
```
Si la plantilla cuenta para el máximo de 3 plantillas por orden y 1 por celular al día se decide en P-06.

### HU-13 Novedades y versión (Must)
- Entradas para `Notas_Version.js` con `para: ["Interno"]` (borrador; se validan con `validar-nota.mjs --proyecto`):
  - "Mejorado: el primer mensaje al cliente indica el día de la entrega. Dónde: Bot WhatsApp."
  - "Mejorado: la lista de horarios muestra el día en cada opción. Dónde: Bot WhatsApp."
  - "Mejorado: el aviso para darse de baja aparece una sola vez por conversación. Dónde: Bot WhatsApp."
  - "Nuevo: el cliente recibe un aviso cuando su orden sale con el mensajero y ahí elige cómo pagar. Dónde: Bot WhatsApp."
  - "Mejorado: menos mensajes al cliente: se quitan el aviso de almacén y la mención del mensajero al enviar la ubicación. Dónde: Bot WhatsApp."
- Se cambia la clave de `NOVEDADES` y se actualizan el README y los tests de novedades según las reglas del proyecto.

### HU-14 Confirmación de la transferencia por el personal interno (Must)
Como dueño, quiero que el personal confirme cada transferencia y que el mensajero lo sepa, para no entregar una orden contra entrega sin cobrar.

El qué está DECIDIDO por el dueño (P-14). Los escenarios marcados como PROPUESTA siguen el cómo del Tech Lead (3.6) y esperan su aprobación.

```gherkin
Escenario: Comprobante recibido (DECIDIDO)
  Dado una orden en ruta cuyo cliente eligió "Transferencia" y recibió B14
  Cuando el cliente envía un comprobante válido al bot
  Entonces la orden queda "transferencia por confirmar"
  Y el bot responde "Recibimos tu comprobante, lo estamos validando." (PROPUESTA)

Escenario: Estado de pago separado (PROPUESTA)
  Entonces el estado de pago pasa de PENDIENTE a POR_CONFIRMAR
  Y la orden sigue EN_RUTA

Escenario: Bandeja del personal (PROPUESTA)
  Cuando un usuario interno abre "Pagos por confirmar"
  Entonces ve cada orden POR_CONFIRMAR con su comprobante, el monto y las acciones Confirmar y Rechazar

Escenario: Confirmación (el qué DECIDIDO; los textos PROPUESTA)
  Cuando el personal interno confirma el pago
  Entonces el estado de pago pasa a CONFIRMADO
  Y el mensajero recibe la notificación: su orden muestra "Pagado"
  Y el cliente recibe "✅ Recibimos tu pago"

Escenario: Rechazo (PROPUESTA)
  Cuando el personal interno rechaza el pago
  Entonces el estado de pago pasa a RECHAZADO
  Y el mensajero ve "Cobrar en efectivo"
  Y el cliente recibe "No pudimos confirmar tu pago: envía otro comprobante o paga en efectivo al recibir"

Escenario: Entrega con la transferencia sin confirmar (PROPUESTA)
  Dado una orden contra entrega con el pago POR_CONFIRMAR
  Cuando el mensajero la abre
  Entonces ve "Por confirmar: llama a oficina"
  Y no la entrega hasta que el pago esté CONFIRMADO o se cobre en efectivo
```
Detalles pendientes en P-14: quién puede confirmar o rechazar, qué pasa con un nuevo comprobante después de un rechazo y si el monto del comprobante se compara con el de la factura.

## 5. Prioridad MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01 a HU-11, HU-13, HU-14 |
| Should | HU-12 |
| Could | — |
| Won't (esta iteración) | Unificar tú y usted en todos los mensajes (P-13); añadir el día a T2 y T3 (dicen "hoy" y solo ofrecen rutas de hoy); cambiar el nombre "Smart Logistic Solution"; corregir que los stickers abran el menú B1 (otro equipo); recordatorio de la pregunta de pago |

## 6. Fuera de alcance
- Crear y enviar las plantillas a Meta (lo hace el dueño).
- Cambiar rutas, rangos, margen, corte, calendario (incluidos los domingos), la cadencia T1-T3, el plazo de 48 h o los máximos de plantillas.
- Cambiar los textos de B14, B15, B19, B2 (salvo quitar la línea de baja) y de los mensajes de seguimiento (B6, B6U, B7, B11), salvo la línea de baja.
- El tratamiento de stickers, audios y otros mensajes no admitidos (mensaje 6 de la prueba).
- Cambiar el estado o los montos de la factura según la respuesta del cliente.
- Las T2 y T3 v3.

## 7. Métricas de éxito
Revisión del Historial durante 2 semanas desde la activación:
- 0 T1 v3 enviadas antes de su aprobación en Meta, y el 100 % de las T1 posteriores a la activación con `{{3}}` correcto según la tabla 3.1.1.
- El 100 % de las filas de horario de B17 muestran el día y la fecha; 0 filas de más de 24 caracteres.
- 0 conversaciones con la línea de baja más de 1 vez.
- 0 B18 en respuesta a un pin; 0 B4b enviados.
- El 100 % de los agradecimientos tras el pin sin la palabra "mensajero".
- El 100 % de las órdenes coordinadas que pasan a ASIGNADA con la ventana abierta reciben el aviso en ruta (en 5 minutos o menos, P-12).
- 0 órdenes con más de 1 pregunta de pago; 0 preguntas de pago a facturas pagadas; 0 mensajes con cuentas a quien no pulsó "Transferencia".
- Seguimiento sin meta (4 semanas comparadas con las 4 anteriores): mensajes del bot por orden coordinada (hoy, 7 en la prueba en vivo), % de "No" a la T1, reparto Efectivo / Transferencia / sin respuesta, % de órdenes con comprobante y número de BAJA.

## 8. Riesgos para el architect
- `[Probable]` **Ventana de 24 h.** La asignación al mensajero puede llegar más de 24 h después del último mensaje del cliente (por ejemplo, con "Otro día", con un pin el día anterior o con un paquete que tarda en llegar al almacén). Sin una plantilla aprobada (HU-12), el cliente contra entrega no recibe la pregunta de pago y el mensajero no sabe cómo pagará. Hay que medir cuántas asignaciones caen fuera de la ventana.
- `[Probable]` **Flujo de comprobantes (B14 / ADR 007).** La compuerta de comprobantes (`SLS_WA_PAGO_INFO = ENVIADO`) no cambia, pero la transferencia ahora ocurre con el mensajero ya en ruta. El dueño decidió que el personal interno confirme el pago y que se notifique al mensajero (HU-14). La propuesta añade un estado de pago separado de la orden y una bandeja nueva. Hay que medir el tiempo entre el comprobante y la confirmación, porque el mensajero puede quedar esperando en la puerta.
- `[Seguro]` **El cliente no sabe nada mientras el paquete llega al almacén.** Por decisión del dueño (P-07), entre el agradecimiento y el aviso en ruta no hay mensajes, salvo el aviso de cambio de ruta que se propone en HU-10.
- `[Probable]` **Paquete todavía en traslado.** La T1 dice "listo para entregar" y ofrece rutas mientras el paquete aún viaja del comercio a SLS (la conversación arranca al retirarlo en el comercio, P-07). El calendario solo debe ofrecer rutas que el paquete pueda alcanzar. Si no, se generan cambios de ruta (HU-10) y promesas incumplidas.
- `[Seguro]` **Origen de "en ruta".** Hoy ASIGNADA lleva la orden a `EN_RUTA` sin mensaje, incluso sin pin. "Quitar" la devuelve a la lista. Falta definir el aviso para órdenes sin pin y para las reasignaciones a otro mensajero (P-11, P-15).
- `[Seguro]` **Texto de confirmación guardado.** `CONFIRMACION_TEXTO` ya tiene en la base el texto anterior y tiene prioridad sobre el valor por defecto (P-08).
- `[Especulando]` **Rechazo de Meta.** Meta puede rechazar la T1 v3 por la proporción de variables. Alternativa en P-02.
- `[Probable]` **Límite de 24 caracteres de la lista.** Para R1 el formato pedido no cabe (P-01).
- `[Probable]` **Coste.** Si el aviso en ruta usa una plantilla fuera de la ventana, cada envío se cobra como Utilidad. Dentro de la ventana, los mensajes libres no tienen coste.

## 9. Preguntas abiertas
| # | Pregunta | Estado / propuesta |
|---|---|---|
| P-01 | Las filas de R1 (`11:30 AM–2:30 PM`) no caben en 24 caracteres con el formato pedido. ¿Qué formato usamos? | Abierta. a) Título `Dom 13/12 · 11:30 AM` y descripción `Hasta las 2:30 PM` (solo cuando no cabe). b) Título con el día y la hora de inicio en todas las filas y el rango completo en la descripción, para que todas se vean iguales. |
| P-02 | Si Meta rechaza la T1 v3 por tener 5 variables, ¿se puede unir el día y el rango en una sola variable ("mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM")? | Abierta. Mandarla primero tal como está en 3.1. |
| P-03 | ¿La línea de baja va en el pie de la T1 v3 (y entonces ningún mensaje libre la lleva)? ¿Se repite en los seguimientos de otros días (T2, T3, B6, B6U, B7, B11, B13), en la recoordinación tras una devolución o en una orden nueva del mismo celular? | Abierta. Pie en la v3. Una vez por coordinación de orden o grupo; los seguimientos de otros días no la repiten. |
| P-04 | "Cambio por configuración": ¿la v3 entra sola al aprobarla Meta (como la v2, ADR 009 D-A1) o la activa un administrador en Opciones después de la aprobación? | Abierta. El dueño decide. Las dos opciones permiten volver atrás pausando la v3. |
| P-05 | ¿De dónde sale el nombre del mensajero y cuál se muestra? | **Origen DECIDIDO (13/12/2026):** la relación orden–mensajero que la base guarda al asignar la orden a un delivery. **Sigue abierto:** nombre completo o primer nombre. PROPUESTA: primer nombre; sin nombre, "con nuestro mensajero". |
| P-06 | Si el aviso en ruta usa una plantilla fuera de la ventana, ¿cuenta para el máximo de 3 plantillas por orden y 1 por celular al día? | Abierta. El dueño decide; hoy esos topes protegen el costo y la calidad del número. |
| P-07 | Al quitar B4b, ¿necesita algún mensaje el cliente que envió la ubicación antes de que el paquete llegara al almacén? | **DECIDIDO (13/12/2026):** la conversación arranca cuando el paquete se retira en el comercio; el cliente no se entera de la llegada al almacén y no se envía nada. PROPUESTA: única excepción, si el paquete llega tarde para la ruta elegida, aviso de cambio de ruta con el nuevo día y hora (HU-10). |
| P-08 | El texto de confirmación guardado en Opciones, ¿se reemplaza por el 3.3 al publicar? ¿Aunque un administrador lo haya editado? | Abierta. Reemplazarlo solo si coincide con el texto sembrado; si se editó, avisar al administrador. |
| P-09 | ¿Se aprueban los textos 3.3 y las variantes B y C del aviso en ruta (3.4)? | Abierta. Textos de esta spec. |
| P-10 | B19 ("…el mensajero te contactará para coordinar la entrega") se envía ahora con el mensajero ya en ruta. ¿Se mantiene o se ajusta? | Abierta. Mantenerlo (fuera de alcance salvo decisión). |
| P-11 | ¿Se envía el aviso en ruta a órdenes sin pin (asignadas sin coordinar por WhatsApp) o cuando el interruptor de pago está apagado? | Abierta. Solo a órdenes con pin; con el interruptor apagado, variante C. |
| P-12 | ¿Cuál es el tiempo máximo aceptable entre la asignación y el aviso en ruta? | Abierta. 5 minutos. |
| P-13 | Hoy el bot mezcla "tú" (T1, B17, B18, B19, "Responde BAJA") y "usted" (B2, B16, B5, B8, "Responda BAJA"). ¿Se unifica? ¿En cuál? (La spec T1 Sí/No P4 mantuvo la mezcla.) | Abierta. Sin decidir; Won't en esta iteración salvo decisión. |
| P-14 | Con transferencia en ruta, ¿cómo sabe el mensajero que el pago llegó antes de entregar? | **Qué DECIDIDO (13/12/2026):** comprobante al bot → "transferencia por confirmar" → el personal interno confirma → se notifica al mensajero. **Cómo: PROPUESTA del Tech Lead pendiente de aprobación** (3.6 y HU-14). Sigue abierto: quién puede confirmar o rechazar, qué pasa con un nuevo comprobante tras un rechazo y si se compara el monto del comprobante con el de la factura. |
| P-15 | Si se quita la asignación y la orden se asigna a otro mensajero, ¿se envía un nuevo aviso con el nombre del nuevo mensajero (sin repetir la pregunta de pago)? | Abierta. Sí, variante C con el nuevo nombre, como máximo 1 por asignación. |

### 9.1 Decisiones del dueño (13/12/2026)
| # | Decisión | Pendiente |
|---|---|---|
| P-05 | El nombre del mensajero sale de la relación orden–mensajero guardada al asignar la orden a un delivery. | Nombre completo o primer nombre (propuesta: primer nombre; sin nombre, "con nuestro mensajero"). |
| P-07 | La conversación arranca cuando el paquete se retira en el comercio, para ganar tiempo durante el traslado a SLS. El cliente no se entera de la llegada al almacén: no se envía nada. | Propuesta: aviso de cambio de ruta solo si el paquete llega tarde para la ruta elegida. |
| P-14 | Comprobante al bot → "transferencia por confirmar" → el personal interno confirma → se notifica al mensajero. | El cómo (3.6): propuesta del Tech Lead pendiente de aprobación. |

---
Spec lista para aprobación del dueño.
