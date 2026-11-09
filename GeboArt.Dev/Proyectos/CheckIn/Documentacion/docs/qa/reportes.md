# Informe de QA: Módulo de Reportes, Analítica y Exportaciones (`reportes`)

Fecha: 2026-10-19 · Rol: QA Engineer · Iteración: Vuelta 1  
Documentos validados:
- Spec: `docs/specs/reportes.md` (H1 a H7)
- UX: `docs/ux/reportes.md` + `design-system/checkin/MASTER.md` + `design-system/checkin/pages/reportes.md`
- ADR: `docs/adr/008-reportes.md` (B1–B4, F1–F5)

---

## 1. Ejecución de Suites y Compilación

| Comando | Resultado | Detalle |
|---|---|---|
| `npm test` | **OK** | 64 archivos de prueba en verde, **1,287 tests superados** (`reports-engine.test.ts`, `report-validation.test.ts`, `actions.test.ts`, `report-presentation.test.ts`, `report-ui.test.ts`, `tests/qa-reportes.test.ts`, `contrast.test.ts`). |
| `npx next typegen && npx tsc --noEmit` | **OK** | 0 errores de tipos TypeScript. Tipos de rutas de Next.js 16 generados limpiamente. |
| `npm run lint` | **OK** | 0 errores y 0 advertencias de ESLint en todo el proyecto. |
| `npm run build` | **OK** | Compilación de producción con Next.js 16.4 (Turbopack) exitosa; ruta `/admin/reportes` optimizada con Partial Prerendering (PPR). |

---

## 2. Tabla de Verificación de Criterios Gherkin y Casos Límite

