---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: rediseno-mensajes-de-coordinacion-v3
estado: propuesta
revision: 3.1
fecha: 2026-12-13
---

# Spec - Rediseño de los mensajes de coordinación (v3)

**Estado: PROPUESTA, rev. 3.1 (13/12/2026).** Pendiente de aprobación del dueño. Cambios de cada revisión en §10.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - T1 con Si o No y pregunta de forma de pago|Spec - T1 con Si o No y pregunta de forma de pago]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago|ADR 009]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 010 - Delivery Iniciar viaje y WhatsApp|ADR 010]]

Origen: prueba en vivo del 12/12/2026 (7:42 a 7:45 PM) y decisiones del dueño del 13/12/2026 (rev. 2, rev. 3 y rev. 3.1).

## 1. Objetivo
En la prueba en vivo, el cliente recibió 7 mensajes con problemas:
- el primero no decía qué día era la entrega;
- el pie "Responde BAJA..." se repitió en cada mensaje;
- se habló del mensajero y del pago antes de que el paquete saliera;
- llegó un aviso de almacén que no aportaba nada;
- un mensaje libre del cliente abrió el menú genérico B1 en lugar de informarle del estado de su orden.

Esta iteración deja un mensaje inicial con el día, un agradecimiento corto al recibir la ubicación, un único aviso "en ruta" con el nombre del mensajero y la pregunta de pago, un acuse corto del comprobante y una respuesta con el estado de la orden cuando el cliente escribe libremente. También renueva la solicitud de ubicación (B2), el mensaje de cuentas (B14) y la respuesta a "Efectivo" (B19). Todo texto nuevo va en **usted** y convive con el actual como **nueva versión** (§3.0). Beneficiarios: el cliente final (menos mensajes y más claros), despacho y mensajeros (el pago se acuerda y se confirma con la orden ya en camino).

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
- `[Seguro]` La T1 v2 (`delivery_coordination_first_v2`) ofrece el rango con `rango_inicio` y `rango_fin` y **no dice el día** (ADR 009 §2.9, D-A10; riesgo listado en ADR 009 §10). En el mensaje 1 se ofreció de noche el rango de la mañana siguiente sin decir "mañana".
- `[Seguro]` La T1 v2 tiene **encabezado de texto** con la variable con nombre `customer_name` (componente HEADER, fuente `CLIENTE_NOMBRE_SALUDO`, migración 025; ADR 009 D-A2). El cuerpo lleva `company_name`, `rango_inicio` y `rango_fin`, con formato de variables con nombre (`NAMED`).
- `[Seguro]` El cuerpo que ve el cliente lo aprobó Meta (Anexo del ADR 009). El código solo depende de los nombres de las variables, no del cuerpo. La plantilla se elige por `ESTADO_META = APPROVED`, activa y con mayor `PRIORIDAD` (migración 025, `SelectorPlantilla`). Hoy el cambio a una plantilla nueva es automático al aprobarla Meta, y "Pausar" fuerza la anterior (ADR 009, D-A1).
- `[Probable]` El texto literal del encabezado aprobado en Meta no coincide entre fuentes: el Anexo del ADR 009 registra `Hola {{customer_name}}`, y en la prueba en vivo el cliente vio "Hola Alejandro, somos Smart Logistic Solution 👋🚚". Lo más probable es que el encabezado actual sea `Hola {{customer_name}}, somos Smart Logistic Solution 👋🚚`. Se confirma copiándolo de Meta (P-21).
- `[Seguro]` Ya existe la fuente de variable `DIA_ENTREGA` y el formato de fecha "domingo 13/12" (`VariablesPlantilla.FechaCorta`, días en minúscula).
- `[Seguro]` Las filas de la lista B17 muestran solo el rango ("3:30 PM a 6:30 PM"). El día va en el título de la sección ("Hoy" o "Jueves 11/12"; ADR 009 D-A9).
- `[Seguro]` El pie de baja aparece en B1, B2, B6, B6U, B7, B8, B11, B13, B17 y B18 (`TextosBot.cs`), en dos versiones: "Responda BAJA si no desea recibir más mensajes" (usted) y "Responde BAJA si no deseas recibir más mensajes" (tú). Las plantillas v2 no tienen pie (ADR 009 §9).
- `[Seguro]` Hoy conviven textos en "tú" (T1 v2, B6, B6U, B7, B11, B14, B18, B19) y en "usted" (B1, B2, B5, B8, B16, acuse del comprobante, M9, M10).
- `[Seguro]` B2 (solicitud de ubicación) es hoy un texto fijo en `TextosBot.cs`, no guardado en la base de datos: "Comparta la ubicación donde va a recibir su paquete." + línea en blanco + "Puede enviar su ubicación actual o elegir otro punto en el mapa." + línea en blanco + "Responda BAJA si no desea recibir más mensajes". No lleva emojis.
- `[Seguro]` B14 (formas de pago) usa el valor guardado `SLS_WA_CONFIG.PAGO_MENSAJE_TEXTO`, sembrado por la migración 022 solo si estaba vacío; si está vacío, usa `TextosBot.FormasDePagoPorDefecto`, idéntico a la siembra. Está en "tú". El cierre del mensaje es: "📸 *¿Pagaste por transferencia?*" + salto de línea + "Envíanos el comprobante por este chat. Así validamos tu pago y seguimos con la entrega. 🚚" + línea en blanco + "¡Gracias por tu compra! 💙". Ese mensaje solo lo recibe quien ya pulsó "Transferencia", por eso la pregunta es redundante.
- `[Probable]` Ninguna migración posterior a la 022 sobrescribe `PAGO_MENSAJE_TEXTO`. `[Especulando]` Un administrador pudo editarlo desde Opciones; el valor guardado en cada entorno no se verificó (P-22).
- `[Seguro]` B16 (confirmación tras el pin) se puede editar (`SLS_WA_CONFIG.CONFIRMACION_TEXTO`, sembrado por la 025). El valor guardado tiene prioridad sobre el texto por defecto. B18 (`PAGO_PREGUNTA_TEXTO`) y B19 (`PAGO_EFECTIVO_TEXTO`) funcionan igual.
- `[Seguro]` Hoy B18 (pregunta de pago) sale después de B16, tras el pin válido. Se envía 1 vez por orden y por grupo, con la ventana de 24 h abierta y si la factura no está pagada (`TOTAL` y `PAGO` presentes y `TOTAL <= PAGO`). Respeta el interruptor `PAGO_MENSAJE_ACTIVO` (ADR 009 §2.7).
- `[Seguro]` "Transferencia" dispara B14 (cuentas). Los comprobantes solo se guardan si B14 quedó `ENVIADO` (ADR 007 §2.3). Quien ya recibió B14 no recibe B18 (`YA_INFORMADO`, D-A8).
- `[Seguro]` (dato del dueño) El acuse actual del comprobante es "Recibimos su comprobante 📸. Lo validaremos y seguimos con la entrega de su pedido 🚚.". Queda intacto (§3.0).
- `[Seguro]` B4b ("Su paquete ya está en nuestro almacén y sale {día} en la ruta de las {hora}.") se envía cuando la factura pasa a PENDIENTE (llega al almacén) con el pin ya recibido y la ventana abierta (`ReaccionesFactura`, `AvisoB4b`).
- `[Seguro]` Cuando la factura pasa a ASIGNADA (paquete asignado a un mensajero), la orden pasa a `EN_RUTA` **sin enviar mensaje** (`ReaccionesFactura`). Si se quita la asignación ("Quitar"), vuelve a `LISTA_PARA_RUTA` o `EN_CONVERSACION`.
- `[Seguro]` Decisión del dueño (P-05): el nombre del mensajero sale de la relación orden–mensajero que la base de datos guarda al asignar la orden a un delivery. `[Probable]` Esa relación ya se lee para la vista del mensajero (`MENSAJERO_NOMBRE`, ADR 010, migración 026).
- `[Seguro]` El dueño confirmó que **sí se entrega los domingos** y que el calendario de rutas está bien.
- `[Probable]` El mensaje 1 salió a las 7:42 PM porque estaba activa la ventana de pruebas (ADR 008). En producción la T1 sale de 08:00 a 17:55, pero fuera de las rutas de hoy ofrece la R1 del siguiente día de entrega. Por eso el problema del día también existe en producción.
- `[Seguro]` Decisión del dueño (P-07): la conversación arranca cuando el paquete se retira en el comercio, para ganar tiempo durante el traslado a SLS. El cliente no debe enterarse de la llegada al almacén.
- `[Seguro]` Hoy un texto libre del cliente que no corresponde a otra respuesta abre el menú B1.
- `[Seguro]` (dato del dueño, rev. 3.1) En la práctica no ocurren transferencias rechazadas.
- `[Seguro]` El sticker sin respuesta ya está resuelto en el fix #154; no forma parte de esta spec.

