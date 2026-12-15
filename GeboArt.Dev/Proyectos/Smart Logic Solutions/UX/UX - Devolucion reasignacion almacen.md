---
tags: [SLS, ux]
tipo: ux
proyecto: Smart Logic Solutions
issue: 202
fecha: 2026-12-14
autor: ux-designer
estado: APROBADO
---

# UX - Devolución, reasignación y recepción en almacén (issue #202)

**Estado: APROBADO** (dueño, 14/12/2026)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Devolucion reasignacion almacen|Spec - Devolucion reasignacion almacen]] (HU-01 a HU-12) · Base visual: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Vista seguimiento ordenes sin coordinar|UX - Vista seguimiento ordenes sin coordinar]]

**Decisión del dueño (14/12/2026), manda sobre la spec y sobre P-01/P-02:** "No se permiten traspasos entre mensajeros. Como hace Amazon, si el paquete se devolvió por la razón que sea, debe volver a almacén. Desde almacén deciden si asignarán el paquete a otro mensajero tras la coordinación con el cliente." En consecuencia, este diseño no tiene traspasos: toda devolución aceptada termina en "Recibir en almacén" y desde ahí se asigna o se devuelve al comercio.

**Respuestas del dueño aplicadas (mandan sobre la spec §7):** P-01 y P-02 (traspaso) quedan sin efecto por la decisión anterior · P-03 Pendiente de almacén excluida de la recepción de dinero (también "Recibir todas") · P-04 el mensajero no puede entregar una orden Pendiente de almacén · P-05 Devolver al comercio = estado "Devolución" en la API · P-06 vencida a los 3 días (72 h naturales) · P-07 nota y foto opcionales al recibir · P-08 aceptadas antes de esta versión, sin cambios · P-09 mismo permiso que hoy revisa devoluciones · P-10 solo devoluciones · P-11 sin cargo en liquidación · P-12 el bot reinicia la coordinación al Recibir en almacén · P-13 "En almacén" es un estado propio de la orden.

## 1. Historias cubiertas
| HU | Dónde se resuelve |
|---|---|
| HU-01 Bloquear Quitar/Asignar | §4.1 |
| HU-02 Asignación masiva | §4.2 |
| HU-03 Aceptar sin liberar + exclusión en recepción de dinero | §4.3, §4.4 |
| HU-04 Recibir en almacén | §5.3 pestaña "Por recibir", §5.5 modal |
| HU-05 Reasignar / Devolver al comercio | §5.3 pestaña "En almacén", §5.6, §5.7 |
| HU-06 Traspaso | No aplica: sin traspasos (decisión del dueño 14/12/2026) |
| HU-07 Por revisar coherente | §4.3 |
| HU-08 Contadores y vencidas | §4.5, §5.2, §5.4 |
| HU-09 Lo que ve el mensajero | §6 |
| HU-10 Historial | §7 |
| HU-11 Corrección de datos | §7 (evento "Cerrada por corrección") |
| HU-12 Novedades | §11 (textos propuestos) |

## 2. Stack visual (sin cambios)
El existente: **Bootstrap 5 + jQuery + DataTables + SweetAlert (v1) + Font Awesome 6**, con los helpers `SLS_Estado` / `SLS_Ico` (`_Layout.cshtml`), las familias de `WA_Chips.js` (`FAMILIAS`, contraste ≥ 4.5:1 ya verificado) para el Historial, `Mensajero.css` (`mj-*`) en el portal y `Global.notificar_*` para avisos. **No hay design system nuevo ni librerías nuevas** (no existe `design-system/` en el proyecto; por instrucción del orquestador se reutiliza lo actual).
- Iconos nuevos en `SLS_ICO_MAP`: `almacen: 'fa-warehouse'`, `comercio: 'fa-store'` (solo se añaden entradas al mapa existente).
- CSS nuevo, si hace falta, con prefijo `alm-` en el panel y `mj-alm-` en el portal.

## 3. Vocabulario visible (textos fijos en toda la app)
| Estado de la devolución (spec §2) | Etiqueta panel (`SLS_Estado` / badge) | Etiqueta portal mensajero | Color / icono |
|---|---|---|---|
| Por revisar | "Por revisar" | "Devolución por revisar" | `ambar` · `reloj` |
| Rechazada | "Rechazada" | "Devolución rechazada" | `rojo` · `anulada` |
| Pendiente de almacén | "Pendiente de almacén" | "Llevar al almacén" | `ambar` · `almacen` |
| Pendiente de almacén vencida (≥ 72 h) | "Vencida · {n} días" | "Llevar al almacén · vencida" | `rojo` · `almacen` |
| En almacén | "En almacén" | "Recibida en el almacén" | `gris` · `almacen` |
| Devuelta al comercio | "Devuelta al comercio" | "Devuelta al comercio" | `apagado` · `comercio` |
| Cancelada | "Cancelada: entregada al cliente" | "Entregada al cliente" | `apagado` · `entregada` |
| Reasignada (corrección) | "Cerrada por corrección" | "Cerrada por SLS" | `apagado` · `info` |

El color nunca va solo: todos los chips llevan icono + texto. `ambar` usa `text-dark` (ya así en `SLS_Estado`).

