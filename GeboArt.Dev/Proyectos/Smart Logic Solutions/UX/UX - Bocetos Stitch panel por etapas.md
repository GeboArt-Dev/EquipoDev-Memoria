---
tags: [smart-logic-solutions, ux]
fecha: 2026-12-16
estado: APROBADO (v2, aprobado por el dueño el 16/12/2026)
issue: "#298"
fase: "Fase 2 (F2-1 a F2-5)"
---
# UX - Bocetos Stitch panel por etapas

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Informe base: [[UX - Analisis del flujo interno de la orden y estructura de opciones]] (secciones 5, 6 y 7) · Precedente de método: [[UX - Cierre de caja diseño Stitch]] · Relacionadas: [[UX - Forma de pago real al entregar]], [[UX - Devolucion reasignacion almacen]].

Documento para el orquestador: brief y **prompts de edición** para Google Stitch sobre una pantalla base que reproduce el panel actual. **Son bocetos de referencia visual, no código de producción.** El HTML que genera Stitch se guarda solo en el vault (para las capturas) y nunca se copia al repositorio.

Archivos de esta versión (carpeta `GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/Bocetos/panel-por-etapas/`):
- `referencia-inicio-actual.html`: pantalla base. Reproduce la página actual de Inicio A. (pestaña Entrega Domicilio › Consulta) dentro del layout real, con Bootstrap 5.3.8 y Font Awesome 6.5.1 por CDN, el CSS propio copiado en línea y datos ficticios. Sin nombres del cliente ni del autor (se sube a un servicio externo).
- `DESIGN.md`: sistema de diseño real del panel para subir a Stitch.
- `P1a-D.png`: boceto rechazado. Borrado el 16/12/2026; el dueño borró también las pantallas P1a/P1b del proyecto antiguo de Stitch.
- `Galeria-bocetos-F2.html`: galería con todas las capturas aprobadas.

---

## 0. Registro del rechazo del dueño (16/12/2026)

**Boceto rechazado:** P1a (menú por etapas + página «Hoy» + buscador), escritorio, captura `P1a-D.png`.

**Comentario literal del dueño (16/12/2026):**
> «NO me gusta porque deja de usar los estilos de bootstrap que ya tenemos implementado. Crea un menú vertical lateral demasiado grande. Dentro de la página de Inicio A. (puede llamarse Administración, Operaciones u Órdenes) en esa vista agregar los pasos. Al hacer clic en cada paso, abajo aparece su contenido con sus respectivas opciones. Las opciones que se consideren se pueden poner como submenú debajo de Inicio A.»

**Qué cambia en esta versión:**

| Antes (v1, P1a–P5c) | Ahora (v2, E1–E9) |
|---|---|
| Prompts que generaban pantallas desde cero con una guía de estilo en texto | Prompts de **edición** sobre una pantalla base que es copia fiel del panel, más `DESIGN.md` con el sistema real |
| Menú lateral nuevo con 9 grupos numerados | **Se mantiene el menú actual** (mismas entradas, mismo aspecto). Solo «Inicio A.» cambia de nombre (3 opciones) y gana un submenú corto |
| Página «Hoy» nueva y una pantalla por etapa | **Una sola página** (la actual Inicio A. renombrada) con una **barra de pasos**; al hacer clic en un paso, su contenido aparece debajo |
| Centros de Caja, Entrada, Ruta, Devoluciones y Empresas como pantallas propias (P3, P4, P5) | Son el **contenido de cada paso**, con sus bandejas en el selector segmentado que ya usa el panel («Consulta | Asignación») |
| Estilo aproximado (paleta y fuentes descritas) | Estilo idéntico: barra superior y menú SB Admin oscuros, tarjetas `shadow-sm`, `nav-pills`, radios de 0.25rem, fuente del sistema, tablas DataTables |

Se conservan: buscador de órdenes en la barra superior, Ficha de la orden (modal), variantes A/B de las decisiones pendientes, reglas de estados, pago y conteo ciego.

---

## 1. Objetivo y alcance

**Objetivo.** Ver, antes de escribir specs y ADR de la Fase 2 del #298, cómo queda la página de trabajo diario organizada por pasos dentro del panel actual, la Ficha de la orden y el buscador, y dar al dueño variantes de las decisiones pendientes para que elija mirando.

**Pantalla actual detectada en el repositorio (solo lectura):**
- Layout: `CapaPresentacionAdmin/Views/Shared/_Layout.cshtml` + menú `Views/Shared/_Menu.cshtml` (SB Admin 7.0.4; barra superior `sb-topnav navbar-dark bg-dark` de 65 px; menú `sb-sidenav-dark` de 225 px).
- Inicio A.: acción `Home_Administrador` del controlador `Home`, vista `Views/Home/Home_Administrador.cshtml`. Tarjeta con `nav-pills` (Entrega Domicilio · Envió Nacional · Facturas API · Recepción + botón «Cargar Facturas»); en Entrega Domicilio, selector segmentado «Consulta | Asignación» (parciales `_Home_A_Delivery_Consulta.cshtml` y `_Home_A_Delivery_Asignacion.cshtml`); Recepción es `Views/Despacho/_Recepcion.cshtml`.
- CSS: bundle `Content/bundles/site-styles.min.css` (bootstrap 5.3.8 + `Site.css`, que trae SB Admin y una copia de Bootstrap 5.1.3 encima, + DataTables + `Layout.css`), y `CSS/SLS_Modulos_Comunes.css`, `CSS/Entrenamiento.css`, `CSS/Home_Administrativo/Factura_Delivery_Envios.css`, `CSS/WhatsAppBot/WhatsAppBot.css`, `CSS/Despacho/Recepcion.css`.

**Pantallas y prompts:**

| # | Pantalla | Prompt | Edita sobre | Dispositivo |
|---|---|---|---|---|
| 1 | Menú actual con «Inicio A.» renombrado y su submenú (3 nombres) | E1a · E1b · E1c | Pantalla base | E1a ambos; E1b y E1c solo escritorio |
| 2 | Página con barra de pasos, paso Entrada abierto | E2 | E1a (o el nombre que elija el dueño) | Ambos |
| 3 | Paso Coordinación | E3 | E2 | Escritorio |
| 4 | Paso Ruta | E4 | E2 | Ambos |
| 5 | Paso Devoluciones (decisión 11) | E5a · E5b | E2 | Escritorio |
| 6 | Paso Caja (decisión 3) | E6a · E6b | E2 | E6a ambos; E6b escritorio |
| 7 | Paso Empresas | E7 | E2 | Escritorio |
| 8 | Ficha de la orden (modal) | E8 | E2 | Ambos |
| 9 | Buscador abierto + lista general e indicador del bot (decisiones 10 y 12) | E9a · E9b | E2 | E9a ambos; E9b escritorio |