## 3. Textos propuestos

### 3.0 Reglas generales
**Nuevas versiones, nunca modificar las actuales (DECIDIDO, rev. 3).**
- No se modifican las plantillas ni los textos actuales. Todo cambio de texto de esta spec se hace creando una **nueva versión**:
  - **Plantillas de Meta:** nueva plantilla (v3) junto a la actual; la v2 no se edita ni se borra.
  - **Textos del bot guardados en la base de datos:** nueva versión o nueva clave; no se sobrescribe el valor existente ni se editan migraciones ya aplicadas.
- La versión actual sigue en uso hasta que la nueva se activa:
  - **Plantillas de Meta (DECIDIDO, rev. 3.1):** la nueva se activa **automáticamente cuando Meta la aprueba**, y en ese momento la anterior deja de usarse (queda registrada, sin borrar).
  - **Textos del bot sin aprobación de Meta** (B2, B14, B16, B17, B18, B19, acuse, respuesta a texto libre y versiones sin línea de baja): cómo se activan y cómo se versionan los que hoy no están en la base de datos queda en P-17.

**Trato de "usted" (DECIDIDO, rev. 3.1).** Todos los textos nuevos de esta spec van en "usted". El pie de baja, donde aplique, es `Responda BAJA si no desea recibir más mensajes`. Los textos actuales que no tienen nueva versión en esta iteración no cambian.

### 3.1 Plantilla T1 v3 (nueva; requiere aprobación de Meta) — modificada en rev. 3.1
- **Nombre propuesto:** `delivery_coordination_first_v3` (lo confirma el architect).
- **Categoría:** UTILITY. **Idioma:** Spanish (DOM), `es_DO`.
- **Formato de variables:** con nombre (`NAMED`), igual que la v2 (DECIDIDO, rev. 3.1: se conserva el encabezado de la v2, que usa `{{customer_name}}`).
- **Encabezado (DECIDIDO, rev. 3.1):** el **mismo encabezado de texto que tiene hoy la T1 v2, sin ningún cambio**: mismo texto literal, misma variable `{{customer_name}}`, mismo origen (`CLIENTE_NOMBRE_SALUDO`) y mismo ejemplo. El literal se copia de la plantilla v2 aprobada en Meta (P-21).
- **Cuerpo (lo único que cambia; nueva versión):** el cuerpo aprobado de la v2 con el día de la entrega añadido antes del rango y pasado a "usted":

```text
📦 Tenemos un paquete de {{company_name}} listo para entregar.

🕒 ¿Estará disponible para recibirlo {{dia_entrega}} entre las {{rango_inicio}} y las {{rango_fin}}?

👇 Toque una opción para responder.
```

- `[Seguro]` Respecto al cuerpo aprobado de la v2 (Anexo del ADR 009), los únicos cambios son: `{{dia_entrega}} ` delante de "entre las", "¿Estarás" → "¿Estará" y "Toca" → "Toque". Si el cuerpo vigente en Meta difiere del Anexo (por ejemplo, en un emoji), se copia el vigente y solo se aplican esos 3 cambios (P-21).
- **Pie:** la v2 no tiene pie. Si la v3 lo lleva (P-03), el texto es `Responda BAJA si no desea recibir más mensajes`.
- **Botones de respuesta rápida:** 1 `Sí`, 2 `No` (los mismos de la v2).

| Componente | Variable | Contenido | Origen | Ejemplo para Meta |
|---|---|---|---|---|
| Encabezado | `{{customer_name}}` | Primer nombre del cliente | Igual que la v2 (sin cambios) | `Alejandro` |
| Cuerpo | `{{company_name}}` | Comercio o grupo | Igual que la v2 | `MANDADOS SLS` |
| Cuerpo | `{{dia_entrega}}` | Día de la entrega de la ruta ofrecida | Nuevo (regla de 3.1.1) | `mañana domingo 13/12` |
| Cuerpo | `{{rango_inicio}}` | Inicio del rango | Igual que la v2 | `11:30 AM` |
| Cuerpo | `{{rango_fin}}` | Fin del rango | Igual que la v2 | `2:30 PM` |

Ejemplo completo para la revisión de Meta (con el encabezado probable, P-21): "Hola Alejandro, somos Smart Logistic Solution 👋🚚 / 📦 Tenemos un paquete de MANDADOS SLS listo para entregar. / 🕒 ¿Estará disponible para recibirlo mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM? / 👇 Toque una opción para responder."

- `[Seguro]` El nombre "Smart Logistic Solution" se mantiene (decisión del dueño), porque el encabezado no cambia.
- `[Probable]` Meta exige que el cuerpo no empiece ni termine con una variable. Esta propuesta cumple.
- `[Probable]` Con el encabezado conservado, el cuerpo pasa a 4 variables (antes se proponían 5 en el cuerpo). `[Especulando]` Meta aún podría considerar alta la proporción de variables; el plan B sigue en P-02.

#### 3.1.1 Regla del día (`{{dia_entrega}}`)
| Fecha de la ruta ofrecida respecto a la fecha del envío (hora de RD) | Valor | Ejemplo |
|---|---|---|
| El mismo día | `hoy {día} {d/m}` | `hoy sábado 12/12` |
| El día siguiente | `mañana {día} {d/m}` | `mañana domingo 13/12` |
| Más adelante (por ejemplo, tras un feriado) | `el {día} {d/m}` | `el martes 15/12` |

El día de la semana va en minúscula y la fecha con el formato vigente (`FechaCorta`: "domingo 13/12").

#### 3.1.2 Activación (DECIDIDO, rev. 3.1)
- La T1 v3 se usa **automáticamente** desde que Meta la aprueba (`APPROVED`), sin acción de un administrador.
- En ese momento la T1 v2 deja de usarse para nuevos envíos; queda registrada y sin cambios.
- Si después la v3 se pausa o Meta la rechaza o la pausa, qué plantilla se usa queda en P-04.

### 3.2 Filas de la lista de rutas (B17, nueva versión)
- **Formato de cada fila:** `{Día abreviado} {d/m} · {inicio}–{fin} {AM/PM}`, por ejemplo `Dom 13/12 · 3:30–6:30 PM`.
- **Abreviaturas:** Lun, Mar, Mié, Jue, Vie, Sáb y Dom.
- `[Seguro]` Límite de una fila: 24 caracteres. `Dom 13/12 · 3:30–6:30 PM` y `Dom 13/12 · 6:00–9:00 PM` tienen 24. `Dom 13/12 · 1:30–4:30 PM` cabe.
- `[Seguro]` **Problema:** el rango de R1 cruza el mediodía. `Dom 13/12 · 11:30 AM–2:30 PM` tiene 28 caracteres y no cabe. Con 2 días de 2 cifras ("13/12") tampoco cabe ninguna variante que repita AM y PM. Formato alternativo en P-01.
- El texto del mensaje ("Entendido. Estas son las próximas rutas disponibles:"), el botón "Ver horarios" y la opción "Otro día" no cambian (no tienen trato de tú ni de usted).
- La misma lista (con el día) se usa desde el botón "No estaré disponible" de 3.7.

### 3.3 Agradecimiento tras recibir la ubicación (nueva versión de B16)
Nueva versión del texto; el `CONFIRMACION_TEXTO` actual queda intacto hasta que se active la nueva (§3.0). Se quitan los 2 párrafos que hablan del mensajero y se conservan las frases del dueño (ya en usted):
```text
📦✅ ¡Gracias por la información!

🙏 ¡Gracias por su confianza y preferencia!✨
```
- Si la ruta se reasignó, el aviso B16R ("La ruta de las {hora} ya salió. Su entrega queda en la ruta de {inicio} a {fin}{día}.") se mantiene delante del agradecimiento, como hoy.
- Texto pendiente de aprobación del dueño (P-09).

### 3.4 Aviso "en ruta" (mensaje nuevo; código provisional B20) — en usted desde rev. 3.1
**Variante A: orden contra entrega** (no pagada) sin pregunta previa, con los botones [Efectivo] [Transferencia]:
```text
🚚 Su orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.

Notamos que su orden es para *pagar al recibir*. ¿Cómo va a pagar?
```

**Variante C: sin parte de pago**, sin botones. Se usa cuando la orden ya está pagada (DECIDIDO, rev. 3), cuando la pregunta ya se hizo, cuando el cliente ya recibió las cuentas (B14) o cuando el interruptor de pago está apagado:
```text
🚚 Su orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}.
```

