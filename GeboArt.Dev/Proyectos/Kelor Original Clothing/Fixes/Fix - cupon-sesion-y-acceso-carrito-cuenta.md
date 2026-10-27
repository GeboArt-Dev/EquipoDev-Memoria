---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: cupón validado por sesión, acceso al carrito por cuenta (C-2) e inyección SQL

- **Fecha**: 2026-10-25
- **Tipo**: Remediación Rápida (Bugfix, seguridad) — versión 1.1.1
- **Estado**: Resuelto y Verificado (QA APROBADO; code-reviewer APROBADO en ronda 2)
- **Rama**: `fix/riesgos-seguridad-registro` (backend, frontend, DataBaseMs)
- **PR**: backend #228, frontend #228, DataBaseMs #13 (fusionado en `master`); hotfix SQL backend #227 (fusionado en `development`)

## 1. Diagnóstico y Causa Raíz (RCA)
- **Cupón**: se validaba con el `CLIENTE_ID` del request y no se consumía en Azul; en contra entrega se marcaba con `IF NOT EXISTS` sin transacción ni índice (reutilizable y con carrera).
- **C-2**: los endpoints públicos de carrito y pago actuaban sobre el `CLIENTE_ID` del request sin verificar la sesión; `SyncCheckoutCartToCliente` podía copiar o vaciar el carrito de otra cuenta; acciones legacy creaban/borraban pedidos sin pago ni sesión.
- **Bypass hallado en revisión**: un `CARRITO_CODIGO = "CT" + <código de cuenta>` pasaba el guard como invitado y la búsqueda lo expandía a los dígitos de la cuenta (y un fallback CT→sufijo numérico en `TIENDA_CARRITO_CLIENTE_TIENDA`).
- **Inyección SQL** (preexistente): `TIENDA_CARRITO_COUNT_TIENDA_WEB` y `PEDIDOS_CARRITO_COUNT_WEB` concatenaban la entrada.

## 2. Parche Aplicado
- `CheckoutAmounts.ResolveSessionCouponPercent` / `CouponToPersist`: cupón solo con la sesión de la cuenta; SP `TIENDA_BONOS_CLIENTE_CONSUMIR_WEB` + índice único filtrado (consumo atómico, idempotente por pedido); contra entrega consume antes de crear el pedido; Azul consume al confirmar.
- `CartAccountGuard` (+ `PricingClientResolver`): una cuenta exige su propia sesión; invitado solo con `^CT\d{4,}$`; nunca se expande un CT a dígitos; guard re-evaluado sobre el carrito resuelto antes de sincronizar y cobrar. Aplicado a 9 endpoints de carrito, Azul preparar, contra entrega, pedido temporal y eliminar-todo. `RECOGIDA_LOCAL`, `ENVIO` y `ORDEN_PEDIDO_ELIMINAR` → `[NonAction]` (solo los usaba la tienda MVC en desuso).
- Conteos de carrito y pedido parametrizados (`StoredProcedure` + `VarChar(20)`). Adelantado como hotfix aparte (2026-10-25): rama `hotfix/sql-injection-contador-carrito` desde `development` (la rama que se despliega; `master` está parada desde 2026-05-12), PR backend #227, test `CarritoConteoSqlContractTests`.
- Frontend: `callWithSessionRetry` (renueva una vez, reintenta, aviso HU-05 con enfriamiento de 15 s; si el código era de otra cuenta, resincroniza con el de la sesión); el checkout abre el login ante `SESION_REQUERIDA` sin cobrar ni borrar el carrito remoto.
- Migraciones: `2026-10-28_cupon_consumo_atomico` (+ rollback) y `SET ANSI_NULLS/QUOTED_IDENTIFIER ON` en 2026-10-20…28.

## 3. Test de Regresión Obligatorio
- MSTest: `CheckoutAmountsTests` (cupón por sesión), `CartAccountGuardTests` (cuenta/invitado, bypass `CT`+cuenta, `[NonAction]`, contrato sin concatenación SQL).
- Jest: `cart-store-session-pricing.test.ts`, `CartCheckoutPriceGuard.test.tsx` (B-7).
- SQL (manual, con ROLLBACK): `DataBaseMs/tests/cupon_consumo_atomico.sql`.

## 4. Verificación de No-Regresión
- **Suite**: `dotnet test` 346/346; `npm test` 634/634; `tsc` sin errores.
- **Revisión de Seguridad**: sin hallazgos Bloqueantes (ronda 2). Informes: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cupon-sesion-consumo]], [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-c2-acceso-carrito-cuenta]].
- **Decisiones del dueño**: un cliente existente que paga sin login debe iniciar sesión; la tienda MVC está en desuso.

Proyecto: [[KOC]]
