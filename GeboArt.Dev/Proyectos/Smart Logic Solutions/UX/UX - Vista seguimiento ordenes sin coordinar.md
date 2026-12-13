---
tags: [Smart Logic Solutions, ux]
tipo: ux
issue: 165
entrega: 1 (MVP, hotfix v2.12.5)
fecha: 2026-12-13
modo: continuo (el dueño no revisa el diseño)
---

# UX - Vista seguimiento ordenes sin coordinar (entrega 1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Vista seguimiento ordenes sin coordinar|Spec - Vista seguimiento ordenes sin coordinar]] (HU-01 a HU-13) · Base visual: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX - Bot WhatsApp y trazabilidad por factura]]

**Stack visual:** el existente (Bootstrap 5 + jQuery + DataTables + SweetAlert + Font Awesome 6 + `CSS/WhatsAppBot/WhatsAppBot.css`). Sin librerías ni design system nuevos: no hay `design-system/` y los "tokens" son las familias de color de `WA_Chips.js` (`FAMILIAS`, contraste ≥ 4.5:1 ya verificado) y las clases `wa-*`. Lo nuevo va en `WhatsAppBot.css` con prefijo `wa-sc-`.

## 1. Acceso
- Menú de Delivery: entrada **"Sin coordinar"** (icono `fa-circle-pause`), solo si `puedeAsignar_Delivery` (interno). Pantalla propia con el mismo contenedor que la Consulta.
- Acceso rápido opcional en `.wa-accesos` de la Consulta (mismo patrón que "Listas por ruta", `WA_Listas_Ruta.montar`): botón `btn btn-outline-danger btn-sm rounded-pill fw-bold` "Sin coordinar · {n}".

## 2. Layout (de arriba abajo)
1. **Cabecera:** título `h5 fw-bold` "Órdenes sin coordinar" + estado en vivo a la derecha con `WAListas.htmlConexion(estado)` (`.wa-conexion`: Conectando / En vivo / "Sin conexión en vivo · Actualizar") y botón "Actualizar" (`btn-outline-primary btn-sm rounded-pill wa-btn-44`, `fa-rotate-right`).
2. **Contadores (globales, no cambian con filtros):** fila `row g-2 mb-3` con 3 tarjetas, mismo patrón que las tarjetas de estado de `_Home_A_Delivery_Consulta.cshtml` (`card bg-{c} bg-opacity-10 border-{c} border-opacity-25 shadow-sm h-100`) pero **no clicables** (sin `cursor:pointer` ni `onclick`):
   - Pendientes: `secondary`, `fa-list-check`, texto `text-dark`.
   - Por vencer: `warning`, `fa-hourglass-half`, texto `text-dark` (el ámbar sobre blanco no llega a 4.5:1).
   - Vencidas: `danger`, `fa-circle-exclamation`, `text-danger`.
   - Número grande `fs-4 fw-bold` + etiqueta `x-small fw-bold text-uppercase`. El número va dentro del texto ("12 Pendientes"), nunca solo con color.
3. **Pestañas:** `nav nav-tabs` con `role="tablist"`: "Pendientes `<span class="badge bg-secondary">n</span>`" y "Gestionadas hoy `<span class="badge bg-secondary">n</span>`". Flechas izquierda/derecha entre pestañas (patrón ARIA tabs de Bootstrap).
4. **Filtros (solo en Pendientes; se ocultan en Gestionadas hoy):** `row g-2 align-items-end mb-2`, mismos `form-label x-small fw-bold text-muted mb-1` + `input-group input-group-sm` que la Consulta:
   - Ruta (`form-select-sm`): Todas, R1, R2, R3, R4, Sin ruta.
   - Empresa (`form-select-sm`): Todas + empresas presentes.
   - Motivo (`form-select-sm`): Todos + textos de §3.
   - Fecha de entrega desde / hasta: los mismos `.datepicker` con `fa-calendar-alt` / `fa-calendar-check`.
   - "Limpiar filtros" (`btn btn-outline-secondary btn-sm rounded-pill fw-bold wa-btn-44`, `fa-filter-circle-xmark`), deshabilitado si no hay filtros.
   - Se aplican al cambiar (sin botón "Consultar") y nunca alteran el orden del servidor (HU-03).
5. **Tabla** dentro de `.table-responsive`, mismas clases que la Consulta: `table table-hover align-middle w-100`, `font-size:.82rem`, `thead.table-light`, `tr.text-muted.x-small.text-uppercase`. DataTables con `ordering:false` (manda el orden del servidor), `pageLength:50`, `lengthMenu` de la Consulta, `language: API_URLS.vistas.IdiomaTabla`, `dom` sin botones (`l` + `f` / `tr` / `i` + `p`). Se conserva el buscador `f`.
6. Región oculta `aria-live="polite"` (`visually-hidden`) para avisos en vivo (patrón `#waListasLive`).

