---
tags: [CheckIn, implementacion]
tipo: implementacion
proyecto: CheckIn
adr: 38
version: 0.4.0
fecha: 2026-12-09
estado: Bloques 0, 1 y 2 implementados, pendientes de QA; sin commit; migración aplicada en BD local
---
# Impl - ADR 038: Motor de validación facial real y prueba de vida (Bloques 0 y 1)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] (aprobado 2026-12-09, opción C)

## 1. Estado por tarea

| Tarea | Estado | Dónde |
|---|---|---|
| T-B01 guard de arranque | Hecha | `src/lib/domain/biometrics/config.ts`, `src/instrumentation.ts` |
| T-B02 `/api/health` y humo del despliegue | Hecha | `src/app/api/health/route.ts`, `.github/workflows/deploy.yml` |
| T-B03 resultado de `uploadSelfie` | Hecha | `src/app/api/punches/route.ts`, `src/app/api/kiosk/punch/route.ts` |
| T-B04 referencia ilegible | Hecha | `src/lib/punch/face-check.ts` |
| T-B05 foto de referencia | Hecha | `src/app/api/admin/punches/[id]/reference-photo/route.ts`, `src/lib/punch/review-queries.ts` |
| T-B06 purga de selfies | Hecha | `src/lib/punch/selfie-purge.ts`, `src/app/api/internal/biometrics/purge-selfies/route.ts` |
| T-B07 versión de consentimiento | Hecha | `src/lib/domain/biometrics/consent.ts`, `src/app/api/employee/biometric-consent/route.ts` |
| T-B08 interfaz, fábrica, circuito | Hecha | `src/lib/domain/biometrics/*`, `src/lib/punch/evaluate.ts` |
| T-B09 migración | Creada, **sin aplicar** | `prisma/migrations/20261209000000_add_face_engine_adr038/` |
| T-B10 servicio y contenedor | Hecha (modelos y contenedor sin ejecutar) | `services/face/`, `docker-compose.yml`, `.github/workflows/face-service.yml` |
| T-B11 cliente HTTP | Hecha | `src/lib/domain/biometrics/selfhosted.ts` |
| T-B12 benchmark | Solo el script local, **no ejecutado** | `services/face/scripts/benchmark.mjs` y `services/face/README.md` |
| T-B13 enrolamiento | Hecha | `src/lib/devices/invitations.ts`, `src/app/api/onboarding/complete/route.ts` |
| T-B14 backfill | Script y tests, **no ejecutado** | `src/lib/domain/biometrics/backfill.ts`, `scripts/biometrics/backfill-face.ts` |
| T-B15 reintentos | Hecha | `src/lib/punch/recheck.ts`, `src/app/api/internal/biometrics/recheck/route.ts`, `.github/workflows/biometrics-jobs.yml` |
| T-B16 endpoints de enrolamiento | Hechas | `src/app/api/admin/biometrics/enrollment-status/route.ts`, `src/app/api/admin/employees/[id]/face/reenroll/route.ts` |
| T-B17 | Fuera de alcance | fase 2 AWS |

## 2. Decisiones de implementación (no explícitas en el ADR)

