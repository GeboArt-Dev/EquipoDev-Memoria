---
tags: [CheckIn, qa]
tipo: qa-report
proyecto: CheckIn
feature: Tutorial-Interactivo-Contextual-Como-se-hace
fecha: 2026-11-17
resultado: APROBADO
---

# QA - Tutorial Interactivo Contextual ("¿Cómo se hace?") con Botón X de Cierre

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Tutorial-Interactivo-Contextual-Como-se-hace|Spec]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 023 - Tutorial Interactivo Contextual Como se hace con Boton X|ADR 023]]

## 1. Resumen de Auditoría de Calidad y Re-verificación (/devfix)

Se realizó la re-auditoría técnica integral tras la aplicación del parche de remediación rápida (`/devfix`) aplicado por Frontend Developer sobre el componente del Tutorial Interactivo Contextual (`¿Cómo se hace?`) con Botón X de Cierre (ADR 023 y Spec canónica).

### Verificación de Hallazgos y Remediaciones:
1. **Degradación Elegante en Componentes Aislados (Solucionado):**
   `useGuidedTour` y `GuidedTourTrigger` devuelven `null` / estado seguro no-op de forma resiliente cuando `useContext(TourContext)` es `null`. `PageHeader` ahora se monta y prueba de forma aislada sin exigir un proveedor envolvente forzado en tests unitarios. Los 42 tests de `tests/qa-rediseno.test.ts` y las suites de páginas administrativas pasan al 100%.
2. **Eliminación Total de Clases `dark:` (Solucionado):**
   Se verificó estricta adherencia a la arquitectura de tematización semántica pura. Cero ocurrencias de variantes `dark:` en `src/components/ui/guided-tour/`. Todo estilo se resuelve vía variables CSS y tokens de diseño semánticos adaptativos (`bg-surface`, `text-fg`, `bg-neutral-900`, `text-white`, etc.).
3. **Restitución de Accesibilidad de Foco (Solucionado):**
   Se eliminaron todas las clases `focus-visible:outline-none` de los componentes del tour, manteniendo el anillo de foco accesible `focus-visible:ring-2 focus-visible:ring-brand` y cumpliendo con el test de consistencia H2 de CheckIn.
4. **Requisitos de Interfaz Mandatorios del Dueño:**
   - Botón **X** superior derecho (`aria-label="Cerrar tutorial"`) con área táctil $\ge 44\times 44\text{ px}$ (`h-11 w-11`).
   - Ausencia total y verificada en el DOM de botón textual inferior "Salir".
   - Acciones principales: "Practicar sin guardar" (modo simulación 0 mutaciones) y "Hacerlo de verdad" (modo real).
5. **No Regresión Global:**
   La suite de pruebas completa del proyecto (`npm test`) se ejecutó al 100% en verde: **2,446 tests pasados** en 168 archivos (+ 5 tests en `test:flight`), con 0 fallos y 0 regresiones.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requisito | Test Asociado | Resultado |
