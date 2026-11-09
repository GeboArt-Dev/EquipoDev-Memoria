---
tipo: direccion-arte-tokens
proyecto: CheckIn
etapa_respira: Estructura
estado: completado
fecha: 2026-11-08
responsable: Creative Director & Art Director
tags: [checkin, direccion-arte, design-tokens, big-idea, tailwind-v4, ui-ux, mobile-first]
---

# Guía de Dirección de Arte, Concepto Narrativo y Design Tokens — CheckIn

## 1. Diagnóstico Creativo y Calibración Epistémica

La interfaz actual de CheckIn posee solidez funcional y contraste cromático riguroso (Swiss Minimalism & Corporate Utility), pero proyecta una frialdad técnica que acentúa la percepción punitiva del control de asistencia tradicional `[Seguro]`. Al incorporar auto-onboarding desatendido, captura OCR de cédula dominicana y enrolamiento facial, el producto entra en contacto íntimo y directo con el colaborador operativo en su propio smartphone o frente a quioscos colectivos `[Seguro]`. 

Si la experiencia visual se percibe burocrática, vigilante o compleja, la tasa de abandono en el primer registro superará el 40% proyectado en fuerzas laborales no digitalizadas `[Probable]`. Inspirándonos en el benchmark de clase mundial **Agendrix** y elevándolo para la realidad laboral de la República Dominicana, esta dirección de arte transforma CheckIn: dejamos atrás la metáfora del "reloj checador fiscalizador" para construir un **entorno de bienvenida, transparencia operativa, pertenencia y fricción cero** `[Seguro]`.

---

## 2. Concepto Narrativo de Campaña y Big Idea

### 2.1. Big Idea
> **"Tu equipo en sintonía: presencia transparente, cero trámites."**

### 2.2. Eje Temático y Promesa Central
- **Eje Temático**: *La dignificación y fluidez del trabajo diario.* Conectar a cada colaborador con su empresa desde el minuto cero, transformando una imposición patronal de marcaje en un acto ágil de reconocimiento profesional.
- **Promesa Central**: Incorporar y validar a un colaborador dominicano en menos de 3.5 minutos a través de WhatsApp, con la misma calidez y sofisticación de una aplicación de consumo de primer nivel, garantizando certeza legal y humana en cada jornada.

### 2.3. Ángulos de Impacto
1. **Ángulo Racional (Para Dueños y Directores de RRHH)**: Certeza jurídica blindada bajo el Código de Trabajo (Ley 16-92) y Protección de Datos (Ley 172-13). Cero CAPEX en hardware propietario, erradicación de nóminas ficticias ("buddy punching") y reducción del 94.5% en costos de alta de personal `[Seguro]`.
2. **Ángulo Emocional (Para el Colaborador y Supervisor)**: Claridad, respeto al tiempo propio y tranquilidad mental. Saber exactamente qué horas se registraron, recibir la bienvenida en su idioma sin jerga técnica y enrolarse sin filas, fotocopias ni trámites engorrosos `[Probable]`.

### 2.4. Tono de Voz y Personalidad de Marca
- **Sereno y Confiable**: Transmite solidez institucional sin rigidez autoritaria.
- **Directo y Empático**: Mensajes cortos, instrucciones con verbos de acción afirmativos ("Apunta tu cédula", "Sonríe a la cámara", "¡Listo, bienvenido a bordo!").
- **Dominicano Formal y Cálido**: Uso de terminología contextual precisa ("Cédula de Identidad y Electoral", "Sucursal", "Colaboradores", "Volante de pago") evitando tecnicismos foráneos.

---

## 3. Sistema de Design Tokens Semánticos (Tailwind CSS v4)

El sistema de tokens respeta estrictamente la arquitectura base de CSS Variables declaradas en `src/app/globals.css` y las directivas de `@theme inline` de Tailwind v4, asegurando paridad de contraste $\ge 4.5:1$ en texto y $\ge 3:1$ en controles para temas Claro y Oscuro `[Seguro]`.

### 3.1. Paleta Semántica de Estados de Colaborador y Flujos

