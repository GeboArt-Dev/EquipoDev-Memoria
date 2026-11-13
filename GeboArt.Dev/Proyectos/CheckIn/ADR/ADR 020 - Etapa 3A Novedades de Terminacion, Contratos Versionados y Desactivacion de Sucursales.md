---
tipo: adr
estado: aprobado-condicionado
proyecto: CheckIn
etapa: 3A
fecha: 2026-11-11
fecha-propuesta: 2026-11-10
fecha-revision: "2026-11-11 (2.ª ronda de decisiones del dueño, §9.4; M0 con CR APROBADO)"
aprobacion: "Dueño, 2026-11-11, condicionada (ver §9.3 y §9.4)"
condiciones-activacion: [validacion-abogado-laboral, auditoria-no-penalizacion-code-reviewer, factores-prorrateo-ratificados-por-dueno, q8-en-verde, devfix-0-2-3-h13]
autor: architect
version-objetivo: 0.3.0
tags: [checkin, adr, etapa-3a]
---

# ADR 020: Etapa 3A. Novedades de terminación, contratos versionados y desactivación de sucursales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales|Spec Etapa 3 (aprobada)]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - etapa-3a-novedades-contratos-sucursales|UX Etapa 3A]] · Legal: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - inventario-datos-novedades-para-abogado|Ficha de datos para el abogado laboral]] · Decisiones: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Baja solo por Novedad]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - desactivacion-sucursales-y-limites-por-plan|Desactivación de sucursales]] · Devfix previos: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - kiosco-dispositivo-y-nomina-bajas|Fix 0.2.1]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-kiosco-dispositivo-y-nomina-bajas|QA 0.2.1]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-kiosco-dispositivo-y-nomina-bajas|CR 0.2.1]] · [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021|Fix 0.2.2]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-eliminar-descuentos-tardanza-y-hallazgos-cr-021|QA 0.2.2]] · Migraciones: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/M0 - reconciliacion-drift-migraciones|M0]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - m0-reconciliacion-drift-migraciones|CR M0 (APROBADO)]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|CR Etapa 2]] · [[007-turnos-recurrencia|ADR 007]] · [[006-nomina|ADR 006 (nómina)]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 010 - Fortalecimiento Arquitectonico, Aislamiento Multi-Tenant y Resiliencia|ADR 010]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 012 - Modo Quiosco Fisico y Terminal de Sucursal|ADR 012]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 014 - Sistema de Colaboradores Onboarding con OCR Biometria Facial y Enrolamiento OTP|ADR 014]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]]

> **Numeración.** Hay dos ADR con el número 019 ([[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Modernizacion Integral de Interfaz Grafica y Experiencia de Usuario|019 Modernización UI]] y [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|019 Multi-Empresa]]). Este ADR toma el **020** para no agravar la colisión. Se recomienda renombrar uno de los dos 019 en una tarea de documentación aparte; este ADR no los renombra.
>
> **Estado: aprobado-condicionado (dueño, 2026-11-11), revisado en la 2.ª ronda del mismo día (§9.4).** El desarrollo de la 3A arranca. En producción, las Novedades de terminación con causa legal quedan **apagadas** con el flag `CHECKIN_FLAG_NOVEDADES` hasta que se cumplan **dos** condiciones: (1) un abogado laboral valida el anexo legal y (2) una auditoría del `code-reviewer` confirma que el sistema **solo mide tiempo** y no aplica multas ni descuentos (Arts. 42, 132 y 201 del Código de Trabajo). El prorrateo de la nómina parcial va detrás de su propio flag, `CHECKIN_FLAG_PAYROLL_PRORATION`. **Desde la 2.ª ronda ya no exige al contador:** los factores quedaron ratificados por el dueño con base en el Reglamento 258-93 (§4.6 y §8.5). **No existe base de datos de producción** (decisión D-11): las precauciones que solo protegían datos productivos se retiran (§3.1, §3.4 y §9.4). **M0 está implementada y con CR APROBADO.**

---

## 0. Pre-flight y diagnóstico

- **Memoria.** `[Seguro]` En `Aprendizajes/Hipotesis-Validadas.md` del proyecto no hay ningún patrón invalidado que coincida con las alternativas evaluadas aquí (H1 a H4 tratan de onboarding, canales y OTP). Tampoco coinciden las alternativas nuevas de la 2.ª ronda (regularización de marca, compuerta del contador, concesión de HR). No se descarta ninguna alternativa por grounding histórico.
- **Stack.** `[Seguro]` Next.js 16 App Router, React 19.3, Prisma 6.19 sobre PostgreSQL (Supabase, pooler de transacción 6543 y sesión 5432), zod 4, date-fns-tz, Tailwind v4 y lucide-react (`package.json`, versión 0.2.2 en el working tree tras los devfix 0.2.1 y 0.2.2).

### 0.1 Hallazgos verificados en el código que condicionan el diseño

| # | Hallazgo | Evidencia | Impacto en 3A |
|---|---|---|---|
| H-1 | `[Seguro]` La **proyección borra el historial de los inactivos**: `resolveEffectiveShift` devuelve `null` si `employeeActive === false`, también en fechas pasadas. Además, el reporte de asistencia solo carga a los inactivos que tienen marcajes o turnos publicados en el rango. | `src/lib/domain/contract-schedule.ts:151`, `src/lib/reports/report-queries.ts:130-155` | Hoy, dar de baja a alguien elimina de los reportes sus días programados antes de la baja. Esto incumple CA-3.3.14. La proyección deja de depender de `active` y pasa a depender de tramos versionados. |
| H-2 | `[Seguro]` **Editar las horas o los días de una plantilla reescribe el pasado** proyectado, porque la proyección lee la plantilla viva. **Archivar una plantilla** anula la proyección de todas las fechas (`templateArchived → null`). | `contract-schedule.ts:153`, `report-queries.ts:229-241`, `turnos/plantillas/actions.ts:29-126` | Los tramos de horario base guardan una **copia** del horario (startTime, endTime, breakMin, weekdays). Editar o archivar una plantilla cierra los tramos vigentes y nunca reescribe los cerrados. |
| H-3 | `[Seguro]` R3-I2, R4-I1 y R5-M1: hay un solo contrato en `Employee` (ADR 007), la granularidad es semanal (`closeDate = lunes − 1`) y `alreadyClosed` se calcula contra el lunes. | `turnos/actions.ts:1086-1136` | Se reemplaza por tramos con fechas al día (§4). |
| H-4 | `[Seguro]` La nómina excluía a quien se dio de baja antes de generarla (`employee.findMany({ active: true })`). **Resuelto como parche en 0.2.1** (QA y CR APROBADO): `payrollEmployeesWhere` incluye a los activos y a los inactivos con marcajes `APPROVED` en el periodo, sin prorrateo, con la insignia `requiresManualAdjustment` (corregida para periodos CLOSED en 0.2.2, I-1). | `src/lib/payroll/period-employees.ts`, `src/app/admin/nomina/actions.ts:97, 328`, `src/lib/payroll/payroll-queries.ts` | La 3A sustituye el criterio por el solape de `ServicePeriod` (§4.4), que también cubre al asalariado dado de baja que no marcó (CR 0.2.1, M-3), y sustituye la insignia calculada al leer por un dato persistido en `PayrollItem` (§3.3). |
| H-5 | `[Seguro]` El quiosco no validaba el dispositivo. **Resuelto en 0.2.1 y 0.2.2:** `deviceId` obligatorio en el JWT, `verifyKioskDevice` en punch, session, deactivate y `/kiosk`, `activate` crea un `Device`, y `deactivate` revoca el `Device` de la sesión. Errores 401 `KIOSK_DEVICE_REVOKED` y `KIOSK_DEVICE_INVALID` con borrado de cookie. | `src/lib/auth/kiosk-device.ts`, `src/lib/auth/kiosk-session.ts`, `src/app/api/kiosk/{punch,session,deactivate,activate}/route.ts`, `src/app/api/devices/pair/route.ts` | La 3A no lo reimplementa: extiende `verifyKioskDevice` con la sucursal activa y la suspensión. El contrato final de errores está en el addendum I-3 (§9.4.3). |
| H-6 | `[Seguro]` El quiosco respondía `EMPLOYEE_INACTIVE` antes de verificar el PIN. **Resuelto en 0.2.1** (orden PIN → estado) y **en 0.2.2** (M-1: hash ficticio para igualar tiempos). | `kiosk/punch/route.ts:79-106` | La 3A conserva ese orden y cambia `EMPLOYEE_INACTIVE` por `NO_EMPLOYMENT` según `ServicePeriod` (§5.13, B9). |
| H-7 | `[Seguro]` **Había drift de migraciones.** `Device`, `DeviceEnrollmentToken`, `EmployeeInvitation`, las columnas de la Etapa 1 y `requireSelfieKiosk/Mobile` estaban en `schema.prisma` sin migración. Además, `20261012030000_enable_rls` rompía la shadow database (`ALTER TABLE "_prisma_migrations"`). **Resuelto:** M0 (`20261110000000_reconcile_baseline`) está implementada y tiene **CR APROBADO**. `enable_rls` se corrigió con `IF EXISTS`. La tabla `DevicePairingSession`, que citaba un QA anterior, **queda descartada**: no existe ni en el schema ni en `src/`. | [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/M0 - reconciliacion-drift-migraciones\|Nota M0]] §1, §2 y §8; [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - m0-reconciliacion-drift-migraciones\|CR M0]] | Ya no bloquea. M1 se crea con `migrate dev --create-only` sobre la shadow real (§3.1, B0). |
| H-8 | `[Seguro]` No existe ningún campo de revocación del consentimiento biométrico; solo `biometricConsentAt` y `biometricConsentVersion`. | `schema.prisma:234-236`, `api/employee/biometric-consent/route.ts` | Se añade `biometricConsentRevokedAt` para poder evaluar CA-3.5.6. |
| H-9 | `[Seguro]` No hay infraestructura de tareas programadas: no hay cron en `.github/workflows`, ni `netlify.toml` con funciones programadas. | Grep | Ver §6.5 para el paso automático a inactivo en E + 1. |
| H-10 | `[Seguro]` La UX señala el id fijo `slide-drawer-title` en `SlideDrawer`. `Dialog` ya usa `useId`. | `src/components/ui/slide-drawer.tsx:97,120` | La tarea F1 lo cambia a `useId()` (§8). |
| **H-11** (2026-11-11) | `[Seguro]` La nómina proponía descuentos por tardanza (`LATE_DEDUCTION`) para todos los tipos de salario, y al HOURLY le descontaba dos veces el mismo tiempo. **Eliminado funcionalmente en 0.2.2** (QA APROBADO en ronda 2): el motor ya no calcula `lateDeduction` (siempre 0), no se crean propuestas ni ajustes nuevos, y el volante no muestra tarifa por minuto. Queda **legado inerte**: el valor del enum, las columnas `PayrollItem.lateDeduction` y `PayrollPeriod.lateDeductionTotal`, el renglón histórico del volante y el bloqueo de cierre. | `src/lib/domain/payroll-engine.ts:370-372`, `src/app/admin/nomina/actions.ts:362, 620, 817-826`, `src/components/payroll/payslip-document.tsx:362-369`, `prisma/schema.prisma:64, 435, 498` | B14 se reduce a **retirar el legado** (§2.5, §3.1 M1 y §8), sin compatibilidad con datos antiguos (D-11, D-13). |
| **H-12** (2026-11-11) | `[Seguro]` No existe ningún mecanismo de feature flags en `src/`: no aparecen `FEATURE_`, `featureFlag` ni `isFeatureEnabled`. | Grep | Se crea `src/lib/flags.ts`, que se lee solo en el servidor (§2.4). |
| **H-13** (2.ª ronda) | `[Seguro]` **El valor hora y el salario diario no aplican el factor quincenal ratificado (Art. 34 del Reglamento 258-93).** Mensual (`salario / 190.64` = `/ 23.83 / 8`) y semanal (`/ 44` = `/ 5.5 / 8`) coinciden con el Art. 34. Quincenal no: usa `(salario × 2) / 190.64`, que equivale a `/ 11.915 / 8`, y `LEGAL_BIWEEKLY_DAYS = 23.83 / 2 = 11.915`. Además: (b) la tarifa se redondea a centavos **antes** de multiplicar por las horas; (c) la jornada normal está fija en 8 h para todos; (d) existe una segunda implementación, `hourlyRate` en `payroll.ts`, que solo usan los tests; (e) los comentarios citan "Art. 138" en lugar del Reglamento. | `src/lib/domain/payroll-engine.ts:21-23, 41-45, 59-65, 79`; `src/lib/domain/rd-rules.ts:13`; `src/lib/domain/payroll.ts:7-12`; consumidores: `payroll-engine.ts:324, 349`, `nomina/actions.ts:170`, `reports-engine.ts:509` | Afecta a las horas extra, el recargo nocturno y el feriado de quien cobra **quincenal**. Ejemplo: RD$ 15 000 por quincena da hoy RD$ 157.36/h y RD$ 1 258.92/día, pero el Art. 34 da RD$ 157.43/h y RD$ 1 259.45/día (−0.04 %, **en contra del trabajador**). Corrección: devfix 0.2.3 (§9.4.2). B15 la necesita para usar una sola constante de factores. |
| **H-14** (2.ª ronda) | `[Seguro]` **La nómina calcula las horas extra sobre el periodo completo, no por semana.** `generatePeriod` y el recálculo pasan **todos** los intervalos del periodo a `summarizeWeek`, que topa 44 h ordinarias y trata lo demás como extra (35 % hasta 68 h y 100 % después). El reporte de horas sí agrupa por semana. Además: (b) los límites del periodo son medianoche **UTC** (`T00:00:00Z`), es decir, las 20:00 AST del día anterior; (c) la detección de feriados usa la fecha UTC del intervalo; (d) la creación usa `company.roundingMin` y el recálculo usa `0`, así que el mismo periodo da horas distintas. | `src/app/admin/nomina/actions.ts:65-66, 156-157, 162, 324-325, 347-348`; comparación: `src/lib/domain/reports-engine.ts:518-535` | En un periodo mensual con 176 h (22 días × 8 h), la nómina calcula 44 h ordinarias, 24 h al 35 % y 108 h al 100 %, cuando deberían ser 176 h ordinarias y 0 extra. Es un **sobrepago grave** (HOURLY y asalariados) y una incoherencia entre nómina y reportes. Como no hay producción, nadie cobró mal todavía. Corrección: devfix 0.2.3 **antes** de B5 y B15 (§9.4.2). |

---

## 1. Contexto: historias cubiertas

Spec Etapa 3, sub-etapa **3A**:
- **Bloque A:** HU-3.1 (modo de contrato), HU-3.2 (historial versionado), HU-3.3 (Novedad individual), HU-3.4 (lote), HU-3.5 (reingreso), HU-3.6 (reporte, Should), HU-3.7 (bajas previas) y HU-3.20 (anulación).
- **Bloque B:** HU-3.8 y HU-3.9 (desactivar y reactivar sucursal).

Resuelve de raíz la deuda de Pendientes:
- **R3-M1** (concurrencia optimista): §5.4.
- **R5-M1** (granularidad semanal): §4.
- La propuesta P1 `EmploymentContract`: §2.
- **M-3 del CR 0.2.1** (asalariado de baja sin marcajes fuera de la nómina): §4.4.

Requisitos que la aprobación del 2026-11-11 añade al alcance (§9.3 y §9.4):
- invariante de no penalización (§2.5), ampliada con la primacía de la realidad ante la omisión de marcaje (P-ADR-11);
- nómina parcial con la fórmula dominicana y los factores ratificados (§4.6);
- avisos de marcajes faltantes para Gestión Humana, sin rebaja automática (§4.7, B16);
- restricción de los datos de salud a Gestión Humana, con concesión explícita y auditada de HR al ADMIN (Ley 172-13, §5.14 y §7.2);
- feature flags (§2.4);
- retiro del legado `LATE_DEDUCTION` (B14).

**Fuera de la 3A** (decidido en §9.4.4): el flujo de **Regularización de marca / omisión de ponche**, que se agrupa con las Disputas de marcaje (P2) y las alertas del Art. 42 en una **Etapa 3C, Incidencias de asistencia**, con Spec propia.

---

## 2. Decisión

### 2.1 Resumen

1. **Tres capas versionadas e independientes por colaborador**, todas con fechas al día:
   - `ServicePeriod` (relación laboral; siempre existe);
   - `EmploymentContract` (capa formal; obligatoria u opcional según `Company.contractMode`);
   - `BaseScheduleSegment` (horario base, con una copia inmutable del horario de la plantilla).
2. **`TerminationNovedad`** es el **único** evento que cierra un periodo de servicio. Cierra en la misma transacción el periodo, el contrato vigente y el tramo de horario. Guarda en `priorState` lo necesario para anularla "como si nunca hubiera existido".
3. **La integridad se garantiza en la base de datos y en la aplicación:**
   - en Postgres: `EXCLUDE USING gist` (sin solapes), un trigger de inmutabilidad para los registros cerrados (sin reapertura) y CHECKs;
   - en la aplicación: bloqueo consultivo por colaborador, validación previa con mensajes de negocio y concurrencia optimista mediante `Employee.employmentVersion`.
4. **La proyección histórica** lee los tramos. `resolveEffectiveShift` deja de recibir `employeeActive` y recibe la lista de tramos. El pasado no se reescribe por ninguna vía: ni bajas, ni cambios o archivo de plantillas, ni anulaciones.
5. **La relación vigente es un dato derivado del periodo.**
   - Los guardas de marcaje, login y quiosco consultan `ServicePeriod` por fecha.
   - `Employee.active` se conserva como **caché** que se reconcilia de forma idempotente (en cada mutación y con un cron diario). Así se cumple CA-3.3.11 sin ventana de carrera.
6. **Sucursales:**
   - campos `Branch.active` y `Device.suspendedAt`;
   - guardas en el servidor en marcaje, quiosco, emparejamiento y selectores de asignación;
   - invariante "al menos 1 sucursal activa" con bloqueo consultivo por empresa.
7. **Retiro de los campos del ADR 007 en la misma release (simplificado en la 2.ª ronda, D-11).**
   - Los campos `Employee.shiftTemplateId`, `scheduleStartDate` y `contractEndDate` dejan de leerse y escribirse en B5 y B8.
   - Como no hay datos de producción que proteger, **no hace falta una release intermedia con los campos congelados**: M4 los elimina dentro de la 0.3.0, después de M3 y de B8 (tarea B18).
8. **Feature flags en el servidor (2026-11-11, §2.4).**
   - `CHECKIN_FLAG_NOVEDADES` controla el catálogo legal de terminaciones.
   - `CHECKIN_FLAG_PAYROLL_PRORATION` controla la fórmula de nómina parcial.
   - Con `NOVEDADES` apagado, la baja sigue siendo posible mediante una Novedad técnica **"Baja sin causa clasificada"** (`UNCLASSIFIED`). Así se mantiene la regla "baja solo por Novedad" sin recoger datos legales sin validar (**P-ADR-9, aprobado en la 2.ª ronda**).
9. **Invariante de no penalización (2026-11-11, §2.5).** El sistema mide tiempo y nunca calcula, sugiere ni aplica descuentos, multas ni multiplicadores por tardanzas o faltas. **Una omisión de marcaje nunca rebaja la remuneración de forma automática** (P-ADR-11): el asalariado cobra el nominal y Gestión Humana recibe un aviso.
10. **Datos de salud (Ley 172-13, §7.2).** Los tipos de terminación de clase SALUD (incapacidad, y enfermedad o ausencia de un año) solo los registra y ve Gestión Humana: el rol HR, o un ADMIN que se asigna HR de forma explícita y auditada (**P-ADR-12, aprobado**). Sus campos sensibles se guardan cifrados.

### 2.2 Modelo de dominio

```mermaid
erDiagram
  Company ||--o{ ServicePeriod : "companyId"
  Employee ||--o{ ServicePeriod : "1..N, sin solapes"
  ServicePeriod ||--o{ EmploymentContract : "0..N, contenidos y sin solapes"
  ServicePeriod ||--o{ BaseScheduleSegment : "0..N, contenidos y sin solapes"
  ServicePeriod ||--o| TerminationNovedad : "closingNovedadId"
  Employee ||--o{ TerminationNovedad : "historial (Vigente/Anulada/Sin efecto)"
  TerminationBatch ||--o{ TerminationNovedad : "batchId"
  TerminationNovedad ||--o{ TerminationRemovedShift : "turnos quitados (para restaurar)"
  ShiftTemplate ||--o{ BaseScheduleSegment : "origen (RESTRICT)"
  Branch ||--o{ Device : "suspendedAt"
  Punch }o--o| TerminationNovedad : "postTerminationNovedadId"
  PayrollItem }o--o| ServicePeriod : "prorrateo (snapshot de días y factor) y avisos de marcaje"
  User ||--o| User : "concesión HR auditada (hrGrantedAt)"
```

**Ciclo de vida de una Novedad:**

```mermaid
stateDiagram-v2
  [*] --> Vigente: registrar (ADMIN/HR; clase SALUD solo HR o ADMIN con concesión HR)
  Vigente --> Anulada: anular (C2: sin depósito o menos de 48 h)
  Vigente --> SinEfecto: Novedad posterior por muerte o incapacidad (Art. 82.2) con E anterior
  Vigente --> Vigente: editar datos complementarios / clasificar una baja previa o sin causa (una vez, flag ON)
  Anulada --> [*]
  SinEfecto --> Vigente: se anula la Novedad que la dejó sin efecto (restaura priorState)
```

### 2.3 Componentes y archivos

**Nuevos (dominio puro, sin Prisma ni Next):**
- `src/lib/domain/employment/periods.ts`: cobertura por fecha, antigüedad, solapes y contención.
- `src/lib/domain/employment/schedule-segments.ts`: `ScheduleSegment`, `segmentOn(date)` y la nueva `resolveEffectiveShift`/`mergeContractShifts`. Sustituye a `ContractConfig`.
- `src/lib/domain/termination/catalog.ts`:
  - tipos del Anexo A con clase, artículos, `allowedInBatch` y regla de iniciador;
  - si el tipo exige comunicación;
  - **`sensitivity: "NONE" | "DISCIPLINARY" | "HEALTH"`** (2026-11-11);
  - `requiresFlag: boolean` (todos menos `UNCLASSIFIED`);
  - `zod` discriminado por tipo para `details`;
  - `CATALOG_VERSION = "16-92@2026-11"`.
- `src/lib/domain/termination/legal-rules.ts`:
  - `noticeMinDays` (Art. 76) y `communicationDeadline` (48 h naturales);
  - aviso de día no laborable con la tabla `Holiday` y caducidad de 15 días (Arts. 90 y 98);
  - `annulmentEligibility` (C2), `art73Status`, `paymentDeadline` (+10 días, Art. 86) y `christmasSalaryDeadline` (20/12).
- `src/lib/domain/termination/ordinals.ts`: los 19 ordinales del Art. 88 y los 14 del Art. 97, con la marca `pendingLegalReview`.
- `src/lib/domain/termination/visibility.ts` (2026-11-11): `projectNovedadForRole(novedad, viewer)`. Es la única función que decide qué campos ve cada rol: oculta la clase SALUD a quien no está autorizado para salud (`isHealthAuthorized(viewer)`, §5.0) y la causa a SUPERVISOR.
- `src/lib/domain/payroll/proration.ts` (2026-11-11): `ordinaryDayWeights` y `proratedSalary` (§4.6), con aritmética entera en centavos.
- `src/lib/domain/payroll/attendance-warnings.ts` (2.ª ronda): `missingPunchWarnings(scheduledDays, intervals, punches)`, pura. Devuelve las fechas programadas sin marcajes o con pares incompletos (§4.7).

**Nuevos (servidor, `server-only`):**
- `src/lib/flags.ts` (2026-11-11): `isEnabled("NOVEDADES" | "PAYROLL_PRORATION")` y `assertEnabled(flag)` → `FEATURE_DISABLED`.
- `src/lib/employment/tx.ts`:
  - `registerTerminationTx`, `registerTerminationBatchTx`, `annulTerminationTx`;
  - `rehireTx`, `createContractTx`, `changeBaseScheduleTx`;
  - `updateTerminationComplementTx`, `completeLegacyTerminationTx` (también clasifica las `UNCLASSIFIED`);
  - `applyTerminationEffectsTx` (sucesor interno de `deactivateEmployeeTx`), `bumpEmploymentVersion` y `withEmploymentOverride`.
- `src/lib/employment/guards.ts`: `assertEmployedOn(tx, companyId, employeeId, localDate)` y `assertEmployedOnRange`.
- `src/lib/employment/queries.ts`: ficha, línea de tiempo, vistas previas, alertas del Art. 73 y "sin contrato". Todas pasan por `projectNovedadForRole`.
- `src/lib/employment/reconcile.ts`: `reconcileEmploymentStatus(companyId?)`, idempotente.
- `src/lib/employment/sensitive-details.ts` (2026-11-11): cifrado y descifrado AES-256-GCM de `sensitiveDetailsEnc`, con la misma gestión de clave que `faceTemplateEnc` (ADR 014).
- `src/lib/auth/health-access.ts` (2.ª ronda): `isHealthAuthorized(user)` y las acciones de concesión y retiro de HR (§5.14).
- `src/lib/branches/lifecycle.ts`: `deactivateBranchTx`, `reactivateBranchTx` y `listBranchOptions({ includeInactive, purpose })`.
- `src/lib/reports/novedades-report.ts`: filtros, filas, conteos del Bento y CSV.
- `src/app/admin/empleados/[id]/page.tsx`: ficha (solo lectura del lado del servidor).
- `src/app/admin/empleados/employment-actions.ts`: server actions de §5.
- `src/app/api/internal/employment/reconcile/route.ts`: el cron.
- `.github/workflows/employment-reconcile.yml`: cron diario.

**Modificados:**
- `prisma/schema.prisma` y las migraciones M1 a M4.
- `src/lib/domain/contract-schedule.ts`: se elimina en la 0.3.0 una vez migrados sus importadores a `schedule-segments.ts` (sin datos productivos que obliguen a mantener una fachada; D-11).
- `src/lib/reports/report-queries.ts`, `src/lib/domain/reports-engine.ts`, `src/lib/shifts/queries.ts`, `src/lib/shifts/week-view.ts`: leen tramos y periodos.
- `src/app/admin/nomina/actions.ts`:
  - inclusión por periodo (sustituye `payrollEmployeesWhere` del devfix 0.2.1);
  - prorrateo detrás de un flag (§4.6);
  - avisos de marcajes faltantes persistidos en `PayrollItem` (§4.7, B16);
  - **retiro del legado** `LATE_DEDUCTION` (lecturas en 362 y 620, y bloqueo de cierre en 817-826; B14). La generación ya se eliminó en 0.2.2.
