---
tags: [CheckIn, qa]
---
# QA - RLS en tablas faltantes (devfix 0.4.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix: [[Fix - rls-tablas-faltantes]]. Fecha: 2026-12-09.

## Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| La migración sigue el patrón de `20261012030000_enable_rls` | Revisión línea a línea: 6 sentencias `ALTER TABLE "X" ENABLE ROW LEVEL SECURITY;`, sin `FORCE` ni políticas; cubre exactamente las 6 tablas pedidas | OK |
| El test de guarda detecta una tabla nueva sin RLS | Copia temporal con migración `CREATE TABLE "NuevaSinRls"` sin RLS: el test falla con `['NuevaSinRls']`. Copia eliminada; el repo quedó sin cambios | OK |
| El test de guarda pasa con el repo real | `tests/rls-guard.test.ts` (3 tests) en verde | OK |
| `migrate deploy` aplica todo y deja RLS en todas las tablas | Base desechable `checkin_qa_rls`: 30 tablas, 0 sin RLS, las 6 con `relrowsecurity=true` | OK |
| La app lee y escribe las 6 tablas | Script Prisma: create, update, lectura y borrado en cascada sobre las 6 tablas con el rol `postgres` (superusuario, bypassrls) | OK |
| Un rol sin bypass no ve datos (cierre de PostgREST) | Rol de prueba sin bypass: 0 filas en `JobPosition`, `KioskOtp`, `DailyBranchCut`, también con una fila existente | OK |
| Sin regresiones | `npx tsc --noEmit` sin errores; `npm test`: 226 archivos y 3312 tests pasados (48 omitidos) más 5 de flight; `npm run test:flight`: 5 pasados; `npm run build` con salida 0 | OK |
| Versión 0.4.1 | `package.json`, raíz de `package-lock.json` (2 ocurrencias) y README coinciden | OK |

## Seguridad del ensayo
Solo se usó la base `checkin_qa_rls`, creada y eliminada al final. La lista de bases quedó con `checkin` únicamente. La base `checkin` no se tocó. El rol de prueba se eliminó. `DATABASE_URL` y `DIRECT_URL` se fijaron solo en el proceso del ensayo.

## Bugs encontrados
Ninguno.

## Observaciones (no bloqueantes)
- El test de guarda solo detecta `CREATE TABLE` con nombre entre comillas dobles, el formato que genera Prisma. Un SQL manual sin comillas no se detectaría.
- Persiste el hallazgo del Fix sobre almacenamiento efímero en Netlify (`saveDailyCutPdf`, `savePositionDocumentFile`). Es una tarea aparte.
- Pendiente: aplicar la migración a la base real, que requiere autorización del dueño.
- El README ya traía la sección del parche 0.4.1 hecha por el dev, por lo que no se modificó.

## Veredicto: **APROBADO**
