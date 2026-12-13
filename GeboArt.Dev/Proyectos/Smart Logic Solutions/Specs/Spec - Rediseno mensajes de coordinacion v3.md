---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: rediseno-mensajes-de-coordinacion-v3
estado: aprobada
aprobada_por: dueño
fecha_aprobacion: 2026-12-13
revision: 3.4
fecha: 2026-12-13
---

# Spec - Rediseño de los mensajes de coordinación (v3)

**Estado: APROBADA POR EL DUEÑO (13/12/2026), rev. 3.4.** Lista para el architect. Las preguntas que siguen abiertas (§9) no bloquean el diseño: el architect propone valores por defecto en el ADR y el dueño los confirma al aprobarlo. Cambios de cada revisión en §10.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - T1 con Si o No y pregunta de forma de pago|Spec - T1 con Si o No y pregunta de forma de pago]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago|ADR 009]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 010 - Delivery Iniciar viaje y WhatsApp|ADR 010]]

Origen: prueba en vivo del 12/12/2026 (7:42 a 7:45 PM) y decisiones del dueño del 13/12/2026 (rev. 2 a rev. 3.4).

## 1. Objetivo
En la prueba en vivo, el cliente recibió 7 mensajes con problemas:
- el primero no decía qué día era la entrega;
- el pie "Responde BAJA..." se repitió en cada mensaje;
- se habló del mensajero y del pago antes de que el paquete saliera;
- llegó un aviso de almacén que no aportaba nada;
- un mensaje libre del cliente abrió el menú genérico B1 en lugar de informarle del estado de su orden.

Esta iteración deja un mensaje inicial con el día, un agradecimiento corto al recibir la ubicación, un único aviso "en ruta" con el nombre del mensajero y la pregunta de pago, un acuse corto del comprobante y una respuesta con el estado de la orden cuando el cliente escribe libremente (o el paso directo al personal interno si no tiene órdenes activas). Si una entrega coordinada no se completa, el bot reinicia la coordinación. También renueva la solicitud de ubicación (B2), el mensaje de cuentas (B14) y la respuesta a "Efectivo" (B19). Todo texto nuevo va en **usted**, convive con el actual como **nueva versión** y entra en uso **junto con la T1 v3, cuando Meta la aprueba** (§3.0). Beneficiarios: el cliente final (menos mensajes y más claros), despacho y mensajeros (el pago se acuerda y se confirma con la orden ya en camino).

## 2. Contexto verificado

### 2.1 Conversación real (12/12/2026, 7:42 a 7:45 PM)
| # | Emisor | Mensaje | Código actual |
|---|---|---|---|
| 1 | Bot (plantilla) | "Hola Alejandro, somos Smart Logistic Solution 👋🚚 Tenemos un paquete de MANDADOS SLS listo para entregar. 🕒 ¿Estarás disponible para recibirlo entre las 11:30 AM y las 2:30 PM? 👇 Toca una opción para responder." [Sí] [No] | T1 v2 |
| 2 | Cliente → Bot | No → "Entendido. Estas son las próximas rutas disponibles:" (lista "Ver horarios", opción "3:30 PM a 6:30 PM") + pie BAJA | B17 |
| 3 | Bot | Solicitud de ubicación + pie BAJA; el cliente envía el pin | B2 |
| 4 | Bot | "📦✅ ¡Gracias por la información! Uno de nuestros mensajeros se estará comunicando con usted…" | B16 |
| 5 | Bot | "Notamos que tu orden es para pagar al recibir. ¿Cómo vas a pagar?" [Efectivo] [Transferencia] + pie BAJA → Efectivo → B19 | B18 / B19 |
| 6 | Cliente | Stickers → menú B1 por error | Resuelto en el fix #154 (sticker sin respuesta) |
| 7 | Bot | "Su paquete ya está en nuestro almacén y sale el domingo 13/12 en la ruta de las 3:30 PM." | B4b |

### 2.2 Estado actual del bot
- `[Seguro]` (consultado en Meta el 13/12/2026) La T1 v2 `delivery_coordination_first_v2` (es_DO, UTILITY, APPROVED) es:
  - **Encabezado (TEXT):** `Hola {{customer_name}}, somos Smart Logistic Solution`
  - **Cuerpo:** `👋🚚 Tenemos un paquete de {{company_name}} listo para entregar.` + línea en blanco + `🕒 ¿Estarás disponible para recibirlo entre las {{rango_inicio}} y las {{rango_fin}}?` + línea en blanco + `👇 Toca una opción para responder.`
  - **Botones:** respuesta rápida `Sí` / `No`.
  - **Sin pie (footer).**
- `[Seguro]` **Nota para el architect:** el Anexo del ADR 009 registra otro encabezado (`Hola {{customer_name}}`) y otro inicio del cuerpo ("📦 Tenemos…"). La fuente válida es Meta (arriba). El ADR 009 no se modifica desde esta spec; el architect decide si lo anota en el ADR nuevo.
- `[Seguro]` La T1 v2 **no dice el día** (ADR 009 §2.9, D-A10; riesgo listado en ADR 009 §10). En el mensaje 1 se ofreció de noche el rango de la mañana siguiente sin decir "mañana".
- `[Seguro]` La variable del encabezado `customer_name` sale de `CLIENTE_NOMBRE_SALUDO` (migración 025). Las variables tienen formato con nombre (`NAMED`).
- `[Seguro]` El código solo depende de los nombres de las variables, no del texto. La plantilla se elige por `ESTADO_META = APPROVED`, activa y con mayor `PRIORIDAD` (migración 025, `SelectorPlantilla`). Hoy el cambio a una plantilla nueva es automático al aprobarla Meta, y "Pausar" fuerza la anterior (ADR 009, D-A1).
- `[Seguro]` Ya existe la fuente de variable `DIA_ENTREGA` y el formato de fecha "domingo 13/12" (`VariablesPlantilla.FechaCorta`, días en minúscula).
- `[Seguro]` Las filas de la lista B17 muestran solo el rango ("3:30 PM a 6:30 PM"). El día va en el título de la sección ("Hoy" o "Jueves 11/12"; ADR 009 D-A9).
- `[Seguro]` El pie de baja lo añade hoy el bot en B1, B2, B6, B6U, B7, B8, B11, B13, B17 y B18 (`TextosBot.cs`), en dos versiones: "Responda BAJA si no desea recibir más mensajes" (usted) y "Responde BAJA si no deseas recibir más mensajes" (tú).
- `[Seguro]` Hoy conviven textos en "tú" (T1 v2, B6, B6U, B7, B11, B14, B18, B19) y en "usted" (B1, B2, B5, B8, B16, acuse del comprobante, M9, M10, M13).
- `[Seguro]` B2 (solicitud de ubicación) es hoy un texto fijo en `TextosBot.cs`, no guardado en la base de datos: "Comparta la ubicación donde va a recibir su paquete." + línea en blanco + "Puede enviar su ubicación actual o elegir otro punto en el mapa." + línea en blanco + "Responda BAJA si no desea recibir más mensajes". No lleva emojis.
- `[Seguro]` B14 (formas de pago) usa el valor guardado `SLS_WA_CONFIG.PAGO_MENSAJE_TEXTO`, sembrado por la migración 022 solo si estaba vacío; si está vacío, usa `TextosBot.FormasDePagoPorDefecto`, idéntico a la siembra. Está en "tú". El cierre del mensaje es: "📸 *¿Pagaste por transferencia?*" + salto de línea + "Envíanos el comprobante por este chat. Así validamos tu pago y seguimos con la entrega. 🚚" + línea en blanco + "¡Gracias por tu compra! 💙". Ese mensaje solo lo recibe quien ya pulsó "Transferencia", por eso la pregunta es redundante.
- `[Probable]` Ninguna migración posterior a la 022 sobrescribe `PAGO_MENSAJE_TEXTO`. `[Especulando]` Un administrador pudo editarlo desde Opciones; el valor guardado en cada entorno no se verificó (P-22).
- `[Seguro]` B16 (confirmación tras el pin) se puede editar (`SLS_WA_CONFIG.CONFIRMACION_TEXTO`, sembrado por la 025). El valor guardado tiene prioridad sobre el texto por defecto. B18 (`PAGO_PREGUNTA_TEXTO`) y B19 (`PAGO_EFECTIVO_TEXTO`) funcionan igual.
- `[Seguro]` Hoy B18 (pregunta de pago) sale después de B16, tras el pin válido. Se envía 1 vez por orden y por grupo, con la ventana de 24 h abierta y si la factura no está pagada (`TOTAL` y `PAGO` presentes y `TOTAL <= PAGO`). Respeta el interruptor `PAGO_MENSAJE_ACTIVO` (ADR 009 §2.7).
- `[Seguro]` "Transferencia" dispara B14 (cuentas). Los comprobantes solo se guardan si B14 quedó `ENVIADO` (ADR 007 §2.3). Quien ya recibió B14 no recibe B18 (`YA_INFORMADO`, D-A8).
- `[Seguro]` (dato del dueño) El acuse actual del comprobante es "Recibimos su comprobante 📸. Lo validaremos y seguimos con la entrega de su pedido 🚚.". Queda intacto (§3.0).
- `[Seguro]` B4b ("Su paquete ya está en nuestro almacén y sale {día} en la ruta de las {hora}.") se envía cuando la factura pasa a PENDIENTE (llega al almacén) con el pin ya recibido y la ventana abierta (`ReaccionesFactura`, `AvisoB4b`).
- `[Seguro]` Cuando la factura pasa a ASIGNADA (paquete asignado a un mensajero), la orden pasa a `EN_RUTA` **sin enviar mensaje** (`ReaccionesFactura`). Si se quita la asignación ("Quitar"), vuelve a `LISTA_PARA_RUTA` o `EN_CONVERSACION`.
- `[Seguro]` Hoy existe la recoordinación tras una devolución con la ventana abierta (B11: "No pudimos entregar tu paquete de {empresa}. ¿Estarás disponible para recibirlo entre las {inicio} y las {fin}?", en tú, solo con ruta de hoy; de noche se aplaza al inicio de la ventana del siguiente día hábil; con la ventana cerrada se usa T2 o T3; ADR 009 §2.10).
- `[Seguro]` Decisión del dueño (P-05): el nombre del mensajero sale de la relación orden–mensajero que la base de datos guarda al asignar la orden a un delivery. `[Probable]` Esa relación ya se lee para la vista del mensajero (`MENSAJERO_NOMBRE`, ADR 010, migración 026).
- `[Seguro]` El dueño confirmó que **sí se entrega los domingos** y que el calendario de rutas está bien.
- `[Probable]` El mensaje 1 salió a las 7:42 PM porque estaba activa la ventana de pruebas (ADR 008). En producción la T1 sale de 08:00 a 17:55, pero fuera de las rutas de hoy ofrece la R1 del siguiente día de entrega. Por eso el problema del día también existe en producción.
- `[Seguro]` Decisión del dueño (P-07): la conversación arranca cuando el paquete se retira en el comercio, para ganar tiempo durante el traslado a SLS. El cliente no debe enterarse de la llegada al almacén.
- `[Seguro]` Hoy un texto libre del cliente que no corresponde a otra respuesta abre el menú B1; si el pedido ya fue entregado o cerrado, el bot tiene el texto M13 ("Este pedido ya fue entregado o cerrado…").
- `[Seguro]` (dato del dueño, rev. 3.1) En la práctica no ocurren transferencias rechazadas.
- `[Seguro]` El sticker sin respuesta ya está resuelto en el fix #154; no forma parte de esta spec.

