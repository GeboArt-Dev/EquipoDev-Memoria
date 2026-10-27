---
tags: [kelor, spec]
origen: "docs/specs/optimizacion-avanzada-rendimiento-web.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Optimización Avanzada de Rendimiento Web

## Diagnóstico y Calibración Epistémica
- `[Seguro]` La telemetría en terminal y el análisis de red confirman una sobrecarga severa en la hidratación cliente-servidor: se ejecutan entre 5 y 7 llamadas redundantes en ráfaga a `/api/auth/session` en cada navegación de página debido a consultas no sincronizadas entre componentes independientes.
- `[Seguro]` Al desplazarse por el catálogo o la portada, cada tarjeta visible activa observaciones y peticiones de fondo hacia `/api/public/card/summary/batch`, ignorando que la entidad de producto ya cuenta con tallas, colores y calificaciones proyectadas por el catálogo, ocasionando ráfagas continuas de red y latencias acumuladas de 6 a 9 segundos durante el scroll.
- `[Seguro]` La ficha de producto (`/[locale]/[slug]/[codigo]`) retarda la entrega y respuesta interactiva de la información crítica de compra si se espera la sincronización de bloques accesorios como opiniones de clientes y recomendaciones de prendas relacionadas.
- `[Seguro]` La portada principal opera actualmente con una ventana de revalidación de 30 segundos, forzando regeneraciones frecuentes innecesarias en el servidor para visitantes anónimos en lugar de servirse desde caché perimetral de respuesta instantánea.
- `[Probable]` La supresión de solicitudes innecesarias de lotes de tarjetas cuando los datos ya están proyectados reducirá la congestión de red en más del 80% y eliminará los bloqueos de fluidez (INP) durante el desplazamiento vertical.
- `[Probable]` Centralizar la resolución de sesión en un único proveedor de estado en memoria con deduplicación por ciclo erradicará el tráfico en ráfaga sin comprometer los controles de precios por nivel de cliente.
- `[Especulando]` Compradores en dispositivos móviles de gama media bajo redes móviles inestables abandonan la navegación de productos debido a la suma de ráfagas concurrentes de red y la latencia acumulada en scroll.

---

## 1. Objetivo
Erradicar los cuellos de botella de red y latencia en la navegación web de kelororiginalclothing.com mediante el cortocircuito de hidratación en tarjetas de catálogo, la carga asíncrona no bloqueante (Streaming RSC con Suspense) en la ficha de producto, la deduplicación estricta de la sesión de usuario y la ampliación de la generación estática incremental (ISR) en la portada, beneficiando a compradores y visitantes con una experiencia ultra-rápida, estable y sin bloqueos de interacción.

---

## 2. Historias de Usuario

### HU-01: Cortocircuito de hidratación y optimización de lotes de tarjetas de producto
**Como** comprador que explora el catálogo o las colecciones de la tienda,  
**quiero** desplazarme de forma continua y fluida por la grilla de prendas sin que se lancen peticiones de red redundantes por cada producto visible,  
**para** visualizar colores, tallas y calificaciones de inmediato sin sobrecargar mi conexión ni experimentar congelamientos de pantalla.

- **Prioridad**: Must

### HU-02: Ficha de producto ultra-rápida con renderizado prioritario y streaming asíncrono
**Como** cliente interesado en adquirir una prenda,  
**quiero** que la información crítica para decidir mi compra (fotografías principales, título, precio, selectores de talla/color y botón de compra) esté disponible e interactiva en menos de 300 ms,  
**para** iniciar mi proceso de compra inmediatamente mientras los bloques secundarios (opiniones y sugerencias relacionadas) se cargan progresivamente en segundo plano sin interrumpirme.

- **Prioridad**: Must

### HU-03: Centralización y deduplicación de verificación de sesión en cliente
**Como** usuario navegando por distintas páginas del sitio,  
**quiero** que el sistema consulte la información de mi sesión una única vez por ciclo y la comparta entre todos los componentes de la interfaz,  
**para** evitar ráfagas de solicitudes simultáneas al servidor que ralentizan la carga de cada pantalla.

- **Prioridad**: Must

### HU-04: Entrega inmediata de la portada con Generación Estática Incremental (ISR)
**Como** visitante que ingresa a la portada de la tienda,  
**quiero** recibir el contenido principal de la página de inicio desde la caché de borde en menos de 50 ms,  
**para** tener una primera impresión instantánea sin esperar el procesamiento de servidor en cada visita.

