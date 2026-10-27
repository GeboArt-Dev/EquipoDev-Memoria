---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# QA ADR 013: precio por nivel del cliente en el carrito, política de ofertas y fix C-5

Fecha: 2026-10-23. Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - precio-nivel-cliente-carrito]]. ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 013 - precio-nivel-cliente-carrito]]. Alcance adicional: fix C-5 (importes de Azul y contra entrega calculados por el servidor).

**Veredicto ronda 1: RECHAZADO. Veredicto vigente (ronda 2): APROBADO** (ver "Ronda 2")

Único motivo bloqueante: B-1 (contraste de la etiqueta de tarifa HU-11, incumple WCAG 2.1 AA, criterio explícito de la spec). Todo lo funcional, de seguridad y de contrato está conforme. Los criterios que dependen de SQL real quedan **pendientes de ejecución por el dueño** (no se ejecutó nada contra la BD). Si el dueño acepta diferir el contraste de HU-11 (prioridad Could), el resto no tiene bloqueantes.

## 1. Ejecución

| Comando | Resultado |
|---|---|
| `npm test` (frontend/) | 85 suites, 612 tests: **todo en verde** |
| `npx tsc --noEmit` (frontend/) | **0 errores** |
| `npx eslint` sobre los .ts/.tsx modificados y nuevos | 1 error y 2 warnings, ninguno funcional: `prefer-const` en `__tests__/components/CartCheckoutEmailAliasRegression.test.tsx:8` (preexistente en HEAD), `carritoApi` sin usar en ese mismo archivo (L5), `BACKEND_TARGET` sin usar en `src/services/api.ts:32` (import nuevo de este cambio) |
| `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | **320 pasan, 0 fallan, 0 omitidas** |
| SQL | **No ejecutado** (instrucción del dueño). Ver sección 6 |

No se modificó código de producción. No se escribieron tests nuevos: las suites existentes (`OfferPricePolicyTests`, `CheckoutPriceGuardTests`, `CheckoutAmountsTests`, `PricingClientResolverTests`, `CatalogPricingTests`, `CartPricingApplierTests`, `Adr012QaContractTests`; `checkout-price-guard`, `CartCheckoutPriceGuard`, `azul-prepare-price-guard`, `cart-store-session-pricing`, `auth-store-cart-session`, `commercial-price-final`, `legacy-error-no-upstream-url`) cubren cada criterio.

## 2. Tabla de verificación

OK = cubierto por test automático en verde y/o revisión estática. "(SQL pendiente)" = el cálculo final depende de la matriz SQL que ejecuta el dueño (sección 6).

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 agregar con nivel 3 (440 en línea y guardado) | `CartPricingApplierTests` (cliente de precio y `explicito=1`), `cart-store-add-and-reprice.test.ts`, matriz SQL §8.2 (SQL pendiente) | OK |
| HU-01 cambiar cantidad (total = precio x cantidad) | `cart-store-session-pricing.test.ts`, SP: `TOTAL = PRECIO * CANTIDAD` (revisión estática) | OK |
| HU-01 eliminar línea | `cart-store-sync.test.ts`, `CartPricingApplierTests` | OK |
| HU-01 coherencia catálogo/carrito | `commercial-price-final.test.ts` (`PRECIO_FINAL` manda), `CatalogPricingTests`; 14 proyecciones de `ProductosController` cubiertas por 12 `CatalogPricing.Apply` (revisado una a una); paridad real con BL2FLNE-S 440 en checklist (SQL pendiente) | OK |
| HU-01 recarga/otro dispositivo (`requiereRecalculo`) | `cart-store-session-pricing.test.ts` (1 recálculo + relectura; ninguno con `false`), `Adr012QaContractTests` | OK |
| HU-02 totales y contador | `cart-store-sync.test.ts`, invariante total en SP | OK |
| HU-02 invariante de total | SP (`UPDATE ... TOTAL = PRECIO*CANTIDAD`), `CheckoutPriceGuard.Subtotal` | OK |
| HU-03 invitado a PRECIO1 / sin nivel / nivel inválido | `PricingClientResolverTests` (CT, vacío, refresh, firma), `CartPricingContext.NormalizeSub`; `CLIENTE_PRECIO_PRODUCTO` nivel nulo → PRECIO1 (estático) (SQL pendiente) | OK |
| HU-04 iniciar sesión con carrito de invitado | `auth-store-cart-session.test.ts` (`loginUser` → `repriceActiveCartForSession`); ≤ 2 s en checklist | OK |
| HU-04 sin pérdida ni duplicados | `auth-store-cart-session.test.ts`, SP solo hace `UPDATE` | OK |
| HU-05 cerrar sesión conserva CT y vuelve a PRECIO1 | `auth-store-cart-session.test.ts`, `auth-store-hydrate-cart-code.test.ts` | OK |
| HU-05 sesión vencida: renovar una vez y aviso | `cart-store-session-pricing.test.ts` (SA-9), `CartPricingNotices` | OK |
| HU-05 volver a iniciar sesión | `auth-store-cart-session.test.ts` | OK |
| HU-06 nivel 3 + volumen (MIN) / nivel 1 / bajar umbral / grupos / regla no sube oferta / reglas apagadas / cambio por sesión | SP `MIN(final, regla)` y regla de grupos `MAX(PRECIO2, oferta)` revisados; `CartPricingFlagsTests`; matriz §8.2 (SQL pendiente) | OK |
| HU-07 pago con tarjeta: monto y pedido = 880 + envío | `CheckoutAmountsTests`, `azul-prepare-price-guard.test.ts`, revisión de `AZUL_PAGO_PREPARAR_WEB` (cobra `montos.Total` del servidor) | OK |
| HU-07 contra entrega | `CheckoutAmountsTests`, `CartCheckoutPriceGuard.test.tsx`, revisión de `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` | OK |
| HU-07 monto mostrado = cobrado | misma fórmula front/back (descuento sobre subtotal + envío); `CheckoutAmounts.Differs` | OK |
| HU-08 paridad con oferta (3 políticas) / sin oferta / fin de oferta | `OfferPricePolicyTests.Combine_TablaDeVerdad`, `CatalogPricingTests`, `commercial-price-final.test.ts` | OK |
| HU-09 compartir / editar / reenviar / sin cambios / otra cuenta / invitado | `SharedCartReplaceValidator`, `CartCheckoutWhatsappLifecycle.test.tsx`, `whatsapp-cart-lifecycle.test.ts`; reemplazo aplica `PricingSub()` | OK |
| HU-10 sesión caducada: no cobra, mensaje exacto, formulario conservado | `CheckoutPriceGuardTests`, `CartCheckoutPriceGuard.test.tsx` | OK |
| HU-10 retomar tras login | `CartCheckoutPriceGuard.test.tsx` | OK |
| HU-10 caduca en edición de WhatsApp (no reenvía a PRECIO1) | `CartCheckoutWhatsappLifecycle.test.tsx`; `SharedCartReplaceFail("SESION_REQUERIDA")` sin escribir | OK |
| HU-10 el precio cambió (T1 ≠ T2, confirmación explícita) | `CheckoutPriceGuardTests` (frontera 0,005), `CartCheckoutPriceGuard.test.tsx`; fix C-5 añade `total` | OK |
| HU-11 etiqueta de tarifa con contraste AA | `CartPricingNotices` (nombre accesible, `role="note"`); contraste calculado | **FALLA** (B-1) |
| HU-13 configuración con 3 opciones | revisión de la vista `_EcommerceConfiguraciones.cshtml` y `EcommerceController` | OK |
| HU-13 valor por defecto MIN | `OfferPricePolicyTests.Resolve_*` | OK |
| HU-13 valor no válido rechazado sin escribir | `OfferPricePolicyTests.PlanSave_*`, `Adr012QaContractTests` | OK |
| HU-13 efecto de las 3 políticas (tabla 6 casos) | `OfferPricePolicyTests` (misma tabla que SQL) y matriz §8.2 (SQL pendiente) | OK |
| HU-13 cambio de política recalcula carritos abiertos (un solo `ApplyAll`) | `CartPricingApplierTests` (`ApplyAll` con `explicito=0`), revisión del guardado de admin | OK |
| HU-13 cambio entre vista y pago | = HU-10 (`PRECIO_CAMBIADO`) | OK |
| C-5 Azul: envío por TERMINAL_ID / ZONA+DESTINO, cupón validado, `TOTAL` distinto → `PRECIO_CAMBIADO` con subtotal, total y líneas | `CheckoutAmountsTests`, `azul-prepare-price-guard.test.ts` | OK |
| C-5 delivery: mismo comportamiento (con modo permisivo, ver B-2) | `CheckoutAmountsTests`, `CartCheckoutPriceGuard.test.tsx` | OK |

## 3. Contrato frontend ↔ backend, campo a campo

| Campo | Backend (archivo) | Frontend | Estado |
|---|---|---|---|
| `sesionPrecio` ("AUTENTICADO"/"INVITADO"), `tarifaCliente` | `CarritoController.cs` L4105, 4157, 4203, 4228, 4244, 4250, 4267 | `api.ts` L53-54, `cart-store.ts` L895-898 | Coinciden |
| `requiereRecalculo` | `CarritoController.cs` L4140/4157 (false si el carrito es compartido) | `api.ts` L542, `cart-store.ts` L1070 | Coinciden |
| `omitido: "COMPARTIDO"` | L4244 | `api.ts` L513 | Coinciden |
| `SUBTOTAL_MOSTRADO`, `PRECIO_CON_SESION` | `Tienda_Orden`, `AzulPagoPrepararRequest`, `Carrito_Compartido_Reemplazo`, params de `ClienteController` (strings, parseo invariante) | `api.ts` L77-88 (`guardFields`) enviados en Azul, delivery, WhatsApp y reemplazo | Coinciden |
| `SESION_REQUERIDA` / `PRECIO_CAMBIADO` + `subtotal`, `total`, `lineas[{codigo,descripcion,precio,cantidad,total}]` | `CheckoutPriceGuard.ToLineas`; Azul/delivery usan `codigo`, WhatsApp usa `motivo`, reemplazo usa `motivo`/`precioCambiado` | `parseCheckoutPriceError` lee `codigo` o `motivo` o `precioCambiado===true`; BFF Azul reenvía solo `codigo`, `subtotal`, `total` y `lineas` saneadas | Coinciden |
| `lineas` como array en el reemplazo con `precioCambiado` (número en el éxito normal) | `CarritoController.cs` L513-523 | `api.ts` L531 (`number \| PricedLine[]`), `whatsapp-cart-lifecycle.ts` L311 solo lee el array si `precioCambiado===true` | Coinciden |
| `PRECIO_FINAL` del catálogo | 12 `CatalogPricing.Apply` sobre las 14 proyecciones de `ProductosController`, `TiendaController`, `PublicController` | Resolutores usan `PRECIO_FINAL` > 0 con respaldo | Coinciden |
| `TERMINAL_ID`, `ZONA`, `DESTINO` | Azul: `request.TERMINAL_ID` (envío nacional), `ZONA`/`DESTINO` (domicilio). Delivery: `Tienda_Orden.TERMINAL_ID/ZONA/DESTINO` dentro de `objeto` | Azul: `paymentLocationPayload` según modo. Delivery: solo `ZONA`/`DESTINO` (contra entrega es solo domicilio) | Coinciden |
| Error de validación de envío | Backend: `{ respuesta:false, mensaje:"No se pudo validar el costo de envio. Selecciona nuevamente el destino." }`, **sin `codigo`** | `isShippingCostValidationError` detecta el texto normalizado "validar el costo de envio" o el código `costo_envio_no_validado` (en Azul el BFF lo envuelve como `message` dentro del Error del HTTP client, y también se detecta) | Funciona hoy, **acoplado a texto** (B-3) |
| `CLIENTE_PRECIO` no expuesto | `Carrito` proyectado sin ese campo; la serialización lo emite como `null` | no se usa | OK (sin fuga de valor) |

## 4. Seguridad

- El cliente de precio sale solo del JWT: `PricingClientResolver` usa la cookie `kelor_at_v1` y luego el Bearer, valida con `TryValidateJwtToken(..., "access")` (rechaza refresh) y `NormalizeSub` descarta `CT…`, caracteres fuera de `^[A-Za-z0-9]{1,20}$` y vacío. Cubierto por `PricingClientResolverTests`. **OK**.
- Ningún importe cobrado sale del request: Azul y delivery fijan subtotal (líneas del servidor), envío (TERMINAL/DESTINO), descuento (cupón validado, `USADO == 0`, porcentaje > 0) y total. Un `TOTAL` distinto (mayor o menor) devuelve `PRECIO_CAMBIADO`. **OK**, con las excepciones de B-2 (delivery permisivo) y B-4 (cupón).
- `CartPricingApplier.Apply` rechaza `CLIENTE_ID` vacío o inválido (no se puede disparar el recálculo global con un request). **OK**.
- BFF: Azul solo reenvía campos saneados de error de precio; `/api/legacy` oculta la URL upstream en errores y usa `Cache-Control: max-age=0, must-revalidate` en los endpoints con precios. **OK**.
- Observación preexistente, fuera de alcance: `TiendaCacheNotificador` (admin) tiene un token de purga por defecto escrito en código (`CACHE_PURGE_TOKEN`). Mover a configuración.

## 5. Bugs y riesgos

| ID | Severidad | Descripción | Archivo:línea | Responsable |
|---|---|---|---|---|
| B-1 | **Media (bloqueante)** | La etiqueta de tarifa (HU-11) usa `text-[color:var(--success)]` en `text-xs`. En tema claro `--success` es `#28a745` sobre blanco/`#f7f7f7` con tinte verde al 10 %: contraste ≈ 3,1:1, por debajo de 4,5:1 (WCAG 2.1 AA, 1.4.3). La spec y el ADR exigen AA. Pasos: abrir el carrito con un cliente de nivel ≠ 1 en tema claro y medir el contraste. Esperado: ≥ 4,5:1. Obtenido: ≈ 3,1:1. Corrección sugerida: color de texto más oscuro (por ejemplo `#1e7e34`, ≈ 5:1, o `--text-primary`) en tema claro. | `frontend/components/cart/CartPricingNotices.tsx` (clase del `<p data-testid="cart-tariff-label">`); variable en `frontend/app/globals.css:14` | frontend-dev |
| B-2 | Media (riesgo declarado, no bloqueante) | En contra entrega, si el request no trae `TERMINAL_ID` ni `ZONA`+`DESTINO` y `CHECKOUT_REQUIRE_SERVER_SHIPPING` no es `true`, se usa `COSTO_ENVIO` del request. Quien omite esos campos puede registrar el pedido con envío 0 (Azul no tiene este hueco: ahí el envío es siempre obligatorio). El frontend actual siempre envía `ZONA`/`DESTINO` en contra entrega. Mitigación: tras comprobar en dev que contra entrega pasa con `CHECKOUT_REQUIRE_SERVER_SHIPPING=true`, activarlo en TEST y PROD (la clave no figura en `Web.config`; documentarla en el README del backend). | `backend/CapaPresentacionTienda/Controllers/TiendaController.cs` L1797-1830 | backend-dev / dueño (decisión de despliegue) |
| B-3 | Baja | El error de validación de envío se identifica por el texto "validar el costo de envio"; el backend no envía `codigo`. Ningún test del backend fija ese literal, así que cambiar el mensaje rompe el aviso del frontend sin que falle nada en C#. Corrección: devolver `codigo = "COSTO_ENVIO_NO_VALIDADO"` en Azul (L~4764) y delivery (L~1818) (el frontend ya lo acepta) y fijarlo en un test MSTest. | `CarritoController.cs` L4761-4768, `TiendaController.cs` L1815-1822, `frontend/src/lib/checkout-price-guard.ts:113` | backend-dev |
| B-4 | Baja (riesgo declarado) | El cupón se valida (existe, no usado, porcentaje > 0) pero el pago no lo marca como usado, así que puede reutilizarse mientras siga vigente. Antes de C-5 se aceptaba cualquier descuento del request, por lo que es una mejora neta. Seguimiento: marcar el cupón como usado al confirmar el pago/pedido. | `CheckoutAmounts.ResolveCouponPercent`; Azul L4753-4790, delivery L1830 | backend-dev (Fix posterior) |
| B-5 | Baja | Desfase de la tarjeta tras cambiar la política (V-2): se vacían las cachés y el proxy `/api/legacy` ya no guarda por URL los endpoints con precios, pero el HTML ISR de la home (`revalidate = 60`) y el detalle (`revalidate = 30`) y el caché de datos de Next (`HOME_PUBLIC_REVALIDATE_SECONDS`) pueden mostrar el precio anterior hasta ~60 s. El dinero queda protegido por `PRECIO_CAMBIADO` (HU-10). Aceptable; verificar con el checklist. | `frontend/app/[locale]/(home)/page.tsx:46`, `src/services/home.ts:513,1274` | dueño (aceptación) |
| B-6 | Baja | Comentarios en C# y SQL citan `DataBaseMs/tests/precio_nivel_politica_matrix.sql` (Q-01 del ADR), que no existe: solo está `tienda_precio_final_y_ofertas_vigentes.sql` (tabla de verdad y vigencia). La matriz §8.2 con carritos `CT` y `explicito` no está como script. Se deja como pasos manuales (sección 6). | `OfferPricePolicy.cs` (comentario) | backend-dev / QA |
| B-7 | Baja | `TIENDA_OFERTAS_VIGENTES_WEB` exige `FECHA_FINAL` con formato exacto `dd/MM/yyyy` con ceros. La función anterior (`CONVERT(date, x, 103)`) aceptaba `d/M/yyyy` y fechas con hora. Una oferta guardada con otro formato dejará de aplicarse en el carrito (falla segura, sin error). El selector de fecha del admin escribe `dd/MM/yyyy`, así que el riesgo es solo de datos antiguos: auditarlos con la consulta de la sección 6. | `DataBaseMs/migrations/2026-10-26_...sql` (función `TIENDA_OFERTAS_VIGENTES_WEB`) | dueño (auditar datos) |
| B-8 | Baja | Warning de lint nuevo: import `BACKEND_TARGET` sin usar. | `frontend/src/services/api.ts:32` | frontend-dev |
| B-9 | Informativa | El árbol de trabajo tiene eliminados sin commit `backend/docs/*` y `frontend/docs/*` (planes y wiki). No son parte de este cambio: confirmar que la intención es moverlos al vault antes de hacer commit. | `backend/docs/PLAN.md`, `frontend/docs/wiki/*`, `frontend/docs/plans/*` | dueño |

