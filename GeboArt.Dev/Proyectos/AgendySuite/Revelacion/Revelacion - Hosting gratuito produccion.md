---
tags: [AgendySuite, revelacion]
tipo: revelacion-infraestructura
proyecto: AgendySuite
fase: revelacion
fecha: 2026-11-21
rol: architect
estado: Dictamen emitido - pendiente decision del dueno
---

# Revelacion - Hosting gratuito produccion

Indice: [[Proyectos/AgendySuite/Inicio]] | Ficha: [[Proyectos/AgendySuite/AgendySuite]]
Antecedentes: [[Revelacion/Revelacion - Auditoria tecnica cPanel y portabilidad]], [[Revelacion/Auditoria-Arquitectura-cPanel]], [[Revelacion/Auditoria-Backend-cPanel]]

Requerimiento de la CEO: "La ejecucion del proyecto no es estable en cPanel. Necesitamos migrar a una alternativa GRATUITA para produccion, a la que solo carguemos cambios cuando localmente este aprobado."

Diagnostico en una frase: `[Seguro]` en noviembre de 2026 la unica opcion verificada que cumple a la vez "costo $0 + sin dormir + Postgres + disco persistente" es una VM de **Oracle Cloud Always Free** con Docker Compose; todos los PaaS gratuitos (Render, Cloud Run, Koyeb, Neon) duermen, expiran o cerraron su plan gratis, y Fly.io, Railway y Vercel Hobby no sirven para produccion comercial a $0.

Grounding de memoria: `[Seguro]` `Aprendizajes/Hipotesis-Validadas.md` solo contiene HV-FE-001 (frontend Baseline); no hay patron invalidado aplicable a hosting. La auditoria de portabilidad del 2026-11-21 (backend-dev) se toma como base de los cambios P0 requeridos.

---

## 0. Estado actual verificado (solo lectura)

| Hallazgo | Certeza | Evidencia |
|---|---|---|
| `cd.yml` esta roto y no despliega: se dispara en `main` (no existe; ramas reales `Development`/`Production`), usa Go 1.21 (go.mod exige 1.25), compila solo `main.go` y sube el repo entero por FTP | [Seguro] | `.github/workflows/cd.yml:5,30,36,44` |
| El despliegue real es manual por SSH/SCP con `Script/deployment/deploy-cpanel.ps1` (host y usuario fijos en el script, `pkill -9`, `chmod -R 777 .next`) | [Seguro] | `deploy-cpanel.ps1:21-22,233-234,283` |
| `deploy-cpanel.ps1` sube un `.p12` de la raiz del repo al servidor, aunque los certificados por empresa ya viven cifrados en BD | [Seguro] | `deploy-cpanel.ps1:136,274-276`; `handlers/config_handler.go:103-135` |
| CI valida build/vet/test Go y tsc/build Next; el lint es informativo (`continue-on-error`) | [Seguro] | `.github/workflows/ci.yml:47-49` |
| XML firmados se escriben y leen de disco local `storage/xml` y uploads/logos de `uploads/` | [Seguro] | `factura_handler.go:457,1423`; `aprobacion_comercial*_handler.go:105,130`; `cmd/api/main.go:117` |
| Procesos en memoria que exigen proceso persistente: hub WebSocket, SSE de auditoria, sincronizacion diaria del padron RNC (goroutine con ticker) | [Seguro] | `internal/ws/hub.go:106`; `audit_handler.go:99`; `cmd/api/main.go:219-253` |
| Cookie con `Domain=tetecreativaagency.com` fijo y CORS por defecto a ese dominio: mantener el dominio facilita la migracion | [Seguro] | Auditoria de portabilidad, punto 8 |
| No hay en `main.go` rutas publicas de recepcion e-CF para la DGII (receptor electronico); solo cliente saliente | [Probable] | grep de rutas en `cmd/api/main.go` |

---

## 1. Criterios de evaluacion

