---
tags: [kelor, spec]
origen: "docs/specs/optimizacion-cuellos-botella-lentitud-frontend.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Optimización de Cuellos de Botella y Velocidad de Carga en Frontend

## Diagnóstico y Calibración Epistémica
- `[Seguro]` El análisis del archivo de red `tiendafrontendtest.kelororiginalclothing.com.har` evidencia que se disparan hasta 22 peticiones concurrentes de tipo `_rsc` por la detección automática en viewport de los enlaces `<Link>` del catálogo, provocando que una solicitud de categoría tarde 40.5 s y cuatro solicitudes de producto alcancen 25.7 s simultáneamente debido al agotamiento del pool de conexiones.
- `[Seguro]` 14 peticiones al procesador de imágenes (`/_next/image`) hacia el origen `kelor2023-001-site1.htempurl.com` tardaron un promedio de 12.8 s con un pico máximo de 23.5 s, sobrecargando la CPU y bloqueando el hilo de servicio del servidor.
- `[Seguro]` El endpoint por lotes `/api/public/card/summary/batch` presentó un tiempo de respuesta de 10.0 s, retrasando la disponibilidad de la información de las tarjetas de producto en el catálogo.
- `[Seguro]` La auditoría de Lighthouse (`tiendafrontendtest.kelororiginalclothing.com-20261020T163045.jso`) reporta una puntuación de Rendimiento de 71, con un Speed Index de 4.1 s, CLS de 0.115, Max FID de 510 ms y 1,599 KiB de JavaScript no utilizado en la carga inicial.
- `[Probable]` La combinación de prefetching descontrolado y transformación pesada de imágenes en el mismo servidor agota los sockets disponibles en el navegador y el backend, generando una cola en cascada donde peticiones críticas quedan bloqueadas esperando turno de conexión.
- `[Probable]` Reducir el JS no utilizado y racionalizar la predescarga devolverá los tiempos de interacción y estabilidad visual a los umbrales estándar recomendados (LCP < 2.0 s, CLS < 0.10, Speed Index < 2.5 s).
- `[Especulando]` Los usuarios que ingresan desde campañas publicitarias o conexiones móviles 4G con menor ancho de banda experimentan abandonos superiores al 40% debido a esperas de más de 10 segundos para ver prendas.

---

## 1. Objetivo
Erradicar los cuellos de botella de red y cómputo que provocan tiempos de carga superiores a 40 segundos en la tienda web kelororiginalclothing.com, garantizando la entrega inmediata de imágenes (≤ 1.5 s), la respuesta ágil de datos de catálogo (≤ 800 ms) y una navegación estable (CLS < 0.10, Speed Index < 2.5 s) para proteger la tasa de conversión y la retención de compradores.

---

## 2. Historias de Usuario

### HU-01: Racionalización de descargas anticipadas (prefetching) en enlaces de navegación (Must)
**Como** comprador que explora el catálogo de productos,  
**quiero** que la tienda descargue únicamente los recursos de la vista activa y gestione la predescarga de rutas solo ante una intención explícita de navegación,  
**para** no saturar mi conexión ni el servidor con peticiones en segundo plano que ralenticen los productos que estoy visualizando.

### HU-02: Entrega ágil y visualización fluida de imágenes de catálogo (Must)
**Como** cliente que revisa la oferta de prendas,  
**quiero** que las fotos de los productos se muestren con claridad en menos de 1.5 segundos sin demoras de decenas de segundos en el servidor,  
**para** poder evaluar la ropa y sus detalles estéticos sin experimentar pantallas a medio cargar.

### HU-03: Respuesta eficiente del resumen comercial por lotes en tarjetas (Must)
**Como** comprador que navega listados de prendas,  
**quiero** que los resúmenes comerciales de las tarjetas (precios, disponibilidad, atributos) carguen en menos de 800 ms,  
**para** comparar prendas rápidamente y saber si hay stock disponible sin bloqueos de interfaz.

### HU-04: Carga ligera de scripts y estabilidad visual en interacción (Should)
**Como** usuario que interactúa desde móvil o escritorio,  
**quiero** que la página cargue paquetes de scripts estrictamente necesarios y mantenga la posición de los elementos fija durante la carga,  
**para** interactuar de inmediato sin retrasos de respuesta táctil ni movimientos accidentales de la pantalla.

