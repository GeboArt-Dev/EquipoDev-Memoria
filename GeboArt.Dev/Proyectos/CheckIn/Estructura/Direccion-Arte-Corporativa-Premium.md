---
tipo: direccion-arte
proyecto: "CheckIn"
etapa_respira: "Estructura"
estado: "completado"
fecha: "2026-11-08"
autor: "Creative Director & Art Director (Tête Creative Agency)"
referencias:
  - "[[Inicio]]"
  - "[[Estructura/Narrativa-y-UX]]"
  - "[[Documentacion/design-system/checkin/MASTER]]"
tags: ["CheckIn", "direccion-arte", "sistema-visual", "linear", "stripe", "ramp", "agendrix", "apple-for-work", "b2b-corporativo"]
---

# Dirección de Arte & Sistema Visual Corporativo Elevado — CheckIn

## 1. Diagnóstico Creativo y Calibración Epistémica

La interfaz actual de CheckIn cumple con la pulcritud utilitaria requerida por el Código de Trabajo dominicano, pero adolece de una rigidez visual que la aproxima a un software administrativo genérico en lugar de proyectar la solidez, refinamiento y deseo aspiracional de una suite SaaS corporativa de clase mundial `[Seguro]`. En el segmento B2B, los compradores corporativos (CFOs, Directores de RRHH y Gerentes de Operaciones de retail y banca) evalúan la confiabilidad, seguridad y modernidad de un proveedor a través de la precisión de sus terminaciones visuales y la comodidad ergonómica de su entorno de trabajo diario `[Seguro]`. La elevación estética hacia los estándares de Linear, Stripe y Ramp no constituye un ornamento cosmético, sino un habilitador directo de autoridad comercial y retención operativa: una experiencia visual de alta gama reduce la fatiga cognitiva del operador, elimina la percepción de vigilancia coercitiva en el colaborador y legitima un ticket de suscripción superior (ARPU premium) frente a competidores locales obsoletos `[Seguro]`.

La transición estética debe operar bajo tres principios rectores:
1. **Precisión Geométrica Silenciosa**: Cada borde, separación y contraste debe sentirse calibrado al píxel, eliminando sombras pesadas o bordes toscos que generan ruido visual `[Seguro]`.
2. **Sobriedad Comercial Satinada**: Los estados semánticos (activo, tardanza, ausencia, invitado) deben transmitir certidumbre sin estridencias fluorescentes, usando tintes suaves de fondo y bordes en armonía tonal `[Seguro]`.
3. **Calidez Humana y Ergonomía Operativa**: Incorporar la generosidad espacial y la amabilidad táctil de Apple y Agendrix para que la gestión de turnos y colaboradores se perciba cómoda, accesible y fluida `[Probable]`.

---

## 2. Benchmark de Excelencia: Desconstrucción de Patrones Globales

Analizamos los cinco referentes mundiales en diseño de producto digital para destilar los códigos visuales que CheckIn adoptará en su arquitectura:

```
┌────────────────────────────────────────────────────────────────────────────────────────┐
│                        MATRIZ DE REFERENCIA ESTÉTICA GLOBAL                            │
├─────────────────┬──────────────────────────────────┬───────────────────────────────────┤
│ REFERENTE       │ PATRÓN VISUAL DESTILADO          │ TRADUCCIÓN APLICADA A CHECKIN     │
├─────────────────┼──────────────────────────────────┼───────────────────────────────────┤
│ Linear          │ • Microbordes subpíxel           │ Bordes con opacidad fina          │
│                 │ • Ring interior de 1px           │ (`border-border/60` + inset ring) │
│                 │ • Selección de fila sutil        │ en tarjetas y tablas.             │
│                 │ • Modo oscuro quirúrgico         │ Cero bordes gruesos de 2px.       │
├─────────────────┼──────────────────────────────────┼───────────────────────────────────┤
│ Stripe          │ • Grises cálidos calibrados      │ Fondos `bg-surface` nítidos con   │
│ Dashboard       │ • Sombras multicapa difusas      │ elevaciones `box-shadow` suaves   │
│                 │ • Pill badges con acento satinado│ que separan capas sin ensuciar la │
│                 │ • Tipografía tabular precisa     │ vista en dashboards densos.       │
├─────────────────┼──────────────────────────────────┼───────────────────────────────────┤
│ Ramp            │ • Sobriedad financiera corporativa│ Indicadores de KPI con números    │
│                 │ • Tratamiento de métricas clave  │ limpios, badges de variación      │
│                 │ • Jerarquía tipográfica estricta │ sobrios y estructura modular con  │
│                 │ • Microinteracciones de control  │ espaciado proporcional estricto.  │
├─────────────────┼──────────────────────────────────┼───────────────────────────────────┤
│ Agendrix        │ • Enfoque en la persona          │ Tarjetas de colaborador con       │
│                 │ • Tarjetas de turno limpias      │ avatares aislados, nombres        │
│                 │ • Colores pastel funcionales     │ destacados y estados de presencia │
│                 │ • Claridad para perfiles no-tech │ comprensibles en un golpe de vista│
├─────────────────┼──────────────────────────────────┼───────────────────────────────────┤
│ Apple           │ • Whitespace ergonómico          │ Drawers laterales generosos,      │
│ for Work        │ • Radios de esquina orgánicos    │ controles táctiles de 44px mínimo,│
│                 │ • Transiciones suaves            │ desenfoque de fondo sutil         │
│                 │ • Iconografía con propósito      │ (`backdrop-blur-sm`) en modales.  │
└─────────────────┴──────────────────────────────────┴───────────────────────────────────┘
```

