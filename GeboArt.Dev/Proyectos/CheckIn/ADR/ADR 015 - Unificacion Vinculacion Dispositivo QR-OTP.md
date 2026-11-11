---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-09
---

# ADR 015 - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Especificación funcional: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Unificacion Vinculacion Dispositivo QR-OTP|Spec - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)]]  
Diseño de interfaz: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - Unificacion Vinculacion Dispositivo QR-OTP|UX - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)]]  
Estado: Propuesto para aprobación del dueño  
Fecha: 2026-11-09  
Autor: Arquitecto de Software TÊTE 360 (GeboArt.Dev)  

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Problemática
En la implementación previa derivada de los ADR 013 y ADR 014, el modal administrativo de vinculación de terminales fijas (`/admin/dispositivos`) presentaba dos pestañas desconectadas: "Código QR" (basado en un token efímero de 120 segundos sin verificación secundaria) y "Código OTP" (un código de 6 dígitos de 10 minutos generado en el panel administrativo y digitado manualmente en la tablet) [Seguro]. 

Esta divergencia arquitectónica introducía deficiencias operativas y de seguridad sustanciales:
1. **Confusión Operativa del Supervisor**: Los encargados de sucursal no tenían claridad sobre cuál método utilizar, generando duplicidad de intentos y fricción en despliegues en campo [Seguro].
2. **Carencia de Validación de Doble Factor (2FA)**: El flujo puramente QR permitía anclar una terminal con solo capturar visualmente el código de la pantalla, sin corroborar que el operador en sitio contara con autorización corporativa expresa [Seguro].
3. **Persistencia Volátil Incompatible con Serverless**: El almacenamiento de OTP en memoria de proceso (`Map<string, OtpChallenge>` en `src/lib/auth/otp.ts`) falla en entornos serverless multi-instancia (Netlify / AWS Lambda) ante cold starts o balanceo de solicitudes concurrentes entre distintas funciones serverless [Seguro].
4. **Falta de Feedback en Tiempo Real para el Administrador**: Quien proyectaba el código QR no tenía visibilidad del progreso de la terminal hasta que el dispositivo aparecía repentinamente en el inventario [Seguro].

