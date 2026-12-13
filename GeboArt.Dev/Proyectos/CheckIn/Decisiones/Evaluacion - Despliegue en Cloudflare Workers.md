---
tipo: evaluacion
proyecto: CheckIn
estado: propuesta – pendiente de decisión del dueño
fecha: 2026-12-12
autor: architect
tags: [CheckIn, evaluacion]
---
# Evaluación - Despliegue de CheckIn en Cloudflare Workers

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Despliegue actual: [[GeboArt.Dev/Proyectos/CheckIn/DESPLIEGUE|DESPLIEGUE]] · Motor facial: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]] · Bootstrap de BD: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 037 - Auto-Aprovisionamiento y Self-Healing de Base de Datos|ADR 037]] · Pendientes: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]]

Pregunta del dueño (2026-12-12): «¿Podemos utilizar Cloudflare Workers para publicar nuestra app?»

Alcance: solo análisis. No se modificó código del repositorio (`D:\GeboArt.Dev\CheckIn`, rama `development`, versión 0.6.1). Las rutas de código son relativas al repositorio.

---

## 1. Veredicto

**SÍ CON CONDICIONES** para la app Next.js. **NO** para el servicio facial dentro de un Worker.

- `[Seguro]` La app web (Next.js 16.4, App Router) se puede publicar en Cloudflare Workers con el adaptador OpenNext (`@opennextjs/cloudflare`), pero hoy **no despliega tal cual**: hay 4 bloqueantes de código (B1 a B4) y 1 de plan y gasto (B5).
- `[Seguro]` El servicio facial `services/face` (onnxruntime-node y sharp, binarios nativos glibc) no puede correr en un isolate de Workers. Puede ir a **Cloudflare Containers** (GA desde abril de 2026) como candidato para la cotización Q1 del ADR 038, o quedarse en otro host de contenedores.
- `[Probable]` La migración cuesta de 10 a 15 días de desarrollo más QA, y 3 a 5 días más si el servicio facial también va a Containers. Recomendación: **antes de decidir, hacer un spike de 2 a 3 días en un Worker de staging** (fase 0 de la §7), y en cualquier caso cerrar B3, que también afecta a Netlify.

---

## 2. Grounding en memoria

- `[Seguro]` No existe ADR ni decisión previa de CheckIn sobre migrar de hosting. El hosting vigente es **Netlify Free + Supabase Free**, desplegado con GitHub Actions y la CLI de Netlify (`DESPLIEGUE.md`; `.github/workflows/deploy.yml:68-109`; `netlify.toml:4-8`). Vercel Hobby se descartó porque sus términos prohíben el uso comercial.
- `[Seguro]` El backlog tiene la épica P2 **#21 «Proxy inverso, caching y geolocalización edge con Cloudflare»** (`Pendientes.md:93`). Cubre Cloudflare **delante** del hosting, no lo sustituye.
- `[Seguro]` La nota de AgendySuite «Revelacion - Hosting gratuito produccion» (2026-11) ya evaluó Workers + OpenNext como variante en AMARILLO por los 10 ms de CPU del plan Free y por depender del adaptador. Este análisis confirma esa limitación para CheckIn.
- `[Seguro]` Pendiente abierto relacionado: los PDF del corte y los documentos de Puestos se escriben en el disco efímero de Netlify (`Pendientes.md:35-36`). En Workers no hay disco, así que el problema pasa de latente a bloqueante.
- `[Seguro]` La Q1 del ADR 038 (host del contenedor facial, US$30-120/mes, East US) sigue sin decidir (`Pendientes.md:38`; `DESPLIEGUE.md`, ADR 038 §1).
- `[Seguro]` No hay hipótesis invalidada en `Aprendizajes/Hipotesis-Validadas.md` que descarte Workers. La hipótesis 3 («desacoplar la inferencia de los límites de Lambda/Netlify») refuerza que el motor facial siga siendo un servicio aparte.

---

## 3. Inventario del stack real (verificado en el repositorio)