- **Fallo seguro central**: `checkFace()` (`src/lib/punch/face-check.ts`) es la única vía de verificación para móvil y quiosco. Sin referencia `ACTIVE` con vector, o con `REENROL_REQUIRED`, devuelve `NO_REFERENCE` sin llamar al motor. Si el vector no descifra devuelve `REFERENCE_UNREADABLE`. Cualquier excepción devuelve `ENGINE_UNAVAILABLE`. Nunca compara contra un buffer vacío.
- **Banderas**: `evaluatePunch` usa `faceStatus` y `livenessStatus`; `FACE_MIN_SCORE` se eliminó. Banderas nuevas: `FACE_ENGINE_UNAVAILABLE`, `FACE_NO_REFERENCE`, `FACE_REFERENCE_UNREADABLE`, `FACE_CAPTURE_INCONCLUSIVE`, `SELFIE_UPLOAD_FAILED`, y las informativas `LIVENESS_INCONCLUSIVE` y `LIVENESS_FAILED_INFO` (no cambian el estado). El modo informativo de la prueba de vida existe como opción de `evaluatePunch` (`livenessMode`), pero ninguna empresa lo activa todavía (la configuración por empresa corresponde al ADR de la Spec #25b).
- **Sin motivos hacia el colaborador** (Spec #25b P-5): las respuestas de `/api/punches` y `/api/kiosk/punch` filtran con `publicFlags()` las banderas `FACE_*`, `LIVENESS_*` y `SELFIE_UPLOAD_FAILED`, y añaden `review`. Se retiró `faceScore` de la respuesta. Se conserva `flags` (solo geocerca, QR y reloj) porque el frontend actual de `/marcar` lo recorre.
- **Selfie fallida**: si la subida falla, `selfieKey` queda `null` y se crea la marca con `SELFIE_UPLOAD_FAILED`; no se programa reintento biométrico (no hay selfie que reintentar).
- **Cifrado**: formato versionado `[0x43 0x4B 0x01][IV][TAG][CT]` con clave exclusiva `BIOMETRIC_ENCRYPTION_KEY` (64 hex). Fuera de producción, sin variable, se usa una clave de desarrollo. `encryptBiometricTemplate(data, clave)` con clave explícita conserva el formato sin prefijo (lo usa el cifrado de Novedades).
- **Fallback legado de `crypto.ts` (documentado, a eliminar)**: `decryptLegacyBiometricTemplate` y `legacyKeyCandidates` solo los usa el backfill para leer lo cifrado antes del ADR 038 (clave biométrica, `SESSION_SECRET` y clave por defecto, todas con `sha256` del texto, como hacía el código antiguo). Lo cifrado con la clave por defecto se trata como comprometido (`KEY_COMPROMISED`). Se elimina en una entrega posterior, una vez verificado el recifrado. El runtime ya no descifra el formato sin prefijo.
- **Re-enrolamiento**: columna `EmployeeInvitation.purpose` (`ONBOARDING` o `REENROL`), no listada en §5.7.1 pero necesaria para T-B16. El canje `REENROL` exige foto, no crea dispositivo y deja el estado `ACTIVE`. Los canales `INVITATION` y `KIOSK` emiten la misma invitación; el canal queda en la bitácora.
- **Reintentos**: `BiometricRecheck.nextAttemptAt` es nulable (null = resuelto o agotado). Backoff 1, 5, 15 y 60 min, 4 intentos, con arrendamiento de 2 min para evitar doble proceso. Solo adjunta `resultJson`; no toca el estado de la marca.
- **Purga**: usa `occurredAt` (aprovecha el índice existente), conserva el marcaje, pone `selfieKey = null` y `selfiePurgedAt`, y borra el `BiometricRecheck`. Tope de 500 por ejecución.
- **Servicio**: JavaScript ESM con JSDoc (sin paso de compilación), solo `node:http`. Imagen sobre Debian slim + distroless en lugar de Alpine, porque ONNX Runtime no admite musl. Detector YuNet, extractor SFace y vida MiniFASNet (ver `services/face/MODELOS.md`). El `score` se normaliza para que el umbral del motor valga 0.80.
- **Endpoints administrativos**: ruta `/api/admin/employees/...` literal del ADR (el resto del panel usa `empleados`). La respuesta de re-enrolamiento añade `token` e `inviteUrl` (sin ellos la invitación no se puede entregar).
- **Despliegue**: `deploy.yml` ahora exige y pasa `FACE_ENGINE`, `FACE_SERVICE_URL`, `FACE_SERVICE_TOKEN`, `BIOMETRIC_ENCRYPTION_KEY` y `CRON_SECRET`; sin ellos el guard impide que el sitio arranque. La prueba de humo falla si `faceEngine` es `mock` o `faceConfig` no es `ok`.

## 3. Dependencias nuevas (solo `services/face`, registro oficial de npm)

| Paquete | Versión instalada | Rango en `package.json` | Uso |
|---|---|---|---|
| `onnxruntime-node` | 1.31.1 | `^1.31.1` | inferencia ONNX en CPU |
| `sharp` | 0.35.6 | `^0.35.6` | decodificación WebP/JPEG |
| `vitest` (dev) | 3.2.7 | `^3.2.7` | pruebas del servicio |

`npm audit --omit=dev` en `services/face`: 0 vulnerabilidades. La app raíz no recibió dependencias nuevas.

## 4. Verificación (2026-12-09)

- `npx tsc --noEmit`: sin errores.
- `eslint` sobre todos los archivos tocados y nuevos: 0 errores y 0 advertencias (los 24 errores de otros archivos no tocados, p. ej. `no-explicit-any` en rutas DGT, ya existían en HEAD).
- `npm test`: 212 archivos pasan, 7 omitidos (ya omitidos antes), 3128 pruebas pasan y 43 omitidas, más 5 de `test:flight`. Incluye las 52 pruebas del servicio facial (`services/face/test`).
- `npm run build`: compilación correcta con Next 16.4.5; las rutas nuevas aparecen como dinámicas.
- `services/face`: `npm test` 52 pruebas en verde (dobles y fixtures, sin red ni modelos).
- No se ejecutó: migración, backfill, benchmark, `docker build` ni `docker compose` (Docker no está instalado en esta máquina), ni ninguna descarga de modelos.

Pruebas nuevas: `tests/qa-adr038-guard.test.ts` (T-Q01), `qa-adr038-fallo-seguro` (T-Q02, T-Q03, T-Q06), `qa-adr038-selfhosted` (T-Q04), `qa-adr038-backfill` (T-Q05), `qa-adr038-jobs-admin` (reference-photo, purga, reintentos, endpoints), `qa-adr038-onboarding-enroll` (T-B13) y las del servicio. Se adaptaron `biometrics.test.ts`, `evaluate.test.ts`, `qa-biometria-api`, `qa-kiosk-api` y `qa-devices-api` al contrato nuevo.

## 5. Comandos para el dueño

**Aplicar la migración** (requiere autorización; fijar las dos variables, aprendizaje del proyecto):

```
DATABASE_URL="<url de la base>" DIRECT_URL="<url directa de la base>" npx prisma migrate deploy
```

Para ensayarla antes en una base local desechable, apuntar ambas variables a esa base. Es aditiva (4 enums, columnas nuevas y la tabla `BiometricRecheck`); no borra ni reescribe datos.

**Backfill** (después de aplicar la migración, con el servicio facial activo y respaldo `pg_dump`):

```
npx tsx scripts/biometrics/backfill-face.ts                       # ensayo, no escribe
npx tsx scripts/biometrics/backfill-face.ts --apply --confirm-backup
```

Antes de eso, hasta que se ejecute, las referencias antiguas (formato sin prefijo) no se pueden usar: las marcas de esos colaboradores quedan `PENDING` con `FACE_NO_REFERENCE`.

**Benchmark local**: ver `services/face/README.md` (`node scripts/benchmark.mjs ...`).

## 6. Pendientes y puntos abiertos

- Autorizar y descargar los tres modelos, registrar sus SHA-256 y validar manualmente el pre y postprocesamiento con los pesos reales (`services/face/MODELOS.md`). El código de inferencia no pudo probarse contra modelos reales.
- Calibrar umbrales (`FACE_MATCH_THRESHOLD`, `FACE_PAD_THRESHOLD_*`) con pruebas internas y ataques de voluntarios (ADR §9.0).
- Elegir host del contenedor (Q1) y configurar secretos del entorno y el secreto `FACE_DEPLOY_HOOK_URL` si se quiere despliegue automático.
- Bloque 3 (QA formal) pendiente; el Bloque 2 (frontend) está en la sección 7.
- Eliminar el fallback legado de `crypto.ts` tras verificar el recifrado.
- Textos del consentimiento (L10) y puntos del abogado (§10 del ADR).

## 7. Bloque 2 (frontend, T-F01 a T-F05)

Fecha: 2026-12-09. Sin commit, sin migraciones, sin cambios en archivos backend del ADR 038 (ver «Ajustes al backend»).

### 7.1 Tareas

| Tarea | Estado | Dónde |
|---|---|---|
| T-F01 marcaje (`/marcar` y quiosco) | Hecha | `src/lib/ui/punch-outcome.ts`, `src/app/marcar/live-punch-card.tsx`, `punch-pad.tsx`, `camera-capture-modal.tsx`, `offline-queue.ts`, `src/app/kiosk/terminal-view.tsx` |
| T-F02 detalle de revisión | Hecha | `src/lib/ui/face-presentation.ts`, `src/app/admin/asistencia/punch-parts.tsx`, `reference-photo.tsx` |
| T-F03 estado biométrico y «Re-enrolar» | Hecha | `src/components/biometrics/*`, `src/lib/biometrics/reenroll-client.ts`, `src/app/admin/empleados/collaborators-table.tsx`, `page.tsx`, `[id]/employee-file-view.tsx`, `employment-loaders.ts` |
| T-F04 onboarding | Hecha | `src/lib/ui/onboarding-face.ts`, `src/app/onboarding/[token]/page.tsx` |
| T-F05 WCAG 2.1 AA, mobile-first | Hecha | transversal (ver 7.3) |
| Etiquetas de banderas nuevas | Hecha | `src/lib/ui/punch-labels.ts` (7 banderas, lenguaje no técnico y sin tono de sanción) |

### 7.2 Decisiones de diseño

- **Mensaje de revisión**: `punchResultMessage` devuelve «Marca registrada, en revisión» y añade entre paréntesis solo las banderas públicas que lleguen (geocerca, QR, reloj); con `flags` vacío ya no quedan paréntesis vacíos. El quiosco muestra el mismo texto en su confirmación y vuelve a espera a los 3 s como antes.
- **Reintento guiado (máx. 2)**: el 422 `FACE_CAPTURE_RETRY` no crea marca. En `/marcar` se reabre el modal de cámara (se desmonta y monta de nuevo para empezar con cámara limpia) con el aviso y `captureAttempt` = 4 − `attemptsLeft` (2 o 3); en el quiosco se conservan código y PIN, se muestra el aviso y se vuelve a tocar «Marcar». El quiosco reinicia el contador si se edita el código o el PIN (otra persona).
- **Marcas diferidas**: `flushQueue` envía `captureAttempt: 3`. Un 422 al sincronizar contaría como «enviado» (los 4xx no se reintentan) y la marca se perdería; con 3 el servidor la deja en revisión.
- **Etiquetas del revisor**: «Rostro coincide», «Posible foto o pantalla», «No concluyente», «Motor no disponible», «Sin foto de referencia», etc. El umbral mostrado (80 %) es el de la escala normalizada del servicio; el valor sin escala del modelo, el motor y la latencia se muestran aparte. Sin `faceStatus` se conserva la presentación anterior por puntaje.
- **Foto de referencia**: `<img>` hacia el endpoint autenticado; al fallar, una segunda petición averigua el código (401, 403, 404, 503) para dar un mensaje preciso y un botón «Reintentar» en 503 o sin red.
- **Estado biométrico**: se lee de `Employee.faceEnrollStatus` en el servidor (tabla y ficha), por lo que la interfaz no consume `GET /api/admin/biometrics/enrollment-status` (sería una segunda fuente para el mismo dato). Se añadió el filtro «Requiere re-enrolamiento» a la tabla. «Re-enrolar» aparece solo para ADMIN, HR y SUPER_ADMIN (los mismos roles del endpoint), en colaboradores activos que no estén «Enrolado».
- **Re-enrolamiento**: el diálogo ofrece los canales `INVITATION` y `KIOSK` (el backend emite la misma invitación; cambia solo el texto de entrega), muestra el enlace con «Copiar» y la expiración, y traduce 401, 403, 404 y 409 (`CONSENT_REQUIRED`, `NO_EMPLOYMENT`) a mensajes accionables.
- **Ficha**: un ex colaborador inactivo sin vector conserva la insignia «Requiere re-enrolamiento biométrico» (aviso de reingreso, ya cubierto por una prueba existente).
- **Onboarding**: los 6 códigos `FACE_*` con 422 descartan la foto y devuelven a la cámara con un mensaje propio; 503 `FACE_ENGINE_UNAVAILABLE` conserva la foto para reenviarla. Se usan textos del frontend (más guiados) en lugar del `message` del servidor.
- **Lo que no se hizo**: no se instaló ninguna dependencia; no se usa `FaceDetector` ni librerías de visión en el cliente (ADR §3).

### 7.3 Accesibilidad (T-F05)

- Avisos de reintento con `role="status"` (componente `Alert` tono advertencia) y `focusOnMount`, de modo que el foco se mueve al aviso y se anuncia; no se usa `role="alert"` para no sonar a sanción. En el quiosco el foco en un `div` no interfiere con el teclado físico.
- Estados del detalle en texto (no solo color), carga de la foto con `role="status"`, errores con texto y acción; objetivos táctiles ≥ 44 px (`Button` md, radios con `min-h-11`, botón «Reintentar» `min-h-11`); `<dialog>` nativo con foco atrapado para «Re-enrolar».
- Cinco estados cubiertos: carga (foto de referencia, envío, «Generar enlace»), vacío («Sin foto de referencia», «Sin enrolar»), error (por código), éxito («Enlace generado», «Marca registrada…») y deshabilitado (botones durante el envío).
- Diseño mobile-first sin cambios de maquetación; los avisos ocupan el ancho disponible en 375 px.

### 7.4 Ajustes al backend

Ninguno. Archivos de backend no tocados.

### 7.5 Verificación (2026-12-09)

- `npx tsc --noEmit`: sin errores.
- `eslint` sobre todos los archivos tocados y nuevos: 0 errores nuevos (quedan 1 error `no-explicit-any` en la línea 63 y 1 advertencia en la 304 de `employee-file-view.tsx`, ambos preexistentes en HEAD).
- `npm test`: 218 archivos pasan, 7 omitidos, 3202 pruebas pasan y 43 omitidas, más 5 de `test:flight`.
- `npm run build`: compilación correcta.
- Pruebas nuevas: `src/lib/ui/punch-outcome.test.ts`, `face-presentation.test.ts`, `onboarding-face.test.ts`, `src/lib/biometrics/reenroll-client.test.ts`, `src/components/biometrics/biometrics-ui.test.tsx`, `src/app/admin/asistencia/reference-photo.test.tsx`, y ampliaciones en `punch-detail-biometrics.test.tsx`, `collaborators-table.test.tsx`, `camera-capture-modal.test.tsx` y `kiosk-terminal-view.test.tsx`. El proyecto no tiene entorno DOM (jsdom) ni Testing Library: las pruebas son de render estático y de lógica pura; las interacciones (foco, flujo de reintento) quedan para la prueba manual o E2E del Bloque 3.

### 7.6 Pendientes y puntos abiertos

- **Wizard de re-enrolamiento**: `GET /api/onboarding/[token]` no devuelve `purpose`, así que una invitación `REENROL` abre el wizard completo (cédula, PIN, consentimiento, foto) y vuelve a pedir un PIN nuevo. Conviene que el backend exponga `purpose` y el frontend omita los pasos 1 y 2 para `REENROL`.
- Prueba manual en móvil de 375 px y en la tablet del quiosco (cámara, reintento, foco) antes del QA.
- El filtro de la tabla y la columna de estado dependen de que la migración esté aplicada (`faceEnrollStatus`); sin ella la consulta de Colaboradores falla.

## 7. Ajuste de frontend del re-enrolamiento (2026-12-09)

- `GET /api/onboarding/[token]` devuelve `purpose` (`ONBOARDING` o `REENROL`).
- `src/app/onboarding/[token]/page.tsx`: `onboardingFlow()` define los pasos. Con `REENROL` se omiten cédula y PIN (no se envía `pin`). Con consentimiento vigente va directo a la foto (Paso 1 de 1); sin él, consentimiento y foto (2 pasos), y sin botón Atrás hacia pasos omitidos. El alta normal no cambia.
- Pruebas: `tests/qa-adr038-onboarding-reenrol-ui.test.tsx`. No hay entorno DOM en el proyecto, por lo que se prueba la lógica pura y la ruta, no el renderizado interactivo.

## 8. Ejecución operativa local (2026-12-09, autorizada por el dueño en el chat)

Alcance: solo equipo local y base local `checkin` (host localhost). Sin staging, producción, commit ni push.

| Paso | Resultado |
|---|---|
| 1. Modelos | Descargados YuNet (MIT), SFace (Apache-2.0) y MiniFASNet de **facenox/face-antispoof-onnx** (antes suriAI; Apache-2.0, LICENSE verificado). SHA-256 en `services/face/MODELOS.md`. Carpeta `models/` ignorada por git. No se ejecutó ningún script ajeno. |
| 2. Servicio | Arranca en local (Node, 127.0.0.1:8081) con los pesos reales y los tres hash verificados. Con imágenes sintéticas: sin token 401; ruido y plano devuelven NO_FACE; basura 400 INVALID_IMAGE; vector de otro modelo 409. Extractor real: vector de 128 dimensiones con norma 1; liveness real ejecuta y devuelve probabilidad. **No se pudo probar un rostro real** (no hay fotos autorizadas ni fixtures): MATCH, ataque con pantalla o foto y calibración quedan pendientes. Latencia p50 35 ms y p95 47 ms sobre 100 solicitudes, **solo detector** (imagen sin rostro): no representa el criterio R3. |
| 3. Respaldo | `pg_dump -Fc` correcto (309 entradas, 135 KB), `checkin-pre-adr038.dump` en el scratchpad de la sesión. |
| 4. Migración | `20261209000000_add_face_engine_adr038` aplicada; `migrate status`: esquema al día (23 migraciones). |
| 5. Backfill | Dry-run y `--apply --confirm-backup`: 0 procesados, 0 convertidos, 0 en REENROL_REQUIRED. La base local tiene 3 colaboradores y ninguno con plantilla facial (todos `NONE`). |
| 6. Verificación | `tsc --noEmit` sin errores; `npm test`: 219 archivos y 3211 pruebas pasan (7 y 43 omitidas), más 5 de flight. `services/face`: 55 pruebas. |

### Corrección imprescindible al probar con pesos reales

El modelo de vida de facenox no cumple el contrato supuesto (Silent-Face: 80x80 BGR 0-255, 3 clases). Es 128x128 RGB 0-1, recorte cuadrado x1.5 con reflejo de bordes y 2 logits [real, spoof]. Sin cambio, la vida habría dado puntajes erróneos. Cambios: perfil `FACE_LIVENESS_PREPROCESS` (`silentface` por defecto, `minifas`) en `services/face/src/config.mjs`, `src/models/liveness.mjs` y `src/runtime.mjs`; pruebas nuevas en `test/models.test.mjs` y `test/config.test.mjs`. Configuración local: `FACE_LIVENESS_PREPROCESS=minifas FACE_LIVENESS_INPUT_SIZE=128 FACE_LIVENESS_SCALE=1.5 FACE_LIVENESS_REAL_INDEX=0`.

### Pendientes tras la ejecución

- Probar con rostros reales de voluntarios con consentimiento (MATCH, pantalla, foto impresa), medir el benchmark R3 y calibrar umbrales; los de vida (0.30 y 0.70) están pensados para otro modelo.
- Se creó `.env.local` (ignorado por git) con valores de desarrollo generados; contiene los secretos del servicio local.
- El backfill no se pudo validar con datos reales porque no hay plantillas en la base local.

## Correcciones QA ronda 1

Origen: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - ADR038-motor-facial-real|QA ADR 038]] (RECHAZADO). Sin commit, sin cambios de base de datos.

