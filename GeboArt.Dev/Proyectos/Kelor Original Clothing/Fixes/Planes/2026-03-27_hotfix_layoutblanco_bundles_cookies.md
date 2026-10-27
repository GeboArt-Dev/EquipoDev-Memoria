---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Hotfix adicional runtime en layouts de Tienda

Fecha: 2026-03-27

## Objetivo
Reducir errores de runtime en hosting por dos fuentes:
1. Bundles nulos (`Styles.Render` / `Scripts.Render`).
2. Cookies faltantes en Razor (`Request.Cookies["..."].Value`).

## Implementación
1. Aplicar null-safe para cookies críticas en `_LayoutBlanco.cshtml`.
2. Agregar fallback de CSS y JS cuando no exista bundle.
3. Agregar fallback de `Scripts.Render` también en `_Layout.cshtml`.

## Criterio de aceptación
- La app no falla por ausencia de bundles o cookies en primer acceso.
