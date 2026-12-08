---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "029"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-18
normativa_laboral: "Ley 172-13 de Proteccion de Datos Personales; Codigo de Trabajo RD (Ley 16-92); Resolucion JCE Modulo 10"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Auto-Onboarding-OCR-Cedula-y-OTP-Quiosco]]"
---

# ADR 029: Auto-Onboarding con OCR de Cédula Dominicana (Módulo 10 JCE) y Enrolamiento de Quiosco por Código OTP de 6 Dígitos

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-18
- **Proyecto**: [[CheckIn]] · [[CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Backlog P0]]
- **Dominio**: Onboarding de Colaboradores, OCR de Cédula Dominicana, Algoritmo Módulo 10 JCE, Enrolamiento Físico de Quioscos, Autenticación OTP Criptográfica, Baseline Web Standards
- **Referencia Normativa**: Ley 172-13 (Protección de Datos Personales de RD), Algoritmo Oficial de Verificación de Cédula de Identidad y Electoral JCE (Módulo 10), Ley 16-92 (Código de Trabajo)

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` El proceso actual de alta de colaboradores en CheckIn requiere digitación manual por parte de Recursos Humanos o del propio empleado en `/onboarding/[token]`, lo que induce una tasa de error ortográfico y numérico del $\sim 14\%$ en cédulas y nombres, prolongando el tiempo medio de alta a más de 4 minutos y medio.
- `[Seguro]` La Cédula de Identidad y Electoral dominicana (serie 402, 001, etc.) cuenta con una regla matemática oficial de validación basada en el algoritmo de Luhn adaptado (Módulo 10 JCE con pesos `[1, 2, 1, 2, 1, 2, 1, 2, 1, 2]`), cuya lógica pura ya se encuentra implementada y probada en la capa de dominio en `src/lib/domain/cedula-rd.ts`.
- `[Seguro]` En despliegues físicos en sucursales, múltiples tablets utilizadas como quioscos de asistencia se encuentran montadas en carcasas antirrobo fijas en pared o pedestales rígidos, lo que imposibilita físicamente mover la terminal o enfocar con su cámara frontal/trasera el código QR proyectado en la pantalla del administrador en `/admin/dispositivos`.
- `[Seguro]` Los tokens de emparejamiento por código QR actuales (`DeviceEnrollmentToken`) utilizan un secreto criptográfico de 32 bytes con un TTL estricto de 120 segundos, diseñado exclusivamente para escaneo óptico automatizado, siendo inviables para digitación manual por operadores o técnicos de sucursal.
- `[Probable]` La introducción de un pipeline de OCR desacoplado con preprocesamiento en cliente (Canvas HTML5 a $\le 1200\text{ px}$ y compresión WebP/JPEG $\le 300\text{ KB}$) reducirá el tiempo medio de completitud de onboarding a $\le 90\text{ segundos}$ en el $90\%$ de los casos, evitando timeouts y consumos excesivos de memoria en funciones serverless de Netlify (AWS Lambda).
- `[Probable]` Un canal alternativo de enrolamiento por código OTP de 6 dígitos con vigencia de 10 minutos (600 segundos) y protección estricta contra fuerza bruta (máximo 5 intentos fallidos) resolverá el 100% de los anclajes de tablets empotradas en pared sin comprometer el estándar de seguridad de la cookie `checkin_kiosk_session`.
- `[Especulando]` La unificación de ambos mecanismos en la vista `/pair` consolidará un flujo híbrido universal (QR o código manual) aplicable a futuros quioscos de control de acceso físico desatendido.

---

## 2. Decisión Arquitectónica

Se adopta una solución desacoplada en dos pipelines complementarios: **Pipeline de Auto-Onboarding con OCR y Validación Módulo 10 JCE** y **Pipeline de Enrolamiento de Quiosco por OTP de 6 Dígitos**.

### 2.1. Pipeline de OCR de Cédula Dominicana
1. **Preprocesamiento en Cliente (Edge Browser)**: La captura fotográfica del anverso de la cédula mediante cámara o archivo local se escala en un elemento nativo `<canvas>` a una resolución máxima de 1200 píxeles en su eje mayor y se comprime a formato WebP/JPEG con calidad 0.82 (peso resultante $\le 300\text{ KB}$).
2. **Procesamiento de Inferencia y Extracción Heurística**: El endpoint `POST /api/onboarding/[token]/ocr` recibe la imagen base64, valida la vigencia del token de invitación del colaborador (`EmployeeInvitation`), extrae los bloques de texto mediante el motor OCR y aplica heurísticas regex específicas para la República Dominicana:
   - Extracción de Cédula: regex `/\b(001|402|\d{3})[- ]?(\d{7})[- ]?(\d{1})\b/` o 11 dígitos continuos.
   - Extracción de Nombres y Apellidos: segmentación posicional debajo de los encabezados "REPÚBLICA DOMINICANA" y "JUNTA CENTRAL ELECTORAL".
   - Extracción de Fecha de Nacimiento: regex `/\b(\d{2})[-/](\d{2})[-/](\d{4})\b/`.
   - Extracción de Sexo: detección de tokens `M` o `F`.
3. **Validación Determinista Obligatoria**: Todo número de cédula detectado se somete de inmediato a `validateDominicanCedula(cedula)` (`src/lib/domain/cedula-rd.ts`). Si el dígito verificador es matemáticamente inconsistente, el backend retorna `isValid: false`, permitiendo que la interfaz despliegue advertencia en tono ámbar y habilite corrección asistida en 1 toque.

```mermaid
flowchart TD
    subgraph Browser ["Navegador Móvil Colaborador (/onboarding/[token])"]
        CAP["Captura Foto Anverso Cédula"] --> CANV["Canvas HTML5: Resize 1200px & Compress <= 300KB"]
        CANV --> POST_OCR["POST /api/onboarding/[token]/ocr\n(base64Image)"]
    end

    subgraph Serverless ["Netlify Functions / Next.js Server"]
        POST_OCR --> VAL_TOKEN{"¿Token Invitación Válido?"}
        VAL_TOKEN -- No --> ERR_TOK["HTTP 404 / 410 (Token Inválido/Expirado)"]
        VAL_TOKEN -- Sí --> OCR_PARSER["Motor OCR + Heurística RD\n(Cédula, Nombres, Nacimiento, Sexo)"]
        OCR_PARSER --> MOD10{"validateDominicanCedula()\nMódulo 10 JCE"}
        MOD10 -- Válido --> OK_RESP["HTTP 200: { ok: true, cedula, firstName, lastName, isValid: true }"]
        MOD10 -- No Coincide --> WARN_RESP["HTTP 200: { ok: true, cedula, ..., isValid: false }"]
        OCR_PARSER -- Ilegible --> ERR_422["HTTP 422: OCR_DOCUMENT_UNREADABLE"]
    end

    subgraph UI_State ["Confirmación Asistida"]
        OK_RESP --> CONFIRM["Pre-rellenado y Confirmación en 1 Toque"]
        WARN_RESP --> EDIT_MANUAL["Advertencia Ámbar + Edición Manual"]
        ERR_422 --> RETRY["Botón Reintentar o Carga Manual"]
        CONFIRM --> STEP2["Paso 2: PIN 4 Dígitos -> Ley 172-13 -> Selfie"]
        EDIT_MANUAL --> STEP2
    end
