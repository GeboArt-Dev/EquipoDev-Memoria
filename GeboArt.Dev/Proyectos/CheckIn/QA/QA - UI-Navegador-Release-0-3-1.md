---
tags: [CheckIn, qa]
tipo: qa-ui
proyecto: "CheckIn"
fecha: "2026-12-08"
version: "0.3.1"
commit: "22a346e"
resultado: "APROBADO con observaciones"
---

# QA UI/UX en navegador - Release 0.3.1

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
Referencias: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - Verificacion-Release-0-3-1]] · [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-guided-tour-interactividad-turnos]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - Release-0-3-1]]

## Entorno
- Build de producción (`npm run start`, NODE_ENV=production) en localhost:3000, con la BD local `checkin`.
- Navegador integrado de Claude. Escritorio a unos 800×600 y móvil a 375×812.
- Sesión con el admin demo del seed de desarrollo (`prisma/seed.ts`).
- Ejecutado por el orquestador: los subagentes de QA no tienen acceso al navegador.

## Resultados

| # | Caso | Resultado |
|---|---|---|
| 1 | Login de administrador → `/admin` | OK |
| 2 | CA-10: clic en una celda de una fila de Turnos abre el detalle del colaborador | OK |
| 3 | CA-10: clic en el checkbox selecciona sin abrir el modal (aparece la barra de acciones masivas) | OK |
| 4 | Tutorial «¿Cómo se hace?» → «Practicar sin guardar»: aparece el banner naranja «Modo Práctica» | OK |
| 5 | Paso 1: resalta la fila; el clic real en la fila abre el modal y avanza al paso 2 | OK |
| 6 | Paso 2: el resalte queda bien posicionado sobre el botón dentro del `<dialog>` (translate de Tailwind v4) y el clic avanza al paso 3 | OK |
| 7 | Paso 3 → «Guardar cambios» en modo práctica: aparece la celebración y **no se envía ningún POST** (verificado en la red) | OK |
| 8 | «Cerrar tutorial»: se cierra la celebración y se vuelve al formulario sin cambios | OK |
| 9 | `/admin/cortes` carga sin errores de consola (antes rompía el build) | OK |
| 10 | `/admin/colaboradores/[id]` carga la ficha (antes rompía el build) | OK |
| 11 | Móvil: tutorial en modo práctica, paso 1 visible por encima de la barra inferior | OK |
| 12 | Móvil: al cambiar de pantalla desde la barra inferior, el tour y el banner se cierran (prevPathRef) | OK |
| 13 | Móvil: la ficha del colaborador no tiene desbordamiento horizontal | OK |
| 14 | Consola sin errores en las pantallas probadas | OK |

## Observaciones de UX (no bloqueantes)
- **U-1, móvil, anterior a esta versión:** la tabla de `/admin/turnos` desborda la página: el documento mide 753 px con un viewport de 375. Lo mismo pasa en `/admin/colaboradores` (866 px). Con el tour activo, `scrollIntoView` desplaza la ventana unos 17 px a la izquierda y el título queda cortado. La causa es la `TABLE.w-full`: el contenedor `overflow-x-auto` no la contiene, probablemente por falta de `min-w-0` en un ancestro flex o grid.
- **U-2, copy:** el tour de Turnos se titula «Agregar un empleado», pero enseña a asignar turnos. El paso 2 dice «Pulsa el botón de asignar turno» y el botón se llama «Editar horario y datos».
- **U-3, escritorio a unos 800 px:**
  - En el paso 3, el modal de edición queda pegado bajo el banner de práctica y el botón «Guardar cambios» se ve parcialmente cortado.
  - El tooltip tapa el campo «Plantilla de horario asignada».
  - El modal muestra una barra de scroll horizontal.
- **U-4, escritorio a unos 800 px:** en la ficha del colaborador, las 4 tarjetas de resumen tienen texto muy grande («1 año y 9 meses» ocupa 3 líneas) y la cuarta queda cortada a la derecha.
- **U-5:** la barra lateral muestra «V2.0» mientras que la versión del producto es 0.3.1.
- **U-6:** en Cortes, la tarjeta «Asistencia general» repite el porcentaje («0% del personal activo 0%»).

## No probado
- El tutorial en modo «Hacerlo de verdad», porque guarda en la BD.
- El marcaje de colaborador en `/marcar` y el quiosco.
- El sembrado en una BD vacía de producción: la BD local ya tenía datos. Esa parte la cubren los tests de la ronda 3.

## Veredicto
**APROBADO con observaciones.** Todos los flujos de esta versión funcionan en el navegador, tanto en escritorio como en móvil. U-1 a U-6 son de UX y quedan para un próximo parche; U-1 y U-2 son los de mayor impacto.
