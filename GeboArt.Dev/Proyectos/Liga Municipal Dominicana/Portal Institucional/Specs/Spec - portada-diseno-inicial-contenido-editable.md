---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-24
estado: pendiente de aprobación de la CEO
epicas: [EP-40]
historias: [HU-40.0, HU-40.1, HU-40.2, HU-40.3, HU-40.4, HU-40.5, HU-40.6, HU-40.7, HU-40.8, HU-40.9, HU-40.10, HU-40.11, HU-40.12, HU-40.13, HU-40.14, HU-40.15, HU-40.16, HU-40.21, HU-40.22, HU-40.23, HU-40.24, HU-40.25, HU-40.26, HU-40.27]
rama_base: test-78ab576eca74bb38715e4aa9e5ca830e850d0840
requiere_ux: sí (pantallas de edición por sección; la portada pública no se rediseña)
---
# Spec - Portada del diseño inicial con contenido editable desde el modo edición de WordPress

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Inventario: [[Aprendizaje - inventario-diseno-inicial-78ab576]] · Datos oficiales: [[Datos Institucionales Oficiales]] · Antecedentes: [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] (frontera padre/hijo, `lmd_portal_options`), [[ADR 003 - activos-base-y-portada-d4]] (sin CDN, sin relleno), [[ADR 005 - cabecera-pie-migas-y-herramientas]], [[ADR 007 - medicion-ga4-y-consentimiento]], [[Decision - Restaurar diseno original portada 2026-11-23]]

Numeración: épica **EP-40** (provisional, elegida para no chocar con EP-00 a EP-37 del backlog), historias HU-40.x y criterios CA-40.x.

**Diagnóstico** `[Seguro]`: la CEO rechazó las restauraciones y rediseños de la portada hechos en `Development` (Sprints 5-6) y fijó como punto de partida el diseño del commit `58b2e4e` (rama `test-78ab576…`). En ese diseño una persona editora **no puede cambiar la mayor parte de la portada sin código**: los títulos, descripciones y etiquetas están escritos en las plantillas; según el README de esa misma versión, los controles del Customizer de diapositivas, cifras, agenda, mesa de ayuda y transparencia "se retiraron", aunque las plantillas siguen leyendo esos valores guardados; y la página de inicio no muestra lo que se escriba en el editor de la página, porque la plantilla de portada no lo lee.

---

## 1. Objetivo
- **Problema**: cada cambio de texto, imagen, enlace o cifra de la portada requiere a una persona desarrolladora y un despliegue. Además, cuando faltan datos, la portada muestra contenido de relleno: noticias y eventos de ejemplo con enlaces `#` e imágenes alojadas fuera del sitio.
- **Valor para la CEO**: conserva el diseño que aprobó y gana control editorial sin depender del equipo técnico.
- **Valor para editores**: Comunicaciones actualiza la portada sola, con vista previa, sin código y sin riesgo de romper el diseño.
- **Usuarios**:
  - **Persona editora de contenido**, sin conocimientos de código. Edita textos, imágenes, enlaces, cifras, el orden y la visibilidad.
  - **Administrador**. Además gestiona permisos, datos institucionales globales y la migración.
  - **Ciudadanía**, como beneficiaria indirecta: recibe una portada actualizada y sin contenido ficticio.

## 2. Principio rector (vinculante para UX, ADR y desarrollo)
1. **El diseño visual del commit `58b2e4e` es la línea base y no se rediseña.** Disposición, colores, tipografía, tamaños, espaciados, iconos y orden de las 8 secciones quedan como están.
2. Las mejoras son **aditivas** y van como historias separadas y priorizadas (§3.6). La CEO elige cuáles entran.
3. Lo que ya tiene diseño **no cambia de aspecto**, salvo una corrección acordada por escrito con la CEO y registrada en `Decisiones/`.
4. La persona editora **cambia el contenido, no el estilo**: no elige colores, tamaños ni tipografías, para que el diseño no se degrade con el uso.
5. La rama `Development` (Sprints 5-6) **no es base** de este trabajo. Nada de ella se reutiliza sin autorización expresa de la CEO (HU-40.27).

---

## 3. Decisión que requiere a la CEO: qué significa "modo edición de WordPress"

Hechos que condicionan las tres opciones:
- `[Seguro]` La plantilla de portada no muestra hoy lo que se escriba en el editor de la página de inicio. Cualquier opción exige adaptar la portada para que lea el contenido editable.
- `[Seguro]` Elementor y Elementor Pro están **instalados** en la carpeta de plugins.
- `[Seguro]` **No se sabe si Elementor está activo en producción, ni si su licencia Pro está vigente.** Ese dato no se infiere del repositorio y hay que verificarlo en el panel de producción.

