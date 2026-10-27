---
tags: [kelor, decision]
tipo: decision
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Decisión: regla de precios por cliente

- **Fecha**: 2026-10-22 (definida por el dueño)
- **Relacionado**: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 012 - carrito-compartido-flag-volumen-y-token]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 013 - precio-nivel-cliente-carrito]]

Cada cliente del backend tiene asignado un nivel de precio: PRECIO1, PRECIO2, PRECIO3 o PRECIO4. **PRECIO1 es el precio público**, el que ven todos, incluidos los invitados y los clientes sin nivel.

El precio que muestra el frontend (tarjetas y carrito) solo cambia en dos casos:
1. Hay una regla de volumen activa y se cumple su condición. Las dos reglas, "por grupos" y "por línea", se activan con toggles excluyentes en *admin → E-commerce → Configuración* (`CART_GROUP_PRICING_ENABLED` y `CART_BULK_PRICING_ENABLED`).
2. Hay una sesión iniciada (JWT) y ese cliente tiene asignado en el backend un nivel distinto de PRECIO1. Sin sesión, el precio es PRECIO1.

Si una oferta coincide con el precio del cliente, decide `OFFER_PRICE_POLICY`: MIN (por defecto), MAX u OFERTA.

**Por qué:** el 2026-10-22 la BD dev tenía una versión antigua de `dbo.PRODUCTO_PRECIO_CLIENTE_TIENDA` que daba PRECIO4 a los carritos de invitado (los códigos `CT…` no están en CLIENTE). Se corrigió con la migración `2026-10-25_precio_cliente_tienda_invitado_precio1.sql`. Puede que producción todavía tenga la versión antigua.

**Cómo aplicarla:**
- Cualquier precio distinto de PRECIO1 sin una de esas dos causas es un bug.
- Al tocar los precios del carrito, comparar la función desplegada con `DataBaseMs/functions/`, porque la copia desplegada puede estar desactualizada.

Proyecto: [[KOC]]