| # | Criterio | Peso | Umbral para produccion fiscal |
|---|---|---|---|
| C1 | Costo real $0 (sin cargos por excedentes ni expiracion) | Alto | $0 sostenido; tarjeta registrada solo con aprobacion Nivel 3 |
| C2 | Disponibilidad sin dormir | Critico | Sin scale-to-zero o arranque en frio menor a 3 s |
| C3 | Soporte de binario Go o Docker | Critico | Proceso persistente o contenedor |
| C4 | Next.js 16 App Router (standalone/SSR) | Alto | Next 16 nativo o adaptador oficial |
| C5 | Postgres gestionado o administrable | Critico | Sin expiracion, con backups posibles, capacidad mayor a 1 GB (padron RNC + facturas) |
| C6 | Persistencia de archivos (`storage/xml`, `uploads/`) | Critico | Disco persistente u objeto; la conservacion de e-CF es obligacion fiscal |
| C7 | Limites de ancho de banda, horas y CPU | Medio | Holgura para uso diario de oficina |
| C8 | Region / latencia al Caribe | Medio | Costa este de EE. UU. (Virginia/Carolina) o LatAm |
| C9 | Riesgo de que el plan gratis desaparezca o cambie | Alto | Historial estable y aviso previo |
| C10 | Conexion saliente a la DGII (IP fija/lista blanca) | Medio | HTTPS saliente libre; IP estable deseable |

Nota C10: `[Probable]` la DGII no exige lista blanca de IP para los web services e-CF; el acceso se controla con certificado digital sobre la semilla y token de sesion (Informe Tecnico e-CF de la DGII). Debe confirmarse con la DGII antes del cutover (pregunta abierta 7). Si la DGII llegara a exigirla, solo las opciones con IP publica estatica (Oracle) la cumplen a $0; Cloud Run requiere Cloud NAT, que es de pago `[Seguro]`.

---

## 2. Comparativa de combinaciones (limites verificados 2026-11)

Leyenda: VERDE = cumple, AMARILLO = cumple con mitigacion, ROJO = no cumple.

| # | Combinacion (front + back + BD) | C1 $0 | C2 Sin dormir | C3 Go | C4 Next | C5 BD | C6 Archivos | C8 Region | C9 Riesgo plan | C10 IP | Veredicto |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | **Oracle Always Free VM (A1 ARM) con Docker Compose: Next standalone + Go + Postgres 16 + Caddy** | VERDE | VERDE | VERDE | VERDE | AMARILLO (autogestionada) | VERDE (200 GB bloque) | VERDE (Ashburn) | AMARILLO (recorte A1 jun-2026, reclamacion por inactividad) | VERDE (IP publica) | **PRIMARIA** |
| 2 | Cloudflare Workers (Next via OpenNext) + Oracle VM (Go + Postgres) | VERDE | VERDE | VERDE | AMARILLO (10 ms CPU por request en Free, adaptador) | AMARILLO | VERDE | VERDE | AMARILLO | VERDE | Variante de la 1 si la VM se queda corta de RAM |
| 3 | Cloud Run us-east1 (api + web) + Neon Free + Cloud Storage | AMARILLO (exige cuenta de facturacion) | AMARILLO (scale-to-zero, Go arranca rapido pero ejecuta bootstrap DDL) | VERDE | VERDE | AMARILLO (Neon 1 GB/proyecto, duerme a los 5 min) | AMARILLO (requiere migrar XML a objeto, cambio de codigo) | VERDE | VERDE | AMARILLO (IP dinamica; NAT de pago) | **PLAN B** |
| 4 | Render Free (api + web) + Neon Free | VERDE | ROJO (duerme a los 15 min, ~1 min de arranque; 750 h compartidas) | VERDE | VERDE | ROJO en Render PG (expira a 30 dias); AMARILLO con Neon | ROJO (sin discos en Free) | VERDE | AMARILLO | AMARILLO | Solo staging/QA |
| 5 | Koyeb Free + Supabase Free | ROJO (plan gratis retirado a nuevas cuentas en 2026 tras compra por Mistral AI) | ROJO (duerme a 1 h) | VERDE | VERDE | AMARILLO (Supabase 500 MB, pausa a 7 dias) | ROJO | AMARILLO | ROJO | AMARILLO | Descartada |
| 6 | Vercel Hobby + Fly.io + Supabase | ROJO (Fly sin capa gratis: solo USD 1 de prueba por 7 dias) | VERDE (Fly) | VERDE | VERDE | AMARILLO | AMARILLO | VERDE | ROJO (Vercel Hobby prohibe uso comercial) | AMARILLO | Descartada |
| 7 | Railway Free (todo) | ROJO (USD 1/mes de credito, insuficiente 24/7) | VERDE mientras haya credito | VERDE | VERDE | AMARILLO (volumen 0,5 GB) | AMARILLO | VERDE | AMARILLO | AMARILLO | Descartada |
| 8 | Netlify Free + cualquier backend | AMARILLO (300 creditos con tope duro; el sitio se pausa al agotarlos) | AMARILLO | n/a | AMARILLO | n/a | n/a | VERDE | AMARILLO | n/a | Descartada para Next SSR |