| | Opción A: editor de bloques de WordPress con secciones propias | Opción B: Personalizador con vista previa en vivo | Opción C: Elementor / Elementor Pro, o un formulario de campos por sección en la página |
|---|---|---|---|
| **Cómo lo vive la persona editora** | Abre "Editar página" en la página de Inicio. Ve las 8 secciones con su aspecto real y escribe directamente sobre ellas. Cada sección es un bloque con la forma del diseño ya fijada, así que solo se cambia el contenido. | Entra en Apariencia, Personalizar. A la izquierda, un panel con campos por sección; a la derecha, la portada se actualiza mientras escribe. | **C1 Elementor:** edita arrastrando widgets sobre la página. **C2 campos por sección:** debajo del editor de la página hay un formulario por sección; el resultado se ve con "Vista previa". |
| **Ventajas** | Es lo que WordPress llama hoy "modo edición": edición en contexto, real y visual. Guarda el historial de versiones y permite restaurar una anterior. Usa los permisos normales de WordPress. No requiere licencias ni plugins de terceros. Se puede impedir que se muevan o borren las secciones. | El equipo ya lo conoce: el tema lo usa para el panel "Portal LMD". La vista previa en vivo viene incluida y el costo de desarrollo inicial es bajo. | **C1:** interfaz muy visual y conocida en el mercado. **C2:** formulario simple con bajo riesgo de error, sin aprender bloques. |
| **Riesgos** | Es la opción de más trabajo inicial. Para que el editor muestre la portada idéntica, los estilos tienen que funcionar también dentro del editor, y los estilos inline y la dependencia de Tailwind por CDN lo dificultan (relación con HU-40.21 y HU-40.22) `[Probable]`. Las personas editoras necesitan una guía breve. | No es la pantalla de "Editar página", así que puede no ser lo que la CEO imagina por "modo edición" `[Probable]`. Con unas 8 secciones y listas repetibles (diapositivas, eventos, pilares), el panel se vuelve largo y poco ágil. No guarda historial de versiones del contenido. WordPress le da cada vez menos protagonismo frente al editor de bloques `[Probable]`. | **C1:** obliga a reconstruir las 8 secciones con widgets de Elementor, lo que en la práctica es un **rediseño**, con alto riesgo de que el aspecto cambie `[Probable]`. Queda una dependencia de un plugin comercial y de la renovación de su licencia (gasto). Suma peso y recursos externos a la página, con riesgo de rendimiento y accesibilidad (NORTIC B2). Solo es viable si está activo y licenciado en producción. **C2:** edición menos visual (se escribe en un sitio y se ve en otro) y sin historial fino por campo. |
| **Esfuerzo relativo** `[Especulando]` | Alto | Bajo a medio | C1: alto (reconstrucción); C2: medio |
| **Respeta el principio "no se rediseña"** | Sí, si las secciones se fijan con el aspecto de 58b2e4e | Sí | C1: con riesgo alto; C2: sí |

**Recomendación del Product Owner: Opción A** `[Probable]`.
- Es la única que da edición en contexto desde "Editar página", que es la lectura más literal del pedido de la CEO.
- Ofrece historial y restauración de versiones, permisos nativos y ningún costo de licencia.
- Garantiza el diseño porque fija la forma de cada sección y deja libre solo el contenido.
- Matiz recomendado: los **datos institucionales globales** (teléfono, correo, redes) siguen en el panel "Portal LMD" como fuente única, y la portada los toma de ahí, para no duplicarlos (ver P-03).
- Si la CEO prioriza el plazo sobre la experiencia, la alternativa es **B**. **C1** no se recomienda, porque contradice el principio de no rediseñar.

**La CEO debe confirmar:** (1) la opción elegida; (2) quién verifica en el panel de producción si Elementor y Elementor Pro están activos y con licencia vigente. Esto solo importa si elige C1.

---

## 4. Historias de usuario, criterios y prioridad

Convenciones de los criterios:
- **"Editable"** significa que se cambia desde el modo elegido en HU-40.0, sin código ni despliegue, por un rol autorizado.
- **"Automático"** significa que sale de otra fuente (entradas, tipos de contenido o API) y en la portada no se edita a mano.
- Toda imagen editable sale de la biblioteca de medios del sitio y exige texto alternativo, o la marca explícita de decorativa.

### 4.1 Decisión y línea base

#### HU-40.0 · Decisión del modo de edición · **Must** · bolsa B (CEO)
Como CEO, quiero elegir el modo de edición entre A, B y C, para que UX y Arquitectura diseñen sobre una sola opción.
- **CA-40.01** · Dada esta spec, cuando la CEO elige la opción, entonces existe en `Decisiones/` una nota "Decision - Modo de edicion portada <fecha>" con la opción y, si eligió C1, el resultado de verificar en producción que Elementor está activo y licenciado.
- Sin esa nota no empieza ni UX ni el ADR.