## 3. Columnas de "Pendientes"
| # | Columna (`data-label`) | Render |
|---|---|---|
| 1 | Urgencia | **Semáforo:** `C.htmlChip({familia, icono, texto, title})` de `WA_Chips.js`. Vencida → `rojo` `fa-circle-exclamation` "Vencida"; Por vencer → `ambar` `fa-hourglass-half` "Por vencer · faltan 1 h 20 min"; A tiempo → `verde` `fa-circle-check` "A tiempo"; Sin ruta → `gris` `fa-circle-minus` "Sin ruta". El `title` y el `visually-hidden` dicen "Salida de R2 a las 1:30 PM". El texto siempre está visible (no depende del color). |
| 2 | Factura | `WAPanel.numeroFactura(row)` si existe; si no, `fw-bold text-primary` + `fa-file-invoice` (como la Consulta). Pulsarla abre el Historial. |
| 3 | Empresa | Texto `text-wrap-custom`. |
| 4 | Cliente | Nombre (`text-wrap-custom`); si está vacío, "Sin nombre" en `.tz-sin-nombre`. Debajo, en `.wa-col`, las marcas en vivo: `wa-chip--teal` `fa-comments` "El cliente respondió · 10:42 AM" y `wa-chip--cian` `fa-location-dot` "Ubicación recibida". |
| 5 | Celular | Con `formatoCelular` (`WA_Traza.js`). Si no es válido: `.wa-sin` "Celular no válido". |
| 6 | Ruta | "R2 · 1:30 PM" (salida con `C.hora12De24`); "Sin ruta" en `.wa-sin`. |
| 7 | Entrega | `dd/mm/aaaa` (`C.ddmmaaaa`); "—" si es "Sin ruta". |
| 8 | Motivo | Texto de §3, nunca el código interno. |
| 9 | Sin coordinar desde | "2 h 30 min" (S-9) con `font-variant-numeric: tabular-nums`; `title` = fecha y hora exactas. Se recalcula cada 60 s en el cliente junto con el semáforo y los contadores. |
| 10 | Acciones | Menú de §4. |

**Textos de motivo (§3; ajustan S-8 al plazo configurable, sin fijar 48):** PLAZO_48H/sin respuesta → "Sin respuesta en {plazo}" (`C.plazoTexto`), PLAZO_48H/NO_DISPONIBLE → "No disponible al vencer el plazo", PLAZO_48H/SIN_WHATSAPP → "Sin WhatsApp", SEGUNDA_DEVOLUCION → "Segunda devolución", DEVOLUCION_SIN_CONTACTO → "Devolución sin contacto posible", RECHAZO_CLIENTE → "El cliente rechazó el producto". Son los mismos textos del filtro Motivo.

**Fila nueva en vivo:** clase `table-warning` durante 4 s, sin animación (respeta `prefers-reduced-motion`), y aviso en la región en vivo: "Nueva orden sin coordinar: factura N". Las filas que salen se quitan sin aviso visual, pero se anuncian. Se conserva el foco (patrón `claveFoco` / `restaurarFoco` de `WA_Listas_Ruta.js`).

## 4. Menú de acciones por fila
- Disparador: `btn btn-outline-secondary btn-sm rounded-pill fw-bold wa-btn-44 dropdown-toggle` con texto visible "Acciones" y `aria-label="Acciones de la factura N"`. Bootstrap dropdown con `popperConfig: { strategy: "fixed" }` para que `.table-responsive` no lo recorte.
- Elementos (`dropdown-item`, `min-height:44px`):
  1. **Historial** (`fa-clock-rotate-left`): `data-wa-traza="{CodigoId}"`, que abre el modal existente de `WA_Traza.js`. Al cerrarlo se conservan los filtros, la página y el scroll (HU-07).
  2. **Contactar** (`fa-phone`): con un celular no válido, `disabled` + `aria-disabled="true"` y el texto "Contactar · Celular no válido".
  3. **Completar datos** (`fa-user-pen`): solo se dibuja si `puedeModificar_Delivery`.
  4. `dropdown-divider` + **Marcar como gestionada** (`fa-clipboard-check`, `text-danger`).

### 4.1 Modal "Marcar como gestionada" (Bootstrap modal, no SweetAlert)
Es un modal para que las actualizaciones en vivo no lo cierren (HU-12) y para poder validar la nota dentro de él.
- Cabecera: "Marcar como gestionada · Factura N"; botón cerrar `btn-close wa-btn-44`.
- Cuerpo: resumen en `.tz-resumen` (cliente, empresa, motivo y chip del semáforo) + `.wa-franja--gris`: "El bot no volverá a escribir al cliente." + nota con el mismo marcado que `campoNota("…", true, "Nota (obligatoria)")` de `WA_Traza.js`: `textarea` con `maxlength=500` y `required`, contador `n/500` y `invalid-feedback` con el texto "Escriba una nota de 1 a 500 caracteres". Se valida con `T.validarNota(nota, true)`.
- Pie: "Cancelar" (`btn-outline-secondary rounded-pill fw-bold wa-btn-44`) y "Marcar como gestionada" (`btn-danger rounded-pill fw-bold wa-btn-44`). Mientras se envía, `aria-busy` + spinner (patrón `ocupado(btn)`). No hay una segunda confirmación: el modal ya es la confirmación.
- Foco: al abrir, en el textarea. Escape cierra. Al cerrar, el foco vuelve a "Acciones" de la fila; si la fila ya no existe, va a la pestaña "Pendientes".
- Éxito: se cierra, `Global.notificar_succes("Orden gestionada", "Factura N gestionada.")`, la fila sale y se ajustan los contadores y el badge de "Gestionadas hoy".
- Conflictos: se cierra y se muestra `Global.notificar_warning` con "Esta orden ya fue gestionada por {usuario} a las {hora}" o "Esta orden ya no está sin coordinar". La fila sale.
- Si la orden sale de la lista por el tiempo real con el modal abierto, el modal no se cierra: muestra un `alert` `.wa-franja--gris` `role="alert"` con el motivo, deshabilita el botón de confirmar y cambia "Cancelar" por "Cerrar".

### 4.2 Modal "Completar datos"
- Cuerpo: `T.htmlFormDatos(cab)` de `WA_Traza.js` **visible** (sin `hidden`), con `camposEditables`, `T.validarDatos`, `mostrarErroresDatos` y el resultado de `T.mensajeCompletar(r)` en `notificar_succes`. Los botones del formulario (`Guardar datos` `btn-warning` / `Cancelar`) actúan como pie.
- Foco inicial: `primerCampo(cab)`. Tras guardar se cierra y la fila se refresca (≤ 5 s). Ante un error del servidor, los mensajes van dentro del campo, igual que en el Historial.

