---
tags: [CheckIn, qa]
tipo: qa
proyecto: CheckIn
adr: 38
version: 0.4.0
fecha: 2026-12-09
veredicto: APROBADO (ronda 2; ronda 1 RECHAZADO)
---
# QA - ADR 038: Motor de validación facial real y prueba de vida (Bloque 3)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] (aprobado, §9.0: sin piloto ni modo sombra) · Implementación: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR038-motor-facial-real|Impl ADR 038]]

## Veredicto: **RECHAZADO**

Un defecto de gravedad Alta (D-01: el borrado de datos biométricos por reingreso o consentimiento revocado deja el vector facial) y uno Media (D-02: sin documentación de despliegue en la bóveda, que exige T-Q08). Todo lo demás cumple. Lo que depende de rostros reales no entra en el veredicto y consta en «Pendientes de lanzamiento».

## 1. Ejecución (2026-12-09)

| Comando | Resultado |
|---|---|
| `npx tsc --noEmit` | 0 errores |
| `npm test` (vitest + `test:flight`) | 220 archivos pasan, 8 omitidos; 3241 pruebas pasan, 48 omitidas; flight 5/5. Verde |
| `npm run build` | Compilación correcta (Next 16.4.5) |
| `services/face`: `npm test` | 8 archivos, 55 pruebas, verde (dobles y fixtures, sin modelos) |
| Integración real (servicio local con modelos reales, ver §4) | 4 pruebas en modo «up» y 1 en modo «down», verdes. Servicio detenido al terminar (puerto 8081 libre) |

Pruebas añadidas por QA (no tocan código de producción): `tests/qa-adr038-complemento.test.ts` (16), `tests/qa-adr038-integracion-real.test.ts` (opt-in, 5), ampliaciones en `qa-adr038-jobs-admin.test.ts` (+9), `qa-adr038-onboarding-enroll.test.ts` (+4, una con `it.fails` que documenta D-03) y `qa-kiosk-api.test.ts` (+3).

