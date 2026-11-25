---
tags: [AgendySuite, qa]
fecha: 2026-11-25
---
# QA - footer por bloques, precio abierto y breadcrumbs

Proyecto: [[Proyectos/AgendySuite/Inicio]] · [[AgendySuite]] · ADR: [[ADR 012 - footer-politicas-internas-y-breadcrumbs]] · [[Fix - Precio abierto en productos]] · [[Implementacion - footer-bloques-precio-abierto-breadcrumbs]]

## Comandos ejecutados
| Comando | Resultado |
|---|---|
| `cd backend; go build ./...` | OK |
| `cd backend; go test ./...` (+ `-count=1` handlers/repository) | OK, todos los paquetes en verde |
| `cd frontend; npm run build` | OK (Next 16, prerender sin error de `useSearchParams`) |
| `node --test frontend/src/__tests__/` (raíz) | 87/87 (75 previos + 12 nuevos de QA) |
| `eslint` por archivo, HEAD vs ahora (sin tocar el árbol, `git show HEAD:` por stdin) | Sin errores nuevos: MainLayout 1/0=1/0, ProductoForm 7/2=7/2, ItemSelectorModal 1/0=1/0, empresas 2/2=2/2, configuracion 13/2=13/2. Archivos nuevos (documentoUtils, breadcrumbs, Breadcrumbs, DocumentFooter): 0/0. `npm run lint` global sigue rojo por deuda previa (~553), no atribuible. |

Tests añadidos: `frontend/src/__tests__/qa_footer_precio_abierto_breadcrumbs.test.mjs` (12 casos).

## Puntos explícitos
- a) Discrepancia precio: front exige > 0, backend acepta >= 0. Fallo seguro (front más estricto); impide crear líneas de precio abierto en 0 desde UI pero la API lo permite. Baja, aceptable y documentada.
- b) `documentoUtils.ts` reconstruido: exports presentes (`parseDocumentNotes`, `getItbisLabel`, `calculateDiscountPercentage`, `parseDocumentFooterBlocks`, `extractFooterBlocksFromNotes`, `upsertFooterBlockInNote`, `DEFAULT_FOOTER_BLOCKS` + tipos). Test automatizado verifica que todo named import de `@/utils/documentoUtils` en `src/` existe; build y 87 tests en verde; `parseDocumentNotes` cubierto por `descuento_porcentaje_footer.test.mjs`.
- c) `cotizaciones/nueva/page.tsx`: un único `export default NuevaCotizacionPage` con `<Suspense>` envolviendo `NuevaCotizacionContent` (que usa `useSearchParams`). Coherente; build genera `/cotizaciones/nueva`. Test lo fija.
- d) Vista pública: `/v/cotizacion/[token]` pasa `empresa.configuracion.notas_cotizacion` a `DocumentFooter`; el backend lo expone en la allowlist `ConfiguracionPublicaResponse.NotasCotizacion` (`BuildEmpresaPublica`), por lo que los bloques se resuelven. OK.
- e) Migración `20261125_productos_precio_abierto.sql`: `ADD COLUMN IF NOT EXISTS ... BOOLEAN NOT NULL DEFAULT FALSE` (idempotente), idéntica en `core_bootstrap.go` (CREATE + postCreate) y `InitProductoTable`; mapeo `precio_abierto -> PR01_PRECIOABIERTO` en `config/db.go`; `db/README.USO.md` actualizado (entrada de PR001 aparece duplicada, cosmético). Migración está staged (`A`) y es la única versionada con `-f`; la `20261125_cotizaciones_fecha_inmutable.sql` está sin versionar (fuera de alcance, ver hallazgos).

