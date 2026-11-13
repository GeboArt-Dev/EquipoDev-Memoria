# UX: Turnos, fase 2 (publicación, salida anticipada, feriados y redondeo)

Fecha: 2026-10-13 · Autor: Diseñador UI/UX · Spec: `docs/specs/turnos-fase-2.md` (aprobada el 2026-10-13, todas las ★) · Estado: aprobado por el dueño el 2026-10-13 (todas las ★)
**Amplía** `docs/ux/turnos.md` (aprobada el 2026-10-13). Todo lo que no se cambia aquí (F1-F11, P1-P5, M1, D1-D5, estados, accesibilidad y responsive) sigue vigente. Numeración nueva: flujos F12-F20, pantallas P6-P7, diálogos D6-D9.
Design system: `design-system/checkin/MASTER.md` (sin cambios) + override `design-system/checkin/pages/turnos.md` (actualizado en esta entrega, sección "Fase 2").
Referencias Stitch (solo visuales, sin sus datos): `checkin_turnos/screen.png` (píldora "Semana 43 (Borrador sin publicar)", botón "Publicar turnos · 3 nuevos") y `checkin_configuraci_n/screen.png` (control segmentado "Regla de redondeo de ponches": Sin redondeo, 5, 10 y 15 min).

Stack detectado (`package.json`): Next.js 16.4 + React 19.3 + Tailwind CSS v4 + `lucide-react` 1.55. Sin librerías nuevas.

Convenciones: **[A]** = SUPER_ADMIN/ADMIN/HR, **[S]** = SUPERVISOR, **[E]** = EMPLOYEE. "N" = número de cambios sin publicar de la semana y sucursal que se ven. Los textos entre comillas que vienen de la spec se usan **exactos**; los marcados con † son microcopia nueva propuesta aquí (el dueño puede ajustarla sin cambiar el diseño).

---

## 1. Historias cubiertas

| Historia | Prioridad | Dónde se resuelve |
|---|---|---|
| H14 Borrador y publicación | Must | P1: barra de semana (B1) con estado del borrador y "Publicar (N)"; marca "Sin publicar" en ficha y celda; D6 Publicar; mensajes de resultado y concurrencia |
| H15 Salida anticipada | Must | P1: insignia "Salió N min antes" en la ficha; M1: línea "Salida: …" |
| H16 Feriados | Must | P6 `/admin/turnos/feriados` (lista por año, D8 agregar/editar, D9 eliminar); cabecera de día en P1 (escritorio y móvil) |
| H17 Redondeo y horas trabajadas | Must | D4 "Ajustes de turnos" ampliado (redondeo); M1: "Trabajó 7 h (redondeo 15 min)" o "Horas trabajadas: —" |
| H19 Feriados en /marcar | Should | P3 "Ver mis turnos": segunda línea "Feriado: Navidad" |
| H20 Salida anticipada en Asistencia | Should | P5: columna "Turno" en filas de salida |
| H21 Descartar cambios | Could | B1 "Descartar cambios" + D7 |
| H22 Aviso de otras semanas | Could | B1: aviso con enlace a la semana |
| H23 | Won't | Nada: sin notificaciones, sin "Sin salida", sin KPI de salidas, sin precarga de feriados, sin RD$. |

Bloques de Stitch que siguen **sin** mostrarse: panel derecho, áreas y puestos, RD$, selector Día/Semana/Mes, imprimir, búsqueda y notificaciones de la topbar. De `checkin_configuraci_n` solo se toma el patrón del control segmentado de redondeo; el resto de esa pantalla (empresa, biometría, TSS, suscripción) no se diseña.

---

## 2. Flujos de usuario

### F12 Armar la semana en borrador (H14)
1. [A][S] Asigna, cambia, quita, mueve o copia turnos como en F2-F7. Nada cambia en esos flujos salvo lo de abajo.
2. Al guardar, la celda muestra la ficha con la marca **"Sin publicar"** (ver 3.2) y B1 pasa a "Borrador: 1 cambio sin publicar" y "Publicar (1)".
3. El anuncio de éxito añade el contador: "Matutino asignado a Ana Pérez el martes 20/10. Borrador: 1 cambio sin publicar." † (una sola frase en el `role="status"` de la página).
4. Si deshace a mano (quita el turno nuevo, o vuelve a la plantilla publicada), la marca desaparece y el contador baja; con 0 cambios, "Publicar" queda deshabilitado con el motivo visible "No hay cambios sin publicar".
5. Acciones masivas (D2, D3, D1, arrastre): mismo comportamiento; D2 y D3 añaden bajo el texto actual "Los turnos creados quedan sin publicar." † y D5 muestra el título de siempre.
- **Cambios que se publican al instante (P20):** [A] en fechas pasadas no ven la marca; el anuncio de éxito lo dice: "… Publicado al momento (día pasado)." †. La confirmación de "Quitar turno" en fecha pasada mantiene "La asistencia de ese día se volverá a calcular."
- **Error:** los mismos de F2-F7 (Alert en M1/D1-D3 o sobre la grilla). Un cambio que falla no suma al contador.

### F13 Publicar la semana (H14)
1. [A][S] Pulsa "Publicar (3)" en B1.
2. Se abre **D6 "Publicar turnos"** con el texto exacto "Se publicarán 3 cambios de la semana del 19 al 25/10 en Piantini" y, debajo, "Los empleados verán estos turnos en /marcar al recargar." † [Publicar] (`primary`, ícono `Send`) / [Cancelar].
   - [S] con cambios de días pasados: D6 añade un `Alert` `info` antes de los botones: "1 cambio de un día pasado no se publicará: solo lo puede publicar administración o RRHH." † y el texto principal cuenta solo los publicables ("Se publicarán 2 cambios…").
3. Confirma → [Publicar] en `loading` ("Publicando…"); la grilla con `aria-busy`.
4. Éxito → D6 se cierra; en B1 aparece un `Alert` `success` con "3 cambios publicados" (con foco, ver sección 6); desaparecen todas las marcas "Sin publicar"; el botón vuelve a "Publicar" deshabilitado.
   - [S] con cambios de días pasados: `Alert` `success` con el texto exacto "2 cambios publicados; 1 de un día pasado solo lo puede publicar administración o RRHH"; esa celda sigue "Sin publicar" y el botón queda "Publicar (1)" deshabilitado para [S] con el motivo "Solo administración o RRHH pueden publicar cambios de días pasados" †.
