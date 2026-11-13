# UX: Turnos y calendario

Fecha: 2026-10-13 · Autor: Diseñador UI/UX · Spec: `docs/specs/turnos.md` (aprobada el 2026-10-12, todas las ★) · Estado: aprobada por el dueño el 2026-10-13 (todas las ★ de la sección de preguntas)
Design system: `design-system/checkin/MASTER.md` + override `design-system/checkin/pages/turnos.md`
Referencias: Stitch `checkin_turnos/`, `checkin_marcar_empleado/`, `checkin_dashboard_desktop/`, `checkin_workos/DESIGN_*.md`; capturas actuales `specs/capturas/panel-modular/turnos-*.png` (página "Próximamente" que se reemplaza).

Stack detectado (`package.json`): Next.js 16.4 + React 19.3 + Tailwind CSS v4 + `lucide-react`. Sin librerías nuevas: lo que haga falta para arrastrar, popovers o grilla accesible lo decide el arquitecto.

---

## 1. Historias cubiertas

| Historia | Prioridad | Dónde se resuelve |
|---|---|---|
| H1 Plantillas | Must | Pantalla P2 "Plantillas de turno" |
| H2 Calendario semanal por sucursal | Must | P1 (escritorio: grilla; móvil: vista por día) |
| H3 Asignar, cambiar, quitar | Must | P1 → menú de celda (M1) |
| H4 Turnos que cruzan medianoche | Must | Ficha nocturna, "+1 día", aviso en el día siguiente, validación de solape |
| H5 Tolerancia | Must | Diálogo D4 "Ajustes de turnos" |
| H6 Estado de asistencia | Must | Estado dentro de la ficha (hoy y pasado) |
| H7 Permisos y bitácora | Must | Matriz de visibilidad por rol (sección 3.6); la bitácora no tiene UI nueva |
| H8 Copiar semana anterior | Should | Diálogo D2 + resumen D5 |
| H9 Aplicar plantilla a varios | Should | Diálogo D3 + resumen D5 |
| H10 Arrastrar y soltar | Should | Grilla de escritorio + "Mover a…" / "Copiar a…" (D1) + teclado |
| H11 Horas y aviso de 44 h | Should | Columna fija de empleado + pie de la grilla + resumen en móvil |
| H12 Empleado ve sus turnos | Should | P3 bloque en `/marcar` |
| H13 Dashboard y Marcajes | Should | P4 KPIs + P5 columna "Turno" |
| H14 Borrador/publicación | Could, **fuera** (P11 ★) | No se diseña. Sin botón "Publicar" ni etiqueta "Borrador". |
| H15 Salida anticipada | Could, siguiente entrega (P12 ★) | No se diseña. La ficha deja sitio para una segunda línea de estado en el futuro. |
| H16 Feriados | Could | No se diseña (no hay registro de feriados aún). El encabezado de día deja sitio para una segunda línea. |
| H17 Redondeo | Could | No se diseña. |
| H18 | Won't | No se muestra nada de vacantes, permutas, solicitudes ni turnos partidos. |

Bloques de Stitch que **no** se muestran, ni con datos de ejemplo: agrupación por área (Salón/Cocina) y puesto del empleado; panel derecho (Turnos vacantes, Solicitudes pendientes, Cumplimiento legal); "Publicar turnos" y "Semana 43 (Borrador)"; montos RD$ y "Sobretiempo RD$"; selector Día/Semana/Mes; imprimir; búsqueda y notificaciones de la topbar; "Cierre quincenal"; permisos y vacaciones dentro de la grilla.

---

## 2. Flujos de usuario

Convenciones: **[A]** = ADMIN/SUPER_ADMIN/HR, **[S]** = SUPERVISOR, **[E]** = EMPLOYEE. "Celda" = empleado × día.

### F1 Ver la semana (H2, H6, H11)
1. [A][S] Entra a Turnos desde el menú lateral o la barra inferior.
2. Ve la semana actual (lun-dom) de la primera sucursal por orden alfabético ([S]: la suya, sin selector). La URL refleja sucursal y semana.
3. Recorre la grilla: cada fila es un empleado (por apellido) con sus horas de la semana; cada celda muestra el turno o "Libre"; hoy está marcado con "Hoy"; los turnos de hoy y pasados muestran su estado.
4. Cambia de semana con "Semana anterior" / "Semana siguiente" / "Hoy", o de sucursal con el selector ([A] incluye "Sin sucursal" si hay empleados sin sucursal).
- **Error:** la carga falla → bloque de error con "Reintentar" en lugar de la grilla; la barra de navegación sigue usable.
- **Vacíos:** ver sección 4 (sin sucursales, sin empleados, sin plantillas, supervisor sin sucursal).

### F2 Asignar un turno (H3)
1. Activa una celda "Libre" (clic, toque, Enter o Espacio).
2. Se abre el menú de celda M1 con el título "Ana Pérez · mar 13/10" y la lista de plantillas activas (nombre, horario, horas; las nocturnas con luna y "+1 día"). Cada opción indica el total semanal resultante: "Quedaría en 42 h".
3. Elige una plantilla → se guarda al momento. El botón muestra "Guardando…"; al terminar el menú se cierra, la celda muestra la ficha y el foco vuelve a la celda. Anuncio: "Matutino asignado a Ana Pérez el martes 13/10".
4. Si el total pasa de 44 h, el anuncio añade "Ana Pérez suma 46 h, 2 h sobre el límite" y la fila muestra el aviso. No se bloquea.
- **Error de solape (H3/H4):** el menú sigue abierto y muestra un Alert de error con el texto exacto "Se cruza con el turno del lunes (termina 06:00 a. m.)" y un enlace "Ver turno del lunes" que cierra el menú y lleva el foco a esa celda. No se guarda nada.
- **Error de concurrencia:** Alert "Ana ya tiene turno ese día"; la grilla se refresca y el menú se cierra, con el foco en la celda ya actualizada.
- **Empleado inactivo:** Alert "El empleado está inactivo".
- **Sin conexión o error del servidor:** Alert "No se pudo guardar. Revisa tu conexión e inténtalo de nuevo." con la opción todavía seleccionable.
- **Sin plantillas:** el menú muestra el mensaje de la sección 4.3 en lugar de la lista.

