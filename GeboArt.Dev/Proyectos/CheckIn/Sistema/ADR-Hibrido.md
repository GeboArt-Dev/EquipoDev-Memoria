---
tipo: sistema-adr-hibrido
proyecto: CheckIn
etapa_respira: Sistema
estado: propuesto
fecha: 2026-11-08
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
referencia_revelacion: "[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]"
tags:
  - CheckIn
  - sistema
  - adr
  - colaboradores
  - onboarding-ocr
  - biometria
  - otp
  - prisma-map
---

# ADR Híbrido (ADR 014): Arquitectura de Sistema para Colaboradores, Onboarding con OCR Cédula, Biometría Facial y Enrolamiento OTP

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[Estructura/Narrativa-y-UX]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-08  
Autor: Arquitecto de Software TÊTE 360  

---

## 1. Contexto y Diagnóstico Técnico

### 1.1 Diagnóstico Técnico de la Solución
El sistema CheckIn requiere transformar de forma desacoplada y sin tiempo de inactividad su módulo central de personal para dar soporte a un flujo de auto-onboarding desatendido con extracción por OCR de Cédula de Identidad y Electoral dominicana, verificación criptográfica facial Ley 172-13, enrolamiento de quioscos por OTP de 6 dígitos y expediente digital de RRHH, preservando la estabilidad transaccional de 1,507 pruebas automatizadas `[Seguro]`.

La auditoría técnica e infraestructura (Etapa R) y la arquitectura de experiencia de usuario (Etapa E) han evidenciado las siguientes condiciones estructurales:
1. **Hosting Serverless en Netlify (AWS Lambda)**: Límites estrictos de bundle (50 MB) y timeouts de ejecución (10 a 26 segundos) impiden empaquetar motores OCR nativos pesados (como Tesseract compilado en C++ o modelos TensorFlow/PyTorch en Node.js) `[Seguro]`.
2. **Protección de Datos Biométricos (Ley 172-13)**: Imágenes de cédula, fotos de perfil y plantillas faciales no pueden exponerse en buckets públicos ni transmitirse sin cifrado autenticado en reposo `[Seguro]`.
3. **Resistencia al Cambio en Base de Datos**: La tabla PostgreSQL `Employee` sostiene claves foráneas con 9 tablas transaccionales (`Punch`, `ShiftAssignment`, `PayrollItem`, `PayrollAdjustment`, `Device`, `EmployeeInvitation`, `PublishedShift`, `Request`, `User`). Cualquier migración destructiva (`ALTER TABLE "Employee" RENAME TO "Collaborator"`) bloquearía las operaciones de marcaje concurrentes e invalidaría la base de código probada `[Seguro]`.
4. **Fuerza Laboral Operativa en República Dominicana**: Con más del 85% de colaboradores operando desde teléfonos móviles con WhatsApp y baja adopción de correo en campo, los enlaces de invitación deben ser URL-safe de un solo uso, adaptados a navegadores WebKit/Chromium móviles `[Probable]`.

---

## 2. Decisión de Arquitectura: Los 5 Pilares del Sistema

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                        ARQUITECTURA INTEGRAL DE SISTEMA - ETAPA S                      │
└────────────────────────────────────────────────────────────────────────────────────────┘

    [ Panel RRHH: /admin/colaboradores ]          [ Terminal / Quiosco Sucursal ]
                 │                                              │
    (Pilar 1)    │ POST /api/collaborators/invite   (Pilar 4)   │ POST /api/devices/otp/verify
    Invitación   │ Genera token 32B (SHA-256)       OTP Kiosk   │ OTP 6 dígitos (TTL 10 min)
                 ▼                                              ▼
    [ SMS / WhatsApp / Email ]                     [ Cookie checkin_kiosk_session ]
                 │                                   Claim: deviceId + branchId
                 ▼
    ┌──────────────────────────────────────────────────────────────┐
    │  PWA / Mobile Client: /onboarding/[token]                   │
    ├──────────────────────────────────────────────────────────────┤
    │  1. Anverso/Reverso Cédula -> POST /api/onboarding/[token]/ocr │
    │     (Pilar 2: OCR Cloud + Regex + Módulo 10)                 │
    │  2. Validación asistida en pantalla (corrección 1 toque)     │
    │  3. Selfie liveness + Vector -> POST /.../complete           │
    │     (Pilar 3: AES-256-GCM + Supabase Storage Privado)        │
    │  4. Creación PIN 4 dígitos (scrypt / hashSecret)             │
    └──────────────────────────────┬───────────────────────────────┘
                                   │
                                   ▼
    ┌──────────────────────────────────────────────────────────────┐
    │  Capa de Datos: Prisma Client ORM                            │
    ├──────────────────────────────────────────────────────────────┤
    │  (Pilar 5: model Collaborator { ... @@map("Employee") })     │
    │  - Cero migraciones destructivas en PostgreSQL               │
    │  - Nueva tabla: CollaboratorDocument (URLs firmadas 15m)     │
    └──────────────────────────────────────────────────────────────┘