Datos clave por proveedor (todos `[Seguro]` segun documentacion o resumenes de noviembre 2026, ver Fuentes):
- Render Free: 512 MB/0,1 CPU, duerme a 15 min, arranque ~1 min, 750 h por workspace, 5 GB de ancho de banda, sin discos; Postgres Free 1 GB que expira a los 30 dias y se borra tras 14 de gracia. Render desaconseja Free para produccion.
- Koyeb: Free de 512 MB/0,1 vCPU solo Frankfurt o Washington, scale-to-zero a 1 h; reportes de retiro del plan gratis para nuevas organizaciones tras la compra por Mistral AI (feb-2026).
- Fly.io: sin capa gratis para organizaciones nuevas; prueba de USD 1 por 7 dias; facturas menores de USD 5 se condonan (no garantiza $0).
- Cloud Run: 180.000 vCPU-s, 360.000 GiB-s y 2 M de requests gratis al mes (facturacion por request); 1 GiB de egreso gratis en Norteamerica; requiere cuenta de facturacion; Google puede cambiarlo con 30 dias de aviso. Una instancia minima 24/7 (2,6 M vCPU-s) NO entra en el gratis.
- Oracle Always Free: A1 ARM recortado en junio 2026 de 4 OCPU/24 GB a 2 OCPU/12 GB (1.500 OCPU-h + 9.000 GB-h), 200 GB de bloque, 10 TB de egreso al mes; reclamacion de instancias si en 7 dias CPU p95, red y memoria quedan por debajo del 20%; la reclamacion no aplica en cuentas Pay As You Go (los recursos Always Free siguen a $0). Computo gratis solo en la region home, que no se puede cambiar; errores "Out of host capacity" frecuentes.
- Supabase Free: 500 MB de BD por proyecto, 5 GB de egreso, pausa tras 7 dias de baja actividad, sin backups.
- Neon Free: 1 GB por proyecto (desde oct-2026), 100 CU-h/mes por proyecto, scale-to-zero a 5 min no desactivable, 5 GB de transferencia.
- Vercel Hobby: solo uso personal no comercial; suspension discrecional.
- Cloudflare Workers Free: 100.000 requests/dia, 10 ms de CPU por request; el limite de tamano (3 MB o 64 MiB tras un posible cambio de sept-2026) no esta confirmado en la fuente oficial `[Especulando]`.

---

## 3. Recomendacion

### 3.1 Primaria: Oracle Cloud Always Free (VM unica, Docker Compose)

Justificacion:
- `[Seguro]` Es la unica opcion sin sleep a $0 con disco persistente: resuelve P0.3 (XML en `storage/xml`) sin cambio de codigo inmediato, montando volumenes persistentes.
- `[Seguro]` Postgres en la misma VM elimina el tunel SSH y la red externa, primera causa de reinicios en cascada en cPanel (auditoria de portabilidad, puntos 3 y 4).
- `[Probable]` 2 OCPU/12 GB ARM sobran para Go (menos de 50 MB), Next standalone (300-800 MB) y Postgres (1-2 GB); el padron RNC completo cabe sin problema en 200 GB.
- `[Probable]` Go con `CGO_ENABLED=0` compila a `linux/arm64` sin cambios (goxmldsig, go-pkcs12, pgx y excelize son Go puro). Validar en CI con `GOARCH=arm64 go build ./...`.
- `[Seguro]` IP publica estable: cubre una eventual lista blanca de la DGII.

Condiciones obligatorias:
1. Region home `us-ashburn-1` `[Probable]` por cercania al Caribe y mayor capacidad A1; alternativa: una region LatAm si hay capacidad (validar con el dueno).
2. Riesgo de reclamacion: con 12 GB de RAM el uso de memoria quedara bajo el 20%. Mitigacion recomendada: convertir la cuenta a Pay As You Go (los recursos Always Free siguen a $0) con alerta de presupuesto de USD 1 y cuotas que bloqueen recursos de pago. **Compuerta Nivel 3: requiere tarjeta y aprobacion expresa del dueno.** Alternativa sin tarjeta: dimensionar la VM a 1 OCPU/6 GB para subir el porcentaje de uso (no garantiza evitar la reclamacion) `[Especulando]`.
3. Postgres autogestionado: backup diario `pg_dump -Fc` cifrado hacia almacenamiento externo (OCI Object Storage Always Free o Google Drive de la empresa, ya integrado), retencion de 30 diarios y 12 mensuales, y prueba de restauracion mensual.
4. TLS y borde: Caddy con Let's Encrypt automatico en 80/443, o Cloudflare (DNS y proxy gratis) delante de la IP; SSH solo por llave y restringido por Security List.

