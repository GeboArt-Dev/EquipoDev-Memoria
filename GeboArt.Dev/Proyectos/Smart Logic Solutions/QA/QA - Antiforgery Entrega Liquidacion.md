---
tags: [SLS, qa]
---
# QA - Antiforgery Entrega Liquidacion

Proyecto: [[SLS]] · Rama development (sin commit) · Fecha 2026-12-05

## Alcance
Filtro `ValidarAntiForgeryAjaxAttribute` en los 6 POST de `Entrega_LiquidacionController`, header `RequestVerificationToken` en los JS del módulo y `@Html.AntiForgeryToken()` en las vistas. La tarea (a) (toggle "No cobrar envios", migración 009) se comprobó solo como no regresión.

## Verificación
| Criterio | Test / evidencia | Resultado |
|---|---|---|
| CA1 Todo POST con filtro, GET intacto, otros controladores sin cambios | Test_Antiforgery_Controlador_TodoPostValidaToken (reflexión, 6 POST). `Entrega_Liquidacion_Consultar` sigue `[HttpGet]` sin filtro. `git status`: solo ese controlador modificado | OK |
| CA2 Todo POST envía token; el input existe antes del POST | Test_Antiforgery_Js_TodoAjaxPostEnviaToken + Test_Antiforgery_Vistas_EmitenToken. Revisión manual: `Entrega_Liquidacion()` devuelve `PartialView()` y el token queda antes de los `<script>` (cshtml:20 vs 227-229). `_Registrar_Entrega_Liquidacion` se carga con `Global.cargarFormularioDinamico` (Global.js:183) y el callback corre tras `.html(html)`. Los DataTables POST (Registrar.js:162 y 218) se inicializan al pulsar Generar, con el token ya en el DOM. Los demás DataTables son GET. `Liquidacion_Vieja.js` no se carga desde ninguna vista (código muerto) | OK |
| CA3 Filtro correcto | Arnés con HttpContext simulado y AntiForgery real (ver CA5). Ausencia de cookie o token da 403 JSON, no 500. CookieName `__RequestVerificationToken` leído de `AntiForgeryConfig`. Solo captura `HttpAntiForgeryException`. Los éxitos no se alteran (Result null, status 200) | OK |
| CA4 Compila y suite verde | MSBuild Debug de SLS_MVC.sln sin errores. Suite compilada con csc en scratchpad: 59 APROBADOS, 0 FALLIDOS (incluye 3 tests Antiforgery y los 3 de la 009) | OK |
| CA5 Filtro ejercitado | `scratchpad/qa/H.cs`, 8 casos: sin cookie ni token (403), cookie sin token (403), token sin cookie (403), par válido por header (pasa), par válido por Form (pasa), token de otra cookie (403), token basura (403), cookie basura (403). 8/8 | OK |
| No regresión de (a) | Tests Liquidación 009 (3) en verde; toggle `swNoCobrar_Envios_LiqDirecta` y `cobraEnvios()` presentes en Registrar.js y la vista | OK |

## Hallazgos (ninguno bloqueante)
1. Menor. El 403 no se muestra con su mensaje. Los `error:` de los POST ignoran la respuesta y muestran "No se pudo conectar con el servidor" (Entrega_Liquidacion_Registrar.js:141, 405; Entrega_Liquidacion.js:394, 559). `Layout.js:2-8` solo gestiona 401. El usuario con la sesión expirada no recibe la indicación de recargar. Sugerencia: leer `xhr.responseJSON.message` cuando `xhr.status === 403`.
2. Menor. Los DataTables POST (Registrar.js:162 y 218) no tienen `error`, así que ante un 403 saldría el alert por defecto de DataTables.
3. Informativo. El filtro no pone `Response.TrySkipIisCustomErrors = true` (ValidarAntiForgeryAjaxAttribute.cs:36). Bajo IIS, el cuerpo JSON del 403 puede sustituirse por la página de error. El JS no lee el cuerpo, así que no afecta al comportamiento, pero sí al hallazgo 1.
4. Informativo. El test JS solo comprueba que la línea siguiente a `type: "POST"` contenga el header. Es frágil ante reordenamientos.
5. Verificación manual pendiente (requiere IIS y sesión): con login real (FormsIdentity) cargar Liquidaciones, generar resumen y registrar. Esperado: 200. Con la cookie borrada: 403.

## Veredicto
**APROBADO**
