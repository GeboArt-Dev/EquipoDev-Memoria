---
tags: [CheckIn, code-review]
veredicto: APROBADO CON OBSERVACIONES (cierre, ronda 7)
fecha: 2026-12-10
---

# CR - hallazgos ADR 040 a 042 (v0.5.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - hallazgos-adr-040-042-v0-5-1|Fix - hallazgos-adr-040-042-v0-5-1]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - hallazgos-adr-040-042-v0-5-1|QA - hallazgos-adr-040-042-v0-5-1]]

> Nota guardada por el orquestador: el code-reviewer trabaja en solo lectura y devolvió el contenido íntegro.

**Veredicto: APROBADO CON OBSERVACIONES.** 0 bloqueantes, 3 mayores, 4 menores. Condición antes del commit: resolver M-3 (versión 0.5.1). El orquestador decidió corregir también M-1, M-2, m-2, m-3 y m-4 dentro de la 0.5.1 (ronda 2).

## Verificación ejecutada
- `npx tsc --noEmit`: sin errores.
- `npx vitest run`: 258 archivos y 3677 pruebas en verde; 12 archivos y 99 pruebas omitidos (integración con BD, ya declarado en QA).
- Diff revisado: 24 archivos modificados más 2 tests nuevos de QA (`.claude/` ignorado).

## Bloqueantes
0 hallazgos bloqueantes detectados.

## Mayores
- **M-1** `src/app/api/punches/route.ts:99` y `src/lib/ui/punch-labels.ts:28`. Cualquier cliente autenticado puede enviar `deferred: true` sin selfie y saltarse la verificación facial (bucle de reintentos 422 y evidencia `FACE_MISMATCH`). El modo avión produce lo mismo, porque `punch-pad.tsx:102-104` encola y reenvía sin selfie.
  - Límites: siempre PENDING (`evaluate.ts:69,76`); sigue exigiendo consentimiento (`route.ts:88`); la nómina solo paga APPROVED; `clientId` solo da idempotencia; 72 h solo añade `DEFERRED_TOO_OLD`; `deferred` omite `CLOCK_SKEW` (`evaluate.ts:73`), así que la hora puede retrasarse hasta 72 h sin bandera.
  - Impacto: una suplantación cambia `FACE_MISMATCH` por una bandera de apariencia benigna; la aprobación masiva (`run-review.ts`, `runBulk`) no distingue banderas, y la etiqueta «Marcaje sin conexión» da por hecha la legitimidad.
  - Solución: bandera interna `DEFERRED_NO_DELAY` cuando `input.deferred && skewMs < 2 * 60_000`, incluida en `INTERNAL_FLAG`; etiqueta «Marca diferida sin foto: identidad no verificada»; valorar excluir `SELFIE_MISSING_OFFLINE` de `runBulk`.
- **M-2** `public/sw.js:9` y `public/sw.js:85-92`. Lista de exclusión que solo cubre `/admin`. El Network-First de navegación sigue guardando HTML autenticado de `/empleado/volantes`, `/empleado/volantes/[id]` (salario), `/marcar/permisos/*` y `/marcar/emergencia` (posibles datos de salud, ADR 039). SW con alcance `/` (`src/app/layout.tsx:48`); la caché no se borra al cerrar sesión.
  - Solución: lista de permitidas (`/marcar`, `/kiosk`, `/quiosco`), resto Network-Only con fallback a `OFFLINE_URL`; `checkin-pwa-v3`; test de sandbox para `/empleado/volantes/1` y `/marcar/permisos`.
- **M-3** `package.json:3` y `README.md:7`. Versión en 0.5.0 y README sin la entrada; incumple el DoD.

## Menores
- **m-1** `src/app/admin/nomina/actions.ts:1012-1015`. La nota Fix afirma «sin carrera con marcas nuevas», pero `/api/punches` y `/api/kiosk/punch` no toman el advisory lock de nómina. Una PENDING insertada entre el `count` y el commit, o una diferida que llega hasta 72 h después, cae en un periodo cerrado sin confirmar y no se puede decidir (`assertPeriodOpen`). Solución: corregir la nota y registrar como pendiente un aviso posterior al cierre (PENDING con `receivedAt > closedAt`).
- **m-2** `src/app/admin/nomina/actions.ts:1004-1008`. `pendingWhere` filtra por empresa y ventana, no por colaboradores del periodo. Solución: `employeeId: { in: <ids de payrollItem del periodo> }`.
- **m-3** `src/lib/auth/kiosk-device.ts:52`. `touchKioskLastSeen` se espera y lanza un `UPDATE` en cada verificación. Solución: `void` o corregir el texto.
- **m-4** (preexistente) `src/components/leave/logout-form.tsx:8` y `src/app/marcar/offline-queue.ts:13`. Al cerrar sesión no se borra `checkin:queue`, que no está ligada al colaborador: en un móvil compartido `flushQueue` envía las marcas de A con la sesión de B. Solución: borrar la cola al cerrar sesión o guardar `employeeId` por elemento y descartar las ajenas.

