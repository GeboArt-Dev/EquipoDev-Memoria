---
tags: [smart-logic-solutions, ux]
fecha: 2026-12-16
estado: BORRADOR
issue: "#298"
fase: "Fase 2 (F2-1 a F2-5)"
---
# UX - Bocetos Stitch panel por etapas

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Informe base: [[UX - Analisis del flujo interno de la orden y estructura de opciones]] (secciones 5, 6 y 7) · Precedente aprobado de estilo y método: [[UX - Cierre de caja diseño Stitch]] · Relacionadas: [[UX - Forma de pago real al entregar]] (chips de método y transferencia), [[UX - Devolucion reasignacion almacen]].

Documento para el orquestador: brief y prompts listos para pegar en Google Stitch. **Son bocetos de referencia visual, no código de producción.** El HTML que genere Stitch no se descarga ni se copia al repositorio (igual que en el Cierre de caja).

---

## 1. Objetivo y alcance

**Objetivo.** Ver, antes de escribir specs y ADR de la Fase 2 del #298, cómo quedan en pantalla la estructura por etapas (menú, «Hoy», buscador), la Ficha de la orden y los centros de Caja, Entrada, Ruta, Devoluciones y Empresas, y dar al dueño variantes A/B de las decisiones pendientes para que elija mirando.

**Pantallas (cada una en escritorio 1440 px y en móvil / 800 px):**

| # | Pantalla | Prompts | Fase del informe |
|---|---|---|---|
| 1 | Menú lateral por etapas + página «Hoy» + buscador en la barra superior | P1a · P1b + P1c | F1-1, F1-8, F0-1 |
| 2 | Ficha de la orden v1 | P2a · P2b | F2-1 |
| 3 | Centro de Caja | P3a · P3b · P3c · P3d · P3e · P3f | F2-2 |
| 4 | Centro de Entrada y Ruta, con Devoluciones | P4a · P4b · P4c · P4d | F2-3, F2-4 |
| 5 | Empresas: Por liquidar → Liquidación → Factura → Cobro, con anticipos | P5a · P5b · P5c | F2-5 |

**Reglas que respeta cada prompt.**
- **Ningún estado guardado cambia.** Se usan los nombres reales: FACTURADA, DESPACHADA, PENDIENTE, ASIGNADA, E. CLIENTE, RECIBIDA, PENDIENTE ALMACEN, EN ALMACEN, DEVUELTA AL COMERCIO, DEVUELTA, ANULADA, E. TERMINAL. «Por revisar» es el estado de la **devolución**: la orden sigue ASIGNADA (ADR 018).
- **Nunca «Pago: Pendiente / Pagada»** (Forma de pago v2, ajuste 3). Solo dos datos: **Método** (Efectivo, Transferencia, Sin registrar) y **Transferencia** (Pendiente de validar, Confirmada, No recibida), sin rojo ni verde. El ámbar queda reservado para «Posible conflicto de pago».
- **Conteo ciego.** Los contadores de «Hoy», del menú y de Caja cuentan **órdenes**, nunca montos por cobrar ni lo recolectado en el día. Cobrar a mensajeros y Cobros registrados no muestran montos en el boceto (ver Preguntas abiertas 3).
- **Textos visibles = propuesta.** Todo texto nuevo está en la tabla de la sección 4 y lo aprueba el dueño antes de implementarse.
- **Datos ficticios**: empresas «Tienda Demo A/B/C», «Cliente Demo 01…», «Mensajero 03/07/11», órdenes «F-001234», teléfonos 809-555-01xx, NCF «B01XXXXXXXX», moneda RD$, fechas dd/mm/aaaa.
- **Estilo**: colores y tipografía de Bootstrap 5.3.8 del sistema actual (layout SB Admin: barra superior y menú lateral oscuros). No se usa la paleta verde ni las fuentes de Stitch (misma decisión que en el Cierre de caja).

### 1.1 Permisos: qué se oculta y qué se deshabilita

Criterio propuesto (pendiente de visto bueno, Preguntas abiertas 1):
- **Sin permiso → se oculta** (entrada del menú, tarjeta de «Hoy», pestaña o botón).
- **Con permiso pero bloqueado por el estado de la orden → se ve deshabilitado con el motivo en texto.**
- El servidor sigue comprobando cada acción; ocultar no protege nada (principio 6 del informe).

| Elemento | Se muestra a | Se oculta al resto | Prompt |
|---|---|---|---|
| Buscar orden (barra superior) | Todo interno | Empresas y mensajeros | P1a |
| Tarjetas de «Hoy» | Solo las de bandejas que el usuario puede abrir (decisión 6) | Las demás tarjetas | P1a, P1b |
| «Alertas del bot» e indicador «Envío automático» | Solo administradores (ADR 006, P1), solo lectura | Resto | P1a, P1c |
| 1 · Entrada | Permiso actual de recepción / Inicio A. | — | P4a |
| › Llegadas por API | `FACTURA_API` (D42) | Sin ese permiso | P1a, P4a |
| 2 · Coordinación y 3 · Ruta | `FACTURA_DELIVERY_ASIGNAR` (o el permiso «Ruta» nuevo, decisión 4) | — | P1a, P4b |
| › Entregar por un mensajero | Solo administradores (hoy «App de mensajeros») | Resto | P4b |
| 4 · Devoluciones (o sus filtros y acciones) | Solo administradores (ADR 018, Q7) | Resto | P4c, P4d |
| 5 · Caja | `FACTURA_DELIVERY_ASIGNAR` o `CIERRE_CAJA` mientras no exista el permiso «Caja» (sección 5.5 del informe) | — | P3* |
| › Marcar no recibida una transferencia ya confirmada (C → N) | Solo administradores | Resto | P3c |
| › Cobros registrados de días anteriores (hasta 31) | Solo administradores | Resto ve solo hoy | P3d |
| › Rehacer / Anular cierre | «Autorizar cierres de caja» o autorización de supervisor | — (piden autorización) | P3e |
| › Historial: «Dinero por mensajero» y «Trazabilidad de una orden» | Solo administradores | Pestañas ocultas | P3e |
| 6 · Empresas | Permiso de Liquidación / Facturación (hoy no se comprueba en el menú: D41, decisión 5) | Sin permiso | P5* |
| › Anular liquidación · Desmarcar pago | Solo administradores | Resto | P5b, P5c |
| 7 · Mensajeros › Ver la app de un mensajero | Solo administradores | Resto | P1a |
| 9 · Configuración | Solo administradores | Resto | P1a |
| Ficha de la orden: acciones por etapa | Las de los permisos del usuario | Sin permiso: ocultas; bloqueadas por estado: deshabilitadas con motivo | P2a, P2b |

