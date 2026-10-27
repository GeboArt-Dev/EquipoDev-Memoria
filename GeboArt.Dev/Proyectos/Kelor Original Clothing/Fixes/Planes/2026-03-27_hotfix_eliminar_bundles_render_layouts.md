---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Hotfix definitivo Runtime en Layouts MVC

Fecha: 2026-03-27

## Problema
En hosting sigue ocurriendo `NullReferenceException` en `@Styles.Render("~/Content/css")` y potencialmente en accesos directos a cookies (`Request.Cookies["..."].Value`).

## Accion aplicada
1. Reemplazo de `@Styles.Render` por `<link>` directos en layouts principales.
2. Reemplazo de `@Scripts.Render` por `<script>` directos en layouts principales.
3. Hardening null-safe para cookies en layouts (`CLIENTE_ID`, `CLIENTE_NOMBRE`, `PRIMER_INICIO`, `YOUTUBE`, `ID_Kelor`).

## Layouts cubiertos
- `CapaPresentacionTienda/Views/Shared/_Layout.cshtml`
- `CapaPresentacionTienda/Views/Shared/_LayoutBlanco.cshtml`
- `CapaClienteTienda/Views/Shared/_Layout.cshtml`
- `CapaPresentacionAdmin/Views/Shared/_Layout.cshtml`

## Resultado esperado
- La aplicacion ya no depende del pipeline de bundles para renderizar la vista.
- Se evita `NullReferenceException` por cookies faltantes en primer acceso.
