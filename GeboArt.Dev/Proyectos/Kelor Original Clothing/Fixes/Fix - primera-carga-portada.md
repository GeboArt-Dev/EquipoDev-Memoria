---
tags: [kelor-original-clothing, fix]
---

# Fix: Primera carga de la portada bloqueada por llamadas en cadena al backend

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-primera-carga-portada|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-primera-carga-portada|Revisión]] · Diagnóstico: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Aprendizajes/Aprendizaje - pool iis compartido se duerme|Aprendizaje - pool iis compartido se duerme]]

- **Fecha**: 2026-11-01 (ampliado el 2026-11-02)
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado en local (efecto real pendiente de medir en test)
- **Versión**: frontend 1.3.5, rama `fix/primera-carga-portada`, commit `6e30080`, PR https://github.com/Kelor-Original-Clothing/frontend/pull/238

## 1. Diagnóstico y Causa Raíz (RCA)
Con el pool IIS despierto, la primera visita a `/es` tardaba ~11 s (segunda ~0,6 s). La página esperaba todos los datos antes de enviar nada, y `getPublicHomeContent` pedía en cadena: primero `/api/public/home`, después las listas del inicio y, al final, tipos, destacados por tipo y fichas de producto (`TIENDA_PRODUCTO_BUSCAR_WEB`). La caché de datos dura 20-60 s, así que el siguiente visitante tras un rato vuelve a pagar toda la cadena. Además, `api/public/menu` y `api/public/i18n/es` daban 404 en cada render, y el paso "Revisar node.log" no reconocía los nombres reales (IIS no rellena con ceros la fecha).

## 2. Parche Aplicado
- **Archivos modificados**:
  - `src/services/home.ts`: config/ofertas, `/api/public/home` y más vendidos/recientes/recomendados en paralelo; destacados de respaldo y categorías solo esperan al payload de home.
  - `app/[locale]/(home)/page.tsx`: la página solo espera los banners; categorías y secciones van por streaming en un único `<Suspense>` con `HomeSectionsSkeleton`.
  - `components/home/HomeSectionsSkeleton.tsx` (nuevo, compartido con `loading.tsx`).
  - `src/services/content.ts` y `lib/dictionaries.ts`: sin llamadas a `api/public/menu` ni `api/public/i18n`; datos locales (tour incluido).
  - `scripts/lib/post-deploy-core.cjs` y `.github/workflows/deploy.yml`: `cls -1 --date --time-style=%Y%m%d%H%M%S logs` y elección por fecha de modificación; nombre validado con `^node\.log_\d+_\d{8,14}\.log$`.
  - `src/services/home.ts` (ronda 3): la portada pública se sirve con la última copia y se refresca en segundo plano (60 s frescos, hasta 10 min servible, refresco único por clave, reemplazo a los 2 min si se cuelga); `warmPublicHomeContent` exportada.
  - `app/api/keepalive/route.ts` (ronda 3): en cada ping (límite de 30 s) calienta la portada de `es` y `en` en segundo plano.
  - `lib/tour-dictionary.ts`: se elimina `resolveTourDictionary` (sin uso); `__tests__/lib/tour-dictionary.test.ts` eliminado.
  - `README.md` (v1.3.5) y `package.json` / `package-lock.json` (1.3.5).

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `__tests__/services/home-stale-while-revalidate.test.ts`, `__tests__/api/keepalive.test.ts`, `__tests__/app/home-page-streaming.test.tsx`, `__tests__/services/home-parallel-fetch.test.ts`, `__tests__/services/no-remote-menu-i18n.test.ts`, `__tests__/scripts/post-deploy-core.test.ts`, `__tests__/config/deploy-workflow.test.ts`.
- **Comprobación**: la portada devuelve el banner con `getHomeContent` sin resolver y todo límite `<Suspense>` lleva el esqueleto; las listas del inicio se piden con `/api/public/home` pendiente; menú y diccionario no llaman a rutas inexistentes; pasado el TTL la portada se sirve sin esperar al backend y se refresca una sola vez; el keepalive calienta la portada sin hacer esperar al ping; el `node.log` se elige por fecha con los nombres reales. Todos fallan con el código anterior.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm run test:ci`; lint, typecheck, build y standalone local.
- **Resultado**: APROBADO (110 suites, 813 tests, 0 fallos).
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (ronda 2 APROBADO; 1 menor).

## Pendiente
Las consultas lentas del backend (`TIENDA_PRODUCTO_BUSCAR_WEB` y similares) siguen siéndolo; con la caché caliente ya no las paga el visitante, pero si el backend cae más de 10 min la portada vuelve a esperar. Si hiciera falta, revisar esos procedimientos en DataBaseMs.
