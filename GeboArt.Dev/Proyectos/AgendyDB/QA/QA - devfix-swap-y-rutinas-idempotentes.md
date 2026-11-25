---
tags: [agendydb, qa]
---

# QA - DevFix: Swap de Conexiones y Rutinas Idempotentes (v0.1.5)
Proyecto: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]

## Contexto de la Validación
Remediación técnica de dos defectos críticos en AgendyDB:
1. **Colisión de objetos DDL y desincronización de nombres tras `sp_rename` en SQL Server**:
   - Error 2714 (`There is already an object named in the database`) al intentar recrear rutinas (`AddedProcs`, `AddedViews`, `AddedFunctions`).
   - Inconsistencia de nombre de catálogo vs cuerpo de script (`CREATE PROCEDURE [dbo].[old_name]` almacenado en `sys.sql_modules`).
   - Ausencia de rutinas con permisos restringidos de definición por uso de `INNER JOIN sys.sql_modules`.
2. **Reemplazo accidental en swap de conexiones y cross-mask en guardado individual**:
   - Sobreescritura permanente de una conexión sobre otra en tarjetas Origen/Destino al guardar individualmente con máscara cruzada (`••••_Origen` en Destino).
   - Pérdida de `ConnectionType` en persistencia SQLite.

---

## 1. Verificación de Suites de Pruebas

### A. Go Core Engine (`packages/core`)
- Comando ejecutado: `go test -v ./...`
- Paquetes evaluados:
  - `agendydb/core`: 22/22 PASS (0.62s)
  - `agendydb/core/connectors/sqlserver`: 3/3 suites con 22 subcasos PASS (0.60s)
  - `agendydb/core/engine`: 3/3 PASS (incluyendo `TestGeneratorRoutinesIdempotency`, `TestGeneratorRenamedRoutineHeaderNormalization` y `TestPgGeneratorRoutinesIdempotency`)
  - `agendydb/core/migrations`: 13/13 PASS (1.01s)
- **Resultado Go Core**: 41 tests principales / subtests todos en **PASS (0 fallas)**.

### B. Frontend Web (`apps/web`)
- Comando ejecutado: `npm test -- --run`
- Suites evaluadas:
  - `tests/connections-swap.test.mjs` (3 assertions de swap, cross-mask y roles normalizados)
  - `tests/script-migrations.test.mjs` (3 assertions de validación y límites)
  - `tests/foreign-key-changes.test.mjs` (4 assertions de contrato FK)
  - `tests/build-sync-payload.test.mjs` (11 assertions de exclusión granular)
- **Resultado Frontend**: **21/21 PASS (0 fallas)**.

### C. Backend API .NET (`tests/AgendyDB.Api.Tests`)
- Comando ejecutado: `dotnet run --project tests/AgendyDB.Api.Tests`
- Evaluaciones: Integración HTTP completa (Project lifecycle, ScriptMigrations state/plan/execute, 403 local restriction, 404 handling).
- **Resultado Backend**: **PASS (45 assertions superadas, 0 fallas)**.

### D. Servidor API en Vivo (Puerto 5055)
- Endpoint `GET /api/projects`: **HTTP 200 OK** (retorna proyectos existentes en SQLite).
- Endpoint `GET /api/system/ping-core`: **HTTP 200 OK** (`success: true`, comunicación con proceso Go operativa).

---

## 2. Matriz de Verificación de Criterios (Gherkin / E2E)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| **Dado** un procedimiento renombrado con `sp_rename` cuyo cuerpo interno conserve el nombre anterior, **cuando** el motor genera el script de sincronización, **entonces** normaliza la cabecera al nombre del catálogo y emite la guarda universal `IF OBJECT_ID ... DROP PROCEDURE`. | `packages/core/engine/generator_test.go::TestGeneratorRenamedRoutineHeaderNormalization` | **OK** |
| **Dado** un diff con rutinas nuevas (`AddedProcs`, `AddedViews`, `AddedFunctions`), **cuando** se ejecuta la generación en SQL Server, **entonces** emite guardas `IF OBJECT_ID ... DROP` compatibles con SQL Server 2008-2022 sin depender de `CREATE OR ALTER`. | `packages/core/engine/generator_test.go::TestGeneratorRoutinesIdempotency` | **OK** |
| **Dado** un diff con rutinas modificadas en SQL Server, **cuando** se genera el script, **entonces** emite stubs defensivos (`IF OBJECT_ID IS NULL EXEC('CREATE...')`) previos a `ALTER` para garantizar idempotencia. | `packages/core/engine/generator_test.go::TestGeneratorRoutinesIdempotency` | **OK** |
| **Dado** un diff de rutinas sobre motor PostgreSQL, **cuando** se genera el script DDL, **entonces** emite `CREATE OR REPLACE` para procedimientos y vistas. | `packages/core/engine/generator_test.go::TestPgGeneratorRoutinesIdempotency` | **OK** |
| **Dado** el usuario pulsando el botón de Swap en la UI, **cuando** se dispara la acción, **entonces** se intercambian los roles y se persiste inmediatamente vía batch atómico sin duplicar ni destruir conexiones. | `apps/web/tests/connections-swap.test.mjs::"swap intercambia posiciones en batch sin duplicar ni reemplazar una con la otra"` | **OK** |
| **Dado** una tarjeta de conexión con máscara cruzada (`••••_Origen` en Destino), **cuando** se guarda individualmente, **entonces** el backend ejecuta un swap bidireccional seguro actualizando también `ConnectionType`. | `apps/web/tests/connections-swap.test.mjs::"guardar individual con máscara cruzada no destruye la otra conexión (swap bidireccional seguro)"` | **OK** |
| **Dado** clientes enviando roles en inglés o español (`Source`/`Origen`, `Target`/`Destino`), **cuando** se procesan en API, **entonces** se resuelven con el helper de normalización canónica sin provocar 400 Bad Request. | `apps/web/tests/connections-swap.test.mjs::"compatibilidad de roles Source/Origen y Target/Destino"` | **OK** |
| **Dado** el servicio ASP.NET Core activo en puerto 5055, **cuando** se consultan `/api/projects` y `/api/system/ping-core`, **entonces** responden HTTP 200 con telemetría válida. | Smoke test HTTP en `http://localhost:5055` | **OK** |

---

## 3. Bugs Encontrados
- **Ninguno**. La implementación resuelve de raíz los defectos identificados sin introducir regresiones en las suites existentes.

---

## 4. Veredicto Final

# **APROBADO**