### F3 Cambiar o quitar un turno (H3)
1. Activa una celda con turno → M1 muestra el detalle: plantilla, horario, horas y, si es hoy o pasado, el estado y la entrada asociada ("Entrada: 07:12 a. m." + "Pendiente"/"Diferido" si aplica).
2. Acciones: "Cambiar plantilla" (muestra la lista de F2 con la actual marcada), "Mover a…", "Copiar a…", "Quitar turno".
3. "Quitar turno" pide confirmación dentro del mismo menú: "¿Quitar Matutino del martes 13/10 de Ana Pérez?" con [Quitar] (danger) y [Cancelar]. Al confirmar, la celda queda "Libre" y se anuncia.
4. [A] en una fecha pasada: la confirmación añade "La asistencia de ese día se volverá a calcular."
- **Error:** igual que F2 (Alert dentro del menú; la celda no cambia).
- **[S] en fecha pasada:** M1 abre en solo lectura (detalle y estado, sin acciones) con la nota "Solo administración o RRHH pueden cambiar días pasados."

### F4 Mover o copiar arrastrando (H10, solo ≥ 1024 px con puntero)
1. Arrastra una ficha. Las celdas válidas muestran el contorno "Mover aquí"; las inválidas (fecha pasada para [S], fila inactiva) "No disponible".
2. Manteniendo la tecla de copia (Ctrl en Windows/Linux, Opción en macOS) el rótulo pasa a "Copiar aquí" y el cursor a copia.
3. Suelta → la ficha aparece en destino en estado "Guardando…" (y, al mover, el origen queda "Libre"). Si el servidor confirma, se anuncia "Matutino movido de Ana Pérez, mar 13/10, a Luis Gómez, jue 15/10".
4. Soltar en una celda con turno no reemplaza: se rechaza con "Luis ya tiene turno ese día".
- **Error:** la grilla vuelve al estado anterior y aparece un Alert de error encima de la grilla con el motivo (por ejemplo, el texto de solape); el foco va a la ficha de origen.
- **Escape** durante el arrastre lo cancela.

### F5 Mover o copiar sin arrastrar (H10: menú, teclado y celular)
- **Por menú (todas las pantallas):** M1 → "Mover a…" o "Copiar a…" abre D1: `Select` "Empleado" (de la sucursal, solo activos) y grupo de radios "Día" (los 7 días de la semana visible, con "Hoy" y los días no permitidos deshabilitados con el motivo en texto). Resumen: "Matutino 07:00 a. m. - 03:00 p. m. → Luis Gómez, jueves 15/10". [Mover turno] / [Copiar turno]. Mismos errores que F2, mostrados dentro de D1.
- **Por teclado en la grilla:** con el foco en una ficha, `M` (mover) o `C` (copiar) activan el modo destino. Anuncio: "Moviendo Matutino de Ana Pérez. Usa las flechas para elegir el destino, Enter para soltar y Escape para cancelar." Las flechas mueven el contorno de destino (el rótulo dice "Mover aquí" o "No disponible"); Enter guarda; Escape cancela y devuelve el foco al origen. Los atajos solo actúan cuando una ficha tiene el foco (2.1.4) y se listan en el pie de la grilla ("Atajos: M mover · C copiar · Enter abrir").

### F6 Copiar semana anterior (H8)
1. [A][S] Pulsa "Copiar semana anterior".
2. D2 confirma: "Se copiarán los turnos del 5 al 11/10 en la semana del 12 al 18/10 de Piantini. Los días que ya tienen turno no se cambian." [Copiar turnos] / [Cancelar].
3. Al terminar se abre D5 con el resumen "12 turnos copiados, 3 omitidos" y la lista de omisiones agrupada por motivo ("ya tenía turno", "empleado inactivo o de otra sucursal", "plantilla archivada", "se cruzaría con otro turno", "día pasado") con empleado y día.
- **Deshabilitado** con el motivo visible debajo del botón (no en tooltip): "No se puede copiar sobre una semana que ya pasó" o "La semana anterior no tiene turnos".
- **Error:** D2 muestra Alert de error y no cierra; no se aplica nada parcialmente (ver pregunta abierta 5 si el arquitecto no puede garantizarlo).

### F7 Aplicar plantilla a varios (H9)
1. [A][S] Pulsa "Aplicar plantilla".
2. D3: `Select` "Plantilla" (muestra horario y días sugeridos: "Lun a vie"), lista de casillas "Empleados" con "Seleccionar todos (N)", y el texto fijo "Semana del 12 al 18/10 · se asigna en los días sugeridos".
3. [Aplicar a N empleados] (deshabilitado hasta elegir plantilla y al menos un empleado; el motivo se lee junto al botón).
4. D5 con el resumen y las omisiones.
- **Error:** errores de campo en D3 (`Field`); error general como Alert en D3.

### F8 Gestionar plantillas (H1, solo [A])
1. Desde Turnos → "Plantillas", llega a `/admin/turnos/plantillas` (con "← Volver a Turnos").
2. Ve la lista de plantillas activas (opción "Mostrar archivadas") y la tarjeta "Nueva plantilla".
3. Crear: Nombre, Inicio, Fin, Descanso (min), Días sugeridos. Debajo, una vista previa en vivo: "7 h programadas" o "7.5 h programadas · termina al día siguiente (+1 día)".
4. Guardar → la plantilla aparece en la lista y se anuncia "Plantilla Matutino creada".
5. Editar (con turnos asignados): aviso fijo en el formulario: "Los cambios aplican a los turnos de hoy en adelante. Los turnos pasados conservan su horario."
6. Archivar: confirmación "¿Archivar Vespertino? Los turnos ya asignados se mantienen; la plantilla no aparecerá al asignar turnos nuevos." Una archivada se puede reactivar (ver pregunta abierta 9).
- **Error:** errores junto a cada campo con los textos de la spec; tras un envío fallido, el resumen de errores enfocable arriba del formulario (enlaces a cada campo). Nombre duplicado: "Ya existe una plantilla con ese nombre" en el campo Nombre.

### F9 Configurar tolerancia (H5, solo [A])
1. Pulsa el botón "Tolerancia: 10 min" de la barra de Turnos.
2. D4 "Ajustes de turnos": campo "Tolerancia de tardanza (minutos)", `inputmode="numeric"`, ayuda "Entero entre 0 y 60. Una entrada hasta 10 min después del inicio cuenta como puntual." (la ayuda cambia con el valor).
3. Guardar → se cierra, el botón muestra el nuevo valor y se anuncia "Tolerancia guardada: 5 min. Se aplica desde ahora."
- **Error:** "Escribe un número entero entre 0 y 60" junto al campo.

