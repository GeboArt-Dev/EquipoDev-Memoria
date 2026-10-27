---
tags: [kelor, adr]
origen: "docs/adr/006-optimizacion-avanzada-rendimiento-web.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 006: Optimización Avanzada de Rendimiento Web, Cortocircuito de Hidratación en Tarjetas, Streaming RSC en Ficha de Producto, Deduplicación de Sesión e ISR en Portada

- **Estado**: Aceptado
- **Fecha**: 2026-10-21
- **Autor**: Arquitecto de Software
- **Feature**: `optimizacion-avanzada-rendimiento-web`
- **Especificación Funcional**: [`docs/specs/optimizacion-avanzada-rendimiento-web.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-avanzada-rendimiento-web.md)
- **Design System Base**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)

---

## Diagnóstico y Calibración Epistémica

La erradicación de los cuellos de botella de telemetría y latencia en `kelororiginalclothing.com` requiere eliminar el sobre-procesamiento de red en cliente y servidor a través de cuatro intervenciones de arquitectura de alto impacto: cortocircuito de hidratación en tarjetas de catálogo evitando peticiones por lotes innecesarias, desacoplamiento y streaming asíncrono no bloqueante (Streaming RSC con Suspense) en la ficha de producto, centralización y deduplicación en memoria del endpoint de sesión, y duplicación de la ventana de revalidación ISR en la portada.

- `[Seguro]` En el análisis del hook de tarjetas (`frontend/src/hooks/useProductCard.ts`, líneas 62-94), cada instancia adjunta incondicionalmente un `IntersectionObserver` al contenedor de la tarjeta, disparando `fetchProductDetailSummary` hacia `/api/public/card/summary/batch` al entrar al viewport, incluso cuando la entidad `HomeProduct` ya contiene `colorOptions`, `sizeOptions`, `colorHex` y `rating` proyectados por el catálogo activo.
- `[Seguro]` En la resolución de la sesión de cliente (`frontend/src/hooks/useSession.ts` y `frontend/src/services/authService.ts`), cada componente consumidor monta un efecto independiente que ejecuta `hydrateSessionFromServer()`, careciendo de caché en memoria con TTL y deduplicación de promesas en vuelo en `getSession()`, lo que detona ráfagas concurrentes de 5 a 7 peticiones HTTP a `/api/auth/session` en cada navegación de página.
- `[Seguro]` En la ruta de la portada (`frontend/app/[locale]/(home)/page.tsx`, línea 46), el valor actual de `revalidate = 30` provoca regeneraciones frecuentes en servidor para visitantes anónimos cada 30 segundos, reduciendo la efectividad del almacenamiento perimetral CDN.
- `[Seguro]` En la ficha de producto (`frontend/app/[locale]/[slug]/[codigo]/page.tsx`), la función `getProductDetailData` resuelve el detalle del producto de forma rápida mediante el endpoint compuesto (`catalogoApi.fetchDetalleProductoCompuesto`), pero ejecuta de forma sincrónica `getReviewSummaryByCode()` en `product-detail.ts` aun cuando `includeReviews: false`, agregando latencia al bloque crítico de compra si la caché interna expira.
- `[Probable]` Suprimir la observación en viewport y las solicitudes de lotes para productos con metadatos proyectados reducirá las peticiones a `/api/public/card/summary/batch` en más del 80% y eliminará la latencia acumulada de 6 a 9 segundos durante el desplazamiento vertical en catálogo y colecciones.
- `[Probable]` La deduplicación de promesas en vuelo y la caché en memoria de 60 segundos en `authService.ts` / `useSession.ts` reducirá las llamadas a `/api/auth/session` a exactamente 1 sola petición por navegación o ciclo de sesión, disminuyendo el tráfico de autenticación entre 80% y 85%.
- `[Probable]` Incrementar `revalidate = 60` en la portada mantendrá un tiempo de respuesta de primer byte (TTFB) ≤ 50 ms desde caché perimetral para el 95% de las visitas recurrentes.
- `[Especulando]` La eliminación de la saturación de sockets HTTP durante el desplazamiento móvil reducirá drásticamente la tasa de rebote en conexiones 4G/3G inestables.

---

## 1. Contexto y Requerimientos

La especificación técnica aprobada en [`docs/specs/optimizacion-avanzada-rendimiento-web.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-avanzada-rendimiento-web.md) establece cuatro requerimientos prioritarios de optimización web sin modificaciones en el diseño visual de interfaz:

