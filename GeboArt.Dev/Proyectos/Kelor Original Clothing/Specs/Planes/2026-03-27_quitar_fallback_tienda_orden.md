---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Quitar Fallback de TIENDA_ORDEN_PEDIDO_CONSULTA_WEB

Fecha: 2026-03-27

## Objetivo
Eliminar el fallback legacy en `TiendaController.TIENDA_ORDEN_PEDIDO_CONSULTA_WEB` para consultar unicamente pedidos de `PEDIDOS_WEB` por `CLIENTE_ID`.

## Implementacion
1. Remover rama `else` que consulta `CN_Tienda_Orden().TIENDA_ORDEN_PEDIDO_CONSULTA_WEB(CLIENTE_ID)`.
2. Mantener el mapeo actual de `CN_Pedidos().PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB(CLIENTE_ID)` a `Tienda_Orden`.
3. No cambiar la URL del endpoint para evitar 404 en entornos ya publicados.

## Criterio de aceptacion
- Cuando no existan pedidos en `PEDIDOS_WEB`, el endpoint retorna `data: []`.
- No se consulta `TIENDA_ORDEN_PEDIDO_WEB` como fallback.
