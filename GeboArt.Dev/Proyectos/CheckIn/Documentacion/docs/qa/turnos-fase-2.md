# QA: Turnos, fase 2 (publicación, salida anticipada, feriados y redondeo)

- Fecha: 2026-10-13 · Spec: `docs/specs/turnos-fase-2.md` (aprobada) · ADR: `docs/adr/005-turnos-fase-2.md` · UX: `docs/ux/turnos-fase-2.md` · Fase 1: `docs/specs/turnos.md`, `docs/qa/turnos.md`
- Rama: `claude/project-thread-dwl6cx` (cambios sin commit en el árbol de trabajo)
- Veredicto: **RECHAZADO**. La lógica de negocio cumple la spec (publicar, descartar, concurrencia, éxito parcial del supervisor, salida anticipada, horas con redondeo, feriados, aislamiento y migración), pero hay **3 bugs de severidad alta** (2 de accesibilidad que incumplen el criterio Must "axe sin fallos serios", y 1 de usabilidad que impide terminar acciones del menú de celda en pantallas normales) y 2 bajos. Los arreglos son pequeños y localizados.

## Suite y método

| Comando | Resultado |
|---|---|
| `npm test` | OK, 47 archivos y 1039 pruebas (incluye 50 casos H6 con redondeo 0/5/10/15, `shift-exit`, `worked-time`, `shift-draft`, `isolation`, `publication-actions`) |
| `npx next typegen && npx tsc --noEmit`, `npm run lint`, `npm run build` | OK (tsc 0, lint 0, build 0) |
| `prisma migrate deploy` desde cero + `db seed` + `prisma migrate diff` contra el schema | OK, sin diferencias ("No difference detected") |
| Pruebas de navegador y de acciones directas (Playwright + Chromium 141, Postgres 16 local, login real) | Corrida completa final, 17 scripts: **312 comprobaciones OK y 11 FALLA** (10 combinaciones de axe, 1 de resiliencia). Más 1 medición sin aserción (Bug 3) |

Método:
- Postgres 16 local (puerto 5433, base `checkin_f2`; el contenedor impedía usar el directorio del scratchpad para el usuario `postgres`, así que el clúster está en `/var/tmp/pgqa`). Migraciones desde cero, seed demo y datos propios: empresa "QA Uno" (sucursales Principal y Piantini, ADMIN, HR, SUPERVISOR de Piantini, de Principal y sin sucursal, empleados Ana, Luis, Carlos, María, Pedro inactivo y Sofía sin sucursal, 3 plantillas), empresa "QA Dos" (con feriado y turnos propios), empresa "QA Carga" (50 empleados, 350 cambios sin publicar) y semana 5-11/10 con marcajes controlados (borde de tolerancia, varias salidas, nocturnos, pendiente, diferido, rechazado, salida fuera de ventana, tramo fuera).
- `npm run build && npm start` con `DATABASE_URL` local, **reloj real** (hoy = martes 13/10/2026, ~17:00 RD; sin reloj simulado).
- Acciones directas: se llamó a las Server Actions con su cabecera `Next-Action` (ids sacados del manifiesto del build) desde sesiones de otro rol, otra sucursal y otra empresa, con ids ajenos y con huella válida de la semana atacada (obtenida con el código real `loadBranchWeekCells` + `diffCells`), para que una guardia ausente sí hubiera publicado.
- Concurrencia: dos sesiones (ADMIN y HR) en el navegador y 6 publicaciones simultáneas con la misma huella; mezcla de publicar y editar en paralelo.
- axe-core 4.14 con reglas por defecto y con wcag2a/2aa/21a/21aa/22aa + best-practice, 360 y 1280 px, claro y oscuro (58 combinaciones). Zoom 200 % = 640 px y reflow = 320 px.
- Capturas (101 archivos) en `/mnt/project-files/specs/capturas/turnos-fase-2/` (`axe-<escena>-<ancho>-<tema>.png`, `h14-*`, `h15-*`, `h16-*`, `h17-*`, `h19-*`, `h20-*`, `h21-*`, `h22-*`, `estado-*`, `zoom200-*`, `reflow320-*`, `bug-popover-*`).
- Scripts (fuera del repo, no se versionan): `/home/claude/qa-turnos-fase-2-scripts/` (`seed.ts`, `run-all.sh`, `t1`-`t16`). Resultado completo de la corrida: `/var/tmp/pgqa/final-run2.log`.

## Criterios Must, Should y Could

