---
tags: [AgendySuite, revelacion]
fecha: 2026-11-21
rol: backend-dev
---
# Revelacion - Auditoria tecnica cPanel y portabilidad

Indice: [[Proyectos/AgendySuite/Inicio]] (el indice real hoy es `AgendySuite.md`; no existe `Inicio.md`).
Alcance: solo lectura. Rutas relativas a `d:\GeboArt.Dev\AgendySuite`.

## 0. Estado de pruebas (ejecutado)
- `cd backend; go build ./...` -> OK (sin errores).
- `go test ./...` -> OK. Paquetes con tests en verde: cmd/api, config, internal/dgii, handlers, middleware, services, pkg/cache, pkg/crypto. Sin tests: repository, ws, catalogo, models, pkg/dgii/{client,ecf,signer} (el nucleo SQL y el cliente/firmador DGII no tienen cobertura).
- No se toco BD remota. Los tests no requieren BD.
- Discrepancia: `.github/workflows/cd.yml:30` usa Go 1.21 y `backend/go.mod:3` exige 1.25.8; ademas `cd.yml:36` compila `./cmd/api/main.go` (omite server.go) y fallaria. `cd.yml` ademas sube el repo ENTERO por FTP (`local-dir: ./`, linea 44) y se dispara en `main` (rama real de produccion es `Production`, CI en Development/Production). El CD esta efectivamente roto/obsoleto; el despliegue real es manual via `Script/deployment/deploy-cpanel.ps1`.

