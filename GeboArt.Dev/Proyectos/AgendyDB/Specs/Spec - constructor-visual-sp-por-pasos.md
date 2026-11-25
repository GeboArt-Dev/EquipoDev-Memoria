---
tags: [AgendyDB, spec]
---
# Spec - constructor-visual-sp-por-pasos

Proyecto: [[AgendyDB]]. Estado: **APROBADA** por el dueño (2026-11-19), revisión 2 alineada con [[Proyectos/AgendyDB/ADR/ADR 002 - constructor-visual-sp-por-pasos|ADR 002]] (aprobado completo el 2026-11-19, sección 10). Todas las preguntas abiertas cerradas (sección 6). Versión objetivo del proyecto: 0.3.0.
Antecedentes: [[Proyectos/AgendyDB/Specs/Spec - Motor SQL Stored Procedures|Spec - Motor SQL Stored Procedures]] (motor AST, aprobado y con QA/Review APROBADOS), [[Proyectos/AgendyDB/Specs/Spec - Migraciones con Stored Procedures|Spec - Migraciones con Stored Procedures]] (APROBADA; [[Proyectos/AgendyDB/ADR/ADR 001 - Migraciones con Stored Procedures|ADR 001]] en estado PROPUESTO, sin implementar). UX: [[Proyectos/AgendyDB/UX/UX - constructor-visual-sp-por-pasos|UX - constructor-visual-sp-por-pasos]].

**Dependencias y prerrequisitos**
- **P2 (Migraciones):** esta feature se DISEÑA ahora (UX + ADR) y su implementación inicia cuando la Spec Migraciones con Stored Procedures esté implementada y publicada (proyecto 0.2.0). Las historias marcadas "Depende de Migraciones" no pueden implementarse ni aceptarse antes.
- **D-16 (prerrequisito para aplicar en Origen):** fix previo y separado (`/fix`, parche, según el calendario del dueño) que excluye las tablas de control `SchemaVersions*` (sin distinguir mayúsculas) de la extracción de esquema, del diff y de la sincronización de datos en ambos motores. Hasta que ese fix esté publicado, "Aplicar en Origen" se muestra deshabilitado con su motivo y la API lo rechaza (HU9). Aplicar en Destino no depende de D-16.

## 0. Diagnóstico (hechos de partida)
- [Seguro] El core expone `GenerateSQL`, `GenerateSQLFromJSON` y `ApplyProcedure` sobre `StoredProcedureAST` (motor destino, nombre, parámetros IN/OUT, variables, pasos ASSIGN_VARIABLE, CONDITION_IF con then/else anidados, QUERY_INSERT, QUERY_UPDATE, QUERY_SELECT). Tipos admitidos por el motor: STRING, NUMBER, INT, DECIMAL, BOOLEAN; NUMBER produce el mismo SQL que INT (ADR 002, 1.2).
- [Seguro] `ApplyProcedure` hoy renderiza el AST y lo ejecuta tal cual (SQL Server: `CREATE PROCEDURE`, falla si existe; PostgreSQL: `CREATE OR REPLACE FUNCTION`, sustituye sin aviso). La Spec Migraciones (aprobada) cambia este comportamiento: opción procedural por proyecto, CREATE/ALTER según estado, adopción con copia restaurable, registro común y auditoría.
- [Seguro] (ADR 002, 1.2) En PostgreSQL el motor actual no puede devolver un conjunto de filas a quien llama; sí puede leer valores sueltos y resúmenes y entregarlos en datos de salida.
- [Seguro] (ADR 002, 1.2) Las tablas de control `SchemaVersions*` no se excluyen hoy del diff ni de la sincronización; por eso aplicar en Origen exige el prerrequisito D-16.
- [Seguro] Los fragmentos `expression`, `query`, `set`, `where` y `values` son SQL nativo que el motor no sanea. Con usuario objetivo sin conocimientos de SQL (P9), el constructor compone esos fragmentos a partir de elecciones guiadas y trata todo valor tecleado como dato literal, nunca como SQL.
- [Seguro] Versión actual del proyecto: 0.1.6. Migraciones reserva 0.2.0; esta feature: 0.3.0 (P10).

## 1. Objetivo
Permitir que una persona sin conocimientos de SQL componga un stored procedure (SQL Server) o una función PL/pgSQL (PostgreSQL) mediante pasos guiados en lenguaje llano (datos de entrada/salida, valores intermedios, condiciones y operaciones sobre tablas), entienda qué hará antes de aplicarlo y lo aplique a la conexión del proyecto que elija (Origen o Destino) con las garantías de la Spec Migraciones. Beneficiario: el usuario de AgendyDB que hoy solo dispone de CRUD por tabla o de SQL Raw.

## 2. Historias de usuario, criterios de aceptación y prioridad
Regla transversal (P9): ningún paso Must exige escribir SQL. Etiquetas visibles en lenguaje llano (P12, validadas en UX); el SQL se muestra como información secundaria (HU7). Los textos de error y aviso pertenecen al catálogo cerrado del ADR 002 (5.7).

