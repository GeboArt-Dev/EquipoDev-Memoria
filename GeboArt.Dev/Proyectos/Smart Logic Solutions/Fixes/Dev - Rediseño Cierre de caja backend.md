---
tags: [Smart Logic Solutions, dev]
---

# Dev - Rediseño Cierre de caja, backend (entrega 1, issue #136, ADR 015)

Enlace: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama `feat/136-rediseno-cierre` (worktree SLS-wt-136b), sin commit ni push. Migración **041**.

## Qué se hizo
- Migración 041 up/down: tabla `CIERRE_CAJA_CONTEO_DESGLOSE` (versionada, 10 filas por versión, trigger 51188, CHECK de denominación y cantidad 0-99,999), tipo `TT_CAJA_DENOMINACION`, 4 SP nuevos y 9 redefinidos. No toca datos.
- Compuertas: up 51345 (faltan objetos de la 035 o `SLS_WA_PAGO_CONFIRMACION`); down 51349 (041 no aplicada) y 51347 (ya hay desgloses).
- Versión del desglose: 0 = primer conteo; n = `CAMBIO_ID` de la corrección. Corrección solo de transferencia copia el desglose anterior. Mismo total con otras denominaciones no crea corrección (P3).
- Confirmar y Corregir: efectivo = Σ desglose; la transferencia se lee del servidor dentro de la transacción y el candado; la enviada se ignora. Idempotencia: mismo efectivo y mismo desglose.
- Guardar y Rehacer: `@FISICO_TRANSFERENCIA` opcional e ignorado; `@DENOMINACIONES` opcional; efectivo distinto del vigente sin desglose da 51400. En Rehacer con cobro anulado la transferencia es la del servidor más el cambio de medio (ΔT), y se revalida tras el refresco (51133).
- Generar_Ciego: sexto conjunto `TRANSFERENCIAS_TOTAL`, `TRANSFERENCIAS_CANTIDAD`. Estado y Detalle: conjunto extra con el desglose.
- `sp_Cierre_Caja_Transferencias` (lista de ③, solo lectura) y `sp_Cierre_Caja_Transferencias_Verificar` (permiso, plazo, solo lectura, sin columnas prohibidas).
- Torre de control: `ENVIOS_HOY` y `MENSAJEROS_HOY` en NULL a ciegas.

## Errores
51400 `DESGLOSE_REQUERIDO`, 51401 `DESGLOSE_INVALIDO`, 51402 `DESGLOSE_NO_CUADRA`; el rango 51400-51449 sin nombre sale como `REGLA`. C# valida antes de llamar a SQL y SQL vuelve a validar.

## Contratos finales
- `Cierre_Caja_Generar`: `transferencias { total, cantidad, porEstado { confirmadas, anterioresAlCambio }, items[...], error }` en los tres estados; `conteo.primero/actual/correcciones[].antes|nuevo.desglose` (null antes de la 041); `desgloseDisponible` en la generación revelada.
- `Cierre_Caja_Conteo_Confirmar/Corregir { fecha, denominaciones:[{valor,cantidad}], efectivo? }`.
- `Cierre_Caja_Guardar/Rehacer`: `denominaciones` opcional.
- `Cierre_Caja_Detalle`: `conteo` con desglose, `desgloseDisponible`, `desgloseNoDisponible` («Desglose no disponible: cierre anterior al conteo por denominación»).
- `Cierre_Caja_Transferencias_Verificar { fecha }` según ADR 5.3 con `acciones` todas en false, `puedeConfirmar` y `puedeAnular` en false.

