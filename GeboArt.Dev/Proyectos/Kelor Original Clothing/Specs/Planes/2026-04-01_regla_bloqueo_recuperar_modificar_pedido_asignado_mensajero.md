---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Bloquear recuperar/modificar pedidos con NFACTURA asignada a mensajero

Fecha: 2026-04-01
Proyecto: backend

## Objetivo
Si un pedido tiene `NFACTURA` y ya fue asignado a mensajero, no debe poder:
1. Recuperarse desde Pedido_Registro.
2. Modificarse desde Pedido_Registro.

## EXPLORE
1. Revisar flujo recuperar: `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`.
2. Revisar flujo modificar: `PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`.
3. Verificar mecanismo de asignacion existente (`DELIVERY_ASIGNACION_FACTURA_BUSCAR_WEB`).

## PLAN
1. Agregar helper en `CD_Pedidos` para obtener `NFACTURA` por codigo de pedido.
2. Agregar helper para validar asignacion de mensajero por `NFACTURA` recorriendo deliveries y usando `DELIVERY_ASIGNACION_FACTURA_BUSCAR_WEB`.
3. Bloquear en backend:
   - `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`
   - `PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`
4. Mantener UI existente: mostrar mensaje devuelto por backend cuando se intente recuperar/modificar un pedido bloqueado.

## Validacion esperada
- Pedido con NFACTURA + asignacion a mensajero => backend responde bloqueo en recuperar/modificar.
- Pedido sin asignacion => mantiene flujo actual.