#### HU-40.1 · Línea base visual congelada · **Must**
Como CEO, quiero una referencia visual del diseño inicial, para comprobar que hacerlo editable no cambia su aspecto.
- **CA-40.02** · Dada la rama `test-78ab576…` en lmd.local con el contenido actual, cuando QA captura la portada completa a 320, 768, 1280 y 1440 px, entonces las capturas quedan guardadas en el vault como línea base, con fecha y commit.
- **CA-40.03** · Dada la portada tras la feature, con el contenido migrado (HU-40.15), cuando se compara con la línea base a los 4 anchos, entonces hay 0 diferencias visuales, salvo las listadas como corrección acordada (HU-40.12, decisiones P-01 y P-02). Cada diferencia aceptada lleva su referencia a una decisión.

### 4.2 Contenido editable por sección (orden de 58b2e4e)

#### HU-40.2 · Hero carrusel · **Must**
Como persona editora, quiero gestionar las diapositivas del hero, para destacar la actualidad institucional sin pedir código.
- **Editable** por diapositiva: imagen, texto alternativo, título, resumen, etiqueta de categoría, fecha, enlace y texto del botón. También el texto de la etiqueta "Destacado Oficial", el orden de las diapositivas y la visibilidad de cada una.
- **Editable** (modo de llenado): solo manuales; manuales completadas con las últimas entradas de una categoría elegida; o solo automáticas desde esa categoría.
- **Automático**: las diapositivas que vienen de entradas toman título, imagen destacada, fecha, categoría y enlace de la entrada.
- **CA-40.04** · Dada una diapositiva manual nueva, cuando la persona editora la crea y publica, entonces aparece en la portada en la posición elegida, sin despliegue.
- **CA-40.05** · Dado el máximo de diapositivas, cuando se intenta superarlo, entonces la interfaz lo impide y lo explica. El máximo hoy es 5 en el código; se confirma en P-06.
- **CA-40.06** · Dada una diapositiva oculta, cuando se carga la portada, entonces no está en el HTML.
- **CA-40.07** · Dado un hero sin ninguna diapositiva válida, cuando se carga la portada, entonces se aplica HU-40.12: no hay imágenes remotas ni noticias ficticias.

#### HU-40.3 · Estadísticas · **Must**
Como persona editora, quiero actualizar las cifras y sus textos, para publicar datos vigentes con su fecha de corte.
- **Editable**: antetítulo ("Impacto Territorial República Dominicana"), título, texto de fecha de corte y URL de verificación. Por cada una de las 4 tarjetas: cifra, etiqueta, descripción e insignia (p. ej. "100% COBERTURA"), con su orden y visibilidad.
- **No editable** (lo fija el diseño): el icono de cada tarjeta, salvo que P-07 decida otra cosa.
- **CA-40.08** · Dada una cifra cambiada, cuando se publica, entonces la portada muestra el nuevo valor sin despliegue, con el mismo formato visual.
- **CA-40.09** · Dada una tarjeta con la cifra vacía, cuando se carga la portada, entonces esa tarjeta no se muestra; el diseño no inventa un valor por defecto.
- **CA-40.10** · Dadas 0 tarjetas visibles, cuando se carga la portada, entonces la sección completa no aparece.

#### HU-40.4 · Servicios · **Must**
Como persona editora, quiero gestionar los servicios destacados, para reflejar la oferta real a los gobiernos locales.
- **Editable**: antetítulo, título, descripción de la sección y el texto y destino del enlace "Ver catálogo".
- **Automático**: las tarjetas salen de los servicios publicados (tipo de contenido Servicios), con su título, descripción, icono o imagen y enlace.
- **Editable**: la cantidad mostrada (el diseño muestra 4) y qué servicios se destacan y en qué orden.
- **CA-40.11** · Dado un servicio publicado y marcado como destacado, cuando se carga la portada, entonces aparece en el orden elegido.
- **CA-40.12** · Dados 0 servicios publicados, cuando se carga la portada, entonces no se muestran las 4 tarjetas de relleno del código y la sección sigue HU-40.12.

