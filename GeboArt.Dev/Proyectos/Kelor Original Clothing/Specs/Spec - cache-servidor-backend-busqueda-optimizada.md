---
tags: [kelor, spec]
origen: "docs/specs/cache-servidor-backend-busqueda-optimizada.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Arquitectura de Caché en Servidor Backend y Optimización de Búsqueda en Frontend

## Diagnóstico y Calibración Epistémica
- `[Seguro]` Las consultas de catálogos, tipos (`PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`), modelos (`PRODUCTO_MODELO_CONSULTA_TIENDA_WEB`), productos recientes (`TIENDA_PRODUCTO_RECIENTES_WEB`) y productos activos (`TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`) en `CapaPresentacionTienda` abren conexiones directas `SqlConnection` a SQL Server en cada solicitud entrante, careciendo de un mecanismo de caché en memoria como el implementado en `CapaPresentacionAdmin/Filters/CacheHelper.cs`.
- `[Seguro]` En `frontend/src/hooks/useSearchSuggestions.ts`, la condición `isQueryTooShort = trimmedQuery.length > 0 && trimmedQuery.length < MIN_QUERY_LENGTH` evalúa a `false` cuando `trimmedQuery === ""`, lo que provoca que el hook dispare automáticamente una petición HTTP a `/api/public/search` al montar la barra de navegación en frío.
- `[Seguro]` La coexistencia simultánea de los componentes de navegación móvil y desktop en el árbol de componentes del layout provoca que se envíen peticiones duplicadas idénticas a `/api/public/search?locale=es&q=&limit=8` al cargar la página sin interacción del usuario.
- `[Seguro]` La función `fetchSearchSuggestions` en `frontend/src/services/search.ts` no cuenta con deduplicación de promesas en vuelo, despachando múltiples solicitudes de red paralelas ante ráfagas concurrentes.
- `[Probable]` La latencia y saturación observadas en `/api/public/search` se deben a la combinación de peticiones ansiosas en frío desde el cliente, dispersión N+1 de consultas a modelos por tipo en la ruta de búsqueda, y la ausencia de caché en memoria en los endpoints del backend ASP.NET.
- `[Probable]` Implementar caché en memoria en `CapaPresentacionTienda` reducirá el tiempo de respuesta del backend para catálogos y recientes de más de 300 ms a menos de 5 ms en Cache HIT, descongestionando el pool de conexiones de base de datos.
- `[Especulando]` Más del 60% de los usuarios que interactúan con el buscador abandonan la búsqueda antes de obtener resultados debido a la demora acumulada en ráfagas de tipeo y peticiones en frío.

---

## 1. Objetivo
Erradicar la latencia en las consultas de catálogo y en el servicio de sugerencias de búsqueda (`/api/public/search`) de kelororiginalclothing.com, implementando almacenamiento en caché en memoria con invalidación centralizada en el backend ASP.NET y suprimiendo las peticiones redundantes mediante carga diferida y deduplicación en el cliente Next.js, en beneficio de los compradores que navegan el catálogo y buscan prendas.

---

## 2. Historias de Usuario

### HU-01: Caché en Servidor Backend para Catálogos, Tipos, Modelos y Recientes (Must)
**Como** comprador de la tienda web,  
**quiero** que los listados de categorías, modelos y productos recientes respondan de manera inmediata desde la memoria del servidor backend,  
**para** explorar la oferta de ropa sin esperar consultas repetitivas a la base de datos en cada navegación.

### HU-02: Invalidación Centralizada y Administración de Caché en Backend (Must)
**Como** administrador del catálogo comercial,  
**quiero** que el servidor de la tienda purgue o refresque de inmediato las claves de caché correspondientes ante cualquier mutación de productos, categorías o stock,  
**para** garantizar que los compradores visualicen información actualizada y precios correctos sin desfase temporal.

### HU-03: Carga Diferida (Lazy Fetching) y Deduplicación en el Buscador Frontend (Must)
**Como** usuario que ingresa a la tienda desde móvil o escritorio,  
**quiero** que el buscador solo realice solicitudes de red cuando decida interactuar con él y no duplique peticiones concurrentes idénticas,  
**para** no degradar la velocidad de carga inicial de la página ni consumir datos móviles innecesarios.

