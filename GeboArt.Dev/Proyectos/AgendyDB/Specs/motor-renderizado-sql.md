---
tipo: especificacion
proyecto: AgendyDB
fecha: 2026-11-10
estado: implementacion-autorizada-local
tags: [agendydb, core, sql, respira]
---
# Motor de renderizado SQL para procedimientos

## Objetivo y alcance
Convertir el AST JSON solicitado en SQL Server y funciones PL/pgSQL mediante una biblioteca Go pura en packages/core, interfaz SQLDialect, implementaciones independientes y GenerateSQL. La petición autoriza implementación local y pruebas sin despliegue. No incluye editor visual, endpoints, conexiones a bases, ampliación del ejecutor de migraciones ni traducción universal de SQL arbitrario.

## Diagnóstico y valor
README acredita arquitectura React/ASP.NET/Go y soporte de ambos motores. El nuevo componente permite que el flujo visual prepare código legible sin acoplar cada paso al dialecto. La arquitectura técnica identifica que no existe AST/GenerateSQL actualmente. No hay evidencia comercial suficiente para estimar ahorro, adopción, presupuesto o plazo. Costos y plazos: por definir.

## Criterios de aceptación
1. Deserializar los campos y valores JSON exactos del AST solicitado; mantener los cinco tipos de paso y los dos motores.
2. GenerateSQL selecciona una estrategia, genera salida determinista y retorna error ante motor, tipo, dirección, paso o estructura no admitidos. No devolver SQL parcial como resultado exitoso.
3. SQL Server: CREATE PROCEDURE, parámetros @ y OUTPUT, AS BEGIN, SET NOCOUNT ON;, declaraciones locales y cierre END;. PostgreSQL: CREATE OR REPLACE FUNCTION, parámetros IN/OUT, DECLARE solo con variables, BEGIN y END; $$ LANGUAGE plpgsql;.
4. Mapear STRING a VARCHAR(MAX)/TEXT, INT y NUMBER a INT/INTEGER, BOOLEAN a BIT/BOOLEAN y DECIMAL a tipos decimales documentados. Los tipos desconocidos no deben degradarse silenciosamente.
5. ASSIGN_VARIABLE acepta una expresión o una subconsulta escalar; genera SET @nombre = (...); o nombre := (...);. Rechazar destinos inexistentes y entradas ambiguas sin regla documentada.
6. CONDITION_IF conserva orden, recursión e indentación de then_steps/else_steps; omite ELSE ausente; cubre ramas vacías con sintaxis válida.
7. INSERT valida correspondencia de Fields/Values, UPDATE requiere Set, SELECT soporta consulta estructurada o Query conforme al contrato documentado, sin concatenar campos mutuamente ambiguos.
8. Identificadores estructurados se validan/formatean por dialecto. Expression, Query, Set, Where y Values son fragmentos SQL nativos del motor elegido, no un lenguaje neutral ni un sandbox. No reescribir identificadores mediante sustitución textual que pueda alterar literales.
9. Pruebas verifican JSON, salida completa de ambos dialectos, OUT, consultas, anidamiento, entradas inválidas y límites de recursos. Distinguir compilación/pruebas automatizadas de validación en servidores reales.
10. Conservar ejecutor de migraciones y sus restricciones: su documentación actual excluye procedimientos y PL/pgSQL. Generar un script no implica que ese flujo existente lo admita o que se haya ejecutado.

## Ajustes necesarios para SQL válido
- PostgreSQL sin parámetros OUT conserva RETURNS void. Con OUT se omite RETURNS y el motor infiere el tipo de salida; RETURNS void contradice los OUT. Fuente: [CREATE FUNCTION oficial](https://www.postgresql.org/docs/18/sql-createfunction.html).
- PostgreSQL QUERY_SELECT con Variable identifica un destino escalar compatible; sin destino se usa PERFORM y se descartan las filas. No se promete devolver resultsets como un procedimiento T-SQL. Una subconsulta escalar puede usarse en ASSIGN_VARIABLE. Fuente: [sentencias PL/pgSQL](https://www.postgresql.org/docs/current/plpgsql-statements.html).
- La sintaxis nativa de los fragmentos y las referencias a tablas/tipos existentes siguen siendo responsabilidad del autor; generación correcta de estructura no valida el catálogo ni la semántica de SQL arbitrario.

## Evidencia y cierre
Requisitos derivados del brief del usuario, README del repositorio y revisión arquitectónica delegada. QA y revisión independientes pendientes al redactar esta especificación; registrar sus resultados por separado y no asumir funcionamiento de servidores reales.
