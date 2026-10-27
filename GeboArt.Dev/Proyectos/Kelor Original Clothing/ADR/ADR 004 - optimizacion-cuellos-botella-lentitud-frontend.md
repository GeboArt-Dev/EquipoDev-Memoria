---
tags: [kelor, adr]
origen: "docs/adr/004-optimizacion-cuellos-botella-lentitud-frontend.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 004: Erradicación de Cuellos de Botella de Red, Prefetching y Optimización de Carga Crítica en Frontend

- **Estado**: Propuesto (Esperando aprobación del dueño)
- **Fecha**: 2026-10-20
- **Autor**: Arquitecto de Software
- **Feature**: `optimizacion-cuellos-botella-lentitud-frontend`
- **Especificación Funcional**: [`docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md)
- **Diseño de Experiencia de Usuario**: [`docs/ux/optimizacion-cuellos-botella-lentitud-frontend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/optimizacion-cuellos-botella-lentitud-frontend.md)
- **Design System Base**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)

---

## Diagnóstico y Calibración Epistémica

La resolución de la severa lentitud reportada en la tienda web exige erradicar el colapso del pool de sockets HTTP del navegador provocado por la ráfaga descontrolada de 22 peticiones RSC concurrentes, optimizar el cuello de botella de 10.0 s en el endpoint por lotes `/api/public/card/summary/batch`, eliminar 1,599 KiB de JavaScript no utilizado (principalmente `react-joyride`) del paquete inicial y racionalizar el procesamiento de imágenes en `_next/image`.

- `[Seguro]` En el análisis del archivo de red `frontend/Lentitud/tiendafrontendtest.kelororiginalclothing.com.har`, se comprueba que al renderizar el catálogo se disparan hasta 22 peticiones simultáneas `_rsc` debido a que los componentes `<Link>` en `ProductCardImage.tsx` y `FilterPanel.tsx` no tienen `prefetch={false}`, saturando el límite de 6 conexiones concurrentes de Chrome hacia el dominio y generando una cascada de encolamiento (*stalled*) donde solicitudes de categoría demoran 40.5 s y páginas de producto alcanzan 25.7 s.
- `[Seguro]` La auditoría de Lighthouse (`frontend/Lentitud/tiendafrontendtest.kelororiginalclothing.com-20261020T163045.jso`) reporta 1,599 KiB de JavaScript no utilizado en la carga inicial debido a la importación estática incondicional de `GuidedTour` (que arrastra `react-joyride`) en `frontend/app/[locale]/layout.tsx`, penalizando el Speed Index (4.1 s) y el Max Potential FID (510 ms).
- `[Seguro]` El endpoint `/api/public/card/summary/batch` demora 10.0 s en responder debido a que recalcula dinámicamente hasta 50 productos en paralelo vía `Promise.allSettled`, respondiendo con la cabecera `Cache-Control: no-store` y forzando al cliente (`product-detail-summary-client.ts`) a consultar sin caché (`cache: "no-store"`).
- `[Seguro]` 14 solicitudes concurrentes hacia el optimizador de medios `/_next/image` registraron un tiempo de respuesta promedio de 12.8 s con un pico máximo de 23.5 s hacia el origen remoto `kelor2023-001-site1.htempurl.com`, agravado por la compresión computacionalmente pesada de AVIF configurada en `next.config.js`.
- `[Probable]` La sustitución del prefetching indiscriminado en viewport por un esquema de prefetch intencional gobernado por hover (> 65 ms) en escritorio y touch-start inmediato en móvil mantendrá la concurrencia de segundo plano en ≤ 4 peticiones y permitirá cambios de vista en ≤ 1.2 s.
- `[Probable]` La introducción de una caché en memoria en Node.js con TTL de 120s junto con cabeceras `Cache-Control: public, s-maxage=120, stale-while-revalidate=300` para consultas públicas en `/api/public/card/summary/batch` reducirá el tiempo de respuesta a < 50 ms para el 90% de las solicitudes.
- `[Probable]` Desacoplar `GuidedTour` mediante `next/dynamic` condicionado al estado de `localStorage` y ejecución en reposo (`requestIdleCallback`) reducirá el JavaScript transferido en más de 800 KiB, permitiendo alcanzar un Speed Index ≤ 2.5 s y Max FID ≤ 150 ms.
- `[Especulando]` Reorganizar la política de formatos en `next.config.js` priorizando WebP sobre AVIF liberará más de un 60% de ciclos de CPU en el servidor de frontend durante ráfagas de tráfico simultáneo.

---

## 1. Contexto y Requerimientos

La especificación aprobada [`docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md) y el diseño UX [`docs/ux/optimizacion-cuellos-botella-lentitud-frontend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/ux/optimizacion-cuellos-botella-lentitud-frontend.md) exigen la erradicación inmediata de las cuatro causas raíz identificadas en las evidencias empíricas de red.

### Historias de Usuario Cubiertas:

