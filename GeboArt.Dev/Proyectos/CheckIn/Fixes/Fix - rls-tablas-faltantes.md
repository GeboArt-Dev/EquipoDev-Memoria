---
tags: [CheckIn, fix]
---
# Fix - RLS en tablas faltantes (v0.4.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Origen: Q-13 del ADR 039, devfix autorizado por el dueño.

## Causa raíz
Seis tablas creadas en migraciones posteriores a `20261012030000_enable_rls` nacieron sin `ENABLE ROW LEVEL SECURITY`: `DailyBranchCut`, `JobPosition`, `PositionDocument`, `KioskOtp`, `DisciplinaryNotice` y `BiometricRecheck`. En Supabase, PostgREST exponía esas tablas a los roles `anon`/`authenticated`. No existía ningún control que obligara a habilitar RLS al crear una tabla.

## Patrón (copiado, no inventado)
El de `20261012030000_enable_rls`: solo `ALTER TABLE "X" ENABLE ROW LEVEL SECURITY;`, sin `FORCE` y sin políticas. RLS activo sin políticas niega todo a `anon`/`authenticated`; la app accede con el rol `postgres`, dueño de las tablas (superusuario/bypass), que no queda sujeto a RLS. `ENABLE` es idempotente.

## Cambio
- Migración aditiva `prisma/migrations/20261209000001_enable_rls_missing_tables/migration.sql` (6 sentencias `ENABLE`).
- Test de guarda `tests/rls-guard.test.ts`: recorre todos los `CREATE TABLE` de las migraciones y exige su `ENABLE ROW LEVEL SECURITY`. Excepción explícita y justificada: `_prisma_migrations` (tabla interna de Prisma, no creada por migración; ya cubierta con `ENABLE IF EXISTS`). Comprobado que falla (lista las 6 tablas) sin la migración.
- Versión 0.4.0 → 0.4.1 en `package.json`, raíz de `package-lock.json` y README.

## Correcciones del CR (ronda 1, [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - rls-tablas-faltantes|CR]])
- Mayor: `tests/rls-guard.test.ts` toma la lista de tablas de `prisma/schema.prisma` (modelo o `@@map`) y reconoce el ENABLE con esquema y comillas opcionales, `IF EXISTS` y `ONLY` (`(?:"?(\w+)"?\.)?"?(\w+)"?`). Falla si una migración posterior a su ENABLE trae `DISABLE ROW LEVEL SECURITY` o `NO FORCE ROW LEVEL SECURITY` (cubre el orden de migraciones). Casos sintéticos: `"public"."X"`, sin comillas, DISABLE posterior, NO FORCE posterior y DISABLE previo (válido). Total 10 tests.
- Menor: enlace «README completo» de `README.md:5` corregido a `.../CheckIn/README.md` (también en el README canónico).
- Menor: README canónico de la bóveda subido a 0.4.1 con entradas de 0.4.1, 0.4.0, 0.3.2 y 0.3.1.

## Verificación
- Ensayo en base desechable `checkin_rls_test` (localhost, `DATABASE_URL`/`DIRECT_URL` apuntando a ella): `prisma migrate deploy` aplicó todas las migraciones; 30 tablas, 0 sin RLS; las 6 con RLS; usuario `postgres` con bypass; lectura de las 6 tablas y escritura/actualización/borrado en cascada vía Prisma correctos. Base eliminada. La base `checkin` no se tocó y la migración no se aplicó a ninguna base real.
- `tsc --noEmit` sin errores; `npm test`: ronda 2: 226 archivos y 3319 tests pasados (48 omitidos) más 5 de flight; `npm run build` correcto.

## Hallazgo documentado (sin corregir): disco efímero en Netlify
- `saveDailyCutPdf` (`src/lib/domain/daily-cut/daily-cut-engine.ts`) escribe los PDF del corte en `process.cwd()/storage/cortes/<branchId>/<fecha>.pdf`.
- `savePositionDocumentFile` (`src/lib/domain/storage/documents-storage.ts`) escribe los documentos de Puestos bajo `storage/company-documents/<companyId>/positions/<positionId>/...`.
- En Netlify (funciones serverless) el sistema de archivos es de solo lectura/efímero: la escritura puede fallar o los archivos se pierden entre invocaciones y no se comparten entre instancias. Requiere mover a almacenamiento de objetos (p. ej. Supabase Storage) en una tarea aparte.

## Pendiente
Aplicar la migración a la base real (requiere autorización del dueño). Sin commit ni push.