### 3.2 Arquitectura destino (primaria)

```mermaid
flowchart LR
    U["Usuarios (navegador)"] -->|HTTPS 443| CF["Cloudflare DNS/Proxy (Free, opcional)"]
    CF --> CADDY
    subgraph OCI["Oracle Cloud Always Free - us-ashburn-1 - VM A1 ARM 2 OCPU/12 GB"]
        CADDY["caddy (TLS automatico)"]
        WEB["web: Next.js 16 standalone :3000"]
        API["api: Go 1.25 chi :8089 (0.0.0.0 dentro de la red docker)"]
        PG[("postgres:16 :5432 (solo red interna)")]
        VOL1[/"vol: pgdata (bloque persistente)"/]
        VOL2[/"vol: storage/xml + uploads"/]
        BK["backup: pg_dump diario + tar storage"]
        CADDY -->|"/"| WEB
        CADDY -->|"/api/*, /uploads/*"| API
        WEB -->|"rewrite /api (BACKEND_API_URL=http://api:8089)"| API
        API --> PG
        PG --- VOL1
        API --- VOL2
        BK --> PG
        BK --- VOL2
    end
    API -->|HTTPS saliente, IP publica estable| DGII["DGII ecf.dgii.gov.do / fc.dgii.gov.do"]
    API --> GD["Google Drive / OAuth"]
    BK -->|copia off-site cifrada| OBJ["OCI Object Storage o Google Drive"]
```

### 3.3 Plan B: Google Cloud Run + Neon + Cloud Storage

Usar si Oracle no da capacidad A1 en la region home o el dueno no acepta operar Postgres propio.
- Dos servicios Cloud Run en `us-east1` (api Go y web Next standalone), `min-instances=0`, 1 instancia maxima (los rate limiters y tickets WS viven en memoria).
- Neon Free en `us-east-1` con `DATABASE_URL` y `sslmode=require` (requiere P0.2).
- XML y uploads en Cloud Storage (requiere P0.3 como cambio de codigo: interfaz de almacenamiento con implementaciones disco y objeto).
- Sincronizacion RNC y keepalive con Cloud Scheduler llamando a un endpoint protegido, en lugar de la goroutine con ticker.
- Riesgos: `[Seguro]` cuenta de facturacion con tarjeta (Nivel 3); `[Seguro]` Neon 1 GB, el padron RNC puede no caber `[Probable]`; `[Probable]` arranque en frio de 2-6 s (contenedor + bootstrap DDL + despertar de Neon) en la primera peticion tras inactividad; WebSocket cortado al escalar a cero.

### 3.4 Alternativa no gratuita (para registro de la decision)
`[Probable]` Una VPS de USD 4-7/mes o Render Starter (USD 7) + Postgres de pago eliminan el riesgo de reclamacion y de capacidad. Fuera del alcance $0; se documenta como salida si el plan gratis cambia (C9). Requiere compuerta Nivel 3.

### 3.5 Alternativas descartadas
- `[Seguro]` Render Free como produccion: duerme a los 15 min con arranque de ~1 min y su Postgres expira a los 30 dias; inaceptable para emision fiscal. Valido solo como staging.
- `[Seguro]` Vercel Hobby: el uso comercial esta prohibido y la cuenta puede suspenderse sin aviso.
- `[Seguro]` Fly.io y Railway: no existe $0 sostenido para un servicio 24/7.
- `[Probable]` Koyeb: plan gratis cerrado a nuevas cuentas y sin volumenes en Free.
- `[Seguro]` Supabase Free como BD principal: 500 MB y pausa a 7 dias; riesgo de quedar en solo lectura en plena facturacion.

---

## 4. Flujo "solo subimos lo aprobado localmente"

### 4.1 Restriccion de GitHub verificada
`[Seguro]` Los *required reviewers* de GitHub Environments en repos privados solo existen en GitHub Enterprise; en Free/Pro/Team solo estan en repos publicos. En Free con repo privado tampoco hay environments segun la documentacion. Por eso la compuerta propuesta no depende de esa funcion:
- Si el repo es publico: Environment `production` con required reviewer = dueno.
- Si es privado (caso probable): disparo manual `workflow_dispatch` o push de tag `v*` restringido al dueno, mas un job de aprobacion por issue (accion tipo `trstringer/manual-approval`, donde el dueno comenta "aprobado"), mas proteccion de rama `Production` si el plan la permite (Pro/Team).