| # | Criterio | Prueba | Resultado |
|---|---|---|---|
| H14 | Un cambio queda en borrador: celda con "Sin publicar", horario, botón "Publicar (1)", cabecera "Borrador: 1 cambio sin publicar" | t1 | OK |
| H14 | Ana en /marcar sigue viendo el martes 20/10 como "Libre"; /marcar no menciona borrador (también en el HTML/RSC) | t1, t7 | OK |
| H14 | Conteo por empleado y día ("Publicar (3)"); Carlos lunes "Libre" + "Sin publicar" + "Antes: Matutino 07:00 a. m. - 03:00 p. m." | t1 | OK |
| H14 | Deshacer a mano: sube a 4 y vuelve a 3; la celda queda "Libre" sin marca; con 0, "Publicar" deshabilitado con "No hay cambios sin publicar" | t1 | OK |
| H14 | Publicar: diálogo "Se publicarán 3 cambios de la semana del 19 al 25/10 en Piantini", "3 cambios publicados", sin marcas, Ana ve "Vespertino" en /marcar, una entrada de bitácora con autor, sucursal, semana y celdas | t1 | OK |
| H14 | Lo que ve el empleado: "Tu turno de hoy" y "Ver mis turnos" usan lo publicado; nada de borrador en tarjeta ni lista | t1, t7 | OK |
| H14 | La asistencia usa lo publicado: Ana "Puntual" con "Sin publicar: Vespertino 02:00 p. m. - 10:00 p. m."; Dashboard (Ausencias hoy 1 de 3 turnos) y Asistencia con lo publicado; turno nuevo sin publicar que ya empezó no da "Sin entrada" ni "Ausente"; al publicar el estado se recalcula; un turno de hoy solo en borrador deja el Dashboard en "Sin turnos programados hoy" | t2, t16 | OK |
| H14 | Validaciones contra el borrador: un turno por día (TAKEN) y solape con el día anterior (OVERLAP) contra un turno solo en borrador; horas de fila y pie suman el borrador | t2, t0 | OK |
| H14 | Acciones masivas: copiar y mover cuentan cambios; "Copiar semana anterior" copia el borrador de origen (turno solo en borrador se copia); aplicar plantilla crea cambios sin publicar | t2, t11 | OK |
| H14 | Cambios al instante (P20): ADMIN en fecha pasada (asignar y quitar) se publica al momento con anuncio "Publicado al momento (día pasado)"; propagación de plantilla en borrador y publicado a la vez (contador sin cambio) y rollback por solape solo contra lo publicado; baja de empleado vacía las dos tablas y conserva hoy y pasado | t2, t11 | OK |
| H14 | Concurrencia: otro usuario añade 1 cambio, no se publica nada, mensaje exacto "La semana cambió: ahora hay N cambios sin publicar. Revisa y vuelve a publicar.", calendario actualizado; mismo N con otro contenido también da STALE (huella); 6 publicaciones simultáneas dan 1 OK y 5 STALE; publicar mientras se edita no bloquea ni deja estado inconsistente | t2, t11 | OK |
| H14 | Permisos: supervisor solo su sucursal; publicar o descartar sucursal ajena, "sin sucursal" o de otra empresa por petición directa (con huella válida) se rechaza y no cambia ninguna fila ni la bitácora (16 variantes); EMPLOYEE y sin sesión no pueden | t3 | OK |
| H14 | Éxito parcial del supervisor: diálogo "Se publicarán 5 cambios…" + aviso del pasado; "5 cambios publicados; 1 de un día pasado solo lo puede publicar administración o RRHH"; el del lunes sigue "Sin publicar"; botón deshabilitado con motivo; ADMIN publica el que quedaba; bitácora `published 5 / pastBlocked 1` | t2 | OK |
| H14 | Bitácora: cada cambio con `publication: draft`/`instant` y una entrada por publicación | t1, t2 | OK |
| H14 | Accesibilidad: "Sin publicar" y "Antes: …" son texto visible y parte del nombre accesible; **axe sin fallos serios a 360 y 1280 px, claro y oscuro** | t11b, t9 | **FALLA** (Bugs 1 y 2). "Sin publicar"/"Antes:" sí están en el nombre accesible; el fallo de axe es otro |
| H15 | Salida anticipada en el calendario: 02:30 p. m. con tolerancia 10 -> "Puntual" + "Salió 30 min antes" | t4 | OK |
| H15 | Borde de tolerancia: 14:50:00 y 14:49:01 (N=10) sin marca; 14:49:00 (N=11) "Salió 11 min antes" | t4 | OK |
| H15 | Convive con tardanza ("Tardanza 20 min" + "Salió 60 min antes"); última salida (11:00, 11:30, 15:05) sin marca; solo la de 11:00 "Salió 240 min antes" y al marcar entrada de nuevo desaparece | t4 | OK |
| H15 | Nocturno: la marca va en la celda del día de inicio, la del día siguiente no muestra nada; sin entrada o ausente no muestra salida | t4 | OK |
| H15 | Pendiente y diferido con sus marcas; rechazada deja de contar (por Asistencia, en vivo) y se recalcula con la salida anterior válida (14:00 -> "Salió 60 min antes"); salida fuera de ventana (19:30) no se asocia | t4 | OK |
| H15 | Coherencia: 20 casos documentados (22 en `early-exit.cases.ts`, 5 nocturnos) | `shift-exit.test.ts` (27 pruebas) | OK |
| H16 | Registrar feriado: aparece ordenado ("VIE 06/11/2026 · Constitución"), mensaje de éxito y bitácora con autor y valores | t6 | OK |
| H16 | Validaciones: sin fecha, sin nombre, 61 caracteres (con contador "61/60"), fecha inválida y 30/02, nombre en blanco; 60 exactos se guardan; HTML se guarda como texto | t6 | OK |
| H16 | Una fecha, un feriado: "Ya hay un feriado registrado el 25/12/2026" en el campo Fecha | t6 | OK |
| H16 | Editar y eliminar (con confirmación D9): lista y calendario cambian, bitácora con antes/después y eliminado | t6 | OK |
| H16 | Lista por año (2025, 2026, 2027), "No hay feriados registrados en 2025" con botón "Agregar feriado"; `?anio=abc` no rompe | t6 | OK |
| H16 | Cabecera del calendario: "VIE 25/12" + "Feriado: Navidad" con ícono; hoy muestra "Hoy" y "Feriado"; nombre largo envuelve; móvil: pestaña "viernes 25/12, feriado Navidad" y encabezado "Feriado: Navidad" | t6, t6b | OK |
| H16 | Solo informativo: asignar en feriado sin aviso ni bloqueo, horas programadas y trabajadas iguales; un feriado en día con turnos y marcajes (6/10) no cambia ningún estado de la semana | t6 | OK |
| H16 | Feriado y nocturno: "Feriado: Año Nuevo" solo en la cabecera del 01/01; el Cierre del 31/12 sigue en el jueves sin marca | t6 | OK |
| H16 | Permisos: supervisor ve feriados en el calendario pero no la sección (redirige a /admin/turnos); crear, editar y eliminar por petición directa se rechaza; HR sí gestiona; EMPLOYEE y sin sesión no; otra empresa no ve ni cambia feriados ajenos (id enviado a mano) | t3, t6 | OK |
| H17 | Configurar redondeo: D4 con Sin redondeo, 5, 10 y 15 min, ayuda con ejemplo, guarda, bitácora `0 -> 15` y `15 -> 0`; se aplica a turnos que aún no empiezan en borrador y publicado, los empezados lo conservan | t5 | OK |
| H17 | Valores inválidos (7, 30, -5, "abc", vacío, 5.5, "010") rechazados por petición directa; `CHECK` en base impide 7 | t3 | OK |
| H17 | Horas en el detalle: "Trabajó 7 h (redondeo 15 min)" (06:53-15:07 con descanso), 7 h 30 min, 8 h (07:07:29) y 7 h 45 min (07:07:30); sin redondeo "7 h 35 min" | t5 | OK |
| H17 | **Decisión del dueño**: 07:00-11:00 y 11:30-15:10 sin redondeo -> "Trabajó 7 h 40 min" (**460 min**, el tramo fuera no cuenta); 07:00-11:00 y 11:30-15:05 -> 7 h 35 min | t5 | OK |
| H17 | El redondeo no cambia tardanza ("Tardanza 12 min", no 15), estado ni salida anticipada ("Salió 12 min antes"); semana entera idéntica al pasar los turnos por 5/10/15/0 | t4, t5 | OK |
| H17 | Nocturno: "Trabajó 8 h (redondeo 15 min)" y entrada 23:53 (-> 00:00 del sábado) cuenta en el día de inicio con "Tardanza 113 min" y 5 h 30 min | t5 | OK |
| H17 | Sin entrada o sin salida: "Horas trabajadas: —" + "Falta la entrada" / "Falta la salida" (rechazada y fuera de ventana); turno futuro sin línea | t5 | OK |
| H17 | Permisos: supervisor y empleado no ven ni cambian el redondeo (petición directa sin efecto); el supervisor sí ve las horas de su sucursal | t3, t5 | OK |
| H17 | Coherencia: 20 casos documentados (21 en `worked-time.cases.ts`, 5 nocturnos) | `worked-time.test.ts` (43 pruebas) | OK |
| H19 | "Ver mis turnos" muestra "Feriado: Día de prueba", "Feriado: …largo…" y "Feriado: Feriado próxima semana" (semana siguiente); nunca los de otra empresa; Zoe (empresa 2) solo ve el suyo | t7 | OK |
| H20 | Columna Turno de Asistencia: "Salió 30 min antes" en la salida asociada, "—" en las demás; supervisor solo su sucursal (Piantini y Principal por separado) | t4 | OK |
| H21 | Descartar: "Se descartarán 8 cambios y la semana volverá a lo publicado", calendario = publicado, "Publicar" deshabilitado, una entrada de bitácora por celda; recrea un turno quitado en el borrador; no toca otras sucursales | t2, t13 | OK |
| H21 | Supervisor descarta solo hoy en adelante ("1 cambio descartado; 1 de un día pasado solo lo puede descartar administración o RRHH"); ADMIN descarta el pasado | t13 | OK |
| H22 | Aviso "La semana del 02/11 tiene 3 cambios sin publicar" + "Abrir semana del 02/11"; una línea por semana en orden; no lista la semana vista, las pasadas ni otras sucursales; el enlace abre la semana conservando sucursal | t7 | OK |
| H22 / F9 | `pendingWeeks` (SQL) = `diffCells` (Node) en 3 semanas con casos tramposos (tolerancia distinta no cuenta; quitado, nuevo, descanso, inicio y plantilla distintos sí; sin sucursal y Principal) | t7 | OK |
| H23 | Won't: sin notificaciones, sin estado "Sin salida", sin KPI de salidas, sin precarga de feriados | revisión de UI | OK (no aparecen) |