### F10 El empleado ve sus turnos (H12)
1. [E] Abre `/marcar`. Bajo el saludo ve "Tu turno de hoy: 07:00 a. m. - 03:00 p. m." (Matutino) o "Hoy no tienes turno".
2. Turno nocturno en curso: "Tu turno: 10:00 p. m. - 06:00 a. m. · termina hoy 06:00 a. m."
3. Despliega "Ver mis turnos" (debajo de los botones de marcaje) y ve "Esta semana" y "Próxima semana", un renglón por día.
- **Error:** si no se pueden cargar los turnos, el bloque dice "No pudimos cargar tus turnos." y los botones de marcaje siguen funcionando (el marcaje nunca depende de los turnos).

### F11 Dashboard y Marcajes (H13)
1. [A][S] En el Dashboard ve "Tardanzas hoy" y "Ausencias hoy" junto a "Presentes ahora". Cada KPI enlaza a Turnos en la semana actual.
2. Sin turnos hoy: los dos KPIs muestran "Sin turnos programados hoy" en vez de 0.
3. En Asistencia, cada entrada muestra "Puntual", "Tardanza N min" o "Sin turno".
- **Error:** si el cálculo de turnos falla, los dos KPIs muestran "No disponible" y el resto del Dashboard carga igual.

---

## 3. Pantallas y componentes

### P1 Turnos: calendario (`/admin/turnos`)

**Estructura de escritorio (≥ 1024 px)**, de arriba abajo, dentro del shell existente (sidebar + topbar con "Empresa › Turnos"):

1. **`PageHeader`** título "Turnos", descripción "Semana del 12 al 18 de octubre de 2026 · Piantini". Acciones (de izquierda a derecha, todas `Button` md):
   - "Tolerancia: 10 min" (`ghost`, ícono `Settings2`) – solo [A].
   - "Plantillas" (`secondary`, ícono `LayoutList`) – solo [A].
   - "Copiar semana anterior" (`secondary`, ícono `CopyPlus`).
   - "Aplicar plantilla" (`primary`, ícono `CalendarPlus`). Es la acción principal (ocupa el lugar de "Publicar turnos" de Stitch).
2. **Barra de filtros** (`Card` compacta, una fila):
   - Sucursal: `Select` con ícono `Store`, etiqueta visible "Sucursal" (puede ser `sr-only` en escritorio si el ícono + valor bastan; recomiendo visible). [S]: en su lugar texto fijo "Sucursal: Piantini" sin control.
   - Navegación de semana: botón ícono `ChevronLeft` (`aria-label="Semana anterior"`), rango "12 – 18 oct 2026" (`tabular-nums`, con `CalendarDays`), botón `ChevronRight` (`aria-label="Semana siguiente"`), botón "Hoy" (`secondary`; deshabilitado si ya se ve la semana actual).
   - A la derecha, solo texto: leyenda corta "Límite semanal: 44 h (provisional)". Sin el sello "Ley 16-92".
3. **Aviso contextual** (opcional, `Alert`): sin plantillas (sección 4.3) o error de la última acción de arrastre.
4. **Grilla semanal** (`Card` sin relleno, con desplazamiento horizontal propio si no cabe):
   - Encabezado de columnas: "Empleado" (fija) + 7 días "LUN 12/10" … "DOM 18/10". Hoy: borde superior `--brand`, texto `text-brand` y píldora "Hoy".
   - Filas: columna fija con avatar de iniciales (32 px, `bg-brand-soft text-brand`), nombre "Ana Pérez" (`font-semibold`, trunca con `title`), horas de la semana o aviso de 44 h; "Inactivo" (Badge `neutral`) si está dado de baja (solo semanas pasadas).
   - Celdas: ficha de turno, "Libre" o "Libre · marcó 09:02 a. m.". Si el día anterior tiene un turno nocturno del mismo empleado, la celda añade una línea `text-xs text-muted`: "Hasta 06:00 a. m.: turno del lunes" (previene el solape antes de que ocurra).
   - Pie: "Total por día" + "4 pers. · 32 h" por columna.
5. **Leyenda y atajos** (debajo de la grilla, `text-sm text-muted`): ícono luna = "Cruza la medianoche (+1 día)"; triángulo = "Sobre 44 h"; los 5 estados con su badge real; "Atajos: Enter abrir · M mover · C copiar · Escape cancelar".

**Ficha de turno** (ver override de pantalla para medidas):
```
MATUTINO                    ← text-xs bold uppercase text-brand
07:00 a. m. -               ← text-sm semibold tabular-nums
03:00 p. m.
7 h                         ← text-xs text-muted
[✓ Puntual]                 ← estado (solo hoy y pasado)
[⏱ Pendiente]               ← solo si la entrada está pendiente o diferida
```
Nocturna: `☾ CIERRE` y fin "06:00 a. m. +1 día". Plantilla archivada: igual, sin marca visual (el detalle en M1 dice "Plantilla archivada").

**Estado de asistencia** (mismo texto, tono e ícono en calendario, menú, Dashboard y Asistencia; una sola función de presentación junto a `status-presentation.ts`, la define el arquitecto):

| Estado | Tono | Ícono lucide | Texto |
|---|---|---|---|
| Programado | neutral | `Clock` | "Programado" |
| Puntual | success | `CheckCircle2` | "Puntual" |
| Tardanza | warning | `AlarmClock` | "Tardanza 11 min" |
| Sin entrada | error | `UserX` | "Sin entrada" |
| Ausente | error | `XCircle` | "Ausente" |
| Marca: pendiente | warning | `Clock` | "Pendiente" |
| Marca: diferido | info | `CloudOff` | "Diferido" |
| Sin turno (Asistencia) | neutral | `CircleSlash` | "Sin turno" |

Los turnos futuros no muestran estado. Nombre accesible completo de una celda: "Ana Pérez, martes 13/10: Matutino, 7:00 a. m. a 3:00 p. m., 7 horas. Tardanza 11 minutos, entrada pendiente de aprobación."

**Menú de celda M1** (popover anclado de 320 px en escritorio; hoja inferior en móvil):
- Encabezado: "Ana Pérez · martes 13/10" + botón cerrar (`X`, `aria-label="Cerrar"`, 44 px).
- Celda libre: `role="listbox"` o lista de botones (decide el arquitecto) con las plantillas activas, cada opción ≥ 44 px: "Matutino · 07:00 a. m. - 03:00 p. m. · 7 h · Quedaría en 42 h". Las nocturnas con luna y "+1 día".
- Celda con turno: detalle (ficha ampliada + "Entrada: 07:12 a. m." si hay entrada asociada) y acciones "Cambiar plantilla", "Mover a…", "Copiar a…", "Quitar turno" (`danger`, último y separado).
- Zona de error: `Alert` dentro del menú, arriba de las acciones.