### 4.2 Pipeline propuesto

```mermaid
flowchart TD
    A["feature/* o fix/*"] -->|PR + ci.yml verde| B["Development"]
    B --> C["Validacion local: dev-start.ps1 contra BD LOCAL, QA APROBADO, reviewer sin bloqueantes"]
    C --> D["PR Development -> Production (CI obligatorio)"]
    D --> E["Dueno crea tag vX.Y.Z en Production (SemVer del README y package.json)"]
    E --> F["deploy-prod.yml: job verify"]
    F --> G["job build: imagenes linux/arm64 api y web etiquetadas con SHA y vX.Y.Z -> GHCR"]
    G --> H{"job approval: compuerta manual del dueno"}
    H -->|rechaza| X["Fin sin cambios en produccion"]
    H -->|aprueba| I["job deploy (SSH a la VM): backup pg_dump + snapshot de storage"]
    I --> J["Migraciones pendientes de db/migrations en una transaccion"]
    J --> K["docker compose up -d con la nueva etiqueta"]
    K --> L{"Smoke test: /api/live, /api/health, login de prueba, pagina /"}
    L -->|OK| M["Registrar release y cerrar"]
    L -->|falla| R["Rollback automatico a la etiqueta anterior; restaurar BD solo si la migracion no es compatible hacia atras"]
```

Job `verify` (todo bloqueante en produccion):
- Backend: `go build ./...`, `go vet ./...`, `go test ./...`, `GOOS=linux GOARCH=arm64 CGO_ENABLED=0 go build ./cmd/api`.
- Frontend: `npm ci`, `npx tsc --noEmit`, `npm run lint` (bloqueante en el pipeline de produccion; en `ci.yml` sigue informativo hasta limpiar la deuda), `npm run build` con `NEXT_OUTPUT_MODE=standalone`.
- Higiene: fallar si el contexto Docker contiene `.env*`, `*.p12`, `cert_base64.txt`, `TunnelConectionPostgress/` (por `.dockerignore` y un chequeo explicito).
- Verificar que el SHA del tag pertenece a `Production` y que `ci.yml` termino verde para ese SHA.

Contrato de entrada del workflow (ilustrativo):
```yaml
on:
  push:
    tags: ["v*.*.*"]
  workflow_dispatch:
    inputs:
      version: { description: "Tag vX.Y.Z existente en Production", required: true }
      rollback_to: { description: "Tag anterior para rollback manual (opcional)", required: false }
concurrency: { group: produccion, cancel-in-progress: false }
```

Secretos en GitHub: solo `PROD_SSH_HOST`, `PROD_SSH_USER`, `PROD_SSH_KEY` (llave dedicada de despliegue con comando restringido) y token de GHCR. Los secretos de aplicacion (`ENCRYPTION_KEY`, `JWT_SECRET`, DSN, OAuth) viven solo en la VM, en `/opt/agendysuite/.env` con permisos 0600, y en el gestor de contrasenas del dueno.

### 4.3 Rollback
- Aplicacion: imagenes inmutables por SHA; rollback = `docker compose up -d` con la etiqueta anterior (menos de 1 minuto) mediante `workflow_dispatch` con `rollback_to`.
- Base de datos: migraciones solo aditivas (expand/contract): agregar columnas o tablas en la version N y eliminar lo viejo en N+1 o posterior. Asi el binario N-1 sigue funcionando sobre el esquema N y el rollback no requiere restaurar BD.
- Restauracion de BD: solo con el `pg_dump` previo al despliegue y con aprobacion del dueno (Nivel 3, mutacion destructiva).

### 4.4 Migraciones y schema bootstrap sin tocar produccion por accidente
Problema: `[Seguro]` el backend ejecuta `EnsureSchemaBootstrap` y `SyncAllSequences` en cada arranque (`cmd/api/main.go:44-49`); en produccion eso es DDL implicito en cada reinicio.

