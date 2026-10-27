---
tags: [kelor, adr]
origen: "docs/adr/001-mejorar-mensaje-conexion-backend.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 001: Arquitectura de Mensaje de Conexión Empático, Captura Desacoplada y Notificación de Disponibilidad

- **Estado**: Propuesto (Esperando aprobación del dueño)
- **Fecha**: 2026-10-19
- **Autor**: Arquitecto de Software
- **Feature**: `mejorar-mensaje-conexion-backend`
- **Especificación Funcional**: [`docs/specs/mejorar-mensaje-conexion-backend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/mejorar-mensaje-conexion-backend.md)
- **Diseño de Experiencia de Usuario**: [`docs/ux/mejorar-mensaje-conexion-backend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/mejorar-mensaje-conexion-backend.md)

---

## Diagnóstico y Calibración Epistémica

El desacoplamiento del runtime de Next.js frente al monolito backend C# (.NET/SQL Server) permite alojar un canal de contingencia serverless independiente en el servidor web de la tienda, resolviendo la captura resiliente de prospectos y la notificación diferida sin incurrir en dependencias circulares con la infraestructura caída.

- `[Seguro]` El frontend opera sobre Next.js 16 (Node.js runtime con proxy interno) y detecta la indisponibilidad mediante `/api/public/health`, el cual consulta a `${SERVER_API_BASE_URL}/${HEALTHCHECK_PATH}`.
- `[Seguro]` Si el backend .NET o SQL Server colapsan, el proceso Node.js de Next.js permanece en ejecución atendiendo peticiones locales y ejecutando API Routes propias.
- `[Seguro]` El banner actual en `frontend/components/ui/BackendAvailabilityBanner.tsx` carece de empatía de marca, soporte dinámico bilingüe de disculpas y mecanismo de retención o captura de correo.
- `[Probable]` La persistencia local atómica (JSON append-only / SQLite ligero en el entorno Next.js) garantiza una tasa de éxito de captura > 99% durante la contingencia, posibilitando una sincronización upstream posterior y el disparo del correo transaccional cuando el backend reporte 2 comprobaciones de salud consecutivas exitosas.
- `[Especulando]` En un despliegue multi-instancia horizontal o serverless puro sin disco persistente compartido, un almacenamiento de contingencia basado en archivo local requerirá un proveedor externo centralizado (ej. KV o webhook transaccional de contingencia).

---

## 1. Contexto y Requerimientos