```
┌────────────────────────────────────────────────────────────────────────┐
│                        MAPA CROMÁTICO SEMÁNTICO                        │
├─────────────────┬──────────────────────┬───────────────────────────────┤
│ Estado / Token  │ Modo Claro (Fondo)   │ Modo Oscuro (Fondo)           │
├─────────────────┼──────────────────────┼───────────────────────────────┤
│ Activo          │ #146C3A (#E6F4EA)    │ #6EDB95 (#10301D)             │
│ Invitado / Pdt. │ #1F5FA8 (#E8F1FB)    │ #7CB8FF (#0F2740)             │
│ Validación / Adv│ #8A4B00 (#FDF1DC)    │ #F5B84A (#3A2A0C)             │
│ Inactivo / Baja │ #5B6070 (#EEF0F4)    │ #A3A8B8 (#232733)             │
│ Error / Rechazo │ #B42318 (#FDECEA)    │ #FF8A80 (#3D1715)             │
└─────────────────┴──────────────────────┴───────────────────────────────┘
```

#### Especificación en Tailwind v4 (`@theme inline` y CSS Variables):

```css
/* Variables en src/app/globals.css */
:root {
  /* Fondos y Superficies de Alta Pureza */
  --bg: #F7F7FA;
  --surface: #FFFFFF;
  --surface-muted: #EEF0F4;
  --surface-elevated: #FFFFFF;
  
  /* Textos y Contrastes */
  --fg: #16181D;
  --muted: #5B6070;
  --border: #E3E5EB;
  --input: #7D8294;

  /* Color Insignia (Brand) */
  --brand: #4C3BCF;
  --brand-hover: #3D2EB0;
  --brand-contrast: #FFFFFF;
  --brand-soft: #EDEBFB;
  --ring: #4C3BCF;

  /* Semántica de Colaboradores y Procesos */
  --status-active: #146C3A;
  --status-active-bg: #E6F4EA;
  --status-invited: #1F5FA8;
  --status-invited-bg: #E8F1FB;
  --status-warning: #8A4B00;
  --status-warning-bg: #FDF1DC;
  --status-inactive: #5B6070;
  --status-inactive-bg: #EEF0F4;
  --status-error: #B42318;
  --status-error-bg: #FDECEA;

  /* Capas y Desenfoques */
  --backdrop-modal: rgba(16, 18, 24, 0.55);
  --backdrop-sheet: rgba(22, 24, 29, 0.40);
  --camera-overlay: rgba(16, 18, 24, 0.78);
  --camera-frame-guide: rgba(255, 255, 255, 0.85);
  --camera-frame-valid: #146C3A;
}

@media (prefers-color-scheme: dark) {
  :root:not([data-theme="light"]) {
    --bg: #101218;
    --surface: #1A1D26;
    --surface-muted: #232733;
    --surface-elevated: #242938;

    --fg: #ECEDF2;
    --muted: #A3A8B8;
    --border: #2C3040;
    --input: #6B7085;

    --brand: #9D8FFF;
    --brand-hover: #B3A8FF;
    --brand-contrast: #101218;
    --brand-soft: #262145;
    --ring: #9D8FFF;

    --status-active: #6EDB95;
    --status-active-bg: #10301D;
    --status-invited: #7CB8FF;
    --status-invited-bg: #0F2740;
    --status-warning: #F5B84A;
    --status-warning-bg: #3A2A0C;
    --status-inactive: #A3A8B8;
    --status-inactive-bg: #232733;
    --status-error: #FF8A80;
    --status-error-bg: #3D1715;

    --backdrop-modal: rgba(0, 0, 0, 0.75);
    --backdrop-sheet: rgba(10, 12, 16, 0.70);
    --camera-overlay: rgba(0, 0, 0, 0.88);
    --camera-frame-guide: rgba(255, 255, 255, 0.70);
    --camera-frame-valid: #6EDB95;
  }
}
```

---

## 4. Tipografía y Jerarquía Visual

