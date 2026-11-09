# QA: Turnos y calendario

- Fecha: 2026-10-13 · Spec: `docs/specs/turnos.md` · ADR: `docs/adr/003-turnos.md` · UX: `docs/ux/turnos.md` · Design system: `design-system/checkin/pages/turnos.md`
- Rama: `claude/project-thread-dq36rv` (commit `5887630`)
- Veredicto: **RECHAZADO** (1 bug de severidad alta: axe serio en el calendario, criterio Must de H2; 1 media y 1 baja). El resto de la feature cumple; los arreglos son pequeños y localizados.

## Suite
| Comando | Resultado |
|---|---|
| `npm test` | OK, 482 pruebas en 31 archivos (incluye los 50 casos documentados de H6, 10 nocturnos, `shifts`, `shift-plan`, `week-view`, `permissions`, `template-propagation`, `deactivation`, `summaries`) |
| `npx next typegen && npx tsc --noEmit`, `npm run lint`, `npm run build` | No repetidos: CI verde en GitHub para este commit. El `next start` de QA usa el build existente (sin cambios de código desde entonces) |
| Pruebas de navegador (Playwright + Chromium, login real, Postgres local) | 206 comprobaciones OK en la tanda completa t1-t17, más unas 60 en pruebas añadidas o corregidas en esta vuelta (estados contra marcajes reales, madrugada, zoom, arrastre con Ctrl, baja con turnos futuros, cambio de sucursal, estados de error); fallos reales: ver Bugs |

## Método
- Postgres local `checkin_qa` con migraciones y seed, más datos de QA (`seed-qa`): empresa demo con sucursales Principal y Piantini, empleados Ana, Luis, María, Pedro (inactivo), Sofía (sin sucursal), Carlos y Elena (Piantini), supervisores (Piantini, Principal y sin sucursal), HR, segunda empresa "Otra SRL", empresa vacía y super admin. Marcajes controlados en la semana 5-11/10 (borde de tolerancia, ventana de 2 h, nocturno, pendiente, diferido, rechazado, sin turno).
- `next start` con build de producción. **Reloj del servidor simulado**: un `--require` solo de QA desplaza `Date` para reproducir "hoy = lun 12/10 a las 8:40 p. m." (la sesión previa se cortó con ese reloj; el contenedor ya iba por el 13/10). Para la madrugada se reinició con "sáb 17/10 01:00" y "sáb 17/10 06:10". No se tocó código de producción. Efecto colateral: el reloj del navegador en `/marcar` muestra la hora real, no la simulada (artefacto de QA, no bug).
- Escritura directa con la Server Action: se interceptó la petición real del navegador y se sustituyeron sus argumentos (supervisor, otra empresa, empleado, sin sesión, fechas pasadas).
- axe-core 4.14 con opciones por defecto y con wcag2a/2aa/21a/21aa/22aa + best-practice, en 4 pantallas × claro/oscuro × 360/1280 y con diálogos abiertos.
- Capturas (16) en `specs/capturas/turnos/` del folder del proyecto, regeneradas hoy. Comparadas con `stitch_checkin_workforce_saas/checkin_turnos/screen.png`: mismo esquema (cabecera con acciones, barra de sucursal y semana, grilla con "Hoy", fichas de plantilla, total por día y leyenda); faltan a propósito lo que la spec saca de alcance (áreas/puestos, panel derecho, borrador/publicar, vista Día/Mes, imprimir). Nota: en las capturas de página completa a 360 px la barra inferior fija aparece a mitad de la imagen (artefacto de `fullPage`).
- Los scripts se archivaron fuera del repo (ver "Limpieza").

