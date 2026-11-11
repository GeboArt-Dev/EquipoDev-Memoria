---
tipo: ux-refinamiento-corporativo-y-comercial
proyecto: CheckIn
etapa_respira: Estructura
modulo: /admin/colaboradores, /kiosk, /onboarding
estado: completado
fecha: 2026-11-08
responsable: UX/UI Designer (TÊTE 360 & Equipo-Dev)
referencias:
  - "[[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]"
  - "[[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - auto-onboarding-biometria-kiosco-colaboradores|Spec - Auto-Onboarding Colaboradores]]"
  - "[[GeboArt.Dev/Proyectos/CheckIn/Estructura/Direccion-Arte-Tokens|Dirección de Arte y Tokens]]"
  - "[[GeboArt.Dev/Proyectos/CheckIn/Documentacion/design-system/checkin/MASTER|Design System Master]]"
tags: [checkin, ux-ui, linear-stripe-ramp-agendrix, design-tokens, wireframes, microinteracciones, wcag-aa]
---

# Especificación UX/UI: Refinamiento Corporativo y Comercial de Alta Gama
## CheckIn Workforce OS — Simplicidad, Sofisticación y Confort Ergonómico

> **Directiva de la CEO / Usuario:**
> *"Sigue mejorándolo visualmente. Debe verse corporativo y comercial sin perder la simplicidad y comodidad. Al equipo que investigue y aprenda de los mejores creadores de productos digitales."*

---

## 1. Benchmarking de Clase Mundial: Principios de Producto Digital

