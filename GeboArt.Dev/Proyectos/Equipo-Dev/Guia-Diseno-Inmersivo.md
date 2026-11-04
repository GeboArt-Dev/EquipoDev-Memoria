# 🎨 GUÍA DE DIRECCIÓN DE ARTE Y ESTÁNDARES DE EXPERIENCIA INMERSIVA (IxD / UI / SCROLLYTELLING)
**Tête Creative Agency & EquipoDev**  
**Versión:** 1.0.0 — Vinculante para Frontend & UX/UI  
**Estado:** Activo / Normativo  

---

## 1. DIAGNÓSTICO CREATIVO: ANATOMÍA DE LA "INCOMPETENCIA VISUAL"

El síntoma de una landing page percibida como "incompetente", plana o anticuada radica en un desacoplamiento crítico entre ingeniería funcional y sensibilidad de dirección de arte: el frontend suele tratar el DOM como una hoja de cálculo estática en lugar de un lienzo escenográfico reactivo.

### Factores Críticos de Degeneración Estética
1. **[Seguro] Ausencia de Profundidad Espacial (Z-Index Flatness):** La interfaz carece de capas (`background`, `midground`, `foreground`). Todo coexiste en el plano Z=0, generando fatiga visual, monotonía compositiva y apariencia de plantilla genérica de CMS circa 2012.
2. **[Seguro] Tipografía Utilitaria sin Jerarquía Expresiva:** Empleo de fuentes de sistema o sans-serif neutrales (Arial, Roboto básico, Inter sin contraste de tracking ni pesos dinámicos) sin contrastes de escala drásticos (Hero < 4rem, falta de escala tipográfica modular 1.333+).
3. **[Seguro] Cero Coreografía de Entrada (Staggered Animation Missing):** Los elementos aparecen en bloque por renderizado nativo del navegador sin orquestación cronometrada (`stagger children`), sin fade-in progresivo con easing decelerado, resultando en un parpadeo tosco.
4. **[Probable] Apatía Reactiva y Ausencia de Micro-feedback:** Botones y enlaces con transiciones de color estándar de 0.1s sin feedback de inercia, estados magnéticos, ripple o elevación física, comunicando rigidez de software corporativo anticuado.
5. **[Probable] Ritmo de Scroll Muerto (Linear Scrolling):** Falta de fricción visual, pin de secciones narrativas (`scroll-triggered pinning`) o scrollytelling. El usuario simplemente desliza un bloque de texto blanco sobre fondo gris.
6. **[Especulando] Resistencia Cultural del Frontend a Librerías de Movimiento:** Tendencia técnica a evitar frameworks de animación (GSAP, Framer Motion, Lenis, Three.js) por sobredimensión de pureza de rendimiento, sacrificando conversión y posicionamiento de marca de alto ticket.

---

## 2. PRINCIPIOS DE DISEÑO INMERSIVO Y ESCENOGRAFÍA DIGITAL

Para capturar la atención de decisores C-Level, marcas D2C de lujo y proyectos High-Ticket, la landing page debe operar como una **experiencia cinematográfica interactiva**.

### A. Profundidad Espacial y Capas (Atmospheric Layering)
- **Fondo Atmosférico (Background - Z: 0):** Canvas interactivo, gradientes de malla animados (`mesh gradients`), partículas suspendidas o ruido digital sutil (`SVG noise overlay` al 3-5% de opacidad) que destruye el aspecto de plástico digital plano.
- **Plano Medio Estructural (Midground - Z: 10):** Elementos arquitectónicos, tarjetas con efecto vidrio (`glassmorphism` con `backdrop-filter: blur(16px)` y bordes translúcidos de 1px `rgba(255,255,255,0.12)`).
- **Primer Plano Activo (Foreground - Z: 20):** Tipografía display, CTAs de alto contraste, elementos tridimensionales (Spline 3D / WebGL) y cursor magnético.

