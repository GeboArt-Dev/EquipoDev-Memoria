---
tags: [CheckIn, implementacion]
tipo: implementacion
proyecto: CheckIn
adr: "040"
estado: en curso (oleada 1)
fecha: 2026-12-10
---
# Implementación ADR 040 · Marcaje sin conexión en el quiosco

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - marcaje-offline-quiosco|UX - marcaje-offline-quiosco]]

## Oleada 1 · backend

Autor: backend-dev · 2026-12-10 · Tareas del §7.1: **B1**, **B2** y **B6**. Sin commits ni push. La migración **no está aplicada** a ninguna base real (la aplica el dueño).

### B1 · Flag y migración
- Flag `KIOSK_OFFLINE` (`CHECKIN_FLAG_KIOSK_OFFLINE`) en `src/lib/flags.ts`: apagado por defecto en producción, encendido en desarrollo y staging. `vitest.config.ts` lo fuerza a `off`, igual que `LEAVE_REQUESTS`.
- Migración `prisma/migrations/20261210000500_kiosk_offline_queue/migration.sql` (aditiva, sin DROP): 4 enums, tabla `KioskOfflineSubmission` con sus índices únicos (`deviceId+clientId`, `deviceId+seq`), columnas nuevas en `Punch`, `Device`, `Branch`, `Company` y `DailyBranchCut`, `ENABLE ROW LEVEL SECURITY` sin `FORCE` ni políticas, `CHECK` de `kioskOfflineAlertHours` (1-48) y de `seq >= 1`, y backfill de `Device.sessionExpiresAt = createdAt + 90 días` para quioscos activos.
- `sessionExpiresAt` y `previousDeviceId` se guardan en los tres flujos de vinculación de quiosco: `POST /api/kiosk/activate`, `consumeEnrollmentToken` (ruta `/api/devices/pair`) y `verifyKioskOtp` (ruta `/api/devices/otp/verify`). El BYOD no recibe estos campos.
- **Ensayo**: base desechable `checkin_adr040_tmp`, creada y borrada por el agente, con `DATABASE_URL` y `DIRECT_URL` fijados a ella (línea «Datasource» verificada). Resultado: `migrate deploy` aplica todas las migraciones, `prisma migrate diff` contra el schema da «No difference detected», `relrowsecurity = true` y `relforcerowsecurity = false` en la tabla nueva, existen las dos restricciones `CHECK` y el `UPDATE` del backfill dio `2026-04-01` para un quiosco creado el `2026-01-01`. La base `checkin` local y las demás no se tocaron.

### B2 · Criptografía de servidor (`src/lib/kiosk-offline/crypto.ts`)
- ECDSA P-256/SHA-256 en formato IEEE P1363 (`verifyEcdsaP1363`, `verifyEnvelopeSignature`, `verifyRequestSignature`); valida que la clave pública sea un punto de la curva.
- Apertura ECDH-ES + HKDF-SHA-256 (`salt = clientId`, `info = "checkin-kiosk-offline-v1"`) + AES-256-GCM con la cabecera como AAD (`openEnvelope`); devuelve `{ok:false, reason}` ante entrada hostil, nunca lanza.
- HMAC de anclas de hora (`signTimeAnchor`, `verifyTimeAnchor`, tiempo constante) y firma/verificación ES256 de autorizaciones de borrado de 30 min (`signWipeAuthorization`, `verifyWipeAuthorization`, con `jose`).
- Carga de claves desde el entorno (`loadSealingKeys` con rotación: la primera es la activa y las demás solo abren; `loadAnchorSecret` ≥ 32 bytes; `loadServerSigningKey`). **Sin valores por defecto ni uso de `SESSION_SECRET`**: si falta, `KioskOfflineConfigError` (`KIOSK_OFFLINE_NOT_CONFIGURED` o `KIOSK_OFFLINE_KEY_INVALID`), que nombra la variable y nunca su valor; `configErrorResponse` lo traduce a 503.
- Guard de arranque `src/lib/kiosk-offline/config.ts` (conectado en `src/instrumentation.ts`): en producción con el flag encendido y sin las tres claves, el servidor no arranca. Fuera de producción las rutas deben responder 503.
- `src/lib/kiosk-offline/envelope.ts`: esquemas zod estrictos del sobre y de su contenido abierto (§5.5).
- `.env.example`: nombres sin valor de `CHECKIN_FLAG_KIOSK_OFFLINE`, `KIOSK_OFFLINE_SEALING_KEYS`, `KIOSK_TIME_ANCHOR_SECRET`, `KIOSK_SERVER_SIGNING_KEY`.

### B6 · `evaluatePunch` y catálogo de banderas
- `src/lib/punch/flag-catalog.ts`: registro `{code, ownerAdr, blocking, label, icon, reviewerOnly, manualOnly}`. De él se derivan `INFORMATIONAL_FLAGS`, `MANUAL_ONLY_FLAGS`, `FLAG_LABELS` (alimenta `FLAG_LABEL` de la interfaz) y `publicFlags`. `evaluate.ts`, `face-check.ts`, `review.ts` y `punch-labels.ts` los reexportan: ningún consumidor cambia de import.
- Integradas sin cambiar su comportamiento: `SELFIE_MISSING_OFFLINE` y `DEFERRED_NO_DELAY` (internas, bloqueantes, `manualOnly`, excluidas del lote en `run-review.ts`). Una prueba compara `publicFlags` con la expresión regular de la 0.5.1 para todo código existente.
- Texto de `DEFERRED_TOO_OLD`: «Llegó después de 72 horas» (P-UX-8).
- Ocho banderas `OFFLINE_*` del §5.12 (`OFFLINE_REBOOT_NO_ANCHOR` informativa; el resto bloqueantes y solo revisor).
- Nombres **reservados sin implementar**: ADR 042 (`ANTIFRAUD_*`, `LOCATION_SPOOF_SUSPECTED[_INFO]`, `SELFIE_REUSED[_INFO]`, `ANTIFRAUD_NOTICE_PENDING`) y ADR 041 (`LIVE_ATTENDANCE`, `PRESENCE_DISPLAY`, `ABSENCE_ALERT`, `ABSENCE_ALERT_ESCALATED`, `EVACUATION_STARTED`). No están en el catálogo activo y `publicFlags` los oculta al colaborador.
- `evaluatePunch` acepta `capture?: { mode: "ONLINE" | "MOBILE_DEFERRED" | "KIOSK_OFFLINE" }` y `offlineFlags?`. Sin `capture` el modo es `MOBILE_DEFERRED` si `deferred`, si no `ONLINE` (salida idéntica a la anterior). Con `KIOSK_OFFLINE`: no añade `CLOCK_SKEW` ni `FUTURE_TIMESTAMP`, conserva `DEFERRED_TOO_OLD` aunque `deferred` sea falso, no emite `DEFERRED_NO_DELAY` y acepta `offlineFlags` filtradas a los códigos `OFFLINE_*` del catálogo y sin duplicados (los demás modos las ignoran).

### Decisiones del backend
1. `previousDeviceId` llega **en el cuerpo** de los flujos de vinculación (campo opcional validado con zod) y el servidor solo lo acepta si es un quiosco de la misma empresa y sucursal; si no, guarda `null` sin avisar (no revela si existe). No se lee de la cookie: las pruebas de rutas mockean ese módulo y el equipo viejo puede tener la sesión vencida.
2. `KIOSK_LINK_TTL_S` se declara en `linking.ts` (no se importa de `kiosk-session.ts`) y una prueba verifica que coincida con el TTL del JWT.
3. `Punch` y bandeja se enlazan con dos claves únicas (`Punch.offlineSubmissionId` y `KioskOfflineSubmission.punchId`; relaciones `PunchOrigin` y `SubmissionPunch`). Al procesar: crear la marca con `offlineSubmissionId` y luego fijar `punchId` en la bandeja, en la misma transacción.
4. `envelopeHash` (bandeja) y `chainHash` se derivan del **hash de la entrada firmada** `SHA-256(D ‖ sig)`; el `prev` de la marca siguiente es su base64url. La primera marca usa `GENESIS_PREV` (32 bytes en cero, 43 caracteres).
5. La firma ECDSA se aplica sobre el resumen `D` de 32 bytes (WebCrypto vuelve a aplicar SHA-256 sobre `D`); igual para las firmas de petición.
6. El guard de arranque solo bloquea en producción: en desarrollo el flag está encendido por defecto y exigir claves rompería el arranque local.
7. `MANUAL_ONLY_FLAGS` sigue con solo las dos de la 0.5.1. Excluir del lote `OFFLINE_CLOCK_UNTRUSTED` y `OFFLINE_TYPE_UNKNOWN` es la tarea B7 (basta marcar `manualOnly: true` en el catálogo).

### Archivos del backend
Nuevos: `prisma/migrations/20261210000500_kiosk_offline_queue/migration.sql`, `src/lib/kiosk-offline/{crypto,envelope,config,linking}.ts` (+ `crypto.test.ts`, `config.test.ts`, `linking.test.ts`), `src/lib/punch/flag-catalog.ts` (+ test), `tests/kiosk-offline-linking-flows.test.ts`, `tests/helpers/kiosk-offline-ref-client.ts`, `tests/fixtures/kiosk-offline-vectors.json`, `scripts/gen-kiosk-offline-vectors.ts`.
Modificados: `prisma/schema.prisma`, `src/lib/flags.ts` (+ test), `vitest.config.ts`, `.env.example`, `src/instrumentation.ts`, `src/app/api/kiosk/activate/route.ts`, `src/app/api/devices/pair/route.ts`, `src/app/api/devices/otp/verify/route.ts`, `src/lib/devices/{enrollment,kiosk-otp}.ts`, `src/lib/punch/{evaluate,face-check,review}.ts`, `src/lib/punch/evaluate.test.ts`, `src/lib/ui/punch-labels.ts`.

### Tests del backend
72 pruebas nuevas: catálogo 13, `evaluatePunch` por modo 7, flag 3, criptografía 34 (vectores, alteraciones, rotación, carga de claves), guard de arranque 5, vinculación 10. Con todo el trabajo de la oleada: `tsc --noEmit` limpio, `vitest run` completo en verde (277 archivos, 3.975 pruebas, 99 omitidas de integración con BD que ya se omitían), `next build` correcto y `tests/rls-guard.test.ts` en verde con la tabla nueva.

### Contratos para la oleada 2
**Vectores compartidos (F2):** `tests/fixtures/kiosk-offline-vectors.json`, regenerable con `npx tsx scripts/gen-kiosk-offline-vectors.ts`. Todas las claves son de prueba. El campo `format` documenta el formato byte a byte. Contenido:
- `keys`: `sealing` (kid, pkcs8 y JWK pública), `retiredSealing`, `device` (JWK pública y privada, para firmar en pruebas), `otherDevice`, `serverSigning` (JWK pública para verificar la autorización de borrado) y `anchorSecret`.
- `chain`: 3 sobres encadenados con su contenido abierto, `signedDigestHex` y `entryHash` (b64u y hex). El cliente debe reproducir `signedDigestHex` y `entryHash` y producir sobres que el servidor verifique.
- `tamper` (7 alteraciones), `forgedByOtherDevice`, `requestSignatures` (3, con el digest esperado), `anchor` y `wipeAuthorization` (JWS con `now` fijo; verificar con `now = 2026-12-10T12:00:00Z`).
- Cliente de referencia solo WebCrypto: `tests/helpers/kiosk-offline-ref-client.ts` (`sealAndSign`, `signedDigest`, `entryHash`, `signRequest`, `verifyJwsEs256`); F2 puede portarlo al navegador. Está escrito de forma independiente del servidor para cruzar dos implementaciones.

