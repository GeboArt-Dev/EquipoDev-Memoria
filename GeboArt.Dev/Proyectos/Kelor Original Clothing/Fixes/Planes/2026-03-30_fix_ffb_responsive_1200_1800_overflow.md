---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - FFB responsive 1200-1800 (overflow)

## Contexto
En FFB, cuando el ancho de pantalla cae entre `1200px` y `1800px`, algunos elementos visuales se rompen y sobrepasan su contenedor.

## EXPLORE
1. Revisar layout/styling de `Pedido_Registros` y `Pedido_Consulta V2`.
2. Identificar anchos fijos, `min-width` y `white-space: nowrap` que causen desborde en breakpoints intermedios.

## PLAN
1. Añadir media query de hardening (`1200px` a `1800px`) en `Pedido_Registros.cshtml`:
   - permitir wrap en botones largos.
   - bajar restricciones de anchos mínimos en grids intermedios.
   - forzar `min-width: 0` en hijos de grid/flex críticos.
2. Añadir reglas de contención de texto y layout en tarjetas/listados laterales para evitar desborde horizontal.
3. Añadir un ajuste pequeño en `pedido-consulta.v2.css` para chips largos.
4. Verificar que no haya cambios funcionales, solo visuales.

## IMPLEMENT
- Ajustes CSS puntuales, sin tocar lógica JS ni backend.

## COMMIT + PR
- Commit único con mensaje de fix responsive y PR en rama actual.