En los bocetos, los elementos solo de administrador llevan la pastilla «Solo administradores» para que el dueño vea qué cambia según el permiso. **Esa pastilla es una anotación del boceto**, no un texto a implementar salvo que el dueño lo pida.

---

## 2. Guía de estilo común (pegar al inicio de cada prompt)

```text
STYLE: Spanish-language internal admin web panel, Bootstrap 5.3 look (SB Admin layout). Dark top bar and dark 240px left sidebar (#212529, white text, small uppercase grey group headings, collapsible groups, active item highlighted). Page bg #f8f9fa; white cards, no border, soft shadow, 8px radius. System fonts (Segoe UI, Roboto, Arial); no custom fonts, no green theme. Colors: primary #0d6efd, success #198754, warning #ffc107 with dark text, danger #dc3545, info #0dcaf0, text #212529. Pill badges with light tinted bg + dark text, always text + icon, never color only. Font Awesome icons. Money 'RD$ 1,250.00', tabular numbers; dates dd/mm/aaaa. Controls ≥44px, 3px blue focus ring. Disabled actions grey with the reason in text. Fictional data only.
```

**Cómo usarlo (orquestador):**
1. Escritorio: guía + cuerpo del prompt, `deviceType: DESKTOP` (1440 px). Id de captura `Pn-D`.
2. Móvil / 800 px: guía + cuerpo + la línea **MOBILE** del prompt, `deviceType: MOBILE` (o `TABLET` si se quiere ver 800 px). Id `Pn-M`.
3. Máximo 1 o 2 generaciones por prompt. Guía + cuerpo + línea móvil ≈ 2.500 caracteres como máximo.
4. Proyecto Stitch: el mismo del Cierre de caja si existe (decisión 8 a); si no, crear uno nuevo con nombre genérico (sin datos del cliente).

---

## 3. Prompts

### P1a — Menú por etapas + «Hoy» + buscador · Variante A (lista general y «Envío automático» en HOY)

```text
P1a — Page 'Hoy' + staged sidebar + order search (variant A).
TOP BAR: logo 'SLS'; wide search field 'Buscar orden: número, teléfono o QR' with a QR icon button, showing an open dropdown with 3 results (No. F-001234, empresa, status badge, fecha) and a last row 'Ver todos los resultados'. Right: switch 'Modo práctica', date/time, user menu, '?' icon 'Cómo usarme'.
SIDEBAR: first item 'Hoy' (active). Then numbered groups with count badges: 1 · ENTRADA (Recibir paquetes, Por llegar 12, Llegadas por API 3, Sincronizar facturas, Órdenes de empresas); 2 · COORDINACIÓN (Sin coordinar 7, Listas por ruta); 3 · RUTA (Por asignar 18, Asignar con escáner, En la calle 24, Entregar por un mensajero, Nacional en terminal 2); 4 · DEVOLUCIONES (Por revisar 4, Almacén 6, Entregadas al comercio); 5 · CAJA (Pagos por confirmar 5, Cobrar a mensajeros, Cobros registrados, Cierre del día, Historial de cierres); 6 · EMPRESAS, 7 · MENSAJEROS, 8 · REPORTES, 9 · CONFIGURACIÓN collapsed.
MAIN: title 'Hoy', subtitle 'Lo que hay que atender ahora'. 4-column grid of counter cards (icon in tinted square, label, big number, link 'Abrir'): Para recibir, Sin coordinar, Por asignar, En la calle, Por revisar, Pagos por confirmar, Incidencias de pago, Por liquidar. Order counts only, never money. Right column: card 'Alertas del bot' (3 items) and card 'Envío automático' with read-only badge 'Activo' and pill 'Solo administradores'.
Below, full width card 'Todas las órdenes': status chips (PENDIENTE, ASIGNADA, E. CLIENTE, RECIBIDA, EN ALMACEN, DEVUELTA AL COMERCIO, ANULADA), date range, dropdowns 'Coordinación WhatsApp' and 'Filtros de pago'; table No. (link), Empresa, Cliente, Estado, Método, Mensajero. No action buttons: each row opens the order card.
```
MOBILE: `MOBILE: sidebar becomes an off-canvas menu behind a hamburger; search full width under the top bar; counter cards 2 per row; alert cards below; the order table becomes stacked cards (No., estado, empresa, cliente).`

### P1b — «Hoy» · Variante B (sin lista general ni «Envío automático»)

```text
P1b — Variant B of the 'Hoy' page. Same top bar with the search field 'Buscar orden: número, teléfono o QR' (dropdown closed) and same staged sidebar as variant A, except group 3 · RUTA starts with a new entry 'Consulta de órdenes'. 'Hoy' is active.
MAIN: title 'Hoy', subtitle 'Lo que hay que atender ahora'. 4-column grid of counter cards (icon in tinted square, label, big number, link 'Abrir'): Para recibir 9, Sin coordinar 7, Por asignar 18, En la calle 24, Por revisar 4, Pagos por confirmar 5, Incidencias de pago 1, Por liquidar 9. Order counts only, never money.
Under the cards a small muted line: 'Solo ves las bandejas que tienes permitidas.'
Then one wide card 'Alertas del bot' with 3 alerts (icon, short text, time, link 'Ver orden') and a link 'Ver todas'.
This page has NO order table and NO 'Envío automático' card (they live in 'Consulta de órdenes').
```
MOBILE: `MOBILE: off-canvas sidebar; search full width; counter cards 2 per row; alerts as a list below.`

### P1c — «Consulta de órdenes» dentro de 3 · Ruta · Variante B (con «Envío automático»)

