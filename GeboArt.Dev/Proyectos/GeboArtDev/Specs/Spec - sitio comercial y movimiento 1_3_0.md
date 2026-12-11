---
tipo: spec
proyecto: GeboArtDev
version_objetivo: tema geboartdev 1.3.0 (MINOR) + plugin geboartdev-core (sin cambio de versión salvo que el ADR lo requiera)
estado: pendiente-de-aprobacion-del-dueno
fecha: 2026-12-11
autor: product-owner
tags: [GeboArtDev, spec]
---

# Spec - sitio comercial y movimiento (1.3.0)

Proyecto: [[GeboArtDev]] · Insumos: [[Propuesta consolidada - sitio comercial y movimiento 2026-12]] (sección "Decisiones (2026-12-11)") · [[Diagnostico comercial sitio 2026-12]] · [[Direccion de arte - comercial y movimiento 2026-12]] · [[Copy - sitio v4 escaneable]] · [[Proyectos/GeboArtDev/design-system/MASTER|MASTER]] · Dependencia: `Estrategia/Precios y plazos LATAM 2026-12.md` (strategy-consultant; **no existe aún a 2026-12-11**)

## 1. Objetivo

La portada no vende: habla de un problema técnico a un público que en buena parte viene a comprar otra cosa, esconde la prueba real (6 sitios vivos) tras enlaces caídos y maquetas, no tiene precios en los paquetes principales, carece de movimiento y acumula 1.114 palabras visibles [Seguro, Diagnóstico §1 y Copy v4 §1]. La 1.3.0 convierte Inicio y Servicios en un sitio comercial, escaneable y con movimiento accesible, con un mensaje **agnóstico de tecnología** (web, apps, software a medida, llevar a producción lo hecho con IA; WordPress es una herramienta más), para tres visitantes: pyme, agencia y empresa que lleva IA a producción.

Decisiones vinculantes (2026-12-11) [Seguro]: D1 estilo A "producto sobrio" + galería de casos de B · D2 mensaje agnóstico, no centrado en WordPress · D3 precios "desde" y plazos según propuesta LATAM, con aprobación del dueño antes de publicar · D4 franja de tecnologías en movimiento SÍ (enmienda MASTER §8) · D5 portada solo con los 6 sitios vivos.

## 2. Historias de usuario, criterios y prioridad

Definiciones comunes:
- **Palabras visibles:** conteo con herramienta automatizada, acordeones cerrados, incluye botones, chips, resúmenes de acordeón y rótulos; excluye cabecera, pie y barra de anclas (criterio de Copy v4 §1).
- **Viewports de referencia:** escritorio 1440×900, móvil 390×844; responsive verificado también a 320, 768 y 1024 px.
- **3 modos:** oscuro, medio y claro (`data-theme`).
- **Sitios vivos (6):** OftalmologiaRD, Andamios Dominicanos, ConstruccionesFF, Gilc.do, Payportinc, Iván De León Sax. **En desarrollo (3):** CheckIn, Smart Logic Solutions, Kelor. **Retirados (6):** KOMFORK, Llanesarias, ContactAmerica, PwnedDRSecurity, TeteCreativa.com, RogalConstruction [Seguro, Diagnóstico §1.3].

### HU-01 Hero con propuesta clara en 5 s y collage real (Must)
Como **dueño de pyme**, quiero entender en 5 segundos qué ofrece el sitio, para quién y qué hago ahora, para decidir si sigo leyendo.

- **E1 (prueba de 5 s):** Dado el hero en 1440×900 y en 390×844, cuando se muestra 5 s a al menos 5 personas del público objetivo (pyme, agencia o empresa) sin contexto previo, entonces al menos 4 de 5 responden correctamente qué se ofrece, para quién y cuál es la acción siguiente.
- **E2 (contenido mínimo):** Dado el hero, cuando se mide, entonces el H1 tiene ≤10 palabras, el subtítulo ≤20 palabras, el total visible del hero ≤45 palabras, y H1, subtítulo, CTA primario, CTA secundario y al menos 1 captura real son visibles sin scroll en ambos viewports.
- **E3 (agnóstico):** Dado el H1 y el subtítulo, cuando se revisan, entonces nombran el tipo de trabajo (web, apps, software a medida o llevar a producción lo hecho con IA) y a los públicos, y **no** contienen la palabra "WordPress" ni la jerga "Forward Deployed Engineer" como titular.
- **E4 (collage):** Dado el hero, cuando se renderiza, entonces el visual principal es un collage de 2 o 3 capturas reales de sitios vivos en marcos de navegador; 0 capturas de maquetas, de sitios retirados o de interfaces ilustrativas como pieza principal.
- **E5 (confianza):** Dada la fila de confianza, cuando se publica, entonces solo contiene cifras ya aprobadas (+10 años, número de sitios en línea recontado el día de publicar) y ningún logo, testimonio ni nombre de cliente.

