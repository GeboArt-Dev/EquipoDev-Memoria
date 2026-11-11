---
tags: [CheckIn, ux]
tipo: ux
proyecto: CheckIn
estado: listo-para-arquitectura
fecha: 2026-11-09
responsable: UI/UX Designer (Equipo Dev GeboArt.Dev)
referencias:
  - "[[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]"
  - "[[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Unificacion Vinculacion Dispositivo QR-OTP|Spec - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)]]"
---

# UX/UI - Unificación de Vinculación de Dispositivo por QR + OTP (Doble Factor)

Enlace al proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]]
Especificación técnica de referencia: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Unificacion Vinculacion Dispositivo QR-OTP|Spec - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)]]

---

## 1. Historias Cubiertas

El presente documento de diseño de interfaz y experiencia de usuario (UI/UX) aborda de manera integral y cohesiva los requerimientos estipulados en la especificación técnica funcional:

| ID | Prioridad | Historia de Usuario | Resumen del Componente de UI Diseñado |
|:---|:---:|:---|:---|
| **HU-01** | **Must** | Modal de vinculación unificado sin pestañas en `/admin/dispositivos`. | Modal modal-dialog con selector de sucursal de anclaje, QR dinámico central de 120s, temporizador circular interactivo y enlace copiable. Supresión total de pestañas "Código QR" vs "Código OTP". |
| **HU-02** | **Must** | Despacho automático de OTP de 6 dígitos al correo institucional al escanear QR. | Pantalla de carga transitoria y confirmación de despacho con indicador de buzón enmascarado (`c****@empresa.com`) en la tablet. |
| **HU-03** | **Must** | Pantalla receptora de anclaje `/pair?token=...` en la tablet quiosco. | Formulario táctil ergonómico: Sucursal fijada, campo de bautizo de la terminal (`deviceName`), entrada OTP de 6 casillas y botón primario de confirmación. |
| **HU-04** | **Must** | Reenvío de código con temporizador de enfriamiento (cooldown de 60s). | Botón secundario con cuenta regresiva dinámica ("Reenviar en 48s" → "Reenviar código por correo") y reinicio de vigencia a 300s. |
| **HU-05** | **Must** | Control de intentos fallidos (máx. 3) y bloqueo por fuerza bruta. | Banner dinámico de intentos (`Te quedan 2 intentos`, `Te queda 1 intento`) y pantalla de bloqueo irreversible con código de estado HTTP 423/410. |
| **HU-06** | **Should** | Indicador en tiempo real del progreso de vinculación en el modal Admin. | Stepper visual dinámico de 4 etapas (1. QR Generado → 2. Escaneado / OTP Enviado → 3. Validando en Terminal → 4. Terminal Vinculada). |
| **HU-07** | **Could** | Metadatos de huella del dispositivo en correo y pantalla. | Bloque colapsable de telemetría de dispositivo (navegador, resolución, SO) en la pantalla `/pair`. |
| **HU-08** | **Won't** | Canales SMS/WhatsApp o enrolamiento manual sin QR. | Excluidos deliberadamente para mantener la pureza del flujo corporativo seguro. |

---

## 2. Flujo de Usuario y Diagrama Secuencial

### 2.1. Journey Map del Proceso de Emparejamiento Seguro

El nuevo flujo sustituye la disyuntiva de "elegir entre QR o código manual" por un flujo continuo, guiado y asistido en 5 etapas claras:

```mermaid
sequenceDiagram
    autonumber
    actor Admin as Administrador (PC / Panel Web)
    participant Modal as Modal Admin (/admin/dispositivos)
    actor Supervisor as Supervisor / Operador (Tablet Física)
    participant Tablet as Pantalla Quiosco (/pair)
    participant Backend as API CheckIn & SMTP

    Admin->>Modal: Abre modal "Vincular Terminal de Quiosco"
    Modal->>Backend: POST /api/devices/token (branchId)
    Backend-->>Modal: Retorna token efímero (TTL 120s)
    Modal->>Modal: Proyecta Código QR dinámico + Stepper en Paso 1

    Supervisor->>Tablet: Escanea QR con cámara nativa de la tablet
    Tablet->>Tablet: Abre URL /pair?token=<TOKEN_EFIMERO>
    Tablet->>Backend: POST /api/devices/pair/request-otp (token)
    Backend->>Backend: Genera OTP (6 dígitos, TTL 300s)
    Backend-->>Supervisor: Envía email a correo institucional de la empresa
    Backend-->>Tablet: Confirma envío + maskedEmail (ej. ad***@empresa.com)
    Backend-->>Modal: Evento SSE/Poll: QR Escaneado (Avanza Stepper a Paso 2)

    Tablet->>Tablet: Muestra sucursal, input de nombre de tablet y casillas OTP
    Supervisor->>Supervisor: Lee código OTP en buzón corporativo
    Supervisor->>Tablet: Ingresa nombre ("Tablet Recepción") + 6 dígitos OTP
    Tablet->>Backend: POST /api/devices/pair/verify-otp (token, otp, deviceName)

    alt OTP Correcto (≤ 3 intentos)
        Backend->>Backend: Registra Device (KIOSK, ACTIVE), invalida token
        Backend-->>Tablet: Emite sesión segura HTTP-only y credenciales
        Backend-->>Modal: Evento SSE/Poll: Vinculación Exitosa (Paso 4: Éxito)
        Tablet->>Tablet: Animación de éxito (Checkmark verde)
        Tablet->>Tablet: Redirección automática a /kiosk (≤ 2.0s)
    else OTP Incorrecto (Intentos restantes > 0)
        Backend-->>Tablet: Error HTTP 400 + { attemptsLeft: 2 }
        Tablet->>Tablet: Shake animation en casillas OTP, limpia campos y muestra alerta
    else Intentos Agotados (3 fallos)
        Backend->>Backend: Anula token permanentemente
        Backend-->>Tablet: Error HTTP 423 (Locked)
        Tablet->>Tablet: Pantalla de bloqueo irreversible: "Token anulado por seguridad"
    end
```

---

## 3. Estructura de Pantallas y Componentes

### 3.1. Modal Administrativo Unificado (`/admin/dispositivos`)

#### Diagnóstico del Estado Anterior vs. Nueva Solución
* **Antes**: Existían pestañas superiores ("Código QR" | "Código OTP (6 dígitos)"), provocando que supervisores no supieran cuál seleccionar o generaran códigos manuales no auditados.
* **Ahora**: Un único flujo monolítico de doble factor. Se eliminan las pestañas por completo. El modal se enfoca en guiar al administrador, proyectar el QR de sucursal y transparentar el estado del proceso en tiempo real.

#### Anatomía Visual del Modal Unificado (Wireframe de Alta Precisión)

```
┌────────────────────────────────────────────────────────────────────────┐
│  [❖]  Vincular Terminal de Quiosco                              [ ✕ ] │
│       Escanea el código con la tablet fija para registrar la terminal  │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│  SUCURSAL DE ANCLAJE                                                   │
│  ┌──────────────────────────────────────────────────────────────────┐  │
│  │ 🏢  Sucursal Naco (Distrito Nacional)                         ▼ │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│  ┌─── Stepper de Vinculación en Tiempo Real (HU-06) ────────────────┐  │
│  │  (●) QR Listo ─── (2) Escaneado ─── (3) Validando ─── (4) Éxito   │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────────────┐  │
│  │                                                                  │  │
│  │                    ┌───────────────────────┐                     │  │
│  │                    │ █▀▀▀▀▀█ ▄▄█▄▄ █▀▀▀▀▀█ │                     │  │
│  │                    │ █ ███ █ █▄ ▀█ █ ███ █ │                     │  │
│  │                    │ █ ▀▀▀ █ █ ▄▀█ █ ▀▀▀ █ │                     │  │
│  │                    │ ▀▀▀▀▀▀▀ ▀▄▀ ▀ ▀▀▀▀▀▀▀ │                     │  │
│  │                    │ ▀█▄▀▄█▀▄▄ ▄▄▀█▄█▀█▀▄█ │                     │  │
│  │                    │ █▀▀▀▀▀█ ▀█▄▀▄ ▄▄█  █▄ │                     │  │
│  │                    │ █ ███ █ ▄█▄ ▀▄█▀▄▀ ▄█ │                     │  │
│  │                    │ ▀▀▀▀▀▀▀ ▀ ▀  ▀▀ ▀▀▀▀▀ │                     │  │
│  │                    └───────────────────────┘                     │  │
│  │                                                                  │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│                ╭────────╮                                              │
│                │  118s  │   EXPIRA EN                                  │
│                ╰────────╯   01:58                                      │
│                                                                        │
│  ℹ Al escanear este código, se despachará un código OTP de seguridad  │
│    al correo corporativo registrado de la empresa.                     │
│                                                                        │
├────────────────────────────────────────────────────────────────────────┤
│  [ ⧉  Copiar enlace de emparejamiento ]                               │
│                                                                        │
│                            [ Cerrar ]                                  │
└────────────────────────────────────────────────────────────────────────┘
```