- `src/lib/payroll/period-employees.ts` (0.2.1): se sustituye por el criterio de `ServicePeriod` (B5).
- `src/lib/payroll/payroll-queries.ts`: `requiresManualAdjustment` pasa a leerse de `PayrollItem.partialPeriod` (dato persistido, recomendación de I-1 del CR 0.2.1) y se retiran `lateDeduction` y `lateDeductionTotal` (B14).
- `src/lib/domain/payroll-engine.ts`:
  - devfix 0.2.3 (H-13): valor hora y día con `DAY_FACTOR` y `NORMAL_DAY_HOURS` de `rd-rules.ts`, sin redondeo intermedio;
  - 3A: `evaluatePayrollItem` recibe `regularAmountOverride` (el prorrateo); se eliminan `lateDeduction`, `lateMinutes`, `approvedLateMinutes` y `lateDeductionTotal` del contrato (B14).
- `src/lib/domain/rd-rules.ts`: `DAY_FACTOR = { MONTHLY: 23.83, BIWEEKLY: 11.91, WEEKLY: 5.5 }` (ratificado, una sola fuente para el valor hora, el salario diario y el prorrateo), `NORMAL_DAY_HOURS = 8`, `PRORATION_RULES_VERSION` (§4.6). Se elimina `monthlyToHourlyDivisor`.
- `src/lib/domain/payroll.ts`: se elimina `hourlyRate` duplicado (H-13d).
- `src/lib/payroll/payroll-validation.ts`: ya rechaza `LATE_DEDUCTION` desde 0.2.2; B14 retira el comentario y la referencia al tipo.
- `src/app/admin/nomina/[id]/adjustments-dialog.tsx`: se elimina la pestaña Tardanzas y se enlaza al Reporte de asistencia (minutos, informativo).
- `src/components/payroll/payslip-document.tsx` y `src/components/payroll/collaborator-breakdown-drawer.tsx`: se elimina el renglón histórico "Descuento registrado en el cierre".
- `src/app/admin/nomina/[id]/close-period-dialog.tsx`, `period-detail-view.tsx:494`, `export-dialog.tsx:134`, `src/app/admin/reportes/actions.ts:166`, `src/lib/domain/reports-engine.ts:689-839`, `src/lib/reports/report-queries.ts:422`: se retiran la columna y las referencias a `lateDeduction`. El cierre muestra los avisos de §4.7.
- `src/lib/shifts/deactivate-employee.ts`: se elimina y su lógica pasa a `applyTerminationEffectsTx`.
- `src/app/admin/empleados/actions.ts`:
  - se elimina `setEmployeeActive`;
  - `deleteEmployee` sin baja lógica;
  - `saveEmployee` crea el periodo inicial.
- `src/app/admin/turnos/actions.ts`:
  - `quickSave` sin `active`, con `effectiveFrom` y `expectedEmploymentVersion`;
  - `saveContractSchedule` y `ASSIGN_CONTRACT_SCHEDULE` pasan a `changeBaseScheduleTx`;
  - `CHANGE_BRANCH` rechaza destinos inactivos;
  - `assignShift` y las demás exigen `assertEmployedOn`.
- `src/app/admin/turnos/plantillas/actions.ts`: editar o archivar cierra los tramos vigentes.
- `src/app/admin/sucursales/actions.ts`: desactivar y reactivar; `deleteBranch` respeta la invariante.
- `src/app/admin/configuracion/actions.ts`: modo de contrato.
- `src/app/admin/usuarios/*` (o la pantalla de Usuarios administrativos existente): concesión de HR (§5.14, F12).
- `src/app/api/punches/route.ts`, `src/app/api/kiosk/{punch,session,activate}/route.ts`, `src/app/api/devices/{token,pair}/route.ts`, `src/app/login/actions.ts`, `src/app/api/onboarding/invite/route.ts`: guardas, sobre los devfix 0.2.1 y 0.2.2.
- `src/lib/auth/kiosk-device.ts` (0.2.1): `verifyKioskDevice` añade `DEVICE_SUSPENDED` y `BRANCH_INACTIVE` (403, sin borrar la cookie).
- `src/lib/auth/kiosk-session.ts`: el claim `deviceId` ya es obligatorio desde 0.2.1; la 3A solo lo consume.
- `src/lib/devices/revocation.ts`: estado efectivo.
- `src/lib/punch/review*.ts`: estado de revisión "posterior a la baja".
- `src/lib/audit/audit-sanitizer.ts` (2026-11-11): en la clase SALUD, sustituye el tipo por `RESTRICTED_HEALTH` y omite `details`.
- `src/components/ui/slide-drawer.tsx`: `useId`.

### 2.4 Feature flags (2026-11-11, P-ADR-0 y P-ADR-2; compuerta del prorrateo revisada en la 2.ª ronda)

| Flag                             | Por defecto                                        | Qué controla                                                                                                                                                                                                                                                                | Condición para activarlo en producción                                                                                                                                                                                                                              |
| -------------------------------- | -------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `CHECKIN_FLAG_NOVEDADES`         | `off` en producción y `on` en desarrollo y staging | Todos los tipos de terminación salvo `UNCLASSIFIED`, los cálculos legales de la vista previa (preaviso, plazos de 48 h, Art. 86, caducidades, Art. 73), la clasificación de bajas previas o sin causa, y los datos complementarios de comunicación al Ministerio de Trabajo | (1) Validación del abogado laboral y (2) CR de auditoría de no penalización APROBADO (§8.5)                                                                                                                                                                         |
| `CHECKIN_FLAG_PAYROLL_PRORATION` | `off` en producción y `on` en desarrollo y staging | La fórmula de nómina parcial (§4.6). Apagado, se mantiene el comportamiento del devfix 0.2.1: se incluye al colaborador sin prorrateo y con aviso de ajuste manual                                                                                                          | (1) Factores ratificados por el dueño (**cumplida** el 2026-11-11, Reglamento 258-93), (2) devfix 0.2.3 (H-13) integrado, (3) Q8 en verde y (4) confirmación del dueño, al activarlo, de las interpretaciones derivadas de §4.6. **Ya no exige al contador** (§8.5) |

**Por qué dos flags y no uno** (P-ADR-2): `[Seguro]`
- Cada flag depende de validaciones distintas, con calendarios independientes: el abogado y el code-reviewer en un caso; la base normativa ratificada por el dueño y los tests numéricos en el otro.
- El prorrateo afecta también a las **altas** a mitad de periodo, que no tienen nada que ver con las Novedades. Atarlo al flag de Novedades dejaría sin corregir el sobrepago actual de las altas.
- Al revés, activar las Novedades no debe depender del prorrateo.

**Mecanismo:**
- Variables de entorno **solo de servidor**, sin prefijo `NEXT_PUBLIC_`, leídas en cada petición (sin inlining en el build).
- El cliente recibe el estado como prop para ocultar opciones, pero el servidor siempre responde `FEATURE_DISABLED`.
- Activar un flag es cambiar una variable en Netlify y desplegar de nuevo. Es una compuerta de Nivel 3: solo el dueño la autoriza, y la evidencia se registra en el vault.

**Comportamiento con `CHECKIN_FLAG_NOVEDADES = off`** (P-ADR-9, aprobado en la 2.ª ronda):
- `registerTerminationAction` y `registerTerminationBatchAction` solo aceptan `type = UNCLASSIFIED` ("Baja sin causa clasificada"). Cualquier otro tipo responde `FEATURE_DISABLED`.
- `UNCLASSIFIED` exige solo la fecha efectiva y la nota; fija `initiator = NOT_APPLICABLE` y `details = {}`. Se admite en lote (1 a 200) para cumplir la decisión de que la desactivación por lote genera una Novedad por colaborador.
- La vista previa devuelve los efectos operativos (turnos, marcajes, dispositivos e inactivación), pero **no** los cálculos legales.
- La UI muestra: "Este registro no sustituye las comunicaciones que exige la ley ante el Ministerio de Trabajo."
- Anulación: solo dentro de la ventana de 48 h (no tiene comunicación al MT). Reingreso, contratos, horario base, sucursales y reporte funcionan con normalidad.
- `completeLegacyTerminationAction`, la parte de causa de `updateTerminationComplementAction` y la clasificación responden `FEATURE_DISABLED`.

**Con `CHECKIN_FLAG_NOVEDADES = on`:**
- Ya no se ofrece `UNCLASSIFIED` para registros nuevos.
- Las existentes se pueden **clasificar una vez** con `completeLegacyTerminationAction`, que se generaliza a `LEGACY_UNSPECIFIED | UNCLASSIFIED`. La fecha efectiva no cambia, y la comunicación se marca "Registro tardío: el plazo de 48 h se computó fuera del sistema".

### 2.5 Invariante de diseño: no penalización (requisito legal vinculante, 2026-11-11; ampliado en la 2.ª ronda)

Fuente: el abogado laboral, a través del dueño. Normas, según la cita del dueño: Arts. 42, 132, 192 y 201 del Código de Trabajo; en la 2.ª ronda, Principio IX (primacía de la realidad), Arts. 16, 42, 88 (ords. 14 y 19), 97 (ord. 7), 146, 151, 192, 201 y 541. Este ADR no interpreta las citas.

| # | Invariante | Cómo se garantiza | Verificación |
|---|---|---|---|
| I-NP-1 | El sistema **no calcula, sugiere ni aplica** descuentos fijos, porcentuales o proporcionales, multas ni multiplicadores por tardanzas, salidas tempranas o faltas. | Generación de `LATE_DEDUCTION` eliminada en 0.2.2 (H-11). B14 retira el legado: el valor del enum, `PayrollItem.lateDeduction`, `PayrollPeriod.lateDeductionTotal`, el renglón histórico del volante y el bloqueo de cierre. Ningún módulo de 3A produce montos a partir de la asistencia. | Q7 y CR-A (§7.1) |
| I-NP-2 | Una falta se registra en **asistencia** como **0 horas laboradas**, pero la nómina **no la convierte en rebaja automática** (P-ADR-11): el asalariado cobra el nominal (o, en periodo parcial, los días programados de su ventana de servicio, §4.6); quien cobra por hora cobra las horas aprobadas. En ambos casos se genera un aviso a Gestión Humana (§4.7). | El día programado sin marcajes pesa lo programado en la fórmula y produce un aviso `MISSING_PUNCHES`. Nunca se resta nada: solo se suma. | Q7 (f) y Q8 (ejemplos 1b y 11) |
| I-NP-3 | Las tardanzas se **miden y se informan en minutos**, sin monto, **solo en los reportes de asistencia**. La nómina deja de transportar métricas de tardanza (2.ª ronda). | `reports-engine` conserva los minutos informativos. B14 elimina `PayrollItem.lateMinutes` y la pestaña Tardanzas de la nómina, que pasa a enlazar al Reporte de asistencia. | Q7 |
| I-NP-4 | Repetir faltas, tardanzas u omisiones de marcaje **no** dispara ninguna acción automática sobre el salario, el estado laboral ni las Novedades. En particular, el sistema no propone ni registra un despido por el Art. 88. | No existe ninguna ruta que cree una `TerminationNovedad` sin un actor humano (`createdById` obligatorio salvo en el backfill). | Q7 y un test de arquitectura |
| I-NP-5 | La alerta o el reporte a Gestión Humana por reiteración (Art. 42: amonestación escrita o anotación en el expediente) queda **fuera de 3A**, en la Etapa 3C (§9.4.4), y no tendrá efecto salarial cuando exista. | Ítem de backlog en Pendientes con su propia Spec. | — |
| I-NP-6 | Los ajustes manuales de nómina (`OTHER_DEDUCTION`) **no se prellenan** con datos de asistencia, tampoco desde los avisos `MISSING_PUNCHES`. | Revisión de los formularios de ajuste. | CR-A |
| I-NP-7 | El redondeo de marcajes (`roundingMin`) no puede ir en contra del trabajador. `[Especulando]` No está verificado si hoy redondea la entrada hacia arriba. `[Seguro]` Hoy la creación de la nómina redondea y el recálculo no (H-14d). | La auditoría lo revisa en `workIntervals`; si es desfavorable, se registra como hallazgo bloqueante del flag. El devfix 0.2.3 unifica el criterio. | CR-A |
| **I-NP-8** (2.ª ronda) | **Primacía de la realidad ante la omisión de marcaje.** Si el colaborador asistió y no ponchó, el día se paga completo. La asistencia se puede probar por cualquier medio (Arts. 16 y 541): el sistema no exige una prueba concreta ni trata el marcaje como única evidencia. En lo disciplinario, la omisión solo da lugar a amonestación o anotación (Art. 42), nunca a una sanción monetaria. | Asalariado: nominal más aviso. HOURLY: aviso, confirmación obligatoria de los avisos al cerrar la nómina y ajuste manual de Gestión Humana hasta que exista la Regularización de marca (Etapa 3C), que imputará la asistencia. | Q7 (f), CR-A (A-9) |

**Ius variandi (2026-11-11, requisito c).** Usar CheckIn es una directriz interna legítima del empleador. **No** se condiciona el uso general de la plataforma (marcaje, turnos, nómina, portal) a adendas firmadas por el colaborador. Solo las Novedades legales van detrás del flag. Los consentimientos que ya exige la ley (biometría, ADR 014) no cambian.

---

## 3. Decisión de stack visual y UI

- **Librería de componentes.** `[Seguro]` No se incorpora ninguna. Este es un proyecto existente con design system (`Documentacion/design-system/checkin/MASTER.md`) y componentes propios en `src/components/ui/`. El ADR 019 §3.5 prohíbe librerías nuevas. Se reutilizan:
  - `Dialog` (`<dialog>` nativo), `SlideDrawer`, `Badge`, `Alert`, `Field`, `Button`, `BentoCard` y `EmptyState`;
  - los patrones de barra de lote de la Etapa 2.
- **Iconografía.** `lucide-react`, ya instalado, con los iconos listados en la UX §2. Las Novedades con datos reservados usan `ShieldAlert` o `Lock` y el texto "Datos reservados a Gestión Humana". Los avisos de marcaje faltante usan `ClockAlert` (o `AlertTriangle` si la versión instalada no lo trae).
- **Gráficos.** Ninguno en 3A (decisión de UX §2, que comparto: la información es transaccional y legal). `recharts` no se toca.
- **Layout shell.** Se mantiene el existente (sidebar fija, topbar con selector claro/oscuro, barra inferior en móvil). Bento Grid en la ficha (4 columnas en ≥ 1024 px, 2 en `sm` y 1 en móvil) y en el Reporte de Novedades.
- **Autorización de dependencias.** **No se autoriza ningún paquete npm nuevo.** El cifrado usa `node:crypto`, como el ADR 014. La extensión de Postgres `btree_gist` (§3.2) no es una dependencia de la aplicación; su activación forma parte de M2 y requiere la autorización del dueño junto con la migración.

---

## 4. Proyección histórica (resuelve R3-I2, R4-I1 y R5-M1)

### 4.1 Nueva firma (contrato ilustrativo, no es código de producción)

```ts
export interface ScheduleSegment {
  id: string; templateId: string; templateName: string;
  startTime: string; endTime: string; breakMin: number; weekdays: readonly number[];
  startDate: LocalDate; endDate: LocalDate | null; // [start, end] inclusivo, al día
}
export function segmentOn(date: LocalDate, segments: readonly ScheduleSegment[]): ScheduleSegment | null;
export function resolveEffectiveShift(
  date: LocalDate,
  manualShift: StoredShiftInput | null | undefined,
  segments: readonly ScheduleSegment[],
  companySettings: { toleranceMin: number; roundingMin: number },
  opts: { employeeId: string },
): EffectiveShift | null; // version = `segment:${id}`
```

**Reglas:**
1. La precedencia es igual que en el ADR 007: excepción manual, luego tramo proyectado, luego libre.
2. **Se elimina** `employeeActive`. Una fecha se proyecta solo si cae dentro de un tramo, y los tramos están contenidos en un periodo. Las fechas posteriores a E no tienen tramo y no proyectan. Las fechas iguales o anteriores a E conservan su tramo cerrado y **sí** proyectan (CA-3.3.14).
3. **Se elimina** la dependencia de `templateArchived` y de la plantilla viva: el tramo trae su propia copia.
4. Los turnos manuales (`ShiftAssignment` y `PublishedShift`) son hechos y siempre se muestran. Ya no pueden crearse en fechas sin relación laboral (`assertEmployedOn`).

### 4.2 Granularidad por día (R5-M1)

| Operación | Regla (fecha local `America/Santo_Domingo`) |
|---|---|
| Cambiar horario desde F2 | Se exige F2 ≥ hoy y F2 > inicio del tramo vigente. El tramo vigente se cierra en F2 − 1 y se abre otro desde F2. Si el tramo vigente empieza ≥ hoy (nunca proyectó), se **sustituye** en lugar de cerrarse. |
| Quitar horario base | Se cierra en `max(hoy − 1, inicio − 1)`. Si el tramo empieza ≥ hoy, se borra (nunca proyectó). Desaparece el `closeDate = lunes − 1`. |
| Novedad con fecha efectiva E | El tramo se cierra en E. Si su inicio es > E (un tramo futuro), se borra y queda copia en `priorState`. |
| Turnos (modal) | "Vigente desde" toma por defecto `max(lunes visible, hoy)`; se acabó la regla del lunes fijo. |
| Primer tramo en el alta o el reingreso | Puede empezar en I o en `hireDate` aunque sean pasados, porque antes de esa transacción no existía proyección para esas fechas. |

### 4.3 Plantillas (H-2)

- **Editar** las horas o los días de una plantilla, para cada tramo abierto que la usa:
  - si el tramo empieza < hoy, se cierra en hoy − 1 y se abre otro desde hoy con la copia nueva;
  - si empieza ≥ hoy, se actualiza la copia.
  - Esto concuerda con `planPropagation`, que solo toca turnos con fecha ≥ hoy.
- **Archivar:** cierra los tramos abiertos en hoy − 1 (o borra los que empiezan ≥ hoy) con `closeReason = TEMPLATE_ARCHIVED`.
- **Reactivar la plantilla** no reabre tramos (regla de no reapertura): hay que volver a asignarla. `[Seguro]` El dueño aprobó este cambio de comportamiento el 2026-11-11 (P-ADR-4).

### 4.4 Consumidores

- **Reportes** (`report-queries.ts`):
  - Se cargan los colaboradores con un periodo que se solapa con el rango y que tienen tramo, marcajes o turnos en ese rango. Esto evita filas vacías nuevas.
  - Se cargan los tramos que se solapan con el rango con un `findMany` por empresa (una sola consulta, índice `[companyId, employeeId, startDate]`).
  - Los filtros de horas y nómina de `report-queries.ts:286,303` siguen el mismo criterio.
  - Las tardanzas se informan solo en minutos (I-NP-3).
- **Grilla y tabla de Turnos** (`shifts/queries.ts`, `week-view.ts`):
  - Se cargan los colaboradores activos más los que tienen un periodo que se solapa con la semana.
  - Las celdas de fechas sin cobertura de periodo pasan al estado `NO_EMPLOYMENT` (no interactivas, "Sin relación laboral").
  - `evaluateContractStatus` se sustituye por `segmentStatus(segments, ref)`.
  - Se añade el badge "En preaviso hasta" cuando existe una Novedad Vigente con E ≥ hoy.
- **Nómina** (H-4; actualizado en la 2.ª ronda):
  - **Punto de partida:** el devfix 0.2.1 (`payrollEmployeesWhere`: activos, o inactivos con marcajes `APPROVED` en el periodo) y la insignia `requiresManualAdjustment`, que 0.2.2 ya no muestra en periodos CLOSED. La 3A **sustituye ese criterio** por "todo colaborador con un `ServicePeriod` que se solape con `[period.startDate, period.endDate]` en fecha local". Ese criterio cubre también las altas a mitad de periodo, los reingresos y al asalariado de baja sin marcajes (M-3 del CR 0.2.1).
  - La insignia pasa a leerse de `PayrollItem.partialPeriod`, que se calcula y guarda al crear o recalcular. Así deja de depender del estado actual del colaborador (recomendación definitiva de I-1).
  - Los marcajes en revisión "posterior a la baja" están en `PENDING` y quedan excluidos porque la nómina solo usa `APPROVED`.
  - Los periodos de nómina `CLOSED` no se modifican: si la Novedad es retroactiva sobre una nómina cerrada, solo se marcan los marcajes (§6.1) y la vista previa avisa "N días posteriores a E en nóminas cerradas: requieren ajuste manual".
  - **Periodo parcial:**
    - con `CHECKIN_FLAG_PAYROLL_PRORATION = on`, se aplica la fórmula de §4.6;
    - con el flag apagado, se mantiene el comportamiento de 0.2.1 (sin prorrateo) con `partialPeriod = true` y la insignia para el ajuste manual. Desde la 3A la insignia cubre también las altas.
  - **Marcajes faltantes:** avisos `MISSING_PUNCHES` e `INCOMPLETE_PUNCHES` persistidos por item (§4.7), con cualquier valor de los flags.
  - **No penalización:** desde 0.2.2 la nómina no genera `LATE_DEDUCTION` ni consulta turnos publicados para detectar tardanzas. B14 retira el legado restante (I-NP-1).
  - `[Seguro]` La nómina ya no usa la proyección ni `PublishedShift` para importes; solo la usará B16 para saber qué días estaban programados (avisos sin importe). El versionado del horario no altera ningún cálculo de nómina ya cerrado.

### 4.5 Riesgo residual declarado

`[Seguro]` Los turnos proyectados siguen usando la tolerancia y el redondeo **vigentes** de la empresa (`companySettings`), así que cambiarlos en Configuración altera los días proyectados del pasado. No es una regresión, ni lo cubren los CA de 3A. Se propone añadirlo a Pendientes: copiar la tolerancia y el redondeo en el tramo, o un historial de ajustes.

### 4.6 Nómina parcial: fórmula dominicana (P-ADR-2, decidido el 2026-11-11; factores ratificados en la 2.ª ronda)

**Fórmula aportada por el dueño:**

> Salario parcial = (Salario nominal / factor) × días ordinarios trabajados en el periodo. Factor 23.83 para nómina mensual, 11.91 quincenal y 5.5 semanal (valor del día ordinario).

**Base normativa (ratificada por el dueño en la 2.ª ronda).** Reglamento 258-93 para la aplicación del Código de Trabajo, modificado por el Decreto 565-99: Art. 14 (prestaciones), Art. 32 (vacaciones y beneficios) y Art. 34 (valor hora: salario entre el factor y entre las horas de la jornada normal). Factores: **mensual 23.83, quincenal 11.91 (no 11.915) y semanal 5.5.**

**Interpretación del numerador.** `[Seguro]` Es aritmética directa de los factores ratificados: el factor depende de la **periodicidad**, así que el numerador es el **salario nominal del periodo de pago**. Si se dividiera el salario mensual entre 11.91, el valor del día saldría al doble.
- `periodNominal = calculateBasePeriodAmount(salaryType, salaryAmount, frequency)` (función existente).
- Comprobación: (30 000 / 2) / 11.91 = 1 259.45 frente a 30 000 / 23.83 = 1 258.92, y (S × 12 / 52) / 5.5 = S / 23.833.
- `[Probable]` Caso mixto (salario mensual pagado por quincenas): el valor del día del prorrateo, (S/2)/11.91, supera en un 0.04 % al del Art. 34 sobre el salario mensual, S/23.83. Es una consecuencia de los factores ratificados y favorece al trabajador. Se acepta.

**Dónde vive el factor:**
- `src/lib/domain/rd-rules.ts` contiene `DAY_FACTOR = { MONTHLY: 23.83, BIWEEKLY: 11.91, WEEKLY: 5.5 }`, indexado por periodicidad, y `PRORATION_RULES_VERSION = "RD-prorrateo@2026-11"`.
- **Una sola constante** para el prorrateo, el valor hora y el salario diario (devfix 0.2.3, H-13). Así se evita que la fórmula parcial y las horas extra usen factores distintos.
- Es **configuración por periodicidad a nivel de sistema, no editable por empresa** (alternativa K, descartada). Un factor por tenant permitiría introducir descuentos encubiertos y contradice la auditoría de no penalización.
- Si cambia la norma, se cambian en código con una versión nueva de reglas.
- Cada `PayrollItem` guarda un **snapshot**: `prorationApplied`, `periodNominalAmount`, `ordinaryDaysWorked`, `dayFactor` y `prorationRulesVersion` (M1, §3.3). Así, una nómina cerrada no cambia si cambia el factor.

**Cuándo se aplica:**
- Solo a `salaryType ∈ {MONTHLY, BIWEEKLY, WEEKLY}` **cuando el `ServicePeriod` no cubre el periodo de nómina completo**: alta, reingreso o baja a mitad de periodo.
- Con cobertura completa se paga el nominal, **también si faltan marcajes** (P-ADR-11, aprobado): sin rebaja automática y con aviso a Gestión Humana (§4.7).
- Ventana de servicio: `W = [max(period.start, service.start), min(period.end, service.end ?? ∞)]`. Si hay varios periodos de servicio dentro de la misma nómina (baja y reingreso), se suman las ventanas.

**Qué cuenta como "día ordinario trabajado"** (`ordinaryDayWeights`, función pura; revisado en la 2.ª ronda por P-ADR-11). Para cada fecha local d en W:

| Caso | Peso del día |
|---|---|
| Día programado (excepción manual o tramo vigente, con la precedencia de §4.1) **con** tiempo servido aprobado > 0 | `min(1, horasProgramadas / 8)`, redondeado a centésimas. Ejemplo: sábado de 4 h = 0.50. |
| Día programado **sin** marcajes, o con marcajes incompletos | **El mismo peso que si se hubiera trabajado** (primacía de la realidad, I-NP-8), más un aviso `MISSING_PUNCHES` o `INCOMPLETE_PUNCHES` para Gestión Humana. El sistema no distingue entre "asistió y no ponchó" y "faltó". Si Gestión Humana constata una ausencia real, la documenta con un ajuste manual que el sistema no prellena (I-NP-6). |
| Día programado que coincide con un `Holiday` de la empresa y no se trabajó | `[Probable]` El mismo peso que si se hubiera trabajado (feriado remunerado para el asalariado). Interpretación favorable al trabajador; la confirma el dueño al activar el flag (§8.5). |
| Día sin programación (sin tramo ni turno) con tiempo servido aprobado > 0 | `min(1, horasAprobadas / 8)` |
| Día sin programación y sin tiempo servido (descanso) | 0. El factor ya incluye el descanso semanal. |
| Tardanza o salida temprana en un día trabajado | **No reduce el peso.** El día cuenta según lo programado; los minutos solo aparecen en el Reporte de asistencia (I-NP-3). |

