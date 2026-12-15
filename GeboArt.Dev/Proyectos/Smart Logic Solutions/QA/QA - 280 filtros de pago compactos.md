---
tags: [Smart Logic Solutions, qa]
---
# QA - 280 filtros de pago compactos (v2.31.3)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Ejecución: JS `node --test` sobre todos los `*.test.js` de Tests: 1281 pass / 0 fail. C# como el CI (MSBuild Release + csc + WhatsAppUnitTests.exe): 3277 aprobados / 0 fallidos. No se añadieron tests (la cobertura existente cubre los criterios).

| Criterio | Test asociado | Resultado |
|---|---|---|
| Control único «Filtros de pago» sustituye las 3 filas de chips | wa-pago-metodo: "un solo control Pago con selects, conteos, insignia y Limpiar"; test de ausencia de `data-wa-pago-filtro` | OK |
| Botón con aria-expanded/aria-controls | mismo test (regex toggle→waPagoPanel, true/false) | OK |
| Insignia con nº de filtros activos y aria-live | mismo test (`waPagoN`, aria-live, aria-label "2 filtros…"/"0 filtros…") + `nFiltrosPago` 0 y 3 | OK |
| «Limpiar» (deshabilitado con 0 filtros, restablece los 3 filtros) | mismo test (disabled con 0) + test de código `cons.filtro.incidencia = false` | OK |
| Panel con select Método, select Transferencia y check Incidencia con label | mismo test | OK |
| Conteos en opciones; las de 0 atenuadas y al final salvo la seleccionada | "opciones con 0 al final y atenuadas, salvo la elegida" | OK |
| Lógica coincide/contadores/cons.filtro sin cambios | tests existentes de filtros (coincide, contadores, mensajeVacio) en verde | OK |
| Chips de Coordinación WhatsApp sin cambios | wa-filtros.test.js y WA_Chips.js sin diff | OK |
| Visible a 800 px | Revisión de CSS: flex-wrap, campos `flex:1 1 12rem`, objetivos 44 px (sin prueba visual en navegador) | OK (revisión estática) |
| Novedad 2.31.3, clave NOVEDADES, README; VERSION/Web.config sin tocar; sin migración | Tests/Notas y C# Test_Notas* en verde; `git status` sin VERSION/Web.config | OK |

Casos borde revisados: Limpiar con 0 filtros (botón `disabled`, no dispara); panel abierto se conserva al repintar (`cons.abierto` en estado); foco tras repintar se restaura por id (select, check, toggle) y tras Limpiar va a `#waPagoToggle`; escape HTML en opciones (`esc` en value y texto); combinaciones de filtros por `coincide` sin cambios.

## Bugs / observaciones
- B1 (Baja, accesibilidad): la insignia `role="status" aria-live="polite"` está dentro del `<button>` y se recrea con `.html()` en cada repintado; una región viva re-creada y anidada en un botón no suele anunciarse. El criterio se cumple por marcado; el anuncio real no está garantizado. Sugerencia: región viva fija fuera del botón y solo actualizar su texto. No bloqueante.
- Sin prueba de comportamiento DOM (foco/abierto) en JS: se verifican por código y marcado, no por ejecución en navegador.

## Veredicto: **APROBADO** (con B1 como observación)