### B. Jerarquía Visual y Escala Tipográfica Modular
- **Ratio Modular Armónico:** Adopción de la escala *Major Third (1.25)* o *Perfect Fourth (1.333)*.
- **Hero Display:** Mínimo `clamp(3.5rem, 7vw, 7.5rem)` con interletraje negativo (`letter-spacing: -0.04em`) y altura de línea compacta (`line-height: 0.95-1.05`).
- **Tensión Tipográfica:** Contraste obligatorio entre una tipografía **Display Serif/Syllable con carácter o Sans geométrica brutalista** (e.g., *Clash Display*, *Syne*, *Cabinet Grotesk*, *PP Editorial New*) contra una tipografía de cuerpo técnica hiper-legible (e.g., *Satoshi*, *Plus Jakarta Sans*, *Geist*).

### C. Scrollytelling y Ritmo de Scroll Cinematográfico
- **Smooth Scroll Obligatorio:** Implementación de inercia de scroll suave mediante **Lenis Scroll** o **Locomotive Scroll** normalizada a 60-120fps.
- **Scroll-Linked Pinning:** Bloques estratégicos donde el viewport se ancla temporalmente (`ScrollTrigger.create({ pin: true })`) permitiendo desglosar features en 3 o 4 pasos mediante transiciones horizontales o revelaciones secuenciales de capas.
- **Parallax Diferencial:** Velocidades de desplazamiento diferenciadas entre texto (`speed: 1.0`), tarjetas secundarias (`speed: 0.8`) y elementos decorativos de fondo (`speed: 0.4`).

---

## 3. LENGUAJE DE MICROINTERACCIONES Y MOTION DESIGN

El dinamismo no significa saturación caótica, sino **reactividad física coherente**.

### A. Easing & Curvas de Aceleración Física
- **Prohibición Estricta:** Queda vetado el uso de `transition: all linear` o easings por defecto del navegador en interacciones clave.
- **Curvas Obligatorias (Bézier Cuántico):**
  - **Entradas UI:** `cubic-bezier(0.16, 1, 0.3, 1)` (Ultra-smooth Ease Out).
  - **Microinteracciones / Hover:** `cubic-bezier(0.25, 1, 0.5, 1)`.
  - **Elementos Elásticos / Retorno Magnético:** `cubic-bezier(0.34, 1.56, 0.64, 1)`.

### B. Catálogo de Microinteracciones Esenciales
1. **Cursor Magnético Reactivo:**
   - En desktop, un puntero personalizado que amplifica su radio y genera atracción física (`lerp(current, target, 0.15)`) hacia botones primarios y enlaces.
2. **Hover States Vivos (Glow & Border Tracing):**
   - Tarjetas con iluminación dinámica siguiendo la coordenada `(x, y)` del puntero del usuario mediante gradientes radiales dinámicos (`radial-gradient(circle at var(--mouse-x) var(--mouse-y), rgba(255,255,255,0.15), transparent 40%)`).
   - Botones con micro-elevación de escala `scale(1.03)` y desbordamiento lumínico.
3. **Coreografía de Entrada (Staggered Reveals):**
   - El Hero Header debe fragmentarse en palabras o caracteres (`SplitText`) con desplazamiento vertical en Y (`y: 40 -> 0`, `opacity: 0 -> 1`, `stagger: 0.04s`, `duration: 0.8s`).
4. **Feedback de Estado y Carga Invisible:**
   - Skeleton screens estilizados con shimmer animado, micro-loaders vectoriales orgánicos y confirmaciones visuales táctiles.

---

## 4. DIRECCIÓN ESTÉTICA Y ASSETS DE ALTA FIDELIDAD

### A. Paletas Cromáticas Modernas (Dark Mode Sofisticado / High-Vibrancy)
- **Fondos:** Se destierra el `#000000` absoluto y el `#FFFFFF` plano. Se emplean fondos ricos en tonalidad: Obsidian Deep (`#090A0F`), Slate Abyss (`#0B0D13`) o Zinc Nebula (`#12131A`).
- **Acentos Luminiscentes:** Acentos de alta saturación controlada: Cyber Emerald (`#00F5A0`), Ultraviolet (`#7B2CBF` / `#A855F7`), Sunset Coral (`#FF5E62`) o Amber Pulse (`#F59E0B`).
- **Gradientes Aurora / Mesh:** Transiciones cromáticas complejas de 3 a 4 paradas con desenfoque de gausiano masivo (`blur(80px) - blur(120px)`) para backgrounds cinéticos.