- Consecuencia: el peso depende de la **programación dentro de la ventana de servicio**, y los marcajes solo suman los días trabajados fuera de programación. Una omisión de marcaje nunca reduce el importe.
- Los marcajes que cuentan son los `APPROVED` de la fecha local, igual que el resto de la nómina.
- Los días posteriores a E nunca están en W.

**Cálculo y redondeo:**
- Aritmética entera, sin coma flotante.
- `nominalCents` = el nominal en centavos.
- `weightH` = la suma de los pesos en centésimas (entero).
- `factorH` = el factor en centésimas (2383, 1191 o 550).
- `amountCents = roundHalfUp(nominalCents × weightH / factorH)` con `BigInt`.
- Se redondea **una sola vez**, al final, a centavos (half-up).
- **Tope:** `min(amountCents, nominalCents)`. Un periodo parcial nunca paga más que el completo. `[Probable]` El tope favorece al trabajador cuando muchos días programados superan el factor (ejemplo 4).
- Las horas extra, el recargo nocturno y los feriados trabajados siguen calculándose aparte, sobre las horas reales y **por semana** (tras el devfix 0.2.3, H-14), con el valor hora del Art. 34.
- El resultado entra en `evaluatePayrollItem` como `regularAmountOverride`. TSS e ISR se calculan después sobre el bruto resultante, sin cambios en esas reglas.

**Asalariados por hora (`HOURLY`):**
- La fórmula **no** se aplica: ya cobran `horas aprobadas × tarifa`.
- En la 3A cambian para ellos la inclusión por periodo (H-4) y los avisos de marcajes faltantes, con confirmación obligatoria al cerrar (§4.7). La omisión de marcaje se corrige con un ajuste manual hasta que exista la Regularización de marca (Etapa 3C). La propuesta de `LATE_DEDUCTION` desapareció en 0.2.2.

**Tests obligatorios con ejemplos numéricos** (Q8, unitarios en `proration.test.ts` e integración en `generatePeriod`; fixture sin feriados salvo que se indique; 2026-11-01 es domingo):

| # | Caso | Datos | Resultado esperado |
|---|---|---|---|
| 1 | Baja a mitad de mes, nómina mensual | RD$ 30 000 mensual, periodo 01-30/11/2026, horario L-V 8 h, E = viernes 13/11, trabajó los 10 días L-V | 30 000 × 10 / 23.83 = 12 589.1733 → **RD$ 12 589.17** |
| 1b | Igual, **sin marcajes** el jueves 05/11 (revisado en la 2.ª ronda) | 10 días programados con peso 1; el 05/11 no tiene marcajes | **RD$ 12 589.17** (idéntico al 1), con el aviso `MISSING_PUNCHES` del 05/11. No aparece ninguna línea de descuento. |
| 1c | Igual que el 1, con tardanzas de 20 min el 03/11 y el 10/11 | Pesos sin cambios | **RD$ 12 589.17** (idéntico al 1). La nómina no muestra minutos ni montos; las tardanzas solo aparecen en el Reporte de asistencia. |
| 2 | Alta a mitad de quincena | Salario mensual de RD$ 30 000 pagado en quincenas (nominal 15 000), periodo 01-15/11, alta el lunes 09/11, L-V 8 h, 5 días | 15 000 × 5 / **11.91** = 6 297.2292 → **RD$ 6 297.23**. El factor 11.91 está ratificado (Decreto 565-99). Referencia informativa con 23.83: RD$ 6 294.59 (diferencia de RD$ 2.64 a favor del trabajador). |
| 3 | Baja a mitad de semana, nómina semanal | RD$ 7 000 semanal, L-V 8 h + sábado 4 h, semana del lunes 09/11 al domingo 15/11, E = miércoles 11/11 | 7 000 × 3 / 5.5 = 3 818.1818 → **RD$ 3 818.18** |
| 3b | Igual, con E = sábado 14/11 | 5 + 0.5 = 5.5 | 7 000 × 5.5 / 5.5 → **RD$ 7 000.00** (igual al nominal) |
| 4 | Tope | RD$ 30 000 mensual, diciembre de 2026, L-V 8 h + sábado 4 h, alta el miércoles 02/12, 22 días L-V + 4 sábados × 0.5 = 24 (incluye el feriado del 25/12 con peso 1) | 30 000 × 24 / 23.83 = 30 214.02 → tope → **RD$ 30 000.00** |
| 5 | Por hora con baja | RD$ 150/h, 40 h aprobadas en la ventana, E a mitad de periodo | **RD$ 6 000.00**; sin prorrateo y sin ningún concepto de tardanza |
| 6 | Periodo completo | RD$ 30 000 mensual sin alta ni baja en el periodo | **RD$ 30 000.00** (no se aplica la fórmula) |
| 7 | Flag apagado | Caso 1 con `CHECKIN_FLAG_PAYROLL_PRORATION = off` | Se incluye con el comportamiento de 0.2.1 (sin prorrateo), con `partialPeriod = true` y la insignia de ajuste manual |
| 8 | Redondeo exacto | Un caso con resultado de xx.xx5 | Half-up exacto con `BigInt`; ninguna diferencia frente al cálculo decimal de referencia |
| 9 | Snapshot | Cambiar `DAY_FACTOR` después de cerrar la nómina | El `PayrollItem` cerrado conserva `dayFactor` y su importe |
| **10** (2.ª ronda) | Por hora con un día sin marcajes | RD$ 150/h, L-V 8 h programado, periodo completo, 32 h aprobadas y un día programado sin marcajes | **RD$ 4 800.00** y aviso `MISSING_PUNCHES` en ese día. El cierre exige confirmar el aviso con una nota (§4.7). |
| **11** (2.ª ronda) | Asalariado de periodo completo con 3 días sin marcajes | RD$ 30 000 mensual, noviembre completo | **RD$ 30 000.00** y 3 avisos `MISSING_PUNCHES`. Sin línea de descuento. |
| **12** (2.ª ronda) | Coherencia del factor quincenal (H-13) | Salario BIWEEKLY de RD$ 15 000 | Valor del día 1 259.45 y valor hora 157.43 tanto en el prorrateo como en `calculateDailySalary` y `calculateHourlyRate` |

**Ratificación.** `[Seguro]` Los factores (23.83, 11.91 y 5.5) y la estructura "salario entre factor" **quedaron ratificados por el dueño** el 2026-11-11 con la base normativa citada. Las interpretaciones restantes (numerador, peso min(1, h/8), feriados, tope y redondeo) se derivan de esos factores o favorecen al trabajador. La compuerta queda en §8.5.

### 4.7 Avisos de marcajes faltantes (P-ADR-11, 2.ª ronda)

**Regla.** Para cada colaborador incluido en la nómina, y para cada fecha local programada dentro de su ventana de servicio:
- sin ningún marcaje `APPROVED` → `MISSING_PUNCHES`;
- con un par incompleto (una entrada sin salida o un descanso sin cierre, que `workIntervals` descarta) → `INCOMPLETE_PUNCHES`.

**Efecto:**
- Ninguno sobre el importe del asalariado: cobra el nominal o el prorrateo de §4.6.
- Para el HOURLY, el importe es el de sus horas aprobadas. El aviso indica que puede faltar tiempo servido.

**Persistencia.** `PayrollItem.attendanceWarnings Json` (M1), con la forma `[{ date: IsoDate, kind: "MISSING_PUNCHES" | "INCOMPLETE_PUNCHES" }]`, recalculada en cada recálculo. Es un dato persistido, no calculado al leer, para no repetir el defecto I-1.

**Contrato de lectura** (en `getPeriodDetail`): `attendanceWarnings` por item y `warningsSummary: { employees: number; days: number; hourlyEmployees: number }` por periodo.

**Cierre** (`closePayrollPeriodAction`):
- Si hay avisos en items `HOURLY`, el cierre exige `acknowledgeAttendanceWarnings: true` y una nota de 5 a 500 caracteres.
- Se audita `payroll.close.warnings_ack` con los conteos, sin fechas por persona en el log.
- Si la confirmación falta, responde `{ error: "Confirma los avisos de marcajes faltantes" }`.
- Con avisos solo en asalariados, el cierre no exige la confirmación, pero la muestra.

**Lo que no hace:** no crea ajustes, no prellena montos (I-NP-6), no notifica al colaborador ni cuenta reiteraciones (eso es la Etapa 3C).

---

## 5. Contratos

### 5.0 Convenciones

- **Resultado común de las server actions:**
  - éxito: `{ ok: true, ... }`;
  - error: `{ ok: false, code: EmploymentErrorCode, message: string, field?: string, employeeId?: string, conflict?: { kind, from, to } }`.
- **Validación.** Toda entrada pasa por `zod` con `.strict()`. Las fechas son `z.iso.date()` (fecha local) y los instantes `z.iso.datetime()`. La nota es `z.string().trim().min(5).max(500)`.
- **Permisos.**
  - El rol y la concesión HR se **vuelven a leer de la BD** en cada acción, igual que `shiftScope()`, porque el JWT dura 12 h.
  - `MANAGER = ADMIN | HR | SUPER_ADMIN` con empresa. `ADMIN_ONLY = ADMIN | SUPER_ADMIN`.
  - **`HEALTH_AUTHORIZED = role === HR || (role === ADMIN && hrGrantedAt != null && hrRevokedAt == null)`** (P-ADR-12, aprobado en la 2.ª ronda; en el futuro, también el rol de médico ocupacional). Ni SUPER_ADMIN, ni SUPERVISOR, ni un ADMIN sin concesión (§5.14 y §7.2).
  - Supervisor: ficha en solo lectura dentro de su ámbito (P-ADR-6, aprobado).
- **Flags.** Las acciones afectadas llaman a `assertEnabled("NOVEDADES")` antes de validar el resto (§2.4).
- **Auditoría.** Una entrada por cada efecto, con `auditMany` en la misma transacción. Las acciones tienen nombres estables (§6.4) porque son el contrato de eventos para 3B. En la clase SALUD, el saneador sustituye el tipo por `RESTRICTED_HEALTH`.
- **Transacción.** `db.$transaction(fn, { timeout: 20_000 })` y `lockEmployees(tx, companyId, ids)` en una sola sentencia. Las mutaciones de empleo comprueban `employmentVersion` (§5.4).

**`EmploymentErrorCode`:**

| Código | Mensaje (es-DO) | CA |
|---|---|---|
| `FORBIDDEN` | "Sin permiso" (también para la clase SALUD sin autorización de salud) | 3.1.7, 3.3.15, 3.8.10, 3.20.6, §7.2 |
| `FEATURE_DISABLED` (2026-11-11) | "Las novedades con causa legal aún no están habilitadas. Puedes registrar una baja sin causa clasificada." | §2.4 |
| `INVALID` | primer error de zod, junto al campo | 3.3.3 |
| `NOT_FOUND` | "El registro no existe o no pertenece a esta empresa" | — |
| `STALE` | "Otro usuario cambió este colaborador. Recarga para ver los datos actuales." | R3-M1 |
| `OVERLAP` | "Las fechas se solapan con <tipo> del dd/mm/aaaa al dd/mm/aaaa" | 3.2.1 |
| `CLOSED_NO_REOPEN` | "Los contratos cerrados no se reabren; registra un reingreso o un contrato nuevo" | 3.2.3 |
| `CONTRACT_REQUIRED` | "Esta empresa exige contrato" | 3.1.3, 3.5.2 |
| `PENDING_NOVEDAD` | "Ya existe una novedad pendiente; anúlala o espera su fecha efectiva" | 3.3.16 |
| `DESAHUCIO_PROTECTED` | "El desahucio no surte efecto (Arts. 75, 232 y 392)" | 3.3.6 |
| `AUTHORIZATION_REQUIRED` | "Registra la autorización previa (Art. 233 / Art. 391)" | 3.3.7 |
| `CAUSE_LOCKED` | "La causa no puede modificarse después de comunicada (Art. 92)" | 3.3.8 |
| `IMMUTABLE_FIELD` | "El tipo, la fecha efectiva y el colaborador no se editan; anula y registra de nuevo" | 3.3.9 |
| `TYPE_NOT_BATCHABLE` | "Este tipo solo se registra de forma individual" | 3.4.2, CB-2 |
| `BATCH_LIMIT` | "Máximo 200 colaboradores por lote" | 3.4.1 |
| `BATCH_BLOCKED` | "No se registró ninguna novedad. Falló <nombre> (Cód <code>): <motivo>" | 3.4.5, 3.4.6, CB-3 |
| `INCOMPATIBLE_CONTRACT` | "El colaborador no tiene contrato de tiempo determinado vigente" (o de obra) | 3.4.4, Q4 (aprobado) |
| `NOT_ANNULLABLE` | "La novedad ya fue comunicada y no puede anularse" | 3.20.1 |
| `ANNUL_BLOCKED_BY_REHIRE` | "Hay un reingreso posterior; no se puede anular esta novedad" | 3.20.3 |
| `LEGACY_NOT_ANNULLABLE` / `LEGACY_ALREADY_COMPLETED` | "Una baja previa no se anula" / "La causa ya fue completada" | 3.7.1 |
| `REHIRE_DATE` | "La fecha de reingreso debe ser posterior al dd/mm/aaaa" | 3.5.4, CB-4 |
| `NOT_INACTIVE` | "El colaborador tiene una relación laboral vigente" | 3.5.1 |
| `BRANCH_INACTIVE` | "Sucursal inactiva" | 3.5.9, 3.8.5, 3.8.6 |
| `LAST_ACTIVE_BRANCH` | "La empresa debe tener al menos una sucursal activa" | 3.8.4 |
| `BRANCH_HAS_ACTIVE_EMPLOYEES` / `BRANCH_HAS_SUPERVISORS` | con la lista en `details` | 3.8.2, 3.8.3 |
| `PAST_DATE` | "La fecha debe ser hoy o posterior" | §4.2 |
| `NO_EMPLOYMENT_ON_DATE` | "Sin relación laboral en esa fecha" | grilla, §4.1 |
| `USE_NOVEDAD` | "Este colaborador tiene historial laboral. Para darlo de baja, registra una novedad de terminación." | 3.3.1 |
| `EMPLOYMENT_PENDING_CLOSE` | "Hay una novedad pendiente; anúlala para cambiar el horario o el contrato" | §5.3 |
| `HR_GRANT_ACTIVE` / `HR_GRANT_NONE` (2.ª ronda) | "Ya tienes acceso de Gestión Humana" / "No tienes una concesión de Gestión Humana vigente" | §5.14 |

### 5.1 Configuración: modo de contrato (HU-3.1)

```ts
// src/app/admin/configuracion/actions.ts — ADMIN_ONLY
previewContractModeChangeAction(input: { mode: "OPTIONAL" | "REQUIRED" })
  → { ok: true; current: Mode; withoutContract: { id; firstName; lastName; code; branchName }[] }
updateContractModeAction(input: z.object({
  mode: z.enum(["OPTIONAL","REQUIRED"]),
  expectedMode: z.enum(["OPTIONAL","REQUIRED"]),   // concurrencia optimista: STALE si cambió
  note: Note,
  confirmWithoutContract: z.boolean().default(false), // obligatorio si N ≥ 1 al pasar a REQUIRED
}).strict()) → { ok: true; mode; withoutContractCount: number } | Err
```
- Auditoría: `company.contractMode.update`, con `before: { mode }`, `after: { mode, withoutContractCount }` y `note`.
- No crea contratos (CA-3.1.5). "Sin contrato vigente" significa: periodo abierto que cubre hoy y sin contrato que cubra hoy.
- No depende de ningún flag.

### 5.2 Contratos (HU-3.2, CA-3.2.6, CA-3.2.7)

```ts
createContractAction(z.object({
  employeeId: Id, expectedVersion: z.int().nonnegative(),
  modality: z.enum(["INDEFINITE","FIXED_TERM","WORK_OR_SERVICE"]),
  startDate: IsoDate,
  agreedEndDate: IsoDate.optional(),          // obligatorio y ≥ startDate si FIXED_TERM
  workDescription: z.string().trim().min(3).max(300).optional(), // obligatorio si WORK_OR_SERVICE
  supersedesExpiredContractId: Id.optional(), // ruta Art. 73: INDEFINITE desde T + 1
  note: Note,                                  // Q12: sí, nota obligatoria
}).strict()) → { ok: true; contractId; version } | Err
```
- Requisitos: el periodo debe estar abierto y cubrir `startDate`, y no puede haber solape.
- Si se envía `supersedesExpiredContractId`:
  - se exige `modality = INDEFINITE` y `startDate = agreedEndDate(T) + 1`;
  - el contrato vencido se cierra en T con `closeReason = TERM_CONTINUED_ART73` en la misma transacción (cierre natural de un contrato vencido, no una prórroga).
- No existe ninguna acción para editar fechas ni modalidad: el servidor no expone la operación (CA-3.2.3) y el trigger lo impide (§3.2).
- No depende de ningún flag.

### 5.3 Horario base (HU-3.2, CA-3.2.2; sustituye a quickSave, saveContractSchedule y ASSIGN_CONTRACT_SCHEDULE)

```ts
changeBaseScheduleAction(z.object({
  employeeIds: z.array(Id).min(1).max(200),
  expected: z.record(Id, z.int().nonnegative()),  // employeeId → employmentVersion
  templateId: Id.nullable(),                        // null = quitar horario base
  effectiveFrom: IsoDate,                           // ≥ hoy (PAST_DATE)
  note: Note.optional(),
}).strict()) → { ok: true; processed: number; closed: number; opened: number } | Err
```
- Permisos: los mismos que hoy (`guard()` y `decideBulkScope` de Turnos; el supervisor solo dentro de su sucursal).
- Todo o nada para 1 a 200.
- Si existe una Novedad Vigente con E ≥ hoy, responde `EMPLOYMENT_PENDING_CLOSE`, porque el tramo ya está cerrado en E y no se reabre.
- `quickSaveCollaboratorAndSchedule`:
  - **se eliminan** de su esquema `active`, `isIndefinite` y `contractEndDate`; si llegan, `.strict()` responde `INVALID`;
  - se añaden `effectiveFrom` y `expectedEmploymentVersion`;
  - la parte del horario delega en `changeBaseScheduleTx`.
- Auditoría: `schedule.segment.close` y `schedule.segment.open`, una por colaborador y efecto.

### 5.4 Concurrencia optimista (resuelve R3-M1)

- `Employee.employmentVersion Int @default(0)`.
- Toda mutación de empleo hace, tras `lockEmployees`, un compare-and-set:

```sql
UPDATE "Employee" SET "employmentVersion" = "employmentVersion" + 1
WHERE "id" = ANY($ids) AND "companyId" = $c AND ("id","employmentVersion") IN (SELECT * FROM unnest($ids,$versions))
```

- Si el número de filas afectadas es menor que N, se devuelve `STALE` con el `employeeId` del primero que no coincide. En un lote, eso hace fallar el lote completo.
- Las vistas previas y la ficha devuelven `version`. La Novedad tiene además su propio `version` para editar datos complementarios y para anularla.

### 5.5 Novedad individual (HU-3.3)

```ts
previewTerminationAction(z.object({ employeeId: Id, type: TerminationType, effectiveDate: IsoDate,
  communicationBaseAt: IsoDateTime.optional() }).strict())
  → { ok: true; version: number;
      flags: { novedades: boolean };                  // 2026-11-11
      pending: { novedadId; type; effectiveDate } | null;   // type proyectado por rol (§7.2)
      allowedTypes: TerminationType[];                // flag OFF: ["UNCLASSIFIED"]; con pendiente: solo WORKER_DEATH / WORKER_INCAPACITY; clase SALUD solo si HEALTH_AUTHORIZED
      seniority: { years; months; days; since: IsoDate };
      noticeMinDays?: 0 | 7 | 14 | 28;                // solo con flag ON
      communication?: { required: boolean; deadlineAt?: IsoDateTime; nonWorkingDay?: boolean; byWorker?: boolean }; // solo con flag ON
      paymentDeadline?: IsoDate; christmasDeadline?: IsoDate;   // solo con flag ON
      effects: { shiftsToRemove: number; exceptionsToRemove: number; punchesAfterE: number;
                 punchesAfterEInClosedPayroll: number; byodDevicesToRevoke: number;
                 inactiveFrom: IsoDate; stillActiveUntil?: IsoDate };
      contract: { id; modality; agreedEndDate?; workDescription? } | null } | Err

registerTerminationAction(z.object({
  employeeId: Id, expectedVersion: z.int().nonnegative(),
  type: TerminationType.exclude(["LEGACY_UNSPECIFIED"]),   // flag OFF: solo UNCLASSIFIED (FEATURE_DISABLED)
  effectiveDate: IsoDate,
  initiator: z.enum(["EMPLOYER","WORKER","BOTH","NOT_APPLICABLE"]),
  note: Note,
  details: TerminationDetails,  // z.discriminatedUnion("type", [...]) según el Anexo A
}).strict()) → { ok: true; novedadId; number; inactiveFrom: IsoDate; communicationDeadlineAt?: IsoDateTime } | Err
```

**`TerminationDetails`.** Unión discriminada; las claves salen del Anexo A.1 y de la UX P4.b. La columna "Clase" se añadió el 2026-11-11 (§7.2):

| Tipo | Clase | Campos obligatorios en `details` | Reglas del servidor |
|---|---|---|---|
| `UNCLASSIFIED` (2026-11-11, aprobado P-ADR-9) | NONE | — (`{}`) | Siempre disponible con el flag OFF; con el flag ON no se ofrece. `initiator = NOT_APPLICABLE` fijo. Se admite en lote. Sin comunicación ni cálculos legales. |
| `MUTUAL_CONSENT` | NONE | `agreementDate`, `formalizedBefore: "DT"\|"MT"\|"NOTARY"`, `actaRef` | — |
| `WORK_COMPLETED` | NONE | `workDescription`, `completionDate` | Q4: exige contrato `WORK_OR_SERVICE` vigente |
| `TERM_EXPIRED` | NONE | `agreedEndDate` (del contrato), `confirmsNoContinuation: true` | Q4: exige contrato `FIXED_TERM` vigente |
| `FORCE_MAJEURE` | NONE | `description`, `eventDate` | — |
| `CLOSURE_OR_REDUCTION` | NONE | `reason`, `authorizationNumber`, `authorizationDate` | — |
| `EMPLOYER_DESAHUCIO` | NONE | `communicatedToWorkerAt` (datetime), `noticeDaysGranted`, `noticeMode: "WORKED"\|"PAID"`, `protections: { vacation, suspension, pregnancyOrPostpartum3m, unionImmunity }` (todas booleanas y explícitas) | Cualquier `true` lleva a `DESAHUCIO_PROTECTED`. Si `noticeDaysGranted < noticeMinDays`, se emite el aviso (no bloqueante) "Art. 79". `[Probable]` `pregnancyOrPostpartum3m` es un dato sensible solo como booleano; no se pide ningún documento. |
| `WORKER_DESAHUCIO` | NONE | `receivedAt`, `noticeDaysGivenByWorker` | — |
| `DISMISSAL` | DISCIPLINARY | `causeCode` (Art. 88, de 1 a 19), `faultKnownDate`, `dismissedAt` (datetime), `protections: { pregnancyOrPostpartum6m, unionImmunity }`, `priorAuthorization?: { authority, number, date }` | Si hay alguna protección, `AUTHORIZATION_REQUIRED`. Si pasan más de 15 días entre conocer la falta y el despido, aviso "Art. 90". **Nunca** se prellena desde la asistencia ni desde los avisos de marcaje (I-NP-4). |
| `RESIGNATION` | DISCIPLINARY | `causeCode` (Art. 97, de 1 a 14), `receivedAt` (datetime), `filedWithAuthority: boolean` | Aviso de caducidad de 15 días (Art. 98; Q5, aprobado) |
| `WORKER_DEATH` | NONE | `deathDate`, `beneficiary: { kind: "DESIGNATED", name } \| { kind: "LEGAL_ORDER" }` | No se pide ni se guarda la causa de la muerte. |
| `WORKER_INCAPACITY` | **HEALTH** | `kind: "PHYSICAL"\|"MENTAL"\|"DISQUALIFICATION"`, `eventDate`, `supportRef` (texto ≤ 120, **sin datos médicos**) | Solo `HEALTH_AUTHORIZED`. `kind` y `supportRef` se guardan **cifrados** en `sensitiveDetailsEnc`; `details` queda en `{ eventDate }`. |
| `ILLNESS_ABSENCE_ONE_YEAR` | **HEALTH** | `firstAbsenceDate` (el servidor calcula `oneYearDate`) | Solo `HEALTH_AUTHORIZED`. `firstAbsenceDate` va cifrado. |
| `EMPLOYER_DEATH_OR_INCAPACITY` | NONE | `eventDate`, `terminationRecord` | Se refiere al empleador, no al trabajador. |

- **Iniciador (Q3, respuesta técnica).** El servidor **fija** el iniciador en los tipos donde es inherente y rechaza cualquier otro valor con `INVALID`:
  - `EMPLOYER_DESAHUCIO` y `DISMISSAL` → `EMPLOYER`;
  - `WORKER_DESAHUCIO` y `RESIGNATION` → `WORKER`;
  - `MUTUAL_CONSENT` → `BOTH`;
  - `WORKER_DEATH` y `UNCLASSIFIED` → `NOT_APPLICABLE`.
  - En el resto es editable.
- **Plazo de comunicación** (solo con el flag ON):
  - aplica a `EMPLOYER_DESAHUCIO` (base `communicatedToWorkerAt`), `DISMISSAL` (`dismissedAt`) y `RESIGNATION` (`receivedAt`, con `byWorker: true`);
  - se calcula `communicationDeadlineAt = base + 48 h` naturales y se guarda materializado;
  - `nonWorkingDay` se activa si la fecha local del plazo es sábado, domingo o un `Holiday` de la empresa.
- **Efectos en una sola transacción** (CA-3.3.10):

