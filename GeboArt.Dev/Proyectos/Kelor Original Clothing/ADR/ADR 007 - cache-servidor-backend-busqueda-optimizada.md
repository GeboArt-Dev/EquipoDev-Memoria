---
tags: [kelor, adr]
origen: "docs/adr/007-cache-servidor-backend-busqueda-optimizada.md"
tipo: adr
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# ADR 007: Arquitectura de Caché en Servidor Backend ASP.NET, Invalidación Centralizada y Optimización de Búsqueda Frontend (Lazy Fetching y Deduplicación)

- **Estado**: Aceptado
- **Fecha**: 2026-10-21
- **Autor**: Arquitecto de Software
- **Feature**: `cache-servidor-backend-busqueda-optimizada`
- **Especificación Funcional**: [`docs/specs/cache-servidor-backend-busqueda-optimizada.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/cache-servidor-backend-busqueda-optimizada.md)
- **Design System Base**: [`design-system/kelor/MASTER.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/design-system/kelor/MASTER.md)

---

## Diagnóstico y Calibración Epistémica

La erradicación de los cuellos de botella de latencia y saturación de conexiones en el catálogo y buscador de `kelororiginalclothing.com` requiere eliminar las aperturas redundantes de conexiones `SqlConnection` a SQL Server en el backend ASP.NET mediante un helper de caché en memoria de proceso (`TiendaCacheHelper`) e invalidación centralizada, complementado con la erradicación del 100% de las peticiones ansiosas en frío en Next.js mediante carga diferida (*lazy fetching*) y deduplicación de promesas en vuelo.

- `[Seguro]` En el backend ASP.NET MVC (`CapaPresentacionTienda`), los métodos `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`, `TIENDA_PRODUCTO_RECIENTES_WEB`, `PRODUCTO_MODELO_CONSULTA_TIENDA_WEB` en [`ProductosController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/ProductosController.cs) y `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` en [`TiendaController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/TiendaController.cs) instancian capas de negocio (`CN_*`) y abren conexiones directas a SQL Server en cada solicitud HTTP entrante, sin mecanismo de retención en memoria como el que opera en `CapaPresentacionAdmin/Filters/CacheHelper.cs`.
- `[Seguro]` En el frontend (`frontend/src/hooks/useSearchSuggestions.ts`, líneas 21-23), la condición de guardia `isQueryTooShort = trimmedQuery.length > 0 && trimmedQuery.length < MIN_QUERY_LENGTH` evalúa a `false` cuando `trimmedQuery === ""`, ocasionando que el efecto de montaje ejecute de inmediato `fetchSearchSuggestions("", locale, 8)`.
- `[Seguro]` En [`frontend/components/SiteHeader.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/components/SiteHeader.tsx) (líneas 770-771), la barra de navegación instancia simultáneamente `useSearchSuggestions(searchValue, locale)` para la vista de escritorio y `useSearchSuggestions(mobileSearchValue, locale)` para la vista móvil, despachando dos peticiones HTTP concurrentes idénticas a `/api/public/search?locale=es&q=&limit=8` al cargar la página sin interacción del usuario.
- `[Seguro]` En [`frontend/src/services/search.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/services/search.ts), la función `fetchSearchSuggestions` no implementa deduplicación de promesas en vuelo ni caché efímera en memoria de cliente, enviando a la red solicitudes repetidas ante ráfagas concurrentes.
- `[Probable]` La implementación de `TiendaCacheHelper` con doble comprobación y bloqueo hilo-seguro (`lock (Padlock)`) sobre `HttpRuntime.Cache` reducirá el tiempo de respuesta del backend para consultas de catálogo y tendencias de > 150-300 ms a < 5 ms en Cache HIT, suprimiendo las aperturas repetitivas al pool de conexiones de base de datos.
- `[Probable]` Implementar carga diferida (*lazy fetching*) condicionada a la apertura o interacción (`enabled: searchOpen` / `enabled: mobileSearchOpen`) y deduplicación en `search.ts` reducirá a exactamente 0 las solicitudes de búsqueda en frío durante la carga inicial del sitio y eliminará peticiones redundantes paralelas entre el menú móvil y escritorio.
- `[Probable]` Dotar al endpoint BFF `/api/public/search` de caché en memoria de Node para `q=""` con cabeceras `Cache-Control: public, max-age=60, s-maxage=120, stale-while-revalidate=120` y erradicar el bucle N+1 de escaneo de modelos reducirá la latencia de sugerencias iniciales de > 800 ms a < 50 ms.
- `[Especulando]` La reducción drástica de sockets HTTP abiertos y el alivio del CPU en el servidor IIS incrementarán en más de un 40% la capacidad de usuarios concurrentes en momentos de campañas comerciales y ofertas especiales.

