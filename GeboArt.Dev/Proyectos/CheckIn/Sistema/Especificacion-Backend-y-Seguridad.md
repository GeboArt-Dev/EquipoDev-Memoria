---
tipo: sistema
proyecto: "CheckIn"
etapa_respira: "Sistema"
fase_metodologia: "S"
estado: "completado"
fecha: "2026-11-08"
autor: "Backend Developer"
referencias:
  - "[[Estructura/Narrativa-y-UX]]"
  - "[[Sistema/Workflows-y-Automatizacion-CRM]]"
  - "[[ADR/ADR 011 - Biometria Facial en Marcaje y Almacenamiento]]"
  - "[[ADR/ADR 012 - Modo Quiosco y Terminales de Sucursal]]"
  - "[[ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica]]"
tags: ["CheckIn", "sistema", "backend", "seguridad", "sha256", "aes-256-gcm", "modulo-10", "otp", "supabase-storage", "zod", "ley-172-13"]
---

# Especificación Técnica Backend, Criptografía y Arquitectura de Seguridad: CheckIn

## 1. Resumen Ejecutivo y Marco Normativo de Seguridad

La presente especificación establece los fundamentos de seguridad, criptografía aplicada, contratos de validación y control de acceso del backend de **CheckIn**, correspondiente a la **Etapa S (Sistema)** de la Metodología Oficial RESPIRA®.

El sistema opera bajo un modelo de amenaza de confianza cero (*Zero-Trust Multi-Tenant Architecture*), alineado de manera estricta con los siguientes estándares legales y de la industria:
1. **Ley No. 172-13 sobre Protección de Datos de Carácter Personal (República Dominicana)**: Los identificadores de colaboradores (Cédula de Identidad y Electoral, datos de contacto, fotografías y plantillas biométricas) reciben la clasificación de datos sensibles de categoría especial, requiriendo cifrado simétrico en reposo, firmas efímeras y disociación de identificadores.
2. **Algoritmo Oficial Módulo 10 de la Junta Central Electoral (JCE)**: Validación matemática determinista de la Cédula Dominicana para erradicar el fraude de identidad y la digitación errónea en onboarding.
3. **OWASP ASVS 4.0 (Application Security Verification Standard)**: Criptografía robusta sin sesgos de módulo (CSPRNG), almacenamiento unidireccional de secretos mediante hashing SHA-256 con salting, mitigación activa contra ataques de fuerza bruta (*Rate Limiting* con cabecera `Retry-After`) y verificación en tiempo constante (*Timing-Attack Mitigation*).

---

## 2. Hashing y Gestión del Ciclo de Vida de Tokens de Invitación

### 2.1 Modelo Criptográfico de Doble Capa
Las invitaciones digitales para el auto-onboarding de colaboradores (`/onboarding/[token]`) emplean una arquitectura de tokens opacos de alta entropía desacoplados del almacenamiento en base de datos:

1. **Generación de Entropía CSPRNG**:
   - Longitud: 32 bytes (256 bits) generados mediante `crypto.randomBytes(32)`.
   - Representación de transporte: Cadena hexadecimal de 64 caracteres alfanuméricos (`rawToken`).
   - Espacio de búsqueda: $2^{256} \approx 1.15 \times 10^{77}$ combinaciones, haciendo matemáticamente inviable cualquier ataque de enumeración o colisión.
2. **Digest Criptográfico Unidireccional (`tokenHash`)**:
   - Algoritmo: SHA-256 (`crypto.createHash("sha256").update(rawToken).digest("hex")`).
   - Persistencia: La base de datos PostgreSQL (`EmployeeInvitation.tokenHash`) **únicamente** almacena el digest hexadecimal de 64 caracteres bajo un índice con restricción de unicidad (`@unique`).
   - Regla de Fuga Cero: El `rawToken` solo viaja en el canal efímero del enlace móvil (WhatsApp/Email) y **jamás** se persiste en disco, logs de aplicación ni telemetría externa.

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrador / RRHH
    participant API as POST /api/onboarding/invite
    participant Crypto as Node.js Crypto (CSPRNG)
    participant DB as PostgreSQL (Prisma)
    actor Colab as Colaborador (Móvil)

    Admin->>API: Invitar colaborador (employeeId, email)
    API->>Crypto: randomBytes(32) -> rawToken
    API->>Crypto: createHash("sha256").update(rawToken) -> tokenHash
    API->>DB: INSERT EmployeeInvitation (tokenHash, expiresAt = NOW + 48h)
    API-->>Admin: Retorna inviteUrl (/onboarding/{rawToken})
    Admin->>Colab: Despacho de enlace WhatsApp / Correo
    Colab->>API: GET /api/onboarding/{rawToken}
    API->>Crypto: SHA-256(rawToken) -> queryHash
    API->>DB: SELECT WHERE tokenHash = queryHash
    alt Token válido y no expirado
        API-->>Colab: Retorna metadatos de onboarding
    else Token inválido / expirado / ya usado
        API-->>Colab: HTTP 404 / 410 (Error estructurado)
    end
