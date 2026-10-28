---
tags: [kelor, spec]
tipo: spec
proyecto: "Kelor Original Clothing"
estado: aprobada
fecha: 2026-10-27
---

# Spec - Rendimiento de imágenes en catálogo, vista rápida, detalle y portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|Kelor Original Clothing (índice)]]
Antecedentes: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - optimizacion-rendimiento-carga-catalogo-producto|Spec - optimizacion-rendimiento-carga-catalogo-producto]] · [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - optimizacion-avanzada-rendimiento-web|Spec - optimizacion-avanzada-rendimiento-web]]

Modo urgente: el dueño autorizó avanzar sin pausas (el cliente amenaza con cancelar; se resuelve el 2026-10-27).

## Diagnóstico y calibración epistémica

El portal desplegado en test (https://tiendafrontendtest.kelororiginalclothing.com) sigue lento por la **entrega de imágenes**, no por los datos: las transformaciones de imagen del servidor se generan en frío, de una en una, y se pierden en cada despliegue. La portada además sirve imágenes sin optimizar y no prioriza su imagen principal.

### Evidencia medida (orquestador, 2026-10-27)

| Ámbito | Medición | Valor |
|---|---|---|
| Portada móvil (Lighthouse) | Performance / FCP / LCP / TBT | 0,47 / 3,1 s / 7,7 s / 940 ms |
| Portada escritorio (Lighthouse) | Performance / LCP / CLS | 0,82 / 2,0 s / 0,15 (sección "Banner home 1") |
| Portada, imágenes de categorías | Servidas sin optimizar desde el origen externo de imágenes (JPG 1080x1350, 115-520 KB) | ~3,6 MB de ahorro posible |
| Portada móvil, imagen LCP (tile del banner) | Carga diferida y sin prioridad alta | — |
| Catálogo "blusas" (24 items), navegador | Fin de descarga de imágenes de tarjeta (ancho 384) en escalera | 1,0 / 1,9 / 2,7 / 3,6 / 4,1 / 5,0 / 5,9 / 6,8 s |
| Origen de imágenes, 6 en paralelo | Respuesta | ~0,6 s todas |
| Optimizador del servidor en frío, 6 en paralelo | Respuesta (serializada) | 0,57 / 0,88 / 1,18 / 1,57 / 1,91 / 2,30 s |
| Optimizador en caliente (caché HIT) | Respuesta por imagen | ~0,3-0,4 s |
| Formato en frío | Ancho 1920 AVIF vs ancho 828 WebP | 3,9 s vs 0,59 s |
| CDN perimetral | Estado de caché de las imágenes optimizadas | DYNAMIC (no cachea) pese a Cache-Control public max-age=31536000 |
| Despliegue | Carpeta del sitio recreada en cada deploy | caché de imágenes vacía tras cada deploy |
| Vista rápida y detalle | Piden anchos 1080-1920 px nunca generados antes | 1-4 s en frío sin mostrar nada |
| Portada | Precarga automática masiva de enlaces visibles (compra directa, catálogo por categoría) | una precarga tardó 11,5 s |
| HTML del catálogo con 24 items | Tiempo de llegada | < 1 s |

### Calibración

- `[Seguro]` El backend de datos no es el cuello de botella: el HTML del catálogo con 24 items llega en < 1 s y el origen de imágenes responde 6 imágenes en ~0,6 s.
- `[Seguro]` El optimizador de imágenes del servidor procesa en frío de forma serializada (cada imagen adicional suma ~0,3-0,4 s), lo que explica que una categoría de 5-6 items parezca rápida y una de 24 se degrade.
- `[Seguro]` La caché de imágenes del servidor se pierde en cada despliegue y el CDN no la complementa, por lo que el primer visitante tras cada deploy paga todo el coste en frío.
- `[Seguro]` Vista rápida y detalle no muestran nada mientras se genera un ancho de imagen distinto al de la tarjeta, aunque la foto de la tarjeta ya está descargada en el navegador.
- `[Probable]` La precarga masiva de la portada compite por la misma CPU del servidor y agrava la cola de transformaciones en frío.
- `[Probable]` Con caché de imágenes conservada o calentada, y con caché en CDN, el tiempo de imagen de tarjeta baja a ~0,3-0,4 s por imagen, dentro de los umbrales de esta spec.
- `[Especulando]` Parte de la percepción de lentitud del cliente proviene de visitas justo después de un despliegue (caché vacía).

### Protocolo de medición (aplica a todos los criterios)

- **En caliente**: misma URL de imagen ya generada en el servidor (respuesta con indicador de caché HIT o servida por el CDN), navegador con caché deshabilitada.
- **En frío**: primera petición de esa transformación tras un despliegue sin calentamiento.
- Tiempos medidos desde el inicio de la navegación (o desde el clic, en vista rápida) hasta el fin de descarga de la imagen, en Chrome DevTools, escritorio sin limitación y móvil con el perfil por defecto de Lighthouse. Cada criterio se valida con la mediana de 3 ejecuciones.
- Entorno: test (https://tiendafrontendtest.kelororiginalclothing.com). Categoría de referencia: "blusas" (24 items).

## 1. Objetivo

Que el comprador vea las fotos de producto sin esperas en catálogo, vista rápida, detalle y portada, también en categorías grandes (24 items) y justo después de un despliegue, para frenar el abandono y la amenaza de cancelación del cliente. Beneficiarios: compradores de la tienda y el cliente Kelor. Sin cambios visuales de diseño.

## 2. Historias de usuario y prioridad

| ID | Historia | MoSCoW | Responsable |
|---|---|---|---|
| HU-01 | Como comprador, quiero ver la foto del producto en cuanto abro la vista rápida o el detalle, para no mirar un hueco vacío mientras carga la versión grande. | Must | Desarrollo |
| HU-02 | Como comprador que entra en una categoría con muchos productos, quiero que las primeras tarjetas que veo muestren su foto primero y sin esperar a las de abajo, para empezar a elegir de inmediato. | Must | Desarrollo |
| HU-03 | Como visitante de la portada, quiero que las imágenes lleguen optimizadas y que la imagen principal cargue con prioridad, para ver la tienda completa sin esperar varios segundos en el móvil. | Must | Desarrollo |
| HU-04 | Como primer visitante tras un despliegue, quiero encontrar las imágenes principales ya preparadas, para no pagar el coste de generarlas. | Must | Desarrollo (procedimiento) + dueño (ejecución) |
| HU-05 | Como dueño, quiero que el CDN guarde las imágenes optimizadas, para que las visitas repetidas no vuelvan a cargar el servidor. | Must | Dueño (tarea operativa, sin código) |
| HU-06 | Como visitante de escritorio, quiero que la portada no salte mientras carga el banner, para no perder lo que estoy leyendo ni pulsar algo por error. | Should | Desarrollo |
| HU-07 | Como comprador, quiero que la portada no dispare cargas en segundo plano de páginas que no he pedido, para que el servidor atienda primero lo que estoy viendo. | Should | Desarrollo |
| HU-08 | Como dueño, quiero que la caché de imágenes del servidor sobreviva a los despliegues, para no depender solo del calentamiento. | Should | Dueño (tarea operativa, sin código) |
| HU-09 | Como comprador, quiero que la foto nítida de vista rápida y detalle llegue en un tiempo acotado incluso en frío, para no esperar 4 s tras un despliegue. | Could | Desarrollo |

## 3. Criterios de aceptación

### HU-01: Foto inmediata en vista rápida y detalle (Must)

```gherkin
Escenario: Vista rápida desde una tarjeta cuya foto ya se mostró
  Dado que el comprador ve una tarjeta del catálogo con su foto ya cargada
  Cuando abre la vista rápida de ese producto
  Entonces en ≤ 300 ms desde el clic se ve la foto del producto (versión de la tarjeta, ya en caché del navegador) en el espacio de la imagen principal
  Y en ningún momento el espacio de la imagen principal queda vacío o en blanco
  Y en caliente la versión nítida sustituye a la anterior en ≤ 1,5 s desde el clic
  Y la sustitución no desplaza otros elementos (CLS del modal ≤ 0,02)

Escenario: Detalle de producto abierto desde el catálogo o la vista rápida
  Dado que el comprador ya vio la foto del producto en la tarjeta o en la vista rápida
  Cuando navega al detalle del producto
  Entonces la foto principal es visible en ≤ 300 ms desde que se pinta la página de detalle
  Y en caliente la versión nítida termina de cargar en ≤ 1,5 s desde el inicio de la navegación

Escenario: Detalle abierto por enlace directo (sin foto previa en el navegador)
  Dado que el comprador abre la URL de detalle desde fuera del sitio
  Cuando la página se pinta
  Entonces el espacio de la imagen está reservado con sus proporciones finales desde el primer pintado
  Y en caliente la foto principal termina de cargar en ≤ 1,5 s en escritorio y ≤ 2,5 s en móvil (perfil Lighthouse)

Escenario: Sin cambio visual
  Dado el diseño actual de vista rápida y detalle
  Cuando se comparan capturas antes y después con la foto nítida ya cargada
  Entonces no hay diferencias de maquetación, tamaño ni recorte de la imagen
```

### HU-02: Primeras tarjetas del catálogo primero (Must)

```gherkin
Escenario: Categoría de 24 items en caliente
  Dado la categoría "blusas" con 24 items y sus imágenes de tarjeta ya generadas
  Cuando el comprador abre la categoría
  Entonces todas las tarjetas visibles en la primera pantalla muestran su foto completa en ≤ 1,5 s en escritorio y ≤ 2,5 s en móvil
  Y ninguna imagen fuera de la primera pantalla termina de cargar antes que cualquiera de las imágenes de la primera pantalla

Escenario: Categoría de 24 items en frío (tras despliegue sin calentamiento)
  Dado la categoría "blusas" sin imágenes generadas en el servidor
  Cuando el comprador abre la categoría
  Entonces las tarjetas de la primera pantalla muestran su foto completa en ≤ 3,0 s en escritorio (hoy hasta 6,8 s para el conjunto)
  Y las imágenes de la primera pantalla se solicitan antes que las de las tarjetas no visibles

Escenario: Imágenes fuera de pantalla
  Dado que el comprador no ha desplazado la página
  Cuando termina la carga inicial de la categoría
  Entonces el número de imágenes de producto solicitadas no supera las tarjetas de la primera pantalla más una fila adicional

Escenario: Categoría pequeña sin regresión
  Dado una categoría de 5-6 items
  Cuando el comprador la abre en caliente
  Entonces todas sus fotos terminan de cargar en ≤ 1,5 s en escritorio, igual o mejor que antes del cambio
```

### HU-03: Portada con imágenes optimizadas y prioridad de la imagen principal (Must)

```gherkin
Escenario: Ninguna imagen de portada sin optimizar
  Dado la portada cargada en móvil y en escritorio
  Cuando se inspeccionan las peticiones de imagen
  Entonces hay 0 peticiones de imagen del navegador directas al origen externo de imágenes (kelor2023-001-site1.htempurl.com)
  Y Lighthouse no reporta la auditoría "Sirve imágenes con tamaño adecuado / formatos modernos" con ahorro ≥ 100 KB en imágenes de categorías
  Y el peso total de imágenes transferidas en la carga inicial de la portada baja al menos 3 MB respecto a la línea base

Escenario: Imagen LCP móvil con prioridad
  Dado la portada en móvil
  Cuando se identifica el elemento LCP (tile del banner)
  Entonces esa imagen no tiene carga diferida y se solicita con prioridad alta
  Y su petición comienza antes que la de cualquier otra imagen de la portada

Escenario: Umbrales de portada en móvil (Lighthouse, perfil por defecto, en caliente)
  Dado la portada en test con imágenes ya generadas
  Cuando se ejecuta Lighthouse móvil 3 veces
  Entonces la mediana de LCP es ≤ 4,0 s (hoy 7,7 s)
  Y la mediana de Performance es ≥ 0,65 (hoy 0,47)

Escenario: Sin cambio visual en la portada
  Dado capturas de portada antes y después en 390 px y 1440 px de ancho
  Cuando se comparan con todas las imágenes cargadas
  Entonces no hay diferencias de maquetación, tamaño ni recorte
```

### HU-04: Calentamiento de imágenes tras el despliegue (Must)

```gherkin
Escenario: Procedimiento documentado y ejecutable
  Dado un despliegue nuevo en test o producción
  Cuando el dueño ejecuta el procedimiento de calentamiento descrito en el vault (o se ejecuta como paso del despliegue)
  Entonces se generan las imágenes de: portada (todas), primera pantalla de cada categoría en los anchos de tarjeta usados en móvil y escritorio, y la imagen principal de vista rápida/detalle de esos mismos productos
  Y el procedimiento termina en ≤ 10 min
  Y informa al terminar cuántas imágenes generó y cuántas fallaron

Escenario: Primer visitante tras calentar
  Dado que el calentamiento terminó sin fallos
  Cuando un visitante abre la portada y la categoría "blusas"
  Entonces ≥ 95 % de las imágenes de la primera pantalla se sirven desde caché (HIT) en la primera visita
  Y se cumplen los umbrales "en caliente" de HU-02 y HU-03

Escenario: Fallo del calentamiento
  Dado que alguna imagen falla durante el calentamiento
  Cuando termina el procedimiento
  Entonces el despliegue no se revierte ni se interrumpe el sitio
  Y el informe lista las URLs fallidas sin exponer secretos
```

### HU-05: Caché de imágenes optimizadas en el CDN (Must, tarea operativa del dueño)

```gherkin
Escenario: Regla de caché en Cloudflare para imágenes optimizadas
  Dado que el dueño configuró en Cloudflare una regla de caché para las rutas /_next/image* del dominio de test (y de producción al promover)
  Cuando se solicita dos veces la misma URL de imagen optimizada desde ubicaciones que pasan por el mismo nodo
  Entonces la segunda respuesta trae cf-cache-status: HIT
  Y la respuesta en HIT llega en ≤ 0,3 s
  Y la variante de formato servida corresponde al navegador que la pide (un navegador sin soporte del formato moderno no recibe ese formato)

Escenario: Registro de la tarea
  Dado que la regla está activa
  Cuando se cierra la tarea
  Entonces queda anotada en el vault (Operaciones) con fecha, dominio y comprobación realizada, sin credenciales
```

### HU-06: Portada sin saltos en escritorio (Should)

```gherkin
Escenario: CLS de escritorio
  Dado la portada en escritorio (Lighthouse, 3 ejecuciones)
  Cuando carga la sección "Banner home 1"
  Entonces la mediana de CLS es ≤ 0,1 (hoy 0,15)
  Y la mediana de CLS móvil es ≤ 0,1
  Y la apariencia final del banner es idéntica a la actual
```

### HU-07: Sin precarga masiva en la portada (Should)

```gherkin
Escenario: Carga de la portada sin interacción
  Dado que el visitante abre la portada y no interactúa durante 10 s
  Cuando se inspeccionan las peticiones de red
  Entonces no se realizan precargas de rutas de compra directa (?buyNow=1)
  Y el número de precargas automáticas de otras rutas es ≤ 3
  Y ninguna precarga se inicia antes de que termine de cargar la imagen LCP

Escenario: Navegación sigue funcionando
  Dado que el visitante pulsa un enlace de categoría o de compra directa en la portada
  Cuando se completa la navegación
  Entonces llega a la misma página y estado que antes del cambio
  Y aparece retroalimentación visual en ≤ 100 ms desde el clic (criterio heredado de la spec de catálogo y producto)
```

### HU-08: Caché de imágenes conservada entre despliegues (Should, tarea operativa del dueño)

```gherkin
Escenario: Despliegue que conserva la caché de imágenes
  Dado que el procedimiento de despliegue fue ajustado por el dueño para conservar la caché de imágenes del servidor (.next/cache)
  Cuando se despliega una versión nueva sin cambios en las imágenes de origen
  Entonces la primera petición a una imagen generada antes del despliegue responde como HIT
  Y el despliegue sigue terminando sin errores y la versión nueva queda activa
```

### HU-09: Foto nítida acotada en frío en vista rápida y detalle (Could)

```gherkin
Escenario: Vista rápida en frío
  Dado un producto cuya imagen grande no se ha generado
  Cuando el comprador abre la vista rápida
  Entonces se cumple el criterio de foto visible en ≤ 300 ms de HU-01
  Y la versión nítida llega en ≤ 2,5 s desde el clic (hoy 1-4 s)
```

## 4. Prioridad MoSCoW (resumen)

- **Must**: HU-01, HU-02, HU-03, HU-04, HU-05 (operativa del dueño).
- **Should**: HU-06, HU-07, HU-08 (operativa del dueño).
- **Could**: HU-09.
- **Won't (esta iteración)**: rediseño visual; cambio de proveedor de hosting o de CDN; reprocesar o resubir las imágenes originales en su origen.

## 5. Fuera de alcance

- Backend (ASP.NET), base de datos, procedimientos almacenados y migraciones.
- Cambios visuales de diseño, maquetación, recortes o proporciones de imagen.
- Contratos de API y datos del catálogo (el HTML ya llega en < 1 s).
- Modificar las imágenes originales en el servidor de origen de imágenes.
- Configuración de Cloudflare y del procedimiento de despliegue como código: son tareas operativas del dueño (HU-05, HU-08); desarrollo solo documenta qué configurar.
- Otras páginas (checkout, cuenta, carrito) salvo que reutilicen los mismos componentes de imagen.

## 6. Métricas de éxito

Medidas en test con el protocolo descrito (mediana de 3 ejecuciones).

| Métrica | Línea base | Objetivo |
|---|---|---|
| Vista rápida: foto visible desde el clic | 1-4 s sin nada en frío | ≤ 300 ms (frío y caliente) |
| Vista rápida/detalle: foto nítida en caliente | no medido | ≤ 1,5 s |
| Catálogo 24 items: fotos de primera pantalla, caliente (escritorio) | escalera hasta 6,8 s | ≤ 1,5 s |
| Catálogo 24 items: fotos de primera pantalla, frío (escritorio) | escalera hasta 6,8 s | ≤ 3,0 s |
| Portada: peticiones de imagen directas al origen externo | todas las de categorías | 0 |
| Portada: peso de imágenes en carga inicial | línea base Lighthouse 2026-10-27 | −3 MB o más |
| Portada móvil LCP / Performance | 7,7 s / 0,47 | ≤ 4,0 s / ≥ 0,65 |
| Portada escritorio CLS | 0,15 | ≤ 0,1 |
| Precargas automáticas de la portada en 10 s sin interacción | masivas (una de 11,5 s) | ≤ 3 y 0 de compra directa |
| Imágenes en HIT para el primer visitante tras deploy + calentamiento | ~0 % | ≥ 95 % de la primera pantalla |
| cf-cache-status en segunda petición a /_next/image | DYNAMIC | HIT |

## 7. Preguntas abiertas (con respuesta por defecto adoptada; el dueño no se consulta hoy)

1. **¿Es aceptable que, durante ≤ 1,5 s, la vista rápida y el detalle muestren la foto de la tarjeta (menor resolución) antes de la nítida?** Por defecto: sí; es la misma foto y no cambia el diseño.
2. **¿Qué cubre el calentamiento?** Por defecto: portada completa, primera pantalla de cada categoría activa (anchos de tarjeta de móvil y escritorio) y la imagen principal de vista rápida/detalle de esos productos. Ampliable si el tiempo es ≤ 10 min.
3. **¿Quién ejecuta el calentamiento?** Por defecto: el dueño, inmediatamente después de cada despliegue, mediante el procedimiento documentado en el vault; si el despliegue puede invocarlo sin riesgo, se integra como paso final no bloqueante.
4. **¿Se acepta servir un formato de imagen moderno menos costoso de generar si la diferencia visual no es apreciable?** Por defecto: sí, siempre que las capturas antes/después no muestren diferencias apreciables a tamaño de pantalla (decisión técnica para el ADR).
5. **¿El dueño tiene acceso a Cloudflare y a la configuración de despliegue para HU-05 y HU-08 hoy?** Por defecto: sí; si no, HU-04 (calentamiento) es la mitigación mínima y HU-05/HU-08 pasan a pendientes.
6. **¿Se aplica igual en producción?** Por defecto: sí, con los mismos umbrales, tras validar en test.

Spec lista para aprobación del dueño (aprobada de antemano por modo urgente --no-pause).