### Historias de Usuario Cubiertas:

1. **HU-01: Cortocircuito de hidratación y optimización de lotes de tarjetas de producto (Must)**:
   - Omitir la observación del viewport y la emisión de solicitudes hacia `/api/public/card/summary/batch` cuando la entidad `product` ya posee opciones de color y calificación proyectadas.
   - Restringir la solicitud por lotes únicamente a prendas con información comercial faltante o ante la apertura deliberada de la vista rápida (QuickView).
   - Optimizar defensivamente el route handler `/api/public/card/summary/batch` con límite de códigos por petición y caché en memoria de dos niveles.

2. **HU-02: Ficha de producto ultra-rápida con renderizado prioritario y streaming asíncrono (Must)**:
   - Entrega y disponibilidad interactiva del bloque comercial prioritario (fotos principales, título, precio, selectores de variantes y botón de compra) en un tiempo inferior a 300 ms en `/es/producto/[codigo]`.
   - Streaming asíncrono no bloqueante con `<React.Suspense>` y esqueletos reservados (`ProductReviewsSkeleton`, `ProductRelatedSkeleton`) para `ProductReviewsSection` y `ProductRelatedSection`, preservando estabilidad visual con CLS ≤ 0.05.

3. **HU-03: Centralización y deduplicación de verificación de sesión en cliente (Must)**:
   - Unificar las consultas concurrentes de sesión mediante deduplicación de promesas en vuelo (*inflight promise deduplication*) y caché en memoria en `authService.ts` / `useSession.ts`.
   - Reducir las 5-7 peticiones repetitivas en ráfaga a exactamente 1 sola llamada de red a `/api/auth/session` por navegación/sesión, manteniendo reactividad e invalidación ante login/logout.

4. **HU-04: Entrega inmediata de la portada con Generación Estática Incremental (ISR) (Should)**:
   - Configurar `revalidate = 60` en `app/[locale]/(home)/page.tsx` para duplicar la ventana de vigencia estática y asegurar entregas de borde con TTFB ≤ 50 ms.
   - Coexistencia fluida entre el HTML base cacheado y la personalización reactiva de cliente (cabecera, carrito).

---

## 2. Decisión Arquitectónica

Se adopta una solución técnica coordinada de cuatro pilares de optimización de rendimiento:

```mermaid
flowchart TD
    subgraph Browser_Client [Cliente / Navegador Web]
        A[Desplazamiento en Grilla / Catálogo] --> B{¿Producto tiene datos proyectados?}
        B -->|Sí: colorOptions + rating| C[Cortocircuito: Render Directo Inmediato 0ms / 0 red]
        B -->|No o QuickView Explícito| D[Encolar en fetchProductDetailSummary]
        D --> E[/api/public/card/summary/batch]

        F[Múltiples Componentes: Header, Menu, Tier, Card] --> G[useSession Hook Centralizado]
        G --> H{¿Promesa en vuelo o caché válida?}
        H -->|Sí| I[Reutilizar Promesa / Caché en Memoria]
        H -->|No| J[fetch /api/auth/session: 1 sola petición]
    end

    subgraph Edge_and_BFF [Capa Edge CDN & Next.js BFF]
        K[Visita Portada /es] --> L{Caché CDN s-maxage=60s}
        L -->|Hit <= 60s| M[Respuesta HTML Inmediata < 50ms TTFB]
        L -->|Stale / Revalidación| N[Regeneración Asíncrona en Servidor]

        O[Ficha Producto /es/producto/P-100] --> P[Bloque Crítico Compra: < 300ms]
        P --> Q[Envío Inmediato de HTML & Shell]
        Q --> R[Suspense Boundary 1: ProductReviewsSection Streaming]
        Q --> S[Suspense Boundary 2: ProductRelatedSection Streaming]
    end
```

### 2.1 Componentes Afectados y Archivos a Modificar / Crear