### HU-02 Enrutador "¿Qué necesitas?" (Must)
Como **visitante de cualquiera de los 3 tipos**, quiero elegir mi caso en un solo clic, para llegar a la oferta que me corresponde sin leer toda la portada.

- **E1:** Dada la portada, cuando cargo la página, entonces la sección "¿Qué necesitas?" es la segunda o tercera sección (inmediatamente después del hero o de la franja de tecnologías) y muestra exactamente 3 tarjetas: pyme, agencia, producción e IA.
- **E2:** Dada una tarjeta del enrutador, cuando la activo con ratón, toque o teclado (Enter), entonces navego a su página o ancla de destino, existente y con respuesta 200; 0 tarjetas sin destino.
- **E3:** Dado el enrutador, cuando se mide, entonces tiene ≤45 palabras visibles y cada tarjeta tiene un único destino.
- **E4:** Dada una pulsación sobre una tarjeta, cuando ocurre, entonces se registra un evento de analítica que identifica cuál de las 3 tarjetas se usó.

### HU-03 Paquetes con precio "desde" y plazo (Must, bloqueada para publicación por dependencia)
Como **pyme o empresa**, quiero ver un precio de referencia y un plazo por paquete, para saber si está a mi alcance antes de contactar.

- **E1:** Dado cada paquete visible en Inicio y en Servicios, cuando se renderiza, entonces muestra nombre, para quién (1 línea), precio "desde" (o precio fijo ya aprobado), plazo de referencia y un botón.
- **E2 (fuente única):** Dado un precio o plazo, cuando se publica, entonces su valor coincide exactamente con `Estrategia/Precios y plazos LATAM 2026-12.md` en estado aprobado por el dueño; 0 valores fuera de ese documento o de los precios ya aprobados (SEO US$700/mes, SEM US$600/mes, WEBSAFE US$650/mes).
- **E3 (sin aprobación):** Dado que el dueño no ha aprobado un precio o plazo, cuando se prepara la publicación de la 1.3.0, entonces la publicación en producción queda bloqueada (o el paquete conserva su texto vigente aprobado) y nunca se muestra una cifra provisional.
- **E4:** Dado el precio y el plazo, cuando se edita en wp-admin, entonces el dueño puede cambiarlos sin tocar código y el cambio se refleja en Inicio y Servicios a la vez.
- **E5:** Dado el bloque de paquetes en Inicio, cuando se mide, entonces tiene ≤120 palabras visibles.

### HU-04 Galería de los 6 proyectos vivos (Must)
Como **agencia o pyme**, quiero ver trabajos reales grandes y abrirlos, para comprobar la calidad antes de escribir.

- **E1:** Dada la galería de la portada, cuando se renderiza, entonces muestra exactamente los 6 sitios vivos, cada uno con captura real, sector o tipo y enlace "Ver el sitio" al dominio real.
- **E2:** Dada la portada, cuando se revisa, entonces 0 proyectos en desarrollo (CheckIn, Smart Logic Solutions, Kelor) aparecen en ella (D5).
- **E3:** Dados los 3 proyectos en desarrollo en /portafolio/ o en cualquier otra página, cuando se muestran, entonces están en un bloque separado titulado como "En desarrollo", con el rótulo visible "Interfaz ilustrativa del proyecto en desarrollo" en los 3 modos y en 320-1440 px, y nunca bajo un título del tipo "Proyectos que puedo mostrar" ni mezclados con los vivos.
- **E4:** Dada la galería, cuando se publica, entonces incluye la nota visible "no implica respaldo" (texto del copy aprobado).
- **E5:** Dado cada enlace "Ver el sitio", cuando se verifica el día de publicar, entonces responde sin error de DNS, 4xx ni 5xx y no muestra "Coming soon" o "Próximamente"; un sitio que falle se retira de la galería antes de publicar.
- **E6:** Dada la galería, cuando se mide, entonces tiene ≤90 palabras visibles.

