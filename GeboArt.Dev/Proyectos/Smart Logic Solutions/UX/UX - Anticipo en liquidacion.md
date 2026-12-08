---
tipo: ux
proyecto: Smart Logic Solutions
feature: anticipo-en-liquidacion
estado: listo-para-arquitecto
fecha: 2026-12-05
tags: [smart-logic-solutions, ux]
---

# UX - Anticipo en liquidación

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Anticipo en liquidacion|Spec - Anticipo en liquidacion]] (APROBADA 05/12/2026)

Modelos del cliente usados como referencia visual obligatoria: `Liquidacion 683 Valery Fashion con anticipo.pdf` (verde) y `Ejemplo liquidacion empresa debe pagar.pdf` (rojo).

> Los textos marcados **[PROPUESTA UX · validar con el dueño]** no están en la spec ni en los modelos. Están en la sección 13 para revisarlos en un solo lugar.

---

## 1. Historias cubiertas

| HU | Prioridad | Dónde se diseña |
|---|---|---|
| HU-1 Registrar recarga | Must | §4.3, §4.3.2 |
| HU-2 Anular recarga | Must | §4.3.3 |
| HU-3 Historial de anticipo | Must | §4.3.1 |
| HU-4 Ver liquidación con anticipo antes de guardar | Must | §4.2 |
| HU-5 Guardar y actualizar saldo (incluye bloqueos) | Must | §4.2.3 |
| HU-6 Arrastre de deuda anterior | Must | §5.1 (fila 5b), §4.2 |
| HU-7 Marcar roja como pagada | Must | §4.4 |
| HU-8 Anular devolviendo anticipo y deuda | Must | §4.4.2 |
| HU-9 Filas del resumen en el PDF | Must | §5.1 |
| HU-10 Cuadro de resultado | Must | §5.2 |
| HU-11 Nota del anticipo | Must | §5.3 |
| HU-12 Barra TOTAL GENERAL y nota final | Must | §5.4 |
| HU-13 Pantalla web igual al PDF | Must | §4.2 |
| HU-14 Reimpresión con el formato antiguo | Must | §5.5 |
| HU-15 Cierre de anticipo | Should | §4.3.4 |
| HU-16 Anticipo y deuda en la lista | Could | §4.4.1 |
| HU-17 Notas de versión | Must | no es UX (lo hace dev) |

## 2. Stack visual: recomendación y justificación

- **Proyecto existente con su propio sistema visual. Se respeta sin añadir librerías.** Pantallas: Bootstrap 5 + jQuery + DataTables + SweetAlert (`swal` v1, ya usado en Anular) + Font Awesome. PDF: HTML con CSS propio (`.liq-doc`, tokens `--liq-*`) impreso desde un iframe con SVG en línea.
- **Iconos:** en pantalla, Font Awesome, que ya está cargado (`fa-piggy-bank`, `fa-arrow-right`, `fa-arrow-left`, `fa-check`, `fa-clock-rotate-left`, `fa-hand-holding-dollar`, `fa-file-invoice-dollar`). En el PDF, SVG en línea con el mismo estilo de los íconos actuales. Font Awesome no carga en el iframe de impresión.
- **Gráficos:** ninguno. Es un documento contable de cuadre con filas y montos. Un gráfico no aporta y rompería la paridad entre pantalla y PDF.
- **Paridad pantalla y PDF (HU-13):** la recomendación de UX es que la pantalla use el **mismo marcado y las mismas clases** del bloque "Resumen + cuadro + nota" del PDF, llenados por una sola función. Así se garantiza el 100 % de coincidencia. Cómo implementarlo lo decide el arquitecto.

## 3. Flujos de usuario

### 3.1 Liquidar (HU-4, HU-5, HU-6, HU-13)
1. "Gestión de Liquidaciones" → **Nueva Liquidación**.
2. Elige empresa. Aparece la franja informativa (§4.2.1) con el anticipo disponible, la deuda pendiente y la última liquidación vigente.
3. Elige la fecha de corte y, si aplica, "No cobrar envío de".
4. **Generar**.
   - Error: si la fecha de corte es anterior a la última vigente, aparece el aviso B1 (§4.2.3) y no se genera nada.
   - Vacío: sin entregas para liquidar, se mantiene el estado vacío actual.
5. Revisa el resumen con las filas nuevas, el cuadro de resultado y la nota.
6. **Imprimir y Guardar**.
   - Error: si el saldo o la deuda cambiaron, aparece el aviso B2. No se guarda nada y el usuario puede volver a generar.
   - Error: si los montos cambiaron, se mantiene el aviso actual.
7. Al terminar bien, aparece un aviso de éxito y se imprime. El saldo de la empresa pasa a ser el anticipo restante.

### 3.2 Recarga de anticipo (HU-1, solo administrador)
1. Empresas → botón **Anticipo** en la fila → se abre el modal "Anticipo de la empresa".
2. **Registrar recarga** → formulario.
3. Validación en línea. El error se muestra junto al campo y en un resumen con foco.
4. Confirmar.
5. Aviso de éxito. El saldo y el historial se actualizan sin cerrar el modal.

### 3.3 Anular recarga (HU-2, solo administrador)
Historial → **Anular** en la fila de la recarga → confirmación con el saldo antes y después.
- Camino de error: si el saldo actual es menor que la recarga, el botón está deshabilitado y lo explica su tooltip. Si aun así llega al servidor, se muestra el mensaje B6.

### 3.4 Cierre de anticipo (HU-15, solo administrador)
Modal de anticipo → **Cerrar anticipo** → modal con el desglose (saldo, deuda pendiente que se cobra, devolución), nota opcional y casilla de confirmación → **Cerrar anticipo**.
- Camino de error: el servidor rechaza porque el saldo cambió. Se recarga el desglose.

### 3.5 Marcar liquidación roja como pagada (HU-7, solo administrador)
Gestión de Liquidaciones → fila con "Deuda pendiente" → botón **Marcar pagada** → confirmación.
- Camino de error: la deuda ya se cobró en otra liquidación (mensaje B8).

### 3.6 Anular liquidación (HU-8)
Fila → **Anular**. El botón solo está activo en la última vigente PENDIENTE de cada empresa. La confirmación detalla qué se devuelve.
- Camino de error: mensaje B7.

## 4. Pantallas y componentes

Breakpoints de Bootstrap 5: xs < 576, sm ≥ 576, md ≥ 768, lg ≥ 992. Es una aplicación interna de escritorio que se adapta a móvil. No se cambia el App Shell existente (menú lateral y encabezado).