---

## 1. Contexto y Requerimientos

La especificación técnica aprobada en [`docs/specs/cache-servidor-backend-busqueda-optimizada.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/docs/specs/cache-servidor-backend-busqueda-optimizada.md) establece los requerimientos para resolver la saturación de conexiones en base de datos y la lentitud del buscador compuesto.

### Historias de Usuario Cubiertas:

1. **HU-01: Caché en Servidor Backend para Catálogos, Tipos, Modelos y Recientes (Must)**:
   - Almacenar en la memoria del servidor de la tienda los catálogos de tipos de productos, modelos agrupados por tipo, productos recientes para clientes anónimos y listados activos paginados de catálogo.
   - Responder en < 5 ms en Cache HIT sin abrir conexiones `SqlConnection`.

2. **HU-02: Invalidación Centralizada y Administración de Caché en Backend (Must)**:
   - Proveer métodos de purga granular (`InvalidarCatalogo`, `InvalidarRecientes`, `InvalidarTodo`).
   - Exponer un endpoint protegido `POST /Tienda/CACHE_PURGAR_WEB` que permita purgar bajo demanda ante mutaciones comerciales en el panel administrativo o intervenciones operativas.

3. **HU-03: Carga Diferida (Lazy Fetching) y Deduplicación en el Buscador Frontend (Must)**:
   - Condicionar la búsqueda a la interacción explícita del usuario (clic, foco o apertura del modal) cuando la consulta está vacía.
   - Suprimir el 100% de las peticiones automáticas en frío al montar el layout de la tienda.
   - Unificar peticiones simultáneas idénticas (móvil y escritorio) mediante deduplicación de promesas en vuelo (*inflight promise deduplication*) y caché en memoria de 30 segundos en `search.ts`.

4. **HU-04: Optimización del Servicio Compuesto de Búsqueda en el Servidor Web (Should)**:
   - Proporcionar respuesta inmediata para `q=""` utilizando datos cacheados en memoria de Node en el BFF Next.js.
   - Adjuntar cabeceras `Cache-Control: public, max-age=60, s-maxage=120, stale-while-revalidate=120`.
   - Erradicar el escaneo disperso N+1 de modelos por tipo restringiendo las consultas a tipos con coincidencia léxica directa.

---

## 2. Decisión Arquitectónica

Se adopta una solución integral de dos capas (Backend ASP.NET .NET Framework 4.7.2 y Frontend Next.js BFF):

```mermaid
flowchart TD
    subgraph Client_Browser [Navegador del Cliente]
        A[Montaje de Layout / SiteHeader] --> B{¿Usuario interactuó o foco abierto?}
        B -->|No: searchOpen=false & q=""| C[Carga Diferida: 0 peticiones HTTP a la red]
        B -->|Sí: Foco / Clic o q >= 2 carácteres| D[useSearchSuggestions]
        D --> E[fetchSearchSuggestions en search.ts]
        E --> F{¿Promesa en vuelo o caché <= 30s?}
        F -->|Hit / En vuelo| G[Reutilizar Promesa / Retorno Inmediato de Caché]
        F -->|Miss| H[HTTP GET /api/public/search]
    end

    subgraph NextJS_BFF [Frontend BFF Next.js Route Handler]
        H --> I[/api/public/search/route.ts]
        I --> J{¿q vacía q=""?}
        J -->|Sí: q=""| K{¿emptyQueryCache <= 60s?}
        K -->|Hit| L[Retorno Inmediato < 50ms + Headers Cache-Control]
        K -->|Miss| M[Resolver Categorías + Tendencias]
        J -->|No: q >= 2| N[Búsqueda Directa Código + Escaneo Acotado de Modelos]
        M --> O[Llamada HTTP a Backend ASP.NET]
        N --> O
    end

    subgraph Backend_ASPNET [Backend ASP.NET MVC CapaPresentacionTienda]
        O --> P[ProductosController / TiendaController]
        P --> Q[TiendaCacheHelper.GetOrAdd con Padlock]
        Q --> R{¿Clave en HttpRuntime.Cache?}
        R -->|Cache HIT| S[Retornar Datos en Memoria < 5ms / 0 SqlConnections]
        R -->|Cache MISS| T[Ejecutar Consulta CN_* a SQL Server]
        T --> U[Almacenar en HttpRuntime.Cache con TTL Configurado]
        U --> S

        V[POST /Tienda/CACHE_PURGAR_WEB] --> W{¿Token Válido?}
        W -->|No| X[Retornar HTTP 401 No Autorizado]
        W -->|Sí| Y[TiendaCacheHelper.InvalidarCatalogo / Recientes / Todo]
        Y --> Z[Entradas Purgadas en < 50ms]
    end
```

### 2.1 Componentes Afectados y Archivos a Modificar / Crear

| Módulo / Capa | Archivo | Acción | Descripción |
|---|---|---|---|
| Backend Helper | [`backend/CapaPresentacionTienda/Helpers/TiendaCacheHelper.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Helpers/TiendaCacheHelper.cs) | Crear | Helper de caché hilo-seguro con doble comprobación (`lock (Padlock)`), métodos genéricos `GetOrAdd<T>`, claves canónicas, registro de llaves activas y métodos de invalidación granular. |
| Backend Proyecto | [`backend/CapaPresentacionTienda/CapaPresentacionTienda.csproj`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/CapaPresentacionTienda.csproj) | Modificar | Incluir compilación de `Helpers\TiendaCacheHelper.cs`. |
| Backend Controladores | [`backend/CapaPresentacionTienda/Controllers/ProductosController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/ProductosController.cs) | Modificar | Integrar `TiendaCacheHelper` en `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`, `TIENDA_PRODUCTO_RECIENTES_WEB` (clientes anónimos) y `PRODUCTO_MODELO_CONSULTA_TIENDA_WEB`. |
| Backend Controladores | [`backend/CapaPresentacionTienda/Controllers/TiendaController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/TiendaController.cs) | Modificar | Integrar `TiendaCacheHelper` en `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` para paginado anónimo e implementar acción `CACHE_PURGAR_WEB`. |
| Backend Configuración | [`backend/CapaPresentacionTienda/Web.config`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Web.config) y `Web.Staging.config` | Modificar | Agregar clave de configuración `CACHE_PURGE_TOKEN`. |
| Frontend Hooks | [`frontend/src/hooks/useSearchSuggestions.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/hooks/useSearchSuggestions.ts) | Modificar | Agregar opción `enabled` para soporte de carga diferida (*lazy fetching*). Suprimir peticiones cuando `query === ""` y `!enabled`. |
| Frontend Componentes | [`frontend/components/SiteHeader.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/components/SiteHeader.tsx) | Modificar | Conectar `enabled: searchOpen` para escritorio y `enabled: mobileSearchOpen` para móvil al invocar `useSearchSuggestions`. |
| Frontend Servicios | [`frontend/src/services/search.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/services/search.ts) | Modificar | Implementar deduplicación de promesas en vuelo (`inflightSearchPromises`) y caché en memoria con TTL de 30 segundos. Exportar `clearSearchCache()`. |
| Frontend API BFF | [`frontend/app/api/public/search/route.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/app/api/public/search/route.ts) | Modificar | Incorporar caché en memoria para `q=""`, cabecera `Cache-Control` optimizada y acotación estricta de escaneo de modelos evitando N+1. |
| Tests Backend | `backend/tests/KelorMVC.Tests/Services/TiendaCacheHelperTests.cs` | Crear | Tests unitarios de concurrencia, `GetOrAdd`, expiración e invalidación de claves. |
| Tests Frontend Hooks | `frontend/__tests__/hooks/useSearchSuggestionsLazy.test.tsx` | Crear | Pruebas unitarias de carga diferida, verificación de 0 peticiones en frío y activación con `enabled`. |
| Tests Frontend Servicios | `frontend/__tests__/services/search-deduplication.test.ts` | Crear | Pruebas unitarias de deduplicación de promesas en vuelo y caché de 30s en `search.ts`. |
| Tests Frontend API | `frontend/__tests__/api/search-composite-cache.test.ts` | Crear | Pruebas de integración del endpoint BFF con cabeceras `Cache-Control` y caché de consulta vacía. |
| Documentación | [`README.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/README.md) | Modificar | Documentación de arquitectura de caché, claves canónicas, variables de entorno y guías operativas. |

---

## 3. Alternativas Descartadas

### Alternativa Descartada 1: Despliegue de un clúster distribuido de Redis o Memcached
- **Justificación de Descarte**: La infraestructura actual de producción del backend opera sobre IIS compartido en Windows Server con una única instancia activa para el backend de tienda. Introducir un servicio externo de Redis o Memcached añade sobrecostos de hosting, complejidad de red, dependencias de clientes adicionales (StackExchange.Redis) y puntos de falla externos innecesarios. `HttpRuntime.Cache` reside en la memoria del proceso worker (`w3wp.exe`), ofreciendo accesos con latencia en submilisegundos (0.01 ms) sin serialización/deserialización de red. Si a futuro se escala horizontalmente a múltiples servidores web, la interfaz de `TiendaCacheHelper` facilitará sustituir el proveedor interno por una implementación distribuida.

### Alternativa Descartada 2: Desactivar por completo las sugerencias de tendencias en frío y exigir siempre ≥ 3 caracteres
- **Justificación de Descarte**: Eliminar las tendencias iniciales priva al comprador de descubrimiento comercial rápido (prendas populares, novedades) cuando abre el buscador en blanco. La carga diferida (*lazy fetching*) resuelve con precisión el problema: no se ejecuta ninguna petición al cargar la página, y sólo se recuperan las tendencias cuando el usuario hace clic o foco en la barra de búsqueda.

### Alternativa Descartada 3: Almacenar los catálogos completos en el `localStorage` o `IndexedDB` del navegador del cliente
- **Justificación de Descarte**: El almacenamiento local persistente en el navegador del usuario carece de mecanismos inmediatos de invalidación cuando el comercio actualiza precios o desactiva productos. El cliente continuaría visualizando prendas obsoletas o precios desfasados hasta que borre manualmente sus cookies/almacenamiento. La combinación elegida (BFF con caché corta en memoria de Node + backend con caché en memoria e invalidación por webhook/endpoint) garantiza frescura comercial absoluta con tiempos de respuesta equivalentes a local (< 50 ms).

---

## 4. Contratos de API, DTOs y Esquemas

### 4.1 Contrato del Helper de Caché Backend (`TiendaCacheHelper`)

```csharp
namespace CapaPresentacionTienda.Helpers
{
    public static class TiendaCacheHelper
    {
        // Claves Canónicas
        public const string KEY_TIPOS_PRODUCTO_ACTIVOS = "TIENDA_TIPOS_PRODUCTO_ACTIVOS";
        public const string KEY_PRODUCTOS_RECIENTES_ANON = "TIENDA_PRODUCTOS_RECIENTES_ANON";
        public const string KEY_PRODUCTO_MODELOS_TIPO_PREFIX = "TIENDA_PRODUCTO_MODELOS_TIPO_";
        public const string KEY_CATALOGO_PAGINA_PREFIX = "TIENDA_CATALOGO_PAGINA_";

        // Métodos de Recuperación con Doble Comprobación
        public static T GetOrAdd<T>(string key, Func<T> factory, TimeSpan duration);

        // Métodos de Purga e Invalidación Granular
        public static void InvalidarCatalogo();
        public static void InvalidarRecientes();
        public static void InvalidarTodo();
        public static bool Remove(string key);
    }
}
```

#### Reglas de Claves Canónicas y TTLs Backend:
- `TIENDA_TIPOS_PRODUCTO_ACTIVOS`: TTL **30 minutos**. Almacena `List<Producto_Tipo>`.
- `TIENDA_PRODUCTOS_RECIENTES_ANON`: TTL **15 minutos**. Almacena `List<Tienda_Productos>` cuando `CLIENTE_ID` es vacío o `"0"`.
- `TIENDA_PRODUCTO_MODELOS_TIPO_{tipoId}`: TTL **20 minutos**. Almacena `List<Producto_Modelo>` filtrado por `tipoId`.
- `TIENDA_CATALOGO_PAGINA_{tipoId}_{colorId}_{pagina}_{registros}`: TTL **15 minutos**. Almacena `List<Tienda_Productos>` paginados para usuarios anónimos.

---

### 4.2 Contrato del Endpoint de Purga Backend

- **Método**: `POST`
- **Ruta**: `/Tienda/CACHE_PURGAR_WEB`
- **Autenticación**: Token secreto en cabecera `X-Cache-Purge-Token` o parámetro de formulario/query `token`.
- **Parámetros de Entrada**:
  - `token` (string, requerido): Clave secreta que coincide con `ConfigurationManager.AppSettings["CACHE_PURGE_TOKEN"]`.
  - `clave` (string, opcional): Ámbito de purga: `"catalogo"` | `"recientes"` | `"todo"` (por defecto `"todo"`).

#### Respuestas HTTP:
- **200 OK (Purga Exitosa)**:
```json
{
  "success": true,
  "clave": "catalogo",
  "mensaje": "Caché de catálogo invalidada exitosamente",
  "timestamp": "2026-10-21T17:35:00.000Z"
}
```
- **401 Unauthorized (Token Inválido o Faltante)**:
```json
{
  "success": false,
  "mensaje": "Token de purga de caché inválido o no suministrado"
}
```
- **500 Internal Server Error**:
```json
{
  "success": false,
  "mensaje": "Error interno durante la purga de caché: [detalle]"
}
```

---

### 4.3 Contrato de Hook Frontend `useSearchSuggestions`

```typescript
// frontend/src/hooks/useSearchSuggestions.ts

export interface UseSearchSuggestionsOptions {
  /**
   * Permite diferir la ejecución de peticiones hacia la red.
   * Si está en false y la consulta está vacía, no se despachan llamadas.
   * Si la consulta tiene 2 o más carácteres, se activa automáticamente.
   * @default true
   */
  enabled?: boolean;
  limit?: number;
}

export function useSearchSuggestions(
  query: string,
  locale: Locale,
  options?: UseSearchSuggestionsOptions
): {
  suggestions: SearchResponse;
  loading: boolean;
  error: boolean;
  retry: () => void;
};
```

**Comportamiento Contractual**:
1. Si `query.trim().length === 0`:
   - Si `options?.enabled === false`: `loading = false`, `error = false`, no se emite ninguna petición de red (`fetchSearchSuggestions` no se ejecuta).
   - Si `options?.enabled === true`: se dispara `fetchSearchSuggestions("", locale, limit)` para obtener tendencias iniciales por única vez.
2. Si `0 < query.trim().length < 2`:
   - `loading = false`, `error = false`, no se despacha ninguna petición (longitud inferior al mínimo requerido).
3. Si `query.trim().length >= 2`:
   - Tras el período de debounce (250 ms), se dispara la búsqueda guiada por texto hacia el servidor.

---

### 4.4 Contrato de Servicio Frontend `search.ts`

```typescript
// frontend/src/services/search.ts

export async function fetchSearchSuggestions(
  query: string,
  locale: Locale,
  limit?: number,
  signal?: AbortSignal
): Promise<SearchResponse | null>;

/**
 * Limpia la caché en memoria y resetea las promesas en vuelo (útil para pruebas e invalidación).
 */
export function clearSearchCache(): void;
```

**Garantías Contractuales de `fetchSearchSuggestions`**:
- Clave de identificación: `${locale}:${query.trim().toLowerCase()}:${limit}`.
- Si existe una entrada en memoria cuya antigüedad sea < 30,000 ms (30 segundos), retorna inmediatamente la respuesta almacenada sin llamada de red.
- Si existe una promesa HTTP en tránsito para la misma clave (`inflightSearchPromises`), retorna la referencia a esa promesa compartida evitando llamadas concurrentes duplicadas.
- Si la petición falla o es abortada con `AbortSignal`, la promesa no contamina la caché de aciertos.

---

### 4.5 Contrato Optimizado del Route Handler BFF `/api/public/search`

- **Método**: `GET`
- **Ruta**: `/api/public/search`
- **Query Parameters**:
  - `locale`: `"es" | "en"` (default: `"es"`).
  - `q`: string (consulta de búsqueda; puede ser vacía `""`).
  - `limit`: number (mínimo 4, máximo 12, default: 8).
- **Cabeceras de Respuesta HTTP**:
  - `Cache-Control`:
    - Para `q === ""`: `public, max-age=60, s-maxage=120, stale-while-revalidate=120`
    - Para `q !== ""`: `public, max-age=30, s-maxage=60, stale-while-revalidate=60`

#### Esquema de Respuesta JSON:
```json
{
  "query": "",
  "products": [],
  "categories": [
    {
      "id": "category-1",
      "label": "Camisas",
      "href": "/es/catalogo?categoria=camisas",
      "kind": "category"
    }
  ],
  "trending": [
    {
      "id": "trending-KL-001",
      "label": "Camisa Oxford Blanca",
      "hint": "KL-001",
      "href": "/es/producto/KL-001",
      "kind": "trending"
    }
  ]
}
```

---

## 5. Seguridad

1. **Protección del Endpoint de Purga**:
   - `CACHE_PURGAR_WEB` se encuentra blindado contra invocaciones no autorizadas. Requiere validación estricta contra `ConfigurationManager.AppSettings["CACHE_PURGE_TOKEN"]`.
   - Comparación en tiempo constante para evitar ataques de temporización (*timing attacks*) sobre el token secreto.
   - Si la variable de configuración `CACHE_PURGE_TOKEN` no está configurada, el endpoint deniega el acceso por defecto con código HTTP 403 Forbidden.
2. **Validación Defensiva de Parámetros**:
   - Sanitización de strings en backend mediante funciones existentes `NormalizarTextoEntrada` para prevenir inyecciones o parámetros malformados.
   - Acotación estricta de parámetros numéricos (`clampLimit`) en BFF y parsing seguro en backend (`NormalizarEnteroPositivoComoTexto`).
3. **Aislamiento Estricto de Datos Públicos vs. Autenticados**:
   - La caché de catálogo y productos recientes únicamente aplica cuando el identificador de cliente es anónimo (`CLIENTE_ID` vacío o `"0"`).
   - Cualquier petición con `CLIENTE_ID` correspondiente a un usuario autenticado específico elude la caché compartida de recientes, previniendo fuga de datos de historial o promociones personalizadas entre clientes.
4. **Gestión de Secretos**:
   - El secreto `CACHE_PURGE_TOKEN` reside exclusivamente en `Web.config` y archivos de configuración protegidos de IIS, sin exposición en el repositorio público ni filtración en respuestas JSON hacia el navegador.

---

## 6. Plan de Implementación Ordenado

### Tareas Asignadas a `backend-dev` (Backend y Configuración IIS)

- **[BE-01] Implementación del Helper Central de Caché `TiendaCacheHelper`**:
  - Crear [`backend/CapaPresentacionTienda/Helpers/TiendaCacheHelper.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Helpers/TiendaCacheHelper.cs).
  - Implementar método genérico `GetOrAdd<T>(string key, Func<T> factory, TimeSpan duration)` con doble comprobación sobre `HttpRuntime.Cache` y bloqueo hilo-seguro `lock (Padlock)`.
  - Implementar métodos de invalidación: `InvalidarCatalogo()`, `InvalidarRecientes()`, `InvalidarTodo()`, y `Remove(string key)`.
  - Proveer fallback tolerante para entornos de ejecución donde `HttpRuntime.Cache` pueda no estar inicializado.