| Criterio Gherkin / Caso | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| **H1 · Escenario 1**: Acceso a biblioteca clasificada en 4 categorías (`attendance`, `hours`, `payroll`, `audit`) con metadatos descriptivos en barra unificada. | `tests/qa-reportes.test.ts` → `QA - H1: Caso Feliz`<br>`src/lib/ui/report-presentation.test.ts` → `metadatos de categorías` | **OK** |
| **H1 · Escenario 2**: Presets rápidos de rango de fecha dominicanos (`this_week`, `this_fortnight`, `this_month`, `last_month`, `custom`) calculados en zona horaria America/Santo_Domingo. | `tests/qa-reportes.test.ts` → `QA - H1: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `resuelve presets dominicanos` | **OK** |
| **H1 · Escenario 3 (Caso límite)**: Validación de límite máximo de 366 días (prevención DoS / desbordamiento de memoria) con rechazo y mensaje accesible de error. | `tests/qa-reportes.test.ts` → `QA - H1: Caso Límite 1`<br>`src/lib/reports/report-validation.test.ts` → `rechaza rangos que excedan 366 días` | **OK** |
| **H1 · Escenario 4 (Caso límite)**: Validación de rango invertido (`from > to`) rechaza la consulta con mensaje `"La fecha inicial no puede ser posterior a la fecha final"`. | `tests/qa-reportes.test.ts` → `QA - H1: Caso Límite 2`<br>`src/lib/reports/report-validation.test.ts` → `rechaza rangos invertidos` | **OK** |
| **H1 · Escenario 5**: Filtro en cascada por sucursal y empleado (`filterOptions.employees` filtrados según `branchId` seleccionado). | `tests/qa-reportes.test.ts` → `QA - H1: Caso Feliz`<br>`src/lib/reports/report-validation.test.ts` → `normaliza y filtra por sucursal/empleado` | **OK** |
| **H2 · Escenario 1**: Consolidación exacta de asistencia: días programados vs asistidos, ausencias, porcentaje de asistencia (`attendedDays / scheduledDays * 100`). | `tests/qa-reportes.test.ts` → `QA - H2: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `calcula asistencia y ausencias` | **OK** |
| **H2 · Escenario 2**: Desglose de minutos de tardanza brutos vs netos (tras deducir tolerancia de empresa) y minutos de salida anticipada (`earlyLeaveMinutes`). | `tests/qa-reportes.test.ts` → `QA - H2: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `tardanzas brutas y netas` | **OK** |
| **H2 · Escenario 3 (Caso límite)**: Días libres contratados o excepciones forzadas (`isFreeDay: true`) excluidos de días programados (no computan como ausencia). | `tests/qa-reportes.test.ts` → `QA - H2: Caso Límite 1`<br>`src/lib/domain/reports-engine.test.ts` → `excluye días libres de programados` | **OK** |
| **H2 · Escenario 4 (Caso límite)**: Marcajes fuera de geocerca identificados con bandera `OUT_OF_GEOFENCE`, estado `PENDING` y distancia física en metros destacada en badge. | `tests/qa-reportes.test.ts` → `QA - H2: Caso Límite 2`<br>`src/lib/domain/reports-engine.test.ts` → `detecta marcajes fuera de geocerca` | **OK** |
| **H3 · Escenario 1**: Clasificación laboral dominicana exacta: ordinarias $\le 44\text{ h/sem}$, extras al 35% ($44\text{ h} < \text{sem} \le 68\text{ h}$), recargo nocturno 15% (21:00 a 07:00) y feriados al doble (Art. 205). | `tests/qa-reportes.test.ts` → `QA - H3: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `clasifica horas legales dominicanas` | **OK** |
| **H3 · Escenario 2 (Caso límite)**: Horas extras que superan 68 horas semanales liquidadas al 100% de recargo según Art. 203 del Código de Trabajo. | `tests/qa-reportes.test.ts` → `QA - H3: Caso Límite`<br>`src/lib/domain/reports-engine.test.ts` → `horas extras sobre 68h al 100%` | **OK** |
| **H3 · Escenario 3**: Cómputo de importes monetarios por recargo multiplicando por la tarifa horaria legal (Art. 138, divisor 190.64) y subtotales por sucursal. | `tests/qa-reportes.test.ts` → `QA - H3: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `totales monetarios por sucursal` | **OK** |
| **H4 · Escenario 1**: Consolidación financiera de salarios base, horas extras, ingresos brutos, retenciones laborales (AFP 2.87%, SFS 3.04%, ISR) y salario neto. | `tests/qa-reportes.test.ts` → `QA - H4: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `consolida nómina cerrada` | **OK** |
| **H4 · Escenario 2**: Cómputo de aportes patronales Ley 87-01 (AFP 7.10%, SFS 7.09%, SRL 1.10%, INFOTEP 1.00% con topes cotizables CNSS) y Costo Total Empresa (`grossAmount + totalEmployerTss`). | `tests/qa-reportes.test.ts` → `QA - H4: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `aportes patronales y costo empresa` | **OK** |
| **H4 · Escenario 3 (Caso límite)**: Inclusión transparente de periodos en borrador (`includeDrafts`) distinguidos con estado `DRAFT` y sumatoria proyectada. | `tests/qa-reportes.test.ts` → `QA - H4: Caso Límite`<br>`src/lib/domain/reports-engine.test.ts` → `soporte de borradores` | **OK** |
| **H5 · Escenario 1**: Bitácora cronológica descendente de `AuditLog` con filtros por acción, actor y búsqueda textual de entidad. | `tests/qa-reportes.test.ts` → `QA - H5: Caso Feliz`<br>`src/lib/domain/reports-engine.test.ts` → `construye reporte de auditoría` | **OK** |
| **H5 · Escenario 2 (Caso límite / Seguridad)**: Protección de datos y privacidad (Ley 172-13): censura recursiva con `[REDACTED]` de `passwordHash`, `pin`, `pinHash`, `faceTemplateEnc`, `kioskSecret`, `secret`, `token` y `biometricConsentText`. | `tests/qa-reportes.test.ts` → `QA - H5: Caso Límite (Seguridad)`<br>`src/lib/domain/reports-engine.test.ts` → `censura claves sensibles recursivamente` | **OK** |
| **H6 · Escenario 1**: Exportación CSV bajo norma RFC 4180 con inclusión obligatoria del BOM UTF-8 (`\uFEFF`) al inicio para renderizado nativo sin corrupción en Microsoft Excel. | `tests/qa-reportes.test.ts` → `QA - H6: Caso Feliz`<br>`src/app/admin/reportes/actions.test.ts` → `exporta con BOM UTF-8` | **OK** |
| **H6 · Escenario 2 (Caso límite / Seguridad CWE-1236)**: Neutralización estricta de Formula Injection anteponiendo `'` a celdas que inicien con `=`, `+`, `-`, `@`, `\t`, `\r` (incluyendo espacios previos). | `tests/qa-reportes.test.ts` → `QA - H6: Caso Límite (Seguridad CWE-1236)`<br>`src/lib/domain/reports-engine.test.ts` → `mitiga inyección de fórmulas` | **OK** |
| **H6 · Escenario 3**: Registro permanente e inmutable en `AuditLog` de la acción `report.exported` al descargar cualquier archivo CSV. | `tests/qa-reportes.test.ts` → `QA - H6`<br>`src/app/admin/reportes/actions.test.ts` → `registra auditoría report.exported` | **OK** |
| **H6 · Escenario 4**: Vista de impresión institucional formal (`@media print` / PDF) con membrete (RNC, razón social, rango analizado, leyenda de emisión) y bloque de firmas para RRHH. | `tests/qa-reportes.test.ts` → `QA - UX y Accesibilidad`<br>`src/app/admin/reportes/components/print-letterhead.tsx` | **OK** |
| **H7 · Escenario 1**: 4 tarjetas de indicadores ejecutivos (KPIs) en cabecera con tipografía en `tabular-nums` y tonos semánticos según metas. | `tests/qa-reportes.test.ts` → `QA - H7: Caso Feliz`<br>`src/lib/ui/report-presentation.test.ts` → `formatPercent y formatMinutesLabel` | **OK** |
| **H7 · Escenario 2 (Caso límite)**: Resiliencia ante rangos sin actividad: cálculo protegido contra división por cero, retornando `0.0%` sin excepciones `NaN` ni `Infinity`. | `tests/qa-reportes.test.ts` → `QA - H7: Caso Límite`<br>`src/lib/domain/reports-engine.test.ts` → `previene división por cero` | **OK** |
| **H7 · Escenario 3**: Widget de comparativa visual por sucursal implementado con barras nativas HTML/CSS con atributos accesibles `role="progressbar"`, `aria-valuenow`, `aria-valuemin="0"`, `aria-valuemax="100"`. | `tests/qa-reportes.test.ts` → `QA - H7 y UX`<br>`src/app/admin/reportes/reports-dashboard.tsx` | **OK** |
| **Seguridad y Control de Acceso**: Acceso exclusivo para `SUPER_ADMIN`, `ADMIN` y `HR` (`requireManager()`). Bloqueo categórico y exclusión del menú para `SUPERVISOR` y `EMPLOYEE`. | `tests/qa-reportes.test.ts` → `QA - Seguridad y Control de Acceso`<br>`src/lib/admin/modules.test.ts` → `acceso según roles` | **OK** |
| **UX / Design System / WCAG 2.1 AA**: Uso exclusivo de tokens semánticos CSS (`--bg`, `--surface`, `--brand`, `--muted`); cero uso de `dark:`, `zinc-*`, `opacity-50`, `Arial` ni `Geist`. Soporte de navegación por teclado en pestañas (`role="tablist"`, `ArrowLeft`, `ArrowRight`, `Home`, `End`). | `tests/qa-reportes.test.ts` → `QA - UX y Accesibilidad WCAG 2.1 AA`<br>`tests/qa-rediseno.test.ts` → `consistencia de tokens` | **OK** |

---

## 3. Bugs Encontrados

No se encontraron defectos funcionales, de cálculo legal, de inyección de código, de privacidad ni de accesibilidad en la implementación del módulo de reportes.

---

## 4. Veredicto Final

**APROBADO**