| Pieza | Hallazgo | Evidencia |
|---|---|---|
| Framework | Next.js `^16.4.5`, React 19.3, App Router, Turbopack | `package.json:29,32-33`; `next.config.ts:44` |
| Funciones de Next | `cacheComponents: true` y `partialPrefetching: true` (Cache Components y PPR); `headers()` de seguridad con HSTS; `redirects()` | `next.config.ts:35-43` |
| Proxy (antes middleware) | `src/proxy.ts`. En Next 16 siempre corre en el **runtime Node**. Solo usa `jose` (Web Crypto) y cookies | `src/proxy.ts:3-16`; `src/lib/auth/token.ts:2` |
| Instrumentation | `register()` ejecuta los guards biométrico y del modo sin conexión, más el **self-healing de BD** (ADR 037) | `src/instrumentation.ts:9-20` |
| Self-healing de BD | `CREATE DATABASE`, `pg_advisory_lock`, `fs.readdir` de `prisma/migrations` y **`child_process.execFile`** de `prisma migrate deploy` al arrancar | `src/lib/db/db-migrator.ts:7-14,52-63,117-142,219`; `src/lib/db/db-bootstrap.ts:137-188` |
| Runtime declarado | Ninguna ruta usa `runtime = "edge"`. `maxDuration = 60` en el job de la cola sin conexión; `after()` en el latido del quiosco | `src/app/api/internal/kiosk-offline/jobs/route.ts:13`; `src/app/api/kiosk/heartbeat/route.ts:62` |
| ORM | Prisma `^6.19.3`, `prisma-client-js` con **motor binario Rust** (`binaryTargets = ["native","rhel-openssl-3.0.x"]` para Lambda de Netlify). Sin driver adapter | `prisma/schema.prisma:2-10`; `package.json:22,51` |
| Conexión a BD | Supabase Postgres. `DATABASE_URL` es el pooler de transacciones (6543, `pgbouncer=true&connection_limit=1`) y `DIRECT_URL` el pooler de sesión (5432) para migraciones. `PrismaClient` **singleton global** | `prisma/schema.prisma:9-10`; `src/lib/db.ts:5-19`; `DESPLIEGUE.md` §1 |
| `pg` directo | `pg ^8.23.1` en el bootstrap | `src/lib/db/db-bootstrap.ts:10`; `db-creator.ts:7` |
| Auth | Login propio: cookie `httpOnly` con JWT HS256 (`jose`) y contraseñas y PIN con **scrypt** de `node:crypto` | `src/lib/auth/token.ts:2`; `src/lib/auth/password.ts:2-18` |
| Criptografía | `node:crypto` en unos 35 módulos (HMAC, SHA-256, AES-GCM, ECDSA P-256 del modo sin conexión, `randomUUID`) | `src/lib/kiosk-offline/crypto.ts:7`; `src/lib/domain/biometrics/crypto.ts:4`; `src/lib/leave/health-crypto.ts:4` |
| PDF | **PDFKit `^0.20.2`** en 11 generadores (corte diario, DGT-2/3/4, terminación, cartel, certificado Art. 70, amonestaciones, recibo) | `src/lib/domain/payroll/payslip-pdf.ts:4,317`; `src/lib/domain/daily-cut/daily-cut-pdf.ts:3,41` y otros |
| Escritura en disco | Corte diario: `fs.mkdir`/`fs.writeFile`. Documentos de Puestos: `storage/company-documents` bajo `process.cwd()`. Lectura posterior con `fs.readFile` | `src/lib/domain/daily-cut/daily-cut-engine.ts:313-316`; `src/lib/domain/storage/documents-storage.ts:10,83-84,101,116,130`; `src/app/admin/cortes/actions.ts:96`; `src/app/api/admin/cortes/[id]/pdf/route.ts:42` |
| Storage de objetos | Supabase Storage por **`fetch` REST** (selfies, adjuntos de permisos), compatible con Workers | `src/lib/domain/storage/supabase-storage.ts:53-54,75,151,219` |
| Correo | `resend` (cliente HTTP) | `src/lib/domain/daily-cut/daily-cut-mailer.ts:2` |
| APIs de SO | `os.networkInterfaces()` **en tiempo de ejecución** (IP LAN para el QR de emparejamiento) | `src/app/api/devices/token/route.ts:4,14-32` |
| Cliente (navegador) | `@mediapipe/tasks-vision` (WASM y `.tflite` copiados a `public/kiosk-face/` en `prebuild` con verificación SHA-256), `jsqr`, `qrcode`, `recharts`, service worker PWA | `package.json:6-8,21`; `scripts/copy-kiosk-face-assets.mjs:9-43` |
| Servicio facial | `services/face`: Node 22, **`onnxruntime-node ^1.31.1` + `sharp ^0.35.6`**, 3 modelos ONNX (YuNet, SFace, MiniFASNet) montados por volumen, imagen Debian → distroless. Vitest propio | `services/face/package.json:15-18`; `services/face/Dockerfile:2-22`; `services/face/vitest.config.mjs` |
| Cron | GitHub Actions llama por HTTP con la cabecera `x-cron-secret`: reintento biométrico, recordatorios de permisos y cola sin conexión (cada hora), purga de selfies (diaria) y reconciliación laboral (diaria) | `.github/workflows/biometrics-jobs.yml:4-81`; `.github/workflows/employment-reconcile.yml:4-20` |
| Despliegue | `deploy.yml`: comprobación de claves del modo sin conexión → `prisma migrate deploy` → `netlify deploy --build` con `--secret-env` → prueba de humo (HSTS, `/login` 200, `/admin` 307 y `/api/health` con `faceEngine: selfhosted`) | `.github/workflows/deploy.yml:61-139` |
| CI | Node 22: `prisma generate`, `next typegen`, `tsc`, lint, tests y build | `.github/workflows/ci.yml:14-23` |