Contrato propuesto (implementa backend-dev, tras un ADR):
- Variable `SCHEMA_BOOTSTRAP_MODE=apply|verify|off`. Local y staging: `apply`. Produccion: `verify` (registra diferencias y no ejecuta DDL); el DDL solo corre en el paso de migracion del pipeline.
- Tabla de control de migraciones con nombre codificado segun la convencion (propuesta `MG001`, columnas `MG01_ARCHIVO`, `MG01_SHA256`, `MG01_APLICADA_EN`); a validar contra `db/README.USO.md`. El runner aplica en orden los `db/migrations/YYYYMMDD_*.sql` ausentes, cada uno en transaccion, bajo `pg_advisory_lock`, y aborta si el SHA de una migracion ya aplicada cambio (regla "nunca editar una migracion aplicada").
- Recordatorio: `.gitignore` ignora `*.sql`; el job `verify` debe fallar si un archivo de `db/migrations/` referenciado en el PR no esta versionado (`git add -f`).
- Barreras contra apuntar a produccion por accidente:
  1. El DSN de produccion no existe en ninguna maquina de desarrollo ni en GitHub: solo en la VM.
  2. Postgres de produccion escucha solo en la red Docker interna; sin puerto publico ni tunel. El acceso de mantenimiento es por SSH a la VM, con aprobacion.
  3. El backend se niega a arrancar con `DATABASE_PROFILE=Production` si `STARTUP_ENVIRONMENT` no es `REMOTO` y no existe `PRODUCTION_HOST_ID` igual al de la VM.
  4. `Script/database/db-copy-remote-to-local.ps1` y similares se ejecutan solo en direccion produccion a local y con confirmacion.

Contratos de salud (prerrequisito P1.7 de la auditoria de portabilidad):

`GET /api/live` (sin BD, liveness para Docker y el smoke test)
```json
{
  "request": "sin cuerpo, sin autenticacion",
  "response_200": {"type": "object", "required": ["status", "version"],
    "properties": {"status": {"const": "ok"}, "version": {"type": "string", "pattern": "^v\\d+\\.\\d+\\.\\d+$"}}},
  "errores": "no aplica: si el proceso no responde, el orquestador lo reinicia"
}
```

`GET /api/health` (readiness con BD)
```json
{
  "response_200": {"type": "object", "required": ["status", "db", "schema"],
    "properties": {"status": {"const": "ok"}, "db": {"const": "ok"},
      "schema": {"enum": ["al_dia", "pendiente"]}, "migracion_ultima": {"type": "string"}}},
  "response_503": {"type": "object", "required": ["status", "error"],
    "properties": {"status": {"const": "degradado"}, "error": {"enum": ["db_no_disponible", "db_timeout"]}}}
}
```
Seguridad: ambos sin autenticacion y sin datos sensibles (sin DSN, host ni trazas); limitar por rate limiter.

---

## 5. Riesgos y estrategia de migracion

### 5.1 Riesgos

| Riesgo | Certeza | Impacto | Mitigacion |
|---|---|---|---|
| Perdida o cambio de `ENCRYPTION_KEY` | [Seguro] | Critico: los `.p12` y contrasenas cifrados en BD quedan ilegibles y las sesiones JWT (derivadas de la clave) se invalidan | Migrar la misma clave; guardarla en el gestor de contrasenas del dueno; nunca en el repo ni en GitHub |
| `.p12` en la raiz del repo subido por `deploy-cpanel.ps1` | [Seguro] | Alto: copia del certificado fuera de la BD cifrada | Confirmar si sigue en uso; no llevarlo al nuevo servidor; excluirlo por `.dockerignore` |
| Reclamacion de la VM por inactividad (Oracle) | [Seguro] | Alto: caida total | Cuenta Pay As You Go con presupuesto y cuotas (Nivel 3) y backups off-site diarios |
| Recortes del plan gratis sin aviso (ej. A1 en jun-2026) | [Seguro] | Medio | Compose portable a cualquier VPS; plan B y alternativa de pago documentados |
| Sin capacidad A1 en la region home | [Probable] | Medio: retrasa el aprovisionamiento | Reintentos programados; si persiste, plan B |
| Postgres autogestionado sin backups probados | [Probable] | Critico | Backup diario cifrado, retencion, prueba de restauracion mensual registrada en el vault |
| IP o lista blanca DGII | [Probable] no requerida | Medio | Confirmar con la DGII; Oracle da IP estable |
| Cold starts (solo plan B) | [Seguro] | Medio: primera peticion lenta y WS cortados | Mantener 1 instancia; mover el sync RNC a Scheduler |
| Limites de BD gestionada (solo plan B) | [Probable] | Alto: Supabase o Neon en solo lectura al pasar 500 MB o 1 GB | Medir el tamano actual; no cargar el padron completo en la BD gestionada |
| Cookies con dominio fijo | [Seguro] | Alto si cambia el dominio | Mantener `agendysuite.tetecreativaagency.com` o hacer P0.4 (`COOKIE_DOMAIN`) |
| Bind forzado a 127.0.0.1 en modo REMOTO | [Seguro] | Bloqueante en contenedor | P0.1 de la auditoria de portabilidad |
| Arquitectura ARM64 | [Probable] sin impacto | Bajo | Build arm64 en el job `verify` |
| Ventana de cutover con emision detenida | [Seguro] | Medio | Ventana fuera de horario; la DGII contempla modo contingencia |