## Casos borde y métricas

| Caso | Prueba | Resultado |
|---|---|---|
| Cambios después de publicar vuelven a "Sin publicar" y el empleado sigue viendo lo publicado | t1, t7 | OK |
| Publicación parcial por sucursal: Piantini no publica Principal ni "Sin sucursal" | t2 | OK |
| Empleado que cambia de sucursal con cambios sin publicar: cuentan en la nueva (Principal +1, sin sucursal -1) y se publican desde allí | t11 | OK |
| Cambios de días pasados siguen "Sin publicar" y solo ADMIN/HR los publican o descartan | t2, t13 | OK |
| Cambio de redondeo aplica a turnos que no empiezan; empezados lo conservan (igual que la tolerancia H5) | t5, t11 | OK |
| Empresas existentes al migrar: todo lo existente queda publicado (0 diferencias), redondeo fuera de {0,5,10,15} -> 0 (7 pasó a 0; 15 se conserva), turnos copian el redondeo de la empresa, feriados sin cambios | migración manual sobre base con datos | OK |
| `PublishedShift` con RLS activo y `CHECK` de duración, descanso, tolerancia y redondeo | catálogo de Postgres | OK |
| Entradas inválidas de publicar y descartar (huella mala, fecha inexistente, año fuera de rango, campo extra, sucursal vacía/inexistente, array) | t15 | OK |
| Publicar y descartar con N=0 -> `EMPTY` sin escribir | t15 | OK |
| Métrica "Aislamiento del borrador": 0 casos de borrador visible en /marcar, KPIs o Asistencia | t1, t2, t7, t16 | OK |
| Métrica "Rendimiento": calendario de 50 empleados con borrador, feriado, salidas y horas, 40 muestras en Chromium local: HTML p50 142 ms, p95 183 ms; hasta pintar la fila 50 p50 457 ms, **p95 572 ms** (<= 2 s). Con 350 cambios sin publicar: p95 577 ms | t8 | OK local (no se mide en staging) |
| Métrica "Publicar una semana de 50 empleados con 350 cambios <= 5 s": clic hasta mensaje 170 ms (acción 66 ms); 350 filas publicadas, 1 entrada de bitácora con 350 celdas; descartar 350 en 190 ms con 350 entradas | t8 | OK |
| Métrica "Exactitud" 20 + 20 casos y 50 de H6 con cualquier redondeo | vitest | OK |
| Métrica "Accesibilidad": 0 fallos serios de axe en calendario, feriados y ajustes | t9 | **FALLA** en el calendario; feriados y ajustes OK |
| Métricas de Esfuerzo (3 personas) y Adopción (30 días) | no verificables aquí | No aplica |

