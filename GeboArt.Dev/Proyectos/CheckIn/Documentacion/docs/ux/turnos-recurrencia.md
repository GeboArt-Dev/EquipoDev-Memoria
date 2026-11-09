# UX: Asignación de turnos por contrato y horario base del colaborador

Fecha: 2026-10-16 · Autor: Diseñador UI/UX · Spec: `docs/specs/turnos-recurrencia.md`
Design system: `design-system/checkin/MASTER.md` + override `design-system/checkin/pages/turnos.md`
Stack: Next.js 16.4 + React 19.3 + Tailwind CSS v4 (`@theme inline`) + `lucide-react` 1.55.

---

## 1. Historias cubiertas

Referencia a historias de usuario en `docs/specs/turnos-recurrencia.md`:

| Historia | MoSCoW | Dónde se resuelve en UI/UX |
|---|---|---|
| **H1: Diálogo "Aplicar plantilla" contractual** | Must | **Diálogo D3 rediseñado**: asignación de plantilla al contrato del colaborador a partir de la semana seleccionada, checkbox accesible "Por tiempo indefinido" (activo por defecto), campo condicional de fecha de término de contrato y micro-copia explicativa de precedencia. |
| **H2: Proyección automática en calendario** | Must | **Grilla y vista móvil de Turnos**: visualización sin fricción en cualquier semana futura según días sugeridos de la plantilla contratada, indicador de finalización si el contrato venció, y preservación de semanas previas al inicio de vigencia. |
| **H3: Excepciones operativas prioritarias** | Must | **Detalle de celda M1 y cuadrícula**: distinción visual sutil entre turno base proyectado y excepción manual puntual (cambio de turno o día libre) con prevalencia absoluta sobre el contrato base. |
| **H4: Coherencia en marcaje y "Tu turno de hoy"** | Must | **Pantalla `/marcar`**: tarjeta "Tu turno de hoy" consume el horario efectivo de la fecha evaluando en orden: excepción puntual > turno contractual base vigente > sin turno (si venció contrato o es día libre). |
| **H5: Horario contractual en `/admin/empleados`** | Must | **Ficha y fila de empleado en `/admin/empleados`**: bloque visible con plantilla base asignada, días laborables y período de vigencia (indefinido o fecha de término). |
| **H6: Segregación por sucursal** | Should | **Diálogo D3**: lista de colaboradores restringida automáticamente a empleados activos de la sucursal del supervisor autenticado; sin acceso a otras sedes. |
| **H7: Reversión de excepción manual** | Could | **Detalle de celda M1**: acción explícita "Restablecer a turno contractual" cuando una celda posee una excepción puntual, eliminando la sobreescritura y restaurando la proyección base. |
| **H8: Casos no soportados** | Won't | Sin esquemas rotativos 4x2/6x1 dinámicos ni ciclos alternos quincenales fuera de plantilla fija en esta iteración. |

---

## 2. Flujos de usuario mobile-first

Los flujos están diseñados con prioridad absoluta para pantallas móviles (viewport base `< 640px`), presentando los diálogos y menús de celda como hojas modales inferiores (`bottom sheets`) de fácil interacción táctil a una mano, adaptándose progresivamente a modales centrados y popovers anclados en tabletas y escritorio.

### F1: Asignación de horario base indefinido a colaboradores (H1, H6)

1. **Punto de partida**: El usuario (ADMIN, HR o SUPERVISOR) se encuentra en `/admin/turnos` en la semana activa (ej. lunes 19/10/2026).
2. **Apertura de D3**: Pulsa el botón "Aplicar plantilla" en la barra de herramientas de turnos.
3. **Despliegue del diálogo D3**: Se abre la hoja modal inferior. El foco inicial se sitúa en el selector desplegable de plantilla (`Select` con `data-autofocus`).
4. **Selección de plantilla**: Elige la plantilla (ej. "Matutino · 08:00 a. m. - 05:00 p. m. · Lun a Vie"). Al seleccionarse, se reconocen sus días laborables sugeridos `[L, M, M, J, V]`.
5. **Selección de colaboradores**:
   - Pulsa "Seleccionar todos (N)" o marca individualmente a uno o varios colaboradores en la lista táctil (objetivos de ≥ 44 px).
   - Para SUPERVISOR, la lista muestra únicamente empleados activos de su sucursal.
