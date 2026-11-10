---
tags: [agendydb, spec]
---
# Spec - Motor SQL Stored Procedures

Proyecto: [[Proyectos/AgendyDB/Inicio]]. Spec aprobada por el dueño (resumen vinculante). Detalle ampliado en [[GeboArt.Dev/Proyectos/AgendyDB/Specs/motor-renderizado-sql|motor-renderizado-sql]].

- Paquete Go `core` (packages/core). EngineType: sql_server, postgres. StepType: ASSIGN_VARIABLE, CONDITION_IF, QUERY_INSERT, QUERY_UPDATE, QUERY_SELECT.
- Structs: Parameter, Variable, SPStep, StoredProcedureAST con tags JSON snake_case.
- Strategy `SQLDialect` (TranslateDataType, FormatParamName, FormatVarName, BuildHeader, BuildVariablesDeclaration, TranslateStep, BuildFooter); un dialecto por archivo (Open/Closed).
- T-SQL: prefijo @, CREATE PROCEDURE, OUTPUT, AS BEGIN + SET NOCOUNT ON;, DECLARE, IF/BEGIN/END/ELSE, SET @v = (...), cierre END;.
- PL/pgSQL: sin prefijo, IN/OUT explícito, CREATE OR REPLACE FUNCTION ... RETURNS void AS $$, DECLARE, BEGIN...END; $$ LANGUAGE plpgsql;, IF..THEN..ELSE..END IF;, v := (...).
- Tipos: STRING, NUMBER, INT, DECIMAL(18,4), BOOLEAN (case-insensitive); desconocido = error.
- TranslateStep recursivo, 4 espacios por nivel. INSERT valida fields==values. UPDATE con WHERE opcional. SELECT por Query o estructurado.
- `GenerateSQL(ast)`, fábrica de dialectos, validación de identificadores, `GenerateSQLFromJSON`.
- Seguridad: nombres validados; expression/query/set/where/values son SQL nativo confiable, sin sanitizar.