## Criterios Must y Should
| # | Criterio | Prueba | Resultado |
|---|---|---|---|
| H1 | Crear plantilla "7 h programadas" + bitácora | t2 (vista previa, fila en lista, `shiftTemplate.create`) | OK |
| H1 | Validaciones: nombre vacío, inicio = fin, HH:mm inválido (24:00, 7:00), descanso negativo y >= duración; mensaje junto al campo y resumen enfocable | t2 | OK |
| H1 | Nombre único sin distinguir mayúsculas ("matutino") | t2 | OK |
| H1 | Archivar con turnos: deja de ofrecerse, los asignados siguen visibles, bitácora; reactivar | t3 | OK |
| H1/P7 | Editar Matutino a 08:00: de hoy en adelante cambia, pasados conservan 07:00 y su "Tardanza 11 min"; bitácora con `affectedCount` | t3 | OK |
| H1 | Aislamiento entre empresas (crear, editar, archivar, asignar con id ajeno, empleado ajeno) | t12, t12b | OK |
| H2 | Semana actual, primera sucursal por orden alfabético, filas por apellido, "LUN 12/10", "Hoy" en texto, horario 12 h, "Libre" | t1, t18, capturas | OK |
| H2 | Navegar (anterior, siguiente, Hoy, sucursal) y URL compartible | t16, t6 | OK |
| H2 | Estados vacíos: sin sucursales, sin empleados, sin plantillas, semana sin turnos; sin datos de ejemplo | t14 | OK |
| H2 | "Sin sucursal" visible para ADMIN/HR y no para supervisor | t14, t6 | OK |
| H2 | Celular: vista por día con selector, mismas acciones sin arrastrar, objetivos >= 44 px | t15, t16 | OK |
| H2 | Tiempo de carga con 50 empleados, p95 <= 2 s | `perf` (40 muestras, Chromium) | OK local: p50 517 ms, p95 603 ms hasta pintar la fila 50; HTML p95 112 ms. Medido en local, no en staging |
| H2 | axe sin fallos críticos ni serios a 360 y 1280, claro y oscuro | `axe2`, `shots-axe` | **FALLA** (Bug 1). Plantillas, Dashboard, /marcar y los diálogos: 0 violaciones |
| H2 | Estados distinguibles con texto además de color | capturas, t18 | OK |
| H3 | Asignar, cambiar y quitar (con confirmación) + bitácora con antes/después | t1 | OK |
| H3 | Un turno por día con otra sesión: "Ana ya tiene turno ese día", calendario se actualiza, una fila | t4 | OK |
| H3 | Solape con el día anterior (texto exacto + "Ver turno del domingo") y con el siguiente | t4, t4b | OK |
| H3 | Supervisor en fechas pasadas: sin acciones y rechazo directo `PAST_DATE` (asignar, cambiar, quitar, mover desde y hacia) | t6 | OK |
| H3 | ADMIN/HR en fechas pasadas: se guarda, bitácora, estado recalculado, aviso | t4 | OK |
| H3 | Empleado inactivo: "El empleado está inactivo" | t4, t13 | OK |
| H4 | Plantilla "Cierre" 22:00-06:00, 30 min: 7.5 h, "+1 día", luna | t2, t18 | OK |
| H4 | Tardanza nocturna: entrada sáb 00:15 -> "Tardanza 135 min" en el viernes; sin ausencia ni tardanza el sábado | t18, `night` fase 1 | OK |
| H4 | Ausencia nocturna: "Sin entrada" a las 01:00 del sábado y "Ausente" a las 06:10 | `night` fases 1 y 2 | OK |
| H4 | Domingo nocturno cuenta 7.5 h en la semana del domingo y no en la siguiente; "Hasta 06:00 a. m." el lunes | t9 | OK |
| H5 | Tolerancia: guardar 5, bitácora 10 -> 5, turnos que no han empezado adoptan 5 y los empezados conservan 10 (ADR A1) | t7 (con reloj simulado) | OK |
| H5 | Rango: 61, -1, 5.5, vacío y "abc" rechazados con "Escribe un número entero entre 0 y 60"; 0 y 60 aceptados | t7 | OK |
| H5 | Borde 07:10:59 Puntual / 07:11:00 Tardanza 11 min | t18 (datos reales), unit tests | OK |
| H5 | Sin permiso: supervisor, supervisor sin sucursal, empleado y anónimo por petición directa no cambian nada; admin de otra empresa solo cambia la suya; HR sí puede | t7, t7c | OK |
| H6 | Cada celda pasada muestra exactamente un estado; futuros sin estado | t18 (14 casos reales) | OK |
| H6 | Entrada asociada: 04:30 queda fuera, se usa 06:50 | t18 | OK |
| H6 | Pendiente y diferido se muestran con la marca; rechazado deja de contar y se recalcula (Elena pasa a "Sin entrada") | t18, t11 | OK |
| H6 | Sin turno que marca: "Libre · marcó 09:02 a. m." y sin tardanza | t18, t11 | OK |
| H6 | 50 casos del motor de reglas | `shifts.test.ts` (50 casos, 10 nocturnos) | OK |
| H7 | Supervisor: sin selector, URL de otra sucursal ignorada, envío directo con empleado/turno/sucursal ajenos rechazado (asignar, cambiar, quitar, mover, copiar, copiar semana, aplicar plantilla) y nada guardado | t6 | OK |
| H7 | Supervisor sin sucursal: texto exacto del estado vacío | t14 | OK |
| H7 | Menú: "Turnos" sin "Pronto" para ADMIN, HR, SUPER_ADMIN y SUPERVISOR; empleado y anónimo redirigidos | t14, t6 | OK |
| H7 | Bitácora: una entrada por plantilla/turno/tolerancia con autor, antes y después; masivas con una por turno | t1-t3, t7, t8 | OK |
| H7 | Aislamiento por empresa en turnos (asignar, quitar, cambiar, copiar, aplicar plantilla) | t12 | OK |
| H8 | Copiar semana: "5 turnos copiados, 4 omitidos" con motivos (ya tenía turno, inactivo, plantilla archivada, solape); no sobrescribe; semana pasada rechazada (`PAST_WEEK`) | t8 | OK |
| H9 | Aplicar plantilla a varios: lun-sáb según días sugeridos, omite ocupados con resumen; todo o nada con fallo inducido en BD (trigger) sin filas ni bitácora; botón deshabilitado con motivo | t8 | OK |
| H10 | Mover y copiar por menú ("Mover a…", "Copiar a…"), por teclado (M/C, flechas, Enter, Escape) y por arrastre; copia con Ctrl; destino ocupado no cambia nada | t5, t5b, t16 (móvil) | OK |
| H11 | Total semanal, "49.5 h · 5.5 h sobre el límite" con texto, opción "Quedaría en 49.5 h", anuncio, no bloquea, pie por día | t9 | OK |
| H12 | `/marcar`: "Tu turno de hoy", "Hoy no tienes turno", semanas actual y siguiente sin turnos ajenos; nocturno en curso con "termina hoy 06:00 a. m."; botones visibles a 360×640 | t10, t10b, `night` | OK |
| H13 | Dashboard: "Tardanzas hoy" y "Ausencias hoy" se recalculan; "Sin turnos programados hoy" en lugar de 0 | t11 | OK |
| H13 | Asistencia: "Puntual", "Tardanza N min", "Sin turno" y "—" en salidas | t11 | OK |
| Borde | Baja: quita turnos desde mañana (una entrada `shift.remove` por turno, 3 de 3), conserva pasados y hoy ("Inactivo"), reactivar no los devuelve | t13 | OK |
| Borde | Cambio de sucursal: aparece en la nueva con sus turnos y sale de la anterior | t19 | OK |
| Borde | Zona horaria (23:30 local) | `rd-time.test.ts`, `dashboard.test.ts` | OK |
| H14-H17 | Could, fuera de esta entrega (P11, P12, P13 ★) | n/a | No aplica |