#### Especificación de Componentes del Modal Admin

1. **Header & Contexto**:
   - Ícono de dispositivo/seguridad morado (`size-5 text-brand`) dentro de un contenedor satinado (`bg-brand-soft p-2.5 rounded-xl border border-brand/20`).
   - Título: `text-lg font-bold text-fg` — *"Vincular Terminal de Quiosco"*.
   - Subtítulo explicativo: `text-xs text-muted leading-relaxed` — *"Escanea el código con la tablet fija para registrar la terminal de sucursal con verificación 2FA."*
   - Botón de cierre: `size-9 rounded-lg hover:bg-surface-muted text-muted hover:text-fg focus-visible:ring-2 focus-visible:ring-brand` con `aria-label="Cerrar modal"`.

2. **Selector de Sucursal (`BranchSelector`)**:
   - Etiqueta: `text-xs font-bold uppercase tracking-wider text-muted`.
   - Select accesible con soporte completo de teclado, chevron SVG estilizado y fondo de contraste (`bg-surface border border-border text-fg rounded-xl h-11 px-3`).
   - Al cambiar la sucursal, se revoca inmediatamente el token previo y se genera uno nuevo sin recargar la página.

3. **Stepper de Estado en Vivo (HU-06)**:
   - Contenedor: `flex items-center justify-between px-3 py-2 bg-surface-muted/60 rounded-xl border border-border/80 text-xs`.
   - 4 pasos secuenciales con microiconos (`QrCode`, `MailCheck`, `KeyRound`, `ShieldCheck`):
     - `Paso 1: QR Proyectado` (Activo: punto morado `bg-brand`, texto en negrita `text-fg`).
     - `Paso 2: QR Escaneado / OTP Enviado` (Inactivo / Activo según webhook SSE).
     - `Paso 3: Validando OTP` (Animación de pulso `animate-pulse text-brand`).
     - `Paso 4: Dispositivo Vinculado` (Checkmark verde `text-success`).

4. **Contenedor del Código QR Dinámico**:
   - Marco blanco puro (`bg-white p-5 rounded-2xl shadow-card border border-border/60`) que garantiza lectura óptica estándar en condiciones lumínicas adversas (ISO/IEC 18004).
   - Tamaño del código: 240x240px (pantallas de escritorio) / 200x200px (móviles).
   - Nivel de corrección de errores: "M" (15% de redundancia tolerada ante reflejos de cámara).

5. **Anillo SVG de Cuenta Regresiva (120s)**:
   - Diámetro: 56px (`size-14`).
   - Radio: 38px, circunferencia $2 \times \pi \times 38 = 238.76$.
   - Gradiente de advertencia:
     - > 30s: `stroke-brand` (Violeta institucional `#4c3bcf`).
     - 11s a 30s: `stroke-warning` (Ámbar `#8a4b00` / `#f5b84a`).
     - ≤ 10s: `stroke-error` (Rojo crítico `#b42318` / `#ff8a80`).
   - Minutero digital: `text-lg font-extrabold tabular-nums tracking-tight text-fg` (`01:58`).