```text
P1c — Variant B, page 'Consulta de órdenes' under 3 · RUTA (active in the sidebar). Same top bar with the order search.
Header: title 'Consulta de órdenes', subtitle 'Todas las órdenes, en cualquier estado'. At the right of the header a read-only pill 'Envío automático: Activo' (robot icon) with pill 'Solo administradores'. It is not a switch.
Filters row: status chips with counts (PENDIENTE 18, ASIGNADA 24, E. CLIENTE 9, RECIBIDA 40, EN ALMACEN 6, DEVUELTA AL COMERCIO 2, ANULADA 1), date range 'Desde' / 'Hasta', dropdowns 'Coordinación WhatsApp' and 'Filtros de pago'.
Table: No. (blue link), Empresa, Cliente, Sector, Estado badge, Método chip (Efectivo / Transferencia, neutral grey and blue), Transferencia chip (Pendiente de validar / Confirmada), Mensajero, Fecha. No action buttons. Caption above the table: 'Toca el número para abrir la ficha de la orden'. Pagination 25 per page.
```
MOBILE: `MOBILE: filters collapse into a 'Filtros' button with a count; status chips scroll horizontally; rows become stacked cards; pill 'Envío automático' under the title.`

### P2a — Ficha de la orden v1 · orden entregada con transferencia por validar (pestaña Línea de tiempo)

```text
P2a — 'Ficha de la orden': large modal (about 1140px) over a dimmed list page.
HEADER: 'Orden F-001234' + copy icon; 'Tienda Demo A'; badge 'Domicilio'; status badge 'E. CLIENTE'; bot badge 'Coordinada'; payment chips 'Transferencia' and 'Pendiente de validar' (neutral blue/grey, no red or green; never 'Pagada' or 'Pendiente de pago'); 'Mensajero 07'; 'Liquidación: sin liquidar'. Close X.
NEXT STEP box (light blue, arrow icon): 'Siguiente paso: validar la transferencia' + primary button 'Confirmar transferencia' and outline 'No recibida'.
ACTIONS BY STAGE: a row of 7 small labelled groups: Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa, each with 1-2 small buttons. Disabled ones are grey with the reason under them: Entrada 'Recibir paquete' → 'Ya se recibió'; Ruta 'Asignar' → 'Solo PENDIENTE o EN ALMACEN'; Caja 'Cobrar' → 'Primero valida la transferencia'; Devolución 'Aceptar devolución' → 'No hay devolución abierta'. Enabled: Coordinación 'Pausar bot', Pago 'Corregir método', Empresa 'Editar'.
TABS: 'Línea de tiempo' (active) · 'Pago y cobros' · 'Entrega y devoluciones' · 'Datos y conversación' · 'Liquidación'.
Vertical timeline, newest first, each item with time, icon, text and who: 'Transferencia informada por el mensajero', 'Entregada al cliente (E. CLIENTE)', 'Asignada a Mensajero 07 (ASIGNADA)', 'Bot: cliente confirmó la ruta', 'Recibida en SLS (PENDIENTE)', 'Creada por la empresa (FACTURADA)'.
FOOTER: 'Cerrar'.
```
MOBILE: `MOBILE: full-screen page instead of modal; header items stacked; next-step box sticky at the bottom with the primary button; stage actions as an accordion; tabs as horizontally scrollable pills.`

### P2b — Ficha de la orden v1 · devolución por revisar (pestaña Entrega y devoluciones)

```text
P2b — Same 'Ficha de la orden' modal as before, another order.
HEADER: 'Orden F-001877'; 'Tienda Demo B'; 'Domicilio'; status badge 'ASIGNADA' + badge 'Devolución: Por revisar'; bot badge 'Coordinada'; method chip 'Efectivo'; 'Mensajero 03'; 'Liquidación: sin liquidar'.
NEXT STEP box (light blue): 'Siguiente paso: revisar la devolución del mensajero' + primary 'Aceptar devolución' and outline 'Rechazar', pill 'Solo administradores'.
ACTIONS BY STAGE (same 7 groups): Ruta 'Quitar' and 'Asignar' disabled → 'Tiene una devolución abierta'; Caja 'Cobrar' disabled → 'La orden no se entregó'; Devolución 'Recibir en almacén' disabled → 'Primero acepta la devolución'; Coordinación 'Pausar bot' enabled.
TABS: 'Entrega y devoluciones' active. Card 'Intento de entrega · 15/12/2026 16:40': Mensajero 03, motivo 'Cliente no contesta', photo thumbnail (placeholder package photo), button 'Ver foto'. Below, a horizontal progress of the return with 4 steps: 'Por revisar' (current) → 'Pendiente de almacén' → 'En almacén' → 'Reasignada o entregada al comercio'. Then 'Intentos anteriores: ninguno'.
FOOTER: 'Cerrar'.
```
MOBILE: `MOBILE: full-screen page; next-step box sticky at the bottom; photo full width; return progress as a vertical list.`

### P3a — Cobrar a mensajeros · Variante A (una sola bandeja: atajo al componente de Pagos por confirmar)

```text
P3a — 'Cobrar a mensajeros' (sidebar: 5 · CAJA expanded, this entry active). Variant A.
Header: title 'Cobrar a mensajeros', subtitle 'Cobra lo que entrega cada mensajero'; date field.
Warning-tinted alert with icon: 'Hay 3 transferencias por validar de estos mensajeros' + button 'Validarlas ahora'. Draw its right side panel (offcanvas) OPEN, titled 'Pagos por confirmar': 3 rows (No. link, Mensajero, Monto RD$, chips 'Transferencia' and 'Pendiente de validar', buttons 'Confirmar' and 'No recibida'); panel footer link 'Abrir la bandeja completa'.
Main: list of couriers as rows: initials avatar, 'Mensajero 07', '12 órdenes entregadas', '1 devolución', checkbox 'Recibir devoluciones', primary button 'Cobrar todas', expand caret. Expanded courier shows a table: No. (link), Cliente, Método chip, Transferencia chip, button 'Cobrar'. Rows with 'Pendiente de validar' show 'Cobrar' disabled with text 'Valida la transferencia primero'. No confirm buttons inside this main table: they live only in the side panel. No money totals on this page.
```
MOBILE: `MOBILE: courier rows as cards; side panel becomes a full-screen sheet; 'Cobrar todas' full width.`

