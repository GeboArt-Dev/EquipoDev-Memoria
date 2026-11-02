---
tags: [kelor, adr]
tipo: adr
proyecto: "Kelor Original Clothing"
estado: aceptado
fecha: 2026-10-27
---

# ADR 015 - Rendimiento de imágenes en catálogo, vista rápida, detalle y portada

Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|Kelor Original Clothing (índice)]]
Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - rendimiento-imagenes-catalogo-portada|Spec - rendimiento-imagenes-catalogo-portada]]
Antecedente: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 006 - optimizacion-avanzada-rendimiento-web|ADR 006 - optimizacion-avanzada-rendimiento-web]]

Modo urgente (--no-pause): el dueño autorizó avanzar sin pausa. Solo frontend (Next.js 16.2, React 19). Versión de la entrega: **1.2.0** (ya presente en `frontend/package.json`, sin commit).

## Diagnóstico y calibración epistémica

La solución consiste en reducir el número de transformaciones distintas que el optimizador de `/_next/image` tiene que generar (un solo formato, WebP, y pocos anchos compartidos entre tarjeta, vista rápida, detalle y portada), ordenar qué imágenes se piden primero, reutilizar en vista rápida y detalle la foto de tarjeta ya descargada, y calentar la caché tras cada despliegue. Todo esto sin tocar backend ni datos.

- `[Seguro]` `next.config.js` declara `formats: ["image/webp","image/avif"]`, 8 `deviceSizes` (390-1920) y 6 `imageSizes` (64-384). En test se sirve AVIF. AVIF en frío a w=1920 tarda 3,9 s frente a 0,59 s de WebP a w=828 (medido por el orquestador).
- `[Seguro]` La caché de Next guarda una entrada por cada combinación de URL, ancho, calidad y tipo MIME. Cuantos más anchos y formatos haya, más transformaciones en frío hay que generar y menos aciertos de caché se consiguen.
- `[Seguro]` Next 16 marca `priority` como obsoleto y lo sustituye por `preload`. Su documentación (`node_modules/next/dist/docs/01-app/03-api-reference/02-components/image.md`) recomienda `loading="eager"` o `fetchPriority="high"` cuando conviven varias imágenes que pueden ser LCP según el viewport, como pasa en el banner (variantes móvil y escritorio en el mismo DOM).
- `[Seguro]` En App Router, `<Link prefetch={false}>` desactiva la precarga tanto al entrar en el viewport como al pasar el ratón (`link.md`, línea 304). Para conservar la precarga por intención hay que llamar a `router.prefetch` de forma explícita.
- `[Seguro]` `HomeShowcases.tsx` marca como `unoptimized` toda imagen con URL absoluta (`isExternalHref`). Por eso las categorías se sirven como JPG original (115-520 KB).
- `[Seguro]` `BannerGallery.tsx` solo prioriza `index === 0`, pero la imagen LCP en móvil es el segundo tile (`sizes="50vw"`, carga diferida).
- `[Seguro]` La carga diferida nativa de Chrome empieza a descargar imágenes que están hasta 1250-2500 px por debajo del viewport. En una categoría de 24 productos se piden casi todas al inicio, y el optimizador las procesa en serie: de ahí la escalera de 1,0 a 6,8 s.
- `[Probable]` Con el conjunto reducido de anchos, la tarjeta pide w=384 tanto en móvil (390 px, DPR 1,75) como en escritorio (1440 px, 25vw). La vista rápida (48vw a 1440 px) y el detalle (con `sizes` topado) piden w=828, de modo que el detalle reutiliza lo que ya calentó la vista rápida.
- `[Probable]` Generar WebP en frío cuesta mucho menos que AVIF. El calentamiento completo previsto (portada más 12 tarjetas en unas 10 categorías, con 3 anchos) cabe en 3-5 minutos.
- `[Especulando]` Que la regla de caché de Cloudflare pueda separar las variantes por cabecera `Accept` depende del plan contratado. Hay que verificarlo antes de activarla (ver sección 7).

## 1. Contexto

Historias de la spec cubiertas:

| HU | Prioridad | Cubierta por |
|---|---|---|
| HU-01 Foto inmediata en vista rápida y detalle | Must | D3 (capa inferior con la URL de tarjeta, preload por intención, `sizes` topado) |
| HU-02 Primeras tarjetas del catálogo primero | Must | D4 (primera fila con prioridad alta; el resto se monta al acercarse al viewport) + D1 |
| HU-03 Portada optimizada con LCP prioritario | Must | D2 (quitar `unoptimized`, `eager` + `fetchPriority` en los tiles LCP) + D1 |
| HU-04 Calentamiento tras el despliegue | Must | D5 (`scripts/warm-image-cache.mjs`, `npm run warm:images`) |
| HU-05 Caché en el CDN | Must (operativa del dueño) | D6, tarea O1 |
| HU-06 Portada sin saltos | Should | D2 (reserva de altura en `BannerGallery`) |
| HU-07 Sin precarga masiva | Should | D2 (`IntentLink` con `prefetch={false}` y precarga solo por intención) |
| HU-08 Caché del servidor conservada entre despliegues | Should (operativa del dueño) | D6, tarea O2 |
| HU-09 Foto nítida acotada en frío | Could | D1 (WebP, máximo 1440) + D3 (preload) + D5 |

