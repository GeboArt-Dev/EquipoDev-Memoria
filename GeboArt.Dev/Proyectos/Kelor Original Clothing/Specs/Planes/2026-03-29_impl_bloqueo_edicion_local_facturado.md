---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# PLAN - Bloqueo edicion de pedidos locales facturados

## Objetivo
Permitir edicion local solo cuando el pedido NO este facturado en almacen.

## Alcance
- Backend obligatorio (fuente de verdad):
  - `CD_Pedidos.PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`
  - `CD_Pedidos.PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`
  - `CD_Pedidos.PEDIDOS_PEDIDO_MODIFICAR_LOCAL_WEB`
- Frontend: aprovechar mensajes actuales, sin fallback de reglas en cliente.

## Estrategia
1. Crear helper privado en `CD_Pedidos` para validar facturacion usando SP real `PEDIDOS_FACTURADO_WEB`.
2. Antes de entrar a modo edicion o guardar cambios, validar:
   - si facturado => cortar ejecucion y devolver mensaje funcional.
3. Mantener mensaje uniforme:
   - "Este pedido ya fue facturado en almacen y no puede ser editado."
4. Verificar compilacion del proyecto de datos y negocio.
5. Dejar cambios listos para commit/PR.

## Criterios de aceptacion
- Si pedido facturado: `resultado/response` negativo y mensaje funcional.
- Si pedido no facturado: flujo existente sigue normal.
- No se agregan fallbacks de columnas.