### 4.1 Componentes reutilizables nuevos
| Componente | Uso | Notas |
|---|---|---|
| `Fila de resumen` (`.liq-linea` y variantes) | PDF y pantalla | Mismo marcado que hoy, con variantes nuevas `deuda`, `neto-anticipo`, `anticipo` y `anticipo-restante` |
| `Cuadro de resultado` (verde, rojo o gris) | PDF, pantalla | Una sola estructura con 3 variantes de color (§5.2) |
| `Nota de anticipo` (lila) | PDF, pantalla | §5.3 |
| `Tarjeta de saldo de anticipo` | Modal de la empresa | Fondo lila suave, monto grande |
| `Chip de estado de deuda` | Lista de liquidaciones e historial | Deuda pendiente, cobrada en N.º X, pagada por transferencia, pendiente parcial |
| `Chip de tipo de movimiento` | Historial | Recarga, recarga anulada, aplicado, aplicación anulada, cierre: deuda pagada, cierre: devolución |

### 4.2 Registrar liquidación (`_Registrar_Entrega_Liquidacion.cshtml`)

#### 4.2.1 Franja informativa al elegir empresa (nueva, antes de Generar)
`alert` con `bg-light` y borde izquierdo de 4 px `#7c3aed`, en una línea en lg o apilada en xs:
- `fa-piggy-bank` **Anticipo disponible:** RD$ 3,000.00
- `fa-triangle-exclamation` (rojo) **Deuda pendiente:** RD$ 400.00 (N.º 684). Solo aparece si es mayor que 0.
- `fa-calendar-check` **Última liquidación vigente:** N.º 700 · corte 06/12/2026. Si no hay ninguna, muestra "Ninguna".

Evita el bloqueo B1 antes de que ocurra. El selector de fecha **no** se limita con `minDate`, para que el mensaje B1 explique el motivo. Mientras carga muestra "Consultando anticipo…" con `aria-busy="true"`. Si falla, muestra "No se pudo consultar el anticipo de la empresa." y un enlace **Reintentar**, y el botón Generar sigue disponible porque el servidor calcula igual.

#### 4.2.2 Pestaña "Resumida" (cambia)
Orden vertical:
1. **Barra de acciones** (sin cambios): Generado por, fecha y hora, "Imprimir Resumen" y "Imprimir y Guardar".
2. **Contadores**: 3 tarjetas `col-12 col-sm-4` (Paquetes, Entregas a domicilio, Envíos nacionales), como las tarjetas del PDF. **Se retiran** las 7 tarjetas actuales (Total, Total Pagadas, Recolectado, Costo domicilio, Costo nacional y Neto a Entregar), porque sus valores pasan al resumen y no conviene tener dos fuentes del mismo número.
3. **"RESUMEN DE LA LIQUIDACIÓN"**: título de sección igual al del PDF y las filas de §5.1, en una tarjeta `rounded-4 border` (14 px).
4. **Cuadro de resultado** (§5.2), pegado al final de la tarjeta del resumen.
5. **Nota de anticipo** (§5.3), a 10 px por debajo.
6. Tabla reducida existente (sin cambios).

La pestaña "Detallada" no cambia.

Responsive del resumen:
- lg/md: fila horizontal igual al PDF (signo, ícono, concepto, contador y monto en 140 px).
- xs: el contador se oculta (`d-none d-sm-inline-block`) y el número pasa al final del subtexto ("… · 4"). El monto queda a la derecha con `min-width: 110px`. Si el concepto ocupa más de 2 líneas, el monto baja a su propia línea, alineado a la derecha.
- Cuadro de resultado en xs: ícono y título arriba, subtexto, píldora (rojo) y monto en una línea propia alineada a la izquierda, con 22 px.

#### 4.2.3 Mensajes de bloqueo (SweetAlert `swal`, mismo estilo que Anular)
| Código | Disparador | Tipo | Título | Texto | Botones |
|---|---|---|---|---|---|
| B1 | Generar con fecha anterior a la última vigente | warning | **Fecha de corte no permitida** | "La última liquidación vigente de {Empresa} es la N.º {N} con fecha de corte {dd/mm/aaaa}. Elija una fecha de corte igual o posterior." **[PROPUESTA UX]** | "Entendido" (devuelve el foco a la fecha) |
| B2 | Guardar con saldo o deuda distintos de los mostrados | warning | **La liquidación cambió** | "El anticipo disponible o la deuda anterior de {Empresa} cambiaron después de generar esta liquidación (por ejemplo, por una recarga u otra liquidación). No se guardó nada. Vuelva a generarla para ver los valores actualizados." **[PROPUESTA UX]** | "Volver a generar" (repite Generar con los mismos filtros) y "Cancelar" |
| B3 | Montos de facturas cambiados (hoy) | — | sin cambios | "Los montos han cambiado en el sistema..." (texto actual) | — |

Durante Generar, el botón muestra el spinner y "Generando…", queda deshabilitado y el área del resumen lleva `aria-busy="true"` con 9 filas esqueleto (`placeholder-glow`). Durante Guardar, los botones "Imprimir y Guardar" e "Imprimir Resumen" quedan deshabilitados y el primero dice "Guardando…", para evitar guardar dos veces. El éxito usa el `Global.notificar_succes` existente: "Liquidación N.º {N} guardada. Saldo de anticipo de {Empresa}: RD$ {restante}." **[PROPUESTA UX]**

### 4.3 Ficha de la empresa: modal "Anticipo de la empresa" (nuevo)
Entrada: nueva columna **Anticipo** en la tabla de Empresas, antes de Estado. Muestra el saldo `RD$ 1,100.00` (alineado a la derecha, `fw-bold`, color `#5b21b6`) y un botón `fa-piggy-bank` (44×44, `title` y `aria-label` "Ver anticipo de {Empresa}") que abre el modal. Si el saldo es 0, el monto va en gris `#6b7280`.

Modal `modal-lg modal-dialog-scrollable`, con radio de 25 px como `FM_Empresas`. En xs ocupa la pantalla completa (`modal-fullscreen-sm-down`).

```
┌ Anticipo de la empresa · Valery Fashion Dreams ─────────────── [X] ┐
│ ┌ Saldo de anticipo ─────────┐ ┌ Deuda pendiente con SLS ──────────┐ │
│ │ (alcancía) RD$ 1,100.00    │ │ (alerta) RD$ 400.00               │ │
│ │ Se aplica solo en la       │ │ N.º 684 · corte 06/12/2026        │ │
│ │ próxima liquidación        │ │ (o "Sin deuda pendiente" en verde)│ │
│ └────────────────────────────┘ └───────────────────────────────────┘ │
│ [+ Registrar recarga]   [Cerrar anticipo]          (solo administrador) │
│ HISTORIAL DE MOVIMIENTOS ─────────────────────────────────────────── │
│ Fecha | Movimiento | Detalle | Monto | Usuario | (Anular)            │
└──────────────────────────────────────────────────────────────────── ┘
```
- La tarjeta de saldo tiene fondo `#f5f3ff`, borde `#ddd6fe`, ícono en caja blanca `#7c3aed` y monto en 24 px/800 `#5b21b6`.
- La tarjeta de deuda tiene fondo `#fef2f2`, borde `#fecaca` y monto `#b91c1c`. Sin deuda, usa fondo `#ecfdf3`, ícono `fa-check` y el texto "Sin deuda pendiente" en `#15803d`.
- Los botones siguen el estilo `rounded-pill fw-bold` del sistema: "Registrar recarga" es `btn-outline-success` y "Cerrar anticipo" es `btn-outline-danger`. Un usuario sin permiso de administrador **no los ve** (no se renderizan); el servidor rechaza de todos modos.

