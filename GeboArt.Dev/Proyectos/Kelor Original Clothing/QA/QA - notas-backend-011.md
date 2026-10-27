---
tags: [kelor, qa]
origen: "docs/qa/notas-backend-011.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Notas de backend: ADR 011 (carrito WhatsApp)

## B-03: precio publico para invitados con `fetchDetalleProducto`

Respuesta: si, devuelve el precio publico cuando se llama con `CLIENTE_ID = "0"`.

Evidencia:
- `catalogoApi.fetchDetalleProducto` llama a `Productos/TIENDA_PRODUCTO_BUSCAR_WEB`, que ejecuta el procedimiento `TIENDA_PRODUCTO_BUSCAR_WEB`.
- El procedimiento calcula `PRECIO` con `dbo.CLIENTE_PRECIO_PRODUCTO(@CLIENTE_ID, P.CODIGO)`. Si el codigo no pertenece a ningun cliente (como `"0"`), la funcion usa nivel 1 y devuelve `PRECIO1`.
- La respuesta incluye ademas `PRECIO_OFERTA` (`dbo.Producto_Precio_Oferta`, 0 si no hay oferta).

Advertencias para el frontend:
- Con `""` en lugar de `"0"` el resultado es el mismo (no hay cliente), pero conviene enviar `"0"` como ya hace `repriceCartItemsWithCurrentPrices`.
- La respuesta de este endpoint no trae `PRECIO2`, `PRECIO3`, `PRECIO4` ni `PRECIO_FINAL`. `resolveProductCommercialPrice` cae en `PRECIO` y `PRECIO_OFERTA`.
- El precio que el servidor guarda en `TIENDA_CARRITO_WEB` lo calcula `dbo.PRODUCTO_PRECIO_CLIENTE_TIENDA` (oferta frente a nivel) y la regla de 3 o mas unidades (`PRECIO2` cuando `CANTIDAD > 2`, procedimiento `TIENDA_CARRITO_3_Y_5_OPERACION_WEB`). El precio mostrado en la edicion de un invitado puede diferir del guardado en estos dos casos. El valor guardado manda para el asesor.

## Decision de precio en `TIENDA_CARRITO_COMPARTIDO_REEMPLAZAR_WEB`

El campo `PRECIO` de la peticion se valida (> 0 y <= 1.000.000) pero **no se persiste**. El servidor calcula el precio con las mismas funciones que `TIENDA_CARRITO_INSERTAR_WEB`, para que un cliente no pueda fijar su propio precio. Tras el commit se aplica `TIENDA_CARRITO_3_Y_5_OPERACION_WEB` una vez por combinacion tipo/modelo.

## R-3: balanceador de asesores

Verificado en `CN_WhatsappBalancer.ResolverAsesorConHorario`:
- La asignacion solo se lee (afinidad por `CLIENTE_WHATSAPP_CONTACTO_BUSCAR_POR_CARRITO_WEB(codigo)` y metricas diarias de `APP_CLIENTE_WHATSAPP_CONTACTO`). No existe una tabla de asignacion aparte.
- Se persiste unicamente en `CLIENTE_WHATSAPP_CONTACTO_REGISTRAR_WEB` con el codigo de carrito final, que tras la separacion es el codigo nuevo. No hace falta re-registrar nada.
- Efecto menor: el balanceador se ejecuta con el codigo recibido (el de la cuenta). La afinidad "PREVIO_SESION" solo encontrara contactos antiguos registrados bajo el codigo de cuenta; los nuevos quedan bajo el codigo separado, asi que un segundo envio de la misma cuenta no hereda el asesor del primero (sale por referido o balanceo organico).

---
Proyecto: [[KOC]]