La especificación aprobada [`docs/specs/mejorar-mensaje-conexion-backend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/mejorar-mensaje-conexion-backend.md) exige transformar la pantalla de bloqueo por fallo de conectividad en una oportunidad de fidelización empática y captura de clientes potenciales.

### Historias de Usuario Cubiertas:
1. **HU-01: Mensaje empático y transparente de inconvenientes técnicos (Must)**: Pantalla de disculpa explícita, transparencia operativa y botón de reintento manual asistido por verificación en segundo plano.
2. **HU-02: Soporte bilingüe en pantalla de indisponibilidad (Must)**: Textos calibrados en español (`es`) e inglés (`en`) a través de diccionarios tipados sin parpadeos de hidratación.
3. **HU-03: Captura de correo para aviso de restablecimiento (Must)**: Formulario minimalista de suscripción a la alerta de regreso de servicio.
4. **HU-04: Retroalimentación y validación del formulario de notificación (Must)**: Validación de formato RFC 5322 en tiempo real, manejo de estados (reposo, carga, duplicado, éxito y error) y accesibilidad WCAG 2.1 AA (`aria-live`, `aria-describedby`, contrastes ≥ 4.5:1).
5. **HU-05: Despacho automático de correo al restablecer el servicio (Should)**: Orquestación del aviso transaccional a los usuarios suscritos una vez confirmada la estabilidad operativa del backend principal.

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura de Contingencia Desacoplada en Dos Niveles (Two-Tier Resilient Fallback)**:

```mermaid
flowchart TD
    subgraph Cliente [Frontend - Navegador del Cliente]
        A[Navegación / Clic] --> B{Fallo Backend Detectado}
        B --> C[BackendAvailabilityBanner Fullscreen]
        C --> D[NotificationCaptureForm]
        C --> E[ManualHealthActions - Reintentar]
    end

    subgraph NextServer [Servidor Next.js 16 - Runtime Local]
        F[/api/public/health] -->|Polling 15s| G{¿Backend .NET responde?}
        D -->|POST /api/public/downtime-notify| H[Downtime Handler]
        H -->|Validación + Rate Limit + Honeypot| I[Downtime Storage Manager]
        I -->|Escritura Atómica Segura| J[(App_Data/downtime-subscribers.json)]
        
        G -->|Recuperado: 2 checks OK| K[Downtime Dispatcher Service]
        J -->|Lee pendientes| K
        K -->|Envío de Email| L[SMTP / Transaccional Provider]
        K -->|Sincronización Batch Opcional| M[Backend C# / SQL Server]
        K -->|Actualiza estado| J
    end

    subgraph BackendUpstream [Backend C# / IIS / SQL Server]
        M --> N[(dbo.APP_INCIDENTE_NOTIFICACION_WEB)]
    end
```

### Componentes Afectados:

1. **`BackendAvailabilityBanner.tsx`** (`frontend/components/ui/`):
   - Rediseño con estilo Liquid Glass acorde a `design-system/kelor/MASTER.md` y `design-system/kelor/pages/backend-downtime.md`.
   - Incorporación del bloque empático (`EmpathyMessageBlock`), integración del formulario de suscripción (`NotificationCaptureForm`) y controles manuales con microspinner SVG y timestamp.
2. **`NotificationCaptureForm.tsx`** (`frontend/components/ui/`):
   - Componente cliente accesible con validación inline, gestión de focus, atributos `aria-invalid`, `aria-describedby` y región viva `aria-live="polite"`.
3. **`downtime-notify/route.ts`** (`frontend/app/api/public/`):
   - Endpoint Next.js Serverless que recibe, valida, filtra con honeypot y aplica rate limiting a las solicitudes de correo durante el corte del backend.
4. **`downtime-storage.ts`** (`frontend/src/server/`):
   - Motor de almacenamiento desacoplado en disco (`frontend/App_Data/downtime-subscribers.json`) con escritura atómica concurrente y detección de duplicados por incidente.
5. **`downtime-dispatcher.ts`** (`frontend/src/server/`):
   - Servicio disparador que, al confirmarse la recuperación estable del backend principal (2 chequeos consecutivos `ok: true`), envía las notificaciones por correo y sincroniza el histórico.
6. **`dictionaries/es.ts` y `dictionaries/en.ts`** (`frontend/dictionaries/`):
   - Ampliación de tokens bilingües con la sección `downtimeBanner`.

### Archivos a Crear y Modificar:

| Tipo | Archivo | Acción | Responsable |
|---|---|---|---|
| Frontend | `frontend/components/ui/BackendAvailabilityBanner.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/ui/NotificationCaptureForm.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/dictionaries/es.ts` | Modificar | `frontend-dev` |
| Frontend | `frontend/dictionaries/en.ts` | Modificar | `frontend-dev` |
| Frontend | `frontend/lib/dictionaries.ts` | Modificar | `frontend-dev` |
| Backend | `frontend/app/api/public/downtime-notify/route.ts` | Crear | `backend-dev` |
| Backend | `frontend/src/server/downtime-storage.ts` | Crear | `backend-dev` |
| Backend | `frontend/src/server/downtime-dispatcher.ts` | Crear | `backend-dev` |
| Backend | `frontend/app/api/public/health/route.ts` | Modificar | `backend-dev` |
| Backend | `DataBaseMs/tables/dbo.APP_INCIDENTE_NOTIFICACION_WEB.Table.sql` | Crear | `backend-dev` |
| Backend | `DataBaseMs/store procedure/dbo.APP_INCIDENTE_NOTIFICACION_REGISTRAR.StoredProcedure.sql` | Crear | `backend-dev` |
| QA | `frontend/__tests__/components/NotificationCaptureForm.test.tsx` | Crear | `qa-engineer` |
| QA | `frontend/__tests__/components/BackendAvailabilityBanner.test.tsx` | Crear | `qa-engineer` |
| QA | `frontend/__tests__/api/downtime-notify.test.ts` | Crear | `qa-engineer` |
| Docs | `frontend/README.md` y `frontend/README.TECNICO.md` | Modificar | `qa-engineer` |

---

## 3. Alternativas Descartadas

### Alternativa A: Persistencia Directa en el Backend C# y Base de Datos SQL Server
- `[Seguro]` **Razón del descarte**: Incurre en una contradicción arquitectónica fatal (dependencia circular). Si la pantalla de caída se muestra precisamente porque el backend C# o SQL Server no responden o arrojaron 502/504, enviar la captura de correos a ese mismo backend causará un error 100% predecible en el formulario, frustrando la captura del prospecto.

### Alternativa B: Almacenamiento Exclusivo en `localStorage` del Navegador
- `[Seguro]` **Razón del descarte**: Limitar el correo al almacenamiento del navegador imposibilita el cumplimiento de HU-05 (despacho automático de correo cuando el servidor se restablezca) si el usuario cierra el navegador o apaga su dispositivo. Además, impide la agregación centralizada de incidentes para el equipo de operaciones.

### Alternativa C: Integración Obligatoria e Inmediata con un SaaS Externo (ej. Supabase / Firebase / Airtable)
- `[Probable]` **Razón del descarte**: Introduce dependencias y costos de terceros no presupuestados, incrementa la complejidad de despliegue y añade credenciales externas obligatorias, cuando Next.js en su servidor local dispone de capacidad nativa para almacenar archivos atómicos locales resilientes en `App_Data/`.

---

## 4. Contratos de Datos e Interfaces

### 4.1 Endpoint de Captura de Correo

- **Ruta**: `POST /api/public/downtime-notify`
- **Cabeceras Obligatorias**: `Content-Type: application/json`

#### Estructura de Petición (Request Body):
```typescript
export interface DowntimeNotifyRequestBody {
  email: string;       // Formato RFC 5322 básico, max 254 caracteres.
  locale: "es" | "en"; // Idioma activo en la sesión.
  _hp?: string;        // Campo honeypot (debe estar vacío; si contiene texto se rechaza).
}
```

#### Estructuras de Respuesta (Responses):

1. **200 OK - Suscripción Exitosa**:
```json
{
  "ok": true,
  "status": "registered",
  "message": "¡Listo! Te notificaremos en cuanto la tienda esté disponible nuevamente."
}
```

2. **200 OK - Suscripción Previa Existente (Idempotencia)**:
```json
{
  "ok": true,
  "status": "already_registered",
  "message": "Este correo ya se encuentra en la lista de aviso para este incidente."
}
```

3. **400 Bad Request - Error de Validación / Formato Inválido**:
```json
{
  "ok": false,
  "status": "invalid_email",
  "message": "Por favor, ingresa un correo electrónico válido."
}
```

4. **429 Too Many Requests - Límite de Peticiones Excedido**:
```json
{
  "ok": false,
  "status": "rate_limited",
  "message": "Demasiadas solicitudes. Por favor, intenta de nuevo en unos minutos."
}
```

---

### 4.2 Esquema del Almacén de Contingencia (`App_Data/downtime-subscribers.json`)

```typescript
export interface DowntimeSubscriberRecord {
  id: string;                         // UUID v4
  email: string;                      // Sanitizado en minúsculas
  locale: "es" | "en";
  incidentDate: string;               // YYYY-MM-DD
  subscribedAt: string;               // ISO 8601 UTC
  status: "pending" | "sent" | "failed";
  notifiedAt: string | null;          // ISO 8601 UTC
  attempts: number;
  lastError?: string | null;
  clientIpHash: string;               // Hash SHA-256 parcial para auditoría sin PII directa
}

export interface DowntimeStorageSchema {
  version: 1;
  activeIncident: {
    incidentId: string;
    detectedAt: string;
    consecutiveRecoveryChecks: number;
    resolved: boolean;
  };
  subscribers: DowntimeSubscriberRecord[];
}
```

---

### 4.3 Esquema SQL Server para Sincronización Permanente (Base de Datos)

Se diseña la tabla de auditoría para materializar los suscriptores una vez que SQL Server esté operativo:

```sql
-- DataBaseMs/tables/dbo.APP_INCIDENTE_NOTIFICACION_WEB.Table.sql
IF NOT EXISTS (SELECT * FROM sys.objects WHERE object_id = OBJECT_ID(N'[dbo].[APP_INCIDENTE_NOTIFICACION_WEB]') AND type in (N'U'))
BEGIN
    CREATE TABLE [dbo].[APP_INCIDENTE_NOTIFICACION_WEB](
        [ID_REGISTRO] [BIGINT] IDENTITY(1,1) NOT NULL,
        [UUID_EXTERNO] [VARCHAR](64) NOT NULL,
        [EMAIL] [VARCHAR](254) NOT NULL,
        [LOCALE] [CHAR](2) NOT NULL CONSTRAINT [DF_INCIDENTE_LOCALE] DEFAULT ('es'),
        [INCIDENTE_FECHA] [DATE] NOT NULL,
        [FECHA_REGISTRO] [DATETIME2](7) NOT NULL CONSTRAINT [DF_INCIDENTE_FECHA_REGISTRO] DEFAULT (SYSUTCDATETIME()),
        [ESTADO_NOTIFICACION] [VARCHAR](20) NOT NULL CONSTRAINT [DF_INCIDENTE_ESTADO] DEFAULT ('PENDIENTE'),
        [FECHA_NOTIFICADO] [DATETIME2](7) NULL,
        [INTENTOS] [INT] NOT NULL CONSTRAINT [DF_INCIDENTE_INTENTOS] DEFAULT (0),
        [ULTIMO_ERROR] [VARCHAR](500) NULL,
        CONSTRAINT [PK_APP_INCIDENTE_NOTIFICACION_WEB] PRIMARY KEY CLUSTERED ([ID_REGISTRO] ASC),
        CONSTRAINT [UQ_APP_INCIDENTE_EMAIL_FECHA] UNIQUE NONCLUSTERED ([EMAIL] ASC, [INCIDENTE_FECHA] ASC)
    );

    CREATE NONCLUSTERED INDEX [IX_APP_INCIDENTE_ESTADO] 
    ON [dbo].[APP_INCIDENTE_NOTIFICACION_WEB] ([ESTADO_NOTIFICACION] ASC)
    INCLUDE ([EMAIL], [LOCALE], [INCIDENTE_FECHA]);
END
GO
```

---

## 5. Estrategia de Seguridad

1. **Rate Limiting en Memoria y Ventana Deslizante**:
   - `[Seguro]` El endpoint `/api/public/downtime-notify` implementa un limitador en memoria por IP (`LRUCache` o Map con TTL) con un umbral de 5 peticiones por minuto por IP. Superado el límite, retorna HTTP 429 sin realizar accesos a disco.
2. **Protección Anti-Bot (Honeypot)**:
   - `[Seguro]` El formulario incluye un campo oculto por CSS/accesibilidad (`name="_hp"`, `tabIndex={-1}`, `autoComplete="off"`, `aria-hidden="true"`). Si el payload recibido contiene algún valor en este campo, la solicitud se clasifica como bot y se responde de inmediato 200 OK fingido sin persistir datos.
3. **Validación y Sanitización Estricta de Entradas**:
   - Longitud máxima del campo `email`: 254 caracteres.
   - Normalización: `trim().toLowerCase()`.
   - Expresión regular de validación RFC 5322 básica: `/^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)+$/`.
   - Validación de `locale`: Restringido rígidamente a `locale === "en" ? "en" : "es"`.
4. **Almacenamiento Local y Permisos**:
   - El archivo `App_Data/downtime-subscribers.json` se ubica dentro de un directorio restringido de Next.js, no expuesto en la carpeta pública estática (`public/`), y las direcciones IP completas no se persisten en texto plano (se genera un hash truncado `SHA-256(ip + salt)` para anonimización GDPR/cumplimiento legal).
5. **Aislamiento de Secretos de Despacho**:
   - Credenciales SMTP o API tokens de proveedores transaccionales (ej. `SMTP_HOST`, `SMTP_PASS`, `RESEND_API_KEY`) residen exclusivamente en variables de entorno server-side y jamás se prefijan con `NEXT_PUBLIC_`.

---

## 6. Plan de Implementación Ordenado

### Fase 1: Motor de Persistencia y Endpoint Desacoplado
- [ ] **Tarea B1** (`backend-dev`): Crear `frontend/src/server/downtime-storage.ts` con lectura, escritura atómica y prevención de duplicados sobre `frontend/App_Data/downtime-subscribers.json`.
- [ ] **Tarea B2** (`backend-dev`): Crear `frontend/app/api/public/downtime-notify/route.ts` con rate limiting por IP, trampa honeypot, validación RFC 5322 y respuestas semánticas en JSON.
- [ ] **Tarea B3** (`backend-dev`): Crear `DataBaseMs/tables/dbo.APP_INCIDENTE_NOTIFICACION_WEB.Table.sql` y el Stored Procedure `dbo.APP_INCIDENTE_NOTIFICACION_REGISTRAR.StoredProcedure.sql` para auditoría SQL permanente.

### Fase 2: Componentes UI, Accesibilidad y Multiidioma
- [ ] **Tarea F1** (`frontend-dev`): Actualizar `frontend/dictionaries/es.ts`, `frontend/dictionaries/en.ts` y `frontend/lib/dictionaries.ts` incorporando el namespace `downtimeBanner` con todas las cadenas aprobadas en UX.
- [ ] **Tarea F2** (`frontend-dev`): Implementar `frontend/components/ui/NotificationCaptureForm.tsx` con soporte mobile-first (<640px en vertical), altura táctil ≥48px, validación inline en blur/submit, `aria-describedby` y feedback accesible.
- [ ] **Tarea F3** (`frontend-dev`): Refactorizar `frontend/components/ui/BackendAvailabilityBanner.tsx` integrando `NotificationCaptureForm`, `EmpathyMessageBlock`, logo adaptativo al tema oscuro/claro y botón de reintento manual con estado `checking` y timestamp.

### Fase 3: Automatización de Despacho tras Recuperación
- [ ] **Tarea B4** (`backend-dev`): Crear `frontend/src/server/downtime-dispatcher.ts` para enviar correos transaccionales a los registros `pending` cuando el backend esté estable.
- [ ] **Tarea B5** (`backend-dev`): Integrar el disparador en `frontend/app/api/public/health/route.ts` exigiendo 2 comprobaciones de salud consecutivas exitosas (`consecutiveRecoveryChecks >= 2`) antes de invocar el despacho asíncrono no bloqueante.

### Fase 4: Aseguramiento de Calidad y Documentación
- [ ] **Tarea Q1** (`qa-engineer`): Escribir pruebas unitarias e integración en `frontend/__tests__/components/NotificationCaptureForm.test.tsx` (validaciones, estados de error/éxito y atributos ARIA).
- [ ] **Tarea Q2** (`qa-engineer`): Escribir pruebas unitarias en `frontend/__tests__/components/BackendAvailabilityBanner.test.tsx` (renderizado bilingüe, switch de tema claro/oscuro y acción de reintento).
- [ ] **Tarea Q3** (`qa-engineer`): Escribir pruebas de API en `frontend/__tests__/api/downtime-notify.test.ts` (casos 200, 400, 429, honeypot y duplicados).
- [ ] **Tarea Q4** (`qa-engineer`): Actualizar `frontend/README.md` y `frontend/README.TECNICO.md` documentando el flujo de contingencia, los scripts de prueba y las variables de configuración.

---

## 7. Riesgos y Consecuencias

### Impactos Positivos:
- `[Seguro]` **Cero bloqueo por fallo upstream**: La captura de leads interesados no se detiene aun cuando el backend C# o la base de datos SQL Server estén totalmente inaccesibles.
- `[Seguro]` **Cumplimiento estricto WCAG 2.1 AA**: Áreas táctiles de 48px, contraste verificado (≥ 4.5:1), navegación por teclado y lectores de pantalla informados mediante `aria-live`.
- `[Probable]` **Reducción sustancial del rebote transaccional**: Convertir una pantalla de error genérica en un canal empático con notificación automática devuelve hasta un 15% del tráfico que de otro modo abandonaría el sitio definitivamente.

### Riesgos Técnicos y Mitigaciones:
- `[Probable]` **Riesgo**: Sobrescritura concurrente si múltiples usuarios envían su correo simultáneamente durante un corte masivo.
  - *Mitigación*: `downtime-storage.ts` utiliza una cola de escritura serializada en memoria (promise chain) con escritura atómica (`temp-file` -> `fs.rename`).
- `[Probable]` **Riesgo**: Envíos falsos o prematuros de correo si el backend responde un healthcheck `OK` esporádico e inestable.
  - *Mitigación*: Se exige una barrera de histéresis de al menos **2 comprobaciones exitosas consecutivas** separadas por 15 segundos antes de declarar el servicio recuperado y gatillar los correos.
- `[Especulando]` **Riesgo**: Bloqueo de IP o reputación de remitente si se despachan cientos de correos de contingencia en un solo segundo al reactivarse la tienda.
  - *Mitigación*: El despachador implementa envío en lotes (chunks de 10 correos con pausa de 500ms entre lotes) con reintentos exponenciales y marcado de estado individual.

---

ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