### P3b — Cobrar a mensajeros · Variante B (acciones en cada pantalla con una regla común)

```text
P3b — 'Cobrar a mensajeros' (5 · CAJA, active). Variant B: same page as variant A but WITHOUT side panel.
Header: title 'Cobrar a mensajeros', subtitle 'Cobra lo que entrega cada mensajero'; date field.
Info alert: 'Hay 3 transferencias por validar: confírmalas en la tabla antes de cobrar'.
Couriers as rows: initials avatar, 'Mensajero 07', '12 órdenes entregadas', '1 devolución', checkbox 'Recibir devoluciones', primary button 'Cobrar todas', expand caret. Expanded table: No. (link), Cliente, Método chip, Transferencia chip, and actions in the row: for 'Pendiente de validar' rows the buttons 'Confirmar' and 'No recibida' appear inline before 'Cobrar' (disabled until validated, reason 'Valida la transferencia primero'); other rows only 'Cobrar'. No money totals on this page.
```
MOBILE: `MOBILE: courier rows as cards; inline actions stack under each order; 'Cobrar todas' full width.`

### P3c — Pagos por confirmar (bandeja; común a A y B)

```text
P3c — 'Pagos por confirmar' (5 · CAJA, active). Tray with transfers from every place.
Header: title 'Pagos por confirmar', subtitle 'Transferencias por validar e incidencias de pago'; outline button 'Verificar con el banco'.
Tabs: 'Por confirmar 5' (active) · 'Incidencias 1' · 'Confirmadas' · 'No recibidas'.
Filters: Mensajero, Fecha de entrega, Empresa.
Table: first row is an incident: 4px amber left border, amber chip 'Posible conflicto de pago' and a single button 'Revisar'. Other rows: checkbox, No. (link), Empresa, Mensajero, Fecha de entrega, Monto RD$, chip 'Transferencia', chip 'Pendiente de validar', buttons 'Confirmar' (primary) and 'No recibida' (outline), kebab menu with 'Corregir método'.
Sticky bulk bar: '2 seleccionadas' · 'Confirmar seleccionadas'.
Chips neutral grey/blue only; amber only for the incident; no red or green chips.
```
MOBILE: `MOBILE: tabs scroll horizontally; rows as cards with the two buttons full width; incident card first.`

### P3d — Cobros registrados

```text
P3d — 'Cobros registrados' (5 · CAJA, active).
Header: title 'Cobros registrados', subtitle 'Cobros hechos a los mensajeros, por día'; date picker showing '16/12/2026 (hoy)' with helper text 'Días anteriores, hasta 31: solo administradores'; outline button 'Imprimir total recibidas'.
Info alert (blue): 'Este día ya tiene un cierre guardado. Si anulas un cobro tendrás que rehacer el cierre.' + link 'Ir al cierre del día'.
Table: Hora, Mensajero, Órdenes cobradas (count), Registrado por, Estado badge ('Vigente' with check icon or 'Anulado' with x icon), actions 'Detalle' and 'Anular cobro' (outline danger). One row is 'Anulado', greyed, with its reason in small text. One row expanded showing its orders: No. (link), Método chip, Transferencia chip. No money totals.
```
MOBILE: `MOBILE: date picker full width; rows as cards; actions in a row of two buttons.`

### P3e — Historial de cierres

```text
P3e — 'Historial de cierres' (5 · CAJA, active).
Tabs: 'Cierres' (active) · 'Dinero por mensajero' · 'Diferencias por mensajero' · 'Trazabilidad de una orden' · 'Intentos'. Tabs 2 and 4 carry a small pill 'Solo administradores'.
Filters: date range 'Desde' / 'Hasta', Estado.
Table: Fecha, Guardado por, Hora, Estado badge (Válido / Modificado / Anulado), Resultado chip with icon and sign ('Cuadra', 'Faltante −RD$ 50.00', 'Sobrante +RD$ 20.00'), Retiros (count), actions 'Detalle', 'Reimprimir', 'Rehacer', 'Anular' (the last two with a key icon meaning they ask for authorization). Anulado rows greyed with a link to the replacement.
```
MOBILE: `MOBILE: tabs scroll horizontally; each closure as a card with result chip on top and actions in a menu.`

### P3f — Cierre del día (edición de la pantalla aprobada)

Usar «editar pantalla» sobre la pantalla aprobada del Cierre de caja en el mismo proyecto Stitch (no generar de cero).

```text
P3f — EDIT the existing approved screen 'Cierre de Caja y Cuadre Diario'. Keep its layout exactly: header with date, 'Actualizar', 'Retiro de efectivo', 'Imprimir'; status notice; 3 step tabs 'Arqueo de efectivo' / 'Transferencias' / 'Retiros y mensajeros'; right sticky 'Resumen del cierre' with notes and 'Confirmar y guardar cierre'.
Only change: (1) replace the left sidebar with the staged sidebar (Hoy; 1 · ENTRADA … 9 · CONFIGURACIÓN) with group 5 · CAJA expanded and 'Cierre del día' active; (2) add the top bar search 'Buscar orden: número, teléfono o QR'; (3) recolor to the global style: Bootstrap primary #0d6efd, success #198754, system fonts, no green theme, no custom fonts; (4) in step 2, next to 'Verificar con el banco', add a text link 'Abrir Pagos por confirmar'.
```
MOBILE: `MOBILE: keep the approved mobile layout (bottom summary bar and sheet); only the sidebar becomes off-canvas and the search goes full width under the top bar.`

### P4a — Centro de Entrada (Recibir paquetes)

