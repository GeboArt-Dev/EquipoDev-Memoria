---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: ficha-de-la-orden-v1
estado: APROBADA
version: 1
fecha: 2026-12-16
issue: "#298"
fase: "F2-1"
---

# Spec - Ficha de la orden v1

**Estado: APROBADA por el dueño (16/12/2026), con las respuestas a las preguntas abiertas que siguen.**

### Decisiones del dueño (respuestas a PA-1…PA-12)
- PA-1: sin permiso → la acción se oculta; bloqueada por la situación de la orden → deshabilitada con motivo.
- PA-2: la Ficha se abre desde todas las tablas del panel; los reportes quedan fuera de F2-1.
- PA-3: Recibir paquete, Asignar y Recibir cobro llevan a la pantalla actual con la orden ya buscada.
- PA-4: la Ficha convive con el modal Historial (no lo sustituye en F2-1). «Ficha de la orden» es casilla nueva, asignada a todo usuario interno.
- PA-5: «Ficha: ver liquidación» es casilla nueva.
- PA-6: se muestran los montos de la propia orden; la trazabilidad de cobros solo para quien ya tiene permiso de caja.
- PA-7: en Envío Nacional, las acciones que no aplican se ocultan.
- PA-8: catálogo de 18 situaciones y su prioridad (sección 4) aprobado tal cual.
- PA-9: el buscador F1-1 va después de la Ficha.
- PA-10: no se registra cada apertura; se elimina esa métrica.
- PA-11: el grupo «Devolución» reutiliza las acciones actuales de #231, sin lógica nueva.
- PA-12: las acciones usan los verbos actuales; los del glosario llegan con F0-2.
- Textos T-F01…T-F90: aprobados como propuesta inicial.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #298, fase F2-1 · Base: [[UX - Analisis del flujo interno de la orden y estructura de opciones]] (secciones 5.1, 5.2, 5.5 y 6) · Bocetos: [[UX - Bocetos Stitch panel por etapas]] (boceto E8 escritorio y móvil, sección 6.1) · Glosario de pago: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Forma de pago real al entregar|Spec - Forma de pago real al entregar]] · Relacionadas: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Trazabilidad del dinero|Spec - Trazabilidad del dinero]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Devolucion reasignacion almacen|Spec - Devolucion reasignacion almacen]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Pago aplicado en devolucion y reasignacion|Spec - Pago aplicado en devolucion y reasignacion]], [[ADR 021 - Transferencia si llego y asignacion con recepcion]].

## 0. Contexto

- `[Seguro]` Hoy el número de factura de la Consulta abre el modal «Historial» (línea de tiempo del bot y de la orden) y, desde él, algunas acciones escondidas: Completar datos, Atención resuelta, Marcar gestionada y Corregir método (informe UX, D15/D16). En la pantalla de Asignación ese número no abre nada (D15).
- `[Seguro]` Para saber «qué falta» en una orden, el personal tiene que recorrer hasta 8 pantallas y saberse de memoria dónde vive cada acción (informe UX, sección 3, «Lo que el personal tiene que saberse de memoria»).
- `[Seguro]` Los bocetos de la Fase 2 están aprobados como referencia visual (16/12/2026). La Ficha es el boceto E8: modal grande con cabecera de chips, «Siguiente paso», 7 cajas de acciones por etapa y 5 pestañas; en móvil, página completa con las cajas en acordeón.
- `[Seguro]` Restricciones del dueño: menú lateral actual y Bootstrap 5 real; ningún estado guardado cambia; no se muestra «Pago: Pendiente/Pagada»; cada texto visible nuevo lo aprueba el dueño; permisos separados donde haga falta.
- `[Probable]` Algunas acciones existen como modal por orden (Corregir método, Completar datos, Atención resuelta, Marcar gestionada, «La transferencia sí llegó», Confirmar / No recibida, Revisar incidencia, Aceptar / Rechazar devolución) y otras solo como pantalla o escáner (Recibir paquete, Asignar, Cobrar). El inventario exacto lo confirma el architect en el ADR; esta spec no exige crear acciones nuevas.

## 1. Objetivo

Dar a cada orden una **Ficha única** que se abre desde cualquier tabla del panel interno y responde en un solo sitio a tres preguntas: en qué punto está la orden, qué hay que hacer ahora y quién puede hacerlo. Reúne la información que hoy está repartida (historial, pago, entrega, devoluciones, datos, liquidación) y lanza las acciones que ya existen sin reimplementarlas. Beneficiarios: personal interno de coordinación, ruta, caja y administración.

## 2. Reglas de la Ficha

- **RF-1 Solo lectura.** Abrir la Ficha, cambiar de pestaña o cerrarla no crea, modifica ni borra ningún dato de la orden. Los cambios solo ocurren al ejecutar una acción existente, con su propia regla y su propio registro.
- **RF-2 Estados sin cambios.** La Ficha no crea, renombra ni elimina estados de la orden, de la asignación, de la devolución, de la transferencia ni del bot. Muestra los valores guardados tal como existen hoy.
- **RF-3 Sin «Pago: Pendiente/Pagada».** En ninguna parte de la Ficha aparece «Pago: Pendiente», «Pagada», «Pendiente de pago» ni un dato equivalente. El pago se muestra solo como **Método** (Efectivo, Transferencia, Efectivo y transferencia, Sin registrar) y **Transferencia** (Pendiente de validar, Confirmada, No recibida), más la incidencia «Posible conflicto de pago» si existe.
- **RF-4 El servidor decide.** Qué acciones están habilitadas, el motivo de cada deshabilitada y el «Siguiente paso» se calculan en el servidor con las mismas reglas que aplica la acción al ejecutarse. La pantalla no calcula reglas por su cuenta.
- **RF-5 Coherencia acción-motivo.** Una acción habilitada en la Ficha no puede ser rechazada por el servidor por el estado de la orden en ese momento; una acción deshabilitada lo sería si se intentara. (Se excluyen los cambios hechos por otra persona entre la carga de la Ficha y el clic: en ese caso manda el aviso de error actual de la acción.)
- **RF-6 Reutilizar, no reimplementar.** Cada acción de la Ficha abre el modal o el flujo actual de esa acción (mismo formulario, misma validación, mismo permiso, mismos avisos). Si la acción solo existe como pantalla (por ejemplo, escáner), la Ficha lleva a esa pantalla; no crea un formulario nuevo.
- **RF-7 Permisos.** Sin permiso para una acción, la acción no se muestra; con permiso pero bloqueada por la situación de la orden, se muestra deshabilitada con su motivo (criterio propuesto en los bocetos, pregunta abierta PA-1). Cada acción conserva el permiso que exige hoy en el servidor.
- **RF-8 Conteo ciego.** La Ficha no muestra totales del día, lo recolectado por un mensajero ni el efectivo esperado de una recepción. Solo muestra datos de esa orden (PA-6 sobre los montos de la propia orden).
- **RF-9 Textos.** Todo texto visible nuevo de la Ficha está en la tabla de la sección 8 y no se implementa sin la aprobación del dueño. Mientras el glosario F0-2 no esté aprobado, las acciones conservan su nombre actual (columna «Texto actual»).
- **RF-10 Solo personal interno.** Empresas (portal) y mensajeros (app) no abren la Ficha en esta iteración.

