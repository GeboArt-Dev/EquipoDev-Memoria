---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: pago-aplicado-en-devolucion-y-reasignacion
issue: 287
estado: PROPUESTA
version: 1
fecha: 2026-12-15
autor: product-owner
---

# Spec - Pago aplicado en devolución y reasignación (issue #287)

**Estado: PROPUESTA (15/12/2026), pendiente de aprobación del dueño.**

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Forma de pago real al entregar|Spec - Forma de pago real al entregar]] (pregunta al entregar, RN-1 a RN-33) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Devolucion reasignacion almacen|Spec - Devolucion reasignacion almacen]] (Pendiente de almacén → En almacén → Asignar | Devolver al comercio) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Trazabilidad del dinero|Spec - Trazabilidad del dinero]]

Taxonomía: `[Seguro]` verificado en requisitos, specs/ADR aprobados o datos del dueño · `[Probable]` deducción de alta confianza · `[Especulando]` hipótesis no contrastada.

## 0. Diagnóstico y hechos de partida

**Diagnóstico.** Una orden con transferencia confirmada que el cliente devuelve queda atrapada: «Recibir en almacén» la bloquea y la única salida es declarar falsamente la transferencia «No recibida», con lo que un dinero que SLS sí recibió queda fuera del cierre de caja y de la liquidación de la empresa.

| # | Hecho | Certeza |
|---|---|---|
| H1 | Caso real K-FD19101057: RD$ 1,000.00 pagados por transferencia, confirmada por el personal interno en «Pagos por confirmar»; el cliente devolvió el paquete y la orden debe volver al almacén. | [Seguro] (dato del dueño) |
| H2 | «Recibir en almacén» rechaza la orden con: «La devolución ya cambió: la orden tiene una transferencia por confirmar o confirmada. Resuélvela en Caja antes de recibirla en el almacén». | [Seguro] (dato del dueño) |
| H3 | La transferencia tiene tres estados: Por confirmar (P), Confirmada (C) y No recibida (N). Solo se permiten P→C, P→N y C→N; N es definitiva. | [Seguro] (ADR 019 §1.2) |
| H4 | Hoy la transferencia cuelga de la asignación al mensajero, y «Recibir en almacén» borra esa asignación (la orden pasa a EN ALMACÉN sin mensajero). | [Seguro] (dato del dueño; Spec Devolución HU-04) |
| H5 | Desde la 2.29.0, al entregar, el mensajero indica obligatoriamente cómo pagó el cliente: Efectivo, Transferencia o una parte de cada uno (pago mixto). | [Seguro] (Spec Forma de pago RN-2, RN-14) |
| H6 | «Recibir dinero» exige en efectivo el saldo menos la transferencia confirmada; la liquidación solo toma órdenes recibidas en caja. | [Seguro] (Spec Forma de pago 0.2) |
| H7 | Pasar una transferencia confirmada a «No recibida» solo lo puede hacer un administrador; si está en un cierre guardado, se rehace el cierre con autorización. | [Seguro] (Spec Forma de pago RN-27) |
| H8 | Tras «Recibir en almacén», la orden se puede asignar (individual o masiva) o «Devolver al comercio». | [Seguro] (Spec Devolución HU-04 E3) |
| H9 | La devolución reinicia la coordinación del bot de WhatsApp como si fuera una orden nueva. | [Seguro] (ADR 014, citado en Spec Devolución) |
| H10 | Para el bot, una orden está pagada cuando el pago adelantado cubre el total; una transferencia confirmada no es pago adelantado. | [Probable] (ADR 007: regla de pagada TOTAL ≤ PAGO) |

## 1. Objetivo

Que el dinero que el cliente ya pagó y SLS confirmó siga a la **orden**, no al mensajero: la orden devuelta se recibe en el almacén conservando el pago, se reasigna, y cuando otro mensajero (o el mismo) la entrega, ese pago entra en su total por transferencia, en la caja, en el cierre y en la liquidación, como cualquier venta. Beneficiarios: personal de almacén y caja (sin declaraciones falsas), mensajeros (nadie debe lo que no cobró) y la empresa cliente (su dinero llega a la liquidación).

## 2. Vocabulario

- **Pago aplicado:** transferencia en estado Confirmada de una orden que sigue sin entregarse en firme (devuelta o reasignada). Es de la orden.
- **Saldo por cobrar:** total − pago adelantado − pago aplicado (mínimo RD$ 0.00). Es lo único que el mensajero que entrega debe cobrar.
- **Mensajero de la devolución:** quien tenía la orden cuando el cliente la devolvió.
- **Mensajero que entrega:** quien la marca Entregada después de la reasignación.

