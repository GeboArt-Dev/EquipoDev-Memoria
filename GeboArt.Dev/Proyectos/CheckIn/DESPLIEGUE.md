# Despliegue de CheckIn (gratis y seguro)

## Arquitectura
| Pieza | Servicio (plan gratis) | Por qué |
|---|---|---|
| App Next.js | **Netlify Free** | Permite uso comercial; HTTPS automático |
| Deploy | **GitHub Actions** + Netlify CLI | El repo privado de la organización no puede conectarse a Netlify Free |
| Base de datos | **Supabase Free** (Postgres) | 500 MB por proyecto, cifrado en reposo, TLS |
| Fotos (selfies) | **Supabase Storage** | 1 GB, buckets privados con políticas por empresa |
| Tiempo real | **Supabase Realtime** | Panel "presentes ahora" sin recargar |
| CI | GitHub Actions | Tipos, lint, pruebas y build en cada PR |

No se usa Vercel Hobby: sus términos prohíben uso comercial. El login es propio (no se usa Supabase Auth).

## Ambientes
| Ambiente | Rama de git | Proyecto Supabase | URL |
|---|---|---|---|
| Producción | `main` | `checkin-prod` | checkin.com.do |
| Staging | Manual (Actions > Deploy > Run workflow sobre una rama) | `checkin-staging` | `preview--checkin-com-do.netlify.app` |

Cada ambiente tiene su propia base, su propio bucket y su propio `SESSION_SECRET`. Un PR nunca toca datos de producción.

## Pasos (una sola vez, se pueden hacer desde el celular)

### 1. Supabase
1. Entra a **supabase.com**, regístrate con GitHub.
2. Crea el proyecto `checkin-prod`, región **East US (North Virginia)** (la más cercana a RD). Guarda la contraseña de la base en un gestor de contraseñas.
3. Crea el proyecto `checkin-staging` igual (el plan gratis permite 2 proyectos activos).
4. En cada proyecto: botón **Connect → ORMs → Prisma**. Copia:
   - **Transaction pooler** (puerto `6543`) → `DATABASE_URL`, añadiendo al final `?pgbouncer=true&connection_limit=1`
   - **Session pooler** (puerto `5432`) → `DIRECT_URL`
5. Reemplaza `[YOUR-PASSWORD]` por la contraseña de ese proyecto.

### 2. Netlify (deploy desde GitHub Actions)
Netlify Free no puede conectarse a repos **privados de una organización** de GitHub; esa función es del plan Pro. Por eso el deploy lo hace GitHub Actions con la CLI de Netlify (`.github/workflows/deploy.yml`) y el repo sigue privado.

1. Entra a **netlify.com**, regístrate con GitHub. **No** importes el repo.
2. *User settings → Applications → Personal access tokens → New access token*. Ponle de nombre `github-actions-checkin` y cópialo.
3. En GitHub → repo → *Settings → Secrets and variables → Actions → New repository secret*: `NETLIFY_AUTH_TOKEN` = el token.
4. En GitHub → repo → *Settings → Environments*, crea dos environments y en cada uno sus secretos:

| Secreto | Environment `production` | Environment `staging` |
|---|---|---|
| `DATABASE_URL` | Transaction pooler de `checkin-prod` | Transaction pooler de `checkin-staging` |
| `DIRECT_URL` | Session pooler de `checkin-prod` | Session pooler de `checkin-staging` |
| `SESSION_SECRET` | 48+ caracteres aleatorios | otros 48+ caracteres |
| `ADMIN_INITIAL_PASSWORD` | contraseña de 12+ caracteres | otra, solo si vas a crear empresas de prueba |

   Para generar `SESSION_SECRET`: en cualquier navegador abre la consola y ejecuta `crypto.randomUUID()+crypto.randomUUID()`.
5. Listo. Cada push a `main` despliega a producción El preview contra staging (`preview--checkin-com-do.netlify.app`) ya no sale en cada PR: se lanza a mano desde Actions > Deploy > Run workflow, eligiendo la rama, cuando todo funciona en local. El primer deploy crea el sitio `checkin-com-do` en tu cuenta de Netlify y los siguientes lo reutilizan (lo busca por nombre exacto). Si ese nombre está ocupado, crea la variable de repo `NETLIFY_SITE` con otro nombre. Las migraciones corren en un paso propio antes del build.

