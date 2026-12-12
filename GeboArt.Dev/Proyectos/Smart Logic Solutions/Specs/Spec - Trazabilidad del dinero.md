---
tipo: spec
proyecto: Smart Logic Solutions
feature: trazabilidad-del-dinero
estado: APROBADA
fecha: 2026-12-12
aprobada: 2026-12-12
solicitado-por: dueño (issue #124)
issue: 124
tags: [Smart Logic Solutions, spec]
---

# Spec - Trazabilidad del dinero

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue base: **#124** (Caja: trazabilidad del dinero: detalle del cierre, cobros por mensajero y fecha de cobro) · Depende de: [[Specs/Spec - Modificar cierre de caja con autorizacion]] (#122, entregado en 2.12.0) · Convive con: [[Specs/Spec - Retiro parcial de efectivo]] (#130, en desarrollo) · Base para: #136 (cuadre ciego y desglosado) · Antecedentes: [[Fixes/Fix - Cierre de caja por fecha de recepcion]] (#125), [[Fixes/Fix - Cobro pago parcial y cierre de caja]] (#116)

Estado: **APROBADA** por el dueño el 12/12/2026, con las decisiones P1 a P15 incorporadas (sección 8). No quedan preguntas abiertas.

Pedido del dueño (texto del issue, resumido): hoy el sistema no guarda el detalle del cierre, cuánto entregó cada mensajero (efectivo y transferencia, y a qué hora), la fecha de cobro, el cobro sobre órdenes ya pagadas, el dinero de los envíos ni lo cobrado antes de reasignar una orden. Propuesta: **registrar cada movimiento de dinero como un dato propio y construir el cierre a partir de esos movimientos.**

## Términos

- **Comercio (empresa):** quien contrata a SLS. SLS hace de intermediario entre el comercio y el cliente final.
- **Cliente final:** quien recibe la orden.
- **Pago adelantado o pago parcial:** lo que el cliente final pagó antes de la entrega (normalmente por transferencia al comercio, al que le manda el voucher). Es un monto **a favor del cliente final**: al entregar solo se le cobra el resto (pendiente = total − pago adelantado).
- **Anticipo:** saldo a favor de la **empresa (comercio)** en la liquidación (ya existe, ADR 004). Esta spec no lo modifica.

## 0. Contexto actual (lo que ya existe)

Verificado en el código de `development` (v2.12.1, solo lectura) el 12/12/2026, más lo que indicó el dueño.

### 0.1 Modelo de negocio y liquidación (decisiones P6 y P15 del dueño, verificadas en el código)
- **Caso A, orden de domicilio ya pagada:** el cliente final pagó por transferencia al comercio y el mensajero no cobra nada. En la liquidación, la empresa le paga a SLS el costo de envío reportado.
  - [Seguro] La liquidación de domicilio calcula por orden «total − envío − pago adelantado» (con «descontar envío» activo). En una orden pagada (pago = total) da «− envío», es decir, la empresa le debe el envío a SLS.
- **Caso B, orden de domicilio sin pagar o con pago parcial:** el cliente final paga el pendiente al recibir, en efectivo o por transferencia; el mensajero entrega lo recolectado al volver a la oficina; SLS se descuenta el costo de envío informado a la empresa y le transfiere el resto.
  - [Seguro] La misma fórmula da «total − pago adelantado − envío», que es lo que SLS le transfiere a la empresa.
  - [Seguro] El módulo del mensajero muestra, por cada orden asignada, el monto a cobrar al cliente (total − pago adelantado).
  - [Seguro] La liquidación se calcula con el total y el pago adelantado de la orden, no con el efectivo y la transferencia registrados en la recepción.
- **Cobro sobre una orden ya pagada (P3):** en la práctica no ocurre. El cliente paga en el momento de la entrega, en efectivo o por transferencia, y si paga antes le manda el voucher a la empresa. No hay devoluciones. [Seguro] La recepción solo admite cobrar exactamente el pendiente (#116), y eso se mantiene.
- **Envío nacional (P15):** el cliente final le paga al comercio antes del envío y SLS no recibe ese dinero.
  - [Seguro] La recepción de un envío nacional solo lo marca «E. TERMINAL». La ficha del envío no tiene pago adelantado, efectivo ni transferencia, así que **no hay movimiento de dinero**.
  - [Seguro] Al crear la liquidación hay dos parámetros independientes: «descontar envío de domicilio» y «descontar envío nacional». Si se omite alguno, toma el valor del parámetro general «descontar envío», por compatibilidad con la versión anterior de la aplicación.
  - [Seguro] El monto que SLS le entrega a la empresa se calcula así:
    - total a entregar = recolectado de domicilio (total − pago adelantado) − envíos de domicilio (si «descontar envío de domicilio» está activo) − suma de los envíos nacionales (si «descontar envío nacional» está activo);
    - con «descontar envío nacional» activo, SLS cobra a la empresa el envío de la terminal restándolo de lo que le entrega;
    - con el parámetro inactivo, ese envío no se cobra en esa liquidación.
  - [Seguro] El total de un envío nacional **no se suma** al dinero que SLS le entrega a la empresa: en el cálculo del resumen solo cuentan su cantidad y su costo de envío. La liquidación no paga dinero de envíos nacionales que SLS no recibió.
  - [Probable] El listado detallado muestra, por cada envío nacional, «total − envío» (o el total si no se descuenta), pero solo como información de la línea; no entra en el total a entregar.

### 0.2 Qué guarda hoy el cierre (lo que dejó el #122)
- [Seguro] El cierre guarda:
  - los totales;
  - lo contado (efectivo y transferencias) y la diferencia;
  - las observaciones y quién lo guardó;
  - el estado VÁLIDO o ANULADO y el enlace de reemplazo;
  - el motivo y el autorizador;
  - los subtotales de las órdenes «de días anteriores».
- [Seguro] El #122 creó una lista de órdenes por cierre, pero **solo guarda las de días anteriores** (asignadas antes de la fecha del cierre). Las asignadas el mismo día no se guardan; ese espacio quedó reservado para el #124.
- [Seguro] La impresión «con todas las facturas del cierre» existe como opción reservada y hoy responde «La impresión con todas las facturas del cierre todavía no está disponible».
- [Seguro] El cierre solo incluye órdenes de **domicilio** en estado RECIBIDA. Los envíos nacionales no entran en ningún cierre (es coherente con P15: no traen dinero).
- [Seguro] Desde la 2.12.0 hay un solo cierre VÁLIDO por fecha, y rehacer y anular requieren autorización.

### 0.3 Las tres fechas
- [Seguro] **Fecha de asignación:** el día en que la orden se le da al mensajero. Hasta la 2.11.10 el cierre filtraba por esta fecha, y las órdenes asignadas el día D y recibidas el D+1 no entraban en ningún cierre.
- [Seguro] **Fecha de recepción:** el día en que la caja registra la orden y su dinero. Desde la 2.11.11 (#125) el cierre de un día toma las órdenes **recibidas** ese día. Es una fecha sin hora y la pone el navegador del usuario.
- [Seguro] **Fecha de cobro:** no existe. La fecha en que el mensajero marca «Entregada» en el celular se sobrescribe con la de recepción cuando la caja recibe la orden.

### 0.4 Órdenes recibidas después de guardar el cierre del día (P4: ya existe)
- Según el dueño (12/12/2026), **ya está programado** que las órdenes recibidas después de guardar el cierre del día pasen al cierre siguiente. Es un comportamiento vigente que esta spec **mantiene**; no es una funcionalidad nueva.
- [Seguro] En el código de `development` v2.12.1, el cierre de un día toma solo las órdenes con fecha de recepción igual a la fecha del cierre, y la vía para incluir las tardías es rehacer el cierre del día con autorización (#122).
- [Probable] El paso al día siguiente está en la rama remota `feat/124-trazabilidad-dinero`, que no se pudo revisar. **El ADR debe confirmar dónde está programado** antes de construir sobre él.

### 0.5 Cómo se registra hoy el cobro
- [Seguro] El efectivo y la transferencia se guardan **en la propia orden** (un valor de cada uno), no como movimientos. Si cambian, se pierde el valor anterior.
- [Seguro] Recepción individual: lo cobrado tiene que ser exactamente el pendiente (#116).
- **«Recibir todas» (descrito por el dueño, P10):**
  - Cuando el mensajero llega a la oficina, el personal interno pulsa «Recibir todas» para recibir de una vez todas las órdenes asignadas a ese mensajero.
  - El medio de pago lo decide el cliente final al recibir. El mensajero informa cuánto del total cobró por transferencia (por ejemplo, de RD$ 10,000.00 en 10 órdenes, RD$ 5,000.00 por transferencia).
  - El personal escribe ese monto de transferencia y el resto se toma como efectivo.
  - [Seguro] El sistema exige que efectivo + transferencia sea exactamente el pendiente de las órdenes del rango, y reparte los montos en cascada entre las órdenes (primero efectivo, luego transferencia). El reparto por orden no indica cómo pagó cada cliente.
- [Seguro] La recepción no registra quién la hizo, a qué hora ni cuánto entregó el mensajero en conjunto.

### 0.6 Devolución y reasignación de órdenes (ya funciona así y no cambia)
- [Seguro] El mensajero, desde su perfil, solicita **devolver** la orden (entrega el paquete a SLS) con motivo y fotos. Solo puede hacerlo si la orden sigue «Asignada», es decir, si no se entregó al cliente.
- [Seguro] SLS acepta o rechaza la devolución. Si la acepta:
  - la orden queda **sin asignar**, igual que con «Quitar» en Asignación (se borra la asignación y se ponen en cero el efectivo y la transferencia registrados);
  - la administración la vuelve a asignar a otro mensajero.
- [Seguro] En este flujo **no se pierde ningún cobro registrado**: el dinero solo se registra cuando la caja recibe la orden, y la devolución solo se admite en órdenes que no se entregaron.
- Conclusión sobre el punto 6 del issue («al reasignar se pone a cero lo cobrado»): con el flujo real no se pierde dinero registrado, así que **queda fuera de alcance** (sección 5). La regla general RN-3 garantiza que ningún movimiento ya registrado se borre por ninguna acción, sin cambiar «Quitar» ni la devolución.

### 0.7 Coordinación con otros trabajos
- [Seguro] **#130 (Retiro parcial de efectivo, en desarrollo):** registra el efectivo que **sale** de la caja y lo resta del esperado del cierre.
- [Seguro] Las migraciones de `development` llegan hasta la **031** (#122). La 032 es del #134 y la 033 está reservada para el #130. Ninguna contiene cobros ni recepciones por mensajero.
- [Probable] **#136 (cuadre ciego y desglosado):** se apoya en los movimientos y en la recepción por mensajero de esta spec.

## 1. Objetivo

Hoy el dinero de la caja solo se ve como totales sueltos: no se sabe qué órdenes forman un cierre, cuánto entregó cada mensajero ni cuándo cobró.

Esta funcionalidad:
- registra **cada movimiento de dinero**, con quién lo cobró, cuándo lo cobró y cuándo y quién lo recibió en caja;
- registra cada entrega de dinero de un mensajero;
- construye cada cierre a partir de esos movimientos, con su **detalle completo**.

Beneficiarios: el dueño y la administración (control y auditoría del dinero) y el personal de caja (cuadra con cada mensajero).

## 2. Actores y permisos

| Actor | Definición | Puede |
|---|---|---|
| Receptor de caja | Usuario interno activo con «Cierre de caja» (P11; hoy Stiven, Kelvin y GeboArt) | Registrar la recepción de dinero de un mensajero y los cobros de cada orden |
| Operador de cierre | Usuario interno activo con «Cierre de caja» (#122) | Ver los movimientos pendientes de cerrar, generar y guardar el cierre con su detalle, imprimir |
| Supervisor de cierre | Usuario interno activo con «Autorizar cierres de caja» (#122) | Autorizar diferencias al recibir dinero de un mensajero (P2) y la anulación de un movimiento del mismo día (P12) |
| Administrador | Usuario interno activo con permiso de panel administrativo | Todo lo anterior; autorizar de 1 a 31 días atrás (RN-5 del #122) |
| Mensajero | Usuario Delivery | Nada nuevo (sigue viendo en su módulo lo que debe cobrar por orden) |
| Sin acceso | Clientes (empresas), internos sin permiso, usuarios inactivos, llamadas sin sesión | Nada: ni ver ni registrar movimientos, tampoco llamando al servidor directamente |

- Se reutilizan sin cambios los permisos, el modal de autorización, la autorización propia, el bloqueo de 5 intentos y 15 minutos, la auditoría y los plazos del #122.

## 3. Reglas de negocio

- **RN-1 Movimiento de dinero.** Cada vez que entra dinero a la caja se registra un movimiento con:
  - número único;
  - orden y empresa;
  - monto en RD$ y medio (efectivo o transferencia);
  - mensajero que lo cobró y fecha de cobro (RN-4);
  - fecha y hora de recepción (RN-5) y usuario que lo recibió;
  - recepción por mensajero a la que pertenece (RN-6);
  - cierre en el que quedó incluido (vacío mientras esté pendiente de cerrar).
- **RN-2 Qué genera movimientos.**
  - Solo el cobro del pendiente de una orden de domicilio del Caso B («Cobro de orden»). Una orden cobrada en efectivo y transferencia tiene un movimiento por cada medio.
  - Una orden del Caso A, sin cobro, no genera movimiento. La recepción de un envío nacional tampoco (P15).
  - Se mantiene la regla del #116: lo cobrado por una orden es exactamente su pendiente.
- **RN-3 Los movimientos no se modifican ni se borran por ninguna acción**, tampoco por «Quitar», una devolución o una reasignación. Un movimiento erróneo se corrige anulándolo con autorización y motivo y, si hace falta, registrando uno nuevo (RN-14).
- **RN-4 Fecha de cobro (P5).**
  - Es la fecha en que el mensajero marcó «Entregada» en el celular. Si no la marcó, la indica la caja al recibir, con la fecha de asignación como valor inicial.
  - No puede ser posterior a la fecha de recepción ni anterior a la fecha de asignación al mensajero que cobró.
  - No decide en qué cierre entra el dinero.
  - La fecha de entrega del celular ya no se sobrescribe al recibir.
- **RN-5 Fecha y hora de recepción (P9).** Las pone el sistema, en hora de República Dominicana, al registrar la recepción. El usuario no las escribe ni las cambia.
- **RN-6 Recepción por mensajero.** Cada entrega de dinero de un mensajero se registra con:
  - número único, mensajero, fecha y hora (RN-5) y usuario que recibió;
  - efectivo entregado y transferencia entregada;
  - órdenes incluidas, con su monto y medio;
  - total esperado (suma de los pendientes de esas órdenes);
  - diferencia (entregado − esperado) y, si la hay, observación y autorizador (RN-10).

  La suma de los movimientos de una recepción es igual al total esperado de sus órdenes.
- **RN-7 «Recibir todas» (P10).** El personal escribe la transferencia que informa el mensajero y el resto del pendiente se toma como efectivo, como hoy. Se guardan los totales reales por medio de pago de esa entrega, y el reparto por orden se marca «repartido automáticamente».
- **RN-8 El cierre se construye con los movimientos.** El cierre incluye los movimientos VÁLIDOS pendientes de cerrar según el criterio vigente (sección 0.4). Cada movimiento queda incluido en **un solo** cierre VÁLIDO.
- **RN-9 Detalle completo del cierre.**
  - Al guardar un cierre se guardan con él **todas** sus órdenes y todos sus movimientos.
  - Los totales del cierre son exactamente la suma de su detalle (diferencia 0.00).
  - Las órdenes del Caso A recibidas sin cobro aparecen en el detalle con RD$ 0.00 (P13).
  - Se mantienen el desglose «asignadas el día del cierre / de días anteriores» y las líneas por fecha de asignación del #122.
- **RN-10 Diferencia al recibir de un mensajero (P2).** Tolerancia RD$ 0.00: cualquier diferencia entre lo entregado y lo esperado exige una observación de al menos 10 caracteres y la autorización de un supervisor (mismo día) o de un administrador (días anteriores), con las reglas del #122. La diferencia queda registrada a nombre del mensajero.
- **RN-11 Anular un cierre.** Si un cierre se anula sin reemplazo, sus movimientos vuelven a «pendientes de cerrar» y los toma el siguiente cierre que se guarde. El cierre anulado conserva su detalle original para consulta.
- **RN-12 Rehacer no toca cierres posteriores (P14).** Un cierre rehecho **no puede tomar ni soltar** movimientos que ya estén en un cierre VÁLIDO de una fecha posterior. Solo toma sus propios movimientos y los pendientes de cerrar que no estén en ningún cierre VÁLIDO.
- **RN-13 Compatibilidad con el #122.** Se mantienen:
  - un solo cierre VÁLIDO por fecha;
  - rehacer y anular con autorización y motivo;
  - los plazos;
  - el control de datos frescos («Los datos cambiaron desde que generó el cierre; vuelva a generarlo»);
  - la auditoría y las opciones de impresión.
- **RN-14 Corrección de movimientos (P12).**
  - Anular un movimiento exige un motivo de al menos 10 caracteres y autorización, con las mismas reglas y plazos del #122 (supervisor el mismo día; administrador de 1 a 31 días atrás).
  - Si el movimiento está en un cierre VÁLIDO, solo se anula junto con el rehecho de ese cierre, respetando RN-12.
- **RN-15 Compatibilidad con el #130.**
  - Efectivo esperado del cierre = efectivo de los movimientos incluidos − retiros VÁLIDOS de la fecha.
  - El efectivo disponible para un retiro se calcula con el efectivo recibido en caja según los movimientos.
- **RN-16 Auditoría.** Se registran en la auditoría del #122, con ejecutor, autorizador, fecha y hora, monto y motivo:
  - recepción registrada;
  - recepción con diferencia autorizada;
  - movimiento anulado;
  - intento fallido, bloqueo y acceso denegado.
- **RN-17 Control en el servidor.** Todas las reglas de acceso, montos, fechas, diferencias y cierre se aplican en el servidor, no solo en pantalla.
- **RN-18 Coherencia con la liquidación.** Esta spec no cambia la liquidación. Para cada orden del Caso B recibida, la suma de sus movimientos VÁLIDOS es igual a su pendiente (total − pago adelantado), que es la base que usa la liquidación.
- **RN-19 Corte de la puesta en marcha (P1).** Los cierres guardados antes de esta versión quedan como están, sin cambios de monto, estado ni detalle. Las órdenes recibidas antes de la puesta en marcha no generan movimientos. Lo nuevo aplica desde la puesta en marcha.

## 4. Historias de usuario, criterios de aceptación y prioridad

### HU-1 Recibir el dinero de un mensajero — **Must**

Como receptor de caja, quiero registrar cuánto me entrega cada mensajero en efectivo y en transferencia, con la hora y las órdenes que entrega, para saber en todo momento cuánto dinero entregó cada uno.

```gherkin
Escenario: «Recibir todas» cuadrada (P10)
  Dado el mensajero Juan con 10 órdenes del Caso B asignadas, con RD$ 10,000.00 de pendiente total
  Y Juan informa que RD$ 5,000.00 los cobró por transferencia
  Cuando a las 08:40 del 13/12/2026 Stiven pulsa «Recibir todas», escribe RD$ 5,000.00 de transferencia y guarda
  Entonces se toma RD$ 5,000.00 como efectivo (el resto)
  Y se guarda la recepción N.º 1 de Juan con fecha 13/12/2026 y hora 08:40 puestas por el sistema
  Y registra: recibió Stiven, efectivo RD$ 5,000.00, transferencia RD$ 5,000.00, esperado RD$ 10,000.00, diferencia RD$ 0.00
  Y se crea un movimiento «Cobro de orden» por cada orden y medio, a nombre de Juan, con el reparto marcado «repartido automáticamente»
  Y la suma de los movimientos es RD$ 10,000.00 (diferencia 0.00)

Escenario: Recepción individual con medio indicado
  Dado la orden F-110 de Juan con pendiente RD$ 1,500.00
  Cuando Stiven la recibe indicando RD$ 1,000.00 en efectivo y RD$ 500.00 por transferencia
  Entonces se crean dos movimientos «Cobro de orden» a nombre de Juan, uno por medio, sin la marca «repartido automáticamente»

Escenario: Orden del Caso A en la misma entrega
  Dado que Juan también entrega una orden ya pagada (pendiente RD$ 0.00)
  Cuando se recibe
  Entonces la orden queda RECIBIDA sin movimiento de dinero y aparece en el detalle del cierre con RD$ 0.00

Escenario: Fecha y hora no editables (P9)
  Dado el formulario de recepción
  Entonces la fecha y la hora se muestran y no se pueden cambiar
  Y el servidor ignora cualquier fecha u hora enviada desde el navegador

Escenario: Varias entregas del mismo mensajero el mismo día
  Dado que Juan entregó a las 08:40 y vuelve a entregar a las 16:10
  Entonces existen dos recepciones distintas, cada una con su hora, sus órdenes y sus montos

Escenario: Sin permiso «Cierre de caja» (P11)
  Dado un usuario interno sin «Cierre de caja» ni panel administrativo
  Cuando intenta registrar una recepción, en pantalla o llamando al servidor
  Entonces se rechaza con acceso denegado

Escenario: Monto inválido
  Cuando la transferencia o el efectivo son negativos, no numéricos, tienen más de 2 decimales o la transferencia supera el pendiente total
  Entonces no se guarda y se indica el dato inválido, también si se envía directamente al servidor
```

### HU-2 Diferencia al recibir de un mensajero — **Must** (P2: tolerancia RD$ 0.00)

Como supervisor, quiero que toda entrega que no cuadre quede explicada y autorizada, para saber a qué mensajero le falta o le sobra dinero.

```gherkin
Escenario: Faltante de cualquier monto
  Dado una entrega de Juan de RD$ 1.00 o más por debajo de lo esperado
  Cuando se intenta guardar sin observación o sin autorización
  Entonces no se guarda y se indica que la diferencia requiere observación y autorización
  Cuando autoriza un supervisor (mismo día) o un administrador (días anteriores) y la observación tiene al menos 10 caracteres
  Entonces se guarda y la auditoría registra ejecutor, autorizador, monto de la diferencia y observación

Escenario: Sobrante
  Dado una entrega de Juan mayor que lo esperado de sus órdenes
  Entonces se aplica la misma regla: observación y autorización

Escenario: Stiven no se autoriza a sí mismo
  Dado Stiven sin «Autorizar cierres de caja»
  Cuando registra una recepción con diferencia y se autoriza con su propia contraseña
  Entonces ve «Autorización no válida» y no se guarda nada

Escenario: Consulta de diferencias por mensajero
  Dado un rango de fechas
  Cuando un administrador consulta las diferencias por mensajero
  Entonces ve por mensajero: cantidad de recepciones, total entregado, total esperado y suma de diferencias
  Y la suma de diferencias coincide con la suma de las recepciones del rango (diferencia 0.00)
```

### HU-3 Fecha de cobro — **Must** (P5)

Como administrador, quiero saber en qué fecha cobró el mensajero cada orden, para detectar cuántos días retiene el dinero antes de entregarlo.

```gherkin
Escenario: Fecha tomada del celular
  Dado la orden F-100 asignada a Juan el 11/12/2026, marcada «Entregada» en el celular el 12/12/2026 y recibida en caja el 13/12/2026
  Cuando se registra su cobro
  Entonces la fecha de cobro es 12/12/2026 sin que la caja la escriba
  Y se muestra «Días con el mensajero: 1»
  Y la fecha de entrega 12/12/2026 no se sobrescribe con la de recepción

Escenario: Sin entrega marcada en el celular
  Dado la orden F-101 asignada el 11/12/2026 sin entrega marcada
  Cuando la caja la recibe
  Entonces la fecha de cobro trae 11/12/2026 como valor inicial y la caja puede cambiarla

Escenario: Fecha de cobro fuera de rango
  Cuando la fecha de cobro es posterior a la fecha de recepción o anterior a la fecha de asignación al mensajero que cobró
  Entonces no se guarda y se indica «La fecha de cobro debe estar entre la asignación y la recepción»

Escenario: La fecha de cobro no cambia el cierre
  Dado un movimiento cobrado el 12/12/2026 y recibido el 13/12/2026
  Entonces el cierre en el que entra no depende de la fecha de cobro (RN-8)
```

### HU-4 El cierre se construye con los movimientos y guarda su detalle completo — **Must**

Como operador de cierre, quiero que el cierre muestre y guarde todas las órdenes y movimientos que incluye, para poder reimprimirlo y auditarlo con su detalle.

```gherkin
Escenario: Detalle completo al guardar
  Dado 40 órdenes recibidas pendientes de cerrar: 34 con «Cobro de orden» y 6 del Caso A sin cobro
  Cuando genero y guardo el cierre del 13/12/2026
  Entonces el cierre guarda las 40 órdenes y todos sus movimientos, con orden, mensajero, medio, monto, fecha de asignación, fecha de cobro y fecha y hora de recepción
  Y las 6 del Caso A aparecen con RD$ 0.00 (P13)
  Y los totales del cierre son la suma exacta del detalle (diferencia 0.00 en cantidad, efectivo y transferencia)
  Y los movimientos quedan marcados como incluidos en ese cierre

Escenario: Bloques del cierre
  Dado el mismo cierre
  Entonces la pantalla y el ticket muestran por separado «Cobros de órdenes», «Órdenes ya pagadas sin cobro» y, del #130, «Retiros del día»
  Y siguen mostrando el desglose «asignadas el día del cierre / de días anteriores» con una línea por fecha de asignación (#122)

Escenario: Resumen por mensajero en el cierre
  Dado el mismo cierre
  Entonces muestra una línea por mensajero con efectivo, transferencia, total, cantidad de recepciones y diferencias registradas
  Y la suma de las líneas es igual al total del cierre (diferencia 0.00)

Escenario: Reimprimir con todas las órdenes
  Dado un cierre guardado desde esta versión
  Cuando lo reimprimo con «Resumen con detalle de facturas»
  Entonces el ticket incluye todas sus órdenes, no solo las de días anteriores
  Y la suma de la lista es igual al total del resumen (diferencia 0.00)

Escenario: Cierre anterior a esta versión (P1)
  Dado un cierre guardado antes de esta versión
  Cuando lo reimprimo con detalle
  Entonces se avisa «Detalle completo no disponible: cierre anterior a la trazabilidad del dinero»
  Y se ofrece imprimir el resumen, o el detalle de días anteriores si ese cierre lo tiene guardado (#122)

Escenario: Datos cambiaron entre generar y guardar
  Dado que generé el cierre y antes de guardarlo se registró otra recepción
  Cuando guardo
  Entonces se rechaza con «Los datos cambiaron desde que generó el cierre; vuelva a generarlo» y nada cambia

Escenario: Un movimiento nunca queda en dos cierres VÁLIDOS
  Dado cualquier secuencia de guardar, rehacer y anular cierres
  Entonces cada movimiento VÁLIDO está en 0 o 1 cierre VÁLIDO, nunca en 2
```

### HU-5 Rehacer y anular respetan los cierres posteriores — **Must** (P14)

Como dueño, quiero que rehacer o anular un cierre no altere los cierres posteriores ya guardados, para no romper cierres existentes.

```gherkin
Escenario: Rehacer un día con un cierre posterior guardado
  Dado el cierre VÁLIDO del 12/12/2026 y el cierre VÁLIDO del 13/12/2026, que incluye 3 órdenes recibidas el 12/12/2026 después del cierre de ese día
  Cuando se rehace el cierre del 12/12/2026 con autorización
  Entonces el cierre nuevo del 12/12/2026 no incluye esas 3 órdenes
  Y el cierre del 13/12/2026 no cambia (mismas órdenes, montos y estado)

Escenario: Rehacer sin cierre posterior
  Dado el cierre VÁLIDO del 12/12/2026 y órdenes recibidas después de él que no están en ningún cierre VÁLIDO
  Cuando se rehace el cierre del 12/12/2026
  Entonces el cierre nuevo puede incluirlas

Escenario: Rehacer no suelta movimientos ajenos
  Dado cualquier rehecho
  Entonces ningún movimiento incluido en un cierre VÁLIDO de fecha posterior cambia de cierre

Escenario: Anulación sin reemplazo devuelve solo sus movimientos
  Dado el cierre VÁLIDO N.º 1241 con 40 movimientos
  Cuando se anula sin reemplazo con autorización
  Entonces esos 40 movimientos vuelven a «pendientes de cerrar» y los toma el siguiente cierre que se guarde
  Y el N.º 1241 anulado conserva su detalle original para consulta
  Y los cierres posteriores no cambian
```

### HU-6 Trazabilidad por orden y por mensajero — **Should**

Como administrador, quiero ver el recorrido del dinero de una orden y el dinero de un mensajero en un rango de fechas, para responder reclamos sin buscar papeles.

```gherkin
Escenario: Por orden
  Dado la orden F-300
  Cuando consulto su trazabilidad
  Entonces veo en orden cronológico: asignaciones y devoluciones, la entrega marcada en el celular, cada movimiento (monto, medio, mensajero, fecha de cobro, recepción y usuario), las anulaciones y el cierre en el que quedó cada movimiento

Escenario: Por mensajero
  Dado el mensajero Juan y el rango 01/12/2026 a 13/12/2026
  Cuando consulto su dinero
  Entonces veo por recepción: fecha y hora, efectivo, transferencia, esperado, diferencia y quién recibió
  Y el total de efectivo y transferencia del rango coincide con la suma de sus movimientos VÁLIDOS (diferencia 0.00)
```

### HU-7 Corregir un movimiento erróneo — **Must** (P12)

Como supervisor, quiero anular un movimiento registrado por error con autorización y motivo, para corregirlo sin borrar el rastro.

```gherkin
Escenario: Anular un movimiento pendiente de cerrar
  Dado un movimiento VÁLIDO del día no incluido en ningún cierre
  Cuando se anula con motivo de al menos 10 caracteres y autorización de un supervisor o administrador
  Entonces pasa a ANULADO, no se borra, sale de los pendientes de cerrar y la auditoría lo registra
  Y la recepción a la que pertenece muestra la anulación y su diferencia recalculada

Escenario: Movimiento de un día anterior
  Dado un movimiento de 1 a 31 días atrás
  Entonces solo lo autoriza un administrador; con más de 31 días no se anula

Escenario: Movimiento incluido en un cierre VÁLIDO
  Dado un movimiento incluido en el cierre VÁLIDO N.º 1241
  Cuando se intenta anular
  Entonces solo está disponible «Anular movimiento y rehacer el cierre», con una sola autorización y respetando RN-12
  Y si cualquier parte falla, no se guarda nada

Escenario: Motivo insuficiente o sin autorización
  Cuando el motivo tiene menos de 10 caracteres o la autorización no es válida
  Entonces no se anula y nada cambia
```

### HU-8 Cierres anteriores a la puesta en marcha — **Must** (P1)

Como dueño, quiero que los cierres guardados antes de esta versión queden como están y que lo nuevo aplique desde la puesta en marcha, para no alterar datos históricos.

```gherkin
Escenario: Los cierres viejos quedan como están
  Dado la versión con esta funcionalidad instalada
  Entonces ningún cierre existente cambia de montos, estado ni detalle (diferencia 0 antes y después)
  Y los cierres anteriores muestran «Detalle completo no disponible: cierre anterior a la trazabilidad del dinero»
  Y las órdenes recibidas antes de la puesta en marcha no generan movimientos

Escenario: Corte de la puesta en marcha
  Dado órdenes recibidas el día de la instalación antes y después de instalar
  Entonces las recibidas antes se rigen por el criterio vigente sin movimientos
  Y las recibidas después generan movimientos
  Y ninguna orden entra en dos cierres VÁLIDOS ni queda fuera de todo cierre
```

### HU-9 Acceso restringido — **Must**

```gherkin
Escenario: Sin permiso
  Dado un mensajero, un cliente, un interno sin permiso, un usuario inactivo o una llamada sin sesión
  Cuando intenta ver o registrar recepciones, movimientos o la trazabilidad, también llamando al servidor directamente
  Entonces el 100 % de las llamadas se rechazan con acceso denegado y queda registrado el intento
```

### HU-10 Notas de versión — **Must** (regla del proyecto)

```gherkin
Escenario: Novedades
  Dado que la entrega cambia algo visible
  Entonces las novedades explican en lenguaje sencillo, con «Dónde:», la recepción de dinero por mensajero, la fecha de cobro y el detalle completo del cierre
  Y el aviso se limita a usuarios Internos
```

## 5. Fuera de alcance

- **Para el #136 (cuadre ciego y desglosado):**
  - conteo ciego del cierre;
  - efectivo por denominación;
  - registro y verificación de las transferencias **una por una** (referencia, banco, comprobante);
  - recepción por mensajero **en ciego**.

  Esta spec registra la recepción por mensajero con el esperado visible y los totales por medio.
- **Para el #130 (retiro parcial de efectivo):** el dinero que sale de la caja durante el día. Esta spec solo ajusta el cálculo del esperado y del disponible (RN-15).
- **Punto 4 del issue (cobro sobre una orden ya pagada / saldo a favor del cliente):** por decisión del dueño (P3), en la práctica no ocurre. El cliente paga en el momento de la entrega, en efectivo o por transferencia, y si paga antes le manda el voucher a la empresa. No hay devoluciones. Se mantiene la regla del #116: lo cobrado es exactamente el pendiente.
- **Punto 5 del issue (el cobro de envíos no deja rastro de dinero):** por decisión del dueño (P15), en los envíos nacionales el cliente final le paga al comercio antes del envío y SLS no recibe ese dinero. La recepción de un envío nacional no genera movimiento de dinero. El costo del envío de la terminal se resuelve en la liquidación con el parámetro «descontar envío nacional» (sección 0.1), que no cambia.
- **Punto 6 del issue (poner a cero lo cobrado al reasignar):** con el flujo real (sección 0.6), la devolución solo se admite en órdenes no entregadas y el dinero solo se registra al recibir en caja, así que no se pierde ningún cobro registrado.
- **Paso de las órdenes recibidas después del cierre al cierre siguiente:** ya existe según el dueño (P4, sección 0.4) y se mantiene sin cambios.
- **«Quitar», devolución y reasignación de órdenes (P8):** se quedan como están; ninguna regla de esta spec las restringe.
- Devoluciones de dinero al cliente final.
- Cambios en la liquidación a las empresas, en sus parámetros de descuento de envío y en el anticipo.
- Registro de cobros por el mensajero desde el celular (solo se conserva la fecha de entrega que ya marca).
- Fondo de caja inicial (decidido fuera en el #130).
- Conciliación con el banco de las transferencias.
- Reconstruir movimientos o detalle de cierres y órdenes anteriores a la puesta en marcha (P1).
- Cambiar los permisos, plazos, bloqueo por intentos o auditoría del #122.
- Avisos por correo, WhatsApp o push.

## 6. Métricas de éxito

- 0 movimientos VÁLIDOS incluidos en más de un cierre VÁLIDO.
- 0 cierres posteriores modificados por un rehecho. Prueba: rehacer un día que tiene un cierre posterior guardado; el cierre posterior queda idéntico (diferencia 0.00).
- 100 % de los cierres guardados desde esta versión con detalle completo, y totales del cierre = suma del detalle (cantidad, efectivo y transferencia; diferencia 0.00), igual en pantalla, ticket, Historial y Conciliación.
- 100 % de los movimientos con mensajero que cobró, medio, monto > 0.00, fecha de cobro, fecha y hora de recepción del sistema y usuario que recibió.
- 100 % de las recepciones por mensajero con efectivo y transferencia entregados, hora y receptor.
- 100 % de las recepciones con diferencia distinta de 0.00 con observación y autorizador.
- 100 % de las recepciones con «Recibir todas» con efectivo = pendiente total − transferencia informada (diferencia 0.00) y reparto marcado «repartido automáticamente».
- 100 % de las órdenes del Caso B recibidas desde la puesta en marcha con suma de movimientos VÁLIDOS = pendiente (diferencia 0.00).
- 0 movimientos de dinero creados por la recepción de envíos nacionales.
- 0 cierres anteriores a la puesta en marcha con cambios de monto, estado o detalle (comparación antes y después de instalar, diferencia 0).
- 0 movimientos borrados o modificados por «Quitar», devolución o reasignación.
- 100 % de las llamadas sin permiso rechazadas (al menos 1 usuario de cada tipo y todas las acciones).

## 7. Relación con issues

- **#122 (entregado, 2.12.0):** dejó un cierre VÁLIDO por fecha, rehacer y anular con autorización, la auditoría y la lista guardada solo de las órdenes de días anteriores. Esta spec completa ese detalle y define cómo se comportan el detalle de un cierre ANULADO y el de su reemplazo (RN-11, RN-12).
- **#125 (entregado, 2.11.11):** cierre por fecha de recepción. Se mantiene el criterio vigente (sección 0.4).
- **#116 (entregado, 2.11.9):** cobrar solo lo pendiente. Se mantiene sin cambios (RN-2).
- **#130 (en desarrollo):** salidas de efectivo. Ver RN-15.
- **#136 (pendiente):** cuadre ciego y desglosado sobre los movimientos y recepciones de esta spec.

## 8. Decisiones del dueño (12/12/2026)

- **P1 Cierres anteriores:** opción (a). Los cierres anteriores quedan como están y lo nuevo aplica desde la puesta en marcha (RN-19, HU-8).
- **P2 Tolerancia:** opción (a). Tolerancia RD$ 0.00; toda diferencia requiere observación y autorización (RN-10, HU-2).
- **P3 Cobro sobre orden ya pagada:** en la práctica no ocurre. El cliente paga en el momento de la entrega, en efectivo o por transferencia, y si paga antes le manda el voucher a la empresa. No hay devoluciones. El punto 4 del issue queda fuera de alcance (sección 5).
- **P4 Recibidas después del cierre:** ya está programado. Pasa a Contexto actual como comportamiento vigente (sección 0.4).
- **P5 Fecha de cobro:** opción (a). Se toma la fecha de «Entregada» del celular; si no existe, la indica la caja con la fecha de asignación como valor inicial (RN-4, HU-3).
- **P6 Modelo de negocio:** Caso A (orden de domicilio pagada al comercio; la empresa paga a SLS el envío en la liquidación) y Caso B (el cliente final paga el pendiente al mensajero; SLS descuenta el envío y transfiere el resto) (sección 0.1).
- **P7 Terminología:** el anticipo es saldo a favor de la **empresa**; el pago parcial es un monto a favor del **cliente final** (Términos).
- **P8 Quitar y reasignar:** fuera de alcance; se quedan como están (secciones 0.6 y 5).
- **P9 Fecha y hora de recepción:** opción (a). Las pone el servidor en hora de República Dominicana (RN-5).
- **P10 «Recibir todas» (confirmada):** el personal pulsa «Recibir todas» cuando el mensajero llega a la oficina, escribe la transferencia que informa el mensajero y el resto se toma como efectivo. Opción (a): se guardan los totales reales por medio de pago y el reparto por orden se marca «repartido automáticamente» (sección 0.5, RN-7, HU-1).
- **P11 Quién recibe el dinero:** opción (b). Usuarios con «Cierre de caja» (sección 2).
- **P12 Corrección de movimientos:** opción (a). Mismas autorizaciones y plazos que el #122 (RN-14, HU-7).
- **P13 Órdenes pagadas sin cobro:** opción (a). Aparecen en el detalle del cierre con RD$ 0.00 (RN-9).
- **P14 Rehacer y cierres posteriores:** el cierre rehecho no puede tomar ni soltar órdenes que ya estén en un cierre posterior (RN-12, HU-5).
- **P15 Envíos nacionales:** caso (c). El cliente final le paga al comercio antes del envío y SLS no recibe ese dinero. El parámetro «descontar envío nacional» de la liquidación cubre el cobro del envío de la terminal a la empresa (sección 0.1). El punto 5 del issue queda fuera de alcance y la recepción de envíos nacionales no genera movimientos. Verificado en el código: la liquidación no paga a la empresa dinero de envíos nacionales que SLS no recibió, por lo que no hace falta un issue aparte.
- **Reasignación:** el flujo real (el mensajero devuelve la orden desde su perfil, SLS la acepta, la orden queda sin asignar y la administración la reasigna) ya funciona y se describe en la sección 0.6. El punto 6 del issue queda fuera de alcance.

### Pendiente de confirmar en el ADR (sin decisión del dueño)
- [Probable] El paso de las órdenes recibidas después del cierre al día siguiente (P4) está en la rama `feat/124-trazabilidad-dinero`, no en `development`.
- [Probable] El «total recolectado» del módulo del mensajero se calcula con el pendiente (total − pago adelantado), como la lista de órdenes asignadas; el listado de entregas muestra el total de la orden.
- [Probable] Con «Recibir todas», el efectivo es el resto del pendiente y la recepción cuadra por construcción. La regla de diferencia (RN-10) aplica cuando lo que el mensajero entrega físicamente no coincide con lo esperado. El ADR y la UX deben definir cómo se registra en pantalla esa diferencia.
- [Probable] Si el #130 se publica antes que esta funcionalidad, el cálculo del efectivo disponible (RN-15) puede requerir un ajuste en su ADR.

Spec aprobada por el dueño el 12/12/2026; lista para el ADR.
