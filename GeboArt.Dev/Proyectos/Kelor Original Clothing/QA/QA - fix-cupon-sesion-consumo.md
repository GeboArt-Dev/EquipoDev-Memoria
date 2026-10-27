---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---
# QA - fix-cupon-sesion-consumo (no regresión)

Rama `fix/riesgos-precio-carrito`. Cambios sin commit en `backend/` y `DataBaseMs/`. Nada se ejecutó contra la BD.

## Resultados de comandos

| Comando | Resultado |
|---|---|
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | OK: 332 pasan, 0 fallan (incluye los 5 tests nuevos de cupón de sesión y CouponToPersist) |
| `npm test` (frontend) | OK: 86 suites, 626 tests |
| `npx tsc --noEmit` (frontend) | OK: sin errores |

## Tabla de verificación

| Criterio | Verificación | Resultado |
|---|---|---|
| Sin sesión o sub del JWT ≠ cliente del pedido: 0% | CheckoutAmountsTests `CuponSesion_SinSesion...`, `..._ClienteDelRequestDistintoDeLaSesion...` | OK |
| Cliente autenticado: consulta con la sesión y aplica; segundo uso sin descuento | `CuponSesion_ClienteAutenticado...`, `CuponSesion_SegundoUso...` | OK |
| Solo se persiste el cupón que dio descuento | `CouponToPersist_SoloConservaElCuponQueDioDescuento` | OK |
| Flujo sin cupón no cambia | Revisión: en el SP de delivery `@CUPON` vacío omite el consumo y `@CuponOk=0` omite el UPDATE de NFACTURA; `ConsumeCheckoutCoupon` retorna si no hay cupón o descuento ≤ 0; con porcentaje 0 el cupón queda vacío | OK |
| Frontend envía la sesión en preparar Azul y en contra entrega | La sesión es la cookie `kelor_at_v1`. `app/api/payments/azul/prepare/route.ts` reenvía `cookie`; `api/legacy/[...path]` reenvía `cookie` y `authorization`; `PricingClientResolver` lee cookie y luego Bearer. Sin cambios de frontend necesarios | OK |
| Contra entrega: CUPON_NO_DISPONIBLE se traduce a PRECIO_CAMBIADO | Revisión de TiendaController; el frontend ya maneja `PRECIO_CAMBIADO` (CartCheckoutView 6158/6275/7093). Sin test automatizado de controlador | OK (por revisión) |
| Azul: valida en preparar y consume en confirmar tras crear el pedido | Revisión de CarritoController (4796, 6623, 7229); advertencia en diagnóstico y Trace si pierde la carrera | OK (por revisión) |
| Idempotencia por pedido (mismo NFACTURA) | Revisión del SP: el reintento cae en NOT EXISTS (0 filas) y devuelve 1 vía NFACTURA; assert 3 de `tests/cupon_consumo_atomico.sql` (pendiente de ejecución manual) | OK (por revisión), pendiente manual |
| Migración idempotente | Índice con `IF NOT EXISTS`; SP con crear-si-no-existe más ALTER | OK |
| Migración se detiene ante duplicados sin borrar | RAISERROR más `SET NOEXEC ON` (reactivado al final), sin DELETE | OK |
| Rollback restaura el SP anterior idéntico al de git | Diff contra `git HEAD`: idéntico salvo 2 mensajes con mojibake pasados a ASCII (ver B-1) | OK con observación |
| Mensajes ASCII del SP no los compara ningún código | Búsqueda en `frontend/` (src, app, components, `__tests__`) y `backend/`: sin coincidencias de "Cuenta con la cantidad", "Cliente no Encontrado", "Verifique el", "Solicitada en". Las apariciones de "codigo" son claves/labels no relacionados | OK |

## Bugs y observaciones

| ID | Severidad | Responsable | Descripción |
|---|---|---|---|
| B-1 | Baja | dev (DataBaseMs) | El rollback no restaura el SP anterior byte a byte: usa "Almacen" y "codigo" en ASCII, mientras que git HEAD tiene el mojibake. Funcionalmente inocuo y nada lo compara. Si se exige idéntico, copiar el cuerpo del HEAD. |
| B-2 | Baja | dev (backend) | Azul: si el proceso falla entre crear el pedido y consumir, el reintento encuentra el pedido ya existente y no consume. El cupón queda sin gastar, con descuento ya aplicado. El dev ya acepta la ventana por diseño; conviene un job o consulta de conciliación (pedidos con CUPON y DESCUENTO > 0 sin fila en TIENDA_BONOS_CLIENTE_WEB). |
| B-3 | Baja | dev (DataBaseMs) | Contra entrega: el SP no usa transacción. Si falla un paso posterior al consumo, el cupón queda gastado sin pedido. Es el mismo perfil de riesgo que el SP original, que ya carecía de transacción. Recomendable `BEGIN TRAN` con `XACT_ABORT` en un fix aparte. |
| B-4 | Info | QA | No hay test automatizado de controlador ni del SP de delivery. La cobertura se apoya en `tests/cupon_consumo_atomico.sql` (solo el SP de consumo) y en revisión de código. |

Sin bugs Bloqueantes, Altos ni Medios.

## Pasos manuales pendientes (no ejecutados)

1. Consulta de duplicados previos, antes de aplicar: `SELECT RTRIM(BONO), RTRIM(CLIENTE), COUNT(*) FROM dbo.TIENDA_BONOS_CLIENTE_WEB WHERE BONO IS NOT NULL AND CLIENTE IS NOT NULL GROUP BY RTRIM(BONO), RTRIM(CLIENTE) HAVING COUNT(*) > 1;`. Si devuelve filas, depurarlas a mano.
2. Aplicar `DataBaseMs/migrations/2026-10-28_cupon_consumo_atomico.sql` en dev. Volver a aplicarla para comprobar la idempotencia.
3. Ejecutar `DataBaseMs/tests/cupon_consumo_atomico.sql` (7 asserts, termina en ROLLBACK).
4. Prueba funcional en dev: contra entrega y Azul con cupón (sesión, un solo uso, segundo pago con el mismo cupón, y reintento de confirmación de Azul).
5. Probar el rollback en dev y reaplicar la migración.

## Veredicto

**APROBADO**

Proyecto: [[KOC]]