**Reglas del formato:** cabecera canónica `JSON.stringify({v, deviceId, kid, sealKid, clientId, seq, prev})` en ese orden (AAD de GCM); epk canónica `{kty, crv, x, y}`; `D = SHA-256(cabecera ‖ epk ‖ iv ‖ SHA-256(ct) ‖ prev)`; `sig = ECDSA-SHA256(D)` en P1363; `ct` incluye la etiqueta de 16 bytes; base64url sin relleno, estricto. La firma de petición cubre `SHA-256("POST\n" + ruta + "\n" + requestSeq + "\n" + hex(SHA-256(cuerpo)))`.

**Contratos del servidor para B3/B4 y el cliente:**
- Importar de servidor `@/lib/kiosk-offline/crypto` (verificar firma, luego abrir, luego validar con `openedContentSchema`), `@/lib/kiosk-offline/envelope` y `@/lib/kiosk-offline/linking`.
- `POST /api/kiosk/activate`, `/api/devices/pair` y `/api/devices/otp/verify` aceptan `previousDeviceId` opcional (`^[A-Za-z0-9_-]{1,40}$`); el cliente lo toma de su almacén `meta`.
- `evaluatePunch(input, branch, opts)` con `input.capture = { mode: "KIOSK_OFFLINE" }` e `input.offlineFlags = [...]` (códigos `OFFLINE_*` de `flag-catalog.ts`); las calcula el procesador B5.
- Catálogo: `getFlagDefinition`, `OFFLINE_FLAG_CODES`, `sanitizeOfflineFlags`, `INFORMATIONAL_FLAGS`, `MANUAL_ONLY_FLAGS`, `FLAG_LABELS`; los iconos son nombres de `lucide-react` que la interfaz resuelve.
- Las rutas responden `configErrorResponse(err)` (503) cuando faltan claves y comprueban `isEnabled("KIOSK_OFFLINE")` y `Branch.kioskOfflineEnabled`; `sync`, `heartbeat` y `wipe-receipt` siguen aceptando colas con el flag apagado (modo vaciado, §2.14).
- Las tablas y columnas nuevas están en `schema.prisma` y el cliente Prisma regenerado; el dueño debe aplicar la migración antes de usar las rutas contra una base real.

### Pendiente del backend
- Aplicar la migración (dueño). Orden: BD, backend, frontend.
- Generar y cargar las tres claves en el entorno (procedimiento de rotación en `DESPLIEGUE`, tarea B12).
- Pruebas de integración con BD de las tablas nuevas (llegan con B4 y B5).

## Oleada 1 · frontend

Tareas del §7.2: F1, F3, F4 y F6. Sin commits ni push. Sin tocar `public/sw.js` (F8 es de la oleada 2).

### Archivos
- `src/lib/kiosk-offline/constants.ts`: nombres, umbrales y tiempos del ADR (72 h, 7 días, 80 %, piso de 1.000, 30 s / 10 s / 5 min).
- `src/lib/kiosk-offline/store.ts` (F1) y `store.test.ts`.
- `src/lib/kiosk-offline/time.ts` (F3) y `time.test.ts`.
- `src/lib/kiosk-offline/connectivity.ts`, `heartbeat.ts` (F4) y `connectivity.test.ts`.
- `src/lib/kiosk-offline/connection-view.ts`, `mode.ts` y `connection-view.test.ts` (modelo de K0 y modo offline).
- `src/app/kiosk/kiosk-connection-status.tsx` (F6, K0), `use-kiosk-connection.ts`, `offline-mode.ts` y sus pruebas.
- `public/connectivity.txt`: archivo estático de la sonda (`ok`).
- Modificados: `src/app/kiosk/terminal-view.tsx` (prop `offlineMode`, chip, banda y anunciador) y `src/app/kiosk/page.tsx` (carga el modo).
- `package.json` y `package-lock.json`: devDependency `fake-indexeddb` (^6.2.9), autorizada por ADR 040 §3; simula IndexedDB en las pruebas del almacén sin navegador.

### F1 · Almacén
- Base `checkin-kiosk-offline` v1 con `meta`, `keys`, `queue`, `roster` y `receipts`. IndexedDB nativo, sin librerías.
- El sobre sellado es un dato opaco (`envelope: unknown`). El registro solo lleva `seq`, `clientId`, `bytes` y el sobre; no hay hora ni día por marca.
- `appendEnvelope` escribe el sobre y los contadores en una transacción `readwrite` con `durability: "strict"` y resuelve solo en `complete`. Exige `seq = lastSeq + 1` (`SEQ_CONFLICT`), `clientId` único (`DUPLICATE`) y respeta los límites (`STORAGE_FULL`).
- El día de la marca más antigua se guarda como rangos de cola (`dayRanges`), no por marca; así se calcula `oldestPendingDay` y la regla de 7 días tras borrar.
- Capacidad: `computeCapacity` (mín(25 % del espacio libre, 250 MB) ÷ tamaño medio observado, piso 1.000) y `evaluateCapacity` (aviso al 80 %, lleno al 100 %).
- `deleteConfirmed(seqs)` borra y descuenta en una transacción. `listBatch` entrega ≤ 20 sobres y ≤ 4 MB por orden de `seq`. `seq` y `chainHash` sobreviven a la cola vacía.
- `keys`, `roster` y `receipts` guardan lo que F2 entregue ya transformado (CryptoKey, HMAC del código, primer nombre cifrado, recibos firmados). `nextRequestSeq()` da el contador de `X-Kiosk-Request-Seq`.
- `wipeAll()` borra la base y las cachés `checkin-kiosk-offline-shell*`.
- Contrato para F2: `getChainHead()` entrega `{lastSeq, chainHash}` para armar la cabecera (`seq`, `prev`); luego `appendEnvelope({ seq, clientId, bytes, envelope, chainHash, day })`. F2 no necesita cambiar el almacén.

### F3 · Tiempo
- `KioskClock`: el ancla (`serverMs`, `nonce`, `token`) se guarda tal cual; solo se le añaden `perfMs` y `pageSessionId` (contrato §5.5). No se verifica ni se interpreta.
- Estimación = `serverMs + (perf − perfAncla)`, válida solo en la misma carga de página y sin pausas.
- Muestreo cada 30 s: salto si el reloj de pared y el monotónico difieren más de 2 min; si la página estuvo oculta es pausa (rompe la estimación, no es sospecha). El último instante de pared se guarda cada 5 min para detectar un reloj que retrocede al arrancar (`bootBackwards`).
- `snapshot()` devuelve `capture`, `anchor` y `clock` listos para el contenido abierto del sobre. `windowStatus()` calcula la ventana de 72 h desde la última ancla (sin ancla = vencida). Una ancla nueva restablece la confianza.

### F4 · Conectividad y latido
- Sonda `GET /connectivity.txt?t=<n>` (`no-store`, tiempo límite 4 s): cada 30 s en línea y cada 10 s sin conexión. El evento `online` se comprueba con la sonda; `offline` y los fallos de red cambian el estado al instante. Un resultado de sonda anterior a un evento más reciente se descarta.
- `sendHeartbeat` / `HeartbeatScheduler`: `POST /api/kiosk/heartbeat` (§5.7) cada 5 min en línea, al reconectar y a demanda (`trigger()`, para F5 tras cada lote). La firma entra por un `RequestSigner` inyectable que aportará F2. La respuesta se valida con zod y renueva el ancla.
- `public/sw.js` v3 no intercepta `/connectivity.txt` (no es navegación ni extensión estática); lo cubre una prueba.

### F6 · K0 `KioskConnectionStatus`
- Tres piezas con el mismo modelo (`deriveConnectionView`): chip en la cabecera, banda bajo ella y anunciador. Textos exactos de la UX; «usted» en los avisos.
- Estados: comprobando, en línea, enviando (barra con `role="progressbar"` y `aria-valuetext`), sin conexión vacía o con cola, espacio casi lleno, marcaje offline no disponible y sucursal sin modo offline. Cada estado difiere en texto e icono, no solo en color.
- Un único `role="status"` (`aria-live="polite"`) anuncia solo los cambios de grupo de estado, nunca cada marca. Chip y banda no son regiones vivas ni interactivos. Solo muestran cantidades.
- Movimiento reducido: giro y transición solo con `motion-safe:`; además la regla global de `globals.css`.
- Integración: `useKioskConnection` solo actúa con `offlineMode` no nulo. `page.tsx` obtiene el modo con `loadKioskOfflineMode(branchId)`, que exige `isEnabled("KIOSK_OFFLINE")` y `Branch.kioskOfflineEnabled`; ante cualquier error de base devuelve null. Sin flag, el HTML del quiosco es idéntico al anterior (lo verifica una prueba).

### Decisiones y límites
- La banda de K0 sustituye a «Modo sin conexión temporal — Reconectando...» solo con el flag; sin él se conserva la anterior.
- El chip no se abrevia en móvil (la UX pedía «Sin conexión · 3»): ocultar una de dos variantes con CSS deja la otra sin nombre accesible en algunos lectores. Envuelve el texto.
- Estado 5 «no disponible» incluye «sin ancla del servidor». Hasta que F5/F7 registren un ancla, un quiosco con el modo activo y sin red verá ese estado (correcto: aún no puede guardar marcas).

### Puntos de integración para la oleada 2
- F2: `RequestSigner` para `useKioskConnection({ signer })`, sellado/firma y el uso de `getChainHead()` / `appendEnvelope()`. Sin firmante el latido no se envía.
- F5: pasar `syncProgress` al hook y llamar a `heartbeat.trigger()` tras cada lote; registrar anclas con `clock.recordAnchor()` desde `config` y `sync`.
- F7: `terminal-view.tsx` ya recibe `offlineMode`; ahí se oculta el selector de tipo y se guarda la marca.
- Contrato de heartbeat: §5.1 exige firma del equipo, pero «el latido corre en todos los quioscos con el flag encendido». Un quiosco de una sucursal sin modo offline no tiene clave registrada. Decisión pendiente del architect/backend (B3): aceptar el latido solo con cookie para equipos sin clave, o registrar la clave siempre.

### Verificación
- `npx tsc --noEmit`: sin errores.
- `npx vitest run`: 277 archivos pasan, 12 omitidos; 3.975 pruebas pasan (incluye las 112 nuevas de esta oleada).
- `npm run build`: correcto. `eslint` sin avisos en `src/lib/kiosk-offline` y `src/app/kiosk`.
- Sin probar en equipo real (iPad/Android): `durability: "strict"`, `persist()` y la sonda reales dependen de los spikes S-1 y S-3.

## Oleada 2 · backend

Autor: backend-dev · 2026-12-10 · Tareas B3, B4, B5 y la parte de B8 (compuerta). Sin commits ni push.

