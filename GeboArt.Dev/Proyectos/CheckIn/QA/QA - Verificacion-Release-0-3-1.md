---
tags: [CheckIn, qa]
---
# QA - Verificación de release 0.3.1 (2026-12-08)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Árbol de trabajo en `development` con cambios sin commit del devfix guided-tour-interactividad-turnos y bump 0.3.0 a 0.3.1. Solo lectura: sin cambios de código, commit ni BD.

| # | Verificación | Resultado | Detalle |
|---|---|---|---|
| 1 | Scripts de package.json | OK | dev, build, start, lint (`eslint`), test (`vitest run && npm run test:flight`), test:flight, db:* |
| 2 | `npx tsc --noEmit` | OK | exit 0, sin errores |
| 3 | `npm run lint` | FALLO | exit 1: 283 problemas (163 errores, 120 avisos). Mayoría preexistente. El cambio sin commit AÑADE errores: practice-banner 0 a 1, spotlight 0 a 2 (setState en effect / refs en render, react-hooks), `tests/qa-adr023-guided-tour-extended.test.tsx` 0 a 23 (`no-explicit-any`). Base HEAD de esos archivos: 0 errores |
| 4 | `npm test` | OK | exit 0. Vitest: 197 archivos pasados (7 omitidos), 2.934 tests pasados (43 omitidos). Flight 2 archivos, 5/5. Igual a la referencia |
| 5 | `npm run build` | FALLO (código, no entorno) | Compila ("Compiled successfully") pero falla en prerender de `/admin/colaboradores/[id]`: `usePathname()` fuera de `<Suspense>` (CLIENT_HOOK_DYNAMIC) en `src/lib/guided-tour/tour-store.tsx:30` (TourProvider), usado desde `admin-tour-wrapper.tsx`. `tour-store.tsx` no está en el diff sin commit: es código ya commiteado. No se verificó contra HEAD limpio si el fallo preexiste. Aviso adicional: `db-migrator.ts` (`fs.readdir` dinámico) traza todo el proyecto |
| 6 | `prisma validate` y migraciones | OK | Schema válido. Árbol de trabajo sin cambios en `prisma/`. `main...HEAD` incluye 22 archivos (migraciones desde enable_rls hasta `20261119000000_add_disciplinary_notice`, schema, seeds): ya commiteadas en development, aún no están en main. Informativo: confirmar su aplicación en la BD de producción (no se tocó BD) |
| 7 | Coherencia de versión | OK | package.json 0.3.1, package-lock.json (raíz) 0.3.1, README 0.3.1 |
| 8 | Secretos en `git diff` | OK | Sin tokens, claves ni URLs con credenciales. Coincidencias benignas: `PRACTICE-MODE-PREVIEW` (token ficticio del tour), PIN "1234" en test, `INITIAL_ADMIN_PASSWORD` leído de env (con `DEFAULT_ADMIN_PASSWORD` por defecto en db-resilience-seed.ts: revisar que no sea valor real en producción) |

## Bugs
- B-1 (Bloqueante): `npm run build` falla en prerender de `/admin/colaboradores/[id]` por `usePathname()` sin Suspense en `tour-store.tsx`. Esperado: build exit 0. Obtenido: exit 1. Reproducir: `npm run build`.
- B-2 (Mayor): el diff introduce 3 errores de lint en código de producción (guided-tour-practice-banner, guided-tour-spotlight) y 23 en un test.

## Veredicto: RECHAZADO para producción
Typecheck, suite completa, Flight, Prisma, versión y secretos están OK; el build de producción falla por código (B-1) y no puede desplegarse. Devolver al dev: envolver `TourProvider` en Suspense (o equivalente) y corregir los errores de lint nuevos.

## Ronda 2 (2026-12-08)
Verificación independiente tras las correcciones B-1 y B-2 (ver [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - devfix-guided-tour-interactividad-turnos]], sección "Ronda 2"). Sin cambios de código, commit ni BD.

| # | Verificación | Exit | Resultado | Detalle |
|---|---|---|---|---|
| 1 | `npx tsc --noEmit` | 0 | OK | Sin errores |
| 2a | `npx eslint` sobre 9 archivos .ts/.tsx del diff vs HEAD | 1 | OK (sin regresión) | 4 errores totales, todos preexistentes con igual conteo en HEAD: overlay 1/1, tour-store 2/2, db-bootstrap.test 1/1 (+1 aviso igual). practice-banner, spotlight y qa-adr023 test: 0 errores (antes 1, 2, 23). cortes/page, collaborators-shifts-table, db-resilience-seed: 0 |
| 2b | `npm run lint` total | 1 (preexistente) | OK, baja | 257 problemas (137 errores, 120 avisos) vs 283 (163 errores) en ronda 1: -26 errores, avisos iguales |
| 3 | `npm test` | 0 | OK | 197 archivos pasados (7 omitidos), 2.934 tests (43 omitidos), Flight 2 archivos 5/5. Igual a la referencia |
| 4 | `npm run build` | 0 | OK | `/admin/colaboradores/[id]` y `/admin/cortes` (parcial/PPR) presentes en la tabla de rutas |
| 5 | Tutorial tras cambio en `TourProvider` | - | OK | Ver detalle abajo |
| 6 | `git diff` sin secretos | - | OK | Solo coincidencias benignas: token ficticio `PRACTICE-MODE-PREVIEW`, PIN "1234" en test. `DEFAULT_ADMIN_PASSWORD` preexistente en HEAD (nota informativa ya registrada) |

