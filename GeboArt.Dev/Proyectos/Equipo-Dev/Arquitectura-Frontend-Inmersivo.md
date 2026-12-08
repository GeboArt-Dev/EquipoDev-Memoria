---
tipo: arquitectura
proyecto: "Equipo-Dev"
estado: aprobado
fecha: 2026-11-03
autor: "Architect (Equipo-Dev / Tête Creative Agency)"
tags: [equipo-dev, arquitectura, frontend, inmersivo, gsap, threejs, r3f, motion, lenis, tailwind]
referencia: "[[Proyectos/Equipo-Dev/Inicio]]"
---

# Directriz y Arquitectura Técnica: Estándar Frontend para Sitios Web y Landing Pages Inmersivas de Alto Impacto

- **Estado**: Aprobado como Estándar Oficial de Ingeniería
- **Fecha**: 2026-11-03
- **Autor**: Architect · Equipo-Dev / Tête Creative Agency
- **Referencia**: `[[Proyectos/Equipo-Dev/Inicio]]`
- **Destinatarios**: `frontend-dev`, `ux-designer`, `qa-engineer`, `product-owner`, `code-reviewer`

---

## 1. Diagnóstico y Causa Raíz de la Falla de Desempeño

### 1.1. Diagnóstico del Estado Previo
- `[Seguro]` Las implementaciones previas de landing pages adolecían de una arquitectura visual estática: maquetaciones bidimensionales planas (HTML/CSS clásico o Tailwind por defecto), sin diseño cinético, sin orquestación de scroll ni microinteracciones hápticas o visuales.
- `[Seguro]` Carencia de una capa de Motion Engineering: No existía integración de librerías para timelines de animación, orquestación de scroll (`ScrollTrigger`), ni normalización de inercia (`Lenis`), provocando un comportamiento "rígido" y con saltos abruptos propio de plantillas genéricas.
- `[Seguro]` Inexistencia de soporte para WebGL / 3D y Shaders: Los desarrolladores carecían de directrices claras y stack definido para incorporar elementos tridimensionales interactivos, mallas de partículas o fondos con distorsión procedimental (GLSL/Canvas).
- `[Probable]` La falta de un catálogo de microcomponentes modernos (tipo Aceternity UI, Magic UI, Radix) forzaba al equipo a reinventar componentes desde cero con resultados toscos e inconsistentes.
- `[Seguro]` Brecha de expectativa cliente/CEO: En el ecosistema de marketing y diseño premium (Tête Creative Agency), un portal web no es solo funcional; debe ser una experiencia de inmersión de marca con narrativa espacial, microanimaciones de 60 FPS y pulido estético de nivel Awwwards / FWA.

---

## 2. Nueva Arquitectura y Stack Tecnológico Obligatorio

Se establece un stack modular de tres niveles para toda landing page o sitio web inmersivo desarrollado por el equipo:

```mermaid
flowchart TD
    subgraph CapaPresentacion [1. Capa de Aplicación y Runtimes]
        Astro["Astro 4+ (Islands Architecture)\nLanding Pages Ultra-Rápidas · 0kb JS base"]
        Next["Next.js 15+ (App Router)\nPlataformas Híbridas & Portales Dinámicos"]
        Vite["Vite + React 19\nSPAs y Prototipado Interactivo"]
    end

    subgraph CapaMotion [2. Capa de Motion, Scroll y Física]
        Lenis["Lenis (@studio-freight/lenis)\nSmooth Scroll Normalizado · Inercia Desacoplada"]
        GSAP["GSAP 3 + ScrollTrigger + SplitType\nTimelines, Scrubbing, Pinning y Texto Cinético"]
        MotionReact["Motion (Framer Motion v11+)\nLayout Animations, Gestos y Estados Declarativos"]
    end

    subgraph Capa3DCanvas [3. Capa Espacial 3D y WebGL]
        R3F["React Three Fiber (R3F) + Drei\nEscenas 3D Reactivas y Modelos GLTF Optimizados"]
        Spline["Spline Runtime\nExperiencias 3D Interactivas No-Code a Código"]
        CanvasShaders["GLSL / Canvas 2D / Three Shaders\nFondos Orgánicos, Distorsión Líquida y Partículas"]
    end

    subgraph CapaComponentes [4. Capa de Diseño, UI y Estilos]
        Tailwind["Tailwind CSS v3.4+ / v4\nUtilidades Atómicas y Variables CSS"]
        RadixUI["Radix UI Primitives\nAccesibilidad Headless WCAG 2.1 AA"]
        ModernUI["Aceternity UI + Magic UI + Shadcn UI\nBento Grids, Spotlights, Borders Iluminados, Marquee"]
    end

    CapaPresentacion --> CapaMotion
    CapaPresentacion --> CapaComponentes
    CapaMotion --> Capa3DCanvas
    CapaComponentes --> Capa3DCanvas
```