### AVISO PARA FRONTEND (F2, F5, F7, F8, F9) · cambios de contrato ya aplicados
1. **Vectores regenerados** (`tests/fixtures/kiosk-offline-vectors.json`, `npx tsx scripts/gen-kiosk-offline-vectors.ts`). Cambian TODAS las claves de prueba (se regeneran al azar) y `chain` pasa de 3 a **4** sobres: el cuarto, `marca-4-sin-selfie` (seq 4), lleva `face: null`, `selfie: null` y `selfieOmitted: "CONSENT_NOT_COVERED"`. Nuevo bloque `contentInvariants` (8 casos, `valid` true/false) para probar las invariantes en cliente.
2. **Contenido abierto del sobre** (`openedContentSchema` en `src/lib/kiosk-offline/envelope.ts`): `face` y `selfie` admiten `null`; nuevo campo **obligatorio** `selfieOmitted` (`null` o `"CONSENT_NOT_COVERED"`). Invariantes (superRefine): `selfie === null` <=> `selfieOmitted !== null`; `face === null` <=> `selfie === null`. Un sobre firmado que las incumpla se guarda como `REJECTED` + `INTEGRITY_FAILED`, y el quiosco recibe `REJECTED_INTEGRITY` con `deleteLocal = true`. `h.v` sigue en 1.
3. **Heartbeat**: ver contrato dual más abajo (sección «Contratos de rutas»).
4. **`loadKioskOfflineMode`** (coordinación con frontend): con flag encendido y compuerta cerrada o sucursal sin el modo devuelve `{ branchEnabled: false }` (el tipo no tiene campo de motivo); `null` solo con flag apagado o error de base. Así el latido con cookie y K0 «sin modo offline» funcionan. Test ajustado en `src/app/kiosk/offline-mode.test.ts`.
5. **`device-key`** responde además `nextSeq` (campo aditivo): el cliente debe numerar desde ahí tras re-registrar clave, para no chocar con `unique(deviceId, seq)`.

### Contratos de rutas (todas `Cache-Control: no-store`)
- `POST /api/kiosk/heartbeat`: cuerpo `{ clock:{deviceWallMs}, queue|null, ready:{offline} }` (≤ 64 KB). Autenticación dual elegida por el servidor según `Device.offlineKeyId`: con clave, firma obligatoria (solo cookie = 401); sin clave, cookie + mismo origen JSON, y cabeceras `X-Kiosk-*` = 401 `UNKNOWN_DEVICE_KEY`. Sin clave no se admite telemetría de cola (400). Respuesta `{ serverMs, anchor, device:{state, offlineEnabled, rosterVersion, policyVersion, sessionExpiresAt?}, clockSkewMs }`. Actualiza `lastSeenAt` (≤ 1/min), desfase de reloj (≤ 1/min, auditoría al cruzar 5 min), cola y huecos de `seq` (solo con `requestSeq` nuevo; auditoría `kiosk.offline.gapDetected` sin duplicar). 429 a más de 30/min.
- `POST /api/kiosk/offline/sync`: firma obligatoria, cuerpo ≤ 4 MB, ≤ 20 elementos (400 `INVALID_BATCH`). Recibe, guarda y procesa en línea con presupuesto de 7 s; el resto se evalúa en el siguiente contacto. Respuesta `{ serverMs, anchor, device:{state, offlineEnabled, wipe}, results }`. 503 `STORAGE_UNAVAILABLE` si falla la subida de selfie (nada se pierde: el cliente reintenta).
- `POST /api/kiosk/offline/wipe-receipt`: firma obligatoria, 204. `OFFLINE_DISABLED`/`UNLINKED` retiran la clave (`offlineKeyId = null`, a `offlineRetiredKeys`, 30 días de gracia). `ADMIN_QR` exige `authorizationId` conocido: busca en AuditLog la acción `kiosk.offline.wipeAuthorizationIssued` (entityId = deviceId, `after.authorizationId`); **B8 (oleada 3) debe escribirla**; si no, 409 `AUTHORIZATION_UNKNOWN`. Un borrado con marcas pendientes registra `gapDetected`.
- `POST /api/kiosk/offline/device-key`: cookie; 409 `OFFLINE_DISABLED` si flag, sucursal o compuerta lo impiden; 409 `PREVIOUS_DEVICE_MISMATCH`; 400 `INVALID_KEY`. 201 `{ kid, eligible, ineligibleReason?, nextSeq }`.
- `GET /api/kiosk/offline/roster` (409 `OFFLINE_DISABLED` si no está activo) y `GET /api/kiosk/offline/config`: cookie. Padrón: código + primer nombre + `consent` (`hasKioskOfflineConsent`), hasta 2000, `version` = hash del contenido, una sola consulta.
- `POST /api/kiosk/deactivate`: tras validar la clave, 409 `OFFLINE_QUEUE_NOT_EMPTY` si `Device.offlineQueueCount > 0`.
- Errores de configuración (claves del servidor ausentes o inválidas): 503 sin valores.

### Procesador (B5) · `src/lib/punch/offline/`
Orden: identidad, estado del quiosco (P-8), relación laboral en la fecha, consentimiento, rostro, reloj, duplicados, tipo, periodo cerrado, `evaluatePunch`. Módulos puros: `clock`, `infer-type`, `duplicates`, `kiosk-state`; orquestador `process.ts` con dependencias inyectadas y `process-deps.ts` (único con servidor). Punch offline: `deferred: true`, `source: KIOSK`, `occurredAtSource: DEVICE_DECLARED`; duplicado exacto del mismo quiosco = `REJECTED` con `duplicateOfId`. Idempotente (reclamación atómica).

### Decisiones y desviaciones (revisar)
- **Dos columnas extra en `Device`** (`offlineRateWindowAt`, `offlineRateCount`) para el limitador persistente de 30/min (A1.6); no estaban en el ADR.
- Hora no fiable: la relación laboral se comprueba en todas las fechas del intervalo posible [ancla, recepción] (tope 8), no solo la declarada, para no rechazar por un reloj absurdo.
- `wallMs` y `serverMs` del sobre acotados a [0, año 2100] (fuera = `INTEGRITY_FAILED`).
- Marca anterior sin revisar con orden de `seq` invertido recibe también `OFFLINE_CLOCK_UNTRUSTED` y pasa a PENDING.
- Banderas `manualOnly`: `OFFLINE_CLOCK_UNTRUSTED`, `OFFLINE_TYPE_UNKNOWN`, `OFFLINE_NO_BIOMETRIC_CONSENT`, `OFFLINE_SELFIE_OMITTED` (nueva) + las de 0.5.1; el lote de `run-review.ts` las excluye todas del catálogo.
- `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` vacía, congelada, sin variable de entorno; test exige vacía. Mientras lo esté, el roster marca `consent: false` y el padrón/`device-key` responden 409.

### Migración
`prisma/migrations/20261210000600_kiosk_offline_selfie_omission` (aditiva: 2 columnas en `KioskOfflineSubmission`, 2 en `Device`; sin RLS nueva porque las tablas ya la tienen). Ensayada en base desechable `ensayo_adr040_o2` (Datasource verificado, `migrate deploy` OK, `migrate diff` vacío) y borrada. La BD `checkin` no se tocó; **el dueño debe aplicar ambas migraciones de la #24**.

### Pruebas
`tsc` limpio; `vitest` completo 298 archivos / 4439 pruebas en verde (99 omitidas previas); `npm run build` correcto. Nuevas: reloj 46, tipo 37 (30 casos en tabla), duplicados 16, estado del quiosco 14, procesador 59, recepción 45, autenticación 39 (matriz dual del latido), telemetría 48, consentimiento 12, padrón 11, rutas/deactivate 12.

### Pendientes
B7, B9–B12 (oleada 3); notificaciones B11 (hoy solo auditoría); B8 completo (autorización de borrado QR); sin ensayo con equipo real; `graph_refresh` no ejecutado.

## Oleada 2 · frontend

Autor: frontend-dev · 2026-12-10 · Tareas F2, F5, F7, F8 y F9 más los cambios de la Adenda 1 (latido sin clave y K3.3). Sin commits ni push. Los vectores se leen tal cual del fixture del backend (regenerado con `selfieOmitted`); no se tocó ningún archivo del backend.

### Archivos
- `src/lib/kiosk-offline/`: `crypto-client.ts` (F2), `punch-service.ts` y `submit-flow.ts` (F7), `face-detector.ts`, `sync-engine.ts` y `bootstrap.ts` (F5), `wipe.ts` y `previous-device.ts` (F9), `shell-warmup.ts` (F8), `station-texts.ts`; más ampliaciones de `constants.ts`, `store.ts` (`deleteKey`, `resetChain`, `clearQueue`, `indexedDB` resuelto al primer uso para poder renderizar en servidor) y `heartbeat.ts`. Cada módulo con su `.test.ts`.
- `src/app/kiosk/`: `kiosk-offline-host.tsx` (`KioskOfflineQueueHost`), `kiosk-offline-views.tsx` (K2, K3.x, K3.5 y lector QR), `sin-conexion/page.tsx` y `sin-conexion/boot.tsx` (F8); modificados `terminal-view.tsx`, `use-kiosk-connection.ts`, `deactivation-modal.tsx`, `kiosk-branch-inactive.tsx` y `activation-view.tsx`.
- `public/sw.js` (versión `checkin-pwa-v4`), `scripts/copy-kiosk-face-assets.mjs`, `public/kiosk-face/blaze_face_short_range.tflite` y dependencia `@mediapipe/tasks-vision` fijada en `1.3.0` (autorizada por el ADR §3). El WASM se copia desde `node_modules` en `predev` y `prebuild` y está en `.gitignore`.
- Pruebas: `tests/kiosk-offline-sw-shell.test.ts`, `src/app/kiosk/kiosk-offline-station.test.tsx`; ajustados los tests del service worker (v4 y límite de tamaño de 10 KB), `connectivity.test.ts` (sustituye la prueba `NO_SIGNER`) y `surfaces-3a-ops.test.tsx` (texto en «usted»).

### F2 · criptografía de cliente
- Reproduce `signedDigestHex` y `entryHash` de los 4 sobres del fixture, sella y firma sobres que el servidor verifica y abre (`verifyEnvelopeSignature` y `openEnvelope`), rechaza antes de sellar los 4 casos inválidos de `contentInvariants` y firma las 3 peticiones del fixture que `verifyRequestSignature` acepta. La clave de firma y las del padrón (HMAC y AES-GCM) son no exportables y se guardan como `CryptoKey` en IndexedDB.
- El padrón se transforma antes de escribirlo; las pruebas comprueban que ni el código ni el primer nombre aparecen en el almacén. La autorización de borrado se verifica sin red con la clave pública guardada (`sub` = deviceId, `purpose` = `kiosk-wipe`, vigencia).
- Comprobante con muestreo por rechazo (sin sesgo) sobre el alfabeto de 31 símbolos.

### F5 · `KioskOfflineQueueHost`
- Sin interfaz; entrega un contexto a la estación. Con red ejecuta `bootstrapOffline` (config, ancla, registro de la clave con `previousDeviceId`, límites de capacidad y padrón); sin red usa lo guardado. Pasa `syncProgress` a K0, registra las anclas de `config`, `sync` y latido, y llama a `heartbeat.trigger()` tras cada lote.
- `SyncEngine`: lotes de 20 sobres o 4 MB, borrado inmediato de lo confirmado (incluye `ALREADY_STORED` y `REJECTED_INTEGRITY`), retroceso 5 s, 15 s, 60 s y 5 min, 413 reduce el lote, 401 y `KEY_RETIRED` detienen sin borrar nada y las marcas nuevas durante el envío entran en el mismo vaciado.
- Revocado: la estación pasa a K3.5, entrega la cola, envía `wipe-receipt` y borra IndexedDB, claves y caché del shell antes de volver a la vinculación. Suspendido o sucursal inactiva: K3.4 con la línea de las marcas enviadas. Modo desactivado con cola vacía: `OFFLINE_DISABLED` y borrado total. Con cola, sigue entregando.
- Re-vinculación con cola de otro `deviceId`: el motor la vacía con la identidad anterior y no registra la clave nueva hasta terminar (después reinicia `seq` y la cadena). `activation-view.tsx` envía `previousDeviceId` leído de la base sin crearla.

