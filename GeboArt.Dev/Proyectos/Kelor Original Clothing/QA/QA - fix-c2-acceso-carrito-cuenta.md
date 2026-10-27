---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---
# QA - fix-c2-acceso-carrito-cuenta (no regresión)

Rama `fix/riesgos-precio-carrito`, cambios sin commit en `backend/`, `frontend/` y `DataBaseMs/`. Incluye los ajustes del cupón pedidos por el reviewer (A) y el fix C-2 (B). Nada se ejecutó contra la BD ni se modificó código de producción. Base: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cupon-sesion-consumo]] y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]].

## Resultados de comandos

| Comando | Resultado |
|---|---|
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | OK: 342 pasan, 0 fallan (332 previos + 10 de `CartAccountGuardTests`) |
| `npm test` (frontend) | OK: 86 suites, 631 tests (626 previos + 5 nuevos) |
| `npx tsc --noEmit` (frontend) | OK: sin errores |
| `npx eslint` sobre `cart-store.ts`, `CartCheckoutView.tsx` y los 2 tests tocados | OK: exit 0, sin avisos |

## A) Ajustes del cupón

| Criterio | Verificación | Resultado |
|---|---|---|
| `SET ANSI_NULLS ON` / `QUOTED_IDENTIFIER ON` en migraciones 2026-10-20..28 que crean índices o SP, y en sus rollbacks | Revisión por archivo: presentes en 20, 22 (3 archivos), 23, 26, 28 y en los rollbacks 22, 23, 26, 28. Sin cambios en 24 y 27 (solo UPDATE). Ver B-6 para 25 | OK (con observación B-6) |
| Vigencia en `TIENDA_BONOS_CLIENTE_CONSUMIR_WEB` con la misma fecha que BUSCAR | `@Hoy = COALESCE(TRY_CONVERT(DATE, NULLIF(TRIM(@FECHA)), 103), CAST(GETDATE() AS DATE))`: usa `@FECHA` dd/MM/yyyy y `GETDATE()` solo si viene vacía o inválida. Misma comparación `BETWEEN` con `CONVERT(..., 103)` | OK (por revisión) |
| `tests/cupon_consumo_atomico.sql` sin XACT_ABORT | `grep`: solo aparece en el comentario que explica su ausencia; el error 2627 de la aserción 6 queda capturado por TRY/CATCH | OK |
| Aserción 7 de `CUPON_NO_DISPONIBLE` | Presente (`@Res <> 0 OR @Msg <> 'CUPON_NO_DISPONIBLE'`, THROW 50007) | OK |
| `couponNoDisponible` y `couponConsumeError` en el diagnóstico de Azul | `CarritoController.ConsumeCheckoutCoupon` (L1428-1429): campos complementarios, más `couponConsumeMessage` y Trace | OK |

El script SQL de test sigue pendiente de ejecución manual (ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cupon-sesion-consumo]]).

## B) Fix C-2: tabla de verificación

| Criterio | Verificación | Resultado |
|---|---|---|
| Una cuenta exige la sesión de esa misma cuenta (sub del JWT = CLIENTE_ID) | `CartAccountGuardTests`: sin sesión, sesión de otra cuenta, sesión propia | OK |
| Invitado CT y `""`/`"0"` no exigen sesión | `CarritoInvitadoCT_SigueFuncionandoSinSesion_YConOtraSesion`, `IdVacioOCero_...` | OK |
| Checkout: carrito CT hacia cuenta ajena se deniega; hacia la propia se permite | `Checkout_CarritoInvitadoHaciaCuentaAjena_Denegado_PeroHaciaCuentaPropia_Permitido` | OK |
| RECOGIDA_LOCAL y ENVIO ya no son acciones públicas | `PedidosLegacySinPago_NoSonAccionesPublicas` ([NonAction] en TiendaController L2382 y L2402) | OK |
| Temporal insertar y eliminar todo usan el mismo guard | `TemporalInsertarYEliminarTodo_*` (2 tests) | OK |
| Guard en los puntos de carrito/pago | Revisión: INSERTAR, COUNT, CLIENTE_TIENDA, TOTALES, ELIMINAR_PRODUCTO, ELIMINAR_TODO_PRODUCTO, 3_Y_5, PRECIOS_RECALCULAR, OPERACION (`DenyCartAccount`); AZUL_PREPARAR con cliente resuelto + CLIENTE_ID + CARRITO_CODIGO (L4458); contra entrega tras resolver el cliente y antes del lock (L1702); TEMPORAL_INSERTAR (L1573); ELIMINAR_TODO (L2444) | OK |
| Lecturas denegadas responden `data=[]` / `cantidad=0` con SESION_REQUERIDA | Revisión de `DenyCartAccount` | OK |
| Front: `isSessionRequiredResponse` + `callWithSessionRetry` (renueva una vez, reintenta, avisa HU-05, enfriamiento 15 s) | `cart-store-session-pricing.test.ts` (+74 líneas); revisión del código | OK |
| Front: `data=[]` por falta de sesión no se adopta ni quita líneas locales | `syncCartFromBackend` retorna `localItems` ante SESION_REQUERIDA | OK |
| Front: contra entrega con SESION_REQUERIDA en error HTTP abre el panel | `CartCheckoutPriceGuard.test.tsx` (+13 líneas) | OK |