- La variante B ("✅ Tu orden ya está pagada…") **se eliminó en la rev. 3**: no se envía ningún mensaje de "orden ya pagada". Se conserva la letra C para no confundir con revisiones anteriores.
- `{NOMBRE_MENSAJERO}` = nombre del mensajero de la relación orden–mensajero guardada al asignar la orden a un delivery (DECIDIDO, P-05). Formato: primer nombre (PROPUESTA, P-05).
- Sin nombre (PROPUESTA, P-05): "🚚 Su orden está en ruta con nuestro mensajero."
- La segunda línea de la variante A es una **nueva versión en usted** de la pregunta de pago (B18). El valor actual de `PAGO_PREGUNTA_TEXTO` ("Notamos que tu orden es para *pagar al recibir*. ¿Cómo vas a pagar?") queda intacto (§3.0).

### 3.5 Respuestas a la pregunta de pago — modificada en rev. 3.1
- **Efectivo:** nueva versión de B19 en usted (PROPUESTA, P-09). El valor actual de `PAGO_EFECTIVO_TEXTO` queda intacto (§3.0):
```text
💵 ¡Perfecto! Tenga el efectivo listo al recibir su pedido. Manténgase atento(a) a su teléfono: el mensajero le contactará para coordinar la entrega. 🚚
```
- **Transferencia:** B14 (cuentas bancarias): la versión vigente hasta que se active la nueva versión de 3.9. Después, el acuse y el flujo de confirmación de 3.6.

### 3.6 Comprobante y confirmación de la transferencia — modificada en rev. 3.1
**Acuse al cliente (único mensaje al cliente en este flujo).** Al recibir el comprobante, el bot solo agradece la información. Nueva versión del acuse (PROPUESTA, P-09):
```text
¡Gracias! Recibimos su comprobante 📸.
```
El acuse actual ("Recibimos su comprobante 📸. Lo validaremos y seguimos con la entrega de su pedido 🚚.") queda intacto hasta que se active la nueva versión (§3.0).

**Sin mensajes de resultado al cliente.** No se envía "pago confirmado" ni "pago rechazado". Motivo del dueño: muchas veces el cliente transfiere con el mensajero en la puerta.

**Flujo interno (DECIDIDO, rev. 3.1; sin mensajes al cliente):**
- **Estado de pago separado del de la orden:** PENDIENTE → POR_CONFIRMAR → CONFIRMADO. La orden sigue `EN_RUTA` en todo momento.
- **Cola "Pagos por confirmar"** en el panel, con el comprobante, el monto y la acción Confirmar.
- **Registro:** la confirmación queda registrada en la orden, con el usuario y la fecha.
- **Mensajero:** ve en su perfil el estado de pago de su orden y recibe en tiempo real cada cambio (mismo mecanismo de tiempo real que el resto del sistema).
- **Regla de entrega:** el mensajero espera en la ubicación hasta que la administración confirme la transferencia en el sistema.
- **Pago rechazado: fuera de alcance** (en la práctica no ocurre; decisión del dueño, rev. 3.1).
- Quién puede confirmar, si se compara el monto del comprobante con el de la factura y qué pasa con varios comprobantes de una orden los define el architect en el ADR como valor por defecto razonable.

### 3.7 Respuesta a un texto libre del cliente (nueva versión de la respuesta por defecto; reemplaza al menú B1 en este caso) — modificada en rev. 3.1
Se envía cuando el cliente escribe un texto y no corresponde otra respuesta del bot. El menú B1 actual queda intacto hasta que se active esta versión (§3.0).
```text
Hola nuevamente {{NOMBRE_CLIENTE}}. El estado actual de su orden es: {{ESTADO_CLIENTE}}.
```
**Botones (DECIDIDO, rev. 3.1):**
| Situación de la orden | Botones |
|---|---|
| Antes de la asignación a un mensajero, sin ubicación | `Enviar ubicación`, `No estaré disponible`, `Pedir ayuda` |
| Antes de la asignación a un mensajero, con ubicación | `Cambiar ubicación`, `No estaré disponible`, `Pedir ayuda` |
| Asignada a un mensajero (`EN_RUTA`) | Solo `Pedir ayuda` |

| Botón | Qué hace |
|---|---|
| `Enviar ubicación` | Pide la ubicación (B2, nueva versión de 3.8) |
| `Cambiar ubicación` | Pide una nueva ubicación (B2, nueva versión de 3.8; detalle en P-18) |
| `No estaré disponible` | Envía la lista de rutas futuras con el día (3.2) |
| `Pedir ayuda` | Flujo de ayuda (P-18) |

- `[Probable]` Los títulos caben en el límite de 20 caracteres de un botón de WhatsApp ("No estaré disponible" tiene exactamente 20).
- Sin la línea de baja (la baja solo va en la plantilla inicial o en el primer mensaje libre, HU-04).
- `{{NOMBRE_CLIENTE}}`: PROPUESTA, primer nombre, igual que `{{customer_name}}` de la T1.
- `{{ESTADO_CLIENTE}}`: **etiqueta amigable para el cliente, en usted, nunca el estado interno, y nunca revela que el paquete está en el almacén de SLS.**

| Situación de la orden | Etiqueta | Estado |
|---|---|---|
| Sin ubicación | `Pendiente de su ubicación` | APROBADA (rev. 3.1) |
| Con ubicación y ruta asignada (incluye paquete en traslado o en almacén) | `Programada para el {día} {rango}` (ej.: `Programada para el domingo 13/12 de 3:30 PM a 6:30 PM`) | APROBADA (rev. 3.1) |
| Asignada a un mensajero (`EN_RUTA`) | `En ruta con nuestro mensajero {nombre}` | APROBADA (rev. 3.1) |
| El cliente indicó que no estará disponible | `Reprogramada para el {día}` | APROBADA (rev. 3.1) |
| Pausa por pedido de ayuda | `Un miembro de nuestro equipo le contactará` | APROBADA (rev. 3.1) |
| Entregada | `Entregada. ¡Gracias por su confianza!` | PROPUESTA (P-16) |
| Devuelta (no se pudo entregar) | `No pudimos entregarla. Un miembro de nuestro equipo le contactará` | PROPUESTA (P-16) |
| Cancelada | `Cancelada. Si tiene dudas, comuníquese con {comercio}` | PROPUESTA (P-16) |

**Varias órdenes activas del mismo celular (PROPUESTA, P-16):** un solo mensaje con una línea por orden, identificada por el comercio:
```text
Hola nuevamente {{NOMBRE_CLIENTE}}. El estado actual de sus órdenes es:
• {comercio 1}: {etiqueta 1}
• {comercio 2}: {etiqueta 2}
```
- Si las órdenes están agrupadas en la misma coordinación (mismo grupo), se muestran como una sola línea.
- Botones: los de la orden menos avanzada (por ejemplo, si una está sin ubicación, se ofrece `Enviar ubicación`); si todas están asignadas a un mensajero, solo `Pedir ayuda`.
- Las órdenes entregadas, devueltas o canceladas se muestran solo si no hay ninguna orden activa (se muestra la más reciente).

### 3.8 Solicitud de ubicación (nueva versión de B2) — nueva en rev. 3.1
Decisión del dueño (rev. 3.1): nueva versión con emojis y **sin la línea de baja**. El texto actual de B2 (sin emojis y con "Responda BAJA…") queda intacto hasta que se active la nueva versión (§3.0).

Texto (PROPUESTA, pendiente de aprobación del dueño, P-09):
```text
📍 Comparta la ubicación donde va a recibir su paquete.

📲 Puede enviar su ubicación actual o elegir otro punto en el mapa. 🗺️
```
- En usted, como el texto actual.
- Sigue siendo una solicitud de ubicación: el cliente ve el botón de WhatsApp para enviar su ubicación, como hoy.
- Esta versión es la que se usa desde la T1 (tras "Sí" o tras elegir horario) y desde los botones "Enviar ubicación" y "Cambiar ubicación" de 3.7.
- B8 ("No pudimos leer esa ubicación…") no cambia de texto en esta iteración, salvo la nueva versión sin la línea de baja (HU-04).

### 3.9 Formas de pago por transferencia (nueva versión de B14) — nueva en rev. 3.1
Decisiones del dueño (rev. 3.1): nueva versión que **quita la pregunta redundante "¿Pagaste por transferencia?"** (el cliente ya pulsó "Transferencia") y **pasa el texto a usted**. Todo lo demás queda igual: cuentas bancarias, advertencias y la petición de enviar el comprobante con su emoji 📸. El valor actual de `PAGO_MENSAJE_TEXTO` y el texto por defecto quedan intactos hasta que se active la nueva versión (§3.0).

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
📸 Envíenos el comprobante por este chat. Así validamos su pago y seguimos con la entrega. 🚚

