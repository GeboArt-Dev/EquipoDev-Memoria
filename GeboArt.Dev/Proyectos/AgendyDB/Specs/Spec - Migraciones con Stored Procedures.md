---
tags: [agendydb, spec]
---
# Spec - Migraciones con Stored Procedures

Proyecto: [[AgendyDB]] (índice: [[Proyectos/AgendyDB/AgendyDB|AgendyDB]]). Antecedentes: [[Proyectos/AgendyDB/Specs/Spec - Motor SQL Stored Procedures|Spec - Motor SQL Stored Procedures]], [[Proyectos/AgendyDB/Fixes/Fix - Version Ejecucion SP y Gitignore|Fix - Version Ejecucion SP y Gitignore]] (punto 2, DETENIDO). Estado: APROBADA (2026-11-10) por el dueño, decisiones P1-P20 incorporadas (P3 revocada y sustituida por la adopción). Fecha: 2026-11-10.

## 0. Diagnóstico (hechos de partida)
- [Seguro] `migrations.ValidateSQL` es una whitelist léxica/gramatical: rechaza `CREATE PROCEDURE`, PL/pgSQL y funciones T-SQL; el lexer no admite `@`. Solo acepta funciones PostgreSQL `LANGUAGE SQL` sin parámetros con un único SELECT.
- [Seguro] El generador (`GenerateSQL`, core v0.3.0) emite `CREATE PROCEDURE [n]` en T-SQL (sin semántica de reemplazo) y `CREATE OR REPLACE FUNCTION ... LANGUAGE plpgsql` en PostgreSQL. Los fragmentos (expression, query, set, where, values) son SQL nativo confiable, sin sanitizar: el origen "generador" NO acota el contenido de los cuerpos.
- [Seguro] El runner es forward-only: versión inmutable por checksum SHA-256 del SQL normalizado, una transacción por script + registro en SchemaVersions, bloqueo de sesión por base, estados `pending/skipped/conflict/out_of_order/invalid/applied/failed/unknown`. Límites: 50 scripts, 256 KiB por script, 2 MiB por lote.
- [Seguro] La API normaliza los códigos de error con una lista cerrada (`MigrationErrors.Normalize`); cualquier código no listado se convierte en `connection_unavailable`.
- [Seguro] La API guarda un historial local de intentos (`MigrationAttempt`: proyecto, conexión, rol, motor, versión, estado, código).
- [Seguro] El README de migraciones declara: "operator-reviewed additive SQL runner, not a sandbox". Esta feature mantiene esa declaración.
- [Seguro] Decisión del dueño (2026-11-10): `CREATE OR ALTER` da error en su entorno SQL Server y no debe usarse.
- [Seguro] Decisión del dueño (2026-11-10): muchos usuarios llegarán con bases de datos ya desarrolladas que contienen procedimientos propios; la plataforma debe facilitar crear y modificar lo existente (origen de la adopción, P12).

## 1. Objetivo
Permitir que los procedimientos (SQL Server) y funciones PL/pgSQL (PostgreSQL) creados con el motor de stored procedures se versionen, apliquen, redefinan y eliminen mediante el runner de scripts versionados, con la misma trazabilidad (checksum, orden, tracking, historial) que el DDL de tablas, incluida la adopción de rutinas ya existentes en bases desarrolladas fuera de AgendyDB. Beneficiarios: el operador/DBA que mantiene el esquema de cada proyecto, el usuario que incorpora una base existente y el equipo que reproduce la misma lógica en Source y Target.