| Módulo / Capa | Archivo | Acción | Descripción |
|---|---|---|---|
| Frontend Hooks | [`frontend/src/hooks/useProductCard.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/hooks/useProductCard.ts) | Modificar | Cortocircuito de hidratación: omitir `IntersectionObserver` y solicitud de resumen cuando `product` tiene metadatos proyectados (`colorOptions` y `rating`). Permitir bypass bajo demanda para QuickView. |
| BFF API Routes | [`frontend/app/api/public/card/summary/batch/route.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/app/api/public/card/summary/batch/route.ts) | Modificar | Validación defensiva de códigos (límite máximo de 24-30), optimización de caché de dos niveles (`batchMemoryCache` e `itemMemoryCache`), y control de concurrencia tolerante a fallos. |
| Servicios Cliente | [`frontend/src/services/authService.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/services/authService.ts) | Modificar | Deduplicación de promesas en vuelo (*inflight promise deduplication*) y caché en memoria con TTL de 60s para `getSession()`. Función `clearSessionCache()`. |
| Almacén de Sesión | [`frontend/src/lib/auth-store.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/lib/auth-store.ts) | Modificar | Control de hidratación por ciclo de sesión; invalidación de caché ante mutaciones de autenticación (`loginUser`, `logoutUser`, `registerUser`). |
| Frontend Hooks | [`frontend/src/hooks/useSession.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/hooks/useSession.ts) | Modificar | Centralización de la llamada al servidor; eliminación de ejecuciones repetitivas en cada efecto de montaje. |
| RSC Portada | [`frontend/app/[locale]/(home)/page.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/app/%5Blocale%5D/%28home%29/page.tsx) | Modificar | Ampliación de la directiva de revalidación a `export const revalidate = 60`. |
| Servicios Servidor | [`frontend/src/services/product-detail.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/services/product-detail.ts) | Modificar | Optimización del bloque crítico: evitar llamada bloqueante a `getReviewSummaryByCode()` cuando `includeReviews === false` y el registro de producto ya cuenta con métricas de reseña proyectadas. |
| Pruebas Unitarias | [`frontend/__tests__/hooks/useProductCardShortCircuit.test.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/hooks/useProductCardShortCircuit.test.tsx) | Crear | Pruebas de regresión del cortocircuito de hidratación en tarjetas con datos proyectados vs. no proyectados y QuickView. |
| Pruebas Unitarias | [`frontend/__tests__/services/auth-session-deduplication.test.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/__tests__/services/auth-session-deduplication.test.ts) | Crear | Pruebas de deduplicación de promesas en vuelo y caché en memoria en `getSession()` y `useSession()`. |
| Documentación | [`README.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/README.md) | Modificar | Actualización de bitácora técnica, funciones y métricas de rendimiento. |

---

## 3. Alternativas Descartadas

### Alternativa Descartada 1: Deshabilitar por completo el endpoint de lotes de tarjetas (`/api/public/card/summary/batch`) y delegar toda la información a la vista de detalle
- **Justificación de Descarte**: Aunque el catálogo principal proyecta colores y tallas, existen componentes periféricos o colecciones dinámicas de promociones donde ciertos productos provienen de vistas legadas sin proyección multivariable completa. Desactivar el endpoint rompería la presentación de selectores en prendas no proyectadas y degradaría la funcionalidad de vista rápida (QuickView). Mantener el endpoint optimizado como mecanismo de respaldo bajo demanda es la estrategia técnicamente robusta.

### Alternativa Descartada 2: Almacenar la sesión de usuario de forma estricta y permanente en `localStorage` sin revalidación contra `/api/auth/session`
- **Justificación de Descarte**: Almacenar indefinidamente el estado de sesión sin comprobación con el backend expone al sistema a inconsistencias de seguridad severas: si el usuario cierra sesión en otra pestaña, su token expira o el administrador bloquea la cuenta, el frontend continuaría mostrando precios preferenciales o datos sensibles de cliente. La solución elegida utiliza una caché en memoria efímera (60s) con deduplicación por ciclo, garantizando seguridad estricta y reduciendo las solicitudes de red a 1 sola.

