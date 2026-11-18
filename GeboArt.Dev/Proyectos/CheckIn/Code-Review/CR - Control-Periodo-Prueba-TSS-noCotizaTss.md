---
tipo: revision-codigo
proyecto: "CheckIn"
etapa_respira: "Implementacion"
fecha: "2026-11-18"
certeza_epistemica: "[Seguro]"
tags: ["CheckIn", "code-review", "qa", "seguridad", "tss", "ley-87-01", "art-32-ct", "periodo-prueba", "adr-027"]
---

# INFORME DE CODE REVIEW — AUDITORÍA ADR 027 (CERTIFICACIÓN FINAL)

- **Iniciativa:** Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta de Cotización (`noCotizaTss`) (ADR 027)
- **Fecha:** 2026-11-18
- **Auditor:** `code-reviewer` (Equipo CheckIn / TÊTE 360)
- **Contrato Base:** [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 027 - Control de Periodo de Prueba TSS y Alerta noCotizaTss|ADR 027]]
- **Informe de QA:** [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Control-Periodo-Prueba-TSS-noCotizaTss|QA ADR 027 (APROBADO)]]
- **Estado de Pruebas Automatizadas:** 176 suites pasadas, 2,562 tests en verde (100% pass, 0 fallos, 0 regresiones)
- **Estado:** **APROBADO — LISTO PARA MERGE**

---

## 1. Verificación de Entorno y Suite de Pruebas (DoD)

- **Auditoría de Patrones Legados (`modern-web-guidance legacy-scan`):**
  - Ejecución formal: `npx modern-web-guidance@latest legacy-scan .`
  - Código auditado de la feature (`src/lib/domain/payroll/tss-probation.ts`, `src/lib/domain/payroll-engine.ts`, `src/app/admin/empleados/actions.ts`, `src/components/payroll/tss-probation-badge.tsx`, `src/components/payroll/tss-formalize-dialog.tsx`, `src/app/admin/empleados/employee-form.tsx`, `src/components/payroll/collaborator-breakdown-drawer.tsx`): **0 infracciones / 0 patrones legados**.
  - Frontmatter de QA: Certificación obligatoria de `legacy_web_scan: "PASSED"` verificada.
- **Tests Específicos de la Feature (ADR 027):** 2 suites de prueba, 26 tests unitarios y de interfaz ejecutados y 100% aprobados en verde:
  - `tests/qa-adr027-tss-probation.test.ts` (15 tests passed en 9 ms)
  - `tests/qa-adr027-tss-ui.test.tsx` (11 tests passed en 40 ms)
- **Barrera Server-to-Client (`npm run test:flight`):** 2 archivos pasados, 5 tests verdes (0 objetos `Decimal` o instancias de clase crudas cruzando la frontera de serialización Flight RSC hacia componentes clientes).
- **Suite Global Vitest (`npm test`):** 176 suites pasadas (7 skipped intencionales de integración externa de BD), 2,562 tests pasados, 0 fallos, 0 regresiones.

---

## 2. Hallazgos Auditados y Verificación de Criterios Críticos

0 hallazgos bloqueantes detectados.

### 2.1. Seguridad y Aislamiento Multi-Tenant
- **Sesión y Aislamiento por Empresa:**
  - En `src/app/admin/empleados/actions.ts`, la Server Action `toggleEmployeeTssCotizacionAction` invoca de forma obligatoria `await requireManager()` al inicio del flujo, garantizando privilegios administrativos (`ADMIN` o `HR`).
  - La transacción de base de datos (`db.$transaction`) valida estrictamente la pertenencia del colaborador: `tx.employee.findFirst({ where: { id: employeeId, companyId: s.companyId } })`. Si el colaborador pertenece a otro tenant o no existe, retorna error neutral `EMPLOYEE_NOT_FOUND` sin filtrar detalles de otras organizaciones.
- **Trazabilidad Inmutable en Bitácora (`AuditLog`):**
  - Todo cambio en la bandera `noCotizaTss` inserta síncronamente un registro en `AuditLog` con la acción `employee.tss_cotizacion.toggle`, asociando `companyId`, `actorId`, `entity: 'Employee'`, `entityId` y capturas completas `before: { noCotizaTss }` y `after: { noCotizaTss, reason }`.

### 2.2. Cumplimiento de Contratos del ADR 027 y Normativa Laboral Dominicana
- **Persistencia Relacional y Migración Idempotente:**
  - `prisma/schema.prisma` incorpora `noCotizaTss Boolean @default(false)` tanto en `Employee` como en `PayrollItem` (snapshot histórico inmutable), con índice compuesto `@@index([companyId, noCotizaTss])` optimizando consultas masivas.
  - La migración SQL `20261118020000_add_no_cotiza_tss` aplica cláusulas seguras `IF NOT EXISTS` garantizando idempotencia y ejecución no destructiva en staging/producción.
- **Módulo de Dominio Puro (`src/lib/domain/payroll/tss-probation.ts`):**
  - Implementa la función pura y determinista `getTssProbationStatus(hireDate, noCotizaTss, referenceDate)` con presupuesto de latencia verificado < 0.02 ms por invocación.
  - Normaliza estrictamente a medianoche UTC (`toUtcMidnight`) neutralizando desfases horarios y daylight saving.
  - Modela con exactitud matemática el Art. 32 del Código de Trabajo (90 días calendario): en el Día 90 el período se reporta activo ("Último día de período de prueba (90/90)"), y en el Día 91 se declara fatalmente vencido (`category: "PROBATION_EXPIRED"`, `isExpired: true`, `daysOverdue: 1`).