### Adenda 1 · latido
- `sendHeartbeat` sin firmante envía solo con la cookie, sin cabeceras `X-Kiosk-*`, y fuerza `queue: null` y `ready.offline: false`. Desaparece `NO_SIGNER`; se acepta `rosterVersion: null`. `HeartbeatScheduler.notifyContact()` aplaza el siguiente latido 5 minutos y la estación lo llama tras cada marca en línea correcta. El latido se crea siempre; el firmante solo existe con clave registrada.

### F7 · estación sin conexión
- K1: sin selector de tipo, aviso de asignación posterior, botón «Marcar» y texto bajo la cámara de la Adenda 1 (igual para todos, `text-sm`). Marcar con red incierta: intento en línea con tiempo límite de 6 s y, si falla la red, se guarda sin conexión con la foto ya capturada.
- K2 con comprobante agrupado 3 + 3 y nombre accesible por letras, anuncio completo y «Mostrar 10 segundos más» una sola vez. K3.0 (dos intentos con detector local), K3.1, K3.2, K3.6 y K3.8 como paneles que sustituyen la estación, K3.4 y K3.5. K3.7 usa «Sin conexión. Este quiosco no guarda marcas sin internet…».
- **K3.3 (Adenda 1):** con `consent = false` no se lee ningún fotograma, no se llama al detector y el sobre lleva `face: null`, `selfie: null`, `selfieOmitted: "CONSENT_NOT_COVERED"` (pruebas con espías en `submit-flow.test.ts` y sobre de menos de 2 KB sin imagen). Los textos son los de la sección «Adenda 1» de la nota UX, con una sola fuente en `station-texts.ts`. Sin padrón cargado nunca se supone el consentimiento (K3.8).
- Textos del quiosco pasados a «usted», etiquetas de 10 px subidas a 12 px y botón de cerrar del modal a 44 px; el movimiento solo con `motion-safe`.

### F8 · arranque sin red
- `/kiosk/sin-conexion` es estática (`○` en el build) y monta la estación con la configuración leída de IndexedDB. El service worker guarda su caché `checkin-kiosk-offline-shell-<hora>-<build>` solo cuando la estación lo pide por `postMessage` (con la lista de recursos cargados, el detector incluido); también lee del HTML de la página los scripts y estilos de su ruta. Como mucho 2 generaciones.
- `/kiosk` sin red con el shell caliente redirige (302) a la ruta estática; sin shell, comportamiento anterior (`offline-kiosk.html`). Garantías de la 0.5.1 intactas: lista permitida, `/api/*` y `/connectivity.txt` sin interceptar, y el shell se purga con `PURGE_PRIVATE_CACHE` (cierre de sesión) y `PURGE_KIOSK_SHELL` (revocación, desvinculación, modo desactivado). El detector (`/kiosk-face/`) se sirve de caché y nunca se guarda por navegación.
- El service worker pasa de 4,4 KB a unos 8,4 KB: se sube el límite «ligero» de la prueba de 5 KB a 10 KB. Sigue siendo vanilla, sin Workbox.

### F9 · K4
- Con cola > 0 el modal avisa («Este quiosco tiene N marcas sin enviar. Conéctelo a internet…»), deshabilita Desvincular con el motivo enlazado por `aria-describedby` y entiende el error 409 `OFFLINE_QUEUE_NOT_EMPTY`. El lector QR usa el video de la propia cámara del quiosco con `BarcodeDetector`; la autorización se verifica sin red, borra la cola, no se puede reutilizar y deja un recibo que se envía en el siguiente contacto.
- **Límite:** Safari de iPadOS no tiene `BarcodeDetector` y el ADR no autoriza una librería de QR. En esos equipos el modal ofrece pegar el código de la autorización; leer el QR en iPad exige autorizar `jsQR` u otra librería (decisión pendiente).

### Provisionales por indicación del coordinador (UX Adenda 1)
- **P-UX-15:** si la cámara no está disponible sin red, Marcar queda deshabilitado para todos con «No se pudo tomar la foto. Avise a su supervisor para registrar la marca.».
- **P-UX-16:** K2 ya no muestra «Código {código}»; sin primer nombre dice «¡Gracias!».
- **P-UX-17:** tiempo mínimo común de «Guardando…» de 1,2 s (`OFFLINE_SAVING_MIN_MS`), con máximo de 3,5 s. El valor real debe fijarse midiendo la detección en las tablets del piloto.

### Verificación
- `npx tsc --noEmit`: sin errores en mis archivos. `eslint` en `src/app/kiosk` y `src/lib/kiosk-offline`: sin errores.
- Pruebas de esta oleada: 28 archivos nuevos o ajustados con más de 200 pruebas. `npm run build` correcto con `/kiosk/sin-conexion` estática.
- Suite completa: fallan 4 pruebas de `src/lib/punch/offline/process.test.ts` (procesador B5, en curso del backend) y hay errores de tipos en `kiosk-state.test.ts` y `receive.test.ts` del backend. Nada de frontend.

### Hallazgos y pendientes
1. **Latido y compuerta de consentimiento.** `loadKioskOfflineMode` devuelve `null` con la compuerta cerrada (hoy siempre, la lista está vacía), así que con el flag encendido ningún quiosco ejecuta el latido, ni K0, ni la sonda. La Adenda A1 y la #25 piden latido en todos los quioscos. Propuesta para el backend: con el flag encendido y la compuerta cerrada devolver `{ branchEnabled: false }` en vez de `null`.
2. **Contrato `selfieOmitted`.** El encargo decía `selfieOmitted: true`; el ADR y el fixture usan `null | "CONSENT_NOT_COVERED"`. Se implementó el contrato del ADR.
3. **Detector de rostro:** el spike S-2 (latencia ≤ 300 ms, Safari) y S-1/S-3 siguen sin hacerse; todo lo de plataforma (`persist()`, `durability: "strict"`, WASM en iPad) está sin medir en equipo real. Sin el WASM copiado (`npm run predev` o `prebuild`) el detector falla y la estación responde «No se pudo tomar la foto».
4. **Flujos `/pair` y OTP** no envían `previousDeviceId` (solo `activate`); falta cablearlos si se quiere cubrir la re-vinculación por esas vías.
5. **Antiinundación** (5 marcas por código y hora) vive en memoria de la página: se reinicia si se recarga el quiosco.
6. Sin pruebas interactivas de DOM (el proyecto no tiene jsdom): el flujo de «Marcar» se prueba como lógica pura (`submit-flow`) y la interfaz con marcado estático.

## Oleada 3 · frontend

Alcance: F10 a F16 (ADR 040 §7.2) y los tres arreglos de la oleada 2. Versión 0.6.0. Sin commits.

### Arreglos de la oleada 2
- **`nextSeq`:** `bootstrap.ts` acepta `nextSeq` en la respuesta de `device-key` y llama a `store.startChainAt(nextSeq)` solo con la cola vacía (reinicia `lastSeq`, la cadena de hash y los rangos por día).
- **`previousDeviceId`:** `link-client.ts` (`postKioskPair`, `postOtpVerify`) lo añade desde `readPreviousDeviceId`; `/pair` lo usa en el código OTP y en el emparejamiento de quiosco (BYOD sin cambios).
- **Antiinundación:** 5 por código y hora ahora se guarda en IndexedDB (`meta["floods"]`, con poda); sobrevive a recargar el quiosco.

### Biblioteca compartida `src/lib/kiosk-offline/panel/`
`types`, `format` (retraso, hora, comprobante, textos fijos), `choice` (hora y tipo sin valor por defecto, motivos rápidos, campos del formulario), `filters` (URL), `queries` (solo servidor, siempre con alcance), `connectivity-view` (en línea = contacto en 12 min), `cut-view`, `messages`, `backend-actions`. Todo con pruebas.

### Pantallas
- **A1 Asistencia:** botón conmutable «Registradas sin conexión (N)», sucursal, quiosco, rango de fechas (máx. 31 días), cuarta tarjeta KPI (7 días), enlace «Intentos rechazados (N) ›», búsqueda por comprobante, bloque «Sin colaborador asignado» en Pendientes, rótulo, «Duplicada · no cuenta» y retraso en tablas y tarjetas. La casilla del lote de una marca que exige revisión individual queda `aria-disabled` con el motivo «Revisión individual: confirme la identidad»; esas filas muestran «Revisar» en lugar de «Aprobar».
- **A2/A3 detalle y aprobación:** bloque «Registrada sin conexión» (hora según el quiosco, intervalo, estimada), aviso del estado del quiosco, evidencia por bandera, radios de hora y de tipo sin selección inicial con «Más favorable al colaborador» (solo entradas/salidas), marcas del día, errores `role="alert"` con foco al primer radio, motivos rápidos y texto fijo del rechazo.
- **Adenda 1 (sin foto):** bloque «Sin foto» neutro que sustituye la sección biométrica; nota de aprobación obligatoria con solo los tres motivos rápidos de la Adenda y la ayuda «No hace falta explicar por qué no hay foto».
- **A3b:** `AssignDialog` con combobox accesible (alcance desde la base), nota obligatoria, «Asignar y aprobar / dejar pendiente» y «Descartar marca».
- **A4:** `?vista=intentos`, 30 días, foto solo al pulsar «Ver foto» (`/api/admin/kiosk-offline/submissions/{id}/selfie`), «Borrada», motivos neutros y «Marca alterada» en advertencia.
- **D1/D2:** columnas Conexión y Marcas sin enviar (espacio %, «Casi llena», «Sin reporte»), avisos (reloj, alterada solo ADMIN, 7 días), tres KPI, «Ver marcas» (`?origen=sin-conexion&quiosco=<id>`), descarte de lote de quiosco revocado y QR de borrado solo con 7 días o más.
- **S1/S2:** interruptor `role="switch"` por sucursal dentro del diálogo de edición, con confirmación, resultado en `role="status"` y «Último cambio». **Sale deshabilitado** con «Antes de activarlo hay que actualizar el texto del consentimiento biométrico (revisión legal pendiente).» porque `CONSENT_VERSIONS_COVERING_KIOSK_OFFLINE` está vacío; desactivar nunca se bloquea. Insignia «Sin conexión: activado» en la tabla.
- **Configuración:** tarjeta «Quioscos sin conexión» (umbral 1 a 48 h) bajo «Asistencia y Tolerancia»; solo ADMIN edita.
- **N1/N2:** cortes con «Puede estar incompleto» y «Requiere recálculo» en tabla y detalle (botón Recalcular abre la compuerta existente). `ClosePeriodDialog` suma «Quioscos sin sincronizar» con casilla y nota de 10 caracteres (`acknowledgeOfflineKiosks`, `offlineNote`), integrada con la confirmación de marcas en revisión de la 0.5.1 (intacta) y también reacciona al código `OFFLINE_KIOSKS_UNACKNOWLEDGED` del servidor. Los `text-xs` del diálogo pasaron a `text-sm` (P-UX-11).
- **P1 portal:** rótulo, estado, comprobante agrupado, «Hora ajustada por tu supervisor: …», texto fijo del pie; las duplicadas no se listan y nunca se muestran alertas ni intentos.