### 2.1. Meta-Framework y Selección de Runtime
1. **Astro (Primera Opción para Landing Pages de Marketing)**:
   - `[Seguro]` Utiliza arquitectura de islas (*Astro Islands*). El HTML se sirve estático por defecto. El JavaScript y las librerías de animación complejas se cargan únicamente en las islas interactivas mediante directivas de hidratación selectiva:
     - `client:load`: Solo para el Hero visual y el motor de Smooth Scroll (Lenis).
     - `client:visible`: Para secciones 3D, bento grids o gráficos interactivos que entran en el viewport.
     - `client:idle`: Para componentes secundarios y tracking.
2. **Next.js (App Router)**:
   - Utilizado cuando el portal requiere autenticación de usuarios, pasarelas de pago directas, dashboards integrados o contenido dinámico frecuentemente actualizado vía CMS Headless.
   - Regla obligatoria: Mantener los componentes de servidor (`Server Components`) para la estructura y SEO, aislando las directivas `'use client'` estrictamente a los envoltorios de motion, canvas WebGL y listeners interactivos.

### 2.2. Motor de Animación, Scroll y Física
1. **Lenis Smooth Scroll (`lenis`)**:
   - `[Seguro]` Normaliza el scroll entre navegadores (Trackpad de macOS, rueda dentada de Windows, pantallas táctiles en Android/iOS).
   - Se integra de forma determinista con el *ticker* de renderizado para evitar jank:
     ```typescript
     import Lenis from 'lenis';
     import gsap from 'gsap';
     import { ScrollTrigger } from 'gsap/ScrollTrigger';

     const lenis = new Lenis({
       duration: 1.2,
       easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
       orientation: 'vertical',
       smoothWheel: true,
     });

     lenis.on('scroll', ScrollTrigger.update);

     gsap.ticker.add((time) => {
       lenis.raf(time * 1000);
     });
     gsap.ticker.lagSmoothing(0);
     ```
2. **GSAP + ScrollTrigger**:
   - Utilizado para animaciones ligadas al scroll (*scroll scrubbing*), fijado de secciones (*pinning*), secuencias de corte cinematográfico y revelado de texto tipográfico (*split text*).
   - Regla inquebrantable de limpieza: En React/Next.js es obligatorio el uso de `gsap.context()` o `useGSAP()` de `@gsap/react` para garantizar la recolección de basura y evitar fugas de memoria al desmontar componentes.
3. **Motion (anteriormente Framer Motion)**:
   - Utilizado para animaciones de estado de UI: modales con amortiguación tipo resorte (`spring physics`), microinteracciones de botones, hover magnético, transiciones de layout compartidas (`layoutId`) y animaciones entre páginas.