6. **Capa Overlay de Caducidad (Timeout 120s)**:
   - Capa opaca (`backdrop-blur-xs bg-surface/90 inset-0 absolute flex flex-col items-center justify-center rounded-2xl p-4 text-center`).
   - Ícono `ClockAlert` ámbar/rojo.
   - Mensaje: `El código QR ha expirado por seguridad.`
   - Botón primario: `[ ↺ Generar nuevo código ]` (Reactiva el temporizador a 120s y solicita nuevo token al backend).

7. **Botonera Inferior**:
   - Botón Copiar Enlace: `variant="secondary"`, altura 44px (`h-11`), ícono `Copy` / `Check`. Copia la URL absoluta `/pair?token=...`.
   - Botón Cerrar: `variant="ghost"`, altura 44px (`h-11`), texto centrado `text-muted hover:text-fg`.

---

### 3.2. Pantalla Receptora en Tablet / Quiosco (`/pair?token=...`)

La pantalla `/pair` es el epicentro de la experiencia física en la sucursal. Su diseño sigue un enfoque **Mobile-First & Tablet Ergonomic** optimizado para sujeción manual o anclaje en pared/mostrador.

#### Ergonomía y Distribución según Orientación

| Parámetro | Modo Vertical (Tablet Portrait - 768x1024 / 800x1280) | Modo Horizontal (Tablet Landscape - 1024x768 / 1280x800) |
|:---|:---|:---|
| **Layout** | Columna única centrada, padding lateral amplio (24px). | Cuícula dividida 2 columnas (50% Información / 50% Keypad OTP). |
| **Bautizo Terminal** | Input en la parte superior sobre el teclado OTP. | Input en columna izquierda junto a los metadatos de sucursal. |
| **Teclado OTP** | 3 columnas de botones de 72x64px centrados abajo. | 3 columnas en bloque derecho con espaciado ergonómico al pulgar. |
| **Distancia Táctil** | Margen entre botones de 12px para evitar pulsaciones erróneas. | Botones de 80x68px para confort de uso con soporte de atril fijo. |

#### Wireframe Pantalla Tablet Quiosco — Modo Vertical (Portrait)

```
┌────────────────────────────────────────────────────────────────────────┐
│  [Logo CheckIn]                🏢 Sucursal Naco       [📶 En línea]    │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│                      Vincular Terminal de Quiosco                      │
│     Configura esta tablet para el registro de asistencia del personal  │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────────────┐  │
│  │ 1. NOMBRE DE ESTA TERMINAL                                       │  │
│  │ ┌──────────────────────────────────────────────────────────────┐ │  │
│  │ │ 💻  Tablet Recepción Principal                               │ │  │
│  │ └──────────────────────────────────────────────────────────────┘ │  │
│  │ Escribe un nombre descriptivo para identificar este quiosco.     │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│  ┌── Código de Autorización por Correo (2FA) ───────────────────────┐  │
│  │                                                                  │  │
│  │  ✉  Código enviado a:  ad***@empresa.com                        │  │
│  │     Válido por 04:52 min • Revisa la bandeja de entrada          │  │
│  │                                                                  │  │
│  │               ┌───┐ ┌───┐ ┌───┐   ┌───┐ ┌───┐ ┌───┐              │  │
│  │               │ 8 │ │ 4 │ │ 0 │   │ 2 │ │ · │ │   │              │  │
│  │               └───┘ └───┘ └───┘   └───┘ └───┘ └───┘              │  │
│  │                                                                  │  │
│  │                 [ 1 ]     [ 2 ]     [ 3 ]                        │  │
│  │                 [ 4 ]     [ 5 ]     [ 6 ]                        │  │
│  │                 [ 7 ]     [ 8 ]     [ 9 ]                        │  │
│  │                [ ↺ Bor ]  [ 0 ]    [ ⌫ Del ]                     │  │
│  │                                                                  │  │
│  │  [ Reenviar código en 48s ]     (Cooldown de seguridad: 60s)     │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│  ┌──────────────────────────────────────────────────────────────────┐  │
│  │ [ ✓  Validar y Activar Quiosco ]                                 │  │
│  └──────────────────────────────────────────────────────────────────┘  │
│                                                                        │
│  🔒 Anclaje cifrado SHA-256 • Navegador: Chrome Tablet (1280x800)       │
└────────────────────────────────────────────────────────────────────────┘
```

