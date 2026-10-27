---
tags: [kelor, adr]
origen: "docs/adr/003-optimizacion-rendimiento-carga-catalogo-producto.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 003: Arquitectura de Optimización de Rendimiento en Carga Inicial, Catálogo y Detalle de Producto

- **Estado**: Propuesto (Esperando aprobación del dueño)
- **Fecha**: 2026-10-20
- **Autor**: Arquitecto de Software
- **Feature**: `optimizacion-rendimiento-carga-catalogo-producto`
- **Especificación Funcional**: [`docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md)
- **Diseño de Experiencia de Usuario**: [`docs/ux/optimizacion-rendimiento-carga-catalogo-producto.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/optimizacion-rendimiento-carga-catalogo-producto.md)
- **Design System Base**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)

---

## Diagnóstico y Calibración Epistémica

La erradicación de los cuellos de botella de rendimiento en la navegación de kelororiginalclothing.com exige una reestructuración de la canalización de datos en el servidor Next.js 16 (React 19) basada en la segregación estricta entre el bloque comercial crítico de compra y los módulos complementarios mediante Server Component Streaming (`<Suspense>`), acompañada de esqueletos de ruta dedicados (`loading.tsx`), contenedores de relación de aspecto estricta (`aspect-[3/4]`), retroalimentación táctil inmediata (< 100 ms) y desacoplamiento absoluto de las consultas del catálogo frente a la portada de inicio.

- `[Seguro]` En `frontend/app/[locale]/[slug]/[codigo]/page.tsx`, `generateMetadata` y `ProductDetailPage` invocan de manera independiente `getProductDetailData`, la cual carece de memoización por petición (`React.cache()`), desencadenando una duplicación innecesaria de 10 a 15 llamadas HTTP POST hacia el backend .NET por cada visita individual.
- `[Seguro]` La función `getProductDetailData` en `frontend/src/services/product-detail.ts` ejecuta de forma síncrona y bloqueante la consulta del detalle base, variantes de color, tallas por cada color, productos relacionados multivariable (destacados, recomendados, mismo modelo) y reseñas para todos los códigos antes de resolver el Server Component.
- `[Seguro]` La ruta `frontend/app/[locale]/[slug]/[codigo]` carece de su propio archivo `loading.tsx`, provocando que el cliente permanezca visualmente congelado durante toda la resolución del servidor sin retroalimentación contextual inmediata.
- `[Seguro]` En `frontend/components/catalog/CatalogPageServer.tsx`, la carga del catálogo ejecuta `getHomeContent(...)`, obligando al servidor a procesar el hero, promociones solapadas (`overlapPromoContent`), carruseles de portada y recomendaciones personalizadas únicamente para extraer categorías y filtros.
- `[Seguro]` El componente `ProductCardImage.tsx` utiliza alturas fijas en píxeles (`h-52 sm:h-64`) mientras que `SectionSkeleton.tsx` utiliza `h-64` rígido, provocando discrepancias de altura en viewport móvil y desplazamientos acumulados de maquetación (CLS > 0.1).
- `[Probable]` La introducción de un microindicador global de transición en cabecera (`NavigationFeedbackBar`) y feedback táctil inmediato en tarjetas (`active:scale-[0.98]`) eliminará la percepción de inactividad reduciendo el tiempo de respuesta percibido por debajo de 100 ms.
- `[Probable]` La segregación de reseñas y prendas recomendadas en fronteras independientes de `<Suspense>` reducirá el tiempo de Largest Contentful Paint (LCP) a ≤ 1.8 s en escritorio y ≤ 2.2 s en redes móviles 4G.
- `[Especulando]` El cacheo en memoria de corta duración (TTL 60 s) para detalles base de prendas públicas disminuirá en más de 65% la carga transaccional concurrente sobre IIS y SQL Server durante campañas de tráfico provenientes de redes sociales.

---

## 1. Contexto y Requerimientos

La especificación aprobada [`docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md) y el diseño de experiencia de usuario [`docs/ux/optimizacion-rendimiento-carga-catalogo-producto.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/optimizacion-rendimiento-carga-catalogo-producto.md) establecen la necesidad urgente de transformar la experiencia de navegación para maximizar la retención de usuarios y la tasa de conversión en móvil y escritorio.