## 2. Decisión

### D1. Configuración de imágenes: solo WebP y pocos anchos compartidos

`frontend/next.config.js`, bloque `images`:

```js
formats: ["image/webp"],
deviceSizes: [640, 828, 1080, 1440],
imageSizes: [64, 128, 256, 384],
// remotePatterns, minimumCacheTTL (30 días), dangerouslyAllowSVG, CSP: sin cambios
```

- `[Seguro]` Next construye el `srcset` a partir de la unión `imageSizes ∪ deviceSizes`. Antes eran 14 anchos; ahora son 8 (`64,128,256,384,640,828,1080,1440`).
- Ancho que piden los distintos contextos (`[Probable]`, según la fórmula ancho CSS × DPR redondeado al siguiente valor de la lista):

| Contexto | `sizes` | Móvil 390 px DPR 1,75 | Escritorio 1440 px DPR 1 | Escritorio DPR 2 |
|---|---|---|---|---|
| Tarjeta (catálogo y portada) | `CARD_IMAGE_SIZES` (sin cambios) | 384 | 384 | 640/828 |
| Tile del banner (móvil `50vw`, escritorio `20vw`) | sin cambios | 384 | 384 | 640 |
| Categorías de la portada | sin cambios | 384 | 384 | 640/828 |
| Vista rápida | `QUICKVIEW_IMAGE_SIZES` | 828 | 828 | 1440 |
| Detalle | `DETAIL_IMAGE_SIZES` (topado) | 828 | 828 | 1440 |
| Miniaturas del detalle (`110px`) | sin cambios | 256 | 128 | 256 |

- El ancho máximo pasa a ser 1440: desaparece la petición de 1920 px, que en AVIF tardaba 3,9 s.
- Los navegadores sin WebP reciben el formato original. Next lo negocia con `Accept`, sin cambios de código.

### D2. Portada

1. **Quitar `unoptimized`** en `HomeShowcases.tsx` (líneas ~58, 218, 264, 405). Se sustituye `shouldUseUnoptimizedImage` por el helper compartido `isOptimizableImageSrc(src)` de `src/lib/image-optimization.ts`, que devuelve `true` para rutas relativas y para los hosts estáticos de `remotePatterns` (`kelor2023-001-site1.htempurl.com`, `kelororiginalclothing.com`). Para cualquier otro host se mantiene `unoptimized`, porque `next/image` lanza un error en tiempo de ejecución con hosts no permitidos. La prop queda `unoptimized={!isOptimizableImageSrc(src)}`. Se elimina la copia muerta `_shouldUseUnoptimizedImage` de `app/[locale]/(home)/page.tsx:62`.
2. **Prioridad del LCP** en `BannerGallery.tsx`:
   - Tiles móviles con `index < 2`: `loading="eager"` y `fetchPriority="high"`.
   - Tile de escritorio `index === 0`: `loading="eager"` y `fetchPriority="high"`. En móvil, ese tile oculto suele resolver la misma URL w=384 que el tile móvil 0 y la petición se deduplica (`[Probable]`).
   - Resto de tiles: `loading="lazy"`.
   - Se elimina `priority` (obsoleto) y no se usa `preload`, porque hay dos variantes por viewport en el mismo DOM (indicación de la documentación de Next 16).
   - En `HomeShowcases`, las categorías dejan de usar `priority={index < 2}` y pasan a `lazy`. **Regla: en la portada solo los tiles del banner son eager o de prioridad alta**, para que la petición del LCP empiece antes que cualquier otra imagen.
3. **Precarga por intención**: nuevo componente cliente `components/ui/IntentLink.tsx`. Envuelve `next/link` con `prefetch={false}` y llama a `router.prefetch(href)` en `onMouseEnter`/`onFocus` tras 65 ms de permanencia, igual que `ProductCard`; se cancela en `onMouseLeave`/`onBlur`. Se usa en:
   - `GalleryLinkWrapper` de `BannerGallery.tsx` (línea ~251), que incluye las rutas `?buyNow=1`;
   - todos los `<Link>` de `HomeShowcases.tsx` (líneas 37, 48, 132, 188, 201, 247, 309, 379, 389, 456).

   Los enlaces externos (`<a target="_blank">`) no cambian.
4. **Reserva de altura (CLS)**: la sección `aria-label="Banner home 1"` (`BannerGallery`) cambia de altura después del primer pintado. Para corregirlo:
   - (a) localizar el nodo que se desplaza con Lighthouse ("Avoid large layout shifts") o con la pestaña Performance;
   - (b) fijar su altura final con clases de altura mínima o fija por breakpoint, iguales a la medida actual, de forma que la apariencia no cambie. Los candidatos son el bloque de controles de slides (`slides.length > 1`), el contenedor exterior sin `min-h` cuando `heroFirstFold` es `false` y el texto de slide de longitud variable (con `line-clamp`);
   - (c) no se cambian márgenes, colores ni proporciones.

   `[Probable]`: el contenedor de tiles ya tiene altura fija (`h-[380px] lg:h-[460px]`), así que el salto viene de un elemento hermano o de un cambio de slide hecho en el cliente.

