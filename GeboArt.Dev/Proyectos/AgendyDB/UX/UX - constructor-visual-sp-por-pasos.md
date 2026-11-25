---
tags: [AgendyDB, ux]
---
# UX - constructor-visual-sp-por-pasos

Proyecto: [[AgendyDB]] (índice [[Proyectos/AgendyDB/Inicio]]). Spec: [[Proyectos/AgendyDB/Specs/Spec - constructor-visual-sp-por-pasos|Spec - constructor-visual-sp-por-pasos]] (APROBADA 2026-11-19; enmiendas de la sección 10.1 del ADR). ADR: [[Proyectos/AgendyDB/ADR/ADR 002 - constructor-visual-sp-por-pasos|ADR 002 - constructor-visual-sp-por-pasos]] (APROBADO por el dueño). Dependencia: [[Proyectos/AgendyDB/Specs/Spec - Migraciones con Stored Procedures|Spec - Migraciones con Stored Procedures]] (HU9, HU12, HU13). Design system: `design-system/agendydb/MASTER.md` (existente, respetado; no se crea uno nuevo).

**Estado: APROBADO (2026-11-19).** Revisión 2 (2026-11-19): incorpora la sección 10.2 del ADR 002. P11, P12, P13 y PA-2..PA-9 confirmadas por el dueño; PA-1 aprobada con 4 tipos; PA-10 retirada (resuelta por D-15). D-4 aprobada en la opción (a) "Leer un dato de una fila". D-15 aprobada: el usuario elige Origen o Destino. **D-16 sigue pendiente**: mientras no se publique, "Aplicar en Origen" se muestra deshabilitado con su motivo (`capabilities.applySource = false`).

Usuario objetivo (P9): persona sin conocimientos de SQL. Todo se maneja con selectores y frases en lenguaje llano. El SQL solo aparece como vista secundaria. **El usuario elige explícitamente en qué base trabaja y aplica: Origen o Destino (D-15). No hay valor por defecto.**

## 1. Historias cubiertas
HU1-HU18 de la spec. Must: HU1, HU2, HU3, HU4, HU5, HU7, HU8, HU9, HU10, HU12, HU15, HU17, HU18. Should: HU6, HU13, HU14. Could: HU11, HU16. HU9, HU12 y HU13 dependen de Migraciones 0.2.0 (ADR 001, fase 0): su UI se diseña ahora y se activa cuando esa entrega exista. HU1 (4 tipos), HU5 (lectura de una fila, D-4a), HU9 (conexión elegida), HU14 (conexión preferida y versiones aplicadas) y HU15 (catálogo por conexión) siguen las enmiendas del ADR 002, sección 10.1.

## 2. Recomendación y justificación del stack visual
- Stack detectado (`apps/web/package.json`): React 19 + TypeScript + Vite, CSS propio con variables (`index.css`), `@tanstack/react-query`, `react-hot-toast`, `react-hook-form`, `zod`. Hay un design system existente (MASTER.md), así que se sigue el caso "proyecto existente con design system": **sin librería de componentes nueva** (ni FlyonUI, ni Shadcn, ni Mantine). Confirmado por el ADR 002, sección 3.
- Componentes: los patrones actuales (`.glass-panel`, `.btn`, `.btn-primary`, `.btn-secondary`, inputs y selects nativos) más estas piezas nuevas con el mismo estilo: selector de conexión, tarjeta de paso, lista anidada, constructor de condición, selector de tabla con buscador, panel de vista previa con pestañas, diálogo de aplicación y panel de versiones aplicadas.
- Primitivas Baseline (HV-FE-001, ADR 3): `<dialog>` con `showModal()` para los diálogos; selector de tipo de paso con `popover`; combobox ARIA propio; selector de conexión como `radiogroup` nativo.
- Iconografía: **texto visible y, como mucho, SVG en línea decorativos (`aria-hidden`)**, sin emojis que hagan de iconos. Sin librería de iconos (ADR 3).
- Gráficos: **no aplica**. La feature no tiene analítica.
- Editor SQL: `<pre>` de solo lectura (ADR 3).

## 3. Flujos de usuario y arquitectura de pantalla
Tipo de producto: herramienta de escritorio de densidad media, con formulario guiado y vista previa. No es un dashboard, así que no hay Bento Grid. Se reutiliza el App Shell actual (barra lateral de `App.tsx` con la pestaña "Constructor Visual", cabecera con tema claro/oscuro).

### 3.1 Puntos de entrada (HU10)
1. Pestaña "Constructor Visual" → subnavegación superior (tabs accesibles): **"Tablas"** (el contenido actual, sin cambios) | **"Procedimientos por pasos"** (lo nuevo).
2. Panel "Generar SP" de una tabla → encima de la fila actual de operaciones se añade un selector de modo con 3 opciones (radiogroup en tarjetas; PA-9 confirmada):
   - "Operación rápida por tabla (CRUD)": muestra INSERT/GET/UPDATE/DELETE como hoy.
   - "Escribir SQL a mano (Raw)": muestra el modo CUSTOM actual sin cambios.
   - "Constructor por pasos": descripción "Sin necesidad de escribir SQL". Abre el constructor con un paso nuevo cuya tabla es la seleccionada y con la conexión **Origen preseleccionada** solo porque la tabla viene de la subpestaña "Tablas", que lee Origen; el usuario la ve marcada y rotulada, y puede cambiarla. Si la definición ya tenía otra conexión preferida, prevalece la elección explícita que haga el usuario en el editor.
   - CRUD y Raw conservan su comportamiento, sus textos, su endpoint y su conexión (Origen).

### 3.2 Flujo principal (camino feliz)
1. Lista de procedimientos → "Nuevo procedimiento por pasos".
2. **Elegir la base de trabajo** en la cabecera del editor: "¿En qué base quieres trabajar?" Origen / Destino. Sin valor por defecto en una definición nueva; si la definición tiene `PreferredRole`, se preselecciona esa.
3. **Sección 1 - Datos del procedimiento** (HU1): nombre, carpeta (esquema), datos de entrada y datos de salida.
4. **Sección 2 - Valores intermedios** (HU2): opcional.
5. **Sección 3 - Pasos** (HU3-HU6, HU15, HU18): añadir, editar, anidar, reordenar.
6. La vista previa (HU7) se va actualizando en el panel lateral. Pestaña "Qué hará" por defecto, pestaña "SQL" secundaria.
7. **Sección 4 - Revisar y aplicar** (HU8, HU9): resumen de errores y avisos → "Aplicar en {Origen|Destino}" → diálogo → resultado.
8. Guardar (HU14) está disponible en todo momento desde la cabecera; también se puede guardar incompleto y sin conexión elegida.

Las 4 secciones se muestran en un indicador de progreso no lineal ("Paso 2 de 4 · Valores intermedios"). Se puede saltar a cualquier sección y cada una indica su estado: "Completo", "Falta información (N)" u "Opcional".

### 3.3 Flujo de cambio de conexión (D-15, HU15)
1. El usuario marca la otra tarjeta del selector (clic, Espacio o flechas).
2. Si hay pasos que usan tablas, la web vacía la caché de catálogo, recarga las tablas usadas desde la nueva base y vuelve a pedir la vista previa. Durante la recarga, el selector muestra "Revisando los pasos en la base {rol}..." (`aria-busy`) y "Aplicar" queda deshabilitado.
3. Al terminar, aviso en `aria-live="polite"` y en un panel bajo la cabecera: **"Se han revisado los pasos para la base {Origen|Destino}: N por corregir."** (o "Todo sigue siendo válido en la base {rol}." si N = 0). Cada paso afectado queda con E-26/E-27 y enlace desde el resumen de errores.
4. El cambio no modifica la definición ni borra pasos: si el usuario vuelve a la conexión anterior, los errores desaparecen tras revalidar.
5. Si la nueva base usa otro motor, su tarjeta está deshabilitada de antemano (W-10) y no se puede marcar.