Mientras falten secretos, el workflow se omite sin fallar. Tras cada deploy, una prueba de humo verifica que `/login` cargue, que `/admin` redirija sin sesión, que llegue la cabecera HSTS y que `/api/health` confirme que el servidor llega a la base y tiene `SESSION_SECRET` (en producción; los previews están tras el login de Netlify).

### 3. Dominio checkin.com.do
1. Netlify → *Domain management → Add domain* → `checkin.com.do`.
2. En el panel de NIC.do, apunta los DNS a los que indique Netlify (o crea los registros que pide).
3. Netlify emite el certificado HTTPS (Let's Encrypt) solo.

### 4. Primera empresa (sin datos demo en producción)
1. *Actions → Crear empresa → Run workflow*, llena nombre, identificador y correo y elige el ambiente (`production` o `staging`). Usa `DIRECT_URL` y `ADMIN_INITIAL_PASSWORD` de ese environment, así que para probar en staging agrega también `ADMIN_INITIAL_PASSWORD` al environment `staging`.
2. Entra en checkin.com.do/login → Administración con el correo y `ADMIN_INITIAL_PASSWORD`.

## Migración de turnos (`20261013120000_turnos`)
- Corre en una sola transacción. Toma `ACCESS EXCLUSIVE` breve sobre `ShiftTemplate`, `ShiftAssignment` y `Company` (ALTER, CHECK, FK, índices) y recorre `ShiftAssignment` una vez para el backfill. Con pocas filas son milisegundos; hazla fuera de horas de marcaje si hay miles de turnos.
- Antes de producción, en la base (o en staging con copia), cuenta filas y busca datos que la migración corrige o rechaza:
  ```sql
  SELECT count(*) FROM "ShiftTemplate"; SELECT count(*) FROM "ShiftAssignment";
  SELECT id, name, "startTime", "endTime" FROM "ShiftTemplate" WHERE "startTime" !~ '^([01][0-9]|2[0-3]):[0-5][0-9]$' OR "endTime" !~ '^([01][0-9]|2[0-3]):[0-5][0-9]$'; -- "7:00" se normaliza; el resto aborta con mensaje claro
  SELECT id, name FROM "ShiftTemplate" WHERE "startTime" = "endTime";                    -- se archivan; se borran sus turnos futuros
  SELECT id, "lateToleranceMin" FROM "Company" WHERE "lateToleranceMin" NOT BETWEEN 0 AND 60; -- se acota
  SELECT id, "breakMin" FROM "ShiftTemplate" WHERE "breakMin" < 0;                        -- pasa a 0
  SELECT count(*) FROM "ShiftAssignment" a WHERE NOT EXISTS (SELECT 1 FROM "Company" c WHERE c.id = a."companyId"); -- se borran
  ```
- Si falla, se revierte completa: corrige el dato indicado en el mensaje y vuelve a desplegar. Detalle en ADR 003, 4.1 punto 6.

## Seguridad aplicada
- HTTPS obligatorio + HSTS; `X-Frame-Options: DENY`; `nosniff`; `Referrer-Policy`.
- `Permissions-Policy`: cámara y GPS solo desde el propio dominio.
- Sesión en cookie `httpOnly`, `secure`, `SameSite=Lax`, firmada (HS256), 12 h.
- Contraseñas y PIN con scrypt. Secretos solo en variables de entorno, nunca en git.
- La app se conecta a Postgres por el pooler con TLS. La API pública de Supabase (PostgREST) queda cerrada: la migración `enable_rls` activa RLS en todas las tablas sin políticas, así que la clave `anon` no lee nada.

## Límites del plan gratis a vigilar
- Netlify: 300 créditos/mes; cada deploy de producción cuesta créditos.
- GitHub Actions: 2,000 minutos/mes gratis en repos privados; cada deploy usa unos pocos minutos. Si se agotan, el sitio se pausa hasta el siguiente ciclo (no cobra).
- Supabase: 500 MB de base y 1 GB de Storage por proyecto. **Un proyecto sin actividad durante 1 semana se pausa** y se reactiva desde el panel; producción con uso diario no se pausa, staging sí puede.
- Supabase Free no incluye respaldos diarios: programar `pg_dump` semanal (pendiente).
- Cuando haya clientes pagando, pasar a Netlify Pro y Supabase Pro (respaldos diarios, sin pausa).

## Pendiente
- Límite de intentos de login (antes de abrir a clientes).
- Bucket privado `selfies` y retención de 90 días (con la funcionalidad de cámara).

## ADR 038: motor facial real y prueba de vida (v0.4.0)

Notas: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] · [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR038-motor-facial-real|Impl ADR 038]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - ADR038-motor-facial-real|QA ADR 038]]. Ningún valor secreto se escribe en esta nota ni en el repositorio.

