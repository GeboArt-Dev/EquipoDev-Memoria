---
tags: [CheckIn, fix]
---

# Fix - hallazgos ADR 040 a 042 (v0.5.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
Origen: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]] (C-7, F-3) y [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 042 - Antifraude Reforzado del Marcaje|ADR 042]] (§1.3 P-12, §2.12, D-1 aprobada por el dueño).

## Backend

### 4. Cierre de nómina con marcas PENDING (ADR 042 §2.12, D-1 blando)
- RCA: el cálculo cuenta solo marcas `APPROVED`; `getPeriodAlerts` listaba las `PENDING` (máx. 50) con `hasBlockingAlerts: false`; `closePayrollPeriodAction` no las miraba y, tras cerrar, `assertPeriodOpen` impide decidirlas (`PERIOD_CLOSED`). Resultado: horas restadas sin decisión humana.
- Cambio (sin migración):
  - `closePeriodSchema` gana `acknowledgePendingPunches` y `pendingNote` (máx. 500). `closePayrollPeriodAction` cuenta las `PENDING` de la ventana del periodo dentro de la transacción, ya con el bloqueo consultivo por empresa (que serializa solo contra otros cierres y decisiones de periodo; ver el límite de la Ronda 2, m-1). Si hay y falta la casilla o la nota trimada tiene menos de 5 caracteres, no cierra y devuelve `code: PENDING_PUNCHES_UNACKNOWLEDGED`, `pendingPunchesCount` y «Decide o confirma las N marcas en revisión antes de cerrar». La validación es del servidor.
  - Con confirmación y nota: cierra y registra `payroll.close.pending_ack` con `pendingCount`, `punchIds` (hasta 500, `idsTruncated`) y `note`. Sin pendientes: comportamiento y auditoría idénticos a antes. No bloquea el cierre ni cambia ningún cálculo.
  - `getPeriodAlerts.pendingPunchesCount` pasa a ser el total real (`count`); la lista sigue acotada a 50.
  - `ClosePeriodDialog`: nueva sección «Marcas en revisión sin decidir» (texto literal del ADR, casilla, `NoteField` 5-500, enlace a Asistencia, `text-sm`); el botón queda deshabilitado hasta confirmar. Si el servidor detecta pendientes que la pantalla no mostraba, el diálogo pide la confirmación al reintentar.
- Archivos: `src/app/admin/nomina/actions.ts`, `src/lib/payroll/payroll-validation.ts`, `src/lib/payroll/payroll-queries.ts`, `src/app/admin/nomina/[id]/close-period-dialog.tsx`, `src/app/admin/nomina/[id]/period-detail-view.tsx`.
- Tests: `actions.test.ts` (sin confirmación, nota corta/vacía/espacios, nota > 500, nota sin casilla → rechazado y sin cierre ni auditoría; con nota → cerrado y auditado con total e ids; > 500 pendientes → 500 ids y truncado; sin pendientes → igual que hoy y sin `pending_ack`), `devfix-023.test.ts` (total real), `surfaces-3a-ops.test.tsx` (sección del diálogo).
- Límite: los tests usan dobles de BD (convención del proyecto); no se ejecutó contra una BD real.

### 5. `Device.lastSeenAt` solo se escribía al vincular (ADR 040 C-7, F-3)
- RCA: ninguna ruta lo actualizaba tras `activate`, `enrollment`, `invitations` y `kiosk-otp`; «Última conexión» no reflejaba el contacto real.
- Cambio (sin migración): `verifyKioskDevice` (usado por `/api/kiosk/punch`, `/api/kiosk/session` y la página `/kiosk`) llama a `touchKioskLastSeen`: un `updateMany` condicional y atómico (`lastSeenAt` nulo o anterior a 60 s; por `id`, empresa, tipo KIOSK y `ACTIVE`), sin lectura previa, así que como mucho una escritura por minuto y dispositivo. Cuenta también el quiosco suspendido o con sucursal inactiva; no el revocado ni el inexistente. Un fallo de la escritura se registra con `console.warn` (solo el nombre del error) y no interrumpe la petición. `deactivate` pasa `{ touch: false }` porque revoca el dispositivo.
- Archivos: `src/lib/auth/kiosk-device.ts`, `src/app/api/kiosk/deactivate/route.ts`.
- Tests: `src/lib/employment/guards.test.ts` (condición de límite de 60 s, suspendido sí, revocado/inexistente no, fallo tolerado, sin `deviceId`).
- Pendiente (ADR 040 B3): el latido `/api/kiosk/heartbeat` no existe aún; cuando se implemente reutilizará `touchKioskLastSeen`.