### Historias de Usuario Cubiertas:
1. **HU-01: Retroalimentación y transición visual inmediata al interactuar con productos y colecciones (Must)**: Confirmación táctil y visual en tiempo ≤ 100 ms tras el clic en tarjetas, filtros o categorías, eliminando pantallas congeladas.
2. **HU-02: Despliegue prioritario y progresivo en la ficha de detalle de producto (Must)**: Carga inmediata del bloque crítico (título, precio, selectores de color/talla por defecto, botón de compra e imagen LCP optimizada) con LCP ≤ 2.2 s en móvil y ≤ 1.8 s en escritorio.
3. **HU-03: Carga ágil y desacoplada del catálogo de prendas (Must)**: Despliegue autónomo de la grilla de productos y filtros desligada de recursos ajenos a la categoría, garantizando LCP ≤ 2.5 s en móvil / ≤ 2.0 s en escritorio y tiempo de interacción INP ≤ 150 ms.
4. **HU-04: Carga diferida de módulos complementarios (Should)**: Carga progresiva en segundo plano mediante streaming con `<Suspense>` para reseñas de clientes y carruseles de productos recomendados y relacionados.
5. **HU-05: Estabilidad visual y prevención de saltos de pantalla (Should)**: Reserva espacial rígida con contenedores de relación de aspecto fija (`aspect-[3/4]`), esqueletos proporcionales y tipografías calibradas para mantener CLS ≤ 0.1 en todas las resoluciones.
6. **HU-06: Navegación retenida y retorno instantáneo entre catálogo y producto (Could)**: Retención de posición de desplazamiento y filtros en el catálogo al volver con el botón "Atrás" en ≤ 200 ms sin repintados destructivos en blanco.

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura Progresiva de Dos Fases Basada en RSC Streaming con Suspense Boundaries, Desacoplamiento de Servicios y Reserva Espacial Estricta**:

```mermaid
flowchart TD
    subgraph Browser [Cliente / Navegador Web]
        A[Clic en Producto o Categoría] -->|Feedback táctil < 100ms| B[active:scale-98 + NavigationFeedbackBar]
        B --> C[Activación instantánea de loading.tsx: ProductDetailLoadingSkeleton]
    end

    subgraph Server_Phase1 [Fase 1: Bloque Comercial Crítico - LCP < 1.8s/2.2s]
        C --> D[RSC Page: ProductDetailPage]
        D --> E{React.cache getProductDetailData}
        E -->|Deduplicado con generateMetadata| F[catalogoApi.fetchDetalleProducto + Colores + Tallas por defecto]
        F --> G[Renderizado HTML Primario: Galería LCP priority + Info Compra + CTA Carrito]
    end

    subgraph Server_Phase2 [Fase 2: Streaming Asíncrono con Suspense Boundaries]
        G --> H[Suspense Boundary 1: ProductReviewsSection]
        G --> I[Suspense Boundary 2: ProductRelatedSection]
        
        H -->|Fallback Inmediato| J[ProductReviewsSkeleton aria-busy=true]
        I -->|Fallback Inmediato| K[ProductRelatedSkeleton aria-busy=true]
        
        H -.->|Chunked Transfer en background| L[catalogoApi.fetchResenasProducto]
        L --> M[Streaming HTML: Lista de Reseñas Reales]
        
        I -.->|Chunked Transfer en background| N[tiendaApi.fetchRelacionadosDetalle]
        N --> O[Streaming HTML: Carrusel de Relacionados]
    end

    subgraph Client_Hydration [Montaje Progresivo en Cliente]
        G --> P[Cliente interactivo para Compra y Selectores]
        M --> Q[Fade-in Reseñas sin CLS]
        O --> R[Fade-in Relacionados sin CLS]
    end
```

### 2.1 Patrones de Arquitectura Clave

#### A. RSC Streaming con Suspense Boundaries (HU-02, HU-04)
- La página de detalle `frontend/app/[locale]/[slug]/[codigo]/page.tsx` se divide estructuralmente en dos fases:
  1. **Fase Crítica**: Consulta únicamente los datos indispensables para la compra mediante `getProductDetailData(..., { includeRelated: false, includeReviews: false })`. Retorna inmediatamente el árbol HTML con la galería, el título, precio, selectores y botón de agregar al carrito.
  2. **Fase Diferida (Streaming)**: Las secciones de opiniones y recomendaciones se delegan a dos componentes servidores asíncronos independientes:
     - `<ProductReviewsSection locale={locale} productCode={code} />`
     - `<ProductRelatedSection locale={locale} productCode={code} tipoId={tipoId} modeloId={modeloId} />`
     Ambos envueltos en sus respectivos `<Suspense fallback={...}>`. Next.js transmite la respuesta mediante transferencia por bloques (*chunked transfer encoding*), resolviendo las opiniones y productos similares sin retener el renderizado del bloque crítico ni bloquear la interacción del comprador.

#### B. Route Loading Skeleton Dedicado (HU-01, HU-05)
- Creación de `frontend/app/[locale]/[slug]/[codigo]/loading.tsx`, proyectando de inmediato el componente `ProductDetailLoadingSkeleton`.
- Este esqueleto replica con exactitud matemática el layout del producto:
  - Galería con contenedor de relación fija `aspect-[3/4]` en móvil y `aspect-[4/5]` en desktop.
  - Bloque comercial con reservas para breadcrumbs, título H1, precio, selectores de color, botones de talla y botón CTA de 48px de alto.
  - Atributo `aria-busy="true"` y texto accesible para lectores de pantalla.
  - Se activa en un tiempo menor a 100 ms tras el clic en el catálogo, eliminando la pantalla congelada.

