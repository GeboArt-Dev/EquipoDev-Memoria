---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "035"
estado: aprobado
aprobado_por: "Aprobado por el Dueño"
fecha: 2026-11-19
p1_backlog: 1
normativa_laboral: "Arts. 42, 47, 88 Ord. 11 y 12, 196 y 211 del Código de Trabajo de la República Dominicana (Ley 16-92); Jurisprudencia Laboral de la Suprema Corte de Justicia (SCJ); Principio de Inalterabilidad Salarial; Régimen Probatorio de Testigos Patronales"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Regimen-Disciplinario-Progresivo-Amonestaciones]]"
---

# ADR 035: Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 del Código de Trabajo RD)

- **Estado**: Aprobado por el Dueño
- **Fecha**: 2026-11-19
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P1]]
- **Dominio**: Cumplimiento Laboral Dominicano, Régimen Disciplinario Progresivo, Facultad Sancionadora Patronal (Art. 42 CT), Obligaciones y Prohibiciones del Trabajador (Art. 47 CT), Justificación de Despido (Art. 88 Ord. 11 y 12 CT), Prohibición de Multas Salariales (Arts. 196 y 211 CT), Fe Pública con Testigos Patronales ante Negativa de Firma, Compilación Vectorial PDFKit (Exactamente 1 Página Carta), Hash Criptográfico SHA-256 de No-Repudio, Primitivas Web Baseline (`<dialog>`, `@container`)
- **Especificación Funcional**: [[Spec - Regimen-Disciplinario-Progresivo-Amonestaciones]]

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` **Facultad de Dirección y Disciplina Patronal (Art. 42 CT)**: El Artículo 42 del Código de Trabajo de la República Dominicana (Ley No. 16-92) otorga al empleador la facultad directiva para organizar el trabajo y mantener el orden y la disciplina interna en la empresa. No obstante, este poder disciplinario está estrictamente subordinado al debido proceso legal y a la prohibición de arbitrariedad, requiriendo que toda sanción se fundamente en faltas reglamentarias o legales debidamente comprobadas.
- `[Seguro]` **Obligaciones y Prohibiciones del Trabajador (Art. 47 CT)**: El Artículo 47 prohíbe taxativamente a los trabajadores faltar al trabajo o presentarse con retraso sin causa justificada o sin permiso del empleador (Ord. 1), así como desobedecer las instrucciones legítimas de la administración (Ord. 9).
- `[Seguro]` **Doctrina Probatoria Vinculante de la Suprema Corte de Justicia (SCJ)**: Para ejercer válidamente el despido disciplinario sin preaviso ni cesantía bajo el Artículo 88 del Código de Trabajo:
  1. *Impuntualidad reiterada (Art. 88 Ord. 12 CT)*: "Por presentarse el trabajador a sus labores con retraso considerable y de manera reiterada, **no obstante las advertencias hechas por el empleador o sus representantes**". La Tercera Sala de la Suprema Corte de Justicia (Sentencia No. 24 del 18 de agosto de 2004, B.J. 1125; Sentencia del 21 de noviembre de 2012, B.J. 1224) ha sentado el criterio jurisprudencial firme de que el empleador **tiene la carga probatoria inexcusable de demostrar por escrito las advertencias previas**. El simple registro de tardanzas no basta para justificar el despido; si no constan amonestaciones previas formalmente comunicadas, el despido se declara injustificado, condenando a la empresa a pagar el preaviso, el auxilio de cesantía y hasta seis meses de salarios caídos (Art. 95 CT).
  2. *Inasistencias injustificadas (Art. 88 Ord. 11 CT)*: "Por faltar el trabajador a sus labores por dos días consecutivos o dos días en un mismo mes sin causa justificada o sin permiso del empleador".
- `[Seguro]` **Prohibición Legal Taxativa de Multas y Deducciones Salariales Punitivas (Arts. 196 y 211 CT)**:
  - El Artículo 196 del Código de Trabajo consagra el principio de inalterabilidad y pago íntegro del salario en moneda de curso legal. Queda absolutamente prohibido aplicar multas, sanciones pecuniarias o descuentos punitivos sobre el sueldo.
  - El Artículo 211 tipifica las retenciones indebidas de salario como delito penal laboral pasible de sanciones correccionales y multas de hasta cinco salarios mínimos.
  - La única consecuencia económica legal de las tardanzas o ausencias injustificadas es el **no pago estricto de las horas o jornadas no trabajadas**; cualquier retención adicional constituye fraude laboral y expone al empleador a demandas de dimisión justificada (Art. 96 CT) y litigios penales.
- `[Seguro]` **Valor Probatorio de Testigos Patronales ante Negativa de Firma**: Cuando un colaborador incurre en falta disciplinaria y se rehúsa deliberadamente a firmar la amonestación en señal de recibo, la jurisprudencia unificada de la SCJ otorga plena validez probatoria al acta o constancia firmada por dos (2) testigos presenciales patronales con mención expresa de sus nombres y números de Cédula de Identidad y Electoral, acreditando la entrega formal y la negativa del trabajador.
- `[Probable]` La ausencia en CheckIn de un subsistema automatizado de amonestaciones escritas provoca que las empresas gestionen los incumplimientos de forma dispersa, verbal o mediante memorandos desestandarizados que son sistemáticamente invalidados en los juzgados de trabajo por falta de rigor formal, ambigüedad en los hechos o desfasaje con los registros biométricos.
- `[Probable]` La detección asistida de umbrales críticos ($\ge 3$ tardanzas en 30 días o $\ge 2$ inasistencias en el mes) articulada directamente con los marcajes biométricos de `Punch` y turnos publicados de `PublishedShift` reduce a menos de 60 segundos el tiempo de emisión de una amonestación blindada jurídicamente.
- `[Especulando]` La incorporación de un hash criptográfico SHA-256 en el pie de página del documento PDF oficial disuade alteraciones posteriores y provee trazabilidad irrefutable tanto en audiencias preliminares de conciliación ante el Ministerio de Trabajo (DGT) como en los tribunales laborales.

---

## 2. Decisión Arquitectónica

Se aprueba el diseño e implementación del subsistema de **Régimen Disciplinario Progresivo y Amonestaciones Escritas (Arts. 42 y 47 CT)**. La arquitectura se organiza en cuatro capas modulares y desacopladas:

1. **Capa de Modelo y Persistencia Relacional (Prisma / PostgreSQL)**:
   - Nuevo modelo `DisciplinaryNotice` con tipado estricto de niveles sancionatorios (`DisciplinaryNoticeLevel`), causales de infracción (`DisciplinaryInfractionType`) y estados de notificación (`DisciplinaryAckStatus`).
   - Aislamiento multi-tenant forzoso por `companyId` con claves foráneas e índices compuestos para consultas eficientes en expediente del empleado y auditorías.
   - Detalle fáctico inmutable encapsulado en campo JSON `factualDates` con validación Zod en tiempo de ejecución.
   - Hash criptográfico SHA-256 calculado sobre el payload fáctico normalizado.

2. **Capa de Dominio Disciplinario (`src/lib/domain/disciplinary/`)**:
   - `disciplinary-types.ts`: Tipos TypeScript rigurosos para infracciones fácticas, sugerencias automáticas, payloads de creación, respuestas de previsualización y metadatos de testigos.
   - `disciplinary-engine.ts`:
     * Motor de detección y análisis de recurrencia en ventana móvil (30 días para faltas recientes; 180 días / 6 meses para historial previo de amonestaciones según SCJ).
     * Detección de tardanzas contrastando marcajes `Punch` aprobados contra turnos `PublishedShift` considerando la tolerancia vigente de la sucursal (`toleranceMin`).
     * Detección de inasistencias injustificadas identificando turnos programados sin marcaje de entrada y sin aprobación de permisos/licencias en `Request`.
     * Algoritmo de escalado progresivo recomendando el nivel adecuado:
       - 0 amonestaciones previas en 6 meses $\rightarrow$ Nivel 2: `FIRST_WRITTEN_WARNING`.
       - 1 amonestación previa activa $\rightarrow$ Nivel 3: `SECOND_WRITTEN_WARNING`.
       - $\ge 2$ amonestaciones previas $\rightarrow$ Nivel 4: `FINAL_WARNING` (Apercibimiento formal Art. 88).
     * Formateador de fechas y horas dominicanas (`America/Santo_Domingo`, UTC-4).
     * Normalizador y depurador anti-multas: bloquea cualquier texto o cálculo que intente aplicar deducciones punitivas.
   - `disciplinary-pdf.ts`:
     * Compilador vectorial in-memory con `pdfkit` que garantiza exactamente una (1) página en tamaño Carta vertical (Letter: 8.5 x 11 pulgadas / 612 x 792 pt).
     * Membrete institucional con Razón Social, RNC dominicano y domicilio de la sucursal.
     * Título formal estandarizado y tipificación legal expresa de los Arts. 42 y 47 CT.
     * Tabla cronológica y fáctica de los incumplimientos (fechas, horas programadas, horas reales y minutos de retraso o estatus de ausencia).
     * Apercibimiento formal de despido justificado bajo el Art. 88 Ord. 11/12 CT sin responsabilidad patronal.
     * Cláusula legal de entrega y recepción que aclara expresamente que la firma acredita la recepción material y no conformidad con las faltas imputadas, garantizando el plazo de 48 horas para descargos por escrito.
     * Bloque dual de firmas: Bloque 1 (Patrono y Colaborador) y Bloque 2 (Testigos patronales por negativa de firma con Nombre, Cédula JCE y Firma).
     * Pie de página con huella SHA-256 y marca temporal oficial.

3. **Capa de Handlers HTTP y Acciones de Servidor (Next.js App Router)**:
   - `GET /api/admin/colaboradores/[id]/amonestaciones`: Listado del historial disciplinario del colaborador con RBAC y aislamiento multi-tenant.
   - `GET /api/admin/colaboradores/[id]/amonestaciones/sugerencia`: Análisis predictivo y precarga fáctica de tardanzas y ausencias detectadas en los últimos 30 días.
   - `POST /api/admin/colaboradores/[id]/amonestaciones`: Emisión de amonestación con validación Zod, persistencia transaccional y registro en `AuditLog`.
   - `GET /api/admin/colaboradores/[id]/amonestaciones/[noticeId]/pdf`: Streaming binario del documento PDF con cabeceras `Content-Disposition: inline` y `Cache-Control: private, no-store`.
   - `PATCH /api/admin/colaboradores/[id]/amonestaciones/[noticeId]/acuse`: Registro formal del acuse de firma del colaborador o constancia de negativa suscrita por testigos patronales.

4. **Capa de Presentación Web Baseline (React Client Components)**:
   - `DisciplinaryModal.tsx`: Diálogo modal accesible implementado con la primitiva estándar `<dialog>` de HTML5 (`[HV-FE-001]`), maquetado con Container Queries (`@container`), foco atrapado y soporte de tecla `Escape`.
   - `DisciplinaryHistorySection.tsx`: Expediente disciplinario en `/admin/colaboradores/[id]` con tarjetas de nivel, estatus de acuse y descarga inmediata de PDF.
   - Insignias de advertencia disciplinaria en `/admin/asistencia` y `/admin/reportes/tardanzas` con botón disparador hacia el modal de emisión asistida.

```mermaid
flowchart TD
    subgraph UI ["1. Capa de Presentación Baseline Web"]
        ASIST["/admin/asistencia\nInsignia de Alerta: Tardanzas/Ausencias"]
        REPORT["/admin/reportes/tardanzas\nAcción: 'Sugerir Amonestación'"]
        PROFILE["/admin/colaboradores/[id]\nExpediente Disciplinario Inmutable"]
        MODAL["DisciplinaryModal (<dialog> Nativo Baseline)\n- Selector de Nivel (1 a 4)\n- Grilla Fáctica de Fechas/Horas\n- Bloque de Testigos Patronales\n- Cero prefijos dark:, Touch Targets >= 44px"]
    end

    subgraph API ["2. Capa de Handlers HTTP (Next.js App Router)"]
        H_SUGG["GET /api/admin/colaboradores/[id]/amonestaciones/sugerencia\n- requireManager() + companyId\n- Detección de umbrales en 30 días"]
        H_LIST["GET /api/admin/colaboradores/[id]/amonestaciones\n- Historial disciplinario ordenado"]
        H_POST["POST /api/admin/colaboradores/[id]/amonestaciones\n- Validación Zod + Anti-multas\n- Inserción DB + AuditLog"]
        H_PDF["GET /api/admin/colaboradores/[id]/amonestaciones/[noticeId]/pdf\n- Streaming binario application/pdf inline\n- Latency budget < 80ms"]
        H_ACK["PATCH /api/admin/colaboradores/[id]/amonestaciones/[noticeId]/acuse\n- Firma colaborador o 2 testigos patronales"]
    end

    subgraph DOMAIN ["3. Capa de Dominio Disciplinario (src/lib/domain/disciplinary/)"]
        D_TYPES["disciplinary-types.ts\n- Interfaces TypeScript, Enums y Schemas Zod"]
        D_ENGINE["disciplinary-engine.ts\n- Detección de tardanzas (punches vs turnos)\n- Detección de inasistencias (ausencias no justificadas)\n- Escalado progresivo de 4 niveles\n- Hash SHA-256 de integridad fáctica"]
        D_PDF["disciplinary-pdf.ts (PDFKit Vectorial)\n- Exactamente 1 Página Carta (612x792 pt)\n- Membrete RNC y Cita Arts. 42/47 CT\n- Cuadro Fáctico de Faltas y Apercibimiento Art. 88\n- Casilla Colaborador + Casillas 2 Testigos SCJ"]
    end

    subgraph DB ["4. Capa de Persistencia y Auditoría (Prisma / PostgreSQL)"]
        M_PUNCH["Punch / PublishedShift / Request\nLectura de marcajes y turnos"]
        M_NOTICE["DisciplinaryNotice\nRegistro Inmutable de Sanción"]
        M_AUDIT["AuditLog\nTrazabilidad de Emisión y Acuse"]
    end

    ASIST --> H_SUGG
    REPORT --> H_SUGG
    PROFILE --> H_LIST
    H_SUGG --> D_ENGINE
    H_POST --> D_ENGINE
    H_POST --> M_NOTICE
    H_POST --> M_AUDIT
    H_PDF --> D_PDF
    H_ACK --> M_NOTICE
    H_ACK --> M_AUDIT
    D_ENGINE --> M_PUNCH