¡Gracias por su compra! 💙
```

Cambios exactos respecto al texto actual:
| Texto actual | Nueva versión | Motivo |
|---|---|---|
| `💳 *PAGA AL RECIBIR TU PEDIDO*` | `💳 *PAGUE AL RECIBIR SU PEDIDO*` | usted |
| `Puedes pagar en efectivo o por transferencia bancaria. 🙌` | `Puede pagar en efectivo o por transferencia bancaria. 🙌` | usted |
| `📸 *¿Pagaste por transferencia?*` + salto de línea + `Envíanos el comprobante por este chat. Así validamos tu pago y seguimos con la entrega. 🚚` | `📸 Envíenos el comprobante por este chat. Así validamos su pago y seguimos con la entrega. 🚚` | pregunta redundante quitada + usted |
| `¡Gracias por tu compra! 💙` | `¡Gracias por su compra! 💙` | usted |

- `[Seguro]` Las advertencias, los separadores y el bloque de cuentas no cambian.
- Si el valor guardado de `PAGO_MENSAJE_TEXTO` en un entorno difiere del texto por defecto, qué base se usa para la nueva versión se decide en P-22.

## 4. Historias de usuario y criterios de aceptación

### HU-01 Plantilla inicial con el día de la entrega (Must) — modificada en rev. 3.1
Como cliente, quiero que el primer mensaje diga qué día es la entrega, para no confundir "entre las 11:30 AM y las 2:30 PM" de mañana con hoy.

```gherkin
Escenario: Envío por la noche con ruta del día siguiente
  Dado la T1 v3 APROBADA en Meta
  Y una orden de "Alejandro Pérez" de "MANDADOS SLS" cuya ruta ofrecida es R1 del domingo 13/12
  Cuando el bot envía la T1 el sábado 12/12 a las 19:42
  Entonces el cuerpo dice "¿Estará disponible para recibirlo mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM?"
  Y termina con "👇 Toque una opción para responder."
  Y lleva 2 botones: "Sí" (índice 0) y "No" (índice 1)

Escenario: Encabezado sin cambios (DECIDIDO, rev. 3.1)
  Dado la T1 v2 y la T1 v3 registradas
  Entonces el encabezado de la T1 v3 es idéntico, carácter por carácter, al de la T1 v2
  Y usa la misma variable {{customer_name}} con el mismo origen
  Y para "Alejandro Pérez" el encabezado enviado con la v3 es igual al que se enviaría con la v2

Escenario: Solo cambia el cuerpo (DECIDIDO, rev. 3.1)
  Entonces las únicas diferencias entre los cuerpos de la v2 y la v3 son {{dia_entrega}} delante de "entre las", "Estará" en lugar de "Estarás" y "Toque" en lugar de "Toca"
  Y el cuerpo de la v3 tiene 4 variables: company_name, dia_entrega, rango_inicio y rango_fin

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

### HU-02 Convivencia de la T1 v2 y la v3 (Must) — modificada en rev. 3.1
Como dueño, quiero seguir usando la plantilla actual mientras Meta revisa la v3 y que el cambio ocurra solo cuando Meta la apruebe, para no detener la coordinación.

```gherkin
Escenario: v3 sin aprobar
  Dado la T1 v3 en estado PENDING, REJECTED, PAUSED o DISABLED en Meta
  Cuando se envía una T1
  Entonces se usa la T1 v2
  Y 0 órdenes reciben la T1 v3

Escenario: Activación automática al aprobarse (DECIDIDO, rev. 3.1)
  Dado la T1 v3 en PENDING
  Cuando Meta la aprueba (APPROVED)
  Entonces, sin acción de un administrador, la T1 v3 se usa en el 100 % de los envíos de T1 desde ese momento
  Y la T1 v2 deja de usarse para nuevos envíos
  Y las órdenes que ya recibieron la T1 v2 no reciben otra T1

Escenario: La v2 no se toca
  Entonces el encabezado, el cuerpo, las variables y el registro de la T1 v2 no cambian ni se borran

Escenario: Botones de ambas versiones
  Cuando un cliente pulsa "Sí" o "No" de una T1 v2 enviada antes del cambio
  Entonces el bot responde según la ruta y la fecha de ese mensaje

Escenario: El cambio queda registrado
  Cuando cambia la plantilla en uso
  Entonces el historial de configuración registra la plantilla anterior, la nueva, "Meta" como origen y la fecha
```
Qué plantilla se usa si la v3, ya aprobada, se pausa o Meta la rechaza después queda en P-04.

### HU-03 Lista de rutas con el día en cada opción (Must)
Como cliente, quiero ver el día en cada horario de la lista, para elegir sin dudar de qué fecha es.

```gherkin
Escenario: Rutas del día siguiente
  Dado que el cliente pulsa "No" el sábado 12/12 a las 19:43 sobre una oferta de R1 del domingo 13/12
  Cuando el bot envía la lista B17 (nueva versión)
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

### HU-04 Pie "Responda BAJA" una sola vez (Must)
Como cliente, quiero ver la opción de darme de baja una vez y no en cada mensaje, para que la conversación no parezca repetitiva.

```gherkin
Escenario: Con la T1 v3 con pie (si P-03 lo confirma)
  Dado una conversación que empezó con la T1 v3 con el pie "Responda BAJA si no desea recibir más mensajes"
  Cuando el bot envía B17, B2, B8, el aviso en ruta o la respuesta a texto libre (3.7)
  Entonces ninguno de esos mensajes lleva la línea de baja

Escenario: Con una T1 sin pie (v2, o v3 si P-03 lo decide así)
  Dado una conversación que empezó con una T1 sin pie
  Cuando el bot envía su primer mensaje libre de esa coordinación
  Entonces ese mensaje lleva la línea "Responda BAJA si no desea recibir más mensajes" una sola vez
  Y los mensajes siguientes de esa coordinación no la llevan

Escenario: Conteo
  Entonces en cada coordinación de una orden (o grupo) la línea de baja aparece exactamente 1 vez, contando plantilla y mensajes libres

Escenario: Textos actuales intactos (regla §3.0)
  Entonces los textos sin la línea de baja son versiones nuevas
  Y los textos actuales con la línea de baja siguen disponibles hasta que se active la nueva versión

Escenario: BAJA sigue funcionando
  Dado un mensaje sin la línea de baja
  Cuando el cliente escribe "BAJA"
  Entonces se aplica la baja vigente y el bot responde M10
```
Qué cuenta como "coordinación" en los mensajes de seguimiento de otros días (T2, T3, B6, B6U, B7, B11, B13) y si la T1 v3 lleva el pie queda en P-03.

### HU-05 Agradecimiento al recibir la ubicación, sin hablar del mensajero (Must)
Como cliente, quiero un agradecimiento corto al enviar mi ubicación, para no esperar una llamada del mensajero antes de tiempo.

```gherkin
Escenario: Pin válido
  Dado la nueva versión del agradecimiento activada
  Cuando el cliente envía un pin válido y la orden queda lista para ruta o con el paquete aún sin llegar al almacén
  Entonces en 1 minuto o menos el bot envía el texto 3.3
  Y el texto no contiene las palabras "mensajero" ni "comunicando"

Escenario: Pin tras el corte de la ruta elegida
  Entonces el mensaje es B16R seguido del texto 3.3, en un solo mensaje, como hoy

Escenario: Confirmación por "Sí, misma ubicación" (B13)
  Entonces se confirma con el mismo texto 3.3

Escenario: Texto actual intacto (regla §3.0)
  Dado que CONFIRMACION_TEXTO tiene guardado el texto actual
  Cuando se publica este cambio
  Entonces el valor guardado de CONFIRMACION_TEXTO no cambia
  Y el texto 3.3 queda como nueva versión
  Y mientras la nueva versión no se active, el bot sigue enviando el texto actual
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
  Entonces se envía un único mensaje con la variante A (3.4): "🚚 Su orden está en ruta con nuestro mensajero Juan." y "Notamos que su orden es para *pagar al recibir*. ¿Cómo va a pagar?"
  Y los botones "Efectivo" y "Transferencia"
  Y el Historial registra el aviso en ruta y la pregunta de pago enviada

Escenario: Origen del nombre del mensajero (DECIDIDO, P-05)
  Entonces {NOMBRE_MENSAJERO} sale de la relación orden–mensajero guardada al asignar la orden a un delivery
  Y con la propuesta de P-05 se muestra el primer nombre ("Juan")

Escenario: Sin nombre del mensajero (PROPUESTA, P-05)
  Dado que la relación orden–mensajero no tiene nombre
  Entonces el aviso dice "🚚 Su orden está en ruta con nuestro mensajero."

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

Escenario: Pregunta actual intacta (regla §3.0)
  Entonces el valor guardado de PAGO_PREGUNTA_TEXTO no cambia