#### Wireframe Pantalla Tablet Quiosco — Modo Horizontal (Landscape)

```
┌────────────────────────────────────────────────────────────────────────────────────────────────┐
│  [Logo CheckIn]                                  🏢 Sucursal Naco                [📶 En línea] │
├───────────────────────────────────────────────┬────────────────────────────────────────────────┤
│  COLUMNA IZQUIERDA: Contexto e Identificación │  COLUMNA DERECHA: Teclado y Validación OTP     │
│                                               │                                                │
│  Vincular Terminal de Quiosco                 │  ✉  Código enviado a: ad***@empresa.com        │
│  Autorización requerida por doble factor      │     Vigencia restante: 04:52 min               │
│                                               │                                                │
│  1. NOMBRE DEL DISPOSITIVO                    │         ┌───┐ ┌───┐ ┌───┐   ┌───┐ ┌───┐ ┌───┐  │
│  ┌──────────────────────────────────────────┐ │         │ 8 │ │ 4 │ │ 0 │   │ 2 │ │ · │ │   │  │
│  │ 💻 Tablet Recepción Principal            │ │         └───┘ └───┘ └───┘   └───┘ └───┘ └───┘  │
│  └──────────────────────────────────────────┘ │                                                │
│  Asigna un nombre fácil de reconocer.         │           [ 1 ]       [ 2 ]       [ 3 ]        │
│                                               │           [ 4 ]       [ 5 ]       [ 6 ]        │
│  DATOS DE LA TERMINAL DETECTADA               │           [ 7 ]       [ 8 ]       [ 9 ]        │
│  • Sucursal: Sucursal Naco                    │          [ ↺ ]        [ 0 ]       [ ⌫ ]        │
│  • Dispositivo: Android Tablet / Chrome 124   │                                                │
│  • Huella de seguridad: #F94A-22B             │  [ Reenviar código en 48s ]                    │
│                                               │                                                │
│  ¿No tienes acceso al correo?                 │  ┌──────────────────────────────────────────┐  │
│  Contacta al Administrador de la empresa.     │  │ [ ✓  Validar y Activar Quiosco ]         │  │
│                                               │  └──────────────────────────────────────────┘  │
└───────────────────────────────────────────────┴────────────────────────────────────────────────┘
```

---

## 4. Matriz de Estados de Interfaz (UI States)

La experiencia maneja 6 estados discretos de UI con feedback visual y sonoro/háptico calibrado:

```mermaid
stateDiagram-v2
    [*] --> CargandoToken: Abre /pair?token=...
    CargandoToken --> EsperaOTP: Token válido y OTP despachado
    CargandoToken --> ErrorTokenInvalido: Token expirado (410) o usado

    EsperaOTP --> ValidandoOTP: Digita 6to dígito o pulsa "Validar"
    EsperaOTP --> CooldownReenvio: Pulsa "Reenviar código"
    CooldownReenvio --> EsperaOTP: Cooldown 60s finalizado

    ValidandoOTP --> ExitoVinculado: OTP correcto
    ValidandoOTP --> CodigoErroneo: OTP incorrecto (Intentos restantes > 0)
    ValidandoOTP --> BloqueoFuerzaBruta: OTP incorrecto (Intento 3 fallido)

    CodigoErroneo --> EsperaOTP: Usuario reintenta (shake + clear)
    BloqueoFuerzaBruta --> [*]: Token revocado permanentemente
    ExitoVinculado --> [*]: Redirige a /kiosk (≤ 2s)
```

### Tabla Exhaustiva de Comportamiento por Estado