- **[BE-02] Registro en Proyecto y Caché en Controladores de Productos y Catálogo**:
  - Registrar `Helpers\TiendaCacheHelper.cs` en [`backend/CapaPresentacionTienda/CapaPresentacionTienda.csproj`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/CapaPresentacionTienda.csproj).
  - Modificar `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB` en [`ProductosController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/ProductosController.cs) usando clave `TIENDA_TIPOS_PRODUCTO_ACTIVOS` (TTL: 30 min).
  - Modificar `TIENDA_PRODUCTO_RECIENTES_WEB` en `ProductosController.cs` usando clave `TIENDA_PRODUCTOS_RECIENTES_ANON` (TTL: 15 min) para solicitudes anónimas.
  - Modificar `PRODUCTO_MODELO_CONSULTA_TIENDA_WEB` en `ProductosController.cs` usando clave compuesta por tipo `TIENDA_PRODUCTO_MODELOS_TIPO_{tipoId}` (TTL: 20 min).
  - Modificar `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` en [`TiendaController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/TiendaController.cs) integrando caché para particiones anónimas (TTL: 15 min).

- **[BE-03] Endpoint Protegido de Invalidación Bajo Demanda**:
  - Implementar acción `[HttpPost] CACHE_PURGAR_WEB(string token, string clave)` en [`TiendaController.cs`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Controllers/TiendaController.cs).
  - Validar token contra `AppSettings["CACHE_PURGE_TOKEN"]` y despachar purga según el parámetro `clave` (`catalogo`, `recientes`, `todo`).
  - Responder códigos HTTP estándar (200 OK con JSON descriptivo, 401 Unauthorized ante token inválido).

