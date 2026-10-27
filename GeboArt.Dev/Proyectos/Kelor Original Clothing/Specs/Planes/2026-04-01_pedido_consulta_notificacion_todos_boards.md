---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Pedido Consulta V2 notificacion en todos los boards

Fecha: 2026-04-01
Proyecto: backend

## Objetivo
Asegurar que la notificacion visual/sonora de nuevo pedido en `Pedidos/Pedido_Consulta` se dispare con pedidos nuevos de todos los boards/modalidades habilitados, no solo del grupo pendientes.

## EXPLORE
1. Revisar `pedido-consulta.v2.tables.js` funciones de snapshot/notificacion.
2. Verificar filtros actuales (`pendingBoardKeys`) y flujo de toast.

## PLAN
1. Reemplazar filtro de boards monitoreados para incluir todos los boards visibles habilitados (`allowedBoardKeysAll`, excluyendo internos).
2. Ajustar snapshot para guardar board y estado destino del pedido nuevo.
3. Actualizar toast y accion `Ver ahora` para abrir el estado/board real del nuevo pedido.
4. Mantener la misma logica de audio amigable.

## IMPLEMENT
- Archivo: `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.tables.js`

## Validacion esperada
1. Pedido nuevo en local/envio/delivery -> suena y notifica.
2. Pedido nuevo que entra a AGREGAR -> suena y notifica.
3. Pedido nuevo que entra a FINALIZADOS -> suena y notifica.
4. `Ver ahora` posiciona al board correcto.