### D3. Vista rápida y detalle: capa inferior inmediata, `sizes` topado y precarga por intención

1. **Constantes compartidas** en `src/lib/image-optimization.ts`:
   ```ts
   export const CARD_IMAGE_SIZES = "(max-width: 640px) 50vw, (max-width: 1024px) 33vw, 25vw"; // idéntica a la actual
   export const QUICKVIEW_IMAGE_SIZES = "(max-width: 768px) 100vw, 48vw";
   export const DETAIL_IMAGE_SIZES = "(max-width: 1024px) 100vw, 828px";
   ```
   `ProductCardImage.tsx` pasa a usar `CARD_IMAGE_SIZES` con el mismo texto exacto. `ProductQuickView.tsx:543` y `ProductQuickViewModal.tsx:119` usan `QUICKVIEW_IMAGE_SIZES`; el modal pasa de `92vw` a `100vw` en móvil: pide un ancho igual o mayor y el aspecto no cambia. `ProductDetailView.tsx:939` usa `DETAIL_IMAGE_SIZES`.
2. **Capa inferior (placeholder) con la URL exacta de la tarjeta**. En el contenedor de la imagen principal de vista rápida (ambos componentes) y del detalle, antes de la imagen nítida, se añade:
   ```tsx
   <Image src={sameSrc} alt="" aria-hidden fill sizes={CARD_IMAGE_SIZES}
          loading="eager" fetchPriority="low" className="<mismo object-cover/object-top que la nítida>" />
   ```
   Con el mismo `src`, los mismos `sizes` y el mismo viewport, el navegador elige el mismo candidato del `srcset` (w=384) y lo sirve desde su caché sin pasar por la red (`[Probable]`, según el algoritmo de selección de `srcset`). La imagen nítida va encima en el mismo contenedor: mientras no termina, el `<img>` es transparente y se ve la capa inferior. Los degradados existentes quedan por encima. Las clases de recorte (`object-cover`, `object-top`) se copian para que el recorte sea idéntico. En el detalle se aplica solo cuando `activeImage.mediaType !== "video"`. La imagen nítida del detalle sustituye `priority` por `preload`: es la única candidata a LCP en esa página.
3. **Precarga por intención de la imagen de vista rápida**. Nueva función `preloadQuickViewImage(src)` en `src/lib/image-optimization.ts`:
   ```ts
   import { preload } from "react-dom";
   import { getImageProps } from "next/image";
   // getImageProps({ src, alt: "", fill: true, sizes: QUICKVIEW_IMAGE_SIZES }).props → { src, srcSet, sizes }
   // preload(props.src, { as: "image", imageSrcSet: props.srcSet, imageSizes: props.sizes, fetchPriority: "low" })
   ```
   No hace nada en servidor (`typeof window === "undefined"`), si `!isOptimizableImageSrc(src)` o si la URL ya se precargó (un `Set` a nivel de módulo). Se llama desde `handleIntentionalPrefetch` en `ProductCard.tsx` (después de los 65 ms de permanencia) con la imagen que mostrará la vista rápida (`displayImage`). Al usar `getImageProps` con la misma configuración, el `srcset` coincide exactamente con el que pedirá `next/image`. En móvil no hay hover: allí la capa inferior cubre HU-01.

### D4. Catálogo: primera fila primero y montaje progresivo de las imágenes

En `components/catalog/ProductGrid.tsx`:

- `index < 4`: `imagePriority` en `true`. En `ProductCardImage` la prop se traduce a `loading="eager"` y `fetchPriority="high"` (deja de usarse `priority`).
- `index >= 4`: nueva prop `deferImage` en `true`. `ProductCardImage` no monta `<Image>` hasta que la tarjeta está a 200 px o menos del viewport. Para ello usa un hook nuevo, `src/hooks/useNearViewport.ts` (`IntersectionObserver` con `rootMargin: "200px 0px"`, que se desconecta tras la primera intersección y devuelve `true` si no hay `IntersectionObserver`). Mientras tanto se renderiza el esqueleto actual (`animate-pulse`) dentro de la misma caja `aspect-[3/4]`, así que no hay CLS. El esqueleto lleva `data-image-src={displayImage}` para el script de calentamiento (D5).
- Justificación:
  - `[Seguro]` La carga diferida nativa no limita lo suficiente: con su umbral de 1250-2500 px se piden casi las 24 imágenes al inicio. Como el optimizador las procesa en serie, las de la primera pantalla quedan en cola detrás de las de abajo.
  - Con el observador, la carga inicial pide la primera fila con prioridad alta, luego lo visible y la siguiente fila (cumple "primera pantalla + 1 fila").
  - En móvil (2 columnas) la primera pantalla son unas 4 tarjetas, que coinciden con `index < 4`.
  - En escritorio, las tarjetas 5-10 visibles se montan al hidratar. Hidratar cuesta menos que la cola en frío.
  - En categorías pequeñas (5-6 productos) no hay regresión: todas quedan dentro del viewport o de los 200 px de margen.
- Los `ProductCard` de la portada no se difieren (no reciben `deferImage`).

### D5. Script de calentamiento post-despliegue