## UX, accesibilidad y responsive

| Verificación | Resultado |
|---|---|
| axe a 360 y 1280 px, claro y oscuro (58 combinaciones: calendario con borrador, con salidas y con feriado, M1 con "Sin publicar" y con salida/horas, D6, D7, "Más acciones", D4, P6 feriados lleno y vacío, D8 con errores, D9, Asistencia, /marcar) | 48 combinaciones con 0 críticos/serios; **10 FALLA** (calendario, Bugs 1 y 2). /marcar solo tiene `heading-order` (moderada, ya existente) |
| Sin scroll horizontal a 360, 640 (zoom 200 %) y 320 (reflow) en calendario, Asistencia, feriados y diálogos D6, D4 y D8; diálogos dentro de la pantalla | OK |
| Teclado: Enter abre D6 con el foco dentro y Escape lo devuelve a "Publicar (N)"; D7 y D9 con foco inicial en "Cancelar"; D8 con foco en Fecha y foco atrapado; flechas cambian el radio de redondeo; tras publicar el foco va al Alert de resultado | OK |
| Objetivos táctiles: opciones de redondeo de 44 px | OK |
| "Publicar" deshabilitado con motivo visible (no tooltip) en N=0 y mientras carga la semana; B1 con `aria-busy` al cambiar de semana | OK |
| Estados de error: calendario (mensaje, "Reintentar", filtros), /marcar ("No pudimos cargar tus turnos." con la tarjeta de marcar activa), Dashboard ("No disponible"), feriados (LoadError); /marcar sin feriados sale sin ellos | OK |
| Calendario con feriados no disponibles: la grilla debe mostrarse sin ellos (UX 4.1) | **FALLA** (Bug 4) |
| Contraste y tema oscuro de las marcas nuevas (borde discontinuo `--warning`, insignias, radios) | OK (axe `color-contrast` sin hallazgos en las 58 combinaciones) |

