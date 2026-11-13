# UX: Aprobar o rechazar marcajes pendientes

Fecha: 2026-10-13 · Autor: Diseñador UI/UX · Spec: `docs/specs/aprobacion-marcajes.md` (aprobada por el dueño el 2026-10-13, todas las ★)
Design system: `design-system/checkin/MASTER.md` (copiado sin cambios de `specs/turnos/MASTER.md`) + override `design-system/checkin/pages/aprobacion-marcajes.md`
Referencias: Stitch `checkin_marcajes/` (code.html + screen.png): selector de vistas con "Pendientes", tabla con casillas, panel "Detalle de Marcaje" con "Rechazar ponche" / "Aprobar marcaje". Convenciones de `specs/turnos/ux-turnos.md` (hora "07:00 a. m.", tabla desde 640 px y tarjetas por debajo, `<dialog>` como hoja inferior en móvil, un único `role="status"`). Pantalla actual: `src/app/admin/asistencia/page.tsx` + `punch-table.tsx`.

Stack detectado (`package.json`): Next.js 16 + React 19 + Tailwind CSS v4 + `lucide-react`. Sin librerías nuevas.

---

## 1. Historias cubiertas

| Historia | Prioridad | Dónde se resuelve |
|---|---|---|
| H1 Lista de pendientes | Must | P1 vista "Pendientes" de Asistencia + P3 (acceso desde el Dashboard) |
| H2 Aprobar | Must | Botón "Aprobar" en fila/tarjeta (F2) y "Aprobar marcaje" con nota en D2 |
| H3 Rechazar con motivo | Must | Diálogo D1 "Rechazar marcaje" (F3) |
| H4 Permisos, alcance, bitácora | Must | Matriz de visibilidad (3.5), estados "marcaje propio", "supervisor sin sucursal" y "ya revisado" (sección 4). La bitácora no tiene UI nueva. |
| H5 Trazabilidad visible | Must | P2 vista "Todos" (línea "Aprobado por…") + D2 Detalle |
| H6 Aprobación masiva | Should | Casillas + barra de selección + D3 (breve, F6) |
| H7 Cambiar decisión | Should | Sección "Cambiar decisión" en D2, solo ADMIN/HR (breve, F7) |
| H8 Filtros | Could | **No se diseña.** No se muestran controles de filtro sin backend (anti-patrón del MASTER). |
| H9 El empleado ve la decisión | Could | Solo nota en 3.6; no se diseña la pantalla. |
| H10 | Won't | Sin selfie, rostro, prueba de vida, mapa, edición de hora, disputas ni notificaciones. |

Bloques de Stitch que **no** se muestran, ni con datos de ejemplo: "Validación Facial" y foto, "Discrepancia de Geocerca" con mapa, "Nota enviada por el colaborador", "Turno asignado" del panel (depende de Turnos; ver pregunta 9), KPIs "Total hoy / Por validar / Discrepancias GPS", búsqueda, selector de fecha, "Más filtros", "Exportar", "Sincronizar Lotes", vistas "Válidos", "Diferidos (Offline)" y "Rechazados", identificador "#MCK-8924", puesto y código de empleado, "En Vivo".

---

## 2. Flujos de usuario

Convenciones: **[A]** = SUPER_ADMIN/ADMIN/HR, **[S]** = SUPERVISOR (solo su sucursal), **[E]** = EMPLOYEE. "Pendiente" = marcaje con estado Pendiente.

### F1 Revisar la lista (H1)
1. [A][S] Entra a Asistencia (menú) y elige la vista "Pendientes", o llega directo desde el Dashboard (F5). URL: `/admin/asistencia?vista=pendientes`.
2. Ve el total ("12 pendientes"; [S]: "12 pendientes en Piantini") y la lista del más antiguo al más reciente, 50 por página.
3. Lee en cada fila: empleado, sucursal del marcaje, tipo, fecha y hora, origen, "Diferido" si aplica, motivos en español y su evidencia (distancia y precisión, o hora del dispositivo y hora recibida).
4. Decide en la misma fila (F2/F3) o abre "Detalle" (D2) para aprobar con nota.
- **Error de carga:** Alert de error con "Reintentar" en lugar de la lista; el selector de vista sigue usable.
- **Vacío / supervisor sin sucursal:** sección 4.

### F2 Aprobar un pendiente (H2)
1. Pulsa "Aprobar" en la fila. **Sin diálogo de confirmación** (acción no destructiva, ver pregunta 1).
2. El botón pasa a `loading` ("Aprobando…"); los dos botones de esa fila quedan deshabilitados; el resto de la lista sigue usable.
3. Éxito: la fila desaparece de la vista, el total baja ("11 pendientes") y el `role="status"` de la página anuncia: "Marcaje de Ana Pérez aprobado (Entrada, lun 12/10, 07:58 a. m.). Quedan 11 pendientes." El foco pasa al botón "Aprobar" de la fila siguiente (o de la anterior si era la última; si la lista queda vacía, al título del estado vacío).
4. **Con nota:** "Detalle" → D2 → campo "Nota (opcional)" → "Aprobar marcaje". Mismo resultado; D2 se cierra.
- **Ya revisado por otro (conflicto):** no cambia nada. Alert de error sobre la lista (con foco): "Este marcaje ya fue revisado por Carlos Méndez el 13/10, 03:42 p. m." La lista se refresca y la fila ya no aparece. Botón "Entendido" cierra el Alert.
- **Sin conexión o error del servidor:** la fila se queda, los botones se rehabilitan y aparece un Alert de error dentro de la fila (en móvil, dentro de la tarjeta): "No se pudo guardar la decisión. Revisa tu conexión e inténtalo de nuevo."
- **Fuera de alcance / inexistente** (petición directa o lista desactualizada): "Este marcaje no existe o no tienes acceso." y la lista se refresca.