#### C. Desacoplamiento de Servicios en el Catálogo (HU-03)
- Refactorización de `frontend/components/catalog/CatalogPageServer.tsx` para eliminar la dependencia con `getHomeContent(...)`.
- Creación de un servicio especializado `getCatalogBootstrapData(locale)`:
  - Provee las categorías y secciones de navegación directamente desde `categoryShowcaseSeed` y la consulta ligera de tipos activos (`catalogoApi.fetchTipos`), cacheada en memoria con TTL de 300 segundos.
  - No descarga ni procesa los bloques de portada de inicio (`hero`, `overlapPromoContent`, promociones cruzadas o productos recomendados para home).
- Las consultas de prendas se delegan exclusivamente a `getProducts(...)` con paginación optimizada (12 a 24 tarjetas iniciales).

#### D. Microindicador Global de Navegación y Transición Inmediata (HU-01)
- Creación de `NavigationFeedbackBar.tsx`, un Client Component montado en `frontend/app/[locale]/layout.tsx`.
- Intercepta clics sobre enlaces internos (`<a>`) y activa de inmediato (< 5 ms) una barra ultra-delgada (2px) con gradiente dorado (`#A16207` a `#CA8A04`) fija en la parte superior del viewport.
- Detecta la conclusión de la navegación monitoreando los cambios en `usePathname()` y `useSearchParams()`, completando la transición al 100% y desvaneciéndose en 200 ms.
- Se complementa con feedback táctil inmediato en las tarjetas (`active:scale-[0.98] transition-transform duration-100`).

#### E. Prevención de Salto de Diseño (CLS) y Optimización de Imágenes (HU-05)
- Sustitución de alturas fijas en píxeles (`h-52`, `h-64`) por la clase CSS estricta `aspect-[3/4] relative w-full overflow-hidden rounded-2xl bg-[var(--color-muted)]` en `ProductCardImage.tsx`, `SectionSkeleton.tsx` y `CatalogSkeleton.tsx`.
- En la ficha de detalle, la imagen principal del color seleccionado implementa `priority={true}` y `sizes="(max-width: 640px) 100vw, (max-width: 1024px) 55vw, 600px"`.
- En el catálogo, las primeras 4 prendas visibles activan `imagePriority={index < 4}`.

#### F. Estrategia de Caching y Desduplicación por Petición (Next.js & React 19)
- **Desduplicación por Petición (`React.cache`)**: Se envuelven las funciones `getProductDetailData`, `getCatalogBootstrapData` y `fetchCatalogSizeFilterOptions` con `React.cache(...)`. Esto garantiza que `generateMetadata` y `ProductDetailPage` compartan la misma promesa de red durante un ciclo SSR, erradicando la doble llamada al backend C#.
- **Caché en Memoria de Servidor (In-Memory TTL)**: Se implementa una caché en memoria de Node.js con TTL de 60 segundos para los datos de lectura de producto público y colores, reduciendo la latencia de respuesta del servidor en solicitudes consecutivas.
- **Validación en Tiempo Real**: La comprobación estricta de stock disponible se mantiene en tiempo real al agregar prendas al carrito (`addCartItem`) y al iniciar el proceso de checkout.

---

### Componentes Afectados:

1. **`frontend/app/[locale]/[slug]/[codigo]/page.tsx`**:
   - Inclusión de `React.cache()` en la consulta de producto para desduplicar entre `generateMetadata` y la página.
   - Desacoplamiento de la consulta inicial: paso de `{ includeRelated: false, includeReviews: false }`.
   - Adición de límites `<Suspense>` para `<ProductReviewsSection>` y `<ProductRelatedSection>`.
2. **`frontend/app/[locale]/[slug]/[codigo]/loading.tsx` (Nuevo)**:
   - Esqueleto de ruta inmediato (`ProductDetailLoadingSkeleton`) con layout idéntico al bloque crítico y galería con relación fija `aspect-[3/4]`.
3. **`frontend/components/product/ProductReviewsSection.tsx` (Nuevo)**:
   - Server Component asíncrono para streaming de opiniones de clientes.
4. **`frontend/components/product/ProductRelatedSection.tsx` (Nuevo)**:
   - Server Component asíncrono para streaming del carrusel de productos relacionados.
5. **`frontend/components/product/ProductDetailView.tsx`**:
   - Reestructuración para desacoplar el renderizado del bloque crítico comercial frente a las secciones diferidas pasadas como hijos o renderizadas independientemente.
6. **`frontend/components/ui/NavigationFeedbackBar.tsx` (Nuevo)**:
   - Microbarra superior dorada de 2px con retroalimentación instantánea (< 100 ms) ante transiciones de ruta.
