---
tipo: ux
proyecto: Smart Logic Solutions
feature: forma-de-pago-real-al-entregar
estado: listo-para-arquitecto
fecha: 2026-12-15
revision: 2 (15/12/2026, D-11 del ADR 019 revisión 2: montos cobrados en Historial y «Mi dinero»)
tags: [smart-logic-solutions, ux]
---

# UX - Forma de pago real al entregar

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Forma de pago real al entregar|Spec - Forma de pago real al entregar]] (APROBADA, v2 ajuste 4) · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019 - Forma de pago real al entregar]] (APROBADO, revisión 2) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Rediseño Cierre de caja|UX - Rediseño Cierre de caja]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX - Bot WhatsApp y trazabilidad por factura]]

> **Revisión 2 (15/12/2026).** El dueño cambió D-11 (ADR 019 §2.5, §2.7 y §2.8): el Historial y «Mi dinero» de la app del mensajero **sí** muestran, por entrega y en total, el monto en Efectivo, el monto en Transferencia y el Total (= Efectivo + Transferencia). Cambian §1 (HU-7), §4.3 (reescrita), §6.7 (nueva), §8, §9, §10, §10.1, §11, §12 y §13 (P-11 y P-12). La versión anterior de §4.3 («sin cambios estructurales», chip de método en el Historial) queda sustituida.

Código revisado (solo lectura, rama `development`, worktree `lectura-development`): `Views/Delivery/Mensajero.cshtml`, `Js/Mensajero/Mensajero.js` (`MJ_Entregar_Directo`, `MJ_Marcar_Entrega`, `MJ_QR_Leido`, `MJ_Tarjeta_Por_Entregar`, `MJ_Aplicar_Pago`), `Js/Mensajero/Mensajero_Pago.js` (`htmlCobro`, `htmlBotonTransferencia`, `validarTransferencia`, `CHIPS`), `CSS/Mensajero/Mensajero.css` (`.mj-pago--*`, `.mj-t44`, `.mj-op`), `Js/WhatsAppBot/WA_Pagos.js` (cola «Pagos por confirmar» en `<dialog>`), `Js/WhatsAppBot/WA_Chips.js` (`FAMILIAS`, `pago()`, filtros en pastilla), `Js/WhatsAppBot/WA_Traza.js` (Historial), `Js/Cierre_Caja/Caja_Recepcion.js`, `Caja_Recepcion_Transferencias.js`, `Cierre_Caja_Transferencias.js` (`CHIPS` de confirmación), `Views/Home/_Home_A_Delivery_Consulta.cshtml`.

Revisión 2, código revisado (solo lectura, worktree `feat-forma-pago-entrega`): `Js/Mensajero/Mensajero.js` (`MJ_Monto`, `MJ_Ganancia`, `MJ_Totales`, `MJ_Vacio`, `MJ_Cargar_Historial`, `MJ_Tarjeta_Entrega`, `MJ_Tarjeta_Devolucion`, `MJ_Cargar_Resumen`, `MJ_Cargar_Semana`, `MJ_Imprimir_Semana`), `Js/Mensajero/Mensajero_Pago.js` (`CHIPS`, `htmlChip`), `CSS/Mensajero/Mensajero.css` (`.mj-gana`, `.mj-totales`, `.mj-eti`, `.mj-chips`, `.mj-compacta`, `.mj-pago--*`, `@media (max-width: 640px)`, `@media print`), `Views/Delivery/Mensajero.cshtml` (`#mjHistorialResumen`, `#mjPorCobrar`, `#mjFaltaLlevar`, `#mjSiguiente`, `#mjSemanaGanado`, `#mjSemanaTotales`).

Memoria: no hay herramientas `graph_*` en esta sesión; se leyeron directamente la spec, el ADR 019 y las notas UX previas del proyecto en el vault.

## 0. Principios de esta UX

1. **No es un rediseño.** Se reutilizan el modal Bootstrap del mensajero (`#MJ_Transferencia` como patrón), la cola `<dialog>` de «Pagos por confirmar», los chips `wa-chip--<familia>` y los badges `bg-*-subtle` ya existentes.
2. **Dos datos, nunca «Pago: Pendiente/Pagada».** En pantalla solo aparecen **Método** (💵 Efectivo, 🏦 Transferencia, ambos, «Sin registrar») y **Transferencia** (Pendiente de validar, Confirmada, No recibida). Los chips de estado de la orden no se tocan. En la app del mensajero, el Historial y «Mi dinero» muestran además **montos cobrados al cliente** (Efectivo, Transferencia, Total), no el método (§4.3).
3. **Sin rojo ni verde** en los botones de la pregunta y en las etiquetas de método, confirmación e incidencia. Ámbar queda **reservado** para «⚠️ Posible conflicto de pago». Los montos cobrados van en texto neutro, sin color.
4. **Nunca solo color:** cada chip lleva icono (emoji o Font Awesome) + texto.

## 1. Historias cubiertas

| Historia | Dónde se resuelve en esta UX |
|---|---|
| HU-1 Pregunta al entregar | §3.1, §4.1 Hoja «Entregar» |
| HU-2 Pago mixto | §3.1 paso 3b, §4.1 |
| HU-3 Comprobante del bot sin duplicar | §4.1 aviso informativo, §4.4 origen en «Pagos por confirmar» |
| HU-4 Sin saldo, devoluciones, API | §3.1 ramas, §4.1 |
| HU-5 Quitar botón opcional | §4.2 |
| HU-6 Corrección interna | §3.3, §4.6 |
| HU-7 Ver método y confirmación | §4.2, §4.3 (montos cobrados por entrega y en total, D-11), §4.5, §4.7, §4.8, §4.9 |
| HU-8 Novedades | §10.1 (textos propuestos) |
| HU-9 Incidencia de conciliación | §3.4, §4.4 |

## 2. Recomendación de stack visual

**Proyecto existente con design system de facto → se respeta el stack sin añadir librerías.** ASP.NET MVC 5 + Razor + Bootstrap 5 (`bg-*-subtle`, `btn-check`, `modal`, `list-group`), jQuery, DataTables (consulta), SweetAlert v1 solo donde ya se usa (confirmación de entrega sin saldo), `<dialog>` nativo en la cola de pagos, iconos Font Awesome 6 (`fa-solid`) más los emojis 💵 🏦 ⚠️ que pide el dueño. Sin gráficos: la feature es operativa, no analítica (los totales de D-11 son cifras, no gráficos). No se propone FlyonUI, Shadcn ni ninguna librería nueva.

## 3. Flujos de usuario

### 3.1 Mensajero: entregar (botón «Entregar» o escáner QR) — HU-1, HU-2, HU-3, HU-4

1. Toca **Entregar** en la tarjeta (o escanea el QR).
2. **Rama sin saldo** (saldo = RD$ 0.00): se mantiene el swal actual «¿La entregaste?» con «Ya está pagada.». Sin pregunta. Fin igual que hoy.
3. **Rama con saldo**: se abre la hoja modal **«Entregar factura F-300»** (§4.1) con el monto y la pregunta «¿Cómo realizó el pago el cliente?». Ninguna opción marcada.
   - 3a. Elige 💵 **Efectivo** o 🏦 **Transferencia** → aparece el resumen «Vas a registrar: …».
   - 3b. Elige **💵+🏦 Una parte de cada uno** → aparece el campo «¿Cuánto pagó por transferencia?» y el resumen vivo «RD$ 500.00 transferencia + RD$ 1,500.00 efectivo».
4. Toca **Confirmar entrega**. Botón pasa a «Entregando…» deshabilitado (`aria-busy`).
5. **Éxito**: se cierra la hoja; aviso «¡Entregada! Registrado: 💵 Efectivo RD$ 1,650.00.»; la tarjeta pasa a la sección «Entregadas por entregar en caja» (§4.2).
6. **Caminos de error** (la hoja sigue abierta y conserva la elección, salvo que se indique):
   - Sin elegir y toca Confirmar → mensaje en línea «Elige cómo pagó el cliente.» y el foco va al grupo de opciones.
   - Monto mixto inválido → «La transferencia debe ser mayor que 0 y menor que RD$ 2,000.00» bajo el campo; foco al campo.
   - Sin conexión → alerta en la hoja «No se pudo marcar la entrega. Revisa tu conexión e intenta de nuevo.» Botón vuelve a «Confirmar entrega».
   - Servidor rechaza por método faltante o inválido (`METODO_REQUERIDO`, `MONTO_INVALIDO`) → mismo texto del caso equivalente en pantalla.
   - Orden ya no está asignada / ya entregada / devolución en almacén → se cierra la hoja, aviso con el texto del servidor (patrón `MJ_Almacen.avisoEntrega`) y se recarga la lista.
   - Cancelar o «X» → la orden no cambia.