### 5.2 Prerrequisitos de codigo antes del cutover (implementa backend-dev tras ADR aprobado)
De la auditoria de portabilidad: P0.1 (bind 0.0.0.0 configurable), P0.4 (cookie y CORS por env), P0.5 (fallo si faltan secretos), P1.6 (Dockerfiles y `.dockerignore`), P1.7 (`/api/live`), P1.8 (backoff y advisory lock), `SCHEMA_BOOTSTRAP_MODE` y el runner de migraciones. P0.2 (`DATABASE_URL`) y P0.3 (almacenamiento en objeto) son obligatorios solo en el plan B; en la primaria basta montar `storage/` y `uploads/` como volumenes.

### 5.3 Migracion de datos y cutover (primaria)
1. T-14 dias: crear la cuenta Oracle (region home), aprovisionar la VM y endurecerla (SSH por llave, firewall, actualizaciones automaticas, Docker).
2. T-10: desplegar la version actual en la VM como staging con un volcado de produccion (acceso de solo lectura aprobado por el dueno) y ensayar el cutover completo, incluido el rollback. Medir tiempos.
3. T-7: pruebas de conectividad DGII desde la VM solo con operaciones no fiscales (obtener semilla y token, consultar estado o directorio). No emitir e-CF reales desde staging.
4. T-2: bajar el TTL del DNS a 300 s.
5. Dia D (ventana acordada):
   a. Aviso a usuarios y modo mantenimiento en cPanel (detener emision).
   b. `pg_dump -Fc` de produccion cPanel y empaquetado de `storage/xml` y `uploads/` con manifiesto SHA-256.
   c. Restauracion en la VM, verificacion de checksums y conteo de filas por tabla (EM001, CL001, FA001, FA002, CO001, DG001, PA001 y demas), y verificacion de secuencias.
   d. Arranque con la misma `ENCRYPTION_KEY`; smoke test con login, consulta de facturas, descarga de un XML historico y token DGII.
   e. Cambio de DNS; actualizar la URI de redireccion de Google OAuth si cambia el host.
   f. Monitoreo reforzado durante 48 h.
6. Rollback del cutover: si falla antes de emitir en el nuevo entorno, se revierte el DNS a cPanel. Si ya se emitio en el nuevo, se exporta el delta a cPanel antes de revertir (procedimiento ensayado en T-10).
7. Retiro: cPanel en solo lectura 14 dias; despues, archivo final cifrado y baja con aprobacion del dueno.

---

## 6. Plan de implementacion (tras aprobacion de este dictamen y del ADR)
1. `architect`: ADR de despliegue (Compose, pipeline, migraciones, health) en `ADR/ADR <NNN> - Despliegue produccion Oracle.md`.
2. `backend-dev`: prerrequisitos de la seccion 5.2, Dockerfiles, `docker-compose.prod.yml`, Caddyfile, `deploy-prod.yml` (sin tocar `cd.yml` hasta que el dueno apruebe retirarlo), runner de migraciones, scripts de backup y restauracion.
3. `frontend-dev`: build standalone parametrizado (`BACKEND_API_URL` como ARG de build) y validacion de `NEXT_PUBLIC_API_URL=/api`.
4. `qa-engineer`: pruebas de bootstrap contra Postgres limpio en CI, smoke test automatizado, ensayo de restauracion y README (arranque y despliegue).
5. `code-reviewer`: revision con foco en secretos, `.dockerignore` y barreras contra produccion.

---