## 2. Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| T-Q01 producción + `FACE_ENGINE=mock` no arranca | `qa-adr038-guard` «producción + FACE_ENGINE=mock falla» y `register()` no llega al bootstrap | OK |
| T-Q01 producción + `FACE_ENGINE` vacío o ausente no arranca | `qa-adr038-guard` «vacío o ausente falla» | OK |
| T-Q01 URL `http://`, ausente o inválida; token < 32 | `qa-adr038-guard` (2 casos) | OK |
| T-Q01 sin `BIOMETRIC_ENCRYPTION_KEY` no arranca y no usa `SESSION_SECRET` ni la clave por defecto | `qa-adr038-guard` + `qa-adr038-complemento` «producción sin clave: no se cifra», «lo cifrado con sha256(SESSION_SECRET) o la clave por defecto no se descifra», «clave vigente distinta no descifra» | OK |
| T-Q01 `NODE_ENV=test` permite el simulado | `qa-adr038-guard` «NODE_ENV=test y desarrollo permiten el simulado» | OK |
| T-Q01 `/api/health` sin secretos; humo rechaza `mock` | `qa-adr038-guard` (health y workflow `deploy.yml` líneas 112-118) | OK |
| T-Q02 timeout | `qa-adr038-complemento` «timeout del motor» (aborta a 200 ms) | OK |
| T-Q02 5xx, 401, 429/503, cuerpo inválido, error de red con el adaptador real | `qa-adr038-complemento` (6 casos): 201 PENDING `FACE_ENGINE_UNAVAILABLE`, `BiometricRecheck` creado, sin token ni selfie en respuesta ni logs | OK |
| T-Q02 circuito abierto | `qa-adr038-complemento` «circuito abierto tras 5 fallos» (la 6.ª marca no llama al servicio) | OK |
| T-Q02 referencia ilegible (y no se compara contra buffer vacío) | `qa-adr038-fallo-seguro` (2 casos) | OK |
| T-Q02 sin referencia / REENROL_REQUIRED | `qa-adr038-fallo-seguro` y `qa-kiosk-api` «sin referencia enrolada» | OK |
| T-Q02 subida de selfie fallida (móvil y quiosco) | `qa-adr038-fallo-seguro` (2) y `qa-kiosk-api` (2, nuevos) | OK |
| T-Q02 nunca rechazo silencioso ni aprobación automática; nunca 5xx | Todos los casos anteriores afirman `status=PENDING` y 201 | OK |
| T-Q03 intentos 1 y 2 devuelven 422 sin marca ni selfie | `qa-adr038-fallo-seguro` (NO_FACE, MULTIPLE_FACES, LOW_QUALITY), `qa-kiosk-api`, `qa-adr038-complemento` (400 INVALID_IMAGE) e integración real (imágenes sin rostro) | OK |
| T-Q03 intento 3 crea la marca en PENDING (`FACE_CAPTURE_INCONCLUSIVE`) | los mismos | OK |
| T-Q03 la cola offline envía `captureAttempt` 3 | `qa-adr038-complemento` «flushQueue … deferred=true y captureAttempt=3» (antes no había test) | OK |
| T-Q04 contrato del servicio con fixtures | `qa-adr038-selfhosted` (16) + `services/face/test` (55) + integración real | OK |
| T-Q05 idempotencia, recifrado, `REENROL_REQUIRED` por causa, clave por defecto comprometida | `qa-adr038-backfill` (9 casos; causas NO_FACE, MULTIPLE_FACES, LOW_QUALITY, LIVENESS_FAILED, UNREADABLE, KEY_COMPROMISED) | OK |
| T-Q06 regresión de `evaluatePunch` (estados, modo informativo) | `evaluate.test.ts` (FACE_*, `LIVENESS_FAILED_INFO` en INFORMATIVE) y `qa-adr038-fallo-seguro` | OK |
| Foto de referencia: alcance del supervisor y auditoría; si falla la auditoría no entrega la imagen | `qa-adr038-jobs-admin` (supervisor otra sucursal 403, auditoría 503 sin imagen, `no-store`, `nosniff`) | OK |
| Purga y reintento exigen `CRON_SECRET` | `qa-adr038-jobs-admin` «Rutas internas de cron» (sin secreto, sin cabecera, incorrecta: 401) | OK |
| Re-enrolamiento y estado: solo ADMIN, HR (y SUPER_ADMIN) | `qa-adr038-jobs-admin` «roles permitidos y rechazados» (ADMIN/HR/SUPER_ADMIN 200/201; SUPERVISOR y EMPLOYEE 403; inactivo 409) | OK |
| Onboarding REENROL no pide PIN | `qa-adr038-onboarding-enroll` «REENROL sin pin: no toca pinHash» y `qa-adr038-onboarding-reenrol-ui` (pasos sin cédula ni PIN) | OK |
| Onboarding REENROL ignora un `pin` enviado por el cliente | `qa-adr038-onboarding-enroll` `it.fails` | FALLA (D-03, Baja) |
| Borrado de foto y vector por reingreso > 12 meses o consentimiento revocado (ADR §5.6.6) | Revisión de código `src/lib/employment/tx-lifecycle.ts:288` | FALLA (D-01, Alta) |
| Integración real: imagen sin rostro | `qa-adr038-integracion-real` (ruido y plano → 422, 422, 201 PENDING `FACE_CAPTURE_INCONCLUSIVE`; `enroll` → `NO_FACE`) | OK |
| Integración real: servicio apagado → PENDING `FACE_ENGINE_UNAVAILABLE` | `qa-adr038-integracion-real` modo down (servicio detenido) | OK |
| Seguridad: logs y respuestas sin imágenes, vectores, tokens ni claves | Logs reales del servicio y de la app revisados (§5) | OK |
| T-Q07 plan de pruebas internas | §6 de este informe | OK (documentado); ejecución PENDIENTE |
| T-Q08 `.env.example` sin valores | `git diff .env.example`: solo claves vacías (`FACE_*`, `BIOMETRIC_ENCRYPTION_KEY`) | OK |
| T-Q08 README 0.4.0 | `package.json` 0.4.0; README con sección ADR 038 y tabla de funciones (QA corrigió la fila `register` y añadió 9 filas) | OK |
| T-Q08 documentación de despliegue | `DESPLIEGUE.md` de la bóveda no menciona `checkin-face`, `FACE_*`, `BIOMETRIC_ENCRYPTION_KEY` ni los cron | FALLA (D-02, Media) |