- **[BE-04] Configuración de Variables de Entorno en `Web.config`**:
  - Añadir `<add key="CACHE_PURGE_TOKEN" value="..." />` en [`backend/CapaPresentacionTienda/Web.config`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/backend/CapaPresentacionTienda/Web.config) y `Web.Staging.config`.

---

### Tareas Asignadas a `frontend-dev` (Frontend Next.js y Componentes)

- **[FE-01] Carga Diferida (*Lazy Fetching*) en `useSearchSuggestions`**:
  - Modificar [`frontend/src/hooks/useSearchSuggestions.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/hooks/useSearchSuggestions.ts) para recibir `options?: UseSearchSuggestionsOptions`.
  - Evaluar `shouldFetch = isEnabled && (!isQueryEmpty || isEnabled)`.
  - Si `trimmedQuery === ""` y `!isEnabled`, omitir el despacho de peticiones y retornar sugerencias inactivas sin estado de carga.

- **[FE-02] Vinculación de Activación en `SiteHeader.tsx`**:
  - Modificar [`frontend/components/SiteHeader.tsx`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/components/SiteHeader.tsx) pasando `{ enabled: searchOpen }` en la instancia `desktopSearch` y `{ enabled: mobileSearchOpen }` en la instancia `mobileSearch`.
  - Validar que al montar el componente en frío el contador de solicitudes a `/api/public/search` sea exactamente 0.

- **[FE-03] Deduplicación de Promesas en Vuelo y Caché en `search.ts`**:
  - Modificar [`frontend/src/services/search.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/src/services/search.ts).
  - Incorporar mapa `inflightSearchPromises` y `searchCache` con TTL de 30 segundos indexado por `${locale}:${query}:${limit}`.
  - Implementar y exportar `clearSearchCache()`.

