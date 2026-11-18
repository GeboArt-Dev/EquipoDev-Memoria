---
tags: [CheckIn, qa]
tipo: qa-report
proyecto: CheckIn
feature: Tutorial-Interactivo-Contextual-Como-se-hace
fecha: 2026-11-17
resultado: RECHAZADO
---

# QA - Tutorial Interactivo Contextual ("¿Cómo se hace?") con Botón X de Cierre

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Tutorial-Interactivo-Contextual-Como-se-hace|Spec]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 023 - Tutorial Interactivo Contextual Como se hace con Boton X|ADR 023]]

## 1. Resumen de Auditoría de Calidad

Se realizó la auditoría técnica exhaustiva e independiente de la funcionalidad P0 #1: **"Tutorial Interactivo Contextual (`¿Cómo se hace?`) con Botón X de Cierre"** (ADR 023 y Spec canónica).

Se diseñó e implementó la suite extendida de verificación en `tests/qa-adr023-guided-tour-extended.test.tsx` (19 pruebas unitarias y de integración) junto con las suites base `src/lib/guided-tour/tour-catalog.test.ts` (8 pruebas), `src/lib/guided-tour/tour-store.test.tsx` (2 pruebas) y `src/components/ui/guided-tour/guided-tour-modal.test.tsx` (3 pruebas). Los 32 tests de la feature pasan al 100%.

No obstante, al ejecutar la suite de regresión completa del proyecto (`npm test`), se identificaron **3 regresiones críticas y de alto impacto** en código de producción que rompen 8 archivos de prueba existentes (25 tests en fallo):
1. **Regresión Crítica en Componentes Aislados:** `GuidedTourTrigger` invocado dentro de `PageHeader` lanza `useGuidedTour debe ser utilizado dentro de un <TourProvider />` cuando cualquier pantalla se monta en aislamiento o en pruebas unitarias existentes sin proveedor.
2. **Violación del Sistema de Diseño CheckIn:** Presencia de variantes `dark:` en `guided-tour-modal.tsx` y `guided-tour-practice-banner.tsx`, violando la regla canónica de tematización semántica pura.
3. **Violación de Accesibilidad de Foco:** Uso de clases con `outline-none` (`focus-visible:outline-none`) en los componentes del tour, violando la regla global de `:focus-visible` de CheckIn.

