---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - Buscar no muestra productos sin inventario

Fecha: 2026-04-16  
Repositorio: `frontend`  
Caso validado: `FADOCOGR-M` aparece en sugerencias aunque backend reporta sin existencia.

## EXPLORE (resultado)
- Endpoint afectado: `app/api/public/search/route.ts`.
- Hallazgo: no existia filtro por inventario ni por estado activo en:
  - sugerencias por codigo (`fetchDetalleProducto`)
  - sugerencias por modelos (`fetchModelosPorTipo`)
  - bloque de tendencias (`fetchRecientesHome`)
- Confirmacion backend local de `FADOCOGR-M`:
  - `CANTIDAD = 0`
  - `CANTIDAD_DISPONIBLE = 0`
  - `ACTIVO = false`

## PLAN (minimalista)
1. Centralizar validacion de disponibilidad en el endpoint de busqueda:
   - si `ACTIVO === false`, excluir.
   - si no hay `stock` numerico positivo, excluir.
2. Aplicar la validacion a productos y tendencias.
3. Ejecutar `npm run lint`.
4. Commit y push.
5. Actualizar PR existente.

## Criterio de aceptacion
- `FADOCOGR-M` no debe salir en la seccion `PRODUCTOS` del buscador.
- El endpoint de sugerencias no debe devolver productos sin inventario confirmado.
