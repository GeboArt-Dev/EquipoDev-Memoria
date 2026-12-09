---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: formas-de-pago-tras-la-ubicacion
estado: pendiente-aprobacion
fecha: 2026-12-09
---

# Spec - Formas de pago tras la ubicación

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] (v4.3) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] (§8.4, §10.3, §10.6) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Configuracion del bot en Opciones|Spec - Configuracion del bot en Opciones]] · [[Fixes/Fix - Bot entrada telefonos permitidos]]

Pedido del dueño (09/12/2026): cuando el cliente confirma enviando su ubicación, el bot le envía la información de las formas de pago.

## 1. Objetivo
Hoy el cliente confirma la entrega sin saber cómo pagar. Al recibir el pedido puede no tener efectivo o intentar una transferencia que SLS no acepta (interbancaria, Mío, Toke), y eso retrasa o hace fallar la entrega. Beneficiarios: clientes finales, mensajeros (cobran sin sorpresas) y despacho/cobros (reciben comprobantes por el mismo chat).

## 2. Contexto verificado
- `[Seguro]` El pin válido es la confirmación, con o sin botón (spec v4.3, D29). Pulsar un botón no confirma por sí solo (HU-02). El botón legado `CONFIRMA_ENTREGA_OK` se trata como "pedir ubicación" (ADR 005 §10.2).
- `[Seguro]` Con un pin válido el bot responde B3 (texto del dueño) si la orden queda `LISTA_PARA_RUTA` o ya lo estaba, B4 si el paquete sigue en DESPACHADA y B12 si la orden está en `SIN_COORDINACION`. En `PAUSA_AYUDA` no responde (ADR 005 §10.3, filas 5, 6 y 8).
- `[Seguro]` Las respuestas que no son plantillas solo salen dentro de la ventana de 24 h. El mensaje del cliente con el pin abre o renueva esa ventana, así que el texto libre se puede enviar sin plantilla ni costo de plantilla (spec §2.3; ADR §10.3).
- `[Seguro]` Si el cliente se dio de baja, el bot no responde a nada (ADR §10.3, prioridades 1 y 2). Con `WhatsApp_Bot_Activo = false` no responde. Con el envío automático apagado sí responde (ADR §8.1).
- `[Seguro]` En pruebas, el bot solo responde y cambia órdenes de los teléfonos permitidos (Fix v2.5.1).
- `[Seguro]` Política de fallos del bot: errores temporales, 1 reintento a los 5 min; "incierto" (timeout después de enviar), sin reintento; fuera de ventana (131047), sin reintento; el resto es definitivo y se registra saneado (ADR §8.4).
- `[Seguro]` Hoy una imagen o un archivo del cliente se registra en la traza y recibe el menú B1 (máx. 1 cada 30 min) (ADR §10.3, fila 14). Un comprobante de transferencia recibiría el menú.
- `[Seguro]` El bot no lee montos al preparar sus mensajes (ADR §8.2). La factura sí tiene `SUBTOTAL`, `ENVIO`, `TOTAL`, `PAGO` y `PAGO_EMPRESAS` (tabla `FACTURA_DELIVERY`). `[Especulando]` No hay una regla documentada que diga cuál de esos campos indica "ya pagado" o "nada que cobrar".
- `[Probable]` El texto del dueño mide unos 1.000 caracteres, por debajo del límite de 4.096 de un mensaje de texto de WhatsApp.
- `[Seguro]` El texto del dueño trata al cliente de "tú" ("Puedes", "Envíanos", "tu pedido"). El bot usa "usted" por decisión del dueño (spec v4.3, D31).
- `[Seguro]` El texto incluye el nombre y la cédula de una persona física, titular de la cuenta Qik.

## 3. Contenido inicial del mensaje (texto del dueño, literal)

```text
💳 *PAGA AL RECIBIR TU PEDIDO*
Puedes pagar en efectivo o por transferencia bancaria. 🙌

⚠️ *Importante sobre las transferencias*
Solo aceptamos transferencias entre cuentas del *mismo banco* (ej. de Popular a Popular).
❌ No aceptamos transferencias interbancarias.
❌ No aceptamos pagos desde *Mío (Banreservas)* ni *Toke*.

━━━━━━━━━━━━━━━
🏢 *CUENTAS DE LA EMPRESA*
*Smart Logistic Solutions M&D SRL*
RNC: 133-64566-1

🏦 *Banco Popular*
Cuenta corriente: 857739205

🏦 *Banreservas*
Cuenta corriente: 9609546234

🏦 *Banco BHD*
Cuenta de ahorros: 41221660010

🏦 *Banco Santa Cruz*
Cuenta de ahorros: 11082100000566

━━━━━━━━━━━━━━━
🏦 *Qik Banco Digital*
Cuenta de ahorros: 1011020069
Titular: Kelvin de los Santos
Cédula: 029-0017758-1
✅ Cuenta autorizada para recibir pagos de Smart Logistic Solutions M&D SRL.

━━━━━━━━━━━━━━━
📸 *¿Pagaste por transferencia?*
Envíanos el comprobante por este chat. Así validamos tu pago y seguimos con la entrega. 🚚

¡Gracias por tu compra! 💙
```