- **Concurrencia:** el servidor detecta que el número cambió → no se publica nada; D6 se cierra, la grilla se actualiza y B1 muestra `Alert` `warning` con el texto exacto "La semana cambió: ahora hay 4 cambios sin publicar. Revisa y vuelve a publicar." (con foco). El botón muestra "Publicar (4)".
- **Sin conexión / error del servidor:** D6 sigue abierto con `Alert` error "No se pudo publicar. Revisa tu conexión e inténtalo de nuevo." † y [Publicar] habilitado de nuevo. No se publica nada parcialmente.
- **Sin permiso (sucursal ajena por petición directa):** D6 muestra `Alert` error "No tienes permiso para publicar en esta sucursal." † (normalmente no ocurre desde la UI).
- **Cancelar / Escape:** cierra D6 y el foco vuelve a "Publicar (N)".

### F14 Descartar cambios (H21)
1. [A][S] Pulsa "Descartar cambios" (en B1 en escritorio; en "Más acciones" en móvil).
2. **D7 "Descartar cambios"** con el texto exacto "Se descartarán 3 cambios y la semana volverá a lo publicado" y "Esta acción no se puede deshacer." †. [Descartar cambios] (`danger`, ícono `Undo2`) / [Cancelar] (foco inicial en Cancelar).
   - [S] con cambios de días pasados: `Alert` `info` "1 cambio de un día pasado se mantiene: solo lo puede descartar administración o RRHH." † y el texto cuenta solo los descartables.
3. Éxito → la grilla muestra lo publicado; `Alert` `success` en B1 "3 cambios descartados" †; "Publicar" deshabilitado.
- **Concurrencia y error:** igual que F13, con el texto "La semana cambió: ahora hay 4 cambios sin publicar. Revisa y vuelve a descartar." † (ver pregunta abierta 6).

### F15 Aviso de otras semanas (H22)
1. [A][S] Al abrir cualquier semana, si otra semana de hoy en adelante de la **misma sucursal** tiene cambios, B1 muestra debajo un `Alert` `info` (sin foco, `announce=false`): "La semana del 26/10 tiene 2 cambios sin publicar" + enlace "Abrir semana del 26/10" †.
2. El enlace navega como "Semana siguiente" (misma transición, conserva sucursal).
3. Varias semanas: una línea por semana en orden de fecha dentro del mismo `Alert` (lista).
- No se avisa de semanas pasadas ni de otras sucursales. La semana que se está viendo nunca aparece en el aviso.

### F16 Revisar salidas anticipadas (H15, H20)
1. [A][S] En la grilla, la ficha de un turno de hoy o pasado muestra el estado y, si aplica, "Salió 30 min antes" (insignia `warning`, ícono `LogOut`).
2. Abre la celda → M1 muestra "Entrada: 06:55 a. m." y "Salida: 02:30 p. m." con sus marcas "Pendiente"/"Diferido" si aplica, y las horas trabajadas (F18).
3. En `/admin/asistencia`, la fila de esa salida muestra "Salió 30 min antes" en la columna "Turno"; las demás salidas, "—".
- Sin salida asociada, "Sin entrada" o "Ausente": no hay texto de salida (H23).
- Si una salida se rechaza en Asistencia, al volver al calendario la marca se recalcula (sin aviso propio).

### F17 Gestionar feriados (H16, solo [A])
1. Desde Turnos → "Feriados" (encabezado; en móvil, "Más acciones") llega a `/admin/turnos/feriados` con "← Volver a Turnos".
2. Ve los feriados del año en curso ordenados por fecha ("VIE 25/12/2026 · Navidad") y el selector de año (anterior · en curso · siguiente).
3. **Agregar:** [Agregar feriado] → **D8 "Agregar feriado"**: Fecha + Nombre → [Guardar feriado]. Éxito: D8 se cierra, la lista muestra el año de la fecha guardada, `Alert` success "Feriado Navidad agregado: VIE 25/12/2026" †, foco en el `Alert`.
4. **Editar:** [Editar] en la fila → D8 "Editar feriado" con los valores → [Guardar cambios]. Éxito: "Feriado guardado: VIE 25/12/2026 · Navidad" †.
5. **Eliminar:** [Eliminar] → **D9** "¿Eliminar el feriado Navidad del VIE 25/12/2026?" † + "Se quitará de la cabecera del calendario. No cambia turnos ni asistencia." † [Eliminar] (`danger`) / [Cancelar]. Éxito: "Feriado Navidad eliminado" †; foco en el encabezado de la lista.
- **Errores de campo** (junto a cada campo, `Field`), con resumen enfocable arriba de D8 si hay más de uno:
  - Sin fecha: "Elige la fecha del feriado" †
  - Fecha inválida: "Escribe una fecha válida (DD/MM/AAAA)" †
  - Nombre vacío: "Escribe el nombre del feriado" †
  - Más de 60 caracteres: "El nombre puede tener hasta 60 caracteres" † (el contador "61/60" se ve antes de enviar)
  - Fecha repetida (en el campo Fecha): texto exacto "Ya hay un feriado registrado el 25/12/2026"
- **Error general:** `Alert` error en D8 "No se pudo guardar. Revisa tu conexión e inténtalo de nuevo." †; D8 no se cierra.
- **[S] o URL directa:** `/admin/turnos/feriados` redirige a `/admin/turnos` (como Plantillas); el botón no se muestra.

### F18 Ver horas trabajadas (H17)
1. [A][S] Abre una celda con turno de hoy o pasado → M1 muestra, bajo entrada y salida:
   - "Trabajó 7 h (redondeo 15 min)" o, sin redondeo, "Trabajó 7 h 14 min".
   - Sin salida: "Horas trabajadas: —" + "Falta la salida". Sin entrada: "Horas trabajadas: —" + "Falta la entrada".
2. Turnos futuros: no se muestra la línea (no hay marcajes).
- Las horas **no** se muestran en la ficha de la grilla ni en la lista móvil (P29 ★: solo en el detalle).

### F19 Configurar redondeo (H17, solo [A])
1. Pulsa "Ajustes de turnos" (renombra "Tolerancia: 10 min", ver 3.1) → **D4 ampliado**.
2. D4 tiene dos bloques: "Tolerancia de tardanza (minutos)" (sin cambios) y el `fieldset` "Redondeo de marcajes" con 4 opciones: "Sin redondeo", "5 min", "10 min", "15 min" (radios con forma de control segmentado, como Stitch).
3. La ayuda cambia con la opción elegida (ver 3.6). Guarda con [Guardar] (un solo botón para los dos campos).
4. Éxito: D4 se cierra; anuncio "Ajustes guardados: tolerancia 10 min, redondeo 15 min. El redondeo se aplica a los turnos que aún no empiezan." †; el texto de la barra de filtros se actualiza.
- **Error:** valor no permitido (petición directa) → error en el `fieldset`: "Elige una de las opciones de redondeo" †. Error general como hoy.