### 4.3 Modal "Contactar" (`modal-dialog modal-sm modal-dialog-centered`)
- Título: "Contactar a {cliente}". Muestra el número formateado `fs-5 fw-bold` y el texto "No cambia el estado de la orden ni envía mensajes desde el número del bot."
- Botones `w-100 rounded-pill fw-bold wa-btn-44` apilados:
  - "Llamar" (`<a href="tel:…">`, `btn-outline-primary`, `fa-phone`).
  - "Abrir WhatsApp" (`<a href="https://wa.me/…" target="_blank" rel="noopener">`, `btn-success`, `fa-brands fa-whatsapp`).
  - "Copiar número" (`btn-outline-secondary`, patrón `copiar` + anuncio "Número copiado").

## 5. Pestaña "Gestionadas hoy" (solo lectura)
- Misma tabla base. Columnas: Hora (más reciente primero), Factura, Empresa, Cliente, Motivo, Gestionada por, Nota y una última columna con el botón Historial (`C.botonTraza(...)`, `wa-btn-traza`).
- Nota completa sin recortar: `white-space: pre-wrap; overflow-wrap: anywhere`, como `.wa-cfg-valor` pero sin caja.
- Sin menú de acciones.

## 6. Estados
| Estado | Pendientes | Gestionadas hoy |
|---|---|---|
| Cargando (1.ª carga) | Contadores con "…" y `aria-busy="true"`; en lugar de la tabla, 5 `.wa-skel-bloque` con `role="status"` y texto oculto "Cargando órdenes sin coordinar…" | 3 `.wa-skel-bloque` |
| Recarga / en vivo | Sin esqueleto: la tabla se mantiene y el botón "Actualizar" muestra `fa-spin` (anulado con `prefers-reduced-motion`) | Igual |
| Vacío | `.wa-vacio` centrado: `fa-circle-check text-success` + "No hay órdenes sin coordinar pendientes"; contadores en 0 | "Todavía no se gestionó ninguna orden hoy." |
| Vacío por filtros | "Ninguna orden cumple los filtros." + botón "Limpiar filtros" | — |
| Error de carga | `.wa-filtros-error` `role="alert"`: "No se pudo cargar la lista." + `wa-reintentar` "Reintentar". Si hay datos previos, se mantienen debajo | Igual |
| Sin conexión en vivo | `htmlConexion("sinConexion")` + botón "Actualizar"; al reconectar recarga sola (HU-12) | Igual |
| 403 | `Global.manejarError403(xhr)` (aviso estándar), sin datos | Igual |
| Deshabilitado | "Contactar · Celular no válido"; "Limpiar filtros" sin filtros activos; confirmar mientras se envía | — |
| Éxito | Toasts `Global.notificar_succes` | — |

## 7. Móvil y tablet
- **< 576 px:** la tabla lleva la clase `wa-tabla-mov` (ya existe en `WhatsAppBot.css`: tarjetas con `data-label`). Hay que poner `data-label` a cada `td` en `createdRow`, como en la Consulta. Las celdas Urgencia y Factura van en la primera línea de la tarjeta, sin etiqueta (`wa-sc-cab`). Acciones ocupa el ancho completo (`w-100`).
- **Contadores:** `col-4` en una fila en todos los tamaños. En < 576 px solo se ven el número y la etiqueta corta (sin icono).
- **Filtros:**
  - < 768 px: se pliegan en un `collapse` tras el botón "Filtros" con un badge del número de filtros activos (`wa-btn-44 w-100`). Cada campo ocupa `col-12`.
  - 768 a 991 px: `col-md-4`.
  - ≥ 992 px: `col-lg-2`.
- **Pestañas:** `nav-fill`. **Modales:** `modal-fullscreen-sm-down` en Gestionar y Completar datos.
- Todos los objetivos táctiles tienen ≥ 44 px (`wa-btn-44`, `form-select`/`form-control` con `min-height:44px` en la vista) y foco `outline: 3px solid #1d4ed8` (se añade `#waScPagina :focus-visible` a la regla existente).

## 8. Accesibilidad (WCAG 2.1 AA)
- Contraste: se usan las familias de `WA_Chips` (≥ 4.5:1) y el ámbar siempre con `text-dark`.
- Color nunca como única señal: el semáforo y los contadores llevan texto.
- Objetivos ≥ 44 px y foco visible en todos los controles.
- Teclado:
  - Orden de tabulación: pestañas → filtros → buscador → filas → paginación.
  - El dropdown se maneja con flechas, Enter y Escape.
  - Los modales atrapan el foco y lo devuelven al cerrar.
- Anuncios en vivo con `aria-live="polite"`, agrupados como mucho 1 cada 5 s.

## 9. Umbral "por vencer" (HU-06)
- En Opciones > Bot WhatsApp, en la sección de horarios de ruta, va un campo numérico con el mismo patrón `wa-cfg-*` que los demás (`.wa-cfg-input`, sufijo "horas", rango 1–12).
- Error en `invalid-feedback`: "Indique un número entero de horas entre 1 y 12".
- Ayuda: "Una orden pasa a «Por vencer» cuando faltan menos de estas horas para la salida de su ruta."

