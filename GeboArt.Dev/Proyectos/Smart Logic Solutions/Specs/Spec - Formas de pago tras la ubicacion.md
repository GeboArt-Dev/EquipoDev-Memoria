---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: formas-de-pago-tras-la-ubicacion
estado: aprobada
fecha: 2026-12-09
aprobacion: "APROBADA por el dueño el 09/12/2026 con decisiones sobre P2/P3, P5 y P7; el resto de recomendaciones aprobadas tal como se propusieron"
---

# Spec - Formas de pago tras la ubicación

**Estado: APROBADA (09/12/2026).** Ver el apartado 10, "Aprobación del dueño".

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] (v4.3) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] (§8.4, §8.5, §10.3, §10.6) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Configuracion del bot en Opciones|Spec - Configuracion del bot en Opciones]] · [[Fixes/Fix - Bot entrada telefonos permitidos]]

Pedido del dueño (09/12/2026): cuando el cliente confirma enviando su ubicación, el bot le envía las formas de pago. Si el cliente envía después el comprobante de una transferencia, el bot lo recibe y lo guarda para que el personal lo valide.

## 1. Objetivo
Hoy el cliente confirma la entrega sin saber cómo pagar. Al recibir el pedido puede no tener efectivo o intentar una transferencia que SLS no acepta, y la entrega se retrasa o falla. Además, los comprobantes de transferencia no tienen dónde registrarse.
Beneficiarios: clientes finales, mensajeros (cobran sin sorpresas) y despacho/cobros (ven el comprobante en la traza de la factura).

## 2. Contexto verificado
- `[Seguro]` El pin válido es la confirmación, con o sin botón (spec v4.3, D29). Pulsar un botón no confirma por sí solo.
- `[Seguro]` Con un pin válido el bot responde:
  - B3, si la orden queda `LISTA_PARA_RUTA` o ya lo estaba;
  - B4, si el paquete sigue en DESPACHADA;
  - B12, si la orden está en `SIN_COORDINACION`;
  - nada, si la orden está en `PAUSA_AYUDA` (ADR 005 §10.3).
- `[Seguro]` Las respuestas que no son plantillas solo salen dentro de la ventana de 24 h. El pin y el comprobante del cliente abren o renuevan esa ventana.
- `[Seguro]` El bot no responde a nada:
  - si el cliente se dio de baja;
  - si `WhatsApp_Bot_Activo = false`.

  Con el envío automático apagado sí responde.
- `[Seguro]` En pruebas, el bot solo responde y cambia órdenes de los teléfonos permitidos (Fix v2.5.1).
- `[Seguro]` Política de fallos de envío del bot (ADR §8.4):
  - error temporal: 1 reintento a los 5 min;
  - "incierto", fuera de ventana o error definitivo: sin reintento.
- `[Seguro]` Hoy una imagen o un documento del cliente queda en la traza y recibe el menú B1 (ADR §10.3, fila 14). Esta spec cambia ese comportamiento cuando el archivo es un comprobante (HU-07).
- `[Probable]` La aplicación no guarda hoy archivos de los clientes; no hay nada en el vault que diga lo contrario. El dueño exige que los comprobantes se guarden en una carpeta y no en la base de datos.
- `[Probable]` Las empresas marcan cada factura que crean para SLS, por API o dentro de SLS, como pagada o no pagada (según el dueño). El dueño indicó como campo candidato `ESTADO_PAGO = 'PAGADA'` en la factura.
  - `[Seguro]` El volcado de `mssql_database/Tables/dbo.FACTURA_DELIVERY.Table.sql` no tiene ninguna columna `ESTADO_PAGO`. Sí tiene `SUBTOTAL`, `ENVIO`, `TOTAL`, `PAGO` y `PAGO_EMPRESAS`.
  - `[Especulando]` La marca podría vivir en otra tabla (`FACTURA_API`, `Factura_Envios`) o en una migración posterior. Lo verifica el architect (tarea A1).
- `[Probable]` El texto de pago mide unos 750 caracteres, por debajo del límite de 4.096 de un mensaje de texto de WhatsApp.

## 3. Contenido inicial del mensaje

### 3.1 Texto que se siembra y se envía (texto literal del dueño, sin el bloque de Qik por la decisión P7)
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
📸 *¿Pagaste por transferencia?*
Envíanos el comprobante por este chat. Así validamos tu pago y seguimos con la entrega. 🚚

