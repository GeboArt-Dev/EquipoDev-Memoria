---
tags: [kelor, spec]
origen: "docs/specs/optimizacion-endpoints-frontend-backend.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Optimización de Endpoints Frontend-Backend, Soporte HTTP GET con Caché, Endpoint Compuesto de Producto y Bootstrap de Sesión

## Diagnóstico y Calibración Epistémica
- `[Seguro]` La arquitectura actual de comunicación entre el frontend (Next.js BFF) y el backend legado realiza consultas de solo lectura (catálogo de tipos, modelos, productos activos por tipo, colores y detalles) a través de peticiones HTTP POST con cargas útiles JSON y directivas de cabecera `cache-control: no-store`.
- `[Seguro]` Las consultas de sólo lectura ejecutadas vía HTTP POST son intrínsecamente incompatibles con el almacenamiento en caché estándar en navegadores web y redes de distribución de contenido (CDN / Cloudflare), obligando a que cada interacción de navegación impacte de manera directa y sincrónica al servidor backend y a la base de datos SQL.
- `[Seguro]` La resolución de variantes en la ficha de detalle de producto en el servicio de frontend (`product-detail.ts`) genera una cascada de llamadas consecutivas (waterfall / N+1): tras obtener el producto base y sus variantes de color, se ejecuta una consulta de red individual (`catalogoApi.fetchSizeProducto`) por cada color identificado, multiplicando la latencia en proporción al número de variantes.
- `[Seguro]` La inicialización del encabezado y menú de usuario (`SiteHeader` y `AccountMenu`) ejecuta al menos 4 solicitudes de red independientes en paralelo y en cascada durante la hidratación de la página (conteo de carrito, conteo de favoritos remotos, notificaciones de pedidos e invitaciones a reseñas), provocando contención de conexiones y parpadeos asíncronos en los badges visuales.
- `[Seguro]` Las respuestas de los procedimientos de catálogo transportan estructuras de datos no normalizadas con sobrecarga severa (`CatalogModelItem`), transfiriendo más de 40 campos redundantes o alternativos (como múltiples variantes de precio y etiquetas de stock) para renderizar elementos mínimos en las tarjetas de producto.
- `[Probable]` La consolidación de las llamadas de inicialización en un único endpoint de bootstrap y la erradicación del patrón N+1 en la ficha de producto reducirá el tiempo hasta el primer byte (TTFB) y acelerará el despliegue interactivo en dispositivos móviles en más de un 40%.
- `[Probable]` Implementar soporte HTTP GET con cabeceras de revalidación (`ETag`, `stale-while-revalidate`) en consultas de lectura pública reducirá el consumo de cómputo en el servidor backend en al menos un 50% para usuarios recurrentes.
- `[Especulando]` Una parte representativa de las quejas por lentitud o bloqueos momentáneos durante la navegación de catálogo en horas pico se origina en la saturación de conexiones provocada por las ráfagas simultáneas de peticiones POST no cacheadas.

---

## 1. Objetivo
Erradicar cuellos de botella de red, sobrecarga de datos (overfetching) y cascadas de peticiones (waterfalls) en la interacción frontend-backend de kelororiginalclothing.com mediante la migración de consultas de lectura a HTTP GET con estrategia de caché en CDN/navegador, la consolidación del detalle de producto en un endpoint compuesto único y la unificación de contadores de cabecera en un endpoint de bootstrap de sesión, garantizando navegación fluida y compatibilidad retroactiva completa.

---

## 2. Historias de Usuario

### HU-01: Migración y disponibilidad de consultas de solo lectura a través de peticiones HTTP GET cacheadas (Must)
**Como** comprador que navega por el catálogo y secciones públicas de la tienda,  
**quiero** que los listados de categorías, productos activos, ofertas y metadatos públicos se soliciten mediante peticiones HTTP GET con cabeceras de caché estándar,  
**para** disfrutar de transiciones de página instantáneas (< 200 ms en contenidos visitados) y minimizar el consumo de datos de mi plan móvil.