7. **`frontend/app/[locale]/layout.tsx`**:
   - Montaje del componente `NavigationFeedbackBar` en la raíz de la aplicación.
8. **`frontend/components/catalog/CatalogPageServer.tsx`**:
   - Desacoplamiento total de `getHomeContent(...)`. Sustitución por `getCatalogBootstrapData(...)`.
9. **`frontend/components/catalog/CatalogSkeleton.tsx` y `SectionSkeleton.tsx`**:
   - Reemplazo de alturas fijas en píxeles por contenedores con relación fija `aspect-[3/4]`.
10. **`frontend/components/home/ProductCardImage.tsx`**:
    - Reemplazo de `h-52 sm:h-64` por contenedor `aspect-[3/4] relative w-full overflow-hidden rounded-2xl bg-[var(--color-muted)]`.
11. **`frontend/src/services/product-detail.ts`**:
    - Soporte completo a opciones de segregación `{ includeRelated?: boolean; includeReviews?: boolean }`.
    - Memoización con `React.cache(...)` y caché en memoria con TTL de 60 segundos para lecturas públicas.
12. **`frontend/src/services/catalog-bootstrap.ts` (Nuevo)**:
    - Servicio optimizado de inicialización de catálogo sin dependencia de la portada.

---

### Archivos a Crear y Modificar:

| Tipo | Archivo | Acción | Responsable |
|---|---|---|---|
| Frontend | `frontend/app/[locale]/[slug]/[codigo]/loading.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/components/ui/NavigationFeedbackBar.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/components/product/ProductReviewsSection.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/components/product/ProductRelatedSection.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/components/product/ProductDetailSkeleton.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/components/product/ProductDetailView.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/catalog/CatalogPageServer.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/catalog/CatalogSkeleton.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/home/SectionSkeleton.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/home/ProductCardImage.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/app/[locale]/layout.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/app/[locale]/[slug]/[codigo]/page.tsx` | Modificar | `frontend-dev` |
| Backend | `frontend/src/services/product-detail.ts` | Modificar | `backend-dev` |
| Backend | `frontend/src/services/catalog-bootstrap.ts` | Crear | `backend-dev` |
| Backend | `frontend/src/services/productService.ts` | Modificar | `backend-dev` |
| QA | `frontend/__tests__/performance-navigation.test.tsx` | Crear | `qa-engineer` |
| QA | `frontend/__tests__/aspect-ratio-cls.test.tsx` | Crear | `qa-engineer` |
| QA | `README.md` | Modificar | `qa-engineer` |

---

## 3. Alternativas Descartadas

### Alternativa 1: Renderizado Total en Cliente (SPA Client-Side Rendering con SWR / React Query)
- **Descripción**: Convertir la página de detalle de producto y catálogo en Client Components puros (`"use client"`), mostrando un esqueleto inmediato en el HTML base y descargando todos los datos vía `fetch` / SWR desde el navegador.
- **Justificación de Descarte**:
  - `[Seguro]` Destruye el posicionamiento orgánico en motores de búsqueda (SEO) y la generación de metadatos dinámicos Open Graph / Twitter Cards esenciales para el comercio electrónico de moda.
  - `[Seguro]` Incurre en un retraso por cascada de red (*waterfall*): el navegador debe descargar y parsear el bundle JavaScript antes de disparar la petición de datos, aumentando el LCP en conexiones celulares 4G en lugar de reducirlo.
  - `[Seguro]` Viola el patrón arquitectónico de Server Components adoptado en Next.js 16 para páginas de producto.

### Alternativa 2: Generación Estática Completa (Static Site Generation - SSG con `generateStaticParams`)
- **Descripción**: Pre-renderizar estáticamente todas las combinaciones de productos y categorías durante el proceso de compilación (`next build`).
- **Justificación de Descarte**:
  - `[Seguro]` El catálogo de Kelor cuenta con cientos de referencias y actualizaciones dinámicas continuas de precios en múltiples monedas (DOP, USD), inventario y disponibilidad en tiempo real provenientes del ERP SQL Server.
  - `[Seguro]` Requiere tiempos de compilación prohibitivos (> 40 minutos) y forzaría invalidaciones continuas en caliente que saturan el backend.
  - `[Probable]` La solución híbrida de Server Components con streaming `<Suspense>` y memoización en memoria ofrece el mismo beneficio de velocidad de entrega (< 1.8 s) sin comprometer la frescura de datos comerciales.

