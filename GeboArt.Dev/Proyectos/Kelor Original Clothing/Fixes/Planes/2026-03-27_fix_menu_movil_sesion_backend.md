---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix menu no carga en movil (Backend Admin)

Fecha: 2026-03-27

## Contexto
En `CapaPresentacionAdmin`, el menú lateral se habilita en cliente luego de consultar `Usuario/USUARIO_BUSCAR_WEB` con `CODIGO_ID` tomado de la cookie `ID_Kelor` embebida en Razor.

En móvil, cuando la cookie no llega (o llega vacía) aunque exista sesión/autenticación, la consulta devuelve vacío y el menú queda oculto, dejando la app inoperante.

## Objetivo
Hacer robusta la resolución de usuario autenticado para que el menú cargue aunque falle la cookie en móvil.

## Estrategia
1. Agregar en `UsuarioController` una acción `USUARIO_ACTUAL_WEB` que resuelva el usuario actual con esta prioridad:
   - cookie `ID_Kelor`
   - `Session["Usuario"]`
   - `User.Identity.Name` (consulta por usuario)
2. Ajustar `USUARIO_BUSCAR_WEB` para fallback interno si `CODIGO_ID` viene vacío.
3. Actualizar `_Layout.cshtml` (Admin) para:
   - usar un `resolvedAdminId` (cookie o sesión) al iniciar,
   - si no hay id directo, consultar `USUARIO_ACTUAL_WEB` y pintar menú con esa respuesta,
   - mantener redirección a login solo cuando definitivamente no hay usuario autenticado.
4. Fortalecer validación de acceso en `HomeController` y `UsuarioController` para aceptar sesión además de cookie.
5. Verificación rápida por inspección:
   - no romper flujo actual desktop,
   - asegurar que el menú se pinta con cualquiera de las rutas de resolución.

## Riesgo y mitigación
- Riesgo: duplicar lógica de pintado de menú en JS.
  - Mitigación: extraer función `renderMenuFromItem(item)` y reutilizar.
- Riesgo: introducir rutas JSON incompatibles.
  - Mitigación: mantener formato `{ data = [...] }` igual al existente.

## Entregables
- Cambios en:
  - `CapaPresentacionAdmin/Controllers/UsuarioController.cs`
  - `CapaPresentacionAdmin/Controllers/HomeController.cs`
  - `CapaPresentacionAdmin/Views/Shared/_Layout.cshtml`
- Commit en rama actual.
- PR actualizado o nuevo según estado.