## UX, accesibilidad y responsive
| Verificación | Resultado |
|---|---|
| Sin scroll horizontal a 360 px (turnos, plantillas, dashboard, /marcar, claro y oscuro) | OK, `scrollWidth` 360 |
| Teclado: un solo punto de tabulación, flechas, Inicio/Fin, Ctrl+Inicio/Fin, Tab sale, Espacio/Enter abren la hoja, foco dentro y atrapado en el diálogo, Escape devuelve el foco a la celda, M/C | OK (t17, t5) |
| Zoom 200 % (640 px) y 400 % (320 px), calendario y /marcar: vista por día, hoja dentro del ancho, sin scroll horizontal | OK |
| Zoom 200 % en Plantillas | **FALLA** (Bug 2) |
| Estados: carga (skeleton `aria-busy`), vacíos (4 variantes), error de acción, éxito con anuncio único | OK |
| Estado de error de carga (calendario, /marcar, Dashboard, Asistencia) con la tabla de turnos no disponible | OK con una desviación (Bug 3) |
| Contraste y tema claro/oscuro en capturas | OK a simple vista; axe sin fallos de contraste |
| Objetivos táctiles móviles >= 44 px (pestañas de día, opciones de la hoja 44/86 px) | OK |

## Bugs
Ordenados por severidad.