### F20 El empleado ve los feriados (H19)
1. [E] En `/marcar` despliega "Ver mis turnos".
2. El renglón del viernes muestra "Vie 25/12 · Libre" (o su turno **publicado**) y, en una segunda línea, `Flag` + "Feriado: Navidad".
- Nunca ve marcas de borrador, salida anticipada ni horas (spec, tabla de permisos).
- **Error:** si los feriados no cargan pero los turnos sí, la lista se muestra sin feriados y sin mensaje adicional (ver pregunta abierta 9).

---

## 3. Pantallas y componentes

### 3.1 P1 Calendario: nueva estructura de cabecera

Las acciones se separan en dos grupos: **configuración del módulo** (encabezado) y **acciones de la semana** (barra B1). Así "Publicar" queda como única acción principal, como en Stitch.

**Escritorio (≥ 1024 px)**, de arriba abajo:
1. **`PageHeader`** "Turnos" + descripción (sin cambios). Acciones, solo [A]: "Ajustes de turnos" (`ghost`, `Settings2`), "Plantillas" (`secondary`, `LayoutList`), "Feriados" (`secondary`, `Flag`). [S]: sin acciones en el encabezado.
2. **Barra de filtros** (`Toolbar`, sin cambios de estructura). El texto de la derecha pasa a: "Tolerancia: 10 min · Redondeo: 15 min · Límite semanal: 44 h (provisional)" (con "Sin redondeo" cuando es 0). Visible para [A] y [S].
3. **B1 Barra de semana** (nueva, `Card p-3`, `<section aria-labelledby>` con título `sr-only` "Publicación de la semana" †):
   - Izquierda: con N > 0, insignia `warning` `PencilLine` "Borrador: 3 cambios sin publicar" (singular "1 cambio"). Con N = 0 no se muestra insignia.
   - Derecha (de izquierda a derecha): "Copiar semana anterior" (`secondary`, `CopyPlus`), "Aplicar plantilla" (`secondary`, `CalendarPlus`), "Descartar cambios" (`ghost`, `Undo2`; deshabilitado con N = 0), **"Publicar (3)"** (`primary`, `Send`). Con N = 0: "Publicar" sin número, deshabilitado, con el motivo visible debajo "No hay cambios sin publicar" (patrón `WithReason` existente; nunca en tooltip).
   - Debajo, a ancho completo y solo cuando aplican: `Alert` de resultado (F13/F14) y `Alert` info de otras semanas (F15).
4. Avisos contextuales existentes (sin plantillas, error de arrastre), grilla y leyenda.

**Móvil (< 1024 px)**:
1. `PageHeader` "Turnos" sin acciones.
2. Barra de filtros (sin cambios).
3. B1 apilada: insignia "Borrador: …" en su renglón; fila con **"Publicar (3)"** (`primary`, `flex-1`) + "Más acciones" (`secondary`, `MoreHorizontal`). Motivo de deshabilitado debajo. Alerts de resultado y de otras semanas debajo, a ancho completo.
4. Hoja "Más acciones" (patrón existente), en dos grupos con separador: **Semana**: "Aplicar plantilla", "Copiar semana anterior", "Descartar cambios"; **Turnos** ([A]): "Plantillas", "Feriados", "Ajustes de turnos". Los motivos de deshabilitado se ven dentro de la hoja.
5. Selector de día, encabezado del día y lista (con los cambios de 3.4).

Nota: esto mueve "Aplicar plantilla" de acción principal a secundaria (y en móvil a "Más acciones"), un cambio frente a `docs/ux/turnos.md` (ver pregunta abierta 1).

### 3.2 Marca "Sin publicar" en la celda (H14)

La ficha **representa el borrador** (lo que se está editando), salvo cuando el turno publicado ya tiene estado de asistencia (hoy o pasado), porque la asistencia se calcula con lo publicado (P18).

| Caso | Escritorio (ficha / celda) | Texto visible exacto |
|---|---|---|
| A. Turno nuevo (antes "Libre") | Ficha del borrador con borde discontinuo de 2 px `--warning` + insignia compacta "Sin publicar" (primera línea de la ficha) | "Sin publicar" · MATUTINO · 07:00 a. m. - 03:00 p. m. · 7 h |
| B. Turno futuro cambiado | Igual que A + línea `text-xs text-muted` al final: "Antes: Matutino 07:00 a. m. - 03:00 p. m." | "Sin publicar" … "Antes: …" |
| C. Turno quitado | Celda "Libre" (borde discontinuo `--warning` en lugar de `--input`) + insignia "Sin publicar" + línea "Antes: Matutino 07:00 a. m. - 03:00 p. m." | "Libre" "Sin publicar" "Antes: Matutino 07:00 a. m. - 03:00 p. m." |
| D. Turno de hoy (o pasado pendiente) con estado, cambiado en el borrador | Ficha del **publicado** con su estado ("Puntual") + bloque al final con borde superior discontinuo `--warning`: insignia "Sin publicar" seguida de "Vespertino 03:00 p. m. - 11:00 p. m." | "Sin publicar: Vespertino 03:00 p. m. - 11:00 p. m." |
| E. Turno de hoy con estado, quitado en el borrador | Como D, con "Sin publicar: Libre" † | "Sin publicar: Libre" |
| F. Turno nuevo sin publicar que ya empezó | Como A, sin estado (no genera "Sin entrada" ni "Ausente") | — |

- **No solo color ni borde:** la insignia "Sin publicar" (tono `warning`, ícono `PencilLine`) es texto siempre visible; el borde discontinuo es refuerzo. "Antes: …" es texto.
- Para no confundirse con otras marcas: el destino de arrastre usa contorno discontinuo `--brand` **sobre la celda** con rótulo; la celda libre normal usa `--input`; "Sin publicar" usa `--warning` **en la ficha** + texto. Las tres llevan texto.
- **Nombre accesible** (orden visible): "Sin publicar. Matutino 07:00 a. m. - 03:00 p. m. 7 h. Antes: Matutino 07:00 a. m. - 03:00 p. m. Ana Pérez, martes 20/10. Enter para ver opciones." Caso D: "Matutino … Puntual. Sin publicar: Vespertino 03:00 p. m. - 11:00 p. m. …".
- **Móvil** (`ShiftChipCompact` y "Libre" de la lista): mismas piezas en el mismo orden, alineadas a la derecha; "Antes: …" y "Sin publicar: …" van **bajo el nombre del empleado** (columna izquierda, ancho completo) para no estrechar la ficha a 360 px.
- **[A] en fechas pasadas:** nunca muestran la marca (se publica al instante, P20). **[S]**: ve las marcas de días pasados que dejó otro usuario, sin poder publicarlas (F13).
- **[E]**: nunca ve nada de esto.