Por tanto, el veredicto final es **RECHAZADO**, retornando los hallazgos al equipo de desarrollo para remediación inmediata vía `/devfix`.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requisito | Test Asociado | Resultado |
|---|---|:---:|
| **CA-01: Botón de Entrada y Accesibilidad**<br>Botón `(?) ¿Cómo se hace?` presente en `PageHeader`, accesible por teclado (`Tab`, `Enter`, `Space`) con `aria-label="Abrir tutorial interactivo: ¿Cómo se hace?"` y tamaño táctil $\ge 44\times 44\text{ px}$. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-01` | **OK** |
| **CA-01 (Borde): Respeto de `hideTourTrigger`**<br>`PageHeader` permite suprimir el trigger mediante la propiedad `hideTourTrigger=true`. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-01` | **OK** |
| **CA-02: Detección Contextual por Pantalla**<br>Mapeo exacto de las 6 rutas administrativas (`/admin/turnos`, `/admin/colaboradores`, `/admin/sucursales`, `/admin/nomina`, `/admin/cortes`, `/admin/dispositivos`) con sus títulos canónicos y subtítulo *"Le señalo en la pantalla real qué tocar."*. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-02` | **OK** |
| **CA-02 (Límite): Normalización de Rutas y Exclusión**<br>Manejo de subrutas, trailing slash y rechazo formal de rutas no administrativas (`/login`, `/marcar`, `/kiosco`). | `src/lib/guided-tour/tour-catalog.test.ts` & `tests/qa-adr023-guided-tour-extended.test.tsx` | **OK** |
| **CA-03: Anatomía Estricta del Diálogo Modal (Requisito del Dueño)**<br>Botón **X** en la esquina superior derecha (`aria-label="Cerrar tutorial"`), con tamaño táctil adecuado ($\ge 44\times 44\text{ px}$). Botón 1: "Practicar sin guardar" (modo oscuro). Botón 2: "Hacerlo de verdad" (modo claro con borde). | `src/components/ui/guided-tour/guided-tour-modal.test.tsx` & `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-03` | **OK** |
| **CA-03: Ausencia Total del Botón Textual "Salir"**<br>Verificación estricta en el DOM de que no exista ningún botón ni elemento interactivo con el texto "Salir". | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-03` | **OK** |
| **CA-04: Modo Práctica sin Guardar (Sandbox de 0 Mutaciones)**<br>Banner superior activo: *"Modo Práctica — Los cambios no se guardan en la base de datos"* con `role="status"`. Intercepción de `submit` en formularios para garantizar 0 llamadas mutantes (`POST`/`PUT`/`DELETE`). Modal de felicitación. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-04` | **OK** |
| **CA-05: Modo Real y Resalte Perimetral (Spotlight)**<br>Resalte perimetral sobre selectores `[data-tour]`. Tooltip flotante con contador "Paso X de Y", botón **X** de salida, navegación `Anterior`, `Siguiente` y `Finalizar` en el último paso. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-05` | **OK** |
| **CA-06: Cancelación y Persistencia**<br>Salida instantánea con tecla `Escape` o botón **X**. Persistencia en `localStorage` con clave estructurada `checkin_tour_completed_<tourId>`. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-06` | **OK** |
| **No-Regresión Global (`npm test`)**<br>Suite completa de regresión sin errores colaterales en componentes preexistentes. | `npm test` | **FALLA** |
| **Cumplimiento de Estándar de Tematización y Foco (`qa-rediseno.test.ts`)**<br>Cero uso de clases `dark:` y cero uso de `outline-none`. | `tests/qa-rediseno.test.ts` | **FALLA** |

---

## 3. Bugs Encontrados (Detalle Técnico)

### Bug 1: Lanzamiento de Excepción No Controlada al Renderizar `PageHeader` fuera de `TourProvider`
- **Severidad:** Crítica / Regresión Bloqueante.
- **Ubicación:** `src/components/ui/guided-tour/guided-tour-trigger.tsx:18` y `src/lib/guided-tour/tour-store.tsx:200`.
- **Pasos para reproducir:**
  1. Ejecutar `npx vitest run src/app/admin/turnos/page.test.tsx` o `npx vitest run src/app/admin/sucursales/branches-table.test.tsx`.
  2. El test monta cualquier componente que use `<PageHeader title="..." />` en aislamiento unitario.
- **Esperado:** `GuidedTourTrigger` o `useGuidedTour` deben operar con degradación elegante. Si `useContext(TourContext)` es `null`, debe retornar `null` silenciosamente en el componente trigger o proveer un estado no-op seguro, permitiendo que `PageHeader` se renderice sin obligar a envolver cada prueba unitaria en un `<TourProvider>`.
- **Obtenido:** `useGuidedTour` ejecuta `throw new Error("useGuidedTour debe ser utilizado dentro de un <TourProvider />")`, provocando la caída de 6 archivos de prueba preexistentes en `src/app/admin/`.

---

### Bug 2: Violación de la Regla de Tematización Semántica (Uso Prohibido de `dark:`)
- **Severidad:** Alta / Incumplimiento de Estándar Arquitectónico.
- **Ubicación:**
  - `src/components/ui/guided-tour/guided-tour-modal.tsx:83` (`dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200`)
  - `src/components/ui/guided-tour/guided-tour-practice-banner.tsx:81` (`dark:bg-emerald-950/50 dark:text-emerald-400`)
- **Pasos para reproducir:**
  1. Ejecutar `npx vitest run tests/qa-rediseno.test.ts`.
- **Esperado:** En CheckIn, está prohibido el uso de la variante de clase `dark:` en componentes UI según la regla canónica de diseño (ADR 016/019). Todo estilo debe resolverse mediante variables CSS y tokens semánticos adaptativos (`bg-surface`, `bg-surface-muted`, `text-fg`, `text-muted`, `bg-success-bg`, `text-success`, etc.).
- **Obtenido:** Fallo en `tests/qa-rediseno.test.ts` con 2 archivos detectados con la cadena `dark:`.

---

### Bug 3: Violación del Estándar de Accesibilidad de Foco (Uso de `outline-none`)
- **Severidad:** Alta / Incumplimiento de Estándar WCAG.
- **Ubicación:**
  - `src/components/ui/guided-tour/guided-tour-modal.tsx:56, 83, 93` (`focus-visible:outline-none`)
  - `src/components/ui/guided-tour/guided-tour-practice-banner.tsx:52` (`focus-visible:outline-none`)
  - `src/components/ui/guided-tour/guided-tour-spotlight.tsx:141, 176` (`focus-visible:outline-none`)
  - `src/components/ui/guided-tour/guided-tour-trigger.tsx:29` (`focus-visible:outline-none`)
- **Pasos para reproducir:**
  1. Ejecutar `npx vitest run tests/qa-rediseno.test.ts`.
- **Esperado:** CheckIn gestiona el contorno de foco de forma global mediante la regla CSS `:focus-visible`. El test de arquitectura `H2 consistencia: ningún componente quita el contorno de foco (outline-none) sin reemplazo` prohíbe explícitamente clases que coincidan con `/outline-none|focus:outline-0/`.
- **Obtenido:** Fallo en `tests/qa-rediseno.test.ts` con 4 archivos marcados con `outline-none`.

---

## 4. Verificación Visual (Visual Definition of Done)

- **Bento Grid / App Shell:** El modal y la barra de práctica se integran coherentemente sobre el App Shell sin romper el contenedor de 260px del sidebar ni el topbar.
- **Iconografía:** Uso consistente de iconos Lucide vectoriales (`HelpCircle`, `Eye`, `PlayCircle`, `X`, `ShieldAlert`, `CheckCircle2`, `ChevronLeft`, `ChevronRight`).
- **Estados de Interfaz:** Se validan los estados de reposo, hover, foco y modal cerrado/abierto.
- **Accesibilidad:** Salida inmediata con `Escape` y botón **X** superior con área táctil $\ge 44\times 44\text{ px}$. Sin embargo, la presencia de `outline-none` atenta contra la suite de verificación automatizada de accesibilidad de foco del proyecto.

---

## 5. Veredicto Final

# ❌ RECHAZADO

**Motivo:** La funcionalidad cumple con los criterios funcionales de la Spec y el ADR 023 (botón X, modal contextual sin botón "Salir", modos de práctica y real), pero introduce **regresiones bloqueantes en la suite de pruebas unitarias (`useGuidedTour` fuera de `TourProvider`)** e incumple los estándares de diseño y accesibilidad de CheckIn (`dark:` y `outline-none` prohibidos).

**Acción Requerida para el Desarrollador (`/devfix`):**
1. En `src/lib/guided-tour/tour-store.tsx` o `src/components/ui/guided-tour/guided-tour-trigger.tsx`: Proporcionar fallback seguro en `useGuidedTour()` cuando `context === null` (ej. retornar objeto mock no-op o en `GuidedTourTrigger` hacer `if (!context) return null;`) para que `PageHeader` nunca falle en componentes aislados.
2. En `guided-tour-modal.tsx` y `guided-tour-practice-banner.tsx`: Eliminar todas las variantes `dark:` reemplazándolas por tokens semánticos de CSS (`bg-surface`, `text-fg`, tokens de éxito existentes).
3. En todos los componentes de `src/components/ui/guided-tour/`: Eliminar `focus-visible:outline-none` (conservando `focus-visible:ring-2` y `focus-visible:ring-brand`).
4. Re-ejecutar `npm test` hasta lograr 100% verde en toda la suite.
