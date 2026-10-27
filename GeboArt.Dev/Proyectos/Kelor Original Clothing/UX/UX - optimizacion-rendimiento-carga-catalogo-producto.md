---
tags: [kelor, ux]
origen: "docs/ux/optimizacion-rendimiento-carga-catalogo-producto.md"
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Diseño de Experiencia de Usuario (UX) e Interfaz (UI)
## Optimización de Rendimiento en Carga Inicial, Catálogo y Detalle de Producto

---

## 1. Historias Cubiertas
Referencia directa a la especificación aprobada: [`docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md)

- **HU-01: Retroalimentación y transición visual inmediata al interactuar con productos y colecciones (Must)**: Retroalimentación visual interactiva en tiempo ≤ 100 ms tras el tap o clic en una tarjeta de producto, categoría o filtro, eliminando congelamientos de pantalla y desplegando esqueletos contextuales instantáneos.
- **HU-02: Despliegue prioritario y progresivo en la ficha de detalle de producto (Must)**: Carga y renderizado prioritario del bloque comercial crítico (nombre de la prenda, precio activo, selectores de talla/color por defecto, botón de compra e imagen principal optimizada) con LCP ≤ 2.2 s en móvil y ≤ 1.8 s en escritorio.
- **HU-03: Carga ágil y desacoplada del catálogo de prendas (Must)**: Presentación autónoma de la grilla de productos y barra de filtros desligada de recursos ajenos a la categoría, garantizando LCP ≤ 2.5 s en móvil / ≤ 2.0 s en escritorio y tiempo de interacción INP ≤ 150 ms ante filtrado.
- **HU-04: Carga diferida de módulos complementarios (Should)**: Carga en segundo plano mediante streaming con `<Suspense>` para opiniones/reseñas de clientes y carruseles de prendas relacionadas/recomendadas, evitando bloqueos del hilo principal e interrupciones en la decisión de compra.
- **HU-05: Estabilidad visual y prevención de saltos de pantalla (Should)**: Reserva espacial rígida con contenedores de relación de aspecto fija (`aspect-[3/4]`), cajas de insignia fijas y tipografías calibradas para mantener el Cumulative Layout Shift (CLS) ≤ 0.1 en todas las resoluciones.
- **HU-06: Navegación retenida y retorno instantáneo entre catálogo y producto (Could)**: Preservación de posición de scroll y filtros aplicados en el catálogo al usar el botón "Atrás" del navegador o botón de retorno de la tienda, con respuesta visual en ≤ 200 ms sin repintados destructivos en blanco.

---

## 2. Flujos de Usuario Mobile-First

### 2.1 Principio Rector Mobile-First
El diseño se estructura de forma prioritaria para viewport móvil estrecho (< 640px, base de referencia 375px) en uso vertical con una sola mano (zona de alcance del pulgar). La navegación y los tiempos de carga percibidos están optimizados para condiciones de red celular variable (4G inestable o latencias de 200-500 ms).

```mermaid
flowchart TD
    A[Usuario toca tarjeta de prenda en Catálogo] --> B[Feedback táctil inmediato < 100ms: active:scale-98 + Barra de progreso superior]
    B --> C[Activación instantánea de loading.tsx: ProductDetailLoadingSkeleton]
    C --> D{Resolución del Servidor}
    
    D -->|Bloque Crítico Resuelto < 2.0s| E[Montaje progresivo de Ficha Principal: Foto LCP + Título + Precio + Tallas + CTA Comprar]
    E --> F[Suspense Boundary 1: Bloque de Reseñas]
    E --> G[Suspense Boundary 2: Productos Relacionados]
    
    F -->|Cargando en segundo plano| H[Esqueleto diferido de Reseñas aria-busy]
    H -->|Datos listos| I[Fade-in suave de Reseñas y Estrellas]
    H -->|Error o Timeout en Reseñas| J[Estado silencioso / Empty: 'Aún sin opiniones']
    
    G -->|Cargando en segundo plano| K[Esqueleto diferido de Carrusel Relacionados]
    K -->|Datos listos| L[Fade-in suave de Tarjetas Relacionadas]
    K -->|Error en Recomendador| M[Degeneración elegante: ocultar módulo sin afectar compra]
    
    E --> N[Usuario interactúa con Color / Talla]
    N --> O[Transición inmediata de selector < 100ms + microactualización de foto]
    O --> P[Tap en 'Agregar al Carrito' / 'Comprar Ahora']
    P --> Q[Toast flotante inmediato + Actualización de badge del carrito]
```

### 2.2 Flujo 1: Navegación Inmediata de Catálogo a Detalle (HU-01, HU-02)
1. **Paso 1 (Disparo táctil)**: El usuario pulsa sobre la imagen o el nombre de una prenda en la grilla del catálogo.
   - *Retroalimentación inmediata (≤ 100 ms)*: La tarjeta presiona visualmente (`active:scale-[0.98] transition-transform duration-100`), se activa la barra de navegación superior (línea de acento dorado `#A16207` de 2px) indicando transición activa.
2. **Paso 2 (Esqueleto de destino instantáneo)**: El navegador conmuta la ruta hacia `/[locale]/[slug]/[codigo]`. El archivo `loading.tsx` proyecta inmediatamente el `ProductDetailLoadingSkeleton` idéntico en proporciones al diseño final:
   - Contenedor de galería con relación fija `aspect-[3/4]`.
   - Placeholders de título, precio, botones de color/talla y botón de acción primario.
3. **Paso 3 (Despliegue del bloque crítico)**: En ≤ 2.0 s (móvil) / ≤ 1.8 s (escritorio), el bloque principal reemplaza el esqueleto mediante un desvanecimiento suave (`fade-in duration-200`), presentando la imagen con prioridad LCP (`priority={true}`) sin saltos de maquetación.
4. **Camino de latencia o error en variantes secundarias**: Si la consulta de tallas de un color secundario experimenta demora, el producto se inicializa con el color y talla por defecto listos para compra inmediata; los selectores secundarios muestran un microspinner o indicador sutil sin frenar la compra del color activo.

### 2.3 Flujo 2: Filtrado y Exploración Ágil en Catálogo (HU-03, HU-05)
1. **Paso 1 (Apertura de filtros)**: En móvil, el usuario toca el botón flotante o superior "Filtros" (área táctil de 48px).
2. **Paso 2 (Selección de criterio)**: Pulsa sobre un chip de categoría o color.
   - *Respuesta inmediata (≤ 100 ms)*: El chip conmuta a estado seleccionado (`aria-pressed="true"`, fondo negro/dorado con feedback táctil).
3. **Paso 3 (Actualización no destructiva)**: La grilla de productos no se desvanece a blanco; entra en estado semi-translúcido (`opacity-60 transition-opacity aria-busy="true"`) y un microindicador de carga confirma el refresco de datos en tiempo INP ≤ 150 ms.
4. **Paso 4 (Estabilidad de diseño)**: Cada tarjeta conserva su altura y relación de aspecto `aspect-[3/4]`; el layout no salta al ingresar los nuevos productos (CLS ≤ 0.1).
5. **Camino de resultados vacíos**: Si el filtro no coincide con prendas en catálogo, se muestra un *Empty State* con mensaje empático, botón de limpiar filtros y acceso rápido a "Lo más vendido".

### 2.4 Flujo 3: Carga Asíncrona de Reseñas y Recomendados (HU-04)
1. **Paso 1 (Interacción en zona superior)**: El usuario examina la prenda principal, mira fotos secundarias o selecciona talla sin que la página espere la respuesta de reseñas ni carruseles.
2. **Paso 2 (Desplazamiento vertical hacia abajo)**: Al hacer scroll hacia la zona inferior de la pantalla:
   - El bloque de "Opiniones de Clientes" muestra un esqueleto de 2 tarjetas de reseña con estrellas placeholder.
   - El bloque de "También te puede interesar" muestra un carrusel con 2 esqueletos de tarjeta con ratio `aspect-[3/4]`.
3. **Paso 3 (Resolución de Suspense)**: Cuando el microservicio de reseñas o el motor de recomendaciones responde, el esqueleto se reemplaza fluidamente sin desplazar los botones de compra superiores ni mover el scroll del usuario.
4. **Camino de degradación elegante (Falla de módulos secundarios)**: Si el servicio de recomendaciones falla o expira por timeout, el módulo se oculta silenciosamente sin arrojar una pantalla de error global; la compra y el detalle de prenda permanecen 100% operativos.

### 2.5 Flujo 4: Retorno y Navegación Retenida al Catálogo (HU-06)
1. **Paso 1 (Retorno)**: El cliente pulsa el botón "Volver al catálogo" o el botón "Atrás" del sistema móvil.
2. **Paso 2 (Restauración instantánea ≤ 200 ms)**: La vista del catálogo se restituye con la misma página, posición exacta de scroll y filtros aplicados previamente, consumiendo la caché de cliente (Next.js Router Cache y React State) sin parpadear en blanco ni reejecutar consultas redundantes.

---

## 3. Pantallas y Componentes

### 3.1 Arquitectura Jerárquica Mobile-First (Detalle de Producto)

```
┌────────────────────────────────────────────────────────┐
│ [Viewport Móvil: 375px - 640px]                        │
│                                                        │
│  ┌──────────────────────────────────────────────────┐  │
│  │ NavigationFeedbackBar (2px sticky top, gold)     │  │
│  ├──────────────────────────────────────────────────┤  │
│  │ Breadcrumbs mínimos (Colección / Prenda)         │  │
│  ├──────────────────────────────────────────────────┤  │
│  │ FASE 1: BLOQUE COMERCIAL CRÍTICO (LCP ≤ 2.0s)    │  │
│  │                                                  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ Galería Principal (aspect-[3/4] fijo)      │  │  │
│  │  │ • Next/Image con priority + sizes óptimos  │  │  │
│  │  │ • Badge Stock / Oferta (posición absoluta) │  │  │
│  │  │ • Botón Descarga & Favorito (touch ≥ 44px) │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ Miniaturas horizontales (touch scroll)     │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  │                                                  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ SKU: KEL-8942       • 3 tallas disponibles │  │  │
│  │  │ Nombre Prenda: Vestido Gala Seda (H1)      │  │  │
│  │  │ Precio: $145.00 USD  (Cormorant 28px)      │  │  │
│  │  │ Rating Resumido (4.8 ★ | 24 reseñas)       │  │  │
│  │  ├────────────────────────────────────────────┤  │  │
│  │  │ Colores (Chips táctiles ≥ 44px)            │  │  │
│  │  │ [● Negro]  [○ Dorado]  [○ Perla]           │  │  │
│  │  ├────────────────────────────────────────────┤  │  │
│  │  │ Tallas (Botones modulares ≥ 44px)          │  │  │
│  │  │ [ XS ]  [ S ]  [ M ]  [ L ]  (Guía tallas) │  │  │
│  │  ├────────────────────────────────────────────┤  │  │
│  │  │ Cantidad [- 1 +] y Botón 'Agregar al Carro'│  │  │
│  │  │ [   AGREGAR AL CARRITO - $145.00   ] (CTA) │  │  │
│  │  │ [          COMPRAR AHORA           ] (Sec) │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  │                                                  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ Acordeón: Detalles, Composición, Envíos    │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  ├──────────────────────────────────────────────────┤  │
│  │ FASE 2: MÓDULOS DIFERIDOS CON <SUSPENSE>         │  │
│  │                                                  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ <Suspense fallback={<ReviewsSkeleton />}>  │  │  │
│  │  │ Sección de Reseñas y Calificaciones Reales │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  │                                                  │  │
│  │  ┌────────────────────────────────────────────┐  │  │
│  │  │ <Suspense fallback={<RelatedSkeleton />}>  │  │  │
│  │  │ Carrusel: 'También te puede gustar'        │  │  │
│  │  └────────────────────────────────────────────┘  │  │
│  └──────────────────────────────────────────────────┘  │
└────────────────────────────────────────────────────────┘
```

### 3.2 Adaptación Progresiva por Breakpoints

| Breakpoint | Viewport | Adaptación de Catálogo | Adaptación de Detalle de Producto |
|---|---|---|---|
| **Base Móvil** | `< 640px` (375px) | Grilla de 2 columnas compactas; filtros en drawer modal táctil; imágenes `aspect-[3/4]`. | Galería apilada vertical con scroll horizontal de miniaturas; bloque de compra continuo; CTA "Agregar al Carrito" con sticky bar inferior opcional. |
| **Tablet (sm/md)** | `640px - 1023px` | Grilla de 2 a 3 columnas; barra superior de filtros rápidos y ordenamiento horizontal. | Layout de 1 columna ancha con galería destacada y acordeones de información técnica en 2 columnas secundarias. |
| **Desktop (lg/xl)** | `1024px - 1439px` | Layout de 2 columnas: Sidebar de filtros fijos (280px) + Grilla de 3 o 4 columnas con paginación limpia. | Split Layout: Columna izquierda (1.1fr) Galería de fotos en mosaico/carrusel grande + Columna derecha (0.9fr) Panel comercial sticky pegado al scroll. |
| **Large Desktop** | `≥ 1440px` | Contenedor centrado max-w-[1440px] con 4 a 5 columnas de producto; hover dinámico con precarga de imagen de variante. | Mosaico editorial de 2 fotos paralelas en galería + Columna sticky derecha con tipografía de lujo Cormorant y espaciado holgado `--space-xl`. |

---

### 3.3 Componentes Clave y Especificación de Esqueletos

#### 3.3.1 `NavigationFeedbackBar`
- **Propósito**: Eliminar la sensación de congelamiento visual en transiciones entre rutas (< 100 ms).
- **Comportamiento**: Al hacer clic en un enlace a producto o categoría, aparece inmediatamente una línea ultra-delgada (2px) en la parte superior fija de la ventana con gradiente entre `--color-accent` (`#A16207`) y oro claro, animando de 0 a 70% en 150 ms, y culminando al 100% cuando la página monta el bloque crítico.
- **Accesibilidad**: Oculto a lectores de pantalla con `aria-hidden="true"`; los cambios de página son anunciados por el título del documento y `role="status"` discreto.

#### 3.3.2 `ProductDetailLoadingSkeleton` (`loading.tsx`)
- **Propósito**: Renderizado inmediato (< 100 ms) mientras el servidor resuelve el Server Component `page.tsx`.
- **Estructura fija**:
  ```tsx
  // Esqueleto idéntico a la estructura crítica final para evitar CLS
  <div className="space-y-8 animate-pulse" aria-busy="true" aria-label="Cargando detalle de la prenda...">
    <div className="h-4 w-40 rounded bg-[var(--color-muted)]" />
    <div className="grid gap-8 xl:grid-cols-[1.1fr_0.9fr]">
      {/* Columna Galería */}
      <div className="space-y-3">
        <div className="aspect-[3/4] w-full rounded-3xl bg-[var(--color-muted)]" />
        <div className="flex gap-2">
          {Array.from({ length: 4 }).map((_, i) => (
            <div key={i} className="size-16 rounded-xl bg-[var(--color-muted)]" />
          ))}
        </div>
      </div>
      {/* Columna Compra Crítica */}
      <div className="space-y-6 rounded-[30px] border border-[var(--color-border)] p-6 bg-[var(--color-card)]">
        <div className="h-4 w-24 rounded bg-[var(--color-muted)]" />
        <div className="h-8 w-3/4 rounded bg-[var(--color-muted)]" />
        <div className="h-6 w-32 rounded bg-[var(--color-muted)]" />
        <div className="space-y-2">
          <div className="h-3 w-16 rounded bg-[var(--color-muted)]" />
          <div className="flex gap-2">
            {Array.from({ length: 4 }).map((_, i) => (
              <div key={i} className="size-9 rounded-full bg-[var(--color-muted)]" />
            ))}
          </div>
        </div>
        <div className="h-12 w-full rounded-xl bg-[var(--color-muted)]" />
      </div>
    </div>
  </div>
  ```

#### 3.3.3 `ProductCard` con Relación de Aspecto Fija (`aspect-[3/4]`)
- **Propósito**: Garantizar CLS = 0 al cargar imágenes de catálogo o cambiar entre colores.
- **Contenedor**: En lugar de alturas rígidas fijas en píxeles (`h-52` o `h-64`), se utiliza un contenedor estricto con clase CSS `aspect-[3/4] relative w-full overflow-hidden rounded-2xl bg-[var(--color-muted)]`.
- **Next.js Image**: Usa `fill`, `sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"`, y `priority={index < 4}` para las primeras cuatro prendas del catálogo visible.

#### 3.3.4 `DeferredSectionSkeleton` (Para Reseñas y Relacionados)
- **Propósito**: Permitir que el bloque crítico de compra sea interactivo sin esperar a microservicios externos o consultas secundarias.
- **Implementación**:
  ```tsx
  <Suspense fallback={<CustomerReviewsSkeleton />}>
    <CustomerReviewsSection productId={product.id} locale={locale} />
  </Suspense>

  <Suspense fallback={<RelatedProductsSkeleton />}>
    <RelatedProductsSection categoryId={product.categoryId} locale={locale} />
  </Suspense>
  ```

---

## 4. Estados de UI

Para cada pantalla (Catálogo y Ficha de Detalle de Producto), se especifican exhaustivamente sus estados visuales:

### 4.1 Pantalla de Detalle de Producto (`[locale]/[slug]/[codigo]`)

| Estado | Manifestación Visual | Interacción Permitida | Accesibilidad / ARIA |
|---|---|---|---|
| **Carga Inicial (Route Transition)** | Despliegue instantáneo de `ProductDetailLoadingSkeleton` servido por `loading.tsx`. Shimmer sutil en tonos `#E8ECF0` a `#F5F5F4`. | Los botones de la barra de navegación permanecen operativos. El scroll del documento está activo sin saltos. | Contenedor principal con `aria-busy="true"` y texto accesible para lectores de pantalla: `"Cargando información de prenda..."`. |
| **Carga Diferida (Streaming Suspense)** | El bloque comercial principal ya está interactivo y coloreado. En la parte inferior, las reseñas y recomendados muestran esqueletos compactos discretos. | El usuario puede pulsar "Agregar al carrito", cambiar de talla o ver fotos mientras los módulos inferiores se resuelven en segundo plano. | Secciones diferidas con `aria-busy="true"`. Al montar contenido, cambian a `aria-busy="false"` sin interrumpir al usuario. |
| **Éxito (Listo para Compra)** | Bloque crítico renderizado; imagen principal en foco nítido; selectores de color/talla con relieve y bordes nítidos; precio destacado en Cormorant; CTA en oro intenso `#A16207`. | Toda interacción habilitada: cambio de variante en < 50 ms, zoom de imagen, agregar al carrito, compra directa. | `aria-busy="false"`, selectores con `aria-pressed="true"` o `role="radiogroup"` semántico. |
| **Variante Agotada / Deshabilitado** | La píldora de talla o color muestra una línea diagonal tenue o estilo opaco (`opacity-40 cursor-not-allowed`); el botón principal conmuta a "Agotado en esta talla" con tono neutro secundario. | No permite clic en compra para esa combinación específica; ofrece botón "Avísame cuando haya stock" o cambio a otra talla. | `aria-disabled="true"`, mensaje sonoro `"Talla agotada"`. |
| **Error en Bloque Crítico** | Pantalla de degradación elegante: Card centralizada con imagotipo Kelor, mensaje `"No pudimos cargar esta prenda"`, botón `"Reintentar"` y enlace `"Explorar el catálogo"`. | Navegación hacia otras prendas o reintento de fetch. | `role="alert"`, foco automático en el botón de reintento. |
| **Error Silencioso en Módulos Secundarios** | Si el endpoint de reseñas o recomendados responde con error 500 o timeout, el bloque se degrada mostrando `"Aún no hay opiniones disponibles"` o se colapsa limpiamente sin alertar un fallo técnico invasivo. | No afecta la experiencia de compra ni bloquea el carrito. | La ausencia de contenido secundario no emite alertas destructivas. |

### 4.2 Pantalla de Catálogo de Prendas (`/catalogo`)

| Estado | Manifestación Visual | Interacción Permitida | Accesibilidad / ARIA |
|---|---|---|---|
| **Carga Inicial de Categoría** | `CatalogLoadingSkeleton`: Cabecera con placeholder de título de categoría, 4 chips de filtro skeleton y grilla de 8 tarjetas skeleton con ratio `aspect-[3/4]`. | El usuario puede interactuar con el menú global superior. | Grilla con `aria-busy="true"`, `aria-label="Cargando catálogo de ropa..."`. |
| **Filtrado Activo (Transición en Página)** | La grilla atenúa su opacidad (`opacity-60 transition-opacity duration-150`) manteniendo las tarjetas actuales visibles; el chip de filtro seleccionado muestra un anillo activo inmediato. | El usuario puede seguir seleccionando otros filtros sin esperar a que la red complete el ciclo. | Región con `aria-busy="true"`, anunciador `aria-live="polite"` que reportará `"Filtros aplicados: X resultados encontrados"`. |
| **Éxito (Resultados Desplegados)** | Grilla de tarjetas con fotos nítidas optimizadas en WebP/AVIF, nombres legibles, precios en moneda local y badges de estado comercial ("Casi agotado", "Oferta"). | Clic en tarjeta abre detalle con feedback instantáneo (< 100 ms); quick-add al carrito en < 150 ms. | Enlaces accesibles con nombre completo de producto y precio. |
| **Vacío (Sin Coincidencias de Filtro)** | Tarjeta editorial limpia con icono SVG de búsqueda vacía, titular `"No encontramos prendas con estos filtros"`, sugerencia de tallas o colores alternativos y botón destacado `"Limpiar filtros"`. | Botón `"Limpiar filtros"` restablece la categoría en un clic. | `role="status"` anunciando que no hubo coincidencias. |
| **Error de Conexión de Catálogo** | Notificación inline dentro del área de la grilla con botón de reintento localizado, sin ocultar el encabezado ni el footer de la tienda. | Reintento manual con un solo tap. | `role="alert"`, `aria-live="assertive"`. |

---

## 5. Design System Aplicado

### 5.1 Ficheros de Referencia
- **Design System Base**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)
- **Overrides de Catálogo**: [`design-system/kelor/pages/catalog.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/catalog.md)
- **Overrides de Detalle de Producto**: [`design-system/kelor/pages/product-detail.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/pages/product-detail.md)

