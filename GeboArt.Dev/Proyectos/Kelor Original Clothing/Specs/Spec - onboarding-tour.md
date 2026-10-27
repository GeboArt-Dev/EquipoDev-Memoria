---
tags: [kelor, spec]
origen: "docs/specs/onboarding-tour.md"
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Spec: Tour guiado de bienvenida (onboarding-tour)

## Diagnóstico del estado actual

- [Seguro] Conviven **dos tours independientes**:
  - Tour "de primera visita" (`frontend/components/GuidedTour.tsx`, cargado por `components/ui/LazyGuidedTour.tsx` en `app/[locale]/layout.tsx`): un único paso centrado con el texto fijo en inglés "Welcome to Kelor Original Clothing! Let us show you around our new catalog and features." No define textos para los botones, así que la librería muestra sus valores por defecto en inglés ("Last"). Esto es lo que aparece en la captura del dueño.
  - Tour "manual" (`src/providers/TourProvider.tsx` + `components/ui/GuidedTour.tsx`): se lanza desde el menú del icono de globo del header (`components/LocaleMenu.tsx`, botón "Tour Guiado") y desde un botón flotante "¿Cómo comprar?" que aparece tras 2 minutos de inactividad. Todos sus textos están fijos en español ("Atrás", "Siguiente", "Finalizar", "Omitir", "Cerrar", contenidos de los pasos, "Tour Guiado", "Aprende cómo usar la tienda", "Iniciar tour").
- [Seguro] Ninguno de los dos usa el diccionario de i18n (`lib/dictionaries.ts`, idiomas base `es` y `en`, `defaultLocale = "es"`; los idiomas activos se cargan desde la configuración pública del backend).
- [Seguro] La marca de "tour visto" se guarda en el navegador con las claves `kelor-tour-seen` y `kelor_guided_tour_dismissed`; si existe, el tour de primera visita no vuelve a cargarse y no hay ninguna forma en la interfaz de revertirlo.
- [Seguro] El tour manual de la portada solo tiene un paso (icono del carrito). El identificador `tour-cart-icon` está repetido en varios botones del header (escritorio, móvil y carrito flotante).
- [Probable] Los pasos de ficha de producto nunca se muestran: se activan si la ruta contiene `/product/`, pero la ficha real está en `/{locale}/{slug}/{codigo}`.
- [Seguro] El "GlobalIcon" del header es el botón con `GlobeIcon` de `LocaleMenu.tsx`, cuyo desplegable contiene Tema, Idioma, Moneda y el bloque "Tour Guiado" (botón de lanzamiento, no interruptor).

## 1. Objetivo

Que quien visita la tienda por primera vez reciba un recorrido de varios pasos por las secciones clave (búsqueda, categorías, favoritos, cuenta, carrito, preferencias), en el idioma con el que cargó la web. Además, cualquier visitante podrá encender o apagar el tour desde el menú del icono de globo del header y volver a verlo cuando quiera. Beneficiarios: visitantes nuevos (orientación) y dueño de la tienda (más clientes que llegan al carrito).

## 2. Historias de usuario y 3. Criterios de aceptación

### HU-1: Un único tour de varios pasos por las secciones clave — **Must**

Como visitante nuevo, quiero un recorrido guiado de varios pasos que me señale las secciones principales de la tienda, para saber dónde buscar, guardar y comprar prendas.

Pasos del tour general, en este orden. Los elementos existen hoy en el header según `SiteHeader.tsx`:

| # | Elemento señalado | Mensaje (intención) |
|---|---|---|
| 1 | Centro de pantalla (sin elemento) | Bienvenida a Kelor Original Clothing |
| 2 | Buscador | Busca prendas por nombre o categoría |
| 3 | Menú de categorías del header | Explora las colecciones |
| 4 | Icono de favoritos | Guarda las prendas que te gustan |
| 5 | Icono/menú de cuenta | Inicia sesión o regístrate para ver pedidos y notificaciones |
| 6 | Icono del carrito | Revisa tu carrito y finaliza la compra |
| 7 | Icono de globo (GlobalIcon) | Cambia idioma, moneda, tema, y activa o desactiva este tour |