## 3. Defectos

| ID | Gravedad | Ubicación | Descripción | Esperado vs obtenido |
|---|---|---|---|---|
| D-01 | **Alta** | `src/lib/employment/tx-lifecycle.ts:288` | Al reingresar a un colaborador pasados 12 meses, o con consentimiento revocado, el update pone `faceTemplateEnc: null` y `biometricConsentAt: null`, pero no toca `faceEmbeddingEnc`, `faceEmbeddingModel`, `faceEnrollStatus` ni `faceEnrolledAt`. | Esperado (ADR §5.6 paso 6, Ley 172-13 minimización): foto y vector se borran en la misma transacción y el estado vuelve a `NONE`. Obtenido: el vector biométrico persiste y el colaborador sigue `ACTIVE`; tras volver a consentir, sus marcas se verifican contra el vector viejo sin re-enrolar, aunque la función devuelve `reenrollRequired: true`. Sin test (el cambio del ADR 038 no cubrió esta ruta). Pasos: reingresar a un colaborador con `ACTIVE` y último periodo terminado hace más de 12 meses; consultar `Employee`. |
| D-02 | Media | `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\CheckIn\DESPLIEGUE.md` | T-Q08 exige la documentación de despliegue. El archivo no menciona el servicio facial, sus secretos (`FACE_ENGINE`, `FACE_SERVICE_URL`, `FACE_SERVICE_TOKEN`, `BIOMETRIC_ENCRYPTION_KEY`, `CRON_SECRET`), el hosting del contenedor, los modelos y sus SHA-256, los cron de reintento y purga, ni el orden migración, backfill y guard. | Esperado: sección de despliegue del motor facial. Obtenido: solo en la nota de Implementación y el ADR. |
| D-03 | Baja | `src/lib/devices/invitations.ts:216-217` y `src/app/api/onboarding/complete/route.ts` | El canje de una invitación `REENROL` acepta y aplica un `pin` enviado por el cliente (reemplaza `pinHash`). La interfaz no lo envía. | Esperado: un `REENROL` ignora `pin`. Obtenido: lo aplica. Cubierto por `it.fails` en `qa-adr038-onboarding-enroll.test.ts`; al corregir, cambiar a `it`. |
| D-04 | Informativa | `src/app/api/punches/route.ts:143-146` y `kiosk/punch/route.ts` | Si el INSERT falla por clave duplicada (reintento con el mismo `clientId`), la selfie ya subida queda como objeto huérfano (la purga solo borra por `selfieKey` de marcas). Preexistente. | Sin acción bloqueante. |

Sin defectos en: guard de arranque, fallo seguro, reintentos de captura, cifrado sin respaldo, reference-photo, purga, reintentos de verificación, roles de los endpoints administrativos, contrato cliente-servicio.

## 4. Integración real (local, modelos reales, imágenes sintéticas)

- Servicio `services/face` arrancado en 127.0.0.1:8081 con los tres modelos (YuNet, SFace, MiniFASNet perfil `minifas`) y el token de `.env.local` (no impreso). `/v1/health` responde `ok` con `sface-2021dec@1.0.0`; sin token, 401.
- Ruido y plano de 640x480: `verify` → `NO_FACE`, `enroll` → `NO_FACE` sin vector. En la app: intentos 1 y 2 → 422 `FACE_CAPTURE_RETRY` sin crear marca; intento 3 → 201 `PENDING` con `FACE_CAPTURE_INCONCLUSIVE` y `faceEngine` con el modelo real.
- Token incorrecto → el servicio responde 401 y la marca queda `PENDING` con `FACE_ENGINE_UNAVAILABLE`.
- Servicio detenido: marca 201 `PENDING`, `FACE_ENGINE_UNAVAILABLE`, `faceStatus ENGINE_UNAVAILABLE` y `BiometricRecheck` programado.
- Una referencia con un modelo distinto devuelve 409 `MODEL_MISMATCH` antes de detectar rostro (comportamiento correcto del contrato).
- Servicio detenido al terminar; el puerto 8081 no queda en escucha.
- Latencia: solo se midió el camino sin rostro (47 a 91 ms por solicitud en estas pruebas). No representa R3.