- **[FE-04] Optimización de Consulta Vacía y Erradicación de N+1 en BFF**:
  - Modificar [`frontend/app/api/public/search/route.ts`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/frontend/app/api/public/search/route.ts).
  - Incorporar caché en memoria de Node con TTL de 60 segundos para la respuesta consolidada de `q=""`.
  - Emitir cabecera `Cache-Control: public, max-age=60, s-maxage=120, stale-while-revalidate=120` para consultas vacías.
  - Acotar el conjunto de tipos a escanear eliminando escaneos masivos en bucle N+1 cuando no hay coincidencias directas.

---

### Tareas Asignadas a `qa-engineer` (Pruebas Automatizadas y Documentación)

- **[QA-01] Pruebas Unitarias de Backend en MSTest**:
  - Crear `backend/tests/KelorMVC.Tests/Services/TiendaCacheHelperTests.cs`.
  - Validar: retención en memoria con `GetOrAdd`, verificación de concurrencia y bloqueo hilo-seguro, expiración de TTL e invalidación selectiva con `InvalidarCatalogo()` e `InvalidarRecientes()`.

- **[QA-02] Pruebas Unitarias de Frontend en Jest**:
  - Crear `frontend/__tests__/hooks/useSearchSuggestionsLazy.test.tsx` verificando:
    1. Montaje en frío con `query = ""` y `enabled = false` produce 0 llamadas HTTP.
    2. Cambio de `enabled = true` con `query = ""` dispara exactamente 1 llamada para tendencias.
    3. Escritura con `query` de 1 carácter no dispara llamadas.
    4. Escritura con `query` de ≥ 2 carácteres dispara llamada tras debounce.
  - Crear `frontend/__tests__/services/search-deduplication.test.ts` verificando:
    1. Llamadas concurrentes idénticas comparten la misma promesa HTTP en vuelo (1 sola petición a la red).
    2. Llamada subsecuente dentro de los 30 segundos responde desde la caché en memoria.
    3. Limpieza de caché con `clearSearchCache()`.