**M1 (detalle de celda) con cambio sin publicar:** encima de las acciones, un bloque `rounded-md border-2 border-dashed border-warning p-3`:
- "Sin publicar" (insignia) + "Publicado: Matutino 07:00 a. m. - 03:00 p. m." † (o "Publicado: Libre" †) + "Borrador: Vespertino 03:00 p. m. - 11:00 p. m." † (o "Borrador: Libre" †).
- Nota `text-sm text-muted`: "Los empleados ven lo publicado hasta que se publique la semana." †
- No hay "deshacer este cambio" por celda (no está en la spec; se deshace a mano o con "Descartar cambios").

### 3.3 Salida anticipada en la ficha (H15)

- Insignia compacta (`CompactBadge`): tono `warning`, ícono `LogOut`, texto "Salió 30 min antes". Puede envolver a dos líneas en 112 px (regla del override).
- Orden dentro de la ficha: estado (H6) → marcas de la entrada ("Pendiente"/"Diferido") → "Salió N min antes" → marcas de la salida ("Pendiente"/"Diferido"). Las marcas de la salida van **en la misma línea flexible** que "Salió N min antes" para que se lean juntas.
- Nombre accesible: "… Puntual. Salió 30 minutos antes, salida pendiente de aprobación." (el texto hablado distingue entrada y salida; ver pregunta abierta 4 sobre el texto visible).
- Turno nocturno: la insignia va en la celda del día de inicio; la del día siguiente no muestra nada por esa salida.
- **M1:** bajo "Entrada: 06:55 a. m." añade "Salida: 02:30 p. m." (`tabular-nums`) con sus marcas. Si hay salida asociada pero no es anticipada, se muestra igual "Salida: 03:05 p. m." (sin insignia). Sin salida asociada: no hay línea "Salida" (la línea de horas dice "Falta la salida").

### 3.4 Feriado en la cabecera del día (H16)

**Escritorio (`th` de la grilla):**
```
VIE 25/12          ← como hoy
[Hoy]              ← píldora, solo si es hoy
⚑ Feriado: Navidad ← text-xs font-semibold normal-case text-fg, ícono Flag size-3.5 aria-hidden
```
- El nombre envuelve en tantas líneas como haga falta (sin truncar, sin `title`): el encabezado crece y la fila de encabezado fija se ajusta. `scroll-padding-top` se calcula con la altura real.
- Sin color de fondo nuevo: el feriado se comunica con ícono + texto. La columna de hoy conserva sus reglas.
- Las celdas del feriado no cambian. Su nombre accesible añade el feriado tras la fecha: "Ana Pérez, viernes 25/12, feriado Navidad."
- El pie ("Total por día") no cambia (H11 no se altera por feriado).

**Móvil:**
- Pestaña del día: bajo el número, una fila de indicadores de 14 px: punto de "hoy" (existente) y/o ícono `Flag` (size-3.5). El nombre accesible de la pestaña: "viernes 25/12, feriado Navidad" (+ ", hoy"). Alto de pestaña 56 → **60 px** para que quepan los dos indicadores sin saltos.
- Encabezado del día: "Viernes 25/12 · Hoy" (h2) y debajo, antes del total, `Flag` + "Feriado: Navidad" (`text-sm font-semibold text-fg`).
- La leyenda añade: `Flag` "Feriado".

### 3.5 P6 Feriados (`/admin/turnos/feriados`, solo [A])

Mismo esqueleto que P2 Plantillas, pero con la lista como protagonista (los feriados se registran de forma esporádica):
1. **`PageHeader`** "Feriados", descripción "Fechas que tu empresa marca como feriado. Solo se muestran en el calendario: no cambian turnos, asistencia ni horas." †, acciones: "← Volver a Turnos" (`ghost`) y **"Agregar feriado"** (`primary`, `Plus`).
2. **Selector de año**: grupo de 3 enlaces tipo control segmentado (`nav aria-label="Año"` †), "2025 · 2026 · 2027" (año anterior, en curso y siguiente), el activo con `aria-current="page"` y `bg-brand text-brand-contrast`; ≥ 44 px. El año queda en la URL (`?anio=2027`). Por defecto, el año en curso.
3. **Lista** (`Card`, `<ul>`, mismo patrón en escritorio y móvil para respetar el texto de la spec): encabezado `h2` "Feriados de 2026" † + conteo "12 feriados" †. Cada `li` (≥ 56 px):
   - Texto: "**VIE 25/12/2026** · Navidad" (`tabular-nums` en la fecha; el nombre envuelve).
   - Acciones a la derecha: "Editar" (`ghost`, `Pencil`) y "Eliminar" (`ghost` con texto `text-error`, `Trash2`), con nombre accesible "Editar Navidad, 25/12/2026" †. En < 640 px las acciones bajan a una segunda fila.
4. **D8 Agregar / Editar feriado** (`Modal`): `Field` "Fecha" (`Input type="date"`, nativo; muestra formato local), `Field` "Nombre" (`Input`, `maxLength` no se fuerza para poder mostrar el error; contador "8/60" `aria-live="off"` y su estado en la ayuda), [Guardar feriado] / [Guardar cambios] + [Cancelar].
5. **D9 Eliminar**: `Modal` con la pregunta y [Eliminar] (`danger`) / [Cancelar] (foco inicial en Cancelar).

Ubicación: dentro de Turnos (la spec dice "la sección 'Feriados' de Turnos") y no en Configuración, que sigue en "Próximamente" (ver pregunta abierta 2).

### 3.6 D4 "Ajustes de turnos" ampliado (H17)