```

---

## 3. Decisión de Stack Visual, UI y Estándares Baseline

En estricto cumplimiento del aprendizaje institucional validado `[HV-FE-001]` y la guía técnica de CheckIn:

1. **Librería de Componentes y Primitivas Baseline**:
   - Adopción mandatoria del elemento estándar `<dialog>` de HTML5 (Baseline Widely Available) para el modal de emisión y tipificación disciplinaria (`DisciplinaryModal.tsx`).
   - Cero dependencias accesorias o librerías externas de modales (prohibido Headless UI, Radix UI o Floating UI).
   - Comportamiento accesible nativo: apertura modal mediante `.showModal()`, cierre mediante `.close()`, captura de foco dentro del diálogo, cierre nativo con tecla `Escape` y retorno automático del foco al elemento disparador.
   - Telón de fondo estilizado con el pseudoelemento estándar `dialog::backdrop` (`background: rgba(15, 23, 42, 0.70); backdrop-filter: blur(4px);`).
2. **Layout Responsivo y CSS Container Queries**:
   - Maquetación interna del modal y del expediente disciplinario basada en **CSS Container Queries (`@container`)**, permitiendo transición fluida de una (1) columna en contenedores estrechos (< 520px) a dos (2) columnas balanceadas en pantallas de escritorio.
   - Touch targets con dimensión mínima de **$44 \times 44\text{ px}$** para botones de acción, checkboxes de faltas fácticas y selectores de nivel.
   - Cero prefijos `dark:`. La interfaz se adhiere a los tokens de diseño institucional corporativo de CheckIn (`slate-900`, `slate-600`, `border-slate-200`, `bg-white`, `text-slate-900`, color de marca `amber-600` / `red-600` para advertencias disciplinarias).
   - Anillos de foco visible accesibles: `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-amber-500`.
3. **Iconografía Vectorial**:
   - Librería oficial: `lucide-react` (previamente instalada en el proyecto).
   - Iconos aprobados:
     * `AlertTriangle`: Alerta de advertencia disciplinaria y sugerencia en tablas.
     * `FileText`: Documento oficial de amonestación escrita.
     * `Clock`: Infracción por impuntualidad / retraso.
     * `UserX`: Infracción por inasistencia injustificada.
     * `ShieldAlert`: Notificación previa de despido justificado (Art. 88 CT).
     * `CheckCircle2`: Amonestación firmada por el colaborador.
     * `Users`: Constancia de entrega notificada ante 2 testigos patronales.
     * `Download`: Descarga de archivo PDF vectorial.
     * `X`: Cierre accesible del modal.
4. **Contratos de Rendimiento y Latency Budget**:
   - Generación y streaming del documento PDF in-memory con PDFKit en menos de **80 ms** en servidor (percentil 95), con un tamaño total de buffer menor a 70 KB.
   - Cálculo del motor de detección y sugerencia en endpoint en menos de **60 ms**.
5. **Autorización Expresa de Dependencias**:
   - Se autoriza a `backend-dev` y `frontend-dev` a utilizar los paquetes existentes del entorno de producción: `pdfkit`, `lucide-react`, `zod`, `date-fns`, `date-fns-tz` y `@prisma/client`.
   - Queda terminantemente prohibida la incorporación de librerías adicionales en `package.json`.

---

## 4. Alternativas Descartadas

### 4.1. Deducción Automática de Multas o Penalidades Salariales sobre Nómina
- `[Seguro]` **Motivo de Descarte**: Los Artículos 196 y 211 del Código de Trabajo de la República Dominicana prohíben de forma taxativa e irrevocable la retención de salarios a título de multa o castigo disciplinario. Implementar un módulo que descuente montos fijos (ej. "RD$ 500 por cada retraso") constituiría una infracción penal laboral que acarrearía la anulación judicial de cualquier desvinculación, demandas por dimisión justificada del trabajador con condena a prestaciones laborales y responsabilidad penal directa para los administradores de la empresa.

### 4.2. Renderizado de PDF en Cliente mediante `html2canvas` y `jsPDF`
- `[Seguro]` **Motivo de Descarte**: El renderizado en navegador genera documentos rasterizados propensos a distorsión en dispositivos móviles, eleva el tamaño del archivo a > 2.5 MB, produce tipografías borrosas no aptas para peritajes judiciales y no garantiza la página única Carta vertical (Letter: 8.5 x 11 pulgadas). En contraposición, `pdfkit` en Node.js produce un documento vectorial puro, con tipografía estándar Type 1 nítida, peso < 70 KB y ejecución < 80 ms.

### 4.3. Suspensión Disciplinaria Inmediata sin Goce de Sueldo
- `[Probable]` **Motivo de Descarte**: La suspensión del contrato de trabajo por causas disciplinarias o de fuerza mayor exige el cumplimiento estricto del Artículo 48 y siguientes del Código de Trabajo, incluyendo en la mayoría de los casos la notificación previa y aprobación de la Dirección General de Trabajo (DGT). Aplicar suspensiones de empleo sin sueldo de forma unilateral sin un régimen previo documentado suele ser calificado por los tribunales como despido injustificado indirecto.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Esquema Relacional Prisma (`prisma/schema.prisma`)

```prisma
enum DisciplinaryNoticeLevel {
  VERBAL_WARNING_RECORD      // Nivel 1: Constancia de Amonestación Verbal
  FIRST_WRITTEN_WARNING      // Nivel 2: Primera Amonestación Escrita (Arts. 42 y 47 CT)
  SECOND_WRITTEN_WARNING     // Nivel 3: Segunda Amonestación Escrita (Advertencia Severa)
  FINAL_WARNING              // Nivel 4: Notificación Previa Art. 88 CT (Apercibimiento de Despido Justificado)
}

