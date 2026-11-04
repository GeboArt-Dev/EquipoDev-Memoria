---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: pendiente de QA y reviewer
fecha: 2026-11-03
---

# Fix: notificaciones e invitaciones de review sin sesión (M-4 del ADR 017)

- **Fecha**: 2026-11-03
- **Tipo**: Remediación Rápida (Bugfix, seguridad), integrado en la 2.0.0 (ver Ronda 2; en la ronda 1 era el parche 2.0.1)
- **Estado**: parche y tests listos; pendiente de QA y reviewer. Sin commit ni push.
- **Rama**: `fix/notificaciones-acceso-por-cuenta` (backend, worktree `worktrees/backend-notificaciones`), desde la feature del ADR 017 (027c636, PR #236 sin fusionar), cuyas clases reutiliza. Debe fusionarse después del #236.
- Origen: fila M-4 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - pedidos-acceso-por-cuenta|Revisión - pedidos-acceso-por-cuenta]]; ADR [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]].

## 1. Diagnóstico y Causa Raíz (RCA)

Cinco acciones de `ClienteController` (`CapaPresentacionTienda/Controllers/ClienteController.cs`, bloque de notificaciones e invitaciones) heredadas del flujo anterior al ADR 017 confiaban en el `CLIENTE_ID` del request y no pedían sesión:

- `CLIENTE_REVIEW_INVITACION_ESTADO_WEB` y `CLIENTE_NOTIFICACION_EVENTO_CONSULTA_WEB` devolvían `PEDIDO_CODIGO`, `PRODUCTO_CODIGO`, `CORREO`, eventos y estados de pedido de cualquier `CLIENTE_ID` (el teléfono, adivinable).
- `…_MARCAR_LEIDA_WEB`, `…_MARCAR_TODAS_LEIDAS_WEB` y `…_ELIMINAR_WEB` modificaban las notificaciones de la cuenta indicada. Además emitían el aviso en tiempo real (SignalR) a ese cliente.
- Causa: el ADR 017 cubrió los listados de pedidos (E-1 a E-8) y las revisiones lo anotaron como camino alternativo fuera de su alcance (los `CN_*` que usaban eran privados para el admin). Estas acciones son públicas y no pasaban por `PedidoAccesoPolicy`.
- Las sentencias SQL de las mutaciones ya filtraban por `CODIGO_ID` y `CLIENTE_ID` juntos, por lo que una notificación ajena no se modifica con el cliente de la sesión. El hueco era que el `CLIENTE_ID` lo ponía el llamador.

## 2. Parche Aplicado

Archivo: `CapaPresentacionTienda/Controllers/ClienteController.cs`.

- Guarda común `DenegarPorCuenta` (misma regla que E-3, `DenegarListado` de `TiendaController`):
  1. `ConsultaSegura.TieneIdentificadorEnQuery(Request)` => rechazo (`RegistroAcceso.Query`).
  2. `PedidoAccesoPolicy.EvaluarListado(CLIENTE_ID, sub)`: `SinSesion` => `RegistroAcceso.SinSesion`; `Ajeno` => `RegistroAcceso.Ajeno`.
  3. Toda denegación responde `DenegacionCanonica.ComoSesionRequerida()` sin tocar datos ni notificar por SignalR.
- El `sub` sale de la sesión JWT (`PricingClientResolver`, cookie `kelor_at_v1` o Bearer); la cookie `CLIENTE_ID` no cuenta.
- Lecturas: además filtran por fila con `PedidoAccesoPolicy.EsPropietario(fila.CLIENTE_ID, sub)` (una fila sin `CLIENTE_ID` se descarta).
- Mutaciones: la pertenencia ya la impone el SP (recibe `CODIGO_ID` y `CLIENTE_ID`). Con la guarda, el `CLIENTE_ID` es el de la sesión, así que una notificación ajena responde igual que una inexistente ("No se encontro la notificacion.") y no se avisa por SignalR. No hizo falta leer antes.
- Seams `internal static` para pruebas (`InvitacionesProvider`, `NotificacionesProvider`, `MarcarLeidaProvider`, `MarcarTodasLeidasProvider`, `EliminarNotificacionProvider`, `NotificarCambioProvider`); en producción llaman a las mismas clases de negocio de antes. Sin cambios de BD ni de firma pública.
- README del backend: (ronda 1: 2.0.1; ronda 2: integrado en la 2.0.0), entrada del historial y la frase "Ningún pedido, dirección, teléfono ni estado de pago se lee sin probar quién pregunta" se matiza: solo pedidos, estado de pago, notificaciones e invitaciones; no cubre las lecturas y escrituras por `CODIGO` de `Cliente/*` listadas abajo.

