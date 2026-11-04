---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# QA fix M-4: notificaciones e invitaciones de reseña con acceso por cuenta

Fecha: 2026-11-03. **Veredicto: APROBADO** (con un hallazgo Medio de SemVer para decisión del dueño y un hallazgo Medio fuera de alcance, `NotificationsHub`, que pasa a Pendientes).

Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - notificaciones-acceso-por-cuenta|Fix - notificaciones-acceso-por-cuenta]]. Origen: fila M-4 de la revisión del ADR 017 y sección 13 del [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 017 - pedidos-acceso-por-cuenta|ADR 017]]. Proyecto: [[KOC]].

Código: worktree `worktrees/backend-notificaciones`, rama `fix/notificaciones-acceso-por-cuenta`, base 027c636, sin commit. `git status`: `ClienteController.cs` y `README.md` modificados, test nuevo sin seguimiento. No se modificó código de producción ni se hizo commit, push o cambio de rama. La copia para la comprobación 5 vivió en el scratchpad y se borró.

## Ejecución y cifras reales

| Comando | Resultado |
|---|---|
| `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 0 falladas, **769 aprobadas, 11 omitidas** (las `Real_*` que necesitan BD), total 780, 1 min 3 s (coincide con el dev) |
| `tools/secretos/escanear-secretos.ps1 -Modo arbol` | 0 hallazgos |
| Mismo código con la guarda neutralizada (copia en scratchpad, solo `NotificacionesAccesoPorCuentaTests`) | **6 fallidas, 2 aprobadas** (coincide con el dev) |

## Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| Sin sesión (CLIENTE_ID de A o de B): `SESION_REQUERIDA`, sin datos, sin SP, sin SignalR, registro `SIN_SESION` sin el id, en los 5 endpoints | `SinSesion_CualquierClienteId_DenegacionCanonica_SinTocarDatos` | OK |
| Sesión caducada o solo cookie `CLIENTE_ID`: igual | `SesionCaducadaOSoloCookieClienteId_DenegacionCanonica` | OK |
| Sesión de A con el CLIENTE_ID de B: igual, registro `AJENO` | `SesionDeOtraCuenta_ConElClienteIdDeLaVictima_...` | OK |
| `CLIENTE_ID` o `clienteId` en la query con sesión propia: igual, registro `QUERY` | `IdentificadorEnLaQuery_DenegacionCanonica_...` | OK |
| Sesión propia, lecturas: el SP devuelve filas de A y B, solo salen las de A | `SesionPropia_Lecturas_DevuelvenSoloLasFilasDeLaCuenta_...` | OK |
| Mismo teléfono con otro formato resuelve a la cuenta | `SesionPropia_ClienteIdConFormatoDistintoDelMismoTelefono_...` | OK (ver B-1) |
| Sesión propia, mutaciones: se ejecutan con el cliente de la sesión y avisan solo a ese cliente | `SesionPropia_Mutaciones_SeEjecutanConElClienteDeLaSesion_...` | OK |
| Notificación de B con sesión de A: igual que una inexistente y sin aviso | `SesionPropia_NotificacionQueNoEsDeLaCuenta_RespondeComoSiNoExistiera` | OK (ver B-2) |

Los 4 primeros tests recorren los 5 endpoints y reportan todos los que incumplen, no solo el primero. Los casos de la consulta 1 (sin sesión, caducada, solo cookie, ajena, query, propia) están cubiertos. Las cuatro pruebas de denegación afirman `_llamadas.Count == 0` y `_avisos.Count == 0`, así que una denegación no toca datos ni dispara SignalR.

## Validaciones por punto

1. **Los 5 endpoints.** `DenegarPorCuenta` (`ClienteController.cs:4569-4592`) se llama como primera sentencia de cada acción (4605, 4638, 4673, 4693, 4713) y devuelve antes de cualquier seam. Orden: query con identificador, `EvaluarListado` (SinSesion, Ajeno), y solo con `Permitido` continúa. El `sub` sale de `PricingClientResolver.Resolve` (cookie `kelor_at_v1` o Bearer validados), nunca de la cookie `CLIENTE_ID`. Las lecturas añaden `EsPropietario` por fila (una fila sin CLIENTE_ID se descarta).
2. **Otras vías.** `grep` de los 5 nombres y de los `CN_*`/`CD_*` en todo el repo: solo `ClienteController` (los seams), `CN_Pedidos`, `CN_Tienda_Orden` y `CapaDatos`. No hay `[ActionName]`, `[Route]` ni rutas que los reexpongan (solo `MapRoute` genéricos); los 5 son `[HttpPost]` (antes de la guarda ya lo eran: 4600, 4633, 4668, 4688, 4708). Las únicas lecturas crudas `Request[...]` del controlador (línea 2904) son del flujo de activación por token, ajeno. `CLIENTE_REVIEW_INVITACION_DISPATCH_WEB` (4728) está protegido por `REVIEW_INVITE_DISPATCH_TOKEN` y no expone datos de cliente. Los emisores de SignalR restantes (`NotificationRealtimeDispatchService:153`, `ReviewInvitationDispatchService:118`) son tareas del servidor. Los tres SP de mutación filtran por `CODIGO_ID` y `CLIENTE_ID` (`CD_Pedidos.cs` ~783-789, ~831-836, ~873-880) y los dos de lectura por `CLIENTE_ID` exacto; ambas lecturas devuelven la columna `CLIENTE_ID`, así que el filtro por fila no vacía la lista de un usuario legítimo (SP de invitaciones verificado en DataBaseMs).
3. **Seams.** Los seis son campos `static` inicializados en la declaración con las mismas clases de negocio de antes, y las acciones los invocan sin comprobar null: en producción nunca son null mientras nadie los asigne (solo el test, `internal`). `NotificarCambioProvider` es el grupo de métodos de `NotifyClientChanged` (parámetro opcional `int?`); `MARCAR_TODAS` pasa `null`, equivalente al valor por defecto. `TestInitialize` guarda los seis originales y `TestCleanup` los restaura todos y libera la captura de registro. Riesgo residual bajo: estado estático mutable, seguro mientras MSTest no paralelice (no hay configuración de paralelismo).
4. **Contrato con el BFF** (solo lectura). `postLegacyCliente` (`src/server/account-client-bff.ts`) envía POST JSON con `CLIENTE_ID` en el cuerpo, nunca en la query, y reenvía la cabecera `cookie` completa (incluida `kelor_at_v1`). Los seis llamadores (`bootstrap`, `notifications`, `read`, `read-all`, `[id]`, `review-invitations`) usan `resolveAccountClientCode`, que sale de `ValidateJwt` (`cliente.codigo || claims.sub`). Con `SESION_REQUERIDA` (HTTP 200, `respuesta:false`, `data:[]`): las lecturas leen `Array.isArray(payload.data) ? ... : []`, `bootstrap` cuenta 0 y las mutaciones devuelven `ok:false` con el mensaje. Nada se rompe. Las rutas del BFF ya devuelven 401 sin sesión antes de llamar al backend.
5. **Tests fallarían con 027c636.** Confirmado: en una copia con `DenegarPorCuenta` devolviendo `null` y sin el filtro por fila, 6 de 8 fallan (las 4 de denegación con "5 de 5 endpoints incumplen", la de lecturas y la de formato) y pasan las 2 de conducta legítima. Con el 027c636 literal los tests ni compilan (no existen los seams), por eso la prueba equivalente es esta. 
6. **Suite y escáner.** Ver tabla de cifras.
7. **SemVer.** README 2.0.1 coherente: línea de versión, entrada de historial fechada, cláusula de alcance acotada (los 5 endpoints; lo que sigue abierto queda explícito). No hay otro manifiesto de versión del backend (el README es la fuente canónica; `AssemblyVersion` 1.0.0.0 no se usa). Ver H-1 sobre la clasificación.

## Hallazgos

### Bloqueantes
Ninguno.

### Medios
- **H-1 (decisión del dueño): clasificación SemVer.** La política del propio README (`README.md:7`) dice que cualquier cambio incompatible por seguridad distinto del 1.3.1 es MAYOR "como la 2.0.0". Estos 5 endpoints pasan de responder datos sin sesión a denegar sin sesión, el mismo tipo de cambio que la 2.0.0. La entrada 2.0.1 lo justifica como compatible porque el único consumidor conocido (el BFF) ya envía sesión. Si el dueño confirma que no hay consumidores externos (Q-08 sigue abierta) la 2.0.1 es defendible, pero hay que decirlo explícitamente en la política o subir a 3.0.0. No bloquea el código.
- **H-2 (fuera de alcance, a Pendientes): `NotificationsHub`.** `CapaPresentacionTienda/Hubs/NotificationsHub.cs:16-31, 45-61`: `Subscribe` toma el grupo de la cookie `CLIENTE_ID` (controlada por el cliente) o de la query `clientId`, no de la sesión JWT. `[Authorize]` (línea 8) no comprueba que el cliente sea el de la sesión, y `Startup.cs` no configura autenticación OWIN/JWT para SignalR (no se encontró ningún `UseCookie`/JWT en `Startup.cs`), por lo que no se puede afirmar qué principal ve `[Authorize]`. Quien se suscriba con el `CLIENTE_ID` de otra cuenta recibe sus avisos (ids de notificación y motivo, sin PII). `Startup.cs:39` además fija `EnableDetailedErrors = true`. Severidad Media por impacto bajo (solo metadatos) pero explotable con un teléfono adivinable. La corrección sería derivar el grupo del `sub` validado, igual que `DenegarPorCuenta`.

### Bajos / informativos
- **B-1:** `ClienteIdConFormatoDistinto` pasa la guarda, pero el controlador entrega al SP el `clienteId` del request tal cual y los SP comparan por igualdad exacta: con `809-555-1234` un usuario real vería lista vacía, no ajena (falla cerrado). El BFF envía el `sub`, así que no ocurre en el flujo real. Mejora opcional: pasar `sub` al SP en lugar del id del request. El test lo simula con un seam, no con el SP.
- **B-2:** `NotificacionQueNoEsDeLaCuenta` valida con un seam que reproduce el filtro del SP; la propiedad real descansa en el `WHERE CODIGO_ID + CLIENTE_ID` del SQL (verificado por lectura, no ejecutado).
- **B-3:** La equivalencia `cliente.codigo` (BFF) frente a `sub` (backend) depende de que ambos sean la misma clave de cuenta. Es la misma hipótesis del ADR 017 y falla cerrado (lista vacía), no abierto.
- **B-4:** Los demás endpoints de `ClienteController` sin sesión (búsqueda de perfil por CODIGO, direcciones, `CLIENTE_ELIMINAR_TIENDA_WEB`, `CLIENTE_ACTIVAR_TIENDA_WEB`) ya están listados en la sección 6 del fix. No se auditaron aquí; siguen abiertos y el README lo declara.

## Solo validable en staging

- Que el aviso SignalR llega al propio cliente tras `status_mark_read`, `status_mark_all_read` y `status_delete` (los tests sustituyen el notificador).
- Que una sesión real caducada devuelve `SESION_REQUERIDA` por IIS y que el BFF muestra el estado vacío sin errores en consola.
- Que `cliente.codigo` del `ValidateJwt` real coincide con el `sub` en cuentas antiguas (B-3), y que los SP reales devuelven la columna `CLIENTE_ID` poblada.
- Comportamiento de `NotificationsHub` con una cookie `CLIENTE_ID` ajena (H-2).

## Límites

Sin BD, sin IIS y sin staging: los SP se simularon con seams y se revisaron solo por lectura. Frontend solo leído.

# Ronda 2 (2026-11-03): R-1, R-2, S-1, S-3

**Veredicto ronda 2: APROBADO.** Sin bloqueantes. Se cierran H-1 (R-2) y B-1 (R-1). Quedan abiertos H-2 (`NotificationsHub`, fuera de alcance) y un hallazgo Bajo nuevo (N-1).

## Cifras

| Comando | Resultado |
|---|---|
| `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 0 falladas, **769 aprobadas, 11 omitidas**, total 780, 54 s |
| `escanear-secretos.ps1 -Modo arbol` | 0 hallazgos |