#### 4.3.1 Historial (HU-3)
DataTable con el idioma existente, ordenada del movimiento más reciente al más antiguo y 10 filas por página. En xs usa el patrón `data-label` que ya tienen las tablas del sistema.

| Columna | Contenido |
|---|---|
| Fecha | Fecha del movimiento (en una recarga, la **fecha de depósito**). Debajo, en gris, "Registrado {dd/mm/aaaa hh:mm}" |
| Movimiento | Chip de tipo (tabla siguiente) |
| Detalle | Recarga: "Comprobante {X}" y la nota. Aplicación: "Liquidación N.º 683". Cierre: la nota. Anulada: "Anulada por {usuario} el {dd/mm/aaaa hh:mm}" |
| Monto | Con signo y color: `+ RD$ 2,500.00` o `− RD$ 1,900.00` |
| Usuario | Quien registró el movimiento |
| Acción | "Anular" solo en recargas vigentes (solo administrador) |

| Tipo | Chip (texto / fondo / color) | Monto |
|---|---|---|
| Recarga | "Recarga" / `#ecfdf3` / `#15803d` | `+` `#15803d` |
| Recarga anulada | "Recarga anulada" / `#f3f4f6` / `#4b5563` | Tachado `#6b7280`. No suma (el texto lo dice, no solo el color) |
| Aplicado en liquidación | "Aplicado" / `#f5f3ff` / `#6d28d9` | `−` `#6d28d9` |
| Aplicación anulada (se anuló la liquidación) | "Aplicación anulada" / `#f3f4f6` / `#4b5563` | Tachado `#6b7280` |
| Cierre: deuda pagada | "Cierre · deuda pagada" / `#fef2f2` / `#b91c1c` | `−` `#b91c1c`. Detalle: "Deuda de la liquidación N.º 684" |
| Cierre: devolución | "Cierre · devolución a la empresa" / `#eff6ff` / `#1d4ed8` | `−` `#1d4ed8` |

Pie de la tabla (cuadre visible): "Saldo = recargas vigentes RD$ X − aplicado RD$ Y − cierre RD$ Z = **RD$ S**". **[PROPUESTA UX]**

#### 4.3.2 Formulario de recarga (HU-1)
Modal pequeño apilado (`modal-dialog-centered`), con el título "Registrar recarga de anticipo · {Empresa}".

| Campo | Control | Reglas | Mensaje de error en línea |
|---|---|---|---|
| Fecha de depósito * | datepicker `dd/mm/aaaa` del sistema, con la fecha de hoy | Obligatoria | "Elija la fecha del depósito." |
| Monto (RD$) * | `input` `inputmode="decimal"`, `text-end fw-bold`, clase `solo-decimales` | > 0, como máximo 2 decimales, numérico | Vacío: "Escriba el monto de la recarga." · No numérico: "El monto debe ser un número, por ejemplo 2500.00." · 0 o negativo: "El monto debe ser mayor que 0.00." · Más de 2 decimales: "El monto admite como máximo 2 decimales." **[PROPUESTA UX]** |
| N.º de comprobante | texto, opcional | — | — |
| Nota | `textarea` de 2 filas, opcional | — | — |

- Vista previa en vivo bajo el monto (`aria-live="polite"`): "Saldo actual RD$ 500.00 → nuevo saldo **RD$ 3,000.00**".
- Si se envía con errores, aparece un resumen `role="alert"` arriba con foco y enlaces a cada campo, y además el `is-invalid` y el `invalid-feedback` de Bootstrap en cada campo.
- Al confirmar, el botón "Registrar recarga" muestra spinner y queda deshabilitado.
- Éxito: "Recarga registrada. Saldo de anticipo de {Empresa}: RD$ 3,000.00." **[PROPUESTA UX]**
- Error del servidor: el modal queda abierto con los datos intactos y el mensaje del servidor.

#### 4.3.3 Anular recarga (HU-2)
`swal` warning, título **"¿Anular esta recarga?"**, texto: "Recarga de RD$ {monto} del {fecha depósito}. El saldo de anticipo pasará de RD$ {saldo} a RD$ {saldo − monto}. La recarga quedará en el historial como anulada." Botones "Sí, anular" (`#dc3545`) y "Cancelar". **[PROPUESTA UX]**

Si el saldo es menor que el monto, el botón aparece deshabilitado y su `title` dice: "No se puede anular: parte de esta recarga ya se aplicó en liquidaciones (saldo actual RD$ {saldo})." Si el servidor rechaza, se muestra el mensaje B6 (§13).

#### 4.3.4 Cierre de anticipo (HU-15)
Modal de confirmación con desglose (no `swal`, porque necesita la nota y la casilla):

```
Cerrar anticipo · Valery Fashion Dreams
  Saldo de anticipo actual                     RD$ 2,000.00
− Deuda pendiente con SLS (N.º 684)            RD$   400.00
= Devolución a la empresa                      RD$ 1,600.00
  Saldo después del cierre                     RD$     0.00
Nota (opcional) [ Fin de contrato            ]
[ ] Confirmo que se devolverán RD$ 1,600.00 a Valery Fashion Dreams y que el saldo quedará en RD$ 0.00.
                                   [Cancelar]  [Cerrar anticipo] (rojo, deshabilitado hasta marcar)
```
- Aviso fijo: "Esta acción no se puede deshacer." **[PROPUESTA UX]** La spec no define cómo revertir un cierre.
- Sin deuda, la fila "− Deuda pendiente" no aparece.
- Si el saldo es menor que la deuda, se usa la variante del punto 9.5 (§13), con el texto propuesto y sin fila de devolución.
- "Cerrar anticipo" está deshabilitado en el modal principal cuando el saldo es 0, con el `title` "No hay saldo de anticipo para cerrar.".
- Éxito: "Anticipo cerrado. Se registró una devolución de RD$ 1,600.00 a la empresa." **[PROPUESTA UX]**

