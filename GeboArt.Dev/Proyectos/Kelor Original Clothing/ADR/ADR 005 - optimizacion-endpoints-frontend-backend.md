---
tags: [kelor, adr]
origen: "docs/adr/005-optimizacion-endpoints-frontend-backend.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 005: Optimización de Endpoints Frontend-Backend, Soporte HTTP GET con Caché CDN, Endpoint Compuesto de Producto y Bootstrap de Sesión Unificado

- **Estado**: Aceptado
- **Fecha**: 2026-10-21
- **Autor**: Arquitecto de Software
- **Feature**: `optimizacion-endpoints-frontend-backend`
- **Especificación Funcional**: [`docs/specs/optimizacion-endpoints-frontend-backend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-endpoints-frontend-backend.md)
- **Design System Base**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)

---

## Diagnóstico y Calibración Epistémica

La erradicación de los cuellos de botella de red y latencia en `kelororiginalclothing.com` exige transformar la arquitectura de comunicación entre el frontend (Next.js BFF) y el backend legado ASP.NET MVC, reemplazando el uso indiscriminado de peticiones HTTP POST no cacheadas para lecturas por un esquema HTTP GET con almacenamiento en caché perimetral (CDN / Edge Cache), eliminando la cascada de llamadas N+1 en la resolución de variantes de producto mediante un patrón compuesto (Composite Pattern) y unificando la inicialización dispersa de cabecera en un único endpoint de bootstrap de sesión con degradación tolerante a fallos.

- `[Seguro]` En el análisis del cliente de API (`frontend/src/services/api.ts`), todas las consultas de solo lectura del catálogo (`fetchTiposProducto`, `fetchModelosPorTipo`, `fetchCatalogoActivosPorTipo`, `fetchColoresProducto`, `fetchSizeProducto`) invocan internamente `postLegacyJson` enviando el método HTTP POST con cabeceras `cache: "no-store"`, impidiendo de forma estricta que navegadores y proxies perimetrales (Cloudflare) almacenen en caché ningún resultado de catálogo.
- `[Seguro]` En los controladores de backend (`backend/CapaPresentacionTienda/Controllers/ProductosController.cs` y `TiendaController.cs`), métodos de lectura pura como `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`, `PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB`, `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` y `TIENDA_PRODUCTO_SIZE_BUSCAR_WEB` están decorados exclusivamente con el atributo `[HttpPost]`, rechazando peticiones HTTP GET y obligando al motor de base de datos SQL a ejecutar los procedimientos almacenados en cada interacción de usuario.
- `[Seguro]` En la resolución de la ficha de producto (`frontend/src/services/product-detail.ts`, líneas 1361-1384), tras recuperar la información base del producto y los colores, se ejecuta un bucle `Promise.all` que invoca `catalogoApi.fetchSizeProducto` una vez por cada color identificado, generando un patrón de cascada (*waterfall*) N+1 donde un producto con 6 colores detona 7 peticiones secuenciales/paralelas al backend.
- `[Seguro]` Durante la hidratación de la cabecera (`SiteHeader.tsx` y `AccountMenu.tsx`), se ejecutan concurrentemente al menos 4 solicitudes de red independientes (`megustaApi.fetchCount`, `syncCartFromBackend` / `carritoApi.fetchCount`, `accountNotificationsApi.fetchStatusNotifications` y `accountNotificationsApi.fetchReviewInvitationsState`), provocando contención en el pool de sockets del navegador y parpadeos visuales desincronizados en los contadores numéricos.
- `[Seguro]` El modelo de datos de catálogo (`CatalogModelItem` en `frontend/src/services/productService.ts`) contiene más de 40 campos redundantes o alternativos (`PRECIO1` a `PRECIO4`, `PRECIOS_POR_NIVEL`, `CANTIDAD_PRODUCTOS`, `TALLAS_DISPONIBLES` sin procesar), generando una sobrecarga de datos (*overfetching*) que incrementa el peso del JSON a más de 95 KB por cada lote de 24 tarjetas.
- `[Probable]` La migración de consultas de lectura a HTTP GET con cabeceras `Cache-Control: public, s-maxage=120, stale-while-revalidate=300` y validación condicional `ETag` logrará un ratio de acierto en CDN (Cache Hit Ratio) ≥ 70%, reduciendo la carga en CPU y conexiones activas de SQL Server en más del 50%.
- `[Probable]` La consolidación de la ficha de detalle de producto en un único endpoint compuesto (`/api/public/product-detail`) reducirá el tiempo hasta el primer byte (TTFB) a p95 ≤ 300 ms en frío y ≤ 50 ms desde CDN, eliminando por completo la latencia escalonada de tallas.
- `[Probable]` El endpoint unificado `/api/account/bootstrap` resolverá los contadores de cabecera en un único ciclo de red con p95 ≤ 180 ms para usuarios autenticados y < 30 ms para visitantes anónimos.
- `[Especulando]` La unificación de las 4 peticiones de cabecera y la erradicación del N+1 en producto reducirá en más de un 80% los errores transitorios de conexión (timeouts 502/504) reportados por usuarios móviles durante picos de tráfico de campañas publicitarias.

---

## 1. Contexto y Requerimientos

La especificación técnica aprobada en [`docs/specs/optimizacion-endpoints-frontend-backend.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/optimizacion-endpoints-frontend-backend.md) define cinco objetivos obligatorios de optimización de red, rendimiento y arquitectura de contratos.

