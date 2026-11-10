---
tags: [agendydb, fix]
fecha: 2026-11-10
estado: aprobado
---
# Correcci?n del arranque y creaci?n de proyectos

Proyecto: [[GeboArt.Dev/Proyectos/AgendyDB/AsDB|AgendyDB]].

## Causa
OnActionExecutionAsync implementa un filtro interno p?blico. MVC lo descubr?a como acci?n y trataba sus dos par?metros como cuerpos de petici?n. El registro de rutas fallaba, deteniendo toda la API antes de aceptar peticiones.

## Correcci?n
Se a?ade [NonAction] a ese m?todo en apps/api/Controllers/ScriptMigrationsController.cs. El filtro mantiene sus controles de acceso y traducci?n de errores. No cambia rutas ni contratos.

## Evidencia del desarrollador
- Repositorio limpio al comenzar.
- Regresi?n a?adida en tests/AgendyDB.Api.Tests/Program.cs: arranca Kestrel en puerto libre, registra controladores reales y utiliza SQLite aislada en memoria.
- Antes del parche: dotnet run --project tests/AgendyDB.Api.Tests falla con la misma InvalidOperationException de OnActionExecutionAsync durante MapControllers.
- Despu?s: dotnet run --project tests/AgendyDB.Api.Tests -c Release termina exit 0, PASS: 45 backend assertions.
- HTTP real: POST /api/projects devuelve 201; GET del proyecto creado devuelve 200 y nombre guardado correcto.
- El filtro conserva 403 para Origin externo y 404 para proyecto inexistente.
- No se modificaron datos existentes ni se ejecut? SQL remoto.
- README y manifiesto web/lock sincronizados a versi?n 0.0.1 en preparaci?n, correcci?n compatible desde 0.0.0 existente en manifiesto.

## L?mites y pendientes
QA independiente y revisi?n a?n pendientes. NU1903 y CA2024 preexistentes siguen presentes; no causan este bloqueo. No se ha verificado todav?a el formulario del navegador ni reiniciado procesos del usuario.

## Referencia
https://learn.microsoft.com/en-us/aspnet/core/mvc/controllers/actions?view=aspnetcore-10.0

## Arranque local restablecido
API iniciada con dotnet run --launch-profile http desde apps/api, en proceso oculto (lanzador PID 28432), sin detener procesos existentes. GET http://localhost:5055/api/projects devuelve HTTP 200 y JSON valido. No se creo ningun proyecto en la base del usuario. El frontend existente permanece funcionando. Logs temporales: %TEMP%/agendydb-api-fix.stdout.log y stderr.log.

## Cierre independiente
QA y code-review aprobados. Ver [[QA - crear-proyecto-arranque]] y [[Review - crear-proyecto-arranque]]. El arranque local ya fue restablecido; permanece sin probar el formulario contra la base habitual.

