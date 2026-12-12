---
tipo: spec
proyecto: Smart Logic Solutions
feature: trazabilidad-del-dinero
estado: PENDIENTE DE APROBACIÓN
fecha: 2026-12-12
solicitado-por: dueño (issue #124)
issue: 124
tags: [Smart Logic Solutions, spec]
---

# Spec - Trazabilidad del dinero

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue base: **#124** (Caja: trazabilidad del dinero: detalle del cierre, cobros por mensajero y fecha de cobro) · Depende de: [[Specs/Spec - Modificar cierre de caja con autorizacion]] (#122, entregado en 2.12.0) · Convive con: [[Specs/Spec - Retiro parcial de efectivo]] (#130, en desarrollo) · Base para: #136 (cuadre ciego y desglosado) · Antecedentes: [[Fixes/Fix - Cierre de caja por fecha de recepcion]] (#125), [[Fixes/Fix - Cobro pago parcial y cierre de caja]] (#116)

Estado: **PENDIENTE DE APROBACIÓN** del dueño. Las decisiones pendientes están en la sección 8 (P1 a P14).

Pedido del dueño (texto del issue, resumido): hoy el sistema no guarda el detalle del cierre, cuánto entregó cada mensajero (efectivo y transferencia, y a qué hora), la fecha de cobro, el cobro sobre facturas ya pagadas, el dinero de los envíos ni lo cobrado antes de reasignar una factura. Propuesta: **registrar cada movimiento de dinero como un dato propio y construir el cierre a partir de esos movimientos.**

Comentario de prioridad del dueño (12/12/2026): como el #125 y el #122 impiden dos cierres VÁLIDOS el mismo día, las facturas recibidas después de guardar el cierre del día quedan fuera de todo cierre. El #124 debe permitir que cada cierre registre las facturas que incluye y que el cierre siguiente tome las recibidas que aún no se han cerrado.

## 0. Contexto actual (lo que ya existe)

Verificado en el código de `development` (v2.12.1, solo lectura) el 12/12/2026.

### 0.1 Qué guarda hoy el cierre (lo que dejó el #122)
- [Seguro] El cierre guarda totales (cantidad de facturas, subtotal, envío, total, pago adelantado, efectivo, transferencia, total cobrado), lo contado (efectivo y transferencias), la diferencia, las observaciones, quién lo guardó, el estado VÁLIDO/ANULADO, el enlace de reemplazo, el motivo, el autorizador y los subtotales de las facturas «de días anteriores».
- [Seguro] El #122 creó una tabla de facturas por cierre, pero **solo guarda las facturas de días anteriores** (las asignadas antes de la fecha del cierre). Las facturas asignadas el mismo día del cierre **no se guardan**. El espacio para guardarlas («del día») quedó reservado para el #124.
- [Seguro] La impresión «con detalle de todas las facturas del cierre» existe como opción reservada y hoy responde «La impresión con todas las facturas del cierre todavía no está disponible».
- [Seguro] Cada fila guardada copia los montos de la factura en ese momento (total, pago, efectivo, transferencia, cobrado) y el nombre del mensajero. Esa lista no se puede modificar ni borrar.
- [Seguro] El cierre solo incluye facturas de **domicilio** (tipo DELIVERY) en estado RECIBIDA. Los **envíos** no entran en ningún cierre.
- [Seguro] Un solo cierre VÁLIDO por fecha desde la 2.12.0. Las fechas anteriores a la 2.12.0 con 2 o 3 cierres siguen como estaban (P18 del #122).

### 0.2 Las tres fechas, y qué cambió el #125
- [Seguro] **Fecha de asignación:** el día en que la factura se le da al mensajero. Hasta la 2.11.10 el cierre filtraba por esta fecha; por eso, como los mensajeros entregan el dinero a la mañana siguiente, las facturas asignadas el día D y recibidas el D+1 no entraban en ningún cierre (10/12: 20 facturas, RD$ 26,990; 11/12: 25 facturas, RD$ 52,225).
- [Seguro] **Fecha de recepción:** el día en que la caja registra que recibió la factura y su dinero. Desde la 2.11.11 (#125) el cierre de un día toma las facturas **recibidas** ese día. Es solo una fecha (día/mes/año), **sin hora**, y la pone el navegador del usuario, no el servidor.
- [Seguro] **Fecha de cobro** (el día en que el mensajero cobró al cliente): **no existe**. Cuando el mensajero marca «Entregada» en su celular se guarda la fecha de entrega, pero al recibir la factura en caja esa fecha **se sobrescribe** con la de recepción y se pierde.
- [Probable] La mayoría de los mensajeros no marcan «Entregada» en el celular: la recepción en caja acepta facturas «Asignadas» sin entrega marcada (regla temporal de la migración 008).

### 0.3 Cómo se registra hoy el cobro
- [Seguro] El efectivo y la transferencia cobrados se guardan **en la propia factura** (un solo valor de cada uno), no como movimientos. Si cambian, se pierde el valor anterior.
- [Seguro] Recepción individual: lo cobrado (efectivo + transferencia) debe ser **exactamente** lo pendiente de la factura (total − pago adelantado). Un monto mayor se rechaza (#116).
- [Seguro] Recepción masiva («Recibir todas» de un mensajero en un rango de fechas de asignación): el usuario escribe el efectivo y la transferencia totales, deben ser exactamente el pendiente del rango, y el sistema los **reparte en cascada** factura por factura (primero efectivo, luego transferencia). El reparto por factura no refleja necesariamente cómo pagó cada cliente.
- [Seguro] La recepción **no registra quién la hizo ni a qué hora**, ni cuánto entregó el mensajero en conjunto.
- [Seguro] **Factura ya pagada:** la recepción «pagada» no admite ningún monto. Si el mensajero cobró igualmente al cliente, no hay dónde registrarlo; la recepción normal tampoco sirve, porque el pendiente es 0 y rechaza cualquier monto.
- [Seguro] **Envíos:** la recepción de envíos (individual y masiva) solo cambia el estado a «E. TERMINAL». La ficha del envío no tiene campos de efectivo, transferencia ni pago adelantado: ningún dinero de envíos queda registrado.
- [Seguro] **Reasignar / quitar una factura:** la acción «Quitar» de Asignación **borra** la asignación y pone en cero el efectivo, la transferencia y la confirmación de la factura. No comprueba el estado: también se aplica a una factura RECIBIDA. [Probable] Reasignar = quitar al mensajero A y asignar al mensajero B, por lo que lo cobrado por A desaparece.
- [Seguro] Ningún registro de dinero dice «quién cobró»: el mensajero se deduce de la asignación vigente, que cambia al reasignar.

### 0.4 Huecos del cierre que siguen abiertos tras el #122
- [Seguro] Las facturas recibidas después de guardar el cierre del día tienen fecha de recepción de ese día; el cierre del día siguiente solo toma las recibidas el día siguiente. **Quedan fuera de todo cierre**, salvo que se rehaga el cierre del día con autorización.
- [Seguro] No hay forma de saber qué facturas «del día» formaban un cierre guardado: solo se conocen las de días anteriores.
- [Seguro] No se sabe cuánto entregó cada mensajero ni en qué medio.

### 0.5 Coordinación con otros trabajos
- [Seguro] **#130 (Retiro parcial de efectivo, en desarrollo):** registra el efectivo que **sale** de la caja durante el día y lo resta del esperado del cierre. El cierre conserva una sola diferencia total. Comparte la pantalla y los datos del cierre con este trabajo.
- [Seguro] Migraciones en `development`: llegan hasta la **031** (#122). La 032 la usa el #134 (2.12.2) y la 033 está reservada para el #130 (ADR 012). Ninguna de ellas contiene datos de cobros ni de recepción por mensajero.
- [Probable] **#136 (cuadre ciego y desglosado):** conteo ciego, efectivo por denominación, transferencias una por una y recepción por mensajero en ciego. Se apoya en los movimientos y en la recepción por mensajero que define esta spec.

## 1. Objetivo

Hoy el dinero de la caja solo se ve como totales sueltos: no se sabe qué facturas forman un cierre, cuánto entregó cada mensajero, cuándo cobró, qué pasó con un cobro sobre una factura ya pagada, con el dinero de los envíos ni con lo cobrado antes de una reasignación, y las facturas recibidas después de guardar el cierre del día quedan fuera de todo cierre. Esta funcionalidad registra **cada movimiento de dinero** con quién lo cobró, cuándo lo cobró, cuándo y quién lo recibió en caja, y construye cada cierre a partir de los movimientos **pendientes de cerrar**, de modo que ningún peso recibido quede sin cierre. Beneficiarios: el dueño y la administración (control y auditoría del dinero), el personal de caja (cuadra con cada mensajero) y los clientes (un cobro doble queda como saldo a su favor).

## 2. Actores y permisos

| Actor | Definición | Puede |
|---|---|---|
| Receptor de caja | Usuario interno activo que hoy recibe facturas en Asignación (P11) | Registrar la recepción de dinero de un mensajero y los cobros de cada factura y envío |
| Operador de cierre | Usuario interno activo con «Cierre de caja» (#122) | Ver los movimientos pendientes de cerrar, generar y guardar el cierre con su detalle, imprimir |
| Supervisor de cierre | Usuario interno activo con «Autorizar cierres de caja» (#122) | Autorizar diferencias al recibir dinero de un mensajero (P2), la anulación de un movimiento del mismo día (P12) y, según P3, la resolución de un saldo a favor |
| Administrador | Usuario interno activo con permiso de panel administrativo | Todo lo anterior; autorizar dentro de los plazos de RN-5 del #122 (1 a 31 días atrás) |
| Mensajero | Usuario Delivery | Nada nuevo en esta iteración (no registra cobros desde el celular; ver Fuera de alcance) |
| Sin acceso | Clientes (empresas), internos sin permiso, usuarios inactivos, llamadas sin sesión | Nada: ni ver ni registrar movimientos, tampoco llamando al servidor directamente |

- Se reutilizan sin cambios los permisos, el modal de autorización, la autorización propia, el bloqueo de 5 intentos y 15 minutos, la auditoría y los plazos del #122.

## 3. Reglas de negocio

- **RN-1 Movimiento de dinero.** Cada vez que entra dinero a la caja se registra un movimiento propio con: número único, tipo (RN-2), factura o envío al que corresponde, empresa, monto en RD$, medio (efectivo o transferencia), mensajero que lo cobró, fecha de cobro (RN-4), fecha y hora de recepción en caja, usuario que lo recibió, recepción por mensajero a la que pertenece (RN-6) y cierre en el que quedó incluido (vacío mientras esté pendiente de cerrar).
- **RN-2 Tipos de movimiento.** «Cobro de factura» (domicilio), «Cobro de envío» (RN-13), «Cobro sobre factura ya pagada» (genera saldo a favor, RN-10) y «Anulación de movimiento» (RN-3). Una factura cobrada en efectivo y transferencia tiene dos movimientos, uno por medio.
- **RN-3 Los movimientos no se modifican ni se borran.** Un movimiento erróneo se corrige con una anulación autorizada y con motivo (al menos 10 caracteres sin contar espacios al inicio y al final), y, si corresponde, con un movimiento nuevo correcto (P12). La anulación conserva el original y queda en la auditoría.
- **RN-4 Fecha de cobro.** Es el día en que el mensajero cobró al cliente. Se obtiene según P5. No puede ser posterior a la fecha de recepción ni anterior a la fecha de asignación de esa factura al mensajero que cobró. La fecha de cobro **no decide** en qué cierre entra el dinero (RN-7): sirve para saber cuántos días tuvo el mensajero el dinero.
- **RN-5 Fecha y hora de recepción.** Las pone el sistema en hora de República Dominicana en el momento de registrar la recepción (P9). El usuario no las escribe ni las cambia.
- **RN-6 Recepción por mensajero.** Cada vez que la caja recibe dinero de un mensajero se registra una recepción con: número único, mensajero, fecha y hora (RN-5), usuario que recibió, efectivo entregado, transferencia entregada, lista de facturas y envíos incluidos con su monto y medio, total esperado (suma de lo pendiente de esas facturas y envíos), diferencia (entregado − esperado) y, si hay diferencia, la observación y el autorizador (RN-12). La suma de los movimientos de una recepción es igual a lo entregado (diferencia 0.00), salvo la diferencia autorizada de RN-12.
- **RN-7 El cierre se construye con los movimientos pendientes de cerrar.** Al generar el cierre de una fecha, entran **todos** los movimientos VÁLIDOS recibidos hasta el momento de guardar el cierre que no estén incluidos en otro cierre VÁLIDO, incluidos los recibidos después de guardar el cierre del día anterior (P4). Cada movimiento queda incluido en **un solo** cierre VÁLIDO.
- **RN-8 Detalle completo del cierre.** Al guardar un cierre se guardan con él **todas** sus facturas y envíos y todos sus movimientos (no solo los de días anteriores). Los totales del cierre son exactamente la suma de su detalle (diferencia 0.00). Se mantienen el desglose «asignadas el día del cierre / de días anteriores» y las líneas por fecha de asignación del #122.
- **RN-9 Anular y rehacer conservan la regla de un movimiento, un cierre.** Si un cierre se anula sin reemplazo, sus movimientos vuelven a «pendientes de cerrar» y los toma el siguiente cierre que se guarde (o el rehecho de esa fecha). Si se rehace, el cierre nuevo toma los movimientos del anulado más los pendientes de cerrar en ese momento. El cierre anulado conserva su detalle original para consulta.
- **RN-10 Cobro sobre una factura ya pagada.** Si el mensajero cobró una factura cuyo pendiente es RD$ 0.00 (pagada por adelantado) o cobró más del pendiente, la recepción registra el monto real cobrado: lo que cubre el pendiente es «Cobro de factura» y el exceso es «Cobro sobre factura ya pagada». El exceso entra en el dinero esperado del cierre (está físicamente en la caja) y genera un **saldo a favor** del cliente (P7) por el mismo monto, en estado «Pendiente de resolver».
- **RN-11 Resolución del saldo a favor.** Un saldo a favor se resuelve según P3 (devolución en efectivo, por transferencia o aplicación a una compra futura), con quién lo decide, la fecha y hora, el usuario y el motivo. Una devolución en efectivo es una **salida** de dinero de la caja y se refleja en el cierre del día en que se entrega. Un saldo no se puede resolver dos veces ni por más de su monto.
- **RN-12 Diferencia al recibir de un mensajero.** Si lo que entrega un mensajero no es igual a lo esperado de las facturas y envíos que entrega, la recepción solo se guarda con observación obligatoria y, por encima de la tolerancia de P2, con la autorización indicada en P2. La diferencia queda registrada a nombre del mensajero.
- **RN-13 Envíos.** El dinero que se cobra por un envío (P6) se registra como «Cobro de envío» con su mensajero, medio y fechas, y entra en el cierre como los cobros de domicilio, en un bloque propio «Envíos».
- **RN-14 Reasignación.** Lo cobrado por un mensajero queda **siempre a su nombre**, aunque la factura se reasigne o se quite después. Reasignar o quitar una factura **nunca** pone en cero ni modifica sus movimientos. El nuevo mensajero solo puede cobrar lo que siga pendiente (total − pago adelantado − movimientos VÁLIDOS ya cobrados). Quitar o reasignar una factura ya recibida se rige por P8.
- **RN-15 Compatibilidad con el #122.** Se mantienen: un solo cierre VÁLIDO por fecha, rehacer/anular con autorización y motivo, plazos (RN-5 del #122), datos frescos (si cambian los movimientos pendientes entre generar y guardar, el guardado se rechaza con «Los datos cambiaron desde que generó el cierre; vuelva a generarlo»), auditoría y opciones de impresión.
- **RN-16 Compatibilidad con el #130.** El efectivo esperado del cierre = efectivo de los movimientos incluidos − retiros VÁLIDOS de la fecha − devoluciones en efectivo de saldos a favor de la fecha (RN-11). El efectivo disponible para un retiro se calcula con el efectivo de los movimientos pendientes de cerrar más los incluidos en el cierre del día.
- **RN-17 Auditoría.** Se registran en la auditoría del #122: recepción registrada, recepción con diferencia autorizada, movimiento anulado, saldo a favor resuelto, intento fallido, bloqueo y acceso denegado, con ejecutor, autorizador, fecha y hora, monto y motivo.
- **RN-18 Control en el servidor.** Todas las reglas de acceso, montos, fechas, tolerancia, saldo y reasignación se aplican en el servidor, no solo en pantalla.

## 4. Historias de usuario, criterios de aceptación y prioridad

### HU-1 Recibir el dinero de un mensajero — **Must**

Como receptor de caja, quiero registrar cuánto me entrega cada mensajero en efectivo y en transferencia, con la hora y las facturas que entrega, para saber en todo momento cuánto dinero entregó cada uno.

```gherkin
Escenario: Recepción cuadrada
  Dado el mensajero Juan con 5 facturas pendientes de recibir por RD$ 7,500.00 en total
  Cuando a las 08:40 del 13/12/2026 Stiven registra que Juan entrega RD$ 6,000.00 en efectivo y RD$ 1,500.00 por transferencia
    e indica el medio de cada factura
  Entonces se guarda la recepción N.º 1 de Juan con fecha 13/12/2026 y hora 08:40 puestas por el sistema
  Y registra: recibió Stiven, efectivo RD$ 6,000.00, transferencia RD$ 1,500.00, esperado RD$ 7,500.00, diferencia RD$ 0.00
  Y se crea un movimiento por cada factura y medio, a nombre de Juan
  Y la suma de los movimientos es RD$ 7,500.00 (diferencia 0.00 contra lo entregado)

Escenario: Fecha y hora no editables
  Dado el formulario de recepción
  Entonces la fecha y la hora se muestran y no se pueden cambiar
  Y el servidor ignora cualquier fecha u hora enviada desde el navegador

Escenario: Recepción masiva sin indicar el medio por factura (P10)
  Dado que Stiven usa «Recibir todas» para Juan con RD$ 6,000.00 en efectivo y RD$ 1,500.00 por transferencia
  Cuando guarda sin indicar el medio de cada factura
  Entonces la recepción guarda los totales reales por medio que entregó Juan
  Y el reparto por factura se marca como «repartido automáticamente»

Escenario: Varias entregas del mismo mensajero el mismo día
  Dado que Juan entregó a las 08:40 y vuelve a entregar a las 16:10
  Entonces existen dos recepciones distintas, cada una con su hora, sus facturas y sus montos

Escenario: Monto inválido
  Cuando el efectivo o la transferencia entregados son negativos, no numéricos o tienen más de 2 decimales
  Entonces no se guarda y se indica el dato inválido, también si se envía directamente al servidor
```

### HU-2 Diferencia al recibir de un mensajero — **Must** (umbral y aprobador según P2)

Como supervisor, quiero que una entrega que no cuadra quede registrada y aprobada, para saber qué mensajero debe o sobra dinero.

```gherkin
Escenario: Faltante dentro de la tolerancia
  Dado una tolerancia de RD$ X definida en P2
  Cuando Juan entrega RD$ X o menos por debajo de lo esperado
  Entonces la recepción se guarda con observación obligatoria y la diferencia queda a nombre de Juan

Escenario: Faltante por encima de la tolerancia
  Dado una entrega de Juan con un faltante mayor que la tolerancia de P2
  Cuando se intenta guardar sin la autorización indicada en P2
  Entonces no se guarda y se indica que la diferencia requiere autorización
  Cuando autoriza un usuario válido (RN-6 del #122) y la observación tiene al menos 10 caracteres
  Entonces se guarda y la auditoría registra ejecutor, autorizador, monto de la diferencia y observación

Escenario: Sobrante
  Dado una entrega de Juan mayor que lo esperado de sus facturas
  Cuando el exceso corresponde a facturas ya pagadas que Juan cobró igualmente
  Entonces se registra como «Cobro sobre factura ya pagada» (HU-5)
  Cuando el exceso no corresponde a ninguna factura
  Entonces se aplica la misma regla de diferencia que el faltante (observación y autorización según P2)

Escenario: Consulta de diferencias por mensajero
  Dado un rango de fechas
  Cuando un administrador consulta las diferencias por mensajero
  Entonces ve por mensajero: cantidad de recepciones, total entregado, total esperado y suma de diferencias
  Y la suma de diferencias coincide con la suma de las recepciones del rango (diferencia 0.00)
```

### HU-3 Fecha de cobro — **Must** (origen del dato según P5)

Como administrador, quiero saber en qué fecha cobró el mensajero cada factura, para detectar cuántos días retiene el dinero antes de entregarlo.

```gherkin
Escenario: Fecha de cobro registrada
  Dado la factura F-100 asignada a Juan el 11/12/2026 y recibida en caja el 13/12/2026
  Cuando se registra su cobro con fecha de cobro 12/12/2026
  Entonces el movimiento guarda: fecha de asignación 11/12/2026, fecha de cobro 12/12/2026 y fecha y hora de recepción 13/12/2026 08:40
  Y se muestra «Días con el mensajero: 1» (recepción − cobro)

Escenario: Fecha de cobro fuera de rango
  Cuando la fecha de cobro es posterior a la fecha de recepción o anterior a la fecha de asignación al mensajero que cobró
  Entonces no se guarda y se indica «La fecha de cobro debe estar entre la asignación y la recepción»

Escenario: La fecha de cobro no cambia el cierre
  Dado un movimiento cobrado el 12/12/2026 y recibido el 13/12/2026
  Entonces entra en el primer cierre que se guarde después de su recepción (RN-7), no en el del 12/12/2026

Escenario: Fecha de entrega del celular conservada
  Dado que el mensajero marcó «Entregada» en el celular el 12/12/2026
  Cuando la caja recibe la factura el 13/12/2026
  Entonces la fecha de entrega 12/12/2026 se conserva y no se sobrescribe con la fecha de recepción
```

### HU-4 El cierre se construye con los movimientos y guarda su detalle completo — **Must**

Como operador de cierre, quiero que el cierre muestre y guarde todas las facturas, envíos y movimientos que incluye, para poder reimprimirlo y auditarlo con su detalle.

```gherkin
Escenario: Detalle completo al guardar
  Dado 40 movimientos pendientes de cerrar: 30 cobros de factura, 6 cobros de envío y 4 cobros sobre facturas ya pagadas
  Cuando genero y guardo el cierre del 13/12/2026
  Entonces el cierre guarda las 40 líneas con factura o envío, mensajero, medio, monto, fecha de asignación, fecha de cobro y fecha y hora de recepción
  Y los totales del cierre son la suma exacta del detalle (diferencia 0.00 en cantidad, efectivo y transferencia)
  Y los 40 movimientos quedan marcados como incluidos en ese cierre

Escenario: Bloques del cierre
  Dado el mismo cierre
  Entonces la pantalla y el ticket muestran por separado: «Cobros de facturas», «Envíos», «Cobros sobre facturas ya pagadas (saldo a favor)», «Recibidas después del cierre anterior» (HU-6) y, del #130, «Retiros del día»
  Y siguen mostrando el desglose «asignadas el día del cierre / de días anteriores» con una línea por fecha de asignación (#122)

Escenario: Resumen por mensajero en el cierre
  Dado el mismo cierre
  Entonces muestra una línea por mensajero con efectivo, transferencia, total, cantidad de recepciones y diferencias registradas
  Y la suma de las líneas es igual al total del cierre (diferencia 0.00)

Escenario: Reimprimir con todas las facturas
  Dado un cierre guardado desde esta versión
  Cuando lo reimprimo con «Resumen con detalle de facturas»
  Entonces el ticket incluye todas sus facturas y envíos, no solo los de días anteriores
  Y la suma de la lista es igual al total del resumen (diferencia 0.00)

Escenario: Cierre anterior a esta versión (P1)
  Dado un cierre guardado antes de esta versión
  Cuando lo reimprimo con detalle
  Entonces se aplica lo decidido en P1 (por defecto: aviso de que el detalle completo no está disponible y opción de imprimir el resumen o el detalle de días anteriores si existe)

Escenario: Datos cambiaron entre generar y guardar
  Dado que generé el cierre y antes de guardarlo se registró otra recepción
  Cuando guardo
  Entonces se rechaza con «Los datos cambiaron desde que generó el cierre; vuelva a generarlo» y nada cambia
```

### HU-5 Cobro sobre una factura ya pagada — **Must**

Como receptor de caja, quiero registrar el dinero que el mensajero cobró por una factura ya pagada, para que ese dinero no desaparezca y quede como saldo a favor del cliente.

```gherkin
Escenario: Factura pagada por adelantado y cobrada igualmente
  Dado la factura F-200 de RD$ 1,800.00 pagada por adelantado (pendiente RD$ 0.00)
  Y Juan entrega RD$ 1,800.00 en efectivo diciendo que el cliente le pagó
  Cuando registro la recepción indicando el cobro de F-200
  Entonces se crea el movimiento «Cobro sobre factura ya pagada» de RD$ 1,800.00 a nombre de Juan
  Y se crea un saldo a favor de RD$ 1,800.00 para el cliente de F-200 en estado «Pendiente de resolver»
  Y el efectivo esperado del cierre incluye esos RD$ 1,800.00

Escenario: Cobro mayor que el pendiente
  Dado la factura F-201 de RD$ 2,000.00 con RD$ 500.00 pagados por adelantado (pendiente RD$ 1,500.00)
  Cuando Juan entrega RD$ 2,000.00 por F-201
  Entonces se crean «Cobro de factura» por RD$ 1,500.00 y «Cobro sobre factura ya pagada» por RD$ 500.00
  Y un saldo a favor de RD$ 500.00

Escenario: Factura ya cobrada por otro mensajero
  Dado la factura F-202 cobrada por Ana (movimiento VÁLIDO de RD$ 1,000.00) y reasignada a Juan
  Cuando Juan también entrega RD$ 1,000.00 por F-202
  Entonces se registra como «Cobro sobre factura ya pagada» a nombre de Juan y genera saldo a favor de RD$ 1,000.00
  Y el cobro de Ana no cambia

Escenario: Lista de saldos a favor
  Dado saldos a favor pendientes y resueltos
  Cuando un usuario con «Cierre de caja» abre la lista
  Entonces ve por saldo: factura, cliente, empresa, monto, mensajero que cobró, fecha de cobro, estado y, si está resuelto, cómo, cuándo y quién
  Y el total pendiente suma solo los «Pendiente de resolver»
```

### HU-6 Facturas recibidas después de guardar el cierre del día — **Must** (comportamiento según P4)

Como dueño, quiero que ninguna factura recibida quede fuera de todo cierre, para que el dinero recibido siempre aparezca en algún cierre.

```gherkin
Escenario: Recibidas después del cierre pasan al siguiente (recomendación de P4)
  Dado el cierre VÁLIDO N.º 1240 del 12/12/2026 guardado a las 18:05
  Y a las 18:30 del 12/12/2026 se reciben 3 facturas por RD$ 4,500.00
  Cuando se genera el cierre del 13/12/2026
  Entonces incluye esas 3 facturas en el bloque «Recibidas después del cierre anterior: 3 facturas · RD$ 4,500.00 (recibidas el 12/12/2026 después del cierre N.º 1240)»
  Y al guardarlo, quedan incluidas en el cierre del 13/12/2026 y en ningún otro

Escenario: Aviso en la pantalla del día cerrado
  Dado el mismo caso
  Cuando se genera de nuevo el cierre del 12/12/2026
  Entonces se ve «3 facturas recibidas después del cierre · RD$ 4,500.00 · pasarán al próximo cierre»

Escenario: Rehacer el día igualmente (#122)
  Dado el mismo caso y que el 13/12/2026 aún no tiene cierre
  Cuando se rehace el cierre del 12/12/2026 con autorización
  Entonces el cierre nuevo del 12/12/2026 incluye las 3 facturas y el del 13/12/2026 ya no las toma

Escenario: Un movimiento nunca queda en dos cierres VÁLIDOS
  Dado cualquier secuencia de guardar, rehacer y anular cierres
  Entonces cada movimiento VÁLIDO está en 0 o 1 cierre VÁLIDO, nunca en 2

Escenario: Anulación sin reemplazo devuelve los movimientos
  Dado el cierre VÁLIDO N.º 1241 con 40 movimientos
  Cuando se anula sin reemplazo con autorización
  Entonces esos 40 movimientos vuelven a «pendientes de cerrar» y los toma el siguiente cierre que se guarde
  Y el N.º 1241 anulado conserva su detalle original para consulta

Escenario: Ninguna factura recibida sin cierre
  Dado un día cualquiera desde la puesta en marcha
  Cuando se guarda el cierre del día siguiente
  Entonces no queda ningún movimiento recibido antes del cierre guardado del día anterior sin cierre VÁLIDO
```

### HU-7 Reasignar una factura sin perder lo cobrado — **Must**

Como supervisor, quiero que lo cobrado quede a nombre de quien lo cobró aunque la factura se reasigne, para saber siempre qué mensajero tiene o entregó el dinero.

```gherkin
Escenario: Reasignar una factura con cobro parcial
  Dado la factura F-300 de RD$ 3,000.00 sin pago adelantado, con un movimiento VÁLIDO de RD$ 1,000.00 cobrado por Ana
  Cuando se reasigna de Ana a Juan
  Entonces el movimiento de RD$ 1,000.00 sigue a nombre de Ana y con su monto
  Y el pendiente de F-300 para Juan es RD$ 2,000.00
  Y la recepción de Juan por F-300 solo admite RD$ 2,000.00 como «Cobro de factura» (el exceso sería saldo a favor, HU-5)

Escenario: Quitar una factura nunca pone en cero lo cobrado
  Dado una factura con movimientos VÁLIDOS
  Cuando se quita al mensajero desde Asignación
  Entonces sus movimientos no cambian (monto, mensajero y fechas idénticos antes y después)

Escenario: Factura ya recibida (P8)
  Dado una factura RECIBIDA
  Cuando se intenta quitar o reasignar
  Entonces se aplica lo decidido en P8 (recomendación: se rechaza y se indica anular el movimiento con autorización)

Escenario: Historial de asignaciones de la factura
  Dado F-300 asignada a Ana y luego a Juan
  Cuando se consulta su trazabilidad (HU-9)
  Entonces se ven ambas asignaciones con sus fechas y quién cobró qué
```

### HU-8 Cobro de envíos — **Should** (monto y medio según P6)

Como operador de cierre, quiero que el dinero cobrado por los envíos quede registrado y entre en el cierre, para que no haya dinero de envíos sin rastro.

```gherkin
Escenario: Recepción de un envío con cobro
  Dado el envío E-50 asignado a Pedro con un monto a cobrar definido según P6
  Cuando la caja recibe a Pedro con el cobro de E-50 en efectivo
  Entonces se crea el movimiento «Cobro de envío» a nombre de Pedro con medio, fecha de cobro y fecha y hora de recepción
  Y el envío aparece en el bloque «Envíos» del siguiente cierre

Escenario: Envío sin cobro
  Dado un envío cuyo monto a cobrar es RD$ 0.00
  Cuando se recibe
  Entonces no se crea movimiento de dinero y el cierre no cambia

Escenario: Recepción masiva de envíos
  Dado varios envíos de Pedro con cobro
  Cuando se reciben juntos
  Entonces se aplican las reglas de HU-1 y HU-2 (totales por medio, esperado y diferencia)
```

### HU-9 Trazabilidad por factura y por mensajero — **Should**

Como administrador, quiero ver el recorrido del dinero de una factura y el dinero de un mensajero en un rango, para responder reclamos sin buscar papeles.

```gherkin
Escenario: Por factura
  Dado la factura F-300
  Cuando consulto su trazabilidad
  Entonces veo en orden cronológico: asignaciones, entrega marcada en el celular, cada movimiento (tipo, monto, medio, mensajero, fecha de cobro, recepción y usuario), anulaciones, saldo a favor y el cierre en el que quedó cada movimiento

Escenario: Por mensajero
  Dado el mensajero Juan y el rango 01/12/2026 a 13/12/2026
  Cuando consulto su dinero
  Entonces veo por recepción: fecha y hora, efectivo, transferencia, esperado, diferencia y quién recibió
  Y el total de efectivo y transferencia del rango coincide con la suma de sus movimientos VÁLIDOS (diferencia 0.00)
```

### HU-10 Corregir un movimiento erróneo — **Must** (alcance según P12)

Como supervisor, quiero anular un movimiento registrado por error con autorización y motivo, para corregirlo sin borrar el rastro.

```gherkin
Escenario: Anular un movimiento pendiente de cerrar
  Dado un movimiento VÁLIDO no incluido en ningún cierre
  Cuando se anula con motivo de al menos 10 caracteres y autorización válida
  Entonces pasa a ANULADO, no se borra, sale de los pendientes de cerrar y la auditoría lo registra
  Y la recepción a la que pertenece muestra la anulación y su diferencia recalculada

Escenario: Movimiento incluido en un cierre VÁLIDO
  Dado un movimiento incluido en el cierre VÁLIDO N.º 1241
  Cuando se intenta anular
  Entonces solo está disponible «Anular movimiento y rehacer el cierre», con una sola autorización y los plazos del #122
  Y si cualquier parte falla, no se guarda nada

Escenario: Motivo insuficiente o sin autorización
  Cuando el motivo tiene menos de 10 caracteres o la autorización no es válida
  Entonces no se anula y nada cambia
```

### HU-11 Resolver un saldo a favor — **Should** (opciones y responsable según P3)

Como administrador, quiero registrar cómo se resolvió cada saldo a favor, para que el dinero de un cobro duplicado vuelva al cliente y quede constancia.

```gherkin
Escenario: Devolución en efectivo
  Dado un saldo a favor «Pendiente de resolver» de RD$ 1,800.00
  Cuando el responsable de P3 registra «Devolución en efectivo» con autorización y motivo
  Entonces el saldo pasa a «Resuelto · devolución en efectivo» con fecha, hora y usuario
  Y el efectivo esperado del cierre de ese día se reduce en RD$ 1,800.00 (RN-16)

Escenario: Resolución doble
  Dado un saldo ya resuelto
  Cuando se intenta resolver de nuevo
  Entonces se rechaza y nada cambia

Escenario: Monto distinto del saldo
  Cuando se intenta resolver por un monto distinto del saldo pendiente
  Entonces se rechaza (salvo que P3 admita resoluciones parciales)
```

### HU-12 Cierres y cobros anteriores a la puesta en marcha — **Must** (según P1)

Como dueño, quiero saber qué pasa con los cierres y cobros anteriores, para no alterar datos históricos sin decidirlo.

```gherkin
Escenario: Recomendación de P1 (solo desde la puesta en marcha)
  Dado la versión con esta funcionalidad instalada
  Entonces ningún cierre existente cambia de montos, estado ni detalle (diferencia 0 antes y después)
  Y los cierres anteriores muestran «Detalle completo no disponible: cierre anterior a la trazabilidad del dinero»
  Y las facturas RECIBIDAS antes de la puesta en marcha no generan movimientos ni entran en cierres nuevos

Escenario: Corte de la puesta en marcha
  Dado facturas recibidas el día de la instalación antes y después de instalar
  Entonces las recibidas antes se rigen por el cierre por fecha de recepción del #125
  Y las recibidas después generan movimientos y se rigen por esta spec
  Y ninguna factura entra en dos cierres VÁLIDOS ni queda fuera de ambos
```

### HU-13 Acceso restringido — **Must**

```gherkin
Escenario: Sin permiso
  Dado un mensajero, un cliente, un interno sin permiso, un usuario inactivo o una llamada sin sesión
  Cuando intenta ver o registrar recepciones, movimientos, saldos a favor o la trazabilidad, también llamando al servidor directamente
  Entonces el 100 % de las llamadas se rechazan con acceso denegado y queda registrado el intento
```

### HU-14 Notas de versión — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Dado que la entrega cambia algo visible
  Entonces las novedades explican en lenguaje sencillo, con «Dónde:», la recepción de dinero por mensajero, la fecha de cobro, el detalle completo del cierre, las facturas recibidas después del cierre, los saldos a favor, la reasignación sin pérdida de cobros y el cobro de envíos
  Y el aviso se limita a usuarios Internos
```

## 5. Fuera de alcance

- **Para el #136 (cuadre ciego y desglosado):** conteo ciego del cierre (contar sin ver el esperado), conteo del efectivo por denominación, registro y verificación de las transferencias **una por una** (referencia, banco, comprobante) y recepción por mensajero **en ciego**. Esta spec registra la recepción por mensajero **con el esperado visible** y los totales por medio; el #136 cambia cómo se cuenta, no qué se guarda.
- **Para el #130 (retiro parcial de efectivo):** el dinero que **sale** de la caja durante el día (retiros, comprobante, tope del disponible). Esta spec solo añade las devoluciones de saldo a favor como salida (RN-11) y ajusta el cálculo del disponible (RN-16), sin cambiar las reglas del #130.
- Registro de cobros por el mensajero desde el celular (al entregar). La fecha de entrega del celular se conserva si existe (HU-3), pero el cobro lo registra la caja.
- Fondo de caja inicial (decidido fuera por el dueño en el #130).
- Conciliación con el banco de las transferencias.
- Cambios en la liquidación a las empresas (comercios) por los saldos a favor, salvo lo que decida P7.
- Reconstruir movimientos de facturas recibidas antes de la puesta en marcha, salvo lo que decida P1.
- Cambiar los permisos, plazos, bloqueo por intentos o auditoría del #122.
- Avisos por correo, WhatsApp o push.
- Varios cierres VÁLIDOS por fecha (se mantiene la regla del #122).

## 6. Métricas de éxito

- 0 movimientos recibidos desde la puesta en marcha sin cierre VÁLIDO 24 horas después de guardado el cierre del día siguiente (consulta de solo lectura).
- 0 movimientos VÁLIDOS incluidos en más de un cierre VÁLIDO.
- 100 % de los cierres guardados desde esta versión con detalle completo, y totales del cierre = suma del detalle (cantidad, efectivo y transferencia; diferencia 0.00), igual en pantalla, ticket, Historial y Conciliación.
- 100 % de los movimientos con mensajero que cobró, medio, monto > 0.00, fecha de cobro, fecha y hora de recepción del sistema y usuario que recibió.
- 100 % de las recepciones por mensajero con efectivo y transferencia entregados, hora y receptor; 100 % de las recepciones con diferencia tienen observación y, por encima de la tolerancia de P2, autorizador.
- 0 movimientos modificados, puestos en cero o borrados por reasignar o quitar una factura (prueba: reasignar 10 facturas con cobro y comparar antes y después, diferencia 0.00).
- 100 % de los cobros sobre facturas ya pagadas generan un saldo a favor del mismo monto (diferencia 0.00).
- 0 saldos a favor resueltos dos veces o por más de su monto.
- 100 % de los envíos con monto a cobrar (P6) recibidos desde la puesta en marcha tienen su movimiento y entran en un cierre.
- 0 cierres anteriores a la puesta en marcha con cambios de monto o estado por esta versión (si P1 = solo desde la puesta en marcha).
- 100 % de las llamadas sin permiso rechazadas (al menos 1 usuario de cada tipo y todas las acciones).

## 7. Relación con issues

- **#122 (entregado, 2.12.0):** dejó un cierre VÁLIDO por fecha, rehacer/anular con autorización, auditoría y la lista guardada solo de las facturas de días anteriores, con el espacio y la opción de impresión «detalle completo» reservados para el #124. Esta spec completa ese detalle y define cómo se comportan el detalle de un cierre ANULADO y de su reemplazo (RN-9).
- **#125 (entregado, 2.11.11):** cambió el cierre de fecha de asignación a fecha de recepción. Esta spec pasa a construir el cierre con los movimientos pendientes de cerrar, que resuelve las recepciones posteriores al cierre del día (HU-6).
- **#116 (entregado, 2.11.9):** cobrar solo lo pendiente. Se mantiene para el «Cobro de factura»; lo cobrado de más deja de rechazarse cuando corresponde a un cobro sobre factura ya pagada (HU-5).
- **#130 (en desarrollo):** salidas de efectivo. Comparte la pantalla y el ticket del cierre (bloque «Retiros del día»). Ver RN-16.
- **#136 (pendiente):** cuadre ciego y desglosado sobre los movimientos y recepciones de esta spec. Ver Fuera de alcance.

## 8. Decisiones del dueño (pendientes)

- **P1 Cierres y cobros anteriores.** ¿Se completan con estos datos los cierres anteriores o solo aplica desde la puesta en marcha?
  - (a) Solo desde la puesta en marcha; los anteriores quedan como están, sin detalle completo.
  - (b) Reconstruir de forma aproximada los últimos 31 días a partir de las facturas (sin hora, sin receptor, con el reparto en cascada actual), marcados como «reconstruidos».
  - (c) Reconstruir todo el histórico.
  - **Recomendación: (a).** Hoy no existen la hora, el receptor, la fecha de cobro ni lo cobrado antes de una reasignación; una reconstrucción inventaría datos. Es coherente con la P18 del #122.
- **P2 Tolerancia y aprobación de diferencias al recibir de un mensajero.**
  - (a) Tolerancia RD$ 0.00: toda diferencia requiere observación y autorización de un supervisor (mismo día) o administrador (días anteriores), como el faltante del #122.
  - (b) Tolerancia fija (el dueño indica el monto, por ejemplo RD$ 50.00): por debajo solo observación; por encima, supervisor.
  - (c) Dos tramos: hasta un monto, supervisor; por encima de otro monto, solo administrador.
  - **Recomendación: (a)**, por coherencia con el faltante autorizado del #122 y porque no hay datos de diferencias habituales para fijar un monto. Revisable con las métricas de HU-2 a 30 días.
- **P3 Cómo se resuelve un cobro duplicado (saldo a favor) y quién lo decide.**
  - (a) Solo devolución en efectivo en caja, autorizada por supervisor.
  - (b) Devolución en efectivo o por transferencia, autorizada por administrador.
  - (c) Devolución (efectivo o transferencia) o aplicación como saldo para una compra futura, autorizada por administrador.
  - **Recomendación: (b)**, con resolución total (sin parciales) y motivo obligatorio. Pendiente que el dueño indique si las transferencias de devolución salen de la caja o de la cuenta del negocio.
- **P4 Facturas recibidas después de guardar el cierre del día.**
  - (a) Entran automáticamente en el cierre del día siguiente, señaladas como «recibidas después del cierre anterior»; rehacer el día sigue disponible con autorización.
  - (b) Obligar a rehacer el cierre del día (el siguiente no las toma).
  - (c) Bloquear recepciones de una fecha que ya tiene cierre VÁLIDO.
  - **Recomendación: (a).** Ninguna factura queda fuera de todo cierre, no exige autorización cada vez y es lo que pide el comentario de prioridad del issue.
- **P5 De dónde sale la fecha de cobro.**
  - (a) La fecha en que el mensajero marcó «Entregada» en el celular; si no la marcó, la caja la indica al recibir, con la fecha de asignación como valor inicial.
  - (b) Siempre la indica la caja al recibir.
  - (c) Se asume igual a la fecha de asignación.
  - **Recomendación: (a).** Aprovecha el dato cuando existe y lo completa cuando no; (c) no detecta retención del dinero.
- **P6 Qué dinero se cobra en un envío.** Hoy un envío no tiene ningún campo de cobro.
  - (a) El costo del envío (campo «Envío») que paga quien envía.
  - (b) El total del envío (contra entrega).
  - (c) Un monto que la caja escribe al recibir.
  - **Recomendación:** que el dueño indique el caso real; sin esa información no se puede fijar el monto esperado. Mientras tanto HU-8 queda en Should.
- **P7 De quién es el saldo a favor.**
  - (a) Del cliente final (destinatario) de la factura.
  - (b) De la empresa (comercio) que envió la factura, y se refleja en su liquidación.
  - **Recomendación: (a)**, registrado contra la factura, sin tocar la liquidación de la empresa hasta que el dueño decida otra cosa.
- **P8 Quitar o reasignar una factura ya RECIBIDA.** Hoy «Quitar» no comprueba el estado y borra lo cobrado.
  - (a) Prohibirlo; la corrección se hace anulando el movimiento con autorización (HU-10).
  - (b) Permitirlo solo con autorización de supervisor y motivo, sin tocar los movimientos.
  - **Recomendación: (a).**
- **P9 Fecha y hora de recepción.** Hoy la fecha de recepción la pone el navegador del usuario y no hay hora.
  - (a) Las pone el servidor en hora de República Dominicana.
  - (b) Se mantiene la del navegador.
  - **Recomendación: (a)**, igual que el día del cierre del #122.
- **P10 Recepción masiva y medio de cada factura.** Hoy «Recibir todas» reparte el efectivo y la transferencia en cascada.
  - (a) Se guardan los totales reales por medio de la entrega y el reparto por factura se marca «repartido automáticamente».
  - (b) Obligar a indicar el medio de cada factura en la recepción masiva.
  - **Recomendación: (a)**: el total por mensajero y medio es exacto, y el detalle por transferencia queda para el #136.
- **P11 Quién registra la recepción de dinero de un mensajero.**
  - (a) Los mismos usuarios que hoy reciben facturas en Asignación, sin permiso nuevo.
  - (b) Solo usuarios con «Cierre de caja».
  - (c) Un permiso nuevo «Recibir dinero de mensajeros».
  - **Recomendación: (b)**: el dinero recibido es el que cuadra el cierre y así se reutiliza un permiso existente (hoy Stiven, Kelvin y GeboArt).
- **P12 Corrección de movimientos.** ¿Anular un movimiento requiere la misma autorización y plazos que un cierre (supervisor el mismo día, administrador hasta 31 días)?
  - (a) Sí, mismas reglas que el #122.
  - (b) Solo administrador, siempre.
  - **Recomendación: (a).**
- **P13 Facturas pagadas por adelantado sin cobro.** Hoy entran en el cierre con cobrado RD$ 0.00.
  - (a) Siguen apareciendo en el detalle del cierre con RD$ 0.00, sin movimiento de dinero.
  - (b) No aparecen en el cierre porque no mueven dinero.
  - **Recomendación: (a)**: el cajero ve todas las facturas recibidas y la cantidad de facturas del cierre no cambia respecto de hoy.
- **P14 Rehacer un día después de que el siguiente tomó sus recepciones tardías.** Si el 13/12 ya tomó las recibidas tarde el 12/12 y luego se rehace el 12/12:
  - (a) El rehecho del 12/12 no las toma (siguen en el 13/12).
  - (b) Se exige rehacer también el 13/12.
  - **Recomendación: (a)**: cumple «un movimiento, un cierre» sin encadenar rehechos.

### Pendiente de confirmar
- [Probable] Reasignar una factura en Asignación equivale hoy a «Quitar» y «Asignar»; no se encontró una acción de reasignación separada. Confirmar con el equipo de desarrollo en el ADR.
- [Especulando] La transferencia que entrega un mensajero se hizo a la cuenta del negocio antes de la recepción; la caja solo la declara. Si no es así, afecta al #136 y a P3.
- [Probable] El cálculo del efectivo disponible del #130 (RN-16) puede requerir un ajuste en su ADR si el #130 se publica antes que esta funcionalidad.

Spec lista para aprobación del dueño.
