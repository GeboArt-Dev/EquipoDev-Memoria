# ADR 006: Módulo de Nómina y Pre-nómina Comercial Dominicana

Fecha: 2026-10-16 · Estado: Propuesto para aprobación del dueño · Autor: Arquitecto de Software  
Spec: `docs/specs/nomina.md` (Aprobada formalmente v1.1.0, `--auto-approve`)  
UX: `docs/ux/nomina.md` (Aprobada formalmente, Minimalism & Swiss Style / Modern Corporate Utility)  
Design System: `design-system/checkin/MASTER.md` + Override `design-system/checkin/pages/nomina.md`  
Dependencias previas: ADR 003 (Turnos), ADR 004 (Aprobación de marcajes y punto de extensión `assertPeriodOpen`), ADR 005 (Turnos fase 2, `PublishedShift`).

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Motivación
Las pequeñas y medianas empresas dominicanas gestionan su nómina a través de hojas de cálculo desconectadas del control de asistencia real, originando de 8 a 16 horas de retrabajo manual por quincena e incurriendo en discrepancias de cálculo en horas extras, recargos nocturnos, deducciones de la Tesorería de la Seguridad Social (TSS) y retenciones del Impuesto Sobre la Renta (ISR) [Seguro]. Este escenario expone al empleador a contingencias laborales ante el Ministerio de Trabajo (Ley 16-92) y sanciones fiscales ante la Dirección General de Impuestos Internos (DGII, Ley 11-92) [Seguro].

