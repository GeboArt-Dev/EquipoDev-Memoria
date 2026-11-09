# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

CheckIn (checkin.com.do): PWA de asistencia, turnos y pre-nómina para pymes dominicanas. Código, comentarios, UI y commits en español.

**Next.js 16 tiene cambios de API respecto a versiones anteriores**: antes de escribir código de Next, leer la guía relevante en `node_modules/next/dist/docs/` (ver `AGENTS.md`). Ejemplos ya usados aquí: `src/proxy.ts` (antes `middleware.ts`), `refresh()` de `next/cache` en server actions, tipos globales `PageProps`/`LayoutProps` generados con `next typegen`.

## Comandos

```bash
npm install                 # postinstall corre prisma generate
npm run dev
npm test                    # vitest run (todas las pruebas)
npx vitest run src/lib/punch/evaluate.test.ts   # un archivo
npx vitest run -t "cedula"                      # por nombre de describe/it
npm run lint
npx next typegen && npx tsc --noEmit            # typecheck (typegen es obligatorio antes de tsc)
npm run build
npm run db:migrate          # prisma migrate dev (requiere DATABASE_URL y DIRECT_URL)
npm run db:seed             # demo: empresa `demo`, empleado 1001/PIN 1234, admin@demo.do/demo1234
```

CI (`.github/workflows/ci.yml`) corre en orden: `prisma generate` → `next typegen` → `tsc --noEmit` → `lint` → `test` → `build`, con env `DATABASE_URL`, `DIRECT_URL` y `SESSION_SECRET` ficticios (las pruebas no tocan la base). Reproducir esa secuencia antes de hacer push.

Variables necesarias: `DATABASE_URL` (Supabase pooler modo transacción, 6543), `DIRECT_URL` (pooler modo sesión, 5432, para migraciones), `SESSION_SECRET`. Plantilla en `.env.example`.

## Arquitectura

- **Multi-tenant por `companyId`**: toda tabla de negocio lo lleva y toda consulta debe filtrar por el `companyId` de la sesión, también al validar FKs recibidas del cliente (p. ej. `assertBranch` en `src/app/admin/empleados/actions.ts`). RLS está activo en Postgres sin políticas solo para cerrar la API pública de Supabase; la app usa el rol dueño y **no** está protegida por RLS, así que el filtro en código es la única barrera.
- **Auth propia** (`src/lib/auth/`): JWT con `jose` en cookie httpOnly; contraseñas y PIN con scrypt. Roles: `SUPER_ADMIN`, `ADMIN`, `HR`, `SUPERVISOR`, `EMPLOYEE`. `src/proxy.ts` solo redirige de forma optimista; la autorización real se repite en cada página, acción y ruta con `requireRole()` / `requireManager()` (`src/lib/auth/session.ts`). `SUPERVISOR` entra al panel pero no gestiona sucursales/empleados y solo ve su sucursal.
- **Dominio puro y testeable** en `src/lib/domain/` (geocerca Haversine, QR HMAC de kiosco por ventanas de 30 s, cálculo de horas/extras/nocturnas, nómina TSS/ISR) y `src/lib/punch/evaluate.ts` (reglas antifraude que devuelven `APPROVED` o `PENDING` + banderas). Las pruebas viven junto al código (`*.test.ts`). La lógica nueva de reglas va aquí, sin Prisma ni Next, y la capa de ruta/acción solo orquesta.
- **Parámetros legales RD** en `src/lib/domain/rd-rules.ts`: provisionales (validar con contador); `minCotizable` es un placeholder.
- **Marcaje**: `POST /api/punches` valida con zod, evalúa con `evaluatePunch` y es idempotente por `clientId` (la cola offline del cliente en `src/app/marcar/offline-queue.ts` reintenta). Selfie y verificación facial aún no están implementadas.
- **Panel admin** (`src/app/admin/`): server components + server actions (`actions.ts` con `"use server"`) que devuelven `FormState` (`src/app/admin/ui.ts`, que también tiene las clases Tailwind compartidas). Cada cambio administrativo se registra con `audit()` (`src/lib/admin/audit.ts`) dentro de la misma transacción; nunca registrar PIN ni hashes. `AuditLog` es solo-inserción. Validación de formularios (cédula, PIN, geocerca) en `src/lib/admin/validation.ts`.
- **Prisma**: cliente singleton en `src/lib/db.ts` (`server-only`). Migraciones en `prisma/migrations/`; las de RLS son SQL manual.

## Despliegue

GitHub Actions (`deploy.yml`) despliega a Netlify: push a `main` → producción (https://checkin-com-do.netlify.app) con la base de Supabase de producción; el preview `preview--` contra staging solo se lanza a mano (Run workflow sobre una rama) porque el dueño exige probar todo en local antes de gastar el plan gratuito de Netlify. Las migraciones (`prisma migrate deploy`) corren en un paso propio antes del build, así que un preview con migración la aplica a staging. Local: `docker compose up -d` + `.env.example`. Workflow manual "Crear empresa" (`scripts/create-company.ts`) crea tenant + admin. Detalle en `docs/DESPLIEGUE.md`.

## Convenciones del repo

- Actualizar la tabla "Estructura" y la lista "Estado" del `README.md` al terminar cada trabajo.