7. **Escáner QR**: al leer el QR se detiene la cámara, se cierra el escáner y, si la orden tiene saldo, se abre la misma hoja del paso 3. Si la orden no está en la lista cargada, se recarga la lista; si el servidor responde que falta el método, se abre la hoja con los datos que devuelve (ver §11).
8. **Devolver** (RN-10): el flujo de devolución no cambia y no pregunta método.

### 3.2 Mensajero: seguimiento tras entregar — HU-7

1. En «Por entregar», debajo de las órdenes pendientes, ve la sección **«Entregadas por entregar en caja (N)»** con el total de efectivo que debe llevar.
2. Cada tarjeta es de solo lectura: método, monto y estado de la transferencia. No hay botones para cambiar el método (RN-20).
3. Si SLS confirma o marca «No recibida», el chip cambia en vivo (SignalR `pagoEstado` existente, ≤ 10 s) y el total se recalcula.
4. Cuando la caja la recibe, la tarjeta sale de la sección y pasa a Historial / Mi dinero, donde muestra el bloque «Cobrado al cliente» con Efectivo, Transferencia y Total (§4.3).

### 3.3 Personal interno: corregir el método — HU-6

1. Desde la consulta de entregas (menú de la fila) o desde el Historial de la orden, pulsa **Corregir método de pago**.
2. Si no está disponible, el botón aparece deshabilitado con el motivo visible (ver §6.6).
3. Modal «Corregir método de pago · F-300»: ve el método actual, elige el nuevo (mismos tres valores), monto si es mixto y escribe el motivo (10 a 500 caracteres).
4. Resumen «Antes → Después» y botón **Guardar corrección**.
5. Éxito: cierra el modal, aviso «Método de pago de F-300 corregido.», la fila se refresca.
6. Errores: motivo corto («Escribe el motivo (mínimo 10 caracteres).»), montos (texto de HU-2), sin permiso (403 → «No tienes permiso para corregir el método de pago.»), la orden cambió mientras se editaba (recibida en caja, incidencia abierta, transferencia confirmada) → aviso con el motivo y recarga.

### 3.4 Personal con permiso de confirmar: resolver la incidencia — HU-9

1. El contador de **Pagos por confirmar** suma 1. Al abrir la cola, la incidencia aparece **arriba**, con el chip ámbar «⚠️ Posible conflicto de pago».
2. En la fila, en vez de «Confirmar / No recibida», hay un único botón **Revisar** (los dos botones normales resolverían sin registrar el caso; el servidor también debe impedirlo).
3. Se abre en línea el panel de revisión (§4.4): datos completos, comprobante (visor existente), y dos opciones «Caso A» / «Caso B» con su consecuencia escrita.
4. Elige un caso, escribe el motivo (≥ 10) y pulsa **Resolver incidencia**.
5. Éxito: la fila sale de la cola, el contador baja, aviso en la cola «Incidencia de F-303 resuelta: Caso A, vale el efectivo.» (o Caso B).
6. Errores: sin caso elegido («Elige el Caso A o el Caso B.»), motivo corto, 403 («No tienes permiso para resolver incidencias de pago.»), ya resuelta por otra persona («Esta incidencia ya se resolvió. Se actualizó la lista.»), sin conexión («Fallo de comunicación con el servidor. Intente de nuevo.»).

### 3.5 Mensajero: revisar cuánto cobró (Historial y «Mi dinero») — HU-7, D-11

1. Abre **Historial**, elige las fechas (30 días por defecto) y ve, bajo los chips de resumen, la fila «Cobrado en estas fechas» con Efectivo, Transferencia y Total del rango.
2. Cada tarjeta de entrega muestra el bloque **«Cobrado al cliente»** con los tres montos de esa entrega y, si hubo transferencia, su estado (Pendiente de validar / Confirmada).
3. Abre **Mi dinero**: cada bloque (Por cobrar, Falta llevar el dinero, Siguiente cobro, Ganado en la semana) y el «Total de la semana» muestran, bajo el Neto, «Cobrado al cliente» con Efectivo, Transferencia y Total.
4. Toca **Imprimir** en la semana: el reporte añade las columnas Efectivo, Transferencia y Total cobrado, con su línea de totales.
5. Errores: los de hoy («No hay conexión.» en el Historial; en «Mi dinero» los bloques quedan como estaban). No hay acciones nuevas: todo es solo lectura.

## 4. Pantallas y componentes

### 4.1 Hoja modal «Entregar» (app del mensajero, móvil)

Reutiliza el esqueleto del modal `#MJ_Transferencia` (Bootstrap `modal-dialog-centered`, `modal-header bg-light`, `modal-footer bg-light`, `mj-t44`). En móvil < 576 px se muestra a pantalla casi completa con el pie fijo; `data-bs-backdrop="static"` para no cerrarla por un toque accidental.

```
┌───────────────────────────────────────┐
│ ENTREGAR (sobretítulo azul)        [X]│
│ Factura F-300                         │
├───────────────────────────────────────┤
│ María Pérez · Tienda X                │
│ ┌ Cobrar al cliente   RD$ 1,650.00 ┐  │  ← .mj-cobrar existente (con Total / Pagado
│ └──────────────────────────────────┘  │     anteriormente si hay pago adelantado)
│ (i) El cliente envió un comprobante   │  ← solo si hay comprobante del bot (ver §4.1.b)
│     de transferencia por RD$ 1,650.00.│
│                                       │
│ ¿Cómo realizó el pago el cliente?     │  ← legend, 17 px bold
│ ┌──────────────┐ ┌──────────────────┐ │
│ │  💵          │ │  🏦              │ │  ← 2 opciones grandes, 50/50, alto 64 px
│ │  Efectivo    │ │  Transferencia   │ │
│ └──────────────┘ └──────────────────┘ │
│ ┌───────────────────────────────────┐ │
│ │ 💵+🏦 Una parte de cada uno       │ │  ← ancho completo, alto 48 px
│ └───────────────────────────────────┘ │
│  ¿Cuánto pagó por transferencia?      │  ← solo con «Una parte de cada uno»
│  [RD$ |__________]                    │
│  RD$ 500.00 transferencia +           │
│  RD$ 1,500.00 efectivo                │  ← role=status aria-live=polite
│                                       │
│ Vas a registrar: 💵 Efectivo          │
│ RD$ 1,650.00                          │  ← resumen final, solo con opción elegida
├───────────────────────────────────────┤
│ [ Cancelar ]   [ ✓ Confirmar entrega ]│
└───────────────────────────────────────┘
```

**a. Opciones de la pregunta** (`fieldset` + `legend` + 3 `input type="radio"` nativos con `btn-check` de Bootstrap; nombre de grupo único):

| Opción | Sin elegir | Elegida | Icono | Notas |
|---|---|---|---|---|
| 💵 Efectivo | `btn-outline-secondary` (gris) | `btn-secondary` + ✓ en la esquina | emoji 💵 (`aria-hidden`) | texto «Efectivo» |
| 🏦 Transferencia | `btn-outline-primary` (azul) | `btn-primary` + ✓ | emoji 🏦 | texto «Transferencia» |
| 💵+🏦 Una parte de cada uno | `btn-outline-secondary` | `btn-secondary` + ✓ | ambos emojis | revela el campo de monto |

- El estado elegido se indica con fondo sólido **y** marca ✓ **y** borde de 2 px: nunca solo con color.
- Texto de las opciones a 19 px en negrita (texto grande WCAG → umbral 3:1; además cumple 4.5:1, ver §8).
- Separación de 8 px entre opciones (`gap-2`).
- Pantallas < 340 px de ancho: las dos opciones grandes se apilan.

