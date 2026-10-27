---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Campos Frontend/Backend Fieles a BD (Sin Fallback)

Fecha: 2026-03-29

## Objetivo
Eliminar incongruencias de campos entre frontend/backend y la BD real, evitando fallback de columnas inexistentes o mapeos legacy ambiguos.

## Fuente de verdad usada en esta revision
- Snapshot columnas BD real: `backend/Database/_schema_columns_snapshot.tsv`
- Snapshot parametros SP: `backend/Database/_schema_sp_params_snapshot.tsv`
- Snapshot resultsets SP: `backend/Database/_schema_sp_resultset_snapshot.tsv`
- Definiciones SP foco (Pedidos/Usuario): `backend/Database/_schema_sp_definitions_focus.sql`
- SP vendedor/estado (Pedidos): `backend/Database/_schema_sp_pedidos_vendedor_estado.sql`

## Hallazgos clave
1. `USUARIO_BUSCAR_WEB` en BD usa un enfoque fallback (`@TMP + ISNULL(...,'1')`) que puede devolver permisos "true" por defecto aunque no correspondan.
2. `PedidosController.PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB` combina multiples consultas por estado como fallback por perdida de filas en joins internos.
3. `PEDIDOS_PEDIDO_VENDEDOR_ESTADO_CONSULTA_WEB` usa `INNER JOIN` con catalogos y puede ocultar pedidos validos cuando hay referencias historicas faltantes.
4. `CD_Tienda_Productos` usa deteccion dinamica de columnas y fallback de nombres (`CANTIDAD`/`CANTIDAD_DISPONIBLE`, `ACTIVO`/`VISIBLE_HOME_CANTIDAD`, `HasColumn`) en rutas donde el schema del SP ya es estable.
5. Existe codigo legacy de restricciones (`CD_Usuario_Restrinciones`) desacoplado de `USUARIO_RESTRINCIONES_WEB`; no aparece consumido por controladores activos, pero queda registrado para saneamiento posterior.

## Implementacion propuesta
1. Ajustar `PedidosController` para quitar fallback en consulta de pedidos por vendedor.
2. Crear script SQL para actualizar `PEDIDOS_PEDIDO_VENDEDOR_ESTADO_CONSULTA_WEB` con joins tolerantes sin cambiar contrato de columnas.
3. Crear script SQL para reescribir `USUARIO_BUSCAR_WEB` contra columnas reales y sin defaults permisivos.
4. Refactor de `CD_Tienda_Productos` para mapear solo columnas reales y eliminar fallback de deteccion dinamica.
5. Validar compilacion de backend (proyectos impactados).

## Criterios de aceptacion
- No se leen columnas alternativas inexistentes en los metodos ajustados.
- No se usan defaults permisivos de restricciones (`'1'`) en `USUARIO_BUSCAR_WEB`.
- `Pedidos` consulta por vendedor sin combinacion de fallback en controlador.
- El codigo compila en proyectos backend impactados.