## 3. Historias de usuario

### HU-1 Abrir la Ficha desde cualquier tabla — **Must**
Como personal interno, quiero abrir la Ficha haciendo clic en el número de factura de cualquier tabla del panel, para ver la orden completa sin cambiar de pantalla.

**Tablas incluidas** (todas las del panel interno donde hoy aparece el número de una orden): Inicio A. › Entrega Domicilio › Consulta y Asignación; Envío Nacional › Consulta y Asignación; Facturas API; Recepción (recibidos y por recibir); Sin coordinar; Pagos por confirmar (incluidas Incidencias); Recibir dinero y Recepciones de hoy; Listas por ruta; Paquetes en el almacén; Cierre de caja › Paso 2 y Historial de cierres › Trazabilidad de una orden. El architect confirma el inventario final en el ADR (PA-2).

```gherkin
Escenario: abrir la Ficha en escritorio
  Dado un usuario interno con permiso de Ficha en una pantalla de ancho >= 992 px
  Y una tabla del inventario con la orden F-001234
  Cuando hace clic en «F-001234»
  Entonces se abre un modal grande con el título «Orden F-001234»
  Y la página de fondo no cambia de filtro, página ni posición de desplazamiento
  Y el modal muestra cabecera, «Siguiente paso», acciones y pestañas en <= 2 s (percentil 95, red interna)

Escenario: abrir la Ficha en móvil
  Dado el mismo usuario en una pantalla de ancho < 992 px
  Cuando toca el número de factura
  Entonces la Ficha ocupa la pantalla completa
  Y el «Siguiente paso» aparece primero, con sus botones a todo el ancho
  Y las acciones por etapa aparecen como acordeón y las pestañas se desplazan en horizontal
  Y cada control tocable mide al menos 44 x 44 px

Escenario: misma Ficha desde cualquier tabla
  Dado la orden F-001234
  Cuando se abre desde la Consulta y después desde Recibir dinero
  Entonces ambas Fichas muestran la misma cabecera, el mismo «Siguiente paso» y las mismas acciones

Escenario: cerrar la Ficha
  Dado la Ficha abierta
  Cuando el usuario pulsa «Cerrar», la X o la tecla Esc
  Entonces vuelve a la tabla de origen sin recargarla, salvo que una acción ejecutada desde la Ficha haya cambiado la orden (HU-4)

Escenario: abrir la Ficha no cambia nada
  Dado la orden F-001234 con su estado, asignación, transferencia y estado del bot
  Cuando un usuario abre la Ficha, recorre las 5 pestañas y la cierra
  Entonces ningún dato guardado de la orden cambia
  Y la línea de tiempo no registra ningún evento nuevo

Escenario: orden inexistente o sin acceso
  Dado un número que ya no existe o un usuario sin permiso de Ficha
  Cuando intenta abrir la Ficha
  Entonces ve el aviso estándar del panel (texto en la sección 8, T-F40 o el aviso de permiso actual) y no se muestra ningún dato de la orden
```

### HU-2 Cabecera con el resumen de la orden — **Must**
Como personal interno, quiero ver en la cabecera el número, la empresa, el tipo, el estado, el estado del bot, el pago, el mensajero y la liquidación, para entender la orden de un vistazo.

```gherkin
Escenario: cabecera completa
  Dado la orden F-001234 de «Tienda Demo A», Domicilio, en E. CLIENTE, bot «En ruta · R1», método Transferencia pendiente de validar, asignada a «Mensajero 07», sin liquidar
  Cuando se abre la Ficha
  Entonces la cabecera muestra, en este orden: número, empresa, tipo, estado de la orden con icono y texto, chip del bot, chip de método, chip de transferencia, mensajero y liquidación
  Y el estado de la orden es el valor guardado (sin renombrar)
  Y el chip del bot usa el mismo texto y color que la columna WhatsApp de la Consulta

Escenario: pago con método y confirmación
  Dado una orden con método «Efectivo y transferencia» y transferencia «Confirmada»
  Entonces la cabecera muestra los chips de método y de confirmación con los textos aprobados de la Spec de Forma de pago real
  Y no muestra «Pago: Pendiente», «Pagada» ni «Pendiente de pago»
  Y ni el método ni la confirmación usan rojo ni verde (RN-8 de Forma de pago real)

Escenario: incidencia de pago abierta
  Dado una orden con incidencia «Posible conflicto de pago» abierta
  Entonces la cabecera muestra además el chip ámbar de la incidencia

Escenario: datos que no aplican
  Dado una orden sin mensajero asignado, sin método registrado o de tipo Nacional sin bot
  Entonces el dato correspondiente muestra el texto aprobado para «no aplica» (sección 8: T-F05, T-F06, T-F07) y nunca un campo vacío ni «null»

Escenario: estado nunca solo por color
  Entonces cada chip de la cabecera tiene texto visible y nombre accesible para lectores de pantalla
```

### HU-3 «Siguiente paso» — **Must**
Como personal interno, quiero ver una sola indicación de lo que hay que hacer ahora con la orden y, si puedo hacerlo, el botón para hacerlo, para no tener que saber de memoria el proceso.

El catálogo de situaciones está en la sección 4 (propuesta para aprobación). Cada situación da un texto y, cuando existe, una acción principal (y como mucho una secundaria).