### Acoplamiento con el backend
La interfaz llama al servidor solo por `panelBackend` (reexporta `src/app/admin/kiosk-offline-actions.ts`: `assignOfflineSubmission`, `discardOfflineSubmission`, `discardRevokedKioskBatch`, `setBranchKioskOffline`, `updateKioskOfflineAlertHours`, `issueKioskWipeAuthorization`). El formulario de aprobación envía `chosenTimeSource`, `chosenTimeAt`, `chosenType` (los lee `approveInput`). Lista de quioscos del cierre: `loadUnsyncedKiosks`. No se editó ningún archivo del backend salvo el catálogo de banderas (ver Hallazgos 2).

### Archivos
Nuevos: `src/lib/kiosk-offline/panel/*` y `link-client.ts`; en Asistencia `offline-parts`, `offline-actions`, `offline-choice-fields`, `offline-filter-bar`, `receipt-search`, `unverified-block`, `attempts-view`, `attempt-photo`, `employee-combobox`; en Dispositivos `device-offline-parts`; en Sucursales `branch-offline-section`; en Configuración `components/kiosk-offline-threshold`. Modificados: páginas y tablas de Asistencia, Dispositivos, Sucursales, Configuración, Cortes, Nómina `[id]`, portal `marcar`, `store/bootstrap/punch-service`, `pair-client`, `review-presentation`, `review-selection`, `flag-catalog`.

### Pruebas y verificación
- Nuevas: `offline-ui`, `offline-approve`, `device-offline`, `branch-offline-section`, `cut-view`, `messages`, `connectivity-view`, `choice`, `filters`, `queries`, `format`, `link-client`, ampliadas `store`, `bootstrap`, `punch-service`, `cortes-ui`, `surfaces-3a-ops`, `recent-punches-accordion`, `review-selection`.
- `npx tsc --noEmit` limpio; `npx vitest run` completo en verde (tras ajustar `relative` en la tabla de intentos por la prueba U-1); `npm run build` correcto.

### Hallazgos y pendientes
1. **Filtros duplicados con el backend.** `src/lib/punch/review-filters.ts` (backend) y `panel/filters.ts` + `panel/queries.ts` (frontend) resuelven lo mismo con alfabeto de comprobante y `normalizeReceipt` propios. No se editaron los archivos del backend (`review.ts`, `review-queries.ts`, `run-review.ts`); conviene unificar en una sola fuente.
2. **Edición mínima en `flag-catalog.ts`** (backend): etiqueta e icono de `OFFLINE_SELFIE_OMITTED` según la Adenda 1, con su prueba ajustada.
3. **Sin dato todavía:** evidencia de `POSSIBLE_DUPLICATE` (falta la otra marca), insignia «Cambio posterior al cierre» (espera la especificación de nómina) y «Marca alterada» se deriva de envíos `INTEGRITY_FAILED` de 30 días.
4. **Formato de hora:** `formatTime` entrega «08:41 p. m.» (dos dígitos); la nota UX escribe «8:41». Se mantuvo el formato único de la aplicación.
5. **iPad:** sigue sin `BarcodeDetector` (límite ya registrado en F9).
6. **Prueba manual pendiente** (sin jsdom en el proyecto): foco del combobox, anuncio de `role="status"`, 360 px y zoom al 200 % en tablas de Asistencia y Dispositivos; las tablas pasan a tarjetas bajo 640 px.
7. **README canónico de la bóveda** (`CheckIn/README.md`) sigue en 0.5.1; actualizar al aprobar QA.

## Oleada 3 · backend

Estado: B7 a B12 implementados, sin commit. `tsc` limpio, build verde, `vitest` 322 archivos / 4679 pruebas en verde; único fallo: `tests/qa-admin-overflow-movil.test.ts` por `attempts-view.tsx:47` (archivo del frontend en curso, no del backend). No se tocó la BD `checkin` ni se creó otra migración.

### FIRMAS PARA FRONTEND (F10 a F16)

Acciones de servidor en `src/app/admin/kiosk-offline-actions.ts` (`"use server"`). Todas devuelven `{ ok: true, … } | { ok: false, code, error }` (tipos en `src/lib/kiosk-offline/admin-types.ts`, mensajes en `OFFLINE_ADMIN_MESSAGE`). `panelBackend` en `src/lib/kiosk-offline/panel/backend-actions.ts` ya apunta a ellas (único cambio mío en esa carpeta).

| Acción | Entrada | Éxito | Códigos de error |
|---|---|---|---|
| `assignOfflineSubmission` | `{ submissionId, employeeId, then: "APPROVE"\|"PENDING", note }` (nota 5-500) | `{ punchId, status }` | FORBIDDEN, NOT_FOUND, INVALID, ALREADY_RESOLVED, EMPLOYEE_OUT_OF_SCOPE, OWN_PUNCH, NO_EMPLOYMENT, PERIOD_CLOSED, TIME_CHOICE_REQUIRED, TYPE_CHOICE_REQUIRED, EVIDENCE_UNREADABLE, APPROVAL_NOT_ALLOWED |
| `discardOfflineSubmission` | `{ submissionId, note }` (5-500) | `{}` | FORBIDDEN, NOT_FOUND, INVALID, ALREADY_RESOLVED |
| `discardRevokedKioskBatch` | `{ deviceId, reason: "STOLEN"\|"DECOMMISSIONED"\|"OTHER", note }` (10-500) | `{ discarded, skippedPeriodClosed, remaining }` (tope 200 por llamada; repetir si `remaining`) | FORBIDDEN, NOT_FOUND, INVALID, DEVICE_NOT_REVOKED, NOTHING_TO_DISCARD |
| `setBranchKioskOffline` | `{ branchId, enabled, expectedChangedAt? }` | `{ enabled, changedAt }` | FORBIDDEN, NOT_FOUND, INVALID, FEATURE_DISABLED, CONSENT_NOT_READY, STALE |
| `updateKioskOfflineAlertHours` | `{ hours }` (entero 1-48) | `{ hours }` | FORBIDDEN, INVALID, NOT_FOUND |
| `issueKioskWipeAuthorization` | `{ deviceId, note }` (10-500) | `{ qr (JWS), expiresAt, authorizationId }` | FORBIDDEN, NOT_FOUND, INVALID, NOT_STALE_7D, NOT_CONFIGURED |

Reglas: ADMIN y SUPER_ADMIN para B8 y para el descarte por lote; asignar y descartar una marca sin colaborador lo hace cualquier revisor de su alcance (el supervisor solo su sucursal); asignar un intento `KIOSK_REVOKED_AFTER` solo el ADMIN y solo con `then = "PENDING"`. La compuerta de consentimiento sigue vacía: activar una sucursal responde `CONSENT_NOT_READY`.

Aprobación (`approvePunch`, `FormData`): campos nuevos `chosenTimeSource` (`DEVICE_DECLARED`\|`ESTIMATED`\|`OTHER`), `chosenTimeAt` (ISO UTC, solo cuenta con `OTHER`) y `chosenType` (`CLOCK_IN`\|`CLOCK_OUT`\|`BREAK_START`\|`BREAK_END`); los mismos que ya emite `choiceFields()`. Códigos nuevos en `ReviewFormState.code`: `NOTE_REQUIRED`, `TIME_CHOICE_REQUIRED`, `TYPE_CHOICE_REQUIRED`, `INVALID_CHOICE`, `NO_EMPLOYMENT_AT_CHOSEN_TIME`; `fieldErrors` ahora admite `time` y `type` además de `reason` y `note`. Una marca con bandera `manualOnly` exige nota de 5 o más caracteres; elegir hora o tipo en una marca que no vino de un quiosco sin conexión es `INVALID_CHOICE`.

Lecturas (módulos de servidor, sin acción propia):
- `src/lib/punch/review-filters.ts`: `parseReviewFilters(searchParams, role)` → `{ filters, rangeClamped }` (`origen=sin-conexion`, `quiosco`, `sucursal`, `desde`, `hasta`; rango máximo 31 días; el supervisor no cambia de sucursal), `normalizeReceipt`. `listPending/listReviewed/listRecent/countPending` aceptan `filters` como último parámetro opcional.
- `ReviewRow.offline?` (`receipt, deviceId, deviceName, typeSource, occurredAtSource, duplicateOfId`); `PunchDetail.offlineDetail?` (`submissionId, receipt, receivedAt, deviceCapturedAt, estimatedAt, anchorAt, intervalFrom, intervalTo, clockTrusted, pinVerified, onDeviceFaces, selfieOmitted, selfieOmissionConsistent, kiosk{id,name,state,…}, needsTimeChoice, needsTypeChoice, individualReview, favorableTimeSource, sameDayPunches[]`). `HistoryEntry.choices?: string[]` con «Hora elegida: … · antes …» y «Tipo elegido: …».
- `src/lib/punch/offline/review-lists.ts`: `listUnverifiedSubmissions(scope)`, `listRejectedAttempts(scope, now)` (30 días; integridad solo ADMIN), `findByReceipt(scope, input)`, `loadOfflineReviewSummary(scope, now)`, `readAttemptSelfie`. Ruta `GET /api/admin/kiosk-offline/submissions/{id}/selfie` (no-store, audita `biometrics.selfieView`, 503 si falla la auditoría, 404 si está fuera de alcance, borrada o vencida).
- Cierre de nómina: `closePayrollPeriodAction` acepta `acknowledgeOfflineKiosks` (`true`/`on`) y `offlineNote` (10-500). Bloqueo: `code = "OFFLINE_KIOSKS_UNACKNOWLEDGED"`, `offlineKiosksCount`. Se evalúa después de las marcas en revisión (`PENDING_PUNCHES_UNACKNOWLEDGED` conserva su comportamiento). `PeriodAlerts.unsyncedKiosks[]` (`id, name, reason: PENDING_QUEUE|NO_CONTACT_SINCE_END, lastSeenAt, oldestPendingDay`) alimenta el diálogo; vacío con el flag apagado.
- `favorableTimeSource(type, declared, estimated)` en `src/lib/punch/offline/approval-choice.ts` (entrada y fin de descanso, la más temprana; salida e inicio de descanso, la más tardía).

### B7 · Revisión
- `run-review.ts`: `approvePunch` resuelve hora y tipo con `resolveApprovalChoice`, recomprueba relación laboral (`employedOn`) y periodo de la hora elegida, y audita `timeChoice`/`typeChoice`. Punto único `onOfflinePunchApproved` (también tras aprobación masiva).
- `assign.ts`: `assignSubmission`, `discardSubmission`, `discardRevokedBatch`. La asignación reutiliza `createOfflinePunch` (extraído de `process.ts`, pasos 6 a 9 del §2.8) y `evaluateRowClock`; la foto no pasa por el motor facial (la identidad la confirma la persona). Sin consentimiento cubierto: sin `selfieKey` en el Punch, `OFFLINE_NO_BIOMETRIC_CONSENT` y borrado de la foto de la bandeja en 24 h. Con hora no fiable o tipo por confirmar, «Aprobar» responde `TIME_CHOICE_REQUIRED`/`TYPE_CHOICE_REQUIRED` y no escribe nada (el frontend debe ofrecer «Dejar pendiente»). Un quiosco revocado o suspendido nunca se aprueba al asignar.

