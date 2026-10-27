---
tags: [kelor, spec]
origen: "docs/specs/optimizacion-rendimiento-carga-catalogo-producto.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Especificación de Requerimiento: Optimización de Rendimiento en Carga Inicial, Catálogo y Detalle de Producto

## Diagnóstico y Calibración Epistémica
- `[Seguro]` La experiencia de navegación en la tienda web kelororiginalclothing.com presenta demoras percibidas excesivas al cargar la aplicación, ingresar al catálogo de productos y abrir la ficha de detalle de producto.
- `[Seguro]` El flujo de navegación hacia el detalle de producto (`frontend/app/[locale]/[slug]/[codigo]`) carece de un archivo de carga dedicado (`loading.tsx`), provocando transiciones visualmente congeladas hasta que el servidor completa todas las consultas de la página.
- `[Seguro]` La carga del detalle de producto acumula múltiples consultas externas bloqueantes (detalle base, variantes de color, tallas individuales por cada color, productos relacionados, destacados, recomendados y reseñas) antes de renderizar el primer byte visual para el comprador.
- `[Seguro]` La vista del catálogo (`CatalogPageServer.tsx`) invoca de manera síncrona y bloqueante el servicio completo de la página de inicio (`getHomeContent`), forzando una sobrecarga de datos innecesaria para listar y filtrar prendas.
- `[Probable]` La ausencia de esqueletos de carga inmediatos (< 100 ms) y la demora de más de 3 segundos en el despliegue del catálogo y del producto genera una alta tasa de rebote y abandono prematuro de compras potenciales.
- `[Probable]` Desacoplar la carga del bloque comercial principal (nombre, precio, foto primaria y selección de talla/color) de los bloques complementarios (reseñas, carruseles de recomendados) reducirá drásticamente el tiempo de carga percibido sin alterar la regla de negocio transaccional.
- `[Especulando]` Los visitantes que provienen de anuncios o redes sociales en dispositivos móviles bajo redes celulares de calidad variable abandonan antes de completar la apertura de una segunda prenda si no perciben respuesta táctil inmediata.

---

## 1. Objetivo
Erradicar la lentitud percibida y la falta de respuesta visual en la carga inicial, el catálogo y el detalle de producto de kelororiginalclothing.com, garantizando retroalimentación de interfaz inmediata (≤ 100 ms tras interacción), despliegue prioritario de la información crítica de compra (LCP ≤ 2.2 s en móvil y ≤ 1.8 s en escritorio) y carga progresiva sin saltos de contenido (CLS ≤ 0.1), para maximizar la retención de visitantes y la conversión de ventas.

---

## 2. Historias de Usuario

### HU-01: Retroalimentación y transición visual inmediata al interactuar con productos y colecciones (Must)
**Como** comprador que navega por la tienda online,  
**quiero** percibir una respuesta visual instantánea con esqueletos o indicadores contextuales al pulsar sobre una categoría, filtro o producto,  
**para** tener la certeza de que mi acción fue registrada y evitar la sensación de congelamiento o abandono del sitio.

### HU-02: Despliegue prioritario y progresivo en la ficha de detalle de producto (Must)
**Como** cliente interesado en una prenda específica,  
**quiero** visualizar el título, precio, disponibilidad, selectores de compra y la imagen principal en menos de 2.0 segundos,  
**para** evaluar el artículo y tomar decisiones de compra sin esperar la carga de secciones secundarias.

### HU-03: Carga ágil y desacoplada del catálogo de prendas (Must)
**Como** usuario que explora el surtido de ropa,  
**quiero** que la grilla de productos y los filtros de categoría/talla se muestren de forma rápida e independiente de datos ajenos al catálogo,  
**para** descubrir y filtrar prendas fluidamente sin sobrecargar la red ni esperar recursos no relacionados.

### HU-04: Carga diferida de módulos complementarios (Should)
**Como** comprador que examina el producto o catálogo,  
**quiero** que las reseñas de clientes, sugerencias de estilo y productos recomendados se carguen de manera progresiva en segundo plano,  
**para** que no retarden la visualización ni la interacción con el botón de agregar al carrito.

### HU-05: Estabilidad visual y prevención de saltos de pantalla (Should)
**Como** visitante que interactúa con la tienda en móvil o escritorio,  
**quiero** que las imágenes, tarjetas y selectores reserven su espacio estructural desde el inicio de la carga,  
**para** evitar movimientos bruscos de la pantalla y no tocar botones equivocados de forma accidental.

