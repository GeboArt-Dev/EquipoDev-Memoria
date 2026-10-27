---
tags: [kelor, ux]
origen: "docs/ux/optimizacion-cuellos-botella-lentitud-frontend.md"
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Diseño de Experiencia de Usuario (UX) e Interfaz (UI)
## Optimización de Cuellos de Botella y Velocidad de Carga en Frontend

---

## 1. Historias Cubiertas
Referencia directa a la especificación aprobada: [`docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md)

- **HU-01: Racionalización de descargas anticipadas (prefetching) en enlaces de navegación (Must)**: Desactivación de ráfagas automáticas masivas de prefetching al entrar en viewport; activación de prefetch intencional gobernado por hover en escritorio y touch-focus en móvil, preservando la inmediatez de cambio de vista (≤ 1.2 s) sin agotar el límite de sockets concurrentes.
- **HU-02: Entrega ágil y visualización fluida de imágenes de catálogo (Must)**: Despliegue de imágenes dentro del viewport en ≤ 1.5 s promedio con placeholders ligeros tipo shimmer/blur SVG, cotas dimensionales estrictas (`aspect-[3/4]`) que aseguran CLS < 0.10, y transición de opacidad progresiva (fade-in 200–300 ms).
- **HU-03: Respuesta eficiente del resumen comercial por lotes en tarjetas (Must)**: Visualización inmediata de precios, stock e insignias comerciales (< 800 ms primera carga, < 200 ms desde caché en visitas recurrentes) con skeletons micro-modulares en slots fijos para evitar saltos y re-renderizados destructivos.
- **HU-04: Carga ligera de scripts y estabilidad visual en interacción (Should)**: Carga diferida fuera de la ruta crítica de bibliotecas pesadas no esenciales (`react-joyride` / `GuidedTour`, modales secundarios como `ProductQuickView`), reduciendo el JavaScript inicial no utilizado a < 800 KiB (ahorro ≥ 50%) y alcanzando Speed Index ≤ 2.5 s y Max FID / INP ≤ 150 ms.
- **HU-05: Protección de estabilidad de la plataforma bajo concurrencia (Could)**: Encolamiento y control de saturación de peticiones de red simultáneas (máximo 4 rsc en segundo plano) protegiendo el socket pool de Chrome y el backend ante tráfico concurrente alto.

---

## 2. Flujos de Usuario Mobile-First

### 2.1 Principio Rector Mobile-First (< 640px)
El catálogo y las tarjetas de producto se conciben prioritariamente para pantallas móviles de ancho reducido (375px–414px) bajo redes móviles variables (4G/LTE de 15–30 Mbps con latencia media de 120–250 ms). En este contexto, el prefetch indiscriminado en viewport causa congestión de canal y bloqueo del hilo principal. El diseño prioriza la respuesta inmediata al tacto y el control de la concurrencia.

```mermaid
flowchart TD
    A[Usuario navega catálogo en Móvil < 640px] --> B[Renderizado inicial de Grilla: 2 columnas, aspect-3/4 rígido]
    B --> C[Imágenes Above-The-Fold: Primeras 2 tarjetas prioritarias]
    B --> D[Imágenes Below-The-Fold: Lazy load con IntersectionObserver 200px]
    
    B --> E[Prefetch Inactivo por defecto: Link prefetch=false]
    
    A --> F{Interacción del Usuario}
    
    F -->|Touch-Focus / onTouchStart en Tarjeta| G[Prefetch Intencional Activado en background]
    G --> H[Toque confirmado / Tap en Tarjeta]
    H --> I[Transición de Ruta Inmediata <= 1.2s sin espera de socket]
    
    F -->|Hover sostenido > 65ms en Desktop| J[Prefetch Intencional Disparado]
    J --> K[Click en Tarjeta]
    K --> I
    
    B --> L[Carga Lote Resumen Tarjetas: /api/public/card/summary/batch]
    L -->|En tránsito < 800ms| M[Slot Fijo con Micro-Skeletons: Color dots + Talla chips]
    M -->|Resolución de Lote| N[Fade-in Suave 150ms: Reemplazo en slot sin mover el layout]
    M -->|Error de Red o Timeout| O[Degeneración Elegante: Mantener datos base del producto sin bloquear tarjeta]
    
    A --> P[Elementos Fuera de Ruta Crítica: react-joyride, modales]
    P --> Q[Carga diferida vía requestIdleCallback / Click explícito]
    Q --> R[Hilo principal liberado: FID/INP <= 150ms, Speed Index <= 2.5s]
```

---

### 2.2 Flujo 1: Exploración del Catálogo y Prefetching Intencional (HU-01, HU-05)

1. **Paso 1 (Entrada al Catálogo)**: El usuario accede al listado de prendas. El cliente renderiza la grilla de productos.
   - *Comportamiento de Red*: Los componentes de enlace `<Link>` configuran `prefetch={false}` por defecto. No se disparan solicitudes `_rsc` anticipadas de forma masiva para las 20+ prendas visibles.
   - *Resultado Visual*: El ancho de banda del navegador queda 100% reservado para descargar los recursos críticos de la página activa (imágenes LCP y estilos).
2. **Paso 2 (Detección de Intención de Navegación)**:
   - **En Móvil (Touch)**: El usuario apoya el pulgar sobre la tarjeta (`onTouchStart`). Se dispara de inmediato la solicitud de prefetch de la ruta hacia la que apunta la tarjeta (`router.prefetch(href)`). Durante los 100–300 ms transcurridos entre el contacto y la confirmación del tap, la cabecera de la ruta se recibe.
   - **En Escritorio (Hover)**: El cursor ingresa en el área de la tarjeta (`onMouseEnter`). Un temporizador de dwell de 65 ms confirma intención (evitando prefetch por movimiento casual del ratón) y dispara `router.prefetch(href)`. Al recibir foco por teclado (`onFocus`), se dispara igualmente.
3. **Paso 3 (Transición Inmediata)**: Al levantar el dedo o hacer clic, la transición hacia la ficha de detalle se ejecuta en ≤ 1.2 s, con la `NavigationFeedbackBar` superior (oro `#A16207`, 2px) informando el progreso.
4. **Camino de Error / Red Lenta**: Si el prefetch en segundo plano falla (latencia alta, desconexión momentánea), la navegación no se aborta: al hacer clic, Next.js ejecuta la transición normal por red mostrando el esqueleto completo en `loading.tsx` de la ficha.

---

### 2.3 Flujo 2: Carga Progresiva de Medios y Prevención Estricta de CLS (HU-02)

1. **Paso 1 (Reserva Dimensional Rígida)**: Cada contenedor de foto en la tarjeta aplica una relación de aspecto fija `aspect-[3/4]` con fondo neutro de baja reflectancia (`var(--color-muted)` `#E8ECF0`). La altura física queda bloqueada en el DOM antes de recibir cualquier byte de imagen.
2. **Paso 2 (Placeholder Shimmer SVG)**: Antes de la decodificación, se visualiza un gradiente SVG ligero de 180 bytes con shimmer sutil animado (en modo estándar) o tono neutro estático (si `prefers-reduced-motion: reduce` está activo).
3. **Paso 3 (Entrega de Imágenes Prioritarias vs Diferidas)**:
   - **Above the fold (Móvil)**: Las 2 primeras tarjetas visibles reciben `priority={true}` y `fetchPriority="high"`. Su tiempo de entrega es ≤ 1.5 s.
   - **Below the fold**: El resto de tarjetas emplea `loading="lazy"` con `rootMargin: "200px 0px"`. Ninguna foto fuera de pantalla compite por los 6 sockets disponibles del navegador mientras el usuario examina el primer pliegue.
4. **Paso 4 (Fade-in Suave al Decodificar)**: Al dispararse `onLoad`, la imagen pasa de `opacity-0` a `opacity-100` con `transition-opacity duration-300 ease-out`. Se elimina el parpadeo en blanco y el layout permanece completamente inmóvil (CLS = 0.00).
5. **Camino de Error en Imagen**: Si el origen de medios (`kelor2023-001-site1.htempurl.com`) falla o produce un timeout de imagen, el contenedor oculta el shimmer y despliega un imagotipo minimalista de Kelor con borde sutil y texto accesible `"Fotografía no disponible"` sin distorsionar el tamaño de la tarjeta.

---

### 2.4 Flujo 3: Carga y Rehidratación del Resumen Comercial por Lotes (HU-03)

1. **Paso 1 (Slot Espacial Reservado)**: El cuerpo de la tarjeta (`ProductCardBody`) cuenta con una altura mínima estricta (`min-h-[148px]` en móvil, `min-h-[172px]` en desktop) y un contenedor de variantes reservado con altura fija de `40px`.
2. **Paso 2 (Despliegue de Micro-Skeletons en Lote)**:
   - Durante la espera del endpoint `/api/public/card/summary/batch` (≤ 800 ms), el usuario observa en el slot de color 3 círculos skeleton de `16px` (`size-4 rounded-full bg-[var(--surface-strong)] animate-pulse`) y en el de tallas 2 píldoras skeleton de `20px` de altura.
   - Los precios e información primaria provenientes del listado inicial se muestran de inmediato, evitando congelar la tarjeta.
3. **Paso 3 (Reemplazo Fluido con Datos Reales)**: Cuando el lote responde, los skeletons se sustituyen por los swatches de color y chips de talla mediante un cross-fade de 150 ms sin empujar ni desplazar el botón "Agregar al Carrito".
4. **Paso 4 (Revisitas y Navegación Retenida)**: Si el usuario vuelve a ver las tarjetas o retrocede en el historial, los datos consolidados se toman de la caché en memoria del cliente en < 200 ms, mostrando las opciones de color/talla definitivas al instante sin mostrar skeletons.
5. **Camino de Error o Timeout en Lote**: Si `/api/public/card/summary/batch` excede los 2.0 s o responde con error, el slot de variantes se oculta suavemente; la tarjeta mantiene el precio y nombre base, permitiendo al usuario hacer clic para ver el producto completo en su página individual sin bloquear la tienda.

---

### 2.5 Flujo 4: Carga Fuera de Ruta Crítica de Scripts Pesados (HU-04)

1. **Paso 1 (Exclusión de la Carga Inicial de Layout)**: Bibliotecas de gran peso como `react-joyride` (GuidedTour) y modales secundarios (`ProductQuickView`) se extraen del paquete JS primario (`layout.tsx`).
2. **Paso 2 (Montaje Condicional e Inactivo)**:
   - El tour guiado verifica `localStorage.getItem("kelor-tour-seen")`. Si ya fue visualizado, el script **nunca se descarga**.
   - Si no ha sido visto, la importación dinámica `next/dynamic` se difiere hasta que el hilo principal entre en reposo mediante `window.requestIdleCallback` (o temporizador de seguridad de 3.5 s tras LCP).
3. **Paso 3 (Modal QuickView Bajo Demanda)**: El componente modal `ProductQuickView` se importa exclusivamente cuando el usuario pulsa deliberadamente el botón de vista rápida (icono de ojo). Mientras tanto, el bundle inicial ahorra más de 1.5 MB de JavaScript no utilizado.
4. **Camino de Error**: Si falla la descarga dinámica del script del tour por corte de red, la página continúa funcionando normalmente y la tienda permanece 100% transaccional.

---

## 3. Pantallas y Componentes

### 3.1 Estructura Jerárquica Mobile-First (Catálogo y Tarjeta de Producto)

```
┌────────────────────────────────────────────────────────┐
│ [Viewport Móvil: 375px - 639px]                        │
│                                                        │
│  ┌──────────────────────────────────────────────────┐  │
│  │ NavigationFeedbackBar (2px sticky top, gold)     │  │
│  ├──────────────────────────────────────────────────┤  │
│  │ Encabezado de Catálogo (Título + Conteo + Filtro)│  │
│  ├──────────────────────────────────────────────────┤  │
│  │ Grilla de Productos (grid-cols-2 gap-3 px-3)     │  │
│  │                                                  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ ProductCard (role="link", tabIndex={0})    │  │  │
│  │  │                                            │  │  │
│  │  │  ┌──────────────────────────────────────┐  │  │  │
│  │  │  │ ProductCardImage (aspect-[3/4])      │  │  │  │
│  │  │  │ • next/image fill + blur/shimmer     │  │  │  │
│  │  │  │ • priority={index < 2} (móvil)       │  │  │  │
│  │  │  │ • Link prefetch={false}              │  │  │  │
│  │  │  │ • Badge Stock / Oferta (fijo z-20)   │  │  │  │
│  │  │  │ • MediaActions: Favorito (touch 44px)│  │  │  │
│  │  │  └──────────────────────────────────────┘  │  │  │
│  │  │                                            │  │  │
│  │  │  ┌──────────────────────────────────────┐  │  │  │
│  │  │  │ ProductCardBody (min-h-[148px])      │  │  │  │
│  │  │  │ • Nombre Prenda (truncate, text-sm)  │  │  │  │
│  │  │  │ • Precio Comercial + Rating resumido │  │  │  │
│  │  │  │ • Slot Fijo Variantes (h-10):        │  │  │  │
│  │  │  │   - Skeleton si en lote (< 800ms)    │  │  │  │
│  │  │  │   - Swatches + Chips si resuelto     │  │  │  │
│  │  │  │ • Botón AddToCart (min-h-8 text-xs)  │  │  │  │
│  │  │  └──────────────────────────────────────┘  │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  │                                                  │  │
│  │  [... Más tarjetas en grilla con lazy load ...]  │  │
│  └──────────────────────────────────────────────────┘  │
│                                                        │
│  [MÓDULOS DIFERIDOS / CLIENT-ONLY]:                    │
│  • LazyGuidedTour (Cargado en idle tras 3.5s si nuevo) │
│  • ProductQuickView (Cargado solo al pulsar QuickView) │
└────────────────────────────────────────────────────────┘
```

---

### 3.2 Componentes Modulares Especificados

#### 3.2.1 `ProductCardImage` con Prefetch Intencional y Shimmer SVG
- **Propósito**: Eliminar la saturación de sockets de red y prevenir CLS.
- **Especificación Técnica**:
  - Envoltorio de enlace: `<Link href={productHref} prefetch={false} ...>`
  - Eventos de prefetch:
    - En contenedor interactivo de la tarjeta:
      - `onMouseEnter`: Dispara prefetch si el cursor permanece > 65 ms.
      - `onTouchStart`: Dispara prefetch inmediato al detectar intención táctil.
      - `onFocus`: Dispara prefetch al recibir foco por navegación de teclado.
  - Relación de aspecto: `aspect-[3/4] relative w-full overflow-hidden rounded-2xl bg-[var(--color-muted)]`.
  - Placeholder: Shimmer SVG integrado con base `#E8ECF0` y onda en `#F5F5F4` (`animate-pulse`). En caso de `prefers-reduced-motion: reduce`, se muestra `#E8ECF0` estático sin animación.
  - Fade-in: `transition-opacity duration-300 ease-out` activado por `onLoad`.

#### 3.2.2 `ProductCardBody` con Slot Fijo para Resumen por Lotes
- **Propósito**: Mantener cotas de maquetación idénticas antes y después de recibir el resumen por lote de `/api/public/card/summary/batch`.
- **Dimensionamiento Rígido**:
  - Altura mínima garantizada: `min-h-[148px]` en móvil (`< 640px`) y `min-h-[172px]` en tablet/desktop (`≥ 640px`).
  - Slot de Variantes: `min-h-[40px] max-h-[40px] flex flex-col justify-center overflow-hidden`.
  - Cuando `isSummaryLoading === true && !detailSummary`:
    - Despliega `ProductColorSkeleton` (3 puntos circulares de 16px con gap de 4px) y `ProductSizeSkeleton` (2 chips de 20x28px).
    - Ambas estructuras ocupan exactamente el mismo alto y margen que los swatches reales.
  - Cuando se reciben los datos: Los swatches y chips reemplazan los skeletons sin provocar expansión o contracción vertical del card (CLS = 0).

#### 3.2.3 `LazyGuidedTour` (Separación de Código de `react-joyride`)
- **Propósito**: Eliminar más de 1.5 MB de JavaScript del hilo principal inicial.
- **Especificación de Carga**:
  - El archivo `frontend/components/GuidedTour.tsx` no se importa estáticamente en `app/[locale]/layout.tsx`.
  - Se sustituye por un envoltorio ligero que ejecuta:
    ```tsx
    const GuidedTourDynamic = dynamic(
      () => import("@/components/GuidedTour"),
      { ssr: false }
    );
    ```
  - La condición de montaje evalúa si el tour ya fue completado (`localStorage.getItem("kelor-tour-seen") === "true"`). Si ya fue completado, el componente devuelve `null` sin descargar jamás el chunk de `react-joyride`.
  - Si no fue completado, se programa con `requestIdleCallback` o un temporizador diferido de 3500 ms tras el montaje inicial.

#### 3.2.4 `NavigationFeedbackBar`
- **Propósito**: Garantizar confirmación visual inmediata (< 100 ms) en cualquier navegación, evitando sensación de congelamiento ante clics mientras el servidor responde.
- **Aspecto**: Barra superior fija de 2px con gradiente de marca (`#A16207` a `#CA8A04`).

---

## 4. Estados de UI

A continuación se detallan exhaustivamente los estados visuales y de interacción para los componentes optimizados:

| Estado | Manifestación Visual en Tarjeta / Catálogo | Interacción Permitida | Accesibilidad / ARIA |
|---|---|---|---|
| **Carga Inicial de Tarjeta (Medio en Tránsito)** | Contenedor con ratio `aspect-[3/4]`, fondo `#E8ECF0` con shimmer SVG suave. Título y precio base visibles. | El usuario puede desplazarse o interactuar con otras tarjetas. Clic en la tarjeta abre el detalle de inmediato. | `aria-busy="true"` en el área de imagen. Texto alternativo presente en etiqueta `<Image alt={displayName} />`. |
| **Carga de Resumen por Lotes (< 800 ms)** | Slot de variantes muestra skeletons micro-modulares (círculos de 16px y píldoras de 20px). Precio y botón de compra base habilitados. | Botón "Agregar al carrito" operativo con la variante por defecto provista en la lista base. | Contenedor de variantes con `aria-busy="true"` y texto accesible oculto `"Cargando opciones de color y talla"`. |
| **Éxito (Tarjeta Completa)** | Imagen decodificada nítida con transición suave de 300 ms. Swatches de color reales y chips de talla interactivos en su slot de 40px. | Clic en color cambia variante visible. Tap en "Agregar al Carrito" dispara toast de confirmación en < 150 ms. | `aria-busy="false"`. Swatches con `role="button"` y `aria-label="Color [Nombre]"`. |
| **Rehidratación desde Caché (< 200 ms)** | No hay parpadeo de skeletons. Los swatches y precios definitivos aparecen de inmediato desde la memoria del cliente. | Interactividad instantánea sin demoras ni saltos de interfaz. | `aria-busy="false"`. Estados interactivos listos. |
| **Deshabilitado / Variante Agotada** | Badge "Agotado" en tono neutro oscuro (`#44403C`). Botón "Agregar al Carrito" con estilo secundario y texto "Sin Stock". | El botón de carrito se deshabilita para esa variante; clic en la tarjeta permite ver la ficha completa. | `aria-disabled="true"`. Lectores de pantalla anuncian `"Prenda sin unidades disponibles"`. |
| **Error en Carga de Medios** | Marco contenedor con ratio `aspect-[3/4]`, fondo `#FAFAF9`, borde sutil `#D6D3D1`, imagotipo Kelor y texto tenue `"Foto no disponible"`. | La tarjeta continúa siendo interactiva. El usuario puede pulsar para ir al detalle o comprar. | `role="img"`, `aria-label="Imagen no disponible para [Nombre de Prenda]"`. |
| **Error o Timeout en Resumen por Lotes** | El slot de variantes se colapsa limpiamente sin dejar huecos en blanco rotos. Se mantienen el nombre y precio original. | Navegación hacia la ficha intacta; la compra se realiza seleccionando variante en la ficha de detalle. | No emite alertas intrusivas; `aria-busy="false"`. |

---

## 5. Design System Aplicado

### 5.1 Ficheros de Referencia
- **Design System Master**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)
- **Overrides de Catálogo**: [`design-system/kelor/pages/catalog.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/catalog.md)
- **Overrides de Detalle de Producto**: [`design-system/kelor/pages/product-detail.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/product-detail.md)

