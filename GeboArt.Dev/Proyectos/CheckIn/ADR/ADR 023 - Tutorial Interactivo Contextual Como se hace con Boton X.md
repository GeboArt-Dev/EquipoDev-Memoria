---
tags:
  - CheckIn
  - adr
tipo: adr
proyecto: CheckIn
numero: "023"
estado: propuesto
aprobado_por: "Pendiente de aprobacion del Dueño"
fecha: 2026-11-17
p0_backlog: 1
normativa_laboral: "N/A (Capa de Onboarding y UX de Friccion Cero)"
referencia: "[[CheckIn]]"
spec_origen: "[[Spec - Tutorial-Interactivo-Contextual-Como-se-hace]]"
---

# ADR 023: Tutorial Interactivo Contextual ("¿Cómo se hace?") con Botón X de Cierre

- **Estado**: Propuesto (en espera de autorización del Dueño)
- **Fecha**: 2026-11-17
- **Proyecto**: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog P0]]
- **Dominio**: Experiencia de Usuario (UX), Onboarding Interactivo, Resalte Contextual de DOM, Modo Sandbox de Práctica
- **Referencia Canónica de Diseño**: Mockup contextual oficial de CheckIn (`media_1794955560723_7de7bce7.png`)

---

## 1. Contexto y Diagnóstico Epistémico

- `[Seguro]` La adopción y autogestión de CheckIn por parte de gerentes de sucursal, supervisores y encargados de RRHH en la República Dominicana se ve afectada por la curva de aprendizaje inicial en flujos multifactoriales (asignación de turnos semanales, alta de colaboradores con Cédula dominicana, cálculo de nómina quincenal bajo el Art. 222 CT, cortes diarios y vinculación de terminales quiosco mediante QR/OTP).
- `[Seguro]` El Product Owner especificó el requerimiento mandatorio de un botón contextual de cabecera `(?) ¿Cómo se hace?` que identifica automáticamente la pantalla administrativa activa y presenta un modal centrado de bienvenida con dos vías de acción: **"Practicar sin guardar"** (modo simulación/sandbox) y **"Hacerlo de verdad"** (asistencia paso a paso sobre controles reales).
- `[Seguro]` **Requisito mandatorio del Dueño:** El modal de bienvenida debe incorporar un botón **X** en la esquina superior derecha como primitiva accesible de cierre inmediato; queda **terminantemente prohibido incluir ningún botón textual inferior "Salir"**, eliminando duplicidades y dudas operativas observadas en iteraciones preliminares.
- `[Probable]` Una arquitectura desacoplada basada en un catálogo declarativo (`tour-catalog.ts`), estado reactivo nativo en React 19 (`tour-store.tsx`) y spotlight con máscara SVG/backdrop perimetral montado en React Portal permitirá una latencia de apertura/cierre $\le 50\text{ ms}$ sin incorporar librerías externas pesadas ni recargar la base de datos de producción.
- `[Especulando]` La disponibilidad de asistencia interactiva en el punto de necesidad reducirá en más de un 40% los tickets de soporte de primer nivel en clientes corporativos nuevos durante su primer mes de operación.

---

## 2. Decisión Arquitectónica

Se aprueba la implementación de un **Subsistema Ligero de Tours Guiados Contextuales** en tres capas desacopladas, ejecutado íntegramente en el cliente y sin persistencia en el backend:

```mermaid
flowchart TD
    subgraph UI_Triggers ["1. Puntos de Entrada de UI"]
        PH["PageHeader (/admin/*)"] -->|Renderiza condicional| TRIG["GuidedTourTrigger\n'(?) ¿Cómo se hace?'"]
        TB["Topbar (Móvil / Acceso Global)"] -.->|Fallback opcional| TRIG
    end

    subgraph State_Management ["2. Motor de Tours y Estado Reactivo (Cliente)"]
        TRIG -->|Click| STORE["useGuidedTour() / TourProvider\n(src/lib/guided-tour/tour-store.tsx)"]
        PATH["usePathname()"] -->|Ruta actual| CAT["tour-catalog.ts\n(Mapeo declarativo de rutas y pasos)"]
        CAT --> STORE
        STORE -->|Persistencia local| LS[("localStorage\ncheckin_tour_completed_<id>")]
    end

    subgraph Presentation_Layer ["3. Capa de Presentación e Interacción"]
        STORE -->|isWelcomeOpen| MODAL["GuidedTourModal\n- Título contextual\n- Subtítulo explicativo\n- Botón X superior derecho\n(SIN botón 'Salir' inferior)\n- Botón 'Practicar sin guardar'\n- Botón 'Hacerlo de verdad'"]
        
        STORE -->|isTourActive| SPOTLIGHT["GuidedTourSpotlight & Overlay\n- Resalte perimetral SVG / Box-shadow\n- Tooltip flotante con auto-posicionamiento\n- Contador de pasos (Paso X de Y)\n- Botón Siguiente / Finalizar\n- Botón X de cancelación inmediata\n- Tecla Escape listener"]
        
        STORE -->|mode === 'practice'| BANNER["GuidedTourPracticeBanner\n- Banner flotante: [Modo Práctica]\n- Interceptor de mutations (0 POST a API)\n- Toast de felicitación final"]
    end
```

### 2.1 Componentes del Subsistema

1. **Catálogo Declarativo Modular (`src/lib/guided-tour/tour-catalog.ts`)**:
   - Mapea de forma determinista la ruta URL activa (`/admin/turnos`, `/admin/colaboradores`, etc.) a una definición de tour (`TourDefinition`).
   - Define los pasos atómicos con selectores estables basados en atributos semánticos `[data-tour="..."]` para desacoplar el motor del árbol de clases CSS.
   - Proporciona fallbacks elegantes si un elemento DOM objetivo no está montado (el spotlight no crashea, muestra el paso en modo tarjeta flotante de ayuda contextual general).

2. **Store Reactivo de Tours (`src/lib/guided-tour/tour-store.tsx`)**:
   - Gestiona el estado reactivo (`activeTour`, `currentStepIndex`, `mode`, `isOpen`, `completedTours`).
   - Sincroniza el estado de tours completados con `localStorage` (`checkin_tour_completed_<tourId>`).
   - Maneja los atajos de teclado globales (tecla `Escape` para cancelar el tour en cualquier punto).

3. **Modal de Bienvenida Canónico (`src/components/ui/guided-tour/guided-tour-modal.tsx`)**:
   - Implementa exactamente la anatomía del diseño de referencia:
     - **Título Contextual**: En `/admin/turnos` ➔ "Agregar un empleado", en `/admin/colaboradores` ➔ "Alta de colaborador", etc.
     - **Subtítulo**: *"Le señalo en la pantalla real qué tocar."*
     - **Botón Primario (Dark Destacado)**: `👁️ Practicar sin guardar` (activa el modo simulación).
     - **Botón Secundario (Light con Borde)**: `▶️ Hacerlo de verdad` (activa el modo en vivo).
     - **Botón X Superior Derecho**: Primitiva accesible de cierre con `aria-label="Cerrar tutorial"` y tamaño mínimo táctil de 44x44 px.
     - **Exclusión Estricta**: Ningún botón textual "Salir" en el cuerpo o pie del modal.

4. **Overlay y Spotlight Flotante (`src/components/ui/guided-tour/guided-tour-spotlight.tsx`)**:
   - Renderizado en `document.body` mediante React Portal.
   - Máscara oscurecida con recorte suave alrededor del elemento referenciado por `targetSelector`.
   - Tooltip inteligente que calcula su posición (`top`, `bottom`, `left`, `right`) considerando los bordes del viewport y respetando el safe area móvil.
   - Indicador de progreso legible (ej. "Paso 1 de 4").
   - Botón de cierre **X** en la tarjeta flotante y botón "Siguiente" / "Finalizar".

5. **Sandbox de Práctica sin Guardar (`src/components/ui/guided-tour/practice-interceptor.tsx`)**:
   - Cuando `mode === 'practice'`, se despliega una barra superior informativa: `[Modo Práctica - Los cambios no se guardan]`.
   - Se interceptan los eventos de envío de formulario dentro de los elementos bajo tour, impidiendo la emisión de solicitudes HTTP de mutación (`POST`, `PUT`, `PATCH`, `DELETE`) hacia la API de CheckIn.
   - Al finalizar el flujo de práctica, se emite un diálogo/toast de felicitación: *"¡Excelente! Has completado la práctica sin alterar datos. ¿Deseas hacerlo de verdad ahora?"*, con botón de cambio inmediato a "Hacerlo de verdad".