### B8 · Ajustes
`admin-settings.ts` (`setBranchOffline`, `updateAlertHours`, `issueWipeAuthorization`) con dependencias inyectadas (`admin-deps.ts`). `setBranchOffline` usa UPDATE condicional por `kioskOfflineChangedAt`. El QR vale 30 min, lleva `authorizationId` aleatorio, y la auditoría `kiosk.offline.wipeAuthorizationIssued` (la que `wipe-receipt` busca) no guarda el token. Exige cola reportada con marcas de 7 días o más (`NOT_STALE_7D`).

### B9 · Cortes y nómina
- `cut-warnings.ts`: equipos con clave offline activa sin contacto en 15 min, o con cola cuyo día más antiguo es ≤ fecha del corte, se guardan en `DailyBranchCut.syncWarningsJson` y salen en el PDF y el correo («Puede estar incompleto»), también al reenviar y al descargar. Solo con el flag encendido.
- Al aprobar una marca sin conexión cuyo día ya tiene corte (o el anterior si es ≤ 08:00): `requiresRecalcAt`, `lateOfflinePunches + 1` y notificación `DAILY_CUT_RECALC_REQUIRED`. Recalcular limpia ambos.
- `unsynced-kiosks.ts` (compartido por diálogo y cierre) y `KIOSK_OFFLINE_PERIOD_STALE` (`notifyPeriodStale`, provisional hasta la spec de nómina).

### B10 · Trabajo programado
`POST /api/internal/kiosk-offline/jobs` (`x-cron-secret`, presupuesto 7 s) y paso `kiosk-offline` en `biometrics-jobs.yml` (mismo archivo, cron horario, valida `has("processed")`). Hace: procesa la bandeja; alertas (equipo sin conexión más del umbral dentro del horario, marcas de 7 días, huecos, alteración, desfase de reloj, PIN que no corresponde ≥ 3 por equipo, código y día), con `dedupeKey`; purga fotos de la bandeja con `selfieDeleteAfter` vencido (si un Punch usa la misma clave solo suelta la referencia). Cada paso falla por separado.

### B11 · Notificaciones
`notification-text.ts` (9 tipos, textos solo con nombres de equipo y sucursal, cantidades y fechas; el código de empleado solo en PIN no corresponde, dirigido a ADMIN), `notify.ts` (centro del ADR 039). Aviso de lote por equipo al terminar una tanda del procesador (`dedupeKey kofl-batch:{equipo}:{primer seq}`), solo con 2 o más marcas.

### B12 · Despliegue
Variables en `.env.example` (sin valores). Sección «ADR 040» en `DESPLIEGUE.md`: generación y rotación de claves, orden BD → backend → frontend → cron → Acceso Guiado → flag, y las dos migraciones (`20261210000500_kiosk_offline_queue`, `20261210000600_kiosk_offline_selfie_omission`) a aplicar por el dueño.

### Decisiones y desviaciones (revisar)
1. «Requiere recálculo» se marca al aprobar (no al crear): el corte solo cuenta marcas aprobadas. La `dedupeKey` es `cut-recalc:{cutId}:{generatedAt}` (el ADR decía `cut-recalc:{cutId}`) para volver a avisar tras recalcular.
2. Los manejadores de aprobación se registran en los puntos de entrada reales (`reviewDeps`, `bulkDeps`, `createProcessDeps`), no por efecto de módulo.
3. El aviso de lote exige 2 o más marcas; una marca suelta no avisa.
4. `approveInput` usa los nombres que ya emitía el frontend (`chosenTimeSource`, `chosenTimeAt`, `chosenType`).
5. Se actualizó `tests/qa-aprobacion-marcajes.test.ts` (regex de `countPending(scope` tolera el parámetro opcional de filtros; el invariante se mantiene).

### Pruebas añadidas
`approval-choice`, `review-filters`, `run-review-offline`, `assign` (21), `review-lists`, `approval-handlers`, `process` (+2 lote), `review.test` (historial), `review-validation-offline`, `notification-text`, `admin-settings`, `cut-warnings`, `unsynced-kiosks`, `jobs`, `daily-cut-sync-warnings`, `offline-close` (cierre de nómina) y `tests/qa-adr040-offline-jobs-workflow.test.ts`.

### Pendientes
- Frontend: consumir `OfflineDetail`, filtros y listas; ajustar `attempts-view.tsx:47` (falla la guarda de desborde móvil).
- Ejecutar las dos migraciones y los ensayos con base real (los `*.integration.test.ts` quedan omitidos sin base).
- La guarda legal sigue cerrada: sin versión del aviso que cubra el modo, ninguna sucursal puede activarlo.


## Correcciones QA

Origen: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-offline-quiosco|QA]] (APROBADO CON OBSERVACIONES). Sin commits; tsc limpio, vitest 327 archivos / 4.735 pruebas en verde (125 omitidas por falta de base), build correcto.

- **H-1 (`/marcar` con el flag apagado).** El pie «Si marcaste en un quiosco sin conexión…» ahora se muestra solo con `KIOSK_OFFLINE` encendido (`offlineEnabled` en `RecentPunchesAccordion`, pasado desde `page.tsx` y `PortalShell`). Se eligió el flag y no «solo si hay marcas sin conexión» porque el pie es un aviso previo para quien aún no tiene ninguna (ADR §Alcance: `/marcar` no cambia sin el flag; con él, el aviso informa antes de la primera marca). `tests/qa-adr040-marcar-sin-flag.test.tsx` pasó de `it.fails` a pruebas en verde (apagado, vacío y encendido).
- **H-2, H-3 y H-4 (una sola implementación).** La fuente única es `src/lib/kiosk-offline/panel/{filters,format,queries}.ts`.
  - H-2: `hasta` < `desde` **intercambia los extremos** (conserva la intención de quien filtra; el rango sigue acotado a 31 días). Documentado en `parseOfflineFilters`.
  - H-3: `parseOfflineFilters(raw, role)` ignora `sucursal` para SUPERVISOR; su alcance en SQL ya la fijaba.
  - H-4: `findByReceipt` excluye `INTEGRITY_FAILED` en la consulta para quien no es ADMIN o SUPER_ADMIN y responde `NOT_FOUND`.
  - Código muerto borrado: `src/lib/punch/review-filters.ts` y su test, los parámetros `filters` y la función `scoped` de `review-queries.ts`, y `findByReceipt`, `listRejectedAttempts`, `listUnverifiedSubmissions` y `loadOfflineReviewSummary` de `punch/offline/review-lists.ts` (queda solo `readAttemptSelfie`, que usa la ruta de la foto). Un solo alfabeto del comprobante (`envelope.ts`) y un solo normalizador (`panel/format.ts`).
  - `tests/qa-adr040-filtros-coherencia.test.ts` se reescribió sin `it.fails` (alfabeto, normalización, rango, H-2, H-3, H-4); pruebas añadidas en `panel/filters.test.ts` y `panel/queries.test.ts`.
- **H-5 (ajena a la #24).** Fallo del test, no de producción: `tests/qa-adr039-integration.test.ts` creaba las solicitudes con el reloj de la base y comparaba contra un `NOW` fijo. El test ahora fecha las solicitudes en `NOW` antes del recordatorio. Verificado contra la base desechable `qa_h5_tmp` (31 migraciones aplicadas con `DATABASE_URL` y `DIRECT_URL` fijadas; línea `Datasource "db": PostgreSQL database "qa_h5_tmp"`): 34 de 34 pruebas en verde; la base se borró y la `checkin` no se tocó.
- **O-1 (sin cambio de comportamiento).** HU-9, marca sin conexión frente a marca en línea: la bandera `OFFLINE_POSSIBLE_DUPLICATE` y `PENDING` van en la marca sin conexión, que es **la que llega**. Justificación: la marca ya registrada nunca se toca (ADR §2.6) y ambas quedan visibles con una sola contando, así que el efecto en nómina es el mismo. La spec debe actualizar «la posterior queda pendiente».


## Ronda 1 (CR)

Origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - marcaje-offline-quiosco|CR]] (CAMBIOS REQUERIDOS, ronda 1). Sin commits. tsc limpio; vitest 332 archivos y 4.772 pruebas en verde (125 omitidas por falta de base); build de producción correcto. No se tocó la base `checkin` ni se creó ninguna base desechable (todas las pruebas son sin base).