- **Prioridad**: Should

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Cortocircuito de hidratación y optimización de lotes de tarjetas de producto
```gherkin
Escenario: Omisión de solicitud de resumen cuando el producto dispone de datos proyectados
  Dado que un producto en la grilla del catálogo ya contiene opciones de color, tallas disponibles y calificación proyectadas
  Cuando la tarjeta del producto entra en el área visible (viewport) durante el desplazamiento
  Entonces el sistema no registra al producto para observación ni emite petición hacia /api/public/card/summary/batch
  Y la tarjeta renderiza inmediatamente los selectores de color, talla y calificación con la información proyectada
  Y el desplazamiento vertical no experimenta latencias de red ni pausas visuales.

Escenario: Agrupación en lote exclusivo para productos con datos no proyectados
  Dado que existen productos en la vista que carecen de opciones completas de color o tallas
  Cuando entran en el área visible de la pantalla
  Entonces el sistema agrupa únicamente los códigos faltantes en una sola solicitud en lote hacia /api/public/card/summary/batch
  Y si los datos del lote ya existen en caché en memoria o perimetral, la respuesta se entrega de forma inmediata sin reconsultar el origen
  Y el total de peticiones de fondo emitidas durante el recorrido se reduce en al menos un 80% respecto al comportamiento previo.

Escenario: Activación intencional de vista rápida (QuickView)
  Dado que el usuario abre deliberadamente el modal de vista rápida de una tarjeta de producto
  Cuando la tarjeta no cuenta con el resumen extendido precargado
  Entonces el sistema solicita los detalles complementarios específicos de ese producto de manera prioritaria
  Y actualiza la vista modal sin bloquear las tarjetas circundantes de la grilla.
```

### HU-02: Ficha de producto ultra-rápida con renderizado prioritario y streaming asíncrono
```gherkin
Escenario: Despliegue prioritario de la información crítica de compra
  Dado que un comprador accede a la URL de detalle de un producto (/es/producto/[codigo])
  Cuando el servidor resuelve la solicitud inicial de la página
  Entonces la cabecera comercial crítica (galería fotográfica, nombre, precio por nivel activo, tallas/colores por defecto y botón de añadir al carrito) se envía y renderiza en un tiempo inferior a 300 ms
  Y el comprador puede interactuar con los selectores de variante y el botón de compra sin esperar la culminación de módulos adicionales.

Escenario: Carga diferida en streaming de opiniones de clientes
  Dado que el bloque principal de compra ya se encuentra renderizado e interactivo
  Cuando la consulta de reseñas de clientes toma tiempo adicional de procesamiento
  Entonces la sección de opiniones despliega un esqueleto estructural reservado (Suspense fallback) sin desplazar el contenido superior (CLS <= 0.05)
  Y una vez disponibles los datos, el módulo de opiniones sustituye el esqueleto de manera asíncrona sin recargar la página.

Escenario: Transmisión diferida de recomendaciones y prendas relacionadas
  Dado que el comprador se encuentra visualizando la ficha de producto
  Cuando se consultan las prendas afines o recomendadas
  Entonces el carrusel de productos relacionados se transmite en segundo plano mediante streaming independiente
  Y la carga de este bloque no interfiere ni bloquea los clics en los botones de compra o carrito.
```

### HU-03: Centralización y deduplicación de verificación de sesión en cliente
```gherkin
Escenario: Unificación de peticiones concurrentes de sesión en la carga de página
  Dado que una página web monta simultáneamente múltiples componentes que requieren validar la sesión (barra superior, menú de usuario, accesos de nivel de precio y botón de compra)
  Cuando se inicia la hidratación del cliente en el navegador
  Entonces el proveedor centralizado ejecuta una única llamada a /api/auth/session para todo el árbol de componentes
  Y ninguna llamada duplicada en ráfaga (5 a 7 peticiones) es emitida hacia el servidor.

Escenario: Reutilización de sesión en memoria durante navegación SPA
  Dado que el usuario ya resolvió su estado de autenticación en la sesión activa
  Cuando navega internamente entre distintas secciones (portada, catálogo y ficha de producto)
  Entonces los componentes acceden al estado consolidado en memoria sin volver a disparar peticiones de verificación a /api/auth/session en cada cambio de ruta
  Y el tiempo de transición entre pantallas permanece por debajo de 100 ms.

Escenario: Invalidación y sincronización reactiva ante cambios de sesión
  Dado que el usuario ejecuta una acción de inicio de sesión, cierre de sesión o cambio de cuenta
  Cuando la acción se confirma exitosamente
  Entonces el proveedor de sesión invalida la caché en memoria y notifica reactivamente a todos los componentes suscriptores en un único ciclo de actualización.
```