```mermaid
sequenceDiagram
  participant UI as NovedadDialog
  participant SA as registerTerminationAction
  participant TX as registerTerminationTx
  participant PG as Postgres
  UI->>SA: input + expectedVersion
  SA->>SA: requireRole(BD) ADMIN/HR (SALUD: HEALTH_AUTHORIZED) · flag NOVEDADES · zod · reglas legales puras
  SA->>TX: db.$transaction(timeout 20s)
  TX->>PG: lockEmployees · CAS employmentVersion (STALE)
  TX->>PG: SELECT periodo abierto, contrato y tramo vigentes · Novedad pendiente (PENDING_NOVEDAD / excepción 82.2)
  TX->>PG: UPDATE Company.novedadSeq RETURNING · INSERT TerminationNovedad(priorState, sensitiveDetailsEnc si SALUD)
  TX->>PG: set_config('app.employment_override', novedadId, true)
  TX->>PG: UPDATE ServicePeriod/EmploymentContract/BaseScheduleSegment SET endDate=E, closingNovedadId
  TX->>PG: INSERT TerminationRemovedShift (copia) · DELETE ShiftAssignment/PublishedShift date > E
  TX->>PG: UPDATE Punch (fecha local > E): PENDING + flag POST_TERMINATION (solo en nóminas abiertas)
  alt E < hoy
    TX->>PG: Employee.active=false · revocar BYOD · invalidar EmployeeInvitation · appliedAt=now
  end
  TX->>PG: auditMany (una entrada por efecto; SALUD saneado)
  TX-->>SA: novedadId, number
  SA-->>UI: ok + inactiveFrom + plazo
```

- **Excepción del Art. 82.2 (CA-3.3.16, CB-12).** Se admite si el tipo es `WORKER_DEATH` o `WORKER_INCAPACITY` y E2 < E1 de la pendiente (la pendiente también puede ser `UNCLASSIFIED`):
  - la pendiente pasa a `SUPERSEDED` (`supersededById`);
  - los cierres se reasignan a la nueva Novedad con fin E2 (es un acortamiento, no una extensión), por la vía del override;
  - se audita `novedad.supersede`.
  - Con el flag OFF no está disponible (`WORKER_*` requieren el flag).

### 5.6 Datos complementarios y causa (CA-3.3.8, CA-3.3.9)

```ts
updateTerminationComplementAction(z.object({
  novedadId: Id, expectedVersion: z.int().nonnegative(),
  communicatedToWorkerAt: IsoDateTime.optional(), ministryDepositAt: IsoDateTime.optional(),
  documentRef: z.string().trim().max(120).optional(), noticeDaysGranted: z.int().min(0).max(365).optional(),
  note: Note,
}).strict()) → { ok: true; version } | Err
```
- No acepta `type`, `effectiveDate`, `employeeId` ni `causeCode`. Si llegan, `.strict()` responde `INVALID`.
- Al registrar `communicatedToWorkerAt` o `ministryDepositAt` en `DISMISSAL` o `RESIGNATION` se fija `causeLockedAt`. Desde ese momento, cualquier corrección (solo posible anulando) se rechaza con `CAUSE_LOCKED`.
- Si cambia `communicatedToWorkerAt`, se recalcula `communicationDeadlineAt`.
- Requiere el flag `NOVEDADES` (los datos de comunicación al MT son parte del anexo legal). Con `UNCLASSIFIED` solo se permite `documentRef`.
- En la clase SALUD, solo `HEALTH_AUTHORIZED`.
- Auditoría: `novedad.complement.update`, con `before`, `after` y `note`.

### 5.7 Lote (HU-3.4)

```ts
previewTerminationBatchAction(z.object({ employeeIds: z.array(Id).min(1).max(200), type: BatchableType, effectiveDate: IsoDate }).strict())
  → { ok: true; rows: { employeeId; name; code; version; contract?: {...};
       result: "APT" | "BLOCKED"; reason?: "INACTIVE"|"PENDING_NOVEDAD"|"INCOMPATIBLE_CONTRACT"|"NO_EMPLOYMENT";
       punchesToReview: number }[] }
registerTerminationBatchAction(z.object({
  employeeIds: z.array(Id).min(1).max(200),
  expected: z.record(Id, z.int().nonnegative()),
  type: z.enum(["TERM_EXPIRED","WORK_COMPLETED","MUTUAL_CONSENT","CLOSURE_OR_REDUCTION","UNCLASSIFIED"]), // P8 + 2026-11-11
  effectiveDate: IsoDate, initiator: Initiator, note: Note,
  commonDetails: BatchCommonDetails,                                  // por tipo
  perEmployee: z.array(z.object({ employeeId: Id, actaRef: z.string().trim().min(1).max(60) })).max(200).optional(), // CA-3.4.3
}).strict()) → { ok: true; batchId; batchNumber; created: number } | Err(BATCH_BLOCKED con employeeId)
```
- Cualquier tipo no admitido en lote responde `TYPE_NOT_BATCHABLE`, ya en zod, antes de tocar la BD (CB-2).
- Con el flag OFF solo se admite `UNCLASSIFIED`; los demás responden `FEATURE_DISABLED`.
- El servidor **vuelve a evaluar** cada fila. Un solo bloqueado o un `STALE` produce un rollback completo y 0 Novedades (CB-3).
- **Rendimiento (≤ 15 s para 200).** Todas las operaciones son de conjunto:
  - un solo `lockEmployees`;
  - un CAS con `unnest`;
  - `createMany` de las Novedades con números `seq + 1..N` reservados con un solo `UPDATE ... RETURNING`;
  - `UPDATE ... FROM unnest(...)` para cerrar periodos, contratos y tramos;
  - `INSERT ... SELECT` de las copias de turnos, un `DELETE` por tabla, un `UPDATE` de marcajes y un `auditMany`.
  - Objetivo: menos de 30 viajes al pooler independientemente de N. `[Probable]` p95 < 5 s con `seed-perf`.

### 5.8 Anulación (HU-3.20)

```ts
previewAnnulmentAction(z.object({ novedadIds: z.array(Id).min(1).max(200) }).strict())
  → { ok: true; rows: { novedadId; version; annullable: boolean; reason?: string; via?: "NO_DEPOSIT"|"WITHIN_48H"; until?: IsoDateTime;
      effects: { reactivates: boolean; shiftsToRestore; exceptionsToRestore; punchesToRevert; rejectedAttempts; devicesToRestore } }[] }
annulTerminationsAction(z.object({
  novedadIds: z.array(Id).min(1).max(200),
  expected: z.record(Id, z.int().nonnegative()),
  note: Note,
}).strict()) → { ok: true; annulled: number; conflicts: { shiftDate; employeeId }[] } | Err
```

- **Elegibilidad (C2, en `legal-rules.ts`). P-ADR-1, aprobado tal cual el 2026-11-11:**
  - `annullable = status === ACTIVE && type !== LEGACY && !rehireAfter && (A || B)`;
  - `B = now < createdAt + 48 h`;
  - `A = ministryDepositAt == null`, aplicado **solo** a desahucio del empleador, despido y dimisión (los tipos con comunicación ante el MT);
  - en los demás tipos (incluida `UNCLASSIFIED`), A no aplica y solo cuenta B.
- En la clase SALUD, solo `HEALTH_AUTHORIZED` puede anular.
- **Restauración "nunca existió"** (CA-3.20.3), a partir de `priorState`:
  - `endDate`, `closeReason` y `closingNovedadId` vuelven a su valor anterior en periodo, contrato y tramo, por la vía del override;
  - si la Novedad había dejado otra `SUPERSEDED`, esa vuelve a `ACTIVE` y recupera sus cierres;
  - se reinsertan los turnos de `TerminationRemovedShift` con `ON CONFLICT (employeeId, date) DO NOTHING` y se informan los conflictos;
  - los marcajes con `postTerminationNovedadId` vuelven a `statusBeforeTermination`, salvo los que un humano ya revisó después de marcarlos (`reviewedAt > postTerminationFlaggedAt`), que se conservan y se informan;
  - se restauran los BYOD revocados por la Novedad que siguen con el `revokedAt` registrado (P-ADR-8).
- La auditoría de contratos **no** registra un "contract.reopen": solo `novedad.annul` con la lista de efectos (CA-3.20.3).
- `rejectedAttempts` se cuenta en `AuditLog`, acción `punch.rejected.no_employment`, en el intervalo.
- **Lote de anulación** (CA-3.20.5): una nota, y una anulación y una auditoría por Novedad, todo en una transacción.

### 5.9 Reingreso (HU-3.5)

```ts
previewRehireAction(z.object({ employeeId: Id, rehireDate: IsoDate }).strict())
  → { ok: true; version; lastPeriodEnd: IsoDate; minDate: IsoDate; previousBranch: { id; name; active };
      biometric: { keep: boolean; reason: "WITHIN_12M_CONSENT_OK" | "OVER_12M" | "CONSENT_REVOKED" | "NO_TEMPLATE" };
      revokedByodDevices: number; contractRequired: boolean } | Err
rehireAction(z.object({
  employeeId: Id, expectedVersion: z.int().nonnegative(),
  rehireDate: IsoDate, branchId: Id,                         // debe estar activa (BRANCH_INACTIVE)
  templateId: Id.optional(),                                  // tramo desde I
  contract: ContractInput.omit({ startDate: true }).optional(), // obligatorio si REQUIRED (CONTRACT_REQUIRED); inicio = I
  note: Note,
}).strict()) → { ok: true; servicePeriodId; activeFrom: IsoDate; reenrollRequired: boolean } | Err
rehireBatchAction(...)  // mismo patrón que §5.7, con 1 a 200, misma I, modalidad y plantilla opcional
```
- Requisitos: no hay periodo abierto (`NOT_INACTIVE`) y I ≥ E + 1 (`REHIRE_DATE`, que además respalda el `EXCLUDE`).
- No depende del flag `NOVEDADES`.
- Se crea `ServicePeriod [I, null]`, el contrato opcional y el tramo opcional. `Employee.active = (I ≤ hoy)`; si I es futura, la reconciliación la activa ese día.
- **Se conservan** `code`, `cedula` y `pinHash` (CA-3.5.5, CA-3.5.7). La antigüedad se calcula desde `ServicePeriod.startDate` del periodo vigente.
- **Biometría** (CA-3.5.6, P10):
  - se conserva si `rehireDate < addMonths(E, 12)` y `biometricConsentRevokedAt == null` (o es anterior a `biometricConsentAt`);
  - si no, `faceTemplateEnc = null` y `biometricConsentAt = null`, con auditoría `employee.biometric.disable` (sin contenido biométrico). El flujo de onboarding y consentimiento existente (ADR 014) exige re-enrolar.
  - `[Probable]` Se borra el cifrado en lugar de "inhabilitarlo", por minimización (Ley 172-13). Está incluido en las preguntas de la ficha legal.
- **Dispositivos.** Los BYOD revocados en la baja **no** se restauran (CA-3.5.7). La UI ofrece "Enviar invitación" (`/api/onboarding/invite`).

### 5.10 Baja previa y baja sin causa clasificada (HU-3.7; ampliado el 2026-11-11)

```ts
completeLegacyTerminationAction(z.object({
  novedadId: Id, expectedVersion: z.int().nonnegative(),
  type: TerminationType.exclude(["LEGACY_UNSPECIFIED","UNCLASSIFIED"]), initiator: Initiator, details: TerminationDetails, note: Note,
}).strict()) → { ok: true } | Err(LEGACY_ALREADY_COMPLETED | FEATURE_DISABLED)
```
- Aplica a `LEGACY_UNSPECIFIED` y a `UNCLASSIFIED`, y requiere el flag `NOVEDADES`.
- Se permite una sola vez (`legacyCompletedAt == null`). Guarda `legacyOriginalType` y **no cambia la fecha efectiva** (Q9, P-ADR-7).
- No envía `communicationDeadlineAt`: el plazo ya pasó. La comunicación se marca "No aplica (registro histórico)" en `LEGACY_UNSPECIFIED`, o "Registro tardío" en `UNCLASSIFIED`.
- La clasificación hacia un tipo de clase SALUD solo la puede hacer `HEALTH_AUTHORIZED`.
- `LEGACY_UNSPECIFIED` sigue sin ser anulable. `UNCLASSIFIED` es anulable solo dentro de las 48 h desde su registro.
- `[Probable]` Sin base de producción, las `LEGACY_UNSPECIFIED` solo existirán en entornos que tuvieran colaboradores inactivos antes de M3 (desarrollo, pruebas o el seed). El contrato se mantiene porque la Spec lo exige (HU-3.7) y porque el seed lo ejercita.

### 5.11 Reporte de Novedades (HU-3.6)

```ts
listNovedadesAction(z.object({ from: IsoDate, to: IsoDate, type: TerminationType.optional(), branchId: Id.optional(),
  includeInactiveBranches: z.boolean().default(false), status: z.enum(["ACTIVE","ANNULLED","SUPERSEDED"]).optional(),
  communication: z.enum(["PENDING","DUE_SOON","OVERDUE","DEPOSITED","NA"]).optional(), batchId: Id.optional() }).strict())
  → { ok: true; counts: { active; pending; dueSoon; overdue }; rows: NovedadRow[] }
exportNovedadesCsvAction(sameFilters) → { ok: true; filename: `checkin_novedades_${date}.csv`; csv: string; rows: number }
```
- Las columnas siguen el orden de CA-3.6.1. La sucursal es `TerminationNovedad.branchId`, una copia de la sucursal en la fecha efectiva.
- El CSV escapa los campos según RFC 4180 y neutraliza la inyección de fórmulas (los prefijos `= + - @` reciben `'`), igual que el exportador actual de `reportes/actions.ts`.
- Permisos: ADMIN y HR (Q7, P-ADR-6 aprobado).
- **Proyección por rol (2026-11-11):** las filas pasan por `projectNovedadForRole`. Para quien no es `HEALTH_AUTHORIZED` (incluido un ADMIN sin concesión), una Novedad de clase SALUD aparece como "Terminación (datos reservados a Gestión Humana)", sin `kind`, `supportRef`, nota ni fechas clínicas. El filtro `type` con un valor de clase SALUD responde `FORBIDDEN` para quien no está autorizado. El CSV aplica la misma proyección.

### 5.12 Sucursales (HU-3.8, HU-3.9)

```ts
previewBranchDeactivationAction(z.object({ branchId: Id }).strict())
  → { ok: true; isLastActive: boolean;
      activeEmployees: { id; name; code }[];    // relación vigente o futura (incluye preaviso)
      supervisors: { id; name; role }[];        // User.branchId = X y active
      devices: { active: number; toSuspend: number } }
deactivateBranchAction(z.object({ branchId: Id, note: Note }).strict()) → { ok: true; suspendedDevices: number } | Err
reactivateBranchAction(z.object({ branchId: Id, note: Note }).strict()) → { ok: true; reactivatedDevices: number; stillRevoked: number } | Err
```
- Solo ADMIN (CA-3.8.10). No depende de ningún flag.
- La reasignación usa `bulkProcessShifts({ operation: "CHANGE_BRANCH" })`, que ahora rechaza destinos inactivos con `BRANCH_INACTIVE`.

### 5.13 Rutas HTTP afectadas (JSON-Schema; contrato final del quiosco fijado por el addendum I-3, §9.4.3)

**Error tipado común** para `/api/punches`, `/api/kiosk/*` y `/api/devices/{token,pair}`:

```json
{
  "$id": "checkin/api-error-3a",
  "type": "object",
  "required": ["error", "message"],
  "additionalProperties": false,
  "properties": {
    "error": { "enum": ["NO_EMPLOYMENT", "BRANCH_INACTIVE", "DEVICE_SUSPENDED", "KIOSK_DEVICE_REVOKED", "KIOSK_DEVICE_INVALID", "INVALID_CREDENTIALS", "KIOSK_UNAUTHORIZED", "INVALID_INPUT", "TOO_MANY_ATTEMPTS", "BIOMETRIC_CONSENT_REQUIRED", "BIOMETRIC_REENROLL_REQUIRED", "SELFIE_REQUIRED", "INVALID_IMAGE_PAYLOAD"] },
    "message": { "type": "string", "maxLength": 200 },
    "retryAfter": { "type": "integer", "minimum": 1 }
  }
}
```

- `DEVICE_REVOKED` (403) **sale** del contrato: lo sustituye `KIOSK_DEVICE_REVOKED` (401) de 0.2.1. Ninguna ruta llegó a emitirlo.
- `EMPLOYEE_INACTIVE` (403, emitido hoy en `kiosk/punch/route.ts:103`) se sustituye por `NO_EMPLOYMENT` en B9. Durante la 0.3.0 el cliente del quiosco acepta ambos códigos.
- `[Seguro]` Hoy `KIOSK_UNAUTHORIZED` se devuelve sin `message` (`kiosk/punch/route.ts:29`), y el esquema lo exige. B9 lo añade.

| Ruta | Cambio | HTTP |
|---|---|---|
| `POST /api/punches` | La request no cambia. Se añaden `NO_EMPLOYMENT` ("Colaborador sin relación laboral vigente"), cuando no hay periodo que cubra la fecha local de `receivedAt` (o de `occurredAt` si `deferred`, para aceptar la cola offline del día E), y `BRANCH_INACTIVE` si `employee.branch.active = false`. Cada rechazo se audita como `punch.rejected.*`. | 403 |
| `POST /api/kiosk/punch` | La request no cambia. El orden es: sesión (`KIOSK_UNAUTHORIZED` 401), dispositivo (`KIOSK_DEVICE_INVALID` o `KIOSK_DEVICE_REVOKED`, 401 y cookie borrada, ya en 0.2.1), sucursal activa (`BRANCH_INACTIVE` 403), suspensión (`DEVICE_SUSPENDED` 403, sin borrar la cookie), PIN (`INVALID_CREDENTIALS` 401, con hash ficticio de 0.2.2) y, **después**, `NO_EMPLOYMENT` 403. La 3A añade `BRANCH_INACTIVE`, `DEVICE_SUSPENDED` y el criterio de periodo. | 401/403 |
| `GET /api/kiosk/session` | 401 `KIOSK_DEVICE_INVALID`/`KIOSK_DEVICE_REVOKED` con borrado de cookie (0.2.1). La respuesta 200 añade `"blocked": null \| "BRANCH_INACTIVE" \| "DEVICE_SUSPENDED"` y `"branch.active": boolean`. La UI muestra `KioskBranchInactive` y vuelve sola al reactivarse (CB-15). | 200/401 |
| `POST /api/kiosk/activate` | Responde `BRANCH_INACTIVE` si la sucursal del `kioskSecret` está inactiva. Sigue creando un `Device` por activación (riesgo aceptado en 0.2.2; Pendientes). | 403 |
| `POST /api/kiosk/deactivate` | Sin cambios en la 3A: revoca el `Device` de la sesión antes de borrar la cookie (0.2.2, I-2). | 200/401 |
| `POST /api/devices/token` (QR/OTP) | `BRANCH_INACTIVE` (CA-3.8.7). | 409 |
| `POST /api/devices/pair` | `BRANCH_INACTIVE` al canjear. El JWT de un quiosco nuevo lleva `deviceId` (0.2.1). | 409 |
| `POST /api/onboarding/invite` | `NO_EMPLOYMENT` en lugar del filtro `active`. | 403 |
| Login del colaborador (`login/actions.ts`) | "Colaborador sin relación laboral vigente" **solo después** de validar el PIN. Sin el PIN, el mensaje genérico de credenciales no cambia (anti-enumeración). | — |
| `POST /api/internal/employment/reconcile` | Cabecera `x-cron-secret` comparada en tiempo constante con `CRON_SECRET` (variable de entorno). Respuesta: `{ "deactivated": int, "activated": int, "devicesRevoked": int }`. | 200/401 |

**Criterio 401 frente a 403** `[Seguro]`:
- 401 significa que la credencial del terminal ya no vale. Es irreversible y el cliente vuelve al emparejamiento.
- 403 significa que el terminal es válido pero está bloqueado de forma temporal. Es reversible, la cookie se conserva y el cliente espera a la reactivación.

Ninguna ruta de marcaje depende de los flags: los guardas de relación laboral y de sucursal funcionan con cualquier tipo de Novedad, `UNCLASSIFIED` incluida.

### 5.14 Concesión de Gestión Humana al ADMIN (P-ADR-12, 2.ª ronda)

```ts
// src/lib/auth/health-access.ts — solo role === ADMIN (releído de BD), sobre su propio usuario y su empresa
grantSelfHrAccessAction(z.object({
  note: Note,                       // motivo, 5 a 500
  confirm: z.literal(true),         // "Entiendo que accederé a datos de salud (Ley 172-13)"
}).strict()) → { ok: true; grantedAt: IsoDateTime } | Err(FORBIDDEN | HR_GRANT_ACTIVE | INVALID)
revokeSelfHrAccessAction(z.object({ note: Note }).strict())
  → { ok: true; revokedAt: IsoDateTime } | Err(FORBIDDEN | HR_GRANT_NONE | INVALID)
listHrGrantsAction() → { ok: true; rows: { userId; name; grantedAt; revokedAt?: IsoDateTime }[] }  // ADMIN y HR de la empresa
```
- **Modelo** (M1): `User.hrGrantedAt DateTime?`, `User.hrRevokedAt DateTime?` y `User.hrGrantNote String?`. Es una concesión **aditiva**: el ADMIN conserva todos sus permisos de ADMIN.
- **Quién:**
  - solo el propio ADMIN, para sí mismo;
  - un ADMIN no puede conceder HR a otro (para eso crea un usuario HR);
  - SUPER_ADMIN no tiene concesión, porque no pertenece a la empresa.
- **Auditoría:** `user.hr.grant` y `user.hr.revoke`, con `actorId = entityId` y la nota. La concesión vigente se muestra con un badge en la lista de Usuarios administrativos y en la cabecera de las vistas SALUD ("Accediendo como Gestión Humana").
- **Re-lectura:** `isHealthAuthorized` se evalúa contra la BD en cada acción. Si la concesión se retira, el acceso se pierde en la siguiente petición, sin esperar al JWT.
- No depende de ningún flag.

---

## 3 bis. Modelo de datos y migraciones

> Se numera como §3.x por continuidad con el documento de la Spec. Todo el DDL es ilustrativo; las migraciones se generan con `prisma migrate dev --create-only` y se completan a mano (CHECK, EXCLUDE, triggers y RLS), siguiendo el patrón de los ADR 003, 004 y 005.
>
> **2.ª ronda (D-11): no existe base de datos de producción.** El historial de migraciones se aplica siempre desde cero (`migrate deploy` en una BD nueva, o `migrate reset` + seed en desarrollo). Desaparecen `migrate resolve`, el diff contra producción, la copia anonimizada de producción y los scripts `down` de datos. Borrar o modificar los datos existentes de desarrollo y pruebas está permitido. Runbook vigente: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/M0 - reconciliacion-drift-migraciones|nota M0]] §8.3.

### 3.1 Orden de aplicación y riesgo

| # | Migración | Contenido | Reversible | Riesgo | Autorización y estado |
|---|---|---|---|---|---|
| **M0** | `20261110000000_reconcile_baseline` (**precondición, implementada**) | Reconcilia el drift H-7: 3 tablas (`Device`, `DeviceEnrollmentToken`, `EmployeeInvitation`), 3 enums, 2 valores de enum, 8 columnas, 10 índices, 9 FK nuevas, 2 FK de plantilla con `ON DELETE SET NULL` y RLS en las 3 tablas. Es idempotente. **Se aplica con `prisma migrate deploy` en una BD nueva, sin `migrate resolve`.** Incluye la corrección de `20261012030000_enable_rls` (`ALTER TABLE IF EXISTS "_prisma_migrations"`), que hace funcionar la shadow database. `DevicePairingSession` **queda descartada**: no existe ni en el schema ni en `src/`. | Sí (`migrate reset`) | **Bajo.** Las BD locales que ya tenían el `enable_rls` anterior verán un aviso de checksum. Se resuelve con `migrate reset` (borra los datos locales) o actualizando el checksum a mano (nota M0 §8.4). | P-ADR-5 (autorizada). **Implementada y con [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - m0-reconciliacion-drift-migraciones\|CR APROBADO]]**. Los menores del CR ya están aplicados (nota M0 §9). Ver [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/M0 - reconciliacion-drift-migraciones\|nota M0]] §8. |
| **M1** | `2026111101_e3a_columns` | Columnas aditivas en `Company`, `Branch`, `Device`, `Employee`, `Punch`, **`PayrollItem`** (snapshot del prorrateo, `partialPeriod` y `attendanceWarnings`) y **`User`** (concesión HR). **Retiro del legado `LATE_DEDUCTION`** (B14): `DELETE FROM "PayrollAdjustment" WHERE "type" = 'LATE_DEDUCTION'`; recrear `AdjustmentType` sin ese valor (renombrar el tipo, crear el nuevo, `ALTER COLUMN ... USING "type"::text::"AdjustmentType"` y borrar el viejo); `DROP COLUMN` de `PayrollItem.lateDeduction`, `PayrollItem.lateMinutes` y `PayrollPeriod.lateDeductionTotal` (§3.3). | Parcial: las columnas nuevas sí (`DROP COLUMN`); el retiro del legado no (destructivo, permitido por D-11; la vía de vuelta es `migrate reset` + seed) | Bajo | Dueño |
| **M2** | `2026111102_e3a_employment_model` | `CREATE EXTENSION IF NOT EXISTS btree_gist`, enums (incluidos `UNCLASSIFIED` y `NovedadSensitivity`), 6 tablas, FKs, CHECK, EXCLUDE, triggers, índices y RLS. | Sí (`migrate reset`) | Medio (la extensión y los triggers). `[Probable]` Supabase permite `btree_gist` al rol `postgres`. | Dueño |
| **M3** | `2026111103_e3a_backfill` | Solo datos (§3.4), idempotente (`WHERE NOT EXISTS`) y marcada `origin = 'MIGRATION'`. En una BD nueva no hace nada; existe para las BD de desarrollo y pruebas con colaboradores previos, y para que el seed antiguo siga siendo válido. | Sí (`migrate reset` + seed). **No se exige script `down`** (2.ª ronda). | **Bajo** (antes Medio-alto). **P-ADR-3, modo estricto con 0 diferencias en reportes pasados, verificado sobre datos semilla y de prueba** con el oráculo (Q3). | Dueño, con el informe del oráculo |
| **M4** | `2026111104_e3a_drop_legacy_contract` (**dentro de la 0.3.0** desde la 2.ª ronda) | `DROP COLUMN Employee.shiftTemplateId, scheduleStartDate, contractEndDate` y su FK, su índice y su CHECK. Se aplica después de M3 y cuando B5 y B8 ya no lean esos campos. | No (destructiva; permitido por D-11) | Bajo (antes Medio) | Dueño, junto con M1 a M3 |

`deploy.yml` ya ejecuta `prisma migrate deploy` contra `DIRECT_URL`. M0 a M4 van en la misma release, y el código de 3A **no se despliega** sin M3 aplicada (los guardas dependen de `ServicePeriod`). El primer despliegue de producción creará la BD desde cero con todo el historial (nota M0 §8.3, punto 4). Las migraciones no dependen de los flags: el esquema completo se despliega con los flags apagados.

### 3.2 Garantías de integridad

