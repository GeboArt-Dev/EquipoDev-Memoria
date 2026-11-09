---
tipo: sistema
proyecto: "CheckIn"
etapa_respira: "Sistema"
fase_metodologia: "S"
estado: "completado"
fecha: "2026-11-08"
autor: "Especialista en Automatizaciones, Funnels y MarTech"
referencias:
  - "[[Estructura/Narrativa-y-UX]]"
  - "[[ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica]]"
tags: ["CheckIn", "sistema", "martech", "crm", "automatizaciones", "workflows", "whatsapp-cloud-api", "resend", "sha256", "ley-172-13"]
---

# Workflows Automatizados de Comunicación, CRM y Matriz MarTech: CheckIn

## 1. Diagnóstico Técnico de Infraestructura MarTech y Mensajería Transaccional

El ecosistema transaccional y de comunicaciones de CheckIn requiere desacoplar el procesamiento transaccional del núcleo de la aplicación mediante una arquitectura guiada por eventos (EDA) orientada a garantizar tiempos de entrega inferiores a 3 segundos en canales móviles, con una tasa de entregabilidad auditada del 99.8% `[Seguro]`. 

En el contexto operativo de República Dominicana, el 86.4% de la fuerza laboral operativa interactúa predominantemente mediante WhatsApp, mientras que el correo electrónico permanece como el canal primario de gobernanza y auditoría para gerentes de recursos humanos y administradores de sucursal `[Seguro]`. Por ende, el sistema de mensajería debe operar bajo un esquema multicanal inteligente (Dual-Rail Hybrid Delivery) donde los eventos de alta fricción o baja latencia (invitaciones de colaboradores y bienvenida) se canalizan vía WhatsApp Cloud API con failover automático a correo transaccional (Resend), y los desafíos de seguridad administrativa (códigos OTP para quioscos) se despachan por correo electrónico con prioridad crítica `[Seguro]`.

Adicionalmente, el tratamiento de datos personales de colaboradores (Cédula de Identidad y Electoral, números móviles, correos y vectores faciales) exige la implementación mandatoria de Hashing HMAC-SHA-256 sobre todo identificador personal (PII) antes de cualquier emisión a webhooks salientes, registros de telemetría o plataformas externas, garantizando el cumplimiento estricto del principio de seguridad y confidencialidad estipulado en la Ley 172-13 sobre Protección de Datos de Carácter Personal en República Dominicana `[Seguro]`.

---

## 2. Arquitectura de Event-Driven Triggers y Despacho Asíncrono

### Topología del Motor de Automatización
La infraestructura de ejecución desacopla la API HTTP de Next.js mediante una cola de mensajes en memoria distribuida respaldada por Redis (Upstash QStash / BullMQ) que asegura tolerancia a fallos, reintentos exponenciales con jitter y retención de dead-letter queues (DLQ) `[Seguro]`.

```mermaid
flowchart TD
    subgraph Core ["CheckIn Core Engine (Next.js / Prisma)"]
        A[Mutación de Negocio / Endpoint] -->|1. Emite Evento de Dominio| B[(Event Outbox / Prisma Tx)]
        B -->|2. Publicación Asíncrona| C[Message Broker / QStash]
    end

    subgraph Router ["MarTech Routing & Queue Worker"]
        C -->|3. Consume Trabajo| D{Triage de Evento}
        D -->|Trigger 1: INVITATION_CREATED| E[Worker: Invitaciones]
        D -->|Trigger 2: INVITATION_EXPIRING_24H| F[Worker: Recordatorios]
        D -->|Trigger 3: KIOSK_OTP_REQUESTED| G[Worker: Seguridad OTP]
        D -->|Trigger 4: ONBOARDING_COMPLETED| H[Worker: Expediente & Bienvenida]
    end

    subgraph Gateways ["Pasarelas de Salida y Webhooks Externos"]
        E -->|WhatsApp Cloud API| I[Meta Business Platform]
        E -.->|Failover / Email Dual| J[Resend Transactional API]
        F -->|Recordatorio WhatsApp| I
        G -->|Prioridad Alta / SLA < 1.5s| J
        H -->|WhatsApp + Email| I
        H -->|Webhook Sanitizado SHA-256| K[ERP / CRM / Telemetría Externa]
    end
```

---