## Verificaciones conformes
- Selfies: `stripBiometrics` al guardar y leer; `purgeLegacySelfies` en `punch-pad.tsx:69` y `live-punch-card.tsx:126`; sin selfies en sessionStorage, IndexedDB ni CacheStorage.
- Banderas: `SELFIE_MISSING_OFFLINE` filtrada en `face-check.ts:93`; `/api/punches` (201 y 200 idempotente) y `/api/kiosk/punch` responden con `publicFlags`.
- En línea sin selfie sigue en 400; sin consentimiento, 403.
- Service worker: v1 borrada al activar; `/marcar` sigue interceptada.
- Cierre de nómina: validación de servidor; conteo, ids, update y auditoría en la misma transacción bajo el bloqueo; auditoría sin datos personales.
- lastSeenAt: `updateMany` filtra por `id`, `companyId`, `KIOSK` y `ACTIVE`; sin escritura entre empresas.
- No penalización (ADR 020 §2.5): ningún cálculo cambia.
- Tests suficientes para el alcance; faltan casos de M-1 y M-2.

## Ronda 2

**Veredicto: APROBADO CON OBSERVACIONES.** 0 bloqueantes, 1 mayor, 5 menores. tsc sin errores; vitest 259 archivos y 3708 pruebas en verde (99 de integración con BD omitidas). Resueltos M-1, M-2 (en su alcance), M-3, m-1, m-2, m-3; m-4 resuelto con regresión (M-4). `PURGE_PRIVATE_CACHE` no es abusable (mismo origen, idempotente) y falla bien sin SW; `void touchKioskLastSeen` sin rechazos sin capturar. El orquestador decidió corregir M-4 y m-5..m-9 en una ronda 3 antes del commit.

### Mayores
- **M-4** `src/components/leave/logout-form.tsx:12`: `clearPunchQueue()` corre antes del logout y borra marcas propias sin enviar (sin red o tras un 5xx), después de que la UI dijera «se enviará al reconectar». Sin red el logout falla y la sesión sigue, con la cola ya vacía. El borrado ya no aporta seguridad porque `readQueue(employeeId)` descarta lo ajeno. Solución: quitarlo, o `await flushQueue(employeeId)` y, si quedan marcas propias, impedir el cierre con «Tienes N marcas sin enviar; conéctate antes de cerrar sesión». Test de cierre con cola no vacía.

### Menores
- **m-5** `public/sw.js:16`, `60-61`: la purga al cerrar sesión no borra nada en la práctica; `/marcar` (nombre, empresa, sucursal, marcas de la semana, `employee.id`) sigue en caché y en un móvil compartido sin red se muestra el `/marcar` de A tras su cierre de sesión. Solución: en `message`, borrar también `CACHEABLE_PAGES` (conservar estáticos y `OFFLINE_URL`) y purgar también desde la página con `caches.open('checkin-pwa-v3')` si `controller` es null; ajustar el test.
- **m-6** `src/lib/punch/evaluate.ts:78`: `DEFERRED_NO_DELAY` también aplica cuando no se exige selfie; marcas legítimas de empresas sin selfie pasan a PENDING. Solución: condicionar a `selfieMissingOffline`; test con 30 s de retraso sin selfie requerida → APPROVED.
- **m-7** `src/lib/payroll/payroll-queries.ts:376`: el diálogo cuenta PENDING de toda la empresa y el servidor solo las del periodo; puede exigir nota que luego se descarta sin auditoría. Solución: mismo filtro por `employeeId` de los items del periodo en `getPeriodAlerts`.
- **m-8** `src/app/marcar/offline-queue.ts:28`, `36`: marcas heredadas sin `employeeId` se descartan sin aviso. Solución: aviso único «Se descartaron N marcas guardadas sin conexión de una versión anterior; avisa a tu supervisor».
- **m-9** `live-punch-card.tsx:191`, `punch-pad.tsx:108`: con `employeeId` nulo no se encola pero se muestra «guardado». Solución: mensaje de error en ese caso.

### Observación
- `kiosk-device.ts:53`: `after()` de `next/server` permitiría completar la telemetría tras la respuesta sin perderla en entorno sin servidor (opcional).

## Ronda 3

