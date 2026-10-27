---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Validaciones globales de cliente

Fecha: 2026-04-01
Ruta proyecto: `D:\GeboArt.Dev\kelororiginalclothing.com`

## 1) EXPLORE
- Revisar formularios donde se registra/edita cliente en Admin.
- Confirmar ubicaciones:
  - `backend/CapaPresentacionAdmin/Views/Pedidos/Pedido_Registros.cshtml`
  - `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-registros.clientes.js`
  - `backend/CapaPresentacionAdmin/Views/Clientes/Clientes.cshtml`

## 2) PLAN
- Agregar indicador visual de obligatoriedad en labels requeridos.
- Exigir formato valido para `CORREO` en guardado.
- Restringir entrada:
  - `CONTACTO`: solo letras.
  - `RNC/Cedula`: solo numeros.
- Aplicar reglas en Pedidos (modal nuevo cliente y modal 5000) y en modulo Clientes (registro/edicion).

## 3) IMPLEMENT
- `Pedido_Registros.cshtml`:
  - Clase visual `is-required` para campos obligatorios.
  - Marcado de campos obligatorios en ambos modales de cliente.
  - `inputmode="numeric"` para `RNC/Cedula`.
- `pedido-registros.clientes.js`:
  - Helpers de validacion/sanitizacion: correo, contacto, rnc/cedula.
  - Validacion de formato de correo al guardar.
  - Restricciones en tiempo real para contacto y rnc/cedula.
  - Normalizacion de payload antes de enviar.
- `Clientes.cshtml`:
  - Indicadores visuales de obligatoriedad.
  - Restricciones en tiempo real (contacto/rnc).
  - Validacion de formato correo en cliente y en cambio de clave.
  - Payload saneado para contacto/rnc/correo.

## 4) COMMIT + PR
- Pendiente de ejecutar al finalizar validacion funcional en entorno.