### HU-06: Navegación retenida y retorno instantáneo entre catálogo y producto (Could)
**Como** comprador comparativo que entra y sale de varias prendas,  
**quiero** regresar al catálogo o volver a una prenda previamente visitada sin que vuelva a ejecutarse una carga en blanco,  
**para** continuar mi recorrido de compra de forma ágil y cómoda.

---

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Retroalimentación y transición visual inmediata al interactuar con productos y colecciones
```gherkin
Escenario: Transición inmediata al hacer clic en una tarjeta de producto desde el catálogo
  Dado que el usuario se encuentra en la grilla del catálogo visualizando productos
  Cuando hace clic o toca una tarjeta de producto
  Entonces el sistema muestra retroalimentación visual inmediata o esqueleto de destino en un tiempo menor o igual a 100 ms
  Y la interfaz no presenta pantallas congeladas ni estados inertes mientras se prepara el contenido.

Escenario: Navegación entre categorías del catálogo
  Dado que el usuario hace clic en una categoría o filtro de prendas
  Cuando se inicia la transición de ruta
  Entonces se despliega inmediatamente un esqueleto estructural representativo de la grilla y los filtros
  Y el indicador de carga contextual sustituye de inmediato al contenido previo.
```

### HU-02: Despliegue prioritario y progresivo en la ficha de detalle de producto
```gherkin
Escenario: Carga prioritaria de la información crítica de compra
  Dado que el usuario accede a la URL de detalle de un producto específico
  Cuando se resuelve la página en el navegador bajo condiciones de red 4G
  Entonces el bloque comercial crítico (nombre del producto, precio en la moneda activa, selector de talla/color y botón de compra) es visible e interactivo con LCP menor o igual a 2.2 segundos en móvil y menor o igual a 1.8 segundos en escritorio
  Y la imagen principal del producto se despliega con prioridad visual sin parpadeos.

Escenario: Manejo resiliente ante demora de variantes de color o tallas secundarias
  Dado que la consulta de tallas de un color secundario experimenta latencia
  Cuando el usuario abre la ficha del producto
  Entonces el producto muestra inmediatamente el color y talla por defecto disponibles
  Y las opciones secundarias muestran su propio estado de carga localizado sin frenar la vista principal.
```

### HU-03: Carga ágil y desacoplada del catálogo de prendas
```gherkin
Escenario: Apertura inicial del catálogo sin dependencias redundantes
  Dado que el usuario navega a la sección de catálogo
  Cuando se procesa la solicitud de la página
  Entonces la respuesta contiene únicamente los datos requeridos para la categoría, paginación y filtros solicitados
  Y el tiempo total de renderizado del catálogo (LCP) es menor o igual a 2.0 segundos en escritorio y menor o igual a 2.5 segundos en móvil
  Y se muestran como mínimo las primeras tarjetas de productos con sus nombres, precios e imágenes sin esperar módulos externos.

Escenario: Aplicación de filtros de catálogo sin recarga destructiva
  Dado que el usuario activa un filtro por talla o categoría
  Cuando se aplican los criterios de búsqueda
  Entonces la grilla actualiza los resultados en un tiempo de respuesta de interacción (INP) menor o igual a 150 ms
  Y se preserva la barra de filtros en una posición fija y visible.
```

### HU-04: Carga diferida de módulos complementarios
```gherkin
Escenario: Despliegue diferido de productos recomendados y relacionados
  Dado que la ficha de producto ha desplegado su información principal
  Cuando el usuario hace scroll hacia las secciones inferiores
  Entonces el bloque de "Productos Relacionados" y "Recomendados" muestra esqueletos temporales dedicados si los datos aún no están listos
  Y la información complementaria se integra fluidamente sin bloquear la interacción con el botón "Agregar al carrito" o "Comprar".

Escenario: Carga asíncrona de reseñas de clientes
  Dado que el producto cuenta con reseñas registradas
  Cuando la página carga el detalle inicial
  Entonces la sección de reseñas se consulta de forma independiente
  Y la calificación global y los comentarios aparecen progresivamente sin congelar el hilo principal de navegación.
```

### HU-05: Estabilidad visual y prevención de saltos de pantalla
```gherkin
Escenario: Preservación de layout en imágenes y tarjetas de catálogo y detalle
  Dado que un usuario carga el catálogo o una ficha de prenda
  Cuando las imágenes y tipografías terminan de descargarse
  Entonces el desplazamiento acumulado de diseño (CLS) es menor o igual a 0.1
  Y ningún botón, precio o enlace cambia de posición de forma abrupta bajo el cursor o dedo del usuario.
```