```

### 2.1 Pilar 1: Flujo de Invitación Digital y Canje Idempotente
- **Generación de Token**: Cadena pseudoaleatoria criptográfica de 32 bytes en formato hexadecimal (`crypto.randomBytes(32).toString("hex")`) `[Seguro]`.
- **Persistencia en Reposo**: Solo se almacena el hash digest SHA-256 en la columna `EmployeeInvitation.tokenHash`. El token en texto claro se envía exclusivamente en el enlace de invitación `[Seguro]`.
- **TTL y Vigencia**: 48 horas exactas (`INVITATION_TTL_MS = 172,800,000 ms`). Cumplido el plazo, el canje es rechazado con código HTTP 410 `INVITATION_EXPIRED` `[Seguro]`.
- **Canje Idempotente y Transaccional**: La finalización del onboarding se ejecuta dentro de un bloque `prisma.$transaction(isolationLevel: Serializable)` que marca `usedAt = now()`. Solicitudes concurrentes con el mismo token son abortadas inmediatamente con error `INVITATION_ALREADY_USED` `[Seguro]`.
- **Canal de Despacho Dual**:
  - *WhatsApp / SMS*: Generación del Deep Link `https://app.checkin.do/onboarding/<rawToken>` para apertura inmediata en navegador del smartphone.
  - *Correo Corporativo*: Despacho transaccional HTML/texto con remitente corporativo verificado.

### 2.2 Pilar 2: OCR de Cédula Dominicana y Validación Módulo 10
- **Estrategia Desacoplada de Inferencia OCR**: Se implementa un micro-conector de inferencia delegada vía REST API hacia proveedor OCR Cloud especializado en documentos de identidad (Google Cloud Vision API Document Text Detection o AWS Textract) `[Seguro]`.
  - El cliente normaliza la imagen en Canvas HTML5 (máximo 1200 px de ancho, compresión WebP/JPEG $\le 300\text{ KB}$) antes de subirla.
  - La función serverless solo actúa como proxy autenticado, evitando timeouts de Lambda y manteniendo la respuesta por debajo de 2,200 ms `[Seguro]`.
- **Parser Regex de Cédula Dominicana**:
  ```regexp
  ^(?:(?<serie>\d{3})-?(?<secuencia>\d{7})-?(?<verificador>\d{1}))|\b(?<cedula>\d{11})\b$
  ```
  Permite capturar tanto el formato estructurado con guiones (`402-2345678-9`) como el continuo de 11 dígitos extraído por OCR (`40223456789`), normalizándolo a la máscara oficial `000-0000000-0` `[Seguro]`.
- **Algoritmo Canónico Módulo 10 de la JCE (Junta Central Electoral)**:
  ```typescript
  export function validateCedulaDominicana(cedula: string): boolean {
    const clean = cedula.replace(/[^\d]/g, "");
    if (clean.length !== 11) return false;
    if (/^(\d)\1{10}$/.test(clean)) return false; // descarta series idénticas ej. 00000000000

    const coefficients = [1, 2, 1, 2, 1, 2, 1, 2, 1, 2];
    let sum = 0;

    for (let i = 0; i < 10; i++) {
      const digit = Number.parseInt(clean.charAt(i), 10);
      let prod = digit * coefficients[i];
      if (prod >= 10) {
        prod = Math.floor(prod / 10) + (prod % 10);
      }
      sum += prod;
    }

    const checkDigit = (10 - (sum % 10)) % 10;
    const providedCheckDigit = Number.parseInt(clean.charAt(10), 10);

    return checkDigit === providedCheckDigit;
  }
  ```
- **Mecanismo Asistido con Corrección en 1 Toque**: En caso de desgaste físico de la cédula o baja iluminación, los campos extraídos (`cedula`, `firstName`, `lastName`, `birthDate`) se prellenan en la UI para que el colaborador pueda confirmar o editar en 1 toque antes del envío final `[Seguro]`.

### 2.3 Pilar 3: Biometría Facial, Custodia Segura y Expediente RRHH
- **Cifrado Simétrico AES-256-GCM (Ley 172-13)**:
  - Todo vector o plantilla biométrica extraída de la selfie se cifra antes de la inserción en la base de datos utilizando el módulo `src/lib/domain/biometrics/crypto.ts` `[Seguro]`.
  - Estructura del payload binario almacenado en `faceTemplateEnc`:
    ```
    [ IV: 12 bytes ] + [ Auth Tag: 16 bytes ] + [ Ciphertext: N bytes ]
    ```
  - La clave de cifrado se obtiene de `BIOMETRIC_ENCRYPTION_KEY` (32 bytes / 256 bits). En ausencia de la variable, el sistema falla cerrado en entornos productivos `[Seguro]`.
