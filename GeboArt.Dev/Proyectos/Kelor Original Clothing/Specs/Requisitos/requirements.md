---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Requisitos del Frontend Kelor

## Objetivo
Frontend web para catálogo de 4,000+ productos, multi-idioma, login, carrito y pasarela, integrado con backend ASP.NET.

## Stack base
- Next.js (App Router)
- React + TypeScript
- Tailwind CSS v4
- ESLint

## Estrategia de render
- ISR (revalidate) para listados y detalles de producto.
- SSR para páginas con sesión (carrito, checkout, perfil).
- CSR para interacciones (filtros, carrito local, favoritos).

## i18n
- Rutas por idioma en `/[locale]/...`.
- Idiomas y default provienen de `GET /api/public/config`.
- Diccionarios en runtime vía `GET /api/public/i18n/{locale}`.
- Fallback local si el backend no está disponible.
- Si un locale no está activo, se redirige al default.

## Estado de la app
- React Context o Zustand para carrito, sesión y preferencias.

## SEO
- Metadata dinámica por producto/categoría.
- OpenGraph y JSON-LD para productos.

## Imágenes
- `next/image` con optimización automática.

## Performance
- Paginación server-side.
- Prefetch de rutas.
- Lazy loading.

## Escalabilidad (4,000+ productos)
- Generar páginas con ISR para evitar builds enormes.
- Cacheo de catálogos en servidor (Redis o memoria).
- Filtros y búsqueda server-side.

## Login + Carrito
- Auth por cookie HttpOnly (token o sesión en backend).
- Carrito anónimo en `localStorage` con sincronización al loguear.
- Carrito autenticado persistido en backend.

## Pasarela
- Checkout SSR.
- Redirección a pasarela (Stripe/MercadoPago/PayPal) + webhook en backend.

## Hosting propio (frontend)
- Next.js en Node detrás de Nginx/Apache/IIS (reverse proxy).
- Gzip/Brotli, cache de assets estáticos y HTTPS.
- Opción robusta: Docker + PM2 (auto-restart).
- CDN opcional para `/_next/static` e imágenes.

## Estructura sugerida
- `app/[locale]/` para rutas por idioma.
- `src/components/`, `src/hooks/`, `src/lib/`, `src/services/`.

## Lineamientos de diseño (propuesta)
Paleta de colores:
- Negro profundo (#000000) para fondo principal.
- Blanco puro (#FFFFFF) para tipografía y contraste.
- Gris oscuro (#333333) para elementos secundarios.

Tipografías:
- Primaria: Montserrat / Bebas Neue (bold, mayúsculas).
- Secundaria: Open Sans / Lato (textos largos).

Estilo visual:
- Minimalismo gráfico, espacios negativos y líneas limpias.
- Estética editorial monocromática.
- Actitud masculina y urbana.

Componentes base:
- Layout global (`Layout.tsx`).
- Header con logo y menú principal.
- Footer con enlaces básicos.
- ProductCard con imagen, nombre, precio y botón minimalista.
- BannerSlideshow con destacados.

## Fuentes y referencias
- Next.js: documentación oficial.
- React: React Docs.
- Tailwind CSS: buenas prácticas oficiales.
- Framer Motion: guía oficial.
- i18next: integración con React.
- Accesibilidad: WCAG (W3C).

## Administración de contenido desde backend
CMS Headless (recomendado):
- Strapi, Directus, Sanity, Contentful, Payload.

Panel administrativo propio:
- Backoffice simple para banners, promociones, textos y links.

Contenido en JSON administrado:
- Más simple, pero requiere acceso técnico.

## Propuesta práctica sin CMS externo
Menú editable desde backend:
- Tabla/entidad `MenuItems` con `titulo`, `url`, `orden`, `activo`, `locale`.
- Endpoint: `GET /api/public/menu?locale=es`.
- El cliente cambia orden y títulos desde un panel simple.

Banners dinámicos según ventas:
- Backend calcula destacados con lógica de negocio (top ventas 7/30 días, stock alto + margen alto, productos nuevos).
- Endpoint: `GET /api/public/banners?locale=es`.
- Campos esperados: `titulo`, `subtitulo`, `cta`, `urlDestino`, `urlImagen`, `prioridad`, `activo`, `expiracion`.

Frontend:
- Solo consume y renderiza.
- ISR/SSR para cachear banners y menú.

## Estado actual reportado
- El cliente puede modificar el orden y opciones del menú.
- Los banners deben variar según comportamiento de ventas.
- Las imágenes se administran en el backend.

## Decisiones abiertas
- ¿El backend actual ya tiene panel admin para menú y banners?
- ¿Modo manual, automático por ventas, o mixto con prioridad manual?
- ¿Se requiere CMS externo para textos legales/páginas estáticas?
- ¿Contrato JSON final para menú y banners (campos, orden, locales)?