### HU-04: Optimización del Servicio Compuesto de Búsqueda en el Servidor Web (Should)
**Como** usuario que escribe una consulta en el buscador,  
**quiero** recibir sugerencias de productos y categorías consolidadas sin demoras por consultas dispersas en bucle,  
**para** encontrar prendas de forma ágil mientras escribo.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Caché en Servidor Backend para Catálogos, Tipos, Modelos y Recientes
```gherkin
Escenario: Primera consulta de tipos de productos activos (Cache MISS)
  Dado que la caché en memoria del backend no contiene la clave de tipos de productos activos
  Cuando un cliente solicita los tipos de productos mediante "PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB"
  Entonces el backend consulta la base de datos SQL Server
  Y almacena el resultado en la memoria del servidor con un tiempo de expiración configurable entre 15 y 30 minutos
  Y devuelve la lista de tipos de productos con código HTTP 200.

Escenario: Consultas subsecuentes de tipos de productos activos (Cache HIT)
  Dado que los tipos de productos activos residen previamente en la memoria del backend
  Cuando se recibe una solicitud para "PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB"
  Entonces el backend responde directamente desde la memoria en un tiempo menor a 5 ms
  Y no abre ninguna conexión "SqlConnection" ni ejecuta comandos en SQL Server.

Escenario: Consulta de modelos de producto agrupados por tipo con clave compuesta
  Dado que se solicitan los modelos asociados a un tipo de producto específico "tipoId = 3"
  Cuando la solicitud para "PRODUCTO_MODELO_CONSULTA_TIENDA_WEB" es procesada
  Entonces el backend resuelve el registro utilizando una clave compuesta que incluye el "tipoId"
  Y si la clave existe en memoria, devuelve la lista de modelos en menos de 5 ms sin consultar la base de datos.

Escenario: Consulta de productos recientes para clientes anónimos
  Dado que un visitante anónimo consulta "TIENDA_PRODUCTO_RECIENTES_WEB" con identificador de cliente por defecto ("0" o vacío)
  Cuando la clave de productos recientes existe en la memoria del servidor
  Entonces el backend entrega el listado en menos de 5 ms desde memoria
  Y protege el acceso concurrente evitando bloqueos y stampedes de solicitudes paralelas.

Escenario: Consulta de catálogo de productos activos paginado
  Dado que se consulta "TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB" para una combinación de categoría, color y página
  Cuando el resultado de dicha partición existe en caché
  Entonces se retorna el contenido directamente desde memoria en menos de 10 ms
  Y la estructura de datos mantiene la integridad de descripciones normalizadas.
```

### HU-02: Invalidación Centralizada y Administración de Caché en Backend
```gherkin
Escenario: Invalidación de catálogo ante actualización administrativa
  Dado que el catálogo de tipos y modelos se encuentra almacenado en la memoria de la tienda
  Cuando se produce una modificación, creación o desactivación de un tipo o modelo de producto
  Entonces el mecanismo de invalidación centralizada purga las entradas de caché asociadas en menos de 50 ms
  Y la siguiente petición entrante recupera datos actualizados directamente de la base de datos.

Escenario: Invalidación de productos recientes ante alta de nuevos artículos
  Dado que la lista de productos recientes reside en memoria
  Cuando se registra un nuevo producto en el catálogo comercial
  Entonces se ejecuta la invalidación específica de la caché de recientes
  Y la siguiente consulta a "TIENDA_PRODUCTO_RECIENTES_WEB" refleja el nuevo producto incorporado.

Escenario: Purga global bajo demanda
  Dado que un operador o servicio administrativo solicita la limpieza completa de caché
  Cuando se invoca la acción de invalidación general
  Entonces todas las claves gestionadas de catálogo, modelos y recientes son removidas de memoria
  Y el sistema registra el evento de purga sin interrumpir la atención de solicitudes activas.
```

### HU-03: Carga Diferida (Lazy Fetching) y Deduplicación en el Buscador Frontend
```gherkin
Escenario: Carga inicial de la página sin interacción con el buscador
  Dado que el comprador accede a cualquier página de la tienda
  Cuando la barra de navegación y el layout se montan completamente en el navegador
  Entonces el cliente no envía ninguna petición HTTP hacia "/api/public/search"
  Y el contador de solicitudes automáticas de búsqueda en frío es 0.

Escenario: Activación de búsqueda por interacción explícita con consulta vacía
  Dado que la barra de búsqueda se encuentra montada pero inactiva
  Cuando el usuario hace clic, foco o abre el diálogo modal de búsqueda
  Entonces se dispara la consulta de sugerencias iniciales o tendencias por única vez
  Y no se vuelven a emitir peticiones redundantes si el foco se mantiene sin cambios.

Escenario: Activación de búsqueda guiada por texto
  Dado que el usuario interactúa con el campo de texto del buscador
  Cuando introduce una consulta con longitud menor a 2 caracteres
  Entonces no se despacha ninguna petición al servidor
  Y cuando introduce 2 o más caracteres, se despacha la búsqueda tras el período de debounce establecido (250 ms).

Escenario: Deduplicación de peticiones concurrentes en vuelo
  Dado que dos componentes (versión móvil y versión escritorio) solicitan simultáneamente sugerencias con los mismos parámetros
  Cuando ambas solicitudes se originan mientras la primera aún se encuentra en tránsito
  Entonces ambas llamadas se acoplan a la misma promesa HTTP en vuelo ("inflightSearchPromise")
  Y el navegador realiza exactamente 1 sola solicitud de red hacia "/api/public/search".
```