**Diálogos** (todos `<dialog>` modal como la hoja "Más"; en móvil se muestran como hoja inferior a ancho completo):
- **D1 Mover/Copiar a…**: `Select` Empleado + radios Día + resumen + [Mover turno]/[Copiar turno] + [Cancelar].
- **D2 Copiar semana anterior**: texto de confirmación + [Copiar turnos]/[Cancelar].
- **D3 Aplicar plantilla**: `Select` Plantilla + `fieldset` de casillas Empleados (con "Seleccionar todos", lista con su propio scroll, máx. 50 % del alto) + texto de semana y días + [Aplicar a N empleados]/[Cancelar].
- **D4 Ajustes de turnos**: `Field` Tolerancia + [Guardar]/[Cancelar].
- **D5 Resumen de acción masiva**: título "12 turnos copiados, 3 omitidos" (`role="status"` al abrir), lista agrupada por motivo y [Entendido]. La grilla ya está actualizada detrás.

**Componentes existentes que se reutilizan:** `PageHeader`, `Card`, `Button` (todas las variantes y `loading`), `Badge` (en Dashboard/Asistencia; en celda la versión compacta del override), `Alert`, `EmptyState`, `Field`/`Input`/`Select`, `Spinner`, `KpiCard`, `DataTable`/`DataList` (lista de plantillas), patrón `<dialog>` de `bottom-nav.tsx`, `ThemeToggle` sin cambios, `formatTime` (ver pregunta 1).

**Estructura móvil (< 1024 px)**:
1. `PageHeader` "Turnos"; acciones: "Aplicar plantilla" (primary, ancho completo si no cabe) y un botón "Más acciones" (`MoreHorizontal` + texto) que abre una hoja con "Copiar semana anterior", "Plantillas" [A] y "Tolerancia: 10 min" [A].
2. Sucursal (`Select` a ancho completo, 44 px) o texto fijo para [S].
3. Navegación de semana: ◀ "12 – 18 oct" ▶ y "Hoy", todo en una fila de 44 px.
4. **Selector de día**: `role="tablist"` de 7 pestañas iguales (~46 px de ancho a 360 px, 56 px de alto): abreviatura "LUN" + número "12". Pestaña activa `bg-brand text-brand-contrast`; hoy con un punto y `aria-label` "lunes 12/10, hoy". Por defecto: hoy si está en la semana; si no, el lunes.
5. Encabezado del día: "Martes 13/10 · Hoy" (h2) + "5 personas · 40 h programadas".
6. **Lista de empleados** (un `li` por empleado, toda la fila es un botón de ≥ 64 px que abre M1 como hoja): avatar + nombre + "Semana: 40 h" (o el aviso de 44 h) a la izquierda; a la derecha la ficha compacta (plantilla + horario en dos renglones + estado) o "Libre" con `Plus`. Línea "Hasta 06:00 a. m.: turno del lunes" si aplica.
7. Las mismas acciones que escritorio vía M1 y D1 (sin arrastre).

### P2 Plantillas de turno (`/admin/turnos/plantillas`, solo [A])

- `PageHeader` "Plantillas de turno", descripción "Horarios reutilizables para toda la empresa.", acción "← Volver a Turnos" (`ghost`).
- `Card` "Nueva plantilla" (mismo patrón que Sucursales/Empleados): Nombre (`Input`), Inicio y Fin (`Input type="time"`, en una fila desde `sm`), Descanso en minutos (`Input inputmode="numeric"`), `fieldset` "Días sugeridos" con leyenda y 7 casillas tipo botón conmutable (`L M X J V S D`, 44 × 44 px, nombre accesible completo "lunes"…, estado `aria-pressed` o `checkbox` real), vista previa en vivo (`role="status"`), [Guardar plantilla] (`loading`).
- Lista (`DataTable`/`DataList`): Nombre · Horario (con luna y "+1 día") · Descanso · Horas programadas · Días sugeridos ("Lun a sáb") · Estado (Badge `success` "Activa" / `neutral` "Archivada") · Acciones ("Editar", "Archivar"/"Reactivar", botones ≥ 32 px en escritorio, 44 px en móvil). Casilla "Mostrar archivadas".
- Editar: el formulario de la tarjeta pasa a "Editar Matutino" con [Guardar cambios] y [Cancelar], más el aviso de cambios de hoy en adelante si tiene turnos.

### P3 Bloque "Tu turno" en `/marcar` (H12)

Siguiendo el bloque "Turno asignado" de Stitch (`checkin_marcar_empleado`), sin "Ubicación", sin "Validaciones de hoy" ni nómina:
- Bajo el encabezado (antes de `StatusCard`), una `Card` compacta de una fila: ícono `CalendarClock` en `bg-brand-soft`, etiqueta `text-xs uppercase text-muted` "Tu turno de hoy" y valor `font-semibold tabular-nums` "07:00 a. m. - 03:00 p. m." + `text-sm text-muted` "Matutino · 7 h". Sin turno: "Hoy no tienes turno" en `text-muted`. Nocturno en curso: etiqueta "Tu turno" y valor "10:00 p. m. - 06:00 a. m." + "termina hoy 06:00 a. m.".
- Debajo de los botones de marcaje y antes de "Últimos marcajes": `<details>` "Ver mis turnos" (resumen ≥ 44 px) con dos listas, "Esta semana (12 – 18/10)" y "Próxima semana (19 – 25/10)", un renglón por día: "Lun 12/10 · Matutino · 07:00 a. m. - 03:00 p. m." o "Lun 12/10 · Libre"; hoy en `font-semibold` con "(hoy)".
- No se muestra la tardanza al empleado (no está en la spec).
- Se mantiene la regla de ADR 001: a 360 × 640 los botones de marcaje siguen visibles sin desplazarse. Por eso la tarjeta es de una sola fila y la lista semanal va plegada.

### P4 Dashboard (H13)