### HU-06: Navegación retenida y retorno instantáneo entre catálogo y producto
```gherkin
Escenario: Retorno al catálogo desde el detalle de producto
  Dado que el usuario navegó desde el catálogo hasta la ficha de un producto y presiona el botón "Atrás" del navegador
  Cuando se reabre la vista del catálogo
  Entonces la lista de productos se muestra de forma inmediata (menor a 200 ms) conservando la posición de desplazamiento y los filtros previamente seleccionados.
```

---

## 4. Prioridad MoSCoW
- **Must Have**:
  - HU-01: Retroalimentación visual inmediata (≤ 100 ms) y esqueletos contextuales en transiciones de catálogo y detalle.
  - HU-02: Carga prioritaria y progresiva del bloque de compra crítico en la ficha de producto (LCP ≤ 2.2 s móvil / ≤ 1.8 s escritorio).
  - HU-03: Carga ágil y desacoplamiento de dependencias no pertinentes en el catálogo (LCP ≤ 2.5 s móvil / ≤ 2.0 s escritorio).
- **Should Have**:
  - HU-04: Carga diferida y asíncrona de módulos complementarios (productos relacionados, recomendados y reseñas).
  - HU-05: Estabilidad visual garantizada con reserva espacial para imágenes y elementos dinámicos (CLS ≤ 0.1).
- **Could Have**:
  - HU-06: Retención de estado y retorno casi instantáneo entre catálogo y detalle de producto.
- **Won't Have (fuera de esta iteración)**:
  - Rediseño gráfico de identidad visual o cambios de maquetación no aprobados por el design system.
  - Modificación estructural de bases de datos o procedimientos almacenados del sistema ERP backend.
  - Implementación de modo PWA con navegación offline completa.

---

## 5. Fuera de Alcance
- Modificación de reglas comerciales de inventario, políticas de precios o lógica de promociones especiales.
- Modificación de la infraestructura física o proveedores de hosting del backend.
- Modificaciones al flujo de autenticación, perfil de usuario o pasarela de pago y checkout.

---

## 6. Métricas de Éxito
- **Largest Contentful Paint (LCP)**:
  - Ficha de detalle de producto: ≤ 1.8 s (Escritorio) / ≤ 2.2 s (Móvil en red 4G simulada).
  - Catálogo de productos: ≤ 2.0 s (Escritorio) / ≤ 2.5 s (Móvil en red 4G simulada).
- **Interaction to Next Paint (INP) / First Input Delay (FID)**: ≤ 150 ms ante clics en selectores de variantes, botones de filtro y paginación.
- **Cumulative Layout Shift (CLS)**: ≤ 0.1 en todas las vistas de navegación y carga de medios.
- **Tiempo de retroalimentación percibida**: Indicador visual o esqueleto activo en ≤ 100 ms tras cualquier clic de navegación hacia catálogo o detalle.
- **Tasa de retención en embudo**: Reducción estimada de al menos 25% en el abandono inmediato de visitantes entre el clic de un producto y su visualización completa.

---

## 7. Preguntas Abiertas y Supuestos de Negocio Adoptados

### Pregunta Abierta 1:
¿Es admisible para el negocio que la sección de reseñas y productos relacionados aparezca con un breve retraso progresivo (mostrando esqueletos discretos) si esto garantiza que la información de compra e imagen principal se desplieguen inmediatamente?
- **Supuesto adoptado para avance continuo**: Sí. La prioridad comercial número uno es permitir al cliente ver la prenda, precio, talla y agregarla al carrito; las opiniones y recomendaciones son complementarias y deben cargarse de forma diferida.

### Pregunta Abierta 2:
¿El catálogo necesita mantenerse sincronizado en tiempo real con las campañas y datos de la portada principal (banners, destacados de campaña de home), o debe enfocarse exclusivamente en la lista y filtros de productos?
- **Supuesto adoptado para avance continuo**: El catálogo solo debe consultar los datos pertinentes a la categoría y listado de productos solicitado. Se desliga de la consulta masiva de portada para optimizar drásticamente la respuesta.

### Pregunta Abierta 3:
¿Existe una ventana admisible de cacheo corto (ej. 30 a 60 segundos) para la información de presentación de productos en navegación, validando stock crítico al intentar agregar al carrito?
- **Supuesto adoptado para avance continuo**: Sí. Para navegación de catálogo y ficha de producto, los datos de lectura pueden servirse con frescura balanceada mediante cacheo corto, garantizando consistencia estricta en el momento del checkout.

---
Proyecto: [[KOC]]
