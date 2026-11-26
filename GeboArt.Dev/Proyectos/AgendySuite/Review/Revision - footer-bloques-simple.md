---
tags: [AgendySuite, revision]
---

# Revisión - footer-bloques-simple (ADR 013)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · Fecha: 2026-11-25 · Revisor: code-reviewer · Persistido por el orquestador (el revisor es solo lectura).

## Ronda 1: CAMBIOS REQUERIDOS
- **Bloqueante** `config_handler.go:81-87`: si `GetConfiguracion` fallaba, se escribían vacías `notas_cotizacion`/`notas_factura` (respaldo de reversa, ADR D-7).
- **Alto (condición pre-Production)**: SQL y migración nunca ejecutados contra PostgreSQL; tests de integración omitidos.
- **Medio**: migración perezosa disparable por la vista pública (B5); `ReemplazarNotasFooter`/`EliminarBloqueFooter` sin bloqueo de PA001 (23505/deadlock); guard de salida sin guardar no cubre sidebar/breadcrumbs (B4).
- **Bajo**: ids int32 sin validar rango (B1); `whitespace-pre-line` vs CA3.1 (B3); `lower()` Go vs PostgreSQL en unicidad de descripción; clave localStorage de borrador largo no se borra.

## Ronda 2: APROBADO
Corregidos: bloqueante (log + 500, test), caché de fallos de migración perezosa 5 min (sync.Map, se limpia en éxito, acotado por nº de empresas), `bloquearEmpresaFooter` (orden de bloqueo PA001 → PA002/PA003, sin ciclos), validación de ids (422 / ParseInt 32 bits), SAVEPOINT con sufijo " n" (hasta 50), borrado de clave local tras avisar.
Verificación: go build/vet/test OK, 96/96 tests .mjs. Integración omitida (sin BD local).

## Abierto
- **Medio**: ejecutar `footer_repo_integration_test.go` contra BD LOCAL de desarrollo y adjuntar salida al QA antes de Production.
- **Bajo**: `footer_repo.go:436-437` guarda en el caché de fallos también `context.Canceled`/`DeadlineExceeded`; no cachear esos casos.
- Decisión del dueño: B3 (`whitespace-pre-line`, requiere enmienda ADR), B4 (guard de navegación).
- Fuera de alcance: IDOR `ActualizarFactura` (factura_handler.go), regex en `config/db.go`, lint global, ramas/commit, archivos sin versionar (`git add`, migraciones con `-f`).