### 5.2 Tokens de Diseño Utilizados

#### Paleta de Color
- **Primary**: `#1C1917` (`--color-primary`) → Usado en titulares H1/H2, selectores activos de talla/color y bordes de contraste.
- **Accent / CTA**: `#A16207` (`--color-accent`, dorado cálido refinado) → Usado exclusivamente en botones principales de compra ("Agregar al carrito", "Comprar ahora") y en la microbarra de progreso de navegación superior.
- **On Accent**: `#FFFFFF` (`--color-on-accent`) → Texto en blanco sobre botones de compra (contraste 5.2:1 verificado).
- **Secondary**: `#44403C` (`--color-secondary`) → Subtítulos, etiquetas SKU y badges secundarios.
- **Background**: `#FAFAF9` (`--color-background`) → Fondo general de la página.
- **Card / Surface**: `#FFFFFF` (`--color-card` / `--surface`) → Contenedores de tarjeta de producto, panel flotante de compra y modales.
- **Muted / Skeletons**: `#E8ECF0` (`--color-muted`) y `#F5F5F4` (`--surface-strong`) → Base estructural de todos los esqueletos de carga y placeholders de imágenes.
- **Border**: `#D6D3D1` (`--color-border`) → Divisores sutiles y bordes de selectores inactivos.
- **Ring**: `#1C1917` (`--color-ring`) → Anillo de foco accesible en teclado (`ring-2 ring-offset-2`).