Bloques de KPI de Stitch `checkin_dashboard_desktop` ("Tardanzas hoy" y "Ausencias"), con `KpiCard`:
- Orden: Presentes ahora · **Tardanzas hoy** (`warning`, `AlarmClock`) · **Ausencias hoy** (`error`, `UserX`) · Por aprobar · En descanso · Sin marcar hoy · Diferidos hoy.
- Valor: número (`tabular-nums`). Hint: "Tolerancia: 10 min" en Tardanzas y "de 18 turnos de hoy" en Ausencias. Sin turnos hoy: valor sustituido por el texto "Sin turnos programados hoy" (`text-base font-semibold text-muted`) y sin hint.
- `href` de ambos: `/admin/turnos` en la semana actual.
- Rejilla: 2 columnas en móvil (Presentes ocupa 2), 3 desde `sm`, 4 desde `xl` (quedan 4 + 3). No se añaden "Horas extra semana" ni "Nómina proyectada" de Stitch (fuera de alcance).

### P5 Asistencia (H13)

- Nueva columna "Turno" en la tabla y en la tarjeta móvil (`DataTable` ya lo resuelve): Badge "Puntual" / "Tardanza N min" / "Sin turno" en las filas de tipo Entrada; "—" (con `aria-label="No aplica"`) en Salida y descansos.

### Menú del panel

- "Turnos" pierde el badge "Pronto" y se muestra a [A] y [S].
- Barra inferior móvil: ver pregunta abierta 2.

---

## 4. Estados

### 4.1 P1 Calendario

| Estado | Escritorio | Móvil |
|---|---|---|
| **Cargando (primera carga)** | Encabezado y barra de filtros reales; grilla esqueleto con la misma estructura (encabezado de 7 días, 6 filas de 88 px con bloques `bg-surface-muted`) y `aria-busy="true"` + `Spinner` "Cargando turnos…". Sin saltos de layout al llegar los datos. | Selector de día real; 5 tarjetas esqueleto. |
| **Cargando (cambio de semana/sucursal)** | Se mantiene la grilla anterior con `aria-busy`; en la barra, `Spinner` pequeño + "Cargando semana…" (`role="status"`). Los botones de navegación siguen activos. | Igual. |
| **Guardando una celda** | Ficha con `Loader2` pequeño y texto "Guardando…" (`sr-only` + visible si cabe); el resto de la grilla sigue usable. | Igual dentro de la hoja M1 (`Button loading`). |
| **Vacío: empresa sin sucursales** | `EmptyState` `Building2` "Aún no hay sucursales" / "Crea una sucursal para programar turnos." [A]: "Ir a Sucursales". Si hay empleados sin sucursal, [A] ve el selector con solo "Sin sucursal" en lugar de este vacío. | Igual. |
| **Vacío: sucursal sin empleados activos** | `EmptyState` `Users` "Piantini no tiene empleados activos". [A]: "Ir a Empleados". [S]: "Pide a un administrador que agregue empleados a tu sucursal." | Igual. |
| **Vacío: sin plantillas** | La grilla se muestra (todas las celdas "Libre") con un `Alert` `info` encima: "Aún no hay plantillas de turno. Crea la primera para empezar a asignar." [A]: botón "Crear plantilla". [S]: "Pide a administración o RRHH que creen las plantillas." "Aplicar plantilla" deshabilitado con ese motivo. M1 muestra el mismo mensaje. | Igual. |
| **Vacío: supervisor sin sucursal** | `EmptyState` `Store` con el texto exacto "No tienes sucursal asignada; pide a un administrador que te asigne una". Sin barra de filtros. | Igual. |
| **Semana sin turnos** (no es error) | Grilla con todo "Libre" y, sobre ella, texto `text-muted`: "Esta semana aún no tiene turnos. Copia la semana anterior o aplica una plantilla." | Igual en la cabecera del día. |
| **Error de carga** | `Alert` error "No pudimos cargar los turnos. Revisa tu conexión e inténtalo de nuevo." + [Reintentar]. Barra de filtros activa. | Igual. |
| **Error de acción** | Dentro de M1/D1-D4 (`Alert`) o, tras un arrastre, `Alert` sobre la grilla con el motivo exacto y la celda restaurada. | Dentro de la hoja. |
| **Éxito** | La celda cambia + anuncio en un único `role="status"` de la página. Acciones masivas: D5. | Igual. |
| **Deshabilitado / solo lectura** | [S] en días pasados: celdas sin `Plus`, M1 en solo lectura con la nota. Filas inactivas: sin acciones. "Copiar semana anterior" y "Aplicar plantilla" deshabilitados con el motivo visible. "Hoy" deshabilitado en la semana actual. | Igual. |
| **Turno que cruza medianoche** | Luna + "+1 día" en la ficha; línea "Hasta 06:00 a. m.: turno del lunes" en la celda siguiente; su estado "Sin entrada" puede verse en la columna de ayer después de medianoche (correcto según la spec). | Igual en la tarjeta del día. |
| **Solape rechazado** | Alert con el texto exacto + "Ver turno del lunes". | Igual en la hoja. |
| **Aviso de 44 h** | Badge `warning` + `AlertTriangle` "46 h · 2 h sobre el límite" en la columna fija; anuncio al cruzarlo; la opción de M1 muestra "Quedaría en 46 h (sobre 44 h)". No bloquea. | "Semana: 46 h · 2 h sobre el límite" en la tarjeta del empleado. |

### 4.2 P2 Plantillas

| Estado | Diseño |
|---|---|
| Cargando | `Spinner` "Cargando plantillas…" en el lugar de la lista; el formulario se muestra. |
| Vacío | `EmptyState` `CalendarClock` "Aún no hay plantillas" / "Crea la primera con el formulario." (el formulario está al lado). Con "Mostrar archivadas" y ninguna: "No hay plantillas archivadas." |
| Error de carga | `Alert` error + [Reintentar]. |
| Error de formulario | Error junto a cada campo + resumen enfocable tras el envío. |
| Éxito | `Alert` success "Plantilla Matutino creada" / "guardada" / "archivada" (`role="status"`), formulario limpio. |
| Deshabilitado | [Guardar plantilla] con `loading` durante el envío; acciones de una fila deshabilitadas mientras se archiva. |

### 4.3 P3 `/marcar`

| Estado | Diseño |
|---|---|
| Cargando | Lo cubre el `Suspense` existente; la tarjeta de turno reserva su alto (sin salto). |
| Vacío | "Hoy no tienes turno". En la lista semanal, días "Libre"; si las dos semanas están vacías: "No tienes turnos programados en estas dos semanas." |
| Error | "No pudimos cargar tus turnos." (`text-muted`); el marcaje sigue disponible. |
| Éxito | n/a (solo lectura). |
| Deshabilitado | n/a. |