1. **HU-01: Racionalización de descargas anticipadas (prefetching) en enlaces de navegación (Must)**:
   - Desactivar la predescarga automática masiva de rutas en enlaces que entran en viewport (`prefetch={false}`).
   - Implementar prefetch intencional guiado por el puntero: `onMouseEnter` con dwell time de 65 ms en escritorio, `onTouchStart` inmediato en móvil y `onFocus` para navegación por teclado.
   - Limitar a un máximo de 4 peticiones RSC simultáneas en segundo plano.
2. **HU-02: Entrega ágil y visualización fluida de imágenes de catálogo (Must)**:
   - Entrega de imágenes visibles en el viewport en ≤ 1.5 s (p95 ≤ 2.0 s).
   - Mantener relación de aspecto rígida `aspect-[3/4]` y shimmers SVG ligeros para asegurar CLS < 0.10.
   - Atribuir `priority={true}` únicamente a las 2 primeras tarjetas en móvil (`< 640px`) y las 4 primeras en escritorio (`≥ 1024px`), dejando el resto con `loading="lazy"`.
3. **HU-03: Respuesta eficiente del resumen comercial por lotes en tarjetas (Must)**:
   - Optimizar `/api/public/card/summary/batch` para responder en ≤ 800 ms en frío y < 200 ms en visitas recurrentes o rehidratación desde caché.
   - Slots de variantes con altura fija de 40 px y micro-skeletons para evitar desajustes visuales.
4. **HU-04: Carga ligera de scripts y estabilidad visual en interacción (Should)**:
   - Extraer `GuidedTour` (`react-joyride`) del paquete inicial de `layout.tsx` mediante carga dinámica diferida (`next/dynamic` con `ssr: false`).
   - Evitar la descarga del script si el usuario ya visualizó el tour (`kelor-tour-seen` en `localStorage`).
   - Reducir el JavaScript no utilizado en la carga inicial en ≥ 50% (< 800 KiB) y garantizar Max FID / INP ≤ 150 ms.
5. **HU-05: Protección de estabilidad de la plataforma bajo concurrencia (Could)**:
   - Control de sobrecarga mediante límites de tamaño de lote (máx. 30 productos), ordenación canónica de claves de caché y cabeceras HTTP de revalidación.

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura de Prefetching Intencional, Cacheo Escalonado de Datos Públicos, Code-Splitting en Tiempo Ocioso y Racionalización de Cómputo de Medios**:

```mermaid
flowchart TD
    subgraph Client_Interaction [Nivel 1: Cliente & Interacción Intencional]
        A[Renderizado de Catálogo] --> B[Link prefetch=false en Tarjetas y Filtros]
        B --> C[No hay ráfagas RSC masivas en Viewport]
        
        D[Interacción Usuario Móvil: onTouchStart] --> E[useRouter.prefetch href inmediato]
        F[Interacción Usuario Desktop: onMouseEnter > 65ms] --> E
        G[Navegación Teclado: onFocus] --> E
        
        E --> H[Transición de Ruta Inmediata <= 1.2s]
    end

    subgraph Batch_API_Architecture [Nivel 2: API de Resumen por Lotes & Caching]
        I[product-detail-summary-client] -->|GET /api/public/card/summary/batch| J[Next.js Route Handler]
        J --> K{¿Tiene sesión de cliente?}
        
        K -->|Sí: sessionCode activo| L[Consulta Transaccional Privada]
        L --> M[Cache-Control: private, no-cache]
        
        K -->|No: Consulta Pública| N{¿Está en batchMemoryCache?}
        N -->|Hit < 10ms| O[Retornar desde Memoria Node.js]
        N -->|Miss| P[Resolver Lote ordenado max 30 códigos]
        P --> Q[Guardar en batchMemoryCache TTL=120s]
        Q --> R[Cache-Control: public, s-maxage=120, stale-while-revalidate=300]
    end

    subgraph Lazy_Scripts [Nivel 3: Code-Splitting & Ahorro de Bundle]
        S[app/locale/layout.tsx] --> T[LazyGuidedTour Wrapper]
        T --> U{¿localStorage kelor-tour-seen?}
        U -->|true| V[No descargar react-joyride jamás]
        U -->|false| W[requestIdleCallback tras 3.5s]
        W --> X[dynamic import react-joyride]
    end

    subgraph Image_Optimization [Nivel 4: Entrega Eficiente de Imágenes]
        Y[next.config.js] --> Z[Priorizar WebP para mitigar CPU bound de AVIF]
        AA[ProductCardImage] --> AB[aspect-3/4 rígido + Shimmer SVG]
        AA --> AC[priority estricto: 2 móvil / 4 desktop]
    end
```

### 2.1 Pilares de la Solución Técnica

#### A. Prefetching Intencional y Gobernanza de Sockets (HU-01, HU-05)
1. **Desactivación de Prefetch Automático**:
   - En `frontend/components/home/ProductCardImage.tsx`, se agrega `prefetch={false}` a la etiqueta `<Link>`.
   - En `frontend/components/catalog/FilterPanel.tsx`, se aplica `prefetch={false}` a todos los enlaces de categorías y secciones.
