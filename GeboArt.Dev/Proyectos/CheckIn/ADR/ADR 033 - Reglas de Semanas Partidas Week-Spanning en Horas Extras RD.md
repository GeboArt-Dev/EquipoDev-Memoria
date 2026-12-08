---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "033"
estado: propuesto
aprobado_por: "Pendiente de aprobación del Dueño"
fecha: 2026-11-18
p1_backlog: 8
normativa_laboral: "Arts. 147, 157, 158, 163, 164, 165, 203, 204 y 205 del Código de Trabajo de la República Dominicana (Ley 16-92); Reglamento 258-93 (Art. 34)"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Semanas-Partidas-Horas-Extras]]"
---

# ADR 033: Reglas de "Semanas Partidas" (Week-Spanning) en Horas Extras RD (Arts. 147, 157, 158 y 203 del Código de Trabajo)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog Maestro]]
- **Dominio**: Motor de Nómina y Liquidación Salarial RD, Horas Suplementarias y Extraordinarias, Cómputo Semanal Continuo Lunes-Domingo, Atribución Cronológica Pro-Rata, Inmutabilidad Contable, Auditoría Ministerial DGT
- **Especificación Funcional**: [[Spec - Semanas-Partidas-Horas-Extras]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Código de Trabajo de la República Dominicana (Ley No. 16-92) consagra la **semana laboral de 44 horas** como la unidad jurídica indivisible de cómputo para la jornada ordinaria máxima de trabajo (Art. 147 CT). Dicho ciclo semanal opera indefectiblemente de **Lunes 00:00:00 a Domingo 23:59:59** en hora local de Santo Domingo (UTC-4, AST).
- `[Seguro]` Los Artículos 203 y 204 del Código de Trabajo establecen el régimen imperativo de recargos escalonados sobre el Valor Hora Normal (VHN = `SalarioMensual / 190.64` según Reglamento 258-93, Art. 34):
  1. **Horas Suplementarias al 35%**: Aquellas que excedan las 44 horas semanales de jornada pactada o legal ordinaria y no sobrepasen las 68 horas a la semana (factor `1.35x VHN`, o `1.5525x VHN` si coinciden en franja nocturna de 21:00 a 07:00).
  2. **Horas Extraordinarias al 100%**: Aquellas que sobrepasen las 68 horas acumuladas en la semana (factor `2.00x VHN`, o `2.30x VHN` si coinciden en franja nocturna).
  3. **Descansos y Feriados Laborados al 100%**: Compensación obligatoria con recargo del cien por ciento (factor `2.00x VHN` diurno o `2.30x VHN` nocturno; Art. 205 CT), las cuales no alimentan el acumulador ordinario semanal de 44 horas ni la escala de 68 horas (Decisión del Dueño 2026-11-11 y v0.2.5).
- `[Seguro]` **El Reto Contable de las Semanas Partidas (Week-Spanning)**: En la práctica corporativa dominicana rige la nómina quincenal, cuyos cortes de calendario son de fecha fija (día 15 y fin de mes —28/29 de febrero, 30 de abril, 31 de octubre—). Cuando el corte quincenal cae a mitad de semana (martes a viernes), la semana laboral queda físicamente fragmentada en dos períodos de nómina consecutivos:
  - **Porción Previa ($W_1$)**: Del lunes al día del corte (ej. Lunes 13 al Miércoles 15).
  - **Porción Posterior ($W_2$)**: Del día siguiente al corte hasta el domingo (ej. Jueves 16 al Domingo 19).
- `[Seguro]` **Patología de Anti-Patrones Preexistentes**:
  - *Anti-Patrón A (Truncamiento con reinicio a cero en Q2)*: Fragmentar la semana y evaluar cada quincena aisladamente como si la jornada empezara de cero el día 16 priva al colaborador de las horas extras generadas al superar las 44 horas en $W_2$, constituyendo retención ilícita de salario sancionable bajo los Arts. 147, 203 y 675 del Código de Trabajo.
  - *Anti-Patrón B (Partición artificial a 22 horas por quincena)*: Reducir el umbral semanal a 22 horas por quincena viola el texto expreso del Art. 147 CT, generando pagos prematuros de horas extras en $W_1$ que distorsionan los pasivos laborales y el flujo de caja de la empresa.
- `[Seguro]` La persistencia actual del modelo en `src/lib/domain/hours.ts` (`summarizePeriodHours`) y `src/lib/payroll/period-hours.ts` (`payrollWindow`) resolvió el cálculo preliminar agrupando por `weekStart` y pasando marcajes de contexto fuera de `[from, to)`. Sin embargo, la plataforma carece de:
  1. Formalización del algoritmo de arrastre fáctico bidireccional entre quincenas consecutivas.
  2. Snapshot estructurado de auditoría en `PayrollItem` (`weekAuditSnapshot`) que certifique ante inspectores del Ministerio de Trabajo (DGT) cómo se originó cada hora extra liquidada (HU-05).
  3. Reglas unificadas para turnos nocturnos mixtos (22:00 a 06:00) que cruzan la medianoche del corte quincenal.
  4. Garantía de inmutabilidad contable ante períodos cerrados (`status = CLOSED`).
- `[Probable]` La formalización del algoritmo continuo pro-rata con congelación de snapshot garantizará cero discrepancias en auditorías laborales, reduciendo a 0% las rectificaciones de nómina quincenal por conceptos de horas suplementarias.
- `[Especulando]` La visibilidad analítica del desglose semanal en el volante de pago del colaborador reducirá en más del 80% las consultas y reclamos de colaboradores a los departamentos de Gestión Humana al cierre de cada mes.

---

## 2. Decisión Arquitectónica

Se aprueba el diseño y la especificación del **Algoritmo de Cómputo Semanal Continuo e Imputación Fáctica Pro-Rata para Semanas Partidas**, desacoplado en cuatro capas operativas: Capa de Dominio Matemático Puro, Capa de Orquestación de Nómina e Inmutabilidad, Capa de Exposición HTTP / API, y Capa de Presentación Baseline Web.

```mermaid
flowchart TD
    subgraph Dominio ["1. Capa de Dominio Puro (Determinista e Inmutable)"]
        W_SPAN["week-spanning-engine.ts\n- Evaluador de Semana Indivisible L-D (168h)\n- Matriz de Segmentos Horarios y Capas Diaria/Semanal\n- Algoritmo Pro-Rata Fáctico sin duplicidad"]
        HOURS_CORE["hours.ts / rd-rules.ts\n- Factores RD (190.64 h/mes, recargos 35%, 100%, nocturno 15%)\n- Turno mixto que cruza medianoche"]
    end

    subgraph Payroll ["2. Capa de Servicios de Nómina (Postgres / Prisma)"]
        PERIOD_WIN["period-hours.ts: payrollWindow()\n- Ventana pagada [from, toExclusive)\n- Contexto expandido: contextFrom (lunes previo)"]
        ENGINE["payroll-engine.ts / evaluatePayrollItem()\n- Inyección de snapshot inmutable weekAuditSnapshot\n- Verificación de estado CLOSED"]
    end

    subgraph API ["3. Capa de Handlers y Server Actions (Next.js App Router)"]
        ROUTE_AUDIT["GET /api/admin/nomina/periodos/[id]/items/[itemId]/week-audit\n- Trazabilidad fáctica de semanas partidas\n- Desglose día por día y porción Q1/Q2"]
        ACTION_CALC["recalculatePeriodAction()\n- Guarda estricta: Rechazo si status == CLOSED\n- Recálculo determinista con contexto semanal"]
    end

    subgraph UI ["4. Capa de Presentación Web Baseline (Modern UI)"]
        DRAWER["WeekAuditDrawer.tsx\n- Nativo HTML5 dialog (@container queries)\n- Comparador visual W1 (previa) vs W2 (actual)\n- Desglose de horas ordinarias, 35% y 100%"]
        PAYSLIP["payslip-document.tsx\n- Volante de pago con leyenda explicativa de semana partida"]
    end

    HOURS_CORE --> W_SPAN
    W_SPAN --> PERIOD_WIN
    PERIOD_WIN --> ENGINE
    ENGINE --> ROUTE_AUDIT
    ENGINE --> ACTION_CALC
    ROUTE_AUDIT --> DRAWER
    ACTION_CALC --> DRAWER
    ENGINE --> PAYSLIP
```

### 2.1. Arquitectura del Algoritmo de Cómputo Semanal Continuo

El algoritmo de cómputo se fundamenta en el principio de **Continuidad Cronológica de la Semana Legal**: la semana de Lunes 00:00 a Domingo 23:59 se computa como una unidad fáctica íntegra, sin importar que la fecha de corte quincenal divida sus días.

#### Diagrama de Secuencia: Arrastre e Imputación entre Quincenas Q1 y Q2

```mermaid
sequenceDiagram
    autonumber
    participant Marcajes as Marcajes Aprobados (Punch)
    participant Q1 as Período Q1 (Día 1 al 15)
    participant Engine as Motor de Nómina (Payroll Engine)
    participant DB as Base de Datos (PostgreSQL)
    participant Q2 as Período Q2 (Día 16 al 31)

    Note over Marcajes,Q1: Semana Partida: Lunes 13 al Domingo 19 de Octubre
    Marcajes->>Engine: Procesa Q1 con ventana [01 Oct, 15 Oct]
    Engine->>Engine: Evalúa W1 (Lunes 13 al Miércoles 15)
    Engine->>Engine: Imputa Q1: 24h ord + 3h extra diario al 35%
    Engine->>DB: Guarda PayrollItem Q1 (status: CLOSED) con snapshot W1

    Note over DB,Q2: Corte de Quincena (15/16 Octubre). Inicia liquidación Q2
    Q2->>Engine: Procesa Q2 con ventana [16 Oct, 31 Oct]
    Engine->>DB: payrollWindow() carga contexto desde Lunes 13 (contextFrom)
    DB-->>Engine: Retorna marcajes del 13 al 15 (W1) + marcajes del 16 al 31
    Engine->>Engine: Reconstruye acumuladores fácticos de W1:<br/>weeklyOrdinaryCarry = 24h, workedCarry = 27h
    Engine->>Engine: Evalúa W2 (Jueves 16 al Domingo 19):<br/>Jueves 16 (9h) -> 8h ord (acum 32h) + 1h extra 35%<br/>Viernes 17 (9h) -> 8h ord (acum 40h) + 1h extra 35%<br/>Sábado 18 (5h) -> 4h ord (alcanza 44h cap) + 1h extra 35%
    Engine->>Engine: Imputa a Q2 exactamente:<br/>20h ordinarias + 3h extra al 35%
    Engine->>DB: Guarda PayrollItem Q2 con snapshot auditando arrastre de Q1
    Note over Engine,DB: Balance total de la semana: 44h ord + 6h extra al 35% (Exactitud 100%)
```

#### Formulación Matemática del Algoritmo Pro-Rata Fáctico

Sea una semana laboral dominicana $W$ definida en el intervalo temporal:
$$W = [T_{\text{lunes\_00:00:00}}, T_{\text{domingo\_23:59:59}}]$$

Sea la frontera de corte quincenal $T_{\text{corte}} = T_{\text{día\_15\_23:59:59}}$. La semana queda particionada en dos conjuntos disjuntos de segmentos horarios:
$$W_1 = \{ s \in W \mid \text{end}(s) \le T_{\text{corte}} \}$$
$$W_2 = \{ s \in W \mid \text{start}(s) \ge T_{\text{corte}} \}$$

1. **Evaluación de la Porción Previa ($W_1$ en $Q_1$)**:
   - Para cada día de $W_1$, las horas trabajadas $H_{\text{día}}$ se descomponen en ordinarias diarias y exceso diario:
     $$H_{\text{ord\_diaria}} = \min(H_{\text{día}}, \text{dailyNormalHours})$$
     $$H_{\text{exc\_diario}} = \max(0, H_{\text{día}} - \text{dailyNormalHours})$$
   - El acumulador ordinario semanal en $Q_1$ absorbe hasta el tope legal ordinario pactado ($\text{Cap} = 44\text{ h}$):
     $$H_{\text{ord\_Q1}} = \min(\text{Cap}, \sum_{d \in W_1} H_{\text{ord\_diaria}}(d))$$
   - Las horas suplementarias devengadas e imputadas a $Q_1$ resultan de:
     $$H_{\text{extra\_Q1}} = \sum_{d \in W_1} H_{\text{exc\_diario}}(d) + \max\left(0, \sum_{d \in W_1} H_{\text{ord\_diaria}}(d) - \text{Cap}\right)$$
   - Todo feriado legal dentro de $W_1$ se liquida en $Q_1$ al 100% de recargo y **no** incrementa el acumulador de horas ordinarias.

2. **Arrastre de Contexto e Imputación en la Porción Posterior ($W_2$ en $Q_2$)**:
   - Al procesar $Q_2$, el motor recibe de la ventana de contexto `payrollWindow` las horas fácticas ya ejecutadas en $W_1$:
     $$\text{carry}_{\text{ord}} = H_{\text{ord\_Q1}}$$
     $$\text{carry}_{\text{worked}} = \sum_{s \in W_1 \setminus \text{Feriados}} \text{hours}(s)$$
   - El cupo ordinario remanente disponible para $W_2$ es:
     $$\text{Cap}_{\text{remanente}} = \max(0, \text{Cap} - \text{carry}_{\text{ord}})$$
   - Para cada segmento $s \in W_2$:
     - Aporte ordinario: $\text{ord}(s) = \min(\text{Cap}_{\text{remanente}}, \text{ord\_diario}(s))$. Se decrementa $\text{Cap}_{\text{remanente}}$ en $\text{ord}(s)$.
     - Exceso extraordinario del segmento: $\text{extra}(s) = \text{hours}(s) - \text{ord}(s)$.
     - Clasificación en la Escala de 68 Horas: se evalúa sobre el total trabajado acumulado de la semana $(\text{carry}_{\text{worked}} + \text{horas\_acumuladas\_en\_W2})$.
       - Si $(\text{total} \le 68\text{ h}) \implies$ Recargo del **35%** (Art. 203 CT).
       - Si $(\text{total} > 68\text{ h}) \implies$ Recargo del **100%** (Art. 203.2 CT).
   - Las horas liquidadas e imputadas a $Q_2$ corresponden **estrictamente a los segmentos de $W_2$**, multiplicadas por el factor que les otorga la continuidad de la semana completa.
   - **Resultado Formal de Identidad**:
     $$H_{\text{ord\_total\_semana}} = H_{\text{ord\_Q1}} + H_{\text{ord\_Q2}} \equiv \min(44, H_{\text{ord\_fácticas}})$$
     $$H_{\text{extra\_total\_semana}} = H_{\text{extra\_Q1}} + H_{\text{extra\_Q2}} \equiv H_{\text{fácticas}} - H_{\text{ord\_total\_semana}}$$
     Discrepancia teórica y contable: **$0.0000\%$** `[Seguro]`.

### 2.2. Manejo de Turnos Nocturnos Mixtos en la Frontera Quincenal

- `[Seguro]` Un turno nocturno que cruza la medianoche del corte de quincena (ej. Miércoles 15 de Octubre 22:00:00 a Jueves 16 de Octubre 06:00:00; 8 horas continuas) se divide en dos tramos fácticos:
  1. **Tramo $Q_1$**: 22:00 a 24:00 (2.00 horas). Se imputa a la nómina de $Q_1$ con recargo nocturno del 15% (factor `1.15x`).
  2. **Tramo $Q_2$**: 00:00 a 06:00 (6.00 horas). Se imputa a la nómina de $Q_2$ con recargo nocturno del 15% (factor `1.15x`).
- `[Seguro]` **Atribución de la Jornada Diaria**: La jornada diaria fáctica a efectos de computar el límite legal de 8 horas diarias y detectar horas extras pertenece al **día de inicio del turno** (15 de Octubre, $Q_1$). Ambas porciones forman una unidad de 8 horas que no genera horas extras diarias por sí misma.
- `[Seguro]` Si dicho turno excediera las 8 horas (ej. prolongación hasta las 08:00 del 16 de octubre, 10 horas totales):
  - Las 2 horas de exceso (06:00 a 08:00 del día 16) se imputan cronológicamente a $Q_2$.
  - Se tasan como horas extras (35% o 100% según la escala semanal acumulada) combinadas con el régimen diurno o nocturno que corresponda a cada hora fáctica.

### 2.3. Trazabilidad Fáctica y Snapshot de Auditoría en Nómina

Para satisfacer la Historia de Usuario HU-05 y blindar a la empresa ante el Ministerio de Trabajo (DGT), cada `PayrollItem` almacenará en la columna `weekAuditSnapshot` (tipo `Json` en Prisma) el desglose completo e inmutable de cada semana que tocó el período:

```typescript
export interface WeekAuditSnapshot {
  version: "RD-week-spanning@2026-11";
  calculatedAt: string; // ISO 8601 UTC
  weeks: WeekAuditItem[];
}

export interface WeekAuditItem {
  weekStart: string; // YYYY-MM-DD (Lunes local)
  weekEnd: string;   // YYYY-MM-DD (Domingo local)
  isSpanning: boolean; // true si la semana cruza el inicio o fin del período
  priorPeriod?: {
    periodName: string;
    closed: boolean;
    ordinaryHours: number;
    overtime35Hours: number;
    overtime100Hours: number;
    totalHours: number;
  };
  currentPeriod: {
    ordinaryHours: number;
    overtime35Hours: number;
    overtime100Hours: number;
    nightHours: number;
    holidayHours: number;
  };
  weekTotals: {
    totalWorked: number;
    totalOrdinary: number;
    totalOvertime35: number;
    totalOvertime100: number;
    capReachedAtDate?: string; // YYYY-MM-DD cuando se alcanzó el tope de 44h
    tier2ReachedAtDate?: string; // YYYY-MM-DD cuando se superaron las 68h
  };
  dailyLog: {
    date: string; // YYYY-MM-DD
    dayName: string; // "Lunes", "Martes", etc.
    hoursWorked: number;
    ordinaryApplied: number;
    overtime35Applied: number;
    overtime100Applied: number;
    isHoliday: boolean;
    isNight: boolean;
    inCurrentPeriod: boolean;
  }[];
}
```

---

## 3. Contratos de Rendimiento, Compatibilidad Baseline y Stack Visual

### 3.1. Latency Budget e Inmutabilidad Contable

1. **Latency Budget del Cálculo de Nómina**:
   - `[Seguro]` El recálculo completo de horas extras y semanas partidas para una empresa tipo de **500 colaboradores** en un período quincenal debe completarse en **$T < 200\text{ ms}$** (promedio $< 0.4\text{ ms}$ por colaborador).
   - Esto se logra ejecutando la agrupación y clasificación de intervalos en memoria pura con algoritmos $O(N \log N)$ sobre los marcajes aprobados ordenados cronológicamente, sin consultas anidadas a la base de datos dentro del loop de cálculo.
2. **Inmutabilidad Contable Inviolable**:
   - `[Seguro]` Si un período posee `status = CLOSED`, cualquier petición de recálculo o mutación es rechazada a nivel de Route Handler y Server Action con código de error HTTP `409 Conflict` (`PERIOD_CLOSED_IMMUTABLE`).
   - Los datos liquidados en una quincena cerrada quedan sellados permanentemente. Si con posterioridad se aprueba una corrección o novedad correspondiente a una quincena ya cerrada, el sistema **no re-liquida retroactivamente la quincena cerrada**; la diferencia se procesa como una novedad de ajuste (`AdjustmentType.HOLIDAY_OVERTIME` o `OTHER_EARNING`) en la quincena abierta actual con trazabilidad explícita.

### 3.2. Decisión de Stack Visual y UI Baseline

- **Librería de Componentes**: FlyonUI / Tailwind CSS v4 (estándar adoptado del proyecto en ADR 016 y ADR 019).
- **Iconografía Vectorial**: Lucide Icons (`CalendarDays`, `Clock`, `Scale`, `ShieldCheck`, `CheckCircle2`, `AlertCircle`, `ArrowRight`).
- **Primitivas Baseline Modern Web**:
  - Elemento nativo HTML5 `<dialog>` con método `.showModal()` para el Drawer / Modal de auditoría de semanas partidas (`[HV-FE-001]`).
  - CSS Container Queries (`@container`) para garantizar fluidez visual y auto-adaptabilidad del Bento Grid entre vistas móviles de 360px y monitores ultrawide sin scrollbars artificiales.
- **Cero Dependencias Externas Adicionales**: Prohibido instalar librerías pesadas de cálculo de fechas (Moment.js, Day.js, Luxon, Date-fns). Se utilizan las utilidades nativas ya existentes en `src/lib/domain/rd-time.ts`.
- **Cero Clases `dark:`**: Estricta utilización de tokens y variables semánticas CSS del tema (`var(--color-bg-surface)`, `var(--color-text-primary)`), evitando bifurcaciones manuales que causen parpadeo visual o fallos de contraste.
- **Autorización Explícita de Dependencias**: Se autoriza expresamente a `frontend-dev` a reutilizar los componentes nativos de FlyonUI y la suite de Lucide React ya instaladas en el repositorio.

---

## 4. Alternativas Descartadas

### 4.1. Partición Artificial de la Semana en Bloques de 22 Horas
- **Descripción**: Dividir el tope legal de 44 horas semanales en dos límites aislados de 22 horas para cada mitad de la semana partida.
- **Justificación de Descarte**: Vulneración flagrante de los Arts. 147 y 203 del Código de Trabajo Dominicano. La ley define la semana de 44 horas como una unidad cronológica indivisible. Forzar un tope quincenal de 22 horas provocaría el pago anticipado e indebido de horas extras a colaboradores que trabajan 24 horas entre lunes y miércoles pero libran jueves y viernes (totalizando 24 horas en la semana, muy por debajo de las 44h legales).

### 4.2. Adjudicación Íntegra de Horas Extras a una Sola Quincena (Lump-Sum)
- **Descripción**: Liquidar todas las horas de la semana partida exclusivamente en la primera quincena (si la semana empieza en Q1) o acumularlas todas para pagarlas en la segunda quincena (Q2).
- **Justificación de Descarte**: Causa desajuste en el flujo de caja corporativo y retención indebida de salario devengado. Si un trabajador laboró horas extraordinarias el día 14 y 15 de octubre, el empleador está legalmente obligado (Art. 196 CT) a remunerarlas en el corte quincenal del 15 de octubre, sin postergarlas al día 30.

### 4.3. Re-liquidación Retroactiva en Caliente de Quincenas Cerradas
- **Descripción**: Permitir que el motor de Q2 modifique y reescriba los montos y registros de la quincena Q1 previamente pagada y cerrada.
- **Justificación de Descarte**: Destrucción de la inmutabilidad contable y fiscal. Una vez pagada y cerrada la nómina, las planillas TSS (SUIR) y los comprobantes fiscales DGII quedan consolidados. Modificar una quincena cerrada crearía contingencias tributarias graves y descuadre de estados financieros.

### 4.4. Uso de Librerías de Fechas Externas (Moment.js, Luxon)
- **Descripción**: Incorporar paquetes NPM externos para manejar zonas horarias y semanas de calendario.
- **Justificación de Descarte**: Incremento innecesario del tamaño del bundle JavaScript (más de 70 KB minificados) y riesgo de incompatibilidad con el entorno Serverless / Edge de Next.js. El módulo de dominio existente `src/lib/domain/rd-time.ts` ya provee aritmética determinista y precisa en la zona `America/Santo_Domingo` (UTC-4).

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Endpoint de Auditoría de Semana Partida

`GET /api/admin/nomina/periodos/{id}/items/{itemId}/week-audit`

#### Headers requeridos:
- `Authorization: Bearer <token>` o cookie de sesión válida.
- `Accept: application/json`

#### Query Parameters:
- `weekStart` (opcional, string formato `YYYY-MM-DD`): Filtra por una semana específica. Si se omite, retorna todas las semanas que cruzaron el período.

#### Request JSON-Schema:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "WeekAuditQueryRequest",
  "type": "object",
  "properties": {
    "weekStart": {
      "type": "string",
      "pattern": "^\\d{4}-\\d{2}-\\d{2}$",
      "description": "Fecha del lunes de inicio de la semana local (YYYY-MM-DD)"
    }
  },
  "additionalProperties": false
}
```

#### Successful Response (200 OK) JSON-Schema:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "WeekAuditResponse",
  "type": "object",
  "required": ["status", "data"],
  "properties": {
    "status": { "type": "string", "enum": ["success"] },
    "data": {
      "type": "object",
      "required": ["employeeId", "employeeName", "periodId", "periodName", "weeks"],
      "properties": {
        "employeeId": { "type": "string" },
        "employeeName": { "type": "string" },
        "periodId": { "type": "string" },
        "periodName": { "type": "string" },
        "periodStatus": { "type": "string", "enum": ["DRAFT", "IN_REVIEW", "CLOSED", "REOPENED"] },
        "weeks": {
          "type": "array",
          "items": {
            "type": "object",
            "required": [
              "weekStart",
              "weekEnd",
              "isSpanning",
              "currentPeriod",
              "weekTotals",
              "dailyLog"
            ],
            "properties": {
              "weekStart": { "type": "string", "format": "date" },
              "weekEnd": { "type": "string", "format": "date" },
              "isSpanning": { "type": "boolean" },
              "priorPeriod": {
                "type": ["object", "null"],
                "properties": {
                  "periodName": { "type": "string" },
                  "closed": { "type": "boolean" },
                  "ordinaryHours": { "type": "number", "minimum": 0 },
                  "overtime35Hours": { "type": "number", "minimum": 0 },
                  "overtime100Hours": { "type": "number", "minimum": 0 },
                  "totalHours": { "type": "number", "minimum": 0 }
                }
              },
              "currentPeriod": {
                "type": "object",
                "required": ["ordinaryHours", "overtime35Hours", "overtime100Hours", "nightHours", "holidayHours"],
                "properties": {
                  "ordinaryHours": { "type": "number", "minimum": 0 },
                  "overtime35Hours": { "type": "number", "minimum": 0 },
                  "overtime100Hours": { "type": "number", "minimum": 0 },
                  "nightHours": { "type": "number", "minimum": 0 },
                  "holidayHours": { "type": "number", "minimum": 0 }
                }
              },
              "weekTotals": {
                "type": "object",
                "required": ["totalWorked", "totalOrdinary", "totalOvertime35", "totalOvertime100"],
                "properties": {
                  "totalWorked": { "type": "number", "minimum": 0 },
                  "totalOrdinary": { "type": "number", "minimum": 0 },
                  "totalOvertime35": { "type": "number", "minimum": 0 },
                  "totalOvertime100": { "type": "number", "minimum": 0 },
                  "capReachedAtDate": { "type": ["string", "null"] },
                  "tier2ReachedAtDate": { "type": ["string", "null"] }
                }
              },
              "dailyLog": {
                "type": "array",
                "items": {
                  "type": "object",
                  "required": ["date", "dayName", "hoursWorked", "ordinaryApplied", "overtime35Applied", "overtime100Applied", "isHoliday", "isNight", "inCurrentPeriod"],
                  "properties": {
                    "date": { "type": "string", "format": "date" },
                    "dayName": { "type": "string" },
                    "hoursWorked": { "type": "number", "minimum": 0 },
                    "ordinaryApplied": { "type": "number", "minimum": 0 },
                    "overtime35Applied": { "type": "number", "minimum": 0 },
                    "overtime100Applied": { "type": "number", "minimum": 0 },
                    "isHoliday": { "type": "boolean" },
                    "isNight": { "type": "boolean" },
                    "inCurrentPeriod": { "type": "boolean" }
                  }
                }
              }
            }
          }
        }
      }
    }
  }
}
```

