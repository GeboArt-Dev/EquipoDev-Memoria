---
tags: [AgendySuite, implementacion, frontend]
fecha: 2026-11-25
---
# Implementación frontend - footer por bloques, precio abierto, breadcrumbs

Proyecto: [[Proyectos/AgendySuite/Inicio]] · ADR: [[ADR 012 - footer-politicas-internas-y-breadcrumbs]] · Fix backend: [[Fix - Precio abierto en productos]]

## Archivos
- Nuevos: `frontend/src/components/Breadcrumbs.tsx`, `frontend/src/utils/breadcrumbs.ts`, `frontend/src/__tests__/footer_bloques_politicas.test.mjs`.
- Modificados: `utils/documentoUtils.ts` (parseDocumentFooterBlocks, upsertFooterBlockInNote, extractFooterBlocksFromNotes, DEFAULT_FOOTER_BLOCKS), `components/DocumentFooter.tsx`, `components/MainLayout.tsx`, `components/ProductoForm.tsx`, `components/ItemSelectorModal.tsx`, `app/empresas/page.tsx`, `app/configuracion/page.tsx`, `app/cotizaciones/{nueva,editar/[id]}/page.tsx`, `app/facturas/{nueva,editar/[id]}/page.tsx`, `README.md`.

## Resultados
- `node --test frontend/src/__tests__/` (desde la raíz del repo): 75/75.
- `npm run build`: OK. `npm run lint`: rojo por deuda previa (553 errores any/set-state-in-effect en todo el repo); sin reglas nuevas en archivos tocados.

## Desviaciones
- Breadcrumb `aria-label="Migas de pan"` (orden del dueño) en lugar de "Ruta de navegación".
- Cotizaciones/Facturación enlazan a `/cotizaciones` y `/facturas` (listados reales) en vez de `/ventas`; Facturación nueva = Ventas / Facturación / Nueva factura.
- Footer: encabezado de columna por tipo de bloque (Métodos de Pago...) + título del bloque en negrita, según imagen 2.
- Precio abierto: front exige > 0; backend acepta >= 0.
- `cotizaciones/nueva/page.tsx` no tenía `export default` en el árbol (WIP de otra tarea con Suspense); se añadió el wrapper `NuevaCotizacionPage`.