2. **Activación Intencional**:
   - En `frontend/components/home/ProductCard.tsx`, se utiliza la instancia de `useRouter()` de Next.js.
   - Se incorpora un gestor de prefetch inteligente que registra los URLs ya predescargados en un `Set` (`prefetchedUrlsRef`) para evitar llamadas redundantes.
   - **Móvil**: Evento `onTouchStart` dispara `router.prefetch(productHref)` de inmediato. La latencia humana entre el inicio del toque y la confirmación del tap (100–300 ms) es aprovechada para precargar la cabecera RSC sin congestión de sockets previa.
   - **Escritorio**: Evento `onMouseEnter` con temporizador de espera (*dwell time*) de 65 ms. Si el cursor abandona la tarjeta antes de 65 ms, el temporizador se cancela con `onMouseLeave`, impidiendo que desplazamientos rápidos del ratón descarguen datos no solicitados.
   - **Accesibilidad**: Evento `onFocus` activa `router.prefetch(productHref)` para usuarios que navegan mediante tabulación secuencial.

#### B. Cacheo Escalonado en `/api/public/card/summary/batch` (HU-03, HU-05)
1. **Caché en Memoria de Servidor (Node.js)**:
   - En `frontend/app/api/public/card/summary/batch/route.ts`, se crea una instancia `batchMemoryCache` (Map con clave canónica y timestamp) con capacidad máxima de 500 entradas y TTL de 120 segundos.
   - **Clave Canónica**: Para maximizar el ratio de aciertos de caché (*cache hit ratio*), los códigos recibidos se ordenan alfabéticamente:
     `cacheKey = `${locale}:${currency}:${sortedCodes.join(",")}`;`
   - Si una consulta pública coincide con la clave y no ha expirado, responde en < 10 ms directamente desde la memoria del proceso Node.js.
2. **Cabeceras HTTP de Entrega**:
   - Para consultas anónimas/públicas (`!sessionCode`):
     `Cache-Control: public, s-maxage=120, stale-while-revalidate=300`
     Esto permite que tanto la CDN (Cloudflare) como los navegadores clientes reutilicen la respuesta sin re-consultar el backend.
   - Para consultas autenticadas (`sessionCode` presente con precios B2B o personalizados):
     `Cache-Control: private, no-cache, no-store, must-revalidate`
3. **Optimización en Cliente (`product-detail-summary-client.ts`)**:
   - Reemplazar la opción `cache: "no-store"` por `cache: "default"` en la llamada `fetch`, permitiendo que el navegador respete las directivas `Cache-Control` del servidor.
   - Reducir el límite de fragmentación (*chunk size*) de 40 a 24 códigos, adecuándolo al tamaño real de la página de catálogo.
   - Incrementar el `SUMMARY_CACHE_TTL_MS` en el cliente de 30 s a 120 s.

#### C. Code-Splitting en Tiempo Ocioso de Scripts Pesados (HU-04)
1. **Desacoplamiento de `layout.tsx`**:
   - Eliminar la importación estática `import GuidedTour from "@/components/GuidedTour";` de `frontend/app/[locale]/layout.tsx`.
2. **Componente Wrapper `LazyGuidedTour.tsx`**:
   - Crear un componente cliente ligero `LazyGuidedTour.tsx` que no importe `react-joyride` en su definición.
   - En su ciclo de vida (`useEffect`):
     1. Comprueba si `localStorage.getItem("kelor-tour-seen") === "true"`. Si es verdadero, retorna `null` y nunca descarga el chunk JS.
     2. Si es falso, registra la carga mediante `requestIdleCallback` (con fallback de 3,500 ms tras el montaje inicial) utilizando `dynamic(() => import("@/components/GuidedTour"), { ssr: false })`.
   - Esto remueve de raíz más de 800 KiB del paquete JavaScript de carga inicial en todas las rutas del sitio.

#### D. Entrega Eficiente de Imágenes y Alivio de CPU (HU-02)
1. **Ajuste de Formatos en `next.config.js`**:
   - Modificar la directiva `images.formats`:
     ```javascript
     formats: ["image/webp"],
     ```
     *Justificación*: La compresión de AVIF en tiempo de ejecución en Node.js mediante Sharp demanda hasta 10 veces más CPU que WebP. En un servidor con recursos acotados recibiendo 14 solicitudes concurrentes, AVIF causaba colapso y demoras de hasta 23.5 s. WebP ofrece una reducción de peso superior al 75% respecto a JPEG con un costo de CPU despreciable.
