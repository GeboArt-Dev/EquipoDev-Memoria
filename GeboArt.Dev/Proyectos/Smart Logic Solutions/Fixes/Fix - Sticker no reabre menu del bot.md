---
tags: [smart-logic-solutions, fix]
---
# Fix - Sticker no reabre el menú del bot (#154)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama `fix/154-sticker-menu`, versión de novedad 2.20.2 (sobre 2.20.1). Estado: commiteado en local, sin push.

## RCA
En `MaquinaBot.Decidir` el caso de tipo no soportado solo cubría `unsupported` y `location`. Un `sticker` (o una `reaction`) caía en la rama por defecto, que registra E13 y envía el menú B1 sin mirar si la orden ya tenía ubicación y ruta. Con el pago informado, `DecidirComprobante` solo anotaba E45 y dejaba seguir.

## Cambio
- `CapaNegocio/WhatsAppBot/MaquinaBot.cs`: nueva constante `TiposMensaje.Reaccion = "reaction"`. Si el mensaje es sticker o reacción y todas las órdenes normales tienen `TienePin` (LISTA_PARA_RUTA, EN_CONVERSACION con ubicación, EN_RUTA, etc.), se registra E13 con etiqueta `STICKER` o `REACCION` y no se responde (ni B1 ni B9). Si alguna orden no tiene ubicación, no cambia nada (texto libre, comprobantes ADR 007, PAUSA_AYUDA E24, órdenes cerradas M13/E23).
- `WA_Traza.js`: E13 muestra «Sticker (sin respuesta: orden ya ubicada)» o «Reacción (...)». Conservada la etiqueta `MENU_APAGADO` de development.
- `Notas_Version.js` (2.20.2, Interno), `Tutor.js` (`NOVEDADES.Interno = '2026-12-v2202'`), README.

## Pruebas
- C#: `Test_Comp_Maquina_Sticker_O_Reaccion_Con_Orden_Ubicada_No_Responde` y `Test_Comp_Maquina_Sticker_Regresion_Estados_Y_Sticker_No_Es_Comprobante` en `Tests/WhatsAppBot/BotComprobantesTests.cs`. Total 2630 en verde.
- JS: prueba de E13 STICKER/REACCION en `Tests/WhatsAppBot/wa-traza.test.js`. Total 943 en verde.
- Validador de notas: 0 infracciones.

## Notas de integración
Conflictos al fusionar development: solo novedades, README y el ternario de E13 en `WA_Traza.js` (se combinaron `MENU_APAGADO` y `STICKER`/`REACCION`). `MaquinaBot.cs` fusionó sin conflicto.