### 4.4 P4/P5 Dashboard y Asistencia

| Estado | Diseño |
|---|---|
| Cargando | El `Suspense` del Dashboard ya existente. |
| Vacío | "Sin turnos programados hoy" en lugar de 0. En Asistencia: "Sin turno". |
| Error | KPIs "No disponible" (el resto carga). Asistencia: columna "Turno" con "—". |
| [S] | Filtrado a su sucursal; sin sucursal → el vacío existente del Dashboard. |

### 4.5 Visibilidad por rol (H7, solo presentación; la barrera está en el servidor)

| Elemento | [A] ADMIN/HR/SUPER_ADMIN | [S] SUPERVISOR | [E] |
|---|---|---|---|
| Ítem "Turnos" en el menú | Sí | Sí | No |
| Selector de sucursal / "Sin sucursal" | Sí / Sí | No (texto fijo) / No | — |
| Botones "Plantillas" y "Tolerancia" | Sí | No | — |
| "Copiar semana anterior", "Aplicar plantilla" | Sí | Sí (su sucursal) | — |
| Editar celdas de hoy y futuro | Sí | Sí | — |
| Editar celdas pasadas | Sí (con aviso de recálculo) | Solo lectura | — |
| `/admin/turnos/plantillas` | Sí | Redirige | — |
| Bloque "Tu turno" en `/marcar` | — | — | Sí |

---

## 5. Design system aplicado

- Master: `design-system/checkin/MASTER.md` (documenta el sistema existente).
- Override: `design-system/checkin/pages/turnos.md` (medidas de la grilla, ficha, celda libre, estado compacto, destino de arrastre y pares de contraste nuevos).

Tokens usados (sin tokens nuevos):

| Uso | Token / clase |
|---|---|
| Fondo de página / tarjetas | `bg-bg` / `bg-surface` + `shadow-card` |
| Ficha de turno | `bg-brand-soft`, nombre `text-brand`, horario `text-fg`, horas `text-muted` |
| Celda libre | `border-dashed border-input`, `text-muted` |
| Columna de hoy | Encabezado `border-t-2 border-brand text-brand` + píldora `bg-brand text-brand-contrast`; celdas `bg-surface-muted` |
| Encabezado y pie de la grilla | `bg-surface-muted text-muted` / `text-fg font-semibold` |
| Estados | tonos `success`, `warning`, `error`, `info`, `neutral` (`tones.ts`) |
| Destino de arrastre | `outline-dashed outline-2 outline-brand`; inválido `outline-input` |
| Foco | `:focus-visible` global (2 px `--ring`, offset 2 px) |
| Tipografía | Hanken Grotesk; h1 `text-2xl font-extrabold`; encabezado de día `text-xs font-semibold uppercase`; horario `text-sm font-semibold tabular-nums`; plantilla `text-xs font-bold uppercase tracking-wide` |
| Radios | Ficha y celda `rounded-md` (10 px); tarjetas y hojas `rounded-lg` (16 px); badge compacto `rounded-sm` (6 px) |
| Espaciado (densidad 8) | Celda `p-1.5`, ficha `p-2 gap-0.5`, filas ≥ 88 px, barra `gap-3`, bloques `space-y-6` |
| Íconos (lucide) | `CalendarClock`, `CalendarDays`, `CalendarPlus`, `ChevronLeft/Right`, `Store`, `Moon`, `Plus`, `CopyPlus`, `LayoutList`, `Settings2`, `MoreHorizontal`, `AlertTriangle`, `AlarmClock`, `UserX`, `XCircle`, `CheckCircle2`, `Clock`, `CloudOff`, `CircleSlash`, `Loader2`, `X`, `Building2`, `Users` |

Diferencias deliberadas con Stitch: el turno nocturno no usa el bloque oscuro invertido (no hay token; luna + texto bastan, ver pregunta 3); las plantillas no tienen color propio (pregunta 4); sin panel derecho; acción principal "Aplicar plantilla" en lugar de "Publicar turnos".

---

## 6. Accesibilidad

- **Contraste ≥ 4.5:1** en ambos temas: todos los pares salen de tokens ya verificados; los 4 pares nuevos están en el override y deben añadirse a `contrast.test.ts`. El contorno de destino y los bordes de celda libre usan `--brand`/`--input` (≥ 3:1).
- **No solo color**: "Hoy" con texto; estados con texto + ícono; nocturno con "+1 día" en texto; aviso de 44 h con texto "2 h sobre el límite"; destino de arrastre con rótulo.
- **Grilla de escritorio**: tabla semántica con `<caption class="sr-only">` "Turnos de Piantini, semana del 12 al 18 de octubre", `th scope="col"` para días (con la fecha completa en el nombre accesible) y `th scope="row"` para el empleado. Patrón ARIA grid con un solo punto de tabulación y foco itinerante: flechas entre celdas, Inicio/Fin al principio/fin de la fila, Ctrl+Inicio/Fin al principio/fin de la grilla, Enter/Espacio abren M1, `M`/`C` inician mover/copiar, Escape cancela. Orden de tabulación de la página: acciones del encabezado → filtros → grilla → leyenda.
- **Arrastrar (2.5.7)**: alternativa con un solo puntero (M1 → D1) y con teclado (modo destino). En móvil no hay arrastre.
- **Foco visible y no tapado (2.4.11)**: el contenedor de la grilla usa `scroll-padding` para la columna fija y el encabezado fijo; la página reserva el alto de la topbar y la barra inferior. Al cerrar M1/D1-D5 el foco vuelve a la celda o al botón que los abrió; tras un error de concurrencia, a la celda actualizada; tras un arrastre fallido, a la ficha de origen.
- **Diálogos**: `<dialog>` modal con título (`aria-labelledby`), foco inicial en el primer control, Escape cierra, foco atrapado de forma nativa.
- **Anuncios**: un único `role="status"` (`aria-atomic`) para la página con frases completas; errores en `Alert` (`role="alert"`). Nunca números sueltos.
- **Etiquetas**: todo control con etiqueta visible; botones de solo ícono (flechas de semana, cerrar) con `aria-label`; casillas de días con nombre completo.
- **Objetivos táctiles**: ≥ 44 × 44 px en móvil (pestañas de día 46 × 56, filas ≥ 64, opciones de M1 ≥ 44, botones `min-h-11`). En escritorio la celda completa es el objetivo (≥ 112 × 88 px); controles secundarios ≥ 32 px.
- **Movimiento**: sin animación de fichas; reduced-motion global.
- **Verificación**: axe sin fallos críticos ni serios a 360 y 1280 px, claro y oscuro (automático y manual), más zoom al 200 %.