### HU1 - Definir la cabecera del procedimiento (Must)
Como usuario sin conocimientos de SQL, quiero indicar el nombre del procedimiento y sus datos de entrada y salida eligiendo su tipo de una lista, para definir su firma sin escribir SQL.
```gherkin
Escenario: Datos de entrada y salida
  Dado una definición para SQL Server
  Cuando el usuario define el nombre "usp_alta", el dato de entrada "id" de tipo Número entero y el dato de salida "total" de tipo Número con decimales
  Entonces la vista previa SQL contiene "@id INT" y "@total DECIMAL(18,4) OUTPUT"

Escenario: Motor según la definición
  Dado una definición para PostgreSQL con los mismos datos
  Cuando se solicita la vista previa
  Entonces la vista previa SQL contiene "IN id" y "OUT total" y termina con "LANGUAGE plpgsql;"
  Y solo puede aplicarse en una conexión (Origen o Destino) cuyo motor sea PostgreSQL; la de otro motor aparece deshabilitada con el aviso W-10

Escenario: Exactamente 4 tipos en lenguaje llano (PA-1)
  Dado el selector de tipo de un dato o valor intermedio
  Cuando el usuario lo despliega
  Entonces ofrece exactamente 4 opciones: "Texto", "Número entero", "Número con decimales" y "Sí/No", cada una con una descripción de una línea
  Y corresponden 1 a 1 a STRING, INT, DECIMAL y BOOLEAN
  Y ninguna opción crea NUMBER

Escenario: NUMBER solo por importación
  Dado una definición importada (HU11) o guardada con un dato de tipo NUMBER
  Cuando se abre en el constructor
  Entonces el dato se muestra como "Número entero", se conserva como NUMBER sin convertirlo y la vista previa es idéntica a la de la definición original

Escenario: Esquema por defecto (P13)
  Dado una rutina sin esquema elegido
  Cuando se solicita la vista previa
  Entonces el nombre se cualifica con "dbo" en SQL Server y con "public" en PostgreSQL

Escenario: Dirección sin jerga
  Dado el selector de dirección de un dato
  Cuando el usuario lo despliega
  Entonces las opciones se muestran como "Dato de entrada" y "Dato de salida" (IN y OUT solo en la vista previa SQL)

Escenario: Nombre inválido (D-14)
  Dado un nombre de procedimiento o de dato que no empieza por letra, contiene espacios o caracteres distintos de letras, dígitos y "_", o supera 63 caracteres
  Cuando se solicita la vista previa
  Entonces no se muestra SQL, se muestra junto al campo un mensaje en lenguaje llano que indica qué caracteres se admiten y "Aplicar" queda deshabilitada

Escenario: Dato duplicado
  Dado dos datos con el mismo nombre (sin distinguir mayúsculas)
  Cuando se solicita la vista previa
  Entonces se muestra un error en el segundo dato y "Aplicar" queda deshabilitada
```

### HU2 - Declarar valores intermedios (variables) (Must)
Como usuario, quiero crear valores intermedios con nombre y tipo, para guardar resultados que uso en pasos posteriores.
```gherkin
Escenario: Declaración
  Dado un procedimiento SQL Server con el valor intermedio "subtotal" de tipo Número con decimales
  Cuando se solicita la vista previa
  Entonces el SQL contiene "DECLARE @subtotal DECIMAL(18,4);"

Escenario: Uso en un paso
  Dado el valor intermedio "subtotal" declarado
  Cuando el usuario crea un paso de asignación
  Entonces el selector de destino lista "subtotal" y todos los datos de salida, y ningún dato de entrada

Escenario: Eliminar un valor en uso
  Dado "subtotal" usado en 2 pasos
  Cuando el usuario lo elimina
  Entonces se le avisa de que 2 pasos lo usan y debe confirmar antes de eliminarlo

Escenario: Nombre que choca con una columna en PostgreSQL (D-7)
  Dado una definición PostgreSQL con un dato o valor intermedio llamado igual que una columna de una tabla usada en sus pasos
  Cuando se solicita la vista previa
  Entonces se muestra el error E-19 en ese dato y "Aplicar" queda deshabilitada
```

### HU3 - Paso de asignación guiada (Must)
Como usuario, quiero dar valor a un valor intermedio o dato de salida eligiendo de qué se obtiene, para calcular resultados sin escribir expresiones SQL.
Fuentes de valor guiadas (P11 aprobada): valor fijo tecleado, otro dato o valor intermedio, operación aritmética (+, -, *, /) entre dos operandos de las fuentes anteriores, resumen sobre una tabla (suma, cuenta, mínimo, máximo, media de una columna) con filtro guiado (HU4) y "Leer un dato de una fila" por su clave principal (D-4 (a), HU5).
```gherkin
Escenario: Asignación guiada T-SQL
  Dado el valor "subtotal" y la fuente "suma de la columna importe de la tabla dbo.lineas" elegida con el selector (HU15)
  Cuando se solicita la vista previa en SQL Server
  Entonces el SQL contiene "SET @subtotal = (SELECT SUM([importe]) FROM [dbo].[lineas]);"

Escenario: Asignación guiada PL/pgSQL
  Dado el mismo paso en una definición PostgreSQL
  Cuando se solicita la vista previa
  Entonces el SQL contiene "subtotal := (" seguido de la misma consulta de resumen con identificadores delimitados con comillas dobles

Escenario: División segura (D-6)
  Dado un paso que divide dos operandos y asigna el resultado a un valor de tipo Número con decimales
  Cuando el divisor vale 0 al ejecutar la rutina
  Entonces el valor queda "sin valor" en lugar de producir un error
  Y si el destino no es de tipo Número con decimales se muestra un error en ese paso y "Aplicar" queda deshabilitada

Escenario: Valor fijo tratado como dato
  Dado un paso que asigna a un valor de tipo Texto el valor fijo tecleado "O'Brien; DROP TABLE x"
  Cuando se solicita la vista previa
  Entonces el SQL lo contiene como un único literal de texto correctamente escapado y no aparece ninguna sentencia DROP fuera del literal

Escenario: Número con coma decimal (PA-2)
  Dado un valor fijo "12,5" para un valor de tipo Número con decimales
  Cuando se solicita la vista previa
  Entonces el SQL contiene el literal 12.5

Escenario: Tipo incompatible
  Dado un valor de tipo Número entero y un valor fijo "abc"
  Cuando se solicita la vista previa
  Entonces se muestra en ese paso un error en lenguaje llano y "Aplicar" queda deshabilitada

Escenario: Fuente sin completar
  Dado un paso de asignación sin fuente elegida
  Cuando se solicita la vista previa
  Entonces se muestra un error en ese paso y "Aplicar" queda deshabilitada
```

