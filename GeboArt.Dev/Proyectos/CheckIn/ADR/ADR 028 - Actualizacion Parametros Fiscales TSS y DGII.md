---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "028"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
normativa_laboral: "Resolucion 01-2025 CNSS / TSS; Ley 87-01 de Seguridad Social (TSS / SUIR / CNSS); Ley 11-92 (Codigo Tributario DGII); Ley 16-92 (Codigo de Trabajo RD)"
referencia: "[[CheckIn]]"
---

# ADR 028: Actualización y Certificación de Parámetros Fiscales Oficiales de la Seguridad Social (TSS Ley 87-01 / Resolución 01-2025) e Impuesto Sobre la Renta (DGII Ley 11-92)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P0]]
- **Dominio**: Motor Fiscal y de Seguridad Social RD, Ley 87-01, Resolución 01-2025 TSS/CNSS, Escala Salarial DGII Ley 11-92, Topes Cotizables (AFP, SFS, SRL, INFOTEP), Funciones Puras Deterministas in-memory
- **Referencia Normativa**: Resolución CNSS/TSS 01-2025, Art. 192 y 193 Ley 87-01, Ley 11-92 Art. 296

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El motor de liquidación de nómina de CheckIn contiene actualmente un valor provisional no certificado en el módulo de reglas dominicanas (`src/lib/domain/rd-rules.ts`), con un salario mínimo cotizable provisional fijado en `minCotizable: 25_000`, catalogado expresamente como placeholder pendiente de ratificación.
- `[Seguro]` La **Resolución 01-2025 de la Tesorería de la Seguridad Social (TSS)** y el Consejo Nacional de Seguridad Social (CNSS) certificó de forma vinculante que el Salario Mínimo Nacional de Referencia para el Sistema Dominicano de Seguridad Social es de **RD$ 23,223.00**.
- `[Seguro]` La estructura legal de topes cotizables mensuales bajo la Ley 87-01 y las normativas del CNSS se desglosa estrictamente como sigue:
  - **AFP (Fondo de Pensiones)**: Tope de 20 salarios mínimos nacionales = **RD$ 464,460.00** mensual (RD$ 232,230.00 quincenal). Aporte trabajador: 2.87%; aporte empleador: 7.10%.
  - **SFS (Seguro Familiar de Salud)**: Tope de 10 salarios mínimos nacionales = **RD$ 232,230.00** mensual (RD$ 116,115.00 quincenal). Aporte trabajador: 3.04%; aporte empleador: 7.09%.
  - **SRL (Seguro de Riesgos Laborales)**: Tope de 4 salarios mínimos nacionales = **RD$ 92,892.00** mensual (RD$ 46,446.00 quincenal). Aporte empleador promedio base: 1.10% (exclusivo del empleador; el colaborador no cotiza SRL).
  - **INFOTEP**: Aporte patronal del 1.00% sobre la masa salarial bruta computable, sin tope legal.
- `[Seguro]` La implementación anterior en `src/lib/domain/payroll-engine.ts` computaba erróneamente el tope de SRL como `(t.minCotizable * (t.afpCapMultiple * 2)) / divisor`, asumiendo 40 salarios mínimos (RD$ 1,000,000.00), lo cual excedía en un factor de 10 el límite legal vigente (4 salarios mínimos), sobrestimando el gasto patronal en salarios de mandos medios y directivos.
- `[Seguro]` La escala del Impuesto Sobre la Renta (ISR asalariados, Ley 11-92 Art. 296) permanece legalmente indexada en los tramos ratificados por la Dirección General de Impuestos Internos (DGII), congelados por ley de presupuesto:
  - **Tramo 1 (Exento)**: Rentas anuales hasta RD$ 416,220.00 (RD$ 34,685.00 mensual). Tasa: 0.0%.
  - **Tramo 2**: Desde RD$ 416,220.01 hasta RD$ 624,329.00. Cuota fija: RD$ 0.00 + 15% sobre el excedente de RD$ 416,220.01.
  - **Tramo 3**: Desde RD$ 624,329.01 hasta RD$ 867,123.00. Cuota fija: RD$ 31,216.00 + 20% sobre el excedente de RD$ 624,329.01.
  - **Tramo 4**: Desde RD$ 867,123.01 en adelante. Cuota fija: RD$ 79,776.00 + 25% sobre el excedente de RD$ 867,123.01.