```text
P4a — 'Recibir paquetes' (sidebar: 1 · ENTRADA expanded, this entry active).
Header: title 'Entrada', subtitle 'Paquetes que llegan a SLS'; right outline button 'Sincronizar facturas' (sync icon).
Secondary tabs: 'Recibir paquetes' (active) · 'Por llegar 12' · 'Llegadas por API 3' · 'Órdenes de empresas'.
Left (8 cols): big scan card: QR icon, input 'Escanea el QR de la orden o de la hoja de despacho', checkbox 'También sin despachar', primary button 'Recibir paquete'. A success toast 'F-001902 recibida'. Below, list 'Recibidos en esta sesión (5)': No. (link), Empresa, Cliente, status badge PENDIENTE, hora. One error line in red text with icon: 'F-001777 no se encontró. Revisa el número o escanea de nuevo.'
Right (4 cols): card 'Por llegar por empresa': Tienda Demo A — 5 FACTURADA · 3 DESPACHADA; Tienda Demo B — 2 DESPACHADA; Tienda Demo C — 2 FACTURADA; link 'Ver todas'.
```
MOBILE: `MOBILE: scan card first and full width with a big 'Escanear' camera button; tabs as scrollable pills; 'Por llegar por empresa' below the list.`

### P4b — Centro de Ruta (Por asignar)

```text
P4b — 'Por asignar' (sidebar: 3 · RUTA expanded, this entry active).
Header: title 'Ruta', subtitle 'Asignar y seguir las entregas'; outline buttons 'Asignar con escáner' and 'Entregar por un mensajero' (pill 'Solo administradores').
Secondary tabs: 'Por asignar 18' (active) · 'En la calle 24' · 'Nacional en terminal 2'. Segmented control 'Domicilio | Nacional' (same layout for both).
Filters: Sector, Ruta (R1 to R4), 'Coordinación WhatsApp'.
Table with checkboxes: No. (link), Cliente, Sector, Ruta, Estado badge (PENDIENTE, or EN ALMACEN plus badge 'Reasignación'), bot badge ('Coordinada' / 'Sin coordinar'), Fecha.
Sticky bottom bar (also on mobile): '4 seleccionadas' · select 'Mensajero' · primary 'Asignar'.
Right card 'En la calle por mensajero': Mensajero 03 — 9 ASIGNADA; Mensajero 07 — 12; Mensajero 11 — 3; each with 'Ver' and 'Reimprimir ruta'.
```
MOBILE: `MOBILE: rows as cards with a checkbox; sticky bottom bar stays visible with 'Asignar'; 'En la calle por mensajero' moves to its tab.`

### P4c — Devoluciones · Variante A (grupo de menú propio)

```text
P4c — Variant A: own menu group. Sidebar 4 · DEVOLUCIONES expanded, 'Por revisar' active.
Header: title 'Devoluciones', subtitle 'Paquetes que el mensajero no pudo entregar'; pill 'Solo administradores'.
Tabs: 'Por revisar 4' (active) · 'Almacén 6' · 'Entregadas al comercio'.
Por revisar: 2-column grid of cards, each: No. (link), Tienda Demo A/B, Mensajero 03, motivo ('Cliente no contesta', 'Dirección incorrecta'), photo thumbnail, date and time, status badge 'ASIGNADA' + badge 'Devolución: Por revisar', buttons 'Aceptar' (primary) and 'Rechazar' (outline; asks for a motive).
Below, a preview card of the 'Almacén' tab: table No., Empresa, Estado badge (PENDIENTE ALMACEN or EN ALMACEN), 'Tiempo en almacén' with badge 'Vencida (más de 72 h)' on one row, actions 'Recibir en almacén', 'Reasignar', 'Entregar al comercio'; bulk bar 'Entregar al comercio (3)'.
```
MOBILE: `MOBILE: cards one per row with buttons full width; Almacén table as cards with actions in a menu.`

### P4d — Devoluciones · Variante B (#231: filtros en la lista y acciones en la orden)

```text
P4d — Variant B: no own group. The sidebar has NO 'DEVOLUCIONES' group (groups: Hoy, 1 · ENTRADA, 2 · COORDINACIÓN, 3 · RUTA, 4 · CAJA, 5 · EMPRESAS, 6 · MENSAJEROS, 7 · REPORTES, 8 · CONFIGURACIÓN). Page 'Todas las órdenes'.
Above the table, quick filter chips with counts: 'Devoluciones por revisar 4' (selected), 'En almacén 6', 'Entregadas al comercio 2', then the normal status chips.
Muted caption: 'Las devoluciones se gestionan desde la orden'.
Table (filtered): No. (link), Empresa, Mensajero 03, Estado 'ASIGNADA' + badge 'Devolución: Por revisar', motivo, and in the last column the row actions 'Aceptar' and 'Rechazar'.
A right side panel is open with the 'Ficha de la orden' of the selected row: header, 'Siguiente paso: revisar la devolución del mensajero' with the same 'Aceptar devolución' and 'Rechazar' buttons, and tabs.
```
MOBILE: `MOBILE: filter chips scroll horizontally; rows as cards with the two actions; the order card opens full screen.`

### P5a — Empresas · Por liquidar

```text
P5a — 'Por liquidar' (sidebar: 6 · EMPRESAS expanded, this entry active).
Header: title 'Empresas', subtitle 'Liquidar, facturar y cobrar a cada empresa'. Under it a 4-step flow strip with arrows: 'Por liquidar' (current, filled) → 'Liquidación' → 'Factura' → 'Cobro'.
Secondary tabs: 'Por liquidar 9' (active) · 'Liquidaciones' · 'Facturas y cobros' · 'Anticipos y prepagos'.
Filters: 'Hasta' date, checkbox 'No cobrar nacionales'.
Table per company: Empresa (initials avatar + name Tienda Demo A/B/C), 'Órdenes por liquidar' (count), 'Desde' (oldest date), 'Monto a liquidar' RD$, 'Anticipo disponible' RD$ (neutral chip), 'Deuda anterior' RD$, primary small button 'Nueva liquidación'.
Footer line: '9 empresas con órdenes por liquidar'.
```
MOBILE: `MOBILE: flow strip as 4 small numbered dots with the current label; each company as a card with 'Nueva liquidación' full width.`

### P5b — Empresas · Liquidación

