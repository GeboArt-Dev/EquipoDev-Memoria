---
tags: [AgendySuite, revision]
---

# Revisión - devfix PDF cortado en Drive (v0.3.1)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · Fecha: 2026-11-26 · Revisor: code-reviewer · Persistido por el orquestador (el revisor es solo lectura).
Relacionado: [[Fixes/Fix - PDF cortado en Drive]] · [[QA/QA - pdf-cortado-drive]]

## Veredicto: APROBADO (0 bloqueantes)
Verificación: 116/116 tests .mjs, `tsc` y `npm run build` OK, eslint del helper 0 problemas, lint de las dos páginas igual que HEAD (17 y 28, sin nuevos).
Revisado y conforme: matemática de offsets/escala (páginas contiguas, sin huecos ni solapes), tapado blanco, regla de cola (no recorta si el bloque cruza el límite), casos límite (A4 exacto, 5+ páginas, bloque gigante, NaN, display:none, marca de agua), seguridad, DoD (0.3.1 en package.json, lock y README).

## Hallazgos
- **Medio** `pdfPaginado.ts:40-41`: `colaMaxMm = 12` fijo; el padding inferior (48 px) equivale a 48·210/offsetWidth mm (14,3 mm a 704 px). Con barra lateral en portátil la hoja casi en blanco reaparece. Corrección: `colaMaxMm` desde el `paddingBottom` real. → en corrección.
- **Bajo** `:70-74,:101`: elementos con fondo/borde sin texto no cuentan en `ultimoContenidoPx`; el tapado blanco podría cubrir decoración en la cola. Se mitiga con la corrección del Medio.
- **Bajo** `:72-77`: la marca de agua ANULADA y las cintas anulan los puntos seguros (corte cosmético). → `closest('.pointer-events-none')`.
- **Bajo** QA-PDF-03: `pixelRatio: 2` supera límites de canvas con ~13 páginas (Chrome/Firefox) o ~3,7 (iOS Safari); limitación previa, no tocada.
- **Bajo** `:17` O(n²) en `filtrarPuntosSeguros`; `Math.max(...arr)`. Opcional.
- **Bajo** QA-PDF-02: `getBoundingClientRect` con transforms; sin efecto hoy.

## Sin validar
PDF rasterizado (antialiasing del borde), subida real a Drive con sesión, cotización/factura reales y ANULADA, Firefox/Safari.