Este texto se envía tal cual (saltos de línea, emojis y `*negrita*`) hasta que el dueño responda P1, P7 y P8.

## 4. Historias de usuario y criterios de aceptación

### HU-01 Envío de las formas de pago tras la confirmación con ubicación (Must)
Como cliente final, quiero recibir las formas de pago justo después de confirmar con mi ubicación, para tener listo el efectivo o la transferencia correcta cuando llegue el mensajero.

```gherkin
Escenario: Pin válido con el paquete en el almacén
  Dado una orden en "CONTACTANDO" o "EN_CONVERSACION" con la factura en PENDIENTE
  Cuando el cliente envía una ubicación válida
  Entonces el bot envía B3 y después el mensaje de formas de pago, ambos en 1 minuto o menos desde la llegada del pin
  Y el mensaje de pago es un texto libre dentro de la ventana de 24 h abierta por el pin, sin plantilla

Escenario: Pin válido con el paquete aún en DESPACHADA
  Cuando el cliente envía una ubicación válida
  Entonces el bot envía B4 y después el mensaje de formas de pago

Escenario: Pin desde "No estaré disponible" o con "Misma ubicación" (B13)
  Cuando el pin deja la orden lista o confirmada
  Entonces se aplican las mismas reglas que con cualquier pin válido

Escenario: Sin confirmación no hay mensaje de pago
  Cuando el cliente solo pulsa "Enviar ubicación para confirmar", "No estaré disponible", un botón legado o escribe texto
  Entonces no se envía el mensaje de formas de pago
  Cuando el cliente envía un pin fuera de rango o una ubicación en tiempo real
  Entonces no se envía el mensaje de formas de pago

Escenario: Casos sin respuesta del bot
  Dado una orden en "PAUSA_AYUDA", "SIN_COORDINACION", "ENTREGADA" o "CANCELADA", o un cliente dado de baja
  Cuando el cliente envía un pin válido
  Entonces no se envía el mensaje de formas de pago

Escenario: Orden de los mensajes
  Entonces la petición de envío del mensaje de pago sale solo después de que Meta haya aceptado B3 o B4 (respuesta con identificador de mensaje)
  Y si B3 o B4 falla de forma definitiva, el mensaje de pago se intenta igual, porque su contenido no depende de la ruta

Escenario: No cuenta como mensaje proactivo
  Entonces el mensaje de pago no suma al máximo de 3 plantillas ni al de 7 mensajes proactivos de la orden
```

### HU-02 Una sola vez por orden (Must)
Como cliente final, quiero recibir las formas de pago una sola vez por pedido, para no recibir mensajes repetidos.

```gherkin
Escenario: Ubicación repetida
  Dado una orden que ya recibió el mensaje de pago
  Cuando el cliente envía otra ubicación válida (por ejemplo, para corregir el punto)
  Entonces el bot responde B3 con la ruta vigente y se envían 0 mensajes de pago

Escenario: Reintento de Meta del mismo webhook
  Cuando Meta entrega 2 o más veces el mismo mensaje de ubicación (mismo identificador)
  Entonces se envía como máximo 1 mensaje de pago

Escenario: Pines simultáneos
  Cuando llegan 2 pines válidos de la misma orden con menos de 1 segundo de diferencia
  Entonces se envía exactamente 1 mensaje de pago

Escenario: Grupo de órdenes del mismo celular
  Dado un celular con 2 órdenes activas en el mismo grupo
  Cuando el cliente envía 1 pin válido
  Entonces se envía 1 mensaje de pago y las 2 órdenes quedan marcadas como informadas
  Y si todas las órdenes del grupo ya estaban informadas, se envían 0

Escenario: Orden nueva para el mismo celular
  Dado un cliente que recibió el mensaje de pago por la orden A
  Cuando confirma con un pin la orden B (otra factura)
  Entonces recibe el mensaje de pago por la orden B (decisión pendiente en P9)

Escenario: Recoordinación tras devolución
  Dado una orden que recibió el mensaje de pago y vuelve por una devolución aceptada
  Cuando el cliente envía de nuevo su ubicación
  Entonces se envían 0 mensajes de pago
```

