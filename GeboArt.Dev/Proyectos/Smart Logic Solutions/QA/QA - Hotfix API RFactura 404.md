---
tags: [smart-logic-solutions, qa]
---
# QA - Hotfix API RFactura 404

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `hotfix/webapi-rutas-rfactura` (base origin/production 35d65b7, VERSION 2.4.6, cambios sin commitear). Fecha 2026-12-08.

## Ejecución
| Verificación | Resultado |
|---|---|
| MSBuild Debug SLS_MVC.sln | OK, 0 errores |
| Suite C# (csc Roslyn como el CI, con refs System.Web.Http y System.Net.Http) | 113 APROBADOS, 0 FALLIDOS |
| Suite node (Etiquetas, Notas, Liquidacion) | 116 pass, 0 fail |
| Alcance `git diff origin/production --stat` | 8 modificados + WebApiConfig.cs nuevo; solo el hotfix; 0 commits propios; sin restos de development ni fix/whatsapp-estado-factura |
| Worktree tras QA | git diff idéntico al inicial (no se modificó nada de producción) |

## Criterios
| Criterio | Test asociado | Resultado |
|---|---|---|
| (a) POST api/RFactura, POST api/RFactura/Consultar, PUT y POST api/RFactura/ActualizarEstado montadas | Test_WebApi_RutasRFactura_Montadas_ConSusVerbos (4 asserts) | OK |
| (a) Application_Start configura Web API antes de MVC | Test_WebApi_GlobalAsax_ConfiguraWebApiAntesDeMvc | OK |
| (b) El test falla sin el parche | Copia temporal sin la línea `GlobalConfiguration.Configure`: FAIL en el assert de Global.asax; sin WebApiConfig.cs el test no compila (referencia inexistente) | OK |
| (c) Sin colisión con rutas MVC | Revisión estática: Web.Api registra en RouteTable antes de RouteConfig; MVC solo tiene webhook/whatsapp, webhook/whatsapp/test-send y {controller}/{action}/{id}; ninguna empieza por api/; único ApiController es Api_FacturaController (DefaultApi solo resuelve controladores ApiController); no hay controlador MVC "api" | OK |
| (d) Cambio de verbo no altera contrato/validación | Diff: solo `[HttpPut]` -> `[AcceptVerbs("PUT","POST")]`; cuerpo, null-check, respuestas intactos | OK |
| (e) YAML válido; smoke test | yaml.safe_load OK; POST "{}" con -SkipHttpErrorCheck; 404 -> throw; 200/400 y otros no-404 -> pasa; reintenta 500/502/504; sin secretos (cuerpo vacío, sin tokens); paso con shell pwsh (7), compatible | OK |
| Novedades 2.4.7 (Notas_Version.js, NOVEDADES v247, README 113 pruebas y registro) | Tests/Notas 116 node en verde sin fijar versión | OK |
| Nota usuario según skill release-notes | validar-nota.mjs validar --audiencia usuario --proyecto "Smart Logic Solutions" --version 2.4.7 | FALLA menor |

## Hallazgos
1. Menor (no bloqueante): CapaPresentacionAdmin/Js/Notas_Version.js:24 — la nota de usuario mide 220 caracteres, supera el máximo de 120 por línea (validador: `[longitud] 220 > 120`, 1 infracción). Lista privada del proyecto ausente en el vault (solo reglas base). Sugerencia que valida (0 infracciones): "Volvió a funcionar el registro, la consulta y la actualización de facturas desde sistemas externos." + línea "Dónde: integración de facturas con sistemas externos." La entrada 2.4.6 ya excede igual (precedente del repo).
2. Observación: el smoke test trata 401/403/503 de Cloudflare como no-404 (pasa); solo detecta 404 real. Aceptable; no valida que la ruta responda 200 en el origen.
3. Observación: el test de rutas usa ApiExplorer; no ejercita el pipeline HTTP completo (IIS), cubierto por el smoke test post-deploy.

## Veredicto
**APROBADO** (hallazgo 1 recomendado corregir antes del merge si se quiere cumplir el skill release-notes al pie de la letra).

## Revalidación 2 (sanitización de errores SQL, 2026-12-08)
Cambio: `CapaDatos/ApiErrores.cs` (log + mensaje genérico), uso en CD_Api_Factura/CN_Api_Factura, `ErrorGenerico(ex)` en el controlador, `IncludeErrorDetailPolicy.Never`, ArgumentException de Consultar a 400.

| Verificación | Resultado |
|---|---|
| Build MSBuild Debug | OK, 0 errores |
| Suite C# (csc como CI) | 118 APROBADOS, 0 FALLIDOS |
| Suite node | 116 pass, 0 fail |
| Tests nuevos fallan sin el cambio (copia temporal con controlador de origin/production) | FAIL "el controlador no devuelve InternalServerError(ex)"; los otros 3 dependen de `ApiErrores`/política inexistentes (no compilan sin el cambio); el de BD en CI sin SQL devolvería "Error en Capa Datos: ..." y fallaría | OK |
| Mensajes de negocio y contrato {success,message} | "Acceso denegado...", "ya exista", "No se encontró la factura" intactos en CD (líneas 64, 69, 113, 118); los 3 endpoints devuelven {success,message}; 500 ahora también {success:false,message genérico} (antes cuerpo de excepción de Web API) | OK |
| Ningún camino API devuelve ex.Message/stack | Registrar/ActualizarEstado/Consultar: CD, CN y controlador usan ApiErrores; la política Never oculta ExceptionMessage/StackTrace del framework. Único ex.Message en la API: ArgumentException de Consultar, mensajes fijos de CN (líneas 69 y 71, lanzados antes del try) | OK |
| 500 a 400 en ArgumentException de Consultar | Antes: 500 por datos inválidos (EMPRESA_ID<=0, token vacío); ahora 400 con {success:false,message}. Un cliente que espera 400 ante datos inválidos queda mejor alineado; quien trataba 500 como reintentable ya no reintenta (correcto). Smoke test (`{}`) ahora recibe 400, aceptado por el workflow | OK |
| Alcance vs origin/production | 11 modificados + ApiErrores.cs y WebApiConfig.cs nuevos; solo hotfix (CD/CN de Api_Factura, csproj, workflow, JS, README, tests) | OK |
| Nota 2.4.7 y README | Texto actual "Volvió a funcionar la conexión de facturas con sistemas externos. Dónde: integración de facturas." válido (0 infracciones; hallazgo 1 anterior resuelto); NOVEDADES v247; README dice 118 pruebas en los dos sitios | OK |
| Worktree intacto | git diff idéntico antes y después | OK |

Hallazgos nuevos (menores, no bloqueantes):
- `CapaDatos/CD_Api_Factura.cs:193` y `:227` (Listar_Admin y Eliminar_Admin) aún concatenan `ex.Message`; son endpoints MVC internos de administración, fuera de la API externa; fuera del alcance del hotfix.
- `CN_Api_Factura.cs:79` y `CD_Api_Factura.cs:157` registran en log dos veces la misma excepción (CD y luego CN) y de nuevo en el controlador; solo ruido de log.

Veredicto revalidación: **APROBADO**.