### Alternativa Descartada 3: Revalidación estática bajo demanda exclusiva (On-Demand Revalidation mediante Webhooks) para la portada sin ventana de tiempo ISR
- **Justificación de Descarte**: La infraestructura actual del backend ASP.NET MVC opera desacoplada de la capa de hosting del frontend sin un bus de eventos distribuido ni webhooks automatizados para disparar revalidaciones en cada cambio de catálogo o banners. Incrementar la ventana ISR a `revalidate = 60` proporciona una mejora instantánea y medible (< 50 ms TTFB) sin requerir modificaciones complejas de infraestructura backend.

---

## 4. Contratos de Interfaz y Datos

### 4.1 Contrato de Cortocircuito en `useProductCard`

```typescript
// frontend/src/hooks/useProductCard.ts

export type ProjectedProductCheck = {
  hasProjectedData: boolean;
};

/**
 * Evalúa si una entidad HomeProduct cuenta con la proyección completa
 * necesaria para renderizar selectores y calificaciones sin consulta de red.
 */
export function hasProjectedProductMetadata(product: HomeProduct): boolean {
  const hasColors = Array.isArray(product.colorOptions) && product.colorOptions.length > 0;
  const hasRating = typeof product.rating === "number" && !Number.isNaN(product.rating);
  // Si cuenta con colores y rating, se considera proyectado para evitar solicitudes
  return hasColors && hasRating;
}
```

**Comportamiento Contractual**:
- Si `hasProjectedProductMetadata(product) === true`:
  - `shouldFetchSummary` permanece en `false`.
  - El elemento no se suscribe al `IntersectionObserver`.
  - No se emite llamada a `fetchProductDetailSummary`.
- Si el usuario invoca deliberadamente `requestSummary()` o activa `setQuickViewOpen(true)`:
  - Se sobreescribe el cortocircuito y se envía la solicitud individual a `fetchProductDetailSummary`.

---

### 4.2 Contrato Optimizado de `/api/public/card/summary/batch`

- **Método**: `GET`
- **Ruta**: `/api/public/card/summary/batch`
- **Query Parameters**:
  - `locale`: `"es" | "en"` (opcional, default: `"es"`).
  - `codigos` o `codes`: lista delimitada por comas de códigos de producto (requerido). Máximo 30 códigos.

```typescript
// Parámetros de validación
export const MAX_BATCH_CODES_LIMIT = 30;
export const BATCH_CACHE_TTL_MS = 120 * 1000;  // 120 segundos
export const ITEM_CACHE_TTL_MS = 300 * 1000;   // 300 segundos
```

#### Respuesta Exitosa (`HTTP 200 OK`):
```json
{
  "ok": true,
  "data": {
    "P-001": {
      "code": "P-001",
      "name": "Vestido Campana Algodón",
      "currency": "DOP",
      "defaultColorId": "col-azul",
      "rating": 4.8,
      "reviewCount": 14,
      "colors": [
        {
          "id": "col-azul",
          "name": "Azul Real",
          "swatchColor": "#002060",
          "imageUrl": "https://img.kelor.com/p001-azul.webp",
          "variantCode": "P-001-AZ",
          "variantName": "Azul Real M",
          "sizeCodeByLabel": { "S": "P-001-AZ-S", "M": "P-001-AZ-M" },
          "sizes": ["S", "M"],
          "price": 1450.0,
          "originalPrice": 1800.0,
          "rating": 4.8,
          "reviewCount": 14,
          "stock": 8
        }
      ]
    },
    "P-999": {
      "status": "unavailable"
    }
  }
}
```

#### Cabeceras HTTP:
```http
Cache-Control: public, max-age=60, s-maxage=120, stale-while-revalidate=300
X-Kelor-Cache: HIT | MISS
Content-Type: application/json; charset=utf-8
```

#### Respuestas de Error:
- `HTTP 400 Bad Request`:
  ```json
  { "ok": false, "message": "Parametro codigos requerido." }
  ```
  ```json
  { "ok": false, "message": "Límite máximo de códigos superado (30)." }
  ```

---

### 4.3 Contrato de Deduplicación y Caché de Sesión (`authService.ts` / `useSession.ts`)