Para erradicar estos problemas, la especificación aprobada exige unificar ambos esquemas en un único flujo transaccional secuencial: **el escaneo del código QR dinámico de sucursal detona de manera automática el despacho de un código OTP numérico de 6 dígitos al correo institucional de la empresa, el cual debe ser ingresado en la terminal táctil en menos de 5 minutos para completar el anclaje seguro** [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|:---|:---:|:---|
| **HU-01** Modal Administrativo Unificado con QR Dinámico | **Must** | Supresión definitiva de pestañas en `PairQrModal`; selector de sucursal y proyección de QR dinámico con TTL de 120s e indicador de caducidad [Seguro]. |
| **HU-02** Detonación y Despacho del OTP por Correo | **Must** | Transición de estado a `SCANNED_OTP_SENT` al cargar `/pair?token=...`, generación criptográfica de OTP de 6 dígitos (TTL 300s) y despacho por proveedor de email transaccional [Seguro]. |
| **HU-03** Verificación de OTP y Anclaje en `/pair` | **Must** | Captura táctil del nombre de terminal (`deviceName`) e input numérico de OTP en `PairClient`; validación atómica, creación en tabla `Device` y emisión de cookie segura `checkin_kiosk_session` (90 días) [Seguro]. |
| **HU-04** Reenvío de OTP con Cooldown (60s) | **Must** | Endpoint `POST /api/devices/pair/resend-otp` con temporizador estricto de 60 segundos entre reenvíos para evitar saturación de correo y costos de API [Seguro]. |
| **HU-05** Control de Intentos Fallidos y Bloqueo (Máx. 3) | **Must** | Contador de reintentos en base de datos; bloqueo irreversible del token (`status: LOCKED`) con código HTTP 423 ante el tercer intento fallido de OTP [Seguro]. |
| **HU-06** Indicador de Progreso en Tiempo Real en Modal Admin | **Should** | Stepper visual de 4 fases en `PairQrModal` sincronizado mediante sondeo liviano (polling) o eventos de estado contra la sesión de emparejamiento [Probable]. |
| **HU-07** Metadatos de Dispositivo en Correo y Auditoría | **Could** | Captura de `deviceFingerprint`, navegador, sistema operativo y resolución del cliente en la solicitud de verificación e inclusión de metadatos en la plantilla de correo [Probable]. |
| **HU-08** Exclusiones Formales | **Won't** | No se incluyen canales SMS ni WhatsApp para quioscos de empresa; se descarta el emparejamiento manual sin escaneo QR [Seguro]. |

---

## 2. Decisión

### 2.1 Resumen de la Solución Elegida
Se implementa una máquina de estados finita respaldada por la entidad de base de datos `DevicePairingSession` en PostgreSQL, persistiendo todo el ciclo de vida del emparejamiento para garantizar alta disponibilidad en la infraestructura serverless de Netlify y Supabase [Seguro].

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│             ARQUITECTURA DE VINCULACIÓN UNIFICADA QR + OTP DE DOBLE FACTOR             │
└────────────────────────────────────────────────────────────────────────────────────────┘

    [ Panel Administrador: /admin/dispositivos ]          [ Tablet Quiosco: /pair ]
                  │                                                    │
        (1) Abre modal y selecciona sucursal                           │
                  │                                                    │
                  ▼                                                    │
    POST /api/admin/devices/pairing-session                            │
    - Crea DevicePairingSession (status: PENDING_SCAN)                 │
    - Genera token efímero de 32 bytes (TTL 120s)                      │
    - Proyecta QR dinámico + Stepper (Fase 1: Esperando escaneo)       │
                  │                                                    │
                  │              (2) Escaneo de QR físico con cámara    │
                  │───────────────────────────────────────────────────>│
                  │                                                    │
                  │                       GET /api/devices/pair/status?token=...
                  │                       - Transición: PENDING_SCAN -> SCANNED_OTP_SENT
                  │                       - Genera OTP 6 dígitos (TTL 300s, Salt + SHA-256)
                  │                       - Despacha correo institucional vía Resend
                  │                       - Retorna { branchName, maskedEmail, otpExpiresInSec }
                  │                                                    │
                  │ (3) Sondeo de estado cada 3s                       │
                  │<───────────────────────────────────────────────────│
                  │  Stepper avanza a Fase 2: "Código enviado"         │
                  │                                                    ▼
                  │                                  Formulario táctil:
                  │                                  - Input: deviceName ("Tablet Naco")
                  │                                  - Input: 6 casillas numéricas OTP
                  │                                  - Botón: "Reenviar correo" (Cooldown 60s)
                  │                                                    │
                  │                       (4) POST /api/devices/pair/verify
                  │                       - Valida hash(salt + otp) con timingSafeEqual
                  │                       - Control de intentos (máx 3 fallos -> LOCKED 423)
                  │                       - Si OK: crea Device (ACTIVE), invalida sesión
                  │                       - Emite cookie HTTP-only "checkin_kiosk_session"
                  │                                                    │
                  │ (5) Stepper finaliza en Éxito                      ▼
                  │<───────────────────────────── Redirección automática a /kiosk (≤ 2s)
```

### 2.2 Modelo de Datos (`DevicePairingSession`)
Para erradicar la volatilidad en memoria y garantizar aislamiento estricto multi-tenant, se añade la entidad `DevicePairingSession` al esquema de Prisma ORM [Seguro]:

```prisma
enum PairingSessionStatus {
  PENDING_SCAN       // QR generado en panel admin, esperando lectura por la tablet
  SCANNED_OTP_SENT   // Tablet cargó /pair, OTP generado y despachado al correo corporativo
  VERIFIED           // OTP validado exitosamente; dispositivo registrado
  EXPIRED            // Sesión caducada por límite de tiempo de QR (120s) u OTP (300s)
  LOCKED             // Sesión bloqueada irreversiblemente por agotar 3 intentos fallidos
}

model DevicePairingSession {
  id                String               @id @default(cuid())
  companyId         String
  company           Company              @relation(fields: [companyId], references: [id], onDelete: Cascade)
  branchId          String
  branch            Branch               @relation(fields: [branchId], references: [id], onDelete: Cascade)
  createdByUserId   String
  createdByUser     User                 @relation("PairingSessionCreator", fields: [createdByUserId], references: [id], onDelete: Cascade)
  
  tokenHash         String               @unique // SHA-256 del token plano de la URL
  status            PairingSessionStatus @default(PENDING_SCAN)
  
  // Parámetros de vigencia QR
  qrExpiresAt       DateTime             // now() + 120s
  
  // Parámetros de seguridad OTP (2FA)
  otpHash           String?              // SHA-256(salt + rawOtp)
  otpSalt           String?              // Salt criptográfico aleatorio de 16 bytes
  otpExpiresAt      DateTime?            // now() + 300s (5 minutos)
  otpLastSentAt     DateTime?            // Timestamp de último despacho (control cooldown 60s)
  attempts          Int                  @default(0) // Contador de fallos (máx. 3)
  
  // Datos opcionales capturados de la terminal
  deviceName        String?              @default("Terminal Quiosco")
  deviceFingerprint String?
  verifiedAt        DateTime?
  
  createdAt         DateTime             @default(now())
  updatedAt         DateTime             @updatedAt @default(now())

  @@index([companyId, branchId])
  @@index([tokenHash])
  @@index([status, qrExpiresAt])
}
```

### 2.3 Seguridad y Criptografía del Código OTP
1. **Generación Segura**: Se genera un valor numérico pseudoaleatorio de 6 dígitos uniforme mediante `crypto.randomInt(100000, 1000000)` libre de sesgos modulares [Seguro].
2. **Derivación de Hash con Salt**: Cada desafío genera un salt criptográfico de 16 bytes (`crypto.randomBytes(16).toString("hex")`). El hash persistido se calcula como:
   $$\text{otpHash} = \text{SHA-256}(\text{salt} + \text{":"} + \text{rawOtp})$$
   Nunca se guarda el código OTP en texto claro en base de datos ni en logs [Seguro].
3. **Comparación en Tiempo Constante**: La verificación de hashes se ejecuta con `crypto.timingSafeEqual` sobre buffers hexadecimales, neutralizando vectores de ataque de temporización (*timing attacks*) [Seguro].
4. **Protección contra Fuerza Bruta**: Un máximo estricto de 3 intentos fallidos. Cada intento erróneo incrementa la columna `attempts`. Al tercer fallo, el registro pasa atómicamente a `status = LOCKED` y se rechaza cualquier intento ulterior con código de estado HTTP 423 (Locked) [Seguro].
5. **Cooldown Anti-Spam de Reenvío**: El endpoint de reenvío valida que hayan transcurrido al menos 60 segundos desde `otpLastSentAt`. Si un cliente reintenta antes, el servidor devuelve HTTP 429 con cabecera `Retry-After` y tiempo restante [Seguro].

### 2.4 Infraestructura de Correo Transaccional
Se implementa un micro-servicio transaccional serverless-ready en `src/lib/email/service.ts` compatible con el runtime de Netlify [Seguro]:
- **Proveedor Primario**: Resend REST API (`https://api.resend.com/emails`) invocado mediante `fetch` nativo sin librerías pesadas ni dependencias nativas C++ que excedan el límite de 50 MB de AWS Lambda [Seguro].
- **Fallback de Desarrollo / Test**: Si `RESEND_API_KEY` no está configurada, el servicio conmuta a modo local (emite el OTP a stdout/logger sin interrumpir pruebas unitarias ni entornos de staging sin internet) [Seguro].
- **Destinatario del Correo Corporativo**: Se envía prioritariamente a la dirección registrada de la empresa (`company.email`). En su defecto, se despacha a la dirección del usuario administrador o gestor que generó la sesión (`createdByUser.email`) [Seguro].
- **Plantilla HTML Responsiva**: Maquetada en `src/lib/email/templates/device-pairing-otp.ts` con diseño mobile-first, caja destacada de 6 dígitos con espaciado monoespaciado, indicador de expiración de 5 minutos, advertencia de seguridad y metadatos de contexto (sucursal, fecha y hora UTC-4) [Seguro].

### 2.5 Componentes Afectados y Archivos del Proyecto

| Tipo de Cambio | Ruta del Archivo | Descripción del Cambio |
|---|---|---|
| **Nuevo** | `src/lib/devices/pairing-session.ts` | Máquina de estados, generación de token de sesión, cálculo de hashes y validación atómica [Seguro]. |
| **Nuevo** | `src/lib/email/service.ts` | Cliente HTTP liviano para despacho de correos transaccionales con modo simulado [Seguro]. |
| **Nuevo** | `src/lib/email/templates/device-pairing-otp.ts` | Plantilla HTML corporativa y versión texto plano para entrega de código OTP de 6 dígitos [Seguro]. |
| **Nuevo** | `src/app/api/admin/devices/pairing-session/route.ts` | `POST`: Generación autenticada de sesión de vinculación y QR dinámico [Seguro]. |
| **Nuevo** | `src/app/api/devices/pair/status/route.ts` | `GET`: Detección de escaneo, despacho automático de OTP y telemetría de sesión [Seguro]. |
| **Nuevo** | `src/app/api/devices/pair/resend-otp/route.ts` | `POST`: Reenvío de OTP con cooldown de 60 segundos [Seguro]. |
| **Nuevo** | `src/app/api/devices/pair/verify/route.ts` | `POST`: Validación de OTP, registro de `Device` y emisión de cookie de quiosco [Seguro]. |
| **Modificar** | `prisma/schema.prisma` | Adición del modelo `DevicePairingSession` y enum `PairingSessionStatus` [Seguro]. |
| **Modificar** | `src/app/admin/dispositivos/pair-qr-modal.tsx` | Supresión de tabs, centralización de QR dinámico y Stepper de 4 etapas en vivo [Seguro]. |
| **Modificar** | `src/app/pair/pair-client.tsx` | Flujo guiado táctil: input de nombre, entrada de OTP, reenvío y pantalla de bloqueo [Seguro]. |
| **Modificar** | `src/app/api/devices/pair/route.ts` | Adaptación de compatibilidad transitoria hacia el nuevo flujo [Seguro]. |

---

## 3. Alternativas Descartadas

### Alternativa 1: Despacho de Códigos OTP mediante Mensajería SMS / WhatsApp Business
- **Descripción**: Enviar el código de verificación por SMS convencional o mensaje de plantilla de WhatsApp Business al teléfono del supervisor de sucursal.
- **Razón de Descarte**: Incurre en costes fijos recurrentes por mensaje transaccional (Twilio / Meta Graph API), exige mantener números telefónicos de administradores rigurosamente validados en formato E.164 y añade una dependencia externa con latencias variables en operadoras dominicanas (Claro, Altice). El correo institucional corporativo es una propiedad nativa de la empresa (`company.email`) ya existente en el modelo y de entrega inmediata a costo cero en volumen estándar [Seguro].

### Alternativa 2: Almacenamiento en Memoria de Procesos (`Map<string, OtpChallenge>`)
- **Descripción**: Mantener los desafíos en un singleton global en memoria en Node.js, como se implementó preliminarmente en `src/lib/auth/otp.ts`.
- **Razón de Descarte**: En Netlify Serverless (AWS Lambda), las instancias son efímeras y no comparten memoria de heap. Una solicitud de escaneo inicial puede ejecutarse en el contenedor `A`, mientras que la verificación del OTP puede ser enrutada al contenedor `B`, provocando errores intermitentes e inexplicables de `TOKEN_NOT_FOUND`. La persistencia transaccional en PostgreSQL mediante Prisma resuelve el problema de raíz con cero estado en memoria [Seguro].

### Alternativa 3: Mantener Dos Pestañas Separadas ("Código QR" vs "Código Manual OTP")
- **Descripción**: Conservar la interfaz previa de dos pestañas, optimizando únicamente el diseño gráfico.
- **Razón de Descarte**: Perpetúa la confusión de los usuarios en campo documentada en la auditoría UX y permite eludir el mecanismo de seguridad de doble factor. La unificación en un flujo secuencial QR + OTP es el estándar de seguridad industrial para enrolamiento de hardware compartido [Seguro].

---

## 4. Contratos de API REST

### 4.1 `POST /api/admin/devices/pairing-session`
Inicia una nueva sesión de emparejamiento desde el panel de administración de dispositivos.

- **Autenticación**: Obligatoria (`SUPER_ADMIN`, `ADMIN`, `HR`).
- **Headers**: `Content-Type: application/json`
- **Request Body (Zod Schema)**:
  ```typescript
  export const createPairingSessionSchema = z.object({
    branchId: z.string().trim().min(1, "Sucursal requerida"),
    deviceName: z.string().trim().min(2).max(100).default("Terminal Quiosco"),
  });
  ```
- **Response Exitosa (201 Created)**:
  ```json
  {
    "ok": true,
    "sessionId": "cly1a2b3c4d5e6f7",
    "token": "dvc_pair_7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c",
    "pairUrl": "https://checkin.geboart.dev/pair?token=dvc_pair_7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c",
    "qrExpiresInSec": 120,
    "qrExpiresAt": "2026-11-09T02:30:00.000Z",
    "branch": {
      "id": "br_naco_01",
      "name": "Sucursal Naco"
    }
  }
  ```
- **Respuestas de Error**:
  - `400 Bad Request`: `{ "error": "INVALID_INPUT", "message": "Sucursal requerida" }`
  - `401 Unauthorized`: `{ "error": "UNAUTHORIZED", "message": "Sesión inválida o expirada" }`
  - `404 Not Found`: `{ "error": "BRANCH_NOT_FOUND", "message": "La sucursal indicada no existe" }`

---

### 4.2 `GET /api/devices/pair/status`
Consulta el estado de la sesión de emparejamiento. Es invocado por la tablet al abrir la URL `/pair?token=...` y periódicamente por el modal de administración para actualizar el Stepper en tiempo real.

- **Autenticación**: Pública (controlada por `token` de 32 bytes en query string).
- **Parámetros Query**: `?token=dvc_pair_...`
- **Comportamiento Lógico**:
  - Si la sesión se encuentra en estado `PENDING_SCAN` y el código QR aún no ha caducado:
    1. Transiciona atómicamente el estado a `SCANNED_OTP_SENT`.
    2. Genera el código OTP numérico de 6 dígitos.
    3. Persiste `otpHash`, `otpSalt`, `otpExpiresAt` (now + 300s) y `otpLastSentAt` (now).
    4. Despacha en segundo plano el correo electrónico corporativo con el código OTP.
  - Si ya se encuentra en `SCANNED_OTP_SENT`, retorna el estado y tiempos vigentes.
- **Response Exitosa (200 OK)**:
  ```json
  {
    "ok": true,
    "status": "SCANNED_OTP_SENT",
    "branchName": "Sucursal Naco",
    "maskedEmail": "ad***@empresa.com",
    "otpExpiresInSec": 284,
    "cooldownSec": 44,
    "attemptsLeft": 3,
    "defaultDeviceName": "Tablet Sucursal Naco"
  }
  ```
- **Respuestas de Error**:
  - `400 Bad Request`: `{ "error": "MISSING_TOKEN", "message": "Token de emparejamiento requerido" }`
  - `404 Not Found`: `{ "error": "TOKEN_NOT_FOUND", "message": "Enlace de vinculación no encontrado" }`
  - `410 Gone`: `{ "error": "TOKEN_EXPIRED", "message": "El código QR ha expirado. Genera uno nuevo en el panel de administración." }`
  - `423 Locked`: `{ "error": "SESSION_LOCKED", "message": "Sesión bloqueada por superar el límite de intentos permitidos." }`

---

### 4.3 `POST /api/devices/pair/resend-otp`
Solicita un reenvío del código OTP de 6 dígitos hacia el correo corporativo.

- **Autenticación**: Pública (controlada por `token`).
- **Request Body (Zod Schema)**:
  ```typescript
  export const resendOtpSchema = z.object({
    token: z.string().trim().min(1, "Token de emparejamiento requerido"),
  });
  ```
- **Lógica de Validación**:
  - Verifica que la sesión exista y esté en `SCANNED_OTP_SENT`.
  - Verifica si `Date.now() - session.otpLastSentAt < 60_000`. Si es menor, rechaza la solicitud.
  - Si es mayor o igual a 60s: invalida el OTP anterior, genera uno nuevo con nuevo salt, renueva `otpExpiresAt = now() + 300s`, despacha el nuevo correo y actualiza `otpLastSentAt = now()`.
- **Response Exitosa (200 OK)**:
  ```json
  {
    "ok": true,
    "message": "Nuevo código de seguridad enviado al correo corporativo.",
    "maskedEmail": "ad***@empresa.com",
    "otpExpiresInSec": 300,
    "cooldownSec": 60
  }
  ```
- **Respuestas de Error**:
  - `429 Too Many Requests`: 
    ```json
    {
      "error": "COOLDOWN_ACTIVE",
      "message": "Debes esperar antes de solicitar un nuevo código.",
      "retryAfterSec": 38
    }
    ```
  - `410 Gone`: `{ "error": "TOKEN_EXPIRED", "message": "La sesión de vinculación ha caducado." }`
  - `423 Locked`: `{ "error": "SESSION_LOCKED", "message": "Sesión bloqueada por exceso de intentos." }`

---

### 4.4 `POST /api/devices/pair/verify`
Valida el código OTP de 6 dígitos introducido por el operador, registra el dispositivo en la base de datos y emite la cookie criptográfica de quiosco.

- **Autenticación**: Pública (controlada por `token` y validación de OTP).
- **Request Body (Zod Schema)**:
  ```typescript
  export const verifyOtpSchema = z.object({
    token: z.string().trim().min(1, "Token requerido"),
    otp: z.string().trim().regex(/^\d{6}$/, "El código OTP debe ser de 6 dígitos numéricos"),
    deviceName: z.string().trim().min(2, "Nombre de terminal requerido").max(100),
    deviceInfo: z.object({
      browser: z.string().optional(),
      os: z.string().optional(),
      resolution: z.string().optional(),
      fingerprint: z.string().optional(),
    }).optional(),
  });
  ```
- **Lógica Transaccional Atómica (`prisma.$transaction`)**:
  1. Bloqueo de fila y verificación de `status === 'SCANNED_OTP_SENT'`.
  2. Si `attempts >= 3`: fuerza `status = 'LOCKED'`, lanza error `SESSION_LOCKED`.
  3. Si `otpExpiresAt < now()`: lanza error `OTP_EXPIRED`.
  4. Comprueba `timingSafeCompare(session.otpHash, hashOtp(otp, session.otpSalt))`.
  5. Si no coincide: incrementa `attempts += 1`. Si llega a 3, marca `status = 'LOCKED'`. Lanza error `INVALID_OTP` informando `attemptsLeft`.
  6. Si coincide:
     - Marca `session.status = 'VERIFIED'`, `session.verifiedAt = now()`.
     - Inserta registro en modelo `Device` con `type = 'KIOSK'`, `status = 'ACTIVE'`, `branchId`, `companyId`, `deviceFingerprint`.
     - Genera JWT firmado con `SESSION_SECRET` y emite la cookie `checkin_kiosk_session` con expiración de 90 días (HTTP-only, SameSite=Lax, Secure).
- **Response Exitosa (200 OK)**:
  - Header: `Set-Cookie: checkin_kiosk_session=<JWT>; Path=/; Max-Age=7776000; HttpOnly; SameSite=Lax; Secure`
  ```json
  {
    "ok": true,
    "success": true,
    "device": {
      "id": "dev_clz98234ab12",
      "name": "Tablet Recepción Principal",
      "type": "KIOSK",
      "status": "ACTIVE"
    },
    "kiosk": {
      "companyId": "comp_abc123",
      "companyName": "Empresa Dominicana S.R.L.",
      "branchId": "br_naco_01",
      "branchName": "Sucursal Naco",
      "requireSelfie": true
    },
    "redirectTo": "/kiosk"
  }
  ```
- **Respuestas de Error**:
  - `400 Bad Request`:
    ```json
    {
      "error": "INVALID_OTP",
      "message": "Código de verificación incorrecto. Te quedan 2 intentos.",
      "attemptsLeft": 2
    }
    ```
  - `410 Gone`: `{ "error": "OTP_EXPIRED", "message": "El código OTP ha expirado. Solicita un reenvío." }`
  - `423 Locked`: 
    ```json
    {
      "error": "MAX_ATTEMPTS_EXCEEDED",
      "message": "Has superado el número máximo de intentos permitidos (3). La sesión ha sido cancelada por seguridad."
    }
    ```

---

## 5. Seguridad y Gobernanza de Datos

1. **Aislamiento Multi-Tenant Irrevocable**: La sesión `DevicePairingSession` y el posterior registro en `Device` se anclan rígidamente a `companyId` del usuario autenticado que generó el código QR. Ningún dispositivo puede vincularse a una empresa ajena [Seguro].
2. **Protección de Credenciales en Reposo**: Ni el token de la URL ni el código OTP se almacenan en texto claro. El token se almacena como SHA-256 (`tokenHash`), y el OTP como hash con sal (`otpHash` + `otpSalt`) [Seguro].
3. **Cookie Criptográfica de Quiosco (Kill-Switch)**: La cookie `checkin_kiosk_session` opera firmada con algoritmo HS256 utilizando la variable de entorno `SESSION_SECRET` (mínimo 32 caracteres criptográficos). Los marcajes validan que el dispositivo físico siga en estado `ACTIVE`. Si un administrador revoca la terminal desde `/admin/dispositivos`, el dispositivo es rechazado inmediatamente en el siguiente intento de marcaje [Seguro].
4. **Validación Estricta de Entradas (Zod)**: Todas las rutas de API validan esquemas con tipado fuerte, saneamiento de strings y rechazo de payloads malformados [Seguro].
5. **Mitigación de Enumeración de Correos**: La API devuelve únicamente la dirección de correo con enmascaramiento parcial (ej. `ad***@empresa.com`), previniendo la exposición pública de buzones corporativos [Seguro].

---

## 6. Plan de Implementación

### Fase 1: Capa de Datos y Servicios Criptográficos de Backend (`backend-dev`)
1. **Esquema de Base de Datos**:
   - Modificar `prisma/schema.prisma` agregando el modelo `DevicePairingSession` y el enum `PairingSessionStatus`.
   - Ejecutar migración de desarrollo (`npm run db:generate`).
2. **Módulo de Correo Transaccional**:
   - Crear `src/lib/email/service.ts` con conector HTTPS para Resend API y fallback de emulación para tests locales.
   - Crear `src/lib/email/templates/device-pairing-otp.ts` con la plantilla HTML responsive y versión texto.
3. **Módulo de Dominio de Sesión de Emparejamiento**:
   - Crear `src/lib/devices/pairing-session.ts` con funciones para:
     * `createDevicePairingSession()` (generación de token de 32 bytes, TTL 120s).
     * `checkOrTriggerOtp()` (transición de estado y envío de correo al primer escaneo).
     * `resendPairingOtp()` (validación de cooldown de 60s y emisión de nuevo código).
     * `verifyPairingOtpAndActivateDevice()` (validación en tiempo constante, control de intentos, creación de `Device` y sesión de quiosco).
4. **Endpoints de API REST**:
   - Implementar `src/app/api/admin/devices/pairing-session/route.ts` (POST).
   - Implementar `src/app/api/devices/pair/status/route.ts` (GET).
   - Implementar `src/app/api/devices/pair/resend-otp/route.ts` (POST).
   - Implementar `src/app/api/devices/pair/verify/route.ts` (POST).

### Fase 2: Componentes de Interfaz y Experiencia de Usuario (`frontend-dev`)
1. **Rediseño del Modal Administrativo (`PairQrModal`)**:
   - Actualizar `src/app/admin/dispositivos/pair-qr-modal.tsx`:
     * Remover por completo el contenedor de pestañas (`tab === 'QR' | 'OTP'`).
     * Invocar `POST /api/admin/devices/pairing-session` al abrir el modal.
     * Incorporar el Stepper visual interactivo de 4 fases (1. QR Generado → 2. QR Escaneado / OTP Enviado → 3. Validando en Terminal → 4. Terminal Vinculada).
     * Implementar sondeo suave cada 3 segundos a `GET /api/devices/pair/status` para reflejar el progreso del personal en tiempo real.
     * Mantener accesibilidad WCAG 2.1 AA (anuncios ARIA para lectores de pantalla en cambios de estado y contraste visual conforme).
2. **Rediseño de la Pantalla de Terminal Quiosco (`PairClient`)**:
   - Actualizar `src/app/pair/pair-client.tsx`:
     * Al montar con token válido, consultar `GET /api/devices/pair/status` para disparar el OTP y recibir `maskedEmail` y `defaultDeviceName`.
     * Renderizar el formulario unificado: campo táctil para el nombre de la terminal, 6 casillas de entrada para el OTP con autofocus y teclado numérico en pantalla (`KioskOtpKeypad`).
     * Implementar el temporizador de cooldown para el botón "Reenviar código" (cuenta regresiva visual de 60s).
     * Mostrar advertencia con el conteo de intentos restantes ante error de OTP.
     * Mostrar vista de bloqueo definitivo ante error HTTP 423 con botón para contactar al administrador.
     * Animación de éxito y redirección automática hacia `/kiosk` en ≤ 2 segundos tras la vinculación satisfactoria.

### Fase 3: Aseguramiento de Calidad y Pruebas (`qa-engineer`)
1. **Pruebas Unitarias (`vitest`)**:
   - Verificación de funciones criptográficas de OTP: longitud exacta de 6 dígitos, uniformidad de enteros, comparación en tiempo constante `timingSafeCompare`.
   - Validación de lógica de cooldown (rechazo de solicitudes con $\Delta t < 60\text{ s}$).
   - Validación de bloqueo por fuerza bruta al tercer intento fallido.
2. **Pruebas de Integración de Endpoints**:
   - Escenario de éxito: Creación de sesión → Escaneo/Detonación de OTP → Verificación exitosa → Emisión de cookie `checkin_kiosk_session` y persistencia de `Device`.
   - Escenario de expiración de QR (código HTTP 410 tras 120s sin escanear).
   - Escenario de expiración de OTP (código HTTP 410 tras 300s sin verificar).
   - Escenario de reintentos agotados (código HTTP 423 al tercer intento inválido).
3. **Auditoría Documental y Punteros**:
   - Actualizar `Inicio.md` enlazando el nuevo ADR 015.
   - Verificar no-regresión en la suite de 1,507 pruebas existentes del proyecto.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas
- **Fricción Cero en Administración**: Se erradica por completo la indecisión del supervisor al contar con un único botón de vinculación y un único QR dinámico [Seguro].
- **Certeza de Posesión y Doble Factor**: Garantiza que ninguna terminal puede vincularse sin acceso físico al código QR y autorización simultánea desde el buzón de correo corporativo institucional [Seguro].
- **Arquitectura Stateless y Resiliencia Cloud**: La persistencia de la sesión en PostgreSQL elimina fallos de sincronización entre invocaciones serverless de Netlify [Seguro].
- **Auditoría Exhaustiva de Hardware**: Toda terminal queda registrada con identificador único, sucursal, huella digital y telemetría `lastSeenAt` [Seguro].

### Consecuencias Negativas y Mitigaciones
- **Dependencia de la Entrega de Correo**: Si el buzón de la empresa tiene filtros de spam agresivos o cuelgues temporales, la recepción del OTP puede demorar.  
  *Mitigación*: Se provee botón de reenvío con cooldown de 60s, texto instructivo para revisar carpetas de correo no deseado y diseño visual enmascarado (`ad***@empresa.com`) para corroborar que el buzón de destino sea el correcto [Seguro].
- **Mayor Interacción Táctil en Terminal**: Requiere que el operador teclee el código OTP en la tablet además de escanear.  
  *Mitigación*: Se optimiza el componente `KioskOtpKeypad` con teclas táctiles de gran tamaño ($\ge 64\text{ px}$) y avance automático de casillas para completar la entrada en menos de 10 segundos [Probable].

---

ADR listo para aprobación del dueño.
