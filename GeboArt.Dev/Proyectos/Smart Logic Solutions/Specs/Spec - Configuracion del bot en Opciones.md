---
tipo: spec
proyecto: Smart Logic Solutions
feature: configuracion-bot-en-opciones
estado: pendiente-aprobacion
fecha: 2026-12-09
tags: [smart-logic-solutions, spec]
---

# Spec - Configuracion del bot en Opciones

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Antecedentes: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX - Bot WhatsApp y trazabilidad por factura]] (§4.5) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 - Bot WhatsApp coordinacion de entrega]]

Decisión del dueño (09/12/2026): la configuración del bot no vive dentro de un módulo operativo. Pasa a una entrada propia "Bot WhatsApp" del menú lateral "Opciones".

## 1. Objetivo
Hoy la configuración del bot solo se abre desde el botón "Bot WhatsApp" de la barra `.wa-accesos` en Inicio A. > Entrega Domicilio > Consulta. Esa pantalla operativa diaria solo maneja facturas a domicilio, así que la configuración global queda escondida en un módulo que no le corresponde.
El cambio beneficia a los administradores (Interno con `HOME_ADMINISTRATIVO`, `esAdministrador_Bot`): tendrán la configuración en Opciones, junto a Configuración, Delivery, Empresas y Comprobante fiscal. La Consulta conserva solo lo operativo.

## 2. Historias, criterios de aceptación y prioridad

### HU-01 Entrada "Bot WhatsApp" en Opciones — **Must**
Como administrador, quiero una entrada "Bot WhatsApp" en el menú Opciones, para encontrar la configuración del bot donde está el resto de la configuración.
- **CA-01.1** Dado un usuario Interno con `esAdministrador_Bot = true`, cuando abre el menú lateral "Opciones", entonces ve la entrada "Bot WhatsApp" junto a Configuración, Delivery, Empresas y Comprobante fiscal.
- **CA-01.2** Dado un usuario sin `esAdministrador_Bot` (Interno no admin, Cliente o Delivery), cuando abre el menú, entonces la entrada "Bot WhatsApp" no aparece en el HTML generado (0 elementos), no solo oculta con CSS.
- **CA-01.3** Dado un administrador, cuando pulsa la entrada, entonces la página se carga por el mismo mecanismo `ajax-link` que las demás entradas de Opciones, sin recargar la página completa, y la entrada queda marcada como activa.