**Reglas que respeta cada prompt.**
- **Ningún estado guardado cambia.** Nombres reales: FACTURADA, DESPACHADA, PENDIENTE, ASIGNADA, E. CLIENTE, RECIBIDA, PENDIENTE ALMACEN, EN ALMACEN, DEVUELTA AL COMERCIO, DEVUELTA, ANULADA, E. TERMINAL. «Por revisar» es el estado de la **devolución**: la orden sigue ASIGNADA (ADR 018).
- **Nunca «Pago: Pendiente / Pagada».** Solo **Método** (Efectivo, Transferencia, Sin registrar) y **Transferencia** (Pendiente de validar, Confirmada, No recibida). El ámbar queda para «Pago por confirmar» y «Posible conflicto de pago».
- **Conteo ciego.** Los contadores de los pasos, del submenú y de Caja cuentan **órdenes**, nunca montos por cobrar ni lo recolectado en el día.
- **Textos visibles = propuesta** (sección 4); los aprueba el dueño antes de implementarse.
- **Datos ficticios**: «Tienda Demo A/B/C», «Cliente Demo 01…», «Mensajero 03/07/11», órdenes «F-001234», teléfonos 809-555-01xx, NCF «B01XXXXXXXX», RD$, fechas dd/mm/aaaa. Ni el nombre del cliente ni el del autor van a Stitch.
- **Estilo**: el de `DESIGN.md`, sin excepciones. Lo que no esté allí se resuelve con el componente estándar de Bootstrap 5.3.

### 1.1 Qué cuenta cada paso (propuesta)

| Paso | Contador (órdenes) | Bandejas (selector segmentado) |
|---|---|---|
| 1 · Entrada | Por recibir (FACTURADA + DESPACHADA de hoy en adelante) | Recibir paquetes · Por llegar [n] · Llegadas por API [n] · Órdenes de empresas |
| 2 · Coordinación | Sin coordinar + Pide atención | Sin coordinar [n] · Pide atención [n] · Listas por ruta |
| 3 · Ruta | Por asignar (PENDIENTE + EN ALMACEN) | Por asignar [n] · Asignar con escáner · En la calle [n] · Nacional en terminal [n]; además «Domicilio | Nacional» |
| 4 · Devoluciones (solo variante A de la decisión 11) | Devoluciones por revisar | Por revisar [n] · Almacén [n] · Entregadas al comercio |
| 5 · Caja | Pagos por confirmar (órdenes, no dinero) | Pagos por confirmar [n] · Cobrar a mensajeros · Cobros registrados · Cierre del día ↗ · Historial de cierres ↗ |
| 6 · Empresas | Empresas con órdenes por liquidar | Por liquidar [n] · Liquidaciones · Facturas y cobros · Anticipos |

«↗» = enlace a la pantalla que ya existe (el Cierre del día es el diseño ya aprobado; no se rediseña aquí).

### 1.2 Submenú propuesto bajo el nombre nuevo (pocas opciones)

| Opción | Abre | Por qué |
|---|---|---|
| Por pasos | La página con la barra de pasos (paso por defecto: el primero con trabajo pendiente; Preguntas abiertas 10) | Entrada principal |
| Recibir paquetes | Paso 1 › Recibir paquetes | Tarea diaria más repetida; hoy es una pestaña |
| Asignar mensajeros | Paso 3 › Por asignar | Hoy «Asignación» exige dos clics (pestaña + selector) |
| Pagos por confirmar [n] | Paso 5 › Pagos por confirmar | Es la bandeja que bloquea el cobro y el cierre |
| Todas las órdenes | La lista general de hoy (Consulta) | **Solo en la variante A de la decisión 10** (E9a) |

Cada opción es un **atajo** al mismo paso y bandeja (principio 2 del informe: una acción, un sitio). Las demás entradas del menú no cambian.

### 1.3 Permisos: qué se oculta y qué se deshabilita

Criterio propuesto (Preguntas abiertas 1): **sin permiso se oculta** (paso, bandeja, opción del submenú o botón); **con permiso pero bloqueado por el estado de la orden se ve deshabilitado con el motivo**. El servidor sigue comprobando cada acción.

| Elemento | Se muestra a | Prompt |
|---|---|---|
| Buscar orden (barra superior) | Todo interno; no a empresas ni mensajeros | E9a, E9b |
| Paso 1 · Entrada | `CARGAR_FACTURAS` o `FACTURA_DELIVERY_CONSULTAR`; bandeja «Llegadas por API» solo con `FACTURA_API` | E2 |
| Paso 2 · Coordinación | `FACTURA_DELIVERY_ASIGNAR` (como hoy «Sin coordinar»); alertas del bot e indicador «Envío automático» solo administradores (ADR 006) | E3, E9 |
| Paso 3 · Ruta | `FACTURA_DELIVERY_ASIGNAR` / `FACTURA_ENVIOS_ASIGNAR` (o el permiso «Ruta» nuevo, decisión 4) | E4 |
| Paso 4 · Devoluciones | Solo administradores (ADR 018, Q7) | E5a, E5b |
| Paso 5 · Caja | `FACTURA_DELIVERY_ASIGNAR` o `CIERRE_CAJA` mientras no exista el permiso «Caja» | E6a, E6b |
| Paso 6 · Empresas | Permiso de Liquidación / Facturación (hoy no se comprueba en el menú: D41, decisión 5) | E7 |
| Ficha: acciones por etapa | Las de los permisos del usuario; bloqueadas por estado: deshabilitadas con motivo | E8 |

Si un usuario no ve un paso, la barra muestra solo los suyos y los números se recorren (Preguntas abiertas 12). En los bocetos, lo exclusivo de administradores lleva la insignia «Solo administradores» (`badge bg-secondary-subtle text-secondary-emphasis`); **es una anotación del boceto**, no un texto a implementar.

---

## 2. Pantalla base y cómo usar los prompts

1. **Subir a Stitch** `referencia-inicio-actual.html` como pantalla base (o, si Stitch no importa HTML, su captura a 1440 px) y `DESIGN.md` como sistema de diseño del proyecto. Proyecto Stitch: el del Cierre de caja si existe (decisión 8 a), o uno nuevo con nombre genérico.
2. **Cadena de edición** (cada prompt edita la pantalla indicada en «Edita sobre», nunca genera de cero):
   - Escritorio (`DESKTOP`, 1440 px): base → E1a → E2 → E3…E9. Id de captura `En-D`.
   - Móvil (`MOBILE`): primero una versión móvil de la base (abrir la base a 390 px o pedir «Create the mobile version of this exact screen, same classes and colors»), después la misma cadena añadiendo la línea **MOBILE** de cada prompt. Id `En-M`.
3. Máximo 1 o 2 generaciones por prompt. Si Stitch cambia colores, fuentes o el menú, se descarta y se repite con «Revert any style change: the style must stay exactly as in the base screen».
4. Cada prompt (cuerpo + línea MOBILE) mide menos de 2.500 caracteres.

**Frase fija de todos los prompts** (ya incluida en cada uno):
`EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, classes and colors exactly (DESIGN.md); no new colors, fonts, KPI tiles or sidebar redesign; fictional data. Only change:`