## 10. Necesidades de datos (para el architect, sin contrato)
- **Por fila:** CodigoId, NFactura, Empresa, Cliente, Celular, celular válido (sí/no), RutaReferencia (o ninguna), su hora de salida y fecha, MotivoSinCoord, Submotivo, SinCoordUtc, última respuesta del cliente (hora), UbicacionTrasCierre, y los datos que pide `camposEditables` (EstadoOrden/DatosFaltantes, o una marca "sin WhatsApp").
- **Cabecera:** el umbral X en horas, el plazo en horas, la hora del servidor (para calcular el semáforo en el cliente) y los permisos asignar y modificar.
- **Gestionadas hoy:** GestionadaUtc, GestionadaPorNombre y GestionadaNota.

## 11. Preguntas abiertas (no bloquean)
- `camposEditables` solo habilita el celular con `EstadoOrden = SIN_WHATSAPP`. En `SIN_COORDINACION` con submotivo `SIN_WHATSAPP`, el servidor debe dar `DatosFaltantes` con CELULAR o una marca equivalente (lo decide el architect).
- Formato del número para `tel:` y `wa.me` (prefijo 1 de RD): lo confirma el architect.

## 12. Trazabilidad
- `search.py "status indicator color text" --domain ux` → "Color Only" (texto + icono además del color) y "Color Contrast" ≥ 4.5:1. Aplicado al semáforo y a los contadores.
- `search.py "data table mobile responsive" --domain ux` → "Table Handling" (tarjetas en móvil). Aplicado con `wa-tabla-mov`.
- No se generó un design system porque la vista reutiliza el estilo existente, por instrucción del orquestador.

Diseño UX listo para el arquitecto.

---

## Entrega 2 (HU-20, HU-21)

Fecha: 2026-12-13 · Historias cubiertas: HU-20 "Abrir en ventana aparte" y HU-21 "Aviso de sesión expirada" (Spec §5). Modo continuo: las decisiones de diseño que la spec no fija se marcan **DECISIÓN UX** y las que debe confirmar el dueño están en E2.10.

**Stack visual:** el mismo de la entrega 1 (Bootstrap 5 + jQuery + DataTables + SweetAlert + Font Awesome 6 + `WhatsAppBot.css` con prefijo `wa-sc-`). No hay librerías ni tokens nuevos. Los colores salen de las familias de `WA_Chips.js` y de las clases de alerta de Bootstrap ya usadas en la vista (`alert-danger`, `alert-warning`).

**Hechos de la vista actual que condicionan el diseño** (verificados en el worktree, rama `hotfix/165-vista-sin-coordinar`):
- `Sin_Coordinar.cshtml` usa `_Layout.cshtml` en carga completa y no usa layout cuando se carga por AJAX (`.ajax-link` del menú). Hoy no existe ningún modo sin menú lateral.
- `Layout.js` borra la dirección de la barra (`history.replaceState` a la raíz) y redirige al login ante cualquier 401 (`$.ajaxSetup`). `Global.manejarError403` también redirige al login con un 401. Por eso hoy, si la sesión expira, la vista salta al login sin aviso, o se queda mostrando datos viejos si no hace ninguna petición.
- La vista no consulta la red de forma periódica: solo recibe avisos del hub y recalcula en el cliente cada 60 s. Sin una comprobación periódica de la sesión, no se cumple "en 1 minuto o menos" (HU-21).
- `AccesoController.Index` lleva a un usuario que ya entró a su inicio (`Home_Administrador`), no a la pantalla de origen. Hoy no hay "volver a donde estaba" después del login.

### E2.1 Botón "Abrir en ventana aparte" (HU-20)
- **Ubicación:** en la cabecera de la vista, entre el estado de conexión (`#waScConexion`) y "Actualizar". Orden de la cabecera: título → estado en vivo → **Abrir en ventana aparte** → Actualizar.
- **Marcado visual:** `btn btn-outline-secondary btn-sm rounded-pill fw-bold wa-btn-44`, icono `fa-solid fa-up-right-from-square` (`aria-hidden="true"`) y texto visible **"Abrir en ventana aparte"**. Para lectores de pantalla, el nombre accesible es "Abrir en ventana aparte (se abre una ventana nueva)", con un `visually-hidden`, igual que "Abrir WhatsApp".
- **Ayuda (`title`):** "Abre esta lista sola, sin el menú, para tenerla siempre a la vista junto a otras pantallas."
- **Dónde se muestra:**
  - Solo en la ventana principal. Dentro de la ventana aparte no se dibuja.
  - Solo desde 768 px de ancho (`d-none d-md-inline-flex`), **DECISIÓN UX**: en teléfono el navegador abre una pestaña y no una ventana, así que el botón no aporta nada.
- **Permisos:** el botón solo existe dentro de la vista, que ya exige `FACTURA_DELIVERY_ASIGNAR` (HU-02).

### E2.2 Comportamiento de la ventana aparte (HU-20)
**Al pulsar el botón:**
1. Si no hay ninguna ventana aparte abierta, se abre una ventana emergente nueva (no una pestaña) con el tamaño recordado (E2.3). La primera vez mide **1100 × 800 px**, recortado al tamaño de la pantalla (**DECISIÓN UX**: deja ver la tabla completa en escritorio y cabe junto a otra ventana en un monitor ancho).
2. Si ya hay una ventana aparte abierta, no se abre otra: se trae al frente **sin recargarla** (conserva filtros, pestaña, página y cualquier ventana de acción abierta). Todas las aperturas usan el mismo nombre fijo de ventana.
   - Si el navegador no permite traerla al frente, la vista principal muestra durante 6 s un aviso `alert alert-info py-2 small` con `role="status"` en `#waScAviso`: **"La ventana aparte ya está abierta. Búsquela en la barra de tareas."**
3. Si el navegador bloquea la ventana emergente, se muestra en `#waScAviso` un aviso `alert alert-warning py-2 small` con `role="alert"`: **"Su navegador bloqueó la ventana aparte. Permita las ventanas emergentes para este sitio y vuelva a pulsar «Abrir en ventana aparte»."** No se abre nada en su lugar.
4. Al abrirse bien, la región en vivo `#waScLive` anuncia: "Se abrió la vista en una ventana aparte." La vista principal no cambia y sigue funcionando.