---

## 3. Decisión de Stack Visual y UI (Features con Interfaz)

- **Librería de Componentes UI**: **Tailwind CSS 4** con clases canónicas del Design System de CheckIn (inspirado en FlyonUI). No se añaden librerías externas de tours (Driver.js, Shepherd.js o Joyride) para mantener el bundle ultra liviano, evitar incompatibilidades con React 19 y tener control absoluto del DOM y accesibilidad.
- **Suite de Iconografía Vectorial**: `lucide-react` (paquete ya instalado en el proyecto):
  - `HelpCircle` / `CircleHelp`: Icono para el botón disparador `(?) ¿Cómo se hace?`.
  - `Eye`: Icono para la opción "Practicar sin guardar".
  - `PlayCircle`: Icono para la opción "Hacerlo de verdad".
  - `X`: Icono para los botones de cierre superior del modal y de los tooltips.
  - `Sparkles` / `CheckCircle2`: Iconos para la felicitación de práctica exitosa.
- **Layout Shell e Integración**:
  - `PageHeader` (`src/components/ui/page-header.tsx`): Se extiende para incorporar automáticamente el botón `GuidedTourTrigger` a la derecha de las acciones del módulo.
  - Soporte en `AdminLayout` mediante `GuidedTourProvider` que envuelve las páginas de administración.
- **Soporte Dual Tema Claro y Oscuro**:
  - Modal: `bg-surface text-fg border-border/80 shadow-raised`.
  - Botón Práctica: Fondo oscuro de alto contraste (`bg-neutral-900 text-white hover:bg-neutral-800 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200`).
  - Botón Real: Fondo neutro con borde sutil (`bg-surface text-fg border-border hover:bg-surface-muted`).
  - Overlay: Máscara semitransparente (`bg-black/60` en modo oscuro, `bg-black/40` en modo claro).
  - Spotlight: Borde perimetral animado con el color de marca (`ring-2 ring-brand ring-offset-2 ring-offset-bg`).
- **Autorización Explícita de Dependencias**:
  - Se autoriza expresamente a `frontend-dev` a implementar el subsistema de tours utilizando **exclusivamente las dependencias existentes** (`react`, `react-dom`, `lucide-react`, `tailwindcss`), sin agregar paquetes NPM adicionales.

---

## 4. Alternativas Descartadas

| Alternativa | Evaluación Técnica y Causa de Descarte |
|---|---|
| **Librerías externas de tours (Driver.js / Shepherd.js / React-Joyride)** | `[Seguro]` Descartadas. Introducen un costo de bundle de entre 35 y 85 KB, presentan problemas de tipado e hidratación con React 19 / Server Components, no heredan tokens nativos de Tailwind 4/FlyonUI y dificultan implementar el modal exacto con botón X y la intercepción de mutaciones en modo práctica. |
| **Persistencia en Base de Datos PostgreSQL (`TourProgress`)** | `[Seguro]` Descartada. Agregar tablas o columnas de estado de tours en Prisma para registrar tutoriales vistos causaría sobrecarga de red y migraciones innecesarias de base de datos para una preferencia volátil de interfaz. `localStorage` resuelve la persistencia local con latencia cero y cero costo de servidor. |
| **Botón textual inferior "Salir" en el modal de bienvenida** | `[Seguro]` Descartada por **Requerimiento Mandatorio del Dueño**. El diseño preliminar incluía un enlace o botón inferior "Salir" que generaba confusión visual con la acción de cancelar o cerrar sesión. Se sustituye obligatoriamente por el botón **X** en la esquina superior derecha. |
| **Videos o GIFs embebidos en el modal** | `[Seguro]` Descartada. El Product Owner y el Dueño especificaron señalamiento interactivo directo sobre la pantalla real ("Le señalo en la pantalla real qué tocar"), el cual genera un aprendizaje cinestésico superior y no sufre de desactualización visual por cambios de diseño. |