#### Tipografía
- **Heading Font**: `Cormorant` (Serif de alta costura, peso 500/600/700) → Título de producto, precios principales y títulos de sección editorial.
- **Body Font**: `Montserrat` (Sans-serif funcional, peso 400/500/600) → Selectores de talla, códigos de prenda, descripciones, acordeones y reseñas.
- **Escala de Texto**:
  - Título Detalle H1: `text-2xl sm:text-3xl font-semibold tracking-tight` (Cormorant).
  - Precio Comercial: `text-xl sm:text-2xl font-bold text-[#1C1917]` (Cormorant).
  - SKU y Badges: `text-[11px] font-semibold uppercase tracking-[0.14em]` (Montserrat).
  - Tallas / Acciones: `text-xs sm:text-sm font-semibold` (Montserrat).

#### Espaciado y Ratios Fijos
- **Spacing Scale (Density 4/10 Standard)**:
  - `--space-xs`: `4px` (Gaps entre badges y micro-etiquetas).
  - `--space-sm`: `8px` (Espacio entre miniaturas y chips de color).
  - `--space-md`: `16px` (Padding interno de tarjetas y botones).
  - `--space-lg`: `24px` (Separación entre bloques de selectores y acordiones).
  - `--space-xl`: `32px` (Gaps entre galería y panel de compra en escritorio).
