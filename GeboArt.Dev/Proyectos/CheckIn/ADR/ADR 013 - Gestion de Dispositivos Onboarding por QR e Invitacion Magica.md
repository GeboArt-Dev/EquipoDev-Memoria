---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-08
---
# ADR 013 - Gestión de Dispositivos, Onboarding por QR e Invitación Mágica

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-08  
Autor: Arquitecto de Software  

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Problemática de Negocio
El despliegue de estaciones de marcaje de asistencia (quioscos en tablets) y el aprovisionamiento de colaboradores en empresas dominicanas enfrentan fricciones de seguridad y experiencia operativa críticas [Seguro]:
1. **Fricción en Activación de Terminales Compartidas**: Ingresar contraseñas administrativas complejas o secrets en tablets táctiles de sucursal expone las credenciales de gestión ante personal operativo y ralentiza la instalación de nuevos quioscos [Seguro].
2. **Falta de Trazabilidad e Inventario de Hardware**: Aunque el ADR 012 introdujo la sesión `checkin_kiosk_session`, esta operaba ligada abstractamente a `(companyId, branchId)` sin un registro persistente de dispositivo físico (`Device`), impidiendo auditar qué tablet física está activa, cuándo reportó telemetría (`lastSeenAt`) o revocar selectivamente una terminal robada o desincorporada [Seguro].
3. **Onboarding Móvil Lento y Descentralizado**: El enrolamiento inicial de empleados requiere creación manual de PIN, captura de fotos por administradores y firma de consentimiento en papel. Esto frena la adopción en masa y vulnera la Ley 172-13 sobre Protección de Datos de Carácter Personal en República Dominicana si no existe un consentimiento digital trazable con primera selfie biométrica cifrada [Seguro].