### HU-05: Protección de estabilidad de la plataforma bajo concurrencia (Could)
**Como** administrador del negocio,  
**quiero** que picos de múltiples usuarios navegando el catálogo no degraden el tiempo de respuesta del servidor web,  
**para** mantener operativa la tienda durante campañas o temporadas comerciales altas sin interrupciones de servicio.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Racionalización de descargas anticipadas (prefetching) en enlaces de navegación
```gherkin
Escenario: Apertura inicial del catálogo sin ráfaga de peticiones concurrentes en segundo plano
  Dado que el usuario navega a una página de catálogo con 20 o más tarjetas de producto visibles
  Cuando se renderiza la grilla de productos en el navegador
  Entonces el cliente no dispara ráfagas concurrentes masivas de peticiones de prefetching de rutas completas
  Y el número de solicitudes en segundo plano simultáneas para rutas no visitadas no excede 4 peticiones
  Y las peticiones críticas de la página actual completan su tiempo de respuesta en menos de 1.5 segundos sin ser encoladas.

Escenario: Navegación intencional hacia una categoría o producto específico
  Dado que el usuario interactúa o posa el cursor con intención sobre un enlace de producto o categoría
  Cuando se inicia la transición de navegación
  Entonces la solicitud de contenido de la nueva ruta se atiende prioritariamente
  Y el tiempo total de cambio de vista es menor o igual a 1.2 segundos sin tiempos de espera por bloqueo de conexiones.
```

### HU-02: Entrega ágil y visualización fluida de imágenes de catálogo
```gherkin
Escenario: Carga de imágenes dentro del viewport inicial
  Dado que el usuario accede al catálogo o ficha de producto
  Cuando las imágenes principales entran en el área visible de la pantalla
  Entonces cada imagen del viewport inicial se entrega en un tiempo menor o igual a 1.5 segundos
  Y el tiempo total de procesamiento o entrega de imágenes en el servicio no supera los 2.0 segundos en el 95% de las solicitudes
  Y no se producen tiempos muertos ni timeouts superiores a 5.0 segundos por transformación de imágenes.

Escenario: Carga de imágenes fuera del viewport inicial
  Dado que existen imágenes de productos ubicadas debajo del pliegue de la pantalla
  Cuando el usuario se desplaza verticalmente por la lista de prendas
  Entonces las imágenes fuera de pantalla se cargan de forma diferida según el desplazamiento del usuario
  Y ninguna imagen no visible compite por ancho de banda con las imágenes del área visible inicial.
```

### HU-03: Respuesta eficiente del resumen comercial por lotes en tarjetas
```gherkin
Escenario: Solicitud de resumen por lotes de tarjetas de productos
  Dado que la vista de catálogo requiere la información resumida de los artículos visibles
  Cuando el navegador solicita los datos al endpoint de resumen por lote
  Entonces el endpoint responde con código de estado 200 en un tiempo menor o igual a 800 ms
  Y las tarjetas muestran sus atributos comerciales consolidados sin desfases visuales prolongados.

Escenario: Solicitudes repetidas de resumen de productos ya consultados
  Dado que un usuario navega entre páginas o regresa a un listado previamente visto
  Cuando se solicitan nuevamente los resúmenes comerciales de esos mismos productos
  Entonces la información se recupera de manera inmediata desde memoria o caché en menos de 200 ms
  Y no se genera una nueva consulta bloqueante al servidor.
```

### HU-04: Carga ligera de scripts y estabilidad visual en interacción
```gherkin
Escenario: Descarga optimizada de JavaScript inicial
  Dado que un nuevo visitante ingresa por primera vez a la tienda
  Cuando se descarga y parsea el código JavaScript del cliente
  Entonces el volumen de JavaScript no utilizado en la carga inicial es menor a 800 KiB (reducción ≥ 50% respecto al valor base de 1,599 KiB)
  Y el tiempo de índice de velocidad (Speed Index) es menor o igual a 2.5 segundos.

Escenario: Interactividad y estabilidad del diseño durante la renderización
  Dado que los componentes de la interfaz se están cargando en pantalla
  Cuando el usuario hace clic o toca cualquier elemento interactivo
  Entonces el retraso a la primera interacción (FID / Max Potential FID) es menor o igual a 150 ms
  Y el desplazamiento acumulado de diseño (CLS) se mantiene en un valor menor o igual a 0.10 en todo el ciclo de vida de la página.
```

