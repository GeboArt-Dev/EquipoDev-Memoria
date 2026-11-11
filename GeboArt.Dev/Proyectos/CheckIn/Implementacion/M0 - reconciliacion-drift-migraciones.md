---
tags: [checkin, migracion]
---

# M0 - Reconciliación del drift de migraciones (tarea B0, ADR 020)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] (H-7, §3.1, §8.1)

Estado: **preparada, NO aplicada en ninguna BD**. Solo se usó el Postgres local (`localhost`) con una BD temporal `checkin_m0_shadow`, ya eliminada. No se tocó producción, `schema.prisma` ni `src/`.

## 1. Inventario del drift (schema.prisma sin migración)

Tamaño: 3 tablas, 3 enums, 2 valores de enum, 8 columnas, 10 índices, 9 FK nuevas y 2 FK modificadas.

| Tipo | Elemento |
|---|---|
| Enums | `BiologicalSex` (M, F), `DeviceType` (KIOSK, EMPLOYEE_BYOD), `DeviceStatus` (ACTIVE, REVOKED) |
| Valores de enum | `SalaryType`: `BIWEEKLY`, `WEEKLY` |
| Columnas | `Branch.requireSelfieKiosk/Mobile`, `Company.requireSelfieKiosk/Mobile` (BOOLEAN NOT NULL DEFAULT true); `Employee.email`, `birthDate` (DATE), `sex`, `biometricConsentVersion` |
| Tablas | `Device`, `DeviceEnrollmentToken`, `EmployeeInvitation` |
| Índices | 4 en `Device`, 3 en `DeviceEnrollmentToken` (1 único), 3 en `EmployeeInvitation` (1 único) |
| FK nuevas | 4 de `Device`, 3 de `DeviceEnrollmentToken`, 2 de `EmployeeInvitation` |
| FK modificadas | `ShiftAssignment_templateId_fkey` y `PublishedShift_templateId_fkey`: la BD de migraciones las deja sin `ON DELETE SET NULL` (la columna es nullable desde `contract_schedule`) |
| RLS (no lo ve Prisma) | Las 3 tablas nuevas; se añade `ENABLE ROW LEVEL SECURITY` por la convención del repo |

Nota: `DevicePairingSession` **no existe** en `schema.prisma` ni en `src/` (la mencionaba el encargo); no hay nada que reconciliar de ella.

## 2. Hallazgo adicional (bloqueante para B1 en local) — RESUELTO en §8

`20261012030000_enable_rls` ejecuta `ALTER TABLE "_prisma_migrations" ENABLE ROW LEVEL SECURITY`. En la shadow database esa tabla no existe, así que `migrate diff --from-migrations` y `migrate dev` fallan con P3006/P1014. El historial no es reproducible desde cero con la shadow. **No se modificó** la migración (cambiaría su checksum y producción la tiene aplicada). Para el diff se usó una copia en el scratchpad con `ALTER TABLE IF EXISTS`. Decisión pendiente del dueño (ver §5).

## 3. Archivos creados

- `prisma/migrations/20261110000000_reconcile_baseline/migration.sql`: idempotente (`IF NOT EXISTS`, `DO $$ ... duplicate_object`, FK guardadas por nombre; las 2 FK de plantilla usan `DROP CONSTRAINT IF EXISTS` + `ADD`). El prefijo `20261110000000` mantiene el formato de 14 dígitos y ordena antes de M1 (`2026111101_...`).

## 4. Verificación (Postgres 16 local, BD temporal)

- `migrate diff --from-migrations (copia con IF EXISTS) --to-schema-datamodel`: **vacío** ("This is an empty migration").
- Idempotencia: con la migración aplicada dos veces seguidas, el diff sigue vacío y sin errores.
- `npx prisma validate`: válido. `npx prisma generate`: OK (v6.19.3).
- Sobre el directorio real, sin parche, el diff falla por el hallazgo del §2.

## 5. Runbook para el dueño (REEMPLAZADO por §8: no existe producción)

Todo paso marcado **[Nivel 3]** toca producción y requiere autorización explícita del dueño. Nunca pegar cadenas de conexión en chats ni documentos.