### Alternativa 3: Monolito Backend Único (Crear un Endpoint Unificado Masivo en C# .NET)
- **Descripción**: Crear un nuevo endpoint en el backend C# (`TIENDA_PRODUCTO_MEGA_DETALLE_WEB`) que retorne en un solo objeto JSON el detalle, colores, todas las tallas, reseñas y recomendados.
- **Justificación de Descarte**:
  - `[Seguro]` Aunque reduce las idas y vueltas (*round-trips*) de red entre Next.js y el backend, el tiempo total de respuesta del endpoint seguiría estando acotado por la consulta más lenta (la agregación de reseñas y cálculos de recomendados), reteniendo el primer byte útil para el comprador.
  - `[Seguro]` Viola la regla de arquitectura desacoplada y los supuestos de avance continuo de no alterar procedimientos almacenados del ERP ni modificar contratos de base de datos relacionales en esta iteración.
  - La segregación progresiva en Next.js con streaming `<Suspense>` es técnicamente superior porque permite desplegar la compra en < 1.8 s sin esperar por los datos secundarios.

---

## 4. Contratos de Componentes, Props e Interfaces TypeScript

### 4.1 Contratos de Componentes de Interfaz

```typescript
// frontend/components/ui/NavigationFeedbackBar.tsx
export type NavigationFeedbackBarProps = {
  accentColor?: string; // Default: #A16207
  heightPx?: number;    // Default: 2
};

// frontend/components/product/ProductReviewsSection.tsx
export type ProductReviewsSectionProps = {
  locale: Locale;
  productCode: string;
  variantCodes?: string[];
};

// frontend/components/product/ProductRelatedSection.tsx
export type ProductRelatedSectionProps = {
  locale: Locale;
  productCode: string;
  tipoId?: string;
  modeloId?: string;
  currency: string;
  rates?: Record<string, number>;
};

// frontend/components/product/ProductDetailView.tsx (Refactorizado)
export type ProductDetailViewProps = {
  locale: Locale;
  product: ProductDetailData;
  addToCartLabel: string;
  reviewsSlot?: React.ReactNode;
  relatedSlot?: React.ReactNode;
};

// frontend/components/product/ProductDetailSkeleton.tsx
export type ProductDetailLoadingSkeletonProps = {
  locale?: Locale;
};
```

### 4.2 Contratos de Servicios de Datos

```typescript
// frontend/src/services/catalog-bootstrap.ts
export type CatalogBootstrapData = {
  categories: CatalogCategoryOptionValue[];
  sections: CatalogSectionOptionValue[];
  defaultCurrency: string;
};

export async function getCatalogBootstrapData(locale: Locale): Promise<CatalogBootstrapData>;

// frontend/src/services/product-detail.ts
export type GetProductDetailOptions = {
  includeRelated?: boolean; // Default en SSR crítico: false
  includeReviews?: boolean; // Default en SSR crítico: false
};

export const getProductDetailData: (
  locale: Locale,
  code: string,
  requestedCurrency?: string,
  sessionCode?: string | null,
  options?: GetProductDetailOptions
) => Promise<ProductDetailData>;

export async function getProductReviewsData(
  locale: Locale,
  productCode: string,
  variantCodes?: string[]
): Promise<{
  reviews: ProductDetailReview[];
  rating: number;
  reviewCount: number;
}>;

export async function getProductRelatedData(
  locale: Locale,
  productCode: string,
  tipoId: string,
  modeloId: string,
  currency: string,
  rates?: Record<string, number>
): Promise<HomeProduct[]>;
```

### 4.3 Contrato de Validación de Variantes y Stock Crítico

```typescript
export type VariantAvailabilityResponse = {
  code: string;
  inStock: boolean;
  quantityAvailable: number;
  isLowStock: boolean;
};
```

---

## 5. Seguridad y Mitigación de Vulnerabilidades

1. **Autenticación y Sesión de Compra**:
   - `[Seguro]` Las consultas públicas de catálogo y ficha de producto operan sin requerir credenciales de usuario. Si existe una cookie de sesión (`sessionClientCode`), se utiliza exclusivamente para resolver precios de cliente preferencial o listas personalizadas sin exponer identificadores en URLs.
2. **Validación y Sanitización de Entradas en Rutas**:
   - Los parámetros de ruta `slug` y `codigo` se normalizan de forma estricta contra inyecciones y caracteres no permitidos (`decodeURIComponent`, recorte de espacios y restricción alfanumérica/guiones). Códigos inexistentes o maliciosos disparan un `notFound()` de Next.js sin revelar trazas de error del backend.
3. **Protección contra Cross-Site Scripting (XSS) en Rich Snippets JSON-LD**:
   - La inyección de metadatos estructurados en `page.tsx` (`application/ld+json`) aplica escape estricto de secuencias de apertura y cierre HTML (`.replace(/</g, '\\u003c')`), impidiendo que descripciones o nombres de producto injecten scripts maliciosos.
4. **Validación de Cabeceras Cloudflare Access y WAF**:
   - Todas las llamadas desde Server Components hacia el backend .NET continúan inyectando las credenciales autorizadas del proxy `CF-Access-Client-Id` y `CF-Access-Client-Secret` definidas en variables de entorno de servidor.
