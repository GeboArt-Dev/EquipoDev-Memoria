---
tipo: fix
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-12-03
estado: aprobado (QA + Reviewer), commit e2e8e28 en development (push 2026-12-03)
tags: [sls, fix, liquidacion]
---

# Fix - Liquidación a empresas: "Los montos han cambiado" (neto negativo / nacionales)

[[SLS|← Índice SLS]] · QA: [[QA - liquidacion-montos-neto-negativo|QA - liquidacion-montos-neto-negativo]] · Contexto: [[Analisis - Liquidacion-Estado-Actual|Análisis de Liquidación]]

## Síntoma
"Imprimir y guardar" en Liquidación directa a empresas → RAISERROR "Los montos han cambiado en el sistema...". Reproducido con OXACA (recolectado 300, envío domicilio 600, 7 nacionales = 2,450):
| Reducir | Nacionales | Neto | Antes | Después |
|---|---|---|---|---|
| ✔ | ✘ | −300 | falla | guarda |
| ✘ | ✔ | +300 | falla | guarda |
| ✔ | ✔ | −2,750 | falla | guarda |
| ✘ | ✘ | +300 | guarda | guarda |

## RCA
1. `sp_Entrega_Liquidacion_Insertar` (volcado `mssql_database/Store Procedure/dbo.sp_Entrega_Liquidacion_Insertar.StoredProcedure.sql:92-94`) comparaba `ABS(@TOTAL_NETO - ABS(@Real_Total_Entregar)) > 0`: todo neto negativo descuadra. `CN_Entrega_Liquidacion.cs:28-44` ya comparaba con signo.
2. `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` (`001_cambios_core.up.sql` secc. 9, rama ELSE): con `REDUCIR_ENVIO=0` y `FACTURA_ENVIOS=1` no listaba ni reservaba `CP_LIQUIDACION` de `FACTURA_ENVIOS`, mientras `Resumida` e `Insertar` sí los cuentan → descuadre de cantidad.

## Parche
- `mssql_database/migrations/007_liquidacion_montos.up.sql`: Insertar compara `ABS(@TOTAL_NETO - @Real_Total_Entregar) > 0`; rama ELSE de Lista agrega `UNION ALL` de nacionales y `UPDATE FE ... CP_LIQUIDACION` bajo `@FACTURA_ENVIOS = 1`.
- `007_liquidacion_montos.down.sql`: restaura textualmente ambas versiones previas.
- Checksum DbMigrator (up): `4e24cb27bae343727f4ab3a7d6aed02a5c700218f7d08f2d47f962deab5d886c`.
- README: `### Registro de cambios` (v2.1.2, sección 6), conteo de pruebas y descripción de `migrations/`.

## Tests de regresión
`Tests/WhatsAppUnitTests.cs` → `Test_Liquidacion007_*` (4, sobre texto T-SQL). Antes del parche 39/2 fallidos; con el parche **41/41**. `DbMigrator validate`: 7 migraciones OK. Verificado por el orquestador.

## Revisión
- QA: APROBADO (traza de escritorio OXACA en las 3 combinaciones).
- Code-reviewer: APROBADO, 0 bloqueantes. Menores m2-m4 y nit aplicados.
- **M1 — RESUELTO (2026-12-03):** el dueño entregó `OBJECT_DEFINITION` de ambos SP en producción; comparados (espacios normalizados) con el down de 007: **idénticos**. La 007 parte exactamente de lo que corre en producción y su down restaura producción.
- **m5 (deuda):** criterios de filtro distintos entre Lista y Resumida/Insertar → [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes]] Tarea 5.

## Pendiente de verificación
Prueba real en staging con OXACA en las 3 combinaciones tras aplicar 007 (los tests no ejecutan SQL).