---

## 5. Contratos Técnicos de Interfaces, Tipos y Estado

### 5.1 Definición de Tipos Core (`src/lib/guided-tour/types.ts`)

```typescript
export type TourId =
  | "admin-turnos"
  | "admin-colaboradores"
  | "admin-sucursales"
  | "admin-nomina"
  | "admin-cortes"
  | "admin-dispositivos";

export type TourMode = "practice" | "live";

export type TourPlacement = "top" | "bottom" | "left" | "right" | "center";

export type TourActionRequired = "click" | "input" | "next";

export interface TourStep {
  id: string;
  targetSelector: string;
  title: string;
  content: string;
  placement?: TourPlacement;
  actionRequired?: TourActionRequired;
  fallbackToCenter?: boolean;
}

export interface TourDefinition {
  id: TourId;
  routeMatch: string | RegExp;
  title: string;
  subtitle?: string;
  practiceBannerText?: string;
  steps: TourStep[];
  successMessage?: {
    title: string;
    description: string;
  };
}

export interface TourState {
  activeTour: TourDefinition | null;
  currentStepIndex: number;
  mode: TourMode | null;
  isWelcomeOpen: boolean;
  isTourActive: boolean;
  completedTours: Record<string, boolean>;
}

export interface TourContextValue extends TourState {
  openWelcomeModal: (tourId?: TourId) => void;
  closeWelcomeModal: () => void;
  startTour: (tourId: TourId, mode: TourMode) => void;
  nextStep: () => void;
  prevStep: () => void;
  endTour: (completed?: boolean) => void;
  isTourCompleted: (tourId: TourId) => boolean;
  resetTourProgress: (tourId: TourId) => void;
}
```

### 5.2 Catálogo Canónico de Rutas (`src/lib/guided-tour/tour-catalog.ts`)