## Bugs

Ordenados por severidad.

### Bug 1 (Alta): axe serio `label-content-name-mismatch` en las pestañas de día del calendario (360 px)
- Regresión del Bug 1 de la fase 1 (esa vuelta lo corrigió quitando el `aria-label`).
- Archivos probables: `src/app/admin/turnos/day-view.tsx` (línea ~42, `aria-label={dayTabLabel(d, holiday, isToday)}`) y `dayTabLabel` en `src/lib/ui/shift-text.ts`.
- Pasos: entrar como `admin@qa1.do`, abrir `/admin/turnos?semana=2026-10-12&sucursal=<Piantini>&dia=1` con ventana de 360 px y ejecutar axe-core 4.14 (reglas por defecto), tema claro u oscuro.
- Esperado (spec H14 Accesibilidad y métrica de accesibilidad): 0 fallos críticos o serios.
- Obtenido: 7 nodos (`#dia-tab-0` a `#dia-tab-6`) en las 6 combinaciones de calendario a 360 px: la pestaña muestra "LUN" y "5" y su nombre accesible es "lunes 05/10"; el texto visible no está contenido en el nombre (WCAG 2.5.3). Un usuario de control por voz no puede decir "pulsar LUN 5".
- Arreglo sugerido: quitar el `aria-label` y dejar el texto visible más un `sr-only` con el detalle ("feriado Navidad", "hoy"), o que el nombre empiece por el texto visible ("LUN 5, lunes 05/10, feriado Navidad").
- Re-verificar: axe a 360 px en `cal-borrador`, `cal-salidas` y `cal-feriado`, claro y oscuro, debe dar `[]`.

### Bug 2 (Alta): axe serio `label-content-name-mismatch` en celdas con "Salió N min antes" (1280 px)
- Misma causa que el Bug 4 de la fase 1 (chips contiguos sin espacio en el DOM), ahora con el chip nuevo de salida anticipada.
- Archivos probables: `src/app/admin/turnos/shift-chip.tsx` (contenedor de chips de estado y de salida anticipada) y `src/app/admin/turnos/week-grid.tsx`.
- Pasos: como ADMIN, abrir `/admin/turnos?semana=2026-10-05&sucursal=<Piantini>` a 1280 px y ejecutar axe-core 4.14 por defecto.
- Esperado: 0 fallos serios.
- Obtenido: 4 nodos en la semana con borrador (12/10) y 7 en la semana 5/10, claro y oscuro (`td[data-row][data-col]`). Ejemplo: texto visible "…7 hPuntualSalió 30 min antes" (los dos chips son `span` hermanos sin espacio entre ellos) frente al nombre "…7 h Puntual Salió 30 min antes. Carlos Díaz, lunes 05/10…".
- Arreglo sugerido: separar los chips con un espacio real en el DOM (como se hizo con "Puntual Diferido" en la fase 1) o envolverlos en un contenedor que los separe con `gap` y un nodo de texto " ".
- Re-verificar: axe a 1280 px en `cal-borrador` y `cal-salidas`, claro y oscuro, debe dar `[]`.