```gherkin
Escenario: siguiente paso con acción
  Dado la orden F-001234 en E. CLIENTE con transferencia «Pendiente de validar»
  Y un usuario con permiso para confirmar transferencias
  Cuando se abre la Ficha
  Entonces el bloque «Siguiente paso» muestra el texto de la situación S-10
  Y los botones «Confirmar transferencia» y «No recibida», que abren las acciones actuales

Escenario: una sola indicación
  Dado una orden en la que aplican varias situaciones del catálogo
  Entonces se muestra solo la de mayor precedencia según la sección 4

Escenario: siguiente paso sin permiso
  Dado la misma orden y un usuario sin permiso para confirmar transferencias
  Entonces el bloque muestra el texto de la situación sin botones
  Y una línea con el texto T-F31 que indica que la acción requiere otro permiso

Escenario: siguiente paso sin acción
  Dado una orden ASIGNADA sin devolución abierta
  Entonces el bloque muestra el texto de la situación S-07 sin botones

Escenario: orden cerrada
  Dado una orden ANULADA, DEVUELTA AL COMERCIO, liquidada o en E. TERMINAL
  Entonces el bloque muestra el texto de la situación correspondiente (S-14, S-16 o S-18) sin botones

Escenario: coherencia con el servidor
  Dado cualquier orden de las 18 situaciones del catálogo
  Cuando se compara el «Siguiente paso» calculado con el estado real de la orden en la base
  Entonces coincide en el 100 % de los casos de prueba (al menos un caso por situación)
```

### HU-4 Acciones agrupadas por etapa, con motivo si están deshabilitadas — **Must**
Como personal interno, quiero ver las acciones de la orden agrupadas por etapa y saber por qué no puedo usar alguna, para no perder tiempo intentando acciones que el sistema va a rechazar.

Grupos: Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa. Inventario de acciones en la sección 5.

```gherkin
Escenario: acción habilitada lanza el modal actual
  Dado una orden en E. CLIENTE con transferencia «Pendiente de validar» y método «Transferencia»
  Y un usuario interno con el permiso actual de Corregir método
  Cuando pulsa «Corregir método» en el grupo Pago
  Entonces se abre el mismo modal de Corregir método que hoy (mismos campos, validaciones y avisos)
  Y al guardar, el resultado y el registro de auditoría son idénticos a los de hacerlo desde la Consulta

Escenario: acción deshabilitada con motivo
  Dado una orden ya recibida en Recepción
  Entonces «Recibir paquete» aparece deshabilitada
  Y debajo se ve el motivo T-F50 en texto (no solo como tooltip)
  Y el botón deshabilitado no ejecuta nada al pulsarlo ni con el teclado

Escenario: acción sin permiso
  Dado un usuario sin el permiso que hoy exige «Aceptar devolución» (solo administradores, ADR 018)
  Entonces «Aceptar devolución» no aparece en la Ficha
  Y si un grupo se queda sin acciones visibles, el grupo no se muestra

Escenario: la Ficha se actualiza tras una acción
  Dado la Ficha abierta y una acción lanzada desde ella que termina con éxito
  Cuando se cierra el modal de la acción
  Entonces la Ficha vuelve a cargar cabecera, «Siguiente paso», acciones y la pestaña abierta en <= 2 s, sin cerrarse
  Y la tabla de origen se refresca al cerrar la Ficha

Escenario: acción cancelada o fallida
  Dado una acción lanzada desde la Ficha
  Cuando el usuario la cancela o el servidor la rechaza
  Entonces la Ficha sigue abierta sin cambios y se ve el aviso actual de la acción

Escenario: el servidor sigue comprobando
  Dado una acción deshabilitada o no visible en la Ficha
  Cuando alguien la invoca directamente al servidor
  Entonces el servidor la rechaza con la misma regla y el mismo permiso de hoy

Escenario: acción que solo existe como pantalla
  Dado una orden PENDIENTE y un usuario con permiso de asignar
  Cuando pulsa la acción del grupo Ruta
  Entonces se abre la pantalla actual de asignación (PA-3 decide si llega con la orden ya buscada)
  Y no se crea un formulario de asignación nuevo dentro de la Ficha
```

### HU-5 Pestaña «Línea de tiempo» — **Must**
Como personal interno, quiero ver la historia completa de la orden en orden cronológico, para entender qué pasó y quién lo hizo.

```gherkin
Escenario: misma información que el Historial actual
  Dado una orden con eventos de la orden, del bot, del pago y de la caja
  Cuando se abre la pestaña «Línea de tiempo» (la que se abre por defecto)
  Entonces muestra los mismos eventos que el Historial actual (WA_Traza), con hora, icono, título y autor
  Y el más reciente primero, como hoy
  Y ningún evento del Historial actual falta (comparación sobre 20 órdenes reales de distinto tipo)

Escenario: comprobantes
  Dado un evento con comprobante del cliente
  Entonces se ve con el mismo acceso autenticado de hoy
```

### HU-6 Pestaña «Pago y cobros» — **Must**
Como personal de caja o administración, quiero ver en la orden su método de pago, su transferencia, sus comprobantes, la incidencia y sus cobros en caja, para resolver dudas de dinero sin recorrer tres pantallas.

```gherkin
Escenario: contenido
  Dado una orden con transferencia informada, confirmada y cobrada en caja
  Cuando se abre «Pago y cobros»
  Entonces muestra: método registrado al entregar (con montos si es mixto), transferencia (estado, quién y cuándo informó, confirmó o marcó No recibida), comprobantes, incidencia (si existe, con caso y motivo al resolverse), registro de «La transferencia sí llegó» si existe, pago aplicado por reasignación si existe (#287) y los cobros de caja de la orden (quién cobró, fecha de cobro, fecha y hora de recepción, quién recibió, anulaciones)
  Y no muestra «Pago: Pendiente/Pagada» ni totales del día

Escenario: correcciones de la Spec de Forma de pago
  Dado una orden con correcciones de método
  Entonces se ven el valor anterior y el nuevo, quién, cuándo y el motivo (RN-12 de Forma de pago real)

Escenario: orden sin datos de pago
  Dado una orden sin método, sin transferencia y sin cobros
  Entonces la pestaña muestra el estado vacío T-F60
```