### 3.4 Caminos de error por historia
| HU | Error | Comportamiento |
|---|---|---|
| HU1 | Nombre vacío, inválido (D-14) o largo; dato duplicado | Mensaje junto al campo (catálogo E-01..E-04). La vista previa muestra "Corrige los errores para ver el SQL" en lugar del SQL. "Aplicar" deshabilitado con motivo visible. |
| HU2 | Eliminar un valor que usan N pasos | Diálogo "«subtotal» se usa en 2 pasos (Paso 3, Paso 7). Si lo eliminas, esos pasos quedarán incompletos." [Cancelar] [Eliminar valor]. |
| HU3 | Falta la fuente, tipo incompatible, valor fijo mal escrito, lectura sin clave | Error en el campo del paso (E-10..E-19, E-33, E-39, E-68, E-69). La tarjeta pasa a "Falta información". |
| HU4 | Comparación incompleta; más de 10 comparaciones; operador no válido para el tipo | Error en la fila de la comparación (E-20, E-35, E-38). |
| HU5 | Columna sin valor; columna no rellenable; modificar sin condición; "Consultar datos" en PostgreSQL | Error en la fila de la columna (E-24, E-34). Aviso obligatorio de "TODAS las filas" con casilla. En PostgreSQL se ofrece "Leer un dato de una fila" (4.6) y una definición importada con "Consultar datos" muestra E-36. |
| HU6 | Eliminar una decisión con hijos | Diálogo "Se eliminarán 5 pasos (esta decisión y los 4 que contiene)". |
| HU9 | Sin conexión elegida, conexión no disponible o de otro motor, Origen no disponible (D-16), rutina ajena, conflictos, opción desactivada, conexión o definición cambiada tras la comprobación, fallo de la base, resultado desconocido | Estados del diálogo de aplicación (4.9). Nunca se aplica nada sin confirmación de la conexión. |
| HU11 | Archivo inválido, versión no admitida o motor sin conexión compatible | E-60, E-62, E-63. Se conserva el contenido actual. |
| HU14 | Conflicto de edición; definición eliminada; demasiado grande | E-53, E-54, E-64. Los cambios siguen en pantalla. |
| HU15 | Sin conexión elegida; base inaccesible; objeto que ya no existe en la base elegida | E-66 en el selector de tabla; E-47 con "Reintentar" e "Ir a Conexiones"; E-26/E-27 en el paso. No hay campo de texto libre fuera del modo avanzado. |
| HU16 | Fragmento prohibido; SQL a mano sin modo avanzado | E-30, E-37, con la etiqueta "SQL a mano". |
| HU18 | Paso 101 o nivel 6 | El botón "Añadir paso" o la opción "Decidir" quedan deshabilitados con un motivo visible (no solo `title`). |

## 4. Pantallas y componentes

### 4.1 Pantalla A - Lista "Procedimientos por pasos" (HU14)
- Cabecera: título "Procedimientos por pasos". Resumen de conexiones del proyecto en texto: "Origen: <conexión> · base <base> · <motor>" y "Destino: <conexión> · base <base> · <motor>" (o "Origen: sin configurar"). Botón principal "Nuevo procedimiento". Menú secundario "Importar desde archivo" (HU11).
- Fila de cada definición guardada: nombre en `--font-display`; debajo, en `--text-secondary`, "Carpeta dbo · 12 pasos · modificado el 19/11/2026"; chips: estado (Incompleto / Listo para aplicar) y **"Última aplicación: Origen · 19/11/2026"** o **"Última aplicación: Destino · 19/11/2026"** (o "Sin aplicar"; si la última falló, "Última aplicación fallida: Destino"). Acciones: Abrir (la fila entera es un enlace) y menú "Más acciones": Duplicar, Exportar, Versiones aplicadas y Eliminar definición (con confirmación; no borra nada en ninguna base).
- Aislamiento: solo se muestran las definiciones del proyecto activo.

### 4.2 Pantalla B - Editor del constructor
Wireframe de escritorio (≥1024px):
```
+--------------------------------------------------------------------------------------------------+
| < Procedimientos   usp_alta   [Incompleto]                                                       |
| ¿En qué base quieres trabajar?                                                                   |
| ( ) Origen                                   ( ) Destino                                         |
|     Dev-Origen · base ventas_dev · SQL Server    Prod-Destino · base ventas · SQL Server         |
| 12 de 100 pasos · 3 de 5 niveles · 2 por corregir  [Modo avanzado: no] [Más v] [Guardar] [Aplicar en Destino] |
+--------------------------------------------------------------------------------------------------+
| (1) Datos del procedimiento  (2) Valores intermedios  (3) Pasos  (4) Revisar y aplicar           |
+--------------------------------------------------+-----------------------------------------------+
| EDITOR (7/12)                                    | VISTA PREVIA (5/12, sticky)                   |
| [Resumen de errores: "Hay 2 cosas por corregir"] | [Qué hará] [SQL]  Actualizada                 |
| Sección activa ...                               | 1. Recibe id (número entero)...               |
|                                                  | [Copiar SQL]                                  |
|                                                  | La vista previa no toca ninguna base.         |
+--------------------------------------------------+-----------------------------------------------+
```
Grilla: 12 columnas, editor de 7 y vista previa de 5, separación de 1.5rem. Las 4 secciones del editor se apilan en scroll único con anclas: el indicador de progreso hace scroll a cada sección y mueve el foco a su encabezado.

#### 4.2.1 Selector de conexión (`ConnectionSelector`, D-15)
- `fieldset` con `legend` visible "¿En qué base quieres trabajar?" y `radiogroup` nativo de dos tarjetas. Ayuda permanente bajo el título: "Las tablas que elijas y el lugar donde se aplique el procedimiento salen de esta base."
- Cada tarjeta (mínimo 44px de alto, toda la tarjeta es la etiqueta del radio):
  - Línea 1, en `--font-display` 600: **"Origen"** o **"Destino"**.
  - Línea 2, en `--text-secondary`: "<conexión> · base <base> · <motor>". Nunca la cadena de conexión.
  - Descripción llana de una línea: Origen "La base de referencia desde la que se comparan los cambios." / Destino "La base que recibe los cambios al sincronizar."
- **Sin valor por defecto**: en una definición nueva ninguna tarjeta está marcada. Mientras no se elija: el selector de tablas muestra E-66, la vista previa muestra "Elige la base de trabajo para ver la vista previa", "Aplicar" muestra el motivo "Elige primero en qué base trabajar" y el botón se rotula "Aplicar". Se puede escribir nombre, datos y valores intermedios.
- Definición guardada: se preselecciona `PreferredRole` (la última elección del usuario) y la tarjeta lleva el texto "Última elección".
- Estados de cada tarjeta:
  - No configurada: deshabilitada con "Sin configurar" y enlace "Ir a Conexiones" (el enlace queda fuera del radio para ser enfocable).
  - Motor distinto al de la definición: deshabilitada con el texto W-10 visible.
  - Inaccesible tras elegirla: la tarjeta sigue marcada y muestra E-47 con [Reintentar].
  - Origen con D-16 pendiente: **se puede elegir** para editar y leer tablas; la tarjeta muestra la nota "Aplicar en Origen aún no está disponible" y el botón de aplicar queda deshabilitado con E-70 (4.8).
- El rol nunca se distingue solo por color: siempre lleva el texto "Origen" o "Destino". La tarjeta marcada usa borde 2px `--accent-primary` y fondo `--bg-secondary`; el texto sigue en `--text-primary`.
- Al cambiar la conexión se aplica el flujo 3.3.

### 4.3 Sección 1 - Datos del procedimiento (HU1)
- "Nombre del procedimiento" (input; ayuda permanente: **"Empieza por una letra. Después, letras sin tildes, números o guion bajo (_). Sin espacios. Máximo 63 caracteres."**; regla D-14 `^[A-Za-z][A-Za-z0-9_]{0,62}$`, la misma para datos y valores intermedios).
- "Carpeta de la base (esquema)": select que se rellena con los esquemas **de la base elegida**. Valor por defecto según P13 (dbo / public). Sin conexión elegida: deshabilitado con "Elige primero en qué base trabajar".
- Subsección "Datos que recibe y devuelve", con una fila por dato:
  - Nombre | Dirección (select: "Dato de entrada" / "Dato de salida") | Tipo (select con **4 opciones**, PA-1; ver P12) | acciones Subir, Bajar y Quitar (44×44 con `aria-label` "Subir dato 2").
  - Botones "Añadir dato de entrada" y "Añadir dato de salida" (preseleccionan la dirección).
  - Estado vacío: "Este procedimiento aún no recibe ni devuelve datos. Es opcional."
- Un dato importado con tipo NUMBER se muestra como "Número entero" y se conserva tal cual (ADR 2.8); no hay aviso para el usuario.
- Las palabras IN/OUT/OUTPUT y los tipos SQL no aparecen aquí. Solo se ven en la pestaña SQL.

### 4.4 Sección 2 - Valores intermedios (HU2)
- Descripción: "Valores con nombre que el procedimiento calcula y usa en pasos posteriores. No se reciben ni se devuelven."
- Fila: Nombre | Tipo (las mismas 4 opciones) | Quitar. Debajo de cada valor en uso: "Se usa en 2 pasos" con enlaces a esos pasos.
- Estado vacío: "Sin valores intermedios. Añade uno si necesitas guardar un resultado para usarlo después." [Añadir valor intermedio].
- Datos y valores comparten el espacio de nombres (PA-7 confirmada): E-04.

