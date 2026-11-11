---
tags: [checkin, fix, lint]
---
# Fix - lint-errores-preexistentes

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]

Resultado: `npm run lint` pasó de 4 errores a 0 errores (29 warnings, sin cambio). `tsc --noEmit` limpio. `vitest run`: 115 archivos, 1721 tests en verde. Sin `eslint-disable`.

## asistencia/page.tsx:80 (react-hooks/purity)
- Causa: `Date.now()` invocado durante el render del Server Component.
- Cambio: la consulta de marcajes de 24 h se movió a `countRecentPunches(scope)`, función async fuera del componente (mismo patrón que `load`).
- Verificación: lint sin error; suite completa verde; comportamiento idéntico.

## marcar/geo-radar.tsx:38 (set-state-in-effect)
- Causa: el efecto hacía `setStatus("NO_COORDS")` / `"UNAVAILABLE"` de forma síncrona.
- Cambio: `NO_COORDS` se deriva en render de `branch`; la disponibilidad de geolocalización se lee con `useSyncExternalStore` (snapshot de servidor `true`); el estado guardado solo contiene lo medido por el GPS.
- Verificación: `geo-radar.test.tsx` y suite completa en verde.

## command-palette.tsx:130 y :135 (set-state-in-effect)
- Causa: efectos que reiniciaban `selectedIndex` al cambiar `query` y `query`/`selectedIndex` al abrir.
- Cambio: `CommandPalette` devuelve null si está cerrado y monta `CommandPaletteContent`, que arranca con estado limpio al abrir; el reinicio del índice pasa al handler `updateQuery`; el efecto de foco queda solo en el montaje. L57-59 (trabajo Etapa 2) intactas.
- Verificación: lint sin error; suite completa verde.