### HU-04: Entrega inmediata de la portada con Generación Estática Incremental (ISR)
```gherkin
Escenario: Entrega ultrarrápida desde caché perimetral para visitantes de la portada
  Dado que un usuario ingresa a la portada del sitio (/es)
  Cuando se realiza la solicitud HTTP inicial
  Entonces la respuesta HTML se entrega desde la caché perimetral con un tiempo de respuesta de primer byte (TTFB) inferior o igual a 50 ms
  Y no se ejecutan consultas bloqueantes al backend durante la atención de la petición en caché.

Escenario: Revalidación estática programada a los 60 segundos
  Dado que la página de portada cuenta con una política de revalidación configurada en revalidate = 60
  Cuando transcurren más de 60 segundos desde la última generación estática y arriba una nueva solicitud
  Entonces la petición actual recibe inmediatamente la versión estática vigente (stale)
  Y el servidor genera de manera asíncrona en segundo plano la versión actualizada para las solicitudes subsecuentes sin degradar el tiempo de respuesta del visitante.

Escenario: Coexistencia con personalización de cliente
  Dado que la portada estática compartida se sirve a un comprador con sesión o carrito activo
  Cuando la página se hidrata en el navegador
  Entonces las preferencias individuales de usuario (nombre en cabecera, contador de carrito) se acoplan dinámicamente en el cliente sin invalidar la entrega estática del documento base.
```

---

## 4. Prioridad MoSCoW
- **Must Have (Obligatorio para la versión)**:
  - HU-01: Cortocircuito de hidratación en tarjetas de catálogo y optimización de llamadas por lotes a `/api/public/card/summary/batch`.
  - HU-02: Ficha de producto ultra-rápida con renderizado prioritario en < 300 ms y Streaming RSC con Suspense para reseñas y prendas recomendadas.
  - HU-03: Centralización y deduplicación de `/api/auth/session` en el cliente mediante proveedor único en memoria (1 llamada por sesión).
- **Should Have (Altamente recomendado)**:
  - HU-04: Generación Estática Incremental (ISR) con `revalidate = 60` en la portada (`/es`) con TTFB < 50 ms.
- **Could Have (Deseable si no compromete plazos)**:
  - Precarga anticipada (speculative prefetching) del resumen de tarjeta únicamente cuando el cursor del usuario se posa sobre el botón de compra o enlace por más de 150 ms.
- **Won't Have (Excluido explícitamente de esta iteración)**:
  - Reestructuración o alteración de los modelos y esquemas de base de datos relacional de productos.
  - Modificación del flujo de checkout por WhatsApp o pasarelas de pago.
  - Reemplazo de la biblioteca de gestión de imágenes o cambio de proveedor de alojamiento/CDN.

---

## 5. Fuera de Alcance
- Modificaciones a los contratos de datos de la API pública existente fuera de los tiempos de respuesta y caché de cabeceras.
- Cambios en el diseño estético de las tarjetas de producto, botones o menús de navegación.
- Migración de la lógica de autenticación backend ni modificación de la estructura de tokens JWT.
- Alteraciones a la funcionalidad transaccional del carrito de compras.

---

## 6. Métricas de Éxito
- **Reducción de peticiones de fondo a `/card/summary/batch`**: Disminución mayor o igual al 80% en el número de llamadas durante la exploración y scroll del catálogo.
- **Latencia durante el scroll**: Eliminación total del retardo de 6 a 9 segundos durante el desplazamiento vertical continuo.
- **Tiempo de despliegue crítico en ficha de producto**: Tiempo de carga y disponibilidad interactiva del bloque comercial crítico (fotos, precio, tallas y botón de compra) menor o igual a 300 ms en condiciones normales de red.
- **Frecuencia de llamadas a `/api/auth/session`**: Reducción de 5-7 llamadas repetitivas en ráfaga a exactamente 1 llamada por navegación/ciclo de sesión en cliente (reducción del 80%-85%).
- **Tiempo de respuesta en portada (`/es`)**: TTFB menor o igual a 50 ms para el 95% de las visitas recurrentes dentro de la ventana de revalidación.
- **Estabilidad visual (CLS)**: Menor o igual a 0.05 durante la transmisión en streaming de reseñas y prendas afines en la ficha de producto.

---

## 7. Preguntas Abiertas
1. ¿Existen campañas con precios relámpago con variación en tiempo real (minuto a minuto) que demanden saltarse la proyección estática del catálogo en tarjetas específicas antes de entrar a la ficha de producto?
2. ¿La ventana de revalidación de 60 segundos en la portada cubre la agilidad requerida por el equipo de marketing para publicaciones urgentes de banners, o se necesitará a futuro un mecanismo de invalidación bajo demanda (on-demand revalidation webhook)?
3. ¿El estado consolidado de sesión en cliente debe descartarse tras un periodo fijo de inactividad en la pestaña o debe persistir mientras la cookie de sesión permanezca válida en el navegador?

---
Proyecto: [[KOC]]