## 3. Reglas de negocio

- **RN-1 Recibir en almacén con pago aplicado (decisión 1 del dueño).** Una orden con devolución Pendiente de almacén y transferencia Confirmada se puede recibir en el almacén. La transferencia se conserva con su monto, estado, comprobante, quién la confirmó y cuándo.
- **RN-2 El pago es de la orden (decisión 2).** Al reasignar la orden (al mismo mensajero o a otro), el pago aplicado la acompaña. Nunca queda a nombre del mensajero de la devolución.
- **RN-3 Suma al mensajero que entrega (decisión 3).** Cuando el mensajero que entrega marca la orden Entregada, el pago aplicado cuenta como transferencia de ese mensajero en «Mi dinero», en «Recibir dinero» de Caja y en el cierre, igual que una transferencia que él hubiera informado. No se suma al mensajero de la devolución.
- **RN-4 El mensajero de la devolución no debe nada (decisión 4).** Ni efectivo ni transferencia de esa orden aparecen como pendientes en su «Mi dinero» ni en su «Recibir dinero».
- **RN-5 Entra como cualquier venta (decisión 5).** El pago aplicado entra en el cierre de caja y en la liquidación de la empresa solo cuando la orden se entrega y se recibe en caja. Antes de eso no entra en ningún cierre ni liquidación.
- **RN-6 Pago parcial (decisión 6).** Si el pago aplicado es menor que el saldo, el mensajero que entrega cobra solo el saldo por cobrar.
- **RN-7 Pregunta al entregar.** La pregunta obligatoria «¿Cómo realizó el pago el cliente?» se hace sobre el saldo por cobrar. Si el pago aplicado cubre todo el saldo, no se pregunta (igual que una orden sin saldo) y queda registrado que se pagó con el pago aplicado.
- **RN-8 Transferencia por confirmar al devolver.** Una orden con transferencia Por confirmar sigue sin poder recibirse en el almacén (como hoy); al confirmarla pasa a la RN-1 y al marcarla «No recibida» se recibe sin pago aplicado. Pendiente de confirmar por el dueño (P-1).
- **RN-9 Varias devoluciones.** El pago aplicado se conserva en cada devolución y reasignación sucesiva, se cuenta una sola vez y solo para el mensajero que finalmente entrega.
- **RN-10 Un solo pago aplicado vigente por orden.** Reasignar no crea una segunda transferencia ni duplica el monto en ninguna pantalla, cierre o liquidación.
- **RN-11 Estados sin cambios.** No se crean, renombran ni eliminan estados de la orden, la devolución, la factura, la transferencia ni el bot. Las transiciones P→C, P→N y C→N siguen siendo las únicas.
- **RN-12 Permisos como hoy.** Recibir en almacén, asignar, confirmar y marcar «No recibida» siguen con los permisos de hoy. Ningún mensajero, cliente (empresa) o llamada sin sesión puede trasladar, cambiar ni quitar el pago aplicado. Se aplica en el servidor, no solo en pantalla.
- **RN-13 «No recibida» después (como hoy).** Solo un administrador puede pasar a «No recibida» un pago aplicado. Su efecto según el momento está en P-3.
- **RN-14 Auditoría.** Cada hecho del pago aplicado (conservado al recibir en almacén, trasladado a una nueva asignación, aplicado al entregar, recibido en caja) queda en el Historial de la orden con quién, fecha y hora del servidor (hora de República Dominicana), mensajero y monto.
- **RN-15 Sin rojo ni verde** en las etiquetas nuevas (coherente con la Spec Forma de pago RN-8).

## 4. Historias de usuario

### HU-1 Recibir en almacén conservando el pago aplicado — **Must**
Como personal interno de almacén, quiero recibir una orden devuelta que tiene una transferencia confirmada sin marcarla «No recibida», para no declarar algo falso ni sacar el dinero del cierre.

