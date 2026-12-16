# DESIGN.md: panel interno de mensajería (Bootstrap 5 + SB Admin)

Sistema de diseño **real** del panel, sacado del código actual. Sirve para editar pantallas en Stitch sin cambiar el estilo: cada boceto debe verse como si ya fuera parte del panel. **No inventes colores, fuentes, radios ni componentes.** Si algo no está aquí, usa el componente estándar de Bootstrap 5.3 con sus clases por defecto.

## 1. Tema visual

- Panel administrativo **claro**, denso y funcional. Plantilla **SB Admin 7.0.4** sobre **Bootstrap 5.3.8** con **Font Awesome 6.5.1** (clases `fas`, `fa-solid`, `far`, `fa-brands`).
- Barra superior **oscura** fija y menú lateral **oscuro** fijo de **225 px**. El contenido va sobre fondo **blanco** con tarjetas blancas (`card border-0 shadow-sm`).
- Nada de degradados, glassmorphism, ilustraciones, tarjetas de colores saturados ni tipografías de marca. Nada de tema verde.
- Idioma de la interfaz: **español (República Dominicana)**. Moneda `RD$ 1,250.00` (o `1,250.00` en tablas), fechas `dd/mm/aaaa`, hora `10:42 a. m.`.

## 2. Color

Paleta de Bootstrap (las variables `--bs-*` de 5.1.3/5.3.8, iguales en ambas versiones):

| Rol | Token | Hex | Uso real |
|---|---|---|---|
| Primario | `--bs-primary` | `#0d6efd` | Pestaña activa (`nav-pills`), botón principal, enlaces, número de factura, botón flotante «Cómo usarme» |
| Éxito | `--bs-success` | `#198754` | Estado E. CLIENTE, «Listas por ruta» (contorno), confirmaciones |
| Aviso | `--bs-warning` | `#ffc107` (texto oscuro) | Estado ASIGNADA, botón «n devolución(es) por revisar», «Pagos por confirmar» (contorno), Modo práctica activo |
| Peligro | `--bs-danger` | `#dc3545` | Estado PENDIENTE (Sin asignar), «Devolver», botón «cliente(s) piden atención», contador de pagos > 0 |
| Info | `--bs-info` | `#0dcaf0` | Iconos del menú (Torre de control, Facturación, Cierre Caja, Opciones) |
| Secundario | `--bs-secondary` | `#6c757d` | Estado EN ALMACÉN, filtros de WhatsApp, contadores neutros |
| Oscuro | `--bs-dark` / `bg-dark` | `#212529` | Barra superior, menú lateral (`sb-sidenav-dark`), DEVUELTA AL COMERCIO |
| Pie del menú | — | `#343a40` | `sb-sidenav-footer` |
| Fondo claro | `--bs-light` | `#f8f9fa` | Pie de página, cabecera de tablas (`table-light`), selector segmentado (`bg-light rounded-pill border`) |
| Texto | `--bs-body-color` | `#212529` | Texto base |
| Texto atenuado | `text-muted` | `#6c757d` | Subtítulos y etiquetas (sobre blanco) |
| Bordes | `--bs-border-color` | `#dee2e6` | Bordes de tarjetas internas, inputs |

**Menú lateral (SB Admin dark):** enlaces `rgba(255,255,255,.5)`; icono del enlace con su color propio (`text-info`, `text-primary`, `text-danger`, `text-success`, `text-warning`); títulos de grupo `rgba(255,255,255,.25)` en mayúsculas 0.75rem negrita; hover y activo en `#fff`; activo con fondo `rgba(255,255,255,.1)`. Los submenús se pliegan con flecha `fa-angle-down` y van sangrados con una línea izquierda `border-start border-secondary`.

**Estados de la orden (insignia cuadrada de 32 px, solo icono, con tooltip):**

| Estado | Clases | Icono |
|---|---|---|
| PENDIENTE | `bg-danger-subtle text-danger border-danger` | `fa-clock` |
| ASIGNADA | `bg-warning-subtle text-dark border-warning` | `fa-clipboard-check` |
| E. CLIENTE | `bg-success-subtle text-success border-success` | `fa-people-carry` |
| RECIBIDA | `bg-primary-subtle text-primary border-primary` | `fa-file-circle-check` |
| EN ALMACÉN | `bg-secondary-subtle text-secondary-emphasis border-secondary` | `fa-warehouse` |
| DEVUELTA AL COMERCIO | `bg-dark-subtle text-dark border-dark` | `fa-store` |
| DEVUELTA (a la empresa) | `bg-danger-subtle text-danger border-danger` | `fa-reply` |
| ANULADA | `bg-light text-muted border-secondary` | `fa-ban` |