### Bug 1 (Alta): axe reporta un fallo serio en el calendario (criterio Must de H2)
- Archivos probables: `src/app/admin/turnos/week-grid.tsx` líneas 134 (`th`), 172 (celda) y 229 (total por día); `src/app/admin/turnos/day-view.tsx` líneas 42 (pestañas de día) y 89/92 (tarjeta de empleado); `src/lib/ui/shift-text.ts` (`cellAccessibleName`).
- Pasos: entrar como `admin@demo.do` a `/admin/turnos?semana=2026-10-12`, ejecutar axe-core 4.14 con opciones por defecto, a 360 px y a 1280 px, tema claro y oscuro.
- Esperado (spec H2 Accesibilidad): sin fallos críticos ni serios.
- Obtenido, en las 4 combinaciones: `label-content-name-mismatch` (serio, WCAG 2.5.3 "Etiqueta en el nombre"): 10 nodos a 360 px (pestañas: texto visible "LUN 12", nombre accesible "lunes 12/10, hoy") y 11 a 1280 px (celdas: visible "MATUTINO 10:30 p. m. - 11:30 p. m. 0 h", nombre accesible "María Díaz, lunes 12/10: Matutino, 10:30 p. m. a 11:30 p. m., 0 horas…"). A 1280 px además `empty-table-header` (menor, 7 nodos): el `th` del día tiene el texto visible en un `span aria-hidden` y un `aria-label`, y axe lo ve vacío.
- Efecto real: quien use control por voz ("pulsar LUN 12") no puede activar pestañas ni celdas.
- Arreglo sugerido: que el nombre accesible empiece por el texto visible (o quitar el `aria-label` en `th` y pestañas y dejar el texto visible, añadiendo el detalle con `sr-only`).
- Re-verificar: `axe2` y `shots-axe` deben dar 0 violaciones en las 4 combinaciones.

### Bug 2 (Media): desborde horizontal de la página de Plantillas entre 640 y ~686 px (zoom 200 % en un monitor de 1280)
- Archivo probable: `src/components/ui/data-list.tsx` línea 29 (`<table className="hidden w-full border-collapse text-left sm:table">` sin contenedor con `overflow-x-auto`). `src/app/admin/dashboard/live-table.tsx:56` usa el mismo patrón, aunque ahí no desborda con los datos de QA.
- Pasos: entrar como admin, abrir `/admin/turnos/plantillas` con 3 o más plantillas (con una columna "Horario" nocturna "10:00 p. m. - 06:00 a. m. +1 día") y ventana de 640 px de ancho CSS (zoom 200 % a 1280 px).
- Esperado: sin scroll horizontal de página (UX sección 6: verificar zoom 200 %; spec: la página nunca se desplaza en horizontal).
- Obtenido: `scrollWidth` 687 con viewport 640; a 700 px o más y a 320-639 px no ocurre.
- Arreglo sugerido: envolver la tabla en `overflow-x-auto` o pasar a lista por debajo de `md`.