- `[Probable]` Mantener valores no oficiales o fórmulas de tope inexactas ocasionaría discrepancias inmediatas entre la nómina interna liquidada por CheckIn y los montos facturados por la TSS en la factura mensual de autodeterminación SUIR, forzando ajustes manuales o acarreando sanciones por mora.
- `[Especulando]` La unificación estricta de parámetros oficiales en constantes inmutables preparará al sistema para futuras resoluciones anuales mediante inyección de tablas versionadas sin alterar la lógica algorítmica del motor.

---

## 2. Decisión Arquitectónica

Se aprueba la actualización, tipado formal y certificación de los parámetros fiscales y de seguridad social en la capa de dominio puro (`src/lib/domain/`):

1. **Ampliación de la interfaz `TssTable` (`src/lib/domain/rd-rules.ts`)**:
   - Incorporar explícitamente la propiedad `srlCapMultiple: number` fijada en 4.
   - Actualizar el valor de `minCotizable` de `25_000` a `23_223`.
   - Congelar la tabla `TSS_2026` con los factores y multiplicadores oficiales vigentes.

2. **Refactorización del cálculo de tope SRL (`src/lib/domain/payroll-engine.ts`)**:
   - Sustituir la deducción empírica de 40 salarios mínimos por la lectura formal `const srlCap = (t.minCotizable * t.srlCapMultiple) / divisor`.

3. **Inmutabilidad y Preservación de Períodos Históricos**:
   - Los períodos de nómina en estado `CLOSED` (`isLocked === true`) no sufren recálculo retroactivo. Los snapshots previamente generados mantienen su valor histórico por integridad contable.
   - Los períodos abiertos (`DRAFT`, `IN_REVIEW`, `REOPENED`) aplican de manera automática e inmediata la nueva parametrización oficial en su siguiente evaluación.

```mermaid
flowchart TD
    subgraph Normativa ["Marco Regulatorio Oficial RD"]
        RES_TSS["Resolución 01-2025 TSS / CNSS\nSalario Mínimo: RD$ 23,223.00"]
        LEY_DGII["Ley 11-92 / DGII\nTramos ISR Asalariados"]
    end

    subgraph DomainRules ["Capa de Reglas de Dominio (rd-rules.ts)"]
        TSS_TABLE["interface TssTable\n- minCotizable: 23_223\n- afpCapMultiple: 20\n- sfsCapMultiple: 10\n- srlCapMultiple: 4\n- Tasas empleado & empleador"]
        ISR_TABLE["const ISR_2026\n- 4 tramos anuales indexados"]
    end

    subgraph Engine ["Motor de Nómina Puro (payroll-engine.ts)"]
        CALC_TSS["calculateTss(periodGross, frequency, tssTable)\n- afpCap = (min × 20) / div\n- sfsCap = (min × 10) / div\n- srlCap = (min × 4) / div"]
        CALC_ISR["calculateAnnualIsr / calculateIsr\n- Base = Bruto - TSS Empleado\n- Escala acumulativa tramos DGII"]
    end

    subgraph Output ["Resultados de Nómina Certificados"]
        ITEM["PayrollItem Snapshot\n- afpEmployee (2.87%)\n- sfsEmployee (3.04%)\n- isrAmount (DGII)\n- Cargas Patronales (AFP, SFS, SRL, INFOTEP)"]
    end

    RES_TSS --> TSS_TABLE
    LEY_DGII --> ISR_TABLE
    TSS_TABLE --> CALC_TSS
    ISR_TABLE --> CALC_ISR
    CALC_TSS --> ITEM
    CALC_ISR --> ITEM
```

---

## 3. Decisión de Stack Visual, Baseline y Rendimiento

1. **Arquitectura Zero-Dependency y Ejecución in-memory**:
   - El subsistema fiscal y de retenciones no incorpora librerías externas de terceros ni clientes de cálculo externos.
   - Las operaciones matemáticas son funciones deterministas puras (sin llamadas a red, sin I/O, sin estado mutable) ejecutadas directamente en el V8/Node.js runtime.

2. **Presupuesto de Rendimiento (Performance Budget)**:
   - Tiempo de cálculo exigido: **< 0.05 ms por item de nómina individual**.
   - Tiempo de ejecución en batch para una nómina típica de 500 colaboradores: **< 25 ms** en cómputo neto de CPU.
   - Complejidad algorítmica: **O(1)** tiempo y espacio constantes.

3. **Directrices de Interfaz y Baseline Web Standards**:
   - Toda exposición visual de los topes (desgloses en recibos de pago oficiales, pre-nómina y tooltips de auditoría) empleará primitivas Baseline (`<dialog>`, Popover API nativo de CSS/HTML, o chips de FlyonUI/Tailwind ya integrados) sin añadir dependencias JS para tooltips o ventanas flotantes.
   - Conformidad total con el registro institucional de memoria `[HV-FE-001]`.