### HU-7 Pestaña «Entrega y devoluciones» — **Must**
Como personal de ruta o administración, quiero ver las asignaciones, la entrega y las devoluciones de la orden, para saber dónde está el paquete.

```gherkin
Escenario: contenido
  Dado una orden asignada dos veces con una devolución en almacén
  Cuando se abre «Entrega y devoluciones»
  Entonces muestra cada asignación (mensajero, fecha, quién asignó, cómo terminó), la entrega (fecha, quién la marcó y si la marcó un interno por el mensajero) y cada devolución (motivo, foto, estado de la devolución, recepción en almacén, tiempo en almacén, entrega al comercio)
  Y los estados se muestran con su valor guardado

Escenario: orden sin asignar
  Entonces la pestaña muestra el estado vacío T-F61
```

### HU-8 Pestaña «Datos y conversación» — **Should**
Como personal de coordinación, quiero ver los datos del cliente y la conversación del bot en la Ficha, para coordinar sin abrir otra pantalla.

```gherkin
Escenario: contenido
  Dado una orden de Domicilio coordinada por el bot
  Cuando se abre «Datos y conversación»
  Entonces muestra cliente, teléfono, dirección, sector, ubicación del pin (si existe), ruta elegida o asignada, datos de la empresa y los mensajes del bot con el cliente
  Y los datos se muestran con las mismas reglas de escape de texto que hoy (sin ejecutar contenido del cliente)

Escenario: editar datos
  Dado un usuario con el permiso actual de Completar datos
  Entonces la edición se hace con la acción «Completar datos» (grupo Coordinación), no dentro de la pestaña

Escenario: sin conversación
  Dado una orden sin conversación (Nacional o sin WhatsApp)
  Entonces se ve el estado vacío T-F62
```

### HU-9 Pestaña «Liquidación» — **Should**
Como administración, quiero ver si la orden ya se liquidó a la empresa y en qué liquidación y factura, para responder a la empresa sin buscar en Liquidación.

```gherkin
Escenario: orden liquidada
  Dado una orden incluida en una liquidación guardada
  Y un usuario con el permiso de ver liquidación en la Ficha (P-2)
  Cuando se abre «Liquidación»
  Entonces muestra número y fecha de la liquidación, quién la generó y, si existe, la factura asociada y su estado guardado
  Y no muestra montos de la liquidación de otras órdenes

Escenario: sin liquidar
  Dado una orden RECIBIDA sin liquidar
  Entonces la pestaña muestra T-F63

Escenario: sin permiso
  Dado un usuario sin P-2
  Entonces la pestaña «Liquidación» no aparece y la cabecera no muestra el dato de liquidación
```

### HU-10 Permisos de la Ficha — **Must**
Como dueño, quiero que la Ficha respete permisos separados, para que cada persona vea y haga solo lo que le corresponde.

| Id | Permiso | Qué controla | Propuesta de asignación inicial |
|---|---|---|---|
| P-1 | **Ficha de la orden** (nuevo) | Abrir la Ficha, cabecera, «Siguiente paso» (texto), Línea de tiempo, Entrega y devoluciones, Datos y conversación | Todo usuario interno que hoy pueda abrir el Historial (PA-4) |
| P-2 | **Ficha: ver liquidación** (nuevo) | Pestaña «Liquidación» y dato de liquidación en la cabecera | Quien hoy usa Liquidación o Facturación (PA-5) |
| P-3 | Pago y cobros (sin casilla nueva) | Pestaña «Pago y cobros» | Quien hoy ve Pagos por confirmar o Cierre de caja (`FACTURA_DELIVERY_ASIGNAR` o `CIERRE_CAJA`); el detalle de cobros que hoy es solo de administrador (Trazabilidad de una orden) sigue solo para administradores (PA-6) |
| — | Cada acción | Mostrar y ejecutar la acción | Conserva exactamente su permiso actual (sección 5) |

```gherkin
Escenario: sin permiso de Ficha
  Dado un interno sin P-1
  Cuando hace clic en un número de factura
  Entonces ocurre lo mismo que hoy en esa tabla (decisión PA-4) y no se abre la Ficha

Escenario: empresas y mensajeros
  Dado un usuario Empresa o Mensajero
  Cuando invoca la Ficha directamente al servidor
  Entonces recibe el aviso de acceso denegado actual y ningún dato

Escenario: permisos asignables
  Dado un administrador en Opciones › Usuarios
  Entonces puede marcar o desmarcar P-1 y P-2 por usuario como cualquier otra casilla
```

### HU-11 Novedades de la versión — **Must**
Como usuario interno, quiero que el aviso de novedades me explique la Ficha, para saber que existe y cómo abrirla.

```gherkin
Escenario: aviso
  Dado la versión que publica la Ficha
  Entonces Notas de versión incluye un punto «Nuevo» con «Dónde:», limitado al tipo de usuario Interno, con el texto que apruebe el dueño
  Y el aviso de novedades se vuelve a mostrar una vez
```

### HU-12 Ficha en órdenes de Envío Nacional y de la API — **Should**
Como personal interno, quiero abrir la misma Ficha para envíos nacionales y órdenes recibidas por API, para no tener dos formas de consultar.

```gherkin
Escenario: envío nacional
  Dado una orden Nacional ASIGNADA
  Cuando se abre la Ficha
  Entonces la cabecera muestra tipo «Nacional» y el chip del bot con T-F07
  Y las acciones que no aplican a nacionales se tratan según PA-7

Escenario: orden por API
  Dado una orden que llegó por API
  Entonces la Ficha se abre igual y la Línea de tiempo incluye los eventos de llegada por API que hoy muestra su Historial
```

## 4. Catálogo de «Siguiente paso» (propuesta para aprobación)

Las situaciones se derivan solo de datos que ya existen. Si aplican varias, manda la de menor número de precedencia (PA-8). Los textos están en la sección 8.