## Verificaciones

1. **Sin usos del `CLIENTE_ID` del request tras la guarda.** En el diff, los 5 endpoints llaman a `InvitacionesProvider(sub)`, `NotificacionesProvider(sub)`, `MarcarLeidaProvider(sub, …)`, `MarcarTodasLeidasProvider(sub, …)` y `EliminarNotificacionProvider(sub, …)`; los tres avisos usan `NotificarCambioProvider(sub, …)`. El `clienteId` del request solo se pasa a `DenegarPorCuenta` (comparación). El `sub` ya viene recortado con `Trim()`. Cumple.
2. **S-1 discrimina.** `SesionPropia_ClienteIdConFormatoDistinto…_AlSpLlegaElSubDeLaSesion` recorre los 5 endpoints con `809-555-1234`. Comprueba `_llamadas.Count == 1`, `StringAssert.Contains(_llamadas[0], ":" + A)` y además `IsFalse(Contains("809-555-1234"))`; y que cada aviso empiece por `A + ":"`. Con el código de la ronda 1 la cadena es `leida:809-555-1234:10`, que no contiene `:8095551234`, por lo que falla (coincide con la evidencia del dev, 5 de 5). No da falso positivo; el `Contains` con prefijo `:` solo se confundiría con un id que empiece por la cuenta A, inexistente en los fixtures. Límite menor: en las lecturas no hay avisos, así que ese bucle solo pesa en las mutaciones, que es donde aplica. S-3 (ELIMINAR con notificación ajena) está cubierta.
3. **Formato de datos reales** (BD de desarrollo, solo SELECT, sin imprimir la cadena ni datos personales). Comparación de `CLIENTE_ID` (recortado) con `CLIENTE.CODIGO` de cuentas activas (`ACTIVO=1`, 3460 códigos), con la clave de `ClaveCuenta` (solo dígitos si hay 6 o más; si no, texto en mayúsculas):

   | Tabla | Idéntico a un CODIGO activo | Solo coincide tras normalizar | Sin coincidencia |
   |---|---|---|---|
   | `APP_CLIENTE_NOTIFICACION_EVENTO_WEB` (6983 filas) | **6951** (227 ids distintos) | **0** | **32** (11 ids: 1 fila con cuenta inactiva, 31 sin cuenta) |
   | `APP_CLIENTE_REVIEW_INVITACION_WEB` | no existe en la BD de desarrollo (`Invalid object name`); no se pudo contar | | |

   Conclusión: no hay filas del segundo grupo, así que R-1 **no deja a ningún cliente sin sus notificaciones antiguas** en esta BD. Las 32 sin coincidencia son ids con formato de teléfono sucio (p. ej. con `+`, espacios, paréntesis o un carácter no numérico) o cuentas sin ficha activa: no eran alcanzables por una sesión antes ni ahora (el `sub` es el CODIGO). Nota sobre las "idénticas": 5382 de las 6951 son del CODIGO `1` (cuenta interna, no un teléfono) y 726 de `XMAYOR` (cuenta de mayorista); ninguna es un teléfono de 6+ dígitos, pero ambas coinciden por la clave de texto con el `sub` si alguna sesión lo usara, así que el comportamiento no cambia.
   - **Tabla de invitaciones:** como no existe en esta BD, la comprobación equivalente para invitaciones queda **solo validable en staging/producción** (el SP lee `dbo.APP_CLIENTE_REVIEW_INVITACION_WEB`, creada por la migración `2026-05-30_cliente_review_invitacion_email.sql` de DataBaseMs).
