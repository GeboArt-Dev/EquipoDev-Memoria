---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Workplan: UX funcional Pedido_Registros (prerequisitos + estado paneles)

## Objetivo
Aplicar mejoras funcionales UI/UX solicitadas por Product Owner:
1. Bloqueo preventivo de acciones de agregado.
2. Estado textual por panel (Pendiente/Completo).
3. Banner contextual en catalogo cuando falten prerequisitos.

## Alcance
- CapaPresentacionAdmin / Pedido_Registros.
- Sin cambios de DB ni SP.

## Implementacion
1. Estado centralizado de prerequisitos en `pedido-registros.init.js`:
- Modalidad valida.
- Cliente o carrito cargado para permitir agregar.
- Exposicion de helper global para refresco de bloqueos.

2. Bloqueo preventivo visual y funcional:
- Cargar carrito por codigo bloqueado cuando falta modalidad.
- Botones agregar producto/combo y `+` del carrito bloqueados cuando faltan prerequisitos.
- Mensaje contextual en tooltip/title del boton bloqueado.

3. Estados textuales en paneles:
- Carrito: `Pendiente/Completo`.
- Cliente: `Pendiente/Completo`.
- Modalidad: `Pendiente/Completo`.

4. Banner contextual en catalogo:
- Se muestra cuando faltan prerequisitos para agregar.
- Se oculta automaticamente al cumplirlos.

## Validacion esperada
- Usuario sin modalidad: no puede agregar, ve estado pendiente y banner.
- Usuario con modalidad pero sin cliente/carrito: no puede agregar, ve banner.
- Usuario con cliente/carrito + modalidad: acciones de agregar habilitadas, banner oculto.
