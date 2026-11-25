---
tags: [agendydb, fix]
---
# Fix - Intercambio de Posición entre Bases de Datos (v0.1.4)
Índice: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]

## RCA
- `apps/web/src/App.tsx:261` (`handleSwap`): El intercambio de conexiones en UI solo mutaba el estado en memoria y dejaba tarjetas con máscaras cruzadas (`••••_Origen` en Destino o viceversa).
- `apps/web/src/App.tsx:223` (`saveMutation`) y `apps/api/Controllers/ProjectController.cs:1002` (`SaveConnection`): Al guardar una de las tarjetas individualmente tras el swap o usar máscaras cruzadas, el endpoint individual copiaba la cadena de la otra tarjeta pero no actualizaba la referenciada. Al invalidar queries, ambas tarjetas quedaban con la misma base de datos, destruyendo y sobrescribiendo permanentemente la otra conexión.
- `apps/api/Controllers/ProjectController.cs:969,1020`: `ConnectionType` no se persistía en updates de conexiones existentes en SQLite (`ProjectRepository.cs`).

## Parche Mínimo
- `apps/web/src/App.tsx`:
  - `handleSwap`: Intercambia estados locales y dispara `swapMutation` inmediatamente hacia `/connections/batch` de forma atómica.
  - `saveMutation`: Al guardar individualmente ("Guardar Origen" o "Guardar Destino"), despacha ambas tarjetas atómicamente en batch para evitar desincronizaciones de máscaras.
- `apps/api/Controllers/ProjectController.cs`:
  - `RoleMatches`: Helper de coincidencia canónica de roles (`Origen`/`Source`, `Destino`/`Target`).
  - `SaveConnection`: Soporte para swap bidireccional seguro ante máscaras cruzadas (`roleFromMask != request.ConnectionRole`), actualizando también `ConnectionType`.
  - `SaveConnectionsBatch`: Coincidencia de roles normalizada y actualización completa de `ConnectionType`.
- `apps/api/Infrastructure/ProjectRepository.cs`: `ON CONFLICT(Id) DO UPDATE SET ConnectionType = excluded.ConnectionType`.

## Tests
- `apps/web/tests/connections-swap.test.mjs` (en `npm test`):
  1. `swap intercambia posiciones en batch sin duplicar ni reemplazar una con la otra`: PASS.
  2. `guardar individual con máscara cruzada no destruye la otra conexión (swap bidireccional seguro)`: PASS.
  3. `compatibilidad de roles Source/Origen y Target/Destino`: PASS.
- Suite web completa: 21/21 PASS (`npm test`).
- Backend suite: 45/45 PASS (`dotnet run --project tests/AgendyDB.Api.Tests`).

## Verificación
- Lint: 0 errores (`npm run lint`).
- Build web: OK (`npm run build`).
- Build API: OK (`dotnet build apps/api`).
- Versión actualizada: 0.1.3 -> 0.1.4 en `VERSION`, `README.md`, `apps/web/package.json`.