| Prec. | Id | Situación (datos guardados) | Texto (T-F) | Acción principal · secundaria |
|---|---|---|---|---|
| 1 | S-11 | Incidencia «Posible conflicto de pago» abierta | T-F21 | Revisar incidencia |
| 2 | S-10 | E. CLIENTE con transferencia Pendiente de validar | T-F20 | Confirmar transferencia · No recibida |
| 3 | S-06 | ASIGNADA con devolución Por revisar | T-F16 | Aceptar devolución · Rechazar |
| 4 | S-08 | PENDIENTE ALMACEN | T-F18 | Recibir en almacén |
| 5 | S-04 | PENDIENTE con atención pedida por el cliente | T-F14 | Atención resuelta |
| 6 | S-03 | PENDIENTE con datos incompletos o sin WhatsApp | T-F13 | Completar datos |
| 7 | S-02 | DESPACHADA | T-F12 | Recibir paquete |
| 8 | S-05 | PENDIENTE (sin S-03/S-04) | T-F15 | Asignar |
| 9 | S-09 | EN ALMACEN | T-F19 | Asignar (reasignación) · Devolver al comercio |
| 10 | S-12 | E. CLIENTE sin transferencia por confirmar ni incidencia | T-F22 | Recibir (cobro al mensajero) |
| 11 | S-17 | Nacional ASIGNADA | T-F27 | (pantalla actual de Envío Nacional › Asignación) |
| 12 | S-07 | ASIGNADA (Domicilio) sin devolución abierta | T-F17 | — |
| 13 | S-01 | FACTURADA | T-F11 | — |
| 14 | S-13 | RECIBIDA sin liquidar | T-F23 | — (la liquidación es por empresa, F2-5) |
| 15 | S-15 | DEVUELTA | T-F25 | — (Reenviar/Cancelar los hace la empresa) |
| 16 | S-14 | RECIBIDA liquidada | T-F24 | — |
| 17 | S-16 | ANULADA o DEVUELTA AL COMERCIO | T-F26 | — |
| 18 | S-18 | Nacional E. TERMINAL | T-F28 | — |

`[Especulando]` La precedencia pone primero el dinero y las devoluciones porque bloquean la caja y el cierre; no hay regla del dueño que lo fije (PA-8).

## 5. Inventario de acciones de la Ficha (sin acciones nuevas)