### Historias de Usuario Cubiertas:

1. **HU-01: Migración y disponibilidad de consultas de solo lectura a través de peticiones HTTP GET cacheadas (Must)**:
   - Migración de consultas de catálogo, categorías, tipos y metadatos públicos a HTTP GET con parámetros en Query String.
   - Habilitación de directivas de caché perimetral en CDN (`Cache-Control: public, s-maxage=120, stale-while-revalidate=300`) y revalidación condicional mediante cabecera `ETag` (HTTP 304 Not Modified).
2. **HU-02: Endpoint compuesto de detalle de producto en el BFF sin cascadas de peticiones (Must)**:
   - Ficha de producto con resolución consolidada de datos base, precios, variantes de color y tallas en una sola invocación de red a `/api/public/product-detail`.
   - Erradicación de la cascada N+1 de llamadas a `catalogoApi.fetchSizeProducto` por variante.
3. **HU-03: Endpoint unificado de bootstrap de sesión y contadores de cuenta (Must)**:
   - Creación del endpoint `/api/account/bootstrap` que entrega en una sola respuesta atómica el estado de autenticación, identificador de cliente, conteo de carrito, favoritos remotos y notificaciones/invitaciones pendientes.
   - Sincronización simultánea de badges en la cabecera sin parpadeos asíncronos.
4. **HU-04: Contrato normalizado de catálogo y mitigación de sobrecarga de datos (Should)**:
   - Definición del DTO esbelto `NormalizedCatalogCardDto` para tarjetas de producto con 9 atributos esenciales.
   - Eliminación de los 36+ campos redundantes de `CatalogModelItem`, garantizando payloads ≤ 35 KB por lote de 24 prendas.
5. **HU-05: Compatibilidad hacia atrás y resiliencia ante contingencias de red (Should)**:
   - Soporte dual GET / POST en backend y BFF para evitar regresiones en clientes existentes o llamadas legadas.
   - Degradación tolerante a fallos (*graceful degradation*) en el bootstrap si los subsistemas de notificaciones o invitaciones sufren latencia o indisponibilidad temporal.

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura de BFF Compuesto con Capa de Caché Perimetral CDN, Soporte Dual HTTP GET/POST y Bootstrap Atómico de Sesión**:

```mermaid
flowchart TD
    subgraph Client_Layer [Capa Cliente / Navegador Web]
        A[Navegación Catálogo] -->|GET /api/legacy/...| CDN{Red de Borde CDN / Cloudflare}
        B[Ficha de Producto] -->|GET /api/public/product-detail?codigo=P-100| CDN
        C[Montaje Header / Focus] -->|GET /api/account/bootstrap| BFF_Boot[BFF: /api/account/bootstrap]
    end

    subgraph CDN_Edge_Cache [Capa de Borde CDN / Cache Hit]
        CDN -->|Hit: s-maxage <= 120s| CDN_Hit[Respuesta Inmediata < 50ms HTTP 200]
        CDN -->|If-None-Match == ETag| CDN_304[Respuesta 304 Not Modified 0 bytes]
        CDN -->|Miss o Stale| BFF_Proxy[Next.js BFF Route Handlers]
    end

    subgraph BFF_Layer [Next.js BFF Layer]
        BFF_Proxy -->|Catálogo / Categorías| BFF_Legacy[Route /api/legacy/[...path]]
        BFF_Proxy -->|Detalle Compuesto| BFF_Detail[Route /api/public/product-detail]
        
        BFF_Boot -->|Session Cookie + JWT| Auth_Check{¿Autenticado?}
        Auth_Check -->|No| Boot_Anon[Respuesta Rápida: cartCount guest, fav=0, notif=0]
        Auth_Check -->|Sí| Boot_Parallel[Promise.allSettled: Cart + Fav + Notif]
        
        Boot_Parallel -->|Degradación Resiliente| Boot_Response[HTTP 200: JSON Atómico Consolidado]
    end

    subgraph Upstream_Backend [Backend ASP.NET MVC / IIS]
        BFF_Legacy -->|GET / POST Dual Verbs| MVC_Catalog[ProductosController / TiendaController]
        BFF_Detail -->|GET Compuesto 1 sola llamada| MVC_Composite[TIENDA_PRODUCTO_DETALLE_COMPUESTO_WEB]
        Boot_Parallel -->|Llamadas Internas Optimizadas| MVC_Account[Carrito / Cliente / Notificaciones]
    end

    subgraph Database_Layer [SQL Server]
        MVC_Catalog --> SP_Read[Procedimientos Almacenados de Lectura]
        MVC_Composite --> SP_Composite[Lectura Compuesta en 1 Roundtrip]
    end
```

### 2.1 Pilares de la Solución Técnica

1. **Dual Verbs en Controladores Backend ASP.NET MVC**:
   - Reemplazar la restricción unívoca `[HttpPost]` por `[AcceptVerbs(HttpVerbs.Get | HttpVerbs.Post)]` en todas las acciones de lectura pública en `ProductosController.cs`, `TiendaController.cs` y `CarritoController.cs`.
   - El enlace de modelos (*model binding*) de ASP.NET MVC mapea automáticamente parámetros provenientes tanto de la cadena de consulta (Query String) en peticiones GET como del cuerpo JSON en peticiones POST.

