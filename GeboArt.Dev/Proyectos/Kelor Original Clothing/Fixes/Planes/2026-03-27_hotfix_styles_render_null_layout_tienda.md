---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Hotfix NullReference en _Layout.cshtml (Styles.Render)

Fecha: 2026-03-27

## Objetivo
Evitar caída del sitio por `NullReferenceException` en `@Styles.Render("~/Content/css")` cuando el bundle no está disponible en runtime del hosting.

## Implementación
1. En `Views/Shared/_Layout.cshtml` (CapaPresentacionTienda), verificar si el bundle existe.
2. Si existe, renderizar con `@Styles.Render`.
3. Si no existe, aplicar fallback seguro con `<link>` directos a los CSS equivalentes.

## Criterio de aceptación
- El layout carga sin excepción aunque falle el pipeline de bundles.