## 3. Textos y comportamiento

### 3.0 Reglas generales
**Nuevas versiones, nunca modificar las actuales (DECIDIDO, rev. 3).**
- No se modifican las plantillas ni los textos actuales. Todo cambio de texto de esta spec se hace creando una **nueva versión**:
  - **Plantillas de Meta:** nueva plantilla (v3) junto a la actual; la v2 no se edita ni se borra.
  - **Textos del bot guardados en la base de datos:** nueva versión o nueva clave; no se sobrescribe el valor existente ni se editan migraciones ya aplicadas.

**Activación (DECIDIDO, rev. 3.1 y rev. 3.3).**
- La T1 v3 se activa **automáticamente cuando Meta la aprueba**, y en ese momento la v2 deja de usarse (queda registrada, sin borrar).
- **Todos los textos nuevos del bot de esta spec** (B2, B14, B16, B17, B18 en el aviso en ruta, B19, acuse, respuesta a texto libre, paso al personal sin órdenes activas, versiones sin línea de baja y el resto del rediseño) se activan **junto con la T1 v3, en el mismo momento en que Meta la aprueba; nunca antes**. Hasta entonces el bot usa los textos y el comportamiento actuales, incluidos sus pies de baja.
- La plantilla opcional del aviso en ruta fuera de la ventana (HU-12) se activa cuando Meta la aprueba.
- Cómo se versionan técnicamente los textos que hoy no están en la base de datos (pie de baja, B1, B2, B17) lo define el architect.

**Trato de "usted" (DECIDIDO, rev. 3.1).** Todos los textos nuevos de esta spec van en "usted". Los textos actuales que no tienen nueva versión en esta iteración no cambian.

**Línea de baja (DECIDIDO, rev. 3.2).** "Responda BAJA si no desea recibir más mensajes" va **solo como pie (footer) de la plantilla T1 v3**. Desde la activación, el bot **no la añade en ningún otro mensaje**. La palabra "BAJA" escrita por el cliente sigue funcionando como hoy.

### 3.1 Plantilla T1 v3 (nueva; requiere aprobación de Meta) — APROBADA por el dueño
Estructura completa aprobada de `delivery_coordination_first_v3` (nombre sugerido; lo confirma el architect):
- **Categoría:** UTILITY. **Idioma:** Spanish (DOM), `es_DO`. **Formato de variables:** con nombre (`NAMED`), igual que la v2.
- **Encabezado (TEXT), idéntico a la v2:**
```text
Hola {{customer_name}}, somos Smart Logistic Solution
```
- **Cuerpo (en usted, con el día; conserva 👋🚚 como la v2):**
```text
👋🚚 Tenemos un paquete de {{company_name}} listo para entregar.

🕒 ¿Estará disponible para recibirlo {{dia_entrega}} entre las {{rango_inicio}} y las {{rango_fin}}?

👇 Toque una opción para responder.
```
- **Pie (footer, nuevo respecto a la v2):**
```text
Responda BAJA si no desea recibir más mensajes
```
- **Botones de respuesta rápida:** 1 `Sí`, 2 `No` (los mismos de la v2).

| Componente | Variable | Contenido | Origen | Ejemplo para Meta |
|---|---|---|---|---|
| Encabezado | `{{customer_name}}` | Primer nombre del cliente | Igual que la v2 (sin cambios) | `Alejandro` |
| Cuerpo | `{{company_name}}` | Comercio o grupo | Igual que la v2 | `MANDADOS SLS` |
| Cuerpo | `{{dia_entrega}}` | Día de la entrega de la ruta ofrecida | Nuevo (regla de 3.1.1) | `mañana domingo 13/12` |
| Cuerpo | `{{rango_inicio}}` | Inicio del rango | Igual que la v2 | `11:30 AM` |
| Cuerpo | `{{rango_fin}}` | Fin del rango | Igual que la v2 | `2:30 PM` |

Ejemplo completo para la revisión de Meta: "Hola Alejandro, somos Smart Logistic Solution / 👋🚚 Tenemos un paquete de MANDADOS SLS listo para entregar. / 🕒 ¿Estará disponible para recibirlo mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM? / 👇 Toque una opción para responder. / (pie) Responda BAJA si no desea recibir más mensajes."

- `[Seguro]` Diferencias con la v2: en el cuerpo, `{{dia_entrega}} ` delante de "entre las", "¿Estarás" → "¿Estará" y "Toca" → "Toque"; se añade el pie. El encabezado y los botones no cambian.
- `[Seguro]` El nombre "Smart Logistic Solution" se mantiene (decisión del dueño).
- `[Probable]` Meta exige que el cuerpo no empiece ni termine con una variable. Esta propuesta cumple.
- `[Especulando]` Meta podría considerar alta la proporción de variables del cuerpo (4); el plan B está en P-02.

#### 3.1.1 Regla del día (`{{dia_entrega}}`)
| Fecha de la ruta ofrecida respecto a la fecha del envío (hora de RD) | Valor | Ejemplo |
|---|---|---|
| El mismo día | `hoy {día} {d/m}` | `hoy sábado 12/12` |
| El día siguiente | `mañana {día} {d/m}` | `mañana domingo 13/12` |
| Más adelante (por ejemplo, tras un feriado) | `el {día} {d/m}` | `el martes 15/12` |

El día de la semana va en minúscula y la fecha con el formato vigente (`FechaCorta`: "domingo 13/12").

#### 3.1.2 Activación (DECIDIDO)
- La T1 v3 se usa **automáticamente** desde que Meta la aprueba (`APPROVED`), sin acción de un administrador, y con ella todos los textos nuevos del bot (3.0).
- En ese momento la T1 v2 deja de usarse para nuevos envíos; queda registrada y sin cambios.
- Si después la v3 se pausa o Meta la rechaza o la pausa, qué plantilla y qué textos se usan queda en P-04.

### 3.2 Filas de la lista de rutas (B17, nueva versión)
- **Formato de cada fila:** `{Día abreviado} {d/m} · {inicio}–{fin} {AM/PM}`, por ejemplo `Dom 13/12 · 3:30–6:30 PM`.
- **Abreviaturas:** Lun, Mar, Mié, Jue, Vie, Sáb y Dom.
- `[Seguro]` Límite de una fila: 24 caracteres. `Dom 13/12 · 3:30–6:30 PM` y `Dom 13/12 · 6:00–9:00 PM` tienen 24. `Dom 13/12 · 1:30–4:30 PM` cabe.
- `[Seguro]` **Problema:** el rango de R1 cruza el mediodía. `Dom 13/12 · 11:30 AM–2:30 PM` tiene 28 caracteres y no cabe. Con 2 días de 2 cifras ("13/12") tampoco cabe ninguna variante que repita AM y PM. Formato alternativo en P-01.
- El texto del mensaje ("Entendido. Estas son las próximas rutas disponibles:"), el botón "Ver horarios" y la opción "Otro día" no cambian. La nueva versión va sin línea de baja (3.0).
- La misma lista (con el día) se usa desde el botón "No estaré disponible" de 3.7 y en el reinicio de coordinación tras una devolución (3.10).

### 3.3 Agradecimiento tras recibir la ubicación (nueva versión de B16) — corregida en rev. 3.4
Nueva versión del texto; el `CONFIRMACION_TEXTO` actual queda intacto (§3.0). Texto **aprobado por el dueño (confirmado el 13/12/2026)**: solo la primera frase, sin los párrafos del mensajero ni la frase de agradecimiento por la confianza:
```text
📦✅ ¡Gracias por la información!
```
- Si la ruta se reasignó, el aviso B16R ("La ruta de las {hora} ya salió. Su entrega queda en la ruta de {inicio} a {fin}{día}.") se mantiene delante del agradecimiento, como hoy.

### 3.4 Aviso "en ruta" (mensaje nuevo; código provisional B20)
**Variante A: orden contra entrega** (no pagada) sin pregunta previa, con los botones [Efectivo] [Transferencia]. Dos líneas separadas por un solo salto de línea (sin línea en blanco):
```text
🚚 Su orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.
👁️ Notamos que su orden es para *pagar al recibir*. ¿Cómo va a pagar?
```

**Variante C: orden ya pagada o sin parte de pago**, sin botones: solo la primera línea. Se usa cuando la orden ya está pagada, cuando la pregunta ya se hizo, cuando el cliente ya recibió las cuentas (B14) o cuando el interruptor de pago está apagado:
```text
🚚 Su orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.
```

- La variante B ("✅ Tu orden ya está pagada…") **se eliminó en la rev. 3**: no se envía ningún mensaje de "orden ya pagada". Se conserva la letra C para no confundir con revisiones anteriores.
- `{NOMBRE_MENSAJERO}` = nombre del mensajero de la relación orden–mensajero guardada al asignar la orden a un delivery (DECIDIDO, P-05). Formato: primer nombre (PROPUESTA, P-05).
- Sin nombre (PROPUESTA, P-05): "🚚 Su orden está en ruta con nuestro mensajero."
- La segunda línea de la variante A es una **nueva versión** de la pregunta de pago (B18). El valor actual de `PAGO_PREGUNTA_TEXTO` queda intacto (§3.0).

### 3.5 Respuestas a la pregunta de pago
- **Efectivo:** nueva versión corta de B19 (APROBADA). El valor actual de `PAGO_EFECTIVO_TEXTO` queda intacto (§3.0):
```text
💵 ¡Perfecto! Tenga el efectivo listo al recibir su pedido.
```
- **Transferencia:** B14 (cuentas bancarias), nueva versión de 3.9. Después, el acuse y el flujo de confirmación de 3.6.

