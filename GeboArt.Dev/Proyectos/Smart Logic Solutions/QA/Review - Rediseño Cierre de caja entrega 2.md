---
tags: [smart-logic-solutions, review]
---
# Review - Rediseño Cierre de caja entrega 2

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #136 · v2.19.0 · Rama `feat/136-entrega2-transferencias`

## Veredicto: APROBADO (0 Bloqueantes)

Pruebas re-ejecutadas por el reviewer: MSBuild OK; C# 2553/0; JS 862/862; `DbMigrator validate` OK.

Verificado: permisos (Confirmar/No_Recibida admin o asignar delivery en controlador y SQL; Anular solo admin; Informar solo el mensajero activo de la sesión); Dapper parametrizado; sin secretos; `esc()` en comprobante y motivos; webhook Meta sin tocar; concurrencia (51417, 51413, 51418, índice único, applock compartido); RN-16 (51416, 51419); migración 042 repetible, down restaura los 19 objetos, 041 intacta; registro csproj y workflow.

## Hallazgos

- **[Mayor] M1** Rama atrasada respecto de development (v2.18.2); 6 archivos en conflicto (`Notas_Version.js`, `Tutor.js`, `README.md`, `Mensajero.js`, `Mensajero.css`, `Tests/Notas/notas-version.test.js`). Sincronizar y repetir suites.
- **[Mayor] M2** Fuga parcial del conteo a ciegas: `Cierre_CajaVista.cs:628` envía `noRecibidas[].monto` y `Caja_Recepcion_Transferencias.js:104` muestra "deberá entregar X"; si la transferencia cubría la orden completa equivale al efectivo esperado (contradice ADR §7).
- **[Menor] m1** `042_transferencia_en_entrega.down.sql:3` dice "15 objetos"; son 19.
- **[Menor] m2** `Cierre_CajaController.cs:471` tras Anular notifica `NO_RECIBIDA` aunque la orden ya se recibió.
- **[Menor] m3** `Notas_Version.js:22` punto de informar transferencia también para Interno; debe ser solo `["Delivery"]`.
- **[Menor] m4** `MensajeroController.cs:92` POST sin anti-CSRF (mismo patrón que el resto del controlador).