- **[QA-03] Pruebas de Integración BFF y Documentación**:
  - Crear `frontend/__tests__/api/search-composite-cache.test.ts` verificando cabeceras `Cache-Control` y respuesta ultra-rápida en `q=""`.
  - Actualizar [`README.md`](file:///d:/GeboArt.Dev/kelororiginalclothing.com/README.md) documentando la arquitectura de caché, claves canónicas, token de purga y nuevos tests agregados.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas:
- **Alivio Total del Servidor de Base de Datos**: Reducción de más del 90% en la apertura de conexiones `SqlConnection` para las rutas más transitadas de la tienda (catálogos, categorías, recientes).
- **Latencia Prácticamente Nula**: Respuestas de backend en menos de 5 ms para solicitudes cacheadas y menos de 50 ms en el endpoint de sugerencias del BFF.
- **Eficiencia en Red de Clientes Móviles**: Erradicación del 100% de las peticiones fantasmas de búsqueda en frío al navegar o refrescar páginas.
- **Protección contra Stampedes y Ráfagas**: Bloqueo sincronizado en servidor y deduplicación en cliente garantizan estabilidad ante picos de tráfico concurrente.

### Consecuencias Negativas y Compensaciones Técnicas:
- **Consumo de Memoria en Proceso IIS**: `HttpRuntime.Cache` almacena objetos en la memoria RAM del pool de aplicaciones. *Mitigación*: Los catálogos de tipos y modelos ocupan menos de 10 MB de RAM en total; las claves de paginado tienen TTL estricto de 15 minutos y se purgan automáticamente si el servidor experimenta presión de memoria del sistema operativo.
- **Desfase Temporal Eventual si se Edita Base de Datos Directamente**: Si un operador modifica registros en SQL Server mediante consultas directas manuales por fuera del panel de administración, los cambios tardarán hasta 15-30 minutos en verse reflejados de forma natural. *Mitigación*: Se provee el endpoint `/Tienda/CACHE_PURGAR_WEB` para purga instantánea forzada bajo demanda.

---
Proyecto: [[KOC]]
