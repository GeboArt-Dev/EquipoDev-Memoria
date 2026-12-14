---
tags: [Smart Logic Solutions, review]
veredicto: APROBADO
---
# Review - Rediseño Cierre de caja entrega 1 (issue #136, ADR 015, migración 040)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fuentes: [[ADR 015 - Rediseño Cierre de caja]] · [[QA - Rediseño Cierre de caja entrega 1]] · [[Dev - Rediseño Cierre de caja backend]] · [[Dev - Rediseño Cierre de caja frontend]]
Worktree SLS-wt-136b, rama feat/136-rediseno-cierre frente a origin/development (v2.16.1), cambios sin commit.

## Ejecución
- JS (carpetas del CI): 752/752 en verde. C# WhatsAppUnitTests.exe: 2373 aprobadas, 0 fallidas.
- Ninguna migración aplicada editada (solo archivos nuevos de la 040).

## Hallazgos
- [Bloqueante] 040_cierre_caja_rediseno.up/down.sql - el número 040 ya lo usa 040_sin_coordinar_vista (hotfix/165, PR #179, ya fusionado en production el 13/12/2026); MigradorSql.cs:84-87 rechaza números repetidos. Solución decidida por el orquestador (la 040 ya está en production): renumerar a 041_cierre_caja_rediseno; entrega 2 → 042. Dev: backend-dev.
- [Importante] README.md:287 - la entrada v2.17.0 solo cubre la interfaz; faltan migración, endpoint Verificar, errores 51400-51402, Torre a ciegas y pruebas C#/SQL. Dev: backend-dev.
- [Menor] up.sql:1451 - la poscondición 51345 impide repetir el up a mano con datos. Dev: backend-dev.
- [Menor] down.sql:14-17 - compuerta 51347 en lote distinto del DROP TABLE (carrera). Dev: backend-dev.
- [Menor] CN_Cierre_Caja.cs:41-47 - dos lecturas sin misma instantánea; LISTA_NO_DISPONIBLE pasajero (fallo seguro). Dev: backend-dev.
- [Menor] Cierre_CajaVista.cs:303,389 - desgloseDisponible en la raíz y no en vigente, no listado como desviación. Dev: backend-dev.

## Verificado sin hallazgos
Conteo ciego, autorización de Verificar, validación del desglose en C# y SQL, escape en el JS nuevo, candados y relectura de ΔT en Rehacer, compatibilidad con cierres anteriores, #122 y #130, notas 2.17.0 y Tutor; los tests no fijan la versión.

## Veredicto: CAMBIOS REQUERIDOS

## Revalidación (13/12/2026): APROBADO
Los 6 hallazgos resueltos: migración renumerada a 041 (el migrador aplica por VersionId y admite la 040 del hotfix #165 ya en production), poscondición repetible, 51347 en la misma transacción que el DROP, README v2.17.0 completo, desviación 7 documentada. JS 752/752, C# 2373/0. Riesgo menor aceptado: en el down, DROP TYPE va antes de la transacción. Los nombres «040» en CT5 y el fixture `detalle-anterior-040` son solo nombres de prueba.