## 5. Seguridad

- Logs del servicio (lista blanca de campos en `services/face/src/logger.mjs`): solo `requestId`, ruta, estado, latencia y códigos; búsqueda del token, la clave biométrica, `base64`, `UklGR` y `embedding` en el log real: 0 coincidencias.
- Cliente HTTP: `console.warn` solo con evento, ruta, estado y código (`selfhosted.ts:50-53`). Probado con 401, 5xx, red y timeout: ni el token ni la selfie aparecen en logs ni en la respuesta.
- Las respuestas al colaborador (`/api/punches`, `/api/kiosk/punch`) filtran `FACE_*`, `LIVENESS_*` y `SELFIE_UPLOAD_FAILED`, no incluyen `faceScore` y solo añaden `review`.
- Ninguna ruta devuelve vectores; la foto de referencia sale solo por el endpoint con alcance, `no-store` y auditoría previa.
- `/api/health` expone `faceEngine` y `faceConfig`, sin URL ni secretos.
- `.env.local` está ignorado por git (`.gitignore:34`) y `services/face/models/` también.
- Observación: en producción el guard no impide una `FACE_SERVICE_URL` https hacia una IP privada o `localhost`; es una decisión de despliegue, no un defecto.

## 6. T-Q07: plan de pruebas internas (sustituye al piloto) — **PENDIENTE DE EJECUCIÓN con rostros reales**

Requisito previo: voluntarios internos con consentimiento escrito (L9 del ADR), sin datos de clientes. Las imágenes se guardan cifradas, fuera del repositorio, y se eliminan al terminar la calibración.