```gherkin
Escenario: Caso real K-FD19101057
  Dado la orden K-FD19101057 con total RD$ 1,000.00, transferencia Confirmada de RD$ 1,000.00 y devolución Pendiente de almacén a nombre de Pedro
  Cuando un usuario con permiso de almacén pulsa «Recibir en almacén» y confirma
  Entonces la devolución pasa a En almacén y la orden a EN ALMACÉN sin mensajero, como hoy
  Y la transferencia sigue Confirmada por RD$ 1,000.00, con su comprobante, quién la confirmó y cuándo, sin cambios
  Y no aparece el mensaje «Resuélvela en Caja antes de recibirla en el almacén»
  Y la orden muestra «Pago aplicado: RD$ 1,000.00 (transferencia confirmada)» y «Saldo por cobrar: RD$ 0.00»

Escenario: Antes de confirmar la recepción
  Cuando el usuario abre «Recibir en almacén» de una orden con pago aplicado
  Entonces ve el monto del pago aplicado y el texto «El pago se conserva y pasará al mensajero que entregue la orden»

Escenario: Sin transferencia
  Dado una orden devuelta sin transferencia
  Entonces «Recibir en almacén» funciona igual que hoy

Escenario: Historial
  Entonces el Historial de la orden registra «Pago aplicado conservado al recibir en almacén» con monto, usuario, fecha y hora del servidor
```

### HU-2 El mensajero de la devolución no queda debiendo — **Must**
Como mensajero que devolvió la orden, quiero que esa transferencia no me cuente como cobro ni como deuda, para que mi caja cuadre.

```gherkin
Escenario: Mi dinero y Recibir dinero de Pedro
  Dado K-FD19101057 recibida en almacén tras la devolución de Pedro
  Entonces en «Mi dinero» y en el Historial de Pedro esa orden no suma RD$ 1,000.00 en Transferencia ni en Efectivo
  Y «Recibir dinero» de Pedro no le exige ni le descuenta nada por esa orden
  Y en ninguna pantalla aparece a nombre de Pedro una transferencia por confirmar, confirmada o «No recibida» de esa orden

Escenario: Cierre del día de la devolución
  Entonces el pago aplicado no entra en el cierre de caja del día en que se recibió en almacén
```

### HU-3 Reasignar con el pago aplicado — **Must**
Como personal interno de despacho, quiero asignar a un mensajero una orden con pago aplicado y que él vea cuánto queda por cobrar, para que no cobre dos veces al cliente.

```gherkin
Escenario: Asignar a otro mensajero
  Dado K-FD19101057 EN ALMACÉN con pago aplicado de RD$ 1,000.00
  Cuando un usuario con permiso la asigna a Juan (individual o masiva)
  Entonces la asignación se hace como hoy
  Y el pago aplicado queda en la orden, no a nombre de Pedro
  Y el Historial registra «Pago aplicado trasladado a Juan» con monto, usuario, fecha y hora

Escenario: Asignar al mismo mensajero
  Cuando la orden se asigna de nuevo a Pedro
  Entonces se comporta igual que con otro mensajero: el pago se suma a Pedro solo al entregar

Escenario: Lo que ve el mensajero en «Por entregar»
  Entonces la tarjeta de la orden muestra total RD$ 1,000.00, «Pago aplicado (transferencia) RD$ 1,000.00» y pendiente RD$ 0.00
  Y no muestra ningún botón para cambiar o quitar el pago aplicado

Escenario: Asignación y consulta interna
  Entonces la consulta de entregas y la pantalla de asignación muestran el pago aplicado y el saldo por cobrar de la orden
```

### HU-4 Entregar con el pago aplicado — **Must**
Como mensajero que entrega, quiero que el pago ya aplicado cuente como mi transferencia y que solo se me pregunte por lo que falta, para que la caja me exija exactamente lo que cobré.

```gherkin
Escenario: Pago aplicado cubre todo el saldo
  Dado K-FD19101057 asignada a Juan con saldo por cobrar RD$ 0.00
  Cuando Juan pulsa ENTREGAR
  Entonces no se muestra la pregunta «¿Cómo realizó el pago el cliente?»
  Y la orden pasa al mismo estado al que pasa hoy al entregarla
  Y queda registrado que se pagó con el pago aplicado por RD$ 1,000.00 (Transferencia, Confirmada)

Escenario: Suma al mensajero que entrega
  Entonces «Mi dinero» y el Historial de Juan muestran por esa orden Transferencia RD$ 1,000.00, Efectivo RD$ 0.00 y Total RD$ 1,000.00
  Y «Recibir dinero» de Juan incluye la orden con RD$ 1,000.00 en transferencia confirmada y RD$ 0.00 de efectivo exigido
  Y la orden no vuelve a «Pagos por confirmar»
  Y en Pedro no cambia nada

Escenario: Recepción en caja, cierre y liquidación
  Cuando la caja recibe el dinero de Juan
  Entonces la orden queda recibida y la transferencia de RD$ 1,000.00 entra en el cierre del día de esa recepción, una sola vez, con el origen «Pago aplicado de una devolución»
  Y la orden entra en la liquidación de su empresa como cualquier orden recibida
```