### F3 Rechazar un pendiente con motivo (H3)
1. Pulsa "Rechazar" en la fila (o en D2).
2. Se abre D1 "Rechazar marcaje" con el resumen del marcaje y el foco en el campo "Motivo del rechazo".
3. Escribe el motivo (5 a 500 caracteres) y pulsa "Rechazar marcaje" (`danger`).
4. Éxito: D1 se cierra, la fila desaparece, anuncio: "Marcaje de Luis Gómez rechazado (Entrada, mar 13/10, 08:20 a. m.). Quedan 10 pendientes." Foco como en F2.3.
- **Motivo inválido** (vacío, < 5 o > 500): no se envía; bajo el campo, el texto exacto "Escribe el motivo del rechazo (5 a 500 caracteres)"; el foco vuelve al campo. Se valida al enviar y, después del primer intento, al salir del campo y al escribir.
- **Ya revisado por otro:** D1 sigue abierto, el campo y "Rechazar marcaje" se deshabilitan y aparece arriba un Alert de error: "Este marcaje ya fue revisado por Carlos Méndez el 13/10, 03:42 p. m." con el único botón "Entendido", que cierra D1 y refresca la lista. El foco va al Alert.
- **Sin conexión o error:** Alert de error dentro de D1, el texto escrito **se conserva** y el botón se rehabilita para reintentar.
- **Cancelar / Escape / clic fuera:** cierra D1 sin guardar; foco de vuelta al botón "Rechazar" que lo abrió. El texto se descarta (ver pregunta 6).

### F4 Ver quién decidió (H5)
1. [A][S] En la vista "Todos" (últimas 24 h, como hoy) cada marcaje decidido por una persona muestra bajo su estado: "Aprobado por Carlos Méndez · 13/10, 03:42 p. m." o "Rechazado por Carlos Méndez · 13/10, 03:42 p. m.". Los aprobados al recibirlos muestran solo el badge "Aprobado", sin línea de revisor (así se distinguen).
2. Pulsa "Detalle" → D2 con los motivos originales (nunca se borran), la decisión, el motivo del rechazo o la nota de aprobación, y el historial de cambios (H7).
- **Marcaje decidido de más de 24 h:** hoy no aparece en ninguna vista (ver pregunta 2).

### F5 Llegar desde el Dashboard (H1)
1. El KPI "Por aprobar" y cada elemento (y el pie) del bloque de pendientes del Dashboard enlazan a `/admin/asistencia?vista=pendientes`.
2. El número del KPI es el mismo que el total de la vista para el mismo usuario (P6 ★: sin límite de fecha). Hint del KPI: "Marcajes por revisar" (sustituye "Pendientes, últimos 7 días"); subtítulo del bloque: "Marcajes por revisar, del más antiguo al más reciente", con el mismo orden que la vista para que lo que se pulsa esté en la primera página.

### F6 Aprobar varios (H6, Should, breve)
1. Marca casillas en la vista "Pendientes" (o "Seleccionar los 50 de esta página" en el encabezado). Los marcajes propios no son seleccionables.
2. Aparece la barra de selección fija: "15 seleccionados" · [Quitar selección] · [Aprobar 15] (`primary`).
3. D3 confirma: "¿Aprobar 15 marcajes? Se aprueban tal como están, sin cambiar la hora. La decisión queda registrada con tu nombre." [Aprobar 15] / [Cancelar].
4. Resultado en Alert `success` sobre la lista (`role="status"`): "15 aprobados" o "14 aprobados, 1 omitido (ya revisado)". La selección se limpia; foco al Alert.
- **Error:** Alert de error en D3, que no se cierra (ver pregunta 7).
- El rechazo **no** es masivo: con selección activa, "Rechazar" sigue siendo por fila.

### F7 Cambiar una decisión (H7, Should, breve, solo [A])
1. D2 de un marcaje Aprobado o Rechazado → botón "Cambiar a Rechazado" / "Cambiar a Aprobado" (`secondary`).
2. Se despliega en D2 el campo "Motivo del cambio" (5 a 500, mismo comportamiento que D1) + [Confirmar cambio] (`danger` si pasa a Rechazado, `primary` si pasa a Aprobado) / [Cancelar].
3. Éxito: D2 muestra el nuevo estado y suma una línea al historial; anuncio "Decisión cambiada: el marcaje de Luis Gómez ahora está Aprobado."
- [S] no ve el botón. Conflicto (otro lo cambió antes): Alert con el mensaje de "ya fue revisado" y D2 se recarga.

---

## 3. Pantallas y componentes

### P1 Asistencia › vista "Pendientes" (`/admin/asistencia?vista=pendientes`)

**Escritorio (1280 px)**, dentro del shell (sidebar + topbar "Empresa › Asistencia"):

1. **`PageHeader`** "Asistencia". Descripción según vista: "Marcajes que necesitan revisión, del más antiguo al más reciente." Sin acciones (no hay "Exportar" ni "Sincronizar").
2. **Selector de vista** (fila de enlaces, `nav aria-label="Vistas de asistencia"`), estilo de las pestañas de Stitch con tokens propios:
   - "Todos" · "Pendientes" + contador en píldora (`bg-brand-soft text-brand tabular-nums`). Activa: `bg-brand text-brand-contrast` + `aria-current="page"`. Cada enlace ≥ 44 px de alto. Nombre accesible completo: "Pendientes, 12".
3. **Encabezado de lista** (una fila): "12 pendientes" (h2 `text-lg font-bold`; [S] "12 pendientes en Piantini") y, a la derecha, "Mostrando 1-12 de 12" (`text-sm text-muted tabular-nums`).
4. **Alert de resultado** (solo cuando aplica): conflicto, error general, resumen de H6.
5. **Tabla** (`Card` sin relleno, extensión de `DataTable`; columnas y medidas en el override):

