---
tags: [kelor-original-clothing, revision]
---

# Revisión: fix-cache-formato-imagen-lcp-movil (frontend 1.3.1)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada|ADR 015]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-formato-imagen-lcp-movil|QA - fix-cache-formato-imagen-lcp-movil]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cache-formato-imagen-lcp-movil|Fix - cache-formato-imagen-lcp-movil]]

- **Fecha**: 2026-10-30
- **Rama**: `fix/cache-formato-imagen-lcp-movil` (frontend), sin commit
- **Veredicto**: **APROBADO**, 0 bloqueantes y 3 menores.
- Nota guardada por el orquestador: el code-reviewer es de solo lectura.

## Hallazgos y estado

| ID | Severidad | Hallazgo | Estado |
|---|---|---|---|
| M-1 | Menor | `__tests__/lib/next-image-accept.test.ts` usa la API privada `ImageOptimizerCache.validateParams` y el protocolo interno `x-middleware-request-*`; una actualización menor de Next puede romperlo (fallo ruidoso, no falso verde). | Aceptado. Revisar al actualizar Next; si se rompe, quedarse con la aserción sobre `x-middleware-request-accept` y el smoke en standalone. |
| M-2 | Menor | La aserción `not.toBe(NEXT_IMAGE_ACCEPT)` (líneas 100-106) es débil para rutas que no son imagen. | Opcional: comprobar que `x-middleware-override-headers` no contiene `accept`. |
| M-3 | Menor | "Versión actual del frontend" (README:236) sigue bajo la sección de ADR 016. | Opcional: moverla a un bloque común. |

## Comprobado por el reviewer
- Early-return seguro: `/_next/image` quedaba antes fuera del matcher; para el resto de rutas el orden no cambia.
- Matcher acotado: `"/_next/image"` literal; `/_next/static`, `/api` y `favicon.ico` siguen excluidos.
- Sin manipulación vía cabeceras: el `Accept` se fija con `headers.set`; Next 16.3.5 descarta las cabeceras internas `x-middleware-*` entrantes.
- OWASP y secretos: sin entradas nuevas sin validar, `remotePatterns` sin cambios, sin secretos.
- Versión 1.3.1 coherente; ADR 015 = v1.2.1 según `git show 6831a08:package.json`.
- 13/13 tests nuevos, eslint y `tsc --noEmit` sin errores.

## Pendiente operativo
- Tras desplegar: purgar `/_next/image*` en Cloudflare y volver a lanzar `npm run warm:images`.
