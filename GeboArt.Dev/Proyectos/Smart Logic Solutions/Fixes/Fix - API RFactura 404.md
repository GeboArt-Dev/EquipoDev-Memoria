---
tags: [smart-logic-solutions, fix]
fecha: 2026-12-08
version: 2.4.7 (prevista, hotfix desde production)
estado: QA APROBADO · Reviewer APROBADO · sin commit
---

# Fix - API RFactura 404

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · QA: [[QA/QA - Hotfix API RFactura 404]]

## Síntoma
Desde el 3-dic-2026 ~08:52 (RD), el cliente externo Almacén Inteligente RD recibe 404 «The resource cannot be found» en:
- `POST https://admin.slsrd.com/api/RFactura`
- `POST https://admin.slsrd.com/api/RFactura/Consultar`
- `POST https://admin.slsrd.com/api/RFactura/ActualizarEstado`

Los 522 (Cloudflare → origen) y el 525 de `slsrd.com` (apex) son incidencias de infraestructura aparte.

## RCA
- `CapaPresentacionAdmin/Global.asax.cs` `Application_Start` no llamaba a `GlobalConfiguration.Configure(WebApiConfig.Register)` y `App_Start/WebApiConfig.cs` no existía.
- Se perdió en el commit `8a275d7` (código recuperado por descompilación de la DLL de producción); la DLL anterior (snapshot `ce7fe02`) sí registraba Web API (`MapHttpAttributeRoutes` + `DefaultApi`).
- Sin registro, las rutas por atributo de `Api_FacturaController` no se montan → 404 en todo `/api/*`. Ya roto en `production` (v2.4.6).
- El smoke test del deploy solo probaba `/` y el webhook, por eso pasó en verde.
- `ActualizarEstado` era `[HttpPut]` (también en la DLL antigua); el cliente llama con POST.

## Parche (rama `hotfix/webapi-rutas-rfactura` desde `origin/production` 35d65b7, worktree `D:\GeboArt.Dev\SLS-hotfix-webapi`)
- Nuevo `App_Start/WebApiConfig.cs` (MapHttpAttributeRoutes + DefaultApi `api/{controller}/{id}`), incluido en el `.csproj`.
- `Global.asax.cs`: `GlobalConfiguration.Configure(...)` antes de `RouteConfig.RegisterRoutes`.
- `Api_FacturaController.ActualizarEstado`: `[AcceptVerbs("PUT","POST")]`; contrato sin cambios.
- Tests: `Test_WebApi_RutasRFactura_Montadas_ConSusVerbos`, `Test_WebApi_GlobalAsax_ConfiguraWebApiAntesDeMvc`.
- CI `backend-iis-deploy.yml`: smoke `POST {}` a `/api/RFactura/Consultar`, falla ante 404.
- Novedades 2.4.7 (Notas_Version.js, Tutor.js `NOVEDADES`, README). Nota validada con `validar-nota.mjs`: 0 infracciones.

## Verificación
- Build MSBuild Debug OK.
- C# 113/0, node 116/0. Sin el parche: 5 fallos (los tests nuevos).
- Alcance: solo el hotfix, nada de development.
- Reviewer: APROBADO, sin bloqueantes.

## Ampliación (2026-12-08, aprobada por el dueño)
- Fuga de errores SQL corregida: nuevo `CapaDatos/ApiErrores.cs` (Trace.TraceError + mensaje genérico) usado en `CD_Api_Factura.cs`, `CN_Api_Factura.cs` y `ErrorGenerico(ex)` del controlador; `IncludeErrorDetailPolicy.Never`. `ArgumentException` de Consultar → 400.
- +5 tests. QA revalidado APROBADO (C# 118/0, node 116/0). Reviewer APROBADO, 0 bloqueantes.
- CE-ORD-0123/0124/0125: el dueño confirmó que no existen en BD → el cliente puede reenviarlas al restablecer la API.

## Pendientes
- Commit `1dcd1ca` `fix(api)` (13 archivos), push y PR https://github.com/Kelor-Original-Clothing/SLS/pull/30 hacia `production`, hechos por el dueño el 2026-12-08.
- PR #30 mergeado (43075e8). Deploy run 48172689001 OK, tag v2.4.7 (release c4dea4b). Verificación en vivo: Consultar POST, ActualizarEstado PUT y POST con `{}` → 400 (ya no 404).
- Sync a development: PR https://github.com/Kelor-Original-Clothing/SLS/pull/31 (rama `chore/sync-hotfix-api-a-development`), sin conflictos, tests 118/0 y 116/0. Merge pendiente del dueño.
- La nota de [[Fixes/Fix - Facturas-API-Borrado-y-Visibilidad]] no está en origin/development (solo en ramas locales, development local 37305bf adelantado): renumerar a 2.4.8 al integrarla.
- Falta: avisar al cliente.
- [Menor] `Test_WebApi_Errores_NoFiltranDetalleDeExcepcion`: endurecer aserción a `Item2 == ApiErrores.MensajeGenerico`.
- [Menor] La excepción se registra hasta 3 veces (CD, CN, controlador).
- [Menor, fuera de alcance] `CD_Api_Factura.cs:193,227` (Listar_Admin/Eliminar_Admin, panel interno) aún devuelven `ex.Message`.
- Integración: PR del hotfix a `production`; después llevarlo a `development` (merge o cherry-pick) sin subir development a production.
- Conflicto de numeración: [[Fixes/Fix - Facturas-API-Borrado-y-Visibilidad]] también tenía la 2.4.7 prevista en development → renumerar a 2.4.8 al integrar.
- Confirmar en BD que CE-ORD-0123/0124/0125 no existen antes de pedir el reenvío.