```
[ ] | EMPLEADO          | MARCAJE                      | MOTIVOS                                   | ACCIONES
[ ] | Ana Pérez         | Entrada                      | [! Fuera de la geocerca]                  | [x Rechazar] [v Aprobar]
    | Piantini          | lun 12/10/2026 · 07:58 a. m. | a 450 m · precisión ±30 m                 | Detalle
    |                   | Celular · [Diferido]         |                                           |
[ ] | Luis Gómez        | Entrada                      | [! Hora del dispositivo desfasada]        | [x Rechazar] [v Aprobar]
    | Naco              | mar 13/10/2026 · 08:20 a. m. | Dispositivo: 08:20 a. m. (13/10) ·        | Detalle
    |                   | Kiosco                       | Recibido: 09:47 a. m. (13/10)             |
[-] | Rosa Díaz         | Salida · …                   | [! Sin ubicación]                         | (Lock) Es tu marcaje; lo revisa otra persona.
```
   - **Empleado:** nombre `font-semibold`; debajo sucursal del marcaje `text-sm text-muted` o "Sin sucursal". Empleado dado de baja: Badge `neutral` "Inactivo" junto al nombre.
   - **Marcaje:** tipo (`PUNCH_TYPE_LABEL`), fecha "lun 12/10/2026" + hora "07:58 a. m." (`tabular-nums`); origen "Celular" (`Smartphone`) o "Kiosco" (`Tablet`), texto + ícono `aria-hidden`; Badge `info` "Diferido" (`CloudOff`) si se sincronizó luego.
   - **Motivos:** un Badge `warning` por bandera con su texto de `flagLabel` (desconocidas: "Alerta de verificación"). Ícono por motivo (decorativo): geocerca `MapPinOff`, sin ubicación `LocateOff`, QR `QrCode`, motivos de hora `ClockAlert`, resto `TriangleAlert`. Debajo de cada badge, su evidencia (`text-sm text-muted tabular-nums`):
     - Fuera de la geocerca: "a 450 m · precisión ±30 m" (sin precisión: "a 450 m · precisión desconocida"; sin distancia: no se muestra línea).
     - Hora del dispositivo desfasada / Hora en el futuro / Marcaje diferido demasiado antiguo: "Dispositivo: 07:58 a. m. (12/10) · Recibido: 09:14 a. m. (13/10)". Ambos valores llevan siempre la fecha, porque la diferencia puede ser de días.
     - Resto: sin línea de evidencia.
   - **Acciones:** "Rechazar" (`secondary`, ícono `X`) y "Aprobar" (`secondary`, ícono `Check`), luego "Detalle" (`ghost`, ≥ 32 px). Marcaje propio: en lugar de los botones, texto `text-sm text-muted` con `Lock`: "Es tu marcaje; lo revisa otra persona." y la casilla deshabilitada.
6. **Paginación** (solo si hay > 50): "Mostrando 51-100 de 200" + [Anterior] "Página 2 de 4" [Siguiente] (`secondary`, ≥ 44 px, deshabilitados en los extremos). Página en la URL (`&pagina=2`). Al cambiar de página el foco va al h2 de la lista.

**Móvil (360 px)**: mismo orden, sin sidebar (topbar 56 px + barra inferior).
1. `PageHeader` "Asistencia" (descripción en 2 renglones).
2. Selector de vista: dos enlaces a 50 % de ancho, 44 px de alto.
3. h2 "12 pendientes" y "Mostrando 1-12 de 12" debajo.
4. **Tarjetas** (`ul`, una por pendiente, `gap-3`):
```
+------------------------------------------+
| [ ]  Ana Pérez                [Inactivo] |  <- casilla en zona 44x44 (H6), nombre font-bold
|      Piantini                            |
|      Entrada · lun 12/10 · 07:58 a. m.   |
|      Celular · [Diferido]                |
|      [! Fuera de la geocerca]            |
|      a 450 m · precisión ±30 m           |
| +--------------+ +---------------------+ |
| | x Rechazar   | | v Aprobar           | |  <- grid 2 col, min-h-11
| +--------------+ +---------------------+ |
|              Ver detalle                 |  <- ghost, ancho completo, 44 px
+------------------------------------------+
```
5. Paginación: "Página 2 de 4" y debajo [Anterior] [Siguiente] a 50 % cada uno.
6. Barra de selección (H6) sobre la barra inferior.

### P2 Asistencia › vista "Todos" (`/admin/asistencia`, H5)

Igual que hoy (últimas 24 h, tabla/tarjetas), con estos cambios:
- Columna "Estado": Badge de estado + motivos originales (siempre, también si ya se aprobó o rechazó) + línea de decisión `text-sm text-muted tabular-nums`: "Aprobado por Carlos Méndez · 13/10, 03:42 p. m." / "Rechazado por Carlos Méndez · 13/10, 03:42 p. m.". Aprobado al recibirlo: solo el badge.
- Badge `info` "Diferido" junto al estado (no lo sustituye; ver pregunta 3).
- Columna nueva con el botón `ghost` "Detalle" que abre D2.
- Los pendientes de esta vista no muestran botones de decisión en la fila; su D2 sí los tiene.

### D1 Diálogo "Rechazar marcaje" (H3)

`<dialog>` modal (`aria-labelledby` al título). ≥ 640 px: centrado de 480 px; < 640 px: hoja inferior a ancho completo, `max-h-[85dvh]`, safe-area; con el teclado virtual abierto la hoja usa `dvh` y se desplaza por dentro para que el botón de confirmar siga alcanzable.

