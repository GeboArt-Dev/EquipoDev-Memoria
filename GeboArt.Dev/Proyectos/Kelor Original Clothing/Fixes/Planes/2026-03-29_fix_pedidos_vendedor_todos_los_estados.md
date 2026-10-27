---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - Pedidos del Vendedor sin filtro de estado

## Objetivo
En `/Pedidos/Pedido_Registros` -> `Pedidos del Vendedor`, mostrar todos los pedidos del vendedor sin importar estatus.

## Implementacion
1. Agregar consulta en `CD_Pedidos` para traer pedidos por vendedor sin condicionar por `ESTADO_ID`.
2. Exponer metodo en `CN_Pedidos`.
3. Cambiar endpoint `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB` para usar esta consulta total.
4. Mantener filtros existentes de vendedor, rango de fecha, deduplicacion por codigo y orden.

## Resultado esperado
El listado incluye BORRADOR, INICIADO, PENDIENTE, FINALIZADO y cualquier otro estado existente para ese vendedor.