```
Ajustes de turnos                                   [X]
Tolerancia de tardanza (minutos)
[ 10 ]
Entero entre 0 y 60. Una entrada hasta 10 min…      ← sin cambios

Redondeo de marcajes                                ← legend del fieldset
[Sin redondeo][ 5 min ][ 10 min ][ 15 min ]         ← radios nativos con estilo segmentado
Cada marcaje se lleva al múltiplo de 15 min más
cercano para calcular las horas trabajadas.
Ejemplo: 07:07 a. m. cuenta como 07:00 a. m. y
07:08 a. m., como 07:15 a. m.
No cambia la tardanza ni la salida anticipada.
Se aplica a los turnos que aún no empiezan.

[Guardar] [Cancelar]
```
- Radios reales (`input type="radio"` dentro de `label` de ≥ 44 px), en una fila de 4 desde 400 px y en 2 × 2 por debajo. Seleccionado: `bg-brand text-brand-contrast`; no seleccionado: `border-input bg-surface`. Flechas para cambiar (nativo).
- Ayuda por opción (†): "Sin redondeo" → "Las horas trabajadas se calculan con la hora exacta de cada marcaje."; 5 min → "Ejemplo: 07:02 a. m. cuenta como 07:00 a. m. y 07:03 a. m., como 07:05 a. m."; 10 min → "Ejemplo: 07:04 a. m. cuenta como 07:00 a. m. y 07:05 a. m., como 07:10 a. m."; 15 min → el del esquema. Las dos últimas líneas son fijas.
- La ayuda se asocia al `fieldset` con `aria-describedby`; no es región viva (cambia con la elección del propio usuario).

### 3.7 P5 Asistencia (H20)

- Columna "Turno" (tabla y tarjeta móvil, `DataTable`): en filas de tipo Salida que son la salida asociada con salida anticipada, `Badge` `warning` `LogOut` "Salió 30 min antes". El resto de salidas y descansos: "—" (`aria-label="No aplica"`, como hoy). [S]: solo su sucursal (sin cambio).
- Se reutiliza la misma función de presentación que la ficha (una sola fuente de texto, tono e ícono, como `shiftStatusView`).

### 3.8 P3 `/marcar` (H19)

- Renglón de "Ver mis turnos" con feriado: primera línea igual que hoy ("Vie 25/12 · Libre" o el turno **publicado**); segunda línea `text-sm text-fg` con `Flag` (`aria-hidden`) + "Feriado: Navidad". Hoy sigue en `font-semibold` con "(hoy)".
- La tarjeta "Tu turno de hoy" no cambia (regla de ADR 001: botones visibles a 360 × 640 sin desplazarse).
- Si las dos semanas no tienen turnos pero sí feriados, se muestra la lista (con "Libre" y el feriado) en lugar de "No tienes turnos programados en estas dos semanas." (ver pregunta abierta 9).

### 3.9 Componentes reutilizados y piezas nuevas

**Se reutilizan:** `PageHeader`, `Card`, `Button` (`primary`/`secondary`/`ghost`/`danger`, `loading`), `Badge`, `Alert` (`focusOnMount`, `announce`), `Field`/`Input`, `EmptyState`, `Spinner`, `Modal` de Turnos (hoja en móvil, centrado desde 640 px), `WithReason` (motivo visible bajo el botón), `Announcer`, `LoadError`, `CompactBadge`, `ShiftChip`/`ShiftChipCompact`/`FreeCell` (se amplían), `Legend` (se amplía), `Toolbar` (cambia el texto de la derecha), `SettingsDialog` (D4, se amplía), `TemplateManager` como patrón de P6, `punchShiftCell`/`shiftStatusView` como patrón de presentación única.

**Nuevas (nombres orientativos; las construye frontend):** B1 barra de semana, D6 Publicar, D7 Descartar, D8 Feriado, D9 Eliminar feriado, P6 página de feriados, insignia "Sin publicar", línea "Antes:"/"Sin publicar:", insignia "Salió N min antes", línea de feriado en cabecera/pestaña/renglón, control segmentado de redondeo, línea de horas trabajadas en M1.

**Íconos lucide nuevos:** `PencilLine` (borrador), `Send` (publicar), `Undo2` (descartar), `LogOut` (salida anticipada), `Flag` (feriado), `Pencil` (editar), `Trash2` (eliminar; ya usado en M1), `Plus` (agregar; ya usado).

---

## 4. Estados

### 4.1 P1 Calendario: B1 y celdas

| Estado | Escritorio | Móvil |
|---|---|---|
| **Cargando (primera carga)** | B1 esqueleto de su alto real (insignia y 4 botones en `bg-surface-muted`) para que la grilla no salte. | B1 esqueleto (2 renglones). |
| **Cargando (cambio de semana/sucursal)** | B1 conserva los valores anteriores con `aria-busy`; los botones de B1 se deshabilitan hasta que llegue la nueva semana (evita publicar la semana equivocada). | Igual. |
| **Vacío (N = 0)** | Sin insignia; "Publicar" y "Descartar cambios" deshabilitados; motivo visible "No hay cambios sin publicar" bajo "Publicar". | Igual. |
| **Con borrador (N > 0)** | Insignia "Borrador: N cambios sin publicar"; "Publicar (N)" y "Descartar cambios" activos; marcas en celdas. | Igual. |
| **Publicando / descartando** | Botón de D6/D7 en `loading` ("Publicando…" † / "Descartando…" †); grilla `aria-busy`; no se puede editar mientras tanto. | Igual. |
| **Éxito** | `Alert` success en B1 con el texto de la spec, foco en el `Alert`; se mantiene hasta la siguiente acción o navegación. | Igual. |
| **Éxito parcial [S]** | `Alert` success con "2 cambios publicados; 1 de un día pasado…"; la celda pasada sigue marcada. | Igual. |
| **Concurrencia** | `Alert` warning con "La semana cambió: …" (foco), grilla actualizada. | Igual. |
| **Error** | Dentro de D6/D7 (`Alert` error); B1 no cambia. | Igual. |
| **Deshabilitado** | N = 0; [S] con solo cambios pasados ("Solo administración o RRHH pueden publicar cambios de días pasados" †); semana cargando. Siempre con motivo visible. | Igual. |
| **Aviso de otras semanas** | `Alert` info bajo B1 con enlaces; desaparece al publicarlas. | Igual. |
| **Error al cargar el contador o el aviso** | Sin insignia ni aviso, "Publicar" deshabilitado con "No pudimos cargar los cambios sin publicar. Recarga la página." † (no se arriesga publicar a ciegas). | Igual. |
| **Feriado en la semana** | Línea "Feriado: …" en el `th`. Si los feriados no cargan, la grilla se muestra sin ellos (no bloquea). | Ícono en la pestaña y línea en el encabezado del día. |
| **Celda guardando con borrador** | "Guardando…" como hoy; la marca "Sin publicar" aparece al confirmar. | Igual. |

### 4.2 M1 detalle

