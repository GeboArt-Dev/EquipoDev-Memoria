---
tags: [CheckIn, qa]
tipo: qa-report
proyecto: CheckIn
feature: devfix-guided-tour-practicar-sin-guardar
fecha: 2026-11-28
resultado: APROBADO
---

# QA - devfix-guided-tour-practicar-sin-guardar (ADR 023)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Tutorial-Interactivo-Contextual-Como-se-hace|Spec]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 023 - Tutorial Interactivo Contextual Como se hace con Boton X|ADR 023]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Tutorial-Interactivo-Contextual-Como-se-hace|QA Original]]

## 1. Resumen de Validación

Se verificó la corrección del bug crítico en el ciclo de vida del tutorial guiado interactivo ("Practicar sin guardar" / ADR 023) sobre `src/lib/guided-tour/types.ts`, `src/lib/guided-tour/tour-store.tsx` y `src/components/ui/guided-tour/guided-tour-practice-banner.tsx`.

- **Tests de Guided Tour (`npx vitest run ...`):** 4 archivos, **39/39 pruebas pasadas** (`tour-catalog.test.ts`: 8, `tour-store.test.tsx`: 7, `guided-tour-modal.test.tsx`: 3, `qa-adr023-guided-tour-extended.test.tsx`: 21).
- **Tests de Tematización/Rediseño (`tests/qa-rediseno.test.ts`):** **42/42 pruebas pasadas**; 0 ocurrencias de `dark:` o `outline-none` en `guided-tour`.
- **Chequeo de Tipos (`npx tsc --noEmit`):** Exit code `0`, sin errores de compilación ni tipos.

---

## 2. Tabla de Verificación de Criterios de Aceptación

| Criterio Gherkin / Aceptación | Test / Evidencia Asociada | Resultado |
|---|---|:---:|
| **CA-01:** Botón `¿Cómo se hace?` en esquina superior derecha de `PageHeader` sin colisionar con acciones, con `aria-label` y tamaño táctil accesible. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-01`) & `src/components/ui/page-header.tsx` | **OK** |
| **CA-02:** Modal con botones `Practicar sin guardar` y `Hacerlo de verdad` (y botón X superior sin botón textual `Salir`). | `src/components/ui/guided-tour/guided-tour-modal.test.tsx` & `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-03`) | **OK** |
| **CA-03:** Al pulsar `Practicar sin guardar`, el tour NO se destruye en 0ms; `isActive` permanece en `true` y `mode` en `"practice"` (efecto de ruta acotado por `prevPathRef`). | `src/lib/guided-tour/tour-store.test.tsx` & `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-07`) | **OK** |
| **CA-04:** Banner amarillo superior de advertencia visible en modo práctica (`role="status"`, `bg-amber-500`) con bloqueo de `submit` en formularios. | `src/components/ui/guided-tour/guided-tour-modal.test.tsx` & `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-04`) | **OK** |
| **CA-05:** Spotlight SVG y Tooltip flotante de pasos navegables con `Anterior`, `Siguiente` y `Finalizar`. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-05`) & `src/components/ui/guided-tour/guided-tour-spotlight.tsx` | **OK** |
| **CA-06:** Al finalizar el último paso en modo práctica, se abre el diálogo de celebración (`isCelebrationOpen = true`) sin mutar BD ni persistir completado en `localStorage`. | `src/lib/guided-tour/tour-store.test.tsx` & `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-07`) | **OK** |
| **CA-07:** Botón `Probar con datos reales` en el diálogo de celebración inicia el modo `live` (`startTour("live")`, `isActive = true`, `isCelebrationOpen = false`). | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-07`) & `src/components/ui/guided-tour/guided-tour-practice-banner.tsx` | **OK** |

---

## 3. Bugs Encontrados

Ninguno. El bug crítico previo (cierre inmediato del tour en 0ms por el `useEffect` de cambio de ruta en `TourProvider` al cambiar `isActive`) quedó resuelto mediante `prevPathRef` y el estado controlado `isCelebrationOpen`.

---

## 4. Veredicto Final

**APROBADO**