### HU-05 Franja de tecnologías en movimiento con pausa (Must, D4)
Como **empresa o agencia**, quiero ver de un vistazo con qué tecnologías se trabaja, para saber si encaja con mi stack sin que la animación me impida leer.

- **E1:** Dada la franja, cuando se reproduce, entonces se detiene con: puntero encima, foco de teclado dentro y un botón visible "Pausar" de al menos 44×44 px que anuncia su estado a lectores de pantalla (WCAG 2.2.2).
- **E2:** Dado `prefers-reduced-motion: reduce`, cuando cargo la portada, entonces la franja no se mueve, se muestra como lista estática completa y el botón de pausa no aparece.
- **E3:** Dada la franja, cuando se inspecciona, entonces no contiene enlaces ni elementos enfocables en movimiento, y el lector de pantalla anuncia cada tecnología una sola vez (la copia duplicada visual queda oculta a tecnologías de apoyo).
- **E4:** Dada la lista, cuando se revisa, entonces WordPress figura como una tecnología más, sin destacarse sobre las demás, y solo hay logos de marcas verificadas (las no verificadas, solo texto; MASTER §10).
- **E5:** Dada la franja, cuando se revisa, entonces no contiene logos de clientes.

### HU-06 Cómo trabajo en 3 pasos (Must)
Como **pyme**, quiero saber qué pasa después de contactar, para perder el miedo a comprometerme.

- **E1:** Dada la sección, cuando se renderiza, entonces muestra exactamente 3 pasos orientados a la compra (contacto inicial → propuesta por escrito → entrega u operación) con ≤40 palabras visibles.
- **E2:** Dado el paso 2, cuando se lee, entonces no promete nada que no esté aprobado (precio fijo por escrito y alcance por escrito sí están aprobados [Seguro, Diagnóstico §1.4 y §3]).

### HU-07 FAQ corta (Should)
Como **visitante con objeciones**, quiero respuestas breves a precio, plazos, tecnología, emergencias y pago, para resolver dudas sin llamar.

- **E1:** Dada la FAQ de Inicio, cuando carga, entonces tiene como máximo 5 preguntas, todas cerradas, con ≤40 palabras visibles en total.
- **E2:** Dada la pregunta de tecnología, cuando se abre, entonces la respuesta es agnóstica (WordPress como una opción más según el proyecto).
- **E3:** Dada la pregunta de pago o moneda, cuando se publica, entonces su respuesta sale de un dato aprobado por el dueño; si no existe, la pregunta no se publica.

### HU-08 Cierre con agenda + WhatsApp y CTA primario de bajo compromiso (Must)
Como **visitante decidido**, quiero agendar una llamada corta o escribir por WhatsApp desde cualquier punto clave, para contactar sin comprometerme a una auditoría.

- **E1:** Dado el CTA primario, cuando se revisa, entonces es de bajo compromiso (agendar llamada corta o escribir por WhatsApp; ver PA-2) y es el mismo texto y destino en el hero, tras los paquetes y en el cierre; "Solicitar/Agendar Auditoría" deja de ser el CTA primario y queda solo como botón de su paquete.
- **E2:** Dado el cierre de la portada, cuando se renderiza, entonces muestra a la vez agenda, WhatsApp y un canal alternativo (teléfono o correo), y una sola acción naranja por banda (MASTER §2.5).
- **E3:** Dados los botones de agenda y WhatsApp, cuando se pulsan, entonces abren el destino configurado en los ajustes del sitio (sin URL escrita en el código) y registran un evento de analítica distinto para agenda, WhatsApp y teléfono.
- **E4:** Dada la portada, cuando se cuentan los enlaces y botones del contenido (sin cabecera ni pie), entonces hay ≤1 enlace "Ver más" o equivalente por sección.