### HU4 - Paso condicional guiado con ramas anidadas (Must)
Como usuario, quiero añadir un paso "Si se cumple ... entonces ... si no ..." construyendo la condición con selectores, para expresar reglas de negocio sin escribir SQL.
Condición guiada (P11 aprobada): operando izquierdo (dato, valor intermedio o, en filtros de tabla, columna) + operador de una lista cerrada de 8 (igual, distinto, mayor, mayor o igual, menor, menor o igual, está vacío, no está vacío) + operando derecho (valor fijo, dato o valor intermedio; no aplica a "está vacío"/"no está vacío"). Hasta 10 comparaciones combinadas con "todas se cumplen" (Y) o "alguna se cumple" (O), sin agrupaciones.
```gherkin
Escenario: SI con rama SI NO
  Dado un paso condicional con la condición guiada "id mayor que 0", un paso en la rama ENTONCES y uno en la rama SI NO
  Cuando se solicita la vista previa en SQL Server
  Entonces el SQL contiene "IF", "@id > 0", "BEGIN", "ELSE" y "END" en ese orden y cada rama contiene su paso

Escenario: Condición combinada
  Dado una condición con 2 comparaciones combinadas con "todas se cumplen"
  Cuando se solicita la vista previa
  Entonces el SQL contiene ambas comparaciones, cada una entre paréntesis, unidas por "AND"

Escenario: Límite de comparaciones
  Dado una condición con 10 comparaciones
  Cuando el usuario intenta añadir la comparación 11
  Entonces la acción se impide con un mensaje que indica el límite de 10

Escenario: Lectura en lenguaje llano
  Dado una condición guiada completa
  Entonces la estructura muestra la condición como frase legible (p. ej. "Si id es mayor que 0") sin símbolos SQL

Escenario: Anidamiento
  Dado un paso condicional dentro de la rama ENTONCES de otro
  Cuando se solicita la vista previa
  Entonces el paso interno queda sangrado 4 espacios más que el externo

Escenario: Rama SI NO opcional
  Dado un paso condicional sin pasos en la rama SI NO
  Cuando se solicita la vista previa
  Entonces el SQL no contiene "ELSE"

Escenario: Navegación de la estructura
  Dado un procedimiento con 3 niveles de anidamiento
  Cuando el usuario lo visualiza
  Entonces cada paso muestra su nivel y la rama (ENTONCES/SI NO) a la que pertenece
```

### HU5 - Pasos guiados de guardar, modificar, consultar y leer datos (Must)
Como usuario, quiero añadir pasos que guarden, modifiquen, consulten o lean filas eligiendo tabla, columnas y valores de listas, para leer y escribir datos sin escribir SQL.
Decisión D-4 (a): en PostgreSQL el procedimiento entrega datos sueltos (a través de valores intermedios y datos de salida), no listados de filas; devolver listados en PostgreSQL queda para una feature posterior con spec propia.
```gherkin
Escenario: Guardar fila (INSERT) guiado
  Dado un paso "Guardar fila" sobre la tabla "dbo.pedidos" elegida en el selector (HU15), con las columnas cliente y total asignadas a los datos id y total
  Cuando se solicita la vista previa
  Entonces el SQL contiene "INSERT INTO" con las 2 columnas y los 2 valores en el mismo orden

Escenario: Columna sin valor
  Dado un paso "Guardar fila" con una columna elegida sin valor asignado
  Cuando se solicita la vista previa
  Entonces se muestra el error en esa columna del paso y "Aplicar" queda deshabilitada

Escenario: Columnas que no se pueden rellenar (PA-4)
  Dado una tabla con una columna de identidad, una calculada y una de tipo distinto de Texto, Número entero, Número con decimales o Sí/No
  Cuando el usuario elige columnas en "Guardar fila" o "Modificar filas"
  Entonces esas columnas se muestran como no rellenables con su motivo y no pueden recibir valor

Escenario: Modificar filas (UPDATE) sin filtro
  Dado un paso "Modificar filas" con la columna estado = 1 y sin filtro
  Cuando el usuario lo guarda en la estructura
  Entonces se muestra la advertencia "Esto modificará TODAS las filas de la tabla" que el usuario debe aceptar explícitamente
  Y con un filtro guiado (HU4) informado la advertencia no aparece

Escenario: Consultar datos (SELECT) en SQL Server
  Dado una definición SQL Server con un paso "Consultar datos" con tabla, columnas y filtro elegidos con selectores
  Cuando se solicita la vista previa
  Entonces la vista previa contiene un SELECT con las columnas elegidas, explícitas y delimitadas, y el filtro compilado
  Y no se ofrece la consulta libre salvo en el modo avanzado (HU16)

Escenario: Consultar datos en PostgreSQL (D-4 a)
  Dado una definición PostgreSQL
  Cuando el usuario elige el tipo de paso "Consultar datos"
  Entonces se abre el formulario "Leer un dato de una fila" con un texto que explica que en PostgreSQL el procedimiento devuelve datos sueltos a través de datos de salida, no listados
  Y ningún paso de la definición PostgreSQL produce un SELECT que devuelva filas a quien llama
  Y una definición PostgreSQL con un paso "Consultar datos" de filas enviada directamente a la API se rechaza con el error E-36 sin contactar con la base

Escenario: Leer un dato de una fila por su clave (ambos motores)
  Dado la tabla "dbo.clientes" con clave principal "id", el dato de entrada "id" y el valor intermedio "nombre"
  Cuando el usuario crea "Leer un dato de una fila" de la columna "nombre" cuya clave "id" es el dato "id" y lo guarda en "nombre"
  Entonces en SQL Server la vista previa contiene "SET @nombre = (SELECT [nombre] FROM [dbo].[clientes] WHERE [id] = @id);"
  Y en PostgreSQL contiene 'nombre := (SELECT "nombre" FROM "public"."clientes" WHERE "id" = id);' (con el esquema elegido)
  Y el destino puede ser un valor intermedio o un dato de salida

Escenario: Fila no encontrada
  Dado un paso "Leer un dato de una fila" cuya clave no corresponde a ninguna fila al ejecutar
  Entonces el destino queda "sin valor" en ambos motores y la frase en lenguaje llano del paso (HU7) lo indica

Escenario: Tabla sin clave principal
  Dado una tabla sin clave principal
  Cuando el usuario abre el selector de tabla de "Leer un dato de una fila"
  Entonces la tabla no se ofrece o aparece deshabilitada con el mensaje E-68

Escenario: Clave incompleta
  Dado una tabla con clave principal de 2 columnas y un paso "Leer un dato de una fila" con valor solo para 1
  Cuando se solicita la vista previa
  Entonces se muestra el error E-69 indicando la columna que falta y "Aplicar" queda deshabilitada
```