2. **Priorización Estricta y Prevención de CLS**:
   - En `frontend/components/home/ProductCardImage.tsx`, se consolida la relación fija `aspect-[3/4] relative w-full overflow-hidden rounded-2xl bg-[var(--color-muted)]` con un shimmer SVG ligero y suave fade-in de 300 ms al disparar `onLoad`.
   - En `ProductCard.tsx`, se corrige el esqueleto residual de la línea 529 que aún utilizaba clases de altura fija `h-52 sm:h-64`.
   - La propiedad `priority` se restringe estrictamente a:
     - En móvil (`< 640px`): `priority={index < 2}`.
     - En escritorio (`≥ 1024px`): `priority={index < 4}`.
     - Todas las imágenes restantes emplean lazy loading automático con `sizes="(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"`.

---

### Componentes Afectados:

1. **`frontend/components/home/ProductCardImage.tsx`**:
   - Incorporación de `prefetch={false}` en el componente `<Link>`.
   - Garantía de contenedor `aspect-[3/4]` y transiciones de carga suaves sin saltos de maquetación.
2. **`frontend/components/catalog/FilterPanel.tsx`**:
   - Incorporación de `prefetch={false}` en todos los enlaces de categorías y secciones.
3. **`frontend/components/home/ProductCard.tsx`**:
   - Implementación de prefetch intencional mediante `useRouter().prefetch(productHref)`.
   - Detección de `onMouseEnter` con dwell time de 65 ms, `onTouchStart` inmediato y `onFocus`.
   - Reemplazo de altura fija residual en estado de carga por `aspect-[3/4]`.
4. **`frontend/app/api/public/card/summary/batch/route.ts`**:
   - Implementación de `batchMemoryCache` en memoria de Node con TTL de 120s.
   - Ordenación canónica de códigos y generación de cabeceras `Cache-Control: public, s-maxage=120, stale-while-revalidate=300`.
   - Límite de seguridad de códigos reducido de 50 a 30 por solicitud.
5. **`frontend/src/services/product-detail-summary-client.ts`**:
   - Reemplazo de `cache: "no-store"` por `cache: "default"`.
   - Incremento del TTL de cliente a 120s.
6. **`frontend/app/[locale]/layout.tsx`**:
   - Eliminación de la importación estática de `GuidedTour`.
   - Sustitución por `LazyGuidedTour`.
7. **`frontend/components/ui/LazyGuidedTour.tsx` (Nuevo)**:
   - Wrapper dinámico con discriminación por `localStorage` y ejecución diferida en reposo (`requestIdleCallback`).
8. **`frontend/next.config.js`**:
   - Reconfiguración de formatos de imagen para priorizar `image/webp` sobre `image/avif`, liberando ciclos críticos de CPU en el servidor.

---

### Archivos a Crear y Modificar:

| Tipo | Archivo | Acción | Responsable |
|---|---|---|---|
| Backend | `frontend/app/api/public/card/summary/batch/route.ts` | Modificar | `backend-dev` |
| Backend | `frontend/src/services/product-detail-summary-client.ts` | Modificar | `backend-dev` |
| Backend | `frontend/next.config.js` | Modificar | `backend-dev` |
| Frontend | `frontend/components/home/ProductCardImage.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/catalog/FilterPanel.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/home/ProductCard.tsx` | Modificar | `frontend-dev` |
| Frontend | `frontend/components/ui/LazyGuidedTour.tsx` | Crear | `frontend-dev` |
| Frontend | `frontend/app/[locale]/layout.tsx` | Modificar | `frontend-dev` |
| QA | `frontend/__tests__/prefetch-intentional.test.tsx` | Crear | `qa-engineer` |
| QA | `frontend/__tests__/batch-summary-cache.test.ts` | Crear | `qa-engineer` |
| QA | `README.md` | Modificar | `qa-engineer` |

---

## 3. Alternativas Descartadas

### Alternativa 1: Speculation Rules API Nativa de Chromium
- **Descripción**: Utilizar scripts de tipo `<script type="speculationrules">` para instruir al navegador sobre la pre-renderización y predescarga predictiva de páginas.
- **Justificación de Descarte**:
  - `[Seguro]` Soporte incompleto en navegadores (Safari en iOS y Firefox no soportan Speculation Rules de manera universal), comprometiendo la experiencia en iPhone, que representa más del 65% del tráfico móvil de la tienda.
  - `[Seguro]` Si no se gobierna con precisión de intencionalidad, la Speculation Rules API incrementa la agresividad de descargas de segundo plano, agravando la saturación de conexiones que causó el cuello de botella original de 40.5 s.
  - El prefetching gobernado por eventos en Next.js (`router.prefetch`) ofrece compatibilidad 100% cross-browser y control granular de eventos táctiles y de puntero.