### 4.4 Gestión de Liquidaciones (`Entrega_Liquidacion.cshtml`)

#### 4.4.1 Columna "Neto Cliente" y estado de la deuda (HU-7 Must y HU-16 Could)
- Neto negativo: "− RD$ 1,400.00" en `#b91c1c`, con un chip debajo:
  - **Deuda pendiente**: fondo `#fef2f2`, texto `#b91c1c`, ícono `fa-clock`.
  - **Cobrada en N.º 700**: fondo `#f3f4f6`, texto `#4b5563`, ícono `fa-link`.
  - **Pagada por transferencia**: fondo `#ecfdf3`, texto `#15803d`, ícono `fa-check`. Su `title` dice "Marcada por {usuario} el {dd/mm/aaaa hh:mm}".
  - **Pendiente parcial · RD$ 100.00**: solo si el dueño aprueba la opción A del punto 9.5. Mismo estilo que pendiente.
- HU-16 (Could): columnas "Anticipo apl." y "Deuda ant." con 2 decimales, en `#6d28d9` y `#b91c1c`. Muestran 0.00 en las anuladas.

#### 4.4.2 Acciones
- **Marcar pagada** (HU-7): botón `fa-hand-holding-dollar` `btn-outline-danger` en la columna Acciones, junto al actual. Solo aparece para administradores en filas con "Deuda pendiente". Lleva `title` y `aria-label` "Marcar deuda de la N.º {N} como pagada por transferencia".
  - Confirmación `swal` warning: **"¿Marcar como pagada?"**, con el texto "La deuda de RD$ {monto} de la liquidación N.º {N} ({Empresa}) quedará pagada por transferencia y no se cobrará en el próximo corte. Confirme solo si ya recibió el comprobante." Botones "Sí, marcar pagada" y "Cancelar". **[PROPUESTA UX]**
  - Éxito: "Deuda de la liquidación N.º {N} marcada como pagada." Rechazo: B8.
- **Anular** (HU-8): el botón rojo solo está activo en la **última liquidación vigente PENDIENTE** de cada empresa. En las demás filas PENDIENTE aparece deshabilitado con el `title` "Solo se puede anular la última liquidación vigente de {Empresa} (N.º {M})". **[PROPUESTA UX]**
  - Confirmación ampliada (se añaden solo las partes que apliquen): "¿Está seguro de que desea anular la liquidación N.º {N}? Esta acción liberará las entregas asociadas. **Se devolverán RD$ {aplicado} al anticipo de la empresa.** **La deuda de la N.º {684} (RD$ {400.00}) volverá a quedar pendiente.**" **[PROPUESTA UX]**
  - Rechazo del servidor: B7.
- Los botones nuevos usan un área de toque de 44×44 px. Los existentes de 32 px quedan como deuda técnica de accesibilidad y no se tocan en esta feature.

## 5. PDF (`_Imprimir_Liquidacion.cshtml`): especificación exacta

Se mantienen el encabezado, las tarjetas, las filas 1 a 5, las tablas de detalle y las firmas. Se mantiene la tipografía del documento: base de 12 px, fuentes 'Segoe UI', 'Inter', Roboto y Arial. Todos los tamaños de abajo son relativos a esa base de 12 px.

**Tokens nuevos** (amplían los `--liq-*` existentes y salen del modelo del cliente):

| Token | Hex | Uso |
|---|---|---|
| `--liq-lila` | `#7c3aed` | Ícono alcancía y monto de "Anticipo aplicado" |
| `--liq-lila-suave` | `#f5f3ff` | Fondo del bloque de anticipo y de la nota |
| `--liq-lila-borde` | `#ddd6fe` | Borde de la nota lila |
| `--liq-lila-titulo` | `#6b5ca5` | Título "Anticipo restante" |
| `--liq-lila-monto` | `#5b5480` | Monto de "Anticipo restante" |
| `--liq-texto-tinte` | `#4b5563` | Subtexto sobre fondos con tinte (neto y lila). Arreglo de contraste, ver §8 |
| `--liq-res-verde` | `#15803d` | Fondo del cuadro verde (= `--liq-verde`) |
| `--liq-res-rojo` | `#b91c1c` | Fondo del cuadro rojo (= `--liq-rojo`) |
| `--liq-res-rojo-osc` | `#991b1b` | Píldora "Transferir a" |
| `--liq-res-gris` | `#4b5563` | Fondo del cuadro gris |

Los verdes y rojos del modelo se ven un poco más claros (aprox. `#1e8a4a` y `#c62f2f`). Se usan los tokens existentes `#15803d` y `#b91c1c` porque con texto blanco pequeño dan ≥ 5:1, mientras que los tonos del modelo quedan por debajo de 4.5:1 en el subtexto. El cambio no se percibe a simple vista.

### 5.1 Resumen de la liquidación: orden y estilo de las filas

Estructura de cada fila (`.liq-linea`): padding 9 px 14 px; signo de 20 px (16 px/800); ícono de 30×30 px con radio 8; concepto (título 13 px/700 `#1f2937`, subtexto 10.5 px); contador (píldora); monto de 140 px alineado a la derecha (14 px/800). Separador de 1 px `#e5e7eb`.

| # | Signo (color) | Ícono (color/fondo) | Título | Subtexto | Contador | Fondo | Monto (color) |
|---|---|---|---|---|---|---|---|
| 1 | — | factura `#6b7280`/`#f3f4f6` | Total de las facturas | Valor de todos los paquetes incluidos | sí | `#ffffff` | `#1f2937` |
| 2 | − `#b91c1c` | factura check `#1d4ed8`/`#eff6ff` | Facturas ya pagadas | Cobradas directamente por la empresa | sí | `#ffffff` | `#b91c1c` |
| 3 | = `#15803d` | billetera `#15803d`/`#ecfdf3` | Total recolectado por SLS | Cobrado a los clientes en la entrega | sí | `#ecfdf3` | `#15803d` |
| 4 | − `#b91c1c` | moto `#1a606c`/`#e8f3f4` | Entregas a domicilio SLS | "{n} entregas × RD$ {tarifa}" | sí | `#ffffff` | `#b91c1c` |
| 5 | − `#b91c1c` | camión `#a16207`/`#fefce8` | Envíos nacionales SLS | Según tarifa de cada destino | sí | `#ffffff` | `#b91c1c` |
| **5b** NUEVA, solo si deuda > 0 | − `#b91c1c` | recibo con reloj (historial) `#b91c1c`/`#fef2f2` | **Deuda anterior** | 1 origen: "De la liquidación N.º 684". 2: "De las liquidaciones N.º 684 y 690". 3 o más: "De las liquidaciones N.º 684, 690 y 702", ordenadas de menor a mayor. **[PROPUESTA UX]** | no (espacio vacío; el monto sigue alineado por su ancho fijo) | `#ffffff` | `#b91c1c` |
| **6** NUEVA | = `#15803d` | recibo `#1a606c`/`#ffffff` | Neto antes de anticipo | Sin deuda: "Recolectado menos los cargos de servicio" (cliente). Con deuda: "Recolectado menos la deuda anterior y los cargos de servicio" **[PROPUESTA UX]** | no | `#e8f3f4` | `#1a606c`. Negativo: "− RD$ 1,900.00" (signo U+2212, espacio, mismo color) |
| **7** NUEVA | + `#15803d` | alcancía `#7c3aed`/`#ede9fe` | Anticipo aplicado | Sin deuda: "Disponible RD$ {D} · cubre cargos de servicio". Con deuda: "Disponible RD$ {D} · cubre cargos de servicio y deuda anterior" | no | `#f5f3ff` | `#7c3aed` |
| **8** NUEVA | (vacío) | (sin ícono; sangría hasta la columna del concepto) | Anticipo restante (12.5 px/600 `#6b5ca5`, sin negrita) | Saldo para próximos cortes · solo informa, no entra en la suma | no | `#f5f3ff`, sin separador con la fila 7 (un solo bloque) | `#5b5480`, 13 px/700 |

