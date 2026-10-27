---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan Detallado - Optimizar Responsive `/Pedidos/Pedido_Registros`

Fecha: 2026-03-28  
Ruta objetivo: `CapaPresentacionAdmin/Views/Pedidos/Pedido_Registros.cshtml`

## 1. Diagnostico actual (explorado)
- La vista principal usa `grid` de dos columnas (`pedido-modern-grid`) y un aside con ancho fijo (`pedido-modern-aside`), lo que puede forzar densidad/overflow en anchos intermedios.
- El toolbar del catalogo (`pedido-catalog-toolbar-row`) divide modos + busqueda, pero en moviles se vuelve muy alto por stacking sin optimizacion de espacios.
- Las tarjetas de producto mantienen alturas y paddings pensados para desktop, reduciendo legibilidad en pantallas estrechas.
- El bloque superior (acciones principales) ya colapsa, pero no ajusta completamente espaciados y tipografia en `<768px`.
- El panel lateral de resumen se vuelve estatico en mobile, pero conviene mejorar lectura y controles para uso con pulgar.

## 2. Objetivo UX responsive
- Evitar desbordes horizontales en 320px-991px.
- Mejorar legibilidad y tactilidad en mobile sin romper desktop.
- Reducir densidad vertical innecesaria en tablet/mobile.
- Mantener la misma logica funcional (sin alterar flujo de negocio ni JS).

## 3. Cambios propuestos
1. Ajustar contenedores globales de la vista en breakpoints:
   - Reducir `padding` de shells/cards en mobile.
   - Afinar ancho del aside en desktop intermedio.
2. Optimizar toolbar de catalogo:
   - Reordenar grid de modos/busqueda para 992-1199, 768-991 y <768.
   - Hacer botones y buscador mas compactos en mobile.
3. Mejorar tarjetas de productos:
   - Reducir altura de imagen y padding tipografico en mobile.
   - Pasar a 1 columna en xs muy estrecho para evitar tarjetas apretadas.
4. Ajustar acciones del encabezado:
   - Garantizar que botones principales/secundarios ocupen ancho completo y espaciado consistente en mobile.
5. Ajustar panel de resumen lateral:
   - Espaciado y metadatos mas compactos en mobile.
   - Mantener acciones visibles y faciles de tocar.

## 4. Riesgos y mitigacion
- Riesgo: regresion visual desktop.
  - Mitigacion: cambios encapsulados en media queries especificas.
- Riesgo: interferencia con estilos bootstrap preexistentes.
  - Mitigacion: usar selectores existentes de la vista `pedido-*` y no alterar clases genericas globales.
- Riesgo: cambio accidental de comportamiento funcional.
  - Mitigacion: no tocar JS de negocio ni IDs usados por eventos.

## 5. Validacion
- Revisar manualmente:
  - 360x800 (movil)
  - 768x1024 (tablet)
  - 1366x768 (desktop)
- Verificar:
  - No overflow horizontal.
  - Botones accesibles.
  - Catalogo legible y usable.
  - Panel resumen util y visible.

## 6. Entrega
- Implementacion en `Pedido_Registros.cshtml` (CSS responsive inline).
- Commit en rama actual.
- Push y actualizacion/creacion de PR segun estado de rama remota.