### 1. Servicio facial y host

- El servicio `services/face` (imagen `services/face/Dockerfile`, usuario no root; puerto 8080 dentro del contenedor y 8081 en el host con `docker compose`, mapeo `8081:8080`) corre en un host de contenedores aparte de Netlify; Netlify no puede ejecutar los modelos ONNX.
- **Q1 pendiente de cotización**: el host y el proveedor no están elegidos (rango orientativo US$30-120/mes en East US, misma región que Supabase). El architect cotiza 2 o 3 proveedores y el dueño aprueba el gasto antes de contratar. Sin host, producción no arranca por el guard.
- Requisitos del host: HTTPS terminado en un proxy que envíe `X-Forwarded-Proto: https` (o certificado propio con `FACE_TLS_CERT_PATH` y `FACE_TLS_KEY_PATH`), volumen de solo lectura con los tres modelos y los tres SHA-256 definidos (en producción son obligatorios; si no coinciden el proceso termina con código 1).
- Comprobación: `GET /v1/health` con el token responde `ok`; sin token, 401.

### 2. Variables de entorno (solo nombres)

| Variable | Dónde | Notas |
|---|---|---|
| `FACE_ENGINE` | App (Netlify, GitHub Environment production) | Debe ser `selfhosted`; vacío o `mock` impide el arranque en producción |
| `FACE_SERVICE_URL` | App | URL https del servicio |
| `FACE_SERVICE_TOKEN` | App y servicio | Mínimo 32 caracteres, el mismo en ambos; rotación trimestral |
| `FACE_SERVICE_TIMEOUT_MS` | App | Opcional (200 a 10000; por defecto 1500) |
| `BIOMETRIC_ENCRYPTION_KEY` | App y script de backfill | 64 caracteres hexadecimales, distinta de `SESSION_SECRET`, sin respaldo en código. Perderla vuelve ilegibles fotos y vectores |
| `CRON_SECRET` | App y GitHub Environment production | Autoriza los cron de reintento y purga (cabecera `x-cron-secret`) |
| `APP_URL` | GitHub Environment production | Dominio del sitio, sin barra final; lo usan los cron |
| `FACE_DEPLOY_HOOK_URL` | Secreto de GitHub (workflow `face-service.yml`) | Webhook de actualización del host del servicio; opcional, se define al elegir el host |
| `FACE_DETECTOR_MODEL_PATH`, `FACE_EXTRACTOR_MODEL_PATH`, `FACE_LIVENESS_MODEL_PATH` | Servicio | Rutas de los modelos |
| `FACE_DETECTOR_SHA256`, `FACE_EXTRACTOR_SHA256`, `FACE_LIVENESS_SHA256` | Servicio | Obligatorios en producción |
| `FACE_MATCH_THRESHOLD`, `FACE_PAD_THRESHOLD_FAIL`, `FACE_PAD_THRESHOLD_PASS`, `FACE_MIN_QUALITY`, `FACE_MIN_FACE_PX`, `FACE_MIN_DETECTION_SCORE` | Servicio | Umbrales; valores iniciales en `services/face/MODELOS.md`, a calibrar con T-Q07 |

Perfil de vida pasiva para el modelo facenox (MiniFASNet V2 SE), obligatorio con el archivo `minifasnet.onnx` actual:

- `FACE_LIVENESS_PREPROCESS=minifas`
- `FACE_LIVENESS_INPUT_SIZE=128`
- `FACE_LIVENESS_SCALE=1.5`
- `FACE_LIVENESS_REAL_INDEX=0`

Los umbrales de vida 0.30 y 0.70 fueron pensados para otro modelo: recalibrarlos antes de depender de ellos.

### 3. Cron (workflow `.github/workflows/biometrics-jobs.yml`)