### HU-5 Pago parcial: cobrar solo la diferencia — **Must**
Como mensajero que entrega, quiero cobrar solo la diferencia cuando el pago aplicado no cubre todo, para no cobrar de más al cliente.

```gherkin
Escenario: Diferencia en efectivo
  Dado la orden F-401 con total RD$ 2,000.00, pago adelantado RD$ 0.00 y pago aplicado RD$ 500.00, asignada a Juan
  Entonces la tarjeta muestra pendiente RD$ 1,500.00
  Cuando Juan pulsa ENTREGAR
  Entonces la pregunta muestra el monto RD$ 1,500.00 (no RD$ 2,000.00)
  Cuando Juan elige Efectivo
  Entonces «Recibir dinero» le exige RD$ 1,500.00 en efectivo
  Y «Mi dinero» muestra Efectivo RD$ 1,500.00, Transferencia RD$ 500.00, Total RD$ 2,000.00

Escenario: Validación del pago mixto sobre la diferencia
  Cuando Juan indica pago mixto
  Entonces la parte por transferencia debe ser mayor que 0 y menor que RD$ 1,500.00, con el mensaje «La transferencia debe ser mayor que 0 y menor que RD$ 1,500.00»
  Y el servidor rechaza lo mismo si se envía directamente

Escenario: Cuadre
  Entonces pago adelantado + pago aplicado + efectivo + transferencia nueva = total de la orden (diferencia RD$ 0.00)

Escenario: Diferencia por transferencia
  Cuando Juan elige Transferencia por la diferencia
  Entonces el comportamiento depende de la respuesta del dueño a P-2 (dos transferencias en la misma orden)
```

### HU-6 Transferencia por confirmar al devolver — **Must**
Como personal interno de almacén, quiero saber qué hacer con una orden devuelta cuya transferencia aún no se ha confirmado, para no recibirla con un pago que quizá no existe.

```gherkin
Escenario: Bloqueo con mensaje claro
  Dado una orden con devolución Pendiente de almacén y transferencia Por confirmar
  Cuando el usuario pulsa «Recibir en almacén»
  Entonces no se registra nada
  Y se muestra «La orden tiene una transferencia por confirmar. Confírmala o márcala No recibida en Pagos por confirmar; si la confirmas, se conservará como pago aplicado»

Escenario: Se confirma después
  Cuando un usuario con permiso la confirma
  Entonces la orden se puede recibir en almacén según HU-1

Escenario: Se marca No recibida
  Cuando un usuario con permiso la marca «No recibida»
  Entonces la orden se recibe en almacén sin pago aplicado y con saldo por cobrar igual al saldo de hoy
  Y el mensajero de la devolución no queda debiendo ese monto (decisión 4)
```

### HU-7 Varias devoluciones seguidas — **Must**
Como dueño, quiero que el pago aplicado sobreviva a varias devoluciones y reasignaciones sin duplicarse, para que cada peso se cuente una sola vez.

```gherkin
Escenario: Dos devoluciones
  Dado K-FD19101057 con pago aplicado RD$ 1,000.00, devuelta por Pedro, reasignada a Juan, devuelta por Juan y reasignada a Ana
  Cuando Ana la entrega y la caja recibe su dinero
  Entonces el pago aplicado suma RD$ 1,000.00 solo a Ana
  Y a Pedro y a Juan no se les suma ni exige nada por esa orden
  Y existe una sola transferencia vigente de RD$ 1,000.00 en la orden
  Y el cierre y la liquidación la cuentan una sola vez
  Y el Historial muestra cada recepción en almacén y cada traslado en orden cronológico
```

### HU-8 Mensajero sin permiso y accesos indebidos — **Must**
Como dueño, quiero que solo el personal autorizado mueva o anule un pago aplicado, para proteger el dinero de la empresa cliente.