2. **Caché Perimetral e Inyección de Cabeceras en Next.js BFF**:
   - El proxy `/api/legacy/[...path]` incorpora una lista blanca de rutas de catálogo de solo lectura.
   - En peticiones HTTP GET a dichas rutas públicas, el BFF genera la cabecera `Cache-Control: public, s-maxage=120, stale-while-revalidate=300` y calcula una firma digital `ETag` (SHA-256 del contenido).
   - Si la solicitud incluye `If-None-Match` coincidente con el `ETag`, el BFF retorna inmediatamente `304 Not Modified` con cuerpo vacío.
   - Si la petición es enviada mediante HTTP POST, el proxy mantiene `Cache-Control: no-store, private`, garantizando 100% de compatibilidad retroactiva.

3. **Composite Pattern en Ficha de Producto (`/api/public/product-detail`)**:
   - Se erradica por completo el bucle N+1 en `frontend/src/services/product-detail.ts`.
   - Se incorpora un método compuesto en backend `TIENDA_PRODUCTO_DETALLE_COMPUESTO_WEB` en `ProductosController.cs` que retorna en un solo roundtrip:
     - Ficha técnica base del producto.
     - Variantes de color enriquecidas con swatch hex y fotos.
     - Matriz consolidada de tallas y códigos SKU específicos para cada variante de color.
   - El endpoint `/api/public/product-detail/route.ts` expone directivas `Cache-Control: public, s-maxage=120, stale-while-revalidate=300` para visitas anónimas públicas, y `Cache-Control: private, no-cache` únicamente cuando existan cookies de nivel de precio personalizado del cliente.

4. **Bootstrap Atómico de Sesión (`/api/account/bootstrap`)**:
   - Nuevo endpoint BFF que resuelve la identidad del usuario a partir de las cookies seguras (`kelor_at` / `AUTH_ACCESS_COOKIE`, `KELOR_CCC`).
   - Para visitantes anónimos: retorna inmediatamente en < 30 ms sin impactar módulos protegidos (`authenticated: false`, `cartCount` de invitado, `favoritesCount: 0`, `unreadNotificationsCount: 0`).
   - Para usuarios autenticados: ejecuta consultas paralelas mediante `Promise.allSettled` hacia el conteo de carrito, conteo de favoritos remotos y notificaciones/invitaciones pendientes.
   - Resiliencia y degradación elegante: si el subsistema de notificaciones o invitaciones sufre lentitud o timeout (> 1500 ms), el endpoint responde HTTP 200 con `unreadNotificationsCount: 0` y los contadores de carrito/favoritos intactos.

5. **Normalización de DTOs de Catálogo (Anti-Overfetching)**:
   - Se formaliza la interfaz `NormalizedCatalogCardDto` reduciendo el modelo de 45 campos dispersos a 9 atributos estrictos.
   - Se implementa el adaptador defensivo `normalizeCatalogCard` en `frontend/src/services/productService.ts` para que la vista y tarjetas consuman una carga útil de ~22 KB por cada 24 artículos (reducción > 60%).

---

## 3. Componentes Afectados y Archivos a Crear / Modificar

| Componente | Archivo | Acción | Responsabilidad Principal |
|---|---|---|---|
| **Backend MVC** | `backend/CapaPresentacionTienda/Controllers/ProductosController.cs` | Modificar | Habilitar `[AcceptVerbs(HttpVerbs.Get \| HttpVerbs.Post)]` en métodos de catálogo, implementar `TIENDA_PRODUCTO_DETALLE_COMPUESTO_WEB` |
| **Backend MVC** | `backend/CapaPresentacionTienda/Controllers/TiendaController.cs` | Modificar | Habilitar verbos duales en `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` |
| **Backend MVC** | `backend/CapaPresentacionTienda/Controllers/CarritoController.cs` | Modificar | Habilitar verbos duales en `TIENDA_CARRITO_COUNT_TIENDA_WEB` |
| **Backend Datos/Negocio** | `backend/CapaNegocio/CN_Tienda_Productos.cs` y `CD_Tienda_Productos.cs` | Modificar | Soporte a consulta compuesta de producto con tallas agrupadas |
| **BFF Proxy Legacy** | `frontend/app/api/legacy/[...path]/route.ts` | Modificar | Inyección de `Cache-Control` y gestión de `ETag` / 304 para rutas públicas GET |
| **BFF Bootstrap** | `frontend/app/api/account/bootstrap/route.ts` | **Crear** | Endpoint consolidado de sesión, contadores de carrito, favoritos y notificaciones con degradación elegante |
| **BFF Product Detail** | `frontend/app/api/public/product-detail/route.ts` | Modificar | Configuración de cabeceras de caché pública (`s-maxage=120`), ETag y soporte de moneda |
| **Frontend Service** | `frontend/src/services/api.ts` | Modificar | Implementación de `getLegacyJson`, migración de métodos de catálogo a HTTP GET y cliente de bootstrap |
| **Frontend Service** | `frontend/src/services/product-detail.ts` | Modificar | Erradicación del waterfall N+1 consumiendo el endpoint compuesto |
| **Frontend Service** | `frontend/src/services/productService.ts` | Modificar | Definición e implementación de `NormalizedCatalogCardDto` y `normalizeCatalogCard` |
| **Frontend UI** | `frontend/components/SiteHeader.tsx` | Modificar | Migración de la carga dispersa de contadores a una sola llamada de bootstrap |
| **Frontend UI** | `frontend/components/AccountMenu.tsx` | Modificar | Integración del contador de notificaciones provisto por el bootstrap |
| **Tests Integración** | `frontend/__tests__/api/account-bootstrap.test.ts` | **Crear** | Pruebas de integración del endpoint `/api/account/bootstrap` y fallbacks |
| **Tests Rendimiento** | `frontend/__tests__/api/product-detail-composite.test.ts` | **Crear** | Verificación de 1 sola llamada sin cascada N+1 y cabeceras de caché |

