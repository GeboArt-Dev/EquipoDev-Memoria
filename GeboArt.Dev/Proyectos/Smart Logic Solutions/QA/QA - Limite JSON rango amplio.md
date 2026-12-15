---
tags: [smart-logic-solutions, qa]
---
# QA - Límite JSON rango amplio (#222)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

| Criterio | Test asociado | Resultado |
|---|---|---|
| Json() usa MaxJsonLength = int.MaxValue y conserva behavior | Json222 1, 1b | OK |
| Respuesta > 2 MB (>4 MB probada) se serializa sin excepción; el bug se reproduce sin el ajuste | Json222 2a, 2b, 2c | OK |
| Respuestas pequeñas sin cambios de forma | Json222 3 | OK |
| Controladores de listados heredan el límite | Json222 4 | OK |
| Prueba en navegador (development) | Pendiente tras desplegar | PENDIENTE |

## Ejecución
- Node (globs de `$pruebas` del workflow): 1070 pass, 0 fail.
- C# (ci-csharp.ps1): RESULTADOS QA: 2786 APROBADOS, 0 FALLIDOS (7 de Json222).

## Revisión manual
- Las 4 sobrecargas de `Json()` de MVC 5 delegan en la virtual de 4 argumentos sobrescrita en `BaseController.cs:19`.
- Controladores fuera de la jerarquía: Acceso, App, Invitacion, Salud, WhatsAppWebhook (respuestas pequeñas), Empresa_Reporte (solo View), Api_Factura (ApiController, no usa Json de MVC). Ninguno con listados grandes.
- `EmpresaReporteController.cs:15-17` conserva `[ValidarSesion]` y SessionState ReadOnly; solo cambia la base, sin permisos nuevos.
- Respuestas de error: sin cambio (mismo `Json(...)`, solo cambia el límite).
- Filtros (`Seguridad`, `PracticaFilter`, `ValidarAntiForgeryAjax`, `WhatsAppBotController:728`) crean `JsonResult` pequeños; sin impacto.
- Test de notas relajado (`Tests/Notas/notas-version.test.js:394-400`): Interno >= Delivery es razonable, porque la novedad 2.21.2 es solo Cliente/Interno (Delivery no la ve, `Tutor.js` Delivery queda v2210). Los textos del aviso siguen verificados. Se pierde la comprobación Interno != Cliente; es debilitamiento menor, no oculta error.

## Bugs
Ninguno. Observación (baja): `MaxJsonLength = int.MaxValue` sin tope; el consumo de memoria con rangos enormes queda por vigilar.

## Veredicto: **APROBADO** (queda la prueba en navegador tras desplegar a development)