```gherkin
Escenario: Mensajero
  Dado Juan con la orden asignada y pago aplicado
  Cuando intenta, en pantalla o llamando al servidor, cambiar el monto, quitar el pago aplicado, marcarlo «No recibida», recibir la orden en almacén o entregar una orden que no tiene asignada
  Entonces se rechaza con acceso denegado y nada cambia, como hoy

Escenario: Otro mensajero
  Cuando Pedro (mensajero de la devolución) intenta entregar o ver como suya la orden reasignada a Juan
  Entonces se rechaza y la orden no aparece en su lista «Por entregar»

Escenario: Cliente (empresa) o sin sesión
  Entonces cualquier intento de modificar el pago aplicado se rechaza con acceso denegado y nada cambia

Escenario: Interno sin permiso de almacén o de asignar
  Entonces no puede recibir en almacén ni asignar, como hoy
```

### HU-9 Orden del bot de WhatsApp — **Should**
Como cliente que ya pagó por transferencia, quiero que el bot no me vuelva a pedir el pago completo al recoordinar la entrega, para no pagar dos veces.

```gherkin
Escenario: Pago aplicado que cubre todo
  Dado K-FD19101057 conocida por el bot, con pago aplicado RD$ 1,000.00 y saldo por cobrar RD$ 0.00
  Cuando el bot recoordina la entrega tras la devolución (como hoy)
  Entonces no pregunta la forma de pago ni envía las cuentas para transferir

Escenario: Comprobante anterior
  Dado que el pago aplicado vino de un comprobante enviado al bot
  Entonces ese comprobante sigue visible en el Historial y no vuelve a «Pagos por confirmar»

Escenario: Pago aplicado parcial
  Dado saldo por cobrar mayor que RD$ 0.00
  Entonces el texto que envía el bot sobre el monto pendiente depende de P-4
```

### HU-10 Visibilidad en Caja y cierre — **Must**
Como cajero, quiero distinguir el pago aplicado de una devolución de una transferencia informada al entregar, para verificarlo con el banco sin confusión.

```gherkin
Escenario: Recibir dinero y cierre
  Entonces la orden muestra método Transferencia, confirmación Confirmada y origen «Pago aplicado de una devolución», con la fecha de la confirmación original
  Y «Verificar con el banco» muestra la fecha en que se confirmó originalmente

Escenario: Consulta de entregas
  Entonces se puede filtrar «Con pago aplicado de devolución»
```

### HU-11 Novedades — **Must** (regla del proyecto)
```gherkin
Escenario: Novedades
  Entonces las novedades explican en lenguaje sencillo y con «Dónde:» que una orden devuelta con transferencia confirmada se recibe en el almacén conservando el pago (Interno) y que el pago ya hecho cuenta como transferencia de quien entrega y solo se cobra la diferencia (Delivery)
  Y cada aviso se limita a los tipos de usuario afectados
```

### HU-12 Reembolso al cliente — **Won't (esta iteración)**
Como personal interno, quiero registrar en Caja la devolución del dinero cuando el cliente ya no quiere el paquete, para cerrar el caso sin declarar falsamente una transferencia «No recibida».
- Propuesta del product-owner: feature posterior. Motivo: implica dinero que sale de caja, un nuevo tipo de movimiento en el cierre y en la liquidación de la empresa, y decisiones de quién autoriza y cómo se prueba el reembolso, que no están definidas. Mientras tanto aplica P-5.

## 5. Prioridad MoSCoW

| Historia | Prioridad |
|---|---|
| HU-1 Recibir en almacén conservando el pago | Must |
| HU-2 El mensajero de la devolución no debe | Must |
| HU-3 Reasignar con el pago aplicado | Must |
| HU-4 Entregar con el pago aplicado | Must |
| HU-5 Pago parcial: cobrar solo la diferencia | Must |
| HU-6 Transferencia por confirmar al devolver | Must |
| HU-7 Varias devoluciones seguidas | Must |
| HU-8 Mensajero sin permiso y accesos indebidos | Must |
| HU-9 Orden del bot de WhatsApp | Should |
| HU-10 Visibilidad en Caja y cierre | Must |
| HU-11 Novedades | Must |
| HU-12 Reembolso al cliente | Won't (feature posterior) |
| Corrección por script de K-FD19101057 | Won't (se resuelve con HU-1 si su transferencia sigue Confirmada; ver P-6) |

## 6. Fuera de alcance

