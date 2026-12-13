---
tags: [Smart Logic Solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
feature: vista-seguimiento-ordenes-sin-coordinar
issue: 165
estado: lista-para-architect
modo: continuo (el dueño no revisa la spec; supuestos documentados)
fecha: 2026-12-13
---

# Spec - Vista de seguimiento de órdenes sin coordinar (issue #165)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] (§6.4 motivos, §13.5 Marcar como gestionada, §13.6 Completar datos, §13.12 tiempo real) · Relacionada: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Rediseno mensajes de coordinacion v3|Spec - Rediseno mensajes de coordinacion v3]] (NO está en production; esta feature no depende de ella)

**Estado:** lista para el architect. Modo continuo por decisión del dueño (13/12/2026): las dudas no bloqueantes se resolvieron con el supuesto más simple, marcado como **SUPUESTO** y listado en §8.

**Entrega:** hotfix directo a production **v2.12.5** (decisión del dueño, URGENTE). Production no tiene los mensajes de coordinación v3 (#162).

## 1. Objetivo
Cuando el bot deja de contactar al cliente, la orden pasa a "Sin coordinación" y solo se encuentra filtrando la Consulta de facturas de delivery o abriendo el Historial, así que puede quedar sin atender hasta que ya es tarde para su ruta. Esta vista reúne en un solo lugar las órdenes sin coordinar aún no gestionadas, ordenadas por urgencia y actualizadas en tiempo real. Beneficiarios: el personal interno de despacho (con permiso de asignar) y, de forma indirecta, el cliente final y el comercio (menos entregas perdidas).

## 2. Contexto verificado
- `[Seguro]` (ADR 005 §6) Existe el estado de orden del bot `SIN_COORDINACION`, con motivo (`PLAZO_48H` con submotivo sin respuesta / no disponible / sin WhatsApp, `SEGUNDA_DEVOLUCION`, `DEVOLUCION_SIN_CONTACTO`, `RECHAZO_CLIENTE`), la fecha en que la orden quedó sin coordinar y la fecha en que se gestionó.
- `[Seguro]` (ADR 005 §6.4) Si el cliente envía la ubicación después del cierre, la orden sigue `SIN_COORDINACION` con la sub-marca "ubicación recibida"; el bot no le asigna ruta.
- `[Seguro]` (ADR 005 §6.1) Una orden sale de `SIN_COORDINACION` cuando el despacho la asigna a un mensajero (pasa a `EN_RUTA`) o cuando se cancela (factura eliminada, anulada o liquidada).
- `[Seguro]` (ADR 005 §13.5) "Marcar como gestionada" exige `FACTURA_DELIVERY_ASIGNAR`, solo aplica a órdenes `SIN_COORDINACION` aún no gestionadas y exige una nota de 1 a 500 caracteres. Después, el bot no vuelve a escribir al cliente.
- `[Seguro]` (ADR 005 §13.6) "Completar datos" exige `FACTURA_DELIVERY_MODIFICAR`; completa nombre y dirección solo si están vacíos, y el celular si está vacío, no es válido o la orden está marcada "sin WhatsApp".
- `[Seguro]` (dato del orquestador) Production (v2.12.x) tiene el bot (ADR 005) pero no el rediseño v3 (#162).
- `[Probable]` Las rutas salen a las 11:30, 13:30, 15:30 y 18:00 (configurables), los 7 días salvo feriados (ADR 005 §5.1); la separación entre salidas es de 2 a 2,5 h.
- `[Especulando]` Una orden que quedó sin coordinar por vencer el plazo de 48 h puede no tener ruta asignada (la ruta asignada solo existe tras el pin). Lo verifica el architect (§8, P-02).

## 3. Decisiones y supuestos de esta spec

### 3.1 Decisiones del dueño (13/12/2026)
| # | Tema | Decisión |
|---|---|---|
| D-1 | Quién ve la vista | Solo usuarios **internos** con permiso `FACTURA_DELIVERY_ASIGNAR` |
| D-2 | Alcance de la entrega 1 (MVP) | Puntos 1, 2, 3 y 5 del issue: lista, orden y filtros con contadores, acciones y tiempo real |
| D-3 | Entrega 2 | Punto 4 (ventana aparte) y punto 6 (aviso de sesión expirada); sus criterios están en §5 |
| D-4 | Aviso sonoro | Después (fuera de esta iteración) |
| D-5 | Completar datos | Solo se muestra a quien tiene `FACTURA_DELIVERY_MODIFICAR` |

### 3.2 Puntos a decidir del issue, RESUELTOS en esta spec
**Punto 2 — Umbral "por vencer" (RESUELTO).**
- Una orden está **por vencer** cuando faltan **menos de X horas** para la salida de su ruta de referencia (§3.3) y esa salida aún no ha pasado.
- **X por defecto = 2 horas.** Motivo: es la separación típica entre dos salidas (11:30 → 13:30 → 15:30), de modo que "por vencer" equivale a "esta es la próxima ruta que sale".
- **Configurable** en horas enteras, **de 1 a 12**, por un administrador, junto al resto de la configuración del bot (Opciones > Bot WhatsApp). Cada cambio queda registrado con el usuario y la fecha, como el resto de la configuración del bot.
- **SUPUESTO:** solo administradores pueden cambiarlo (es la regla actual de la configuración del bot).

**Punto 3 — Pestaña de gestionadas del día (RESUELTO: se incluye).**
- Pestaña **"Gestionadas hoy"**, de **solo lectura**, con las órdenes marcadas como gestionadas en el día actual (hora de RD, de 00:00 a 23:59).
- Motivo para incluirla: sin ella, quien gestiona desde otro puesto no puede comprobar qué se hizo ni con qué nota, y la orden desaparece de la lista sin rastro visible. Es una lista simple sin acciones de edición, de bajo riesgo.

### 3.3 Semáforo y ruta de referencia (SUPUESTO)
- **Ruta de referencia** de una orden: la ruta asignada si la tiene; si no, la última ruta ofrecida al cliente; si no tiene ninguna, "Sin ruta". `[Especulando]` El architect confirma qué dato existe en cada motivo (P-02).
- **Fecha de entrega** = fecha de la ruta de referencia (vacía si "Sin ruta").
- Niveles del semáforo, calculados con la hora actual de RD:

| Nivel | Regla | Color |
|---|---|---|
| Vencida | La salida de la ruta de referencia ya pasó | Rojo |
| Por vencer | Faltan menos de X horas para la salida (X = umbral, §3.2) | Ámbar |
| A tiempo | Faltan X horas o más | Verde |
| Sin ruta | La orden no tiene ruta de referencia | Gris |

- El color nunca es la única señal: cada fila muestra también el texto del nivel (accesibilidad).

### 3.4 Otros supuestos adoptados (modo continuo)
| # | Supuesto |
|---|---|
| S-1 | Una orden entra en la lista cuando pasa a `SIN_COORDINACION` sin gestionar, y sale cuando se marca como gestionada, se asigna a un mensajero o se cancela. |
| S-2 | "Cuando el cliente vuelve a responder": la orden **no sale** de la lista (sigue sin coordinar), pero su fila muestra la marca **"El cliente respondió"** con la hora de la última respuesta y, si envió la ubicación, "Ubicación recibida". |
| S-3 | Los contadores son **globales** (no cambian con los filtros), para que un filtro nunca oculte urgencias. |
| S-4 | El filtro "Fecha" es por **fecha de entrega**; con ese filtro activo no se muestran las órdenes "Sin ruta". |
| S-5 | "Contactar al cliente" ofrece dos opciones con el celular de la orden: **llamar** y **abrir un chat de WhatsApp** desde el dispositivo del usuario. No envía mensajes desde el número del bot ni cambia el estado de la orden. |
| S-6 | "Corregir el celular" es la misma acción "Completar datos" existente, con sus reglas actuales (§2). Esta spec **no** crea reglas nuevas de edición. |
| S-7 | Lo que ocurre con el bot después de completar datos en una orden sin coordinar es lo que ya hace hoy el sistema; la vista solo muestra el resultado que devuelve la acción (P-03). |
| S-8 | Textos de motivo para el usuario (propuesta; UX puede ajustarlos sin cambiar el significado): "Sin respuesta en 48 h", "No disponible al vencer el plazo", "Sin WhatsApp", "Segunda devolución", "Devolución sin contacto posible", "El cliente rechazó el producto". |
| S-9 | "Tiempo sin coordinar" = hora actual − fecha en que quedó sin coordinar, en formato "N min" (< 1 h), "N h M min" (< 24 h) o "N d N h" (≥ 24 h). |
| S-10 | La vista se abre desde el menú de Delivery con el nombre "Sin coordinar" (UX define la ubicación exacta). |

## 4. Historias de usuario — Entrega 1 (MVP, hotfix v2.12.5)

### HU-01 Lista de órdenes sin coordinar no gestionadas (Must)
Como despachador interno con permiso de asignar, quiero ver en una sola pantalla todas las órdenes sin coordinar que nadie ha gestionado, para atenderlas antes de que salga su ruta.

```gherkin
Escenario: Contenido de la lista
  Dado 5 órdenes en SIN_COORDINACION sin gestionar, 2 en SIN_COORDINACION ya gestionadas y 10 en otros estados
  Cuando el usuario abre la vista "Sin coordinar"
  Entonces la lista muestra exactamente las 5 órdenes sin gestionar
  Y cada fila muestra: factura, empresa, cliente, celular, ruta, fecha de entrega, motivo, tiempo sin coordinar y nivel del semáforo (texto y color)

Escenario: Motivo legible
  Dado una orden sin coordinar con motivo PLAZO_48H y submotivo sin respuesta
  Entonces la columna motivo muestra "Sin respuesta en 48 h" y nunca el código interno

Escenario: Tiempo sin coordinar
  Dado una orden que quedó sin coordinar hoy a las 09:15
  Cuando la hora actual de RD es 11:45
  Entonces la columna muestra "2 h 30 min"
  Y el valor avanza sin recargar la página al menos una vez por minuto

Escenario: Semáforo con el umbral por defecto (2 h)
  Dado la hora actual 10:00 y órdenes con ruta de referencia de salida 09:30, 11:30, 13:30 y otra sin ruta
  Entonces sus niveles son "Vencida" (rojo), "Por vencer" (ámbar), "A tiempo" (verde) y "Sin ruta" (gris)

Escenario: Lista vacía
  Dado 0 órdenes sin coordinar sin gestionar
  Entonces la vista muestra el mensaje "No hay órdenes sin coordinar pendientes" y los contadores en 0

Escenario: Tiempo de carga
  Dado 200 órdenes sin coordinar sin gestionar
  Cuando el usuario abre la vista
  Entonces la lista completa se muestra en 3 segundos o menos
```

### HU-02 Acceso restringido (Must)
Como dueño, quiero que solo el personal interno con permiso de asignar vea esta vista, para proteger los datos de los clientes.

```gherkin
Escenario: Usuario interno con permiso de asignar
  Dado un usuario interno con FACTURA_DELIVERY_ASIGNAR
  Entonces ve la opción "Sin coordinar" en el menú y puede abrir la vista

Escenario: Usuario sin permiso
  Dado un usuario interno sin FACTURA_DELIVERY_ASIGNAR, o un usuario Cliente (empresa) o Mensajero
  Entonces no ve la opción en el menú
  Y si abre la dirección de la vista directamente, recibe el aviso estándar de acceso denegado y 0 datos de órdenes

Escenario: Datos y actualizaciones en tiempo real
  Dado un usuario sin FACTURA_DELIVERY_ASIGNAR
  Entonces no recibe ninguna actualización en tiempo real de esta vista
```

### HU-03 Orden por urgencia (Must)
Como despachador, quiero ver primero las órdenes cuya ruta sale antes y, entre ellas, las que llevan más tiempo esperando, para atender lo más urgente sin buscar.

```gherkin
Escenario: Orden de la lista
  Dado las órdenes A (salida 11:30, 3 h sin coordinar), B (salida 11:30, 5 h), C (salida 13:30, 10 h) y D (sin ruta, 20 h)
  Cuando se abre la vista sin cambiar el orden
  Entonces el orden es B, A, C, D

Escenario: Vencidas primero
  Dado una orden con salida ya pasada y otra con salida dentro de 1 h
  Entonces la vencida aparece antes

Escenario: Sin ruta al final
  Entonces las órdenes "Sin ruta" aparecen después de todas las que tienen ruta, ordenadas por tiempo sin coordinar de mayor a menor
```

### HU-04 Filtros (Must)
Como despachador, quiero filtrar por ruta, empresa, motivo y fecha, para repartir el trabajo y enfocarme en una parte.

```gherkin
Escenario: Filtro por ruta
  Cuando el usuario elige la ruta "R2"
  Entonces la lista muestra solo las órdenes cuya ruta de referencia es R2
  Y el filtro ofrece R1, R2, R3, R4 y "Sin ruta"

Escenario: Filtro por empresa
  Cuando el usuario elige una empresa
  Entonces la lista muestra solo las órdenes de esa empresa

Escenario: Filtro por motivo
  Cuando el usuario elige "Segunda devolución"
  Entonces la lista muestra solo las órdenes con ese motivo

Escenario: Filtro por fecha de entrega
  Cuando el usuario elige un rango de fecha de entrega
  Entonces la lista muestra solo las órdenes con fecha de entrega en ese rango y ninguna "Sin ruta"

Escenario: Filtros combinados y limpieza
  Cuando el usuario combina 2 o más filtros
  Entonces la lista cumple todos a la vez
  Y "Limpiar filtros" vuelve a mostrar todas las pendientes en 1 acción

Escenario: Los filtros no cambian el orden
  Entonces el resultado filtrado mantiene el orden de HU-03
```

### HU-05 Contadores (Must)
Como despachador, quiero ver cuántas órdenes están pendientes y cuántas están por vencer, para saber de un vistazo cuánta urgencia hay.

```gherkin
Escenario: Contadores
  Dado 12 pendientes sin gestionar: 3 vencidas, 4 por vencer, 3 a tiempo y 2 sin ruta
  Entonces el contador "Pendientes" muestra 12
  Y el contador "Por vencer" muestra 4
  Y el contador "Vencidas" muestra 3

Escenario: Contadores globales
  Cuando el usuario aplica cualquier filtro
  Entonces los contadores no cambian (cuentan todas las pendientes)

Escenario: Cambio de nivel con el tiempo
  Dado una orden "A tiempo" cuya salida pasa a estar a menos de X horas
  Entonces en 1 minuto o menos pasa a "Por vencer" y los contadores se ajustan sin recargar la página
```
El contador "Vencidas" es Should dentro de esta historia; "Pendientes" y "Por vencer" son Must.

### HU-06 Umbral "por vencer" configurable (Must)
Como administrador, quiero ajustar cuántas horas antes de la salida una orden se considera por vencer, para adaptarlo a la operación.

```gherkin
Escenario: Valor por defecto
  Dado que nadie ha configurado el umbral
  Entonces el umbral vale 2 horas

Escenario: Cambio válido
  Cuando un administrador guarda 3 horas
  Entonces desde ese momento una orden con salida dentro de 2 h 59 min es "Por vencer"
  Y el cambio queda registrado con el usuario, el valor anterior, el nuevo y la fecha

Escenario: Valores no válidos
  Cuando se intenta guardar 0, 13, un decimal o un texto
  Entonces no se guarda y se muestra "Indique un número entero de horas entre 1 y 12"

Escenario: Solo administradores
  Dado un usuario que no es administrador
  Entonces no puede ver ni cambiar el umbral

Escenario: Efecto en la vista abierta
  Cuando se cambia el umbral
  Entonces las vistas abiertas recalculan el semáforo y los contadores en 1 minuto o menos
```

### HU-07 Abrir el Historial de la orden (Must)
Como despachador, quiero abrir el Historial de la orden desde la fila, para entender qué pasó antes de contactar al cliente.

```gherkin
Escenario: Abrir Historial
  Cuando el usuario pulsa "Historial" en una fila
  Entonces se abre el Historial de esa factura (el mismo de la Consulta) sin salir de la vista
  Y al cerrarlo la lista conserva los filtros y la posición
```

### HU-08 Contactar al cliente (Must)
Como despachador, quiero contactar al cliente desde la fila, para coordinar la entrega a mano.

```gherkin
Escenario: Celular válido
  Dado una orden con celular de 10 dígitos o más
  Cuando el usuario pulsa "Contactar"
  Entonces se ofrecen "Llamar" y "Abrir WhatsApp" con ese número
  Y ninguna de las dos cambia el estado de la orden ni envía mensajes desde el número del bot

Escenario: Celular ausente o no válido
  Dado una orden sin celular o con menos de 10 dígitos
  Entonces "Contactar" aparece deshabilitado con el texto "Celular no válido"
```

### HU-09 Completar datos o corregir el celular (Must)
Como despachador con permiso de modificar, quiero completar el nombre o la dirección o corregir el celular desde la fila, para dejar la orden lista sin ir a otra pantalla.

```gherkin
Escenario: Usuario con FACTURA_DELIVERY_MODIFICAR
  Dado un usuario con FACTURA_DELIVERY_ASIGNAR y FACTURA_DELIVERY_MODIFICAR
  Cuando pulsa "Completar datos"
  Entonces puede completar nombre, dirección o celular con las reglas actuales de "Completar datos"
  Y al guardar ve el resultado que devuelve la acción en lenguaje sencillo
  Y la fila muestra los datos nuevos en 5 segundos o menos

Escenario: Usuario sin FACTURA_DELIVERY_MODIFICAR
  Dado un usuario con FACTURA_DELIVERY_ASIGNAR sin FACTURA_DELIVERY_MODIFICAR
  Entonces la acción "Completar datos" no se muestra en ninguna fila
  Y una petición directa a la acción es rechazada sin cambiar datos

Escenario: Dato que ya existe
  Dado una orden con nombre y dirección completos y celular válido
  Entonces el sistema aplica la regla actual (no sobrescribe datos existentes) y muestra el motivo al usuario
```

### HU-10 Marcar como gestionada con nota obligatoria (Must)
Como despachador, quiero marcar la orden como gestionada con una nota, para que el resto del equipo sepa que ya se atendió y qué se hizo.

```gherkin
Escenario: Marcar con nota
  Cuando el usuario pulsa "Marcar como gestionada", escribe una nota de 1 a 500 caracteres y confirma
  Entonces la orden desaparece de la lista en 5 segundos o menos
  Y aparece en la pestaña "Gestionadas hoy" con usuario, hora y nota
  Y los contadores se ajustan
  Y el Historial de la factura registra la gestión con usuario, fecha y nota

Escenario: Nota vacía o demasiado larga
  Cuando la nota está vacía, solo tiene espacios o supera 500 caracteres
  Entonces el botón de confirmar no envía y se indica "Escriba una nota de 1 a 500 caracteres"

Escenario: Ya gestionada desde otro puesto
  Dado que otra persona gestionó la orden un instante antes
  Cuando el usuario confirma
  Entonces ve "Esta orden ya fue gestionada por {usuario} a las {hora}" y la orden sale de su lista
  Y no se registra una segunda gestión

Escenario: La orden ya no está sin coordinar
  Dado que la orden se asignó a un mensajero o se canceló antes de confirmar
  Entonces ve "Esta orden ya no está sin coordinar" y la orden sale de su lista
```

### HU-11 Pestaña "Gestionadas hoy" (Should)
Como despachador, quiero ver las órdenes gestionadas hoy, para comprobar qué se hizo y evitar trabajo repetido.

```gherkin
Escenario: Contenido
  Dado 3 órdenes gestionadas hoy y 2 gestionadas ayer
  Cuando el usuario abre la pestaña "Gestionadas hoy"
  Entonces ve exactamente las 3 de hoy, de la más reciente a la más antigua
  Y cada fila muestra factura, empresa, cliente, motivo, gestionada por, hora y nota completa

Escenario: Solo lectura
  Entonces la pestaña no ofrece Marcar como gestionada, Completar datos ni ninguna acción que cambie datos
  Y sí permite abrir el Historial

Escenario: Cambio de día
  Cuando la hora de RD pasa de las 23:59 a las 00:00
  Entonces la pestaña queda vacía para el nuevo día en 1 minuto o menos
```

### HU-12 Actualización en tiempo real (Must)
Como despachador, quiero que la lista se actualice sola, para no trabajar sobre datos viejos cuando hay varios puestos atendiendo.

```gherkin
Escenario: Entra una orden
  Dado la vista abierta
  Cuando una orden pasa a SIN_COORDINACION
  Entonces aparece en su posición según HU-03 en 10 segundos o menos, sin recargar la página
  Y los contadores se ajustan

Escenario: Gestionada desde otro puesto
  Dado la vista abierta en 2 puestos
  Cuando el puesto 1 marca una orden como gestionada
  Entonces en el puesto 2 la orden sale de la lista y entra en "Gestionadas hoy" en 10 segundos o menos

Escenario: Asignada o cancelada
  Cuando una orden de la lista se asigna a un mensajero o se cancela
  Entonces sale de la lista en 10 segundos o menos

Escenario: El cliente vuelve a responder
  Cuando el cliente de una orden de la lista escribe o envía su ubicación
  Entonces la orden sigue en la lista y su fila muestra "El cliente respondió" con la hora en 10 segundos o menos
  Y si envió la ubicación, la fila muestra además "Ubicación recibida"

Escenario: Datos completados desde otro puesto o pantalla
  Cuando cambian el nombre, la dirección o el celular de una orden de la lista
  Entonces la fila muestra el dato nuevo en 10 segundos o menos

Escenario: Filtros y foco
  Cuando llega una actualización
  Entonces se conservan los filtros activos y no se cierra ninguna ventana de acción abierta

Escenario: Pérdida de conexión
  Dado que se corta la conexión en tiempo real
  Entonces la vista muestra "Sin conexión en vivo" y un botón "Actualizar"
  Y al recuperar la conexión vuelve a cargar la lista completa sin acción del usuario
```

### HU-13 Novedades de la versión (Must)
Como usuario interno, quiero ver en las novedades que existe la vista "Sin coordinar", para saber dónde encontrarla.

```gherkin
Escenario: Aviso de novedades
  Dado el hotfix v2.12.5 publicado
  Entonces las novedades incluyen un punto "Nuevo" en lenguaje sencillo con "Dónde:" y visible solo para usuarios internos
  Y el aviso de novedades se muestra de nuevo una vez a cada usuario interno
```

## 5. Historias de usuario — Entrega 2 (fuera de la entrega 1)
Se documentan para no perder los criterios. No se implementan en el hotfix v2.12.5.

### HU-20 Abrir en ventana aparte (Should, entrega 2)
Como despachador, quiero abrir la vista en una ventana aparte sin menú lateral, para tenerla siempre visible junto a otras pantallas.

```gherkin
Escenario: Desacoplar
  Cuando el usuario pulsa "Abrir en ventana aparte"
  Entonces se abre una ventana nueva con solo la vista (sin menú lateral ni cabecera del sistema)
  Y la vista mantiene todas las funciones de la entrega 1

Escenario: Recordar tamaño y filtros
  Dado que el usuario cambió el tamaño de la ventana y aplicó filtros
  Cuando la cierra y la vuelve a abrir en el mismo navegador
  Entonces se abre con el mismo tamaño y los mismos filtros

Escenario: Una sola ventana
  Dado una ventana aparte ya abierta
  Cuando el usuario vuelve a pulsar "Abrir en ventana aparte"
  Entonces se enfoca la ventana existente en lugar de abrir otra

Escenario: Permisos
  Entonces la ventana aparte aplica los mismos permisos de HU-02 y HU-09
```

### HU-21 Aviso de sesión expirada (Should, entrega 2)
Como despachador, quiero un aviso claro cuando mi sesión expira, para no creer que la lista está al día cuando no lo está.

```gherkin
Escenario: Sesión expirada
  Dado la vista abierta (en la ventana principal o aparte)
  Cuando la sesión expira
  Entonces en 1 minuto o menos se muestra un aviso visible "Su sesión expiró. Inicie sesión de nuevo para seguir viendo las órdenes."
  Y la lista se marca como no actualizada (deja de mostrarse como "en vivo")
  Y ninguna acción se envía sin sesión válida

Escenario: Volver a entrar
  Cuando el usuario inicia sesión desde el aviso
  Entonces vuelve a la vista con los filtros que tenía
```

### HU-22 Aviso sonoro (Won't en esta iteración)
Decisión del dueño: va después. Sin criterios en esta spec.

## 6. Prioridad MoSCoW
| HU | Historia | Prioridad | Entrega |
|---|---|---|---|
| HU-01 | Lista de órdenes sin coordinar | Must | 1 |
| HU-02 | Acceso restringido | Must | 1 |
| HU-03 | Orden por urgencia | Must | 1 |
| HU-04 | Filtros | Must | 1 |
| HU-05 | Contadores (Vencidas: Should) | Must | 1 |
| HU-06 | Umbral por vencer configurable | Must | 1 |
| HU-07 | Abrir Historial | Must | 1 |
| HU-08 | Contactar al cliente | Must | 1 |
| HU-09 | Completar datos / corregir celular | Must | 1 |
| HU-10 | Marcar como gestionada | Must | 1 |
| HU-11 | Gestionadas hoy | Should | 1 |
| HU-12 | Tiempo real | Must | 1 |
| HU-13 | Novedades | Must | 1 |
| HU-20 | Ventana aparte | Should | 2 |
| HU-21 | Sesión expirada | Should | 2 |
| HU-22 | Aviso sonoro | Won't | Posterior |

## 7. Fuera de alcance (entrega 1)
- Ventana aparte sin menú lateral (HU-20) y aviso de sesión expirada (HU-21): entrega 2.
- Aviso sonoro (HU-22).
- Cambios en las reglas del bot, en los motivos de `SIN_COORDINACION`, en el plazo de 48 h o en la recoordinación.
- Enviar mensajes al cliente desde el número del bot desde esta vista.
- Nuevas reglas de edición de datos (se usan las de "Completar datos").
- Deshacer una gestión o editar la nota de una orden gestionada.
- Historial de gestionadas de días anteriores (la pestaña es solo del día).
- Cualquier dependencia del rediseño v3 (#162), que no está en production.
- Acceso para usuarios Cliente (empresas) y Mensajeros.
- Exportar la lista a Excel o PDF.

## 8. Métrica de éxito
Línea base: medir durante los 7 días previos al despliegue (o reconstruirla con las fechas de sin coordinar y de gestión ya guardadas).
- Mediana del tiempo entre "quedó sin coordinar" y "gestionada" ≤ 60 minutos en horario de operación (08:00 a 18:00), medida en las 2 semanas siguientes al despliegue.
- ≥ 90 % de las órdenes con ruta de referencia gestionadas, asignadas o canceladas antes de la salida de esa ruta.
- 0 órdenes sin gestionar con más de 24 h sin coordinar al cierre de cada día (23:59 RD).
- 100 % de las actualizaciones de HU-12 reflejadas en ≤ 10 s en la prueba con 2 puestos.
- 0 accesos a la vista o a sus datos por usuarios sin `FACTURA_DELIVERY_ASIGNAR` (prueba de permisos).

## 9. Preguntas abiertas (ninguna bloquea; cada una tiene supuesto adoptado)
| # | Pregunta | Supuesto adoptado |
|---|---|---|
| P-01 | ¿El umbral por defecto de 2 h encaja con la operación real? | 2 h, configurable 1–12 h (§3.2) |
| P-02 | ¿Qué ruta y fecha tiene cada motivo de `SIN_COORDINACION` (asignada, ofrecida o ninguna)? Lo verifica el architect | Ruta de referencia de §3.3; "Sin ruta" si no hay |
| P-03 | Al completar datos de una orden sin coordinar, ¿debe el bot volver a contactar al cliente? | Se mantiene lo que hace hoy el sistema (S-7); no se cambia en el hotfix |
| P-04 | ¿"Contactar" debe registrar en el Historial que se llamó o escribió al cliente? | No se registra; la nota de "Marcar como gestionada" recoge lo hecho |
| P-05 | ¿El filtro "Fecha" debería ser por fecha en que quedó sin coordinar en lugar de fecha de entrega? | Fecha de entrega (S-4) |
| P-06 | ¿Los textos de motivo de S-8 son los que usa el equipo? | Propuesta de S-8; UX puede ajustarlos |
| P-07 | Hotfix como v2.12.5 (parche) aunque es funcionalidad nueva: el registro de cambios lo reflejará como parche por decisión del dueño | v2.12.5 |

Spec lista para aprobación del dueño.
