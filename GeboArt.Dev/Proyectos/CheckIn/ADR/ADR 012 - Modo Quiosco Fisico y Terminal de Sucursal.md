---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-08
---
# ADR 012 - Modo Quiosco Físico y Terminal de Sucursal

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Spec de referencia: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - modo-quiosco-dispositivo-empresa|Spec - Modo Quiosco y Marcaje Compartido en Dispositivo de Empresa]]  
Estado: Aprobado por el dueño (2026-11-08)  
Fecha: 2026-11-08  
Autor: Arquitecto de Software  

---

## 1. Contexto

### 1.1 Diagnóstico Técnico y Problemática de Negocio
El registro de asistencia exclusivo mediante teléfonos inteligentes personales (BYOD) en el mercado laboral dominicano presenta una brecha operativa severa: excluye a colaboradores de primera línea sin smartphone, agota paquetes de datos móviles prepago y suscita objeciones de privacidad sindical o laboral sobre la instalación de aplicaciones en dispositivos privados [Seguro].

Frente a esto, las micro, pequeñas y medianas empresas dominicanas recurren a la adquisición de relojes checadores biométricos tradicionales de hardware propietario (marcas como ZKTeco o BioStar, con modelos K20 o MB20-VL), cuyos costos oscilan entre RD$ 5,000 y RD$ 18,000 por terminal, sumados a costos de cableado estructurado, IP estáticas y software de sincronización legado en servidores locales [Seguro].

La presente decisión de arquitectura establece la infraestructura técnica para transformar cualquier dispositivo con pantalla táctil, navegador web moderno y cámara frontal (tablets Android económicas de bajo costo, iPads reutilizados, laptops corporativas o smartphones de sucursal) en una **Estación Terminal de Quiosco de Sucursal** de alta velocidad, eliminando al 100% la necesidad de hardware checador dedicado y resolviendo el marcaje colectivo en menos de 3.5 segundos por colaborador [Seguro].

### 1.2 Historias de Usuario Cubiertas

| Historia | Prioridad | Cobertura Técnica en este ADR |
|---|:---:|---|
| **H1** Activación y anclaje de estación de quiosco | **Must** | Handshake de activación en `/kiosk` con `companySlug` + `kioskSecret`; emisión de cookie criptográfica HttpOnly `checkin_kiosk_session` (90 días TTL) ligada a `(companyId, branchId)` [Seguro]. |
| **H2** Identificación por Código de Empleado + PIN | **Must** | Componente táctil de teclado numérico (pad accesible); validación hash scrypt en endpoint server-side desacoplado `POST /api/kiosk/punch` [Seguro]. |
| **H3** Captura obligatoria de selfie frontal antifraude | **Must** | Captura continua en canvas WebP en cliente; subida inmutable a bucket privado `selfies-punches` de Supabase Storage; comparación facial 1:1 contra plantilla de enrolamiento (`faceScore`) [Seguro]. |
| **H4** Reseteo y privacidad en fila de cambio de turno | **Must** | Temporizador determinista no cancelable de 3,000 ms (3 segundos) que purga memoria de estado reactivo y retorna al visor de espera neutral ("Listo para el siguiente colaborador") [Seguro]. |
| **H5** Trazabilidad y diferenciación BYOD vs KIOSK | **Must** | Registro mandatorio en BD con `Punch.source = "KIOSK"`, geolocalización fijada a las coordenadas de la sucursal anclada (`distanceM = 0`, `accuracyM = 0`) sin exigencia de geocerca en navegador cliente [Seguro]. |
| **H6** Identificación acelerada con credencial QR personal | **Should** | Lector continuo en streaming de video mediante `BarcodeDetector` API nativa / worker fallback; precarga instantánea de identidad del empleado para confirmación con un toque o PIN [Probable]. |
| **H7** Protección contra fuerza bruta en PIN | **Should** | Mecanismo de limitación de tasa (rate limiting) con ventana deslizante en memoria: bloqueo temporal de 60 segundos tras 3 intentos fallidos consecutivos por empleado en la terminal [Seguro]. |
| **H8** Telemetría de estado y conexión del quiosco | **Could** | Heartbeat pasivo durante la sesión y persistencia de última interacción para supervisión en panel administrativo [Probable]. |
| **H9** Exclusiones formales | **Won't** | Reconocimiento biométrico facial 1:N pasivo sin identificación previa; control de electroimanes/relevadores; integración con lectores de huella USB [Seguro]. |

