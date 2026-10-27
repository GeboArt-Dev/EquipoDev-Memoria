---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan - Alineacion visual de /pedidos (fila compacta)

Fecha: 2026-04-10
Ruta objetivo: frontend (/pedidos)
Componente objetivo: `frontend/components/account/AccountOrdersView.tsx`

## Objetivo
Alinear visualmente la fila compacta del listado de pedidos para que los bloques de codigo/fecha, estado, miniaturas, total y flecha mantengan una distribucion limpia y consistente en desktop, conservando comportamiento mobile.

## Alcance
- Ajustar clases de layout en el bloque de fila compacta (`visibleOrderModels.map`).
- Afinar alineacion horizontal/vertical por columna (sin cambiar datos ni logica).
- Mantener interacciones actuales (expandir/contraer, hover, estado activo).

## Fuera de alcance
- Cambios de negocio, filtros, endpoints o estructura de detalle expandido.
- Cambios de diseno global fuera de `/pedidos`.

## Estrategia minimalista
1. Cuestionar: resolver desalineacion sin reescribir componentes.
2. Eliminar: evitar wrappers o estilos redundantes.
3. Optimizar: ajustar solo grid/flex y self-alignment necesarios.
4. Acelerar: usar clases Tailwind existentes del proyecto.
5. Automatizar al final: validar con lint.

## Validacion
- `npm run lint` en `frontend`.
- Revision visual de clases para desktop/mobile.

## Entrega
- Commit unico en `frontend` con mensaje enfocado a alineacion visual de `/pedidos`.