6. **Vigencia del horario de contrato**:
   - El sistema muestra: *"A partir de: Semana del 19 al 25/10/2026 (Semana en curso)"*.
   - La casilla accesible `[✓] Por tiempo indefinido` se encuentra activada por defecto, acompañada de la píldora informativa *"Continuo"*.
   - El campo "Fecha de término de contrato" permanece oculto.
7. **Micro-copia contractual de respaldo**:
   > *"El turno se asignará en los días laborables del contrato [L, M, M, J, V] de forma indefinida. Los cambios puntuales en celdas individuales tendrán prioridad sobre este horario base."*
8. **Confirmación**: Pulsa el botón primario "Guardar horario de contrato" (o "Aplicar a 3 empleados").
9. **Estado de procesamiento**: El botón pasa a `loading` mostrando un spinner animado y el texto *"Guardando horario base…"*, bloqueando reenvíos (`aria-busy="true"`).
10. **Finalización y retroalimentación**: El diálogo D3 se cierra, el calendario se actualiza mostrando de inmediato los turnos en los días correspondientes, y el sintetizador anuncia mediante `aria-live`: *"Horario contractual guardado para 3 empleados a partir del 19/10/2026"*.

#### Camino de error en F1:
- Si no se ha elegido plantilla o ningún colaborador está marcado, el botón primario permanece deshabilitado y se muestra el motivo debajo vinculado con `aria-describedby="aplicar-motivo"`: *"Elige una plantilla de turno"* o *"Selecciona al menos un empleado"*.
- Si la plantilla no tiene días laborables definidos, se muestra el aviso de error: *"Esta plantilla no tiene días sugeridos configurados"*.

---

### F2: Asignación de horario con fecha de término de contrato (H1, H2)

1. **Apertura y selección**: El usuario abre D3 y selecciona la plantilla y colaboradores como en F1.
2. **Desactivación de tiempo indefinido**: El usuario desmarca la casilla `[ ] Por tiempo indefinido`.
3. **Revelación progresiva del campo condicional**:
   - Aparece suavemente el campo interactivo `<input type="date">` nativo accesible:
     - Etiqueta visible: *"Fecha de término de contrato"*.
     - Texto de ayuda (`hint`): *"El horario se proyectará hasta esta fecha inclusive."*
     - Atributo accesible `min`: Fecha del lunes de la semana seleccionada (ej. `2026-10-19`).
4. **Ingreso y validación de fecha**:
   - El usuario ingresa la fecha (ej. `2026-11-15`).
   - La micro-copia contractual se actualiza dinámicamente:
     > *"El turno se asignará en los días laborables del contrato [L, M, M, J, V] hasta el 15/11/2026. Los cambios puntuales en celdas individuales tendrán prioridad sobre este horario base."*
5. **Confirmación**: Pulsa "Guardar horario de contrato".
6. **Resultado en calendario**:
   - En las semanas comprendidas entre el 19/10/2026 y el 15/11/2026, los turnos se proyectan de lunes a viernes.
   - A partir del lunes 16/11/2026, las celdas del colaborador aparecen como "Libre" y en su fila se exhibe el indicador: *"Contrato finalizado el 15/11/2026"*.

#### Camino de error en F2:
- **Fecha anterior al inicio de vigencia**: Si el usuario digita una fecha previa al inicio de la semana (ej. `2026-10-15`):
  - El campo adopta borde `border-error`.
  - Aparece el mensaje de error con `role="alert"`: *"La fecha de término de contrato debe ser igual o posterior al inicio de la semana seleccionada"*.
  - El botón primario se deshabilita impidiendo el envío.

---

### F3: Registro y reversión de excepciones puntuales en celda M1 (H3, H7)

1. **Punto de partida**: En la grilla del calendario, Ana Gómez tiene proyectado el turno contractual "Matutino" el miércoles 28/10/2026.
2. **Apertura de menú de celda M1**: El supervisor pulsa la celda del miércoles 28/10/2026.
3. **Inspección de origen**:
   - La cabecera del menú M1 muestra el nombre y fecha.
   - En el bloque de turno se muestra la insignia sutil: `FileText` *"Horario contractual base"*.
4. **Registro de excepción puntual**:
   - El supervisor pulsa "Cambiar plantilla (excepción puntual)" y selecciona "Vespertino" (o pulsa "Dar libre").
   - La celda se actualiza en pantalla registrando la excepción para el 28/10/2026.
   - El resto de días de la semana y las semanas futuras de Ana Gómez continúan proyectando "Matutino".