Indicadores superpuestos a la insignia: amarillo `#ffc107` con `fa-rotate-left n` (no entregada n veces), rojo `#dc3545` «!» (devolución por revisar), crema `#fff3cd` con `fa-warehouse` (pendiente de almacén).

**Tarjetas de filtro por estado** (fila de 5 sobre la tabla): `card bg-{color} bg-opacity-10 border-{color} border-opacity-25 shadow-sm`, texto 11px negrita en el color del estado, icono pequeño.

**Chips del bot de WhatsApp** (pastilla 999px, 11px, 600, borde de 1px):

| Familia | Texto | Fondo | Borde |
|---|---|---|---|
| azul | `#1d4ed8` | `#eff6ff` | `#bfdbfe` |
| teal | `#0f766e` | `#f0fdfa` | `#99f6e4` |
| gris | `#4b5563` | `#f3f4f6` | `#e5e7eb` |
| verde | `#15803d` | `#ecfdf3` | `#bbf7d0` |
| cian | `#0e7490` | `#ecfeff` | `#a5f3fc` |
| índigo | `#4338ca` | `#eef2ff` | `#c7d2fe` |
| ámbar | `#a16207` | `#fefce8` | `#fde68a` |
| rojo | `#b91c1c` | `#fef2f2` | `#fecaca` |

Reglas de color del pago (vigentes): nunca «Pago: Pendiente / Pagada». El método y la transferencia se muestran con chips neutros (gris/azul); el ámbar se reserva para «Pago por confirmar» y «Posible conflicto de pago».

## 3. Tipografía

- **Fuente del sistema**, sin fuentes web: `system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", "Liberation Sans", sans-serif`. Monoespaciada de Bootstrap (`font-monospace`) solo para fecha/hora de la barra y la versión.
- Base `1rem` (16 px), interlineado 1.5.
- Título de sección dentro de una pestaña: `h4.fw-bold.text-dark` a **1.2rem**; subtítulo `p.text-muted` pequeño (oculto en móvil).
- Pestañas (`nav-pills`), botones `btn-sm` (0.875rem), etiquetas de formulario `form-label fw-bold text-muted` pequeñas.
- Tablas: `0.82rem`; cabecera en **mayúsculas**, gris `#6c757d`, fondo `#f8f9fa`, `letter-spacing .5px`. En pantallas ≥ 1440 px la tabla de la Consulta baja a **0.65rem** (ver Preguntas: es menor de lo recomendable).
- Títulos de grupo del menú: 0.75rem, negrita, mayúsculas.

## 4. Espaciado, radios y sombras

- Escala de espaciado de Bootstrap (`p-1` 4 px … `p-3` 16 px, `g-2` 8 px). Contenedor de página `container-fluid px-2 py-3`.
- **Radios:** los de Bootstrap 5.1.3 (el bundle carga una copia de 5.1.3 encima de 5.3.8): **0.25rem** en tarjetas, botones, inputs, insignias y pestañas; 0.5rem en la insignia de estado; **pastilla (`rounded-pill`)** en botones de acción secundarios, selector segmentado, filtros y chips; 12px en menús desplegables.
- **Sombras:** `shadow-sm` en tarjetas, barra superior, botones de acceso; `shadow` en desplegables. Nunca sombras grandes ni de color, salvo el botón flotante «Cómo usarme» (`0 6px 18px rgba(13,110,253,.32)`).
- Bordes: tarjetas principales sin borde (`border-0`); tarjetas internas `#dee2e6` o `#e2e8f0`.

## 5. Layout

```
┌──────────────────────── barra superior bg-dark, 65 px, fija ─────────────────────────┐
│ Logo (225–260 px) · ☰ · interruptor «Modo práctica» · fecha | hora (monoespaciada)   │
│                                                    · píldora de usuario ▾ (derecha) │
├──────────────┬───────────────────────────────────────────────────────────────────────┤
│ Menú lateral │ container-fluid px-2 py-3                                             │
│ #212529      │ ┌ card shadow-sm border-0 ─────────────────────────────────────────┐ │
│ 225 px, fijo │ │ card-header bg-white: nav-pills (pestañas con icono) … botón     │ │
│ grupos       │ │   contorno «Cargar Facturas» a la derecha (rounded-pill)          │ │
│ plegables    │ ├───────────────────────────────────────────────────────────────────┤ │
│              │ │ Título 1.2rem + subtítulo · selector segmentado (bg-light pill)  │ │
│ pie #343a40  │ │ card shadow-sm: filtros, tarjetas de estado, botones de acceso,  │ │
│ con versión  │ │ filtros de WhatsApp, tabla DataTables (Mostrar n · Buscar · pag.)│ │
│              │ └───────────────────────────────────────────────────────────────────┘ │
│              │ pie bg-light · botón flotante azul «Cómo usarme» abajo a la derecha    │
└──────────────┴───────────────────────────────────────────────────────────────────────┘
```