```typescript
import type { TourDefinition } from "./types";

export const TOUR_CATALOG: TourDefinition[] = [
  {
    id: "admin-turnos",
    routeMatch: "/admin/turnos",
    title: "Agregar un empleado",
    subtitle: "Le señalo en la pantalla real qué tocar.",
    practiceBannerText: "Modo Práctica - No altera los turnos de la semana",
    steps: [
      {
        id: "step-turnos-collab-row",
        targetSelector: '[data-tour="turnos-collaborator-row"]',
        title: "Paso 1: Localiza al colaborador",
        content: "Encuentra al empleado en la lista y haz clic en su fila para desplegar sus opciones de asignación.",
        placement: "bottom",
        actionRequired: "click",
      },
      {
        id: "step-turnos-assign-btn",
        targetSelector: '[data-tour="turnos-assign-btn"]',
        title: "Paso 2: Asigna el turno semanal",
        content: "Pulsa el botón de asignar turno para seleccionar la plantilla o el horario específico de la jornada.",
        placement: "left",
        actionRequired: "click",
      },
      {
        id: "step-turnos-save-btn",
        targetSelector: '[data-tour="turnos-save-btn"]',
        title: "Paso 3: Confirma y guarda el turno",
        content: "Revisa las horas programadas y pulsa Guardar para registrar la asignación en la semana.",
        placement: "top",
        actionRequired: "next",
      },
    ],
    successMessage: {
      title: "¡Práctica de Turnos completada!",
      description: "Has aprendido a asignar turnos sin alterar los datos reales de la empresa.",
    },
  },
  {
    id: "admin-colaboradores",
    routeMatch: /^\/admin\/(colaboradores|empleados)/,
    title: "Alta de colaborador",
    subtitle: "Le señalo en la pantalla real qué tocar.",
    practiceBannerText: "Modo Práctica - No se guardará ningún empleado en la base de datos",
    steps: [
      {
        id: "step-collab-add-btn",
        targetSelector: '[data-tour="collab-add-btn"]',
        title: "Paso 1: Inicia el alta",
        content: "Haz clic en '+ Agregar colaborador' para desplegar el formulario de registro.",
        placement: "bottom",
        actionRequired: "click",
      },
      {
        id: "step-collab-cedula",
        targetSelector: '[data-tour="collab-cedula-input"]',
        title: "Paso 2: Introduce la Cédula Dominicana",
        content: "Escribe la Cédula (11 dígitos). El sistema validará automáticamente el algoritmo Módulo 10.",
        placement: "right",
        actionRequired: "input",
      },
      {
        id: "step-collab-branch-salary",
        targetSelector: '[data-tour="collab-branch-salary"]',
        title: "Paso 3: Sucursal y Salario",
        content: "Asigna la sucursal de trabajo y define el sueldo base mensual o por hora para la nómina.",
        placement: "top",
        actionRequired: "input",
      },
      {
        id: "step-collab-submit",
        targetSelector: '[data-tour="collab-submit-btn"]',
        title: "Paso 4: Guardar colaborador",
        content: "Guarda el registro para emitir el PIN provisional de marcaje y habilitar su acceso.",
        placement: "top",
        actionRequired: "next",
      },
    ],
    successMessage: {
      title: "¡Práctica de Alta completada!",
      description: "Conoces el proceso completo para registrar nuevos colaboradores en CheckIn.",
    },
  },
  {
    id: "admin-sucursales",
    routeMatch: "/admin/sucursales",
    title: "Crear o configurar sucursal",
    subtitle: "Le señalo en la pantalla real qué tocar.",
    steps: [
      {
        id: "step-branch-add-btn",
        targetSelector: '[data-tour="branch-add-btn"]',
        title: "Paso 1: Nueva Sucursal",
        content: "Pulsa para registrar un nuevo centro de trabajo o sucursal operativa.",
        placement: "bottom",
      },
      {
        id: "step-branch-radius",
        targetSelector: '[data-tour="branch-geo-radius"]',
        title: "Paso 2: Geocerca y Radio",
        content: "Establece las coordenadas geográficas y el radio máximo en metros permitido para marcajes móviles.",
        placement: "right",
      },
    ],
  },
  {
    id: "admin-nomina",
    routeMatch: "/admin/nomina",
    title: "Generar nómina quincenal",
    subtitle: "Le señalo en la pantalla real qué tocar.",
    steps: [
      {
        id: "step-payroll-period-select",
        targetSelector: '[data-tour="payroll-period-select"]',
        title: "Paso 1: Selecciona el período",
        content: "Elige la quincena o mes a liquidar según la frecuencia de pago de tu empresa.",
        placement: "bottom",
      },
      {
        id: "step-payroll-calculate-btn",
        targetSelector: '[data-tour="payroll-calculate-btn"]',
        title: "Paso 2: Calcular con reglas RD",
        content: "El motor consolidará horas ordinarias, extras (35% y 100%) y retenciones legales TSS / ISR.",
        placement: "left",
      },
    ],
  },
  {
    id: "admin-cortes",
    routeMatch: "/admin/cortes",
    title: "Ejecutar corte diario por sucursal",
    subtitle: "Le señalo en la pantalla real qué tocar.",
    steps: [
      {
        id: "step-corte-date-branch",
        targetSelector: '[data-tour="corte-filters"]',
        title: "Paso 1: Selecciona la fecha y sucursal",
        content: "Filtra la jornada a auditar para verificar marcajes incompletos o ausencias.",
        placement: "bottom",
      },
      {
        id: "step-corte-generate-pdf",
        targetSelector: '[data-tour="corte-export-btn"]',
        title: "Paso 2: Generar y despachar reporte",
        content: "Genera el PDF oficial del corte diario o envíalo por correo a gerencia.",
        placement: "left",
      },
    ],
  },
  {
    id: "admin-dispositivos",
    routeMatch: "/admin/dispositivos",
    title: "Vincular nuevo quiosco o terminal",
    subtitle: "Le señalo en la pantalla real qué tocar.",
    steps: [
      {
        id: "step-device-pair-btn",
        targetSelector: '[data-tour="device-pair-btn"]',
        title: "Paso 1: Iniciar vinculación",
        content: "Genera la sesión de emparejamiento para conectar una tablet física o pantalla compartida.",
        placement: "bottom",
      },
      {
        id: "step-device-qr-otp",
        targetSelector: '[data-tour="device-qr-card"]',
        title: "Paso 2: Escaneo QR u OTP",
        content: "En la tablet del quiosco, escanea el código QR o introduce el OTP de 6 dígitos antes de que expire.",
        placement: "right",
      },
    ],
  },
];
```