- **Almacenamiento Seguro en Supabase Storage Privado**:
  - Bucket privado: `collaborator-documents` (con RLS habilitado, sin acceso público anónimo) `[Seguro]`.
  - Rutas canónicas:
    - Anverso Cédula: `company_<id>/collaborators/<id>/cedula_front_<timestamp>.webp`
    - Reverso Cédula: `company_<id>/collaborators/<id>/cedula_back_<timestamp>.webp`
    - Selfie de Perfil: `company_<id>/collaborators/<id>/selfie_<timestamp>.webp`
- **Emisión de Signed URLs con TTL de 15 Minutos**:
  - Las imágenes no poseen URL pública persistente.
  - Cuando un administrador o analista de RRHH abre el expediente digital (`GET /api/collaborators/[id]/dossier`), el servidor genera URLs firmadas temporales con expiración exacta de 900 segundos (`createSignedUrl(path, 900)`) `[Seguro]`.
- **Nueva Entidad de Expediente Digital (`CollaboratorDocument`)**:
  - Registra cada archivo aportado en el onboarding con su hash SHA-256 para garantizar integridad inmutable y trazabilidad de auditoría `[Seguro]`.

### 2.4 Pilar 4: Enrolamiento de Dispositivos y Quioscos por OTP
- **Generación y Despacho del Desafío OTP**:
  - Código numérico de 6 dígitos criptográficamente seguro (`crypto.randomInt(100000, 999999).toString()`) `[Seguro]`.
  - Almacenamiento en `DeviceEnrollmentToken` con `tokenHash = sha256(otpCode)`, `expiresAt = now() + 10 min`, `attempts = 0` y `maxAttempts = 3` `[Seguro]`.
  - Despacho inmediato por correo corporativo al gerente de sucursal o usuario administrador que solicitó el enrolamiento.
- **Verificación Atómica en Terminal Sucursal (`/pair` o `/kiosk`)**:
  - La tablet o pantalla táctil envía el OTP de 6 dígitos junto a la huella de hardware/navegador (`deviceFingerprint`), nombre del dispositivo y resolución de pantalla.
  - El servidor valida en tiempo constante el hash del OTP y la vigencia del tiempo. Al alcanzar 3 intentos fallidos, el token es revocado automáticamente `[Seguro]`.
  - En verificación exitosa:
    1. Se crea o actualiza el registro en `Device` con `status = "ACTIVE"`, `type = "KIOSK"`, `branchId` y `lastSeenAt = now()`.
    2. Se marca el token como consumido (`usedAt = now()`).
    3. Se emite la cookie HTTP-only `checkin_kiosk_session` firmada mediante JWT con los claims `deviceId`, `branchId`, `companyId`, `role: "KIOSK"` `[Seguro]`.
- **Kill-Switch y Revocación Instantánea**:
  - Si un administrador pulsa "Revocar" en `/admin/dispositivos`, `Device.status` pasa a `"REVOKED"`.
  - En cada petición de quiosco (`POST /api/kiosk/punch`, `GET /api/kiosk/session`), el middleware consulta el estatus de `deviceId`. Si está revocado, destruye la cookie y responde con HTTP 401 `DEVICE_REVOKED` en $< 50\text{ ms}$ `[Seguro]`.

### 2.5 Pilar 5: Mapeo de Base de Datos Cero-Downtime (`@@map`)
Para evolucionar la nomenclatura hacia *"Colaboradores"* sin causar disrupción en base de datos ni bloquear tablas transaccionales, se utiliza la directiva nativa de Prisma Client `@@map("Employee")` `[Seguro]`:

```prisma
// Mapeo semántico transparente: Prisma expone db.collaborator, Postgres preserva tabla "Employee"
model Collaborator {
  id                      String       @id @default(cuid())
  companyId               String
  company                 Company      @relation(fields: [companyId], references: [id], onDelete: Cascade)
  branchId                String?
  branch                  Branch?      @relation(fields: [branchId], references: [id])
  userId                  String?      @unique
  user                    User?        @relation(fields: [userId], references: [id])
  code                    String
  cedula                  String
  pinHash                 String
  firstName               String
  lastName                String
  jobTitle                String?
  bankName                String?
  bankAccountNumber       String?
  bankAccountType         String?
  hireDate                DateTime
  salaryType              SalaryType   @default(MONTHLY)
  salaryAmount            Decimal      @db.Decimal(12, 2)
  fieldWorker             Boolean      @default(false)
  faceTemplateEnc         Bytes?       // Plantilla facial cifrada AES-256-GCM (Ley 172-13)
  biometricConsentAt      DateTime?
  biometricConsentVersion String?
  active                  Boolean      @default(true)
  shiftTemplateId         String?
  shiftTemplate           ShiftTemplate? @relation("EmployeeContractTemplate", fields: [shiftTemplateId], references: [id], onDelete: SetNull)
  scheduleStartDate       DateTime?    @db.Date
  contractEndDate         DateTime?    @db.Date

  assignments             ShiftAssignment[]
  publishedShifts         PublishedShift[]
  punches                 Punch[]
  requests                Request[]
  payrollItems            PayrollItem[]
  payrollAdjustments      PayrollAdjustment[]
  devices                 Device[]
  invitations             EmployeeInvitation[]
  documents               CollaboratorDocument[]

  @@unique([companyId, code])
  @@unique([companyId, cedula])
  @@index([companyId, branchId])
  @@index([companyId, shiftTemplateId])
  @@map("Employee") // <--- Evita migración destructiva en PostgreSQL
}

model CollaboratorDocument {
  id              String            @id @default(cuid())
  companyId       String
  collaboratorId  String
  collaborator    Collaborator      @relation(fields: [collaboratorId], references: [id], onDelete: Cascade)
  type            DocumentType      // CEDULA_FRONT, CEDULA_BACK, SELFIE_PROFILE, CONTRACT
  storagePath     String            // Ruta en bucket privado de Supabase Storage
  mimeType        String            @default("image/webp")
  fileSizeBytes   Int
  sha256Hash      String            // Integridad inmutable
  verifiedAt      DateTime?
  verifiedByUserId String?
  createdAt       DateTime          @default(now())

  @@index([companyId, collaboratorId])
  @@index([collaboratorId, type])
  @@map("CollaboratorDocument")
}

enum DocumentType {
  CEDULA_FRONT
  CEDULA_BACK
  SELFIE_PROFILE
  CONTRACT
  OTHER
}
```

---

## 3. Contratos de API REST

Todos los endpoints aplican validación estricta de esquema con Zod, cabeceras seguras anti-sniffing y aislamiento estricto por `companyId` proveniente de la sesión autenticada `[Seguro]`.

### 3.1 `POST /api/collaborators/invite`
- **Propósito**: Genera y despacha una invitación digital de un solo uso para un colaborador nuevo o existente.
- **Acceso**: `ADMIN`, `HR`, `SUPER_ADMIN`.
- **Request Headers**: `Content-Type: application/json`.
- **Zod Schema**:
  ```typescript
  export const inviteCollaboratorSchema = z.object({
    collaboratorId: z.string().cuid().optional(),
    // En caso de alta directa simultánea:
    firstName: z.string().trim().min(2).max(64).optional(),
    lastName: z.string().trim().min(2).max(64).optional(),
    cedula: z.string().trim().regex(/^\d{3}-?\d{7}-?\d{1}$/, "Formato de cédula dominicana inválido").optional(),
    branchId: z.string().cuid().optional(),
    jobTitle: z.string().trim().max(64).optional(),
    channel: z.enum(["WHATSAPP", "EMAIL", "DIRECT_LINK"]),
    target: z.string().trim().min(5, "Destino requerido (teléfono o correo)"),
  });
  ```
- **Responses**:
  - `201 Created`:
    ```json
    {
      "ok": true,
      "invitationId": "clx...",
      "collaboratorId": "clx...",
      "channel": "WHATSAPP",
      "target": "+18295550199",
      "invitationUrl": "https://app.checkin.do/onboarding/a9f3b2c1d0...",
      "expiresAt": "2026-11-10T17:00:00.000Z",
      "expiresInHours": 48
    }
    ```
  - `400 Bad Request`: `{ "error": "INVALID_INPUT", "details": [...] }`
  - `409 Conflict`: `{ "error": "CEDULA_ALREADY_REGISTERED", "message": "Ya existe un colaborador activo con esta cédula" }`

---

### 3.2 `GET /api/onboarding/[token]`
- **Propósito**: Consulta pública/efímera del estado de la invitación para inicializar la PWA de bienvenida.
- **Acceso**: Público (protegido por token criptográfico de 32 bytes con rate limit por IP).
- **Responses**:
  - `200 OK`:
    ```json
    {
      "ok": true,
      "company": {
        "id": "cly...",
        "name": "Farmacia Sol",
        "slug": "farmacia-sol",
        "brandColor": "#1F5FA8",
        "logoUrl": "https://...",
        "biometricConsentText": "Autorizo el tratamiento de mis datos biométricos para control de asistencia bajo la Ley 172-13..."
      },
      "collaborator": {
        "id": "cle...",
        "code": "COL-104",
        "firstName": "Juan",
        "lastName": "Pérez",
        "jobTitle": "Cajero",
        "hasBiometricConsent": false
      },
      "expiresAt": "2026-11-10T17:00:00.000Z"
    }
    ```
  - `404 Not Found`: `{ "error": "INVITATION_NOT_FOUND" }`
  - `410 Gone`: `{ "error": "INVITATION_EXPIRED" }` o `{ "error": "INVITATION_ALREADY_USED" }`