- Reembolso o devolución del dinero al cliente (HU-12) y cualquier movimiento de salida de caja.
- Cambios en los estados de la orden, la devolución, la factura, la transferencia o el bot, y en sus transiciones.
- Cambios en quién confirma, marca «No recibida» o anula transferencias, y en quién recibe en almacén o asigna.
- Cambiar el monto de un pago aplicado (como hoy: no se cambia el monto de una transferencia).
- Pagos aplicados en efectivo: el efectivo de una orden devuelta no se recibe en caja hoy y no se trata aquí.
- Traspasos de paquetes entre mensajeros sin pasar por el almacén (no existen, Spec Devolución 2.3).
- Envíos nacionales.
- El 607 de la DGII.
- Cambios en la ganancia del mensajero o en su cálculo de pago.

## 7. Métricas de éxito

- 0 transferencias marcadas «No recibida» para poder recibir en almacén una orden devuelta, en las 4 semanas siguientes a la puesta en marcha (hoy: al menos 1, K-FD19101057).
- 100 % de las órdenes devueltas con transferencia Confirmada se reciben en almacén conservando la transferencia (0 rechazos con el mensaje «Resuélvela en Caja»).
- 100 % de los pagos aplicados entregados suman al mensajero que entrega; 0 al mensajero de la devolución.
- 0 órdenes con más de 1 pago aplicado vigente; 0 pagos aplicados contados dos veces en cierres o liquidaciones.
- 100 % de las órdenes con pago parcial cuadran: pago adelantado + pago aplicado + cobro al entregar = total (diferencia RD$ 0.00).
- 0 pagos aplicados en cierres o liquidaciones antes de que la orden se entregue y se reciba en caja.
- 0 cambios del pago aplicado hechos por mensajeros, clientes o llamadas sin sesión (pruebas de acceso en verde).
- 100 % de los hechos del pago aplicado en el Historial con quién, fecha, hora y monto.
- 0 preguntas de forma de pago del bot a clientes con saldo por cobrar RD$ 0.00 (si HU-9 entra).
- 0 diferencias en entrega, recepción, cierre y liquidación de órdenes sin pago aplicado respecto al comportamiento actual (pruebas de regresión en verde).

## 8. Preguntas abiertas

- **P-1 Transferencia por confirmar al devolver.** ¿Se mantiene el bloqueo hasta confirmarla o marcarla «No recibida» (propuesta de HU-6), o se permite recibir en almacén con la transferencia aún por confirmar y que la confirmación ocurra después? [Probable] La propuesta evita trasladar un pago que quizá no existe.
- **P-2 Diferencia pagada por transferencia.** En un pago parcial, si el cliente paga la diferencia por transferencia, la orden tendría dos transferencias (la aplicada y la nueva). La Spec Forma de pago fija «una sola transferencia por orden» (RN-7). ¿Se permite la segunda transferencia solo en este caso, o la diferencia debe cobrarse en efectivo?
- **P-3 «No recibida» de un pago aplicado.** Si un administrador marca «No recibida» el pago aplicado: a) con la orden en almacén o asignada sin entregar, ¿el saldo por cobrar vuelve a ser el total? b) después de entregada por el nuevo mensajero, ¿a quién se le exige ese monto en efectivo? Hoy se exige al mensajero de la asignación, que aquí no cobró ese dinero. [Especulando] Exigírselo al nuevo mensajero contradiría la decisión 4 aplicada a él.
- **P-4 Bot con pago parcial.** ¿Qué dice el bot al recoordinar una orden con pago aplicado parcial: menciona el monto pendiente, pregunta la forma de pago solo por la diferencia o no dice nada del pago?
- **P-5 Devolver al comercio con pago aplicado.** Mientras no exista el reembolso (HU-12), ¿se bloquea «Devolver al comercio» para órdenes con pago aplicado, o se permite y el dinero queda pendiente de resolver fuera del sistema? Propuesta: bloquear con mensaje claro para que el dinero no se pierda de vista.
- **P-6 Estado actual de K-FD19101057.** ¿Su transferencia sigue Confirmada o ya se marcó «No recibida» para destrabarla? Si ya está «No recibida» (estado definitivo), esta feature no la recupera y haría falta una corrección aparte.
- **P-7 Reembolso.** Confirmar que el reembolso registrado en Caja va en una feature posterior (propuesta del product-owner) y no en esta.
- **P-8 Cierre del día de la confirmación.** ¿Una transferencia confirmada antes de la devolución pudo aparecer ya en «Verificar con el banco» o en algún cierre guardado? Si ocurrió, hay que decidir cómo se evita contarla dos veces (RN-10). [Especulando] Según la Spec Forma de pago 0.2, solo entra en el cierre con la recepción en caja.

---
Spec lista para aprobación del dueño.
