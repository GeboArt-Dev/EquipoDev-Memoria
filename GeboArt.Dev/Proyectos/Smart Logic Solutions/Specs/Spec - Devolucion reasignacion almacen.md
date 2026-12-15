---
tags: [SLS, spec]
tipo: spec
proyecto: Smart Logic Solutions
issue: 202
fecha: 2026-12-14
estado: APROBADA
aprobacion: "APROBADA por el dueño el 14/12/2026 con P-01 a P-13 resueltas; P-01 y P-02 sustituidas el 14/12/2026 (sin traspasos entre mensajeros)"
autor: product-owner
---

# Spec - Devolución, reasignación y recepción en almacén (issue #202)

> **Estado: APROBADA (14/12/2026).** El dueño resolvió las 13 preguntas abiertas (sección 7) y sus respuestas están incorporadas en las historias y criterios. Ver el registro de cambios (sección 8).

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Relacionadas: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Anexo O4 resultados produccion|ADR 005 - Anexo O4]] (§9, devoluciones y Facturas API) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 014 - Rediseno mensajes de coordinacion v3|ADR 014]] (la devolución reinicia la coordinación del bot) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Trazabilidad del dinero|Spec - Trazabilidad del dinero]] (recepción de dinero por mensajero)

**Diagnóstico:** la devolución es una solicitud aparte (`DELIVERY_DEVOLUCION`) que ni "Quitar", ni "Asignar", ni la asignación masiva leen ni cierran. Al reasignar una orden con la devolución sin gestionar, la devolución queda abierta para siempre a nombre del mensajero anterior, y el sistema no sabe dónde está el paquete físico.

Taxonomía: `[Seguro]` verificado en el issue o en el código · `[Probable]` deducción con alta confianza · `[Especulando]` hipótesis no contrastada.

## 0. Hechos de partida

| # | Hecho | Certeza |
|---|---|---|
| H1 | El mensajero pide la devolución desde su portal (/Delivery/Home) con uno de los dos motivos permitidos ("CLIENTE NO RESPONDE" o "CLIENTE NO QUIERE EL PRODUCTO") y al menos una foto. Queda **Por revisar** y la orden sigue asignada a él | [Seguro] `sp_Mensajero_Devolver` |
| H2 | Hoy **Aceptar** quita la asignación y devuelve la orden a **PENDIENTE** (sin mensajero), sin registrar que el paquete llegó al almacén. **Rechazar** exige nota y deja la orden con el mismo mensajero | [Seguro] `sp_Factura_Delivery_Devolucion_Revisar` |
| H3 | **Aceptar** exige que la orden siga asignada al mismo mensajero: tras reasignar, falla ("ya no está asignada a ese mensajero"). **Rechazar** dice "sigue asignada al mensajero" aunque ya no lo esté | [Seguro] |
| H4 | Reasignar en Asignación es **Quitar** (borra la asignación y deja la orden PENDIENTE) más **Asignar** a otro mensajero. Ninguno de los dos mira si hay una devolución abierta. La asignación masiva solo exige que la orden esté PENDIENTE | [Seguro] `sp_Factura_Funciones_Asignacion`, `sp_Factura_Delivery_Envios_Asignacion_Masiva` |
| H5 | "Devoluciones por revisar" lista toda devolución Por revisar sin mirar a quién está asignada hoy la orden, y muestra al mensajero que la pidió | [Seguro] `sp_Factura_Delivery_Devoluciones` |
| H6 | Si el nuevo mensajero entrega la orden en su portal, la devolución del anterior no se cancela: solo se cancela si entrega el mismo mensajero | [Seguro] según el issue (`sp_Mensajero_Entregar`) |
| H7 | Los contadores de devoluciones por revisar (del panel y de la ruta del mensajero), la alerta del bot y el Historial de la orden cuentan esas devoluciones huérfanas | [Seguro] según el issue |
| H8 | La recepción de dinero de la oficina acepta órdenes ASIGNADA y E. CLIENTE. Una devolución aceptada que siga a nombre del mensajero podría cobrarse si no se excluye | [Probable] (migración 008 y Spec - Trazabilidad del dinero) |
| H9 | El 08/12/2026 `DELIVERY_DEVOLUCION` estaba vacía en producción (el portal del mensajero no se usaba); en development había 3 aceptadas. No se sabe cuántas devoluciones hay hoy | [Seguro] para el 08/12 · [Especulando] para hoy |
| H10 | Solo las órdenes **Delivery** tienen devolución desde el portal del mensajero; los envíos nacionales no | [Seguro] (`TIPO = 'DELIVERY'`) |