### B. Tratamiento de Assets y Gráficos
- **Fotografía / Renders:** Modelado 3D fotorrealista (glTF/GLB optimizados bajo Draco Compression), fotografía de producto con iluminación cenital dramática y recorte perfecto.
- **Iconografía:** Prohibido el uso de íconos predeterminados sin estilizar; uso exclusivo de librerías estilizadas tipo *Lucide*, *Phosphor Duotone* o SVG custom con micro-animaciones en hover.
- **Glassmorphism Refinado:** Fondos translúcidos con `backdrop-filter: blur(12px) saturate(180%)`, borde `border: 1px solid rgba(255, 255, 255, 0.08)` y sombras multicapa difusas (`box-shadow: 0 20px 40px -15px rgba(0,0,0,0.5)`).

---

## 5. TOOLSTACK RECOMENDADO PARA EL FRONTEND DE EQUIPODEV

Para acelerar la entrega de landing pages inmersivas sin reinventar la física desde cero:

| Capa Tecnológica | Framework / Librería Recomendada | Propósito Creativo |
| :--- | :--- | :--- |
| **Motion Orchestration** | **GSAP (GreenSock) + ScrollTrigger** o **Framer Motion** | Animaciones de scrollytelling, pines de viewport, timeline secuencial. |
| **Smooth Scrolling** | **@studio-freight/lenis** | Normalización de inercia de scroll a 60fps sincronizado con GSAP. |
| **3D & Visual Canvas** | **Three.js / React Three Fiber / Spline Runtime** | Interacciones 3D WebGL ligeras, partículas y modelos manipulables. |
| **Componentes Inmersivos** | **Aceternity UI / Magic UI / Tailwind Variants** | Shimmer buttons, tracing borders, aurora backgrounds pre-configurados. |
| **Text Split & Typography** | **GSAP SplitText** o **SplitType** | Revelación tipográfica cinematográfica por líneas/palabras. |

---

## 6. DEFINITION OF DONE CREATIVA (CHECKLIST DE APROBACIÓN OBLIGATORIA)

Ninguna landing page puede ser presentada a la CEO o al Cliente si no cumple la siguiente matriz de auditoría:

- [ ] **1. Profundidad Espacial Auditada:** ¿Posee la pantalla al menos 3 planos visuales identificables (Background texturizado/gradiente, Midground en tarjetas/glass y Foreground interactivo)?
- [ ] **2. Contraste de Escala Tipográfica (1.333+):** ¿El título principal genera impacto visual inmediato diferenciado de los subtítulos por escala y peso tipográfico de alta gama?
- [ ] **3. Orquestación de Entrada:** ¿Existe una secuencia escalonada (`stagger`) perceptible y suave al cargar el viewport, sin parpadeos súbitos?
- [ ] **4. Dinamismo de Scroll:** ¿El usuario experimenta transformaciones reactivas al desplazarse (parallax, cambio de escala, fading o pinning) en lugar de un desplazamiento inerte?
- [ ] **5. Microinteracciones en CTAs:** ¿Cada botón, enlace o tarjeta responde magnéticamente o con una iluminación/sombra fluida ante el hover del cursor?
- [ ] **6. Rendimiento 60 FPS:** ¿Todas las animaciones están restringidas estrictamente a `transform` y `opacity` (`will-change` moderado) evitando repaints y layout shifts (CLS < 0.05)?
- [ ] **7. Fidelidad Mobile-First:** ¿La experiencia se adapta con fluidez táctil y simplificación de partículas en pantallas táctiles sin sacrificar la elegancia visual?

---
*Persistido por la Dirección Creativa de Tête Creative Agency para cumplimiento estricto por parte del Lead Architect, UX Designer y Frontend Developers.*