### HU-02: Endpoint compuesto de detalle de producto en el BFF sin cascadas de peticiones (Must)
**Como** cliente interesado en evaluar y comprar una prenda específica,  
**quiero** consultar la información del producto, sus variantes de color y las tallas correspondientes en una sola llamada de red (`/api/public/product-detail`),  
**para** visualizar la ficha de compra sin demoras perceptibles ni esperas escalonadas entre la foto, el color y las tallas.

### HU-03: Endpoint unificado de bootstrap de sesión y contadores de cuenta (Must)
**Como** visitante o usuario registrado en la tienda virtual,  
**quiero** que el estado inicial de mi sesión, el total de artículos en el carrito, el número de favoritos y el conteo de notificaciones pendientes se sincronicen en una única petición al cargar la interfaz,  
**para** ver mis insignias numéricas actualizadas de forma simultánea y sin sobrecargar la red con múltiples solicitudes repetitivas.

### HU-04: Contrato normalizado de catálogo y mitigación de sobrecarga de datos (Should)
**Como** comprador que explora listados extensos de prendas en conexiones móviles,  
**quiero** que las respuestas de productos para tarjetas y catálogo contengan únicamente los campos estrictamente necesarios para su visualización y filtrado,  
**para** que la interfaz responda con agilidad sin saturar la memoria ni procesar decenas de campos redundantes no utilizados.

### HU-05: Compatibilidad hacia atrás y resiliencia ante contingencias de red (Should)
**Como** consumidor de la plataforma en navegadores con versiones intermedias o integraciones preexistentes,  
**quiero** que los servicios sigan aceptando las consultas históricas vía HTTP POST y degraden elegantemente ante fallas parciales de servicios secundarios,  
**para** no experimentar fallas 500 ni interrupciones abruptas durante el proceso de compra.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Migración y disponibilidad de consultas de solo lectura a través de HTTP GET con caché
```gherkin
Escenario: Consulta pública de listado de catálogo mediante HTTP GET con caché CDN
  Dado que un usuario ingresa a una categoría del catálogo de productos
  Cuando el frontend solicita los productos activos correspondientes a dicha sección
  Entonces la petición hacia el BFF y los servicios de lectura se envía mediante el método HTTP GET con parámetros en la cadena de consulta (query string)
  Y la respuesta HTTP incluye la cabecera "Cache-Control: public, s-maxage=120, stale-while-revalidate=300" (o directiva equivalente definida para contenido público)
  Y los navegadores y la red de borde (CDN) almacenan la respuesta para resolver visitas subsiguientes sin consultar nuevamente el origen.

Escenario: Revalidación condicional de recursos de catálogo con ETag
  Dado que un cliente cuenta en su caché local con una versión previamente consultada de una categoría
  Cuando vuelve a solicitar los datos enviando la cabecera "If-None-Match" con el validador correspondiente
  Y los datos del catálogo no han sufrido modificaciones en el backend
  Entonces el servicio responde con código de estado HTTP 304 Not Modified con cuerpo vacío
  Y el tiempo de resolución en el cliente es inferior o igual a 120 ms.
```

### HU-02: Endpoint compuesto de detalle de producto en el BFF sin cascadas de peticiones
```gherkin
Escenario: Obtención consolidada de producto con variantes y tallas en una sola llamada
  Dado que el cliente navega a la URL de detalle de un producto con código "P-100"
  Cuando el cliente invoca el endpoint compuesto "/api/public/product-detail?codigo=P-100"
  Entonces el BFF resuelve en una única respuesta estructurada:
    | Campo           | Contenido esperado                                                |
    | code            | Código identificador de la prenda base                            |
    | name            | Nombre comercial traducido según el idioma activo                 |
    | currency        | Moneda resuelta para la sesión                                    |
    | defaultColorId  | Identificador del color predeterminado                            |
    | rating          | Calificación promedio consolidada                                 |
    | reviewCount     | Total numérico de reseñas aprobadas                               |
    | colors          | Lista de variantes de color con imagen, precio y arreglo de tallas |
  Y no se disparan peticiones secundarias individuales por cada color para averiguar sus tallas disponibles
  Y el tiempo de respuesta (TTFB) de la petición compuesta es menor o igual a 350 ms en condiciones normales de red.

Escenario: Solicitud de producto inexistente o inactivo
  Dado que un usuario intenta consultar un producto cuyo código no existe o fue dado de baja en el sistema
  Cuando se realiza la petición a "/api/public/product-detail?codigo=INEXISTENTE"
  Entonces el endpoint responde con código de estado HTTP 404
  Y retorna un mensaje controlado indicando la no disponibilidad del producto sin generar errores 500 ni volcados internos.
```

