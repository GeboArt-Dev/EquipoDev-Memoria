---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan: Modalidad obligatoria al agregar productos en Pedido_Registros

## Contexto
En `/Pedidos/Pedido_Registros`, actualmente se puede agregar un item sin modalidad seleccionada en ciertos flujos.

Regla requerida:
1. Debe existir Cliente o Carrito cargado.
2. Debe existir Modalidad seleccionada.

## Metodologia
1. EXPLORE
- Revisar los puntos de entrada que agregan productos al carrito.
- Confirmar validaciones actuales (cliente/carrito y modalidad).

2. PLAN
- Centralizar validacion de modalidad en helper reutilizable existente.
- Aplicar validacion previa en todos los flujos de agregado:
  - Agregar producto normal.
  - Agregar combo.
  - Procesar carga por codigo de carrito (cuando agrega productos al pedido).

3. IMPLEMENT
- Ajustar `pedido-registros.catalogo.js` para exigir modalidad antes de cualquier agregado.
- Mantener mensajes de error consistentes y foco al selector de modalidad.
- No introducir fallbacks de campos inexistentes; usar solo controles reales ya presentes en vista.

4. COMMIT + PR
- Validar diff final.
- Commit en rama actual.
- Push y abrir PR con descripcion del bug, causa y solucion.

## Criterios de aceptacion
- Sin modalidad seleccionada, no se puede agregar producto ni combo.
- Sin modalidad seleccionada, no se procesa carga de carrito al pedido.
- Con modalidad seleccionada, el flujo actual sigue funcionando.
- Mensaje de error claro: "Debes seleccionar una modalidad antes de agregar productos."