```typescript
// frontend/src/services/authService.ts

export type SessionCacheEntry = {
  result: AuthServiceResult;
  timestamp: number;
};

export const SESSION_CACHE_TTL_MS = 60 * 1000; // 60 segundos de validez en memoria

/**
 * Obtiene la sesión consolidada con deduplicación de promesas concurrentes
 * y reutilización del valor en memoria durante la ventana de vigencia.
 */
export function getSession(force = false): Promise<AuthServiceResult>;

/**
 * Invalida de forma atómica la caché en memoria de la sesión activa.
 */
export function clearSessionCache(): void;
```

#### Lógica Operativa de Deduplicación:
```typescript
let inflightSessionPromise: Promise<AuthServiceResult> | null = null;
let cachedSessionResult: SessionCacheEntry | null = null;

export async function getSession(force = false): Promise<AuthServiceResult> {
  const now = Date.now();
  if (!force && cachedSessionResult && (now - cachedSessionResult.timestamp) < SESSION_CACHE_TTL_MS) {
    return cachedSessionResult.result;
  }

  if (inflightSessionPromise && !force) {
    return inflightSessionPromise;
  }

  inflightSessionPromise = (async () => {
    try {
      const response = await fetch("/api/auth/session", {
        method: "GET",
        cache: "no-store",
        credentials: "include",
      });
      const payload = await parseJsonSafe(response);
      const result: AuthServiceResult = !response.ok
        ? { ok: false, error: normalizeText(payload.error) || "session_failed" }
        : { ok: true, user: payload.authenticated ? toSessionUser(payload.user) : null };

      cachedSessionResult = { result, timestamp: Date.now() };
      return result;
    } finally {
      inflightSessionPromise = null;
    }
  })();

  return inflightSessionPromise;
}
```

---

### 4.4 Contrato de Streaming RSC en Ficha de Producto

```typescript
// frontend/app/[locale]/[slug]/[codigo]/page.tsx
export const revalidate = 30; // Regeneración estática de ruta

// Renderizado asíncrono con streaming y skeletons de reserva estructural
<ProductDetailView
  locale={resolved.locale}
  product={product} // Resuelto en < 300 ms sin reseñas ni relacionados
  addToCartLabel={dictionary.home.featured.addToCart}
  reviewsSlot={
    <React.Suspense fallback={<ProductReviewsSkeleton locale={resolved.locale} />}>
      <ProductReviewsSection locale={resolved.locale} productCode={product.code} />
    </React.Suspense>
  }
  relatedSlot={
    <React.Suspense fallback={<ProductRelatedSkeleton locale={resolved.locale} />}>
      <ProductRelatedSection
        locale={resolved.locale}
        productCode={product.code}
        tipoId={product.typeId}
        modeloId={product.modelId}
        currency={product.currency}
        addToCartLabel={dictionary.home.featured.addToCart}
      />
    </React.Suspense>
  }
/>
```

---

## 5. Seguridad

1. **Autenticación e Integridad de Sesión**:
   - La deduplicación de `/api/auth/session` en memoria respeta la cookie HTTP-Only segura `AUTH_ACCESS_COOKIE`.
   - Se implementa invalidación inmediata (`clearSessionCache()`) ante operaciones mutables: `loginUser`, `logoutUser`, `registerUser`, `updateUserProfile` y expiración de credenciales.
   - La caché de sesión es puramente en memoria del hilo de ejecución del cliente, sin escribir datos de autorización en `localStorage` no cifrado.
2. **Protección contra Abuso en `/api/public/card/summary/batch`**:
   - Validación estricta de cantidad de códigos (máximo 30 por lote). Solicitudes que excedan el límite son rechazadas con `HTTP 400`.
   - Normalización y saneamiento alfanumérico estricto de cada parámetro de código antes de la búsqueda para mitigar inyecciones.
   - Respuestas perimetrales cacheadas (`public, s-maxage=120`) protegen los sockets y CPU del BFF y backend ante ráfagas de scraping.
3. **Aislamiento de Errores en Streaming RSC**:
   - `ProductReviewsSection` y `ProductRelatedSection` capturan internamente excepciones de red y degradan a vistas vacías o nulas sin interrumpir la interactividad de compra principal ni filtrar trazas de error al DOM.