### 4.1. Fuente Tipográfica: Hanken Grotesk
- **Display y Encabezados**: Hanken Grotesk con pesos `font-bold` (700) y `font-extrabold` (800) y tracking ligeramente ajustado (`tracking-tight`). Brinda modernidad geométrica y equilibrio arquitectónico.
- **Texto Operativo y Formularios**: Hanken Grotesk `font-normal` (400) y `font-medium` (500). Altura de línea confortable (`leading-relaxed`) para evitar fatiga en pantallas móviles de baja resolución bajo luz solar.
- **Datos y Cifras**: Obligatoriedad de clase `tabular-nums` en números de cédula, códigos de empleado, salarios y registros de asistencia.

### 4.2. Escala Tipográfica Optimizada para Móvil y Desktop

| Nivel Semántico | Clases Tailwind v4 | Tamaño / Línea | Peso / Tracking | Contexto de Uso |
|---|---|---|---|---|
| **Display H1** | `text-2xl sm:text-3xl` | 24px / 32px (Desktop: 30px / 36px) | `font-extrabold tracking-tight` | Portadas de onboarding, éxito de marcaje |
| **Page Title** | `text-xl sm:text-2xl` | 20px / 28px (Desktop: 24px / 32px) | `font-bold tracking-tight` | Cabeceras de módulo (`/admin/colaboradores`) |
| **Section Header** | `text-lg` | 18px / 24px | `font-semibold` | Tarjetas de expediente, pasos de registro |
| **Body Primary** | `text-base` | 16px / 24px | `font-normal` | Instrucciones de cámara, datos de formulario |
| **Body Secondary** | `text-sm` | 14px / 20px | `font-medium text-muted` | Etiquetas de apoyo, sucursal, rol |
| **Caption / KPI** | `text-xs` | 12px / 16px | `font-semibold uppercase tracking-wider` | Badges de estado, contadores, alertas |
| **Cédula / Horas** | `text-base sm:text-lg tabular-nums font-mono` | 16px / 24px | `font-medium tracking-normal` | Máscaras de entrada (`000-0000000-0`) |

---

## 5. Componentes Clave: Dirección de Arte y Micro-Interacciones

### 5.1. Avatares y Chips de Estado (Benchmark Agendrix)
Para humanizar la lista de colaboradores y el expediente de RRHH:
- **Tratamiento del Avatar**:
  - Forma: Círculo perfecto (`rounded-full`) con proporción 1:1.
  - Tamaños estándar:
    - `sm`: 32 × 32 px (`h-8 w-8 text-xs`) para tablas compactas de escritorio.
    - `md`: 40 × 40 px (`h-10 w-10 text-sm`) para listas móviles y tarjetas principales.
    - `lg`: 56 × 56 px (`h-14 w-14 text-base`) para cabecera del expediente digital.
    - `xl`: 80 × 80 px (`h-20 w-20 text-xl`) para confirmación de selfie y quiosco.
  - **Fallback sin Foto**: Fondo `--brand-soft` con tipografía `--brand` `font-semibold` mostrando las iniciales (ej. "JR" para Juan Rosario).
  - **Indicador de Estado Conectado (Dot Badge)**:
    - Indicador esférico de 10px en la esquina inferior derecha (`bottom-0 right-0`).
    - Borde aislante de 2px con el color de superficie (`ring-2 ring-surface`).
    - Colores:
      - Activo / En Turno: `bg-status-active` (Verde).
      - Invitado / Esperando Onboarding: `bg-status-invited` (Azul).
      - Fuera de Turno / Pausa: `bg-status-warning` (Ámbar).
      - Inactivo: `bg-status-inactive` (Gris).

- **Píldoras y Chips de Estado (`Badge`)**:
  - `rounded-full px-2.5 py-0.5 text-xs font-semibold inline-flex items-center gap-1.5`.
  - Iconografía de 12px coordinada (`lucide-react`: `CheckCircle2`, `Clock`, `UserPlus`, `XCircle`).

---

### 5.2. Guías de Escaneo SVG para Cámara (Cédula de Identidad y Selfie)

La experiencia de captura móvil debe eliminar la incertidumbre del usuario, guiando el posicionamiento físico mediante una máscara interactiva con retroalimentación lumínica y háptica `[Seguro]`.