---

## 4. Alternativas Descartadas

- **Alternativa A: Consulta dinámica vía API externa o web-scraping al portal de la TSS/DGII en cada liquidación**:
  - *Justificación del descarte*: Introducir llamadas de red HTTP a entidades gubernamentales durante el cálculo de nómina añade latencia inaceptable (> 800 ms), riesgo crítico de punto único de falla (SPOF) por caídas de servicios externos, e imposibilita la ejecución offline o en entornos de test aislados. Viola el presupuesto de rendimiento de < 0.05 ms.
- **Alternativa B: Almacenar los topes y tasas en base de datos editable por empresa/tenant**:
  - *Justificación del descarte*: Las cotizaciones a la TSS (Ley 87-01) y retenciones de ISR (Ley 11-92) son normas imperativas de orden público en República Dominicana; no son negociables ni configurables libremente por empresa. Permitir su alteración manual expone al empleador a contingencias legales graves por error humano y degrada la velocidad de cálculo al requerir I/O de base de datos antes de cada corrida. Las versiones anuales deben gestionarse mediante código tipado y validado en tests unitarios.

---

## 5. Contratos Técnicos

### 5.1 Interfaz de Reglas TSS (`src/lib/domain/rd-rules.ts`)

```typescript
export interface TssTable {
  afpEmployee: number;     // 0.0287 (2.87%)
  sfsEmployee: number;     // 0.0304 (3.04%)
  afpEmployer: number;     // 0.0710 (7.10%)
  sfsEmployer: number;     // 0.0709 (7.09%)
  srlEmployer: number;     // 0.0110 (1.10% promedio base)
  infotepEmployer: number; // 0.0100 (1.00%)
  minCotizable: number;    // 23_223.00 (Resolución TSS 01-2025)
  afpCapMultiple: number;  // 20 (Tope AFP = RD$ 464,460.00 / mes)
  sfsCapMultiple: number;  // 10 (Tope SFS = RD$ 232,230.00 / mes)
  srlCapMultiple: number;  // 4  (Tope SRL = RD$ 92,892.00 / mes)
}

export const TSS_2026: TssTable = {
  afpEmployee: 0.0287,
  sfsEmployee: 0.0304,
  afpEmployer: 0.071,
  sfsEmployer: 0.0709,
  srlEmployer: 0.011,
  infotepEmployer: 0.01,
  minCotizable: 23_223,
  afpCapMultiple: 20,
  sfsCapMultiple: 10,
  srlCapMultiple: 4,
};
```

### 5.2 Escala Oficial DGII (`src/lib/domain/rd-rules.ts`)

```typescript
export interface IsrBracket {
  readonly from: number;
  readonly fixed: number;
  readonly rate: number;
}

export const ISR_2026: readonly IsrBracket[] = [
  { from: 0, fixed: 0, rate: 0 },
  { from: 416_220.01, fixed: 0, rate: 0.15 },
  { from: 624_329.01, fixed: 31_216, rate: 0.20 },
  { from: 867_123.01, fixed: 79_776, rate: 0.25 },
] as const;
```

### 5.3 Contrato de Retorno de Deducciones TSS (`src/lib/domain/payroll-engine.ts`)

```typescript
export interface TssDeductions {
  afpEmployee: number;
  sfsEmployee: number;
  totalEmployee: number;
  afpEmployer: number;
  sfsEmployer: number;
  srlEmployer: number;
  infotepEmployer: number;
  totalEmployer: number;
}

/**
 * Deducciones de Seguridad Social (TSS Ley 87-01 / Res. 01-2025).
 * Topes prorrateados según periodicidad (Quincenal = tope / 2, Semanal = tope / (52/12)).
 */
export function calculateTss(
  periodGross: number,
  frequency: PayFrequency = "MONTHLY",
  t: TssTable = TSS_2026,
): TssDeductions;
```

### 5.4 Fórmulas y Casos de Verificación Aritmética