**b. Aviso informativo (HU-3)**, `alert alert-info small` con `fa-circle-info`, solo si el servidor indica una transferencia previa:
- Comprobante pendiente: «El cliente envió un comprobante de transferencia por RD$ 1,650.00. SLS aún no lo valida.»
- Transferencia ya confirmada: «La transferencia de RD$ 1,650.00 ya está confirmada por SLS.»
- Es solo información; no preselecciona nada (RN-6). Ver pregunta abierta P-1.

**c. Campo de pago mixto**: `label` «¿Cuánto pagó por transferencia?», `input type="text" inputmode="decimal"` con prefijo visual `RD$` (`input-group-text`), `mj-t44`, `autocomplete="off"`. Se reutiliza `MJ_Pago.validarTransferencia` cambiando la regla a «mayor que 0 y **menor** que el saldo» y el texto de error de la spec: «La transferencia debe ser mayor que 0 y menor que RD$ 2,000.00». Error con `is-invalid` + `invalid-feedback` + `aria-invalid` + `aria-describedby`.

**d. Botones del pie**: «Cancelar» (`btn-outline-secondary mj-t44`, `fa-xmark`) y «Confirmar entrega» (`btn-primary mj-t44`, `fa-check`). Confirmar queda activo siempre; si falta la elección se muestra el error en línea (mejor que un botón gris sin explicación). Durante el envío: deshabilitado, `aria-busy="true"`, texto «Entregando…».

**e. Foco**: al abrir, foco en el `legend`/título; al cerrar, vuelve al botón «Entregar» de la tarjeta (`opener`, como en `MJ_Abrir_Transferencia`).

### 4.2 App del mensajero: «Por entregar»

- **Se quita** `MJ_Pago.htmlBotonTransferencia` («El cliente pagó por transferencia») de las tarjetas y el modal `#MJ_Transferencia` de la vista (HU-5). La hoja de §4.1 reutiliza su CSS y su validación.
- Las tarjetas pendientes no cambian, salvo el color de los chips de transferencia previos (§5).
- **Nueva sección** al final del panel, mismo patrón que `MJ_Almacen.htmlEncabezadoGrupo` (`section` + encabezado con contador):

```
Entregadas por entregar en caja (3)
┌ Efectivo que debes entregar en caja   RD$ 3,150.00 ┐   ← .mj-cobro / .mj-cobrar, gris neutro
└ No incluye transferencias pendientes de validar.    ┘
┌ F-300 · María Pérez                                ┐
│ [💵 Efectivo]                     RD$ 1,650.00      │
├ F-301 · Juan Gómez                                 ┤
│ [💵 Efectivo RD$ 1,500.00] [🏦 Transferencia RD$ 500.00]
│ [⏳ Pendiente de validar]                            │
├ F-302 · Ana Ruiz                                   ┤
│ [🏦 Transferencia]               RD$ 1,200.00      │
│ [✓ Transferencia confirmada]                        │
└────────────────────────────────────────────────────┘
```

- Tarjetas compactas (`.mj-factura` sin bloque de acciones), solo lectura, sin botones.
- Si la transferencia queda «No recibida», el chip dice «Transferencia no recibida: se cobra en efectivo» (texto aprobado existente) y su monto pasa a sumar en el total.
- Total = efectivo declarado + efectivo de pagos mixtos + transferencias «No recibidas»; no suma transferencias pendientes ni confirmadas. Ver pregunta abierta P-3 para las órdenes con incidencia.
- Vacío: la sección no se muestra.

### 4.3 App del mensajero: «Historial» y «Mi dinero» (revisión 2, D-11 del ADR 019 §2.7 y §2.8)

Ambas pantallas **sí** muestran cuánto se cobró al cliente: por entrega y en total, el monto en **Efectivo**, el monto en **Transferencia** y el **Total** (= Efectivo + Transferencia = saldo de la orden). Los montos los calcula el servidor con la regla única del ADR §2.7 (`COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL`); la pantalla no suma ni deduce nada por su cuenta, salvo pintar lo recibido. La ganancia del mensajero (Ganas, Impuestos, Neto) no cambia.

Qué **no** se muestra en estas dos pantallas (ADR §2.8): chips de método (💵/🏦/«Sin registrar»), chip de incidencia «⚠️ Posible conflicto de pago» y doble cobro. El método se ve en «Entregadas por entregar en caja» (§4.2) mientras la orden no se recibe.

**Palabras.** «Cobrado al cliente» siempre lleva «al cliente», para no confundirlo con el chip existente «Cobrado el …» / «Cobrado RD$ X», que habla del pago de SLS al mensajero (`PAGADO`, `COBRADO.NETO`). Esos chips no cambian.

#### 4.3.a Bloque «Cobrado al cliente» en la tarjeta de entrega (`MJ_Tarjeta_Entrega`)

La tarjeta es la misma para el Historial y para la lista de la semana de «Mi dinero» (`#mjSemanaLista`). El bloque va **debajo de la línea de ganancia** (`MJ_Ganancia`, `.mj-gana`) y **encima** del chip de cobro al mensajero de siempre.

Móvil (≥ 400 px, tres valores en fila, mismo ritmo de rejilla que `.mj-gana`):

```
┌──────────────────────────────────────────────┐
│ F-301                          [Entregada]   │  ← .mj-factura-cab (sin cambios)
│ Juan Gómez · Tienda X            15/12/2026  │  ← .mj-linea (sin cambios)
│ ┌Ganas──────┐┌Impuestos──┐┌Neto──────┐       │  ← .mj-gana (sin cambios)
│ └───────────┘└───────────┘└──────────┘       │
│ COBRADO AL CLIENTE                           │  ← .mj-eti (sobretítulo existente)
│ ┌Efectivo───┐┌Transferencia┐┌Total─────┐     │  ← .mj-cobrado (nuevo, neutro)
│ │RD$ 1,150.00││RD$ 500.00  ││RD$ 1,650.00│   │     Total en negrita
│ │           ││[⏳ Pendiente ││          │     │  ← chip solo si Transferencia > 0
│ │           ││ de validar] ││          │     │
│ └───────────┘└────────────┘└──────────┘     │
│ [⏱ Falta llevar el dinero a SLS]             │  ← chip de siempre (sin cambios)
└──────────────────────────────────────────────┘
```

Móvil estrecho (< 400 px, incluido 360 px y 320 px): los tres valores pasan a **columna**, una fila por concepto con etiqueta a la izquierda y monto a la derecha (patrón de filas de `.mj-totales`), para que ningún monto se corte:

```
COBRADO AL CLIENTE
Efectivo                       RD$ 1,150.00
Transferencia                    RD$ 500.00
  [⏳ Pendiente de validar]
─────────────────────────────────────────
Total                          RD$ 1,650.00   ← negrita, línea discontinua encima
```

Textos exactos:

| Elemento | Texto |
|---|---|
| Sobretítulo del bloque | «Cobrado al cliente» (`.mj-eti`, en mayúsculas por CSS como los demás sobretítulos) |
| Etiquetas | «Efectivo», «Transferencia», «Total» |
| Montos | `MJ_Monto(v)` → «RD$ 1,150.00» (prefijo «RD$ », separador de miles «,», dos decimales «.»); cero = «RD$ 0.00», nunca «—» ni vacío |
| Chip de la transferencia (solo si `COBRO_TRANSFERENCIA > 0`) | «Pendiente de validar» (⏳ `fa-hourglass-half`), «Confirmada» (`fa-circle-check`), «No recibida» (`fa-circle-xmark`) |
| Saldo 0 (ya pagada antes de entregar) | En lugar de los tres valores, una línea «Ya pagada: no había nada que cobrar al entregar.» |

- **Chip corto aquí.** Dentro del bloque el chip va pegado a la etiqueta «Transferencia», por eso usa el texto corto de la tabla §5 («Pendiente de validar» / «Confirmada» / «No recibida»). Para lectores de pantalla lleva el nombre completo con `visually-hidden`: «Transferencia pendiente de validar», «Transferencia confirmada», «Transferencia no recibida».
- **«No recibida» casi nunca aparece aquí:** por la regla §2.7, una transferencia «No recibida» deja `COBRO_TRANSFERENCIA = 0` y todo el saldo pasa a Efectivo, así que el chip no se pinta. Se especifica igual por si el servidor lo envía (familia gris fuerte, sin rojo).
- Sin incidencia ni doble cobro visibles: con Caso B o incidencia abierta, mientras la orden siga entregada se ven los montos que reportó el mensajero; al recibirla en caja, los que dio la caja (ADR §2.7). El mensajero puede ver que la cifra cambia tras la recepción; la tarjeta no lo explica (ver P-12).
- **Devoluciones** (`MJ_Tarjeta_Devolucion`): sin bloque «Cobrado al cliente» (siguen con «Sin pago»).