---

## 7. Responsive

| Ancho | Comportamiento |
|---|---|
| 360 – 639 px | Vista por día. Acciones del encabezado: "Aplicar plantilla" + "Más acciones" (hoja). Filtros apilados a ancho completo. Pestañas de día de 7 columnas iguales. Diálogos como hoja inferior a ancho completo (`max-h-[85dvh]`, safe-area). Sin scroll horizontal de página. |
| 640 – 1023 px | Vista por día. Filtros en una fila (sucursal + semana). Lista de empleados en 2 columnas desde 768 px. Diálogos centrados de 480 px. |
| 1024 – ~1180 px | Grilla semanal; la tarjeta de la grilla se desplaza en horizontal (la página no) con la columna de empleado fija. |
| ≥ 1280 px | Grilla completa sin desplazamiento (184 px + 7 × ~113 px en 976 px útiles). Horarios en dos renglones. |
| P2 Plantillas | `DataTable` desde 640 px, `DataList` por debajo; formulario en una columna en móvil, Inicio/Fin en fila desde `sm`. |
| P3 `/marcar` | `max-w-sm`; tarjeta de una fila; lista plegada. |
| P4 Dashboard | 2 / 3 / 4 columnas de KPI. |

La semana, la sucursal y, en móvil, el día elegido quedan en la URL (enlace compartible y recarga).

---

## 8. Necesidades de datos para el arquitecto

Sin endpoints; solo qué necesita cada pantalla. Todo filtrado por la empresa y, para [S], por su sucursal.

**P1 Calendario**
- Sesión: rol, sucursal del supervisor (o ausencia), permiso para fechas pasadas.
- Lista de sucursales de la empresa (id, nombre, orden alfabético) y si existen empleados activos sin sucursal.
- Semana visible (lunes) y "hoy" en America/Santo_Domingo; ahora del servidor para el estado.
- Empleados de la sucursal: id, nombre, apellido (orden), iniciales, activo/inactivo (inactivos solo en semanas pasadas donde tuvieron turno).
- Turnos de la semana: empleado, fecha, plantilla (id, nombre, archivada), inicio, fin, descanso, horas programadas, cruza medianoche, fecha/hora de fin real. Más el turno del domingo anterior por si cruza al lunes visible (para la línea "Hasta 06:00 a. m.").
- Estado de asistencia de cada turno de hoy y pasado: estado, minutos de tardanza, hora de la entrada asociada, si está pendiente o diferida.
- Marcajes de entrada en días "Libre": hora del primer marcaje ("Libre · marcó 09:02 a. m.").
- Totales: horas programadas por empleado en la semana; por día, personas con turno y horas.
- Límite semanal (44 h) y tolerancia vigente.
- Plantillas activas (para M1, D3): id, nombre, horario, horas, días sugeridos.
- Si la semana anterior tiene turnos (para habilitar "Copiar semana anterior").
- Respuesta de cada acción: resultado, mensaje de error tipado (solape con día y hora de fin, ya tiene turno, inactivo, fecha pasada, sin permiso) y, en masivas, conteo de creados/omitidos con motivo, empleado y día.

**P2 Plantillas**: lista con nombre, inicio, fin, descanso, días sugeridos, horas, cruza medianoche, activa/archivada, si tiene turnos asignados (para el aviso de edición); errores por campo.

**D4 Tolerancia**: valor actual y rango permitido.

**P3 `/marcar`**: turno de hoy del empleado (o el nocturno de ayer en curso, con hora de fin), y sus turnos de esta semana y la siguiente (fecha, plantilla, inicio, fin, +1 día). Solo los suyos.

**P4 Dashboard**: tardanzas de hoy, ausencias de hoy, número de turnos de hoy (para "de N turnos" y "Sin turnos programados hoy"), tolerancia.

**P5 Asistencia**: por cada marcaje de entrada, estado respecto al turno (Puntual / Tardanza N min / Sin turno).

---

## 9. Trazabilidad (ui-ux-pro-max)

Script: `/root/.claude/plugins/synced/.../ui-ux-pro-max/.claude/skills/ui-ux-pro-max/scripts/search.py`, intérprete `python3`.