|---|---|:---:|
| **CA-01: Botón de Entrada y Accesibilidad**<br>Botón `(?) ¿Cómo se hace?` presente en `PageHeader`, accesible por teclado (`Tab`, `Enter`, `Space`) con `aria-label="Abrir tutorial interactivo: ¿Cómo se hace?"` y tamaño táctil $\ge 44\times 44\text{ px}$. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-01` | **OK** |
| **CA-01 (Borde): Respeto de `hideTourTrigger`**<br>`PageHeader` permite suprimir el trigger mediante la propiedad `hideTourTrigger=true`. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-01` | **OK** |
| **CA-01 (Aislamiento): Degradación Elegante sin Provider**<br>`PageHeader` y `GuidedTourTrigger` se montan limpiamente sin excepción cuando no hay `TourProvider`. | `tests/qa-rediseno.test.ts` & `src/app/admin/turnos/page.test.tsx` | **OK** |
| **CA-02: Detección Contextual por Pantalla**<br>Mapeo exacto de las 6 rutas administrativas (`/admin/turnos`, `/admin/colaboradores`, `/admin/sucursales`, `/admin/nomina`, `/admin/cortes`, `/admin/dispositivos`) con sus títulos canónicos y subtítulo *"Le señalo en la pantalla real qué tocar."*. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-02` | **OK** |
| **CA-02 (Límite): Normalización de Rutas y Exclusión**<br>Manejo de subrutas, trailing slash y rechazo formal de rutas no administrativas (`/login`, `/marcar`, `/kiosco`). | `src/lib/guided-tour/tour-catalog.test.ts` & `tests/qa-adr023-guided-tour-extended.test.tsx` | **OK** |
| **CA-03: Anatomía Estricta del Diálogo Modal (Requisito del Dueño)**<br>Botón **X** en la esquina superior derecha (`aria-label="Cerrar tutorial"`), con tamaño táctil adecuado ($\ge 44\times 44\text{ px}$). Botón 1: "Practicar sin guardar" (fondo oscuro contrastado). Botón 2: "Hacerlo de verdad" (fondo superficie con borde). | `src/components/ui/guided-tour/guided-tour-modal.test.tsx` & `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-03` | **OK** |
| **CA-03: Ausencia Total del Botón Textual "Salir"**<br>Verificación estricta en el DOM de que no exista ningún botón ni elemento interactivo con el texto "Salir". | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-03` | **OK** |
| **CA-04: Modo Práctica sin Guardar (Sandbox de 0 Mutaciones)**<br>Banner superior activo: *"Modo Práctica — Los cambios no se guardan en la base de datos"* con `role="status"`. Intercepción de `submit` en formularios para garantizar 0 llamadas mutantes (`POST`/`PUT`/`DELETE`). Modal de felicitación. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-04` | **OK** |
| **CA-05: Modo Real y Resalte Perimetral (Spotlight)**<br>Resalte perimetral sobre selectores `[data-tour]`. Tooltip flotante con contador "Paso X de Y", botón **X** de salida, navegación `Anterior`, `Siguiente` y `Finalizar` en el último paso. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-05` | **OK** |
| **CA-06: Cancelación y Persistencia**<br>Salida instantánea con tecla `Escape` o botón **X**. Persistencia en `localStorage` con clave estructurada `checkin_tour_completed_<tourId>`. | `tests/qa-adr023-guided-tour-extended.test.tsx` > `CA-06` | **OK** |
| **No-Regresión Global (`npm test`)**<br>Suite completa de regresión sin errores colaterales en componentes preexistentes (2,446 tests pasados). | `npm test` & `npm run test:flight` | **OK** |
| **Cumplimiento de Estándar de Tematización y Foco (`qa-rediseno.test.ts`)**<br>Cero uso de clases `dark:` y cero uso de `outline-none` en componentes UI. | `tests/qa-rediseno.test.ts` & AST regex check | **OK** |

---

## 3. Estado de Bugs y Remediaciones

| ID | Hallazgo Original | Severidad | Estado | Comprobación de Cierre |
|---|---|:---:|:---:|---|
| **BUG-01** | Excepción no controlada en `PageHeader` al renderizar fuera de `TourProvider`. | Crítica | **RESUELTO** | `useGuidedTour` retorna fallback no-op seguro (`isAvailable: false`, `isOpen: false`, etc.) cuando `context === null`. Tests unitarios de páginas aisladas pasan limpiamente. |
| **BUG-02** | Uso de clases `dark:` en `guided-tour-modal.tsx` y `guided-tour-practice-banner.tsx`. | Alta | **RESUELTO** | Clases `dark:` eliminadas y reemplazadas por tokens semánticos adaptativos de CheckIn (`bg-surface`, `bg-neutral-900`, `text-white`, `border-border`). Verificación por regex: 0 coincidencias. |
| **BUG-03** | Uso de `focus-visible:outline-none` en componentes del tour. | Alta | **RESUELTO** | Clases removidas. Preservados los anillos `focus-visible:ring-2 focus-visible:ring-brand` conformes al estándar WCAG 2.1 AA del proyecto. Verificación por regex: 0 coincidencias. |

---

## 4. Verificación Visual (Visual Definition of Done)

- **Bento Grid / App Shell:** El modal y la barra de práctica se integran armoniosamente sobre el App Shell sin alterar el ancho del sidebar (260px) ni solapar el topbar flotante.
- **Iconografía:** Uso coherente de iconos vectoriales Lucide (`HelpCircle`, `Eye`, `PlayCircle`, `X`, `ShieldAlert`, `CheckCircle2`, `ChevronLeft`, `ChevronRight`).
- **Estados de Interfaz:** Verificados los 5 estados canónicos: reposo, hover, foco accesible, activo (práctica/real) y cerrado.
- **Accesibilidad WCAG 2.1 AA:** Trampa de foco en modal, navegación completa con teclado (`Tab`, `Escape`), anuncios reactivos de estado (`role="status"`, `role="dialog"`, `aria-modal="true"`) y áreas táctiles mínimas $\ge 44\times 44\text{ px}$.

---

## 5. Veredicto Final

# ✅ APROBADO

La funcionalidad cumple al 100% con los requerimientos de la Spec y el ADR 023. Los tres hallazgos reportados en la ronda previa fueron subsanados de manera limpia y sin deuda técnica por el equipo frontend. La suite global de 2,446 tests y los tests de servidor `Flight` se ejecutan en verde sin regresiones colaterales. La funcionalidad se declara lista para fase de Code Review final y despliegue.
