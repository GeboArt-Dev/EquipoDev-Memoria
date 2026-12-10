---
tipo: spec
proyecto: Smart Logic Solutions
feature: ventana-de-pruebas-e-historial-en-todas-las-consultas
estado: aprobada
fecha: 2026-12-09
aprobacion: "APROBADA por el dueño el 09/12/2026 con P1-P4 resueltas; HU-A5 (fin de ventana configurable) añadida por el dueño el mismo día"
tags: [smart-logic-solutions, spec]
---

# Spec - Ventana de pruebas e Historial en todas las consultas

**Estado: APROBADA (09/12/2026).** El dueño resolvió P1-P4 (sección 6) y añadió la HU-A5 (fin de la ventana de producción configurable). La v1 proponía caducidad a las 23:59; queda sustituida por la regla de P1.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Antecedentes: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp (v4.3)]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Configuracion del bot en Opciones|Spec - Configuracion del bot en Opciones]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Fixes/Fix - Bot entrada telefonos permitidos|Fix - Bot entrada telefonos permitidos]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 006 - Configuracion del bot en Opciones|ADR 006]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]]

Base: producción v2.7.0. Dos pedidos del dueño (09/12/2026) en una sola entrega.

## 1. Objetivo
**A.** El dueño no puede probar el bot fuera de la ventana de plantillas (08:00 a 17:55, fin = salida de R4 menos el margen de 5 min). A las 10:14 PM el mensaje no sale. Se necesita una ventana de pruebas, válida solo fuera del horario de producción y solo mientras existe la lista de teléfonos de prueba, sin tocar a clientes reales. Además, el fin de la ventana de producción pasa a ser configurable.
**B.** El "Historial" por factura (hoy "traza") y la coordinación de WhatsApp solo existen en Entrega Domicilio. El personal interno debe ver el historial de cualquier factura en las tres pestañas de Inicio A. Beneficiarios: dueño (pruebas y operación) y personal interno (seguimiento).

## 2. Contexto verificado en el código

### 2.1 Qué es "modo prueba"
- `[Seguro]` "Modo práctica" (`Js/Entrenamiento.js`, cookie `sls_practica`) es el modo de entrenamiento de la interfaz: el usuario practica sin guardar. No tiene relación con el bot ni con los envíos. **No se usa como condición.**
- `[Seguro]` El modo de pruebas real del bot es la lista `WhatsApp_Bot_TelefonosPermitidos` en `_secrets` (con `WhatsApp_Bot_EsProduccion = true`): con la lista con al menos un teléfono, el bot solo envía y solo responde a esos teléfonos; el resto queda omitido ("celular no permitido en este entorno"). Con la lista vacía en producción, atiende a todos.
- **Definición para esta spec:** "modo prueba activo" = la lista de teléfonos permitidos tiene al menos 1 teléfono válido. Nada más.
- **Horario de producción** = ventana normal de plantillas: inicio configurado (hoy 08:00) y fin según HU-A5 (por defecto salida de R4 menos el margen, hoy 17:55).

### 2.2 Dónde coordina el bot
- `[Seguro]` Las órdenes del bot y el historial de estados nacen solo de las facturas a domicilio (`FACTURA_DELIVERY`, disparador de las migraciones 017/018 al pasar a DESPACHADA o PENDIENTE).
- `[Seguro]` Facturas API es una bandeja propia (`FACTURA_API`, estados 1 Pendiente, 2 Recepción, 3 Asignada, 4 Recibido, 5 Devolución). Al pasar a Recepción (2) la factura se copia: tipo 1 "Envío" va a Envío Nacional; el resto ("Delivery") va a Entrega Domicilio como PENDIENTE y desde ahí el bot sí la coordina.
- `[Seguro]` Mientras está en Pendiente (1) en la bandeja, la factura API no existe en Entrega Domicilio: no tiene orden del bot ni historial.
- `[Probable]` Envío Nacional no tiene historial de estados (el registro de la 017 cubre solo Entrega Domicilio). `[Seguro]` Decisión del dueño (P4): el bot no coordina envíos nacionales.
- `[Seguro]` La pantalla de Envío Nacional no tiene columna WhatsApp, filtros de coordinación ni botón de historial. La de Facturas API tampoco.

## 3. Historias, criterios de aceptación y prioridad

