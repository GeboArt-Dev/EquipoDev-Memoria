---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: APROBADO
fecha: 2026-11-03
---

# QA: service token de Cloudflare Access en el BFF (frontend 1.4.2)

Proyecto: [[KOC]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-tras-restablecer-clave|Fix - login-tras-restablecer-clave]]

- **Rama:** `fix/bff-cloudflare-access-headers` (frontend, desde `origin/development` 5763c9b). Sin commit.
- **Archivos:**
  - `src/server/legacy-upstream.ts`
  - `__tests__/server/legacy-upstream-cloudflare-access.test.ts` (nuevo)
  - `README.md`, `package.json`, `package-lock.json` (1.4.1 → 1.4.2)

## Test de regresión
- Sin el parche: **2 fallos de 4**. `postLegacyForm` (login) y el origen `SERVER_API_BASE_URL` no envían `CF-Access-Client-Id/Secret`.
- Con el parche: 4/4. También se verifica que el token no se envía a otro host ni a un dominio con el mismo prefijo (`backend.test.atacante.example`).

## Suite y checks locales (los del pipeline)
- `npx jest`: 132 suites, **981/981**.
- `npm run typecheck` (`tsc --noEmit`): sin errores.
- `eslint` sobre los archivos cambiados: sin errores.
- `npm run build`: OK.

## Límites
- No se probó contra la nube: requiere desplegar en `development`.
- **Prueba manual tras el despliegue:** login en tiendafrontendtest (debe pedir el OTP) y `/api/legacy/health` con 200.
- **Requisito:** que el pool IIS del frontend tenga `CF_ACCESS_CLIENT_ID` y `CF_ACCESS_CLIENT_SECRET`. Ya los usa el proxy `/api/legacy`, que funciona, así que existen.

**Veredicto: APROBADO.**