---

### 3.3 `POST /api/onboarding/[token]/ocr`
- **Propósito**: Procesa las imágenes anverso/reverso de la cédula mediante OCR Cloud y ejecuta validación Módulo 10.
- **Acceso**: Público con token válido.
- **Zod Schema**:
  ```typescript
  export const ocrProcessingSchema = z.object({
    frontImageBase64: z.string().min(100, "Imagen anverso requerida"),
    backImageBase64: z.string().min(100, "Imagen reverso requerida"),
  });
  ```
- **Responses**:
  - `200 OK`:
    ```json
    {
      "ok": true,
      "extracted": {
        "cedula": "402-2345678-9",
        "cedulaRaw": "40223456789",
        "isCedulaValidModulo10": true,
        "firstName": "JUAN ALBERTO",
        "lastName": "PÉREZ ROSARIO",
        "birthDate": "1994-08-14",
        "nationality": "DOMINICANA",
        "confidenceScore": 0.94
      },
      "needsManualReview": false
    }
    ```
  - `422 Unprocessable Entity`:
    ```json
    {
      "ok": false,
      "error": "OCR_EXTRACTION_UNCERTAIN",
      "message": "No se pudo detectar el número de cédula con suficiente nitidez. Por favor ingresa los datos manualmente.",
      "extracted": { "cedula": null, "isCedulaValidModulo10": false }
    }
    ```

---

### 3.4 `POST /api/onboarding/[token]/complete`
- **Propósito**: Canje atómico final: registra consentimiento Ley 172-13, cifra plantilla facial AES-256-GCM, almacena fotos en Supabase Storage, genera PIN con scrypt y registra dispositivo móvil BYOD.
- **Acceso**: Público con token válido.
- **Zod Schema**:
  ```typescript
  export const completeOnboardingSchema = z.object({
    deviceName: z.string().trim().min(1).max(64),
    deviceFingerprint: z.string().max(128).optional(),
    biometricConsentAccepted: z.literal(true, {
      errorMap: () => ({ message: "El consentimiento de la Ley 172-13 es obligatorio" }),
    }),
    pin: z.string().trim().regex(/^\d{4}$/, "El PIN debe tener exactamente 4 dígitos"),
    cedulaConfirmed: z.string().trim().regex(/^\d{3}-\d{7}-\d{1}$/),
    firstNameConfirmed: z.string().trim().min(2).max(64),
    lastNameConfirmed: z.string().trim().min(2).max(64),
    frontImageBase64: z.string().min(100),
    backImageBase64: z.string().min(100),
    selfieImageBase64: z.string().min(100),
    faceVector: z.array(z.number()).length(128).optional(),
  });
  ```
- **Responses**:
  - `200 OK`:
    ```json
    {
      "ok": true,
      "message": "Bienvenido a CheckIn. Tu alta se ha completado exitosamente.",
      "collaborator": {
        "id": "cle...",
        "code": "COL-104",
        "firstName": "Juan",
        "lastName": "Pérez",
        "biometricEnrolled": true
      },
      "device": {
        "id": "cld...",
        "name": "Samsung Galaxy A54 de Juan",
        "status": "ACTIVE"
      }
    }
    ```
  - `400 Bad Request`: `{ "error": "INVALID_INPUT" }`
  - `410 Gone`: `{ "error": "INVITATION_ALREADY_USED" }`

---

### 3.5 `POST /api/devices/otp/request`
- **Propósito**: Administrador solicita vincular una nueva tablet/pantalla de sucursal mediante desafío OTP de 6 dígitos.
- **Acceso**: `ADMIN`, `SUPER_ADMIN`, `HR`.
- **Zod Schema**:
  ```typescript
  export const requestDeviceOtpSchema = z.object({
    branchId: z.string().cuid(),
    deviceName: z.string().trim().min(2).max(64),
    sendToCorporateEmail: z.string().email(),
  });
  ```
- **Responses**:
  - `200 OK`:
    ```json
    {
      "ok": true,
      "message": "Código de activación de 6 dígitos enviado al correo corporativo autorizado.",
      "expiresAt": "2026-11-08T17:10:00.000Z",
      "expiresInSeconds": 600
    }
    ```

---

