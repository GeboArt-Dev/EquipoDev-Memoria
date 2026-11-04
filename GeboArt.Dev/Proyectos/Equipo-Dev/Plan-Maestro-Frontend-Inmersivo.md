# 🚀 Plan Maestro: Transformación Frontend & Experiencias Web Inmersivas
**Tête Creative Agency & Equipo Dev | AI COO / Dirección de Operaciones**
**Fecha:** 2026-11-03  
**Estado:** Aprobado para Implementación Interna  
**Gobernanza:** Nivel 1 (Autónomo Interno / Estándares de Ingeniería)

---

## 1. Declaración del Problema & Causa Raíz (RCA)

La evaluación crítica efectuada sobre el prototipo de landing page reveló una brecha severa de competencia técnica y artística:
1. **Mentalidad de Documento Estático:** El frontend fue construido como maquetación 2D plana, carente de profundidad espacial, micro-relieves, transiciones orquestadas o iluminación reactiva.
2. **Vacío de Ingeniería de Movimiento (Motion Engineering):** Inexistencia de física de scroll (`Lenis`), ausencia de aceleración GPU en animaciones y carencia de timelines cinematográficos (`GSAP ScrollTrigger`).
3. **Ausencia de Dirección de Arte Digital:** Uso de tipografías genéricas sin jerarquía dramática (ratio < 1.333), fondos monótonos sin gradientes complejos y CTAs sin estados hover reactivos.

---

## 2. Nuevo Ecosistema Tecnológico y Creativo Homologado

### A. Stack Tecnológico de Vanguardia (Arquitectura Técnica)
| Capa | Herramienta / Estándar | Justificación & Función |
| :--- | :--- | :--- |
| **Meta-Framework** | **Astro 4+ / Next.js 15+** | Arquitectura de Islas con 0kb JS base para marketing (Astro) o App Router híbrido (Next.js). |
| **Física de Scroll** | **Lenis Scroll** | Inercia y scroll suave desacoplado de hilos pesados, sincronizado con requestAnimationFrame. |
| **Orquestación de Movimiento** | **GSAP 3 + ScrollTrigger** | Timelines milimétricos, pinning de secciones, parallax progresivo y SplitType kinético. |
| **Microinteracciones UI** | **Motion (Framer Motion v11+)** | Física de resortes (`spring physics`), cursores magnéticos y layouts compartidos (`layoutId`). |
| **Renderizado 3D / WebGL** | **Three.js + R3F + Spline** | Modelos `.glb` comprimidos con Draco (< 50k polígonos) y shaders de partículas de fondo. |
| **Librería de Componentes** | **Aceternity UI + Magic UI** | Bento grids luminosos, spotlight cards, text reveals y bordes de haz de luz cinéticos. |
| **Base Estructural** | **Tailwind CSS + Radix UI** | Maquetación responsiva, tokens semánticos y máxima accesibilidad WCAG 2.1 AA. |

### B. Estándares de Dirección de Arte & Escenografía Digital (Creative Direction)
1. **Estratificación en 3 Capas de Profundidad (Z-Space):**
   - **Fondo (Background):** Mesh gradients orgánicos, micro-ruido procedural, auroras difusas y orbes con `backdrop-filter: blur(24px)`.
   - **Plano Medio (Midground):** Tarjetas con elevación flotante, bordes vítreos semitransparentes y spotlight con seguimiento dinámico del cursor.
   - **Primer Plano (Foreground):** Tipografía display de gran escala (`clamp(3.5rem, 7vw, 7.5rem)`), micro-relieves y badges interactivos.
2. **Coreografía de Entrada (Staggered Entry):**
   - Aparición secuencial de elementos cada `0.08s` con curvas de aceleración física `cubic-bezier(0.16, 1, 0.3, 1)`.
3. **Scrollytelling & Secciones Fijadas:**
   - Desglose narrativo paso a paso sin saturar el viewport.

---

## 3. Presupuesto Técnico y Restricciones Inviolables (Performance Budget)

1. **Rendimiento 60 FPS Obligatorio:**
   - Exclusivamente se permite animar propiedades compuestas por GPU: `transform` (`translate3d`, `scale`) y `opacity`.
   - Terminantemente prohibido animar `width`, `height`, `top`, `left`, `margin` o `padding` que provoquen recalculo de Layout/Reflow.
2. **Core Web Vitals Estrictos:**
   - **LCP** < 2.5s (Skeletons estáticos previos a la carga WebGL/3D).
   - **INP** < 200ms (Event listeners pasivos `{ passive: true }`).
   - **CLS** < 0.1 (Contenedores con aspect-ratio reservado).
3. **Respeto a Accesibilidad:**
   - Detección activa de `prefers-reduced-motion`: suspensión inmediata de Lenis y transiciones complejas hacia crossfades simples.

---

## 4. Matriz de Responsabilidad por Rol en el Equipo

- **Product Owner (`product-owner`):** Incluye explícitamente en los criterios de aceptación los componentes inmersivos, los hitos de animación y los micro-estados requeridos en cada historia de usuario.
- **UX/UI Designer (`ux-designer`):** Entrega storyboards de interacción, curvas de easing, especificación de capas Z y pautas de degradación móvil antes del desarrollo.
- **Software Architect (`architect`):** Provee el starter template con Astro/Next.js preconfigurado con Lenis, GSAP, Tailwind y Magic UI.
- **Frontend Developer (`frontend-dev`):** Implementa utilizando el toolkit homologado. Prohibido entregar layouts planos sin interactividad ni microinteracciones.
- **QA Engineer (`qa-engineer`) & Code Reviewer (`code-reviewer`):** Auditoría estricta de 60 FPS con CPU 4x Throttling, validación de bundle size y Lighthouse Performance ≥ 90.

---

## 5. Documentos Vinculados en Memoria Empresarial

- 📄 [[Arquitectura-Frontend-Inmersivo 1]] — Especificación técnica detallada, bundles, hooks y contratos de código.
- 📄 [[Guia-Diseno-Inmersivo]] — Manual de estilo, paletas, coreografía y Definition of Done Creativa.

