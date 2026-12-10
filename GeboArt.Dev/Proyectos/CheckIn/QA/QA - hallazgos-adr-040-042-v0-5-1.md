---
tags: [CheckIn, qa]
veredicto: APROBADO
ronda: 3
fecha: 2026-12-10
---

# QA - hallazgos ADR 040 a 042 (v0.5.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix validado: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - hallazgos-adr-040-042-v0-5-1|Fix - hallazgos-adr-040-042-v0-5-1]]

**Veredicto: APROBADO.** Sin defectos bloqueantes ni mayores.

## Verificación por punto

| # | Criterio | Evidencia | Resultado |
|---|----------|-----------|-----------|
| 1a | La cola no persiste selfie ni `captureAttempt`; limpia heredadas al cargar | Revisión de `offline-queue.ts` (`stripBiometrics` en `enqueue` y `readQueue`, `purgeLegacySelfies` llamada en `sync` de `punch-pad.tsx` y `live-punch-card.tsx`); `offline-queue.test.ts` (5 casos: no persiste, descarta heredada, purga y conserva la marca, no escribe sin selfies, reenvío sin selfie) | OK |
| 1b | Diferida sin selfie: 201, PENDING + `SELFIE_MISSING_OFFLINE`, sin `selfieKey`, sin subida, nunca 400 | Test nuevo `tests/qa-fix-051-punches-deferred.test.ts` (ruta real con dobles de BD): diferida con geocerca OK y fuera de geocerca → siempre PENDING; sin `biometricRecheck` | OK |
| 1c | En línea sin selfie sigue rechazada | Mismo archivo: `deferred:false` y `deferred` omitido → 400 `SELFIE_REQUIRED`, no se crea marca | OK |
| 1d | La bandera no se muestra al colaborador | `INTERNAL_FLAG` en `face-check.ts` incluye `SELFIE_MISSING_OFFLINE`; respuesta 201 y 200 idempotente (P2002) devuelven `flags: []` y `review: true`; etiqueta solo para revisor en `punch-labels.ts` (`punch-outcome.test.ts`) | OK |
| 1e | Límites intactos: sin consentimiento → 403; sucursal sin exigencia de selfie → sin bandera y APPROVED | Mismo archivo | OK |
| 1f | Cola de emergencias (ADR 039) sin cambios | `git status`: ningún archivo de `src/app/marcar/(leave)/` ni `permisos-card.tsx` modificado; suites ADR 039 en verde | OK |
| 2 | `sw.js`: /admin y /admin/* Network-Only, /api/* Network-Only, purga /admin al activar, caché v2 | `tests/qa-fix-051-sw-cache.test.ts` (ejecuta el SW en sandbox): `/admin`, `/admin/nomina`, `/admin/empleados/123` sin `respondWith`; `/api/*` igual; `/marcar` sigue interceptada; activación borra solo entradas /admin y la caché v1; `qa-adr034-pwa-backend.test.ts` actualizado a v2 | OK |
| 3 | Dashboard sin «+2.4% vs ayer» | Diff de `src/app/admin/page.tsx` (sin `trend`); test que verifica ausencia de `+2.4%` y `vs ayer`; sparkline real conservado | OK |
| 4 | Cierre de nómina con PENDING | `actions.test.ts`: sin confirmación, nota vacía/corta/espacios, nota > 500, nota sin casilla → rechazo `PENDING_PUNCHES_UNACKNOWLEDGED` sin cierre ni auditoría; con confirmación y nota 5-500 → cerrado y auditado `payroll.close.pending_ack` (total e ids, truncado a 500); sin pendientes → igual que antes y sin `pending_ack`. Revisión del código: validación en servidor, conteo dentro de la transacción tras el bloqueo consultivo, sin tocar cálculos (invariante de no penalización intacta). `devfix-023.test.ts` (total real) y `surfaces-3a-ops.test.tsx` (diálogo) en verde | OK |
| 5 | `Device.lastSeenAt` | `guards.test.ts`: escritura condicional atómica (nulo o > 60 s, límite exacto), suspendido sí, revocado/inexistente no, sin `deviceId` no, fallo de escritura tolerado con `console.warn`; `deactivate` usa `{ touch: false }`; `qa-devfix-022-qa.test.tsx` y `qa-kiosk-api.test.ts` en verde | OK |

## Resultados de las suites

| Suite | Resultado |
|-------|-----------|
| `tsc --noEmit` | Sin errores |
| `vitest run` (ejecutado 2 veces consecutivas) | 258 archivos y 3677 pruebas en verde; 12 archivos y 99 pruebas omitidos (integración con BD) en ambas corridas |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto |

Intermitencias reportadas por los devs (Device/deactivate y `nomina/actions.test.ts`): no se reprodujeron en 2 corridas completas consecutivas con el árbol estable; `qa-devfix-022-qa.test.tsx`, `qa-kiosk-api.test.ts` y `actions.test.ts` pasan. La causa más probable es la edición concurrente de los dos devs sobre los mismos archivos, no un defecto de las pruebas.

Pruebas añadidas por QA: `tests/qa-fix-051-punches-deferred.test.ts` (8 casos, ruta `/api/punches`).

## Bugs encontrados

Ninguno bloqueante.

Observaciones (sin impacto en el veredicto):
1. Los 12 archivos de integración con BD se omiten (necesitan una BD desechable con su variable de entorno); no se ejecutaron ni se tocó la BD local `checkin`. Los puntos 4 y 5 solo están verificados con dobles de BD (límite ya declarado en la nota Fix). Recomendado ejecutarlos contra una BD desechable antes del despliegue.
2. Una marca diferida con selfie perdida queda PENDING para revisión humana: es el comportamiento acordado; el revisor ve la etiqueta «Marcaje sin conexión: no se tomó la foto de verificación».
3. README: no se modificó en esta validación (el encargo solo pedía la nota QA); el orquestador debe subir la versión a 0.5.1 y registrar el cambio.


## Ronda 2

**Veredicto final: APROBADO.** Sin defectos bloqueantes ni mayores.

| Punto | Evidencia | Resultado |
|-------|-----------|-----------|
| M-1 | `evaluate.ts`: `DEFERRED_NO_DELAY` (diferida con retraso < 2 min), bloqueante (PENDING), incluida en `INTERNAL_FLAG`, no llega al colaborador (test nuevo de ruta: 201, `flags: []`, `review: true`). `runBulk` excluye `SELFIE_MISSING_OFFLINE` y `DEFERRED_NO_DELAY`, aprueba el resto y devuelve `excluded`; `bulkSummary` y la acción de Asistencia informan los excluidos. Etiquetas nuevas en `punch-labels.ts`. `evaluate.test.ts` y `run-review.test.ts` en verde | OK |
| M-2 | `sw.js` v3: solo `/marcar` exacta, `/kiosk`, `/quiosco` y estáticos; `/empleado/**`, `/marcar/permisos/*`, `/marcar/emergencia`, `/admin`, `/login` Network-Only con fallback offline; activación borra lo no permitido; `PURGE_PRIVATE_CACHE` vacía lo privado; `/api` sin interceptar. Añadido: redirección no se guarda, 200 directo sí, barra final no abre rutas privadas | OK |
| m-4 | `readQueue(employeeId)` descarta y borra lo ajeno y lo heredado; `flushQueue` solo envía lo propio; `LogoutForm` llama a `clearPunchQueue`, `clearEmergencyQueue` y la purga del SW (test nuevo). `employeeId` no viaja al servidor (`sendPunch`) | OK |
| m-2 | `pendingWhere` con `employeeId: { in: <payrollItem del periodo> }` dentro de la transacción; test del `where` en `actions.test.ts` | OK |
| m-3 | `void touchKioskLastSeen(...)` en `verifyKioskDevice`; `deactivate` con `touch: false`; test de respuesta sin esperar la escritura | OK |
| M-3 | `package.json` y `package-lock.json` (raíz y paquete) en 0.5.1; entrada del README coincide con el código (SW v3 por lista de permitidas, purga al cierre de sesión, cola vaciada al cerrar sesión). Omitía que la cola queda ligada al colaborador: añadida una línea al README | OK |
| Regresión ronda 1 (puntos 1 a 5) | Selfies fuera de la cola, SW sin /admin, Puntualidad sin tendencia, cierre con PENDING, `lastSeenAt`: sus tests siguen en verde y sin cambios de comportamiento | OK |

### Suites
| Suite | Resultado |
|-------|-----------|
| `tsc --noEmit` | Sin errores |
| `vitest run` (2 corridas) | 259 archivos y 3708 pruebas en verde; 12 archivos y 99 pruebas omitidos (integración con BD) en ambas. El fallo de `evaluate.test.ts:58` ya no ocurre |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto |

Pruebas añadidas: `tests/qa-fix-051-ronda2.test.ts` (4: SW con redirección, 200 directo, barra final; `LogoutForm`) y 2 casos en `tests/qa-fix-051-punches-deferred.test.ts` (`DEFERRED_NO_DELAY` por la ruta real y su ausencia con retraso de 1 h). No se tocó la BD `checkin`.

### Respuesta sobre las marcas heredadas (m-4)
Descartar las marcas sin `employeeId` solo pierde marcas legítimas en un caso: un móvil con la cola sin reenviar justo antes de actualizar a 0.5.1. La cola se vacía al recuperar conexión (`flushQueue` al cargar y en el evento `online`), así que el volumen esperado es muy bajo. El cliente no puede contarlas: viven en el `localStorage` de cada dispositivo y el servidor no las ve; el impacto exacto no es medible. La pérdida es silenciosa. Recomendado: aviso a los colaboradores o corrección manual por Gestión Humana al desplegar.

### Observaciones (sin impacto en el veredicto)
1. La carrera posterior al cierre de nómina (m-1 del CR) sigue como pendiente registrado, sin código.
2. El README canónico de la bóveda (`Proyectos/CheckIn/README.md`) no menciona 0.5.1; solo se actualizó el README del repo. Falta sincronizarlo.
3. Los puntos 4 y 5 siguen verificados solo con dobles de BD; ejecutar los 12 archivos de integración contra una BD desechable antes del despliegue.
4. La bandera no impide falsificar `occurredAt` con 2 min o más de retraso; queda cubierta por `SELFIE_MISSING_OFFLINE` y la exclusión del lote.


## Ronda 3

**Veredicto final: APROBADO.** Sin defectos bloqueantes ni mayores.

| Punto | Evidencia | Resultado |
|-------|-----------|-----------|
| M-4 | `logout-guard.ts`: `flushQueue(employeeId)` y, si quedan marcas propias, bloquea; `LogoutForm` ya no llama a `clearPunchQueue`. Con red: cola vacía y cierra; sin red: bloquea y conserva 2 de 2; 5xx (503): bloquea y conserva; admin (sin `employeeId`): no toca cola ni red. Render del diálogo (test nuevo `qa-fix-051-ronda3-logout-dialog.test.ts`): `role="alertdialog"`, `aria-modal`, `aria-labelledby`, `role="alert"`, mensaje exacto (singular y plural), botón Cancelar con objetivo táctil de 44 px; sin bloqueo no hay diálogo. Escape y Cancelar cierran (revisión de código) | OK |
| m-5 | `purgeSession` en `sw.js` borra `/marcar`, `/kiosk`, `/quiosco` y lo privado; quedan estáticos y `OFFLINE_URL`. Sin `controller` la página purga `checkin-pwa-v3` directo (test: borra las 4 rutas, conserva estático y página offline). `logout` solo hace `destroySession` (no toca la sesión de dispositivo del quiosco); el quiosco sigue operando: pierde solo la página cacheada y la regraba con red, sin red cae a la página offline | OK |
| m-6 | `evaluate.ts:78`: `DEFERRED_NO_DELAY` exige `deferred && selfieMissingOffline && skew < 2 min`; tests: sin selfie requerida y 30 s → APPROVED; con selfie requerida → PENDING con ambas banderas; 2 min o más → solo `SELFIE_MISSING_OFFLINE` | OK |
| m-7 | `periodPendingPunchWhere` única, usada por `getPeriodAlerts` y `closePayrollPeriodAction`; `pending-coherence.test.ts` verifica el mismo `where` | OK |
| m-8 | `takeLegacyDiscardNotice` devuelve el aviso una sola vez (lectura y migración de selfies) y se muestra en `live-punch-card` y `punch-pad`; sin heredadas no hay aviso | OK |
| m-9 | Sin `employeeId` no se encola y ambos componentes muestran «No se pudo guardar sin conexión; inténtalo con internet.» en lugar del aviso de guardado | OK |
| Regresión rondas 1 y 2 | Todas sus pruebas siguen en verde (selfies fuera de la cola, SW v3 por lista de permitidas, `DEFERRED_NO_DELAY`/`runBulk`, cola por colaborador, cierre de nómina con PENDING, `lastSeenAt`) | OK |

### Suites
| Suite | Resultado |
|-------|-----------|
| `tsc --noEmit` | Sin errores |
| `vitest run` (2 corridas) | 263 archivos y 3730 pruebas en verde; 12 archivos y 99 pruebas omitidos (integración con BD) en ambas |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto |

Pruebas añadidas por QA: `tests/qa-fix-051-ronda3-logout-dialog.test.ts` (3, render SSR del diálogo con el estado forzado, porque el proyecto no tiene jsdom ni testing-library: la interacción real clic/Escape/foco no se ejecuta en pruebas) y `tests/qa-fix-051-ronda3-kiosk-queue.test.ts` (3). No se tocó la BD `checkin`.

### Observación del frontend-dev: `readQueue(null)`
Confirmado: `readQueue(null)` calcula `mine = []` y, si la cola tenía algo, la reescribe vacía (borra `checkin:queue` completa; probado). Riesgo real: bajo. El quiosco no usa esa cola: ningún archivo de `kiosk`/`quiosco` importa `offline-queue` ni la clave `checkin:queue` (probado por escaneo del código); el `PunchPad` no se monta en ninguna ruta. Los únicos llamadores son `LivePunchCard` (portal `/marcar`) y el guardián de cierre, con `employee.id ?? null`; el id es nulo solo si la sesión no tiene colaborador, caso en el que la cola no es suya. Compartir navegador con el quiosco no la afecta. Recomendación opcional: que `readQueue(null)` devuelva `[]` sin escribir, para eliminar el riesgo teórico.

### Observaciones (sin impacto en el veredicto)
1. `flushQueue` descarta las marcas con respuesta 4xx (comportamiento previo). Un 401 por sesión caducada durante el cierre las perdería y dejaría cerrar; no es regresión de esta ronda.
2. Los puntos de nómina y `lastSeenAt` siguen verificados con dobles de BD; ejecutar los 12 archivos de integración contra una BD desechable antes del despliegue.
3. Siguen abiertos: la carrera posterior al cierre (m-1 del CR) y la sincronización del README canónico de la bóveda con la 0.5.1.


## Ronda 4

**Veredicto final: APROBADO CON OBSERVACIONES.** Sin defectos bloqueantes. Los puntos M-5, m-10, m-11, m-12 y las observaciones están corregidos. Se detecta un callejón sin salida real (a), de gravedad media, que se recomienda cerrar antes del despliegue o registrar como pendiente.

| Punto | Evidencia | Resultado |
|-------|-----------|-----------|
| M-5 | `classify` en `offline-queue.ts`: 2xx y 409 enviadas; sin respuesta, 5xx, 408, 429 y 403 `BIOMETRIC_CONSENT_REQUIRED` conservan; 401 conserva todo, corta el bucle y marca `authExpired`; 400 y el resto de 403 se descartan y se cuentan en `rejected`. Contraste con `api/punches/route.ts`: 401 «No autorizado»; 400 datos inválidos, `SELFIE_REQUIRED` e `INVALID_IMAGE_PAYLOAD`; 403 `NO_EMPLOYMENT`, `BRANCH_INACTIVE` y `BIOMETRIC_CONSENT_REQUIRED`; 422 reintento facial (cae en «conservar», pero una marca diferida envía `captureAttempt` 3 y no entra en esa rama); 201 creada; 200 idempotente por P2002. El servidor nunca devuelve 409, de modo que esa rama es inofensiva y redundante | OK |
| Mensajes y guardián | `sessionExpiredMessage` y `rejectedPunchesMessage` coinciden con el texto de la CR; `logoutBlockText` usa el de sesión caducada con `authExpired`; `checkQueueBeforeLogout` bloquea con 401 y deja salir con 400 (ya descartada) | OK |
| m-10 | `readQueue(null)` devuelve `[]` y `flushQueue(null)` sale antes de leer, sin escritura ni red (test del escáner de almacenamiento) | OK |
| m-11 | `sendPunch` usa `AbortSignal.timeout(10_000)`; un envío colgado devuelve `null` y conserva la marca | OK |
| m-12 | `logout-form.tsx` sin `aria-modal`; Cancelar y Escape devuelven el foco al botón «Salir» (`trigger`). La interacción real no se ejecuta en pruebas (no hay jsdom) | OK |
| Observaciones | `buildSyncMessage` une el éxito y los avisos; pluralización «1 marca» / «N marcas» en los tres textos | OK |
| Regresión rondas 1-3 | Sus archivos de prueba siguen en verde dentro de la suite completa | OK |

### Callejones sin salida
**(a) Consentimiento biométrico retirado o rechazado: SÍ es callejón sin salida (severidad media).** Las marcas conservadas por 403 `BIOMETRIC_CONSENT_REQUIRED` no se envían mientras el colaborador no consienta, pero el guardián bloquea el cierre con «conéctate antes de cerrar sesión», texto engañoso porque conectarse no ayuda. Si rechaza el consentimiento (`consentRejected`), no puede enviar ni cerrar sesión; recargar no cambia nada y la sesión dura 12 h. Tras caducar, el proxy lo manda a `/login` y puede entrar, pero la cola persiste (por `employeeId`) y vuelve a bloquear el cierre. Salida recomendada: (1) `flushQueue` debe informar `consentPending` y el diálogo mostrar «Faltan por enviar N marcas porque falta tu consentimiento biométrico» con un botón «Dar consentimiento» que abra el diálogo existente; (2) como último recurso, botón secundario «Cerrar sesión y descartar N marcas» con confirmación explícita y aviso de que se avise al supervisor; (3) conservar el bloqueo en caso de sin red o 5xx.

**(b) Sesión caducada: NO es callejón sin salida, pero la salida no es evidente (severidad baja).** `proxy.ts` redirige `/marcar` a `/login` si el token no es válido, y `/login` no está protegido, así que el usuario recarga o navega y vuelve a entrar con su PIN; la cola se conserva y se reenvía al cargar. El diálogo solo ofrece «Cancelar», sin enlace a `/login`. Salida recomendada: botón «Entrar de nuevo» (enlace a `/login`) cuando `authExpired`. Riesgo asociado: si entra otro colaborador en ese mismo navegador, `readQueue` borra sin enviar las marcas del primero (comportamiento por diseño de la ronda 1, pérdida silenciosa; sin cambios).

### Suites
| Suite | Resultado |
|-------|-----------|
| `tsc --noEmit` | Sin errores |
| `vitest run` (2 corridas) | 264 archivos y 3754 pruebas en verde; 12 archivos y 99 pruebas omitidos (integración con BD) en ambas |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto |

No se añadieron pruebas ni se tocó producción ni la BD `checkin`. Siguen abiertos: la carrera posterior al cierre (m-1 del CR), la sincronización del README canónico de la bóveda con la 0.5.1 y la ejecución de los 12 archivos de integración contra una BD desechable.


## Ronda 5

**Veredicto final: APROBADO CON OBSERVACIONES.** Sin defectos bloqueantes. B-1, m-13, m-14 y las cuatro observaciones de la ronda 4 están corregidos; los callejones (a) y (b) de la ronda 4 quedan cerrados. Enlace: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]].

| Punto | Evidencia | Resultado |
|-------|-----------|-----------|
| Principio del guardián | `checkQueueBeforeLogout`: bloquea solo con `transient > 0` (sin respuesta, 5xx, 408, 429, 2xx no válido); `expired` y `consent` son avisos con salida; 404 y similares dejan salir y conservan la cola. Si hay mezcla de consentimiento y red, manda la red | OK |
| Tres avisos y botones | `LogoutNotice`: network = «Cancelar» + «Salir de todos modos (las marcas se enviarán cuando vuelvas a entrar)»; consent = «Cancelar» + «Salir de todos modos» con el texto exacto de la CR; expired = solo «Entrar de nuevo» (cierre confirmado, purga de caché y emergencias, `/login`). Los tres añaden `QUEUE_LIMIT_NOTE` | OK |
| Ninguna marca se pierde | `exitAnyway` no toca la cola; `flushQueue` reescribe pendientes más lo encolado durante el envío; solo se pierde si entra otro colaborador (`readQueue` filtra por `employeeId`), límite declarado en los tres avisos | OK |
| m-14 | Primer `null` corta el bucle, suma el resto a `transient` y conserva todo; test con 3 marcas y una llamada | OK |
| Portal cautivo | `classify`: 2xx solo es enviado con JSON con `id`; 409 enviado. Contraste con `/api/punches`: 201 y 200 idempotente devuelven `publicPunch(...)` con `select { id, status, flags, occurredAt }`, por lo que siempre traen `id`. El servidor no devuelve 409 (rama redundante e inofensiva) | OK |
| ARIA | `alertdialog` con `aria-labelledby` y `aria-describedby`, sin `role="alert"` interno, sin `aria-modal`, foco inicial en el primer botón, Escape y Cancelar devuelven el foco a «Salir», botones de 44 px. Interacción real no ejecutada (no hay jsdom) | OK |
| `sync` tras consentimiento | `handleConsentAccepted` en `live-punch-card.tsx` y `punch-pad.tsx` llama `void sync()` | OK |
| Respaldo de timeout | `timeoutSignal` usa `AbortSignal.timeout` o `AbortController` con `setTimeout` limpiado en `finally` | OK |
| Regresión rondas 1-4 | Sus archivos de prueba, ajustados por la ronda 5 (mocks 2xx con `id`), siguen en verde en la suite completa | OK |

### Suites
| Suite | Resultado |
|-------|-----------|
| `tsc --noEmit` | Sin errores |
| `vitest run` (2 corridas) | 265 archivos y 3778 pruebas en verde; 12 archivos y 99 pruebas omitidos (integración con BD) en ambas |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto |

No se añadieron pruebas, no se tocó producción ni la BD `checkin`.

### Observaciones (sin impacto en el veredicto)
1. Borde del servidor: en el camino P2002 de `/api/punches`, si `findUnique` devuelve `null`, la respuesta es 200 con cuerpo `null`; el cliente lo trata como 2xx sin `id` (transitorio) y la marca queda bloqueando por «red» hasta que el colaborador elija «Salir de todos modos». Carrera casi imposible; sugerencia de bajo coste: devolver 409 en ese caso.
2. Un 400 definitivo se descarta durante el cierre sin avisar al colaborador (`rejected` no se muestra en el guardián); preexistente.
3. La pérdida por entrada de otro colaborador sigue siendo silenciosa al borrarse (solo se advierte antes); límite declarado de la ronda 1.
4. Siguen abiertos: la carrera posterior al cierre (m-1 del CR), la sincronización del README canónico de la bóveda con la 0.5.1 y ejecutar los 12 archivos de integración contra una BD desechable.

## Ronda 6

**Veredicto final: RECHAZADO** por un defecto Mayor nuevo (D-1) introducido por la forma en que la ronda 6 resolvió M-6. Los puntos pedidos están correctos. Enlace: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]].

| Punto | Evidencia | Resultado |
|-------|-----------|-----------|
| M-6 aviso | `runLogout` llama a `logout()` desde el cliente; si rechaza, `unstable_rethrow(err)` y `setExitFailed(true)` muestran `LOGOUT_FAILED` con `role="alert"`; el texto coincide con la CR | OK |
| M-6 redirect/notFound | `unstable_rethrow` va antes del aviso; test con redirect relanzado y sin aviso | OK |
| M-6 todos los botones | Salir, «Salir de todos modos», «Entrar de nuevo» y panel admin (`employeeId = null`) pasan por `exitAnyway`; no queda `action={logout}` | OK |
| m-15 | `hasPunchId`; en `live-punch-card.tsx` y `punch-pad.tsx` un 2xx sin `id` pasa a `res = null` y se encola (o error m-9 sin `employeeId`) | OK |
| 409 de la ruta | P2002 con `findUnique` nulo devuelve 409 `PUNCH_NOT_FOUND`; el cliente lo da por enviado | OK |
| Veredicto `other` | 404/413 cuentan en `FlushResult.other` y avisan en tono advertencia; no se reintentan como transitorios | OK |
| Marcas ajenas descartadas | `takeLegacyDiscardNotice` (singular y plural, una sola vez) conectado en `buildSyncMessage` de ambas pantallas | OK |
| Respaldo Safari < 16 | `timeoutSignal` con `AbortController`; el temporizador sigue vivo durante la lectura del cuerpo | OK |
| Regresión rondas 1-5 | Sus archivos de prueba siguen en verde en la suite completa | OK |
| Efecto colateral emergencias (ADR 039) | `runLogout` ejecuta `clearEmergencyQueue()` y `requestPrivateCachePurge()` antes de `await logout()` | FALLA (D-1) |

### Suites
| Suite | Resultado |
|-------|-----------|
| `tsc --noEmit` | Sin errores |
| `vitest run` (2 corridas) | 266 archivos y 3792 pruebas en verde; 12 archivos y 99 pruebas omitidos (BD) en ambas |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto |

### Bugs encontrados
**D-1 (Mayor): el cierre fallido sin red borra los avisos de emergencia pendientes con la sesión aún abierta.**
- Pasos: el colaborador registra un aviso de emergencia sin conexión (queda en `checkin:leave-emergency-queue`, hasta 72 h); sigue sin red; pulsa «Salir» (o «Salir de todos modos»); `logout()` rechaza.
- Esperado: sesión abierta (el aviso lo dice) y avisos intactos, que se enviarán al volver la red.
- Obtenido: `clearEmergencyQueue()` ya vació la cola y la caché privada ya se purgó; sale el aviso «sigue abierta» pero el aviso de emergencia (incluidos los de salud) se perdió sin que el colaborador saliera ni se le avisara. El escenario es el más probable para quien encola emergencias (no tiene red). La cola de marcas sí se conserva.
- Gravedad: Mayor (pérdida silenciosa de datos críticos de seguridad laboral). Ningún test verifica el orden ni la conservación de la cola ante un fallo.
- Corrección sugerida (para el dev): vaciar la cola de emergencias y purgar la caché solo cuando el cierre tenga éxito, es decir, dentro del `catch` cuando `unstable_rethrow` relanza (redirect = éxito), y no en la rama de fallo real; añadir test con `logout` rechazado que compruebe que `clearEmergencyQueue` y la purga no se invocan.

### Observaciones (sin impacto en el veredicto)
1. El temporizador del respaldo Safari < 16 no se limpia tras una respuesta correcta (vive hasta 10 s; abortar tras leer el cuerpo no tiene efecto). Inofensivo.
2. El aviso «sigue abierta» solo se oculta al volver a pulsar Salir; sin interacción real (no hay jsdom).
3. Siguen abiertos: carrera posterior al cierre (m-1 del CR), sincronización del README canónico de la bóveda con la 0.5.1 y ejecución de los 12 archivos de integración contra una BD desechable.

No se añadieron pruebas, no se tocó producción ni la BD `checkin`; sin commits.
