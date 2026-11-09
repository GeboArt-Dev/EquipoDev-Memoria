# Spec: Rediseño visual de CheckIn con Agendrix como referencia

- Fecha: 2026-10-12
- Autor: Product Owner (borrador para el dueño)
- Estado: pendiente de aprobación
- Reemplaza: la decisión de marca de `requisitos/decisiones.md` ("estilo minimalista tipo Linear/Stripe, modo oscuro desde el inicio"), **si el dueño lo confirma** (ver pregunta abierta P1).

## 1. Objetivo

CheckIn hoy se ve como una plantilla sin identidad (tipografía Arial, grises por defecto, sin sistema de diseño), lo que resta confianza a la hora de vender a pymes dominicanas de retail y restaurantes/hotelería. El dueño pidió tomar https://www.agendrix.com/ como referencia para que el producto se vea **alineado visualmente** con ese tipo de herramienta: cercana, clara y pensada para empleados de primera línea y sus gerentes. Se alinea el lenguaje visual; **no** se copian marca, logo, textos ni recursos gráficos.

Para quién: empleados que marcan desde su celular (`/marcar`), y administradores, RRHH y supervisores que usan el panel (`/admin`).

## 2. Referencia: rasgos de Agendrix que se quieren alinear

Resultado de la investigación (búsqueda web del 2026-10-12). Las fuentes consultadas solo devolvieron títulos y enlaces, no el contenido visual, así que esta lista es **una lectura general de la referencia y debe validarse con capturas** antes de diseñar (ver historia H1 y pregunta P8).

| Aspecto | Lo que se toma como referencia (lenguaje) | Lo que NO se toma |
|---|---|---|
| Tono general | Amable y cercano, orientado a pymes y personal por turnos (retail, restaurantes), más que "herramienta técnica" | Frases, eslóganes o textos de Agendrix |
| Fondo y superficies | Predominio de fondos claros, mucho espacio en blanco, tarjetas con esquinas redondeadas | Plantillas o maquetaciones idénticas |
| Color | Un color de marca protagonista para acciones principales, más colores de apoyo para estados y para distinguir puestos/turnos en el horario | Los códigos de color exactos de Agendrix (ver P2) |
| Tipografía | Sans-serif moderna y redondeada, títulos con peso marcado, cifras de horas fáciles de leer | La fuente propietaria o el logotipo |
| Ilustraciones / imágenes | Capturas del producto dentro de marcos de celular/computadora y elementos ilustrativos amables en la parte comercial | Ilustraciones, fotos o íconos de Agendrix |
| Reloj de marcaje (time clock) | Botón principal grande y evidente, estado actual visible ("en turno", "en descanso"), hora actual destacada | Flujos de marcaje con hardware (RFID, etc.) |
| Hojas de tiempo y horario | Tablas limpias, totales de horas visibles, estados de aprobación con color + texto, turnos coloreados por puesto | Funcionalidades nuevas (eso es otra spec) |