#### Error Responses JSON-Schema:
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "ErrorResponse",
  "type": "object",
  "required": ["status", "error"],
  "properties": {
    "status": { "type": "string", "enum": ["error"] },
    "error": {
      "type": "object",
      "required": ["code", "message"],
      "properties": {
        "code": {
          "type": "string",
          "enum": [
            "UNAUTHORIZED",
            "FORBIDDEN",
            "ITEM_NOT_FOUND",
            "PERIOD_NOT_FOUND",
            "PERIOD_CLOSED_IMMUTABLE",
            "INTERNAL_SERVER_ERROR"
          ]
        },
        "message": { "type": "string" },
        "details": { "type": "object" }
      }
    }
  }
}
```

### 5.2. Extensión del Esquema Prisma

Se añade la columna aditiva `weekAuditSnapshot` en la tabla `PayrollItem` para garantizar la persistencia congelada del desglose de cálculo semanal sin afectar queries existentes:

```prisma
// Fragmento de extensión aditiva a prisma/schema.prisma

model PayrollItem {
  // ... campos existentes (id, companyId, periodId, employeeId, regularHours, overtime35Hours, etc.)

  // Snapshot inmutable de auditoría de semanas partidas y cómputo continuo (ADR 033)
  weekAuditSnapshot     Json?             @db.JsonB

  // ... relaciones existentes
}
```

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto**:
   - Todo cálculo, consulta de auditoría y recálculo filtra imperativamente por el `companyId` autenticado en la sesión (`requireManager()` o `requireEmployeeSelf()`).
   - Queda bloqueado el acceso cruzado entre organizaciones bajo pena de excepción `FORBIDDEN`.
2. **Control de Acceso Basado en Roles (RBAC)**:
   - Visualización analítica y auditoría semanal: `SUPER_ADMIN`, `ADMIN`, `HR`, `SUPERVISOR` (de su departamento/sucursal).
   - Recálculo manual de nómina preliminar: Exclusivo de roles `ADMIN` y `HR`.
   - Colaborador (`EMPLOYEE`): Acceso de solo lectura a su propio volante de pago y desglose semanal transparente en `/portal`.
3. **Inmutabilidad y Sello Contable**:
   - Una vez que la nómina pasa a estado `CLOSED`, se aplica un bloqueo criptográfico y transaccional: ninguna acción puede recalcular o mutar sus valores.
   - Cualquier intento de recálculo sobre un período cerrado arroja `409 Conflict` (`PERIOD_CLOSED_IMMUTABLE`) y se asienta en la bitácora de seguridad `AuditLog`.
4. **Compuerta de Gobernanza Nivel 3**:
   - Toda dispersión bancaria, modificación de nómina histórica cerrada o condonación de diferencias salariales > RD$ 0 requiere autorización y compuerta humana explícita del Dueño / CEO.

---

## 7. Plan de Implementación Técnica Atómico

### Tareas Asignadas a `backend-dev`:
- [ ] **Tarea 1 (Dominio Puro)**: Crear el módulo `src/lib/domain/week-spanning.ts` que formalice la evaluación de semanas indivisibles, el acumulador de arrastre pro-rata y la generación del objeto `WeekAuditSnapshot`.
- [ ] **Tarea 2 (Integración en Motor de Horas)**: Adaptar `src/lib/domain/hours.ts` y `src/lib/payroll/period-hours.ts` para que `employeePeriodHours` exponga el `weekAuditSnapshot` serializable sin degradar el rendimiento.
- [ ] **Tarea 3 (Persistencia Prisma)**: Crear migración aditiva para incorporar `weekAuditSnapshot Json?` en el modelo `PayrollItem` de `prisma/schema.prisma`.
- [ ] **Tarea 4 (API Route Handler)**: Implementar el endpoint `GET /api/admin/nomina/periodos/[id]/items/[itemId]/week-audit` con validación Zod, aislamiento multi-tenant y manejo estricto de errores.
- [ ] **Tarea 5 (Guardas de Inmutabilidad)**: Asegurar en `actions.ts` (`recalculatePayrollPeriodAction` y `recalculatePayrollItemAction`) el bloqueo estricto ante períodos `CLOSED`.

### Tareas Asignadas a `frontend-dev`:
- [x] **Tarea 6 (Drawer Accesible Baseline)**: Implementar el componente accesible `WeekAuditDrawer.tsx` en `src/components/payroll/` utilizando `<dialog>` nativo, CSS Container Queries (`@container`), resumen Bento Grid de porciones Q1 / Q2, y cero clases `dark:`.
- [x] **Tarea 7 (Punto de Entrada en Pre-Nómina)**: Integrar botón de inspección con icono `CalendarClock` en la tabla de items de pre-nómina y desglose individual para abrir el drawer con la bitácora semanal del colaborador.
- [x] **Tarea 8 (Volante de Pago Oficial)**: Extender `payslip-document.tsx` para mostrar nota explicativa fáctica cuando el colaborador registre horas extras devengadas en semanas partidas.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea 9 (Suite Exhaustiva de Pruebas Unitarias)**: Crear la suite `src/lib/domain/week-spanning.test.ts` validando al 100% los escenarios Gherkin de la Spec:
  * Caso 1: Quincena que corta Miércoles 15 con 9h/día (L-S). Verificación de 24h ord + 3h extra en Q1 y 20h ord + 3h extra en Q2. Suma: 44h ord + 6h extra al 35%.
  * Caso 2: Superación de la barrera de 68 horas en la segunda mitad de la semana (tramo al 35% y al 100%).
  * Caso 3: Turno nocturno mixto (22:00 a 06:00) cruzando la medianoche del corte de quincena con imputación cronológica exacta.
  * Caso 4: Feriado oficial dentro de la primera porción (Q1) que no absorbe el tope semanal de 44 horas.
- [ ] **Tarea 10 (Benchmark de Rendimiento)**: Validar mediante test de carga sintético que la evaluación de semanas partidas para 500 colaboradores en un período quincenal se ejecuta en $T < 200\text{ ms}$.
- [ ] **Tarea 11 (Escaneo de Calidad Web)**: Ejecutar `npx modern-web-guidance@latest legacy-scan .` garantizando cero patrones obsoletos en los componentes de UI.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Impacto | Severidad | Mitigación Arquitectónica |
|---|---|:---:|---|
| Modificación tardía de marcajes en Q1 tras haberse pagado la quincena | Alto | Media | **Inmutabilidad y Ajuste en Q2**: El período Q1 cerrado no se re-liquida. Todo marcaje posterior aprobado genera un ajuste de novedad fáctico en Q2 (`AdjustmentType.HOLIDAY_OVERTIME`) auditado en `AuditLog`. |
| Duplicación de horas en turnos nocturnos que cruzan la medianoche | Alto | Alta | **Segmentación Determinista en `hours.ts`**: Cada turno se trocea en cortes exactos a las 24:00:00 AST. La porción antes de medianoche entra a Q1 y la posterior a Q2, mientras que el control diario se ata a la fecha de inicio. |
| Degradación de rendimiento en nóminas de gran escala (>1,000 colaboradores) | Medio | Media | **Evaluación In-Memory en Lote**: Carga en lote de marcajes pre-agrupados por empleado y ventana de contexto; cálculo determinista puro en memoria RAM con latencia $< 0.4\text{ ms}$ por colaborador. |
| Inconsistencia de huso horario en despliegues cloud (servidores en UTC) | Crítico | Alta | **Aritmética Exclusiva en `rd-time.ts`**: Conversión forzosa a medianoche local de Santo Domingo (`RD_OFFSET_MS = -4h`). Prohibido usar `toISOString()` o métodos UTC nativos para determinar semanas de nómina. |

---

## 9. Certificación y Pase a Revisión

El presente documento ADR 033 consolida la arquitectura técnica definitiva para el cálculo de Horas Extras en Semanas Partidas bajo la legislación laboral dominicana. Se somete a revisión y autorización del Dueño del Proyecto para dar inicio inmediato a la implementación técnica por parte de `backend-dev` y `frontend-dev`.