**Estado de la orden (P-13):** nuevos textos de `ESTADO_TEXTO` en la Consulta y en Asignación: **"EN ALMACÉN"** (`bg-secondary-subtle text-secondary-emphasis border-secondary`, `fas fa-warehouse`) y **"DEVUELTA AL COMERCIO"** (`bg-dark-subtle text-dark border-dark`, `fas fa-store`), con el mismo marcado de badge que los estados actuales (`Home_A_F_D_Consulta.js`, mapa de `config`).

**Regla de "vencida" (P-06, PA-1):** una devolución Pendiente de almacén está vencida cuando han pasado **72 horas naturales o más** desde que se aceptó (fines de semana y feriados cuentan). Antes de eso se muestran los días: "Hoy" (< 24 h), "1 día", "2 días". La hora de referencia es la del servidor.

## 4. Pantallas existentes que cambian

### 4.1 Asignación: Quitar / Asignar individual (HU-01)
Pantalla `/Home/Home_Administrador` → Asignación Delivery, selector "Acción a realizar" (`AGREGAR (ASIGNAR)` / `QUITAR (DESASIGNAR)`) + "Procesar".
- Hoy el rechazo sale como `Global.notificar_error("Error", message)`. Para los bloqueos de devolución se usa **`Global.notificar_warning`** (no es un error del sistema, es una regla), con título específico, y el campo de factura queda seleccionado (`select()`) como hoy.
- Prioridad si se cumplen varios casos (para convivir con #145 sin pisarse): devolución por revisar → paquete pendiente de almacén → devuelta al comercio → recibida en caja (#145). Se muestra un solo mensaje: el primero que aplique.

| Caso | Título | Texto exacto |
|---|---|---|
| Quitar con devolución Por revisar | "No se puede quitar" | "La orden {N.º} tiene una devolución por revisar. Acéptala o recházala en Devoluciones por revisar antes de quitarla." |
| Asignar con devolución Por revisar | "No se puede asignar" | "La orden {N.º} tiene una devolución por revisar. Acéptala o recházala en Devoluciones por revisar antes de reasignarla." |
| Quitar o Asignar con Pendiente de almacén | "No se puede quitar" / "No se puede asignar" | "El paquete de la orden {N.º} sigue con {mensajero}. Recíbelo en el almacén antes de reasignarlo." |
| Quitar o Asignar una orden Devuelta al comercio | igual | "La orden {N.º} se devolvió al comercio el {dd/mm/aaaa} y está cerrada." |
| Quitar una orden En almacén | "No se puede quitar" | "La orden {N.º} está en el almacén y no tiene mensajero. Asígnala a un mensajero o devuélvela al comercio." |
| Conflicto (otro usuario cambió la orden a la vez, HU-01 E4) | "La orden cambió" | "Otro usuario cambió la orden {N.º} hace un momento. Consulta de nuevo y vuelve a intentarlo." + se recarga la lista (`Consultar_Asignacion_Delivery("TODAS")`) |

- **Asignar una orden En almacén** funciona igual que una PENDIENTE (HU-05 E1). Éxito: el toast actual "Procesado correctamente." se cambia, solo en este caso, por **"Orden {N.º} asignada a {mensajero} desde el almacén."**
- Sin devolución: comportamiento y textos actuales intactos (HU-01 E3).

### 4.2 Asignación masiva con omitidas (HU-02)
Modal existente `MD_Delivery_Envios_Asignacion_M` ("Asignar Facturas a Delivery Masiva").
- **Selección en la Consulta:** la casilla de selección, que hoy solo aparece si `ESTADO_TEXTO === 'PENDIENTE'`, aparece también para **EN ALMACÉN**. Las órdenes con devolución abierta pueden seguir seleccionándose (el servidor decide y las lista como omitidas).
- **Resultado sin omitidas:** igual que hoy: toast "Asignación masiva completada." y se cierra el modal.
- **Resultado con omitidas (K > 0 o alguna no PENDIENTE):** el modal **no se cierra**; su cuerpo pasa a un panel de resultado (no un toast, porque la lista puede ser larga y debe poder leerse con calma):
  - Encabezado `role="status"`: **"Se asignaron {N − K} de {N} órdenes a {mensajero}."** (si N − K = 0: `alert alert-warning` con **"No se asignó ninguna orden."**).
  - Grupo 1 (si hay), `h6 fw-bold` con icono `fa-rotate-left`: **"No se asignaron por una devolución abierta ({K})"**. Lista `list-group list-group-flush small`, una fila por orden: `{N.º}` en `fw-bold text-primary` + " · " + motivo: **"devolución por revisar"** o **"paquete pendiente de almacén ({mensajero})"**.
  - Grupo 2 (si hay), icono `fa-ban`: **"No se asignaron porque no están pendientes ({M})"** con `{N.º} · {estado actual}` (comportamiento actual, ahora visible).
  - Grupo 3 (si hay), icono `fa-store`: **"No se asignaron porque se devolvieron al comercio ({D})"**.
  - Pie: "Copiar números" (`btn btn-outline-secondary btn-sm fw-bold`, copia los N.º omitidos separados por coma; anuncio "Números copiados") y "Cerrar" (`btn btn-primary btn-sm fw-bold`). El botón "Asignar" desaparece.
  - Al cerrar: se limpia la selección y se recarga la tabla (como hoy). El foco vuelve al botón de asignación masiva.
- Listas de más de 10 filas: contenedor con `max-height: 50vh; overflow-y: auto` (`modal-dialog-scrollable`).

### 4.3 Modal "Devoluciones por revisar" (HU-03, HU-07)
`HA_Modal_Devoluciones` / `HA_Pintar_Devoluciones` en `Home_Administrativo.js`.
- **Cabecera de cada tarjeta:** hoy "{N.º} · {mensajero}". Si el mensajero que tiene hoy la orden difiere del que pidió (HU-07 E2): "{N.º} · Pidió: **{A}** · La tiene hoy: **{B}**" con `fa-motorcycle`; si es el mismo, como hoy.
- **Botones:**
  - "Rechazar: sigue con el mensajero" → **"Rechazar: sigue con {mensajero actual}"** (`btn-outline-secondary`, `fa-ban`).
  - "Aceptar: queda sin asignar" → **"Aceptar: debe llevarlo al almacén"** (`btn-success`, `fa-warehouse`).
- **Confirmación (SweetAlert actual):**
  - Aceptar: título "¿Aceptar la devolución?", texto **"El paquete queda pendiente de almacén y la orden sigue a nombre de {mensajero} hasta que el almacén la reciba."**, botón "Sí, aceptar".
  - Rechazar: título "¿Rechazar la devolución?", texto **"La orden sigue asignada a {mensajero actual}."**, botón "Sí, rechazar".
- **Éxito:** Aceptar → `notificar_succes("Devolución aceptada", "Devolución aceptada. {mensajero} debe entregar el paquete de la orden {N.º} en el almacén.")`. Rechazar → "Devolución rechazada" + "La orden {N.º} sigue con {mensajero actual}."
- **Pantalla desactualizada (HU-03 E4):** `notificar_warning("La devolución ya cambió", "Esta devolución ya está {estado actual en minúsculas}. No se hizo ningún cambio.")` y la lista se recarga.
- **Estado de las devoluciones ya revisadas** (vista por factura): `HA_Estado_Devolucion` añade los estados de §3.
- **Vacío:** "No hay devoluciones por revisar." (actual). **Error:** "No se pudo cargar la lista." (actual) + botón "Reintentar" (`btn btn-outline-secondary btn-sm`).

### 4.4 Recepción de dinero (HU-03 E2, P-03)
`Caja_Recepcion.js`.
- **Individual** (acción "RECIBIR (LIQUIDAR)"): con una orden Pendiente de almacén, aviso `notificar_warning("Todavía no se puede recibir", "La orden {N.º} es una devolución aceptada: el paquete va al almacén y no se cobra.")` (reutiliza el código `RECEPCION_ORDEN_NO_RECIBIBLE`).
- **"Recibir todas"** (ventana "Recibir dinero de {mensajero}"): las órdenes Pendiente de almacén no se listan ni se cuentan. Encima de la lista, si hay alguna, `alert alert-secondary small d-flex gap-2` con `fa-warehouse` y `role="status"`: **"No se incluyen {n} órdenes devueltas que van al almacén: {N.º}, {N.º}."** Si todas las órdenes del mensajero son devoluciones, el estado vacío dice: **"Este mensajero no tiene dinero por entregar. Sus {n} órdenes devueltas van al almacén."**

### 4.5 Consulta Delivery: tarjetas y accesos (HU-08, P-13)
`_Home_A_Delivery_Consulta.cshtml`.
- **Tarjeta de estado nueva "EN ALMACÉN"**, mismo patrón clicable que las demás (`card bg-secondary bg-opacity-10 border-secondary border-opacity-25 shadow-sm h-100`, `fa-warehouse text-secondary`, texto `fw-bold text-dark` a 11 px, `onclick` filtra por el nuevo estado). Va después de "RECIBIDA". Fila de tarjetas: `col-6 col-md` (5 iguales en ≥ 768 px).
- **"DEVUELTA AL COMERCIO" no tiene tarjeta propia (PA-6):** solo badge en la tabla.
- **Accesos a devoluciones:** el botón actual "{n} devolución(es) por revisar" (`#haDevRevisar`) sale de la fila de tarjetas a una fila propia `d-flex flex-wrap gap-2 mb-2` encima de `.wa-accesos`, junto al botón nuevo:
  - **"{n} paquete(s) fuera del almacén"** (`btn btn-outline-dark btn-sm fw-bold rounded-pill`, `fa-warehouse`). Si hay vencidas, el texto sigue con **" · {v} vencida(s)"** y la clase pasa a `btn-outline-danger`. Abre la pantalla Almacén de devoluciones en la pestaña "Por recibir". Se oculta con n = 0 (como `#haDevRevisar`).
  - Ambos con `min-height: 44px`. Los números van con `role="status" aria-atomic="true"` en un `visually-hidden` que dice la frase completa (no solo el número).
- **Contador de por revisar (HU-08 E1):** sale de la misma consulta que la lista de §4.3, para que coincida (diferencia 0).

## 5. Pantalla nueva: "Almacén de devoluciones"

### 5.1 Acceso
- Menú de Delivery: entrada **"Almacén de devoluciones"** (`fa-warehouse`), solo con el permiso que hoy permite revisar devoluciones (P-09). Pantalla propia con el mismo contenedor que la Consulta y carga por `.ajax-link`.
- Acceso desde el botón "{n} paquete(s) fuera del almacén" de la Consulta (§4.5).
- Sin el permiso: la entrada de menú no se dibuja; si se entra por la dirección, `Global.manejarError403(xhr)`.
- **Sin pestaña de histórico (PA-5):** las devueltas al comercio y las recibidas ya reasignadas se consultan en el Historial de cada orden y por el estado en la Consulta.

### 5.2 Layout (de arriba abajo, escritorio)
1. **Cabecera:** título `h5 fw-bold` "Almacén de devoluciones" + botón "Actualizar" a la derecha (`btn btn-outline-primary btn-sm rounded-pill fw-bold`, `fa-rotate-right`, 44 px).
2. **Contadores** (`row g-2 mb-3`, patrón de tarjeta de la Consulta, **no clicables**, número dentro del texto), tres tarjetas:
   - "{n} Fuera del almacén": `warning`, `fa-truck-ramp-box`, `text-dark`.
   - "{v} Vencidas": `danger`, `fa-circle-exclamation`, `text-danger`.
   - "{a} En almacén": `secondary`, `fa-warehouse`, `text-dark`.
   - Número `fs-4 fw-bold` + etiqueta `x-small fw-bold text-uppercase`. Son globales (no cambian con filtros).
3. **Pestañas** `nav nav-tabs` `role="tablist"` (flechas izquierda/derecha), dos pestañas: **"Por recibir `n`"** · **"En almacén `a`"** (badge `bg-secondary`).
4. **Filtros** (`row g-2 align-items-end mb-2`, patrón `form-label x-small fw-bold text-muted mb-1` + `input-group input-group-sm`):
   - "N.º de orden" (`input` con `fa-barcode`, admite escáner; Enter busca). En ambas pestañas.
   - "Mensajero" (`form-select-sm`: Todos + mensajeros presentes). Solo en "Por recibir".
   - "Solo vencidas" (`form-check form-switch`). Solo en "Por recibir".
   - "Limpiar filtros" (`btn btn-outline-secondary btn-sm rounded-pill fw-bold`, `fa-filter-circle-xmark`), deshabilitado sin filtros.
5. **Tabla** en `.table-responsive`, mismas clases que la Consulta (`table table-hover align-middle w-100`, `font-size:.82rem`, `thead.table-light`), DataTables con `language: API_URLS.vistas.IdiomaTabla`, `pageLength: 50`.
6. Región `aria-live="polite"` `visually-hidden` para avisos (patrón `#waListasLive`).

### 5.3 Columnas por pestaña
**Por recibir** (devoluciones Pendiente de almacén; HU-04 E4, HU-08 E2). Orden: más antigua primero.
| # | Columna | Render |
|---|---|---|
| 1 | Tiempo | Chip: vencida → `SLS_Estado("Vencida · {n} días", "almacen", "rojo")`; si no → `SLS_Estado("{n} día(s)" / "Hoy", "reloj", "ambar")`. `title` = "Aceptada el {dd/mm/aaaa} a las {h:mm a. m.}". `tabular-nums` |
| 2 | Orden | `fw-bold text-primary` + `fa-file-invoice`; pulsarla abre el Historial (`data-wa-traza`) |
| 3 | Comercio | Texto |
| 4 | Cliente | Texto; vacío → "Sin nombre" |
| 5 | Mensajero con el paquete | `fa-motorcycle text-primary` + nombre en `fw-bold` |
| 6 | Motivo | "El cliente no responde" / "El cliente no quiere el producto" (`HA_Motivo_Devolucion`) |
| 7 | Aceptada | `dd/mm/aaaa h:mm a. m.` + debajo `text-muted x-small` "por {usuario}" |
| 8 | Acciones | Botón visible **"Recibir en almacén"** (`btn btn-primary btn-sm rounded-pill fw-bold`, `fa-warehouse`) + botón **"Historial"** (`btn btn-outline-secondary btn-sm rounded-pill`, `fa-clock-rotate-left`, `aria-label="Historial de la orden {N.º}"`) |

**Desglose por mensajero (HU-08 E2):** encima de la tabla de "Por recibir", una tira `d-flex flex-wrap gap-2` con un botón-chip por mensajero: `btn btn-sm rounded-pill border` "**{mensajero}** · {n}" y, si tiene vencidas, " · {v} vencida(s)" en `text-danger fw-bold`. Pulsar uno aplica el filtro Mensajero (`aria-pressed="true"` en el activo). Orden: más vencidas primero, luego más paquetes.

**En almacén** (devoluciones En almacén; HU-05). Aquí se decide, tras coordinar con el cliente, si la orden se asigna a otro mensajero o se devuelve al comercio.
| # | Columna | Render |
|---|---|---|
| 1 | Orden | Como arriba |
| 2 | Comercio | Texto |
| 3 | Cliente | Texto |
| 4 | Recibida | Fecha y hora + "por {usuario}" + "entregó {mensajero}" |
| 5 | En almacén desde hace | "{n} día(s)" / "Hoy" (`text-muted`, sin color de alerta; no hay regla de vencida para este estado) |
| 6 | Evidencia | Si hay nota o fotos: `fa-note-sticky` / `fa-camera` + "{n} foto(s)" como enlace que abre el Historial en ese evento; si no, "—" |
| 7 | Acciones | **"Asignar"** (`btn btn-success btn-sm rounded-pill fw-bold`, `fa-motorcycle`) + **"Devolver al comercio"** (`btn btn-outline-dark btn-sm rounded-pill fw-bold`, `fa-store`) + "Historial" en menú "Más" (`btn-outline-secondary btn-sm rounded-pill dropdown-toggle`, `aria-label="Más acciones de la orden {N.º}"`, `popperConfig: {strategy:"fixed"}`) |

### 5.4 Estados de la pantalla
| Estado | Por recibir | En almacén |
|---|---|---|
| Cargando (1.ª carga) | Contadores con "…" y `aria-busy="true"`; 5 bloques esqueleto (`.wa-skel-bloque`) con `role="status"` "Cargando devoluciones…" | 3 bloques |
| Recarga | Tabla visible; "Actualizar" con `fa-spin` (anulado con `prefers-reduced-motion`) y deshabilitado | Igual |
| Vacío | `fa-circle-check text-success` + **"No hay paquetes devueltos fuera del almacén."** | **"No hay paquetes en el almacén."** |
| Vacío por filtros | **"Ninguna devolución cumple los filtros."** + "Limpiar filtros" | Igual |
| Error de carga | `alert alert-danger` `role="alert"`: **"No se pudo cargar la lista."** + "Reintentar"; si había datos, se mantienen debajo | Igual |
| 403 | `Global.manejarError403(xhr)` | Igual |
| Deshabilitado | Botones de la fila con `disabled` + spinner mientras su acción se envía; "Limpiar filtros" sin filtros | Igual |
| Éxito | Toast `notificar_succes` (textos en cada modal); la fila sale de la pestaña y los contadores se ajustan; anuncio en la región viva | Igual |
| Fila desactualizada (otro usuario actuó) | `notificar_warning("La devolución ya cambió", "La orden {N.º} ya está {estado actual}. No se hizo ningún cambio.")` + recarga de la pestaña | Igual |

### 5.5 Modal "Recibir en almacén" (HU-04, P-07, P-12)
Bootstrap modal (`modal-dialog-centered modal-fullscreen-sm-down`), no SweetAlert, para validar dentro.
- Cabecera: subtítulo `small text-primary fw-bold text-uppercase` "Recibir en almacén" + título **"Orden {N.º}"** + `btn-close`.
- Resumen (`small text-muted`): "{Comercio} · {Cliente} · {motivo}".
- Fila fija (no editable): **"Entrega: {mensajero}"** con `fa-motorcycle`. Debajo, `text-muted x-small`: "Recibe: {usuario actual} · ahora".
- **Nota (opcional)**: `textarea` `rows=2` `maxlength=300`, contador "{n}/300", placeholder "Ej.: llegó con la caja abierta".
- **Fotos (opcional, hasta 3)**: mismos botones del portal ("Tomar foto" con `capture="environment"` / "Subir foto"), miniaturas 92 × 92 con botón "Quitar foto {n}" (44 px). Al llegar a 3, los botones se deshabilitan con el texto "Máximo 3 fotos".
- Aviso `alert alert-info small d-flex gap-2` (`fa-circle-info`): **"Al recibirlo, la orden queda sin mensajero y lista para asignar o devolver al comercio. El bot vuelve a coordinar la entrega con el cliente."**
- Pie: "Cancelar" (`btn-outline-secondary`) y **"Recibir en almacén"** (`btn-primary`, `fa-warehouse`). Al enviar: `aria-busy`, spinner, ambos deshabilitados. El modal es la confirmación (no hay SweetAlert adicional).
- Foco inicial en la nota; Escape cierra; al cerrar vuelve al botón de la fila (o a la pestaña si la fila ya no existe).
- **Éxito:** `notificar_succes("Paquete recibido", "La orden {N.º} está en el almacén. Ya puedes asignarla o devolverla al comercio.")`.
- **Errores:** foto demasiado grande o de otro tipo → mensaje bajo las fotos `invalid-feedback d-block`: "La foto {n} no se pudo usar. Sube una imagen JPG o PNG." Error de red → `alert alert-danger` dentro del modal: "No se pudo registrar la recepción. Revisa la conexión y vuelve a intentarlo." (el modal no se cierra y conserva nota y fotos). Estado cambiado → texto de §5.4 "La devolución ya cambió".

### 5.6 Modal "Asignar desde el almacén" (HU-05 E1)
`modal-sm modal-dialog-centered`.
- Título **"Asignar orden {N.º}"**. Campo "Mensajero" (`form-select`, cargado con `Global.cargarComboDeliveries`, obligatorio; error "Elige un mensajero.").
- Ayuda `text-muted small`: "El Historial registrará «Reasignada desde el almacén»."
- Pie: "Cancelar" + **"Asignar"** (`btn-success`, `fa-motorcycle`).
- Éxito: `notificar_succes("Orden asignada", "Orden {N.º} asignada a {mensajero} desde el almacén.")`; la fila sale de "En almacén".
- La asignación masiva desde la Consulta también acepta órdenes EN ALMACÉN (§4.2).

### 5.7 Modal "Devolver al comercio" (HU-05 E2-E4, P-05, P-11)
`modal-dialog-centered modal-fullscreen-sm-down`. Acción irreversible: el modal es la confirmación y lleva aviso explícito.
- Cabecera: subtítulo `text-danger` "Devolver al comercio" + **"Orden {N.º} · {Comercio}"**.
- **"Persona del comercio que recibe"** (obligatorio, `input` `maxlength=100`, `required`); error `invalid-feedback`: **"Escribe el nombre de quien recibe en el comercio."**
- **"Nota (opcional)"** `textarea` `maxlength=300` con contador.
- Aviso `alert alert-warning small d-flex gap-2` (`fa-triangle-exclamation`, texto `text-dark`): **"La orden queda cerrada: no se podrá asignar de nuevo ni deshacer. No genera cobro al cliente."** Si la orden es de la API, segunda línea: **"El comercio la verá como «Devolución» en su lista de facturas."**
- Pie: "Cancelar" + **"Devolver al comercio"** (`btn-danger`, `fa-store`). Foco inicial en "Persona del comercio que recibe".
- Éxito: `notificar_succes("Devuelta al comercio", "La orden {N.º} se entregó a {persona} de {Comercio} y quedó cerrada.")`.
- Error de red: alerta dentro del modal "No se pudo registrar la devolución al comercio. Vuelve a intentarlo." (conserva lo escrito).

## 6. Portal del mensajero (/Delivery/Home), mobile-first

### 6.1 Pestaña "Por entregar": dos grupos
El contador de la pestaña (`#mjCntAsignadas`) cuenta solo las órdenes **por entregar**. Dentro de la pestaña, en este orden y solo si tienen elementos, cada grupo con encabezado `mj-eti` + número:
1. **"Llevar al almacén ({n})"** (sus devoluciones Pendiente de almacén). Borde izquierdo de 4 px `#ffc107`; si alguna está vencida, `#dc3545` en esa tarjeta.
2. **"Por entregar ({n})"**: la lista actual.

Además, un aviso en la parte superior de la pestaña si hay alguna vencida: `alert alert-danger small d-flex gap-2` con `fa-warehouse`: **"Tienes {v} paquete(s) devuelto(s) desde hace 3 días o más. Llévalos hoy al almacén."**

### 6.2 Tarjeta "Llevar al almacén" (HU-09 E2, P-04)
Reutiliza `mj-factura`:
- Cabecera: `mj-num` + `SLS_Estado("Llevar al almacén", "almacen", "ambar")` (vencida: `SLS_Estado("Llevar al almacén · vencida", "almacen", "rojo")`).
- `alert alert-warning small` (vencida: `alert-danger`): **"SLS aceptó la devolución. Lleva el paquete al almacén; al recibirlo sale de tu nombre."** Debajo, `small`: "Aceptada el {dd/mm} · hace {n} día(s)".
- Cliente y comercio (`mj-cliente`). **Sin dirección, sin botón "Entregar", sin "Devolver" ni WhatsApp al cliente** (P-04). El paquete no se pasa a otro mensajero: siempre vuelve al almacén.
- **Escaneo QR o "Entregar" sobre esta orden** (por la vía rápida): `notificar_warning("No se puede entregar", "La orden {N.º} es una devolución aceptada. Llévala al almacén.")`.

### 6.3 Textos actuales que cambian en el portal
- Modal "Devolver" (aviso `alert-info`): **"SLS revisa la evidencia. La factura sigue a tu nombre hasta que SLS acepte la devolución; después tienes que llevar el paquete al almacén. Una devolución no genera pago."**
- Tarjeta con devolución "Por revisar": se mantiene ("Pediste devolverla. Sigue a tu nombre…"), porque mientras está Por revisar sí puede entregarla si el cliente aparece (cierra como Cancelada, HU-07 E3).
- Pestaña Historial: `MJ_Estado_Devolucion` usa la columna "Portal" de §3. Resumen de chips: se añade `SLS_Estado("{n} en el almacén", "almacen", "gris")` cuando aplica.

### 6.4 Estados del portal
| Estado | Comportamiento |
|---|---|
| Cargando | Igual que hoy (lista con "Cargando…"); el grupo nuevo no se pinta hasta tener datos |
| Vacío | Si no hay ningún grupo: texto actual de "sin facturas". Un grupo vacío no se muestra |
| Error | Actual: `notificar_error("Sin conexión", …)` |
| Deshabilitado | La tarjeta "Llevar al almacén" no tiene acciones; sin cambios en el resto |
| Éxito | Sin acciones nuevas en el portal: la tarjeta desaparece cuando el almacén recibe el paquete (siguiente carga) |

## 7. Historial de la orden (HU-10, HU-11)
Eventos nuevos en `WA_Traza.js` (mismo formato `ev(título, icono, familia, [detalles])`, con fecha, hora y usuario como el resto):
| Evento | Título | Icono · familia | Detalle |
|---|---|---|---|
| Solicitada | "Devolución solicitada por {mensajero}" | `fa-rotate-left` · ambar | "Motivo: {motivo}" · "{n} foto(s)" |
| Rechazada | "Devolución rechazada" | `fa-ban` · rojo | "Nota: {nota}" · "Sigue con {mensajero}" |
| Aceptada | "Devolución aceptada: pendiente de almacén" | `fa-warehouse` · ambar | "{mensajero} debe llevar el paquete al almacén" |
| Recibida en almacén | "Recibida en el almacén" | `fa-warehouse` · verde | "Recibió {usuario} · entregó {mensajero}" · "Nota: {nota}" · enlace **"Ver fotos ({n})"** (miniaturas 92 × 92 como en Devoluciones, `alt="Foto {n} de la recepción en almacén"`) |
| Reasignada desde el almacén | "Reasignada desde el almacén a {mensajero}" | `fa-motorcycle` · azul | — |
| Devuelta al comercio | "Devuelta al comercio" | `fa-store` · indigo | "Recibió {persona} · registró {usuario}" · "Nota: {nota}" |
| Cancelada por entrega | "Devolución cancelada: entregada al cliente" | `fa-circle-check` · gris | "Entregó {mensajero}" |
| Corrección de datos | "Devolución cerrada por corrección de datos" | `fa-screwdriver-wrench` · gris | "Cerrada por corrección: la orden fue reasignada antes de la recepción en almacén" |

- El evento existente "Coordinación reiniciada tras la devolución" aparece ahora después de "Recibida en el almacén" (P-12), sin cambiar su texto.
- Una devolución cerrada no muestra la alerta "devolución por revisar" (HU-10 E2).

## 8. Accesibilidad (WCAG 2.1 AA)
- **Contraste ≥ 4.5:1:** `SLS_Estado` ya usa `text-dark` sobre ámbar y blanco sobre rojo/verde/azul/gris de Bootstrap; los chips del Historial usan `FAMILIAS` de `WA_Chips` (verificadas). `alert-warning` con `text-dark`. `btn-outline-dark` / `btn-outline-danger` sobre blanco > 4.5:1. Los bordes de color del portal son decorativos (el estado va en texto).
- **Color nunca solo:** cada estado y "vencida" llevan texto ("Vencida · 4 días", "Llevar al almacén · vencida").
- **Objetivos ≥ 44 × 44 px:** botones de fila, botón "Historial", menús "Más", chips de mensajero, quitar foto, pestañas (`min-height: 44px`). Separación ≥ 8 px (`gap-2`).
- **Foco visible:** `:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 2px }` en la pantalla nueva (mismo valor que Sin coordinar); en el portal, el actual `.mj-tab:focus-visible`.
- **Teclado:** orden cabecera → pestañas (flechas) → filtros → chips de mensajero → tabla → paginación. Menús desplegables con flechas, Enter y Escape. Modales atrapan el foco, Escape cierra y el foco vuelve al disparador. Enter en "N.º de orden" busca.
- **Anuncios:** contadores y resultados con `role="status" aria-atomic="true"` y frase completa ("3 paquetes fuera del almacén, 1 vencido"), no el número suelto. Errores con `role="alert"`. Panel de omitidas de la masiva con `role="status"`.
- **Formularios:** `label` asociado, `aria-describedby` al contador y al error, `aria-invalid="true"` en error. Fotos con `alt` descriptivo.
- **Movimiento:** solo spinners, anulados con `prefers-reduced-motion`.

## 9. Responsive
- **Almacén de devoluciones:**
  - ≥ 992 px: tabla completa; contadores `col-lg-4` (3 en fila); filtros `col-lg-3`.
  - 768–991 px: contadores `col-md-4`; filtros `col-md-4`; en la tabla se oculta "Comercio" (se muestra bajo la orden en `x-small text-muted`, sin perder el dato).
  - < 768 px: contadores `col-4` (3 en fila, solo número + etiqueta corta: "Fuera", "Vencidas", "Almacén"); filtros plegados tras el botón "Filtros" con badge de filtros activos (`w-100`, 44 px); tira de mensajeros con desplazamiento horizontal (`overflow-x:auto`, sin barra oculta).
  - < 576 px: tabla en tarjetas (`wa-tabla-mov` con `data-label` por celda). Primera línea: chip de tiempo + orden. Acción principal ("Recibir en almacén" / "Asignar") a ancho completo; "Historial"/"Más" y "Devolver al comercio" debajo, a ancho completo. Pestañas `nav-fill` (2 mitades). Modales `modal-fullscreen-sm-down`.
- **Portal del mensajero (mobile-first, base 360 px):** una columna; grupos uno debajo de otro; en ≥ 768 px el portal mantiene su ancho máximo actual (sin cambios).
- **Consulta:** las 5 tarjetas de estado `col-6` en móvil (la quinta ocupa media fila) y `col-md` en ≥ 768 px; los dos botones de devoluciones `w-100` en < 576 px.

## 10. Decisiones visuales para README
- **Sin traspasos entre mensajeros:** todo paquete devuelto vuelve al almacén. Desde el almacén se decide, tras coordinar con el cliente, si se asigna a otro mensajero o se devuelve al comercio.
- **Almacén de devoluciones:** pantalla propia con dos pestañas (Por recibir, En almacén) y tres contadores fijos. Reutiliza tabla, chips y modales del panel, sin estilos nuevos.
- **Vencidas en rojo con texto:** un paquete devuelto con 72 horas o más fuera del almacén se marca "Vencida · n días". El color siempre va acompañado de texto.
- **Bloqueos que explican qué hacer:** Quitar y Asignar muestran un aviso con el siguiente paso en lugar de un error genérico. La asignación masiva lista qué órdenes omitió y por qué.
- **Portal del mensajero por grupos:** "Llevar al almacén" y "Por entregar", en ese orden. Una orden pendiente de almacén no tiene botón Entregar.

## 11. Textos propuestos para Novedades (HU-12, el frontend los ajusta)
- Interno · Nuevo: "Almacén de devoluciones: recibe en el almacén los paquetes devueltos, asígnalos de nuevo o devuélvelos al comercio. Dónde: menú Delivery > Almacén de devoluciones."
- Interno · Mejorado: "No se puede quitar ni reasignar una orden con una devolución sin cerrar; la asignación masiva te dice qué órdenes omitió. Dónde: Asignación y Consulta Delivery."
- Mensajero · Nuevo: "Las devoluciones aceptadas aparecen en «Llevar al almacén»: lleva el paquete al almacén para que salga de tu nombre. Dónde: Por entregar."

## 12. Necesidades de datos para el architect (sin contratos)
- **Por recibir:** id de devolución, N.º de orden, comercio, cliente, mensajero actual (id y nombre), mensajero que pidió (si difiere), motivo, fecha/hora de aceptación y usuario que aceptó, días transcurridos y marca de vencida (72 h naturales, calculadas con la hora del servidor), si la orden es de la API.
- **En almacén:** fecha/hora de recepción, usuario que recibió, mensajero que entregó, nota, número de fotos y sus URL.
- **Contadores:** fuera del almacén, vencidas, en almacén; desglose por mensajero (total y vencidas). El contador de "por revisar" debe salir de la misma consulta que su lista.
- **Respuestas de acciones:** un código por motivo de bloqueo (por revisar, pendiente de almacén, devuelta al comercio, recibida en caja #145, conflicto) con N.º de orden, mensajero y fecha para componer los textos; en la masiva, tres listas de omitidas con N.º y motivo/estado.
- **Recepción de dinero:** lista de órdenes excluidas por devolución en "Recibir todas".
- **Portal:** por orden, estado de la devolución, fecha de aceptación y vencida.
- **Historial:** los eventos de §7 con usuario, fecha/hora y datos de detalle.
- **Permisos:** el mismo que hoy da acceso a "Devoluciones por revisar" (P-09) para la pantalla y sus acciones.

## 13. Preguntas abiertas (todas cerradas)
| # | Pregunta | Resolución |
|---|---|---|
| PA-1 | "3 días" (P-06): ¿naturales (72 h) o hábiles? | Aprobado por el dueño: 72 h naturales desde la aceptación |
| PA-2 | ¿Puede el mensajero B rechazar el traspaso? | No aplica: sin traspasos (decisión del dueño 14/12/2026) |
| PA-3 | ¿Quién anula un traspaso? | No aplica: sin traspasos (decisión del dueño 14/12/2026) |
| PA-4 | Tras un traspaso confirmado, ¿B entrega o lleva al almacén? | No aplica: sin traspasos (decisión del dueño 14/12/2026) |
| PA-5 | ¿Pestaña de histórico en la pantalla Almacén? | Aprobado por el dueño: sin pestaña de histórico; se consulta por el Historial de cada orden y por el estado en la Consulta |
| PA-6 | ¿"DEVUELTA AL COMERCIO" necesita tarjeta de estado propia en la Consulta? | Aprobado por el dueño: solo badge en la tabla |

## 14. Trazabilidad
- Memoria: se leyeron directamente del vault la spec y los UX previos (las herramientas de grafo de Obsidian no están disponibles en esta sesión).
- Código revisado (solo lectura): `Home_Administrativo.js` (devoluciones y masiva), `Home_A_F_D_Asignacion.js` (Quitar/Asignar), `_MD_Delivery_Envios_Asignar_Masiva.cshtml`, `_Home_A_Delivery_Asignacion.cshtml`, `_Home_A_Delivery_Consulta.cshtml`, `Mensajero.js`, `Views/Delivery/Mensajero.cshtml`, `Mensajero.css`, `_Layout.cshtml` (`SLS_Estado`, `SLS_ICO_MAP`), `WA_Chips.js` (`FAMILIAS`), `WA_Traza.js`, `Caja_Recepcion.js`.
- `search.py "confirmation destructive action" --domain ux` → "Confirmation Dialogs" y "Confirmation Messages": aplicado a Devolver al comercio (modal con aviso irreversible) y toasts de éxito.
- `search.py "batch operation partial results" --domain ux` → solo "No Results" (sin coincidencia directa): **fallback sin coincidencia**; se aplicó su pauta "no dejar callejones sin salida" al panel de omitidas con motivo por orden.
- `search.py "status badge color text" --domain ux` → "Contextual Live Badge Updates", "Color Contrast", "Color Only": aplicado a contadores con frase completa en `role="status"` y chips con texto.
- `search.py "mobile touch target" --domain ux` → "Touch Target Size" y "Touch Spacing": 44 px y `gap-2`.
- No se generó design system: se reutiliza el estilo existente por instrucción del orquestador.

## 15. Registro de cambios
| Fecha | Cambio |
|---|---|
| 14/12/2026 | Decisión del dueño: sin traspasos entre mensajeros; todo paquete devuelto vuelve al almacén. Se elimina todo lo de traspaso (pestaña, modales, grupo y botón del portal, bloqueo, contador, eventos de Historial); la pantalla Almacén queda con Por recibir y En almacén y tres contadores; PA-2/3/4 cerradas como no aplica; PA-1 (72 h naturales), PA-5 (sin histórico) y PA-6 (solo badge) aprobadas. Estado: APROBADO. |

Diseño UX listo para el arquitecto.