| Garantía | Mecanismo en la BD (última línea de defensa) | Mecanismo en la aplicación (mensaje de negocio) |
|---|---|---|
| Sin solapes (periodo, contrato o tramo) | `EXCLUDE USING gist ("employeeId" WITH =, daterange("startDate","endDate",'[]') WITH &&)` en las tres tablas. Un `endDate` nulo equivale a ∞. La violación `23P01` se traduce a `OVERLAP`. | Validación previa bajo `lockEmployees`, con el mensaje de CA-3.2.1 que incluye las fechas del registro con el que choca |
| Un solo periodo abierto | Lo implica el EXCLUDE (dos `[a,∞)` se solapan) | `NOT_INACTIVE` |
| Contrato y tramo dentro del periodo | Constraint trigger `employment_within_period` (DEFERRABLE INITIALLY DEFERRED) que comprueba `start ≥ period.start` y `coalesce(end,∞) ≤ coalesce(period.end,∞)` | Validación previa |
| Sin reapertura ni prórroga | Trigger `BEFORE UPDATE OR DELETE` `employment_closed_immutable`: si `OLD.endDate IS NOT NULL`, rechaza cualquier cambio salvo que `current_setting('app.employment_override', true) = OLD."closingNovedadId"` (solo lo usan la anulación y la excepción del Art. 82.2). El DELETE de periodos y contratos siempre se rechaza; el de tramos solo se permite si `endDate IS NULL` y `startDate > hoy local`. | No existe la acción (CA-3.2.3); `CLOSED_NO_REOPEN` |
| Al menos 1 sucursal activa | — (la regla cruza filas; un trigger diferido añadiría complejidad con poco valor) | `pg_advisory_xact_lock(hashtext('branches:'||companyId))` y conteo de las activas restantes en `deactivateBranchTx` y en `deleteBranch`. `LAST_ACTIVE_BRANCH`. |
| Todo o nada en lote (≤ 200) | Una sola transacción interactiva | Revalidación por fila en el servidor y rollback ante el primer error, identificando al colaborador |
| Concurrencia optimista | `employmentVersion` con CAS (§5.4) y `TerminationNovedad.version` | `STALE` |
| Nota de 5 a 500 caracteres | `CHECK (char_length(note) BETWEEN 5 AND 500)` en las tablas nuevas | zod |
| Modalidad coherente | `CHECK` que exige `agreedEndDate` en FIXED_TERM y `workDescription` en WORK_OR_SERVICE | zod |
| Clase SALUD cifrada (2026-11-11) | `CHECK ("sensitivity" <> 'HEALTH' OR "sensitiveDetailsEnc" IS NOT NULL)` y `CHECK ("sensitivity" = 'HEALTH' OR "sensitiveDetailsEnc" IS NULL)` | `catalog.ts` fija `sensitivity` por tipo y el servidor ignora cualquier valor que llegue del cliente |
| Toda Novedad tiene un actor humano (I-NP-4) | `CHECK ("createdById" IS NOT NULL OR "catalogVersion" = 'legacy')` | No existe ningún creador automático |
| Concesión HR coherente (2.ª ronda) | `CHECK ("hrRevokedAt" IS NULL OR ("hrGrantedAt" IS NOT NULL AND "hrRevokedAt" >= "hrGrantedAt"))` y `CHECK ("hrGrantedAt" IS NULL OR "role" = 'ADMIN')` | §5.14 |
| Sin rastro de descuentos por tardanza (2.ª ronda) | El enum `AdjustmentType` ya no contiene `LATE_DEDUCTION`; no existen las columnas `lateDeduction` ni `lateDeductionTotal` | Test de arquitectura (Q7 d) |
| Aislamiento por tenant | `companyId` en todas las tablas nuevas, FK compuesta lógica y `ENABLE ROW LEVEL SECURITY` (patrón `20261012030000_enable_rls`) | Toda consulta filtra `companyId` de la sesión |

`[Probable]` `set_config(..., true)` en el pooler de transacción funciona porque la transacción interactiva de Prisma queda fijada a una sola conexión del backend mientras dura. QA lo verifica con una prueba de integración contra un pooler de Supabase. `[Seguro]` El staging de Supabase está hoy inalcanzable (nota M0 §7.1); ver P-ADR-15.

### 3.3 Diff de Prisma (resumen)

```prisma
enum ContractMode { OPTIONAL REQUIRED }
enum ContractModality { INDEFINITE FIXED_TERM WORK_OR_SERVICE }
enum ContractCloseReason { NOVEDAD TERM_CONTINUED_ART73 }
enum ScheduleCloseReason { TEMPLATE_CHANGE SCHEDULE_REMOVED TEMPLATE_ARCHIVED NOVEDAD MIGRATED_END }
enum TerminationType { MUTUAL_CONSENT WORK_COMPLETED TERM_EXPIRED FORCE_MAJEURE CLOSURE_OR_REDUCTION
  EMPLOYER_DESAHUCIO WORKER_DESAHUCIO DISMISSAL RESIGNATION WORKER_DEATH WORKER_INCAPACITY
  ILLNESS_ABSENCE_ONE_YEAR EMPLOYER_DEATH_OR_INCAPACITY LEGACY_UNSPECIFIED UNCLASSIFIED }   // UNCLASSIFIED: 2026-11-11
enum TerminationInitiator { EMPLOYER WORKER BOTH NOT_APPLICABLE }
enum TerminationStatus { ACTIVE ANNULLED SUPERSEDED }
enum NovedadSensitivity { NONE DISCIPLINARY HEALTH }                                           // 2026-11-11
enum EffectiveDateSource { USER AUDIT_LOG MIGRATION_DATE }
enum ShiftSnapshotTable { DRAFT PUBLISHED }
enum RecordOrigin { USER MIGRATION }
enum AdjustmentType { HOLIDAY_OVERTIME BONUS /* ...resto de valores actuales */ }               // M1: sin LATE_DEDUCTION (2.ª ronda)

model Company {   // M1 (+ relaciones)
  contractMode        ContractMode @default(OPTIONAL)   // CA-3.1.2
  novedadSeq          Int          @default(0)
  terminationBatchSeq Int          @default(0)
}
model Branch {    // M1
  active          Boolean   @default(true)
  deactivatedAt   DateTime?
  deactivatedById String?
  @@index([companyId, active])
}
model Device {    // M1: suspensión ortogonal a ACTIVE/REVOKED (sin tocar el enum)
  suspendedAt     DateTime?
  suspendedReason String?   // "BRANCH_INACTIVE"
}
model Employee {  // M1
  employmentVersion         Int       @default(0)
  biometricConsentRevokedAt DateTime?
  // shiftTemplateId / scheduleStartDate / contractEndDate: se eliminan en M4, dentro de la 0.3.0
}
model User {      // M1 (2.ª ronda): concesión aditiva de Gestión Humana al ADMIN (§5.14)
  hrGrantedAt  DateTime?
  hrRevokedAt  DateTime?
  hrGrantNote  String?
}
model Punch {     // M1
  postTerminationNovedadId String?
  statusBeforeTermination  PunchStatus?
  postTerminationFlaggedAt DateTime?
  @@index([companyId, postTerminationNovedadId])
}
model PayrollItem {  // M1: snapshot del prorrateo (§4.6) y avisos (§4.7)
  prorationApplied      Boolean  @default(false)
  periodNominalAmount   Decimal? @db.Decimal(12, 2)
  ordinaryDaysWorked    Decimal? @db.Decimal(6, 2)
  dayFactor             Decimal? @db.Decimal(6, 2)
  prorationRulesVersion String?
  partialPeriod         Boolean  @default(false)   // 2.ª ronda: sustituye a requiresManualAdjustment calculado al leer
  attendanceWarnings    Json     @default("[]")    // 2.ª ronda: [{ date, kind: MISSING_PUNCHES | INCOMPLETE_PUNCHES }]
  // lateDeduction y lateMinutes: eliminados en M1 (B14)
}
model PayrollPeriod { // M1: lateDeductionTotal eliminado (B14)
}

model ServicePeriod {                 // M2
  id String @id @default(cuid())
  companyId String; employeeId String
  startDate DateTime @db.Date
  endDate   DateTime? @db.Date        // = fecha efectiva de la Novedad de cierre
  closingNovedadId String? @unique
  origin RecordOrigin @default(USER)
  createdById String?; createdAt DateTime @default(now())
  @@index([companyId, employeeId, startDate])
  @@index([companyId, endDate])
}
model EmploymentContract {            // M2
  id String @id @default(cuid())
  companyId String; employeeId String; servicePeriodId String
  modality ContractModality
  startDate DateTime @db.Date
  agreedEndDate DateTime? @db.Date    // término pactado (FIXED_TERM)
  workDescription String?
  endDate DateTime? @db.Date          // cierre efectivo
  closeReason ContractCloseReason?; closingNovedadId String?
  note String; createdById String; createdAt DateTime @default(now())
  @@index([companyId, employeeId, startDate])
  @@index([companyId, modality, agreedEndDate])   // alertas de vencimiento (3B)
}
model BaseScheduleSegment {           // M2: copia del horario de la plantilla
  id String @id @default(cuid())
  companyId String; employeeId String; servicePeriodId String
  shiftTemplateId String              // FK RESTRICT
  templateName String; startTime String; endTime String; breakMin Int; weekdays Int[]
  startDate DateTime @db.Date; endDate DateTime? @db.Date
  closeReason ScheduleCloseReason?; closingNovedadId String?
  origin RecordOrigin @default(USER); createdById String?; createdAt DateTime @default(now())
  @@index([companyId, employeeId, startDate])
  @@index([companyId, shiftTemplateId])
}
model TerminationBatch {              // M2
  id String @id @default(cuid())
  companyId String; number Int; type TerminationType; effectiveDate DateTime @db.Date
  note String; size Int; createdById String; createdAt DateTime @default(now())
  @@unique([companyId, number])
}
model TerminationNovedad {            // M2
  id String @id @default(cuid())
  companyId String; employeeId String; servicePeriodId String; contractId String?
  number Int                          // N-0057 por empresa
  branchId String?                    // copia de la sucursal en la fecha efectiva
  type TerminationType; initiator TerminationInitiator
  sensitivity NovedadSensitivity @default(NONE)   // 2026-11-11, la fija catalog.ts
  effectiveDate DateTime @db.Date; effectiveDateSource EffectiveDateSource @default(USER)
  note String
  details Json                        // validado con zod por tipo; sin campos de salud
  sensitiveDetailsEnc Bytes?          // 2026-11-11: AES-256-GCM, solo clase HEALTH
  catalogVersion String               // "16-92@2026-11" | "legacy" | "unclassified"
  communicationBaseAt DateTime?; communicationDeadlineAt DateTime?
  ministryDepositAt DateTime?; documentRef String?
  noticeDaysGranted Int?; noticeDaysLegalMin Int?
  causeCode String?; causeLockedAt DateTime?
  batchId String?
  status TerminationStatus @default(ACTIVE)
  annulledAt DateTime?; annulledById String?; annulNote String?
  supersededById String?
  priorState Json                     // estado previo de periodo, contrato, tramo, Novedad desplazada y dispositivos
  appliedAt DateTime?                 // momento en que se aplicó la inactivación (E + 1 o al registrar si E < hoy)
  legacyCompletedAt DateTime?; legacyCompletedById String?; legacyOriginalType TerminationType?
  createdById String?                 // null solo en el backfill (CHECK)
  createdAt DateTime @default(now())
  version Int @default(0)
  @@unique([companyId, number])
  @@index([companyId, effectiveDate])
  @@index([companyId, status, communicationDeadlineAt])
  @@index([companyId, employeeId, createdAt])
  @@index([batchId])
}
model TerminationRemovedShift {       // M2: copia para restaurar (CA-3.3.10, 3.20.4)
  id String @id @default(cuid())
  companyId String; novedadId String; employeeId String
  sourceTable ShiftSnapshotTable; originalId String
  date DateTime @db.Date; templateId String?; isFreeDay Boolean
  startAt DateTime; endAt DateTime; breakMin Int; toleranceMin Int; roundingMin Int
  publishedAt DateTime?; restoredAt DateTime?
  @@index([novedadId])
}
```

**SQL manual de M2 (extracto):**

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;
ALTER TABLE "ServicePeriod" ADD CONSTRAINT "ServicePeriod_dates_chk" CHECK ("endDate" IS NULL OR "endDate" >= "startDate");
ALTER TABLE "ServicePeriod" ADD CONSTRAINT "ServicePeriod_no_overlap"
  EXCLUDE USING gist ("employeeId" WITH =, daterange("startDate","endDate",'[]') WITH &&);
-- Ídem EmploymentContract_no_overlap y BaseScheduleSegment_no_overlap.
ALTER TABLE "EmploymentContract" ADD CONSTRAINT "EmploymentContract_modality_chk" CHECK (
  ("modality" <> 'FIXED_TERM' OR ("agreedEndDate" IS NOT NULL AND "agreedEndDate" >= "startDate")) AND
  ("modality" <> 'WORK_OR_SERVICE' OR char_length(coalesce("workDescription",'')) BETWEEN 3 AND 300));
ALTER TABLE "TerminationNovedad" ADD CONSTRAINT "TerminationNovedad_note_chk" CHECK (char_length("note") BETWEEN 5 AND 500);
ALTER TABLE "TerminationNovedad" ADD CONSTRAINT "TerminationNovedad_annul_chk" CHECK (
  "status" <> 'ANNULLED' OR ("annulledAt" IS NOT NULL AND char_length(coalesce("annulNote",'')) BETWEEN 5 AND 500));
ALTER TABLE "TerminationNovedad" ADD CONSTRAINT "TerminationNovedad_health_enc_chk" CHECK (
  ("sensitivity" = 'HEALTH') = ("sensitiveDetailsEnc" IS NOT NULL));
-- Trigger de inmutabilidad (esquema):
-- IF OLD."endDate" IS NOT NULL AND OLD."closingNovedadId" IS DISTINCT FROM
--    NULLIF(current_setting('app.employment_override', true), '') THEN RAISE EXCEPTION 'EMPLOYMENT_CLOSED' USING ERRCODE='P0001';
ALTER TABLE "ServicePeriod" ENABLE ROW LEVEL SECURITY;  -- y las otras 5 tablas
```

### 3.4 Backfill M3 (conservación con 0 diferencias)

> **2.ª ronda.** El backfill solo se ejecuta sobre BD de desarrollo y pruebas, y sobre el seed. Se conserva el criterio de 0 diferencias como propiedad de corrección del modelo, porque garantiza que la proyección por tramos reproduce la del ADR 007. Se prueba con datos semilla y fixtures de borde, no con una copia de producción.

1. **`ServicePeriod`, uno por colaborador:**
   - `startDate = LEAST(hireDate::date, scheduleStartDate, primer marcaje (fecha local), primer turno)`. Garantiza que el tramo migrado quede contenido en el periodo; los ajustes se cuentan en el informe.
   - Activos: `endDate = NULL`.
   - Inactivos: `endDate = GREATEST(startDate, E)`, donde E es la fecha local del último `AuditLog` con `action = 'employee.deactivate'` (`effectiveDateSource = AUDIT_LOG`). Si no hay auditoría, E es la fecha local de la migración (`MIGRATION_DATE`), según CA-3.7.1.
   - Conversión de zona: `("createdAt" AT TIME ZONE 'UTC') AT TIME ZONE 'America/Santo_Domingo'`.
2. **`BaseScheduleSegment`**, solo para colaboradores **activos** con `shiftTemplateId` y `scheduleStartDate` y plantilla **no archivada**:
   - `[scheduleStartDate, contractEndDate]` con la copia del horario actual de la plantilla;
   - `closeReason = MIGRATED_END` si `contractEndDate` no es nulo.
   - **No** se crea tramo para los inactivos ni para las plantillas archivadas, porque hoy no proyectan nada (H-1, H-2). Así se cumple CA-3.2.5 al pie de la letra (P-ADR-3, modo estricto aprobado). Sus datos del ADR 007 se guardan en `TerminationNovedad.priorState.legacySchedule` (inactivos) o en la auditoría de migración (archivadas).
3. **No se crean `EmploymentContract`**: el "contrato" del ADR 007 era un horario, y no hay datos de modalidad. Todas las empresas quedan en `OPTIONAL` (CA-3.1.2).
4. **`TerminationNovedad` `LEGACY_UNSPECIFIED`**, una por inactivo:
   - `status = ACTIVE`, `initiator = NOT_APPLICABLE`, `createdById = NULL`, `catalogVersion = 'legacy'`, `sensitivity = NONE`;
   - nota fija "Baja previa sin causa registrada (migración Etapa 3A)";
   - `number` = `row_number()` por empresa ordenado por E, y `Company.novedadSeq` = conteo;
   - se enlaza `ServicePeriod.closingNovedadId`.
5. **Auditoría:** una entrada `migration.e3a.backfill` por empresa, con los conteos (periodos, tramos, bajas previas, inicios ajustados y plantillas archivadas omitidas).
6. **Verificación posterior (incluida en la migración como `DO $$ ... RAISE EXCEPTION` si falla):**
   - colaboradores inactivos sin Novedad ACTIVE = 0 (CA-3.7.2);
   - colaboradores sin `ServicePeriod` = 0;
   - activos sin periodo abierto = 0.
   - Los solapes los garantiza el EXCLUDE.
7. **El backfill no toca `PayrollItem`:** las columnas de prorrateo y de avisos quedan en su valor por defecto en las nóminas existentes.
8. **Seed** (2.ª ronda): `prisma/seed` se actualiza para crear `ServicePeriod` y tramos directamente. Además se añade un escenario `seed-e3a` determinista que deja colaboradores en el estado previo a M3 para ejercitar el backfill (§8, B4).

**Casos borde del backfill:**
- `[Probable]` Un colaborador que se desactivó y se reactivó conserva un único periodo continuo; el hueco de inactividad no se reconstruye. Se informa el número de casos con más de un `employee.deactivate`.
- `[Seguro]` Los `hireDate` se guardan a las 12:00Z, que corresponde a las 08:00 AST del mismo día, así que `::date` es correcto.

---

## 6. Efectos colaterales

### 6.1 Marcajes

- **Nuevos marcajes después de E:** se rechazan con `NO_EMPLOYMENT` y se crean 0 marcajes. Cada rechazo se audita `punch.rejected.no_employment` (con `actorId` nulo, `entity Employee`), y eso alimenta el conteo de CA-3.20.4.
- **Marcajes ya existentes con fecha local > E** (CA-3.3.12):
  - En periodos de nómina abiertos:
    - `statusBeforeTermination = status`, `status = PENDING`;
    - se añade el flag `POST_TERMINATION` y se guardan `postTerminationNovedadId` y `postTerminationFlaggedAt`.
    - Aparecen en `/admin/asistencia` con el filtro "Posterior a la baja", y revisarlos exige la nota de la Etapa 1 (`review-tx` sin cambios de regla).
  - En una nómina `CLOSED`: solo se añade el flag y el vínculo; el estado no cambia (`assertPeriodOpen` lo prohibiría y la nómina es inmutable). La vista previa los cuenta aparte.
- **Sucursal inactiva:** `BRANCH_INACTIVE` y 0 marcajes. Se audita `punch.rejected.branch_inactive`. La métrica de la Spec §8 se verifica con `SELECT count(*) FROM "Punch" p JOIN "Branch" b ... WHERE b.active = false AND p."receivedAt" > b."deactivatedAt"`.

### 6.2 Quiosco y dispositivos (reemplazado en la 2.ª ronda por el addendum I-3)

- **Al desactivar la sucursal:**
  - `UPDATE "Device" SET "suspendedAt" = now(), "suspendedReason" = 'BRANCH_INACTIVE' WHERE "branchId" = X AND "type" = 'KIOSK' AND "status" = 'ACTIVE'`;
  - se invalidan los `DeviceEnrollmentToken` sin usar de esa sucursal (`expiresAt = now()`).
  - `[Probable]` Los BYOD **no** se suspenden por sucursal: su autorización depende de la sucursal del colaborador, y los colaboradores ya se reasignaron. Suspenderlos dejaría sin marcar a los reasignados.
- **Al reactivar:** `suspendedAt = NULL` donde `suspendedReason = 'BRANCH_INACTIVE'`. Los revocados en el intervalo siguen `REVOKED`, porque el estado efectivo es `REVOKED` > `SUSPENDED` > `ACTIVE` (CB-16).
- **Estado efectivo** en `revocation.ts`: `effectiveDeviceStatus(d)` para la tabla de Dispositivos (tercer badge, "Suspendido").
- **Guardas** (H-5): ver §5.13.
  - Desde 0.2.1, todo JWT de quiosco lleva `deviceId` y `verifyKioskDevice` comprueba el `Device` en cada petición. La 3A añade la suspensión por sucursal y la sucursal activa en esa misma función.
  - **Los JWT sin `deviceId` se rechazan** con 401 `KIOSK_DEVICE_INVALID`. **El dueño aceptó el re-emparejamiento obligatorio de todos los quioscos al desplegar la 0.2.1** (§9.4.3). Esto sustituye la afirmación anterior de que esos JWT seguían protegidos por la comprobación de sucursal y de que re-emparejar era opcional.
  - `[Seguro]` Sin base de producción no hay terminales productivos afectados. El re-emparejamiento solo afecta a los quioscos de desarrollo y pruebas.

### 6.3 Turnos futuros

- Al registrar la Novedad (incluso con E futura) se quitan los `ShiftAssignment` y `PublishedShift` con `date > E`, dejando antes una copia en `TerminationRemovedShift` y una auditoría `shift.remove` con `reason: "novedad"` (igual que el helper actual).
- La grilla impide crear turnos en fechas sin periodo (`NO_EMPLOYMENT_ON_DATE`).
- La anulación los restaura (§5.8).

### 6.4 Eventos para la 3B (no se implementan notificaciones)

Decisión: **la fuente de eventos es `AuditLog`**, que es de solo inserción, transaccional y ya está indexada por `(companyId, entity, entityId, createdAt)`. En 3A **no** se crea una tabla outbox (alternativa F). Los nombres de acción son contrato estable:

| Evento 3B (CA-3.14.4) | Fuente |
|---|---|
| Comunicación pendiente ≤ 24 h / plazo vencido | Consulta derivada `listCommunicationDeadlines(companyId, now)` sobre el índice `[companyId, status, communicationDeadlineAt]` (temporal, sin evento) |
| Contrato de tiempo determinado que vence en ≤ 7 días | `listExpiringContracts(companyId, today, 7)` |
| Contrato vencido con el colaborador en servicio (Art. 73) | `listArt73Alerts(companyId, today)`: FIXED_TERM con `agreedEndDate < hoy`, sin cerrar y con marcajes APPROVED o PENDING de fecha local > T |
| Marcajes "posterior a la baja" | Acción `punch.flag.post_termination` |
| Sucursal desactivada o reactivada | `branch.deactivate` / `branch.reactivate` (más `device.suspend` / `device.unsuspend`) |
| Otros (auditoría) | `novedad.register`, `novedad.annul`, `novedad.supersede`, `novedad.complement.update`, `novedad.legacy.complete`, `employment.period.open/close`, `contract.create/close`, `schedule.segment.open/close`, `employee.rehire`, `employee.deactivate` (`reason: novedad`), `employee.activate` (`reason: rehire/annul`), `employee.biometric.disable`, `company.contractMode.update`, `punch.rejected.*`, `employment.reconcile`, `user.hr.grant`, `user.hr.revoke`, `payroll.close.warnings_ack` (2.ª ronda) |

- Las tres consultas derivadas se implementan y se prueban en 3A (la ficha y el reporte las usan) y la 3B las reutiliza.
- **Restricción para la 3B (2026-11-11):** los eventos de clase SALUD solo pueden notificarse a usuarios `HEALTH_AUTHORIZED`, y con el texto genérico "Terminación (datos reservados)". Los eventos de asistencia **no** pueden producir notificaciones con montos ni propuestas disciplinarias (I-NP-4 e I-NP-5).

### 6.5 Paso automático a inactivo en E + 1 (CA-3.3.11)

- **La verdad está en `ServicePeriod`.** Los guardas no dependen de `Employee.active`, así que no hay ventana de carrera.
- `reconcileEmploymentStatus` actualiza la caché, de forma idempotente y en una sola sentencia por empresa:
  - `active = EXISTS(periodo que cubre hoy)`;
  - revoca los BYOD e invalida las invitaciones de quien pasa a inactivo;
  - fija `appliedAt` y audita `employee.deactivate` o `employee.activate` (por reingreso con I futura).
- Se ejecuta en tres momentos:
  1. dentro de cada mutación de empleo, para la empresa;
  2. en el cron `.github/workflows/employment-reconcile.yml` diario a las 04:05 UTC (00:05 AST), que llama a la ruta interna con `CRON_SECRET` (secreto de GitHub Actions y de Netlify, que configura el dueño y no se escribe en ningún documento);
  3. al cargar `/admin/empleados` como mitigación si el cron falla, en una server action invocada por el cliente, nunca en el render.
- Coste: `[Probable]` $0, dentro de los minutos gratuitos de GitHub Actions (1 job de menos de 30 s al día). Si el dueño prefiere Netlify Scheduled Functions, el contrato de la ruta no cambia.
- La reconciliación cambia el estado laboral **solo** a partir de periodos cerrados por una Novedad con actor humano. Nunca a partir de la asistencia (I-NP-4).

---

## 7. Seguridad

- **Autenticación.** Las sesiones JWT `jose` actuales. Las acciones de 3A **vuelven a leer el rol, el `active` y la concesión HR del usuario en la BD** (patrón `shiftScope`).
- **Autorización:**
  - Novedades, anulación, reingreso, contratos, datos complementarios y bajas previas: ADMIN y HR, **salvo la clase SALUD, que es solo `HEALTH_AUTHORIZED`**: HR, o ADMIN con concesión HR vigente (§5.14 y §7.2).
  - Modo de contrato y sucursales: solo ADMIN.
  - Horario base: los permisos actuales de Turnos.
  - **SUPERVISOR (P-ADR-6, aprobado el 2026-11-11):** ficha en **solo lectura dentro de su ámbito**: periodos y horario, y de las Novedades solo el tipo y la fecha, sin causa, nota ni datos complementarios. En la clase SALUD, el tipo aparece como "Fin de relación laboral". Sin acceso al Reporte de Novedades.
  - La UI oculta las acciones, y el servidor siempre responde `FORBIDDEN`.
- **Feature flags.** Se leen solo en el servidor (§2.4). Un cliente manipulado no puede habilitar tipos: el servidor responde `FEATURE_DISABLED`.
- **Tenant.** `companyId` de la sesión en toda consulta, sin aceptar nunca un `companyId` del cliente. Las FKs a `Employee` y `Branch` se validan contra la empresa. RLS activado en las tablas nuevas.
- **Validación.**
  - zod `.strict()`, `details` discriminado por tipo y longitudes máximas en todos los textos.
  - `supportRef` de incapacidad acotado a 120 caracteres, con el aviso "sin datos médicos".
  - `[Especulando]` Un filtro heurístico de términos médicos no es fiable. Se confía en la ayuda de la UI y en la validación del abogado (Ley 172-13).
- **Datos personales.**
  - La auditoría nunca guarda `pinHash`, plantillas biométricas, selfies ni `details` completos de incapacidad. Se aplica `audit-sanitizer.ts`, ampliado para la clase SALUD (§7.2).
  - El CSV solo lleva las columnas de CA-3.6.1, proyectadas por rol.
  - Los avisos de marcaje faltante se auditan solo como conteos (§4.7).
- **Anti-enumeración.** Login y quiosco solo distinguen "sin relación laboral" después de validar el PIN (H-6, corregido en 0.2.1; tiempos igualados en 0.2.2). La 3A mantiene el orden.
- **Secretos.** `CRON_SECRET` y la clave de cifrado de datos sensibles van en variables de entorno, se comparan o usan con `node:crypto` (`timingSafeEqual`, AES-256-GCM) y nunca se registran. Ninguna cadena de conexión se escribe en documentos ni en chats (nota M0).
- **Gobernanza** (simplificada en la 2.ª ronda, D-11):
  - No existe base de producción, así que no hay diff, `migrate resolve` ni consultas de solo lectura contra producción. Toda BD se crea con `migrate deploy` desde cero.
  - Aplicar M0 a M4 en BD locales o efímeras de desarrollo no requiere más autorización. `migrate reset` borra todos los datos de la BD local: solo sobre BD propias, nunca sobre una BD compartida o remota sin la confirmación del dueño (nota M0 §8.4).
  - Aplicar las migraciones en un entorno compartido (staging o el primer despliegue de producción) requiere la autorización explícita del dueño, como cualquier cambio de BD.
  - Activar cualquiera de los dos flags en producción es una compuerta de Nivel 3 (§8.5).
  - Ningún despliegue ni commit se hace sin autorización.
  - Recrear el staging de Supabase en el plan gratuito cuesta $0. Si pasara a tener coste, sería una compuerta de Nivel 3 (P-ADR-15).

### 7.1 Auditoría de no penalización (condición de activación de `CHECKIN_FLAG_NOVEDADES`)

La realiza el `code-reviewer` sobre la rama candidata a la release 0.3.0. Su salida es `<proy>/Code-Review/CR - auditoria-no-penalizacion-y-datos-salud.md`, con veredicto APROBADO o CAMBIOS REQUERIDOS. Verifica, con evidencia de archivo y línea:

| # | Comprobación | Criterio de aprobación |
|---|---|---|
| A-1 | Ninguna ruta crea ajustes ni calcula montos a partir de minutos de tardanza, salidas tempranas o faltas (I-NP-1) | 0 apariciones de `LATE_DEDUCTION`, `lateDeduction`, `calculateLateDeduction`, `minuteRate` o equivalentes en `src/` y `prisma/schema.prisma`; test de arquitectura en verde |
| A-2 | No hay multiplicadores, porcentajes ni montos fijos asociados a la asistencia en `payroll-engine.ts`, `nomina/actions.ts`, `reports-engine.ts` ni en la 3A | Revisión manual con evidencia |
| A-3 | La fórmula de §4.6 solo suma; ningún término resta; **una omisión de marcaje no reduce el peso del día programado** | Tests Q8 1b, 1c y 11 en verde |
| A-4 | Ninguna Novedad ni cambio de estado laboral se genera sin un actor humano (I-NP-4) | CHECK de `createdById` y test de arquitectura |
| A-5 | Los ajustes manuales no se prellenan con la asistencia ni con los avisos (I-NP-6) | Revisión de la UI y de las acciones |
| A-6 | El redondeo de marcajes no perjudica al trabajador y es el mismo al crear y al recalcular (I-NP-7, H-14d) | Revisión de `workIntervals` y de `nomina/actions.ts`; si perjudica, es un hallazgo bloqueante |
| A-7 | Los datos de salud solo los ve `HEALTH_AUTHORIZED` (§7.2); la concesión HR está auditada | Matriz Q9 en verde |
| A-8 | Las tardanzas solo aparecen en minutos y sin monto en los reportes de asistencia; la nómina no las muestra | Revisión de la UI |
| **A-9** (2.ª ronda) | Primacía de la realidad (I-NP-8): el asalariado con marcajes faltantes cobra el nominal; el HOURLY genera aviso y confirmación al cierre; nada sanciona la omisión con dinero | Q7 (f), Q8 10 y 11 |
| **A-10** (2.ª ronda) | Valor hora y salario diario según el Art. 34 con los factores ratificados, en una sola constante (H-13) | Q8 12 y tests del devfix 0.2.3 |

### 7.2 Datos de salud (Ley 172-13, requisito d; decidido el 2026-11-11; P-ADR-12 aprobado en la 2.ª ronda)

**Alcance real de la 3A.** `[Seguro]` La 3A **no maneja adjuntos de ningún tipo**:
- la Spec §7 deja fuera los adjuntos de documentos y las suspensiones, licencias e incapacidades temporales;
- `documentRef` y `supportRef` son referencias de texto, no archivos.

Por tanto, en la 3A **no hay subida de licencias ni de certificados médicos**.

**Datos de salud que sí existen en la 3A** (clase `HEALTH`):
- la propia existencia de una terminación por `WORKER_INCAPACITY` (con `kind` PHYSICAL o MENTAL, que revela una categoría de salud) o por `ILLNESS_ABSENCE_ONE_YEAR` (que revela una enfermedad);
- `supportRef`;
- `firstAbsenceDate`.

**Controles en la 3A:**
1. Solo `HEALTH_AUTHORIZED` registra, ve el detalle, clasifica hacia, anula o filtra Novedades de clase SALUD. **Lectura estricta aprobada (P-ADR-12):** ni SUPER_ADMIN, ni SUPERVISOR, ni un ADMIN sin concesión. El dueño o un ADMIN pueden asignarse HR de forma explícita y auditada (§5.14). Una empresa sin usuarios HR puede usar esa concesión o registrar una `UNCLASSIFIED` mientras tanto.
2. Para quien no está autorizado, la Novedad se muestra como "Terminación (datos reservados a Gestión Humana)" con su fecha efectiva, porque los demás módulos la necesitan para la operación (relación laboral, nómina y turnos). El SUPERVISOR ve "Fin de relación laboral".
3. `kind`, `supportRef` y `firstAbsenceDate` se cifran (AES-256-GCM) en `sensitiveDetailsEnc`. La nota de una Novedad SALUD solo se devuelve a `HEALTH_AUTHORIZED`, y la UI avisa: "No escribas diagnósticos ni datos clínicos".
4. En la auditoría, el tipo se registra como `RESTRICTED_HEALTH` y sin `details`.
5. **Test obligatorio Q9:** matriz rol × campo (ficha, línea de tiempo, detalle, reporte, CSV, vista previa, auditoría y eventos) que verifica que ningún rol no autorizado recibe un tipo SALUD, `kind`, `supportRef`, `firstAbsenceDate` ni la nota. La matriz incluye "ADMIN sin concesión", "ADMIN con concesión" y "ADMIN con concesión retirada".

**Requisito para la etapa que maneje adjuntos médicos** (licencias o incapacidades temporales; fuera de la 3A, registrado en Pendientes):
- R-172-1: solo ven los adjuntos médicos los roles autorizados, HR (incluida la concesión) y el futuro rol de médico ocupacional.
- R-172-2: la **primera vez** que el colaborador sube una incapacidad, se muestra un checkbox de **consentimiento explícito para datos de salud**, versionado y con fecha (`healthDataConsentVersion` y `healthDataConsentAt`, con el mismo patrón que `biometricConsentVersion` del ADR 014), y la revocación queda registrada.
- R-172-3: los adjuntos se cifran y se sirven con URL firmada de corta duración (patrón del ADR 014).
- R-172-4: plazo de conservación según lo que indique el abogado (ver la ficha legal).

---

## 8. Plan de implementación

Estimación relativa: S ≈ 0,5 días, M ≈ 1-2 días, L ≈ 3-4 días y XL ≈ 5 días o más. El orden es secuencial salvo lo que se indica como paralelo.

**Trabajo previo ya terminado o en curso (actualizado en la 2.ª ronda):**
- **Devfix 0.2.1** (H-4, H-5 y H-6): terminado. QA APROBADO y CR APROBADO con 4 importantes. I-1, I-2 e I-4 se resolvieron en 0.2.2, e I-3 en este addendum (§9.4.3). Implementó:
  - `payrollEmployeesWhere` en `period-employees.ts` y la insignia `requiresManualAdjustment`, que reemplazan al `warnings: PARTIAL_PERIOD` previsto antes;
  - `verifyKioskDevice` en `kiosk-device.ts`, `deviceId` obligatorio en el JWT, 401 `KIOSK_DEVICE_*` con borrado de cookie, y `activate` que crea un `Device`;
  - el orden PIN → estado en `kiosk/punch`.
- **Devfix 0.2.2** (H-11 funcional, I-1, I-2, M-1 e I-4 del CR 0.2.1): terminado. QA APROBADO en ronda 2. **Falta su CR** (code-reviewer). Implementó:
  - un motor sin descuento por tardanza, sin propuestas `LATE_DEDUCTION` y con `LATE_DEDUCTION` rechazado en la validación;
  - la pestaña Tardanzas informativa y el volante sin tarifa por minuto, con el renglón histórico solo si `lateDeduction > 0`;
  - el bloqueo de cierre con `lateDeduction > 0` almacenado;
  - `requiresManualAdjustment` desactivado en CLOSED, `deactivate` que revoca el `Device`, y el hash ficticio en `kiosk/punch`.
- **B0 (M0): terminada.** `20261110000000_reconcile_baseline` está implementada, verificada con `migrate deploy` desde cero y con la shadow real, y tiene **CR APROBADO**. Incluye `enable_rls` con `IF EXISTS` y los menores del CR (nota M0 §8 y §9). Sin commits.
- **Devfix 0.2.3** (propuesto en la 2.ª ronda, P-ADR-14): H-13 y H-14. Sigue su propio flujo `/devfix` (backend-dev → qa-engineer → code-reviewer). B5 y B15 parten de él.

```mermaid
flowchart LR
  B0[B0 M0 - hecha, CR APROBADO] --> B1[B1 M1 + retiro legado] --> B2[B2 M2] --> B4[B4 M3 + oráculo sobre seed]
  DF1[Devfix 0.2.1 - hecho] --> B5
  DF1 --> B9
  DF2[Devfix 0.2.2 - hecho, falta CR] --> B14
  DF3[Devfix 0.2.3 H-13/H-14 - propuesto] --> B5
  DF3 --> B15
  B3[B3 dominio puro] --> B5[B5 proyección + inclusión por periodo] --> B4
  B2 --> B6[B6 tx empleo] --> B7[B7 lotes] --> B8[B8 puntos de baja]
  B13[B13 flags] --> B6
  B6 --> B9[B9 guardas marcaje/quiosco]
  B2 --> B10[B10 sucursales]
  B6 --> B11[B11 modo contrato + reconcile]
  B6 --> B12[B12 reporte + 3B queries]
  B1 --> B14[B14 retiro legado LATE_DEDUCTION] --> B15[B15 prorrateo]
  B5 --> B15
  B5 --> B16[B16 avisos marcajes faltantes]
  B1 --> B17[B17 concesión HR]
  B4 --> B18[B18 M4 drop ADR 007]
  B8 --> B18
  F1[F1 base UI] --> F3[F3 ficha] --> F4[F4 Novedad] --> F5[F5 lote] & F6[F6 reingreso] & F7[F7 anulación]
  B10 --> F9[F9 sucursales/dispositivos/quiosco]
  B8 --> F8[F8 Turnos]
  B12 --> F10[F10 reporte]
  B15 --> F11[F11 nómina]
  B16 --> F11
  B17 --> F12[F12 concesión HR UI]
  F5 & F6 & F7 & F8 & F9 & F10 & F11 & F12 --> Q[QA + CR]
  B18 --> Q
  Q --> CRA[CR-A auditoría no penalización]