**Qué se oculta en la ventana aparte:**
- El menú lateral, la cabecera del sistema (barra superior con reloj, usuario y "Actuar como"), el pie y el aviso de Novedades (`Tutor.js`).
- El botón "Abrir en ventana aparte".
- No se añade ninguna barra propia. La primera línea de la ventana es la cabecera de la vista (título "Órdenes sin coordinar", estado en vivo, "Actualizar").

**Qué se mantiene igual que en la entrega 1:**
- Contadores, pestañas, filtros, tabla, tiempo real, recálculo cada 60 s y todas las acciones (Historial, Contactar, Completar datos y Marcar como gestionada), con los mismos modales.
- Margen interior de la página `px-2 py-2`, porque ya no hay menú alrededor.

**Título de la ventana** (lo que se ve en la barra de tareas; **DECISIÓN UX**, sirve para vigilarla minimizada). Se actualiza con cada recálculo y cada actualización en vivo:
| Situación | Título |
|---|---|
| Normal, sin vencidas | "(12) Sin coordinar · SLS" (12 = pendientes) |
| Con vencidas | "(12 · 3 vencidas) Sin coordinar · SLS" |
| Sin pendientes | "Sin coordinar · SLS" |
| Cargando la primera vez | "Cargando… · Sin coordinar · SLS" |
| Sesión expirada (E2.5) | "Sesión expirada · Sin coordinar · SLS" |
| Sin permiso (E2.6) | "Sin acceso · Sin coordinar · SLS" |

**Dirección de la ventana:** debe ser propia y estable, sin que `Layout.js` la borre, para que la ventana se pueda recargar (F5) y volver a ella después del login. La forma la decide el architect (E2.9).

### E2.3 Qué se recuerda y dónde (HU-20)
| Qué | Ventana aparte | Ventana principal | Dónde |
|---|---|---|---|
| Tamaño (ancho y alto) | Sí, se guarda al cambiar el tamaño y al cerrar | No aplica | En este navegador (almacenamiento local), por usuario |
| Posición en la pantalla | Sí, si el navegador lo permite (**DECISIÓN UX**, E2.10 P-E2-1) | No aplica | Igual |
| Filtros (ruta, empresa, motivo, entrega desde y hasta) | Sí, se guardan en cada cambio | Solo para volver tras iniciar sesión (HU-21) | Igual, con un juego de filtros distinto para cada ventana |
| Pestaña activa (Pendientes o Gestionadas hoy) | Sí (**DECISIÓN UX**) | No | Igual |
| Página y búsqueda de la tabla | No: siempre página 1 y sin búsqueda | No | — |

- **Por usuario:** la clave de lo guardado incluye el identificador interno del usuario, nunca su nombre ni su correo. Si otro usuario entra en el mismo navegador, ve la vista con los valores por defecto.
- **Mismo navegador:** no se guarda nada en el servidor. En otro equipo o navegador, la ventana se abre con el tamaño por defecto y sin filtros.
- **Al restaurar filtros:** se aplican antes de dibujar la tabla. La región en vivo anuncia "Se aplicaron sus filtros guardados." y el badge de "Filtros" y "Limpiar filtros" lo reflejan. Los contadores siguen siendo globales (S-3), así que un filtro guardado nunca oculta urgencias.
- **Empresa guardada sin órdenes hoy:** se conserva como opción "{Empresa} (sin órdenes ahora)" para respetar "los mismos filtros", y la lista muestra el estado vacío por filtros ("Ninguna orden cumple los filtros." + "Limpiar filtros").
- **"Limpiar filtros"** también borra los filtros guardados de esa ventana.
- **Tamaño guardado mayor que la pantalla actual** (por ejemplo, otro monitor): se recorta al tamaño disponible.

### E2.4 Detección de la sesión expirada (HU-21)
La vista (principal o aparte) pasa al estado "Sesión expirada" en cualquiera de estos casos, en **1 minuto o menos** desde que la sesión deja de ser válida:
1. Cualquier petición de la vista (cargar la lista, pedir el permiso del tiempo real, Marcar como gestionada, Completar datos, Historial) responde que la sesión expiró (401).
2. Una comprobación ligera de la sesión cada 60 s, junto con el recálculo que ya existe, detecta que la sesión no es válida. La forma la decide el architect (E2.9).
3. El hub de tiempo real rechaza la conexión por sesión no válida.

**En esta vista no se salta automáticamente al login** (hoy sí lo hacen `Layout.js` y `Global.manejarError403`). Se muestra el aviso de E2.5 y el usuario decide cuándo entrar. Motivo: un salto sin aviso en una ventana aparte desatendida deja una pantalla de login sin explicación y hace perder la nota que se esté escribiendo.

### E2.5 Estado "Sesión expirada" y textos exactos (HU-21)
**Aviso principal:**
- **Ubicación:** fijo en la parte superior de la vista (`position: sticky; top: 0`), por encima de los contadores, de modo que se ve aunque se haya bajado por la lista.
- **Marcado visual:** `alert alert-danger d-flex flex-wrap align-items-center gap-2 mb-3 wa-sc-sesion` con `role="alert"`; icono `fa-solid fa-user-lock` (`aria-hidden="true"`).
- **Texto (exacto, de la spec):** **"Su sesión expiró. Inicie sesión de nuevo para seguir viendo las órdenes."** (en negrita).
- **Segunda línea (`small`):** "La lista de abajo no se está actualizando. Muestra los datos de las {h:mm a. m./p. m.}." Por ejemplo: "La lista de abajo no se está actualizando. Muestra los datos de las 10:42 a. m.".
- **Botón:** **"Iniciar sesión de nuevo"** (`btn btn-danger btn-sm rounded-pill fw-bold wa-btn-44 ms-md-auto`, icono `fa-solid fa-right-to-bracket`).