### Parte A - Ventana de pruebas y fin de la ventana de producción

#### HU-A1 Ventana de pruebas en Opciones > Bot WhatsApp - **Must**
Como administrador del bot, quiero activar una ventana de pruebas fuera del horario de producción, para probar el bot de noche o de madrugada (por ejemplo a las 10:14 PM).
- **CA-A1.1** Dado modo prueba activo, cuando el administrador abre Opciones > Bot WhatsApp, entonces en la sección "Ventana de plantillas" ve un bloque "Ventana de pruebas (solo pruebas)" con un interruptor y el texto "Se apaga sola a las <hora de inicio de producción>".
- **CA-A1.2** Dado modo prueba activo, el bloque muestra cuántos teléfonos de prueba hay y solo sus últimos 4 dígitos (por ejemplo "2 teléfonos: ***1234, ***5678"). Nunca el número completo.
- **CA-A1.3** Dado modo prueba inactivo (lista vacía), cuando se abre la página, entonces el interruptor no se puede activar y se muestra: "Disponible solo con teléfonos de prueba configurados".
- **CA-A1.4** Dado un día normal y una hora dentro del horario de producción (por ejemplo 10:00, con producción 08:00-17:55), cuando el administrador intenta activar la ventana de pruebas, entonces se rechaza con el mensaje "Solo se puede activar fuera del horario de producción (<inicio> a <fin>)" y no cambia nada. El servidor aplica la misma regla aunque la petición llegue directa. El fin usado es el vigente según HU-A5.
- **CA-A1.5** Dada una hora fuera del horario de producción (por ejemplo 17:56 a 07:59), cuando el administrador activa el interruptor, entonces queda activa.
- **CA-A1.6** Cada activación, desactivación manual y apagado automático queda en "Historial de cambios" con autor (o "Sistema" en el apagado automático), fecha, valor anterior y nuevo.
- **CA-A1.7** Solo los administradores del bot pueden verlo y cambiarlo (mismo control que el resto de la página, ADR 006). Una petición directa de otro usuario se rechaza y no cambia datos.
- **CA-A1.8** La ventana normal no se modifica al usar la de pruebas.

#### HU-A2 Se apaga sola al empezar el horario de producción - **Must**
Como dueño, quiero que la ventana de pruebas se apague sola al empezar el horario de producción, para que en horas de producción rija siempre la regla normal.
- **CA-A2.1** Dada la ventana de pruebas activa, cuando llega la hora de inicio de producción (hoy 08:00), entonces se apaga sola a esa hora (como máximo en el siguiente ciclo del bot, 2 minutos) y desde ese momento todos los envíos siguen la regla normal.
- **CA-A2.2** Si la hora de inicio de producción se cambia en la configuración, el apagado automático usa la hora nueva.
- **CA-A2.3** Ningún envío hecho dentro del horario de producción lleva la etiqueta "Enviado en ventana de pruebas" (verificable en el Historial).
- **CA-A2.4** Para volver a probar después del fin de producción hay que activarla de nuevo (no se reactiva sola).

#### HU-A3 Solo afecta a los teléfonos de prueba y se ignora al vaciar la lista - **Must**
Como dueño, quiero que la ventana de pruebas solo se aplique a los teléfonos de prueba, para que ningún cliente real reciba mensajes fuera de horario.
- **CA-A3.1** Dado modo prueba activo y ventana de pruebas activa, cuando a las 22:14 hay una orden de un teléfono de prueba lista para su primer mensaje, entonces el mensaje sale en el siguiente ciclo del bot (máximo 2 minutos) y el Historial muestra el envío con la etiqueta "Enviado en ventana de pruebas".
- **CA-A3.2** En el mismo caso, una orden de un teléfono que no está en la lista no recibe nada (sigue omitida como hoy).
- **CA-A3.3** Dada una orden de un teléfono de prueba programada para las 08:00 del día siguiente, cuando se activa la ventana de pruebas, entonces se envía en el siguiente ciclo (máximo 2 minutos).
- **CA-A3.4** Dada la ventana de pruebas activa, cuando la lista queda vacía y se recicla la aplicación, entonces ningún envío usa la ventana de pruebas y la página muestra "Inactiva: no hay teléfonos de prueba".
- **CA-A3.5** Las respuestas del cliente de prueba (ubicación, botones, comprobantes) se atienden igual que hoy, a cualquier hora.