### HU-09 Menos texto: Inicio ≤650 y Servicios −40 % (Must)
Como **visitante que escanea**, quiero leer poco y encontrar lo importante, para no perderme.

- **E1:** Dada Inicio, cuando se cuenta con la herramienta, entonces tiene ≤650 palabras visibles (hoy 1.114) y como máximo 8 secciones.
- **E2:** Dada Servicios, cuando se cuenta, entonces tiene ≤331 palabras visibles (−40 % sobre 551).
- **E3:** Dado el texto retirado de lo visible, cuando se revisa, entonces el texto aprobado no se pierde: vive en acordeones o en páginas internas; precios, teléfono de emergencias, SLA y CTA nunca quedan dentro de un acordeón.
- **E4:** Dado el aviso de emergencias, cuando se revisa el sitio, entonces aparece en forma corta como máximo 1 vez por página.
- **E5:** Dada la prueba automatizada de conteo, cuando corre, entonces falla si Inicio supera 650 o Servicios 331.

### HU-10 Sistema de movimiento accesible (Must: reveal y hover; Should: recorrido y cabecera; Could: transiciones de página y de modo)
Como **visitante**, quiero que la página tenga movimiento que guíe la atención, y como **visitante con sensibilidad al movimiento**, quiero poder desactivarlo, para navegar con comodidad.

- **E1 (aparición al scroll, Must):** Dado un bloque de la portada fuera de pantalla, cuando entra en el viewport con movimiento permitido, entonces aparece con una transición de ≤500 ms; sin soporte del navegador o sin JS, el bloque es visible y legible en su estado final.
- **E2 (hover/foco, Must):** Dada una tarjeta del enrutador, de paquete o de proyecto, cuando le paso el puntero **o** la enfoco con teclado, entonces muestra el mismo cambio de estado visible (borde/elevación) en ≤240 ms.
- **E3 (recorrido de captura, Should):** Dada una tarjeta de proyecto vivo, cuando le paso el puntero o la enfoco, entonces la captura se desplaza dentro del marco en ≤6 s y vuelve al retirarse; en dispositivos táctiles o con `reduce`, la captura es estática.
- **E4 (cabecera compacta, Should):** Dado un scroll mayor de 80 px, cuando ocurre, entonces la cabecera reduce su altura sin desplazar el contenido (CLS de la página ≤0,1) y el logo no se anima, ni cambia de opacidad ni de escala.
- **E5 (transición de página, Could):** Dada una navegación interna con movimiento permitido, cuando cambio de página, entonces hay una transición de ≤300 ms con el logo fijo; en navegadores sin soporte, navegación normal sin error.
- **E6 (transición de modo, Could):** Dado el selector de modo, cuando cambio de modo con movimiento permitido, entonces el cambio usa una transición de ≤300 ms; con `reduce`, el cambio es instantáneo.
- **E7 (reduced motion, Must):** Dado `prefers-reduced-motion: reduce`, cuando recorro todas las páginas, entonces no hay ningún desplazamiento, escala ni animación ligada al scroll; solo cambios de color u opacidad de ≤150 ms.
- **E8 (límites, Must):** Dada cualquier pantalla, cuando se observa, entonces hay como máximo 2 animaciones activas a la vez (la franja cuenta como una), ninguna animación en bucle de más de 5 s sin pausa salvo la franja, 0 efectos de más de 3 destellos por segundo, el H1 del hero no se anima y la imagen principal del hero nunca empieza invisible.
- **E9:** Dado el sitio, cuando se revisa, entonces no hay contadores animados ni cifras animadas de métricas.

### HU-11 "Agencias" en el menú (Must)
Como **agencia**, quiero ver una entrada para agencias en el menú principal, para encontrar la oferta de marca blanca sin buscarla.

- **E1:** Dada la cabecera en escritorio y el menú móvil, cuando cargan, entonces muestran el enlace "Agencias" hacia /para-agencias/ con respuesta 200.
- **E2:** Dado el menú, cuando se edita en wp-admin, entonces el dueño puede reordenarlo o renombrarlo sin tocar código.

### HU-12 Retirar enlaces caídos (Must)
Como **visitante**, quiero que todo enlace a un trabajo funcione, para no dudar de la seriedad del proveedor.

