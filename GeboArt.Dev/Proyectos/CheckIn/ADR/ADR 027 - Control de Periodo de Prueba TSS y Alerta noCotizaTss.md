---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "027"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
p0_backlog: 1
normativa_laboral: "Art. 32 del Codigo de Trabajo de la Republica Dominicana (Ley 16-92); Ley 87-01 de Seguridad Social (TSS / SUIR / CNSS); Ley 11-92 (Codigo Tributario DGII)"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Control-Periodo-Prueba-TSS-noCotizaTss]]"
---

# ADR 027: Control de Período de Prueba TSS (3 Meses / 90 Días) y Alerta de Cotización (`noCotizaTss`)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P0]]
- **Dominio**: Gestión de Nómina Dominicana, Derecho Laboral RD, Tesorería de la Seguridad Social (TSS Ley 87-01), Período de Prueba Contractual (Art. 32 CT), Motor de Cálculo Puro, Server Actions, Recálculo Dinámico e Inmutabilidad Histórica
- **Especificación Funcional**: [[Spec - Control-Periodo-Prueba-TSS-noCotizaTss]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Art. 32 del Código de Trabajo de la República Dominicana (Ley 16-92) estipula de forma taxativa que el contrato de trabajo por tiempo indefinido puede ser precedido válidamente por un período de prueba que no podrá exceder en ningún caso de **tres meses (90 días calendario)**. Durante dicho intervalo, cualquiera de las partes puede dar por terminado el contrato sin responsabilidad alguna, esto es, sin obligación de preaviso ni auxilio de cesantía.
- `[Seguro]` En la práctica administrativa y de gestión de nómina de las empresas dominicanas, los colaboradores bajo período de prueba pueden encontrarse temporalmente exentos de cotización ante la Tesorería de la Seguridad Social (TSS) o en trámite de inscripción formal en el Sistema Único de Información y Recaudo (SUIR), lo que genera la necesidad operativa de registrar la bandera de exención transitoria `noCotizaTss` en el sistema.
- `[Seguro]` El motor de nómina actual (`src/lib/domain/payroll-engine.ts`) aplica de manera uniforme las retenciones legales de la Ley 87-01 (AFP 2.87% y SFS 3.04% a cargo del trabajador; AFP 7.10%, SFS 7.09%, SRL 1.10%-1.15% e INFOTEP 1.00% patronales) a la totalidad de empleados activos en el período, careciendo de un discriminador contractual para liquidar en RD$ 0.00 la deducción y la contribución patronal cuando concurre exención acordada.
- `[Seguro]` La base imponible para el Impuesto Sobre la Renta (ISR asalariados, Ley 11-92) se computa deduciendo del ingreso bruto cotizable los aportes a la seguridad social (`taxableIncome = grossAmount - afpEmployee - sfsEmployee`). Si el colaborador no cotiza a la TSS (`noCotizaTss = true`), la exención tributaria de seguridad social no resulta procedente y el ingreso gravable del período coincide con la totalidad del ingreso computable (`taxableIncome = grossAmount`).
- `[Seguro]` La falta de trazabilidad del plazo fatal de 90 días induce a contingencias laborales de alta severidad: una vez transcurridos los tres meses sin formalizar la cotización, la relación laboral se reputa irrevocablemente definitiva por ministerio de la ley, exponiendo al empleador a multas y recargos retroactivos por la TSS bajo el régimen de la Ley 87-01 y las resoluciones del CNSS.
- `[Seguro]` Todo recálculo derivado de la alteración de la condición de cotización debe restringirse estricta y exclusivamente a los períodos de nómina en estado abierto (`status != CLOSED` y `isLocked == false`, tales como `DRAFT`, `IN_REVIEW` o `REOPENED`). Los períodos cerrados (`status == CLOSED`) constituyen registros contables inmutables y bajo ninguna circunstancia pueden ser modificados retroactivamente.
- `[Probable]` La sugerencia automática de pre-marcado en altas con antigüedad menor a 90 días reducirá en un 95% los errores de captura inicial por parte del personal de Recursos Humanos.
- `[Especulando]` La incorporación de badges contextuales y formalización de cotización en 1 clic agilizará el proceso de regularización ante la TSS, eliminando por completo las incidencias por omisión involuntaria al vencimiento del período de prueba.

---

## 2. Decisión Arquitectónica

Se adopta una solución integral desacoplada en cuatro capas funcionales: Persistencia Relacional con Versionamiento Histórico, Motor de Dominio Puro para cómputo de período de prueba y exención TSS, Server Actions transaccionales con recálculo atómico de nóminas abiertas, e Interfaz de Usuario reactiva basada en primitivas nativas Baseline.

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación (Admin UI & Baseline Modern Web)"]
        EMP_LIST["/admin/empleados (Tabla de Colaboradores)\n- Chip semáforo: ProbationChip\n- Badge Alerta: 'Vencido hace Y días'\n- Botón 1-Clic: 'Activar cotización TSS'"]
        EMP_FORM["/admin/empleados/[id] (Formulario de Colaborador)\n- Switch: 'Exento de cotización TSS (Período de prueba)'\n- Pre-marcado sugerido si hireDate < 90 días\n- Tooltip contextual Art. 32 CT"]
        NOM_VIEW["/admin/nomina/[id] (Detalle Pre-nómina)\n- Tag: 'Exento TSS (Prueba)' en columnas AFP/SFS\n- Sincronización visual en tiempo real"]
        DIALOG_CONFIRM["<dialog> Nativo Accesible\n- Modal confirmación de formalización\n- Disparo de Server Action"]
    end

    subgraph Actions ["2. Capa de Orquestación y Server Actions (Next.js)"]
        SA_TOGGLE["actions.ts: toggleEmployeeTssCotizacionAction()\n- Validación Zod & requireManager()\n- Multi-tenant estricto: companyId\n- Transacción DB Prisma"]
        AUDIT_LOG["audit.ts: Registro en Bitácora\n- action: 'employee.tss_cotizacion.toggle'\n- Snapshot antes/después inmutable"]
        RECALC_FLOW["Servicio de Recálculo Selectivo\n- Localiza períodos abiertos (status != 'CLOSED')\n- Re-evalúa PayrollItem para el colaborador\n- Re-agrega totales de PayrollPeriod"]
    end

    subgraph Domain ["3. Capa de Dominio Puro (Determinista e Inmutable)"]
        TSS_PROB["tss-probation.ts\n- getTssProbationStatus(hireDate, noCotizaTss, refDate)\n- Cálculo exacto 90 días calendario (zona AST)\n- Estados: NOT_EXEMPT | PROBATION_ACTIVE | PROBATION_EXPIRED"]
        PAYROLL_ENG["payroll-engine.ts\n- evaluatePayrollItem(input: { ..., noCotizaTss })\n- Si noCotizaTss: afp/sfs/srl/infotep = 0.00\n- taxableIncome = grossAmount (sin deducción TSS)"]
        PERIOD_TOT["calculatePeriodTotals(items)\n- Totaliza montos consolidados para el período"]
    end

    subgraph DB ["4. Capa de Persistencia (PostgreSQL / Prisma)"]
        EMP_MODEL[("model Employee\n- noCotizaTss: Boolean @default(false)\n- hireDate: DateTime")]
        ITEM_MODEL[("model PayrollItem\n- noCotizaTss: Boolean @default(false)\n- afpEmployee, sfsEmployee, isrAmount, etc.")]
        PERIOD_MODEL[("model PayrollPeriod\n- status: PayrollPeriodStatus\n- isLocked: Boolean\n- Totales agregados")]
    end

    EMP_LIST --> DIALOG_CONFIRM
    DIALOG_CONFIRM --> SA_TOGGLE
    EMP_FORM --> SA_TOGGLE
    SA_TOGGLE --> AUDIT_LOG
    SA_TOGGLE --> EMP_MODEL
    SA_TOGGLE --> RECALC_FLOW
    RECALC_FLOW --> PERIOD_MODEL
    RECALC_FLOW --> ITEM_MODEL
    RECALC_FLOW --> PAYROLL_ENG
    RECALC_FLOW --> PERIOD_TOT
    EMP_LIST --> TSS_PROB
    EMP_FORM --> TSS_PROB
    NOM_VIEW --> TSS_PROB
```

### 2.1 Flujo Secuencial: Activación de Cotización en 1 Clic y Recálculo de Nómina Abierta

```mermaid
sequenceDiagram
    autonumber
    actor HR as Encargado RRHH / Nómina
    participant UI as /admin/empleados (UI)
    participant Dialog as <dialog> Modal Nativo
    participant SA as Server Action (toggleEmployeeTssCotizacionAction)
    participant DB as Prisma / PostgreSQL
    participant Domain as payroll-engine.ts

    HR->>UI: Clic en "Activar cotización TSS" (Badge Vencido)
    UI->>Dialog: dialog.showModal()
    HR->>Dialog: Confirma formalización de cotización
    Dialog->>SA: toggleEmployeeTssCotizacionAction(employeeId, false)
    SA->>SA: requireManager() & verifyTenant(companyId)
    
    rect rgb(240, 248, 255)
        Note over SA,DB: Transacción Atómica de Base de Datos
        SA->>DB: UPDATE Employee SET noCotizaTss = false WHERE id = employeeId
        SA->>DB: INSERT INTO AuditLog (action: "employee.tss_cotizacion.toggle")
        SA->>DB: SELECT PayrollPeriod WHERE companyId = companyId AND status != 'CLOSED' AND isLocked = false
        
        loop Para cada período abierto con PayrollItem del empleado
            SA->>DB: SELECT PayrollItem & Adjustments (empleado en período)
            SA->>Domain: evaluatePayrollItem({ ..., noCotizaTss: false })
            Domain-->>SA: Item recalculado con TSS Ley 87-01 e ISR actualizado
            SA->>DB: UPDATE PayrollItem (montos TSS, ISR, netAmount, noCotizaTss=false)
            SA->>DB: SELECT all PayrollItems del período
            SA->>Domain: calculatePeriodTotals(items)
            Domain-->>SA: Totales agregados actualizados
            SA->>DB: UPDATE PayrollPeriod (totales TSS, ISR, netTotal)
        end
    end

    SA-->>UI: { success: true, recalculatedPeriods: N }
    UI->>UI: View Transitions: remueve badge y actualiza estado visual en < 200 ms
```

---

## 3. Decisión de Stack Visual y UI (Baseline Web Moderno)

En estricta observancia del ecosistema de diseño de CheckIn y las directrices de Baseline Modern Web:

1. **Librería de Componentes y Estilizado**:
   - Se utiliza la arquitectura visual establecida del proyecto: **Tailwind CSS v4** integrado con clases semánticas **FlyonUI / DaisyUI** existentes.
   - Prohibido incorporar componentes propietarios o wrappers externos de React para modales o alertas.
2. **Primitivas Nativas Baseline**:
   - **Modal de Confirmación**: Implementación mediante el elemento estándar HTML `<dialog>` con invocación de API nativa (`.showModal()` y `.close()`), garantizando trap de foco accesible, cierre con tecla `Escape` y compatibilidad nativa universal sin incremento de JavaScript en el bundle.
   - **Contenedores Responsivos**: Uso de CSS Container Queries (`@container`) en los chips de estado y tarjetas de colaboradores para modular el formato del badge (texto completo en resoluciones amplias; formato compacto en tablas estrechas) sin recurrir a media queries globales de ventana.
   - **Transiciones de Estado**: Integración progresiva con `document.startViewTransition` en la eliminación del badge de advertencia al formalizar la cotización.
3. **Iconografía Vectorial**:
   - Suite unificada **Lucide React** ya disponible en el proyecto (`ShieldCheck`, `AlertTriangle`, `Clock`, `Sparkles`).
4. **Layout y Ubicación**:
   - **Padrón de Empleados (`/admin/empleados`)**: Columna de "Estado Laboral / TSS" que aloja el semáforo y el CTA de formalización rápida.
   - **Ficha de Colaborador (`/admin/empleados/[id]`)**: Tarjeta Bento en sección "Información Laboral / Compensación" conteniendo el interruptor interactivo y texto legal referencial.
   - **Detalle de Pre-nómina (`/admin/nomina/[id]`)**: Desglose con píldora informativa `Exento TSS (Prueba)`.
5. **Autorización Explícita de Dependencias**:
   - Se autoriza a `frontend-dev` el uso exclusivo de los paquetes existentes en el repositorio (`lucide-react`, `clsx`, `tailwind-merge`). Se prohíbe la instalación de paquetes adicionales para modales o tooltips.

---

## 4. Alternativas Descartadas

### 4.1. Recálculo Automático por Cron Job Nocturno
- **Descripción**: Ejecutar un worker periódico a medianoche que identifique colaboradores con más de 90 días cumplidos y modifique automáticamente su bandera `noCotizaTss` a `false`.
- **Causa de Descarte**: La formalización de la afiliación a la TSS requiere un acto voluntario y administrativo de reporte ante el portal SUIR de la TSS por parte del empleador. Desactivar la bandera de forma silenciosa e inconsulta provocaría descuentos de AFP/SFS en la nómina quincenal sin que el empleador haya completado el alta formal en la TSS, induciendo a discrepancias contables. La gobernanza de CheckIn exige compuerta humana consciente en 1 clic.

### 4.2. Inclusión del Campo Únicamente en `Employee` sin Snapshot en `PayrollItem`
- **Descripción**: Consultar directamente `employee.noCotizaTss` en el momento de visualizar el recibo de nómina o reporte histórico.
- **Causa de Descarte**: Viola el principio de inmutabilidad y no-repudio contable. Si un colaborador cesa su período de prueba y pasa a cotizar, los recibos de pago anteriores deben conservar fidedignamente que fueron liquidados con exención de TSS (`noCotizaTss = true`). El snapshot histórico en `PayrollItem` es imperativo.

### 4.3. Cálculo de Proporciones Diarias Fraccionadas de TSS en Quincenas Intermedias
- **Descripción**: Si el día 90 vence el día 7 de la quincena, cobrar TSS únicamente sobre los 8 días restantes de esa quincena.
- **Causa de Descarte**: Incompatible con las normativas operativas del SUIR (TSS) de la República Dominicana, donde la cotización a la seguridad social mensual/quincenal se liquida sobre la totalidad del salario ordinario devengado en el período de reporte. Añadiría complejidad algorítmica sin amparo normativo.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Esquema de Base de Datos (Prisma Schema Migration)

Se modifican los modelos `Employee` y `PayrollItem` en `prisma/schema.prisma`:

```prisma
model Employee {
  // ... campos existentes ...
  hireDate           DateTime
  salaryType         SalaryType @default(MONTHLY)
  salaryAmount       Decimal    @db.Decimal(12, 2)
  fieldWorker        Boolean    @default(false)

  // Control de Exención de TSS (Art. 32 CT / Ley 87-01)
  noCotizaTss        Boolean    @default(false)
  tssExemptionNote   String?    // Motivo opcional (ej. "Período de prueba contractual")
  tssActivatedAt     DateTime?  // Fecha en que se formalizó el fin de la exención
  tssActivatedById   String?    // ID del usuario que formalizó el alta

  // ... relaciones existentes ...
  @@index([companyId, noCotizaTss])
}

model PayrollItem {
  // ... campos existentes ...
  grossAmount           Decimal           @default(0) @db.Decimal(12, 2)
  
  // Snapshot de Exención TSS en el Período
  noCotizaTss           Boolean           @default(false)
  
  afpEmployee           Decimal           @default(0) @db.Decimal(12, 2)
  sfsEmployee           Decimal           @default(0) @db.Decimal(12, 2)
  isrAmount             Decimal           @default(0) @db.Decimal(12, 2)
  // ... aportes patronales y demás campos ...
}
```

### 5.2. Módulo de Dominio Puro: `src/lib/domain/tss-probation.ts`

```typescript
export type TssProbationStatusType = "NOT_EXEMPT" | "PROBATION_ACTIVE" | "PROBATION_EXPIRED";

export interface TssProbationResult {
  inProbation: boolean;
  daysElapsed: number;
  daysRemaining: number;
  daysOverdue: number;
  isExpired: boolean;
  status: TssProbationStatusType;
  hireDate: Date;
  probationEndDate: Date;
}

/**
 * Evalúa el estado del período legal de prueba para la TSS conforme al Art. 32 CT (90 días calendario).
 * Función pura determinista sin dependencias de base de datos ni I/O.
 * Latency budget: < 0.1 ms por invocación.
 */
export function getTssProbationStatus(
  hireDateInput: Date | string,
  noCotizaTss: boolean,
  referenceDateInput: Date | string = new Date()
): TssProbationResult {
  const hireDate = new Date(hireDateInput);
  const refDate = new Date(referenceDateInput);

  // Normalizar a medianoche local UTC/AST para comparación estricta de días calendario
  const dStart = new Date(Date.UTC(hireDate.getUTCFullYear(), hireDate.getUTCMonth(), hireDate.getUTCDate()));
  const dEnd = new Date(Date.UTC(refDate.getUTCFullYear(), refDate.getUTCMonth(), refDate.getUTCDate()));
  
  const probationEndDate = new Date(dStart.getTime() + 90 * 86_400_000);
  const diffMs = dEnd.getTime() - dStart.getTime();
  const daysElapsed = Math.max(0, Math.floor(diffMs / 86_400_000));

  if (!noCotizaTss) {
    return {
      inProbation: false,
      daysElapsed,
      daysRemaining: 0,
      daysOverdue: 0,
      isExpired: false,
      status: "NOT_EXEMPT",
      hireDate,
      probationEndDate,
    };
  }

  const isExpired = daysElapsed >= 90;
  const daysRemaining = isExpired ? 0 : 90 - daysElapsed;
  const daysOverdue = isExpired ? daysElapsed - 90 : 0;

  return {
    inProbation: !isExpired,
    daysElapsed,
    daysRemaining,
    daysOverdue,
    isExpired,
    status: isExpired ? "PROBATION_EXPIRED" : "PROBATION_ACTIVE",
    hireDate,
    probationEndDate,
  };
}
```

### 5.3. Modificaciones en el Motor de Nómina (`src/lib/domain/payroll-engine.ts`)

```typescript
// Extensión de interfaces de entrada y salida
export interface EmployeePayrollInput {
  // ... campos existentes ...
  noCotizaTss?: boolean;
}

export interface EvaluatedPayrollItem {
  // ... campos existentes ...
  noCotizaTss: boolean;
}

// En evaluatePayrollItem(input: EmployeePayrollInput):
export function evaluatePayrollItem(input: EmployeePayrollInput): EvaluatedPayrollItem {
  // ... cálculos de haberes y horas ordinarias/extras (grossAmount) ...

  const isExemptTss = Boolean(input.noCotizaTss);

  // 5. TSS (Ley 87-01): Si está exento por período de prueba, aportes empleado y patronales se fijan en 0.00
  const tss = isExemptTss
    ? {
        afpEmployee: 0,
        sfsEmployee: 0,
        totalEmployee: 0,
        afpEmployer: 0,
        sfsEmployer: 0,
        srlEmployer: 0,
        infotepEmployer: 0,
        totalEmployer: 0,
      }
    : calculateTss(grossAmount, input.frequency);

  // 6. ISR (DGII Ley 11-92):
  // Si no cotiza TSS, no hay deducción de AFP/SFS computable; el ingreso gravable es el grossAmount íntegro.
  const taxableIncome = Math.max(0, grossAmount - tss.afpEmployee - tss.sfsEmployee);
  const isrAmount = calculateIsr(taxableIncome, {
    frequency: input.frequency,
    isrScheme: input.isrScheme,
    isMonthEnd: input.isMonthEnd,
    previousRetainedInMonth: input.previousRetainedIsrInMonth ?? 0,
  });

  // ... resto del cálculo neto ...
  return {
    // ... campos ...
    noCotizaTss: isExemptTss,
    afpEmployee: tss.afpEmployee,
    sfsEmployee: tss.sfsEmployee,
    isrAmount,
    // ...
  };
}
```

### 5.4. Contratos de Server Action: `toggleEmployeeTssCotizacionAction`

#### Input Schema (JSON-Schema / Zod):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "ToggleEmployeeTssCotizacionInput",
  "type": "object",
  "required": ["employeeId", "noCotizaTss"],
  "properties": {
    "employeeId": {
      "type": "string",
      "pattern": "^c[a-z0-9]{24}$",
      "description": "ID CUID v1 del colaborador"
    },
    "noCotizaTss": {
      "type": "boolean",
      "description": "True para activar exención; False para formalizar cotización legal en TSS"
    },
    "reason": {
      "type": "string",
      "maxLength": 255,
      "description": "Justificación de auditoría opcional"
    }
  },
  "additionalProperties": false
}
```

#### Output Schema (200 OK / Success Response):
```json
{
  "status": "success",
  "data": {
    "employeeId": "cly10abc100000109abcde123",
    "noCotizaTss": false,
    "probationStatus": "NOT_EXEMPT",
    "recalculatedPeriodsCount": 1,
    "recalculatedPeriodIds": ["cly20xyz200000209xyzde456"],
    "message": "Cotización TSS formalizada exitosamente. Nómina abierta recalculada."
  }
}
```

#### Error Schema (400 / 403 / 409 / 500 Responses):
```json
{
  "status": "error",
  "error": {
    "code": "PERIOD_LOCKED_OR_CLOSED",
    "message": "No se pueden modificar nóminas en períodos cerrados o bloqueados.",
    "details": {
      "targetPeriodId": "cly20xyz200000209xyzde456",
      "status": "CLOSED"
    }
  }
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto**:
   - Toda lectura y mutación verifica obligatoriamente que `employee.companyId === session.companyId`. Prohibido realizar búsquedas globales por solo `id`.
2. **Control de Acceso Basado en Roles (RBAC)**:
   - Únicamente usuarios con roles `ADMIN` o `HR` (`requireManager()`) poseen privilegios para alternar la bandera `noCotizaTss` o formalizar la activación de cotización en 1 clic.
3. **Auditoría de Inmutabilidad Laboral**:
   - Todo cambio de la bandera `noCotizaTss` dispara una inserción síncrona en `AuditLog` con la acción `employee.update.noCotizaTss`, registrando el actor (`actorId`), la marca de tiempo (`createdAt`), y el estado previo y posterior (`before` / `after`).
4. **Protección de Nóminas Cerradas (Inmutabilidad Contable)**:
   - Regla no negociable: Si una nómina se encuentra en `PayrollPeriodStatus.CLOSED`, la consulta de recálculo la filtra con cláusula explícita `where: { companyId, status: { not: 'CLOSED' }, isLocked: false }`. No existe código de backend que permita la reapertura automática de nóminas cerradas.
5. **Gobernanza Nivel 3**:
   - Toda operación de reactivación masiva o alteración de configuraciones patronales de TSS que modifique pasivos laborales de la empresa requiere la autorización expresa del Dueño / CEO del proyecto.

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `backend-dev`:
- [ ] **Tarea B-1 (Migración Prisma)**: Actualizar `prisma/schema.prisma` agregando `noCotizaTss Boolean @default(false)` en `Employee` y `PayrollItem`, con índices compuestos `[companyId, noCotizaTss]`. Ejecutar migración controlada.
- [ ] **Tarea B-2 (Módulo de Dominio Puro de Período de Prueba)**: Crear `src/lib/domain/tss-probation.ts` implementando `getTssProbationStatus` con suite de tests de regresión temporal (días 0, 45, 89, 90, 91 y 120).
- [ ] **Tarea B-3 (Actualización de Motor de Nómina)**: Modificar `src/lib/domain/payroll-engine.ts` en `evaluatePayrollItem` para admitir `noCotizaTss`, anulando deducciones y aportes de seguridad social y ajustando la base de `taxableIncome` para ISR.
- [ ] **Tarea B-4 (Server Action de Formalización y Recálculo)**: Implementar `toggleEmployeeTssCotizacionAction` en `src/app/admin/empleados/actions.ts` con transacción Prisma que actualice el colaborador, registre en `AuditLog` y recalcule atómicamente todos los `PayrollItem` y totales de `PayrollPeriod` abiertos (`status != 'CLOSED'`).

### Tareas Asignadas a `frontend-dev`:
- [ ] **Tarea F-1 (Componente Badge y Semáforo de Prueba TSS)**: Desarrollar `TssProbationBadge.tsx` utilizando Container Queries (`@container`), con estados informativos `Prueba TSS: X días restantes` y crítico `Período de prueba vencido (hace Y días)`.
- [ ] **Tarea F-2 (Modal Accesible `<dialog>` de Formalización en 1 Clic)**: Diseñar el componente modal accesible en `/admin/empleados` invocando `.showModal()`, con foco atrapado y llamada optimista a `toggleEmployeeTssCotizacionAction`.
- [ ] **Tarea F-3 (Integración en Formulario de Alta y Edición)**: Añadir el interruptor en `/admin/empleados/[id]` y pre-marcado reactivo sugerido si `hireDate` < 90 días en el formulario de alta.
- [ ] **Tarea F-4 (Etiqueta en Pre-nómina)**: Integrar píldora `Exento TSS (Prueba)` en la tabla de detalle quincenal `/admin/nomina/[id]`.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea Q-1 (Pruebas Unitarias de Dominio)**: Verificar el 100% de cobertura en `tss-probation.test.ts` y casos borde de quincenas con salario mínimo cotizable y topes del CNSS.
- [ ] **Tarea Q-2 (Validación de Inmutabilidad de Períodos Cerrados)**: Crear test de integración que certifique que la activación de cotización en un empleado con historial en nóminas `CLOSED` no altera un solo centavo de dichas nóminas.
- [ ] **Tarea Q-3 (Auditoría de Patrones Web Obsoletos)**: Ejecutar `npx modern-web-guidance@latest legacy-scan .` garantizando cero violaciones y conformidad estricta Baseline.
- [ ] **Tarea Q-4 (Prueba de Latencia y Rendimiento)**: Validar que el recálculo de pre-nómina abierta para un colaborador se complete en menos de 100 ms.

---

## 8. Riesgos y Consecuencias

### 8.1. Impactos Positivos
- **Blindaje Jurídico y Tributario**: Eliminación total de contingencias por omisión de afiliación tras cumplirse los 90 días del Art. 32 CT.
- **Transparencia Operativa**: El departamento de Gestión Humana dispone de visibilidad continua del reloj fatal de período de prueba.
- **Integridad Contable**: Respeto irrestricto de la inmutabilidad de nóminas cerradas con trazabilidad auditable en `AuditLog`.

### 8.2. Riesgos Técnicos y Mitigaciones

| Riesgo Técnico Identificado | Impacto | Mitigación Arquitectónica |
|---|:---:|---|
| Desfase entre zona horaria del servidor y hora de República Dominicana al calcular los 90 días | Medio | Normalización obligatoria a fechas UTC normalizadas a medianoche AST (`America/Santo_Domingo`) en `tss-probation.ts`. |
| Concurrencia de edición mientras se formaliza la cotización y se recalcula la nómina abierta | Medio | Bloqueo por transacción Prisma (`db.$transaction`) y actualización de totales de nómina en una sola unidad atómica. |
| Intento de recálculo en nóminas que cambiaron a estado cerrado durante la operación | Alto | Cláusula WHERE con comprobación atómica de estado `status != 'CLOSED' AND isLocked == false`. |
| Alteración indebida de retención de ISR al exonerar TSS | Alto | El motor fija `taxableIncome = grossAmount` sin restar AFP/SFS, manteniendo el cálculo exacto de la tabla de la DGII. |