### HU6 - Editar, reordenar y eliminar pasos (Should)
Como usuario, quiero mover un paso arriba/abajo, entre ramas, duplicarlo o eliminarlo, para corregir la lógica sin rehacerla.
```gherkin
Escenario: Reordenar
  Dado los pasos A, B, C en el nivel raíz
  Cuando el usuario mueve C a la primera posición
  Entonces la vista previa muestra el SQL de C antes que el de A

Escenario: Eliminar condicional con hijos
  Dado un paso condicional con 4 pasos en sus ramas
  Cuando el usuario lo elimina
  Entonces se le pide confirmación indicando que se eliminarán 5 pasos
```

### HU7 - Vista previa explicada y fiel al motor (Must)
Como usuario, quiero ver en lenguaje llano qué hará cada paso y, aparte, el SQL exacto, para entender y revisar el procedimiento antes de aplicarlo.
```gherkin
Escenario: Explicación por paso
  Dado una definición válida de N pasos
  Cuando se obtiene la vista previa
  Entonces se muestran N frases en lenguaje llano, una por paso, en el orden de ejecución y con el sangrado de su nivel
  Y ninguna frase contiene palabras clave SQL (SELECT, INSERT, UPDATE, SET, DECLARE, IF)

Escenario: SQL como vista secundaria
  Dado la vista previa
  Entonces el SQL completo es consultable desde la misma pantalla sin salir del constructor

Escenario: Fidelidad con el motor
  Dado una definición construida en la UI
  Cuando se obtiene la vista previa
  Entonces el SQL mostrado es idéntico byte a byte (salvo saltos de línea) al que produce el motor AST del core para la misma definición en modo "crear"
  Y el SQL enviado al aplicar solo difiere en la operación (crear o modificar rutina existente) decidida al aplicar según la Spec Migraciones (HU9)

Escenario: Sin efectos en la base
  Dado cualquier definición válida o inválida, con o sin conexión elegida
  Cuando se obtiene la vista previa
  Entonces no se ejecuta ninguna sentencia contra ninguna conexión del proyecto (ni Origen ni Destino)

Escenario: Actualización tras cambios
  Dado una vista previa mostrada
  Cuando el usuario modifica cualquier campo o cambia la conexión elegida
  Entonces la vista previa se marca como desactualizada o se regenera, y nunca muestra una definición anterior como vigente

Escenario: Copiar
  Dado una vista previa válida
  Cuando el usuario pulsa "Copiar SQL"
  Entonces el portapapeles contiene el SQL completo mostrado

Escenario: Tiempo de respuesta
  Dado una definición de 50 pasos y 3 niveles de anidamiento en el entorno local
  Cuando se solicita la vista previa
  Entonces se muestra en 2 segundos o menos en el 95 % de 20 intentos
```

### HU8 - Validaciones guiadas con errores localizados (Must)
Como usuario, quiero que cada error indique en lenguaje llano el paso o campo que lo causa y cómo corregirlo, para resolverlo sin conocimientos de SQL ni logs.
```gherkin
Escenario: Error localizado
  Dado una definición con un tipo inválido en el dato 2 y un paso "Guardar fila" incompleto en el paso 3
  Cuando se solicita la vista previa
  Entonces cada error señala el elemento al que corresponde y al seleccionarlo se navega a ese elemento

Escenario: Mensaje de catálogo (D-12)
  Dado cualquier error de validación
  Entonces el mensaje mostrado pertenece al catálogo cerrado de mensajes en español (E-xx/W-xx del ADR 002), indica la acción para corregirlo y no contiene el texto técnico del motor ni del proveedor de base de datos

Escenario: Validación antes de avanzar
  Dado un paso con campos obligatorios vacíos
  Cuando el usuario intenta añadir el siguiente paso o aplicar
  Entonces el paso incompleto queda marcado y "Aplicar" deshabilitada

Escenario: Sin secretos
  Dado cualquier error devuelto por la vista previa, la comprobación o la aplicación, en Origen o en Destino
  Entonces el mensaje no contiene la cadena de conexión
```

