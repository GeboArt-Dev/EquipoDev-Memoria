---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "025"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
p0_backlog: 1
normativa_laboral: "Arts. 75, 76, 77, 88, 91, 92, 93, 97, 100 del Codigo de Trabajo (Ley 16-92); Ley 172-13 sobre Proteccion de Datos Personales"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Comunicaciones-Terminacion-DGT-48h]]"
---

# ADR 025: Comunicaciones Formales de Terminación Laboral DGT en Plazo Fatal de 48h (Arts. 77, 91, 92 y 100 CT)

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P0]]
- **Dominio**: Terminación Laboral, Derecho Procesal Laboral Dominicano, Notificaciones Ministeriales DGT, Generación Vectorial de Cartas Oficiales en PDF, Cálculo de Plazos Fatales Hábiles
- **Especificación Funcional**: [[Spec - Comunicaciones-Terminacion-DGT-48h]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El Código de Trabajo de la República Dominicana (Ley 16-92) impone un plazo fatal, estricto y de orden público de **48 horas laborales** para participar al Departamento de Trabajo (DGT) o a la autoridad local que ejerza sus funciones la terminación del contrato de trabajo:
  - **Art. 77 CT (Desahucio)**: El empleador que ejerza el desahucio debe comunicarlo a la autoridad local de trabajo en las 48 horas siguientes a la participación dada al trabajador.
  - **Arts. 91 y 92 CT (Despido Justificado)**: El empleador debe comunicar el despido con indicación de su causa al Departamento de Trabajo dentro de las 48 horas de haberlo hecho al trabajador. Conforme al Art. 92 CT, la causa comunicada a la DGT adquiere **inmutabilidad procesal absoluta**: en el juicio laboral no se admitirán al empleador causas distintas de las expresadas en dicha comunicación.
  - **Art. 93 CT (Presunción de Despido Injustificado)**: El despido que no haya sido comunicado a la autoridad de trabajo en el término de 48 horas previsto en el Art. 91 se reputa formalmente desprovisto de justa causa, condenando indefectiblemente al empleador al pago íntegro de preaviso y cesantía (Arts. 76 y 80 CT), más salarios caídos a título de daños y perjuicios (Art. 95 CT).
  - **Art. 100 CT (Dimisión Obrera)**: El empleador debe comunicar a la autoridad local la recepción de la dimisión en el término de 48 horas, resguardando la fecha fehaciente en que la empresa fue notificada.
- `[Seguro]` La jurisprudencia constante de la Suprema Corte de Justicia (SCJ) ha ratificado que el cómputo de las 48 horas ministeriales comprende días hábiles laborables; si el término fatal vence en sábado, domingo o día de fiesta nacional legal, el plazo se prorroga legalmente hasta las 12:00 meridiano del primer día hábil subsiguiente.
- `[Seguro]` En la versión actual de CheckIn, el modelo `TerminationNovedad` incorporado en la Etapa 3A (ADR 020) posee campos base (`communicationBaseAt`, `communicationDeadlineAt`, `causeCode`, `causeLockedAt`), pero carece del motor determinista de cálculo de días hábiles dominicanos, del generador vectorial de cartas formales membretadas, del semáforo reactivo con cuenta regresiva en Bento Grid y del registro auditable de radicación física ministerial con escaneo de sello.
- `[Probable]` La automatización del cálculo de vencimiento temporal considerando la zona horaria `America/Santo_Domingo` (UTC-4) y el calendario de feriados oficiales de la empresa reducirá a 0% las pérdidas de demandas laborales por caducidad procesal o inobservancia del Art. 91 CT.
- `[Especulando]` La generación instantánea en PDF de cartas pre-estructuradas con la transcripción legal de los 19 ordinales del Art. 88 CT ahorrará más de 3 horas de redacción legal por cada terminación y blindará a las empresas contra rectificaciones o contradicciones ante los tribunales de trabajo.

---

## 2. Decisión Arquitectónica

Se aprueba la construcción del subsistema integral de **Comunicaciones Formales de Terminación DGT en Plazo de 48 Horas**, articulado en cuatro capas técnicas de alto desacoplamiento y alta resiliencia:

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación (Bento Layout & Baseline UI)"]
        NV_LIST["/admin/novedades (Listado General)\n- Semáforo DGT reactivo (Container Queries)\n- Contador regresivo en tiempo real"]
        NV_CARD["TerminationDetailView (Tarjeta Bento)\n- Badge de estado DGT\n- Botón Generar Carta Oficial\n- Botón Registrar Depósito"]
        DLG_CAUSE["LegalCauseModal (<dialog> Baseline nativo)\n- Selector 19 ordinales Art. 88 / Art. 97\n- Advertencia inmutabilidad Art. 92 CT\n- Validación de hechos >= 50 caracteres"]
        DLG_FILING["DgtFilingModal (<dialog> Baseline nativo)\n- Registro fecha/hora depósito\n- Sede local DGT y recibo\n- Adjunto escaneo sello"]
    end

    subgraph Actions ["2. Capa de Server Actions y Route Handlers"]
        STREAM_EP["GET /api/admin/novedades/[id]/carta-dgt/pdf\nStreaming de Carta PDF Oficial"]
        SA_REGISTER["registerDgtFilingAction\n(Registro formal de depósito DGT)"]
        SA_CALC["recalculateDeadlineAction\n(Auditoría y recálculo administrativo)"]
    end

    subgraph Domain ["3. Capa de Dominio Puro (Determinista e Inmutable)"]
        CALC_ENG["dgt-deadline-calculator.ts\n- Cómputo 48h hábiles AST (UTC-4)\n- Exclusión sábados, domingos y feriados\n- Corte ministerial 12:00 m si prorroga\n- Semáforo: OK | WARNING_24H | OVERDUE"]
        CAUSES_CAT["dgt-legal-causes.ts\n- Catálogo taxativo 19 ordinales Art. 88 CT\n- Catálogo ordinales Art. 97 CT\n- Textos legales inmutables"]
        PDF_ENG["dgt-termination-pdf.ts (PDFKit)\n- Membrete formal DGT (Letter)\n- Tipos: Desahucio, Despido, Dimisión\n- Declaración de inmutabilidad procesal\n- Casilla física de sello ministerial"]
    end

    subgraph Persistence ["4. Capa de Datos (Prisma / PostgreSQL Multi-Tenant)"]
        TN[("TerminationNovedad\n- communicationBaseAt\n- communicationDeadlineAt\n- causeCode, causeLockedAt\n- dgtReceiptNumber, dgtLocalOffice\n- dgtScanKey, dgtFilingStatus")]
        HOL[("Holiday\n- date, name, companyId")]
        AUD[("AuditLog\n- Trazabilidad de generación y radicación")]
    end

    NV_LIST --> NV_CARD
    NV_CARD --> DLG_CAUSE
    NV_CARD --> DLG_FILING
    NV_CARD --> STREAM_EP

    DLG_CAUSE --> STREAM_EP
    DLG_FILING --> SA_REGISTER

    STREAM_EP --> PDF_ENG
    SA_REGISTER --> CALC_ENG

    PDF_ENG --> CAUSES_CAT
    CALC_ENG --> HOL

    SA_REGISTER --> TN
    SA_REGISTER --> AUD
    STREAM_EP --> AUD
```

### 2.1 Flujo Secuencial: Generación de Carta de Despido Justificado e Inmutabilidad Causal (Arts. 91-92 CT)

```mermaid
sequenceDiagram
    autonumber
    actor HR as Encargado RRHH / Asesor Legal
    participant Modal as LegalCauseModal (<dialog>)
    participant Action as Server Action / Route Handler
    participant Calc as dgt-deadline-calculator.ts
    participant Causes as dgt-legal-causes.ts
    participant PDF as dgt-termination-pdf.ts (PDFKit)
    participant DB as Prisma (TerminationNovedad)

    HR->>Modal: Abre formulario de redacción de causas Art. 91 CT
    Modal->>Causes: Carga catálogo de los 19 ordinales del Art. 88 CT
    HR->>Modal: Selecciona ordinal(es), redacta hechos y marca checkbox inmutabilidad Art. 92
    HR->>Modal: Confirma generación de carta oficial
    Modal->>Action: GET /api/admin/novedades/:id/carta-dgt/pdf?causes=...
    Action->>DB: Verifica sesión (requireManager) y aislamiento multi-tenant
    Action->>DB: Bloquea causal en novedad si no estaba fijada (causeLockedAt = now)
    Action->>Calc: Verifica plazo fatal de 48h hábiles
    Action->>PDF: Compila Carta Formal membretada Letter en streaming
    PDF-->>Action: Stream binario PDF (Buffer)
    Action-->>HR: Descarga inmediata (Content-Disposition: inline, <= 1.5s)
    HR->>HR: Imprime en 2 copias para firma patronal y depósito físico ministerial
```

### 2.2 Flujo Secuencial: Registro de Radicación y Sello DGT

```mermaid
sequenceDiagram
    autonumber
    actor HR as Encargado RRHH
    participant FilingModal as DgtFilingModal (<dialog>)
    participant Action as registerDgtFilingAction
    participant Calc as dgt-deadline-calculator.ts
    participant DB as Prisma (TerminationNovedad + AuditLog)

    HR->>FilingModal: Ingresa fecha/hora depósito, oficina DGT, recibo y sube escaneo
    FilingModal->>Action: Invoca Server Action con FormData
    Action->>Action: Valida Magic Bytes del escaneo (PDF/JPG/PNG <= 10MB)
    Action->>Calc: Compara ministryDepositAt vs communicationDeadlineAt
    alt Radicación dentro del plazo (<= deadline)
        Action->>DB: Actualiza novedad: dgtFilingStatus = 'FILED_ON_TIME'
    else Radicación extemporánea (> deadline)
        Action->>DB: Actualiza novedad: dgtFilingStatus = 'FILED_LATE'
    end
    Action->>DB: Registra AuditLog inmutable con hash del escaneo
    Action-->>FilingModal: { ok: true, filingStatus: ... }
    FilingModal-->>HR: Cierra modal y actualiza semáforo a estado auditado
```

### 2.3 Componentes Afectados y Archivos del Proyecto

| Componente / Archivo | Tipo de Cambio | Responsabilidad Principal |
|---|---|---|
| `prisma/schema.prisma` | Modificación | Incorporación de campos DGT aditivos en `TerminationNovedad` (`dgtReceiptNumber`, `dgtLocalOffice`, `dgtScanKey`, `dgtFilingStatus`) y enum `DgtFilingStatus` |
| `src/lib/domain/dgt/dgt-legal-causes.ts` | Creación | Catálogo inmutable de los 19 ordinales del Art. 88 CT y ordinales del Art. 97 CT con tipado estricto |
| `src/lib/domain/dgt/dgt-deadline-calculator.ts` | Creación | Motor de cálculo temporal puro para 48h hábiles en `America/Santo_Domingo` con exclusión de no laborales y feriados |
| `src/lib/domain/dgt/dgt-termination-pdf.ts` | Creación | Compilador vectorial de cartas formales de terminación (Desahucio, Despido, Dimisión) en Letter con `pdfkit` |
| `src/lib/domain/dgt/types.ts` | Creación | Tipos TypeScript, interfaces de cartas, DTOs de radicación y estados de semáforo |
| `src/lib/domain/dgt/validation.ts` | Creación | Esquemas Zod para la redacción de causales, advertencia Art. 92 y registro de depósito |
| `src/app/api/admin/novedades/[id]/carta-dgt/pdf/route.ts` | Creación | Route Handler autenticado para streaming de la carta oficial DGT |
| `src/app/admin/novedades/dgt-actions.ts` | Creación | Server Actions para fijar causales, registrar radicación DGT y auditoría |
| `src/components/dgt/dgt-deadline-badge.tsx` | Creación | Componente semáforo visual reactivo con CSS Container Queries |
| `src/components/dgt/dgt-legal-cause-dialog.tsx` | Creación | Modal `<dialog>` accesible para selección de ordinales y relación fáctica de hechos |
| `src/components/dgt/dgt-filing-dialog.tsx` | Creación | Modal `<dialog>` accesible para captura de expediente, sello y escaneo ministerial |

---

## 3. Decisión de Stack Visual, UI y Contratos de Rendimiento

En estricta observancia del Design System de CheckIn (Tailwind CSS 4), la hipótesis validada `[HV-FE-001]` registrada en `Aprendizajes/Hipotesis-Validadas.md` y la directriz TÊTE 360:

### 3.1 Contratos de Rendimiento Estricto

- **Cálculo de Deadline Temporal (`calculateDgt48hDeadline`)**: Tiempo de ejecución $\le 5\text{ ms}$ en servidor y cliente para $N=30$ feriados evaluados.
- **Generación Vectorial de la Carta en PDF (`dgt-termination-pdf.ts`)**: Tiempo de compilación binaria completa $\le 1.5\text{ s}$ en entorno serverless/Edge.
- **Time to First Byte (TTFB) del Streaming**: $\le 200\text{ ms}$ tras autorización de sesión.
- **Límite de memoria en compilación**: $\le 20\text{ MB}$ de footprint por documento.

### 3.2 Compatibilidad Baseline (Widely Available) y Componentes Nativos

En cumplimiento de `[HV-FE-001]`, queda expresamente **prohibido importar modales basados en JavaScript** (`@radix-ui/react-dialog`, `react-modal`) o polyfills de observadores de contenedor:

1. **Modales y Diálogos**:
   - Se implementan exclusivamente sobre el elemento nativo HTML5 `<dialog>` utilizando `.showModal()`, evento `close`, backdrop con `::backdrop` estilizado en Tailwind v4 (`backdrop:bg-black/60 backdrop:backdrop-blur-sm`) y manejo nativo de foco y tecla `Escape`.
2. **Semáforo y Tarjetas Responsivas**:
   - Se implementan mediante **CSS Container Queries** nativas (`@container (min-width: 320px)`), permitiendo que el semáforo adapte su jerarquía visual (modo badge compacto vs. modo tarjeta expandida con cuenta regresiva) según el ancho de su contenedor en el Bento Grid, sin necesidad de listeners JS de ventana ni `ResizeObserver`.
3. **Advertencias Legales Flotantes**:
   - Tooltips y avisos contextuales de jurisprudencia SCJ resueltos con CSS nativo o Popover API de Baseline.

### 3.3 Stack Visual, Iconografía Vectorial y Bento Grid

- **Librería de Componentes**: Tailwind CSS 4 con design tokens de CheckIn (`bg-surface`, `border-border`, `text-fg`, colores de riesgo `bg-emerald-500`, `bg-amber-500`, `bg-rose-500`).
- **Suite de Iconografía Vectorial (`lucide-react`)**:
  - `Clock`: Indicador de cuenta regresiva y plazo 48h.
  - `AlertTriangle`: Alerta de advertencia $\le 24\text{ h}$ (Semáforo Amarillo).
  - `ShieldAlert`: Alerta de plazo caducado / inoponibilidad (Semáforo Rojo).
  - `FileCheck2`: Acción de generar carta oficial en PDF.
  - `Stamp`: Registro formal de depósito ministerial con sello.
  - `Scale`: Inmutabilidad procesal Art. 92 CT.
- **Layout Shell**:
  - Bento Card de criticidad en `/admin/novedades`: Despliega métricas de:
    - *Terminaciones en Plazo 48h Activo*.
    - *Urgentes (<24h restantes)*.
    - *Vencidas sin Depósito (Riesgo Legal Art. 93 CT)*.
    - *Radicadas a Tiempo*.

### 3.4 Autorización Explícita de Dependencias

Se autoriza expresamente a `frontend-dev` a utilizar las dependencias ya instaladas en el repositorio:
- `lucide-react`
- `tailwindcss` (v4)
- `react`, `react-dom`
- `pdfkit` y `@types/pdfkit` (lado servidor para compilación de documentos).
Queda prohibida la instalación de nuevas dependencias NPM para modales, fechas o generadores PDF alternativos.

---

## 4. Alternativas Descartadas

| Alternativa Evaluada | Causa de Descarte y Justificación Técnica Objetiva |
|---|---|
| **Cómputo simple de 48 horas continuas (ej. `addHours(date, 48)`)** | `[Seguro]` Descartado categóricamente. Viola la jurisprudencia unificada de la Corte de Casación Laboral dominicana. Computar sábados, domingos o feriados ocasionaría que el sistema marque como "vencido" un plazo que legalmente se encuentra vigente, o induciría al empleador a error de caducidad. |
| **Generación de cartas mediante plantillas HTML convertidas por Headless Chrome (Puppeteer)** | `[Seguro]` Descartado. Requiere binarios Chromium de más de 150 MB, incompatible con tiempos de arranque en frío en Netlify Functions / AWS Lambda y consumo de memoria $>300\text{ MB}$. `pdfkit` compila vectorialmente en $<150\text{ ms}$ con $<15\text{ MB}$ de RAM. |
| **Almacenamiento del escaneo ministerial en columna `bytea` de PostgreSQL** | `[Seguro]` Descartado. Almacenar PDFs escaneados de sellos ministeriales de hasta 10 MB degrada la base de datos relacional y satura la réplica de Supabase. Se utiliza el bucket privado de almacenamiento seguro con streaming auditado. |
| **Permitir edición o variación de la causa del despido después del primer depósito** | `[Seguro]` Descartado por mandato del Art. 92 CT. La causa debe quedar bloqueada inmutablemente (`causeLockedAt`) una vez emitida la comunicación ministerial para evitar indefensión probatoria en el tribunal. |

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1 Modificaciones al Esquema Prisma (`prisma/schema.prisma`)

```prisma
// ==========================================
// NUEVO ENUM: Estado de Radicación Ministerial DGT
// ==========================================
enum DgtFilingStatus {
  PENDING_DEPOSIT   // Comunicación entregada al empleado, pendiente de radicar en DGT
  FILED_ON_TIME     // Radicado en la DGT dentro de las 48h hábiles legales
  FILED_LATE        // Radicado extemporáneamente (con riesgo de Art. 93 CT)
  EXPIRED           // Plazo de 48h hábiles vencido sin constancia de depósito
}

// ==========================================
// ACTUALIZACIÓN ADITIVA: Modelo TerminationNovedad
// ==========================================
// En TerminationNovedad se adicionan los siguientes campos:
// model TerminationNovedad {
//   ...
//   // Campos DGT (ADR 025):
//   dgtReceiptNumber        String?          // Número de recibo o radicación asignado por la DGT (ej. DGT-2026-84920)
//   dgtLocalOffice          String?          // Representación Local de Trabajo (ej. "Distrito Nacional - Centro de los Héroes")
//   dgtScanKey              String?          // Clave de almacenamiento del comprobante escaneado con sello
//   dgtFilingStatus         DgtFilingStatus? @default(PENDING_DEPOSIT)
//   ...
//   @@index([companyId, dgtFilingStatus, communicationDeadlineAt])
// }
```

### 5.2 Contrato Motor de Cálculo: `calculateDgt48hDeadline`

- **Firma TypeScript**:
  ```typescript
  export interface DgtDeadlineResult {
    deadline: Date;
    isExtendedByHolidayOrWeekend: boolean;
    hoursRemaining: number;
    businessHoursRemaining: number;
    status: "OK" | "WARNING_24H" | "OVERDUE";
    extensionReason?: string;
  }

  export function calculateDgt48hDeadline(
    communicatedAt: Date,
    holidays: Array<{ date: string; name: string }>,
    now?: Date
  ): DgtDeadlineResult;
  ```

- **Invariantes del Algoritmo**:
  1. Zona horaria de referencia: `America/Santo_Domingo` (UTC-4 permanente).
  2. Días no laborables ministeriales: Sábados (desde 12:00 m o día completo) y Domingos (día completo).
  3. Feriados oficiales: Lista de fechas `YYYY-MM-DD` donde la ventanilla ministerial permanece cerrada.
  4. Cómputo de 48 horas hábiles:
     - Si la comunicación ocurre un Martes 10:00 AM $\rightarrow$ Vence Jueves 10:00 AM (48h hábiles corridas).
     - Si la comunicación ocurre un Jueves 03:00 PM $\rightarrow$ Primeras 24h vencen Viernes 03:00 PM; las siguientes 24h hábiles saltan Sábado y Domingo, venciendo el Lunes hábil subsiguiente a las 03:00 PM (o corte de 12:00 m según SCJ si la jornada ministerial venció).
     - Si el vencimiento exacto cae en día inhábil (ej. Domingo) o feriado oficial $\rightarrow$ Se traslada al primer día hábil subsiguiente a las 12:00 meridiano (corte de gracia ministerial SCJ).

### 5.3 Contrato de Catálogo Legal: `src/lib/domain/dgt/dgt-legal-causes.ts`

```typescript
export interface LegalCauseItem {
  code: string;
  article: "ART_88" | "ART_97";
  ordinal: number;
  shortTitle: string;
  legalText: string;
}

export const ART_88_DISMISSAL_CAUSES: readonly LegalCauseItem[] = [
  {
    code: "ART_88_ORD_1",
    article: "ART_88",
    ordinal: 1,
    shortTitle: "Error o engaño en condiciones o certificados falsos",
    legalText: "Por haber inducido en error al empleador pretendiendo tener condiciones o conocimientos que no posee, o presentándole referencias o certificados falsos..."
  },
  {
    code: "ART_88_ORD_2",
    article: "ART_88",
    ordinal: 2,
    shortTitle: "Incapacidad e ineficiencia manifiesta",
    legalText: "Por ejecutar el trabajador el trabajo en forma que demuestre su incapacidad e ineficiencia, salvo que haya sido contratado a prueba..."
  },
  // ... Ordinales 3 al 19 exhaustivos y tipados taxativamente ...
  {
    code: "ART_88_ORD_19",
    article: "ART_88",
    ordinal: 19,
    shortTitle: "Falta grave a las obligaciones contractuales",
    legalText: "Por falta grave a las obligaciones que el contrato impone al trabajador."
  }
] as const;

export const ART_97_RESIGNATION_CAUSES: readonly LegalCauseItem[] = [
  // Ordinales 1 al 13 de Dimisión Justificada por el Trabajador
] as const;
```

### 5.4 Contrato Endpoint REST de Streaming: `GET /api/admin/novedades/[id]/carta-dgt/pdf`

- **Método**: `GET`
- **Ruta**: `/api/admin/novedades/{id}/carta-dgt/pdf`
- **Query Params**:
  - `documentType`: `"DESAHUCIO"` | `"DESPIDO_JUSTIFICADO"` | `"DIMISION_OBRERA"` (opcional, si no se indica se deduce de `TerminationNovedad.type`).
  - `noticeMode`: `"WORKED"` | `"OMITTED"` (solo para desahucio).

#### Cabeceras de Solicitud (Request):
- `Cookie`: Sesión cifrada activa (`requireManager`).

#### Respuesta Exitosa (200 OK - Streaming Binario):
```http
HTTP/1.1 200 OK
Content-Type: application/pdf
Content-Disposition: inline; filename="Carta_DGT_Art91_DO2026_0042.pdf"
Cache-Control: private, no-store, must-revalidate
X-Content-Type-Options: nosniff
Content-Security-Policy: default-src 'none'; sandbox
```

#### Respuestas de Error Tipadas:
##### 400 Bad Request (JSON):
```json
{
  "error": "MISSING_LEGAL_CAUSES",
  "message": "Para generar la carta de despido justificado (Art. 91 CT) es obligatorio seleccionar al menos un ordinal del Art. 88 CT y describir los hechos fácticos con mínimo 50 caracteres."
}
```

##### 403 Forbidden (JSON):
```json
{
  "error": "FORBIDDEN",
  "message": "No posee privilegios de Recursos Humanos o Administración para emitir cartas oficiales DGT."
}
```

##### 404 Not Found (JSON):
```json
{
  "error": "NOT_FOUND",
  "message": "La novedad de terminación solicitada no existe o pertenece a otra organización."
}
```

### 5.5 Contratos de Server Actions (`src/app/admin/novedades/dgt-actions.ts`)

#### 1. `registerLegalCausesAction`
- **Firma**:
  ```typescript
  export async function registerLegalCausesAction(input: {
    novedadId: string;
    ordinalCodes: string[];
    factualDescription: string;
    acknowledgedInmutability: boolean;
  }): Promise<{ ok: true; causeLockedAt: Date } | { ok: false; error: string; fieldErrors?: Record<string, string> }>
  ```
- **Esquema de Validación Zod**:
  - `ordinalCodes`: Array con mínimo 1 código válido de `ART_88_DISMISSAL_CAUSES`.
  - `factualDescription`: String de 50 a 5,000 caracteres.
  - `acknowledgedInmutability`: Booleano estricto `true`.

#### 2. `registerDgtFilingAction`
- **Firma**:
  ```typescript
  export async function registerDgtFilingAction(
    formData: FormData
  ): Promise<{ ok: true; filingStatus: DgtFilingStatus; minutesDelta: number } | { ok: false; error: string }>
  ```
- **Parámetros FormData**:
  - `novedadId`: string (ID de la novedad).
  - `depositAt`: string ISO (fecha y hora en que se depositó físicamente en la DGT).
  - `localOffice`: string (nombre de la sede o inspectoría local).
  - `receiptNumber`: string opcional (número de radicación o recibido).
  - `scanFile`: File binario ($\le 10\text{ MB}$, extensiones `.pdf`, `.jpg`, `.jpeg`, `.png`).

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Aislamiento Multi-Tenant Estricto**:
   - Cada consulta o mutación sobre `TerminationNovedad` o `Holiday` valida obligatoriamente `where: { id, companyId: session.companyId }`.
   - Se oculta la existencia de expedientes ajenos mediante respuestas `404 Not Found`.

2. **Inmutabilidad Procesal Absoluta (Art. 92 CT)**:
   - Una vez registrada la causal y generada la primera comunicación oficial, se fija el timestamp `causeLockedAt`.
   - El sistema rechaza cualquier mutación posterior de las causales o la relación fáctica de hechos por parte de cualquier usuario (incluidos administradores), salvo reapertura expresamente auditada con motivo fundado que invalide y genere un nuevo expediente.

3. **Protección de Datos Personales (Ley 172-13)**:
   - Máscara de Cédula de Identidad y Electoral en vistas no administrativas (`***-****123-4`).
   - El contenido de las cartas contiene datos altamente sensibles (causas de despido, alegatos de faltas). Las descargas quedan registradas en `AuditLog` con IP, fecha, hora y usuario solicitante.

4. **Validación Antimalware en Adjuntos de Radicación**:
   - El comprobante con sello escaneado pasa por inspección de Magic Bytes binarios (firmas `%PDF-`, `\xFF\xD8\xFF`, `\x89PNG`).
   - Se bloquea la ejecución de scripts en streaming sirviendo con cabeceras `Content-Security-Policy: default-src 'none'; sandbox` y `X-Content-Type-Options: nosniff`.

5. **Gobernanza Nivel 3 (Humano en el Bucle)**:
   - Prohibido el cierre o anulación automática de terminaciones sin intervención expresa de un usuario con rol de Administrador o Gestión Humana.

---

## 7. Plan de Implementación Técnica (Tareas Atómicas por Rol)

### Tareas Asignadas a `backend-dev`:

- [ ] **Tarea B1 (Migración Prisma y Modelado DGT)**:
  - Incorporar en `prisma/schema.prisma` el enum `DgtFilingStatus` y los 4 campos aditivos en `TerminationNovedad` (`dgtReceiptNumber`, `dgtLocalOffice`, `dgtScanKey`, `dgtFilingStatus`).
  - Ejecutar `prisma db push` / generar migración SQL y correr `prisma generate`.

- [ ] **Tarea B2 (Catálogo Legal y Motor de Plazo 48h)**:
  - Crear `src/lib/domain/dgt/types.ts` con definiciones de interfaces, estados del semáforo y DTOs.
  - Crear `src/lib/domain/dgt/dgt-legal-causes.ts` con los 19 ordinales taxativos del Art. 88 CT y ordinales del Art. 97 CT con textos literales exactos.
  - Crear `src/lib/domain/dgt/dgt-deadline-calculator.ts` con la función pura `calculateDgt48hDeadline`, manejando zona `America/Santo_Domingo` (UTC-4), saltos de fin de semana y feriados oficiales, y hora de corte ministerial 12:00 m.

- [ ] **Tarea B3 (Compilador Vectorial PDF de Cartas DGT)**:
  - Crear `src/lib/domain/dgt/dgt-termination-pdf.ts` utilizando `pdfkit`:
    - Layout tamaño Carta (Letter) formal dirigido al Representante Local de Trabajo / DGT.
    - Modo Desahucio (Art. 77 CT) con especificación de preaviso otorgado u omitido.
    - Modo Despido Justificado (Arts. 91-92 CT) con inserción de ordinales, hechos y leyenda de inmutabilidad procesal.
    - Modo Dimisión Obrera (Art. 100 CT) con constancia de recepción patronal.
    - Bloque de firmas y recuadro reservado para sello y fecha de recepción de la DGT.

- [ ] **Tarea B4 (Route Handler de Streaming y Server Actions)**:
  - Crear `src/app/api/admin/novedades/[id]/carta-dgt/pdf/route.ts` con autorización `requireManager` y streaming binario seguro.
  - Crear `src/app/admin/novedades/dgt-actions.ts` implementando `registerLegalCausesAction` y `registerDgtFilingAction` con subida segura del escaneo a almacenamiento y registro en `AuditLog`.

---

### Tareas Asignadas a `frontend-dev`:

- [ ] **Tarea F1 (Componente Semáforo Reactivo con Container Queries)**:
  - Crear `src/components/dgt/dgt-deadline-badge.tsx` utilizando CSS Container Queries:
    - Modo Compacto: Badge de color (Verde >24h, Amarillo $\le 24\text{ h}$, Rojo Vencido) con horas restantes.
    - Modo Expandido: Tarjeta con fecha límite exacta, indicador de prórroga por fin de semana/feriado y estado de radicación.

- [ ] **Tarea F2 (Modales Accesibles `<dialog>` Baseline Nativo)**:
  - Crear `src/components/dgt/dgt-legal-cause-dialog.tsx`:
    - Construido sobre `<dialog>` nativo de HTML5.
    - Selector múltiple de ordinales del Art. 88 CT.
    - Textarea con contador de caracteres (mínimo 50).
    - Banner de advertencia del Art. 92 CT sobre inmutabilidad.
    - Checkbox obligatorio de aceptación de inmutabilidad.
  - Crear `src/components/dgt/dgt-filing-dialog.tsx`:
    - Modal `<dialog>` para ingresar fecha/hora de radicación, sede DGT, número de recibo y zona drag-and-drop nativa para comprobante escaneado.

- [ ] **Tarea F3 (Integración en Vistas de Novedades y Bento Grid)**:
  - Actualizar la tabla general `/admin/novedades` incorporando la columna "Plazo DGT 48h" con el semáforo.
  - Actualizar la vista de detalle de novedad de terminación con la tarjeta Bento de estado DGT, botón de "Descargar Carta DGT" y botón de "Registrar Radicación Ministerial".

---

### Tareas Asignadas a `qa-engineer`:

- [ ] **Tarea Q1 (Pruebas Unitarias del Motor de Cálculo Temporal)**:
  - Verificar caso de terminación en día hábil ordinario (Martes $\rightarrow$ Jueves 48h exactas).
  - Verificar extensión de plazo por fin de semana (Jueves $\rightarrow$ Lunes hábil subsiguiente).
  - Verificar extensión por feriado dominicano oficial interpuesto (ej. 26 de enero o feriado trasladado por Ley 139-97).
  - Verificar que el cálculo ejecute en $\le 5\text{ ms}$.

- [ ] **Tarea Q2 (Pruebas de Generación y Streaming de PDF)**:
  - Comprobar que el PDF se genera en $\le 1.5\text{ s}$ en Letter con márgenes simétricos.
  - Validar inclusión textual correcta de los 19 ordinales y hechos alegados.
  - Validar cabeceras de seguridad HTTP (`nosniff`, `sandbox`, `private, no-store`).

- [ ] **Tarea Q3 (Auditoría Baseline Nativo y Doble QA)**:
  - Ejecutar `npx modern-web-guidance@latest legacy-scan .` garantizando cero librerías pesadas de modales obsoletas.
  - Verificar accesibilidad WCAG 2.1 AA en `<dialog>` (foco inicial, retorno de foco, cierre con `Escape`).
  - Validar blindaje multi-tenant cruzado (intento de descarga con ID de otra empresa retorna `404 Not Found`).
  - Emitir la certificación formal de Doble QA.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Nivel de Impacto | Probabilidad | Estrategia de Mitigación Arquitectónica |
|---|:---:|:---:|---|
| **Discrepancia en hora de corte de ventanilla ministerial según localidad** | Alto | Media | Se establece por defecto el criterio jurisprudencial más estricto de la SCJ (12:00 m del siguiente día hábil), alertando preventivamente al usuario en UI. |
| **Pérdida de inmutabilidad causal por ediciones posteriores del usuario** | Crítico | Baja | Se bloquea el registro con `causeLockedAt` inmutable tras la emisión de la carta; la base de datos y la API rechazan mutaciones posteriores. |
| **Carga de archivos maliciosos en el comprobante del sello** | Alto | Media | Validación estricta de extensiones y Magic Bytes en el servidor; archivos almacenados fuera de la raíz web y servidos con sandbox CSP. |
| **Sobrecarga de memoria en servidor por generación masiva de PDFs** | Medio | Baja | Uso de `pdfkit` en modo stream canalizado directamente a la respuesta HTTP, sin buffers intermedios innecesarios. |

---

ADR 025 formulado y listo para ejecución continua bajo gobernanza TÊTE 360.
