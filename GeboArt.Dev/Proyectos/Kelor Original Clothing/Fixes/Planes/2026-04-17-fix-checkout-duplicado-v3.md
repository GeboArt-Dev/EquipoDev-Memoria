---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix checkout duplicado v3 (2026-04-17)

## Contexto
- Incidente: al crear pedido desde frontend se registran dos pedidos en backend con numeraciones distintas.
- Ramas activas: `fix/checkout-duplicado-v3` en `frontend` y `backend`.

## Hipotesis validadas en exploracion
1. Frontend tenia reintentos de `insertarOrdenDelivery` sobre candidatos de cliente, lo que podia disparar multiples inserts.
2. Backend tenia un segundo intento de `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` tras sincronizacion de carrito.
3. Sin serializacion, dos requests concurrentes del mismo checkout podian pasar el check de vinculo y crear duplicados.

## Estrategia minimalista
1. Mantener un solo intento de creacion por submit.
2. Mantener bloqueo de concurrencia en backend por carrito/cliente.
3. Eliminar piezas accesorias no esenciales para el objetivo (idempotencia por carrito).
4. No tocar flujos de naturaleza distinta (pago AZUL, pickup, envio) salvo impacto directo.

## Implementacion
1. Frontend
- Confirmar flujo single-flight y un solo llamado a `tiendaApi.insertarOrdenDelivery`.
- Eliminar campo opcional extra si no es necesario para la idempotencia final.

2. Backend
- Conservar lock de checkout delivery (sp_getapplock/sp_releaseapplock).
- Mantener check temprano de vinculo por carrito dentro del lock.
- Eliminar retry redundante de insercion.
- Simplificar variables/procesos residuales no usados.

3. Verificacion
- `npm run build` en frontend.
- `dotnet build backend/KelorMVC.sln -c Release` en backend.
- Revisar `git diff` final por alcance.

## Salida esperada
- Un pedido por checkout confirmado.
- Si llega un submit duplicado concurrente del mismo carrito: respuesta reutilizada sin crear segunda orden.
- Menos rutas de reintento y menor complejidad.

## Iteracion v4 (evidencia de duplicado persistente)
- Se elimino resync COD redundante en frontend previo al insert de orden (quitando patron data->vacio->data en TIENDA_CARRITO_CLIENTE_TIENDA).
- Se agrego guarda anti-duplicado en backend para reutilizar pedido admin existente por huella (cliente+fecha+hora+total+direccion) antes de insertar nuevo PEDIDOS_WEB.