### HU9 - Aplicar el procedimiento a la conexión elegida (Must; Depende de Migraciones; Origen depende de D-16)
Como usuario, quiero aplicar el procedimiento construido a la conexión del proyecto que elija (Origen o Destino) con confirmación explícita, para crearlo o actualizarlo en esa base sin pasar al modo Raw.
Reglas (P1, P3 revisada = D-15): el usuario elige Origen o Destino; la API nunca deduce la conexión ni aplica un valor por defecto. Si la rutina no existe en la conexión elegida se crea; si existe se aplica la regla de operación por estado y la adopción de la Spec Migraciones (sección 2.1, HU13, HU14 y P18 de esa spec), evaluadas en la base elegida. Nunca `CREATE OR ALTER`; nunca reemplazo silencioso.
```gherkin
Escenario: Conexión explícita
  Dado un proyecto con conexiones Origen y Destino del mismo motor que la definición
  Cuando el usuario abre el diálogo "Aplicar"
  Entonces el diálogo muestra el rol elegido (Origen o Destino), el nombre de la conexión, la base y el motor
  Y el botón principal incluye el rol en el verbo ("Crear en Origen", "Modificar en Destino")
  Y una llamada directa a la API sin rol o con un rol distinto de Origen/Destino (Source/Target) se rechaza con "builder_connection_invalid" sin contactar ninguna base

Escenario: Motor distinto
  Dado una definición SQL Server y una conexión elegida con motor PostgreSQL
  Entonces esa conexión aparece deshabilitada con el aviso W-10
  Y una llamada directa a la API con ese rol se rechaza con "procedural_engine_mismatch" sin contactar ninguna base

Escenario: Reconocimiento de conexión obligatorio
  Dado el diálogo "Aplicar" de una definición válida
  Cuando la casilla "Entiendo que se aplicará en {Origen|Destino} («conexión» · base «base»)" no está marcada
  Entonces el botón principal está deshabilitado
  Y una llamada directa a la API sin ese reconocimiento, o con un rol reconocido distinto del rol aplicado, se rechaza sin ejecutar nada en la base

Escenario: Sin preselección si cambia la elección habitual
  Dado una definición cuya última conexión elegida es Destino
  Cuando el usuario elige Origen y abre "Aplicar"
  Entonces la casilla de reconocimiento aparece desmarcada

Escenario: Conexión cambiada entre comprobación y aplicación
  Dado un diálogo "Aplicar" abierto tras la comprobación de la conexión elegida
  Cuando antes de confirmar cambia la definición, la conexión del rol o se intercambian Origen y Destino
  Entonces la aplicación se rechaza con "builder_definition_changed" o "builder_connection_changed" (E-67) sin cambios en la base
  Y el usuario debe volver a pulsar "Aplicar" para revisar la conexión

Escenario: Aplicar en Origen muestra el aviso de sincronización
  Dado el prerrequisito D-16 publicado y la conexión elegida Origen
  Cuando el usuario abre el diálogo "Aplicar"
  Entonces se muestra el aviso W-09: "Vas a aplicar en Origen. La próxima comparación con Destino mostrará este procedimiento como diferencia."
  Y el resultado de éxito incluye ese aviso

Escenario: Aplicar en Origen deshabilitado sin el prerrequisito D-16
  Dado una versión de AgendyDB sin el fix D-16 publicado
  Cuando el usuario elige Origen
  Entonces "Aplicar en Origen" aparece deshabilitado con el mensaje E-70
  Y una llamada directa a la API con el rol Origen se rechaza con "builder_source_apply_unavailable" sin contactar ninguna base
  Y aplicar en Destino sigue disponible

Escenario: Rutina inexistente
  Dado una definición válida y una conexión elegida donde no existe la rutina
  Cuando el usuario confirma "Aplicar"
  Entonces la rutina existe en la conexión elegida con el SQL de la vista previa (en SQL Server la sentencia empieza por "CREATE PROCEDURE")
  Y la otra conexión del proyecto no recibe ninguna sentencia
  Y se muestra un resultado de éxito en lenguaje llano con el nombre de la rutina, el rol, la conexión y la fecha UTC

Escenario: Rutina existente gestionada
  Dado la rutina gestionada en la conexión elegida según el registro común de la Spec Migraciones
  Cuando el usuario confirma "Aplicar"
  Entonces el diálogo indicó antes "Se modificará una rutina existente"
  Y en SQL Server la sentencia empieza por "ALTER PROCEDURE"; en PostgreSQL se reemplaza solo la función con la misma firma

Escenario: Rutina existente ajena (adopción)
  Dado una rutina ajena con el mismo nombre (y en PostgreSQL la misma firma) en la conexión elegida, incluidas las creadas con los modos CRUD o Raw o llevadas por la sincronización
  Cuando el usuario aplica
  Entonces el diálogo muestra en lenguaje llano que se modificará una rutina existente no creada con AgendyDB y que se guardará copia de su definición original
  Y sin el reconocimiento de adopción se rechaza con "procedural_adoption_unconfirmed" sin cambiar la rutina
  Y con el reconocimiento se guarda la copia antes de modificarla (HU14 de Migraciones)

Escenario: Conflictos heredados
  Dado en la conexión elegida, en SQL Server otro tipo de objeto con el mismo nombre, o en PostgreSQL funciones con el mismo nombre y ninguna con la misma firma
  Cuando el usuario aplica
  Entonces se rechaza con "procedural_object_type_conflict" o "procedural_signature_change" respectivamente, con mensaje en lenguaje llano, sin cambios en la base

Escenario: Opción procedural del proyecto
  Dado un proyecto con la opción de scripts procedurales desactivada
  Cuando el usuario intenta aplicar en cualquiera de las dos conexiones
  Entonces se rechaza con "procedural_disabled" y el mensaje explica cómo activarla

Escenario: Confirmación obligatoria
  Dado una definición válida
  Cuando se invoca la aplicación sin la confirmación explícita
  Entonces se rechaza y no se ejecuta nada en ninguna base

Escenario: Definición inválida
  Dado una definición que el motor o la política de contenido (HU17) rechaza
  Cuando se invoca la aplicación (incluida una llamada directa a la API) con cualquier rol
  Entonces se rechaza sin contactar con ninguna base

Escenario: Nunca CREATE OR ALTER
  Dado cualquier aplicación desde el constructor, en Origen o en Destino
  Entonces la sentencia enviada no contiene "CREATE OR ALTER"

Escenario: Fallo en la base
  Dado una aplicación que la base elegida rechaza
  Cuando termina
  Entonces se muestra un mensaje de fallo en lenguaje llano sin secretos ni texto del proveedor y la base conserva la definición previa (o la ausencia de rutina)
```

### HU10 - Convivencia con los modos existentes (Must)
Como usuario, quiero conservar los modos CRUD por tabla y Raw T-SQL, para no perder flujos que ya uso.
```gherkin
Escenario: Regresión cero
  Dado las suites actuales de API y web relativas a stored procedures
  Cuando se ejecutan tras la feature
  Entonces el 100 % pasa sin modificar sus expectativas (salvo los cambios autorizados por la Spec Migraciones)
  Y el endpoint actual POST /projects/{id}/stored-procedures responde igual que antes para CRUD y Raw, sobre la misma conexión que hoy (Origen)

Escenario: Selección de modo (PA-9)
  Dado la pantalla de stored procedures
  Cuando el usuario abre el selector de modo
  Entonces dispone de CRUD por tabla, Raw y Constructor por pasos, este último descrito como "sin necesidad de escribir SQL"
```

### HU11 - Exportar e importar la definición a archivo (Could)
Como usuario, quiero exportar la definición a un archivo e importarla después, para reutilizarla en otro proyecto.
```gherkin
Escenario: Ida y vuelta
  Dado una definición exportada
  Cuando se importa en el constructor
  Entonces la vista previa resultante es idéntica a la original

Escenario: La exportación no incluye la conexión
  Dado una definición exportada tras aplicarla en Origen
  Entonces el archivo no contiene el rol, el nombre de conexión ni la cadena de conexión

Escenario: Archivo inválido
  Dado un archivo que no es una definición válida
  Cuando se importa
  Entonces se rechaza con un mensaje y el constructor conserva su contenido anterior
```

