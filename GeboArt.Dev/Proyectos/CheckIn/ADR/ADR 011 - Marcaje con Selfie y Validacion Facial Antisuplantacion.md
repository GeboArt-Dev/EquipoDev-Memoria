---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-08
---
# ADR 011 - Marcaje con Selfie y Validación Facial Antisuplantación

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]  
Spec de referencia: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-con-selfie-y-validacion-facial|Spec - Marcaje con Selfie y Validación Facial Antisuplantación]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-08  
Autor: Arquitecto de Software  

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Problemática de Negocio
El registro de asistencia móvil en pymes dominicanas presenta vulnerabilidad crítica ante el fraude de marcaje por interpósita persona ("buddy punching") cuando la validación se apoya exclusivamente en coordenadas GPS y geocercas [Seguro]. Esta práctica genera pagos indebidos de nómina por horas no laboradas y distorsiona el cómputo de horas extraordinarias del Código de Trabajo de la República Dominicana (Ley 16-92) [Seguro].

Actualmente, el modelo de datos de CheckIn en `prisma/schema.prisma` y la lógica pura de evaluación en `src/lib/punch/evaluate.ts` ya cuentan con soporte estructural preliminar (`faceScore Float?`, `livenessOk Boolean?`, `selfieKey String?`, banderas `FACE_MISMATCH` y `LIVENESS_FAILED`, y campos de empleado `faceTemplateEnc Bytes?`, `biometricConsentAt DateTime?`) [Seguro]. Sin embargo:
1. El endpoint `POST /api/punches` no procesa cargas fotográficas, marcando un comentario pendiente en código (`// TODO: verificación facial y almacenamiento de selfie`) y omitiendo la verificación de consentimiento legal [Seguro].
2. No existe un módulo desacoplado de biometría en el dominio (`src/lib/domain/biometrics/`) que estandarice la comparación facial 1:1, la extracción de vectores ni el cifrado seguro de plantillas biométricas en reposo [Seguro].
3. No existe infraestructura de almacenamiento seguro de objetos fotográficos (Supabase Storage privado) con URLs firmadas efímeras ni proceso de purga por retención legal (Ley 172-13) [Seguro].
4. La interfaz móvil de `/marcar` carece de flujo de captura guiada con cámara frontal y del modal de consentimiento informado previo [Seguro].
5. La vista de detalle de marcaje en el panel de supervisión (`/admin/asistencia`) no renderiza la auditoría visual comparativa entre la selfie del marcaje y la foto de enrolamiento del colaborador [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|---|:---:|---|
| **H1** Consentimiento de datos biométricos (Ley 172-13) | **Must** | Verificación estricta de `biometricConsentAt` en `/api/punches`; endpoint `POST /api/employee/biometric-consent`; modal bloqueante accesible en `/marcar` [Seguro]. |
| **H2** Captura de selfie en marcaje móvil/PWA | **Must** | Componente de cámara frontal en cliente con encuadre ovalado, compresión en canvas WebP/JPEG $\le 300\text{ KB}$, envío en payload de `/api/punches` [Seguro]. |
| **H3** Visualización y auditoría en panel de supervisión | **Must** | Enriquecimiento de `loadPunchDetail` con signed URLs efímeras de Supabase Storage; componente visual de comparación lado a lado con score en `PunchDetailDialog` [Seguro]. |
| **H4** Clasificación automática antifraude por score | **Must** | Comparación biométrica 1:1 con umbral determinista $\ge 0.80$ (80%); asignación automática de `flags: ["FACE_MISMATCH"]` y `status: "PENDING"` ante score $< 0.80$ [Seguro]. |
| **H5** Validación visual de entorno e iluminación | **Should** | Algoritmo ligero en cliente sobre canvas de cámara que calcula luminancia media de píxeles y emite alertas reactivas de baja iluminación o contraluz [Probable]. |
| **H6** Política configurable por sucursal y empleado | **Should** | Banderas `requireSelfieMobile` en `Branch` y `Company`; respeto a la exención del colaborador de campo (`fieldWorker = true`) [Probable]. |
| **H7** Depuración automática por retención legal | **Could** | Script/Job de purga de objetos en Supabase Storage según `Company.selfieRetentionDays` (30/60/90 días), conservando metadatos del marcaje [Probable]. |
| **H8** Exclusiones (Liveness 3D activo, enrolamiento masivo externo) | **Won't** | Quedan formalmente fuera de esta versión según la spec [Seguro]. |

---

## 2. Decisión

### 2.1 Resumen de la Solución Elegida
Se implementa una arquitectura híbrida de verificación biométrica y almacenamiento seguro conformada por:

1. **Almacenamiento Seguro Multi-Tenant en Supabase Storage**:
   - Bucket privado `selfies-punches` (acceso público totalmente revocado).
   - Estructura de claves inmutables: `companies/{companyId}/employees/{employeeId}/{punchId}_{timestamp}.webp`.
   - Generación de Signed URLs temporales con tiempo de vida (TTL) de 15 minutos (900 segundos) exclusivamente en server-side para administradores y supervisores autorizados dentro de su alcance [Seguro].
   - Bucket complementario `biometrics-templates` para fotos de referencia de enrolamiento de colaboradores, accesible únicamente por roles `SUPER_ADMIN`, `ADMIN` y `HR`.

2. **Dominio Biométrico Desacoplado (`src/lib/domain/biometrics/`)**:
   - Puerto de servicio `FaceBiometricService` con contrato determinista de comparación 1:1 (`compareFaces(selfieBuffer, referenceBuffer): Promise<FaceComparisonResult>`).
   - Implementación dual:
     - `MockFaceBiometricService`: Implementación en memoria sin dependencias externas para Vitest, CI/CD y entornos de prueba locales.
     - `EngineFaceBiometricService`: Adaptador de producción desacoplado que ejecuta la inferencia facial de embeddings normalizados o delega a un microservicio local/edge con tiempo de ejecución $< 600\text{ ms}$ [Probable].
   - Umbral de similitud base `FACE_MIN_SCORE = 0.80` (80%), configurable a nivel de constante de dominio e inyectable.

3. **Gobernanza Legal y Criptográfica (Ley 172-13 RD)**:
   - Persistencia inmutable del consentimiento informado con timestamp UTC (`biometricConsentAt`) y versión del documento legal (`biometricConsentVersion`).
   - Cifrado de plantillas biométricas en reposo (`faceTemplateEnc`) mediante AES-256-GCM con vector de inicialización (IV) único de 12 bytes y tag de autenticación de 16 bytes, utilizando `BIOMETRIC_ENCRYPTION_KEY` [Seguro].

4. **Extensión No Destructiva del Modelo de Datos**:
   - Migración estrictamente aditiva en `prisma/schema.prisma` incorporando:
     - `Branch.requireSelfieMobile`: Booleano (default `true`) para control por sucursal.
     - `Company.requireSelfieMobile`: Booleano (default `true`) para control global de empresa.
     - `Employee.biometricConsentVersion`: String opcional para trazabilidad de la versión legal firmada.

5. **Flujo de Usuario Móvil de Alto Rendimiento**:
   - Procesamiento de cámara en cliente utilizando la API nativa de `MediaDevices` y compresión WebP en `<canvas>` HTML5 a resolución máxima de $800 \times 800\text{ px}$ con factor de calidad 0.82 ($\sim 120\text{--}250\text{ KB}$), garantizando tiempo de transmisión y confirmación $< 3.5\text{ s}$ en redes 4G dominicanas [Probable].

### 2.2 Componentes Afectados y Archivos del Proyecto

```
src/
├── app/
│   ├── api/
│   │   ├── punches/
│   │   │   └── route.ts                      [MODIFICAR] Validar consentimiento, recibir selfie, evaluar biometría y almacenar
│   │   └── employee/
│   │       └── biometric-consent/
│   │           └── route.ts                  [CREAR] Endpoint de aceptación de consentimiento Ley 172-13
│   ├── marcar/
│   │   ├── punch-pad.tsx                     [MODIFICAR] Orquestar modal de cámara y consentimiento previo al marcaje
│   │   ├── camera-capture-modal.tsx          [CREAR] Modal de cámara frontal con óvalo guía y feedback de luz
│   │   └── biometric-consent-dialog.tsx      [CREAR] Modal bloqueante de consentimiento informado Ley 172-13
│   └── admin/
│       └── asistencia/
│           ├── actions.ts                    [MODIFICAR] Extender getPunchDetail con signed URLs de selfie y foto enrolamiento
│           └── punch-detail.tsx              [MODIFICAR] Comparativa visual fotográfica lado a lado y visualización de faceScore
├── lib/
│   ├── domain/
│   │   ├── biometrics/
│   │   │   ├── index.ts                      [CREAR] Tipos, contratos y factoría de servicio biométrico
│   │   │   ├── service.ts                    [CREAR] Interfaz FaceBiometricService y lógica de similitud
│   │   │   ├── mock.ts                       [CREAR] Mock determinista para tests unitarios y CI
│   │   │   ├── crypto.ts                     [CREAR] Cifrado/Descifrado AES-256-GCM para faceTemplateEnc
│   │   │   └── luminance.ts                  [CREAR] Cálculo puro de luminancia para feedback de iluminación en cliente
│   │   └── storage/
│   │       └── supabase-storage.ts           [CREAR] Cliente de Supabase Storage para subida y generación de signed URLs
│   ├── punch/
│   │   ├── evaluate.ts                       [PRESERVAR/REVISAR] FACE_MIN_SCORE (0.8) ya presente; alinear tipos
│   │   └── review-queries.ts                 [MODIFICAR] loadPunchDetail enriquecido con signed URLs efímeras
prisma/
└── schema.prisma                             [MODIFICAR] Agregar requireSelfieMobile en Company y Branch, biometricConsentVersion en Employee
```

---

## 3. Alternativas Descartadas

| Alternativa | Descripción Técnica | Motivo Objetivo de Descarte |
|---|---|---|
| **1. Almacenamiento directo de imágenes en Postgres (Base64 / BYTEA)** | Guardar los bytes de las selfies en columnas de la base de datos `Punch`. | **Descartada**: Provocaría hinchamiento masivo de la base de datos relacional (bloat de WAL y disco), saturación de memoria en consultas y degradación severa del pooler transaccional de Supabase [Seguro]. |
| **2. Bucket público con URLs estáticas no firmadas** | Servir las selfies desde un bucket de Supabase con permisos públicos de lectura. | **Descartada**: Violación grave de privacidad según la Ley 172-13; expondría los rostros y hábitos laborales de los colaboradores a indexación o accesos no autorizados [Seguro]. |
| **3. Extracción biométrica pesada en cliente (TensorFlow.js en navegador móvil)** | Descargar modelos pesados de redes neuronales (20-40 MB) al smartphone del empleado para inferir el vector localmente. | **Descartada**: Consumo excesivo de datos móviles del empleado en planes prepago dominicanos, calentamiento del terminal, incompatibilidad en navegadores móviles antiguos y tiempos de carga inaceptables $> 12\text{ s}$ [Probable]. |
| **4. Servicio comercial SaaS propietario acoplado (AWS Rekognition / Azure Face)** | Acoplar directamente las rutas de API al SDK de un proveedor de nube específico. | **Descartada**: Costo variable elevado en micro-volúmenes para pymes y riesgo de vendor lock-in. Se opta por una interfaz desacoplada de dominio con adaptador intercambiable [Probable]. |

---

## 4. Contratos Técnicos

### 4.1 Esquema y Migración de Base de Datos (Prisma)

```prisma
// Modificaciones en prisma/schema.prisma

model Company {
  // ... campos existentes ...
  requireSelfieMobile   Boolean  @default(true) // exigencia global de selfie en marcaje móvil
  selfieRetentionDays   Int      @default(90)   // días de retención legal (30, 60, 90, 180)
  biometricConsentText  String?                 // texto legal personalizado o plantilla por defecto
  // ... relaciones ...
}

model Branch {
  // ... campos existentes ...
  requireSelfieMobile   Boolean  @default(true) // override por sucursal
  // ... relaciones ...
}

model Employee {
  // ... campos existentes ...
  faceTemplateEnc          Bytes?    // vector biométrico o foto de enrolamiento cifrada con AES-256-GCM
  biometricConsentAt       DateTime? // marca de tiempo del consentimiento informado
  biometricConsentVersion  String?   // versión de los términos aceptados (ej. "2026.1")
  // ... relaciones ...
}

model Punch {
  // ... campos existentes (ya cuentan con soporte nativo) ...
  faceScore    Float?    // puntaje de similitud 0.00 - 1.00
  livenessOk   Boolean?  // validación de presencia humana
  selfieKey    String?   // path relativo en el bucket 'selfies-punches'
  flags        String[]  // incluye 'FACE_MISMATCH', 'LIVENESS_FAILED', 'NO_FACE_TEMPLATE'
  // ... relaciones ...
}
```

Migración SQL aditiva equivalente:
```sql
ALTER TABLE "Company" ADD COLUMN IF NOT EXISTS "requireSelfieMobile" BOOLEAN NOT NULL DEFAULT true;
ALTER TABLE "Branch" ADD COLUMN IF NOT EXISTS "requireSelfieMobile" BOOLEAN NOT NULL DEFAULT true;
ALTER TABLE "Employee" ADD COLUMN IF NOT EXISTS "biometricConsentVersion" TEXT;
```

---

### 4.2 Endpoint: `POST /api/punches` (Extensión)

- **Método**: `POST`
- **Ruta**: `/api/punches`
- **Autenticación**: Sesión de empleado (`cookie: session_token`, rol `EMPLOYEE`).
- **Headers**: `Content-Type: application/json`

#### Request Payload (JSON)
```typescript
{
  type: "CLOCK_IN" | "CLOCK_OUT" | "BREAK_START" | "BREAK_END",
  occurredAt: string,           // ISO 8601 UTC
  deferred?: boolean,           // default false
  source?: "MOBILE" | "KIOSK",  // default "MOBILE"
  geo?: {
    lat: number,                // -90 a 90
    lng: number,                // -180 a 180
    accuracyM?: number
  },
  qrCode?: string,              // token QR de sucursal
  clientId?: string,            // UUID v4 para idempotencia offline
  selfie?: string               // DataURL o Base64 ("data:image/webp;base64,..."), max 2.5 MB
}
```

#### Respuestas y Códigos HTTP

- **201 Created**: Marcaje registrado con éxito.
  ```json
  {
    "id": "cuid_punch_123",
    "status": "APPROVED",
    "flags": [],
    "occurredAt": "2026-11-08T12:00:00.000Z",
    "faceScore": 0.92,
    "livenessOk": true
  }
  ```
- **201 Created (Marcaje con Discrepancia Facial)**:
  ```json
  {
    "id": "cuid_punch_124",
    "status": "PENDING",
    "flags": ["FACE_MISMATCH"],
    "occurredAt": "2026-11-08T12:01:00.000Z",
    "faceScore": 0.54,
    "livenessOk": true
  }
  ```
- **400 Bad Request**:
  - `{"error": "SELFIE_REQUIRED", "message": "Se requiere captura de selfie para registrar la asistencia en esta sucursal"}`
  - `{"error": "INVALID_IMAGE_PAYLOAD", "message": "El formato o tamaño de la imagen es inválido"}`
- **403 Forbidden**:
  - `{"error": "BIOMETRIC_CONSENT_REQUIRED", "message": "Debe autorizar el consentimiento biométrico informado conforme a la Ley 172-13 antes de marcar"}`
- **401 Unauthorized**:
  - `{"error": "No autorizado"}`

---

### 4.3 Endpoint: `POST /api/employee/biometric-consent`

- **Método**: `POST`
- **Ruta**: `/api/employee/biometric-consent`
- **Autenticación**: Sesión de empleado (`cookie: session_token`, rol `EMPLOYEE`).
- **Headers**: `Content-Type: application/json`

#### Request Payload
```typescript
{
  accepted: boolean,        // debe ser true
  version: string           // ej. "2026.1"
}
```

#### Respuestas
- **200 OK**:
  ```json
  {
    "success": true,
    "consentedAt": "2026-11-08T11:55:00.000Z",
    "version": "2026.1"
  }
  ```
- **400 Bad Request**: `{"error": "Debe aceptar formalmente los términos del consentimiento"}`
- **401 Unauthorized**: `{"error": "No autorizado"}`

---

### 4.4 Interfaz de Dominio Biométrico (`src/lib/domain/biometrics/service.ts`)

```typescript
export interface FaceComparisonResult {
  score: number;        // 0.00 a 1.00
  isMatch: boolean;      // score >= threshold
  livenessOk: boolean;   // indicador de vivacidad básica
  confidence: "HIGH" | "MEDIUM" | "LOW";
  details?: Record<string, unknown>;
}

export interface FaceBiometricService {
  /**
   * Compara la selfie contra la plantilla biométrica o foto de referencia del colaborador.
   * @param selfieBuffer Buffer de la imagen en vivo capturada en el marcaje.
   * @param referenceBuffer Buffer de la imagen o embedding de enrolamiento.
   * @param threshold Umbral de coincidencia (por defecto 0.80).
   */
  compareFaces(
    selfieBuffer: Buffer,
    referenceBuffer: Buffer,
    threshold?: number
  ): Promise<FaceComparisonResult>;
}
```

---

### 4.5 Extensión de Contrato en Consulta de Revisión (`loadPunchDetail`)

El objeto retornado por `loadPunchDetail` en `src/lib/punch/review-queries.ts` se extiende con los siguientes campos seguros:

```typescript
export type PunchDetail = ReviewRow & {
  canDecide: boolean;
  canChange: boolean;
  history: (Omit<HistoryEntry, "at"> & { at: string })[];
  // Campos de biometría y auditoría visual:
  faceScore: number | null;
  livenessOk: boolean | null;
  selfieSignedUrl: string | null;        // URL firmada (TTL 15 min) o null si no aplica/purgada
  referencePhotoUrl: string | null;      // URL firmada de la foto de enrolamiento del colaborador
};
```

---

## 5. Seguridad y Cumplimiento Normativo (Ley 172-13)

1. **Consentimiento Previo, Expreso e Informado (Art. 5 Ley 172-13)**:
   - Todo colaborador debe aceptar de forma inequívoca el tratamiento de sus datos biométricos antes de su primer marcaje con selfie.
   - El sistema almacena la fecha/hora UTC exacta (`biometricConsentAt`), la versión de la política (`biometricConsentVersion`) y una entrada inmutable en `AuditLog`.
   - Si el colaborador rechaza el consentimiento, la aplicación no fuerza la cámara y bloquea el marcaje móvil requiriendo trámite presencial con RRHH.

2. **Cifrado de Vectores y Datos Sensibles en Reposo**:
   - Las plantillas biométricas y fotos maestras de enrolamiento se almacenan cifradas con AES-256-GCM. La clave de cifrado maestro `BIOMETRIC_ENCRYPTION_KEY` reside en variables de entorno seguras de servidor y nunca se expone al cliente [Seguro].

3. **Aislamiento Multi-Tenant y Acceso Restringido**:
   - Cada ruta de archivo en Supabase Storage incorpora el `companyId` como prefijo raíz.
   - Ninguna URL pública es expuesta; las imágenes solo se visualizan mediante Signed URLs generadas bajo demanda con expiración corta ($\le 15\text{ min}$) tras validar los permisos de sesión y rol del supervisor (`resolveScope`) [Seguro].

4. **Principio de Minimización y Ciclo de Vida de Datos (Art. 6 Ley 172-13)**:
   - Las selfies transaccionales de marcaje tienen como único propósito la auditoría laboral antifraude.
   - El parámetro `Company.selfieRetentionDays` (default 90 días) define la caducidad tras la cual el archivo físico se elimina, conservando los metadatos auditables del marcaje (`status`, `faceScore`, `flags`, `reviewedBy`, `occurredAt`) para fines de nómina [Probable].

---

## 6. Plan de Implementación por Roles

### Fase 1: Backend & Contratos (`backend-dev`)
1. **Migración de Esquema Prisma**:
   - Incorporar `requireSelfieMobile` en `Company` y `Branch`, y `biometricConsentVersion` en `Employee`.
   - Ejecutar `npx prisma generate` y preparar script de migración SQL aditiva.
2. **Infraestructura de Almacenamiento**:
   - Implementar `src/lib/domain/storage/supabase-storage.ts` con funciones de subida privada y generación de Signed URLs efímeras con verificación de tipo MIME (`image/webp`, `image/jpeg`).
3. **Módulo de Dominio Biométrico**:
   - Crear `src/lib/domain/biometrics/service.ts`, `mock.ts` y `crypto.ts`.
   - Implementar cifrado AES-256-GCM para `faceTemplateEnc`.
4. **Endpoints de API**:
   - Crear endpoint `POST /api/employee/biometric-consent` con validación y registro en `AuditLog`.
   - Extender `POST /api/punches` para validar consentimiento, parsear y validar la selfie, delegar a `FaceBiometricService`, almacenar en bucket privado y aplicar reglas de `evaluatePunch`.
5. **Auditoría de Supervisión**:
   - Extender `loadPunchDetail` en `src/lib/punch/review-queries.ts` para proveer `selfieSignedUrl` y `referencePhotoUrl` con expiración de 15 min.

### Fase 2: Experiencia de Usuario & Frontend Mobile-First (`frontend-dev`)
1. **Modal de Consentimiento Ley 172-13 en `/marcar`**:
   - Crear componente accesible `BiometricConsentDialog` con texto legal estructurado y acciones claras de "Aceptar" y "Rechazar".
2. **Componente de Cámara Frontal con Enquadre Ovalado**:
   - Crear `CameraCaptureModal` utilizando `navigator.mediaDevices.getUserMedia`.
   - Incluir óvalo vectorial guía con indicador de estado (azul = encuadrando, verde = rostro detectado / listo).
   - Implementar medidor ligero de luminancia en canvas (`src/lib/domain/biometrics/luminance.ts`) para alertar: *"Iluminación insuficiente o rostro a contraluz"*.
   - Compresión automática en `<canvas>` a WebP calidad 0.82 antes de despachar.
3. **Integración en Botonera de Marcaje (`punch-pad.tsx`)**:
   - Condicionar la apertura de la cámara según la exigencia de la sucursal/empresa y verificar si el consentimiento está firmado.
4. **Auditoría Visual en Detalle de Marcaje (`punch-detail.tsx`)**:
   - Diseñar cuadrícula comparativa lado a lado: Foto de Enrolamiento vs. Selfie del Marcaje.
   - Renderizar badge de porcentaje numérico de similitud (`faceScore`) con código de colores según el umbral (verde $\ge 80\%$, ámbar/rojo $< 80\%$).
   - Garantizar contraste WCAG 2.1 AA y soporte de teclado para toma de decisiones (Aprobar/Rechazar).

### Fase 3: Pruebas, Aseguramiento de Calidad & Documentación (`qa-engineer`)
1. **Pruebas Unitarias de Dominio**:
   - Cobertura de `FaceBiometricService` (mock y cálculo de umbral 80%).
   - Cobertura de cifrado y descifrado AES-256-GCM de plantillas.
   - Pruebas de reglas puras en `evaluatePunch` con combinaciones de `faceScore`, `livenessOk` y geocerca.
2. **Pruebas de Integración de API**:
   - Test de `/api/punches` con empleado sin consentimiento previo $\rightarrow$ 403 `BIOMETRIC_CONSENT_REQUIRED`.
   - Test de `/api/punches` con selfie válida y coincidencia $\ge 80\% \rightarrow$ 201 `APPROVED`.
   - Test de `/api/punches` con coincidencia $< 80\% \rightarrow$ 201 `PENDING` con bandera `FACE_MISMATCH`.
3. **Pruebas E2E de Accesibilidad**:
   - Verificación de foco y anuncios de lectores de pantalla en modales de cámara y consentimiento.
4. **Actualización Documental**:
   - Actualizar especificaciones y diagramas técnicos en la memoria del proyecto.

---

## 7. Riesgos y Consecuencias

### 7.1 Consecuencias Positivas
- **Erradicación del Buddy Punching**: Evita de forma contundente la suplantación de identidad en empleados que marcan remotamente o en campo [Seguro].
- **Seguridad Jurídica y Cumplimiento Regulatorio**: Cumplimiento cabal de la Ley 172-13 sobre protección de datos personales en República Dominicana [Seguro].
- **Eficiencia en la Supervisión de RRHH**: El sistema aprueba automáticamente marcajes auténticos ($\ge 80\%$) y solo eleva a revisión humana los incidentes sospechosos, reduciendo la carga operativa hasta en un 85% [Probable].
- **Bajo Impacto en Latencia y Datos**: La compresión de imágenes en cliente preserva el plan de datos móviles de los empleados y mantiene el tiempo total de registro $< 3.5\text{ s}$ [Probable].

### 7.2 Riesgos Técnicos y Mitigaciones
- **Riesgo 1: Falsos Rechazos por Cambios de Iluminación o Apariencia**:
  - *Mitigación*: Marcajes con score $< 80\%$ no son rechazados de plano, sino clasificados como `PENDING`, permitiendo al supervisor aprobarlos con justificación auditada sin perjudicar el salario del colaborador [Seguro].
- **Riesgo 2: Consumo de Almacenamiento en Nube**:
  - *Mitigación*: Compresión agresiva a WebP ($\sim 150\text{ KB}$ promedio) y política de purga automática programada según `selfieRetentionDays` [Probable].
- **Riesgo 3: Privacidad y Vulnerabilidad de Archivos**:
  - *Mitigación*: Buckets privados sin acceso público y Signed URLs temporales con vida útil de 15 minutos [Seguro].

---

ADR listo para aprobación del dueño.