### HU-03: Endpoint unificado de bootstrap de sesión y contadores de cuenta
```gherkin
Escenario: Inicialización de contadores y sesión para usuario autenticado
  Dado que un cliente autenticado con sesión activa y cookie de identificación accede a la tienda
  Cuando la aplicación inicializa la cabecera o se restaura el foco de navegación
  Entonces el cliente efectúa una única solicitud GET a "/api/account/bootstrap"
  Y la respuesta entrega en un único objeto JSON con código HTTP 200:
    | Propiedad               | Tipo    | Descripción                                           |
    | authenticated           | boolean | Estado afirmativo de sesión activa                    |
    | clientCode              | string  | Identificador público del cliente                     |
    | cartCount               | number  | Cantidad total de artículos en el carrito activo      |
    | favoritesCount          | number  | Cantidad total de productos marcados como favoritos   |
    | unreadNotificationsCount| number  | Suma de pedidos con novedades e invitaciones pendientes |
  Y las insignias visuales de carrito, favoritos y cuenta se actualizan de manera sincronizada en un solo ciclo de renderizado.

Escenario: Inicialización de contadores para visitante anónimo / invitado
  Dado que un visitante no autenticado navega por la plataforma
  Cuando la aplicación consulta el endpoint "/api/account/bootstrap"
  Entonces el sistema responde con código HTTP 200 conteniendo "authenticated: false"
  Y "cartCount" refleja la cantidad de artículos del carrito de invitado si existe la cookie correspondiente
  Y "favoritesCount" y "unreadNotificationsCount" se devuelven con valor 0 de manera instantánea sin consultar módulos protegidos.
```

### HU-04: Contrato normalizado de catálogo y mitigación de sobrecarga de datos (Overfetching)
```gherkin
Escenario: Listado de catálogo con contrato esbelto y normalizado
  Dado que el usuario navega por una lista de productos en el catálogo
  Cuando se reciben las tarjetas de productos desde el endpoint de catálogo
  Entonces cada elemento del arreglo de productos cumple con el contrato normalizado de tarjeta:
    | Propiedad       | Requerido | Tipo                                         |
    | code            | Sí        | string                                       |
    | name            | Sí        | string                                       |
    | imageUrl        | Sí        | string (URL válida normalizada)              |
    | price           | Sí        | number                                       |
    | originalPrice   | No        | number opcional (si tiene descuento)         |
    | rating          | Sí        | number                                       |
    | reviewCount     | Sí        | number                                       |
    | colors          | Sí        | arreglo de swatches con { id, name, hex }    |
    | inStock         | Sí        | boolean                                      |
  Y se excluyen del payload campos redundantes legados (tales como PRECIO1, PRECIO2, PRECIO3, CANTIDAD_PRODUCTOS, TALLAS_DISPONIBLES en texto sin parsear)
  Y el tamaño total de la carga útil JSON transferida por cada lote de 24 tarjetas es inferior o igual a 35 KB.
```

