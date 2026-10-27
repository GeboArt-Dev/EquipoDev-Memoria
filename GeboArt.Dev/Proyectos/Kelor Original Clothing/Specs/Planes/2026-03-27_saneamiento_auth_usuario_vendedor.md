---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan - Sanear identidad de autenticacion (usuario vs vendedor)

Fecha: 2026-03-27

## Objetivo
Evitar inconsistencias de roles/accesos por doble `FormsAuthentication.SetAuthCookie` en login.

## Diagnostico
En `AccesoController.Index(POST)` se autentica primero con el usuario y luego se vuelve a autenticar con el nombre del vendedor. Esto puede sobrescribir `User.Identity.Name` y provocar desalineacion de permisos por usuario.

## Cambios propuestos
1. Mantener una sola identidad autenticada: el usuario (`oUsuario.USUARIO`).
2. Conservar contexto de vendedor solo en `Session["Vendedor"]` y cookie `ID_Vendedor` (ya existente).
3. Endurecer logout para limpiar tambien cookie `ID_Vendedor` y variables de sesion (`Usuario`, `Vendedor`).
4. No modificar matriz de permisos ni consultas de roles existentes.

## Verificacion
- Revisar que no existan otros `SetAuthCookie` en Admin aparte del login.
- Verificar que `User.Identity.Name` se use para resolver usuario (no vendedor).
- Confirmar diff y estado limpio de rama.

## Entregables
- `CapaPresentacionAdmin/Controllers/AccesoController.cs`
- Commit en rama `fix/mejoras-correccion-errores`.
- PR #30 actualizado.
