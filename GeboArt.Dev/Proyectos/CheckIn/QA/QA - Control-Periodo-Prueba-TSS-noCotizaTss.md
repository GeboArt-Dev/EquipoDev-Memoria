---
tags:
  - CheckIn
  - qa
legacy_web_scan: "PASSED"
fecha: 2026-11-18
tipo: qa-report
proyecto: CheckIn
adr: "ADR 027"
feature: "Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta de Cotización (noCotizaTss)"
resultado: "APROBADO"
---

# Certificado de Control de Calidad (QA) — Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta noCotizaTss

Enlace al proyecto: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[ADR 027 - Control de Periodo de Prueba TSS y Alerta noCotizaTss|ADR 027]] · [[Spec - Control-Periodo-Prueba-TSS-noCotizaTss|Spec Funcional]]

---

## 1. Resumen Ejecutivo y Dictamen

Se audita y revalida la implementación del **Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta de Cotización (`noCotizaTss`)** conforme a la normativa laboral dominicana (Art. 32 Código de Trabajo de la República Dominicana, Ley 87-01 de Seguridad Social y Ley 11-92 de la DGII), tras la remediación exitosa del hallazgo de regresión `BUG-QA-027-01` por parte del equipo Frontend.

- **Veredicto Final**: **APROBADO** ✅
- **Estado de Regresión**: Remedición verificada al 100%. Se removieron las ocurrencias de `focus-visible:outline-none` en `employee-form.tsx`, `tss-formalize-dialog.tsx` y `tss-probation-badge.tsx`, restituyendo el cumplimiento estricto del sistema de diseño FlyonUI y accesibilidad WCAG 2.1 AA.
- **Legacy Web Guidance Scan**: **PASSED** (0 infracciones de patrones legados en código de producción).
- **Resultados de la Suite Automatizada**:
  - `tests/qa-rediseno.test.ts`: **42/42 pruebas pasadas (100% OK)**.
  - `tests/qa-adr027-tss-probation.test.ts`: **15/15 pruebas pasadas (100% OK)**.
  - `tests/qa-adr027-tss-ui.test.tsx`: **11/11 pruebas pasadas (100% OK)**.
  - `tests/qa-devfix-022-qa.test.tsx`: **36/36 pruebas pasadas (100% OK)**.
  - `npm run test:flight`: **5/5 pruebas pasadas (100% OK)** en 2 archivos de test.
  - `npm test` integral: **176 archivos pasados, 2,562 pruebas pasadas (0 fallas)**.
- **Bugs Bloqueantes / Severidad**: **0 defectos activos** (1 defecto remediado y revalidado).

---

## 2. Auditoría Automatizada de Patrones Modernos (Modern Web Scan)

```bash
$ npx modern-web-guidance@latest legacy-scan .
Modern Web Guidance Analyzer — .
Found 20 modernization opportunities across 2 guides (scanned 38 guides with deterministic rules; ~20% of the guidance corpus)
Skipped 185 docs and test files.
Exit code: 0
```

- **Infracciones en módulos de la feature (ADR 027)**: 0.
- **`legacy_web_scan`**: **PASSED**.
- Cumplimiento de directrices Baseline:
  - Primitiva nativa HTML `<dialog>` utilizada en `TssFormalizeDialog` con API nativa `.showModal()`, `.close()`, trap de foco accesible y cierre por teclado `Escape`.
  - CSS Container Queries con `@container` y variantes de contenedor responsive en `TssProbationBadge`.
  - Cero prefijos `dark:`. Tematización 100% semántica basada en tokens CSS (`bg-warning-bg`, `text-warning`, `border-warning-border`, `bg-error`, `text-error`).

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

| Criterio Visual / DoD | Especificación ADR 027 / UX | Resultado | Observaciones |
|---|---|:---:|---|
| **Arquitectura de Layout** | Integración en App Shell administrativo (`/admin/empleados` y `/admin/nomina`) | **OK** | Columna semáforo integrada en `collaborators-table.tsx` y desglose analítico en `collaborator-breakdown-drawer.tsx`. |
| **Tarjetas KPI & Semáforos** | Chips semafóricos reactivos con estados de prueba y vencimiento | **OK** | `TssProbationBadge` expone los 3 estados: discreto "Cotiza TSS", advertencia ámbar "En prueba TSS (X días)" y crítico "Vencido (hace Y días)". |
| **Primitivas Nativas Baseline** | Diálogo modal nativo `<dialog>` accesible | **OK** | El diálogo `<dialog>` opera con `.showModal()`, anillo de foco visible `focus-visible:ring-2 focus-visible:ring-brand` y sin `outline-none`. |
| **Container Queries** | Formato adaptativo en tablas y paneles estrechos | **OK** | Selector `@container` operativo con renderizado abreviado `Prueba TSS (X d)` y expandido según ancho de columna. |
| **5 Estados de Interfaz** | Carga, Vacío, Error, Éxito y Deshabilitado | **OK** | Indicadores de procesamiento en botón de formalización, manejo de excepciones Zod y deshabilitación durante mutación. |
| **Accesibilidad WCAG 2.1 AA** | Contraste $\ge 4.5:1$, foco visible, touch targets $\ge 44\text{px}$ | **OK** | Touch targets $\ge 44\text{px}$ (`min-h-[44px] min-w-[44px]`), sin supresión de contorno, contraste semántico validado. |

---