- **< 992 px:** el menú lateral se oculta y se abre con ☰ encima del contenido (fondo negro al 50 %). La barra superior se mantiene.
- **< 768 px:** las pestañas se apilan; cada fila de la tabla pasa a **tarjeta blanca** (radio 10 px, borde `#eee`) con etiquetas en mayúsculas gris `#adb5bd` a 0.6rem; checkbox oculto.
- **< 576 px:** el botón «Cómo usarme» queda solo con el icono (44 × 44 px).

## 6. Componentes

- **Pestañas principales:** `nav nav-pills card-header-pills` dentro de `card-header bg-white`; cada pestaña con icono `me-2`; contador como `badge rounded-pill bg-secondary` dentro de la pestaña.
- **Selector segmentado (sub-vistas):** contenedor `bg-light p-1 rounded-pill shadow-sm border` con botones `btn-sm rounded-pill px-3`: activo `btn-primary`, resto `btn-outline-primary border-0`.
- **Botones:** principal `btn btn-primary btn-sm`; de acción secundaria `btn btn-sm btn-outline-primary rounded-pill fw-bold shadow-sm`; de acceso `btn btn-sm btn-outline-{success|warning text-dark} rounded-pill fw-bold` de 44 px de alto; de alerta a ancho completo `btn btn-warning btn-sm fw-bold w-100` o `btn btn-danger btn-sm w-100 fw-bold`. Iconos de fila: cuadrados de 32 px `btn-outline-danger` / `btn-outline-primary`.
- **Filtros (WhatsApp):** título «Coordinación WhatsApp:» 0.75rem negrita gris, botones `btn-sm rounded-pill` `btn-secondary` (activo) / `btn-outline-secondary` con contador `badge bg-secondary`; contador 0 con borde discontinuo.
- **Formularios:** `form-label fw-bold text-muted` pequeño; `input-group input-group-sm` con icono azul en `input-group-text bg-white`; `form-control-sm`.
- **Tablas:** DataTables 1.x con estilo por defecto: arriba «Mostrar [25] registros» a la izquierda y «Buscar:» (input redondeado 10 px) a la derecha; abajo «Mostrando registros del 1 al n de un total de N registros» y paginación «Anterior 1 2 3 Siguiente». Tabla `table table-hover align-middle`, cabecera `table-light`. El número de orden es un `btn btn-link p-0 fw-bold text-primary` con icono `fa-file-invoice` que abre el historial de la orden.
- **Avisos:** `alert alert-{warning|danger|info} d-flex gap-2` con icono y botón pequeño `rounded-pill` a la derecha.
- **Modales:** modal Bootstrap estándar (`modal-dialog`, `modal-xl` para fichas), cabecera con título y `btn-close`, pie con botones `btn-sm`. Confirmaciones con SweetAlert.
- **Indicador de solo lectura:** enlace de texto pequeño en negrita con icono (p. ej. «Envío automático: activo» en verde `#15803d`).
- **Botón flotante:** «Cómo usarme», azul `#0d6efd`, pastilla, abajo a la derecha.

## 7. Accesibilidad (reglas ya vigentes en el panel)

- Objetivos táctiles de **44 × 44 px** en botones de acceso, filtros, número de orden y botones de móvil.
- Foco visible: `outline 3px solid #1d4ed8` (o `#0d6efd`) con `outline-offset 2px`.
- El estado nunca solo por color: icono + texto o tooltip/`aria-label`.
- Texto gris sobre blanco con contraste ≥ 4.5:1 (`#4b5563`, `#6c757d`).

## 8. Qué NO hacer en los bocetos

- No cambiar el menú lateral por otro (ni más ancho, ni con tarjetas, ni con secciones nuevas que no pida el prompt).
- No usar tarjetas KPI grandes de colores, gráficos decorativos ni rejillas tipo bento.
- No usar fuentes de Google, tema verde de Stitch, radios grandes (> 0.5rem salvo pastillas) ni sombras fuertes.
- No mostrar montos en contadores de caja ni «Pago: Pendiente/Pagada».