enum DisciplinaryInfractionType {
  TARDINESS                  // Impuntualidad reiterada (Art. 47 Ord. 1 y Art. 88 Ord. 12 CT)
  UNJUSTIFIED_ABSENCE        // Ausencias injustificadas (Art. 88 Ord. 11 CT)
  BREACH_OF_DUTY             // Incumplimiento de deberes / instrucciones de trabajo (Art. 47 Ord. 9 CT)
  OTHER                      // Otras faltas reglamentarias
}

enum DisciplinaryAckStatus {
  PENDING                    // Emitida formalmente, pendiente de entrega física / firma
  SIGNED_BY_EMPLOYEE         // Firmada en señal de acuse de recibo por el colaborador
  REFUSED_SIGNED_WITH_WITNESSES // Notificada con firma de 2 testigos patronales por negativa del trabajador
}

model DisciplinaryNotice {
  id                   String                     @id @default(cuid())
  companyId            String
  company              Company                    @relation(fields: [companyId], references: [id], onDelete: Cascade)
  employeeId           String
  employee             Employee                   @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  
  level                DisciplinaryNoticeLevel    @default(FIRST_WRITTEN_WARNING)
  infractionType       DisciplinaryInfractionType @default(TARDINESS)
  
  // Detalle fáctico inmutable: Array de { date: string, scheduledTime?: string, actualTime?: string, delayMinutes?: number, description?: string }
  factualDates         Json
  
  description          String                     @db.Text
  issuerName           String
  issuerTitle          String
  
  // Bloque probatorio de testigos presenciales ante negativa de firma (Sentencias SCJ)
  witness1Name         String?
  witness1Cedula       String?
  witness2Name         String?
  witness2Cedula       String?
  
  acknowledgmentStatus DisciplinaryAckStatus      @default(PENDING)
  acknowledgedAt       DateTime?
  ackNotes             String?
  
  issuedAt             DateTime                   @default(now())
  sha256Hash           String                     // Huella digital calculada sobre el payload canónico
  createdAt            DateTime                   @default(now())
  updatedAt            DateTime                   @updatedAt

  @@index([companyId, employeeId])
  @@index([companyId, issuedAt])
  @@index([companyId, level])
}
```

### 5.2. Interfaces TypeScript de Dominio (`src/lib/domain/disciplinary/disciplinary-types.ts`)

```typescript
export interface FactualInfractionRecord {
  date: string;               // Formato YYYY-MM-DD
  type: 'TARDINESS' | 'UNJUSTIFIED_ABSENCE' | 'OTHER';
  scheduledTime?: string;     // Formato HH:mm
  actualTime?: string;        // Formato HH:mm
  delayMinutes?: number;      // Minutos de retraso
  details?: string;           // Detalle opcional
}