### Verificación backend
`tsc --noEmit` sin errores; `vitest run` 257 archivos y 3669 pruebas en verde (12 archivos y 99 pruebas omitidos de antes); `npm run build` correcto.

## Frontend

### 1. Selfie sin cifrar en localStorage
- RCA: la cola offline de /marcar (`checkin:queue`) guardaba la selfie en claro, incumpliendo ADR 034 §6.1 y la Ley 172-13.
- Cambio: `offline-queue.ts` ya no persiste `selfie` ni `captureAttempt` (`stripBiometrics` en `enqueue` y `readQueue`); `purgeLegacySelfies()` limpia lo dejado por versiones anteriores y se ejecuta al cargar (`punch-pad.tsx`, `live-punch-card.tsx`). La cola de emergencias (ADR 039) no se tocó.
- Servidor (mínimo): `POST /api/punches` aceptaba solo con selfie y devolvía 400 SELFIE_REQUIRED, lo que haría perder la marca diferida (4xx no se reintenta). Ahora una marca `deferred` sin selfie se acepta con la bandera nueva `SELFIE_MISSING_OFFLINE` (bloqueante, estado PENDING; nunca aprobada ni rechazada). Es interna al revisor (`publicFlags`) y tiene etiqueta en `punch-labels.ts`. Una marca en línea sin selfie sigue dando 400.
- Tests: `offline-queue.test.ts` (no persiste imágenes, limpieza de heredadas, reenvío sin selfie), `evaluate.test.ts` (PENDING con la bandera), `punch-outcome.test.ts` (etiqueta).