## 1. Causas probables de inestabilidad en cPanel
1. Backend como proceso "nohup + cron + watchdog", no gestionado por Passenger: `Script/deployment/cpanel-backend-watchdog.sh:66` (`nohup ./api_cpanel &`), cron cada minuto en `cpanel-backend-restart.sh:67-78`. CloudLinux/LVE mata procesos de larga vida (limites de CPU, memoria, EP/NPROC, e IO) y al ser huerfano no hay supervision real hasta el siguiente minuto de cron. Es la causa estructural principal.
2. Matado agresivo por nombre: `watchdog.sh:56-58` y `restart.sh:29-36` usan `pkill -f "api_cpanel"` (coincide por linea de comando, puede matar procesos propios ajenos y el propio deploy) y `pkill -9` tras 1 s en watchdog (el graceful de 25 s, `cmd/api/server.go:21`, nunca llega a completarse si el health falla por BD lenta: se mata a mitad de una emision DGII).
3. Health check acoplado a BD: `handlers/health_handler.go:22-36` devuelve 503 si el ping a BD falla (timeout 3 s). El watchdog (`watchdog.sh:32`, `-m 4`) trata cualquier no-200 como "backend caido" y REINICIA el proceso aunque el problema sea la red/BD remota. Un parpadeo del tunel SSH o de la BD provoca reinicios en cascada y cortes de SSE/WebSocket. Hace falta separar liveness (sin BD) de readiness (con BD).
3b. Puerto fijo 8089 en watchdog/health (`watchdog.sh:32,37`) mientras el binario lee `PORT`/`LISTEN_ADDR` (`cmd/api/main.go:285-311`); si el .env cambia el puerto el watchdog reinicia en bucle.
4. BD remota via tunel SSH / red externa: `config/db.go:208` fuerza `sslmode=disable` en el DSN por partes; `ConnectTimeout=5s` (`db.go:295`); arranque hace `log.Fatalf` si falla el ping (`db.go:272-274`) sin reintento ni backoff: si la BD/tunel no esta lista cuando cron relanza, el proceso muere y reintenta solo cada 60 s. Scripts `Script/development/db-tunnel-cpanel.ps1` implican dependencia de un tunel manual.
5. Pool pgx: `MaxConns=15, MinConns=2` por defecto fijo (`db.go:288-289`), sin configurar por entorno. 15 conexiones permanentes + keepalive (`main.go:38`, 2 min) contra Supabase/hosting con limite bajo de conexiones o LVE puede saturar. `MaxConnLifetime 30m`, `IdleTime 3m` razonables. Sin reintento de consultas.
6. Arranque pesado y no tolerante: `main.go:44` ejecuta `EnsureSchemaBootstrap` completo (decenas de DDL) en cada reinicio + `SyncAllSequences` (`main.go:49`). Con reinicios frecuentes por el watchdog multiplica carga y tiempo de arranque; ademas `DGII_RNC_SYNC_AUTOMATIC` descarga y procesa el padron completo en el arranque (`main.go:252`, hasta 10 min, `rnc_sync.go:240`) = pico de memoria/CPU que LVE puede matar (OOM).
7. Frontend Next.js en cPanel: `frontend/server.js` (custom server) + `build:cpanel` standalone (`frontend/scripts/build-cpanel.mjs`), desplegado con `tar` + `chmod -R 777 .next` (`deploy-cpanel.ps1:283`), lo que es inseguro y fragil; Passenger con Node bajo LVE tiene limite de memoria que `next build`/SSR excede. El rewrite `/api/*` -> `BACKEND_API_URL` por defecto `127.0.0.1:8089` (`next.config.ts:4-16`) agrega un salto proxy en Node y depende de que el backend este vivo; `images.unoptimized`.
8. Cookies y dominio hardcodeados: `handlers/auth.go:192-208` fija `Domain = "tetecreativaagency.com"` y `Secure=true` en produccion; CORS por defecto incluye `agendysuite.tetecreativaagency.com` (`main.go:335`). En otro hosting/dominio la sesion NO funcionara sin cambio de codigo.
9. Logs: `nohup.out` sin rotacion (`watchdog.sh:19`), `restart.sh:85` lo borra en cada reinicio (se pierde evidencia del fallo anterior). `middleware.Logger` de chi escribe a stdout; sin niveles ni estructura.
10. Commits recientes revisados (`git log`): 45c9dab (JWT determinista: `middleware/jwt.go:34-52` deriva de ENCRYPTION_KEY, evita invalidar sesiones; el fallback `jwt.go:51` a un secreto fijo en codigo es un riesgo: debe fallar si no hay JWT_SECRET/ENCRYPTION_KEY en produccion), 5d6b89a (resiliencia cPanel: keepalive, `signal.Ignore(SIGHUP)` en `main.go:29`, fallback loopback `server.go:41-51`), 92f9ac5 (timeouts + apagado ordenado, correcto, `server.go:30-84`). Son parches sintomaticos de una plataforma que no permite procesos persistentes confiables.
11. Cliente HTTP a DGII sin timeout: `internal/dgii/client.go:46` `&http.Client{}` y `pkg/dgii/client/client.go:37` sin Timeout global (solo mencion; no se modifica). Una DGII lenta deja goroutines colgadas hasta `ReadTimeout` de entrada (2 min).