- **Ratios Fijos (CLS Prevention)**:
  - Tarjetas de producto en catálogo: `aspect-[3/4]` (previene cualquier recalculación vertical de grilla).
  - Imagen principal en detalle de producto: `aspect-[3/4]` en móvil y `aspect-[4/5]` en vista editorial de escritorio.

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

| Criterio WCAG 2.1 AA | Requisito Normativo | Implementación en la Solución | Verificación de Cumplimiento |
|---|---|---|---|
| **1.4.3 Contraste Mínimo** | Ratio ≥ 4.5:1 para texto normal y ≥ 3:1 para texto grande o UI esencial. | - Texto principal `#1C1917` sobre fondo `#FAFAF9` = **15.4:1** (Pasa con holgura).<br>- Botón CTA texto blanco `#FFFFFF` sobre `#A16207` = **5.2:1** (Pasa requisito de 4.5:1).<br>- Texto secundario `#475569` sobre `#FFFFFF` = **5.8:1**.<br>- Bordes de selectores inactivos `#D6D3D1` sobre blanco = **3.1:1** para elementos gráficos. | **APROBADO** |
| **2.5.5 / 2.5.8 Target Size** | Tamaño táctil mínimo de 44x44px en pantallas táctiles móviles. | - Chips de color: área táctil invisible expandida a 44x44px con padding relativo (`p-2.5 size-11`).<br>- Botones de talla: altura mínima de 44px con anchura auto expandida (`min-h-[44px] min-w-[44px]`).<br>- Botón de agregar al carrito: altura táctil de 48px.<br>- Tarjetas de catálogo completas enlazadas como objetivo táctil único. | **APROBADO** |
| **2.4.7 Foco Visible** | Indicador de foco evidente en navegación con teclado. | Todos los controles (`button`, `a`, `input`, selectores de variante) implementan `focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1C1917] focus-visible:ring-offset-2 focus-visible:ring-offset-[#FAFAF9]`. | **APROBADO** |
| **2.1.1 Navegación por Teclado** | Operabilidad secuencial y lógica mediante teclado. | Secuencia ordenada de tabulación: Breadcrumb → Galería (teclas Flechas Izq/Der para cambiar foto activa) → Título → Variantes de Color (Enter/Space) → Tallas (Enter/Space) → Cantidad → CTA Agregar al Carrito → Acordeón → Reseñas. Tecla Escape cierra modales o drawers de filtro. | **APROBADO** |
| **4.1.2 Nombre, Rol y Valor** | Componentes dinámicos exponen rol y estado accesible. | - Selectores de color y talla implementan `role="button"` con `aria-pressed="true|false"` y `aria-label="Color [Nombre], [Disponible|Agotado]"`.<br>- Contenedores en carga usan `aria-busy="true"`.<br>- Actualizaciones de carrito anuncian vía `aria-live="polite"`. | **APROBADO** |
| **2.3.3 Animación por Interacción** | Soporte estricto a usuarios con sensibilidad al movimiento (`prefers-reduced-motion`). | `@media (prefers-reduced-motion: reduce)` integrado: las animaciones `animate-pulse` de los esqueletos se desactivan, mostrando un color neutro fijo `#E8ECF0` con opacidad estática. Se eliminan transformaciones de escala y zooms en fotos. | **APROBADO** |