### HU-05: Protección de estabilidad de la plataforma bajo concurrencia
```gherkin
Escenario: Navegación concurrente sin agotamiento de conexiones
  Dado que múltiples usuarios exploran el catálogo y visualizan productos simultáneamente
  Cuando se generan peticiones cruzadas de catálogo, imágenes y resúmenes
  Entonces la tasa de errores de conexión o tiempos de espera agotados (timeouts) es del 0%
  Y el servidor mantiene disponibles conexiones activas para nuevas solicitudes entrantes.
```

---

## 4. Prioridad MoSCoW

| Identificador | Historia de Usuario | Prioridad | Justificación de Negocio |
|---|---|---|---|
| **HU-01** | Racionalización de descargas anticipadas (prefetching) en enlaces | **Must** | Elimina directamente el bloqueo de 40.5 s por agotamiento de sockets concurrentes. |
| **HU-02** | Entrega ágil y visualización fluida de imágenes de catálogo | **Must** | Resuelve la demora de 12.8 s a 23.5 s por imagen que deteriora la experiencia visual de la ropa. |
| **HU-03** | Respuesta eficiente del resumen comercial por lotes en tarjetas | **Must** | Corrige el retraso de 10.0 s en `/api/public/card/summary/batch`, crítico para ver precios y tallas. |
| **HU-04** | Carga ligera de scripts y estabilidad visual en interacción | **Should** | Optimiza el peso de JS (1.6 MB no utilizado) y asegura Core Web Vitals (CLS < 0.1, Speed Index < 2.5 s). |
| **HU-05** | Protección de estabilidad de la plataforma bajo concurrencia | **Could** | Garantiza resiliencia adicional ante ráfagas de tráfico en promociones o temporadas de alta venta. |

---

## 5. Fuera de Alcance
- Rediseño gráfico de plantillas, componentes visuales o cambio de paleta de colores.
- Modificaciones en la pasarela de pagos o flujo de checkout de compra por WhatsApp.
- Alteración de reglas de negocio en la asignación de inventario o cálculo de precios e impuestos.
- Modificación del esquema de base de datos relacional de la plataforma.
- Migración de proveedor de alojamiento web o infraestructura fuera de los servidores actuales.

---

## 6. Métricas de Éxito
- **Tiempo de carga de navegación de catálogo**: De 40.5 s a **≤ 1.5 s** en peticiones de transición.
- **Tiempo de entrega de imágenes**: De un promedio de 12.8 s (máx. 23.5 s) a un promedio de **≤ 1.5 s** (p95 ≤ 2.0 s).
- **Tiempo de respuesta de resumen de tarjetas (`/api/public/card/summary/batch`)**: De 10.0 s a **≤ 800 ms**.
- **JavaScript no utilizado transferido**: Reducción de 1,599 KiB a **< 800 KiB** (reducción ≥ 50%).
- **Largest Contentful Paint (LCP)**: De > 4.0 s a **< 2.0 s** en condiciones de red estándar.
- **Cumulative Layout Shift (CLS)**: De 0.115 a **< 0.10**.
- **Speed Index**: De 4.1 s a **< 2.5 s**.
- **Puntuación de Rendimiento en Lighthouse**: De 71 a **≥ 90/100**.

---

## 7. Preguntas Abiertas
1. ¿Las imágenes alojadas en `kelor2023-001-site1.htempurl.com` pueden contar con cabeceras de almacenamiento en caché persistente (`Cache-Control: public, max-age=31536000, immutable`) o entrega directa para evitar reprocesamiento continuo en el servidor web de la aplicación?
2. ¿Los datos consolidados en `/api/public/card/summary/batch` son 100% públicos e idénticos para todos los visitantes anónimos de la tienda, permitiendo almacenamiento en caché compartido con revalidación periódica?
3. ¿Existen scripts de analítica, seguimiento o librerías secundarias identificadas en el bundle de 1.6 MB que puedan postergarse hasta después de la interacción del usuario?

---
*Spec lista para aprobación del dueño.*

---
Proyecto: [[KOC]]