5. **Mitigación de Denegación de Servicio (DoS)**:
   - La inclusión de `React.cache()` previene ataques de amplificación de peticiones donde un atacante solicite concurrentemente la metadata y la página de cientos de productos, absorbiendo las llamadas idénticas dentro de la misma petición.

---

## 6. Plan de Implementación Detallado y Ordenado

El plan de trabajo consta de 4 fases atómicas y secuenciales, con asignación explícita de responsabilidades para `backend-dev`, `frontend-dev` y `qa-engineer`:

```mermaid
gantt
    title Plan de Implementación de Optimización de Rendimiento
    dateFormat  YYYY-MM-DD
    section Fase 1: Backend & Data
    Desacoplar getProductDetailData y cache()    :b1, 2026-10-21, 1d
    Crear catalog-bootstrap.ts y getProducts     :b2, after b1, 1d
    section Fase 2: UI & Esqueletos
    Crear NavigationFeedbackBar (<100ms)         :f1, 2026-10-21, 1d
    loading.tsx y ProductDetailLoadingSkeleton   :f2, after f1, 1d
    Ratios fijos aspect-[3/4] en imágenes/cards  :f3, after f1, 1d
    section Fase 3: Streaming RSC
    Streaming ProductReviewsSection con Suspense :f4, after b1, 1d
    Streaming ProductRelatedSection con Suspense :f5, after b2, 1d
    Adaptar ProductDetailView y CatalogPageServer:f6, after f4, 1d
    section Fase 4: QA & Validación
    Tests E2E Playwright de LCP/CLS y navegación :q1, after f6, 1d
    Actualización de README y tablas técnicas    :q2, after q1, 1d
```

### Fase 1: Arquitectura de Datos y Servicios de Backend
*Responsable: `backend-dev`*

- **Tarea 1.1: Refactorización y Memoización de `product-detail.ts`**
  - **Archivos**: `frontend/src/services/product-detail.ts`
  - **Acción**:
    1. Envolver la función exportada `getProductDetailData` con `React.cache()`.
    2. Implementar los parámetros opcionales `{ includeRelated?: boolean; includeReviews?: boolean }` con valor por defecto `false` para llamadas SSR críticas.
    3. Extraer las funciones autónomas `getProductReviewsData` y `getProductRelatedData` para su invocación independiente desde los componentes de streaming.
    4. Implementar caché de memoria de servidor con TTL de 60 segundos para el detalle base y las variantes de color.
  - **Criterio de Aceptación**: `getProductDetailData` resuelve únicamente los datos críticos en un tiempo de servidor < 400 ms sin consultar reseñas ni productos recomendados.

- **Tarea 1.2: Creación del Servicio Autónomo de Catálogo `catalog-bootstrap.ts`**
  - **Archivos**: `frontend/src/services/catalog-bootstrap.ts`, `frontend/src/services/productService.ts`
  - **Acción**:
    1. Crear la función `getCatalogBootstrapData(locale: Locale)` memoizada con `React.cache()` que retorne categorías y secciones sin invocar `getHomeContent`.
    2. Optimizar `getProducts` para soportar paginación y límites estrictos (máximo 24 prendas por consulta).
  - **Criterio de Aceptación**: La obtención de categorías del catálogo se realiza en < 50 ms a partir de datos cacheados y la grilla de productos se resuelve de forma independiente.

---

### Fase 2: Componentes de Interfaz, Esqueletos y Estabilidad Visual (CLS)
*Responsable: `frontend-dev`*

- **Tarea 2.1: Microbarra de Navegación Instantánea (`NavigationFeedbackBar`)**
  - **Archivos**: `frontend/components/ui/NavigationFeedbackBar.tsx`, `frontend/app/[locale]/layout.tsx`
  - **Acción**:
    1. Implementar `NavigationFeedbackBar` utilizando eventos de clic en enlaces internos (`a[href]`) y ganchos de Next.js (`usePathname`, `useSearchParams`).
    2. Configurar la barra en posición fija superior con altura de 2px, gradiente dorado de acento (`#A16207`), animación progresiva de 0 a 70% en 150 ms y finalización al 100% en montaje.
    3. Incorporar soporte a `prefers-reduced-motion` silenciando animaciones no esenciales y asegurar `aria-hidden="true"`.
    4. Montar el componente en `frontend/app/[locale]/layout.tsx`.
  - **Criterio de Aceptación**: Todo clic en un enlace de producto o categoría proyecta la barra dorada en un tiempo ≤ 100 ms.