| Concepto | Base de Cálculo Mensual | Límite Máximo Mensual | Fórmula de Aporte | Aporte Máximo Mensual |
| :--- | :--- | :--- | :--- | :--- |
| **AFP Empleado** | Min(Salario, RD$ 464,460.00) | RD$ 464,460.00 (20 SM) | `Base × 2.87%` | RD$ 13,330.00 |
| **AFP Empleador** | Min(Salario, RD$ 464,460.00) | RD$ 464,460.00 (20 SM) | `Base × 7.10%` | RD$ 32,976.66 |
| **SFS Empleado** | Min(Salario, RD$ 232,230.00) | RD$ 232,230.00 (10 SM) | `Base × 3.04%` | RD$ 7,059.79 |
| **SFS Empleador** | Min(Salario, RD$ 232,230.00) | RD$ 232,230.00 (10 SM) | `Base × 7.09%` | RD$ 16,465.11 |
| **SRL Empleador** | Min(Salario, RD$ 92,892.00) | RD$ 92,892.00 (4 SM) | `Base × 1.10%` | RD$ 1,021.81 |
| **INFOTEP** | Salario Bruto Total | Sin tope | `Bruto × 1.00%` | Proporcional al bruto |

---

## 6. Seguridad y Gobernanza

1. **Aislamiento Multi-Tenant y RBAC**:
   - Las reglas son funciones puras inyectables. El acceso a la ejecución de Server Actions de recálculo o visualización de reportes de nómina exige rol de `MANAGER` o `ADMIN` verificado mediante `requireManager()`.
2. **Inmutabilidad Contable**:
   - Bloqueo estricto contra mutaciones en períodos con estado `CLOSED`. La actualización de constantes aplica exclusivamente a períodos en borrador (`DRAFT`), revisión (`IN_REVIEW`) o reaperturados formalmente (`REOPENED`) con bitácora de auditoría.
3. **Precisión Aritmética**:
   - Se mantiene el uso de la función de redondeo `r2(n)` para garantizar exactitud de 2 decimales en moneda de curso legal (RD$) y prevenir acumulación de errores de coma flotante IEEE 754.

---

## 7. Plan de Implementación

| Tarea | Rol Responsable | Artefactos Involucrados | Criterio de Aceptación |
| :--- | :--- | :--- | :--- |
| **T1: Actualización de Reglas y Multiplicador SRL** | `backend-dev` | `src/lib/domain/rd-rules.ts`<br>`src/lib/domain/payroll-engine.ts` | `TssTable` tipa `srlCapMultiple: 4` y `minCotizable: 23_223`. `srlCap` utiliza `t.srlCapMultiple`. Cero errores de compilación TypeScript. |
| **T2: Certificación de Suite de Pruebas Unitarias** | `qa-engineer` | `src/lib/domain/payroll-engine.test.ts` | Test `aplica topes de cotización CNSS` actualizado con topes oficiales Res. 01-2025: AFP RD$ 13,330.00, SFS RD$ 7,059.79, SRL RD$ 1,021.81. Benchmark < 0.05 ms/item en verde. |
| **T3: Verificación de No-Regresión en UI de Nómina** | `frontend-dev` | `src/app/admin/nomina/[id]/page.tsx`<br>`src/components/payroll/...` | Recibos de pago (ADR 022) y tablas resumen reflejan los cálculos actualizados sin distorsión de layout ni regresiones visuales. |
| **T4: Auditoría de Código y Aprobación Final** | `code-reviewer` | Pull Request / Commit | Validación estricta sin hallazgos bloqueantes ni rutas hardcodeadas. |

---

## 8. Riesgos y Consecuencias

### 8.1 Impactos Positivos
- **Cumplimiento Normativo Exacto**: Conciliación perfecta entre las deducciones efectuadas por la empresa y la autodeterminación del SUIR emitida por la TSS, evitando discrepancias de liquidación.
- **Ahorro Patronal Inmediato en SRL**: Corrección del cálculo de SRL para salarios superiores a RD$ 92,892.00, evitando sobrepagos patronales indebidos por el antiguo múltiplo de 40.
- **Rendimiento Determinista O(1)**: Cero impacto en tiempo de respuesta, permitiendo procesar cientos de ítems de nómina en milisegundos.

### 8.2 Riesgos Identificados y Mitigaciones
- **Riesgo**: Diferencia de centavos en redondeo quincenal/mensual frente a la calculadora del SUIR.
  - *Mitigación*: La TSS utiliza redondeo estándar a 2 decimales por línea de cotización; la función `r2()` del motor replica de forma idéntica esta regla.
- **Riesgo**: Variación en totales netos de períodos abiertos que contengan salarios superiores a los topes previos.
  - *Mitigación*: Notificar al usuario administrador en la interfaz de prenómina mediante un badge informativo si un período en borrador fue recalculado bajo los nuevos parámetros oficiales de la Resolución 01-2025.