**(a) Diff en solo lectura contra producción [Nivel 3: se conecta a producción]**
1. Usar un usuario de solo lectura o la `DIRECT_URL` de producción en una variable de sesión (no en `.env`): `export PROD_URL=...`.
2. `npx prisma migrate diff --from-url "$PROD_URL" --to-schema-datamodel prisma/schema.prisma --script > diff-prod.sql` (solo introspecciona, no escribe).
3. Estado de migraciones: `npx prisma migrate status` con `DATABASE_URL` apuntando a producción (solo lectura). Esperado: 9 migraciones aplicadas y `reconcile_baseline` pendiente.

**(b) Si producción difiere**
- `diff-prod.sql` vacío: producción ya tiene todo; ir a (c).
- `diff-prod.sql` solo contiene lo del §1 parcialmente: la migración es idempotente, se puede aplicar tal cual con `migrate deploy` (rellena lo que falte).
- Aparecen objetos que no están en el §1 (por ejemplo una tabla `DevicePairingSession` o columnas extra): no aplicar; enviar el diff al equipo para ampliar la migración. Si hay tablas con datos que el schema no reconoce, no se eliminan sin decisión explícita.
- Las FK de plantilla se reemplazan (DROP + ADD); en tablas grandes toman un bloqueo breve.

**(c) Registrar sin ejecutar SQL [Nivel 3]** (solo si el diff de (a) es vacío):
`npx prisma migrate resolve --applied 20261110000000_reconcile_baseline` con la URL de producción. Si el diff no era vacío, usar `npx prisma migrate deploy` en su lugar.

**(d) Ensayo previo en staging (copia de producción)**
1. Restaurar un dump anonimizado en una BD de staging (no en la de producción).
2. Repetir (a) y (b) contra staging; luego `npx prisma migrate deploy` y de nuevo el diff: debe quedar vacío.
3. Probar también la ruta (c) en una segunda copia.
4. Solo con staging en verde, autorizar (c) o `migrate deploy` en producción.

**(e) Decisión para B1 (el hallazgo del §2), a elegir por el dueño**
- Opción 1 (recomendada): trabajar con `migrate diff` contra la copia con `IF EXISTS` o contra una BD local, crear los archivos a mano y aplicarlos con `migrate deploy`.
- Opción 2: editar `enable_rls` a `IF EXISTS` y actualizar el checksum en `_prisma_migrations` de producción **[Nivel 3]**.

## 6. Qué necesito del dueño

1. Revisar `migration.sql` y autorizar el diff de solo lectura contra producción (a).
2. Autorizar o ejecutar el ensayo en staging (d).
3. Decidir la opción de (e).
4. Autorizar (c) o `migrate deploy` en producción tras staging.

## 7. Fase 2 — verificación contra producción y ensayo (2026-11-11)

Estado: **diff de producción NO ejecutado (sin credenciales de producción). Staging remoto inalcanzable. Ensayo hecho en BD local sustituta, ya eliminada. No es un staging real.** No se escribió en ninguna BD remota. `migration.sql` no cambió. Sin commits. Ninguna cadena de conexión se registra aquí.

### 7.1 Qué se pudo y qué no

| Paso | Resultado |
|---|---|
| Credenciales de producción | **No existen** en el repo ni en el entorno. `.env` apunta a `localhost:5432`; `.env.example` es plantilla. No se pidieron ni se inventaron. |
| Diff de producción y SELECT de `_prisma_migrations` | **No ejecutados.** Comandos exactos en 7.4 para el dueño. |
| Staging remoto (`.env.staging`, Supabase, pooler de sesión 5432 en `DIRECT_URL`; `DATABASE_URL` usa 6543 con pgbouncer) | Intento de diff de solo lectura: el puerto abre, pero el pooler responde `tenant/user not found`. El proyecto de staging parece pausado o eliminado, o las credenciales caducaron. Sin acceso no se ejecutó nada. No se creó otro staging. |
| `pg_dump --schema-only` | No aplicable (sin credenciales de producción ni staging accesible). |
| Ensayo sustituto | En BD local temporal (Postgres 16, `localhost`), dos escenarios que modelan los casos (a) y (b). Bases `m0_a` y `m0_b` eliminadas. |

### 7.2 Ensayo local (sustituto, no es staging)

Se trabajó en una copia de `prisma/` en el scratchpad para no tocar el repo.

**Escenario B (producción ya tiene el schema completo):** `db push` del schema a una BD vacía, 9 migraciones previas registradas con `migrate resolve --applied`. Diff contra el schema: vacío. `migrate resolve --applied 20261110000000_reconcile_baseline`: OK, `migrate status` = "Database schema is up to date". Re-ejecutar el SQL de la migración sobre esa BD completa: sin errores y diff sigue vacío (confirma que `deploy` también sería inocuo).