**Lista marcada como no actualizada:**
- **Estado de conexión:** el chip pasa a un estado nuevo, "sesionExpirada", con la familia `rojo`, el icono `fa-user-lock` y el texto **"Sin actualizar · sesión expirada"**. Desaparece "En vivo".
- **Tiempo real:** se detiene la conexión en vivo y no se intenta reconectar.
- **Recálculo cada 60 s:** se detiene. "Sin coordinar desde", el semáforo y los contadores se quedan congelados en la hora de la última actualización, así no parece que la lista sigue viva.
- **Contadores:** cada tarjeta añade debajo del número el texto `x-small` "a las 10:42 a. m.".
- **Tabla:** se mantiene visible para consulta y lleva la clase `wa-sc-desactualizada`, que pone un borde izquierdo de 4 px rojo en el contenedor de la tabla. **No se baja la opacidad del texto**, para no romper el contraste de 4.5:1.

**Qué queda deshabilitado:**
- "Actualizar".
- El botón "Acciones" de cada fila, con `disabled` + `aria-disabled="true"` y la ayuda "Inicie sesión de nuevo para usar las acciones".
- Pulsar la factura (Historial).

**Qué sigue disponible:**
- Pestañas, filtros, "Limpiar filtros", buscador y paginación, porque trabajan sobre los datos ya cargados y no envían nada al servidor.
- Ninguna acción se envía sin una sesión válida (criterio de HU-21).

**Ventana de acción abierta al expirar la sesión** (Marcar como gestionada o Completar datos):
- La ventana **no se cierra** y lo escrito se conserva en pantalla.
- Dentro de ella aparece `alert alert-danger py-2 small` con `role="alert"`: **"Su sesión expiró. No se guardó nada. Copie su nota si la necesita e inicie sesión de nuevo."** En Completar datos, el texto dice "…Copie los datos si los necesita…".
- El botón de confirmar se deshabilita. "Cancelar" pasa a "Cerrar".
- Al pie se añade "Iniciar sesión de nuevo" (`btn-danger`), que hace lo mismo que el botón del aviso principal.
- Si el usuario pulsó confirmar justo cuando la sesión expiraba (respuesta 401), se muestra el mismo mensaje. Nunca aparece "Fallo de comunicación con el servidor".
- Los modales de Contactar e Historial se cierran solos (no tienen datos escritos) y el foco va al botón "Iniciar sesión de nuevo" del aviso.

**Título de la ventana:** "Sesión expirada · Sin coordinar · SLS" (E2.2).

**Acción "Iniciar sesión de nuevo":**
1. Guarda los filtros y la pestaña actuales (E2.3) antes de salir.
2. Lleva a la pantalla de inicio de sesión **en la misma ventana** donde se pulsó (principal o aparte).
3. Después de entrar, el usuario vuelve a la vista "Sin coordinar" en esa misma ventana:
   - En la ventana aparte, vuelve a la vista sin menú.
   - En la principal, vuelve a la vista dentro del sistema.
   - En los dos casos, con los filtros que tenía (criterio de HU-21) y con la carga normal de la entrega 1. Para esto hace falta "volver a donde estaba" después del login (E2.9).
4. Al volver, se anuncia en la región en vivo: "Sesión iniciada. Se aplicaron sus filtros guardados."

**Recuperación sin pulsar nada** (**DECISIÓN UX**). Si el usuario inicia sesión en otra pestaña o en la otra ventana, la comprobación de cada 60 s lo detecta:
- La vista se recarga sola, en 1 minuto o menos, conservando los filtros.
- Mientras tanto, el aviso cambia a `alert-success` con `role="status"`: "Su sesión está activa de nuevo. Actualizando la lista…".
- Si quien entró es **otro usuario**, se recarga igualmente y el servidor vuelve a aplicar los permisos de ese usuario (HU-02 y HU-09). Los filtros guardados del usuario anterior no se aplican, porque la clave es por usuario.

### E2.6 Otros estados nuevos o ajustados
| Estado | Dónde | Texto exacto y acción |
|---|---|---|
| Ventana bloqueada por el navegador | Principal, `#waScAviso`, `alert-warning`, `role="alert"` | "Su navegador bloqueó la ventana aparte. Permita las ventanas emergentes para este sitio y vuelva a pulsar «Abrir en ventana aparte»." |
| Ventana aparte ya abierta y no se pudo traer al frente | Principal, `alert-info`, `role="status"`, 6 s | "La ventana aparte ya está abierta. Búsquela en la barra de tareas." |
| Sesión expirada | Principal y aparte | E2.5 |
| Sesión activa de nuevo | Principal y aparte, `alert-success`, `role="status"` | "Su sesión está activa de nuevo. Actualizando la lista…" |
| Permiso retirado con la vista abierta (403 en la lista o en el tiempo real) | Principal y aparte, `alert-danger`, `role="alert"` | "Ya no tiene permiso para ver esta lista. Pida acceso a un administrador." La lista se vacía (0 datos, HU-02), se detiene el tiempo real y la ventana aparte muestra solo el aviso. Sin botón de acción. |
| Permiso de modificar retirado | Principal y aparte | La siguiente carga deja de dibujar "Completar datos" (HU-09). Si la acción se rechaza, se muestra en el modal: "Ya no tiene permiso para completar datos." |
| Ventana aparte abierta por una dirección guardada sin sesión | Aparte | Va al login y, después de entrar, vuelve a la ventana aparte (E2.5, paso 3) |
| Sin conexión en vivo (red) | Sin cambios respecto a la entrega 1 | "Sin conexión en vivo · Actualizar". **No se confunde con la sesión expirada:** cada uno tiene su chip y su texto |