Pendientes de proceso (no son bugs de código): versión menor en `frontend/package.json` (hoy `1.0.1`, sin cambios) y en los README, y las secciones del README de la feature en el backend (el README del backend no menciona el ADR 013; el del frontend ya trae la tabla del ADR 013 pero no el encabezado "Nuevas Capacidades y Cambios (ADR 013)"). Se completan en la re-ejecución de QA con veredicto APROBADO, como indica el flujo.

## 6. Revisión estática SQL (no ejecutado)

Archivos: `2026-10-26_precio_nivel_cliente_politica_ofertas.sql`, `2026-10-27_recalculo_inicial_politica_ofertas.sql` y sus rollbacks.

- **Compatibilidad con el C# anterior**: con `@POLITICA IS NULL` la línea usa `PRODUCTO_PRECIO_CLIENTE_TIENDA(P.CODIGO, COALESCE(CLIENTE_PRECIO, CLIENTE_ID))` y `Producto_Precio_Oferta` para la regla de grupos: mismo resultado que el SP del ADR 012 (única diferencia deliberada: cliente con nivel nulo ahora da PRECIO1 y no PRECIO4, C-6). Parámetros nuevos opcionales: firma compatible. **OK**.
- **Tabla de verdad**: `TIENDA_PRECIO_FINAL` y `OfferPricePolicy.Combine` coinciden (oferta nula o ≤ 0 → nivel; MIN/MAX/OFERTA; política desconocida o nula → MIN). Los casos de `OfferPricePolicyTests` (8 filas) y de `tienda_precio_final_y_ofertas_vigentes.sql` son idénticos. **OK**.
- **Fechas**: el patrón `LIKE` exige 2+2+4 dígitos, `ISDATE(yyyymmdd)` descarta mes 13, día 31 en mes de 30 días y 30/02, y `CONVERT(..., 112)` es independiente del idioma; día > 12 se interpreta bien; texto no convertible → no vigente sin error; `hoy < FECHA_FINAL` exclusivo. `PAGINA = 1` filtra `PAGINA = 0` y nulo; mayor `CODIGO_ID` desempata. **OK** (ver B-7 para el formato no zero-padded).
- **Nivel**: `CLIENTE.PRECIO` es `int`; fuera de 1..4, nulo, cliente inexistente, `CT…` o `'0'` → PRECIO1; `PRECIOn <= 0` → PRECIO1. **OK**.
- **Recálculo**: `@EXPLICITO` solo con `@CLIENTE_ID` informado; `@CP` se sanea (alfanumérico, vacío → `'0'`); el global usa `COALESCE(CLIENTE_PRECIO, CLIENTE_ID)`; `CLIENTE_PRECIO` se escribe en todas las líneas del carrito; `TOTAL = PRECIO * CANTIDAD`; regla por línea y por grupos exclusivas. **OK**.
- **Migración 27**: respalda solo la primera vez (`SELECT INTO`), lee toggles y política con respaldo MIN y llama con `@CLIENTE_ID = NULL`, `explicito = 0`. Las filas con `CLIENTE_PRECIO` NULL quedan NULL (el servidor las marca `requiereRecalculo` en la primera lectura). **OK**.
- **Rollbacks**: 27 restaura PRECIO, TOTAL y CLIENTE_PRECIO desde el respaldo (ejecutar antes que el 26); 26 restaura las 3 definiciones previas, borra las funciones **después** de restaurar el SP que las usaba, la columna y la fila de parámetro. Orden correcto. **OK**. Contrastar las definiciones restauradas con `sp_helptext` de producción antes de ejecutar (indicado en el propio script).