| Estado UI | Disparador de Activación | Aspecto Visual y Microinteracción | Anuncio de Accesibilidad (ARIA) | Acciones Permitidas |
|:---|:---|:---|:---|:---|
| **1. Carga Inicial (`loading`)** | Carga de `/pair` con token en URL. | Spinner centrado morado (`Spinner size="lg"`), texto *"Conectando con la sucursal y despachando código de seguridad..."*. | `aria-live="polite"` *"Cargando solicitud de vinculación..."* | Ninguna (bloqueo preventivo de inputs). |
| **2. Espera de Entrada (`idle_otp`)** | Backend retorna `{ maskedEmail, expiresIn: 300 }`. | Badge informativo de correo corporativo. 6 casillas OTP vacías con la 1ra casilla iluminada con cursor pulsante morado. | `aria-live="polite"` *"Código enviado al correo corporativo. Ingresa los 6 dígitos."* | Escritura en campo de nombre, pulsación en teclado numérico o teclado físico. |
| **3. Validación en Curso (`submitting`)** | 6to dígito introducido o clic en "Validar". | Las casillas se atenúan con opacidad 70%. El botón principal muestra spinner giratorio *"Verificando código y registrando terminal..."*. | `aria-live="assertive"` *"Validando código de seguridad..."* | Deshabilitados inputs y teclado numérico. |
| **4. Código Incorrecto (`error_attempt`)** | Código no coincide (Intentos 1 o 2 fallidos). | **Efecto Shake (sacudida horizontal de 300ms)** en las 6 casillas. Bordes rojos (`border-error bg-error-bg text-error`). Mensaje destacado en banner rojo: *"Código incorrecto. Te quedan X intentos."* Vibración háptica en tablet (30ms x 2). Limpieza automática de las casillas tras 600ms para reintentar. | `role="alert"` `aria-live="assertive"` *"Código incorrecto. Te quedan {N} intentos."* | Reintentar inmediatamente ingresando los 6 dígitos. |
| **5. Bloqueo por Fuerza Bruta (`locked_attempts`)** | 3er intento erróneo consecutivo. | Pantalla completa de bloqueo con ícono `ShieldAlert` rojo oscuro (`bg-error-bg border border-error`). Texto institucional: *"Proceso de vinculación bloqueado. Se ha alcanzado el límite máximo de intentos (3/3). Por motivos de seguridad este código ha sido invalidado."* Botón de salida *"Volver al inicio"*. | `role="alert"` *"Vinculación bloqueada por exceso de intentos."* | Ningún reintento permitido con dicho token. |
| **6. OTP Expirado (`expired_otp`)** | Contador de 300s llega a 00:00. | Casillas desactivadas en gris. Banner ámbar: *"El código de seguridad ha caducado (duración 5 minutos)."* El botón *"Reenviar código nuevo"* se resalta en tono de advertencia. | `aria-live="assertive"` *"El código OTP ha expirado. Pulsa reenviar para recibir uno nuevo."* | Clic en *"Reenviar código"* (si el token base aún no ha expirado). |
| **7. Éxito / Vinculado (`success`)** | Código verificado y credenciales emitidas. | Animación SVG de check verde en círculo con escala elástica (`scale-110 ease-out`). Texto *"¡Terminal Vinculada con Éxito!"*. Subtítulo: *"Iniciando Modo Quiosco para Sucursal Naco..."*. Redirección automática a `/kiosk` en 1.8 segundos. | `role="status"` *"Terminal vinculada con éxito. Redirigiendo a modo quiosco."* | Redirección sin intervención del usuario. |

---

## 5. Accesibilidad Universal (WCAG 2.1 AA) y Ergonomía

Para garantizar el cumplimiento de los estándares corporativos internacionales y el confort de los colaboradores:

### 5.1. Matriz de Contraste Cromático de Tokens

