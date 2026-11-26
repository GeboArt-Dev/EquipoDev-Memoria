---
tags: [AgendySuite, fix]
---
# Fix - IDOR en ActualizarFactura (2026-11-26)

Proyecto: [[Proyectos/AgendySuite/Inicio]]

## Problema
`ActualizarFactura` (PUT /api/facturas/{id}) usaba `req.EmpresaID` del body (`empresa_id`), permitiendo leer/modificar borradores de otra empresa.

## Correccion
- Nuevo helper `aplicarEmpresaAutenticada` (factura_handler.go): sobrescribe `req.EmpresaID` con la empresa del JWT via `resolveEmpresaID` (comprobacion segura del tipo); sin empresa en contexto responde 401.
- Aplicado justo tras el Decode en `ActualizarFactura` y en `EmitirFactura` (antes hacia un type assertion sin comprobar que podia provocar panic).
- El frontend sigue enviando `empresa_id`; ahora se ignora.

## Tests
`factura_empresa_jwt_test.go`: el body con empresa 2 y JWT empresa 1 resulta en empresa 1; sin contexto falla; `ActualizarFactura` sin empresa responde 401 antes de tocar la BD.

## Revision del mismo patron
- Cotizaciones y solicitudes de cotizacion: la empresa se asigna desde el contexto (correcto).
- Contabilidad (cobros, anticipos): rechazan si body != JWT (correcto).
- Pendiente de revisar (no tocado): `decodeGoogleOAuthState` en config_handler.go usa `empresa_id` del parametro `state` (sin firma visible); verificar que el callback valide el state contra la sesion.