export interface DisciplinarySuggestion {
  employeeId: string;
  employeeFullName: string;
  employeeCedula: string;
  jobTitle: string;
  suggestedLevel: 'VERBAL_WARNING_RECORD' | 'FIRST_WRITTEN_WARNING' | 'SECOND_WRITTEN_WARNING' | 'FINAL_WARNING';
  primaryInfraction: 'TARDINESS' | 'UNJUSTIFIED_ABSENCE';
  tardinessCountLast30Days: number;
  unjustifiedAbsenceCountLast30Days: number;
  activeNoticesLast6Months: number;
  factualOccurrences: FactualInfractionRecord[];
  reasonSummary: string;
}

export interface DisciplinaryNoticePdfData {
  companyName: string;
  companyRnc: string;
  companyAddress: string;
  companyPhone?: string;
  employeeFullName: string;
  employeeCedulaFormatted: string;
  employeeCode: string;
  employeeJobTitle: string;
  employeeBranchName: string;
  noticeLevel: 'VERBAL_WARNING_RECORD' | 'FIRST_WRITTEN_WARNING' | 'SECOND_WRITTEN_WARNING' | 'FINAL_WARNING';
  infractionType: 'TARDINESS' | 'UNJUSTIFIED_ABSENCE' | 'BREACH_OF_DUTY' | 'OTHER';
  factualRecords: FactualInfractionRecord[];
  description: string;
  issuerName: string;
  issuerTitle: string;
  witness1Name?: string;
  witness1CedulaFormatted?: string;
  witness2Name?: string;
  witness2CedulaFormatted?: string;
  issueDateNumeric: string;   // DD/MM/AAAA
  issueDateText: string;      // "19 de noviembre de 2026"
  sha256Hash: string;
}
```

### 5.3. Endpoints HTTP (Next.js App Router)

#### 5.3.1. `GET /api/admin/colaboradores/[id]/amonestaciones/sugerencia`
- **Método**: `GET`
- **Autenticación**: `requireManager()` (Roles: `SUPER_ADMIN`, `ADMIN`, `HR`).
- **Aislamiento Multi-Tenant**: `companyId` forzoso extraído de sesión.
- **Respuesta Exitosa (200 OK)**:

```json
{
  "success": true,
  "data": {
    "employeeId": "cuid-emp-01",
    "employeeFullName": "Carlos Manuel Rosario",
    "employeeCedula": "001-1234567-8",
    "jobTitle": "Auxiliar de Farmacia",
    "suggestedLevel": "FIRST_WRITTEN_WARNING",
    "primaryInfraction": "TARDINESS",
    "tardinessCountLast30Days": 4,
    "unjustifiedAbsenceCountLast30Days": 0,
    "activeNoticesLast6Months": 0,
    "factualOccurrences": [
      {
        "date": "2026-11-03",
        "type": "TARDINESS",
        "scheduledTime": "08:00",
        "actualTime": "08:35",
        "delayMinutes": 35
      },
      {
        "date": "2026-11-10",
        "type": "TARDINESS",
        "scheduledTime": "08:00",
        "actualTime": "08:28",
        "delayMinutes": 28
      },
      {
        "date": "2026-11-17",
        "type": "TARDINESS",
        "scheduledTime": "08:00",
        "actualTime": "08:42",
        "delayMinutes": 42
      }
    ],
    "reasonSummary": "Acumulación de 3 o más tardanzas injustificadas en los últimos 30 días calendario sin amonestaciones previas."
  }
}
```

#### 5.3.2. `POST /api/admin/colaboradores/[id]/amonestaciones`
- **Método**: `POST`
- **Autenticación**: `requireManager()` (Roles: `SUPER_ADMIN`, `ADMIN`, `HR`).
- **Payload de Entrada (Request JSON)**:

```json
{
  "level": "FIRST_WRITTEN_WARNING",
  "infractionType": "TARDINESS",
  "factualDates": [
    {
      "date": "2026-11-03",
      "type": "TARDINESS",
      "scheduledTime": "08:00",
      "actualTime": "08:35",
      "delayMinutes": 35
    },
    {
      "date": "2026-11-10",
      "type": "TARDINESS",
      "scheduledTime": "08:00",
      "actualTime": "08:28",
      "delayMinutes": 28
    },
    {
      "date": "2026-11-17",
      "type": "TARDINESS",
      "scheduledTime": "08:00",
      "actualTime": "08:42",
      "delayMinutes": 42
    }
  ],
  "description": "Se ha comprobado que el trabajador ha incurrido en tres (3) retrasos no justificados en un período móvil de 30 días, afectando la operatividad de la sucursal.",
  "issuerName": "Lic. Ana Mercedes Valdez",
  "issuerTitle": "Directora de Gestión Humana",
  "witness1Name": "Pedro Martínez",
  "witness1Cedula": "001-9876543-2",
  "witness2Name": "Lucía Méndez",
  "witness2Cedula": "001-5554443-1"
}
```

- **Respuesta de Creación (201 Created)**:

```json
{
  "success": true,
  "data": {
    "id": "cuid-notice-101",
    "employeeId": "cuid-emp-01",
    "level": "FIRST_WRITTEN_WARNING",
    "infractionType": "TARDINESS",
    "issuedAt": "2026-11-19T14:30:00.000Z",
    "acknowledgmentStatus": "PENDING",
    "sha256Hash": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855",
    "pdfDownloadUrl": "/api/admin/colaboradores/cuid-emp-01/amonestaciones/cuid-notice-101/pdf"
  }
}
```

#### 5.3.3. `GET /api/admin/colaboradores/[id]/amonestaciones/[noticeId]/pdf`
- **Método**: `GET`
- **Cabeceras de Respuesta**:
  * `Content-Type: application/pdf`
  * `Content-Disposition: inline; filename="Amonestacion_CarlosManuelRosario_20261119.pdf"`
  * `Cache-Control: private, no-store, max-age=0`
  * `X-Content-Type-Options: nosniff`

#### 5.3.4. `PATCH /api/admin/colaboradores/[id]/amonestaciones/[noticeId]/acuse`
- **Método**: `PATCH`
- **Payload**:

```json
{
  "status": "REFUSED_SIGNED_WITH_WITNESSES",
  "acknowledgedAt": "2026-11-19T15:00:00.000Z",
  "ackNotes": "El colaborador se negó expresamente a recibir y firmar la comunicación aduciendo desacuerdo con la hora de marcaje. Se procedió a notificar en presencia de los dos testigos patronales.",
  "witness1Name": "Pedro Martínez",
  "witness1Cedula": "001-9876543-2",
  "witness2Name": "Lucía Méndez",
  "witness2Cedula": "001-5554443-1"
}
```

---

## 6. Seguridad y Gobernanza

1. **Autenticación y Autorización Estricta (RBAC)**:
   - Acceso restringido exclusivamente a roles directivos: `SUPER_ADMIN`, `ADMIN` y `HR`. Supervisores con rol `SUPERVISOR` pueden visualizar los reportes pero tienen denegada la emisión de amonestaciones oficiales (`403 Forbidden`).
2. **Aislamiento Multi-Tenant Absoluto**:
   - Todo query a la base de datos incorpora la cláusula innegociable `where: { companyId: session.companyId }`. No existe vía para consultar o emitir amonestaciones de otra organización.
3. **Inmutabilidad y No-Repudio Probatorio**:
   - Una amonestación disciplinaria emitida (`DisciplinaryNotice`) queda sellada; no se permite su edición o borrado arbitrario en base de datos.
   - Únicamente se admite mutación de su estado de acuse (`PENDING` $\rightarrow$ `SIGNED_BY_EMPLOYEE` o `REFUSED_SIGNED_WITH_WITNESSES`).
   - El hash criptográfico SHA-256 generado al momento de la emisión vincula los datos fácticos con la copia física impresa presentada en juicio.
4. **Validación Zod y Filtro Anti-Multas Salariales**:
   - El esquema Zod valida: formato de fechas, presencia de al menos una (1) falta fáctica comprobada, longitud máxima de descripción y formato de cédula dominicana de testigos con validación de dígito verificador (Módulo 10 JCE).
   - Sanitizador interno: rechaza cualquier payload que contenga palabras clave vinculadas a multas salariales punitivas (`"multa"`, `"descuento disciplinario"`, `"penalidad económica"`, `"retención de sueldo"`), garantizando el cumplimiento irrestricto de los Arts. 196 y 211 CT.
5. **Auditoría Legal Completa (`AuditLog`)**:
   - Todo ciclo de vida registra eventos en `AuditLog`:
     * `DISCIPLINARY_NOTICE_CREATED`
     * `DISCIPLINARY_NOTICE_PDF_DOWNLOADED`
     * `DISCIPLINARY_NOTICE_ACK_UPDATED`

---

## 7. Plan de Implementación Atómico y Asignación de Roles

```mermaid
flowchart TD
    BE1["Tarea BE-1: Migración Prisma schema.prisma\n(DisciplinaryNotice + Enums)"] --> BE2["Tarea BE-2: Motor de Dominio\n(disciplinary-engine.ts)"]
    BE2 --> BE3["Tarea BE-3: Compilador PDFKit\n(disciplinary-pdf.ts - 1 Pág Letter)"]
    BE3 --> BE4["Tarea BE-4: Handlers HTTP Next.js\n(GET/POST/PATCH amonestaciones)"]
    
    BE4 --> FE1["Tarea FE-1: Modal Accesible Baseline\n(DisciplinaryModal.tsx <dialog>)"]
    FE1 --> FE2["Tarea FE-2: Insignias de Sugerencia\n(En Asistencia y Reporte Tardanzas)"]
    FE2 --> FE3["Tarea FE-3: Pestaña Disciplinaria\n(En /admin/colaboradores/[id])"]
    
    FE3 --> QA1["Tarea QA-1: Pruebas Unitarias Motor\n(Tardanzas, Ausencias, 6 Meses SCJ)"]
    QA1 --> QA2["Tarea QA-2: Pruebas Pureza Legal\n(Verificación 1 Pág, SHA-256, Cero Multas)"]
    QA2 --> QA3["Tarea QA-3: Verificación Baseline & Legacy Scan\n(WCAG 2.1 AA, @container, npx modern-web-guidance)"]