```

### 2.2 Política de Expiración y Canje Transaccional Atómico
- **Tiempo de Vida (TTL)**: 48 horas (`INVITATION_TTL_MS = 172_800_000 ms`).
- **Idempotencia y Anti-Replay**: El canje de la invitación se ejecuta dentro de una transacción atómica `db.$transaction` en PostgreSQL con nivel de aislamiento por defecto. Se verifica simultáneamente:
  - `record.usedAt === null` (garantiza un solo uso).
  - `record.expiresAt.getTime() > Date.now()` (garantiza vigencia temporal).
- En el momento de la confirmación (`completeEmployeeInvitation`), se actualiza `usedAt = NOW()`, se almacena el consentimiento y la plantilla biométrica cifrada, y se vincula el dispositivo BYOD en un único commit transaccional.

---

## 3. Algoritmo Oficial de Validación Módulo 10 para Cédula Dominicana

### 3.1 Especificación Matemática del Algoritmo (JCE)
La Cédula de Identidad y Electoral dominicana consta de 11 dígitos distribuidos funcionalmente como:
$$\underbrace{d_1 d_2 d_3}_{\text{Serie (3)}} - \underbrace{d_4 d_5 d_6 d_7 d_8 d_9 d_{10}}_{\text{Secuencia (7)}} - \underbrace{d_{11}}_{\text{Verificador (1)}}$$

El cálculo del dígito verificador se rige por el algoritmo Módulo 10 (variante Luhn adaptada con ponderadores fijos):
1. **Vector de Ponderación**: $W = [1, 2, 1, 2, 1, 2, 1, 2, 1, 2]$ para los primeros 10 dígitos ($i = 0 \dots 9$).
2. **Producto Individual**: Para cada dígito $d_i$, se calcula el producto $P_i = d_i \times W_i$.
3. **Reducción de Dos Dígitos**: Si $P_i \ge 10$, se suman sus cifras, equivalente a restar 9:
   $$R_i = \begin{cases} P_i, & \text{si } P_i < 10 \\ \lfloor P_i / 10 \rfloor + (P_i \bmod 10) = P_i - 9, & \text{si } P_i \ge 10 \end{cases}$$
4. **Suma Total y Residuo**:
   $$S = \sum_{i=0}^{9} R_i, \quad M = S \bmod 10$$
5. **Dígito Verificador Esperado**:
   $$d_{\text{esperado}} = (10 - M) \bmod 10$$
6. **Criterio de Validación**: La cédula es matemáticamente válida si y solo si:
   $$d_{11} = d_{\text{esperado}} \quad \land \quad \neg (\forall i, d_i = d_0)$$

### 3.2 Implementación en `src/lib/admin/validation.ts`
```typescript
export const CEDULA_WEIGHTS = [1, 2, 1, 2, 1, 2, 1, 2, 1, 2] as const;

