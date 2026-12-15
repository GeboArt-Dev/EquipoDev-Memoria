---
tags: [smart-logic-solutions, review]
---
# Review - Sticker no reabre menu del bot (#154)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix: [[Fix - Sticker no reabre menu del bot]] · QA: [[QA - Sticker no reabre menu del bot]]

Rama `fix/154-sticker-menu`; commits 12c7d33 (wip) y 346cc57 (merge con origin/development v2.20.1, fb28d4f). Diff revisado: `git diff fb28d4f HEAD` (7 archivos, +105/-5). Fecha: 14/12/2026.

## Veredicto: LISTO PARA MERGE
0 hallazgos bloqueantes.

## Verificación
### Lógica (`CapaNegocio/WhatsAppBot/MaquinaBot.cs:422-427`)
- `normales.All(o => o.TienePin)` nunca recibe la lista vacía: la línea 400 sale antes con `normales.Count == 0`.
- La rama va después de pin, B13 y `DecidirComprobante`: un sticker con pago informado registra E45 NO_ADMITIDO y luego E13 STICKER; nunca es comprobante.
- Fuera de la ventana de 24 h no se envía nada ni hay E13 de más (cubierto por test).
- Pausa: todas en PAUSA_AYUDA sale con E24; con mezcla, E13 solo para las normales.
- Un E13 por orden normal; el `return` evita un segundo E13.
- La deduplicación por wamid sigue en `ProcesadorEntrada` y no cambia.

### Merge
- Solo trae los 7 archivos del fix; no se perdió nada de development.
- `WA_Traza.js:244`: E13 combina SIN_RESPUESTA_INTERVALO, FUERA_DE_VENTANA, UNSUPPORTED, MENU_APAGADO, STICKER y REACCION.
- La 2.15.2 del wip se retiró; la 2.15.2 que queda es la #155 original.

### Tests
- C#: 2 métodos con 23 aserciones (2607 → 2630), positivos y negativos (sin ubicación, mezcla, texto libre, PAUSA_AYUDA, SIN_COORDINACION, orden cerrada, comprobantes, fuera de ventana, tipo «reaction»).
- JS: 1 test nuevo. Ejecutado: JS 943/943 y C# 2630/2630.

### Seguridad y reglas del repo
- Sin secretos. Nota 2.20.2 «Corregido» para Interno con «Dónde:»; `Tutor.js` `2026-12-v2202`; `VERSION` y `Web.config` sin tocar; ningún test fija la versión; README con 2630 y entrada v2.20.2.