| Estado | Diseño |
|---|---|
| Turno futuro | Sin salida ni horas. |
| Hoy, en curso con entrada | "Entrada: …" + "Horas trabajadas: —" + "Falta la salida". |
| Hoy/pasado completo | "Entrada", "Salida", insignia de salida anticipada si aplica y "Trabajó 7 h (redondeo 15 min)". |
| "Sin entrada" / "Ausente" | "Horas trabajadas: —" + "Falta la entrada". |
| Cálculo no disponible | "Horas trabajadas: No disponible" † (`text-muted`); el resto del detalle se ve. |
| Con cambio sin publicar | Bloque "Sin publicar" de 3.2. |

### 4.3 P6 Feriados

| Estado | Diseño |
|---|---|
| Cargando | Encabezado y selector de año reales; en la lista, `Spinner` "Cargando feriados…" † con el alto de 4 filas reservado. |
| Vacío | `EmptyState` `Flag` con el texto exacto "No hay feriados registrados en 2027" y la acción "Agregar feriado" (solo [A]; [S] no llega a esta pantalla). |
| Error de carga | `LoadError` "No pudimos cargar los feriados. Revisa tu conexión e inténtalo de nuevo." † + [Reintentar]. |
| Error de formulario | Junto a cada campo en D8 + resumen enfocable si hay más de uno. |
| Éxito | `Alert` success con foco sobre la lista (textos de F17); la fila nueva o editada se ve en su orden. |
| Deshabilitado | [Guardar feriado]/[Eliminar] en `loading` durante el envío; las acciones de esa fila deshabilitadas mientras se elimina. |

### 4.4 D4 Ajustes de turnos

| Estado | Diseño |
|---|---|
| Cargando | Se abre con los valores ya conocidos de la página (sin espera). |
| Error de campo | Tolerancia como hoy; redondeo en el `fieldset` (borde `--error` + texto). |
| Error general | `Alert` error arriba del formulario. |
| Éxito | Cierra + anuncio + texto de la barra actualizado. |
| Deshabilitado | [Guardar] en `loading`; radios deshabilitados durante el envío. |

### 4.5 P3 `/marcar` y P5 Asistencia

| Estado | `/marcar` | Asistencia |
|---|---|---|
| Cargando | `Suspense` existente. | Existente. |
| Vacío | Días sin feriado: sin segunda línea. | Salidas sin marca: "—". |
| Error | Ver F20. | Si no se puede calcular: "—" con "No disponible" (como hoy). |
| Éxito / deshabilitado | n/a (solo lectura). | n/a. |

### 4.6 Visibilidad por rol (amplía 4.5 de `docs/ux/turnos.md`; la barrera está en el servidor)

| Elemento | [A] | [S] | [E] |
|---|---|---|---|
| B1, marcas "Sin publicar", "Publicar", "Descartar", aviso de otras semanas | Sí | Sí (su sucursal) | No |
| Publicar/descartar días pasados | Sí | No (motivo visible) | — |
| "Salió N min antes" (calendario y Asistencia), salida y horas en M1 | Sí | Sí (su sucursal) | No |
| Feriados en cabecera del calendario | Sí | Sí | — |
| Botón "Feriados" y P6 | Sí | No (redirige) | No |
| "Ajustes de turnos" (D4: tolerancia y redondeo) | Sí | No | No |
| Texto "Tolerancia · Redondeo · Límite" en la barra | Sí | Sí | — |
| Feriados en "Ver mis turnos" | — | — | Sí |

---

## 5. Design system aplicado

- Master: `design-system/checkin/MASTER.md` (sin cambios; no se crea uno nuevo).
- Override actualizado: `design-system/checkin/pages/turnos.md`, sección "Fase 2" (marca de borrador, B1, salida anticipada, feriado en cabecera, P6, control segmentado y pares de contraste nuevos).

Tokens usados (**sin tokens nuevos**; solo combinaciones nuevas de tokens existentes):

| Uso | Token / clase |
|---|---|
| Insignia "Borrador: N…" y "Sin publicar" | tono `warning` (`bg-warning-bg text-warning`) + `PencilLine` |
| Borde de ficha/celda sin publicar | `border-2 border-dashed border-warning` (nuevo par ≥ 3:1, ver override) |
| "Antes: …" | `text-xs text-muted` |
| "Salió N min antes" | tono `warning` + `LogOut` |
| Feriado | `text-fg` + `Flag`; sin fondo propio |
| Botón Publicar | `Button primary` (`bg-brand text-brand-contrast`) |
| Control segmentado (redondeo, año) | activo `bg-brand text-brand-contrast`; inactivo `bg-surface border-input text-fg` |
| Alerts de resultado | `Alert` `success` / `warning` / `error` / `info` |
| Tipografía | Hanken Grotesk; insignias `text-xs font-semibold`; fechas y horas `tabular-nums`; título de P6 `text-2xl font-extrabold` |
| Espaciado | Panel densidad 8: B1 `p-3 gap-2`, `space-y-6` entre bloques; P6 filas ≥ 56 px |
| Radios | Fichas `rounded-md`; insignias compactas `rounded-sm`; B1 y P6 `rounded-lg` |

Diferencias deliberadas con Stitch: el borrador se indica con insignia `warning` con texto en vez de la píldora gris "Semana 43 (Borrador sin publicar)" (sin número de semana ISO, que no se usa en la app); el botón dice "Publicar (3)" (texto de la spec) y no "Publicar turnos · 3 nuevos"; el redondeo vive en "Ajustes de turnos" y no en Configuración; los feriados no tiñen la columna.

---

## 6. Accesibilidad

- **Contraste ≥ 4.5:1** en texto y ≥ 3:1 en bordes con significado, en claro y oscuro. Nuevos pares (en el override, a añadir a `contrast.test.ts`): `--warning` como borde sobre `--brand-soft` y `--surface` (≈ 5.8:1 / ≈ 7:1 claro; ≈ 8.5:1 / ≈ 9:1 oscuro), `--fg` sobre `--surface-muted` en el `th` de feriado (ya cubierto), activo del control segmentado `--brand-contrast` sobre `--brand` (ya cubierto).
- **No solo color:** "Sin publicar", "Antes:", "Sin publicar:", "Salió N min antes", "Feriado: …" y "Borrador: …" son texto visible; el borde discontinuo y los íconos son refuerzo.
- **Foco visible y gestionado:**
  - Abrir D6/D7: foco en [Publicar] (D6) o en [Cancelar] (D7, destructivo).
  - Tras publicar/descartar: el botón queda deshabilitado, así que el foco va al `Alert` de resultado (`focusOnMount`, `tabIndex=-1`); no se pierde en `body`.
  - Concurrencia: foco en el `Alert` warning.
  - Cancelar: foco vuelve al botón que abrió.
  - P6: tras guardar, al `Alert`; tras eliminar, al `h2` de la lista; al cerrar D8/D9 sin cambios, al botón que lo abrió.
