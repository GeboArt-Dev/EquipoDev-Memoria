---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Issue 110 - Frontend checkout delivery sin opcion contra entrega

## Contexto
- Repo: `frontend`
- Branch de trabajo: `fix/issue-110-pago-contra-entrega-domicilio`
- Issue: https://github.com/Kelor-Original-Clothing/frontend/issues/110
- Problema reportado:
  - En checkout web, modalidad `Entrega a domicilio`, al completar orden no aparece opcion de `pago contra entrega`.
- Esperado:
  - Mostrar y permitir seleccionar:
    - `Pago contra entrega`
    - `Pago con tarjeta de credito`

## EXPLORE (sin cambios)
Hallazgos:
1. `components/cart/CartCheckoutView.tsx` no tiene selector de metodo de pago.
2. El flujo de confirmacion actual siempre ejecuta `paymentsApi.prepararPagoAzul(...)` (pasarela AZUL), incluyendo `DELIVERY`.
3. En legacy, `DELIVERY` tenia flujo directo para contra entrega en:
   - `Tienda/TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB`
   - Payload historico: `CLIENTE_ID, DIRECCION, FECHA, HORA, SUBTOTAL, COSTO_ENVIO, DESCUENTO, TOTAL, CUPON` (+ `TIPO/CORREO` para notificacion en controlador).

## PLAN (minimalista)
1. Agregar selector de metodo de pago solo cuando modalidad web sea `DELIVERY`:
   - Opcion 1: `Pago contra entrega`
   - Opcion 2: `Tarjeta de credito`
2. Mantener flujo actual de tarjeta sin cambios estructurales:
   - Si seleccion = tarjeta, continuar con `paymentsApi.prepararPagoAzul`.
3. Implementar flujo minimo para contra entrega:
   - Crear endpoint en `src/services/endpoints.ts` para `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB`.
   - Crear metodo API en `src/services/api.ts` para registrar orden delivery contra entrega (payload legacy).
   - En checkout, si seleccion = contra entrega:
     - registrar orden via endpoint legacy;
     - limpiar carrito/cupon y mostrar feedback de exito;
     - mantener comportamiento defensivo de errores.
4. Ajustar textos ES/EN para:
   - etiqueta de metodo de pago,
   - ayudas de cada metodo,
   - mensajes de estado/exito/error de contra entrega.
5. Verificacion:
   - `npm run lint` sobre frontend.
   - revision manual rapida de diff para confirmar cambio minimo y sin tocar otras areas.

## IMPLEMENT
Completado:
1. `components/cart/CartCheckoutView.tsx`
   - selector de metodo de pago visible en `DELIVERY`:
     - `Pago contra entrega`
     - `Tarjeta de credito`
   - rama de ejecucion:
     - `Tarjeta`: conserva flujo AZUL actual.
     - `Contra entrega`: registra orden por endpoint legacy de delivery.
   - textos ES/EN y estados UI agregados para ambos metodos.
2. `src/services/endpoints.ts`
   - nuevo endpoint: `tienda.ordenInsertarDelivery`.
3. `src/services/api.ts`
   - nuevo metodo: `tiendaApi.insertarOrdenDelivery(...)`.
4. Validaciones ejecutadas:
   - `npx eslint components/cart/CartCheckoutView.tsx src/services/api.ts src/services/endpoints.ts`
   - `npm run build`

## COMMIT + PR
Completado:
- Commit:
  - `ceb69a4`
  - `fix(checkout): habilitar pago contra entrega en delivery`
- Branch:
  - `fix/issue-110-pago-contra-entrega-domicilio`
- PR:
  - https://github.com/Kelor-Original-Clothing/frontend/pull/112