```

### HU-08 Aviso "en ruta" para órdenes ya pagadas (Must) — modificada en rev. 3
Como cliente que ya pagó, quiero que el aviso no hable de pago, para no creer que me cobran dos veces.

```gherkin
Escenario: Factura pagada (DECIDIDO, rev. 3)
  Dado TOTAL y PAGO presentes y TOTAL <= PAGO
  Cuando la factura pasa a ASIGNADA
  Entonces se envía la variante C ("🚚 Su orden está en ruta con nuestro mensajero {NOMBRE_MENSAJERO}."), sin botones
  Y 0 mensajes con el texto "ya está pagada"
  Y 0 preguntas de pago y 0 mensajes con cuentas
```

### HU-09 Efectivo, Transferencia y comprobantes desde el aviso en ruta (Must) — modificada en rev. 3.1
Como cliente, quiero que al elegir la forma de pago me llegue la información que necesito, para pagar sin pasos nuevos.

```gherkin
Escenario: Efectivo
  Cuando el cliente pulsa "Efectivo" en el aviso en ruta
  Entonces en 1 minuto o menos recibe B19 una sola vez (la nueva versión en usted de 3.5 si está activada) y 0 mensajes con cuentas
  Y el Historial registra "Forma de pago elegida: Efectivo"

Escenario: Transferencia
  Cuando el cliente pulsa "Transferencia"
  Entonces en 1 minuto o menos recibe B14 (como máximo 1 vez por orden), en la versión activa (actual o la de 3.9)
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

### HU-10 No avisar al cliente de la llegada al almacén (Must) — modificada en rev. 3
Como cliente, quiero no recibir un aviso de almacén que repite lo que ya sé, para recibir solo mensajes útiles.

Decisión del dueño (P-07): la conversación arranca cuando el paquete se retira en el comercio, y el cliente no debe enterarse de la llegada al almacén. Rev. 3: se elimina el caso "paquete que llega tarde para la ruta elegida"; no se registra ni se notifica nada.

```gherkin
Escenario: El paquete llega al almacén con el pin ya recibido (DECIDIDO, P-07)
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
  Entonces el bot responde con B19 o B14 en la versión activa
```

### HU-12 Plantilla aprobada para el aviso en ruta fuera de la ventana de 24 h (Should)
Como dueño, quiero que el aviso en ruta llegue aunque el cliente no haya escrito en las últimas 24 h, para que ningún cliente contra entrega se quede sin la pregunta de pago.

```gherkin
Escenario: Ventana cerrada con plantilla aprobada
  Dado una plantilla UTILITY del aviso en ruta APROBADA en Meta (variantes A y C en usted, con los botones Efectivo/Transferencia en la A)
  Y la ventana de 24 h cerrada
  Cuando la factura pasa a ASIGNADA
  Entonces el aviso se envía con la plantilla y los botones funcionan igual que en el mensaje libre

Escenario: Plantilla sin aprobar
  Entonces se aplica el escenario "Ventana de 24 h cerrada" de HU-07
```
La plantilla se activa automáticamente al aprobarla Meta (misma regla de 3.0). Si cuenta para el máximo de 3 plantillas por orden y 1 por celular al día se decide en P-06.

### HU-13 Novedades y versión (Must)
- Entradas para `Notas_Version.js` con `para: ["Interno"]` (borrador; se validan con `validar-nota.mjs --proyecto`):
  - "Mejorado: el primer mensaje al cliente indica el día de la entrega. Dónde: Bot WhatsApp."
  - "Mejorado: la lista de horarios muestra el día en cada opción. Dónde: Bot WhatsApp."
  - "Mejorado: el aviso para darse de baja aparece una sola vez por conversación. Dónde: Bot WhatsApp."
  - "Nuevo: el cliente recibe un aviso cuando su orden sale con el mensajero y ahí elige cómo pagar. Dónde: Bot WhatsApp."
  - "Mejorado: menos mensajes al cliente: se quitan el aviso de almacén y la mención del mensajero al enviar la ubicación. Dónde: Bot WhatsApp."
  - "Nuevo: lista de pagos por confirmar para validar las transferencias; el mensajero ve la confirmación al momento. Dónde: Panel y vista del mensajero."
  - "Mejorado: si el cliente escribe, el bot le indica el estado de su orden y le ofrece opciones. Dónde: Bot WhatsApp."
  - "Mejorado: todos los mensajes nuevos al cliente usan el trato de usted; la solicitud de ubicación y el mensaje de cuentas son más claros. Dónde: Bot WhatsApp."
- Se cambia la clave de `NOVEDADES` y se actualizan el README y los tests de novedades según las reglas del proyecto.

### HU-14 Confirmación de la transferencia por la administración (Must) — modificada en rev. 3.1
Como dueño, quiero que la administración confirme cada transferencia y que el mensajero lo vea en tiempo real en su perfil, para no entregar una orden contra entrega sin cobrar.

```gherkin
Escenario: Comprobante recibido (DECIDIDO)
  Dado una orden en ruta cuyo cliente eligió "Transferencia" y recibió B14
  Cuando el cliente envía un comprobante válido al bot
  Entonces el estado de pago pasa de PENDIENTE a POR_CONFIRMAR
  Y la orden sigue EN_RUTA
  Y el bot envía solo el acuse (nueva versión propuesta: "¡Gracias! Recibimos su comprobante 📸.")

Escenario: Acuse actual intacto (regla §3.0)
  Dado que la nueva versión del acuse no está activada
  Entonces el bot envía el acuse actual sin cambios

Escenario: Cola de la administración (DECIDIDO)
  Cuando un usuario interno abre "Pagos por confirmar"
  Entonces ve cada orden POR_CONFIRMAR con su comprobante, el monto y la acción Confirmar

Escenario: Confirmación (DECIDIDO)
  Cuando la administración confirma el pago en el sistema
  Entonces el estado de pago pasa a CONFIRMADO
  Y la orden registra la confirmación con el usuario y la fecha
  Y el perfil del mensajero muestra el nuevo estado sin recargar, en 10 segundos o menos (umbral propuesto, P-20)
  Y el cliente recibe 0 mensajes

Escenario: El mensajero espera la confirmación (DECIDIDO, rev. 3.1)
  Dado una orden contra entrega con el pago POR_CONFIRMAR
  Cuando el mensajero la abre en su perfil
  Entonces ve que el pago está por confirmar y que debe esperar en la ubicación
  Y no se retira de la ubicación hasta que el pago esté CONFIRMADO
```
El pago rechazado queda fuera de alcance (§6). Quién puede confirmar, la comparación del monto y los comprobantes múltiples los define el ADR como valores por defecto razonables. El texto exacto que ve el mensajero lo define UX.

### HU-15 Nuevas versiones sin modificar plantillas ni textos actuales (Must) — modificada en rev. 3.1
Como dueño, quiero que cada cambio de texto sea una versión nueva que conviva con la actual y entre en uso al aprobarse, para no perder lo que funciona.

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

Escenario: Antes de aprobar o activar
  Dado una nueva versión creada y aún no aprobada por Meta (plantillas) o no activada (textos, P-17)
  Entonces el cliente recibe la versión actual en el 100 % de los casos

Escenario: Activación automática de plantillas (DECIDIDO, rev. 3.1)
  Cuando Meta aprueba una plantilla nueva de esta spec
  Entonces desde ese momento el cliente recibe la nueva, sin acción de un administrador
  Y la versión anterior deja de usarse para nuevos envíos, sin borrarse
  Y el historial de configuración registra el cambio, el origen "Meta" y la fecha

Escenario: Textos en usted (DECIDIDO, rev. 3.1)
  Entonces el 100 % de los textos nuevos de esta spec están en usted
  Y ninguno contiene "tu orden", "tu pedido", "tu pago", "tu compra", "Estarás", "Toca", "Envíanos", "Puedes" ni "Responde BAJA"
```
Cómo se activan y versionan los textos del bot que no pasan por Meta queda en P-17.

### HU-16 Respuesta con el estado de la orden cuando el cliente escribe (Must) — modificada en rev. 3.1
Como cliente, quiero que al escribirle al bot me diga en qué va mi orden y qué puedo hacer, para no recibir un menú genérico.

```gherkin
Escenario: Texto libre sin ubicación
  Dado la nueva versión activada
  Y una orden de "Alejandro Pérez" sin ubicación y sin mensajero asignado
  Cuando el cliente escribe "hola" y no corresponde otra respuesta del bot
  Entonces recibe "Hola nuevamente Alejandro. El estado actual de su orden es: Pendiente de su ubicación."
  Y los botones "Enviar ubicación", "No estaré disponible" y "Pedir ayuda"
  Y 0 menús B1

