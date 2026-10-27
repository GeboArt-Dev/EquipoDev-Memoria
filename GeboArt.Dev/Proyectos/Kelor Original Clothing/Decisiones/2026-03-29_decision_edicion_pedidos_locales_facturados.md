---
tipo: decision
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, decision]
adaptado: 2026-10-26
---

# Decision funcional: Edicion de pedidos locales

## Contexto
El PO solicita decidir si los vendedores pueden editar pedidos locales y, si se aprueba, bloquear la edicion cuando el pedido ya fue facturado en almacen mostrando un mensaje claro.

## Hallazgos (EXPLORE)
1. Existe un endpoint dedicado para validar facturacion por codigo: `PEDIDOS_FACTURADO_WEB`.
2. La edicion desde lista de vendedor usa estados (`ESTADO`, `ESTADO_ID`) y no depende de una regla fuerte de facturacion en backend.
3. La actualizacion de pedido (`PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`) no aplica un bloqueo explicito por facturado antes de ejecutar el SP.
4. Hay validaciones de UI para casos no editables, pero no son suficientes como control unico.

## Decision recomendada
SI permitir edicion de pedidos locales por vendedores, PERO solo mientras NO esten facturados en almacen.

## Regla funcional definitiva
Un pedido local es editable si y solo si:
- Pertenece al vendedor autorizado (o rol con permiso de edicion).
- No esta facturado en almacen.

Un pedido local NO es editable cuando:
- Ya fue facturado en almacen.

## UX esperada
1. Si el pedido esta facturado, deshabilitar boton de editar en listado (estado visual bloqueado).
2. Si intenta editar por ruta alterna o sesion vieja, backend responde denegado.
3. Mostrar mensaje consistente:
   - "Este pedido ya fue facturado en almacen y no puede ser editado."
4. Mantener tono de sistema: incluir sugerencia operativa opcional:
   - "Para cambios, gestiona una anulacion o ajuste con almacen."

## Regla tecnica (sin fallback)
Control obligatorio en backend (fuente de verdad):
1. Antes de cambiar estado a modo edicion (`PEDIDOS_PEDIDO_MODIFICAR_*`), verificar facturacion.
2. Antes de guardar cambios (`PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`), verificar facturacion.
3. Si esta facturado, retornar `resultado = false` y mensaje funcional.
4. Frontend solo refleja la respuesta del backend; no decide por si solo.

## Riesgos evitados con esta decision
- Inconsistencias entre pedido y factura.
- Reprocesos manuales en almacen.
- Ediciones concurrentes sobre pedidos cerrados.

## Criterio de aceptacion
- Dado un pedido local facturado, cuando un vendedor intenta editarlo, entonces el sistema bloquea la accion y muestra mensaje.
- Dado un pedido local no facturado, cuando el vendedor edita, entonces permite flujo normal.
- El bloqueo funciona aunque se invoque el endpoint directamente (sin depender del navegador).

## Recomendacion operativa
Implementar esta regla primero en backend y luego ajustar UI para reflejar bloqueo preventivo.
