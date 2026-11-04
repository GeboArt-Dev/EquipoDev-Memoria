---
tags: [kelor-original-clothing, fix]
---

# Fix: Metadatos de la portada bloqueaban el HTML ~13 s

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-metadatos-portada|QA]] · Revisión: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Revisiones/Revisión - fix-metadatos-portada|Revisión]] · Patrón: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - primera-carga-portada|Fix - primera-carga-portada]]

- **Fecha**: 2026-11-02
- **Tipo**: Remediación Rápida (rendimiento)
- **Estado**: Resuelto y verificado en local; efecto real pendiente de medir en test.
- **Versión**: frontend 1.3.7, rama `fix/metadatos-portada` en el worktree `D:\GeboArt.Dev\kelororiginalclothing.com\frontend-metadatos`, commit `a23dbc5`, PR https://github.com/Kelor-Original-Clothing/frontend/pull/240. Flujo con los subagentes `frontend-dev`, `qa-engineer` y `code-reviewer`.
- **Coincidencia de versión**: el fix de activación sin token, de otra sesión (rama `fix/activacion-sin-token`), también usa 1.3.7. Quien fusione segundo debe subir a 1.3.8.

## 1. Diagnóstico y Causa Raíz (RCA)
Lighthouse del 2026-11-02, tras desplegar 1.3.6:
- Escritorio: rendimiento 86 (antes 99), Speed Index 7,8 s y LCP observado 13,4 s.
- Móvil: SEO 92, sin meta description.

En las dos pruebas el primer byte llegó en 0,1-0,3 s, pero el HTML no terminó hasta los ~12,9 s. Con curl, la primera petición tardó 14,6 s y las siguientes 0,5 s.

`generateMetadata` (`app/[locale]/(home)/page.tsx:412-431`) espera `getHomeSeoData`. Esa función llamaba a `getPublicHomeContent`, que solo acepta la copia fresca (60 s) y no sirve la copia vencida (hasta 10 min) mientras se refresca. Entre 60 y 120 s después de cada refresco del keepalive, los metadatos hacían la carga completa del backend y retrasaban el cierre del HTML y la meta description.

## 2. Parche Aplicado
- `src/services/home.ts`: `getHomeSeoData` delega en `getHomeContent(locale, requestedCurrency, null)`. Así sirve la copia fresca, o la vencida con un único refresco compartido con la portada, o hace la carga normal si no hay copia. Con copia servible ya no espera `buildHomeDataVersionSeed`. Sigue devolviendo `{ featured: slice(0,8), selectedCurrency }`.
- `package.json`, `package-lock.json` y `README.md`: versión 1.3.7.

## 3. Test de Regresión Obligatorio
- `__tests__/services/home-seo-stale-while-revalidate.test.ts`, con 3 casos:
  - copia vencida: responde sin esperar al backend y lanza un solo refresco;
  - copia fresca: no hace ninguna llamada;
  - sin copia: espera al backend.
- Con el código anterior falla el primer caso, por timeout (lo comprobaron el dev y QA).

## 4. Verificación de No-Regresión
- `test:ci`: 115 suites y 844 tests en el worktree de QA (848 en el árbol del dev, que tenía mezclados los tests del otro fix), 0 fallos.
- Lint 0 errores, `tsc` sin errores, React Doctor 100/100 y build OK.
- Code review: APROBADO, sin hallazgos bloqueantes ni mayores.

## Verificación en test (2026-11-02)
- Fusionado (PR #240, 18:37 UTC) y desplegado ("Deploy frontend" OK). Se borraron el worktree y la rama local.
- curl a `/es` cada ~25 s durante 3 min (de 15:05 a 15:07, hora local), con lo que se cubre la ventana de 60-120 s:
  - 6 de 7 peticiones cerraron el HTML en 0,49-0,77 s;
  - la meta description aparece en todas.
- La primera petición, unos 28 min después del despliegue, tardó 10,3 s. Eso indica que no había copia en memoria. Si el keepalive funcionara, la copia debería seguir caliente. Hay que revisar en el `node.log` y en los logs de IIS si el proceso se reinició o si hubo pings de `/api/keepalive` entre el despliegue y las 15:05.

## Pendiente
- Repetir Lighthouse (mediana de 3).
- Menores de la revisión:
  - la caché de la portada no tiene contador de generación (previo, otro fix);
  - falta un test del límite de 10 min;
  - ningún test ejecuta `generateMetadata` con un producto real.
- Siguiente candidato si el LCP sigue alto: `getPublicVersionToken` (`public-version.ts`) hace un fetch `no-store` (hasta 4,5 s) que esperan el layout y los banners cuando vence su ventana de 60 s. Solución: servir el token vencido y refrescarlo en segundo plano.