---

## 4. Estado de la plataforma (verificado con fuentes, diciembre de 2026)

| Tema | Estado | Certeza |
|---|---|---|
| Next.js en Workers | Hay dos vías: OpenNext (`@opennextjs/cloudflare`, adapta la salida de `next build`) y **vinext** (reimplementación sobre Vite). Cloudflare ya **recomienda vinext para apps nuevas** y mantiene OpenNext para apps existentes con brechas de compatibilidad | `[Seguro]` (docs de Cloudflare) |
| Next 16 en OpenNext | Admite Next 16. Las fuentes no coinciden en la versión mínima: 1.20.6 para Next 16 y 1.20.13 para Next 16.4 | `[Probable]` |
| `proxy.ts` (middleware Node) | La PR #1309 añadió soporte **experimental** desde 1.20.3, con `nodejs_compat`. La guía oficial aún dice «Node.js middleware not yet supported» | `[Probable]`, estado cambiante |
| `"use cache"`, PPR y `after()` | Admitidos. Composable Caching y PPR siguen experimentales en Next. `after()` se mapea a `waitUntil` | `[Probable]` |
| `instrumentation.ts` | No hay documentación clara sobre si OpenNext ejecuta `register()` ni cuándo | `[Especulando]` |
| `nodejs_compat` | Con `compatibility_date` ≥ 2026-08-04 viene activado por defecto. `node:crypto` está completo salvo DSA/DH y ed448/x448; **scrypt sí está admitido** | `[Seguro]` |
| `node:fs` | Sistema de archivos **virtual en memoria**, por Worker y efímero. No es un disco | `[Seguro]` |
| `child_process` | No disponible (no se pueden lanzar procesos) | `[Probable]` (no hay fuente directa de Cloudflare; coincide con el modelo de isolates) |
| Tamaño del Worker | Desde el 2026-09-04 solo se mide el tamaño **sin comprimir: 64 MiB en todos los planes**. Se retiró el límite comprimido de 3 MB (Free) y 10 MB (Paid) | `[Seguro]` (changelog de Cloudflare) |
| CPU | Free: **10 ms por invocación**. Paid: 30 s por defecto, ampliables a 5 min | `[Seguro]` |
| Memoria | **128 MB por isolate** en todos los planes | `[Seguro]` |
| Prisma en Workers | Exige un **driver adapter** (`@prisma/adapter-pg` sobre `pg`). En Prisma 6 el Query Compiler sin Rust es *preview* (`queryCompiler` y `driverAdapters`); en Prisma 7 es el valor por defecto y la URL pasa a `prisma.config.ts`. El cliente se crea **por petición** | `[Seguro]` (docs de Prisma y Cloudflare) |
| Hyperdrive y Supabase | Cloudflare pide la **conexión directa** (Hyperdrive hace el pooling), pero la directa de Supabase es **solo IPv6** sin el add-on IPv4. El pooler de transacciones no admite *prepared statements*. Hay reportes de error 2015 con conexión directa e IPv4 | `[Seguro]` lo documentado; `[Especulando]` el error 2015 |
| Workers AI | No se encontró en el catálogo ningún modelo de embedding facial ni de prueba de vida. Workers AI no ejecuta ONNX propios | `[Probable]` |
| Cloudflare Containers | GA desde 2026-04-13. CPU facturada por uso activo (US$0.00002 por vCPU-s); memoria y disco por aprovisionamiento; incluido parcialmente en Workers Paid (US$5/mes) | `[Seguro]` |
| OpenNext en Windows | «Windows full support is not guaranteed» | `[Seguro]` |

