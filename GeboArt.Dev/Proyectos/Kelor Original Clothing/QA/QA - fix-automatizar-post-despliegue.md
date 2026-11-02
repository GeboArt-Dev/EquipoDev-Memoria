---
tipo: qa
fecha: 2026-10-30
tags: [kelor-original-clothing, qa]
---

# QA - fix-automatizar-post-despliegue

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]

Repo `frontend`, rama `fix/automatizar-post-despliegue`, sin commit, v1.3.4. Flujo /fix: validación de regresiones.

## Tabla de verificación

| Criterio | Test / comprobación | Resultado |
|---|---|---|
| El mirror de despliegue no borra `.next/cache/**` (como el rollback) | `deploy-workflow.test.ts` (mirror y rollback excluyen `.next/cache/**`); falla contra `origin/development` | OK |
| `rm -r -f .next/cache/images` solo si se pide, tras el mirror y antes de quitar `app_offline` | `deploy-workflow.test.ts` + lectura manual | OK |
| Limpieza solo si cambian `next.config.js`, `proxy.ts` o `src/lib/image-accept.ts` (o SHA no comparable / forzado) | CLI `detect-image-config` con git real (ver mediciones) | OK |
| Purga de Cloudflare acotada, nunca `purge_everything` | Test del workflow + `buildPurgeBodies` | OK |
| Pasos posteriores no disparan rollback (`continue-on-error`, `timeout-minutes`) | Test del workflow + `actionlint` | OK |
| Ningún `run:` interpola `${{ }}` | Test del workflow + `grep` manual | OK |
| Rollback y `cancel-in-progress` intactos | Test + `git diff` (ningún hunk toca el rollback ni `concurrency`) | OK |
| Smoke: `/es`, `/api/keepalive`, WebP con `Accept: image/jpeg` | CLI `smoke` contra el sitio de test | OK |
| Calentamiento termina con `Fallidas: 0` | `npm run warm:images` contra el sitio de test | OK |
| `pickLatestNodeLog` elige por marca de tiempo | Nombres reales: elige `node.log_19776_20261030161147.log` | OK |
| Escaneo de `node.log` (build ausente, keepalive) | CLI `scan-log` con 3 logs de ejemplo | OK |
| README coincide con el workflow | Revisión manual (ver abajo) | OK |

## Mediciones

- `npm run test:ci`: 107 suites, 805 tests, todos en verde (28,3 s).
- `deploy-workflow.test.ts` contra el `deploy.yml` de `origin/development` (4e99d4e, copia en el scratchpad, vía `DEPLOY_YML_PATH`): 8 de 12 tests fallan, como se esperaba.
  - Fallan: exclusión del mirror, borrado condicional, purga por env, `continue-on-error`, calentamiento, `fetch-depth`, input `limpiar_cache_imagenes` y `SITE_URL`.
  - Pasan los 4 que ya se cumplían: parseo, sin `purge_everything`, sin interpolación y conservación de rollback/concurrencia.
- YAML: `actionlint` v1.7.12 (compilado con `go install` a un directorio del scratchpad, nada global) sin errores en el workflow nuevo, exit 0. No había `shellcheck`, así que los scripts bash no se analizaron. js-yaml 4.3.2 parsea el archivo en el propio test.
- Expresiones `if:` revisadas a mano: los 9 `if:` están bien formados. `valid == 'true'` gobierna calentamiento, comprobaciones y revisión del log. La purga añade `clear == 'true'`. El rollback sigue con `failure() && has_stable == 'true'`.
- `${{ }}` solo aparece en `env:`, `with:`, `if:`, `name:` y `group:`. Ningún `run:` lo interpola.
- ESLint sobre los 4 archivos nuevos: 0 problemas.
- CLI `detect-image-config` con git real (`EVENT_NAME=push`):

