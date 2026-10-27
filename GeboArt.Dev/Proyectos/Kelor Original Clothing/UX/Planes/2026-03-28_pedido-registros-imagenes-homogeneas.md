---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Plan: Homogeneidad de imágenes en /Pedidos/Pedido_Registros

Fecha: 2026-03-28
Modulo: CapaPresentacionAdmin / Pedidos

## Objetivo
Lograr que todas las cards del catálogo muestren el bloque de imagen con el mismo tamaño visual (homogeneidad), manteniendo la imagen completa (sin recortes).

## Diagnóstico
- El render actual inyecta `--pedido-catalogo-img-h` por card desde JS (`imagenAltura`), por lo que pueden existir alturas distintas entre tarjetas.
- El estilo actual usa `object-fit: contain`, pero combinado con alturas por tarjeta e imágenes de distintas proporciones genera percepción inconsistente.

## Estrategia
1. Estandarizar el frame de imagen en CSS con una sola altura por breakpoint.
2. Eliminar la altura inline por tarjeta en JS para que todas usen el frame homogéneo.
3. Ajustar la imagen con `max-width/max-height` + `object-fit: contain` para que se vea completa dentro del frame fijo.

## Implementación
- Archivo JS: `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.catalogo.js`
  - Quitar `height` dinámico por tarjeta y el inline style `--pedido-catalogo-img-h`.
- Archivo CSS: `backend/CapaPresentacionAdmin/Views/Pedidos/Pedido_Registros.cshtml`
  - Definir alturas homogéneas por breakpoint para `.pedido-catalogo-media`.
  - Ajustar `.pedido-catalogo-img` para mantener imagen completa sin recorte y centrada.

## Validación
1. Abrir `/Pedidos/Pedido_Registros`.
2. Revisar catálogo con mezcla de imágenes verticales y horizontales.
3. Confirmar:
   - todas las cards tienen el mismo alto de bloque de imagen;
   - la imagen se visualiza completa;
   - no hay estiramientos ni recortes.