- **Tarea 2.2: Esqueleto de Carga de Ruta Dedicado (`loading.tsx`)**
  - **Archivos**: `frontend/app/[locale]/[slug]/[codigo]/loading.tsx`, `frontend/components/product/ProductDetailSkeleton.tsx`
  - **Acción**:
    1. Crear `frontend/app/[locale]/[slug]/[codigo]/loading.tsx` exportando `ProductDetailLoadingSkeleton`.
    2. Diseñar el esqueleto idéntico al bloque comercial crítico: contenedor de galería móvil con `aspect-[3/4]`, desktop `aspect-[4/5]`, placeholders de títulos, precio, selectores de color de 44px, botones de talla de 44px y botón CTA de 48px.
    3. Etiquetar el contenedor con `aria-busy="true"` y texto accesible `"Cargando información de prenda..."`.
  - **Criterio de Aceptación**: La navegación hacia `/[locale]/[slug]/[codigo]` despliega de inmediato el esqueleto estructural en pantalla sin pantallas congeladas.

- **Tarea 2.3: Corrección de Ratios Fijos de Imagen para Erradicación de CLS**
  - **Archivos**: `frontend/components/home/ProductCardImage.tsx`, `frontend/components/catalog/CatalogSkeleton.tsx`, `frontend/components/home/SectionSkeleton.tsx`
  - **Acción**:
    1. Reemplazar las clases de altura fija `h-52 sm:h-64` en `ProductCardImage.tsx` por la clase estricta `aspect-[3/4] relative w-full overflow-hidden rounded-2xl bg-[var(--color-muted)]`.
    2. Corregir los contenedores en `CatalogSkeleton.tsx` y `SectionSkeleton.tsx` para emplear exactamente `aspect-[3/4]`.
    3. Asegurar que las imágenes de catálogo implementen `sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"` y `priority={imagePriority}`.
  - **Criterio de Aceptación**: Cumulative Layout Shift (CLS) verificado en ≤ 0.1 en todas las resoluciones durante la carga y alternancia de imágenes.

---

### Fase 3: Streaming RSC con `<Suspense>` y Desacoplamiento de Vistas
*Responsable: `frontend-dev`*

- **Tarea 3.1: Componentes Servidores de Streaming (`ProductReviewsSection` y `ProductRelatedSection`)**
  - **Archivos**: `frontend/components/product/ProductReviewsSection.tsx`, `frontend/components/product/ProductRelatedSection.tsx`
  - **Acción**:
    1. Crear el Server Component asíncrono `ProductReviewsSection.tsx` que invoque `getProductReviewsData` y renderice el listado de reseñas con soporte de degradación elegante (si no hay reseñas o expira por timeout, muestra el estado empático `"Aún no hay opiniones disponibles"` sin romper la pantalla).
    2. Crear el Server Component asíncrono `ProductRelatedSection.tsx` que invoque `getProductRelatedData` y renderice el carrusel de productos relacionados con imágenes en WebP y relación `aspect-[3/4]`.
  - **Criterio de Aceptación**: Ambos componentes se renderizan de forma asíncrona e independiente sin bloquear el hilo principal.

- **Tarea 3.2: Reestructuración de `ProductDetailPage` y `ProductDetailView`**
  - **Archivos**: `frontend/app/[locale]/[slug]/[codigo]/page.tsx`, `frontend/components/product/ProductDetailView.tsx`
  - **Acción**:
    1. Actualizar `ProductDetailPage` para solicitar `getProductDetailData(..., { includeRelated: false, includeReviews: false })`.
    2. Reestructurar `ProductDetailView` para aceptar `reviewsSlot` y `relatedSlot` como propiedades o renderizar los límites de Suspense en `page.tsx`:
       ```tsx
       <Suspense fallback={<ProductReviewsSkeleton />}>
         <ProductReviewsSection locale={resolved.locale} productCode={product.code} />
       </Suspense>
       <Suspense fallback={<ProductRelatedSkeleton />}>
         <ProductRelatedSection locale={resolved.locale} productCode={product.code} tipoId={product.typeId} modeloId={product.modelId} currency={product.currency} rates={rates} />
       </Suspense>
       ```
    3. Configurar la imagen principal de la prenda con `priority={true}` para optimizar el LCP.
  - **Criterio de Aceptación**: La información de compra e imagen LCP se despliegan en < 1.8 s (escritorio) / < 2.2 s (móvil 4G), mientras las reseñas y carruseles aparecen en segundo plano.

- **Tarea 3.3: Desacoplamiento de `CatalogPageServer.tsx`**
  - **Archivos**: `frontend/components/catalog/CatalogPageServer.tsx`
  - **Acción**:
    1. Eliminar la importación y llamada a `getHomeContent`.
    2. Invocar `getCatalogBootstrapData(locale)` en paralelo con `fetchCatalogSizeFilterOptions()`.
    3. Renderizar la grilla conectada a `getProducts` sin evaluar bloques de hero ni promociones solapadas.
  - **Criterio de Aceptación**: La respuesta inicial del catálogo se reduce en más de un 50% en bytes transferidos y LCP ≤ 2.0 s.

---

### Fase 4: Pruebas Esenciales, Accesibilidad WCAG y Documentación Técnica
*Responsable: `qa-engineer`*