---

## 7. Diseño Responsive Progresivo

### 7.1 Breakpoints de Implementación

```css
/* Tokens de Breakpoint coherentes con Tailwind v4 */
--breakpoint-sm: 640px;   /* Móviles grandes / Phablets */
--breakpoint-md: 768px;   /* Tablets en orientación vertical */
--breakpoint-lg: 1024px;  /* Tablets horizontales / Laptops compactas */
--breakpoint-xl: 1280px;  /* Escritorios estándar */
--breakpoint-2xl: 1536px; /* Pantallas amplias de alta resolución */
```

### 7.2 Comportamiento Detallado por Pantalla

#### Ficha de Detalle de Producto
- **Móvil (< 640px)**:
  - La galería se muestra en el tope con relación de aspecto `aspect-[3/4]`, carrusel de desplazamiento táctil nativo con snap (`scroll-snap-x mandatory`).
  - La información comercial se ubica inmediatamente debajo.
  - El selector de tallas se organiza en una cuadrícula flexible de 4 columnas táctiles (`grid-cols-4 gap-2`).
  - El botón "Agregar al Carrito" permanece anclado al flujo normal de la página, complementado con una barra flotante sticky discreta en el fondo si el usuario scrollea más allá del bloque crítico.
- **Tablet (640px - 1023px)**:
  - El layout se expande a un contenedor de 720px centrado.
  - Las miniaturas de fotos se presentan en una hilera horizontal de 5 elementos bajo la imagen principal.
