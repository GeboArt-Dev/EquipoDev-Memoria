# INFORME DE CODE REVIEW — AUDITORÍA ADR 026 (CERTIFICACIÓN DE CÓDIGO)

- **Iniciativa:** Planillas Oficiales DGT-3 y DGT-4 para SIRLA (Ministerio de Trabajo RD) (P0 #1)
- **Fecha:** 2026-11-18
- **Auditor:** Code Reviewer (Equipo CheckIn / TÊTE 360)
- **Contrato Base:** [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 026 - Generacion Automatizada de Planillas DGT-3 y DGT-4 para SIRLA|ADR 026]]
- **Informe de QA:** [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Planillas-Oficiales-DGT-3-y-DGT-4-SIRLA|QA ADR 026 (APROBADO)]]
- **Estado:** **CAMBIOS REQUERIDOS**

---

## 1. Verificación de Entorno y Suite de Pruebas (DoD)

- **Tests Específicos de la Feature (ADR 026):**
  - `tests/qa-adr026-sirla.test.ts` (15 tests passed).
  - `src/app/admin/reportes/dgt/sirla-dashboard.test.tsx` (7 tests passed).
- **Barrera Server-to-Client (`npm run test:flight`):** 2 archivos pasados, 5 tests verdes (0 fugas de `Decimal` o `Date` crudos cruzando Flight).
- **Suite Global Vitest (`npm test`):** 174 suites pasadas (7 skipped intencionales de integración externa), 2,536 tests pasados, 0 fallos.
- **Auditoría de Patrones Legados (`modern-web-guidance legacy-scan`):** 0 infracciones en módulos DGT / SIRLA.
- **Validación Estática de UI:** Cero clases `dark:` no semánticas, cero `outline-none` sin reemplazo de foco, uso nativo de `<dialog>` accesible y Container Queries `@container`.

---

## 2. Hallazgos Bloqueantes Detectados

Se han detectado **4 hallazgos bloqueantes** que impiden la emisión del veredicto `LISTO PARA MERGE`:

[Bloqueante] src/lib/domain/dgt/sirla-engine.ts:78 - Discrepancia crítica de layout en CSV DGT-3 contra ADR 026 §5.2: inclusión de columna no autorizada 'No' en índice 0 y omisión de columna 9 obligatoria 'Horario' | Impacto: Rechazo inmediato del archivo masivo en la plataforma SIRLA del Ministerio de Trabajo por discrepancia de columnas | Solución: Eliminar columna 'No', reordenar cabeceras y filas a las 10 columnas exactas del ADR: Cedula,Nombres,Apellidos,Sexo,Nacionalidad,FechaIngreso,Cargo,Salario,Horario,Sucursal (mapeando sanitizeCsvField(normalizeSirlaText(r.horario || 'JORNADA ORDINARIA'))).

[Bloqueante] src/lib/domain/dgt/sirla-engine.ts:117 - Discrepancia crítica de layout en CSV DGT-4 contra ADR 026 §5.2: inclusión de columna no autorizada 'No' generando 13 columnas en lugar de las 12 normadas | Impacto: Desalineación y rechazo por esquema ministerial erróneo al procesar novedades mensuales en SIRLA | Solución: Eliminar columna 'No' en headers y rows de formatDgt4Csv comenzando en TipoMovimiento, conservando las 12 columnas exactas del contrato.

[Bloqueante] tests/qa-adr026-sirla.test.ts:243,266 - Tests unitarios de generación CSV validan la firma errónea con columna 'No' y omitiendo 'Horario' | Impacto: Falso positivo en tests unitarios que enmascara la ruptura del contrato de interoperabilidad SIRLA | Solución: Actualizar las aserciones de expect(lines[0]) y expect(lines[1]) en DGT-3 y DGT-4 para reflejar las 10 columnas normadas (con Horario) y 12 columnas normadas respectivamente.

[Bloqueante] README.md:114 - Truncamiento accidental de líneas 115 a 156 del archivo canónico (eliminación de ~42 funciones/componentes documentados desde maskCedula hasta KpiCard) | Impacto: Pérdida involuntaria de documentación canónica e inventario de arquitectura del proyecto | Solución: Restaurar el bloque truncado al pie de la tabla en README.md manteniendo los 6 nuevos registros documentados de DGT-3 y DGT-4.

---

## 3. Matriz de Auditoría Exhaustiva

| Dimensión Auditada | Evaluación | Evidencia / Comportamiento Observado |
| :--- | :---: | :--- |
| **Aislamiento Multi-Tenant** | **CONFORME** | `companyId` extraído forzosamente de sesión en actions y endpoints; 0 parámetros de override externo. |
| **Sanitización CSV Injection** | **CONFORME** | RFC 4180 con neutralización determinista de `=, +, -, @, \t, \r` anteponiendo comilla simple. |
| **Pre-flight Validation M10** | **CONFORME** | Cédulas verificadas bajo Módulo 10 JCE (< 15 ms); salarios > 0 y cargos obligatorios. |
| **Resumen Ejecutivo PDF** | **CONFORME** | Generación vectorial PDFKit con desglose, casilla de sello ministerial y sello digital SHA-256. |
| **Contrato Layout CSV DGT-3** | **NO CONFORME** | Columna 'No' espuria en posición 1 y omisión de columna 9 'Horario' (incumple ADR 026 §5.2). |
| **Contrato Layout CSV DGT-4** | **NO CONFORME** | Columna 'No' espuria generando 13 columnas en vez de 12 (incumple ADR 026 §5.2). |
| **Primitivas Baseline Web** | **CONFORME** | Modal de auditoría con `<dialog>` nativo accesible y Bento Grid con `@container`. |
| **Estándar Visual & Tokens** | **CONFORME** | 0 clases `dark:`, 0 `outline-none`, estados de carga, vacío, error, éxito y disabled completos. |
| **Frontera Flight RSC** | **CONFORME** | 0 fugas de objetos Date o Decimal; serialización íntegra (`npm run test:flight` verde). |
| **Integridad de Documentación** | **NO CONFORME** | `README.md` truncado accidentalmente al final de la tabla técnica. |

---

## 4. Veredicto Final

**CAMBIOS REQUERIDOS**
