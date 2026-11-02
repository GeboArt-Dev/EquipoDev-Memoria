---
tags: [kelor-original-clothing, fix]
---

# Fix: Formato de imagen inconsistente en la caché de Cloudflare y LCP móvil de la portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada|ADR 015]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-cache-formato-imagen-lcp-movil|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-cache-formato-imagen-lcp-movil|Revisión]]

- **Fecha**: 2026-10-30
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado (en local; Cloudflare pendiente de despliegue)
- **Versión**: frontend 1.3.1, rama `fix/cache-formato-imagen-lcp-movil`, commit `b1e0b0d`, PR https://github.com/Kelor-Original-Clothing/frontend/pull/234

## 1. Diagnóstico y Causa Raíz (RCA)
Next elige el formato de `/_next/image` según el `Accept` del cliente (WebP solo si contiene `image/webp`; si no, el original), y Cloudflare cachea por URL ignorando `Vary: Accept`: la primera petición fija el formato para todos (un bot sin WebP deja JPEG a los navegadores). El README publicaba ADR 015 como v1.2.0 cuando el commit 6831a08 era 1.2.1. El LCP móvil de 5,0 s es simulación Lantern (LCP real observado 1,1 s); la imagen LCP ya se descubre en el HTML con prioridad alta y el retraso simulado viene de la competencia de ~53 peticiones iniciales.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `proxy.ts`: fija `Accept: image/webp,image/*;q=0.8` en `/_next/image` con `NextResponse.next({request:{headers}})` y añade la ruta al matcher (el `server.js` de la raíz no se despliega; el proxy sí viaja en el standalone).
  - `src/lib/image-accept.ts` (nuevo): `NEXT_IMAGE_ACCEPT`, `NEXT_IMAGE_PATH`, `isNextImagePath`.
  - `components/SiteFooter.tsx`: logos del pie de `eager` a `lazy` (el logo oculto por tema deja de descargarse).
  - `README.md`: ADR 015 a v1.2.1 y entrada v1.3.1.
  - `package.json` / `package-lock.json`: 1.3.0 → 1.3.1.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `__tests__/lib/next-image-accept.test.ts` (12 tests)
- **Comprobación**: pasa la petición por el `proxy()` real y por el validador del optimizador de Next con el `next.config.js` real; sin Accept, `image/jpeg`, `*/*` y Accept de navegador dan todos `image/webp`; otras rutas no reciben el Accept fijo. Sin el parche fallan 5 de 12.
- **Archivo de prueba**: `__tests__/components/SiteFooterLogoLoading.test.tsx` (1 test): los logos del pie son `lazy` y sin `fetchpriority="high"`.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `npm run test:ci`; además lint, typecheck, build y smoke en standalone local.
- **Resultado**: APROBADO (102 suites, 732 tests, 0 fallos). Smoke: 5 variantes de Accept → `image/webp`; `w=1920` y host externo → 400; redirecciones y rutas protegidas sin cambios.
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (3 menores).

## Recomendaciones no implementadas (LCP móvil)
1. Evitar el redirect `/` → `/es` (~300 ms reales) con regla en Cloudflare, revisando la negociación de idioma.
2. Optimizar los SVG de logo (~87 KB cada uno).
3. Ancho ~320 en `imageSizes` (contradice ADR 015 D1; pasar por architect).
4. Diferir las imágenes de los carruseles de la portada (contradice ADR 015 D4).

## Acciones del dueño tras desplegar
1. Purgar `/_next/image*` en Cloudflare (o "Purge everything").
2. `npm run warm:images -- --base https://tiendafrontendtest.kelororiginalclothing.com`.
3. Verificar con curl la misma URL con `Accept: image/jpeg` y `Accept: image/webp`: ambas `image/webp`, la segunda `cf-cache-status: HIT`.
