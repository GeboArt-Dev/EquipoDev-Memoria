# Motor SQL — Plan de evidencia y QA

Fecha: 2026-11-10. Rol: data-analyst, Revelación. Estado: diagnóstico; no constituye QA ejecutado de la nueva funcionalidad.

## Evidencia inspeccionada

- README del repositorio D:/GeboArt.Dev/AgendyDB identifica Go en packages/core, module agendydb/core y motores SQL Server/PostgreSQL.
- README y docs/qa/ejecucion-scripts-versionados.md distinguen pruebas controladas de integración real. El ejecutor de migraciones existente excluye procedimientos y PL/pgSQL: generar SQL no implica que migration-execute lo admita.
- go.exe y SQLCMD.EXE disponibles en PATH. docker y psql no fueron encontrados en PATH. Esto no demuestra ausencia total de servidores ni habilita conexiones reales.
- No se consultaron credenciales, no se ejecutó SQL remoto ni se modificó código durante este diagnóstico.

## Matriz propuesta

| Área | Evidencia requerida |
| --- | --- |
| Contrato JSON | Deserializar fixture con nombres JSON exactos; verificar arrays anidados y campos opcionales. |
| Dialectos | Comparar script completo por dialecto: encabezado, parámetros IN/OUT, tipos, declaraciones, cuerpo y footer. |
| Control de flujo | IF con y sin ELSE, anidación multinivel, orden estable, indentación y bloques vacíos sintácticamente válidos. |
| Asignación | Expresión y subconsulta; rechazar origen ausente/ambiguo; @ SQL Server frente a := PostgreSQL. |
| CRUD | INSERT con cardinalidad fields/values consistente, UPDATE y WHERE, SELECT con destino o descarte explícito según contrato. |
| Errores | Motor, paso, tipo y dirección desconocidos; nombres vacíos/duplicados; campos obligatorios faltantes; no devolver script parcial como éxito. |
| Identificadores | Quote por dialecto y esquema; referencias a variables declaradas; colisiones y prefijos. |
| Fragmentos SQL | Documentar si expresiones son SQL nativo confiable; no afirmar traducción universal ni sandbox. Probar delimitadores de función dentro de fragmentos. |
| Robustez | Entrada vacía, profundidad excesiva según límite adoptado, determinismo y no mutación del AST. |
| Regresión | go test ./... y go vet ./... en packages/core, con resultados reales registrados por QA. |

## Correcciones necesarias del contrato

PostgreSQL OUT implica retorno del tipo declarado o record; la cláusula RETURNS puede omitirse. Mantener RETURNS void exclusivamente cuando no haya OUT. Fuente: [CREATE FUNCTION oficial](https://www.postgresql.org/docs/current/sql-createfunction.html).

En PL/pgSQL un SELECT que produce filas necesita un destino; PERFORM descarta el resultado. Definir claramente SELECT INTO cuando exista Variable, o PERFORM para descarte, sin prometer resultsets de función void. Fuente: [Basic Statements oficial](https://www.postgresql.org/docs/12/plpgsql-statements.html).

## Límites de certificación

Golden tests, compilación y análisis estático verifican el generador y su contrato, pero no certifican aceptación DDL ni comportamiento en motores reales. La integración requiere instancias aisladas autorizadas, creación de objetos de prueba, invocación y comprobación de efectos/OUT, y limpieza controlada. No hay evidencia de esa integración en este diagnóstico. No se requiere tracking comercial ni nuevas integraciones para medir esta biblioteca.
