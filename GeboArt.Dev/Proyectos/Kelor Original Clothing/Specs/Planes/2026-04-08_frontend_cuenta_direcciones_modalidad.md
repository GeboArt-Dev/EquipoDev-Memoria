---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

## OBJETIVO
Habilitar en `/cuenta` la gestion de direcciones guardadas por modalidad de facturacion, sin modificar la logica OTP actual del formulario de datos de envio.

## EXPLORE
1. Revisar `frontend/components/account/AccountProfileView.tsx` para identificar:
- Flujo OTP de edicion.
- Punto de inyeccion para modulo de direcciones guardadas sin afectar guardado actual.
2. Revisar `frontend/components/cart/CartCheckoutView.tsx` para heredar reglas por modalidad:
- `ENVIOS`: provincia + terminal requeridos.
- `DELIVERY`: zona + destino + direccion requeridos.
3. Revisar endpoints backend en `ClienteController`:
- `CLIENTE_DIRECCIONES_TIENDA_CONSULTA_WEB`
- `CLIENTE_DIRECCION_GUARDAR_MODIFICAR`
- `CLIENTE_DIRECCIONES_TIENDA_ELIMINAR_WEB`
- `CLIENTE_DIRECCIONES_TIENDA_ACTIVAR_DESACTIVAR_WEB`

## PLAN
1. Extender `types` frontend con entidad `ClienteDireccionTienda`.
2. Registrar endpoints faltantes en `src/services/endpoints.ts`.
3. Exponer metodos en `clienteApi`:
- Consultar direcciones.
- Guardar/modificar direccion.
- Eliminar direccion.
- Marcar direccion predeterminada.
4. Implementar en `/cuenta`:
- Tarjeta “Direcciones guardadas”.
- Modal de agregar/editar direccion.
- Campos dinamicos por modalidad (ENVIOS/DELIVERY).
- Carga de catalogos dependientes (provincia->terminal, zona->destino).
- Mensajeria de exito/error.
5. Validar calidad:
- Lint del frontend.

## IMPLEMENTACION (REALIZADO)
1. `frontend/src/types/catalogo.ts`
- Se agrego `ClienteDireccionTienda`.
2. `frontend/src/services/endpoints.ts`
- Se agregaron rutas de direcciones cliente.
3. `frontend/src/services/api.ts`
- Se agregaron wrappers en `clienteApi` para CRUD/logica de direccion predeterminada.
4. `frontend/components/account/AccountProfileView.tsx`
- Se mantuvo intacto el flujo OTP existente.
- Se agrego modulo de direcciones guardadas con:
  - Lista.
  - Agregar/editar.
  - Eliminar.
  - Marcar predeterminada.
  - Validaciones por modalidad alineadas con checkout/backend.

## VERIFICACION
1. `npm run lint` en `frontend`: OK.