---

## 5. Bloqueantes y condiciones

### Bloqueantes (sin resolverlos, el Worker no funciona)

| ID | Bloqueante | Evidencia | Cambio necesario | Certeza |
|---|---|---|---|---|
| **B1** | Prisma 6 con motor binario Rust y `PrismaClient` global reutilizado entre peticiones | `prisma/schema.prisma:2-4`; `src/lib/db.ts:5-19` | Migrar a driver adapter `@prisma/adapter-pg`: Query Compiler preview en 6.19 o **actualizar a Prisma 7** (recomendado, es el camino estable). Crear el cliente por petición (con Hyperdrive) y conservar el singleton en Node para tests y local. Desactivar *prepared statements* si se usa el pooler de transacciones | `[Seguro]` |
| **B2** | El bootstrap de BD del ADR 037 lanza `prisma migrate deploy` con `child_process`, lee `prisma/migrations` del disco y hace `CREATE DATABASE` | `src/instrumentation.ts:18-19`; `src/lib/db/db-migrator.ts:7,131-142` | En Workers, **desactivar el bootstrap** con una variable (p. ej. `CHECKIN_DB_BOOTSTRAP=off`). Las migraciones ya corren en el pipeline (`deploy.yml:65-67`). Mantener en `register()` solo los guards puros (biométrico y modo sin conexión) | `[Seguro]` |
| **B3** | Escritura y lectura de PDF del corte y de documentos de Puestos en el disco local | `daily-cut-engine.ts:313-316`; `documents-storage.ts:10,83-84,101`; `cortes/actions.ts:96`; `api/admin/cortes/[id]/pdf/route.ts:42` | Mover a **Supabase Storage** (bucket privado, ya hay cliente REST en `supabase-storage.ts`) o a R2. **Ya es un pendiente en Netlify** (`Pendientes.md:36`): hacerlo pase lo que pase | `[Seguro]` |
| **B4** | `proxy.ts` con middleware Node en Next 16 | `src/proxy.ts:6-16` | Fijar una versión de OpenNext con soporte (≥ 1.20.13 para Next 16.4, por confirmar) y probarlo en el spike. Si falla, renombrar a `middleware.ts` con runtime edge, que es viable porque solo usa `jose` y cookies (Next 16 lo marca como obsoleto pero lo admite) | `[Probable]` |
| **B5** | 10 ms de CPU en el plan Free: scrypt (`password.ts:10,18`; N=16384 por defecto, unos 50 ms), PDFKit y SSR no caben | `src/lib/auth/password.ts:5-18` | **Workers Paid (US$5/mes base)**. Es gasto > US$0: **compuerta Nivel 3 del dueño** | `[Seguro]` |

### Condiciones (hay que verificarlas en el spike; pueden hacerse bloqueantes)