- El subtexto de todas las filas usa `#6b7280` sobre blanco o verde suave, y `#4b5563` sobre `#e8f3f4` y `#f5f3ff` (arreglo de contraste).
- "No cobrar envíos" no cambia: la fila 4 o 5 sigue en gris con "No se descuenta".
- La fila 5b es la única fila nueva sin modelo y copia la anatomía exacta de las filas 4 y 5 (resta en rojo, fondo blanco). El ícono de historial la distingue de los cargos de este corte.

### 5.2 Cuadro de resultado (reemplaza a "NETO A ENTREGAR A LA EMPRESA")
Va al ancho completo, como último hijo de `.liq-cuadre` (hereda sus esquinas inferiores de 14 px), justo debajo de la franja lila.

Diseño común: flex con `align-items:center`, gap 14 px y padding 16 px 18px.
- Caja de ícono blanca de 46×46, radio 10, con un SVG de 24 px y trazo de 2.4 en el color del cuadro.
- Título: 13.5 px/800, mayúsculas, `#ffffff`, letter-spacing .3 px, 2 líneas como máximo con corte natural.
- Subtexto: 10.5 px/400, `#ffffff` sólido (**sin opacidad**).
- Monto: 24 px/800, `#ffffff`, sin salto de línea, alineado a la derecha.
- `page-break-inside: avoid`.

| Variante | Condición | Fondo | Ícono | Título | Subtexto | Extra | Monto |
|---|---|---|---|---|---|---|---|
| Verde | RESULTADO > 0 | `#15803d` | flecha → | "SMART LOGISTIC SOLUTIONS DEBE TRANSFERIR A {EMPRESA EN MAYÚSCULAS}" | "Monto que SLS le entrega a la empresa por lo recolectado en este corte" | — | "RD$ 7,200.00" |
| Rojo | RESULTADO < 0 | `#b91c1c` | flecha ← | "{EMPRESA} DEBE TRANSFERIR A SMART LOGISTIC SOLUTIONS" | "El cobro del servicio fue mayor que lo recolectado en este corte" | Píldora bajo el subtexto: fondo `#991b1b`, texto `#ffffff` 10 px/600, radio 999, padding 3 px 10px: "Transferir a: {razón social} · RNC {133-64566-1} · Enviar comprobante al {849-571-0999}" (valores de Web.config) | "RD$ 1,400.00" sin signo |
| **Gris** (sin modelo) | RESULTADO = 0.00 | `#4b5563` | check ✓ (trazo `#4b5563`) | "CUENTA SALDADA" | "Nadie debe nada en este corte" | — | "RD$ 0.00" |

Definición del cuadro gris: misma estructura y tamaños que el verde y el rojo, con un gris pizarra oscuro neutro (no "deshabilitado") para que se lea como un resultado firme. El check repite el significado sin depender del color. En la pantalla web, el cuadro lleva `role="status"`. Las flechas y el check son decorativos (`aria-hidden`), porque el título ya dice quién transfiere.

### 5.3 Nota del anticipo (lila), todas las variantes
Recuadro aparte, `margin-top:10px`, fondo `#f5f3ff`, borde 1 px `#ddd6fe`, radio 12 px y padding 10 px 14px. Ícono alcancía de 18 px en `#7c3aed` a la izquierda (gap 10). Texto 11 px/400 `#374151`, interlineado 1.5. Donde se indica, el monto restante va en **negrita `#1f2937`**. Todos los montos llevan el formato "RD$ 1,900.00". "Su anticipo se agotó." se añade cuando el restante es 0.00 y el disponible era > 0.

Variables: D = disponible, C = cargos, Dd = deuda anterior, A = aplicado, R = restante.

| # | Condición | Texto | Origen |
|---|---|---|---|
| N1 | D > 0, Dd = 0, C > 0, A = C, R > 0 | "Los cargos de servicio (RD$ {C}) se cubrieron completos con su anticipo. Le queda **RD$ {R}** disponible." | cliente |
| N2 | igual que N1 pero R = 0 | "Los cargos de servicio (RD$ {C}) se cubrieron completos con su anticipo. Le queda **RD$ 0.00** disponible. Su anticipo se agotó." | spec |
| N3 | D > 0, Dd = 0, A < C | "Su anticipo cubrió RD$ {A} de RD$ {C} en cargos de servicio. Su anticipo se agotó." | cliente |
| N4 | D = 0, Dd = 0, C > 0 | "No tiene anticipo disponible. Los cargos de servicio se descontaron de lo recolectado." | cliente |
| N5 | D > 0, C = 0, Dd = 0 | "No hubo cargos de servicio en este corte. Le queda **RD$ {R}** disponible." | dueño |
| N6 | D > 0, Dd > 0, C > 0, A = C + Dd | "Su anticipo cubrió los cargos de servicio (RD$ {C}) y la deuda anterior (RD$ {Dd}). Le queda **RD$ {R}** disponible." (+ " Su anticipo se agotó." si R = 0) | spec |
| N7 | D > 0, Dd > 0, C > 0, A < C + Dd | "Su anticipo cubrió RD$ {A} de RD$ {C+Dd} en cargos de servicio y deuda anterior. Su anticipo se agotó." | **[PROPUESTA UX]** (redacción de la spec, confirmada) |
| N8 | D = 0, Dd > 0, C > 0 | "No tiene anticipo disponible. Los cargos de servicio y la deuda anterior (RD$ {Dd}) se descontaron de lo recolectado." | **[PROPUESTA UX]** (la spec mantiene N4; ver §13) |
| N9 | D > 0, Dd > 0, C = 0, A = Dd | "No hubo cargos de servicio en este corte. Su anticipo cubrió la deuda anterior (RD$ {Dd}). Le queda **RD$ {R}** disponible." (+ agotó si R = 0) | **[PROPUESTA UX]** |
| N10 | D > 0, Dd > 0, C = 0, A < Dd | "No hubo cargos de servicio en este corte. Su anticipo cubrió RD$ {A} de RD$ {Dd} de deuda anterior. Su anticipo se agotó." | **[PROPUESTA UX]** |
| N11 | D = 0, Dd > 0, C = 0 | "No tiene anticipo disponible. La deuda anterior (RD$ {Dd}) se descontó de lo recolectado." | **[PROPUESTA UX]** |
| N12 | D = 0, Dd = 0, C = 0 | "No hubo cargos de servicio en este corte y no tiene anticipo disponible." | **[PROPUESTA UX]** |