¡Gracias por tu compra! 💙
```

### 3.2 Versión en "usted" (P8: referencia para más adelante; no se envía hasta que el dueño la elija en la página del bot)
Solo cambia la persona gramatical de 5 líneas. Las cuentas, los emojis, las negritas y los saltos de línea no cambian. Como el texto es editable (P1), el dueño puede ajustarlo después sin una nueva versión.

```text
💳 *PAGUE AL RECIBIR SU PEDIDO*
Puede pagar en efectivo o por transferencia bancaria. 🙌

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
📸 *¿Pagó por transferencia?*
Envíenos el comprobante por este chat. Así validamos su pago y seguimos con la entrega. 🚚

¡Gracias por su compra! 💙
```

### 3.3 Acuse del comprobante (texto inicial, editable con la misma regla que 3.1)
```text
Recibimos su comprobante 📸. Lo validaremos y seguimos con la entrega de su pedido 🚚.
```

## 4. Historias de usuario y criterios de aceptación

### HU-01 Envío de las formas de pago tras la confirmación con ubicación (Must)
Como cliente final, quiero recibir las formas de pago justo después de confirmar con mi ubicación, para tener listo el efectivo o la transferencia correcta cuando llegue el mensajero.

```gherkin
Escenario: Pin válido con el paquete en el almacén
  Dado una orden en "CONTACTANDO" o "EN_CONVERSACION" con la factura en PENDIENTE y no pagada
  Cuando el cliente envía una ubicación válida
  Entonces el bot envía B3 y después el mensaje de formas de pago (3.1), ambos en 1 minuto o menos desde la llegada del pin
  Y el mensaje de pago es un texto libre dentro de la ventana de 24 h, sin plantilla

Escenario: Pin válido con el paquete aún en DESPACHADA
  Cuando el cliente envía una ubicación válida
  Entonces el bot envía B4 y después el mensaje de formas de pago

Escenario: Pin desde "No estaré disponible" o con "Misma ubicación" (B13)
  Cuando el pin deja la orden lista o confirmada
  Entonces se aplican las mismas reglas que con cualquier pin válido

Escenario: Sin confirmación con ubicación no hay mensaje de pago (P4)
  Cuando el cliente solo pulsa un botón (de plantilla, de menú o legado) o escribe texto
  Entonces no se envía el mensaje de formas de pago
  Cuando el cliente envía un pin fuera de rango o una ubicación en tiempo real
  Entonces no se envía el mensaje de formas de pago

Escenario: Casos sin respuesta del bot
  Dado una orden en "PAUSA_AYUDA", "SIN_COORDINACION", "ENTREGADA" o "CANCELADA", o un cliente dado de baja
  Cuando el cliente envía un pin válido
  Entonces no se envía el mensaje de formas de pago

Escenario: Orden de los mensajes
  Entonces la petición del mensaje de pago sale solo después de que Meta acepte B3 o B4 (respuesta con identificador de mensaje)
  Y si B3 o B4 falla de forma definitiva, el mensaje de pago se intenta igual

Escenario: No cuenta como mensaje proactivo
  Entonces el mensaje de pago no suma al máximo de 3 plantillas ni al de 7 mensajes proactivos de la orden
  Y no incluye ningún monto
```

### HU-02 No enviar a facturas pagadas (Must)
Como cliente final con un pedido ya pagado, quiero no recibir las formas de pago, para no confundirme ni pagar dos veces.

```gherkin
Escenario: Factura pagada
  Dado una factura marcada como pagada según la regla definida por el architect (A1; candidata: ESTADO_PAGO = 'PAGADA')
  Cuando el cliente envía un pin válido
  Entonces el bot envía B3 o B4 y se envían 0 mensajes de pago
  Y la traza registra "Formas de pago omitidas: factura pagada"

Escenario: Factura no pagada
  Dado una factura no marcada como pagada
  Entonces el mensaje de pago se envía según HU-01

Escenario: Grupo de órdenes con estados de pago distintos
  Dado un celular con 2 órdenes del mismo grupo, una pagada y otra no
  Cuando el cliente envía 1 pin válido
  Entonces se envía 1 mensaje de pago
  Dado que las 2 órdenes del grupo están pagadas
  Entonces se envían 0 mensajes de pago

