# Override de pantalla: Aprobación de marcajes (Asistencia › Pendientes)

> Proyecto: CheckIn · Generado: 2026-10-13 con `search.py ... --design-system --persist --page "aprobacion-marcajes"` y reescrito a mano (sin `--force`).
> Las reglas de este archivo mandan sobre `design-system/checkin/MASTER.md` **solo** en lo que se lista aquí. Todo lo demás: MASTER.
> **No introduce tokens nuevos ni pares de color nuevos.** La sugerencia de la herramienta (patrón "Trust & Authority + Conversion", navy #0F172A, Plus Jakarta Sans, GSAP scroll reveal, ancho máx. 1200 px) se descarta: contradice el sistema existente. Se conserva el estilo Minimalism & Swiss y los diales variance 3 · motion 2 · density 8.

## Layout

- Contenido a ancho completo del shell (sin `max-w` propio): a 1280 px quedan ~976 px útiles (1280 − 240 sidebar − 64 de `px-8`).
- Corte tabla ↔ tarjetas en 640 px (`sm`), igual que `DataTable`.
- Selector de vista ("Todos" / "Pendientes") como enlaces con `aria-current="page"`, no `tablist` (cada vista es una URL).

## Fila de pendiente (tabla, ≥ 640 px)

| Columna | Ancho orientativo a 1280 px | Contenido |
|---|---|---|
| Selección (H6) | 48 px | Casilla 24 px dentro de un objetivo de 44 × 44 px |
| Empleado | ~200 px | Nombre `font-semibold` + sucursal `text-sm text-muted` |
| Marcaje | ~200 px | Tipo + fecha y hora `tabular-nums` + origen y "Diferido" |
| Motivos | flexible (~300 px) | Badges `warning` + línea de evidencia `text-sm text-muted tabular-nums` |
| Acciones | ~240 px | "Rechazar" y "Aprobar" (`secondary`, ≥ 44 px) + "Detalle" (`ghost`) |

- Alto mínimo de fila 72 px; `align-top` en todas las celdas (los motivos pueden ocupar 2-3 renglones).
- Entre 640 y 1023 px los botones de acción se apilan en vertical dentro de su celda.
- Botones de fila en `secondary` (no `primary`): 50 botones de marca en una página saturan; el color fuerte se reserva para la confirmación de los diálogos (`danger` al rechazar, `primary` al aprobar varios).

## Tarjeta de pendiente (< 640 px)

- `rounded-lg border bg-surface p-4 shadow-card`, `gap-2` interno.
- Botones "Rechazar" y "Aprobar" en una rejilla de 2 columnas (`grid-cols-2 gap-3`), `min-h-11`, ancho completo de su columna. "Detalle" debajo como `ghost` a ancho completo.

## Barra de selección (H6)

- Fija al pie del área de contenido cuando hay ≥ 1 casilla marcada; en < 1024 px se apoya sobre la barra inferior y respeta `env(safe-area-inset-bottom)`.
- `bg-surface border-t border-border shadow-card`, alto ≥ 64 px.
- La lista reserva su alto con `scroll-padding-bottom` para que el foco no quede tapado (2.4.11).

## Diálogos

- `<dialog>` modal existente (`bottom-nav.tsx`): ≥ 640 px centrado de 480 px (`rounded-lg`); < 640 px hoja inferior a ancho completo, `max-h-[85dvh]`, `pb-[env(safe-area-inset-bottom)]`.
- Área de texto del motivo: misma clase de control que `Input` (`min-h-11`, `border-input`, `rounded-md`) con 4 renglones visibles (`rows=4`, ~112 px), `resize-y`.

## Tokens usados (todos existentes)

`bg-bg`, `bg-surface`, `bg-surface-muted`, `text-fg`, `text-muted`, `border-border`, `border-input`, `border-error`, `text-error`, tonos `warning` (motivos, pendiente), `success` (aprobado), `error` (rechazado), `info` (diferido), `neutral` (inactivo, marcaje propio), `bg-brand-soft text-brand` (vista activa y contador), `outline-ring`.
