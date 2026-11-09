---
tags: [kelor-original-clothing, fix]
estado: PR abiertos, pendientes de merge y despliegue (QA y revisión APROBADO)
prs: [frontend#245 7a2c77d, backend#241 b8f3c5a, databasems#15 da21478]
fecha: 2026-11-07
---

# Fix - PROVINCIA_ID retorno Azul

Proyecto: [[Proyectos/Kelor Original Clothing/Inicio]] · Índice: [[KOC]]

## Incidente
- Entorno: tiendafrontendtest.kelororiginalclothing.com (iPhone/Safari), 2026-11-07 14:23.
- Pago Azul aprobado: orden 261107182254372, RD$1,140.00, aprobación OK0100.
- Al volver a /carrito: "No se pudo materializar el pedido de envio nacional porque PROVINCIA_ID no fue recibido como ID valido desde checkout."
- Resultado: cobro realizado y **pedido no creado**.

## Causa raíz
El contexto de envío (PROVINCIA_ID, TERMINAL_ID, PROVINCIA, TERMINAL, DIRECCION, NOTA) no se guarda en el servidor antes de redirigir a Azul. Al confirmar, el backend no tiene de dónde leerlo.

- Error: `backend/CapaPresentacionTienda/Controllers/CarritoController.cs:7002` (guard 6999-7013). Requiere `provinciaEnvio` numérico en EnvioNacional.
- `provinciaEnvio = NormalizeText(request.PROVINCIA_ID)` (6992). Si llega vacío, usa `ResolveProvinciaIdForPedidos(nombre)` (2294). Si no hay match o el catálogo falla (catch en 2312), devuelve el texto crudo y no pasa el check de dígitos.
- El confirm del frontend (`frontend/components/cart/CartCheckoutView.tsx:7332-7367`) solo envía los query params de Azul, CLIENTE_ID e IDEMPOTENCY_KEY. `api.ts` rellena el resto con "".
- Ninguna vía de respaldo recupera el dato:
  - `APP_PAGO_INTENT_WEB` no tiene columnas de provincia ni terminal, y el guardado del intent (5348-5365) no las envía.
  - `temporal.DIRECCION` se guarda sin el segmento "Provincia:" (4658-4663).
  - El respaldo vía WhatsApp solo aplica al flujo WhatsApp.
- En el prepare, el frontend tampoco asigna `PROVINCIA_ID` en `paymentLocationPayload` (CartCheckoutView.tsx:6663-6692). El backend en el prepare ignora los IDs.
- **Fallo encadenado:** TERMINAL_ID (7014-7029) no tiene ningún respaldo. Arreglar solo la provincia haría que el error pasara a ser el de terminal.
- Descartado: pérdida de estado en Safari/ITP (el borrador está en localStorage) y diferencias de nombre o casing de la clave.
- Alcance: afecta a **todo pago Azul con envío nacional**.

## BD
- `dbo.PROVINCIA`: CODIGO_ID int IDENTITY, DESCRIPCION varchar(150), TIPO, ACTIVO. El catálogo está bien.

## Parche propuesto (persistir en el prepare, leer en el confirm)
1. **BD (la migración la aplica el dueño):** añadir a `APP_PAGO_INTENT_WEB` `PROVINCIA_ID int NULL, TERMINAL_ID int NULL, PROVINCIA varchar(150) NULL, TERMINAL varchar(150) NULL, DIRECCION varchar(500) NULL, NOTA varchar(500) NULL`. Actualizar los SP de guardado y lectura del intent.
2. **Backend:** añadir las propiedades a la entidad `Pago_Intent_Web` y a `CN_Pago_Intent_Web`, y rellenarlas en el prepare (5348).
3. **Backend confirm (6992-6993):** `FirstDigits(request.X_ID, pagoIntent?.X_ID)` para provincia y terminal. Usar también PROVINCIA, TERMINAL y DIRECCION del intent como base de los valores en bruto (6934-6990).
4. **Refuerzo:** en el prepare, rechazar con 400 en EnvioNacional si PROVINCIA_ID o TERMINAL_ID no son enteros > 0 (junto a 4637-4656). No se debe cobrar si el pedido no se puede materializar.
5. **Frontend:** asignar `PROVINCIA_ID` (y verificar `TERMINAL_ID`) en `paymentLocationPayload` del prepare. Es opcional reenviarlos en el confirm desde el borrador de localStorage.

Orden de despliegue: BD → backend → frontend. Hay que elegir la rama/worktree correcta (backend principal, backend-pedidos, backend-notificaciones, backend-eliminar).

## Tests de regresión
- Backend: confirm EnvioNacional sin IDs en el request y con IDs en el intent → crea el pedido.
- Backend: intent sin IDs → `respuesta=false` y el intent NO se marca CONFIRMADO.
- Backend: `ResolveProvinciaIdForPedidos` con nombre válido, con acento o casing distinto, con nombre inválido y con catálogo vacío. Hay que extraerlo a una clase testeable.
- Backend: el prepare rechaza EnvioNacional sin IDs válidos.
- Frontend (jest): `prepararPagoAzul` recibe PROVINCIA_ID y TERMINAL_ID numéricos en envío nacional.

## Recuperación del pago huérfano 261107182254372
- No existe reintento automático ni job de conciliación para intents PREPARED con pago aprobado.
- Consultar `APP_PAGO_INTENT_WEB` por ORDER_NUMBER=261107182254372 (se espera ESTADO PREPARED) y comprobar si se creó una `TIENDA_ORDEN` parcial.
- Hay que obtener la provincia y la terminal del cliente (dirección guardada o contacto directo).
- Opción A, después del fix: repetir el confirm con el mismo OrderNumber, Amount, AuthorizationCode e IDEMPOTENCY_KEY más los IDs, validando el hash y el monto.
- Opción B: el dueño crea el pedido a mano en el admin y marca el intent como CONFIRMADO.
- Los intents PREPARED que ya existen no tendrán IDs: el parche no los arregla de forma retroactiva.

## Antecedentes (recurrencia)
Este fallo ya se diagnosticó en mayo de 2026:
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-22-fix-azul-confirm-provincia-web|Plan 2026-05-22]]: enviar PROVINCIA, TERMINAL, PUNTO_ENTREGA y DIRECCION en el confirm.
- [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Planes/2026-05-26-plan-fix-envio-nacional-azul-ids|Plan 2026-05-26]]: hacer que los IDs sean la fuente canónica en el confirm, sin respaldo por texto, y usar el intent como respaldo de consistencia.