---

## 3. Especificación del Sistema de Diseño Visual Corporativo & Comercial

### 3.1 Arquitectura Cromática & Neutrales de Alta Gama

Se preservan los tokens semánticos del sistema existente (`--bg`, `--surface`, `--fg`, `--brand`), pero se refinan sus contrastes relativos y se introducen calibraciones tonales satinadas para la versión clara y oscura:

#### Escala Neutra de Interfaz (Light & Dark)
- **Modo Claro (Light Mode)**:
  - `Canvas / Background`: `#F8F9FA` (Gris tenue, sereno, elimina el deslumbramiento del blanco puro).
  - `Card / Surface`: `#FFFFFF` (Superficie limpia, reflectiva, de máxima nitidez).
  - `Surface Subdued / Table Header`: `#F1F3F6` (Tono neutro cálido para cabeceras y contenedores secundarios).
  - `Border Primary`: `#E4E7EC` (Borde sutil, tono Slate-200 calibrado, para tarjetas e inputs).
  - `Border Subtle`: `rgba(228, 231, 236, 0.60)` (`border-border/60` para divisores internos y celdas).
  - `Text Primary`: `#0F172A` (Slate-900 con 95% negro profundo para lectura ejecutiva).
  - `Text Muted`: `#475467` (Slate-600 para metadatos, etiquetas y subtítulos, con ratio de contraste ≥ 5.2:1).

- **Modo Oscuro (Dark Mode)**:
  - `Canvas / Background`: `#0B0D13` (Negro tinta profundo con matiz cobalto, evita el gris deslavado).
  - `Card / Surface`: `#131620` (Superficie elevada con textura visual sólida).
  - `Surface Subdued`: `#1B1F2D` (Cabeceras de tabla y áreas de agrupación).
  - `Border Primary`: `#23283B` (Borde fino nítido).
  - `Border Subtle`: `rgba(35, 40, 59, 0.65)` (División interna sin brillo agresivo).
  - `Text Primary`: `#F8FAFC` (Blanco suave, no reflectivo).
  - `Text Muted`: `#94A3B8` (Slate-400 para información secundaria).

### 3.2 Acentos de Estado Semánticos Satinados

Los badges y píldoras de estado abandonan los colores chillones y adoptan la fórmula de tres capas de Stripe/Linear: **Fondo al 8-12% de opacidad + Borde satinado de 1px + Texto con contraste cromático robusto (WCAG AAA)**.

| Estado Semántico | Fondo Suave (Claro / Oscuro) | Borde Satinado | Texto Semántico | Aplicación Canónica en CheckIn |
|---|---|---|---|---|
| **Activo / Verificado** | `#ECFDF3` / `#052E16` | `#A6F4C5` / `#166534` | `#027A48` / `#4ADE80` | Colaborador en turno, cédula validada, biometría OK |
| **Invitado / En Proceso** | `#EFF8FF` / `#082F49` | `#B2DDFF` / `#0369A1` | `#175CD3` / `#60A5FA` | Invitación enviada, auto-enrolamiento pendiente, quiosco |
| **Atención / Tardanza** | `#FFFAEB` / `#451A03` | `#FEDF89` / `#92400E` | `#B54708` / `#FBBF24` | Tardanza justificada, turno próximo, advertencia legal |
| **Inactivo / Ausencia** | `#FEF3F2` / `#450A0A` | `#FECDCA` / `#991B1B` | `#B42318` / `#F87171` | Ausencia sin registrar, acceso revocado, error biométrico |
| **Pausado / Descanso** | `#F8F9FC` / `#1E202B` | `#EAECF0` / `#333749` | `#344054` / `#98A2B3` | En almuerzo / descanso, fuera de turno regular |

### 3.3 Sistema de Microbordes y Elevación Fina (Linear & Stripe Elevation)