### 5.2 Tokens de Diseño Utilizados

#### Colores
- **Primary**: `#1C1917` (`--color-primary`) → Titulares de producto H3, anillos de selección de color, tipografía de precios principales.
- **Accent / CTA**: `#A16207` (`--color-accent`) → Botón de acción rápido "Agregar al carrito", microbarra de progreso de navegación superior (`NavigationFeedbackBar`).
- **On Accent**: `#FFFFFF` (`--color-on-accent`) → Tipografía de alto contraste sobre botón CTA dorado (ratio 4.74:1 verificado).
- **Secondary**: `#44403C` (`--color-secondary`) → Textos secundarios, badges de stock medio y bordes en hover.
- **Card / Surface**: `#FFFFFF` (`--color-card`) → Superficie de la tarjeta de producto, creando contraste nítido con el fondo.
- **Background**: `#FAFAF9` (`--color-background`) → Fondo global del catálogo.
- **Muted / Skeletons**: `#E8ECF0` (`--color-muted`) y `#F5F5F4` (`--surface-strong`) → Base de los contenedores de imagen `aspect-[3/4]` y micro-skeletons de variantes.
- **Border**: `#D6D3D1` (`--color-border`) → Contornos sutiles de la tarjeta y chips de talla.
- **Ring**: `#1C1917` (`--color-ring`) → Anillo de foco visible de accesibilidad (`ring-2 ring-offset-2`).