### HU-03 Interruptores y teléfonos permitidos (Must)
Como dueño, quiero que el mensaje de pago respete el interruptor del bot y la restricción de pruebas, para no escribir a clientes reales durante las pruebas.

```gherkin
Escenario: Teléfono no permitido en pruebas
  Dado una lista de teléfonos permitidos con valores y un remitente fuera de ella
  Cuando envía un pin válido
  Entonces se envían 0 mensajes (ni B3 ni pago), como en el Fix v2.5.1

Escenario: Bot apagado
  Dado WhatsApp_Bot_Activo = false
  Entonces se envían 0 mensajes de pago

Escenario: Envío automático apagado y bot encendido
  Dado el envío automático apagado
  Cuando el cliente envía un pin válido
  Entonces el mensaje de pago se envía, igual que B3

Escenario: Mensaje de pago desactivado (si el dueño aprueba P1)
  Dado el mensaje de pago desactivado en Opciones > Bot WhatsApp
  Entonces se envían 0 mensajes de pago y el resto de la conversación no cambia
```

### HU-04 Traza y fallos (Must)
Como despachador, quiero ver en la traza de la factura si el cliente recibió las formas de pago, para responder si dice que no sabía cómo pagar.

```gherkin
Escenario: Envío aceptado
  Cuando Meta acepta el mensaje de pago
  Entonces la traza de cada factura del grupo muestra "Formas de pago enviadas" con fecha y hora
  Y después muestra sus marcas de entregado y leído, como el resto de mensajes del bot
  Y la traza no copia el texto completo ni los números de cuenta

Escenario: Error temporal
  Cuando Meta devuelve un error temporal
  Entonces se hace 1 reintento a los 5 minutos, solo si la ventana de 24 h sigue abierta
  Y si vuelve a fallar, la traza muestra "Formas de pago no enviadas" con el motivo saneado y no se reintenta más

Escenario: Resultado incierto, ventana cerrada o error definitivo
  Entonces no se reintenta y la traza registra el motivo

Escenario: La confirmación no depende del mensaje de pago
  Cuando el mensaje de pago falla
  Entonces la orden queda igual (LISTA_PARA_RUTA o con pin) y la ruta asignada no cambia
```

### HU-05 Formato y límites de WhatsApp (Must)
Como dueño, quiero que el mensaje llegue con el formato que escribí, para que se lea claro en el teléfono.

```gherkin
Escenario: Formato
  Entonces el cliente recibe el texto con los mismos saltos de línea, emojis y negritas (*texto*) del apartado 3
  Y 0 caracteres aparecen dañados (por ejemplo, "Ã©" en lugar de "é")

Escenario: Longitud
  Entonces el mensaje enviado tiene 4.096 caracteres o menos
  Y si el texto editado (P1) supera 4.096 caracteres, no se puede guardar y se indica el límite
```

### HU-06 Administración del texto (Should; depende de P1)
Como administrador, quiero editar el texto de las formas de pago en Opciones > Bot WhatsApp, para cambiar cuentas o condiciones sin una nueva versión del sistema.

```gherkin
Escenario: Editar
  Dado un administrador del bot en Opciones > Bot WhatsApp
  Cuando cambia el texto y guarda
  Entonces el siguiente mensaje de pago usa el texto nuevo
  Y el historial de cambios muestra quién, cuándo, el texto anterior y el nuevo

Escenario: Texto vacío
  Cuando intenta guardar el texto vacío o solo con espacios
  Entonces no se guarda y se muestra un error

Escenario: Sin permiso
  Dado un usuario sin permiso de administrador del bot
  Entonces no ve el campo y el servidor rechaza el guardado, como el resto de la página
```

### HU-07 Comprobante de transferencia (Could; depende de P5)
Como despachador, quiero saber cuándo un cliente envió un comprobante por el chat, para validar el pago antes de la entrega.

```gherkin
Escenario: Imagen o documento después del mensaje de pago
  Dado una orden que recibió el mensaje de pago
  Cuando el cliente envía una imagen o un documento
  Entonces la traza muestra "Posible comprobante recibido"
  Y la factura muestra una marca visible en la Consulta en 5 minutos o menos
  Y el bot no responde con el menú B1
```

### HU-08 Novedades y versión (Must)
- La nota de versión (Nuevo, con "Dónde:") se agrega en `Notas_Version.js` para el público que el dueño decida en P6, se cambia la clave de `NOVEDADES` y se actualizan README y tests de novedades, según las reglas del proyecto.

## 5. Prioridad MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01, HU-02, HU-03, HU-04, HU-05, HU-08 |
| Should | HU-06 (si P1 = editable) |
| Could | HU-07 (si P5 = registrar el comprobante) |
| Won't (esta iteración) | Validar comprobantes automáticamente, conciliar pagos con la factura, marcar la factura como pagada, cobrar por enlace, mostrar el monto a pagar (ver P2), textos distintos por empresa (ver P3) |