## No regresión

| Flujo | Verificación | Resultado |
|---|---|---|
| Invitado CT (agregar, cantidad, pagar) | Guard permite CT sin sesión (test). Suites del carrito en verde. `callWithSessionRetry` solo actúa ante SESION_REQUERIDA; sin esa respuesta el camino es idéntico al previo | OK |
| WhatsApp ADR 011 (código y token) | `COMPARTIDO_ESTADO / REEMPLAZAR / MODO_EDICION` no se tocaron y operan sobre `CODIGO_CARRITO` CT con token; el guard trata CT como invitado. Suites ADR 011/012 en verde | OK |
| Checkout con sesión | El sub coincide con el CLIENTE_ID: permitido. `/api/legacy` reenvía `cookie` y `authorization`; `/api/payments/azul/prepare` reenvía `cookie`; en navegador el cliente HTTP usa el proxy `/api/legacy` con `credentials: "include"` | OK |
| Cupón | Sin cambios de comportamiento respecto a la QA previa; solo diagnósticos y fecha de vigencia | OK |
| Precio por nivel (ADR 013) | `PricingClientResolver` sin cambios; `CartPricingContext` ya excluía CT. Suites en verde | OK |
| Llamadores de Next con código de cuenta | Todos los de carrito/pedido salen del navegador por `/api/legacy` con cookie. Excepción: `app/api/account/bootstrap` (servidor, sin cookie), ver B-3 | OK con observación |

### Impacto en la tienda MVC antigua (sin JWT)

La tienda MVC identifica al cliente con la cookie `CLIENTE_ID` (`#CODIGO_CLIENTE`, `_Layout.cshtml:673`) y nunca recibe `kelor_at_v1`. El resolver exige JWT, así que para un cliente con cuenta en la tienda MVC quedan denegados: contador (`Carrito_Compra.js:176`), lectura (`:201`) e inserción (`:589`) del carrito, `Megusta.js:208` si inserta con CLIENTE_ID de cuenta, y el botón "eliminar todas las órdenes" (`Orden_Compra.js:598`, responde `respuesta=false` y la UI muestra "No hay Pedidos Entregados"). El invitado CT de la MVC sigue funcionando. Clasificación: **Media, por diseño** (consecuencia directa de C-2 y misma raíz que C-8 de Pendientes). No es bug de código; requiere confirmación del dueño de que la tienda MVC con login ya no es un canal soportado, o planificar emitir el JWT también en esa tienda.

## Seguridad: caminos para leer o vaciar el carrito de otra cuenta