---

## 4. Alternativas Descartadas

### Alternativa 1: Migración completa de lectura a GraphQL / Apollo Server
- **Descripción**: Implementar una capa GraphQL intermedia en Next.js o un servidor Apollo independiente para que el cliente solicite únicamente los campos requeridos en cada pantalla.
- **Justificación de descarte**:
  - `[Seguro]` GraphQL añade una sobrecarga considerable de complejidad de dependencias, parseo de esquemas y configuración de red en un proyecto cuyo núcleo transaccional reside en ASP.NET MVC .NET Framework 4.8.
  - `[Seguro]` Las consultas estándar GraphQL mediante peticiones HTTP POST con cuerpo JSON no se almacenan en caché de CDN de forma transparente sin configuraciones especializadas de persistencia de consultas (Persisted Queries) y proveedores externos.
  - `[Seguro]` La combinación de BFF Route Handlers nativos en Next.js con endpoints RESTful HTTP GET y cabeceras `Cache-Control` estándar resuelve de forma más simple, directa y sin dependencias adicionales el problema de overfetching y almacenamiento en caché.

### Alternativa 2: Caché exclusivamente en memoria local de Node.js en el BFF (sin CDN)
- **Descripción**: Retener todas las respuestas de catálogo en un `Map` en la memoria del proceso Node.js del servidor de frontend, emitiendo cabeceras `Cache-Control: no-store` hacia el cliente.
- **Justificación de descarte**:
  - `[Seguro]` Forzar `no-store` hacia el navegador obliga a que cada transición de página o retorno atrás requiera una solicitud de red al servidor de frontend, desaprovechando la memoria del navegador y la presencia perimetral de Cloudflare.
  - `[Seguro]` En arquitecturas con múltiples instancias o reinicios de contenedor en producción, la caché en memoria se invalida constantemente, provocando ráfagas de consultas frías hacia el backend.
  - `[Seguro]` Las cabeceras estándar de CDN (`public, s-maxage=120, stale-while-revalidate=300`) distribuyen la carga en cientos de nodos de borde a nivel global, respondiendo a usuarios a menos de 50 ms sin consumir ancho de banda de origen.

---

## 5. Contratos de API Detallados

### 5.1 Contrato A: Consultas de Catálogo y Categorías vía HTTP GET con Caché CDN

#### Ruta y Método
- **Ruta BFF**: `/api/legacy/[...path]`  
  *Ejemplos*:
  - `/api/legacy/Productos/PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`
  - `/api/legacy/Productos/PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB`
  - `/api/legacy/Productos/PRODUCTO_MODELO_CONSULTA_TIENDA_WEB?TIPO=1&CLIENTE_ID=0`
  - `/api/legacy/Tienda/TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB?TIPO_ID=1&COLOR_ID=0&pagina=1&RegistrosporPagina=24&CLIENTE_ID=0`
- **Ruta Backend Upstream**: `http://backend/{Controller}/{Action}`
- **Métodos HTTP Permitidos**:
  - `GET`: Método primario de lectura. Parámetros transmitidos mediante Query String.
  - `POST`: Método de compatibilidad retroactiva. Parámetros transmitidos en cuerpo JSON.

#### Cabeceras HTTP
- **Petición**:
  - `Accept: application/json`
  - `If-None-Match: W/"<etag-anterior>"` *(Opcional para revalidación condicional)*
- **Respuesta (Petición GET Pública sin sesión)**:
  - `Status Code`: `200 OK` o `304 Not Modified`
  - `Content-Type`: `application/json; charset=utf-8`
  - `Cache-Control`: `public, s-maxage=120, stale-while-revalidate=300`
  - `ETag`: `W/"<sha256-payload-hash>"`
  - `Vary`: `Accept-Encoding`
- **Respuesta (Petición POST o con sesión privada)**:
  - `Cache-Control`: `no-store, private`

#### Parámetros de Consulta (Query Parameters para `/Tienda/TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`)
| Parámetro | Tipo | Requerido | Default | Descripción |
|---|---|---|---|---|
| `CLIENTE_ID` | `string` | No | `"0"` | Identificador del cliente para precios especiales o favoritos |
| `TIPO_ID` | `string` | No | `""` | Identificador de categoría / tipo de prenda |
| `COLOR_ID` | `string` | No | `"0"` | Filtro por color específico (`"0"` = todos) |
| `pagina` | `integer` | No | `1` | Número de página a consultar |
| `RegistrosporPagina` | `integer` | No | `24` | Cantidad de productos por página |

#### Esquema de Respuesta JSON (200 OK)
```json
{
  "data": [
    {
      "CODIGO_ID": 101,
      "CODIGO": "VEST-001",
      "DESCRIPCION": "Vestido Casual Estampado",
      "PRECIO": 1850.00,
      "PRECIO_OFERTA": 1450.00,
      "RUTA_IMAGEN": "https://servidor.com/Imagenes/VEST-001.jpg",
      "MEGUSTA": "0",
      "TIPO_ID": "1",
      "MODELO_ID": "4",
      "COLOR_ID": "2",
      "SIZE_ID": "S",
      "ESTRELLAS": "4.8",
      "CALIFICACIONES": 24,
      "TOTAL_RESENAS": 24,
      "COLORES": "#E63946,#457B9D",
      "COLOR_HEX": "#E63946",
      "COLOR_NOMBRE": "Rojo Rubí",
      "TALLAS": "S,M,L,XL",
      "CANTIDAD": 15,
      "CANTIDAD_DISPONIBLE": 15,
      "ACTIVO": true
    }
  ]
}
```