| Caso | Resultado |
|---|---|
| `6831a08^..6831a08` (toca `next.config.js`) | `clear=true` ("cambió la configuración de imágenes: next.config.js") |
| `HEAD~1..HEAD` (.env.production, README, package*.json, 1 test) | `clear=false` |
| SHA nulo (40 ceros), vacío o malformado | `clear=true` ("no hay commit anterior comparable") |
| SHA válido pero inexistente | git responde `bad object`, `clear=true`; el mensaje de git aparece en el log del paso, sin consecuencias |
| `HEAD_SHA` inválido | `clear=true` |
| `workflow_dispatch` sin forzar / forzado | `false` / `true` |

- `buildPurgeBodies`:
  - Acepta `https://host`, con `/` final o con ruta y query. Produce `{"prefixes":["<host>/_next/image"]}` y `{"hosts":["<host>"]}`.
  - Rechaza `http://`, `ftp://`, credenciales (`user:pw@`, `:pw@`), vacío, solo espacios, texto que no es URL y `https://`.
- CLI `site-url`: vacío, http y credenciales dan `valid=false` con aviso y exit 0. La URL correcta da `valid=true` y `origin`.
- `purge-cloudflare` sin credenciales: avisa y sale con 0.
- Comando desconocido: exit 2.
- `scan-log`:
  - Con `Could not find a production build` y `[keepalive] activo`: una línea de alerta, sin aviso de keepalive.
  - Con solo el error de build: alerta y aviso de keepalive ausente.
  - Con solo `[keepalive] activo`: "sin alertas".
  - También se probó con CRLF.
- Sitio de test (solo GET):
  - `wake`: HTTP 200 en el intento 1 (0,8 s).
  - `smoke`: las 3 comprobaciones OK (12,3 s).
  - `warm:images`: 17 páginas, 140 imágenes únicas, 420 peticiones, `OK: 420 | Fallidas: 0`. Cloudflare `HIT:400, MISS:20`. 26,9 s.

## Revisión README frente al workflow

Coincide en estos puntos:
- Orden de los 6 pasos.
- Exclusión de `.next/cache/**`.
- Archivos que disparan la limpieza y el input manual.
- Purga por prefijo con alternativa por host.
- Calentamiento sin `--strict` y con petición previa a `/es`.
- Comprobaciones, patrones del log y `continue-on-error`.
- Secretos y variables: `CF_API_TOKEN` como secreto, `CF_ZONE_ID` y `SITE_URL` como variables.
- Versión 1.3.4 en `package.json`, `package-lock.json` y README.
- `js-yaml` 4.3.2 en `package.json`.

La limitación del `cancel-in-progress` está documentada.

## Bugs encontrados

Ninguno bloqueante.

- Observación (baja, sin acción requerida): con un `BEFORE_SHA` válido pero ausente del historial, git imprime `fatal: bad object` en el log del paso. El resultado es correcto (se limpia) y el paso no falla.
- Observación (baja): `SITE_URL` con ruta o query se acepta y se reduce al origen. Es coherente con la documentación.
- Observación (informativa): `HEAD~1..HEAD` incluye `.env.production`, que está versionado en el repo. No se leyó su contenido.

## Solo verificable en el primer despliegue real

- Sintaxis y efecto de `rm -r -f .next/cache/images` en lftp contra el FTP/IIS, ejecutado tras el mirror y antes de `rm app_offline.htm`.
- Que `mirror --delete` con `--exclude-glob .next/cache/**` conserva de verdad `.next/cache/images` en el servidor.
- El formato de salida de `cls -1 logs` en el servidor y la descarga con `get` del `node.log` más reciente.
- La API de Cloudflare: permisos del token, `CF_ZONE_ID` y si el plan acepta `prefixes` (si no, el paso cae a `hosts`).
- `github.event.before` real en push (con `fetch-depth: 0`) y que `vars.SITE_URL` resuelva en los entornos `development` y `production`.
- `shellcheck` no disponible: los bloques bash del workflow solo se revisaron a mano.
- La rama `master`/producción: el comportamiento de rollback ante fallo de pasos previos al post-despliegue no se ejecutó.

## Veredicto final

**APROBADO**