5. **Reversión de la excepción puntual (H7)**:
   - Días después, el supervisor vuelve a abrir la celda del miércoles 28/10/2026.
   - M1 muestra la insignia: `PencilLine` *"Excepción puntual"* y la nota: *"Horario contractual base: Matutino (08:00 a. m. - 05:00 p. m.)"*.
   - Aparece la acción secundaria: *"Restablecer a turno contractual"* con ícono `RotateCcw`.
   - Al pulsarla, se elimina la excepción puntual y la celda vuelve a proyectar el turno "Matutino" del contrato base inmediatamente.

---

### F4: Consulta de asistencia en `/marcar` bajo horario contractual (H4)

1. **Acceso del colaborador**: El colaborador ingresa a `/marcar`.
2. **Evaluación automática del turno**:
   - Si para la fecha actual existe una excepción puntual registrada en el calendario, la tarjeta "Tu turno de hoy" muestra el horario de dicha excepción.
   - Si no existe excepción pero el colaborador tiene contrato base vigente y hoy es uno de sus días laborables (`weekdays`), "Tu turno de hoy" muestra el turno contratado (ej. "Matutino · 08:00 a. m. - 05:00 p. m.").
   - Si el contrato ya finalizó o hoy es día no laborable según la plantilla, muestra: *"Sin turno programado para hoy"*.
3. **Marcaje**: La validación de puntualidad y tolerancia de tardanza se ejecuta en estricta conformidad con el turno resultante.

---

### F5: Auditoría y consulta en `/admin/empleados` (H5)

1. **Acceso a nómina de colaboradores**: El usuario con rol ADMIN o HR accede a `/admin/empleados`.
2. **Visualización en lista/tarjeta de empleado**:
   - Cada colaborador muestra en su bloque de información laboral la sección *"Horario contractual"*:
     - **Caso indefinido**: `CalendarClock` *"Matutino (Lun a Vie, 08:00 a. m. - 05:00 p. m.) · Desde 19/10/2026 (Indefinido)"*.
     - **Caso a término**: `CalendarClock` *"Operativo General · Vigencia: 19/10/2026 hasta 15/11/2026"*.
     - **Caso contrato finalizado**: Badge `warning` con `AlertTriangle` *"Horario contractual finalizado el 15/11/2026"*.
     - **Caso sin contrato base**: Texto atenuado `text-muted` *"Sin horario contractual base asignado"*.
3. **Acceso directo a actualización**: Al expandir la edición de la fila del colaborador, un enlace accesible *"Modificar horario contractual en Turnos"* redirige directamente al planificador semanal con el diálogo D3 preconfigurado.

---

## 3. Pantallas y componentes (Estructura jerárquica mobile-first)

### 3.1 Diálogo D3 Rediseñado: `ApplyTemplateDialog`

El diálogo opera como hoja modal inferior (`bottom sheet`) en dispositivos móviles (< 640 px) y como modal centrado de 540 px en resoluciones mayores.

#### Diagrama de jerarquía visual (Mobile-First):