```

### 7.1. Tareas de Backend (`backend-dev`)
- **BE-1**: Declarar en `prisma/schema.prisma` los enums `DisciplinaryNoticeLevel`, `DisciplinaryInfractionType`, `DisciplinaryAckStatus` y el modelo `DisciplinaryNotice`. Ejecutar `npm run db:generate` y verificar migración.
- **BE-2**: Implementar `src/lib/domain/disciplinary/disciplinary-types.ts` y `disciplinary-engine.ts`:
  * Extractor de tardanzas (punches vs turnos con tolerancia).
  * Extractor de ausencias injustificadas (turnos sin punch ni permiso).
  * Sugeridor de nivel con memoria histórica de 6 meses.
  * Generador de hash SHA-256 canónico.
- **BE-3**: Implementar `src/lib/domain/disciplinary/disciplinary-pdf.ts` utilizando `pdfkit`:
  * Configuración exacta para 1 página tamaño Letter (612 x 792 pt).
  * Membrete corporativo dominicano, citas legales de Arts. 42 y 47 CT, tabla fáctica compacta, apercibimiento Art. 88, bloque dual de firmas y testigos SCJ, y huella SHA-256.
- **BE-4**: Implementar los Route Handlers HTTP en `src/app/api/admin/colaboradores/[id]/amonestaciones/`:
  * `route.ts` (GET para listado, POST para emisión con Zod y registro en `AuditLog`).
  * `sugerencia/route.ts` (GET con análisis fáctico de los últimos 30 días).
  * `[noticeId]/pdf/route.ts` (GET para streaming de PDF).
  * `[noticeId]/acuse/route.ts` (PATCH para actualización de firma o testigos).

### 7.2. Tareas de Frontend (`frontend-dev`)
- **FE-1**: Crear componente interactivo `DisciplinaryModal.tsx` sustentado en la primitiva nativa `<dialog>` (`[HV-FE-001]`):
  * Soporte de teclado accesible (`Escape`, foco atrapado).
  * Maquetación con CSS Container Queries (`@container`).
  * Selector de 4 niveles sancionatorios y grilla fáctica de incidencias precargadas.
  * Formulario colapsable para 2 testigos patronales (Nombre y Cédula JCE).
  * Cero prefijos `dark:`, foco visible `focus-visible:ring-2` y touch targets $\ge 44 \times 44\text{ px}$.
- **FE-2**: Integrar insignias de alerta y botones disparadores en:
  * Tabla de `/admin/asistencia`.
  * Tabla de `/admin/reportes/tardanzas`.
- **FE-3**: Implementar la sección "Régimen Disciplinario" en `/admin/colaboradores/[id]`:
  * Visualización cronológica de amonestaciones previas.
  * Estado de acuse ("Pendiente", "Firmado por Colaborador", "Notificado con Testigos").
  * Acción de actualización de acuse y descarga directa del documento PDF original.

### 7.3. Tareas de Calidad y Pruebas (`qa-engineer`)
- **QA-1**: Pruebas unitarias en Vitest para `disciplinary-engine.ts`:
  * Detección de umbral $\ge 3$ tardanzas en 30 días móviles.
  * Detección de $\ge 2$ inasistencias en mes natural (Art. 88 Ord. 11 CT).
  * Escalado de nivel correcto según historial de 6 meses.
- **QA-2**: Pruebas de integración para generación de PDF:
  * Verificación estricta de exactamente una (1) página (612 x 792 pt) bajo diferentes volúmenes de faltas.
  * Validación de presencia inalterada de citas legales (Arts. 42, 47, 88 Ord. 11/12, 196 y 211 CT).
  * Verificación de la huella SHA-256 y consistencia de no-repudio.
- **QA-3**: Pruebas de seguridad y aislamiento multi-tenant:
  * Verificación de rechazo 403 ante roles `EMPLOYEE` y `SUPERVISOR`.
  * Verificación de aislamiento estricto: imposibilidad de acceder a amonestaciones de otra empresa.
- **QA-4**: Verificación de estándares web modernos:
  * Ejecución de `npx modern-web-guidance@latest legacy-scan .` para certificar cero patrones obsoletos en `DisciplinaryModal.tsx`.
  * Inspección de accesibilidad WCAG 2.1 AA (foco visible, contraste $\ge 4.5:1$, touch targets $\ge 44\text{px}$).

---

## 8. Riesgos y Consecuencias

### 8.1. Consecuencias Positivas
- **Blindaje Jurídico Patronal Irrefutable**: Garantiza que toda desvinculación por impuntualidad reiterada (Art. 88 Ord. 12 CT) cuente con las advertencias escritas exigidas de forma unánime por la Suprema Corte de Justicia.
- **Fe Pública ante Negativa de Firma**: La incorporación formal de las casillas para dos (2) testigos patronales neutraliza la práctica habitual del colaborador de negarse a firmar el acuse para alegar indefensión.
- **Erradicación de Riesgo Penal por Multas**: El diseño previene de raíz la comisión de delitos laborales sancionados por los Arts. 196 y 211 CT, manteniendo indemne a la empresa frente a retenciones indebidas.
- **Desempeño y Ligereza**: Generación in-memory en < 80 ms con PDFKit sin sobrecargar el servidor con motores Chromium pesados.

### 8.2. Consecuencias Negativas y Mitigaciones
- **Riesgo**: Que el colaborador alegue que las tardanzas registradas obedecieron a fallas del reloj biométrico o discrepancias en la geocerca móvil.
  * *Mitigación*: La cláusula reglamentaria de la amonestación otorga un plazo formal de cuarenta y ocho (48) horas para formular descargos por escrito ante Gestión Humana, asegurando el debido proceso sin invalidar la constancia de entrega.
- **Riesgo**: Prescripción de la falta si Recursos Humanos demora la emisión de la amonestación más allá de los quince (15) días de la última ocurrencia (Art. 703 CT).
  * *Mitigación*: El motor resalta en rojo las faltas próximas a prescribir dentro de los 15 días, incentivando la formalización inmediata.
