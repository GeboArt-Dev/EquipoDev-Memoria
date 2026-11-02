---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
fecha: 2026-10-28
---

# QA - Rendimiento de imágenes en catálogo, vista rápida, detalle y portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]
Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - rendimiento-imagenes-catalogo-portada]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada]]

## Veredicto final (ronda 2): **APROBADO** (ronda 1: RECHAZADO por BUG-01, ya corregido; ver "Ronda 2" al final)

Motivo del rechazo de la ronda 1 (corregido): HU-07 (precarga automática en portada) no se cumple. En el build de producción local la portada lanza 10 precargas RSC en 10 s sin interacción (límite de la spec: 3). Proceden de los enlaces de `SiteHeader`, que no usan `IntentLink`. El ADR (sección 8) ya preveía este caso. El resto del código cumple lo que se puede medir en local.

## Alcance y límites de la validación

- Código: `frontend/` rama `development`, cambios sin commit, v1.2.0. **No desplegado**: test sirve la versión anterior. Nada se desplegó.
- Integración: `npm run build` y `node server.js` con `NODE_ENV=production`, puerto 3100, `BACKEND_TARGET=remotehost` (backend de test; solo lecturas; `.env.local` apuntaba a `localhost` y daba ECONNREFUSED, no se imprimieron secretos). Playwright (chromium headless) a 1440x900 (DPR 1) y 412x823 (DPR 1,75, móvil). Los scripts de medición están en el scratchpad de la sesión, no en el repo.
- Las medidas de tiempo en local son indicativas: el servidor local tiene la caché de imágenes caliente tras la primera pasada y no hay CDN. No sustituyen al protocolo de la spec en test (mediana de 3, Lighthouse).
- No se añadieron tests nuevos: las 95 suites existentes ya cubren las piezas del ADR (sección 6, T9) y la integración se verificó con navegador real.

## Checks automáticos (un pase cada uno, ejecutados por QA)

| Check | Resultado |
|---|---|
| `npm run lint` | 0 errores, 3 advertencias preexistentes (`container` sin usar en MenuItemsNavRegression.test, `fetchCatalogSizeFilterOptions` sin usar en CatalogPageServer, directiva en `coverage/`) |
| `npm run typecheck` | OK, sin errores |
| `npm run test:ci` | 95/95 suites, 667/667 tests (52 s). Aviso: worker no terminó limpio (fuga de timers en tests, preexistente, no bloquea) |
| `npm run build` | OK |