La nota siempre aparece en las liquidaciones de esta versión, porque las 12 variantes cubren todas las combinaciones.

### 5.4 Página 2
- Las tablas de detalle no cambian. El detalle empieza en la página 2, como en el modelo: `page-break-before: always` en el primer bloque de detalle. Así la página 1 queda como "documento de cuadre" aunque se agregue la fila 5b.
- **Barra TOTAL GENERAL**: fondo `#e8f3f4`, texto `#1a606c` 12 px/700 y valores en **800**, con 4 grupos en `space-between`:
  `TOTAL GENERAL · {6} paquetes` · `Envíos {1,900.00}` · `Anticipo aplicado {1,900.00}` · `Recolectado {7,200.00}`.
  Los montos van sin "RD$". "Envíos" es la suma de los cargos **efectivamente cobrados**, sin los de "No cobrar".
- **Nota final** (gris, recuadro actual), con el texto exacto de HU-12 y **PAGADA** en negrita. Si hay "No cobrar envíos", se sigue añadiendo la frase actual, ajustada de "no afectan el neto" a "**no afectan el resultado**". **[PROPUESTA UX]**
- Las firmas no cambian.
- Nunca se imprime el texto "EJEMPLO DE PRUEBA · NO VÁLIDO".

### 5.5 Reimpresión de liquidaciones anteriores (HU-14)
Se usa el formato actual completo: cuadro teal "NETO A ENTREGAR A LA EMPRESA", barra de 3 grupos, nota final antigua, sin filas 5b, 6, 7 y 8 ni nota lila. La pantalla que reimprime no muestra ningún aviso.

## 6. Estados de UI

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Registrar liquidación | Spinner en Generar; 9 filas esqueleto con `aria-busy`; "Consultando anticipo…" en la franja | Mensaje actual "Seleccione una empresa…"; sin entregas: "{Empresa} no tiene entregas pendientes de liquidar hasta {fecha}." **[PROPUESTA UX]** | B1, B2, B3; red caída: "No se pudo conectar con el servidor." (actual) | Aviso de guardado con el saldo restante | Guardar e Imprimir mientras se guarda; Generar mientras carga |
| Modal de anticipo | Spinners en las tarjetas; tabla "Cargando movimientos…" | Historial: "Esta empresa todavía no tiene movimientos de anticipo." + botón "Registrar primera recarga" (administrador) / "Pida a un administrador que registre la recarga." (resto) **[PROPUESTA UX]**; saldo RD$ 0.00 en gris | "No se pudo cargar el anticipo de la empresa." + **Reintentar** | Aviso de éxito y recarga en vivo de la tarjeta y la tabla | Cerrar anticipo con saldo 0; Anular recarga si saldo < monto; acciones ocultas a quien no es administrador |
| Recarga | Botón con spinner | — | Resumen `role="alert"` y errores en línea; error del servidor con el modal abierto | Aviso de éxito | Botón hasta terminar el envío |
| Cierre | Desglose con spinner | — | "El saldo o la deuda de la empresa cambiaron. Revise el nuevo desglose." + se recalcula **[PROPUESTA UX]** | Aviso de éxito | Botón hasta marcar la casilla |
| Lista de liquidaciones | Procesando de DataTables (actual) | Actual | B7, B8 | Recarga de la fila | Anular fuera de la última vigente; Marcar pagada oculto si no hay deuda pendiente o el usuario no es administrador |
| PDF | — | — | — | — | — |

## 7. Design system aplicado
- **No existe `design-system/<proyecto>/MASTER.md`.** El generador (`--design-system`) propuso un estilo oscuro "glassmorphism" con Fira Code/Fira Sans, que contradice el sistema visual ya adoptado y aprobado por el cliente (los modelos PDF). Se **descartó** y no se persistió, porque meterlo en el repo crearía una segunda fuente de verdad en contra del sistema real.
- **Sistema vigente que se respeta:**
  - **PDF:** tokens `--liq-*` de `_Imprimir_Liquidacion.cshtml` (primario `#1a606c`, primario suave `#e8f3f4`, texto `#1f2937`, gris `#6b7280`, borde `#e5e7eb`, verde `#15803d`/`#ecfdf3`, rojo `#b91c1c`/`#fef2f2`, ámbar `#a16207`/`#fefce8`, azul `#1d4ed8`/`#eff6ff`) más los tokens lila y de resultado de §5.
  - **Pantallas:** Bootstrap 5 con las convenciones del repo (`card shadow-sm border-0`, `rounded-pill fw-bold`, `x-small text-muted`, título `#1a606c`, modales con radio de 25 px).
- **Tipografía:** la del sistema, sin fuentes nuevas.
  - PDF: base 12 px; títulos de fila 13 px/700; subtextos 10.5 px; montos 14 px/800; monto del resultado 24 px/800.
- **Espaciado:** padding de filas 9/14 px, gap 10 px y separación entre bloques de 10 a 12 px.
- **Radios:** tarjetas y cuadre 14 px; nota 12 px; ícono 8 a 10 px; píldoras 999 px.
- **Sombras:** ninguna en el PDF; `shadow-sm` en pantalla.

## 8. Checklist WCAG 2.1 AA
Contrastes calculados con la luminancia relativa de WCAG.