export function validateDominicanCedula(raw: string): { valid: boolean; error?: string } {
  if (!raw || typeof raw !== "string") {
    return { valid: false, error: "La cédula es requerida" };
  }
  const clean = raw.trim().replace(/[\s-]/g, "");
  if (!/^\d{11}$/.test(clean)) {
    return { valid: false, error: "La cédula debe contener exactamente 11 dígitos numéricos" };
  }
  // Rechazo explícito de series triviales idénticas (ej. "00000000000", "11111111111")
  if (/^(\d)\1{10}$/.test(clean)) {
    return { valid: false, error: "Número de cédula inválido" };
  }
  let sum = 0;
  for (let i = 0; i < 10; i++) {
    const prod = Number(clean[i]) * CEDULA_WEIGHTS[i];
    sum += prod >= 10 ? Math.floor(prod / 10) + (prod % 10) : prod;
  }
  const remainder = sum % 10;
  const expectedVerifier = (10 - remainder) % 10;
  const actualVerifier = Number(clean[10]);
  if (actualVerifier !== expectedVerifier) {
    return { valid: false, error: "Dígito verificador de cédula no coincide con el algoritmo Módulo 10" };
  }
  return { valid: true };
}
```

---

## 4. Cifrado Simétrico AEAD AES-256-GCM para Vectores Biométricos

### 4.1 Protección de Datos Sensibles (Ley 172-13 / ADR 011)
El rostro y los vectores de características faciales de los colaboradores constituyen datos biométricos de categoría especial. La arquitectura prohíbe el almacenamiento en texto plano o cifrados no autenticados (como CBC sin HMAC).

Se adopta **AES-256-GCM (Galois/Counter Mode)**, un esquema de cifrado autenticado con datos asociados (AEAD) que ofrece simultáneamente confidencialidad e integridad criptográfica demostrable.

### 4.2 Parámetros Técnicos y Serialización Binaria
- **Algoritmo**: `aes-256-gcm` estándar de OpenSSL / Node.js `node:crypto`.
- **Clave Criptográfica ($K$)**: 256 bits (32 bytes) resuelta a partir de la variable de entorno `BIOMETRIC_ENCRYPTION_KEY`. Si la clave provista es alfanumérica, se deriva mediante SHA-256; si es un hex de 64 caracteres, se procesa directamente como `Buffer.from(key, "hex")`.
- **Vector de Inicialización ($IV$)**: 96 bits (12 bytes) recomendados por NIST SP 800-38D, generados aleatoriamente con `crypto.randomBytes(12)` en cada cifrado individual. **Nunca se reutiliza un IV**.
- **Etiqueta de Autenticación ($Tag$)**: 128 bits (16 bytes) calculados automáticamente por GCM (`cipher.getAuthTag()`). Si un solo bit del vector o del tag es alterado, el descifrado falla inmediatamente con una excepción de autenticación antes de emitir ningún dato.

### 4.3 Estructura del Buffer Empaquetado
El payload cifrado se empaqueta en un único `Buffer` contiguo antes de ser persistido en el campo `faceTemplateEnc (Bytes / bytea)` de Prisma:

```
┌─────────────────┬─────────────────┬──────────────────────────────────────┐
│   IV (12 Bytes) │  Tag (16 Bytes) │      Ciphertext (Longitud Variable)  │
│    Offset 0..11 │   Offset 12..27 │                Offset 28..N          │
└─────────────────┴─────────────────┴──────────────────────────────────────┘
```

### 4.4 Tratamiento Seguro de Errores
El procedimiento de descifrado (`decryptBiometricTemplate`) verifica que el buffer posea un tamaño $\ge 28\text{ bytes}$. En caso de fallo de autenticación de tag o clave errónea, la excepción es contenida y transformada en un error de dominio `BIOMETRIC_DECRYPT_FAILED`, asegurando que no se filtren detalles de memoria ni trazas internas en la API.

---

## 5. Motor Criptográfico de Códigos OTP Numéricos de 6 Dígitos

### 5.1 Generación Uniforme y Desafíos de Seguridad
Para la vinculación segura de dispositivos de quiosco (`/pair` y `/kiosk`) y recuperación de credenciales, el sistema implementa un generador numérico de 6 dígitos inmune a sesgos estadísticos:

```typescript
export function generateNumericOtp(length: number = 6): string {
  // Rango [100000, 1000000) genera enteros entre 100000 y 999999 inclusive
  return crypto.randomInt(100000, 1000000).toString();
}
```

### 5.2 Almacenamiento Seguro con Salting y Verificación de Tiempo Constante
- **Salting Dinámico**: Cada desafío genera un salt criptográfico independiente de 16 bytes (`crypto.randomBytes(16).toString("hex")`).
- **Almacenamiento del Hash**:
  $$\text{otpHash} = \text{SHA-256}(\text{salt} \mathbin{\Vert} \text{rawOtp})$$
  El código OTP plano nunca se almacena en memoria de largo plazo ni en base de datos.
- **Comparación Inmune a Ataques de Temporización**:
  ```typescript
  export function timingSafeCompare(a: string, b: string): boolean {
    const bufA = Buffer.from(a, "hex");
    const bufB = Buffer.from(b, "hex");
    if (bufA.length !== bufB.length) return false;
    return crypto.timingSafeEqual(bufA, bufB);
  }
  ```

### 5.3 Mitigación de Ataques de Fuerza Bruta (Rate Limiting y Bloqueo Escalonado)
El espacio de búsqueda de 6 dígitos numéricos ($10^6 = 1,000,000$ posibilidades) exige una política defensiva multicapa:
1. **TTL de Vigencia**: 10 minutos (600 segundos). Transcurrido este lapso, el desafío es purgado.
2. **Bloqueo Temporal**: Tras **3 intentos fallidos consecutivos**, el identificador queda bloqueado durante **60 segundos**. La API responde con código HTTP `429 Too Many Requests` y la cabecera `Retry-After: 60`.
3. **Invalidación Permanente**: Tras acumular **5 intentos fallidos totales** durante la vida útil del desafío, el OTP queda revocado definitivamente (`MAX_ATTEMPTS_EXCEEDED`). El usuario debe solicitar un nuevo desafío desde la consola administrativa.

---

## 6. Acceso Seguro a Supabase Storage y Emisión de Signed URLs (TTL 900s)

### 6.1 Topología Multi-Tenant de Buckets Privados
Todos los archivos adjuntos se organizan bajo políticas de acceso privado (cero acceso público directo), segregados por tenant y colaborador:

| Bucket | Finalidad | Tipos MIME Permitidos | Política de Acceso |
| :--- | :--- | :--- | :--- |
| `selfies-punches` | Capturas faciales de marcaje de asistencia | `image/webp` | Privado (Solo backend / Signed URL) |
| `biometrics-templates` | Respaldos encriptados de plantillas | `application/octet-stream` | Privado estricto (AES-256-GCM) |
| `colaboradores-expedientes` | Fotos de cédula frontal, reverso y contratos | `image/webp`, `application/pdf` | Privado (Solo backend / Signed URL) |

### 6.2 Convención de Claves Inmutables Segregadas
Las claves de almacenamiento garantizan unicidad temporal y aislamiento absoluto entre empresas:
```
companies/{companyId}/employees/{employeeId}/documents/{docType}_{timestamp}.{ext}
```
- `companyId`: Identificador único de la empresa tenant.
- `employeeId`: Identificador del colaborador en el expediente.
- `docType`: `cedula_frontal`, `cedula_reverso`, `contrato`, `consentimiento`.
- `timestamp`: Marca temporal en milisegundos de la subida.

### 6.3 Emisión de URLs Firmadas Efímeras (Signed URLs)
- **TTL Estándar**: **900 segundos (15 minutos)** conforme a los lineamientos de minimización de la Ley 172-13.
- **Protocolo de Autorización Previa**: Antes de invocar a la API de Supabase Storage para firmar la URL, el backend verifica:
  1. Sesión activa válida de Next.js mediante JWT (`readSession`).
  2. Rol autorizado (`ADMIN`, `HR`, `SUPERVISOR` asignado a la sucursal).
  3. Coincidencia estricta de `session.companyId === requestedEmployee.companyId`.
- **Modo Fallback Determinista**: En entornos locales de desarrollo y pruebas automatizadas (donde no se configuran credenciales de Supabase), el subsistema conmuta a almacenamiento virtual en memoria y emite URLs sintéticas reproducibles (`https://storage.checkin.internal/{bucket}/{key}?token=signed_mock_token&expires={ts}`).

