---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix Object reference al iniciar pedido DELIVERY_PAGADA

## EXPLORE
- Se reprodujo el error de UI en `Pedido_Registros` con modalidad `ENTREGA A DOMICILIO PAGADA`.
- Se identifico que el backend devolvia `Object reference not set to an instance of an object` al iniciar borrador.
- Se reviso `CD_Pedidos.PEDIDOS_PEDIDO_INSERTAR_DELIVERY_WEB` y metodos de insert relacionados.

## PLAN
1. Eliminar riesgo de `NullReferenceException` por `.TrimEnd()` sobre campos nulos en inserts de pedidos.
2. Normalizar `TIPO_PEDIDO` en backend para aceptar alias textuales de delivery pagada.
3. Compilar `CapaDatos` para validar cambios.
4. Commit + push en rama activa / PR #44.

## IMPLEMENT
- Se hicieron null-safe los inserts: `LOCAL`, `RECOGIDA`, `ENVIOS`, `DELIVERY` usando `NormalizeDbText(...)`.
- Se agrego normalizacion de alias en `NormalizeTipoPedidoForPersist`:
  - `DELIVERY PAGADA`
  - `ENTREGA A DOMICILIO PAGADA`
  - `ENTREGA ADOMICILIO PAGADA`
  - `ENTREGA A DOMICILIO`
  - `ENTREGA ADOMICILIO`
- Build `dotnet build CapaDatos/CapaDatos.csproj -c Release` exitoso.

## COMMIT + PR
- En ejecucion.