```text
P5b — 'Liquidaciones' tab (6 · EMPRESAS). Flow strip with 'Liquidación' current.
Left (4 cols): list of liquidations: 'L-0458', Empresa, Fecha, Estado badge (Guardada / Facturada / Cobrada / Anulada); 'L-0458 · Tienda Demo A' selected.
Right (8 cols): detail card: period, 'Órdenes: 64', lines 'Cobrado a clientes', 'Cargos de envío', 'Anticipo aplicado' (−RD$, with a small link 'Registrar anticipo'), 'Deuda anterior', and a 'Resultado' box (green, red or grey as today, with text, not only color). Buttons: 'Imprimir y guardar', primary 'Facturar', outline danger 'Anular' with key icon and pill 'Solo administradores'.
```
MOBILE: `MOBILE: list first; selecting a liquidation opens its detail full screen with the buttons at the bottom.`

### P5c — Empresas · Facturas y cobros, con anticipos

```text
P5c — 'Facturas y cobros' tab (6 · EMPRESAS). Flow strip with 'Factura' and 'Cobro' current. Header button 'Nueva factura'.
Table: Factura No., NCF 'B01XXXXXXXX', Empresa, Liquidación (link L-0458), Fecha, Total RD$, Estado badge ('Por cobrar' / 'Cobrada'), actions 'Imprimir' and primary 'Pagar'. On a 'Cobrada' row: outline 'Desmarcar pago' with pill 'Solo administradores'.
Right card 'Anticipos y prepagos · Tienda Demo A': 'Saldo de anticipo' RD$, last 3 movements (fecha, concepto, monto), button 'Registrar anticipo'; disabled button 'Servicio prepagado' with reason 'Disponible en una próxima versión'.
```
MOBILE: `MOBILE: invoices as cards with 'Pagar' full width; the anticipos card moves below.`

---

## 4. Textos visibles nuevos a aprobar

Todos son **propuesta**. Ninguno cambia un valor guardado. «Sustituye» indica el texto de hoy cuando existe.

| # | Texto propuesto | Dónde | Sustituye | Prompt |
|---|---|---|---|---|
| T01 | Hoy | Primera entrada del menú y título de la página | Torre de control | P1a, P1b |
| T02 | Lo que hay que atender ahora | Subtítulo de «Hoy» | — | P1a, P1b |
| T03 | Buscar orden: número, teléfono o QR | Buscador de la barra superior | — | P1a |
| T04 | Ver todos los resultados | Pie del desplegable del buscador | — | P1a |
| T05 | No hay órdenes con «…». Prueba con el número completo o el teléfono sin guiones. | Buscador sin resultados (no está en el boceto; estado vacío) | — | — |
| T06 | 1 · Entrada · 2 · Coordinación · 3 · Ruta · 4 · Devoluciones · 5 · Caja · 6 · Empresas · 7 · Mensajeros · 8 · Reportes · 9 · Configuración | Títulos de grupo del menú | Inicio A., Inicio E., Cierre Caja, Liquidación, Facturación, Reportes, Opciones | P1a |
| T07 | Recibir paquetes · Por llegar · Llegadas por API · Sincronizar facturas · Órdenes de empresas | Entradas de 1 · Entrada | Recepción · Facturas API · Cargar Facturas · Inicio E. | P1a, P4a |
| T08 | Sin coordinar · Listas por ruta | Entradas de 2 · Coordinación | (sin cambio de texto) | P1a |
| T09 | Por asignar · Asignar con escáner · En la calle · Entregar por un mensajero · Nacional en terminal | Entradas de 3 · Ruta | Consulta · Asignación · App de mensajeros | P1a, P4b |
| T10 | Por revisar · Almacén · Entregadas al comercio | Entradas de 4 · Devoluciones (variante A) | Devoluciones por revisar · Paquetes en el almacén | P1a, P4c |
| T11 | Cobrar a mensajeros · Cobros registrados · Cierre del día | Entradas de 5 · Caja | Recibir dinero / Recibir todas · Recepciones de hoy · Cierre Caja | P1a, P3* |
| T12 | Por liquidar · Liquidaciones · Anticipos y prepagos · Facturas y cobros | Entradas de 6 · Empresas | Liquidación · Facturación › Consultar Facturas · Opciones › Empresas › Anticipo | P5* |
| T13 | Pago a mensajeros · Faltantes y diferencias · Ver la app de un mensajero | Entradas de 7 · Mensajeros | Reportes › Pago Mensajeros · App de mensajeros | P1a |
| T14 | Para recibir · Sin coordinar · Por asignar · En la calle · Por revisar · Pagos por confirmar · Incidencias de pago · Por liquidar · Abrir | Tarjetas de «Hoy» | Para atender (Torre) | P1a, P1b |
| T15 | Alertas del bot · Ver todas | Tarjeta de «Hoy» | (hoy en la Consulta) | P1a, P1b |
| T16 | Envío automático: Activo | Indicador de solo lectura | Indicador actual de la Consulta | P1a, P1c |
| T17 | Todas las órdenes | Lista general en «Hoy» (variante A) y página de filtros de P4d | Consulta | P1a, P4d |
| T18 | Consulta de órdenes · Todas las órdenes, en cualquier estado | Página dentro de 3 · Ruta (variante B) | Consulta | P1c |
| T19 | Solo ves las bandejas que tienes permitidas. | Línea bajo las tarjetas de «Hoy» | — | P1b |
| T20 | Toca el número para abrir la ficha de la orden | Ayuda sobre la tabla | — | P1c |
| T21 | Ficha de la orden · Orden F-… | Título del modal | Historial de la factura | P2a, P2b |
| T22 | Liquidación: sin liquidar | Cabecera de la Ficha | — | P2a, P2b |
| T23 | Siguiente paso: validar la transferencia · Siguiente paso: revisar la devolución del mensajero | Caja «Siguiente paso» | — | P2a, P2b, P4d |
| T24 | Entrada · Coordinación · Ruta · Pago · Caja · Devolución · Empresa | Grupos de acciones de la Ficha | — | P2a, P2b |
| T25 | Línea de tiempo · Pago y cobros · Entrega y devoluciones · Datos y conversación · Liquidación | Pestañas de la Ficha | Historial (modal) | P2a, P2b |
| T26 | Ya se recibió · Solo PENDIENTE o EN ALMACEN · Primero valida la transferencia · No hay devolución abierta · Tiene una devolución abierta · La orden no se entregó · Primero acepta la devolución | Motivos de acción deshabilitada (ejemplos; el texto real lo da el servidor) | Mensajes de error actuales | P2a, P2b |
| T27 | Confirmar transferencia · Aceptar devolución | Botones del «Siguiente paso» | Confirmar · Aceptar | P2a, P2b |
| T28 | Devolución: Por revisar | Insignia junto al estado ASIGNADA | — | P2b, P4c, P4d |
| T29 | Por revisar → Pendiente de almacén → En almacén → Reasignada o entregada al comercio | Progreso de la devolución | — | P2b |
| T30 | Cobra lo que entrega cada mensajero | Subtítulo de Cobrar a mensajeros | — | P3a, P3b |
| T31 | Hay n transferencias por validar de estos mensajeros · Validarlas ahora · Abrir la bandeja completa | Aviso y panel (variante A) | — | P3a |
| T32 | Hay n transferencias por validar: confírmalas en la tabla antes de cobrar | Aviso (variante B) | — | P3b |
| T33 | Cobrar · Cobrar todas · Recibir devoluciones · Valida la transferencia primero | Botones y motivo en Cobrar a mensajeros | Recibir · Recibir todas | P3a, P3b |
| T34 | Transferencias por validar e incidencias de pago | Subtítulo de Pagos por confirmar | — | P3c |
| T35 | Por confirmar · Incidencias · Confirmadas · No recibidas · Confirmar seleccionadas | Pestañas y acción masiva | — | P3c |
| T36 | Cobros hechos a los mensajeros, por día · Días anteriores, hasta 31: solo administradores · Imprimir total recibidas | Cobros registrados | Recepciones de hoy · Total recibidas | P3d |
| T37 | Este día ya tiene un cierre guardado. Si anulas un cobro tendrás que rehacer el cierre. · Ir al cierre del día | Aviso en Cobros registrados | — | P3d |
| T38 | Vigente · Anulado | Insignia del cobro | — | P3d |
| T39 | Abrir Pagos por confirmar | Enlace en el paso 2 del Cierre del día | — | P3f |
| T40 | Entrada · Paquetes que llegan a SLS · Escanea el QR de la orden o de la hoja de despacho · Recibir paquete · Recibidos en esta sesión · Por llegar por empresa | Centro de Entrada | Recibir (Recepción) | P4a |
| T41 | «F-… recibida» · «F-… no se encontró. Revisa el número o escanea de nuevo.» | Avisos al recibir | Mensajes actuales | P4a |
| T42 | Ruta · Asignar y seguir las entregas · Reasignación · Mensajero · Asignar · En la calle por mensajero · Reimprimir ruta | Centro de Ruta | Delivery / AGREGAR (Nacional) | P4b |
| T43 | Devoluciones · Paquetes que el mensajero no pudo entregar · Tiempo en almacén · Vencida (más de 72 h) · Entregar al comercio · Reasignar | Devoluciones (variante A) | Devolver al comercio | P4c |
| T44 | Devoluciones por revisar · En almacén · Entregadas al comercio · Las devoluciones se gestionan desde la orden | Filtros rápidos (variante B) | — | P4d |
| T45 | Empresas · Liquidar, facturar y cobrar a cada empresa · Por liquidar → Liquidación → Factura → Cobro | Cabecera y franja de flujo | — | P5* |
| T46 | Órdenes por liquidar · Desde · Monto a liquidar · Anticipo disponible · Deuda anterior · Nueva liquidación | Tabla de Por liquidar | — | P5a |
| T47 | Guardada · Facturada · Cobrada · Anulada | Insignias de la liquidación | — | P5b |
| T48 | Por cobrar · Cobrada · Pagar · Desmarcar pago | Estados y acciones de la factura de la empresa (no es el pago de la orden) | Marcar deuda pagada · Desmarcar | P5c |
| T49 | Saldo de anticipo · Registrar anticipo · Servicio prepagado · Disponible en una próxima versión | Tarjeta de anticipos | Anticipo (Opciones › Empresas) | P5b, P5c |