## 2. Portabilidad a hosting moderno
| Aspecto | Estado | Evidencia |
|---|---|---|
| Dockerfile / render.yaml / Procfile | NO existe ninguno (ni raiz, ni backend, ni frontend) | `ls` raiz y backend |
| Config por env | Parcial. PORT, LISTEN_ADDR, LISTEN_HOST, STARTUP_ENVIRONMENT, DATABASE_PROFILE, CORS_ALLOWED_ORIGINS, JWT_SECRET, ENCRYPTION_KEY: si. `DATABASE_URL` NO se usa como DSN (solo detecta "es produccion", `auth.go:28`) | `db.go:147-198`, `main.go:285-311` |
| Bind de red | En STARTUP_ENVIRONMENT=remoto fuerza `127.0.0.1` aunque LISTEN_ADDR sea `0.0.0.0:PORT` (`main.go:286-293`): en un contenedor/PaaS el servicio seria INALCANZABLE. Bloqueante para PaaS | `main.go:285-311` |
| Esquema de DSN | Prefijos LOCAL_/REMOTE_ x PRODUCCION/DEVELOPMENT (`db.go:128-157`): complejo y acoplado al modelo cPanel+tunel. Un PaaS entrega 1 `DATABASE_URL` | `db.go` |
| .env | `godotenv.Load` opcional si existe (`db.go:214-230`): compatible; no obligatorio | `db.go:232-238` |
| Certificado .p12 | Se guarda en BD (`CertificadoP12Base64`, `PasswordP12` en `repository/config_repo.go:76,103`, cifrado con ENCRYPTION_KEY): COMPATIBLE con FS efimero | config_repo.go |
| Google Drive/OAuth | Tokens en BD; redirect via `GOOGLE_OAUTH_REDIRECT_URL` (`config_handler.go:304`): compatible, requiere actualizar URI en consola Google | |
| Archivos XML firmados | Escritos y LEIDOS de disco `storage/xml` (`factura_handler.go:457-546,1307-1319,1423,1690`; `aprobacion_comercial*_handler.go:105-137`). Descarga de RFCE falla si el archivo no existe (`factura_handler.go:1690-1696`). En FS efimero se pierden los XML tras cada deploy/reinicio -> riesgo fiscal (retencion DGII). Bloqueante | |
| Uploads/logos | `uploads/` y logos a disco (`empresa_handler.go:93-100`, `cotizacion_upload.go:32-37`, servidor estatico `main.go:116-118`). Se pierden en efimero | |
| Estado en memoria | Rate limiters de login/registro (`middleware/ratelimit.go`, `auth.go:~22`), hub WebSocket y tickets WS (`ws_handler.go`, `internal/ws`), SSE, `pkg/cache`. Sin estado de sesion (JWT cookie): reiniciar/escalar a cero es tolerable; con N>1 instancias los limiters no se comparten y los WS/tickets de otra instancia fallan | |
| Escalar a cero | Viable solo con 1 instancia; arranque ejecuta bootstrap DDL + sync secuencias (lento, cold start); sync RNC opcional arranca en goroutine | `main.go:44-49,219` |
| Healthcheck | Existe `GET /api/health` (`main.go:79`) pero hace ping BD: usable como readiness, no como liveness | `health_handler.go` |
| Bootstrap en BD nueva | Idempotente: `EnsureSchemaBootstrap` (`schema_bootstrap.go:13-38+`) crea tablas por Init*. En STARTUP_ENVIRONMENT=remoto NO crea la BD (`db.go:250-259`): la BD debe existir. Requiere verificar permisos (CREATE EXTENSION no se usa). No hay prueba automatizada contra BD limpia (repository sin tests) | |
| Red hacia DGII | Cliente saliente HTTPS por URL; no hay IP fija en el codigo. NO verificable aqui si la DGII exige lista blanca de IP (los PaaS gratuitos usan IP salientes compartidas/dinamicas): confirmar con DGII/certificacion antes de migrar. Descarga del padron RNC desde URL externa (`DGII_RNC_SOURCE_URL`) | |
| Frontend | `output: standalone` opcional (`next.config.ts:7`), rewrite a `BACKEND_API_URL` (en tiempo de build!, `next.config.ts:4,13`: en Docker debe pasarse como ARG de build) y `NEXT_PUBLIC_API_URL` (`services/api.ts:2`, tambien build-time) | |
| Binarios en repo | `.exe`, `api_cpanel`, `tmp_build*`, `frontend_cpanel.tar.gz`, `cert_base64.txt`, `dist_cpanel` en el arbol de trabajo: hay que verificar `.gitignore` y limpiar; `cert_base64.txt` es secreto sensible en raiz (no leido) | listado raiz/backend |