#### HU-40.5 · Directorio y SIG · **Must**
Como persona editora, quiero editar los textos y enlaces de la sección de directorio y mapa, sin tocar el buscador.
- **Editable**: títulos, descripciones, URL del directorio, URL del visor SIG, imagen de vista previa del visor (con texto alternativo), nombres de las capas del visor y el texto "393 Territorios".
- **Automático**: la lista de provincias y los resultados de búsqueda, que salen de la API del directorio y su caché, con la alternativa estática de 32 demarcaciones.
- **CA-40.13** · Dada la sección, cuando la persona editora entra al modo edición, entonces no puede modificar el buscador ni la lista de provincias, solo textos, imagen y enlaces.
- **CA-40.14** · Dada una URL del directorio o del visor vacía, cuando se carga la portada, entonces el botón correspondiente no se muestra. Sin enlace `#`.
- **CA-40.15** · Dado el buscador tras la feature, cuando se ejecutan las pruebas existentes del directorio (`tests/`), entonces siguen en verde.

#### HU-40.6 · Transparencia · **Must**
Como persona editora, quiero editar la sección de transparencia y sus 4 pilares, para mantener los enlaces de rendición de cuentas vigentes.
- **Editable**: insignia de cumplimiento, texto de la ley, título, descripción y bloque "DIGEIG Evaluado / Máxima Calificación A+". Por cada pilar: etiqueta, título, descripción, texto del botón y URL, con su orden y visibilidad.
- **CA-40.16** · Dado un pilar con la URL vacía, cuando se carga la portada, entonces ese pilar no se muestra. Hoy el pilar "Presupuesto y Ejecución" tiene `#` como valor por defecto en la plantilla `[Seguro]`.
- **CA-40.17** · Dados la insignia o el bloque DIGEIG vacíos, cuando se carga la portada, entonces no se muestran. Su contenido inicial depende de P-02.
- **CA-40.18** · Dado un enlace a otro sitio, cuando se muestra, entonces abre en pestaña nueva y lo anuncia a lectores de pantalla, como hoy.

#### HU-40.7 · Noticias · **Must**
Como persona editora, quiero que las noticias se actualicen solas y poder editar los textos de la sección.
- **Editable**: antetítulo ("Sala de Prensa y Comunicación"), título, descripción, categoría de origen (opcional) y cantidad, que el diseño fija en 4.
- **Automático**: título, resumen, fecha, categoría, imagen destacada y enlace de cada noticia, desde las entradas publicadas.
- **CA-40.19** · Dada una entrada nueva publicada, cuando se carga la portada, entonces aparece en la sección. El plazo máximo lo fija P-08; hoy la caché es de 12 h y se limpia al guardar entradas `[Seguro]`.
- **CA-40.20** · Dadas 0 entradas, cuando se carga la portada, entonces no aparecen las 4 noticias de ejemplo del código y la sección sigue HU-40.12.
- **CA-40.21** · Dada una entrada sin imagen destacada, cuando aparece, entonces se usa el recuadro sin imagen que ya tiene el diseño, sin imagen remota.

#### HU-40.8 · Agenda y Mesa de ayuda · **Must**
Como persona editora, quiero gestionar los eventos y los canales de la mesa de ayuda, para que la información de contacto sea correcta.
- **Editable (agenda)**: título, texto y destino de "Ver Calendario Anual", texto al pie ("Inscripciones abiertas…") y texto y destino de "Descargar Guía de Eventos". Por evento: fecha, tipo, hora, título, lugar y enlace, más el orden y la cantidad (hoy entre 1 y 6 en el código).
- **Editable (mesa de ayuda)**: insignia, título, descripción, teléfono, WhatsApp, texto y URL del botón de ticket.
- **CA-40.22** · Dado un evento con fecha pasada, cuando se carga la portada, entonces se aplica la regla de P-09.
- **CA-40.23** · Dados "Ver Calendario Anual" y "Descargar Guía de Eventos" sin destino, cuando se carga la portada, entonces no se muestran. Hoy son `#` fijos `[Seguro]`.
- **CA-40.24** · Dado un teléfono o WhatsApp, cuando se muestra, entonces el texto visible y el enlace de llamada o chat corresponden al mismo número. Hoy el WhatsApp visible ("+1 (829) 500-LMD1") no coincide con el enlace `[Seguro]`.
- **CA-40.25** · Dada la agenda sin eventos, cuando se carga la portada, entonces no aparecen los 2 eventos de ejemplo del código y la columna sigue HU-40.12.

#### HU-40.9 · Sellos de certificación · **Must**
Como administrador, quiero que los sellos salgan de las certificaciones registradas, para mostrar solo sellos reales emitidos por la OGTIC.
- **Automático**: los sellos salen de las Certificaciones publicadas, con su enlace de verificación y su texto de ayuda.
- **Editable**: el orden y la visibilidad de cada sello, desde la propia certificación.
- **CA-40.26** · Dadas 0 certificaciones publicadas, cuando se carga la portada, entonces no se muestra el texto "No hay certificaciones registradas." y la franja no aparece. Hoy ese texto es visible al público `[Seguro]`.
- **CA-40.27** · Dada una certificación sin URL de sello o de verificación, cuando se carga la portada, entonces ese sello no se muestra.

