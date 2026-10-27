---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-31 - Lista de Pedidos: sin NFACTURA debe verse como PENDIENTE

## Contexto
Para mantener coherencia con `Pedido Consulta`, los pedidos recuperados sin `NFACTURA` no deben permanecer como `AGREGAR` en `Pedido_Registros > Lista de Pedidos`.

## Regla
- Si el pedido pertenece a tipos permitidos de flujo recuperar/agregar (no `LOCAL`).
- Y no tiene `NFACTURA`.
- Y viene con estado `AGREGAR`/`FINALIZADO` (o `ESTADO_ID` 4/5).
=> En lista de pedidos mostrarlo como `PENDIENTE` (`ESTADO_ID = 7`).

## Implementacion
- Ajuste en `PedidosController` sobre `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB`.
