---
tags: [smart-logic-solutions, review]
---
# Review final - Rediseño Cierre de caja entrega 2 (v2.20.0)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #136 · Rama `feat/136-entrega2-transferencias` (HEAD 121586c) · Sigue a [[Review - Rediseño Cierre de caja entrega 2]]

## Veredicto: CAMBIOS REQUERIDOS (0 Bloqueantes, 1 Mayor)

CI local: MSBuild Release OK; `DbMigrator validate` OK (44); C# 2606/0; JS 934/934.

Verificado: Anular inalcanzable (API, rutas, JS, SP borrados en 044); Confirmada→No recibida solo admin en SQL y Rehacer nivel ADMIN; 043/044 repetibles, sin objetos compartidos con la 042 de development, `.pre043` iguales a la última definición; merge sin pérdidas (Stitch, Mensajero.css, Tutor `v2200`); `esc()`, Dapper parametrizado, sin secretos.

## Hallazgos
- **[Mayor] M2 (sigue)** `Caja_Recepcion_Transferencias.js:104` + `Cierre_CajaVista.cs:615`: "Recibir todas" a ciegas muestra "Deberá entregar RD$ X" con `porConfirmar[].monto`, que el servidor envía siempre. E2-19 no lo detecta (fuerza null).
- **[Menor]** `Cierre_CajaVista.cs:173,187`: Verificar envía `monto` y total de no recibidas sin mirar si el día está revelado.
- **[Menor]** `Cierre_Caja_Transferencias.js:128`: resto de `data.puedeAnular`.
- **[Menor]** README v2.20.0 (l. 287): "migración 043" → 044; "Novedades 2.19.0/v2190" → 2.20.0/`v2200`.
- **[Menor]** `Cierre_CajaController.cs:448`: confirmada→no recibida sin control de admin en controlador ni constancia de acceso al 51136.
- **[Menor] m4 (sigue)** `MensajeroController.cs:92` POST sin anti-CSRF (patrón del controlador).
