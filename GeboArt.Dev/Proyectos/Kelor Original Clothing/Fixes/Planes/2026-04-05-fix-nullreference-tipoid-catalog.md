---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Task Plan: Definitive fix for NullReferenceException (TIPO_ID null)

## Problem
When interacting with frontend catalog actions, backend throws:
- `System.NullReferenceException`
- Root cause: calling `.TrimEnd()` over nullable request parameters (`TIPO_ID`, `COLOR_ID`, etc.) in data layer.

## Explore findings
- Exception source: `CD_Tienda_Productos.TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`.
- Controller action `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` forwards request values without normalization.
- Multiple methods in `CD_Tienda_Productos` repeat `.TrimEnd()` on user-input parameters and can fail similarly.

## Minimalist fix strategy
1. Add a single helper `SafeTrim(string)` in `CD_Tienda_Productos`.
2. Replace direct `.TrimEnd()` parameter usage with `SafeTrim(...)` across this class.
3. Harden controller action input normalization:
   - text params normalized to empty string
   - pagination params validated as positive integers with defaults (`pagina=1`, `RegistrosporPagina=12`)
4. Validate by building data/logic projects and checking git diff for focused scope.

## Expected result
- No `NullReferenceException` from null request parameters in catalog flow.
- Stable behavior even when frontend omits filters/pagination values.
- Lower failure surface for similar methods in same data class.