- **D-01 (Alta)**: `src/lib/employment/tx-lifecycle.ts`. `rehireTx` borra en el mismo `update` (misma transacción) `faceTemplateEnc`, `faceEmbeddingEnc`, `faceEmbeddingModel`, `faceEnrolledAt` y `biometricConsentAt`, y fija `faceEnrollStatus=REENROL_REQUIRED` con `faceEnrollReason` `OVER_12M` o `CONSENT_REVOKED`. Se añadieron ambos motivos a `src/lib/ui/face-presentation.ts` para mostrarlos. Revisión de otros caminos: no existe ninguna otra ruta que borre la plantilla, revoque el consentimiento o purgue datos faciales (la purga solo borra selfies de marcas); la baja no toca la referencia por diseño (ADR §5.6). Test: `tests/qa-adr038-rehire-wipe.test.ts` (4 casos).
- **D-03 (Baja)**: opción elegida: ignorar. `src/lib/devices/invitations.ts` solo hashea el `pin` si la invitación no es `REENROL`; el endpoint no rechaza para no romper clientes que lo envíen, y la invitación de re-enrolamiento nunca cambia `pinHash`. `it.fails` pasó a `it` en `tests/qa-adr038-onboarding-enroll.test.ts`.
- **D-04 (informativa)**: `src/app/api/punches/route.ts` y `src/app/api/kiosk/punch/route.ts`. En el P2002 por `clientId` duplicado se llama a `deleteSelfie(selfieKey)` (la clave incluye el `punchId` nuevo, así que no toca la selfie del marcaje original) y un fallo del borrado no altera la respuesta. Test: `tests/qa-adr038-duplicate-selfie.test.ts` (ruta móvil; el quiosco usa el mismo código y no tiene test propio de esta rama).
- **D-02 (Media)**: sección «ADR 038» añadida a `DESPLIEGUE.md` (servicio y host con Q1 pendiente, variables `FACE_*`, perfil `minifas`, `BIOMETRIC_ENCRYPTION_KEY`, `CRON_SECRET`, cron, modelos con SHA-256, orden de despliegue y retirada del fallback legado).