- **B-1 (bloqueante).** `sync-engine.ts`, `wipe.ts` y `heartbeat.ts` (con firmante) usan `credentials: "omit"`: la firma basta (§5.1) y la cookie del equipo nuevo ya no invalida el drenaje del anterior. El latido sin firmante conserva la cookie (`same-origin`, Adenda 1). `tests/kiosk-offline-drain-previous.test.ts`: de punta a punta, un `SyncEngine` real con IndexedDB falsa y la ruta `/api/kiosk/offline/sync` real, con un navegador simulado que adjunta la cookie del equipo nuevo salvo `credentials: "omit"`; el lote del equipo anterior se recibe y la cola queda en cero. Regresión: con la cookie adjunta el servidor sigue dando 401 `KIOSK_DEVICE_INVALID`. El servidor no cambió (se descartó la aceptación opcional de la cookie por `previousDeviceId`: añade superficie sin necesidad).
- **M-1.** `evaluateKioskState` aplica `relinkedFromSameBrowser` solo al corte por `sessionExpiresAt`; con `status = REVOKED` o `revokedAt` no nulo el corte de revocación manda siempre. process.ts y assign.ts lo heredan. Pruebas: cuatro casos nuevos en `kiosk-state.test.ts` y `process.test.ts` (revocado + `previousDeviceId` declarado: marca posterior `KIOSK_REVOKED_AFTER`, anterior `PENDING_REVOKED`; sesión vencida + re-vinculado sigue normal). **Prueba de posesión: valorada y no implementada.** Tras M-1 el residuo es solo un quiosco con la vinculación vencida (no revocado) cuya marca se trata como normal si alguien con la clave de sucursal declara su id; exigirla obliga a conservar la clave anterior en el equipo tras re-vincular (hoy se borra si no hay cola) y a cambiar el contrato de `/device-key`. Se deja a Pendientes si el dueño lo quiere (aditiva, con vectores nuevos).
- **M-2.** El bloque B7 de `run-review.ts` rige siempre que el destino sea APPROVED (`to === "APPROVED"`), también en CHANGE; la bitácora del cambio incluye `timeChoice` y `typeChoice`. Para que sea posible elegir, `changeSchema`, `changeInput` y `changePunchDecision` aceptan `chosenTime`, `chosenTimeAt` y `chosenType` (opcionales). Pruebas en `run-review-offline.test.ts` (5) y `review-validation-offline.test.ts` (3). **Pendiente de interfaz:** `ChangeForm` aún no muestra los campos de elección; hoy un cambio a APPROVED de una marca dudosa devuelve el error de elección como mensaje general (seguro, pero sin forma de resolverlo desde ese formulario).
- **m-1.** El latido programa `processPendingSubmissions` con `after()` de `next/server` (guía `04-functions/after.md`). Prueba: la evaluación no corre antes de responder y se ejecuta al vaciar la cola de `after`.
- **m-2.** `hideIntegrity(scope)` (ahora exportada de `panel/queries.ts`) se aplica en `readAttemptSelfie`; un SUPERVISOR no obtiene la foto de «Marca alterada». Prueba en `review-lists.test.ts`.
- **m-3.** `applyWipeReceipt` recibe `auth.kid`: un recibo `UNLINKED` u `OFFLINE_DISABLED` firmado con una clave retirada no retira la vigente ni pone en cero la cola vigente. `wipe-receipt-service.test.ts`.
- **m-4.** La autorización de borrado por QR exige `expiresAt` legible y vigente (`AUTHORIZATION_EXPIRED`) y es de un solo uso (`AUTHORIZATION_USED`, por la bitácora `kiosk.offline.wipe`). Al ser definitivos, el cliente descarta el recibo ante un 409 (antes lo reintentaba sin fin). Carrera residual: dos recibos simultáneos con la misma autorización podrían pasar ambos; el efecto es idempotente.
- **m-5.** Nuevo `kiosk-offline/admin-schemas.ts` con esquemas zod `.strict()` para `setBranchOffline`, `updateAlertHours`, `issueWipeAuthorization`, `assignSubmission`, `discardSubmission` y `discardRevokedBatch`; una clave desconocida es `INVALID`. El patrón de `review-validation.ts` usa `z.object` sin `.strict()`; aquí se añadió `.strict()` como pidió el CR. Pruebas en `admin-settings.test.ts` y `assign.test.ts`.
- **O-4.** La efímera ECDH de `crypto-client.ts` es `extractable: false`; los vectores y las pruebas cruzadas con el cliente de referencia siguen en verde.
- **O-5.** `scripts/copy-kiosk-face-assets.mjs` verifica SHA-256 del modelo (`b4578f35…0152f`, calculado del archivo vigente de `public/kiosk-face`; el paquete `@mediapipe/tasks-vision` no incluye el `.tflite`) y de los dos archivos WASM copiados (versión 1.3.0); si no coinciden o falta el modelo, sale con código 1. `tests/kiosk-face-assets-hash.test.ts` (modelo real, alterado y ausente).
- **M-2 (interfaz).** `ChangeForm` (vía `ReasonForm`, prop `choice`) muestra los controles de A2/A3 de la aprobación (`OfflineChoiceFields`: radios sin valor por defecto, «Más favorable» solo en entrada y salida) y los motivos rápidos de la Adenda 1 solo si el destino es APPROVED y la marca sin conexión tiene banderas; valida en cliente, envía `chosenTimeSource`, `chosenTimeAt` y `chosenType`, y pone `TIME_CHOICE_REQUIRED` y `TYPE_CHOICE_REQUIRED` junto al campo con foco al primer radio. `NOTE_REQUIRED` al cambiar una decisión cae ahora en el campo `reason` (antes `note`, sin efecto visible). Los motivos rápidos miden 44 px. Pruebas `change-form-choice.test.tsx` y `change-note-error.test.ts`; tsc limpio, vitest 334 archivos y 4.779 pruebas en verde, build correcto.
- **O-1.** `deploy.yml`: paso «Comprobar configuración del modo sin conexión» antes de `netlify deploy`, que ejecuta `scripts/check-kiosk-offline-config.ts` (la misma validación del guard de arranque). Con el flag apagado no puede fallar (sale en 0 sin leer claves); encendido y con clave ausente o inválida falla nombrando la variable, sin valores. Se añadió el mapeo de la variable `CHECKIN_FLAG_KIOSK_OFFLINE` y de los tres secretos al entorno del job, y su envío a Netlify con `--secret-env` solo si están definidos (DESPLIEGUE ya afirmaba que el workflow los pasaba, pero no lo hacía). Documentado en [[GeboArt.Dev/Proyectos/CheckIn/DESPLIEGUE]]. Pruebas: `tests/check-kiosk-offline-config-script.test.ts` y `tests/deploy-workflow-kiosk-offline.test.ts`.

### Archivos tocados
`src/lib/kiosk-offline/{sync-engine,wipe,heartbeat,service,crypto-client,admin-settings}.ts`, `admin-schemas.ts` (nuevo), `panel/queries.ts`, `src/lib/punch/{run-review.ts,offline/kiosk-state.ts,offline/assign.ts,offline/review-lists.ts}`, `src/lib/admin/review-validation.ts`, `src/app/admin/asistencia/actions.ts`, `src/app/api/kiosk/heartbeat/route.ts`, `src/app/api/kiosk/offline/wipe-receipt/route.ts`, `scripts/copy-kiosk-face-assets.mjs`, `scripts/check-kiosk-offline-config.ts` (nuevo), `.github/workflows/deploy.yml` y las pruebas citadas.

### Pendientes
- Decidir si se implementa la prueba de posesión de `previousDeviceId` (M-1).
- Crear en los Environments la variable `CHECKIN_FLAG_KIOSK_OFFLINE` y los tres secretos antes de encender el flag (O-1).

## Ronda 2 (CR)

Origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - marcaje-offline-quiosco|CR]] (ronda 2). Sin commits. tsc limpio; vitest 334 archivos y 4.785 pruebas en verde (125 omitidas sin base); build correcto. No se tocó la base `checkin`.

- **R2-1 (bloqueante).** `applyWipeReceipt` ya no rechaza por vencimiento: basta que la autorización se haya emitido para ese equipo, sea de un solo uso y el recibo venga firmado. Si `now > expiresAt` (o no hay `expiresAt` legible) audita `kiosk.offline.wipe` con `lateReceipt: true`. Se eliminó el código `AUTHORIZATION_EXPIRED`. La vigencia de 30 min la sigue comprobando el quiosco al borrar. Prueba: QR emitido hace 2 h y no usado devuelve ok (204) y deja la auditoría con `lateReceipt`.
- **R2-2.** Cliente: `applyAdminWipe` guarda los `authorizationId` usados en `meta` (`usedWipeAuthorizations`, últimos 200, antes de borrar) y rechaza `INVALID` un id ya usado aunque su recibo ya se enviara. Servidor: `AUTHORIZATION_USED` con `deletedItems > 0` audita `kiosk.offline.wipeRejected` (rango de `seq`, `rejection`) antes del 409. Carrera de dos recibos simultáneos: tras escribir su `wipe`, si hay más de un recibo con la misma autorización, audita además `wipeRejected` con `rejection: AUTHORIZATION_RACE`; ambos quedan auditados (sin restricción única en BD para no migrar). Pruebas: segundo escaneo tras enviar el recibo, rechazo auditado con rango, sin rastro si no declara borrado, carrera.
- **deploy.yml.** La comprobación de configuración va antes de `prisma migrate deploy`; `CHECKIN_ENV` se define una vez en el entorno del job y se envía a Netlify (`--secret-env`) y a la comprobación, así ambos ven el mismo valor. Prueba nueva en `tests/deploy-workflow-kiosk-offline.test.ts`. DESPLIEGUE.md documenta que el Environment `staging` debe tener `CHECKIN_FLAG_KIOSK_OFFLINE=off` (o los tres secretos) antes del próximo despliegue manual.

### Archivos tocados
`src/lib/kiosk-offline/{service,wipe}.ts`, `wipe-receipt-service.test.ts`, `wipe.test.ts`, `.github/workflows/deploy.yml`, `tests/deploy-workflow-kiosk-offline.test.ts`.

### Pendientes
- Incluir el `.tflite` en el commit (CR). Decidir la prueba de posesión de `previousDeviceId` y el `migrate deploy` en cada push a `main`.
- Si se quiere impedir la carrera en lugar de auditarla: restricción única en BD (requiere migración).


## Entrega

Commit `ef1d6a3` en `development` (2026-12-11), autorizado por el dueño. Migraciones `20261210000500` y `20261210000600` sin aplicar. Merge a main y despliegue: no autorizados.

## Adenda 2 · backend

Origen: Adenda 2 del [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]] (B13). Sin commits. Estado: B13 y B14 completos. tsc limpio; vitest 336 archivos y 4.809 pruebas en verde (125 omitidas sin base); build correcto.

### Contrato de `capability` (para frontend, F17 a F20)

- **Catálogo cerrado:** `import { CAPABILITY_CODES, CAPABILITY_LEVELS, type CapabilityReport } from "@/lib/kiosk-offline/capability"` (módulo sin dependencias, usable en cliente). Códigos: `INSECURE_CONTEXT`, `NO_WEBCRYPTO_P256`, `NO_INDEXEDDB`, `NO_STORAGE_API`, `NO_WASM_SIMD`, `NO_CAMERA`, `NO_SERVICE_WORKER`, `NOT_INSTALLED`, `UNSUPPORTED_BROWSER`, `LOW_QUOTA`, `NOT_PERSISTED`, `NO_WAKE_LOCK`, `LOW_MEMORY`.
- **Latido (`POST /api/kiosk/heartbeat`, firmado y por cookie):** campo opcional `capability: { level: "OK" | "WARN" | "UNSUPPORTED", reasons: CapabilityCode[] }`, estricto: máximo 12 códigos, sin repetidos, solo del catálogo; `UNSUPPORTED` exige al menos un motivo. Código desconocido, más de 12, repetidos o claves extra: `400 INVALID_INPUT`. Si se omite, el servidor no toca lo guardado.
- **Efecto en el servidor:** `UNSUPPORTED` guarda `offlineEligible = false`, `offlineIneligibleReason = "UNSUPPORTED_DEVICE"` y `offlineCapabilityJson = { level, reasons, reportedAt }`; manda sobre el cálculo de cuota de la cola. `OK` o `WARN` guardan solo el JSON y, si el equipo estaba marcado `UNSUPPORTED_DEVICE`, quitan ese motivo (la elegibilidad se recalcula con el siguiente `device-key` o informe de cola). Un equipo marcado `UNSUPPORTED_DEVICE` que registra clave sigue no elegible.
- **`device-key`:** `ineligibleReason` puede valer `"NOT_PERSISTED" | "LOW_QUOTA" | "UNSUPPORTED_DEVICE"`. `/api/kiosk/offline/config` sigue respondiendo `enabled: false, reason: "DEVICE_NOT_ELIGIBLE"` (sin campo nuevo).
- **Cuota:** `MIN_FREE_QUOTA_BYTES` = 512 MiB. `meetsMinimum` en el cliente (F17) lo decide frontend.
- **D1 (datos, para F20):** `DeviceOfflineView.capability: { kind: "UNSUPPORTED" | "UNCERTIFIED"; text: string; reasons: CapabilityCode[] } | null` (`null` si nunca reportó). Componente de lectura propio en `src/app/admin/dispositivos/device-capability-note.tsx`, ya conectado en `device-table.tsx`: frontend no necesita tocarlo.

### Cambios (B13 y B14)