CheckIn cuenta con un registro riguroso de asistencia y turnos publicados (`PublishedShift`), validación antifraude y control de estados en `Punch` (`APPROVED`, `PENDING`, `REJECTED`) [Seguro]. La integración de un motor de pre-nómina comercial resuelve la conciliación automática entre horas laboradas aprobadas y liquidación económica, garantizando exactitud jurídica dominicana y sellado inmutable del periodo [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|---|:---:|---|
| **H1** Configuración de periodicidad e ISR | **Must** | Extensión del modelo `Company` con `PayFrequency` (`WEEKLY`, `BIWEEKLY`, `MONTHLY`) y nuevo enum `IsrScheme` (`OPCION_A_DIVIDIDO`, `OPCION_B_CIERRE_MES`). Parámetros consumidos por el motor puro de cálculo [Seguro]. |
| **H2** Generación y cálculo de pre-nómina | **Must** | Tabla `PayrollPeriod` y líneas `PayrollItem`. Compilación estricta de marcajes `status = 'APPROVED'` y turnos de `PublishedShift`. Exclusión de `PENDING` y `REJECTED` con avisos preventivos sin bloqueo forzoso [Seguro]. |
| **H3** Desglose legal dominicano | **Must** | Dominio puro en `src/lib/domain/payroll-engine.ts`: tarifa ordinaria legal (Art. 138), horas extras al 35% y 100% (Art. 203), recargo nocturno del 15% (Art. 204), TSS con topes CNSS (Ley 87-01) e ISR configurable DGII (Ley 11-92) [Seguro]. |
| **H4** Alertas preventivas sin descuento automático | **Must** | Detección analítica de tardanzas acumuladas sobre la tolerancia y marcajes en días festivos (`Holiday`). Prohibición de deducción o recargo automático sin aprobación previa de RRHH (Arts. 185 y 201) [Seguro]. |
| **H5** Validación formal de novedades por RRHH | **Must** | Diálogo D2 y tabla `PayrollAdjustment`: cálculo proporcional de tardanza estrictamente minuto a minuto y feriados trabajados al doble (recargo 100%, Art. 205). Justificación obligatoria (mínimo 5 caracteres) y trazabilidad del revisor [Seguro]. |
| **H6** Aprobación y cierre con bloqueo de asistencia | **Must** | Estado `CLOSED` en `PayrollPeriod`. Implementación del punto de extensión `assertPeriodOpen` en `src/lib/punch/period-lock.ts` con bloqueo consultivo PostgreSQL (`pg_advisory_xact_lock`) garantizando inmutabilidad estricta [Seguro]. |
| **H7** Volantes de pago transparentes | **Must** | Vistas P3 (`/admin/nomina/[id]/volante/[empId]`) y P4 (`/empleado/volantes/[id]`). Detalle línea por línea (minutos imputados, tarifas y deducciones desglosadas) y estilos de impresión limpia `@media print` [Seguro]. |
| **H8** Novedades manuales adicionales | **Should** | Registro de bonos, incentivos, préstamos y anticipos en `PayrollAdjustment` clasificados en `EARNING` o `DEDUCTION` con justificación obligatoria [Seguro]. |
| **H9** Exportación bancaria priorizada y TSS | **Should** | Generación de cadenas TXT formateadas en estricto orden: 1. Banreservas, 2. Banco BHD, 3. Banco Popular Dominicano, junto con reporte resumido para TSS/SUIR y sábana en Excel (.xlsx) [Seguro]. |
| **H10** Reapertura excepcional auditada | **Could** | Acción `reopenPeriod` reservada a `SUPER_ADMIN` y `ADMIN` con doble confirmación (escribir "REABRIR"), motivo mínimo de 20 caracteres y registro de auditoría de severidad alta [Seguro]. |

### 1.3 Estado del Código y Deuda Técnica Previa
- `src/lib/domain/payroll.ts` contiene funciones elementales mensuales (`hourlyRate`, `surcharges`, `tss`, `isrMonthly`), pero carece de soporte para periodos semanales/quincenales, retención dividida de ISR, descuento minuto a minuto de tardanza, recargo legal de feriados y topes vigentes del CNSS [Seguro].
- `src/lib/punch/period-lock.ts` fue definido en el ADR 004 como un stub que no ejecuta validación real. Requiere su implementación con consulta activa a periodos cerrados y serialización por `companyId` [Seguro].
- La tabla `Employee` carece de campos para dispersión bancaria (`bankName`, `bankAccountNumber`, `bankAccountType`) y cargo (`jobTitle`), requeridos para el volante oficial y los lotes bancarios [Seguro].
- La tabla `Company` requiere ampliar `PayFrequency` (añadiendo `WEEKLY`) e incorporar el método de retención de ISR y datos de cuenta pagadora para exportación bancaria [Seguro].

---

## 2. Decisión

### 2.1 Resumen Arquitectónico
1. **Separación de Lógica Pura y Persistencia**: Se aísla todo el algoritmo matemático, legal dominicano y formateo bancario en módulos puros (`src/lib/domain/payroll-engine.ts` y `src/lib/domain/bank-export.ts`), sin dependencias de Prisma, Node.js ni Next.js. Las server actions y consultas solo orquestan datos y seguridad [Seguro].
2. **Modelo de Tres Capas en Prisma**:
   - `PayrollPeriod`: Entidad raíz del periodo (fechas de corte, frecuencia, estado, totales acumulados y sellado) [Seguro].
   - `PayrollItem`: Línea consolidada por empleado con desglose completo de haberes ordinarios, extraordinarios, deducciones de ley, novedades aprobadas y neto a pagar [Seguro].
   - `PayrollAdjustment`: Registro granular de cada novedad (tardanza minutada, feriado trabajado, bono, préstamo), vinculando justificación, usuario aprobador y estado (`PROPOSED`, `APPROVED`, `CONDONED`, `REJECTED`) [Seguro].
3. **Inmutabilidad y Serialización de Asistencia (`period-lock.ts`)**:
   - El cierre de un periodo (`closePeriod`) toma un bloqueo consultivo exclusivo por empresa: `pg_advisory_xact_lock(hashtext('payroll:' || companyId))` [Seguro].
   - Toda mutación de estado de un marcaje (`approvePunch`, `rejectPunch`, `approvePunches`, `changePunchDecision`) invoca `assertPeriodOpen()`, la cual adquiere un bloqueo consultivo compartido `pg_advisory_xact_lock_shared(hashtext('payroll:' || companyId))` y valida que ningún marcaje ocurra dentro del rango `[startDate, endDate]` de un periodo con estado `CLOSED`. Si coincide, rechaza con `ReviewError("PERIOD_CLOSED")` [Seguro].
4. **Confidencialidad Salarial Estricta**:
   - Se restringe el acceso al panel `/admin/nomina` y a todas sus acciones exclusivamente a `SUPER_ADMIN`, `ADMIN` y `HR` mediante `requireManager()` [Seguro].
   - El rol `SUPERVISOR` es denegado y redirigido al panel general `/admin`, sin retorno de montos, tarifas ni totales salariales en ninguna consulta de sucursal [Seguro].
   - El colaborador (`EMPLOYEE`) solo accede a su propio comprobante mediante endpoint validado contra su identidad de sesión (`session.employeeId`) [Seguro].
5. **Generación de Archivos Planos Bancarios**:
   - Módulo puro testeable para Banreservas (formato institucional estándar), Banco BHD (formato multi-crédito empresarial) y Banco Popular Dominicano (formato de pagos masivos) [Seguro].

```
Arquitectura de Pre-nómina y Bloqueo de Asistencia:

┌────────────────────────────────────────────────────────────────────────┐
│ Módulo Asistencia / Marcajes          Módulo Nómina / Pre-nómina       │
│                                                                        │
│ [approvePunch / rejectPunch]          [createPeriod / calculatePayroll]│
│             │                                        │                 │
│             ▼                                        ▼                 │
│     assertPeriodOpen()                    PayrollEngine (Puro)         │
│             │                                        │                 │
│      Shared Advisory Lock                    Exclusive Advisory Lock   │
│             │                                        │                 │
│             ▼                                        ▼                 │
│   ┌────────────────────┐                   ┌────────────────────┐      │
│   │   Base de Datos    │◄──────────────────│  closePeriod()     │      │
│   │   (Punches / RLS)  │                   │  (Estado: CLOSED)  │      │
│   └────────────────────┘                   └────────────────────┘      │
└────────────────────────────────────────────────────────────────────────┘
```

---

## 3. Alternativas Descartadas

### A1. Cálculo Directo Mediante Vistas o Triggers en PostgreSQL
- **Propuesta**: Calcular las horas extras, TSS e ISR directamente en sentencias SQL o triggers sobre la base de datos al momento de cerrar o consultar.
- **Razón del descarte**: Introduce acoplamiento con el motor de base de datos, incrementa la complejidad de depuración y dificulta el testeo unitario parametrizado de fórmulas laborales dominicanas (como los tramos escalonados de ISR o el prorrateo quincenal). Mantener la lógica en TypeScript puro garantiza portabilidad, pruebas instantáneas con Vitest y reproducibilidad tanto en el servidor como en simulaciones del cliente [Seguro].

### A2. Dispersión Bancaria Automatizada Mediante APIs Host-to-Host
- **Propuesta**: Integrar directamente las APIs REST/SOAP de Banreservas, Banco BHD y Banco Popular para ejecutar transferencias automáticas en tiempo real al pulsar "Cerrar".
- **Razón del descarte**: Los bancos comerciales dominicanos exigen acuerdos corporativos bilaterales, certificados VPN IPsec dedicados, esquemas de firma electrónica corporativa y costos transaccionales prohibitivos para pymes. El formato estándar de la banca nacional para el 99% de las pymes es la carga de archivos TXT validados en sus portales de Internet Banking Empresarial [Seguro].

### A3. Bloqueo de Asistencia Mediante Bandera Individual `locked` en Cada Marcaje
- **Propuesta**: Al cerrar la nómina, ejecutar un `UPDATE punches SET locked = true WHERE occurred_at BETWEEN ...`.
- **Razón del descarte**: Genera contención de bloqueos a nivel de fila y latencia en lotes con miles de marcajes; no previene que un marcaje diferido sincronizado posteriormente desde un dispositivo offline sea insertado en el rango cerrado. La validación declarativa en `assertPeriodOpen` basada en el rango de fechas de `PayrollPeriod` garantiza cobertura universal (incluso para marcajes nuevos) con costo $O(1)$ [Seguro].

---

## 4. Contratos de Datos y Migraciones

### 4.1 Modificaciones al Esquema Prisma (`prisma/schema.prisma`)

```prisma
// Extensiones de Enums
enum PayFrequency {
  WEEKLY
  BIWEEKLY
  MONTHLY
}

enum IsrScheme {
  OPCION_A_DIVIDIDO    // 50% proyectado en Q1, ajuste integral en Q2
  OPCION_B_CIERRE_MES  // 0% en cortes intermedios, 100% en cierre de mes
}

enum PayrollPeriodStatus {
  DRAFT
  IN_REVIEW
  CLOSED
  REOPENED
}

enum PayrollItemStatus {
  CALCULATED
  REVIEWED
}

enum AdjustmentType {
  LATE_DEDUCTION     // Tardanza minutada formalizada
  HOLIDAY_OVERTIME   // Feriado trabajado al doble (100% adicional)
  BONUS              // Bonificación / Comisión
  LOAN_DEDUCTION     // Cuota de préstamo / Cobro
  ADVANCE            // Adelanto de salario
  OTHER_EARNING      // Otro ingreso extraordinario
  OTHER_DEDUCTION    // Otro descuento autorizado
}

enum AdjustmentCategory {
  EARNING
  DEDUCTION
}

enum AdjustmentStatus {
  PROPOSED    // Detectado por el sistema, pendiente de revisión
  APPROVED    // Validado por RRHH, se aplica económicamente
  CONDONED    // Exonerado por RRHH con justificación, monto 0.00
  REJECTED    // Rechazado / Descartado
}

// Extensión del modelo Company
// model Company { ...
//   isrScheme            IsrScheme    @default(OPCION_A_DIVIDIDO)
//   companyBank          String?      // BANRESERVAS, BHD, POPULAR
//   companyBankAccount   String?      // Cuenta corriente/ahorros pagadora
//   payrollPeriods       PayrollPeriod[]
//   payrollItems         PayrollItem[]
//   payrollAdjustments   PayrollAdjustment[]
// }

// Extensión del modelo Employee
// model Employee { ...
//   jobTitle             String?
//   bankName             String?      // BANRESERVAS, BHD, POPULAR, OTRO
//   bankAccountNumber    String?
//   bankAccountType      String?      // SAVINGS, CHECKING
//   payrollItems         PayrollItem[]
//   payrollAdjustments   PayrollAdjustment[]
// }

// Entidades Nuevas de Nómina

model PayrollPeriod {
  id                    String              @id @default(cuid())
  companyId             String
  company               Company             @relation(fields: [companyId], references: [id], onDelete: Cascade)
  name                  String              // Ej: "Quincena 1 Octubre 2026"
  startDate             DateTime            @db.Date
  endDate               DateTime            @db.Date
  frequency             PayFrequency        @default(BIWEEKLY)
  isrScheme             IsrScheme           @default(OPCION_A_DIVIDIDO)
  status                PayrollPeriodStatus @default(DRAFT)
  isLocked              Boolean             @default(false)
  closedAt              DateTime?
  closedById            String?
  closedBy              User?               @relation("PayrollCloser", fields: [closedById], references: [id], onDelete: SetNull)
  reopenCount           Int                 @default(0)
  reopenReason          String?
  
  // Totales Financieros Acumulados
  grossTotal            Decimal             @default(0) @db.Decimal(14, 2)
  regularTotal          Decimal             @default(0) @db.Decimal(14, 2)
  overtime35Total       Decimal             @default(0) @db.Decimal(14, 2)
  overtime100Total      Decimal             @default(0) @db.Decimal(14, 2)
  nightTotal            Decimal             @default(0) @db.Decimal(14, 2)
  holidayTotal          Decimal             @default(0) @db.Decimal(14, 2)
  adjustmentsEarnings   Decimal             @default(0) @db.Decimal(14, 2)
  adjustmentsDeductions Decimal             @default(0) @db.Decimal(14, 2)
  lateDeductionTotal    Decimal             @default(0) @db.Decimal(14, 2)
  deductionsTotal       Decimal             @default(0) @db.Decimal(14, 2)
  netTotal              Decimal             @default(0) @db.Decimal(14, 2)
  
  // Seguridad Social e Impuestos (Empleado)
  tssEmployeeAfpTotal   Decimal             @default(0) @db.Decimal(14, 2)
  tssEmployeeSfsTotal   Decimal             @default(0) @db.Decimal(14, 2)
  isrTotal              Decimal             @default(0) @db.Decimal(14, 2)
  
  // Cargas Patronales Informativas
  tssEmployerAfpTotal   Decimal             @default(0) @db.Decimal(14, 2)
  tssEmployerSfsTotal   Decimal             @default(0) @db.Decimal(14, 2)
  tssEmployerSrlTotal   Decimal             @default(0) @db.Decimal(14, 2)
  infotepEmployerTotal  Decimal             @default(0) @db.Decimal(14, 2)

  createdAt             DateTime            @default(now())
  updatedAt             DateTime            @updatedAt

  items                 PayrollItem[]
  adjustments           PayrollAdjustment[]

  @@unique([companyId, name])
  @@index([companyId, status])
  @@index([companyId, startDate, endDate])
}

model PayrollItem {
  id                    String            @id @default(cuid())
  companyId             String
  company               Company           @relation(fields: [companyId], references: [id], onDelete: Cascade)
  periodId              String
  period                PayrollPeriod     @relation(fields: [periodId], references: [id], onDelete: Cascade)
  employeeId            String
  employee              Employee          @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  
  // Base Contractual
  salaryType            SalaryType        @default(MONTHLY)
  baseSalary            Decimal           @db.Decimal(12, 2)
  hourlyRate            Decimal           @db.Decimal(10, 4)
  
  // Desglose de Horas Computadas
  regularHours          Decimal           @default(0) @db.Decimal(8, 2)
  overtime35Hours       Decimal           @default(0) @db.Decimal(8, 2)
  overtime100Hours      Decimal           @default(0) @db.Decimal(8, 2)
  nightHours            Decimal           @default(0) @db.Decimal(8, 2)
  holidayHours          Decimal           @default(0) @db.Decimal(8, 2)
  
  // Desglose de Ingresos Brutos
  regularAmount         Decimal           @default(0) @db.Decimal(12, 2)
  overtime35Amount      Decimal           @default(0) @db.Decimal(12, 2)
  overtime100Amount     Decimal           @default(0) @db.Decimal(12, 2)
  nightAmount           Decimal           @default(0) @db.Decimal(12, 2)
  holidayAmount         Decimal           @default(0) @db.Decimal(12, 2)
  otherEarnings         Decimal           @default(0) @db.Decimal(12, 2)
  grossAmount           Decimal           @default(0) @db.Decimal(12, 2)
  
  // Retenciones y Deducciones de Ley
  afpEmployee           Decimal           @default(0) @db.Decimal(12, 2)
  sfsEmployee           Decimal           @default(0) @db.Decimal(12, 2)
  isrAmount             Decimal           @default(0) @db.Decimal(12, 2)
  
  // Descuentos por Asistencia y Otros
  lateMinutes           Int               @default(0)
  lateDeduction         Decimal           @default(0) @db.Decimal(12, 2)
  otherDeductions       Decimal           @default(0) @db.Decimal(12, 2)
  totalDeductions       Decimal           @default(0) @db.Decimal(12, 2)
  
  // Líquido Resultante
  netAmount             Decimal           @default(0) @db.Decimal(12, 2)
  
  // Aportes Patronales Informativos
  afpEmployer           Decimal           @default(0) @db.Decimal(12, 2)
  sfsEmployer           Decimal           @default(0) @db.Decimal(12, 2)
  srlEmployer           Decimal           @default(0) @db.Decimal(12, 2)
  infotepEmployer       Decimal           @default(0) @db.Decimal(12, 2)
  
  // Dispersión Bancaria Congelada
  bankName              String?
  bankAccountNumber     String?
  bankAccountType       String?
  
  status                PayrollItemStatus @default(CALCULATED)
  createdAt             DateTime          @default(now())
  updatedAt             DateTime          @updatedAt

  adjustments           PayrollAdjustment[]

  @@unique([periodId, employeeId])
  @@index([companyId, periodId])
  @@index([employeeId, periodId])
}

model PayrollAdjustment {
  id                    String              @id @default(cuid())
  companyId             String
  company               Company             @relation(fields: [companyId], references: [id], onDelete: Cascade)
  periodId              String
  period                PayrollPeriod       @relation(fields: [periodId], references: [id], onDelete: Cascade)
  employeeId            String
  employee              Employee            @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  itemId                String?
  item                  PayrollItem?        @relation(fields: [itemId], references: [id], onDelete: SetNull)
  
  type                  AdjustmentType
  category              AdjustmentCategory
  amount                Decimal             @db.Decimal(12, 2)
  minutes               Int?                // Minutos imputados en tardanzas
  ratePerMinute         Decimal?            @db.Decimal(10, 4)
  status                AdjustmentStatus    @default(PROPOSED)
  concept               String
  justification         String              // Obligatoria (>= 5 caracteres)
  
  shiftDate             DateTime?           @db.Date
  punchId               String?
  
  reviewedById          String?
  reviewedBy            User?               @relation("AdjustmentReviewer", fields: [reviewedById], references: [id], onDelete: SetNull)
  reviewedAt            DateTime?

  createdAt             DateTime            @default(now())
  updatedAt             DateTime            @updatedAt

  @@index([companyId, periodId, status])
  @@index([employeeId, periodId])
}
```

### 4.2 Integración del Bloqueo en `src/lib/punch/period-lock.ts`

```ts
import "server-only";
import type { Prisma } from "@prisma/client";
import { ReviewError } from "./review-errors";

/**
 * Verifica si algún marcaje cae dentro de un periodo de nómina cerrado.
 * Serializa con el cierre de nómina mediante pg_advisory_xact_lock_shared.
 */
export async function assertPeriodOpen(
  tx: Prisma.TransactionClient,
  companyId: string,
  occurredAt: Date[]
): Promise<void> {
  if (!occurredAt.length) return;

  // Bloqueo compartido de empresa para prevenir condiciones de carrera con closePeriod
  await tx.$executeRaw`SELECT pg_advisory_xact_lock_shared(hashtext(${'payroll:' + companyId}))`;

  // Obtener periodos cerrados de la empresa
  const closedPeriods = await tx.payrollPeriod.findMany({
    where: {
      companyId,
      status: "CLOSED",
    },
    select: { startDate: true, endDate: true },
  });

  if (!closedPeriods.length) return;

  for (const date of occurredAt) {
    const timestamp = date.getTime();
    for (const period of closedPeriods) {
      // Comparar contra medianoche de inicio y fin en zona horaria local
      const start = new Date(period.startDate).getTime();
      const end = new Date(period.endDate).getTime() + 86_399_999;
      if (timestamp >= start && timestamp <= end) {
        throw new ReviewError(
          "PERIOD_CLOSED",
          "El periodo de este marcaje ya está cerrado en la pre-nómina; no se puede alterar su estado."
        );
      }
    }
  }
}
```

---

## 5. Motor de Dominio Puro (`src/lib/domain/payroll-engine.ts`)

La lógica matemática opera desacoplada de la base de datos [Seguro]:

### 5.1 Fórmulas Laborales Dominicanas (Ley 16-92)
1. **Factor Diario y Tarifa Horaria (Art. 138)**:
   $$\text{Salario Diario} = \frac{\text{Salario Mensual}}{23.83}$$
   $$\text{Tarifa Hora Base} = \frac{\text{Salario Diario}}{\text{Horas Jornada Diaria}} \quad (\text{Estándar 8 horas} \Rightarrow \frac{\text{Salario Mensual}}{190.64})$$
   $$\text{Tarifa Minuto Legal} = \frac{\text{Tarifa Hora Base}}{60}$$
2. **Horas Extras Semanales (Art. 203)**:
   - Hasta 44 horas semanales: Horas ordinarias.
   - De 44 a 68 horas semanales: Recargo del 35% ($\text{Tarifa Extra 35\%} = \text{Tarifa Hora} \times 1.35$).
   - Excedente a 68 horas semanales: Recargo del 100% ($\text{Tarifa Extra 100\%} = \text{Tarifa Hora} \times 2.00$).
3. **Franja Nocturna (Art. 204)**:
   - Horas laboradas entre 21:00 y 07:00: Recargo del 15% ($\text{Tarifa Nocturna} = \text{Tarifa Hora} \times 0.15$).
4. **Feriado Trabajado Autorizado (Art. 205)**:
   - Jornada en día de fiesta oficial con autorización de RRHH: Se paga el día ordinario más un 100% adicional de recargo (día trabajado al doble):
   $$\text{Recargo Feriado} = \text{Salario Diario} \times 1.00$$
5. **Deducción de Tardanza Minutada (Arts. 185 y 201)**:
   - Se prohíben multas y redondeos abusivos. Se computan estrictamente los minutos de atraso validados:
   $$\text{Deducción Tardanza} = \text{Tarifa Minuto Legal} \times \text{Minutos Aprobados}$$

### 5.2 Seguridad Social (TSS Ley 87-01) y Topes CNSS
- **Salario Mínimo Cotizable Nacional (Vigente 2026)**: RD$ 25,000.00 [Probable].
- **Tope AFP**: 20 salarios mínimos = RD$ 500,000.00. Empleado: 2.87%, Empleador: 7.10%.
- **Tope SFS**: 10 salarios mínimos = RD$ 250,000.00. Empleado: 3.04%, Empleador: 7.09%.
- **Tope SRL**: 40 salarios mínimos = RD$ 1,000,000.00. Aporte exclusivo Empleador: 1.10% [Probable].
- **INFOTEP**: Aporte exclusivo Empleador: 1.00% sobre nómina total sin tope [Seguro].

### 5.3 Impuesto Sobre la Renta (DGII Ley 11-92)
Base imponible neta: $\text{Salario Cotizable} - \text{AFP Empleado} - \text{SFS Empleado}$.
- **Escala Anual DGII Asalariados (2026)**:
  - Hasta RD$ 416,220.00 anuales: Exento (0%).
  - De RD$ 416,220.01 a RD$ 624,329.00: 15% del excedente de RD$ 416,220.01.
  - De RD$ 624,329.01 a RD$ 867,123.00: RD$ 31,216.00 + 20% del excedente de RD$ 624,329.01.
  - Sobre RD$ 867,123.01: RD$ 79,776.00 + 25% del excedente de RD$ 867,123.01.
- **Esquemas por Periodicidad**:
  - `OPCION_A_DIVIDIDO`: En primera quincena retiene el 50% de la cuota mensual calculada sobre el salario contractual regular; en segunda quincena consolida ingresos reales acumulados del mes calendario (incluyendo extras y bonos) y deduce el saldo restante [Probable].
  - `OPCION_B_CIERRE_MES`: Retención de RD$ 0.00 en la primera quincena y retención del 100% de la obligación fiscal mensual en la segunda quincena [Probable].

---

## 6. Contratos de Server Actions

Las acciones operan bajo el patrón `FormState` (`src/app/admin/nomina/actions.ts`):

```ts
export type PayrollFormState = {
  success: boolean;
  message?: string;
  error?: string;
  code?: string;
  fields?: Record<string, string>;
};
```

### 6.1 `createPeriod`
- **Firma**: `createPeriod(prevState: PayrollFormState, formData: FormData): Promise<PayrollFormState>`
- **Autorización**: `requireManager()` (`SUPER_ADMIN`, `ADMIN`, `HR`).
- **Entrada**: `name` (string), `startDate` (YYYY-MM-DD), `endDate` (YYYY-MM-DD), `frequency` (`WEEKLY` | `BIWEEKLY` | `MONTHLY`).
- **Validaciones**:
  - No solapamiento de fechas con periodos cerrados o en borrador de la misma empresa.
  - `startDate <= endDate`.
- **Comportamiento**:
  - Crea `PayrollPeriod` en estado `DRAFT`.
  - Lee empleados activos de la empresa con salario base configurado.
  - Lee marcajes con `status = 'APPROVED'` y turnos de `PublishedShift` en el rango de fechas.
  - Ejecuta `calculatePayrollForPeriod()` en memoria.
  - Genera propuestas de novedades (`PayrollAdjustment` en estado `PROPOSED` para tardanzas acumuladas y feriados trabajados).
  - Inserta `PayrollPeriod`, `PayrollItem[]` y propuestas en una sola transacción.
  - Registra evento en `AuditLog`. Redirige a `/admin/nomina/[id]`.

### 6.2 `calculatePayroll`
- **Firma**: `calculatePayroll(prevState: PayrollFormState, formData: FormData): Promise<PayrollFormState>`
- **Autorización**: `requireManager()`.
- **Entrada**: `periodId` (string).
- **Validaciones**: El periodo debe existir, pertenecer a la empresa y encontrarse en `DRAFT` o `IN_REVIEW`.
- **Comportamiento**: Recompila marcajes aprobados, reaplica novedades activas (`APPROVED`), recalcula horas extras, TSS e ISR, y actualiza los registros en base de datos sin alterar los ajustes manuales guardados.

### 6.3 `saveAdjustment`
- **Firma**: `saveAdjustment(prevState: PayrollFormState, formData: FormData): Promise<PayrollFormState>`
- **Autorización**: `requireManager()`.
- **Entrada**: `adjustmentId` (opcional si es nueva), `periodId` (string), `employeeId` (string), `type` (AdjustmentType), `status` (`APPROVED` | `CONDONED` | `REJECTED`), `amount` (number), `minutes` (optional number), `justification` (string, min 5 chars).
- **Validaciones**:
  - Justificación obligatoria (mínimo 5 caracteres).
  - Periodo en estado editable (`DRAFT` o `IN_REVIEW`).
- **Comportamiento**: Guarda o actualiza el ajuste en `PayrollAdjustment`, actualiza el `PayrollItem` correspondiente y recalcula totales del `PayrollPeriod`.

### 6.4 `closePeriod`
- **Firma**: `closePeriod(prevState: PayrollFormState, formData: FormData): Promise<PayrollFormState>`
- **Autorización**: `requireManager()`.
- **Entrada**: `periodId` (string), `confirmLock` (boolean = true).
- **Validaciones**:
  - `confirmLock` debe ser verdadero.
  - El periodo debe estar en `DRAFT` o `IN_REVIEW`.
  - Todas las tardanzas y feriados en estado `PROPOSED` que no hayan sido formalizados son tratados según la regla de protección: no aplican deducción económica al colaborador [Seguro].
- **Comportamiento**:
  - Adquiere `pg_advisory_xact_lock(hashtext('payroll:' || companyId))`.
  - Actualiza el estado a `CLOSED`, fija `isLocked = true`, `closedAt = now()`, `closedById = session.userId`.
  - Registra evento inmutable en `AuditLog` con hash de totales pagados.
  - Invoca `refresh()` de caché.

### 6.5 `reopenPeriod`
- **Firma**: `reopenPeriod(prevState: PayrollFormState, formData: FormData): Promise<PayrollFormState>`
- **Autorización**: Exclusivo `SUPER_ADMIN` y `ADMIN` (`HR` no posee privilegio de reapertura).
- **Entrada**: `periodId` (string), `reason` (string, min 20 chars), `confirmWord` ("REABRIR").
- **Validaciones**: `confirmWord === 'REABRIR'` y `reason.length >= 20`.
- **Comportamiento**:
  - Pasa el estado a `REOPENED`, desbloquea la edición, incrementa `reopenCount`.
  - Registra evento crítico en `AuditLog` con motivo detallado.

### 6.6 `exportBankFormat`
- **Firma**: `exportBankFormat(periodId: string, bank: 'BANRESERVAS' | 'BHD' | 'POPULAR'): Promise<{ filename: string; content: string; mimeType: string }>`
- **Autorización**: `requireManager()`.
- **Validación**: El periodo debe estar en estado `CLOSED`.
- **Comportamiento**: Filtra colaboradores con cuenta bancaria activa configurada, formatea cadenas de texto según especificación del banco y devuelve el payload para descarga inmediata.

---

## 7. Formatos de Exportación Bancaria Dominicana

Implementado en `src/lib/domain/bank-export.ts` de forma pura:

### 7.1 Banreservas (Prioridad 1 · Nómina Institucional)
- **Estructura TXT**:
  - **Cabecera**: RNC empresa (11 pos, alfanumérico), tipo de servicio (`NOM`), número de cuenta débito empresa (10 pos), fecha de efectividad (`YYYYMMDD`), moneda (`DOP`), secuencia de lote.
  - **Detalle de Crédito**:
    - Tipo de cuenta destino: `1` (Corriente) o `2` (Ahorros).
    - Cuenta destino del colaborador: 10 dígitos (ceros a la izquierda).
    - Cédula de identidad: 11 dígitos numéricos sin guiones.
    - Nombre del colaborador: 30 posiciones justificado a la izquierda.
    - Monto a acreditar: 12 dígitos (10 enteros + 2 decimales sin punto ni coma, ceros a la izquierda, ej. `000002500000` para RD$ 25,000.00).
  - **Registro de Control**: Total de registros procesados (6 dígitos) y suma total de importes netos acreditados (14 dígitos).

### 7.2 Banco BHD (Prioridad 2 · Multi-crédito Empresarial)
- **Estructura TXT**:
  - **Registro Header**: Identificador de cliente corporativo BHD, ID de lote, tipo de pago `NOMINA`, fecha de procesamiento `YYYYMMDD`.
  - **Registros de Detalle**:
    - Tipo documento beneficiario: `C` (Cédula).
    - Número de cédula: 11 caracteres sin guiones.
    - Nombre del beneficiario: 35 posiciones alfanuméricas.
    - Código banco destino: `01` para BHD o código ACH interbancario.
    - Número de cuenta crédito: 10 o 20 dígitos.
    - Monto: 13 posiciones con 2 decimales implícitos.
    - Referencia / Concepto: "PAGO NOMINA [PERIODO]".
  - **Trailer**: Contador de créditos y totalizador general.

### 7.3 Banco Popular Dominicano (Prioridad 3 · Pagos Masivos)
- **Estructura TXT**:
  - Formato delimitado o posicional oficial de Internet Banking Empresarial BPD:
  - Cuenta pagadora empresa, tipo de transacción `02` (Nómina Popular), cuenta beneficiario, moneda `DOP`, importe con 2 decimales sin separador, nombre de empleado y descripción de pago.

---

## 8. Seguridad y Confidencialidad

1. **Aislamiento Multi-tenant Estricto**: Toda lectura y mutación incorpora `companyId` obtenido de la sesión verificada con JWT (`session.companyId`). RLS en PostgreSQL se mantiene activo para bloquear la API pública de Supabase [Seguro].
2. **Confidencialidad Salarial y Restricción de Supervisor**:
   - `SUPERVISOR` no tiene acceso a ningún componente o acción salarial (`requireManager()` devuelve redirección a `/admin`) [Seguro].
   - En vistas operativas de asistencia y turnos, las tarifas y columnas de salario están estrictamente desvinculadas de la carga de datos [Seguro].
3. **Privacidad del Colaborador**:
   - La consulta de volantes en `/empleado/volantes/[id]` valida que el `employeeId` de la línea coincida exactamente con el `session.employeeId` del usuario autenticado [Seguro].
   - Se enmascaran los números de cuenta en pantalla (`****5678`), mostrándose completos únicamente dentro del archivo TXT bancario descargado por RRHH [Seguro].
4. **Auditoría Inmutable**:
   - La tabla `AuditLog` registra cada acción crítica: creación de periodo, guardado de novedades con justificación, cálculo masivo, cierre inmutable y reaperturas excepcionales con el ID del usuario y parámetros antes/después [Seguro].

---

## 9. Plan de Implementación Desglosado

### 9.1 Backend & DevOps (`backend-dev`)
- [ ] **B1: Migración Prisma**:
  - Actualizar `prisma/schema.prisma` agregando los enums `PayFrequency`, `IsrScheme`, `PayrollPeriodStatus`, `PayrollItemStatus`, `AdjustmentType`, `AdjustmentCategory`, `AdjustmentStatus`.
  - Extender `Company` y `Employee` con campos de banco, ISR y cargo.
  - Crear modelos `PayrollPeriod`, `PayrollItem` y `PayrollAdjustment` con índices compuestos.
  - Generar migración `prisma/migrations/20261016180000_nomina/migration.sql` y ejecutar `npx prisma generate` [Seguro].
- [ ] **B2: Motor de Dominio Puro Legal Dominicano**:
  - Crear `src/lib/domain/payroll-engine.ts`: funciones puras `calculateHourlyRate`, `calculateSurcharges`, `calculateTss`, `calculateIsr`, `calculateLateDeduction`, `calculateHolidayPay` y `evaluatePayrollItem`.
  - Crear suite de pruebas exhaustivas en `src/lib/domain/payroll-engine.test.ts` cubriendo casos reales validados frente a calculadoras del Ministerio de Trabajo, TSS y DGII [Seguro].
- [ ] **B3: Formateo de Lotes Bancarios**:
  - Crear `src/lib/domain/bank-export.ts` con generadores puros para Banreservas, Banco BHD y Banco Popular.
  - Implementar pruebas unitarias en `src/lib/domain/bank-export.test.ts` con fixtures y verificación de sumatorias de control [Seguro].
- [ ] **B4: Consultas de Pre-nómina y Lectura**:
  - Crear `src/lib/payroll/payroll-queries.ts` (`server-only`): `listPeriods`, `getPeriodDetail`, `getPayslipDetail`, `getEmployeePayslip`, `getPeriodAlerts`.
- [ ] **B5: Implementación de Bloqueo de Periodo**:
  - Implementar la función `assertPeriodOpen` en `src/lib/punch/period-lock.ts` utilizando `pg_advisory_xact_lock_shared` y consulta a `PayrollPeriod` en estado `CLOSED`.
  - Crear pruebas unitarias y de integración en `src/lib/punch/period-lock.test.ts` [Seguro].
- [ ] **B6: Server Actions de Nómina y Validaciones Zod**:
  - Crear `src/lib/payroll/payroll-validation.ts` con esquemas Zod para creación de periodo, justificación de novedades (≥ 5 caracteres) y reapertura (≥ 20 caracteres + "REABRIR").
  - Crear `src/app/admin/nomina/actions.ts`: `createPeriod`, `calculatePayroll`, `saveAdjustment`, `closePeriod`, `reopenPeriod`, `exportBankFormat`.
  - Integrar registro en `AuditLog` en cada acción modificadora [Seguro].

### 9.2 Frontend UI & Mobile-First (`frontend-dev`)
- [ ] **F1: Activación del Módulo en Navegación**:
  - Modificar `src/lib/admin/modules.ts`: cambiar `/admin/nomina` a `status: "live"`.
- [ ] **F2: Dashboard de Nómina (`/admin/nomina`)**:
  - Implementar `src/app/admin/nomina/page.tsx`: PageHeader, aviso de configuración de empresa, KPIs financieros, lista de periodos (tarjetas en móvil < 640px, tabla en escritorio ≥ 640px), empty state y skeleton loader.
  - Integrar diálogo D1 ("Nuevo Periodo de Nómina") con selector de frecuencia y rango de fechas.
- [ ] **F3: Sábana de Pre-nómina Detallada (`/admin/nomina/[id]`)**:
  - Implementar cabecera con breadcrumbs, badge de estado, bloque de alertas preventivas (marcajes pendientes y novedades por validar) y resumen de métricas del periodo.
  - Vista adaptativa: tarjetas de colaborador para móvil (< 640px) y tabla densa con scroll horizontal interno (`overflow-x-auto`) para escritorio (≥ 640px). Todas las cifras en `tabular-nums`.
- [ ] **F4: Diálogo de Validación de Novedades (D2)**:
  - Crear diálogo modal/hoja inferior con pestañas: Tardanzas (cálculo minuto a minuto y selector aplicar/condonar con motivo), Feriados (autorización 100% Art. 205) y Otras Novedades (bonos/préstamos).
- [ ] **F5: Diálogos de Cierre (D3), Exportación (D4) y Reapertura (D5)**:
  - D3: Diálogo con checkbox explícito de bloqueo y resumen de montos a pagar.
  - D4: Diálogo con botones de descarga ordenados por prioridad (Banreservas -> BHD -> Popular -> TSS -> Excel).
  - D5: Diálogo de doble confirmación ("REABRIR" + justificación ≥ 20 chars) exclusivo para administradores.
- [ ] **F6: Volante de Pago Administrativo y Móvil (P3 y P4)**:
  - Crear página administrativa `/admin/nomina/[id]/volante/[empId]`.
  - Crear portal móvil de empleado `/empleado/volantes/[id]`.
  - Desglose línea por línea de haberes y deducciones de ley, caja destacada de neto a pagar y aportes patronales informativos.
  - Incorporar reglas `@media print` para impresión limpia en PDF sin barras de navegación ni fondos innecesarios.
- [ ] **F7: Cumplimiento de Accesibilidad WCAG 2.1 AA**:
  - Verificar contraste de colores en temas claro/oscuro (mínimo 4.5:1 en textos, 3:1 en bordes interactivos).
  - Asegurar áreas táctiles mínimas de 44 × 44 px en móviles y foco visible con `--ring` de 2 px.

### 9.3 QA & Documentación (`qa-engineer`)
- [ ] **Q1: Suite de Validación de Cálculos Dominicanos**:
  - Probar escenarios límite de horas extras (exactamente 44 h, 52 h, 68 h, 75 h semanales).
  - Validar cálculo de salario diario con divisor legal 23.83 y horas diurnas de 8 horas (divisor 190.64).
  - Verificar deducción de tardanza exacta minuto a minuto sin redondeos punitivos (Arts. 185 y 201).
  - Validar topes cotizables de TSS (AFP 20 salarios mínimos, SFS 10 salarios mínimos) e ISR según escala anual DGII 2026.
- [ ] **Q2: Pruebas de Inmutabilidad y Bloqueo**:
  - Intentar aprobar o rechazar marcajes comprendidos dentro de un periodo cerrado y comprobar que se rechazan con `PERIOD_CLOSED`.
  - Validar que un periodo cerrado no permita edición de líneas ni inclusión de novedades manuales.
- [ ] **Q3: Pruebas de Confidencialidad y Permisos**:
  - Verificar que un usuario con rol `SUPERVISOR` sea redirigido al intentar ingresar a `/admin/nomina`.
  - Verificar que un `EMPLOYEE` solo pueda consultar sus propios volantes y reciba error 403/404 al intentar visualizar el de otro colaborador.
- [ ] **Q4: Pruebas de Formatos Bancarios**:
  - Validar estructura de campos, longitud de registros y sumas de control en los archivos TXT de Banreservas, Banco BHD y Banco Popular.
- [ ] **Q5: Actualización del README y Documentación**:
  - Actualizar tabla "Estructura" y lista "Estado" en `README.md`.
  - Documentar las funciones de dominio en `docs/`.

---

## 10. Riesgos y Consecuencias

### 10.1 Consecuencias Positivas
- Reducción del tiempo de cálculo y liquidación de nómina de horas a menos de 5 minutos por periodo [Seguro].
- Eliminación de multas fiscales (DGII) y contingencias laborales (MT) por retenciones inexactas o deducciones ilegales de asistencia [Seguro].
- Inmutabilidad jurídica post-cierre que previene fraude o alteraciones retroactivas de horas trabajadas [Seguro].
- Transparencia salarial para el colaborador, reduciendo consultas y reclamos a Recursos Humanos gracias a volantes explicados minuto a minuto [Seguro].

### 10.2 Consecuencias Negativas y Mitigaciones
- **Riesgo 1**: Marcajes pendientes de aprobación excluidos involuntariamente del pago al cerrar el periodo.  
  *Mitigación*: Banner de alerta preventiva destacado en la sábana de nómina y advertencia de comprobación obligatoria en el diálogo de cierre D3 [Seguro].
- **Riesgo 2**: Rendimiento en el cálculo de periodos con cientos de empleados y miles de marcajes.  
  *Mitigación*: Consultas con índices compuestos en `[companyId, occurredAt]` y procesamiento de cálculos puros en memoria en un solo pase $O(N)$ [Seguro].
- **Riesgo 3**: Discrepancias de centavos por redondeo en retenciones escalonadas de ISR y TSS.  
  *Mitigación*: Uso sistemático de la función de redondeo bancario estandarizado `r2` (`Math.round(n * 100) / 100`) y almacenamiento en base de datos con tipos `Decimal(12, 2)` de PostgreSQL [Seguro].

---

ADR listo para aprobación del dueño.