---

## 3. Prompts (v2, edición sobre la pantalla base)

### E1a — Menú actual + submenú bajo el nombre nuevo · Nombre A «Operaciones»

Edita sobre: pantalla base. Dispositivo: **escritorio y móvil**.

```text
E1a — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, classes and colors exactly (DESIGN.md); no new colors, fonts, KPI tiles or sidebar redesign; fictional data. Only change the left sidebar:
1) Rename the entry 'Inicio A.' to 'Operaciones' (same icon fa-house-user text-primary, same size). Turn it into a collapsible group built exactly like the existing 'Reportes' group: nav-link with a fa-angle-down arrow at the right, shown EXPANDED, followed by a nested nav with 'ms-2 border-start border-secondary' and sub-link items (icon me-2, same grey text as the other sub-links):
   - 'Por pasos' (fa-list-ol) - ACTIVE: white text on rgba(255,255,255,.1), like the active link today
   - 'Recibir paquetes' (fa-barcode)
   - 'Asignar mensajeros' (fa-motorcycle)
   - 'Pagos por confirmar' (fa-money-check-dollar) with a small 'badge rounded-pill bg-danger' showing 5 at the right end
2) Everything else in the sidebar stays identical and in the same order: heading PANEL PRINCIPAL, Torre de control, Inicio E., Sin coordinar, Reportes, Liquidación, Facturación, Cierre Caja, Opciones, heading APP DE MENSAJEROS, Entregas, Historial, Cómo usarme, and the footer with the version. Same 225px width, same paddings, same dark #212529 background, no new sections, no counters on other entries.
3) Top bar and main page: unchanged.
```
MOBILE: `MOBILE: show the sidebar open as it works today below 992px (225px panel over the page with a 50% black backdrop), with the 'Operaciones' group expanded and 'Por pasos' active; top bar unchanged.`

### E1b — Nombre B «Órdenes» · E1c — Nombre C «Administración»

Edita sobre: E1a. Dispositivo: **escritorio**.

```text
E1b — EDIT this screen. Keep everything exactly as it is. Only change the label of the expanded sidebar group 'Operaciones' to 'Órdenes'. Same icon, size, submenu items, badge and colors.
```
```text
E1c — EDIT this screen. Keep everything exactly as it is. Only change the label of the expanded sidebar group 'Operaciones' to 'Administración'. Same icon, size, submenu items, badge and colors.
```

### E2 — Página por pasos · paso 1 «Entrada» abierto

Edita sobre: E1a (o E1b/E1c según el nombre elegido). Dispositivo: **escritorio y móvil**.

```text
E2 — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, classes and colors exactly (DESIGN.md); no new colors, fonts, KPI tiles or sidebar redesign; fictional data. Only change the main card:
STEPPER: in the card-header replace the 4 old nav-pills with ONE row of 6 nav-pills steps separated by small grey fa-chevron-right icons: '1 Entrada' 9 · '2 Coordinación' 7 · '3 Ruta' 18 · '4 Devoluciones' 4 · '5 Caja' 5 · '6 Empresas' 9. Each step: number in a small outlined circle, label, and the count as 'badge rounded-pill bg-secondary' (bg-light text-dark on the active step). Active step = the normal nav-pills active (#0d6efd, white). Keep the outline pill button 'Cargar Facturas' at the right.
UNDER THE STEPPER (card-body), the open step, same pattern as today's header: left h4 1.2rem bold 'Entrada' + muted small subtitle 'Paquetes que llegan al almacén'; right the existing segmented selector (bg-light p-1 rounded-pill border; active btn-primary btn-sm rounded-pill, others btn-outline-primary border-0) with: 'Recibir paquetes' (active) · 'Por llegar 12' · 'Llegadas por API 3' · 'Órdenes de empresas'.
CONTENT (inner card shadow-sm, today's reception panel): label 'Escanea la etiqueta o escribe el número de factura'; large input 'Ej: F-001300 y Enter' + btn-primary 'Recibir' (fa-circle-check) + btn-outline-secondary 'Cámara'. List 'Recibidos ahora', 3 rows: F-001302 · Tienda Demo A · badge bg-danger-subtle text-danger border 'PENDIENTE' with fa-clock · 10:40 a. m.
Below: select 'Empresa' (Todas las empresas), checkbox 'También sin despachar', btn-outline-secondary 'Actualizar'; bar '12 por recibir' + btn-outline-secondary 'Seleccionar todas' + btn-success 'Recibir seleccionadas 0'. Table like the base (table-light uppercase head): checkbox, NFactura link, Empresa, Cliente, Estado (FACTURADA / DESPACHADA, light bordered badges), Fecha.
No WhatsApp filters, state cards or returns button here.
```
MOBILE: `MOBILE: stepper becomes one horizontally scrollable row of pills (number + label + count), active step visible; segmented selector scrolls horizontally; input and buttons full width; table rows become today's white row cards.`

### E3 — Paso 2 «Coordinación»

Edita sobre: E2. Dispositivo: **escritorio**.

```text
E3 — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) Stepper: '2 Coordinación' is the active step (nav-pills active), '1 Entrada' back to normal.
2) Step header: h4 'Coordinación' + muted subtitle 'Clientes por coordinar con el bot'. Segmented selector: 'Sin coordinar 7' (active) · 'Pide atención 2' · 'Listas por ruta'.
3) Content, reusing today's components from the base screen:
   - one 'alert alert-warning' bot alert with icon, short text and small pill button 'Revisar plantillas', plus a small 'badge bg-secondary-subtle text-secondary-emphasis' 'Solo administradores';
   - the existing row 'Coordinación WhatsApp:' filter pills (btn-outline-secondary rounded-pill with count badges) and, at the right, the existing red button '2 cliente(s) piden atención';
   - a table (table-light uppercase head, table-hover): NFactura link (fa-file-invoice), Cliente 'Cliente Demo 0x', Teléfono 809-555-01xx, Sector, WhatsApp chip (existing wa-chip pills: 'Sin coordinación' red, 'Datos incompletos' amber, 'Sin WhatsApp' amber, 'No disponible hoy' indigo), 'Sin coordinar desde' (e.g. '26 h'), and a small dropdown button 'Gestionar' (btn-outline-primary btn-sm) whose menu shows: Contactar · Completar datos · Marcar gestionada · Pausar bot.
   - DataTables bottom: 'Mostrando registros del 1 al 7 de un total de 7 registros'.
4) The tray 'Listas por ruta' keeps opening today's modal; do not draw it.
```

### E4 — Paso 3 «Ruta» (Por asignar)

Edita sobre: E2. Dispositivo: **escritorio y móvil**.