### Bug 3 (Baja): el error de carga del calendario no deja la barra de filtros activa
- Archivo probable: `src/app/admin/turnos/page.tsx` líneas 31-38 (el `catch` devuelve solo `PageHeader` + `LoadError`).
- Pasos: forzar un fallo de lectura de turnos (en QA, renombrar temporalmente la tabla `ShiftAssignment`) y abrir `/admin/turnos`.
- Esperado (`docs/ux/turnos.md` 4.1 "Error de carga"): `Alert` de error con "Reintentar" y la barra de filtros activa.
- Obtenido: aparece el mensaje y "Reintentar", pero no el selector de sucursal ni la navegación de semana; la persona solo puede reintentar con la misma URL.

## Observaciones (no bloquean)
- Dashboard de madrugada: a las 01:00 del sábado con tres turnos "Cierre" del viernes en curso, "Tardanzas hoy" y "Ausencias hoy" muestran "Sin turnos programados hoy". Es coherente con la regla "la fecha del turno es la de inicio" (los turnos son del viernes), pero un admin puede leerlo como "nadie trabaja". Conviene confirmarlo con el dueño.
- La salida del flujo "empleado entra a `/admin/turnos`" redirige a `/login` (no a `/marcar`); es el comportamiento de `/admin` ya existente.
- El p95 de carga se midió con Postgres local; la spec lo pide en staging. Con 112 ms de HTML y 603 ms hasta pintar hay margen amplio, pero falta medirlo allí tras el deploy.

## Limpieza
- Los 40 scripts de QA que estaban en `tests/qa-turnos/` (versionados en el commit `5887630`, dependen de `/tmp/claude-0`, de ids locales, del Chromium de `/opt` y de un reloj simulado) se movieron a `/home/claude/qa-turnos-scripts/`. En el árbol de trabajo aparecen como borrados; no se hizo commit ni push. Quien prefiera conservarlos en el repo debe restaurar esa carpeta con `git checkout -- tests/qa-turnos`.
- El servidor `next start` se detuvo; Postgres sigue corriendo con los datos de QA (base `checkin_qa`, solo local).

---

# Vuelta 2 (regresión tras las correcciones del frontend-dev)

Entorno: build nuevo (`next build`) y `next start` en el puerto 3100 con reloj simulado (lunes 12/10/2026 noche), Postgres local `checkin_qa`. Se re-ejecutaron los scripts de `/home/claude/qa-turnos-scripts/` (semilla, login, t1-t17 completos, axe2, axe3, z200, t18-t20, shots-axe), más un barrido nuevo de ancho 320-1000 px (paso 10) sobre Plantillas y Dashboard. Vitest: 31 archivos, 483 tests OK. `tsc` sin errores; `eslint` 0 errores.

## Verificación de los 3 bugs

| Bug | Verificación | Resultado |
|---|---|---|
| 1 label-content-name-mismatch / empty-table-header | axe2 (claro/oscuro, 360/1280, menús M1/D3/D4 abiertos, Plantillas con errores) y shots-axe | PARCIAL. `empty-table-header` desaparece y a 360 px (pestañas de día) hay 0 violaciones. A 1280 px queda 1 nodo serio de `label-content-name-mismatch` en claro y oscuro: ver Bug 4 |
| 2 Desborde en Plantillas 640-686 px | z200 (640 y 320 px) y barrido 320-1000 px en Plantillas y Dashboard | CORREGIDO: 0 anchos con desborde |
| 3 Filtros activos en el error de carga | t20-errores (tabla `ShiftAssignment` renombrada temporalmente y restaurada; 21 filas intactas) | CORREGIDO: mensaje, Reintentar y barra de filtros activa |

## Regresión