### Pasos manuales SQL para el dueño (solo `db_aa1fe7_kelordevelopment`)

1. Ejecutar `DataBaseMs/tests/tienda_precio_final_y_ofertas_vigentes.sql`: debe terminar con `VEREDICTO: OK` (usa transacción con ROLLBACK).
2. Ejecutar `DataBaseMs/tests/carrito_precios_toggles_matrix.sql` (ADR 012): debe seguir en verde.
3. Matriz del ADR 013 §8.2 sobre un carrito `CT` de prueba, llamando `TIENDA_CARRITO_PRECIOS_RECALCULAR_WEB` con `@CLIENTE_PRECIO_EXPLICITO = 1`, dentro de `BEGIN TRAN ... ROLLBACK`: COBLEQAZ-OS (MIN 400/400/400/400/400/400, MAX 600/450/500/450/500/450, OFERTA 400 en las seis columnas) y Camiseta X (590, 440, 400, 500, 440, 400, 500, 440); variantes `PAGINA = 0` (600 invitado), `FECHA_FINAL = hoy` (600 / 450), cliente con `PRECIO` nulo y cliente de nivel 3 con `PRECIO3 = 0` (PRECIO1), `@POLITICA = 'XYZ'` (como MIN), recálculo global con `CLIENTE_PRECIO` de nivel 3 (440), `'0'` en un `CLIENTE_ID` de nivel 3 (590), `NULL` heredado (440), llamada heredada (`explicito = 0`, `@POLITICA` nulo) igual al SP del ADR 012.
4. Auditar formatos de `FECHA_FINAL` (B-7): `SELECT CODIGO_ID, FECHA_FINAL FROM PRODUCTO_OFERTA WHERE PRECIO_OFERTA > 0 AND PAGINA = 1 AND LTRIM(RTRIM(FECHA_FINAL)) NOT LIKE '[0-3][0-9]/[0-1][0-9]/[0-9][0-9][0-9][0-9]'` (solo lectura).