Para lograr el aspecto premium de Stripe y Linear, CheckIn sustituye las sombras gaussianas genéricas por un sistema de doble capa con elevación física simulada:

```css
/* Elevación de Tarjeta Corporativa (Light Mode) */
box-shadow: 
  0 1px 2px 0 rgba(16, 24, 40, 0.05),
  0 1px 3px 1px rgba(16, 24, 40, 0.03);
border: 1px solid rgba(228, 231, 236, 0.85);

/* Elevación de Tarjeta Flotante / Dropdown / Modal */
box-shadow: 
  0 4px 6px -2px rgba(16, 24, 40, 0.04),
  0 12px 16px -4px rgba(16, 24, 40, 0.08);

/* Microborde Interior (Linear Style Inset Ring para Inputs y Tarjetas Activas) */
box-shadow: 
  inset 0 0 0 1px rgba(255, 255, 255, 0.12),
  0 1px 2px 0 rgba(0, 0, 0, 0.04);
```

- En Modo Oscuro, las sombras difusas desaparecen y se sustituyen por un `ring` perimetral interno de `rgba(255, 255, 255, 0.05)` combinado con `border-border/60` para delimitar volúmenes sin resplandores artificiales.

### 3.4 Jerarquía Tipográfica y Ritmo Visual

La tipografía oficial se consolida en **Hanken Grotesk**, destacando por su neutralidad técnica y excelente rendimiento en pantallas retina:

- **Títulos de Página / Módulo**: `text-xl md:text-2xl font-semibold tracking-tight text-fg`. La sobriedad corporativa exige abandonar el peso `font-black` o `extrabold` desmedido en favor de un `font-semibold` elegante y limpio.
- **Subtítulos y Metadatos Contextuales**: `text-sm font-normal text-muted tracking-normal`. Siempre acompañados de información concisa (ej. *"142 colaboradores registrados · 8 sucursales activas"*).
- **Encabezados de Tarjetas y Secciones**: `text-sm md:text-base font-semibold text-fg tracking-tight`.
- **Cifras de KPIs y Contadores**: `text-2xl md:text-3xl font-semibold tabular-nums tracking-tight text-fg`. El uso de `font-variant-numeric: tabular-nums` es **estrictamente obligatorio** para garantizar que los dígitos mantengan un ancho constante en animaciones o actualizaciones en tiempo real.
- **Etiquetas de Tabla y Badges**: `text-xs font-medium tracking-wide`.

---

## 4. Especificación de Componentes Clave

### 4.1 Tarjetas de KPI (Ramp & Stripe Model)

Las tarjetas de métricas del dashboard deben comunicar control y síntesis financiera sin saturar al usuario:

```
┌─────────────────────────────────────────────────────────────┐
│  COLABORADORES ACTIVOS                          [👥 Ícono]  │
│  128                                          ▲ +4.2% mes   │
│  98.4% puntualidad general esta quincena                   │
└─────────────────────────────────────────────────────────────┘
```

- **Estructura**:
  - Contenedor con `bg-surface rounded-xl border border-border/70 p-5 shadow-sm hover:border-brand/40 transition-colors`.
  - Fila superior: Título de la métrica en `text-xs font-medium uppercase tracking-wider text-muted` junto a un glifo de `lucide-react` de 18px en color `text-muted/80`.
  - Fila central: Cifra principal en `text-3xl font-semibold tracking-tight tabular-nums text-fg` alineada con un badge de variación suave (`bg-emerald-50 text-emerald-700 text-xs font-semibold px-2 py-0.5 rounded-full border border-emerald-200/60`).
  - Fila inferior: Texto de contexto complementario en `text-xs text-muted mt-2`.

### 4.2 Module Header & Page Title (Linear Model)