Escenario: Estado de pago desconocido
  Dado un tipo de factura para el que A1 no encuentre una marca de pago fiable
  Entonces el mensaje de pago se envía (se trata como no pagada), y el ADR deja escrita esa regla
```

### HU-03 Una sola vez por orden (Must)
Como cliente final, quiero recibir las formas de pago una sola vez por pedido, para no recibir mensajes repetidos.

```gherkin
Escenario: Ubicación repetida
  Dado una orden que ya recibió el mensaje de pago
  Cuando el cliente envía otra ubicación válida
  Entonces el bot responde B3 con la ruta vigente y se envían 0 mensajes de pago

Escenario: Reintento de Meta del mismo webhook
  Cuando Meta entrega 2 o más veces el mismo mensaje de ubicación (mismo wamid)
  Entonces se envía como máximo 1 mensaje de pago

Escenario: Pines simultáneos
  Cuando llegan 2 pines válidos de la misma orden con menos de 1 segundo de diferencia
  Entonces se envía exactamente 1 mensaje de pago

Escenario: Grupo de órdenes del mismo celular
  Cuando el cliente envía 1 pin válido para un grupo de 2 órdenes no pagadas
  Entonces se envía 1 mensaje de pago y las 2 órdenes quedan marcadas como informadas
  Y si todas las órdenes del grupo ya estaban informadas, se envían 0

Escenario: Otra orden del mismo cliente (P9)
  Dado un cliente que recibió el mensaje de pago por la orden A
  Cuando confirma con un pin la orden B, que no está en el mismo grupo ni pagada
  Entonces recibe el mensaje de pago por la orden B

Escenario: Recoordinación tras devolución
  Dado una orden que ya recibió el mensaje de pago y vuelve por una devolución aceptada
  Cuando el cliente envía de nuevo su ubicación
  Entonces se envían 0 mensajes de pago
```

### HU-04 Interruptores y teléfonos permitidos (Must)
Como dueño, quiero que el mensaje de pago y el acuse del comprobante respeten el interruptor del bot y la restricción de pruebas, para no escribir a clientes reales durante las pruebas.

```gherkin
Escenario: Teléfono no permitido en pruebas
  Dado una lista de teléfonos permitidos con valores y un remitente fuera de ella
  Cuando envía un pin válido o un comprobante
  Entonces se envían 0 mensajes y no se descarga ni se guarda ningún archivo

Escenario: Bot apagado
  Dado WhatsApp_Bot_Activo = false
  Entonces se envían 0 mensajes de pago y 0 acuses

Escenario: Envío automático apagado y bot encendido
  Cuando el cliente envía un pin válido
  Entonces el mensaje de pago se envía, igual que B3

Escenario: Mensaje de pago desactivado (P1)
  Dado el mensaje de pago desactivado en Opciones > Bot WhatsApp
  Entonces se envían 0 mensajes de pago y el resto de la conversación no cambia
```

### HU-05 Traza y fallos del mensaje de pago (Must)
Como despachador, quiero ver en la traza de la factura si el cliente recibió las formas de pago, para responderle si dice que no sabía cómo pagar.

```gherkin
Escenario: Envío aceptado
  Cuando Meta acepta el mensaje de pago
  Entonces la traza de cada factura del grupo muestra "Formas de pago enviadas" con fecha y hora, y después sus marcas de entregado y leído
  Y la traza no copia el texto completo ni los números de cuenta

Escenario: Error temporal
  Cuando Meta devuelve un error temporal
  Entonces se hace 1 reintento a los 5 minutos, solo si la ventana de 24 h sigue abierta
  Y si vuelve a fallar, la traza muestra "Formas de pago no enviadas" con el motivo saneado

Escenario: Resultado incierto, ventana cerrada o error definitivo
  Entonces no se reintenta y la traza registra el motivo

Escenario: La confirmación no depende del mensaje de pago
  Cuando el mensaje de pago falla
  Entonces la orden y su ruta asignada no cambian
```

### HU-06 Formato y límites de WhatsApp (Must)
Como dueño, quiero que el mensaje llegue con el formato definido, para que se lea claro en el teléfono.

```gherkin
Escenario: Formato
  Entonces el cliente recibe el texto con los mismos saltos de línea, emojis y negritas (*texto*) del apartado 3.1
  Y 0 caracteres aparecen dañados (por ejemplo, "Ã©" en lugar de "é")

