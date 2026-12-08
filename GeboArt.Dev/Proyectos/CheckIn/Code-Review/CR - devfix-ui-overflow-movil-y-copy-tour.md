---
tags: [CheckIn, code-review]
tipo: revision-codigo
proyecto: "CheckIn"
fecha: "2026-12-08"
version: "0.3.2"
veredicto: "LISTO PARA MERGE"
---
# CR - devfix-ui-overflow-movil-y-copy-tour (v0.3.2)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix revisado: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - devfix-ui-overflow-movil-y-copy-tour|Fix - devfix-ui-overflow-movil-y-copy-tour]]. Origen: U-1 y U-2 de [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - UI-Navegador-Release-0-3-1|QA UI en navegador 0.3.1]]. QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-ui-overflow-movil-y-copy-tour|QA devfix v0.3.2]].

> Nota persistida por el orquestador a partir del informe del code-reviewer (rol de solo lectura).

Fecha: 2026-12-08. Rama: `development` (diff sin commit).

## Verificación ejecutada
- `vitest` sobre los 5 archivos afectados: 56/56 en verde.
- `tsc --noEmit`: exit 0.
- `eslint` sobre los archivos tocados: sin errores.
- Build: lo ejecutó QA (exit 0).
- Versión 0.3.2 coherente.

## Hallazgos

### Bloqueantes
- Ninguno.

### Mayor
- **M-1** `src/lib/guided-tour/tour-catalog.ts:189`: el paso 2 de Cortes dice «Pulsa «Descargar PDF Oficial»», pero el objetivo (`daily-cut-table.tsx:245-255`) es un enlace que solo muestra un icono. Ese texto es únicamente su `title`, que no aparece en móvil. Repite el defecto de U-2. Solución: nombrar el icono de descarga en el texto del paso, o añadir un texto visible al enlace a partir de `sm`.
- **M-2** `src/app/admin/layout.tsx:28-29`: `overflow-x-clip` resuelve U-1 como red de seguridad, pero no corrige la causa raíz. Los `span.sr-only` absolutos siguen sin un bloque contenedor dentro de su scroller. A partir de ahora, un desborde legítimo futuro quedaría recortado sin scroll (WCAG 1.4.10). Además, `overflow: clip` requiere Safari 16 o posterior; en iOS 15 se ignora y U-1 seguiría apareciendo. Solución: añadir `relative` a los `div.overflow-x-auto` de las tablas:
  - `dense-table.tsx:41`
  - `data-list.tsx:29`
  - `collaborators-shifts-table.tsx:320`
  - `collaborators-table.tsx:451`
  - `branches-table.tsx:202`
  - `review-list.tsx:133`
  - `daily-cut-table.tsx:102`
  - `positions-table.tsx:67`
  - `period-detail-view.tsx:594`
  - `employee-file-view.tsx:181`
  - reportes: `attendance-view.tsx:118`, `hours-view.tsx:113`, `payroll-cost-view.tsx:118`, `audit-view.tsx:156`
  - `sirla-dashboard.tsx:879`
  - `novedades-report.tsx:203`

### Menor
- **m-1** `topbar.tsx:68,70`: los textos con `truncate` no tienen `title`, así que los usuarios videntes no pueden ver la parte recortada.
- **m-2** `topbar.tsx:123,133`: los botones miden 36 px. Cumplen AA, pero no los 44 px que el proyecto usa en otras partes. Ya ocurría antes de este fix.
- **m-3** `tests/qa-admin-overflow-movil.test.ts`: el test solo fija cadenas de clases. Debería sustituirse por una guarda estructural: que todo `overflow-x-auto` que contenga `sr-only` lleve `relative`.
- **m-4** `tour-catalog.test.ts:57-61`: solo protege el texto de Turnos. Debería ser un caso parametrizado que cubra todos los botones citados en los tours.

## Respuestas
- **`overflow-x-clip`:** no rompe `sticky`, ni los `fixed`, ni los `<dialog>`, ni los focus rings. El riesgo es que tape desbordes futuros (M-2).
- **Topbar:** sigue siendo accesible. Tiene el botón «Abrir buscador» y el atajo Ctrl/⌘+K, y los textos truncados siguen en el árbol de accesibilidad.
- **Textos del tour:** coinciden con los botones y con sus `data-tour`, salvo Cortes (M-1).
- **Tests:** el de los botones de Turnos aporta valor; el de overflow solo fija clases.

## Veredicto
**LISTO PARA MERGE.** Se recomienda corregir M-1 antes de cerrar la 0.3.2 y planificar M-2 y m-3.
