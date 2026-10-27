---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Bloqueo carrito APRO procesado segun sesion (2026-04-08)

## EXPLORE
- Ruta objetivo confirmada: `/[locale]/carrito?APRO=CT...`.
- Componente que controla el estado: `frontend/components/cart/CartCheckoutView.tsx`.
- Ya existe validacion backend `carritoApi.fetchSharedStatus(...)` contra `Carrito/TIENDA_CARRITO_COMPARTIDO_ESTADO_WEB`.
- Regla actual detectada:
  - Si `disponible === false` y existe `codigoPedido`, el carrito queda bloqueado en UI (`sharedCartUnavailable`).
- Gap detectado:
  - El mensaje de bloqueo es unico y no distingue usuario autenticado vs no autenticado.

## PLAN
1. Mantener la validacion funcional actual (sin tocar backend ni contrato de API).
2. Convertir el contenido de bloqueo en mensajes dinamicos segun sesion:
- Caso sin sesion:
  - Titulo: `SU CARRITO YA FUE PROCESADO.`
  - Cuerpo: `Por favor verifique el estado de su orden con su agente de ventas en WhatsApp, o inicie sesion para dar seguimiento facilmente desde la seccion "Mis pedidos".`
- Caso con sesion:
  - Titulo: `TU CARRITO YA FUE PROCESADO.`
  - Cuerpo: `Puedes dar seguimiento directamente desde la seccion "Mis pedidos".`
3. Ajustar CTA del bloque para reducir complejidad:
- Sin sesion: mostrar `Iniciar sesion` hacia login con `next` a pedidos.
- Con sesion: mostrar `Ver mis pedidos`.
4. Verificar build/lint puntual de frontend para prevenir regresiones de tipado.

## IMPLEMENT
- Archivo a editar:
  - `frontend/components/cart/CartCheckoutView.tsx`
- Cambios acotados:
  - Agregar labels dinamicos para bloqueo por sesion.
  - Mantener intacto el mecanismo de bloqueo por `fetchSharedStatus`.

## COMMIT + PR
- Preparar commit atomico solo con el cambio de carrito APRO procesado.
- Excluir `.workplans` y cualquier carpeta fuera de scope.
- Crear PR con evidencia de casos:
  - APRO procesado + sesion iniciada.
  - APRO procesado + sin sesion.