## 3. Cambios requeridos (priorizados)
P0 (bloqueantes para PaaS)
1. [S] Respetar `LISTEN_ADDR`/`0.0.0.0` aunque STARTUP_ENVIRONMENT=remoto (o variable explicita `LISTEN_HOST`); hoy fuerza 127.0.0.1 (`main.go:286-300`). Test unitario en `cmd/api`.
2. [S-M] Aceptar `DATABASE_URL` unica (Postgres gestionado) como prioridad en `db.go:resolveDSNForStartupEnvironment`; soportar `sslmode=require` por URL (hoy `sslmode=disable` en partes, `db.go:208`) y `DB_MAX_CONNS` por env.
3. [M] Mover XML firmados (`storage/xml`) y uploads/logos a BD (BYTEA) o a objeto S3/R2/Supabase Storage/Drive; sin esto se pierde evidencia fiscal. Alternativa temporal: volumen persistente (los free tiers rara vez lo ofrecen).
4. [S] Quitar `Domain = "tetecreativaagency.com"` hardcodeado (`auth.go:~192,242`): usar `COOKIE_DOMAIN` env (vacio = host actual) y `CORS_ALLOWED_ORIGINS` obligatorio en prod (quitar default `main.go:335`).
5. [S] Fallar al arrancar si falta JWT_SECRET/ENCRYPTION_KEY en prod (`jwt.go:51`), en vez de secreto fijo en codigo.
P1
6. [S] Dockerfile multi-stage Go (`golang:1.25-alpine` -> `distroless/static`, no-root, `CGO_ENABLED=0`) y Dockerfile frontend (`node:20-alpine`, `NEXT_OUTPUT_MODE=standalone`, ARG `NEXT_PUBLIC_API_URL`/`BACKEND_API_URL`). Anadir `.dockerignore` (excluir `.env*`, `*.p12`, `cert_base64.txt`, `TunnelConectionPostgress`, binarios).
7. [S] Separar `/api/live` (sin BD) de `/api/health` (con BD); usar live para liveness del PaaS.
8. [S] Reintento con backoff en `ConnectDB` (en lugar de `log.Fatalf` inmediato, `db.go:272`), y arranque con `EnsureSchemaBootstrap` protegido por advisory lock (`pg_advisory_lock`) para evitar carreras con 2 instancias.
9. [S] Timeout global en clientes HTTP a DGII (sin tocar `signer.go`/`client.go` sin aprobacion del dueno; coordinar).
10. [M] Reemplazar workflow `cd.yml` (roto: Go 1.21, FTP, rama main) por pipeline que construye imagenes y despliega a PaaS solo desde `Production` tras aprobacion manual (environment protegido); mantener `ci.yml` y agregar `go vet` (ya esta) + build Docker.
P2
11. [M] Rate limiter y tickets WS en Redis/BD si hay >1 instancia; mantener 1 instancia en free tier.
12. [S] Logs estructurados a stdout (slog), sin rotacion de archivos; desactivar `DGII_RNC_SYNC_AUTOMATIC` al arrancar (programar por cron externo/endpoint).
13. [M] Prueba de integracion de bootstrap contra Postgres limpio en CI (servicio postgres en GitHub Actions) y tests de repository.
14. [S] Retirar binarios/tar/cert del arbol y asegurar `.gitignore`.

## 4. Observaciones para la decision de hosting (sin sesgo a proveedor)
- Requisitos duros del hosting: proceso Go persistente o contenedor, Postgres gestionado con SSL, 512 MB RAM minimo para Go + Next, dominio propio con cookies mismo sitio (frontend y API bajo el mismo dominio o dominios hermanos), y salida HTTPS a la DGII (validar IP).
- Los free tiers con "sleep/escalar a cero" (cold start de bootstrap DDL, perdida de WebSocket/SSE) son aceptables para QA, riesgosos para produccion fiscal (e-CF requiere respuesta y trazabilidad). Se recomienda confirmar limites reales vigentes con el proveedor elegido; no verificado en esta revision.
- Pre-requisito innegociable: resolver P0.3 (persistencia de XML) antes de producir.

## 5. Archivos clave consultados
`backend/cmd/api/main.go`, `backend/cmd/api/server.go`, `backend/config/db.go`, `backend/internal/handlers/{auth,health_handler,factura_handler,empresa_handler}.go`, `backend/internal/middleware/jwt.go`, `Script/deployment/*`, `.github/workflows/{cd,ci}.yml`, `frontend/{next.config.ts,server.js,package.json,scripts/build-cpanel.mjs}`. No leidos por restriccion: .env*, *.p12, cert_base64.txt, TunnelConectionPostgress, semilla_firmada.xml.