## Tabla de verificación por criterio

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 Vista rápida: foto en ≤300 ms, nunca vacío, capa inferior | Playwright, 2 viewports: abrir vista rápida; con la imagen nítida (w=828) retenida 4 s por red, la capa inferior (w=384, `aria-hidden`, `alt=""`) está `complete` 13-15 ms tras montar el modal (montaje 83 ms escritorio, 216 ms móvil desde el clic). El espacio nunca queda vacío | CUMPLE (local) |
| HU-01 Nítida en ≤1,5 s en caliente; CLS del modal ≤0,02 | CLS medido tras abrir: 0,003 escritorio, 0 móvil. Nítida (w=828) completa en el primer pintado con caché de servidor local caliente | CUMPLE (local) / tiempo real PENDIENTE DE DESPLIEGUE |
| HU-01 Detalle desde catálogo: foto visible ≤300 ms y nítida ≤1,5 s | `/es/producto/BLTOMALANE-M`: capa inferior (`aria-hidden`) + nítida w=828 completas, sin w=1920. Tiempo desde navegación real en test sin medir | CUMPLE estructura / PENDIENTE DE DESPLIEGUE (tiempos) |
| HU-01 Detalle por enlace directo: espacio reservado | Carga directa de la URL: ambas capas dentro del contenedor con proporción fija; sin salto (CLS 0) | CUMPLE (local); tiempos PENDIENTE DE DESPLIEGUE |
| HU-01 Sin cambio visual | No se compararon capturas antes/después (la versión anterior solo está en test). Tests unitarios verifican clases `object-cover/object-top` iguales | PENDIENTE DE DESPLIEGUE (comparación visual a 1440 px por el recorte de máx. 1440) |
| HU-02 Catálogo 24 items, primera pantalla primero | Playwright `?categoria=blusas`: escritorio pide 6 imágenes de producto al cargar (4 eager + 2 al hidratar), móvil 4; tras scroll gradual llegan las 24. La última de la carga inicial termina a 1,9 s (escritorio) y 1,7 s (móvil); la primera de las de abajo a 7,5 s y 5,8 s (medido con servidor local sin CDN, el orden es lo relevante). Ninguna de abajo termina antes | CUMPLE |
| HU-02 En frío ≤3,0 s | Requiere servidor de test sin calentar | PENDIENTE DE DESPLIEGUE |
| HU-02 Fuera de pantalla: solo primera pantalla + 1 fila | 6 imágenes de producto en 1440x900 (4 columnas: fila 1 + 2 de la fila 2); 4 en móvil | CUMPLE |
| HU-02 Categoría pequeña sin regresión (≤1,5 s) | Sin medir en test; los tests de `ProductGridImageDefer` cubren el montaje directo | PENDIENTE DE DESPLIEGUE |
| URLs `/_next/image` solo con w ∈ {64,128,256,384,640,828,1080,1440} y `image/webp` | Catálogo y portada, ambos viewports: anchos vistos 128, 256, 384, 828; 0 respuestas no 200; todas `image/webp`; ningún w fuera de la lista | CUMPLE |
| HU-03 0 peticiones directas al origen externo | Portada, ambos viewports, 2 pases: 0 peticiones cuyo host sea `kelor2023-001-site1.htempurl.com` (las 27/22 iniciales fueron un falso positivo del filtro, que contaba la URL codificada en `url=`; se corrigió el filtro y dio 0) | CUMPLE |
| HU-03 Peso −3 MB / Lighthouse sin auditoría de ahorro | Peso transferido de imágenes en portada: 473 KB (escritorio), 372 KB (móvil), con todo WebP. Línea base de Lighthouse no disponible en local | CUMPLE el objetivo absoluto; comparación y Lighthouse PENDIENTE DE DESPLIEGUE |
| HU-03 Imagen LCP sin lazy, prioridad alta, primera petición | Elemento LCP: `loading="eager"` `fetchpriority="high"`, sin `lazy`. Móvil: tiles 0 y 1 eager/high, el resto lazy. Su petición va entre las primeras de imagen (mismo milisegundo que las otras eager/high) | CUMPLE (observación O1) |
| HU-03 LCP móvil ≤4,0 s y Performance ≥0,65 | Requiere Lighthouse en test | PENDIENTE DE DESPLIEGUE |
| HU-03 Sin cambio visual en portada | Sin capturas de referencia | PENDIENTE DE DESPLIEGUE |
| HU-04 Script de calentamiento | `node scripts/warm-image-cache.mjs --base <test> --max-pages 3 --per-page 6 --widths 384 --max-minutes 3`: 4 páginas, 42 imágenes únicas, 42 OK, 0 fallidas, 18,2 s; informe incluye `x-nextjs-cache` (MISS 29 / HIT 13) y `cf-cache-status` (HIT 37 / MISS 5); sin secretos | CUMPLE |
| HU-04 Argumentos inválidos y fallo no destructivo | Sin `--base`, `ftp://`, credenciales en la URL, `--widths 390`, `--concurrency 9`, `--concurrency abc`: código 2 en todos. Base inalcanzable: informa la URL fallida y sale con 0; con `--strict` sale con 1 | CUMPLE |
| HU-04 ≥95 % HIT primera visita; ≤10 min con configuración completa | Medir en test con los valores por defecto tras despliegue | PENDIENTE DE DESPLIEGUE |
| HU-05 Caché CDN (`cf-cache-status: HIT`) | Tarea operativa del dueño (sin código). El informe de calentamiento ya muestra HIT en 37 de 42 sobre la versión anterior | PENDIENTE (dueño) |
| HU-06 CLS portada ≤0,1 | PerformanceObserver `layout-shift` en producción local, 2 pases por viewport: CLS 0,0000 en escritorio y móvil (ADR: 0,17 y 0,33 antes). Sin cambios de aspecto visibles en los tests; mediana Lighthouse en test pendiente | CUMPLE (local) / Lighthouse PENDIENTE DE DESPLIEGUE |
| HU-07 0 precargas `?buyNow=1` sin interacción | 0 peticiones RSC con `buyNow=1` en 10 s, ambos viewports | CUMPLE |
| HU-07 ≤3 precargas automáticas de otras rutas en 10 s | Ronda 1: 10 (NO CUMPLE). Ronda 2: 0 en ambos viewports | CUMPLE (ronda 2) |
| HU-07 Ninguna precarga antes de terminar la imagen LCP | Ronda 2: 0 precargas, se cumple por ausencia | CUMPLE (ronda 2) |
| HU-07 Navegación sigue funcionando | Tests unitarios `IntentLink` y de portada en verde; no se hizo navegación manual de compra directa | CUMPLE (tests unitarios) |
| HU-08 Caché del servidor conservada entre despliegues | Tarea operativa del dueño | PENDIENTE (dueño) |
| HU-09 Vista rápida en frío: nítida ≤2,5 s | Requiere servidor de test sin calentar. La foto visible ≤300 ms sí se cumple (HU-01) | PENDIENTE DE DESPLIEGUE |