### Alternativa 2: Implementación de Service Worker Completo para Caching Offline
- **Descripción**: Instalar un Service Worker con Workbox para interceptar todas las peticiones a `_rsc`, imágenes y resúmenes de tarjeta, cacheándolos mediante estrategias Stale-While-Revalidate en CacheStorage.
- **Justificación de Descarte**:
  - `[Seguro]` Añade una capa de complejidad operativa significativa, riesgos de desincronización de precios e inventario dinámico (falsos positivos en productos con bajo stock o cambios en DOP/USD).
  - `[Seguro]` No resuelve la ráfaga de peticiones inicial de nuevos visitantes (el Service Worker debe registrarse y activarse en la primera visita antes de poder interceptar nada, por lo que el primer impacto seguiría colapsando).
  - El cacheo escalonado mediante cabeceras HTTP estándar (`s-maxage=120`) y memoria en Node.js resuelve el problema tanto para usuarios nuevos como recurrentes sin riesgos de stale data en compras.

### Alternativa 3: Desactivar Completamente `_next/image` y Servir Imágenes Directas
- **Descripción**: Evitar el proxy de Next.js y renderizar etiquetas estándar `<img src="https://kelor2023-001-site1.htempurl.com/...">`.
- **Justificación de Descarte**:
  - `[Seguro]` El origen remoto sirve imágenes originales sin optimizar en formato JPEG de alta resolución (frecuentemente > 1.5 MB por fotografía), disparando el consumo de datos de los usuarios en redes móviles a más de 30 MB por página de catálogo.
  - `[Seguro]` Priva a la tienda de WebP responsivo (`srcset` calibrado por breakpoint) y rompe la prevención de CLS provista por Next.js Image.
  - Priorizar `image/webp` en `next.config.js` y ajustar los TTLs resuelve la saturación de CPU manteniendo la entrega optimizada y ligera.

---

## 4. Contratos de APIs, Componentes e Interfaces TypeScript

### 4.1 Contrato del Endpoint por Lotes `/api/public/card/summary/batch`

#### Método y Ruta:
- **Método**: `GET`
- **Ruta**: `/api/public/card/summary/batch`

#### Parámetros de Consulta (Query Parameters):
| Parámetro | Tipo | Obligatorio | Descripción | Ejemplo |
|---|---|---|---|---|
| `locale` | `string` | No (Default: `"es"`) | Idioma de consulta (`"es"` o `"en"`). | `locale=es_DO` |
| `codigos` / `codes` | `string` | Sí | Lista separada por comas de códigos de producto (máximo 30). | `codigos=BLTOMALANE-M,BLCOFRCR-L` |

#### Encabezados de Respuesta HTTP:
- **Consulta Pública (`sessionCode == null`)**:
  ```http
  HTTP/1.1 200 OK
  Content-Type: application/json; charset=utf-8
  Cache-Control: public, s-maxage=120, stale-while-revalidate=300
  X-Kelor-Cache: HIT | MISS
  ```
- **Consulta Privada / Autenticada (`sessionCode != null`)**:
  ```http
  HTTP/1.1 200 OK
  Content-Type: application/json; charset=utf-8
  Cache-Control: private, no-cache, no-store, must-revalidate
  ```

#### Esquema de Respuesta Exitosa (200 OK):
```typescript
export type BatchProductSummaryItem = {
  code: string;
  name: string;
  currency: string;
  defaultColorId: string;
  rating?: number;
  reviewCount?: number;
  colors: Array<{
    id: string;
    name: string;
    swatchColor?: string;
    imageUrl: string;
    variantCode?: string;
    variantName?: string;
    sizeCodeByLabel?: Record<string, string>;
    sizes: string[];
    price: number;
    priceTier?: number;
    originalPrice?: number;
    rating?: number;
    reviewCount?: number;
    stock?: number;
  }>;
};

export type BatchProductSummaryUnavailable = {
  status: "unavailable" | "error";
};

export type BatchSummaryApiResponse = {
  ok: true;
  data: Record<string, BatchProductSummaryItem | BatchProductSummaryUnavailable>;
};
```

#### Respuestas de Error:
- **400 Bad Request (Parámetro faltante)**:
  ```json
  {
    "ok": false,
    "message": "Parametro codigos requerido."
  }
  ```
- **400 Bad Request (Exceso de lote > 30)**:
  ```json
  {
    "ok": false,
    "message": "Límite máximo de códigos superado (30)."
  }
  ```

---

### 4.2 Contrato de Caching en Memoria de Servidor (`batchMemoryCache`)

```typescript
export type BatchMemoryCacheEntry = {
  payload: Record<string, unknown>;
  timestamp: number;
};

// frontend/app/api/public/card/summary/batch/route.ts
const BATCH_CACHE_TTL_MS = 120 * 1000; // 120 segundos
const MAX_BATCH_CACHE_ENTRIES = 500;
const batchMemoryCache = new Map<string, BatchMemoryCacheEntry>();

export function buildBatchCacheKey(
  locale: string,
  currency: string,
  codes: string[]
): string {
  const sorted = [...codes].map(c => c.trim().toUpperCase()).sort();
  return `${locale.trim().toLowerCase()}:${currency.trim().toUpperCase()}:${sorted.join(",")}`;
}
```

---

### 4.3 Contrato de Componentes e Interfaz