#### HU-A4 Reglas del bot en pruebas - **Must**
Como dueño, quiero que en pruebas solo cambie cuándo se puede enviar, para probar lo mismo que vivirá el cliente real y poder repetir pruebas el mismo día.
- **CA-A4.1** Un mensaje enviado a las 22:14 en ventana de pruebas ofrece la ruta que toca por la regla normal (v4.3): R1 del siguiente día con rutas, con su día y su hora en el texto.
- **CA-A4.2** Si el cliente de prueba envía la ubicación a las 22:20, la orden queda en R1 del día siguiente, igual que una orden real confirmada después del fin de producción.
- **CA-A4.3** Feriados: con la ventana de pruebas activa, los teléfonos de prueba reciben mensajes también en feriados. En un feriado la ventana de pruebas se puede activar a cualquier hora (ese día no hay envíos de producción) y se apaga sola al inicio del siguiente horario de producción. `[Probable]` interpretación de P1 + P2 para el feriado completo; el architect la confirma con el dueño si choca con el calendario de rutas.
- **CA-A4.4** Límite de una plantilla por celular al día: no se aplica a los teléfonos de prueba mientras la ventana de pruebas está activa. Dado un teléfono de prueba que ya recibió una plantilla hoy, cuando se crea otra orden para ese teléfono con la ventana activa, entonces recibe su primer mensaje en el siguiente ciclo (máximo 2 minutos).
- **CA-A4.5** El máximo de 3 plantillas por orden se mantiene. Para repetir una prueba después de agotar las 3 se usa otra factura (cada orden tiene su propio máximo). Si en la práctica esto impide repetir pruebas, se reporta al dueño antes de cambiarlo (no se cambia en esta iteración).
- **CA-A4.6** Corte, margen, salidas R1-R4 y plazo de 48 h no cambian.

#### HU-A5 Fin de la ventana de producción configurable - **Must**
Como administrador del bot, quiero fijar la hora de fin de la ventana de plantillas de producción, para decidir hasta qué hora se escribe a los clientes sin cambiar las rutas.
- **CA-A5.1** En Opciones > Bot WhatsApp > Ventana de plantillas, la línea "Fin" deja de ser solo lectura: el administrador puede escribir una hora o dejarla vacía.
- **CA-A5.2** Dado el fin vacío (valor por defecto y estado tras el despliegue), entonces el fin es salida de R4 menos el margen y se muestra como hoy: "Fin: 5:55 PM (salida de R4 − margen)". Si cambian R4 o el margen, el fin se recalcula solo.
- **CA-A5.3** Dado un fin fijado (por ejemplo 7:00 PM), entonces se muestra "Fin: 7:00 PM (fijado a mano)" junto con el valor calculado de referencia ("calculado: 5:55 PM"), y una acción "Usar el cálculo (R4 − margen)" que vuelve a dejarlo vacío.
- **CA-A5.4** Dado un fin fijado más tarde que R4 − margen (por ejemplo 7:00 PM con R4 a 6:00 PM), cuando a las 6:30 PM una orden recibe su primer mensaje, entonces el mensaje sale y ofrece la primera ruta disponible del día siguiente con rutas (regla v4.3), con su día y su hora; nunca una ruta de hoy cuya salida ya pasó.
- **CA-A5.5** En ese mismo caso, si el cliente envía la ubicación a las 6:40 PM, la orden queda en R1 del día siguiente.
- **CA-A5.6** Dado un fin fijado igual o anterior a la hora de inicio, cuando se guarda, entonces se rechaza con un mensaje y no cambia nada.
- **CA-A5.7** `[Probable]` Un fin fijado antes de R4 − margen (por ejemplo 4:00 PM) también se acepta: las órdenes que llegan después esperan al inicio del día siguiente, como hoy pasa después de las 17:55.
- **CA-A5.8** Cada cambio del fin (fijar, modificar o volver al cálculo) queda en "Historial de cambios" con autor, fecha, valor anterior y nuevo, y se aplica desde el siguiente ciclo del bot (máximo 2 minutos), sin reciclar la aplicación.
- **CA-A5.9** La ventana de pruebas (HU-A1 y HU-A2) usa este fin vigente para decidir qué es "fuera del horario de producción".
- **CA-A5.10** Solo los administradores del bot pueden cambiarlo (mismo control que HU-A1, CA-A1.7).