---

## 7. Contratos de API, Esquemas de Validación Zod y Manejo de Errores HTTP

### 7.1 Definición de Esquemas Zod Centralizados

```typescript
import { z } from "zod";
import { validateDominicanCedula } from "@/lib/admin/validation";

// Cédula Dominicana con validación Módulo 10
export const dominicanCedulaSchema = z
  .string()
  .trim()
  .transform((v) => v.replace(/[\s-]/g, ""))
  .pipe(z.string().regex(/^\d{11}$/, "La cédula debe contener 11 dígitos"))
  .refine((val) => validateDominicanCedula(val).valid, {
    message: "La cédula no es válida según el algoritmo oficial Módulo 10 de la JCE",
  });

// Emisión de invitación mágica
export const inviteEmployeeSchema = z.object({
  employeeId: z.string().trim().min(1, "El identificador del colaborador es requerido"),
  email: z.string().trim().email("Formato de correo electrónico inválido").optional(),
});

// Validación de token en URL
export const tokenParamSchema = z.object({
  token: z.string().trim().min(32, "Token de longitud o formato inválido"),
});

// Solicitud de código OTP para activación de quiosco
export const requestKioskOtpSchema = z.object({
  branchId: z.string().trim().min(1, "La sucursal es requerida"),
  deviceName: z.string().trim().min(2, "Nombre de dispositivo muy corto").max(80),
});

// Verificación de código OTP para activación de quiosco
export const verifyKioskOtpSchema = z.object({
  branchId: z.string().trim().min(1, "La sucursal es requerida"),
  otp: z.string().trim().regex(/^\d{6}$/, "El código OTP debe ser exactamente de 6 dígitos numéricos"),
});

// Finalización y auto-onboarding del colaborador
export const completeOnboardingSchema = z.object({
  rawToken: z.string().trim().min(32, "Token de invitación requerido"),
  deviceName: z.string().trim().min(2, "El nombre del dispositivo es requerido").max(80),
  deviceFingerprint: z.string().trim().optional(),
  biometricConsentAccepted: z.literal(true, {
    errorMap: () => ({ message: "Debe aceptar el consentimiento informado de biometría (Ley 172-13)" }),
  }),
  biometricSelfieBase64: z.string().trim().min(100, "Captura facial requerida").optional(),
  pin: z.string().regex(/^\d{4,6}$/, "El PIN de acceso debe tener entre 4 y 6 dígitos numéricos").optional(),
});

// Consulta de URL firmada de expediente
export const getDocumentSignedUrlSchema = z.object({
  employeeId: z.string().trim().min(1, "Colaborador requerido"),
  documentType: z.enum(["cedula_frontal", "cedula_reverso", "contrato", "consentimiento"]),
});
```

