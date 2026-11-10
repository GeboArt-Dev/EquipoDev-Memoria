---
tags: [agendydb, spec]
---
# Spec - Migraciones con Stored Procedures

Proyecto: [[Proyectos/AgendyDB/Inicio]]. Antecedentes: [[Proyectos/AgendyDB/Specs/Spec - Motor SQL Stored Procedures|Spec - Motor SQL Stored Procedures]], [[Proyectos/AgendyDB/Fixes/Fix - Version Ejecucion SP y Gitignore|Fix - Version Ejecucion SP y Gitignore]] (punto 2, DETENIDO). Estado: BORRADOR, pendiente de aprobación del dueño. Fecha: 2026-11-10.

## 0. Diagnóstico (hechos de partida)
- [Seguro] `migrations.ValidateSQL` es una whitelist léxica/gramatical: rechaza `CREATE PROCEDURE`, PL/pgSQL y funciones T-SQL; el lexer no admite `@`. Solo acepta funciones PostgreSQL `LANGUAGE SQL` sin parámetros con un único SELECT.
- [Seguro] El generador (`GenerateSQL`, core v0.3.0) emite `CREATE PROCEDURE [n]` en T-SQL (sin semántica de reemplazo) y `CREATE OR REPLACE FUNCTION ... LANGUAGE plpgsql` en PostgreSQL. Los fragmentos (expression, query, set, where, values) son SQL nativo confiable, sin sanitizar: el origen "generador" NO acota el contenido de los cuerpos.
- [Seguro] El runner es forward-only: versión inmutable por checksum SHA-256 del SQL normalizado, una transacción por script + registro en SchemaVersions, bloqueo de sesión por base, estados `pending/skipped/conflict/out_of_order/invalid/applied/failed/unknown`. Límites: 50 scripts, 256 KiB por script, 2 MiB por lote.
- [Seguro] La API normaliza los códigos de error con una lista cerrada (`MigrationErrors.Normalize`); cualquier código no listado se convierte en `connection_unavailable`.
- [Seguro] La API guarda un historial local de intentos (`MigrationAttempt`: proyecto, conexión, rol, motor, versión, estado, código).
- [Seguro] El README de migraciones declara: "operator-reviewed additive SQL runner, not a sandbox". Esta feature mantiene esa declaración.

## 1. Objetivo
Permitir que los procedimientos (SQL Server) y funciones PL/pgSQL (PostgreSQL) creados con el motor de stored procedures se versionen, apliquen, redefinan y eliminen mediante el runner de scripts versionados, con la misma trazabilidad (checksum, orden, tracking, historial) que el DDL de tablas. Beneficiarios: el operador/DBA que mantiene el esquema de cada proyecto y el equipo que necesita reproducir la misma lógica en entornos Source y Target.

