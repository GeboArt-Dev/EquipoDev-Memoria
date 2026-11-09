# Override de pantalla: Turnos (`/admin/turnos`)

> Estas reglas mandan sobre `design-system/checkin/MASTER.md` solo en esta pantalla (y en sus subpantallas `/admin/turnos/plantillas` y `/admin/turnos/feriados`). Para todo lo demás, aplica el Master.
> Detalle de flujos y estados: `docs/ux/turnos.md` y, para la fase 2 (borrador, salida anticipada, feriados y redondeo), `docs/ux/turnos-fase-2.md`. Para asignación de turnos por contrato y horario base: `docs/ux/turnos-recurrencia.md`.

- **Tipo:** vista de datos densa (planificador semanal). Densidad 8.
- **Referencia:** Stitch `checkin_turnos/`, sin los bloques fuera de alcance (áreas/puestos, panel derecho de vacantes/solicitudes/cumplimiento, montos RD$, vista Día/Mes en escritorio, imprimir). Desde la fase 2 sí se usa la idea de "borrador sin publicar" y "Publicar turnos", con los textos de la spec. Del Stitch `checkin_configuraci_n/` solo se toma el control segmentado de redondeo.

## Layout

- **≥ 1024 px:** contenido a ancho completo (sin el `max-w-5xl` del panel; no hay panel lateral derecho). Grilla empleados × 7 días dentro de una `Card` con `overflow-x-auto` **propio**; la página nunca se desplaza en horizontal.
  - Columna "Empleado" fija (`sticky left-0`) de 184 px; 7 columnas de día de 112 px como mínimo. A 1280 px (976 px útiles) cabe sin desplazamiento; entre 1024 y ~1180 px se desplaza la tarjeta, no la página.
  - Fila de encabezado de días fija dentro del contenedor; `scroll-padding-left: 184px` y `scroll-padding-top` igual a la fila de encabezado (altura real, que crece con un feriado de nombre largo) para que el foco no quede tapado.
- **< 1024 px:** vista por día (selector de 7 días + lista de empleados). Nunca grilla.
- **Orden de bloques (fase 2):** `PageHeader` (acciones de configuración, solo ADMIN/HR) → barra de filtros → **barra de semana B1** (borrador + acciones de la semana + avisos) → avisos contextuales → grilla o vista por día → leyenda.

## Componentes propios de la pantalla (los construye frontend; nombres orientativos)

| Pieza | Regla visual |
|---|---|
| Ficha de turno (chip) | `rounded-md bg-brand-soft p-2`, sin sombra. Línea 1: nombre de plantilla `text-xs font-bold uppercase tracking-wide text-brand`. Línea 2: horario `text-sm font-semibold tabular-nums text-fg` en dos renglones (inicio / fin). Línea 3: `text-xs text-muted` "7 h". Estado de asistencia debajo. |
| Turno nocturno | Igual que la ficha + ícono `Moon` (`size-4`, `aria-hidden`) junto al nombre y texto visible "+1 día" tras la hora de fin (`text-xs font-semibold`). **No** se usa el bloque oscuro invertido de Stitch (no existe token). |
| Celda "Libre" | `rounded-md border border-dashed border-input` con "Libre" `text-sm text-muted` y un `Plus` de `size-4` siempre visible si el usuario puede asignar (no solo en hover). Si hubo marcaje sin turno: "Libre · marcó 09:02 a. m.". |
| Estado de asistencia en celda | Badge compacto: `rounded-sm px-1.5 py-0.5 text-xs font-semibold` con tono e ícono, **puede envolver a dos líneas** (no `whitespace-nowrap`), para que "Tardanza 135 min" quepa en 112 px. |
| Columna de hoy | Encabezado con borde superior de 2 px `--brand` y píldora "Hoy" (`bg-brand text-brand-contrast`). Celdas de hoy con fondo `bg-surface-muted`. |
| Horas semanales (columna fija) | Normal: `text-sm tabular-nums text-muted` "40 h". Sobre 44 h: Badge `warning` con `AlertTriangle` "46 h · 2 h sobre el límite" (envuelve en dos líneas). |
| Pie de la grilla | Fila `bg-surface-muted text-sm font-semibold tabular-nums`: "4 pers. · 32 h" por día (nombre accesible "4 personas, 32 horas"). |
| Destino de arrastre / modo mover | Contorno discontinuo de 2 px `--brand` **sobre la celda** + rótulo "Mover aquí" o "Copiar aquí". Destino inválido: contorno `--input` + rótulo "No disponible" y cursor `not-allowed`. |
| Menú de celda (M1) | Escritorio: popover anclado a la celda de 320 px. Móvil: hoja inferior `<dialog>` modal igual a "Más". |