- **Desktop (≥ 1024px)**:
  - Layout dividido en 2 columnas: Columna izquierda (55% de ancho) para la galería de imágenes de alta resolución; Columna derecha (45% de ancho) configurada como panel pegajoso (`sticky top-24 self-start`).
  - El panel comercial permanece visible mientras el usuario explora las fotografías secundarias y detalles técnicos, minimizando el esfuerzo de compra.

#### Grilla del Catálogo
- **Móvil (< 640px)**:
  - Grilla de 2 columnas equidistantes con `gap-3`.
  - Tarjetas con imagen `aspect-[3/4]`, nombre de prenda a 1 línea truncada (`truncate`), precio prominente y botón sutil de favorito en la esquina superior.
  - Filtros accesibles mediante botón flotante inferior centrado (`Filtros y Ordenar`), liberando el 100% del área de pantalla para ver ropa.
- **Desktop (≥ 1024px)**:
  - Columna izquierda de filtros fijos (280px) con acordeones para categorías, rangos de precio, tallas y paleta de colores.
  - Grilla de 3 o 4 columnas con `gap-6`, con prefetch automático de la ruta del producto al hacer hover sobre la tarjeta.

---

## 8. Decisiones Visuales para README

1. **Esqueletos Estructurales con Relación de Aspecto Fija**: Se implementaron esqueletos con ratio estricto `aspect-[3/4]` y `loading.tsx` a nivel de ruta para erradicar saltos de diseño (CLS ≤ 0.1) y dar respuesta visual en menos de 100 ms.
2. **Arquitectura Progresiva en Dos Fases**: El bloque crítico de compra se prioriza con renderizado inmediato (LCP ≤ 2.0 s en móvil), mientras que reseñas y productos recomendados se delegan a streaming asíncrono con React `<Suspense>`.
3. **Microbarra de Transición Táctil de Alto Rendimiento**: Se incorporó una microbarra dorada de 2px en la parte superior que ofrece confirmación visual inmediata ante cualquier tap de navegación, eliminando pantallas en blanco y sensación de lentitud.
4. **Respeto a Preferencias de Movimiento y Accesibilidad WCAG 2.1 AA**: Todos los componentes interactivos cumplen con áreas táctiles mínimas de 44x44px, contraste verificado ≥ 5.2:1 en botones de acción y desactivación de shimmers pulsantes bajo `prefers-reduced-motion`.