| Combinación | Ratio | Cumple |
|---|---|---|
| Blanco sobre verde `#15803d` (título, subtexto 10.5 px y monto) | 5.0:1 | ✓ ≥ 4.5 |
| Blanco sobre rojo `#b91c1c` | 6.5:1 | ✓ |
| Blanco sobre píldora `#991b1b` | 8.3:1 | ✓ |
| Blanco sobre gris `#4b5563` | 7.6:1 | ✓ |
| `#7c3aed` (aplicado) sobre `#f5f3ff` | 5.2:1 | ✓ |
| `#6b5ca5` (título restante) sobre `#f5f3ff` | 5.2:1 | ✓ |
| `#5b5480` (monto restante) sobre `#f5f3ff` | 6.3:1 | ✓ |
| `#374151` (texto de la nota lila) sobre `#f5f3ff` | 9.4:1 | ✓ |
| `#1a606c` (neto y barra total) sobre `#e8f3f4` | 6.3:1 | ✓ |
| `#15803d` sobre `#ecfdf3` (fila recolectado) | 4.8:1 | ✓ |
| `#b91c1c` sobre blanco (restas) | 6.5:1 | ✓ |
| **Subtexto gris `#6b7280` sobre `#e8f3f4` / `#f5f3ff`** | 4.3:1 / 4.4:1 | ✗ → **se usa `#4b5563` (6.9:1 / 7.0:1)** |
| Subtexto blanco con opacidad .8 en el cuadro verde (patrón del cuadro actual) | ~3.9:1 | ✗ → **blanco sólido obligatorio** |

- **No depender del color:** cada resultado tiene título explícito y flecha o check. Las restas llevan el signo "−". Los movimientos anulados muestran tachado más el texto "anulada". Los chips de deuda llevan ícono y texto.
- **Áreas táctiles:** los botones nuevos (Anticipo, Anular recarga, Marcar pagada, botones de modal) miden como mínimo 44×44 px.
- **Foco visible:** `:focus-visible` con anillo de 2 px `#1a606c` y desplazamiento de 2 px en todos los controles nuevos. Nunca `outline:none`.
- **Teclado:**
  - Orden: empresa → fecha → No cobrar → Generar → Imprimir → Guardar.
  - Los modales atrapan el foco (Bootstrap), se cierran con Escape y lo devuelven al botón que los abrió.
  - La casilla del cierre funciona con Espacio y los botones con Enter o Espacio.
- **Anuncios:** errores con `role="alert"`; vista previa del saldo y resultado con `aria-live="polite"` / `role="status"`; carga con `aria-busy`.
- **Formularios:** cada campo tiene `<label for>`, los obligatorios llevan "*" y `aria-required`, y los errores se enlazan con `aria-describedby`.

## 9. Responsive
- **PDF:** A4 vertical fijo (190 mm). No aplica responsive.
- **Registrar (lg → xs):**
  - Los filtros se apilan como hoy y la franja informativa pasa de una a tres líneas.
  - El resumen conserva todas las filas y su orden. En xs se oculta solo el contador, que pasa al subtexto.
  - El cuadro de resultado se apila con el monto en su propia línea. La nota ocupa el ancho completo.
- **Modal de anticipo:**
  - Las tarjetas de saldo y deuda van en `col-12 col-md-6`.
  - Los botones van en `w-100` en xs.
  - El historial usa en xs el patrón de tarjetas `data-label` existente, sin ocultar columnas.
  - Pantalla completa en xs.
- **Lista de liquidaciones:** el chip de estado de la deuda va bajo el monto. Las columnas de HU-16 se apilan con `data-label`.

## 10. Decisiones visuales para el README
- **Cuadro de resultado de tres colores:** verde cuando SLS paga, rojo cuando paga la empresa y gris "CUENTA SALDADA" cuando nadie debe nada. Siempre llevan título explícito y flecha o check, para no depender del color.
- **Anticipo en lila:** el anticipo (aplicado, restante, nota y saldo en la ficha) usa siempre la familia lila `#7c3aed`/`#f5f3ff`, para distinguirlo de los cobros (rojo) y de lo recolectado (verde).
- **Deuda anterior como una resta más:** se muestra como una fila de resta roja con el mismo estilo que los cargos, y solo aparece cuando existe. Así los documentos sin deuda quedan idénticos al modelo del cliente.
- **Pantalla igual al PDF:** la pantalla de liquidación reproduce el mismo resumen, cuadro y nota del PDF, y se retiraron las tarjetas que duplicaban montos.
- **Contraste reforzado:** los subtextos sobre fondos con tinte usan `#4b5563` y el texto sobre los cuadros de resultado es blanco sólido, para cumplir 4.5:1.

## 11. Necesidades de datos para el arquitecto (sin contratos)
- **Generar liquidación:**
  - anticipo disponible
  - deuda anterior total y lista de liquidaciones de origen (número y monto)
  - cargos efectivamente cobrados
  - neto antes de anticipo, aplicado, restante y RESULTADO
  - variante de cuadro y de nota (o los datos para derivarlas en un solo lugar)
  - última liquidación vigente de la empresa (número y fecha de corte)
  - razón social, RNC y teléfono de comprobantes (configuración)
  - nombre de la empresa en mayúsculas
- **Franja informativa (al elegir empresa):** anticipo disponible, deuda pendiente con sus orígenes y última liquidación vigente.
- **Liquidación guardada (reimpresión):** los mismos valores congelados más un indicador de formato (antiguo o con anticipo) para HU-14.
- **Lista de liquidaciones:**
  - anticipo aplicado y deuda anterior
  - estado de la deuda (pendiente, cobrada en N.º X, pagada por transferencia, pendiente parcial) con usuario y fecha
  - si la fila es la última vigente de su empresa
  - el número de esa última vigente, para el tooltip
- **Modal de anticipo:**
  - saldo actual, deuda pendiente (total y orígenes)
  - movimientos con tipo, fecha del movimiento o del depósito, fecha y hora de registro, monto, usuario, nota, comprobante, liquidación relacionada y datos de anulación (usuario, fecha y hora)
  - totales del cuadre
  - si el usuario es administrador
- **Cierre:** desglose calculado (saldo, deuda que se cobra por origen, devolución y deuda que sigue pendiente) para mostrarlo antes de confirmar.

## 12. Preguntas abiertas
1. ¿Quién ve el modal de anticipo? La propuesta es que todo usuario con acceso a Empresas lo vea en solo lectura y que las acciones queden para administradores. La spec escribe HU-3 "como administrador".
2. ¿Se permite una fecha de depósito futura? La propuesta es no permitirla, con el mensaje "La fecha de depósito no puede ser posterior a hoy.". No está en la spec.
3. ¿"Fecha de corte anterior" permite la **misma** fecha que la última vigente? La lectura literal de la spec dice que sí y el texto de B1 lo refleja.
4. ¿Se puede anular una liquidación roja que ya fue "pagada por transferencia"? La spec no lo dice.
5. ¿Marcar pagada pide una referencia de transferencia? La spec no la incluye y no se añadió.
6. Cierre con saldo menor que la deuda (punto 9.5): hay que elegir A o B (§13).