### Bug 3 (Alta): el menú de celda (M1) se sale de la pantalla y sus últimos botones no se pueden pulsar (escritorio, desde 1024 px)
- Archivos probables: `src/app/admin/turnos/board.tsx` línea 93 (el ancla se acota con `window.innerHeight - 480`, supone un menú de 480 px como máximo) y `src/app/admin/turnos/modal.tsx` (`ANCHORED` no limita la altura al espacio que queda bajo el ancla). Lo que lo desborda es contenido nuevo de la fase 2: el bloque "Sin publicar / Publicado / Borrador" (+~170 px) y las líneas "Salida" y "Trabajó…" en el detalle.
- Pasos:
  1. Entrar como `admin@qa1.do` con ventana de 1366×768 y abrir `/admin/turnos?semana=2026-11-02&sucursal=<Piantini>` (la celda de Ana del martes 03/11 está "Libre" y "Sin publicar", con "Antes: Matutino").
  2. Pulsar esa celda: se abre la lista de plantillas con el bloque "Sin publicar" arriba.
  3. Abrir también el detalle de un turno pasado con salida y horas (`?semana=2026-10-05`, celda de Luis del sábado 10/10).
- Esperado: el menú cabe en la pantalla o se puede desplazar hasta su último botón ("Vespertino" al cambiar plantilla, "Quitar turno" en el detalle).
- Obtenido (3 plantillas activas, medido con Playwright): lista con "Sin publicar" de 532 px de alto que termina en y=820 con pantalla de 768; detalle con salida y horas de 519 px que termina en y=802 (768) y en y=1119 con pantalla de 1080. El último botón queda fuera de la vista y el diálogo no tiene scroll útil, por lo que no se puede elegir la última plantilla ni quitar el turno desde esas celdas. También ocurre con 1280×720, 1440×900 y 1920×1080 (con 5 plantillas incluso la lista de una celda libre sin marca). Captura: `capturas/turnos-fase-2/bug-popover-1366x768-sinpublicar.png` y `…-detalle.png`.
- Severidad alta porque bloquea asignar, cambiar y quitar turnos (flujos Must de H14) en pantallas de uso normal; en móvil (hoja inferior) no ocurre.
- Arreglo sugerido: calcular `y` con la altura real del menú (o con `max-height: calc(100dvh - var(--menu-y) - 8px)` y `overflow-y: auto` en el anclado) y/o centrar el menú cuando no cabe.
- Re-verificar: 1280×720 y 1366×768, abrir cada tipo de menú en la última fila y pulsar el último botón.

### Bug 4 (Baja): el calendario falla por completo si los feriados no se pueden leer
- Archivo probable: `src/lib/shifts/queries.ts` (`loadWeek`: la consulta de feriados está dentro del `Promise.all` sin `.catch`; solo la de otras semanas lo tiene).
- Pasos: renombrar temporalmente la tabla `Holiday` y abrir `/admin/turnos?semana=2026-10-12`.
- Esperado (UX 4.1, fila "Feriado en la semana"): la grilla se muestra sin feriados y sin bloquear.
- Obtenido: "No pudimos cargar los turnos. Revisa tu conexión e inténtalo de nuevo." y ninguna celda. (En /marcar sí cumple: la lista sale sin feriados.)
- El ADR (C2, 4.5) solo prevé degradar el aviso H22; conviene decidir si el criterio de la UX se mantiene y, de ser así, dar a los feriados su propio `.catch(() => ({}))`.

### Bug 5 (Baja): en el error de carga el calendario muestra valores inventados "Tolerancia: 0 min · Sin redondeo"
- Archivos probables: `loadFilterView` y `emptyWeekView` en `src/lib/shifts/queries.ts`, `src/app/admin/turnos/toolbar.tsx`.
- Pasos: renombrar temporalmente `PublishedShift` y abrir `/admin/turnos`.
- Esperado: no mostrar la tolerancia ni el redondeo, o mostrar los reales de la empresa (10 min y Sin redondeo en estos datos de QA, 0 solo por casualidad).
- Obtenido: "Tolerancia: 0 min · Sin redondeo · Límite semanal: 44 h" aunque la tolerancia real es 10 min; es un dato falso para quien revisa. (Viene de la fase 1; ahora se suma "Sin redondeo" falso, que con redondeo 15 sería engañoso.)