---

## 6. Seguridad, Privacidad y Gobernanza

1. **Aislamiento Multi-Tenant y Seguridad de Datos**:
   - El subsistema de tours opera exclusivamente en la memoria del navegador del usuario autenticado.
   - No expone nombres de sucursales, colaboradores ni configuraciones de otras empresas inquilinas (`tenant-isolation`).
   - En el modo simulación ("Practicar sin guardar"), no se envían datos personales de colaboradores ni credenciales biométricas a través de la red.

2. **Cero Mutaciones Accidentales en Modo Práctica**:
   - En `TourMode = 'practice'`, el componente `PracticeInterceptor` anula el evento `onSubmit` de los formularios correspondientes mediante `event.preventDefault()` y `event.stopPropagation()`.
   - Se asegura contractualmente un **0.00% de inserciones o modificaciones en PostgreSQL** originadas durante sesiones de práctica.

3. **Accesibilidad e Inclusión (WCAG 2.1 AA)**:
   - **Navegación por Teclado**: Todo el flujo (botón disparador, modal de bienvenida, spotlight y tooltip) es focable mediante `Tab` y accionable con `Enter` o `Space`.
   - **Tecla Escape Global**: Presionar `Escape` en cualquier momento cierra el modal o finaliza el tour activo inmediatamente, devolviendo el foco de manera accesible al botón disparador de cabecera.
   - **Foco Atrapado (`Focus Trap`)**: Cuando el modal de bienvenida o un tooltip modal está abierto, el foco se mantiene confinado en los controles activos para lectores de pantalla.
   - **Contraste de Color**: Textos y botones cumplen con una relación de contraste mínima de 4.5:1 tanto en modo claro como en modo oscuro.
   - **Tamaño de Objetivo Táctil**: El botón de cierre **X** tiene una dimensión mínima interactiva de $44 \times 44\text{ px}$ (`min-h-11 min-w-11`).

---

## 7. Plan de Implementación y Asignación de Roles

```mermaid
flowchart LR
    subgraph S1 ["Frontend Dev (UI y Lógica)"]
        F1["F-01: Tipos y Catálogo\n(types.ts / tour-catalog.ts)"]
        F2["F-02: Store Reactivo\n(tour-store.tsx)"]
        F3["F-03: Componentes UI\n(Modal X, Trigger, Spotlight)"]
        F4["F-04: data-tour Tags en Módulos\n(/admin/turnos, /colaboradores, etc.)"]
        F5["F-05: PageHeader Integration\n(Botón contextual)"]
    end

    subgraph S2 ["Backend Dev (Apoyo y Blindaje)"]
        B1["B-01: Verificación de Aislamiento\n(Cero migraciones BD)"]
        B2["B-02: Fallback Endpoints\n(Resiliencia si llegan requests)"]
    end

    subgraph S3 ["QA Engineer (Validación y Doble QA)"]
        Q1["Q-01: Pruebas Vitest de Store\n(Apertura, Next, Escape, localStorage)"]
        Q2["Q-02: Pruebas UI de Modal\n(Botón X superior, sin botón Salir)"]
        Q3["Q-03: Auditoría Modo Práctica\n(0 POST en consola de red)"]
        Q4["Q-04: Test de Accesibilidad WCAG\n(Teclado y Focus Trap)"]
    end

    F1 --> F2 --> F3 --> F4 --> F5
    B1 --> B2
    F5 --> Q1 --> Q2 --> Q3 --> Q4
```

### 7.1 Frontend Developer (`frontend-dev`)
- **F-01**: Crear `src/lib/guided-tour/types.ts` y `src/lib/guided-tour/tour-catalog.ts` con las 6 rutas administrativas canónicas.
- **F-02**: Crear `src/lib/guided-tour/tour-store.tsx` (Context, Provider y hook `useGuidedTour`) con persistencia en `localStorage`.
- **F-03**: Crear los componentes en `src/components/ui/guided-tour/`:
  - `guided-tour-trigger.tsx`: Botón `(?) ¿Cómo se hace?` con estilo redondeado FlyonUI.
  - `guided-tour-modal.tsx`: Modal centrado con botón superior **X** accesible, **sin botón inferior "Salir"**, y las dos opciones visuales ("Practicar sin guardar" y "Hacerlo de verdad").
  - `guided-tour-spotlight.tsx` y `guided-tour-overlay.tsx`: Resalte perimetral sobre `targetSelector` con tooltip flotante adaptable y botón **X**.
  - `guided-tour-practice-banner.tsx`: Banner flotante de advertencia y toast de felicitación al culminar.
