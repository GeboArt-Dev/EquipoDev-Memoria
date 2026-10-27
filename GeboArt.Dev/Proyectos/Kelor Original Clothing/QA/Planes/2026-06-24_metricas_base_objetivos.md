---
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, qa]
adaptado: 2026-10-26
---

# Monitoreo de Métricas de Rendimiento y SEO

Este documento establece la línea base de métricas de rendimiento y accesibilidad, así como los objetivos de mejora para el proyecto.

## 1. Métricas Iniciales (Línea Base)

Basado en la evaluación de Lighthouse y Web Vitals más reciente:

| Categoría | Puntuación / Valor Actual | 
| --- | --- |
| **Performance (Rendimiento)** | *[Por definir / Llenar tras última prueba]* |
| **Accessibility (Accesibilidad)** | *[Por definir / Llenar tras última prueba]* |
| **Best Practices** | *[Por definir / Llenar tras última prueba]* |
| **SEO** | *[Por definir / Llenar tras última prueba]* |

**Core Web Vitals:**
- **LCP (Largest Contentful Paint):** *[Por definir]*
- **FID (First Input Delay) / INP (Interaction to Next Paint):** *[Por definir]*
- **CLS (Cumulative Layout Shift):** *[Por definir]*

## 2. Herramientas Integradas

- **Google Search Console**: Configurada mediante la meta etiqueta de verificación en el `layout.tsx` principal.
- **Lighthouse CI**: Instalado localmente (`@lhci/cli`) con comando `npm run lhci` disponible.

## 3. Objetivos de Mejora

El objetivo principal es asegurar una experiencia de usuario fluida y un buen posicionamiento orgánico.

| Métrica | Objetivo Mínimo |
| --- | --- |
| Lighthouse Performance | > 90 |
| Lighthouse Accessibility | > 95 |
| Lighthouse Best Practices | > 90 |
| Lighthouse SEO | 100 |
| LCP | < 2.5s (Bueno) |
| CLS | < 0.1 (Bueno) |

## 4. Próximos Pasos

1. Ejecutar Lighthouse sobre la versión de producción actual para reemplazar los placeholders de este documento.
2. Identificar el principal cuello de botella en `Performance` (ej. carga de imágenes o JavaScript no diferido).
3. Monitorear mensualmente para garantizar que no haya regresiones en los Core Web Vitals.