## 1. Objetivo

Que la devolución siga al paquete físico. Cada orden devuelta tiene un estado claro: con el mensajero (pendiente de almacén), en el almacén o devuelta al comercio. Todo paquete devuelto, sea cual sea el motivo, vuelve al almacén antes de cualquier otra decisión. Mientras la devolución esté sin cerrar, la orden no se puede quitar, reasignar ni entregar. Benefician:
- el personal interno de despacho y almacén, que sabe dónde está cada paquete;
- el administrador, que tiene contadores que cuadran;
- el comercio, que tiene constancia de la devolución.

## 2. Modelo de estados (vocabulario de negocio)

### 2.1 Estados de la devolución

| Estado | Significado | Abierta | Quién la mueve |
|---|---|---|---|
| **Por revisar** | El mensajero pidió devolver; el paquete está con él | Sí | Mensajero (la crea) |
| **Rechazada** | El personal rechazó la devolución; el mensajero reintenta la entrega | No | Interno |
| **Pendiente de almacén** | Devolución aceptada; el paquete sigue con el mensajero, que debe llevarlo al almacén | Sí | Interno (Aceptar) |
| **En almacén** | El almacén recibió el paquete | No | Interno (Recibir en almacén) |
| **Devuelta al comercio** | El paquete se entregó a la tienda | No (final) | Interno |
| **Cancelada** | Un mensajero entregó la orden al cliente mientras estaba Por revisar | No | Sistema |
| **Reasignada** | Solo para corregir datos existentes (órdenes reasignadas antes de esta versión) | No | Corrección de datos |

Una **devolución abierta** es la que está Por revisar o Pendiente de almacén. Es la condición que bloquea Quitar, Asignar y la asignación masiva.

### 2.2 Estados nuevos de la orden (P-13)

| Estado de la orden | Cuándo | Se puede asignar |
|---|---|---|
| **EN ALMACÉN** | Tras "Recibir en almacén" | Sí (individual y masiva), igual que PENDIENTE |
| **DEVUELTA AL COMERCIO** | Tras "Devolver al comercio" | No (final) |

Mientras la devolución está Por revisar o Pendiente de almacén, la orden sigue ASIGNADA al mensajero que tiene el paquete.

### 2.3 Único camino de una devolución aceptada (P-01, P-02)

**Pendiente de almacén → En almacén → (Asignar a otro mensajero | Devolver al comercio).**

- No existen traspasos de paquetes entre mensajeros, con o sin devolución.
- Mientras la devolución esté **Pendiente de almacén**, nadie (personal interno ni mensajero) puede quitar, reasignar ni entregar la orden: el único paso posible es "Recibir en almacén".
- Solo desde **En almacén**, y tras la coordinación con el cliente, el personal decide si asigna el paquete a otro mensajero o lo devuelve al comercio.

## 3. Historias de usuario, criterios y prioridad

### HU-01 - Bloquear Quitar y Asignar con una devolución abierta · **Must**
Como personal interno de despacho, quiero que el sistema no me deje quitar ni reasignar una orden con una devolución abierta, para no perder el rastro del paquete.

- **E1.** Dado una orden con devolución Por revisar, cuando el usuario pulsa "Quitar" en Asignación, entonces la orden sigue con el mismo mensajero y en el mismo estado, y se muestra: "La orden <N.º> tiene una devolución por revisar. Acéptala o recházala en Devoluciones por revisar antes de quitarla."
- **E2.** Dado una orden con devolución Pendiente de almacén, cuando el usuario pulsa "Quitar" o intenta asignarla a otro mensajero, entonces no se hace nada y se muestra: "El paquete de la orden <N.º> sigue con <mensajero>. Recíbelo en el almacén antes de reasignar."
- **E3.** Dado una orden sin devolución abierta, cuando el usuario pulsa "Quitar" o "Asignar", entonces todo funciona igual que hoy (P-10: la recepción en almacén solo aplica a las devoluciones).
- **E4.** El bloqueo también se cumple si la orden se intenta modificar a la vez desde dos pestañas o por dos usuarios: después de la operación, ninguna orden con devolución abierta queda sin mensajero.
- **E5.** (P-01) Dado una orden con devolución Pendiente de almacén, cuando cualquier usuario (interno o mensajero) intenta reasignarla o marcarla como entregada por cualquier vía, entonces no cambia nada: el único paso disponible es "Recibir en almacén".