### 3.6 Comprobante y confirmación de la transferencia
**Acuse al cliente (único mensaje al cliente en este flujo).** Nueva versión del acuse:
```text
¡Gracias! Recibimos su comprobante 📸.
```
El acuse actual ("Recibimos su comprobante 📸. Lo validaremos y seguimos con la entrega de su pedido 🚚.") queda intacto (§3.0).

**Sin mensajes de resultado al cliente.** No se envía "pago confirmado" ni "pago rechazado". Motivo del dueño: muchas veces el cliente transfiere con el mensajero en la puerta.

**Flujo interno (DECIDIDO; sin mensajes al cliente):**
- **Estado de pago separado del de la orden:** PENDIENTE → POR_CONFIRMAR → CONFIRMADO. La orden sigue `EN_RUTA` en todo momento.
- **Cola "Pagos por confirmar"** en el panel, con el comprobante, el monto y la acción Confirmar.
- **Registro:** la confirmación queda registrada en la orden, con el usuario y la fecha.
- **Mensajero:** ve en su perfil el estado de pago de su orden y recibe en tiempo real cada cambio (mismo mecanismo de tiempo real que el resto del sistema).
- **Regla de entrega:** el mensajero espera en la ubicación hasta que la administración confirme la transferencia en el sistema.
- **Pago rechazado: fuera de alcance** (en la práctica no ocurre).
- Quién puede confirmar, si se compara el monto del comprobante con el de la factura y qué pasa con varios comprobantes de una orden los define el architect en el ADR como valor por defecto razonable.

### 3.7 Mensaje libre del cliente (nueva versión de la respuesta por defecto; reemplaza al menú B1 en este caso)
Aplica cuando el cliente escribe un texto y no corresponde otra respuesta del bot. El menú B1 actual queda intacto (§3.0).

**Caso 1: el cliente tiene al menos una orden activa o pendiente** → respuesta con estado:
```text
👋 Hola nuevamente {{NOMBRE_CLIENTE}}. El estado actual de su orden es: {{ESTADO_CLIENTE}}.
```

**Caso 2: el cliente no tiene ninguna orden activa ni pendiente (DECIDIDO, rev. 3.2)** → el bot **no responde nada**. La conversación pasa directamente al personal interno (bandeja humana) y queda visible como pendiente de atención para que un agente le responda. Cómo se notifica al personal lo define el architect.

**Orden activa o pendiente** = toda orden de coordinación que aún no está entregada, cancelada ni cerrada sin coordinación: sin ubicación, programada, reprogramada, en pausa de ayuda, asignada a un mensajero o **devuelta a SLS con la coordinación reiniciada (3.10)**.

**Botones del caso 1 (DECIDIDO, rev. 3.1):**
| Situación de la orden | Botones |
|---|---|
| Antes de la asignación a un mensajero, sin ubicación | `Enviar ubicación`, `No estaré disponible`, `Pedir ayuda` |
| Antes de la asignación a un mensajero, con ubicación | `Cambiar ubicación`, `No estaré disponible`, `Pedir ayuda` |
| Asignada a un mensajero (`EN_RUTA`) | Solo `Pedir ayuda` |

Una orden devuelta con la coordinación reiniciada usa la fila que corresponda al punto de coordinación en que esté (3.10).

| Botón | Qué hace |
|---|---|
| `Enviar ubicación` | Pide la ubicación (B2, nueva versión de 3.8) |
| `Cambiar ubicación` | Pide una nueva ubicación (B2, nueva versión de 3.8; detalle en P-18) |
| `No estaré disponible` | Envía la lista de rutas futuras con el día (3.2) |
| `Pedir ayuda` | Flujo de ayuda (P-18) |

- `[Probable]` Los títulos caben en el límite de 20 caracteres de un botón de WhatsApp ("No estaré disponible" tiene exactamente 20).
- Sin la línea de baja (3.0).
- `{{NOMBRE_CLIENTE}}`: primer nombre, igual que `{{customer_name}}` de la T1.

#### 3.7.1 Etiquetas de estado (`{{ESTADO_CLIENTE}}`)
**Las etiquetas NO son mensajes independientes:** el bot no las envía por sí solas ni avisa al cliente cuando cambia el estado. Son solo el valor de `{{ESTADO_CLIENTE}}` dentro de la respuesta del caso 1 de 3.7, que se envía únicamente cuando el cliente escribe y tiene una orden activa o pendiente. Van en usted, nunca muestran el estado interno y nunca revelan que el paquete está en el almacén de SLS.

| Situación de la orden | Valor de `{{ESTADO_CLIENTE}}` | Estado |
|---|---|---|
| Sin ubicación | `Pendiente de su ubicación` | APROBADA |
| Con ubicación y ruta asignada (incluye paquete en traslado o en almacén) | `Programada para el {día} {rango}` (ej.: `Programada para el domingo 13/12 de 3:30 PM a 6:30 PM`) | APROBADA |
| Asignada a un mensajero (`EN_RUTA`) | `En ruta con nuestro mensajero {nombre}` | APROBADA |
| El cliente indicó que no estará disponible | `Reprogramada para el {día}` | APROBADA |
| Pausa por pedido de ayuda | `Un miembro de nuestro equipo le contactará` | APROBADA |

- **Entregada y cancelada: sin etiqueta** (rev. 3.2). Una orden entregada o cancelada no es activa; si es la única del cliente, aplica el caso 2.
- **Devuelta a SLS (DECIDIDO, rev. 3.3):** no tiene etiqueta propia. Al reiniciarse la coordinación (3.10), se usa la etiqueta del punto de coordinación en que esté la orden (por ejemplo, `Pendiente de su ubicación` o `Programada para el {día} {rango}`).

**Varias órdenes activas o pendientes del mismo celular (PROPUESTA, P-16).** No es un mensaje aparte: es la misma respuesta del caso 1, con una línea por orden activa o pendiente (las entregadas y canceladas no se listan):
```text
👋 Hola nuevamente {{NOMBRE_CLIENTE}}. El estado actual de sus órdenes es:
• {comercio 1}: {etiqueta 1}
• {comercio 2}: {etiqueta 2}
```
- Si las órdenes están agrupadas en la misma coordinación (mismo grupo), se muestran como una sola línea.
- Botones: los de la orden menos avanzada (por ejemplo, si una está sin ubicación, se ofrece `Enviar ubicación`); si todas están asignadas a un mensajero, solo `Pedir ayuda`.

### 3.8 Solicitud de ubicación (nueva versión de B2)
Nueva versión con emojis y **sin la línea de baja**. El texto actual de B2 queda intacto (§3.0).
```text
📍 Comparta la ubicación donde va a recibir su paquete.

📲 Puede enviar su ubicación actual o elegir otro punto en el mapa. 🗺️
```
- Sigue siendo una solicitud de ubicación: el cliente ve el botón de WhatsApp para enviar su ubicación, como hoy.
- Se usa desde la T1 (tras "Sí" o tras elegir horario), desde los botones "Enviar ubicación" y "Cambiar ubicación" de 3.7 y en el reinicio de coordinación (3.10).
- B8 ("No pudimos leer esa ubicación…") no cambia de texto en esta iteración, salvo la nueva versión sin la línea de baja (3.0).

### 3.9 Formas de pago por transferencia (nueva versión de B14)
Nueva versión que **quita la pregunta redundante "¿Pagaste por transferencia?"**, **pasa el texto a usted** y **acorta la petición del comprobante**. Las advertencias, los separadores y las cuentas bancarias quedan igual. El valor actual de `PAGO_MENSAJE_TEXTO` y el texto por defecto quedan intactos (§3.0).

Texto completo resultante (`{{CUENTAS}}` = el bloque actual de cuentas de la empresa, sin cambios: desde "🏢 *CUENTAS DE LA EMPRESA*" hasta la última cuenta; no se copian datos bancarios en esta spec):
```text
💳 *PAGUE AL RECIBIR SU PEDIDO*
Puede pagar en efectivo o por transferencia bancaria. 🙌

⚠️ *Importante sobre las transferencias*
Solo aceptamos transferencias entre cuentas del *mismo banco* (ej. de Popular a Popular).
❌ No aceptamos transferencias interbancarias.
❌ No aceptamos pagos desde *Mío (Banreservas)* ni *Toke*.

━━━━━━━━━━━━━━━
{{CUENTAS}}

━━━━━━━━━━━━━━━
📸 Envíenos el comprobante por este chat.

¡Gracias por su compra! 💙
```

Cambios exactos respecto al texto actual:
| Texto actual | Nueva versión | Motivo |
|---|---|---|
| `💳 *PAGA AL RECIBIR TU PEDIDO*` | `💳 *PAGUE AL RECIBIR SU PEDIDO*` | usted |
| `Puedes pagar en efectivo o por transferencia bancaria. 🙌` | `Puede pagar en efectivo o por transferencia bancaria. 🙌` | usted |
| `📸 *¿Pagaste por transferencia?*` + salto de línea + `Envíanos el comprobante por este chat. Así validamos tu pago y seguimos con la entrega. 🚚` | `📸 Envíenos el comprobante por este chat.` | pregunta redundante y frase final quitadas, usted |
| `¡Gracias por tu compra! 💙` | `¡Gracias por su compra! 💙` | usted |

- `[Seguro]` Las advertencias, los separadores y el bloque de cuentas no cambian.
- Si el valor guardado de `PAGO_MENSAJE_TEXTO` en un entorno difiere del texto por defecto, qué base se usa para la nueva versión se decide en P-22.

### 3.10 Reinicio de la coordinación tras una entrega no completada (DECIDIDO, rev. 3.3)
Cuando una orden ya coordinada con el cliente no se pudo entregar:
- la orden vuelve al almacén (`DEVUELTA_A_SLS`) y se registra como **pendiente**;
- el bot **reinicia el proceso de coordinación dentro de la ventana de 24 h**: vuelve a ofrecer rutas (con el día, 3.2) y a pedir o confirmar la ubicación (3.8), con **mensajes libres, sin plantilla**, si la ventana está abierta;
- desde ese momento la orden sigue el flujo normal (agradecimiento 3.3, aviso en ruta 3.4, pago 3.5 y 3.6);
- si el cliente escribe, la etiqueta de `{{ESTADO_CLIENTE}}` es la del punto de coordinación en que esté (3.7.1).

