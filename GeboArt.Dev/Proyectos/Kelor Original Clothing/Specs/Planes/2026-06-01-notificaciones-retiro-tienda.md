---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Notificaciones RETIRO EN TIENDA (2026-06-01)

## Objetivo
Corregir que el cliente vea notificaciones y badge cuando su pedido pasa por estados de retiro en tienda (facturado/listo/retirado).

## Diagnostico confirmado
1. `AccountNotificationsView` filtra estados notificables con palabras clave que no incluyen `FACTUR` ni `RETIR`.
2. `AccountMenu` calcula el badge solo desde `review-invitations`, ignorando notificaciones de estado de pedido.

## Cambios
1. Frontend: ampliar deteccion de estados notificables para incluir `FACTUR` y `RETIR`.
2. Frontend: actualizar logica del badge para sumar:
   - pedidos en estados notificables
   - invitaciones de review pendientes (`ESTADO != REVIEWED`)
3. Mantener enfoque sin fallback adicional ni cambios backend.

## Validacion
1. Ejecutar lint/chequeo puntual de los archivos modificados.
2. Confirmar que no hay errores TS en los cambios.

## Archivos estimados
- `frontend/components/account/AccountNotificationsView.tsx`
- `frontend/components/AccountMenu.tsx`
- `frontend/README.TECNICO.md`