---

## 6. Plan de Implementación Detallado y Ordenado

El plan de trabajo distribuye las tareas atómicas asignadas explícitamente a los roles correspondientes:

### Fase 1: Optimización de Backend BFF y Deduplicación de Sesión (Asignado a: `backend-dev`)
- [ ] **Tarea 1.1**: Actualizar `frontend/src/services/authService.ts`:
  - Implementar variables a nivel de módulo `inflightSessionPromise` y `cachedSessionResult`.
  - Configurar `SESSION_CACHE_TTL_MS = 60000`.
  - Implementar deduplicación en vuelo y lectura de caché en `getSession(force = false)`.
  - Implementar y exportar `clearSessionCache()`.
- [ ] **Tarea 1.2**: Modificar `frontend/src/lib/auth-store.ts`:
  - Integrar `clearSessionCache()` en `loginUser`, `logoutUser`, `registerUser` y sincronizaciones manuales.
  - Asegurar que `hydrateSessionFromServer()` consulte `getSession()` sin detonar peticiones redundantes.
- [ ] **Tarea 1.3**: Actualizar `frontend/app/api/public/card/summary/batch/route.ts`:
  - Reafirmar validación defensiva con límite de 30 códigos.
  - Optimizar el acceso a `itemMemoryCache` (TTL 300s) y `batchMemoryCache` (TTL 120s) para responder inmediatamente con los códigos ya conocidos.
  - Ejecutar consultas de faltantes en paralelo con `Promise.allSettled` y cabeceras `s-maxage=120, stale-while-revalidate=300`.
- [ ] **Tarea 1.4**: Ajustar `frontend/src/services/product-detail.ts`:
  - En `getProductDetailData`, omitir la espera bloqueante de `getReviewSummaryByCode()` cuando `options?.includeReviews === false` y el producto ya dispone de `ESTRELLAS` o `CALIFICACIONES` en el contrato base o compuesto.

### Fase 2: Componentes de Interfaz, Cortocircuito en Hooks e ISR (Asignado a: `frontend-dev`)
- [ ] **Tarea 2.1**: Modificar `frontend/src/hooks/useProductCard.ts`:
  - Crear la función de evaluación `hasProjectedProductMetadata(product: HomeProduct): boolean`.
  - Si `product` ya tiene `colorOptions` (length > 0) y calificación (`typeof product.rating === "number"`):
    - Omitir la suscripción al `IntersectionObserver`.
    - No emitir `fetchProductDetailSummary`.
    - Renderizar selectores de color, talla y calificación inmediatamente con los datos proyectados.
  - Preservar la consulta bajo demanda cuando `quickViewOpen` sea verdadero o se invoque `requestSummary()`.
- [ ] **Tarea 2.2**: Optimizar `frontend/src/hooks/useSession.ts`:
  - Coordinar la hidratación para que solo el primer suscriptor active `hydrateSessionFromServer()` si no está hidratado en memoria.
  - Reutilizar el estado síncrono consolidado de `getAuthSnapshot()` y `subscribeAuth()`, evitando ráfagas concurrentes en componentes hijos.
- [ ] **Tarea 2.3**: Configurar ISR en `frontend/app/[locale]/(home)/page.tsx`:
  - Modificar `export const revalidate = 60` para duplicar la ventana de vigencia en caché perimetral.
  - Comprobar que los bloques dinámicos de cabecera y carrito se acoplen en cliente sin invalidar la entrega estática del documento base.
- [ ] **Tarea 2.4**: Validar accesibilidad WCAG 2.1 AA y mobile-first:
  - Garantizar que los esqueletos de carga (`ProductReviewsSkeleton`, `ProductRelatedSkeleton`) posean `aria-busy="true"`, anuncios `sr-only` y dimensiones fijas para mantener CLS ≤ 0.05.

### Fase 3: Pruebas Esenciales, Verificación y Documentación (Asignado a: `qa-engineer`)
- [ ] **Tarea 3.1**: Crear suite de pruebas de cortocircuito de tarjetas:
  - Crear `frontend/__tests__/hooks/useProductCardShortCircuit.test.tsx` verificando que un producto con datos proyectados no invoque `fetchProductDetailSummary` ni registre observadores.
  - Validar que un producto sin datos proyectados sí encole la solicitud en lote.
  - Validar que al abrir QuickView se solicite el detalle complementario.