```
┌─────────────────────────────────────────────────────────────┐
│ [Barra de arrastre táctil / safe-area top]                  │
│ ┌─────────────────────────────────────────────────────────┐ │
│ │ Aplicar plantilla de contrato                 [X Cerrar]│ │
│ └─────────────────────────────────────────────────────────┘ │
│ [Área scrollable con overflow-y-auto fluido]:               │
│                                                             │
│ 1. Selector de Plantilla (Field + Select)                   │
│    Etiqueta: Plantilla de turno                             │
│    [ Matutino · 08:00 a. m. - 05:00 p. m. · Lun a Vie   ▼ ] │
│                                                             │
│ 2. Selector de Colaboradores (Fieldset)                     │
│    Legend: Colaboradores                                    │
│    [✓] Seleccionar todos (5)                                │
│    ┌──────────────────────────────────────────────────────┐ │
│    │ [✓] Carlos Santana · Sucursal Piantini               │ │
│    │ [✓] Ana Gómez · Sucursal Piantini                    │ │
│    │ [✓] Luis Fernández · Sucursal Piantini               │ │
│    │ [ ] María Reyes · Sucursal Piantini                  │ │
│    └──────────────────────────────────────────────────────┘ │
│                                                             │
│ 3. Vigencia del turno / Horario de contrato (Fieldset)       │
│    Legend: Vigencia del horario de contrato                 │
│    ┌──────────────────────────────────────────────────────┐ │
│    │ Inicio: A partir de la semana del 19 al 25/10/2026   │ │
│    │                                                      │ │
│    │ [✓] Por tiempo indefinido            [Continuo]      │ │
│    │     Aplica de forma continua a todas las semanas     │ │
│    │                                                      │ │
│    │ (Si se desmarca, se revela condicionalmente):        │ │
│    │ Fecha de término de contrato                         │ │
│    │ [ AAAA-MM-DD                              📅 ]       │ │
│    │ El horario se proyectará hasta esta fecha inclusive. │ │
│    └──────────────────────────────────────────────────────┘ │
│                                                             │
│ 4. Micro-copia contractual de claridad                      │
│    ┌──────────────────────────────────────────────────────┐ │
│    │ [Icono CalendarClock]                                │ │
│    │ El turno se asignará en los días laborables del      │ │
│    │ contrato [Lun, Mar, Mié, Jue, Vie] de forma          │ │
│    │ indefinida (o hasta la fecha de término).            │ │
│    │ Los cambios puntuales en celdas individuales tendrán │ │
│    │ prioridad sobre este horario base.                   │ │
│    └──────────────────────────────────────────────────────┘ │
│                                                             │
│ [Pie fijo accesible con safe-area-inset-bottom]:            │
│ ┌─────────────────────────────────────────────────────────┐ │
│ │ [ Botón Primario: Guardar horario de contrato         ] │ │
│ │ [ Botón Secundario: Cancelar                          ] │ │
│ │ (Texto de motivo si el botón está deshabilitado)        │ │
│ └─────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────┘
```

#### Especificación de componentes interactivos de D3:

1. **Selector de Plantilla (`Select`)**:
   - `Field` con etiqueta visible `Plantilla de turno`.
   - Opciones con formato `tabular-nums`: `{nombre} · {inicio} - {fin} · {días sugeridos}`.
   - Atributo `data-autofocus` para recibir el foco al abrirse.

2. **Lista de Colaboradores con Selección Táctil**:
   - Contenedor con `max-h-[36dvh] divide-y divide-border overflow-y-auto rounded-md border border-border bg-surface`.
   - Fila de colaborador en `<label className="flex min-h-11 items-center gap-3 px-3 cursor-pointer hover:bg-surface-muted">`.
   - Checkbox nativo: `<input type="checkbox" className="size-5 accent-[var(--brand)]">`.

3. **Sección de Vigencia Contractual**:
   - Contenedor destacado: `rounded-md border border-border bg-surface p-3 space-y-3`.
   - Fecha de inicio fija:
     `<p className="text-sm font-semibold text-fg">A partir de: <span className="tabular-nums font-normal text-muted">Semana del {weekRangeCompact(view.monday)}</span></p>`
   - Casilla de tiempo indefinido:
     - `<label className="flex min-h-11 items-center gap-3 cursor-pointer font-semibold text-fg">`
     - `<input type="checkbox" className="size-5 accent-[var(--brand)]" checked={indefinite} onChange={...} />`
     - Texto: *"Por tiempo indefinido"* + `Badge tone="neutral" size="sm"` con texto *"Continuo"*.
     - Texto secundario de ayuda: *"Aplica de forma continua a todas las semanas."*
   - Subcampo condicional de Fecha de término (`UntilDateField`):
     - Se renderiza únicamente cuando `!indefinite`.
     - Control `<input type="date">` nativo accesible (`Input`) con `className="tabular-nums min-h-11"`.
     - Atributo `min` fijado en `formatDateISO(view.monday)`.
     - Error inline con `role="alert"` y `aria-describedby` si la fecha no cumple el criterio.

4. **Callout de Micro-copia**:
   - `div className="flex items-start gap-3 rounded-md border border-border bg-surface-muted p-3 text-sm"`
   - Ícono `CalendarClock` (`size-5 text-brand shrink-0 mt-0.5`, `aria-hidden="true"`).
   - Micro-copia literal y explícita para evitar errores de interpretación por parte del supervisor.