4. **Suite y escáner**: ver cifras.
5. **README.** `README.md:5` dice "Versión actual: 2.0.0 (… incluye el fix M-4)"; `grep -c "2\.0\.1"` = 0 (no queda ninguna mención); el historial solo tiene la entrada 2.0.0 con los 5 endpoints y el contrato público los incluye. Coherente con la política: un cambio incompatible por seguridad va en la MAYOR en preparación, no como parche. H-1 queda resuelto.

## Hallazgos de la ronda

- **N-1 (Bajo, informativo):** hay 32 filas de notificaciones con `CLIENTE_ID` en formato no canónico (sin cuenta activa equivalente). Son huérfanas y no se muestran a nadie; conviene limpiarlas o ignorarlas en una tarea aparte, sin urgencia.
- **H-2 (sigue abierto, fuera de alcance):** `NotificationsHub` (ver arriba). La corrección del grupo por `sub` queda en Pendientes (R-3 del dev).
- **Solo validable en staging:** el aviso SignalR real al grupo del `sub`; el conteo equivalente de la tabla de invitaciones; la existencia de la migración de invitaciones en cada entorno.

Límites: BD de desarrollo, solo SELECT; scripts de comprobación en el scratchpad (`fmt.ps1`, `q.ps1`), sin datos personales en este informe.