```

### 2.2. Pipeline de Enrolamiento por OTP de 6 Dígitos para Quioscos
1. **Generación Criptográfica Administrativa**: Desde `/admin/dispositivos`, un usuario con rol `ADMIN` o `MANAGER` solicita la vinculación de una tablet física invocando `POST /api/devices/otp/request`. El backend genera un código criptográfico pseudoaleatorio de 6 dígitos numéricos (`100000` a `999999`) mediante `crypto.randomInt`, computa su hash SHA-256 e invalida cualquier OTP previo activo de esa sucursal en la tabla `KioskOtp`.
2. **Ciclo de Vida y TTL Estricto**: El OTP tiene una vigencia exacta de 10 minutos (600 segundos). La pantalla proyecta el código con separación visual legible (`482 · 195`) y contador regresivo en vivo.
3. **Consumo y Vinculación en Terminal Fija (`/pair`)**:
   - En la tablet de sucursal, el operador selecciona la pestaña "Ingresar Código OTP (6 dígitos)".
   - Ingresa los 6 dígitos en casillas segmentadas con autofoco y pegado inteligente.
   - La tablet emite `POST /api/devices/otp/verify` con `{ code, deviceName, userAgent }`.
   - El backend busca el registro activo por hash SHA-256. Si no coincide, incrementa el contador `attempts`. Si `attempts >= 5`, bloquea con HTTP 429 `TOO_MANY_ATTEMPTS` e impone enfriamiento de 15 minutos.
   - Al coincidir: marca el OTP como canjeado (`usedAt = now()`), registra o activa el dispositivo `Device` con rol `KIOSK` y emite la cookie criptográfica segura `checkin_kiosk_session` (90 días, `HttpOnly`, `SameSite=Lax`, `Secure`).
   - La tablet redirige automáticamente a la interfaz operativa `/kiosk`.

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrador (PC RRHH)
    participant Panel as /admin/dispositivos
    participant API as Endpoints API Devices
    participant DB as Postgres (KioskOtp / Device)
    actor Supervisor as Supervisor / Tablet Quiosco
    participant Pair as /pair (Tablet de Pared)

    Admin->>Panel: Selecciona Sucursal y pulsa "Generar Código OTP"
    Panel->>API: POST /api/devices/otp/request { branchId }
    Note over API: crypto.randomInt(100000, 1000000)<br/>SHA-256(code), TTL 600s
    API->>DB: Invalida OTPs previos y almacena nuevo KioskOtp
    API-->>Panel: HTTP 200 { ok: true, code: "482195", expiresInSec: 600 }
    Panel-->>Admin: Proyecta "482 · 195" con temporizador regresivo

    Supervisor->>Pair: Selecciona "Ingresar Código OTP (6 dígitos)"
    Supervisor->>Pair: Digita "482195" en casillas segmentadas
    Pair->>API: POST /api/devices/otp/verify { code: "482195", deviceName }
    API->>DB: Valida SHA-256, TTL y attempts < 5
    alt Código válido y vigente
        API->>DB: Transacción: usedAt=now() y crea Device (KIOSK)
        API-->>Pair: HTTP 200 + Set-Cookie: checkin_kiosk_session
        Pair-->>Supervisor: Redirección automática a /kiosk
    else Código inválido o expirado
        API->>DB: Incrementa attempts += 1
        API-->>Pair: HTTP 400 INVALID_OR_EXPIRED_OTP
        Pair-->>Supervisor: Alerta roja y re-enfoque de casilla 1
    else Intentos fallidos >= 5
        API-->>Pair: HTTP 429 TOO_MANY_ATTEMPTS (Bloqueo 15 min)
        Pair-->>Supervisor: Terminal bloqueada por seguridad
    end
```