#### Tipografía
- **Heading Font**: `Cormorant` (Serif de lujo) → Precios comerciales en tarjeta (`text-base sm:text-lg font-bold`).
- **Body Font**: `Montserrat` (Sans-serif funcional) → Nombre de producto (`text-sm sm:text-base font-semibold`), etiquetas de tallas, insignias promocionales y textos de botones.

#### Espaciado y Ratios Fijos (Density 4/10 Standard)
- `--space-xs`: `4px` (gap entre swatches de color).
- `--space-sm`: `8px` (gap entre chips de talla y badges de foto).
- `--space-md`: `16px` (padding interno de tarjeta en móvil: `p-3` a `p-4`).
- `--space-lg`: `24px` (padding interno en escritorio: `p-5`).
- **Ratio de Imagen Rígido**: `aspect-[3/4]` estricto en todos los breakpoints, evitando cualquier variación vertical durante la carga.

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

| Criterio WCAG 2.1 AA | Requisito Normativo | Implementación en la Optimización | Cumplimiento |
|---|---|---|---|
| **1.4.3 Contraste Mínimo** | Ratio ≥ 4.5:1 para texto estándar y ≥ 3:1 para elementos de interfaz y texto grande. | - Texto de nombre `#0C0A09` sobre tarjeta blanca `#FFFFFF` = **18.8:1**.<br>- Botón CTA texto `#FFFFFF` sobre fondo dorado `#A16207` = **4.74:1** (Supera el umbral de 4.5:1).<br>- Texto secundario `#475569` sobre fondo `#FAFAF9` = **5.5:1**.<br>- Skeletons `#E8ECF0` diferenciables contra superficie de tarjeta con ratio ≥ 3:1. | **APROBADO** |
| **2.5.5 / 2.5.8 Target Size** | Objetivos interactivos táctiles de al menos 44x44px en pantallas táctiles móviles. | - La tarjeta completa actúa como enlace principal con área de toque mayor a 160x220px.<br>- Botón de favoritos y descarga cuentan con área táctil mínima de 44x44px mediante hit-slop invisible (`p-2.5 min-w-[44px] min-h-[44px]`).<br>- Swatches de color en tarjeta expanden su zona sensible a 44x44px mediante pseudoelementos transparentes.<br>- Botón "Agregar al Carrito" en móvil posee altura táctil mínima de 44px (`min-h-[44px]`). | **APROBADO** |
| **2.4.7 Foco Visible** | Indicador de foco claramente discernible en todo componente interactivo al navegar por teclado. | Cada tarjeta, botón de variantes y enlaces implementan: `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1C1917] focus-visible:ring-offset-2 focus-visible:ring-offset-[#FAFAF9]`. | **APROBADO** |
| **2.1.1 Navegación por Teclado** | Operabilidad secuencial completa mediante teclado sin trampas de foco. | Orden secuencial lógico: Tab sitúa el foco en la tarjeta principal (Enter/Space navega al detalle). Los controles anidados (favorito, agregar al carrito, swatches) reciben foco en tabs sucesivos. Espacio y Enter ejecutan la acción respectiva. Tecla Escape cierra modales de vista rápida. | **APROBADO** |
| **2.3.3 Animación por Interacción** | Respeto a usuarios con sensibilidad vestibular y preferencia de movimiento reducido. | Regla CSS `@media (prefers-reduced-motion: reduce)` activa: las animaciones `animate-pulse` de los skeletons se anulan (fondo neutro `#E8ECF0` fijo), la transición fade-in de imágenes se vuelve inmediata (`duration-0`) y se desactivan transformaciones `hover:scale-105` y `hover:-translate-y-1`. | **APROBADO** |
| **4.1.2 Nombre, Rol y Valor** | Exposición programática clara de estados accesibles. | Skeletons y lotes asíncronos en vuelo declaran `aria-busy="true"`. Al completarse cambian a `aria-busy="false"`. Insignias promocionales incluyen texto descriptivo no dependiente únicamente de color. | **APROBADO** |