| ID | Condición | Evidencia | Acción | Certeza |
|---|---|---|---|---|
| C1 | PDFKit carga las métricas de las 14 fuentes estándar desde `standard-fonts/` junto al build, y en Workers ese archivo puede no existir | 11 generadores PDFKit | Probar los 11 PDF en el Worker. Si fallan, registrar las fuentes estándar como módulos (`registerStdFonts`) o incrustar una TTF propia | `[Especulando]` |
| C2 | `register()`: no está confirmado que OpenNext lo ejecute. Si no lo hace, **los guards de arranque de los ADR 038 y 040 no protegen** | `src/instrumentation.ts:11-16` | Duplicar el guard en el pipeline (ya existe `scripts/check-kiosk-offline-config.ts` en `deploy.yml:61-63`; falta su equivalente biométrico) y mantener la prueba de humo de `/api/health` | `[Especulando]` |
| C3 | Cache Components y PPR necesitan la caché incremental de OpenNext (R2 y KV o D1) y la cola de revalidación | `next.config.ts:42-43`; `src/lib/admin/revalidate.ts` | Configurar el *incremental cache* en R2 y el *tag cache*. Verificar que `revalidatePath` y `revalidateTag` invalidan | `[Probable]` |
| C4 | `os.networkInterfaces()` en tiempo de ejecución | `src/app/api/devices/token/route.ts:14-32` | En Workers devolverá vacío o fallará. Proteger con `try` y usar `APP_URL` en producción (la IP LAN solo sirve en desarrollo) | `[Probable]` |
| C5 | Conexión a Supabase | `DESPLIEGUE.md` §1 | Opción A: Hyperdrive a la conexión directa (IPv6, o add-on IPv4 de pago en Supabase). Opción B: Hyperdrive al pooler de sesión. Opción C: sin Hyperdrive, `pg` por TCP al pooler de transacciones. Medir latencia y conexiones en el spike | `[Probable]` |
| C6 | `after()` en el latido (`heartbeat/route.ts:62`) y `maxDuration` en el job (`jobs/route.ts:13`) | ídem | `after()` pasa a `waitUntil` (límite de unos 30 s tras la respuesta). `maxDuration` no aplica: rige la CPU de Paid (30 s por defecto) | `[Probable]` |
| C7 | Memoria de 128 MB por isolate: recibos y DGT masivos con PDFKit en memoria | `payslip-pdf.ts:317` | Prueba de carga con la nómina más grande del seed de rendimiento (`db:seed:perf`) | `[Probable]` |
| C8 | Desarrollo en Windows: OpenNext no garantiza soporte completo | — | Compilar y previsualizar en CI (ubuntu) o en WSL | `[Seguro]` |
| C9 | Ley 172-13: Cloudflare pasa a ser **encargado del tratamiento** (por la app pasan selfies y datos de salud cifrados) | ADR 038, L7 | Anexo de tratamiento de datos (DPA) de Cloudflare revisado por el abogado antes del corte | `[Seguro]` |

### Lo que ya es compatible (sin cambios)

- `[Seguro]` `jose`, `zod`, `date-fns`, `resend` y Supabase Storage por `fetch`.
- `[Seguro]` Cabeceras de seguridad (`next.config.ts:24-37`).
- `[Probable]` `node:crypto` (HMAC, AES-GCM, ECDSA P-256, scrypt), sujeto al plan Paid.
- `[Probable]` Los activos del quiosco (`public/kiosk-face/*.wasm`, `.tflite`) se sirven como *static assets*. Cada archivo está por debajo del límite de 25 MiB.
- `[Seguro]` Los cron de GitHub Actions siguen igual: solo cambia `APP_URL`.

---

## 6. Qué va a Workers y qué no

```mermaid
flowchart LR
  U[Navegador / Quiosco PWA] -->|HTTPS| CF[Cloudflare edge<br/>DNS + TLS + WAF]
  CF --> W[Worker: Next.js 16 via OpenNext<br/>SSR, Server Actions, /api/*, proxy]
  W -->|static assets| SA[(Assets: _next/static,<br/>kiosk-face wasm/tflite, sw.js)]
  W -->|incremental cache| R2C[(R2 / KV: cache de Next)]
  W -->|Hyperdrive o TCP| PG[(Supabase Postgres<br/>East US)]
  W -->|REST fetch| SS[(Supabase Storage<br/>selfies, adjuntos, PDF de corte, documentos)]
  W -->|HTTPS + token| FACE[Servicio facial ONNX<br/>Cloudflare Containers o host externo Q1]
  W -->|HTTPS| RS[Resend]
  GH[GitHub Actions] -->|prisma migrate deploy| PG
  GH -->|wrangler deploy| W
  GH -->|cron HTTP x-cron-secret| W
```