### 2.3. Capa 3D, Canvas y Efectos WebGL
1. **Three.js + React Three Fiber (R3F) + `@react-three/drei`**:
   - Para escenas espaciales completas: visualización de productos en 3D, mallas de partículas interactivas que reaccionan al cursor, canvas orbitales.
   - Optimización de activos: Todo modelo 3D debe exportarse en formato `.glb` comprimido mediante **Draco Compression** o Meshopt, con un límite estricto de presupuesto de polígonos:
     - Modelos de fondo/hero: máximo 50,000 polígonos y texturas no superiores a 2048x2048px (formato KTX2 / WebP).
     - Modelos móviles: nivel de detalle simplificado (LOD) con fallback a canvas plano si el dispositivo no tiene soporte WebGL2 o sufre *low memory*.
2. **Spline WebGL**:
   - Apto para prototipos rápidos y elementos 3D vectoriales con interactividad directa (hover, rotación de cámaras predefinidas) integrados vía `@splinetool/react-spline`.
3. **Shaders y Fondos Procedimentales**:
   - Implementación de fondos animados orgánicos (gradientes de ruido Simplex, vórtices de partículas, efectos de distorsión líquida mediante shaders de fragmentos GLSL) montados sobre canvas ligeros.

### 2.4. Microcomponentes y Sistema Visual
1. **Tailwind CSS + Variables CSS**:
   - Base estructural y de tokens globales de diseño (colores, espaciados, tipografías variables).
2. **Bibliotecas de Componentes Modernos**:
   - **Aceternity UI**: Integración de componentes visuales de alto calibre:
     - *Hero Parallax*
     - *Bento Grid interactivo*
     - *Background Beams / Sparkles / Aurora Background*
     - *Card Spotlight y 3D Card Hover Effect*
     - *Text Generate / Typewriter / Flip Words*
   - **Magic UI**:
     - *Borders iluminados dinámicos (Border Beam, Shine Border)*
     - *Efecto Blur In y Particles*
     - *Marquee infinito continuo para logotipos y testimonios*
     - *Globe interactivo WebGL*
   - **Shadcn/UI + Radix Primitives**:
     - Estructura base accesible y mantenible, sin empaquetado de terceros (código nativo en el repositorio).

---

## 3. Presupuesto de Rendimiento, Core Web Vitals y Accesibilidad

Un sitio web inmersivo **no es competente si degrada el rendimiento de carga o la fluidez**. Todo desarrollo del equipo debe cumplir sin excepción los siguientes umbrales:

### 3.1. Métricas de Rendimiento (Lighthouse ≥ 90 en Desktop y Móvil)
- **60 FPS Consistentes (Tiempo de frame < 16.6ms)**:
  - `[Seguro]` Queda terminantemente prohibido animar propiedades CSS que activen el flujo de maquetación (*Layout / Reflow*) o pintura (*Repaint*): `width`, `height`, `top`, `left`, `margin`, `padding`, `border-width`.
  - `[Seguro]` Solo se permite animar propiedades compuestas por GPU: `transform` (`translate3d`, `scale`, `rotate`), `opacity` y `filter` moderado.
  - El uso de `will-change` debe ser quirúrgico y retirarse tras finalizar la interacción.
- **Core Web Vitals**:
  - **LCP (Largest Contentful Paint) < 2.5s**: El primer viewport (Hero) debe renderizar texto e imagen estática optimizada de inmediato. Los canvas 3D y simulaciones de partículas complejas deben cargarse de forma asíncrona mediante un componente *Placeholder / Skeleton* que se disuelve con un fundido suave (`fade-in`) una vez que el WebGL context está inicializado.
  - **INP (Interaction to Next Paint) < 200ms**: Ningún listener de animación en mousemove o touchmove debe bloquear el hilo principal; deben emplear `requestAnimationFrame` o listeners pasivos `{ passive: true }`.
  - **CLS (Cumulative Layout Shift) < 0.1**: Todo contenedor de canvas, modelo 3D, imagen o video de fondo debe tener proporciones de aspecto (`aspect-ratio`) o alturas mínimas pre-reservadas para evitar saltos de maquetación durante la carga.