---

## 2. Decisión

### 2.1 Resumen de la Solución Elegida
Se implementa una arquitectura desacoplada de estación de trabajo autónoma basada en cuatro pilares:

1. **Sesión Criptográfica de Terminal de Sucursal (`checkin_kiosk_session`)**:
   - Se crea un esquema de autenticación específico para terminales físicas totalmente aislado de las sesiones de usuarios humanos (`checkin_session`).
   - La terminal se ancla físicamente a una sucursal mediante el par `(Company.slug, Branch.kioskSecret)`.
   - Tras el handshake exitoso, el servidor emite una cookie segura `checkin_kiosk_session` con payload JWT firmado (HS256) que contiene `{ sub: "kiosk:<branchId>", role: "KIOSK", companyId, branchId }`.
   - **Principio de Mínimo Privilegio**: La sesión de quiosco carece de privilegios administrativos, no tiene acceso a nómina, reportes, datos de salarios ni listados globales de colaboradores. Únicamente tiene autorización para invocar `POST /api/kiosk/punch`, `GET /api/kiosk/session` y `POST /api/kiosk/deactivate`.

2. **Endpoint de Marcaje Colectivo de Alto Rendimiento (`POST /api/kiosk/punch`)**:
   - Recibe `employeeCode`, `pin`, `type` (`CLOCK_IN`, `CLOCK_OUT`, `BREAK_START`, `BREAK_END`) y la `selfie` en Base64/DataURL.
   - Ejecuta verificación de pertenencia del empleado a la empresa anclada en el token de quiosco (`companyId`).
   - Verifica el hash de PIN mediante algoritmo `scrypt` (`verifySecret`).
   - Sube la imagen a Supabase Storage privado (`selfies-punches`) bajo la ruta estándar `companies/{companyId}/employees/{employeeId}/{punchId}_{timestamp}.webp`.
   - Ejecuta inferencia biométrica 1:1 contra `faceTemplateEnc` del empleado mediante `FaceBiometricService` (ADR 011). Si la similitud es $< 0.80$, clasifica el marcaje con bandera `FACE_MISMATCH` y estado `PENDING` para auditoría, pero no interrumpe el flujo físico del colaborador.
   - Registra el marcaje con `source: "KIOSK"`, `branchId: kioskSession.branchId`, `latitude: branch.latitude`, `longitude: branch.longitude`, `distanceM: 0` y `accuracyM: 0`.

3. **Ciclo de Vida de UI y Prevención de Fuga de Información en Fila (`/kiosk`)**:
   - Arquitectura cliente de vista completa (Full Screen / Kiosk Viewport) de bajo consumo energético, optimizada para tablets económicas fijadas a la pared con soporte VESA.
   - Mantiene el stream de cámara frontal inicializado y montado en `<video>` para eliminar la latencia de encendido de la cámara web entre turnos de empleados (latencia $\le 50\text{ ms}$).
   - Teclado numérico táctil accesible con teclas de gran tamaño ($48 \times 48\text{ px}$ mínimo) con soporte de eventos táctiles y teclado físico USB/Bluetooth.
   - **Timer Determinista de Purga Reactiva**: Al confirmarse el marcaje, la UI proyecta un banner de éxito verde ("¡Bienvenido, Juan Pérez!", tipo y hora oficial de RD) con tono auditivo accesible y dispara un temporizador de exactamente 3,000 ms. Al vencer, borra todo el estado en memoria (`employeeCode = ""`, `pin = ""`, `selfie = null`, `error = null`) y regresa a la pantalla neutral de espera.
   - **Bloqueo contra Cierre Accidental**: Manejo de eventos `beforeunload`, prevención de navegación hacia atrás y diálogo protegido por contraseña de sucursal para desvincular el dispositivo (`POST /api/kiosk/deactivate`).