### E2.7 Accesibilidad (WCAG 2.1 AA)
- **Contraste:**
  - El aviso usa `alert-danger` de Bootstrap 5: texto #58151c sobre #f8d7da, más de 7:1.
  - El chip "Sin actualizar · sesión expirada" usa la familia `rojo` de `WA_Chips` (≥ 4.5:1, ya verificada).
  - El botón `btn-danger` lleva texto blanco sobre #dc3545 (4.5:1 a 14 px en negrita). Si en la revisión no llega, se usa `#b02a37`.
  - No se baja la opacidad de los datos desactualizados.
- **No solo color:** el estado desactualizado se comunica con texto (aviso, chip, "a las {hora}" en contadores) y además con el borde rojo.
- **Objetivos táctiles:** "Abrir en ventana aparte", "Iniciar sesión de nuevo" y los botones de los modales usan `wa-btn-44` (≥ 44 × 44 px).
- **Foco visible:** se aplica la regla `#waScPagina :focus-visible` (`outline: 3px solid #1d4ed8`). En el aviso rojo, el botón lleva además `outline-offset: 2px` para no perderse sobre el fondo.
- **Teclado:**
  - Orden de tabulación en la ventana principal: título → **Abrir en ventana aparte** → Actualizar → pestañas → filtros → tabla. En la ventana aparte es igual, sin el botón.
  - Con el aviso de sesión, el botón **Iniciar sesión de nuevo** es el primer elemento enfocable de la vista (el aviso va antes de los contadores).
  - **No se roba el foco al aparecer el aviso** (WCAG 3.2.1/3.2.2), porque `role="alert"` ya lo anuncia. Solo si el foco estaba en un elemento que queda deshabilitado (por ejemplo "Acciones") se mueve al botón "Iniciar sesión de nuevo".
  - En los modales, Escape sigue cerrando y el foco vuelve como en la entrega 1. Si la fila ya no es operable, el foco va a "Iniciar sesión de nuevo".
- **Anuncios:**
  - Aviso de sesión: `role="alert"`, una sola vez (no se repite en cada comprobación de 60 s).
  - Ventana abierta, filtros restaurados y sesión activa de nuevo: por `#waScLive`, respetando el máximo de 1 anuncio cada 5 s.
- **Nueva ventana anunciada:** el nombre accesible del botón incluye "(se abre una ventana nueva)" (WCAG 3.2.5, recomendado).
- **Título de la ventana** descriptivo y actualizado (WCAG 2.4.2).
- **Movimiento:** ningún elemento nuevo se anima. Los iconos con `fa-spin` respetan `prefers-reduced-motion`.

### E2.8 Responsive
- **Ventana aparte:**
  - Usa los mismos puntos de corte de la entrega 1 según su **propio ancho**. Si el usuario la estrecha por debajo de 576 px (habitual al ponerla de lado), la tabla pasa a tarjetas (`wa-tabla-mov`) y los filtros se pliegan tras "Filtros" (< 768 px), sin perder datos ni el orden por urgencia.
  - No hay tamaño mínimo impuesto: los contadores siguen en una fila (`col-4`) con la etiqueta corta.
- **Aviso de sesión expirada:**
  - En ≥ 768 px, texto a la izquierda y botón a la derecha (`ms-md-auto`).
  - En < 768 px, el botón baja a una línea propia a ancho completo (`w-100` en `< md`).
  - El aviso sigue fijo arriba en todos los tamaños. En < 576 px la segunda línea se mantiene, porque es la que explica que la lista no está al día.
- **Botón "Abrir en ventana aparte":** oculto en < 768 px (E2.1). En 768 a 991 px muestra solo el icono con el texto `visually-hidden` y `title`, para que la cabecera no salte de línea. Mantiene 44 × 44 px.
- **Modales con aviso de sesión:** mantienen `modal-fullscreen-sm-down`. El botón "Iniciar sesión de nuevo" del pie va a ancho completo en < 576 px.

### E2.9 Necesidades para el architect (sin definir contratos)
- **Modo "ventana aparte"** de la misma vista, con dirección propia y estable:
  - Una plantilla mínima sin menú, cabecera, pie ni Novedades, que cargue los mismos estilos, scripts, token antiforgery y conexión en vivo.
  - Mismos permisos que la vista normal (HU-02 y HU-09), comprobados en el servidor.
  - `Layout.js` no debe borrar esa dirección.
- **Saber en el cliente si se está en la ventana aparte**, para ocultar el botón, ajustar el título y elegir el juego de filtros guardados.
- **Comprobar la sesión cada 60 s** sin traer datos de órdenes. Debe distinguir tres respuestas: sesión válida, sesión expirada (401) y sin permiso (403). Si es válida, también el identificador interno del usuario, para detectar un cambio de usuario (E2.5).
- **En esta vista, un 401 no debe redirigir automáticamente al login.** Hoy lo hacen `$.ajaxSetup` en `Layout.js` y `Global.manejarError403`; la vista debe poder pasar al estado de E2.5.
- **Volver a la pantalla de origen después del login**, solo hacia direcciones internas permitidas para no abrir una redirección a sitios externos. Hoy `AccesoController.Index` siempre lleva al inicio del tipo de usuario.
- **Identificador interno del usuario en el cliente**, para la clave de lo guardado localmente. Sin nombre ni correo.
- **Hora de la última actualización correcta** de la lista, que ya se tiene con `AhoraUtc`, para el texto "Muestra los datos de las {hora}".