#### 4.3.b Órdenes «Sin registrar» (anteriores a la versión o entregadas desde el panel)

- **No** se muestra la etiqueta «Sin registrar» ni ningún aviso en la app del mensajero (ADR §2.8: sin chips de método).
- El bloque se pinta igual con los montos que calcula el servidor (ADR §2.7 y §7.6): si había una transferencia activa (pendiente o confirmada), su monto va en Transferencia y el resto en Efectivo; si no, todo el saldo en Efectivo y Transferencia «RD$ 0.00». Si la orden ya está recibida en caja, los montos son los de la caja.
- Resultado: el mensajero ve siempre los tres valores, también en entregas viejas, sin saber si el método se registró o se dedujo. Ver P-11 si el dueño quiere distinguirlas.

#### 4.3.c Historial: fila de totales del rango (`#mjHistorialResumen`)

Debajo de los chips de resumen de hoy («N entregadas», «N devueltas», chip de almacén), una fila nueva de texto (no chip), sacada de `totales` de la respuesta del Historial (ADR E10):

```
[✓ 12 entregadas] [↩ 1 devuelta]
Cobrado en estas fechas: Efectivo RD$ 14,300.00 · Transferencia RD$ 5,200.00 · Total RD$ 19,500.00
```

- Texto exacto: «Cobrado en estas fechas: Efectivo RD$ X · Transferencia RD$ Y · **Total RD$ Z**» (Total en negrita).
- Suma solo las entregas listadas; las devoluciones no suman.
- Contenedor propio bajo `#mjHistorialResumen` (`#mjHistorialResumen` es `.mj-chips`, flex de chips); la fila ocupa el ancho completo, `small` 13 px, color de texto normal.
- En < 400 px se parte en renglones por concepto (`flex-wrap`, cada «Concepto RD$ X» en un `span` con `white-space: nowrap`): nunca se corta un monto.
- Rango sin entregas: la fila no se muestra (el vacío de siempre «No hay movimientos en esas fechas.» ya lo explica).

#### 4.3.d «Mi dinero»: totales por bloque (`MJ_Totales`)

`MJ_Totales` pinta hoy Cantidad/bruto, Descuento de impuestos y Neto. Debajo del Neto se añade una **segunda sección separada por una línea** (`border-top: 1px dashed #ced4da`, igual que la que hoy va sobre el Neto):

```
┌ Por cobrar ──────────────────────────────┐
│ 8 entregas · bruto            RD$ 1,200.00│
│ Descuento de impuestos          −RD$ 60.00│
│ Neto                          RD$ 1,140.00│  ← como hoy
│ - - - - - - - - - - - - - - - - - - - - - │
│ COBRADO AL CLIENTE                        │  ← .mj-eti
│ Efectivo                     RD$ 9,850.00 │
│ Transferencia                RD$ 3,400.00 │
│ Total                       RD$ 13,250.00 │  ← negrita
└───────────────────────────────────────────┘
```

- Aplica a los cuatro bloques (`#mjPorCobrar`, `#mjFaltaLlevar`, `#mjSiguiente`, `#mjSemanaGanado`) y al «Total de la semana» (`#mjSemanaTotales`, `MJ_Totales(s.TOTALES, 'Total de la semana')`).
- Datos: `COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL` del mismo objeto `Mensajero_Totales` que ya trae `CANTIDAD`/`BRUTO`/`NETO` (ADR E11, E12). Si faltan (JS nuevo con respuesta vieja), se muestran «RD$ 0.00» como hace hoy `MJ_Totales` con el objeto vacío.
- Sin chip de transferencia en los totales (son sumas de varias órdenes).
- Los chips de la semana «Cobrado RD$ X» / «Pendiente RD$ X» (pago al mensajero) no cambian.

#### 4.3.e Reporte semanal impreso (`MJ_Imprimir_Semana`)

- Columnas, en este orden: Factura · Fecha · Empresa · Bruto · Impuestos · Neto · **Efectivo** · **Transferencia** · **Total cobrado** · Estado. Las tres nuevas alineadas a la derecha (clase `r`), con `MJ_Monto`.
- Fila vacía: «Sin entregas» con `colspan="10"`.
- Bajo la línea de totales de hoy, una línea nueva: «Cobrado al cliente: Efectivo RD$ X · Transferencia RD$ Y · **Total cobrado RD$ Z**».
- Impresión: 10 columnas; el CSS de `@media print` baja la tabla a 11 px y permite partir la columna Empresa, para que quepa en carta vertical sin cortar montos (`white-space: nowrap` en montos). Sin colores ni chips en el impreso.

#### 4.3.f Colores y componentes del bloque (coherentes con §5 y el ADR §7.4)

| Parte | Clase | Estilo |
|---|---|---|
| Contenedor | `.mj-cobrado` (nueva, ADR §6.6) | rejilla de 3 columnas como `.mj-gana` (`gap: 6px`); columna en < 400 px |
| Casilla de cada valor | `.mj-cobrado > div` | fondo #f8f9fa, borde 1 px #dee2e6, `rounded`; etiqueta `small` #495057; monto 14 px #212529 `white-space: nowrap` |
| Total | `.mj-cobrado .mj-total` | mismo fondo neutro; monto en negrita (700). **No** usa el verde de `.mj-gana .mj-neto` ni el de `.mj-totales .mj-neto b` |
| Chip de transferencia | `Mensajero_Pago.htmlChip` con `.mj-pago--*` | con los colores de §5: `--por` índigo #4338ca/#eef2ff/#c7d2fe, `--ok` cian #0e7490/#ecfeff/#a5f3fc, `--no` gris fuerte #374151/#e5e7eb/#9ca3af (hoy son ámbar, verde y rojo: el cambio de §5 aplica también aquí) |
| Sección en `MJ_Totales` | filas `.mj-totales > div` existentes | texto #495057 / montos #212529; Total en negrita, sin color |