```

### 8.1 backend-dev (incluye DevOps)

| # | Tarea | Depende | Est. | Tests |
|---|---|---|---|---|
| B0 | **M0: terminada** (CR APROBADO). `20261110000000_reconcile_baseline` se aplica con `migrate deploy` en una BD nueva, sin `migrate resolve`. `enable_rls` está corregida con `IF EXISTS`. `DevicePairingSession` queda descartada (no existe en el schema ni en `src/`). Runbook vigente: nota M0 §8.3 | — | Hecha | Ya ejecutados (nota M0 §8.2 y §9; CR M0): `migrate deploy` desde cero (10/10), diff contra el schema vacío, migración idempotente al reejecutarla y `diff --from-migrations` con la shadow real vacío |
| B1 | Schema y **M1**: columnas aditivas (incluidas `PayrollItem.partialPeriod`, `attendanceWarnings`, snapshot de prorrateo y `User.hr*`) y **retiro del legado** (DELETE de los ajustes `LATE_DEDUCTION`, enum recreado sin el valor, DROP de `lateDeduction`, `lateMinutes` y `lateDeductionTotal`). Se crea con `migrate dev --create-only` (nota M0 §8.3, punto 2) | B0 | M | `migrate diff` vacío; columnas con su default; el enum no contiene `LATE_DEDUCTION`; `migrate reset` + seed en verde |
| B2 | **M2**: tablas, enums (con `UNCLASSIFIED` y `NovedadSensitivity`), EXCLUDE, CHECK (incluidos los de salud, `createdById` y concesión HR), triggers, RLS e índices | B1 | M | Integración en Postgres 16 real: solapes (23P01 → OVERLAP), reapertura rechazada, override solo con el `novedadId` correcto, DELETE prohibido, contención diferida, CHECK de cifrado SALUD |
| B3 | Dominio puro: `periods`, `schedule-segments`, `catalog` (con `sensitivity` y `requiresFlag`), `legal-rules`, `ordinals`, `visibility` y `attendance-warnings` | — (en paralelo) | L | Unitarios: límites del Art. 76 (89/90 días, 6 meses exactos, 12 meses y 1 día), 48 h que cruzan medianoche, DST no aplica en AST, feriados, caducidad de 15 y 16 días, C2 en los dos supuestos (P-ADR-1), Art. 73, iniciador fijo, `projectNovedadForRole` por rol y concesión, `missingPunchWarnings` (sin marcajes, par incompleto, día no programado) |
| B4 | **M3** backfill y `scripts/e3a/regression-oracle.ts`: compara las métricas (programados, trabajados, tardanzas, puntualidad) por (colaborador, día) de 12 meses antes y después, ignorando las filas a cero. **2.ª ronda:** sobre el escenario `seed-e3a` determinista (50 colaboradores × 12 meses, Spec §8) con inactivos con y sin auditoría, plantillas archivadas, `contractEndDate`, desactivación y reactivación, y turnos manuales | B2, B5 | M (antes L) | **0 diferencias** sobre `seed-e3a` (P-ADR-3); CA-3.7.2 = 0; idempotente (segunda ejecución sin efectos). Sin script `down` |
| B5 | Refactor de la proyección: `resolveEffectiveShift(segments)`, `report-queries`, `reports-engine`, `shifts/queries` y `week-view`. **Nómina:** sustituir `payrollEmployeesWhere` (0.2.1) por el solape de `ServicePeriod` en fecha local (cubre altas, reingresos y M-3), persistir `PayrollItem.partialPeriod` y leer la insignia desde ahí | B3, devfix 0.2.1, devfix 0.2.3 | L | Los tests actuales de `contract-schedule` adaptados más regresión H-1, H-2 y R5-M1 (cierre a mitad de semana sin perder los días pasados); los tests de `period-employees` y `qa-devfix-021` reescritos con el criterio nuevo; asalariado de baja sin marcajes incluido |
| B6 | `employment/tx.ts`: registrar (incluido `UNCLASSIFIED`), excepción 82.2, anular, reingreso, contrato (incluido Art. 73), cambio de horario, datos complementarios, clasificación de bajas previas o sin causa, CAS de versión, copia y restauración de turnos y marcajes, y cifrado SALUD | B2, B3, B13 | XL | Integración: cada CA de HU-3.2, 3.3, 3.5, 3.7 y 3.20; anulación "nunca existió" (estado idéntico campo por campo); STALE con dos sesiones concurrentes; 0 diferencias en reportes ≤ E; flag OFF → solo `UNCLASSIFIED`; ADMIN sin concesión → `FORBIDDEN` en SALUD |
| B7 | Lotes (Novedad, reingreso y anulación) con operaciones de conjunto | B6 | M | CB-1 a CB-3; 200 elementos en ≤ 15 s con `seed-perf` (p95 de 5 ejecuciones); lote `UNCLASSIFIED` con el flag OFF |
| B8 | Reemplazo de los puntos de baja y alta: eliminar `setEmployeeActive`; `deleteEmployee` con `USE_NOVEDAD`; `saveEmployee` crea el periodo (y el contrato si REQUIRED); quickSave, saveContractSchedule y ASSIGN_CONTRACT_SCHEDULE pasan a `changeBaseScheduleTx`; edición y archivo de plantillas cierran tramos (P-ADR-4); eliminar `deactivate-employee.ts` y `contract-schedule.ts` | B6 | M | **Test de arquitectura**: un grep en `src/` que falla si hay escrituras `active: false` en `employee` fuera de `src/lib/employment/`; los módulos de acciones no exportan `setEmployeeActive`; ningún archivo lee `shiftTemplateId`, `scheduleStartDate` ni `contractEndDate` de `Employee` |
| B9 | Guardas **sobre `verifyKioskDevice` (0.2.1)**: `NO_EMPLOYMENT` por periodo en `/api/punches`, quiosco (sustituye a `EMPLOYEE_INACTIVE`), login e invite; `BRANCH_INACTIVE` y `DEVICE_SUSPENDED` (403, sin borrar cookie) en el quiosco y en dispositivos (token, pair); `message` en `KIOSK_UNAUTHORIZED`; auditoría de rechazos; marcado posterior a la baja; estado de revisión en Asistencia. Contrato según el addendum I-3 | B6, devfix 0.2.1 | M | Integración por ruta con los códigos de §5.13; cola offline del día E aceptada y la del E + 1 rechazada; suspendido → 403 y cookie conservada; revocado → 401 y cookie borrada; los tests de 0.2.1 y 0.2.2 siguen en verde |
| B10 | `branches/lifecycle.ts`, desactivar y reactivar, `listBranchOptions`, `CHANGE_BRANCH` y altas que rechazan inactivas, `deleteBranch` con la invariante | B2 | M | CA-3.8.x y 3.9.x; carrera de dos desactivaciones simultáneas de las 2 últimas activas: una falla con LAST_ACTIVE_BRANCH |
| B11 | Modo de contrato, ruta de reconciliación y workflow del cron (sin secretos en el repositorio) | B6 | S | CA-3.1.x; reconciliación idempotente; 401 sin secreto |
| B12 | Reporte de Novedades, CSV (con la proyección por rol) y consultas derivadas para 3B (plazos, vencimientos y Art. 73) | B6 | S | CA-3.6.x (100 Novedades = 100 filas); inyección en CSV neutralizada; ADMIN sin concesión no recibe datos SALUD |
| **B13** (2026-11-11) | `src/lib/flags.ts` (solo servidor), `FEATURE_DISABLED`, documentación de las variables en `.env.example` (sin valores secretos) y en el README | — | S | Unitarios: OFF por defecto en producción; ON en staging; ninguna variable `NEXT_PUBLIC_` |
| **B14** (redefinida en la 2.ª ronda) | **Retiro del legado `LATE_DEDUCTION`** (P-ADR-10 resuelto en 0.2.2; D-11 y D-13): sobre M1, eliminar del código las lecturas de legado (`nomina/actions.ts:362, 620`), el bloqueo de cierre (`817-826`), `lateDeduction`, `lateMinutes`, `approvedLateMinutes` y `lateDeductionTotal` de `payroll-engine.ts`, de `payroll-queries.ts` y de los exportes (`export-dialog.tsx:134`, `reportes/actions.ts:166`, `reports-engine.ts:689-839`, `report-queries.ts:422`), el renglón histórico de `payslip-document.tsx` y `collaborator-breakdown-drawer.tsx`, `period-detail-view.tsx:494`, el filtro de `close-period-dialog.tsx:29` y el comentario de `payroll-validation.ts`. Sin migración de compatibilidad ni informe de datos | B1, devfix 0.2.2 | S | Test de arquitectura: 0 apariciones de `LATE_DEDUCTION`, `lateDeduction` y `lateDeductionTotal` en `src/` y en el schema; los tests de `qa-devfix-022*` se adaptan (los casos de "legado histórico" se eliminan) |
| **B15** (2026-11-11) | Prorrateo (§4.6): `proration.ts` puro con aritmética entera, `DAY_FACTOR` de `rd-rules.ts` (compartido con el devfix 0.2.3), `regularAmountOverride` y snapshot en `PayrollItem`, detrás de `CHECKIN_FLAG_PAYROLL_PRORATION`. Peso por día programado según P-ADR-11 | B5, B14, B1, devfix 0.2.3 | M | Tabla de ejemplos 1 a 12 de §4.6 |
| **B16** (2.ª ronda) | Avisos de marcajes faltantes (§4.7): cálculo con la proyección de tramos, persistencia en `PayrollItem.attendanceWarnings` al crear y recalcular, `warningsSummary` en el detalle y `acknowledgeAttendanceWarnings` + nota en `closePayrollPeriodAction` cuando hay HOURLY con avisos; auditoría `payroll.close.warnings_ack` | B5, B1 | M | Q7 (f), Q8 10 y 11; cierre rechazado sin confirmación; los avisos no cambian ningún importe |
| **B17** (2.ª ronda) | Concesión HR (§5.14): `health-access.ts`, `isHealthAuthorized`, acciones de concesión y retiro, CHECKs, auditoría e integración en `projectNovedadForRole` y en todos los guardas SALUD | B1, B3 | S | Q9 con ADMIN sin concesión, con concesión y con concesión retirada; SUPER_ADMIN rechazado; un ADMIN no puede conceder a otro |
| **B18** (2.ª ronda) | **M4** dentro de la 0.3.0: DROP de los campos del ADR 007 tras B5, B8 y M3 | B4, B8 | S | `migrate reset` + seed en verde; suite completa en verde; test de arquitectura de B8 |

### 8.2 frontend-dev (Bento y mobile-first, WCAG 2.1 AA)

| # | Tarea | Depende | Est. |
|---|---|---|---|
| F1 | `SlideDrawer` con **`useId`** en lugar del id fijo `slide-drawer-title` (aviso de la UX), extracción de `NoteField`, `StepIndicator` y `SegmentedFilter` | — | S |
| F2 | Configuración: pestaña "Personal y contratos" (P1) y diálogo de advertencia CA-3.1.5 | B11 | S |
| F3 | Ficha `/admin/empleados/[id]` (P2): cabecera de estado, Bento, `EmploymentTimeline` y pestañas; Novedades de clase SALUD como "datos reservados" para quien no está autorizado | B6 | L |
| F4 | `NovedadDialog` en 3 pasos, `NovedadTypePicker`, `ProtectionDeclaration`, `NoticePanel`, `LegalDeadlineChip`, `EffectsSummary` y detalle o datos complementarios (P4, P4.e). **Modo flag OFF:** un solo tipo "Baja sin causa clasificada", sin paneles legales y con el aviso de §2.4. Aviso "No escribas diagnósticos" en los tipos SALUD | F3, B13 | L |
| F5 | Selección y lote en `collaborators-table.tsx` y `BulkPreviewTable` (P5), incluido el lote `UNCLASSIFIED` | F4, B7 | M |
| F6 | `ReingresoDialog` individual y en lote y `ContractDialog` (P3, P6) | F4, B7 | M |
| F7 | `NovedadDetailDrawer`, anulación individual y por lote, baja previa y clasificación de las sin causa (P7, P9), y confirmación al cerrar un diálogo con cambios (Q8) | F4 | M |
| F8 | Turnos (P10): el modal sin la casilla de activo y con "Vigente desde", celdas `NO_EMPLOYMENT`, preaviso y casillas de lote deshabilitadas para inactivos | B8 | M |
| F9 | Sucursales (P11 a P13), selectores con "Incluir inactivas", estado "Suspendido" en Dispositivos, `KioskBranchInactive` (403 reversible, sin volver al emparejamiento), mapeo de `NO_EMPLOYMENT` y `EMPLOYEE_INACTIVE` en `terminal-view.tsx`, y mensajes en `/marcar` y `/login` | B9, B10 | M |
| F10 | Reporte de Novedades (P8), con la proyección por rol | B12 | S |
| **F11** (2026-11-11; revisada en la 2.ª ronda) | Nómina: **retirar** la pestaña Tardanzas de `adjustments-dialog.tsx` y enlazar al Reporte de asistencia; retirar el renglón histórico del volante y del desglose; insignia "Periodo parcial" leída de `partialPeriod`, con días ordinarios y factor cuando hay prorrateo; avisos de marcajes faltantes por colaborador y en el diálogo de cierre, con la casilla de confirmación y la nota cuando hay HOURLY | B14, B15, B16 | M |
| **F12** (2.ª ronda) | Concesión HR: en Usuarios administrativos, "Asignarme Gestión Humana" y "Retirar mi acceso" con diálogo de confirmación (texto Ley 172-13 y nota), badge de concesión vigente y la cabecera "Accediendo como Gestión Humana" en las vistas SALUD | B17 | S |

### 8.3 qa-engineer

| # | Tarea | Est. |
|---|---|---|
| Q1 | Matriz de trazabilidad de CA a tests (unitarios, integración y E2E de flujo) para HU-3.1 a 3.9 y 3.20 | M |
| Q2 | Integración contra Postgres 16 real (constraints, triggers) y prueba del override contra un **pooler de Supabase** (depende de P-ADR-15) | M |
| Q3 | **Prueba de migración** (P-ADR-3; revisada en la 2.ª ronda): BD vacía con `seed-e3a`, M0 a M4 con `migrate deploy`, oráculo de **0 diferencias** (50 colaboradores × 12 meses, Spec §8) sobre los datos semilla y los fixtures de borde, segunda ejecución de M3 sin efectos y `migrate reset` + seed limpio. Ya no hay copia de producción ni prueba de `down` | M (antes L) |
| Q4 | Rendimiento: lote de 200 en ≤ 15 s y reporte de 12 meses con tramos (p95 sin regresión mayor del 20 %) | S |
| Q5 | Accesibilidad (checklist de la UX §8), 360 px, teclado y lector de pantalla en NovedadDialog y en la línea de tiempo | M |
| Q6 | README y versión **0.3.0** en `package.json`, `package-lock.json`, README del repo y README canónico; filas de referencia técnica de las funciones nuevas (incluye la deuda P3 de la Etapa 2); documentación de los dos flags y de la concesión HR | S |
| **Q7** (2026-11-11; ampliado en la 2.ª ronda) | **No penalización:** (a) una nómina con tardanzas y faltas no produce ninguna línea de descuento, multa ni multiplicador; (b) una falta queda como 0 horas en asistencia, sin línea negativa en nómina; (c) un HOURLY cobra exactamente sus horas aprobadas; (d) test de arquitectura: 0 apariciones de `LATE_DEDUCTION`, `lateDeduction` y `lateDeductionTotal` en `src/` y el schema, y ninguna `TerminationNovedad` sin `createdById`; (e) las tardanzas aparecen en minutos y sin monto solo en los reportes de asistencia; (f) **omisión de marcaje**: el asalariado cobra el nominal con avisos `MISSING_PUNCHES`, el HOURLY genera avisos y el cierre exige la confirmación | M |
| **Q8** (2026-11-11) | Prorrateo: los ejemplos 1 a 12 de §4.6 (unitarios e integración con `generatePeriod`), con el flag ON y OFF | S |
| **Q9** (2026-11-11) | Datos de salud: matriz rol (ADMIN sin concesión, ADMIN con concesión, ADMIN con concesión retirada, HR, SUPERVISOR, SUPER_ADMIN, colaborador) × superficie (ficha, línea de tiempo, detalle, reporte, CSV, vista previa, auditoría y eventos), comprobando que solo `HEALTH_AUTHORIZED` recibe el tipo SALUD, `kind`, `supportRef`, `firstAbsenceDate` y la nota; verificación de que `sensitiveDetailsEnc` no está en claro en la BD | M |
| **Q10** (2026-11-11) | Flags: con `NOVEDADES` OFF solo se puede registrar `UNCLASSIFIED` (individual y lote) y todo lo demás responde `FEATURE_DISABLED`, también con un cliente manipulado; con ON, `UNCLASSIFIED` desaparece y la clasificación funciona una sola vez | S |

**Estrategia de pruebas, en resumen:**
- dominio puro: unitarios deterministas con `vi.setSystemTime`;
- transacciones: integración con BD real;
- migración: oráculo antes y después sobre `seed-e3a`;
- nómina: ejemplos numéricos exactos en centavos;
- regresión: los 1824 tests actuales (tras 0.2.2) en verde, adaptando los que dependen de `ContractConfig`, de `active`, de `payrollEmployeesWhere` o del legado `LATE_DEDUCTION`.

### 8.4 code-reviewer

| # | Tarea | Salida |
|---|---|---|
| CR-M0 (hecho) | Revisión de M0: APROBADO; el importante (filas M0 y B0 de este ADR) queda resuelto en esta revisión | [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - m0-reconciliacion-drift-migraciones\|CR - m0-reconciliacion-drift-migraciones]] |
| CR-0.2.2 (pendiente) | Revisión del devfix 0.2.2 (QA APROBADO en ronda 2) | `CR - devfix-eliminar-descuentos-tardanza-y-hallazgos-cr-021` |
| CR-0.2.3 (2.ª ronda) | Revisión del devfix 0.2.3 (H-13 y H-14) | `CR - devfix-valor-hora-jornada-y-horas-extra-semanales` |
| CR | Revisión estándar de la 3A | `CR - etapa-3a-novedades-contratos-sucursales` |
| **CR-A** (2026-11-11) | **Auditoría de no penalización y datos de salud** (§7.1, A-1 a A-10). Es una **condición explícita** para activar `CHECKIN_FLAG_NOVEDADES` | `CR - auditoria-no-penalizacion-y-datos-salud` |

### 8.5 Compuertas de activación en producción (Nivel 3, solo el dueño)

| Flag | Condición 1 | Condición 2 | Evidencia en el vault | Activa |
|---|---|---|---|---|
| `CHECKIN_FLAG_NOVEDADES` | El abogado laboral valida el anexo legal: Anexo A, ordinales de los Arts. 88 y 97, plazos, ficha de datos, clase SALUD y conservación | CR-A con veredicto APROBADO | `Legal/Legal - validacion-abogado-anexo-a` (por crear cuando llegue la respuesta) y `Code-Review/CR - auditoria-no-penalizacion-y-datos-salud` | Dueño |
| `CHECKIN_FLAG_PAYROLL_PRORATION` (revisada en la 2.ª ronda) | Factores ratificados por el dueño (**cumplida** el 2026-11-11: 23.83, 11.91 y 5.5; Reglamento 258-93 modificado por el Decreto 565-99, Arts. 14, 32 y 34) y devfix 0.2.3 (H-13) integrado | Q8 (1 a 12) en verde y A-3, A-9 y A-10 de CR-A en verde. Al activar, el dueño confirma por escrito las interpretaciones derivadas: numerador del periodo, peso min(1, h/8), feriado programado remunerado, tope y redondeo half-up | `Decisiones/Decision - ratificacion-factores-prorrateo` (por crear al activar, con la cita normativa y la confirmación de las interpretaciones) | Dueño |

**Decisión del arquitecto sobre la compuerta del prorrateo** (2.ª ronda): `[Probable]` **La ratificación del dueño satisface la compuerta. Ya no se exige al contador como condición bloqueante.** Motivos:
1. Lo que el contador debía ratificar era sobre todo los factores y la estructura "salario entre factor". Ahora tienen una fuente normativa identificada (Arts. 32 y 34 del Reglamento) y la ratificación expresa del dueño.
2. Las interpretaciones restantes se derivan de los factores o favorecen al trabajador:
   - el numerador del periodo se sigue aritméticamente de un factor por periodicidad;
   - el peso 0.5 del sábado de 4 h es la composición del 5.5;
   - el feriado programado se paga y la omisión de marcaje no reduce el peso (P-ADR-11);
   - el tope impide pagar más que el nominal, pero nunca menos de lo servido;
   - el redondeo es único y neutral.
3. Con el flag apagado, el sistema **sobrepaga** las altas y bajas a mitad de periodo (nominal completo). Activarlo corrige un sobrecoste del empleador sin crear ninguna vía de descuento por asistencia, y la auditoría CR-A lo verifica (A-3, A-9 y A-10).
4. La activación sigue siendo Nivel 3 y queda documentada. Se **recomienda**, sin bloquear, que un contador revise la fórmula junto con el ítem P0 de parámetros TSS (`minCotizable`), que sí necesita a un profesional.

La release 0.3.0 se puede desplegar con los dos flags apagados: las bajas funcionan con `UNCLASSIFIED` y la nómina parcial mantiene el comportamiento de 0.2.1 con la insignia.

---

## 9. Preguntas abiertas

### 9.1 Respuestas técnicas (las resuelve este ADR)

| Q (UX) | Respuesta |
|---|---|
| **Q11** | **El horario base no tiene fecha de fin propia.** Su fin lo determinan solo el cambio de plantilla (F2 − 1), quitarlo, archivar la plantilla o una Novedad (E). El "Por tiempo indefinido / fecha de término" del modal de Turnos **se elimina**; el término pactado vive en `EmploymentContract.agreedEndDate`. Los `contractEndDate` existentes se migran como fin del tramo (`MIGRATED_END`). |
| Q3 | El iniciador queda fijado por el servidor en los tipos inherentes (§5.5) y es editable en los demás. |
| Q6 | Se acepta la propuesta de la UX (recuadro explicativo). El servidor rechaza igualmente con `TYPE_NOT_BATCHABLE`. |
| Q8 | Sí: el asistente pide confirmación al cerrar con cambios, con un diálogo propio, no con `confirm()`. |
| Q9 | No se puede corregir la fecha efectiva estimada en 3A, porque alteraría la antigüedad y la inclusión en nómina sin trazabilidad. Si difiere, se deja constancia en la nota. (El dueño puede cambiarlo; ver P-ADR-7.) |
| Q10 | Se acepta el enlace a Usuarios administrativos. |
| Q12 | Sí: nota obligatoria de 5 a 500 caracteres al registrar un contrato (CHECK en la BD). |
| SlideDrawer | Se corrige el id fijo con `useId` (F1). |

### 9.2 A confirmar por el dueño (con la opción por defecto propuesta y la decisión del 2026-11-11)

| # | Pregunta | Recomendación por defecto | Decisión del dueño (2026-11-11) |
|---|---|---|---|
| **P-ADR-0** | Validación por un abogado laboral del Anexo A (plazos, ordinales y datos médicos), exigida por la Spec antes de cerrar este ADR | Aprobar el ADR **condicionado**: el desarrollo arranca, pero el catálogo (`catalog.ts`, `ordinals.ts`) sale con `pendingLegalReview` detrás de un flag que impide registrar Novedades en producción hasta la validación. | **Aprobado, con una condición añadida:** el flag solo se activa con (1) la validación del abogado y (2) la auditoría CR-A de no penalización. Ver §9.3. |
| **P-ADR-1 (Q1 = C2)** | La anulación procede con (a) "sin depósito" **o** (b) "menos de 48 h", ¿o con ambas? | **O**, pero (a) solo aplica a los tipos con comunicación al MT (desahucio del empleador, despido y dimisión). En los demás tipos (mutuo acuerdo, muerte y otros), (a) sería siempre cierto y la Novedad sería anulable para siempre; por eso solo aplica la ventana de 48 h. | **Aprobado tal cual.** |
| **P-ADR-6 (Q2, Q7)** | Visibilidad para SUPERVISOR | Ficha **en solo lectura dentro de su ámbito**: periodos y horario, y de las Novedades solo el tipo y la fecha, sin causa ni nota. El Reporte de Novedades queda solo para ADMIN y HR. | **Aprobado** (con la regla de clase SALUD de §7.2). |
| **Q4** | "Vencimiento del término" sin un contrato de tiempo determinado vigente | **Bloquear** (`INCOMPATIBLE_CONTRACT`), igual en individual que en lote. Lo mismo para "conclusión de obra" sin contrato de obra. | **Aprobado.** |
| **Q5** | Texto y plazo de la dimisión | Mostrar "El trabajador debe comunicarla al Ministerio de Trabajo antes de…" con el estado "Comunicación del trabajador pendiente", **y** avisar de la caducidad de 15 días (Art. 98), como en el despido. | **Aprobado.** |
| **Q13** | Textos oficiales de los 19 ordinales del Art. 88 y los 14 del Art. 97 | Transcribirlos del PDF oficial del MT a `ordinals.ts`, bajo el gate de P-ADR-0. | Queda bajo el gate de P-ADR-0 (lo valida el abogado). |
| **P-ADR-2** | Nómina con periodo parcial (alta o baja a mitad de periodo) | Incluir al colaborador (corrige H-4) **sin prorrateo automático** y con un aviso para el ajuste manual hasta que un contador colegiado defina la fórmula. | **El dueño aporta la fórmula dominicana**, diseñada en §4.6, con flag propio. **2.ª ronda:** factores ratificados por el dueño (Reglamento 258-93); ya no se exige al contador (§8.5). |
| **P-ADR-3** | Backfill de inactivos y plantillas archivadas | **Modo estricto, 0 diferencias** (sin tramo histórico, como hoy). La alternativa "restaurar el historial" corrige H-1 y H-2 hacia atrás, pero cambia reportes pasados e incumple CA-3.2.5. | **Aprobado: modo estricto, 0 diferencias.** **2.ª ronda:** se verifica sobre datos semilla y de prueba, porque no hay producción. |
| **P-ADR-4** | Archivar una plantilla cierra sus horarios base, y reactivarla no los reabre | Sí (coherente con "no se reabre"). Hay que reasignar. | **Aprobado.** |
| **P-ADR-5** | Autorizar M0 (reconciliación del drift) antes de M1 a M3 | Sí: es el requisito para cualquier migración nueva. | **Aprobado.** **2.ª ronda:** implementada con `migrate deploy`, sin `migrate resolve`, con `enable_rls` corregida y con CR APROBADO. |
| **P-ADR-7** | Q9 (fecha de la baja previa) | No editable (ver 9.1). | Sin respuesta explícita; se mantiene el valor por defecto. |
| **P-ADR-8** | Anular una Novedad restaura los BYOD que ella revocó | Sí ("nunca existió"). El reingreso **no** los restaura (CA-3.5.7). | Sin respuesta explícita; se mantiene el valor por defecto. |

### 9.3 Decisiones del dueño 2026-11-11

**Aprobación.** ADR 020 **aprobado-condicionado**. El desarrollo de la 3A arranca con las compuertas de §8.5.

| # | Decisión | Dónde se propaga |
|---|---|---|
| D-1 (P-ADR-0) | Las Novedades quedan apagadas en producción con un feature flag hasta que (1) un abogado laboral valide el anexo legal y (2) una auditoría del code-reviewer confirme que el sistema **solo mide tiempo** y no aplica multas ni descuentos (Arts. 42, 132 y 201). La auditoría es una condición explícita para activar el flag. | §2.4, §7.1, §8.4 (CR-A) y §8.5 |
| D-2 (legal a) | **Prohibido** cualquier cálculo, sugerencia o aplicación de descuentos fijos o multiplicadores por tardanzas o faltas. Una falta sin justificar se registra como "0 horas laboradas" y la nómina paga el tiempo servido (Art. 192). *(Matizado en la 2.ª ronda por D-14: la omisión de marcaje no rebaja la remuneración de forma automática.)* | Invariante §2.5 (I-NP-1 a I-NP-3), H-11, B14, Q7 y CR-A (A-1 a A-3) |
| D-3 (legal b) | Ante faltas o tardanzas repetidas, el sistema solo genera una alerta o reporte para Gestión Humana, que actúa por la vía del Art. 42. Sin acción automática sobre el salario. **Fuera de la 3A:** ítem de backlog en Pendientes que necesita una Spec del product-owner. *(2.ª ronda: se agrupa en la Etapa 3C, §9.4.4.)* | §2.5 (I-NP-4, I-NP-5), §6.4 y Pendientes |
| D-4 (legal c) | Ius variandi: usar el software es una directriz interna legítima. No se condiciona el uso general a adendas firmadas; solo las Novedades van detrás del flag. | §2.5 (párrafo de ius variandi) y §2.4 |
| D-5 (legal d) | Ley 172-13: los adjuntos médicos solo los ven los roles autorizados (HR y un futuro médico ocupacional), con consentimiento explícito, versionado y con fecha la primera vez que el colaborador sube una incapacidad. La 3A no maneja adjuntos, así que queda como requisito (R-172-1 a R-172-4) para la etapa que lo haga. En la 3A se verifica que ningún rol que no sea HR vea causas ni datos médicos. | §7.2, §5.5 (clase), §5.11, §3.3 (`sensitiveDetailsEnc`), Q9, CR-A (A-7) y Pendientes |
| D-6 (P-ADR-1) | Aprobado tal cual: O; la condición (a) solo para desahucio, despido y dimisión; el resto, solo la ventana de 48 h. | §5.8 |
| D-7 | P-ADR-6, Q4, Q5, P-ADR-4 y P-ADR-5 aprobados según la recomendación. M0 se ejecutó en paralelo. | §7, §5.5, §4.3 y §3.1 |
| D-8 (P-ADR-3) | Modo estricto, 0 diferencias en reportes pasados, verificado sobre una copia de staging. *(2.ª ronda, D-11: sobre datos semilla y de prueba.)* | §3.1, §3.4, B4 y Q3 |
| D-9 (P-ADR-2) | Fórmula dominicana de salario parcial con factor por periodicidad (23.83, 11.91 y 5.5). Diseñada en la 3A. **Decisión del arquitecto:** flag propio (`CHECKIN_FLAG_PAYROLL_PRORATION`), justificado en §2.4. *(2.ª ronda, D-16: factores ratificados por el dueño; sin contador bloqueante.)* | §4.6, §2.4, §3.3 (`PayrollItem`), B15, F11, Q8 y §8.5 |
| D-10 | Un devfix aparte (backend-dev) corrige H-4 (parche mínimo de inclusión, sin prorrateo y con aviso), H-5 y H-6. La 3A parte de ese parche y no lo duplica. *(2.ª ronda: hecho en 0.2.1 y 0.2.2.)* | §0.1, §4.4, §8 (B5 y B9) |

**Preguntas que se plantearon al dueño en la 1.ª ronda** (todas **respondidas en §9.4**):

| # | Pregunta | Recomendación por defecto | Respuesta (2.ª ronda) |
|---|---|---|---|
| **P-ADR-9** | Con el flag `NOVEDADES` apagado en producción no habría forma de dar de baja a nadie, porque los puntos de baja antiguos se eliminan (B8). ¿Se acepta la Novedad técnica "Baja sin causa clasificada" (`UNCLASSIFIED`: fecha y nota, sin causa ni cálculos legales, clasificable una vez cuando se active el flag)? | **Sí.** Mantiene "baja solo por Novedad", no recoge datos legales sin validar y permite desplegar la 0.3.0 con el flag apagado. La alternativa J (bloquear las bajas) se descarta. | **Aprobado** (D-12). |
| **P-ADR-10** | H-11: la nómina actual ya **propone** descuentos por tardanza (`LATE_DEDUCTION`). ¿Se retira esa propuesta automática **dentro de la 3A** (B14)? | **Sí, en la 3A.** | **Resuelto antes de la 3A**: el devfix 0.2.2 la eliminó. B14 se reduce a retirar el legado (D-13). |
| **P-ADR-11** | Faltas sin justificar en un **periodo completo** de un asalariado: hoy se paga el nominal. ¿Se mantiene así en la 3A? | **Sí.** | **Aprobado con fundamento legal y ampliado** (D-14): primacía de la realidad, nominal más aviso a Gestión Humana, sin rebaja automática, y nuevo flujo de Regularización de marca. |
| **P-ADR-12** | Lectura estricta de "ningún rol que no sea HR" para los datos de salud, que excluye también al ADMIN y al SUPER_ADMIN. | **Sí, lectura estricta.** | **Aprobado**, con concesión explícita y auditada de HR al dueño o a un ADMIN (D-15). |

### 9.4 Decisiones del dueño, 2.ª ronda (2026-11-11)

#### 9.4.1 Decisiones y propagación

| # | Decisión del dueño | Consecuencia de diseño | Dónde se propaga |
|---|---|---|---|
| **D-11** | **No existe base de datos de producción.** Se pueden borrar y modificar los datos existentes. | M0 se aplica con `migrate deploy` en una BD nueva, sin `migrate resolve` ni diff contra producción, y con `enable_rls` corregida. **Ya está implementada y con CR APROBADO** (nota M0 §8). P-ADR-3 y el oráculo de M3 se ejecutan sobre `seed-e3a` y fixtures, sin copia de producción ni script `down`. El legado `LATE_DEDUCTION` de 0.2.1 y 0.2.2 se retira en M1 (valor del enum, `PayrollItem.lateDeduction`, `lateMinutes`, `PayrollPeriod.lateDeductionTotal`, renglón histórico del volante y bloqueo de cierre). Otras precauciones que se simplifican: M4 entra en la 0.3.0 sin release intermedia con campos congelados; `contract-schedule.ts` se elimina sin fachada; desaparece el informe al dueño sobre ajustes abiertos; el re-emparejamiento de quioscos no afecta a terminales reales. **Se mantienen**, porque no dependían de los datos de producción: la inmutabilidad de las nóminas CLOSED, el criterio de 0 diferencias como propiedad del modelo, la caché `Employee.active` y la autorización del dueño para aplicar migraciones en entornos compartidos. | H-7, H-11, §2.1 (7), §2.3, §3 bis (3.1, 3.2, 3.3 y 3.4), §5.10, §6.2, §7, B0, B1, B4, B14, B18, Q3, §11 |
| **D-12** | P-ADR-9 aprobado: "Baja sin causa clasificada" (`UNCLASSIFIED`) mientras el flag de Novedades esté apagado. | Sin cambios de diseño: ya estaba especificado. | §2.1 (8), §2.4, §5.5, §5.7, §5.10, F4, F5, Q10 |
| **D-13** | P-ADR-10 resuelto: `LATE_DEDUCTION` ya se eliminó funcionalmente en el devfix 0.2.2. | B14 pasa de "dejar de generar" a "retirar el legado" (tamaño S). Las referencias a "informe de PROPOSED/APPROVED para que el dueño decida" se eliminan. | H-11, §2.3, §2.5 (I-NP-1, I-NP-3), §3.1 (M1), §7.1 (A-1), B14, F11, Q7 |
| **D-14** | P-ADR-11 aprobado con fundamento legal: si el colaborador asistió y no ponchó, el día se paga completo por primacía de la realidad (Principio IX; Arts. 146, 151 y 192). Descontarlo sería ilegal (Arts. 97 ord. 7 y 201). En lo disciplinario solo cabe amonestación o anotación (Art. 42); la reincidencia podría llevar a despido (Art. 88, ords. 14 y 19), nunca a una sanción monetaria. La asistencia se prueba por cualquier medio (Arts. 16 y 541). Regla para el asalariado con marcajes faltantes: se paga el nominal y se genera un aviso a Gestión Humana para el ajuste manual. Requisito nuevo: **Regularización de marca / omisión de ponche**. | Invariante I-NP-8; I-NP-2 matizada. En §4.6, un día programado sin marcajes pesa lo programado más un aviso (el ejemplo 1b pasa a RD$ 12 589.17). Avisos persistidos `MISSING_PUNCHES` e `INCOMPLETE_PUNCHES`, con confirmación al cierre si hay HOURLY (§4.7, B16). La Regularización va a la **Etapa 3C** (§9.4.4). El despido por reincidencia sigue siendo solo una decisión humana (I-NP-4). | §1, §2.1 (9), §2.5, §4.4, §4.6, §4.7, §7.1 (A-3, A-9), B15, B16, F11, Q7 (f), Q8 (1b, 10 y 11), Pendientes |
| **D-15** | P-ADR-12 aprobado: lectura estricta "solo HR". El dueño o un ADMIN pueden asignarse el rol HR de forma explícita y auditada. | `HEALTH_AUTHORIZED = HR` o ADMIN con concesión vigente. Concesión **aditiva** en `User` (el rol es único en el schema, `prisma/schema.prisma:195`; cambiarlo a HR haría perder los permisos de ADMIN). Solo para uno mismo, con nota y confirmación, auditada y revocable, y releída de la BD en cada acción (§5.14). | §2.1 (10), §2.2, §2.3, §5.0, §5.14, §3.2, §3.3, §7, §7.2, B17, F12, Q9 |
| **D-16** | Factores **ratificados** según el Reglamento 258-93, modificado por el Decreto 565-99: mensual 23.83, quincenal 11.91 (no 11.915) y semanal 5.5. Art. 14 (prestaciones), Art. 32 (vacaciones y beneficios) y Art. 34 (valor hora: salario entre el factor y entre las horas de la jornada normal). | Una sola constante `DAY_FACTOR` para el prorrateo, el valor hora y el salario diario. El ejemplo 2 de Q8 queda en 11.91 (RD$ 6 297.23) y se añade el 12 (coherencia del quincenal). **La compuerta del flag de prorrateo queda satisfecha sin contador** (justificación en §8.5). Se verifica el motor: **hallazgo H-13** (y H-14, §9.4.2). | §0.1, §2.3, §2.4, §4.6, §7.1 (A-10), §8.5, B15, Q8 |
| **D-17** | I-3 del CR 0.2.1: addendum con los códigos del quiosco y la aceptación del re-emparejamiento obligatorio. | §9.4.3. | §5.13, §6.2, B9, F9 |
| **D-18** (CR M0) | Importante del CR de M0: actualizar en este ADR las filas M0 y B0. | Directorio real `20261110000000_reconcile_baseline`; aplicación con `migrate deploy` en una BD nueva, sin `resolve`; `DevicePairingSession` descartada; `enable_rls` con `IF EXISTS`; M0 implementada y con CR APROBADO; enlace a la nota M0 §8. También se retiraron de §7 y §11 las menciones al diff contra producción. | H-7, §3 bis (nota y 3.1), §7, §8 (trabajo previo, diagrama, B0 y §8.4), §9.2 (P-ADR-5), §11.2 |

#### 9.4.2 Verificación del motor de nómina (Art. 34): hallazgos H-13 y H-14

Verificación en solo lectura del working tree (rama `development`, con 0.2.2 sin commitear):

**Valor hora y salario diario: `calculateHourlyRate` y `calculateDailySalary`** (`payroll-engine.ts:36-67`)

| Tipo de salario | Hoy | Art. 34 con los factores ratificados | ¿Coincide? |
|---|---|---|---|
| MONTHLY | hora `S / 190.64`; día `S / 23.83` | `S / 23.83 / 8`; `S / 23.83` | Sí, salvo el redondeo intermedio |
| BIWEEKLY (S = salario por quincena) | hora `(S × 2) / 190.64` = `S / 95.32`; día `(S × 2) / 23.83` = `S / 11.915` | `S / 11.91 / 8` = `S / 95.28`; `S / 11.91` | **No (H-13a)** |
| WEEKLY | hora `S / 44`; día `S / 5.5` | `S / 5.5 / 8`; `S / 5.5` | Sí, salvo el redondeo intermedio |
| HOURLY | tarifa directa; día `tarifa × 8` | — (no aplica factor) | Sí |

- **Horas extra** (`calculateOvertimePay`, línea 95), **nocturnas** (`calculateNightPay`, línea 113) y **feriados** (`calculateHolidayPay`, línea 73: `día × h/8 × 100 %`): todas parten de `calculateHourlyRate` o `calculateDailySalary`, así que **heredan H-13a** en el quincenal. Lo mismo el reporte de horas (`reports-engine.ts:509`) y la propuesta de feriado (`nomina/actions.ts:170`).
- **H-13b** `[Seguro]`: `r2()` redondea la tarifa **antes** de multiplicar por las horas (líneas 41-45). Ejemplo: RD$ 30 000 mensual da 157.3646 → 157.36, y se pierden 0.0046 por hora. El Art. 34 no fija el redondeo. Se propone calcular en centavos con un único redondeo final, igual que el prorrateo.
- **H-13c** `[Seguro]`: la jornada normal está fija en 8 h (`/ 8` implícito en 190.64 y 44, y `hours / 8` en el feriado). Para la jornada ordinaria de 44 h en 5.5 días coincide. `[Probable]` Para una jornada reducida o a tiempo parcial, el Art. 34 daría un valor hora mayor y el sistema pagaría de menos las extras. El modelo no guarda la jornada normal por colaborador (ver P-ADR-13).
- **H-13d** `[Seguro]`: `src/lib/domain/payroll.ts:7-12` duplica `hourlyRate` con `LABOR.monthlyToHourlyDivisor` (con el mismo defecto quincenal) y solo lo usan los tests (`domain.test.ts`). Se elimina.
- **H-13e** `[Seguro]`: los comentarios atribuyen 23.83 al "Art. 138 Código de Trabajo" (`payroll-engine.ts:11, 50`). Se alinean con el Reglamento 258-93, Arts. 32 y 34.
- **Impacto de H-13a:** quincena de RD$ 15 000 → hoy RD$ 157.36/h y RD$ 1 258.92/día; con el Art. 34, RD$ 157.43/h y RD$ 1 259.45/día. En 10 h extra al 35 %, RD$ 2 124.36 frente a 2 125.31 (−RD$ 0.95, en contra del trabajador).

**Agregación de horas en la nómina (H-14)** `[Seguro]`
- **H-14a** `nomina/actions.ts:156-157` (crear) y `:347-348` (recalcular): `summarizeWeek(intervals)` recibe **todos** los intervalos del periodo. En nóminas quincenales y mensuales, todo lo que pase de 44 h en el periodo se paga como extra. Ejemplo: mes con 176 h → 44 ordinarias, 24 al 35 % y 108 al 100 % (debería ser 176 ordinarias y 0 extra). `reports-engine.ts:518-535` sí agrupa por semana. Es un sobrepago grave para todos los tipos de salario.
- **H-14b** `actions.ts:65-66` y `:324-325`: los límites del periodo están en medianoche UTC (las 20:00 AST del día anterior). Entran marcajes de la noche anterior al periodo y quedan fuera los de 20:00 a 23:59 AST del último día.
- **H-14c** `actions.ts:162` (y `reports-engine.ts:521`): la fecha del feriado y la semana se toman de `toISOString()` (UTC), no de la fecha local.
- **H-14d** `actions.ts:156` frente a `:347`: la creación aplica `company.roundingMin` y el recálculo usa 0.

**Propuesta: devfix 0.2.3, no dentro de la 3A.** Motivos:
1. Corrige cálculos vigentes de la nómina actual, sin relación con Novedades ni contratos.
2. Es acotado (`payroll-engine.ts`, `rd-rules.ts`, `payroll.ts` y `nomina/actions.ts`) y se puede probar con ejemplos numéricos.
3. B15 necesita `DAY_FACTOR` y el agrupamiento semanal antes de integrar el prorrateo en `generatePeriod`.
4. H-14 debe cerrarse antes de cualquier primer uso real de la nómina.

Contenido del devfix:
- `DAY_FACTOR` y `NORMAL_DAY_HOURS` en `rd-rules.ts`;
- `calculateHourlyRate(t, S) = S / DAY_FACTOR[t] / NORMAL_DAY_HOURS` y `calculateDailySalary(t, S) = S / DAY_FACTOR[t]`, con un único redondeo final;
- eliminar `LEGAL_BIWEEKLY_DAYS/HOURS`, `monthlyToHourlyDivisor` y `payroll.ts#hourlyRate`;
- en la nómina, agrupar los intervalos por semana local (lunes a domingo, como `reports-engine`), con la regla de las semanas que cruzan el borde del periodo indicada abajo;
- límites del periodo y fecha del feriado en `America/Santo_Domingo`;
- el mismo `roundingMin` en la creación y en el recálculo;
- tests con los ejemplos de esta sección más un mes de 176 h → 0 extra.