**Escenario A (producción con solo las 9 migraciones previas, drift sin cubrir):** `migrate deploy` real del historial reproduce el estado previo (el `ALTER TABLE "_prisma_migrations"` de `enable_rls` funciona aquí porque la tabla ya existe; el hallazgo del §2 solo afecta a la shadow). Diff previo: 151 líneas de drift. `migrate deploy` de `reconcile_baseline`: aplicada, diff posterior **vacío**, `status` actualizado.

**Verificaciones del encargo (ambos escenarios):**
- FK `ShiftAssignment_templateId_fkey` y `PublishedShift_templateId_fkey`: `confdeltype = n` (ON DELETE SET NULL).
- RLS de `Device`, `DeviceEnrollmentToken`, `EmployeeInvitation`: `relrowsecurity = true` tras la migración.
- `DevicePairingSession`: no existe en `schema.prisma` ni en la migración (caso (c) solo ocurriría si el diff de producción la muestra).

### 7.3 Clasificación y recomendación

La clasificación (a)/(b)/(c) depende del diff de producción, aún no ejecutado. Regla de decisión:
- Diff vacío: (a) `migrate resolve --applied 20261110000000_reconcile_baseline`.
- Diff solo con elementos del §1: (b) `migrate deploy` (la migración es idempotente y rellena lo que falte).
- Cualquier otro objeto (p. ej. `DevicePairingSession`, columnas extra): (c) no aplicar nada; ampliar la migración con el diff como insumo.

Revisar en el diff de producción: las 2 FK de plantilla (si aparecen en el diff, producción no tiene SET NULL y se corrige con (b), no con (a)) y las 3 tablas nuevas (si no aparecen en el diff pero `relrowsecurity` es falso, falta RLS; `resolve` no la añade, por lo que ante esa duda usar `deploy`).

### 7.4 Comandos exactos para el dueño (solo lectura, variable de sesión, no pegar URL en chats)

> **NO APLICABLE mientras no exista producción (2026-11-11).** Se conservan por si se crea. Ver §8.

Usar la URL de **sesión (5432) o `DIRECT_URL`**, nunca el pooler de transacción (6543).
```
export PROD_URL='<DIRECT_URL de producción>'
npx prisma migrate diff --from-url "$PROD_URL" --to-schema-datamodel prisma/schema.prisma --script > diff-prod.sql
psql "$PROD_URL" -c 'select migration_name, finished_at, rolled_back_at from _prisma_migrations order by started_at'
psql "$PROD_URL" -c "select c.relname, c.relrowsecurity from pg_class c where c.relname in ('Device','DeviceEnrollmentToken','EmployeeInvitation') and c.relkind='r'"
psql "$PROD_URL" -c "select conrelid::regclass::text, confdeltype::text from pg_constraint where conname in ('ShiftAssignment_templateId_fkey','PublishedShift_templateId_fkey')"
```
Esperado en `_prisma_migrations`: 9 filas con `finished_at` y sin `rolled_back_at`. `confdeltype`: `n` = SET NULL, `a` = NO ACTION (falta el ajuste).