### Parte B - Historial en todas las consultas

#### HU-B1 "Traza" pasa a llamarse "Historial" con icono de reloj - **Must**
Como usuario interno, quiero que se llame "Historial" y tenga un icono de historial, para entender qué abre el botón.
- **CA-B1.1** En toda la interfaz visible (títulos, botones, avisos, mensajes de carga y de error, textos de ayuda, guías y notas de versión nuevas), las palabras "traza" y "trazabilidad" se sustituyen por "historial". Revisión de QA: 0 apariciones visibles.
- **CA-B1.2** El título del modal es "Historial de la factura"; el botón dice "Ver historial" para lectores de pantalla y como texto emergente.
- **CA-B1.3** El botón usa el icono de reloj con flecha hacia atrás (Font Awesome `fa-clock-rotate-left`) en lugar del icono actual de diagrama.
- **CA-B1.4** "Historial de cambios" de la configuración del bot no cambia de nombre.

#### HU-B2 Historial en Envío Nacional - **Must**
Como usuario interno, quiero ver el historial de cada envío nacional, para saber quién cambió su estado y cuándo.
- **CA-B2.1** Cada fila de la Consulta de Envío Nacional tiene el botón Historial, visible para quien hoy puede ver esa Consulta.
- **CA-B2.2** Desde la puesta en producción, cada cambio de estado de un envío nacional (SIN ASIGNAR, ASIGNADA, E. TERMINAL, etc.) aparece en su Historial con fecha, hora y autor.
- **CA-B2.3** Las facturas anteriores a la puesta en producción muestran el aviso "Historial parcial" y su estado actual; no se reconstruyen cambios pasados.
- **CA-B2.4** El Historial de un envío nacional no muestra chips, franjas ni acciones del bot y la pestaña "WhatsApp" del modal no aparece.
- **CA-B2.5** La Consulta de Envío Nacional no tiene columna WhatsApp ni filtros de coordinación (P4: el bot no coordina envíos nacionales).
- **CA-B2.6** Registrar el historial no cambia el comportamiento de las pantallas de Envío Nacional: 0 regresiones en sus pruebas.

#### HU-B3 Historial y coordinación en Facturas API - **Must**
Como usuario interno, quiero ver el historial y la coordinación de WhatsApp de las facturas API, para seguirlas sin cambiar de pestaña.
- **CA-B3.1** Cada fila de Facturas API tiene el botón Historial.
- **CA-B3.2** Factura API de tipo Delivery ya recibida (estado 2 o posterior): el botón abre el mismo Historial que en Entrega Domicilio (estados, bot, franjas y acciones según permisos).
- **CA-B3.3** Factura API de tipo Envío ya recibida: abre el Historial de Envío Nacional (HU-B2).
- **CA-B3.4** Factura API en Pendiente (1): el Historial muestra al menos "Recibida por la API" con fecha y hora, el estado actual de la bandeja y el texto "Aún no ingresa al almacén; el bot no la contacta todavía".
- **CA-B3.5** La tabla de Facturas API tiene columna WhatsApp: en filas Delivery ya recibidas muestra el mismo chip que en Entrega Domicilio; en las demás muestra "No aplica".
- **CA-B3.6** Facturas API tiene los mismos filtros de coordinación de WhatsApp que Entrega Domicilio; al aplicarlos solo quedan filas Delivery que cumplen el filtro, y se pueden combinar con los filtros actuales de empresa, estado y archivadas.
- **CA-B3.7** Los cambios de estado de la bandeja API (1 a 5) se registran desde la puesta en producción y aparecen en el Historial de la factura API; las anteriores muestran "Historial parcial".

#### HU-B4 Entrega Domicilio sin cambios de función - **Must**
- **CA-B4.1** Columna WhatsApp, filtros, Historial y acciones de Entrega Domicilio funcionan igual que en v2.7.0, salvo el nombre y el icono (HU-B1). 0 regresiones en las pruebas actuales.

