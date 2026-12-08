---
tags: [CheckIn, fix]
---
# Fix - desborde horizontal móvil y copy de los tours (v0.3.2)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Origen: observaciones U-1 y U-2 de [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - UI-Navegador-Release-0-3-1|QA UI en navegador 0.3.1]].

## RCA
- **U-1:** el culpable no era un ancestro flex o grid sin `min-w-0` (el shell es de bloques). Las tablas usan `<span class="sr-only">` (posición absoluta) en la última columna (botones «Ver» y «Editar horario y datos»). El contenedor `overflow-x-auto` no es `relative`, así que no es el bloque contenedor de esos elementos y no los recorta: quedan a la derecha del viewport y ensanchan el documento (753 y 866 px con viewport de 375). La ficha del colaborador no tiene `sr-only` en una tabla ancha, por eso no desborda.
- **U-2:** el título del tour de Turnos era «Agregar un empleado» y el paso 2 hablaba de un botón «asignar turno» que en pantalla se llama «Editar horario y datos». Otros tours tenían el mismo desajuste entre texto y etiqueta.

## Cambios
- `src/app/admin/layout.tsx`: el contenedor de contenido pasa a `relative ... overflow-x-clip`. Cubre todas las tablas del panel (turnos, colaboradores, asistencia, sucursales, dispositivos, nómina, reportes, puestos) sin tocar cada página; `overflow-x-clip` no crea contenedor de scroll, así que no afecta a elementos sticky ni al escritorio.
- `src/app/admin/shell/topbar.tsx` (hallazgo del dueño en escritorio, clientWidth 1009, docW 1113): el Topbar está fuera del contenedor con clip y su buscador `flex-1` no encogía por su ancho mínimo de contenido. Se añaden `min-w-0` al bloque izquierdo y al buscador, `truncate` al breadcrumb, `shrink-0` al bloque de herramientas y la fecha pasa a mostrarse solo desde `xl`.
- `src/lib/guided-tour/tour-catalog.ts`: título «Asignar un turno a un colaborador»; paso 2 «Pulsa «Editar horario y datos»…»; paso 3 «…pulsa «Guardar cambios»…». Otros textos alineados con la etiqueta real: Colaboradores («+ Agregar colaborador», «Crear empleado»), Sucursales («+ Agregar sucursal», «Crear sucursal»), Nómina («+ Nuevo Periodo», «Recalcular», «Aprobar y Cerrar Periodo»; títulos de los pasos 1 y 2), Cortes («Descargar PDF Oficial»; título del paso 2) y Dispositivos («Vincular por QR»).
- Versión 0.3.2 en `package.json`, `package-lock.json` (2 entradas del paquete raíz) y README.

## Tests
- Nuevo `tests/qa-admin-overflow-movil.test.ts`: fija `relative`, `overflow-x-clip` y `w-full` en el contenedor del layout admin y las clases anti-desborde del Topbar.
- `src/lib/guided-tour/tour-catalog.test.ts`: nuevo caso de botones del tour de Turnos; títulos actualizados en `guided-tour-modal.test.tsx`, `tour-store.test.tsx` y `tests/qa-adr023-guided-tour-extended.test.tsx`.
- Resultado: tsc 0, vitest 2.942 en verde, Flight 5/5, build exit 0.

## Pendiente
Verificación visual en navegador a 375 px por el dueño.

## Ronda 2 - Hallazgos de Code Review
Nota: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-ui-overflow-movil-y-copy-tour|CR devfix v0.3.2]].
- **M-1:** el enlace de descarga del corte (`daily-cut-table.tsx`) muestra el texto visible «PDF» desde `sm` (conserva `aria-label`), y el paso 2 del tour de Cortes dice «Pulsa el icono de descarga (PDF) en la fila del corte…».
- **M-2:** `relative` añadido a los 20 `div.overflow-x-auto` que contienen tablas (los 16 del CR más `week-grid`, `audit-diff-dialog`, `disciplinary-modal` y `week-audit-drawer`). Es la causa raíz y no depende de `overflow: clip` (iOS 15); `overflow-x-clip` del layout se mantiene como red de seguridad.
- **m-3:** `tests/qa-admin-overflow-movil.test.ts` recorre `src/**/*.tsx` y falla si un `overflow-x-auto` con `<table` o `sr-only` en las 40 líneas siguientes no es `relative`; el layout y el Topbar se comprueban como conjuntos de clases.
- **m-4:** `tour-catalog.test.ts` parametriza todos los botones citados entre «» (11) y verifica que aparecen literales en el archivo que lleva el `data-tour` del paso; caso adicional para Cortes.
- Fuera de alcance por instrucción: m-1 y m-2 del Topbar.