#### `LazyGuidedTour.tsx`:
```typescript
// frontend/components/ui/LazyGuidedTour.tsx
export type LazyGuidedTourProps = {
  idleDelayMs?: number; // Default: 3500ms
};
```

#### Props Extendidas de `ProductCard`:
```typescript
// frontend/components/home/ProductCard.tsx
export type ProductCardPrefetchOptions = {
  dwellTimeMs?: number; // Default: 65ms
  enabled?: boolean;     // Default: true
};
```

---

## 5. Seguridad y Mitigación de Vulnerabilidades

1. **Prevención de DoS y Amplificación de Cómputo en Batch API**:
   - Reducción del límite de lote de 50 a **30 códigos por petición**.
   - Validación y sanitización estricta de la cadena de entrada mediante decodificación segura, recorte de espacios en blanco y filtrado de fragmentos vacíos.
   - Si se supera el límite de 30 códigos, se responde inmediatamente con `400 Bad Request` sin disparar llamadas concurrentes al backend.
2. **Segregación Estricta de Caché entre Clientes Públicos y Privados**:
   - `[Seguro]` Si la petición incluye una cookie `sessionClientCode` (cliente mayorista o preferencial con listas de precios personalizadas), la solicitud **nunca** lee ni escribe en `batchMemoryCache` y responde con `Cache-Control: private, no-store`.
   - Se previene la filtración de precios confidenciales a visitantes anónimos o entre diferentes compradores.
3. **Control de Memoria y Prevención de Fugas (Memory Leaks)**:
   - La estructura `batchMemoryCache` en Node.js cuenta con un límite estricto de **500 entradas**. Si se supera, se desalojan las entradas más antiguas mediante una estrategia LRU simple (`batchMemoryCache.keys().next().value`).
4. **Cabeceras de Seguridad y Sandboxing de Contenido**:
   - La configuración existente de Content Security Policy (CSP) en `next.config.js` y el sandboxing de imágenes se mantienen intactos.
   - Las llamadas diferidas de scripts mediante `next/dynamic` operan bajo la misma política estricta de dominios de confianza de la aplicación.

---

## 6. Plan de Implementación Detallado y Ordenado

El plan se estructura en 4 fases secuenciales y no bloqueantes con asignación explícita de responsabilidades para `backend-dev`, `frontend-dev` y `qa-engineer`:

```mermaid
gantt
    title Plan de Implementación: Optimización de Cuellos de Botella Frontend
    dateFormat  YYYY-MM-DD
    section Fase 1: Backend & Caching
    Optimizar batch/route.ts con in-memory cache :b1, 2026-10-21, 1d
    Ajustar product-detail-summary-client.ts    :b2, after b1, 1d
    Tuning de formatos en next.config.js         :b3, 2026-10-21, 1d
    section Fase 2: Prefetching & UI
    prefetch=false en ProductCardImage y Filter  :f1, 2026-10-21, 1d
    Prefetch intencional en ProductCard.tsx      :f2, after f1, 1d
    Corregir esqueleto residual aspect-[3/4]    :f3, after f1, 1d
    section Fase 3: Code Splitting
    Crear LazyGuidedTour.tsx diferido en idle    :f4, after f2, 1d
    Desacoplar layout.tsx de GuidedTour          :f5, after f4, 1d
    section Fase 4: QA & Verificación
    Tests automatizados de prefetch y cache batch:q1, after f5, 1d
    Auditoría Lighthouse & verificación HAR      :q2, after q1, 1d
    Actualización README y tabla de funciones    :q3, after q2, 1d
```

### Fase 1: Optimización de Backend, Caching y Configuración de Medios
*Responsable: `backend-dev`*

- **Tarea 1.1: Cacheo In-Memory y Cabeceras en `/api/public/card/summary/batch`**
  - **Archivos**: `frontend/app/api/public/card/summary/batch/route.ts`
  - **Acción**:
    1. Reducir el límite máximo de códigos de 50 a 30.
    2. Implementar `batchMemoryCache` (Map con clave canónica `buildBatchCacheKey` y TTL de 120s).
    3. Si `!sessionCode`, buscar en caché antes de ejecutar `Promise.allSettled`. En caso de acierto, responder inmediatamente con cabecera `X-Kelor-Cache: HIT` y `Cache-Control: public, s-maxage=120, stale-while-revalidate=300`.
    4. Si hay falla de caché, computar el lote, guardar en `batchMemoryCache` (con desalojo de entradas si supera 500) y responder con cabeceras públicas.
    5. Si `sessionCode` está presente, responder con `Cache-Control: private, no-cache, no-store`.
  - **Criterio de Aceptación**: Solicitudes repetidas del mismo lote público responden en < 50 ms.

- **Tarea 1.2: Optimización del Cliente de Resúmenes (`product-detail-summary-client.ts`)**
  - **Archivos**: `frontend/src/services/product-detail-summary-client.ts`
  - **Acción**:
    1. Reemplazar `cache: "no-store"` por `cache: "default"` en el método `fetch`.
    2. Modificar el tamaño de fragmento `chunkSize` de 40 a 24 códigos.
    3. Ampliar `SUMMARY_CACHE_TTL_MS` a 120,000 ms (120 s).
  - **Criterio de Aceptación**: El cliente reutiliza respuestas de red y caché en memoria evitando peticiones idénticas al navegar o retroceder.