### HU-02 - Asignación masiva con devoluciones abiertas · **Must**
Como personal interno, quiero que la asignación masiva omita las órdenes con devolución abierta y me diga cuáles son, para asignar el resto sin errores.

- **E1.** Dado una selección de N órdenes de las que K tienen devolución abierta, cuando se ejecuta la asignación masiva, entonces:
  - se asignan las N − K restantes;
  - las K no cambian;
  - el resultado lista el número de cada orden omitida con su motivo ("devolución por revisar" o "paquete pendiente de almacén").
- **E2.** Dado que las N órdenes tienen devolución abierta, cuando se ejecuta la asignación masiva, entonces no se asigna ninguna y el mensaje lo dice con la lista de órdenes.
- **E3.** Las órdenes EN ALMACÉN se asignan igual que las PENDIENTE.
- **E4.** El mensaje separa las órdenes omitidas por devolución de las omitidas porque no se pueden asignar (comportamiento actual).

### HU-03 - Aceptar sin liberar la orden · **Must**
Como personal interno que revisa devoluciones, quiero que aceptar una devolución deje el paquete pendiente de recibir en el almacén, para que la orden no quede libre mientras el paquete sigue en la calle.

- **E1.** Dado una devolución Por revisar, cuando el usuario pulsa "Aceptar", entonces:
  - la devolución pasa a Pendiente de almacén;
  - la orden sigue ASIGNADA al mismo mensajero;
  - se muestra: "Devolución aceptada. <mensajero> debe entregar el paquete de la orden <N.º> en el almacén."
- **E2.** (P-03) Dado una orden con devolución Pendiente de almacén, cuando el personal recibe el dinero del mensajero (individual o "Recibir todas"), entonces la orden no se incluye, no se marca como recibida ni cobrada, y el resultado indica: "La orden <N.º> no se recibe: es una devolución pendiente de almacén."
- **E3.** Rechazar funciona como hoy (nota obligatoria y la orden sigue con el mismo mensajero), pero su mensaje nombra al mensajero que tiene la orden en ese momento.
- **E4.** Dado una devolución que ya no está Por revisar, cuando alguien pulsa Aceptar o Rechazar desde una pantalla desactualizada, entonces no cambia nada y el mensaje indica el estado actual.

### HU-04 - Recibir el paquete en el almacén · **Must**
Como personal interno de almacén, quiero registrar que recibí el paquete devuelto, para tener constancia de quién lo recibió, cuándo y en qué estado llegó.

- **E1.** Dado una devolución Pendiente de almacén, cuando el usuario pulsa "Recibir en almacén" y confirma, entonces:
  - se guardan el usuario que recibe, la fecha y la hora del servidor y el mensajero que entrega;
  - la devolución pasa a En almacén;
  - la orden pasa a EN ALMACÉN, sin mensajero.
- **E2.** (P-07) La nota (máx. 300 caracteres) y la foto son **opcionales**: se puede recibir el paquete sin ninguna de las dos, porque el motivo ya quedó registrado al pedir la devolución.
- **E3.** Tras la recepción, la orden se puede asignar (individual y masiva) y "Devolver al comercio".
- **E4.** Dado una devolución que no está Pendiente de almacén, cuando se intenta recibirla, entonces no se registra nada y el mensaje indica el estado actual.
- **E5.** La pantalla de recepción:
  - lista solo las devoluciones Pendiente de almacén, con número de orden, comercio, cliente, mensajero que tiene el paquete, motivo, fecha de aceptación y días transcurridos;
  - permite buscar por número de orden y filtrar por mensajero.
- **E6.** (P-12) Al recibir en almacén (y no antes, al aceptar), el bot de WhatsApp reinicia la coordinación de la orden con el cliente según el ADR 014. Mientras la devolución está Pendiente de almacén, el bot no ofrece ruta nueva al cliente.