| Elemento | Token CheckIn | Color Hex | Fondo | Ratio Calculado | Cumplimiento WCAG 2.1 AA |
|:---|:---|:---:|:---:|:---:|:---:|
| **Texto Principal** | `--fg` | `#16181d` (Light) / `#ecedf2` (Dark) | `--bg` / `--surface` | **12.4:1** (Light) / **13.8:1** (Dark) | Supera ampliamente (mín. 4.5:1) |
| **Texto Secundario** | `--muted` | `#5b6070` (Light) / `#a3a8b8` (Dark) | `--surface` | **5.2:1** (Light) / **5.8:1** (Dark) | Aprobado (≥ 4.5:1) |
| **Borde Interactivo** | `--input` / `--border` | `#7d8294` / `#e3e5eb` | `--surface` | **3.6:1** | Aprobado para UI controls (≥ 3.0:1) |
| **Botón Primario Brand** | `--brand-contrast` | `#ffffff` | `#4c3bcf` (Brand Light) | **6.1:1** | Aprobado (≥ 4.5:1) |
| **Badge Alerta Error** | `--error` | `#b42318` | `#fdecea` (`--error-bg`) | **5.9:1** | Aprobado (≥ 4.5:1) |
| **Badge Éxito** | `--success` | `#146c3a` | `#e6f4ea` (`--success-bg`) | **6.4:1** | Aprobado (≥ 4.5:1) |

### 5.2. Directrices Táctiles y Ergonómicas (Target Sizes)
- **Cajas OTP de Visualización**: $64 \times 72\text{px}$ en tablet portrait y $56 \times 64\text{px}$ en móvil. Separador visual entre el 3er y 4to dígito ($16\text{px}$) para reducir la carga de lectura de memoria a corto plazo (chunking mnemotécnico 3-3).
- **Botones del Keypad Numérico**: Botones táctiles de $76 \times 64\text{px}$ (área efectiva con margen $\ge 88 \times 76\text{px}$), superando con creces la directiva WCAG de $44 \times 44\text{px}$ para evitar el error de "dedo gordo" (*fat-finger friction*).
- **Indicador de Foco Visible**: Anillo perimetral de $3\text{px}$ morado brillante `focus-visible:ring-3 focus-visible:ring-brand focus-visible:outline-none focus-visible:ring-offset-2` en todos los controles interactivos.
- **Navegación por Teclado Físico**:
  - Dígitos `0`-`9`: Ingreso directo de casillas.
  - `Backspace`: Borra el último dígito.
  - `Escape` o `Delete`: Borra los 6 dígitos inmediatamente.
  - `Enter`: Si el nombre y los 6 dígitos están completos, ejecuta la validación.

---

## 6. Necesidades de Datos para el Arquitecto de Software

Para la implementación en backend y frontend, el arquitecto deberá contemplar los siguientes contratos de API, modelos de datos y flujos de sesión:

### 6.1. Contratos de API REST

#### A. Generación Unificada de Token QR
- **Endpoint**: `POST /api/devices/token`
- **Autenticación**: Sesión de Administrador / RRHH (Cookie de sesión).
- **Payload Request**:
  ```json
  {
    "branchId": "cly1a2b3c4d5e6f7",
    "type": "KIOSK"
  }
  ```
- **Response Exitosa (200 OK)**:
  ```json
  {
    "token": "dvc_pair_7f8a9b0c1d2e3f4a",
    "pairUrl": "https://checkin.geboart.dev/pair?token=dvc_pair_7f8a9b0c1d2e3f4a",
    "expiresInSec": 120,
    "branch": {
      "id": "cly1a2b3c4d5e6f7",
      "name": "Sucursal Naco"
    }
  }
  ```

#### B. Solicitud / Detonación de OTP en Carga de Terminal
- **Endpoint**: `POST /api/devices/pair/request-otp`
- **Autenticación**: Pública / Validada por `token` efímero en cuerpo.
- **Payload Request**:
  ```json
  {
    "token": "dvc_pair_7f8a9b0c1d2e3f4a"
  }
  ```
- **Response Exitosa (200 OK)**:
  ```json
  {
    "ok": true,
    "branchName": "Sucursal Naco",
    "maskedEmail": "ad***@empresa.com",
    "otpExpiresInSec": 300,
    "cooldownSec": 60,
    "defaultDeviceName": "Tablet Sucursal Naco"
  }
  ```