**Para el architect:**
- Qué pasa si la ventana de 24 h está cerrada al registrarse la devolución (plantilla, espera o paso al personal) lo define el architect.
- `[Seguro]` Hoy la recoordinación tras devolución usa B11 (en tú, solo ruta de hoy, aplazado de noche; §2.2). El architect decide si el reinicio reutiliza esa lógica o la sustituye; cualquier texto nuevo para el reinicio va en usted, sin línea de baja, y se presenta al dueño en el ADR.
- Si la orden ya tenía forma de pago elegida o comprobante, si se conservan en el reinicio lo propone el architect.

## 4. Historias de usuario y criterios de aceptación

### HU-01 Plantilla inicial con el día de la entrega (Must)
Como cliente, quiero que el primer mensaje diga qué día es la entrega, para no confundir "entre las 11:30 AM y las 2:30 PM" de mañana con hoy.

```gherkin
Escenario: Envío por la noche con ruta del día siguiente
  Dado la T1 v3 APROBADA en Meta
  Y una orden de "Alejandro Pérez" de "MANDADOS SLS" cuya ruta ofrecida es R1 del domingo 13/12
  Cuando el bot envía la T1 el sábado 12/12 a las 19:42
  Entonces el encabezado dice "Hola Alejandro, somos Smart Logistic Solution"
  Y el cuerpo empieza con "👋🚚 Tenemos un paquete de MANDADOS SLS listo para entregar."
  Y el cuerpo dice "¿Estará disponible para recibirlo mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM?"
  Y el cuerpo termina con "👇 Toque una opción para responder."
  Y el pie es "Responda BAJA si no desea recibir más mensajes"
  Y lleva 2 botones: "Sí" (índice 0) y "No" (índice 1)

Escenario: Encabezado idéntico a la v2
  Entonces el encabezado de la T1 v3 es, carácter por carácter, "Hola {{customer_name}}, somos Smart Logistic Solution"
  Y usa la misma variable {{customer_name}} con el mismo origen que la v2

Escenario: Cambios del cuerpo
  Entonces las únicas diferencias entre los cuerpos de la v2 y la v3 son {{dia_entrega}} delante de "entre las", "Estará" en lugar de "Estarás" y "Toque" en lugar de "Toca"
  Y el cuerpo de la v3 tiene 4 variables: company_name, dia_entrega, rango_inicio y rango_fin
  Y el cuerpo no contiene "BAJA"

Escenario: Ruta del mismo día
  Dado una ruta ofrecida R3 del sábado 12/12
  Cuando la T1 v3 se envía el sábado 12/12 a las 09:40
  Entonces {{dia_entrega}} vale "hoy sábado 12/12"

Escenario: Ruta tras un feriado
  Dado que el lunes 14/12 es feriado y la ruta ofrecida es R1 del martes 15/12
  Cuando la T1 v3 se envía el domingo 13/12 a las 19:00
  Entonces {{dia_entrega}} vale "el martes 15/12"

Escenario: Domingo como día de entrega
  Dado que la ruta ofrecida es del domingo
  Entonces {{dia_entrega}} muestra "domingo" y el rango de esa ruta (el calendario actual no cambia)

Escenario: Coherencia con los botones
  Cuando el cliente pulsa "Sí" o "No" en la T1 v3
  Entonces el bot responde igual que con la T1 v2 (HU-02 y HU-03 de la spec T1 Sí/No), con la ruta y la fecha que vio el cliente

Escenario: Ventana de pruebas
  Dado la ventana de pruebas activa y la T1 v3 en uso
  Entonces la T1 v3 también dice el día (deja de aplicar la excepción D-A10 del ADR 009 para la v3)
```

### HU-02 Convivencia de la T1 v2 y la v3 (Must)
Como dueño, quiero seguir usando la plantilla actual mientras Meta revisa la v3 y que el cambio ocurra solo cuando Meta la apruebe, para no detener la coordinación.

```gherkin
Escenario: v3 sin aprobar
  Dado la T1 v3 en estado PENDING, REJECTED, PAUSED o DISABLED en Meta
  Cuando se envía una T1
  Entonces se usa la T1 v2
  Y 0 órdenes reciben la T1 v3

Escenario: Activación automática al aprobarse
  Dado la T1 v3 en PENDING
  Cuando Meta la aprueba (APPROVED)
  Entonces, sin acción de un administrador, la T1 v3 se usa en el 100 % de los envíos de T1 desde ese momento
  Y la T1 v2 deja de usarse para nuevos envíos
  Y las órdenes que ya recibieron la T1 v2 no reciben otra T1

Escenario: La v2 no se toca
  Entonces el encabezado, el cuerpo, las variables, los botones y el registro de la T1 v2 no cambian ni se borran

Escenario: Botones de ambas versiones
  Cuando un cliente pulsa "Sí" o "No" de una T1 v2 enviada antes del cambio
  Entonces el bot responde según la ruta y la fecha de ese mensaje

Escenario: El cambio queda registrado
  Cuando cambia la plantilla en uso
  Entonces el historial de configuración registra la plantilla anterior, la nueva, "Meta" como origen y la fecha
```
Qué plantilla y qué textos se usan si la v3, ya aprobada, se pausa o Meta la rechaza después queda en P-04.

### HU-03 Lista de rutas con el día en cada opción (Must)
Como cliente, quiero ver el día en cada horario de la lista, para elegir sin dudar de qué fecha es.

```gherkin
Escenario: Rutas del día siguiente
  Dado que el cliente pulsa "No" el sábado 12/12 a las 19:43 sobre una oferta de R1 del domingo 13/12
  Cuando el bot envía la lista B17 (nueva versión)
  Entonces cada fila de horario empieza con el día abreviado y la fecha, por ejemplo "Dom 13/12 · 3:30–6:30 PM"
  Y la opción "Otro día" se mantiene
  Y el mensaje no lleva la línea de baja

Escenario: Rutas de hoy
  Dado rutas disponibles hoy sábado 12/12
  Entonces las filas muestran "Sáb 12/12 · …" (no la palabra "Hoy" en lugar de la fecha)

Escenario: Límite de longitud
  Entonces el título de cada fila tiene 24 caracteres o menos
  Y en el 100 % de las filas el cliente ve el día y el rango completo (inicio y fin con AM/PM), en el título o en la descripción según P-01

Escenario: Sin cambio de reglas
  Entonces las rutas que se ofrecen, el orden, "Otro día" y lo que pasa al elegir siguen las reglas vigentes (HU-03 de la spec T1 Sí/No)
```

### HU-04 Línea de baja solo en el pie de la T1 v3 (Must)
Como cliente, quiero ver la opción de darme de baja una vez y no en cada mensaje, para que la conversación no parezca repetitiva.

```gherkin
Escenario: Pie de la T1 v3
  Dado la T1 v3 enviada
  Entonces su pie es "Responda BAJA si no desea recibir más mensajes"

Escenario: Antes de la aprobación de la T1 v3
  Dado la T1 v3 aún no aprobada por Meta
  Cuando el bot envía cualquier mensaje libre
  Entonces usa los textos actuales, con su línea de baja como hoy
  Y 0 textos nuevos de esta spec se envían

Escenario: Después de la aprobación de la T1 v3
  Dado la T1 v3 aprobada por Meta
  Cuando el bot envía B2, B8, B13, B17, el aviso en ruta, la pregunta de pago, B6, B6U, B7, B11, la respuesta a texto libre o un mensaje del reinicio de coordinación
  Entonces ningún mensaje contiene "BAJA"

Escenario: Conteo
  Entonces en cada coordinación iniciada con la T1 v3 la línea de baja aparece exactamente 1 vez (el pie de la plantilla)

Escenario: Textos actuales intactos (regla §3.0)
  Entonces los textos sin la línea de baja son versiones nuevas
  Y los textos actuales con la línea de baja siguen guardados sin cambios

Escenario: BAJA sigue funcionando
  Dado un mensaje sin la línea de baja
  Cuando el cliente escribe "BAJA"
  Entonces se aplica la baja vigente y el bot responde M10
```
Las plantillas T2 y T3 v2 conservan su texto aprobado en Meta (sin cambios en esta iteración).

### HU-05 Agradecimiento al recibir la ubicación, sin hablar del mensajero (Must) — corregida en rev. 3.4
Como cliente, quiero un agradecimiento corto al enviar mi ubicación, para no esperar una llamada del mensajero antes de tiempo.

```gherkin
Escenario: Pin válido
  Dado la nueva versión del agradecimiento activa
  Cuando el cliente envía un pin válido y la orden queda lista para ruta o con el paquete aún sin llegar al almacén
  Entonces en 1 minuto o menos el bot envía exactamente "📦✅ ¡Gracias por la información!"
  Y el texto no contiene las palabras "mensajero", "comunicando" ni "confianza"

Escenario: Pin tras el corte de la ruta elegida
  Entonces el mensaje es B16R seguido de "📦✅ ¡Gracias por la información!", en un solo mensaje, como hoy

Escenario: Confirmación por "Sí, misma ubicación" (B13)
  Entonces se confirma con el mismo texto 3.3

Escenario: Texto actual intacto (regla §3.0)
  Dado que CONFIRMACION_TEXTO tiene guardado el texto actual
  Cuando se publica este cambio
  Entonces el valor guardado de CONFIRMACION_TEXTO no cambia
  Y el texto 3.3 queda como nueva versión
  Y mientras la T1 v3 no esté aprobada, el bot sigue enviando el texto actual
```

### HU-06 La pregunta de pago ya no sale tras la ubicación (Must)
Como dueño, quiero que el pago no se pregunte al recibir la ubicación, para preguntarlo cuando la orden ya va en camino.

```gherkin
Escenario: Pin válido de una orden no pagada
  Cuando el cliente envía un pin válido
  Entonces el bot envía solo el texto 3.3
  Y 0 preguntas de pago (B18) y 0 mensajes con cuentas (B14)

Escenario: Medición
  Entonces desde la activación el 0 % de las B18 se envía en respuesta a un pin
```

### HU-07 Aviso "en ruta" con el mensajero y la pregunta de pago (Must)
Como cliente, quiero saber que mi orden salió y con qué mensajero, y en ese momento decir cómo voy a pagar, para tener el pago listo al recibir.

