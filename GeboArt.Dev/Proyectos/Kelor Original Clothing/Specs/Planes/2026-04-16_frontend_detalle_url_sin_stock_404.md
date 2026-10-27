---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - Detalle por URL no accesible sin stock

Fecha: 2026-04-16  
Repositorio: `frontend`  
Contexto: despues de corregir listado y buscador, faltaba bloquear acceso por URL directa al detalle.

## EXPLORE (resultado)
- `app/[locale]/[slug]/[codigo]/page.tsx` consume `getProductDetailData`.
- `getProductDetailData` tenia fallback que fabricaba detalle cuando:
  - codigo vacio
  - no habia filas de backend
  - error al consultar backend
- Eso permitia mostrar paginas de detalle aunque el item no tuviera existencia o no existiera.

## PLAN (minimalista)
1. Crear error de dominio para detalle no disponible (sin inventario/no encontrado).
2. En `getProductDetailData`:
   - eliminar fallback para codigo vacio/no encontrado.
   - validar disponibilidad estricta del item base (`stock > 0` y no inactivo).
   - lanzar error de no disponible cuando no cumpla.
3. En pagina detalle:
   - traducir ese error a `notFound()` (404).
4. En APIs publicas de detalle/resumen:
   - devolver `404` cuando el producto no este disponible.
5. Ejecutar `npm run lint`.

## Criterio de aceptacion
- URL directa de item sin stock debe responder 404 (pagina y APIs).
- No usar fallback visual para esconder ausencia real de inventario.