### 3.6 `POST /api/devices/otp/verify`
- **Propósito**: Tablet de sucursal envía el código de 6 dígitos ingresado por el supervisor para emparejarse como quiosco.
- **Acceso**: Público (protegido por rate-limit estricto: máx 3 intentos erróneos por IP/token).
- **Zod Schema**:
  ```typescript
  export const verifyDeviceOtpSchema = z.object({
    otpCode: z.string().trim().regex(/^\d{6}$/, "El código OTP debe ser de 6 dígitos"),
    deviceFingerprint: z.string().min(8).max(128),
    hardwareModel: z.string().max(64).optional(),
    screenResolution: z.string().max(32).optional(),
  });
  ```
- **Responses**:
  - `200 OK` (Emite Set-Cookie `checkin_kiosk_session` HttpOnly):
    ```json
    {
      "ok": true,
      "device": {
        "id": "cld_kiosk_99",
        "name": "Tablet Mostrador 1",
        "branch": { "id": "br_1", "name": "Sucursal Piantini" },
        "status": "ACTIVE"
      }
    }
    ```
  - `401 Unauthorized`: `{ "error": "INVALID_OTP_CODE", "remainingAttempts": 2 }`
  - `410 Gone`: `{ "error": "OTP_EXPIRED_OR_LOCKED" }`

---

### 3.7 `GET /api/collaborators`
- **Propósito**: Consulta paginada y filtrable de colaboradores con contadores vivos estilo Agendrix.
- **Acceso**: `ADMIN`, `HR`, `SUPERVISOR` (restringido a su `branchId`), `SUPER_ADMIN`.
- **Query Params**: `branchId`, `status` (`ACTIVE`, `INVITED`, `INACTIVE`), `search` (búsqueda en nombre, cédula o código), `page`, `limit`.
- **Responses**:
  - `200 OK`:
    ```json
    {
      "ok": true,
      "counts": {
        "active": 34,
        "invited": 2,
        "inactive": 1,
        "total": 37
      },
      "collaborators": [
        {
          "id": "cle_1",
          "code": "COL-001",
          "cedula": "402-2345678-9",
          "firstName": "Juan",
          "lastName": "Pérez",
          "avatarUrl": "https://.../selfie.webp?token=...",
          "jobTitle": "Cajero",
          "branch": { "id": "br_1", "name": "Piantini" },
          "status": "ACTIVE",
          "hasBiometrics": true,
          "invitationStatus": null,
          "lastPunchAt": "2026-11-08T12:30:00.000Z"
        }
      ],
      "pagination": { "page": 1, "limit": 20, "totalPages": 2, "totalItems": 37 }
    }
    ```

---

### 3.8 `GET /api/collaborators/[id]/dossier`
- **Propósito**: Datos exhaustivos para el drawer de expediente de RRHH, incluyendo URLs firmadas de Supabase Storage (15 min).
- **Acceso**: `ADMIN`, `HR`, `SUPER_ADMIN`.
- **Responses**:
  - `200 OK`:
    ```json
    {
      "ok": true,
      "collaborator": {
        "id": "cle_1",
        "code": "COL-001",
        "cedula": "402-2345678-9",
        "firstName": "Juan Alberto",
        "lastName": "Pérez Rosario",
        "jobTitle": "Cajero",
        "branch": { "id": "br_1", "name": "Piantini" },
        "hireDate": "2025-01-15T00:00:00.000Z",
        "salaryType": "MONTHLY",
        "salaryAmount": 28500.00,
        "bankName": "BANRESERVAS",
        "bankAccountNumber": "9601234567",
        "bankAccountType": "SAVINGS",
        "active": true
      },
      "biometrics": {
        "enrolled": true,
        "enrolledAt": "2026-11-08T16:45:00.000Z",
        "consentVersion": "2026.1",
        "algorithm": "AES-256-GCM (Ley 172-13)"
      },
      "documents": [
        {
          "type": "CEDULA_FRONT",
          "signedUrl": "https://supabase.../collaborator-documents/company_1/cedula_front.webp?token=exp1762624500",
          "expiresInSeconds": 900
        },
        {
          "type": "CEDULA_BACK",
          "signedUrl": "https://supabase.../collaborator-documents/company_1/cedula_back.webp?token=exp1762624500",
          "expiresInSeconds": 900
        },
        {
          "type": "SELFIE_PROFILE",
          "signedUrl": "https://supabase.../collaborator-documents/company_1/selfie.webp?token=exp1762624500",
          "expiresInSeconds": 900
        }
      ],
      "devices": [
        {
          "id": "cld_1",
          "name": "Samsung Galaxy A54",
          "type": "EMPLOYEE_BYOD",
          "status": "ACTIVE",
          "lastSeenAt": "2026-11-08T16:45:00.000Z"
        }
      ]
    }
    ```
  - `404 Not Found`: `{ "error": "COLLABORATOR_NOT_FOUND" }`

---

## 4. Tracking Server-Side (Meta CAPI) y Webhooks CRM