## 7. Checklist manual para el dueño en dev

Orden de aplicación: migración 25 (si falta) → **26** → desplegar backend → desplegar frontend → **27** (fuera de horario, con confirmación).

1. Aplicar `2026-10-26_...` y verificar que existen `CLIENTE_PRECIO` en `TIENDA_CARRITO_WEB`, las funciones `TIENDA_PRECIO_FINAL` y `TIENDA_OFERTAS_VIGENTES_WEB` y la fila `OFFER_PRICE_POLICY = MIN`. Ejecutar los scripts de la sección 6.
2. Desplegar backend y frontend en dev. Aplicar `2026-10-27_...` (se crea `TIENDA_CARRITO_WEB_PRECIOS_BKP_20261027`).
3. Cliente 18492019391 en PRECIO 3, con sesión: la tarjeta, el detalle, la vista rápida y el carrito muestran 440 para BL2FLNE-S. Recargar y abrir en otro navegador con la misma sesión: sigue 440.
4. Invitado (sin sesión): BL2FLNE-S a 590 (PRECIO1) en tarjeta y carrito.
5. Invitado con 2 unidades, iniciar sesión: en ≤ 2 s pasan a 440 y 880 con el mismo código `CT`. Cerrar sesión: 590 con el mismo `CT`. Borrar las cookies de sesión: aparece el aviso de sesión caducada y 590. Volver a iniciar sesión: 440.
6. Políticas (E-commerce › Configuración): con COBLEQAZ-OS (PRECIO1 600, PRECIO3 450, oferta 400 con `PAGINA = 1`): MIN → 400/400; MAX → 600/450; OFERTA → 400/400 (invitado/nivel 3). Tarjeta, detalle, vista rápida, carrito, comprobante de WhatsApp y resumen del checkout deben coincidir. Guardar un valor inválido (por ejemplo desde la consola) debe dar "Valor no valido para la politica de ofertas." sin cambiar la vigente. Con un carrito abierto, cambiar la política y recargar: precios nuevos sin operar.
7. Azul en los 3 modos de envío (nacional, domicilio y el tercer modo configurado): el monto de la pasarela es subtotal + envío de la terminal o de la zona/destino − cupón válido. Con un cupón inexistente o ya usado el resumen del navegador y el servidor difieren y debe aparecer `PRECIO_CAMBIADO`. Comprobar que un `TERMINAL_ID` inexistente o inactivo da "No se pudo validar el costo de envio" y no cobra.
8. Contra entrega (domicilio): el pedido guarda precio unitario de nivel, envío de `DELIVERY_ZONA_DESTINO` y total del resumen. Probar con `CHECKOUT_REQUIRE_SERVER_SHIPPING=true` en `Web.config` (recomendado, B-2) y verificar que el flujo normal sigue pasando.
9. Manipular `TOTAL` en el request (DevTools → reenviar `payments/azul/prepare` y `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` con `TOTAL` menor, y mayor): ambos devuelven `PRECIO_CAMBIADO` con `subtotal`, `total` y `lineas`, y no se crea pedido ni pago. Manipular `COSTO_ENVIO` a 0 con `TERMINAL_ID` válido: el servidor ignora el valor y cobra el de la terminal.
10. HU-10: con el resumen abierto, borrar las cookies de sesión y pulsar Pagar: mensaje "Tu sesión expiró. Vuelve a iniciar sesión para conservar tus precios.", sin cobro, formulario conservado. Con `JWT_EXP_MINUTES = 2`, esperar 3 min y modificar el carrito: renueva sin aviso y mantiene 440.
11. WhatsApp: compartir como nivel 3 (440/880), editar y reenviar con 3 unidades (1.320), reenviar sin cambios (no cambia), reenviar desde `/c/` como nivel 4 (400), abrir como invitado sin reenviar (conserva 440). El mensaje al asesor no indica nivel ni tarifa.
12. HU-11: con tema claro, medir el contraste de la etiqueta de tarifa tras corregir B-1 (≥ 4,5:1); teclado y lector de pantalla alcanzan el CTA "Iniciar sesión" y el botón "Confirmar nuevo total".
13. Regresión: checkout con pago completo (Azul aprobado y rechazado), toggles del ADR 012 (activar una regla desactiva la otra, guardar ambas se rechaza), catálogo, búsqueda y home sin errores en consola. Tras cambiar la política, medir cuánto tarda la home en reflejarla (B-5).
14. Auditoría posterior: `SELECT` sobre `TIENDA_CARRITO_WEB` que verifique `TOTAL = PRECIO * CANTIDAD` y 0 líneas de invitado (`CLIENTE_PRECIO = '0'`) con precio distinto de PRECIO1 sin regla ni oferta vigente (M-1, M-4).