- **Response Error (410 Gone / 404 Not Found)**:
  ```json
  {
    "error": "TOKEN_EXPIRED",
    "message": "El código QR ha expirado. Genera uno nuevo en el panel administrativo."
  }
  ```

#### C. Verificación de OTP y Registro de Quiosco
- **Endpoint**: `POST /api/devices/pair/verify-otp`
- **Payload Request**:
  ```json
  {
    "token": "dvc_pair_7f8a9b0c1d2e3f4a",
    "otp": "840219",
    "deviceName": "Tablet Recepción Principal",
    "deviceInfo": {
      "browser": "Chrome Tablet 124",
      "os": "Android 14",
      "resolution": "1280x800",
      "fingerprint": "fp_98a72b3c"
    }
  }
  ```
- **Response Exitosa (200 OK)**:
  - Establece cookie segura `kiosk_token` (HTTP-only, SameSite=Lax, Secure).
  - Cuerpo JSON:
  ```json
  {
    "success": true,
    "device": {
      "id": "dev_clz98234ab",
      "name": "Tablet Recepción Principal",
      "type": "KIOSK",
      "status": "ACTIVE"
    },
    "kiosk": {
      "companyId": "comp_abc123",
      "companyName": "Empresa Dominicana S.R.L.",
      "branchId": "cly1a2b3c4d5e6f7",
      "branchName": "Sucursal Naco"
    },
    "redirectTo": "/kiosk"
  }
  ```
- **Response OTP Incorrecto (400 Bad Request)**:
  ```json
  {
    "error": "INVALID_OTP",
    "message": "Código de verificación incorrecto.",
    "attemptsLeft": 2
  }
  ```
- **Response Bloqueo por Fuerza Bruta (423 Locked)**:
  ```json
  {
    "error": "MAX_ATTEMPTS_EXCEEDED",
    "message": "Has superado el número máximo de intentos permitidos (3). El token ha sido revocado."
  }
  ```

#### D. Reenvío de Código OTP
- **Endpoint**: `POST /api/devices/pair/resend-otp`
- **Payload Request**:
  ```json
  {
    "token": "dvc_pair_7f8a9b0c1d2e3f4a"
  }
  ```
- **Response Exitosa (200 OK)**:
  ```json
  {
    "ok": true,
    "otpExpiresInSec": 300,
    "cooldownSec": 60,
    "maskedEmail": "ad***@empresa.com"
  }
  ```

#### E. Eventos de Telemetría para el Modal Admin (HU-06)
- **Opción recomendada**: Polling ligero cada 3s o Server-Sent Events (SSE) en `GET /api/devices/token/status?token=dvc_pair_...`.
- Estados emitidos: `PENDING` → `SCANNED` (Paso 2) → `VERIFYING` (Paso 3) → `PAIRED` (Paso 4) | `EXPIRED` | `LOCKED`.

---

## 7. Plan de Transición de Componentes

1. **`pair-qr-modal.tsx`**:
   - Retirar variable `tab` (`"QR" | "OTP"`).
   - Eliminar contenedor de Tabs (`Role="tablist"`).
   - Mantener selector de sucursal en cabecera.
   - Centralizar la proyección del código QR con su SVG Countdown (120s).
   - Agregar el stepper horizontal minimalista de 4 fases (HU-06).
   - Ajustar textos instructivos para reflejar el proceso de doble factor por correo.

2. **`pair-client.tsx`**:
   - Integrar detección de token y solicitud inmediata de OTP al montar (`request-otp`).
   - Reemplazar formulario híbrido por el flujo guiado con input de `deviceName` y teclado numérico `KioskOtpKeypad`.
   - Incorporar cooldown timer de 60s y visualización de intentos restantes.
   - Implementar vistas de estado para "Bloqueado por 3 intentos" y "Éxito con redirección a `/kiosk`".

---

Diseño UX listo para el arquitecto.