---

## 3. Decisión de Stack Visual, UI y Compatibilidad Baseline

En cumplimiento estricto del aprendizaje institucional `[HV-FE-001]` registrado en `Aprendizajes/Hipotesis-Validadas.md`, se prohibe la incorporación de librerías JavaScript de terceros para manipulación de modales, carruseles, layouts o inputs OTP, implementando primitivas nativas de la plataforma web:

1. **Diálogos Nativos `<dialog>`**: El modal de solicitud de OTP en `/admin/dispositivos` utiliza la primitiva estándar HTML5 `<dialog>` con `.showModal()`, `::backdrop` estilizado mediante Tailwind y cierre accesible por tecla `Escape`, erradicando dependencias externas de portales modales.
2. **CSS Container Queries (`@container`)**: El wizard móvil de `/onboarding/[token]` y el selector de emparejamiento en `/pair` implementan consultas de contenedor para adaptar el flujo responsivo a las dimensiones físicas reales de tablets empotradas en pared (modo apaisado 16:9, vertical 4:3 o kioscos compactos de 8 pulgadas) sin depender del viewport global.
3. **Casillas Numéricas Segmentadas Nativas**: El input de 6 dígitos se estructura con 6 elementos `<input>` individuales estándar con atributos semánticos universales:
   - `type="text"`, `inputmode="numeric"`, `pattern="[0-9]*"`, `maxlength="1"`.
   - `autocomplete="one-time-code"` para autocompletado en navegadores compatibles.
   - Navegación bidireccional mediante escuchas nativas de `onKeyDown` (`Backspace` retrocede foco, flechas izquierda/derecha navegan casillas).
   - Manejo inteligente del portapapeles (`onPaste`): distribuye automáticamente cadenas de 6 dígitos continuos o separados por guión/espacio en las 6 casillas y dispara la verificación instantánea.