### 4.3 Comportamiento transversal

#### HU-40.10 · Orden y visibilidad de secciones · **Should**
Como persona editora, quiero ocultar temporalmente una sección completa, para no publicar una sección desactualizada.
- **CA-40.28** · Dada una sección marcada como oculta, cuando se publica, entonces no aparece en el HTML de la portada, y al volver a mostrarla conserva su contenido.
- **CA-40.29** · Dado el orden de las secciones, cuando se publica, entonces es el de 58b2e4e. Cambiarlo solo es posible si la CEO lo autoriza en P-05; por defecto el orden está fijo.

#### HU-40.11 · Vista previa o edición en contexto · **Must**
Como persona editora, quiero ver cómo quedará la portada antes de publicarla, para no publicar errores.
- **CA-40.30** · Dado un cambio sin publicar, cuando la persona editora pide la vista previa (o mira el editor, en la opción A), entonces ve la portada con el cambio y el resto idéntico a la línea base, y el público sigue viendo la versión publicada.
- **CA-40.31** · Dado un cambio guardado como borrador, cuando otra persona visita la portada, entonces no lo ve.
- **CA-40.32** · Dada la opción A o C2, cuando se publica un cambio, entonces queda una versión anterior restaurable. En la opción B este criterio no aplica y se declara como limitación.

#### HU-40.12 · Estados vacíos y fin del contenido de relleno · **Must**
Como CEO, quiero que la portada nunca muestre contenido ficticio, para no publicar información falsa en un portal del Estado.
- **CA-40.33** · Dado cualquier campo vacío, cuando se carga la portada, entonces el elemento que depende de él no se muestra. No hay texto de ejemplo, imagen remota, imagen gris de reemplazo (salvo la de noticia sin imagen, que ya es parte del diseño) ni enlace `#`.
- **CA-40.34** · Dada la portada en cualquier estado de contenido, cuando se inspecciona el HTML, entonces hay 0 `href="#"`, 0 imágenes de `googleusercontent.com` y 0 noticias o eventos que no existan en WordPress.
- **CA-40.35** · Dada una sección sin ningún contenido, cuando se carga la portada, entonces la sección completa no aparece y no deja un hueco. La disposición del resto queda como en la línea base.
- **CA-40.36** · Dado el modo edición, cuando un campo obligatorio para mostrar un elemento está vacío, entonces la persona editora ve un aviso que explica que ese elemento no se publicará. El aviso no aparece en la portada pública.

#### HU-40.13 · Permisos y seguridad · **Must**
Como administrador, quiero que solo los roles autorizados editen la portada y que lo que escriban no pueda romper el sitio.
- **CA-40.37** · Dados los roles de WordPress, cuando un usuario intenta editar la portada, entonces solo pueden hacerlo los roles definidos en P-04 (por defecto Administrador y Editor). Autor, Colaborador y Suscriptor reciben un rechazo.
- **CA-40.38** · Dado cualquier guardado del contenido de la portada, cuando llega al servidor, entonces se comprueban la capacidad del usuario y la validez de la petición. Una petición falsificada o caducada no guarda nada.
- **CA-40.39** · Dado un texto con HTML o código, cuando se guarda, entonces se limpia: los textos simples se guardan sin HTML y los textos enriquecidos solo con el formato permitido que defina el ADR. Al mostrarse, todo se escapa según su contexto.
- **CA-40.40** · Dada una URL, cuando se guarda, entonces solo se aceptan `https://`, `http://`, rutas internas del sitio, `tel:` y `mailto:` donde corresponda. Se rechazan `#` solo, `javascript:` y `data:`, con un mensaje en español.
- **CA-40.41** · Dada una cifra, una fecha o un teléfono, cuando se guarda, entonces se valida su formato y se muestra un mensaje en español si es inválido.
- **CA-40.42** · Dadas las notas y el código, cuando se revisan, entonces no contienen secretos, tokens ni contraseñas.