Escenario: Longitud
  Entonces el mensaje enviado tiene 4.096 caracteres o menos
  Y un texto editado de más de 4.096 caracteres no se puede guardar, con un aviso del límite
```

### HU-07 Recepción y almacenamiento del comprobante de pago (Must)
Como despachador, quiero que el comprobante que envía el cliente quede guardado y visible en la traza de su factura, para validar el pago antes de la entrega sin pedirlo otra vez.

```gherkin
Escenario: Comprobante válido después del mensaje de pago
  Dado una orden activa que ya recibió el mensaje de pago
  Cuando el cliente envía una imagen JPEG, PNG o WEBP, o un documento PDF
  Entonces en 1 minuto o menos el archivo se descarga de Meta y se guarda
  Y la traza de la factura muestra "Comprobante de pago recibido" con fecha, hora, tipo y tamaño, y una acción para verlo o abrirlo
  Y la factura muestra la marca "Comprobante recibido" en la Consulta en 5 minutos o menos
  Y el bot responde con el acuse (3.3), no con el menú B1
  Y la factura, sus montos y su estado no cambian (la validación es manual)

Escenario: Varios comprobantes
  Cuando el cliente envía 3 archivos válidos seguidos
  Entonces se guardan los 3, cada uno con su evento en la traza
  Y el acuse se envía como máximo 1 vez cada 30 minutos por orden

Escenario: Tipo no admitido
  Cuando el cliente envía un archivo de otro tipo (por ejemplo, audio, video, .docx o .zip)
  Entonces no se guarda, la traza registra "Archivo no admitido" con el tipo y el bot responde como hoy (B1)

Escenario: Tamaño máximo
  Cuando el archivo pesa más del límite configurado (valor inicial 10 MB)
  Entonces no se guarda, la traza registra "Archivo demasiado grande" con el tamaño y el bot no envía el acuse

Escenario: Archivo sin mensaje de pago previo
  Dado una orden que no recibió el mensaje de pago (por ejemplo, factura pagada)
  Cuando el cliente envía una imagen o un PDF
  Entonces se comporta como hoy (traza y B1), sin guardar el archivo

Escenario: Idempotencia por wamid
  Cuando Meta entrega 2 o más veces el mismo mensaje con el archivo (mismo wamid)
  Entonces se guarda 1 archivo, se registra 1 evento y se envía como máximo 1 acuse

Escenario: Varias órdenes abiertas del mismo cliente
  Dado un celular con varias órdenes activas que recibieron el mensaje de pago
  Cuando envía un comprobante
  Entonces se asocia con la misma regla que la ubicación (respuesta a un mensaje concreto, luego grupo, luego BSUID y luego teléfono)
  Y el archivo se guarda 1 vez y aparece en la traza de cada factura asociada

Escenario: Fallo al descargar
  Cuando la descarga desde Meta falla por un error temporal
  Entonces se reintenta hasta 3 veces (1, 5 y 15 minutos)
  Y si sigue fallando, la traza registra "Comprobante: no se pudo descargar" con el motivo saneado, sin acuse ni marca
  Cuando la descarga falla porque el archivo ya no está disponible en Meta
  Entonces no se reintenta y la traza registra el mismo evento
```

### HU-08 Seguridad y ubicación de los comprobantes (Must)
Como dueño, quiero que los comprobantes se guarden fuera de la base de datos y fuera del sitio publicado, y que solo el personal autorizado los vea, para proteger datos financieros de los clientes y no perderlos en un despliegue.

```gherkin
Escenario: Guardado fuera de la base y del sitio
  Cuando se guarda un comprobante
  Entonces el archivo se escribe en una carpeta configurable que está fuera de la carpeta del sitio desplegado
  Y la base de datos no guarda el contenido del archivo
  Y la base guarda una ficha con ruta, tipo MIME, tamaño en bytes, huella SHA-256, wamid, CODIGO_ID de cada factura asociada y fecha de recepción

Escenario: Los despliegues no borran comprobantes
  Dado 1 comprobante guardado
  Cuando se despliega una nueva versión del sitio
  Entonces el archivo sigue disponible y su huella SHA-256 coincide con la de la ficha