---

### 5.2 Contrato B: Endpoint Compuesto de Detalle de Producto

#### Ruta y Método
- **Ruta BFF**: `/api/public/product-detail`
- **Método HTTP**: `GET`

#### Cabeceras HTTP
- **Petición**:
  - `Accept: application/json`
  - `If-None-Match: W/"<etag-anterior>"`
  - `Cookie: KELOR_CURRENCY=DOP` *(Opcional)*
- **Respuesta (Pública)**:
  - `Status Code`: `200 OK` (o `404 Not Found` si el producto no existe o está inactivo)
  - `Content-Type`: `application/json; charset=utf-8`
  - `Cache-Control`: `public, s-maxage=120, stale-while-revalidate=300`
  - `ETag`: `W/"detail-<sha256-hash>"`
  - `Vary`: `Accept-Encoding, Cookie`

#### Parámetros de Consulta (Query String)
| Parámetro | Tipo | Requerido | Default | Descripción |
|---|---|---|---|---|
| `codigo` / `code` | `string` | **Sí** | - | Código identificador de la prenda base (ej: `"VEST-001"`) |
| `locale` | `string` | No | `"es"` | Código de idioma (`"es"` o `"en"`) |
| `currency` | `string` | No | `"DOP"` | Moneda preferida (`"DOP"`, `"USD"`, `"EUR"`) |

#### Esquema de Respuesta JSON (200 OK)
```json
{
  "ok": true,
  "data": {
    "code": "VEST-001",
    "name": "Vestido Casual Estampado Floral",
    "currency": "DOP",
    "defaultColorId": "2",
    "rating": 4.8,
    "reviewCount": 24,
    "colors": [
      {
        "id": "2",
        "name": "Rojo Rubí",
        "swatchColor": "#E63946",
        "imageUrl": "https://servidor.com/Imagenes/VEST-001-ROJO.jpg",
        "variantCode": "VEST-001-ROJO",
        "variantName": "Vestido Casual Rojo",
        "sizeCodeByLabel": {
          "S": "VEST-001-ROJO-S",
          "M": "VEST-001-ROJO-M",
          "L": "VEST-001-ROJO-L"
        },
        "sizes": ["S", "M", "L"],
        "price": 1450.00,
        "priceTier": 1,
        "originalPrice": 1850.00,
        "rating": 4.8,
        "reviewCount": 24,
        "stock": 15
      },
      {
        "id": "5",
        "name": "Azul Marino",
        "swatchColor": "#1D3557",
        "imageUrl": "https://servidor.com/Imagenes/VEST-001-AZUL.jpg",
        "variantCode": "VEST-001-AZUL",
        "variantName": "Vestido Casual Azul",
        "sizeCodeByLabel": {
          "S": "VEST-001-AZUL-S",
          "M": "VEST-001-AZUL-M"
        },
        "sizes": ["S", "M"],
        "price": 1450.00,
        "priceTier": 1,
        "originalPrice": 1850.00,
        "rating": 4.8,
        "reviewCount": 18,
        "stock": 8
      }
    ]
  }
}
```

#### Esquema de Error JSON (404 Not Found)
```json
{
  "ok": false,
  "message": "Producto no disponible."
}
```

---

### 5.3 Contrato C: Endpoint Unificado de Bootstrap de Sesión y Contadores

#### Ruta y Método
- **Ruta BFF**: `/api/account/bootstrap`
- **Método HTTP**: `GET`

#### Cabeceras HTTP
- **Petición**:
  - `Accept: application/json`
  - `Cookie: kelor_at=<jwt>; KELOR_CCC=<cart-code>; CLIENTE_ID=<id>`
- **Respuesta**:
  - `Status Code`: `200 OK`
  - `Content-Type`: `application/json; charset=utf-8`
  - `Cache-Control`: `private, no-cache, no-store, must-revalidate`
  - `Pragma`: `no-cache`

#### Parámetros de Consulta
- *Ninguno*: Todo el contexto se extrae de las cookies HTTP de sesión segura.

#### Esquemas de Respuesta JSON (200 OK)

##### Caso A: Usuario Autenticado con Sesión Activa
```json
{
  "ok": true,
  "data": {
    "authenticated": true,
    "clientCode": "CLI-89214",
    "cartCount": 3,
    "favoritesCount": 7,
    "unreadNotificationsCount": 2
  }
}
```

##### Caso B: Visitante Anónimo / Invitado con Carrito Local
```json
{
  "ok": true,
  "data": {
    "authenticated": false,
    "clientCode": null,
    "cartCount": 1,
    "favoritesCount": 0,
    "unreadNotificationsCount": 0
  }
}
```

#### Estrategia de Resiliencia ante Fallos Parciales
Si alguno de los subsistemas dependientes (notificaciones o invitaciones a reseñas) experimenta timeout (> 1500 ms) o retorna error 500, el BFF captura la excepción internamente y asigna valor seguro por defecto (`unreadNotificationsCount: 0`), respondiendo siempre HTTP 200 con los datos de carrito y favoritos válidos.