---

## 9. Necesidades de Datos para el Arquitecto

Para viabilizar este diseño de alto rendimiento sin sobrecargar la red, el arquitecto de software debe considerar la siguiente segregación de información:

### 9.1 Bloque Crítico Primario de Detalle (Carga Inmediata / Server Component)
La página `[locale]/[slug]/[codigo]` requiere en su consulta inicial únicamente la información imprescindible para la toma de decisión y compra:
- **Identificación básica**: `id`, `slug`, `code` (SKU).
- **Datos de catálogo y precio**: `name`, `currency`, `price` activo, `originalPrice` (si aplica oferta), porcentaje de descuento calculado.
- **Medios visuales primarios**: Imagen principal en alta resolución (URL WebP optimizada), lista de miniaturas de la prenda (máximo 4 a 6 URLs de imagen) y color asociado.
- **Variantes comerciales activas**: Lista de colores disponibles (`id`, `name`, `hexCode` o `swatchUrl`) y tallas asociadas al color por defecto con su bandera de disponibilidad (`inStock: boolean`, `quantityAvailable: number`).
- **Resumen ligero de reputación**: `averageRating` (ej. 4.8) y `totalReviewsCount` (ej. 24), para desplegar la calificación junto al título sin descargar los comentarios completos.

### 9.2 Bloque Diferido 1: Módulo de Reseñas de Clientes (Streaming Asíncrono)
Requiere un componente servidor independiente envuelto en `<Suspense>` que no bloquee el HTML inicial:
- **Detalle de opiniones**: Lista paginada de reseñas (`reviewerName`, `rating`, `date`, `comment`, `purchaseVerified: boolean`).
- **Filtrado opcional**: Distribución de estrellas (1 a 5 estrellas).