### 3.2. Accesibilidad y Modo `prefers-reduced-motion` (WCAG 2.1 AA)
- `[Seguro]` Cumplimiento estricto de la directiva de reducción de movimiento:
  ```css
  @media (prefers-reduced-motion: reduce) {
    *, ::before, ::after {
      animation-duration: 0.01ms !important;
      animation-iteration-count: 1 !important;
      transition-duration: 0.01ms !important;
      scroll-behavior: auto !important;
    }
  }
  ```
- En código JavaScript/React: Comprobar el hook de `useReducedMotion()`. Si está activo, desactivar Lenis, silenciar los timelapses de GSAP y mostrar directamente los elementos en su estado final sin traslaciones.
- Contraste tipográfico: Mínimo 4.5:1. Cuando se utilicen fondos oscuros con partículas, gradientes o 3D, es obligatorio interponer un overlay semi-transparente (`bg-black/60` o gradiente radial oscuro) para que el texto sea perfectamente legible bajo cualquier condición de iluminación.

---

## 4. Nuevas Reglas y Directrices de Operación por Roles

### 4.1. Directiva para `ux-designer`
1. Prohibido entregar layouts estáticos planos. Todo documento de diseño (`UX - <feature>.md`) debe incluir:
   - **Narrativa visual de Scroll**: Cómo reacciona cada sección ante el desplazamiento del usuario (entradas stagger, pinning, revelado de títulos, parallax).
   - **Especificación de Microinteracciones**: Efecto de hover en tarjetas (spotlight, border glow, tilt 3D), comportamiento de botones magnéticos y estado de carga de experiencias pesadas.
   - **Especificación de Fallback para Móvil y Reducción de Movimiento**: Qué elementos espaciales se simplifican o sustituyen en pantallas táctiles de baja gama.

### 4.2. Directiva para `frontend-dev`
1. La creación de una landing page debe integrar por defecto el kit de inmersión:
   - Instalar y configurar `lenis` + `gsap` (`ScrollTrigger`).
   - Usar componentes de vanguardia de Aceternity UI o Magic UI para los bloques clave (Hero, Bento Grid de características, Prueba Social con Marquee, CTA final con fondo dinámico).
   - Aplicar efectos cinéticos de texto (`SplitType` o componentes de texto revelado) en los títulos principales.
   - Respetar escrupulosamente los 5 estados de UI: carga de canvas con spinner elegante o skeleton, interacción activa, estado hover/focus, error de carga de WebGL y estado deshabilitado.
2. Todo bloque de código debe ser entregado completo, ejecutable y tipado con TypeScript. Cero código truncado o simulado.

### 4.3. Directiva para `qa-engineer` y `code-reviewer`
1. Checklist obligatorio antes de emitir aprobación:
   - [ ] ¿El scroll se siente fluido y con inercia natural sin saltos bruscos?
   - [ ] ¿Los 60 FPS se sostienen durante el scroll continuo en DevTools?
   - [ ] ¿Se activó `prefers-reduced-motion` y el sitio sigue siendo 100% usable y estético sin marear al usuario?
   - [ ] ¿En dispositivos móviles (emulación viewport 375px y 390px) los elementos 3D o canvas pesados están optimizados o reemplazados por alternativas de bajo consumo de batería?
   - [ ] ¿Lighthouse marca ≥ 90 en Rendimiento y Accesibilidad?

---

## 5. Plan de Implementación Inmediata

1. **Persistencia del Estándar**: Consolidar este documento en la memoria de Obsidian como directriz vinculante para todos los proyectos presentes y futuros.
2. **Actualización de Instrucciones de Agentes**: Actualizar las reglas de `frontend-dev` y `ux-designer` para incorporar la obligación de diseñar y programar interfaces inmersivas, fluidas y con librerías modernas de animación.
3. **Validación Práctica en Siguiente Entrega**: Todo requerimiento de portal, landing page o sitio web pasará por la compuerta de evaluación visual y técnica bajo esta directriz.

---
**ADR y Estándar listo para aprobación del dueño.**