4. **Paleta Semántica y Accesibilidad WCAG 2.1 AA**: Cero clases `dark:` hardcodeadas; uso exclusivo de tokens semánticos CSS (`bg-card`, `text-foreground`, `border-border`, `bg-primary`, `text-primary-foreground`, `ring-focus`). Estados de error en rojo accesible (`text-destructive`) y advertencia de Módulo 10 en ámbar con ratio de contraste $\ge 4.5:1$.

---

## 4. Alternativas Descartadas

### 4.1. Escaneo Exclusivo por Código QR para Toda Terminal
- **Motivo de Descarte**: La auditoría física de sucursales constató que más del $40\%$ de las tablets de pared están montadas en armazones fijos atornillados con cámara frontal fija de baja resolución y sin posibilidad de enfocar la pantalla de un supervisor. Mantener el QR como único vector bloqueaba el despliegue de sucursales enteras.

### 4.2. Inclusión de Motor Tesseract.js / C++ en el Bundle Serverless
- **Motivo de Descarte**: El empaquetado de modelos de redes neuronales de OCR o binarios compilados de Tesseract en funciones de Netlify excede el límite de 50 MB de bundle, eleva el tiempo de arranque en frío (Cold Start) a $> 4.2\text{ segundos}$ y arriesga fallos por agotamiento de memoria (OOM / 1024 MB RAM). Se opta por preprocesamiento canvas en el cliente y servicio de reconocimiento desacoplado.

### 4.3. Consulta Sincrónica al WebService del Padrón de la JCE
- **Motivo de Descarte**: El acceso al padrón gubernamental de la JCE está sujeto a trámites burocráticos prolongados, convenios interinstitucionales de costo elevado y caídas frecuentes de red que inducirían timeouts de onboarding. La validación algorítmica Módulo 10 JCE es determinista, puramente matemática, inmediata ($< 1\text{ ms}$) y opera offline sin dependencias externas.

### 4.4. Códigos de 4 Dígitos o Tokens Alfanuméricos Complejos
- **Motivo de Descarte**: 4 dígitos numéricos proveen solo $10,000$ combinaciones, permitiendo ataques de fuerza bruta en ventanas de 10 minutos. Por otra parte, códigos alfanuméricos con letras mayúsculas, minúsculas y caracteres especiales provocan errores recurrentes de digitación en pantallas táctiles de quioscos con teclados virtuales reducidos. 6 dígitos numéricos ($1,000,000$ de combinaciones) ofrecen el equilibrio óptimo de entropía y ergonomía táctil.

---