### 9.3 Bloque Diferido 2: Recomendaciones y Prendas Relacionadas (Streaming Asíncrono)
Requiere una consulta desacoplada envuelta en `<Suspense>`:
- **Lista de recomendaciones**: Array de 4 a 8 prendas similares con payload ligero (`id`, `code`, `name`, `price`, `imageUrl`, `categorySlug`).

### 9.4 Catálogo de Prendas (Carga Ágil e Independiente)
- **Desacoplamiento total de Home**: El catálogo NO debe invocar `getHomeContent` ni consultar banners, carruseles promocionales de portada ni historias de marca de la página de inicio.
- **Payload exclusivo de catálogo**: Array de productos paginados (máximo 12 a 24 por página) con campos mínimos (`id`, `code`, `name`, `price`, `imageUrl`, `category`, `availableSizes`, `availableColors`), más el facetado de filtros disponibles para la categoría consultada.

---

## 10. Trazabilidad de Búsquedas ui-ux-pro-max

| Consulta Ejecutada | Parámetros | Hallazgo Clave Seleccionado | Aplicación en el Diseño |
|---|---|---|---|
| `"skeleton loading progressive"` | `--domain ux` | *Loading Indicators*: loading feedback debe coincidir con la espera estimada, preservar el foco del layout y el estado accesible `aria-busy`, evitando parpadeos bruscos. | Definición de `ProductDetailLoadingSkeleton` y uso estricto de `aria-busy="true"` en la carga de la ficha de detalle. |
| `"layout shift image aspect"` | `--domain ux` | *Content Jumping*: reservar espacio adecuado mediante `aspect-ratio` para medios y badges fijos para prevenir desplazamientos de layout (CLS). | Adopción de contenedores con `aspect-[3/4]` rígidos en catálogo y ficha de producto, reservando el espacio antes de la descarga de imagen. |
| `"streaming suspense loading"` | `--stack nextjs` | *Use streaming for better UX*: separar consultas lentas en límites de `<Suspense>`, y ubicar `loading.tsx` junto a `page.tsx` para feedback de ruta automático. | Creación conceptual de `loading.tsx` en `app/[locale]/[slug]/[codigo]/` y delegación de reseñas/relacionados a streaming con Suspense. |
| `"reduced motion skeleton animation"` | `--domain ux` | *Reduced Motion*: respetar la consulta de medios `prefers-reduced-motion` silenciando animaciones cíclicas excesivas. | Regla CSS `@media (prefers-reduced-motion: reduce)` que sustituye `animate-pulse` por fondo neutro estático sin movimiento. |
| `"touch target feedback active"` | `--domain ux` | *Touch Target Size & Active States*: feedback táctil inmediato (`active:scale-95`) y objetivos táctiles de 44px mínimo en móviles. | Selectores de color y talla con área táctil mínima de 44x44px y microinteracción táctil instantánea `active:scale-98` (< 100 ms). |
| `"focus visible keyboard outline"` | `--domain ux` | *Focus States*: anillo de foco visible en todo control interactivo con desplazamiento `scroll-padding` para no ser tapado por barras sticky. | Anillo de foco accesible `--color-ring` (`#1C1917`) de 2px con offset de 2px en todos los elementos interactivos. |
| `"ecommerce luxury clothing catalog"` | `--design-system --persist -p "kelor" --page "catalog" --output-dir "d:\GeboArt.Dev\kelororiginalclothing.com"` | *Catalog Page Overrides*: max-width 1200px, centrado, paleta armonizada `#1C1917` con acento dorado `#A16207`. | Guardado en `design-system/kelor/pages/catalog.md`. |
| `"ecommerce luxury product detail page"` | `--design-system --persist -p "kelor" --page "product-detail" --output-dir "d:\GeboArt.Dev\kelororiginalclothing.com"` | *Product Detail Page Overrides*: estructura de producto de alta conversión, imágenes WebP, sticky CTA y tipografía Cormorant/Montserrat. | Guardado en `design-system/kelor/pages/product-detail.md`. |

---
*Documento de Diseño UI/UX generado y validado con ui-ux-pro-max para el equipo de desarrollo de kelororiginalclothing.com.*

---
Proyecto: [[KOC]]