| Componente | Destino | Justificación |
|---|---|---|
| App Next.js (SSR, Server Actions, rutas `/api/*`, proxy) | **Worker (Paid)** | `[Seguro]` Viable tras resolver B1 a B5 |
| Activos estáticos y PWA | **Static assets del Worker** | `[Seguro]` Sin costo por petición |
| Caché de Next (Cache Components) | **R2 y KV o D1** | `[Probable]` C3 |
| Migraciones | **GitHub Actions** (igual que hoy) | `[Seguro]` No pueden correr en un isolate (B2) |
| PDF del corte y documentos de Puestos | **Supabase Storage** (o R2) | `[Seguro]` B3 |
| Base de datos | **Supabase** (sin cambio de proveedor) | `[Seguro]` Fuera del alcance |
| Servicio facial ONNX | **No va al Worker.** Candidato: Cloudflare Containers; alternativa: host externo (Q1) | `[Seguro]` Binarios nativos, 128 MB y sin volúmenes |
| Cron | GitHub Actions (igual). Opcional: Cron Triggers del Worker para ahorrar minutos de Actions | `[Probable]` |

### Servicio facial en Cloudflare Containers (opción para Q1)

- `[Seguro]` Ventajas: la misma imagen Debian del `Dockerfile`; llamada interna desde el Worker por *binding* del Container (sin exponer una URL pública); una sola cuenta y una sola factura.
- `[Probable]` Contras:
  - (a) No hay volúmenes persistentes. Los modelos tendrían que ir **dentro de la imagen** o descargarse de R2 al arrancar, verificando los 3 SHA-256. Cualquiera de las dos cambia la regla «los modelos no van en git ni en la imagen» (`DESPLIEGUE.md` ADR 038 §4) y requiere enmienda del ADR 038.
  - (b) El arranque en frío (contenedor más carga de 3 modelos ONNX) choca con `FACE_SERVICE_TIMEOUT_MS = 1500` por defecto. Habría que mantener una instancia caliente (`sleepAfter` largo), que tiene costo.
  - (c) La región de colocación del contenedor respecto de East US (Supabase) no está confirmada `[Especulando]`.
- `[Probable]` Workers AI queda descartado: no ejecuta los modelos ONNX propios ni tiene un equivalente verificado de SFace o MiniFASNet, y acoplaría el motor a un proveedor (criterio del ADR 011 §3, alternativa 4, ratificado en el ADR 038).

---

## 7. Plan propuesto (sin ejecutar; cada fase con compuerta del dueño)

| Fase | Tareas | Responsable | Esfuerzo `[Probable]` |
|---|---|---|---|
| **0. Spike** (rama aparte, Worker de staging, sin dominio) | `@opennextjs/cloudflare` fijado y `wrangler.jsonc` con `nodejs_compat` y `compatibility_date` reciente. Build en CI Linux. Medir: `proxy.ts`, `register()`, PDFKit (los 11 PDF), scrypt, Cache Components, conexión a Supabase (C5) y tamaño del bundle. **Criterio de salida: login, marcaje, un PDF y `/api/health` en verde** | backend-dev | 2-3 días |
| **1. Prerrequisitos** (sirven también en Netlify) | B3: PDF del corte y documentos de Puestos a Supabase Storage. B2: variable para desactivar el bootstrap. C4: guarda de `os`. C2: guard biométrico en el pipeline | backend-dev | 3-4 días |
| **2. ORM** | B1: Prisma 7 con `@prisma/adapter-pg`, cliente por petición y tests de regresión (los 1.500 o más de Vitest) | backend-dev + qa-engineer | 3-4 días |
| **3. Pipeline** | `deploy.yml`: sustituir `netlify deploy` por `opennextjs-cloudflare build` y `deploy` con token de API de Cloudflare; secretos con `wrangler secret` (solo nombres, desde los GitHub Environments); staging como Worker aparte protegido con Cloudflare Access; la misma prueba de humo | backend-dev | 2-3 días |
| **4. QA y corte** | Regresión completa en staging; prueba de carga de PDF (C7); quiosco PWA y service worker (`checkin-pwa-v4`); DNS de `checkin.com.do` a Cloudflare; Netlify en espera 2 semanas para volver atrás | qa-engineer + dueño | 2 días |
| **5. (Opcional) Servicio facial en Containers** | Imagen con modelos y SHA, *binding*, instancia caliente, enmienda del ADR 038 y DPA | backend-dev + architect | 3-5 días |