```gherkin
Escenario: Orden contra entrega asignada a un mensajero
  Dado una orden coordinada (con pin) cuya factura no está pagada (PAGO vacío o TOTAL > PAGO)
  Y el interruptor de pago encendido
  Cuando la factura pasa a ASIGNADA con el mensajero "Juan Pérez"
  Entonces se envía un único mensaje con la variante A (3.4):
    """
    🚚 Su orden está en ruta con nuestro mensajero Juan.
    👁️ Notamos que su orden es para *pagar al recibir*. ¿Cómo va a pagar?
    """
  Y las 2 líneas van separadas por un solo salto de línea, sin línea en blanco
  Y los botones "Efectivo" y "Transferencia"
  Y el Historial registra el aviso en ruta y la pregunta de pago enviada

Escenario: Origen del nombre del mensajero (DECIDIDO, P-05)
  Entonces {NOMBRE_MENSAJERO} sale de la relación orden–mensajero guardada al asignar la orden a un delivery
  Y con la propuesta de P-05 se muestra el primer nombre ("Juan")

Escenario: Sin nombre del mensajero (PROPUESTA, P-05)
  Dado que la relación orden–mensajero no tiene nombre
  Entonces la primera línea dice "🚚 Su orden está en ruta con nuestro mensajero."

Escenario: Una sola pregunta por orden
  Dado que la orden ya recibió la pregunta de pago o las cuentas (B14)
  Cuando la factura pasa a ASIGNADA
  Entonces se envía la variante C (solo la primera línea, sin botones)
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

Escenario: Pregunta actual intacta (regla §3.0)
  Entonces el valor guardado de PAGO_PREGUNTA_TEXTO no cambia
```

### HU-08 Aviso "en ruta" para órdenes ya pagadas (Must)
Como cliente que ya pagó, quiero que el aviso no hable de pago, para no creer que me cobran dos veces.

```gherkin
Escenario: Factura pagada
  Dado TOTAL y PAGO presentes y TOTAL <= PAGO
  Cuando la factura pasa a ASIGNADA
  Entonces se envía solo la primera línea: "🚚 Su orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.", sin botones
  Y 0 mensajes con el texto "ya está pagada"
  Y 0 mensajes con "👁️" o "pagar al recibir"
  Y 0 preguntas de pago y 0 mensajes con cuentas
```

### HU-09 Efectivo, Transferencia y comprobantes desde el aviso en ruta (Must)
Como cliente, quiero que al elegir la forma de pago me llegue la información que necesito, para pagar sin pasos nuevos.

```gherkin
Escenario: Efectivo
  Cuando el cliente pulsa "Efectivo" en el aviso en ruta
  Entonces en 1 minuto o menos recibe "💵 ¡Perfecto! Tenga el efectivo listo al recibir su pedido." una sola vez y 0 mensajes con cuentas
  Y el Historial registra "Forma de pago elegida: Efectivo"

Escenario: Transferencia
  Cuando el cliente pulsa "Transferencia"
  Entonces en 1 minuto o menos recibe B14 en la nueva versión de 3.9 (como máximo 1 vez por orden)
  Y desde ese momento sus comprobantes se guardan y se ven en el Historial con las reglas de ADR 007
  Y cada comprobante sigue el flujo de HU-14

Escenario: Cambia de opción
  Dado que pulsó "Efectivo"
  Cuando después pulsa "Transferencia"
  Entonces recibe B14 y el Historial registra el cambio (regla vigente)

Escenario: Comprobante sin haber elegido Transferencia
  Cuando el cliente envía una imagen o un PDF sin haber recibido B14
  Entonces se comporta como hoy (no se guarda)

Escenario: B19 actual intacto (regla §3.0)
  Entonces el valor guardado de PAGO_EFECTIVO_TEXTO no cambia
```

### HU-10 No avisar al cliente de la llegada al almacén (Must)
Como cliente, quiero no recibir un aviso de almacén que repite lo que ya sé, para recibir solo mensajes útiles.

Decisión del dueño (P-07): la conversación arranca cuando el paquete se retira en el comercio, y el cliente no debe enterarse de la llegada al almacén. Rev. 3: se elimina el caso "paquete que llega tarde para la ruta elegida"; no se registra ni se notifica nada.

```gherkin
Escenario: El paquete llega al almacén con el pin ya recibido
  Dado una orden con pin y la factura que pasa a PENDIENTE
  Entonces la orden queda lista para ruta con la regla vigente
  Y el bot envía 0 mensajes (ni B4b ni otro aviso)

Escenario: Medición
  Entonces desde la activación se envían 0 mensajes B4b y 0 avisos de cambio de ruta por llegada al almacén
```

### HU-11 Transición de las órdenes en curso (Must)
Como despachador, quiero que las órdenes que ya están a mitad de la coordinación al activar el cambio terminen sin mensajes repetidos, para no confundir a los clientes.

```gherkin
Escenario: Orden que ya recibió la pregunta de pago
  Dado una orden que recibió B18 antes de la activación
  Cuando su factura pasa a ASIGNADA
  Entonces recibe la variante C (sin una segunda pregunta)

Escenario: Orden con pin y sin pregunta
  Dado una orden con pin sin B18 (por ejemplo, porque falló o la ventana estaba cerrada)
  Cuando su factura pasa a ASIGNADA
  Entonces recibe la variante A si no está pagada, o la variante C si está pagada

Escenario: Botones antiguos
  Cuando un cliente pulsa "Efectivo" o "Transferencia" de una B18 enviada antes de la activación
  Entonces el bot responde con la nueva versión de B19 o B14
```

### HU-12 Plantilla aprobada para el aviso en ruta fuera de la ventana de 24 h (Should)
Como dueño, quiero que el aviso en ruta llegue aunque el cliente no haya escrito en las últimas 24 h, para que ningún cliente contra entrega se quede sin la pregunta de pago.

```gherkin
Escenario: Ventana cerrada con plantilla aprobada
  Dado una plantilla UTILITY del aviso en ruta APROBADA en Meta (variantes A y C de 3.4, con los botones Efectivo/Transferencia en la A)
  Y la ventana de 24 h cerrada
  Cuando la factura pasa a ASIGNADA
  Entonces el aviso se envía con la plantilla y los botones funcionan igual que en el mensaje libre

Escenario: Plantilla sin aprobar
  Entonces se aplica el escenario "Ventana de 24 h cerrada" de HU-07
```
La plantilla se activa automáticamente al aprobarla Meta. Si lleva pie de baja y si cuenta para el máximo de 3 plantillas por orden y 1 por celular al día se decide en P-06.

### HU-13 Novedades y versión (Must)
- Entradas para `Notas_Version.js` con `para: ["Interno"]` (borrador; se validan con `validar-nota.mjs --proyecto`):
  - "Mejorado: el primer mensaje al cliente indica el día de la entrega. Dónde: Bot WhatsApp."
  - "Mejorado: la lista de horarios muestra el día en cada opción. Dónde: Bot WhatsApp."
  - "Mejorado: el aviso para darse de baja aparece solo en el primer mensaje. Dónde: Bot WhatsApp."
  - "Nuevo: el cliente recibe un aviso cuando su orden sale con el mensajero y ahí elige cómo pagar. Dónde: Bot WhatsApp."
  - "Mejorado: menos mensajes al cliente: se quitan el aviso de almacén y la mención del mensajero al enviar la ubicación. Dónde: Bot WhatsApp."
  - "Nuevo: lista de pagos por confirmar para validar las transferencias; el mensajero ve la confirmación al momento. Dónde: Panel y vista del mensajero."
  - "Mejorado: si el cliente escribe, el bot le indica el estado de su orden y le ofrece opciones. Dónde: Bot WhatsApp."
  - "Nuevo: si escribe un cliente sin órdenes en curso, la conversación pasa directo al personal para que le responda. Dónde: Bot WhatsApp."
  - "Mejorado: si una entrega no se pudo completar, el bot vuelve a coordinarla con el cliente. Dónde: Bot WhatsApp."
  - "Mejorado: todos los mensajes nuevos al cliente usan el trato de usted y son más cortos. Dónde: Bot WhatsApp."
- Se cambia la clave de `NOVEDADES` y se actualizan el README y los tests de novedades según las reglas del proyecto.

### HU-14 Confirmación de la transferencia por la administración (Must)
Como dueño, quiero que la administración confirme cada transferencia y que el mensajero lo vea en tiempo real en su perfil, para no entregar una orden contra entrega sin cobrar.

```gherkin
Escenario: Comprobante recibido
  Dado una orden en ruta cuyo cliente eligió "Transferencia" y recibió B14
  Cuando el cliente envía un comprobante válido al bot
  Entonces el estado de pago pasa de PENDIENTE a POR_CONFIRMAR
  Y la orden sigue EN_RUTA
  Y el bot envía solo el acuse "¡Gracias! Recibimos su comprobante 📸."

Escenario: Acuse actual intacto (regla §3.0)
  Dado la T1 v3 aún no aprobada
  Entonces el bot envía el acuse actual sin cambios

Escenario: Cola de la administración
  Cuando un usuario interno abre "Pagos por confirmar"
  Entonces ve cada orden POR_CONFIRMAR con su comprobante, el monto y la acción Confirmar

Escenario: Confirmación
  Cuando la administración confirma el pago en el sistema
  Entonces el estado de pago pasa a CONFIRMADO
  Y la orden registra la confirmación con el usuario y la fecha
  Y el perfil del mensajero muestra el nuevo estado sin recargar, en 10 segundos o menos (umbral propuesto, P-20)
  Y el cliente recibe 0 mensajes

Escenario: El mensajero espera la confirmación
  Dado una orden contra entrega con el pago POR_CONFIRMAR
  Cuando el mensajero la abre en su perfil
  Entonces ve que el pago está por confirmar y que debe esperar en la ubicación
  Y no se retira de la ubicación hasta que el pago esté CONFIRMADO
```
El pago rechazado queda fuera de alcance (§6). Quién puede confirmar, la comparación del monto y los comprobantes múltiples los define el ADR como valores por defecto razonables. El texto exacto que ve el mensajero lo define UX.

### HU-15 Nuevas versiones sin modificar plantillas ni textos actuales (Must)
Como dueño, quiero que cada cambio de texto sea una versión nueva que conviva con la actual y entre en uso junto con la T1 v3, para no perder lo que funciona ni mezclar versiones.