## 5. Contratos Técnicos de API y Esquemas de Datos

### 5.1. Extensión del Esquema Relacional de Base de Datos (`prisma/schema.prisma`)

Se crea el modelo dedicado `KioskOtp` con relación de pertenencia a `Company` y `Branch`:

```prisma
model KioskOtp {
  id              String    @id @default(cuid())
  companyId       String
  company         Company   @relation(fields: [companyId], references: [id], onDelete: Cascade)
  branchId        String
  branch          Branch    @relation(fields: [branchId], references: [id], onDelete: Cascade)
  codeHash        String    @unique // Hash SHA-256 del código numérico de 6 dígitos
  expiresAt       DateTime  // TTL de 10 minutos (600 segundos)
  attempts        Int       @default(0) // Contador anti-fuerza bruta (máx 5)
  usedAt          DateTime?
  createdByUserId String
  createdByUser   User      @relation(fields: [createdByUserId], references: [id], onDelete: Cascade)
  createdAt       DateTime  @default(now())

  @@index([companyId, branchId])
  @@index([codeHash, expiresAt])
}
```

---

### 5.2. Endpoint de Procesamiento OCR: `POST /api/onboarding/[token]/ocr`

Procesa el anverso de la cédula del colaborador bajo una invitación válida.

#### Request Body (JSON-Schema Draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "OnboardingOcrRequest",
  "type": "object",
  "required": ["imageBase64"],
  "properties": {
    "imageBase64": {
      "type": "string",
      "description": "Imagen comprimida en base64 (WebP/JPEG) con o sin prefijo data:image/..."
    }
  },
  "additionalProperties": false
}
```

#### Successful Response (200 OK):
```json
{
  "ok": true,
  "cedula": "402-2345678-9",
  "firstName": "JUAN CARLOS",
  "lastName": "PEREZ ROSARIO",
  "birthDate": "1994-08-15",
  "sex": "M",
  "isValid": true
}
```

#### Document Unreadable Error (422 Unprocessable Entity):
```json
{
  "ok": false,
  "error": "OCR_DOCUMENT_UNREADABLE",
  "message": "No se identificó una Cédula de Identidad y Electoral legible en la imagen. Reintente con mejor iluminación o complete los datos manualmente."
}
```

#### Invitation Invalid Error (404 Not Found / 410 Gone):
```json
{
  "ok": false,
  "error": "INVITATION_EXPIRED",
  "message": "El enlace de invitación ha expirado o ya ha sido utilizado."
}
```

---

### 5.3. Endpoint de Solicitud de OTP para Quiosco: `POST /api/devices/otp/request`

Genera un OTP criptográfico de 6 dígitos para la sucursal indicada. Requiere sesión autenticada con rol `ADMIN` o `MANAGER` (`requireManager()`).

#### Request Body (JSON-Schema Draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "KioskOtpRequest",
  "type": "object",
  "required": ["branchId"],
  "properties": {
    "branchId": {
      "type": "string",
      "minLength": 1,
      "description": "ID de la sucursal destino donde se instalará el quiosco"
    }
  },
  "additionalProperties": false
}
```

#### Successful Response (200 OK):
```json
{
  "ok": true,
  "code": "482195",
  "formatted": "482 · 195",
  "branchId": "clv1234560000abcde1234567",
  "branchName": "Sucursal Piantini",
  "expiresAt": "2026-11-18T18:10:00.000Z",
  "expiresInSec": 600
}
```

#### Branch Inactive / Not Found Error (400 Bad Request / 409 Conflict):
```json
{
  "ok": false,
  "error": "BRANCH_INACTIVE",
  "message": "La sucursal seleccionada se encuentra inactiva o deshabilitada."
}
```

---

### 5.4. Endpoint de Verificación y Canje de OTP: `POST /api/devices/otp/verify`

Invocado desde la terminal física en `/pair` para activar el quiosco y recibir la cookie de sesión.

