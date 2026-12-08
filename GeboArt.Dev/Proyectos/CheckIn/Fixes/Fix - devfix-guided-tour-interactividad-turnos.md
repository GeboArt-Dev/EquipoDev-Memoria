---
tags: [CheckIn, fix]
proyecto: CheckIn
fecha: 2026-11-28
estado: APROBADO
version: 0.3.1
---
# Fix — Interactividad del Tour Guiado, Filas Clicables en `/admin/turnos` y Seed Demo Mínimo (0.3.1)

- **Proyecto**: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
- **Certificación QA**: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-guided-tour-interactividad-turnos|QA - devfix-guided-tour-interactividad-turnos (APROBADO)]]
- **Code Review**: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-guided-tour-interactividad-turnos|CR - devfix-guided-tour-interactividad-turnos (LISTO PARA MERGE)]]
- **Versión**: 0.3.0 → **0.3.1** (parche SemVer; `package.json`, `package-lock.json` raíz y README).
- **Fix previo relacionado**: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-guided-tour-practicar-sin-guardar|QA - practicar sin guardar]]

## 1. Análisis de Causa Raíz (RCA)
1. El tour guiado resaltaba el elemento pero no permitía interacción real fiable: el `MutationObserver` del overlay se re-disparaba con las mutaciones del propio tutorial (bucle de re-medición y `scrollIntoView` repetido), el cálculo de coordenadas ignoraba la propiedad `translate` de Tailwind CSS v4 en `dialog[open]` y el modo práctica podía ejecutar acciones mutantes (clics en botones de cálculo/submit y peticiones `fetch`).
2. El diálogo de celebración al finalizar la práctica quedaba oculto tras un `<dialog open>` en top-layer.
3. En `/admin/turnos` las filas de colaboradores no abrían el modal de detalle al pulsarlas, bloqueando el paso guiado correspondiente.
4. La base demo autoaprovisionada (ADR 037) no incluía colaborador ni plantillas de turnos, por lo que el tour de turnos no tenía datos que mostrar.

## 2. Cambios por archivo
- `src/components/ui/guided-tour/guided-tour-spotlight.tsx`: lista blanca `SAFE_NAVIGATION_SELECTORS` para auto-click en "Siguiente" (sin disparar selectores de mutación en práctica), detección de `translate` en el contexto contenedor, `scrollIntoView` una sola vez por paso, avance tras clic real y filtrado de mutaciones `data-tour-internal="true"`.
- `src/components/ui/guided-tour/guided-tour-overlay.tsx`: exporta `TargetRect`, `rectsAreEqual` (tolerancia < 1 px) e `isTourInternalMutation`; reintentos de medición, `MutationObserver` que ignora nodos internos, prop `overrideRect` y marca `data-tour-internal`.
- `src/components/ui/guided-tour/guided-tour-practice-banner.tsx`: intercepta `window.fetch` en práctica (bloquea POST/PUT/PATCH/DELETE con respuesta simulada, permite GET y endpoints inocuos) y lo restaura al desmontar; el modal de celebración se monta por portal sobre `dialog[open]`.
- `src/app/admin/turnos/collaborators-shifts-table.tsx`: clic en la fila abre el modal en modo `view`, excluyendo checkbox, label, botones y enlaces; `cursor-pointer`.
- `src/lib/db/db-resilience-seed.ts`: `seedMinimalResilience` siembra además el colaborador demo Ana Pérez (código 1001) y 3 plantillas de turnos si faltan, sin duplicar ni sembrar en empresas no demo.
- `README.md`: sección de capacidades del devfix, tabla de funciones actualizada y versión 0.3.1.

## 3. Pruebas de Regresión y Verificación
- `tests/qa-adr023-guided-tour-extended.test.tsx` (35 tests; CA-08 a CA-10 y hallazgos CR-01 a CR-03) y `tests/db-bootstrap.test.ts` (21 tests; CA-11).
- Suite focalizada: 116/116. Suite completa: 197 archivos, 2.934 tests en verde, 43 omitidos. `test:flight` 5/5. `tsc --noEmit` sin errores.

## Ronda 2 - Bloqueos de release
Origen: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Verificacion-Release-0-3-1]] (RECHAZADO por B-1 y B-2).