#### HU-40.14 · Accesibilidad y rendimiento sin regresión · **Must**
Como persona usuaria, quiero que la portada editable sea al menos tan accesible y rápida como la línea base.
- **CA-40.43** · Dada la portada tras la feature, cuando se audita con criterios WCAG 2.1 AA y NORTIC B2:2017 y A2:2023 (contraste, encabezados, teclado, foco, texto alternativo, nombres accesibles), entonces el número de fallos es ≤ al de la línea base y 0 fallos nuevos.
- **CA-40.44** · Dada la portada, cuando se inspecciona, entonces hay exactamente 1 H1, y la persona editora no puede alterar los niveles de encabezado del diseño.
- **CA-40.45** · Dada una imagen editable, cuando se intenta publicar sin texto alternativo y sin marcarla como decorativa, entonces el modo edición lo impide o lo avisa de forma visible.
- **CA-40.46** · Dados el carrusel y los controles interactivos, cuando se usan con teclado, entonces funcionan como en la línea base o mejor.
- **CA-40.47** · Dada la portada en móvil en lmd.local, cuando se mide con la herramienta de rendimiento del navegador, entonces LCP y CLS no empeoran más de un 10 % frente a la línea base medida igual, y el número de peticiones a dominios de terceros no aumenta. Si no se puede medir, se declara "no verificado".

#### HU-40.15 · Migración con contenido precargado · **Must**
Como CEO, quiero que el primer día la portada se vea idéntica a la actual, para que el cambio sea invisible al público.
- **CA-40.48** · Dado el contenido actual (textos fijos en las plantillas, valores guardados del Customizer y del panel "Portal LMD"), cuando se ejecuta la migración, entonces cada elemento editable de HU-40.2 a HU-40.9 queda precargado en el nuevo modo de edición con su valor actual. La excepción es el contenido de relleno, que sigue la regla de P-01.
- **CA-40.49** · Dada la migración, cuando se ejecuta primero en modo simulación, entonces informa qué se va a crear y qué se omite (por nombre de campo, nunca valores sensibles) y no escribe nada.
- **CA-40.50** · Dada la migración ya ejecutada, cuando se repite, entonces no duplica contenido ni sobrescribe lo que la persona editora ya cambió.
- **CA-40.51** · Dada la migración, cuando se revierte según el procedimiento documentado, entonces el sitio vuelve a mostrar la portada anterior sin pérdida de datos. La copia de la base de datos se hace antes de migrar.
- **CA-40.52** · Dada la portada migrada en lmd.local, cuando se compara con la línea base, entonces se cumple CA-40.03.
- En producción, la migración es una acción que ejecuta el dueño con TIC, nunca el equipo de forma autónoma.

#### HU-40.16 · Guía de edición para Comunicaciones · **Should**
Como persona editora, quiero una guía breve por sección, para editar sin pedir ayuda.
- **CA-40.53** · Dada la guía en el vault y su resumen en el README del tema, cuando una persona de Comunicaciones sin formación previa la usa, entonces cambia una diapositiva del hero, una cifra y un evento de la agenda en ≤ 15 minutos en total, sin asistencia. Es una prueba con al menos 1 persona.

### 4.4 Mejoras opcionales sobre el diseño inicial (las elige la CEO)
Ninguna de estas historias cambia el aspecto visible: la condición común es cumplir CA-40.03 (0 diferencias frente a la línea base). Su prioridad es una **propuesta**.

| HU | Mejora | Valor | Prioridad propuesta | Nota |
|---|---|---|---|---|
| **HU-40.21** | Autoalojar las fuentes (DM Sans, Material Symbols) y sustituir Tailwind por CDN por una hoja de estilos propia, **con el mismo aspecto** | Elimina servicios de terceros bloqueantes y su riesgo de privacidad y disponibilidad; facilita que el editor muestre la portada idéntica (opción A) | **Should** (Must si se elige A) | Lo decidió el ADR 003 en la línea `Development`; la CEO debe reconfirmar que aplica a esta base (P-10) |
| **HU-40.22** | Pasar los estilos inline con `!important` a hojas de estilo, sin cambio visual | Permite el alto contraste y que el editor muestre los estilos; reduce el riesgo de regresión | **Should** | Condición: 0 diferencias visuales |
| **HU-40.23** | Fijar `ssd-lib` y `official-header` de la OGTIC a una versión con verificación de integridad | Evita cambios no revisados; NORTIC | **Should** | Sin cambio visual esperado `[Probable]` |
| **HU-40.24** | Reemplazar los iconos de Remixicon y Bootstrap por CDN con copias locales | Menos dominios de terceros | **Could** | |
| **HU-40.25** | Ocultar automáticamente los eventos pasados de la agenda | Evita publicar eventos vencidos | **Could** (depende de P-09) | |
| **HU-40.26** | Registro de quién cambió qué en la portada | Trazabilidad; NORTIC A2 | **Could** | Hay un plugin de registro de actividad instalado; no se verificó si está activo |
| **HU-40.27** | Reutilizar piezas ya hechas en `Development`: conmutador de submenú, mejoras de accesibilidad, banner de consentimiento (ADR 007) | Ahorra trabajo ya revisado | **Could**, **solo con autorización expresa de la CEO** y pieza por pieza | No se asume; cada pieza debe cumplir CA-40.03 en su zona |