## 8. Regresión revisada

- Checkout con pago, WhatsApp (ADR 011), toggles (ADR 012) y catálogo: suites de Jest y MSTest en verde (incluidas `CartCheckoutWhatsappLifecycle`, `CartCheckoutViewWhatsapp`, `CartCheckoutReceiptRegression`, `Adr012QaContractTests`, `CartPricingFlagsTests`).
- Fix C-5: tests de texto frágiles (aviso de envío) → ver B-3; los otros tests de C-5 comprueban códigos y números, no texto libre.

## Ronda 2 (2026-10-23): veredicto APROBADO

| Hallazgo | Revalidación | Estado |
|---|---|---|
| B-1 contraste HU-11 | Ratios WCAG calculadas por mí sobre los fondos reales (`page-bg`, `surface`, `surface-strong`, con tinte del 10 % de `--success` y del 12/14 % de amber-500). `--success-strong`: claro 5,37 a 6,06; oscuro 8,87 a 10,29. `--warning-strong`: claro 6,59 a 7,42; oscuro 8,49 a 9,97. Todas ≥ 4,5:1; `contrast-tokens.test.ts` lo fija. | Cerrado |
| B-2 modo estricto | `RequireServerShipping` solo se relaja con `false` explícito. El frontend envía `ZONA`/`DESTINO` en contra entrega (`CartCheckoutView.tsx` ~L6799; requeridos antes de continuar y tomados del catálogo del backend). Contra entrega solo existe en domicilio, así que el flujo normal no se rompe. Verificar en dev que las descripciones coinciden con `DELIVERY_ZONA`/`DESTINO` (paso 8 del checklist). | Cerrado |
| B-3 código | `codigo = COSTO_ENVIO_NO_VALIDADO` en Azul (`CarritoController.cs` L4765) y contra entrega (`TiendaController.cs` L1816); constante fijada en `CheckoutAmountsTests`; el frontend ya lo detecta. | Cerrado |
| B-6 / B-8 | Sin referencias a `precio_nivel_politica_matrix.sql`; `BACKEND_TARGET` eliminado. | Cerrado |