```gherkin
Escenario: Plantillas de Meta
  Cuando se publica esta iteración
  Entonces la T1 v2 sigue registrada y sin cambios
  Y la T1 v3 existe como plantilla aparte

Escenario: Textos guardados en la base de datos
  Dado los textos actuales guardados (por ejemplo, CONFIRMACION_TEXTO, PAGO_PREGUNTA_TEXTO, PAGO_EFECTIVO_TEXTO y PAGO_MENSAJE_TEXTO)
  Cuando se publica esta iteración
  Entonces 0 valores actuales cambian
  Y cada texto nuevo queda como nueva versión o nueva clave
  Y 0 migraciones ya aplicadas se editan

Escenario: Antes de la aprobación de la T1 v3
  Dado la versión del sistema publicada y la T1 v3 aún no aprobada por Meta
  Entonces el cliente recibe los textos y el comportamiento actuales en el 100 % de los casos
  Y 0 textos nuevos de esta spec se envían

Escenario: Activación conjunta al aprobarse la T1 v3
  Cuando Meta aprueba la T1 v3
  Entonces, en ese mismo momento y sin acción de un administrador, se activan la T1 v3 y todos los textos nuevos del bot de esta spec
  Y la T1 v2 y los textos anteriores dejan de usarse para nuevos envíos, sin borrarse
  Y el historial de configuración registra el cambio, el origen "Meta" y la fecha

Escenario: Textos en usted
  Entonces el 100 % de los textos nuevos de esta spec están en usted
  Y ninguno contiene "tu orden", "tu pedido", "tu pago", "tu compra", "Estarás", "Toca", "Envíanos", "Puedes" ni "Responde BAJA"
```
Cómo se versionan técnicamente los textos que hoy no están en la base de datos lo define el architect.

### HU-16 Mensaje libre del cliente: estado de su orden o paso al personal (Must)
Como cliente, quiero que al escribirle al bot me diga en qué va mi orden y qué puedo hacer, o que me atienda una persona si no tengo órdenes en curso, para no recibir un menú genérico.

```gherkin
Escenario: Texto libre sin ubicación
  Dado la nueva versión activa
  Y una orden de "Alejandro Pérez" sin ubicación y sin mensajero asignado
  Cuando el cliente escribe "hola" y no corresponde otra respuesta del bot
  Entonces recibe "👋 Hola nuevamente Alejandro. El estado actual de su orden es: Pendiente de su ubicación."
  Y los botones "Enviar ubicación", "No estaré disponible" y "Pedir ayuda"
  Y 0 menús B1

Escenario: Texto libre con ubicación, antes de la asignación
  Dado una orden con ubicación y sin mensajero asignado
  Cuando el cliente escribe un texto libre
  Entonces los botones son "Cambiar ubicación", "No estaré disponible" y "Pedir ayuda"

Escenario: Texto libre con la orden asignada a un mensajero
  Dado una orden asignada al mensajero "Juan Pérez"
  Cuando el cliente escribe un texto libre
  Entonces recibe "👋 Hola nuevamente Alejandro. El estado actual de su orden es: En ruta con nuestro mensajero Juan."
  Y el único botón es "Pedir ayuda"
  Y 0 botones "Cambiar ubicación" o "No estaré disponible"

Escenario: Orden devuelta con la coordinación reiniciada
  Dado una orden en DEVUELTA_A_SLS cuya coordinación se reinició y que está sin ubicación confirmada
  Cuando el cliente escribe un texto libre
  Entonces recibe la etiqueta del punto de coordinación en que está ("Pendiente de su ubicación")
  Y los botones de esa situación

Escenario: Cliente sin órdenes activas ni pendientes
  Dado un cliente cuyas órdenes están todas entregadas, canceladas o cerradas, o que no tiene órdenes
  Cuando escribe un texto libre
  Entonces el bot envía 0 mensajes (ni respuesta con estado, ni B1, ni M13)
  Y la conversación queda visible para el personal interno como pendiente de atención
  Y el mensaje del cliente queda guardado en esa conversación

Escenario: Las etiquetas no son mensajes independientes
  Cuando cambia el estado de la orden
  Entonces el bot envía 0 mensajes por ese cambio
  Y la etiqueta solo aparece como valor de {{ESTADO_CLIENTE}} la próxima vez que el cliente escriba

Escenario: Estado amigable
  Entonces {{ESTADO_CLIENTE}} es una etiqueta de la tabla de 3.7.1
  Y en el 100 % de las respuestas no aparece ningún estado interno (por ejemplo, LISTA_PARA_RUTA, EN_RUTA, PENDIENTE, ASIGNADA, DEVUELTA_A_SLS)
  Y en el 100 % de las respuestas no aparece la palabra "almacén"

Escenario: Varias órdenes activas (PROPUESTA, P-16)
  Dado 2 órdenes activas no agrupadas del mismo celular, de "Comercio A" y "Comercio B", y 1 orden entregada de "Comercio C"
  Cuando el cliente escribe un texto libre
  Entonces recibe 1 sola respuesta con una línea para "Comercio A" y otra para "Comercio B"
  Y 0 líneas para "Comercio C"

Escenario: Sin línea de baja
  Entonces la respuesta no contiene "BAJA"

Escenario: No estaré disponible
  Cuando el cliente pulsa "No estaré disponible"
  Entonces recibe la lista de rutas futuras con el día en cada fila (3.2)
  Y al elegir una ruta se aplica la regla vigente de la lista B17

Escenario: Enviar o cambiar ubicación
  Cuando el cliente pulsa "Enviar ubicación" o "Cambiar ubicación"
  Entonces recibe la nueva solicitud de ubicación de 3.8

Escenario: Pedir ayuda
  Cuando el cliente pulsa "Pedir ayuda"
  Entonces se aplica el flujo de ayuda que defina P-18
  Y el siguiente texto libre del cliente muestra "Un miembro de nuestro equipo le contactará"

Escenario: Comportamiento actual intacto antes de la aprobación (regla §3.0)
  Dado la T1 v3 aún no aprobada
  Cuando el cliente escribe un texto libre
  Entonces el bot se comporta como hoy (menú B1 o M13) sin cambios

Escenario: Tiempo de respuesta
  Entonces la respuesta del caso 1 llega en 1 minuto o menos desde el mensaje del cliente
```

### HU-17 Solicitud de ubicación con emojis y sin línea de baja (Should)
Como cliente, quiero una solicitud de ubicación más visual y sin el aviso de baja repetido, para entender de un vistazo qué debo enviar.

```gherkin
Escenario: Nueva versión activa
  Dado la T1 v3 aprobada
  Cuando el bot pide la ubicación (tras "Sí", tras elegir horario, por los botones de 3.7 o en el reinicio de 3.10)
  Entonces el cuerpo es exactamente el texto de 3.8
  Y empieza con "📍 " y contiene "📲 " y "🗺️"
  Y no contiene "BAJA"
  Y el cliente ve el botón de WhatsApp para enviar su ubicación, como hoy

Escenario: Pin tras la nueva solicitud
  Cuando el cliente envía un pin válido en respuesta a la nueva versión
  Entonces el bot sigue la regla vigente del pin (HU-05)

Escenario: Texto actual intacto (regla §3.0)
  Dado la T1 v3 aún no aprobada
  Cuando el bot pide la ubicación
  Entonces envía el texto actual de B2 sin cambios, con su línea de baja
```

### HU-18 Mensaje de cuentas sin la pregunta redundante y en usted (Should)
Como cliente que ya eligió "Transferencia", quiero que el mensaje de cuentas no me pregunte si pagué por transferencia, para recibir solo la instrucción de enviar el comprobante.

```gherkin
Escenario: Nueva versión activa
  Dado la T1 v3 aprobada
  Cuando el cliente pulsa "Transferencia"
  Entonces recibe el texto de 3.9 con el bloque de cuentas vigente en lugar de {{CUENTAS}}
  Y el texto no contiene "¿Pagaste por transferencia?" ni "Así validamos"
  Y contiene la línea "📸 Envíenos el comprobante por este chat."

Escenario: Todo lo demás igual
  Entonces, salvo los 4 cambios de la tabla de 3.9, el texto coincide carácter por carácter con la versión actual
  Y las cuentas bancarias, las advertencias y los separadores no cambian

Escenario: Comprobantes
  Dado la nueva versión de B14 enviada a la orden
  Entonces la compuerta de comprobantes funciona igual que con la versión actual (ADR 007)

Escenario: Texto actual intacto (regla §3.0)
  Dado la T1 v3 aún no aprobada
  Entonces el valor guardado de PAGO_MENSAJE_TEXTO no cambia
  Y el cliente recibe el texto actual, con la pregunta
```

### HU-19 Reinicio de la coordinación tras una entrega no completada (Must)
Como cliente cuya entrega no se pudo completar, quiero que el bot vuelva a coordinarla conmigo, para recibir mi paquete sin tener que llamar.

```gherkin
Escenario: Devolución con la ventana de 24 h abierta
  Dado una orden ya coordinada con el cliente (con pin) que no se pudo entregar
  Y la ventana de 24 h abierta
  Cuando la orden se registra como DEVUELTA_A_SLS
  Entonces la orden queda registrada como pendiente en el panel
  Y el bot reinicia la coordinación con mensajes libres: ofrece rutas con el día en cada opción (3.2) y pide o confirma la ubicación (3.8)
  Y se usan 0 plantillas de Meta para ese reinicio
  Y el primer mensaje del reinicio sale en 5 minutos o menos desde el registro de la devolución (umbral propuesto; se confirma en el ADR)

Escenario: Flujo normal tras el reinicio
  Cuando el cliente elige una ruta y envía o confirma la ubicación
  Entonces la orden sigue el flujo normal: agradecimiento (3.3), aviso en ruta al asignarse (3.4) y pago (3.5, 3.6)

Escenario: Estado para el cliente
  Cuando el cliente escribe durante el reinicio
  Entonces {{ESTADO_CLIENTE}} es la etiqueta del punto de coordinación en que está la orden (3.7.1)
  Y 0 respuestas mencionan "devuelta", "almacén" ni DEVUELTA_A_SLS

Escenario: Textos del reinicio
  Entonces todos los mensajes del reinicio van en usted y sin "BAJA"

Escenario: Ventana de 24 h cerrada
  Dado la ventana de 24 h cerrada al registrarse la devolución
  Entonces se aplica el comportamiento que defina el architect en el ADR
```

## 5. Prioridad MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01 a HU-11, HU-13, HU-14, HU-15, HU-16, HU-19 |
| Should | HU-12, HU-17, HU-18 |
| Could | — |
| Won't (esta iteración) | Pasar a usted los textos actuales que no tienen nueva versión en esta iteración (T2 y T3 v2, B6, B6U, B7, B11 si el architect lo reutiliza sin cambios); añadir el día a T2 y T3 (dicen "hoy" y solo ofrecen rutas de hoy); cambiar el nombre "Smart Logistic Solution"; cambiar el encabezado de la T1; recordatorio de la pregunta de pago; mensajes al cliente de "pago confirmado", "pago rechazado" u "orden ya pagada"; avisos al cliente por cambio de estado; respuesta automática a clientes sin órdenes activas; flujo de pago rechazado; aviso de cambio de ruta cuando el paquete llega tarde al almacén; activar textos nuevos antes de la aprobación de la T1 v3 |

