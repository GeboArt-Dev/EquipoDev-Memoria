---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Mis Pedidos - Endpoint Dedicado

Fecha: 2026-04-08
Proyecto: `frontend` + `backend`

## EXPLORE

- El flujo actual de "Mis pedidos" dependia de endpoints legacy no especializados.
- El frontend intentaba resolver conteo e imagen desde detalle, generando complejidad y riesgo de `Items: 0`.
- La consulta vieja estaba acoplada a estructuras historicas y no entregaba un contrato estable para tarjetas de resumen.

## PLAN

1. Crear consulta dedicada en backend para resumen de "Mis pedidos".
2. Exponer endpoint exclusivo para frontend con contrato estable.
3. Conectar el frontend a ese endpoint y simplificar UI:
   - `Articulos` por conteo de lineas.
   - Una sola imagen portada (primer producto).
4. Mantener detalle del pedido separado y cargado solo al expandir.

## IMPLEMENT

### Backend

- Nueva entidad: `Tienda_Mis_Pedido_Resumen`.
- Nueva consulta en `CD_Pedidos`:
  - `TIENDA_MIS_PEDIDOS_RESUMEN_WEB(string CLIENTE_ID)`.
  - Fuente: `PEDIDOS_WEB` + `PEDIDOS_ESTADO_WEB`.
  - Derivados:
    - `ARTICULOS` por `COUNT(*)` en `PEDIDOS_CARRITO`.
    - `IMAGEN_PORTADA` por `TOP 1 RUTA_IMAGEN` en `PEDIDOS_CARRITO`.
- Nueva fachada en negocio:
  - `CN_Pedidos.TIENDA_MIS_PEDIDOS_RESUMEN_WEB`.
- Nuevo endpoint:
  - `Tienda/TIENDA_MIS_PEDIDOS_RESUMEN_WEB`.
  - Entrega `IMAGEN_PORTADA` con prefijo de servidor.
- Se preserva detalle por `TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB` y se mantiene fallback a `PEDIDOS_CARRITO_CONSULTA_WEB` para no romper "Ver detalle".

### Frontend

- Nuevo endpoint en cliente API:
  - `endpoints.tienda.misPedidosResumen`.
  - `tiendaApi.fetchMisPedidosResumen`.
- Nuevo tipo:
  - `TiendaMisPedidoResumen`.
- `AccountOrdersView` simplificado:
  - Usa `fetchMisPedidosResumen`.
  - Muestra `Articulos` desde `ARTICULOS`.
  - Muestra solo `IMAGEN_PORTADA`.
  - El detalle se consulta solo al abrir el pedido.
  - Se elimino la precarga masiva de detalles.

## VALIDACION

- Frontend:
  - `npm run lint` OK
  - `npm run build` OK
- Backend (librerias):
  - `dotnet build CapaNegocio/CapaNegocio.csproj -c Release` OK

## RESULTADO ESPERADO

- "Mis pedidos" se alimenta de un contrato backend especifico y estable.
- Cada tarjeta muestra:
  - Numero de articulos correcto.
  - Imagen portada del primer producto.
- Menos complejidad en frontend y menor riesgo de regresiones.