## 3. Test de Regresión Obligatorio

Archivo: `tests/KelorMVC.Tests/Services/NotificacionesAccesoPorCuentaTests.cs` (8 pruebas). Para cada uno de los 5 endpoints:

| Prueba | Comprueba |
|---|---|
| `SinSesion_CualquierClienteId_…` | sin sesión (con el CLIENTE_ID de A o de B): denegación canónica `SESION_REQUERIDA`, sin datos de cuentas, sin llamar a datos ni a SignalR, registro `SIN_SESION` sin el CLIENTE_ID |
| `SesionCaducadaOSoloCookieClienteId_…` | sesión caducada o solo cookie `CLIENTE_ID`: igual |
| `SesionDeOtraCuenta_…` | sesión de A con el CLIENTE_ID de B: igual, registro `AJENO` |
| `IdentificadorEnLaQuery_…` | `CLIENTE_ID` o `clienteId` en la query con la sesión propia: igual, registro `QUERY` |
| `SesionPropia_Lecturas_…` | el SP devuelve filas de A y B; solo salen las de A |
| `SesionPropia_ClienteIdConFormatoDistinto…` | `809-555-1234` resuelve a la cuenta 8095551234 |
| `SesionPropia_Mutaciones_…` | las tres mutaciones se ejecutan con el cliente de la sesión y avisan solo a ese cliente |
| `SesionPropia_NotificacionQueNoEsDeLaCuenta_…` | notificación de B con la sesión de A: misma respuesta que una inexistente y sin aviso |

**Evidencia de fallo previo** (se aplicaron solo los seams, que no cambian el comportamiento, y los tests; el controlador de 027c636 sin guarda): `dotnet test --filter NotificacionesAccesoPorCuentaTests` => Fallidas 6, aprobadas 2 (las dos que describen la conducta legítima que debe conservarse). Las cuatro pruebas de denegación fallaron en los 5 de 5 endpoints (`Assert.AreEqual failed. Expected:<False>. Actual:<True>`, es decir, respondían `respuesta:true` con los datos o ejecutaban la mutación). Las lecturas devolvían 2 filas (A y B) en lugar de 1. Tras el parche: 8 de 8 aprobadas.

## 4. Verificación de No-Regresión

