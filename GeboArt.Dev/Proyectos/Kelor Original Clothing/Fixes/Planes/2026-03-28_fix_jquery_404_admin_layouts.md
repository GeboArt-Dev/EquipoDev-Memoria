---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan Detallado - Fix jQuery 404 en Admin

Fecha: 2026-03-28

## Problema
- La app Admin carga rutas `~/Scripts/jquery-3.4.1(.min).js` que no existen en `CapaPresentacionAdmin/Scripts`.
- Al fallar jQuery, plugins dependientes (`DataTables`, `loadingoverlay`, `jquery-ui`) lanzan `jQuery is not defined`.

## Estrategia
1. Reemplazar referencias de `jquery-3.4.1*` por `jquery-3.7.1.min.js` en vistas Admin.
2. Verificar que no queden referencias huérfanas en `CapaPresentacionAdmin/Views`.
3. Commit y push a la rama activa para validación inmediata.

## Alcance
- `CapaPresentacionAdmin/Views/Shared/_Layout.cshtml`
- `CapaPresentacionAdmin/Views/Acceso/Index.cshtml`
- `CapaPresentacionAdmin/Views/Acceso/Restablecer_Clave.cshtml`

## Resultado esperado
- Desaparece el 404 de jQuery.
- Se elimina la cascada de errores `jQuery/$ is not defined`.