- t1-t17 (grilla, vista por día, teclado M/C/Enter/Esc, anuncios, hoja de celda, foco, cambio de sucursal, errores): OK con los nombres accesibles nuevos. Solo fallaron 2 aserciones de t17 que comprobaban el formato antiguo ("Ana Pérez, lunes 12/10: Matutino" y `aria-label="hoy"` en el `th`). Se actualizaron al diseño nuevo (el nombre accesible empieza por el texto visible: "Matutino 08:00 p. m. - 11:00 p. m. 2 h Puntual Diferido. Ana Pérez, lunes 12/10. Enter para ver opciones."; el `th` muestra "LUN 12/10 Hoy") y pasan.
- t18-t20 y z200 (200 % y 400 %): OK.
- Capturas regeneradas en `/mnt/project-files/specs/capturas/turnos/` (turnos, turnos-plantillas, dashboard y marcar; claro/oscuro; 360/1280). Sin scroll horizontal en ninguna.

## Bug nuevo

### Bug 4 (Media-Alta): label-content-name-mismatch persiste en celdas con dos chips de estado (1280 px)
- Archivos probables: `src/lib/ui/shift-text.ts` (`cellAccessibleName`) y el render de la celda en `src/app/admin/turnos/week-grid.tsx` (chips "Puntual" y "Diferido" en `span` contiguos).
- Pasos: entrar como `admin@demo.do`, abrir `/admin/turnos?semana=2026-10-12&sucursal=<Principal>` a 1280 px y ejecutar axe-core 4.14 con opciones por defecto.
- Esperado: 0 violaciones serias (spec H2 Accesibilidad, criterio Must).
- Obtenido: 1 nodo serio, la celda de Ana Pérez del 12/10 (la única con dos chips). `textContent` visible: "...2 h PuntualDiferido" (sin espacio entre chips); nombre accesible: "...2 h Puntual Diferido. Ana Pérez...". El texto visible no es subcadena del nombre.
- Arreglo sugerido: separar los chips con un espacio real en el DOM, o que el nombre accesible use exactamente el mismo texto que el visible.
- Re-verificar: axe3 y shots-axe a 1280 px deben dar `[]`.

## Veredicto final: **RECHAZADO**

Los Bugs 2 y 3 están corregidos y no hay regresiones funcionales, pero el Bug 1 sigue abierto en 1280 px (Bug 4): axe reporta un fallo serio en el calendario y la spec exige cero. Es un arreglo pequeño; tras corregirlo basta repetir axe3/axe2/shots-axe.

Limpieza: servidor detenido; Postgres sigue activo. t17.mjs actualizado en `/home/claude/qa-turnos-scripts/`.

---

# Vuelta 3

Build nuevo y servidor con reloj simulado; se re-sembró la base (runall.sh) y se ejecutaron t1-t17, axe2, axe3 y shots-axe.

- Presencia de la celda: `textContent` de la celda de Ana Pérez 12/10 (`td[data-row=2][data-col=0]`) = "Matutino 08:00 p. m. - 11:00 p. m. 2 h Puntual Diferido " (ya con espacio); nombre accesible "...Puntual Diferido. Ana Pérez, lunes 12/10. Enter para ver opciones." La celda con los dos chips existe en el DOM analizado.
- axe3 (1280 y 360): `[]`. axe2 DEFAULT en claro/oscuro, 360/1280: `[]` en las 4 combinaciones; menús M1/D3/D4 y Plantillas con errores sin violaciones.
- shots-axe: 0 violaciones en las 16 combinaciones (4 páginas x claro/oscuro x 360/1280); capturas regeneradas en `/mnt/project-files/specs/capturas/turnos/`.
- t1-t17: 0 FALLA (t17: 11 OK).
- Nota de método: una segunda ejecución sin re-sembrar dio resultados falsos porque t17 muta datos; con la semilla limpia todo pasa.

Bug 4: CORREGIDO. Bugs 1, 2 y 3: corregidos.

## Veredicto final: **APROBADO**

Servidor detenido; Postgres sigue activo.