### HU-05 - Desde el almacén: reasignar o devolver al comercio · **Must**
Como personal interno, quiero decidir qué pasa con un paquete que está en el almacén tras coordinar con el cliente, para reintentar la entrega con otro mensajero o cerrar la orden devolviéndolo a la tienda.

- **E1.** Dado una orden EN ALMACÉN, cuando se asigna a un mensajero (individual o masiva), entonces pasa a ASIGNADA como cualquier orden asignable y el Historial registra "Reasignada desde el almacén".
- **E2.** Dado una orden EN ALMACÉN, cuando el usuario pulsa "Devolver al comercio" y confirma, entonces:
  - se registran el usuario, la fecha y la hora, la persona del comercio que recibe (texto obligatorio) y una nota opcional;
  - la devolución pasa a Devuelta al comercio y la orden a DEVUELTA AL COMERCIO;
  - la orden no aparece en Asignación ni en la asignación masiva y no se puede reasignar.
- **E3.** (P-11) Una orden DEVUELTA AL COMERCIO no genera cobro al cliente final ni ningún cargo o descuento en la liquidación del comercio.
- **E4.** (P-05) Dado una orden recibida por la API, cuando se devuelve al comercio, entonces en su lista de Facturas API pasa al estado "Devolución".
- **E5.** "Devolver al comercio" solo está disponible para órdenes EN ALMACÉN.

### HU-07 - Devoluciones por revisar coherentes · **Must**
Como personal interno, quiero que "Devoluciones por revisar" muestre solo devoluciones abiertas y reales, para no gestionar casos que ya no existen.

- **E1.** La lista muestra solo devoluciones Por revisar: ninguna fila de devoluciones cerradas (Rechazada, En almacén, Devuelta al comercio, Cancelada, Reasignada).
- **E2.** Cada fila muestra el mensajero que tiene la orden en ese momento.
- **E3.** Dado una orden con devolución Por revisar, cuando el mensajero que la tiene asignada la entrega al cliente en su portal, entonces la devolución se cierra como Cancelada.

### HU-08 - Contadores y paquetes fuera del almacén · **Must** (contadores) / **Should** (vista de antigüedad)
Como administrador, quiero contadores que cuadren y ver los paquetes devueltos que siguen en la calle, para reclamárselos a cada mensajero.

- **E1.** Los contadores de devoluciones por revisar del panel administrativo y de la ruta del mensajero coinciden exactamente (diferencia 0) con las filas de "Devoluciones por revisar", en total y por mensajero.
- **E2.** El contador "Paquetes devueltos fuera del almacén" muestra cuántas devoluciones están Pendiente de almacén. Al abrirlo se ve el desglose por mensajero con los días transcurridos desde que se aceptó cada una.
- **E3.** (P-06) Una devolución que lleva **más de 3 días** Pendiente de almacén desde su aceptación se marca como **vencida**, y el contador muestra aparte cuántas lo están.

### HU-09 - Lo que ve el mensajero · **Must**
Como mensajero, quiero ver en mi portal el estado de cada devolución que pedí, para saber si debo reintentar la entrega o llevar el paquete al almacén.

- **E1.** En su portal, cada devolución muestra su estado: Por revisar, Rechazada (con la nota), Pendiente de almacén, En almacén o Devuelta al comercio.
- **E2.** Las órdenes con devolución Pendiente de almacén aparecen separadas de las órdenes por entregar, con el texto "Llevar al almacén".
- **E3.** (P-04) Dado una orden con devolución Pendiente de almacén, cuando el mensajero intenta marcarla como entregada al cliente, entonces no se registra la entrega y se muestra: "Esta orden debe volver al almacén antes de entregarse."
- **E4.** (P-01) El portal del mensajero no ofrece ninguna opción para pasar o recibir un paquete devuelto de otro mensajero.
- **E5.** Una vez recibido el paquete en el almacén, el mensajero que lo entregó ya no ve la orden entre sus órdenes activas.

### HU-10 - Historial de la orden · **Must**
Como personal interno, quiero ver cada paso de la devolución en el Historial de la orden, para reconstruir lo que pasó con el paquete.

