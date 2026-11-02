---
tipo: revision
fecha: 2026-10-30
tags: [kelor-original-clothing, revision]
---

# Revisión - fix-automatizar-post-despliegue

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]
QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-automatizar-post-despliegue]]

Repo `frontend`, rama `fix/automatizar-post-despliegue`, sin commit, v1.3.4. Flujo /fix. Diff contra `origin/development` y archivos sin seguimiento.

## Alcance

- `.github/workflows/deploy.yml`.
- `scripts/post-deploy.mjs` y `scripts/lib/post-deploy-core.cjs`.
- `__tests__/config/deploy-workflow.test.ts` y `__tests__/scripts/post-deploy-core.test.ts`.
- `js-yaml` 4.3.2 en devDependencies.
- README, README.TECNICO y versión 1.3.4.

## Evidencia

- `npx jest` sobre las 2 suites nuevas: 49 tests, todos en verde.
- `git count-objects`: unos 385 MB de packs y 642 commits (local).
- No se ejecutó el workflow, ni el FTP, ni la API de Cloudflare, ni se leyó `.env`.

## Puntos críticos sin defecto

- **Inyección:** ningún `run:` interpola `${{ }}`. `LOG_NAME` se valida con una expresión regular antes de entrar en lftp. `CLEAN_CACHE_CMD` es un literal.
- **`CF_API_TOKEN`:** solo va en la cabecera. Los errores de Cloudflare se recortan a código y mensaje. No hay `set -x`.
- **Validaciones:** `SITE_URL` exige https y sin credenciales. `CF_ZONE_ID` debe ser hexadecimal de 32 caracteres.
- **`purge_everything`:** no hay ninguna ruta que lleve a él. La purga es por prefijo y, si no se acepta, por host.
- **SSRF:** no hay. Las peticiones van solo a `origin`, las imágenes pasan por la lista de hosts permitidos y no se siguen redirecciones.
- **`app_offline`:** el borrado de la caché va tras el mirror y antes de quitar `app_offline`, en la misma sesión. Los pasos posteriores usan `continue-on-error` y `timeout-minutes`, así que no disparan el rollback.
- **SHA nulo, malformado o inexistente:** se limpia por precaución.

## Hallazgos (ronda 1)

| Severidad | Ubicación | Hallazgo | Solución |
|---|---|---|---|
| Mayor | `deploy.yml:190`, `:324` | No se ha comprobado que `--exclude-glob .next/cache/**` cubra los subniveles: lftp usa `FNM_PATHNAME` y `**` se comporta como `*`. Si no los cubre, el mirror sigue borrando la caché. | Usar `--exclude '^\.next/cache/'` o verificarlo con `cls` en el primer despliegue. |
| Mayor | `deploy.yml:38` | `fetch-depth: 0` clona todo el historial (unos 385 MB) solo para hacer un diff. | Checkout superficial y `git fetch --depth=1 origin "$BEFORE_SHA"`. |
| Menor | `post-deploy.mjs:123-127` | La purga alternativa por host vacía la caché de todo el host de producción. | Aceptable y documentado; opción: en producción, solo avisar. |
| Menor | `post-deploy.mjs:235` | Se imprimen hasta 10 líneas de `node.log` (200 caracteres cada una), con posible filtración. | Imprimir solo el patrón y el número de línea, o enmascarar. |
| Menor | `deploy.yml:227` | `Validar SITE_URL` no tiene `continue-on-error`. | Añadir `continue-on-error: true` y `timeout-minutes: 1`. |
| Menor | `deploy.yml:176,192` | El `rm -r` por FTP alarga la ventana de `app_offline` y su exposición a `cancel-in-progress`. | Documentarlo, o renombrar la carpeta y borrarla después. |

## Pendiente de verificar en el primer despliegue real

- Que `.next/cache/images` sobrevive al mirror.
- La salida de `cls -1 logs` en el servidor.
- Los permisos del token de Cloudflare y si el plan acepta `prefixes`.

## Veredicto

**APROBADO**: 0 hallazgos bloqueantes. El orquestador devuelve los 2 Mayores y los menores de `post-deploy.mjs:235` y `deploy.yml:227` al dev antes del merge.

## Ronda 2 — Veredicto: APROBADO

Revisión de la ronda 3 del dev. 2 suites nuevas: 52 tests en verde. Regex `^\.next/cache/` probada con `grep -E` (coincide con `.next/cache/…`; no con `.next/static/`, `.next/server/`, `.next/BUILD_ID`, `.next/cache-x/` ni `x/.next/cache/`). Fetch superficial simulado con un clon `--depth=1`: `git fetch --no-tags --depth=1 origin <before>` y el diff funcionan.

| Severidad | Hallazgo | Estado |
|---|---|---|
| Mayor | `--exclude-glob .next/cache/**` no cubre subniveles | Resuelto: `--exclude '^\.next/cache/'` en ambos mirrors (`deploy.yml:187`, `:323`); el test prohíbe el glob. |
| Mayor | `fetch-depth: 0` | Resuelto: checkout superficial + fetch del commit anterior sin shell (`post-deploy.mjs:52`); si falla, limpia. |
| Menor | Fallback de purga por host en producción | Documentado (README §5). |
| Menor | `node.log` impreso en claro | Resuelto: solo `{line, pattern}`. |
| Menor | `Validar SITE_URL` sin `continue-on-error` | Resuelto. |
| Menor | Ventana de `app_offline` vs `cancel-in-progress` | Documentado (README §5). |

Escape de la regex correcto en YAML y heredoc. Sin hallazgos nuevos.

### Pendiente de verificar en el primer despliegue real
- Que `.next/cache/images` sobrevive al mirror con lftp real.
- La salida de `cls -1 logs` en el servidor.
- Permisos del token de Cloudflare y si el plan acepta `prefixes`.

**LISTO PARA MERGE**