**Total `[Probable]`: 12 a 16 días (10 a 15 de desarrollo más QA), y de 3 a 5 días más con la fase 5.**

Si el spike de la fase 0 falla en B4, C1 o C2 sin solución razonable, se abandona Workers sin coste hundido relevante. La fase 1 se aprovecha igualmente en Netlify.

---

## 8. Alternativas consideradas

| Alternativa | Veredicto | Motivo |
|---|---|---|
| **Seguir en Netlify** (Free y después Pro) | Válida, la de menos riesgo | `[Seguro]` Funciona hoy. Contras: tope de 300 créditos con pausa del sitio, disco efímero (B3 sigue pendiente) y el servicio facial sigue necesitando otro host |
| **Cloudflare solo como proxy/CDN delante de Netlify** (#21 del backlog) | Recomendable a corto plazo y combinable | `[Probable]` Aporta WAF, DDoS, caché de estáticos y `cf-ipcountry` sin tocar código ni depender del adaptador |
| **Next.js `standalone` en Cloudflare Containers** (en lugar de Workers) | Descartada como primera opción | `[Probable]` Evita el adaptador y las limitaciones de isolate (`child_process`, `fs`), pero paga memoria aprovisionada 24/7, tiene arranques en frío y pierde la ventaja de costo de Workers |
| **vinext** | Descartada por ahora | `[Probable]` Cloudflare la recomienda para apps nuevas, pero reimplementa la API de Next. CheckIn usa Cache Components, PPR, proxy y Server Actions: el riesgo de divergencia es mayor que con OpenNext. Reevaluar en 2027 |
| **Workers Free** | Descartada | `[Seguro]` 10 ms de CPU por invocación (B5) |

---

## 9. Comparación breve con el hosting actual

| Criterio | Netlify Free (actual) | Cloudflare Workers Paid |
|---|---|---|
| Costo base | US$0 con tope duro de 300 créditos; al agotarse **el sitio se pausa** | US$5/mes, incluye 10 M de peticiones y CPU; sin pausa `[Seguro]` |
| Runtime | Node completo (Lambda): `fs` efímero, `child_process` y binarios | Isolate V8 con `nodejs_compat`: sin `child_process`, `fs` virtual y 128 MB |
| Cambios de código | Ninguno | B1 a B4 (unos 8 a 11 días) |
| Arranque en frío | Lambda, del orden de cientos de ms o más | Isolates, del orden de pocos ms `[Probable]` |
| Latencia a la BD | Lambda en us-east cerca de Supabase | Edge global. Sin Hyperdrive o *smart placement*, cada consulta cruza la red `[Probable]` |
| Previews | `preview--…netlify.app` con login de Netlify | Worker de staging con Cloudflare Access |
| Riesgo de plataforma | Bajo (Next soportado de forma nativa) | Medio: adaptador comunitario con funciones experimentales (`proxy.ts`, PPR) `[Probable]` |
| Servicio facial | Necesita otro host (Q1) | Puede vivir en Cloudflare Containers (opción Q1) |

---

## 10. Riesgos y consecuencias

**Positivos**
- `[Seguro]` Sin pausa del sitio por créditos y con costo predecible.
- `[Seguro]` WAF y DDoS integrados (cubre #21).
- `[Probable]` Menor latencia de TTFB para estáticos y PWA en RD.
- `[Probable]` Unificar app y motor facial en un solo proveedor simplifica la Q1.

**Negativos**
- `[Probable]` Dependencia de un adaptador que va detrás de cada versión de Next: cada salto menor de Next 16.x exige validar OpenNext antes, lo que es un freno operativo.
- `[Especulando]` Si `register()` no se ejecuta, se pierden los guards de arranque.
- `[Seguro]` El bootstrap del ADR 037 deja de existir en este entorno.
- `[Seguro]` Un proveedor más en el registro de encargados de la Ley 172-13.
- `[Probable]` Más latencia por consulta si la conexión a Supabase no se resuelve bien (C5).

---

## 11. Decisiones que se piden al dueño

1. **D1.** ¿Autorizas el **spike de la fase 0** (2-3 días, Worker de staging sin dominio)? Requiere una cuenta de Cloudflare con **Workers Paid (US$5/mes): gasto > US$0, compuerta Nivel 3**.
2. **D2.** ¿Apruebas hacer **ya** la fase 1 (B3 y B2), que sirve aunque nos quedemos en Netlify?
3. **D3.** ¿Se incluye Cloudflare Containers como candidato en la cotización **Q1** del ADR 038?
4. **D4.** A corto plazo, ¿activamos la épica #21 (Cloudflare como proxy delante de Netlify) en lugar de migrar o mientras se migra?

---

## 12. Fuentes

- [OpenNext Cloudflare (docs)](https://opennext.js.org/cloudflare) · [Guía OpenNext en Cloudflare](https://developers.cloudflare.com/workers/framework-guides/web-apps/opennext/) · [Guía Next.js en Workers (vinext)](https://developers.cloudflare.com/workers/framework-guides/web-apps/nextjs/index.md) · [Blog vinext](https://blog.cloudflare.com/vinext-nextjs-on-vite/)
- [Issue #962 proxy en Next 16](https://github.com/opennextjs/opennextjs-cloudflare/issues/962) · [PR #1309 soporte de proxy.ts](https://github.com/opennextjs/opennextjs-cloudflare/pull/1309) · [Release 1.20.3](https://newreleases.io/project/github/opennextjs/opennextjs-cloudflare/release/@opennextjs/cloudflare@1.20.3)
- [Límites de Workers](https://developers.cloudflare.com/workers/platform/limits) · [Changelog 2026-09-04: tamaño de Worker](https://developers.cloudflare.com/changelog/post/2026-09-04-increased-worker-size-limit/) · [Precios de Workers](https://developers.cloudflare.com/workers/platform/pricing/)
- [node:crypto en Workers](https://developers.cloudflare.com/workers/runtime-apis/nodejs/crypto) · [node:fs en Workers](https://developers.cloudflare.com/workers/runtime-apis/nodejs/fs/) · [Changelog node:fs](https://developers.cloudflare.com/changelog/2025-08-15-nodejs-fs/) · [Un año de compatibilidad Node](https://blog.cloudflare.com/nodejs-workers-2025/)
- [Prisma + Hyperdrive](https://developers.cloudflare.com/hyperdrive/examples/connect-to-postgres/postgres-drivers-and-libraries/prisma-orm/) · [Prisma 7 en Workers](https://www.prisma.io/docs/guides/v7/deployment/cloudflare-workers) · [Prisma 6 en Workers](https://www.prisma.io/docs/orm/v6/prisma-client/deployment/edge/deploy-to-cloudflare) · [Prisma 6.9 Query Compiler](https://www.prisma.io/blog/prisma-6-9-0-release.md)
- [Hyperdrive + Supabase](https://developers.cloudflare.com/hyperdrive/examples/connect-to-postgres/postgres-database-providers/supabase/) · [Supabase: pooling y límites](https://supabase.com/docs/guides/database/connecting-to-postgres/pooling-and-limits)
- [Containers GA (2026-04-13)](https://developers.cloudflare.com/changelog/post/2026-04-13-containers-sandbox-ga/) · [Precios de Containers](https://developers.cloudflare.com/containers/platform/pricing/)
- [PDFKit README (fuentes estándar)](https://cdn.jsdelivr.net/npm/pdfkit@0.21.0/README.md) · [PDFKit 0.20.2 CHANGELOG](https://unpkg.com/pdfkit@0.20.2/CHANGELOG.md)

Límites de esta evaluación: no se ejecutó ningún build de OpenNext ni ningún despliegue. Las afirmaciones `[Probable]` y `[Especulando]` sobre `register()`, PDFKit y `proxy.ts` deben confirmarse en el spike. No se leyó ningún secreto ni se escribe ninguno aquí.