---

### 5.4 Contrato D: DTO Normalizado de Tarjetas de Catálogo (Anti-Overfetching)

#### Definición de Tipos TypeScript (`frontend/src/types/catalog-card.ts`)
```ts
export interface CatalogCardSwatchDto {
  id: string;
  name: string;
  hex: string;
}

export interface NormalizedCatalogCardDto {
  code: string;
  name: string;
  imageUrl: string;
  price: number;
  originalPrice?: number;
  rating: number;
  reviewCount: number;
  colors: CatalogCardSwatchDto[];
  inStock: boolean;
}

export interface NormalizedCatalogResponseDto {
  items: NormalizedCatalogCardDto[];
  page: number;
  pageSize: number;
  hasMore: boolean;
}
```

#### Comparativa de Carga Útil (Payload)
- **Modelo Legado (`CatalogModelItem`)**: 45 campos por producto (~1,650 bytes/tarjeta). Lote de 24 productos: ~96 KB.
- **Modelo Normalizado (`NormalizedCatalogCardDto`)**: 9 campos estrictos (~380 bytes/tarjeta). Lote de 24 productos: ~19 KB (**Reducción del 80.2%**).

---

## 6. Seguridad y Autorización

1. **Autenticación e Identidad Segura en Bootstrap**:
   - `/api/account/bootstrap` valida el token JWT (`kelor_at`) utilizando la infraestructura existente en `frontend/src/server/session-client-code.ts`.
   - Se verifica la firma, la expiración (`exp`) y la integridad del token.
   - En ausencia de token válido o si este ha expirado, el endpoint degrada automáticamente a modo invitado (`authenticated: false`), sin volcar trazas de pila ni revelar identificadores internos.

2. **Aislamiento de Datos Privados y Prevención de Cache Poisoning**:
   - Toda respuesta con datos específicos del usuario (`/api/account/bootstrap`, o peticiones con precios de usuario logueado) debe contener explícitamente `Cache-Control: private, no-store, no-cache, must-revalidate`.
   - La cabecera `Vary: Accept-Encoding, Cookie` se exige en endpoints públicos donde el contenido dependa de cookies (como moneda o idioma).
   - Los endpoints públicos cacheados en CDN (`/api/legacy/Productos/...`, `/api/public/product-detail`) **nunca** incluyen identificadores de usuario (`clientCode`) en su clave de caché perimetral cuando se sirven para navegación abierta.

3. **Validación de Entradas y Sanitización**:
   - Parámetros en query string (`codigo`, `locale`, `currency`, `pagina`, `RegistrosporPagina`) son estrictamente validados mediante listas blancas y conversiones numéricas seguras con valores acotados (ej: `registrosPorPagina` limitado a máximo 48).
   - Códigos de producto alfanuméricos se limpian mediante decodificación segura de URL y expresiones regulares para evitar inyecciones de cabecera o de comandos SQL.

4. **Protección CSRF**:
   - Las consultas de solo lectura migradas a HTTP GET son por definición idempotentes y seguras según la especificación HTTP RFC 7231, no requiriendo token CSRF.
   - Las operaciones de mutación (agregar al carrito, toggle favoritos, iniciar sesión) continúan requiriendo HTTP POST con validación obligatoria de token CSRF (`ensureBffCsrfToken`).

---

## 7. Estrategia de Compatibilidad Hacia Atrás (Backward Compatibility)

1. **Soporte Dual en Backend ASP.NET MVC**:
   - Al usar `[AcceptVerbs(HttpVerbs.Get | HttpVerbs.Post)]`, los controladores MVC aceptan peticiones provenientes tanto de llamadas modernas GET como de clientes legados que aún envíen POST con cuerpo JSON.
   - Si la petición llega vía POST, ASP.NET vincula los parámetros del cuerpo JSON (`TIPO_ID`, `MODELO_ID`, `CLIENTE_ID`). Si llega vía GET, vincula los parámetros de la Query String con idéntico nombre.

2. **Preservación Transparente en Next.js BFF (`/api/legacy/[...path]`)**:
   - El proxy en `route.ts` mantiene intactos sus handlers `POST`, `PUT`, `PATCH`, `DELETE`.
   - Cualquier solicitud POST entrante hacia `/api/legacy/Productos/...` es enviada como POST al backend de origen con sus headers y payload sin modificaciones.
   - La caché perimetral solo se activa para peticiones GET validadas en la lista blanca pública.

3. **Normalización Defensiva en Frontend**:
   - Los adaptadores en `frontend/src/services/productService.ts` y `product-detail.ts` admiten tanto las claves legadas en mayúsculas (`PRECIO`, `DESCRIPCION`, `RUTA_IMAGEN`) como las nuevas claves en minúsculas camelCase, permitiendo despliegues graduales sin caída del servicio.

---

## 8. Plan de Implementación Detallado

Las tareas están ordenadas lógicamente y asignadas con responsabilidades explícitas entre los agentes del equipo:

### Fase 1: Backend MVC y Acceso a Datos (`backend-dev`)
- [ ] **BE-01**: Habilitar soporte dual GET/POST en controladores de lectura.
  - Modificar `backend/CapaPresentacionTienda/Controllers/ProductosController.cs` cambiando `[HttpPost]` por `[AcceptVerbs(HttpVerbs.Get | HttpVerbs.Post)]` en métodos de catálogo (`PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`, `PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB`, `PRODUCTO_MODELO_CONSULTA_TIENDA_WEB`, `TIENDA_PRODUCTOS_DESTACADOS_WEB`, `PRODUCTO_PRODUCTO_CONSULTAR_PAGINA_OFERTA_WEB`, `TIENDA_PRODUCTO_BUSCAR_WEB`, `TIENDA_PRODUCTO_COLORES_BUSCAR_WEB_V2`, `TIENDA_PRODUCTO_SIZE_BUSCAR_WEB`).
  - Modificar `backend/CapaPresentacionTienda/Controllers/TiendaController.cs` habilitando verbos duales en `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`.
  - Modificar `backend/CapaPresentacionTienda/Controllers/CarritoController.cs` habilitando verbos duales en `TIENDA_CARRITO_COUNT_TIENDA_WEB`.
  - *Asignado a*: `backend-dev`.
- [ ] **BE-02**: Implementar endpoint compuesto de detalle de producto en backend.
  - Crear la acción `TIENDA_PRODUCTO_DETALLE_COMPUESTO_WEB(string CODIGO, string CLIENTE_ID)` en `ProductosController.cs` con `[AcceptVerbs(HttpVerbs.Get | HttpVerbs.Post)]`.
  - Implementar en `CN_Tienda_Productos` y `CD_Tienda_Productos` la recuperación en un único viaje a base de datos de los datos base del producto, sus variantes de color y la matriz de tallas por color, retornando un JSON estructurado completo sin requerir llamadas subsecuentes a `TIENDA_PRODUCTO_SIZE_BUSCAR_WEB`.
  - *Asignado a*: `backend-dev`.

### Fase 2: BFF, Caching y Normalización (`frontend-dev`)
- [ ] **FE-01**: Implementar `getLegacyJson` y migrar llamadas de catálogo a HTTP GET.
  - En `frontend/src/services/api.ts`, crear la función auxiliar `getLegacyJson<T>(path: string, params?: Record<string, unknown>, options?: RequestInit)`.
  - Migrar `fetchTiposProducto`, `fetchCatalogoColorActivo`, `fetchCatalogoSizeActivo`, `fetchModelosPorTipo`, `fetchCatalogoActivosPorTipo`, `fetchOfertaPaginaProductos` a invocar `getLegacyJson` con parámetros en la query string.
  - *Asignado a*: `frontend-dev`.
- [ ] **FE-02**: Optimizar proxy BFF `/api/legacy/[...path]` con CDN Caching y ETag.
  - En `frontend/app/api/legacy/[...path]/route.ts`, incorporar lista blanca de rutas públicas de lectura.
  - Cuando el método sea GET y la ruta esté en lista blanca: calcular ETag basado en hash SHA-256 del payload, evaluar cabecera `If-None-Match` (retornando 304 si coincide) y adjuntar `Cache-Control: public, s-maxage=120, stale-while-revalidate=300`.
  - *Asignado a*: `frontend-dev`.
- [ ] **FE-03**: Erradicar cascada N+1 en ficha de producto y optimizar `/api/public/product-detail`.
  - En `frontend/src/services/product-detail.ts`, actualizar `getProductDetailData` para utilizar el nuevo endpoint compuesto `catalogoApi.fetchDetalleCompuestoProducto` (con fallback de compatibilidad si el backend no lo tuviera disponible).
  - En `frontend/app/api/public/product-detail/route.ts`, reemplazar `"cache-control": "no-store"` por `"cache-control": "public, s-maxage=120, stale-while-revalidate=300"` y cálculo de ETag para consultas públicas sin sesión.
  - *Asignado a*: `frontend-dev`.
- [ ] **FE-04**: Crear endpoint unificado de bootstrap `/api/account/bootstrap`.
  - Crear `frontend/app/api/account/bootstrap/route.ts` con manejo tolerante a fallos para carrito, favoritos y notificaciones.
  - Implementar lógica para visitantes anónimos (< 30 ms) y autenticados (JWT).
  - Configurar cabeceras de respuesta `Cache-Control: private, no-cache, no-store, must-revalidate`.
  - *Asignado a*: `frontend-dev`.
- [ ] **FE-05**: Unificar inicialización en `SiteHeader` y `AccountMenu`.
  - Crear hook/servicio `useAccountBootstrap` en frontend.
  - Refactorizar `SiteHeader.tsx` y `AccountMenu.tsx` para sincronizar `cartCount`, `favoritesCount` y `unreadNotificationsCount` en una única llamada unificada durante el montaje, erradicando las 4 solicitudes concurrentes independientes.
  - *Asignado a*: `frontend-dev`.
- [ ] **FE-06**: Normalizar DTOs de catálogo y eliminar overfetching.
  - Definir `NormalizedCatalogCardDto` en `frontend/src/types/catalog-card.ts`.
  - Implementar `normalizeCatalogCard` en `frontend/src/services/productService.ts` reduciendo la carga útil a 9 campos esenciales.
  - *Asignado a*: `frontend-dev`.

### Fase 3: Pruebas, Verificación y Documentación (`qa-engineer`)
- [ ] **QA-01**: Pruebas automatizadas de integración y regresión dual GET/POST.
  - Crear `frontend/__tests__/api/legacy-dual-verb.test.ts` validando que los endpoints de catálogo responden idénticamente ante peticiones GET y peticiones POST históricas.
  - Validar emisión de cabecera `Cache-Control: public, s-maxage=120, stale-while-revalidate=300` en GET y `no-store` en POST.
  - Validar código HTTP 304 Not Modified con `If-None-Match`.
  - *Asignado a*: `qa-engineer`.