### HU12 - Registro de aplicaciones (Must; Depende de Migraciones)
Como dueño, quiero que cada aplicación desde el constructor quede registrada, para saber quién creó o modificó qué rutina, cuándo y en qué conexión. Se cumple con la auditoría de `ApplyProcedure` de la Spec Migraciones (HU9 de esa spec), ampliada con el rol y la conexión realmente usados.
```gherkin
Escenario: Registro
  Dado una aplicación terminada (éxito, fallo o desconocido) en Origen o en Destino
  Entonces el historial local contiene los campos de auditoría de HU9 de la Spec Migraciones (incluidos operación realmente ejecutada, marca de adopción, usuario del sistema operativo y fecha UTC)
  Y contiene el rol (Origen o Destino) y el identificador de la conexión realmente usados
  Y no contiene la cadena de conexión

Escenario: Rol real tras intercambio
  Dado que el usuario intercambia Origen y Destino entre dos aplicaciones de la misma definición
  Entonces cada registro refleja el rol y la conexión vigentes en el momento de su aplicación
```

### HU13 - Versionar la rutina construida mediante el runner (Should; Depende de Migraciones)
Como usuario, quiero añadir lo construido como script versionado del runner, para aplicarlo con orden y checksum en el flujo de migraciones.
Se condiciona a que HU2 de la Spec Migraciones esté entregada. Si no lo está al iniciar la implementación, pasa a Won't en esta iteración. La conexión la elige después el runner de Migraciones al planificar y ejecutar.
```gherkin
Escenario: Añadir como script versionado
  Dado una definición válida en el constructor y Migraciones 0.2.0 entregada
  Cuando el usuario elige "Añadir como versión del proyecto"
  Entonces se crea un script versionado con la definición del generador que el runner planifica como "pending" (con la opción procedural activada)
  Y su SQL coincide con el de la vista previa salvo la operación decidida al ejecutar
```

### HU14 - Guardar y reabrir definiciones en el proyecto (Should)
Como usuario, quiero guardar la definición dentro del proyecto, que recuerde la última conexión que elegí y conserve las versiones que apliqué en cada conexión, para no perder el trabajo ni depender de archivos.
```gherkin
Escenario: Guardar y reabrir
  Dado una definición guardada en el proyecto con el nombre "usp_alta"
  Cuando el usuario cierra la aplicación y la reabre
  Entonces la definición figura en la lista del proyecto y al abrirla la vista previa es idéntica a la guardada

Escenario: Recordar la última conexión elegida
  Dado una definición cuya última conexión elegida fue Origen
  Cuando el usuario la reabre
  Entonces el selector de conexión aparece preseleccionado en Origen
  Y la lista de definiciones muestra "Última aplicación: {Origen|Destino}" cuando se ha aplicado al menos una vez
  Y una definición sin conexión elegida previa se abre sin preselección

Escenario: Versiones aplicadas por conexión (copia previa local)
  Dado una definición aplicada con éxito 3 veces en Destino y 1 en Origen
  Cuando el usuario abre "Versiones aplicadas"
  Entonces ve 3 versiones de Destino y 1 de Origen, cada una con rol, conexión, operación y fecha UTC
  Y al elegir "Volver a la versión aplicada anterior" esa versión se abre como borrador sin aplicarse en ninguna base

Escenario: Retención de versiones aplicadas
  Dado una definición con 20 versiones aplicadas en Destino
  Cuando se aplica con éxito una vez más en Destino
  Entonces se conservan las 20 más recientes de Destino y las de Origen no cambian

Escenario: Guardar incompleta
  Dado una definición con errores de validación
  Cuando el usuario la guarda
  Entonces se guarda marcada como "incompleta" y no puede aplicarse hasta corregirla

Escenario: Aislamiento por proyecto
  Dado definiciones guardadas en el proyecto A
  Cuando el usuario abre el constructor en el proyecto B
  Entonces no ve las definiciones del proyecto A

Escenario: Guardar no toca las bases
  Dado cualquier operación de guardar, reabrir, duplicar, eliminar o restaurar una versión aplicada
  Entonces no se ejecuta ninguna sentencia contra Origen ni Destino
```

### HU15 - Selector guiado de tablas y columnas de la conexión elegida (Must)
Como usuario sin conocimientos de SQL, quiero elegir tablas y columnas de listas del esquema de la conexión que he elegido (Origen o Destino), para no tener que conocer ni escribir sus nombres.
```gherkin
Escenario: Listado del esquema de la conexión elegida
  Dado la conexión elegida Destino, cuya base contiene las tablas dbo.pedidos y dbo.lineas
  Cuando el usuario abre el selector de tabla en un paso
  Entonces el selector se rotula "Tablas de la base Destino" y la lista contiene ambas tablas con su esquema
  Y al elegir una, el selector de columnas muestra solo sus columnas con su tipo en lenguaje llano

Escenario: Tablas de control ocultas
  Dado una base con tablas cuyo nombre empieza por "SchemaVersions"
  Cuando el usuario abre el selector de tabla
  Entonces esas tablas no pueden rellenarse ni modificarse desde los pasos

Escenario: Cambiar de conexión revalida los pasos
  Dado una definición con pasos sobre dbo.pedidos.total en la conexión Destino, y una base Origen donde la columna "total" no existe
  Cuando el usuario cambia la conexión elegida a Origen
  Entonces el catálogo se recarga desde Origen, el paso afectado queda marcado con error y "Aplicar" queda deshabilitada
  Y se informa del número de pasos por corregir en la base elegida

Escenario: Solo lectura
  Dado la obtención del esquema para el selector en cualquiera de las dos conexiones
  Entonces no se ejecuta ninguna sentencia que modifique esa base

Escenario: Esquema no disponible
  Dado que la conexión elegida no es accesible
  Cuando el usuario abre el selector
  Entonces se muestra un mensaje en lenguaje llano con el nombre del rol (E-47) y no se permite teclear un nombre fuera del modo avanzado (HU16)

Escenario: Objeto desaparecido
  Dado una definición guardada que usa la columna "total" que ya no existe en la conexión elegida
  Cuando se reabre o se aplica
  Entonces el paso afectado queda marcado con error y "Aplicar" deshabilitada
```