4. **Protección Anti-Fuerza Bruta en Memoria Server-Side**:
   - Limitador de tasa en memoria por ventana deslizante de 60 segundos indexado por `branchId:employeeCode`.
   - Al registrar 3 fallos consecutivos de PIN para un colaborador, se bloquean los intentos subsiguientes durante 60 segundos devolviendo HTTP 429 (`TOO_MANY_ATTEMPTS`).

### 2.2 Componentes Afectados y Archivos del Proyecto

```
src/
├── app/
│   ├── kiosk/
│   │   ├── page.tsx                          [CREAR] Server Component: inspecciona sesión de quiosco y renderiza terminal o activación
│   │   ├── terminal-view.tsx                 [CREAR] Client Component: UI de quiosco (visor cámara, pad numérico, botones de evento, timer 3s)
│   │   ├── activation-view.tsx               [CREAR] Client Component: Formulario de anclaje inicial (slug empresa + kioskSecret)
│   │   └── deactivation-modal.tsx            [CREAR] Modal de desvinculación protegido con kioskSecret
│   └── api/
│       └── kiosk/
│           ├── activate/
│           │   └── route.ts                  [CREAR] POST: handshake de vinculación y emisión de checkin_kiosk_session
│           ├── session/
│           │   └── route.ts                  [CREAR] GET: estado del quiosco y metadatos de sucursal
│           ├── punch/
│           │   └── route.ts                  [CREAR] POST: procesamiento atómico de marcaje, PIN, selfie y biometría
│           └── deactivate/
│               └── route.ts                  [CREAR] POST: revocación y borrado de cookie de quiosco
├── lib/
│   ├── auth/
│   │   ├── kiosk-session.ts                  [CREAR] Firma, lectura y validación de tokens checkin_kiosk_session
│   │   └── kiosk-rate-limit.ts               [CREAR] Control de fuerza bruta en memoria para PIN (3 intentos / 60s)
│   └── punch/
│       └── evaluate.ts                       [MODIFICAR] Compatibilidad explícita con origen KIOSK (distanceM = 0)
└── proxy.ts                                  [MODIFICAR] Exclusión de /kiosk y /api/kiosk de la redirección a /login
```

---

## 3. Alternativas Descartadas

### 3.1 Alternativa A: Aplicación Nativa para Tablets (Android APK / iOS) gestionada por MDM
- **Descripción**: Desarrollar una aplicación en Flutter o React Native empaquetada como APK/IPA nativo y distribuirla mediante herramientas de Mobile Device Management (MDM).
- **Motivo de Descarte**: Incrementa drásticamente la barrera de adopción para pymes dominicanas, requiere pagar cuentas de desarrollador en Apple/Google, configurar certificados y forzar a los administradores a instalar software fuera de la web. Next.js como PWA instalable con `display: fullscreen` en Chrome/Safari ofrece idéntico rendimiento táctil con costo de distribución cero [Seguro].

