---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Ajuste de campos obligatorios en Cliente

Fecha: 2026-04-01

## EXPLORE
- Revisar formularios de registro/edicion de cliente en:
  - `Pedido_Registros.cshtml` (modales cliente normal y 5000)
  - `pedido-registros.clientes.js`
  - `Clientes.cshtml`

## PLAN
- Dejar obligatorios solo:
  - Codigo
  - Nombre
  - Celular
  - Precio
- Correo, Direccion, Contacto y RNC/Cedula quedan opcionales.
- Si Correo se completa, validar formato.
- Mantener restricciones:
  - Contacto: solo letras.
  - RNC/Cedula: solo numeros.

## IMPLEMENT
- Ajustar indicadores visuales (`is-required`) en vistas.
- Ajustar `required` HTML segun nueva regla.
- Actualizar validaciones JS de guardado en Pedidos y Clientes.

## COMMIT + PR
- Commit y push en rama activa.
- PR existente se actualiza con el nuevo commit.