## Bugs encontrados

### BUG-01 (Mayor) - CORREGIDO en ronda 2 - La portada dispara 10 precargas automáticas por los enlaces del header

- **Pasos para reproducir**: `npm run build`; `BACKEND_TARGET=remotehost NODE_ENV=production PORT=3100 node server.js`; abrir `http://localhost:3100/es` con Playwright (1440x900 o 412x823), no interactuar durante 10 s y registrar las peticiones con `_rsc=` en la URL.
- **Esperado** (spec HU-07 y ADR D2.3): ≤3 precargas automáticas de otras rutas y ninguna de compra directa.
- **Obtenido**: 10 peticiones RSC: `/es/favoritos`, `/es/catalogo?section=mas-vendidos`, `?section=novedades`, `?categoria=accesorios`, `?categoria=vestidos`, `/es`, y repetidas con otra clave, más `/es/catalogo`. Las 9 primeras corresponden a enlaces dentro de `<nav>` (barra de menú y favoritos de `components/SiteHeader.tsx`, `<Link>` sin `prefetch={false}` en las líneas ~460, ~596 y ~643); la décima, a `/es/catalogo` dentro de `<main>`. Las de compra directa (`?buyNow=1`) sí desaparecieron (0).
- **Causa probable**: el ADR solo sustituyó los enlaces de `BannerGallery` y `HomeShowcases`; los del header (y el enlace a catálogo de `main`) siguen con la precarga por viewport de Next. El ADR sección 8 lo anticipaba: "si QA cuenta más de 3, se aplica `IntentLink` a los enlaces responsables".
- **Corrección sugerida** (para el dev): usar `IntentLink` (o `prefetch={false}`) en los `<Link>` de `SiteHeader.tsx` y en el enlace a `/es/catalogo` de la portada; repetir la medición.

## Observaciones (no bloquean)

- **O1**: en escritorio los dos tiles móviles ocultos (`index < 2`) llevan `eager`/`fetchpriority=high` y se descargan a w=828 junto al tile de escritorio (w=384/828). Es descarga duplicada con prioridad alta (unos 100-200 KB). El ADR esperaba que se deduplicara con el tile de escritorio; con esos `sizes` no coincide. Revisar si merece la pena condicionar por viewport.
- **O2**: en escritorio, la capa inferior de la vista rápida eligió w=828 (no 384) cuando w=828 ya estaba disponible en el servidor, en vez de reutilizar el w=384 de la tarjeta. Con w=828 retenido, eligió w=384 y quedó visible al instante, que es el caso que protege HU-01. Sin impacto funcional; conviene confirmarlo en test con red limitada.
- **O3**: aviso de Jest "worker process has failed to exit gracefully" (fuga de timers en tests existentes).
- **O4**: `server.js` solo se puede arrancar contra el backend de test con `BACKEND_TARGET=remotehost` (el `.env.local` usa `localhost`); conviene dejarlo en README.TECNICO para QA.
- Pendientes que dependen del dueño: HU-05 (regla Cloudflare), HU-08 (caché entre despliegues), ejecutar `npm run warm:images` tras desplegar.

