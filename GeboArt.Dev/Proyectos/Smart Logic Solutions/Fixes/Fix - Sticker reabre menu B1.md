---
tags: [Smart Logic Solutions, fix]
---
# Fix - Sticker reabre menu B1

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Issue #154, rama `fix/154-sticker-menu`, versión prevista 2.15.2 (parche, lo sube el CI).

## Fallo
Prueba en vivo de WhatsApp (12/12): tras plantilla T1, "No", ruta 3:30 PM a 6:30 PM, pin, B18 y B19 (Efectivo), el cliente envió 2 stickers y el bot respondió el menú B1 aunque la orden ya tenía ubicación y ruta.

## Causa raíz
- `MaquinaBot.Decidir`: el caso "tipo no soportado" solo cubría `unsupported` y `location`; el `sticker` caía en la rama por defecto.
- `DecidirComprobante` solo anotaba E45 para el sticker y dejaba continuar.
- La rama por defecto registra E13 y envía B1 (`MenuONada`) sin mirar `TienePin`.

## Arreglo
Nuevo `TiposMensaje.Reaccion = "reaction"`. Antes de la fila 10, si el tipo es sticker o reacción y todas las órdenes normales tienen `TienePin`, se registra E13 (etiqueta `STICKER` o `REACCION`) y no se responde. Sin ubicación, texto libre y comprobantes (ADR 007) no cambian.

## Pruebas
`Test_Comp_Maquina_Sticker_O_Reaccion_Con_Orden_Ubicada_No_Responde` en `Tests/WhatsAppBot/BotComprobantesTests.cs`. Suite de C#: 2138 aprobadas, 0 fallidas.

## Pendiente
Commit y PR a la espera de autorización del dueño; luego prueba en navegador/WhatsApp en development.