**Veredicto: APROBADO CON OBSERVACIONES.** 0 bloqueantes, 1 mayor (preexistente), 3 menores. tsc sin errores; vitest 263 archivos y 3730 pruebas en verde (99 de integración con BD omitidas). Resueltos M-4, m-5, m-6, m-7, m-8 y m-9 sin regresiones. El orquestador decidió corregir M-5 y m-10..m-12 en una ronda 4 antes del commit.

### Mayores
- **M-5 (preexistente)** `src/app/marcar/offline-queue.ts:127`: `res.status < 500` descarta cualquier 4xx. Con la sesión caducada (12 h, `token.ts:14`), al reconectar o al cerrar sesión un 401 borra la marca en silencio y el guardián deja salir. Solución: conservar sin respuesta, 5xx, 401 (cortando el bucle), 408 y 429; descartar solo 400 y 403 definitivos con aviso; `flushQueue` devuelve `{ sent, rejected, authExpired }`; textos «Tu sesión caducó; entra de nuevo para enviar N marcas guardadas» y «N marcas sin conexión fueron rechazadas; avisa a tu supervisor»; tests de cada caso y del guardián con 401.

### Menores
- **m-10 (preexistente)** `offline-queue.ts:62-69`, `:132`: `readQueue(null)` y `flushQueue(null)` reescriben la cola vacía; el comentario de la línea 65 dice lo contrario. Solución: salir sin escribir si no hay `employeeId`; test.
- **m-11** `offline-queue.ts:108`: `sendPunch` sin tiempo límite; con red intermitente el cierre de sesión queda en `busy`. Solución: `AbortSignal.timeout(10_000)`; test con `fetch` que no resuelve.
- **m-12 (WCAG 2.4.3)** `logout-form.tsx:46-62`: `aria-modal="true"` sin foco atrapado ni devuelto. Solución: devolver el foco al botón «Salir» al cerrar y quitar `aria-modal` o usar `inert` en el fondo.

### Observaciones
- `live-punch-card.tsx:133-135`, `punch-pad.tsx:75-77`: con aviso de heredadas y marcas enviadas en el mismo `sync` no se muestra el éxito.
- `offline-queue.ts:43`: «Se descartaron 1 marcas»; falta pluralización.

## Ronda 4

**Veredicto: CAMBIOS REQUERIDOS.** 1 bloqueante, 2 menores, 4 observaciones. tsc sin errores; vitest 264 archivos y 3754 pruebas en verde (99 de integración con BD omitidas). Resueltos M-5, m-10, m-11, m-12 y las observaciones de la ronda 3. QA ronda 4: APROBADO CON OBSERVACIONES, y señaló el mismo callejón (a).

### Bloqueantes
- **B-1** `src/app/marcar/offline-queue.ts:165`, `src/lib/pwa/logout-guard.ts:10`, `:17-18`: conservar el 403 `BIOMETRIC_CONSENT_REQUIRED` bloquea el cierre de sesión para siempre si el colaborador no consiente (tras `BIOMETRIC_WIPE` en `tx-lifecycle.ts:242` o al activarse `requireSelfieMobile`), con el texto falso «conéctate». En un móvil compartido la sesión de A queda abierta hasta 12 h y otro puede consentir y marcar como A (OWASP A07). Regresión de esta ronda. Solución: veredicto `consent` en `classify` y `consentBlocked` en `FlushResult`; el guardián no exige conexión si todo lo que queda es por consentimiento; texto «Tienes N marcas que no se pueden enviar sin tu consentimiento biométrico; acéptalo en Marcar para enviarlas.» con botón «Salir de todos modos» que conserva la cola; aviso en `buildSyncMessage`; tests.

### Menores
- **m-13** `logout-guard.ts:10`, `logout-form.tsx:46-49`: con sesión caducada el cierre se bloquea aunque cerrar sesión lleva a `/login`; no se purga la caché ni la cola de emergencias. Solución: no bloquear; botón «Entrar de nuevo» que hace el cierre confirmado y conserva la cola; test.
- **m-14** `offline-queue.ts:184`: sin respuesta el bucle sigue; con red colgada «Salir» espera N×10 s. Solución: cortar el bucle en el primer `null`; test con 3 marcas y una sola llamada.

### Observaciones
- Portal cautivo (preexistente, `offline-queue.ts:159`): un 200 con HTML cuenta como enviado; exigir JSON con `id`.
- ARIA (`logout-form.tsx:60,64`): `alertdialog` no modal con `role="alert"` interno se puede leer dos veces.
- Aceptar el consentimiento no relanza `sync` (`live-punch-card.tsx:140-147`, `punch-pad.tsx`).
- `AbortSignal.timeout` (`offline-queue.ts:139`): sin respaldo para Safari < 16.