5. **Botones de acción**:
   - Botón Primario: `Button variant="primary" loading={pending}` con texto:
     `selected.size > 0 ? "Guardar horario para " + selected.size + " empleados" : "Guardar horario de contrato"`.
   - Botón Secundario: `Button variant="secondary"` "Cancelar".

---

### 3.2 Visualización en el Calendario y Menú de Celda M1

#### A. Ficha de turno en la grilla (`ShiftChip`):
- Los turnos proyectados por contrato conservan el estilo pulcro de Stitch / Swiss Minimalism: `rounded-md bg-brand-soft p-1.5`.
- Las celdas que poseen una **excepción manual puntual** se distinguen mediante un distintivo discreto:
  - Insignia compacta: `CompactBadge` con ícono `PencilLine` y texto *"Excepción"* (o borde sutil de 1 px `--border-input`).
  - Esto garantiza que el supervisor identifique a simple vista qué turnos son regulares del contrato y cuáles fueron cambiados a mano sin romper la sobriedad visual.

#### B. Menú de Celda M1 (`CellMenu`):
- Modal inferior en móvil / Popover de 320 px en escritorio.
- **Bloque de información de origen**:
  - Si es turno proyectado por contrato base:
    - Insignia sutil: `CompactBadge` con ícono `FileText` y texto *"Horario contractual base"*.
    - Texto secundario: *"Asignado por contrato continuo"*.
  - Si es una excepción puntual:
    - Insignia: `CompactBadge` con tono `warning` o `info` e ícono `PencilLine` y texto *"Excepción puntual"*.
    - Texto informativo: *"Modificado para esta fecha. Horario base: {plantillaContrato}"*.
- **Acciones disponibles en M1**:
  - *"Cambiar plantilla (excepción puntual)"*: Abre el selector de plantillas para alterar el turno de ese día.
  - *"Dar libre (excepción puntual)"*: Asigna día libre manual conservando el contrato intacto.
  - *"Restablecer a turno contractual"* (H7): Botón con ícono `RotateCcw` visible únicamente si existe una excepción manual. Al pulsarlo, elimina la excepción y restablece la proyección base del contrato.

---

### 3.3 Visualización en `/admin/empleados` (H5)

#### Fila de colaborador (`EmployeeRow`):
- En el bloque descriptivo del empleado (junto al código y la sucursal):
  ```tsx
  <div className="flex flex-wrap items-center gap-2 text-sm text-muted">
    <CalendarClock aria-hidden="true" className="size-4 shrink-0 text-brand" />
    <span>Horario contractual: <strong className="text-fg">{contractTemplateName}</strong></span>
    <span className="tabular-nums">({weekdaysShort} · {timeRange})</span>
    <span>·</span>
    <span className="tabular-nums font-medium text-fg">{contractValidityText}</span>
  </div>
  ```
  - Si es indefinido: *"Desde 19/10/2026 (Tiempo indefinido)"*.
  - Si tiene término: *"19/10/2026 hasta 15/11/2026"*.
  - Si finalizó: `<Badge tone="warning" icon={AlertTriangle}>Contrato finalizado el 15/11/2026</Badge>`.
  - Si no tiene contrato base: `<span className="text-muted">Sin horario contractual asignado</span>`.

---

## 4. Estados de UI

### 4.1 Diálogo D3 ("Aplicar plantilla")

| Estado | Comportamiento e Indicación Visual |
|---|---|
| **Carga inicial** | El modal se despliega de forma instantánea. Se leen plantillas y empleados del estado local en memoria (`WeekView`). |
| **Vacío: sin plantillas** | Selector de plantillas deshabilitado con la opción *"No hay plantillas creadas"*. Botón de acción bloqueado con mensaje: *"Pide a administración o RRHH que creen las plantillas"*. |
| **Vacío: sin colaboradores** | Lista de empleados vacía con mensaje centrado `text-sm text-muted`: *"No hay empleados activos en esta sucursal"*. Botón bloqueado. |
| **Incompleto (sin selección)** | Botón de guardado deshabilitado. Texto inferior explicativo: *"Elige una plantilla de turno"* o *"Selecciona al menos un empleado"*. |
| **Tiempo indefinido activo** | Checkbox `[✓]` marcado. Campo de fecha de término oculto. Píldora de badge *"Continuo"* visible. |
| **Tiempo indefinido desmarcado** | Checkbox desmarcado. Se revela de inmediato el campo de fecha de término con `data-autofocus`. |
| **Error en fecha de término (< semana activa)** | Borde del control `border-error`, texto de error en rojo bajo el campo: *"La fecha de término de contrato debe ser igual o posterior al inicio de la semana seleccionada"*. Botón deshabilitado. |
| **Carga en progreso (`loading`)** | Botón primario deshabilitado con spinner giratorio `Spinner` y texto: *"Guardando horario base…"*. Controles deshabilitados temporalmente. Modal bloquea pulsaciones de fondo (`backdrop`). |
| **Error de red o servidor** | Alerta `Alert tone="error"` visible al tope del diálogo: *"No se pudo guardar el horario contractual. Revisa tu conexión e inténtalo de nuevo."* Se preservan las selecciones realizadas. |
| **Éxito** | Cierre de D3, actualización optimista inmediata de la grilla de turnos y anuncio sonoro/lector de pantalla vía `aria-live="polite"`. |