### HU16 - Modo avanzado con fragmentos SQL libres (Could)
Como usuario con conocimientos de SQL, quiero escribir opcionalmente una expresión, condición o consulta libre en un paso, para cubrir casos que los selectores no ofrecen. Nunca obligatorio (P9).
```gherkin
Escenario: Desactivado por defecto
  Dado un constructor recién abierto
  Entonces ningún paso ofrece campos de SQL libre hasta que el usuario activa "Modo avanzado" con una advertencia explícita

Escenario: Fragmento sujeto a la política
  Dado un fragmento libre que contiene una construcción prohibida (HU17)
  Cuando se solicita la vista previa
  Entonces se rechaza en ese paso con "procedural_forbidden_construct" y "Aplicar" queda deshabilitada

Escenario: Paso libre identificado
  Dado un paso con fragmento libre
  Entonces su frase en lenguaje llano (HU7) indica "Paso con SQL escrito a mano" en lugar de una explicación generada
```

### HU17 - Política de contenido en lo construido (Must; P4 confirmada)
Como dueño, quiero que el constructor aplique las reglas R1-R7 de la Spec Migraciones (HU6 de esa spec) a todo el SQL resultante, incluidos fragmentos libres, en la vista previa, la comprobación y la aplicación, para que nada construido desde la UI pueda controlar transacciones, ejecutar SQL dinámico, hacer DDL, borrar datos masivamente ni acceder fuera de la base.
```gherkin
Escenario: Corpus de rechazo
  Dado el corpus de rechazo R1-R7 de la Spec Migraciones introducido como fragmentos libres (HU16) o valores
  Cuando se solicita la vista previa o la aplicación
  Entonces el 100 % de los fragmentos libres con construcción prohibida se rechaza con "procedural_forbidden_construct"
  Y el 100 % de los valores fijos con esas palabras queda como literal de texto (R9) sin rechazo

Escenario: Corpus de aceptación (D-5)
  Dado todas las muestras golden del motor reproducidas en el constructor
  Cuando se solicita la vista previa
  Entonces ninguna se rechaza por la política
```

### HU18 - Límites de tamaño de la definición (Must; P8 confirmada)
Como dueño, quiero límites de pasos y de anidamiento, para mantener las definiciones comprensibles y la vista previa dentro de su umbral de tiempo.
```gherkin
Escenario: Límite de pasos
  Dado una definición con 100 pasos (contando los anidados)
  Cuando el usuario intenta añadir el paso 101
  Entonces la acción se impide con un mensaje que indica el límite de 100

Escenario: Límite de anidamiento
  Dado un paso condicional en el nivel 5
  Cuando el usuario intenta añadir un condicional dentro de él
  Entonces la acción se impide con un mensaje que indica el límite de 5 niveles

Escenario: Límite de datos y valores
  Dado una definición con 50 datos de entrada/salida o 50 valores intermedios
  Cuando el usuario intenta añadir uno más del mismo tipo
  Entonces la acción se impide con un mensaje que indica el límite de 50

Escenario: Límite también en la API
  Dado una definición que supera cualquiera de los límites enviada directamente a la API
  Entonces se rechaza sin contactar con ninguna base
```

## 3. Resumen MoSCoW
| HU | Prioridad | Dependencia / origen |
|---|---|---|
| HU1 Cabecera y datos (4 tipos) | Must | P9, PA-1, P13, D-14 |
| HU2 Valores intermedios | Must | D-7 |
| HU3 Asignación guiada | Must | P9, P11, D-6, PA-2 |
| HU4 Condicional guiado anidado | Must | P9, P11 |
| HU5 Guardar/modificar/consultar/leer guiados | Must | P9, HU15, D-4 (a), PA-4 |
| HU6 Reordenar/eliminar pasos | Should | |
| HU7 Vista previa explicada y fiel | Must | P9 |
| HU8 Validaciones guiadas | Must | P9, D-12 |
| HU9 Aplicar a la conexión elegida | Must | Depende de Migraciones; P1, D-15; Origen depende de D-16 |
| HU10 Convivencia con CRUD/Raw | Must | PA-9 |
| HU11 Exportar/importar archivo | Could | |
| HU12 Registro de aplicaciones (con rol) | Must | Depende de Migraciones; D-15 |
| HU13 Versionado por runner | Should | Depende de Migraciones HU2; si no está entregada, Won't |
| HU14 Guardar en el proyecto (con conexión preferida y versiones aplicadas) | Should | P6, D-15 |
| HU15 Selector de tablas/columnas de la conexión elegida | Must | P7, P9, D-15 |
| HU16 Modo avanzado SQL libre | Could | P9 |
| HU17 Política R1-R7 | Must | P4, D-5 |
| HU18 Límites 100 pasos / 5 niveles / 50 datos | Must | P8 |

## 4. Fuera de alcance
- Devolver listados de filas a quien llama en PostgreSQL (`RETURNS TABLE`/`SETOF`): feature posterior con spec propia (D-4 opción (b)).
- El fix D-16 (excluir `SchemaVersions*` del diff y la sincronización) no forma parte de esta feature: es un prerrequisito con su propio `/fix`.
- Tipos de paso nuevos (DELETE, MERGE, bucles, EXEC/CALL, TRY/CATCH, transacciones) y tipos de dato distintos de los del motor; el selector no crea NUMBER.
- Cambios en el motor AST del core o en su salida golden más allá de los autorizados por la Spec Migraciones.
- Importar al constructor rutinas que ya existen en la base (convertirlas en definición guiada); la adopción solo sustituye su definición.
- Aplicar en las dos conexiones en una sola acción, o llevar la rutina de Origen a Destino desde el constructor (se hace con la comparación y sincronización existentes).
- Uso de `CREATE OR ALTER` o reemplazo silencioso en cualquier ruta.
- Eliminar rutinas desde el constructor y restaurar copias de adopción desde el constructor (se hace con la función de la Spec Migraciones); "Volver a la versión aplicada anterior" solo abre un borrador.
- Ejecutar o probar la rutina creada.
- Funciones T-SQL (SQL Server) y triggers.
- Agrupaciones de condiciones con paréntesis y mezcla de Y/O en una misma condición.
- Autocompletado de texto libre en fragmentos SQL del modo avanzado.
- Retirar o modificar los modos CRUD y Raw, o cambiar la conexión sobre la que operan.