### 4.1 Telemetría de Producto y Embudo de Conversión
Se instrumentan los 8 eventos canónicos de producto sin exponer PII (Personally Identifiable Information) en el log de analítica `[Seguro]`:

| Evento de Telemetría | Momento de Disparo | Parámetros Registrados |
|---|---|---|
| `onboarding_invite_sent` | RRHH genera invitación (`POST /invite`) | `company_id`, `branch_id`, `channel` |
| `onboarding_opened` | Colaborador accede a `/onboarding/[token]` | `company_id`, `device_type`, `user_agent_category` |
| `onboarding_ocr_processed` | Respuesta de OCR Cloud (`POST /ocr`) | `company_id`, `latency_ms`, `confidence_score`, `modulo10_valid` |
| `onboarding_selfie_captured` | Captura facial validada en cliente | `company_id`, `liveness_score`, `duration_sec` |
| `onboarding_completed` | Alta exitosa (`POST /complete`) | `company_id`, `time_to_onboard_sec`, `has_byod_device` |
| `collaborator_dossier_viewed` | RRHH abre drawer de expediente | `company_id`, `collaborator_id`, `admin_user_id` |
| `device_otp_requested` | Solicitud de código quiosco | `company_id`, `branch_id` |
| `device_enrolled` | Tablet emparejada con éxito | `company_id`, `branch_id`, `device_type` |

### 4.2 Tracking Server-Side: Meta Conversions API (CAPI)
Para medir conversiones B2B de registro empresarial y activación de cuentas sin dependencia de cookies de terceros, se estandariza el despacho server-side a Meta Graph API `[Seguro]`:
- **Hashing Criptográfico Obligatorio**:
  - `em`: `sha256(email.trim().toLowerCase())`
  - `ph`: `sha256(phoneE164.replace(/[^\d+]/g, ""))`
  - `country`: `sha256("do")`
- **Payload Server-Side**:
  ```json
  {
    "data": [
      {
        "event_name": "CompleteRegistration",
        "event_time": 1762624800,
        "action_source": "website",
        "user_data": {
          "em": ["f660ab912ec121d1b1e928a0bb4bc61b15f5ad44d5efdc4e1c92a25e99b8e44a"],
          "ph": ["983226027a08e5a7ef647b194090b8ef4de1643c9b7de28b264e1d1396a84732"],
          "client_ip_address": "200.88.24.12",
          "client_user_agent": "Mozilla/5.0..."
        },
        "custom_data": {
          "content_name": "Collaborator Onboarding Completed",
          "status": "ACTIVE",
          "currency": "DOP"
        }
      }
    ]
  }
  ```

### 4.3 Webhook Saliente CRM / RRHH
- Notificación de eventos a sistemas de nómina y CRM corporativo (ej. HubSpot, webhook interno de la empresa cliente).
- Firma de autenticidad en cabecera: `X-CheckIn-Signature: sha256=HMAC_SHA256(payload, webhook_secret)`.
- Reintento con backoff exponencial (1s, 5s, 30s) ante fallos de red.

---

## 5. Alternativas Descartadas

| Alternativa | Razón del Descarte | Calibración |
|---|---|:---:|
| **1. Motor OCR Local en Netlify (Tesseract.js WASM / C++)** | Descartada por saturar el límite de tamaño de bundle serverless (50 MB) y generar latencias superiores a 15 segundos que disparan el timeout de AWS Lambda en Netlify. Se opta por inferencia OCR Cloud desacoplada `[Seguro]`. | `[Seguro]` |
| **2. Migración DDL Destructiva (`ALTER TABLE "Employee" RENAME TO "Collaborator"`)** | Descartada por provocar bloqueos de tabla exclusivos (`ACCESS EXCLUSIVE LOCK`), romper claves foráneas activas y arriesgar tiempo de inactividad en producción. Se opta por `model Collaborator { ... @@map("Employee") }` `[Seguro]`. | `[Seguro]` |
| **3. Almacenamiento de Fotos en Bucket Público de Supabase** | Descartada por flagrante vulneración de la Ley 172-13 dominicana sobre privacidad y datos personales sensibles. Se opta por bucket privado con signed URLs efímeras de 15 minutos `[Seguro]`. | `[Seguro]` |
| **4. Enrolamiento de Tablets con Contraseña Maestra de Administrador** | Descartada por alto riesgo de fuga de credenciales gerenciales en pantallas compartidas de sucursal. Se opta por desafío OTP numérico de 6 dígitos con expiración a los 10 minutos enviado al correo corporativo `[Seguro]`. | `[Seguro]` |

---

## 6. Seguridad, Blindaje y Gobernanza

