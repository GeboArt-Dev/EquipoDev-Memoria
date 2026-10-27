---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - /Pedidos/Pedido_Registros lista de pedidos del vendedor

## Problema
`Lista de Pedidos` sigue sin mostrar pedidos del vendedor.

## Causa
En esta rama, el endpoint `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB` solo consulta `ESTADO = 0`.

## Implementacion
1. CapaDatos: crear consulta por vendedor sin filtro de estado.
2. CapaNegocio: exponer metodo `PEDIDOS_PEDIDO_VENDEDOR_CONSULTA_TODOS_WEB`.
3. Controller: usar consulta total, manteniendo filtros de fecha, vendedor, deduplicacion por codigo y logging.
4. Compilar `CapaDatos` y `CapaNegocio`.
5. Commit + push + PR.