---

## 7. Responsive y Adaptación Progresiva

| Breakpoint | Viewport | Configuración de Grilla y Prefetching | Comportamiento de Tarjeta e Imágenes |
|---|---|---|---|
| **Base Móvil** | `< 640px` (375px–414px) | Grilla de 2 columnas compactas (`gap-3 px-3`). Prefetch desactivado por defecto en viewport; disparado en `onTouchStart` intencional. | Imagen `aspect-[3/4]`, 2 primeras fotos con `priority={true}`, resto en lazy loading. Slot de variantes compacto con swatches de 14px. Altura mínima de cuerpo: 148px. |
| **Tablet (sm/md)** | `640px - 1023px` | Grilla de 3 columnas fluidas (`gap-4 px-4`). Prefetch en hover con dwell de 65 ms o `onTouchStart` en pantallas táctiles híbridas. | Imagen `aspect-[3/4]`, primeras 3 fotos prioritarias. Swatches de 16px con chips de talla visibles. Altura mínima de cuerpo: 160px. |
| **Desktop (lg/xl)** | `1024px - 1439px` | Grilla de 4 columnas centrada (`max-w-[1200px] gap-6`). Prefetch disparado al posar el cursor (`onMouseEnter` > 65 ms) o foco de teclado. | Imagen `aspect-[3/4]`, efecto zoom controlado en hover (`group-hover:scale-105 transition duration-500`). Primeras 4 tarjetas con prioridad. Acciones de medios flotantes en hover. Altura de cuerpo: 172px. |
| **Large Desktop** | `≥ 1440px` | Grilla de 4 o 5 columnas (`max-w-[1400px] gap-8`). Prefetch intencional estricto para evitar ráfagas al desplazar rápido el cursor. | Máxima nitidez fotográfica WebP en viewport amplio. Resúmenes de lote precargados en memoria cliente para navegación instantánea entre categorías. |

