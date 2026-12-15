---
tags: [SLS, qa]
---

# QA - Quitar no debe quitar ordenes recibidas en caja (#145)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Nota del dev: Fixes/Fix - Quitar recibidas caja. Contexto: ADR 018 (regla 50 reservada). Rama `fix/145-quitar-recibidas-caja` sobre 1817a80, sin commit.

## Verificacion de criterios
| Criterio | Test asociado | Resultado |
| --- | --- | --- |
| Quitar sobre una orden no recibida funciona como hoy | SQL 049 K2a (ASIGNADA), K2b (E. CLIENTE); K5a (recepcion vieja de otra asignacion no bloquea) | OK |
| Quitar sobre una RECIBIDA se rechaza en el servidor y no cambia nada | SQL 049 K3a-d, K4a (recepcion ligada), K8a (prioridad); QA extra Q1 (RECIBIDA solo en factura), Q2 (espacios), Q3 (reintento); C# Quitar145 1-4 | OK |
| La pantalla no ofrece Quitar para RECIBIDAS | JS Q1, Q2, Q5 (aviso local antes de llamar al servidor), Q3 (rechazo del servidor con titulo "No se puede quitar") | OK (ver observacion 1) |
| Tests actualizados, todos en verde | C# 2697/0; JS 1036/0; SQL 048 60/60; SQL 049 15/15; QA extra 3/3 | OK |
| Novedades y README | Notas_Version 2.21.1 (Interno, Corregido, "Donde:"), Tutor NOVEDADES Interno `2026-12-v2211`, README (registro, 2697 pruebas, tabla de funciones) | OK |

## Ejecucion
- MSBuild Debug: sin errores. DbMigrator `validate`: OK (hueco 046/047 admitido). C# compilado con el mismo csc y lista de archivos del CI (54): `RESULTADOS QA: 2697 APROBADOS, 0 FALLIDOS`. `node --test` con las carpetas del CI: 1036 pasan, 0 fallan.
- Base limpia LocalDB `qa145` (desechable, ya eliminada): `DbMigrator up` desde cero NO es posible, la 001 exige las tablas base (`dbo.FACTURA_DELIVERY` no existe). Procedimiento equivalente: volcados `mssql_database/Tables`, `Views` y `Store Procedure` (dev 07/12, sin DeleteAllProcedures) y luego `up` de las 47 migraciones reales (001 a 049, sin baseline ni marcar nada): EXITO, 47 aplicadas.
- Casos 048: 60 de 60 en verde (con la 049 ya aplicada). Casos 049: 15 de 15. Confirmado: los 24 fallos del dev venian de la base con la 045 marcada sin ejecutar; en base limpia pasan todos.
- Ciclo `down --steps 1` (funcion queda sin regla 50), `up` y `status`: correctos.
- Test nuevo de QA: `mssql_database/tests/049_quitar_recibidas_caja_qa.sql` (3 casos, 3 en verde).

## Revision
- 049 vs 048: diff de la funcion = solo `UNION ALL` + rama 50 (reemplaza el comentario "#145"); el cuerpo del down es identico a la 048 (diff vacio). El up solo declara `fn_Factura_Bloqueos_Asignacion`. Compuertas 51250/51251.
- UI: `Home_A_F_D_Asignacion.js` consulta `AlmacenReglas.avisoQuitarRecibida` antes del ajax (cargado en Home_Administrador.cshtml); el servidor decide igual. `Almacen_Devoluciones_Reglas.js`: titulo "No se puede quitar" y texto identico al de la 049 (test Q4).
- `notas-version.test.js`: Interno >= Delivery (por numero) en lugar de igualdad es razonable y necesario: la novedad es solo Interno; sigue verificando que difiere de Cliente. No fija version.
- Workflow `backend-iis-deploy.yml`: solo suma `Quitar145Tests.cs` a la compilacion (sin el, la nueva suite no corria en el CI); `ConteoCiegoTests.cs` solo invoca `EjecutarPruebasQuitar145()`.
- `VERSION` (2.20.6) y `AppVersion` sin tocar; ningun test fija 2.21.1.

## Bugs
Ninguno bloqueante.
1. Baja/observacion: no hay boton "Quitar" por fila; el criterio 3 se cumple con aviso local (basado en la tabla cargada, puede estar desfasada, pero el servidor rechaza igual). No requiere cambio.
2. Baja/proceso: la 001 no corre sobre una base vacia; la verificacion "desde cero" depende de los volcados `Tables/`. Documentar en el README de migraciones si se quiere reproducibilidad.
3. Baja: la clave `NOVEDADES.Interno` solo es respaldo (el aviso usa `notas-<version>` cuando hay nota); inocuo.

## Veredicto
**APROBADO**
