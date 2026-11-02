---
tags: [kelor-original-clothing, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
fecha: 2026-10-28
---

# Revisión - rendimiento-imagenes-catalogo-portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]
ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - rendimiento-imagenes-catalogo-portada]]

Alcance: `frontend/`, rama `development`, cambios sin commit, v1.2.0. Checks: typecheck OK, lint 0 errores, 9 suites de la feature en verde (33 suites/256 tests). No se ejecutó build ni la suite completa (QA ronda 2: 96/96).

## Ronda 1 — Veredicto: CAMBIOS REQUERIDOS

### Bloqueantes
- [Bloqueante] components/home/ProductCardImage.tsx:63 - En las tarjetas diferidas (index >= 4) el `<Link>` al producto no tiene nombre accesible hasta que se monta `<Image>` (el alt era su único nombre) | Impacto: regresión WCAG 2.4.4/4.1.2 (link-name), 20 enlaces sin nombre en el HTML del servidor y antes de la intersección | Solución: renderizar `<span className="sr-only">{displayName}</span>` cuando `!shouldMountImage` y añadir un test en ProductGridImageDefer.

### Mayores
- scripts/warm-image-cache.mjs:32-39 - `fetch` sigue redirecciones a otro origen antes de comprobarlo y reintenta. Solución: `redirect: "manual"`, 3xx como fallo sin reintento.

### Menores
- scripts/warm-image-cache.mjs:55,130 - lectura del cuerpo sin tope de bytes (acotada solo por timeout).
- scripts/lib/warm-image-cache-core.cjs:42-45 - `--strict=valor` se rechaza como opción desconocida.
- components/BannerGallery.tsx:36-37 - `sizes` del banner cambiados respecto al ADR D1 (justificado por O1 de QA; anotarlo).
- components/SiteHeader.tsx:986 - alturas fijas antes de hidratar; frágiles si cambia el contenido del encabezado.
- AccountMenu.tsx:308, Breadcrumbs.tsx:54,77, LanguageToggle.tsx:96, ContentState.tsx:64 - `prefetch={false}` sin IntentLink: pierden la precarga al pasar el ratón.

### Verificado sin hallazgos
Config D1, image-optimization (lista explícita de hosts, preload idempotente), useNearViewport, IntentLink (dwell, cancelación, solo rutas internas, combina handlers), capa inferior con alt="" + aria-hidden, validación de argumentos del script (base http/https sin credenciales, anchos, concurrencia 1-4, timeouts y plazos acotados, mismo origen, hosts de imagen permitidos), sin secretos, README 1.2.0.

## Ronda 2 — Veredicto: APROBADO

Alcance: correcciones de la ronda 3 de dev sobre `frontend/` (rama `development`, cambios sin commit). El reviewer ejecutó ProductGridImageDefer.test.tsx y warm-image-cache-core.test.ts: 2/2 suites y 18/18 tests en verde. Lint, typecheck, build y la suite completa (96/96 suites, 675/675 tests) los reporta el dev.

### Bloqueantes
0 hallazgos bloqueantes detectados.

### Resueltos de la ronda 1
- [Bloqueante, resuelto] components/home/ProductCardImage.tsx:75 - `<span className="sr-only">{displayName}</span>` mientras `!shouldMountImage`; al montar `<Image>` se quita y el `alt` da el nombre. Test: ProductGridImageDefer.test.tsx:87.
- [Mayor, resuelto] scripts/warm-image-cache.mjs:36-47 - `redirect: "manual"`; `classifyStatus` (core.cjs:258-264) trata 3xx como fallo con `NoRetryError`. Test: core.test.ts:68.
- [Menor, resuelto] scripts/warm-image-cache.mjs:57-77 - `readBodyLimited` con topes de 10 MB (HTML) y 20 MB (imagen). Test: core.test.ts:81.
- [Menor, resuelto] scripts/lib/warm-image-cache-core.cjs:47-51 - `--strict=true|false`. Test: core.test.ts:60.
- [Menor, resuelto] components/SiteHeader.tsx:984 - comentario sobre los `min-h`.

### Menores abiertos (no bloquean)
- components/BannerGallery.tsx:36-37 - `sizes` distintos del ADR D1 (anotado en el ADR por el orquestador tras esta revisión).
- AccountMenu.tsx:308, Breadcrumbs.tsx:54,77, LanguageToggle.tsx:96, ui/ContentState.tsx:64 - `prefetch={false}` sin IntentLink.

**LISTO PARA MERGE**