- **E1.** El Historial muestra, con fecha, hora y usuario, cada uno de estos pasos:
  - devolución solicitada;
  - rechazada (con nota);
  - aceptada;
  - recibida en almacén (con la nota y acceso a la foto, si las hay);
  - reasignada desde el almacén;
  - devuelta al comercio;
  - cancelada por entrega;
  - cerrada por corrección de datos.
- **E2.** Una orden con la devolución cerrada no muestra la alerta "devolución por revisar" del bot.

### HU-11 - Corregir las devoluciones huérfanas existentes · **Must**
Como administrador, quiero que se cierren las devoluciones que hoy quedaron abiertas tras una reasignación, para empezar con datos limpios.

- **E1.** Toda devolución Por revisar cuya orden ya no está asignada al mensajero que la pidió (sin mensajero, con otro mensajero, entregada o recibida) pasa a Reasignada. Se guardan el motivo "Cerrada por corrección: la orden fue reasignada antes de la recepción en almacén" y la fecha de la corrección.
- **E2.** Las devoluciones Por revisar cuya orden sigue con el mismo mensajero no cambian.
- **E3.** La corrección se hace en una migración nueva (no se editan migraciones ya aplicadas) y antes de ejecutarla se puede consultar la lista de órdenes afectadas. Después, ninguna devolución Por revisar tiene la orden a nombre de otro mensajero o sin mensajero.
- **E4.** (P-08) Las devoluciones aceptadas antes de esta versión, cuya orden ya quedó libre, se dejan como están: no se reabren, no pasan a Pendiente de almacén y sus órdenes no pasan a EN ALMACÉN.

### HU-12 - Permisos de las acciones de almacén · **Must**
Como administrador, quiero que las acciones de almacén usen el permiso que ya controla la revisión de devoluciones, para no tener que configurar permisos nuevos.

- **E1.** (P-09) "Recibir en almacén" y "Devolver al comercio" exigen el mismo permiso que hoy da acceso a Aceptar y Rechazar en "Devoluciones por revisar".
- **E2.** Un usuario sin ese permiso no ve las acciones y, si las llama directamente, recibe el aviso estándar de acceso denegado sin que cambie nada.

### HU-13 - Novedades de la versión · **Must**
Como usuario interno o mensajero, quiero leer en las novedades qué cambió en las devoluciones, para usar los pasos nuevos.

- **E1.** Notas_Version.js tiene la entrada de la versión con Nuevo, Mejorado y Corregido, y el "Dónde:" de cada punto. Los puntos de almacén se limitan a Interno y los del portal a Mensajero.
- **E2.** El aviso NOVEDADES vuelve a mostrarse.

## 4. Qué ve cada tipo de usuario

| Usuario | Qué ve y qué puede hacer |
|---|---|
| Interno con el permiso de devoluciones | Devoluciones por revisar (Aceptar/Rechazar), recepción en almacén, órdenes EN ALMACÉN (Asignar a otro mensajero / Devolver al comercio), contador de paquetes fuera del almacén con vencidas (> 3 días), Historial |
| Interno sin ese permiso | Asignación y Consulta con los estados nuevos y los mensajes de bloqueo; sin acciones de almacén |
| Mensajero | Sus devoluciones con estado; órdenes "Llevar al almacén" (que no puede entregar al cliente ni pasar a otro mensajero) |
| Cliente (comercio) | En Facturas API, la orden devuelta al comercio en estado "Devolución". Sin acceso a las pantallas de almacén |

## 5. Fuera de alcance

- Que "Quitar" no permita quitar órdenes ya recibidas en caja: es el issue **#145**. Es una dependencia, porque los dos tocan "Quitar": deben combinarse con un mensaje de bloqueo para cada caso, sin pisarse.
- Devoluciones de envíos nacionales (no tienen devolución en el portal del mensajero, H10).
- Recepción en almacén para "Quitar" sin devolución (P-10): ese caso sigue como hoy.
- Pasar un paquete de un mensajero a otro sin que vuelva al almacén, con o sin devolución (P-01, P-02): no se permite.
- Cargos o descuentos en la liquidación por una devolución al comercio (P-11), y el cobro de una segunda salida.
- El botón "Eliminar factura" de Facturas API (D-O4-5 del Anexo O4).
- Cualquier otro cambio del bot de WhatsApp además del reinicio de la coordinación al recibir en almacén (HU-04 E6) y de no alertar sobre devoluciones cerradas (HU-10 E2).
- Avisos al comercio por WhatsApp o correo cuando se le devuelve el paquete.
- Reabrir una orden DEVUELTA AL COMERCIO.

