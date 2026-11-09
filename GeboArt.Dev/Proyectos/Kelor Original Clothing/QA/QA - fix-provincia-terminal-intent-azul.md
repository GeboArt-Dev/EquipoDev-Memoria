---
tags: [kelor-original-clothing, qa]
fecha: 2026-11-07
---

# QA - fix-provincia-terminal-intent-azul

Proyecto: [[Proyectos/Kelor Original Clothing/Inicio]] · Fix: [[Fix - PROVINCIA_ID retorno Azul]]

Alcance: frontend 1.4.3 (rama development), backend 2.0.2 (fix/provincia-terminal-intent-azul), DataBaseMs 1.2.0. Sin commit, sin push, sin acceso a la BD real. No se modificó código de producción.

## Veredicto: APROBADO (con 3 hallazgos no bloqueantes)

## Resultado por criterio

| # | Criterio | Test / evidencia | Resultado |
|---|---|---|---|
| 1 | Prepare nacional envía PROVINCIA_ID y TERMINAL_ID enteros > 0; sin ellos no se llama a `prepararPagoAzul` | `azul-shipping-payload.test.ts` (build ok, IDs inválidos); `CartCheckoutPriceGuard` (payload.PROVINCIA_ID entero > 0). El `return` previo a la llamada se verificó leyendo `CartCheckoutView.tsx` | OK (ver H-1) |
| 2 | Backend rechaza en el prepare, antes de guardar el intent y de generar Azul | `Prepare_EnvioNacionalSinIds_SeRechaza` y `Controlador_PrepareValidaIdsAntesDeAzul...` (orden validar < guardar) | OK |
| 3 | Prepare guarda PROVINCIA_ID, TERMINAL_ID, PROVINCIA, TERMINAL, DIRECCION y NOTA con SQL parametrizado | Lectura de `CD_Pago_Intent_Web.cs`: `@PROVINCIA_ID`... con `AddWithValue`, truncado a 150/500; el controlador asigna los 6 campos | OK |
| 4 | Confirm usa el primer ID válido request/intent; sin ID, error y sin CONFIRMADO | `Confirm_SinIdsEnRequestEIntentConIds...`, `...RequestConIdValido_TienePrioridad...`, `...RequestInvalidoOTextoSeIgnora...`, `...SinIdsEnNingunaFuente_NoResuelve`. El `return Json(respuesta=false)` queda antes de `APP_PAGO_INTENT_WEB_MARCAR_CONFIRMADO` (línea 7935) | OK |
| 5 | Confirm del frontend añade IDs del borrador si es ENVIO_NACIONAL con IDs válidos | `readConfirmShippingFromDraft` (4 casos: válido, sin borrador, JSON corrupto, otra modalidad, ID inválido) | OK (ver H-1) |
| 6 | Sin regresión DELIVERY/RECOGIDA/COD/WhatsApp; fin del respaldo por texto limitado a envío nacional | Condición `tipoPedidoAdmin != EnvioNacional` conserva `ResolveProvinciaIdForPedidos` y el TERMINAL_ID del request; el prepare valida solo bajo `IsTipoDireccionEnvio`; suites completas en verde | OK (ver H-2) |
| 7 | Migración idempotente, 6 columnas NULL, degradación sin BD migrada; rollback destructivo | Lectura del SQL: `COL_LENGTH ... IS NULL` antes de cada `ADD`, 6 columnas NULL, sin UPDATE. `AppPagoIntentSupportsDestino` solo usa las columnas si existen las 6; el prepare sigue rechazando sin IDs. Rollback con cabecera "DESTRUCTIVO". Tabla UTF-16 actualizada con las 6 columnas | OK (ver H-3) |
| 8 | Versiones | README frontend 1.4.3 = package.json 1.4.3 (+ package-lock); backend 2.0.2; DataBaseMs 1.2.0; historiales con entrada | OK |

## Salidas de las suites

- Frontend `npm run lint`: 0 errores, 3 warnings preexistentes (MenuItemsNavRegression, CatalogPageServer, coverage/lcov).
- Frontend `npm run typecheck` (`tsc --noEmit`): sin errores.
- Frontend `npx jest --ci`: Test Suites 133 passed, 133 total; Tests 993 passed, 993 total.
- Backend `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (net472, compila toda la solución incluido CapaPresentacionTienda): Passed! Failed 0, Passed 799, Skipped 11, Total 810. Los 11 omitidos son pruebas `Real_*` que requieren BD real y no se ejecutaron por restricción. Solo warnings preexistentes.

## Hallazgos

Bloqueantes: ninguno. Bugs: ninguno reproducido.

- H-1 (Media, cobertura): no hay test de componente que pruebe la rama negativa de CartCheckoutView (IDs inválidos: `prepararPagoAzul` no se llama, no hay redirección) ni que el confirm envíe los IDs del borrador. Solo están cubiertos los helpers puros y la rama feliz del prepare. La lógica se verificó leyendo el código.
- H-2 (Baja, comportamiento): en no nacional, `PrimerValido` normaliza `PROVINCIA_ID` del request (por ejemplo "012" pasa a "12") y descarta valores no numéricos para resolver por nombre; antes el valor se usaba tal cual. El prepare también guarda `PROVINCIA_ID`/`TERMINAL_ID` en el intent aunque la modalidad no sea nacional (si se enviaran). Es inocuo, porque el frontend solo los envía en nacional. Los tests del controlador son de inspección de texto y no ejecutan el confirm. No existe test de integración del flujo completo con BD.
- H-3 (Baja, migración): si la tabla no existe, `RAISERROR` severidad 16 + `RETURN` solo corta ese lote; los `ALTER` posteriores también fallarían (con error claro). No afecta, porque la tabla existe. Se recomienda `SET NOEXEC ON` o `THROW`.
- Nota operativa: los intents PREPARED anteriores no tienen IDs. El pago huérfano 261107182254372 requiere reenviar los IDs en el confirm (opción A del diagnóstico) o crear el pedido a mano. Orden de despliegue: BD, backend, frontend.