| Grupo | Acción (texto actual) | Hoy vive en | Se lanza como | Permiso (el actual) | Motivo típico si está deshabilitada |
|---|---|---|---|---|---|
| Entrada | Recibir | Recepción | Pantalla actual (PA-3) | El de Recepción | T-F50, T-F51 |
| Entrada | Editar | Inicio E. (Actuar como) | Flujo actual | El actual; bloqueada si liquidada o facturada (#258) | T-F52 |
| Entrada | Devolver (a la empresa) | Consulta · Inicio E. | Modal actual | El actual; solo FACTURADA, DESPACHADA o PENDIENTE | T-F53 |
| Coordinación | Completar datos | Historial · Sin coordinar | Modal actual | El actual (MODIFICAR en Sin coordinar) | T-F54 |
| Coordinación | Atención resuelta | Historial | Modal actual | El actual | T-F55 |
| Coordinación | Marcar gestionada | Sin coordinar | Modal actual | `FACTURA_DELIVERY_ASIGNAR` | T-F56 |
| Coordinación | Contactar | Sin coordinar | Acción actual | El actual | T-F57 |
| Coordinación | Pausar bot | Listas por ruta | Modal actual | El actual | T-F58 |
| Ruta | Asignar | Consulta (selección) · Asignación (escáner) | Pantalla actual (PA-3) | `FACTURA_DELIVERY_ASIGNAR` / `FACTURA_ENVIOS_ASIGNAR`; solo PENDIENTE o EN ALMACEN (ADR 021) | T-F59 |
| Ruta | Quitar | Asignación | Pantalla actual | El actual; bloqueos de `fn_Factura_Bloqueos_Asignacion` | T-F70 |
| Pago | Corregir método | Consulta · Historial | Modal actual | Internos (RN-17 de Forma de pago real) | T-F71 |
| Pago | Confirmar · No recibida | Pagos por confirmar · Recibir dinero · Cierre Paso 2 | Componente actual de Pagos por confirmar | Administradores o `FACTURA_DELIVERY_ASIGNAR`; C→N solo administradores | T-F72 |
| Pago | Revisar (incidencia) | Pagos por confirmar › Incidencias | Modal actual | Igual que Confirmar | T-F73 |
| Pago | La transferencia sí llegó | Recibir dinero · Pagos por confirmar (#295) | Modal actual | El actual (ADR 021) | T-F74 |
| Caja | Recibir (cobro) | Asignación › Recibir dinero | Modal o pantalla actual (PA-3) | `CIERRE_CAJA` | T-F75, T-F76 |
| Caja | Anular cobro | Recepciones de hoy | Flujo actual | El actual (solo el día; D24 queda fuera) | T-F77 |
| Devolución | Aceptar · Rechazar | Consulta | Modal actual | Solo administradores (ADR 018, Q7) | T-F78 |
| Devolución | Recibir en almacén | Consulta · orden (#231) | Modal actual | Solo administradores | T-F79 |
| Devolución | Devolver al comercio | Consulta | Modal actual | Solo administradores | T-F80 |
| Empresa | (solo enlace) Ir a Liquidación | Liquidación | Enlace a la pantalla actual | P-2 | — |

`[Probable]` La columna «Hoy vive en» sale del inventario del informe UX (anexo); el architect la verifica y puede retirar una acción si no existe como acción por orden, nunca añadir una nueva.

## 6. Prioridad MoSCoW

| HU | Prioridad |
|---|---|
| HU-1 Abrir desde cualquier tabla | Must |
| HU-2 Cabecera | Must |
| HU-3 Siguiente paso | Must |
| HU-4 Acciones por etapa con motivo | Must |
| HU-5 Línea de tiempo | Must |
| HU-6 Pago y cobros | Must |
| HU-7 Entrega y devoluciones | Must |
| HU-10 Permisos | Must |
| HU-11 Novedades | Must |
| HU-8 Datos y conversación | Should |
| HU-9 Liquidación | Should |
| HU-12 Nacional y API | Should |
| Abrir la Ficha desde el portal de empresas (#141) | Won't (esta iteración) |
| Ficha en la app del mensajero | Won't (esta iteración) |

## 7. Fuera de alcance

- **F1-1 Buscador de órdenes** en la barra superior (boceto E9): no forma parte de F2-1. Si ya existe al publicar la Ficha, su resultado abre la Ficha (PA-9).
- **F2-2 Centro de Caja** (Pagos por confirmar único, Cobrar a mensajeros, Cobros registrados con fecha), **F2-3 Entrada**, **F2-4 Ruta y Devoluciones**, **F2-5 Empresas**, **F2-6 limpieza de vistas**: el submenú «Operaciones», la barra de pasos y sus bandejas no se tocan aquí.
- **F0-2 Glosario de verbos**: la Ficha usa los nombres actuales de las acciones salvo los textos aprobados en la sección 8.
- **Fase 3** (reglas de negocio): reabrir una «No recibida» más allá de #295, faltantes del mensajero, constancia del reembolso, anular factura, cierre de nacionales, recepción manual de órdenes API, servicio prepagado, «des-recibir», bloquear Quitar sobre E. CLIENTE, exigir cierre antes de liquidar.
- Acciones nuevas, cambios en las reglas de cada acción y cambios de permiso de las acciones existentes.
- Anular un cobro de días anteriores desde la Ficha (D24, F1-2).
- Montos de la liquidación por empresa, anticipos y deuda (F2-5).
- Tiempo real de la Ficha mientras está abierta (se actualiza al terminar una acción o al reabrirla; Discussion #115).
- Cambios en el menú lateral actual.

## 8. Textos visibles nuevos (para aprobación del dueño)

Todos son **propuesta**. «Texto actual» indica lo que hay hoy cuando existe. Los textos de las acciones (sección 5) se conservan como están.

| # | Texto propuesto | Dónde | Texto actual |
|---|---|---|---|
| T-F01 | Orden {número} | Título de la Ficha | Historial de la factura |
| T-F02 | Domicilio · Nacional | Chip de tipo | Entrega Domicilio · Envió Nacional |
| T-F03 | Liquidación: sin liquidar | Chip de cabecera | — |
| T-F04 | Liquidación: {número} ({dd/mm/aaaa}) | Chip de cabecera | — |
| T-F05 | Sin mensajero | Chip de mensajero sin asignar | — |
| T-F06 | Método: sin registrar | Chip de método sin dato | «Sin registrar» (Forma de pago real) |
| T-F07 | Sin bot | Chip del bot cuando no aplica (Nacional) | — |
| T-F10 | Siguiente paso: | Prefijo del bloque | — |
| T-F11 | Esperando que la empresa despache el paquete | S-01 | — |
| T-F12 | Recibir el paquete en el almacén | S-02 | — |
| T-F13 | Completar los datos del cliente para que el bot pueda coordinar | S-03 | — |
| T-F14 | El cliente pidió atención: resolverla | S-04 | — |
| T-F15 | Asignar a un mensajero | S-05 | — |
| T-F16 | Revisar la devolución del mensajero | S-06 | — |
| T-F17 | En ruta con {mensajero} | S-07 | — |
| T-F18 | Recibir el paquete en el almacén (devolución) | S-08 | — |
| T-F19 | Reasignar o devolver al comercio | S-09 | — |
| T-F20 | Validar la transferencia | S-10 | — |
| T-F21 | Revisar el posible conflicto de pago | S-11 | — |
| T-F22 | Cobrar al mensajero | S-12 | — |
| T-F23 | Pendiente de liquidar a la empresa | S-13 | — |
| T-F24 | Sin pasos pendientes: orden liquidada | S-14 | — |
| T-F25 | Devuelta a la empresa: esperando que la reenvíe o la cancele | S-15 | — |
| T-F26 | Orden cerrada | S-16 | — |
| T-F27 | Esperando la confirmación en la terminal | S-17 | — |
| T-F28 | Sin pasos pendientes: entregada en la terminal | S-18 | — |
| T-F30 | Confirmar transferencia | Botón del «Siguiente paso» S-10 | Confirmar |
| T-F31 | Esta acción la hace otra persona: no tienes el permiso | Línea bajo el «Siguiente paso» sin permiso | — |
| T-F35 | Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa | Títulos de los grupos | — |
| T-F36 | Línea de tiempo · Pago y cobros · Entrega y devoluciones · Datos y conversación · Liquidación | Pestañas | Historial (modal) |
| T-F37 | Cerrar | Pie de la Ficha | Cerrar |
| T-F40 | No encontramos la orden {número}. Puede haberse eliminado. | Orden inexistente | — |
| T-F50 | Ya se recibió | Recibir paquete deshabilitado | — |
| T-F51 | Llega por API: no pasa por Recepción | Recibir paquete en órdenes API | «se recibe en Facturas API» |
| T-F52 | Está liquidada o facturada: no se puede editar | Editar deshabilitado | (mensaje de #258) |
| T-F53 | Solo se devuelve a la empresa antes de asignarla | Devolver a la empresa deshabilitado | — |
| T-F54 | Los datos ya están completos | Completar datos deshabilitado | — |
| T-F55 | El cliente no pidió atención | Atención resuelta deshabilitado | — |
| T-F56 | La orden no está sin coordinar | Marcar gestionada deshabilitado | — |
| T-F57 | El cliente no tiene WhatsApp | Contactar deshabilitado | — |
| T-F58 | El bot no está coordinando esta orden | Pausar bot deshabilitado | — |
| T-F59 | Solo se asignan órdenes PENDIENTE o EN ALMACEN | Asignar deshabilitado | «Recíbela primero en Recepción» (ADR 021) |
| T-F70 | Ya se cobró en caja: no se puede quitar | Quitar deshabilitado | (mensaje de la regla 50) |
| T-F71 | Ya se cobró en caja: el método no se puede corregir | Corregir método deshabilitado | — |
| T-F72 | No hay transferencia por validar | Confirmar / No recibida deshabilitados | — |
| T-F73 | No hay incidencia abierta | Revisar deshabilitado | — |
| T-F74 | La transferencia no está «No recibida» | La transferencia sí llegó deshabilitado | — |
| T-F75 | Primero valida la transferencia | Recibir (cobro) deshabilitado por transferencia | — |
| T-F76 | Todavía no está entregada | Recibir (cobro) deshabilitado antes de E. CLIENTE | — |
| T-F77 | Solo se anulan cobros de hoy | Anular cobro deshabilitado | — |
| T-F78 | No hay devolución abierta | Aceptar / Rechazar deshabilitados | — |
| T-F79 | No está pendiente de almacén | Recibir en almacén deshabilitado | — |
| T-F80 | No está en el almacén | Devolver al comercio deshabilitado | — |
| T-F60 | Esta orden todavía no tiene datos de pago | Estado vacío de Pago y cobros | — |
| T-F61 | Esta orden todavía no se asignó a un mensajero | Estado vacío de Entrega y devoluciones | — |
| T-F62 | No hay conversación del bot con este cliente | Estado vacío de Datos y conversación | — |
| T-F63 | Esta orden todavía no está en ninguna liquidación | Estado vacío de Liquidación | — |
| T-F90 | Ficha de la orden · Ficha: ver liquidación | Nombres de las casillas de permiso | — |
| T-F91 | Cargando la orden… | Estado de carga de la Ficha y de cada pestaña | — |
| T-F92 | No se pudo cargar la orden. | Error sin mensaje del servidor, ruta faltante o línea de tiempo sin armar | — |
| T-F93 | No se pudo cargar la orden. Revisa tu conexión e intenta de nuevo. | Fallo de red al abrir la Ficha | — |
| T-F94 | No se pudo cargar esta sección. | Error en una pestaña | — |
| T-F95 | Reintentar | Botón en los errores de carga | — |
| T-F96 | No tienes permiso para ver la Ficha de esta orden. | Sin permiso (403 o número sin permiso) | — |
| T-F97 | Sin permiso | Título del aviso de falta de permiso | — |
| T-F98 | No se pudo abrir la Ficha · Esta orden no tiene un identificador válido. Recarga la página e intenta de nuevo. | Fila sin id interno válido | — |
| T-F99 | No se pudo abrir la Ficha · Falta un componente de la página. Recarga con Ctrl+F5 e intenta de nuevo. | Bootstrap no cargó | — |
| T-F100 | La orden se actualizó. | Aviso tras una acción que cambió la orden | — |
| T-F101 | Orden | Título mientras llega el título del servidor (T-F01) | — |
| T-F102 | Resumen de la orden · Estado de la orden: · Acciones por etapa · Secciones de la orden | Nombres accesibles (solo lector de pantalla) | — |
| T-F103 | Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa | Títulos de los grupos de acciones | — |
| T-F104 | Línea de tiempo · Pago y cobros · Entrega y devoluciones · Datos y conversación · Liquidación | Pestañas | — |
| T-F105 | Método: sin registrar | Chip y detalle de método sin registrar (T-F06) | — |
| T-F106 | La caja lo trata como efectivo | Ayuda del chip de método sin registrar | — |
| T-F107 | Método de pago: efectivo · transferencia · efectivo y transferencia | Chip de método | — |
| T-F108 | Transferencia pendiente de validar · confirmada · no recibida | Chip de transferencia | — |
| T-F109 | Posible conflicto de pago · Hay una incidencia de pago abierta | Chip ámbar y su ayuda | — |
| T-F110 | El bot no coordina esta orden | Ayuda del chip «Sin bot» | — |
| T-F111 | Sin empresa · Domicilio · Nacional | Chips de empresa y tipo cuando el servidor no los manda | — |
| T-F112 | Efectivo · Transferencia · Efectivo y transferencia · Pendiente de validar · Confirmada · No recibida | Valores de método y de estado de transferencia en Pago y cobros | — |
| T-F113 | Método de pago · Método · Efectivo · Transferencia · Origen · Quién · Cuándo · Motivo de la corrección | Pago y cobros: historial del método | — |
| T-F114 | Transferencias · Monto · Estado · Informó · Cuándo informó · Confirmó · Cuándo confirmó · Dónde se confirmó · La marcó como no recibida · Cuándo · Motivo · Anulada | Pago y cobros: transferencias | — |
| T-F115 | La transferencia sí llegó · Quién · Cuándo · Monto · Dónde · Motivo | Pago y cobros: transferencia que sí llegó | — |
| T-F116 | Incidencias de pago · Caso · Estado · Motivo · Abierta · Resuelta por · Cuándo se resolvió | Pago y cobros: incidencias | — |
| T-F117 | Pago aplicado por reasignación · Monto · Evento · Quién · Cuándo | Pago y cobros: pago aplicado | — |
| T-F118 | Cobros en caja · Cobró · Fecha de cobro · Recepción · Recibió · Monto · Anulación | Pago y cobros: cobros (solo administrador) | — |
| T-F119 | Comprobantes · Comprobante · Ver comprobante · (pestaña nueva) | Pago y cobros: comprobantes | — |
| T-F120 | Asignaciones · Mensajero · Fecha · Asignó · Estado · Fecha del estado | Entrega y devoluciones: asignaciones | — |
| T-F121 | Entrega · Estado · Fecha · La marcó | Entrega y devoluciones: entrega | — |
| T-F122 | Devoluciones · Mensajero · Motivo · Nota · Estado · Pedida · Recibida en almacén · Entregada al comercio · Recibió en el comercio | Entrega y devoluciones: devoluciones | — |
| T-F123 | Datos del cliente · Cliente · Teléfono · Dirección · Provincia · Terminal · Ruta · Empresa · Ubicación del pin | Datos y conversación: datos | — |
| T-F124 | Conversación con el bot | Datos y conversación: eventos del bot | — |
| T-F125 | Liquidación · Número · Fecha · Generada por · Estado de facturación · Factura SLS · Cobro de la factura SLS · Comprobante fiscal | Pestaña Liquidación | — |
| T-F126 | Abrir la Ficha de la orden {número} | Ayuda y nombre accesible del número clicable | — |
| T-F127 | No se pudo abrir la acción | Título del aviso al fallar el lanzamiento de una acción (también cuando la acción no tiene lanzador) | — |
| T-F128 | Esta pantalla todavía no cargó «{nombre}». Recarga la página e intenta de nuevo. | Acción de Inicio lanzada fuera de Inicio | — |
| T-F129 | Esta pantalla no está disponible desde aquí. | Pantalla destino inexistente | — |
| T-F130 | Ocurrió un error inesperado. Recarga la página e intenta de nuevo. | Excepción al lanzar una acción | — |
| T-F131 | Corregir método de pago · Pausar el bot · Devolver · Pagos por confirmar · Almacén | Nombres que se insertan en «{nombre}» del aviso anterior | — |
| T-F132 | Busca la orden {número} · No pudimos dejar la pantalla lista. Escribe el número de la orden en esta pantalla. | Pantalla destino sin el campo esperado | — |
| T-F133 | Orden {número} | Título del aviso al llegar a una pantalla destino | — |
| T-F134 | Pulsa Enter para recibirla. | Destino Recibir paquete | — |
| T-F135 | Elige el mensajero y pulsa Enter para asignarla. | Destino Asignar y Asignación nacional | — |
| T-F136 | Pulsa Enter para quitarla. | Destino Quitar | — |
| T-F137 | Pulsa Enter para recibir el dinero. | Destino Recibir cobro | — |
| T-F138 | Abre «Recepciones de hoy» para anular el cobro. | Destino Anular cobro | — |
| T-F139 | Búscala en Inicio E. para editarla. | Destino Editar | — |
| T-F140 | Usa «Contactar» en la fila de esta orden. | Destino Contactar sin celular | — |
| T-F141 | No encontramos la orden {número}. Puede haberse eliminado. | Orden inexistente (servidor) | — |
| T-F142 | No se pudo cargar la Ficha de la orden. Intenta de nuevo. | Error genérico del servidor | — |
| T-F143 | Indica el tipo de orden (D o E) y su número interno. | Entrada no válida del servidor; la vista no la muestra y usa «No se pudo cargar la orden.» | — |

Los T-F91 a T-F143 son textos que la implementación ya mostraba y que el dueño aprobó el 16/12/2026 (QA-3), con tuteo y «Ficha» con mayúscula. Quedaron fuera por decisión del dueño: «No se pudo abrir la Ficha: falta la ruta del servidor.», «No se pudo armar la línea de tiempo en esta pantalla.» y «Esta acción todavía no se puede lanzar desde la Ficha.».

Los motivos T-F50 a T-F80 son la versión legible de las reglas actuales del servidor; si el ADR encuentra que una regla dice otra cosa, el texto se ajusta y vuelve a aprobación.

## 9. Métricas de éxito

| Indicador | Meta | Cómo se mide |
|---|---|---|
| Tablas del inventario (HU-1) en las que el número abre la Ficha | 100 % | Lista de verificación de QA |
| Tiempo de apertura de la Ficha | <= 2 s en el percentil 95 en development | Medición de QA sobre 50 aperturas |
| Coherencia «Siguiente paso» y acciones con el servidor | 100 % de los casos de prueba, al menos 1 por situación S-01 a S-18 | Pruebas automatizadas |
| Acciones habilitadas que el servidor rechaza por estado (sin cambio concurrente) | 0 | Pruebas automatizadas |
| Datos de la orden modificados por abrir la Ficha | 0 | Prueba de comparación antes/después en la base |
| Apariciones de «Pago: Pendiente», «Pagada» o «Pendiente de pago» | 0 | Prueba automática sobre la respuesta y la vista |
| Clics para lanzar una acción de la orden desde cualquier tabla | <= 2 (número de factura + acción) | QA sobre las acciones de la sección 5 |
| Acciones lanzadas desde la Ficha con resultado distinto al del sitio actual | 0 | QA: misma acción desde la Ficha y desde su pantalla actual |
| Uso a los 30 días de la puesta en marcha | >= 60 % de los internos activos abren la Ficha al menos una vez por semana `[Especulando]` | Registro de aperturas (PA-10) |

## 10. Preguntas abiertas (para el dueño)

- **PA-1 Ocultar o deshabilitar.** ¿Se aprueba «sin permiso se oculta; bloqueado por la situación de la orden, deshabilitado con motivo»? (Pregunta 1 de los bocetos.) Alternativa: mostrar también las de otros permisos deshabilitadas con «No tienes permiso».
- **PA-2 Tablas.** ¿Falta alguna tabla en el inventario de HU-1 (por ejemplo, Torre de control «Para atender», reportes)? ¿Los reportes de solo lectura también abren la Ficha?
- **PA-3 Acciones que solo existen como pantalla** (Recibir paquete, Asignar, Recibir cobro): ¿la Ficha lleva a la pantalla actual con la orden ya buscada, o solo enlaza a la pantalla?
- **PA-4 ¿Sustituye al Historial?** ¿El clic en el número abre la Ficha en lugar del modal Historial actual (que pasa a ser la pestaña «Línea de tiempo»), y quien no tenga P-1 sigue viendo el Historial como hoy? ¿O P-1 se da a todo interno sin casilla nueva?
- **PA-5 Liquidación.** ¿P-2 es una casilla nueva o se usa la de Liquidación? Hoy Liquidación no se comprueba en el menú (D41, decisión 5 sin responder).
- **PA-6 Montos de la orden.** ¿La pestaña «Pago y cobros» puede mostrar el total de la orden, el monto de la transferencia y el efectivo cobrado de esa orden? (No son totales del día, pero conviene confirmarlo con el conteo ciego.) ¿El detalle de cobros que hoy es solo de administrador (Trazabilidad de una orden) se abre a caja?
- **PA-7 Envíos nacionales.** Las acciones que no aplican a nacionales (bot, devolución, cobro), ¿se ocultan o se muestran deshabilitadas con «No aplica a envíos nacionales»?
- **PA-8 Siguiente paso.** ¿Se aprueban las 18 situaciones, su precedencia (dinero y devoluciones primero) y sus textos (T-F11 a T-F28)?
- **PA-9 Buscador.** ¿F1-1 se publica antes, junto o después de la Ficha? Si va después, el buscador abre directamente la Ficha.
- **PA-10 Registro de uso.** ¿Se puede registrar cada apertura de la Ficha (usuario, orden, hora) para medir la adopción? Si no, se retira esa métrica.
- **PA-11 Devolución y #231.** El grupo «Devolución» de la Ficha es justo lo que pidió #231 (acciones en la orden). Confirmar que no hay choque.
- **PA-12 Textos de acciones.** ¿Las acciones de la Ficha usan ya los verbos del glosario (Cobrar, Entregar al comercio, Devolver a la empresa) o esperan a F0-2?

---

Spec lista para aprobación del dueño.