## Fase 2 (borrador, salida anticipada, feriados, redondeo)

| Pieza | Regla visual |
|---|---|
| Barra de semana B1 | `Card p-3`, `flex flex-wrap items-center gap-2`. Izquierda: insignia `warning` + `PencilLine` "Borrador: N cambios sin publicar" (solo si N > 0). Derecha: "Copiar semana anterior" y "Aplicar plantilla" (`secondary`), "Descartar cambios" (`ghost`, `Undo2`), **"Publicar (N)"** (`primary`, `Send`; única acción principal de la pantalla). Motivo de deshabilitado visible debajo del botón. Alerts de resultado y de otras semanas debajo, a ancho completo. Móvil: insignia en su renglón; "Publicar (N)" `flex-1` + "Más acciones". **No** es fija (ya existe la barra inferior). |
| Marca "Sin publicar" en ficha | Insignia compacta `warning` + `PencilLine` "Sin publicar" como **primera línea** de la ficha + `border-2 border-dashed border-warning` en la ficha (no en la celda, para no confundirse con el destino de arrastre). |
| Turno quitado sin publicar | Celda "Libre" con `border-dashed border-warning` (en lugar de `--input`) + insignia "Sin publicar" + "Antes: Matutino 07:00 a. m. - 03:00 p. m." `text-xs text-muted`. |
| Cambio sin publicar en turno con estado (hoy) | Ficha del publicado con su estado + bloque final con `border-t-2 border-dashed border-warning pt-1`: insignia "Sin publicar" + "Vespertino 03:00 p. m. - 11:00 p. m." (`text-xs font-semibold tabular-nums`). |
| "Antes: …" / "Sin publicar: …" en móvil | Bajo el nombre del empleado (columna izquierda, ancho completo), no dentro de la ficha compacta. |
| Salida anticipada | Insignia compacta `warning` + `LogOut` "Salió N min antes", después del estado y de las marcas de la entrada; las marcas de la salida van en la misma línea flexible. Envuelve. |
| Feriado en cabecera (escritorio) | Bajo "VIE 25/12" (y la píldora "Hoy" si aplica): `Flag` `size-3.5` + "Feriado: Navidad" `text-xs font-semibold normal-case text-fg`, envuelve sin truncar. Sin color de fondo propio. |
| Feriado en pestaña (móvil) | Pestaña de 60 px de alto; fila de indicadores bajo el número: punto de hoy y/o `Flag` `size-3.5`. Encabezado del día: `Flag` + "Feriado: Navidad" `text-sm font-semibold text-fg`. |
| Control segmentado (redondeo, año de feriados) | Radios nativos (o enlaces con `aria-current` para el año) dentro de `label` ≥ 44 px, `rounded-md`. Activo `bg-brand text-brand-contrast`; inactivo `bg-surface border border-input text-fg`. 4 opciones en una fila desde 400 px, 2 × 2 por debajo. |
| Lista de feriados (P6) | `Card` con `<ul>`; cada fila ≥ 56 px: "**VIE 25/12/2026** · Navidad" (`tabular-nums` en la fecha) + acciones `ghost` "Editar" (`Pencil`) y "Eliminar" (`Trash2`, texto `text-error`). Por debajo de 640 px las acciones bajan a una segunda fila. |
| Horas trabajadas (M1) | `text-sm text-fg`: "Trabajó 7 h (redondeo 15 min)"; sin dato: "Horas trabajadas: —" + motivo `text-muted`. Nunca en la ficha de la grilla. |

Íconos lucide de la fase 2: `PencilLine`, `Send`, `Undo2`, `LogOut`, `Flag`, `Pencil`, `Trash2`, `Plus`.

## Asignación de turnos por contrato y horario base (D3, M1 y Empleados)