- **Tarea 1.3: Tuning de Formatos de Imagen en `next.config.js`**
  - **Archivos**: `frontend/next.config.js`
  - **Acción**:
    1. Actualizar `images.formats` a `["image/webp"]` para erradicar la sobrecarga de CPU originada por la codificación de AVIF en el hilo de servicio de Node.js.
  - **Criterio de Aceptación**: La transformación de imágenes se realiza sin picos de CPU superiores al 80% y los tiempos de respuesta de `_next/image` bajan de 12.8 s a ≤ 1.5 s.

---

### Fase 2: Prefetching Intencional y Estabilidad Dimensional (CLS)
*Responsable: `frontend-dev`*

- **Tarea 2.1: Desactivación de Prefetching Automático en Enlaces Visibles**
  - **Archivos**: `frontend/components/home/ProductCardImage.tsx`, `frontend/components/catalog/FilterPanel.tsx`
  - **Acción**:
    1. En `ProductCardImage.tsx`, agregar `prefetch={false}` al `<Link href={productHref}>`.
    2. En `FilterPanel.tsx`, agregar `prefetch={false}` a los enlaces de "Todas las categorías", categorías individuales, "Todas las secciones" y secciones individuales.
  - **Criterio de Aceptación**: Al renderizar el catálogo con 20 tarjetas y panel de filtros, la pestaña Network no registra ninguna petición anticipada masiva de tipo `_rsc`.

- **Tarea 2.2: Implementación de Prefetching Intencional en `ProductCard.tsx`**
  - **Archivos**: `frontend/components/home/ProductCard.tsx`
  - **Acción**:
    1. Obtener la instancia de enrutador mediante `useRouter()`.
    2. Declarar una referencia `prefetchedUrlsRef = useRef<Set<string>>(new Set())` para deduplicar descargas.
    3. Crear la función `handleIntentionalPrefetch()` que verifique si la ruta ya fue precargada y ejecute `router.prefetch(productHref)`.
    4. Implementar los manejadores:
       - `onMouseEnter`: Inicia un `setTimeout` de 65 ms para llamar a `handleIntentionalPrefetch()`.
       - `onMouseLeave`: Limpia el temporizador si el usuario movió el cursor antes de los 65 ms.
       - `onTouchStart`: Invoca `handleIntentionalPrefetch()` de forma inmediata.
       - `onFocus`: Invoca `handleIntentionalPrefetch()` al recibir foco por teclado.
  - **Criterio de Aceptación**: El prefetching de una ruta solo se activa tras interacción intencional comprobada del usuario.

- **Tarea 2.3: Corrección de Ratios Fijos de Imagen y Skeletons**
  - **Archivos**: `frontend/components/home/ProductCard.tsx`, `frontend/components/home/ProductCardImage.tsx`
  - **Acción**:
    1. En `ProductCard.tsx` (línea 529), reemplazar `<div className="relative h-52 sm:h-64 ...">` por `<div className="aspect-[3/4] relative w-full overflow-hidden rounded-2xl ...">`.
    2. Asegurar que las imágenes de catálogo apliquen `priority` únicamente a las primeras 2 tarjetas en viewport móvil y 4 en escritorio.
  - **Criterio de Aceptación**: Cumulative Layout Shift (CLS) verificado en < 0.10 sin saltos visuales durante la carga.

---

### Fase 3: Code-Splitting y Carga Diferida de Scripts en Tiempo Ocioso
*Responsable: `frontend-dev`*

- **Tarea 3.1: Creación del Wrapper Dinámico `LazyGuidedTour.tsx`**
  - **Archivos**: `frontend/components/ui/LazyGuidedTour.tsx`
  - **Acción**:
    1. Crear `LazyGuidedTour.tsx` como Client Component (`"use client"`).
    2. En el montaje (`useEffect`), comprobar `window.localStorage.getItem("kelor-tour-seen")`.
    3. Si ya fue visto, retornar inmediatamente sin realizar ninguna importación dinámica.
    4. Si no fue visto, programar la carga del tour guiado utilizando `requestIdleCallback` (con fallback de `setTimeout(..., 3500)`).
    5. Cargar el componente real mediante `dynamic(() => import("@/components/GuidedTour"), { ssr: false })`.
  - **Criterio de Aceptación**: El script de `react-joyride` no se transfiere al navegador si el usuario ya vio el tour o mientras la página está completando su LCP crítico.

- **Tarea 3.2: Desacoplamiento de `layout.tsx`**
  - **Archivos**: `frontend/app/[locale]/layout.tsx`
  - **Acción**:
    1. Remover la importación directa `import GuidedTour from "@/components/GuidedTour";`.
    2. Importar y montar `<LazyGuidedTour />`.
  - **Criterio de Aceptación**: El volumen de JavaScript no utilizado en la carga inicial se reduce en más de 800 KiB.