```text
E4 — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) Stepper: '3 Ruta' active. Sidebar sub-link 'Asignar mensajeros' active instead of 'Por pasos'.
2) Step header: h4 'Ruta' + muted subtitle 'Asignar y seguir las entregas'. At the right TWO segmented selectors in the existing style: first 'Domicilio' (active) | 'Nacional'; second 'Por asignar 18' (active) · 'Asignar con escáner' · 'En la calle 24' · 'Nacional en terminal 2'.
3) Content (inner card shadow-sm):
   - filters row: select 'Sector', select 'Ruta' (R1 to R4), and the existing 'Coordinación WhatsApp:' pills reduced to 'Todas' · 'Listas 11' · 'Sin ubicación 5';
   - the base table with these columns only: checkbox, NFactura link, Fecha, Cliente, Dirección, Estado (32px state badge: PENDIENTE red-subtle fa-clock, or EN ALMACÉN grey-subtle fa-warehouse followed by a small 'badge bg-light text-dark border' 'Reasignación'), WhatsApp chip ('Lista · R2' green, 'Contactando · T2' teal), Total. 4 rows checked.
   - a bar fixed at the bottom of the card (bg-white border-top shadow-sm): '4 seleccionadas' · select 'Mensajero' (Mensajero 03 / 07 / 11) · btn-primary 'Asignar' (fa-motorcycle).
4) No 'Devolver' column, no state cards, no returns button in this view.
```
MOBILE: `MOBILE: both selectors scroll horizontally; rows become today's white row cards with the checkbox visible; the bottom bar stays sticky at the bottom of the screen with 'Asignar' full width.`

### E5a — Paso 4 «Devoluciones» · Variante A de la decisión 11 (paso propio)

Edita sobre: E2. Dispositivo: **escritorio**.

```text
E5a — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) Stepper: '4 Devoluciones' active.
2) Step header: h4 'Devoluciones' + muted subtitle 'Paquetes que el mensajero no pudo entregar' + small 'badge bg-secondary-subtle text-secondary-emphasis' 'Solo administradores'. Segmented selector: 'Por revisar 4' (active) · 'Almacén 6' · 'Entregadas al comercio'.
3) Content: a 2-column grid (col-md-6) of white cards (card border shadow-sm, 0.25rem radius), one per return: header with NFactura link 'F-001177' and 'Tienda Demo B'; line 'Mensajero 03 · 15/12/2026 4:40 p. m.'; motive in bold ('Cliente no contesta', 'Dirección incorrecta'); a square photo thumbnail (placeholder package photo, rounded, 84px); badges: the 32px ASIGNADA state badge (bg-warning-subtle, fa-clipboard-check) with the red '!' indicator, and 'badge bg-warning text-dark' 'Devolución: Por revisar'; footer with btn-primary btn-sm 'Aceptar' and btn-outline-danger btn-sm 'Rechazar'.
4) Under the grid, a small preview table titled 'Almacén' (h6 bold): NFactura, Empresa, Estado (PENDIENTE ALMACEN / EN ALMACÉN as bordered light badges with fa-warehouse), 'Tiempo en almacén' with one row showing 'badge bg-danger-subtle text-danger border' 'Vencida (más de 72 h)', and row buttons btn-outline-primary btn-sm 'Recibir en almacén', 'Reasignar', 'Entregar al comercio'.
```

### E5b — Devoluciones · Variante B de la decisión 11 (sin paso propio; filtros en Ruta y acciones en la orden, criterio de #231)

Edita sobre: E4. Dispositivo: **escritorio**.

```text
E5b — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) Stepper: remove the 'Devoluciones' step; it now has 5 steps: '1 Entrada' 9 · '2 Coordinación' 7 · '3 Ruta' 18 · '4 Caja' 5 · '5 Empresas' 9. '3 Ruta' active.
2) Ruta tray selector: 'En la calle 24' active (Domicilio selected).
3) Above the table, a row of quick filter pills in the existing WhatsApp filter style (btn-sm rounded-pill, active btn-secondary, others btn-outline-secondary, count badge): 'Devoluciones por revisar 4' (active) · 'En almacén 6' · 'Entregadas al comercio 2'. Under it a muted small caption: 'Las devoluciones se gestionan desde la orden'.
4) Table (filtered): checkbox off, NFactura link, Mensajero 03, Cliente, motive text, Estado = 32px ASIGNADA badge with the yellow return indicator '1' and the red '!' indicator, followed by 'badge bg-warning text-dark' 'Devolución: Por revisar'; last column with btn-primary btn-sm 'Aceptar' and btn-outline-danger btn-sm 'Rechazar'. Add 'badge bg-secondary-subtle text-secondary-emphasis' 'Solo administradores' next to the filter row.
5) Remove the bottom assign bar.
```

### E6a — Paso 5 «Caja» · Variante A de la decisión 3 (una sola bandeja; atajo en panel lateral)

Edita sobre: E2. Dispositivo: **escritorio y móvil**.

```text
E6a — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data; no money totals anywhere. Only change:
1) Stepper: '5 Caja' active.
2) Step header: h4 'Caja' + muted subtitle 'Cobros, pagos y cierre del día'. Segmented selector: 'Pagos por confirmar 5' · 'Cobrar a mensajeros' (active) · 'Cobros registrados' · 'Cierre del día' and 'Historial de cierres' (these two with a small fa-arrow-up-right-from-square icon: they open the existing pages).
3) Content: 'alert alert-warning d-flex' with icon: 'Hay 3 transferencias por validar de estos mensajeros' + btn-sm btn-outline-dark rounded-pill 'Validarlas ahora'.
   Below, a Bootstrap accordion, one item per courier: initials circle (bg-light border), 'Mensajero 07', muted '12 órdenes entregadas · 1 devolución', checkbox 'Recibir devoluciones', btn-primary btn-sm 'Cobrar todas'. First item expanded with a table: NFactura link, Cliente, Método chip ('Efectivo' grey / 'Transferencia' blue wa-chip), Transferencia chip ('Pendiente de validar' grey / 'Confirmada' blue), btn-outline-primary btn-sm 'Cobrar'. Rows with 'Pendiente de validar' show 'Cobrar' disabled and the muted text 'Valida la transferencia primero'.
4) Draw a Bootstrap offcanvas-end OPEN on the right (white, shadow, header 'Pagos por confirmar' + btn-close): 3 rows with NFactura, Mensajero, 'Transferencia' + 'Pendiente de validar' chips, btn-success btn-sm 'Confirmar' and btn-outline-danger btn-sm 'No recibida'; footer link 'Abrir la bandeja completa'. Confirm buttons exist only in this panel.
```
MOBILE: `MOBILE: the offcanvas becomes full screen; accordion items full width; 'Cobrar todas' full width; tables become today's white row cards.`

### E6b — Paso 5 «Caja» · Variante B de la decisión 3 (acciones en cada pantalla con regla común)

Edita sobre: E6a. Dispositivo: **escritorio**.

```text
E6b — EDIT this screen. Keep everything exactly as it is, except:
1) Remove the right offcanvas 'Pagos por confirmar'.
2) Replace the warning alert with 'alert alert-info d-flex' with icon: 'Hay 3 transferencias por validar: confírmalas en la tabla antes de cobrar'.
3) In the expanded courier table, rows with the 'Pendiente de validar' chip show inline, before 'Cobrar', btn-success btn-sm 'Confirmar' and btn-outline-danger btn-sm 'No recibida'; 'Cobrar' stays disabled with the muted text 'Valida la transferencia primero'. Other rows only show 'Cobrar'.
No money totals anywhere.
```