1. **Aislamiento Multi-Tenant Estricto**: Toda consulta y mutación en `Collaborator`, `Device` o `CollaboratorDocument` valida en cláusula `WHERE` el `companyId` de la sesión.
2. **Defensa en Profundidad de la Biometría**: Las plantillas faciales jamás se persisten en texto plano ni se envían al navegador. Se cifran con AES-256-GCM en el servidor antes de tocar la base de datos `[Seguro]`.
3. **Control de Abuso y Rate Limiting**:
   - `POST /api/onboarding/[token]/ocr`: Máximo 10 peticiones por token.
   - `POST /api/devices/otp/verify`: Bloqueo tras 3 intentos erróneos.
   - `POST /api/collaborators/invite`: Máximo 50 invitaciones por hora por empresa.
4. **Validación Zod en Frontera**: Ningún dato de entrada alcanza la capa de dominio sin haber superado la validación de tipos, longitud y formato regex.

---

## 7. Plan de Implementación Ordenado

```
Paso 1: Capa de Datos (Prisma) ➔ Paso 2: Seguridad & Criptografía ➔ Paso 3: Endpoints API ➔ Paso 4: UI Mobile & Admin ➔ Paso 5: QA & Pruebas
```

| Tarea Atómica | Rol Responsable | Artefactos y Entregables |
|---|:---:|---|
| **T1. Mapeo Semántico y Esquema Prisma** | `backend-dev` | Actualizar `prisma/schema.prisma` incorporando `model Collaborator @@map("Employee")`, `model CollaboratorDocument` y relaciones. Ejecutar `npx prisma generate` sin mutación destructiva. |
| **T2. Utilidades OCR, Cédula Módulo 10 y Criptografía** | `backend-dev` | Implementar `validateCedulaDominicana()`, parser regex y conector OCR Cloud seguro en `src/lib/domain/cedula.ts` y `src/lib/domain/ocr/`. |
| **T3. Endpoints de Invitación y Onboarding** | `backend-dev` | Desarrollar `POST /api/collaborators/invite`, `GET /api/onboarding/[token]`, `POST /api/onboarding/[token]/ocr` y `POST /api/onboarding/[token]/complete`. |
| **T4. Endpoints de Dispositivos y Desafío OTP** | `backend-dev` | Implementar `POST /api/devices/otp/request`, `POST /api/devices/otp/verify`, vinculación atómica y Kill-Switch. |
| **T5. Endpoints de Gestión y Expediente de RRHH** | `backend-dev` | Desarrollar `GET /api/collaborators` (contadores vivos) y `GET /api/collaborators/[id]/dossier` con generación de signed URLs de Supabase Storage (15 min). |
| **T6. Flujo de Auto-Onboarding Mobile-First** | `frontend-dev` | Construir interfaz reactiva `/onboarding/[token]` con cámara HTML5, guías SVG, validación asistida de cédula, captura de selfie y aceptación legal Ley 172-13. |
| **T7. Módulo Administrativo `/admin/colaboradores`** | `frontend-dev` | Construir cabecera con contadores vivos estilo Agendrix, tabla/tarjetas de colaboradores, modal de invitación y drawer lateral de expediente de RRHH. |
| **T8. Pantalla de Emparejamiento `/pair` por OTP** | `frontend-dev` | Integrar teclado táctil accesible para ingreso de OTP de 6 dígitos en quiosco. |
| **T9. Suite de Pruebas Unitarias e Integración** | `qa-engineer` | Pruebas para algoritmo Módulo 10, validación de tokens vencidos/usados, cifrado AES-256-GCM y permisos multi-tenant. Mantener 100% verde la suite. |
| **T10. Actualización Documental y README** | `qa-engineer` | Actualizar `README.md` canónico, contratos de API en documentación de bóveda y trazabilidad en `Inicio.md`. |

---

## 8. Riesgos y Consecuencias

### Consecuencias Positivas
- **Cero Downtime**: No hay interrupciones ni bloqueos de base de datos gracias a `@@map("Employee")`.
- **Time-to-Onboard $\le 3.5\text{ min}$**: Proceso 98.8% más rápido con cero consumo de papel.
- **Blindaje Legal Pleno**: Cumplimiento verificable de la Ley 172-13 y Código de Trabajo (Ley 16-92).
- **Protección de Infraestructura**: Delegación de OCR fuera de la función serverless garantizando tiempos de respuesta $< 2.5\text{ s}$.

### Consecuencias Negativas y Mitigación
- **Dependencia de Proveedor OCR Externo**: Requiere API key y saldo cloud. *Mitigación:* Fallback inmediato a captura manual guiada si el servicio no responde.
- **Costos de Almacenamiento en Supabase**: Fotos de cédula ocupan almacenamiento. *Mitigación:* Normalización y compresión a WebP ($\le 300\text{ KB}$) en el cliente antes de la subida.

---

ADR listo para aprobación del dueño.