### 3.2 Alternativa B: Reconocimiento Facial Pasivo Continuo 1:N sin Identificación Previa
- **Descripción**: La cámara permanece encendida comparando constantemente los rostros de cualquier persona que pase frente al dispositivo contra toda la base de datos de colaboradores de la empresa.
- **Motivo de Descarte**: Viola la privacidad de empleados que no están marcando y genera un costo computacional insostenible para dispositivos de gama baja. Además, la búsqueda 1:N incrementa exponencialmente los falsos positivos y contradice la especificación aprobada por el dueño (H9 Won't) [Seguro].

### 3.3 Alternativa C: Reutilización de la Cookie de Usuario `checkin_session`
- **Descripción**: Hacer que el supervisor inicie sesión con su usuario en `/login` y marque una casilla "Modo Quiosco".
- **Motivo de Descarte**: Riesgo crítico de seguridad. Si el token de supervisor expira (12 horas), el quiosco deja de funcionar al día siguiente. Peor aún, si la sesión se expone en la tablet física compartida, cualquier colaborador malicioso podría acceder a endpoints administrativos o ver salarios de sus compañeros [Seguro].

---

## 4. Contratos de API y Estructura de Datos

### 4.1 Handshake de Activación: `POST /api/kiosk/activate`

- **Método y Ruta**: `POST /api/kiosk/activate`
- **Autenticación**: Pública (requiere secreto de sucursal `kioskSecret`).
- **Propósito**: Vincular la terminal física a una sucursal y emitir la cookie de larga duración `checkin_kiosk_session`.

#### Request Payload
```json
{
  "companySlug": "farmacia-central",
  "kioskSecret": "cm3r1a2b3000008l0abc12345"
}
```

#### Response (200 OK)
- **Cabecera `Set-Cookie`**: `checkin_kiosk_session=<JWT>; Path=/; Max-Age=7776000; HttpOnly; SameSite=Lax; Secure` (90 días).
```json
{
  "ok": true,
  "kiosk": {
    "companyId": "cuid_company_1",
    "companyName": "Farmacia Central S.R.L.",
    "branchId": "cuid_branch_piantini",
    "branchName": "Sucursal Piantini",
    "requireSelfie": true
  }
}
```

#### Errores
- `400 Bad Request`: Payload incompleto o campos malformados (`{ "error": "INVALID_INPUT" }`).
- `401 Unauthorized`: No existe sucursal con ese `kioskSecret` o la empresa indicada está inactiva (`{ "error": "INVALID_KIOSK_CREDENTIALS", "message": "Clave de activación de sucursal inválida" }`).

---

### 4.2 Marcaje en Quiosco: `POST /api/kiosk/punch`

- **Método y Ruta**: `POST /api/kiosk/punch`
- **Autenticación**: Obligatoria mediante cookie HttpOnly `checkin_kiosk_session`.
- **Propósito**: Registrar el evento de asistencia del colaborador validando PIN, procesando selfie y persistiendo auditoría con origen `KIOSK`.

#### Request Payload
```json
{
  "employeeCode": "1042",
  "pin": "4821",
  "type": "CLOCK_IN",
  "selfie": "data:image/webp;base64,UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASo...",
  "clientId": "550e8400-e29b-41d4-a716-446655440000"
}
```

#### Response (201 Created)
```json
{
  "ok": true,
  "punch": {
    "id": "uuid-punch-12345",
    "type": "CLOCK_IN",
    "status": "APPROVED",
    "occurredAt": "2026-11-08T12:00:15.000Z",
    "employeeName": "Juan Pérez",
    "source": "KIOSK",
    "branchName": "Sucursal Piantini",
    "faceScore": 0.94,
    "flags": []
  }
}
```

#### Errores
- `401 Unauthorized`: 
  - Sesión de quiosco ausente o manipulada (`{ "error": "KIOSK_UNAUTHORIZED" }`).
  - Código o PIN incorrecto (`{ "error": "INVALID_CREDENTIALS", "message": "Código o PIN incorrecto" }`).
- `403 Forbidden`:
  - Colaborador inactivo o dado de baja (`{ "error": "EMPLOYEE_INACTIVE" }`).
  - Falta consentimiento biométrico informado (`{ "error": "BIOMETRIC_CONSENT_REQUIRED", "message": "Debe autorizar el consentimiento biométrico conforme a la Ley 172-13" }`).
- `429 Too Many Requests`:
  - 3 intentos consecutivos fallidos de PIN para el colaborador (`{ "error": "TOO_MANY_ATTEMPTS", "message": "Demasiados intentos. Espera 60 segundos.", "retryAfter": 60 }`).

---

### 4.3 Consulta de Sesión de Quiosco: `GET /api/kiosk/session`

- **Método y Ruta**: `GET /api/kiosk/session`
- **Autenticación**: Cookie `checkin_kiosk_session`.
- **Response (200 OK)**:
```json
{
  "active": true,
  "company": {
    "id": "cuid_company_1",
    "name": "Farmacia Central S.R.L.",
    "slug": "farmacia-central",
    "logoUrl": null
  },
  "branch": {
    "id": "cuid_branch_piantini",
    "name": "Sucursal Piantini",
    "requireSelfie": true
  }
}
```
- **Response si no hay sesión (200 OK con active: false)**:
```json
{
  "active": false
}
```

---

### 4.4 Desactivación y Desvinculación de Terminal: `POST /api/kiosk/deactivate`

- **Método y Ruta**: `POST /api/kiosk/deactivate`
- **Autenticación**: Cookie `checkin_kiosk_session` + validación de `kioskSecret` en el body.
- **Request Payload**:
```json
{
  "kioskSecret": "cm3r1a2b3000008l0abc12345"
}
```
- **Response (200 OK)**: Borra la cookie `checkin_kiosk_session`.
```json
{
  "ok": true,
  "message": "Terminal de quiosco desvinculada exitosamente"
}
```

---

### 4.5 Modificaciones al Esquema de Base de Datos (`prisma/schema.prisma`)

El esquema actual ya cuenta con `Branch.kioskSecret`, `Punch.source` (`MOBILE`, `KIOSK`, `SUPERVISOR`) y soporte biométrico. Se agregan banderas de configuración granular no destructivas:

```prisma
// En model Company:
model Company {
  // ... campos existentes ...
  requireSelfieKiosk   Boolean      @default(true) // exigencia de selfie en terminales físicas
}

// En model Branch:
model Branch {
  // ... campos existentes ...
  requireSelfieKiosk   Boolean      @default(true) // exigencia de selfie en quiosco de sucursal
}
```

---

## 5. Seguridad y Gobernanza

### 5.1 Aislamiento de Privilegios y Zero-Trust
- La cookie `checkin_kiosk_session` opera bajo una clave secreta independiente o con rol estricto `"KIOSK"`.
- Los helpers del servidor (`requireRole`, `requireManager`) abortan y redirigen ante cualquier intento de un token `"KIOSK"` de invocar Server Actions o acceder a rutas de administración (`/admin/*`) o del portal personal (`/marcar/*`).
- El endpoint `/api/kiosk/punch` es el **único** punto de marcaje habilitado para la sesión de quiosco.

### 5.2 Protección contra Ataques de Fuerza Bruta (H7)
- Dado que los PINs numéricos de empleados constan de 4 a 6 dígitos, existe el riesgo de que una persona intente adivinar combinaciones en la pantalla desatendida.
- Se implementa el limitador `kioskRateLimiter`:
  - Rastrea en memoria los intentos fallidos por clave compuesta `branchId:employeeCode`.
  - Umbral: 3 fallos consecutivos dentro de una ventana de 60 segundos.
  - Sanción: Retorno de HTTP 429 bloqueando la interacción para ese código específico durante 60 segundos.
  - Registro de auditoría: Se emite un registro en `AuditLog` o log estructurado indicando intento de fuerza bruta con timestamp y sucursal.

### 5.3 Privacidad Visual de Colaboradores en Fila (H4)
- En horas pico (cambios de turno), colaboradores hacen fila frente a la terminal.
- El timer determinista de 3,000 ms garantiza que la pantalla vuelva al estado neutral de forma automática, evitando que el siguiente colaborador visualice el nombre, código o estado de asistencia del anterior.
- Los campos de PIN se ocultan con máscaras de seguridad estándar (`type="password"` visual o viñetas tipo `••••`).

---

## 6. Plan de Implementación y Asignación de Roles

```mermaid
flowchart TD
    A["Fase 1: Capa de Autenticación y Token Kiosk"] --> B["Fase 2: Endpoint API /api/kiosk/punch"]
    B --> C["Fase 3: Pantalla y Componentes UI /kiosk"]
    C --> D["Fase 4: Certificación QA y Tests"]
    
    style A fill:#e1f5fe,stroke:#0288d1
    style B fill:#e8f5e9,stroke:#388e3c
    style C fill:#fff3e0,stroke:#f57c00
    style D fill:#f3e5f5,stroke:#7b1fa2
```

### 6.1 Backend & Infraestructura (`backend-dev`)
1. **Modelado y Migración Aditiva**:
   - Agregar `requireSelfieKiosk` en `Company` y `Branch` en `prisma/schema.prisma`.
   - Ejecutar `npx prisma generate` y validar tipos generados [Seguro].
2. **Módulo de Sesión de Quiosco (`src/lib/auth/kiosk-session.ts`)**:
   - Implementar `signKioskSession`, `readKioskSession`, `createKioskSession`, `destroyKioskSession` y `getKioskSession`.
   - Definir `KIOSK_SESSION_COOKIE = "checkin_kiosk_session"` con tiempo de expiración de 90 días.
3. **Módulo de Limitación de Fuerza Bruta (`src/lib/auth/kiosk-rate-limit.ts`)**:
   - Implementar control en memoria por ventana deslizante de 60 segundos con límite de 3 intentos fallidos por `branchId:employeeCode`.
4. **Endpoints de API de Quiosco**:
   - `src/app/api/kiosk/activate/route.ts`: Handshake de activación con `companySlug` y `kioskSecret`.
   - `src/app/api/kiosk/session/route.ts`: Verificación de sesión de quiosco y retorno de datos de sucursal.
   - `src/app/api/kiosk/punch/route.ts`: Validación de código y PIN, procesamiento y subida de selfie a Supabase Storage, cálculo de biometría facial 1:1, fijación de coordenadas de sucursal (`distanceM = 0`) y creación de `Punch` con `source = KIOSK`.
   - `src/app/api/kiosk/deactivate/route.ts`: Validación de `kioskSecret` y eliminación de la cookie de quiosco.
5. **Ajuste en `src/proxy.ts`**:
   - Garantizar que `/kiosk` y `/api/kiosk` queden excluidas de la redirección a `/login`.

### 6.2 Frontend & Experiencia de Usuario (`frontend-dev`)
1. **Ruta y Contenedor Principal (`src/app/kiosk/page.tsx`)**:
   - Server Component que valida `getKioskSession()`. Si existe, renderiza `KioskTerminalView`; si no, renderiza `KioskActivationView`.
2. **Formulario de Activación (`src/app/kiosk/activation-view.tsx`)**:
   - Interfaz minimalista para ingresar slug de empresa y `kioskSecret`. Feedback claro de validación y transición fluida al modo terminal.
3. **Terminal de Quiosco (`src/app/kiosk/terminal-view.tsx`)**:
   - **Visor de Cámara Frontal Persistente**: Elemento `<video>` optimizado con dimensiones contenidas, espejo horizontal (`scaleX(-1)`) y captura continua sobre canvas oculto para envío en Base64.
   - **Teclado Numérico Táctil (Pad)**: Botones numéricos de $0$ a $9$, tecla de borrado ("Borrar") y selector de evento ("Entrada" / "Salida" / "Almuerzo").
   - **Escaneo de Credencial QR Personal (H6)**: Integración reactiva de detección de QR vía cámara para precargar código de empleado automáticamente.
   - **Manejo del Timer de 3 Segundos (H4)**: Estado de confirmación con animación verde accesible, sonido discreto de éxito y reseteo determinista tras exactamente 3,000 ms.
   - **Modal de Desvinculación de Terminal**: Menú discreto o botón de configuración en esquina superior derecha protegido por `kioskSecret` para impedir que colaboradores cierren la estación de trabajo.
   - **Diseño Mobile-First y Accesibilidad**: Cumplimiento WCAG 2.1 AA (contrastes $\ge 4.5:1$, soporte touch target mínimo $48 \times 48\text{ px}$).

### 6.3 Aseguramiento de Calidad y Pruebas (`qa-engineer`)
1. **Pruebas Unitarias de Backend**:
   - Tests de firma y validación de `kiosk-session` (tokens válidos, expirados, manipulados).
   - Tests de `kiosk-rate-limit`: verificar bloqueo tras 3 intentos erróneos y desbloqueo tras 60 segundos.
   - Tests de integración de `POST /api/kiosk/punch`:
     - Marcaje exitoso con `source: "KIOSK"`, `distanceM = 0` y `status = "APPROVED"`.
     - Rechazo por PIN incorrecto y verificación de no afectación a otros empleados.
     - Marcaje con score facial $< 0.80$ y verificación de bandera `FACE_MISMATCH` con status `PENDING`.
2. **Pruebas de Componentes Frontend y Temporizador**:
   - Verificación de la purga de memoria en `terminal-view` exactamente a los 3,000 ms usando `vi.useFakeTimers()`.
   - Comprobación de que no queden datos sensibles en inputs ni en el árbol del DOM tras el reseteo.
3. **Prueba End-to-End de Flujo de Sucursal**:
   - Flujo completo: Activación con secreto de sucursal $\rightarrow$ Marcaje de colaborador $\rightarrow$ Confirmación en pantalla $\rightarrow$ Retorno a espera $\rightarrow$ Verificación de registro en base de datos con `Punch.source = "KIOSK"`.

---

## 7. Riesgos y Consecuencias

### 7.1 Impactos Positivos
- **Erradicación de Costos de Hardware Propietario**: Cualquier tablet o dispositivo con navegador web opera como checador biométrico empresarial sin inversiones de capital inicial [Seguro].
- **Cero Buddy-Punching en Punto Fijo**: La selfie obligatoria combinada con el anclaje físico a la sucursal imposibilita que un colaborador marque por otro sin dejar evidencia fotográfica inmutable [Seguro].
- **Inclusión Total de la Nómina**: Resuelve el 100% de los casos de empleados sin smartphone o con resistencia al uso de sus planes de datos personales [Seguro].
- **Agilidad Operativa**: Tiempos de marcaje $\le 3.5$ segundos por empleado, eliminando aglomeraciones y cuellos de botella en el cambio de turno [Probable].

### 7.2 Riesgos Técnicos y Mitigaciones
- **Riesgo 1: Pérdida de Conexión a Internet en la Sucursal**:
  - *Impacto*: El quiosco no puede alcanzar el servidor de Supabase/Next.js para procesar el marcaje en tiempo real.
  - *Mitigación*: Implementación de almacenamiento temporal en cola local segura (IndexedDB) con sincronización automática diferida (`deferred: true`) al reanudarse la conectividad, aplicando la regla de tolerancia de reloj ya validada en el dominio [Probable].
- **Riesgo 2: Manipulación Física o Cierre Accidental del Navegador en la Tablet**:
  - *Impacto*: Un colaborador o cliente de la tienda cierra la pestaña de `/kiosk`.
  - *Mitigación*: Modo PWA instalado ("Añadir a pantalla de inicio") o configuración de Modo Quiosco/App Pinning nativo de Android/iPadOS (Guided Access), impidiendo salir de la vista de CheckIn sin clave maestra del dispositivo [Seguro].
- **Riesgo 3: Desgaste de Batería o Suspensión de Pantalla**:
  - *Impacto*: La tablet se apaga o la pantalla se bloquea por inactividad.
  - *Mitigación*: Uso de la API estándar del navegador `navigator.wakeLock.request("screen")` para mantener la pantalla permanentemente encendida mientras la estación de quiosco esté activa [Probable].

---

ADR aprobado por el dueño para ejecución técnica.