### E7 — Paso 6 «Empresas» (Por liquidar → Liquidación → Factura → Cobro, con anticipos)

Edita sobre: E2. Dispositivo: **escritorio**.

```text
E7 — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) Stepper: '6 Empresas' active.
2) Step header: h4 'Empresas' + muted subtitle 'Liquidar, facturar y cobrar a cada empresa'. Segmented selector: 'Por liquidar 9' (active) · 'Liquidaciones' · 'Facturas y cobros' · 'Anticipos'.
3) Under the header, a small flow line made of 4 badges joined by fa-arrow-right text-secondary: 'Por liquidar' (badge bg-primary) → 'Liquidación' → 'Factura' → 'Cobro' (these three badge bg-light text-dark border).
4) Content (inner card shadow-sm): filters 'Hasta' date input-group (calendar icon in blue) and checkbox 'No cobrar nacionales'. Table (table-light uppercase head): Empresa (initials circle + 'Tienda Demo A/B/C'), 'Órdenes por liquidar' (count), 'Desde' (dd/mm/aaaa), 'Monto a liquidar' (RD$, right aligned, bold), 'Anticipo disponible' (RD$, muted), 'Deuda anterior' (RD$), and btn-primary btn-sm 'Nueva liquidación'. Bottom line: '9 empresas con órdenes por liquidar'.
5) Right column (col-lg-4) small card 'Anticipos · Tienda Demo A': 'Saldo de anticipo RD$ 5,000.00', last 3 movements (fecha, concepto, monto) and btn-outline-primary btn-sm rounded-pill 'Registrar anticipo'.
```

### E8 — Ficha de la orden (modal Bootstrap)

Edita sobre: E4 (o E2). Dispositivo: **escritorio y móvil**.

```text
E8 — EDIT this screen. Keep the page behind exactly as it is, dimmed by the standard Bootstrap modal backdrop. Only add a Bootstrap 'modal-xl' dialog (white, 0.25rem radius, standard modal-header / modal-body / modal-footer, system font, DESIGN.md colors):
HEADER: title 'Orden F-001234' (fa-file-invoice text-primary) + btn-close. Under it a row of badges: 'Tienda Demo A', 'Domicilio' (bg-light border), state 'E. CLIENTE' (bg-success-subtle text-success border, fa-people-carry, with text), wa-chip 'En ruta · R1' (blue), chips 'Transferencia' and 'Pendiente de validar' (neutral grey/blue, never 'Pagada' or 'Pendiente de pago'), 'Mensajero 07', 'Liquidación: sin liquidar'.
NEXT STEP: 'alert alert-primary d-flex align-items-center' with fa-arrow-right: 'Siguiente paso: validar la transferencia' + btn-success btn-sm 'Confirmar transferencia' + btn-outline-danger btn-sm 'No recibida'.
ACTIONS BY STAGE: a row of 7 small bordered boxes (border rounded p-2), each with a tiny uppercase muted title and 1-2 btn-sm buttons: Entrada 'Recibir paquete' disabled + muted 'Ya se recibió'; Coordinación 'Pausar bot'; Ruta 'Asignar' disabled + 'Solo PENDIENTE o EN ALMACEN'; Pago 'Corregir método'; Caja 'Cobrar' disabled + 'Primero valida la transferencia'; Devolución 'Aceptar devolución' disabled + 'No hay devolución abierta'; Empresa 'Editar'.
TABS (nav-tabs): 'Línea de tiempo' (active) · 'Pago y cobros' · 'Entrega y devoluciones' · 'Datos y conversación' · 'Liquidación'. Timeline in today's history style (time column, round outlined icon node, small white card with title and grey author pill), newest first: 'Transferencia informada por el mensajero', 'Entregada al cliente (E. CLIENTE)', 'Asignada a Mensajero 07 (ASIGNADA)', 'Bot: cliente confirmó la ruta', 'Recibida (PENDIENTE)', 'Creada por la empresa (FACTURADA)'.
FOOTER: btn-secondary btn-sm 'Cerrar'.
```
MOBILE: `MOBILE: modal-fullscreen; badges wrap; next-step box first with buttons full width; stage boxes stacked as an accordion; tabs scroll horizontally.`

### E9a — Buscador abierto + decisiones 10 y 12 · Variante A («Todas las órdenes» en el submenú; indicador del bot junto a los pasos)

Edita sobre: E2. Dispositivo: **escritorio y móvil**.

```text
E9a — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) TOP BAR: after the date/time add an 'input-group input-group-sm' (max 420px, white input, 0.25rem radius) with placeholder 'Buscar orden: número, teléfono o QR' and a btn-outline-light button with fa-qrcode. Show its dropdown OPEN below (dropdown-menu shadow, 12px radius): 3 result rows (NFactura bold text-primary, 'Tienda Demo A', state badge with icon and text such as 'ASIGNADA' bg-warning-subtle, fecha), a divider and the item 'Ver todos los resultados'.
2) SIDEBAR: under 'Operaciones' add a fifth sub-link 'Todas las órdenes' (fa-list), ACTIVE.
3) MAIN: the stepper stays with NO active step. At the right of the stepper row, before 'Cargar Facturas', the existing read-only link 'Envío automático: activo' (green #15803d, fa-circle-check, bold small) with 'badge bg-secondary-subtle text-secondary-emphasis' 'Solo administradores'.
4) Under the stepper: h4 'Todas las órdenes' + muted subtitle 'Todas las órdenes, en cualquier estado', a 'Domicilio | Nacional' segmented selector, and below it EXACTLY the base screen's Consulta content (dates, Consultar, the 5 state cards, 'Coordinación WhatsApp:' filters, DataTables table), but without the 'Devolver' column, without the returns button and without the access buttons row. Muted caption above the table: 'Toca el número para abrir la ficha de la orden'.
```
MOBILE: `MOBILE: the search goes full width in a second row under the top bar, with the results dropdown open full width; stepper as a scrollable pill row; table rows as today's white cards.`

### E9b — Variante B de las decisiones 10 y 12 (lista general como bandeja «Consulta» dentro de Ruta; indicador junto a la lista)

Edita sobre: E4. Dispositivo: **escritorio**.

