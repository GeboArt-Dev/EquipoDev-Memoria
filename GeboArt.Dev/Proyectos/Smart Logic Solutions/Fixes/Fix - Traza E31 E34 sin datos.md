---
tags: [smart-logic-solutions, fix]
---
# Fix - Traza E31 E34 sin datos

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Relacionado: [[Proyectos/Smart Logic Solutions/Fixes/Fix - Traza E37 ruta desconocida]]

Flujo /devfix: backend-dev ➔ qa-engineer (APROBADO) ➔ code-reviewer (APROBADO, 0 bloqueantes). Rama local `claude/traza-e31-e34` (desde origin/development v2.23.2), **sin commit**.

## RCA
- **E31** (paso silencioso a la siguiente ruta): `PlanificadorOrden.cs:312` emite solo el texto "ruta X -> Y". `ProcesadorOrden.AplicarPlan` (~606) lo guardaba como `{detalle}` y `WA_Traza.js` espera `de`/`a`, así que se mostraba el título genérico.
- **E34** (plazo 48 h del planificador): `PlanificadorOrden.cs:227` emite "PLAZO_48H/sub" y se guardaba como `{detalle}`. La traza espera `motivo`/`submotivo`, así que mostraba "sin motivo registrado". Los otros emisores de E34 (`ProcesadorOrden.cs:314/430/480`) ya enviaban `motivo`/`submotivo` y no se han tocado.

## Parche
- `ProcesadorOrden.cs:607-608`: E31 emite `{de, a, detalle}` y E34 emite `{motivo, submotivo, detalle}`.
- `WA_Traza.js`: helpers `pasoRutas` y `plazoMotivo` (patrón `rutasPromesa` del E37). Parsean `detalle` en eventos históricos; los campos reales tienen prioridad. Ante un formato inválido se muestra el título genérico. La salida se escapa con `esc`, sin riesgo XSS.
- Novedad 2.23.4 (Interno), `Tutor.js` con Interno `2026-12-v2234`, README con registro de cambios y recuento de pruebas.

## Tests
- C#: `Test_BotB9_Orden_E31_E34_Payload_Estructurado`, que falla sin el parche. Suite: 2854/2854.
- JS: 4 casos en `wa-traza.test.js` (payload real, histórico E31, histórico E34, bordes). Suite: 1158/1158.

## Pendiente (orden de fusión)
- Fusionar **primero** `fix/e37-ruta-traza` (2.23.3). Después, rebasar esta rama sobre development tras el release v2.23.3 y aplicar estos ajustes:
  - README: "sobre la 2.23.2" → "sobre la 2.23.3".
  - Conflictos: conservar las 3 ramas `else if` (E37, E31, E34) y los 3 helpers JS; nota 2.23.4 encima de 2.23.3; `Tutor` Interno `v2234`.
  - Recuentos: C# 2855; JS a medir tras el rebase.
  - Volver a ejecutar las suites.
- Si se fusiona antes que el E37, el CI le dará 2.23.3: renumerar la nota y la clave de Tutor.