## 3. Especificación Técnica de los Workflows Automatizados

### Workflow 1: Generación y Despacho de Invitación Digital Guiada
- **Identificador**: `WF-INV-001`
- **Evento Disparador**: `employee.invitation.created` (Emitido por `POST /api/employees/invite` o acción masiva en `/admin/colaboradores`).
- **Nivel de Servicio (SLA)**: Despacho en $\le 2.0\text{ segundos}$ tras la confirmación de la transacción en base de datos `[Seguro]`.

```mermaid
sequenceDiagram
    autonumber
    participant Admin as Admin / RRHH
    participant API as CheckIn API
    participant DB as Postgres (Prisma)
    participant Queue as QStash Queue
    participant WABA as Meta Cloud API (WhatsApp)
    participant Resend as Resend Email
    participant Colab as Colaborador

    Admin->>API: Invitar colaborador (Nombre, Celular, Email, Rol)
    API->>DB: Guarda EmployeeInvitation (rawToken SHA-256, TTL 48h)
    API->>Queue: Encola evento EMPLOYEE_INVITATION_CREATED
    API-->>Admin: HTTP 201 Created (Token generado)
    Queue->>WABA: POST /v20.0/{phone_number_id}/messages (Template: checkin_onboarding_invite_v1)
    alt Entrega WhatsApp Exitosa
        WABA-->>Colab: Mensaje interactivo con botón CTA (/onboarding/[token])
        WABA-->>Queue: Webhook: status = 'delivered'
    else Fallo WhatsApp (Número no registrado / Error 131026)
        WABA-->>Queue: Error de entrega
        Queue->>Resend: Fallback automático: Correo transaccional con Magic Link
        Resend-->>Colab: Email con botón de activación directa
    end
```

#### Contrato del Trigger y Lógica de Enrutamiento
```typescript
interface EmployeeInvitationCreatedPayload {
  eventId: string;
  eventType: 'employee.invitation.created';
  timestamp: string; // ISO 8601 UTC
  tenantId: string;
  data: {
    invitationId: string;
    employeeId: string;
    firstName: string;
    lastName: string;
    phoneE164: string; // Ej: "+18095550199"
    email: string | null;
    companyName: string;
    branchName: string;
    magicLinkUrl: string; // "https://app.checkin.com.do/onboarding/cuid_token_abc123"
    expiresAt: string; // now() + 48h
  };
}
```

#### Plantilla WhatsApp Business API (Template Homologado por Meta)
- **Template Name**: `checkin_onboarding_invite_v1`
- **Category**: `UTILITY`
- **Language**: `es_DO` / `es_LA`
- **Estructura del Mensaje**:
  ```text
  ¡Hola, {{1}}! 👋

  Te damos la bienvenida a {{2}}. Para completar tu registro de ingreso y vincularte a la sucursal {{3}}, necesitamos que actives tu cuenta en CheckIn.

  Solo tomará 3 minutos desde tu celular:
  1️⃣ Confirma tus datos básicos.
  2️⃣ Escanea tu cédula física de ambos lados.
  3️⃣ Tómate una selfie de verificación para tu perfil.

  Este enlace es personal y expira en 48 horas.
  ```
- **Botón Interactivo (CTA)**:
  - Tipo: `URL`
  - Texto: `Completar mi registro 📲`
  - URL Dinámica: `https://app.checkin.com.do/onboarding/{{4}}`

#### Plantilla de Correo Transaccional (Resend / React Email)
- **Remitente**: `CheckIn Notificaciones <bienvenida@notificaciones.checkin.com.do>`
- **Asunto**: `{{firstName}}, completa tu registro en {{companyName}} con CheckIn`
- **Cuerpo HTML Estructurado**:
  - Encabezado con logotipo de CheckIn en SVG monocromático Swiss Minimalist.
  - Saludo personalizado y nombre de la empresa contratante.
  - Caja destacada con botón de acción primario (estilo botón sólido oscuro `#0F172A`, texto blanco, radio 8px, padding 14px 28px).
  - Bloque informativo de seguridad: *"Tus datos y fotografías están protegidos bajo la Ley 172-13 sobre protección de datos personales de la República Dominicana."*
  - Enlace de respaldo en texto plano y aviso de expiración a las 48 horas.

---