Escenario: Sin acceso público
  Cuando alguien pide el archivo por una URL directa a la carpeta, sin pasar por la aplicación
  Entonces no lo obtiene

Escenario: Acceso autenticado y con permiso
  Dado un usuario interno con permiso para ver la traza de la factura
  Cuando abre el comprobante desde la traza
  Entonces lo ve con su tipo correcto
  Dado un usuario sin sesión, un usuario Cliente o Delivery, o un interno sin ese permiso
  Cuando pide el comprobante por la acción de la aplicación
  Entonces el servidor lo rechaza y no devuelve ningún contenido

Escenario: Configuración de la carpeta
  Dado una carpeta configurada que no existe o no se puede escribir
  Cuando llega un comprobante
  Entonces no se pierde el aviso: la traza registra "Comprobante: no se pudo guardar", se alerta al administrador y se aplica la misma política de reintento que a la descarga
```

### HU-09 Administración de los textos (Should)
Como administrador, quiero editar el texto de las formas de pago y el acuse en Opciones > Bot WhatsApp, para cambiar cuentas o condiciones sin una nueva versión del sistema.

```gherkin
Escenario: Editar
  Dado un administrador del bot en Opciones > Bot WhatsApp
  Cuando cambia el texto de pago o el acuse y guarda
  Entonces el siguiente envío usa el texto nuevo
  Y el historial de cambios muestra quién lo cambió, cuándo, el texto anterior y el nuevo

Escenario: Activar o desactivar
  Cuando el administrador desactiva el mensaje de pago
  Entonces aplica HU-04 y el cambio queda en el historial

Escenario: Validación
  Cuando intenta guardar un texto vacío, solo con espacios o de más de 4.096 caracteres
  Entonces no se guarda y se muestra el error

Escenario: Sin permiso
  Dado un usuario sin permiso de administrador del bot
  Entonces no ve los campos y el servidor rechaza el guardado, como el resto de la página