## 6. Métricas de éxito

| Métrica | Meta | Plazo |
|---|---|---|
| Devoluciones Por revisar cuya orden está a nombre de otro mensajero o sin mensajero | 0 | Desde el despliegue y en todo momento |
| Diferencia entre el contador del panel, el de la ruta del mensajero y las filas de "Devoluciones por revisar" | 0 | El día del despliegue y 30 días después |
| Devoluciones aceptadas que salen de Pendiente de almacén por un camino distinto de "Recibir en almacén" | 0 | Desde el despliegue |
| Devoluciones aceptadas hace más de 3 días con recepción en almacén registrada | 100 % | 30 días después del despliegue |
| Devoluciones vencidas (más de 3 días Pendiente de almacén) | 0 sin gestionar al cierre de cada semana | Desde la 2.ª semana |
| Intentos de Quitar, Asignar o asignación masiva sobre una devolución abierta que terminan cambiando el mensajero | 0 | Desde el despliegue |
| Órdenes Pendiente de almacén cobradas en la recepción de dinero o marcadas como entregadas | 0 | Desde el despliegue |
| Órdenes devueltas al comercio por la API sin estado "Devolución" en Facturas API | 0 | Desde el despliegue |

## 7. Preguntas resueltas (dueño, 14/12/2026)

| # | Pregunta | Decisión del dueño | Dónde se aplica |
|---|---|---|---|
| P-01 | ¿Se permite pasar un paquete devuelto de un mensajero a otro? | No. Como hace Amazon, si el paquete se devolvió por la razón que sea, debe volver a almacén. Desde almacén deciden si lo asignan a otro mensajero tras la coordinación con el cliente | §2.3, HU-01 E2 y E5, HU-09 E4, §4, §5 |
| P-02 | ¿Hay algún caso en que un paquete cambie de mensajero sin pasar por el almacén? | No, ni con devolución ni sin ella. Único camino de una devolución aceptada: Pendiente de almacén → En almacén → (Asignar a otro mensajero o Devolver al comercio). Mientras esté Pendiente de almacén nadie puede reasignarla ni entregarla | §2.3, HU-01, HU-05, §5 |
| P-03 | ¿Se excluyen de la recepción de dinero las órdenes Pendiente de almacén? | Sí, también en "Recibir todas" | HU-03 E2 |
| P-04 | ¿Puede el mensajero entregar una orden Pendiente de almacén? | No, hasta que llegue al almacén | HU-09 E3 |
| P-05 | ¿La orden de la API pasa a "Devolución" al devolverla al comercio? | Sí | HU-05 E4 |
| P-06 | ¿A partir de cuántos días se considera vencida? | 3 días | HU-08 E3 |
| P-07 | ¿Nota y foto obligatorias en la recepción? | Opcionales: el motivo ya quedó registrado al pedir la devolución | HU-04 E2 |
| P-08 | ¿Qué pasa con las devoluciones aceptadas antes de esta versión? | Se dejan como están | HU-11 E4 |
| P-09 | ¿Qué permiso da acceso a las acciones de almacén? | El mismo que hoy da acceso a la revisión de devoluciones | HU-12 |
| P-10 | ¿Se extiende la recepción en almacén a todo "Quitar"? | No, solo a las devoluciones | HU-01 E3, §5 |
| P-11 | ¿Hay cargo en la liquidación al devolver al comercio? | No | HU-05 E3 |
| P-12 | ¿Cuándo reinicia el bot la coordinación? | Al recibir en almacén | HU-04 E6 |
| P-13 | ¿"En almacén" es un estado de la orden o una etiqueta? | Un estado propio de la orden | §2.2, HU-04 E1, HU-05 |

## 8. Registro de cambios

- 14/12/2026: spec aprobada por el dueño con P-01 a P-13 resueltas.
- 14/12/2026: se eliminan los traspasos entre mensajeros por decisión del dueño. Se suprime la HU-06 (se conserva la numeración del resto de historias), se reescriben P-01 y P-02 y se añade §2.3.

Spec lista para aprobación del dueño (aprobada el 14/12/2026).
