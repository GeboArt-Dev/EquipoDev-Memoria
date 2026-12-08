---
tags: [CheckIn, qa]
---
# QA - devfix desborde horizontal móvil y copy de los tours (v0.3.2)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - devfix-ui-overflow-movil-y-copy-tour|Fix v0.3.2]]. Origen: U-1 y U-2 de [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - UI-Navegador-Release-0-3-1|QA UI 0.3.1]].

## Verificación automatizada (2026-12-08)
| Comprobación | Resultado | Exit |
|---|---|---|
| `npx tsc --noEmit` | OK | 0 |
| eslint sobre 7 .ts/.tsx modificados vs HEAD | OK: 0 errores; 2 warnings (`beforeEach`, `vi` sin uso en `tour-catalog.test.ts`) ya presentes en HEAD, no introducidos | 0 |
| `npm test` (vitest + Flight) | OK: 2.943 passed / 43 skipped; Flight 5/5 | 0 |
| `npm run build` | OK | 0 |

## Criterios
| Criterio | Test / evidencia | Resultado |
|---|---|---|
| U-1: sin desborde horizontal a 375 px | `tests/qa-admin-overflow-movil.test.ts` (relative, overflow-x-clip, w-full; clases del Topbar) + navegador del orquestador (docW 375 en 10 vistas; scroll interno de tablas; tour scrollX 0) | OK |
| Escritorio sin regresión (768/1024/1180/1280) | Navegador del orquestador: docW = clientWidth, campana y avatar visibles | OK |
| U-2: título y paso 2 del tour de Turnos | `tour-catalog.test.ts` + navegador | OK |
| Copy de tours = etiqueta real | Ver tabla siguiente | OK |
| Versión 0.3.2 coherente | package.json:3, package-lock.json:3 y :9, README:7 (y sección del fix en README:22) | OK |

## Revisión de `overflow-x-clip` (layout admin, `src/app/admin/layout.tsx:29`)
Sin riesgo. Los `absolute ... right-*` dentro de páginas admin son adornos pequeños dentro de su propio contenedor `relative` (holidays-tab:136, privacy-tab:120, live-table:116, dgt-filing-dialog:283); el de topbar:136 está fuera del contenedor con clip. Los diálogos y drawers (turnos, nómina, cortes, puestos, etc.) usan overlays `fixed`/portal. No hay menús desplegables ni popovers `absolute` anclados al borde derecho. Único tooltip absoluto: `src/components/dgt/dgt-deadline-badge.tsx:213` (`bottom-full left-1/2 -translate-x-1/2 max-w-xs`), usado en `novedades-report.tsx:244` y `novedad-detail-drawer.tsx:124`; está centrado y el padding del contenedor (px-4 a px-8) está dentro del clip, así que solo se recortaría con un badge pegado al borde derecho en móvil (riesgo bajo, preexistente en comportamiento, no bloqueante). Los tooltips de Recharts viven dentro de su propio wrapper.

## Texto del tour vs. botón real y selector `data-tour`
| Texto del catálogo | Etiqueta real (archivo:línea) | `data-tour` del paso | Resultado |
|---|---|---|---|
| «Editar horario y datos» | collaborator-shift-modal.tsx:243 | turnos-assign-btn (:241) | OK |
| «Guardar cambios» (Turnos) | collaborator-shift-modal.tsx:386 | turnos-save-btn (:385) | OK |
| «+ Agregar colaborador» | collaborators-table.tsx:276 | collab-add-btn (:269) | OK |
| «Crear empleado» | employee-form.tsx:289 | collab-submit-btn (:289) | OK |
| «+ Agregar sucursal» | branches-table.tsx:140 | branch-add-btn (:133) | OK |
| «Crear sucursal» | branch-form.tsx:55 | branch-save-btn (:55) | OK |
| «+ Nuevo Periodo» | payroll-dashboard.tsx:70 | payroll-period-select (:65) | OK |
| «Recalcular» | nomina/[id]/period-detail-view.tsx:176 | payroll-calculate-btn (:169) | OK |
| «Aprobar y Cerrar Periodo» | period-detail-view.tsx:202 | payroll-close-btn (:197) | OK |
| «Descargar PDF Oficial» | daily-cut-table.tsx:252 (title) | corte-export-btn (:247) | OK |
| «Vincular por QR» | device-client-view.tsx:56 | device-pair-btn (:51) | OK |

## Bugs encontrados
Ninguno bloqueante. Observaciones menores no bloqueantes:
- O-1 (baja, preexistente): los pasos 2 y 3 del tour de Nómina apuntan a botones que solo existen en `/admin/nomina/[id]`, no en el listado; el tour sigue activo en la subruta por el `routeMatch` por prefijo, pero el usuario debe abrir un período para verlos.
- O-2 (baja): el tooltip del `DgtDeadlineBadge` podría recortarse en el borde derecho en móvil.

## Veredicto
**APROBADO**
