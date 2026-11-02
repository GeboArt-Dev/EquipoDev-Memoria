---
tags: [kelor-original-clothing, qa]
---

# QA - fix-cache-formato-imagen-lcp-movil

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC]]
ADR de referencia: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada|ADR 015]]

Fecha: 2026-10-30. Frontend v1.3.1, rama `fix/cache-formato-imagen-lcp-movil`, sin commit. Flujo /fix, comprobación única.

## Entorno
- `npm run test:ci` y `npm run build` ejecutados por QA.
- Standalone `.next/standalone/server.js` con `BACKEND_TARGET=remotehost`, puerto 3457, `NODE_ENV=production`. Se copiaron `.next/static` y `public` dentro de standalone, como hace `prepare-deploy.ps1`.
- Imagen real: `VEALLANE.jpg` del host de producto permitido, `w=384&q=75`.
- Servidor detenido al final matando solo el PID 17568, el que escuchaba en 3457. Comprobado: 0 listeners.

## Tabla de verificación

| Criterio | Test / comprobación | Resultado |
|---|---|---|
| Suite completa | `npm run test:ci`: 102 suites, 732 tests | OK |
| Build | `npm run build` | OK |
| (a) Sin `Accept` | `image/webp`, 200 (frío 2,10 s) | OK |
| (a) `Accept: image/jpeg` | `image/webp`, 200, 0,007 s, `x-nextjs-cache: HIT` | OK |
| (a) `Accept: */*` | `image/webp`, 200 | OK |
| (a) `Accept` de navegador (avif, apng, `*/*`) | `image/webp`, 200 | OK |
| (a) `Accept` de navegador sin webp (`image/png,image/*;q=0.8`) | `image/webp`, 200 | OK |
| (a) Cuerpo real | 12 828 B, cabecera `RIFF....WEBP` (JPG de origen convertido) | OK |
| (b) `w=1920` | 400 | OK |
| (c) `/` | 307 a `/es`, igual que antes | OK |
| (c) `/es` | 200 | OK |
| (c) `/es/catalogo?categoria=blusas` | 200 | OK |
| (c) `/_next/static` (css y js) | 200 y 200 | OK |
| (c) CSP y `Cache-Control` en `/es` | CSP presente; `private, no-cache, must-revalidate, no-transform` | OK |
| (d) `/es/cuenta` sin cookie | 307 a `/es/login?next=%2Fes%2Fcuenta` | OK |
| (d) `/es/cuenta` con cookie `kelor_at_v1` | 200 | OK |
| (d) `/es/login` con cookie | 307 a `/es/cuenta` | OK |
| (d) `/es/login` sin cookie | 200 | OK |
| (d) `/es/es/catalogo` | 308 (colapso de locale duplicado) | OK |
| (d) `/c/abc?t=1` y `/es/w/Ana` | 307 y 307 | OK |
| (e) Host externo `evil.example.com` (con y sin `Accept: image/jpeg`) | 400 en ambos | OK |
| Logos del pie lazy | En el `<footer>` de `/es` los cinco `<img>` llevan `loading="lazy"`: dos logos Kelor, visa, mastercard y verified-by-visa | OK |
| LCP sin cambios | HTML: sigue el preload de las imágenes `Tipo/IMG_0658.jpg` y `Tipo/DSC01316.jpg` (w=1440 en srcset) con `fetchPriority="high"`, igual que el diseño del ADR 015 D2 | OK (solo HTML) |
| Vista rápida sin cambios | No se tocó código de vista rápida. Cubierto por la suite (`ProductQuickView*`) | OK (solo suite) |

## Mediciones
- Tests: 732 de 732, 32,6 s.
- Imagen w=384: frío 2,10 s (conversión JPG a WebP), después 5-11 ms con HIT.
- Las 5 variantes de `Accept` dieron el mismo `content-type`: `image/webp`.
- Cabecera de la respuesta de imagen: `Vary: Accept` y `Cache-Control: public, max-age=31536000, must-revalidate`.
- Logos del pie: 5 de 5 lazy.
- Eager en el HTML de `/es`: 13 imágenes; lazy: 34.

## Límites
- Playwright está instalado, pero no se usó: la comprobación fue por HTML, según lo pedido para "si no está disponible". LCP en tiempo real (ms) y la vista rápida en el navegador no se midieron. El LCP se verificó de forma estructural: preload y `fetchPriority`.
- El backend remoto respondió con datos reales. No se hizo ninguna consulta SQL.
- Cloudflare no se probó. El efecto en el CDN (misma URL, un solo formato) se infiere de que el origen ya no varía por `Accept`.

## Bugs encontrados
Ninguno.

## Veredicto: **APROBADO**
