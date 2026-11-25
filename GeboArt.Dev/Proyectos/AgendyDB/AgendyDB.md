---
tags: [agendydb, indice]
---
# AgendyDB - Índice del proyecto

Índice histórico: [[GeboArt.Dev/Proyectos/AgendyDB/AsDB|AsDB]].

- [[Proyectos/AgendyDB/Dev - Motor SQL Stored Procedures|Dev - Motor SQL Stored Procedures]] (v0.2.1)
- [[Proyectos/AgendyDB/Specs/Spec - Motor SQL Stored Procedures|Spec - Motor SQL Stored Procedures]]
- [[Proyectos/AgendyDB/QA/QA - Motor SQL Stored Procedures|QA - Motor SQL Stored Procedures]] (APROBADO, 2026-11-10)
- [[Proyectos/AgendyDB/Review/Review - Motor SQL Stored Procedures|Review - Motor SQL Stored Procedures]] (Revisión 3: APROBADO, v0.2.1, 2026-11-10)
- [[Proyectos/AgendyDB/Fixes/Fix - Version Ejecucion SP y Gitignore|Fix - Version Ejecucion SP y Gitignore]] (v0.1.0, QA y review APROBADOS, commit 6c519d6)
- [[QA - Fix Version Ejecucion SP y Gitignore]] - QA APROBADO (2026-11-10)
- [[Proyectos/AgendyDB/Fixes/Fix - Higiene Repo|Fix - Higiene Repo]] (v0.1.1, QA y review APROBADOS, commit c63743f)
- [[Proyectos/AgendyDB/Fixes/Fix - Lint Web|Fix - Lint Web]] (v0.1.1, lint web 170 -> 0 errores, QA y review APROBADOS, commit c63743f)
- [[Proyectos/AgendyDB/QA/QA - Fix Higiene y Lint Web|QA - Fix Higiene y Lint Web]] (Higiene APROBADO, Lint Web APROBADO, 2026-11-10)
- [[Proyectos/AgendyDB/Fixes/Fix - Contrato FK Diff|Fix - Contrato FK Diff]] (v0.1.2, contrato addedFKs/deletedFKs, cerrado, commit 2d7acad)
- [[Proyectos/AgendyDB/Fixes/Fix - Exclusion Granular Cambios|Fix - Exclusion Granular Cambios]] (v0.1.3, filtrado de hijos de tabla modificada en sync-preview, pendiente QA y review)
- [[Proyectos/AgendyDB/Fixes/Fix - Swap Conexiones|Fix - Swap Conexiones]] (v0.1.4, corrección atómica de intercambio de conexiones y guardado dual, QA y review APROBADOS)
- [[Proyectos/AgendyDB/Fixes/Fix - Rutinas Idempotentes SQL Server|Fix - Rutinas Idempotentes SQL Server]] (v0.1.5, guardas universales de procedimientos/rutinas compatibles con todas las versiones de SQL Server, QA y review APROBADOS)
- [[Proyectos/AgendyDB/Fixes/Fix - funcion-reaparece-tras-sync|Fix - funcion-reaparece-tras-sync]] (v0.1.6, normalización de definiciones de rutinas en el diff; pendiente QA y review)
- [[Proyectos/AgendyDB/Specs/Spec - Migraciones con Stored Procedures|Spec - Migraciones con Stored Procedures]] (APROBADA, 2026-11-10; P1-P20 decididas, adopción con copia restaurable HU13-HU14, core 0.4.0 / proyecto 0.2.0)
- [[Proyectos/AgendyDB/QA/QA - Fix Contrato FK Diff|QA - Fix Contrato FK Diff]] (APROBADO, v0.1.2, 2026-11-10)
- [[Proyectos/AgendyDB/QA/QA - Fix Exclusion Granular Cambios|QA - Fix Exclusion Granular Cambios]] (It.1 RECHAZADO; It.2 APROBADO, v0.1.3, 2026-11-10)
- [[Proyectos/AgendyDB/Specs/Spec - constructor-visual-sp-por-pasos|Spec - constructor-visual-sp-por-pasos]] (APROBADA, 2026-11-19, revisión 2 alineada con ADR 002 aprobado; HU1-HU18, usuario sin SQL, 4 tipos, aplicar en Origen o Destino a elección (D-15), Origen deshabilitado hasta el fix D-16, PostgreSQL con "Leer un dato de una fila" (D-4 a), depende de Migraciones 0.2.0, proyecto 0.3.0; preguntas abiertas cerradas)
- [[Proyectos/AgendyDB/UX/UX - constructor-visual-sp-por-pasos|UX - constructor-visual-sp-por-pasos]] (PROPUESTO, 2026-11-19; flujo por secciones, pasos anidados, vista previa llana + SQL secundario, catálogo de errores, diálogo de aplicar a Destino con adopción; P11-P13 y PA-1..PA-9 aprobados; requiere cambios por P3 revisada, ver ADR 002 sección 10)
- [[Proyectos/AgendyDB/ADR/ADR 002 - constructor-visual-sp-por-pasos|ADR 002 - constructor-visual-sp-por-pasos]] (revisión 2, 2026-11-19; PROPUESTO, aprobado parcialmente; compilador guiado en Go `core/builder` vía CLI, aplicar en Origen o Destino elegido con checkToken ligado a la conexión; pendientes D-4 (recomendada opción (a) "Leer un dato de una fila"), D-15 (P3 revisada) y D-16 (excluir SchemaVersions* del diff); proyecto 0.3.0 / core 0.5.0; implementación tras 0.2.0)
