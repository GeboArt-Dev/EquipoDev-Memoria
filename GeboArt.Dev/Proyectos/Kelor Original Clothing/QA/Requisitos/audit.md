---
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, qa]
adaptado: 2026-10-26
---

# Auditoría del Frontend (catalogo-kelor)

Fecha: 9 de febrero de 2026

## Alcance
- `catalogo-kelor/app`
- `catalogo-kelor/components`
- `catalogo-kelor/lib`
- `catalogo-kelor/src`
- `catalogo-kelor/dictionaries`
- Configuración: `catalogo-kelor/package.json`, `catalogo-kelor/next.config.ts`, `catalogo-kelor/tsconfig.json`

## Resumen ejecutivo
- Base sólida con App Router, i18n en runtime y fallback local.
- Rutas duplicadas ES/EN generan URLs adicionales no deseadas.
- El atributo `lang` del HTML está fijo en español.
- Falta definir estrategia explícita de cache/revalidación para datos destacados.
- Hay divergencias entre lineamientos de diseño y el estado actual del UI.

## Hallazgos

### 1. Duplicación de rutas ES/EN (Severidad: Media)
Evidencia:
- `catalogo-kelor/app/[locale]/about` y `catalogo-kelor/app/[locale]/nosotros`
- `catalogo-kelor/app/[locale]/contact` y `catalogo-kelor/app/[locale]/contacto`
- `catalogo-kelor/app/[locale]/catalog` y `catalogo-kelor/app/[locale]/catalogo`
- `catalogo-kelor/app/[locale]/cart` y `catalogo-kelor/app/[locale]/carrito`
- `catalogo-kelor/app/[locale]/account` y `catalogo-kelor/app/[locale]/cuenta`
- `catalogo-kelor/app/[locale]/orders` y `catalogo-kelor/app/[locale]/pedidos`
- `catalogo-kelor/app/[locale]/notifications` y `catalogo-kelor/app/[locale]/notificaciones`
- `catalogo-kelor/app/[locale]/recent` y `catalogo-kelor/app/[locale]/recientes`
- `catalogo-kelor/app/[locale]/favorites` y `catalogo-kelor/app/[locale]/favoritos`
- `catalogo-kelor/app/[locale]/register` y `catalogo-kelor/app/[locale]/registro`

Impacto:
- URLs duplicadas para un mismo contenido.
- Riesgo de SEO duplicado y analítica fragmentada.
- Inconsistencia con los slugs definidos en `catalogo-kelor/lib/routes.ts`.

Acción sugerida:
- Mantener una sola ruta por locale.
- Eliminar las carpetas duplicadas o agregar redirects canonicales.
- Centralizar en los slugs de `catalogo-kelor/lib/routes.ts`.

### 2. `lang` fijo en `<html>` (Severidad: Media)
Evidencia:
- `catalogo-kelor/app/layout.tsx` define `lang="es"`.

Impacto:
- Accesibilidad y SEO incorrectos en `/en` y otros locales.

Acción sugerida:
- Definir una estrategia de `lang` dinámico (por ejemplo, middleware que guarde locale en cookie/header y leerlo en root layout).
- Documentar el comportamiento esperado por locale.

### 3. Cache/Revalidación de destacados (Severidad: Baja/Media)
Evidencia:
- `catalogo-kelor/app/[locale]/page.tsx` usa `tiendaApi.fetchFeatured` sin `next.revalidate` ni `cache` explícitos.

Impacto:
- Riesgo de datos obsoletos o cache indefinido en ISR/SSR.

Acción sugerida:
- Definir `export const revalidate = <segundos>` en la página, o
- Usar `fetch` con `next: { revalidate: ... }` o `cache: "no-store"` según necesidad.

### 4. Endpoint de relacionados reutiliza destacados (Severidad: Baja)
Evidencia:
- `catalogo-kelor/src/services/endpoints.ts` usa el mismo endpoint para `relacionadosDetalle` y destacados.

Impacto:
- Posible mismatch si el backend distingue entre ambos casos.

Acción sugerida:
- Confirmar con backend el endpoint correcto para relacionados.

### 5. Divergencia de diseño vs requisitos (Severidad: Baja)
Evidencia:
- `catalogo-kelor/app/globals.css` usa paleta en grises y `catalogo-kelor/app/layout.tsx` carga fuentes Geist.
- Los requisitos proponen negro/blanco y fuentes Montserrat/Bebas Neue + Open Sans/Lato.

Impacto:
- Inconsistencia entre documentación y UI actual.

Acción sugerida:
- Decidir el sistema de diseño oficial y alinear el código o los requisitos.

### 6. Imágenes remotas no configuradas (Severidad: Baja)
Evidencia:
- `catalogo-kelor/next.config.ts` no define `images.remotePatterns`.

Impacto:
- Si el backend retorna URLs externas para banners/productos, `next/image` puede fallar.

Acción sugerida:
- Agregar dominios/remotePatterns cuando se confirme el host de imágenes.

## i18n (estado actual)
- Configuración vía `getPublicConfig` y `resolveLocale`.
- Diccionarios remotos desde `api/public/i18n/{locale}` con fallback local.
- Redirección a locale por defecto si el solicitado no está activo.

## Menú y banners (estado actual)
- `getMenu` y `getBanners` consumen `api/public/menu` y `api/public/banners`, con fallback a `src/data`.
- Cacheado con `next: { revalidate: 60 }`.

## Configuración base
- Next.js 16.1.6, React 19.2.3, TypeScript 5, Tailwind v4.
- Alias `@/*` definido en `catalogo-kelor/tsconfig.json`.

## Acciones recomendadas (prioridad)
- Resolver rutas duplicadas y definir slug único por locale.
- Definir estrategia de `lang` dinámico.
- Acordar cache/revalidación para datos destacados.
- Validar endpoints y contratos JSON para menú/banners.
- Alinear sistema de diseño vs requisitos.

## Notas
- No se ejecutaron tests.
- Auditoría limitada al frontend; backend fuera de alcance.