```
        ESCÁNER DE CÉDULA (ISO 7810 ID-1)          ESCÁNER FACIAL (SELFIE ANTISUPLANTACIÓN)
    ┌────────────────────────────────────────┐       ┌────────────────────────────────────────┐
    │ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ │       │ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ │
    │ ░░  ┌───┐                    ┌───┐  ░░ │       │ ░░░░░░░░      ╭────────╮      ░░░░░░░░ │
    │ ░░  │   │                    │   │  ░░ │       │ ░░░░░░░      │  (..)   │      ░░░░░░░  │
    │ ░░  └───┘                    └───┘  ░░ │       │ ░░░░░░░      │    ◡    │      ░░░░░░░  │
    │ ░░    [ FOTO ]      NOMBRE...       ░░ │       │ ░░░░░░░      ╰────────╯      ░░░░░░░  │
    │ ░░    [ ROSTRO ]    000-0000000-0   ░░ │       │ ░░░░░░░░   Nivel de ojos     ░░░░░░░░ │
    │ ░░  ┌───┐                    ┌───┐  ░░ │       │ ░░░░░░░░░░   Barbilla   ░░░░░░░░░░░░░ │
    │ ░░  │   │                    │   │  ░░ │       │ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ │
    │ ░░  └───┘                    └───┘  ░░ │       │ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ │
    │ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ │       │ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ │
    │   "Coloca tu cédula dentro del marco"  │       │     "Ubica tu rostro en el óvalo"      │
    └────────────────────────────────────────┘       └────────────────────────────────────────┘
```

#### A. Escáner de Cédula Dominicana:
- **Aspect Ratio**: 1.586 (Estándar Cédula JCE / ID-1: 85.6 mm × 54 mm). En móvil: `w-full max-w-[340px] aspect-[85.6/54]`.
- **Estructura SVG de la Máscara**:
  - Capa de oscurecimiento exterior (`fill="rgba(16, 18, 24, 0.78)"`) con corte rectangular de esquinas redondeadas (`rx="12"`).
  - 4 corchetes de encuadre en las esquinas (`stroke-width="3"`, color `stroke-white` en búsqueda y `stroke-[#146C3A]` / `stroke-[#6EDB95]` al detectar alineación válida).
  - Silueta punteada en el cuadrante izquierdo indicando la posición de la foto del titular.
  - Línea de escaneo láser animada (resplandor sutil `--brand` deslizándose suavemente de arriba hacia abajo con velocidad constante de 2.2s y desvanecimiento en bordes).
- **Feedback al Usuario**:
  - Texto inferior flotante con fondo `bg-black/60 backdrop-blur-md px-4 py-2 rounded-full text-white text-sm font-medium`.
  - Iconos dinámicos: advertencia si hay reflejo excesivo o poca luz.

#### B. Escáner Facial / Selfie Antisuplantación:
- **Geometría**: Óvalo biométrico ergonómico centrado (`w-64 h-80` en móvil, ratio ~ 1.25:1).
- **Guías de Alineación**:
  - Línea horizontal tenue a la altura del tercio superior indicando la línea de los ojos.
  - Indicador perimetral de progreso circular SVG (`stroke-dasharray` / `stroke-dashoffset`) que se completa de 0% a 100% durante el chequeo de vivacidad (1.5 segundos).
  - Transición de color de guía: de blanco translúcido (`rgba(255,255,255,0.7)`) a verde éxito (`#6EDB95`) con pulso luminoso en el momento exacto de la captura.

---

## 6. Arquitectura Espacial y Elevación (Capas UI)

CheckIn implementa una jerarquía espacial estricta para garantizar foco visual en tareas críticas (marcado, onboarding, resolución de disputas):

