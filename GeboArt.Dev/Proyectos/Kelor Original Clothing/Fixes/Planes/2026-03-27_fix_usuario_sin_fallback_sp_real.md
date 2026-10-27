---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Quitar fallback y corregir SP con columnas reales

Fecha: 2026-03-27

## Objetivo
Eliminar el fallback en codigo C# y corregir en origen (SQL) para que Usuario guardar/modificar use solo columnas reales.

## Acciones
1. Revertir en `CapaDatos/CD_Usuario.cs` el fallback compat agregado para columnas legacy.
2. Mantener flujo normal por `USUARIO_MODIFICAR_WEB` (sin fallback).
3. Crear script SQL nuevo para `USUARIO_INSERTAR_WEB` y `USUARIO_MODIFICAR_WEB` usando columnas reales de `USUARIO`:
   - `VENDEDOR_ID`
   - `ACTIVO`
   - sin depender de `VENDEDOR` ni `ESTADO`.
4. Compilar `CapaDatos` y `CapaNegocio`.
5. Commit y push al PR abierto.

## Entregables
- `CapaDatos/CD_Usuario.cs`
- `Database/2026-03-27_fix_usuario_sp_columnas_reales.sql`
