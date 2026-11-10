---
proyecto: AgendyDB
fecha: 2026-11-10
estado: diseño para implementación local
---

# Motor de renderizado SQL en Go

## Contexto verificado

El módulo Go existente es `agendydb/core` en `packages/core`. Los generadores de `engine` trabajan con diferencias de esquemas; no existe StoredProcedureAST ni GenerateSQL. El repositorio estaba limpio al inspeccionar. El ejecutor de migraciones excluye procedimientos y PL/pgSQL: esta entrega genera texto, sin ampliar permisos de ejecución ni agregar rutas API/CLI.

## Decisión

Crear package `core` en la raíz del módulo, con structs JSON e interfaz SQLDialect de la especificación. Separar AST, validación/orquestación, SQLServerDialect y PostgresDialect. GenerateSQL selecciona estrategia una vez; la recursión y sintaxis viven en cada dialecto. Conservar la interfaz solicitada; validación previa reporta errores de tipos no admitidos que TranslateDataType no puede devolver por firma.

Tipos mínimos: STRING -> VARCHAR(MAX)/TEXT; INT y NUMBER -> INT/INTEGER; DECIMAL -> DECIMAL(18,2)/NUMERIC(18,2); BOOLEAN -> BIT/BOOLEAN. Documentar precisión predeterminada. Rechazar tipos desconocidos, motores/pasos/direcciones desconocidos, identificadores vacíos/inválidos o duplicados, asignación sin destino declarado, fuentes expresión/query incompatibles e INSERT con distinta cardinalidad.

Identificadores estructurados simples ASCII y nombres cualificados schema.name para tablas/rutinas; citar cada segmento según dialecto. Variables/parámetros sin prefijo en AST; SQL Server agrega @. PostgreSQL preserva nombre mediante identificador delimitado cuando corresponda. Los fragmentos expression/query/set/where/values son SQL nativo confiable del dialecto seleccionado: no son un AST de expresiones portátil ni un sandbox. No reescribir tokens mediante sustitución textual ingenua. Aplicar límites de profundidad y tamaño razonables.

PostgreSQL usa RETURNS void solamente sin parámetros OUT. Cuando hay OUT, omitir RETURNS para inferir el tipo válido. QUERY_SELECT estructurado con Variable opcional asigna el resultado a esa variable; sin Variable, PostgreSQL usa PERFORM y descarta filas. SQL Server SELECT puede producir un conjunto de resultados; documentar la diferencia. Para conservar resultados en ambos motores usar Variable y OUT. Asignaciones con query son subconsultas escalares y su cardinalidad se verifica al ejecutar la base, no mediante este renderizador.

DECLARE precede BEGIN en PostgreSQL; SQL Server abre AS BEGIN y SET NOCOUNT ON. IF recursivo preserva orden e indentación; ramas vacías deben producir sintaxis válida (NULL; en PostgreSQL). Evitar colisión de dollar-quote con fragmentos embebidos mediante etiqueta segura o rechazo explícito, sin generar funciones truncadas.

## Verificación

Golden scripts completos de ambos dialectos, deserialización JSON, OUT/IN, IF anidados, ramas vacías, INSERT/UPDATE/SELECT y errores. Ejecutar go test ./... y go vet ./...; distinguir pruebas de texto de ejecución real en motores. Sin base de pruebas autorizada no afirmar validez operacional universal de fragmentos SQL.

## Fuentes oficiales

- https://www.postgresql.org/docs/current/sql-createfunction.html — OUT permite omitir RETURNS; retorno explícito debe concordar.
- https://www.postgresql.org/docs/15/plpgsql-statements.html — PERFORM descarta resultados; SELECT INTO asigna destino.

## Calibración /start

Vault verificado mediante entorno y registro de Obsidian: D:/EquipoDev-Memoria, carpeta GeboArt.Dev/Proyectos/AgendyDB. REST local responde; acceso directo ya autorizado por entorno. Inicializador requiere workspaceRoot programático: su CLI escribe por defecto en raíz del plugin. Se ejecutó runInit con workspaceRoot explícito para este repositorio. La detección del plugin identifica VS Code, pero esta sesión dispone efectivamente de herramientas de subagentes y las utiliza. No se registran secretos.