```
Rechazar marcaje                                   [X]  <- h2 text-lg font-bold; X 44 px, aria-label "Cerrar"
Luis Gómez · Entrada · mar 13/10, 08:20 a. m.           <- text-sm, tabular-nums
Naco · Kiosco · [! Sin ubicación]
---------------------------------------------
[Alert de error o conflicto, si aplica]
Motivo del rechazo (obligatorio)                        <- label visible
+-------------------------------------------+
|                                           |           <- textarea 4 renglones, resize-y
+-------------------------------------------+
Entre 5 y 500 caracteres. Queda registrado con tu nombre.   12 / 500
[error: Escribe el motivo del rechazo (5 a 500 caracteres)]
---------------------------------------------
                      [Cancelar]  [x Rechazar marcaje]  <- secondary / danger (loading "Rechazando…")
```
- Móvil: botones apilados a ancho completo, "Rechazar marcaje" arriba y "Cancelar" debajo.
- Contador visible "12 / 500" (`tabular-nums`, `text-muted`; si se pasa: `text-error` y "Sobran 8 caracteres"). Sin `maxlength` duro para que un texto pegado no se recorte en silencio; el error explica el límite. El contador no es región viva (se lee con `aria-describedby` al enfocar).
- El botón de confirmar no se deshabilita por validación (el error se descubre al pulsarlo); solo durante el envío.
- Foco inicial en el campo; al cerrar vuelve al disparador (o a la fila siguiente si la decisión se guardó).
- Sin placeholder (la ayuda va en texto visible).

### D2 Diálogo "Detalle del marcaje" (H1, H2 con nota, H5, H7)

Mismo contenedor que D1 (480 px / hoja). Equivale al panel "Detalle de Marcaje" de Stitch, sin facial ni mapa.
1. Título "Detalle del marcaje" + Badge de estado (con texto) + cerrar.
2. Empleado: nombre, sucursal del marcaje, "Inactivo" si aplica.
3. `dl` del marcaje: Tipo · Fecha y hora · Origen · Recibido ("13/10, 09:47 a. m.") · Diferido ("Sí"/"No").
4. "Motivos de revisión": badges + evidencia (como P1). Sin banderas: "Sin alertas".
5. "Decisión" (si no está pendiente): "Rechazado por Carlos Méndez · 13/10, 03:42 p. m." + "Motivo: No estaba en la tienda según cámaras" (o "Nota: …"; sin nota, nada). Aprobado al recibirlo: "Aprobado automáticamente al recibirlo (sin alertas)".
6. "Historial" (solo si hubo cambios, H7): lista cronológica "13/10, 03:42 p. m. · Carlos Méndez · Pendiente → Rechazado · No estaba en la tienda…".
7. Pie de acciones:
   - Pendiente y no propio: `Field` "Nota (opcional)" (área de texto de 3 renglones, hasta 500, ayuda "Visible para administración y RRHH.") + [Rechazar] (`secondary`, pasa al contenido de D1 dentro del mismo diálogo o abre D1; decide el arquitecto, sin perder el foco) + [Aprobar marcaje] (`primary`).
   - Propio: texto "Es tu marcaje; lo revisa otra persona."
   - Decidido, [A]: [Cambiar a Aprobado] / [Cambiar a Rechazado] (F7). [S]: sin acciones.

### D3 Confirmar aprobación masiva (H6)
Texto de F6.3 + [Aprobar 15] (`primary`, `loading` "Aprobando…") / [Cancelar].

### P3 Dashboard (acceso, H1/P6)
- `KpiCard` "Por aprobar": `href="/admin/asistencia?vista=pendientes"`, hint "Marcajes por revisar". Con 0: valor 0 y hint "Todo al día".
- Bloque de pendientes (`attention-list.tsx`): elementos como enlaces (≥ 44 px) a la misma URL, orden del más antiguo al más reciente, pie "Ver los 12 pendientes".

### Componentes existentes que se reutilizan
`PageHeader`, `Card`, `Button` (`primary`, `secondary`, `ghost`, `danger`, `loading`), `Badge`, `Alert` (`focusOnMount` para el conflicto), `EmptyState`, `Field` (+ un control de área de texto con la misma clase que `Input`; lo añade el arquitecto en `field.tsx`), `Spinner`, `DataTable`/`DataList` (necesita columna de selección y celdas con acciones; lo extiende el arquitecto), `KpiCard`, patrón `<dialog>` de `bottom-nav.tsx`, `punchStatusView`, `flagLabel`, `PUNCH_TYPE_LABEL`, `formatTime` (ver formato abajo).

**Formato de fecha y hora** (convención de Turnos): "07:58 a. m." con cero inicial y espacio, fecha "lun 12/10" o "12/10/2026", zona America/Santo_Domingo. El ejemplo de la spec "13/10 3:42 p. m." se escribe "13/10, 03:42 p. m.". Hoy `formatTime` produce "7:58 a.m."; el arquitecto ajusta el helper compartido (decisión ya ★ en Turnos).

### 3.5 Visibilidad por rol (solo presentación; la barrera es el servidor)

| Elemento | [A] | [S] | [E] |
|---|---|---|---|
| Vista "Pendientes" | Toda la empresa | Solo marcajes de su sucursal | No (sin acceso al panel) |
| Sucursal bajo el nombre | Sí ("Sin sucursal" si falta) | Sí (siempre la suya) | — |
| Pendientes sin sucursal | Sí | No | — |
| Aprobar / Rechazar | Sí | Sí | — |
| Marcaje propio | Texto "lo revisa otra persona", sin botones ni casilla | Igual | — |
| Casillas y barra (H6) | Sí | Sí | — |
| "Cambiar decisión" (H7) | Sí | No | — |