### 4.2 Celda del Calendario y Menú M1

| Estado | Comportamiento e Indicación Visual |
|---|---|
| **Turno proyectado por contrato** | Ficha limpia en `bg-brand-soft`. En M1: insignia *"Horario contractual base"*. |
| **Excepción manual registrada** | Ficha con pequeña insignia o ícono `PencilLine` *"Excepción"*. En M1: botón visible *"Restablecer a turno contractual"*. |
| **Celda libre por excepción** | Celda con borde discontinuo, texto *"Libre · Excepción puntual"*. En M1: botón para restaurar turno base. |
| **Contrato vencido en fecha futura** | Celda vacía *"Libre"*. En M1 o cabecera: texto informativo *"Contrato finalizado el DD/MM/AAAA"*. |
| **Semana previa al inicio de contrato** | Celda muestra exclusivamente los turnos asignados manualmente en dicha semana anterior, sin proyectar el nuevo contrato. |

---

## 5. Design system aplicado

Rutas de diseño:
- `design-system/checkin/MASTER.md`
- Override de pantalla: `design-system/checkin/pages/turnos.md`

### Tokens y clases Tailwind CSS v4 aplicadas:

| Token / Elemento | Clase Semántica Tailwind | Valor Claro / Oscuro | Uso y justificación |
|---|---|---|---|
| `--bg` | `bg-bg` | `#F7F7FA` / `#101218` | Fondo general de página. |
| `--surface` | `bg-surface` | `#FFFFFF` / `#1A1D26` | Fondo del modal D3, tarjeta de empleados y popover M1. |
| `--surface-muted` | `bg-surface-muted` | `#EEF0F4` / `#232733` | Fondo de callout informativo de micro-copia y hover en listas. |
| `--fg` | `text-fg` | `#16181D` / `#ECEDF2` | Texto principal, nombres y etiquetas de controles. |
| `--muted` | `text-muted` | `#5B6070` / `#A3A8B8` | Ayudas contextuales, fechas secundarias y motivos deshabilitados. |
| `--border` | `border-border` | `#E3E5EB` / `#2C3040` | Separadores entre opciones y listas. |
| `--input` | `border-input` | `#7D8294` / `#6B7085` | Borde de inputs nativos, selectores y celdas libres (contraste ≥ 3:1). |
| `--brand` | `bg-brand` / `text-brand` | `#4C3BCF` / `#9D8FFF` | Botón primario, acento de checkboxes y enlaces interactivos. |
| `--brand-soft` | `bg-brand-soft` | `#EDEBFB` / `#262145` | Fichas de turno en cuadrícula y detalles de cabecera. |
| `--ring` | `outline-ring` | `= --brand` | Indicador de foco `:focus-visible` de 2 px. |
| `tabular-nums` | `tabular-nums` | Tipografía tabular | **Obligatorio** en horas (`08:00 a. m.`), fechas (`19/10/2026`) y totales. |
| Radios de borde | `rounded-md`, `rounded-lg` | 10 px / 16 px | Controles y modales. En móvil inferior: `rounded-t-xl`. |
| Íconos lucide | `lucide-react` | `CalendarClock`, `Calendar`, `RotateCcw`, `FileText`, `PencilLine`, `Check`, `AlertTriangle`, `X` | Estilo Swiss sobrio, siempre con `aria-hidden="true"` al acompañar texto. |

---

## 6. Checklist de accesibilidad WCAG 2.1 AA