- **Archivos**:
  - `frontend/scripts/warm-image-cache.mjs`: punto de entrada ESM que lee los argumentos y escribe el informe.
  - `frontend/scripts/lib/warm-image-cache-core.cjs`: funciones puras en CommonJS, que Jest puede importar sin modo ESM experimental.
  - Node ≥ 18 puro (`fetch` y `AbortSignal.timeout` nativos), sin dependencias nuevas.
- **Comando**: `"warm:images": "node scripts/warm-image-cache.mjs"` en `package.json`. Uso: `npm run warm:images -- --base https://tiendafrontendtest.kelororiginalclothing.com`.
- **Fuente de URLs (decisión)**: se rastrea el HTML público de la portada y de las categorías enlazadas desde ella. No se usan endpoints del BFF. El HTML contiene exactamente las imágenes y el orden que verá el usuario, no necesita autenticación y no acopla el script a contratos de datos.
- **Algoritmo**:
  1. **Argumentos**:

     | Argumento | Por defecto | Validación |
     |---|---|---|
     | `--base` | variable de entorno `WARM_BASE_URL` | obligatorio; solo `http:`/`https:`; se rechaza si lleva usuario o contraseña |
     | `--locale` | `es` | — |
     | `--widths` | `384,640,828` | cada ancho debe estar en la lista de D1 |
     | `--concurrency` | `2` | entre 1 y 4 |
     | `--timeout-ms` | `30000` | — |
     | `--per-page` | `12` | — |
     | `--max-pages` | `30` | — |
     | `--max-minutes` | `10` | — |
     | `--pages` | — | rutas extra separadas por comas |
     | `--link-pattern` | patrón que identifica la ruta de catálogo y `?section=` | el dev lo ajusta a `getCatalogPath` |
     | `--strict` | desactivado | — |

  2. **Páginas**: se pide `GET {base}/{locale}`. De los `href` del mismo origen que coinciden con `--link-pattern` se obtiene la lista de categorías (sin duplicados y como máximo `--max-pages`). Después se pide cada una. Nunca se siguen enlaces a otros orígenes.
  3. **Extracción de imágenes**: de cada HTML se extraen los `src` crudos de dos fuentes: el parámetro `url=` de las referencias `/_next/image?...` en `src`, `srcset` e `imagesrcset` (tras decodificar `&amp;` y aplicar `decodeURIComponent`), y los atributos `data-image-src`. Solo se aceptan rutas relativas o hosts de la lista permitida. En la portada se toman todas; en cada categoría, las primeras `--per-page` en el orden del documento.
  4. **URLs**: se construyen igual que el loader por defecto de Next, `${base}/_next/image?url=${encodeURIComponent(src)}&w=${w}&q=75`, para que coincidan con las claves de la caché del servidor y del CDN.
  5. **Peticiones**: `GET` con `Accept: image/webp,image/*;q=0.8` (así se genera la misma entrada de caché que usan los navegadores), `User-Agent: kelor-warm-images/1.2.0`, un reintento por URL y concurrencia 2. Se aplica un plazo global de `--max-minutes`: al agotarse, se detiene y lo informa.
  6. **Informe en consola**: páginas rastreadas, imágenes únicas, peticiones OK y fallidas, recuento de `x-nextjs-cache` HIT/MISS/STALE y de `cf-cache-status`, duración, y la lista de fallos (ruta y query, más estado o error). No se imprimen cabeceras de petición ni variables de entorno.
  7. **Código de salida**: 0 aunque haya fallos, para que un despliegue nunca se revierta (HU-04). 1 solo con `--strict` y algún fallo. 2 si los argumentos son inválidos.
- **Funciones puras exportadas** por el core (son el contrato de los tests): `parseArgs(argv, env)`, `extractPageLinks(html, baseUrl, locale, pattern)`, `extractImageSources(html, { allowedHosts, limit })`, `buildOptimizedUrl(base, src, width, quality)` y `runPool(items, concurrency, worker)`.

### D6. Tareas operativas del dueño

Están documentadas en la sección 7. El agente no las ejecuta.

### Archivos a crear o modificar (frontend)

| Archivo | Acción |
|---|---|
| `frontend/next.config.js` | Modificar el bloque `images` (D1) |
| `frontend/src/lib/image-optimization.ts` | Crear: constantes `*_IMAGE_SIZES`, `OPTIMIZABLE_IMAGE_HOSTS`, `isOptimizableImageSrc`, `preloadQuickViewImage` |
| `frontend/src/hooks/useNearViewport.ts` | Crear |
| `frontend/components/ui/IntentLink.tsx` | Crear (componente cliente) |
| `frontend/app/[locale]/(home)/_components/HomeShowcases.tsx` | Modificar: quitar `unoptimized` general, quitar `priority` en categorías, usar `IntentLink` |
| `frontend/app/[locale]/(home)/page.tsx` | Eliminar `_shouldUseUnoptimizedImage` |
| `frontend/components/BannerGallery.tsx` | Modificar: eager/`fetchPriority`, `IntentLink`, reserva de altura |
| `frontend/components/home/ProductCardImage.tsx` | Modificar: `CARD_IMAGE_SIZES`, `imagePriority` pasa a eager/high, `deferImage` + `data-image-src` |
| `frontend/components/home/ProductCard.tsx` | Modificar: propagar `deferImage`; llamar a `preloadQuickViewImage` en la intención |
| `frontend/components/catalog/ProductGrid.tsx` | Modificar: `deferImage={index >= 4}` |
| `frontend/components/home/ProductQuickView.tsx` | Modificar: capa inferior + `QUICKVIEW_IMAGE_SIZES` |
| `frontend/components/home/ProductQuickViewModal.tsx` | Modificar: capa inferior + `QUICKVIEW_IMAGE_SIZES` |
| `frontend/components/product/ProductDetailView.tsx` | Modificar: capa inferior, `DETAIL_IMAGE_SIZES`, `preload` en lugar de `priority` |
| `frontend/scripts/warm-image-cache.mjs` | Crear |
| `frontend/scripts/lib/warm-image-cache-core.cjs` | Crear |
| `frontend/package.json` | Añadir el script `warm:images` (la versión ya está en 1.2.0) |
| `frontend/README.md` | Entrada 1.2.0 |
| `frontend/__tests__/...` | Tests de la sección 6 |

