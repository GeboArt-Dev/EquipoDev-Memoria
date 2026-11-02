---
tags: [kelor-original-clothing, fix]
---

# Fix: Primera carga de 12 s por apagado del pool IIS compartido

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-keepalive-pool-iis|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-keepalive-pool-iis|Revisión]] · Contexto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - pool iis compartido se duerme|Aprendizaje - pool iis compartido se duerme]]

- **Fecha**: 2026-10-30
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado en local (efecto real pendiente de medir en `development-test`)
- **Versión**: frontend 1.3.2, rama `fix/keepalive-pool-iis`, commit `b733aac` (rebasado sobre `development` con el PR #234 ya fusionado), PR https://github.com/Kelor-Original-Clothing/frontend/pull/235

## 1. Diagnóstico y Causa Raíz (RCA)
El pool IIS compartido `development-test` (admin, sls, tienda backend y frontend Node vía httpPlatformHandler) se apaga por idle timeout (20 min). La primera visita lo arranca y tarda ~12 s (medido: `/es` 12,2 s y luego 0,36-0,44 s). El hosting compartido no permite `AlwaysRunning` y el dueño descarta servicios externos. Solo las peticiones que pasan por IIS reinician el contador de inactividad.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `instrumentation.ts` (nuevo): `register()` solo en runtime nodejs; importa `startKeepalive` de forma dinámica.
  - `src/server/keepalive.ts` (nuevo): ping cada ~2 min (jitter ±10 %, `unref`, timeout 10 s, `redirect: "manual"`) a la URL pública `KEEPALIVE_URL`, validada (https, sin credenciales, host en `KEEPALIVE_ALLOWED_HOSTS`). Solo 2xx cuenta como correcto; un aviso por racha de fallos sin URL. Log `[keepalive] activo (intervalo ~N s).` al arrancar e `inactivo` si falta la variable en producción. Desactivado en dev y test; sin doble arranque.
  - `app/api/keepalive/route.ts` (nuevo): GET `{"ok":true}` con `no-store`; llama a `${SERVER_API_BASE_URL}/api/public/config` (timeout 5 s, errores silenciados, como mucho una vez cada 30 s).
  - `.env.example`, `README.md` (v1.3.2), `package.json` / `package-lock.json` (1.3.2).

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `__tests__/server/keepalive.test.ts` y `__tests__/api/keepalive.test.ts` (23 tests)
- **Comprobación**: sin variable no se programa nada; con URL válida se programa el intervalo y `fetch` recibe URL, timeout y `redirect: manual`; URLs inválidas rechazadas; fallos y 3xx no lanzan y solo avisan sin URL; sin doble arranque; logs activo/inactivo sin host; la ruta responde fijo, tolera fallos del backend y respeta el throttle.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm run test:ci`; lint, typecheck, build y smoke en standalone local.
- **Resultado**: APROBADO (104 suites, 755 tests, 0 fallos). Smoke: 5 pings en 10 s con intervalo de 2 s; URL inválida o ausente → 0 pings; 40 llamadas a la ruta → 0 llamadas extra al backend; cierre del proceso sin bloqueo; redirecciones, catálogo y WebP del fix 1.3.1 intactos.
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (ronda 2 APROBADO; 2 menores abiertos).

## Configuración (dueño)
Variables de entorno del pool IIS `development-test` (no en el repo ni en `deploy.yml`):
- `KEEPALIVE_URL=https://tiendafrontendtest.kelororiginalclothing.com/api/keepalive`
- `KEEPALIVE_ALLOWED_HOSTS=tiendafrontendtest.kelororiginalclothing.com`

Después, reciclar el pool y buscar `[keepalive] activo` en `node.log`. Detalle en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Wiki frontend - Despliegue §7]].