### HU-05: Compatibilidad hacia atrás y resiliencia ante contingencias de red
```gherkin
Escenario: Recepción de solicitud legacy mediante HTTP POST en endpoints migrados
  Dado que un componente cliente desactualizado o integración externa envía una solicitud vía HTTP POST al servicio de catálogo
  Cuando la petición llega al controlador o capa proxy del backend
  Entonces el servicio procesa la solicitud con los mismos parámetros enviados en el cuerpo JSON
  Y responde satisfactoriamente con código HTTP 200 preservando la estructura esperada por el cliente legacy
  Y no interrumpe el flujo operativo del usuario.

Escenario: Degradación elegante del bootstrap ante indisponibilidad de notificaciones
  Dado que el subsistema de notificaciones o invitaciones a reseñas experimenta lentitud o tiempo de espera agotado
  Cuando el usuario autenticado carga la página y se invoca "/api/account/bootstrap"
  Entonces el endpoint no aborta con error 500
  Y responde con código HTTP 200 entregando los contadores de carrito y favoritos verificados
  Y asigna "unreadNotificationsCount: 0" o bandera de advertencia interna para no bloquear la experiencia de compra.
```

---

## 4. Casos de Borde, Fallbacks y Compatibilidad hacia Atrás

### 4.1. Compatibilidad Hacia Atrás (Backward Compatibility)
- **Soporte dual GET / POST**: En todos los endpoints de catálogo y lectura de datos migrados, el backend y el BFF deben continuar respondiendo a invocaciones históricas vía HTTP POST con cuerpo JSON, permitiendo un despliegue sin corte y sin romper componentes en caché de usuarios existentes.
- **Normalización defensiva en el cliente**: Si un endpoint responde temporalmente con la estructura legacy previa (con claves en mayúsculas como `PRECIO`, `DESCRIPCION`), la capa de mapeo del frontend debe admitir ambas nomenclaturas sin producir excepciones de runtime.

### 4.2. Casos de Borde
- **Variaciones de moneda o idioma en URL**: Peticiones GET que reciban parámetros ausentes o inválidos de moneda (`currency`) o idioma (`locale`) deben adoptar de forma segura los valores por defecto del sistema (`DOP` y `es`).
- **Productos sin variantes de color**: En prendas que posean únicamente una variante básica o carezcan de catálogo de colores explícito, el endpoint compuesto de producto debe generar un registro sintético de color base que contenga las tallas y precios generales, evitando estados de interfaz vacíos.
- **Sincronización concurrente de contadores**: Cuando el usuario agrega o remueve artículos desde múltiples pestañas abiertas, el endpoint de bootstrap debe basarse en el estado de persistencia real de la sesión (cookie / token) sin retener contadores obsoletos en memoria volátil de servidor.
- **Tallas desprovistas de inventario**: Si un color no cuenta con ninguna talla en existencia, el modelo debe retornar la lista de tallas con indicador de stock en falso (`available: false`), permitiendo a la interfaz desplegarlas atenuadas en lugar de ocultar la variante.

### 4.3. Estrategia de Fallbacks
- **Fallback de Bootstrap**: Si el servicio compuesto `/api/account/bootstrap` falla por caída total del servidor backend, el cliente recurre al almacenamiento local (`localStorage` / cookies) para desplegar el último conteo de carrito conocido en modo offline temporal.
- **Fallback de Detalle de Producto**: Si la composición integral de variantes en el BFF falla por timeout en una de sus dependencias, el BFF retorna la información comercial básica (nombre, precio base e imagen principal) con una bandera indicando carga diferida de variantes secundarias.

---

## 5. Prioridad MoSCoW
- **Must Have (Obligatorio para la entrega)**:
  - HU-01: Habilitación de HTTP GET con cabeceras de caché pública y CDN en consultas de lectura (catálogo, tipos, ofertas).
  - HU-02: Endpoint compuesto unificado de detalle de producto en el BFF (`/api/public/product-detail`) erradicando la cascada N+1 de tallas por color.
  - HU-03: Endpoint unificado de bootstrap de sesión y contadores (`/api/account/bootstrap`) combinando carrito, favoritos y notificaciones.
- **Should Have (Altamente recomendado)**:
  - HU-04: Contrato normalizado y minimizado para tarjetas de catálogo eliminando overfetching de campos en desuso.
  - HU-05: Capa de compatibilidad retroactiva transparente (POST legacy) y degradación elegante ante caídas parciales.