## Pendiente tras el arreglo y el despliegue en test

1. Repetir la medición de precargas (BUG-01).
2. Lighthouse móvil x3 en la portada: LCP ≤4,0 s, Performance ≥0,65, CLS ≤0,1; comparar peso de imágenes con la línea base.
3. Catálogo "blusas" en frío y en caliente (≤3,0 s y ≤1,5 s); vista rápida (≤300 ms y ≤1,5 s); comparar capturas a 390 y 1440 px.
4. `npm run warm:images` completo (≤10 min) y revisar `x-nextjs-cache` y `cf-cache-status`.

## Ronda 2 (2026-10-28)

Veredicto: **APROBADO**. BUG-01 corregido; sin regresiones. Los criterios de despliegue siguen **PENDIENTE DE DESPLIEGUE** (Lighthouse, frío/caliente en test, capturas, calentamiento completo) y HU-05/HU-08 **PENDIENTE (dueño)**.

Entorno: `npm run build` nuevo (OK), `node server.js` `NODE_ENV=production` puerto 3100 `BACKEND_TARGET=remotehost`, Playwright chromium 1440x900 y 412x823 (DPR 1,75), solo lecturas. Servidor local detenido al terminar. Sin commits ni cambios de código de producción.

| Verificación | Medición | Resultado |
|---|---|---|
| HU-07 precargas RSC automáticas en 10 s sin interacción | Escritorio 0, móvil 0 (ronda 1: 10). `?buyNow=1`: 0. Sin precargas, ninguna precede al LCP | OK |
| Origen del `<Link>` a `/es/catalogo` en `<main>` | No se observa precarga alguna; no hay elemento residual que identificar. La décima precarga de ronda 1 ya no aparece con el build nuevo | OK |
| Hover sobre enlace del header sigue precargando | Evento de puntero sobre el enlace de favoritos: 1 petición `/es/favoritos?_rsc=...` (ambos viewports). Nota: el overlay del tour (react-joyride) intercepta el puntero real, por lo que se disparó el evento por script | OK |
| O1 escritorio 1440: descargas w=828 de baldosas móviles ocultas | 0 peticiones w=828 en la portada; solo w=384 (25 peticiones de imagen). Móvil: solo w=384 (22) | OK |
| Móvil: baldosas 0 y 1 | `loading=eager` `fetchpriority=high`; el resto `lazy`. En escritorio la baldosa 0 eager/high, el resto lazy | OK |
| HU-03 origen externo directo | 0 peticiones a `htempurl.com` como host (las 25/22 de un filtro por subcadena son la URL codificada en `url=`) | OK |
| HU-06 CLS portada | 0 en escritorio y móvil | OK |
| HU-02 catálogo blusas | Escritorio: 6 imágenes iniciales, 24 tras scroll; fin de las iniciales 1,3 s, primera posterior 5,8 s. Móvil: 4 iniciales, 24 tras scroll; 0,37 s frente a 4,6 s. Todo WebP, 0 respuestas no 200, 0 anchos fuera de la lista | OK |
| HU-01 vista rápida (w=828 retenido 3 s) | Capa inferior w=384 `aria-hidden` completa al montar (138 ms escritorio, 116 ms móvil desde el clic); nítida w=828 sustituye al liberarse; CLS 0 en ambos | OK |
| HU-01 detalle `/es/producto/BLTOMALANE-M` | Capa inferior y nítida w=828 completas, sin w=1920, 0 respuestas no 200 | OK |
| LCP portada (caché de imágenes caliente) | 0,32-0,41 s escritorio, 0,28-0,44 s móvil (2 pases). Tras el build la primera visita fría llegó a 11-13 s por generación de imágenes en frío: consistente con el diagnóstico de la spec, mitigado por HU-04 | informativo |
| `npm run test:ci` | 96/96 suites, 671/671 tests (37,5 s) | OK |

Observaciones: O1 resuelta. O4 resuelta (README.TECNICO documenta `BACKEND_TARGET=remotehost`, según el dev; no revisado por QA). O2 y O3 sin cambios, no bloquean. Ningún proceso se colgó.