## Ronda 5

**Veredicto: APROBADO CON OBSERVACIONES.** 0 bloqueantes, 1 mayor (preexistente), 1 menor (preexistente), 4 observaciones. tsc sin errores; vitest 265 archivos y 3778 pruebas en verde. Resueltos B-1, m-13, m-14 y las observaciones de la ronda 4; el guardián solo bloquea por red y siempre ofrece salir. `/api/punches` devuelve 201 y 200 idempotente con `id`; nunca 409. QA ronda 5: APROBADO CON OBSERVACIONES. El orquestador decidió corregir M-6, m-15 y la respuesta 409 de la ruta en una ronda 6.

### Mayores
- **M-6 (preexistente, agravado por el texto nuevo)** `logout-form.tsx:65-69`, `:102`; `logout-guard.ts:26`: sin red, «Salir de todos modos» envía la Server Action `logout`, que falla; la cookie httpOnly sigue y no hay aviso: la sesión de A queda abierta hasta 12 h en un móvil compartido (OWASP A07). Solución: envolver la acción en el cliente con `unstable_rethrow` y avisar «No se pudo cerrar la sesión sin conexión; sigue abierta en este dispositivo. Conéctate y pulsa Salir.»; test con `logout` rechazado.

### Menores
- **m-15 (preexistente)** `live-punch-card.tsx:201-205`, `punch-pad.tsx:115-119`: el marcaje en línea acepta un 200 con HTML (portal cautivo) como éxito y no encola. Solución: exigir `id` en el cuerpo y encolar si falta; test.

### Observaciones
- 409 en `offline-queue.ts:178` es código muerto; corregir «409 idempotente» en la nota Fix; si `findUnique` devuelve `null` tras P2002 la ruta responde 200 con `null` y la marca queda transitoria para siempre: responder 409.
- Veredicto `other` (404, 413) no avisa y se reintenta indefinidamente.
- Al entrar B se borran las marcas de A sin aviso; contar y avisar.
- Respaldo Safari < 16: la lectura del cuerpo queda sin límite.

## Ronda 6

**Veredicto: CAMBIOS REQUERIDOS, acotado a M-7.** tsc sin errores; vitest 266 archivos y 3792 pruebas en verde. Verificados M-6 (Server Action desde el cliente con `unstable_rethrow`, conforme a las guías de Next 16.4.5), m-15, el 409 `PUNCH_NOT_FOUND` y las observaciones de la ronda 5. QA ronda 6: RECHAZADO por el mismo defecto (D-1). Con M-7 corregido y probado, la revisión queda cerrada sin otra ronda completa.

### Mayores
- **M-7** `src/components/leave/logout-form.tsx:67-68`: `runLogout` vacía la cola de emergencias del ADR 039 y purga la caché antes de `await logout()`. Sin red, el cierre falla, la sesión sigue y los avisos de emergencia guardados se pierden en silencio; `use-emergency-queue.ts:29-31` pone el contador a 0 como si se hubieran enviado. Solución: vaciar la cola y purgar la caché solo si el cierre tiene éxito (o restaurar la cola si falla); test con `logout` rechazado (la cola se conserva) y con redirect (se vacía).

### Preexistente u observaciones
- **O-1** la caché privada se purga aunque el cierre falle; se resuelve con M-7.
- **O-2** `logout-guard.ts:28`: `LOGOUT_FAILED` dice «sin conexión» también tras un despliegue; texto neutro propuesto.
- **O-3** `logout-form.tsx:78-82`: `exitAnyway` no marca `busy`; doble pulsación envía dos `logout()` idempotentes.

## Cierre (ronda 7)

**Veredicto: APROBADO CON OBSERVACIONES.** Revisión acotada a M-7, O-1, O-2 y O-3. tsc sin errores; vitest 266 archivos y 3792 pruebas en verde (99 de integración con BD omitidas). La cola de emergencias y la caché solo se limpian cuando `logout()` resuelve o cuando `unstable_rethrow` relanza el redirect, nunca en el fallo; `unstable_rethrow` sigue primero en el `catch`, conforme a la guía local de Next. Texto `LOGOUT_FAILED` neutro; `busy` se marca y se libera en el fallo. Revisión de hallazgos ADR 040-042 (v0.5.1) cerrada.

- **O-4 (no bloqueante, a Pendientes)** `tests/qa-fix-051-ronda6.test.ts:62-71`: falta test de la liberación de `busy` en el fallo y de la doble pulsación de `exitAnyway`.
