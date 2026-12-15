---
tags: [smart-logic-solutions, fix]
---
# Fix - Eliminar factura admin seguridad (issue #249)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Problema
`Home_AdministrativoController.Api_Factura_Eliminar_Admin` borraba facturas API sin validar personal interno, permiso ni antiforgery; cualquier usuario con sesion (incluida una empresa) podia llamarlo.

## Cambio
- Atributo `[ValidarAntiForgeryAjax]` (convencion del repo) junto a `[HttpPost]`.
- Guarda `EsInterno() && permisos.FACTURA_API_ELIMINAR` antes de llamar a negocio; es el mismo permiso que ya muestra el boton Eliminar en Inicio (`puedeEliminar_Factura_API`). Denegado: JSON `{ resultado:false, mensaje }`, la forma que ya usaba el endpoint.
- `Factura_API.js` envia el header `RequestVerificationToken` con `Global.tokenAntiforgery()` y atiende 401/403 con `Global.manejarError403`; la vista Home_Administrador ya renderiza `@Html.AntiForgeryToken()`.
- Prueba `Test_FacturaApiEliminarAdmin_Seguridad` (reflexion + inspeccion de fuente). C# 2876/0.
- Sin nota de version: el flujo legitimo no cambia. Sin migracion.