```gherkin
Escenario: El tour general recorre los 7 pasos
  Dado un visitante con el tour activado en una página de la tienda
  Cuando el tour se inicia
  Entonces se muestra el paso 1 de 7 y un indicador de progreso "1/7" (o equivalente traducido)
  Y al pulsar "Siguiente" 6 veces se recorren los pasos 2 a 7 en el orden de la tabla
  Y cada paso del 2 al 7 resalta exactamente un elemento visible del header

Escenario: Solo existe un tour en pantalla
  Dado cualquier visitante en cualquier página
  Cuando el tour se inicia por cualquier vía (primera visita, interruptor, botón de ayuda)
  Entonces se muestra como máximo 1 popover de tour a la vez
  Y no vuelve a aparecer el mensaje "Welcome to Kelor Original Clothing! Let us show you around our new catalog and features." con un único paso

Escenario: Elemento no visible en el dispositivo
  Dado un visitante en un ancho de pantalla donde un elemento de un paso no es visible (por ejemplo, buscador colapsado en móvil)
  Cuando el tour llega a ese paso
  Entonces el paso se omite y el tour continúa con el siguiente paso visible
  Y el indicador de progreso refleja solo los pasos mostrados
  Y el tour no se queda bloqueado ni muestra un popover sin elemento resaltado (salvo el paso 1)

Escenario: Navegación entre pasos
  Dado el tour en el paso N, con N entre 2 y 7
  Cuando el visitante pulsa "Anterior"
  Entonces se muestra el paso N-1
  Y en el paso 1 no se muestra el botón "Anterior"
  Y en el último paso el botón principal dice "Finalizar" en lugar de "Siguiente"
```

### HU-2: Tour en la ficha de producto — **Should**

Como visitante que abre una prenda, quiero un recorrido por la ficha de producto, para entender cómo elegir color y talla y añadir al carrito.

Pasos: galería de fotos, selector de color, selector de talla, botón "Añadir al carrito" e icono del carrito.

```gherkin
Escenario: Tour contextual en ficha de producto
  Dado un visitante con el tour activado en una URL de ficha de producto (/{locale}/{slug}/{codigo})
  Cuando el tour se inicia
  Entonces se muestran los 5 pasos de producto en el orden indicado
  Y cada paso resalta el elemento correspondiente de la ficha

Escenario: Ficha sin selector de color o talla
  Dado una prenda que no tiene selector de color o de talla visible
  Cuando el tour llega a ese paso
  Entonces el paso se omite sin bloquear el tour
```

### HU-3: Textos y botones del tour en el idioma de la web — **Must**

Como visitante, quiero que el tour y sus botones aparezcan en el idioma con el que cargué la web, para entenderlo sin cambiar de idioma.

```gherkin
Escenario: Tour en español
  Dado un visitante en una URL con prefijo /es
  Cuando se muestra cualquier paso del tour
  Entonces el contenido de los pasos está en español
  Y los botones dicen "Anterior", "Siguiente", "Omitir tour", "Cerrar" y "Finalizar" (en el último paso)
  Y el indicador de progreso está en español
  Y no aparece ninguna palabra de la interfaz del tour en inglés (por ejemplo "Next", "Back", "Last", "Skip", "Close")

Escenario: Tour en inglés
  Dado un visitante en una URL con prefijo /en
  Cuando se muestra cualquier paso del tour
  Entonces el contenido de los pasos está en inglés
  Y los botones dicen "Back", "Next", "Skip tour", "Close" y "Finish" (en el último paso)
  Y no aparece ninguna palabra de la interfaz del tour en español

Escenario: Cambio de idioma
  Dado un visitante que ha visto el tour en un idioma
  Cuando cambia el idioma desde el menú del icono de globo y vuelve a iniciar el tour
  Entonces todos los textos del tour aparecen en el nuevo idioma sin recargar manualmente la página

Escenario: Idioma activo sin traducción propia
  Dado un idioma activo en la configuración de la tienda distinto de es y en
  Cuando se muestra el tour
  Entonces sus textos aparecen en el idioma por defecto de la tienda (es)
  Y ningún texto aparece vacío ni como clave técnica (por ejemplo "tour.step1.title")

Escenario: Textos de ayuda relacionados también traducidos
  Dado un visitante en /en
  Cuando abre el menú del icono de globo o aparece el botón flotante de ayuda
  Entonces la etiqueta del interruptor del tour, su descripción, su etiqueta accesible y el texto del botón flotante de ayuda están en inglés
  Y en /es esos mismos textos están en español
```

### HU-4: Interruptor de encendido/apagado del tour en el menú del icono de globo — **Must**

Como visitante, quiero un interruptor dentro del menú del icono de globo del header para activar o desactivar el tour, para volver a verlo cuando quiera aunque conserve las cookies o el almacenamiento del navegador.

