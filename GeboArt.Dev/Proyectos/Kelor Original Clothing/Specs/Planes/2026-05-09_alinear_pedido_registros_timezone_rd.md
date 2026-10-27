---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Alinear Pedido_Registros a fecha/hora RD

## Objetivo
Alinear `/Pedidos/Pedido_Registros` con la misma semantica de fecha/hora de `/Pedidos/Pedido_Consulta`: persistencia UTC, visualizacion y filtro por fecha local RD.

## Alcance minimo
1. Ajustar filtro de fecha en `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB` para evaluar rango usando fecha local RD derivada de `FECHA`+`HORA` UTC.
2. Ajustar mapping de lista para que la columna `FECHA` (y `HORA` si aplica) se entregue convertida a RD antes de responder JSON.
3. No tocar SPs ni estructura de base de datos.

## Validacion
1. Verificar compilacion logica del controlador.
2. Verificar que un pedido con UTC madrugada y fecha local dia anterior caiga en el dia local correcto en `Pedido_Registros`.
3. Confirmar que `Pedido_Consulta` no se altera.

## Riesgos
- Diferencia de timezone del host mitigada por `AdminDateTimeHelper` (usa `America/Santo_Domingo`/fallback controlado).

## Artefactos
- `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
- `backend/README.TECNICO.md`