- Reintento de verificaciones pendientes: cada 10 minutos, `POST /api/internal/biometrics/recheck`.
- Purga de selfies por `selfieRetentionDays`: diario 05:30 UTC (01:30 de Santo Domingo), `POST /api/internal/biometrics/purge-selfies`.
- Ambos exigen `CRON_SECRET` y `APP_URL`; sin ellos el paso falla. Sin el secreto correcto las rutas responden 401.

### 4. Modelos y SHA-256 (fuente: `services/face/MODELOS.md`)

| Rol | Archivo | SHA-256 | Licencia |
|---|---|---|---|
| Detector YuNet 2023mar | `face_detection_yunet_2023mar.onnx` | `8f2383e4dd3cfbb4553ea8718107fc0423210dc964f9f4280604804ed2552fa4` | MIT |
| Extractor SFace 2021dec | `face_recognition_sface_2021dec.onnx` | `0ba9fbfa01b5270c96627c4ef784da859931e02f04419c829e83484087c34e79` | Apache-2.0 |
| Vida pasiva MiniFASNet (facenox, `models/best/98.20/best_model.onnx`) | `minifasnet.onnx` | `af2381b88f38769222ed93379e12444e2a50814575de1c46170de570c55a42b6` | Apache-2.0 |

Los modelos no van en git ni en la imagen; se montan por volumen. Excluidos: pesos de InsightFace (licencia no comercial).

### 5. Orden de despliegue

1. **Respaldo**: `pg_dump` de la base de producción antes de cualquier cambio (Supabase Free no tiene respaldos diarios).
2. **Migración** `20261209000000_add_face_engine_adr038` con el paso de migraciones del workflow (agrega columnas y enum; no borra datos).
3. **Servicio facial arriba**: host elegido (Q1), modelos montados, `FACE_*` definidos, `GET /v1/health` en `ok`.
4. **Secretos de la app**: `FACE_ENGINE=selfhosted`, `FACE_SERVICE_URL`, `FACE_SERVICE_TOKEN`, `BIOMETRIC_ENCRYPTION_KEY`, `CRON_SECRET`.
5. **Backfill en ensayo**: `npx tsx scripts/biometrics/backfill-face.ts` (dry-run por defecto, no escribe); revisar el informe y las causas de `REENROL_REQUIRED`. Requiere `SESSION_SECRET` de la época del cifrado para leer lo antiguo.
6. **Backfill real**: `npx tsx scripts/biometrics/backfill-face.ts --apply --confirm-backup` con autorización del dueño; es idempotente y recifra con `BIOMETRIC_ENCRYPTION_KEY`.
7. **Guard y prueba de humo**: el despliegue de la app falla si falta configuración (guard de arranque); la verificación del workflow exige `/api/health` con `"faceEngine":"selfhosted"` y `"faceConfig":"ok"`, y rechaza `mock`.
8. **Cron**: confirmar que `biometrics-jobs.yml` corre con 200 y que una marca real con el servicio apagado queda `PENDING` (`FACE_ENGINE_UNAVAILABLE`).

Reingreso (corrección QA D-01): al reingresar tras más de 12 meses o con consentimiento revocado, la aplicación borra en una transacción foto, vector, modelo y consentimiento, y deja al colaborador en `REENROL_REQUIRED` con motivo `OVER_12M` o `CONSENT_REVOKED`.

### 6. Retirada posterior del fallback legado

Solo cuando el backfill `--apply` haya recifrado todo en producción y el informe muestre 0 pendientes de recifrar, retirar de `src/lib/domain/biometrics/crypto.ts` las claves de respaldo (derivada de `SESSION_SECRET` y la clave por defecto) y `legacyKeyCandidates`. Hasta entonces, no quitar `SESSION_SECRET` del entorno del backfill. Lo cifrado con la clave por defecto se trata como comprometido y exige re-enrolar (ADR §5.6 paso 3).

## ADR 039: solicitudes de permiso y avisos de emergencia (v0.5.0)

Compuerta del dueño ANTES del merge a `main`: el push a `main` ejecuta `prisma migrate deploy` en producción de forma automática (`deploy.yml`) y las migraciones `20261210000000` a `20261210000400` entran con él. Nada de lo siguiente se hace desde el código ni desde el flujo de agentes.