### 4.5 Won't (esta iteración)
- **HU-40.90 · Rediseño de cualquier sección, o reordenarla al orden D4 de la línea `Development`** · Won't: contradice el principio rector.

---

## 5. Fuera de alcance
- Rediseñar la portada o cualquier sección, y adoptar el orden D4, Poppins, tokens o paleta de la línea `Development`.
- Cabecera, pie y páginas internas. Solo entra la portada; cabecera y pie del hijo no cambian.
- Editar el buscador del directorio, la API del directorio o sus datos.
- Crear o validar sellos de certificación (los controla solo la OGTIC) y la sección `/transparencia` (Joomla).
- Medición GA4 y consentimiento, salvo que la CEO autorice HU-40.27.
- Las secciones que existen en el código pero no en la portada de 58b2e4e (contacto, destacados, mapa, testimonio).
- Varios idiomas.
- Publicar en producción, hacer merge a `Production` o push. Son acciones del dueño.
- Redactar contenido nuevo: el contenido real lo aporta Comunicaciones.

## 6. Métrica de éxito
- **Elementos editables sin código**: el 100 % de los elementos listados en HU-40.2 a HU-40.9 se pueden editar o se actualizan automáticamente (hoy, `[Probable]`, la mayoría solo cambia con código).
- **Fidelidad visual**: 0 diferencias frente a la línea base a 320, 768, 1280 y 1440 px, salvo las correcciones acordadas.
- **Contenido ficticio**: 0 `href="#"`, 0 imágenes remotas de relleno y 0 noticias o eventos inexistentes en la portada (hoy hay al menos 4 noticias de ejemplo en el hero, 4 en Noticias, 2 eventos y 3 enlaces `#` fijos `[Seguro]`).
- **Autonomía editorial**: 0 despliegues necesarios para cambiar contenido de la portada; las tareas de CA-40.53 en ≤ 15 minutos.
- **Accesibilidad y rendimiento**: 0 fallos nuevos de accesibilidad; LCP y CLS dentro de +10 % de la línea base; 0 dominios de terceros nuevos.
- **Seguridad**: 100 % de los guardados con comprobación de permiso y de validez de la petición (verificado por pruebas).

## 7. Preguntas abiertas (con recomendación por defecto)
| # | Pregunta | Recomendación por defecto |
|---|---|---|
| **P-01** | "Idéntica el primer día" frente a "sin relleno": las 4 noticias y los 4 slides de ejemplo, los 2 eventos, los 4 servicios de reserva y los enlaces `#` **son relleno**. ¿Se migran como contenido publicado o se omiten? | **Se omiten**: no se publican hechos que no existen. Antes de la migración, Comunicaciones carga contenido real (noticias, eventos, servicios); si no lo hace, esa parte de la sección queda oculta. Es la única diferencia visual aceptada por defecto. |
| **P-02** | Las afirmaciones "CUMPLIMIENTO 100%", "DIGEIG Evaluado, Máxima Calificación A+", "DIGEIG CERTIFICADO" y las cifras 158, 235, 98.4 % y +1,420 están fijas en el código, sin fuente documentada en el vault. ¿Se precargan tal cual? | **Se precargan como texto editable** para conservar el aspecto, pero quedan **marcadas como pendientes de verificación**. Publicarlas en producción requiere que Transparencia o Planificación confirmen la fuente y la fecha; sin confirmación, el dueño decide si se ocultan. |
| **P-03** | Los teléfonos de la mesa de ayuda ("(809) 533-3141 / (809) 286-1009", WhatsApp "+1 (829) 500-LMD1") no coinciden con el teléfono oficial +1 (809) 533-3686 de [[Datos Institucionales Oficiales]]. ¿Cuáles son los correctos? ¿Los canales se toman del panel "Portal LMD" o se editan en la sección? | Tomarlos del panel "Portal LMD" (fuente única) y precargar el teléfono oficial. El WhatsApp y el segundo teléfono quedan vacíos (ocultos) hasta que se confirmen. Es una **corrección de contenido**, no de diseño. |
| **P-04** | ¿Qué roles pueden editar la portada? | Administrador y Editor. Autor y Colaborador, no. |
| **P-05** | ¿Se permite cambiar el orden de las secciones? | No: orden fijo de 58b2e4e. Solo se permite ocultar o mostrar (HU-40.10). |
| **P-06** | ¿Máximo de diapositivas del hero y su modo de llenado por defecto? | Máximo 5, como hoy. Por defecto: manuales completadas con las últimas entradas de la categoría elegida. |
| **P-07** | ¿Puede la persona editora cambiar los iconos de tarjetas y pilares? | No en esta iteración: los fija el diseño. |
| **P-08** | ¿En cuánto tiempo debe aparecer en portada una noticia recién publicada? | Al publicar (≤ 1 minuto); la caché se limpia al guardar, como hoy. |
| **P-09** | ¿Qué pasa con los eventos de agenda ya pasados? | Se ocultan solos al día siguiente de su fecha (HU-40.25). Si se rechaza, se ocultan a mano. |
| **P-10** | ¿Aplican a esta base las decisiones de terceros del ADR 003 y NORTIC (sin Tailwind CDN, fuentes locales, OGTIC con integridad)? | Sí, como mejoras HU-40.21 a HU-40.23 **sin cambio visual**. HU-40.21 se vuelve obligatoria si se elige la opción A. |
| **P-11** | ¿Se autoriza reutilizar piezas de `Development` (submenú, accesibilidad, consentimiento)? | No por defecto. Se evalúan una a una solo si la CEO lo pide (HU-40.27). |
| **P-12** | ¿Se autoriza al equipo a hacer commits locales en la rama `test-78ab576…`? La autonomía aprobada el 2026-11-19 cubre solo `Development`. | Sí: commits locales en `test-78ab576…`, uno por historia aprobada por QA y reviewer, sin push, sin merge y sin despliegue. **Requiere confirmación expresa de la CEO.** |
| **P-13** | ¿Quién verifica en producción el estado de Elementor y su licencia, y qué tema está activo? | TIC o el dueño, antes del ADR. Solo es obligatorio si se elige C1. |