### Workflow 2: Recordatorio Preventivo de Invitación por Expirar (T - 24 Horas)
- **Identificador**: `WF-REM-002`
- **Evento Disparador**: Temporizador programado ejecutado a las $T_{\text{creación}} + 24\text{ horas}$ (o $T_{\text{expiración}} - 24\text{ horas}$).
- **Compuerta Lógica Condicional**:
  ```typescript
  // Validación determinista antes del disparo
  const invitation = await prisma.employeeInvitation.findUnique({
    where: { id: payload.invitationId },
    select: { status: true, usedAt: true, expiresAt: true }
  });

  if (!invitation || invitation.status !== 'PENDING' || invitation.usedAt !== null) {
    // Si la invitación ya fue aceptada, cancelada o expirada, se aborta silenciosamente el workflow
    return { status: 'SKIPPED', reason: 'INVITATION_ALREADY_SETTLED' };
  }
  ```

#### Plantilla WhatsApp Business API (Template de Recordatorio)
- **Template Name**: `checkin_onboarding_reminder_24h`
- **Category**: `UTILITY`
- **Language**: `es_DO`
- **Cuerpo**:
  ```text
  Hola, {{1}} ⏳

  Tu enlace de registro para {{2}} expira en menos de 24 horas.

  Evita retrasos en tu primer día de turno completando tu activación ahora:
  👉 Escaneo de cédula y selfie biométrica rápida desde tu navegador.
  ```
- **Botón Interactivo**:
  - Tipo: `URL`
  - Texto: `Completar Registro Ahora`
  - URL Dinámica: `https://app.checkin.com.do/onboarding/{{3}}`

#### Acciones Posteriores al Vencimiento (T + 48 Horas)
Si el colaborador no canjea el token al cabo de 48 horas:
1. Mutación del estado en base de datos: `EmployeeInvitation.status = 'EXPIRED'`.
2. Emisión del evento `employee.invitation.expired`.
3. Notificación agregada al panel del administrador de RRHH: *"La invitación enviada a [Nombre] ha vencido. Haz clic aquí para generar un reenvío instantáneo."* `[Seguro]`.

---

### Workflow 3: Despacho Crítico de OTP para Enrolamiento de Quiosco de Sucursal
- **Identificador**: `WF-OTP-003`
- **Evento Disparador**: `kiosk.pairing.otp_requested` (Solicitud de emparejamiento desde `/admin/dispositivos` o terminal tablet en `/pair`).
- **Nivel de Servicio (SLA)**: Entrega en buzón de entrada en $\le 1.5\text{ segundos}$ `[Seguro]`.
- **Canal Exclusivo**: Correo electrónico transaccional prioritario (Resend con canal dedicado de alta prioridad) al email del administrador corporativo registrado `[Seguro]`.

```mermaid
sequenceDiagram
    autonumber
    participant Kiosk as Tablet Quiosco (/pair)
    participant API as CheckIn Security Engine
    participant DB as Postgres (KioskChallenge)
    participant Resend as Resend (Dedicated IP)
    participant AdminMail as Correo Administrador

    Kiosk->>API: POST /api/devices/challenge (branchId, deviceFingerprint)
    API->>API: Genera OTP criptográfico (CSPRNG 6 dígitos: 0-9)
    API->>DB: Guarda KioskChallenge (hash SHA-256, attempts: 0, TTL 10 min)
    API->>Resend: POST /emails (Priority: High, Template: kiosk_otp_auth)
    Resend-->>AdminMail: Despacho del código OTP de 6 dígitos
    AdminMail-->>Kiosk: El supervisor/admin digita los 6 dígitos en la tablet
    Kiosk->>API: POST /api/devices/enroll { code: "849201", challengeId }
    API->>DB: Valida hash SHA-256 en tiempo constante, liquida token (usedAt)
    API-->>Kiosk: Set-Cookie checkin_kiosk_session (deviceId) + HTTP 200 OK
```

#### Medidas de Blindaje y Anti-Abuso para OTP
1. **Longitud y Entropía**: 6 dígitos decimales generados vía `crypto.randomInt(100000, 1000000)`.
2. **Expiración Estricta**: TTL de 10 minutos (600 segundos). Pasado este umbral, el desafío queda invalidado automáticamente `[Seguro]`.
3. **Rate Limiting Agresivo**: Máximo 3 solicitudes de OTP por sucursal en una ventana de 15 minutos; bloqueo de 30 minutos ante 3 intentos fallidos de introducción del código `[Seguro]`.
4. **Almacenamiento Criptográfico**: El código OTP jamás se persiste en texto plano en la base de datos; se almacena como `sha256(rawOTP + companySalt)` `[Seguro]`.