## 6. Fuera de alcance
- Cambiar el estado de la factura, los campos `EFECTIVO`/`TRANSFERENCIA` o la liquidación por un mensaje del cliente.
- Leer o validar el contenido de un comprobante.
- Cambiar B3, B4, B12 ni ningún otro texto aprobado del bot.
- Enviar las formas de pago por plantilla o fuera de la ventana de 24 h.
- Enviar las formas de pago a quien confirma por botón sin ubicación.

## 7. Métricas de éxito
- El 100 % de las primeras ubicaciones válidas de órdenes elegibles recibe el mensaje de pago en 1 minuto o menos (traza, 2 semanas).
- 0 órdenes con más de 1 mensaje de pago aceptado (consulta sobre la traza).
- 0 mensajes de pago a teléfonos fuera de la lista permitida durante las pruebas.
- 0 mensajes de pago con el bot apagado o a clientes dados de baja.
- Fallos no recuperados del mensaje de pago: 2 % o menos de los intentos por semana.
- Seguimiento de 4 semanas (sin meta): % de órdenes con imagen o documento recibido después del mensaje de pago y % de entregas con pago por transferencia antes y después del cambio.

## 8. Preguntas abiertas (con recomendación del PO)
| # | Pregunta | Recomendación |
|---|---|---|
| P1 | ¿Dónde vive el texto y quién lo edita: fijo en el sistema, en la configuración del servidor o editable en Opciones > Bot WhatsApp? | Editable en Opciones > Bot WhatsApp, solo administradores, con historial y un interruptor para activarlo o desactivarlo. Los datos bancarios cambian y no deben requerir una nueva versión. |
| P2 | ¿Se omite si la factura ya está pagada o no tiene saldo que cobrar (prepago, monto 0)? ¿Qué campo lo indica (`TOTAL`, `PAGO`, `PAGO_EMPRESAS`)? ¿Se incluye el monto a pagar? | Omitir cuando el monto a cobrar al cliente sea 0, pero solo después de que el dueño defina qué campo lo indica. Mientras tanto, enviar a todos. No incluir el monto en esta iteración: el bot no lo lee hoy y un monto erróneo genera reclamos (queda en HU-12 de la spec v4.3). |
| P3 | ¿Aplica a todas las empresas o solo a algunas? ¿Las cuentas son siempre de SLS o hay empresas que cobran a sus propias cuentas? | Todas las empresas con las cuentas de SLS, que es quien cobra contra entrega y liquida a la empresa. Si alguna cobra aparte, una opción por empresa para no enviarlo. |
| P4 | ¿Se envía también si el cliente confirma sin ubicación (por botón)? | Solo con ubicación. En la v4.3 el botón ya no confirma; solo pide la ubicación. |
| P5 | ¿Qué pasa cuando el cliente envía el comprobante? | En esta iteración, registrar "Posible comprobante recibido" en la traza, marcar la factura en la Consulta y no responder con el menú (HU-07). La validación sigue siendo manual. Hoy el cliente recibiría el menú B1, que choca con la invitación del texto. |
| P6 | ¿Quién ve la nota de versión? | Personal interno (`para: ["Interno"]`): "Nuevo: tras enviar su ubicación, el cliente recibe las formas de pago por WhatsApp. Dónde: Bot WhatsApp." |
| P7 | Privacidad: el texto muestra a todos los clientes el nombre y la cédula de una persona física (titular de la cuenta Qik). ¿Se mantienen? | Quitar la cédula y conservar el nombre del titular y la frase "Cuenta autorizada…", con el consentimiento por escrito del titular. Revisar si conviene seguir ofreciendo una cuenta personal. |
| P8 | Tono: el texto usa "tú" y el bot usa "usted" (D31). ¿Se adapta? | Adaptarlo a "usted" para que suene igual que el resto del bot ("Puede pagar…", "Envíenos el comprobante…", "su pedido"). El PO no cambia el texto sin la aprobación del dueño. |
| P9 | Un mismo cliente con varias órdenes en días distintos: ¿recibe el mensaje en cada orden o una vez cada cierto tiempo? | Una vez por orden (o por grupo del mismo envío). Es lo más simple y el cliente puede haber olvidado las cuentas. |
| P10 | Nombre comercial: el texto dice "Smart Logistic Solutions" y el bot usa "Smart Logistic Solution". | Conservar en el mensaje de pago la razón social exacta "Smart Logistic Solutions M&D SRL", porque es el titular de las cuentas. |

---
Spec lista para aprobación del dueño.
