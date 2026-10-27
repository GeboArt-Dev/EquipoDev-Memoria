---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - Mostrar BORRADOR en Pedidos del Vendedor

## Problema
En `/Pedidos/Pedido_Registros` > `Pedidos del Vendedor` no se listan pedidos con estado `8 (BORRADOR)`.

## Causa
El endpoint `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB` consultaba solo `PEDIDOS_PEDIDO_VENDEDOR_ESTADO_CONSULTA_WEB(vendedorId, 0)`.

## Implementacion
1. Consultar estado 0 (activos) y estado 8 (borrador).
2. Si estado 8 no devuelve filas, usar fallback controlado desde `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB(8)` filtrando por vendedor.
3. Concatenar ambos conjuntos y deduplicar por `CODIGO`.
4. Mantener filtros de fecha y vendedor.

## Resultado esperado
El listado del boton `btnLista_Pedido_Ver_Inline` muestra tambien pedidos en `BORRADOR`.
