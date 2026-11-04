---
tags: [kelor-original-clothing, qa]
---

# QA: fix-cache-catalogo-y-pem

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]

- **Fecha**: 2026-11-02
- **Rama**: `fix/cache-catalogo-y-pem` (desde `origin/development` 1.3.5), sin commit, frontend 1.3.6
- **Patrón de referencia**: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - primera-carga-portada]]

## Veredicto: APROBADO (con 1 hallazgo menor y 1 limitación de la verificación)

## Tabla de verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| Claves públicas servidas vencidas hasta 10 min, un solo refresco por clave | `catalog-stale-while-revalidate.test.ts` (categoría y modelos por tipo) | OK |
| Refresco colgado se reemplaza a los 2 min | `catalog-stale-while-revalidate.test.ts` | OK |
| Claves con sesión no cambian | `catalog-stale-while-revalidate.test.ts` (casos de sesión) | OK |
| Un refresco en vuelo no reescribe la caché tras una invalidación | `catalog-stale-while-revalidate.test.ts` | OK |
| `warmPublicCatalogContent`: 4 categorías con más productos, `es`/`en`, secuencial | `catalog-warmup.test.ts` | OK |
| Keepalive lo llama en segundo plano sin hacer esperar al ping | `api/keepalive.test.ts` | OK |
| `*.pem`, `*.key`, `*.pfx` no versionados | `no-tracked-secrets.test.ts` | OK |
| `.gitignore` ignora `*.pem`, `*.key`, `*.pfx` | `no-tracked-secrets.test.ts` | OK |
| Filtro en "Prepare deploy bundle" y en `prepare-deploy.ps1` | `deploy-workflow.test.ts` | OK |
| `dev-https.mjs` y `dev:stable` usan `certificates/iis_express.pem` / `IIS_EXPRESS_CERT` | Revisión del diff (sin test dedicado) | OK, sin test |

## Mediciones y evidencias

1. **`npm run test:ci`**: 113 suites, 831 tests, 0 fallos (32 s). Coincide con lo reportado.
2. **Tests de A sin el parche**: con `productService.ts` y `route.ts` restaurados desde HEAD y `catalog-warmup.ts` retirado, los 3 archivos fallan (3 suites, 4 tests rojos; `catalog-warmup.test.ts` y `keepalive.test.ts` por "Cannot find module catalog-warmup"; 4 tests de `catalog-stale-while-revalidate` en rojo). Los 6 tests que siguen en verde son los que fijan comportamiento sin cambios (claves con sesión, ping existente). Archivos restaurados y comparados con `cmp` contra la copia: idénticos.
3. **Tests de B con mutaciones** (sin tocar el índice real):
   - `.pem` versionado, con una copia del índice (`GIT_INDEX_FILE`) y el blob de HEAD, sin objetos nuevos: `no-tracked-secrets` falla (recibe `iis_express.pem`).
   - Workflow sin la línea del filtro, vía `DEPLOY_YML_PATH`: `deploy-workflow` falla (1 de 17).
4. **Punto sospechoso del keepalive: confirmado por razonamiento.** Las dos `void Promise.resolve().then(...)` son independientes y ninguna espera a la otra, así que arrancan en el mismo ciclo de microtareas y corren a la vez. El comentario "tras la portada" es incorrecto. Matiz: la carga extra no se duplica. El catálogo es secuencial (una categoría a la vez, máx. 4 por idioma), así que añade como mucho una cadena concurrente a las llamadas en paralelo de la portada. La frecuencia sigue limitada por `MIN_UPSTREAM_GAP_MS` (30 s) y por las copias frescas (`warmPublicCatalogCategory` las omite).
5. **Standalone local** (puerto 3917, `BACKEND_TARGET=remotehost`, build de 2026-11-02 10:28 que incluye `warmPublicCatalog`):

   | Ruta | Estado | Tiempo |
   |---|---|---|
   | `/es` (1.ª) | 200 | 2,20 s |
   | `/es` (2.ª) | 200 | 0,86 s |
   | `/es/catalogo?categoria=blusas` (1.ª) | 200 | 0,95 s |
   | `/es/catalogo?categoria=blusas` (2.ª / 3.ª / a los 20 s) | 200 | 0,92 / 0,60 / 1,00 s |
   | `/api/keepalive` (1.ª) | 200 | 0,10 s |
   | `/api/keepalive` (2.ª) | 200 | 0,003 s |

   - El log del servidor no contiene errores. Solo muestra `[keepalive] inactivo: KEEPALIVE_URL no definida`, que es esperado en local.
   - Se detuvo solo el PID 40744 (el que escuchaba en 3917); el puerto quedó libre.
6. **Certificados en el paquete**: `.next/standalone` local SÍ contiene `iis_express.pem` y `certificates/*.pem`, porque el trazado de Next los arrastra desde el disco. Esto confirma por qué hace falta el filtro. El paquete de despliegue lo genera CI en "Prepare deploy bundle", y ahí `find deploy -type f ( -iname '*.pem' -o -iname '*.key' -o -iname '*.pfx' ) -delete` los elimina antes de empaquetar (cubierto por test). Además, en un checkout limpio de CI `iis_express.pem` ya no existe, porque sale del índice.
7. **`git status`**: `D  iis_express.pem` (borrado en el índice) y el archivo sigue en disco (`ls` lo muestra, 1088 B). `*.pem` en HEAD: solo `iis_express.pem`. README y `package.json` / `package-lock.json` en 1.3.6.

## Bugs

| # | Severidad | Descripción | Pasos / esperado vs obtenido |
|---|---|---|---|
| 1 | Menor | `app/api/keepalive/route.ts`: el calentamiento de portada y de catálogo se lanzan a la vez, y el comentario dice "tras la portada". | Leer `touchBackend`. Esperado: el catálogo arranca cuando termina la portada. Obtenido: los dos arrancan a la vez. Corrección sugerida: encadenar (`warmHome().then(warmCatalog)`) o corregir el comentario. No bloquea. |

## Limitaciones de la verificación

- **Hallazgo menor** (sin test dedicado): ningún test cubre `dev-https.mjs` ni el script `dev:stable`; solo se revisó el diff.
- **Limitación**: en el standalone local el HTML de `/es/catalogo?categoria=blusas` no mostró enlaces a productos. No se pudo confirmar contenido real (el backend remoto probablemente no es accesible desde aquí, sin credenciales). La segunda visita no fue más rápida que la primera (≈0,6-1,0 s), consistente con ese caso. El efecto real de la caché stale-while-revalidate del catálogo queda pendiente de medir en el entorno de test. La verificación local solo confirma 200, ausencia de errores y que el keepalive responde en milisegundos.
- No se midió el keepalive con `SERVER_API_BASE_URL` activa y el backend alcanzable.