## Correcciones CR ronda 1

Origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - ADR038-motor-facial-real|CR ADR 038]] (CAMBIOS REQUERIDOS). Sin commit, sin cambios de base de datos y sin migración nueva.

- **B-1**: `src/lib/domain/biometrics/backfill-config.ts` (`backfillConfigProblems`) valida la configuración como si fuera producción (clave de 64 hex, `FACE_ENGINE=selfhosted`, servicio y token; http solo en loopback). `scripts/biometrics/backfill-face.ts` la ejecuta lo primero, antes de la base y de `new PrismaClient()`, y sale con código 2 sin escribir. Test: `tests/qa-adr038-backfill-config.test.ts` (incluye ejecutar el script sin clave y con motor `mock`: código 2, en ensayo y con `--apply`).
- **M-1**: `hasCurrentBiometricConsent` (`consent.ts`). `completeEmployeeInvitation` solo sella `biometricConsentAt` y `biometricConsentVersion` en ONBOARDING o en REENROL con consentimiento ausente o de otra versión. `GET /api/onboarding/[token]` devuelve `hasBiometricConsent` (vigente) y `needsConsent`. En `page.tsx`, `onboardingFlow(purpose, needsConsent)` y `needsConsentFrom` muestran el paso de consentimiento cuando hace falta. Tests: `qa-adr038-onboarding-enroll` y `qa-adr038-onboarding-reenrol-ui`.
- **M-2**: `POST /api/onboarding/complete` llama a `createSession` solo si `purpose === "ONBOARDING"` (el servicio devuelve `purpose`). Test: REENROL no emite sesión.
- **M-3**: el canje usa `updateMany({ id, usedAt: null, expiresAt: { gt: now } })`, exige `count === 1` y lanza `INVITATION_ALREADY_USED` (410). Test del doble canje.
- **M-4**: `services/face/src/config.mjs`: en producción `FACE_LIVENESS_PREPROCESS` es obligatoria y se valida contra la tabla `LIVENESS_PROFILE_BY_SHA256` (hash af2381b8... → `minifas`); un hash de vida sin perfil conocido también falla. El `Dockerfile` fija `minifas`, 128, 1.5 e índice 0. Tests en `services/face/test/config.test.mjs`. Consecuencia: un modelo de vida nuevo exige añadir su hash a la tabla.
- **M-5**: purga y reintento con presupuesto de 7 s (`limitReached`), límites 50 y 8, auditoría por lote dentro del bucle (purga cada 10; reintento una por marca, acción `biometrics.recheck`). `biometrics-jobs.yml` repite la llamada mientras `limitReached` (máx. 10 iteraciones en reintento y 20 en purga; usa `jq`).
- **M-6**: cron de reintento `0 * * * *` (cada hora), con el motivo (costo de Actions, ~4.300 min/mes a 10 min) documentado en el workflow. El backoff de 1, 5, 15 y 60 min se aplica con granularidad horaria.
- **M-7**: `backfillEmployeeData` pone `faceTemplateEnc`, `faceEmbeddingEnc` y `faceEmbeddingModel` en null en la misma escritura para `KEY_COMPROMISED` y `UNREADABLE`; esos casos nunca se tratan como `UNCHANGED`.
- **Menor 1**: el descifrado legado vive en `legacy-crypto.ts`, fuera del barrel; solo lo importan `backfill.ts`, el script y sus tests (test que lo verifica).
- **Menor 2**: `cronAuthorized` compara hashes SHA-256 con `timingSafeEqual`; `reconcile` lo reutiliza. Test `qa-adr038-cron-header`.
- **Menor 3**: MATCH con vida pedida y `NOT_EVALUATED` pasa a `INCONCLUSIVE` en `checkFace`. Sigue siendo informativa (`LIVENESS_INCONCLUSIVE`): la marca no cambia de estado, consistente con el diseño actual.
- **Menor 4**: diferido y documentado en `face-check.ts`: el 409 `MODEL_MISMATCH` queda como `REFERENCE_UNREADABLE` (revisión); el recálculo lo resuelven el backfill o el re-enrolamiento.
- **Menor 5**: `CircuitBreaker` semiabierto deja pasar una sola sonda (expira a los `openMs` si no informa); `isOpen` sin efectos. Tests en `qa-adr038-selfhosted`.
- **Menor 6**: `DESPLIEGUE.md` corregido: 8080 en el contenedor y 8081 en compose.
- **Menor 7**: NO se hizo. La lógica de reintento está acoplada al estado de dos componentes grandes y el proyecto no tiene entorno DOM para probar la interacción; extraer el hook sin esa red no es seguro. Queda como deuda.
- **Menor 8**: `reference-photo` añade `HEAD` (misma autorización, sin descifrar ni auditar; 404 si el formato no es versionado) y el diagnóstico del cliente usa `HEAD`. Test en `qa-adr038-jobs-admin`.
- **Menor 9**: `.claude/` no se tocó.