Textos del glosario del informe (5.3) que también aparecen: «Cobrar», «Cobrar todas», «Confirmar en terminal», «Entregar al comercio», «Devolver a la empresa», «No entregada por el mensajero», «Descartar registro API». Se aprueban con el glosario.

---

## 5. Variantes A/B y decisión pendiente que representa cada una

| Decisión (sección 7 del informe) | Variante A | Variante B | Qué comparar en los bocetos |
|---|---|---|---|
| **3** · Confirmar transferencias | **P3a**: una sola bandeja (Pagos por confirmar); Cobrar a mensajeros abre el mismo componente en un panel lateral | **P3b**: cada pantalla mantiene sus botones Confirmar / No recibida con una regla común | Si el panel lateral ahorra ir y volver sin duplicar acciones. P3c (la bandeja) existe en las dos |
| **10** · Dónde va la lista general de órdenes | **P1a**: «Hoy › Todas las órdenes» | **P1b + P1c**: fuera de «Hoy», como «Consulta de órdenes» en 3 · Ruta | Si «Hoy» queda limpio o recargado. La opción b) (8 · Reportes, solo lectura) no se dibuja: es el mismo diseño de P1c bajo otro grupo |
| **11** · Devoluciones y #231 | **P4c**: grupo de menú «Devoluciones» con bandejas propias (revierte el criterio de #231) | **P4d**: sin grupo; filtros sobre la lista de órdenes y acciones en la fila y en la Ficha | Si hace falta pantalla propia o basta el filtro. En B los grupos del menú se renumeran |
| **12** · Indicador «Envío automático» del bot | **P1a**: en «Hoy» (tarjeta de solo lectura) | **P1c**: junto a la lista general, donde quede (decisión 10) | Visibilidad para el administrador frente a no recargar «Hoy» |