### 3.6 H9 (Could, no se diseña)
Si se entrega: en "Últimos marcajes" de `/marcar`, el estado usa los mismos textos ("Pendiente de revisión", "Aprobado", "Rechazado: <motivo>") sin nombre del revisor, y la ayuda de D1 añade "El empleado verá este motivo."

---

## 4. Estados

### 4.1 P1 Vista "Pendientes"

| Estado | Escritorio (1280 px) | Móvil (360 px) |
|---|---|---|
| **Cargando (primera carga)** | Encabezado y selector de vista reales; contador del selector oculto hasta tener dato (sin "0" falso); tabla esqueleto de 5 filas de 72 px (`bg-surface-muted`), `aria-busy="true"` + `Spinner` "Cargando pendientes…". Sin salto al llegar los datos. | 3 tarjetas esqueleto con el alto real (~240 px). |
| **Cargando (cambio de página)** | Se conserva la página anterior con `aria-busy`; en el encabezado de lista `Spinner` "Cargando página 2…" (`role="status"`). | Igual. |
| **Guardando una decisión** | Botón pulsado con `loading` ("Aprobando…"; "Rechazando…" en D1); los dos botones de la fila deshabilitados; el resto usable. | Igual dentro de la tarjeta / hoja. |
| **Vacío** | `EmptyState` `ListChecks`: título exacto "No hay marcajes pendientes de revisión", descripción "Cuando un marcaje necesite revisión aparecerá aquí." Acción: enlace "Ver todos los marcajes" (vista "Todos"). Ninguna fila de ejemplo. Contador del selector "0". | Igual. |
| **Vacío tras decidir el último** | El mismo `EmptyState`; foco a su título (`tabindex="-1"`); anuncio "Marcaje de Ana Pérez aprobado. No quedan pendientes." | Igual. |
| **Página sin filas** (p. ej. página 4 tras decidir) | "Esta página ya no tiene pendientes." + enlace "Ir a la página 1". | Igual. |
| **Supervisor sin sucursal** | `EmptyState` `Store` con el texto exacto "No tienes sucursal asignada; pide a un administrador que te asigne una". Sin selector de vista ni contador. | Igual. |
| **Error de carga** | `Alert` error "No pudimos cargar los marcajes pendientes. Revisa tu conexión e inténtalo de nuevo." + [Reintentar]. Selector de vista activo. | Igual. |
| **Conflicto "ya fue decidido por otro"** | `Alert` error sobre la lista, con foco: "Este marcaje ya fue revisado por Carlos Méndez el 13/10, 03:42 p. m." + [Entendido]; la lista se refresca y la fila ya no está. En D1: ver F3. | Igual (Alert arriba de las tarjetas; en hoja, dentro de la hoja). |
| **Error de guardado** | `Alert` error dentro de la fila: "No se pudo guardar la decisión. Revisa tu conexión e inténtalo de nuevo." Botones rehabilitados. | Dentro de la tarjeta. |
| **Inexistente / fuera de alcance** | `Alert` error "Este marcaje no existe o no tienes acceso." + refresco. | Igual. |
| **Marcaje propio** (petición directa) | `Alert` error "No puedes revisar tus propios marcajes." | Igual. |
| **Éxito (individual)** | Fila retirada + total actualizado + anuncio en el único `role="status"` de la página (frase completa, sección 2). Sin toast extra: la lista y el total son el feedback visible. | Igual. |
| **Éxito (masivo, H6)** | `Alert` success "15 aprobados" / "14 aprobados, 1 omitido (ya revisado)". | Igual. |
| **Deshabilitado** | Botones de la fila durante el guardado; marcaje propio sin casilla activa ni botones (con texto); "Anterior"/"Siguiente" en los extremos; la barra de selección no aparece sin selección. | Igual. |

### 4.2 D1 Rechazar

| Estado | Diseño |
|---|---|
| Inicial | Campo vacío, contador "0 / 500", sin error. |
| Validación | Error exacto bajo el campo, `aria-invalid`, borde `border-error`, foco al campo. |
| Enviando | "Rechazar marcaje" con `loading` ("Rechazando…"); campo y "Cancelar" deshabilitados. |
| Conflicto | Alert de error arriba (con foco), campo y confirmar deshabilitados, solo "Entendido". |
| Error de red | Alert de error arriba; texto conservado; botón activo. |
| Éxito | Se cierra; anuncio en la página. |

### 4.3 D2 Detalle
Cargando: `Spinner` "Cargando detalle…" dentro del diálogo (reserva alto). Error: Alert "No pudimos cargar el detalle." + [Reintentar]. Conflicto, error de guardado y deshabilitado: como P1. Éxito: aprobar o rechazar cierra D2; cambiar decisión deja D2 abierto y actualizado.

### 4.4 P2 Vista "Todos" y P3 Dashboard
- "Todos": vacío y error como hoy ("Sin marcajes" / "No hay marcajes en las últimas 24 horas.").
- Dashboard: sin estados nuevos; "Todo al día" cuando hay 0 pendientes.

---

## 5. Design system aplicado

- Master: `design-system/checkin/MASTER.md` (documenta el sistema existente; copiado sin cambios del MASTER de Turnos porque faltaba en el repo).
- Override: `design-system/checkin/pages/aprobacion-marcajes.md` (columnas, tarjeta, barra de selección, diálogos). **Sin tokens ni pares de color nuevos** (no hay que tocar `contrast.test.ts`).