- **Motor de Nómina Puro (`src/lib/domain/payroll-engine.ts`):**
  - En `evaluatePayrollItem`, cuando `noCotizaTss: true`:
    - Las deducciones del trabajador (AFP 2.87% y SFS 3.04%) y las contribuciones patronales (AFP 7.10%, SFS 7.09%, SRL 1.10% e INFOTEP 1.00%) se liquidan de forma estricta en RD$ 0.00.
    - Base imponible para el Impuesto Sobre la Renta (ISR, Ley 11-92): al no existir aportes a la seguridad social deducibles, `taxableIncome` coincide íntegramente con `grossAmount` (`Math.max(0, grossAmount - tss.afpEmployee - tss.sfsEmployee)`), liquidando la retención fiscal conforme a la escala progresiva oficial de la DGII sin menoscabo tributario.
    - Se persiste el snapshot `noCotizaTss: true` en el `EvaluatedPayrollItem`.
- **Inmutabilidad Contable Estricta de Nóminas Cerradas:**
  - En `toggleEmployeeTssCotizacionAction`, la consulta para recálculo filtra explícita e irrevocablemente nóminas abiertas: `where: { companyId: s.companyId, status: { not: "CLOSED" }, isLocked: false }`.
  - Las nóminas cerradas (`status === 'CLOSED'`) o bloqueadas (`isLocked === true`) nunca son alteradas, respetando el principio de inmutabilidad y no-repudio contable.

### 2.3. Calidad de Código, Primitivas Baseline y Estándar Visual (WCAG 2.1 AA)
- **Primitivas Nativas Baseline Web:**
  - `TssFormalizeDialog` utiliza la primitiva estándar HTML5 `<dialog>` invocando la API nativa `.showModal()` y `.close()`, con trap de foco accesible, cierre con tecla `Escape` y descarte al hacer clic en el backdrop.
  - `TssProbationBadge` implementa CSS Container Queries (`@container`), modulando de forma adaptativa el texto del chip (`En prueba TSS (X días restantes)` en anchos >= 280px y `Prueba TSS (X d)` en anchos reducidos) sin acoplamiento a la ventana global (`window.innerWidth`).
- **Accesibilidad y Tokens Semánticos:**
  - Ausencia absoluta de clases `focus-visible:outline-none` en componentes de la feature (remediación verificada de `BUG-QA-027-01`).
  - Preservación de anillos de foco visibles y accesibles (`focus-visible:ring-2 focus-visible:ring-brand focus-visible:ring-offset-2`).
  - Touch targets conformes a WCAG 2.1 AA (>= 44px, `min-h-[44px] min-w-[44px]`).
  - Tematización 100% semántica basada en tokens CSS de FlyonUI/Tailwind v4 (`bg-warning-bg`, `text-warning`, `border-warning/40`, `bg-error-bg`, `text-error`), con cero prefijos `dark:`.
- **UX Preventiva en Formulario de Colaborador (`employee-form.tsx`):**
  - Detección asistida en altas de colaboradores con antigüedad <= 90 días, ofreciendo botón contextual en 1 clic ("Marcar en período de prueba (Art. 32 CT)") con iconografía Lucide (`Sparkles`).

---

## 3. Matriz de Auditoría Exhaustiva

| Dimensión Auditada | Evaluación | Evidencia / Comportamiento Observado |
| :--- | :---: | :--- |
| **Auditoría Patrones Legados** | **CONFORME** | `legacy_web_scan: "PASSED"` certificado por `modern-web-guidance`. 0 patrones legados en código de la feature. |
| **Aislamiento Multi-Tenant** | **CONFORME** | Validación estricta de `companyId` en `findFirst`, bloqueo de acceso en `requireManager()`. |
| **Cómputo 90 Días Art. 32 CT** | **CONFORME** | Algoritmo determinista en `tss-probation.ts`, día 90 activo (0 d restantes), día 91 vencido (1 d overdue). |
| **Exención TSS & Base ISR** | **CONFORME** | Deducciones y aportes TSS en 0.00 RD$; `taxableIncome` para ISR liquidado sobre el 100% de `grossAmount`. |
| **Inmutabilidad Nóminas Cerradas** | **CONFORME** | Cláusula `where: { status: { not: 'CLOSED' }, isLocked: false }`. Nóminas cerradas 100% intactas. |
| **Snapshot Histórico en Nómina** | **CONFORME** | Campo `noCotizaTss` persistido en `PayrollItem` para preservar fidelidad contable histórica. |
| **Primitivas Baseline Web** | **CONFORME** | Modal accesible con `<dialog>` nativo y chips adaptativos con Container Queries (`@container`). |
| **Estándar Visual & Accesibilidad**| **CONFORME** | 0 clases `dark:`, 0 `outline-none`, anillos de foco visibles y touch targets >= 44px (WCAG 2.1 AA). |
| **Frontera Flight RSC** | **CONFORME** | 0 fugas de objetos `Decimal` o `Date` crudos hacia Client Components (`npm run test:flight`). |
| **No-Regresión Global** | **CONFORME** | 100% verde en suite global (`npm test` con 2,562 tests pasados en 176 archivos). |

---

## 4. Veredicto Final

**LISTO PARA MERGE**