Suites: `npm test` 86 suites y 626 tests en verde; `tsc --noEmit` sin errores; eslint sin errores nuevos (quedan `prefer-const` y `carritoApi` sin usar, preexistentes, en `CartCheckoutEmailAliasRegression.test.tsx`); `dotnet test` 327/327.

Abiertos, no bloqueantes: B-4 cupón sin marcar como usado (Fix posterior), B-5 desfase ISR ~60 s (cubierto por `PRECIO_CAMBIADO`), B-7 auditar formatos de `FECHA_FINAL`, B-9 confirmar la eliminación de `docs/` en los repos. La matriz SQL y el checklist manual (secciones 6 y 7) siguen pendientes de ejecución por el dueño.

Documentación: README raíz, frontend y backend actualizados (ADR 013 y fix C-5); versión 1.1.0 en README raíz, `frontend/package.json` y `package-lock.json`.


## Ronda 2 (2026-10-23): veredicto APROBADO

| Hallazgo | Revalidación | Estado |
|---|---|---|
| B-1 contraste HU-11 | Calculé las ratios con la fórmula WCAG sobre los fondos reales (`page-bg`, `surface`, `surface-strong`, con el tinte del 10 % de `--success` y del 12/14 % de amber-500). `--success-strong`: claro 5,37 a 6,06, oscuro 8,87 a 10,29. `--warning-strong` en avisos: claro 6,59 a 7,42, oscuro 8,49 a 9,97. Todas ≥ 4,5:1. `contrast-tokens.test.ts` lo fija. El token `--color-amber-700` indefinido ya no se usa en los avisos | Cerrado |
| B-2 modo estricto | `RequireServerShipping` solo se relaja con `false` explícito. En contra entrega el frontend envía `ZONA`/`DESTINO` (`zoneName`/`destinationName`, exigidos antes de continuar y tomados del catálogo del backend) en `CartCheckoutView.tsx` ~L6799; la contra entrega solo existe en modo domicilio, así que el flujo normal no se rompe. Sin datos validables, error y sin pedido. Comprobar en dev que las descripciones de zona/destino coinciden con `DELIVERY_ZONA`/`DELIVERY_ZONA_DESTINO` (paso 8 del checklist) | Cerrado |
| B-3 código de error | `codigo = COSTO_ENVIO_NO_VALIDADO` en Azul (`CarritoController.cs` L4765) y contra entrega (`TiendaController.cs` L1816); constante fijada en `CheckoutAmountsTests`; el frontend ya lo detecta | Cerrado |
| B-6 referencias SQL | Ya no quedan referencias a `precio_nivel_politica_matrix.sql` en `CapaNegocio` ni `DataBaseMs` | Cerrado |
| B-8 import sin usar | Eliminado `BACKEND_TARGET` | Cerrado |

Suites: `npm test` 86 suites y 626 tests en verde; `tsc --noEmit` sin errores; eslint sin errores nuevos (queda el `prefer-const` y el `carritoApi` sin usar, preexistentes, en `CartCheckoutEmailAliasRegression.test.tsx`); `dotnet test` 327/327.

Bugs abiertos (ninguno bloqueante): B-4 cupón sin marcar como usado (Fix posterior), B-5 desfase de ISR de hasta ~60 s (aceptable por `PRECIO_CAMBIADO`), B-7 auditar formatos de `FECHA_FINAL`, B-9 confirmar la eliminación de `docs/` en los repos. Siguen pendientes de ejecución por el dueño la matriz SQL y el checklist manual (secciones 6 y 7); no se ejecutó nada contra la BD.

Documentación: README raíz, del frontend y del backend actualizados con el ADR 013 y el fix C-5; versión 1.1.0 en el README raíz, `frontend/package.json` y `package-lock.json`.

Proyecto: [[KOC]]