Para resolver estas debilidades, se define un ecosistema unificado de aprovisionamiento seguro basado en:
- Panel administrativo de inventario y revocación en `/admin/dispositivos`.
- Emparejamiento por QR dinámico efímero (TTL corto) para quioscos y tablets sin tecleo de claves.
- Enlace de invitación por correo (Magic Link de un solo uso con TTL de 48h) para onboarding autónomo del colaborador (PIN + Consentimiento Ley 172-13 + primera selfie biométrica).
- Cifrado simétrico autenticado AES-256-GCM para la plantilla facial base (`faceTemplateEnc`) y control de revocación instantánea (Kill-Switch) en servidor [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|---|:---:|---|
| **H1** Inventario y Estado de Dispositivos (`/admin/dispositivos`) | **Must** | Listado de terminales físicas clasificadas por tipo (`KIOSK` / `EMPLOYEE_BYOD`), sucursal, empleado asignado, telemetría `lastSeenAt` y estatus (`ACTIVE` / `REVOKED`) [Seguro]. |
| **H2** Emparejamiento de Quiosco por QR Dinámico | **Must** | Generación de token efímero firmado o almacenado en hash SHA-256 con TTL de 10 min; lectura por cámara de tablet en `/kiosk/enrolar` o `/enrolar` y activación atómica sin credenciales manuales [Seguro]. |
| **H3** Revocación Instantánea (Device Kill-Switch) | **Must** | Acción administrativa de revocación inmediata (`POST /api/devices/:id/revoke`), marcando `Device.status = "REVOKED"` e invalidando de inmediato cualquier sesión activa ligada a `deviceId` en el siguiente latido o marcaje [Seguro]. |
| **H4** Invitación por Correo y Magic Link para Colaborador | **Must** | Generación de token seguro aleatorio (32 bytes) con hash SHA-256 en BD (`EmployeeInvitation`) y TTL de 48 horas; despacho transaccional de correo con magic link de un solo uso [Seguro]. |
| **H5** Autoservicio de Onboarding y Firma Ley 172-13 | **Must** | Flujo guiado en cliente (`/onboarding/[token]`): confirmación de datos, creación de PIN de 4 dígitos, aceptación explícita de consentimiento biométrico digital con timestamp UTC y versión legal [Seguro]. |
| **H6** Captura de Primera Selfie y Enrolamiento Cifrado | **Must** | Extracción de vector biométrico de selfie de alta calidad, cifrado en reposo con AES-256-GCM en `faceTemplateEnc` y almacenamiento inmutable de la foto base en bucket privado de Supabase Storage [Seguro]. |
| **H7** Enlace Opcional de Dispositivo Móvil BYOD | **Should** | Registro del smartphone del colaborador como dispositivo `EMPLOYEE_BYOD` con huella digital de navegador (`deviceFingerprint`), previniendo uso concurrente o suplantación no autorizada [Probable]. |
| **H8** Exclusiones Formales | **Won't** | No se implementa gestión MDM corporativa de bajo nivel (bloqueo de SO Android/iOS); no se implementan lecturas de IMEI o direcciones MAC nativas (restringidas por la sandbox del navegador web) [Seguro]. |

---

## 2. Decisión

### 2.1 Resumen de la Solución Elegida

Se estructura la solución sobre cinco ejes de arquitectura:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                       ARQUITECTURA DE DISPOSITIVOS Y ONBOARDING             │
└─────────────────────────────────────────────────────────────────────────────┘

       [ Panel Admin: /admin/dispositivos ]
             │                       │
      (1) QR Dinámico         (2) Magic Link
       TTL: 10 min             TTL: 48 horas
      SHA-256 en BD           SHA-256 en BD
             │                       │
             ▼                       ▼
    ┌─────────────────┐     ┌────────────────────────────────┐
    │ Tablet / Kiosk  │     │ Smartphone Colaborador (BYOD) │
    │ Escaneo / Enrol │     │ /onboarding/[token]            │
    └────────┬────────┘     └───────────────┬────────────────┘
             │                              │
             │ Handshake                    │ 1. Define PIN (scrypt)
             │ atómico                      │ 2. Consentimiento Ley 172-13
             ▼                              │ 3. Selfie base + AES-256-GCM
    ┌─────────────────┐                     ▼
    │  Device Record  │             ┌────────────────────────┐
    │  status: ACTIVE │◄────────────┤ Actualiza Employee     │
    │  deviceId en JWT│             │ status: ACTIVE         │
    └────────┬────────┘             └────────────────────────┘
             │
             │ Heartbeat / Punch
             ▼
    ┌──────────────────────────────────────────────┐
    │ Interceptor de Seguridad: ¿Device REVOKED?   │
    │  - Si REVOKED: Expulsa sesión / HTTP 401     │
    │  - Si ACTIVE: Procesa solicitud              │
    └──────────────────────────────────────────────┘
```

1. **Entidad de Dispositivo (`model Device`) e Identificador Criptográfico**:
   - Se crea la tabla `Device` como entidad de primer orden en Postgres (`prisma/schema.prisma`).
   - Cada terminal física vinculada (quiosco o BYOD) posee un `id` único (CUID).
   - Toda cookie de quiosco (`checkin_kiosk_session`) o sesión de dispositivo transporta el claim obligatorio `deviceId`.
   - Cada llamada a `POST /api/kiosk/punch`, `GET /api/kiosk/session` y marcaje móvil valida el estado de `Device.status`. Si es `REVOKED`, aborta con HTTP 401 (`DEVICE_REVOKED`) y destruye la cookie local [Seguro].

2. **Emparejamiento Ágil por QR Dinámico (`DeviceEnrollmentToken`)**:
   - El administrador solicita emparejamiento desde `/admin/dispositivos` indicando sucursal y nombre del dispositivo (ej. "Tablet Mostrador 1").
   - El servidor genera un token criptográfico en crudo de 32 bytes (`rawToken`), almacena `sha256(rawToken)` en `DeviceEnrollmentToken` con `expiresAt = now() + 10 min`, y devuelve el payload para dibujar el QR dinámico en pantalla.
   - La tablet enfoca el QR o navega la URL decodificada (`/kiosk/enrolar?token=...`).
   - El endpoint `POST /api/devices/enroll` verifica el token en tiempo constante, crea el registro `Device`, vincula la sucursal, invalida el token (`usedAt = now()`), y emite la cookie `checkin_kiosk_session` con `deviceId` incrustado [Seguro].

3. **Invitaciones Mágicas por Correo (`EmployeeInvitation`)**:
   - Generación de token URL-safe de 32 bytes (`rawToken`), almacenando únicamente su hash SHA-256 en reposo (`EmployeeInvitation.tokenHash`).
   - Caducidad estricta de 48 horas (`expiresAt = now() + 48h`).
   - El correo transaccional conduce a `/onboarding/[token]`. Al canjearse, el token se marca como `usedAt = now()`, impidiendo reutilización (replay attacks) [Seguro].

4. **Flujo de Onboarding Criptográfico y Biométrico del Colaborador**:
   - **PIN Seguro**: Se recibe el PIN de 4 a 6 dígitos y se hashea mediante `scrypt` con salt aleatorio de 16 bytes usando `hashSecret()` [Seguro].
   - **Consentimiento Ley 172-13**: Registro mandatorio de `biometricConsentAt = now()` y `biometricConsentVersion = "2026.1"` [Seguro].
   - **Cifrado AES-256-GCM de Plantilla Facial**:
     - La primera selfie de referencia se procesa para obtener el embedding / vector facial base.
     - Se cifra con algoritmo estándar de la industria **AES-256-GCM**:
       $$\text{Ciphertext} = \text{AES-256-GCM}_{K}(\text{IV}_{12}, \text{Vector}, \text{AAD})$$
       Donde $K$ es `BIOMETRIC_ENCRYPTION_KEY` (clave maestra de 256 bits derivada del entorno).
     - Se persiste en `Employee.faceTemplateEnc` como `Buffer` conteniendo `[IV de 12 bytes] + [Tag de autenticación de 16 bytes] + [Payload cifrado]` [Seguro].
     - La imagen fotográfica WebP se resguarda en Supabase Storage en el bucket privado `biometrics-templates` bajo `companies/{companyId}/employees/{employeeId}/reference_selfie.webp` [Seguro].

5. **Módulo Administrativo `/admin/dispositivos`**:
   - Vista moderna en Server Component con Client Actions:
     * Métricas de cabecera: Total Quioscos, Tablets Activas, Dispositivos Revocados, Enrolamientos Pendientes.
     * Tabla interactiva de inventario con filtros por sucursal y tipo de dispositivo.
     * Modal de "Nuevo Quiosco": genera y proyecta el QR dinámico con cuenta regresiva en vivo de expiración.
     * Botón de "Revocar Acceso": modal de confirmación con registro inmediato en `AuditLog`.

### 2.2 Componentes Afectados y Archivos del Proyecto

```
src/
├── app/
│   ├── admin/
│   │   └── dispositivos/
│   │       ├── page.tsx                      [CREAR] Vista principal del inventario de dispositivos
│   │       ├── actions.ts                    [CREAR] Server Actions: crear token QR, revocar dispositivo, listar
│   │       ├── device-table.tsx              [CREAR] Tabla de dispositivos con badges de estatus y telemetría
│   │       ├── new-kiosk-modal.tsx           [CREAR] Modal de generación de QR dinámico para quiosco
│   │       └── revoke-device-dialog.tsx      [CREAR] Diálogo de confirmación de revocación inmediata
│   ├── onboarding/
│   │   └── [token]/
│   │       ├── page.tsx                      [CREAR] Server Component: valida token y carga contexto de onboarding
│   │       ├── onboarding-wizard.tsx         [CREAR] Client Component: flujo por pasos (PIN, Consentimiento, Selfie)
│   │       └── steps/
│   │           ├── pin-step.tsx              [CREAR] Paso 1: Creación y confirmación de PIN
│   │           ├── consent-step.tsx          [CREAR] Paso 2: Aceptación legal Ley 172-13
│   │           └── selfie-step.tsx           [CREAR] Paso 3: Captura de primera selfie de enrolamiento
│   └── api/
│       ├── devices/
│       │   ├── qr/
│       │   │   └── route.ts                  [CREAR] POST: Genera token de enrolamiento efímero para QR
│       │   ├── enroll/
│       │   │   └── route.ts                  [CREAR] POST: Canjea token QR, registra Device y emite sesión
│       │   └── [id]/
│       │       └── revoke/
│       │           └── route.ts              [CREAR] POST: Revocación inmediata de dispositivo
│       ├── employees/
│       │   └── invite/
│       │       └── route.ts                  [CREAR] POST: Despacha invitación mágica por correo
│       └── onboarding/
│           ├── validate/
│           │   └── route.ts                  [CREAR] GET: Valida vigencia de token de invitación
│           └── complete/
│               └── route.ts                  [CREAR] POST: Procesa PIN, consentimiento y selfie cifrada
├── lib/
│   ├── auth/
│   │   ├── kiosk-session.ts                  [MODIFICAR] Incorporar claim obligatorio deviceId y validación activa
│   │   ├── device-guard.ts                   [CREAR] Validación de integridad de dispositivo y revocación en runtime
│   │   └── tokens.ts                         [CREAR] Funciones criptográficas para hashing SHA-256 de tokens
│   ├── crypto/
│   │   └── biometrics.ts                     [CREAR] Encriptación y desencriptación simétrica AES-256-GCM
│   └── mail/
│       └── invitation.ts                     [CREAR] Plantilla y despacho de correo de invitación mágica
prisma/
└── schema.prisma                             [MODIFICAR] Nuevos modelos Device, DeviceEnrollmentToken, EmployeeInvitation
```

---

## 3. Alternativas Descartadas

| Alternativa Descartada | Justificación Técnica del Descarte |
|---|---|
| **1. Contraseñas estáticas compartidas para tablets de sucursal** | Vulnerabilidad mayor: los supervisores o empleados comparten la clave en chats de WhatsApp; desvincular un dispositivo requiere cambiar la contraseña en todas las tablets de la sucursal [Seguro]. |
| **2. Tokens de invitación persistentes sin caducidad** | Inaceptable bajo estándares OWASP: si un correo corporativo o personal es interceptado semanas después, un tercero no autorizado podría enrolar su propio rostro y suplantar al colaborador indefinidamente [Seguro]. |
| **3. Guardar tokens de invitación y QR en texto plano en la BD** | Si un volcado de base de datos o backup se filtra, todos los tokens activos quedarían comprometidos. Se descarta en favor del almacenamiento en hash SHA-256 con verificación en tiempo constante [Seguro]. |
| **4. Almacenar embeddings faciales en texto plano (sin cifrar)** | Violación directa de la Ley 172-13 y RGPD sobre datos biométricos de categoría especial. Se descartó almacenar vectores crudos en favor del cifrado simétrico autenticado AES-256-GCM con clave maestra dedicada [Seguro]. |
| **5. Reconocimiento de dispositivo por MAC Address o IMEI** | Técnicamente imposible e inviable en aplicaciones web/PWA: las sandboxes de los navegadores modernos (Chrome, Safari, Firefox) bloquean el acceso al hardware físico por directivas de privacidad de W3C [Seguro]. |

---

## 4. Contratos y Esquema de Datos

### 4.1 Extensión del Esquema Prisma (`prisma/schema.prisma`)

```prisma
// -------------------------------------------------------------
// GESTIÓN DE DISPOSITIVOS Y ENROLAMIENTO (ADR 013)
// -------------------------------------------------------------

enum DeviceType {
  KIOSK
  EMPLOYEE_BYOD
}

enum DeviceStatus {
  ACTIVE
  REVOKED
}

model Device {
  id                String       @id @default(cuid())
  companyId         String
  company           Company      @relation(fields: [companyId], references: [id], onDelete: Cascade)
  branchId          String?
  branch            Branch?      @relation(fields: [branchId], references: [id], onDelete: SetNull)
  name              String       // Ej. "Tablet Mostrador 1", "iPhone 13 Juan"
  type              DeviceType   @default(KIOSK)
  employeeId        String?      // Para EMPLOYEE_BYOD o quiosco personal
  employee          Employee?    @relation(fields: [employeeId], references: [id], onDelete: SetNull)
  deviceFingerprint String?      // Hash cliente de navegador/plataforma
  lastSeenAt        DateTime?    // Actualizado en heartbeat o marcaje
  status            DeviceStatus @default(ACTIVE)
  revokedAt         DateTime?
  revokedByUserId   String?
  revokedByUser     User?        @relation("DeviceRevoker", fields: [revokedByUserId], references: [id], onDelete: SetNull)
  createdAt         DateTime     @default(now())
  updatedAt         DateTime     @updatedAt

  @@index([companyId, status])
  @@index([branchId])
  @@index([employeeId])
}

model DeviceEnrollmentToken {
  id              String     @id @default(cuid())
  tokenHash       String     @unique // SHA-256 del token efímero
  companyId       String
  company         Company    @relation(fields: [companyId], references: [id], onDelete: Cascade)
  branchId        String?
  branch          Branch?    @relation(fields: [branchId], references: [id], onDelete: Cascade)
  type            DeviceType @default(KIOSK)
  employeeId      String?
  employee        Employee?  @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  expiresAt       DateTime   // TTL corto: 5 a 15 minutos (default: 10 min)
  usedAt          DateTime?
  createdByUserId String
  createdByUser   User       @relation(fields: [createdByUserId], references: [id], onDelete: Cascade)
  createdAt       DateTime   @default(now())

  @@index([companyId, expiresAt])
}

model EmployeeInvitation {
  id         String    @id @default(cuid())
  tokenHash  String    @unique // SHA-256 del magic token
  employeeId String    @unique // Un empleado solo tiene 1 invitación activa a la vez
  employee   Employee  @relation(fields: [employeeId], references: [id], onDelete: Cascade)
  email      String    // Correo destinatario
  expiresAt  DateTime  // TTL: 48 horas
  usedAt     DateTime?
  createdAt  DateTime  @default(now())

  @@index([expiresAt])
}
```

*Relaciones inversas añadidas en modelos existentes*:
- En `Company`: `devices Device[]`, `deviceTokens DeviceEnrollmentToken[]`.
- En `Branch`: `devices Device[]`, `deviceTokens DeviceEnrollmentToken[]`.
- En `Employee`: `devices Device[]`, `deviceTokens DeviceEnrollmentToken[]`, `invitation EmployeeInvitation?`.
- En `User`: `createdDeviceTokens DeviceEnrollmentToken[]`, `revokedDevices Device[] @relation("DeviceRevoker")`.

---

### 4.2 Contratos de API REST

#### 1. Generar Token QR Dinámico para Quiosco
- **Ruta**: `POST /api/devices/qr`
- **Autorización**: Rol `ADMIN`, `SUPER_ADMIN`, `HR`
- **Request Payload**:
```json
{
  "branchId": "cuid_branch_123",
  "name": "Tablet Entrada Principal",
  "ttlMinutes": 10
}
```
- **Response HTTP 201**:
```json
{
  "rawToken": "a4f89d3c52e8471...64hex",
  "qrPayload": "https://checkin.geboart.dev/kiosk/activar?token=a4f89d3c52e8...",
  "expiresAt": "2026-11-08T18:45:00.000Z",
  "ttlSeconds": 600
}
```
- **Errores**:
  * `401 UNAUTHORIZED`: Sesión inválida o expirada.
  * `403 FORBIDDEN`: No es manager de la empresa.
  * `404 BRANCH_NOT_FOUND`: Sucursal no existe o pertenece a otra empresa.

#### 2. Emparejamiento / Activación de Dispositivo por Token
- **Ruta**: `POST /api/devices/enroll`
- **Autorización**: Pública con validación criptográfica de token
- **Request Payload**:
```json
{
  "rawToken": "a4f89d3c52e8471...64hex",
  "deviceFingerprint": "fp_browser_screen_platform_hash",
  "platformInfo": "Android 14; Galaxy Tab A9+"
}
```
- **Response HTTP 200 (Set-Cookie `checkin_kiosk_session`)**:
```json
{
  "success": true,
  "device": {
    "id": "cuid_device_999",
    "name": "Tablet Entrada Principal",
    "type": "KIOSK",
    "branchId": "cuid_branch_123",
    "branchName": "Sucursal Piantini",
    "companyName": "Farmacia Central SRL"
  }
}
```
- **Errores**:
  * `400 TOKEN_EXPIRED`: El token superó su tiempo de vida de 10 minutos.
  * `400 TOKEN_ALREADY_USED`: El token ya fue consumido.
  * `404 INVALID_TOKEN`: Token inexistente o corrupto.

#### 3. Revocación Inmediata de Dispositivo (Kill-Switch)
- **Ruta**: `POST /api/devices/[id]/revoke`
- **Autorización**: Rol `ADMIN`, `SUPER_ADMIN`, `HR`
- **Request Payload**:
```json
{
  "reason": "Tablet desincorporada por cambio de sucursal"
}
```
- **Response HTTP 200**:
```json
{
  "success": true,
  "deviceId": "cuid_device_999",
  "status": "REVOKED",
  "revokedAt": "2026-11-08T18:50:00.000Z"
}
```
- **Errores**:
  * `404 DEVICE_NOT_FOUND`: Dispositivo no encontrado en la empresa del usuario.

#### 4. Despacho de Invitación Mágica a Colaborador
- **Ruta**: `POST /api/employees/invite`
- **Autorización**: Rol `ADMIN`, `SUPER_ADMIN`, `HR`
- **Request Payload**:
```json
{
  "employeeId": "cuid_emp_555",
  "email": "juan.perez@empresa.do"
}
```
- **Response HTTP 200**:
```json
{
  "success": true,
  "invitationId": "cuid_inv_777",
  "email": "juan.perez@empresa.do",
  "expiresAt": "2026-11-10T18:30:00.000Z"
}
```

#### 5. Completar Onboarding de Colaborador (Magic Link)
- **Ruta**: `POST /api/onboarding/complete`
- **Autorización**: Token en crudo en cuerpo
- **Request Payload**:
```json
{
  "token": "magic_token_base64url_string",
  "pin": "1234",
  "consent": {
    "accepted": true,
    "version": "2026.1"
  },
  "selfie": "data:image/webp;base64,UklGRvQ...",
  "deviceFingerprint": "fp_mobile_safari_ios"
}
```
- **Response HTTP 200 (Set-Cookie `checkin_session`)**:
```json
{
  "success": true,
  "employee": {
    "id": "cuid_emp_555",
    "name": "Juan Pérez",
    "code": "EMP-042",
    "biometricEnrolled": true
  }
}
```

---

## 5. Criptografía y Seguridad

### 5.1 Función de Cifrado y Descifrado AES-256-GCM (`src/lib/crypto/biometrics.ts`)

Para salvaguardar la plantilla biométrica bajo los estándares de la Ley 172-13 de República Dominicana:

```typescript
import { createCipheriv, createDecipheriv, randomBytes } from "node:crypto";

const ALGORITHM = "aes-256-gcm";
const IV_LENGTH = 12; // 96 bits recomendado para GCM
const AUTH_TAG_LENGTH = 16; // 128 bits

function getBiometricKey(): Buffer {
  const secret = process.env.BIOMETRIC_ENCRYPTION_KEY;
  if (!secret || secret.length < 32) {
    throw new Error("BIOMETRIC_ENCRYPTION_KEY debe poseer al menos 32 caracteres (256 bits)");
  }
  return Buffer.from(secret.slice(0, 32), "utf-8");
}

/**
 * Cifra la plantilla facial o vector biométrico.
 * Retorna Buffer: [IV: 12 bytes] + [AuthTag: 16 bytes] + [Ciphertext]
 */
export function encryptFaceTemplate(templateBuffer: Buffer): Buffer {
  const iv = randomBytes(IV_LENGTH);
  const key = getBiometricKey();
  const cipher = createCipheriv(ALGORITHM, key, iv, { authTagLength: AUTH_TAG_LENGTH });
  
  const encrypted = Buffer.concat([cipher.update(templateBuffer), cipher.final()]);
  const authTag = cipher.getAuthTag();
  
  return Buffer.concat([iv, authTag, encrypted]);
}

/**
 * Descifra la plantilla facial verificando la integridad del tag GCM.
 */
export function decryptFaceTemplate(encryptedPayload: Buffer): Buffer {
  if (encryptedPayload.length < IV_LENGTH + AUTH_TAG_LENGTH) {
    throw new Error("Payload biométrico corrupto o incompleto");
  }
  
  const iv = encryptedPayload.subarray(0, IV_LENGTH);
  const authTag = encryptedPayload.subarray(IV_LENGTH, IV_LENGTH + AUTH_TAG_LENGTH);
  const ciphertext = encryptedPayload.subarray(IV_LENGTH + AUTH_TAG_LENGTH);
  
  const key = getBiometricKey();
  const decipher = createDecipheriv(ALGORITHM, key, iv, { authTagLength: AUTH_TAG_LENGTH });
  decipher.setAuthTag(authTag);
  
  return Buffer.concat([decipher.update(ciphertext), decipher.final()]);
}
```

### 5.2 Ciclo de Vida y Hash de Tokens en Reposo

```typescript
import { createHash, randomBytes } from "node:crypto";

export function generateRawToken(bytes: number = 32): string {
  return randomBytes(bytes).toString("hex");
}

export function hashTokenSha256(rawToken: string): string {
  return createHash("sha256").update(rawToken).digest("hex");
}
```
- **Ventaja**: El servidor jamás almacena el token que puede canjearse. Solo almacena `tokenHash`. Un compromiso de base de datos no otorga acceso para enrolar quioscos ni suplantar identidades [Seguro].

### 5.3 Validación de Dispositivo en Runtime (`device-guard.ts`)

En el middleware y en la capa de servicios de quiosco (`getKioskSession`):
1. Se extrae `deviceId` del payload JWT de `checkin_kiosk_session`.
2. Se consulta `db.device.findUnique({ where: { id: payload.deviceId }, select: { status: true } })`.
3. Si `status !== "ACTIVE"`, se destruye la cookie y se arroja excepción `DeviceRevokedException`.
4. El cliente recibe HTTP 401 y redirige automáticamente a la pantalla neutra de activación `/kiosk`.

---

## 6. Plan de Implementación Ordenado

```
Paso 1 (Backend - Migración de Datos)
  └─► Prisma Schema: Modelos Device, DeviceEnrollmentToken, EmployeeInvitation
  └─► Migración DB Supabase & Prisma Client Generate

Paso 2 (Backend - Criptografía y Servicios)
  └─► src/lib/crypto/biometrics.ts (AES-256-GCM)
  └─► src/lib/auth/tokens.ts (SHA-256 helpers)
  └─► src/lib/auth/device-guard.ts & actualización de kiosk-session.ts con deviceId
  └─► src/lib/mail/invitation.ts (Plantilla y envío de magic link)

Paso 3 (Backend - Endpoints y Server Actions)
  └─► POST /api/devices/qr, POST /api/devices/enroll, POST /api/devices/[id]/revoke
  └─► POST /api/employees/invite, GET /api/onboarding/validate, POST /api/onboarding/complete

Paso 4 (Frontend - Panel de Dispositivos /admin/dispositivos)
  └─► Integrar módulo en src/lib/admin/modules.ts
  └─► Implementar page.tsx, device-table.tsx, new-kiosk-modal.tsx con QR interactivo

Paso 5 (Frontend - Wizard Móvil de Onboarding /onboarding/[token])
  └─► Vista responsive /onboarding/[token] con 3 pasos (PIN, Ley 172-13, Cámara Selfie)

Paso 6 (QA & Certificación)
  └─► Pruebas unitarias de cifrado AES-256-GCM y hashing SHA-256
  └─► Pruebas de integración de ciclo de vida de tokens (expiración, reuso)
  └─► Pruebas de revocación instantánea de dispositivos (kill-switch)
```

### Asignación Explícita de Responsabilidades:
- **`backend-dev`**:
  * Actualización de `prisma/schema.prisma` y migraciones en Postgres.
  * Implementación de utilitarios criptográficos (`biometrics.ts`, `tokens.ts`, `device-guard.ts`).
  * Endpoints REST en `src/app/api/devices/` y `src/app/api/onboarding/`.
  * Adaptación de `kiosk-session.ts` para obligar claim `deviceId` y control de revocación.
- **`frontend-dev`**:
  * Desarrollo del módulo `/admin/dispositivos` con renderizado de códigos QR dinámicos (SVG canvas), contador de expiración y tabla de estatus.
  * Desarrollo del flujo guiado accesible `/onboarding/[token]` (Mobile-First, WCAG 2.1 AA) con cámara WebP y feedback táctil de PIN.
  * Modales de revocación con alertas de confirmación destructiva.
- **`qa-engineer`**:
  * Suite de pruebas unitarias para ciclo de vida de tokens (TTL, hashes, no-reusabilidad).
  * Pruebas de regresión sobre el quiosco físico para verificar rechazo inmediato cuando un dispositivo es revocado.
  * Verificación de cumplimiento de retención y cifrado Ley 172-13.

---

## 7. Riesgos y Consecuencias

### 7.1 Impactos Técnicos Positivos
- **Cero Fricción en Sucursal**: Activar una tablet toma menos de 10 segundos apuntando la cámara al monitor del administrador [Seguro].
- **Seguridad Criptográfica Grado Bancario**: Ningún token se almacena en texto plano (SHA-256) y las plantillas faciales quedan blindadas con AES-256-GCM [Seguro].
- **Kill-Switch Inmediato**: En caso de pérdida, extravío o despido, el administrador anula el acceso de la terminal con un solo clic [Seguro].

### 7.2 Riesgos y Mitigaciones
- **Riesgo 1**: *Sobrecarga de consultas a BD en cada marcaje para verificar si el dispositivo está revocado*.
  - *Mitigación*: Cache en memoria de dispositivos revocados o verificación pasiva en el latido (heartbeat) de la sesión cada 60 segundos [Probable].
- **Riesgo 2**: *Expiración del enlace de invitación de 48 horas antes de que el empleado lo abra*.
  - *Mitigación*: Botón en `/admin/empleados` para "Reenviar Invitación", el cual anula el token previo y genera uno nuevo de 48 horas limpias [Seguro].
- **Riesgo 3**: *Fallo en la captura de selfie durante el onboarding por mala conexión celular*.
  - *Mitigación*: Compresión WebP en canvas cliente ($\le 250\text{ KB}$) y reintentos con barra de progreso [Seguro].

---

ADR listo para aprobación del dueño.
