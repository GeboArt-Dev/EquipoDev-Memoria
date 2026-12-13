---
tags: [Smart Logic Solutions, qa]
---
# QA - Sticker reabre menu B1 (issue #154, v2.15.2)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Sticker/reaccion con todas las ordenes normales con pin (LISTA_PARA_RUTA, EN_CONVERSACION, EN_RUTA): sin respuesta, evento E13 | `Test_Comp_Maquina_Sticker_O_Reaccion_Con_Orden_Ubicada_No_Responde` (6 combinaciones, con y sin pago informado) | OK |
| 1b. Idem NO_DISPONIBLE_HOY y DEVUELTA_A_SLS con pin, orden ubicada + cerrada, fuera de ventana, tipo `reaction` de Meta conservado por el interprete | `Test_Comp_Maquina_Sticker_Regresion_Estados_Y_Sticker_No_Es_Comprobante` (nuevo, QA) | OK |
| 2. Alguna orden sin ubicacion: B1 como antes | mismo test (orden sin pin y mezcla con/sin pin) | OK |
| 3. Texto libre y comprobantes (imagen/PDF, ADR 007) sin cambio; el sticker nunca es comprobante (E45) | ambos tests (texto con pin sigue B1; imagen con pago informado con y sin pin sigue como comprobante) | OK |
| 4. PAUSA_AYUDA, SIN_COORDINACION, cerradas: comportamiento anterior (E24, E13, M13/E23) | test nuevo QA | OK |
| 5. Suite verde, novedades y README coherentes | CI local: C# 2151/0, node 620/0; `Notas_Version.js` 2.15.2 y `Tutor.js` v2152 | OK |

## Pruebas ejecutadas
- MSBuild Debug: compila sin errores.
- WhatsAppUnitTests (compilacion igual al workflow): 2151 aprobados, 0 fallidos.
- `node --test` con los mismos directorios del workflow: 620 aprobados, 0 fallidos.
- Tests anadidos: `Test_Comp_Maquina_Sticker_Regresion_Estados_Y_Sticker_No_Es_Comprobante` (13 aserciones) en `Tests/WhatsAppBot/BotComprobantesTests.cs`. README ajustado de 2138 a 2151 pruebas.

## Bugs
Ninguno bloqueante.
- Observacion (baja): con ordenes NO_DISPONIBLE_HOY o DEVUELTA_A_SLS con pin, el sticker tambien queda en silencio (son "normales"); coherente con la regla del fix y cubierto por test.
- Observacion (baja): con un sticker y una orden PAUSA_AYUDA junto a una normal con pin, solo se registra E13 de la normal (no E24 de la pausa); sin impacto funcional.

## Veredicto: **APROBADO**