- **Anuncios:** un único `role="status"` por página; frases completas con contexto ("Borrador: 1 cambio sin publicar", nunca "1" suelto). El contador de B1 **no** es región viva propia (se anuncia dentro del mensaje de cada acción).
- **Teclado:** B1 y P6 siguen el orden visual (encabezado → filtros → B1 → avisos → grilla → leyenda). Los atajos de la grilla no cambian. Control segmentado = radios nativos (flechas). Selector de año = enlaces (Tab).
- **Etiquetas:** "Publicar (3)" tiene nombre accesible "Publicar 3 cambios" † (`aria-label` que **empieza** por el texto visible, 2.5.3); acciones de fila de P6 con el nombre del feriado; `fieldset`/`legend` en redondeo; contador del nombre asociado por `aria-describedby`.
- **Objetivos táctiles:** ≥ 44 × 44 px en móvil (botones de B1, opciones de redondeo, años, acciones de fila de P6); en escritorio ≥ 32 px para secundarios. Pestañas de día 46 × 60 px.
- **Zoom 200 % y reflow a 320 px:** B1 se apila (insignia, botones a ancho completo); el `th` de feriado y las insignias envuelven en lugar de recortarse; "Antes: …" envuelve; ningún texto con alto fijo. La grilla sigue cambiando a vista por día por debajo de 1024 px CSS.
- **Movimiento:** sin animaciones nuevas; `transition-colors` y reduced-motion global.
- **Verificación:** axe sin fallos críticos ni serios en calendario (con borrador, feriado y salidas), P6, D4, D6-D9, Asistencia y `/marcar`, a 360 y 1280 px, claro y oscuro; zoom 200 %; reflow 320 px.

---

## 7. Responsive

| Ancho | Comportamiento |
|---|---|
| 320 – 399 px | B1: insignia en su renglón; "Publicar (N)" a ancho completo y "Más acciones" debajo. Redondeo en 2 × 2. P6: acciones de fila en segunda fila. |
| 400 – 639 px | B1: "Publicar (N)" `flex-1` + "Más acciones" en una fila. Redondeo en una fila de 4. Diálogos como hoja inferior. |
| 640 – 1023 px | Igual que el anterior; diálogos centrados de 480 px; P6 con acciones en la misma fila. |
| ≥ 1024 px | Encabezado con acciones de configuración ([A]); B1 en una fila (insignia a la izquierda, 4 botones a la derecha, envuelve si no cabe); grilla con `th` de feriado. |
| ≥ 1280 px | B1 y grilla sin envolver con nombres de feriado cortos; nombres largos envuelven en el `th`. |

La semana, la sucursal, el día (móvil) y el año de P6 quedan en la URL.

---

## 8. Necesidades de datos para el arquitecto

Sin endpoints. Todo filtrado por empresa y, para [S], por su sucursal.

**P1 Calendario (además de lo de `docs/ux/turnos.md` 8):**
- Por celda: turno del **borrador** y turno **publicado** (plantilla, nombre, inicio, fin, +1 día, horas) o su ausencia, y si difiere (cambio sin publicar). El estado de asistencia y los totales de H11 según la spec (estado con lo publicado; horas programadas con el borrador).
- N de la semana y sucursal; desglose de N para el rol (cuántos publicables/descartables por [S] y cuántos de días pasados).
- Una versión o marca de la semana para detectar concurrencia al publicar o descartar.
- Semanas de hoy en adelante de la misma sucursal con cambios sin publicar: lunes y número de cambios.
- Por turno de hoy/pasado: hora de la salida asociada, si es pendiente o diferida, minutos de salida anticipada (o nada si no aplica); horas trabajadas en minutos (o el motivo "Falta la salida"/"Falta la entrada"), y el redondeo con el que se calcularon.
- Feriados de las 7 fechas de la semana: fecha y nombre.
- Tolerancia vigente y redondeo vigente (para la barra y D4); permisos: publicar, descartar, publicar días pasados, gestionar feriados, configurar.
- Respuesta de publicar/descartar: resultado, número publicado/descartado, número no publicado por ser de días pasados, error tipado (concurrencia con el N nuevo, sin permiso, otro).
- Respuesta de cada edición de celda: el N nuevo de la semana (para B1 y el anuncio).

**P5 Asistencia:** por cada fila de salida, si es salida asociada con salida anticipada y sus minutos.

**P6 Feriados:** año en curso (America/Santo_Domingo); feriados del año pedido (id, fecha, nombre) ordenados; errores por campo tipados (fecha vacía, inválida, repetida con su fecha; nombre vacío, largo); resultado de crear, editar y eliminar.

**D4:** tolerancia y redondeo vigentes; valores permitidos (0, 5, 10, 15).

**P3 `/marcar`:** feriados de la empresa en las dos semanas (fecha y nombre); turnos **publicados** solamente.

---

## 9. Trazabilidad (ui-ux-pro-max)

Script: `/root/.claude/plugins/synced/.../ui-ux-pro-max/.claude/skills/ui-ux-pro-max/scripts/search.py`, intérprete `python3`. No se ejecutó `--design-system` ni `--persist`: el `MASTER.md` y el override de Turnos ya existen y se respetan; el override se actualizó a mano (sin `--force`).

