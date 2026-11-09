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