- [x] **Contraste de texto ≥ 4.5:1**:
  - `text-fg` sobre `bg-surface`: contraste > 12:1 en claro y oscuro.
  - `text-muted` sobre `bg-surface`: contraste ≥ 4.5:1 verificado en `contrast.test.ts`.
  - Texto de error `text-error` sobre `bg-surface`: contraste ≥ 4.5:1.
  - Texto de micro-copia sobre `bg-surface-muted`: contraste ≥ 5.7:1 en claro y ≥ 6.3:1 en oscuro.
- [x] **Contraste de controles no textuales ≥ 3:1**:
  - Bordes de campo interactivo `border-input` contra el fondo: contraste ≥ 3:1.
  - Checkbox activo `accent-[var(--brand)]`: contraste ≥ 3:1.
  - Anillo de foco `:focus-visible` (`--ring`): contraste ≥ 3:1.
- [x] **Áreas táctiles mínimas ≥ 44 × 44 px**:
  - Todas las filas de selección de colaboradores tienen altura mínima de 44 px (`min-h-11`).
  - La casilla accesible "Por tiempo indefinido" cuenta con objetivo táctil de 44 px (`min-h-11`).
  - El campo de fecha nativo `<input type="date">` dispone de altura mínima de 44 px (`min-h-11`).
  - Botón de cierre modal `[X]` mide 44 × 44 px (`size-11`).
  - Botones de acción "Guardar horario de contrato" y "Cancelar" tienen altura mínima de 44 px.
- [x] **Indicadores de foco visible**:
  - Todos los elementos interactivos cuentan con contorno visible `:focus-visible` con 2 px de ancho y 2 px de separación (`offset`).
- [x] **Navegación secuencial completa por teclado**:
  - Apertura con atrapamiento de foco nativo en `<dialog>` mediante `showModal()`.
  - Foco inicial en el selector de plantillas (`data-autofocus`).
  - Navegación lógica con tecla `Tab`: Plantilla → Seleccionar todos → Lista de colaboradores → Checkbox tiempo indefinido → Fecha de término (si está visible) → Botón Guardar → Botón Cancelar → Botón Cerrar.
  - Activación de checkbox con tecla `Espacio`.
  - Cierre inmediato con tecla `Escape` restaurando el foco en el botón disparador.
- [x] **Lectores de pantalla y semántica accesible**:
  - `<fieldset>` con `<legend className="text-sm font-semibold">` para colaboradores y vigencia.
  - Inputs con `<label>` explícitamente vinculado mediante `htmlFor`/`id`.
  - Mensajes de error referenciados con `aria-describedby` y estado `aria-invalid="true"`.
  - Región dinámica con `aria-live="polite"` para anunciar confirmaciones de guardado.

---

## 7. Responsive y adaptación progresiva

| Componente / Vista | Móvil (< 640 px) | Tablet (640 px – 1023 px) | Escritorio (≥ 1024 px) |
|---|---|---|---|
| **Diálogo D3 ("Aplicar plantilla")** | Hoja modal inferior (`bottom sheet`) fija al pie con esquinas superiores redondeadas (`rounded-t-xl`), altura máxima `85dvh`, scroll interno y padding seguro para gestos (`safe-area-inset-bottom`). Botones apilados a ancho completo (`w-full`). | Modal centrado de 540 px con sombra `shadow-raised`. Botones alineados horizontalmente al pie derecho: `[Cancelar]` y `[Guardar horario]`. | Idéntico a tablet. Contenido espaciado con visualización completa sin scroll en pantallas estándar de escritorio. |
| **Menú de Celda M1** | Hoja modal inferior táctil con botones de acción grandes de ancho completo (≥ 44 px). | Popover anclado a la celda o modal compacto de 320 px. | Popover flotante anclado a la celda específica de la grilla (320 px). |
| **Detalle en `/admin/empleados`** | Tarjeta vertical donde la línea de horario contractual envuelve a un segundo renglón legible. | Fila compacta con metadata organizada en bloques horizontales. | Fila completa con visualización inline de plantilla, días y vigencia. |

---

## 8. Decisiones visuales para README