`[Probable]` Para una semana que cruza el borde del periodo, se calcula el total semanal completo y al periodo se le imputan las horas extra de los días que caen dentro de él. La regla exacta va en el Fix y la valida QA.

#### 9.4.3 Addendum I-3 del CR 0.2.1: contrato de errores del quiosco y re-emparejamiento

**Correspondencia de códigos:**

| Situación | Devfix 0.2.1 (implementado) | §5.13 original | **Contrato final de la 3A** | Cookie |
|---|---|---|---|---|
| JWT sin `deviceId`, `Device` inexistente o con empresa, sucursal o tipo distintos | 401 `KIOSK_DEVICE_INVALID` | (no existía) | **401 `KIOSK_DEVICE_INVALID`** | Se borra; el cliente vuelve al emparejamiento |
| `Device` revocado (manualmente o al desvincular, 0.2.2) | 401 `KIOSK_DEVICE_REVOKED` | 403 `DEVICE_REVOKED` | **401 `KIOSK_DEVICE_REVOKED`** (`DEVICE_REVOKED` sale del contrato) | Se borra |
| `Device` suspendido por sucursal inactiva | (no existía) | 403 `DEVICE_SUSPENDED` | **403 `DEVICE_SUSPENDED`** | Se conserva; `KioskBranchInactive` y recuperación automática |
| Sucursal inactiva (con el dispositivo aún sin marcar como suspendido, por carrera) | (no existía) | 403 `BRANCH_INACTIVE` | **403 `BRANCH_INACTIVE`** | Se conserva |
| `GET /api/kiosk/session` bloqueado | 401 con `error` | 200 con `blocked` | 401 para `KIOSK_DEVICE_*`; **200 con `blocked: "BRANCH_INACTIVE" \| "DEVICE_SUSPENDED"`** para los reversibles | Según la fila correspondiente |