| # | Comando | Resultado | Decisión |
|---|---|---|---|
| 1 | `"draft unsaved changes indicator" --domain ux` | Focus States, Easing, Cancellable transitions | Fuera de tema. Reintento en 2. |
| 2 | `"unsaved changes warning" --domain ux` | Easing, Cancellable transitions, Chip Collection Reflow | **Fallback sin coincidencia** para el patrón de borrador; se toma solo "Chip Collection Reflow" (insignias que envuelven). El patrón "Sin publicar" sale de la spec + regla "no solo color" (#9). |
| 3 | `"publish confirmation dialog count" --domain ux` | Confirmation Messages; Confirmation Dialogs; Contextual Live Badge Updates | **Aplicado**: D6 con el número y alcance; mensaje de éxito; contador anunciado en frase completa, sin región viva propia. |
| 4 | `"concurrent edit conflict" --domain ux` | Gesture Conflicts (móvil) | Fuera de tema. Reintento en 5. |
| 5 | `"error recovery path" --domain ux` | Error Recovery; Error Messages (`role=alert`); Error Placement | **Aplicado**: "Revisa y vuelve a publicar" con la grilla ya actualizada; Alerts con rol; errores de D8 junto al campo. |
| 6 | `"disabled button reason" --domain ux` | Back Button; Disabled States ("opacity-50") | Se toma "indicar claramente"; **se descarta** `opacity-50` (anti-patrón del MASTER) y se mantiene el motivo visible bajo el botón. |
| 7 | `"badge chip label wraps" --domain ux` | Compact Label Overflow: no envolver una etiqueta compacta | **Conflicto** con el override (las insignias de la celda envuelven en 112 px). Se mantiene el override: en 112 px y con zoom 200 % envolver es preferible a recortar (#15). |
| 8 | `"segmented control radio group" --domain ux` | Auto-rotating controls, Cancellable transitions, Keyboard Navigation | Fuera de tema. Reintento en 9. |
| 9 | `"radio options single choice" --domain ux` | Dragging Movements | **Fallback sin coincidencia**: redondeo con radios nativos estilo segmentado (patrón de Stitch) y teclado nativo. |
| 10 | `"date input form validation" --domain ux` | Date Formatting; Input Types; Input Labels | **Aplicado**: `type="date"`, etiqueta visible, fecha DD/MM/AAAA sin ambigüedad. |
| 11 | `"delete confirmation list item" --domain ux` | Confirmation Messages; Confirmation Dialogs | **Aplicado**: D7 y D9 con confirmación; mensajes de éxito. |
| 12 | `"calendar holiday flag" --domain icons` | flag, calendar (Phosphor) | Semántica tomada → lucide `Flag`. Phosphor descartado (ADR 001). |
| 13 | `"send publish logout exit" --domain icons` | sign-out, share, paper-plane-tilt (Phosphor) | → lucide `LogOut` (salida anticipada) y `Send` (publicar). |
| 14 | `"live badge count screen reader" --domain ux` | Contextual Live Badge Updates | **Aplicado**: "Borrador: N cambios sin publicar" dentro del anuncio de cada acción. |
| 15 | `"dashed border pattern meaning" --domain ux` | 0 resultados | Reintento en 16. |
| 16 | `"border style indicator only" --domain ux` | Color Only: no "solo borde" | **Aplicado**: borde discontinuo como refuerzo, siempre con texto. |
| 17 | `"server actions useActionState pending" --stack nextjs` | Server Actions; `updateTag`; validar en la acción | Informativo para el arquitecto (publicar/descartar/feriados con autorización en la acción). |
| 18 | `"fixed bottom action bar" --domain ux` | Fixed Positioning; Sticky Navigation | **Aplicado**: B1 no es fija en móvil (ya hay barra inferior fija; evitar apilar fijos). |
| 19 | `"focus management after submit" --domain ux` | Submit Feedback; Z-index; Focus Appearance (AAA) | **Aplicado**: cargando → éxito/error; foco al `Alert` cuando el botón queda deshabilitado. |
| 20 | `"reflow zoom 320" --domain ux` | Text Reflow and Spacing; Chip Collection Reflow | **Aplicado**: sin alturas fijas en `th`, insignias y B1; apilado a 320 px. |
| 21 | `"empty state action" --domain ux` | Empty States | **Aplicado**: "No hay feriados registrados en 2027" + "Agregar feriado". |
| 22 | `"status color not only" --domain ux` | Color Only | **Aplicado** en todas las marcas nuevas. |
| 23 | `"edit pencil draft" --domain icons` | pencil-simple (Phosphor) | → lucide `PencilLine` (borrador) y `Pencil` (editar). |
| 24 | `"undo revert discard" --domain icons` | arrow-counter-clockwise, trash (Phosphor) | → lucide `Undo2` (descartar) y `Trash2` (eliminar). |

---

## 10. Preguntas abiertas de UX (★ = recomendación)

1. **Acción principal del calendario.** ★ "Publicar (N)" pasa a ser la única `primary` en la barra de semana B1; "Aplicar plantilla" pasa a `secondary` (y en móvil a "Más acciones") y Plantillas/Feriados/Ajustes quedan en el encabezado solo para [A]. · Mantener "Aplicar plantilla" como principal y "Publicar" como secundaria.
2. **Dónde vive la gestión de feriados.** ★ `/admin/turnos/feriados`, enlazada desde Turnos (la spec dice "sección Feriados de Turnos"); Configuración sigue en "Próximamente". · Activar ya `/admin/configuracion` con Feriados y Ajustes (como Stitch).
3. **Qué muestra la ficha cuando el turno de hoy cambió sin publicar.** ★ La ficha muestra lo publicado con su estado y debajo "Sin publicar: Vespertino …" (caso D); en días futuros muestra el borrador con "Antes: …" (casos A-C). · Mostrar siempre el borrador y el publicado como "Antes: …", también hoy.
4. **Texto visible de las marcas de la salida.** Con entrada y salida pendientes, la ficha mostraría dos "Pendiente". ★ Mantener "Pendiente"/"Diferido" (texto de la spec) agrupadas junto a "Salió N min antes", y diferenciar solo en el nombre accesible. · Texto visible "Salida pendiente" / "Salida diferida".
5. **Supervisor con cambios de días pasados.** ★ D6 y D7 avisan antes de confirmar cuántos no se publicarán/descartarán, y si solo quedan cambios pasados el botón queda deshabilitado con el motivo. · Dejar el botón activo y solo informar en el mensaje final (como dice la spec).
6. **Concurrencia al descartar** (la spec solo la define al publicar). ★ Mismo comportamiento que publicar: no se descarta nada y se avisa con el N nuevo. · Descartar lo que haya en ese momento, sin comparar.
7. **Lista de cambios en D6.** ★ No en esta entrega: D6 solo con el número y el alcance (publicar en ≤ 30 s). · Desplegable "Ver cambios (3)" con empleado, día, antes y después.
8. **Indicador "todo publicado".** Con N = 0 la spec solo pide el botón deshabilitado con "No hay cambios sin publicar". ★ No añadir otra etiqueta ("Publicada"). · Mostrar una insignia `success` "Publicada".
9. **`/marcar` con feriados.** ★ Si las dos semanas no tienen turnos pero hay feriados, mostrar la lista con los feriados en vez del vacío; si los feriados fallan, mostrar los turnos sin aviso extra. · Mantener el vacío actual y avisar "No pudimos cargar los feriados".
10. **Tarjeta "Tu turno de hoy" en día feriado.** ★ No en esta entrega (H19 solo pide "Ver mis turnos" y se protege la regla de 360 × 640). · Añadir "Hoy es feriado: Navidad" en la tarjeta.
11. **Aviso de otras semanas (H22) descartable.** ★ No descartable: desaparece solo al publicar esas semanas. · Botón "Ocultar" hasta la próxima visita.

---

Diseño UX listo para el arquitecto