```text
E9b — EDIT this screen. Keep the existing Bootstrap 5 layout, sidebar, top bar, stepper, classes and colors exactly (DESIGN.md); no new colors, fonts or KPI tiles; fictional data. Only change:
1) TOP BAR: add, after the date/time, the closed search 'input-group input-group-sm' (max 420px, white input) with placeholder 'Buscar orden: número, teléfono o QR' and a btn-outline-light fa-qrcode button.
2) SIDEBAR: submenu under 'Operaciones' keeps only 'Por pasos' (active), 'Recibir paquetes', 'Asignar mensajeros', 'Pagos por confirmar 5'. No 'Todas las órdenes'.
3) '3 Ruta' active. Its segmented selector gets a fifth tray at the end, 'Consulta' (active).
4) Content: EXACTLY the base screen's Consulta content (dates, Consultar, the 5 state cards, the access row with 'Listas por ruta', 'Pagos por confirmar 5' and the read-only link 'Envío automático: activo' + 'badge bg-secondary-subtle text-secondary-emphasis' 'Solo administradores', 'Coordinación WhatsApp:' filters, DataTables table) without the 'Devolver' column and without the returns button. Remove the bottom assign bar.
```

---

## 4. Textos visibles nuevos a aprobar (v2)

Todos son **propuesta**; ninguno cambia un valor guardado. Esta tabla **sustituye** a la de la v1 (T01–T49). «Sustituye» indica el texto de hoy cuando existe.

| # | Texto propuesto | Dónde | Sustituye | Prompt |
|---|---|---|---|---|
| T01 | Operaciones · Órdenes · Administración (el dueño elige uno) | Entrada del menú (grupo con submenú) | Inicio A. | E1a, E1b, E1c |
| T02 | Por pasos | Primera opción del submenú | — | E1a |
| T03 | Recibir paquetes | Opción del submenú y bandeja de Entrada | Recepción (pestaña) | E1a, E2 |
| T04 | Asignar mensajeros | Opción del submenú (abre Ruta › Por asignar) | Asignación (selector) | E1a, E4 |
| T05 | Pagos por confirmar | Opción del submenú y bandeja de Caja (el texto ya existe en el botón) | — | E1a, E6a |
| T06 | Todas las órdenes · Todas las órdenes, en cualquier estado · Toca el número para abrir la ficha de la orden | Opción del submenú y página de la lista general (variante A de la decisión 10) | Consulta | E9a |
| T07 | Entrada · Coordinación · Ruta · Devoluciones · Caja · Empresas | Pasos de la barra | Entrega Domicilio · Envió Nacional · Facturas API · Recepción (pestañas) | E2–E9 |
| T08 | Paquetes que llegan al almacén · Clientes por coordinar con el bot · Asignar y seguir las entregas · Paquetes que el mensajero no pudo entregar · Cobros, pagos y cierre del día · Liquidar, facturar y cobrar a cada empresa | Subtítulos de cada paso | Control de Logística, Asignaciones de Paquetes. | E2–E7 |
| T09 | Por llegar · Llegadas por API · Órdenes de empresas · Recibidos ahora · n por recibir | Bandejas y textos de Entrada | Facturas API · Inicio E. (para el interno) | E2 |
| T10 | Sin coordinar · Pide atención · Listas por ruta · Sin coordinar desde · Gestionar | Bandejas y tabla de Coordinación | (textos actuales de Sin coordinar) | E3 |
| T11 | Domicilio · Nacional · Por asignar · Asignar con escáner · En la calle · Nacional en terminal | Selectores de Ruta | Entrega Domicilio · Envió Nacional · Consulta · Asignación | E4 |
| T12 | n seleccionadas · Mensajero · Asignar · Reasignación | Barra de asignación de Ruta | Delivery / AGREGAR (Nacional) | E4 |
| T13 | Por revisar · Almacén · Entregadas al comercio · Aceptar · Rechazar · Devolución: Por revisar · Tiempo en almacén · Vencida (más de 72 h) · Recibir en almacén · Reasignar · Entregar al comercio | Paso Devoluciones (variante A) | n devolución(es) por revisar · Devolver al comercio | E5a |
| T14 | Devoluciones por revisar · En almacén · Entregadas al comercio · Las devoluciones se gestionan desde la orden | Filtros rápidos en Ruta (variante B) | — | E5b |
| T15 | Cobrar a mensajeros · Cobros registrados · Cierre del día · Historial de cierres | Bandejas de Caja | Recibir dinero / Recibir todas · Recepciones de hoy · Cierre Caja · Historial | E6a |
| T16 | Cobrar · Cobrar todas · Recibir devoluciones · Valida la transferencia primero | Cobrar a mensajeros | Recibir · Recibir todas | E6a, E6b |
| T17 | Hay n transferencias por validar de estos mensajeros · Validarlas ahora · Abrir la bandeja completa | Aviso y panel lateral (variante A) | — | E6a |
| T18 | Hay n transferencias por validar: confírmalas en la tabla antes de cobrar | Aviso (variante B) | — | E6b |
| T19 | Por liquidar · Liquidaciones · Facturas y cobros · Anticipos · Por liquidar → Liquidación → Factura → Cobro | Bandejas y franja de flujo de Empresas | Liquidación · Facturación › Consultar Facturas · Opciones › Empresas › Anticipo | E7 |
| T20 | Órdenes por liquidar · Desde · Monto a liquidar · Anticipo disponible · Deuda anterior · Nueva liquidación · n empresas con órdenes por liquidar · Saldo de anticipo · Registrar anticipo | Tabla y tarjeta de Empresas | — | E7 |
| T21 | Buscar orden: número, teléfono o QR · Ver todos los resultados | Buscador de la barra superior | — | E9a, E9b |
| T22 | No hay órdenes con «…». Prueba con el número completo o el teléfono sin guiones. | Buscador sin resultados (estado vacío; no dibujado) | — | — |
| T23 | Orden F-… · Liquidación: sin liquidar | Cabecera de la Ficha | Historial de la factura | E8 |
| T24 | Siguiente paso: validar la transferencia · Confirmar transferencia | Caja «Siguiente paso» de la Ficha | Confirmar | E8 |
| T25 | Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa | Grupos de acciones de la Ficha | — | E8 |
| T26 | Línea de tiempo · Pago y cobros · Entrega y devoluciones · Datos y conversación · Liquidación | Pestañas de la Ficha | Historial (modal) | E8 |
| T27 | Ya se recibió · Solo PENDIENTE o EN ALMACEN · Primero valida la transferencia · No hay devolución abierta | Motivos de acción deshabilitada (ejemplos; el texto real lo da el servidor) | Mensajes de error actuales | E8 |
| T28 | Consulta (como bandeja de Ruta) | Variante B de la decisión 10 | (mismo texto, otro sitio) | E9b |

Se conservan sin cambio de texto: «Cargar Facturas», «Escanea la etiqueta o escribe el número de factura», «Recibir», «Cámara», «También sin despachar», «Recibir seleccionadas», «Coordinación WhatsApp:», «n cliente(s) piden atención», «Listas por ruta», «Envío automático: activo», chips del bot y todos los estados.

Textos de la v1 que **se retiran**: «Hoy», «Lo que hay que atender ahora», «Solo ves las bandejas que tienes permitidas.», «Consulta de órdenes», los 9 títulos de grupo numerados del menú y sus entradas (T06–T13 de la v1).

---

## 5. Variantes y decisión pendiente que representa cada una