- **Asignación contractual como horario base continuo**: Se sustituye la replicación masiva de registros por una asignación contractual directa con inicio de vigencia semanal y casilla accesible "Por tiempo indefinido" marcada por defecto.
- **Entrada condicional de término de contrato**: El campo de fecha de término solo se revela al desmarcar el tiempo indefinido, usando el selector nativo del sistema operativo (`<input type="date">`) con validación de límite inferior en la semana activa.
- **Distinción sutil de excepciones en el calendario**: Los turnos proyectados por contrato conservan el estilo limpio de Stitch, mientras que las excepciones manuales incorporan una marca sutil que permite identificarlas y restablecerlas con un solo clic.
- **Trazabilidad directa en la ficha del colaborador**: La vista de `/admin/empleados` expone de forma inmediata el horario contractual base y su vigencia, facilitando la auditoría de personal sin necesidad de ingresar al planificador semanal.

---

## 9. Necesidades de datos para el arquitecto

Información requerida por la interfaz de usuario (sin definir endpoints ni contratos de red):

1. **Datos de entrada para guardar horario contractual**:
   - `branchId`: Identificador de la sucursal activa.
   - `templateId`: Identificador de la plantilla seleccionada.
   - `employeeIds`: Arreglo de identificadores de los empleados seleccionados.
   - `startDate`: Fecha del lunes de la semana visible en la que entra en vigencia el horario base (formato ISO `AAAA-MM-DD`).
   - `isIndefinite`: Booleano que indica si el horario base es indefinido (`true`) o tiene término (`false`).
   - `endDate`: Fecha ISO de término de contrato (requerida si `isIndefinite === false`, nula en caso contrario).

2. **Datos requeridos para renderizar el Calendario**:
   - Para cada colaborador en una semana consultada:
     - Si la semana es igual o posterior a `startDate` y anterior o igual a `endDate`: se proyectan los turnos en los días coincidentes con los `weekdays` de su plantilla base.
     - Indicador por celda que señale si el turno desplegado corresponde a:
       - `origin: "contract"`: Turno proyectado por contrato base.
       - `origin: "exception"`: Excepción manual registrada (con información del turno base original para permitir revertir).
       - `origin: "manual"`: Asignado directamente sin contrato base asociado.
     - Estado de término: si el contrato venció antes de la semana consultada, propiedad para mostrar *"Contrato finalizado el DD/MM/AAAA"*.

3. **Datos requeridos para `/admin/empleados`**:
   - En la consulta de empleados: incluir objeto o campos de horario base:
     - `contractTemplateName`: Nombre de la plantilla contratada.
     - `contractWeekdays`: Días laborables contratados (`[1, 2, 3, 4, 5]`).
     - `contractTimeRange`: Rango horario formateado (ej. "08:00 a. m. - 05:00 p. m.").
     - `contractStartDate`: Fecha de inicio de vigencia.
     - `contractEndDate`: Fecha de término (o null si es indefinido).
     - `isContractActive`: Booleano indicando si el contrato horario está vigente a la fecha actual.

4. **Acción de reversión de excepción (H7)**:
   - Capacidad de eliminar el registro puntual de excepción de una fecha (`employeeId`, `date`) para que el sistema retome de forma reactiva la proyección del horario contractual base.

---

## 10. Trazabilidad

### Búsquedas ejecutadas con `ui-ux-pro-max`:

1. `search.py "conditional form field" --domain ux`
   - *Resultado clave*: Las validaciones de campos condicionales deben posicionar el error inline inmediatamente debajo del control referenciado con `aria-describedby` y feedback claro de envío.
2. `search.py "checkbox toggle form" --domain ux`
   - *Resultado clave*: Los checkboxes deben emplear etiquetas nativas `<label>` con `for` o envolviendo el control, con objetivos táctiles accesibles (≥ 44 px).
3. `search.py "datepicker date input" --domain ux`
   - *Resultado clave*: Emplear inputs nativos `type="date"` con etiquetas visibles y formato numérico tabular local (`tabular-nums`) para evitar ambigüedades.
4. `search.py "calendar contract file" --domain icons`
   - *Resultado clave*: Uso de íconos representativos de agenda y contrato (`Calendar`, `CalendarClock`, `FileText`, `RotateCcw`) de `lucide-react`, marcados como `aria-hidden="true"` junto a texto explícito.
5. `search.py "clock time schedule" --domain icons`
   - *Resultado clave*: Íconos semánticos para estados temporales manteniendo el rol accesible decorativo en botones e indicadores.

---

Diseño UX listo para el arquitecto.
