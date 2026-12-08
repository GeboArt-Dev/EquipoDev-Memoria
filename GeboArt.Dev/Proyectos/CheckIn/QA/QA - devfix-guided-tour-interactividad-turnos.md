---
tags: [CheckIn, qa]
tipo: qa-report
proyecto: CheckIn
feature: devfix-guided-tour-interactividad-turnos
fecha: 2026-11-28
resultado: APROBADO
---

# QA - devfix-guided-tour-interactividad-turnos (ADR 023 / ADR 037)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Tutorial-Interactivo-Contextual-Como-se-hace|Spec]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 023 - Tutorial Interactivo Contextual Como se hace con Boton X|ADR 023]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-guided-tour-practicar-sin-guardar|QA Previo]]

## 1. Resumen de Validación (Ronda Post-Code Review)

Se validaron las correcciones implementadas por Frontend Developer para los 3 hallazgos del Code Reviewer sobre la interactividad del tour guiado (`GuidedTourSpotlight`, `GuidedTourOverlay`, `GuidedTourPracticeBanner`), la fila clicable en `/admin/turnos` (`CollaboratorsShiftsTable`) y el seeder demo (`seedMinimalResilience`).

- **Suite focalizada solicitada (`npx vitest run ...`):** 6 archivos, **116/116 pruebas pasadas** (`tour-catalog.test.ts`: 8, `tour-store.test.tsx`: 7, `guided-tour-modal.test.tsx`: 3, `qa-adr023-guided-tour-extended.test.tsx`: 35, `db-bootstrap.test.ts`: 21, `qa-rediseno.test.ts`: 42).
- **Suite completa (`npx vitest run`):** **197 archivos pasados** | 7 de integración omitidos (2,934 pruebas pasadas | 43 omitidas). Exit code `0`.
- **Suite Flight (`npm run test:flight`):** **2/2 archivos pasados** (5/5 pruebas pasadas). Exit code `0`.
- **Chequeo de tipos (`npx tsc --noEmit`):** Exit code `0`, sin errores de compilación ni tipos.
- **Documentación (`README.md`):** Actualizada sección `### 📦 Nuevas Capacidades y Cambios (devfix-guided-tour-interactividad-turnos)` y tabla `### 🔧 Referencia Técnica de Funciones y Hooks` (`GuidedTourSpotlight`, `GuidedTourOverlay`, `rectsAreEqual`, `isTourInternalMutation`, `GuidedTourPracticeBanner`, `CollaboratorsShiftsTable`).

---

## 2. Tabla de Verificación de Criterios de Aceptación y Hallazgos de Code Review

| Criterio Gherkin / Hallazgo | Test Asociado | Resultado |
|---|---|:---:|
| **CR-01 (Feliz): Blindaje 0 mutaciones en modo práctica (`SAFE_NAVIGATION_SELECTORS`)**<br>Al pulsar "Siguiente" en pasos `actionRequired="click"` con selectores de mutación (`payroll-calculate-btn`, `type="submit"`), NO se ejecuta `.click()` y avanza el tour sin mutar datos. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08` > NO auto-dispara `.click()` en `payroll-calculate-btn` y `type="submit"`) | **OK** |
| **CR-01 (Límite): Intercepción de `window.fetch` en `GuidedTourPracticeBanner`**<br>Bloquea `POST`/`PUT`/`PATCH`/`DELETE` (retornando `{ ok: true, status: 200, practiceMode: true, blocked: true }`), permite `GET` y endpoints inocuos (`/api/metrics`), y restaura `window.fetch` al desmontar. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08` > GuidedTourPracticeBanner intercepta `window.fetch` y restaura al desmontar) | **OK** |
| **CR-02: Detección de `translate` de Tailwind CSS v4 en `getContainingContext`**<br>`dialog[open]` con `transform: "none"` y `translate: "-240px -200px"` calcula correctamente las coordenadas relativas del portal y el halo (`top: 46px`, `left: 36px`). | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08` > detecta `cs.translate` de Tailwind CSS v4 en `dialog[open]`) | **OK** |
| **CR-03: `scrollIntoView` único por paso y filtrado `data-tour-internal="true"` en `MutationObserver`**<br>Ejecuta `scrollIntoView` exactamente 1 vez por paso, ignora mutaciones dentro de `[data-tour-internal="true"]` sin re-medir `getBoundingClientRect`, y re-mide sin repetir scroll en mutaciones externas. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08` > ejecuta `scrollIntoView` UNA sola vez por paso e ignora mutaciones internas) | **OK** |
| **CA-08 (Feliz y Límites):** Avance tras 250ms al clic real en elemento resaltado; sin avance prematuro en `actionRequired="input"` ni en checkbox/label dentro de `<tr data-tour="turnos-collaborator-row">`. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08`) | **OK** |
| **CA-09 (Feliz y Límites):** "Siguiente" con `actionRequired="click"` y selector seguro en `SAFE_NAVIGATION_SELECTORS` dispara `.click()` en botón directo o hijo de fila y avanza una sola vez; fallback limpio si no está en DOM. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08`) | **OK** |
| **CA-10 (Feliz y Límite):** En `CollaboratorsShiftsTable`, clic en celda abre `CollaboratorShiftModal` en modo `view`; clic en checkbox no lo abre. | `tests/qa-adr023-guided-tour-extended.test.tsx` (`CA-08`) | **OK** |
| **CA-11 (Feliz y Límite):** `seedMinimalResilience` aprovisiona a Ana Pérez (`1001`) y 3 plantillas de turnos cuando faltan, sin duplicar si ya existen ni sembrar en empresas no-demo. | `tests/db-bootstrap.test.ts` (`ADR 037 - Resilience Minimal Seeder`) | **OK** |
| **Calidad Visual / Tematización / No-Regresión:** Cero clases `dark:` ni `outline-none`, targets táctiles `min-h-11 min-w-11`, portal sobre `dialog[open]`. | `tests/qa-rediseno.test.ts` (42/42) & `npx vitest run` (197/197 archivos) | **OK** |

---

## 3. Bugs Encontrados

Ninguno. Todos los hallazgos de Code Review quedaron resueltos, cubiertos por pruebas automatizadas y verificados sin regresiones en el resto del proyecto.

---

## 4. Veredicto Final

**APROBADO**