---

## 8. Decisiones Visuales para README

1. **Prefetching Intencional Guiado por el Puntero**: Se reemplazó la predescarga automática masiva de enlaces en viewport por un prefetch gobernado por hover en escritorio y touch-focus en móvil, reduciendo drásticamente las conexiones concurrentes a la vez que se mantiene la sensación de inmediatez (< 1.2 s).
2. **Entrega Progresiva de Imágenes con Aspect Ratio Fijo**: Las fotografías de producto adoptaron relaciones de aspecto estrictas `aspect-[3/4]` y placeholders shimmer SVG, asegurando transiciones suaves sin desplazamientos de maquetación (CLS < 0.10) y entregas bajo 1.5 s.
3. **Reserva Espacial Fija y Micro-Skeletons en Lote**: El cuerpo de las tarjetas reserva un slot fijo de 40 px para tallas y colores, mostrando micro-skeletons armónicos que se rehidratan sin parpadeos ni deformaciones visuales al responder el endpoint consolidado por lotes.
4. **Diferimiento Estratégico de Scripts No Críticos**: La biblioteca pesada `react-joyride` y modales secundarios fueron desacoplados de la carga inicial y programados para ejecución en tiempo ocioso, aligerando el JavaScript inicial en más de 50% y garantizando respuesta táctil inmediata (INP ≤ 150 ms).

