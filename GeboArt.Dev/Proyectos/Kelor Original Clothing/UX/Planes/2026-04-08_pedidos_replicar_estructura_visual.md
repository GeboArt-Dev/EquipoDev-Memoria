---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan - Replicar estructura visual de /pedidos (Mis Pedidos)

Fecha: 2026-04-08
Ruta objetivo: frontend (/pedidos)
Referencia visual: tarjeta de pedido adjunta por el usuario

## Objetivo
Replicar la estructura visual principal de la tarjeta de "Mis Pedidos" en `frontend`, manteniendo la logica funcional actual (datos, estados, acciones, y responsive).

## Alcance
- Reestructurar layout de tarjeta de pedido para igualar patron:
  - Cabecera: icono + codigo + fecha + chip de articulos.
  - Tracking: timeline horizontal con 4 pasos.
  - Cuerpo: columna izquierda de items y columna derecha de resumen/logistica.
  - Footer: botones de accion tipo pill.
- Mantener compatibilidad mobile y desktop.

## Archivos candidatos
- `frontend/components/account/orders/OrderView.tsx`
- `frontend/components/account/orders/OrderStatusStepper.tsx`
- `frontend/components/account/orders/OrderItem.tsx`

## Estrategia minimalista
1. Eliminar elementos que no aportan al patron (ruido visual en tarjeta).
2. Reusar logica existente de datos (sin introducir nueva complejidad de negocio).
3. Optimizar solo estructura y estilos esenciales para el parecido visual.
4. Validar y solo despues automatizar/verificar (lint/build).

## Riesgos y mitigaciones
- Riesgo: desalineacion en mobile.
  - Mitigacion: clases responsivas y widths fluidas.
- Riesgo: overflow en listados de items.
  - Mitigacion: scroll horizontal controlado y cards consistentes.
- Riesgo: regresion visual en estados.
  - Mitigacion: mantener mapeo de estado existente y ajustar solo presentacion.

## Validacion
- `npm run lint`
- Verificar compilacion de frontend (`npm run build` si aplica)
- Revisar visualmente estructura resultante contra patron.

## Entrega
- Commit unico con enfoque de UI/estructura de `/pedidos`.
- PR con resumen: cambios, evidencia de validacion, y notas de compatibilidad.