## 13. Textos propuestos para validar con el dueño
**[PROPUESTA UX · validar con el dueño]**, en el tono de los textos del cliente:

1. **Subtexto de "− Deuda anterior" (9.1):** "De la liquidación N.º 684" · "De las liquidaciones N.º 684 y 690" · "De las liquidaciones N.º 684, 690 y 702".
2. **Nota parcial con deuda (9.2, N7):** "Su anticipo cubrió RD$ 1,000.00 de RD$ 2,300.00 en cargos de servicio y deuda anterior. Su anticipo se agotó."
3. **Subtexto del neto cuando hay deuda (9.3):** "Recolectado menos la deuda anterior y los cargos de servicio". Sin deuda se mantiene el del cliente.
4. **Nota con deuda y sin anticipo (9.4, N8):** "No tiene anticipo disponible. Los cargos de servicio y la deuda anterior (RD$ 400.00) se descontaron de lo recolectado." La alternativa de la spec es mantener el texto N4 sin mencionar la deuda. UX recomienda N8 porque la fila de deuda está en el mismo documento.
5. **Cierre con saldo menor que la deuda (9.5).** Recomendación A: aplicar el saldo a la deuda más antigua primero y dejar el resto pendiente, sin devolución. Texto de confirmación: "El saldo de anticipo (RD$ 300.00) no alcanza para cubrir la deuda pendiente (RD$ 400.00). Se aplicarán RD$ 300.00 a la deuda y quedarán RD$ 100.00 pendientes, que podrá marcar como pagados cuando la empresa transfiera. No habrá devolución a la empresa." La alternativa B es bloquear el cierre con: "No se puede cerrar el anticipo: el saldo (RD$ 300.00) es menor que la deuda pendiente (RD$ 400.00). Cobre la diferencia o marque la deuda como pagada antes de cerrar."
6. **Notas sin caso en la spec:**
   - N9: "No hubo cargos de servicio en este corte. Su anticipo cubrió la deuda anterior (RD$ 400.00). Le queda RD$ 2,600.00 disponible."
   - N10: "No hubo cargos de servicio en este corte. Su anticipo cubrió RD$ 300.00 de RD$ 400.00 de deuda anterior. Su anticipo se agotó."
   - N11: "No tiene anticipo disponible. La deuda anterior (RD$ 400.00) se descontó de lo recolectado."
   - N12: "No hubo cargos de servicio en este corte y no tiene anticipo disponible."
7. **B1, fecha de corte:** "La última liquidación vigente de {Empresa} es la N.º {N} con fecha de corte {dd/mm/aaaa}. Elija una fecha de corte igual o posterior."
8. **B2, saldo o deuda cambiados:** "El anticipo disponible o la deuda anterior de {Empresa} cambiaron después de generar esta liquidación (por ejemplo, por una recarga u otra liquidación). No se guardó nada. Vuelva a generarla para ver los valores actualizados." Botón "Volver a generar".
9. **B6, anular recarga rechazada:** "No se puede anular esta recarga: el saldo actual (RD$ 300.00) es menor que la recarga (RD$ 2,500.00) porque parte ya se aplicó en liquidaciones."
10. **B7, anular una liquidación que no es la última:** "Solo se puede anular la última liquidación vigente de {Empresa} (N.º {M}). Anule primero esa liquidación."
11. **B8, deuda ya cobrada:** "Esta deuda ya se cobró en la liquidación N.º {X}; no se puede marcar como pagada."
12. **Confirmaciones:**
    - Anular liquidación (con las partes de anticipo y deuda), anular recarga, marcar pagada y casilla de cierre: textos de §4.3.3, §4.3.4 y §4.4.2.
    - Aviso de cierre: "Esta acción no se puede deshacer."
13. **Mensajes de éxito:**
    - Liquidación: "Liquidación N.º {N} guardada. Saldo de anticipo de {Empresa}: RD$ {R}."
    - Recarga: "Recarga registrada. Saldo de anticipo de {Empresa}: RD$ {S}."
    - Cierre: "Anticipo cerrado. Se registró una devolución de RD$ {X} a la empresa."
    - Marcar pagada: "Deuda de la liquidación N.º {N} marcada como pagada."
14. **Validaciones de la recarga:** "Escriba el monto de la recarga." · "El monto debe ser un número, por ejemplo 2500.00." · "El monto debe ser mayor que 0.00." · "El monto admite como máximo 2 decimales." · "Elija la fecha del depósito."
15. **Estados vacíos:**
    - "Esta empresa todavía no tiene movimientos de anticipo." + "Registrar primera recarga" / "Pida a un administrador que registre la recarga."
    - "{Empresa} no tiene entregas pendientes de liquidar hasta {fecha}."
16. **Nota final con "No cobrar envíos":** "no afectan el resultado" en lugar de "no afectan el neto".
17. **Pie del historial:** "Saldo = recargas vigentes RD$ X − aplicado RD$ Y − cierre RD$ Z = RD$ S".

## 14. Trazabilidad (`search.py`, plugin ui-ux-pro-max)
| Comando | Resultado | Uso |
|---|---|---|
| `search.py "logistics fintech settlement admin dashboard" --design-system -p "SLS" --density 7 -f markdown` | Glassmorphism oscuro, Fira Code/Sans, primario `#1E293B` | **Descartado**: contradice el sistema existente y los modelos del cliente. No se persistió |
| `search.py "confirmation destructive action" --domain ux -n 2` | "Confirm before delete/irreversible actions"; "Brief success message" | Confirmaciones de anular, cierre y marcar pagada, y avisos de éxito |
| `search.py "status color not only" --domain ux -n 2` | "Use icons/text in addition to color" | Flecha y check en los cuadros, signo "−", tachado más texto, chips con ícono |
| `search.py "error message form validation" --domain ux -n 2` | Resumen de errores enfocable más errores en línea; `role=alert` | Formulario de recarga |
| `search.py "empty state" --domain ux -n 2` | "Helpful message and action" | Historial vacío con acción |
| `search.py "loading skeleton" --domain ux -n 2` | "Stable skeleton with aria-busy" | Esqueleto del resumen y estados de carga |
| `search.py "touch target size" --domain ux -n 2` | Web: WCAG target size | 44×44 en los controles nuevos (criterio del equipo) |
| `search.py "currency number formatting" --domain ux -n 2` | Separador de miles | "RD$ 1,900.00" |
| `search.py "print color adjust" --domain ux -n 2` | Sin coincidencia específica (devolvió color-only/contrast) | Fallback sin coincidencia: se mantiene el `print-color-adjust: exact` existente |
| `search.py "fintech finance trust" --domain color -n 2` | Paletas oscuras doradas o azules | **Descartado**: se usan los tokens del sistema y del modelo |

Diseño UX listo para el arquitecto