- **Cuota:** `MIN_FREE_QUOTA_BYTES` = 512 MiB (`policy.ts`); `evaluateEligibility(storage, unsupportedDevice?)` devuelve `UNSUPPORTED_DEVICE` si se indica.
- **Latido:** `capabilitySchema` estricto en `schemas.ts` (catálogo de 13 códigos en `capability.ts`, máximo 12 sin repetidos, `UNSUPPORTED` con al menos un motivo). `recordContact` lo guarda en cookie y firmado; informe idéntico y de menos de 1 h no escribe. Con `UNSUPPORTED`, la cola firmada no vuelve elegible al equipo; sin informe nuevo, un equipo ya marcado sigue marcado. `registerDeviceKey` respeta la marca.
- **Migración aditiva** `20261211000100_device_offline_capability` (`Device.offlineCapabilityJson JSONB`): ensayada con `DATABASE_URL` y `DIRECT_URL` fijadas en una base desechable creada y borrada (más su base sombra); `migrate deploy` correcto y `migrate diff` sin diferencias. La base `checkin` no se tocó. La aplica el dueño.
- **D1:** `capabilityView` y `CAPABILITY_REASON_TEXT` en `panel/connectivity-view.ts` (los textos de motivo los valida `ux-designer`); `page.tsx` entrega el JSON solo a ADMIN; componente `device-capability-note.tsx` conectado en `device-table.tsx` (tabla y tarjetas). OK y WARN se ven como «Compatible sin certificar» porque ninguna clase es nivel A.
- **B14:** [[GeboArt.Dev/Proyectos/CheckIn/DESPLIEGUE]] sección 5 (ficha A y B, lista de no soportados, preparación del equipo y nota del piloto sin tablet) y la migración añadida a la lista.

### Archivos tocados
`src/lib/kiosk-offline/{capability(nuevo),policy,telemetry,schemas,service,route-support}.ts`, `panel/connectivity-view.ts`, `src/app/api/kiosk/heartbeat/route.ts`, `src/app/admin/dispositivos/{page.tsx,device-table.tsx,device-capability-note.tsx(nuevo)}`, `prisma/schema.prisma`, migración nueva; pruebas `telemetry.test.ts`, `service-capability.test.ts` (nuevo), `panel/connectivity-view.test.ts`, `tests/kiosk-offline-capability.test.ts` (nuevo).

### Pendientes
- Aplicar la migración (dueño). `ux-designer` valida los textos de motivo de D1.
- F17 debe enviar `capability` en el latido y tratar `meetsMinimum = false` como `LOW_QUOTA` en el cliente.

## Adenda 2 · frontend

Autor: frontend-dev · 2026-12-11 · Tareas F17 a F20, versión 0.6.1. Sin commits. Sin flag no cambia nada: el host solo existe con `KIOSK_OFFLINE`.

### Archivos
Nuevos: `src/lib/kiosk-offline/{device-check,device-probe,qr-reader}.ts` y sus pruebas, `device-texts.test.tsx`. Modificados: `bootstrap.ts` (estado `UNSUPPORTED`, dependencia `assess`), `heartbeat.ts` y `use-kiosk-connection.ts` (`capability`), `connection-view.ts` (detalle de K0), `station-texts.ts`, `shell-warmup.ts` (`prepareAndWarmShell`), `kiosk-offline-host.tsx`, `kiosk-offline-views.tsx` (`useQrScan`, `DeviceCheckNotice`), `deactivation-modal.tsx`, `kiosk-connection-status.tsx`, `terminal-view.tsx`, `tests/kiosk-offline-sw-shell.test.ts`, `package.json` y `package-lock.json`.

### Decisiones
- **F17.** `assessKioskDevice` es pura; `probeKioskDevice` es el adaptador. Usa el catálogo de `capability.ts` del backend. `bootstrapOffline` comprueba antes de pedir config o generar claves; con UNSUPPORTED devuelve `UNSUPPORTED` (ya no se confunde con `NETWORK`). `capacityMeetsMinimum = false` genera `LOW_QUOTA` y bloquea. El resultado se guarda en `meta` con el hash del agente. La cámara se abre una sola vez por agente (resultado en caché) para no competir con la estación; **riesgo por verificar en el iPhone:** en iOS un segundo `getUserMedia` puede silenciar el primero. `NOT_PERSISTED` queda solo en el servidor (excepción D-2).
- **Vinculación.** En vez de tocar `activation-view`, `/pair` y OTP, el aviso se muestra en la primera carga de la estación tras vincular (clave `device-check-ack` = `deviceId`): cubre los tres flujos. Agentes de iOS en modo instalado no llevan `Safari/`, por eso no se usa como criterio.
- **Nivel B.** Ningún equipo es nivel A: todo equipo compatible ve «aún no está en la lista de equipos probados» una vez por vinculación.
- **F18.** `QrReaderPort` y `createQrReader` (nativo si anuncia `qr_code`; si no, `jsqr` por `import()`). `QrScanLoop` valida forma y ≤ 2.048 caracteres, procesa una vez por texto repetido y se detiene al cerrar K4. Pegar el código sigue visible. `applyConstraints` a 1280x720 no se implementó: depende de S-4.
- **F19.** El host llama `prepareAndWarmShell`: carga el detector y el fragmento de jsqr (solo import, sin lector) y luego lista recursos. Prueba del service worker: el fragmento listado se guarda y se sirve con la red caída. En el build, jsqr queda en su propio fragmento.
- **F20.** D1 lo hizo el backend (`device-capability-note.tsx`); frontend no lo duplicó.
- **Dependencias.** `jsqr` 1.4.0 exacta en `dependencies`. **Desviación:** `qrcode` ya era dependencia de producción (QR de emparejamiento y de borrado en D1), así que no pasa a `devDependencies`; se fijó en 1.5.4.

### Textos provisionales (pendientes de `ux-designer`)
Todos los de B6 en `station-texts.ts` (título, cuerpo, motivos, pie, «Entendido», aviso, bloqueo y memoria, detalle de K0) y las líneas del lector («Si no se lee, pegue aquí…», «No se pudo iniciar el lector…»). El aviso «sin certificar» no tiene título propio.

### Verificación
`tsc` limpio; `vitest` 340 archivos y 4.884 pruebas en verde (125 omitidas sin base); `npm run build` correcto.

### Pendientes
Spikes S-1, S-2 y S-4 en iPhone y portátiles; validar la lectura del QR del fixture a 640x480 con cámara real; textos de `ux-designer`.

## Adenda 2 · correcciones UX y QA

Autor: frontend-dev · 2026-12-11 · Versión 0.6.1, sin commits. Origen: UX Adenda 2 (AD2.2, AD2.3, H-1) y QA Adenda 2 (A2-1, A2-2, H-6). Relacionado: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - marcaje-offline-quiosco]], [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-offline-quiosco]], [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]].

### Cambios
- **Textos finales.** `station-texts.ts`, `panel/connectivity-view.ts` y `device-capability-note.tsx` aplican la tabla AD2.2: clave nueva `UNCERTIFIED_NOTE`, `INSECURE_CONTEXT` con texto propio, motivos con causa primero y marca «provisional» retirada. P-UX-18 (banda de K0 «Este equipo no guarda marcas sin internet», sin línea de detalle) y P-UX-19 («Puede marcar sin conexión · modelo aún no probado») quedan como **provisionales del orquestador** hasta que el dueño responda.
- **H-1.** Nueva razón de panel `UNSUPPORTED` (`StationPanelReason`): el host la expone cuando el equipo es no compatible y el bloqueo era `NOT_READY` o `NO_ROSTER`; el panel dice «Este equipo no puede guardar marcas sin internet…» en vez de culpar a la lista de colaboradores.
- **Accesibilidad.** Escape cierra el aviso (`closeOnEscape`, ambos tipos), `aria-describedby` con cuerpo, motivos y pie, y tono `info` para el equipo no probado sin avisos (`warning` solo con `NO_WAKE_LOCK` o `LOW_MEMORY`; `error` para no compatible).
- **A2-2.** `DeviceCheckNotice` es modal solo para `UNSUPPORTED`; OK y WARN ven una región no modal fija abajo, descartable, una vez por vinculación (misma clave `device-check-ack`).
- **A2-1.** Nuevo `camera-session.ts`: la estación abre su cámara con `openStationCamera` y el sondeo lee `getSettings()` de su pista viva; si la estación no la tiene, el sondeo abre una propia y la cierra antes de devolver, y la estación espera. Además se corrige que un `getUserMedia` resuelto tras desmontar quedaba sin parar. De paso el sondeo pide `facingMode: "user"` (cierra A2-3).
- **H-6.** El test HU-7 de `tests/qa-adr040-offline.integration.test.ts` ahora separa dos casos: re-vinculado tras **vencimiento** (se excusa, `ACCEPTED`) y re-vinculado tras **revocación** (manda la revocación, `REJECTED` / `KIOSK_REVOKED_AFTER`).

### Pruebas añadidas
`camera-session.test.ts` (6 de concurrencia con cuenta de pistas vivas, máximo 1, y cableado por fuente), `device-texts.test.tsx` (textos finales, tono, no modal, `aria-describedby`, Escape), `kiosk-offline-station.test.tsx` (panel H-1), `connectivity-view.test.ts` (textos de D1) y la separación de H-6.

### Verificación
`tsc` limpio; `vitest` 342 archivos y 4.900 pruebas en verde (132 omitidas sin base); `npm run build` correcto. **H-6 no se ejecutó contra base real**: el entorno no tiene `CHECKIN_TEST_DB_URL` ni credenciales a mano y el acceso al `.env` fue denegado; queda pendiente crear la base desechable.

### Pendientes
Respuesta del dueño a P-UX-18 y P-UX-19; ejecutar H-6 con base desechable; pruebas M-1 y S-1 en equipo real (A2-1 sigue por confirmar en iOS).


## CR 0.6.1 · observaciones

Corregidas O-1 a O-5 y P-1 de [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - equipo-minimo-quiosco-v0-6-1|CR 0.6.1, Ronda 1]]. Sin commit.

Ronda 2: corregidas O-1b (`while` en `probeCameraSettings`), O-2b (`close()` del `<dialog>` en `useLayoutEffect`), O-4b (región `aria-live` siempre montada) y O-5b (`UNSUPPORTED` sin motivos → `null`), cada una con prueba. tsc, vitest (4.909) y build en verde. Sin commit.

- **O-1:** `camera-session.ts` espera al sondeo y a la apertura en curso, y lleva un contador de generación. Solo el stream vigente se registra; el obsoleto se detiene, y una apertura superada antes de abrir falla con `STATION_CAMERA_SUPERSEDED` sin abrir cámara. Pruebas: dos aperturas con resolución en orden inverso (máximo 1 pista viva, la vigente registrada) y dos aperturas esperando un sondeo.
- **O-2:** el aviso de equipo no compatible es un `<dialog>` con `showModal()`, que atrapa el foco y deja inerte el resto (incluida la cabecera).
- **O-3:** se quitó el listener de `document`. Escape llega por el evento `cancel` del `<dialog>` y por `onKeyDown` en la `section` del aviso compatible.
- **O-4:** el aviso no modal va dentro de un contenedor `role="status" aria-live="polite"`.
- **O-5:** `device-check.ts` añade `sanitizeReasons` (quita repetidos y códigos fuera de `CAPABILITY_CODES`, luego recorta a 12) y `normalizeStoredAssessment` (descarta lo guardado en `meta` si `level` no es válido). `toCapabilityReport` y el arranque del host los usan.
- **P-1:** `deactivation-modal.tsx` pone `maxLength={MAX_QR_TEXT_LENGTH}` y valida con `isPlausibleWipeToken` antes de `applyToken`; si no cuadra, muestra `WIPE_INVALID_TEXT`.
- **Pruebas ajustadas:** el catálogo de `qr-reader.test.ts` admite `deactivation-modal.tsx` como importador, y el de `device-check.test.ts` ya no espera repetidos.
- **Verificación:** tsc limpio, vitest 342 archivos en verde (14 omitidos, los de base de datos) y build correcto.

- Entrega 0.6.1: commit `a2ba018` en `development` (2026-12-11), autorizado por el dueño. Migración `20261211000100` sin aplicar.