| Decisión | Variante A | Variante B | Variante C | Qué comparar |
|---|---|---|---|---|
| **Nombre** de «Inicio A.» (pedido del dueño, 16/12/2026) | **E1a** «Operaciones» | **E1b** «Órdenes» | **E1c** «Administración» | Cuál describe mejor el trabajo diario. «Administración» puede confundirse con «Solo administradores» y con Opciones/Configuración |
| **3** · Confirmar transferencias | **E6a**: una sola bandeja (Pagos por confirmar); en Cobrar a mensajeros, panel lateral con el mismo componente | **E6b**: botones Confirmar / No recibida en cada pantalla con una regla común | — | Si el panel lateral ahorra ir y volver sin duplicar acciones |
| **10** · Dónde va la lista general de órdenes | **E9a**: opción «Todas las órdenes» del submenú (página propia sobre la barra de pasos) | **E9b**: bandeja «Consulta» dentro de 3 · Ruta | — | Acceso directo frente a no añadir opciones al menú. La opción b) del informe (Reportes, solo lectura) no se dibuja: es el mismo diseño en otro sitio |
| **11** · Devoluciones y #231 | **E5a**: paso propio «Devoluciones» con bandejas | **E5b**: sin paso; filtros rápidos en Ruta › En la calle y acciones en la fila y en la Ficha (barra de 5 pasos) | — | Si hace falta un paso propio o basta el filtro |
| **12** · Indicador «Envío automático» | **E9a**: junto a la barra de pasos (visible en todos los pasos) | **E9b**: junto a la lista general, como hoy | — | Visibilidad para el administrador frente a no recargar la barra |

Notas:
- E9a une las variantes A de las decisiones 10 y 12; E9b une las B. Se pueden combinar sin otro boceto: el indicador es un enlace que se mueve.
- Decisión 6 (Torre de control para todos) y decisión 7 (Inicio E. del interno) no se dibujan: la Torre de control y la entrada Inicio E. **se quedan como están en el menú** (pedido del dueño); la bandeja «Órdenes de empresas» de Entrada es el atajo del interno.

---

## 6. Capturas y enlaces

**Aprobado por el dueño el 16/12/2026** («Apruebo») tras revisar la galería `Galeria-bocetos-F2.html`. Se aprueban los bocetos como referencia visual. Las variantes A/B (decisiones 3, 10, 11 y 12), el nombre del grupo (Operaciones / Órdenes / Administración) y cada texto visible siguen pendientes de decisión en la spec de cada fase.

**Proyecto Stitch:** «SLS - Panel por etapas (F2)», `projects/17816279572226986418` (creado por API; el proyecto antiguo del Cierre de caja es de tipo DESIGN_V2 y la API no permite editar sus pantallas). Sistema de diseño cargado desde `DESIGN.md` (asset `e2b488f3751d4ce5a5596e0794496d67`).

**Método:** la pantalla base la generó Stitch recreando Inicio A. con el `DESIGN.md` real; cada boceto es una edición de la base o de otro boceto (`edit_screens`). El HTML de Stitch se descargó **solo al vault** para renderizar las capturas con Edge sin interfaz (escritorio 1440 px, móvil 500 px) y no va al repositorio. En el render se corrigió únicamente la pila de fuentes, porque Stitch la entrega como un solo nombre entre comillas y cae en una fuente con serifa.

**Revisión previa a la entrega:** E9a, E9b y E6a se regeneraron porque la primera versión se desviaba del estilo (tarjetas con números grandes, filtros sin píldoras, fechas en formato EE. UU., panel lateral sin fondo oscuro).

| Boceto | Dispositivo | screenId | Captura / HTML |
|---|---|---|---|
| Base (recreación de Inicio A.) | DESKTOP | 3e729aa6fc1743b8813faad449d885ea | ![[BASE-D.png]] · `BASE-D.html` |
| E1a | DESKTOP | 3e04410ad0b445568ff9b7fe30b31335 | ![[E1a-D.png]] · `E1a-D.html` |
| E1a | MOBILE | c340da5512e449be9bd9e37b3f40eda4 | ![[E1a-M.png]] · `E1a-M.html` |
| E1b | DESKTOP | 1b379784a0ab461abd7fbd0c57dac525 | ![[E1b-D.png]] · `E1b-D.html` |
| E1c | DESKTOP | bea821bc022b45ec897e3f617e07ed0e | ![[E1c-D.png]] · `E1c-D.html` |
| E2 | DESKTOP | 0df226ddb62f4dff9c610a55c726b314 | ![[E2-D.png]] · `E2-D.html` |
| E2 | MOBILE | 1a9cd808bac244569dbec0f69802b889 | ![[E2-M.png]] · `E2-M.html` |
| E3 | DESKTOP | e1b911f89a6e4e6b8e1fc129d09dbd33 | ![[E3-D.png]] · `E3-D.html` |
| E4 | DESKTOP | 1248834413524d2499a1534c411ab457 | ![[E4-D.png]] · `E4-D.html` |
| E4 | MOBILE | 604f45d54e34423ca31e4be5250c852c | ![[E4-M.png]] · `E4-M.html` |
| E5a | DESKTOP | a5da5f4814484742bab2739027b5c920 | ![[E5a-D.png]] · `E5a-D.html` |
| E5b | DESKTOP | 649e627fc6934311bc14c4ca525f7dee | ![[E5b-D.png]] · `E5b-D.html` |
| E6a (2.ª generación) | DESKTOP | 10b3c9bf814f43eb8ca58087ab49b94b | ![[E6a-D.png]] · `E6a-D.html` |
| E6a (2.ª generación) | MOBILE | 5888c65f7ada4824a2bfe5e66ee9e89a | ![[E6a-M.png]] · `E6a-M.html` |
| E6b | DESKTOP | 93e7b700600e4be794295a57e17a7d44 | ![[E6b-D.png]] · `E6b-D.html` |
| E7 | DESKTOP | 5c268bdcc7e94262b4adb46f1b07bec5 | ![[E7-D.png]] · `E7-D.html` |
| E8 | DESKTOP | 969e8fc8adc84ef8a69004185fe04959 | ![[E8-D.png]] · `E8-D.html` |
| E8 | MOBILE | 66fbc8664e3a4b408042542a7944242c | ![[E8-M.png]] · `E8-M.html` |
| E9a (2.ª generación) | DESKTOP | bc1b2e3ac26140489e61559ac7abafa6 | ![[E9a-D.png]] · `E9a-D.html` |
| E9a (2.ª generación) | MOBILE | bd96748d8978485b996a2002ebdeb837 | ![[E9a-M.png]] · `E9a-M.html` |
| E9b (2.ª generación) | DESKTOP | 5bcc40ff815440b2a9755fb075678444 | ![[E9b-D.png]] · `E9b-D.html` |

### 6.1 Decisiones de las variantes (dueño, 16/12/2026: «Aplica lo que sea más intuitivo»)

El dueño delegó la elección en el criterio más intuitivo. Se eligió:

| Decisión | Elegida | Boceto | Motivo |
|---|---|---|---|
| Nombre del grupo | **Operaciones** | E1a | Describe el trabajo del día. «Órdenes» se confunde con «Todas las órdenes» y «Administración» es demasiado genérico. |
| 3 · Confirmar transferencias | **B: en la propia fila** | E6b | Se confirma donde se ve el problema, sin abrir otro panel. La bandeja «Pagos por confirmar» sigue en el paso Caja y en el submenú como lista completa. |
| 11 · Devoluciones | **A: paso propio** | E5a | Las devoluciones se ven con su contador en la barra de pasos y no quedan escondidas en filtros. **Antes de la spec** hay que confirmar con el dueño que no choca con #231: es un paso dentro de la página, no el módulo de almacén retirado. |
| 10 · Lista general | **A: «Todas las órdenes» en el submenú** | E9a | Se encuentra a la primera desde el menú, además del buscador de la barra superior. |
| 12 · Indicador «Envío automático» | **Junto a la barra de pasos** (solo administradores) | E9a | Siempre a la vista sin ocupar una bandeja. |

**Detalles menores conocidos (para la implementación, no se regeneraron):** E3 pone el botón rojo «piden atención» bajo los filtros; E5b muestra el estado con un icono de moto en vez del de ASIGNADA; E7 añade una «Tienda Demo D»; E9a-M no muestra la barra de pasos; las flechas de algunos select pisan el texto. Al implementar manda `DESIGN.md` y el layout real (Bootstrap 5.3.8), igual que en el Cierre de caja.

Al evaluar cada boceto: **manda `DESIGN.md`** sobre lo que traiga Stitch (si cambia colores, fuente, radios, menú o añade tarjetas KPI, se descarta); contraste ≥ 4.5:1 (usar `text-body-secondary` / `#4b5563` para texto atenuado sobre fondos grises); áreas táctiles ≥ 44 px en móvil; foco visible (`outline 3px #1d4ed8`); estado nunca solo por color (la insignia de estado de 32 px lleva `aria-label`; en la barra de pasos, el número y el texto); la barra de pasos es una lista de pestañas (`role="tablist"`, flechas izquierda/derecha, Enter abre el paso); ningún «Pago: Pendiente/Pagada»; ningún monto en contadores de Caja.

---

## Preguntas abiertas

1. **Ocultar o deshabilitar por permiso.** Se propone: sin permiso se oculta; bloqueado por el estado de la orden se ve deshabilitado con motivo. ¿Lo aprueba el dueño?
2. **Insignia «Solo administradores».** En los bocetos es una anotación. ¿Debe verse en el sistema real?
3. **Montos en Cobrar a mensajeros.** El boceto no muestra montos por el conteo ciego, pero «Recibir todas» (v2.23.4, #243) ya muestra el efectivo esperado y el total de transferencias. Confirmar qué regla vale antes de la spec de F2-2.
4. **Monto en «Por liquidar».** Es dinero de la empresa, no el pago de la orden. Confirmar que se puede mostrar.
5. **«Por cobrar / Cobrada»** en las facturas de la empresa: ¿se aceptan o se prefiere «Pendiente de cobro / Cobrada»?
6. **Motivos de bloqueo de la Ficha** (T27): se cierran en la spec de F2-1 con las reglas del servidor.
7. **No existe `UX/Preferencias-Diseno.md`** con el estado de Stitch ni el `projectId`. Crearlo al generar los bocetos (`stitch: aceptado`).
8. **Entradas del menú que repiten un paso** («Sin coordinar», «Cierre Caja», «Liquidación», «Facturación», «Inicio E.»): el dueño pidió mantener el menú; se dejan igual. ¿Se retiran más adelante o se quedan como accesos directos?
9. **Domicilio | Nacional**: en los bocetos es un selector dentro de Ruta y de la lista general. ¿Hace falta también en Entrada y Caja, o un único selector junto a la barra de pasos?
10. **Paso que se abre por defecto** al entrar por «Por pasos»: el primero con trabajo pendiente (propuesta) o el último usado.
11. **Letra de la tabla de la Consulta**: en pantallas ≥ 1440 px baja a 0.65rem (≈ 10 px) y entre 768 y 1439 px la regla de celdas no se aplica por una coma de más en `Factura_Delivery_Envios.css`. La base lo reproduce tal cual; conviene corregirlo en la implementación (legibilidad). No bloquea los bocetos.
12. **Numeración de pasos según permisos**: si un usuario no ve un paso, ¿se recorren los números (propuesta) o se mantienen fijos?
13. **`P1a-D.html` en la carpeta de bocetos**: es código exportado de Stitch y la regla es no descargarlo. Se recomienda borrarlo (no lo borro: decide el dueño u orquestador).

## Trazabilidad

- Fuentes leídas en el repositorio (solo lectura): `Views/Shared/_Layout.cshtml`, `Views/Shared/_Menu.cshtml`, `Views/Home/Home_Administrador.cshtml`, `Views/Home/_Home_A_Delivery_Consulta.cshtml`, `Views/Despacho/_Recepcion.cshtml`, `Js/Home_A/Home_A_F_D_Consulta.js` (columnas e insignias de estado), `Js/WhatsAppBot/WA_Chips.js`, `WA_Panel.js`, `WA_Pagos.js`, `WA_Listas.js`, `WA_Config_Panel.js` (chips, filtros, accesos e indicador), `Js/Home_E/Home_Empresas_Devolver_Orden.js` (botón Devolver), `bundleconfig.json` y los CSS citados en la sección 1.
- Buscador ui-ux-pro-max (`search.py`, sin `--persist`: el sistema de diseño es el Bootstrap existente; no hay `design-system/smart-logic-solutions/MASTER.md`; `DESIGN.md` documenta el sistema real):
  - `"stepper wizard steps" --domain ux` → sin coincidencia; reintento `"multi step progress" --domain ux` → «Progress Indicators» (indicar los pasos). Aplicado: barra de pasos numerada con contador.
  - `"tabs navigation count badge" --domain ux` → «Contextual Live Badge Updates» (anunciar «5 pagos por confirmar», no un número suelto), «Sticky Navigation», «Keyboard Navigation». Aplicado: contadores con texto accesible y barra de pasos como lista de pestañas navegable con teclado.
  - `"submenu sidebar nested" --domain ux` → sin coincidencia; reintento `"active state navigation" --domain ux` → «Active State», «Deep Linking». Aplicado: opción activa del submenú resaltada y cada opción abre un paso/bandeja concretos (dirección enlazable).
  - De la v1 siguen vigentes: «Disabled States» (motivo en texto), «Table Handling» (tarjetas en móvil), «No Results» y «Autocomplete» (buscador).
- Memoria: la herramienta de grafo (`graph_query_related`) no estaba disponible para este agente; se consultaron directamente las notas enlazadas del vault.
- Stitch: las herramientas MCP no estaban disponibles para este agente; este documento es el **Prompt Pack Stitch** que ejecuta el orquestador.
