---
tags: [smart-logic-solutions, fix]
fecha: 2026-12-09
---

# Fix - Columna WhatsApp sin URLs del bot

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
QA: [[QA - Columna WhatsApp sin URLs del bot]]

## Síntoma
En la Consulta de Entrega Domicilio, la columna WhatsApp se quedaba con el esqueleto gris para siempre y el botón "Ver traza" no hacía nada.

## Causa raíz (confirmada en development.slsrd.com)
- `Views/Shared/_ConfiguracionRutas.cshtml` declara `const API_URLS` y `Js/Global.js` declara `const Global`. Un `const` de nivel superior en un script clásico es global léxico, **no** propiedad de `window`.
- Los scripts del bot (`WA_Panel`, `WA_Config_Panel`, `WA_Listas_Ruta`, `WA_Asignacion`) y `Notas_Version.js` leen `w.API_URLS` / `w.Global` → `{}` / `undefined`. `cargarCoordinacion` y `abrirTraza` salían en silencio, y los POST de la traza habrían fallado con TypeError.
- Segundo fallo: `jquery.signalR-2.4.3.min.js` se cargaba en el cuerpo de `Home_Administrador.cshtml` antes que jQuery (`main-bundle` en `_Layout`): "jQuery was not found".

## Corrección
- `window.API_URLS = API_URLS;` y `window.Global = Global;` (se conserva la `const`).
- SignalR movido a `@section scripts` y en línea solo con `@if (esAjax)`.
- Endurecimiento: timeout de 30 s, estado "Sin datos del bot", aviso si el clic no tiene id válido, try/catch por fila, botón de traza de 32 px.
- Test `wa-api-urls-global.test.js`; `Test_WhPanel_20` anclado en el texto de la nota del bot en lugar de su posición.
- Nota 2.5.1 (Interno, corregido), clave `Tutor.js` `2026-12-v253`, README.

## Verificación
Node 266/266, C# 1206/0, MSBuild Debug OK. QA APROBADO, revisión APROBADO.
Pendiente: comprobar en development tras el despliegue.

## Aprendizaje
Un script que se comparte entre vistas no debe depender de `window.X` cuando `X` se declara con `const`/`let`: hay que exponerlo explícitamente o leerlo sin `window`.