- **E1:** Dado todo el sitio (páginas, patrones, proyectos y ajustes), cuando se busca, entonces hay 0 menciones o enlaces a KOMFORK, Llanesarias, ContactAmerica, PwnedDRSecurity, TeteCreativa.com y RogalConstruction.
- **E2:** Dado un verificador de enlaces externos de proyectos, cuando corre antes de publicar, entonces reporta 0 fallos (DNS, 4xx, 5xx).

### HU-13 Edición por el dueño (Must)
Como **dueño del sitio**, quiero editar textos, precios, plazos, orden de proyectos y destinos de agenda/WhatsApp desde wp-admin, para mantener el sitio sin un desarrollador.

- **E1:** Dado cualquier texto, precio, plazo, proyecto o destino de CTA de esta spec, cuando el dueño lo cambia en wp-admin, entonces el cambio se ve en el sitio sin desplegar código.
- **E2:** Dado el plugin geboartdev-core desactivado, cuando se carga el sitio, entonces el tema degrada sin errores visibles (comportamiento vigente de 1.2.1).

## 3. Requisitos no funcionales (Must salvo indicación)

| ID | Requisito | Criterio verificable |
|---|---|---|
| NF-01 | WCAG 2.1 AA en 3 modos | Dadas Inicio, Servicios, /portafolio/ y /para-agencias/ en los 3 modos, con movimiento permitido y con `reduce`, cuando corre la auditoría automática de accesibilidad, entonces 0 violaciones; contraste ≥4,5:1 en texto y ≥3:1 en gráficos medido en el estado inicial y final de cada animación; navegación completa por teclado con foco visible |
| NF-02 | JS total | ≤7 KB gzip para todo el JS del tema en la portada (límite ADR 003) |
| NF-03 | CSS total | ≤26 KB gzip cargado en la portada. Si se supera, el ADR de la 1.3.0 justifica el nuevo límite con su medición y el dueño lo aprueba antes del merge |
| NF-04 | Altura de portada | **Nuevo tope propuesto: ≤6.000 px a 1440 px y ≤10.000 px a 390 px** (hoy techo 7.000 / 12.000 px; medido 7.470 / 11.138 px antes de los ajustes de 1.1.0) [Probable: 8 secciones y ≤650 palabras frente a 14 secciones y 1.114]. UX lo valida o ajusta con justificación; prueba automatizada por ancho |
| NF-05 | Sin CDN | 0 peticiones a dominios de terceros para fuentes, scripts, estilos o librerías de animación; todo autoalojado |
| NF-06 | Sin menciones a agentes de IA | 0 coincidencias de la lista de cadenas prohibidas vigente en todo el contenido y los patrones |
| NF-07 | Integridad | 0 métricas, testimonios, logos o nombres de clientes no autorizados; únicas cifras: las aprobadas (precios vigentes, SLA, +10 años, 4 a 12 semanas, número de sitios en línea recontado) y las de `Precios y plazos LATAM 2026-12.md` una vez aprobadas |
| NF-08 | Sin dependencia de Yoast | Con Yoast desactivado, todas las HU pasan y no hay errores PHP ni avisos visibles; con Yoast activo, igual |
| NF-09 | Estabilidad visual | CLS ≤0,1 en Inicio y Servicios (escritorio y móvil, laboratorio); la imagen principal del hero no se oculta ni se anima |
| NF-10 | Compatibilidad | WordPress 7.2 (mínimo vigente); contenido completo y legible en navegadores sin soporte de las técnicas de movimiento |
| NF-11 | Regresión | Todas las pruebas unitarias y de integración existentes en verde; blog intacto |

## 4. Resumen MoSCoW

- **Must:** HU-01, HU-02, HU-03 (publicación bloqueada hasta aprobar precios), HU-04, HU-05, HU-06, HU-08, HU-09, HU-10 (E1, E2, E7, E8, E9), HU-11, HU-12, HU-13, NF-01 a NF-11.
- **Should:** HU-07, HU-10 E3 (recorrido de captura) y E4 (cabecera compacta).
- **Could:** HU-10 E5 (transición de página) y E6 (transición de modo).
- **Won't (esta iteración):** spotlight que sigue al cursor (M3), contadores animados, foto del dueño, formulario corto, pruebas A/B del hero, logos o nombres de agencias/clientes, rediseño de /forward-deployed-engineer/ y del blog.