- **Could Have (Deseable si no compromete el plazo)**:
  - Mecanismo de pre-calentamiento (cache warm-up) en CDN para los 20 productos más visitados de la tienda tras cada despliegue.
- **Won't Have (Excluido explícitamente de esta iteración)**:
  - Reescribir los flujos de pago o modificar pasarelas bancarias (Azul / WhatsApp).
  - Alterar la estructura relacional de las tablas maestras de la base de datos SQL.
  - Migración global a arquitecturas GraphQL o WebSockets.

---

## 6. Fuera de Alcance
- Modificación de reglas contables, cálculo de impuestos, cargos de envío o reglas de negocio de checkout.
- Alteraciones estructurales o destructivas en esquemas de base de datos SQL o procedimientos almacenados del ERP interno.
- Rediseño gráfico, conceptual o de branding de la interfaz visual del catálogo y cabecera.
- Gestión de sesiones offline con sincronización en segundo plano mediante Service Workers (PWA offline completa).

---

## 7. Métricas de Éxito
- **Reducción de solicitudes de red en cabecera**: Disminución de 4 solicitudes individuales a exactamente 1 llamada única (`/api/account/bootstrap`) durante la hidratación de la interfaz.
- **Erradicación de cascada en detalle de producto**: Disminución de N+2 solicitudes secuenciales a 1 solicitud única consolidada (`/api/public/product-detail`), independientemente de si el artículo tiene 1 o 10 variantes de color.
- **Tasa de Acierto de Caché (Cache Hit Ratio)**: Lograr ≥ 70% de respuestas servidas desde CDN / caché de borde para peticiones GET públicas de catálogo y detalle tras 1 hora de tráfico activo.
- **Reducción de tamaño de carga útil (Payload)**: Reducción ≥ 50% en los bytes JSON transferidos en las consultas de grilla de catálogo (objetivo: ≤ 35 KB por cada 24 productos).
- **Latencia de respuesta percibida (TTFB)**:
  - Endpoint `/api/account/bootstrap`: p95 ≤ 180 ms.
  - Endpoint compuesto `/api/public/product-detail`: p95 ≤ 300 ms en respuestas no cacheadas y ≤ 50 ms en respuestas servidas desde CDN.
- **Cero regresiones operativas**: 100% de éxito en peticiones emitidas por clientes legados mediante HTTP POST durante la ventana de transición.

---

## 8. Preguntas Abiertas y Supuestos Adoptados

### Pregunta Abierta 1:
¿Cuál es la tolerancia temporal del negocio para la frescura de datos de precio y disponibilidad en las respuestas cacheadas en CDN durante la navegación regular?
- **Supuesto adoptado para modo continuo**: Se establece un TTL de caché pública de borde de 120 segundos (`s-maxage=120`) con `stale-while-revalidate=300`. La consistencia transaccional y la validación estricta de stock e importe exacto se ejecutan obligatoriamente en tiempo real al agregar al carrito y al procesar el checkout.

### Pregunta Abierta 2:
¿Cómo debe comportarse el conteo de favoritos en el endpoint de bootstrap si el usuario no ha iniciado sesión pero cuenta con prendas guardadas en el navegador?
- **Supuesto adoptado para modo continuo**: Para usuarios anónimos, el endpoint de bootstrap retorna `favoritesCount: 0` a nivel de servidor. El frontend continuará combinando dicho valor con los favoritos almacenados localmente en el dispositivo (`localFavoritesCount`), garantizando que las prendas marcadas localmente permanezcan visibles en la cabecera.

### Pregunta Abierta 3:
¿Se requiere invalidación proactiva e instantánea de la caché de CDN al modificar un producto desde el panel administrativo, o es aceptable la expiración natural por TTL?
- **Supuesto adoptado para modo continuo**: Para esta iteración se adoptará la expiración automática por tiempo de vida corto (120 s). La implementación de webhooks o mecanismos de purga manual inmediata en Cloudflare se contempla como una optimización posterior si el volumen de cambios de inventario lo amerita.

---
Proyecto: [[KOC]]