## Observaciones (no bloquean)
- **Bitácora de la baja de empleado**: el turno publicado de un día futuro que el borrador ya había quitado se borra sin entrada de bitácora (solo se registra una entrada por turno del borrador, con `alsoPublished`). Caso observado: Luis, 8 turnos publicados y 7 del borrador, 1 sin rastro. Coherente con el ADR 2.3, pero la spec dice "una por turno".
- **Peso de la página**: el HTML del calendario de 50 empleados pesa 787 kB sin comprimir (38.7 kB con gzip) frente a los ~60 kB que estimaba el ADR (6, "a medir"). El p95 es holgado, pero conviene vigilarlo si crecen las sucursales.
- **p95 en staging**: no se midió (solo local). Los márgenes son amplios (p95 572 ms frente a 2 s y 170 ms frente a 5 s para 350 cambios) pero la medición de staging sigue pendiente tras el despliegue.
- **Peticiones directas de supervisor a acciones con formulario** (`saveHoliday`, `saveShiftSettings`) responden 200 con un cuerpo opaco ("X": redirección lanzada por `requireManager`) y no cambian nada; las de EMPLOYEE y sin sesión responden 307 a `/login`. Correcto, solo se anota por si se esperaba un código tipo `FORBIDDEN`.
- **Textos en singular**: con N=1 el diálogo dice "Se publicará 1 cambio" / "Se descartará 1 cambio" (gramática correcta; la spec solo da ejemplos en plural).
- **Aviso de otras semanas (H22)** incluye la semana actual mientras tenga cambios (aunque contenga días pasados); es lo que define el ADR ("desde el lunes de hoy") y la spec dice "de hoy en adelante". Si el dueño solo quiere semanas futuras, hay que ajustarlo.
- **Móvil a 360 px**: "Publicar (3)" y "Más acciones" parten su texto en dos líneas; es solo estético.
- **Asistencia con la versión publicada no disponible**: la columna "Turno" muestra "—" en silencio (sin error); /marcar y Dashboard sí avisan.
- **README**: cita "20 casos" de horas trabajadas y 21 de salida anticipada; los archivos tienen 21 y 22 (el desvío es el caso borde extra que ya indica su comentario).
- Marcajes insertados por SQL para "al marcar entrada de nuevo la marca desaparece" y "rechazo con salida anterior válida" (el rechazo sí se hizo por la UI de Asistencia).

## Limpieza
- Servidor `next start` detenido (puerto 3100). El Postgres local de QA (`/var/tmp/pgqa`, puerto 5433, solo local, bases `checkin_f2`) sigue activo.
- No se modificó código de producción ni se hizo commit. Los scripts y los datos de QA quedaron fuera del repo.

---

# Vuelta 2

Fecha: 13/10/2026. Build de producción (`npm run build && npm start`) contra `checkin_f2` (Postgres local 5433), Chromium de `/opt/pw-browsers`. Scripts de QA fuera del repo (`t17.mjs` bugs 1-5 y zoom real, `t18.mjs` bug 5 ampliado; más los de la vuelta 1).

## Verificación por bug