### 1. Compuerta previa al merge (en este orden)

1. **Respaldo**: `pg_dump` de la base de producción (Supabase Free no tiene respaldos diarios).
2. **Informe de huérfanos (solo lectura)**: `DATABASE_URL=<producción> node scripts/leave-orphans-report.mjs`. Debe imprimir «Sin Request huérfanas». Revisa `Request.companyId`, `customTypeId` y `registeredById`. Si lista filas, corregirlas o decidir con el dueño antes de continuar: la migración `20261210000300` valida la FK de `companyId` y fallaría el despliegue. Las FK de `customTypeId` y `registeredById` (migración `20261210000400`) se crean `NOT VALID` y su `VALIDATE CONSTRAINT` queda para una migración posterior, también tras este informe.
3. **`HEALTH_DATA_ENCRYPTION_KEY`** (64 hexadecimales, distinta de `SESSION_SECRET` y del resto de claves; generar con `openssl rand -hex 32`): crearla como secreto del **GitHub Environment `production`** (y `staging`) y en **Netlify** (el workflow la pasa con `--secret-env`). Guardar una copia en el gestor de contraseñas del dueño: perderla deja ilegibles las notas y los justificantes de salud. Sin ella todo dato de salud responde 503 (falla en cerrado).
4. **Bucket privado `leave-attachments`** en Supabase Storage (público desactivado, sin políticas públicas). Sin credenciales de Storage en producción la subida falla en cerrado con 503.
5. Confirmar que existen los secretos `CRON_SECRET` y `APP_URL` del Environment `production` (los usa el cron `leave-reminders` de `biometrics-jobs.yml`).

### 2. Orden de encendido del flag `CHECKIN_FLAG_LEAVE_REQUESTS`

1. Merge a `main` con el flag **apagado** (valor por defecto en producción): las tablas existen y la interfaz no cambia (menú, campana y portal conservan el comportamiento anterior).
2. Confirmar el despliegue verde y la salud del sitio (`/api/health`).
3. Verificar clave y bucket en un entorno de ensayo (`staging` tiene el flag encendido por defecto): registrar un permiso de salud con justificante, abrirlo con enlace temporal y confirmar que ninguna fila de `AuditLog` contiene el texto.
4. Encender `CHECKIN_FLAG_LEAVE_REQUESTS=on` en producción (decisión del dueño) y volver a desplegar.
5. Comprobar que el cron `leave-reminders` responde 200 con `enabled: true`.
6. Rollback: poner el flag en `off` y redesplegar; las tablas son aditivas y no hace falta revertir migraciones.

## ADR 040: marcaje sin conexión en el quiosco (v0.6.0, pendiente de QA)

Nada de esto lo ejecuta el flujo de agentes: las migraciones, las claves y el encendido del flag son del dueño. El push a `main` aplica `prisma migrate deploy` en producción de forma automática.

### 1. Migraciones de la #24 (aditivas, en este orden)

1. `20261210000500_kiosk_offline_queue`: bandeja `KioskOfflineSubmission`, campos de `Device`, `Branch`, `Company`, `Punch` y `DailyBranchCut`.
2. `20261210000600_kiosk_offline_selfie_omission`: omisión de selfie por aviso sin aceptar (Adenda 1).
3. `20261211000100_device_offline_capability` (Adenda 2): una columna `Device.offlineCapabilityJson JSONB` anulable; aditiva, sin reescritura de datos. Ensayada en una base desechable (`migrate deploy` y `migrate diff` sin diferencias). La aplica el dueño.
4. Antes del merge: respaldo (`pg_dump`) y ensayo en una base desechable; la base `checkin` no se toca desde el flujo de agentes.

### 2. Claves y variables (solo nombres; nunca valores en el repo)

| Variable | Contenido | Generación |
|---|---|---|
| `KIOSK_OFFLINE_SEALING_KEYS` | JSON `[{"kid","pkcs8"}]`: claves EC P-256 con las que los quioscos sellan las marcas; la primera es la activa | `openssl ecparam -name prime256v1 -genkey -noout \| openssl pkcs8 -topk8 -nocrypt` |
| `KIOSK_TIME_ANCHOR_SECRET` | HMAC de las anclas de hora, mínimo 32 bytes | `openssl rand -base64 48` |
| `KIOSK_SERVER_SIGNING_KEY` | Clave EC P-256 PKCS8 que firma (ES256) la autorización de borrado por QR | misma receta de `openssl` |
| `CHECKIN_FLAG_KIOSK_OFFLINE` | `on` / `off`; apagado por defecto en producción | compuerta de Nivel 3 |