- Cubiertos: ningún endpoint de la lista permite leer, modificar ni vaciar el carrito de una cuenta ajena; en Azul y contra entrega la comprobación usa también el id ya resuelto (por correo o cookie), no solo el del request.
- El carrito CT sigue accesible con solo su código (decisión previa, C-2 del ADR 012, en Pendientes).
- No cubiertos, ya en Pendientes: `TIENDA_ORDEN_PEDIDO_CONSULTA_WEB`, `PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB`, `TIENDA_MIS_PEDIDOS_RESUMEN_WEB`, `TIENDA_PEDIDO_TEMPORAL_BUSCAR_WEB`, `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`, `AZUL_PAGO_ESTADO_WEB` y los callbacks `AZUL_PAGO_CONFIRMAR_WEB` / `_PRUEBA`.
- No cubiertos y no listados en Pendientes (hallazgo nuevo): `TIENDA_ORDEN_PEDIDO_ELIMINAR_WEB(CODIGO)` (B-4) y, con menor impacto, `TIENDA_ORDEN_PEDIDO_BUSCAR_WEB` / `TIENDA_ORDEN_PEDIDO_PRODUCTOS_CONSULTAR_WEB` (lectura por código de pedido).

## Bugs y observaciones

| ID | Severidad | Responsable | Descripción |
|---|---|---|---|
| B-4 | Alta (preexistente, fuera del alcance; no bloquea) | dev (backend) | `TIENDA_ORDEN_PEDIDO_ELIMINAR_WEB` es `[HttpPost]` sin guard ni sesión: el SP hace `DELETE` por `CODIGO_ORDEN` en `TIENDA_ORDEN_PEDIDO_WEB` y `_PRODUCTOS_WEB`. Reproducir: POST `/Tienda/TIENDA_ORDEN_PEDIDO_ELIMINAR_WEB` con `CODIGO=<orden ajena>` sin cookie. Esperado: denegado (SESION_REQUERIDA o propiedad de la orden). Obtenido: borra la orden. Añadir a Pendientes y tratar en el siguiente C-2 (resolver el dueño de la orden antes de borrar). |
| B-5 | Media (por diseño), decisión del dueño | dueño / orquestador | Tienda MVC antigua con login de cuenta pierde carrito, contador y "eliminar todas las órdenes" (ver sección de impacto). |
| B-3 | Baja | dev (frontend) | `/api/account/bootstrap` llama `carritoApi.fetchCount(clientCode)` desde el servidor sin cookie: para cuentas devuelve `cartCount=0` por SESION_REQUERIDA. `SiteHeader` no usa `cartCount` del bootstrap, sin impacto visible. Ya en Pendientes; reenviar la cookie o quitar el campo. |
| B-6 | Baja | dev (DataBaseMs) | `2026-10-25_precio_cliente_tienda_invitado_precio1.sql` y su rollback hacen `ALTER FUNCTION` sin `SET ANSI_NULLS/QUOTED_IDENTIFIER ON`. Es función, no SP ni índice (fuera del alcance literal); añadirlos por coherencia. |
| B-7 | Baja | dev (frontend) | `CartCheckoutView` (sincronización previa al pago, ~L5871-5936) usa `carritoApi` sin `callWithSessionRetry`. Con sesión perdida de una cuenta falla de forma segura (no se vacía nada en el servidor; muestra el mensaje de sesión requerida) pero no abre el panel de login ni renueva la sesión. |
| B-8 | Info | QA | No hay test de controlador para los endpoints guardados: el guard se prueba como unidad y el cableado por revisión y por tests que leen el código fuente (ya en Pendientes, Calidad). |

Sin bugs Bloqueantes. B-4 es Alta pero preexistente, no introducida por este cambio ni dentro de su alcance.

## Pasos manuales pendientes (no ejecutados)

1. Los de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cupon-sesion-consumo]] (migración 2026-10-28, duplicados previos, `tests/cupon_consumo_atomico.sql` con la aserción 7).
2. Prueba funcional en dev: (a) cuenta con sesión agrega, cambia cantidad y paga; (b) misma petición con CLIENTE_ID ajeno desde otra sesión y sin sesión, esperar SESION_REQUERIDA; (c) invitado CT y carrito de WhatsApp con token; (d) sesión expirada en cuenta: renueva una vez y, si persiste, avisa sin vaciar el carrito local.
3. Decidir sobre la tienda MVC (B-5).

## Veredicto

**APROBADO**

Condiciones no bloqueantes: registrar B-4 en Pendientes con prioridad alta y que el dueño confirme B-5.

Proyecto: [[KOC]]