### 2. Service worker cacheaba /admin
- RCA: la estrategia Network-First de navegación guardaba cualquier HTML 200, incluido /admin/*.
- Cambio: `public/sw.js` pasa a `checkin-pwa-v2`, no intercepta /admin ni /admin/* (Network-Only, /api/* ya lo era) y al activar borra de la caché las entradas /admin guardadas. /marcar sin cambios (pendiente de #20).
- Tests: `tests/qa-fix-051-sw-cache.test.ts` (ejecuta el SW en un sandbox; actualizado `qa-adr034-pwa-backend.test.ts` a v2).

### 3. Tarjeta Puntualidad con tendencia inventada
- RCA: `trend` fijo "+2.4% vs ayer" en `src/app/admin/page.tsx`.
- Cambio: se retira la línea de tendencia; el sparkline real con delta de ciclo se conserva (calcularla de verdad no era trivial).
- Tests: verificación en `tests/qa-fix-051-sw-cache.test.ts`.

## Ronda 2 (CR), frontend

### M-2. Service worker por lista de permitidas
- Rutas reales verificadas: `/kiosk` (`src/app/kiosk/page.tsx`) y `/quiosco` (reexporta `/kiosk`); no existen subrutas de quiosco. `/marcar` es la raíz del portal; `/marcar/permisos/*`, `/marcar/emergencia` y `/empleado/**` son privadas.
- `public/sw.js` pasa a `checkin-pwa-v3`: solo se guardan las navegaciones exactas a `/marcar`, `/kiosk` y `/quiosco` (y respuestas 200 sin redirección, para no guardar un `/login` como `/marcar`) más estáticos (`/_next/static/`, `/icons/`, `/fonts/`, extensiones de recurso) y `/offline-kiosk.html`. Cualquier otra navegación es Network-Only con fallback a `OFFLINE_URL` (incluye `/admin`, que antes no se interceptaba).
- Al activar se borran las cachés viejas y toda entrada no permitida. Al cerrar sesión, `LogoutForm` llama a `requestPrivateCachePurge()` (`src/lib/pwa/purge-private-cache.ts`), que envía `PURGE_PRIVATE_CACHE` por postMessage; el SW vacía las entradas no permitidas.
- Tests: `tests/qa-fix-051-sw-cache.test.ts` (sandbox: `/empleado/volantes/1`, `/marcar/permisos`, `/marcar/emergencia` no se guardan y sin red caen a offline; limpieza al activar; mensaje de purga) y `tests/qa-adr034-pwa-backend.test.ts` (v3).

### m-4. Cola de marcajes ligada al colaborador
- Cada elemento de `checkin:queue` guarda `employeeId` (no viaja al servidor). `readQueue(employeeId)` descarta y borra lo ajeno y lo heredado sin dueño; `flushQueue(employeeId)` solo envía lo propio y conserva lo propio sin red y lo encolado durante el envío. Mismo patrón que `emergency-queue`.
- `LogoutForm` (único punto de cierre; lo usan el portal y el admin) llama a `clearPunchQueue()`. `LivePunchCard` y `PunchPad` reciben `employeeId` (desde `portal-shell`); sin `employeeId` no se encola.
- Límite: las marcas encoladas antes de esta versión, sin `employeeId`, se descartan al primer arranque (no se pueden atribuir con seguridad).
- Tests: `src/app/marcar/offline-queue.test.ts` (ajeno descartado, null, heredado, flush solo propio, sin red, clear) y `tests/qa-adr038-complemento.test.ts` adaptado.

### Verificación frontend
`tsc --noEmit` sin errores; build correcto; `vitest run`: 3695 en verde y 1 fallo ajeno (`evaluate.test.ts`, bandera `DEFERRED_NO_DELAY` del otro dev, en curso).

## Ronda 2 (CR)
Origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - hallazgos-adr-040-042-v0-5-1|CR - hallazgos-adr-040-042-v0-5-1]] (APROBADO CON OBSERVACIONES). Parte backend; el service worker, el cierre de sesión y `offline-queue.ts` los cubre el frontend.

- **M-1 (marcas diferidas sin identidad verificada).**
  - `evaluate.ts`: bandera `DEFERRED_NO_DELAY` cuando `deferred` y el retraso entre `occurredAt` y `receivedAt` es menor de 2 min (`DEFERRED_MIN_DELAY_MS`). Es bloqueante (PENDING) e interna: se añadió a `INTERNAL_FLAG` de `face-check.ts`, así que `publicFlags` no la devuelve.
  - `punch-labels.ts`: `SELFIE_MISSING_OFFLINE` pasa a «Marca diferida sin foto: identidad no verificada»; `DEFERRED_NO_DELAY` a «Marca enviada como diferida sin retraso real: identidad no verificada».
  - Aprobación masiva: `review.ts` define `MANUAL_ONLY_FLAGS` y `requiresIndividualReview`; `runBulk` (con `bulkDeps.findMany` que ahora lee `flags`) excluye esas marcas del lote, aprueba el resto y devuelve `excluded`. Si todas están excluidas no escribe ni audita. `bulkSummary` y la acción de Asistencia informan «N excluidos (decídelos una a una: identidad no verificada)». El periodo cerrado se comprueba solo sobre las marcas elegibles.
  - Límite: la bandera no impide a un cliente falsificar `occurredAt` con 2 min o más de retraso; seguirá en PENDING por `SELFIE_MISSING_OFFLINE` y, con ella, fuera del lote.
  - Tests: `evaluate.test.ts` (0, 30 s y 119,9 s bloquean; 2 min no; no diferida no; oculta en `publicFlags`; etiquetas), `run-review.test.ts` (exclusión de ambas banderas, conteo, todo excluido sin escritura, sin banderas = 0, resumen).
- **m-2.** `closePayrollPeriodAction` obtiene dentro de la transacción los `employeeId` de los `payrollItem` del periodo y filtra `pendingWhere` con `employeeId: { in: ... }`, de modo que el conteo, los ids y la confirmación solo cubren a los colaboradores del periodo. Test: el `where` del conteo incluye ese filtro.
- **m-3.** Decisión: `verifyKioskDevice` lanza `touchKioskLastSeen` con `void` (sin esperar). Motivo: es telemetría de mejor esfuerzo, ya captura su error con `console.warn` y no debe sumar un viaje a la BD a cada marca. Riesgo asumido: en entorno sin servidor persistente una escritura puede perderse al terminar la petición; con el umbral de 60 s se reintenta en el siguiente contacto. Test: la verificación responde aunque la escritura no termine.
- **m-1 (corrección de la nota).** El bloqueo consultivo por empresa serializa solo contra otros cierres y decisiones de periodo; `/api/punches` y `/api/kiosk/punch` no lo toman. Por eso hay carrera: una marca PENDING insertada entre el conteo y el commit, o una diferida que llega hasta 72 h después de cerrar, queda en un periodo cerrado sin confirmar y no se puede decidir (`assertPeriodOpen`). Registrado en Pendientes: «aviso posterior al cierre de marcas PENDING con `receivedAt > closedAt`». No se cambió código.
- **M-3.** `package.json` y `package-lock.json` en 0.5.1; `README.md` con la entrada v0.5.1.
- Verificación: `tsc --noEmit` sin errores, `vitest run` en verde y `npm run build` (ver resumen de entrega).


## Ronda 3 (CR), backend

- **m-6.** `src/lib/punch/evaluate.ts`: `DEFERRED_NO_DELAY` solo se añade si la marca es diferida, llega con `selfieMissingOffline` y el retraso es menor de 2 min. Las marcas diferidas legítimas de empresas sin selfie requerida vuelven a APROBARSE. Tests en `evaluate.test.ts`: 30 s sin selfie requerida → APPROVED; con selfie requerida y sin foto → PENDING con `SELFIE_MISSING_OFFLINE` y `DEFERRED_NO_DELAY`; con 2 min o más solo `SELFIE_MISSING_OFFLINE`.
- **m-7.** Nueva función compartida `periodPendingPunchWhere` en `src/lib/payroll/pending-punches.ts` (empresa, estado PENDING, `employeeId` de los items del periodo y ventana local). La usan `getPeriodAlerts` (diálogo) y `closePayrollPeriodAction` (servidor), así que no pueden divergir. Test de coherencia `src/app/admin/nomina/pending-coherence.test.ts`: ambos generan el mismo `where`. `devfix-023.test.ts` ajustado para simular los items.
- Verificación: `tsc --noEmit` sin errores; `vitest run` 261 archivos y 3724 pruebas en verde (99 de BD omitidas); `npm run build` correcto. Sin commits, sin BD.

## Ronda 3 (CR), frontend

- **M-4.** `LogoutForm` (`employeeId` opcional; el portal lo pasa vía `EmployeeHeader`) ejecuta `checkQueueBeforeLogout` (`src/lib/pwa/logout-guard.ts`): `flushQueue` y, si quedan marcas propias, bloquea el cierre con un `alertdialog` «Tienes N marcas sin enviar; conéctate antes de cerrar sesión» y botón Cancelar (Escape también cierra). Ya no se llama `clearPunchQueue` (la cola propia queda vacía por el envío y lo ajeno lo descarta `readQueue`). El panel admin no pasa `employeeId`: no toca la cola ni la red. Se mantienen la limpieza de emergencias y la purga del SW, ahora solo tras confirmar el cierre.
- **m-5.** `sw.js`: `PURGE_PRIVATE_CACHE` ejecuta `purgeSession` (borra también /marcar, /kiosk, /quiosco; quedan estáticos y `OFFLINE_URL`). `requestPrivateCachePurge` envía el mensaje si hay `controller` y, si no, purga directo `checkin-pwa-v3`. Quiosco: el logout solo hace `destroySession` (la sesión de dispositivo del quiosco es otra cookie y no se toca); si comparten navegador, el quiosco pierde solo la página cacheada y la vuelve a guardar en su siguiente carga con red (sin red cae a la página sin conexión).
- **m-8.** `readQueue`/`purgeLegacySelfies` anotan las marcas sin `employeeId` que borran; `takeLegacyDiscardNotice()` devuelve una sola vez «Se descartaron N marcas guardadas sin conexión de una versión anterior; avisa a tu supervisor» y se muestra en `live-punch-card` y `punch-pad`.
- **m-9.** Sin `employeeId` y sin red ambos componentes muestran «No se pudo guardar sin conexión; inténtalo con internet.» (error) en vez del aviso de guardado.
- Tests: `tests/qa-fix-051-ronda3-frontend.test.ts` (cierre con cola con red, sin red, 5xx y admin; purga con y sin controller; heredadas; m-9), `qa-fix-051-sw-cache.test.ts` ajustado; el test viejo de `LogoutForm` en `qa-fix-051-ronda2.test.ts` se sustituyó. Sin DOM en vitest: el diálogo se verifica por la lógica pura, no por render interactivo.
- Verificación: `tsc` sin errores; vitest 261 archivos y 3724 pruebas en verde; `npm run build` correcto. Sin commits, sin BD.

## Ronda 4 (CR)

- **M-5.** `flushQueue(employeeId)` devuelve `{ sent, rejected, authExpired }` y clasifica `/api/punches`: 2xx con `id` y 409 cuentan como enviadas (corrección ronda 6: la ruta no devolvía 409 en el reintento idempotente; solo lo hace ahora si la marca original ya no existe, y el cliente lo trata como enviado); sin respuesta, 5xx, 408 y 429 se conservan; 401 conserva todo, marca `authExpired` y corta el bucle; 400 y 403 definitivos se descartan y se cuentan como rechazadas. Excepción deliberada: el 403 `BIOMETRIC_CONSENT_REQUIRED` se conserva porque el colaborador puede dar el consentimiento y reintentar. Textos: «Tu sesión caducó; entra de nuevo para enviar N marcas guardadas» y «N marcas sin conexión fueron rechazadas; avisa a tu supervisor». `buildSyncMessage` los compone para `live-punch-card` y `punch-pad`; el guardián de cierre (`logoutBlockText`) bloquea con el texto de sesión caducada.
- **m-10.** `readQueue(null)` y `flushQueue(null)` salen sin leer ni escribir; comentario corregido y test del quiosco ajustado (antes documentaba el borrado).
- **m-11.** `sendPunch` usa `AbortSignal.timeout(10_000)`; un envío colgado cuenta como sin red y conserva la marca.
- **m-12.** Se quitó `aria-modal`: el aviso es una tarjeta inferior que no atrapa foco ni bloquea la página, y `inert` sobre el resto del documento exigiría manipular nodos ajenos al componente. Al cerrar (Cancelar o Escape) el foco vuelve al botón «Salir» que lo abrió.
- **Observaciones.** El éxito se une al aviso de heredadas en un solo mensaje; pluralización «1 marca» / «N marcas» en todos los avisos.
- Tests: `tests/qa-fix-051-ronda4-queue.test.ts` (nuevo), `offline-queue.test.ts`, `qa-fix-051-ronda3-*`, `qa-adr038-complemento.test.ts` ajustados.
- Verificación: `tsc` sin errores; vitest 264 archivos y 3754 pruebas en verde (99 de BD omitidas); `npm run build` correcto. Sin commits, sin BD.

## Ronda 5 (CR)

Principio: el guardián de cierre de sesión solo bloquea cuando esperar sirve de algo, es decir, cuando las marcas propias no se enviaron por falta de red o error transitorio (sin respuesta, 5xx, 408, 429 o un 2xx que no es de la API). En cualquier otro caso deja salir y conserva la cola ligada al `employeeId`. Esto sirve al objetivo de no perder marcas: la cola nunca se borra al salir (solo si entra otro colaborador en el mismo navegador, diseño de la ronda 1, y el aviso lo dice) y el móvil nunca queda atrapado, porque incluso el bloqueo por red ofrece «Salir de todos modos (las marcas se enviarán cuando vuelvas a entrar)».

- **B-1:** `classify` devuelve el veredicto `consent`; `FlushResult` suma `consentBlocked` y `transient`. `checkQueueBeforeLogout` devuelve `{ ok:false, kind: "network" | "consent" | "expired", left }`. Consentimiento pendiente: «Tienes N marcas que no se pueden enviar sin tu consentimiento biométrico; acéptalo en Marcar para enviarlas.» con «Salir de todos modos». También sale en `buildSyncMessage` (tono advertencia).
- **m-13:** sesión caducada ya no bloquea: aviso con «Entrar de nuevo», que hace el cierre confirmado (purga de caché y emergencias) y redirige a `/login`; la cola se conserva.
- **m-14:** el primer envío sin respuesta corta el bucle y cuenta todo lo restante como transitorio (3 marcas, una sola llamada).
- **Portal cautivo:** solo cuenta como enviada una respuesta 2xx con JSON con `id`, o un 409; el resto de 2xx se conserva como transitorio.
- **ARIA:** `LogoutNotice` (alertdialog no modal) con `aria-labelledby` y `aria-describedby`, sin `role="alert"` interno. Los tres avisos añaden el límite: «Las marcas quedan guardadas en este navegador; si otro colaborador entra aquí, se borrarán.»
- **Consentimiento:** `handleConsentAccepted` de `live-punch-card.tsx` y `punch-pad.tsx` relanza `sync`.
- **AbortSignal.timeout:** respaldo con `AbortController` y `setTimeout` (limpiado al responder) para Safari < 16.
- **Código:** `src/app/marcar/offline-queue.ts`, `src/lib/pwa/logout-guard.ts`, `src/components/leave/logout-form.tsx`, `live-punch-card.tsx`, `punch-pad.tsx`. Tests nuevos: `tests/qa-fix-051-ronda5.test.ts`; ajustados los de rondas 3 y 4, `offline-queue.test.ts` y `qa-adr038-complemento.test.ts` (los mocks 2xx ahora traen `id`).
- **Verificación:** tsc sin errores; vitest 265 archivos y 3778 pruebas en verde (99 de integración omitidas); build correcto. README (0.5.1) actualizado.

## Ronda 6 (CR)

- **M-6:** `LogoutForm` ya no usa la acción nativa del formulario; todos los botones de salida (Salir, «Salir de todos modos», «Entrar de nuevo», panel admin) llaman a `logout()` desde el cliente. Si falla, tras `unstable_rethrow` (relanza redirect y notFound) se muestra «No se pudo cerrar la sesión sin conexión; sigue abierta en este dispositivo. Conéctate y pulsa Salir.» (`role="alert"`).
- **m-15:** `live-punch-card.tsx` y `punch-pad.tsx` exigen `id` en el cuerpo (`hasPunchId`); un 2xx sin él se trata como sin respuesta: se encola con el aviso de guardado sin conexión, o error de m-9 sin `employeeId`.
- **/api/punches:** P2002 con `findUnique` nulo responde 409 `PUNCH_NOT_FOUND` (antes 200 con `null`); el cliente ya lo da por enviado.
- **Observaciones:** veredicto `other` (404, 413) cuenta en `FlushResult.other` y avisa con tono advertencia («N marcas guardadas no se pudieron enviar; avisa a tu supervisor»); las marcas ajenas descartadas al entrar otro colaborador se cuentan y salen en el aviso único («Se descartaron N marcas guardadas de otro colaborador en este dispositivo; avisa a tu supervisor»); en el respaldo Safari < 16 el temporizador sigue vivo tras recibir cabeceras y cubre la lectura del cuerpo.
- **Tests:** `tests/qa-fix-051-ronda6.test.ts` (nuevo), `qa-fix-051-punches-deferred.test.ts`, `qa-fix-051-ronda3-logout-dialog.test.ts` y `qa-fix-051-ronda5.test.ts` ajustados.
- **Verificación:** tsc sin errores; vitest 266 archivos en verde (99 de BD omitidas); build correcto. README (0.5.1) actualizado. Sin commits, sin BD.

## Ronda 7 (CR)

- **M-7 / O-1:** `runLogout` ya no vacía la cola de emergencias (ADR 039) ni purga la caché privada antes de `logout()`. La limpieza se ejecuta solo en el éxito: justo antes de relanzar el redirect que `unstable_rethrow` propaga (o si `logout()` resuelve). Si el cierre falla (TypeError), la cola y la caché quedan intactas. `isRedirectError` no figura en las guías locales de Next 16, por eso se usa `unstable_rethrow`.
- **O-2:** `LOGOUT_FAILED` = «No se pudo cerrar la sesión; sigue abierta en este dispositivo. Revisa la conexión y pulsa Salir.»
- **O-3:** `exitAnyway` marca `busy` (y lo libera si el cierre falla) para evitar la doble pulsación.
- **Código:** `src/components/leave/logout-form.tsx`, `src/lib/pwa/logout-guard.ts`. **Tests:** `tests/qa-fix-051-ronda6.test.ts` (rechazo: cola y purga intactas; redirect y éxito: se vacía y se purga; texto nuevo).

## Entrega

Commit `4c0df83` en `development` (2026-12-10), autorizado por el dueño. Sin migración. Merge a main y despliegue: no autorizados.
