---
tags: [kelor-original-clothing, spec]
---
# Spec - Eliminar sección Recomendados superior

[[Kelor Original Clothing]]

## 1. Objetivo
Resolver la redundancia visual de contenido en la página de inicio (home) de la tienda eliminando la primera sección "RECOMENDADOS" ubicada inmediatamente debajo de "Más vendidos", beneficiando a las compradoras con una navegación más limpia y jerarquizada sin duplicidad de recomendaciones de producto.

## 2. Historias de usuario

### Historia 1: Navegación de portada sin sección Recomendados redundante
Como compradora que visita la página de inicio de la tienda web, quiero ver la sección de "Más vendidos" sucedida directamente por los elementos editoriales y no por un primer bloque duplicado de recomendados, para explorar el catálogo con menor fatiga cognitiva y mayor claridad visual.

### Historia 2: Preservación del showcase principal de Recomendados
Como compradora que recorre la página de inicio hasta la zona previa a los beneficios comerciales, quiero disponer de la vitrina destacada "RECOMENDADOS" con su ordenamiento por calificación y reseñas, para descubrir productos sugeridos de alto rendimiento comercial antes de abandonar la portada.

## 3. Criterios de aceptación (Gherkin)

### Escenario 1: Eliminación de la sección Recomendados inmediatamente posterior a Más vendidos
- **Dado** que un usuario accede a la página de inicio de la tienda (`/es` o `/en`),
- **Cuando** visualiza el bloque de productos correspondiente a "Más vendidos" (`BestSellersShowcase`),
- **Entonces** inmediatamente debajo no debe renderizarse ninguna sección ni encabezado con título "Recomendados" ("Recommended"),
- **Y** la secuencia visual debe transicionar fluidamente hacia el bloque editorial subsiguiente (`ExclusiveProductShowcase`) respetando la separación vertical definida (`gap` / márgenes responsivos).

### Escenario 2: Preservación intacta de la segunda sección Recomendados
- **Dado** que un usuario navega por la portada pasando el bloque editorial (`ExclusiveProductShowcase`),
- **Cuando** alcanza la zona inferior anterior a los beneficios de compra (`TrustShowcase`),
- **Entonces** debe visualizarse de forma íntegra y funcional la sección "RECOMENDADOS" (`RecommendedShowcase`),
- **Y** dicha sección debe mantener su título, descripción, enlace hacia catálogo filtrado (`?section=recommended`) y hasta 10 productos sugeridos con sus respectivas tarjetas, precios, variantes y enlaces operativos.

### Escenario 3: Coherencia multilingüe
- **Dado** que el usuario alterna el idioma de la tienda entre español (`/es`) e inglés (`/en`),
- **Cuando** se inspecciona la portada en ambos idiomas,
- **Entonces** en ninguno de los dos idiomas debe mostrarse la primera sección de recomendados tras "Más vendidos" / "Best sellers",
- **Y** en ambos idiomas la segunda vitrina de recomendados debe mostrarse con sus textos traducidos correspondientes ("Recomendados" en `es`, "Recommended" en `en`).

### Escenario 4: Integridad de layout y ausencia de regresiones visuales
- **Dado** que se elimina la primera sección de recomendados,
- **Cuando** se visualiza la página en resoluciones móviles (desde 360px), tablets (768px) y escritorio (1024px a 1500px),
- **Entonces** el espaciado vertical entre secciones no debe presentar colapsos ni márgenes dobles (Cumulative Layout Shift CLS ≤ 0.05),
- **Y** no deben generarse contenedores DOM vacíos ni elementos invisibles con altura residual en el árbol de renderizado.

### Escenario 5: Preservación de SEO y datos estructurados
- **Dado** que se ajusta la composición de la portada,
- **Cuando** se genera el marcado Schema.org (`ItemList` / JSON-LD) y los metadatos de la página,
- **Entonces** la disponibilidad de productos destacados para SEO y los metadatos generales deben preservarse sin errores de ejecución ni desajustes estructurales.

## 4. Prioridad MoSCoW
- **Must**:
  - Eliminar la primera sección "RECOMENDADOS" posicionada inmediatamente tras "Más vendidos".
  - Mantener activa, visible y completamente operativa la segunda sección "RECOMENDADOS" (`RecommendedShowcase`).
  - Asegurar consistencia visual y layout responsivo sin saltos ni espacios residuales.
- **Should**:
  - Validar que la preparación de datos en servidor (`prepareHomePageData`) no ejecute transformaciones innecesarias ni pase colecciones huérfanas si la vista ya no las consume.
- **Could**:
  - Reutilizar el hook o utilitario de deduplicación visual para asegurar que ningún producto de la vitrina conservada colisione con el bloque editorial contiguo.
- **Won't**:
  - No se modifica el algoritmo de sugerencias ni la consulta al backend de recomendados.
  - No se altera la estructura ni el contenido de las secciones "Novedades", "Más vendidos", "Campaña limitada" o "Beneficios comerciales".
  - No se modifican páginas internas del catálogo ni la ficha de producto.

## 5. Fuera de alcance
- Modificaciones en la vitrina de categorías superiores o banners principales.
- Alteraciones a la lógica de autenticación, carrito o tracking de eventos en el backend.
- Cambios de diseño en las tarjetas de producto (`ProductCard`).

## 6. Métrica de éxito
- **Conteo de secciones**: 1 sola sección con encabezado "Recomendados" ("Recommended") en el DOM de la página de inicio (reducción de 2 a 1, verificable en 100% de las pruebas automatizadas).
- **Estabilidad visual**: Cumulative Layout Shift (CLS) ≤ 0.05 en portada tras la carga de datos.
- **Cobertura funcional**: 100% de los escenarios de aceptación en Gherkin aprobados en suites de tests E2E y pruebas de regresión visual.

## 7. Preguntas abiertas
- *Ninguna regla de negocio pendiente:* el requerimiento define de forma inequívoca la supresión estricta de la primera sección y la preservación intacta de la segunda.

---
Spec lista para aprobación del dueño.