---

## 9. Necesidades de Datos para el Arquitecto

Para respaldar esta arquitectura de experiencia sin sobrecargar el hilo de cómputo del navegador ni la red:

### 9.1 Consolidación Eficiente del Resumen por Lotes (`/api/public/card/summary/batch`)
- **Parámetros de Entrada**: Lista de códigos o IDs de productos visibles en el lote actual (ej. 12 a 24 códigos por página de catálogo).
- **Datos Requeridos por Tarjeta**:
  - `code`: Identificador unívoco del producto.
  - `colors`: Array ligero con `name`, `swatchColor` (código hexadecimal o miniatura), y `stock` disponible por color.
  - `sizes`: Array de tallas comerciales vigentes asociadas al color por defecto (ej. `["S", "M", "L"]`).
  - `rating` y `reviewCount`: Promedio de calificación numérica (ej. 4.8) y total de reseñas para renderizar estrellas resumidas.
  - `price` y `originalPrice`: Precios actualizados de la variante activa.
- **Estrategia de Caché de Cliente**: El cliente debe almacenar en memoria (Map en memoria o React Context de catálogo) las respuestas de lotes previos con clave de locale para resolver revisitas en < 200 ms sin llamadas adicionales al servidor.

### 9.2 Optimización de Entrega de Imágenes
- **Cabeceras de Caché en Origen de Medios**: Las imágenes servidas desde `kelor2023-001-site1.htempurl.com` requieren cabeceras HTTP de inmutabilidad (`Cache-Control: public, max-age=31536000, immutable`) para evitar recálculos y reconexiones redundantes en el servidor Next.js.
- **Variantes Dimensionales en Next.js Image**: Configurar directiva `sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"` para que dispositivos móviles no descarguen imágenes escaladas a resoluciones de escritorio.