| Bug | Escenario original | Test | Resultado |
|---|---|---|---|
| 1 (Alta) axe `label-content-name-mismatch` en pestañas de día, 360 px | `cal-borrador`, `cal-salidas`, `cal-feriado`, claro y oscuro | t17: las 7 pestañas de cada caso tienen nombre accesible que empieza por el texto visible (ej. "MAR 13" -> "MAR 13, martes 13/10, feriado Día de prueba, hoy") y axe serios/críticos = `[]` (12 combinaciones) | OK |
| 2 (Alta) idem en celdas con "Salió N min antes", 1280 px | semanas 05/10 y 12/10, claro y oscuro; además celda con marcaje pendiente | t17: axe `[]` en 4 combinaciones; el DOM trae un espacio real entre los chips; con un marcaje de Carlos puesto en PENDING la celda dice "Puntual Pendiente Salió 40 min antes" en el texto visible y en el nombre accesible, y axe da `[]` (marcaje restaurado) | OK |
| 3 (Alta) menú de celda fuera de pantalla | 3 escenas (lista "Sin publicar", lista libre, detalle con salida) en 1024x600, 1280x720, 1366x768 y zoom 200 % real (viewport 640x360, dpr 2) | t12 y t17: el diálogo queda dentro del viewport en todas (con scroll interno cuando no cabe: 1280x720 "Sin publicar" 718/702 px, 1024x600, zoom 200 %); el último botón es alcanzable con `scrollIntoView` y un clic real sobre "Vespertino" en 1280x720 asigna el turno y cierra el diálogo | OK |
| 4 (Baja) feriados ilegibles tumban el calendario | tabla `Holiday` renombrada, `/admin/turnos?semana=2026-10-12` | t17: se muestran las 21 celdas, sin mensaje de error; `/marcar` sigue bien; al restaurar vuelve el feriado | OK |
| 5 (Baja) "Tolerancia: 0 min · Sin redondeo" inventados | `PublishedShift` renombrada; además tolerancia 7 / redondeo 15; además `Company.roundingMin` ilegible | t17/t18: con error de carga se muestran la tolerancia y el redondeo reales ("Tolerancia: 10 min · Sin redondeo"; con 7/15: "Tolerancia: 7 min · Redondeo: 15 min"); si los ajustes no se pueden leer la línea desaparece y solo queda "Límite semanal: 44 h (provisional)" | OK |
| Observación bitácora en baja | baja de Luis (7 turnos de borrador, 8 publicados futuros) | t11 (aserción actualizada): 8 entradas `shift.remove`/`employee.deactivate` = 7 del borrador (`alsoPublished: true`) + 1 del publicado huérfano (`publication: "published"`); ningún turno borrado sin rastro. `deactivation.test.ts` en verde | OK |

Zoom real: 640x360 con `deviceScaleFactor` 2 (equivale a 200 % a 1280) y 320x256 con factor 4 (400 %). La escena `/marcar` que no corrió en la vuelta 1 ya corrió: Ana con turno de hoy, sin scroll horizontal (documento de 640 y 320 px) y axe 0 serios/críticos en ambos.

## Regresión

- Suite CI: `npm test` 48 archivos / 1047 tests en verde; `npm run lint` sin avisos; `tsc --noEmit` sin errores; `npm run build` correcto.
- Scripts de la vuelta 1 (t1-t15 completos tras re-sembrar): 321 OK y un FALLA atribuible a mi propia aserción de la vuelta 1 ("exactamente 7 entradas de bitácora"), que codificaba el comportamiento ahora corregido (son 8). Aserción ajustada a "una entrada por cada turno que desaparece"; t1-t11 re-ejecutados tras re-sembrar: 297 OK, 0 FALLA.
- axe (reglas por defecto + wcag2a/aa/21/22 + best-practice): 58 combinaciones (calendario borrador/salidas/feriado, menús M1, D4, D6, D7, D8, D9, feriados, asistencia y /marcar a 360 y 1280 px, claro y oscuro): 0 serios/críticos y 0 scroll horizontal. Solo queda el aviso moderado `heading-order` en `/marcar` (fase 1, no bloquea).
- Reflow: 640 px (zoom 200 %) y 320 px (400 %) en 7 pantallas: sin scroll horizontal y diálogos dentro de la pantalla; teclado y foco (D4, D6, D7, D8, D9) sin cambios.
- Capturas nuevas en `/mnt/project-files/specs/capturas/turnos-fase-2/` con prefijo `v2-` (tabs 360, menú 1280x720 y zoom 200 %, /marcar zoom, sin feriados, error de carga con valores reales y con ajustes ilegibles), más las regeneradas de axe y reflow.

## Bugs nuevos

Ninguno. Observaciones menores:
- Con los ajustes de la empresa ilegibles el calendario sigue mostrando "Límite semanal: 44 h (provisional)"; es una constante de la app, no un dato de la empresa.
- La lista "Sin publicar" a 1280x720 tiene scroll interno (718 px de contenido en 702); es el comportamiento pedido.

## Limpieza

Servidor `next start` detenido (puerto 3100). Postgres de QA (5433) sigue activo. Tablas y columnas renombradas, marcaje en PENDING y ajustes de empresa restaurados (tolerancia 10, sin redondeo). No se modificó código de producción ni se hizo commit.

## Veredicto final de la vuelta 2: **APROBADO**

Los bugs 1-5 y la observación de bitácora están corregidos y verificados con su escenario original (incluido zoom 200 % real y `/marcar`), sin regresiones en la suite CI ni en los scripts de la vuelta 1.
