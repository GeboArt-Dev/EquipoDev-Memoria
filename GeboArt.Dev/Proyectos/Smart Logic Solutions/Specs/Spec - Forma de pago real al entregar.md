---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: forma-de-pago-real-al-entregar
estado: APROBADA
version: 2
fecha: 2026-12-15
---

# Spec - Forma de pago real al entregar

**Estado: APROBADA por el dueño el 15/12/2026, versión 2.**

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - T1 con Si o No y pregunta de forma de pago|Spec - T1 con Si o No y pregunta de forma de pago]] (pregunta del bot) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Rediseño Cierre de caja|Spec - Rediseño Cierre de caja]] (HU-12, RN-14 a RN-17) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Trazabilidad del dinero|Spec - Trazabilidad del dinero]] (recepción, movimientos, auditoría) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Devolucion reasignacion almacen|Spec - Devolucion reasignacion almacen]]

## Registro
- v1 (15/12/2026): propuesta con 5 estados de pago.
- v2 (15/12/2026): modelo simple del dueño; se quita el botón opcional de transferencia.
- v2, ajuste 1 (15/12/2026): «No toques los estados. Déjalos como están.» La feature solo añade el método de pago reportado y la confirmación de la transferencia.
- v2, ajuste 2 (15/12/2026): respuestas del dueño incorporadas como reglas (sección 3.1) y verificación en el código (sección 0.3).
- v2, ajuste 3 (15/12/2026): no se muestra «Pago: Pendiente / Pagada»; incidencia de conciliación de pago (sección 3.2, HU-9).
- **v2, ajuste 4 (15/12/2026):** el dueño pide no preguntar lo que se puede verificar: la regla es «como hoy». Las 7 preguntas abiertas se cierran con reglas verificadas en el código de `development` (sección 3.3, RN-27 a RN-33). Sin preguntas abiertas.

## 0. Contexto verificado

### 0.1 Caso real M-FD56792
- `[Seguro]` El cliente eligió «Transferencia» en el bot y no envió comprobante. El mensajero entregó sin tocar el botón opcional «El cliente pagó por transferencia». La caja le habría exigido RD$ 1,650.00 en efectivo.
- `[Seguro]` Causas: al entregar no se pregunta cómo pagó el cliente; informar la transferencia es opcional y aparte; la orden entregada desaparece de la app del mensajero; el personal interno no puede registrar la transferencia por él.
- `[Seguro]` M-FD56792 y otras 5 órdenes ya se corrigieron en producción con un script que las registró como transferencia por confirmar. Esta feature no las vuelve a tratar.

### 0.2 Flujo de caja actual (`CapaNegocio/ReglasRecepcion.cs`, `CapaNegocio/ReglasTransferencia.cs`, `fn_Caja_Recepcion_Ordenes` en la migración 051)
- `[Seguro]` Saldo pendiente = total − pago adelantado (columna `PENDIENTE` de `fn_Caja_Recepcion_Ordenes`). La recepción individual exige efectivo + transferencia = saldo exacto.
- `[Seguro]` «Recibir dinero» solo toma órdenes marcadas Entregadas (`DELIVERY_ASIGNACION.ESTADO = 'E. CLIENTE'`, migración 051) y sin devolución pendiente de almacén.
- `[Seguro]` Efectivo exigido por orden = saldo − transferencia confirmada (`TR_CONFIRMADA`, `ReglasRecepcion.Resumen`). La caja no escribe la transferencia.
- `[Seguro]` Una orden con transferencia por confirmar (`TR_POR_CONFIRMAR`) no entra en la recepción ni en ningún cierre hasta que se confirma o se marca «No recibida».
- `[Seguro]` Una transferencia «No recibida» pasa a efectivo exigido al mensajero en su siguiente recepción.
- `[Seguro]` Confirmar o marcar «No recibida»: administradores o internos con permiso de asignar delivery (`fn_Caja_Transferencia_Puede_Confirmar`; `ReglasTransferencia.PuedeConfirmar`). Pasar a «No recibida» una transferencia ya confirmada: solo administradores (`HOME_ADMINISTRATIVO` en `sp_Caja_Transferencia_No_Recibida`, migración 044; `PuedeMarcarNoRecibidaConfirmada`).
- `[Seguro]` El mensajero puede informar hoy un monto parcial por transferencia (vacío = todo el saldo; `ReglasTransferencia.MontoInformadoValido`). Su transferencia sustituye la del comprobante del bot: `fn_Caja_Transferencia_Por_Confirmar` ya no toma la orden del bot si existe una fila en `CAJA_TRANSFERENCIA`, y el comprobante se ve al confirmarla.
- `[Seguro]` La liquidación de entregas a domicilio solo toma asignaciones en estado RECIBIDA (`DA.ESTADO = 'RECIBIDA'` en el procedimiento de liquidación, migración 055 de `development`). Una orden pasa a RECIBIDA cuando la caja la cobra.