### Detalle del punto 5
- `prevPathRef` se conserva intacto; ahora compara `activePath = initialPathname || observedPathname`, donde `observedPathname` lo alimenta `PathnameReporter` (dentro de `<Suspense fallback={null}>`). Con `initialPathname` el reporter no se monta y el comportamiento es síncrono como antes.
- En producción (sin `initialPathname`) la primera ruta llega tras el primer efecto: transición "" a ruta real dispara `setActiveTour(getTourForPathname)` y no cierra nada porque el tour aún no está activo. Navegaciones posteriores cierran el tour activo/celebración/modal y resuelven el nuevo tour.
- Cobertura: `src/lib/guided-tour/tour-store.test.tsx` línea 318 "cierra el tour activo y actualiza activeTour cuando cambia la ruta" (usa `mockPathname` de `usePathname`, es decir, ejerce la ruta real de PathnameReporter); línea 189 "mantiene isActive === true al iniciar startTour('practice') y startTour('live') sin ser destruido por el efecto de ruta" (modo práctica/live); línea 231 celebración al completar práctica; `tests/qa-adr023-guided-tour-extended.test.tsx` línea 508 (práctica/live, celebración, cierre al cambiar de ruta, `initialPathname`), interceptor de fetch en práctica (1442) y no auto-click en botones de mutación en práctica (1338, 1384). Todos en verde.
- Observación menor (no bloqueante): `tour-store.tsx` conserva 2 errores `set-state-in-effect` y overlay 1, preexistentes en HEAD y fuera de alcance.

## Veredicto Ronda 2: APROBADO para producción
B-1 y B-2 resueltos: build exit 0 con ambas rutas presentes, tipos y suite completa en verde (2.934 tests, Flight 5/5), lint sin regresiones y con 26 errores menos, tutorial sin regresión funcional y sin secretos en el diff.

## Ronda 3 (2026-12-08)
Verificación independiente tras la corrección de seguridad del sembrado (B-1, B-2, m-1 del [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Release-0-3-1]]; ver [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - devfix-guided-tour-interactividad-turnos]], sección "Ronda 3"). Sin cambios de código, tests, commit ni BD. Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]].

| # | Verificación | Exit | Resultado | Detalle |
|---|---|---|---|---|
| 1 | `npx tsc --noEmit` | 0 | OK | Sin errores |
| 2 | eslint sobre 9 .ts/.tsx del diff vs copias de HEAD (`git show`, temporales borrados) | 1 (preexistente) | OK (sin regresión) | Errores trabajo/HEAD: overlay 1/1, tour-store 2/2, db-bootstrap.test 1/1 (+1 aviso igual); db-resilience-seed, practice-banner, spotlight, cortes, collaborators-shifts-table y qa-adr023: 0/0 |
| 3 | `npm test` | 0 | OK | 197 archivos pasados (7 omitidos), 2.940 tests (43 omitidos); Flight 2 archivos, 5/5 |
| 4 | `npm run build` | 0 | OK | Build completo |
| 5a | Producción sin contraseña: no se siembra nada | - | OK | `tests/db-bootstrap.test.ts` "B-1: en producción sin contraseña inicial omite todo el sembrado y registra warning sin valores" (company/user/branch/employee sin llamadas, `seeded:false`) y "B-1: en producción nunca usa la contraseña por defecto aunque se pase vacía" |
| 5b | Producción con contraseña: solo empresa, sucursal y admin | - | OK | "B-1: en producción con contraseña definida siembra empresa, sucursal y admin, sin empleado demo ni plantillas" |
| 5c | Producción: sin empleado demo ni plantillas, tampoco en rama de completado | - | OK | Test anterior (sembrado inicial) y "B-2: en producción la rama de completado no crea empleado ni plantillas" (ni consulta `company.findUnique`) |
| 5d | Empresa ajena con slug demo intacta | - | OK | "B-2: fuera de producción no completa una empresa con slug demo que no pertenece al sembrador" (exige admin inicial en la empresa) |
| 5e | CA-11 fuera de producción | - | OK | "CA-11: fuera de producción sigue sembrando Ana Pérez, ServicePeriod y 3 plantillas con contraseña por defecto" |
| 5f | La contraseña no se imprime ni registra | - | OK | Único `console.warn` en `db-resilience-seed.ts` (línea 207) solo nombra las variables, sin valores; test comprueba que no contiene "demo1234". `reason` también sin valores. Solo se persiste el hash |
| 6 | `.env.example` y README | - | OK | `.env.example` documenta `INITIAL_ADMIN_EMAIL=` e `INITIAL_ADMIN_PASSWORD=` vacíos con nota de obligatoriedad en producción. README y `package.json` en 0.3.1; fila de `seedMinimalResilience` y sección de cambios coherentes con el comportamiento |
| 7 | `git diff` sin secretos | - | OK | Solo coincidencias benignas: nombres de variables, token ficticio `PRACTICE-MODE-PREVIEW`, PIN "1234" y "Clave-Prod-Segura-9" (valor de prueba en test). `DEFAULT_ADMIN_PASSWORD` solo se usa fuera de producción |

Observaciones no bloqueantes: (a) la heurística de "empresa del sembrador" (admin inicial en la empresa `demo`) no es firme por no existir `isDemo`; la garantía en producción es la exclusión por `NODE_ENV`. (b) m-1 (`openModal` sin `tourId` y ruta vacía) está en el diff de `tour-store.tsx`; los 2 errores lint de ese archivo son preexistentes.

## Veredicto Ronda 3: APROBADO para producción
Los bloqueantes de seguridad del sembrado (sin contraseña por defecto en producción, sin datos demo en producción) están cubiertos por tests en verde, sin regresión de tipos, lint, suite (2.940, Flight 5/5) ni build, y sin secretos en el diff.