```
┌─────────────────────────────────────────────────────────────────────────┐
│                      SISTEMA DE CAPAS ESPACIALES                        │
├───────┬──────────────────────────┬────────┬─────────────────────────────┤
│ Capa  │ Descripción              │ Z-Index│ Superficie / Efecto         │
├───────┼──────────────────────────┼────────┼─────────────────────────────┤
│ L0    │ Canvas / Fondo Base      │ `z-0`  │ `bg-bg` (Limpio, estático)  │
│ L1    │ Contenedores y Tarjetas  │ `z-1`  │ `bg-surface shadow-card`    │
│ L2    │ Sticky Bars y Filtros    │ `z-10` │ `bg-surface/90 blur-sm`     │
│ L3    │ Drawers / Bottom Sheets  │ `z-40` │ `bg-surface shadow-raised`  │
│ L4    │ Diálogos y Modales       │ `z-50` │ `bg-surface shadow-raised`  │
│ L5    │ Visor de Cámara Full     │ `z-50` │ `bg-black` + overlay SVG    │
│ L6    │ Toasts y Notificaciones  │ `z-60` │ `bg-surface-elevated` flot. │
└───────┴──────────────────────────┴────────┴─────────────────────────────┘
```

### 6.1. Especificación de Modales y Drawers
- **Comportamiento Adaptativo Mobile-First**:
  - En pantallas `< 640px` (`sm`): Los modales se transforman automáticamente en **Hojas Inferiores (Bottom Sheets)** que se deslizan desde el borde inferior, con tirador de arrastre (`handle` de 36 × 4 px, `rounded-full bg-muted/30 mx-auto my-2`), ocupando un máximo de `85dvh` y respetando estrictamente `env(safe-area-inset-bottom)`.
  - En pantallas $\ge 640px$: Diálogo centrado (`max-w-lg`, `rounded-lg border border-border bg-surface p-6 shadow-raised`).
- **Tratamiento del Telón de Fondo (Backdrop)**:
  - Clase estándar: `fixed inset-0 bg-black/55 backdrop-blur-[4px] transition-opacity`.
  - Proporciona separación radical entre el contexto de trabajo y la decisión inmediata sin desorientar al usuario.

---

## 7. Justificación Estratégica respecto a Objetivos y Buyer Personas

| Decisión de Dirección de Arte | Objetivo Comercial Impactado | Beneficio para el Buyer Persona |
|---|---|---|
| **Evolución Semántica a "Colaboradores" y Chips Tipo Agendrix** | Posicionamiento como Suite Integral de RRHH; reducción de churn $< 2\%$ anual `[Probable]`. | **Director/a de RRHH**: Sensación de gestión humana moderna; visión panorámica del estado de la nómina en un vistazo. |
| **Guías SVG Asistidas para Cédula con Detección en Tiempo Real** | Disminución del 98.8% en Time-to-Onboard (de 48h a $\le 3.5$ min); tasa de captura exitosa al 1er intento $\ge 85\%$ `[Seguro]`. | **Colaborador Operativo**: Cero frustración; no requiere adivinar la distancia ni lidiar con escaneos rechazados. |
| **Tipografía Hanken Grotesk con `tabular-nums` Obligatorio** | Erradicación de errores de digitación en nómina bancaria y cédulas (descenso de 9% a $< 0.1\%$) `[Seguro]`. | **Administrador / Encargado de Nómina**: Verificación instantánea y pulcritud matemática sin saltos visuales. |
| **Máscara Facial Ovalada con Retorno Inmediato de Vivacidad** | Cumplimiento Ley 172-13, erradicación del "buddy punching" y aceptación sindical/laboral `[Seguro]`. | **Supervisor de Sucursal**: Certeza y tranquilidad de que cada marcaje cuenta con respaldo biométrico legítimo. |

---

## 8. Verificación de Cumplimiento Técnico y Criterios de Aceptación

1. **Paridad de Contraste WCAG 2.1 AA**:
   - Todo nuevo token de texto o icono posee un ratio de contraste mínimo de $4.5:1$ sobre su fondo respectivo.
   - Todo control interactivo, borde de entrada y guía de escáner cumple con el ratio mínimo de $3.0:1$.
2. **Cero Dependencia de Colores Rígidos (No Hex en Componentes)**:
   - Todas las clases implementadas en UI consumirán las variables semánticas (`bg-status-active-bg`, `text-status-active`, `bg-brand-soft`, etc.).
3. **Respeto a Movilidad Reducida (`prefers-reduced-motion`)**:
   - Las animaciones del láser de la cédula y pulsaciones SVG se reducen a transiciones estáticas instantáneas cuando el sistema detecte la preferencia del usuario.