### 0.3 Verificaciones pedidas por el dueño

**Órdenes ya entregadas sin transferencia informada (cómo se ven hoy):**
- `[Seguro]` Recibir dinero: la orden entra con `TR_CONFIRMADA` = 0 y `TR_POR_CONFIRMAR` = 0, así que se exige todo el saldo en efectivo (`fn_Caja_Recepcion_Ordenes`, 051; `ReglasRecepcion.Resumen`).
- `[Seguro]` App del mensajero y pantallas que usan `ReglasTransferencia.EstadoVisible`: sin transferencia no se muestra ningún estado de pago (devuelve vacío).
- `[Seguro]` La orden entregada sale de la lista del mensajero (dato del caso M-FD56792).
- `[Probable]` En la consulta interna tampoco hay ningún dato de método de pago; solo el chip de pago del bot cuando el cliente eligió o envió comprobante (ADR 014).
- Conclusión: hoy una orden entregada sin transferencia se trata como cobrada en efectivo, sin dejar el dato registrado.

**Cancelar, anular o devolver órdenes pagadas o entregadas:**
- `[Seguro]` Devolver a la empresa (`sp_Factura_Devolver_Empresa`, migración 050) solo admite órdenes FACTURADA, DESPACHADA o PENDIENTE. Rechaza ASIGNADA y siguientes (incluida la entregada), EN ALMACEN, LIQUIDADA y ANULADA.
- `[Seguro]` Cancelar (`sp_Factura_Cancelar_Empresa`, 050) solo se aplica a una orden DEVUELTA y la deja ANULADA.
- `[Seguro]` Quitar una orden ya recibida en caja está bloqueado por la regla 50 `ORDEN_RECIBIDA_CAJA` de `fn_Factura_Bloqueos_Asignacion` (049). Su corrección es la anulación del cobro.
- `[Probable]` El mensajero solo puede pedir una devolución mientras la orden sigue ASIGNADA a él (`sp_Mensajero_Devolver`, redefinido en 048; Spec Trazabilidad 0.6). Una orden marcada Entregada ya no se puede devolver desde su app.
- `[Seguro]` Una orden liquidada o facturada no se edita (Fix #258, migración 055).

## 1. Objetivo

La caja puede exigir en efectivo un dinero que el cliente pagó por transferencia, porque el sistema nunca registra cómo pagó realmente. La feature registra el **método de pago** que indica el mensajero al entregar, que manda sobre lo que el cliente dijo en el bot; deja la **confirmación de la transferencia** como dato de auditoría, y abre una **incidencia de conciliación** cuando el mensajero reporta todo en efectivo y hay un comprobante pendiente. Los estados existentes y el resto del flujo de caja y liquidación no cambian. Beneficiarios: mensajeros, caja y administración.

## 2. Modelo (decisión del dueño)

| Dato | Valores | Tipo |
|---|---|---|
| Estados de la orden, de la factura y de la coordinación del bot | Los de hoy, sin cambios | Estados existentes (no se tocan) |
| Método de pago reportado | Efectivo, Transferencia o ambos (pago mixto con sus montos); «Sin registrar» en órdenes anteriores | Dato nuevo, registrado al entregar |
| Confirmación de la transferencia | Pendiente de validar, Confirmada, No recibida | Dato de auditoría (lo que ya existe hoy) |
| Incidencia de conciliación de pago | Abierta; resuelta como Caso A (Efectivo) o Caso B (Transferencia + doble cobro) | Dato administrativo (RN-23); no es estado de la orden |

- En ninguna pantalla se muestra «Pago: Pendiente / Pagada» (decisión del dueño). Solo se muestran el método y la confirmación.

## 3. Reglas de negocio

- **RN-1 Estados sin cambios.** Esta feature no crea, renombra ni elimina estados de la orden, de la factura ni de la coordinación del bot, y no cambia cuándo se pasa de uno a otro.
- **RN-2 Pregunta obligatoria al entregar.** Al pulsar ENTREGAR una orden con saldo mayor que RD$ 0.00, la app pregunta «¿Cómo realizó el pago el cliente?» con 💵 **Efectivo** (gris) y 🏦 **Transferencia** (azul), y la opción de pago mixto. Ninguna viene marcada. No se puede entregar sin responder.
- **RN-3 Efectivo:** la orden se entrega como hoy y queda registrado Método = Efectivo. El mensajero responde por ese efectivo en «Recibir dinero», como hoy (salvo RN-23).
- **RN-4 Transferencia:** la orden se entrega como hoy y queda registrado Método = Transferencia, con Confirmación = Pendiente de validar, salvo que ya estuviera Confirmada por un comprobante del bot (se conserva Confirmada).
- **RN-5 Sin saldo:** en una orden sin saldo (pagada por adelantado) no se pregunta y no se registra método.
- **RN-6 Manda el mensajero.** Lo que el cliente eligió en el bot no decide nada; se conserva solo como dato del Historial.
- **RN-7 Una sola transferencia por orden.** El comprobante del bot, la respuesta del mensajero y la corrección interna se refieren a la misma transferencia; nunca se crean dos.
- **RN-8 Sin rojo ni verde.** Ni en los botones de la pregunta ni en las etiquetas de método, confirmación o incidencia.
- **RN-9** Se quita el botón opcional «El cliente pagó por transferencia»; la pregunta al entregar lo sustituye.
- **RN-10** Devolver una orden, o cualquier acción distinta de entregarla, no pregunta el método de pago.
- **RN-11** Mismo comportamiento para órdenes del panel y de la API.
- **RN-12 Auditoría.** Todo registro o cambio del método de pago guarda: valor anterior y nuevo, montos, quién, fecha y hora del servidor (hora de República Dominicana) y, si es corrección, el motivo.
- **RN-13** Obligatoriedad, permisos, la regla de una sola transferencia y la incidencia se aplican en el servidor, no solo en pantalla.

### 3.1 Reglas por respuesta del dueño (15/12/2026)
- **RN-14 Pago mixto** («Sí, ambos»): el mensajero puede indicar una parte por transferencia y el resto en efectivo. Se registran los dos métodos con sus montos. Transferencia > 0.00 y menor que el saldo; efectivo = saldo − transferencia (diferencia 0.00).
- **RN-15 «No recibida»** («Debe comportarse como pasa hoy»): marcar una transferencia «No recibida» sigue igual que hoy: su monto pasa a efectivo exigido al mensajero en su siguiente recepción. El método registrado al entregar no se borra; queda en el Historial.
- **RN-16 Sin cambios en el pago adelantado ni en el cierre.** Registrar el método al entregar no cambia el campo de pago (pago adelantado) de la factura ni el cierre de caja; todo eso sigue como hoy, incluida la anulación de una confirmación después de un cierre guardado.
- **RN-17 Quién corrige** («El personal interno»): la corrección del método de una orden entregada sin transferencia o con transferencia por confirmar, antes de la recepción en caja, la hace el personal interno (usuarios Internos). Mensajeros, clientes y llamadas sin sesión no pueden.
- **RN-18 Pago doble con transferencia ya confirmada** («Tal cual como funciona hoy»): si la transferencia ya está Confirmada y el mensajero marca Efectivo, se registra Efectivo como método reportado y la caja calcula el efectivo exigido como hoy (saldo − transferencia confirmada). No genera incidencia.
- **RN-19 Liquidación** («No entra en la liquidación»): una orden cuya transferencia está Pendiente de validar, o con incidencia abierta, o cuyo efectivo no se ha recibido, no entra en la liquidación. Se cumple sin regla nueva (ver RN-28).
- **RN-20 El mensajero no cambia su respuesta** («No»): después de entregar, el mensajero no puede cambiar el método. Solo el personal interno (RN-17).
- **RN-21 Devolución y cancelación** (se mantiene el comportamiento actual, sección 0.3): una orden entregada no se puede devolver desde la app del mensajero, ni devolver a la empresa, ni cancelar. Esta feature no cambia esas reglas.
- **RN-22 Órdenes anteriores a la versión** (verificado, sección 0.3): las órdenes entregadas antes de la puesta en marcha sin transferencia registrada muestran Método = «Sin registrar». La caja las trata como hoy (todo el saldo en efectivo) y se pueden corregir con HU-6 mientras no se reciban en caja. Las que ya tienen transferencia (incluidas las 6 corregidas por script) muestran Método = Transferencia con su confirmación.

### 3.2 Incidencia de conciliación de pago (decisión del dueño, 15/12/2026)
- **RN-23 Se genera sola.** Si una orden tiene una transferencia Pendiente de validar (por ejemplo, un comprobante del bot) y el mensajero declara **todo** el saldo en Efectivo al entregar, el sistema genera automáticamente una incidencia «⚠️ Posible conflicto de pago: comprobante de transferencia pendiente; el mensajero reportó cobro en efectivo». Se registra Método = Efectivo (prevalece lo que observa el mensajero) y la transferencia y su comprobante se conservan sin cambios (no se pierde la evidencia). No se marca automáticamente ni transferencia ni efectivo ignorando el otro dato. No se crea ningún estado nuevo de la orden.
- **RN-24 Obliga a revisión.** Mientras la incidencia está abierta, la transferencia sigue Pendiente de validar; por eso la orden no se recibe en caja ni entra en la liquidación hasta resolverla (RN-29, RN-28).
- **RN-25 Resolución.**
  - **Caso A, la transferencia nunca llegó:** pago válido = Efectivo; la transferencia queda «No recibida» con el motivo escrito. Se aplica la regla vigente de «No recibida» y se exige el efectivo al mensajero.
  - **Caso B, la transferencia sí llegó:** pago válido = Transferencia; la transferencia queda Confirmada y el efectivo reportado por el mensajero queda registrado como «incidencia de doble cobro» con su monto (RN-32).
- **RN-26 Auditoría de la incidencia.** Se guardan: fecha y hora de apertura, orden, mensajero, monto del comprobante y monto en efectivo reportado; y al resolver: caso elegido, motivo de al menos 10 caracteres, quién y cuándo. La incidencia no se borra.

### 3.3 Reglas «como hoy», verificadas en el código de `development` (decisión del dueño, 15/12/2026)
- **RN-27 Corregir una transferencia ya confirmada** (como hoy; `HOME_ADMINISTRATIVO` en `sp_Caja_Transferencia_No_Recibida`, migración 044): pasar una transferencia confirmada a «No recibida» o anular su confirmación solo lo puede hacer un administrador. Si ya está en un cierre guardado, se rehace el cierre con autorización. Cambiar el monto de una transferencia no existe: se marca «No recibida» y el mensajero vuelve a informarla. El personal interno solo corrige el método de órdenes sin transferencia o con transferencia por confirmar, antes de la recepción en caja (RN-17).
- **RN-28 Liquidación** (como hoy; procedimiento de liquidación de domicilio con `DA.ESTADO = 'RECIBIDA'`, migración 055): la liquidación solo toma órdenes recibidas en caja, y una orden pasa a RECIBIDA cuando la caja la cobra. Una orden con transferencia «No recibida» cuyo efectivo ya entró en caja entra en la liquidación. Una orden con transferencia por confirmar, incidencia abierta o efectivo sin recibir no entra. No se añade ninguna regla nueva a la liquidación.
- **RN-29 Recibir dinero con la incidencia abierta** (como hoy; `TR_POR_CONFIRMAR` en `fn_Caja_Recepcion_Ordenes`): la orden no entra en «Recibir dinero» mientras la incidencia esté abierta. Al resolverla: con el Caso A se cobra el saldo en efectivo; con el Caso B se descuenta la transferencia confirmada.
- **RN-30 Quién resuelve la incidencia** (como hoy; `fn_Caja_Transferencia_Puede_Confirmar`): los mismos que hoy confirman o marcan transferencias: administradores e internos con permiso de asignar delivery.
- **RN-31 Pago mixto con comprobante pendiente** (como hoy; `fn_Caja_Transferencia_Por_Confirmar` deja de tomar la orden del bot si existe una fila en `CAJA_TRANSFERENCIA`): la parte por transferencia que informa el mensajero sustituye la del bot y queda Pendiente de validar con el comprobante a la vista al confirmarla. No se abre incidencia. La incidencia solo se abre si el mensajero marca todo en efectivo con un comprobante pendiente (RN-23).
- **RN-32 Doble cobro (Caso B)**: solo se registra. El efectivo se recibe en caja como hoy. Devolverlo al cliente o ajustarlo queda fuera del sistema.
- **RN-33 Avisos y plazo** (como hoy con las transferencias por confirmar): la incidencia se cuenta en el contador de «Pagos por confirmar». No tiene plazo ni otros avisos.

## 4. Historias de usuario

### HU-1 Indicar cómo pagó el cliente al entregar — **Must**
Como mensajero, quiero indicar al entregar si el cliente pagó en efectivo, por transferencia o con ambos, para que la caja no me exija dinero que no cobré.

```gherkin
Escenario: Pregunta obligatoria
  Dado la orden F-300 asignada a Juan con saldo RD$ 1,650.00
  Cuando Juan pulsa ENTREGAR
  Entonces ve «¿Cómo realizó el pago el cliente?», el monto RD$ 1,650.00 y los botones «💵 Efectivo» (gris) y «🏦 Transferencia» (azul), sin ninguno marcado
  Y no puede completar la entrega sin elegir uno
  Y una entrega sin método enviada directamente al servidor se rechaza y la orden no cambia

Escenario: Efectivo
  Cuando Juan elige Efectivo y confirma
  Entonces la orden pasa al mismo estado al que pasa hoy al entregarla
  Y queda registrado Método = Efectivo por RD$ 1,650.00
  Y «Recibir dinero» le exige RD$ 1,650.00 en efectivo por esa orden

Escenario: Transferencia sin comprobante
  Cuando Juan elige Transferencia y confirma
  Entonces la orden pasa al mismo estado al que pasa hoy al entregarla
  Y queda registrado Método = Transferencia por RD$ 1,650.00 y Confirmación = Pendiente de validar
  Y la orden aparece en «Pagos por confirmar» con origen «Informada por el mensajero al entregar»

Escenario: Los estados no cambian
  Entonces ningún estado de la orden, de la factura ni de la coordinación del bot es distinto del que tendría hoy tras la misma entrega
  Y el pago adelantado de la factura no cambia

Escenario: Lo declarado en el bot no decide
  Dado que el cliente eligió en el bot la opción contraria a la que marca Juan
  Entonces se registra lo que marca Juan
  Y el Historial conserva lo elegido en el bot

Escenario: Sin cambio posterior del mensajero
  Dado F-300 ya entregada con Método = Efectivo
  Entonces la app de Juan no ofrece ninguna forma de cambiar el método
  Y un cambio enviado por Juan directamente al servidor se rechaza
```

### HU-2 Pago mixto — **Must**
Como mensajero, quiero indicar que el cliente pagó una parte por transferencia y el resto en efectivo, para que se me exija solo el efectivo que cobré.

```gherkin
Escenario: Mixto válido
  Dado F-301 con saldo RD$ 2,000.00
  Cuando Juan indica pago mixto con RD$ 500.00 por transferencia
  Entonces ve «RD$ 500.00 transferencia + RD$ 1,500.00 efectivo» antes de confirmar
  Y al confirmar quedan registrados los dos métodos con sus montos, y la transferencia con Confirmación = Pendiente de validar
  Y efectivo + transferencia = RD$ 2,000.00 (diferencia 0.00)

Escenario: Montos inválidos
  Cuando la parte por transferencia es 0.00, negativa, no numérica, con más de 2 decimales, o igual o mayor que el saldo
  Entonces no se puede confirmar y se indica «La transferencia debe ser mayor que 0 y menor que RD$ 2,000.00»
  Y el servidor rechaza lo mismo si se envía directamente

Escenario: Recepción
  Cuando la transferencia de F-301 se confirma
  Entonces «Recibir dinero» le exige a Juan RD$ 1,500.00 en efectivo por F-301 (regla vigente)

Escenario: Mixto con comprobante pendiente (RN-31)
  Dado F-308 con saldo RD$ 1,200.00 y un comprobante del bot pendiente de validar
  Cuando Juan marca RD$ 700.00 por transferencia y RD$ 500.00 en efectivo
  Entonces la transferencia de RD$ 700.00 informada por Juan sustituye la del bot y queda Pendiente de validar
  Y el comprobante se ve al confirmarla
  Y no se abre ninguna incidencia
```

### HU-3 Transferencia con comprobante del bot — **Must**
Como caja, quiero que la transferencia del comprobante del bot y la que marca el mensajero sean la misma, para no descontarla dos veces.

```gherkin
Escenario: Comprobante pendiente de validar
  Dado F-302 con comprobante del bot pendiente de validar
  Cuando Juan elige Transferencia al entregar
  Entonces existe 1 sola transferencia para F-302, con Confirmación = Pendiente de validar
  Y «Pagos por confirmar» muestra F-302 una sola vez, «Con comprobante» y «Confirmada por el mensajero al entregar»

Escenario: Comprobante ya confirmado
  Dado la transferencia de F-302 ya Confirmada antes de la entrega
  Cuando Juan elige Transferencia
  Entonces Confirmación = Confirmada
  Y no se crea otra transferencia ni vuelve a «Pagos por confirmar»

Escenario: Comprobante confirmado y Juan marca Efectivo (RN-18)
  Dado la transferencia de F-302 ya Confirmada
  Cuando Juan elige Efectivo
  Entonces queda registrado Método = Efectivo y no se abre ninguna incidencia
  Y «Recibir dinero» calcula el efectivo exigido como hoy (saldo − transferencia confirmada)
```

### HU-4 Órdenes sin saldo, devoluciones y API — **Must**
Como mensajero, quiero que no se me pregunte el método de pago cuando no hay nada que cobrar, para entregar sin pasos de más.

```gherkin
Escenario: Pagada por adelantado
  Dado F-305 con total RD$ 1,000.00 y pago adelantado RD$ 1,000.00
  Cuando Juan pulsa ENTREGAR
  Entonces no se muestra la pregunta, se entrega como hoy y no se registra método de pago

Escenario: Pago adelantado parcial
  Dado F-306 con total RD$ 1,000.00 y pago adelantado RD$ 400.00
  Entonces la pregunta aparece con el saldo RD$ 600.00

Escenario: Devolver antes de entregar
  Cuando Juan solicita devolver una orden que sigue asignada a él
  Entonces no se pregunta el método de pago y la devolución sigue el flujo de hoy

Escenario: Orden entregada (RN-21)
  Dado una orden ya entregada
  Entonces no se puede devolver desde la app del mensajero, ni devolver a la empresa, ni cancelar, igual que hoy

Escenario: Orden de la API
  Dado una orden creada por la API con saldo mayor que 0.00
  Entonces se aplican HU-1, HU-2, HU-3 y HU-9 igual que a una orden del panel
```

### HU-5 Quitar el botón opcional de transferencia — **Must**
Como dueño, quiero un solo camino para informar el pago, para que no se olvide.

```gherkin
Escenario: Sin botón separado
  Entonces la app del mensajero no muestra el botón «El cliente pagó por transferencia» en ninguna pantalla
  Y la única forma de informar el método es la pregunta al entregar (más la corrección interna de HU-6)
```

### HU-6 Corregir el método de pago de una orden entregada — **Must**
Como personal interno, quiero registrar o corregir el método de pago de una orden ya entregada y aún no recibida en caja, para resolver casos como M-FD56792 sin scripts ni pedirle nada al mensajero.

```gherkin
Escenario: De efectivo o «Sin registrar» a transferencia
  Dado una orden entregada con Método = Efectivo o «Sin registrar», no recibida en caja y sin incidencia abierta
  Cuando un usuario interno elige «Corregir método de pago», marca Transferencia y escribe un motivo de al menos 10 caracteres
  Entonces Método = Transferencia, Confirmación = Pendiente de validar y la orden aparece en «Pagos por confirmar» con origen «Registrada por <usuario>»
  Y «Recibir dinero» deja de exigir ese monto en efectivo al mensajero mientras la transferencia no se confirme o se marque «No recibida» (regla vigente)
  Y el Historial registra valor anterior y nuevo, montos, quién, cuándo y motivo
  Y ningún estado de la orden cambia

Escenario: De transferencia pendiente a efectivo
  Dado una orden entregada con Método = Transferencia y Confirmación = Pendiente de validar
  Cuando el usuario interno la corrige a Efectivo con motivo
  Entonces Método = Efectivo, la transferencia se anula con ese motivo sin borrarse y el efectivo se exige en «Recibir dinero»

Escenario: A pago mixto
  Entonces se aplican las validaciones de montos de HU-2

Escenario: Transferencia ya confirmada (RN-27)
  Dado una orden con la transferencia Confirmada
  Entonces «Corregir método de pago» no está disponible para el personal interno
  Y solo un administrador puede pasarla a «No recibida» o anular su confirmación, como hoy
  Y si la transferencia está en un cierre guardado, el cierre se rehace con autorización
  Y el monto no se puede cambiar: se marca «No recibida» y el mensajero vuelve a informarla

Escenario: Orden con incidencia abierta
  Dado una orden con incidencia de conciliación abierta
  Entonces «Corregir método de pago» no está disponible y se indica «Resuelve primero la incidencia de pago»

Escenario: Orden ya recibida en caja
  Dado una orden incluida en una recepción de «Recibir dinero»
  Entonces «Corregir método de pago» no está disponible y se indica «Orden ya recibida en caja: corrige con la anulación del cobro»

Escenario: Sin permiso
  Dado un mensajero, un cliente (empresa) o una llamada sin sesión
  Cuando intenta corregir, en pantalla o llamando al servidor
  Entonces se rechaza con acceso denegado y nada cambia; el intento se trata como hoy, sin registro nuevo (ADR 019 D-6, aprobado por el dueño)

Escenario: Motivo insuficiente
  Cuando el motivo tiene menos de 10 caracteres
  Entonces no se guarda y nada cambia
```

### HU-7 Ver método y confirmación — **Must**
Como personal interno y mensajero, quiero ver el método de pago y la confirmación junto al estado de siempre, para saber qué falta cobrar o validar.

```gherkin
Escenario: Consulta de entregas
  Entonces cada orden muestra su estado actual (sin cambios) y, en columnas aparte, Método de pago (con montos si es mixto) y Confirmación de la transferencia
  Y se puede filtrar por Método (incluido «Sin registrar»), por Confirmación y por «Con incidencia de pago»

Escenario: Sin dato de pago
  Entonces ninguna pantalla muestra «Pago: Pendiente», «Pago: Pagada» ni un dato equivalente

Escenario: Historial de la orden
  Entonces el Historial muestra en orden cronológico: lo elegido en el bot, comprobantes, método al entregar (quién y cuándo), correcciones con motivo, confirmación o «No recibida», incidencias con su resolución y recepción en caja

Escenario: App del mensajero
  Dado órdenes de Juan entregadas y aún no recibidas en caja
  Entonces Juan las ve en una lista de solo lectura «Entregadas por entregar en caja» con monto, método y confirmación
  Y ve el total de efectivo que debe entregar
  Y un cambio de confirmación se refleja en su app en 10 segundos o menos

Escenario: Recibir dinero
  Entonces cada orden muestra método y confirmación
  Y las transferencias Pendientes de validar se listan en «Transferencias por confirmar» con su origen (bot, mensajero o interno), como hoy

Escenario: Cierre de caja
  Entonces «Verificar con el banco» y la lista de transferencias muestran el origen de cada transferencia

Escenario: Liquidación (RN-28)
  Dado una orden con transferencia Pendiente de validar, con incidencia abierta o con el efectivo sin recibir en caja
  Entonces no entra en la liquidación de su empresa, porque la liquidación solo toma órdenes recibidas en caja (como hoy)
  Dado una orden con transferencia «No recibida» cuyo efectivo ya se recibió en caja
  Entonces entra en la liquidación como cualquier orden recibida

Escenario: Colores
  Entonces ninguna etiqueta de método, confirmación o incidencia usa rojo ni verde
```

### HU-8 Novedades — **Must** (regla del proyecto)
```gherkin
Escenario: Novedades
  Entonces las novedades explican en lenguaje sencillo y con «Dónde:» la pregunta al entregar, el pago mixto, la salida del botón opcional y la lista de entregadas por entregar en caja (para Delivery), y la corrección del método, los nuevos datos en las pantallas y las incidencias de pago (para Interno)
  Y cada aviso se limita a los tipos de usuario afectados
```

### HU-9 Incidencia de conciliación de pago — **Must**
Como personal interno con permiso de confirmar transferencias, quiero que el sistema abra una incidencia cuando el mensajero reporta todo en efectivo y hay un comprobante de transferencia pendiente, para decidir con la evidencia completa cuál fue el pago válido sin perder ningún dato.

```gherkin
Escenario: Se abre sola
  Dado F-303 con saldo RD$ 1,200.00 y un comprobante del bot por RD$ 1,200.00 con Confirmación = Pendiente de validar
  Cuando Juan entrega y marca Efectivo por todo el saldo
  Entonces queda registrado Método = Efectivo por RD$ 1,200.00
  Y la transferencia y su comprobante se conservan sin cambios, con Confirmación = Pendiente de validar
  Y se abre 1 incidencia «⚠️ Posible conflicto de pago: comprobante de transferencia pendiente; el mensajero reportó cobro en efectivo» con fecha y hora del servidor
  Y ningún estado de la orden cambia

Escenario: Sin incidencia
  Dado una orden sin transferencia Pendiente de validar, con la transferencia ya Confirmada (RN-18), o con pago mixto (RN-31)
  Cuando el mensajero entrega
  Entonces no se abre ninguna incidencia

Escenario: Dónde aparece y avisos (RN-33)
  Dado F-303 con incidencia abierta
  Entonces aparece en «Pagos por confirmar» con la marca «⚠️ Posible conflicto de pago» y suma 1 en el contador de «Pagos por confirmar»
  Y la consulta de entregas, el Historial y «Recibir dinero» muestran la misma marca en F-303
  Y no tiene plazo ni otros avisos

Escenario: Qué ve quien la revisa
  Cuando un usuario con permiso abre la incidencia de F-303
  Entonces ve: orden, empresa, mensajero, saldo, lo elegido en el bot, el comprobante (con acceso para abrirlo), el monto del comprobante, el método y monto reportados por el mensajero, y la fecha y hora de entrega
  Y ve dos opciones: «Caso A: la transferencia no llegó (vale el efectivo)» y «Caso B: la transferencia sí llegó (vale la transferencia)»

Escenario: Recibir dinero con la incidencia abierta (RN-29)
  Dado F-303 con incidencia abierta
  Cuando el receptor abre la recepción de Juan
  Entonces F-303 no entra en la recepción ni se le exige su efectivo, como hoy con toda transferencia por confirmar

Escenario: Caso A, la transferencia no llegó
  Cuando el usuario con permiso elige el Caso A y escribe un motivo de al menos 10 caracteres
  Entonces la transferencia de F-303 queda «No recibida» con ese motivo
  Y el pago válido de F-303 queda como Efectivo
  Y la incidencia queda resuelta con caso, motivo, quién y cuándo
  Y F-303 entra en «Recibir dinero» y se le exigen a Juan RD$ 1,200.00 en efectivo (regla vigente de «No recibida»)

Escenario: Caso B, la transferencia sí llegó
  Cuando el usuario con permiso elige el Caso B y escribe un motivo de al menos 10 caracteres
  Entonces la transferencia de F-303 queda Confirmada y el pago válido es Transferencia
  Y se registra una «incidencia de doble cobro» de RD$ 1,200.00 a nombre de Juan (RN-32)
  Y la incidencia de conciliación queda resuelta con caso, motivo, quién y cuándo
  Y F-303 entra en «Recibir dinero» con la transferencia confirmada descontada, como hoy

Escenario: Liquidación (RN-28)
  Dado F-303 con la incidencia abierta
  Entonces F-303 no entra en la liquidación, porque no está recibida en caja
  Cuando la incidencia se resuelve y la caja recibe F-303
  Entonces F-303 entra en la liquidación como cualquier orden recibida

Escenario: Quién la resuelve (RN-30)
  Dado un usuario que no es administrador ni tiene permiso de asignar delivery, un mensajero, un cliente (empresa) o una llamada sin sesión
  Cuando intenta resolver la incidencia, en pantalla o llamando al servidor
  Entonces se rechaza con acceso denegado y nada cambia; el intento se trata como hoy, sin registro nuevo (ADR 019 D-6, aprobado por el dueño)

Escenario: Auditoría
  Entonces la incidencia no se puede borrar
  Y conserva apertura, montos, caso elegido, motivo, quién resolvió y cuándo
  Y el motivo con menos de 10 caracteres no se acepta
```

## 5. Prioridad MoSCoW

| Historia | Prioridad |
|---|---|
| HU-1 Pregunta obligatoria al entregar | Must |
| HU-2 Pago mixto | Must |
| HU-3 Comprobante del bot sin duplicar | Must |
| HU-4 Sin saldo, devoluciones y API | Must |
| HU-5 Quitar el botón opcional | Must |
| HU-6 Corrección interna del método | Must |
| HU-7 Ver método y confirmación | Must |
| HU-8 Novedades | Must |
| HU-9 Incidencia de conciliación de pago | Must |
| Mostrar «Pago: Pendiente / Pagada» | Won't (decisión del dueño) |
| Estados nuevos o renombrados de la orden, la factura o el bot | Won't (decisión del dueño) |
| Cambio del método por el mensajero después de entregar | Won't (decisión del dueño) |
| Cambiar el monto de una transferencia | Won't (como hoy, RN-27) |
| Plazo o avisos nuevos para las incidencias | Won't (como hoy, RN-33) |
| Tratamiento nuevo del pago doble | Won't (como hoy, RN-18 y RN-32) |
| Mensaje del bot al cliente según el método real | Won't |

## 6. Fuera de alcance

- Cualquier cambio en los estados de la orden, de la factura o de la coordinación del bot.
- Cambios en el pago adelantado de la factura, en el cierre de caja y en la liquidación.
- Cambios en las reglas de devolver, cancelar, anular o quitar órdenes.
- Cambios en quién confirma transferencias, en cómo se confirman o se marcan «No recibida», o en quién puede anular una confirmación.
- La devolución del dinero al cliente o el ajuste de una «incidencia de doble cobro» (solo se registra).
- El 607 de la DGII.
- M-FD56792 y las otras 5 órdenes ya corregidas por script.
- Cambios en la pregunta de forma de pago del bot, sus textos o el envío de cuentas.
- Corrección de órdenes ya recibidas en caja con una pantalla nueva.
- Comprobante subido por el mensajero o el personal.
- Conciliación automática con el banco.
- Envíos nacionales.

## 7. Métricas de éxito

- 100 % de las órdenes entregadas desde la puesta en marcha con saldo > 0.00 tienen método de pago (0 sin método).
- 0 entregas con saldo registradas sin método, también por llamadas directas al servidor.
- 100 % de los pagos mixtos con efectivo + transferencia = saldo (diferencia 0.00).
- 0 órdenes con más de 1 transferencia vigente.
- 0 preguntas de método en órdenes sin saldo o en devoluciones.
- 0 cambios de método hechos por mensajeros después de entregar.
- 0 pantallas con «Pago: Pendiente / Pagada».
- 100 % de las entregas marcadas todo en Efectivo con transferencia Pendiente de validar generan 1 incidencia; 0 incidencias en los demás casos (incluido el pago mixto).
- 0 órdenes con incidencia abierta recibidas en caja o incluidas en una liquidación.
- 100 % de las incidencias resueltas con caso, motivo de al menos 10 caracteres, autor y fecha; 0 incidencias borradas; 0 resueltas por usuarios sin permiso de confirmar transferencias.
- 0 diferencias en los estados, el pago adelantado, el cierre y la liquidación respecto al comportamiento anterior (pruebas de regresión de entrega, devolución, recepción, cierre y liquidación en verde).
- 0 correcciones por script de órdenes como M-FD56792 en las 4 semanas siguientes a la puesta en marcha.
- 100 % de las correcciones con valor anterior y nuevo, montos, autor, fecha y motivo de al menos 10 caracteres.
- 0 etiquetas o botones de esta feature en rojo o verde.
- Seguimiento de 4 semanas (sin meta): % de órdenes cuyo método real difiere de lo elegido en el bot, correcciones internas por semana, incidencias abiertas por semana y tiempo hasta su resolución.

## 8. Preguntas abiertas

Ninguna. Las 7 preguntas de la versión anterior se cerraron con reglas «como hoy» verificadas en el código (sección 3.3, RN-27 a RN-33), por decisión del dueño del 15/12/2026.

---
Spec lista para aprobación del dueño.