- [ ] **QA-02**: Pruebas de integración del endpoint compuesto `/api/public/product-detail`.
  - Crear `frontend/__tests__/api/product-detail-composite.test.ts` verificando que la resolución de variantes y tallas no dispara peticiones secundarias individuales.
  - Verificar TTFB ≤ 350 ms en condiciones normales y respuesta 404 controlada para prendas inexistentes.
  - *Asignado a*: `qa-engineer`.
- [ ] **QA-03**: Pruebas de integración y resiliencia de `/api/account/bootstrap`.
  - Crear `frontend/__tests__/api/account-bootstrap.test.ts` cubriendo:
    - Escenario usuario autenticado con sesión válida.
    - Escenario visitante anónimo sin sesión.
    - Escenario de degradación elegante: simulación de caída/timeout del servicio de notificaciones con entrega exitosa de contadores de carrito y favoritos.
  - *Asignado a*: `qa-engineer`.
- [ ] **QA-04**: Auditoría de tamaño de payload y actualización de documentación.
  - Medir la carga útil transferida en un lote de 24 tarjetas de catálogo, verificando que sea ≤ 35 KB.
  - Actualizar el `README.md` y documentación técnica de arquitectura con las nuevas rutas, contratos y directivas de red.
  - *Asignado a*: `qa-engineer`.

---

## 9. Criterios de Aceptación Técnica y Plan de Verificación

### Criterios de Aceptación (DoD)
1. **Soporte GET y Caché CDN**:
   - `GET /api/legacy/Productos/PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB` responde HTTP 200 con cabecera `Cache-Control: public, s-maxage=120, stale-while-revalidate=300` y `ETag`.
   - Una segunda petición enviando `If-None-Match` con el mismo ETag responde con código HTTP 304 Not Modified y cuerpo vacío en ≤ 120 ms.
   - Peticiones POST preexistentes continúan respondiendo HTTP 200 con la estructura de datos habitual.
2. **Endpoint Compuesto de Producto**:
   - `GET /api/public/product-detail?codigo=VEST-001` resuelve en una sola llamada el objeto con `code`, `name`, `currency`, `defaultColorId`, `rating`, `reviewCount` y el arreglo completo de `colors` conteniendo sus tallas y SKUs.
   - La red registra exactamente 1 petición de red (0 llamadas a `TIENDA_PRODUCTO_SIZE_BUSCAR_WEB` por variante).
   - TTFB en frío ≤ 350 ms; TTFB servido por CDN ≤ 50 ms.
3. **Bootstrap Unificado de Sesión**:
   - Durante la carga inicial de `SiteHeader`, se ejecuta exactamente 1 solicitud a `/api/account/bootstrap`.
   - Para visitantes anónimos responde HTTP 200 con `authenticated: false` en ≤ 50 ms.
   - Ante la indisponibilidad forzada del servicio de notificaciones, responde HTTP 200 con `unreadNotificationsCount: 0` sin fallar.
4. **Reducción de Payload JSON**:
   - El tamaño transferido por cada bloque de 24 tarjetas de catálogo no supera los 35 KB (validado mediante compresión gzip/br en red).

### Plan de Verificación Automatizado
- Ejecución de suites Jest en frontend:
  ```bash
  npm test -- frontend/__tests__/api/account-bootstrap.test.ts
  npm test -- frontend/__tests__/api/product-detail-composite.test.ts
  npm test -- frontend/__tests__/api/legacy-dual-verb.test.ts
  ```
- Verificación de compilación y pruebas de regresión en .NET:
  ```powershell
  dotnet build backend/KelorMVC.sln
  ```

---

## 10. Riesgos y Consecuencias

### Consecuencias Positivas
- **Eliminación del encolamiento de sockets**: Reducción drástica de 4 solicitudes dispersas a 1 sola en cabecera y de N+2 solicitudes a 1 en producto.
- **Transición de catálogo instantánea**: La caché en CDN de 120s permitirá que más del 70% de las consultas de catálogo se resuelvan en la red de borde sin tocar el servidor IIS ni la base de datos SQL Server.
- **Ahorro masivo de datos móviles**: Disminución de más del 60% en el ancho de banda transferido gracias a los DTOs normalizados para tarjetas de producto.
- **Despliegue sin corte (Zero Downtime)**: Compatibilidad retroactiva garantizada para cualquier componente o integración que continúe emitiendo peticiones HTTP POST.

### Consecuencias Negativas y Mitigaciones
- **Riesgo**: Discrepancia temporal de inventario (hasta 120 segundos) durante navegación si un producto agota stock repentinamente mientras está en caché de CDN.
  - *Mitigación*: Se adopta la regla de consistencia eventual en navegación. La validación estricta y sincrónica de stock e importe exacto se ejecuta de forma obligatoria en tiempo real al agregar al carrito y al procesar el checkout.
- **Riesgo**: Complejidad en la invalidación de CDN ante modificaciones urgentes de precios desde el panel administrativo.
  - *Mitigación*: El TTL de 120 segundos es suficientemente corto para expirar de forma natural en 2 minutos. Si el negocio requiere purga instantánea en el futuro, se implementará un webhook de invalidación de Cloudflare API gobernado por eventos en el administrador.

---

ADR listo para aprobación del dueño.

---
Proyecto: [[KOC]]
