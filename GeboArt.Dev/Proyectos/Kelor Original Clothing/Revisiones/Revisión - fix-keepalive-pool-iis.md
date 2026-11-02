---
tags: [kelor-original-clothing, revision]
---

# Revisión - fix keepalive pool IIS (v1.3.2)

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]
QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-keepalive-pool-iis|QA - fix-keepalive-pool-iis]] · Contexto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - pool iis compartido se duerme|Aprendizaje - pool iis compartido se duerme]]

Fecha: 2026-10-30. Repo `frontend`, rama `fix/keepalive-pool-iis` (apilada sobre `fix/cache-formato-imagen-lcp-movil`, PR #234), sin commit. Flujo /fix. Alcance: `git diff fix/cache-formato-imagen-lcp-movil` más los archivos sin seguimiento (`instrumentation.ts`, `src/server/keepalive.ts`, `app/api/keepalive/route.ts`, 2 tests, `.env.example`, `README.md`, `package.json`, `package-lock.json`).

## Evidencia

- Tests de keepalive: 17/17 en verde. `tsc --noEmit` y `eslint` sobre los 3 archivos fuente: sin errores.
- No se leyó `.env` ni `.env.production`. No se probó en `development-test`.

## Hallazgos

| Severidad | Ubicación | Hallazgo | Solución |
|---|---|---|---|
| Mayor | `src/server/keepalive.ts:116-118` | Cuando arranca bien no deja traza, y si falta `KEEPALIVE_URL` tampoco: en `node.log` no se distingue "activo" de "sin variables tras reciclar el pool". | Una línea `console.info("[keepalive] activo (intervalo ~N s).")`, sin URL ni host, antes de `return true`, con su test. |
| Menor | `src/server/keepalive.ts:95` | Un 3xx cuenta como ping correcto; una redirección de Cloudflare no llega a IIS y no se ve. | Considerar correcto solo 2xx. |
| Menor | `src/server/keepalive.ts:24` | El fallback de host solo usa `NEXT_PUBLIC_FRONTEND_URL` (se lee en runtime; depende de `.env.production` cargado por `loadEnvConfig`), y no las variantes `_REMOTEHOST`/`_PRODUCTION` de `env.ts`. | Documentar que en IIS se fija `KEEPALIVE_ALLOWED_HOSTS`, o reutilizar la resolución de `env.ts`. |
| Menor | `__tests__/server/keepalive.test.ts` | Sin tests del filtro de runtime de `register()`, del timeout de 5 s ni de la nueva llamada tras 30 s en la ruta; el test de `unref` depende de una única llamada a `setTimeout`. | Añadir esos casos. |
| Menor | `README.md:236` | La versión actual (1.3.2) está dentro de la sección de ADR 016. | Moverla a una cabecera general de versión. |

## Verificado sin defectos

- Sin SSRF: destino fijo (`SERVER_API_BASE_URL` + `api/public/config`). Respuesta fija `{"ok":true}` con `no-store`, sin propagar errores. Los avisos no imprimen la URL.
- Throttle síncrono antes del `await`: máximo 1 llamada al backend cada 30 s por proceso, con timeout de 5 s. Las cabeceras CF Access solo van al backend fijo.
- Validación de `KEEPALIVE_URL`: solo https (http en dev o loopback), sin credenciales, allowlist obligatoria.
- Temporizador con `unref`; `Symbol.for` en `globalThis` contra doble arranque; sin promesas rechazadas sin capturar; `instrumentation` limitado al runtime `nodejs` con import dinámico. `/api` fuera del `matcher` de `proxy.ts`.
- Versión 1.3.2 coherente en `package.json`, `package-lock.json` y README.

## Pendiente tras desplegar

- Confirmar en `node.log` del pool `development-test` que el keepalive está activo (requiere el hallazgo Mayor) y que la primera visita tras más de 20 min de inactividad ya no tarda ~12 s.

## Veredicto

**APROBADO** (0 bloqueantes; 1 mayor recomendado antes del despliegue; 4 menores).

## Ronda 2 — Veredicto: APROBADO

Fecha: 2026-10-30. Cambios: `src/server/keepalive.ts`, `__tests__/server/keepalive.test.ts`, `.env.example`, README v1.3.2. Tests de keepalive 23/23 en verde; `tsc --noEmit` y `eslint` sin errores. test:ci completo (104 suites, 755 tests) y build reportados por el dev.

### Resueltos
- [Mayor] `keepalive.ts:121`: `[keepalive] activo (intervalo ~N s).` una sola vez; `[keepalive] inactivo: KEEPALIVE_URL no definida.` solo en producción (línea 76).
- [Menor] `keepalive.ts:98`: solo 2xx cuenta como ping correcto (301/302/404/500 son fallo con un aviso por racha).
- [Menor] `.env.example` y README: `KEEPALIVE_ALLOWED_HOSTS` obligatoria en IIS; variables en el pool y reciclar.

### Verificado
- Los logs no filtran URL ni host (solo intervalo, textos fijos, código HTTP o `error.name`).
- "inactivo" no sale en test ni en dev.

### Menores abiertos (no bloquean)
- Faltan tests del filtro de runtime de `register()`, del timeout de 5 s y de la llamada tras 30 s; el test de `unref` depende de una sola llamada a `setTimeout`.
- `README.md:236`: versión actual dentro de la sección de ADR 016.

**LISTO PARA MERGE**