Hoy, ni el confirm envía esos campos ni `APP_PAGO_INTENT_WEB` tiene columnas de provincia o terminal. El plan del 05-26 suponía que el intent "ya guarda IDs", pero el esquema actual lo desmiente. Hay dos posibilidades: los planes nunca se implementaron del todo, o hubo una regresión (por ejemplo, al integrar los worktrees en 2.0.0). Hay que revisar el historial git de `CartCheckoutView.tsx` (confirmPayload) antes de parchear.

## Resultado del /devfix (2026-11-07)
Aprobado por el dueño, que pidió seguir el flujo /devfix. Descartó el reintento de la orden 261107182254372 y hará una prueba desde cero tras el despliegue.

**Historial:**
- Frontend: regresión. El PR #183 (`fc435d2`, 2026-05-27) enviaba los IDs, pero ese cambio se perdió en el merge `fa48001` (2026-09-14) y la versión 1.4.0 (`87bff36`) no lo recuperó.
- Backend: el intent nunca guardó el destino (el plan del 05-26 nunca se implementó). `63a05ef` (#177) solo endureció el confirm.

**Ramas y versiones (sin commit):**
- frontend: `development`, versión 1.4.3.
- backend: `fix/provincia-terminal-intent-azul` (desde development), versión 2.0.2.
- DataBaseMs: `fix/provincia-terminal-intent-azul` (desde master), versión 1.2.0.

**Cambios:**
- Frontend:
  - El prepare de envío nacional envía PROVINCIA_ID y TERMINAL_ID y bloquea el pago si no son enteros > 0.
  - El confirm agrega el destino desde el borrador de localStorage (`src/lib/azul-shipping-payload.ts`).
- Backend:
  - `CapaNegocio/EnvioNacionalIds.cs`.
  - El prepare rechaza el envío nacional sin IDs antes de cobrar y guarda el destino en el intent.
  - El confirm usa `ResolverCanonico`: **el intent es canónico**. El request solo cuenta si el intent no tiene IDs, y si hay discrepancia se registra como booleano en el diagnostic.
  - En envío nacional no hay fallback por texto.
  - `CD_Pago_Intent_Web` usa SQL parametrizado y una caché de soporte de columnas.
- BD:
  - `migrations/2026-11-07_app_pago_intent_web_destino_envio.sql`, idempotente, con ALTERs condicionados por OBJECT_ID y COL_LENGTH. Columnas nuevas: PROVINCIA_ID int, TERMINAL_ID int, PROVINCIA varchar(150), TERMINAL varchar(250), DIRECCION nvarchar(500), NOTA nvarchar(500).
  - Rollback **destructivo** en `rollbacks/`.

**Verificación:**
- Frontend: lint con 0 errores; typecheck OK; jest con 993 de 993 tests.
- Backend: 800 tests pasados, 0 fallidos, 11 omitidos (`Real_*`, que requieren BD).
- La migración no se ha probado contra una BD.
- QA: [[QA - fix-provincia-terminal-intent-azul]] APROBADO.
- Revisión de código: APROBADO tras corregir 1 hallazgo Mayor (el request tenía prioridad sobre el intent, lo que permitía cambiar a un destino más caro) y 3 menores.

**Pendiente (siguiente ciclo):**
- H-1: test de componente del rechazo en el prepare.
- Test de comportamiento del controlador para el confirm con IDs solo en el intent.

**PR (sin merge, sin atribución a Claude):**
- frontend: https://github.com/Kelor-Original-Clothing/frontend/pull/245 → development (commit `7a2c77d`).
- backend: https://github.com/Kelor-Original-Clothing/backend/pull/241 → development (commit `b8f3c5a`); depende de databasems#15.
- DataBaseMs: https://github.com/Kelor-Original-Clothing/databasems/pull/15 → master (commit `da21478`).

**Despliegue:** BD (migración, la aplica el dueño) → backend 2.0.2 → frontend 1.4.3. Los intents PREPARED anteriores no tienen IDs.

## Fuentes
RCA de backend-dev y frontend-dev, 2026-11-07, en modo solo lectura. Pendiente de confirmar con datos de la BD el valor exacto que llegó.