## 7. Preguntas abiertas para el dueno
1. El repo de GitHub es publico o privado y con que plan (Free, Pro, Team)? Define si la compuerta es un Environment con reviewer o una aprobacion por issue.
2. Autoriza registrar tarjeta en Oracle (Pay As You Go con presupuesto USD 1 y cuotas) para evitar la reclamacion por inactividad? Es compuerta Nivel 3. Lo mismo aplica a Google si se activa el plan B.
3. Acepta operar Postgres propio en la VM (backups a cargo del equipo) o prefiere gestionado con sus limites (Supabase 500 MB, Neon 1 GB)?
4. Cual es el tamano actual de la BD de produccion, de `storage/xml` y de `uploads/`? El padron RNC completo debe vivir en la BD?
5. Se mantiene el dominio `agendysuite.tetecreativaagency.com`? Donde esta el DNS? Se usa Cloudflare?
6. Ventana de cutover y tolerancia de inactividad; autoriza acceso de solo lectura a la BD de cPanel para el volcado y el ensayo?
7. Puede confirmarse con la DGII que no exigen lista blanca de IP, y si AgendySuite debe exponer endpoints de receptor electronico (recepcion y aprobacion comercial entrante)? Si es asi, no se admite ninguna opcion que duerma.
8. Plazo de conservacion de XML y destino off-site de backups (OCI Object Storage o el Google Drive de la empresa)?
9. Si el plan gratis cambia, acepta un presupuesto de contingencia de USD 5-7 al mes?
10. El `.p12` de la raiz que sube `deploy-cpanel.ps1` sigue en uso, o puede retirarse del flujo?
11. Retiramos `cd.yml` (roto) y lo reemplazamos por `deploy-prod.yml`? Requiere su aprobacion por la regla "No tocar sin aprobacion".

---

## 8. Semaforo de madurez tecnica (para el perfil del cliente)

| Eje | Semaforo | Hallazgo |
|---|---|---|
| Stack y arquitectura de despliegue | ROJO | CD roto; despliegue manual a cPanel con proceso huerfano y watchdog |
| Calidad y seguridad del pipeline | AMARILLO | CI correcto, pero sin compuerta de produccion, lint informativo y `.p12` en el flujo de despliegue |
| Rendimiento y escalabilidad | AMARILLO | Go eficiente; el bootstrap DDL en cada arranque y el sync RNC al iniciar penalizan los reinicios |
| Persistencia y continuidad | ROJO | XML fiscales en disco local sin backup off-site documentado |

---

## Fuentes
- [Render - Platforms with a real free tier 2026](https://render.com/articles/platforms-with-a-real-free-tier-for-developers-in-2026), [Is Render Free (2026)](https://justinmckelvey.com/blog/is-render-free)
- [Koyeb Instances (docs)](https://www.koyeb.com/docs/reference/instances), [Koyeb vendor tracker](https://agentdeals.dev/vendor/koyeb), [srvrlss Koyeb](https://www.srvrlss.io/provider/koyeb/)
- [Fly.io Resource Pricing](https://docs.fly.io/about/pricing), [Is Fly.io free](https://convika.com/compare/fly-io-free-tier/)
- [Cloud Run pricing](https://cloud.google.com/run/pricing), [Cloud Run free tier tracker](https://agentdeals.dev/vendor/google-cloud-run)
- [Oracle free tier 2026: 2 OCPU/12 GB](https://terminalbytes.com/oracle-cloud-free-tier-changes-2026/), [DEV: Oracle A1 halved](https://dev.to/karthik_yk/oracles-famous-free-4-core24gb-arm-tier-is-now-2-core12gb-check-the-docs-2jln), [Oracle free tier idle rule](https://bestusavps.com/reviews/oracle-cloud/)
- [Supabase free tier limits 2026](https://mykavo.app/blog/supabase-free-tier-limits), [Supabase pricing](https://www.cloudzero.com/blog/supabase-pricing/)
- [Neon usage-based pricing](https://neon.com/blog/new-usage-based-pricing), [Neon pricing 2026](https://www.saaspricepulse.com/tools/neon)
- [Vercel Hobby commercial use](https://www.fineprint.to/scorecards/developer-tools/vercel), [Is Vercel free](https://justinmckelvey.com/blog/is-vercel-free)
- [Railway free tier 2026](https://agentdeals.dev/vendor/railway)
- [OpenNext Cloudflare](https://opennext.js.org/cloudflare), [Cloudflare Workers limits](https://developers.cloudflare.com/workers/platform/limits/index.md), [Workers free tracker](https://agentdeals.dev/vendor/cloudflare-workers)
- [Netlify credit-based plans](https://docs.netlify.com/manage/accounts-and-billing/billing/billing-for-credit-based-plans/credit-based-pricing-plans/)
- [GitHub - Managing environments](https://docs.github.com/actions/deployment/targeting-different-environments/using-environments-for-deployment), [GitHub environments on free plan](https://digitalekim.net/blog/github-environments)
- [DGII - Informe Tecnico e-CF v1.0](https://dgii.gov.do/cicloContribuyente/facturacion/comprobantesFiscalesElectronicosE-CF/Documentacin%20sobre%20eCF/Informe%20y%20Descripci%C3%B3n%20T%C3%A9cnica/Informe%20T%C3%A9cnico%20e-CF%20v1.0.pdf)