## 8. Riesgos y supuestos
| # | Riesgo o supuesto | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R-40.1 | El estado de producción (tema activo, plugins activos, contenido y valores guardados) **no se infiere del repositorio** | `[Seguro]` · Alto | La migración se valida en lmd.local; la de producción la ejecuta el dueño con TIC tras una simulación |
| R-40.2 | Hacer editable una sección cambie su aspecto sin querer | `[Probable]` · Alto | Línea base y CA-40.03 en cada historia; QA compara a 4 anchos |
| R-40.3 | Los estilos inline y Tailwind por CDN impidan que el editor muestre la portada idéntica (opción A) | `[Probable]` · Medio | HU-40.21 y HU-40.22 antes de las secciones |
| R-40.4 | Publicar en un portal del Estado cifras o calificaciones sin fuente | `[Probable]` · Alto | P-02: marcar como pendientes y exigir confirmación antes de producción |
| R-40.5 | Al quitar el relleno, algunas secciones quedan vacías el primer día | `[Seguro]` si no hay contenido real · Medio | P-01: Comunicaciones carga contenido antes de migrar |
| R-40.6 | La opción C1 dependa de una licencia comercial vencida o de un plugin inactivo | `[Especulando]` · Alto | Verificar antes del ADR (P-13) |
| S-40.1 | La rama `Development` (Sprints 5-6) queda aparte y no es base. Lo que hay allí solo se reutiliza con autorización (HU-40.27) | `[Seguro]` (mensaje de la CEO) | — |
| S-40.2 | Los valores guardados de las opciones retiradas del Customizer (slides, cifras, agenda, mesa de ayuda, transparencia) siguen en la base de datos local y se pueden migrar | `[Probable]` (README de 58b2e4e) | La simulación de la migración (CA-40.49) lo confirma |
| S-40.3 | En la rama base, el hijo no sobrescribe la portada: la portada es del padre | `[Seguro]` (inventario) | La lógica editable va en el padre (ADR 001) |

## 9. Interfaz
**Sí, requiere UX**, pero solo para las **pantallas de edición**: cómo se presenta cada sección en el modo elegido, los avisos de campo vacío y la vista previa. La portada pública no se rediseña: su referencia es la línea base de HU-40.1.

## 10. Definition of Done (según las instrucciones del proyecto)
- Los criterios de aceptación tienen pruebas y todas están en verde. Lo que no se pueda probar en runtime en lmd.local se declara como no verificado.
- `php -l` sin errores en cada PHP modificado.
- QA APROBADO, con nota `QA/QA - portada-diseno-inicial-contenido-editable.md` que incluye la comparación con la línea base.
- Code reviewer sin hallazgos bloqueantes.
- README del tema actualizado: uso del modo edición, migración y versión SemVer menor (la feature sube de `2.0.0-dev` a la siguiente menor; la cifra exacta la fija el ADR). La versión se actualiza también en `style.css` y `LMD_VERSION`.
- Documentación en el vault: UX, ADR, QA, decisiones y guía de edición.
- Sin commits, push, merge ni despliegue fuera de lo autorizado (P-12).

Spec lista para aprobación del dueño.