Escenario: Texto libre con ubicación, antes de la asignación
  Dado una orden con ubicación y sin mensajero asignado
  Cuando el cliente escribe un texto libre
  Entonces los botones son "Cambiar ubicación", "No estaré disponible" y "Pedir ayuda"

Escenario: Texto libre con la orden asignada a un mensajero (DECIDIDO, rev. 3.1)
  Dado una orden asignada al mensajero "Juan Pérez"
  Cuando el cliente escribe un texto libre
  Entonces recibe "Hola nuevamente Alejandro. El estado actual de su orden es: En ruta con nuestro mensajero Juan."
  Y el único botón es "Pedir ayuda"
  Y 0 botones "Cambiar ubicación" o "No estaré disponible"

Escenario: Estado amigable
  Entonces {{ESTADO_CLIENTE}} es una etiqueta de la tabla de 3.7 (aprobadas en rev. 3.1; las de entregada, devuelta y cancelada según P-16)
  Y en el 100 % de las respuestas no aparece ningún estado interno (por ejemplo, LISTA_PARA_RUTA, EN_RUTA, PENDIENTE, ASIGNADA)
  Y en el 100 % de las respuestas no aparece la palabra "almacén"

Escenario: Varias órdenes activas (PROPUESTA, P-16)
  Dado 2 órdenes activas no agrupadas del mismo celular, de "Comercio A" y "Comercio B"
  Cuando el cliente escribe un texto libre
  Entonces recibe 1 solo mensaje con una línea por orden y su etiqueta

Escenario: Sin línea de baja
  Entonces la respuesta no contiene "BAJA"

Escenario: No estaré disponible
  Cuando el cliente pulsa "No estaré disponible"
  Entonces recibe la lista de rutas futuras con el día en cada fila (3.2)
  Y al elegir una ruta se aplica la regla vigente de la lista B17

Escenario: Enviar o cambiar ubicación
  Cuando el cliente pulsa "Enviar ubicación" o "Cambiar ubicación"
  Entonces recibe la solicitud de ubicación en la versión activa (la nueva de 3.8 si está activada)

Escenario: Pedir ayuda
  Cuando el cliente pulsa "Pedir ayuda"
  Entonces se aplica el flujo de ayuda que defina P-18
  Y el siguiente texto libre del cliente muestra "Un miembro de nuestro equipo le contactará"

Escenario: Texto actual intacto (regla §3.0)
  Dado la nueva versión sin activar
  Cuando el cliente escribe un texto libre
  Entonces recibe el menú B1 actual sin cambios

Escenario: Tiempo de respuesta
  Entonces la respuesta llega en 1 minuto o menos desde el mensaje del cliente
```

### HU-17 Solicitud de ubicación con emojis y sin línea de baja (Should) — nueva en rev. 3.1
Como cliente, quiero una solicitud de ubicación más visual y sin el aviso de baja repetido, para entender de un vistazo qué debo enviar.

```gherkin
Escenario: Nueva versión activada
  Dado la nueva versión de B2 activada
  Cuando el bot pide la ubicación (tras "Sí", tras elegir horario o por los botones de 3.7)
  Entonces el cuerpo es exactamente el texto aprobado de 3.8
  Y empieza con "📍 " y contiene "📲 " y "🗺️"
  Y no contiene "BAJA"
  Y el cliente ve el botón de WhatsApp para enviar su ubicación, como hoy

Escenario: Pin tras la nueva solicitud
  Cuando el cliente envía un pin válido en respuesta a la nueva versión
  Entonces el bot sigue la regla vigente del pin (HU-05)

Escenario: Texto actual intacto (regla §3.0)
  Dado la nueva versión de B2 sin activar
  Cuando el bot pide la ubicación
  Entonces envía el texto actual de B2 sin cambios, con su línea de baja
```

### HU-18 Mensaje de cuentas sin la pregunta redundante y en usted (Should) — nueva en rev. 3.1
Como cliente que ya eligió "Transferencia", quiero que el mensaje de cuentas no me pregunte si pagué por transferencia, para recibir solo la instrucción de enviar el comprobante.

```gherkin
Escenario: Nueva versión activada
  Dado la nueva versión de B14 activada
  Cuando el cliente pulsa "Transferencia"
  Entonces recibe el texto de 3.9 con el bloque de cuentas vigente en lugar de {{CUENTAS}}
  Y el texto no contiene "¿Pagaste por transferencia?"
  Y contiene la línea "📸 Envíenos el comprobante por este chat. Así validamos su pago y seguimos con la entrega. 🚚"

Escenario: Todo lo demás igual
  Entonces, salvo los 4 cambios de la tabla de 3.9, el texto coincide carácter por carácter con la versión actual
  Y las cuentas bancarias, las advertencias y los separadores no cambian

Escenario: Comprobantes
  Dado la nueva versión de B14 enviada a la orden
  Entonces la compuerta de comprobantes funciona igual que con la versión actual (ADR 007)

Escenario: Texto actual intacto (regla §3.0)
  Dado la nueva versión de B14 sin activar
  Entonces el valor guardado de PAGO_MENSAJE_TEXTO no cambia
  Y el cliente recibe el texto actual, con la pregunta