**Fundamento** `[Seguro]`:
- La revocación y la invalidez destruyen la credencial del terminal: 401 es lo semánticamente correcto, y el cliente de 0.2.1 ya reacciona con `router.refresh()` y el emparejamiento.
- La suspensión y la sucursal inactiva son reversibles: 403 permite conservar la sesión y reanudar sin re-emparejar (CB-15 y CB-16).
- Conservar los códigos de 0.2.1 evita romper el cliente y los tests existentes (`qa-kiosk-api`, `qa-devfix-021`, `qa-devfix-022-qa`).

**Re-emparejamiento.** **El dueño aceptó** el re-emparejamiento obligatorio de todos los quioscos al desplegar la 0.2.1, porque los JWT sin `deviceId` se rechazan. Esto **reemplaza** lo dicho en la versión anterior de §6.2 ("protegidos por la comprobación de sucursal; re-emparejar es opcional"). Sin base de producción, no afecta a terminales productivos.

**Pendientes del quiosco que no cubre la 3A:** `activate` sigue creando un `Device` por activación (inventario con huérfanos ACTIVE; riesgo aceptado en 0.2.2). Queda en Pendientes.

Con este addendum, **I-3 queda cerrado**. I-1, I-2, M-1 e I-4 se cerraron en 0.2.2. M-2 desaparece con la eliminación de las propuestas `LATE_DEDUCTION`, y M-3 lo resuelve B5. M-4 sigue aceptado.

#### 9.4.4 Regularización de marca / omisión de ponche: decisión de etapa

**Decisión: fuera de la 3A. Se crea la Etapa 3C, "Incidencias de asistencia".** Agrupa tres cosas:
- la **Regularización de marca** (nueva);
- las **Disputas de marcaje** (P2 de Pendientes);
- las **alertas por reiteración para Gestión Humana** (Art. 42, backlog de D-3).

**Motivos** `[Probable]`:
1. Los tres comparten el mismo dominio (una incidencia por colaborador y fecha, quién la reporta, la validación del supervisor, la evidencia y el historial) y el mismo soporte para la amonestación del Art. 42. Diseñarlos por separado duplicaría entidades y flujos.
2. Necesitan Spec y UX propias (portal del colaborador, bandeja del supervisor y expediente), que la 3A no tiene.
3. La 3A ya es grande (18 tareas de backend y 12 de frontend).
4. **El riesgo legal queda cubierto en la 3A:** el asalariado cobra el nominal; el HOURLY genera un aviso con confirmación obligatoria al cierre y ajuste manual de Gestión Humana (§4.7, B16).
5. Depende de la 3A: no se puede regularizar fuera de un `ServicePeriod`, y reutiliza `review-tx` con nota y `assertEmployedOn`.

**Orden:** después de la 3A, y antes o en paralelo con la 3B. Las notificaciones de la 3B (avisar al supervisor) la complementan, pero no la bloquean.

**Requisitos de partida para la Spec** (product-owner):
- el colaborador o el supervisor reporta la omisión con la hora real y una nota;
- el supervisor de su ámbito valida la presencia, con cualquier medio de prueba (Arts. 16 y 541), y queda registrado quién validó;
- la validación **imputa la asistencia para la nómina ordinaria** con un marcaje `APPROVED` de origen `REGULARIZATION`, sin borrar ni editar marcajes existentes;
- el rechazo no genera ningún efecto salarial;
- queda un historial de incidencias por colaborador, consultable por Gestión Humana como soporte de una amonestación del Art. 42, sin ninguna sanción monetaria ni despido automático (I-NP-4);
- los avisos `MISSING_PUNCHES` de la 3A son la puerta de entrada natural.

**Contrato preliminar** (orientativo para la Spec; lo fija el ADR de la 3C): `AttendanceIncident { id, companyId, employeeId, date, kind: OMITTED_PUNCH | DISPUTE, reportedBy: EMPLOYEE | SUPERVISOR, claimedTimes, status: REPORTED | VALIDATED | REJECTED, validatedById, note, imputedPunchIds[] }` y un nuevo valor `PunchSource.REGULARIZATION`.

**Responsables:** product-owner (Spec) → ux-designer → architect (ADR) → backend-dev y frontend-dev → qa-engineer → code-reviewer. Registrado en Pendientes §3.1.

#### 9.4.5 Preguntas nuevas para el dueño (2.ª ronda)

| # | Pregunta | Recomendación por defecto |
|---|---|---|
| **P-ADR-13** | Art. 34, "horas de la jornada normal": ¿se asume 8 h para todos los colaboradores, o hay jornadas reducidas o a tiempo parcial que deban calcular el valor hora con su propia jornada (H-13c)? | **8 h en el devfix 0.2.3** (cubre la jornada ordinaria de 44 h en 5.5 días). Si hay jornadas reducidas, se añade `normalDailyHours` opcional en `EmploymentContract` en una tarea aparte, con la validación del abogado. |
| **P-ADR-14** | ¿Se autoriza el **devfix 0.2.3** (H-13 y H-14: factor quincenal, redondeo, horas extra por semana, límites del periodo y feriados en hora local, y redondeo de marcajes uniforme) antes de B5 y B15? | **Sí, de inmediato.** H-14 sobrepaga de forma grave en nóminas quincenales y mensuales, y B15 depende de H-13. |
| **P-ADR-15** | El staging de Supabase está inalcanzable (nota M0 §7.1). Q2 necesita un pooler de transacción real para probar el override del trigger. ¿Se recrea un proyecto de staging en el plan gratuito ($0)? | **Sí, en el plan gratuito.** Si tuviera coste, sería una compuerta de Nivel 3. Mientras tanto, Q2 se ejecuta contra Postgres local, y el riesgo del pooler sigue abierto (§11.2). |

---

## 10. Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| **A. Mantener el contrato único en `Employee` y reconstruir el historial desde `AuditLog`** | `[Seguro]` La auditoría no es un modelo consultable: proyectar cada reporte reconstruyendo eventos es O(eventos) por consulta, frágil ante cambios de formato de `before`/`after` y no se puede proteger con constraints. Tampoco resuelve H-2. |
| **B. Materializar en `PublishedShift` todo el horario proyectado para congelar la historia** | `[Seguro]` Ya se descartó en el ADR 007 (alternativa A) por volumen y desincronización. Además, no evita reescribir el futuro ni modela periodos ni contratos. |
| **C. Solo validación en la aplicación, sin EXCLUDE ni triggers** | `[Probable]` Con el pooler de transacción y varias funciones serverless, un fallo del bloqueo consultivo (una ruta que lo olvide) produciría solapes silenciosos. La constraint en la BD es barata y definitiva. Se mantienen las dos capas. |
| **D. Una sola tabla `EmploymentSegment` para periodo, contrato y horario** | Mezcla ciclos de vida independientes (el horario cambia sin tocar el contrato, el contrato es opcional y el periodo existe siempre: glosario P2). Produciría filas fragmentadas y solapes legítimos imposibles de restringir. |
| **E. `DeviceStatus.SUSPENDED` como nuevo valor del enum** | `ALTER TYPE ... ADD VALUE` no se puede usar en la misma transacción de migración y mezcla dos causas (revocación manual y sucursal). Con una columna ortogonal `suspendedAt`, CB-16 es trivial y M1 es reversible. |
| **F. Tabla outbox de eventos para 3B ya en 3A** | Adelanta un diseño que corresponde a 3B y añade una migración. `AuditLog` ya es transaccional y suficiente como fuente, y los eventos temporales se calculan con consultas. Se puede reconsiderar en el ADR de 3B. |
| **G. `Employee.active` como única verdad, cambiada por un cron en E + 1** | Deja una ventana en la que alguien marca después de E si el cron se retrasa o falla, e incumple CA-3.3.13 y la métrica de 0 marcajes. Por eso la verdad es el periodo y `active` es solo una caché. |
| **H. Restaurar el historial en el backfill** | Ver P-ADR-3: incumple CA-3.2.5. El dueño eligió el modo estricto (2026-11-11). |
| **I. Un solo flag para Novedades y prorrateo** (2026-11-11) | Dependen de validaciones distintas (abogado y code-reviewer frente a la base normativa y los tests numéricos), y el prorrateo corrige también las altas, que no tienen relación con las Novedades. Un solo flag retrasaría una corrección por la otra. |
| **J. Bloquear todas las bajas mientras el flag esté apagado, o mantener el `setEmployeeActive` antiguo** (2026-11-11) | Bloquearlas deja a las empresas sin poder cerrar relaciones laborales (marcajes y nómina incorrectos). Mantener la ruta antigua viola la decisión "baja solo por Novedad" y dejaría bajas sin `ServicePeriod` cerrado. `UNCLASSIFIED` resuelve las dos cosas. |
| **K. Factor de prorrateo configurable por empresa** (2026-11-11) | `[Probable]` Un factor por tenant permitiría introducir descuentos encubiertos (por ejemplo, un factor de 30 en lugar de 23.83), contrario a I-NP-1 e imposible de auditar en CR-A. El factor es una regla nacional: vive en `rd-rules.ts`, versionado. |
| **L. Cifrar toda la tabla `TerminationNovedad`** (2026-11-11) | Impediría filtrar e indexar por fecha, estado o plazo (reporte y eventos de 3B). Solo se cifran los campos de clase SALUD, y el acceso al resto se controla por rol. |
| **M. Cambiar el rol del ADMIN a HR, o exigir una segunda cuenta HR para la misma persona** (2.ª ronda) | `[Seguro]` `User.role` es un único valor y `User.email` es único (`schema.prisma:192-195`). Cambiar el rol quitaría al dueño los permisos de ADMIN (sucursales, modo de contrato). Una segunda cuenta exigiría otro correo y dispersaría la auditoría. La concesión aditiva y revocable resuelve ambas cosas con trazabilidad (§5.14). |
| **N. Incluir la Regularización de marca en la 3A** (2.ª ronda) | Requiere Spec y UX propias, comparte el dominio con las Disputas y con el Art. 42, y la 3A ya cubre el riesgo legal con avisos y confirmación al cierre. Ver §9.4.4. |
| **O. Ponderar con 0 el día programado sin marcajes en el prorrateo** (diseño de la 1.ª ronda, 2.ª ronda) | Convertiría una omisión de marcaje en una rebaja automática, contraria a la primacía de la realidad (P-ADR-11, Arts. 97 ord. 7 y 201 según el dueño). El sistema no puede distinguir una falta de una omisión: decide Gestión Humana. |
| **P. Mantener la compatibilidad con el legado `LATE_DEDUCTION` y una release intermedia antes de M4** (2.ª ronda) | Solo protegía datos de producción, que no existen (D-11). Mantenerlo añadiría código muerto y casos de test sin valor. |
| **Q. Mantener 11.915 (23.83 / 2) como factor quincenal** (2.ª ronda) | El dueño ratificó 11.91 con base normativa (Decreto 565-99). Usar dos factores distintos en el prorrateo y en el valor hora haría incoherentes los cálculos (H-13a). |
| **R. Registrar M0 con `migrate resolve --applied` o ampliarla con `DevicePairingSession`** (CR M0) | `resolve` solo tenía sentido con una producción que ya tuviera el esquema, y no existe. `DevicePairingSession` no existe ni en el schema ni en `src/`. `migrate deploy` en una BD nueva es suficiente y ya está verificado (nota M0 §8.2). |

---

## 11. Riesgos y consecuencias

### 11.1 Positivas

- `[Seguro]` Ninguna operación de 3A (Novedad, cambio o archivo de plantilla, reingreso o anulación) altera días pasados proyectados. Se cierran H-1, H-2, R3-I2, R4-I1 y R5-M1.
- `[Seguro]` Se cierra R3-M1 con una versión por colaborador común a todas las mutaciones de empleo.
- `[Seguro]` La nómina deja de omitir a quien se da de baja a mitad de periodo (H-4, desde 0.2.1; completo con `ServicePeriod` en la 3A, incluido M-3) y, con el flag de prorrateo, deja de pagar el nominal completo en las altas a mitad de periodo.
- `[Seguro]` Los quioscos revocados dejan de marcar (H-5, 0.2.1), se corrige la enumeración de códigos (H-6, 0.2.1 y 0.2.2), y en la 3A los de sucursales inactivas quedan suspendidos.
- `[Seguro]` El historial de migraciones es reproducible desde cero y con la shadow real (M0 con CR APROBADO).
- `[Seguro]` El esquema y el código dejan de contener cualquier rastro de descuento por tardanza (B14), lo que simplifica CR-A.
- `[Probable]` La primacía de la realidad (I-NP-8) y los avisos persistidos eliminan una fuente de riesgo laboral (rebajas por omisión de marcaje) sin perder control: Gestión Humana ve cada día sin marcajes.
- `[Seguro]` Con el devfix 0.2.3, el valor hora cumple el Art. 34 con los factores ratificados y las horas extra se calculan por semana (H-13 y H-14).
- `[Probable]` El modelo admite la 3B sin cambios estructurales (eventos de §6.4), la 3C sobre `ServicePeriod` y una futura reforma laboral (`catalogVersion`).

### 11.2 Negativas y riesgos

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Drift de migraciones (H-7) | `[Seguro]` **resuelto** (M0 implementada, CR APROBADO) | Bajo | `migrate deploy` desde cero y `migrate diff --from-migrations` con la shadow real en CI. En las BD locales con el `enable_rls` anterior, aviso de checksum: `migrate reset` o checksum a mano (nota M0 §8.4) |
| No alcanzar 0 diferencias en el backfill por casos no previstos | `[Probable]` bajo | Medio (antes Alto) | El oráculo sobre `seed-e3a` con fixtures de borde (zonas horarias, reactivaciones, plantillas archivadas). M3 solo actúa en BD de desarrollo y pruebas |
| **El seed no representa los datos reales futuros** (2.ª ronda) | `[Probable]` medio | Medio | Los fixtures de borde se derivan de los CA y de los casos del backfill. Las BD nuevas no necesitan backfill. El oráculo queda como test de regresión permanente |
| Validación legal pendiente: plazos y ordinales podrían cambiar | `[Probable]` | Medio | Catálogo versionado en código, flag `NOVEDADES` y ficha legal enviada al abogado |
| **Flag apagado durante mucho tiempo** (2026-11-11): las bajas se acumulan como `UNCLASSIFIED` y su clasificación posterior será tardía | `[Probable]` medio | Medio | Clasificación de una sola vez cuando se active; el reporte las cuenta; el aviso de la UI recuerda que las comunicaciones legales siguen fuera del sistema |
| **H-14: horas extra sobre el periodo completo** (2.ª ronda) | `[Seguro]` existe | **Alto** (sobrepago grave en nóminas quincenales y mensuales) | Devfix 0.2.3 antes de B5 y B15 y antes de cualquier uso real (P-ADR-14). Sin producción, todavía no hay pagos afectados |
| **H-13: factor quincenal 11.915 en el valor hora** (2.ª ronda) | `[Seguro]` existe | Bajo (−0.04 %, en contra del trabajador) | Devfix 0.2.3 con `DAY_FACTOR` único |
| **Omisiones de marcaje del HOURLY hasta la Etapa 3C** (2.ª ronda) | `[Probable]` medio | Medio | Avisos persistidos, confirmación con nota al cerrar y ajuste manual de Gestión Humana. La Etapa 3C imputa la asistencia |
| **Abuso de la concesión HR por un ADMIN** (2.ª ronda) | `[Probable]` bajo | Medio | Concesión explícita con nota, auditada, visible (badge y cabecera), revocable y solo para uno mismo |
| **Doble cómputo con el criterio de 0.2.1** (2026-11-11): si B5 no sustituye bien `payrollEmployeesWhere`, alguien podría incluirse dos veces o quedar fuera | `[Probable]` bajo | Alto | B5 reescribe los tests de `period-employees` y `qa-devfix-021`; Q8 ejemplo 7 |
| **Diferencia 11.91 frente a 11.915** | `[Seguro]` | Bajo | **Resuelto por la ratificación** (D-16): 11.91 es normativo. El factor está versionado y queda como snapshot |
| **Empresas sin usuario HR** no pueden registrar terminaciones de clase SALUD | `[Probable]` medio en pymes | Bajo | **Resuelto con la concesión HR** (§5.14); `UNCLASSIFIED` como puente |
| Gestión de la clave de cifrado de los datos sensibles | `[Probable]` bajo | Alto | Se reutiliza la gestión del ADR 014 (variable de entorno, sin registros); la rotación queda documentada en el README |
| **Reforma del Código de Trabajo.** `[Seguro]` A 10/11/2026 **no está promulgada**. Diputados la aprobó en primera lectura el 20/05/2026; volvió a comisión el 17/06; perimió. Se reintrodujo en el Senado el 27-28/08/2026, y la prensa de octubre la da por fuera de la agenda de esta legislatura. Según la prensa, no toca la cesantía ni el Art. 86; sí añade la suspensión del contrato en estados de excepción, que es una suspensión, no una terminación. | `[Probable]` bajo en 3A | Medio | `catalogVersion` en cada Novedad: un tipo o plazo nuevo se añade como versión del catálogo sin migrar las Novedades existentes. Hay que revisar el estado antes de cada release y antes de activar el flag. |
| Trigger con override en el pooler de transacción | `[Probable]` bajo | Alto | Prueba de integración contra un pooler de Supabase (Q2, P-ADR-15). Si falla, alternativa: tabla temporal `ON COMMIT DROP` como canal del override |
| `btree_gist` no disponible en el plan de Supabase | `[Probable]` bajo | Medio | Verificarlo al recrear el staging. Plan B: triggers de solape con `SELECT ... FOR UPDATE` (menos robusto) |
| Tamaño de la etapa (≈ 18 tareas de backend y 12 de frontend, más el devfix 0.2.3) | `[Seguro]` | Medio | Orden estricto con el dominio puro y la proyección primero. Los puntos de baja (B8) y la UI de Novedad (F4, al menos en modo `UNCLASSIFIED`) **deben salir juntos**, porque sin ellos no habría forma de dar de baja. La Regularización se saca a la 3C |
| Cambio de comportamiento: archivar una plantilla cierra horarios y Turnos pierde "fecha de término" | `[Seguro]` | Bajo | Microcopy, Q11 y P-ADR-4 (aprobado) |
| Tolerancia y redondeo vivos en la proyección (§4.5) | `[Seguro]` ya existía | Bajo | Nuevo ítem en Pendientes |
| Lotes de 200 cerca de 15 s en Supabase con latencia alta | `[Probable]` bajo | Medio | Operaciones de conjunto y menos de 30 viajes; medición en Q4 |

---

## 12. Fuentes externas (estado de la reforma laboral, consultadas el 2026-11-10)

- Infobae, 17/06/2026: [Cámara de Diputados aplaza la reforma laboral](https://www.infobae.com/republica-dominicana/2026/06/17/camara-de-diputados-aplaza-la-reforma-laboral-y-otorga-hasta-30-dias-a-la-comision-para-rendir-informe-en-republica-dominicana/)
- Diario Libre, 20/05/2026: [Aprueban reforma laboral con más licencia de paternidad](https://www.diariolibre.com/politica/congreso-nacional/2026/05/20/aprueban-reforma-laboral-con-mas-licencia-de-paternidad/3540367)
- El País Dominicano, 07/10/2026: [La reforma laboral desaparece de la agenda del Congreso](https://elpaisdominicano.do/2026/10/07/la-reforma-laboral-desaparece-de-la-agenda-del-congreso-a-pesar-de-promesas-y-discursos/)
- Siempre al Día: [Reforma al Código de Trabajo 2026](https://siemprealdia.co/republica-dominicana/derecho-laboral/reforma-al-codigo-de-trabajo-en-republica-dominicana/)
- elCaribe: [CD aprueba la reforma laboral sin tocar cesantía](https://www.elcaribe.com.do/panorama/pais/cd-aprueba-la-reforma-laboral-sin-tocar-cesantia/)
- 7días, 10/06/2026: [Nuevo Código de Trabajo antes de concluir la legislatura](https://7dias.com.do/2026/06/10/ricardo-de-los-santos-asegura-que-el-nuevo-codigo-de-trabajo-sera-aprobado-antes-de-concluir-la-legislatura/)

Fuentes internas de las decisiones del 2026-11-11:
- **1.ª ronda:** las respuestas del dueño a §9.2 y los requisitos del abogado laboral que transmitió el dueño (Arts. 42, 132, 192 y 201).
- **2.ª ronda:**
  - el fundamento legal aportado por el dueño (Principio IX; Arts. 16, 42, 88 ords. 14 y 19, 97 ord. 7, 146, 151, 192, 201 y 541 del Código de Trabajo);
  - el Reglamento 258-93, modificado por el Decreto 565-99 (Arts. 14, 32 y 34);
  - el CR de M0.

Este ADR no interpreta esas citas.

---

Siguiente paso:
1. El dueño responde P-ADR-13 a P-ADR-15 (§9.4.5).
2. Si se autoriza, backend-dev ejecuta el devfix 0.2.3 (H-13 y H-14) por el flujo `/devfix`. El code-reviewer emite el CR pendiente de 0.2.2.
3. backend-dev arranca B1 (M1, ya desbloqueada por M0) y B3 y B13 en paralelo con F1.
4. El product-owner redacta la Spec de la Etapa 3C (Regularización de marca, Disputas y alertas del Art. 42).
5. Se envía al abogado la [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - inventario-datos-novedades-para-abogado|ficha de datos]].