| Pieza | Regla visual |
|---|---|
| Diálogo D3 ("Aplicar plantilla") | Hoja modal inferior `<dialog>` en móvil (< 640 px, `max-h-[85dvh] pb-[env(safe-area-inset-bottom)]`) / modal centrado de 540 px en escritorio. Selector de plantilla con `data-autofocus`, lista de empleados táctil con casillas individuales (`min-h-11`) y "Seleccionar todos". |
| Vigencia de contrato en D3 | Bloque en `bg-surface border border-border rounded-md p-3 space-y-3`. Muestra "A partir de: Semana del DD/MM al DD/MM/AAAA" (`tabular-nums`). Casilla accesible `[✓] Por tiempo indefinido` (`accent-[var(--brand)] size-5 min-h-11`) marcada por defecto con insignia sutil `Badge tone="neutral" size="sm"` "Continuo" y nota "Aplica de forma continua a todas las semanas". |
| Campo término condicional en D3 | Subcampo condicional accesible que se revela al desmarcar "Por tiempo indefinido": `<input type="date">` nativo (`Input min-h-11 tabular-nums border-input`), `min` fijado en el lunes de la semana activa. Error inline `text-error text-sm font-semibold` con `role="alert"` si la fecha es anterior al inicio. |
| Micro-copia contractual en D3 | Callout `bg-surface-muted border border-border rounded-md p-3 text-sm flex items-start gap-3` con ícono `CalendarClock` (`size-5 text-brand shrink-0`): *"El turno se asignará en los días laborables del contrato [L, M, M, J, V] de forma indefinida (o hasta la fecha de término). Los cambios puntuales en celdas individuales tendrán prioridad sobre este horario base."* |
| Botón primario en D3 | `Button variant="primary"` con texto *"Guardar horario de contrato"* (o *"Aplicar a N empleados"*). Spinner `Spinner` con *"Guardando horario base…"*. Motivo de deshabilitado visible en `text-sm text-muted` referenciado con `aria-describedby`. |
| Distinción en Celda M1 | Menú de celda muestra el origen del turno: `CompactBadge` con ícono `FileText` y texto *"Horario contractual base"* si es proyectado por contrato, o `CompactBadge` con ícono `PencilLine` y texto *"Excepción puntual"* si fue modificado manualmente. |
| Reversión en Celda M1 (H7) | Botón accesible con ícono `RotateCcw` y texto *"Restablecer a turno contractual"* visible solo en celdas con excepción manual puntual. |
| Visualización en `/admin/empleados` | En cada fila de empleado (`EmployeeRow`), bloque con ícono `CalendarClock` `size-4`: nombre de plantilla de contrato, días sugeridos, horario y vigencia: *"Desde DD/MM/AAAA (Tiempo indefinido)"* o *"DD/MM/AAAA hasta DD/MM/AAAA"*. Badge `warning` con `AlertTriangle` si el contrato ha finalizado. |

Íconos lucide para horario contractual: `CalendarClock`, `Calendar`, `RotateCcw`, `FileText`, `PencilLine`, `Check`, `AlertTriangle`.

## Pares de color para `contrast.test.ts`

| Par | Claro | Oscuro | Mínimo |
|---|---|---|---|
| `--brand` sobre `--brand-soft` (nombre de plantilla) | ≈ 7.0:1 | ≈ 5.6:1 | 4.5 |
| `--fg` sobre `--brand-soft` (horario) | > 15:1 | > 12:1 | 4.5 |
| `--muted` sobre `--brand-soft` (horas, "Antes: …" dentro de la ficha) | ≈ 5.5:1 | ≈ 6.5:1 | 4.5 |
| `--muted` sobre `--surface-muted` (celdas de hoy, pie, callout de micro-copia D3) | ≈ 5.7:1 | ≈ 6.3:1 | 4.5 |
| Texto de cada tono sobre su fondo (badges) | ya cubierto | ya cubierto | 4.5 |
| **Fase 2:** `--warning` como borde sobre `--brand-soft` (ficha sin publicar) | ≈ 5.8:1 | ≈ 8.5:1 | 3 |
| **Fase 2:** `--warning` como borde sobre `--surface` y `--surface-muted` (celda libre sin publicar, hoy) | ≈ 7:1 / ≈ 6:1 | ≈ 9:1 / ≈ 8:1 | 3 |
| **Fase 2:** `--fg` sobre `--surface-muted` (feriado en `th`) | ya cubierto | ya cubierto | 4.5 |
| **Horario contractual:** `--brand` como borde/acento sobre `--surface` (checkbox activo, foco) | ≈ 7.0:1 | ≈ 5.6:1 | 3 |
| **Horario contractual:** `--muted` sobre `--surface` (vigencia en empleados y D3) | ≈ 5.5:1 | ≈ 6.5:1 | 4.5 |

Valores calculados a mano por el diseñador (aproximados); la prueba `src/lib/ui/contrast.test.ts` es la fuente de verdad.

## Movimiento

Sin animación de desplazamiento de fichas al mover. Solo `transition-colors` en hover/foco y el spinner del guardado del horario base contractual. Todo se anula con `prefers-reduced-motion: reduce`.