### 4.5 Sección 3 - Pasos (estructura anidada)
- Lista ordenada anidada (`<ol>` dentro de `<ol>`). Cada rama de una decisión es una sublista con un encabezado visible: "Entonces" / "Si no".
- **Tarjeta de paso** (plegada): línea 1 "Paso 2.1" + tipo en lenguaje llano + chip de estado; línea 2 la frase llana; línea 3 (si nivel > 1) "Nivel 2 · rama Entonces de «Si id es mayor que 0»". Acciones: "Editar"; menú "Más": Subir, Bajar, Mover a..., Duplicar, Eliminar.
- **Tarjeta desplegada**: formulario del tipo de paso con botón "Listo". Solo una desplegada a la vez; el foco vuelve a la tarjeta al plegarla.
- **Insertar**: "+ Añadir paso aquí" al final del nivel raíz, de cada rama y entre pasos. Abre el **selector de tipo de paso** (`popover`, 5 opciones de 44px con descripción):
  - "Calcular un valor": da valor a un valor intermedio o a un dato de salida.
  - "Decidir (si... entonces... si no...)": hace unos pasos u otros según una condición.
  - "Guardar fila nueva": añade una fila a una tabla.
  - "Modificar filas": cambia valores de filas existentes.
  - "Consultar datos": en SQL Server, "Devuelve filas de una tabla a quien ejecute el procedimiento." En PostgreSQL, "Lee un dato de una fila concreta y lo guarda en un valor." y abre el formulario "Leer un dato de una fila" (D-4a, ver 4.6).
- **Mover a...**: diálogo con los destinos válidos. Excluye el propio paso y sus descendientes, y no ofrece destinos que superen el nivel 5.
- Sangría: 1.5rem por nivel en ≥640px, con línea vertical `--border-color` por rama. En <640px, 0.75rem por nivel con tope visual en el nivel 3; desde ahí la profundidad se indica con el texto "Nivel N".
- Decisión con "Entonces" vacía: aviso W-03, no error (PA-5 confirmada).

### 4.6 Formularios por tipo de paso
**Calcular un valor (HU3)**
- "¿Qué valor quieres calcular?": select agrupado en "Valores intermedios" y "Datos de salida". Nunca lista datos de entrada.
- "¿De dónde sale?": radiogroup con el catálogo P11 (confirmado) más la fuente D-4a:
  1. "Un valor fijo": input según el tipo (texto libre; número con `inputmode="numeric"` o `"decimal"`, coma o punto, PA-2; Sí/No con dos radios). Ayuda: "Se usará exactamente lo que escribas".
  2. "Otro dato o valor": select agrupado (entrada / salida / intermedios), filtrado por tipo compatible.
  3. "Un cálculo entre dos valores": [operando] [operación: "más", "menos", "por", "dividido entre"] [operando]. Solo tipos numéricos; "dividido entre" exige destino "Número con decimales" (E-39).
  4. "Un resumen de una tabla": [tabla (HU15)] [resumen: "Sumar", "Contar filas", "El menor", "El mayor", "Promedio"] [columna] + "Solo las filas que cumplan..." (opcional).
  5. **"Un dato de una fila concreta"**: abre el formulario "Leer un dato de una fila" (abajo).
- Frase en vivo: "Se leerá: Calcula «subtotal» como la suma de «importe» en la tabla «lineas»."

