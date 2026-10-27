---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan SEO frontend (tecnico + textual)

Fecha: 2026-05-29
Repo: `frontend`
Objetivo: mejorar indexabilidad, estructura en resultados de busqueda y calidad semantica del contenido visible.

## 1) Explore (hecho)
- Validar stack y puntos SEO existentes.
- Detectar faltantes de indexacion:
  - No existen `app/robots.ts` ni `app/sitemap.ts`.
  - Metadata global limitada (sin `metadataBase`, sin `title.template`, sin OG/Twitter global).
  - Varias rutas transaccionales/cuenta potencialmente indexables por ausencia de `generateMetadata` dedicada en `[slug]`.
- Detectar brechas textuales:
  - `meta.title` y `meta.description` base genericos.
  - Textos de `home.subtitle` y descripciones de catalogo/cuenta orientados a implementacion, no a intencion de busqueda.

## 2) Implementar (sin fallback)
### 2.1 SEO tecnico
1. Agregar `frontend/app/robots.ts` con:
- `allow` para sitio publico.
- `sitemap` apuntando a `/sitemap.xml`.
- bloqueo explicito de rutas API (`/api/`) y parametros de sesion compartida (`*APRO*`) para reducir ruido.

2. Agregar `frontend/app/sitemap.ts` con URLs canonicas minimas:
- Home por locale (`/es`, `/en`).
- Slugs publicos de contenido/comercial (`catalog`, `about`, `contact`, legales, favoritos/catalogo si aplica publico).
- Excluir rutas privadas/transaccionales de cuenta/autenticacion/carrito para no promoverlas en indexacion.

3. Fortalecer metadata raiz en `frontend/app/layout.tsx`:
- `metadataBase` usando dominio productivo.
- `title.default` + `title.template`.
- `description` base, `applicationName`, `alternates.canonical` raiz.
- Open Graph y Twitter card base.

4. Fortalecer metadata por locale en `frontend/app/[locale]/layout.tsx`:
- `alternates.languages` (`es`, `en`) + canonical por locale.
- `openGraph.locale`/`alternateLocale`.
- heredar descripcion del diccionario para coherencia semantica.

5. Agregar `generateMetadata` en `frontend/app/[locale]/[slug]/page.tsx`:
- title/description por tipo de pagina (reusar `pageCopy`).
- `robots: noindex,nofollow` para: carrito, login/registro, activar/reset, cuenta, pedidos, notificaciones, recientes.
- `index,follow` para rutas publicas (catalogo, nosotros, contacto, legales, favoritos).
- canonical por slug resuelto de locale.

### 2.2 SEO textual
6. Mejorar copy SEO base en:
- `frontend/dictionaries/es.ts`
- `frontend/dictionaries/en.ts`
Campos: `meta.title`, `meta.description`, `home.subtitle`, `catalogPage.description`, `aboutPage.description`, `contactPage.description`.
Criterio: lenguaje comercial real, keywords naturales, sin sobreoptimizacion.

## 3) Verificacion
- Ejecutar `npm run lint` en `frontend`.
- Revisar compilacion tipada de metadatos (sin errores TS).
- Verificar presencia de:
  - `/robots.txt`
  - `/sitemap.xml`
  - meta canonical/robots en rutas clave.

## 4) Documentacion
- Actualizar `frontend/README.TECNICO.md` con entrada nueva (orden cronologico descendente) detallando:
  - nuevos archivos SEO,
  - criterio de indexacion/noindex,
  - decisiones textuales base.