### HU-04: Optimización del Servicio Compuesto de Búsqueda en el Servidor Web
```gherkin
Escenario: Respuesta a consultas vacías de búsqueda en el BFF
  Dado que el endpoint "/api/public/search" recibe una solicitud con parámetro "q=" vacío
  Cuando los datos de tendencias y categorías ya fueron resueltos previamente
  Entonces el servicio responde con el conjunto consolidado en menos de 50 ms
  Y adjunta cabeceras HTTP de control de caché ("Cache-Control: public, max-age=60, stale-while-revalidate=120").

Escenario: Eliminación de consultas dispersas en bucle N+1
  Dado que el servicio requiere escanear modelos para resolver sugerencias de producto
  Cuando evalúa los tipos candidatos para la búsqueda
  Entonces no realiza ráfagas ilimitadas de consultas individuales hacia el backend
  Y reutiliza los modelos y tipos previamente memorizados respetando sus tiempos de expiración independientes.
```

---

## 4. Prioridad MoSCoW

| Identificador | Historia de Usuario | Prioridad | Justificación de Negocio |
|---|---|---|---|
| **HU-01** | Caché en Servidor Backend para Catálogos, Tipos, Modelos y Recientes | **Must** | Elimina la carga repetitiva sobre SQL Server y reduce la latencia de respuesta de cientos de milisegundos a < 5 ms en lecturas masivas. |
| **HU-02** | Invalidación Centralizada y Administración de Caché en Backend | **Must** | Imprescindible para evitar inconsistencias comerciales (precios viejos, prendas agotadas visibles o cambios de catálogo no reflejados). |
| **HU-03** | Carga Diferida (Lazy Fetching) y Deduplicación en el Buscador Frontend | **Must** | Suprime el 100% de las peticiones fantasmas en frío generadas al montar la barra de navegación, liberando ancho de banda y conexiones de servidor. |
| **HU-04** | Optimización del Servicio Compuesto de Búsqueda en Servidor Web | **Should** | Evita la dispersión N+1 de consultas a modelos y dota al endpoint de sugerencias vacías de caché con revalidación en segundo plano. |

---

## 5. Fuera de Alcance
- Modificación de los esquemas relacionales de base de datos o modificación de contratos de procedimientos almacenados en SQL Server.
- Implementación de servidores externos de caché distribuida (Redis, Memcached); la memoria del proceso del servidor web actual cubre las necesidades de esta iteración.
- Rediseño gráfico, alteración de estilos o cambio en la disposición visual del componente modal del buscador o de las barras de navegación.
- Modificación de las reglas de cálculo de relevancia, concordancia fonética o algoritmos de coincidencia léxica en `search-match.ts`.
- Caché de carritos de compra, sesiones de usuario autenticado o pasarelas de pago de órdenes.

---

## 6. Métricas de Éxito
- **Latencia de lectura en Backend (Cache HIT)**: De > 150-300 ms a **< 5 ms** en `PRODUCTO_TIPO_CONSULTA_ACTIVO_TIENDA_WEB`, `TIENDA_PRODUCTO_RECIENTES_WEB` y `PRODUCTO_MODELO_CONSULTA_TIENDA_WEB`.
- **Conexiones abiertas a SQL Server en lecturas repetidas de catálogos**: **0 conexiones** abiertas cuando la clave reside en memoria (tasa de acierto objetivo ≥ 90% en tráfico regular).
- **Peticiones a `/api/public/search` al cargar la página sin interacción**: Reducción de 2 peticiones automáticas por sesión a **0 peticiones** (reducción del 100%).
- **Deduplicación de solicitudes concurrentes entre versiones de buscador**: **0 peticiones duplicadas en vuelo** ante invocaciones simultáneas con parámetros idénticos.
- **Latencia del endpoint `/api/public/search` para sugerencias iniciales (`q=""`)**: De > 800 ms a **< 50 ms** en consultas recurrentes con caché activa.
- **Tiempo de propagación de invalidación**: Purga de claves en memoria en **< 50 ms** tras la emisión del evento de invalidación.

---

## 7. Preguntas Abiertas
1. ¿La invalidación de caché desde `CapaPresentacionAdmin` hacia `CapaPresentacionTienda` se comunicará mediante invocación HTTP interna a un endpoint protegido de administración en la tienda, o mediante una señal compartida / periodicidad acotada con revalidación condicional?
2. ¿Los resultados de `TIENDA_PRODUCTO_RECIENTES_WEB` deben compartirse globalmente entre todos los usuarios cuando `CLIENTE_ID` es "0" o vacío, aislando únicamente las peticiones que contengan un `CLIENTE_ID` específico autenticado?
3. ¿Cuál es el tiempo de expiración absoluto máximo deseado para las claves de catálogo y modelos (15 minutos vs. 30 minutos) en caso de que ocurran mutaciones de base de datos directas fuera del panel administrativo?

---
*Spec lista para aprobación del dueño.*

---
Proyecto: [[KOC]]
