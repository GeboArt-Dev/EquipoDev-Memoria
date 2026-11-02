---
tags: [kelor-original-clothing, qa]
---

# QA - fix-primera-carga-portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · Diagnóstico: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - pool iis compartido se duerme|Aprendizaje - pool iis compartido se duerme]]

- **Fecha**: 2026-11-01
- **Rama**: `fix/primera-carga-portada` (frontend, desde `origin/development` 1.3.4), sin commit. Versión 1.3.5.
- **Modo**: flujo `/dev` en hilo único (los subagentes de `tete360` declaran herramientas incompatibles y los de `equipo-dev` no estaban cargados en la sesión).

## Veredicto: APROBADO

## Comprobaciones
| Comprobación | Resultado |
|---|---|
| `npm run test:ci` | 110 suites, 814 tests, 0 fallos |
| `npm run lint` | 0 errores (3 avisos que ya existían) |
| `npm run typecheck` | sin errores |
| `npm run build` | OK, 33 páginas |
| Test portada (`__tests__/app/home-page-streaming.test.tsx`) | Con `getHomeContent` sin resolver, la página devuelve el banner y deja ≥2 `<Suspense>`. Con la `page.tsx` anterior: "timeout" (falla). |
| Test paralelo (`__tests__/services/home-parallel-fetch.test.ts`) | Más vendidos, recientes y recomendados se piden con `/api/public/home` aún pendiente. Con el `home.ts` anterior falla. |
| Test 404 (`__tests__/services/no-remote-menu-i18n.test.ts`) | `getMenu` y `getDictionary` no piden `api/public/menu` ni `api/public/i18n`; el diccionario conserva `tour`. Con el código anterior fallan 2/2. |
| Tests `node.log` (`post-deploy-core.test.ts`, `deploy-workflow.test.ts`) | Elige por fecha del FTP con los nombres reales (`node.log_68116_202611193156.log` gana); con el código anterior fallan 5. |
| Standalone local (puerto 3961, `BACKEND_TARGET=remotehost`) | `/es` 200 con 3 límites de streaming (`<template id="B:…">`) y 2 segmentos diferidos; `/` 307; catálogo 200; `/api/keepalive` 200; sin errores en el log del servidor. Proceso detenido. |

## Límites
- En local el backend responde 401 (Cloudflare Access sin credenciales), así que no se midió el efecto real sobre los ~11 s. Hay que medirlo en test tras desplegar: el banner debe aparecer en ~1 s y las secciones llegar después.
- `cls -1 --date --time-style=%Y%m%d%H%M%S` no se probó con lftp real; se verá en el paso "Revisar node.log" del primer despliegue.
- No cambia la duración de las consultas lentas del backend (`TIENDA_PRODUCTO_BUSCAR_WEB` y similares); solo dejan de bloquear la parte superior de la portada.

## Ronda 2 (tras la revisión)
La revisión pidió quitar el `<Suspense fallback={null}>` de las categorías (salto de diseño al llegar los datos). Ahora categorías y secciones van en un único `<Suspense>` con `HomeSectionsSkeleton`; el test de la portada exige que ningún límite quede sin ese esqueleto. Resultado: 110 suites / 814 tests en verde, lint 0 errores, build OK; standalone (puerto 3962) con `/es` 200, 2 límites de streaming y el esqueleto por delante, catálogo y `/api/keepalive` 200, sin errores. Veredicto: **APROBADO**.

## Ronda 3 — caché de la portada y keepalive (2026-11-02)
Cambios: copia de la portada pública servida al instante y refrescada en segundo plano (60 s frescos, hasta 10 min servible, refresco único por clave y reemplazo de refrescos colgados a los 2 min); `/api/keepalive` calienta `es` y `en` en segundo plano en cada ping (límite de 30 s); se elimina `resolveTourDictionary`.
- Tests nuevos: `__tests__/services/home-stale-while-revalidate.test.ts` (4) y 3 casos en `__tests__/api/keepalive.test.ts`. Con el código anterior fallan 5 de 10.
- `npm run test:ci`: 110 suites, 813 tests en verde (sale el test de `resolveTourDictionary`). Lint 0 errores, typecheck OK, build OK.
- Standalone (puerto 3963): `/api/keepalive` 200 en 0,15 s con calentamiento y 0,004 s dentro del límite; `/es` 200 (0,68 s y 0,50 s); catálogo 200; 0 errores. Proceso detenido.
- **Veredicto: APROBADO.** El efecto real (primera visita tras un rato) solo se puede medir en test tras desplegar.
