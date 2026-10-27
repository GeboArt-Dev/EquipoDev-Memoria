---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan: Destino/Terminal vacíos en etiqueta grande (Pedido_Consulta)

## Contexto validado
- La etiqueta grande V3 (`pedido-consulta.v3.print.js`) muestra `Destino` y `Terminal` para `ENVIO NACIONAL` usando `detail.PROVINCIA` y `detail.TERMINAL`.
- En pedidos convertidos desde carrito web por backend, esos campos pueden llegar vacíos en `PEDIDOS_PEDIDO_BUSCAR_WEB`, aunque `DIRECCION` sí trae texto util del destino.

## Objetivo
- Asegurar que en `ENVIO NACIONAL` la etiqueta grande y la factura tengan `Destino/Terminal` derivados de datos disponibles sin alterar el flujo de creacion del pedido.

## Cambios propuestos (minimos)
1. En `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v3.print.js`:
- Agregar helper para derivar `provincia` y `terminal` desde `DIRECCION` cuando no vengan en columnas propias.
- Soportar formatos:
  - Segmentado: `Provincia:... | Punto de entrega:...`.
  - CSV legado/carrito: `PROVINCIA, TERMINAL, ...`.
- Integrar ese fallback en `buildPreviewContext` para poblar `detail.PROVINCIA` y `detail.TERMINAL` solo si vienen vacios.

2. Mantener comportamiento actual para pedidos que ya traen `PROVINCIA/TERMINAL` completos.

## Validacion
- Revisar estaticamente que:
  - `renderEtiquetaHeader` reciba `detail.PROVINCIA` y `detail.TERMINAL` no vacios en caso fallback.
  - `renderFacturaHeader` use los mismos campos derivados.
- Confirmar que no se tocan controladores, SP ni flujos de insercion.

## Riesgo
- Bajo: cambio solo en capa de presentacion para vista previa/impresion.