```

### HU-10 Novedades y versión (Must)
- Se agrega en `Notas_Version.js`, con `para: ["Interno"]` (P6), la entrada: "Nuevo: tras enviar su ubicación, el cliente recibe las formas de pago y sus comprobantes se ven en la traza. Dónde: Bot WhatsApp."
- Se cambia la clave de `NOVEDADES` y se actualizan el README y los tests de novedades, según las reglas del proyecto.

## 5. Prioridad MoSCoW
| Prioridad | Historias |
|---|---|
| Must | HU-01 a HU-08, HU-10 |
| Should | HU-09 |
| Could | — |
| Won't (esta iteración) | Validación automática o lectura del comprobante; conciliar el pago con la factura o marcarla como pagada; mostrar el monto; opción por empresa; cobro por enlace; aviso al comercio; política de retención de comprobantes (pendiente, apartado 8) |

## 6. Tareas para el architect (no bloquean la aprobación)
- **A1. Estado de pago.**
  - Revisar en la base y en el repositorio (`D:\GeboArt.Dev\Smart Logic Soluctions (SLS)`, `mssql_database/`: tablas, SP y migraciones) las columnas y valores reales del estado de pago por tipo de orden o factura: `FACTURA_DELIVERY`, `Factura_Envios` (Envío Nacional) y `FACTURA_API`.
  - Confirmar si existe `ESTADO_PAGO` y con qué valores. Revisar también `PAGO` y `PAGO_EMPRESAS`.
  - Documentar cómo lo fijan el alta por API y el alta manual en SLS.
  - Definir la regla exacta de "pagada" para cada tipo. El dueño advierte que en Envío Nacional puede no funcionar igual.
  - Regla de grupo: se envía si al menos 1 orden no está pagada.
- **A2. Comprobantes.**
  - Definir la carpeta, la configuración y su valor en cada entorno (producción y desarrollo en el mismo servidor).
  - Definir los permisos del proceso del sitio, el nombre de los archivos, la ficha en la base y la acción autenticada de visualización.
  - Definir el límite de tamaño configurable y la validación del tipo real del archivo, no solo del que declara Meta.
  - Fijar el evento de traza nuevo y la marca de la Consulta.
- **A3. Política de reintentos** de la descarga y del guardado, coherente con la bandeja de entrada (§8.5) y la tabla de errores (§8.4) del ADR 005.

## 7. Fuera de alcance
- Cambiar el estado, los montos (`EFECTIVO`, `TRANSFERENCIA`) o la liquidación de la factura por un mensaje o comprobante del cliente.
- Leer, validar o hacer OCR del comprobante.
- Cambiar B3, B4, B12 u otros textos aprobados del bot.
- Enviar las formas de pago por plantilla, fuera de la ventana de 24 h o a quien confirma solo por botón.
- Mostrar comprobantes a usuarios Cliente (empresas) o Delivery.

## 8. Pendientes (decisión posterior del dueño)
- **R1. Retención de comprobantes:**
  - cuánto tiempo se guardan;
  - si se borran tras la liquidación;
  - qué queda en la ficha después del borrado.

  Mientras no se decida, no se borra ningún comprobante.
- **R2. Cuenta Qik:** si se vuelve a ofrecer, se hará como cambio del texto editable (HU-09). Recomendación: sin la cédula y con el consentimiento por escrito del titular.

## 9. Métricas de éxito
- El 100 % de las primeras ubicaciones válidas de órdenes elegibles no pagadas recibe el mensaje de pago en 1 minuto o menos (traza, 2 semanas).
- 0 mensajes de pago a facturas pagadas según la regla A1.
- 0 órdenes con más de 1 mensaje de pago aceptado.
- 0 mensajes ni archivos guardados de teléfonos fuera de la lista permitida durante las pruebas.
- 0 mensajes de pago con el bot apagado o a clientes dados de baja.
- Fallos no recuperados del mensaje de pago: 2 % o menos de los intentos por semana.
- El 100 % de los comprobantes válidos queda guardado y visible en la traza en 1 minuto o menos, salvo los que registran un fallo de descarga.
- 0 comprobantes accesibles sin sesión o sin permiso (prueba automática de la acción).
- 0 comprobantes perdidos tras un despliegue (la huella SHA-256 coincide).
- Seguimiento de 4 semanas (sin meta):
  - % de órdenes con comprobante;
  - % de pagos por transferencia antes y después del cambio;
  - % de fallos de descarga.

## 10. Aprobación del dueño (09/12/2026)
APROBADA. Decisiones:
- **P1 (aprobada tal como se propuso):** el texto es editable en Opciones > Bot WhatsApp, solo por administradores, con historial e interruptor (HU-09).
- **P2/P3 (fusionadas):** las empresas marcan cada factura que crean para SLS (por API o en SLS) como pagada o no. **No se envía el mensaje de pago si la factura está pagada.** El dueño indicó como campo candidato "ID_FACTURA > [ESTADO_PAGO] = PAGADA", y advirtió que puede no aplicar igual a Envío Nacional.
  - El architect revisa la base y define la regla exacta por tipo (A1).
  - En un grupo de órdenes se envía si al menos 1 no está pagada.
  - Se descarta la opción por empresa.
  - El mensaje no incluye el monto.
- **P4 (aprobada tal como se propuso):** solo con ubicación.
- **P5:** pasa a ser parte de esta iteración (Must). El bot descarga el comprobante (imagen o PDF), lo guarda en una carpeta separada (no en la base de datos), registra "Comprobante de pago recibido" en la traza para que el personal lo vea o abra, marca la factura en la Consulta y responde con un acuse breve en vez del menú. La validación sigue siendo manual (HU-07, HU-08, A2, A3). La retención queda pendiente (R1).
- **P6 (aprobada tal como se propuso):** nota de versión para el personal interno.
- **P7:** se elimina del texto inicial todo el bloque de Qik Banco Digital (cuenta, nombre del titular, cédula y la línea "Cuenta autorizada…"). El resto queda literal (3.1).
- **P8 (aprobada como se le presentó al dueño el 09/12/2026):** se envía el texto literal del dueño (3.1, en "tú"). La versión en "usted" (3.2) queda como referencia; como el texto es editable, el dueño puede cambiarlo cuando quiera sin nueva versión.
- **P9 (aprobada tal como se propuso):** una vez por orden (o por grupo del mismo envío).
- **P10 (aprobada tal como se propuso):** se conserva la razón social "Smart Logistic Solutions M&D SRL".

---
Spec APROBADA por el dueño el 09/12/2026.