**Leer un dato de una fila (D-4a; SQL Server y PostgreSQL por igual)**
Mismo formulario, mismos textos y misma frase en los dos motores. Se llega desde la fuente 5 de "Calcular un valor" (los dos motores) o desde "Consultar datos" en PostgreSQL (crea un paso "Calcular un valor" con esta fuente preseleccionada; la tarjeta se rotula "Leer un dato de una fila").
1. **"¿De qué tabla?"**: selector de tabla (HU15) que solo ofrece tablas con clave principal. Las tablas sin clave aparecen deshabilitadas con el motivo E-68 (no se ocultan, para que el usuario entienda por qué no puede elegirlas).
2. **"¿Qué dato quieres leer?"**: select de columnas de esa tabla con "nombre · tipo llano". Las columnas cuyo tipo no es compatible con el destino se deshabilitan con E-15.
3. **"¿Qué fila? Indica su clave"**: tabla `KeyValueTable` con una fila por cada columna de la clave principal, ya listadas y no eliminables: "Columna de la clave" (texto fijo, p. ej. «id_pedido · Número entero") | "Valor" (valor fijo o dato/valor compatible). Ayuda: "La clave identifica una sola fila. Hace falta un valor para cada columna de la clave." Falta alguno: E-69 en esa fila.
4. **"¿Dónde se guarda?"**: select agrupado "Valores intermedios" / "Datos de salida" (el dato de salida es lo que recibe quien ejecuta el procedimiento).
5. Aviso permanente W-06: "Si no hay ninguna fila con esa clave, «{x}» quedará sin valor."
6. En PostgreSQL, nota fija sobre el formulario: "En PostgreSQL el procedimiento devuelve datos sueltos a través de los datos de salida, no listados de filas."
- Frase en vivo y en la vista previa: "Lee «total» de la fila de «pedidos» cuya clave «id_pedido» es «id» y lo guarda en «importe»."
- Si se cambia la tabla, la columna y la clave se vacían. Si se cambia de conexión y la tabla ya no tiene clave o cambió la clave, el paso queda con E-68/E-69.

**Decidir (HU4)**
- Constructor de condición, una fila por comparación: [operando izquierdo] [operador] [operando derecho]. El derecho se oculta con "no tiene valor" / "tiene valor".
- Con 2 o más filas: "Se deben cumplir: todas / al menos una". Máximo 10 comparaciones (E-38): "+ Añadir comparación" queda deshabilitado con el motivo.
- Operadores por tipo (P11): con Texto y Sí/No solo igual, distinto, no tiene valor y tiene valor (E-35 si llega uno no válido por importación o cambio de tipo).
- Frase en vivo: "Si id es mayor que 0 y total tiene valor".
- Sublistas "Entonces" y "Si no (opcional)". "Si no" vacía: "Sin pasos. Si la condición no se cumple, el procedimiento continúa."

**Guardar fila nueva (HU5)**
- [Tabla (HU15)] y tabla editable "Columna → Valor que se guarda". Botones "+ Añadir columna" y "Añadir todas las obligatorias".
- Indicadores por columna: "Obligatoria", "Se rellena sola" (identidad o calculada) y "Opcional". Columnas no rellenables (tipo fuera de los 4, identidad, calculada) deshabilitadas con E-34 (PA-4 confirmada). Columna `bigint`: aviso W-04.
- Aviso no bloqueante W-01 si falta alguna obligatoria.

**Modificar filas (HU5)**
- [Tabla]; "Columnas que cambian"; "¿Qué filas se modifican?":
  - (por defecto) "Solo las filas que cumplan una condición".
  - "Todas las filas de la tabla" → panel de aviso (borde `--accent-warning`, fondo `--bg-secondary`, texto `--text-primary`): **"Esto modificará TODAS las filas de la tabla «pedidos» en la base {Origen|Destino}."** + casilla obligatoria "Entiendo que se modificarán todas las filas". Sin la casilla, E-21.
  - Condición vacía = "Todas las filas". Si cambia la tabla, la casilla se desmarca.
- Chip "Afecta a todas las filas" en la tarjeta plegada; el aviso se repite en el diálogo de aplicación.

**Consultar datos (HU5, solo SQL Server)**
- [Tabla]; "Columnas que se devuelven" (casillas + "Seleccionar todas"); "Solo las filas que cumplan..." (opcional).
- Nota: "El resultado se entrega a quien ejecute el procedimiento."
- En PostgreSQL esta opción abre "Leer un dato de una fila" (arriba). Una definición PostgreSQL importada con un paso "Consultar datos" lo muestra con E-36.

**Selector de tabla y columnas (HU15)**
- Combobox con buscador (patrón ARIA combobox + listbox): "esquema.tabla" agrupadas por esquema. Columnas con "nombre · tipo llano" (Texto, Número entero, Número con decimales, Sí / No, Otro tipo).
- **Rótulo: "Tablas de la base {Origen|Destino}"** (siempre con el rol elegido; desaparece el rótulo fijo "Tablas de la base destino").
- Estados: sin conexión elegida E-66 ("Elige en qué base trabajar: Origen o Destino.") con el foco llevando al selector de conexión; cargando "Leyendo las tablas de la base {rol}..." (`aria-busy`); vacío "La base {rol} no tiene tablas."; error E-47 ("No se puede conectar con la base {rol}. Comprueba esa conexión en Conexiones.") [Reintentar] [Ir a Conexiones]; tiempo agotado E-55 [Reintentar]; sin resultados "Ninguna tabla coincide con «xx»."
- Las tablas de control de AgendyDB (`SchemaVersions*`) no se ofrecen nunca.

### 4.7 Panel de vista previa (HU7)
- Pestañas **"Qué hará"** (por defecto) y **"SQL"** ("SQL para técnicos").
- "Qué hará": lista numerada con la numeración y sangría de la estructura; cada frase enlaza al paso; sin palabras clave SQL; nombres entre «» (PA-3 confirmada) y valores fijos entre comillas tipográficas.
- "SQL": `<pre>` de solo lectura con scroll, fondo `--bg-primary` y borde `--border-color`. "Copiar SQL" con confirmación "SQL copiado" en `aria-live` y toast. Nota: "Al aplicar, AgendyDB decidirá si crea o modifica el procedimiento en la base elegida. Solo puede cambiar la primera línea." En PostgreSQL: "En PostgreSQL se guarda como función."
- Frescura: chip "Actualizada" / "Actualizando..." / "Desactualizada"; debounce de 600 ms (ADR 5.3) y "Actualizar ahora". Desactualizada: contenido atenuado con rótulo y "Copiar SQL" deshabilitado. Al cambiar de conexión, la vista previa pasa a "Actualizando...".
- Sin conexión elegida: "Elige la base de trabajo para ver la vista previa."
- Pie fijo: "La vista previa no ejecuta nada en ninguna base de datos."

### 4.8 Sección 4 - Revisar y aplicar
- Resumen: base elegida ("Se trabajará en: Destino · Prod-Destino · base ventas"), N datos de entrada, N de salida, N valores intermedios, N pasos, nivel máximo.
- Lista de **errores** (bloquean) y **avisos** (no bloquean), cada uno con enlace al elemento.
- Acciones: **"Aplicar en Origen"** o **"Aplicar en Destino"** (principal; el rol va en el texto), "Añadir como versión del proyecto" (HU13; visible solo si está disponible), "Exportar a archivo" (HU11) y "Versiones aplicadas" (4.10).
- "Aplicar" deshabilitado, con el motivo en texto junto al botón (no solo `disabled`):
  - Sin conexión elegida: "Elige primero en qué base trabajar."
  - **Origen elegido y D-16 pendiente (`applySource = false`)**: botón "Aplicar en Origen" deshabilitado con E-70: "Aplicar en Origen aún no está disponible en esta versión. Aplica en Destino o actualiza AgendyDB." + enlace "Cambiar a Destino" que lleva el foco al selector.
  - Hay errores: "Corrige 2 errores para poder aplicar."
  - Vista previa no actualizada, revalidación de conexión en curso, base no disponible o aplicación en curso: el motivo correspondiente.

### 4.9 Diálogo "Aplicar en {Origen|Destino}" (HU9)
`<dialog>` modal (`showModal()`, foco al título, devuelto al botón que lo abrió). Fases:
1. **Comprobando** (solo lectura): "Comprobando «dbo.usp_alta» en la base {rol}..."
2. **Confirmación**:
   - Bloque fijo: **"Se aplicará en: {Origen|Destino} · <conexión> · base <base> · <motor>"** + enlace "Cambiar conexión" (cierra el diálogo sin aplicar y lleva el foco al selector de conexión de la cabecera). No hay selector dentro del diálogo.
   - **Casilla obligatoria de conexión**, siempre desmarcada al abrir: "Entiendo que se aplicará en {Origen|Destino} («<conexión>» · base «<base>»)." con `aria-describedby` apuntando al bloque fijo. Mientras no esté marcada, el botón principal está deshabilitado y debajo se lee "Marca la casilla para confirmar la base." (E-52 si el servidor la rechaza).
   - Mensaje según el estado de la rutina **en la base elegida**:
     - No existe: "Se creará un procedimiento nuevo «dbo.usp_alta»." Botón **"Crear en {Origen|Destino}"**.
     - Gestionado por AgendyDB: "**Se modificará una rutina existente** creada con AgendyDB. Su definición actual se sustituirá por esta." Botón **"Modificar en {Origen|Destino}"**.
     - Ajeno (adopción): aviso "Se modificará una rutina existente **que no se creó con AgendyDB**. Antes de cambiarla, AgendyDB guardará en esa base una copia de su definición original para que puedas restaurarla desde Scripts versionados." + aviso W-07 si aplica + casilla obligatoria de adopción. Botón **"Adoptar y modificar en {Origen|Destino}"**, deshabilitado hasta marcar las dos casillas.
     - Carpeta inexistente / conflicto de tipo / de firma / opción procedural desactivada: E-08, E-41, E-42, E-40 con la acción para resolverlo y "No se ha cambiado nada". Solo "Cerrar" (y, para E-40, el enlace a la opción).
   - **Si el rol es Origen**: panel de aviso W-09 (borde `--accent-warning`, texto `--text-primary`): "Vas a aplicar en Origen. La próxima comparación con Destino mostrará este procedimiento como diferencia." Debajo, en `--text-secondary`: "Si lo llevas a Destino con la sincronización, allí quedará como rutina no creada con AgendyDB."
   - **Si el rol es Origen y D-16 no está publicado**: el diálogo no llega a esta fase porque el botón de 4.8 está deshabilitado. Si se abre por otra vía (p. ej. la capacidad cambia durante la sesión), se muestra el estado E-70 con solo "Cerrar" y "Cambiar conexión".
   - Se repiten los avisos de "Afecta a todas las filas" (lista de pasos).
   - Acciones: [Cancelar] (secundario, a la izquierda) y botón principal con verbo y rol. Escape cierra.
3. **Aplicando**: "Aplicando en {rol} · <conexión>..." (`aria-busy`). Botones deshabilitados y Escape inactivo.
4. **Resultado**:
   - Éxito (`role="status"`): "Listo. «dbo.usp_alta» se creó/modificó en {Origen|Destino} · <conexión> (base <base>) el 19/11/2026 a las 14:03 UTC." En adopción: "Se guardó en la base una copia de la definición original." Siempre: "AgendyDB guardó esta versión en Versiones aplicadas." Enlaces "Ver en Historial" (HU12) y "Versiones aplicadas". Si es Origen, se repite W-09.
   - **Huella invalidada (rechazo, `role="alert"`)**:
     - Conexión o rol cambiados desde la comprobación (p. ej. se intercambiaron Origen y Destino en Conexiones): E-67 "La conexión {Origen|Destino} cambió desde la comprobación. Vuelve a pulsar «Aplicar» para revisarla." + "No se ha cambiado nada." Botón "Volver a comprobar" (repite la fase 1 con la conexión actual y desmarca las casillas).
     - Definición cambiada desde la comprobación: E-49 + "Volver a comprobar".
   - Ocupado: E-51 + "Reintentar".
   - Fallo: mensaje del catálogo + "No se ha cambiado nada en la base {rol}." + "Ver detalle técnico" (plegado, saneado, sin cadena de conexión).
   - Desconocido: E-48 "No pudimos confirmar si se aplicó. Revisa el Historial antes de volver a intentarlo."

### 4.10 Versiones aplicadas (copia previa local, HU14)
- Panel lateral o diálogo "Versiones aplicadas de «usp_alta»", accesible desde la sección 4, el resultado de aplicar y el menú de la lista.
- Filtro por rol con dos pestañas "Origen" / "Destino" (sin preselección distinta de la conexión elegida en el editor).
- Fila: fecha y hora UTC · operación en llano (Creado / Modificado / Adoptado y modificado) · conexión. Acción "Abrir como borrador".
- "Abrir como borrador" muestra confirmación: "Se abrirá la versión aplicada el 19/11/2026 como borrador. No se aplica nada hasta que pulses «Aplicar». Tus cambios sin guardar se perderán." [Cancelar] [Abrir como borrador].
- Nota fija: "AgendyDB guarda las 20 últimas versiones aplicadas por cada base."
- Vacío: "Todavía no se ha aplicado este procedimiento en {rol}."

### 4.11 Modo avanzado (HU16)
- Interruptor "Modo avanzado (SQL a mano)", desactivado por defecto, con diálogo de activación. No se puede desactivar mientras existan pasos con SQL a mano (PA-6 confirmada): "Hay 2 pasos con SQL a mano. Quítalos para desactivar el modo avanzado."
- Con el modo activo: chip "Modo avanzado activo"; opción extra "Escribir SQL a mano" (textarea `monospace`) en fuentes, condiciones y "Consultar datos"; la tarjeta lleva el chip "SQL a mano".

### 4.12 Componentes reutilizables (inventario para el arquitecto)
`ModeSelector`, `BuilderHeader`, **`ConnectionSelector`**, `SectionStepper`, `FieldRow`, `TypeSelect` (4 tipos), `StepList` / `StepCard` / `AddStepButton` / `StepTypePicker`, `ValueSourcePicker`, **`LookupForm`** + **`KeyValueTable`**, `ConditionBuilder`, `TablePicker` / `ColumnPicker`, `ColumnValueTable`, `AllRowsWarning`, `PreviewPanel`, `ErrorSummary`, `ConfirmDialog`, `ApplyDialog`, **`AppliedVersionsPanel`**, `StatusChip`. Nombres orientativos.

## 5. Especificación de componentes ricos
Sin KPI ni gráficos. Equivalentes:
- **Contadores de la cabecera**: "12 de 100 pasos · 3 de 5 niveles · 2 por corregir". `--text-secondary` .875rem y cifra `--text-primary` 600. A 90 pasos "Quedan 10 pasos" con borde `--accent-warning`; en el límite "Límite de 100 pasos alcanzado". `aria-live="polite"` solo al cruzar 90 y 100.
- **Tarjeta de conexión**: radio `--border-radius-md`, padding 1rem, borde 1px `--border-color` (control con contraste ≥3:1); marcada con borde 2px `--accent-primary`; deshabilitada con fondo `--bg-tertiary` y motivo en `--text-secondary` (sin bajar la opacidad del texto del motivo, para conservar 4.5:1).
- **StatusChip**: radio `--border-radius-sm`, padding .25rem .5rem, siempre con texto. Completo: borde `--accent-success`, fondo `--bg-success-subtle`. Falta información: borde `--accent-danger`, fondo `--bg-danger-subtle`. Aviso: borde `--accent-warning`, fondo `--bg-secondary`. Neutral: borde `--border-color`, texto `--text-secondary`. Texto siempre `--text-primary` salvo neutral. Chips "Última aplicación: {rol}" en neutral.
- **StepCard**: fondo `--bg-secondary`, borde 1px `--border-color`, radio `--border-radius-md`, `--shadow-sm`, padding 1rem; con error, borde izquierdo 4px `--accent-danger`.
- **Listado de definiciones**: filas de 56px mínimo; nombre `--font-display` 1rem; metadatos `--text-secondary` .875rem; chips a la derecha (debajo en móvil).
- **Bloque SQL**: `monospace` .875rem, interlineado 1.5, padding 1rem, radio `--border-radius-md`.

## 6. Estados de UI
| Pantalla / zona | Cargando | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Lista (A) | Esqueleto de 3 filas con `aria-busy` | "Aún no hay procedimientos por pasos. Crea el primero sin escribir SQL." [Nuevo procedimiento] | "No se pudo cargar la lista." [Reintentar] | Toast "Procedimiento guardado" | "Nuevo" deshabilitado si no hay ninguna conexión configurada, con el motivo |
| Sin conexiones (A y B) | - | Bloqueante: "Configura la conexión Origen o la conexión Destino para usar el constructor." [Ir a Conexiones] | - | - | Selector de tablas y "Aplicar" |
| Selector de conexión | "Leyendo las conexiones del proyecto..." | Ninguna elegida: sin marca y E-66 donde haga falta | Tarjeta inaccesible: E-47 [Reintentar] | Tarjeta marcada; tras cambiar, "Se han revisado los pasos para la base {rol}: N por corregir" | No configurada; motor distinto (W-10) |
| Editor (B) | "Abriendo «usp_alta»..." | Nuevo: foco en "Nombre"; secciones 2 y 3 vacías | Resumen de errores (`role="alert"` y foco solo tras Aplicar, Guardar o Añadir paso) | "Guardado a las 14:03" (`aria-live` polite) | Guardar mientras se guarda; Aplicar según 4.8 |
| Pasos | - | "Todavía no hay pasos. Añade el primero para decir qué hará el procedimiento." | Tarjeta con error y chip | Chip "Completo" | "+ Añadir paso" con 100 pasos; "Decidir" en nivel 5 |
| Selector de tabla | Ver 4.6 | Ver 4.6 | E-47, E-55, E-66 | Tabla elegida con su resumen de columnas | Sin conexión elegida o inaccesible |
| Leer un dato de una fila | Columnas y clave cargando (`aria-busy`) | "Elige una tabla para ver su clave." | E-68, E-69, E-15 | Frase en vivo completa | Tablas sin clave (E-68) |
| Vista previa | "Actualizando..." con contenido atenuado | "Añade un nombre y al menos un paso para ver qué hará." / "Elige la base de trabajo para ver la vista previa." | "Corrige los errores para ver el SQL." o E-50 [Reintentar] | "Actualizada" | "Copiar SQL" si no está actualizada |
| Diálogo aplicar | Comprobando / Aplicando | - | E-08, E-40..E-49, E-51, E-52, E-67, E-70 | Ver 4.9 | Botón principal sin casilla de conexión, sin casilla de adopción o en conflicto |
| Versiones aplicadas | "Leyendo versiones..." | "Todavía no se ha aplicado este procedimiento en {rol}." | "No se pudieron leer las versiones." [Reintentar] | Borrador abierto (toast) | - |
| Importar (HU11) | "Leyendo archivo..." | - | E-60, E-62, E-63, E-64 | "Definición importada" | - |

**Catálogo cerrado de mensajes (es).** Cada mensaje dice qué pasa y cómo corregirlo, sin texto del motor ni del proveedor y sin cadenas de conexión. `{rol}` se sustituye siempre por "Origen" o "Destino". Fuente de verdad de los códigos: `packages/core/builder/testdata/builder-error-codes.json` (ADR 5.7).

*Mensajes de la revisión 1 (se mantienen; los marcados con * cambian de texto por D-14 o D-15):*
| Id | Situación | Mensaje |
|---|---|---|
| E-01 | Nombre vacío | Escribe un nombre para el procedimiento. |
| E-02* | Nombre con caracteres no admitidos (D-14) | El nombre debe empezar por una letra y tener solo letras sin tildes, números o guion bajo (_), sin espacios. |
| E-03 | Nombre demasiado largo | El nombre puede tener como máximo 63 caracteres. Acórtalo. |
| E-04 | Nombre de dato o valor repetido | Ya existe un dato o valor llamado «{x}» (sin distinguir mayúsculas). Cambia uno de los dos nombres. |
| E-05 | Dato sin tipo | Elige qué tipo de información guarda «{x}». |
| E-06 | Dato o valor sin nombre | Escribe un nombre para este dato. |
| E-10 | Calcular sin destino | Elige qué valor quieres calcular. |
| E-11 | Calcular sin fuente | Elige de dónde sale el valor de «{x}». |
| E-12 | Valor fijo vacío | Escribe el valor fijo o elige otra fuente. |
| E-13 | Valor fijo no entero | «{v}» no es un número entero. Escribe solo cifras, por ejemplo 25. |
| E-14 | Valor fijo no decimal | «{v}» no es un número. Escribe cifras y, si hace falta, hasta 4 decimales, por ejemplo 12,50. |
| E-15 | Tipos incompatibles | «{a}» es {tipoA} y no puede recibir un valor de tipo {tipoB}. Elige un valor del mismo tipo. |
| E-16 | División entre 0 fijo | No se puede dividir entre 0. Cambia el segundo valor. |
| E-17 | Cálculo incompleto | Completa el cálculo: falta {lo que falta}. |
| E-18 | Valor usado que ya no existe | Este paso usa «{x}», que ya no existe. Elige otro valor. |
| E-20 | Comparación incompleta | Completa la comparación: falta {elegir el valor / el operador / con qué se compara}. |
| E-21 | Modificar todas las filas sin confirmar | Confirma que quieres modificar todas las filas o añade una condición. |
| E-22* | Tabla no elegida | Elige una tabla de la base {rol}. |
| E-23 | Sin columnas / más de 100 | Elige al menos una columna (máximo 100 por paso). |
| E-24 | Columna sin valor | Elige qué valor se guardará en «{col}». |
| E-25 | Columna repetida en el paso | La columna «{col}» aparece dos veces en este paso. Quita una. |
| E-26* | Tabla inexistente en la base elegida | La tabla «{t}» no existe en la base {rol}. Elige otra tabla o cambia de base. |
| E-27* | Columna inexistente en la base elegida | La columna «{col}» no existe en la tabla «{t}» de la base {rol}. Elige otra o quítala del paso. |
| E-28 | Límite de pasos, datos o valores | Has llegado al máximo de {100 pasos / 50 datos / 50 valores intermedios}. Elimina alguno o divide el procedimiento en dos. |
| E-29 | Límite de niveles | No se puede añadir otra decisión aquí: el máximo son 5 niveles de decisiones, una dentro de otra. |
| E-30 | procedural_forbidden_construct | Este SQL escrito a mano incluye una instrucción que AgendyDB no permite (por ejemplo, transacciones, borrados o cambios de estructura). Quítala para continuar. |
| E-40 | procedural_disabled | Este proyecto aún no permite aplicar procedimientos. Actívalo en {ubicación de la opción} y vuelve a intentarlo. |
| E-41* | procedural_object_type_conflict | En la base {rol} ya existe otro objeto (tabla, vista o función) llamado «{n}». Cambia el nombre del procedimiento. |
| E-42* | procedural_signature_change | En la base {rol} ya existe una función «{n}» con datos de entrada distintos. Cambia el nombre o usa los mismos datos de entrada. |
| E-43 | procedural_adoption_unconfirmed | Para modificar una rutina que no se creó con AgendyDB debes marcar la casilla de confirmación. |
| E-44* | procedural_engine_mismatch | La base {rol} usa otro tipo de base de datos que esta definición. Elige la otra base o actualiza la vista previa. |
| E-45 | invalid_definition | La definición tiene errores. Corrígelos en los pasos marcados y vuelve a intentarlo. |
| E-46* | Fallo de la base al aplicar | La base {rol} no aceptó el procedimiento. No se ha cambiado nada. Revisa el detalle técnico o consulta con un técnico. |
| E-47* | connection_unavailable / connection_not_found | No se puede conectar con la base {rol}. Comprueba esa conexión en Conexiones. |
| E-48 | execution_unknown | No pudimos confirmar si se aplicó. Revisa el Historial antes de volver a intentarlo. |
| E-50 | Fallo técnico de la vista previa | No se pudo preparar la vista previa. Inténtalo de nuevo. |
| E-60 | Archivo inválido (HU11) | El archivo no es una definición de AgendyDB válida. No se ha cambiado nada. |
| E-61 | Error al guardar | No se pudo guardar. Tus cambios siguen en pantalla; inténtalo de nuevo. |
| W-01 | Falta columna obligatoria | La tabla «{t}» exige un valor en «{col}». Si no lo añades, la base rechazará la fila al ejecutarse. |
| W-02 | Modificar todas las filas (aceptado) | Este paso modificará todas las filas de «{t}». |

*Textos nuevos (D-12, aprobada; D-4a y D-15). Los Id con situación tomada del ADR (E-19, E-31, E-32, E-34, E-36, E-37, E-38, E-49, E-64, E-65, E-67..E-70, W-04, W-07, W-09, W-10) son firmes. El resto son propuestas de UX con Id provisional en huecos libres: si `builder-error-codes.json` asigna otro Id a la misma situación, prevalece el del archivo y se conserva este texto.*
| Id | Situación (código) | Mensaje |
|---|---|---|
| E-07 | Carpeta (esquema) no elegida | Elige la carpeta de la base donde se guardará el procedimiento. |
| E-08 | `schema_not_found` | La carpeta «{s}» no existe en la base {rol}. Elige otra carpeta. No se ha cambiado nada. |
| E-19 | Nombre igual a una columna (PostgreSQL, D-7) | En PostgreSQL un dato o valor no puede llamarse igual que una columna de las tablas que usa el procedimiento («{x}»). Cambia el nombre del dato. |
| E-31 | Valor fijo con caracteres de control | El valor fijo contiene caracteres invisibles que no se admiten (por ejemplo, saltos de página). Bórralos y escríbelo de nuevo. |
| E-32 | Valor fijo o SQL a mano demasiado largo | El texto es demasiado largo: máximo {4000 caracteres / 8 KiB}. Acórtalo. |
| E-33 | Número entero fuera de rango | «{v}» es demasiado grande para un número entero. Usa un valor entre −2.147.483.648 y 2.147.483.647. |
| E-34 | Columna que no se puede rellenar | La columna «{col}» no se puede rellenar desde el constructor ({se rellena sola / su tipo todavía no está admitido}). Quítala del paso. |
| E-35 | Operador no válido para el tipo | Con {Texto / Sí o No} solo se puede comparar «es igual a», «es distinto de», «tiene valor» o «no tiene valor». Cambia la comparación. |
| E-36 | "Consultar datos" en PostgreSQL | En PostgreSQL el procedimiento no puede devolver listados de filas. Usa «Leer un dato de una fila» o un resumen de la tabla. |
| E-37 | SQL a mano sin modo avanzado | Este paso tiene SQL escrito a mano. Activa el modo avanzado o cambia el paso por una opción guiada. |
| E-38 | Más de 10 comparaciones | Una decisión admite como máximo 10 comparaciones. Quita alguna o divide la decisión en dos. |
| E-39 | División con destino no decimal | Una división da un número con decimales. Guarda el resultado en un valor de tipo «Número con decimales». |
| E-49 | `builder_definition_changed` | El procedimiento cambió desde la comprobación. Vuelve a pulsar «Aplicar» para revisarlo. No se ha cambiado nada. |
| E-51 | `execution_busy` | Ya se está aplicando un cambio en la base {rol}. Espera a que termine y vuelve a intentarlo. |
| E-52 | `confirmation_required` | Falta tu confirmación de la base. Marca la casilla «Entiendo que se aplicará en {rol}» y vuelve a intentarlo. |
| E-53 | `builder_definition_conflict` | Este procedimiento se guardó desde otra ventana. Tus cambios siguen en pantalla: recarga para ver la otra versión o guarda una copia con «Duplicar». |
| E-54 | `builder_definition_not_found` | Este procedimiento ya no existe en AgendyDB; puede que se haya eliminado. Vuelve a la lista. |
| E-55 | Tiempo agotado al leer (504) | La base {rol} tardó demasiado en responder. No se ha cambiado nada. Inténtalo de nuevo. |
| E-56 | `local_access_required` | Por seguridad, el constructor solo funciona desde el equipo donde se ejecuta AgendyDB. Ábrelo desde ese equipo. |
| E-57 | `core_code_unknown` | Ocurrió un error que AgendyDB no reconoce. Revisa el Historial antes de volver a intentarlo. |
| E-58 | `builder_versioning_unavailable` (HU13) | Añadir como versión del proyecto todavía no está disponible. Aplica el procedimiento o expórtalo a un archivo. |
| E-59 | `project_not_found` | No se encontró el proyecto. Vuelve a la lista de proyectos y ábrelo de nuevo. |
| E-62 | Archivo de una versión no admitida (HU11) | El archivo es de una versión de AgendyDB que esta no puede leer. Actualiza AgendyDB o usa otro archivo. No se ha cambiado nada. |
| E-63 | Archivo de un motor sin conexión compatible (HU11) | El archivo es para {motor} y ninguna base del proyecto usa ese tipo. No se ha cambiado nada. |
| E-64 | Definición demasiado grande (512 KiB) | El procedimiento es demasiado grande para guardarlo o aplicarlo. Divídelo en dos más pequeños. |
| E-65 | `builder_connection_invalid` | Elige la base Origen o la base Destino del proyecto. |
| E-66 | Sin conexión elegida (UI) | Elige en qué base trabajar: Origen o Destino. |
| E-67 | `builder_connection_changed` | La conexión {rol} cambió desde la comprobación. Vuelve a pulsar «Aplicar» para revisarla. |
| E-68 | `builder_lookup_requires_key` | La tabla «{t}» no tiene clave principal, así que no se puede leer una fila concreta. Usa un resumen de la tabla. |
| E-69 | `builder_lookup_key_incomplete` | Indica un valor para cada columna de la clave de «{t}»: falta «{col}». |
| E-70 | `builder_source_apply_unavailable` | Aplicar en Origen aún no está disponible en esta versión. Aplica en Destino o actualiza AgendyDB. |
| W-03 | Decisión con "Entonces" vacía (PA-5) | Esta decisión no hace nada cuando la condición se cumple. Añade un paso en «Entonces» o elimínala. |
| W-04 | Columna `bigint` | La columna «{col}» admite números más grandes de los que el constructor puede escribir (hasta 2.147.483.647). |
| W-05 | Carpeta por defecto inexistente (P13) | La carpeta {dbo / public} no existe en la base {rol}; se usará «{x}». |
| W-06 | Lectura de una fila sin resultado | Si no hay ninguna fila con esa clave, «{x}» quedará sin valor. |
| W-07 | Rutina ajena con permisos especiales | La rutina actual puede tener permisos especiales (EXECUTE AS) o firmas que se perderán al sustituirla. La copia previa permite restaurarla. |
| W-08 | Texto con caracteres que la columna no admite | La columna «{col}» puede no guardar todos los caracteres (por ejemplo, algunos símbolos). Revisa el valor si usa caracteres especiales. |
| W-09 | `builder_source_sync_notice` | Vas a aplicar en Origen. La próxima comparación con Destino mostrará este procedimiento como diferencia. |
| W-10 | `builder_connection_engine_mismatch` | La base {rol} usa {motor}; esta definición es para {motor}. No se puede aplicar en ella. |

## 7. Design system aplicado
Fuente: `d:\GeboArt.Dev\AgendyDB\design-system\agendydb\MASTER.md` (sin override; no se ejecutó `--design-system --persist` porque ya existe).
- Color: `--bg-primary` (bloque SQL, inputs del panel), `--bg-secondary` (tarjetas, tarjeta de conexión marcada, paneles de aviso), `--bg-tertiary` (controles, tarjeta de conexión deshabilitada), `--text-primary` (títulos, etiquetas, chips, errores), `--text-secondary` (ayuda, metadatos, conexión y base en la tarjeta), `--accent-primary` (fondo del botón principal con texto blanco; borde de selección y pestaña activa), `--accent-success` / `--accent-warning` / `--accent-danger` (solo bordes e indicadores ≥3px), `--bg-success-subtle` / `--bg-danger-subtle`, `--border-color`.
- Prohibido en la nueva superficie: `--text-muted` para instrucciones o motivos de deshabilitado; `color: white` fijo en inputs; `--accent-primary` como color de texto; `#1e1e1e` fijo; colores rgba inventados; `opacity` sobre el texto del motivo de un control deshabilitado.
- Tipografía: `--font-display` (Outfit) en títulos (1.5rem pantalla, 1.25rem sección, .875-1rem 600 tarjeta y rol de conexión) y botones (.875rem); `--font-body` (Inter) 1rem en frases y formularios (.875rem mínimo); `monospace` .875rem para SQL; interlineado 1.5.
- Espaciado: .25rem, .5rem, .75rem, 1rem, 1.5rem, 2rem (escala de la revisión 1).
- Radios: `--border-radius-sm` (chips), `--border-radius-md` (controles, tarjetas, tarjeta de conexión, bloque SQL), `--border-radius-lg` (paneles y diálogos).
- Sombras: `--shadow-sm` (tarjetas), `--shadow-md` (popover), `--shadow-lg` (diálogos).
- Movimiento: `--transition-fast` en hover y foco; `prefers-reduced-motion: reduce` anula `fadeIn` y el scroll suave.

## 8. Checklist de accesibilidad WCAG 2.1 AA
Contrastes estimados a partir de los HSL de `index.css` (QA debe medirlos en navegador en los dos temas):
| Par | Claro | Oscuro | Uso permitido |
|---|---|---|---|
| `--text-primary` / fondos | >12:1 | >12:1 | Todo texto |
| `--text-secondary` / `--bg-primary` | ≈4.8:1 | ≈6.9:1 | Ayuda y metadatos |
| `--text-secondary` / `--bg-secondary` | ≈4.6:1 | ≈5.7:1 | Válido; en claro al límite: no usarlo sobre `--bg-tertiary` (en la tarjeta de conexión deshabilitada el motivo va en `--text-primary`) |
| `--text-muted` / fondos | ≈2.5:1 | ≈3.0:1 | **No usar para texto informativo** |
| Blanco / `--accent-primary` | ≈6.5:1 | ≈6.5:1 | Botón principal |
| `--accent-primary` como texto en oscuro | - | ≈2.4:1 | **No** (solo borde o fondo) |
| `--accent-warning` como texto en claro | ≈3.1:1 | - | **No** como texto; borde ≥3:1 válido |
| `--accent-success` como texto en claro | ≈3.7:1 | - | **No** como texto; borde válido |
| `--accent-danger` sobre `--bg-secondary` en oscuro | - | ≈4.0:1 | **No** como texto; errores en `--text-primary` con borde `--accent-danger` |
- [ ] Contraste ≥4.5:1 en texto normal y ≥3:1 en texto grande, bordes de controles (incluidas las tarjetas de conexión), foco y bordes de estado. El borde de control debe cumplir 3:1 (`--border-color` con alfa 0.1 no llega).
- [ ] Objetivos ≥44×44px: tarjetas de conexión, Subir, Bajar, Quitar, Más, Copiar, opciones del selector de tipo, casillas de conexión y de adopción con etiqueta clicable de 44px de alto, enlaces "Cambiar conexión" e "Ir a Conexiones".
- [ ] Foco visible: `:focus-visible` con outline 2px `--text-primary` y desplazamiento 2px en todo lo interactivo (restaurar el que elimina `.btn`). En la tarjeta de conexión el foco rodea la tarjeta entera. Nunca oculto bajo la cabecera ni el panel sticky.
- [ ] Teclado: orden de Tab = orden visual (cabecera → selector de conexión → contadores y acciones → progreso → editor → vista previa). Selector de conexión: Tab entra en el grupo (a la tarjeta marcada, o a la primera si no hay ninguna) y las flechas mueven y marcan; las tarjetas deshabilitadas se saltan. Enter y Espacio activan botones, casillas y radios; flechas en radiogroups, pestañas y listbox; Escape cierra menús, popovers y diálogos (excepto mientras se aplica). Alt+↑ / Alt+↓ opcional para mover pasos, siempre con botones equivalentes. Reordenar nunca depende de arrastrar.
- [ ] Gestión del foco: al añadir un paso, foco al primer campo; al eliminar, al paso anterior; al mover, sigue al paso con anuncio `aria-live`. Al abrir un diálogo, foco al título; al cerrar, vuelve al disparador; "Cambiar conexión" lleva el foco a la tarjeta marcada del selector. E-66 en el selector de tabla ofrece un enlace que mueve el foco al selector de conexión.
- [ ] Semántica: `fieldset` + `legend` en el selector de conexión; cada radio con nombre accesible completo ("Destino, Prod-Destino, base ventas, SQL Server"); motivo de deshabilitado unido con `aria-describedby`. Casilla de conexión con `aria-describedby` al bloque fijo (ADR 3). Cada campo con `<label>`; errores con `aria-invalid` y `aria-describedby`; pasos como `<ol>` anidadas con nombre accesible "Paso 2.1, Guardar fila nueva, nivel 2, rama Entonces"; tabs con sus roles; chips con texto.
- [ ] Mensajes dinámicos: aviso de revisión tras cambiar de conexión, estado de la vista previa y "Guardado" en `aria-live="polite"`; resultado del diálogo en `role="status"` (éxito) o `role="alert"` (fallo, E-49, E-67).
- [ ] Idioma: `lang="es"` en la superficie; SQL con `lang="en"` opcional.

## 9. Responsive
Breakpoints de MASTER: <640px, 640px y 1024px (verificar también a 320px).
- **≥1024px**: editor 7/12 y vista previa 5/12 sticky. Cabecera en tres líneas: identidad; selector de conexión con las dos tarjetas en fila; contadores y acciones.
- **640-1023px**: una columna. Tarjetas de conexión en fila (cada una al 50 %). Vista previa en panel plegable bajo el editor, con botón fijo "Ver vista previa (Actualizada / Desactualizada)". Acciones secundarias al menú "Más".
- **<640px**: tarjetas de conexión apiladas a ancho completo, con conexión y base en dos líneas (sin truncar el rol; la conexión y la base pueden cortarse con salto de línea, nunca con elipsis que oculte la base). Filas de datos como minitarjetas apiladas. Barra inferior fija con "Guardar" y "Aplicar en {rol}" (si no cabe, "Aplicar" + el rol en una segunda línea; el rol nunca se omite). Sangría de pasos 0.75rem con tope en el nivel 3 y texto "Nivel N · rama ...". Bloque SQL con scroll propio. Diálogos a pantalla completa, con el bloque fijo de conexión siempre visible sobre la casilla.
- Sin pérdida de datos: mismas frases, chips, errores, contadores y rótulos de rol en todos los tamaños.

## 10. Decisiones visuales para README
- **Sin SQL por defecto**: el constructor muestra frases en lenguaje llano y deja el SQL en una pestaña secundaria. Ningún paso obligatorio pide escribir SQL.
- **Estructura anidada en tarjetas**: los pasos son tarjetas en listas anidadas con su nivel y rama escritos. Se reordenan con botones Subir, Bajar y Mover a..., nunca solo arrastrando.
- **Conexión explícita (Origen o Destino) elegida por el usuario**: el selector de la cabecera no tiene valor por defecto y muestra rol, conexión, base y motor. Tablas, vista previa y aplicación siempre se rotulan con la base elegida.
- **Confirmaciones proporcionales**: aplicar exige marcar la casilla de la base, y modificar todas las filas o adoptar una rutina ajena exige otra casilla. El botón dice qué hará y dónde ("Crear en Origen", "Modificar en Destino").
- **Aplicar en Origen con aviso**: al aplicar en Origen se avisa de que el procedimiento saldrá en la próxima comparación con Destino. Hasta que se publique el prerrequisito D-16, "Aplicar en Origen" aparece deshabilitado con su motivo.
- **Versiones aplicadas**: cada aplicación con éxito guarda una copia local por base, y cualquiera de las 20 últimas se puede abrir como borrador.
- **Leer un dato de una fila**: el mismo formulario en SQL Server y PostgreSQL lee una columna de una fila elegida por su clave principal. En PostgreSQL sustituye a devolver listados.
- **Errores de catálogo**: todos los errores salen de un catálogo cerrado en español que dice qué corregir y enlaza al campo. El detalle técnico, saneado, queda plegado.
- **Misma identidad visual**: tokens y botones existentes en claro y oscuro, sin librerías nuevas. Los colores de estado solo se usan en bordes y fondos suaves para cumplir AA.

## 11. Necesidades de datos para el arquitecto
Cubiertas por el ADR 002 (5.3-5.6); se listan para trazabilidad:
- **Conexiones** (`GET /connections`): por rol, si está configurada, etiqueta, base, motor y compatibilidad con la definición; `capabilities.applySource` (D-16), `capabilities.versionAsScript`, `proceduralEnabled`, ubicación de la opción y `limits`. Nunca la cadena de conexión.
- **Estado de la conexión** (`/connections/{role}/status`) para E-47 y "Reintentar".
- **Catálogo de la base elegida**: esquemas y esquema por defecto; tablas con `supported`, `reason` y `hasPrimaryKey`; columnas con tipo llano, `required`, `fillable`, `reason` y `primaryKey` (formulario de lectura de una fila).
- **Reglas de nombre**: D-14 `^[A-Za-z][A-Za-z0-9_]{0,62}$` desde `limits.json`.
- **Vista previa**: SQL, issues con `catalogId` y ruta, `definitionHash` para la frescura.
- **Comprobación previa**: rol, etiqueta, base y motor; estado de la rutina en esa base; operación; adopción y W-07; pasos de todas las filas; `checkToken`; `canApply` y `blockingCode`.
- **Resultado de aplicar**: estado, operación, adopción, copia en la base, `snapshotId`, conexión con rol, fecha UTC, avisos (W-09) y referencia al Historial.
- **Definiciones** (HU14): `preferredRole`, `lastAppliedRole`, `lastApplyStatus` para los chips de la lista.
- **Versiones aplicadas** (endpoints 14-15): lista por rol y apertura como borrador.

## 12. P11-P13 (confirmadas por el dueño, 2026-11-19)
**P11 - Catálogo de fuentes y operadores (CONFIRMADA)**: fuentes "Un valor fijo", "Otro dato o valor", "Un cálculo entre dos valores" y "Un resumen de una tabla", más **"Un dato de una fila concreta"** (D-4a). Operadores "es igual a", "es distinto de", "es mayor que", "es mayor o igual que", "es menor que", "es menor o igual que", "no tiene valor", "tiene valor". Con Texto y Sí/No solo igual, distinto, no tiene valor y tiene valor. Combinación "todas" o "al menos una", sin paréntesis. Se aplazan "texto contiene", fechas y "vaciar valor".

**P12 - Etiquetas llanas (CONFIRMADA, 4 tipos por PA-1)**:
| Motor | Etiqueta | Descripción de una línea |
|---|---|---|
| STRING | Texto | Palabras, nombres o códigos, como «Ana» o «A-102». |
| INT | Número entero | Cantidades sin decimales, como 3 o 2500. |
| DECIMAL | Número con decimales | Importes y precios con hasta 4 decimales, como 12,50. |
| BOOLEAN | Sí / No | Solo dos opciones: sí o no. |
NUMBER no aparece en el selector; solo se acepta al importar y se muestra como "Número entero" (ADR 2.8). Dirección: "Dato de entrada" / "Dato de salida". Tipos de paso: "Calcular un valor", "Decidir (si... entonces... si no...)", "Guardar fila nueva", "Modificar filas", "Consultar datos" (en PostgreSQL abre "Leer un dato de una fila"). Ramas: "Entonces" / "Si no". Roles: "Origen" / "Destino".

**P13 - Esquema por defecto (CONFIRMADA)**: dbo en SQL Server y public en PostgreSQL, preseleccionado y editable con la lista de esquemas de la base elegida. Si no existe, se preselecciona el primero y se muestra W-05.

## 13. Preguntas abiertas
Resueltas por el dueño (2026-11-19):
- PA-1: APROBADA, 4 tipos (NUMBER oculto al crear).
- PA-2: CONFIRMADA, se aceptan coma y punto y se normaliza a punto.
- PA-3: CONFIRMADA, identificadores siempre entre «» y excluidos del control de palabras SQL de HU7.
- PA-4: CONFIRMADA, columnas de tipos no admitidos deshabilitadas con motivo (E-34).
- PA-5: CONFIRMADA, "Entonces" vacía es aviso (W-03), no error.
- PA-6: CONFIRMADA, no se desactiva el modo avanzado con pasos SQL a mano.
- PA-7: CONFIRMADA, datos y valores comparten espacio de nombres.
- PA-8: CONFIRMADA, comprobación previa de solo lectura (`apply-check`) obligatoria.
- PA-9: CONFIRMADA, selector de 3 modos en "Generar SP".
- ~~PA-10~~: RETIRADA (resuelta por D-15; ADR 2.9.6).

Pendientes (no bloquean el diseño; para el arquitecto):
- PA-11: motor de una definición nueva sin conexión elegida. Propuesta: el motor se fija al elegir la primera conexión y se muestra en la cabecera; si las dos conexiones tienen el mismo motor, el cambio de conexión no lo altera. Confirmar en la implementación (FB4).
- PA-12: Id provisionales de los textos nuevos sin situación explícita en el ADR (E-07, E-08, E-33, E-35, E-39, E-51..E-59, E-62, E-63, E-66, W-03, W-05, W-06, W-08). Reconciliar con `builder-error-codes.json` en FB1 conservando los textos.
- D-16: sigue PENDIENTE; cuando se publique, `applySource = true` habilita "Aplicar en Origen" sin cambios de diseño.

## 14. Trazabilidad
Script: `C:/Users/geboa/.claude/plugins/synced/47992854-.../ui-ux-pro-max~g3/src/ui-ux-pro-max/scripts/search.py` (intérprete `python`). No se ejecutó `--design-system --persist`, porque existe `design-system/agendydb/MASTER.md`.
| Comando | Resultado elegido |
|---|---|
| `search.py "wizard step builder" --domain ux` | Progress Indicators: indicador "Paso 2 de 4" en `SectionStepper`. |
| `search.py "nested tree reorder keyboard" --domain ux` | Keyboard Navigation: orden de Tab igual al visual, sin trampas de foco. |
| `search.py "destructive confirmation dialog" --domain ux` | Confirmation Dialogs y Confirmation Messages. |
| `search.py "form validation error" --stack react` | Handle async errors: estados de error explícitos. |
| `search.py "inline form errors" --domain ux` | Focusable Error Summary, Submit Feedback y Form Labels. |
| `search.py "loading empty state" --domain ux` | Empty States y Loading Indicators. |
| `search.py "focus management modal" --domain ux` | Focus States: outline 2px y desplazamiento 2px. |
| `search.py "drag and drop alternative" --domain ux` | Dragging Movements: Subir y Bajar obligatorios. |
| `search.py "code block monospace" --domain typography` | Descartado (fuentes nuevas); MASTER fija `monospace`. |
| Rev. 2: `search.py "radio card selection" --domain ux` | Fallback sin coincidencia. Reintento `"radio button group"` devolvió "Back Button" (no pertinente, descartado). El selector sigue el patrón `radiogroup` nativo fijado por el ADR 3. |
| Rev. 2: `search.py "confirmation checkbox destructive" --domain ux` | Confirmation Dialogs (confirmar antes de acciones irreversibles) y Confirmation Messages: casilla de conexión y mensaje de éxito con rol. |
| Rev. 2: `search.py "disabled state reason" --domain ux` | Disabled States: distinguir claramente lo deshabilitado. Se adapta sin bajar la opacidad del texto del motivo (AA) para "Aplicar en Origen" y las tarjetas de conexión. |
Fuentes de la revisión 2: ADR 002 secciones 0, 2.8-2.10, 3, 5.3-5.7, 7 (FB1-FB9) y 10.2.

Diseño UX listo para el arquitecto.