```gherkin
Escenario: El interruptor existe y muestra su estado
  Dado un visitante en cualquier página de la tienda, en escritorio o móvil
  Cuando abre el menú del icono de globo del header
  Entonces ve una fila "Tour guiado" (o "Guided tour" en /en) junto a Tema, Idioma y Moneda
  Y la fila contiene un interruptor con 2 estados visibles: activado y desactivado
  Y el interruptor expone su estado a lectores de pantalla (activado/desactivado) con una etiqueta en el idioma de la web

Escenario: Encender el interruptor relanza el tour
  Dado un visitante que ya vio o cerró el tour y tiene el interruptor desactivado
  Cuando activa el interruptor
  Entonces el menú del icono de globo se cierra
  Y el tour se inicia desde el paso 1 en un máximo de 1 segundo
  Y esto ocurre aunque el navegador conserve las marcas anteriores de "tour visto"

Escenario: Apagar el interruptor detiene el tour
  Dado un visitante con el interruptor activado
  Cuando lo desactiva
  Entonces ningún tour se inicia automáticamente al recargar ni al navegar a otras páginas
  Y si el tour estaba en curso, se cierra

Escenario: Persistencia del estado
  Dado un visitante que deja el interruptor en un estado (activado o desactivado)
  Cuando recarga la página, navega a otra página o cierra y vuelve a abrir el navegador en el mismo dispositivo
  Entonces el interruptor muestra el mismo estado que dejó

Escenario: Terminar u omitir el tour actualiza el interruptor
  Dado un visitante con el tour en curso
  Cuando pulsa "Finalizar", "Omitir tour" o "Cerrar"
  Entonces el tour se cierra
  Y el interruptor pasa a estado desactivado
  Y el tour no vuelve a iniciarse automáticamente en visitas posteriores mientras siga desactivado

Escenario: Navegador sin almacenamiento disponible
  Dado un navegador que bloquea el almacenamiento local (por ejemplo, navegación privada restringida)
  Cuando el visitante usa el interruptor
  Entonces el tour se inicia o se detiene según la acción, durante la visita actual
  Y la página no muestra errores ni deja de funcionar
```

### HU-5: Comportamiento por defecto para primeros visitantes — **Must**

Como visitante que entra por primera vez, quiero que el tour se inicie solo una vez sin bloquear la carga de la tienda, para orientarme sin tener que buscarlo.

```gherkin
Escenario: Primera visita
  Dado un visitante sin ninguna preferencia de tour guardada en su navegador
  Cuando carga cualquier página de la tienda distinta del carrito o checkout
  Entonces el interruptor del tour está activado por defecto
  Y el tour se inicia automáticamente en un máximo de 5 segundos tras cargar la página
  Y el contenido de la página se puede ver antes de que aparezca el tour

Escenario: Primera visita en carrito o checkout
  Dado un visitante sin preferencia de tour guardada
  Cuando su primera página es el carrito, el checkout o un enlace de carrito compartido
  Entonces el tour no se inicia automáticamente en esa página
  Y se inicia automáticamente en la siguiente página elegible que visite

Escenario: Segunda visita tras completar u omitir
  Dado un visitante que finalizó, omitió o cerró el tour
  Cuando vuelve a la tienda en el mismo dispositivo
  Entonces el tour no se inicia automáticamente
  Y puede volver a verlo activando el interruptor (HU-4)

Escenario: Visitantes con la marca antigua de "tour visto"
  Dado un visitante que ya tiene guardada la marca del tour anterior (kelor-tour-seen o kelor_guided_tour_dismissed)
  Cuando visita la tienda tras el despliegue
  Entonces el interruptor aparece desactivado y el tour no se inicia automáticamente
```

### HU-6: Botón flotante de ayuda por inactividad coherente con el interruptor — **Should**

Como visitante, quiero que el botón flotante "¿Cómo comprar?" respete mi preferencia y mi idioma, para no recibir ofertas de ayuda que desactivé.

```gherkin
Escenario: Botón flotante con el tour desactivado
  Dado un visitante con el interruptor del tour desactivado
  Cuando permanece 2 minutos sin interactuar
  Entonces no aparece el botón flotante de ayuda

Escenario: Botón flotante con el tour activado
  Dado un visitante con el interruptor activado y sin el tour en curso
  Cuando permanece 2 minutos sin interactuar
  Entonces aparece el botón flotante con el texto en el idioma de la web
  Y al pulsarlo se inicia el tour desde el paso 1
```

### HU-7: Tour usable con teclado y en móvil — **Should**

Como visitante que navega con teclado o desde el móvil, quiero controlar el tour sin ratón y sin que tape la página permanentemente, para poder cerrarlo y seguir comprando.

```gherkin
Escenario: Cierre con teclado
  Dado el tour en curso
  Cuando el visitante pulsa la tecla Escape
  Entonces el tour se cierra con el mismo efecto que "Cerrar" (HU-4)

Escenario: Botones accesibles en móvil
  Dado el tour en curso en una pantalla de 360 px de ancho
  Entonces el popover cabe completo dentro de la pantalla
  Y cada botón del tour tiene un área táctil mínima de 44x44 px
```

