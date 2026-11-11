---
tags: [checkin, code-review]
fecha: 2026-11-11
autor: code-reviewer
---

# CR - M0 reconciliación del drift de migraciones

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Implementación: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/M0 - reconciliacion-drift-migraciones|M0]] · ADR 020 (§3.1 M0, H-7)
Alcance: `prisma/migrations/20261110000000_reconcile_baseline/migration.sql` (nuevo) y `prisma/migrations/20261012030000_enable_rls/migration.sql` (línea 13). `src/` lo revisa otro CR.

## Verificación ejecutada (BD temporales locales cr_m0_shadow y cr_m0_a, ya borradas; no se usó la BD de .env)
- `migrate diff --from-migrations prisma/migrations --to-schema-datamodel --shadow-database-url <tmp> --exit-code`: "empty migration", exit 0.
- `migrate deploy` desde cero: 10/10 aplicadas. `migrate diff --from-url <tmp> --to-schema-datamodel --exit-code`: vacío, exit 0.
- `reconcile_baseline` ejecutada 2 veces más sobre la BD migrada: sin errores y el diff sigue vacío (idempotente).
- Catálogo:
  - 2 FK de templateId con `confdeltype = n` (SET NULL) y 9 FK nuevas.
  - RLS activo en Device, DeviceEnrollmentToken, EmployeeInvitation y _prisma_migrations, con 0 políticas en las tablas nuevas (convención "RLS sin políticas").
  - 0 tablas de public sin RLS.

## Hallazgos

### Bloqueantes
Ninguno.

### Importantes
- **ADR 020:793 (fila M0) y :1180 (B0):** siguen describiendo `2026111000_reconcile_baseline`, `migrate resolve --applied` en producción y `DevicePairingSession`. El directorio real es `20261110000000_reconcile_baseline` y no existe producción (nota M0 §8.3). Solución: el architect actualiza ambas filas.

### Menores
- `migration.sql:2`: el comentario menciona `migrate resolve --applied`. Cambiarlo a "Idempotente: segura en BD nueva o re-ejecutada; se aplica con `migrate deploy`." **antes del primer commit** (altera el checksum).
- `migration.sql:100-125`: el `pg_constraint WHERE conname = '...'` no filtra por tabla. Añadir `AND conrelid = '"<Tabla>"'::regclass`.
- `migration.sql:33-76`: `CREATE TABLE IF NOT EXISTS` no corrige una tabla preexistente con otra definición. No afecta hoy. Si aparece una BD preexistente, validar con `migrate diff --from-url` después del deploy.
- Repositorio sin `.gitattributes` y con `core.autocrlf=true`: el paso de LF a CRLF podría cambiar el checksum entre Windows y CI. Añadir `prisma/migrations/**/*.sql text eol=lf` antes de commitear.

### Notas sin hallazgo
- Los índices `*_tokenHash_idx` duplican los UNIQUE porque así lo define `schema.prisma`. Fuera del alcance de M0.
- `ALTER TYPE ... ADD VALUE IF NOT EXISTS` dentro de la transacción es válido en PG12+.

## Veredicto
**APROBADO** (0 bloqueantes). Antes de M1 hay que resolver el importante y el menor de la línea 2 (este último, antes del primer commit).