Crear las tres claves como secretos del GitHub Environment `production` (y `staging`) y crear la variable `CHECKIN_FLAG_KIOSK_OFFLINE` del mismo Environment (`on` / `off`); `deploy.yml` envía a Netlify con `--secret-env` solo las que estén definidas; guardar copia en el gestor de contraseñas del dueño. Ninguna se reutiliza entre sí ni con `SESSION_SECRET`.

#### Comprobación previa al despliegue (CR ronda 1, O-1)

`deploy.yml` ejecuta el paso «Comprobar configuración del modo sin conexión» (`NODE_ENV=production npx tsx scripts/check-kiosk-offline-config.ts`) antes de `netlify deploy`. Usa la misma validación que el guard de arranque (`assertKioskOfflineConfig`): con el flag apagado termina en 0 sin leer ninguna clave; con el flag encendido y una clave ausente o inválida falla el despliegue y nombra la variable (sin imprimir valores). En staging (ejecución manual) el flag se enciende por defecto, igual que en el servidor con `CHECKIN_ENV=staging`. El paso va antes de `prisma migrate deploy` (no necesita la base) y `deploy.yml` define `CHECKIN_ENV=staging` una sola vez para la comprobación y para Netlify (se envía con `--secret-env`). **Antes del próximo despliegue manual a staging**, el Environment `staging` debe tener la variable `CHECKIN_FLAG_KIOSK_OFFLINE=off` (o los tres secretos del modo sin conexión); si no, el flag cuenta como encendido y el despliegue falla. Para ejecutarlo en local: definir las cuatro variables y correr el mismo comando.

### 3. Rotación

- Sellado: agregar la clave nueva AL PRINCIPIO de `KIOSK_OFFLINE_SEALING_KEYS` y conservar las anteriores en la lista; las anteriores solo abren colas ya selladas. Quitar una clave anterior únicamente cuando ningún quiosco reporte cola pendiente con ella (30 días de gracia).
- Firma del servidor: al cambiar `KIOSK_SERVER_SIGNING_KEY` los QR de borrado emitidos antes dejan de valer; emitir otro.
- Ancla: al cambiar `KIOSK_TIME_ANCHOR_SECRET` las anclas vigentes se invalidan y las marcas siguientes quedan con «Hora no fiable» hasta el próximo latido; hacerlo fuera de horario.

### 4. Orden de despliegue

1. Base de datos: aplicar las tres migraciones (con el flag apagado la interfaz no cambia).
2. Backend: desplegar con las tres claves ya cargadas; el guard de arranque falla en producción si el flag está encendido y falta alguna.
3. Frontend (quiosco, panel y service worker `checkin-pwa-v4`).
4. Cron: `biometrics-jobs.yml` tiene un paso nuevo `kiosk-offline` (`POST /api/internal/kiosk-offline/jobs`, cada hora, con `CRON_SECRET` y `APP_URL`). Confirmar que responde 200 y que el JSON trae `processed`.
5. Acceso Guiado o fijación de pantalla en cada tablet del quiosco (necesario para que el modo sin conexión no se pueda cerrar).
6. Encender `CHECKIN_FLAG_KIOSK_OFFLINE=on` (decisión del dueño). La compuerta de consentimiento sigue vacía: hasta que una versión del aviso cubra el guardado temporal, `setBranchKioskOffline` responde `CONSENT_NOT_READY` y ninguna sucursal puede activar el modo.
7. Rollback: flag en `off` y redesplegar; las tablas son aditivas.

### 5. Equipo del quiosco (Adenda 2, 2026-12-11)

**Piloto sin tablet de referencia.** El dueño hará el piloto con un iPhone y portátiles, sin tablet de referencia: **ninguna clase de equipo queda en nivel A hasta probar una tablet real** (S-1 a S-4 en una tableta de la clase B4). Todo equipo que pase la comprobación de capacidades es nivel B y D1 le muestra «Compatible sin certificar». El iPhone sirve para validar WebKit y Safari (S-1, S-3, S-4); los portátiles, el camino Windows o macOS con Chrome o Edge.

