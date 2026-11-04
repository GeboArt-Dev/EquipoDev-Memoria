---
tags: [kelor-original-clothing, revision]
---

# Revisión - fix-cache-catalogo-y-pem (frontend 1.3.6)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-catalogo-y-pem|QA - fix-cache-catalogo-y-pem]] · Patrón: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - primera-carga-portada|Fix - primera-carga-portada]]

- **Fecha**: 2026-11-02. Rama `fix/cache-catalogo-y-pem` (frontend), sin commit, contra `origin/development` (1.3.5). Revisión hecha por el subagente `code-reviewer`.
- **Evidencia del reviewer**: 5 suites del fix en verde (41 tests) y `tsc --noEmit` sin errores. `test:ci`, lint y react-doctor según el dev y el QA (el QA cuenta 831 tests y el dev 833 tras la ronda 2 del keepalive).

## Ronda 1 — APROBADO (0 bloqueantes, 1 mayor, 8 menores)

| Severidad | Hallazgo | Solución | Estado |
|---|---|---|---|
| Mayor | `productService.ts:1364`: la categoría con `forceFresh` fuerza también los modelos, cuya clave no depende del idioma. El calentamiento `es` y `en` pide dos veces `fetchCatalogoActivosPorTipo` por categoría y TTL, sin pasar por el refresco único de `models:`. | Forzar los modelos solo si su copia no está fresca; test de una sola llamada. | Devuelto al dev |
| Menor | `deploy.yml:313`: el rollback publica el artefacto estable anterior, que aún tiene `iis_express.pem`. | Mismo `find ... -delete` sobre `rollback_extract/deploy`. | Devuelto al dev |
| Menor | `prepare-deploy.ps1:51`: `Get-ChildItem` sin `-Force` no ve los ocultos. | Añadir `-Force`. | Devuelto al dev |
| Menor | `no-tracked-secrets.test.ts:9`: la búsqueda distingue mayúsculas. | `:(icase)*.pem` / `.key` / `.pfx`. | Devuelto al dev |
| Menor | `dev-https.mjs:70`: `IIS_EXPRESS_CERT` no se valida y se concatena en el bundle de CA (solo desarrollo; no imprime contenido). | `path.resolve` y `X509Certificate`; omitir si contiene `PRIVATE KEY`. | Devuelto al dev |
| Menor | `productService.ts:1362-1366`: la carga síncrona usa modelos vencidos (≤10 min) y guarda el resultado como fresco; stock de hasta ~22 min. Los precios los cubre el cambio de versión. | Heredar `storedAt` del modelo. | Devuelto al dev |
| Menor | `catalog-warmup.ts:22`: solo calienta la moneda por defecto; con otra `KELOR_CURRENCY` o con `KELOR_CCC` no hay beneficio. | Documentarlo. | Documentado en el fix |
| Menor (previo) | Las claves de caché de catálogo dependen de cookies sin lista blanca y no hay desalojo. El diff no lo agrava. | Lista blanca de monedas y LRU en otro fix. | Pendiente (otro fix) |
| Menor | `iis_express.pem` sigue en el historial de git (1088 B, no se abrió; parece un certificado público). | El dueño confirma que no hay `PRIVATE KEY`; si la hay, rotar. | Pendiente del dueño |

## Verificado sin defectos
- Las claves con sesión nunca usan copia vencida ni comparten entrada con las públicas.
- El contador de generación se captura antes del primer `await` y bloquea la escritura de un refresco anterior a una invalidación, también la que provoca el cambio de versión de precios.
- Las entradas en vuelo se limpian por identidad; una colgada se reemplaza a los 2 min.
- `forceFresh` solo lo usan el refresco y el calentamiento, ambos con un solo refresco por clave.
- Keepalive: la cadena portada → catálogo no bloquea el ping y no propaga errores (menor del QA resuelto).
- Carga peor caso por ping: ≤18 llamadas en secuencia, más la portada; ~8-16 cada 2 min sin visitas (4-12 con el arreglo del Mayor).
- Filtro del paquete: `find -iname` sobre todo `deploy/`, antes de `tar` y del artefacto; `-print` solo rutas.
- `.gitignore` sin falsos positivos. Borrar el `.pem` del servidor es deseable: ni producción ni `web.config` lo usan.
- Sin secretos en el diff.

## Reparto en dos commits
- **Commit 1 (A)**: `src/services/productService.ts`, `src/services/catalog-warmup.ts`, `app/api/keepalive/route.ts`, `__tests__/services/catalog-stale-while-revalidate.test.ts`, `__tests__/services/catalog-warmup.test.ts`, `__tests__/api/keepalive.test.ts`. Con `git commit -- <rutas>` para no arrastrar la baja del `.pem`, ya preparada en el índice.
- **Commit 2 (B y versión)**: `iis_express.pem` (baja), `.gitignore`, `.github/workflows/deploy.yml`, `scripts/prepare-deploy.ps1`, `scripts/dev-https.mjs`, `README.TECNICO.md`, `__tests__/config/deploy-workflow.test.ts`, `__tests__/config/no-tracked-secrets.test.ts`, `package.json`, `package-lock.json`, `README.md`.
- Estado intermedio válido: ningún test de A depende de B.

## Ronda 2 — Veredicto: APROBADO

- **Fecha**: 2026-11-02. Evidencia del reviewer: 6 suites tocadas en verde (48 tests), `tsc --noEmit` y `eslint` de los archivos tocados sin errores. `test:ci` (114 suites / 840 tests), build y react-doctor 100/100 según el dev.
- **Resueltos**: Mayor (`forceModels` solo fuerza si la copia de modelos caducó; test de una sola llamada para `es` y `en`); antigüedad heredada con `Math.min`; rollback con `find ... -delete` entre `tar -xzf` y `mirror` (test del orden); `-Force` en `prepare-deploy.ps1`; `:(icase)` en `no-tracked-secrets`; `dev-https.mjs` con `path.resolve` y `scripts/lib/dev-cert-core.cjs` (omite con aviso sin contenido; test con certificado público de prueba, verificado con grep).
- **Nuevos menores**: M-1 `productService.ts:1366` (antigüedad calculada antes de la carga, conservadora) y M-2 `dev-cert-core.test.ts:33` (literal falso `BEGIN PRIVATE KEY` que puede disparar la push protection). Devueltos al dev antes del commit.
- **Siguen abiertos**: moneda del calentamiento; claves de caché sin desalojo (previo); historial del `.pem`, pendiente de que el dueño confirme que no contiene clave privada.
- **Reparto**: commit A con los 6 archivos de caché y keepalive (`git commit -- <rutas>`); commit B con certificado, `dev-cert-core` (script y test), `package.json` entero, `package-lock.json` y `README.md`.

> Actualización 2026-11-02: el dueño confirma que `iis_express.pem` solo contiene un certificado público (sin `PRIVATE KEY`). No hace falta rotarlo; la purga del historial queda como opcional y no recomendada.
