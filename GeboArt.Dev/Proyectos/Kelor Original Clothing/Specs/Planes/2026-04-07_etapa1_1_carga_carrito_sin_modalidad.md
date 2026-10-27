---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Etapa 1.1 - Permitir carga por codigo de carrito sin modalidad previa

Fecha: 2026-04-07
Problema reportado:
- En Pedido Registros, al intentar cargar `CT2607685`, aparece: "Debes seleccionar una modalidad antes de agregar productos.".
- Esto bloquea el flujo esperado donde la modalidad se deriva desde el carrito/WhatsApp.

## Objetivo
- Permitir procesar carga por codigo de carrito (CT...) sin requerir modalidad previa manual.

## Cambios previstos
1) `pedido-registros.catalogo.js`
- Ajustar el handler de `#btnProcesar_Catalogo` para:
  - leer primero `codigoCarrito`.
  - si hay codigo, saltar validacion de modalidad y continuar flujo de borrador/carga.
  - mantener validacion de modalidad para acciones de agregar productos sin codigo.

2) `pedido-registros.init.js`
- Ajustar `ActualizarBloqueoAccionesAgregar`:
  - no bloquear accion de cargar carrito cuando existe valor en codigo carrito.
  - mantener bloqueo actual para agregar productos cuando falten prerequisitos.

## Validacion
- Verificacion estatica del flujo Enter/click desde `txtCodigo_Catalogo` y `txtCodigo_Catalogo_Header`.
- Build rapido backend si es viable en entorno.
