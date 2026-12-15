---
tags: [SLS, review]
issue: 202
fecha: 2026-12-14
veredicto: CAMBIOS REQUERIDOS
---
# Review - Devolución, reasignación y almacén (#202) — ronda 1
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR 018 · QA - Devolucion reasignacion almacen

## Verificación hecha
- MSBuild Debug OK; DbMigrator validate OK (048 con checksum); C# 2647/0; JS 1020/0.
- Cuerpos redefinidos comparados con su última definición (041, 043, 019, 001, volcado): cambio mínimo y sin pérdidas.
- 045 de development (#212) no redefine ningún objeto de la 048.
- Seguridad de lo nuevo correcta: 403 con EsAdministrador() en Almacen_Devoluciones y portal (Q7); antiforgery + AJAX en POST nuevos; fotos con lista blanca, 12 MB, WebP sin EXIF, nombre Guid; Dapper parametrizado; candado, @@ROWCOUNT y TRY/CATCH correctos; up y down repetibles.

## Hallazgos
- **[Bloqueante]** 048 up.sql:1151-1199 (y down.sql:765-840): la reescritura de sp_SLS_Factura_Delivery_Asignacion_Entregar (fuera del ADR) pone E. CLIENTE / E. TERMINAL sin mirar el estado actual; una orden RECIBIDA o E. TERMINAL volvería a E. CLIENTE y saldría de liquidación y pago al mensajero. Exigir ASIGNADA dentro de la transacción tras el candado (DEV_ESTADO_CAMBIO) y en los UPDATE. Mismo cambio en el down.
- **[Mayor]** Factura_EntregarController.cs:18-29: sin control de permisos (EsInterno), sin antiforgery, y nombre de archivo con NFACTURA (path traversal). Previo al cambio pero la 048 vuelve operativo el SP.
- **[Mayor]** Rama por detrás de origin/development (v2.20.6): conflictos en Notas_Version.js, Tutor.js:8 y README.md. Integrar development, conservar ambas entradas de novedades, clave 2026-12-v2210.
- **[Mayor]** Almacen_Devoluciones.js:142 y :167: columna comercio sin escapar (XSS almacenado); usar $.fn.dataTable.render.text().
- [Menor] CD_Devolucion_Almacen.cs:122: ES_API sin filtrar TIPO_FACTURA = 2.
- [Menor] Almacen_DevolucionesController.cs:83 y :125: int devolucionId sin valor → 500; usar int? y VALIDACION.
- [Menor] MensajeroController.cs:281: Devolucion_Revisar sin [ValidarAntiForgeryAjax] ni IsAjaxRequest.
- [Menor] 048 up.sql:314: recibir en almacén borra DELIVERY_ASIGNACION dejando CAJA_TRANSFERENCIA P/C huérfana (igual que Quitar).
- [Menor] Web.config:42: maxRequestLength por defecto (4 MB) frente a 3 fotos de 12 MB.
- [Menor] Restos "046" en CapaEntidad/Devolucion_Almacen.cs:6 y WhatsAppBot_EstadoFactura.cs:13.
- [Menor] Huecos 046/047 reservados para otras sesiones: fusionar en orden 045→048.

## Desviaciones declaradas
Aceptables todas salvo la reescritura del SP de Entregar (Bloqueante).

## Veredicto: CAMBIOS REQUERIDOS (1 Bloqueante, 3 Mayores, 7 Menores)

# Ronda 2 — APROBADO (listo para merge)
- 0 Bloqueantes, 0 Mayores, 1 Menor (README v2.20.6 «sobre la 2.20.5» perdido al resolver conflicto; corregido por el orquestador).
- Verificado en código: SP Entregar exige ASIGNADA (up 1189-1213, down 796-820; H13a/H13b); Factura_EntregarController con EsInterno, antiforgery, AJAX, Guid y RutaEvidenciaValida; render.text() en comercio; ES_API tipo 2; int? devolucionId; antiforgery en Devolucion_Revisar; rechazo con CAJA_TRANSFERENCIA P/C (H13c/H13d); <location> solo para Almacen_Devoluciones/Recibir.
- Pruebas: build OK, DbMigrator validate OK, C# 2693/0, JS 1030/0. Integración con v2.20.6 sin pérdidas.
- Fusión en orden de migraciones 045 → 046 → 047 → 048.
