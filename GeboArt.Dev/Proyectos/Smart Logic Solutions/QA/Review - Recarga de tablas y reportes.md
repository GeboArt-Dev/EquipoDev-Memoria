---
tags: [smart-logic-solutions, review]
---
# Review - Recarga de tablas y reportes (#213)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Rama: fix/213-reporte-estado-envios · Fecha: 2026-12-14

**Veredicto: APROBADO (listo para merge), condicionado a fusionar después del #212 (2.20.6).**

## Verificado
- `ajax.data` como función + `ajax.reload()` envía una sola copia de cada parámetro con valores actuales (DataTables 1.10.15, `jquery.dataTables.js:3878-3893`).
- Parámetros y método coinciden con los controladores: `Factura_Delivery_Consultar`/`Factura_Envios_Consultar` (GET), `_H_A` (GET, `EMPRESA_ID` extra ignorado), `Reporte_Empresa_Recaudos` (GET), `Reporte_Pago_Delivery` (GET), `Reporte_Historial_Delivery` (POST, cuerpo con filtros actuales). Sin anti-forgery antes ni después.
- Se conservan contadores, impresión, `LimpiarTotales`, ticket del historial, badges, `HA_Contar_Devoluciones` y `WAPanel.alCargarConsulta`.
- Re-inicialización de la vista parcial correcta (scripts en la vista padre).
- "Ubicación recibida" escapado; sin cambios en SQL ni C#.
- Novedad 2.20.7: 3 puntos ≤120 con "Dónde:"; Tutor v2207; README; tests sin versión fija.
- Pruebas: JS 985/985; C# 2631/0 (exe del árbol).

## Hallazgos (no bloquean)
1. Mayor si #212 no entra antes: la nota es 2.20.7; si esta rama se publicara primero sería 2.20.6.
2. Menor: `Home_Empresas.js:103-104` y `:776-777` usan `ajax.url().load()` sobre un `ajax` función: DataTables lo reemplaza por la URL (los valores llegan bien, comprobado en development), pero se pierde `SLS_ConsultaCompartida` desde la segunda consulta.
3. Menor: tests que cuentan apariciones exactas de `data: function ()` y `ajax.reload()` (frágiles).
4. Informativo (preexistente): HTML sin escapar en `Pago_Delivery.js:105-108, 136, 198` y `Empresa_Reporte_EstadoEnvios.js:155`.
