---
tags: [smart-logic-solutions, fix]
---
# Fix - Hora unica de recogida

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #100 · PR #103 · Rama `fix/100-hora-unica-recogida` · Commit `a997bfd` · Nota de versión 2.11.6 · Parche
Fecha: 11/12/2026

## Orden de fusión
#102 -> #103 -> #104 (las notas de versión 2.11.5, 2.11.6 y 2.11.7 dependen de ese orden).

## RCA
`Recogida_Config.js` enviaba "HH:mm-HH:mm" y `CN_Recogida.Guardar` exigía inicio < fin, cuando lo que se necesita es una hora única de recogida. `DELIVERY_RECOGIDA.HORARIOS` (VARCHAR(100)) lo leen `RecogidaController.Horarios` y la app del mensajero.

## Solución (sin migración)
- Formato nuevo "HH:mm|HH:mm".
- `CN_Recogida.NormalizarHorarios`: máximo 4, sin duplicados, ordenadas; los rangos antiguos pasan a su hora de inicio.
- Un input `time` por bloque en `Recogida_Config.js`; `Mensajero.js` muestra las horas en 12 h.
- Tests en `Tests/Recogida`, añadidos al CI.

## Verificación
QA y reviewer APROBADO (1882 C#, 410 JS).