### Parte C - Novedades y versión - **Must**
- **CA-C1** `Notas_Version.js` incluye los puntos de la sección 7 con `para: ["Interno"]`, cada uno de 120 caracteres o menos y con "Dónde:"; validados con el validador de notas del skill `release-notes` (0 infracciones). Se cambia la clave de `NOVEDADES` en `Js/Tutor.js`.
- **CA-C2** README actualizado (versión, registro de cambios, número de pruebas). Commit de la funcionalidad `feat:` (versión menor).

## 4. Fuera de alcance
- Que el bot coordine envíos nacionales (P4).
- Cambiar rutas, corte, margen, máximo de 3 plantillas, plantillas o textos del bot.
- Editar la lista de teléfonos permitidos desde la pantalla (sigue en `_secrets`).
- Usar la ventana de pruebas dentro del horario de producción.
- Reconstruir el historial de facturas anteriores a la puesta en producción.
- Historial en la vista de empresas (Cliente) y en la app del mensajero.
- Cambios en "Modo práctica".

## 5. Métricas de éxito
- El dueño recibe un primer mensaje de prueba fuera del horario de producción en 2 minutos o menos tras activar la ventana de pruebas (prueba manual en producción).
- El dueño repite la prueba el mismo día con otra factura y el mismo teléfono y recibe el mensaje en 2 minutos o menos.
- 0 envíos con la etiqueta "Enviado en ventana de pruebas" dentro del horario de producción y 0 mensajes a teléfonos fuera de la lista fuera del horario de producción, durante las pruebas y los 7 días siguientes (revisión del Historial).
- 100 % de los apagados automáticos registrados en el Historial de cambios a la hora de inicio de producción (más 2 minutos como máximo).
- Con un fin fijado a mano: 0 envíos de primer mensaje después de ese fin y 0 mensajes que ofrezcan una ruta de hoy ya salida (revisión del Historial durante 7 días).
- 100 % de las filas de Entrega Domicilio, Envío Nacional y Facturas API con botón Historial (lista de QA en las 3 pestañas).
- 100 % de los cambios de estado de envíos nacionales y de la bandeja API posteriores al despliegue presentes en su Historial (muestra de QA de 20 cambios).
- 0 apariciones visibles de "traza"/"trazabilidad".
- 0 regresiones en las suites C# y JS.

## 6. Decisiones del dueño (09/12/2026)
- **P1 Activación y caducidad:** la ventana de pruebas solo se puede activar fuera del horario de producción (después del fin, p. ej. 17:55, o antes del inicio, p. ej. 08:00) y se apaga sola a la hora de inicio de producción; en horario de producción rige siempre la regla normal. Se ignora también si la lista de teléfonos queda vacía. Sustituye la propuesta de apagarla a las 23:59.
- **P2 Feriados y límites:** en pruebas se envía también en feriados; a los teléfonos de prueba no se les aplica el límite de una plantilla por celular al día, para repetir pruebas el mismo día. El máximo de 3 plantillas por orden se mantiene; se anota que para repetir más se usa otra factura y que, si bloquea las pruebas, se vuelve a consultar.
- **P3:** se registra el historial de Envío Nacional y de la bandeja API desde el despliegue, con "Historial parcial" para las facturas anteriores.
- **P4:** confirmado: el bot no coordina envíos nacionales; Envío Nacional solo recibe Historial.
- **HU-A5 (requisito añadido):** el fin de la ventana de plantillas de producción se configura en Opciones > Bot WhatsApp; vacío = salida de R4 − margen; si es más tarde que R4 − margen, los mensajes posteriores ofrecen rutas del día siguiente (v4.3).

## 7. Notas de versión propuestas (Interno, Dónde:)
- Nuevo: "En pruebas puedes enviar mensajes del bot fuera de horario a tus celulares de prueba. Dónde: Opciones > Bot WhatsApp."
- Nuevo: "Puedes elegir hasta qué hora el bot escribe a los clientes cada día. Dónde: Opciones > Bot WhatsApp."
- Nuevo: "Ahora ves el historial de cada factura también en Envío Nacional y Facturas API. Dónde: Inicio."
- Nuevo: "Filtros de coordinación de WhatsApp en Facturas API para pedidos a domicilio. Dónde: Inicio > Facturas API."
- Mejorado: "La traza de la factura ahora se llama Historial y tiene un icono de reloj. Dónde: Inicio, columna WhatsApp."