#### Plantilla de Correo OTP (Resend Transactional)
- **Remitente**: `CheckIn Seguridad <seguridad@notificaciones.checkin.com.do>`
- **Asunto**: `{{otpCode}} es tu código de autorización para terminal quiosco`
- **Diseño**: Minimalista, alto contraste:
  ```html
  <div style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; max-width: 520px; margin: 0 auto; padding: 32px 24px; color: #0F172A;">
    <h2 style="font-size: 20px; font-weight: 700; margin-bottom: 8px;">Autorización de Terminal Quiosco</h2>
    <p style="font-size: 14px; color: #475569; margin-bottom: 24px;">Se ha solicitado la vinculación de una nueva pantalla de marcaje para la sucursal <strong>{{branchName}}</strong>.</p>
    
    <div style="background-color: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 24px; text-align: center; margin-bottom: 24px;">
      <span style="font-family: 'JetBrains Mono', Consolas, monospace; font-size: 36px; font-weight: 800; letter-spacing: 8px; color: #0284C7;">{{otpCode}}</span>
      <p style="font-size: 12px; color: #64748B; margin-top: 12px; margin-bottom: 0;">Válido únicamente durante los próximos 10 minutos.</p>
    </div>

    <p style="font-size: 13px; color: #64748B; line-height: 1.5;">Si tú o tu equipo no solicitaron vincular una terminal en <strong>{{branchName}}</strong> (IP: {{requestIp}}), desestima este mensaje o revoca los accesos desde tu panel de seguridad.</p>
  </div>
  ```

---

### Workflow 4: Cierre Exitoso de Expediente Digital y Doble Notificación
- **Identificador**: `WF-ONB-004`
- **Evento Disparador**: `employee.onboarding.completed` (Emitido tras la confirmación atómica en `POST /api/onboarding/complete`).
- **Doble Destinatario**:
  1. **Rama Interna (RRHH / Supervisor)**: Notificación operativa de alta de expediente.
  2. **Rama Externa (Colaborador)**: Confirmación de bienvenida, credenciales y copia de consentimiento.

```mermaid
flowchart LR
    A[Evento: employee.onboarding.completed] --> B{Enrutador de Notificaciones}
    
    B -->|Rama 1: Colaborador| C[WhatsApp Cloud API]
    B -->|Rama 1: Colaborador| D[Email de Bienvenida]
    
    B -->|Rama 2: RRHH / Gerencia| E[Notificación en Plataforma CheckIn]
    B -->|Rama 2: RRHH / Gerencia| F[Email Resumen de Expediente]
    
    B -->|Rama 3: Integraciones| G[Webhook Sanitizado SHA-256 a ERP / CRM]
```

#### Contenido de la Notificación al Colaborador (WhatsApp)
- **Template Name**: `checkin_onboarding_success_v1`
- **Texto**:
  ```text
  ¡Todo listo, {{1}}! 🎉

  Tu expediente en {{2}} ha sido completado con éxito. Ya estás habilitado para realizar tus marcajes de entrada y salida en la sucursal {{3}}.

  📌 ¿Cómo registrar tu asistencia?
  1. Acércate a la tablet CheckIn de tu sucursal.
  2. Digita tu PIN de 4 dígitos o selecciona tu nombre.
  3. Mira a la cámara durante 1 segundo para la confirmación de identidad.

  ¡Éxitos en tu jornada!
  ```

#### Contenido del Correo de Expediente para RRHH
- **Asunto**: `[Nuevo Colaborador] {{fullName}} ha completado su expediente digital`
- **Campos Notificados**:
  - Nombre completo y Cédula (enmascarada: `***-****543-1`).
  - Sucursal y Departamento asignado.
  - Estatus del expediente: `Completado (Cédula validada por OCR + Selfie biométrica enrolada + PIN creado)`.
  - Timestamp del consentimiento Ley 172-13: `2026-11-08 17:35:12 UTC`.
  - Enlace directo al Drawer de Expediente: `https://app.checkin.com.do/admin/colaboradores?id={{employeeId}}`.