#### Ficha del equipo mínimo

| Rasgo | Mínimo (por debajo, el modo sin conexión no está disponible) | Recomendado |
|---|---|---|
| iPad | iPadOS 17.0 con Safari y CheckIn en la pantalla de inicio. Hasta iPadOS 18.3 no hay Wake Lock en la app: bloqueo automático en «Nunca» | iPadOS 18.4 o posterior, con parches vigentes |
| Android | Android 10 con Chrome estable actualizado, Google Play y CheckIn instalado | Android 13 o posterior, con 2 años de parches por delante |
| Windows | Windows 10 22H2 u 11 Pro (Acceso asignado), Chrome o Edge estable, PWA instalada y webcam. Nivel B | Windows 11 Pro |
| ChromeOS | Chromebook dentro de su fecha de fin de actualizaciones. Nivel B; el modo kiosco gestionado exige licencia (Nivel 3) | |
| RAM | 3 GB | 4 GB |
| Almacenamiento | Cuota libre del origen de al menos 512 MiB y 2 GB libres en el equipo | 64 GB, con 4 GB libres |
| Cámara | Una cámara hacia la persona que entregue 640×480 a 15 fps o más | Frontal de 2 MP o más; en tabletas, en el borde horizontal si el soporte es horizontal |
| Pantalla | 8 pulgadas, 1280×800, táctil | 10 a 11 pulgadas |
| Procesador | 64 bits, 4 núcleos | Gama baja de 2022 o posterior, 8 núcleos |
| Alimentación | Batería propia | Cargador fijo y soporte antirrobo |
| Rendimiento | Detección ≤ 300 ms (p95); marca completa ≤ 3,5 s (p95); 1.000 sobres de unos 110 KiB sin `STORAGE_FULL` | |

- **Nivel A (certificado):** clase de equipo que pasó S-1, S-2, S-3 y S-4. Se activa sin aviso. Hoy no hay ninguna.
- **Nivel B (compatible):** pasa la comprobación de capacidades pero su clase no se ha medido. Se puede activar; D1 muestra «Compatible sin certificar».
- **No soportado:** no pasa la comprobación. El marcaje con internet funciona como siempre; D1 muestra «No compatible con el marcaje sin conexión» y el motivo.
- Los teléfonos cumplen los mismos mínimos, pero no se recomiendan como quiosco.

#### Equipos no soportados (el modo sin conexión no está disponible; con internet sigue funcionando)

- iPadOS anterior a 17 y Android anterior a 10.
- En iPad, cualquier navegador que no sea Safari con CheckIn en la pantalla de inicio (Chrome, Edge y Firefox para iOS).
- Navegadores integrados en otras apps (WhatsApp, Instagram, Facebook, TikTok, Gmail, Telegram) y WebView de Android.
- Firefox para Android, Samsung Internet, Opera, Mi Browser y Huawei Browser.
- Navegación privada o de incógnito.
- Equipos sin cámara hacia la persona, o cuya cámara no entregue 640×480.
- Equipos con menos de 512 MiB de cuota libre o sin persistencia concedida.
- CheckIn abierto en una pestaña normal en lugar de la app instalada.
- No comprar para el piloto: tabletas de 2 GB o con Android Go, tabletas sin Google Play ni Chrome, equipos con Android 9 o anterior, iPads que no lleguen a iPadOS 17.

#### Preparación del equipo (en este orden)

1. Actualizar el sistema y el navegador a la versión mínima y comprobar que hay al menos 2 GB libres.
2. Abrir CheckIn en Safari (iPad) o Chrome (Android), vincular el equipo y añadirlo a la pantalla de inicio (Compartir, «Añadir a pantalla de inicio»; en Chrome, «Instalar app»); abrirlo desde ese icono, nunca desde el navegador.
3. Permitir la cámara cuando se pida y no usar navegación privada.
4. Activar Acceso Guiado (iPad) o Fijación de pantalla (Android); en Windows, Acceso asignado.
5. Si el equipo no admite Wake Lock (iPadOS hasta 18.3), poner el bloqueo automático de la pantalla en «Nunca».
6. Conectar el cargador y fijar el equipo con el soporte antirrobo; confirmar en D1 que el equipo aparece sin «No compatible».