- **F-04**: Agregar los atributos `data-tour="..."` en los controles clave de `/admin/turnos`, `/admin/colaboradores` (y `/admin/empleados`), `/admin/sucursales`, `/admin/nomina`, `/admin/cortes` y `/admin/dispositivos`.
- **F-05**: Integrar `GuidedTourTrigger` en `src/components/ui/page-header.tsx` y montar el `TourProvider` en `src/app/admin/layout.tsx`.

### 7.2 Backend Developer (`backend-dev`)
- **B-01**: Verificar que no se introducen modificaciones en `prisma/schema.prisma` ni migraciones PostgreSQL (la funcionalidad es client-first).
- **B-02**: Asegurar que las rutas de API existentes devuelvan errores 400 semánticos adecuados ante payloads incompletos en caso de que algún usuario intente enviar formularios a medias durante el modo en vivo.

### 7.3 QA Engineer (`qa-engineer`)
- **Q-01**: Escribir pruebas unitarias en `src/lib/guided-tour/tour-store.test.ts` evaluando la transición de pasos, la detección por ruta URL, el almacenamiento en `localStorage` y el reseteo de tours.
- **Q-02**: Desarrollar pruebas de componentes para `GuidedTourModal`, verificando la presencia obligatoria del botón **X** superior, la ausencia de cualquier botón textual inferior "Salir", y el correcto disparo de los modos Práctica y En Vivo.
- **Q-03**: Probar la no-mutación en modo práctica: verificar que al pulsar guardar en el flujo simulado se bloquee la petición HTTP y se active el modal/toast de felicitación.
- **Q-04**: Validar la accesibilidad por teclado (`Tab`, `Shift+Tab`, `Escape`) y el contraste visual en temas claro y oscuro.

---

## 8. Riesgos, Mitigaciones y Consecuencias

### 8.1 Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Nivel | Mitigación Arquitectónica |
|---|:---:|---|
| **Ruptura de selectores por refactorización de UI** | Medio | Los selectores de tour no utilizan clases CSS de Tailwind (las cuales cambian frecuentemente), sino atributos semánticos dedicados `data-tour="nombre-estable"`. Si un selector no se encuentra, el spotlight no rompe la pantalla; muestra un fallback flotante de asistencia general. |
| **Confusión del usuario sobre el guardado de datos** | Bajo | El modo "Practicar sin guardar" cuenta con un banner persistente en la parte superior de la pantalla y emite una felicitación explícita al final indicando que ningún dato fue alterado. |
| **Problemas de superposición (z-index) con otros modales** | Bajo | Los componentes de tour utilizan React Portal hacia `document.body` con clase `z-50` y trampa de eventos para garantizar que el spotlight y el tooltip queden siempre por encima del contenido regular. |
| **Desincronización de tours al cambiar de ruta (`next/navigation`)** | Bajo | El `TourProvider` escucha activamente los cambios de `usePathname()`; si la ruta cambia abruptamente mientras un tour está activo, el tour se cierra limpiamente para evitar resaltar elementos inexistentes. |

### 8.2 Consecuencias

- **Positivas**:
  - Curva de aprendizaje drásticamente reducida para nuevos clientes de CheckIn.
  - Autoservicio inmediato sin necesidad de recurrir a manuales PDF estáticos ni videos externos.
  - Cero costo de base de datos y nulo impacto en el rendimiento de red.
  - Cumplimiento riguroso del requerimiento del Dueño: botón **X** accesible y eliminación del botón textual "Salir".
- **Negativas / Compromisos**:
  - Requiere mantener los atributos `data-tour` sincronizados si se rediseñan las vistas administrativas principales en el futuro.
