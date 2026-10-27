---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan Detallado - Mejora UX responsive `/Pedidos/Pedido_Registros`

Fecha: 2026-03-28

## Objetivo
Implementar mejoras de flujo y usabilidad en mobile/tablet:
- prioridad al formulario de creacion,
- resumen colapsable con indicadores,
- acciones principales siempre accesibles,
- toolbar/catalogo mas compacto,
- cards de producto mas eficientes,
- jerarquia visual de acciones secundarias.

## Cambios
1. Reordenar layout en ancho compacto (`<=1399.98px`):
   - contenido principal primero, resumen despues.
2. Resumen colapsable:
   - boton toggle con badges de items y total.
   - cerrado por defecto en compacto, abierto en escritorio amplio.
3. Barra sticky de acciones (mobile/tablet):
   - botones `Completar`, `Guardar`, `Cancelar` con sincronizacion al estado real.
4. Catalogo compacto:
   - modos en fila horizontal con scroll.
   - buscador debajo.
5. Cards de producto:
   - 2 columnas estables en compacto.
   - imagen/texto/boton optimizados para densidad.
6. Acciones de por mayor como secundarias:
   - menor protagonismo visual.

## Archivos objetivo
- `CapaPresentacionAdmin/Views/Pedidos/Pedido_Registros.cshtml`
- `CapaPresentacionAdmin/Views/Pedidos/_PedidoRegistrosStatePanel.cshtml`
- `CapaPresentacionAdmin/Views/Pedidos/_PedidoRegistrosHeaderTop.cshtml`
- `CapaPresentacionAdmin/Views/Pedidos/_PedidoRegistrosScripts.cshtml`
- `CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.responsive.js` (nuevo)