| # | Comando | Resultado | Decisión |
|---|---|---|---|
| 1 | `"workforce scheduling SaaS attendance dashboard" --design-system --density 8 -p "CheckIn"` | Patrón Hero+Features+CTA, Glassmorphism, azul #2563EB, Plus Jakarta Sans | **Descartado**: patrón de landing y estilo/paleta ajenos al sistema existente. Reintento. |
| 2 | `"B2B admin panel employee scheduling" --design-system --density 8 --variance 3 --motion 2 -p "CheckIn"` | Minimalism & Swiss Style; paleta IoT oscura; Fira Code/Sans; GSAP scroll reveal | **Se toma** el estilo (coincide con "Modern Corporate Utility" de Stitch) y los diales. **Se descartan** paleta, tipografía, patrón de landing y GSAP (existe sistema propio). |
| 3 | Igual que 2 + `--persist --page "turnos" --output-dir /home/claude/checkin` | Creó `MASTER.md` y `pages/turnos.md` | Ambos **reescritos** para documentar los tokens y componentes reales (sin `--force`). |
| 4 | `"dragging movements alternative" --domain ux` | WCAG 2.2 2.5.7: alternativa de un solo puntero y teclado | **Aplicado**: M1 → D1 "Mover a…/Copiar a…" + modo destino por teclado. |
| 5 | `"keyboard grid navigation" --domain ux` | Navegación completa por teclado, orden lógico; skip links | **Aplicado**: grid con foco itinerante y orden de tabulación definido. |
| 6 | `"focus not obscured" --domain ux` | 2.4.11 AA: `scroll-padding` con elementos fijos | **Aplicado**: `scroll-padding` por columna y encabezado fijos. |
| 7 | `"horizontal scroll mobile" --domain ux` | Evitar scroll horizontal | **Aplicado**: vista por día < 1024 px; scroll solo dentro de la tarjeta entre 1024 y ~1180 px. |
| 8 | `"touch target size" --domain ux` | Web AA 24 px; 44 pt iOS | **Aplicado**: 44 px en móvil (requisito de la spec, más estricto), ≥ 32 px en escritorio. |
| 9 | `"status color not only" --domain ux` | No transmitir solo con color | **Aplicado**: estados con texto + ícono, "Hoy", "+1 día", "2 h sobre el límite". |
| 10 | `"live region status message" --domain ux` | Un `role="status"` atómico con frase completa | **Aplicado**: un único anunciador por página. |
| 11 | `"confirmation destructive action" --domain ux` | Confirmar antes de eliminar | **Aplicado**: "Quitar turno", "Archivar", acciones masivas. |
| 12 | `"inline validation error" --domain ux` | Resumen de errores enfocable + errores en línea | **Aplicado** en P2 y D3/D4. |
| 13 | `"loading skeleton feedback" --domain ux` | Esqueleto estable con `aria-busy` | **Aplicado**: esqueleto de grilla; en cambios de semana se conserva la anterior. |
| 14 | `"empty state action" --domain ux` | Mensaje útil + acción | **Aplicado**: 5 vacíos con causa y enlace según rol. |
| 15 | `"modal focus trap" --domain ux` | Foco visible en controles del modal | **Aplicado** con `<dialog>` nativo existente. |
| 16 | `"data table sticky header" --domain ux` | Tablas anchas: scroll en contenedor o tarjetas | **Aplicado**: contenedor con scroll propio + vista por día. |
| 17 | `"dark mode semantic status contrast" --domain color` | Paleta IoT oscura | **Descartado** (ajeno); se usan los tokens oscuros ya verificados. |
| 18 | `"icon button accessible label" --domain icons` | `aria-hidden` en decorativos, nombre accesible en botones de ícono; librería Phosphor | **Se toma** la regla; **se descarta** Phosphor (ADR 001 fija lucide). |
| 19 | `"calendar moon warning copy" --domain icons` | calendar, warning, copy (Phosphor) | Semántica tomada; equivalentes lucide: `CalendarClock`, `AlertTriangle`, `CopyPlus`, `Moon`. |
| 20 | `"tabular numbers data" --domain typography` | Fira Code + Fira Sans | **Descartado**; se mantiene Hanken Grotesk con `tabular-nums`. |
| 21 | `"dialog drag drop keyboard" --stack nextjs` | 0 resultados | Reintento en 22. |
| 22 | `"drag and drop" --stack html-tailwind` | 0 resultados | **Fallback sin coincidencia**: el arrastre sigue las reglas de 4/5 y la técnica la decide el arquitecto. |
| 23 | `"searchParams url state" --stack nextjs` | `loading.tsx` por ruta; route groups | **Aplicado**: estado de carga por ruta coherente con el esqueleto (implementación del arquitecto). |
| 24 | `"server actions forms" --stack nextjs` | Server Actions para mutaciones; `updateTag` para leer lo propio | Informativo para el arquitecto (coincide con el patrón actual). |
| 25 | `"optimistic update rollback" --domain ux` | Evitar saltos de contenido: reservar espacio | **Aplicado**: ficha "Guardando…" en su sitio; esqueleto con medidas reales. |
| 26 | `"bottom sheet mobile" --domain ux` | Teclados móviles (`inputmode`) | Coincidencia lateral: se aplica `inputmode="numeric"` en tolerancia y descanso. Para la hoja: **fallback sin coincidencia**, se reutiliza el patrón `<dialog>` existente. |
| 27 | `"reduced motion" --domain ux` | Respetar `prefers-reduced-motion` | Ya global en `globals.css`; sin animaciones nuevas. |
| 28 | `"undo bulk action" --domain ux` | Acciones masivas en vez de una por una | **Aplicado**: D3 con "Seleccionar todos" y D2. |

---

## 10. Preguntas abiertas (★ = recomendación)

1. **Formato de hora.** La spec usa "07:00 a. m. - 03:00 p. m." y Stitch "07:00 a.m."; `formatTime` del código produce "7:00 a.m." y Asistencia sigue en 24 h (ADR 002). ★ Un solo formato en toda la app, el de la spec aprobada ("07:00 a. m."); el arquitecto ajusta el helper compartido. · Mantener "7:00 a.m." y adaptar los textos de la spec.
2. **Turnos en la barra inferior móvil.** Hoy: Dashboard, Asistencia, Empleados, Sucursales + Más. ★ Turnos reemplaza a Sucursales (como Stitch; uso diario frente a uso esporádico); Sucursales pasa a "Más". Para [S] quedan Dashboard, Asistencia, Turnos + Más. · Turnos en "Más".
3. **Turno nocturno con el bloque oscuro de Stitch.** ★ No: luna + "+1 día" sobre la misma ficha, sin tokens nuevos (en tema oscuro un bloque "invertido" se vería claro y confuso). · Sí: el arquitecto añade un par de tokens invertidos y su prueba de contraste.
4. **Color por plantilla** (Stitch tiñe Matutino/Vespertino distinto). ★ No en esta entrega: una sola apariencia; el nombre identifica la plantilla y evita problemas de contraste. · Paleta fija de 6 tonos verificados elegibles en la plantilla.
5. **Acción masiva con error a mitad** (D2/D3). ★ Todo o nada: si falla, no se aplica nada y se muestra el error. · Parcial: se informa lo aplicado y lo pendiente en D5.
6. **Copiar/aplicar en la semana actual con días ya pasados.** La spec solo prohíbe copiar sobre una semana pasada. ★ Se omiten los días anteriores a hoy para todos los roles, con el motivo "día pasado". · Solo para el supervisor (ADMIN/HR también copian días pasados).
7. **Dónde vive la tolerancia.** "Configuración" sigue en "Próximamente". ★ Diálogo "Ajustes de turnos" dentro de Turnos (botón "Tolerancia: 10 min"); se mudará a Configuración cuando exista. · Activar ya una sección mínima en `/admin/configuracion`.
8. **"Sin marcar hoy" frente a "Ausencias hoy"** en el Dashboard: se solapan cuando hay turnos. ★ Mantener los dos en esta entrega (miden cosas distintas: marcaje frente a turno) y revisarlo con uso real. · Ocultar "Sin marcar hoy" cuando la empresa tiene turnos hoy.
9. **Reactivar una plantilla archivada.** La spec solo habla de archivar. ★ Permitir "Reactivar" (mismo permiso, con bitácora); evita duplicar nombres. · Archivar es definitivo.
10. **Mostrar al empleado su tardanza en `/marcar`.** No está en la spec. ★ No en esta entrega. · Sí, con el mismo badge del panel.

---

Diseño UX listo para el arquitecto