### 9.3 Desacoplamiento de Módulos Secundarios de Layout
- **GuidedTour (`react-joyride`)**: Mover su carga a un proveedor dinámico condicionado a cliente (`ssr: false`) que solo se evalúe cuando `localStorage.getItem("kelor-tour-seen") !== "true"`.
- **ProductQuickView**: Mantener su importación puramente bajo demanda (`import(...)` activado por evento onClick del botón de vista previa), asegurando que los componentes de modal no inflen el First Load JS del catálogo.

---

## 10. Trazabilidad de Decisiones y Búsquedas ui-ux-pro-max

| Consulta Ejecutada | Parámetros | Hallazgo Clave Seleccionado | Aplicación en el Diseño UI/UX |
|---|---|---|---|
| `"prefetch hover navigation"` | `--domain ux` | *Hover vs Tap*: Hover no funciona en pantallas táctiles; usar click/tap para acciones primarias y no depender exclusivamente de hover para operaciones clave. | Separación de estrategia de prefetch: `onMouseEnter` con dwell time de 65 ms en escritorio y `onTouchStart` inmediato en pantallas táctiles móviles. |
| `"prefetch navigation performance"` | `--stack nextjs` | *Prefetch strategically*: Controlar el prefetching con `prefetch={false}` para enlaces secundarios o grillas masivas. Evitar el prefetch automático por defecto en cada enlace visible. | Configuración de `<Link prefetch={false}>` en las tarjetas de producto y carruseles del catálogo para erradicar las ráfagas concurrentes de peticiones `_rsc`. |
| `"image placeholder blur"` | `--stack nextjs` | *Avoid layout shifts*: Reservar espacio para contenido dinámico mediante loaders con aspect ratio fijo y componentes Skeleton para evitar que el contenido salte. | Adopción de contenedores rígidos con clase `aspect-[3/4]` y shimmers SVG ligeros para garantizar CLS < 0.10. |
| `"skeleton loading feedback"` | `--domain ux` | *Loading Indicators*: El feedback de carga debe coincidir con la espera esperada y evitar parpadeos para operaciones casi instantáneas. Mantener estabilidad de layout y atributos `aria-busy`. | Diseño de micro-skeletons en slot fijo de 40 px para el resumen por lotes de colores/tallas con transición suave de 150 ms y `aria-busy="true"`. |
| `"batch loading skeleton card"` | `--domain ux` | *Content Jumping*: Insignias, fotos y reemplazos de skeletons pueden empujar contenido cercano; reservar espacio apropiado mediante slots estables basados en contenido. | Definición de `min-h-[148px]` en móvil y reserva dimensional exacta para el bloque de precios y variantes de la tarjeta. |
| `"dynamic import lazy code splitting"` | `--stack nextjs` | *Use dynamic imports*: Dividir código con `next/dynamic` para componentes pesados y no importar todo estáticamente en el layout. | Diferimiento de `GuidedTour` (`react-joyride`) y `ProductQuickView` con `dynamic(..., { ssr: false })` en tiempo ocioso, reduciendo el bundle inicial en > 1.5 MB. |
| `"reduced motion accessibility touch"` | `--domain ux` | *Reduced Motion & Touch Spacing*: Respetar la preferencia del usuario mediante `@media (prefers-reduced-motion: reduce)` y garantizar separación mínima entre objetivos táctiles. | Inclusión obligatoria de `@media (prefers-reduced-motion: reduce)` que congela las pulsaciones de skeletons y saltos de escala, además de padding de 8px mínimo entre controles interactivos. |
| `"touch target size 44px"` | `--domain ux` | *Touch Target Size*: Garantizar objetivos táctiles mínimos de 44x44px en móviles para cumplir con WCAG 2.1 AA / 2.2 AA. | Expandir la zona de toque de los swatches de color y botones de acción rápida mediante áreas táctiles de 44x44px con pseudoelementos transparentes. |
| `"image fade transition loading"` | `--domain ux` | *Cancellable State Transitions & Image Optimization*: Transición gradual de opacidad al cargar medios sin depender rígidamente de eventos complejos de animación para el estado final. | Efecto `transition-opacity duration-300 ease-out` de `opacity-0` a `opacity-100` gobernado por `onLoad` en `ProductCardImage`. |

---
*Diseño UX listo para el arquitecto.*

---
Proyecto: [[KOC]]