Historias quitadas en la rev. 3: ninguna completa. Se quitaron la variante B del aviso en ruta (HU-08), el escenario de paquete tarde (HU-10) y los mensajes al cliente de confirmación y rechazo (HU-14). En la rev. 3.1 se añaden HU-17 y HU-18 (Should). En la rev. 3.2 se quitan las etiquetas "Entregada" y "Cancelada". En la rev. 3.3 se añade HU-19 (Must).

## 6. Fuera de alcance
- Crear y enviar las plantillas a Meta (lo hace el dueño).
- Modificar o borrar las plantillas y los textos actuales (§3.0), incluido el ADR 009 (las diferencias de su Anexo con Meta solo se anotan en §2.2).
- Cambiar el encabezado de la T1 (la v3 usa el mismo de la v2).
- Cambiar rutas, rangos, margen, corte, calendario (incluidos los domingos), la cadencia T1-T3, el plazo de 48 h o los máximos de plantillas.
- Cambiar los textos de B15 y de los mensajes de seguimiento (B6, B6U, B7, B8, B11), salvo la nueva versión sin la línea de baja (y lo que el architect proponga para el reinicio de 3.10).
- Cambiar en B14 algo distinto de lo indicado en la tabla de 3.9 (cuentas, advertencias y separadores quedan igual).
- Enviar mensajes al cliente cuando cambia el estado de su orden: las etiquetas de 3.7.1 solo se usan dentro de la respuesta a texto libre.
- Responder automáticamente a clientes sin órdenes activas ni pendientes (los atiende el personal interno). El diseño de la bandeja del personal más allá de marcar la conversación como pendiente de atención lo define el architect.
- **Pago rechazado** (en la práctica no ocurre): sin estado RECHAZADO, sin acción Rechazar y sin flujo del mensajero ante un rechazo.
- Cualquier mensaje al cliente sobre el resultado de la validación del pago o sobre una orden ya pagada.
- Registrar o notificar que un paquete llegó tarde para la ruta elegida.
- El tratamiento de stickers (resuelto en el fix #154), audios y otros mensajes no admitidos.
- Cambiar el estado o los montos de la factura según la respuesta del cliente.
- Las T2 y T3 v3.

## 7. Métricas de éxito
Revisión del Historial durante 2 semanas desde la aprobación de la T1 v3 por Meta:
- 0 T1 v3 y 0 textos nuevos de esta spec enviados antes de la aprobación de la T1 v3; el 100 % de las T1 enviadas después usan la v3, con `{{dia_entrega}}` correcto según la tabla 3.1.1.
- El 100 % de las T1 v3 con el encabezado "Hola {nombre}, somos Smart Logistic Solution" y el pie "Responda BAJA si no desea recibir más mensajes"; 0 cuerpos de T1 v3 con "BAJA".
- 0 plantillas o textos actuales modificados; 0 migraciones aplicadas editadas.
- El 100 % de los textos nuevos enviados en usted (0 coincidencias de las palabras de tú listadas en HU-15).
- El 100 % de las filas de horario de B17 muestran el día y la fecha; 0 filas de más de 24 caracteres.
- 0 mensajes libres con "BAJA" tras la aprobación de la T1 v3.
- 0 B18 en respuesta a un pin; 0 B4b enviados.
- El 100 % de los agradecimientos tras el pin iguales a "📦✅ ¡Gracias por la información!" (con B16R delante solo si hubo reasignación).
- El 100 % de las solicitudes de ubicación con el texto de 3.8.
- 0 mensajes de cuentas con "¿Pagaste por transferencia?" o "Así validamos" y el 100 % con la línea "📸 Envíenos el comprobante por este chat.".
- El 100 % de las respuestas a "Efectivo" iguales a "💵 ¡Perfecto! Tenga el efectivo listo al recibir su pedido.".
- El 100 % de las órdenes coordinadas que pasan a ASIGNADA con la ventana abierta reciben el aviso en ruta (en 5 minutos o menos, P-12).
- 0 órdenes con más de 1 pregunta de pago; 0 preguntas de pago a facturas pagadas; 0 mensajes "ya está pagada"; 0 mensajes con cuentas a quien no pulsó "Transferencia".
- 0 mensajes al cliente tras confirmar un pago; el 100 % de los comprobantes recibidos con 1 solo acuse.
- El 100 % de las confirmaciones visibles en el perfil del mensajero en 10 segundos o menos (P-20).
- Mensajes libres de clientes con orden activa o pendiente: el 100 % de las respuestas empiezan con "👋 Hola nuevamente" y usan una etiqueta de la tabla de 3.7.1; 0 con estados internos o con "almacén"; 0 menús B1; 0 respuestas con "Cambiar ubicación" o "No estaré disponible" a órdenes asignadas a un mensajero.
- Mensajes libres de clientes sin orden activa ni pendiente: 0 respuestas del bot y el 100 % de esas conversaciones visibles para el personal como pendientes de atención.
- El 100 % de las órdenes DEVUELTA_A_SLS con la ventana abierta reinician la coordinación con mensajes libres; 0 plantillas usadas en esos reinicios.
- 0 mensajes enviados al cliente solo por un cambio de estado de la orden.
- Seguimiento sin meta (4 semanas comparadas con las 4 anteriores): mensajes del bot por orden coordinada (hoy, 7 en la prueba en vivo), % de "No" a la T1, reparto Efectivo / Transferencia / sin respuesta, % de órdenes con comprobante, tiempo entre comprobante y confirmación, tiempo entre la solicitud de ubicación y el pin, uso de cada botón de 3.7, conversaciones derivadas al personal y tiempo hasta su primera respuesta, % de devoluciones que se vuelven a coordinar y número de BAJA.

## 8. Riesgos para el architect
- `[Probable]` **Ventana de 24 h.** La asignación al mensajero puede llegar más de 24 h después del último mensaje del cliente (por ejemplo, con "Otro día", con un pin el día anterior o con un paquete que tarda en llegar al almacén). Sin una plantilla aprobada (HU-12), el cliente contra entrega no recibe la pregunta de pago y el mensajero no sabe cómo pagará. Hay que medir cuántas asignaciones caen fuera de la ventana.
- `[Probable]` **Reinicio tras devolución con la ventana cerrada.** La devolución puede registrarse más de 24 h después del último mensaje del cliente; el comportamiento en ese caso lo define el architect (3.10).
- `[Probable]` **Mensajero esperando en la puerta.** El mensajero espera hasta que la administración confirme la transferencia, y el cliente no recibe el resultado. Hay que medir el tiempo entre comprobante y confirmación y la cobertura de personal para la cola.
- `[Probable]` **Clientes sin órdenes activas sin respuesta.** El bot no contesta; si el personal no atiende la bandeja, el cliente no recibe nada. Hay que medir el tiempo hasta la primera respuesta humana.
- `[Especulando]` **Rechazo fuera de alcance.** Si alguna vez una transferencia no se acredita, no hay flujo en el sistema; se resolvería fuera del sistema. El dueño indica que en la práctica no ocurre.
- `[Probable]` **Flujo de comprobantes (B14 / ADR 007).** La compuerta de comprobantes (`SLS_WA_PAGO_INFO = ENVIADO`) no cambia; se añade un estado de pago separado de la orden y una cola nueva. La nueva versión de B14 no debe alterar la compuerta.
- `[Probable]` **B14 sin explicación del comprobante.** "📸 Envíenos el comprobante por este chat." ya no dice para qué sirve; el acuse corto tampoco. Decisión del dueño; se vigila con el % de órdenes con comprobante.
- `[Seguro]` **Línea de baja durante la transición: CERRADO (rev. 3.3).** Los textos nuevos sin línea de baja solo se activan junto con la T1 v3 (que lleva el pie), así que antes de la aprobación todas las conversaciones conservan los textos actuales con su línea de baja. Queda solo la transición de las órdenes ya en curso en el momento de la aprobación, que el architect trata junto con HU-11.
- `[Seguro]` **Activación ligada a Meta.** Todo el rediseño depende de que Meta apruebe la T1 v3; si Meta la rechaza, ningún texto nuevo entra en uso (P-02, P-04).
- `[Seguro]` **Versionado (§3.0).** Ningún texto actual se sobrescribe. Los textos con pie de baja (`TextosBot.cs`), B2 y el menú B1 no están en la base de datos; B14, B16, B18 y B19 sí. Su versionado técnico lo define el architect.
- `[Seguro]` **Anexo del ADR 009 desfasado.** Registra el encabezado `Hola {{customer_name}}` y un cuerpo que empieza con "📦"; Meta tiene `Hola {{customer_name}}, somos Smart Logistic Solution` y "👋🚚" (§2.2). Esta spec no modifica el ADR 009.
- `[Probable]` **Mezcla de tú y usted.** Los mensajes sin nueva versión (T2, T3, B6, B6U, B7 y B11 si se reutiliza) siguen en tú, así que el cliente puede recibir textos en tú y en usted en la misma conversación.
- `[Seguro]` **El cliente no sabe nada mientras el paquete llega al almacén.** Entre el agradecimiento y el aviso en ruta no hay mensajes, ni siquiera si el paquete llega tarde para la ruta elegida.
- `[Probable]` **Paquete todavía en traslado.** La T1 dice "listo para entregar" y ofrece rutas mientras el paquete aún viaja del comercio a SLS. Si el paquete no alcanza la ruta elegida, el cliente no recibe aviso y la etiqueta "Programada para…" podría mostrar una ruta que ya no se cumple (P-16).
- `[Seguro]` **Origen de "en ruta".** Hoy ASIGNADA lleva la orden a `EN_RUTA` sin mensaje, incluso sin pin. "Quitar" la devuelve a la lista. Falta definir el aviso para órdenes sin pin y para las reasignaciones a otro mensajero (P-11, P-15).
- `[Especulando]` **Rechazo de Meta.** Meta puede rechazar la T1 v3 por la proporción de variables. Alternativa en P-02.
- `[Probable]` **Límite de 24 caracteres de la lista.** Para R1 el formato pedido no cabe (P-01).
- `[Probable]` **Coste.** Si el aviso en ruta usa una plantilla fuera de la ventana, cada envío se cobra como Utilidad. Dentro de la ventana, los mensajes libres no tienen coste.

## 9. Preguntas abiertas
Ninguna bloquea el diseño; el architect propone el valor por defecto indicado y el dueño lo confirma al aprobar el ADR.

| # | Pregunta | Estado / propuesta |
|---|---|---|
| P-01 | Las filas de R1 (`11:30 AM–2:30 PM`) no caben en 24 caracteres con el formato pedido. ¿Qué formato usamos? | Abierta. a) Título `Dom 13/12 · 11:30 AM` y descripción `Hasta las 2:30 PM` (solo cuando no cabe). b) Título con el día y la hora de inicio en todas las filas y el rango completo en la descripción. |
| P-02 | Plan B si Meta rechaza la T1 v3 por la proporción de variables. | Estructura CERRADA. Sigue abierto solo el plan B: ¿se unen el día y el rango en una sola variable? Propuesta: mandarla primero tal como está en 3.1. |
| P-03 | Línea de baja. | **CERRADA (rev. 3.2 y 3.3):** solo en el pie de la T1 v3; los textos nuevos sin línea se activan junto con la T1 v3. |
| P-04 | Si la v3 aprobada se pausa o Meta la rechaza o la pausa después, ¿vuelven la v2 y los textos actuales automáticamente? | Activación CERRADA. Sigue abierto este caso. Propuesta: sí, vuelven la v2 y los textos actuales (comportamiento actual del selector, ADR 009 D-A1). |
| P-05 | ¿Nombre completo o primer nombre del mensajero? | Origen DECIDIDO. PROPUESTA: primer nombre; sin nombre, "con nuestro mensajero". |
| P-06 | Si el aviso en ruta usa una plantilla fuera de la ventana, ¿lleva pie de baja y cuenta para el máximo de 3 plantillas por orden y 1 por celular al día? | Abierta. |
| P-07 | Mensajes al cliente al llegar el paquete al almacén. | **CERRADA (rev. 3):** 0 mensajes. |
| P-08 | ¿Se reemplaza el texto de confirmación guardado? | **CERRADA (rev. 3):** no; nueva versión. |
| P-09 | Aprobación de los textos. | **CERRADA (rev. 3.3):** el dueño aprobó la spec con todos sus textos; el texto 3.3 aprobado es solo "📦✅ ¡Gracias por la información!" (rev. 3.4). |
| P-10 | B19. | **CERRADA (rev. 3.2):** nueva versión corta aprobada. |
| P-11 | ¿Se envía el aviso en ruta a órdenes sin pin o cuando el interruptor de pago está apagado? | Abierta. Solo a órdenes con pin; con el interruptor apagado, variante C. |
| P-12 | ¿Tiempo máximo entre la asignación y el aviso en ruta? | Abierta. 5 minutos. |
| P-13 | Tú o usted. | **CERRADA (rev. 3.1):** usted en todos los textos nuevos. |
| P-14 | Confirmación de transferencias. | **CERRADA (rev. 3.1).** Detalles al ADR. |
| P-15 | Si se quita la asignación y se asigna a otro mensajero, ¿nuevo aviso con el nuevo nombre? | Abierta. Sí, variante C, como máximo 1 por asignación. |
| P-16 | Etiquetas de estado (3.7.1). | Etiquetas base APROBADAS; "Entregada" y "Cancelada" eliminadas; devuelta **CERRADA (rev. 3.3)**: reinicio de coordinación y etiqueta del punto en que esté. Sigue abierto: formato de varias órdenes (PROPUESTA en 3.7.1) y qué mostrar si la ruta "Programada" ya no se cumple porque el paquete llegó tarde. |
| P-17 | Activación de los textos del bot que no pasan por Meta. | **CERRADA (rev. 3.3):** se activan junto con la T1 v3, en el momento en que Meta la aprueba; nunca antes. El versionado técnico lo define el architect. |
| P-18 | Botones de 3.7. | Parcialmente CERRADA. Sigue abierto: ¿"No estaré disponible" incluye rutas de hoy aún no cerradas o solo de días siguientes? ¿"Pedir ayuda" usa el flujo de ayuda actual (pausa y aviso al personal)? ¿"Cambiar ubicación" mantiene la ruta elegida? |
| P-19 | Pago rechazado. | **CERRADA (rev. 3.1):** fuera de alcance. |
| P-20 | ¿Tiempo máximo para que el mensajero vea la confirmación? | Abierta. PROPUESTA: 10 segundos. |
| P-21 | Literal de la T1 v2 en Meta. | **CERRADA (rev. 3.2):** consultado en Meta (§2.2). |
| P-22 | Si el valor guardado de `PAGO_MENSAJE_TEXTO` en algún entorno difiere del texto por defecto, ¿la nueva versión de B14 parte del valor guardado o del texto por defecto? | Abierta. Propuesta: partir del valor guardado en cada entorno y aplicar solo los cambios de la tabla de 3.9. |