## 5. Fuera de alcance

- Definir precios, plazos, monedas o formas de pago (los define strategy-consultant y los aprueba el dueño).
- Redactar el copy final: el hero agnóstico, el enrutador, los 3 pasos y la FAQ los reescribe `copywriter` sobre la v4 (el hero de la v4 está centrado en IA y no cumple D2) [Seguro].
- Elegir técnicas o librerías de implementación (corresponde al `architect` en el ADR).
- Foto del dueño, formulario corto (decisión 6 vigente), garantías nuevas, testimonios y logos.
- Cambios en páginas fuera de Inicio, Servicios, /portafolio/ (solo bloque "En desarrollo" y enlaces), cabecera/menú y la transversal de movimiento.
- Pruebas A/B y paneles de analítica (solo se instrumentan los eventos de HU-02 E4 y HU-08 E3).

## 6. Métricas de éxito

| Métrica | Hoy | Meta 1.3.0 | Cómo se verifica |
|---|---|---|---|
| Palabras visibles en Inicio | 1.114 | ≤650 | Prueba automatizada de conteo |
| Palabras visibles en Servicios | 551 | ≤331 | Prueba automatizada de conteo |
| Prueba de 5 s del hero | Rojo en "qué" y "para quién" [Seguro, Diagnóstico §1.1] | ≥4 de 5 personas aciertan las 3 preguntas | Sesión registrada en el vault (QA) |
| Enlaces de proyecto rotos | 6 de 11 en la portada [Seguro] | 0 | Verificador de enlaces el día de publicar |
| Paquetes principales con precio y plazo | 0 de 4 | 100 % de los publicados | Revisión QA contra el documento de precios aprobado |
| Violaciones de accesibilidad | 0 (1.2.x) | 0 en 3 modos × movimiento sí/no | Auditoría automática en QA |
| JS / CSS gzip en portada | Medición pendiente (frontend-dev) | ≤7 KB / ≤26 KB (o límite aprobado) | Medición en QA |
| Altura de portada | 7.470 / 11.138 px (último dato registrado) | ≤6.000 / ≤10.000 px (propuesta) | Prueba por ancho |
| Eventos de contacto instrumentados | No verificados [Seguro, Diagnóstico §7] | 6 de 6 recibidos (agenda, WhatsApp, teléfono, CTA primario, enrutador ×3 identificables) | Prueba de recepción en QA |
| Clics en CTA de contacto y uso del enrutador | Sin línea base | Línea base de 30 días tras publicar; sin meta numérica hasta tenerla [Especulando sobre su efecto] | Analítica existente |

## 7. Preguntas abiertas (mínimas)

- **PA-1 (bloqueante de publicación):** aprobación del dueño de `Estrategia/Precios y plazos LATAM 2026-12.md` (precio "desde" y plazo por paquete, qué paquetes se publican —incluido un posible paquete de web/app para pymes—, moneda y formas de pago para la FAQ). Sin ella, la 1.3.0 no sale a producción con precios nuevos.
- **PA-2:** ¿el CTA primario de bajo compromiso es "Agendar llamada" o "Escribir por WhatsApp"? (el otro queda como secundario). ¿La URL de agenda ya configurada en los ajustes es la vigente? [Probable que exista el ajuste de agenda, según Copy v4 §6].
- **PA-3:** ¿se aprueba el nuevo tope de altura (≤6.000 / ≤10.000 px)?
- **PA-4:** ¿quién recluta a las 5 personas de la prueba de 5 s (dueño o QA) y se acepta hacerla con conocidos del público objetivo?

[[GeboArtDev]] · [[Proyectos/GeboArtDev/GeboArtDev|Índice del proyecto]]

Spec lista para aprobación del dueño.

## Aprobación
APROBADA por el dueño el 2026-12-11 (junto con precios no redondos y Hero v4.1 variante A; CTA primario WhatsApp; tope de altura 6.000/10.000 px decidido por el orquestador).