Sin rojo, sin verde y sin ámbar en todo el bloque. Ningún token nuevo: grises de Bootstrap ya usados en `Mensajero.css` (#f8f9fa, #dee2e6, #ced4da, #495057, #212529) y familias de §5.

### 4.4 «Pagos por confirmar» (cola `<dialog>`, `WA_Pagos.js`)

- **Origen** (columna «Origen», `htmlDetalleTransferencia`): se amplía `ORIGENES` con los textos de la spec:
  - «Informada por el mensajero al entregar» (transferencia o parte mixta elegida al entregar).
  - «Con comprobante» + «Confirmada por el mensajero al entregar» (comprobante del bot y el mensajero eligió Transferencia; ver P-4 sobre la palabra «Confirmada»).
  - «Registrada por <usuario>» (corrección interna).
  - «Bot de WhatsApp» (como hoy).
- **Fila con incidencia**: primera de la tabla; borde izquierdo ámbar de 4 px; chip `wa-chip--ambar` «⚠️ Posible conflicto de pago»; en «Acción» un solo botón **Revisar** (`btn-outline-dark btn-sm rounded-pill wa-btn-44`, `fa-magnifying-glass`).
- **Panel de revisión en línea** (mismo contenedor `#waPagosConfirmar`, sin SweetAlert por estar dentro del `<dialog>`):

```
⚠️ Posible conflicto de pago · Factura F-303                    (h3, foco)
Comprobante de transferencia pendiente; el mensajero reportó cobro en efectivo.

Empresa          Tienda X
Mensajero        Juan Gómez
Saldo            RD$ 1,200.00
Elegido en bot   Transferencia
Comprobante      [Comprobante 1 · Imagen · 15/12 10:42 AM]   ← botón del visor existente
Monto comprobante RD$ 1,200.00
Reportó el mensajero  💵 Efectivo RD$ 1,200.00
Entregada        15/12/2026 11:05 AM

¿Qué pasó con la transferencia?                                 (legend)
( ) Caso A: la transferencia no llegó (vale el efectivo)
    La transferencia queda «No recibida» y en Recibir dinero se le
    exigen RD$ 1,200.00 en efectivo a Juan Gómez.
( ) Caso B: la transferencia sí llegó (vale la transferencia)
    La transferencia queda Confirmada y se registra un doble cobro de
    RD$ 1,200.00 a nombre de Juan Gómez. Devolver ese dinero al cliente
    se hace fuera del sistema.

Motivo (obligatorio)  [______________________________]
Entre 10 y 500 caracteres. Queda en el historial.

[ Resolver incidencia ]  [ Cancelar ]
```

  - Datos como `dl` en dos columnas (desktop) y apilados (móvil).
  - Opciones como radios grandes (`.form-check` con área de 44 px, mismo patrón `mj-op`/`wa-btn-44`), **sin** rojo ni verde.
  - «Resolver incidencia»: `btn-primary rounded-pill wa-btn-44`; «Cancelar»: `btn-outline-secondary`.
  - Motivo: reutiliza `WAPagos.validarMotivo` (10 a 500, sin saltos de línea).
- **Avisos de resultado** de esta feature con `alert-primary` (no `alert-success`) para cumplir RN-8 dentro de la cola; los avisos existentes de Confirmar/No recibida no cambian.

### 4.5 «Recibir dinero» (`Caja_Recepcion.js`, `Caja_Recepcion_Transferencias.js`)

- Cada orden de la tabla muestra una celda **Método** con el chip (o los dos chips si es mixto) y, si hay transferencia, el chip de confirmación. Las órdenes anteriores muestran «Sin registrar».
- Bloque «Transferencias › Por confirmar»: cada fila muestra el origen (bot, mensajero, interno). Una fila con incidencia muestra el chip ámbar, **no** muestra «Confirmar / No recibida» y en su lugar dice: «Resuelve esta incidencia en «Pagos por confirmar».» (`small text-body-secondary`). El texto del bloque ya explica que no entra en la recepción.
- Caso B resuelto: en la fila de la orden, línea `small` «Doble cobro registrado: RD$ 1,200.00» con chip gris `fa-coins` (ver P-2).

### 4.6 Modal «Corregir método de pago» (personal interno)

Modal Bootstrap `modal-dialog-centered` (`modal-lg` en escritorio, pantalla completa en < 576 px). Abre desde:
- Consulta de entregas: botón por fila «Corregir método» (`btn-outline-primary btn-sm`, `fa-pen-to-square`), visible solo para internos.
- Historial de la orden (`WA_Traza`): botón en la cabecera de resumen.

Contenido:
1. Cabecera: «Corregir método de pago · F-300», subtítulo «Cliente · Mensajero · Saldo RD$ 1,650.00».
2. «Ahora: [💵 Efectivo] RD$ 1,650.00» (o «Sin registrar»).
3. `fieldset` «Nuevo método» con las mismas tres opciones y estilos de §4.1 (mismo componente), la actual deshabilitada con la etiqueta «(actual)».
4. Campo de transferencia si es mixto (validación de HU-2).
5. Motivo (obligatorio), `textarea` 2 filas, 10 a 500.
6. Resumen: «Antes: 💵 Efectivo RD$ 1,650.00 → Después: 🏦 Transferencia RD$ 1,650.00 (pendiente de validar)».
7. Consecuencia en una línea según el cambio:
   - A Transferencia: «Aparecerá en «Pagos por confirmar» y Recibir dinero dejará de exigir ese monto en efectivo mientras no se confirme.»
   - A Efectivo desde Transferencia pendiente: «La transferencia se anula (queda en el historial) y el efectivo se exige en Recibir dinero.»
8. Pie: «Cancelar» / «Guardar corrección» (`btn-primary`, «Guardando…» al enviar).

### 4.7 Consulta de entregas (`_Home_A_Delivery_Consulta.cshtml`, DataTables)

- Dos columnas nuevas **después de «Estado»** (el estado no cambia): **Método** y **Transferencia**.
  - Método: chip(s); mixto = dos chips con montos en `small`.
  - Transferencia: chip de confirmación o «—» si no hay transferencia.
  - Incidencia abierta: chip ámbar «⚠️ Posible conflicto de pago» en la celda Transferencia, encima del chip de confirmación.
- Filtros con el patrón de pastillas de `WA_Chips.htmlFiltros` (`btn-sm rounded-pill`, `aria-pressed`, contador en badge), en una fila propia bajo los filtros de WhatsApp:
  - «Método:» Todas · Efectivo · Transferencia · Efectivo y transferencia · Sin registrar
  - «Transferencia:» Todas · Pendiente de validar · Confirmada · No recibida
  - Pastilla independiente «⚠️ Con incidencia de pago (n)».
- En móvil (vista de tarjetas de DataTables responsive o `data-label`), Método y Transferencia se muestran juntos bajo el estado.

### 4.8 Historial de la orden (`WA_Traza.js`)

- Cabecera de resumen: añade una línea «Método: [chip] · Transferencia: [chip]» y, si aplica, el chip de incidencia.
- Nuevos eventos en la línea de tiempo (mismo `htmlEventoUno`, autor e icono):

| Evento | Título | Icono | Autor | Detalle |
|---|---|---|---|---|
| Método al entregar | «Método de pago al entregar: 💵 Efectivo RD$ 1,650.00» (o Transferencia / ambos con montos) | `fa-hand-holding-dollar` | Mensajero: nombre | Hora RD |
| Corrección | «Método de pago corregido: 💵 Efectivo → 🏦 Transferencia» | `fa-pen-to-square` | Usuario: nombre | Montos antes/después, motivo |
| Incidencia abierta | «⚠️ Posible conflicto de pago: comprobante de transferencia pendiente; el mensajero reportó cobro en efectivo» | `fa-triangle-exclamation` (ámbar) | Sistema | Monto comprobante, efectivo reportado |
| Incidencia resuelta | «Incidencia resuelta: Caso A, vale el efectivo» / «Caso B, vale la transferencia» | `fa-clipboard-check` | Usuario | Motivo |
| Doble cobro | «Doble cobro registrado: RD$ 1,200.00 a nombre de Juan Gómez» | `fa-coins` | Sistema | — |
| Intento rechazado | «Intento de corregir el método sin permiso» | `fa-lock` | Usuario/Mensajero | Solo visible para administradores (ver P-6) |

- Lo elegido en el bot, comprobantes, confirmación, «No recibida» y recepción en caja ya existen; solo cambian sus colores (§5).

### 4.9 Cierre de caja

«Verificar con el banco» y la lista de transferencias (`Cierre_Caja_Transferencias.htmlLista` / `htmlVerificar`) añaden la columna **Origen** con los mismos textos de §4.4.

## 5. Especificación de chips (componente único compartido)

Una sola tabla de chips para todas las pantallas (propuesta: ampliar `WA_Chips.FAMILIAS` y reutilizarla desde `Cierre_Caja_Transferencias.CHIPS` y `Mensajero_Pago.CHIPS`). Familias ya existentes en `WA_Chips.FAMILIAS`, salvo «gris fuerte», que es nueva.

| Dato | Valor | Texto | Icono | Familia | Texto / fondo / borde |
|---|---|---|---|---|---|
| Método | Efectivo | «💵 Efectivo» (+ monto si mixto) | emoji 💵 | gris | #4b5563 / #f3f4f6 / #e5e7eb |
| Método | Transferencia | «🏦 Transferencia» (+ monto si mixto) | emoji 🏦 | azul | #1d4ed8 / #eff6ff / #bfdbfe |
| Método | Sin registrar | «Sin registrar» | `fa-circle-question` | gris, borde discontinuo | #4b5563 / #ffffff / #9ca3af |
| Transferencia | Pendiente de validar | «Pendiente de validar» (app: «Transferencia pendiente de validar»; bloque «Cobrado al cliente» §4.3.a: texto corto) | `fa-hourglass-half` | índigo | #4338ca / #eef2ff / #c7d2fe |
| Transferencia | Confirmada | «Confirmada» (app: «Transferencia confirmada»; bloque §4.3.a: texto corto) | `fa-circle-check` | cian | #0e7490 / #ecfeff / #a5f3fc |
| Transferencia | No recibida | «No recibida» (app: «Transferencia no recibida: se cobra en efectivo»; bloque §4.3.a: texto corto) | `fa-circle-xmark` | gris fuerte (nueva) | #374151 / #e5e7eb / #9ca3af |
| Transferencia | Anulada por corrección | «Anulada» | `fa-ban` | gris | #4b5563 / #f3f4f6 / #e5e7eb |
| Incidencia | Abierta | «⚠️ Posible conflicto de pago» | emoji ⚠️ | ámbar (exclusivo) | #a16207 / #fefce8 / #fde68a |
| Incidencia | Resuelta | «Incidencia resuelta» | `fa-clipboard-check` | gris | igual que gris |
| Doble cobro | Registrado | «Doble cobro: RD$ X» | `fa-coins` | gris fuerte | igual que gris fuerte |

Montos cobrados (Efectivo, Transferencia, Total) del Historial y «Mi dinero» (§4.3): **no son chips**; van en texto neutro #212529 sobre #f8f9fa o blanco.

Cambios a chips existentes para cumplir RN-8 y «nunca Pago: …» (afectan textos aprobados antes; ver P-5):
- `Mensajero_Pago.CHIPS.CONFIRMADO` «Pago confirmado» verde → «Transferencia confirmada» cian.
- `Mensajero_Pago.CHIPS.NO_RECIBIDA` rojo → gris fuerte (texto igual).
- `Mensajero_Pago.CHIPS.POR_CONFIRMAR` ámbar → índigo (texto igual: «Transferencia por confirmar: espere en la ubicación», antes de entregar).
- `WA_Chips.pago()` «Pago por confirmar» ámbar / «Pago confirmado» verde → «Transferencia: Pendiente de validar» índigo / «Transferencia confirmada» cian.
- `Cierre_Caja_Transferencias.CHIPS` CONFIRMADA verde → cian; POR_CONFIRMAR ámbar → índigo («Pendiente de validar»); NO_RECIBIDA y ANULADA rojo → gris fuerte.

Mixto en celdas estrechas: dos chips en línea que se parten en dos renglones (`flex-wrap gap-1`); nunca se abrevia el monto.

## 6. Estados de UI

### 6.1 Hoja «Entregar»
| Estado | Presentación |
|---|---|
| Inicial | Sin opción elegida, sin resumen, Confirmar activo |
| Opción elegida | Fondo sólido + ✓; resumen «Vas a registrar: …» |
| Mixto con monto válido | Resumen vivo «RD$ X transferencia + RD$ Y efectivo» |
| Error validación | `is-invalid` + texto exacto; foco al grupo o al campo |
| Enviando | Confirmar deshabilitado «Entregando…», opciones y Cancelar deshabilitados |
| Error de red | `alert alert-secondary` con `fa-wifi` (no rojo, ver nota) «No se pudo marcar la entrega. Revisa tu conexión e intenta de nuevo.», elección conservada |
| Éxito | Hoja cerrada, aviso «¡Entregada!» + «Registrado: …» |

Nota: los errores de sistema pueden seguir usando `alert-danger` como el resto de la app (RN-8 solo cubre la pregunta y las etiquetas); se propone `alert-secondary` aquí para que la hoja no tenga rojo junto a los botones de pago. Decisión del frontend si prefiere el patrón existente.

### 6.2 Sección «Entregadas por entregar en caja»
Carga: spinner existente `mj-cargando` (la sección llega con la misma petición de la lista). Vacío: sección oculta. Error: el mismo de la lista («No hay conexión. Desliza o vuelve a abrir la pantalla.»). Sin tiempo real: aviso existente `#mjTiempoReal`.

### 6.3 Pagos por confirmar
Carga `htmlCarga` (skeleton), vacío `htmlVacio` (texto actual + «… o se abra una incidencia de pago»), error `htmlError` con Reintentar, panel de revisión con «Resolviendo…» deshabilitado al enviar, éxito con `alert-primary`.

### 6.4 Recibir dinero
Sin cambios en carga/error. Orden sin método: «Sin registrar». Orden con incidencia: solo en «Por confirmar» con el texto de §4.5.

### 6.5 Consulta de entregas
Las columnas nuevas usan el skeleton `wa-skel` mientras carga si vienen de una petición aparte; error de la columna: «—» con `visually-hidden` «No se pudo cargar el método de pago». Filtro sin resultados: «No hay entregas con «Sin registrar» en este rango de fechas.» (patrón `mensajeVacio`).

### 6.6 Corrección (disponible / deshabilitado)
| Situación | Botón | Texto visible |
|---|---|---|
| Entregada, sin recibir, sin transferencia o pendiente | Activo | — |
| Incidencia abierta | Deshabilitado (`aria-disabled`, sigue enfocable con `title` y texto) | «Resuelve primero la incidencia de pago» |
| Recibida en caja | Deshabilitado | «Orden ya recibida en caja: corrige con la anulación del cobro» |
| Transferencia confirmada | Deshabilitado | «Transferencia confirmada: solo un administrador puede marcarla «No recibida» o anular la confirmación» |
| Orden no entregada o sin saldo | Botón oculto | — |
| Usuario sin permiso | Botón oculto (el servidor rechaza igual) | — |

Modal: Enviando «Guardando…»; error en `alert` dentro del modal; éxito cierra y avisa.

### 6.7 Historial y «Mi dinero» del mensajero (revisión 2)
| Pantalla | Carga | Vacío | Error | Datos parciales |
|---|---|---|---|---|
| Historial: tarjetas | Spinner existente «Cargando…» (`mj-cargando`) en `#mjListaHistorial`; los bloques llegan con la misma petición | «No hay movimientos en esas fechas.» (como hoy) | «No hay conexión.» (como hoy) | Saldo 0: «Ya pagada: no había nada que cobrar al entregar.» |
| Historial: fila «Cobrado en estas fechas» | Se vacía al pedir otro rango (no se deja la suma del rango anterior) | Oculta si no hay entregas | Oculta | Rango solo con devoluciones: oculta |
| Mi dinero: bloques `MJ_Totales` | Como hoy (el bloque se rellena al llegar `Resumen`) | Tres filas a «RD$ 0.00» (como el Neto con 0 entregas) | Como hoy (el bloque no cambia) | Campos `COBRO_*` ausentes: «RD$ 0.00» |
| Mi dinero: lista de la semana | Spinner existente en `#mjSemanaLista` | «Sin entregas en esa semana.» (como hoy) | Como hoy | Igual que las tarjetas del Historial |
| Reporte impreso | — | Fila «Sin entregas» (`colspan="10"`) y línea «Cobrado al cliente» a «RD$ 0.00» | Botón Imprimir sin efecto si no hay semana cargada (como hoy) | — |

No hay estados de éxito ni deshabilitado: todo es solo lectura. Tras un cambio en vivo (`pagoEstado`), la siguiente carga de la pestaña muestra los montos nuevos (ADR §7.3).

## 7. Design system aplicado

- No existe `design-system/smart-logic-solutions/MASTER.md` en el repo ni en el vault. **No se genera con `--persist`** porque la tarea prohíbe tocar el repositorio y el sistema visual ya está consolidado en el código.
- Fuente de tokens de facto (se respetan, no se inventan):
  - Color: `WA_Chips.FAMILIAS` (azul, gris, índigo, cian, ámbar) + Bootstrap 5.3 (`primary` #0d6efd, `secondary` #6c757d, `bg-*-subtle`). Nuevo solo «gris fuerte» #374151 / #e5e7eb / #9ca3af (escala gris Tailwind que ya usa `FAMILIAS.gris`). Bloque «Cobrado al cliente»: grises Bootstrap ya presentes en `Mensajero.css` (#f8f9fa, #dee2e6, #ced4da, #495057, #212529).
  - Tipografía: la del layout; títulos de modal `h5 fw-bold`; legend 17 px bold; opciones de pago 19 px bold; montos del bloque 14 px (13 px en < 640 px, como `.mj-gana b`), Total en negrita.
  - Espaciado: `gap-2` (8 px) entre opciones, `p-3` en paneles, `mb-2` entre bloques; `gap: 6px` en `.mj-cobrado` (igual que `.mj-gana`).
  - Radios: `rounded` en tarjetas del mensajero (`.mj-factura`) y en las casillas de `.mj-cobrado`, `rounded-pill` en chips y botones de la cola `wa-*`, `rounded-3` en las opciones grandes.
  - Sombras: `shadow` en modales (como hoy); ninguna nueva.
  - Táctil: `.mj-t44`, `.mj-op`, `.wa-btn-44`, `.cc-t44` (44 px).
- Recomendación para más adelante (fuera de esta feature): extraer estos tokens a un `MASTER.md` del proyecto.

## 8. Checklist WCAG 2.1 AA

| Criterio | Verificación |
|---|---|
| Contraste texto ≥ 4.5:1 | Chips: gris #4b5563/#f3f4f6 ≈ 6.9:1; azul #1d4ed8/#eff6ff ≈ 6.2:1; índigo #4338ca/#eef2ff ≈ 6.9:1; cian #0e7490/#ecfeff ≈ 5.2:1; ámbar #a16207/#fefce8 ≈ 4.9:1; gris fuerte #374151/#e5e7eb ≈ 8.5:1. Bloque «Cobrado al cliente»: montos #212529/#f8f9fa ≈ 15:1; etiquetas #495057/#f8f9fa ≈ 7.9:1; filas de `MJ_Totales` #495057/blanco ≈ 8.6:1 |
| Botones de la pregunta | `btn-primary` blanco/#0d6efd = 4.5:1 y `btn-secondary` blanco/#6c757d ≈ 4.7:1; texto a 19 px bold (texto grande, mínimo 3:1) → cumple con margen. Contorno sin elegir: #0d6efd y #6c757d sobre blanco ≥ 4.5:1 |
| Borde de elementos no textuales ≥ 3:1 | Borde de opciones 2 px en el color del texto (≥ 4.5:1); borde ámbar de fila de incidencia #d97706 sobre blanco ≈ 3.2:1. Las casillas de `.mj-cobrado` (borde #dee2e6) son decorativas: la etiqueta de texto identifica cada valor, no el borde |
| No solo color (1.4.1) | Todos los chips con icono + texto; elección con ✓ y borde; incidencia con ⚠️ y texto; Total distinguido por la palabra «Total» y la negrita, no por color |
| Áreas táctiles ≥ 44×44 | Opciones 64 px / 48 px de alto; botones del pie, campo de monto, radios Caso A/B, filtros y botón Revisar con clases `*-44`. El bloque «Cobrado al cliente» no es interactivo (sin objetivos nuevos) |
| Foco visible | Foco por defecto de Bootstrap (`box-shadow` 0.25rem) en radios `btn-check` (aplicar `:focus-visible` al `label` asociado), botones y campos; no se quita `outline` |
| Teclado | Grupo de radios nativo: Tab entra, flechas cambian, Espacio elige; Enter en el formulario envía; Escape cierra modal/`<dialog>` (en la hoja «Entregar» Escape equivale a Cancelar aunque el fondo sea estático); foco vuelve al botón que abrió. Historial y «Mi dinero»: sin elementos enfocables nuevos; el orden de Tab no cambia |
| Lectores de pantalla | `fieldset`/`legend`; errores con `aria-invalid` + `aria-describedby`; resumen vivo con `role="status" aria-live="polite"`; botón ocupado con `aria-busy`; chips con texto completo (`visually-hidden` si el visible se abrevia); emojis con `aria-hidden="true"` y el texto los nombra |
| Lectores de pantalla: montos cobrados (§4.3) | Bloque como `<section aria-label="Cobrado al cliente">` con `<dl>`: cada valor `<div><dt>Efectivo</dt><dd>RD$ 1,150.00</dd></div>` para que se lea «Efectivo, RD$ 1,150.00»; chip corto con `visually-hidden` «Transferencia pendiente de validar»; iconos de los chips `aria-hidden="true"`. Fila del rango como texto corrido (se lee en orden). En «Mi dinero», la sección «Cobrado al cliente» con el mismo `dl`. Montos siempre como texto completo «RD$ 1,150.00», nunca solo iconos ni abreviados (`1.1k`). Sin `aria-live` (los datos cambian solo al recargar) |
| Botón deshabilitado con motivo | `aria-disabled="true"` + texto visible del motivo (no `disabled` mudo) |
| Reflow 320 px | Hoja a pantalla completa, opciones apiladas < 340 px, montos sin truncar; bloque «Cobrado al cliente» en columna < 400 px y fila del rango partida por concepto |
| Zoom 200 % / texto grande | Montos con `white-space: nowrap` y casillas que crecen en alto; en columna nunca hay desbordamiento horizontal |

## 9. Responsive

- **App del mensajero (móvil primero, 320–576 px)**: hoja a pantalla completa con pie fijo; dos opciones grandes 50/50 (apiladas < 340 px); mixto a ancho completo; sección de entregadas en tarjetas apiladas con el total arriba. Bloque «Cobrado al cliente» en fila de tres desde 400 px y en columna (etiqueta | monto) por debajo de 400 px; fila «Cobrado en estas fechas» partida por concepto; totales de «Mi dinero» siempre en filas etiqueta | monto (ya es así hoy).
- **Tablet (576–992 px)**: hoja centrada `modal-dialog` 500 px; cola de pagos con tabla `table-responsive` y `data-label`.
- **Escritorio (≥ 992 px)**: consulta con columnas Método y Transferencia; panel de revisión de incidencia con `dl` en dos columnas; modal de corrección `modal-lg`. La app del mensajero mantiene su ancho máximo actual; el bloque va en fila de tres.
- **Impresión**: reporte semanal con 10 columnas a 11 px en carta vertical.
- Ningún dato se oculta en móvil: las columnas pasan a líneas etiquetadas.

## 10. Decisiones visuales para README

- **Pregunta obligatoria al entregar:** una hoja con «¿Cómo realizó el pago el cliente?» y tres opciones grandes (💵 Efectivo gris, 🏦 Transferencia azul, una parte de cada uno). Sustituye al botón opcional de transferencia.
- **Dos datos, sin estado de pago:** las pantallas muestran solo el método y el estado de la transferencia, junto al estado de siempre de la orden.
- **Sin rojo ni verde:** la transferencia usa índigo (pendiente), cian (confirmada) y gris fuerte (no recibida); el ámbar queda solo para «⚠️ Posible conflicto de pago».
- **Entregadas por entregar en caja:** el mensajero ve en su app las órdenes entregadas hasta que la caja las recibe y el efectivo que debe llevar.
- **Cobrado al cliente:** cada entrega del Historial y de «Mi dinero» muestra Efectivo, Transferencia y Total en texto neutro, y cada pantalla suma esos montos. El Total va en negrita y nunca en verde, para no confundirlo con la ganancia del mensajero.
- **Incidencia de pago:** se revisa en «Pagos por confirmar» con el comprobante y los montos a la vista, y se resuelve con Caso A o Caso B y un motivo.

### 10.1 Textos propuestos para Novedades (HU-8; el frontend los valida con la regla del proyecto)
- Delivery · Nuevo: «Al entregar, indica cómo pagó el cliente: efectivo, transferencia o una parte de cada uno. Dónde: Mis entregas › Por entregar › Entregar.»
- Delivery · Mejorado: «Ya no hay un botón aparte para informar transferencias: se indica al entregar. Dónde: Mis entregas › Por entregar.»
- Delivery · Nuevo: «Ves tus órdenes entregadas hasta que SLS recibe el dinero, y el efectivo que debes llevar. Dónde: Mis entregas › Por entregar › Entregadas por entregar en caja.»
- Delivery · Nuevo (D-11, texto del ADR §10): «Cada entrega muestra cuánto cobraste en efectivo, por transferencia y el total, también sumado. Dónde: Historial y Mi dinero.»
- Interno · Nuevo: «Corrige el método de pago de una orden entregada que aún no se recibió en caja. Dónde: Consulta de entregas › Corregir método.»
- Interno · Nuevo: «Las columnas Método y Transferencia muestran cómo pagó el cliente y si la transferencia se validó. Dónde: Consulta de entregas.»
- Interno · Nuevo: «Si el mensajero reporta efectivo y hay un comprobante pendiente, se abre «Posible conflicto de pago» para revisarlo. Dónde: Pagos por confirmar.»

## 11. Necesidades de datos para el arquitecto (sin contratos)

| Pantalla | Datos |
|---|---|
| Hoja «Entregar» (botón y QR) | Saldo de la orden (total − pago adelantado); cliente, empresa; si hay transferencia previa: monto, si tiene comprobante, si está pendiente o confirmada. Para el QR: estos mismos datos de una orden que no esté en la lista cargada, o una respuesta de «falta el método» que los incluya |
| Entrega (respuesta) | Resultado, código de error (método faltante, monto inválido, orden no válida), método registrado con montos (para el aviso) |
| «Entregadas por entregar en caja» | Órdenes entregadas no recibidas en caja del mensajero: n.º, cliente, saldo, método con montos, estado de la transferencia, incidencia abierta (sí/no), y total de efectivo a entregar calculado en servidor; aviso en vivo cuando cambie la confirmación o se resuelva la incidencia |
| Historial del mensajero (D-11) | Por entrega: saldo, monto cobrado en efectivo, monto cobrado por transferencia, total cobrado, estado de la transferencia (pendiente, confirmada, no recibida o ninguna); para el rango: las tres sumas de las entregas listadas (sin devoluciones). Ya resuelto en ADR E10 |
| «Mi dinero» (D-11) | Para cada bloque (Por cobrar, Falta llevar el dinero, Siguiente cobro, Ganado en la semana) y para la semana (total, cobrado, pendiente): las tres sumas de montos cobrados; por entrega de la semana, los mismos datos que el Historial. Ya resuelto en ADR E11 y E12 |
| Pagos por confirmar | Lo de hoy + origen ampliado (bot, mensajero al entregar, interno con nombre), marca de incidencia, y para la revisión: empresa, mensajero, saldo, elegido en el bot, comprobantes, monto del comprobante, método y monto reportados, fecha y hora de entrega; contador que incluya incidencias |
| Resolver incidencia | Caso (A/B), motivo; respuesta con códigos: ya resuelta, sin permiso, motivo inválido |
| Recibir dinero | Por orden: método con montos, confirmación, incidencia abierta, doble cobro registrado (monto) |
| Consulta de entregas | Por fila: método con montos, confirmación, incidencia abierta; contadores para los filtros; disponibilidad de «Corregir método» y su motivo (incidencia, recibida en caja, transferencia confirmada) |
| Corregir método | Método actual con montos, saldo, nuevo método, monto de transferencia si es mixto, motivo; códigos de error de permiso y de estado cambiado |
| Historial | Eventos nuevos de §4.8 con autor, hora RD, montos antes/después y motivo |
| Cierre de caja | Origen de cada transferencia |

## 12. Trazabilidad

Script: `C:\Users\geboa\.claude\plugins\synced\…\ui-ux-pro-max~g3\.claude\skills\ui-ux-pro-max\scripts\search.py` (intérprete `python`).

| Comando | Resultado usado |
|---|---|
| `search.py "mobile confirmation choice payment" --domain ux` | Confirmación breve tras éxito; `inputmode` decimal en el monto |
| `search.py "color not only indicator" --domain ux` | Icono + texto en todos los chips; contraste ≥ 4.5:1 |
| `search.py "segmented radio touch target" --domain ux` | Objetivos 44–48 px y separación ≥ 8 px entre opciones |
| `search.py "loading button double submit" --domain ux` | Botón deshabilitado con «Entregando…» / «Guardando…» / «Resolviendo…» |
| `search.py "bootstrap modal focus" --stack html-tailwind` | Foco visible con `:focus-visible`, sin quitar outline (stack Bootstrap no existe en el buscador; se aplicó el principio) |

Revisión 2 (D-11): no se ejecutaron búsquedas nuevas; el ajuste aplica decisiones ya tomadas por el dueño y el ADR (§2.7, §2.8, §7.4) con los componentes existentes de la app (`MJ_Monto`, `.mj-gana`, `.mj-totales`, `.mj-eti`, `Mensajero_Pago.htmlChip`) y los principios ya trazados arriba (texto + icono, contraste, reflow sin truncar).

No se ejecutó `--design-system --persist` (ver §7). Stitch: no hay herramientas MCP `stitch` en la sesión ni `UX/Preferencias-Diseno.md` (preferencia = pendiente); no se generaron bocetos. Si el dueño lo quiere, puede obtener su clave en https://stitch.withgoogle.com › Settings › API Keys y añadirla solo en la configuración MCP de usuario (`claude mcp add stitch --transport http https://stitch.googleapis.com/mcp --header "X-Goog-Api-Key: TU-CLAVE" -s user`).

## 13. Preguntas abiertas (la spec no lo define para la interfaz)

- **P-1 Aviso del comprobante en la hoja «Entregar».** Se propone mostrar al mensajero «El cliente envió un comprobante de transferencia por RD$ X. SLS aún no lo valida.» Ayuda a elegir bien, pero podría influir en su respuesta (RN-6/RN-23 dicen que manda lo que observa). ¿Se muestra o no?
- **P-2 Efectivo del doble cobro (Caso B).** RN-32 dice «el efectivo se recibe en caja como hoy», pero HU-9 dice que la orden entra con la transferencia descontada (efectivo exigido RD$ 0.00). ¿Recibir dinero pide ese efectivo al mensajero o solo muestra la línea «Doble cobro registrado»? (El ADR §2.6 ya redactó RN-32: no se recibe en caja.)
- **P-3 Total del mensajero con incidencia abierta.** El mensajero tiene el efectivo en la mano, pero la orden no entra en la recepción. ¿Se suma a «Efectivo que debes entregar en caja» o se muestra aparte como «En revisión por SLS»? ¿Ve el mensajero la marca de incidencia? (la spec no lo incluye en su app; se propone que vea solo «Pendiente de validar»).
- **P-4 Texto de origen «Confirmada por el mensajero al entregar» (HU-3).** Usa la palabra «Confirmada», que es también un valor de confirmación y puede confundir con una transferencia ya validada. Propuesta: «Indicada también por el mensajero al entregar».
- **P-5 Textos y colores aprobados antes.** Cumplir RN-8 y «sin Pago: …» obliga a cambiar «Pago confirmado» (verde, aprobado antes) por «Transferencia confirmada» (cian), y los rojos de «No recibida»/«Confirmación anulada». ¿Se aprueba el cambio en todas las pantallas o solo en las de esta feature?
- **P-6 Botones existentes en rojo/verde.** «Confirmar» (`btn-success`), «No recibida» (`btn-outline-danger`), el contador rojo de «Pagos por confirmar» y los avisos `alert-success` no son botones de la pregunta ni etiquetas; se dejan como están. ¿Se mantienen?
- **P-7 «Ya está pagada» / «Ya pagada» / «Por cobrar».** Existen hoy en la app del mensajero y en Recibir dinero para órdenes sin saldo o con saldo. ¿Cuentan como «Pago: Pagada/Pendiente» prohibido? Se propone mantenerlos porque hablan del saldo de la factura, no del método.
- **P-8 Resolver la incidencia desde Recibir dinero.** Se propone resolver solo desde «Pagos por confirmar» (evita un `<dialog>` sobre el modal de recepción). ¿Es suficiente?
- **P-9 Intentos rechazados en el Historial.** RN-13/HU-6 piden registrar el intento sin permiso; ¿se muestra en el Historial (solo a administradores) o solo queda en la auditoría?
- **P-10 Interno viendo la app de un mensajero** (selector `mjVerMensajero`): ¿puede entregar en su nombre y, por tanto, ve la hoja «Entregar»? Se asume que no cambia lo de hoy.
- **P-11 Entregas «Sin registrar» en el Historial del mensajero (revisión 2).** Siguiendo el ADR §2.8 no se marcan: el bloque muestra los montos deducidos por el servidor (todo efectivo o la transferencia activa). ¿Quiere el dueño una nota `small` como «Cobro anterior a la pregunta de pago» para distinguirlas, o se deja así?
- **P-12 Montos que cambian tras recibir en caja (revisión 2).** Con Caso B o una corrección, el mensajero puede ver primero «Efectivo RD$ 1,200.00» y, tras la recepción, «Transferencia RD$ 1,200.00» (ADR §8). La tarjeta no lo explica para no mostrar la incidencia (D-3). ¿Basta así o se añade una línea neutra «Montos ajustados por SLS al recibir»?

---
Diseño UX listo para el arquitecto