El encabezado de los módulos operativos (`/admin/colaboradores`, `/admin/dispositivos`, `/admin/turnos`) debe ser un modelo de claridad funcional:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│  Gestión de Colaboradores                    [ Exportar ]  [ + Invitar Colab ]│
│  Directorio central de colaboradores, turnos asignados y validación biométrica│
├─────────────────────────────────────────────────────────────────────────────┤
│  [ Buscar por nombre o cédula... 🔍 ]   [ Sucursal ▼ ]  [ Estado ▼ ]  [ Ver: ▦ ▤ ]│
└─────────────────────────────────────────────────────────────────────────────┘
```

- **Acciones Primarias**: Botón principal en `bg-brand hover:bg-brand-hover text-brand-contrast font-medium text-sm px-4 py-2 rounded-lg shadow-sm transition-all duration-150 active:scale-[0.98]`.
- **Acciones Secundarias**: Botón neutro en `bg-surface hover:bg-surface-muted text-fg border border-border font-medium text-sm px-3.5 py-2 rounded-lg transition-colors`.
- **Búsqueda Integrada**: Campo de input con icono integrado, atajo de teclado sutil (`⌘K` o `/`) y borde `border-border hover:border-input focus:border-brand focus:ring-1 focus:ring-brand/30`.

### 4.3 Tabla de Colaboradores de Alta Densidad (Linear Row Model)

La tabla de colaboradores es el núcleo del producto. Debe permitir escaneo visual rápido sin fatiga:

- **Cabecera de Tabla**: `bg-surface-muted/60 text-muted font-medium text-xs tracking-wider uppercase py-3 px-4 border-b border-border/80`.
- **Fila de Colaborador**:
  - Altura óptima: `py-3.5 px-4`.
  - Hover silencioso: `hover:bg-surface-muted/40 transition-colors duration-100`.
  - Borde divisorio: `border-b border-border/50`.
  - Celda 1: Checkbox de selección accesible + Avatar con anillo aislante de 2px + Nombre completo en `font-medium text-sm text-fg` + Cédula en `text-xs text-muted font-mono`.
  - Celda 2: Puesto / Departamento en `text-sm text-fg` y sucursal en `text-xs text-muted`.
  - Celda 3: Turno actual o programado con etiqueta clara.
  - Celda 4: Badge de estado de presencia satinado (ej. `En Turno`, `Ausente`, `Invitación Pendiente`).
  - Celda 5: Acciones rápidas (menú contextual `...` y botón de perfil que aparece con suavidad en hover).

### 4.4 Avatares con Anillos Aislantes (Apple & Agendrix Model)

Para evitar que los avatares se fundan visualmente con fondos oscuros o filas seleccionadas:

- **Dimensiones**: 36x36px (compacto de tabla) o 48x48px (ficha de perfil).
- **Anillo Aislante**: `ring-2 ring-surface ring-offset-0 rounded-full`. Este anillo crea un margen físico microscópico que separa la imagen o las iniciales del fondo de la tabla.
- **Fallback de Iniciales**: Fondo en `bg-brand-soft text-brand font-semibold text-xs rounded-full flex items-center justify-center`.

### 4.5 Drawer Lateral / Slide-Over (Stripe & Linear Model)

Para la consulta detallada o edición de un colaborador sin perder el contexto de la lista:

- **Fondo Desenfoque**: `backdrop-blur-[2px] bg-black/20 fixed inset-0 transition-opacity`.
- **Panel Deslizante**: Ancho de `w-full max-w-xl bg-surface border-l border-border shadow-2xl p-6 sm:p-8 flex flex-col justify-between`.
- **Header del Drawer**: Avatar grande (56px) con insignia de estado biométrico, nombre en `text-xl font-semibold text-fg`, cédula con botón de copia rápida `[001-XXXXXXX-X 📋]` y botón de cierre accesible (`ESC`).
- **Pestañas Internas**: Segmented control sobrio (`Información`, `Turnos & Asistencia`, `Biometría & Cédula`, `Auditoría`).

---

## 5. Reglas de Implementación y Gobernanza Técnica

1. **Cumplimiento Estricto de Accesibilidad (WCAG 2.1 AA/AAA)**:
   - Todo nuevo par cromático o badge de estado satinado debe someterse a validación de contraste matemático en `src/lib/ui/contrast.test.ts` con ratio ≥ 4.5:1 en texto normal y ≥ 3:1 en controles interactivos `[Seguro]`.
2. **Cero Dependencias Externas Innecesarias**:
   - No se añaden librerías pesadas de animación. Se utilizan transiciones nativas de Tailwind CSS v4 (`transition-all duration-150 ease-out`).
3. **Respeto a los Tokens Existentes**:
   - Se mantiene la compatibilidad absoluta con `globals.css` y `@theme inline`. Los refinamientos se integran a través de composiciones semánticas de clases utilitarias (`border-border/60`, `bg-surface`, `text-fg`, `shadow-sm`).
4. **Preservación del Modo Quiosco Físico**:
   - Mientras el dashboard administrativo escala a un nivel corporativo de alta densidad, la interfaz de `/marcar` y `/kiosko` preserva su dial de densidad 4, priorizando botones táctiles amplios (mínimo 56px de altura) y legibilidad a 1.5 metros de distancia `[Seguro]`.

---

## 6. Próximos Pasos Operativos

1. **UX Designer & Frontend Dev**: Implementar los refinamientos de microbordes, pill badges satinados y cabeceras en el módulo de colaboradores (`/admin/colaboradores`) y dispositivos (`/admin/dispositivos`).
2. **QA Engineer**: Validar que la suite completa de tests de contraste continúe en 100% verde sin regresiones en modo claro y oscuro.