### HU-02 Página de configuración con el mismo contenido y comportamiento que el modal — **Must**
Como administrador, quiero que la nueva página haga todo lo que hoy hace el modal, para no perder ninguna función con el cambio.
- **CA-02.1** Dado un administrador en la página, cuando se carga, entonces muestra estas secciones con los mismos valores que devolvería hoy el modal: Estado del bot (encendido/apagado), Ventana de plantillas, Rutas R1-R4 (salidas), Feriados, Avanzadas, Plantillas (pausar/reanudar) e Historial de cambios.
- **CA-02.2** Dado un cambio válido en cualquier sección, cuando el administrador guarda, entonces el valor queda guardado, se ve al recargar la página y aparece una entrada nueva en Historial de cambios con autor y fecha. Las validaciones y los mensajes de error son los mismos que hoy.
- **CA-02.3** Dado que el administrador abre Feriados, cuando agrega, edita o elimina un feriado, entonces la operación funciona igual que hoy (incluido su modal secundario) y al cerrarlo la página principal sigue en el mismo estado y en la misma posición.
- **CA-02.4** Dados dos administradores que editan la misma configuración, cuando el segundo guarda sobre una versión desactualizada, entonces se aplica el mismo control de concurrencia que hoy: se rechaza con el mismo mensaje y no se pisa el cambio del primero.
- **CA-02.5** Dado que se pausa o reanuda una plantilla, cuando se confirma, entonces el estado cambia igual que hoy y queda registrado en el historial.
- **CA-02.6** Las pruebas automáticas actuales de la configuración del bot (C# y JS) siguen en verde: 0 regresiones.

### HU-03 Control de acceso en el servidor — **Must**
Como dueño, quiero que solo los administradores puedan ver y cambiar la configuración del bot, aunque alguien conozca la URL, para proteger la operación.
- **CA-03.1** Dado un usuario sin `esAdministrador_Bot`, cuando pide directamente la URL de la página (carga directa o por AJAX), entonces el servidor no devuelve el contenido y responde con el mismo rechazo que las demás páginas restringidas de Opciones.
- **CA-03.2** Dado un usuario sin `esAdministrador_Bot`, cuando llama directamente a cualquier endpoint de lectura o guardado de la configuración, feriados, plantillas o historial, entonces la petición se rechaza en el servidor y no cambia ningún dato (verificable comparando la configuración y el historial antes y después).
- **CA-03.3** Dado un usuario sin sesión, cuando pide la URL, entonces se le redirige al inicio de sesión, igual que en el resto del sistema.

### HU-04 La Consulta conserva solo lo operativo — **Must**
Como operador de la Consulta de Entrega Domicilio, quiero que esa pantalla muestre solo herramientas del día a día, para trabajar sin controles de configuración global.
- **CA-04.1** Dado cualquier usuario en Inicio A. > Entrega Domicilio > Consulta, cuando se carga, entonces el botón "Bot WhatsApp" que abre la configuración no aparece y el modal `#waModalConfig` no existe en esa pantalla.
- **CA-04.2** Dado un usuario con acceso hoy a "Listas por ruta", cuando entra en la Consulta, entonces "Listas por ruta" sigue visible y funciona igual que hoy.
- **CA-04.3** Dada una plantilla en pausa, cuando un administrador entra en la Consulta, entonces el aviso de plantillas en pausa se muestra con las mismas condiciones y el mismo texto que hoy.
- **CA-04.4** El indicador "Envío automático: apagado/encendido" se trata según lo que decida el dueño en la pregunta P1. Mientras tanto no se elimina.

### HU-05 "Revisar plantillas" lleva a la sección Plantillas — **Must**
Como administrador, quiero que "Revisar plantillas" del aviso me lleve a la nueva página en la sección Plantillas, para resolver la pausa sin buscarla.
- **CA-05.1** Dado el aviso de plantillas en pausa en la Consulta, cuando el administrador pulsa "Revisar plantillas", entonces se abre la página "Bot WhatsApp" de Opciones con la sección Plantillas visible en pantalla, sin desplazarse a mano, y la entrada del menú queda activa.
- **CA-05.2** Dado el enlace directo a la sección Plantillas, cuando se abre en carga directa del navegador (URL pegada o recarga con F5), entonces el resultado es el mismo que por navegación AJAX.

### HU-06 Funciona en carga directa y en navegación AJAX — **Must**
Como administrador, quiero que la página funcione igual si llego por el menú o si recargo el navegador, para no encontrar la pantalla rota.
- **CA-06.1** Dada la página abierta por `ajax-link`, cuando se guarda, se abre Feriados, se pausa una plantilla o se consulta el historial, entonces todo funciona sin errores en la consola del navegador.
- **CA-06.2** Dada la página abierta por carga directa (URL o F5), cuando se hacen las mismas acciones, entonces el resultado es idéntico y tampoco hay errores en la consola.
- **CA-06.3** Dado un administrador que entra, sale a otra entrada de Opciones y vuelve 3 veces, cuando guarda una vez, entonces se envía una sola petición de guardado (sin manejadores duplicados) y se crea una sola entrada en el historial.

### HU-07 Novedades y versión — **Must**
Como usuario administrador, quiero ver un aviso de novedades que explique dónde está ahora la configuración del bot, para encontrarla sin pedir ayuda.
- **CA-07.1** `CapaPresentacionAdmin/Js/Notas_Version.js` incluye una entrada en lenguaje sencillo (Mejorado, con "Dónde: Opciones > Bot WhatsApp"), limitada con `para: ["Interno"]` o al grupo que se decida en P3.
- **CA-07.2** Se cambia la clave de `NOVEDADES` en `Js/Tutor.js` para que el aviso se muestre de nuevo al iniciar sesión.
- **CA-07.3** El `README.md` se actualiza: versión actual, registro de cambios y número de pruebas. Los tests de novedades (`Tests/Notas`, `Test_Notas*`) pasan sin fijar el número de versión.
- **CA-07.4** El commit de la funcionalidad es de tipo `feat:` (sube la versión menor en el CI). Un commit posterior que solo toque novedades, README o tests es `docs(...)` o `chore(...)`.

## 3. Fuera de alcance
- Cambiar reglas, valores, validaciones o textos de la configuración del bot (solo cambia el lugar).
- Cambiar "Listas por ruta", la columna WhatsApp, la traza por factura o el contenido de los avisos de la Consulta.
- Nuevos permisos o roles: se reutiliza `esAdministrador_Bot` sin cambios.
- Acceso a la configuración para usuarios Cliente o Delivery.
- Rediseño visual del menú Opciones.

## 4. Métricas de éxito
- 100 % de las funciones del modal actual (7 secciones + feriados + concurrencia + historial) disponibles en la página. Se verifica con una lista de comprobación de QA de 10 de 10.
- 0 apariciones del botón de configuración y de `#waModalConfig` en la Consulta.
- 0 respuestas con contenido o cambios de datos en las peticiones de no administradores a la página y a sus endpoints (prueba automática por endpoint).
- 0 errores de consola en la carga directa y en la navegación AJAX (revisión manual de QA).
- 0 regresiones en las suites C# y JS existentes.

## 5. Preguntas abiertas
- **P1** ¿El indicador "Envío automático: apagado/encendido" se queda en la Consulta como estado de solo lectura (sin abrir la configuración), se mueve solo a la página nueva o se elimina? Si se queda: ¿lo ven todos los usuarios de la Consulta o solo los administradores? ¿Al pulsarlo lleva a la página nueva?
- **P2** Si un no administrador pulsa un enlace antiguo o guardado a la configuración (por ejemplo, el enlace directo a Plantillas), ¿qué debe ver: el rechazo estándar, un mensaje "No tienes permiso" o una redirección al inicio?
- **P3** ¿El aviso de novedades lo ven todos los Internos o solo los administradores del bot? (`para` hoy filtra por tipo de usuario, no por permiso.)
- **P4** ¿Dónde va la entrada "Bot WhatsApp" dentro de Opciones (posición respecto a Configuración, Delivery, Empresas y Comprobante fiscal) y qué icono lleva?
- **P5** ¿El aviso de plantillas en pausa debe aparecer también en la página nueva, además de en la Consulta?

## Aprobación del dueño (09/12/2026)

APROBADA. Respuestas a las preguntas abiertas:
- **P1:** el indicador "Envío automático: apagado/encendido" se queda en la Consulta como estado de solo lectura, visible solo para administradores; al pulsarlo lleva a Opciones > Bot WhatsApp.
- **P2:** un usuario sin permiso que abre un enlace guardado ve el aviso estándar de "No tienes permiso" del sistema.
- **P3:** la nota de versión es para todo el personal interno (`para: ["Interno"]`).
- **P4:** la entrada va justo debajo de Configuración en Opciones, con el icono de WhatsApp.
- **P5:** el aviso de plantillas en pausa también se muestra en la nueva página, arriba de la sección Plantillas.