**Consultas de solo lectura para decidir sobre los `LATE_DEDUCTION` existentes (devfix 0.2.2, [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021|Fix 021]]).** Solo SELECT y solo agregados, sin datos personales. Nombres verificados en `schema.prisma`: tablas `"PayrollPeriod"`, `"PayrollAdjustment"`, `"PayrollItem"`; `PayrollPeriodStatus` = DRAFT, IN_REVIEW, CLOSED, REOPENED (no existe estado "pagado": CLOSED es el cerrado); `AdjustmentStatus` = PROPOSED, APPROVED, CONDONED, REJECTED (se muestran todos). Periodos abiertos = DRAFT, IN_REVIEW y REOPENED.
```
-- (1) Por estado del periodo y estado del ajuste: periodos y ajustes LATE_DEDUCTION
psql "$PROD_URL" -c "SELECT p.status AS estado_periodo, a.status AS estado_ajuste, COUNT(DISTINCT a.\"periodId\") AS periodos, COUNT(*) AS ajustes FROM \"PayrollAdjustment\" a JOIN \"PayrollPeriod\" p ON p.id = a.\"periodId\" WHERE a.type = 'LATE_DEDUCTION' GROUP BY p.status, a.status ORDER BY p.status, a.status"

-- (2) Periodos CLOSED con LATE_DEDUCTION APPROVED: periodos, colaboradores afectados y monto descontado
psql "$PROD_URL" -c "SELECT COUNT(DISTINCT a.\"periodId\") AS periodos, COUNT(DISTINCT a.\"employeeId\") AS colaboradores_afectados, COALESCE(SUM(a.amount), 0) AS monto_total FROM \"PayrollAdjustment\" a JOIN \"PayrollPeriod\" p ON p.id = a.\"periodId\" WHERE a.type = 'LATE_DEDUCTION' AND a.status = 'APPROVED' AND p.status = 'CLOSED'"

-- (2b) Mismo dato desglosado por periodo cerrado (sin nombres de personas)
psql "$PROD_URL" -c "SELECT p.name AS periodo, COUNT(DISTINCT a.\"employeeId\") AS colaboradores, COUNT(*) AS ajustes, SUM(a.amount) AS monto FROM \"PayrollAdjustment\" a JOIN \"PayrollPeriod\" p ON p.id = a.\"periodId\" WHERE a.type = 'LATE_DEDUCTION' AND a.status = 'APPROVED' AND p.status = 'CLOSED' GROUP BY p.id, p.name, p.\"startDate\" ORDER BY p.\"startDate\""

-- (3) Periodos abiertos con lateDeduction > 0 almacenado en PayrollItem
psql "$PROD_URL" -c "SELECT p.status AS estado_periodo, COUNT(DISTINCT i.\"periodId\") AS periodos, COUNT(*) AS items, COUNT(DISTINCT i.\"employeeId\") AS colaboradores, SUM(i.\"lateDeduction\") AS monto_almacenado FROM \"PayrollItem\" i JOIN \"PayrollPeriod\" p ON p.id = i.\"periodId\" WHERE p.status IN ('DRAFT','IN_REVIEW','REOPENED') AND i.\"lateDeduction\" > 0 GROUP BY p.status ORDER BY p.status"
```
Nota: el monto de (2) es la suma de `PayrollAdjustment.amount`; el descuento ya aplicado a la nómina cerrada también consta en `PayrollItem.lateDeduction` y `PayrollPeriod.lateDeductionTotal` (se pueden contrastar con una variante de (3) usando `p.status = 'CLOSED'`).

### 7.5 Paso exacto para producción [Nivel 3, lo autoriza el dueño aparte]

> **NO APLICABLE: no hay producción.** Ver §8 para el procedimiento vigente.

1. Respaldo previo: snapshot/backup de Supabase (o `pg_dump -Fc` con `PROD_URL`) verificado.
2. Ejecutar 7.4 y clasificar. Con diff vacío, FK en `n` y RLS en `true`: `npx prisma migrate resolve --applied 20261110000000_reconcile_baseline`. Con cualquier faltante dentro del §1: `npx prisma migrate deploy` (con `DIRECT_URL` de sesión). Con objetos fuera del §1: detenerse.
3. Comprobar: repetir el diff (debe ser vacío) y `npx prisma migrate status`.

**Rollback:**
- Tras `resolve --applied`: no hay cambios de esquema; revertir es borrar la fila: `DELETE FROM "_prisma_migrations" WHERE migration_name='20261110000000_reconcile_baseline'` (Nivel 3).
- Tras `deploy`: la migración es solo aditiva (tablas, columnas con default, enums, índices) más el reemplazo de las 2 FK. Las columnas y tablas nuevas están vacías y pueden quedar sin uso sin afectar a la aplicación actual. Para volver atrás por completo: restaurar el backup del paso 1, o `DROP` de las 3 tablas y las columnas nuevas (los valores de enum no se pueden quitar de Postgres sin recrear el tipo) y recrear las 2 FK sin `ON DELETE SET NULL`, más borrar la fila de `_prisma_migrations`. Se recomienda el backup como vía principal.

### 7.6 Qué necesito del dueño

1. Ejecutar 7.4 (o entregar un acceso de solo lectura a producción en una variable de sesión) y devolver `diff-prod.sql` y las salidas, sin la URL.
2. Indicar si el staging de Supabase fue pausado o eliminado, o dar credenciales vigentes; con eso se repite el ensayo real (`migrate deploy`, diff vacío, `resolve`) en staging.
3. Autorizar el paso 7.5 tras la clasificación.

## 8. Simplificación: no existe producción (2026-11-11, decisión del dueño)