Verificación: `tsc --noEmit` sin errores; eslint sobre archivos tocados sin errores ni advertencias; `npm test` 224 archivos y 3296 pruebas pasan (8 archivos y 48 omitidas); `test:flight` 5/5; `npm run build` correcto; `services/face` `npm test` 61 pruebas en verde.

## Correcciones CR ronda 2
- **R-1.** `OnboardingSuccess` (exportado en `src/app/onboarding/[token]/page.tsx`): en REENROL dice «Tu foto de referencia se actualizó. Sigue marcando con tu código y tu PIN de siempre.», sin botón a `/marcar`. Test en `tests/qa-adr038-onboarding-reenrol-ui.test.tsx`.
- **N-2.** `LIVENESS_PROFILE_BY_SHA256` guarda `{preprocess, inputSize, scale, realIndex}`; en producción `loadConfig` exige que los valores efectivos coincidan con el perfil del hash. Tests en `services/face/test/config.test.mjs`.
- **N-3.** `selfie-purge.ts`: un fallo de Storage se audita (`biometrics.selfiePurgeFailed`, entidad Punch, sin la clave del objeto) y esa fila se excluye 6 h (`PURGE_FAILURE_COOLDOWN_MS`); sin migración. `limitReached` solo es true si hubo `purged > 0`. Tests en `tests/qa-adr038-jobs-admin.test.ts`.
- **N-4.** `biometrics-jobs.yml`: `jq -e 'has("limitReached")'` antes de evaluar; si falla, `exit 1`. Test `tests/qa-adr038-workflow-jobs.test.ts`.
- **Menor 3.** Nueva bandera bloqueante `LIVENESS_NOT_EVALUATED` (MATCH con vida `NOT_EVALUATED`): PENDING, oculta en `publicFlags` (prefijo `LIVENESS_`), etiqueta en `punch-labels.ts`. `face-check.ts` ya no la convierte en `LIVENESS_INCONCLUSIVE`. Tests en `evaluate.test.ts` y `qa-adr038-fallo-seguro.test.ts`.
- **Verificación:** tsc 0 errores; eslint de lo tocado limpio; `vitest run` 3309 pasan (48 omitidas); `test:flight` 5/5; `build` OK; `services/face` 66 pasan.
- **Pendiente para el despliegue:** el servicio facial en producción debe declarar `FACE_LIVENESS_INPUT_SIZE=128`, `FACE_LIVENESS_SCALE=1.5`, `FACE_LIVENESS_REAL_INDEX=0` (el Dockerfile ya los fija).
