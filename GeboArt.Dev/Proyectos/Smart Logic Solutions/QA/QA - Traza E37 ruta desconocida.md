---
tags: [Smart Logic Solutions, qa]
---
# QA - Traza E37 ruta desconocida (v2.23.3, /devfix)

[[Proyectos/Smart Logic Solutions/Inicio]]

Rama `fix/e37-ruta-traza` (árbol de trabajo, sin commit). Ignorados: `Startup.cs` y `scripts/sql/*.sql` (ajenos).

## Ejecución
- MSBuild Debug de `SLS_MVC.sln`: compila sin errores.
- Suite C# como el CI (csc + `WhatsAppUnitTests.exe`): 2853 APROBADOS, 0 FALLIDOS.
- `node --test` con los globs del CI: 1157 pass, 0 fail (1156 del dev + 1 de QA).

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. E37 nuevo muestra R1 y "Pasa a R2" con datos reales | `Test_BotB9_Orden_E37_Payload_Ruta_Y_Siguiente` (C#, ruta=1, siguiente=2, detalle conservado) + JS "E37: payload real del backend" | OK |
| 2. E37 histórico con solo `detalle` | JS "E37 historico: solo detalle 'ruta X -> Y'" | OK |
| 3. `detalle` ausente/malformado no rompe | JS "E37 bordes (QA)": `{}`, null, número, objeto, "", "ruta -> ", "ruta a -> b", JSON inválido, sin DatosJson, precedencia de ruta/siguiente, ruta 0 | OK (cae a R?) |
| 4. Sin regresión | C# 2853/0, JS 1157/0 (incl. `Tests/Notas`, `Test_Notas*`) | OK |
| 5. Reglas AGENTS.md | VERSION=2.23.2 y Web.config sin tocar; novedad 2.23.3 con "Dónde: WhatsApp › Traza", lenguaje sencillo, `para: ["Interno"]`; clave Tutor `2026-12-v2233`; tests no fijan versión | OK |

## Tests añadidos por QA
- `Tests/WhatsAppBot/wa-traza.test.js`: "E37 bordes (QA): detalle ausente, nulo, numerico, malformado, parcial y precedencia de ruta/siguiente".

## Bugs / hallazgos
1. (Menor, corregido por QA en README) `README.md` línea de CI decía "2852 pruebas de WhatsAppUnitTests.exe"; real 2853. El conteo JS del registro v2.23.3 decía 1156; real 1157 con la prueba de QA. Ambos ajustados, y el registro cita tres pruebas JS. El README del dev no cubría el conteo JS de v2.23.2 (1154): coherente con 1156-2.
2. (Observación, no bloqueante) El regex `ruta\s*(\d+)\s*->\s*(\d+)` depende del formato de texto del planificador; los eventos nuevos ya llevan campos estructurados, así que solo afecta a históricos.

## Veredicto: **APROBADO**
