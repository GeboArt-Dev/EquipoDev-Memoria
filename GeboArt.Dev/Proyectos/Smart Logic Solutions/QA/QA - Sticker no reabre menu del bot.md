---
tags: [smart-logic-solutions, qa]
---
# QA - Sticker no reabre el menú del bot (#154)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix: [[Fix - Sticker no reabre menu del bot]]

Rama `fix/154-sticker-menu` (12c7d33 + 346cc57, merge con development v2.20.1). Versión de novedad 2.20.2.

## Tabla de verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| Orden ya ubicada (LISTA_PARA_RUTA, EN_CONVERSACION con pin, EN_RUTA): sticker o reacción se registra (E13) y no hay respuesta | `Test_Comp_Maquina_Sticker_O_Reaccion_Con_Orden_Ubicada_No_Responde`; `MaquinaBot.cs` ~L422 | OK |
| Sin ubicación el comportamiento no cambia (B1 + E45 previo) | mismo test (sinPin) | OK |
| Órdenes mixtas (con y sin pin) mantienen B1 | mismo test (mezcla) | OK |
| Texto libre B1 intacto con pin | mismo test (texto) | OK |
| PAUSA_AYUDA mantiene E24 sin responder; SIN_COORDINACION sin cambio | `Test_Comp_Maquina_Sticker_Regresion_Estados_Y_Sticker_No_Es_Comprobante` | OK |
| Órdenes cerradas mantienen M13/E23; ubicada + cerrada no responde | mismo test | OK |
| NO_DISPONIBLE_HOY y DEVUELTA_A_SLS con pin no responden | mismo test | OK |
| Un sticker nunca es comprobante (E45 NO_ADMITIDO, `Comprobante == null`) | mismo test (st) | OK |
| Imagen con pago informado sigue siendo comprobante (con y sin pin) | mismo test (img, im2) | OK |
| Reacción conservada por el intérprete de Meta; fuera de ventana no responde | mismo test | OK |
| Traza E13 STICKER/REACCION visible | `wa-traza.test.js` (E13 STICKER o REACCION) | OK |
| Merge `WA_Traza.js` E13 conserva `MENU_APAGADO` + `STICKER` + `REACCION` | línea 244 revisada; ternario anidado completo | OK |
| Idempotencia por `message_id` | Sin cambios en `ProcesadorWebhook`: el dedupe va antes de `Decidir`; el fix solo añade una rama dentro de la máquina pura | OK (no afectada) |
| Novedades | Nota 2.20.2 «Corregido», con «Dónde:», `para: ["Interno"]`; `Tutor.js` `Interno: '2026-12-v2202'`; README (2630 pruebas y registro v2.20.2) | OK |
| Ningún test fija la versión | grep `2.20.x` en `Tests/*.cs` y `*.js`: sin coincidencias; `VERSION` y `Web.config` siguen en 2.20.1 (los sube el CI) | OK |
| Sin cambios de BD ni secretos | diff sin `.sql`, `Web.config` ni `_secrets`; sin credenciales añadidas | OK |

## Ejecución
- JS (CI: Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja, Ordenes): 943 pass, 0 fail.
- MSBuild `/restore /p:RestorePackagesConfig=true` Release: exit 0 (solo warnings previos CS0168).
- C# `WhatsAppUnitTests.exe` compilado con el script de CI: 2630 aprobados, 0 fallidos.
- Verificación visual: no aplica (sin pantalla nueva; solo texto de traza).

## Observaciones
- Los dos tests C# de regresión (incluido el de huecos de estado) ya estaban en el diff; no fue necesario añadir más tests.
- Los comprobantes de un sticker con pago informado y pin registran E45 sin responder (consistente con ADR 007).

## Bugs encontrados
Ninguno.

## Veredicto: **APROBADO**