## Desviaciones respecto al ADR
1. SP auxiliares `sp_Cierre_Caja_Desglose_Validar_Interno` y `sp_Cierre_Caja_Desglose_Guardar_Interno` (no estaban en la lista de objetos).
2. Verificar: el `monto` de las transferencias POR_CONFIRMAR y el `total` de su grupo son null en la entrega 1 (el bot aún no registra el monto).
3. `sp_Cierre_Caja_Transferencias` devuelve además `TOTAL_SISTEMA`; el negocio compara lista, total del cierre y total del sistema y, si no cuadran, responde `LISTA_NO_DISPONIBLE`.
4. Compuerta extra 51349 en el down (041 no aplicada).
5. `transferencias.items` lleva además `asignacionId` y `comprobanteId`; la lista incluye las órdenes anteriores a la trazabilidad (origen L) con estado `ANTERIOR_AL_CAMBIO`.
6. Los scripts de integración conservan los nombres de base qa122/qa130/qa124/qa135.
7. `desgloseDisponible` en la raíz de la respuesta de Generar (además del desglose por versión); registrada también en el ADR §13.

## Pruebas
- C# unitarias: 2373 aprobadas, 0 fallidas (nuevas en `Tests/CierreCaja/RedisenoCierre041Tests.cs`; reescritas CU1-CU3 y los volcados de 031, 033, 034 y 035; CI registrado).
- Casos SQL nuevos `041_cierre_caja_rediseno_casos.sql`: 52 en verde. Casos 031 (107), 033 (68), 034 (84), 035 (71) en verde con envoltorios que arman el desglose.
- Integración C#: capas 035 y 041 53 OK; retiro 27 OK. QA SQL: 031 106, 033 62, 034 103, 035 17 sin fallos.
- Migración: up, up repetido, down (restauración textual), up de nuevo; down con datos se detiene en 51347.

## Pendiente de la entrega 2 (no incluido)
`CAJA_TRANSFERENCIA`, informar en la entrega, confirmar o marcar no recibida, recepción por orden y la migración 042.

## Correcciones tras revisión
- **Renumeración (bloqueante)**: la 040 ya está en producción (`040_sin_coordinar_vista`, #165, PR #179). La migración pasa a `041_cierre_caja_rediseno` (up/down), con compuertas, textos, comentarios, `041_cierre_caja_rediseno_casos.sql`, `RedisenoCierre041Tests.cs`, referencias `Tests/Referencias/*.pre041.sql` (su nombre es identificador en las pruebas), scripts `*_qa_integracion.ps1` y workflow. ADR 015: entrega 1 = 041, entrega 2 = 042.
- **DbMigrator con la 040 presente**: carpeta temporal fuera del repo con la `040_sin_coordinar_vista` de `origin/hotfix/165-vista-sin-coordinar`. validate OK (41 migraciones); baseline hasta la 040 (la base de pruebas no tiene los objetos de WhatsApp que exige su compuerta) y luego up, up repetido, down 1 paso, up: todo EXITO. La 041 no toca ningún objeto de la 040.
- **Poscondición 51345 (up)**: ya no exige la tabla vacía; comprueba que existen la tabla, el tipo y los 4 SP nuevos, así que el up se puede repetir con datos.
- **Down 51347**: se repite dentro de la misma transacción que el `DROP TABLE`, con `TABLOCKX, HOLDLOCK`, y revierte si hay filas.
- **`CN_Cierre_Caja.cs` (CargarTransferencias)**: fallo seguro por diseño. Si la lista falla o no cuadra con el total, responde `LISTA_NO_DISPONIBLE`, la pantalla bloquea el conteo y no se muestra una lista parcial; no se unifica con otros errores.
- **Desviación 7** (`desgloseDisponible` en la raíz) agregada arriba y al ADR.
- **Verificación**: MSBuild Debug sin errores; C# 2373 aprobadas, 0 fallidas; casos SQL 041 (52), 031 (107), 033 (68), 034 (84), 035 (71); QA SQL 031 106, 033 62, 034 103, 035 17; integración de capas 53 OK y retiro 27 OK.
- Pendiente de frontend: `Tests/CierreCaja/cierre-caja-contrato-real.test.js` (CT5, «anterior a la 040») nombra la 040 en un texto de prueba; no es mío.
