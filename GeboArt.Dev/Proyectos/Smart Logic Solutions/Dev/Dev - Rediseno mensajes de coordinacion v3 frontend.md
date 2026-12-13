---
tags: [smart-logic-solutions, dev]
---
# Dev - Rediseno mensajes de coordinacion v3 (frontend F1-F7)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] | ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 014 - Rediseno mensajes de coordinacion v3|ADR 014]] | Backend: [[Dev/Dev - Rediseno mensajes de coordinacion v3 backend]] | Rama `feat/162-mensajes-coordinacion-v3` (worktree feat-162), sin commit ni push.

## Resultado
- MSBuild Debug de SLS_MVC.sln: 0 errores, 0 advertencias.
- Suite C# (harness csc del workflow): 2322 aprobadas, 0 fallidas (2318 previas + 4 del contrato QAC-1).
- Node (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): 688 aprobadas, 0 fallidas (628 previas + 60 nuevas).

## Tareas
- F1 cola "Pagos por confirmar": `Js/WhatsAppBot/WA_Pagos.js` (UMD puro + capa jQuery), `<dialog>` nativo con `showModal()`, confirmacion en linea con nota opcional (<=300), contador en el boton, integrado en `WA_Panel.js` (contador `PagosPorConfirmar`) y en `Home_Administrador.cshtml`, `_ConfiguracionRutas.cshtml`, csproj y CSS.
- F2 chip de pago (`WAChips.pago`, `PagoEstado`): POR_CONFIRMAR ambar, CONFIRMADO verde; sustituye al chip "Comprobante recibido".
- F3 traza: vistas E51, E52 (10 motivos), E53, E54 (con etiqueta), E55; B20 y B23 en E08; E53 y E55 en la pestana Estados.
- F4 Opciones: indicador "Textos en uso: version N", `<details>` con los textos v3 en solo lectura (aviso REVISAR), textos v2 deshabilitados con "Esta version ya no se usa" cuando rige la 3, columna "Version de textos" en Plantillas y actualizacion en vivo con `generacionEnUso`.
- F5 Mis entregas: `Js/Mensajero/Mensajero_Pago.js` (UMD puro: chip D-11, filtro de avisos por secuencia, motor de tiempo real con reintentos, renovacion de token y respaldo `alVolver`), integrado en `Mensajero.js`, `Mensajero.cshtml` (SignalR en carga completa y AJAX), CSS y csproj.
- F6 WCAG 2.1 AA: objetivos de 44 px, foco visible de 3 px, `aria-live` en el contador, el chip y los avisos del dialogo, texto + icono (no solo color), colores con contraste >= 4.5:1, Esc cierra el dialogo y el foco vuelve al boton.
- F7 novedades: entrada 2.16.0 en `Notas_Version.js` (validada con `validar-nota.mjs`, 0 infracciones), claves `2026-12-v2160` de Interno y Delivery en `Tutor.js`, README (registro, 2322 pruebas), pruebas de novedades sin fijar el numero de version.

## Texto de la novedad (2.16.0)
Mejorado (Interno): los mensajes nuevos al cliente se activan cuando Meta apruebe la plantilla nueva; el primer mensaje indica el dia y la lista de horarios lo muestra; el aviso de baja solo en el primer mensaje; menos mensajes (sin aviso de almacen ni nombre del mensajero); con el menu encendido el bot informa el estado; si una entrega no se completa se coordina de nuevo; trato de usted y mensajes mas cortos; version de textos visible en Opciones; chip de pago en la Consulta; historial con los avisos nuevos.
Nuevo: aviso "en ruta" con eleccion de pago (Interno); lista de pagos por confirmar (Interno); el mensajero ve al momento la confirmacion de su transferencia (Delivery e Interno).

## Desviaciones
- Confirmacion en linea dentro del `<dialog>` en lugar de SweetAlert (ADR 7.2 F1): SweetAlert y los avisos globales viven fuera de la capa superior y quedarian ocultos tras un `showModal()`.
- Sin refresco por `cambioMarca` en la cola: el hub de listas solo conecta con la ventana "Listas por ruta" abierta; la cola se refresca al abrir, con "Actualizar" y tras confirmar.
- Tipo de usuario del mensajero en las novedades y claves de `Tutor.js`: `Delivery` (el nombre real en el sistema), no "Mensajero".
- El historial no abre desde el numero de factura dentro del dialogo (el modal de Bootstrap quedaria tapado por la capa superior).
- Se agrego `signalr` a las rutas `API_URLS.mensajero` para no fijar `/signalr` si la aplicacion vive en una subruta.
- Fixture de contrato ampliado (PagoEstado, PagosPorConfirmar, GeneracionTextos, textosV3, generacionEnUso, Pagos_Por_Confirmar, BotTexto) y QAC-1 con sus respuestas.

## Pendientes
- Prueba manual en development con la generacion 3 forzada (Q5) y revision de contraste/teclado en navegador real.
- `npx modern-web-guidance@latest legacy-scan .` (Q2) no se ejecuto aqui.