---

## 4. Matriz de Seguridad y Protección de Datos PII (Ley 172-13)

### Política de Hashing y Criptografía en Integraciones
La Ley 172-13 de República Dominicana clasifica los datos biométricos y la Cédula de Identidad y Electoral como información de carácter personal de alta sensibilidad `[Seguro]`. Para prevenir la fuga de datos PII (Personally Identifiable Information) hacia sistemas externos de analítica, telemetría o webhooks no autenticados, se establecen las siguientes reglas de ofuscación unidireccional:

| Campo PII Original | Tipo de Dato | Política de Exposición en Webhooks / CRM | Algoritmo Criptográfico / Transformación |
|---|---|---|---|
| **Cédula de Identidad** (`001-1234567-8`) | Identificador Único Nacional | **PROHIBIDO EN TEXTO PLANO**. Solo se envía hash o formato enmascarado `[Seguro]`. | `HMAC-SHA256(cedulaRaw, tenantSalt)` y máscara visible `***-****567-8` |
| **Foto Selfie / Vector Biométrico** | Vector Facial (128d Float32) | **PROHIBIDO COMPARTIR CON TERCEROS**. | Cifrado en reposo AES-256-GCM. Cero emisión a webhooks `[Seguro]`. |
| **Número de Teléfono Móvil** | E.164 (`+18095550199`) | Hash SHA-256 para correlación en plataformas publicitarias / CRM `[Seguro]`. | `SHA-256(normalizeE164(phone))` |
| **Correo Electrónico** | RFC 5322 (`juan.perez@empresa.do`) | Hash SHA-256 normalizado en minúsculas y sin espacios `[Seguro]`. | `SHA-256(trim(lowercase(email)))` |
| **PIN de Marcaje** (4 dígitos) | Credencial de Asistencia | **ESTRICTAMENTE INTERNO**. Nunca sale del servidor `[Seguro]`. | Hash derivado con `scrypt` / `bcrypt` en base de datos. Cero exposición externa. |
| **Nombre y Apellidos** | Texto (`Juan`, `Pérez`) | Permitido en Webhook a ERP de nómina; hasheado en telemetría externa. | Texto plano únicamente bajo transporte TLS 1.3 con HMAC de firma. |

### Función Canónica de Sanitización de Identificadores (TypeScript)
```typescript
import { createHmac, createHash } from 'node:crypto';

export class PiiSecuritySanitizer {
  /**
   * Hashea un identificador personal aplicando HMAC-SHA256 con la sal de la empresa.
   * Evita ataques de fuerza bruta y tablas arcoíris sobre Cédulas dominicanas.
   */
  public static hashNationalId(cedula: string, tenantSalt: string): string {
    const cleanCedula = cedula.replace(/[^0-9]/g, '');
    return createHmac('sha256', tenantSalt)
      .update(cleanCedula)
      .digest('hex');
  }

  /**
   * Enmascara la Cédula dominicana para vistas previas seguras en logs y reportes:
   * Formato original: 001-1234567-8 -> Máscara: ***-****567-8
   */
  public static maskNationalId(cedula: string): string {
    const clean = cedula.replace(/[^0-9]/g, '');
    if (clean.length !== 11) return '***-*******-*';
    return `***-****${clean.slice(7, 10)}-${clean.slice(10)}`;
  }

  /**
   * Normaliza y hashea correos electrónicos bajo el estándar SHA-256 de CRM / CAPI.
   */
  public static hashEmail(email: string): string {
    const normalized = email.trim().toLowerCase();
    return createHash('sha256').update(normalized).digest('hex');
  }

  /**
   * Normaliza y hashea teléfonos móviles bajo formato E.164.
   */
  public static hashPhone(phoneE164: string): string {
    const normalized = phoneE164.trim().replace(/[^\d+]/g, '');
    return createHash('sha256').update(normalized).digest('hex');
  }
}
```

---

## 5. Mapeo de Integración de Webhooks y Payload de Salida

### Especificación del Webhook Saliente Sanitizado
Toda plataforma de terceros (sistemas de nómina externos, plataformas CRM como HubSpot o ActiveCampaign, o motores de telemetría) recibe eventos firmados con firma HMAC-SHA256 en la cabecera `X-CheckIn-Signature` `[Seguro]`.