### B-1 (Bloqueante) - build falla en `/admin/colaboradores/[id]`
- RCA: `TourProvider` (`src/lib/guided-tour/tour-store.tsx`) llamaba `usePathname()` directamente. Con `cacheComponents: true`, en rutas con parámetro dinámico no cubierto por `generateStaticParams` el pathname no se resuelve en prerender y el hook suspende; el layout `/admin` montaba el proveedor, que envuelve todo el contenido, sin `<Suspense>`, lo que causó CLIENT_HOOK_DYNAMIC.
- Preexistente en HEAD: sí. `tour-store.tsx`, `admin-tour-wrapper.tsx` y `admin/layout.tsx` no están en el diff sin commit; se razonó desde el código, sin worktree.
- Corrección: `usePathname()` se aisló en un componente `PathnameReporter` dentro de su propio `<Suspense fallback={null}>` dentro de `TourProvider`; informa la ruta por callback y el resto del árbol no se bloquea. Un intento previo (Suspense con `fallback={children}` en el wrapper) se descartó porque expuso páginas dinámicas fuera de Suspense.
- Efecto en comportamiento: la ruta se conoce tras el primer efecto en cliente, no en el primer render; el tutorial resuelve el mismo tour y `initialPathname` sigue siendo síncrono.
- Hallazgo adicional que bloqueaba el build (preexistente): `src/app/admin/cortes/page.tsx` leía la sesión (cookies) fuera de `<Suspense>`. Se extrajo el contenido a `DailyCutsContent` y la página lo envuelve con `<Suspense>` y `Spinner`, patrón de `puestos`.

### B-2 (Mayor) - errores de lint nuevos
- `guided-tour-practice-banner.tsx`: el portal de celebración se calcula en render (`document.querySelector("dialog[open]")` solo si `showCelebration`) en vez de `useState` más effect.
- `guided-tour-spotlight.tsx`: `nextStepRef` se actualiza en un effect; el reinicio de `portalContainer`, `overlayRect` y `elementFound` al desactivarse el tour pasa de effect a ajuste de estado durante el render.
- `tests/qa-adr023-guided-tour-extended.test.tsx`: 23 `any` sustituidos por interfaces `FakeDomNode`, `FakeDomDocument` y `FakeEvent` y helpers `must` y `asEl`. Sin `eslint-disable`.
- Fuera de alcance (preexistentes): `guided-tour-overlay.tsx:69` y 2 errores `set-state-in-effect` en `tour-store.tsx`.

### Resultados
- `npx eslint` sobre los 3 archivos de B-2: 0 errores.
- `npx tsc --noEmit`: exit 0.
- `npm test`: exit 0; 197 archivos, 2.934 tests en verde (43 omitidos); Flight 5/5.
- `npm run build`: exit 0.

### Nota de seguridad (informativa, sin cambios)
`DEFAULT_ADMIN_PASSWORD` en `db-resilience-seed.ts` ya existía en HEAD; el diff solo movió la resolución de `adminPassword` fuera del `try`. Se usa si faltan `INITIAL_ADMIN_PASSWORD` y `ADMIN_INITIAL_PASSWORD`, sin condicionar por NODE_ENV.

## Ronda 3 - Seguridad del sembrado

Origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Release-0-3-1]] (B-1, B-2, m-1). Archivos: `src/lib/db/db-resilience-seed.ts`, `src/lib/guided-tour/tour-store.tsx`, `.env.example`, `tests/db-bootstrap.test.ts`.

- **B-1**: con `NODE_ENV=production` nunca se usa `DEFAULT_ADMIN_PASSWORD`. La contraseña sale de `options.adminPassword`, `INITIAL_ADMIN_PASSWORD` o `ADMIN_INITIAL_PASSWORD`. Si la base está vacía y no hay ninguna, se omite todo el sembrado (empresa, sucursal, usuario) y se devuelve `seeded: false` con `reason`, más un `console.warn` sin valores. Fuera de producción se conserva el valor local. `.env.example` documenta `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD`. Los tipos de `db-bootstrap.ts` no cambian.
- **B-2**: Ana Pérez (con su periodo de servicio) y las plantillas demo no se crean en producción, ni en el sembrado inicial ni en la rama de completado (que ni siquiera consulta la empresa). Fuera de producción se mantiene CA-11. Además, la rama de completado solo actúa sobre la empresa creada por el sembrador: exige que el administrador inicial (mismo email efectivo) pertenezca a la empresa con slug `demo`. Sin migraciones: el esquema no tiene un indicador `isDemo`; el criterio es heurístico y la garantía firme en producción es la exclusión por `NODE_ENV`.
- **m-1**: `openModal` no abre el modal si no hay `tourId` y la ruta activa sigue vacía.

Tests nuevos (6, en `tests/db-bootstrap.test.ts`, `process.env` restaurado en `afterEach`): producción sin variable, producción con variable, contraseña vacía en producción, completado en producción, slug `demo` ajeno fuera de producción y CA-11.

Resultados: `tsc` exit 0; eslint sin errores nuevos (los 2 de `tour-store.tsx` y el `any` de la prueba son previos); `npm test` 2.940 verdes (43 omitidos) y Flight 5/5; `npm run build` exit 0.