Fuera de alcance: `backend/`, `DataBaseMs/`, `website.publishproj` y `scripts/prepare-deploy.ps1` (este último lo ajusta el dueño en O2, si lo decide).

## 3. Alternativas descartadas

1. **Mantener WebP + AVIF.** Generar AVIF es varias veces más caro en frío (3,9 s frente a 0,59 s medidos) y duplica las entradas de caché por imagen y las variantes del CDN. La ganancia de peso frente a WebP no compensa la latencia en frío de un servidor que procesa en serie.
2. **Servir las imágenes originales sin optimizar (`unoptimized` general).** Elimina la cola del optimizador, pero entrega JPG de 115-520 KB a 1080×1350, lo que empeora el LCP móvil e incumple HU-03 (−3 MB).
3. **Placeholder `blur` con `blurDataURL`.** Exige generar un base64 por imagen en el servidor o el backend (fuera de alcance) y muestra una imagen difusa. La capa inferior con la URL de la tarjeta cuesta cero bytes extra cuando ya está en caché y muestra la foto real.
4. **Virtualizar el catálogo (react-window o similar).** Añade una dependencia, cambia el modelo de render de la rejilla `auto-fill`, afecta al SEO y a la accesibilidad del listado, y no es implementable hoy con seguridad. El montaje diferido por imagen resuelve la cola sin tocar la maquetación.
5. **Usar solo `loading="lazy"` en las tarjetas.** El umbral nativo pide casi las 24 imágenes al inicio (es la causa de la escalera medida).
6. **`<Link prefetch={false}>` sin intención.** Elimina la precarga masiva, pero también la del hover (documentación de Next 16) y empeora la navegación. `IntentLink` mantiene la precarga solo con intención.
7. **`preload` (link en `<head>`) para el banner.** La documentación de Next 16 lo desaconseja cuando el LCP depende del viewport: precargaría las variantes de móvil y escritorio a la vez.
8. **Calentar a partir de endpoints del BFF** (`/api/public/search`, `/api/public/card/summary/batch`). No reproducen el orden ni el conjunto de imágenes de la portada y de la primera pantalla, obligan a duplicar la lógica de rutas e imágenes y acoplan el script a contratos de datos. El HTML público es la fuente fiel.
9. **Servicio externo de imágenes (Cloudflare Images o Polish, otro loader).** Supone un cambio de proveedor o de coste, fuera de alcance según la spec (Won't).

## 4. Contratos

### 4.1 Endpoint del optimizador (Next, sin código propio)

- `GET /_next/image?url=<encodeURIComponent(src)>&w=<64|128|256|384|640|828|1080|1440>&q=75`
- `200`: `image/webp` si `Accept` incluye `image/webp`; en otro caso, el formato original. Cabeceras: `Cache-Control: public, max-age=…`, `Vary: Accept`, `x-nextjs-cache: HIT|MISS|STALE`.
- `400`: `w` no permitido (por ejemplo 1920 o 390 tras el cambio), `q` no permitido o falta `url`.
- `400`/`500`: host no incluido en `remotePatterns` o error del origen.

### 4.2 Contratos de módulos nuevos

```ts
// src/lib/image-optimization.ts
export const OPTIMIZABLE_IMAGE_HOSTS: readonly string[]; // ["kelor2023-001-site1.htempurl.com", "kelororiginalclothing.com"]
export function isOptimizableImageSrc(src: string | undefined | null): boolean;
export function preloadQuickViewImage(src: string | undefined | null): void; // idempotente por src

// src/hooks/useNearViewport.ts
export function useNearViewport(ref: React.RefObject<Element | null>, opts?: { rootMargin?: string; enabled?: boolean }): boolean;

// components/ui/IntentLink.tsx ("use client")
type IntentLinkProps = React.ComponentProps<typeof Link> & { dwellMs?: number }; // fuerza prefetch={false}

// ProductCardImage: nuevas/ajustadas props
// imagePriority?: boolean  -> loading="eager" fetchPriority="high"
// deferImage?: boolean     -> monta <Image> solo cuando useNearViewport === true
```

### 4.3 CLI del calentamiento

`node scripts/warm-image-cache.mjs --base <url> [--locale es] [--widths 384,640,828] [--concurrency 2] [--timeout-ms 30000] [--per-page 12] [--max-pages 30] [--max-minutes 10] [--pages /es/x,/es/y] [--link-pattern <regex>] [--strict]`

### 4.4 Datos y migraciones

Ninguno. No hay cambios de esquema ni de API.

## 5. Seguridad

- **Autenticación y autorización**: no aplican. El script solo hace `GET` de páginas públicas y no envía cookies ni tokens.
- **Validación de entradas**:
  - `--base` debe ser `http:` o `https:`, sin credenciales en la URL;
  - los anchos deben estar en la lista permitida y la concurrencia acotada entre 1 y 4;
  - el rastreo se limita al mismo origen;
  - solo se usan `src` relativos o de hosts permitidos (no se puede usar el script para que el optimizador pida a terceros; además, `remotePatterns` lo bloquea);
  - el HTML se analiza con expresiones regulares y nunca se evalúa.
- **`isOptimizableImageSrc`** usa una lista explícita de hosts: un host desconocido no rompe el render (se sirve con `unoptimized`) y no amplía `remotePatterns`.
- **Secretos**: ninguno en el código ni en el informe. El informe solo muestra ruta y query de las imágenes (URLs públicas).
- La CSP (`img-src`) y `dangerouslyAllowSVG: false` no cambian. `<link rel=preload>` apunta solo al propio origen (`/_next/image`).
- **Cloudflare (O1)**: la regla solo afecta a `/_next/image*`. No se cachean HTML ni `/api`.

## 6. Plan de implementación (un único `frontend-dev`, en orden)

No hay tareas de `backend-dev` (fuera de alcance). La validación final corresponde a `qa-engineer` y las tareas O1-O3 al dueño. Por indicación del orquestador, los tests unitarios y el README los hace `frontend-dev`.

1. **T1, configuración (D1)**: actualizar `images` en `next.config.js`. Buscar con `rg "width=\{|sizes=" app components` imágenes con `width`/`height` fijos fuera de la nueva lista y comprobar que siguen resolviendo bien (Next elige el ancho más cercano; no deberían romperse).
2. **T2, helpers**: crear `src/lib/image-optimization.ts` y `src/hooks/useNearViewport.ts`.
3. **T3, `IntentLink`**: crear `components/ui/IntentLink.tsx` (dwell de 65 ms, cancelación al salir, `onFocus` por teclado y sin precarga para enlaces externos).
4. **T4, portada (D2)**: cambios en `HomeShowcases.tsx` (`unoptimized`, `priority`, `IntentLink`), en `page.tsx` (código muerto) y en `BannerGallery.tsx` (eager/high en móvil 0-1 y en escritorio 0; `IntentLink` en `GalleryLinkWrapper`).
5. **T5, CLS (D2.4)**: medir con Lighthouse escritorio, identificar el nodo que se desplaza y reservar su altura. Comparar capturas a 390 y 1440 px antes y después.
6. **T6, tarjeta y catálogo (D4)**: en `ProductCardImage.tsx`, `CARD_IMAGE_SIZES`, eager/high y `deferImage` + `data-image-src`. Propagar en `ProductCard.tsx` y aplicar `deferImage={index >= 4}` en `ProductGrid.tsx`.
7. **T7, vista rápida y detalle (D3)**: capa inferior en `ProductQuickView.tsx`, `ProductQuickViewModal.tsx` y `ProductDetailView.tsx`; constantes `sizes`; `preload` en el detalle; `preloadQuickViewImage` en `handleIntentionalPrefetch` de `ProductCard.tsx`.
8. **T8, calentamiento (D5)**: crear `scripts/lib/warm-image-cache-core.cjs` y `scripts/warm-image-cache.mjs`, y añadir `warm:images` a `package.json`. Ajustar `--link-pattern` por defecto al valor real de `getCatalogPath`. Probar en local contra `next start` (`npm run build && npm start`) y en test solo lectura (`GET`).
9. **T9, tests unitarios** (Jest, `frontend/__tests__/`):
   - `__tests__/lib/image-optimization.test.ts`:
     - `isOptimizableImageSrc` con ruta relativa, host permitido, host desconocido, `javascript:`, vacío o `undefined`;
     - constantes de `sizes` (`CARD_IMAGE_SIZES` igual al texto anterior);
     - `preloadQuickViewImage` llama a `react-dom.preload` una sola vez por `src`, con `imageSrcSet`/`imageSizes` iguales a los de `getImageProps`, y no lo hace con hosts no permitidos ni en servidor.
   - `__tests__/config/next-images-config.test.ts`: tras resolver la función async de `next.config.js`, `formats` vale `["image/webp"]`, `deviceSizes`/`imageSizes` son exactamente los de D1, contienen 384 y el máximo es 1440.
   - `__tests__/components/BannerGalleryImagePriority.test.tsx` (mocks de `next/image` y `next/link` que exponen las props): móviles 0-1 en `eager`/`high`, móvil 2 en `lazy`, escritorio 0 en `eager`/`high`, ningún `priority`, y `Link` con `prefetch={false}`.
   - `__tests__/components/IntentLink.test.tsx` (temporizadores falsos): `router.prefetch` se llama tras 65 ms de hover, no se llama si sale antes, se llama con foco, y `prefetch={false}` se pasa a `Link`.
   - `__tests__/components/HomeShowcasesImages.test.tsx`: sin `unoptimized` para el host permitido, `unoptimized` para un host desconocido y enlaces con `prefetch={false}`. Si el componente es un RSC async difícil de montar, se cubre con el helper y se documenta.
   - `__tests__/components/ProductGridImageDefer.test.tsx` (mock de `IntersectionObserver`): con 24 productos, las tarjetas 0-3 llevan `<img>` eager/high; las 4-23 no tienen `<img>` y sí el esqueleto con `data-image-src`; al disparar la intersección se monta la imagen; sin `IntersectionObserver`, se monta directamente.
   - `__tests__/components/ProductQuickViewPlaceholder.test.tsx` (y caso de `ProductDetailView`): existe la capa inferior con el mismo `src`, `sizes === CARD_IMAGE_SIZES`, `alt=""` y `aria-hidden`; la nítida usa `QUICKVIEW_IMAGE_SIZES`/`DETAIL_IMAGE_SIZES`; en vídeo no hay capa inferior.
   - `__tests__/scripts/warm-image-cache-core.test.ts`:
     - `parseArgs` (base obligatoria, rechazo de credenciales y de anchos no permitidos, límites de concurrencia);
     - `extractImageSources` (decodifica `&amp;` y `url=`, lee `data-image-src`, filtra hosts, respeta `limit` y el orden);
     - `extractPageLinks` (solo mismo origen y patrón, sin duplicados);
     - `buildOptimizedUrl` (igual a `/_next/image?url=${encodeURIComponent(src)}&w=384&q=75`);
     - `runPool` (nunca más de N tareas simultáneas y continúa tras un fallo).
   - Regresión: `npm test` completo en verde, incluidos `ProductCard*`, `ProductQuickViewAddToCartGuard`, `rendering-memoization-regression` y `aspect-ratio-cls`, si existen.
10. **T10, checks locales**: `npm run lint`, `npm run typecheck`, `npm test` y `npm run build`, según la decisión "checks locales antes de push".
11. **T11, README y versión**: en `frontend/README.md`, entrada **1.2.0** con: WebP único y anchos `64-1440`; portada optimizada y LCP prioritario; `IntentLink`; capa inferior en vista rápida y detalle; montaje diferido en el catálogo; `npm run warm:images` (uso y argumentos); tabla de funciones y hooks (`isOptimizableImageSrc`, `preloadQuickViewImage`, `useNearViewport`, `IntentLink`). `package.json` ya está en 1.2.0. Sin commit.

**`qa-engineer`** (después): validar la spec con su protocolo en test (mediana de 3 ejecuciones) tras desplegar y ejecutar `warm:images`, y escribir `QA - rendimiento-imagenes-catalogo-portada`.

## 7. Tareas operativas del dueño (no las ejecuta ningún agente)

### O1. Regla de caché de Cloudflare para `/_next/image*` (HU-05)

1. En el panel de Cloudflare, abrir la zona `kelororiginalclothing.com`, ir a **Caching → Cache Rules** y pulsar **Create rule**. Nombre: `Next image optimizado (test)`.
2. Expresión (editor): `(http.host eq "tiendafrontendtest.kelororiginalclothing.com" and starts_with(http.request.uri.path, "/_next/image"))`.
3. **Cache eligibility**: *Eligible for cache*.
4. **Edge TTL**: *Use cache-control header if present, bypass cache if not* (Next envía `public, max-age` largo). Como alternativa, *Override origin* a 30 días.
5. **Browser TTL**: *Respect origin*.
6. **Cache key**: mantener la query string completa (incluye `url`, `w` y `q`). Si el plan lo permite, añadir la cabecera `Accept` en *Cache key → Headers* para separar WebP del formato original. `[Especulando]`: esta opción puede estar limitada a planes superiores.
7. Guardar y desplegar la regla.
8. **Verificación** (desde PowerShell o bash, sin credenciales):
   - `curl -s -o NUL -D - -H "Accept: image/webp,*/*" "https://tiendafrontendtest.kelororiginalclothing.com/_next/image?url=<src codificado>&w=384&q=75"`, dos veces: la segunda debe devolver `cf-cache-status: HIT` y tardar 0,3 s o menos (`-w "%{time_total}"`).
   - Repetir con `-H "Accept: image/jpeg"`: `content-type` **no** debe ser `image/webp`. Si lo es (el CDN no distingue variantes) y el plan no permite añadir `Accept` a la clave, el dueño elige entre desactivar la regla o aceptar el riesgo para navegadores sin WebP (Safari < 14 y similares, `[Probable]` < 1 % del tráfico), y deja constancia.
9. Anotarlo en el vault (`Operaciones/`) con fecha, dominio y resultado, sin credenciales. Repetir para producción al promover.

### O2. Conservar la caché de imágenes del servidor entre despliegues (HU-08)

`[Probable]`: Web Deploy borra en el servidor lo que no viene en el paquete (`website.publishproj` excluye `.next/cache`), por lo que `.next/cache/images` se pierde en cada despliegue.

1. En `frontend/website.publishproj` (o en el `.pubxml` en uso), añadir una regla para que Web Deploy no toque la caché de imágenes:
   ```xml
   <ItemGroup>
     <MsDeploySkipRules Include="SkipNextImageCache">
       <ObjectName>dirPath</ObjectName>
       <AbsolutePath>\\\.next\\cache\\images$</AbsolutePath>
     </MsDeploySkipRules>
   </ItemGroup>
   ```
   Solo se conserva `images`, no `fetch-cache`, para no arrastrar datos ISR de la versión anterior.
2. Si se publica con `msdeploy.exe` en línea de comandos, el equivalente es `-skip:objectName=dirPath,absolutePath=\\\.next\\cache\\images$`.
3. Como alternativa menos recomendable, desmarcar *Remove additional files at destination* (deja también archivos obsoletos de builds anteriores).
4. Comprobar que la identidad del pool de IIS tiene permiso de escritura en `<raíz del sitio>\.next\cache\images` (ya escribe hoy).
5. **Verificación**: pedir una URL calentada, desplegar sin cambios de imágenes y volver a pedirla: debe responder `x-nextjs-cache: HIT`. Si no es posible hoy, el calentamiento (O3) es la mitigación mínima.

### O3. Calentar después de cada despliegue (HU-04)

1. Cuando el despliegue termine y el sitio responda, ejecutar desde `frontend/`: `npm run warm:images -- --base https://tiendafrontendtest.kelororiginalclothing.com`.
2. Revisar el informe: debe terminar en 10 minutos o menos y listar OK y fallidas. Los fallos no revierten nada; si persisten, se repite el comando con `--pages` para las rutas afectadas.
3. El script calienta la caché del servidor y el nodo de Cloudflare más cercano al equipo que lo ejecuta. Los demás nodos se llenan con las primeras visitas (servidas en caliente desde el servidor).

## 8. Riesgos y consecuencias

**Positivos**
- Menos transformaciones en frío (un formato y 8 anchos en lugar de 2 y 14) y más aciertos de caché compartidos entre tarjeta, vista rápida y detalle.
- La portada deja de bajar unos 3,6 MB de JPG y el LCP móvil se pide primero.
- Vista rápida y detalle muestran la foto en el primer pintado gracias a la caché del navegador.
- Las primeras tarjetas del catálogo dejan de esperar en cola a las de abajo.
- Despliegues sin "primer visitante penalizado" (calentamiento + O2) y visitas repetidas servidas por el CDN (O1).

**Negativos y mitigaciones**
- **Anchos retirados**: una URL antigua con `w=1920` o `w=390` (HTML en caché de algún navegador o del CDN) recibe un `400` del optimizador. Mitigación: el HTML se regenera en el despliegue (ISR) y Cloudflare no cachea HTML (DYNAMIC). Impacto transitorio y limitado (`[Probable]`).
- **Menor nitidez en pantallas grandes**: con `DETAIL_IMAGE_SIZES` topado y un máximo de 1440, a 1920 px con DPR 1 el detalle se escala unas 1,3 veces. No cambia la maquetación (la spec lo permite: sin cambios de tamaño ni recorte), pero QA debe comparar capturas a 1440 px.
- **Tarjetas diferidas en escritorio**: las tarjetas 5-10 visibles se montan al hidratar. Si la hidratación es lenta, aparecen un poco más tarde que con la carga nativa. Mitigación: la primera fila no depende de la hidratación. Si QA mide una regresión, se sube el umbral a `index < 8` solo con `min-width: 1024px` (en un ajuste posterior).
- **Capa inferior en enlace directo al detalle**: hace una petición extra de w=384 con prioridad baja (unos 20-40 KB). Coste aceptable; suele llegar antes que la nítida y adelanta el primer pintado.
- **Cloudflare y la variante por `Accept`**: hay riesgo de servir WebP a navegadores sin soporte si el plan no permite distinguir la cabecera (O1, paso 8). Lo decide el dueño.
- **Precarga por intención**: si el hover y la apertura no ocurren, se descarga una imagen de 828 px que no se usa. Limitado por el dwell de 65 ms, la prioridad baja y la deduplicación por `src`.
- **Otros enlaces de la cabecera o el menú** pueden seguir haciendo precargas automáticas. Si QA cuenta más de 3, se aplica `IntentLink` a los enlaces responsables (cambio pequeño posterior).
- **Umbral de 3,0 s en frío del catálogo**: depende de cuánto cueste WebP en frío en el servidor de test (unos 0,3 s por imagen, `[Probable]`). Sin calentamiento puede quedar al límite. La mitigación operativa es O2 + O3.

ADR listo para aprobación del dueño (aprobado de antemano por modo urgente --no-pause).

## Nota de implementación (2026-10-28)

Desviación de D1: los `sizes` de las baldosas de `BannerGallery` sí cambiaron. Las baldosas móviles ocultas en escritorio usan `(min-width: 769px) 20vw, (min-width: 640px) 45vw, 50vw`, de modo que a partir de 769 px piden la misma URL que las de escritorio (una sola descarga, sin w=828). Motivo: observación O1 de QA ronda 1; QA ronda 2 confirmó solo w=384 en escritorio. Por debajo de 640 px no hay cambio.
