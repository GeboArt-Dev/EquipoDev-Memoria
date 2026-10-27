---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan: Pedido_Registros - modalidad obligatoria + reorden visual paneles

## Contexto
Problema reportado:
1. Aun se pueden agregar items sin modalidad seleccionada.
2. Se requiere cambiar orden visual del bloque superior a:
   - Codigo de carrito
   - Informacion del cliente
   - Modalidad (fuera del card de carrito)

## Metodologia
1. EXPLORE
- Revisar flujos de agregado en catalogo y carrito.
- Revisar layout de paneles (`_PedidoRegistrosHeader`, `_PedidoRegistrosCartPanel`, `_PedidoRegistrosModePanel`).

2. PLAN
- Centralizar validacion de modalidad en helper reutilizable.
- Aplicar validacion en:
  - Carga de carrito por codigo.
  - Agregar producto catalogo.
  - Agregar combo.
  - Incremento de cantidad desde productos agregados (btn-sumar).
- Reordenar paneles para separar modalidad del card de carrito.

3. IMPLEMENT
- `pedido-registros.catalogo.js`: agregar helper de modalidad valida y usarlo en todos los puntos de agregado.
- `pedido-registros.carrito.js`: bloquear sumar cantidad sin modalidad valida.
- `_PedidoRegistrosCartPanel.cshtml`: remover slot interno de modalidad.
- `_PedidoRegistrosHeader.cshtml`: agregar columna propia para modalidad en el header.
- `Pedido_Registros.cshtml`: ajustar CSS del nuevo bloque de modalidad independiente.

4. COMMIT + PR
- Commit de archivos de scripts y vistas afectados.
- Push de rama y PR con resumen funcional + visual.

## Criterios de aceptacion
- Sin modalidad valida no se agrega ningun item (ni catalogo, ni combo, ni suma desde productos agregados, ni carga de carrito al pedido).
- Modalidad se visualiza fuera del card de codigo de carrito.
- Orden visual del header: carrito -> cliente -> modalidad.
