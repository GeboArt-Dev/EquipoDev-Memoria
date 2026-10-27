---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan: Fix Admin Ecommerce Vendedor sin campo ESTADO

## Contexto
Error de compilacion en `CapaPresentacionAdmin`:
- `CS1061: 'Vendedor' does not contain a definition for 'ESTADO'`
- Archivo: `CapaPresentacionAdmin/Controllers/EcommerceController.cs` linea aproximada 1364.

La entidad real `Vendedor` expone `ACTIVO` y no `ESTADO`.

## Metodologia
1. EXPLORE
- Revisar `IsActiveVendor` en `EcommerceController`.
- Confirmar propiedades reales de `CapaEntidad.Vendedor`.
- Buscar otras referencias en Admin a `vendedor.ESTADO`.

2. PLAN
- Eliminar uso de `ESTADO` en la evaluacion de vendedor activo.
- Conservar validaciones de nulidad e identificador.
- Usar exclusivamente `ACTIVO` (sin fallback).

3. IMPLEMENT
- Ajustar `IsActiveVendor(Vendedor vendedor)` para que retorne true solo cuando:
  - `vendedor` no es null,
  - `CODIGO_ID > 0`,
  - `ACTIVO == true`.

4. COMMIT + PR
- Commit del cambio en controlador Admin.
- Push a rama remota.
- Crear/actualizar PR.

## Criterio de aceptacion
- Compila `CapaPresentacionAdmin` sin error CS1061 por `vendedor.ESTADO`.
- No se introducen fallbacks ni mapeos a columnas inexistentes.