- **Tarea 4.1: Pruebas Automatizadas de Rendimiento y Ratios de Aspecto**
  - **Archivos**: `frontend/__tests__/performance-navigation.test.tsx`, `frontend/__tests__/aspect-ratio-cls.test.tsx`
  - **Acción**:
    1. Desarrollar pruebas unitarias y de integración en Jest / React Testing Library para verificar que `NavigationFeedbackBar` active su estado visible en < 100 ms tras el clic en enlaces internos.
    2. Validar que los esqueletos de catálogo y producto tengan la clase `aspect-[3/4]` y no generen desajustes con respecto a los elementos reales montados.
    3. Crear prueba Playwright para simular navegación en red 4G (latencia 150 ms, throttling de CPU) midiendo LCP ≤ 2.2 s y CLS ≤ 0.1 en detalle de producto.
  - **Criterio de Aceptación**: Todas las pruebas automatizadas pasan al 100% sin regresiones.

- **Tarea 4.2: Auditoría de Accesibilidad WCAG 2.1 AA**
  - **Archivos**: `frontend/__tests__/accessibility-wcag.test.tsx`
  - **Acción**:
    1. Verificar con `@axe-core/playwright` que los componentes `NavigationFeedbackBar`, `ProductDetailLoadingSkeleton`, `ProductReviewsSection` y selectores de color/talla no presenten violaciones WCAG 2.1 AA.
    2. Confirmar áreas táctiles mínimas de 44x44px en selectores de color y talla, y foco visible de teclado (`focus-visible:ring-2`).
    3. Validar el respeto a `@media (prefers-reduced-motion: reduce)`.
  - **Criterio de Aceptación**: Cero violaciones WCAG 2.1 AA en las vistas de Catálogo y Detalle de Producto.

- **Tarea 4.3: Actualización del README y Referencia de Funciones/Hooks**
  - **Archivos**: `README.md`
  - **Acción**:
    1. Registrar en el archivo `README.md` las capacidades añadidas bajo la sección de nuevas capacidades.
    2. Incorporar en la tabla técnica de funciones y hooks los nuevos elementos introducidos:
       - `NavigationFeedbackBar`
       - `ProductDetailLoadingSkeleton`
       - `ProductReviewsSection`
       - `ProductRelatedSection`
       - `getCatalogBootstrapData`
       - `getProductReviewsData`
       - `getProductRelatedData`
  - **Criterio de Aceptación**: Documentación técnica sincronizada y detallada en la raíz del proyecto.

---

## 7. Riesgos y Consecuencias

### Impactos Técnicos Positivos:
- **Reducción de Latencia Percibida**: El usuario experimenta una respuesta visual inmediata (< 100 ms) mediante la barra superior dorada y el esqueleto localizado `ProductDetailLoadingSkeleton`.
- **Mejora Drástica de Core Web Vitals**:
  - **LCP**: Disminuye de > 3.5 s a ≤ 1.8 s en escritorio y ≤ 2.2 s en móvil gracias a la prioridad de la imagen principal y a no esperar por reseñas ni módulos secundarios.
  - **CLS**: Se estabiliza en ≤ 0.1 gracias a los contenedores rígidos con relación de aspecto `aspect-[3/4]` en catálogo y `aspect-[4/5]` en detalle.
  - **INP / FID**: Menor a 150 ms gracias a la ejecución diferida de tareas secundarias fuera del hilo principal.
- **Descongestión del Servidor Backend**: Desduplicación de consultas con `React.cache()` y eliminación de la sobrecarga de `getHomeContent` en el catálogo, ahorrando cientos de consultas innecesarias por minuto.
- **Degradación Elegante**: Si el microservicio de reseñas o el recomendador falla o demora, la compra principal permanece 100% operativa y disponible.

### Impactos Técnicos Negativos y Mitigaciones:
- **Mayor Complejidad de Componentes**: La separación de `ProductDetailView` en Server Component Streaming con ranuras para reseñas y relacionados aumenta la granularidad de los archivos.
  - *Mitigación*: Se definen interfaces TypeScript estrictas y tipadas para `reviewsSlot` y `relatedSlot`, manteniendo el código desacoplado y comprobable.
- **Transición de Estados en Streaming**: La inserción progresiva del bloque de reseñas o relacionados podría provocar saltos si el usuario ya hizo scroll profundo antes de que carguen.
  - *Mitigación*: Los esqueletos de reseñas y productos relacionados reservan exactamente su altura proyectada con `aria-busy="true"`, montándose con una transición suave (`fade-in duration-200`) que no altera la posición del scroll del usuario.
- **Cache Invalidation en Productos**: El cacheo en memoria de corta duración (TTL 60 s) podría mostrar un precio o foto desactualizada durante un minuto si se cambia en el ERP.
  - *Mitigación*: La adición al carrito y el checkout continúan validando el stock y precio real directamente con la base de datos de manera transaccional autoritativa.

---

ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