## Verificación ADR 012
| Criterio | Test / evidencia | Resultado |
|---|---|---|
| Bloques definibles en Políticas internas con 3 tarjetas y plantillas neutras | `DEFAULT_FOOTER_BLOCKS` sin datos bancarios (test `DocumentFooter sin textos hardcodeados`); panel y "Insertar todos" en empresas/page.tsx (revisión de código) | OK (UI sin validar visualmente) |
| Inserción idempotente con `### Título`, reemplazo en posición | `upsert: añade y es idempotente`; `tres bloques secuenciales + reaplicar`; `reemplaza legacy sin duplicar` | OK |
| Parser literal sin recortes (`Ahorro1010986498` no se concatena) | `bloques con numero de cuenta no se concatenan ni recortan`; CRLF | OK |
| Detección de cuenta solo-lectura, botón copiar `print:hidden` | test numeroCuentaDetectado + estático DocumentFooter | OK |
| Retrocompatibilidad texto libre / encabezados legacy | `texto libre ... íntegro`; `encabezados legacy`; `parseDocumentNotes exportada` | OK |
| Footer 1-3 columnas, sin `dangerouslySetInnerHTML`, línea institucional | revisión + test estático | OK |
| Footer en cotización, factura y vista pública | test `vista publica y vistas internas alimentan DocumentFooter` | OK |
| Breadcrumbs: mapa canónico, raíz oculta, query params, fallback | `breadcrumbs: raíz oculta...`; `mapa canonico ADR 012`; segmento malicioso/`%` inválido | OK |
| Accesibilidad nav/ol/aria-current/aria-hidden/foco, `Suspense` en MainLayout, `print:hidden` | test estático `Breadcrumbs.tsx` + build sin error de prerender | OK |
| `?tab=` sincronizado en empresas y configuración | `router.replace` presente (empresas:488, configuracion:38) | OK (interacción sin validar en navegador) |
| Sin cambios backend ni dependencias nuevas | diff: único backend es el fix de precio abierto/otras tareas | OK |
| Precio abierto: flag persistido, validación en cotización/factura crear+editar | `TestValidarPreciosAbiertosLineas`, `TestValidarPrecioAbiertoDocumento`, `TestProductoJSONPrecioAbierto`; test front en 4 formularios | OK |

## Bugs / hallazgos
- **Media** - Archivos clave sin versionar: `documentoUtils.ts`, `DocumentFooter.tsx`, `DocumentTotals.tsx`, `Breadcrumbs.tsx`, `breadcrumbs.ts`, `FechaEmisionControl.tsx`, `cotizacion-dates.ts`, `types/cotizacion.ts` figuran `??` y las páginas versionadas ya los importan: un commit parcial rompe el build. Este es el origen de la pérdida de contenido de `documentoUtils.ts`. Acción: `git add` de todos antes de commitear. Además `20261125_cotizaciones_fecha_inmutable.sql` requiere `git add -f`.
- **Baja** - Discrepancia precio frontend (>0) vs backend (>=0) (punto a). Unificar criterio con el dueño si se quiere permitir líneas a 0.
- **Baja** - `upsertFooterBlockInNote` ubica el bloque por tipo de título conocido; un bloque con título totalmente personalizado se trata como `custom` y no se reemplaza (se duplicaría al reinsertar). Caso límite no cubierto por ADR.
- **Baja** - Cualquier línea `## x` / `### x` en una nota de texto libre se interpreta como encabezado de bloque `custom` (consecuencia del formato elegido).
- **Baja (desviaciones aceptadas por el dueño)** - `aria-label="Migas de pan"` y enlaces a `/cotizaciones`, `/facturas` en vez de `/ventas` respecto al ADR.
- **Informativa** - `db/README.USO.md` repite la fila de PR001 (líneas 50 y 55).

## Sin validar (no hay navegador)
Aspecto visual del panel de 3 bloques, grid 1-3 columnas en pantalla/impresión/PDF, contraste y foco WCAG real, truncamiento móvil de breadcrumbs, estados carga/vacío/error/deshabilitado de la UI, flujo completo guardar y recargar políticas contra BD, comportamiento de `router.replace` al cambiar pestañas, validación de precio abierto end-to-end contra PostgreSQL (los tests backend usan stub de BD).

## Veredicto: **APROBADO**
Sin bloqueantes ni altos. Condición previa al commit: versionar los archivos nuevos listados en el hallazgo Medio.