1. **Conjunto**: mínimo 20 voluntarios que cubran tonos de piel, edad, sexo, gafas y barba, anotando el grupo de cada uno. Por voluntario: 1 referencia (enrolamiento por canal supervisado) y 10 selfies genuinas en distintas condiciones (luz baja, contraluz, distancia, ángulo leve) en móvil y en la tablet del quiosco.
2. **Ataques de presentación (200 en total)**: 100 impresos (papel mate, papel brillante, foto de teléfono impresa; recortes y a color) y 100 en pantalla (teléfono, tableta y monitor, con distintos brillos y distancias, incluida reproducción de vídeo). Se capturan con la misma cámara y el mismo flujo de la app, con la prueba de vida activa.
3. **Impostores 1:1**: cada selfie de un voluntario contra la referencia de otro (al menos 2.000 pares) para medir la tasa de falsa coincidencia (FMR).
4. **Métricas y metas**:
   - Detección de ataques: ≥ 95 % de los 200 ataques con `livenessStatus` `FAILED` o `INCONCLUSIVE`, y 0 ataques con `PASSED` y `MATCH` (meta de la Spec #25b §9).
   - Falsos positivos de vida: ≤ 2 % de selfies genuinas con `FAILED`.
   - FMR ≤ 0,1 % a `FACE_MATCH_THRESHOLD`; FNMR por grupo, con la diferencia entre grupos informada y valorada.
   - Latencia: p50, p95 y p99 de `/v1/verify` con el script `services/face/scripts/benchmark.mjs` (500 marcas, concurrencia 2) y también medida desde un entorno equivalente a Netlify; criterio p95 ≤ 1 s (R3) y confirmación en pantalla < 4 s.
   - Tasa de `PENDING` por causa sobre selfies genuinas (`FACE_CAPTURE_INCONCLUSIVE`, `LIVENESS_INCONCLUSIVE`, `MISMATCH`, `ENGINE_UNAVAILABLE`).
5. **Calibración de los umbrales de vida para el modelo `minifas` (facenox)**: los valores iniciales `FACE_PAD_THRESHOLD_FAIL=0.30` y `FACE_PAD_THRESHOLD_PASS=0.70` fueron pensados para otro modelo. Registrar `livenessScore` (probabilidad de clase real) de genuinas y ataques, trazar las curvas APCER y BPCER y elegir `FAIL` donde APCER sea mínimo sin superar el 2 % de BPCER, y `PASS` donde no quede ningún ataque por encima. Si el solape impide cumplir las metas, el ADR prevé la fase 2 (AWS Face Liveness en el enrolamiento) o el adaptador alternativo.
6. **Calibración de `FACE_MATCH_THRESHOLD`** (inicial 0.363 de SFace): barrer el umbral con los pares genuinos e impostores y fijar el que dé FMR ≤ 0,1 %; registrar el FNMR resultante.
7. **Entregable**: informe en `QA/` con las tablas por grupo, los umbrales elegidos y los hash de los modelos usados; los umbrales finales se pasan por variables de entorno y se anotan en `services/face/MODELOS.md`. Hasta entonces el sistema solo puede ofrecerse a clientes con la limitación declarada.

## 7. Pendientes de lanzamiento (no bloquean el veredicto)

1. Ejecutar T-Q07 con rostros reales: MATCH real, ataques impresos y de pantalla, calibración de `FACE_MATCH_THRESHOLD` y `FACE_PAD_THRESHOLD_*`, FMR y FNMR por grupo.
2. Benchmark R3 (p95 ≤ 1 s) con rostros reales y desde un entorno equivalente a Netlify (T-B12).
3. Validar el backfill con datos reales: la base local no tenía plantillas (0 procesados).
4. Elegir el host del contenedor (Q1), crear los secretos del entorno y `FACE_DEPLOY_HOOK_URL`; `docker build` no se ejecutó porque Docker no está instalado en esta máquina.
5. Retirar el fallback legado de `crypto.ts` tras verificar el recifrado en entorno real (§5.9).
6. Textos de consentimiento (L10) y puntos del abogado L1 a L10 (ADR §10).
7. Prueba manual en móvil de 375 px y en la tablet del quiosco (foco, cámara, reintento); el proyecto no tiene entorno DOM para esas interacciones.
8. Tras corregir D-01, D-02 y D-03: repetir este informe (ronda 2).

---

## Ronda 2 (2026-12-09) — Veredicto: **APROBADO**

Los pendientes de lanzamiento de la sección 7 se mantienen y no bloquean.

### Verificación de correcciones

| Defecto | Verificación | Resultado |
|---|---|---|
| D-01 (Alta) | `tx-lifecycle.ts`: `BIOMETRIC_WIPE(reason)` borra `faceTemplateEnc`, `faceEmbeddingEnc`, `faceEmbeddingModel`, `faceEnrolledAt` y `biometricConsentAt`, y deja `REENROL_REQUIRED` con `OVER_12M` o `CONSENT_REVOKED`, en el mismo update de la transacción. Test `qa-adr038-rehire-wipe.test.ts` (4) en verde | OK |
| D-01, otros caminos que dejen el vector huérfano | Búsqueda en `src`, `prisma` y `scripts` de escrituras a `faceTemplateEnc`/`faceEmbeddingEnc`: solo el onboarding/REENROL (las escribe juntas), el backfill (juntas) y `rehireTx`. No existe endpoint que escriba `biometricConsentRevokedAt`. `employee.deleteMany` (`admin/empleados/actions.ts:185`) elimina la fila completa | OK, sin otros caminos |
| D-02 (Media) | `DESPLIEGUE.md` tiene la sección «ADR 038»: servicio y host, variables (solo nombres), modelos y SHA-256, cron, orden de migración, backfill y guard | OK |
| D-03 (Baja) | `invitations.ts`: `if (!isReenrol && input.pin ...)`; el `it.fails` pasó a `it` (0 `it.fails` restantes) | OK |
| D-04 | Móvil: `qa-adr038-duplicate-selfie.test.ts` (3). Quiosco: faltaba el test; QA añadió en `qa-kiosk-api.test.ts` «clientId duplicado (P2002): borra la selfie recién subida y devuelve el marcaje existente (200)» | OK |

### Ejecución
- `npx tsc --noEmit`: 0 errores.
- `npm test`: 222 archivos pasan y 8 omitidos; 3249 pruebas pasan y 48 omitidas; `test:flight` 5/5.
- `npm run build`: correcto.
- Sin defectos abiertos.