## 5. Métricas de éxito
- 100 % de las muestras golden del motor (ambos motores) reproducibles desde el constructor sin escribir SQL, según el criterio de equivalencia de D-5.
- 0 pasos Must que exijan escribir SQL (revisión de UX contra HU1-HU5).
- Selector de tipo con exactamente 4 opciones en el 100 % de los casos de prueba; 0 definiciones creadas desde la UI con NUMBER.
- 100 % de pasos de una definición válida con frase en lenguaje llano sin palabras clave SQL (HU7).
- 100 % de errores de validación mostrados con mensaje del catálogo en español (HU8).
- 0 diferencias entre el SQL de la vista previa y el enviado, salvo la operación CREATE/ALTER decidida al aplicar.
- 0 ejecuciones contra cualquier base durante la vista previa, el guardado o con definiciones inválidas.
- 100 % de aplicaciones contra la conexión elegida y reconocida; 0 aplicaciones sin reconocimiento de conexión; 0 sentencias enviadas a la conexión no elegida.
- 100 % de llamadas con rol ausente, inválido, de motor distinto o con conexión cambiada desde la comprobación rechazadas sin contactar la base.
- 0 aplicaciones en Origen mientras el prerrequisito D-16 no esté publicado; 100 % de aplicaciones en Origen con el aviso W-09.
- 0 definiciones PostgreSQL que devuelvan filas a quien llama; "Leer un dato de una fila" disponible en los 2 motores.
- 0 apariciones de "CREATE OR ALTER"; 0 sustituciones o adopciones de rutinas existentes sin reconocimiento ni copia previa.
- 100 % del corpus de rechazo R1-R7 rechazado en fragmentos libres; 0 falsos rechazos en golden; 100 % de valores fijos con palabras prohibidas emitidos como literales.
- Vista previa en 2 segundos o menos (p95 de 20 intentos) para 50 pasos y 3 niveles; límites de 100 pasos, 5 niveles y 50 datos/valores aplicados en UI y API (100 % de los casos de prueba).
- 0 regresiones en las suites actuales de API y web, y en el diff tras D-16.
- En entorno de integración autorizado, por motor y por rol: crear una rutina con datos de entrada/salida, 1 valor intermedio, 1 condicional anidado, 1 paso de cada tipo de consulta disponible en el motor y 1 "Leer un dato de una fila"; modificarla (gestionada); adoptar una ajena. 3/3 por motor en Destino; 3/3 por motor en Origen una vez publicado D-16.
- 100 % de aplicaciones con auditoría completa, incluidos rol y conexión reales (HU12); 100 % de aplicaciones con éxito con versión aplicada guardada (HU14).
- Versión publicada del proyecto: 0.3.0 (README, VERSION y package.json).

## 6. Decisiones del dueño

### 6.1 Decisiones registradas (2026-11-19)
| Pregunta | Decisión | Origen |
|---|---|---|
| P1. Rutina ya existente | ALTER y adopción definidos en la Spec Migraciones. Nunca `CREATE OR REPLACE` silencioso ni `CREATE OR ALTER` (HU9). | Dueño |
| P2. Orden respecto a Migraciones | Migraciones primero (0.2.0). HU9, HU12 y HU13 dependen de ello. | Recomendación del Tech Lead aceptada por delegación del dueño |
| P3 revisada = D-15. Conexión | Se aplica en Origen o Destino a elección del usuario (reemplaza "siempre Target"): rol explícito sin valor por defecto, casilla de reconocimiento de conexión, verbo con el rol, aviso W-09 al aplicar en Origen (aparecerá en la próxima comparación), catálogo por conexión, conexión preferida y versiones aplicadas por conexión (HU9, HU12, HU14, HU15). | Dueño (aprobación del ADR 002) |
| D-16. Prerrequisito de Origen | Fix previo que excluye `SchemaVersions*` del diff y la sincronización; "Aplicar en Origen" deshabilitado hasta su publicación (HU9). | Dueño (aprobación del ADR 002) |
| D-4. Consultas en PostgreSQL | Opción (a): "Leer un dato de una fila" por clave principal, guardado en valor intermedio o dato de salida, en ambos motores. Devolver listados en PostgreSQL: feature posterior con spec propia (HU5, sección 4). | Dueño (aprobación del ADR 002) |
| PA-1. Tipos | 4 opciones en el selector; NUMBER solo por importación (HU1). | Dueño |
| P4-P8 | Confirmadas en el ADR 002 (2.6): política R1-R7 (HU17), sin exigencia nueva de acceso local, persistencia en el proyecto (HU14), selector de la conexión elegida (HU15), límites 100/5 (HU18). | ADR 002 aprobado |
| P9. Usuario objetivo | Persona sin conocimientos de SQL (HU1-HU8, HU15, HU16). | Dueño |
| P10. Versión | Proyecto 0.3.0. | Dueño |
| P11 | Catálogo de fuentes de valor y 8 operadores con Y/O sin agrupaciones aprobado tal como se propuso, más la fuente "Leer un dato de una fila" (D-4 a). | Dueño |
| P12 | Etiquetas en lenguaje llano propuestas por UX y validadas por el dueño. | Dueño |
| P13 | Esquema por defecto fijado por motor: `dbo` en SQL Server, `public` en PostgreSQL. | Dueño |
| PA-2..PA-9 | Aprobadas según UX y ADR 002 (entre ellas: coma decimal PA-2, columnas no rellenables PA-4, selector de modo PA-9). | Dueño |
| PA-10 | Retirada: resuelta por D-15. | Dueño |
| D-5, D-6, D-7, D-10, D-12, D-13, D-14 | Aprobadas (equivalencia golden, división segura, choque de nombres en PostgreSQL, catálogo cerrado de mensajes, reglas de nombres, entre otras; detalle en el ADR 002). | Dueño |

### 6.2 Preguntas abiertas
Ninguna. Todas cerradas el 2026-11-19.

Spec APROBADA por el dueño (2026-11-19), revisión 2 alineada con el ADR 002 aprobado.