Para elevar CheckIn al nivel de las herramientas empresariales más admiradas del mundo contemporáneo (**Linear, Stripe, Ramp y Agendrix**), extraemos y sintetizamos cuatro pilares de diseño donde la sofisticación estética incrementa directamente la velocidad y el confort del usuario:

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                        BENCHMARKING DE CLASE MUNDIAL CHECKIN                           │
├─────────────┬───────────────────────────┬──────────────────────────────────────────────┤
│ Referente   │ Filosofía Visual          │ Aplicación Concreta en CheckIn               │
├─────────────┼───────────────────────────┼──────────────────────────────────────────────┤
│ Linear      │ Micro-precisión, atajos   │ Buscador Command Palette con atajo `/` o ⌘K, │
│             │ de teclado, bordes de 1px │ tipografía tabular-nums estricta, densidad   │
│             │ satinados y fluidez total │ calibrada, estados de foco cero-latencia.    │
├─────────────┼───────────────────────────┼──────────────────────────────────────────────┤
│ Stripe      │ Claridad institucional,   │ Pill tags satinados con bordes traslúcidos,  │
│             │ tarjetas con profundidad  │ drawers de detalle lateral con cover header, │
│             │ serena y micro-texturas   │ badges de estado con jerarquía cromática.    │
├─────────────┼───────────────────────────┼──────────────────────────────────────────────┤
│ Ramp        │ Estética comercial sobria │ KPIs con indicadores de tendencia vivos,     │
│             │ cero fatiga cognitiva,    │ inputs con contraste táctil instantáneo,     │
│             │ legibilidad financiera    │ simplificación drástica de formularios.      │
├─────────────┼───────────────────────────┼──────────────────────────────────────────────┤
│ Agendrix    │ Enfoque humano de turnos, │ Integración nativa con WhatsApp en 1 click,  │
│             │ presencia y empatía con   │ fotos de perfil con indicadores de turno,    │
│             │ el personal operativo     │ quioscos táctiles amigables sin fricción.    │
└─────────────┴───────────────────────────┴──────────────────────────────────────────────┘
```

### Reglas Rectoras de la Experiencia:
1. **La sofisticación reduce la fricción, nunca la aumenta**: Cada adorno visual debe cumplir una función cognitiva (orientar la vista, confirmar una acción, distinguir estados sin obligar a leer texto largo).
2. **Ergonomía táctil y visual**: Mínimo 44x44px en touch targets móviles y 64x64px en quioscos físicos; espaciados rítmicos en múltiplos de 4px; contrastes que superen WCAG 2.1 AA ($\ge 4.5:1$ en texto y $\ge 3:1$ en bordes interactivos).
3. **Cero fatiga cognitiva**: Jerarquía tipográfica inmediata, supresión de bordes pesados en favor de bordes de 1px satinados (`border-border`), fondos limpios (`bg-bg` / `bg-surface`) y microinteracciones de 150ms con aceleración natural (`ease-out`).

---

## 2. Refinamiento de Cabecera y KPIs de `/admin/colaboradores`

### 2.1. Arquitectura de Información y Wireframe

```
┌─────────────────────────────────────────────────────────────────────────────────────────┐
│ [Logo] Empresa Dominicana S.R.L.                    [🔔] [Sucursal: Principal ▼] [👤]  │
├─────────────────────────────────────────────────────────────────────────────────────────┤
│                                                                                         │
│  Colaboradores                                         [ 📥 Exportar ] [ + Nuevo Colab ]│
│  Gestión de personal, enrolamiento WhatsApp y expedientes digitales                     │
│                                                                                         │
│  ┌──────────────────────┐ ┌──────────────────────┐ ┌──────────────────┐ ┌─────────────┐ │
│  │ Activos              │ │ Invitaciones Pend.   │ │ Inactivos        │ │ Total       │ │
│  │ 128     [● En turno] │ │ 6       [48h vig.]   │ │ 4                │ │ 138         │ │
│  │ +3 este mes   ↗     │ │ 2 por vencer hoy ⏳  │ │ 0 revocados      │ │ 100% capac. │ │
│  └──────────────────────┘ └──────────────────────┘ └──────────────────┘ └─────────────┘ │
│                                                                                         │
│  ┌──────────────────────────────────────────────┐ ┌─────────────┐ ┌──────────────────┐  │
│  │ 🔍 Buscar por nombre, cédula o código...  [/]│ │ Sucursales ▼│ │ [ ▦ Tabla | ☷ C ] │  │
│  └──────────────────────────────────────────────┘ └─────────────┘ └──────────────────┘  │
│                                                                                         │
│  [ (●) Todos: 138 ]   [ (●) Activos: 128 ]   [ (●) Invitados: 6 ]   [ (○) Inactivos: 4 ]│
│                                                                                         │
└─────────────────────────────────────────────────────────────────────────────────────────┘
```

### 2.2. Especificación de Componentes

#### A. Tarjetas de KPI Vivas (Inspiración Ramp / Stripe)
- **Contenedor**: `rounded-2xl border border-border bg-surface p-4 sm:p-5 shadow-sm transition-all duration-150 hover:shadow-md hover:border-brand/30`.
- **Etiqueta Superior**: `text-xs font-semibold uppercase tracking-wider text-muted flex items-center justify-between`.
- **Cifra Principal**: `text-3xl font-extrabold text-fg tracking-tight tabular-nums mt-1`.
- **Micro-Badge de Tendencia / Estado**:
  - *Activos*: Badge verde satinado `inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-xs font-semibold bg-success/10 text-success border border-success/20`.
  - *Invitaciones*: Badge ámbar satinado con indicador de tiempo de expiración `bg-warning/10 text-warning border border-warning/20`.
  - *Pulso vivo*: Micro-punto verde con animación sutil de ping `relative flex h-2 w-2` para indicar que el personal está marcando en tiempo real.

#### B. Barra de Búsqueda Tipo Command Palette (Inspiración Linear)
- **Input Container**: `relative flex-1 max-w-lg`.
- **Ícono**: `Search` de `lucide-react` con `size-4 text-muted absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none`.
- **Input Field**:
  - `w-full min-h-11 rounded-xl border border-input bg-surface pl-10 pr-12 text-sm text-fg placeholder:text-muted/70 transition-all duration-150`.
  - Estados: `focus:border-brand focus:ring-4 focus:ring-brand/10 focus:outline-none`.
- **Keyboard Shortcut Hint (Badge `/` o `⌘K`)**:
  - Ubicación: alineado a la derecha del input `absolute right-2.5 top-1/2 -translate-y-1/2`.
  - Estilo: `hidden sm:inline-flex items-center justify-center px-1.5 py-0.5 rounded-md border border-border bg-surface-muted text-[11px] font-mono font-medium text-muted shadow-2xs`.
  - Accesibilidad: Al pulsar la tecla `/` en cualquier punto de la página (fuera de inputs), el foco salta instantáneamente al buscador (`event.preventDefault(); inputRef.current?.focus()`).

#### C. Segmented Control de Estados (Pill-Tab Bar)
- **Contenedor**: `inline-flex items-center p-1 rounded-xl border border-border bg-surface-muted/50 backdrop-blur-xs gap-1`.
- **Pills de Filtro**:
  - Estado Inactivo: `px-3.5 py-1.5 text-xs font-semibold text-muted hover:text-fg rounded-lg transition-colors duration-150`.
  - Estado Activo: `px-3.5 py-1.5 text-xs font-bold text-fg bg-surface shadow-xs border border-border/80 rounded-lg transition-all duration-150`.
  - Conteo numérico integrado: `ml-1.5 px-1.5 py-0.2 rounded-full text-[11px] tabular-nums font-mono font-semibold` (`bg-brand-soft text-brand` si activo, `bg-surface-muted text-muted` si inactivo).

---

## 3. Refinamiento de la Tabla de Colaboradores

### 3.1. Ergonomía Visual y Altura de Filas
Para evitar el hacinamiento visual y maximizar la comodidad del analista de RRHH que escanea cientos de registros diarios:
- **Altura de Fila**: Fijada entre **48px y 52px** (`h-[52px]` en desktop, `min-h-[48px]` táctil).
- **Hover Sutil**: `transition-colors duration-150 ease-out hover:bg-surface-muted/40 cursor-pointer`.
- **Separadores**: `border-b border-border/60 last:border-b-0`.

### 3.2. Estructura de Columnas y Micro-Componentes

```
┌────────────────────────────────────────────────────────────────────────────────────────────┐
│ [ ] COLABORADOR             CÉDULA / CÓDIGO    SUCURSAL / CARGO     BIOMETRÍA     ESTADO   │
├────────────────────────────────────────────────────────────────────────────────────────────┤
│ [ ] [Avatar] Juan Pérez      001-1234567-8      Santo Domingo        [✓ Facial]   [Activo] │
│     juan.p@empresa.com      EMP-001            Cajero Principal     Ley 172-13    (En turno│
├────────────────────────────────────────────────────────────────────────────────────────────┤
│ [ ] [Avatar] Rosa Almonte    031-9876543-2      Santiago             [⏳ Pend.]   [Invit.] │
│     +1 (809) 555-0192       EMP-002            Encargada Turno      Expira 36h    (WhatsApp│
└────────────────────────────────────────────────────────────────────────────────────────────┘
```

#### A. Avatar con Presencia Viva
- **Dimensiones**: `size-9 rounded-full ring-2 ring-border/50 bg-brand-soft text-brand font-bold text-xs flex items-center justify-center relative`.
- **Fallback de Iniciales**: Algoritmo `initials(firstName, lastName)` con contraste WCAG 2.1 AA.
- **Dot de Estado en Vivo (Presencia en Turno)**:
  - Micro-círculo de `size-2.5 rounded-full ring-2 ring-surface absolute -bottom-0.5 -right-0.5`.
  - Colores: Verde esmeralda (`bg-success`) si ha marcado entrada hoy; gris neutro (`bg-muted/40`) si está fuera de turno; ámbar (`bg-warning`) si está en pausa o descanso.

#### B. Badges de Estado Satinados (Pill Tags)
Inspirados en la paleta satinada de Stripe con bordes sutiles:
- **Activo**: `bg-success/10 text-success border border-success/25 rounded-full px-2.5 py-0.5 text-xs font-semibold inline-flex items-center gap-1.5`.
- **Invitado (Enrolamiento Pendiente)**: `bg-info/10 text-info border border-info/25 rounded-full px-2.5 py-0.5 text-xs font-semibold inline-flex items-center gap-1.5`.
- **Inactivo / Baja**: `bg-surface-muted text-muted border border-border rounded-full px-2.5 py-0.5 text-xs font-semibold inline-flex items-center gap-1.5`.

#### C. Acciones Rápidas en Fila
- Al posar el cursor sobre la fila (`group-hover:opacity-100 opacity-0 transition-opacity duration-150` en desktop, visible permanente en móvil):
  - Botón de **Reenviar WhatsApp** (si está pendiente).
  - Botón de **Ver Expediente** (flecha sutil o `Eye`).
  - Botón de **Opciones** (`MoreHorizontal`).

---

## 4. Refinamiento del Drawer de Expediente Digital

### 4.1. Layout y Wireframe del Drawer Lateral

```
┌────────────────────────────────────────────────────────────────┐
│ [Banner Cover Corporativo: Sutil gradiente azul/índigo]   [ ✕ ]│
│                                                                │
│  [Avatar 64px]                                                 │
│  Carlos Manuel Rodríguez               [ Badge: Activo ]       │
│  EMP-004 · Cajero Principal · Sucursal Naco                    │
│                                                                │
│  ┌──────────┬──────────────┬──────────────┬─────────────────┐  │
│  │  Perfil  │  Documentos  │  Biometría   │  Dispositivos   │  │
│  └──────────┴──────────────┴──────────────┴─────────────────┘  │
│                                                                │
│  INFORMACIÓN LABORAL                                           │
│  ┌─────────────────────────┐  ┌──────────────────────────────┐ │
│  │ Cédula de Identidad     │  │ Fecha de Ingreso             │ │
│  │ 001-0987654-3 (Válida ✓)│  │ 15 de Enero, 2025 (1 a. 2 m.)│ │
│  └─────────────────────────┘  └──────────────────────────────┘ │
│                                                                │
│  DOCUMENTOS DIGITALIZADOS                                      │
│  ┌───────────────────────────┐ ┌─────────────────────────────┐ │
│  │ [🖼️ Anverso Cédula]       │ │ [🖼️ Reverso Cédula]         │ │
│  │ OCR verificado: 100%      │ │ Código de barras leído      │ │
│  │ [🔍 Inspeccionar]         │ │ [🔍 Inspeccionar]           │ │
│  └───────────────────────────┘ └─────────────────────────────┘ │
│                                                                │
│  [ 🔒 Desactivar Acceso ]                 [ 🖨️ Imprimir Ficha ]│
└────────────────────────────────────────────────────────────────┘
```

### 4.2. Especificaciones de Detalle

#### A. Header con Cover/Banner Corporativo
- **Cover Banner**: Altura de `h-28` con un gradiente tenue de marca `bg-gradient-to-r from-brand/15 via-brand/5 to-surface border-b border-border/40 relative overflow-hidden`.
- **Efecto de Malla Sutil**: Micro-textura geométrica SVG sutil con opacidad 0.05 para aportar textura de alta gama.
- **Avatar Superpuesto**: `size-16 rounded-2xl ring-4 ring-surface bg-surface shadow-md -mt-8 ml-6 relative z-10`.
- **Botón de Cierre**: `absolute top-3 right-3 p-2 rounded-xl bg-surface/80 backdrop-blur-xs text-muted hover:text-fg hover:bg-surface border border-border/60 transition-colors`.

#### B. Tabs Estilizados con Indicador Fluido
- **Lista de Tabs**: `flex border-b border-border px-6 gap-6 mt-4`.
- **Botón de Tab**:
  - `pb-3 text-sm font-semibold text-muted hover:text-fg relative transition-colors duration-150`.
  - Tab Activo: `text-brand font-bold after:absolute after:bottom-0 after:left-0 after:right-0 after:h-0.5 after:bg-brand after:rounded-full`.

#### C. Visores de Documentos Limpios y Ordenados
- **Tarjeta de Documento**: `rounded-xl border border-border bg-surface-muted/30 p-3 hover:border-brand/40 transition-all duration-150 group`.
- **Preview de Imagen**: `aspect-16/10 rounded-lg overflow-hidden bg-surface-muted border border-border/60 relative flex items-center justify-center`.
- **Badge Criptográfico**: `inline-flex items-center gap-1 text-[11px] font-semibold text-success bg-success/10 px-2 py-0.5 rounded-md mt-2 border border-success/20`.
- **Lightbox / Zoom Modal**: Al hacer clic en "Inspeccionar", la cédula se abre en un modal con fondo oscuro translúcido (`bg-black/75 backdrop-blur-sm`), permitiendo zoom de alta resolución para auditar la firma y foto original de la JCE.

---

## 5. Refinamiento del Modal de Invitación Rápida por WhatsApp

### 5.1. Flujo de Fricción Cero
El administrador de RRHH no debe enfrentarse a formularios largos e intimidantes. El modal prioriza el alta por **1-Click WhatsApp**:

```
┌──────────────────────────────────────────────────────────────┐
│  Invitar Nuevo Colaborador                           [ ✕ ]   │
│  Envía un enlace de auto-onboarding oficial por WhatsApp     │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  Nombres                       Apellidos                     │
│  ┌───────────────────────────┐ ┌───────────────────────────┐ │
│  │ Juan                      │ │ Pérez Gómez               │ │
│  └───────────────────────────┘ └───────────────────────────┘ │
│                                                              │
│  Teléfono WhatsApp (República Dominicana)                    │
│  ┌─────────────────────────────────────────────────────────┐ │
│  │ 🇩🇴 +1 (809)  [ 555-0192                               ] │ │
│  └─────────────────────────────────────────────────────────┘ │
│                                                              │
│  VISTA PREVIA DEL MENSAJE OFICIAL WHATSAPP                   │
│  ┌─────────────────────────────────────────────────────────┐ │
│  │ 🟢 CheckIn Dominicana · WhatsApp Oficial                │ │
│  │                                                         │ │
│  │ ¡Hola Juan! Tu empresa te invita a completar tu         │ │
│  │ registro de asistencia en CheckIn.                      │ │
│  │ Solo necesitas tu Cédula y 2 minutos:                   │ │
│  │ 🔗 https://checkin.do/onboarding/tk_9a8f...             │ │
│  │ (Válido por 48 horas · Ley 172-13)                      │ │
│  └─────────────────────────────────────────────────────────┘ │
│                                                              │
│  [ Cancelar ]                 [ 🚀 Enviar Invitación WhatsApp ]
└──────────────────────────────────────────────────────────────┘
```

### 5.2. Especificaciones de Componentes
- **Burbuja de Previsualización WhatsApp**:
  - Contenedor con estética de chat: `rounded-2xl bg-[#EFEAE2] dark:bg-[#121B22] p-4 border border-border/60`.
  - Mensaje simulado: `bg-surface rounded-xl p-3 shadow-xs max-w-sm ml-auto text-xs text-fg space-y-1.5 border border-black/5`.
  - Badge oficial: `inline-flex items-center gap-1 text-[11px] font-semibold text-[#25D366]`.
- **Botón de Acción Primaria**:
  - Estilo: `bg-[#25D366] hover:bg-[#1EBE5D] text-white font-bold rounded-xl px-5 py-2.5 shadow-sm inline-flex items-center justify-center gap-2 transition-all duration-150 active:scale-[0.98]`.
- **Feedback Inmediato de Copiado**: Al pulsar "Copiar Enlace", el botón cambia a estado de éxito con animación suave: `✓ ¡Enlace copiado al portapapeles!` durante 2,500ms.

---

## 6. Kiosco Físico y Enrolamiento OTP de Sucursal

### 6.1. Pantalla Corporativa con Malla Difusa (Ambient Mesh)
Para la tablet o pantalla compartida en recepción/sucursal, eliminamos la frialdad industrial mediante un fondo corporativo de alta gama:
- **Background**:
  - Base: `bg-bg` (`#F7F7FA` claro / `#101218` oscuro).
  - Malla difusa superior: `bg-[radial-gradient(ellipse_80%_60%_at_50%_-20%,rgba(76,59,207,0.12),transparent_70%)]`.
  - Asegura máxima concentración en el teclado y reloj sin distracciones visuales.

### 6.2. Wireframe del Kiosco de Sucursal (`/kiosk`)

```
┌────────────────────────────────────────────────────────────────────────┐
│  CheckIn WorkOS                   Santo Domingo, R.D.   [ 🔒 Ajustes ] │
│  Sucursal Bella Vista Mall        10:42:15 a. m. · Martes 8 Nov.       │
├────────────────────────────────────────────────────────────────────────┤
│                                                                        │
│          ┌──────────────────────────────────────────────────┐          │
│          │  [ ● ENTRADA ]  [ SALIDA ]  [ ALMUERZO ]  [ RETORNO ]        │
│          └──────────────────────────────────────────────────┘          │
│                                                                        │
│       CÁMARA DE VALIDACIÓN                TECLADO TÁCTIL ERGONÓMICO    │
│    ┌─────────────────────────┐           ┌───────┬───────┬───────┐     │
│    │                         │           │   1   │   2   │   3   │     │
│    │     [ Marco Facial ]    │           ├───────┼───────┼───────┤     │
│    │     Detección Pasiva    │           │   4   │   5   │   6   │     │
│    │                         │           ├───────┼───────┼───────┤     │
│    │   [● Rostro Detectado]  │           │   7   │   8   │   9   │     │
│    └─────────────────────────┘           ├───────┼───────┼───────┤     │
│      Código: [ 1042        ]             │   ⌫   │   0   │   ✓   │     │
│      PIN:    [ • • • •     ]             └───────┴───────┴───────┘     │
│                                                                        │
│    [ ✓ Marcaje Exitoso: Carlos Rodríguez · Turno Iniciado 10:42 AM ]   │
│    (La pantalla se reiniciará en 3 segundos...)                        │
└────────────────────────────────────────────────────────────────────────┘
```

### 6.3. Enrolamiento Rápido por OTP de 6 Dígitos (`/kiosk/pair`)

```
┌────────────────────────────────────────────────────────────────────────┐
│                                                                        │
│                      Vincular Terminal de Quiosco                      │
│     Digita el código de 6 dígitos generado en el panel administrativo  │
│                                                                        │
│               ┌───┐   ┌───┐   ┌───┐   ┌───┐   ┌───┐   ┌───┐            │
│               │ 8 │   │ 4 │   │ 2 │   │ 0 │   │ 9 │   │ 1 │            │
│               └───┘   └───┘   └───┘   └───┘   └───┘   └───┘            │
│                                                                        │
│                          ┌───┬───┬───┐                                 │
│                          │ 1 │ 2 │ 3 │                                 │
│                          ├───┼───┼───┤                                 │
│                          │ 4 │ 5 │ 6 │                                 │
│                          ├───┼───┼───┤                                 │
│                          │ 7 │ 8 │ 9 │                                 │
│                          ├───┼───┼───┤                                 │
│                          │ ⌫ │ 0 │ → │                                 │
│                          └───┴───┴───┘                                 │
│                                                                        │
│             [✓ Conexión segura · Token efímero de 10 min]             │
└────────────────────────────────────────────────────────────────────────┘
```

#### Especificaciones del Teclado Táctil y Cajas OTP:
- **Cajas de Dígitos OTP**:
  - `size-14 sm:size-16 rounded-2xl border-2 border-border bg-surface text-2xl font-extrabold font-mono text-fg flex items-center justify-center transition-all duration-150`.
  - Caja activa / con dígito: `border-brand ring-4 ring-brand/15 bg-surface shadow-sm`.
- **Teclas Numéricas Táctiles**:
  - Dimensiones: Mínimo **64x64px** en tablets (`w-20 h-16 sm:w-24 sm:h-20`).
  - Superficie: `rounded-2xl border border-border/80 bg-surface text-2xl font-bold text-fg shadow-xs hover:bg-surface-muted active:scale-95 active:bg-brand-soft active:text-brand transition-all duration-100 flex items-center justify-center select-none`.
  - Sonido / Vibración táctil (Haptic feedback): `navigator.vibrate?.(10)` en dispositivos soportados.

---

## 7. Matriz de Estados de Componentes (Design System Checklist)

Para que el equipo de frontend desarrolle con cero ambigüedades, todos los componentes interactivos respetan la siguiente matriz de estados:

| Componente | Default | Hover | Active / Focus | Disabled | Loading | Success / Error |
|---|---|---|---|---|---|---|
| **Buscador Command** | `border-input bg-surface` | `border-muted text-fg` | `border-brand ring-4 ring-brand/10` | `opacity-50 cursor-not-allowed` | Spinner sutil a la derecha | Icono `Check` o borde rojo |
| **Pill Tag Estado** | `bg-[color]/10 text-[color]` | `bg-[color]/15` | `ring-2 ring-[color]/40` | `opacity-60` | Micro-pulso opaco | Animación de entrada satinada |
| **Fila de Tabla** | `bg-surface border-b border-border/60` | `bg-surface-muted/40 transition-colors` | `bg-brand-soft/20` | `opacity-40` | Skeleton shimmer `h-12 w-full` | Resalte temporal verde de 2s |
| **Tecla Pad Numérico** | `bg-surface border border-border` | `bg-surface-muted` | `scale-95 bg-brand-soft text-brand` | `pointer-events-none opacity-40` | Spinner en tecla de confirmar | Destello verde / vibración |
| **Drawer Lateral** | Oculto fuera de pantalla `translate-x-full` | — | Visible `translate-x-0 transition-transform duration-250` | — | Skeleton en panel interior | Alertas de guardado con dismiss |

---

## 8. Cumplimiento de Accesibilidad WCAG 2.1 Nivel AA

1. **Ratios de Contraste Cromatico**:
   - Texto principal y cifras contra fondo de tarjeta: **$\ge 7:1$** (Excede estándar AA de 4.5:1).
   - Texto secundario y etiquetas de metadatos: **$\ge 4.6:1$**.
   - Bordes de inputs, botones secundarios y foco: **$\ge 3.1:1$**.
2. **Navegación Completa por Teclado**:
   - `Tab` y `Shift + Tab` recorren la tabla de forma lógica.
   - Atajo de teclado `/` enfoca el buscador; `Esc` limpia el filtro o cierra modales/drawers.
   - `Enter` y `Espacio` activan botones y toggles accesibles con roles ARIA explícitos (`role="tab"`, `role="dialog"`, `aria-expanded`, `aria-selected`).
3. **Reducción de Movimiento (Prefers-Reduced-Motion)**:
   - Toda transición se acoge a `@media (prefers-reduced-motion: reduce) { transition: none !important; animation: none !important; }`.

---

## 9. Instrucciones de Handoff para el Equipo de Desarrollo

1. **Arquitectura y Frontend Dev**:
   - Adoptar los componentes de layout y clases de Tailwind CSS documentados en esta especificación.
   - Mantener las variables semánticas ya existentes en `src/app/globals.css` (`--bg`, `--surface`, `--surface-muted`, `--fg`, `--muted`, `--border`, `--brand`, `--success`, `--warning`, `--error`).
2. **Pruebas y QA Engineer**:
   - Verificar contraste automatizado en `src/lib/ui/contrast.test.ts`.
   - Verificar atajo de teclado `/` y foco atrapado en modales (`nuevo-colaborador-modal.tsx` y `expediente-drawer.tsx`).
3. **Gobernanza**:
   - Especificación persistida y vinculada a la memoria del proyecto en Obsidian.