## 2. Decisiones de alcance (justificadas)
| Objeto / operación | Decisión | Justificación |
|---|---|---|
| Crear procedimiento T-SQL / función PL/pgSQL desde una definición del generador | Incluido (Must) | Es la necesidad bloqueada en el Fix punto 2. |
| Redefinir (reemplazar) una rutina existente en una versión posterior | Incluido (Must) | Sin esto, una rutina versionada no puede evolucionar; con `CREATE PROCEDURE` simple la versión 2 falla en SQL Server [Seguro]. |
| Eliminar procedimiento/función | Incluido (Must) | Ciclo de vida completo; la sentencia DROP es simple y validable por gramática restringida. |
| SQL procedural escrito a mano (no generado) | Excluido (Won't en esta iteración) | Validarlo exige un parser procedural completo de dos dialectos; el generador ya valida nombres, tipos, estructura y límites [Probable]. Reabrible como pregunta abierta P1. |
| Funciones T-SQL (`CREATE FUNCTION` SQL Server) | Excluido | El generador no las produce [Seguro]. |
| Triggers | Excluido | Se ejecutan implícitamente ante DML de otras tablas (radio de impacto mayor), el generador no los produce y el README ya los sitúa fuera del perímetro de seguridad [Seguro]. |
| Vistas (ampliar la gramática actual) | Excluido | Ya existe soporte restringido de vistas; ampliarlo es una necesidad distinta, sin demanda declarada [Especulando]. Se mantiene tal cual. |
| Rollback "down" (scripts de reversión) | Excluido | El runner es forward-only; la compensación es una nueva versión. |

## 3. Historias de usuario y criterios de aceptación

### HU1 - Activación explícita por proyecto (Must)
Como dueño/operador de un proyecto, quiero que los scripts procedurales estén desactivados por defecto y solo se admitan tras activar una opción del proyecto, para que ningún proyecto existente amplíe su superficie de ejecución sin decisión explícita.
```gherkin
Escenario: Desactivado por defecto
  Dado un proyecto existente o nuevo sin haber cambiado ninguna opción
  Cuando se planifica un lote que contiene un script procedural válido
  Entonces ese script queda con estado "invalid" y código "procedural_disabled"
  Y el plan devuelve canExecute = false

Escenario: Activado
  Dado un proyecto con la opción de scripts procedurales activada
  Cuando se planifica el mismo lote
  Entonces el script queda "pending" y canExecute = true (si no hay otros bloqueos)

Escenario: La activación queda auditada
  Dado un proyecto con la opción desactivada
  Cuando se activa o desactiva la opción
  Entonces el historial local registra proyecto, valor anterior, valor nuevo y fecha UTC
  Y el cambio solo es posible desde la aplicación local (mismo criterio que "local_access_required")

Escenario: Desactivar no altera lo ya aplicado
  Dado un proyecto con la versión 5 procedural aplicada y la opción luego desactivada
  Cuando se planifica un lote que reenvía la versión 5 con el mismo contenido
  Entonces la versión 5 queda "skipped" y no se reejecuta
```

### HU2 - Versionar la creación de una rutina generada (Must)
Como operador, quiero añadir como script versionado una definición de procedimiento/función producida por el motor de stored procedures, para aplicarla con orden, checksum y tracking en Source y Target.
```gherkin
Escenario: Creación en SQL Server
  Dado un proyecto SqlServer con la opción activada y una definición válida del generador "dbo.usp_alta"
  Cuando se ejecuta el lote con confirmación
  Entonces el procedimiento existe en la base con el cuerpo generado byte a byte (salvo normalización de saltos de línea)
  Y SchemaVersions contiene la versión con su checksum en la misma transacción

Escenario: Creación en PostgreSQL
  Dado un proyecto PostgreSQL con la opción activada y una definición válida del generador "public.fn_alta"
  Cuando se ejecuta el lote con confirmación
  Entonces la función plpgsql existe y el script se envió íntegro (cuerpo $$...$$ con ";" y "--" internos intactos)

Escenario: Motor incorrecto
  Dado un proyecto SqlServer y una definición cuyo motor destino es postgres
  Cuando se planifica
  Entonces el script queda "invalid" con código "procedural_engine_mismatch"

Escenario: Definición inválida
  Dado una definición que el generador rechaza (tipo desconocido, nombre inválido, INSERT con fields != values)
  Cuando se planifica
  Entonces el script queda "invalid" con código "invalid_definition" y no se contacta la base para ejecutar

Escenario: Límite de tamaño
  Dado una definición cuyo DDL resultante supera 256 KiB
  Cuando se planifica
  Entonces el script queda "invalid" con código "payload_too_large"
```

### HU3 - Redefinir una rutina en una versión posterior (Must)
Como operador, quiero publicar una nueva versión de una rutina ya aplicada, para corregir o ampliar su lógica sin intervención manual en la base.
```gherkin
Escenario: Reemplazo en ambos motores
  Dado la versión 10 aplicada que creó la rutina R
  Y la versión 11 con una nueva definición de R (misma firma)
  Cuando se ejecuta el lote
  Entonces la versión 11 queda "applied" y la base contiene la definición de la versión 11
  Y esto se cumple en SqlServer y en PostgreSQL

Escenario: Fallo durante el reemplazo conserva la definición anterior
  Dado la rutina R en su definición de la versión 10
  Cuando la versión 11 falla en la base
  Entonces la versión 11 queda "failed" con "execution_failed", no se registra en SchemaVersions
  Y la base conserva la definición de la versión 10 (verificable comparando la definición almacenada antes y después)

Escenario: Cambio de firma en PostgreSQL
  Dado R aplicada con parámetros (IN a INT)
  Y una versión posterior que cambia la firma (p. ej. añade un OUT)
  Cuando se ejecuta
  Entonces el resultado es determinista y documentado: o se acepta como redefinición atómica (ver HU5) o se rechaza con un código específico; nunca deja la base sin ninguna de las dos definiciones

Escenario: Inmutabilidad de versión aplicada
  Dado la versión 10 aplicada
  Cuando se reenvía la versión 10 con una definición distinta
  Entonces queda "conflict" con "checksum_conflict" (comportamiento actual sin cambios)
```

### HU4 - Eliminar una rutina versionada (Must)
Como operador, quiero versionar la eliminación de un procedimiento/función, para retirar lógica obsoleta de forma trazable.
```gherkin
Escenario: Eliminación
  Dado la rutina R existente y un script versionado que solo contiene la eliminación de R
  Cuando se ejecuta con la opción activada
  Entonces R deja de existir y la versión queda registrada

Escenario: Eliminación de rutina inexistente
  Dado un script de eliminación de R sin la forma condicional (IF EXISTS)
  Y R no existe en la base
  Cuando se ejecuta
  Entonces la versión queda "failed" y no se registra
  Y con la forma condicional (IF EXISTS) la versión queda "applied"

Escenario: Eliminación ambigua en PostgreSQL
  Dado varias sobrecargas de public.fn_x en la base
  Cuando el script de eliminación no especifica la firma
  Entonces la versión queda "failed" sin eliminar ninguna sobrecarga

Escenario: Objeto protegido
  Dado un script que elimina o crea una rutina llamada SchemaVersions (cualquier combinación de mayúsculas)
  Cuando se planifica
  Entonces queda "invalid" con "unsupported_sql"
```

### HU5 - Eliminar y recrear de forma atómica (Should)
Como operador, quiero que un único script pueda contener la eliminación y la nueva creación de la misma rutina, para cambiar su firma sin dejar una ventana sin rutina.
```gherkin
Escenario: Drop + create en un script
  Dado un script con la eliminación de R seguida de la creación de R (misma rutina, ningún otro objeto)
  Cuando la creación falla
  Entonces ambas operaciones se revierten y R conserva su definición previa

Escenario: Rutinas distintas en el mismo script
  Dado un script que elimina R1 y crea R2
  Cuando se planifica
  Entonces queda "invalid" con "procedural_mixed_script"
```

### HU6 - Política de contenido de cuerpos (Must)
Como dueño, quiero que el runner rechace construcciones peligrosas dentro de los cuerpos, incluso si provienen de fragmentos del generador, para que un script procedural no pueda alterar el tracking, controlar transacciones ni ejecutar SQL arbitrario indirecto.
Reglas (aplican a todo el DDL resultante, incluidos fragmentos):
- R1. Prohibido referenciar SchemaVersions (regla actual, extendida al cuerpo).
- R2. Prohibido control de transacciones: BEGIN TRAN/TRANSACTION, COMMIT, ROLLBACK, SAVE TRAN, SAVEPOINT.
- R3. Prohibido SQL dinámico y llamadas a otros procedimientos: EXEC/EXECUTE (incluido `EXECUTE` de PL/pgSQL), sp_executesql, CALL.
- R4. Prohibido DDL/DCL dentro del cuerpo: CREATE, ALTER, DROP, TRUNCATE, GRANT, REVOKE, DENY.
- R5. Prohibido acceso externo o al sistema de ficheros: OPENROWSET, OPENQUERY, OPENDATASOURCE, BULK, COPY, dblink, procedimientos extendidos `xp_`.
- R6. Prohibidas directivas SQLCMD y separadores GO dentro del cuerpo; prohibidas referencias de más de dos partes (base.esquema.objeto).
- R7. Permitido: lo que el generador emite por sí mismo (DECLARE, SET, :=, IF/ELSE, INSERT, UPDATE, SELECT, SELECT INTO, PERFORM, SET NOCOUNT ON, NULL;).
- R8. Las palabras prohibidas dentro de literales de cadena o comentarios NO provocan rechazo; dentro de identificadores entre comillas/corchetes, sí se evalúan como identificador protegido solo para R1.
- R9. La documentación mantiene la declaración "no es un sandbox": las funciones existentes de la base invocadas desde expresiones quedan fuera del perímetro.
```gherkin
Escenario: Corpus de rechazo
  Dado el corpus de pruebas con al menos un caso por regla R1-R6 en cada motor aplicable
  Cuando se planifica cada caso con la opción activada
  Entonces el 100 % queda "invalid" con código "procedural_forbidden_construct"

Escenario: Corpus de aceptación
  Dado todas las muestras golden del generador (ambos motores)
  Cuando se planifican con la opción activada
  Entonces el 100 % queda "pending"

Escenario: Palabra prohibida en literal
  Dado un fragmento con el literal 'COMMIT pendiente'
  Cuando se planifica
  Entonces no se rechaza por R2
```

### HU7 - Solo DDL procedente del generador (Must)
Como dueño, quiero que el runner solo acepte rutinas cuya definición provenga del motor de stored procedures, para apoyarse en sus validaciones en vez de aceptar SQL procedural libre.
```gherkin
Escenario: SQL procedural a mano
  Dado un script con texto "CREATE PROCEDURE ..." escrito a mano (no aportado como definición del generador)
  Cuando se planifica con la opción activada
  Entonces queda "invalid" con código "procedural_origin_invalid"

Escenario: Texto alterado
  Dado una definición del generador cuyo DDL ha sido modificado tras generarse
  Cuando se planifica
  Entonces queda "invalid" con "procedural_origin_invalid"

Escenario: Estabilidad ante cambios del generador
  Dado la versión 10 aplicada con la versión X del generador
  Y la versión Y del generador renderiza un texto distinto para la misma definición
  Cuando se replanifica la versión 10 con la misma definición
  Entonces queda "skipped" (no "conflict") y no se reejecuta
```

### HU8 - Visibilidad en plan y confirmación (Should)
Como operador, quiero ver en el plan qué scripts son procedurales, qué rutina afectan y con qué operación, para revisar antes de confirmar.
```gherkin
Escenario: Plan informativo
  Dado un lote con un script procedural pendiente
  Cuando se planifica
  Entonces el ítem indica tipo "procedural", rutina (esquema.nombre) y operación (create, replace o drop)

Escenario: Confirmación reforzada
  Dado un lote con al menos un script procedural pendiente
  Cuando se ejecuta con la confirmación actual pero sin el reconocimiento específico de scripts procedurales
  Entonces se rechaza con "confirmation_required" y no se ejecuta nada
```

### HU9 - Auditoría (Must)
Como dueño, quiero que cada intento sobre un script procedural quede registrado con su contexto, para reconstruir quién cambió qué lógica, cuándo y dónde.
```gherkin
Escenario: Registro de intento
  Dado la ejecución de un script procedural (aplicado, fallido o desconocido)
  Cuando termina
  Entonces el historial local contiene: executionId, proyecto, conexión y rol, motor, versión, checksum, rutina, operación, versión del generador, estado de la opción del proyecto en ese momento, estado y código, inicio/fin UTC

Escenario: Sin secretos ni texto del proveedor
  Dado cualquier intento registrado o respuesta devuelta
  Entonces no contiene cadena de conexión ni texto de error del proveedor (regla actual)
```

### HU10 - Mensajes de error específicos (Must)
Como operador, quiero un código y mensaje distintos por causa de rechazo, para saber qué corregir sin consultar logs.
| Código | Mensaje (es) |
|---|---|
| procedural_disabled | Los scripts procedurales no están habilitados en este proyecto. |
| procedural_origin_invalid | El procedimiento debe proceder del generador de AgendyDB sin modificaciones. |
| invalid_definition | La definición del procedimiento no es válida. |
| procedural_engine_mismatch | El procedimiento está generado para otro motor. |
| procedural_forbidden_construct | El cuerpo contiene construcciones no permitidas por la política (transacciones, SQL dinámico, DDL, accesos externos o SchemaVersions). |
| procedural_mixed_script | Un script procedural solo puede afectar a una rutina y no puede mezclarse con otro DDL. |
(Los nombres de código son propuesta; el ADR puede ajustarlos manteniendo uno por causa.)
```gherkin
Escenario: Códigos no degradados por la API
  Dado cada uno de los códigos de la tabla producido por el core
  Cuando la API lo normaliza
  Entonces la respuesta conserva el código y el mensaje de la tabla (no "connection_unavailable")
```

### HU11 - Orden y composición del lote (Must)
Como operador, quiero que los scripts procedurales sigan exactamente las reglas de orden actuales, para no introducir un segundo modelo de versionado.
```gherkin
Escenario: Orden mixto
  Dado las versiones 1 (CREATE TABLE), 2 (crear rutina que usa la tabla) y 3 (ALTER TABLE ADD)
  Cuando se ejecuta
  Entonces se aplican en orden 1, 2, 3, cada una en su transacción

Escenario: Un script, una rutina
  Dado un script con CREATE TABLE y la creación de una rutina
  Cuando se planifica
  Entonces queda "invalid" con "procedural_mixed_script"

Escenario: Fuera de orden
  Dado la versión 7 aplicada y una versión procedural 6 pendiente
  Cuando se planifica
  Entonces queda "out_of_order" (comportamiento actual)

Escenario: Fallo intermedio
  Dado las versiones 1, 2 (procedural, falla) y 3
  Cuando se ejecuta
  Entonces 1 queda "applied", 2 "failed", 3 "not_executed" y el resultado global "partial"
```

### HU12 - Regresión cero en scripts no procedurales (Must)
Como operador, quiero que todo lo que hoy se acepta o rechaza siga igual, para no romper migraciones existentes.
```gherkin
Escenario: Suite actual
  Dado la suite actual de migrations (Go) y de la API/web relativa a migraciones
  Cuando se ejecuta tras la feature
  Entonces el 100 % de los casos existentes pasa sin modificar sus expectativas
  Y los checksums de scripts no procedurales ya aplicados no cambian
```

## 4. Comportamiento por motor (resumen)
| Aspecto | SQL Server | PostgreSQL |
|---|---|---|
| Crear | Procedimiento | Función plpgsql `RETURNS void` u OUT |
| Reemplazar | Debe tener semántica de reemplazo; hoy el generador emite `CREATE PROCEDURE`, que falla si existe [Seguro] | `CREATE OR REPLACE` ya reemplaza si la firma de retorno no cambia [Seguro] |
| Eliminar | Por nombre | Por nombre y firma si hay sobrecargas |
| Lotes | La rutina debe ser la primera sentencia de su lote [Seguro]; drop + create exige separación de lotes | Script completo en un envío |
| Transacción | DDL de rutinas transaccional [Probable] | DDL transaccional [Seguro] |
| Validación de dependencias al crear | Resolución diferida de nombres de tablas [Probable] | Solo sintaxis del cuerpo por defecto [Probable] |

## 5. Rollback
- Forward-only: no hay scripts down. Compensar = nueva versión (redefinir o eliminar).
- Fallo de un script: transacción revertida, definición previa intacta, versión no registrada, ejecución detenida (comportamiento actual).
- Ambigüedad de commit/rollback: estado "unknown", consultar tracking antes de reintentar (actual).
- Verificación en motores reales requiere entorno de integración autorizado (CLAUDE.md: no ejecutar DDL contra bases reales sin autorización).

## 6. Fuera de alcance
- SQL procedural escrito a mano; funciones T-SQL; triggers; ampliación de vistas; tipos de paso nuevos en el generador.
- Scripts down / rollback automático a la versión anterior de una rutina.
- Gestión de permisos (GRANT) sobre rutinas.
- Detección de deriva (rutinas modificadas fuera del runner).
- Ejecutar rutinas o probar su lógica; solo se gestiona su definición.
- Sandbox o aislamiento frente a administradores o funciones existentes de la base.
- Cambios en la UI más allá de mostrar tipo/rutina/operación y el reconocimiento de HU8.

## 7. Métricas de éxito
- 100 % de muestras golden del generador (ambos motores) aceptadas con la opción activa; 0 % aceptadas con la opción inactiva.
- 100 % del corpus de rechazo R1-R6 rechazado con el código correcto; 0 falsos rechazos en el corpus de aceptación.
- 0 regresiones en la suite actual de migrations, API y web.
- 6/6 códigos nuevos llegan sin degradar a la respuesta de la API.
- En entorno de integración autorizado: 4/4 escenarios reales verdes por motor (crear, reemplazar, eliminar, fallo conserva la definición previa).
- 100 % de intentos procedurales con todos los campos de auditoría de HU9 no vacíos.

## 8. Preguntas abiertas para el dueño
- P1. ¿Se mantiene vetado el SQL procedural escrito a mano, o se habilita en una iteración posterior bajo una segunda opción separada?
- P2. Reemplazo en SQL Server: ¿debe conservar los permisos ya concedidos sobre el procedimiento (lo que descarta eliminar y recrear)? ¿Se autoriza modificar la salida del generador (afecta a sus tests golden y a `ApplyProcedure`)?
- P3. Si la rutina ya existe en la base sin haber sido creada por el runner, ¿la creación debe sobrescribirla (como ya hace PostgreSQL) o fallar para no pisar lógica manual?
- P4. ¿Se permiten DELETE y MERGE dentro de los cuerpos? El generador no los emite; solo llegarían por fragmentos. Propuesta: rechazarlos.
- P5. ¿Se permite llamar a otros procedimientos (EXEC/CALL estáticos), hoy vetado en R3?
- P6. ¿Quién puede activar la opción del proyecto? No hay modelo de usuarios conocido; ¿basta con el acceso local o se requiere identidad del operador en la auditoría?
- P7. ¿La opción se activa por proyecto o por conexión/rol (por ejemplo, permitirla en Source y no en Target)?
- P8. Para cambios de firma en PostgreSQL, ¿basta con HU5 (Should) o debe ser Must en esta iteración?
- P9. ¿Se mantiene el límite de 256 KiB por script para rutinas, aunque el generador admita definiciones de hasta 8 MiB?
- P10. Esta feature sube la versión menor del proyecto (0.1.0 a 0.2.0) y el componente core. ¿Hay algún cambio incompatible aceptable, como cambiar la salida golden del generador?

Spec lista para aprobación del dueño.