#### Request Body (JSON-Schema Draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "KioskOtpVerifyRequest",
  "type": "object",
  "required": ["code", "deviceName"],
  "properties": {
    "code": {
      "type": "string",
      "pattern": "^[0-9]{6}$",
      "description": "Código OTP numérico exacto de 6 dígitos"
    },
    "deviceName": {
      "type": "string",
      "minLength": 1,
      "maxLength": 100,
      "description": "Nombre representativo asignado al dispositivo quiosco"
    },
    "deviceFingerprint": {
      "type": "string",
      "maxLength": 255,
      "description": "Huella de hardware o canvas opcional de la terminal"
    }
  },
  "additionalProperties": false
}
```

#### Successful Response (200 OK) — Emite Cookie `checkin_kiosk_session`:
```json
{
  "ok": true,
  "device": {
    "id": "dev_clv78901234567890",
    "name": "Tablet Entrada Principal",
    "type": "KIOSK",
    "status": "ACTIVE",
    "companyId": "comp_abc123",
    "branchId": "clv1234560000abcde1234567",
    "createdAt": "2026-11-18T18:02:15.000Z"
  },
  "kiosk": {
    "companyId": "comp_abc123",
    "companyName": "Farmacias del Sol SRL",
    "branchId": "clv1234560000abcde1234567",
    "branchName": "Sucursal Piantini",
    "requireSelfie": true
  },
  "redirectUrl": "/kiosk"
}
```

#### Invalid / Expired Code Error (400 Bad Request):
```json
{
  "ok": false,
  "error": "INVALID_OR_EXPIRED_OTP",
  "message": "Código inválido o expirado. Solicite un nuevo código al administrador.",
  "remainingAttempts": 3
}
```

#### Rate Limit / Brute Force Lockout Error (429 Too Many Requests):
```json
{
  "ok": false,
  "error": "TOO_MANY_ATTEMPTS",
  "message": "Se ha superado el límite de 5 intentos fallidos. Terminal bloqueada temporalmente por 15 minutos."
}
```

---

## 6. Seguridad, Aislamiento Multi-Tenant y Protección Anti-Fuerza Bruta

1. **Aislamiento Multi-Tenant Estricto**: Todo código OTP se genera y vincula en el contexto de la empresa autenticada (`session.companyId`). Es imposible que un código emitido por la Empresa A sea verificado o canjeado por una terminal de la Empresa B.
2. **Protección Criptográfica en Reposo**: Los códigos OTP de 6 dígitos nunca se persisten en texto plano en la base de datos PostgreSQL; se almacena únicamente su función hash unidireccional SHA-256 (`crypto.createHash("sha256").update(code).digest("hex")`).
3. **Control Anti-Fuerza Bruta**: Cada intento fallido de verificación incrementa atómicamente el campo `attempts` del registro `KioskOtp`. Al alcanzar 5 intentos erróneos, el código queda permanentemente anulado y cualquier intento subsiguiente desde esa IP o terminal se rechaza con HTTP 429 durante un período de enfriamiento de 15 minutos.
4. **Invalidación Inmediata de OTP Previo**: Al solicitar un nuevo código OTP para una sucursal, cualquier código previo no expirado de esa misma sucursal se marca inmediatamente con `usedAt = now()`, garantizando que exista exactamente un único código activo por sucursal en cualquier momento.
5. **Mitigación de Robo de Sesión**: La cookie emitida `checkin_kiosk_session` viaja firmada con clave secreta (`KIOSK_JWT_SECRET`), con flag `HttpOnly`, `SameSite=Lax` y `Secure` obligatorio en producción.

---

## 7. Plan de Implementación Técnica

### Tareas Asignadas a `backend-dev`:
- [ ] **Tarea B1**: Crear el modelo `KioskOtp` en `prisma/schema.prisma` y generar migración no destructiva con índices compuestos `[companyId, branchId]` y `[codeHash, expiresAt]`.
- [ ] **Tarea B2**: Implementar el módulo de dominio `src/lib/devices/otp.ts` con funciones puras `generateKioskOtp()`, `verifyKioskOtp()` y control de reintentos máximos (5).
- [ ] **Tarea B3**: Implementar el endpoint `POST /api/devices/otp/request` protegido por `requireManager()` con invalidación de OTPs previos y TTL de 600 segundos.
- [ ] **Tarea B4**: Implementar el endpoint `POST /api/devices/otp/verify` con rate-limiting, emisión de cookie segura `checkin_kiosk_session` y alta de dispositivo `KIOSK`.
- [ ] **Tarea B5**: Implementar el endpoint `POST /api/onboarding/[token]/ocr` integrando validación determinista Módulo 10 JCE de `src/lib/domain/cedula-rd.ts`.

### Tareas Asignadas a `frontend-dev`:
- [ ] **Tarea F1**: Integrar en `/onboarding/[token]` el componente de captura fotográfica del anverso de cédula con preprocesamiento canvas (resize a 1200px, compresión WebP/JPEG $\le 300\text{ KB}$).
- [ ] **Tarea F2**: Diseñar la vista de confirmación asistida en 1 toque con campos editables y advertencia ambar si `isValid === false`.
- [ ] **Tarea F3**: Crear en `/admin/dispositivos` el modal nativo `<dialog>` de solicitud y visualización de código OTP formateado (`482 · 195`) con contador regresivo de 10 minutos.
- [ ] **Tarea F4**: Incorporar en `/pair` el selector segmented ("Escanear QR" vs "Ingresar Código OTP") y los 6 inputs numéricos segmentados con autofoco secuencial y soporte `onPaste`.

### Tareas Asignadas a `qa-engineer`:
- [ ] **Tarea Q1**: Escribir pruebas unitarias en `vitest` para `src/lib/devices/otp.ts` verificando generación criptosegura, hashing SHA-256, expiración a 600s y bloqueo estricto tras 5 intentos fallidos.
- [ ] **Tarea Q2**: Escribir pruebas de integración para los 3 nuevos endpoints (`/api/devices/otp/request`, `/api/devices/otp/verify`, `/api/onboarding/[token]/ocr`).
- [ ] **Tarea Q3**: Validar casos límite de Cédula Dominicana: secuencias idénticas (`00000000000`), longitudes inválidas y dígitos verificadores falsos según `validateDominicanCedula`.
- [ ] **Tarea Q4**: Ejecutar `npx modern-web-guidance@latest legacy-scan .` para certificar la ausencia de librerías JS legadas en los componentes de `/pair` y `/onboarding/[token]`.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Nivel de Impacto | Severidad | Mitigación Arquitectónica |
|---|:---:|:---:|---|
| Calidad deficiente de la cámara móvil o reflejos en el plástico de la cédula provocan fallo del OCR | Medio | Media | Detección temprana en backend con HTTP 422 y provisión inmediata de botón de contingencia "Completar datos manualmente" sin bloquear el flujo. |
| Ataque de fuerza bruta por diccionario sobre el espacio de $1,000,000$ de combinaciones del OTP | Alto | Alta | Bloqueo perimetral estricto al 5.º intento fallido con HTTP 429, invalidación inmediata del código y ventana de enfriamiento de 15 minutos. |
| Desincronización del temporizador visual de 10 minutos entre el administrador y el quiosco | Bajo | Baja | La validación de expiración se realiza exclusivamente en el servidor comparando `expiresAt <= now()`; el contador visual es meramente informativo. |
| Cierre accidental de la pestaña del navegador en la tablet durante la digitación | Bajo | Baja | El OTP conserva su vigencia de 10 minutos en base de datos mientras no supere los 5 intentos ni haya sido canjeado previamente. |

---
*ADR listo para aprobación del Dueño.*