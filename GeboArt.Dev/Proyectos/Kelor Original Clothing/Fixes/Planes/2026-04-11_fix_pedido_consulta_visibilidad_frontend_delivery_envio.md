---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-11 - Fix visibilidad pedidos frontend en Pedido_Consulta (entrega/envios)

## EXPLORE
- Se confirmo que `PedidosController.PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB(TIPO=1)` excluye filas con `NFACTURA` cuando son clasificadas como "recuperadas".
- La regla de recuperado aplicaba de forma amplia y podia capturar pedidos frontend legitimos (`NOTA` como `Pago web confirmado` o `Pago contra entrega`).
- El filtro de tipos de `TIPO=1` aceptaba solo `DELIVERY`/`ENVIOS`, dejando fuera variantes validas (`ENVIO`, `DELIVERY_PAGADA`).

## PLAN
1. Introducir helper de tipo envio/delivery reutilizable.
2. Introducir detector de origen frontend por `NOTA` para excluirlos de la reclasificacion a `AGREGAR`.
3. Ampliar filtro `TIPO=1` para admitir todas las variantes operativas de envio/delivery.
4. Validar sintaxis/consistencia y preparar commit.

## IMPLEMENT
- Archivo: `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
- Cambios:
  - Nuevo helper: `IsTipoPedidoEnvioODelivery(...)`.
  - Nuevo helper: `IsPedidoOrigenFrontend(...)`.
  - `IsPedidoEnvioRecuperadoPendienteParaAgregar(...)` ahora ignora pedidos frontend para no moverlos a `AGREGAR` por error.
  - `TIPO==1` usa `IsTipoPedidoEnvioODelivery(...)` para no perder `ENVIO` y `DELIVERY_PAGADA`.

## RESULTADO ESPERADO
- Pedidos frontend pendientes de `DELIVERY`/`ENVIO`/`DELIVERY_PAGADA` vuelven a reflejarse en la consulta correspondiente.
- La regla de recuperados sigue aplicando a casos reales no-frontend.
