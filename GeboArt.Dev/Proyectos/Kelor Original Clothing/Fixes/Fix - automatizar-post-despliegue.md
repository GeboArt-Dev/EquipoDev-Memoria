---
tags: [kelor-original-clothing, fix]
---

# Fix: Pasos posteriores al despliegue manuales y caché de imágenes borrada en cada despliegue

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-automatizar-post-despliegue|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-automatizar-post-despliegue|Revisión]] · Guía: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Frontend/Wiki frontend - Despliegue|Wiki frontend - Despliegue §7]]

- **Fecha**: 2026-10-30
- **Tipo**: Remediación Rápida (Bugfix / operación)
- **Estado**: Resuelto y Verificado en local (pendiente confirmar en el primer despliegue real)
- **Versión**: frontend 1.3.4, rama `fix/automatizar-post-despliegue`, commit `53a7ba2`, PR https://github.com/Kelor-Original-Clothing/frontend/pull/237, (incluye la sección del README "Después de cada despliegue (IIS, Cloudflare)")

## 1. Diagnóstico y Causa Raíz (RCA)
En `deploy.yml`, el `lftp mirror -R --delete` del despliegue no excluía `.next/cache` (el rollback sí, con un glob que además podía no cubrir subniveles). Cada despliegue borraba `.next/cache/images` y la primera visita regeneraba las imágenes una a una. El calentamiento, la purga de Cloudflare y las comprobaciones se hacían a mano; el 2026-10-30 un borrado manual de `.next` entera dejó la tienda de test caída hasta redesplegar.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `.github/workflows/deploy.yml`:
    - ambos mirrors con `--exclude '^\.next/cache/'`;
    - input manual `limpiar_cache_imagenes`;
    - detección de cambios en `next.config.js`, `proxy.ts` y `src/lib/image-accept.ts` (checkout superficial + fetch del commit anterior; si no se puede comparar, limpia);
    - si toca limpiar: `rm -r -f .next/cache/images` por FTP antes de quitar `app_offline`, y purga de Cloudflare por prefijo `<host>/_next/image` (fallback por host; nunca `purge_everything`);
    - siempre, con `continue-on-error` y `timeout-minutes`: validar `SITE_URL`, petición previa a `/es`, `warm:images`, smoke (`/es`, `/api/keepalive`, WebP) y revisión del `node.log` más reciente (solo patrón y línea).
  - `scripts/post-deploy.mjs` y `scripts/lib/post-deploy-core.cjs` (nuevos).
  - `js-yaml` 4.3.2 como devDependency; README, README.TECNICO y versión 1.3.4.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `__tests__/config/deploy-workflow.test.ts` (14 casos) y `__tests__/scripts/post-deploy-core.test.ts`.
- **Comprobación**: el test del workflow falla contra el `deploy.yml` anterior (9 de 14) y pasa con el nuevo: exclusión por regex en ambos mirrors, borrado antes de `app_offline`, sin `purge_everything`, calentamiento y smoke con `continue-on-error`, valores solo por `env:`, rollback intacto. Los tests del core cubren la decisión de limpiar, la purga, la elección del `node.log` por fecha (con los nombres reales `node.log_19776_20261030161147.log` y `node.log_78468_20261030155438.log`) y que el escaneo no muestra secretos.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm run test:ci`; lint, typecheck, build, actionlint y CLI contra el sitio de test (solo GET).
- **Resultado**: APROBADO (107 suites, 808 tests, 0 fallos). Smoke OK y `warm:images` 420/420.
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes (ronda 2 APROBADO; Mayores de la ronda 1 resueltos).

## Configuración (dueño)
- GitHub, repo frontend: secreto `CF_API_TOKEN` (Zone → Cache Purge en `kelororiginalclothing.com`, creado el 2026-10-30, sin caducidad), variable `CF_ZONE_ID`, y `SITE_URL` en los entornos `development` y `production`.

## Verificar en el primer despliegue real
- `.next/cache/images` sigue en el servidor tras el despliegue (la regex de lftp no se probó con lftp real).
- Los pasos "Purgar Cloudflare", "Calentar caché de imágenes", "Comprobaciones posteriores" y "Revisar node.log" aparecen en el log de Actions sin avisos inesperados.