- `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 769 aprobadas, 0 falladas, 11 omitidas (las `Real_*` que necesitan BD). Base: 761 y 11; +8 pruebas.
- Escáner `tools/secretos/escanear-secretos.ps1 -Modo arbol`: 0 hallazgos.
- Límites: no se probó contra IIS, staging ni la BD real (los SP se simulan con los seams); no se probó el aviso SignalR real.

## 5. Impacto en el frontend (solo lectura, sin cambios necesarios)

- Los llamadores son `app/api/account/bootstrap/route.ts`, `notifications/route.ts`, `notifications/read`, `notifications/read-all`, `notifications/[id]` y `review-invitations/route.ts`. Todos usan `postLegacyCliente` (`src/server/account-client-bff.ts`), que reenvía la cabecera `cookie` completa de la petición, incluida `kelor_at_v1`, y el `CLIENTE_ID` va en el cuerpo JSON (no en la query).
- Todos obtienen el `CLIENTE_ID` con `resolveAccountClientCode`: `cliente.codigo || claims.sub` de `ValidateJwt`, o el `sub` del JWT. Es la misma cuenta que el `sub` que valida el backend, y `ClaveCuenta` normaliza por dígitos, así que no cambia el resultado para una sesión válida.
- Con sesión caducada el backend responde `respuesta:false` con código `SESION_REQUERIDA` (HTTP 200): `notifications` y `review-invitations` leen `payload.data` (queda `[]`), `bootstrap` cuenta 0 sin romper, y las mutaciones devuelven `ok:false`. Antes la ruta del BFF ya exigía sesión (401), así que no cambia nada para el usuario.
- Pendiente de comprobar en staging: que el aviso en tiempo real por SignalR (`NotificationsHub`, grupo por `CLIENTE_ID`) sigue llegando tras una mutación propia.

## 6. Otros endpoints con el mismo patrón (a Pendientes, no corregidos)

Acciones de `ClienteController` que consultan o modifican por un identificador del request sin sesión:

| Acción | Patrón | Nota |
|---|---|---|
| `CLIENTE_BUSCAR_TIENDA_WEB(CODIGO)` y `CLIENTE_BUSCAR_WEB(CODIGO)` | devuelven nombre, correo, celular, dirección, fecha de nacimiento y precio de cualquier `CODIGO` | el frontend usa `Cliente/CLIENTE_BUSCAR_WEB` (`src/services/endpoints.ts`) |
| `CLIENTE_DIRECCIONES_TIENDA_CONSULTA_WEB(CODIGO)` y `…_BUSCAR_WEB(CODIGO)` | direcciones de cualquier cliente (aceptan GET) | usadas por `app/api/account/client/addresses` |
| `CLIENTE_DIRECCION_GUARDAR_MODIFICAR`, `CLIENTE_DIRECCIONES_TIENDA_ELIMINAR_WEB(id)` y `…_ACTIVAR_DESACTIVAR_WEB` | alta, cambio, borrado y predeterminada de direcciones por `CLIENTE_ID` o `id` del request | idem; hay que comprobar la pertenencia de la dirección a la sesión |
| `CLIENTE_ELIMINAR_TIENDA_WEB(CODIGO)` | elimina un cliente por `CODIGO` sin sesión | revisar si algún flujo lo usa; si no, `[NonAction]` |
| `CLIENTE_ACTIVAR_TIENDA_WEB(objeto)` | activa por objeto del request | la rama 1.3.1 (sin fusionar) lo retira |
| `NotificationsHub.Subscribe(clientId)` | el grupo de SignalR sale de la cookie `CLIENTE_ID` o de la query `clientId`, no de la sesión; permite escuchar avisos de otra cuenta (solo ids de notificación y motivo) | `[Authorize]` no comprueba que el cliente sea el de la sesión; no se revisó a fondo |

Las demás acciones revisadas (registro, OTP, baja, seguridad de perfil, recuperación de clave, WhatsApp) validan por OTP, token o sesión y no tienen este patrón; no se auditaron en profundidad en este fix.

## 7. Ronda 2 (2026-11-03, revisión de este fix: R-1, R-2, S-1, S-3)

Misma rama y worktree, sin commit. Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-notificaciones-acceso-por-cuenta|Revisión - fix-notificaciones-acceso-por-cuenta]].

| Hallazgo | Cambio |
|---|---|
| R-1 | Los 5 seams y `NotificarCambioProvider` reciben el `sub` de la sesión (ya recortado con `Trim`, igual que `SesionSub()`), no el `CLIENTE_ID` del request. Archivo: `ClienteController.cs`. Con una colisión de clave entre dos cuentas ya no se alcanza la otra. |
| S-1 | La prueba de formato distinto (`809-555-1234`) pasa a cubrir los 5 endpoints y comprueba sobre `_llamadas` que al SP llega `:8095551234` y no el texto del request, y que el aviso SignalR va al `sub`. |
| S-3 | La prueba de notificación ajena cubre también `ELIMINAR` (misma respuesta que una inexistente, sin aviso). |
| R-2 | README: se quita la 2.0.1; la versión sigue en 2.0.0. Los 5 endpoints entran en el "Contrato público" y en la entrada 2.0.0 como parte del fix M-4; la frase de garantía dice "con el fix M-4". |

**Evidencia de fallo previo (S-1)**: con la prueba nueva y el código de la ronda 1 falló en 5 de 5 endpoints, p. ej. `String 'leida:809-555-1234:10' does not contain string ':8095551234'`, `'todas:809-555-1234'`, `'eliminar:809-555-1234:10'`, `'invitaciones:809-555-1234'`, `'notificaciones:809-555-1234'`. Tras R-1: 8 de 8 aprobadas.

**Cifras**: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 769 aprobadas, 0 falladas, 11 omitidas (sin pruebas nuevas, solo ampliadas). Escáner `-Modo arbol`: 0 hallazgos.

**Formato del `sub`**: el `sub` del JWT es el `CODIGO` de la cuenta (el teléfono), el mismo valor que el BFF envía hoy como `CLIENTE_ID` (`cliente.codigo || claims.sub`), así que el SP recibe el mismo formato que antes para una sesión válida. No se pudo contrastar con los datos reales de `APP_CLIENTE_NOTIFICACION_EVENTO_WEB` (solo SELECT y sin BD en esta sesión): conviene un `SELECT` de comprobación de que `CLIENTE_ID` guardado coincide con `CODIGO` de las cuentas.

Pendiente fuera de esta ronda: S-2 (firma inválida y token `refresh` en la matriz), S-4 (helper compartido de la guarda), llevar R-1 a E-3, E-4 y E-5, y R-3 (`NotificationsHub`) a Pendientes.

Proyecto: [[KOC]]