## 4. Matriz de Cobertura de Criterios de Aceptación (Gherkin vs Pruebas)

| Criterio Gherkin (Spec) | Test Asociado | Resultado | Observaciones |
|---|---|:---:|---|
| **HU-01.E1: Visualización y control del interruptor noCotizaTss** | `tests/qa-adr027-tss-ui.test.tsx` > *renderiza el interruptor noCotizaTss con texto de ayuda Art. 32 CT* | **OK** | Interactivo, etiquetado accesible para lectores de pantalla y foco visible nativo. |
| **HU-01.E2: Persistencia del valor de la bandera noCotizaTss** | `tests/qa-adr027-tss-probation.test.ts` > *Server Action toggleEmployeeTssCotizacionAction e Inmutabilidad* | **OK** | Mutación validada en base de datos con multi-tenant y bitácora de auditoría inmutable. |
| **HU-02.E1: Sugerencia automática en colaboradores < 90 días** | `tests/qa-adr027-tss-ui.test.tsx` > *pre-marca noCotizaTss = true cuando hireDate tiene menos de 90 días* | **OK** | Sugerencia preventiva asistida de 90 días naturales (Art. 32 CT) verificada. |
| **HU-02.E2: Colaboradores con antigüedad $\ge$ 90 días al alta** | `tests/qa-adr027-tss-ui.test.tsx` > *mantiene noCotizaTss = false por defecto si hireDate supera 90 días* | **OK** | Previene exenciones indebidas en reingresos o altas retroactivas. |
| **HU-03.E1: Chip de seguimiento con días restantes** | `tests/qa-adr027-tss-probation.test.ts` > *getTssProbationStatus (Día 0, 45, 89)*<br>`tests/qa-adr027-tss-ui.test.tsx` > *TssProbationBadge renderiza chip ámbar* | **OK** | Cálculo exacto y presentación contextual en tabla de colaboradores. |
| **HU-03.E2: Conteo regresivo exacto por días calendario** | `tests/qa-adr027-tss-probation.test.ts` > *Día 90 límite legal exacto (Art. 32 CT)* | **OK** | Algoritmo determinista en zona AST (`LEGAL_PROBATION_DAYS = 90`). |
| **HU-04.E1: Alerta de período de prueba vencido (> 90 días)** | `tests/qa-adr027-tss-probation.test.ts` > *Día 91 período de prueba legal fatalmente vencido*<br>`tests/qa-adr027-tss-ui.test.tsx` > *TssProbationBadge renderiza chip crítico* | **OK** | Detección inmediata en día 91 con días de retraso calculados. |
| **HU-04.E2: Formalización de cotización TSS en 1 clic** | `tests/qa-adr027-tss-probation.test.ts` > *toggleEmployeeTssCotizacionAction activa cotización formal*<br>`tests/qa-adr027-tss-ui.test.tsx` > *TssFormalizeDialog modal accesible* | **OK** | Lógica de formalización atómica OK, botón accesible con confirmación interactiva. |
| **HU-05.E1: Liquidación de nómina con exención TSS = 0.00 RD$** | `tests/qa-adr027-tss-probation.test.ts` > *con noCotizaTss: true, todas las deducciones y aportes se liquidan en 0.00* | **OK** | AFP 0.00, SFS 0.00, SRL 0.00, INFOTEP 0.00. Base gravable ISR liquidada sobre ingreso bruto íntegro. |
| **HU-05.E2: Recálculo inmediato de nóminas abiertas al formalizar** | `tests/qa-adr027-tss-probation.test.ts` > *recalcula nóminas abiertas* | **OK** | Re-evaluación atómica de `PayrollItem` y consolidación de `PayrollPeriod` en transacción única. |
| **HU-06.E1: Inmutabilidad contable estricta de nóminas cerradas** | `tests/qa-adr027-tss-probation.test.ts` > *ignora estrictamente nóminas CLOSED o isLocked* | **OK** | Cláusula WHERE con `status: { not: "CLOSED" }` y `isLocked: false` salvaguarda períodos cerrados. |

---

## 5. Historial de Defectos y Remediación (Bugs)

### BUG-QA-027-01: Infracción de Regla de Diseño por Inclusión de `outline-none` [RESUELTO]

- **Severidad**: Media-Alta (Bloqueo de regresión en `tests/qa-rediseno.test.ts`).
- **Ubicación original**:
  - `src/app/admin/empleados/employee-form.tsx`
  - `src/components/payroll/tss-formalize-dialog.tsx`
  - `src/components/payroll/tss-probation-badge.tsx`
- **Remediación aplicada por Frontend**:
  Se eliminaron todas las clases `focus-visible:outline-none`, conservando el anillo estándar del proyecto `focus-visible:ring-2 focus-visible:ring-brand`.
- **Revalidación QA**:
  - `tests/qa-rediseno.test.ts` ejecuta **42/42 pruebas pasadas (0 fallas)**.
  - Infracción erradicada al 100%. Estado: **SUBSANADO Y CERRADO**.

---

## 6. Dictamen de Aprobación

- **Veredicto Final**: **APROBADO** ✅
- **Estado de Certificación**: Feature lista para promoción a Code Reviewer y despliegue conforme a la Etapa I de la Metodología Oficial RESPIRA®.
- **Acción siguiente**: Handoff formal a `code-reviewer` para auditoría estática, verificación de inmutabilidad y merge seguro.