### E2.10 Preguntas abiertas para el dueño (no bloquean; cada una tiene una decisión UX adoptada)
| # | Pregunta | Decisión UX adoptada |
|---|---|---|
| P-E2-1 | La spec pide recordar el **tamaño**. ¿Recordamos también la **posición** en la pantalla? (Algunos navegadores la limitan con varios monitores.) | Sí, si el navegador lo permite; si no, solo el tamaño |
| P-E2-2 | ¿Las **fechas de entrega** guardadas en los filtros se recuerdan tal cual, aunque ya hayan pasado? (Una fecha de ayer deja la lista vacía al día siguiente.) | Se recuerdan tal cual (la spec dice "los mismos filtros"); el estado "Ninguna orden cumple los filtros" ofrece "Limpiar filtros". Alternativa: no recordar las fechas, solo ruta, empresa y motivo |
| P-E2-3 | ¿Al expirar la sesión se salta al login **sin preguntar** (como hoy en el resto del sistema) o se muestra el aviso y el usuario decide? | Aviso y el usuario decide (E2.4), solo en esta vista |
| P-E2-4 | ¿Se recarga sola la vista si el usuario inicia sesión en otra pestaña? | Sí, en 1 minuto o menos (E2.5) |
| P-E2-5 | ¿Se oculta "Abrir en ventana aparte" en el teléfono? | Sí, por debajo de 768 px |
| P-E2-6 | Hoy la sesión dura 24 h, pero el sistema guarda los permisos en la sesión del servidor, que puede durar menos. ¿Cuál cuenta como "sesión expirada"? Lo confirma el architect | Cuenta la que haga que las peticiones de la vista respondan 401 |
| P-E2-7 | ¿La nota que se estaba escribiendo al expirar la sesión debe guardarse como borrador para recuperarla después del login? | No en esta entrega: el modal no se cierra y se pide copiarla (E2.5) |

### E2.11 Trazabilidad de criterios (Spec §5)
| Criterio | Elemento del diseño |
|---|---|
| HU-20 Desacoplar: ventana nueva sin menú lateral ni cabecera del sistema | E2.1 botón en la cabecera; E2.2 "Qué se oculta"; E2.9 plantilla mínima |
| HU-20 Desacoplar: mantiene todas las funciones de la entrega 1 | E2.2 "Qué se mantiene igual" (contadores, pestañas, filtros, tiempo real y las 4 acciones con sus modales) |
| HU-20 Recordar tamaño y filtros en el mismo navegador | E2.3 (tamaño, filtros y pestaña, en almacenamiento local por usuario); E2.2 tamaño por defecto 1100 × 800 |
| HU-20 Una sola ventana: se enfoca la existente | E2.2 paso 2 (nombre fijo, sin recargar) + aviso si no se puede traer al frente |
| HU-20 Permisos de HU-02 y HU-09 | E2.1 "Permisos"; E2.6 permiso retirado; E2.9 comprobación en el servidor |
| HU-21 Aviso visible en 1 minuto o menos con el texto exacto | E2.4 (peticiones, comprobación cada 60 s, hub); E2.5 aviso fijo arriba con el texto de la spec |
| HU-21 Lista marcada como no actualizada (deja de mostrarse "en vivo") | E2.5 chip "Sin actualizar · sesión expirada", recálculo detenido, "a las {hora}" en los contadores, borde rojo en la tabla, título de la ventana |
| HU-21 Ninguna acción se envía sin sesión válida | E2.5 "Qué queda deshabilitado" + modales con confirmar deshabilitado |
| HU-21 Volver a entrar: vuelve a la vista con sus filtros | E2.5 "Iniciar sesión de nuevo" (guarda filtros, login en la misma ventana, vuelta a la vista); E2.9 vuelta tras el login |

### E2.12 Decisiones visuales para README
- **Ventana aparte:** la vista "Sin coordinar" se puede abrir sola, sin menú, para tenerla a la vista junto a otras pantallas. Recuerda en ese navegador su tamaño y sus filtros, y nunca abre una segunda copia.
- **Sesión expirada:** si la sesión caduca, la vista lo avisa en 1 minuto o menos en lugar de seguir mostrando datos como si estuvieran al día. Bloquea las acciones y devuelve al usuario a la misma vista con sus filtros después de iniciar sesión.
- **Título de la ventana con contadores:** la ventana aparte muestra en su título cuántas órdenes hay pendientes y vencidas, para vigilarla desde la barra de tareas.

### E2.13 Trazabilidad de búsquedas (`search.py`, ui-ux-pro-max)
- `search.py "session timeout expired warning" --domain ux` → 0 resultados. Reintento `"session expired"` → 0. Reintento `"timeout"` → 0. **Fallback sin coincidencia:** el aviso de sesión se diseñó con las pautas de errores de abajo y el patrón de alertas existente de la vista.
- `search.py "error message clear" --domain ux` → "Error Messages" (anunciar con `role="alert"` o `aria-live`; nunca solo visual) y "Error Placement" (error junto al campo afectado). Aplicado al aviso de sesión y a la alerta dentro de los modales.
- `search.py "stale data indicator" --domain ux` → "Focus States" (foco visible en todos los controles, también en modales). Aplicado en E2.7.
- `search.py "popup new window" --domain ux` y `"external link new tab"` → solo "Stacking Context" y "Third Party Scripts", que no aplican. **Fallback sin coincidencia:** el anuncio de la ventana nueva sigue el patrón ya usado en "Abrir WhatsApp" ("(abre una pestaña nueva)").
- No se generó un design system: se reutiliza el estilo de la entrega 1.

Diseño UX listo para el arquitecto.