Notas:
- P1a une las variantes A de las decisiones 10 y 12, y P1b + P1c une las B. Si el dueño quiere A en una y B en otra, se combina sin otro boceto: el indicador es una pastilla que se mueve.
- El menú de P1a (9 grupos con «Devoluciones») es el del issue; la decisión 11 se compara solo con P4c / P4d.
- Otras decisiones de la sección 7 **no** se dibujan como variantes: 6 (Hoy para todos) se refleja en la línea de P1b y en la tabla 1.1; 7 (Inicio E. del interno) queda como la pestaña «Órdenes de empresas» de P4a.

---

## 6. Capturas y enlaces

_Lo rellena el orquestador._ Capturas en `GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/Bocetos/panel-por-etapas/` con el nombre `Pn-D.png` / `Pn-M.png`. Solo referencias; el código de Stitch no se descarga.

| Prompt | Dispositivo | projectId | screenId | Captura | Qué se adopta | Qué se descarta |
|---|---|---|---|---|---|---|
| P1a | DESKTOP | | | | | |
| P1a | MOBILE | | | | | |
| P1b | DESKTOP | | | | | |
| P1b | MOBILE | | | | | |
| P1c | DESKTOP | | | | | |
| P1c | MOBILE | | | | | |
| P2a | DESKTOP | | | | | |
| P2a | MOBILE | | | | | |
| P2b | DESKTOP | | | | | |
| P2b | MOBILE | | | | | |
| P3a | DESKTOP | | | | | |
| P3a | MOBILE | | | | | |
| P3b | DESKTOP | | | | | |
| P3b | MOBILE | | | | | |
| P3c | DESKTOP | | | | | |
| P3c | MOBILE | | | | | |
| P3d | DESKTOP | | | | | |
| P3d | MOBILE | | | | | |
| P3e | DESKTOP | | | | | |
| P3e | MOBILE | | | | | |
| P3f | DESKTOP | | | | | |
| P3f | MOBILE | | | | | |
| P4a | DESKTOP | | | | | |
| P4a | MOBILE | | | | | |
| P4b | DESKTOP | | | | | |
| P4b | MOBILE | | | | | |
| P4c | DESKTOP | | | | | |
| P4c | MOBILE | | | | | |
| P4d | DESKTOP | | | | | |
| P4d | MOBILE | | | | | |
| P5a | DESKTOP | | | | | |
| P5a | MOBILE | | | | | |
| P5b | DESKTOP | | | | | |
| P5b | MOBILE | | | | | |
| P5c | DESKTOP | | | | | |
| P5c | MOBILE | | | | | |

Al evaluar cada boceto: los colores y la tipografía de Bootstrap del sistema mandan sobre lo que traiga Stitch; contraste ≥ 4.5:1 (usar `text-body-secondary`, no `text-muted` sobre `bg-body-tertiary`); áreas táctiles ≥ 44 px; foco visible; estado nunca solo por color; ningún «Pago: Pendiente/Pagada»; ningún monto en contadores de Caja.

---

## Preguntas abiertas

1. **Ocultar o deshabilitar por permiso.** Se propone: sin permiso se oculta; bloqueado por el estado de la orden se ve deshabilitado con motivo. ¿Lo aprueba el dueño?
2. **Pastilla «Solo administradores».** En los bocetos es una anotación. ¿Debe verse también en el sistema real (por ejemplo, para un administrador que comparte pantalla)?
3. **Montos en Cobrar a mensajeros y Cobros registrados.** El boceto no muestra montos por la regla del conteo ciego, pero el código reciente de «Recibir todas» muestra el efectivo esperado y el total de transferencias. Hay que confirmar qué regla vale hoy antes de la spec de F2-2.
4. **Monto en «Por liquidar».** Es dinero de la empresa, no el pago de la orden (sección 5.5 del informe). Confirmar que se puede mostrar.
5. **«Por cobrar / Cobrada» en las facturas de la empresa.** No es el estado de pago de la orden, pero se parece a la palabra prohibida. ¿Se aceptan o se prefiere «Pendiente de cobro / Cobrada»?
6. **Motivos de bloqueo de la Ficha** (T26). Son ejemplos; los textos definitivos salen de las reglas del servidor (`fn_Factura_Bloqueos_Asignacion`, ADR 018, ADR 021). Se cierran en la spec de F2-1.
7. **No existe `UX/Preferencias-Diseno.md`** con el estado de Stitch ni el `projectId`. Se sugiere crearlo al generar los bocetos (stitch: aceptado, según el precedente de #292 y del Cierre).

## Trazabilidad

- Buscador ui-ux-pro-max (`search.py`, sin `--persist`: el sistema de diseño es el Bootstrap 5.3.8 existente; no hay `design-system/smart-logic-solutions/MASTER.md`):
  - `"sidebar navigation grouped sections" --domain ux` → «Sticky Navigation», «Keyboard Navigation». Aplicado: menú con orden de foco igual al visual; la barra fija no tapa el contenido.
  - `"global search command" --domain ux` → «No Results» (sugerir qué probar) y «Autocomplete» (resultados mientras se escribe). Aplicado: desplegable con resultados en P1a y texto T05.
  - `"disabled button reason" --domain ux` → «Disabled States». Aplicado: acciones deshabilitadas en gris y con el motivo en texto (Ficha y Cobrar).
  - `"table mobile responsive" --domain ux` → «Table Handling» (tarjetas en el móvil). Aplicado: líneas MOBILE de cada prompt.
  - `"timeline activity history" --domain ux` → sin coincidencia; reintento `"status feedback progress" --domain ux` → «Progress Indicators», «Submit Feedback». Aplicado: progreso de la devolución (P2b) y franja de flujo de Empresas (P5*).
- Precedente de estilo: exportación de Stitch del Cierre de caja (menú oscuro, barra superior con «Modo práctica», título con controles a la derecha, aviso, pasos, rejilla 8 + 4 con resumen fijo). Se tomó solo la disposición.
- Menú actual: layout SB Admin (`sb-sidenav-dark`, títulos de grupo en mayúsculas pequeñas, grupos plegables).
- Stitch: las herramientas MCP no estaban disponibles para este agente; este documento es el **Prompt Pack Stitch** que ejecuta el orquestador.