Fuentes: [agendrix.com](https://www.agendrix.com/), [Reloj de marcaje en línea](https://www.agendrix.com/online-time-clock-software), [Blog: "Agendrix Renews Itself" (rebranding)](https://www.agendrix.com/blog/rebranding), [App Agendrix Time Clock (App Store)](https://apps.apple.com/app/id1449736776), [Vistas del horario (soporte)](https://support.agendrix.com/en/articles/1868057-the-different-schedule-views), [Agendrix en Dribbble](https://dribbble.com/agendrix), [Reseñas en Capterra](https://www.capterra.com/p/148280/Agendrix/reviews).

## 3. Alcance

Pantallas existentes que entran en el rediseño:

| Pantalla | Ruta | Usuarios |
|---|---|---|
| Inicio de sesión (empleado y administrador) | `/login` | Todos |
| Marcaje del empleado (botonera + últimos marcajes) | `/marcar` | Empleado |
| Estructura del panel (encabezado, navegación) | `/admin` (layout) | Admin, RRHH, Supervisor |
| Marcajes de las últimas 24 h | `/admin` | Admin, RRHH, Supervisor |
| Sucursales (lista, alta, edición, geocerca) | `/admin/sucursales` | Admin, RRHH |
| Empleados (lista, alta, edición, PIN, baja) | `/admin/empleados` | Admin, RRHH |
| Raíz del sitio | `/` | Visitantes |

Nota: hoy `/` **no tiene landing**; redirige a `/login`. Si se crea una página comercial está sujeto a la pregunta P4.

Además entra un **sistema visual común** (colores, tipografía, espaciado, botones, campos, tarjetas, tablas, mensajes de estado, navegación) que todas las pantallas anteriores usen de forma consistente.

## 4. Fuera de alcance

- Copiar el logo, el nombre, los textos, las ilustraciones, las fotos, los íconos propios o la fuente propietaria de Agendrix.
- Funcionalidades nuevas: turnos/calendario, hojas de tiempo, kiosco con QR, cámara/selfie, dashboard con indicadores, reportes, pre-nómina, portal del empleado ampliado. Cuando se construyan deberán usar el sistema visual de esta spec, pero no se diseñan aquí.
- Cambios en reglas de negocio, permisos por rol, flujos de marcaje o validaciones.
- Diseño del logo definitivo de CheckIn (ver P6).
- Personalización por empresa cliente (marca blanca: logo y color del cliente). Se deja preparada como pregunta (P7), no se implementa en esta spec.
- Traducción a otros idiomas (el producto es solo español).
- App nativa.

## 5. Historias de usuario y criterios de aceptación

### H1. Tablero de referencia visual aprobado — **Must**

Como dueño de CheckIn, quiero aprobar una propuesta de lenguaje visual (paleta, tipografía, estilo de componentes y de imágenes) inspirada en Agendrix pero propia, para que todo el equipo trabaje sobre una base acordada y no se copie la marca de un tercero.

```gherkin
Escenario: Propuesta presentada al dueño
  Dado que se investigó Agendrix como referencia
  Cuando se presenta la propuesta visual al dueño
  Entonces incluye: paleta con color de marca, colores de estado (éxito, advertencia, error, pendiente, información) y neutros
  Y incluye la tipografía elegida con su licencia de uso
  Y incluye muestras de botón, campo, tarjeta, tabla, mensaje de estado y navegación
  Y incluye, por cada rasgo tomado de la referencia, una nota de en qué se diferencia de Agendrix

Escenario: Sin elementos de marca de terceros
  Dado la propuesta visual
  Cuando se revisa contra los recursos públicos de Agendrix
  Entonces no contiene su logo, nombre, textos, ilustraciones, fotos ni fuente propietaria
  Y el color de marca no es idéntico al de Agendrix (según la decisión tomada en P2)

Escenario: Aprobación registrada
  Dado que el dueño revisó la propuesta
  Cuando la aprueba o pide cambios
  Entonces la decisión queda registrada por escrito con fecha antes de rediseñar cualquier pantalla
```

### H2. Sistema visual consistente en todas las pantallas — **Must**

Como administrador, quiero que todas las pantallas compartan los mismos colores, tipografía y componentes, para reconocer el producto como una sola herramienta confiable.

```gherkin
Escenario: Consistencia de componentes
  Dado las 7 pantallas del alcance
  Cuando se revisan una por una
  Entonces todos los botones principales tienen el mismo color, altura y radio de esquina
  Y todos los campos de formulario tienen el mismo estilo en estado normal, con foco, con error y deshabilitado
  Y ningún texto usa la tipografía por defecto anterior (Arial)

Escenario: Estados con color y texto
  Dado un marcaje en estado aprobado, pendiente o diferido (sin conexión)
  Cuando se muestra en cualquier pantalla
  Entonces el estado se comunica con texto o ícono con etiqueta, además del color
  Y el mismo estado usa el mismo color en /marcar y en /admin
```

### H3. Marcaje claro y rápido desde el celular — **Must**

Como empleado, quiero ver de inmediato mi estado y un botón grande para marcar, para registrar mi entrada o salida sin dudas aunque esté apurado.

```gherkin
Escenario: Acción principal evidente
  Dado que el empleado abre /marcar en un celular de 360 px de ancho
  Cuando carga la pantalla
  Entonces sin desplazarse ve su nombre, la empresa, la hora actual y los cuatro botones de marcaje
  Y el botón "Entrada" se distingue visualmente como acción principal
  Y cada botón de marcaje mide al menos 44 x 44 px

Escenario: Confirmación visible
  Dado que el empleado pulsa un botón de marcaje
  Cuando el marcaje se registra, queda pendiente o se guarda sin conexión
  Entonces aparece un mensaje con ícono y texto distinto para cada caso (registrado, pendiente de aprobación, guardado sin conexión, error)
  Y el mensaje es anunciado por lectores de pantalla

Escenario: Botones bloqueados mientras se envía
  Dado que hay un marcaje en curso
  Cuando el empleado mira la botonera
  Entonces el botón pulsado muestra un indicador de progreso con texto accesible
  Y los demás botones se ven deshabilitados con contraste de al menos 3:1 respecto al fondo
```

Pregunta relacionada: mostrar el "estado actual" del empleado (en turno, en descanso, fuera) requiere confirmar que se puede derivar del último marcaje; ver P9.

### H4. Inicio de sesión con identidad de marca — **Must**

Como empleado o administrador, quiero una pantalla de entrada con la identidad de CheckIn, para confiar en que estoy en el lugar correcto antes de escribir mi PIN o contraseña.

```gherkin
Escenario: Identidad y claridad
  Dado que alguien abre /login
  Cuando carga la pantalla
  Entonces ve el nombre/logo de CheckIn, y la opción de entrar como empleado (empresa, código, PIN) y como administrador (correo, contraseña) claramente diferenciadas
  Y cada campo tiene etiqueta visible (no solo texto de ejemplo dentro del campo)

Escenario: Error comprensible
  Dado que el usuario envía datos incorrectos
  Cuando aparece el error
  Entonces el mensaje se muestra junto al formulario con ícono y texto, color de error con contraste de al menos 4.5:1
  Y el foco o el anuncio para lector de pantalla llega al mensaje
```

### H5. Panel de gestión ordenado — **Must**

Como administrador o RRHH, quiero un panel con navegación clara y tablas legibles de marcajes, sucursales y empleados, para encontrar y corregir información sin perderme.

```gherkin
Escenario: Navegación
  Dado que un administrador entra a /admin
  Cuando mira la navegación
  Entonces la sección activa se distingue por algo más que el color (por ejemplo, peso de letra, subrayado o marcador)
  Y un supervisor solo ve las secciones a las que hoy tiene acceso (sin cambios de permisos)

Escenario: Tablas legibles
  Dado una lista de marcajes, sucursales o empleados
  Cuando se muestra
  Entonces cada columna tiene encabezado visible
  Y los estados (aprobado, pendiente, activo, dado de baja) se muestran como etiqueta con texto
  Y las horas se muestran en formato de República Dominicana (es-DO, hora de Santo Domingo), igual que hoy

Escenario: Lista vacía
  Dado que no hay registros en una lista
  Cuando se muestra
  Entonces aparece un mensaje de estado vacío que explica qué falta y, si el rol lo permite, la acción para crearlo
```

### H6. Uso cómodo en celular de 360 px — **Must**

Como supervisor o empleado que solo tiene celular, quiero que todas las pantallas funcionen en una pantalla pequeña, para no depender de una computadora.

```gherkin
Escenario: Sin desplazamiento horizontal de página
  Dado cualquiera de las 7 pantallas del alcance
  Cuando se ve a 360 px de ancho
  Entonces la página no tiene desplazamiento horizontal
  Y si una tabla no cabe, se muestra como lista de tarjetas o con desplazamiento horizontal contenido solo dentro de la tabla, con la primera columna identificable

Escenario: Objetivos táctiles
  Dado cualquier botón, enlace o control en 360 px
  Cuando se mide
  Entonces su área táctil es de al menos 24 x 24 px (WCAG 2.2 AA, 2.5.8)
  Y los botones de marcaje y los botones principales de formulario son de al menos 44 x 44 px

Escenario: Anchos mayores
  Dado las pantallas del alcance
  Cuando se ven a 768 px y a 1280 px
  Entonces el contenido no se estira más allá de un ancho de lectura cómodo y no hay elementos superpuestos
```

### H7. Accesibilidad WCAG 2.2 nivel AA — **Must**

Como empleado con baja visión o que usa lector de pantalla, quiero poder marcar y entrar sin barreras, para no depender de otra persona.

```gherkin
Escenario: Contraste
  Dado cualquier texto de las pantallas del alcance
  Cuando se mide el contraste con su fondo
  Entonces el texto normal tiene al menos 4.5:1 y el texto grande (24 px, o 18.66 px en negrita) al menos 3:1
  Y bordes de campos, íconos con significado e indicadores de foco tienen al menos 3:1

Escenario: Teclado y foco
  Dado un usuario que navega solo con teclado
  Cuando recorre /login, /marcar y cada pantalla de /admin
  Entonces puede llegar y activar todos los controles en un orden lógico
  Y el foco siempre es visible

Escenario: Ampliación
  Dado las pantallas del alcance
  Cuando el texto se amplía al 200 %
  Entonces no se pierde contenido ni funcionalidad

Escenario: Movimiento
  Dado que el sistema operativo del usuario pide reducir movimiento
  Cuando aparecen animaciones o transiciones
  Entonces se eliminan o se reducen a cambios sin desplazamiento

Escenario: Revisión automática
  Dado las 7 pantallas del alcance
  Cuando se pasa un verificador automático de accesibilidad
  Entonces no hay ninguna infracción de severidad crítica o seria
```

### H8. Modo oscuro — **Should** (sujeto a P1)

Como empleado que marca de noche o supervisor en turno nocturno, quiero un modo oscuro, para no deslumbrarme.

```gherkin
Escenario: Sigue la preferencia del dispositivo
  Dado que el dispositivo del usuario está en modo oscuro
  Cuando abre cualquier pantalla del alcance
  Entonces se muestra la versión oscura

Escenario: Mismos requisitos de accesibilidad
  Dado la versión oscura
  Cuando se mide
  Entonces cumple los mismos umbrales de contraste de H7
  Y los colores de estado se mantienen reconocibles (mismo significado, mismo texto)
```

Si el dueño elige "modo claro solamente" en P1, esta historia pasa a **Won't (por ahora)** y la versión oscura actual se elimina para no dejar pantallas a medio estilo.

### H9. Página comercial en la raíz del sitio — **Could** (sujeto a P4)

Como dueño de pyme que visita checkin.com.do, quiero entender en segundos qué hace CheckIn y cómo empezar, para decidir si lo pruebo.

```gherkin
Escenario: Mensaje principal
  Dado un visitante en / con celular de 360 px
  Cuando carga la página
  Entonces sin desplazarse ve qué es CheckIn, a quién va dirigido y un botón para entrar o empezar la prueba
  Y un enlace visible a "Entrar" para usuarios existentes

Escenario: Contenido propio
  Dado la página comercial
  Cuando se revisa
  Entonces todos los textos, capturas e ilustraciones son propios de CheckIn
  Y las capturas muestran pantallas reales de CheckIn con datos de demostración, no de clientes

Escenario: Usuario ya autenticado
  Dado un usuario con sesión activa
  Cuando visita /
  Entonces el comportamiento (ver la página o ir directo a su pantalla) sigue lo decidido en P4
```

Los textos comerciales (precio, prueba gratis, beneficios) los aporta o aprueba el dueño; esta spec no los define.

### H10. Ilustraciones propias — **Could** (sujeto a P5)

Como visitante o usuario nuevo, quiero ver imágenes que reflejen a trabajadores dominicanos de retail y restaurantes, para sentir que el producto es para mí.

```gherkin
Escenario: Uso de ilustraciones
  Dado los estados vacíos de /admin y, si existe, la página comercial
  Cuando se muestran ilustraciones
  Entonces son propias o con licencia comercial documentada
  Y tienen texto alternativo o se marcan como decorativas
```

### Historias descartadas (Won't, en esta entrega)

- Personalizar colores y logo por empresa cliente (marca blanca). Ver P7.
- Elegir el tema manualmente dentro de la app (claro/oscuro/sistema). Solo se sigue la preferencia del dispositivo, si se aprueba H8.
- Animaciones o microinteracciones decorativas más allá de confirmar acciones.

## 6. Resumen de prioridades (MoSCoW)

| Historia | Prioridad |
|---|---|
| H1 Tablero de referencia aprobado | Must |
| H2 Sistema visual consistente | Must |
| H3 Marcaje claro en celular | Must |
| H4 Inicio de sesión con identidad | Must |
| H5 Panel de gestión ordenado | Must |
| H6 Responsive 360 px | Must |
| H7 Accesibilidad WCAG 2.2 AA | Must |
| H8 Modo oscuro | Should (depende de P1) |
| H9 Página comercial en / | Could (depende de P4) |
| H10 Ilustraciones propias | Could (depende de P5) |
| Marca blanca, selector de tema, animaciones decorativas | Won't |

## 7. Métricas de éxito

1. **Aprobación del dueño**: el dueño aprueba por escrito la comparación lado a lado (antes / después / referencia) de las 7 pantallas, sin cambios pendientes de prioridad Must.
2. **Accesibilidad**: 0 infracciones críticas o serias en verificación automática en las 7 pantallas, y 100 % de pares texto/fondo con contraste conforme a H7 (modo claro, y oscuro si aplica).
3. **Responsive**: 0 pantallas con desplazamiento horizontal de página a 360 px.
4. **Marcaje sin fricción** (prueba con al menos 5 personas que no conozcan la app, en celular): al menos 4 de 5 completan un marcaje de entrada en 10 segundos o menos desde que ven la pantalla de /marcar, sin ayuda.
5. **Consistencia**: 0 usos de la tipografía o estilos por defecto anteriores en las pantallas del alcance.
6. **Sin regresiones**: los flujos actuales (entrar, marcar con y sin conexión, crear/editar sucursal y empleado) siguen funcionando igual tras el rediseño.

## 8. Preguntas abiertas (decide el dueño)

Para cada una se propone una opción recomendada (★). Hasta que el dueño decida, se trabaja con la recomendada solo en borradores, no en entregas finales.

| # | Pregunta | Opciones | Recomendación |
|---|---|---|---|
| P1 | ¿Modo oscuro? La decisión anterior era "modo oscuro desde el inicio"; Agendrix se presenta sobre todo en claro. | a) Claro como principal + oscuro automático según el dispositivo · b) Solo claro por ahora · c) Oscuro como principal | ★ a) Claro principal, oscuro automático. Mantiene lo ya decidido, ayuda en turnos nocturnos de restaurantes/hotelería y el costo extra es acotado si se define desde el sistema visual. |
| P2 | Color de marca | a) Color propio de CheckIn, distinto del de Agendrix · b) Color cercano al de Agendrix · c) Copiar su paleta | ★ a) Color propio, distinto. Evita confusión de marca y riesgo legal; la "alineación" se logra con estilo, tono y composición, no con el mismo color. |
| P3 | ¿Esta referencia sustituye "estilo Linear/Stripe"? | a) Sí, Agendrix reemplaza esa referencia · b) Mezcla: estructura sobria tipo Linear/Stripe en el panel, calidez tipo Agendrix en marcaje y página comercial | ★ a) Sí, reemplaza, y se actualiza `decisiones.md`. Dos referencias en paralelo generan inconsistencia; Agendrix encaja mejor con el segmento (retail, restaurantes). |
| P4 | Alcance: ¿página comercial en `/` o solo la app? Hoy `/` redirige a `/login`. | a) Solo app (login, marcar, panel) en esta entrega; página comercial después · b) App + página comercial ahora · c) Solo página comercial | ★ a) Primero la app: es lo que ven los clientes piloto todos los días. La página comercial necesita textos, precio y capturas que dependen de funcionalidades aún no hechas. |
| P5 | Ilustraciones | a) Sin ilustraciones, solo íconos y capturas del producto · b) Banco de ilustraciones con licencia comercial · c) Ilustraciones a medida con identidad dominicana | ★ a) Ahora sin ilustraciones (íconos + capturas); evaluar c) cuando exista la página comercial y haya presupuesto. |
| P6 | Logo y nombre visual de CheckIn (estaba "por proponer") | a) Logotipo tipográfico provisional con el color de marca · b) Encargar logo antes del rediseño · c) Esperar | ★ a) Logotipo tipográfico provisional; no bloquea el rediseño y se cambia luego sin rehacer pantallas. |
| P7 | Marca blanca (logo y color del cliente, ya decidida para el producto) | a) Dejarla fuera de esta entrega, pero que el color de marca sea reemplazable más adelante · b) Incluirla ahora | ★ a) Fuera ahora; se pide que el sistema visual permita cambiar el color de marca por empresa en el futuro sin rediseñar pantallas. |
| P8 | Validación de la referencia: la investigación web no permitió confirmar colores ni tipografía exactos de Agendrix | a) El dueño comparte 3-5 capturas de lo que más le gusta de Agendrix (sitio y app) · b) Se trabaja con la lectura general de la sección 2 | ★ a) Capturas del dueño, señalando qué le gusta de cada una; reduce idas y vueltas en H1. |
| P9 | ¿Mostrar el estado actual del empleado en /marcar ("en turno", "en descanso", "fuera") como hace un reloj de marcaje típico? Implica decidir qué se muestra si el último marcaje está pendiente o es de ayer. | a) Sí, derivado del último marcaje del día · b) No en esta entrega | ★ a) Sí, si el último marcaje es del mismo día; si no hay marcaje hoy, mostrar "fuera". El dueño debe confirmar cómo tratar turnos que cruzan medianoche. |
| P10 | Tamaño mínimo de los botones de marcaje | a) 44 x 44 px (recomendación de accesibilidad para pantallas táctiles) · b) Solo el mínimo AA de 24 x 24 px | ★ a) 44 x 44 px o más: se marca de pie, con prisa y a veces con guantes o manos ocupadas. |

---

Spec lista para aprobación del dueño.

## 9. Decisiones del dueño (2026-10-12)

Estado: **APROBADA**. El dueño aceptó todas las recomendaciones (★).

- P1: modo claro principal; oscuro automático vía `prefers-color-scheme`. H8 pasa a Must.
- P2: color de marca propio, distinto del teal de Agendrix (`#0f6973`, su `theme-color`).
- P3: Agendrix sustituye a Linear/Stripe como referencia visual.
- P4: alcance = app (login, marcar, panel). Landing (H9) fuera de esta entrega.
- P5: sin ilustraciones; solo íconos.
- P6: logotipo provisional tipográfico en el color de marca.
- P7: sin marca blanca; color de marca expuesto como token para cambiarlo después.
- P8: el entorno no puede renderizar agendrix.com (red bloqueada). Validado solo el color de marca (`#0f6973`) vía metadatos y la estructura de la landing. El dueño revisará el resultado visual en el preview del PR.
- P9: mostrar estado "en turno / en descanso / fuera" según el último marcaje. Turnos que cruzan medianoche: el turno pertenece al día en que empezó; se considera el último marcaje de las últimas 16 h (default elegido por el Tech Lead).
- P10: botones de marcaje ≥ 44×44 px.
