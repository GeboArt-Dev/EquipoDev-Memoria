---
tags: [smart-logic-solutions, fix]
---
# Fix - Reporte estado envios fechas (issue #213, v2.20.7)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] - Rama: fix/213-reporte-estado-envios (sobre v2.20.5)

## Causa
- `Cargar_Tabla_E_E_L_Consulta` y `Cargar_Tabla_E_E_N_Consulta` creaban el DataTable con `ajax.data` como objeto fijo y, al recargar, hacian `ajax.url(url + '?' + $.param(params)).load()`. DataTables vuelve a anadir el `data` original a la URL: FECHAI y demas parametros duplicados, 500 en el servidor (Factura_Delivery_Consultar, comprobado en development).
- Estado heredado `Ubicación Recibida` (migracion 006, previa a la 015) sin nombre en la tabla unica: se mostraba crudo. No se toca la base.
- Etiqueta "En Camino" en `_ReporteEstadoEnvios.cshtml` incoherente con "En camino" de la tabla.

## Correccion
- `ajax.data` es una funcion que lee los inputs actuales (fechas, cboEmpresa) y el estado guardado en `estadoId_E_E_L` / `estadoId_E_E_N`; la recarga es solo `ajax.reload()`. Los botones "Consultar" son el unico punto que recarga; los chips de estado son solo contadores. Si la vista parcial se recarga, el DOM nuevo crea otro DataTable, sin handlers duplicados.
- `Home_Empresas_Estados.js`: DELIVERY acepta `UBICACIÓN RECIBIDA` y `UBICACION RECIBIDA` -> "Ubicación recibida".
- Etiqueta cambiada a "En camino".
- Novedad 2.20.6 (Cliente e Interno) y claves `2026-12-v2206` en Tutor.js.

## Pruebas
Nueva `Tests/Empresas/reporte-estado-envios-recarga.test.js` (6): ajax.data funcion, sin ajax.url ni $.param, simulacion vm de recarga con una sola copia de cada parametro (local y nacional), nombre heredado y etiqueta.
- Tambien Empresa_Reporte_Recaudos.js (Consultar_Recaudos): mismo patron, misma correccion.
- Ampliacion: Pago_Delivery.js (resumen e historial POST con datos viejos), Home_A_F_D_Consulta.js y Home_A_F_E_Consulta.js: ajax.data con variables de modulo + ajax.reload(). Test nuevo recarga-tablas-sin-duplicar-parametros (4). Pendiente aparte: Home_Empresas.js (l.104, 777) conserva el patron ajax.url con $.param.