## 4. Resumen de prioridad MoSCoW

| Historia | Prioridad |
|---|---|
| HU-1 Tour general de varios pasos (único tour) | Must |
| HU-2 Tour de ficha de producto | Should |
| HU-3 Textos y botones traducidos | Must |
| HU-4 Interruptor en el menú del icono de globo, persistente | Must |
| HU-5 Comportamiento por defecto para primeros visitantes | Must |
| HU-6 Botón flotante coherente con el interruptor e idioma | Should |
| HU-7 Accesibilidad de teclado y móvil | Should |
| Sincronizar la preferencia del tour con la cuenta del cliente entre dispositivos | Won't |

## 5. Fuera de alcance

- Guardar la preferencia del tour en la cuenta del cliente o sincronizarla entre dispositivos o navegadores. La preferencia es por navegador.
- Tours de checkout, perfil de cuenta, pedidos o favoritos (páginas internas distintas del header y la ficha de producto).
- Editar los textos del tour desde un panel de administración o desde el backend.
- Traducciones a idiomas distintos de español e inglés.
- Analítica o eventos de medición nuevos, salvo que el dueño los pida (ver Preguntas abiertas).
- Rediseñar visualmente el menú del icono de globo más allá de añadir el interruptor.
- Traducir los demás textos fijos del menú del icono de globo (Tema, Idioma, Moneda). Ya alternan es/en por código y no forman parte de esta necesidad.

## 6. Métrica de éxito

- 0 textos de la interfaz del tour (contenido, botones, progreso, interruptor, botón flotante) en un idioma distinto del de la URL, verificado por QA en `/es` y `/en` recorriendo el 100 % de los pasos.
- El 100 % de los pasos del tour general (7) se muestran o se omiten correctamente en escritorio (≥ 1280 px) y en móvil (360 px), sin bloqueos.
- En 10 de 10 pruebas de QA, activar el interruptor relanza el tour en ≤ 1 s, también con las marcas antiguas de "tour visto" presentes.
- El estado del interruptor persiste en 10 de 10 recargas y reaperturas del navegador.
- En un navegador sin datos guardados, el tour se inicia automáticamente en ≤ 5 s en el 100 % de las pruebas en páginas elegibles, y en 0 % en carrito o checkout.
- Como máximo 1 tour visible a la vez en el 100 % de las pruebas.
- [Especulando] Tasa de finalización del tour ≥ 30 % de los primeros visitantes que lo inician. Solo se puede medir si se aprueba la instrumentación (Pregunta abierta 6).

## 7. Preguntas abiertas y decisiones asumidas

El dueño autorizó avanzar sin pausa. Cada pregunta lleva la decisión por defecto que se tomó y se puede revisar.

1. **¿Qué significa "encendido" en el interruptor?** Decisión asumida: activado significa que el tour está pendiente y se lanza. Encenderlo desde el menú inicia el tour de inmediato. Finalizar, omitir o cerrar el tour lo deja desactivado automáticamente, para que no se repita en cada visita. [Probable] Es la interpretación más coherente con "permitir volver a verlo".
2. **¿Se mantiene el botón flotante "¿Cómo comprar?" por inactividad?** Decisión asumida: se mantiene (Should), traducido, y solo se muestra si el interruptor está activado.
3. **¿En qué páginas se inicia solo en la primera visita?** Decisión asumida: en cualquier página de la tienda salvo carrito, checkout y enlaces de carrito compartido, para no interrumpir una compra en curso.
4. **¿Ven el nuevo tour los visitantes que ya tienen la marca antigua?** Decisión asumida: no se les lanza solo; pueden activarlo con el interruptor.
5. **Diccionarios remotos:** [Seguro] el diccionario se pide primero al backend (`api/public/i18n/{locale}`). [Probable] Ese diccionario no incluye textos del tour. Decisión asumida: si faltan textos del tour en el diccionario remoto, se usan los textos locales del mismo idioma, nunca los de otro idioma.
6. **¿Se quiere medir inicio, finalización y abandono del tour?** Decisión asumida: no en esta iteración (fuera de alcance). La métrica de tasa de finalización queda condicionada a esa aprobación.
7. **Redacción final de los textos de cada paso:** Decisión asumida: el equipo propone los textos a partir de la columna "Mensaje (intención)" de HU-1 y HU-2, en español e inglés. El dueño puede ajustarlos en la revisión de QA.
8. **¿Debe mencionarse WhatsApp o el canal de compra asistida en el tour?** Decisión asumida: no en esta iteración. El tour se limita a los elementos del header y la ficha de producto.

Spec lista para aprobación del dueño

---
Proyecto: [[KOC]]