```

## 5. Prioridad MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01 a HU-11, HU-13, HU-14, HU-15, HU-16 |
| Should | HU-12, HU-17, HU-18 |
| Could | — |
| Won't (esta iteración) | Pasar a usted los textos actuales que no tienen nueva versión en esta iteración (T2 y T3 v2, B6, B6U, B7, B11); añadir el día a T2 y T3 (dicen "hoy" y solo ofrecen rutas de hoy); cambiar el nombre "Smart Logistic Solution"; cambiar el encabezado de la T1; recordatorio de la pregunta de pago; mensajes al cliente de "pago confirmado", "pago rechazado" u "orden ya pagada"; flujo de pago rechazado; aviso de cambio de ruta cuando el paquete llega tarde al almacén |

Historias quitadas en la rev. 3: ninguna completa. Se quitaron la variante B del aviso en ruta (HU-08), el escenario de paquete tarde (HU-10) y los mensajes al cliente de confirmación y rechazo (HU-14). En la rev. 3.1 se quita de HU-14 el escenario de rechazo (fuera de alcance) y se añaden HU-17 y HU-18 (Should: mejoran la claridad, pero no bloquean el rediseño del flujo; el dueño puede subirlas a Must).

## 6. Fuera de alcance
- Crear y enviar las plantillas a Meta (lo hace el dueño).
- Modificar o borrar las plantillas y los textos actuales (§3.0).
- Cambiar el encabezado de la T1 (la v3 conserva el de la v2).
- Cambiar rutas, rangos, margen, corte, calendario (incluidos los domingos), la cadencia T1-T3, el plazo de 48 h o los máximos de plantillas.
- Cambiar los textos de B15 y de los mensajes de seguimiento (B6, B6U, B7, B8, B11), salvo la nueva versión sin la línea de baja.
- Cambiar en B14 algo distinto de la pregunta "¿Pagaste por transferencia?" y del paso a usted (cuentas, advertencias y separadores quedan igual).
- **Pago rechazado** (decisión del dueño, rev. 3.1: en la práctica no ocurre): sin estado RECHAZADO, sin acción Rechazar y sin flujo del mensajero ante un rechazo.
- Cualquier mensaje al cliente sobre el resultado de la validación del pago o sobre una orden ya pagada.
- Registrar o notificar que un paquete llegó tarde para la ruta elegida.
- El tratamiento de stickers (resuelto en el fix #154), audios y otros mensajes no admitidos.
- Cambiar el estado o los montos de la factura según la respuesta del cliente.
- Las T2 y T3 v3.

## 7. Métricas de éxito
Revisión del Historial durante 2 semanas desde la activación:
- 0 T1 v3 enviadas antes de su aprobación en Meta; el 100 % de las T1 enviadas después de la aprobación usan la v3, con `{{dia_entrega}}` correcto según la tabla 3.1.1.
- El 100 % de las T1 v3 con el encabezado idéntico al de la T1 v2.
- 0 plantillas o textos actuales modificados; 0 migraciones aplicadas editadas.
- El 100 % de los textos nuevos enviados en usted (0 coincidencias de las palabras de tú listadas en HU-15).
- El 100 % de las filas de horario de B17 muestran el día y la fecha; 0 filas de más de 24 caracteres.
- 0 conversaciones con la línea de baja más de 1 vez.
- 0 B18 en respuesta a un pin; 0 B4b enviados.
- El 100 % de los agradecimientos tras el pin sin la palabra "mensajero".
- Con la nueva B2 activada: el 100 % de las solicitudes de ubicación con el texto de 3.8 y 0 con "BAJA".
- Con la nueva B14 activada: 0 mensajes de cuentas con "¿Pagaste por transferencia?" y el 100 % con la línea del comprobante con 📸.
- El 100 % de las órdenes coordinadas que pasan a ASIGNADA con la ventana abierta reciben el aviso en ruta (en 5 minutos o menos, P-12).
- 0 órdenes con más de 1 pregunta de pago; 0 preguntas de pago a facturas pagadas; 0 mensajes "ya está pagada"; 0 mensajes con cuentas a quien no pulsó "Transferencia".
- 0 mensajes al cliente tras confirmar un pago; el 100 % de los comprobantes recibidos con 1 solo acuse.
- El 100 % de las confirmaciones visibles en el perfil del mensajero en 10 segundos o menos (P-20).
- El 100 % de las respuestas a texto libre con una etiqueta de la tabla de 3.7; 0 con estados internos o con la palabra "almacén"; 0 menús B1 enviados por texto libre tras la activación; 0 respuestas con "Cambiar ubicación" o "No estaré disponible" a órdenes asignadas a un mensajero.
- Seguimiento sin meta (4 semanas comparadas con las 4 anteriores): mensajes del bot por orden coordinada (hoy, 7 en la prueba en vivo), % de "No" a la T1, reparto Efectivo / Transferencia / sin respuesta, % de órdenes con comprobante, tiempo entre comprobante y confirmación, tiempo entre la solicitud de ubicación y el pin, uso de cada botón de 3.7 y número de BAJA.

## 8. Riesgos para el architect
- `[Probable]` **Ventana de 24 h.** La asignación al mensajero puede llegar más de 24 h después del último mensaje del cliente (por ejemplo, con "Otro día", con un pin el día anterior o con un paquete que tarda en llegar al almacén). Sin una plantilla aprobada (HU-12), el cliente contra entrega no recibe la pregunta de pago y el mensajero no sabe cómo pagará. Hay que medir cuántas asignaciones caen fuera de la ventana.
- `[Probable]` **Mensajero esperando en la puerta.** Por decisión del dueño, el mensajero espera hasta que la administración confirme la transferencia, y el cliente no recibe el resultado. Cada minuto entre el comprobante y la confirmación retiene al mensajero. Hay que medir ese tiempo y la cobertura de personal para la cola.
- `[Especulando]` **Rechazo fuera de alcance.** Si alguna vez una transferencia no se acredita, no hay flujo en el sistema; se resolvería fuera del sistema. El dueño indica que en la práctica no ocurre.
- `[Probable]` **Flujo de comprobantes (B14 / ADR 007).** La compuerta de comprobantes (`SLS_WA_PAGO_INFO = ENVIADO`) no cambia; se añade un estado de pago separado de la orden y una cola nueva. La nueva versión de B14 (3.9) no debe alterar la compuerta.
- `[Seguro]` **Versionado (§3.0).** Ningún texto actual se sobrescribe. Los textos con pie de baja (`TextosBot.cs`), B2 y el menú B1 no están en la base de datos; B14, B16, B18 y B19 sí. Hay que definir cómo conviven sus versiones (P-17).
- `[Seguro]` **Activación automática de la T1 v3.** Por decisión del dueño, la v3 sustituye a la v2 en cuanto Meta la aprueba, sin control manual previo. Es el comportamiento actual del selector (ADR 009 D-A1).
- `[Probable]` **Encabezado de la T1 v3.** El encabezado debe copiarse literalmente de la v2 aprobada en Meta; la documentación interna (Anexo del ADR 009) y lo que vio el cliente no coinciden (P-21). Un encabezado distinto rompería la decisión del dueño.
- `[Probable]` **Mezcla de tú y usted.** Hasta que se activen todas las versiones nuevas, y siempre en los mensajes sin nueva versión (T2, T3, B6, B6U, B7, B11), el cliente puede recibir textos en tú y en usted en la misma conversación.
- `[Seguro]` **El cliente no sabe nada mientras el paquete llega al almacén.** Por decisión del dueño (P-07 y rev. 3), entre el agradecimiento y el aviso en ruta no hay mensajes, ni siquiera si el paquete llega tarde para la ruta elegida.
- `[Probable]` **Paquete todavía en traslado.** La T1 dice "listo para entregar" y ofrece rutas mientras el paquete aún viaja del comercio a SLS. Si el paquete no alcanza la ruta elegida, el cliente no recibe aviso (decisión rev. 3) y la etiqueta "Programada para…" de 3.7 podría mostrar una ruta que ya no se cumple (P-16).
- `[Seguro]` **Origen de "en ruta".** Hoy ASIGNADA lleva la orden a `EN_RUTA` sin mensaje, incluso sin pin. "Quitar" la devuelve a la lista. Falta definir el aviso para órdenes sin pin y para las reasignaciones a otro mensajero (P-11, P-15).
- `[Especulando]` **Rechazo de Meta.** Meta puede rechazar la T1 v3 por la proporción de variables. Alternativa en P-02.
- `[Probable]` **Límite de 24 caracteres de la lista.** Para R1 el formato pedido no cabe (P-01).
- `[Probable]` **Coste.** Si el aviso en ruta usa una plantilla fuera de la ventana, cada envío se cobra como Utilidad. Dentro de la ventana, los mensajes libres no tienen coste.

## 9. Preguntas abiertas
| # | Pregunta | Estado / propuesta |
|---|---|---|
| P-01 | Las filas de R1 (`11:30 AM–2:30 PM`) no caben en 24 caracteres con el formato pedido. ¿Qué formato usamos? | Abierta. a) Título `Dom 13/12 · 11:30 AM` y descripción `Hasta las 2:30 PM` (solo cuando no cabe). b) Título con el día y la hora de inicio en todas las filas y el rango completo en la descripción. |
| P-02 | Estructura y variables de la T1 v3. | **Estructura CERRADA (rev. 3.1):** encabezado de la v2 sin cambios (`{{customer_name}}`), variables con nombre (`NAMED`) y cuerpo con 4 variables (`company_name`, `dia_entrega`, `rango_inicio`, `rango_fin`). Sigue abierto solo el plan B: si Meta la rechaza, ¿se unen el día y el rango en una sola variable? Propuesta: mandarla primero tal como está en 3.1. |
| P-03 | ¿La línea de baja se repite en los seguimientos de otros días (T2, T3, B6, B6U, B7, B11, B13), en la recoordinación tras una devolución o en una orden nueva del mismo celular? ¿La T1 v3 lleva el pie "Responda BAJA si no desea recibir más mensajes", dado que la decisión de rev. 3.1 dice que solo cambia el cuerpo? | Abierta. Propuesta: pie en la v3; una vez por coordinación de orden o grupo; los seguimientos de otros días no la repiten. Si la v3 no lleva pie, se aplica a la v3 el escenario "Con una T1 sin pie" de HU-04. |
| P-04 | Activación de la T1 v3. | **Activación CERRADA (rev. 3.1):** automática al aprobarla Meta; la v2 deja de usarse en ese momento. Sigue abierto: si la v3 aprobada se pausa o Meta la rechaza o la pausa después, ¿vuelve a usarse la v2 automáticamente? Propuesta: sí (comportamiento actual del selector, ADR 009 D-A1). |
| P-05 | ¿Nombre completo o primer nombre del mensajero? | Origen DECIDIDO. Sigue abierto el formato. PROPUESTA: primer nombre; sin nombre, "con nuestro mensajero". |
| P-06 | Si el aviso en ruta usa una plantilla fuera de la ventana, ¿cuenta para el máximo de 3 plantillas por orden y 1 por celular al día? | Abierta. |
| P-07 | Mensajes al cliente al llegar el paquete al almacén. | **CERRADA (rev. 3):** 0 mensajes; se elimina también el aviso por paquete tarde. |
| P-08 | ¿Se reemplaza el texto de confirmación guardado? | **CERRADA (rev. 3):** no; el texto 3.3 es una nueva versión y el actual queda intacto (§3.0). |
| P-09 | ¿Se aprueban los textos en usted de 3.3 (agradecimiento), 3.4 (aviso en ruta A y C), 3.5 (B19), 3.6 (acuse "¡Gracias! Recibimos su comprobante 📸."), 3.8 (B2) y 3.9 (B14)? | Abierta. |
| P-10 | ¿Se mantiene B19 o se crea una nueva versión? | **CERRADA (rev. 3.1):** nueva versión en usted (3.5); su texto se aprueba en P-09. |
| P-11 | ¿Se envía el aviso en ruta a órdenes sin pin o cuando el interruptor de pago está apagado? | Abierta. Solo a órdenes con pin; con el interruptor apagado, variante C. |
| P-12 | ¿Tiempo máximo entre la asignación y el aviso en ruta? | Abierta. 5 minutos. |
| P-13 | ¿Se unifica "tú" y "usted"? | **CERRADA (rev. 3.1):** usted en todos los textos nuevos; pie "Responda BAJA si no desea recibir más mensajes". Los textos sin nueva versión en esta iteración no cambian (Won't). |
| P-14 | Confirmación de transferencias. | **CERRADA (rev. 3.1):** comprobante → POR_CONFIRMAR → la administración confirma en el sistema → el mensajero lo ve en su perfil en tiempo real y espera en la ubicación hasta entonces; sin mensajes al cliente; pago rechazado fuera de alcance. Quién confirma, comparación del monto y comprobantes múltiples pasan al ADR como valores por defecto razonables. |
| P-15 | Si se quita la asignación y se asigna a otro mensajero, ¿nuevo aviso con el nuevo nombre? | Abierta. Sí, variante C, como máximo 1 por asignación. |
| P-16 | Etiquetas de estado para el cliente (3.7). | **Etiquetas base APROBADAS (rev. 3.1).** Siguen abiertas las PROPUESTAS de 3.7: entregada ("Entregada. ¡Gracias por su confianza!"), devuelta ("No pudimos entregarla. Un miembro de nuestro equipo le contactará"), cancelada ("Cancelada. Si tiene dudas, comuníquese con {comercio}") y el formato de varias órdenes. También: qué mostrar si la ruta "Programada" ya no se cumple porque el paquete llegó tarde. |
| P-17 | Versionado de los textos del bot que no pasan por Meta: ¿cómo conviven las versiones de los que hoy no están en la base de datos (pie de baja, B1, B2, B17)? ¿Cómo se activan (todas juntas, una a una, automáticamente al publicar la versión del sistema)? | Abierta. PROPUESTA: activación conjunta de todo el rediseño al publicarse; la T1 v3 y la plantilla del aviso en ruta se activan solas al aprobarlas Meta. |
| P-18 | Botones de 3.7. | **Parcialmente CERRADA (rev. 3.1):** con la orden asignada a un mensajero, solo "Pedir ayuda"; antes de la asignación, los 3 botones. Sigue abierto: ¿"No estaré disponible" incluye rutas de hoy aún no cerradas o solo de días siguientes? ¿"Pedir ayuda" usa el flujo de ayuda actual (pausa y aviso al personal)? ¿"Cambiar ubicación" mantiene la ruta elegida? |
| P-19 | Pago rechazado y texto del mensajero. | **CERRADA (rev. 3.1):** rechazo fuera de alcance; el mensajero espera en la ubicación hasta la confirmación y lo ve en su perfil. El texto exacto de la pantalla del mensajero lo define UX. |
| P-20 | ¿Tiempo máximo para que el mensajero vea la confirmación? | Abierta. PROPUESTA: 10 segundos. |
| P-21 | ¿Cuál es el literal exacto del encabezado y del cuerpo vigentes de la T1 v2 en Meta? El Anexo del ADR 009 dice `Hola {{customer_name}}` y el cliente vio "Hola Alejandro, somos Smart Logistic Solution 👋🚚"; el cuerpo del Anexo empieza con "📦" y en la transcripción de la prueba no aparece. | Abierta (nueva en rev. 3.1). Propuesta: el dueño copia el encabezado y el cuerpo desde el administrador de plantillas de Meta antes de crear la v3, y se actualiza el Anexo del ADR 009. |
| P-22 | Si el valor guardado de `PAGO_MENSAJE_TEXTO` en algún entorno difiere del texto por defecto (por una edición desde Opciones), ¿la nueva versión de B14 parte del valor guardado o del texto por defecto? | Abierta (nueva en rev. 3.1). Propuesta: partir del valor guardado en cada entorno y aplicar solo los cambios de la tabla de 3.9. |

### 9.1 Decisiones del dueño (13/12/2026)
| # | Decisión | Revisión |
|---|---|---|
| P-05 | El nombre del mensajero sale de la relación orden–mensajero guardada al asignar la orden a un delivery. | rev. 2 |
| P-07 | La conversación arranca cuando el paquete se retira en el comercio. El cliente no se entera de la llegada al almacén: no se envía nada. | rev. 2; ampliada en rev. 3 |
| P-14 | Comprobante al bot → "transferencia por confirmar" → la administración confirma → el mensajero lo ve en su perfil. Pago rechazado fuera de alcance. | rev. 2; ampliada en rev. 3; cerrada en rev. 3.1 |
| Regla general | No se modifican plantillas ni textos actuales; todo cambio es una nueva versión que convive con la actual hasta activarse. | rev. 3 |
| Acuse | Tras el comprobante, el bot solo agradece; no hay mensaje de "pago confirmado". | rev. 3 |
| Mensajero | No se retira de la ubicación hasta la confirmación; confirmación registrada en la orden y visible en tiempo real en su perfil. | rev. 3; ajustada en rev. 3.1 |
| Orden pagada | Sin "Tu orden ya está pagada…"; aviso en ruta sin parte de pago ni botones. | rev. 3 |
| Paquete tarde | Se elimina el caso: no se registra ni se notifica. | rev. 3 |
| Texto libre | Respuesta con el estado amigable de la orden y botones de ubicación, no disponibilidad y ayuda, en lugar del menú B1. | rev. 3 |
| T1 v3 | Mantiene el encabezado actual de la T1 v2 sin cambios; solo cambia el cuerpo (con el día). | rev. 3.1 |
| P-04 | La T1 v3 se activa automáticamente cuando Meta la aprueba y la v2 deja de usarse en ese momento. | rev. 3.1 |
| P-13 | Usted en todos los textos nuevos; pie "Responda BAJA si no desea recibir más mensajes". | rev. 3.1 |
| P-16 | Aprobadas las etiquetas de sin ubicación, programada, en ruta, reprogramada y pausa de ayuda. | rev. 3.1 |
| P-18 | Con la orden asignada a un mensajero, la respuesta a texto libre solo ofrece "Pedir ayuda"; antes, los 3 botones. | rev. 3.1 |
| P-19 | Pago rechazado fuera de alcance; en la práctica no ocurre. | rev. 3.1 |
| B2 | Nueva versión de la solicitud de ubicación con emojis y sin pie de baja; el texto actual queda intacto. | rev. 3.1 |
| B14 | Nueva versión sin la pregunta "¿Pagaste por transferencia?" y en usted; cuentas, advertencias y petición del comprobante con 📸 quedan igual. | rev. 3.1 |

## 10. Historial de revisiones
| Rev. | Fecha | Cambios |
|---|---|---|
| 1 | 13/12/2026 | Versión inicial tras la prueba en vivo del 12/12/2026. |
| 2 | 13/12/2026 | Decididos P-05 (origen del nombre del mensajero), P-07 (silencio al llegar al almacén) y P-14 (confirmación de transferencias). Confirmadas las entregas los domingos. |
| 3 | 13/12/2026 | Nueva regla general de versionado (§3.0, HU-15). Acuse corto del comprobante como nueva versión y sin mensajes de pago confirmado o rechazado (3.6, HU-14). El mensajero espera la confirmación y la recibe en tiempo real. Eliminada la variante B "orden ya pagada" (HU-08 usa la C). Eliminado el aviso por paquete tarde (HU-10). Nueva respuesta a texto libre con estado amigable (3.7, HU-16). Cerradas P-07 y P-08; nuevas P-16 a P-20. Sticker sin respuesta marcado como resuelto en el fix #154. |
| 3.1 | 13/12/2026 | T1 v3 conserva el encabezado de la v2 y solo cambia el cuerpo (día + usted), con variables con nombre (3.1, HU-01); cerrada la estructura de P-02. Activación automática de la T1 v3 al aprobarla Meta, con la v2 fuera de uso desde ese momento (3.0, 3.1.2, HU-02, HU-15; P-04 cerrada en lo principal). Usted en todos los textos nuevos y pie "Responda BAJA…" (P-13 cerrada; textos de 3.1, 3.4, 3.5, 3.6, 3.7, 3.8 y 3.9 reescritos; B19 con nueva versión, P-10 cerrada). Nueva versión de B2 con emojis y sin pie (3.8, HU-17) y de B14 sin "¿Pagaste por transferencia?" (3.9, HU-18). Etiquetas base de estado aprobadas y propuestas para entregada, devuelta, cancelada y varias órdenes (P-16). Con la orden asignada a un mensajero, la respuesta a texto libre solo ofrece "Pedir ayuda" (P-18 parcial). Pago rechazado fuera de alcance; el mensajero espera y ve la confirmación en su perfil (P-14 y P-19 cerradas; detalles al ADR). Nuevas P-21 (literal del encabezado en Meta) y P-22 (base de la nueva B14). Actualizados fuera de alcance, métricas, riesgos y novedades. |

---
Spec lista para aprobación del dueño.
