---
tags: [CheckIn, code-review]
tipo: revision-codigo
proyecto: "CheckIn"
fecha: "2026-12-08"
version: "0.3.1"
veredicto: "LISTO PARA MERGE"
---

# Code Review - Release 0.3.1 (ronda 2 de devfix-guided-tour-interactividad-turnos)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
Referencias: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - devfix-guided-tour-interactividad-turnos]] (sección Ronda 2) · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-guided-tour-interactividad-turnos]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Verificacion-Release-0-3-1]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 037 - Auto-Aprovisionamiento y Self-Healing de Base de Datos]]

> Nota persistida por el orquestador a partir del informe del code-reviewer (rol de solo lectura).

## Comprobaciones
- `npm test`: 197 archivos y 2.934 tests en verde (43 omitidos); Flight 5/5.
- `npx tsc --noEmit`: código de salida 0.
- `npx eslint` sobre los archivos cambiados: 3 errores `react-hooks/set-state-in-effect` anteriores a esta ronda (`guided-tour-overlay.tsx:69`, `tour-store.tsx:83`, `tour-store.tsx:95`).
- `npm run build`: lo ejecutó QA en paralelo (exit 0).

## Hallazgos

### Bloqueante
- **B-1** `src/lib/db/db-resilience-seed.ts:29,154-158`: si la base está vacía y faltan `INITIAL_ADMIN_PASSWORD` y `ADMIN_INITIAL_PASSWORD`, se crea un SUPER_ADMIN con la contraseña por defecto del código, sin comprobar `NODE_ENV`.
  - Se ejecuta en cada arranque: `src/instrumentation.ts` llama a `ensureDatabaseBootstrap` y `autoSeedIfEmpty` vale `true` por defecto.
  - `.env.example` no documenta las variables.
  - Contradice ADR 037, línea 254 (el valor por defecto solo debe aplicar en local).
  - El commit 9681417 aún no está en `main`, así que la 0.3.1 lo llevaría a producción por primera vez.
  - Impacto: toma de control total del sistema si la base de producción arranca vacía.
  - Solución: abortar el sembrado en producción si falta la variable, documentarla en `.env.example` y añadir un test para producción.
- **B-2** `src/lib/db/db-resilience-seed.ts:56-110,68,166-186`: se siembra a la colaboradora demo Ana Pérez (código 1001, PIN conocido) con un periodo de servicio activo, lo que permite iniciar sesión en `/marcar`.
  - La rama de completado se ejecuta en cada arranque para cualquier empresa con slug `demo`.
  - `/registro` asigna ese slug a un cliente real llamado "Demo" (`src/app/registro/actions.ts:57`).
  - Ese cliente recibiría una sucursal, plantillas y una empleada falsa que entra en nómina y TSS.
  - Queda fuera del alcance del ADR 037.
  - Solución: nunca sembrar datos demo en producción y añadir tests.

### Mayor
- Ninguno.

### Menor
- **m-1** `src/lib/guided-tour/tour-store.tsx:41-42`: la ruta está vacía hasta el efecto de `PathnameReporter`. Si se pulsa Ayuda en ese instante, el modal se abre sin tour y se cierra enseguida. Solución: en `openModal`, `if (!tourId && !activePath) return;`.
- **m-2** `guided-tour-practice-banner.tsx:108-111`: el contenedor del portal se busca durante el render. Si el `<dialog>` se cierra con la celebración abierta, la celebración puede quedar invisible hasta el siguiente render.
- **m-3**: 3 errores eslint `set-state-in-effect` anteriores a esta ronda; `npm run lint` falla si la integración continua lo ejecuta.
- **m-4** `guided-tour-spotlight.tsx`: verificado, sin defecto ni bucles de render.

## Verificado sin hallazgos
- `src/app/admin/cortes/page.tsx`: la autorización se mantiene (`getSession()` y `ADMIN_ROLES` dentro de `DailyCutsContent`, más `requireRole` en el layout).
- Versión 0.3.0 → 0.3.1 coherente.

## Veredicto ronda 2
**CAMBIOS REQUERIDOS**: B-1 y B-2 deben corregirse antes de salir a producción.

## Ronda 3

Referencia: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - devfix-guided-tour-interactividad-turnos]] (sección "Ronda 3 - Seguridad del sembrado").

### Comprobaciones
- `npx vitest run tests/db-bootstrap.test.ts`: 46 tests en verde.
- `npx tsc --noEmit`: código de salida 0.
- `npx eslint` sobre los archivos tocados: sin errores nuevos (`tour-store.tsx:83/:95` ya figuraba como m-3; `tests/db-bootstrap.test.ts:677` ya existía en HEAD).
- `npm run build`: lo valida QA en paralelo.

### Cierre de hallazgos de la ronda 2
- **B-1 cerrado**:
  - En producción `DEFAULT_ADMIN_PASSWORD` no se usa nunca, y una contraseña vacía ("") cuenta como ausente.
  - La guarda de `db-resilience-seed.ts:205-215` sale antes de cualquier upsert.
  - Los logs no incluyen la contraseña.
  - `.env.example` documenta las variables.
- **B-2 cerrado**:
  - El completado (`:170-173`) y el sembrado de empleado, periodo de servicio y plantillas (`:248-250`) están protegidos con `!isProduction`.
- **Heurística fuera de producción (`:176-181`): razonable**:
  - Solo completa la empresa `demo` si el admin del sembrador (email `@unique`) pertenece a ella.
  - Es idempotente.
- **`seeded:false` en el arranque: correcto**. Queda `READY_OK` en caché, sin bucles ni reintentos, y el arranque no se rompe.
- **m-1 cerrado** (`tour-store.tsx:101`).
- **Tests**: prueban lo que dicen y restauran `process.env`.
- **Sin regresiones** en lo ya aprobado.

### Hallazgos
- Bloqueante: ninguno.
- Mayor: ninguno.
- Menor:
  - **m-5** `db-resilience-seed.ts:155-160`: en producción se acepta cualquier contraseña no vacía (espacios, 1 carácter). Solución: aplicar `trim()` y exigir una longitud mínima de 12; si no la cumple, tratarla como ausente.
  - **m-6** `tests/db-bootstrap.test.ts`: falta el caso `INITIAL_ADMIN_PASSWORD=""` en el entorno, y falta comprobar el argumento de `user.count` en el test del slug ajeno.
  - **m-7** `db-resilience-seed.ts:217-245` (ya existía): en producción, si hay contraseña y solo uno de los contadores es 0, el upsert puede enlazar el admin a una empresa real con slug `demo`. Solución: en producción, sembrar solo si `companyCount === 0 && userCount === 0`.
  - **m-8** `db-bootstrap.ts:213-217`: el sembrado omitido no se distingue de `READY_OK`. Solución: propagar `seedSkippedReason`.

### Veredicto ronda 3
**LISTO PARA MERGE**, condicionado a que QA confirme el build en verde. m-5 a m-8 quedan para un próximo parche; m-5 es la recomendada antes del primer despliegue sobre una base de producción vacía.
