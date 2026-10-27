---
tipo: arquitectura
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, arquitectura]
adaptado: 2026-10-26
---

# Plan de ejecucion - idempotencia de pedidos web

Fecha: 2026-04-18
Objetivo: evitar duplicidad de pedidos `Pxxxxx` cuando un mismo flujo de checkout se procesa mas de una vez.

## EXPLORE
- Se revisaron puntos de insercion de pedidos administrativos:
  - `PEDIDOS_PEDIDO_INSERTAR_LOCAL_WEB`
  - `PEDIDOS_PEDIDO_INSERTAR_RECOGIDA_WEB`
  - `PEDIDOS_PEDIDO_INSERTAR_ENVIO_WEB`
  - `PEDIDOS_PEDIDO_INSERTAR_DELIVERY_WEB`
- Se confirmo que las modalidades de frontend convergen en estos inserts para asignar numero `Pxxxxx`.
- Se detecto que el control anti-duplicado estaba fragmentado en capas altas (vinculos/flujo), pero no en la capa comun de insercion.

## PLAN
1. Implementar idempotencia en la capa comun (`CD_Pedidos`) antes de ejecutar cada SP de insercion.
2. Si existe pedido equivalente del mismo checkout, reutilizar `CODIGO_ID` en vez de insertar otro.
3. Mantener cambios minimalistas: no tocar contratos de endpoint ni payloads del frontend.

## IMPLEMENT
- Se agrego helper `TryFindEquivalentPedidoWebId(...)` en `backend/CapaDatos/CD_Pedidos.cs`.
- El helper busca pedido ya registrado usando criterios de equivalencia:
  - `CLIENTE_ID`
  - `TIPO_PEDIDO`
  - `FECHA`
  - `HORA` exacta o diferencia <= 120 segundos
  - `TOTAL`
  - `COSTO`
  - `DIRECCION` (si aplica)
  - `TERMINAL` (si aplica)
  - `PROVINCIA_ID` (si aplica)
- Se integraron validaciones de reuso en los 4 inserts web (`LOCAL/RECOGIDA/ENVIO/DELIVERY`) antes de `ExecuteNonQuery`.
- Se agrego lock de concurrencia por checkout en `PEDIDOS_PEDIDO_BORRADOR_INICIAR_WEB(...)`:
  - `BuildPedidoBorradorInicioLockResource(...)`
  - `TryAcquirePedidoBorradorInicioLock(...)` (via `sp_getapplock`)
  - `ReleasePedidoBorradorInicioLock(...)`
- El lock evita que dos solicitudes simultaneas del mismo carrito/cliente entren a la seccion critica de inicio de borrador al mismo tiempo.
- Se agrego lock corto en cada insercion `PEDIDOS_PEDIDO_INSERTAR_*_WEB` para serializar la seccion `dedupe + insert` y evitar carrera de doble insercion cuando llegan requests en paralelo.

## Verificacion tecnica
- Compilacion puntual ejecutada: `dotnet build backend/CapaDatos/CapaDatos.csproj -c Release`.
- Resultado: compilacion exitosa (sin errores).

## Resultado esperado
- Si el backend recibe 2 o mas intentos equivalentes del mismo checkout, reutiliza el pedido ya creado.
- Se elimina la generacion de un segundo `Pxxxxx` para el mismo evento de compra.
- Si llegan solicitudes concurrentes al iniciar el borrador, una sola crea pedido; la otra queda bloqueada/reusa, evitando doble insercion.