---

### Fase 4: Pruebas Esenciales, Accesibilidad WCAG y Documentación Técnica
*Responsable: `qa-engineer`*

- **Tarea 4.1: Pruebas Automatizadas de Prefetching y Caching**
  - **Archivos**: `frontend/__tests__/prefetch-intentional.test.tsx`, `frontend/__tests__/batch-summary-cache.test.ts`
  - **Acción**:
    1. Crear prueba unitaria/integración que verifique que `<ProductCard>` no dispara `router.prefetch` con movimientos de ratón menores a 65 ms, y sí lo dispara tras superar los 65 ms, en `onTouchStart` y en `onFocus`.
    2. Validar que los enlaces de `FilterPanel` posean la propiedad `prefetch={false}`.
    3. Crear prueba para el endpoint de batch validando que una llamada subsecuente con los mismos códigos (en distinto orden) devuelva el resultado en < 50 ms y con cabecera `X-Kelor-Cache: HIT`.
  - **Criterio de Aceptación**: Cobertura completa de los nuevos mecanismos con 100% de tests aprobados.

- **Tarea 4.2: Auditoría de Rendimiento y Accesibilidad WCAG 2.1 AA**
  - **Archivos**: `frontend/__tests__/accessibility-wcag.test.tsx`
  - **Acción**:
    1. Validar con Lighthouse / Playwright que el First Load JS no incluye `react-joyride` y que el Speed Index es ≤ 2.5 s.
    2. Confirmar áreas de contacto táctil mínimas de 44x44px en swatches y botones de tarjeta.
    3. Verificar que los micro-skeletons de variantes declaren `aria-busy="true"` y texto accesible para lectores de pantalla.
  - **Criterio de Aceptación**: Cero violaciones WCAG 2.1 AA y puntuación Lighthouse Performance ≥ 90.

- **Tarea 4.3: Actualización del README y Referencia de Funciones/Hooks**
  - **Archivos**: `README.md`
  - **Acción**:
    1. Incorporar en la sección de nuevas capacidades el resumen de la feature `optimizacion-cuellos-botella-lentitud-frontend`.
    2. Agregar a la tabla técnica de funciones y hooks:
       - `LazyGuidedTour` (`frontend/components/ui/LazyGuidedTour.tsx`)
       - `buildBatchCacheKey` (`frontend/app/api/public/card/summary/batch/route.ts`)
       - `batchMemoryCache` (`frontend/app/api/public/card/summary/batch/route.ts`)
       - `handleIntentionalPrefetch` (`frontend/components/home/ProductCard.tsx`)
  - **Criterio de Aceptación**: `README.md` actualizado y consistente con la arquitectura implementada.

---

## 7. Riesgos y Consecuencias

### Impactos Técnicos Positivos:
- **Liberación del Pool de Conexiones**: Al erradicar 22 peticiones concurrentes en viewport, el navegador dispone del 100% de sus sockets para descargar inmediatamente los recursos críticos (imágenes LCP y estilos).
- **Aceleración Drástica de Transiciones**: El prefetching intencional garantiza que al momento de hacer clic o tap, los datos de la ficha de producto ya se encuentran en tránsito o en memoria, permitiendo transiciones en ≤ 1.2 s.
- **Respuesta Casi Instantánea del Resumen de Tarjetas**: El cacheo en memoria de Node (120 s) y las cabeceras HTTP compartidas transforman una demora de 10.0 s en una respuesta de < 50 ms para el 90% de los usuarios.
- **Reducción de Bundle JS**: El desacoplamiento de `react-joyride` remueve más de 800 KiB del paquete inicial, permitiendo alcanzar los umbrales recomendados de Core Web Vitals (Speed Index ≤ 2.5 s, INP ≤ 150 ms).
- **Descompresión de CPU en Servidor**: La priorización de WebP sobre AVIF erradica los picos de CPU por compresión masiva simultánea.

### Impactos Técnicos Negativos y Mitigaciones:
- **Riesgo de Datos de Resumen Levemente Desfasados (120 s)**:
  - *Consecuencia*: Un cambio de precio o liquidación de última unidad realizado en el ERP podría demorar hasta 2 minutos en reflejarse en las tarjetas del catálogo.
  - *Mitigación*: La adición al carrito y la página individual de detalle de producto consultan en tiempo real el stock transaccional, garantizando que ninguna compra se procese con precio o inventario incorrecto.
- **Transición de Tour Guiado con Retraso Perceptible para Nuevos Usuarios**:
  - *Consecuencia*: El tour guiado demorará 3.5 s en aparecer tras cargar la página.
  - *Mitigación*: Desde el punto de vista de UX y conversión, es preferible que el comprador explore la ropa de inmediato sin interrupciones emergentes bloqueantes durante los primeros segundos.

---

ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