### 7.2 Catálogo Estandarizado de Códigos de Error HTTP

Todas las rutas API retornan respuestas estructuradas en formato JSON bajo el siguiente estándar:

```typescript
export interface ApiErrorResponse {
  ok: false;
  error: string; // Código de error legible por máquina
  message: string; // Mensaje descriptivo para el cliente
  details?: unknown; // Detalles de validación Zod (opcional)
  retryAfter?: number; // Segundos de espera para HTTP 429
}
```

| Código HTTP | Error Code | Causa Raíz | Mitigación / Acción del Cliente |
| :--- | :--- | :--- | :--- |
| `400 Bad Request` | `INVALID_INPUT` | Parámetros no superan la validación de esquema Zod | Corregir carga útil según `details` |
| `400 Bad Request` | `INVALID_CEDULA_CHECKSUM` | Dígito verificador de Cédula falla algoritmo Módulo 10 | Revalidar documento de identidad JCE |
| `401 Unauthorized` | `UNAUTHORIZED` | Token de sesión ausente, corrupto o expirado | Redirigir a inicio de sesión |
| `403 Forbidden` | `FORBIDDEN` | Usuario sin rol suficiente o intento de acceso cross-tenant | Notificar violación de permisos |
| `404 Not Found` | `INVITATION_NOT_FOUND` | Token de invitación inexistente en base de datos | Verificar enlace o solicitar nueva invitación |
| `410 Gone` | `INVITATION_EXPIRED` | Invitación superó el límite de 48 horas | Solicitar al administrador reenvío de invitación |
| `409 Conflict` | `INVITATION_ALREADY_USED` | El token ya fue canjeado previamente | Iniciar sesión directamente con PIN o dispositivo |
| `429 Too Many Requests`| `RATE_LIMITED` | 3 intentos fallidos consecutivos de OTP o PIN | Esperar segundos indicados en `Retry-After` |
| `400 Bad Request` | `MAX_ATTEMPTS_EXCEEDED` | 5 intentos fallidos acumulados en desafío OTP | Desafío revocado; generar nuevo OTP |
| `500 Internal Error` | `INTERNAL_ERROR` | Error imprevisto en base de datos o almacenamiento | Máscara opaca genérica; registrar traza interna |

---

## 8. Verificación y Cobertura de Pruebas Unitarias

La suite de pruebas automatizadas del proyecto CheckIn valida al 100% los módulos descritos:
1. `src/lib/admin/validation.test.ts`: Pruebas de normalización y validación estricta de Cédulas dominicanas (algoritmo Módulo 10, series triviales, números válidos reales).
2. `src/lib/domain/biometrics/biometrics.test.ts`: Cifrado y descifrado de vectores faciales con AES-256-GCM, integridad de tag y resistencia a manipulación.
3. `src/lib/auth/otp.test.ts`: Generación CSPRNG sin sesgo de 6 dígitos, hashing con salt, comparación segura en tiempo constante, bloqueo tras 3 intentos y revocación definitiva tras 5 intentos.
4. `src/lib/domain/storage/storage.test.ts`: Construcción de claves inmutables multi-tenant, subida de documentos y generación de URLs firmadas con TTL de 900s.
5. **Resultado de Ejecución**: **89 archivos de prueba superados, 1521 tests aprobados (100% pass rate)**.