## 2. Decisiones de alcance (justificadas)
| Objeto / operación | Decisión | Justificación |
|---|---|---|
| Crear procedimiento T-SQL / función PL/pgSQL desde una definición del generador | Incluido (Must) | Es la necesidad bloqueada en el Fix punto 2. |
| Redefinir una rutina gestionada en una versión posterior | Incluido (Must) | Sin esto, una rutina versionada no puede evolucionar. En SQL Server se usa `ALTER PROCEDURE` para conservar permisos (P2). |
| Adoptar una rutina existente no gestionada (modificarla o eliminarla), por runner o `ApplyProcedure` | Incluido (Must) | P12, P18: bases ya desarrolladas con procedimientos propios. Sustituye a la decisión anterior de P3 (rechazo). |
| Copia de la definición original antes de adoptar, consultable y restaurable | Incluido (Must) | P17, decisión del dueño. |
| Eliminar procedimiento/función | Incluido (Must) | Ciclo de vida completo; la sentencia DROP es simple y validable por gramática restringida. |
| Registro común de rutinas gestionadas (runner y `ApplyProcedure`) en la propia base del usuario | Incluido (Must) | P11, P16: ambas vías cuentan como gestión y cualquier instalación ve el mismo estado. |
| SQL procedural escrito a mano (no generado) | Excluido (Won't) | P1, por defecto revisable. Validarlo exige un parser procedural completo de dos dialectos [Probable]. Excepción: la restauración de una copia de P17 (HU14). |
| Llamadas EXEC/CALL estáticas a otros procedimientos dentro de cuerpos | Excluido (Won't en esta iteración) | P5, decisión del dueño: iteración futura. |
| Eliminar y recrear en un mismo script (HU5) | Excluido de esta iteración (Should, siguiente iteración) | P8, decisión del dueño. Ver limitación L1. |
| Crear sobrecargas PostgreSQL (misma función, distinta firma) | Excluido | P13: si ninguna existente coincide en firma, se rechaza con `procedural_signature_change`. P20: si hay varias y una coincide exactamente, solo se adopta/redefine esa. |
| Funciones T-SQL (`CREATE FUNCTION` SQL Server) | Excluido | El generador no las produce [Seguro]. |
| Triggers | Excluido | Se ejecutan implícitamente ante DML de otras tablas (radio de impacto mayor), el generador no los produce y el README ya los sitúa fuera del perímetro de seguridad [Seguro]. |
| Vistas (ampliar la gramática actual) | Excluido | Ya existe soporte restringido de vistas; ampliarlo es una necesidad distinta, sin demanda declarada [Especulando]. Se mantiene tal cual. |
| Rollback "down" (scripts de reversión) | Excluido | El runner es forward-only; la compensación es una nueva versión (o la restauración de una copia de adopción, HU14). |

### 2.1 Regla de operación por estado de la rutina (P2, P11, P12, P13, P16, P19, P20)
"Gestionada" (P11, P16, dueño) = en el registro común de rutinas, guardado en la propia base de datos del usuario junto a SchemaVersions, existe un evento de creación, redefinición o adopción, procedente del runner (versión aplicada en SchemaVersions) o de `ApplyProcedure`, y ningún evento posterior la eliminó. Ambas vías escriben en el mismo registro y cualquier instalación de AgendyDB conectada a esa base ve el mismo estado. "Ajena" = la rutina existe en la base y no está gestionada.

| Estado del objeto en la base destino | SQL Server | PostgreSQL |
|---|---|---|
| No existe (ningún objeto con ese esquema.nombre) | `CREATE PROCEDURE` | Creación de la función |
| Existe y gestionada | `ALTER PROCEDURE` (conserva permisos) | Reemplazo de la definición (misma firma) |
| Existe y ajena: redefinir (adopción) | Copia de la definición original (P17) + `ALTER PROCEDURE` (conserva permisos); queda gestionada y auditada como "adopción" | Copia de la definición original + reemplazo (misma firma); queda gestionada y auditada como "adopción" |
| Existe y ajena: eliminar (adopción) | Copia de la definición original + eliminación; queda registrada como gestionada y eliminada, auditada como "adopción" | Copia + eliminación (con firma si hay ambigüedad); ídem |
| SQL Server: existe otro tipo de objeto (función, vista, tabla u otro) con el mismo esquema.nombre | Error `procedural_object_type_conflict`, sin ejecutar (P19) | No aplica |
| PG: existen una o varias funciones con el mismo nombre y alguna coincide exactamente en firma | No aplica | Se redefine/adopta solo la que coincide; las demás no se tocan (P20) |
| PG: existen funciones con el mismo nombre y ninguna coincide en firma (gestionadas o ajenas) | No aplica | Error `procedural_signature_change`, sin ejecutar ni crear sobrecarga (P13, P20) |

`CREATE OR ALTER` no se emite nunca, en ninguna ruta (generador, runner, `ApplyProcedure`). Rutina nueva = `CREATE`.

### 2.2 Requisitos para el arquitecto (sin elegir técnica)
- RA1. La salida T-SQL del generador/runner deja de ser siempre `CREATE PROCEDURE`: debe producir `CREATE PROCEDURE` o `ALTER PROCEDURE` según la tabla 2.1. Cómo se detectan la existencia, el tipo de objeto, la firma y la condición de "gestionada" es decisión del ADR.
- RA2. La operación se decide con el estado real de la base en el momento de ejecución (bajo el bloqueo del runner); el plan muestra la operación prevista (incluida la marca de adopción) y el historial registra la operación realmente ejecutada.
- RA3. La misma versión con la misma definición debe tener el mismo checksum en Source y Target aunque en una base resulte CREATE, en otra ALTER y en otra adopción (la identidad de la versión no depende del verbo renderizado ni de la adopción).
- RA4. El cambio de salida golden del generador está autorizado (P10); `ApplyProcedure` debe seguir funcionando y no emitir `CREATE OR ALTER`.
- RA5. Registro común (P11, P16): el runner y `ApplyProcedure` registran cada creación, redefinición, adopción y eliminación de rutina en el mismo registro, ubicado en la propia base de datos del usuario (tabla de control junto a SchemaVersions), compartido por cualquier instalación. Formato, nombre y protección frente a scripts de usuario los decide el ADR (por analogía con R1 y SchemaVersions).
- RA6. La adopción, la copia de la definición original (P17) y el registro como gestionada ocurren de forma atómica con la operación: si cualquiera de ellas falla, la rutina sigue ajena, sin cambios y sin copia huérfana registrada como adopción.
- RA7. La copia de la definición original (P17) conserva el texto completo de la rutina ajena tal como estaba en la base inmediatamente antes de la adopción, con rutina (esquema.nombre y, en PostgreSQL, firma), versión o vía (runner/`ApplyProcedure`) que la adoptó, usuario del sistema operativo y fecha UTC. Ubicación y retención: ver P21.

## 3. Historias de usuario y criterios de aceptación

### HU1 - Activación explícita por proyecto (Must)
Como dueño/operador de un proyecto, quiero que los scripts procedurales estén desactivados por defecto y solo se admitan tras activar una opción del proyecto, para que ningún proyecto existente amplíe su superficie de ejecución sin decisión explícita.
La opción es por proyecto y aplica a todas sus conexiones y roles (P7), tanto al runner como a `ApplyProcedure` (P18). Basta el acceso local para cambiarla (P6).
```gherkin
Escenario: Desactivado por defecto
  Dado un proyecto existente o nuevo sin haber cambiado ninguna opción
  Cuando se planifica un lote que contiene un script procedural válido
  Entonces ese script queda con estado "invalid" y código "procedural_disabled"
  Y el plan devuelve canExecute = false

Escenario: ApplyProcedure exige la opción (P18)
  Dado un proyecto con la opción de scripts procedurales desactivada
  Cuando se invoca ApplyProcedure con una definición válida
  Entonces se rechaza con "procedural_disabled" y no se ejecuta nada en la base

Escenario: Activado
  Dado un proyecto con la opción de scripts procedurales activada
  Cuando se planifica el mismo lote
  Entonces el script queda "pending" y canExecute = true (si no hay otros bloqueos)

Escenario: Alcance por proyecto
  Dado un proyecto con la opción activada y conexiones Source y Target
  Cuando se planifica el mismo lote procedural contra Source y contra Target
  Entonces en ambos casos el script no queda "invalid" por "procedural_disabled"

Escenario: La activación queda auditada
  Dado un proyecto con la opción desactivada
  Cuando se activa o desactiva la opción
  Entonces el historial local registra proyecto, valor anterior, valor nuevo, usuario del sistema operativo y fecha UTC
  Y el cambio solo es posible desde la aplicación local (mismo criterio que "local_access_required")

Escenario: Desactivar no altera lo ya aplicado
  Dado un proyecto con la versión 5 procedural aplicada y la opción luego desactivada
  Cuando se planifica un lote que reenvía la versión 5 con el mismo contenido
  Entonces la versión 5 queda "skipped" y no se reejecuta
```

### HU2 - Versionar la creación de una rutina generada (Must)
Como operador, quiero añadir como script versionado una definición de procedimiento/función producida por el motor de stored procedures, para aplicarla con orden, checksum y tracking en Source y Target.
```gherkin
Escenario: Creación en SQL Server de rutina inexistente
  Dado un proyecto SqlServer con la opción activada y una definición válida del generador "dbo.usp_alta"
  Y no existe en la base destino ningún objeto "dbo.usp_alta"
  Cuando se ejecuta el lote con confirmación
  Entonces la sentencia enviada a la base empieza por "CREATE PROCEDURE" y no contiene "CREATE OR ALTER"
  Y el procedimiento existe en la base con el cuerpo generado byte a byte (salvo normalización de saltos de línea)
  Y SchemaVersions contiene la versión con su checksum en la misma transacción
  Y el registro común de esa base marca "dbo.usp_alta" como gestionada

Escenario: Creación en PostgreSQL de rutina inexistente
  Dado un proyecto PostgreSQL con la opción activada y una definición válida del generador "public.fn_alta"
  Y no existe en la base destino ninguna función "public.fn_alta" (con ninguna firma)
  Cuando se ejecuta el lote con confirmación
  Entonces la función plpgsql existe y el script se envió íntegro (cuerpo $$...$$ con ";" y "--" internos intactos)

Escenario: La rutina ya existe y es ajena
  Dado una rutina "dbo.usp_alta" (o "public.fn_alta" con la misma firma) creada en la base fuera de AgendyDB
  Y una versión pendiente que define esa rutina
  Cuando se ejecuta el lote
  Entonces se aplica la regla de adopción de HU13 (no se envía "CREATE" ni se rechaza por ser ajena)

Escenario: Otro tipo de objeto con el mismo nombre en SQL Server (P19)
  Dado una función, vista o tabla "dbo.usp_alta" en la base destino
  Y una versión pendiente que define el procedimiento "dbo.usp_alta"
  Cuando se planifica o se ejecuta
  Entonces la versión queda "invalid" o "failed" con código "procedural_object_type_conflict"
  Y el objeto existente no cambia y no se registra la versión en SchemaVersions

Escenario: Rutina aplicada con ApplyProcedure cuenta como gestionada (P11)
  Dado "dbo.usp_alta" aplicada previamente con ApplyProcedure
  Y una versión pendiente del runner que define "dbo.usp_alta"
  Cuando se ejecuta el lote
  Entonces la sentencia enviada empieza por "ALTER PROCEDURE"
  Y la auditoría registra la operación "alter" sin la marca "adopción"

Escenario: ApplyProcedure registra en el registro común (P11)
  Dado una rutina inexistente "dbo.usp_alta"
  Cuando se aplica con ApplyProcedure
  Entonces el registro común de esa base marca "dbo.usp_alta" como gestionada con origen "ApplyProcedure"

Escenario: Registro compartido entre instalaciones (P16)
  Dado "dbo.usp_alta" gestionada en la base B desde la instalación A de AgendyDB
  Cuando la instalación C, sin historial local previo, planifica contra la base B una versión que redefine "dbo.usp_alta"
  Entonces el plan muestra la operación "alter" sin la marca "adopción"
  Y no se exige el reconocimiento de adopción

Escenario: Mismo checksum en Source y Target
  Dado la versión 10 con la misma definición aplicada en Source (donde la rutina no existía)
  Y aplicada en Target (donde la rutina existía como ajena y se adoptó)
  Cuando se comparan los checksums registrados
  Entonces son idénticos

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

### HU3 - Redefinir una rutina gestionada en una versión posterior (Must)
Como operador, quiero publicar una nueva versión de una rutina gestionada, para corregir o ampliar su lógica sin intervención manual en la base y sin perder sus permisos.
```gherkin
Escenario: Redefinición en SQL Server con ALTER
  Dado la versión 10 aplicada que creó "dbo.usp_alta"
  Y la versión 11 con una nueva definición de "dbo.usp_alta"
  Cuando se ejecuta el lote
  Entonces la sentencia enviada empieza por "ALTER PROCEDURE" y no contiene "CREATE PROCEDURE" ni "CREATE OR ALTER"
  Y la versión 11 queda "applied" y la base contiene la definición de la versión 11

Escenario: Permisos conservados en SQL Server
  Dado "dbo.usp_alta" gestionada con un permiso EXECUTE concedido al rol "app_rol"
  Cuando se aplica una versión que redefine "dbo.usp_alta"
  Entonces el permiso EXECUTE de "app_rol" sobre "dbo.usp_alta" sigue existiendo (comparación antes/después)

Escenario: Redefinición en PostgreSQL
  Dado la versión 10 aplicada que creó "public.fn_alta"
  Y la versión 11 con una nueva definición de "public.fn_alta" con la misma firma
  Cuando se ejecuta el lote
  Entonces la versión 11 queda "applied" y la base contiene la definición de la versión 11

Escenario: Rutina gestionada ausente en la base
  Dado la versión 10 aplicada que creó R
  Y R ya no existe en la base (eliminada fuera de AgendyDB)
  Cuando se aplica la versión 11 que redefine R
  Entonces se crea R (SQL Server: sentencia "CREATE PROCEDURE") y la versión 11 queda "applied"

Escenario: Rutina eliminada por el runner y recreada a mano
  Dado la versión 12 aplicada que eliminó R
  Y R recreada después en la base fuera de AgendyDB (por tanto ajena)
  Y el lote confirmado con el reconocimiento de adopción (HU13)
  Cuando se aplica la versión 13 que define R
  Entonces en SQL Server la sentencia enviada empieza por "ALTER PROCEDURE" y la versión 13 queda "applied"
  Y la auditoría registra la operación con la marca "adopción" y existe la copia de la definición previa de R (HU14)

Escenario: Fallo durante la redefinición conserva la definición anterior
  Dado la rutina R en su definición de la versión 10
  Cuando la versión 11 falla en la base
  Entonces la versión 11 queda "failed" con "execution_failed", no se registra en SchemaVersions
  Y la base conserva la definición de la versión 10 (verificable comparando la definición almacenada antes y después)

Escenario: Cambio de firma en PostgreSQL
  Dado R aplicada con parámetros (IN a INT) y ninguna otra función con ese nombre
  Y una versión posterior que redefine R con otra firma (p. ej. añade un OUT o cambia un tipo)
  Cuando se planifica o se ejecuta
  Entonces la versión queda "invalid" o "failed" con código "procedural_signature_change"
  Y la base conserva R con su firma y definición previas y no se crea ninguna sobrecarga nueva

Escenario: Inmutabilidad de versión aplicada
  Dado la versión 10 aplicada
  Cuando se reenvía la versión 10 con una definición distinta
  Entonces queda "conflict" con "checksum_conflict" (comportamiento actual sin cambios)
```
Nota: el cambio de firma en PostgreSQL solo es posible en dos versiones (eliminar y luego crear); ver limitación L1 (sección 5.1).

### HU4 - Eliminar una rutina versionada (Must)
Como operador, quiero versionar la eliminación de un procedimiento/función, gestionado o ajeno, para retirar lógica obsoleta de forma trazable.
```gherkin
Escenario: Eliminación de rutina gestionada
  Dado la rutina R gestionada y un script versionado que solo contiene la eliminación de R
  Cuando se ejecuta con la opción activada
  Entonces R deja de existir, la versión queda registrada y el registro común marca R como eliminada

Escenario: Eliminación de rutina ajena (adopción)
  Dado la rutina R existente y ajena, y un script versionado que solo contiene su eliminación
  Y el lote confirmado con el reconocimiento de adopción (HU13)
  Cuando se ejecuta
  Entonces existe la copia de la definición original de R (HU14)
  Y R deja de existir y la versión queda "applied"
  Y el registro común marca R como gestionada y eliminada
  Y la auditoría registra rutina, operación "drop", marca "adopción" y usuario del sistema operativo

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

Escenario: Eliminación con firma entre sobrecargas en PostgreSQL (P20)
  Dado "public.fn_x(integer)" y "public.fn_x(text)" ajenas
  Y un script que elimina "public.fn_x(integer)" con el lote confirmado con el reconocimiento de adopción
  Cuando se ejecuta
  Entonces "public.fn_x(integer)" deja de existir, "public.fn_x(text)" no cambia y sigue ajena

Escenario: Objeto protegido
  Dado un script que elimina o crea una rutina llamada SchemaVersions (cualquier combinación de mayúsculas)
  Cuando se planifica
  Entonces queda "invalid" con "unsupported_sql"
```

### HU5 - Eliminar y recrear de forma atómica (Should, siguiente iteración; fuera de esta)
Como operador, quiero que un único script pueda contener la eliminación y la nueva creación de la misma rutina, para cambiar su firma sin dejar una ventana sin rutina.
Diferida por decisión del dueño (P8). En esta iteración rigen el escenario siguiente y la limitación L1 (sección 5.1):
```gherkin
Escenario: Drop + create en un mismo script (esta iteración)
  Dado un script que contiene la eliminación de R y la creación de R
  Cuando se planifica
  Entonces queda "invalid" con "procedural_mixed_script"
```

### HU6 - Política de contenido de cuerpos (Must)
Como dueño, quiero que el runner rechace construcciones peligrosas dentro de los cuerpos, incluso si provienen de fragmentos del generador, para que un script procedural no pueda alterar el tracking, controlar transacciones, borrar datos masivamente ni ejecutar SQL arbitrario indirecto.
Reglas (aplican a todo el DDL resultante, incluidos fragmentos):
- R1. Prohibido referenciar SchemaVersions (regla actual, extendida al cuerpo).
- R2. Prohibido control de transacciones: BEGIN TRAN/TRANSACTION, COMMIT, ROLLBACK, SAVE TRAN, SAVEPOINT.
- R3. Prohibido SQL dinámico y llamadas a otros procedimientos: EXEC/EXECUTE (incluido `EXECUTE` de PL/pgSQL y llamadas estáticas), sp_executesql, CALL (P5).
- R4. Prohibido DDL/DCL dentro del cuerpo: CREATE, ALTER, DROP, TRUNCATE, GRANT, REVOKE, DENY.
- R5. Prohibido acceso externo o al sistema de ficheros: OPENROWSET, OPENQUERY, OPENDATASOURCE, BULK, COPY, dblink, procedimientos extendidos `xp_`.
- R6. Prohibidas directivas SQLCMD y separadores GO dentro del cuerpo; prohibidas referencias de más de dos partes (base.esquema.objeto).
- R7. Prohibidos DELETE y MERGE dentro del cuerpo (P4, por defecto revisable).
- R8. Permitido: lo que el generador emite por sí mismo (DECLARE, SET, :=, IF/ELSE, INSERT, UPDATE, SELECT, SELECT INTO, PERFORM, SET NOCOUNT ON, NULL;).
- R9. Las palabras prohibidas dentro de literales de cadena o comentarios NO provocan rechazo; dentro de identificadores entre comillas/corchetes, sí se evalúan como identificador protegido solo para R1.
- R10. La documentación mantiene la declaración "no es un sandbox": las funciones existentes de la base invocadas desde expresiones quedan fuera del perímetro.
- Nota: R4 aplica al cuerpo; el `CREATE PROCEDURE`/`ALTER PROCEDURE`/creación de función de cabecera que emite el propio runner no es cuerpo. La política se evalúa sobre el cuerpo nuevo; el cuerpo de una rutina ajena que se adopta no se evalúa (se copia y se sustituye o elimina). La restauración de una copia (HU14) no se evalúa con R1-R7 porque devuelve la definición que ya existía en la base.
```gherkin
Escenario: Corpus de rechazo
  Dado el corpus de pruebas con al menos un caso por regla R1-R7 en cada motor aplicable
  Cuando se planifica cada caso con la opción activada
  Entonces el 100 % queda "invalid" con código "procedural_forbidden_construct"

Escenario: DELETE y MERGE en fragmento
  Dado un fragmento "query" que contiene DELETE FROM dbo.t (o MERGE INTO dbo.t)
  Cuando se planifica con la opción activada
  Entonces queda "invalid" con "procedural_forbidden_construct"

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
Como dueño, quiero que el runner solo acepte rutinas cuya definición provenga del motor de stored procedures, para apoyarse en sus validaciones en vez de aceptar SQL procedural libre (P1, por defecto revisable).
```gherkin
Escenario: SQL procedural a mano
  Dado un script con texto "CREATE PROCEDURE ..." o "ALTER PROCEDURE ..." escrito a mano (no aportado como definición del generador)
  Cuando se planifica con la opción activada
  Entonces queda "invalid" con código "procedural_origin_invalid"

Escenario: Texto alterado
  Dado una definición del generador cuyo DDL ha sido modificado tras generarse
  Cuando se planifica
  Entonces queda "invalid" con "procedural_origin_invalid"

Escenario: Estabilidad ante cambios del generador
  Dado la versión 10 aplicada con la versión X del generador
  Y la versión Y del generador renderiza un texto distinto para la misma definición (incluido el cambio CREATE/ALTER de esta feature)
  Cuando se replanifica la versión 10 con la misma definición
  Entonces queda "skipped" (no "conflict") y no se reejecuta
```

### HU8 - Visibilidad en plan y confirmación (Should)
Como operador, quiero ver en el plan qué scripts son procedurales, qué rutina afectan, con qué operación y si adoptan una rutina ajena, para revisar antes de confirmar.
```gherkin
Escenario: Plan informativo
  Dado un lote con un script procedural pendiente
  Cuando se planifica
  Entonces el ítem indica tipo "procedural", rutina (esquema.nombre) y operación prevista (create, alter en SqlServer / replace en PostgreSQL, o drop)

Escenario: Adopción visible en el plan
  Dado una rutina existente y ajena, y una versión pendiente que la redefine o elimina
  Cuando se planifica
  Entonces el ítem muestra la operación prevista con la marca "adopción" antes de ejecutar
  Y el plan indica que el lote requiere el reconocimiento de adopción y el número N de rutinas existentes que modifica

Escenario: Confirmación reforzada
  Dado un lote con al menos un script procedural pendiente
  Cuando se ejecuta con la confirmación actual pero sin el reconocimiento específico de scripts procedurales
  Entonces se rechaza con "confirmation_required" y no se ejecuta nada
```

### HU9 - Auditoría (Must)
Como dueño, quiero que cada intento sobre un script procedural quede registrado con su contexto, para reconstruir quién cambió qué lógica, cuándo y dónde.
```gherkin
Escenario: Registro de intento
  Dado la ejecución de un script procedural o de ApplyProcedure (aplicado, fallido o desconocido)
  Cuando termina
  Entonces el historial local contiene: executionId, proyecto, conexión y rol, motor, versión, checksum, rutina, operación realmente ejecutada (create, alter, replace o drop), marca de adopción (sí/no), referencia a la copia de la definición original si hubo adopción, origen (runner o ApplyProcedure), versión del generador, estado de la opción del proyecto en ese momento, usuario del sistema operativo, estado y código, inicio/fin UTC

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
| procedural_forbidden_construct | El cuerpo contiene construcciones no permitidas por la política (transacciones, SQL dinámico o llamadas, DDL, DELETE/MERGE, accesos externos o SchemaVersions). |
| procedural_mixed_script | Un script procedural solo puede afectar a una rutina y no puede mezclarse con otro DDL. |
| procedural_signature_change | Ya existe una función con ese nombre y ninguna tiene la misma firma; elimínela en una versión y créela en otra. |
| procedural_adoption_unconfirmed | Este lote modifica N rutinas existentes no gestionadas por AgendyDB; confirme la adopción. (P15) |
| procedural_object_type_conflict | Ya existe otro tipo de objeto (función, vista, tabla u otro) con ese esquema y nombre. (P19) |

El código `procedural_unmanaged_routine` queda ELIMINADO (P12 revoca P3): ninguna ruta lo produce.
(Los nombres de código son propuesta; el ADR puede ajustarlos manteniendo uno por causa.)
```gherkin
Escenario: Códigos no degradados por la API
  Dado cada uno de los 9 códigos de la tabla producido por el core
  Cuando la API lo normaliza
  Entonces la respuesta conserva el código y el mensaje de la tabla (no "connection_unavailable")

Escenario: Código retirado
  Dado el código fuente y las suites de core, API y web tras la feature
  Cuando se busca el literal "procedural_unmanaged_routine"
  Entonces aparece 0 veces en respuestas, mensajes y listas de normalización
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

Escenario: Golden del generador actualizados (excepción autorizada, P10)
  Dado los tests golden T-SQL del generador
  Cuando se ejecutan tras la feature
  Entonces solo cambian las expectativas relativas a CREATE/ALTER PROCEDURE
  Y ninguna salida golden contiene "CREATE OR ALTER"

Escenario: ApplyProcedure con opt-in y adopción (excepción autorizada, P18)
  Dado los tests actuales de ApplyProcedure
  Cuando se ejecutan tras la feature
  Entonces solo cambian las expectativas relativas a la exigencia de la opción procedural (HU1), CREATE/ALTER y la adopción (HU13)
```

### HU13 - Adoptar rutinas existentes no gestionadas (Must)
Como usuario que incorpora una base de datos ya desarrollada, quiero modificar o eliminar con versiones del runner o con `ApplyProcedure` los procedimientos/funciones que ya existían en ella, para gestionarlos desde AgendyDB sin recrearlos a mano y sin perder sus permisos.
Reconocimiento de adopción (P15, dueño): UNA vez por lote (o por invocación de `ApplyProcedure`), además de la confirmación actual y del reconocimiento procedural (HU8). La confirmación indica "Este lote modifica N rutinas existentes", donde N es el número de rutinas ajenas que el plan prevé adoptar. No se confirma rutina a rutina. Toda adopción guarda antes una copia de la definición original (P17, HU14).
```gherkin
Escenario: Adoptar con ALTER en SQL Server
  Dado "dbo.usp_legacy" existente en la base y ajena
  Y una versión pendiente con una definición del generador para "dbo.usp_legacy"
  Y el lote confirmado con el reconocimiento de adopción
  Cuando se ejecuta
  Entonces la sentencia enviada empieza por "ALTER PROCEDURE" y no contiene "CREATE PROCEDURE" ni "CREATE OR ALTER"
  Y la versión queda "applied" y la base contiene la nueva definición
  Y el registro común marca "dbo.usp_legacy" como gestionada
  Y existe la copia de la definición original de "dbo.usp_legacy" (HU14)

Escenario: Adopción conserva permisos en SQL Server
  Dado "dbo.usp_legacy" ajena con EXECUTE concedido al rol "app_rol"
  Cuando se adopta con una versión que la redefine
  Entonces el permiso EXECUTE de "app_rol" sobre "dbo.usp_legacy" sigue existiendo (comparación antes/después)

Escenario: Adoptar con reemplazo en PostgreSQL
  Dado "public.fn_legacy(integer)" existente y ajena
  Y una versión pendiente que define "public.fn_legacy" con la misma firma (integer)
  Y el lote confirmado con el reconocimiento de adopción
  Cuando se ejecuta
  Entonces la versión queda "applied", la base contiene la nueva definición y el número de funciones "public.fn_legacy" sigue siendo 1

Escenario: Adopción PostgreSQL con distinta firma (P13)
  Dado "public.fn_legacy(integer)" existente y ajena, sin otras funciones con ese nombre
  Y una versión que define "public.fn_legacy" con firma (text)
  Cuando se planifica o se ejecuta
  Entonces queda "invalid" o "failed" con "procedural_signature_change"
  Y "public.fn_legacy(integer)" no cambia y no existe "public.fn_legacy(text)"

Escenario: Varias sobrecargas ajenas y una coincide en firma (P20)
  Dado "public.fn_legacy(integer)" y "public.fn_legacy(text)" existentes y ajenas
  Y una versión que define "public.fn_legacy" con firma (integer)
  Y el lote confirmado con el reconocimiento de adopción
  Cuando se ejecuta
  Entonces solo "public.fn_legacy(integer)" cambia y queda gestionada
  Y "public.fn_legacy(text)" conserva su definición y sigue ajena
  Y el número de funciones "public.fn_legacy" sigue siendo 2

Escenario: Varias sobrecargas ajenas y ninguna coincide en firma (P20)
  Dado "public.fn_legacy(integer)" y "public.fn_legacy(text)" existentes y ajenas
  Y una versión que define "public.fn_legacy" con firma (date)
  Cuando se planifica o se ejecuta
  Entonces queda "invalid" o "failed" con "procedural_signature_change" y ninguna función cambia

Escenario: Eliminar rutina ajena
  Dado "dbo.usp_legacy" ajena y una versión que solo la elimina
  Y el lote confirmado con el reconocimiento de adopción
  Cuando se ejecuta
  Entonces "dbo.usp_legacy" deja de existir y la versión queda "applied"
  Y el registro común la marca como gestionada y eliminada
  Y existe la copia de su definición original (HU14)

Escenario: ApplyProcedure adopta una rutina ajena (P18)
  Dado un proyecto con la opción procedural activada y "dbo.usp_legacy" ajena
  Cuando se invoca ApplyProcedure para "dbo.usp_legacy" con el reconocimiento de adopción
  Entonces la sentencia enviada empieza por "ALTER PROCEDURE"
  Y el registro común marca "dbo.usp_legacy" como gestionada con origen "ApplyProcedure"
  Y la auditoría registra la marca "adopción" y existe la copia de la definición original
  Y sin el reconocimiento de adopción se rechaza con "procedural_adoption_unconfirmed" sin cambiar la rutina

Escenario: Auditoría de adopción
  Dado cualquier adopción ejecutada (redefinición o eliminación)
  Cuando termina con estado "applied", "failed" o "unknown"
  Entonces el historial local registra rutina (esquema.nombre y, en PostgreSQL, firma), operación realmente ejecutada (alter, replace o drop), marca "adopción", usuario del sistema operativo y fecha UTC, además de los campos de HU9

Escenario: Fallo durante la adopción
  Dado "dbo.usp_legacy" ajena
  Cuando la versión que la adopta falla en la base
  Entonces la versión queda "failed" con "execution_failed" y no se registra en SchemaVersions
  Y la definición de "dbo.usp_legacy" no cambia y sigue ajena (sin entrada en el registro común)

Escenario: Reconocimiento único por lote (P15)
  Dado un lote cuyo plan prevé adoptar 3 rutinas ajenas
  Cuando se solicita la confirmación
  Entonces el mensaje indica "Este lote modifica 3 rutinas existentes"
  Y un único reconocimiento de adopción habilita las 3 adopciones

Escenario: Falta el reconocimiento de adopción (P15)
  Dado un lote cuyo plan indica al menos una adopción
  Cuando se ejecuta sin el reconocimiento de adopción
  Entonces se rechaza con "procedural_adoption_unconfirmed" y no se ejecuta ningún script del lote

Escenario: Adopción detectada solo al ejecutar (P15)
  Dado un lote planificado sin adopciones y ejecutado sin reconocimiento de adopción
  Y la rutina R aparece en la base como ajena entre el plan y la ejecución
  Cuando el runner llega al script que define R
  Entonces ese script queda "failed" con "procedural_adoption_unconfirmed", R no cambia y la ejecución se detiene

Escenario: Versión posterior a la adopción ya no es adopción
  Dado "dbo.usp_legacy" adoptada en la versión 20
  Cuando se aplica la versión 21 que la redefine
  Entonces la sentencia empieza por "ALTER PROCEDURE", la auditoría no lleva la marca "adopción" y no se exige el reconocimiento de adopción
```

### HU14 - Copia de la definición original antes de adoptar (Must)
Como usuario que incorpora una base existente, quiero que AgendyDB guarde la definición original de cada rutina ajena antes de modificarla o eliminarla, para poder consultarla y restaurarla si la adopción no era la deseada (P17).
```gherkin
Escenario: Copia previa a la adopción
  Dado "dbo.usp_legacy" ajena con la definición D0
  Cuando se adopta (redefinición o eliminación) por el runner o por ApplyProcedure
  Entonces existe una copia cuyo texto es igual a D0 (salvo normalización de saltos de línea)
  Y la copia registra rutina (esquema.nombre y, en PostgreSQL, firma), versión o vía que la adoptó, usuario del sistema operativo y fecha UTC

Escenario: Sin copia no hay adopción
  Dado "dbo.usp_legacy" ajena
  Cuando la copia de su definición original no puede guardarse
  Entonces el script queda "failed", "dbo.usp_legacy" no cambia y sigue ajena

Escenario: Adopción fallida no deja copia como adopción
  Dado "dbo.usp_legacy" ajena
  Cuando la versión que la adopta falla en la base
  Entonces no queda ninguna copia registrada como adopción de esa versión

Escenario: Consultar la copia
  Dado una rutina adoptada
  Cuando el operador consulta las copias de la rutina
  Entonces obtiene el texto íntegro de la definición original, la fecha UTC y la versión o vía que la adoptó

Escenario: Restaurar la copia de una rutina redefinida
  Dado "dbo.usp_legacy" adoptada y redefinida, con copia D0
  Cuando el operador restaura la copia D0 desde la aplicación local
  Entonces la base contiene "dbo.usp_legacy" con la definición D0
  Y el historial registra la restauración con rutina, copia restaurada, usuario del sistema operativo y fecha UTC
  Y en SQL Server la sentencia no contiene "CREATE OR ALTER" y los permisos EXECUTE previos se conservan

Escenario: Restaurar la copia de una rutina eliminada
  Dado "dbo.usp_legacy" adoptada y eliminada, con copia D0
  Cuando el operador restaura la copia D0
  Entonces "dbo.usp_legacy" vuelve a existir con la definición D0
```

## 4. Comportamiento por motor (resumen)
| Aspecto | SQL Server | PostgreSQL |
|---|---|---|
| Crear (no existe) | `CREATE PROCEDURE` | Función plpgsql `RETURNS void` u OUT |
| Redefinir (existe, gestionada) | `ALTER PROCEDURE`; conserva permisos; nunca `CREATE OR ALTER` | Reemplazo con misma firma |
| Existe, ajena | Adopción: copia + `ALTER PROCEDURE` o eliminación; queda gestionada; auditada | Adopción: copia + reemplazo con misma firma o eliminación; queda gestionada; auditada |
| Otro tipo de objeto con el mismo nombre | `procedural_object_type_conflict` (P19) | No aplica |
| Misma función, varias sobrecargas | No aplica | Solo se toca la que coincide exactamente en firma (P20) |
| Misma función, ninguna con la misma firma | No aplica | `procedural_signature_change` (gestionada o ajena), sin sobrecargas |
| Eliminar | Por nombre | Por nombre y firma si hay sobrecargas |
| Lotes | La rutina debe ser la primera sentencia de su lote [Seguro]; drop + create en un script queda fuera (HU5) | Script completo en un envío |
| Transacción | DDL de rutinas transaccional [Probable] | DDL transaccional [Seguro] |
| Validación de dependencias al crear | Resolución diferida de nombres de tablas [Probable] | Solo sintaxis del cuerpo por defecto [Probable] |
| Permisos al redefinir/adoptar | Conservados con ALTER [Seguro, P2] | Conservados al reemplazar con misma firma [Probable]; el ADR lo confirma |
| Registro de gestión | En la propia base, junto a SchemaVersions (P16) | Ídem |

## 5. Rollback
- Forward-only: no hay scripts down. Compensar = nueva versión (redefinir o eliminar).
- Fallo de un script: transacción revertida, definición previa intacta, versión no registrada, ejecución detenida (comportamiento actual). En una adopción fallida la rutina sigue ajena y sin copia registrada como adopción (RA6).
- Adopción no deseada: la definición original de la rutina ajena se conserva como copia (P17) y puede restaurarse (HU14).
- Ambigüedad de commit/rollback: estado "unknown", consultar tracking antes de reintentar (actual).
- Verificación en motores reales requiere entorno de integración autorizado (CLAUDE.md: no ejecutar DDL contra bases reales sin autorización).

### 5.1 Limitaciones conocidas de esta iteración
- L1. Ventana sin rutina al cambiar firma en PostgreSQL (sin HU5) [Seguro por diseño forward-only]: el cambio de firma solo es posible en dos versiones (eliminar R en la versión N, crearla en la N+1). (a) Aunque ambas vayan en el mismo lote, cada versión se confirma en su propia transacción, por lo que entre ambas R no existe. (b) Si la N+1 falla o no se ejecuta (resultado "partial"), R queda ausente hasta aplicar una corrección. Toda invocación de R durante la ventana falla. Mitigación operativa: ambas versiones en el mismo lote y en ventana de mantenimiento. Se resuelve con HU5 (siguiente iteración). Aplica igual a rutinas ajenas adoptadas.
- L2. (Revisada por P17: deja de ser limitación de pérdida de datos.) La adopción sustituye el cuerpo completo de la rutina ajena por la definición del generador, pero antes guarda copia íntegra de la definición original, consultable y restaurable (HU14). Sigue sin hacerse: importar la definición original como definición del generador ni compararla con la nueva.

## 6. Fuera de alcance
- SQL procedural escrito a mano (P1); funciones T-SQL; triggers; ampliación de vistas; tipos de paso nuevos en el generador.
- Llamadas EXEC/CALL estáticas entre procedimientos (P5, iteración futura).
- Eliminar y recrear en un mismo script / cambio de firma atómico (HU5, P8, siguiente iteración); ver L1.
- Uso de `CREATE OR ALTER` en cualquier ruta (P2).
- Creación de sobrecargas PostgreSQL (P13, P20).
- Importar a AgendyDB la definición de una rutina ajena (convertirla en definición del generador) o compararla con la nueva (la copia de P17 sí está en alcance).
- Confirmación de adopción rutina a rutina (P15: una vez por lote).
- Opción procedural por conexión o rol (P7).
- Identidad de operador distinta del usuario del sistema operativo (P6).
- Scripts down / rollback automático a la versión anterior de una rutina gestionada (solo se restauran copias de adopción, HU14).
- Gestión de permisos (GRANT) sobre rutinas (solo se exige conservarlos al redefinir/adoptar/restaurar en SQL Server).
- Detección de deriva (rutinas gestionadas modificadas fuera de AgendyDB).
- Ejecutar rutinas o probar su lógica; solo se gestiona su definición.
- Sandbox o aislamiento frente a administradores o funciones existentes de la base.
- Cambios en la UI más allá de mostrar tipo/rutina/operación/adopción, el número N de rutinas adoptadas, los reconocimientos de HU8 y HU13 y la consulta/restauración de copias de HU14.

## 7. Métricas de éxito
- 100 % de muestras golden del generador (ambos motores) aceptadas con la opción activa; 0 % aceptadas con la opción inactiva (runner y `ApplyProcedure`).
- 0 apariciones de "CREATE OR ALTER" en salidas golden, scripts enviados por el runner, `ApplyProcedure` y restauraciones.
- 100 % de creaciones T-SQL de rutina inexistente envían `CREATE PROCEDURE`; 100 % de redefiniciones de rutina gestionada o adoptada envían `ALTER PROCEDURE`.
- 100 % de adopciones aplicadas (ambos motores, runner y `ApplyProcedure`) quedan en el registro común como gestionadas, con copia de la definición original idéntica a la previa y con auditoría de adopción completa (rutina, operación, marca "adopción", usuario SO).
- 0 adopciones ejecutadas sin copia previa; 0 adopciones ejecutadas sin reconocimiento de adopción.
- 100 % de lotes con adopciones muestran en la confirmación el número N exacto de rutinas existentes modificadas.
- 100 % de rutinas aplicadas con `ApplyProcedure` figuran como gestionadas en el registro común.
- 100 % de rutinas gestionadas desde una instalación se ven como gestionadas desde otra instalación conectada a la misma base.
- 100 % de intentos PostgreSQL sin firma coincidente terminan en `procedural_signature_change` sin cambios en la base ni sobrecargas nuevas; con sobrecargas, 0 cambios en las que no coinciden en firma.
- 100 % de intentos SQL Server contra otro tipo de objeto con el mismo nombre terminan en `procedural_object_type_conflict` sin cambios.
- 100 % del corpus de rechazo R1-R7 rechazado con el código correcto; 0 falsos rechazos en el corpus de aceptación.
- 0 regresiones en la suite actual de migrations, API y web (salvo golden CREATE/ALTER y `ApplyProcedure` autorizados).
- 9/9 códigos de HU10 llegan sin degradar a la respuesta de la API; 0 apariciones de `procedural_unmanaged_routine`.
- En entorno de integración autorizado: 9/9 escenarios reales verdes por motor (crear, redefinir, eliminar, fallo conserva la definición previa, adoptar rutina ajena, eliminar rutina ajena, restaurar copia, permisos conservados / cambio de firma rechazado, conflicto de tipo de objeto en SQL Server / sobrecarga coincidente en PostgreSQL).
- 100 % de intentos procedurales con todos los campos de auditoría de HU9 no vacíos.
- Versiones publicadas: proyecto 0.2.0 (README, VERSION y package.json) y core 0.4.0.

## 8. Preguntas abiertas: decisiones registradas (2026-11-10)
| Pregunta | Decisión | Origen | Fecha |
|---|---|---|---|
| P1. SQL procedural escrito a mano | Sigue vetado (HU7, `procedural_origin_invalid`). Única excepción: restauración de copias de adopción (HU14, P17). | Por defecto, revisable | 2026-11-10 |
| P2. Reemplazo en SQL Server y salida del generador | `CREATE OR ALTER` prohibido (da error en el entorno del dueño). No existe: `CREATE PROCEDURE`; existe (gestionada o adoptada): `ALTER PROCEDURE` (conserva permisos). Se autoriza cambiar la salida del generador/runner; la técnica de detección la decide el ADR (RA1-RA7). | Dueño | 2026-11-10 |
| P3. Rutina existente no creada por el runner | REVOCADA por P12. La decisión anterior ("fallar con `procedural_unmanaged_routine`") queda sustituida por la adopción (HU13). | Dueño | 2026-11-10 |
| P4. DELETE/MERGE en cuerpos | Rechazados (R7). | Por defecto, revisable | 2026-11-10 |
| P5. EXEC/CALL estáticos en cuerpos | No por ahora; fuera de alcance, iteración futura (R3 se mantiene). | Dueño | 2026-11-10 |
| P6. Quién activa la opción | Basta el acceso local; la auditoría registra el usuario del sistema operativo (HU1, HU9). | Por defecto, revisable | 2026-11-10 |
| P7. Alcance de la opción | Por proyecto (HU1). | Por defecto, revisable | 2026-11-10 |
| P8. HU5 drop + recreate en un script | Should, siguiente iteración; fuera de esta. Cambio de firma PG rechazado con `procedural_signature_change`; ventana sin rutina documentada como L1. | Dueño | 2026-11-10 |
| P9. Límite por script | Se mantiene 256 KiB. | Por defecto, revisable | 2026-11-10 |
| P10. Cambio golden | Se acepta el cambio en la salida golden del generador. Versiones concretas: ver P14. | Por defecto, revisable | 2026-11-10 |
| P11. ¿`ApplyProcedure` cuenta como gestión? | Sí. "Gestionada" = registrada por el runner o aplicada con `ApplyProcedure`; ambas vías registran la rutina en el mismo registro común (RA5). | Dueño | 2026-11-10 |
| P12. Rutinas existentes no gestionadas (modificar y eliminar) | Se pueden ADOPTAR: redefinir (SQL Server `ALTER PROCEDURE`; PG reemplazo) o eliminar; al hacerlo quedan gestionadas; adopción auditada (rutina, operación, "adopción", usuario SO). Se elimina `procedural_unmanaged_routine`. Nunca `CREATE OR ALTER`; nuevo = CREATE. | Dueño | 2026-11-10 |
| P13. PG: misma función, distinta firma | Cuenta como existente: error `procedural_signature_change`, sin crear sobrecargas. Aplica también a rutinas ajenas adoptadas. Matizada por P20 cuando hay varias sobrecargas. | Dueño | 2026-11-10 |
| P14. Versiones | Core 0.4.0 y proyecto 0.2.0 (subida menor SemVer). | Dueño | 2026-11-10 |
| P15. Reconocimiento de adopción | Obligatorio, UNA vez por lote (o por invocación de `ApplyProcedure`); la confirmación indica "Este lote modifica N rutinas existentes". Si falta: `procedural_adoption_unconfirmed` (HU13, HU10). | Dueño | 2026-11-10 |
| P16. Ubicación del registro común | En la propia base de datos del usuario (tabla de control junto a SchemaVersions), compartido por cualquier instalación (RA5, HU2). | Dueño | 2026-11-10 |
| P17. Definición original de rutinas ajenas | Antes de modificar o eliminar una rutina ajena se guarda copia de su definición original, consultable y restaurable (HU14, RA6, RA7). L2 deja de ser limitación de pérdida. | Dueño | 2026-11-10 |
| P18. `ApplyProcedure` sobre rutina ajena | También adopta (copia, reconocimiento de adopción y auditoría) y exige la opción procedural del proyecto (HU1, HU13). | Por defecto, aceptado por el dueño | 2026-11-10 |
| P19. SQL Server: otro tipo de objeto con el mismo esquema.nombre | Error específico `procedural_object_type_conflict`, sin ejecutar (HU2, HU10). | Por defecto, aceptado por el dueño | 2026-11-10 |
| P20. PG: varias sobrecargas ajenas | Se adopta solo la que coincide exactamente en firma; las demás no se tocan. Si ninguna coincide: `procedural_signature_change` (HU13). | Por defecto, aceptado por el dueño | 2026-11-10 |

### 8.1 Preguntas derivadas pendientes (no bloquean la aprobación; a cerrar en el ADR o con el dueño)
- P21. Copias de P17: ¿dónde se guardan (en la propia base, como el registro de P16, o en el historial local) y cuánto tiempo se retienen? [Probable] si se guardan solo en local, otra instalación no podría consultarlas ni restaurarlas. Tras restaurar una copia (HU14), ¿la rutina vuelve a ser ajena o sigue gestionada? ¿La restauración exige la opción procedural del proyecto?

Spec lista para aprobación del dueño.