El dueño confirmó que no hay BD de producción y que los datos existentes son descartables. Esto sustituye al §5 y a los pasos de producción del §7 (que quedan como referencia histórica).

### 8.1 Cambio realizado

`prisma/migrations/20261012030000_enable_rls/migration.sql`, línea 13: `ALTER TABLE "_prisma_migrations" ENABLE ROW LEVEL SECURITY;` pasa a `ALTER TABLE IF EXISTS "_prisma_migrations" ENABLE ROW LEVEL SECURITY;`. Con esto desaparece el fallo P3006/P1014 en la shadow database (hallazgo del §2). Sin commits; no se tocó `src/`, `schema.prisma` ni la BD de `.env`.

### 8.2 Verificación (BD local temporal nueva, creadas y borradas: `m0_c`, `m0_d`, `m0_shadow`; 0 restantes)

- `migrate deploy` desde cero: aplica las 10 migraciones, incluida `reconcile_baseline`. Segunda ejecución: "No pending migrations".
- `migrate diff --from-url <BD recién migrada> --to-schema-datamodel` : vacío (`--exit-code` = 0). `migrate status`: "Database schema is up to date".
- `migrate diff --from-migrations prisma/migrations --shadow-database-url <shadow>`: "empty migration", ya sin P3006/P1014.
- `migrate dev --create-only` (sobre la BD temporal): genera una migración vacía sin errores de shadow. Esa migración de prueba estaba en una copia del scratchpad, no en el repo.

### 8.3 Runbook vigente

1. **BD nueva (local, CI o la que se cree):** `npx prisma migrate deploy`. Comprobar con `npx prisma migrate diff --from-url "$DIRECT_URL" --to-schema-datamodel prisma/schema.prisma --exit-code` (0 = vacío).
2. **Crear migraciones nuevas (M1 en adelante):** `npx prisma migrate dev --create-only --name <nombre>` funciona ahora con la shadow; revisar el SQL antes de aplicarlo.
3. **No usar `migrate resolve --applied`:** solo tenía sentido con una producción que ya tuviera el esquema.
4. **Si algún día se crea producción:** la BD parte vacía, así que basta `migrate deploy`. Las consultas del §7.4 solo servirían para auditar una BD preexistente.

### 8.4 Entornos de desarrollo existentes (aviso)

Una BD local ya migrada con la versión anterior de `enable_rls` tendrá en `_prisma_migrations` el checksum viejo y `migrate dev`/`deploy` dará un aviso de migración modificada (mismatch de checksum). Dos salidas:
- **Destructiva, solo local:** `npx prisma migrate reset` **BORRA TODOS LOS DATOS de esa BD local** y reaplica todas las migraciones (y el seed si existe). Usarla únicamente sobre BD de desarrollo propia, nunca sobre una BD compartida o remota (p. ej. el staging Supabase) sin confirmación del dueño.
- **Sin borrar datos:** actualizar el checksum a mano con SQL en esa BD local (`UPDATE "_prisma_migrations" SET checksum = '<sha256 del nuevo migration.sql>' WHERE migration_name = '20261012030000_enable_rls'`), calculando el hash con `sha256sum prisma/migrations/20261012030000_enable_rls/migration.sql`. Si las tablas nuevas de `reconcile_baseline` ya existen, `migrate deploy` es inocuo porque la migración es idempotente.

## 9. Menores del CR aplicados (2026-11-11)

- `reconcile_baseline/migration.sql` línea 2: comentario cambiado a "Idempotente: segura en BD nueva o re-ejecutada; se aplica con `migrate deploy`."
- Las 9 comprobaciones de `pg_constraint` (FK de `Device`, `DeviceEnrollmentToken`, `EmployeeInvitation`) llevan ahora `AND conrelid = '"<Tabla>"'::regclass`.
- Creado `.gitattributes` en la raíz con `prisma/migrations/**/*.sql text eol=lf`. `git ls-files --eol` confirma `i/lf w/lf` en los 10 `migration.sql`; el contenido no cambió (solo se eliminaron CR residuales del working tree de `reconcile_baseline`, que era nueva). `migration_lock.toml` queda fuera del patrón.
- Verificación en BD local temporal (`m0_e`, `m0_f_shadow`, ya borradas; 0 restantes; no se usó la BD de `.env`): `migrate deploy` desde cero OK, diff vacío (exit 0), la migración ejecutada dos veces con `ON_ERROR_STOP` sin errores y diff vacío después, y `diff --from-migrations` con shadow vacío.