- [ ] **Tarea 3.2**: Crear suite de pruebas de deduplicación de sesión:
  - Crear `frontend/__tests__/services/auth-session-deduplication.test.ts` verificando que 5 llamadas simultáneas a `getSession()` disparen exactamente 1 sola invocación a `global.fetch("/api/auth/session")`.
  - Validar que `clearSessionCache()` fuerce una nueva petición en la siguiente consulta.
- [ ] **Tarea 3.3**: Ejecutar suite completa de regresión:
  - Ejecutar `npm run test` verificando que `batch-summary.test.ts`, `ProductCard.test.tsx`, `product-card-colors-sizes-ratings-regression.test.tsx` y `rendering-memoization-regression.test.tsx` pasen al 100%.
- [ ] **Tarea 3.4**: Actualizar documentación y bitácora:
  - Registrar las nuevas capacidades en `README.md` bajo la sección `📦 Nuevas Capacidades y Cambios (optimizacion-avanzada-rendimiento-web)`.
  - Documentar las funciones y hooks en la tabla técnica de `README.md` (`hasProjectedProductMetadata`, `clearSessionCache`, `getSession`).

---

## 7. Criterios de Aceptación Técnica y Plan de Verificación

| Requerimiento | Criterio de Aceptación | Método de Verificación |
|---|---|---|
| **HU-01** | Reducción ≥ 80% en peticiones a `/api/public/card/summary/batch` durante scroll. | Test unitario con mock de `fetchProductDetailSummary` + Telemetría de red. |
| **HU-01** | Omitir observación en tarjetas con `colorOptions` y `rating` proyectados. | `useProductCardShortCircuit.test.tsx` verificando 0 llamadas de red. |
| **HU-02** | Despliegue del bloque crítico de compra en ficha de producto en < 300 ms. | Validación de timing en RSC sin dependencias bloqueantes de reseñas/relacionados. |
| **HU-02** | Estabilidad visual durante streaming RSC (CLS ≤ 0.05). | Verificación de relación de aspecto en esqueletos con `aspect-ratio-cls.test.tsx`. |
| **HU-03** | Reducción de 5-7 llamadas en ráfaga a `/api/auth/session` a exactamente 1 sola. | `auth-session-deduplication.test.ts` evaluando `expect(fetch).toHaveBeenCalledTimes(1)`. |
| **HU-03** | Reutilización de sesión en memoria durante navegación SPA. | Validación de caché en memoria con TTL de 60 segundos. |
| **HU-04** | Entrega de portada `/es` con `revalidate = 60` y TTFB ≤ 50 ms desde CDN. | Inspección de cabeceras de respuesta HTTP y directiva exportada. |

---

## 8. Riesgos y Consecuencias

### Positivos:
- **Fluidez absoluta en catálogo**: Eliminación del bloqueo de 6 a 9 segundos durante el desplazamiento vertical continuo.
- **Reducción de carga en el servidor**: Disminución superior al 80% en el tráfico innecesario hacia `/api/public/card/summary/batch` y `/api/auth/session`.
- **Experiencia de compra instantánea**: La ficha de producto permite interactuar y añadir al carrito en < 300 ms mientras los módulos secundarios cargan en streaming.
- **Ahorro de ancho de banda móvil**: Menor consumo de datos para usuarios en redes móviles inestables.

### Negativos y Mitigaciones:
- **Riesgo**: Datos desactualizados de sesión si el usuario muta su perfil en otra pestaña.
  - **Mitigación**: TTL acotado a 60 segundos en memoria y revalidación forzada ante eventos de almacenamiento (*storage event*) y acciones de autenticación.
- **Riesgo**: Discrepancia en colores o tallas si la proyección del catálogo no coincide con el stock de última hora.
  - **Mitigación**: La ficha de producto individual siempre resuelve la disponibilidad en tiempo real, garantizando validación estricta de stock antes de agregar al carrito.

---

ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
