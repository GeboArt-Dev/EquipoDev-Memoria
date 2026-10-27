---
tags: [kelor, ux]
origen: "docs/ux/mejorar-mensaje-conexion-backend.md"
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Diseño de Experiencia de Usuario (UX) e Interfaz (UI)
## Mejora de Mensaje de Conexión y Notificación de Disponibilidad del Backend

---

## 1. Historias Cubiertas
Referencia directa a la especificación funcional: [`docs/specs/mejorar-mensaje-conexion-backend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/mejorar-mensaje-conexion-backend.md)

- **HU-01: Mensaje empático y transparente de inconvenientes técnicos (Must)**: Pantalla de interrupción que asume proactivamente la situación técnica, disculpas formales al usuario y botón de reintento manual asistido por verificación periódica.
- **HU-02: Soporte bilingüe en pantalla de indisponibilidad (Must)**: Textualidad completa calibrada para Español (`es`) e Inglés (`en`), sin saltos de idioma ni mezclas semánticas.
- **HU-03: Captura de correo para aviso de restablecimiento (Must)**: Módulo de suscripción voluntaria integrada para captar intención de compra perdida durante la ventana de indisponibilidad.
- **HU-04: Retroalimentación y validación del formulario de notificación (Must)**: Validación de formato en tiempo real (RFC 5322 básico), prevención de duplicados, accesibilidad auditiva y visual inmediata en estados de reposo, carga, éxito y error.
- **HU-05: Despacho automático de correo al restablecer el servicio (Should)**: Indicadores de estado coherentes que informan al usuario que su notificación será despachada automáticamente una vez confirmado el estado operativo.

---

## 2. Flujos de Usuario Mobile-First

### 2.1 Principio Rector Mobile-First
El diseño se concibe primariamente para viewport móvil estrecho (<640px, base de 375px) en posición vertical con interacción con una sola mano (zona pulgar), escalando armónicamente a tabletas (≥768px) y escritorios (≥1024px / 1440px).

```mermaid
flowchart TD
    A[Inicio: Caída de Conexión / Healthcheck Falla] --> B[Presentar Pantalla de Indisponibilidad]
    B --> C{Acción del Usuario}
    
    C -->|Opción 1: Reintento| D[Clic en 'Reintentar ahora']
    D --> E[Estado 'Verificando...' con Spinner]
    E -->|Backend Aún Caído| F[Actualizar Hora de Última Verificación + Mantener Pantalla]
    E -->|Backend Recuperado| G[Feedback 'Conexión restablecida' + Recarga Automática]
    
    C -->|Opción 2: Solicitar Aviso| H[Toca Input de Correo]
    H --> I[Escribe Dirección de Correo]
    I --> J{Validación en Blur / Submit}
    J -->|Formato Inválido| K[Error Inline accesible aria-describedby]
    K --> I
    J -->|Formato Válido| L[Clic en 'Avísame']
    L --> M[Estado 'Enviando...' aria-busy]
    M -->|Error de Red / Timeout| N[Feedback Error + Botón 'Reintentar envío']
    N --> L
    M -->|Correo Ya Registrado| O[Feedback Informativo 'Correo ya en lista']
    M -->|Registro Exitoso| P[Tarjeta de Éxito '¡Listo! Te avisaremos' + Input Bloqueado]
```

### 2.2 Flujo A: Visualización y Reintento Manual (HU-01, HU-02)
1. **Paso 1 (Trigger)**: El cliente ingresa a la tienda o navega entre rutas; el backend de datos o el endpoint `/api/public/health` falla.
2. **Paso 2 (Recepción visual)**: Se presenta el overlay fullscreen en modo modal o vista de contingencia, con el imagotipo de Kelor adaptado al tema actual (claro/oscuro), titular empático, disculpas explícitas y aviso de trabajo activo.
3. **Paso 3 (Interacción de chequeo)**: El usuario pulsa el botón "Reintentar ahora".
   - *Camino nominal*: El botón conmuta a estado `checking`, deshabilita el click temporalmente (`disabled`), muestra microspinner SVG y texto "Verificando...". Al fallar nuevamente, refresca el label "Última verificación: [hh:mm:ss]" y reactiva el botón.
   - *Camino de éxito*: Si el servicio retornó `ok: true`, muestra mensaje de éxito "Conexión restablecida. Recargando..." y recarga la ventana sin requerir intervención extra.

### 2.3 Flujo B: Captura de Correo de Notificación (HU-03, HU-04)
1. **Paso 1 (Foco)**: El usuario enfoca el campo de correo con un tap mínimo de 48px de altura táctil.
2. **Paso 2 (Entrada de datos)**: Escribe su dirección (ej. `cliente@ejemplo.com`).
3. **Paso 3 (Validación interactiva)**:
   - *Error de campo vacío / formato inválido*: Si sale del campo (`blur`) o presiona "Avísame" con formato incompleto, se despliega el mensaje de error inline inmediatamente bajo el campo (`id="email-error"` vinculado a través de `aria-describedby="email-error"` y `aria-invalid="true"`).
4. **Paso 4 (Envío)**: Presiona "Avísame". El formulario entra en estado de procesamiento (`isSubmitting = true`), el botón muestra spinner y copy "Registrando...".
5. **Paso 5 (Resolución)**:
   - *Éxito*: Se reemplaza el formulario interactivo por un contenedor de confirmación amable con icono de check SVG (`#28A745` / `#28C76F`), mensaje "¡Listo! Te notificaremos en cuanto la tienda esté disponible" y aviso de privacidad ("No te enviaremos publicidad").
   - *Duplicado*: Se indica que el correo ya está registrado en la lista de contingencia actual.
   - *Falla de comunicación*: Se presenta un mensaje de alerta en tono destructivo legible (`var(--danger)`) con la opción de reintentar.

---

## 3. Pantallas y Componentes

### 3.1 Jerarquía Estructural (Mobile-First)

```
┌────────────────────────────────────────────────────────┐
│ [Viewport Móvil: 375px - 640px]                         │
│                                                        │
│  ┌──────────────────────────────────────────────────┐  │
│  │ Logo Kelor (SVG dinámico claro/oscuro)           │  │
│  │ Badge de Estado (Mantenimiento Técnico)          │  │
│  └──────────────────────────────────────────────────┘  │
│                                                        │
│  ┌──────────────────────────────────────────────────┐  │
│  │ Encabezado Principal (H1 Cormorant/Sans)         │  │
│  │ "Estamos experimentando inconvenientes técnicos"  │  │
│  │                                                  │  │
│  │ Párrafo Empático (Montserrat/Sans)               │  │
│  │ "Lamentamos profundamente las molestias...       │  │
│  │ Nuestro equipo está trabajando activamente..."   │  │
│  └──────────────────────────────────────────────────┘  │
│                                                        │
│  ┌──────────────────────────────────────────────────┐  │
│  │ Contenedor de Captura (Card Liquid Glass)        │  │
│  │ • Titular Secundario: "¿Quieres que te avisemos?"│  │
│  │ • Input Email + Botón Submit                     │  │
│  │ • Feedback Inline (aria-live="polite")           │  │
│  │ • Microcopy de Privacidad                        │  │
│  └──────────────────────────────────────────────────┘  │
│                                                        │
│  ┌──────────────────────────────────────────────────┐  │
│  │ Acciones de Verificación:                        │  │
│  │ [ Botón: Reintentar ahora (Icon + Label) ]       │  │
│  │ "Última verificación: 11:45:20 AM"                │  │
│  │ "Comprobación automática cada 15 segundos"       │  │
│  └──────────────────────────────────────────────────┘  │
└────────────────────────────────────────────────────────┘
```

### 3.2 Desglose de Componentes Reutilizables

#### 1. `BackendAvailabilityBanner` (Orquestador Principal)
- **Rol**: Contenedor en overlay fijo (`fixed inset-0 z-[9999]`), con fondo adaptable `bg-[var(--page-bg)]`, soporte a `backdrop-blur-md` y scroll vertical habilitado (`overflow-y-auto`) para garantizar visualización completa en pantallas móviles pequeñas (iPhone SE, dispositivos de altura < 600px).
- **Contenedor interno**: `max-w-xl mx-auto px-4 py-8 sm:py-12 flex flex-col items-center justify-center min-h-screen text-center`.

#### 2. `BrandHeader`
- **Logo**: Componente Next.js `Image` con `priority`, alternate text `"Kelor Original Clothing"`. Cambia entre `/assets/brand/logo_ligth_kelor.svg` y `/assets/brand/logo_dark_kelor.svg` acorde al tema `.dark`.
- **Badge Operativo**:
  - Estilo: Píldora sutil con punto pulsante ámbar/dorado (`#A16207` en light, `#EAB308` en dark).
  - Texto: "Servicio temporalmente no disponible" / "Service temporarily unavailable".

#### 3. `EmpathyMessageBlock`
- **Título (`<h1>`)**: `text-2xl sm:text-3xl font-bold tracking-tight text-[var(--text-primary)]`.
- **Cuerpo (`<p>`)**: `text-sm sm:text-base text-[var(--text-muted)] leading-relaxed max-w-lg mt-3`.

#### 4. `NotificationCaptureForm`
- **Tarjeta**: Estilo Liquid Glass con `bg-[var(--surface)] border border-[var(--border)] rounded-2xl p-5 sm:p-7 shadow-lg w-full max-w-md mt-6`.
- **Etiqueta Accesible (`<label>`)**: `sr-only` o visible sutil, con `htmlFor="downtime-email-input"`.
- **Campo de Texto (`<input>`)**:
  - `type="email"`, `inputMode="email"`, `autoComplete="email"`, `spellCheck="false"`.
  - Altura mínima: `48px` (`h-12`).
  - Clases: `w-full rounded-xl border border-[var(--border)] bg-[var(--surface-strong)] px-4 text-sm text-[var(--text-primary)] placeholder:text-[var(--text-muted)] focus:border-[var(--text-primary)] focus:outline-none focus:ring-2 focus:ring-[var(--focus-ring)] transition-all`.
  - Atributos accesibles dinámicos: `aria-invalid={hasError}`, `aria-describedby="downtime-email-feedback"`.
- **Botón de Envío (`<button type="submit">`)**:
  - Altura mínima: `48px` (`h-12`).
  - Clases: `w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-[var(--accent)] text-[var(--page-bg)] px-6 text-sm font-semibold hover:opacity-90 active:scale-[0.98] transition-all cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--accent)]`.
  - Icono SVG `Bell` o `Envelope` integrado.

#### 5. `FeedbackMessage` (Región en vivo)
- Elemento con `id="downtime-email-feedback"` y `role="alert"` / `aria-live="polite"`.
- Renderiza el icono SVG correspondiente (Check, Warning, Exclamation) junto al texto exacto con contraste verificado.

#### 6. `ManualHealthActions`
- **Botón "Reintentar ahora"**: Botón secundario con icono de sincronización `ArrowsClockwise` con soporte de animación de giro (`animate-spin` al verificar).
  - Altura: `44px` (`h-11`).
  - Clases: `inline-flex items-center justify-center gap-2 rounded-full border border-[var(--border)] bg-[var(--surface)] px-6 py-2.5 text-sm font-medium text-[var(--text-primary)] hover:bg-[var(--surface-strong)] active:scale-95 transition-all cursor-pointer focus-visible:ring-2 focus-visible:ring-[var(--accent)]`.
- **Leyenda de comprobación**: Texto en `text-xs text-[var(--text-muted)] opacity-80 mt-2`.

---

## 4. Estados de UI

A continuación se definen los 7 estados visuales requeridos para la interfaz:

| Estado | Elementos Visuales | Atributos de Accesibilidad | Microcopy Español (`es`) | Microcopy Inglés (`en`) |
|---|---|---|---|---|
| **1. Reposo / Inicial** | Formulario visible, input vacío con placeholder, botón "Avísame" activo, botón "Reintentar ahora" habilitado. | `aria-busy="false"`, `aria-invalid="false"` | Input: *"Ingresa tu correo electrónico"*<br>Botón: *"Avísame"* | Input: *"Enter your email address"*<br>Botón: *"Notify me"* |
| **2. Validación Formato Inválido** | Borde del input en `var(--danger)` (`#DC2626`), mensaje inline con icono SVG de alerta bajo el input. | `aria-invalid="true"`, `role="alert"` en `<p id="downtime-email-feedback">` | *"Por favor, ingresa un correo electrónico válido."* | *"Please enter a valid email address."* |
| **3. Validación Campo Vacío** | Borde del input en `var(--danger)`, mensaje de campo requerido. | `aria-invalid="true"`, `role="alert"` | *"El correo electrónico es requerido."* | *"Email address is required."* |
| **4. Enviando Suscripción** | Input inhabilitado (`disabled`), botón con spinner SVG y opacidad reducida. | `aria-busy="true"`, inputs con `disabled` | *"Registrando..."* | *"Submitting..."* |
| **5. Éxito de Registro** | Formulario transiciona a tarjeta verde suave (`var(--success)` al 10% de opacidad) con icono SVG Check verde (`#28A745` / `#28C76F`), input ocultado o sustituido. | `aria-live="polite"`, confirmación explícita | *"¡Listo! Te notificaremos en cuanto la tienda esté disponible nuevamente."* | *"You're all set! We will notify you as soon as the store is back online."* |
| **6. Correo Ya Registrado** | Mensaje informativo neutro/dorado (`#A16207`), confirmando que ya está en lista. | `role="status"`, `aria-live="polite"` | *"Este correo ya se encuentra en la lista de aviso para este incidente."* | *"This email is already registered to receive updates for this incident."* |
| **7. Error de Envío** | Mensaje de fallo temporal con botón inline *"Reintentar envío"*. | `role="alert"`, `aria-live="assertive"` | *"No pudimos registrar tu correo en este momento. Por favor, intenta de nuevo."* | *"We couldn't register your email right now. Please try again."* |
| **8. Verificación Backend Activa** | Botón "Reintentar ahora" con spinner SVG rotando (`animate-spin`), deshabilitado temporalmente. | `aria-busy="true"` en botón principal | *"Verificando..."* | *"Checking..."* |
| **9. Conexión Restablecida** | Banner con pill verde y mensaje de recarga inminente. | `role="status"`, `aria-live="assertive"` | *"¡Conexión restablecida! Recargando la tienda..."* | *"Connection restored! Reloading store..."* |

---

## 5. Design System Aplicado

### 5.1 Documentos de Referencia
- **Master**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)
- **Page Override**: [`design-system/kelor/pages/backend-downtime.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/backend-downtime.md)

### 5.2 Tokens de Color Utilizados (Modo Claro y Oscuro)
Se utilizan exclusivamente las variables CSS estándar ya implementadas en [`frontend/app/globals.css`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/app/globals.css) para mantener perfecta consistencia:

```css
/* Modo Claro (Light Mode) */
--page-bg: #f7f7f7;              /* Fondo de página completo */
--surface: #ffffff;              /* Fondo de tarjeta modal / formulario */
--surface-strong: #f0f0f0;       /* Fondo de inputs e iconos */
--text-primary: #0a0a0a;         /* Títulos H1 y texto de alto contraste */
--text-muted: #4b4b4b;           /* Cuerpo de disculpa y microcopy */
--border: #d1d1d1;               /* Borde de tarjetas e inputs */
--accent: #111111;               /* Botón primario y foco interactivo */
--success: #28a745;              /* Estado de confirmación de registro */
--danger: #dc2626;               /* Estados de validación de error */
--focus-ring: rgba(0, 0, 0, 0.12);

/* Modo Oscuro (Dark Mode: selector .dark) */
--page-bg: #070707;              /* Fondo OLED profundo */
--surface: #0f0f10;              /* Fondo de tarjeta */
--surface-strong: #161617;       /* Fondo de inputs */
--text-primary: #f5f5f5;         /* Títulos y texto claro */
--text-muted: #a8a8a8;           /* Párrafos secundarios */
--border: #2f2f2f;               /* Borde refinado */
--accent: #f5f5f5;               /* Botón primario inverso */
--success: #28c76f;              /* Verde de confirmación optimizado para dark */
--danger: #ff9aa2;               /* Rojo suave de alto contraste en fondo negro */
--focus-ring: rgba(255, 255, 255, 0.16);
```

### 5.3 Tokens de Tipografía
- **Titulares**: `font-sans` (Geist Sans / Cormorant según configuración global), pesos 700 (Bold) y 600 (Semibold), `tracking-tight`.
- **Cuerpo y Formularios**: `font-sans` (Geist Sans / Montserrat), pesos 400 (Regular) y 500 (Medium).
- **Escala de tamaños**:
  - Título H1: `text-xl` en móvil (375px) → `text-2xl` en tablet (768px) → `text-3xl` en escritorio (1024px+).
  - Subtítulo Formulario H2: `text-base` → `text-lg`.
  - Párrafo de disculpas: `text-sm` → `text-base`.
  - Labels e Inputs: `text-sm` (14px/16px para prevenir zoom en Safari iOS).
  - Timestamps y Privacidad: `text-xs` (12px).

### 5.4 Espaciado y Radios de Borde
- Radios: `rounded-xl` (12px) para inputs y botones; `rounded-2xl` (16px) para tarjetas; `rounded-full` (9999px) para botones de acción secundaria y pills de estado.
- Espaciado vertical: `space-y-4` para textos, `mt-6` entre bloques, `p-6` a `p-8` de padding interno.

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

| Criterio WCAG 2.1 | Requerimiento | Implementación en Diseño | Verificación |
|---|---|---|---|
| **1.4.3 Contraste Mínimo** | Ratio ≥ 4.5:1 para texto normal, ≥ 3.0:1 para elementos gráficos y texto grande. | • Light Mode: `#0A0A0A` sobre `#FFFFFF` = 19.8:1.<br>• Light Mode texto muted: `#4B4B4B` sobre `#FFFFFF` = 9.7:1.<br>• Dark Mode: `#F5F5F5` sobre `#0F0F10` = 17.5:1.<br>• Dark Mode texto muted: `#A8A8A8` sobre `#0F0F10` = 8.6:1.<br>• Error `#DC2626` sobre `#FFFFFF` = 4.6:1.<br>• Error `#FF9AA2` sobre `#0F0F10` = 9.8:1. | **Cumple (≥ 4.5:1)** |
| **2.5.5 / 2.5.8 Target Size** | Objetivos interactivos con tamaño mínimo de 44x44px. | • Input email: altura `48px` (`min-h-[48px]`).<br>• Botón "Avísame": altura `48px`, ancho mínimo `100px` (en móvil `w-full`).<br>• Botón "Reintentar ahora": altura `44px` (`min-h-[44px]`), padding `px-8 py-3`. | **Cumple (≥ 44x44px)** |
| **2.4.7 Foco Visible** | Indicadores visibles en cualquier elemento operable por teclado. | Regla `focus-visible:outline-2 focus-visible:outline-offset-2` con anillo `var(--accent)` y `box-shadow: 0 0 0 3px var(--focus-ring)`. | **Cumple** |
| **2.1.1 Navegación por Teclado** | Operabilidad secuencial total sin bloqueo de foco (keyboard trap). | Secuencia lógica de Tabulación:<br>1. Logo / Home (si navegable).<br>2. Campo de correo electrónico.<br>3. Botón "Avísame".<br>4. Botón "Reintentar ahora".<br>Tecla `Enter` despacha el formulario o activa el reintento. | **Cumple** |
| **3.3.1 & 3.3.2 Identificación de Errores** | Errores descritos con texto explícito y asociados al campo. | El campo posee `aria-invalid="true"` y `aria-describedby="downtime-email-feedback"`. El mensaje reside en un nodo con `role="alert"`. | **Cumple** |
| **4.1.3 Mensajes de Estado** | Notificación asistiva sin forzar foco para estados de carga y éxito. | Uso de `aria-live="polite"` para confirmación de guardado y `aria-live="assertive"` para caídas críticas. | **Cumple** |
| **2.3.3 Animación por Interacción** | Respeto a usuarios con sensibilidad al movimiento (`prefers-reduced-motion`). | Se deshabilitan pulsos y rotaciones en caso de `motion-reduce:transition-none motion-reduce:animate-none`. | **Cumple** |

---

## 7. Responsive: Adaptación Progresiva Mobile-First

### 7.1 Breakpoint Móvil (`< 640px`) - Prioridad Base
- **Layout**: Flujo vertical centrado de una sola columna. El contenedor principal ocupa el 100% del ancho con padding horizontal `px-4`.
- **Formulario**: El campo `<input>` y el `<button>` de suscripción se apilan verticalmente (`flex-col gap-3`) para maximizar el área táctil en teléfonos.
- **Botón de Reintento**: Botón ancho completo o centrado con `min-h-[44px]`.
- **Tipografía**: Título en `text-xl` (20px), cuerpo en `text-sm` (14px). Previene desbordamientos o saltos de línea antiestéticos.

### 7.2 Breakpoint Tableta (`640px` a `1023px`)
- **Layout**: Tarjeta centralizada con ancho restringido a `max-w-lg` (512px).
- **Formulario**: Disposición horizontal en una sola fila (`flex-row gap-2`) donde el `<input>` toma `flex-1` y el `<button>` ancho automático ajustado a su contenido.
- **Tipografía**: Título escala a `text-2xl` (24px).

### 7.3 Breakpoint Escritorio (`≥ 1024px` a `1440px`)
- **Layout**: Tarjeta suspendida con elevación `shadow-xl`, padding interno holgado `p-10`, ancho máximo `max-w-xl` (576px).
- **Efectos**: Translucidez `backdrop-blur-md` sobre el fondo difuminado de la página.
- **Microinteracciones**: Efectos de elevación sutil en hover (`hover:-translate-y-0.5 transition-transform duration-200`) en botones no deshabilitados.

---

## 8. Decisiones Visuales para README

1. **Mensaje de empatía y disculpas**: La pantalla de indisponibilidad sustituye mensajes de error fríos por un reconocimiento explícito del fallo técnico, disculpas formales al cliente y confirmación de que el equipo trabaja en su solución.
2. **Captura de correo no invasiva**: Se incorpora un formulario minimalista y accesible que permite a los usuarios solicitar un aviso automático en cuanto el backend vuelva a operar, reteniendo la intención de compra.
3. **Validación y feedback en tiempo real**: Los estados del formulario (reposo, error de formato, registro en progreso, éxito y duplicado) se comunican visualmente y mediante atributos ARIA (`aria-live`, `aria-describedby`) cumpliendo WCAG 2.1 AA.
4. **Diseño mobile-first y soporte dark mode**: La interfaz se adapta desde viewports móviles estrechos (375px) hasta escritorio grande, aprovechando las variables nativas del proyecto (`var(--page-bg)`, `var(--text-primary)`, `var(--border)`).
5. **Acción de verificación asistida**: El botón "Reintentar ahora" cuenta con microspinner SVG y lectura de última hora de comprobación para proporcionar control inmediato y transparencia técnica al visitante.

---

## 9. Necesidades de Datos para el Arquitecto

*Nota: Esta sección especifica únicamente las necesidades de información de la interfaz gráfica y eventos de usuario, sin fijar endpoints, modelos ni contratos técnicos.*

1. **Captura y Registro de Correo**:
   - Dato enviado: Dirección de correo electrónico (`email`, string, validado en formato RFC 5322 básico) e idioma activo (`locale`: `"es"` | `"en"`).
   - Necesidad de respuesta inmediata: Confirmación de recepción (`ok: true`), indicador de correo ya registrado previamente (`already_registered: true`), o indicador de fallo de persistencia (`error: string`).
   - Resiliencia arquitectónica: Como el backend principal se encuentra caído, el mecanismo de persistencia para este formulario debe estar desacoplado o garantizar almacenamiento en contingencia sin depender del servicio no disponible.
2. **Estado de Salud del Backend (Healthcheck)**:
   - Dato recibido por el cliente: Booleano de operatividad (`healthy` / `ok`), código de estado descriptivo o status HTTP, y marca de tiempo (`timestamp`) de la comprobación.
3. **Configuración de Idioma**:
   - Acceso al locale actual de la sesión (`locale`: `"es"` | `"en"`) para renderizar el diccionario de textos correspondiente sin parpadeo de hidratación.
4. **Despacho Automatizado de Notificación**:
   - Necesidad de que el subsistema de notificación transaccional asocie los correos recolectados a la marca Kelor y envíe el aviso bilingüe cuando el backend supere satisfactoriamente las comprobaciones de salud consecutivas.

---

## 10. Trazabilidad de Búsquedas y Decisiones

| Comando `search.py` Ejecutado | Dominio / Filtro | Hallazgo Clave Seleccionado |
|---|---|---|
| `search.py "fashion streetwear ecommerce minimal luxury" --design-system --persist -p "Kelor" --output-dir "..." --density 4` | `--design-system` | Generación de `design-system/kelor/MASTER.md` con estilo Liquid Glass, paleta sobria (`#1C1917`, `#A16207`), tipografía Cormorant/Montserrat y densidad estándar 4/10. |
| `search.py "service downtime email notify apologies error" --design-system --persist -p "Kelor" --output-dir "..." --page "backend-downtime" --density 4` | `--page "backend-downtime"` | Generación de `design-system/kelor/pages/backend-downtime.md` con pautas de empty state, `role="alert"` e inline errors con `aria-describedby`. |
| `search.py "downtime error recovery email" --domain ux` | `--domain ux` | Error recovery: proveer pasos de salida claros ("Reintentar" + "Aviso"). Error messages anunciados con `aria-live` o `role="alert"`. Inline errors asociados con `aria-describedby`. |
| `search.py "inline validation loading feedback" --domain ux` | `--domain ux` | Validación al perder foco (`blur`) y al enviar; `aria-busy` durante estados asíncronos; evitar bloqueos de UI o parpadeos. |
| `search.py "alert refresh mail check" --domain icons` | `--domain icons` | Selección de iconos Phosphor / SVG semánticos: `arrows-clockwise` (recarga), `bell`/`envelope` (comunicación/notificación) y `check` (estado de éxito). Prohibición estricta de emojis. |
| `search.py "form accessible error state" --stack nextjs` | `--stack nextjs` | Pautas de mutación y gestión accesible en Next.js App Router (error boundaries, variables públicas y Server Actions resilientes). |
| `search.py "dark luxury minimal neutral" --domain color` | `--domain color` | Contraste de alto impacto en temas oscuros: `#0F172A` / `#070707` de fondo, acentos dorados (`#A16207`), texto `#F5F5F5` y estados de éxito accesibles `#28C76F`. |

---

## 11. Preguntas Abiertas
1. **Canal de almacenamiento desacoplado**: Si la base de datos principal de Kelor está inaccesible, ¿el arquitecto dispondrá de una ruta serverless (ej. Next.js API Route escribiendo en proveedor de correos, Supabase temporal o almacenamiento en memoria/archivo) para asegurar que el registro de correos no falle durante la caída del backend?
2. **Confirmación inmediata de suscripción**: ¿Se desea enviar un correo transaccional inmediato confirmando la suscripción a la alerta ("Hemos registrado tu solicitud de aviso"), o únicamente el correo final cuando la tienda esté 100% restaurada?
3. **Compensación comercial opcional**: ¿Se incluirá en el correo de aviso de restablecimiento un cupón de cortesía (ej. 10% de descuento o envío gratis) como deferencia por las molestias experimentadas?

---

Diseño UX listo para el arquitecto.

---
Proyecto: [[KOC]]
