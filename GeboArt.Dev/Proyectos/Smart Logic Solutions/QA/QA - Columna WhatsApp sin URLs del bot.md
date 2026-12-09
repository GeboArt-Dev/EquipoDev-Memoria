---
tags: [smart-logic-solutions, qa]
---
# QA - Columna WhatsApp sin URLs del bot

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| AC1 window.API_URLS expone whatsapp_bot.coordinacion y traza | Evaluado en Node con vm sobre el script real de `_ConfiguracionRutas.cshtml` (Razor sustituido): con el fix `typeof window.API_URLS === object`, congelado, `coordinacion` y `traza` definidos. Sin la línea el resultado es `undefined` (reproduce el bug). Test `Tests/WhatsAppBot/wa-api-urls-global.test.js`. | OK |
| AC2 SignalR una sola vez tras jQuery (completa) y una vez (AJAX) | Estático: `@section scripts` único en la vista (nivel superior); `_Layout` lo renderiza (`RenderSection("scripts")`, línea 291) tras main-bundle (línea 272). El `<script>` del cuerpo solo bajo `@if (esAjax)`; con Layout=null la sección no se renderiza. Total 1 por modo. `$.hubConnection` se usa de forma diferida (WA_Listas_Ruta.js:41). | OK |
| AC3 Fallo/timeout muestra "Sin datos del bot"; clic con id inválido avisa | `htmlColumna` modo error = "Sin datos del bot"; `$.ajax` timeout 30 s -> `.fail` -> modo error; `procesarCoordinacion` nunca lanza; `abrirTraza` con id/URL inválido llama a `avisar("warning")`. Tests unitarios en wa-chips.test.js (procesarCoordinacion, idTraza). La parte de UI/swal solo verificada por lectura de código (sin navegador). | OK |
| AC4 Sin regresión en usuarios de API_URLS | `const API_URLS = Object.freeze(...)` intacto; los usos con `API_URLS` desnudo siguen resolviéndose en el script global; solo se añade `window.API_URLS`. | OK |

## Ejecución
- `node --test Tests/`: 265 pruebas, 265 OK, 0 fallos.
- MSBuild Debug de SLS_MVC.sln: compila sin errores (las vistas Razor no se compilan en este build; la sintaxis se revisó a mano).
- Runner C# del CI (WhatsAppUnitTests.cs): no ejecutado; el cambio solo toca JS/CSS/vistas.
- No se probó en navegador contra development.slsrd.com.

## Bugs encontrados
Ninguno bloqueante. Observación menor (sin severidad de rechazo): el cuerpo de la vista se renderiza antes que `_ConfiguracionRutas`, pero `urls()` lee `w.API_URLS` de forma diferida, así que no afecta.

## Veredicto: APROBADO