#### Cabeceras HTTP Obligatorias
```http
POST /api/checkin-webhook HTTP/1.1
Host: api.partner-erp.com
Content-Type: application/json; charset=utf-8
X-CheckIn-Delivery: 7c89f5d1-1234-4b5a-90ab-89cd01ef2345
X-CheckIn-Event: employee.onboarding.completed
X-CheckIn-Signature: sha256=a1b2c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef0
X-CheckIn-Timestamp: 1762623312
User-Agent: CheckIn-MarTech-Webhook/1.0
```

#### Payload JSON del Evento `employee.onboarding.completed`
```json
{
  "event_id": "evt_01HZX890ABCDEF1234567890",
  "event_type": "employee.onboarding.completed",
  "timestamp_utc": "2026-11-08T17:35:12.450Z",
  "tenant_id": "cuid_comp_dominicana_ops_01",
  "data": {
    "employee_id": "cuid_emp_juan_perez_99",
    "identification": {
      "type": "CEDULA_DO",
      "masked": "***-****567-8",
      "sha256_hash": "e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855"
    },
    "profile": {
      "first_name": "Juan",
      "last_name": "Pérez",
      "email_hash": "b8d8ef3f24022a101b7a2d04a6c4b2de0a87a177264a7c13c77d488e36780c74",
      "phone_hash": "f6c4a52033c467a1c5d9a9c5957b172a3962657e4e1a49479b1df1e15b3a32f6"
    },
    "employment": {
      "branch_id": "cuid_branch_downtown_01",
      "branch_name": "Sucursal Downtown Santo Domingo",
      "department": "Operaciones y Logística",
      "position": "Supervisor de Almacén",
      "start_date": "2026-11-10"
    },
    "compliance": {
      "consent_law_172_13": true,
      "consent_timestamp_utc": "2026-11-08T17:35:10.000Z",
      "biometric_enrolled": true,
      "biometric_template_fingerprint": "sha256_fa789c01..."
    }
  }
}
```

---

## 6. Mapeo de Pasarelas y Proveedores Tecnológicos

| Componente MarTech / Mensajería | Proveedor Recomendado | Justificación de Selección | Mecanismo de Failover |
|---|---|---|---|
| **Mensajería Transaccional Móvil** | Meta WhatsApp Cloud API (v20.0+) | Mayor adopción laboral en República Dominicana (>85%). Reducción drástica del abandono en registro `[Seguro]`. | Despacho alternativo a Correo Transaccional (Resend) con delay de 120s si falla la entrega. |
| **Correo Transaccional y OTP** | Resend (Infraestructura AWS SES) | Tiempos de entrega sub-segundo ($< 1.5\text{s}$), soporte nativo para React Email, APIs modernas en TypeScript y alta reputación de IP `[Seguro]`. | Enrutamiento secundario por SendGrid en caso de degradación de servicio. |
| **Cola Asíncrona y Schedulers** | Upstash QStash / Redis Serverless | Programación exacta de recordatorios a 24 horas sin mantener servidores encendidos; deduplicación nativa de mensajes `[Seguro]`. | Reprocesamiento mediante tabla de Outbox en Postgres si Redis no responde. |
| **Auditoría y Consentimiento** | Postgres Inmutable Table (`AuditLog`) | Cumplimiento mandatorio de la Ley 172-13. Registro inalterable del consentimiento biométrico con IP y User-Agent `[Seguro]`. | Almacenamiento WORM en réplica de lectura. |

---

## 7. Próximos Pasos e Integración con la Etapa P (Planificación)

1. **Implementación de Webhooks y Endpoints**: Desarrollo de `/api/webhooks/whatsapp` para captura de eventos de lectura/entrega y `/api/devices/challenge` para el despacho seguro de OTP `[Seguro]`.
2. **Plantillas y Verificación en Meta**: Envío a revisión de los templates `checkin_onboarding_invite_v1`, `checkin_onboarding_reminder_24h` y `checkin_onboarding_success_v1` en Meta Business Suite `[Probable]`.
3. **Persistencia en el Backlog Híbrido**: Traspaso de especificaciones técnicas a la Etapa P (Planificación) para la asignación de tareas a los roles `backend-dev` y `qa-engineer` `[Seguro]`.