| Uso | Token / clase |
|---|---|
| Fondo / tarjetas / tabla | `bg-bg` / `bg-surface` + `shadow-card`; encabezado de tabla `bg-surface-muted text-muted` |
| Vista activa | `bg-brand text-brand-contrast` (añil #4C3BCF / #9D8FFF); contador `bg-brand-soft text-brand` |
| Motivo y estado pendiente | tono `warning` |
| Aprobado / Rechazado | `success` / `error` |
| Diferido | `info` |
| Inactivo, marcaje propio | `neutral` / `text-muted` |
| Confirmar rechazo | `Button danger` |
| Error de campo | `text-error`, `border-error` |
| Foco | `:focus-visible` global, 2 px `--ring`, offset 2 px |
| Tipografía | Hanken Grotesk; h1 `text-2xl font-extrabold`; h2 de lista y diálogos `text-lg font-bold`; nombre `font-semibold`; secundario `text-sm`; encabezados de tabla `text-sm font-semibold`; horas, fechas, distancias y contadores `tabular-nums` |
| Radios | Tarjetas, tabla y diálogos `rounded-lg` (16 px); botones y campos `rounded-md` (10 px); badges `rounded-full` |
| Espaciado (densidad 8) | Celdas `px-3 py-3`, filas ≥ 72 px; tarjetas `p-4 gap-2`; bloques `space-y-6`; botones `gap-3` |
| Íconos (lucide; verificar en la versión instalada) | `ListChecks`, `Check`, `X`, `CheckCircle2`, `XCircle`, `Clock`, `CloudOff`, `MapPinOff`, `LocateOff`, `QrCode`, `ClockAlert` (alternativa `TriangleAlert`), `TriangleAlert`, `Smartphone`, `Tablet`, `Lock`, `Store`, `RefreshCw` |

Diferencias deliberadas con Stitch: sin panel lateral fijo (D2 es diálogo, ver pregunta 4); "Rechazar ponche" → "Rechazar" (y "Rechazar marcaje" al confirmar), porque la spec y el resto del producto dicen "marcaje"; botones de fila en `secondary` (50 botones de marca saturan); sin KPIs propios en Asistencia (ya están en el Dashboard).

---

## 6. Accesibilidad

- **Contraste ≥ 4.5:1** en claro y oscuro: solo pares existentes verificados en `contrast.test.ts` (tonos de estado sobre su fondo, `text-muted` sobre `bg-surface`). Bordes de campo `--input` ≥ 3:1.
- **No solo color:** estados, motivos, "Diferido", "Inactivo" y "tu marcaje" con texto (+ ícono `aria-hidden`). La vista activa además lleva `aria-current`.
- **Tabla:** `<caption class="sr-only">` "Marcajes pendientes de revisión, página 1 de 1, 12 en total"; `th scope="col"`; nombre del empleado como `th scope="row"`. Encabezado de la columna de selección: casilla "Seleccionar los 50 de esta página".
- **Nombres accesibles con contexto** (2.5.3, empiezan por el texto visible): "Aprobar marcaje de Ana Pérez, Entrada del lunes 12/10 a las 07:58 a. m.", "Rechazar marcaje de…", "Detalle del marcaje de…", casilla "Seleccionar marcaje de…".
- **Teclado:** orden de tabulación = orden visual (selector de vista → Alert → filas: casilla, Rechazar, Aprobar, Detalle → paginación → barra de selección). Todo operable sin puntero. Diálogos con `<dialog>` nativo: foco atrapado, Escape cierra, foco inicial en el campo (D1) o en el título (D2, `tabindex="-1"`), foco de regreso al disparador o a la fila siguiente si la fila desapareció.
- **Foco visible y no tapado (2.4.11):** `scroll-padding-top` por la topbar y `scroll-padding-bottom` por la barra inferior y la barra de selección.
- **Anuncios:** un único `role="status"` (`aria-atomic="true"`) para la página con frases completas ("… aprobado. Quedan 11 pendientes."), nunca números sueltos; errores con `Alert` (`role="alert"`); el contador del selector de vista no es región viva.
- **Formularios:** etiquetas visibles ("Motivo del rechazo (obligatorio)", "Nota (opcional)", "Motivo del cambio (obligatorio)"); ayuda y error enlazados con `aria-describedby`; `aria-invalid`; error junto al campo con el texto exacto de la spec.
- **Objetivos táctiles:** ≥ 44 × 44 px en móvil (botones de tarjeta `min-h-11`, casilla en zona de 44 px, enlaces de vista y paginación 44 px, cerrar diálogo 44 px); en escritorio "Detalle" ≥ 32 px y separación ≥ 8 px entre "Rechazar" y "Aprobar".
- **Prevención de errores (3.3.4):** rechazar exige un segundo paso (D1) con motivo; aprobar varios exige D3; aprobar uno es directo (reversible por [A] con H7).
- **Movimiento:** la fila decidida se retira sin animación (reduced-motion global del MASTER).
- **Verificación:** axe sin fallos críticos ni serios a 360 y 1280 px, claro y oscuro (automático y manual), con D1 y D2 abiertos, y zoom al 200 % sin scroll horizontal de página.

---

## 7. Responsive

| Ancho | Comportamiento |
|---|---|
| 360 – 639 px | Tarjetas (`DataList`). Selector de vista en 2 mitades. Rechazar/Aprobar en 2 columnas de 44 px; "Ver detalle" a ancho completo. D1/D2/D3 como hoja inferior (`max-h-[85dvh]`, safe-area, botones apilados). Barra de selección sobre la barra inferior. Sin scroll horizontal. |
| 640 – 1023 px | Tabla; botones de acción apilados en su celda; sin sidebar (barra inferior). Diálogos centrados de 480 px. |
| 1024 – 1279 px | Sidebar + tabla; la columna Motivos se estrecha y su evidencia pasa a 2 renglones. |
| ≥ 1280 px | Tabla completa en ~976 px útiles (48 + 200 + 200 + ~300 + ~228), sin desplazamiento horizontal. |

Vista y página quedan en la URL (`?vista=pendientes&pagina=2`): enlace compartible, recarga y "Atrás" del navegador predecibles. El cambio de vista no lleva al inicio de la página (`scroll={false}`); el cambio de página mueve el foco al encabezado de la lista.

---

## 8. Necesidades de datos para el arquitecto

Sin endpoints; solo qué necesita cada pantalla. Todo filtrado por `companyId` de la sesión y, para [S], por la sucursal **del marcaje**.

**Sesión:** rol, sucursal del supervisor (o su ausencia), empleado vinculado al usuario (para detectar marcaje propio), si puede cambiar decisiones.

**P1 Pendientes (por página de 50, del más antiguo al más reciente):**
- Total de pendientes en el alcance (el mismo número que el KPI del Dashboard), página actual y total de páginas.
- Por marcaje: id; nombre y apellido del empleado; empleado activo o dado de baja; si es del propio revisor; sucursal del marcaje (nombre o ausencia); tipo; fecha y hora del marcaje; hora en que se recibió; origen (celular, kiosco y el valor `SUPERVISOR` del esquema, ver pregunta 8); diferido; banderas (códigos); distancia a la sucursal en m y precisión del GPS en m (si existen).
- La vista "Todos" también necesita el total de pendientes para el contador del selector.

**Respuesta de aprobar / rechazar / cambiar:** resultado y error tipado: ya revisado (con nombre del revisor y fecha y hora de la decisión), inexistente o fuera de alcance (mismo error), marcaje propio, sin permiso, motivo inválido, error genérico. Tras éxito: total de pendientes actualizado (para "Quedan N").

**Aprobación masiva (H6):** ids seleccionados (≤ 50) → número de aprobados y de omitidos con su causa ("ya revisado").

**P2 Todos:** por marcaje, además de lo actual: decisión humana o automática, nombre del revisor, fecha y hora de la decisión, diferido.

**D2 Detalle:** todo lo de P1 + estado actual + decisión (revisor, fecha y hora, motivo o nota) + historial de decisiones (fecha y hora, autor, estado anterior, estado nuevo, motivo o nota) para H7.

**P3 Dashboard:** total de pendientes sin límite de fecha (P6 ★) y la lista de pendientes en el mismo orden que la vista.

**Hallazgos en el código actual (para el arquitecto):**
- `src/app/admin/asistencia/page.tsx`: si el usuario es SUPERVISOR **sin** `branchId`, la consulta no filtra por sucursal y muestra marcajes de toda la empresa. La spec exige el estado "No tienes sucursal asignada…"; conviene corregirlo con esta feature.
- `punchStatusView(status, { deferred: true })` sustituye el estado por "Sin conexión": un pendiente diferido perdería su "Pendiente de aprobación". Esta UX pide estado y "Diferido" como dos badges (pregunta 3).
- `formatTime` produce "7:58 a.m."; la convención aprobada en Turnos es "07:58 a. m.".
- El bloque del Dashboard se titula "Pendientes" con subtítulo "últimos 7 días" y contador "N alertas"; con P6 ★ el subtítulo cambia (F5).

---

## 9. Trazabilidad (ui-ux-pro-max)

Script: `/root/.claude/plugins/synced/47992854-f3a1-462e-92f1-cccfee1bb589_f8ac57b8-eada-4f57-ac9c-f601cc0cd0e0/ui-ux-pro-max/.claude/skills/ui-ux-pro-max/scripts/search.py`, intérprete `python3`. `design-system/checkin/MASTER.md` no existía en el repo: se copió del MASTER de Turnos (instrucción del líder) antes de persistir, así que `--persist` no lo tocó.

| # | Comando | Resultado | Decisión |
|---|---|---|---|
| 1 | `"B2B admin approval queue review" --design-system --density 8 --variance 3 --motion 2 --persist -p "CheckIn" --page "aprobacion-marcajes" --output-dir /home/claude/CheckIn` | Minimalism & Swiss Style; patrón "Trust & Authority + Conversion"; navy #0F172A + #0369A1; Plus Jakarta Sans; GSAP scroll reveal. Creó `pages/aprobacion-marcajes.md` (MASTER intacto). | **Se toma** el estilo y los diales (coinciden con el MASTER). **Se descartan** patrón de landing, paleta, tipografía y GSAP. Override **reescrito** a mano (sin `--force`). |
| 2 | `"confirmation destructive action" --domain ux` | Confirmar antes de acciones irreversibles; mensaje breve de éxito | **Aplicado**: D1 para rechazar, D3 para masivo; anuncio de éxito. Aprobar uno sin confirmación (no destructivo; pregunta 1). |
| 3 | `"required reason textarea validation" --domain ux` | Marcar obligatorios con texto; validar al salir del campo, no solo al enviar | **Aplicado**: "(obligatorio)" en la etiqueta; validación al enviar y luego al salir/escribir. |
| 4 | `"modal focus trap return" --domain ux` | Foco visible en controles del modal | **Aplicado** con `<dialog>` nativo existente + regreso de foco definido. |
| 5 | `"live region status message" --domain ux` | Un `role="status"` atómico con frase completa; feedback carga → éxito/error | **Aplicado**: anunciador único ("Quedan N pendientes"), `loading` en botones. |
| 6 | `"bulk selection checkbox table" --domain ux` | Columna de casillas + barra de acción; tablas: tarjetas en móvil | **Aplicado** en H6 y en el corte tabla/tarjetas. |
| 7 | `"optimistic update conflict" --domain ux` | Fuera de tema (gestos); 2.º resultado: reservar espacio para evitar saltos | Se toma solo el 2.º (esqueletos y filas con alto estable). Reintento en 8. |
| 8 | `"stale data concurrent edit" --domain ux` | Fuera de tema (acciones masivas, video) | **Fallback sin coincidencia** para el conflicto: se aplica la regla de recuperación de errores (n.º 13) y el texto exacto de la spec. |
| 9 | `"pagination large list" --domain ux` | Fuera de tema (bundle, formato de números) | Reintento en 10. Se toma el separador de miles para totales. |
| 10 | `"pagination navigation" --domain ux` | Barra fija no debe tapar contenido; navegación completa por teclado | **Aplicado**: `scroll-padding`, orden de tabulación. Para la paginación en sí, **fallback sin coincidencia** (Anterior/Siguiente + URL). |
| 11 | `"empty state action" --domain ux` | Mensaje útil + acción; resaltar sección activa | **Aplicado**: vacío con "Ver todos los marcajes"; vista activa con `aria-current`. |
| 12 | `"touch target size" --domain ux` | Web AA 24 px; 44 pt iOS | **Aplicado**: 44 px en móvil (exigido por la spec), ≥ 32 px en escritorio. |
| 13 | `"error message recovery" --domain ux` | Siguiente paso claro; errores con `role="alert"` | **Aplicado**: "Reintentar", "Entendido", texto conservado en D1. |
| 14 | `"status color not only" --domain ux` | No transmitir solo con color | **Aplicado**: badges con texto + ícono. |
| 15 | `"loading skeleton feedback" --domain ux` | Esqueleto estable con `aria-busy`; no congelar la UI | **Aplicado**: esqueleto con alto real; se conserva la página anterior al paginar. |
| 16 | `"tabs navigation selected" --domain ux` | Fuera de tema (barra fija, teclado) | Reintento en 17. |
| 17 | `"active state current" --domain ux` | Estado activo visible; la URL refleja la vista (deep linking) | **Aplicado**: selector de vista con `aria-current` y `?vista=&pagina=`. |
| 18 | `"focus not obscured" --domain ux` | 2.4.11 AA: `scroll-padding` con elementos fijos | **Aplicado** (topbar, barra inferior, barra de selección). |
| 19 | `"character counter limit" --domain ux` | 0 resultados (términos cercanos: count, container) | Reintento en 20. |
| 20 | `"input count remaining" --domain ux` | Fuera de tema (tipos de input, etiquetas visibles) | Se toma "etiqueta visible, sin placeholder como etiqueta". Contador: **fallback sin coincidencia** (visible, no región viva, sin `maxlength` duro). |
| 21 | `"focus management after action" --domain ux` | Fuera de tema (z-index, apariencia del foco) | **Fallback sin coincidencia**: el destino del foco tras decidir (fila siguiente / vacío) sigue la regla 4 y WCAG 2.4.3. |
| 22 | `"icon button accessible label" --domain icons` | `aria-hidden` en decorativos; nombre accesible en botones; librería Phosphor | **Se toma** la regla; **se descarta** Phosphor (ADR 001: lucide). |
| 23 | `"dark mode status contrast" --domain color` | Paleta IoT oscura | **Descartado**: se usan los tokens oscuros ya verificados. |
| 24 | `"server actions forms pending" --stack nextjs` | Server Actions para mutaciones; `updateTag` para leer lo propio tras mutar | Informativo para el arquitecto (coincide con `actions.ts` + `FormState`; el total "Quedan N" debe reflejar la escritura propia). |
| 25 | `"searchParams pagination" --stack nextjs` | `<Link scroll={false}>` para pestañas y paginación | **Aplicado** en el selector de vista; en la paginación se mueve el foco al encabezado de la lista. |

---

## 10. Preguntas abiertas (★ = recomendación)

1. **Aprobar uno: ¿confirmación?** ★ Sin confirmación, un clic (cumple la métrica de 10 pendientes en 3 min; es reversible por ADMIN/HR con H7) · Confirmación en cada aprobación.
2. **Marcajes decididos de más de 24 h no se ven en ninguna vista** (la vista "Todos" es de 24 h y "Pendientes" los retira), lo que choca con H5 ("responder reclamos"). ★ Añadir una vista "Revisados" (decisiones de los últimos 7 días, la más reciente primero) con las mismas columnas que "Todos"; necesita visto bueno del dueño porque la spec dejó fuera la pestaña "Rechazados" · Esperar a los filtros por fecha (H8).
3. **"Diferido" frente a "Sin conexión".** Hoy `punchStatusView` muestra "Sin conexión" en lugar del estado. ★ Dos badges: estado + `info` "Diferido" (texto de la spec y de Turnos) · Mantener "Sin conexión" como único badge.
4. **Detalle como diálogo o como panel lateral de Stitch.** ★ Diálogo D2 (reutiliza `<dialog>`, igual en 360 y 1280 px; la decisión ya cabe en la fila) · Panel lateral fijo ≥ 1280 px y hoja en móvil.
5. **Nota de aprobación: ¿la verá el empleado si llega H9?** ★ No; es interna ("Visible para administración y RRHH") · Sí, como el motivo del rechazo.
6. **Cerrar D1 con texto escrito.** ★ Se descarta sin preguntar (textos cortos; evita un segundo diálogo) · Pedir confirmación "¿Descartar el motivo?".
7. **Aprobación masiva con error a mitad (H6).** ★ Cada marcaje se decide por separado y el resumen informa aprobados y omitidos (la spec ya prevé "omitido (ya revisado)"); tras un error de red se recarga la lista para mostrar el estado real · Todo o nada.
8. **Origen `SUPERVISOR`** (existe en el esquema; la spec solo nombra Celular y Kiosco). ★ Mostrarlo como "Registrado por supervisor" · Ocultar el origen en ese caso.
9. **Turno asignado en el detalle** (bloque de Stitch). ★ No en esta entrega: depende de Turnos y la spec no lo pide · Mostrarlo si Turnos ya está activo.

---

Diseño UX listo para el arquitecto
