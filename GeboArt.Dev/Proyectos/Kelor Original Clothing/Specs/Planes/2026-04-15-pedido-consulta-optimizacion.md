---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de optimizacion - /Pedidos/Pedido_Consulta

Fecha: 2026-04-15
Responsable: Codex
Metodologia: EXPLORE -> PLAN -> IMPLEMENT -> COMMIT/PR

## Objetivo
Reducir complejidad, eliminar pasos redundantes y mejorar rendimiento percibido/real del modulo `Pedidos > Consulta` (V2) sin alterar reglas funcionales de negocio.

## Hallazgos de EXPLORE
1. En frontend V2, dos boards (`pendiente_envio_nacional` y `pendiente_entrega_domicilio`) consultan el mismo endpoint y mismos parametros (`ESTADO=2&TIPO=1`) en cada refresh, duplicando trafico y carga de backend.
2. `refreshAllBoards` re-renderiza tabla y status bar varias veces por ciclo (una por board), aumentando trabajo de DOM y DataTable.
3. El auto-refresh corre aunque la pestana no este visible.
4. En backend, `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB` repite llamadas por estado dentro del mismo request y crea servicios repetidos.
5. `NormalizePedidoMontos` puede disparar recalculo por detalle (`PEDIDOS_CARRITO_CONSULTA_WEB`) por cada fila con monto faltante, generando un patron N+1 oculto en vistas de lista.

## Plan de implementacion
1. Frontend: deduplicar fetch por clave `ESTADO|TIPO` dentro de cada ciclo de `refreshAllBoards`.
2. Frontend: renderizar una sola vez al concluir el lote de refresh.
3. Frontend: omitir refresh automatico cuando `document.hidden` sea `true`.
4. Backend: introducir cache por estado para `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB` y reutilizarlo en combinaciones multi-estado.
5. Backend: aplicar deduplicacion/ordenamiento consistente en respuesta del endpoint de consulta por estado/tipo.
6. Backend: separar normalizacion de montos para listas sin recalculo de detalle por fila; usarla en endpoints de consulta masiva.
7. Verificar compilacion de `backend`.

## Riesgos y mitigacion
1. Riesgo: cambiar orden/seleccion de filas en boards.
- Mitigacion: mantener mismos filtros funcionales y deduplicar por `CODIGO` conservando mayor `CODIGO_ID`.
2. Riesgo: algun flujo dependa de montos recalculados por detalle en listados.
- Mitigacion: conservar normalizacion completa para endpoints de detalle (`buscar/totales`) y usar modo rapido en tableros/listas.

## Criterio de aceptacion
1. Menos solicitudes de red por ciclo de refresh en V2.
2. Menos consultas duplicadas por estado en backend por request.
3. Sin errores de compilacion.
4. Comportamiento funcional de boards intacto (mismos permisos, filtros y acciones).