### 9.1 Decisiones del dueño (13/12/2026)
| # | Decisión | Revisión |
|---|---|---|
| P-05 | El nombre del mensajero sale de la relación orden–mensajero guardada al asignar la orden a un delivery. | rev. 2 |
| P-07 | La conversación arranca cuando el paquete se retira en el comercio. El cliente no se entera de la llegada al almacén. | rev. 2; ampliada en rev. 3 |
| P-14 | Comprobante → "transferencia por confirmar" → la administración confirma → el mensajero lo ve en su perfil. Pago rechazado fuera de alcance. | rev. 2; cerrada en rev. 3.1 |
| Regla general | No se modifican plantillas ni textos actuales; todo cambio es una nueva versión. | rev. 3 |
| Acuse | Tras el comprobante, el bot solo agradece; no hay mensaje de "pago confirmado". | rev. 3 |
| Mensajero | No se retira de la ubicación hasta la confirmación, visible en tiempo real en su perfil. | rev. 3; ajustada en rev. 3.1 |
| Orden pagada | Aviso en ruta solo con la primera línea, sin botones. | rev. 3; ajustada en rev. 3.2 |
| Paquete tarde | Se elimina el caso: no se registra ni se notifica. | rev. 3 |
| P-04 | La T1 v3 se activa automáticamente cuando Meta la aprueba y la v2 deja de usarse en ese momento. | rev. 3.1 |
| P-13 | Usted en todos los textos nuevos. | rev. 3.1 |
| P-18 | Con la orden asignada a un mensajero, la respuesta a texto libre solo ofrece "Pedir ayuda". | rev. 3.1 |
| T1 v3 | Encabezado idéntico a la v2, cuerpo en usted con `{{dia_entrega}}` y "👋🚚", pie BAJA, botones Sí/No. | rev. 3.2 |
| P-03 | La línea de baja va solo en el pie de la T1 v3. | rev. 3.2 |
| Textos finales | Aviso en ruta con "👁️", B14 con "📸 Envíenos el comprobante por este chat.", texto libre con "👋", B19 corta. | rev. 3.2 |
| Sin órdenes activas | El bot no responde; la conversación pasa al personal interno. | rev. 3.2 |
| P-16 | Etiquetas base aprobadas; solo valores de `{{ESTADO_CLIENTE}}`; sin "Entregada" ni "Cancelada". | rev. 3.2 |
| DEVUELTA_A_SLS | La orden vuelve al almacén, se registra como pendiente y el bot reinicia la coordinación dentro de la ventana de 24 h, sin plantilla; la etiqueta es la del punto de coordinación. Ventana cerrada: lo define el architect. | rev. 3.3 |
| P-17 | Todos los textos nuevos del bot se activan junto con la T1 v3, cuando Meta la aprueba; nunca antes. | rev. 3.3 |
| Aprobación | Spec aprobada por el dueño. | rev. 3.3 |
| Texto 3.3 | El agradecimiento tras la ubicación es solo "📦✅ ¡Gracias por la información!" (confirmado de nuevo el 13/12/2026). | rev. 3.4 |

## 10. Historial de revisiones
| Rev. | Fecha | Cambios |
|---|---|---|
| 1 | 13/12/2026 | Versión inicial tras la prueba en vivo del 12/12/2026. |
| 2 | 13/12/2026 | Decididos P-05, P-07 y P-14. Confirmadas las entregas los domingos. |
| 3 | 13/12/2026 | Regla general de versionado (§3.0, HU-15). Acuse corto y sin mensajes de pago confirmado o rechazado (3.6, HU-14). Eliminada la variante B "orden ya pagada". Eliminado el aviso por paquete tarde. Nueva respuesta a texto libre con estado amigable (3.7, HU-16). Cerradas P-07 y P-08; nuevas P-16 a P-20. |
| 3.1 | 13/12/2026 | T1 v3 con el encabezado de la v2 y cuerpo con día y en usted. Activación automática al aprobarla Meta. Usted en todos los textos nuevos. Nuevas versiones de B2 (HU-17) y B14 (HU-18). Etiquetas base aprobadas. Solo "Pedir ayuda" con la orden asignada. Pago rechazado fuera de alcance. Nuevas P-21 y P-22. |
| 3.2 | 13/12/2026 | T1 v3 completa con el literal de Meta y pie BAJA (P-03 y P-21 cerradas); la v2 no tiene pie. El bot no añade la línea de baja en otros mensajes. Textos finales del aviso en ruta, B14, texto libre y B19. Clientes sin órdenes activas: el bot no responde y pasa al personal. Etiquetas: solo valores de `{{ESTADO_CLIENTE}}`, sin "Entregada" ni "Cancelada". |
| 3.3 | 13/12/2026 | **APROBADA POR EL DUEÑO.** DEVUELTA_A_SLS: la orden queda pendiente y el bot reinicia la coordinación dentro de la ventana de 24 h, sin plantilla, con la etiqueta del punto de coordinación (3.10, HU-19, 3.7.1; ventana cerrada para el architect). Todos los textos nuevos del bot se activan junto con la T1 v3, cuando Meta la aprueba, nunca antes (3.0, HU-04, HU-15; P-17 cerrada; riesgo de la línea de baja en la transición cerrado). P-09 cerrada. |
| 3.4 | 13/12/2026 | Texto 3.3 alineado con lo aprobado: solo "📦✅ ¡Gracias por la información!" (se quita "🙏 ¡Gracias por su confianza y preferencia!✨"); ajustados HU-05 y las métricas. Corregido en el código con la migración 039. |

---
Spec aprobada por el dueño el 13/12/2026; lista para el architect.
