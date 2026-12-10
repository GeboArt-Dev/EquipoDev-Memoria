---
tags: [CheckIn, code-review]
fecha: 2026-12-09
version: 0.4.1
veredicto: APROBADO CON OBSERVACIONES (ronda 1)
---
# CR - devfix RLS en tablas faltantes (v0.4.1)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]].
Relacionados:
- [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - rls-tablas-faltantes|Fix]]
- [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - rls-tablas-faltantes|QA (APROBADO)]]

Revisor: code-reviewer, en modo solo lectura. El orquestador guarda esta nota.

**Comprobado:**
- La migración sigue el patrón de `20261012030000_enable_rls`.
- Es idempotente y no destruye nada.
- Hay 29 tablas, todas con RLS.
- La versión 0.4.1 es coherente.
- El diff no contiene secretos.

## Hallazgos
- **Mayor:** `tests/rls-guard.test.ts:24,28` solo reconoce nombres de tabla entre comillas y sin esquema. Prisma 6.19 ya genera `"public"."X"` (`20261113000000_e3a_columns/migration.sql:44`). Con un nombre así, el test registra `public` como si fuera la tabla. El SQL escrito a mano sin comillas no lo detecta. Corrección: tomar la lista de tablas de `schema.prisma` (cada `model`, o su `@@map`), o usar una regex que acepte esquema y comillas opcionales; además, detectar `DISABLE` y `NO FORCE`.
- **Menor:** la guarda no tiene en cuenta el orden de las migraciones.
- **Menor:** el README canónico de la bóveda sigue en 0.2.5.
- **Menor:** el enlace «README completo» de `README.md:5` está roto. Apunta a `Documentacion/README.md` cuando el archivo está en `CheckIn/README.md`.

**Riesgo previo, aceptado:** el aislamiento entre empresas depende de la aplicación, porque el rol `postgres` tiene bypass de RLS.

## Ronda 2 (orquestador, 2026-12-09)
El Mayor y los dos Menores están corregidos:
- La guarda toma las tablas de `schema.prisma`, acepta esquema y comillas opcionales, y detecta `DISABLE` o `NO FORCE` posteriores. Tiene 10 tests.
- Se arreglaron los enlaces de los README.
- El README de la bóveda está en 0.4.1.

Verificación: tsc limpio, 3319 tests pasan, flight 5/5 y build correcto. **Cerrado.**
