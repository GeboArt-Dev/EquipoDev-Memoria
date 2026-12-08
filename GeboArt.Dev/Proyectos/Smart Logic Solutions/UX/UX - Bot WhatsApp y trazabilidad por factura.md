---
tipo: ux
proyecto: Smart Logic Solutions
feature: bot-whatsapp-coordinacion-entrega
estado: listo-para-arquitecto
fecha: 2026-12-08
revision: 5
tags: [smart-logic-solutions, ux]
---

# UX - Bot WhatsApp y trazabilidad por factura

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] (**v4.3, APROBADA 08/12/2026**) · Análisis: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Analisis - Modelo de rutas automaticas|Analisis - Modelo de rutas automaticas]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 - Bot WhatsApp coordinacion de entrega]] · Referencia de estilo: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Anticipo en liquidacion|UX - Anticipo en liquidacion]]

> - Lo marcado **[PROPUESTA UX]** no está en la spec y el dueño no lo ha aprobado.
> - Los límites de WhatsApp de este documento están **verificados en la documentación oficial de Meta**. El detalle está en §15.

**Revisión 2 (07/12/2026, decisiones del dueño)**
1. **Botón de ayuda: "Pedir ayuda"**. Es lo que el dueño decidió en el chat, posterior a su nota "Hablar con un agente", y es lo que vale.
2. **`encuesta_nps` es de Marketing**; las plantillas de coordinación siguen siendo de Utilidad (§6.7, E25).
3. **Pantalla de configuración del bot** (§4.5).
4. **Límites verificados** (§15). No queda ningún [CONFIRMAR] sobre límites.
5. **Bot en pausa:** confirmación, ubicación y fecha se anotan igual. Además, el bot **pide los datos que faltan** antes de dar la coordinación por completa (§6.8).
6. **Nombre del cliente obligatorio:** si falta, no se envía el primer contacto. La factura queda marcada **"Datos incompletos"** hasta que el personal interno complete el nombre (§4.2.2, E26, §6.9).
7. **M9b fuera de horario:** "Te contactaremos a partir de las 08:00 AM".
8. **Chips en Asignación:** Could.
9. **Plantillas:** están cargadas y activas en Meta; su texto exacto sigue pendiente. *(Superado en rev. 3: §6.2 y §6.10.)*

**Revisión 3 (07/12/2026, decisiones del dueño):** 4 plantillas reales por ruta del día (`delivery_coordination_route1..4`) en lugar de `coordinacion_entrega`, texto real de la encuesta, "Pedir ayuda" solo en interactivos dentro de la ventana de 24 h, 4 datos obligatorios antes de escribir y cola que caduca a las 48 h. Detalle en §16 y preguntas en §17.

**Revisión 4 (07/12/2026, decisiones del dueño):** el bot elige la ruta del día (primera con inicio a ≥ 60 min), «Reprogramar» ofrece rutas R1–R4, el horario de disponibilidad deja de ser obligatorio, encuesta `nps_post_delivery` con 3 botones. Detalle en §18.

**Revisión 5 (08/12/2026, spec v4.3 APROBADA): cambio de modelo.** El cliente ya no elige ruta: el bot asigna la primera ruta disponible cuando el cliente envía su ubicación (que es la confirmación). Se retiran «Reprogramar», la lista de rutas, M5/M6/M6b/M6c, el chip "Reprogramada", `route1..4` y `next_day`. **La especificación vigente está en §19**; las secciones anteriores llevan un aviso donde quedan superadas. Cambios en §20.

---

## 1. Historias cubiertas

| HU | Prioridad | Dónde se diseña |
|---|---|---|
| HU-01 Primer contacto automático | Must | §3.3, §5 (E03-E07, E26), §6.2 (M0), §6.9, §6.10 |
| HU-02 Conversación de coordinación (MVP) | Must | §6 (copy, datos pendientes y diagrama) |
| HU-03 Pedido de opinión (Marketing) | Must | §6.2 (M11, M12), §6.7, E17, E18, E25 |
| HU-04 Todo saliente ligado a su factura | Must | §5.2 |
| HU-05 Estados del mensaje | Must | §5.3 |
| HU-07 Teléfono, "sin WhatsApp", baja | Must | E05, E07, E16; §4.2 |
| HU-08 Fallos y alertas | Must | E06, E19; §4.4; §4.5.5 |
| HU-09 Ninguna respuesta se pierde | Must | E13, E23, E24 |
| HU-10 Horario de envío y su configuración | Must | E03, E05; **§4.5** |
| **HU-11 Traza cronológica por factura** | **Must** | **§4.1 y §5** |
| P1 Opciones de fecha | Aprobada | §6.4, §4.5.3 |
| P2 Fin de "Pedir ayuda" | Opción recomendada | §4.3 |
| P3 Plantilla recategorizada | Opción recomendada | E05, E19, §4.4, §4.5.5 |
| P4 Quién ve la traza | Todos los internos | §4.1 |

HU-06 no tiene interfaz propia.

## 2. Stack visual: recomendación y justificación
- **Proyecto existente con su propio design system: se respeta y no se añaden librerías** (HV-FE-001, ADR 005).
  - Razor + Bootstrap 5 + jQuery + DataTables + SweetAlert (`swal` v1) + Font Awesome 6.
  - No se proponen FlyonUI, Shadcn ni similares.
- **Traza:** `<ol>` con CSS propio (riel, nodo, tarjeta). No usa DataTables: la traza se lee en secuencia y DataTables encarece pintar 100 elementos de contenido variable.
- **Mapa:** no se embebe. Se muestran las coordenadas y un enlace "Abrir en Google Maps" en una pestaña nueva, para cumplir los 3 s.
- **Configuración:** controles nativos de Bootstrap (`input type="time"`, `form-switch`, `btn-check`).
- **Iconos:** Font Awesome 6 y `fa-brands fa-whatsapp`.
- **Gráficos:** ninguno en el MVP.
- **Modal:** mismo patrón que `HA_Modal_Devoluciones` (`Js/Home_A/Home_Administrativo.js`).
  - `modal-lg modal-dialog-scrollable modal-dialog-centered`, `rounded-4`.
  - Encabezado `bg-light` con etiqueta en mayúsculas y título en negrita.
- **Formulario de configuración:** mismo patrón que `Views/Configuracion/Configuracion.cshtml`.
  - Títulos de sección `h6.text-muted.fw-bold.border-bottom`, etiquetas `form-label small fw-bold`, controles `-sm`.
  - Botón `btn-outline-success fw-bold` con `fa-save` y texto en mayúsculas.
  - Interruptores como los de `Views/Delivery/_Delivery_Modal.cshtml`.

## 3. Flujos de usuario y arquitectura de pantalla

App Shell sin cambios. La entrada es la pestaña "Facturación Entrega Domicilio" → **Consulta** (`_Home_A_Delivery_Consulta.cshtml` + `Js/Home_A/Home_A_F_D_Consulta.js`).

No existe una vista de detalle de factura. La traza se abre en un modal desde la fila, igual que la evidencia de devoluciones.

### 3.1 Despachador: abrir la traza (HU-11)
1. En la Consulta, filtra por fechas o por estado.
2. Pulsa el **número de factura** (ahora es un botón) o **Ver traza** en la columna nueva **WhatsApp**.
3. Se abre el modal (§4.1): primero un esqueleto y luego la lista, en ≤ 3 s.
   - Error: aviso con **Reintentar**.
   - Factura antigua: franja "Historial parcial".
4. Filtra con Todo / Estados / WhatsApp. Escape cierra y el foco vuelve al botón de origen.

### 3.2 Despachador: atender un "Pedir ayuda" (HU-02, P2)
1. Ve el botón rojo **"N cliente(s) piden atención"** o el chip **Pide atención**.
2. Pulsa el botón (la tabla se filtra) o abre la traza.
3. Lee la conversación y la lista **"Datos de entrega"** del resumen (§4.1), que indica qué falta. Contacta al cliente por su cuenta. La pantalla de chat para operadores es Won't.
4. Escribe una nota opcional → **Marcar atención resuelta** → confirmación `swal`.
   - Éxito: la franja desaparece, se registra E15, se quita el chip y baja el contador.
   - Error: "No se pudo marcar la atención como resuelta. Inténtalo de nuevo."
   - Ya resuelta por otro usuario: "Otro usuario ya marcó esta atención como resuelta." y la traza se recarga.
5. Cuando el cliente vuelve a escribir, el bot responde y pide los datos que aún falten (§6.8).

Solo resuelven los usuarios con permiso de asignación de delivery (decisión del dueño).

### 3.3 Personal interno: completar datos antes del primer contacto (Q9, rev. 3)
1. Una factura a la que le falta **alguno de los 3 datos obligatorios** (nombre, dirección y celular válido, §6.9; rev. 4) llega al estado disparador. **No se envía el primer contacto** y queda el chip **Datos incompletos** (E26).
2. El despachador la encuentra con el filtro **Datos incompletos** o por el chip.
3. Abre la traza. La franja ámbar "Faltan datos para iniciar la conversación: {datos que faltan}" ofrece la acción **Completar datos**.
   - Abre la edición de la factura que ya existe o la acción que defina el ADR.
4. Al guardar el último dato que faltaba, se registra E27 "Datos completados por {usuario}". Si aún falta alguno, la franja se actualiza con los que quedan.
   - Si la factura sigue siendo elegible, el primer contacto se envía dentro del horario. Fuera de horario queda en cola (E03).
   - Si mientras tanto pasó a E. CLIENTE, se anuló o se liquidó, el primer contacto ya no se envía (E05 con motivo).

### 3.4 Cliente final (HU-01, HU-02, HU-03)
> **Rev. 5 (spec v4.3):** flujo del cliente sustituido por §19.6 (mensajes) y §19.8 (diagrama). Ya no hay «Reprogramar» ni lista de rutas; la ubicación es la confirmación.

Diagrama en §6.6.
1. Recibe la plantilla de su ruta del día, `delivery_coordination_route{1-4}` (Utilidad, §6.10), con los botones **Confirmar y enviar ubicación** y **Reprogramar**. La plantilla **no** lleva "Pedir ayuda".
2. Respuestas posibles (todas abren la ventana de 24 h):
   - **Confirmar y enviar ubicación** → confirmación (E10) + solicitud de ubicación (M2), o M2b si ya hay ubicación.
   - **Reprogramar** → lista de rutas R1–R4 de hoy y de los próximos días hábiles (M5, §6.4; rev. 4).
   - Texto libre → menú interactivo **Confirmar entrega / Otra fecha u hora / Pedir ayuda** (M1). "Pedir ayuda" solo aparece en estos interactivos.
3. El bot sigue pidiendo lo que falte (confirmación y ubicación) hasta que la coordinación esté **completa** (§6.8).
4. Con "Pedir ayuda", el bot entra en pausa:
   - solo responde a BAJA;
   - la confirmación, la ubicación y la fecha que el cliente envíe **se anotan igual**.
5. BAJA funciona en cualquier momento.
6. En E. CLIENTE recibe la encuesta (Marketing, nombre de plantilla a confirmar; aquí `encuesta_nps`). Responde con un número de 0 a 10 y el bot le pide un comentario opcional (§6.7). Si Meta no la entrega por límite de marketing, queda E25.

### 3.5 Administrador: configurar el bot (HU-10, P3)
1. Consulta → **Bot WhatsApp** (solo administradores) → modal de configuración (§4.5).
2. Cambia lo que necesite → **GUARDAR CONFIGURACIÓN DEL BOT**.
   - Errores: en línea y en un resumen con foco.
   - Concurrencia: aviso con **Recargar**.
3. Éxito: aviso de confirmación, "Última modificación" actualizada y nueva fila en el historial.
4. Plantilla recategorizada: alerta (§4.4) → **Revisar plantillas** → **Reanudar envíos** o dejarla en pausa.

## 4. Pantallas y componentes

Breakpoints de Bootstrap 5: xs < 576, sm ≥ 576, md ≥ 768, lg ≥ 992.

### 4.0 Componentes reutilizables nuevos
| Componente | Uso | Notas |
|---|---|---|
| `Chip de coordinación` (`.wa-chip`) | Tabla y resumen | Píldora con ícono y texto, 8 variantes |
| `Botón Ver traza` | Columna WhatsApp | `btn-outline-primary` 44×44 |
| `Evento de traza` (`.tz-evento`) | Traza | Nodo, tarjeta, autor, hora y cuerpo |
| `Burbuja de mensaje` | Traza | Cliente o bot |
| `Marcas de entrega` | Traza | Enviado · Entregado · Leído · Falló |
| `Lista "Datos de entrega"` | Resumen de la traza | Confirmación, ubicación y fecha, con ✓/✗ y texto |
| `Franja de atención` | Traza | Roja, con nota y resolución |
| `Franja de datos incompletos` | Traza | Ámbar, con "Completar datos" |
| `Franja de historial parcial` | Traza | Gris azulada |
| `Botón de filtro de coordinación` | Consulta | `btn-sm rounded-pill` con contador |
| `Selector de días` (`.wa-dias`) | Configuración | 7 `btn-check` |
| `Fila de franja` | Configuración | Nombre, desde, hasta, quitar |
| `Vista previa de la lista` | Configuración | Imita la lista de WhatsApp |

### 4.1 Modal "Traza de la factura" (HU-11)

`modal-lg modal-dialog-scrollable modal-dialog-centered modal-fullscreen-sm-down`, `rounded-4`, `aria-labelledby`.

```
┌ TRAZA DE LA FACTURA                                                   [X] ┐
│ Factura 000123                                                            │
├───────────────────────────────────────────────────────────────────────────┤
│ RESUMEN (bg-light rounded-3)                                              │
│  Ana Pérez · 809-555-1234 · Tienda X           Estado actual: [ASIGNADA]  │
│  [Pide atención] [Reprogramada: mar 15/12, tarde] [Confirmada]            │
│  Dirección: C/ Primera 12, Naco                                           │
│  Datos de entrega: ✓ Confirmada · ✗ Falta ubicación · Fecha: mar 15/12    │
├───────────────────────────────────────────────────────────────────────────┤
│ ▌(rojo) El cliente pidió ayuda el 14/12 a las 10:32 a. m.                 │
│ ▌El bot no responde automáticamente (salvo BAJA). Lo que el cliente       │
│ ▌envíe para la entrega se sigue anotando. Falta: ubicación.               │
│ ▌Nota (opcional) [________________________]  [✓ Marcar atención resuelta] │
├───────────────────────────────────────────────────────────────────────────┤
│ [Todo 18] [Estados 5] [WhatsApp 13]                 Ir al último evento ↓ │
│ ── Lunes 14/12/2026 ──────────────────────────────────────────────────── │
│ 9:58 a. m.  (●) Factura registrada                         Usuario: jperez│
│ 10:01 a. m. (●) FACTURADA → DESPACHADA                  Mensajero: Luis M.│
│ 10:02 a. m. (●) Primer contacto enviado · ruta 1 (11:30-2:00)         Bot  │
│      │        ✓ Enviado 10:02 · ✓✓ Entregado 10:02 · ✓✓ Leído 10:09        │
│ 10:11 a. m. (●) El cliente escribió                              Cliente  │
│      │        ┌ "Buenas, a qué hora llegan?" ┐                             │
│ 10:11 a. m. (●) El bot envió el menú                                 Bot  │
│      │        [Confirmar entrega] [Otra fecha u hora] [Pedir ayuda]       │
│ 10:32 a. m. (●) Pidió ayuda · bot en pausa                       Cliente  │
└───────────────────────────────────────────────────────────────────────────┘
```

**Orden**
- Cronológico ascendente, con separadores por día (12 px/700 `#4b5563`).
- **"Ir al último evento"** salta al final.
- Los estados de Meta se muestran como marcas (§5.3).
- Los empates se ordenan por el orden de registro.

**Filtros** (`btn-group` con `aria-pressed` y contador; filtran en el cliente)
- **Todo.**
- **Estados:** estados, hitos, atención resuelta y datos completados.
- **WhatsApp:** cliente, bot y Meta.
- Si no hay resultados: "No hay eventos de este tipo en la factura."

**Resumen**
- Cliente (o "**Sin nombre**" en ámbar), celular formateado o "Sin celular", empresa, dirección, badge de estado y chips vigentes.
- Lista **Datos de entrega** (`ul.list-inline x-small`, ícono + texto):
  - "✓ Confirmada" / "✗ Falta confirmación"
  - "✓ Ubicación recibida" / "✗ Falta ubicación"
  - "Fecha: la original" / "Fecha: {día dd/mm}, {franja}"
  - Si confirmación y ubicación están completas: "**Coordinación completa**" en verde.

**Acceso (P4)**
- La traza la ven todos los internos con `FACTURA_DELIVERY_CONSULTAR`.
- Para resolver la atención o completar datos hace falta permiso de asignación de delivery.
  - Sin ese permiso no aparecen la nota ni los botones, y se muestra: "Un despachador debe completar esta acción."

**Sin secretos**
- No se muestran tokens, firmas, `AppSecret` ni el JSON crudo.
- De los errores solo se muestran el código y el texto.
- No se muestran el wamid ni el BSUID. **[PROPUESTA UX]**

### 4.2 Consulta de facturas: vista del despachador

#### 4.2.1 Columna nueva "WhatsApp" (después de "Estado")
- Hasta **2 chips** por prioridad. Si hay más, se muestra "+N", con un `title` y texto `visually-hidden` que enumeran el resto.
- Debajo, el botón **Ver traza** (44×44, `aria-label` "Ver traza de la factura {N}").
- El número de factura pasa a ser `<button class="btn btn-link p-0 fw-bold">`.

#### 4.2.2 Chips (orden de prioridad)
> **Rev. 5 (spec v4.3):** chips sustituidos por los estados de la orden de §19.1. Se retiran "Reprogramada", "Ruta" (5b), "Confirmada" y "Celular inválido". Siguen "Pide atención", "Datos incompletos", "Sin WhatsApp" (ahora con «Completar datos») y "Baja".

Estilo común: `badge rounded-pill border`, 11 px/600, padding 4×8, ícono `aria-hidden` y texto siempre visible.

| # | Chip | Cuándo | Ícono | Texto / fondo / borde | Texto |
|---|---|---|---|---|---|
| 1 | Pide atención | Pulsó "Pedir ayuda" y la atención sigue sin resolver | `fa-headset` | `#b91c1c` / `#fef2f2` / `#fecaca` | "Pide atención" |
| 2 | **Datos incompletos** | Falta nombre, dirección o celular válido; el primer contacto está retenido (rev. 4) | `fa-user-pen` | `#a16207` / `#fefce8` / `#fde68a` | "Datos incompletos" |
| 3 | Sin WhatsApp | Meta respondió 131026 | `fa-phone-slash` | ámbar | "Sin WhatsApp" |
| 4 | ~~Celular inválido o sin celular~~ | **Rev. 3:** se integra en "Datos incompletos" (el celular es dato obligatorio); el `title` del chip 2 dice qué falta | — | — | — |
| 5 | Reprogramada | El cliente eligió otra ruta/fecha vigente | `fa-calendar-days` | `#4338ca` / `#eef2ff` / `#c7d2fe` | "Mar 15/12 · R3" ("Hoy · R3") |
| 5b | **Ruta** (rev. 4, informativo) | Ruta asignada por el bot y aún no reprogramada | `fa-route` | `#1d4ed8` / `#eff6ff` / `#bfdbfe` | "R2 · hoy" / "R1 · mié 16/12" |
| 6 | Ubicación | Hay una ubicación válida anotada | `fa-location-dot` | `#0e7490` / `#ecfeff` / `#a5f3fc` | "Ubicación" |
| 7 | Confirmada | El cliente confirmó | `fa-circle-check` | `#15803d` / `#ecfdf3` / `#bbf7d0` | "Confirmada" |
| 8 | Baja | Hay baja del celular o del BSUID | `fa-bell-slash` | `#4b5563` / `#f3f4f6` / `#e5e7eb` | "Baja" |

- El chip dice **"Pide atención"** aunque el botón del cliente diga "Pedir ayuda": describe lo que tiene que hacer el despachador.
- **Reprogramada vencida:** "Vencida 15/12 · tarde", en ámbar. **[PROPUESTA UX]**
- **Title de "Datos incompletos":** "Falta: {nombre del cliente, dirección, celular válido}. El primer mensaje de WhatsApp no se envía hasta completarlo."
- **Sin chip:** fallos temporales, cola y encuestas no entregadas por límite de marketing.
- **Vista de Asignación (Could, aprobada):** mismos chips de Reprogramada, Ubicación, Confirmada y Datos incompletos.
  - **Rev. 4:** se añade la **ruta** como chip "Ruta" (o columna informativa "Ruta" con "R2 · hoy" / "R3 · 16/12"), de solo lectura, para que el despachador la respete. **No hay selector de ruta en Asignación**: el despachador no la marca. Si el cliente reprogramó, se muestra la ruta elegida por el cliente (chip Reprogramada).

#### 4.2.3 Filtros y accesos
> **Rev. 5 (spec v4.3):** filtros de coordinación sustituidos por §19.2; se añade el acceso a "Listas por ruta" (§19.3). Los botones a) y c) siguen igual.

**a) Botón "piden atención"**
- `btn btn-danger btn-sm w-100 fw-bold shadow-sm`, `fa-headset`, texto "**{N}** cliente(s) piden atención".
- Va en la columna de devoluciones por revisar; si hay ambos, se apilan.
- Solo aparece si N > 0. El conteo es global, filtra la tabla al pulsarlo y lleva `role="status"`.

**b) Filtros de coordinación**
```
Coordinación WhatsApp:  (Todas) (Pide atención 3) (Datos incompletos 1) (Sin WhatsApp 2) (Falta ubicación 6) (Reprogramadas 4) (Confirmadas 11) (Con ubicación 9) (Bajas 1)
```
- Estilo `btn btn-sm rounded-pill btn-outline-secondary`; el activo es `btn-secondary` con `aria-pressed="true"`.
- Selección única, combinable con fechas y estado.
- Los contadores corresponden al resultado cargado. Con 0, el botón se ve atenuado pero sigue operable.
- **"Falta ubicación"** reúne las facturas activas que ya tienen primer contacto y no tienen ubicación (datos pendientes, §6.8).
- Vacío: "No hay facturas con «{filtro}» en este rango de fechas."
- En xs, la fila se desplaza en horizontal.

**c) Botón "Bot WhatsApp"** (solo administradores)
- `btn btn-sm btn-outline-secondary rounded-pill fw-bold` con `fa-brands fa-whatsapp`. Abre §4.5.
- Junto al botón, el indicador "Envío automático: activo" (`#15803d`) o "apagado" (`#4b5563`).

#### 4.2.4 Observación para el dev
Al arreglo `labels` de `createdRow` en `Home_A_F_D_Consulta.js` le falta "DELIVERY". Conviene corregirlo junto con la columna nueva (ADR 005, F1).

### 4.3 Franja de atención y "Marcar atención resuelta" (P2)
- **Contenedor:** `alert` con fondo `#fef2f2`, borde izquierdo de 4 px `#b91c1c`, `fa-headset`, `role="region"` y `aria-label="Atención pendiente"`.
- **Título** (14 px/700 `#991b1b`): "El cliente pidió ayuda".
- **Texto** (13 px `#374151`): "Lo pidió el {dd/mm/aaaa} a las {hora}. El bot no responde automáticamente (salvo BAJA) hasta que marques la atención como resuelta. Si el cliente envía la confirmación, su ubicación o una fecha, se anotan igual en la factura."
  - Si faltan datos, se añade "**Falta: {ubicación / confirmación}.**", para pedirlo en la llamada.
- **Nota:** `textarea` de 2 filas, máximo 500 caracteres, con `<label>` y contador.
- **Botón:** `btn btn-success rounded-pill fw-bold` (≥ 44 px), "Marcar atención resuelta".
- **Confirmación** `swal`:
  - Título: "¿Marcar la atención como resuelta?"
  - Texto: "El bot volverá a responder automáticamente al cliente de la factura {N} la próxima vez que escriba y le pedirá los datos que falten. Al cliente no se le envía ningún mensaje ahora."
  - Botones: "Sí, marcar resuelta" / "Cancelar". **[PROPUESTA UX]**
- **Éxito:** `Global.notificar_succes("Atención resuelta", "El bot vuelve a responder en la factura {N}.")`.

### 4.3b Franja de datos incompletos (Q9)
- **Contenedor:** `alert` con fondo `#fefce8`, borde izquierdo de 4 px `#a16207`, `fa-user-pen` y `role="region"`.
- **Título** (14 px/700 `#854d0e`): "Faltan datos para iniciar la conversación".
- **Texto** (13 px `#374151`): "A esta factura le falta: {lista de datos}. El primer mensaje de WhatsApp está retenido y se enviará cuando se completen todos (dentro del horario de envío)." Si el celular existe pero no es válido: "Celular no válido ({valor})".
- **Botón:** **Completar datos** (`btn btn-warning rounded-pill fw-bold text-dark`, ≥ 44 px, `fa-pen`).
  - Abre la edición de la factura con el foco en el primer campo que falte (Cliente, Dirección o Celular).
  - El destino exacto lo define el ADR.
  - Al volver, la traza se recarga.
- **Al completar:** la franja desaparece y se registra E27.

### 4.4 Alerta de plantilla recategorizada (HU-08, P3), solo administradores
`alert alert-warning` fija arriba de la Consulta, con `role="alert"` la primera vez que se pinta.

- **Cambio consumado:** "**Meta cambió la categoría de la plantilla `{plantilla}`** de {anterior} a {nueva} el {dd/mm/aaaa}. Los envíos de esa plantilla están en pausa y quedan en la traza como omitidos hasta que se decida qué hacer." + **Revisar plantillas**. **[PROPUESTA UX]**
- **Cambio anunciado:** "Meta recategorizará la plantilla `{plantilla}` a {categoría} el {dd/mm/aaaa}. Todavía se envía con normalidad."
- **Categorías esperadas:** `delivery_coordination_route1` a `route4` = **Utilidad**; encuesta (`encuesta_nps`, nombre a confirmar) = **Marketing**. Solo se alerta cuando la categoría no coincide.

### 4.5 Configuración del bot de WhatsApp (nueva, solo administradores)
> **Rev. 5 (spec v4.3):** horario, días y franjas se sustituyen por la ventana, las salidas R1–R4, el margen de envío, el corte y el plazo (§19.4), y se añade la pantalla de feriados (§19.5). Interruptor, plantillas e historial siguen, con las plantillas T1–T3 y `nps_post_delivery`.


**Ubicación**
- Modal `_WA_Config_Modal` (ADR 005 §2.4).
- Se abre desde "Bot WhatsApp" (§4.2.3 c) y desde la alerta (§4.4).
- Clases: `modal-lg modal-dialog-scrollable modal-dialog-centered modal-fullscreen-sm-down`, `rounded-4`.
- El interior sigue la anatomía de `Configuracion.cshtml`.

**Permisos (recomendado):** solo administradores (`EsAdministrador()`, ADR 005 §9.1). Para los demás, el botón no se renderiza y el servidor rechaza.

```
┌ CONFIGURACIÓN                                                        [X] ┐
│ Bot de WhatsApp                                                           │
├───────────────────────────────────────────────────────────────────────────┤
│ ESTADO DEL BOT ────────────────────────────────────────────────────────── │
│ [●══] Envío automático de mensajes                                        │
│       Primer contacto al salir el pedido y pedido de opinión al entregar. │
│ (i) Conexión con WhatsApp en el servidor: Activa                          │
│ HORARIO DE ENVÍO Y DE ATENCIÓN ────────────────────────────────────────── │
│ Desde [08:00]  Hasta [20:00]   Días [Lu][Ma][Mi][Ju][Vi][Sá][ Do ]        │
│ OPCIONES DE FECHA PARA EL CLIENTE ─────────────────────────────────────── │
│ Días de entrega [Lu][Ma][Mi][Ju][Vi][Sá][ Do ]   Días a ofrecer [3 ▼]     │
│ Franjas: [mañana] [08:00] [12:00] (quitar)                                │
│          [tarde ] [12:00] [18:00] (quitar)   [+ Agregar franja]           │
│ Vista previa: Miércoles 16/12, mañana · Entre 8:00 y 12:00 …              │
│ ▸ Opciones avanzadas                                                      │
│ PLANTILLAS ────────────────────────────────────────────────────────────── │
│ delivery_coordination_route1  Utilidad / Utilidad   [Activa]              │
│ … route2, route3, route4      Utilidad / Utilidad   [Activa]              │
│ encuesta_nps (a confirmar)    Marketing / Marketing [Activa]              │
│ HISTORIAL DE CAMBIOS ──────────────────────────────────────────────────── │
├───────────────────────────────────────────────────────────────────────────┤
│ Última modificación: jperez · 07/12/2026 4:15 p. m.                       │
│                          [Cancelar]  [GUARDAR CONFIGURACIÓN DEL BOT]      │
└───────────────────────────────────────────────────────────────────────────┘
```

#### 4.5.1 Estado del bot
- **Interruptor "Envío automático de mensajes"** (`ENCOLAR_ACTIVO`): `form-switch` con `role="switch"`. Se aplica al guardar, con confirmación `swal` (warning).
  - **Encender:**
    - Título: "¿Encender el envío automático?"
    - Texto: "Cada plantilla enviada tiene costo en Meta. Solo recibirán mensajes las facturas que cambien de estado a partir de ahora; las que ya están en DESPACHADA o PENDIENTE no recibirán nada." **[PROPUESTA UX]**
  - **Apagar:**
    - Título: "¿Apagar el envío automático?"
    - Texto: "Las facturas que cambien de estado desde ahora no recibirán mensajes automáticos. El bot seguirá respondiendo a los clientes que escriban." **[PROPUESTA UX]**
    - Cola (decisión del dueño, rev. 3): **se conserva**. Al volver a encender, se envía lo que siga elegible; lo que lleve **más de 48 h en cola caduca** (E05 "caducó en cola"). Texto añadido al aviso: "Los mensajes que ya esperan en cola se conservan; los que superen 48 h de espera no se enviarán." **[PROPUESTA UX]**
- **"Conexión con WhatsApp en el servidor"** (solo lectura, `WhatsApp_Bot_Activo` de `Web.config`): "Activa" o "Apagada".
  - Si está apagada: "No se envía nada a Meta aunque el envío automático esté encendido. Se cambia en la configuración del servidor."

#### 4.5.2 Horario de envío y de atención (D11, HU-10)
> **Rev. 5 (spec v4.3):** superado por §19.4 (08:00 a 17:55, los 7 días salvo feriados).

El dueño confirmó que el horario de atención es el mismo que el de envío. M9b lo usa.

- **Desde / Hasta:** `input type="time"`, `step="900"`. Por defecto, 08:00 y 20:00.
- **Días:** `fieldset`/`legend` "Días de envío y atención", con 7 `btn-check`. Etiqueta visible "Lu…Do" y `aria-label` con el nombre completo. Por defecto, de lunes a sábado.
- **Resumen en vivo** (`aria-live="polite"`): "Los mensajes automáticos salen de {lunes a sábado}, de {8:00 a. m.} a {8:00 p. m.}. Fuera de ese horario esperan en cola. Las respuestas a los clientes son inmediatas a cualquier hora; si piden ayuda fuera de este horario, se les dice que los contactaremos a partir de las {08:00 AM}."

#### 4.5.3 Opciones de fecha para el cliente (D20, P1)
> **Rev. 5 (spec v4.3):** **retirado**. El cliente no elige fecha ni ruta (D20 retirada).

> **Rev. 4:** las "franjas" pasan a ser las **4 rutas del día**, con nombre fijo R1–R4 y horas configurables: inicio por defecto R1 11:30 · R2 14:00 · R3 16:00 · R4 18:00; fin por defecto 2:00 PM · 5:00 PM · 7:00 PM · 9:00 PM (las de las plantillas). Desaparecen "+ Agregar franja", "Quitar" y el nombre editable. Se muestra, en solo lectura, "Margen mínimo: 60 min antes del inicio de la ruta" y "Ninguna ruta antes de las 08:00". Validación nueva: inicio ≥ 08:00 y R1 < R2 < R3 < R4. Lo que sigue en este apartado queda como referencia de la rev. 2.
- **Días de entrega:** selector de días con `legend` "Días hábiles de entrega".
- **Días a ofrecer:** de 1 a 5 (por defecto, 3).
- **Franjas:** de 1 a 4.
  - **Nombre:** ≤ 7 caracteres en minúscula. Así "Miércoles 16/12, {nombre}" no pasa de 24.
  - **Desde / Hasta.**
  - **Quitar:** 44×44, `aria-label` "Quitar franja {nombre}".
  - **"+ Agregar franja":** se deshabilita al llegar a 4.
- **Vista previa** (Should, **[PROPUESTA UX]**): "Así verá la lista un cliente que pida otra fecha ahora ({día} {hora})".
- **Aviso fijo:** "Si un cliente elige una opción de una lista enviada antes del cambio y ya no es válida, el bot le mostrará la lista actualizada."

#### 4.5.4 Opciones avanzadas (`collapse`)
- **Intervalo mínimo entre menús:** de 5 a 240 min (por defecto, 30).
  - Ayuda: "Si el cliente escribe varias veces seguidas, el bot no repite el menú antes de este tiempo."
- **Reintento ante error temporal:** solo lectura, "5 min (1 reintento)" (D19). **[PROPUESTA UX]**

#### 4.5.5 Plantillas (D6, P3)
> **Rev. 5 (spec v4.3):** las filas pasan a ser T1 `delivery_coordination_first`, T2 `delivery_coordination_reminder`, T3 `delivery_coordination_last_notice` (Utilidad) y `nps_post_delivery` (Marketing).

| Columna | Contenido |
|---|---|
| Plantilla | `delivery_coordination_route1`…`route4` "Primer contacto · ruta N" (4 filas) / `encuesta_nps` "Pedido de opinión" (nombre a confirmar) |
| Categoría esperada | "Utilidad" / "Marketing" |
| Categoría actual | La que informa Meta. Si no coincide: ámbar + `fa-triangle-exclamation` |
| Estado | **Activa** · **En pausa por recategorización** · **Cambio anunciado para dd/mm** · **En pausa manual** |
| Última decisión | "{usuario} · {dd/mm/aaaa hh:mm}" o "—" |
| Acción | **Reanudar envíos** si está en pausa · **Pausar** si está activa (**[PROPUESTA UX]**, requiere un endpoint nuevo; pregunta C) |

- **Reanudar:** confirmación "¿Reanudar los envíos de {plantilla}?", con el texto: "Meta clasificó esta plantilla como {categoría actual}. Si reanudas, los envíos se cobran y se limitan como {categoría actual}, y las facturas que esperan este mensaje lo recibirán en el próximo horario de envío." **[PROPUESTA UX]**
- **Pausar:** confirmación con el texto "Mientras esté en pausa, los envíos de esta plantilla quedan en la traza como omitidos." **[PROPUESTA UX]**
- Ambas acciones se aplican al instante y quedan en el historial.

#### 4.5.6 Historial de cambios (auditoría, HU-10)
- DataTable compacta de 10 filas, con el cambio más reciente primero.
- Columnas: **Fecha y hora**, **Usuario** y **Cambio** ("{Campo}: {antes} → {después}"). Ejemplos:
  - "Horario: 8:00-20:00 → 7:00-19:00"
  - "Envío automático: apagado → encendido"
  - "Plantilla encuesta_nps: reanudada"
- Vacío: "Todavía no hay cambios registrados."
- Pie: "Última modificación: {usuario} · {dd/mm/aaaa h:mm a. m.}".

#### 4.5.7 Validaciones
Se muestran en línea y en un resumen `role="alert"` que recibe el foco.

| Campo | Regla | Mensaje **[PROPUESTA UX]** |
|---|---|---|
| Desde / Hasta | Obligatorios; Desde < Hasta | "Escribe la hora de inicio." · "Escribe la hora de fin." · "La hora de inicio debe ser anterior a la de fin." |
| Días de envío | ≥ 1 | "Elige al menos un día de envío." |
| Días de entrega | ≥ 1 | "Elige al menos un día de entrega." |
| Nombre de franja | 1 a 7 letras, sin repetir | "Escribe el nombre de la franja." · "El nombre admite como máximo 7 caracteres." · "Ya hay una franja con ese nombre." |
| Horas de franja | Desde < Hasta, sin solaparse | "La hora de inicio debe ser anterior a la de fin." · "Esta franja se cruza con «{otra}»." |
| Franjas | 1 a 4 | "Agrega al menos una franja." |
| Días × franjas | ≤ 10 (filas de la lista, §15) | "Con {n} franjas puedes ofrecer como máximo {⌊10/n⌋} días: WhatsApp admite hasta 10 opciones en la lista." |
| Intervalo | Entero de 5 a 240 | "Escribe un número de minutos entre 5 y 240." |

- **Aviso ámbar (no bloquea):** "Revisa: hay franjas de entrega fuera del horario de envío."
- **Guardar:** deshabilitado sin cambios. Mientras guarda: "Guardando…".
- **Salir sin guardar:** "¿Descartar los cambios?".
- **Concurrencia:** "Otro administrador cambió la configuración ({usuario}, {dd/mm hh:mm}). No se guardó nada. Recarga para ver los valores actuales." + **Recargar**.
- **Éxito:** "Configuración guardada. Los próximos envíos usan la nueva configuración."

## 5. Especificación de componentes ricos: la traza

### 5.1 Anatomía de un evento
- **Hora:** columna de 78 px, 12 px/600 `#4b5563`, en el formato de hora del sistema, dentro de `<time datetime>`.
- **Riel:** 2 px `#e5e7eb`, decorativo.
- **Nodo:** círculo de 32×32 con borde de 2 px del color de su familia. Los hitos llevan borde discontinuo.
- **Tarjeta:**
  - Título: 14 px/600 `#1f2937`.
  - Chip de autor:
    - `fa-user` Usuario
    - `fa-motorcycle` Mensajero
    - `fa-user-tag` Cliente
    - `fa-robot` Bot
    - `fa-brands fa-whatsapp` Meta
    - `fa-gear` Sistema
- **Burbujas:**
  - Cliente: `#f3f4f6`.
  - Bot: `#f0fdfa` con borde `#99f6e4`.
  - Texto escapado con `HE_Esc`; más de 280 caracteres se recortan con "Ver más".
- **Etiquetas:** "Bot en pausa · anotado", "Bot en pausa", "Factura no activa · no se anotó", "Reemplazada".

### 5.2 Catálogo de eventos
> **Rev. 5 (spec v4.3):** se añaden E29–E41 (§19.7). Se retiran E12 (fecha elegida), E28 (coordinación completa, ahora E30 "ruta asignada") y E03b (ahora E40). E10 se integra en E11: la ubicación válida es la confirmación.


| Familia | Texto | Fondo | Uso |
|---|---|---|---|
| Azul | `#1d4ed8` | `#eff6ff` | Estados, hitos, datos completados |
| Teal | `#0f766e` | `#f0fdfa` | Plantillas y bot |
| Gris | `#4b5563` | `#f3f4f6` | Cliente, cola, baja, encuesta |
| Verde | `#15803d` | `#ecfdf3` | Confirmación, atención resuelta, coordinación completa |
| Cian | `#0e7490` | `#ecfeff` | Ubicación |
| Índigo | `#4338ca` | `#eef2ff` | Fecha u hora |
| Ámbar | `#a16207` | `#fefce8` | Omitido, sin WhatsApp, inválido, datos incompletos, recategorizada, límite de marketing |
| Rojo | `#b91c1c` | `#fef2f2` | Pide atención, fallido |

| Código | Evento | Título exacto | Ícono | Familia | Autor | Detalle |
|---|---|---|---|---|---|---|
| E01 | Cambio de estado | "{DE} → {A}" | `fa-arrow-right-arrow-left` | Azul | Usuario o Mensajero | "Devolución aceptada" |
| E02 | Factura registrada | "Factura registrada (FACTURADA)" | `fa-file-invoice` | Azul | Usuario o Empresa (API) | — |
| E03 | Envío en cola | "Primer contacto en espera: fuera del horario de envío" / "Pedido de opinión en espera: fuera del horario de envío" | `fa-hourglass-half` | Gris | Sistema | "Se enviará al abrir el horario: {día dd/mm} a las {8:00}." |
| E03b | Primer contacto programado para otro día (rev. 4, P-R4-1) | "Primer contacto programado para el {DD/MM} 08:00 · ruta 1" | `fa-calendar-check` | Gris | Sistema | "Hoy no queda ninguna ruta a 60 min o más. Se enviará la plantilla de la ruta 1 la mañana de la entrega, desde las 08:00 y como tarde a las 10:30." |
| E04 | Plantilla de coordinación enviada | "Primer contacto enviado · ruta {N} ({franja de la ruta})" (plantilla `delivery_coordination_route{N}`) | `fa-brands fa-whatsapp` | Teal | Bot | Variables, marcas y "Ruta elegida por el bot: R{N} del {hoy / día dd/mm} (primera con inicio a ≥ 60 min)" (rev. 4). Si viene de E03b: "Enviado el día de la entrega (programado para el {DD/MM} 08:00)" |
| E05 | Envío omitido | "Envío omitido: {motivo}" | `fa-ban` | Ámbar | Sistema | "sin celular" · "celular inválido ({valor})" · "cliente dado de baja" · "factura anulada mientras esperaba" · "la factura pasó a E. CLIENTE mientras esperaba" · "factura liquidada" · "plantilla en pausa por recategorización" · "plantilla en pausa" · "envío automático apagado" · "caducó en cola (más de 48 h)" (rev. 3) · "faltan datos (nombre del cliente)" (solo para el pedido de opinión) · "sin ruta del día" (rev. 3, si no se puede elegir plantilla, §6.10) |
| E06 | Envío fallido | "Envío fallido · {plantilla o mensaje}" | `fa-circle-exclamation` | Rojo | Meta | "Código {n}: {texto}". Reintento a los 5 min / "Falló también el reintento." |
| E07 | Sin WhatsApp | "El número no tiene WhatsApp o no puede recibir mensajes" | `fa-phone-slash` | Ámbar | Meta | "Meta respondió 131026. Contacta al cliente por teléfono." |
| E08 | Mensaje del bot | "El bot envió el menú" · "pidió la ubicación" · "pidió la confirmación" · "ofreció fechas" · "confirmó la nueva fecha" · "confirmó la baja" · "avisó que una persona contactará" · "agradeció la opinión" · "avisó que el pedido está cerrado" | `fa-robot` | Teal | Bot | Burbuja y marcas |
| E09 | Botón pulsado | "El cliente pulsó «{texto}»" | `fa-hand-pointer` | Gris | Cliente | Solo si no genera otro evento. Rev. 3: «Reprogramar» de la plantilla se registra como E09 + M5 |
| E10 | Entrega confirmada | "El cliente confirmó la entrega" | `fa-circle-check` | Verde | Cliente | Origen: botón «Confirmar y enviar ubicación» de la plantilla, menú, o fecha elegida + demás datos (rev. 3, §6.8). Se registra una vez |
| E11 | Ubicación recibida | "Ubicación recibida" | `fa-location-dot` | Cian | Cliente | Coordenadas, **Abrir en Google Maps** (pestaña nueva) y **Copiar coordenadas** |
| E11b | Ubicación no válida | "Ubicación no válida: no se anotó" | `fa-location-crosshairs` | Ámbar | Cliente | "El bot la pidió de nuevo." / "No se volvió a pedir." |
| E12 | Fecha u hora elegida | "Nueva fecha de entrega: {martes 15/12/2026}, {tarde (12:00 a 18:00)}" | `fa-calendar-days` | Índigo | Cliente | La anterior queda como "Reemplazada" |
| E13 | Texto del cliente | "El cliente escribió" | `fa-comment` | Gris | Cliente | "Sin respuesta automática (menú enviado hace menos de {30} min)" |
| E14 | Pide atención | "Pidió ayuda · bot en pausa" | `fa-headset` | Rojo | Cliente | "Pulsó «Pedir ayuda»" |
| E15 | Atención resuelta | "Atención resuelta · el bot vuelve a responder" | `fa-check-double` | Verde | Usuario | Nota |
| E16 | Baja | "El cliente pidió la baja ({BAJA, STOP o botón de baja})" | `fa-bell-slash` | Gris | Cliente | "No se le enviarán más plantillas a este número." |
| E17 | Pedido de opinión enviado | "Pedido de opinión enviado · encuesta (Marketing)" | `fa-star` | Teal | Bot | Marcas |
| E18 | Opinión del cliente | "El cliente respondió la encuesta: {categoría}" · "Comentario de la encuesta" | `fa-star-half-stroke` | Gris | Cliente | Rev. 4: se guarda la **categoría** del botón (0–6 Necesitamos mejorar · 7–8 Bueno · 9–10 Excelente); con texto libre, el número 0–10 y su categoría |
| E19 | Plantilla recategorizada | "Meta recategorizó la plantilla {plantilla}: {anterior} → {nueva}" | `fa-tags` | Ámbar | Meta | Va junto a su E05 |
| E21 | Hito histórico | "Recogida en el comercio" · "Despacho" · "Recepción en oficina" · "Asignada a {mensajero}" · "Recibida (cierre)" · "Último estado: {estado}" | `fa-flag` | Azul (borde discontinuo) | Si se conoce | "Hito"; "Hora no registrada" |
| E23 | Mensaje en factura no activa | "El cliente escribió" | `fa-comment` | Gris | Cliente | "Factura no activa · no se anotó" |
| E24 | Mensaje con el bot en pausa | Confirmación, ubicación y fecha usan los títulos de E10, E11 y E12; el texto y los botones, los de E09 y E13 | igual | La de su tipo | Cliente | **Confirmación, ubicación y fecha válidas se anotan** ("Bot en pausa · anotado"). Sin respuesta automática |
| **E25** | Pedido de opinión no entregado por límite de marketing | "Pedido de opinión no entregado: límite de mensajes de marketing" | `fa-filter-circle-xmark` | Ámbar | Meta | "Meta no entregó el mensaje para limitar los mensajes de marketing que recibe este cliente (código {n}: {texto}). No se reintenta y no afecta la entrega." |
| **E26** | Primer contacto retenido por datos incompletos | "Primer contacto en espera: **Datos incompletos** (falta: {datos})" | `fa-user-pen` | Ámbar | Sistema | "Se enviará cuando el personal interno complete los datos." + chip y franja §4.3b |
| **E27** | Datos completados | "Datos completados: {datos}" | `fa-user-check` | Azul | Usuario | "{campo}: {vacío} → {valor}" por campo. Le sigue E04 o E03 |
| **E28** | Coordinación completa | "Coordinación completa: confirmada y con ubicación" | `fa-clipboard-check` | Verde | Sistema | Se registra una vez, cuando se cumplen los dos datos (§6.8) |

No hay E20 ni E22.

### 5.3 Marcas de entrega (HU-05, D15)
- Formato:
  - `fa-check` "Enviado 10:02 a. m."
  - `fa-check-double` "Entregado 10:02 a. m."
  - `fa-check-double` `#1d4ed8` "Leído 10:09 a. m."
  - `fa-circle-exclamation` "Falló · código {n}: {texto}"
- Se muestra el estado más avanzado, con la hora de cada paso.
- Fallo tardío: línea ámbar "Meta informó un fallo después de entregado ({código}). No cambia el estado del mensaje."
- Límite de marketing: no se marca aquí; va como E25.

### 5.4 Historial parcial
- Franja `#f1f5f9`: "**Historial parcial**. Esta factura es anterior al registro completo de la traza. Solo se muestran los hitos guardados en la factura; puede haber cambios de estado intermedios que no aparecen." **[PROPUESTA UX]**

### 5.5 Rendimiento (≤ 3 s con 100 eventos)
- Una petición y un solo pintado. Sin DataTables, mapa ni fuentes nuevas.
- Esqueleto que aparece a los 150 ms.
- Si hay más de 200 eventos: se cargan los 200 más recientes y el botón "Cargar eventos anteriores". **[PROPUESTA UX]**

## 6. Conversación del bot en WhatsApp (MVP)
> **Rev. 5 (spec v4.3):** el catálogo vigente de mensajes está en §19.6 y el diagrama en §19.8. Trato de **"usted"** y marca **"Smart Logistic Solution"**. Línea de baja: "Responda BAJA si no desea recibir más mensajes" (47 caracteres). Lo que sigue en §6.1–§6.10 queda como historial de las rev. 2–4, salvo §6.7 (encuesta), §6.9 (datos obligatorios) y M9/M9b/M10/M13, que siguen vigentes con el texto en "usted" de §19.6.


### 6.1 Principios de redacción
- Tuteo, cálido, breve y profesional. Sin emojis ni ofertas en los mensajes del bot. Las plantillas aprobadas por el dueño (con emojis y "usted" en la ruta 1) se usan tal cual (rev. 3).
- {cliente} siempre tiene valor: si falta el nombre, no se inicia la conversación (§6.9).
- **"Pedir ayuda" solo va en los mensajes interactivos que el bot envía dentro de la ventana de 24 h** (M1, M1b, M2b, M3, M3c, M6). No está en las plantillas ni en las solicitudes de ubicación, listas o textos (rev. 3).
- **Línea de baja:** "Responde BAJA si no quieres recibir más mensajes" (48 caracteres).
  - Va en el **pie** de los mensajes con botones y con lista.
  - Va en el **cuerpo** del texto y de la solicitud de ubicación.
  - No llevan línea de baja M9, M9b, M10 ni M12.

### 6.2 Catálogo de mensajes

Variables: {cliente} = nombre de pila · {empresa} · {fecha} = "martes 15/12" · {franja} = "entre 12:00 y 18:00" · {apertura} = hora de apertura del horario (por defecto, "08:00 AM").

| Código | Tipo | Cuándo | Copy exacto |
|---|---|---|---|
| **M0** | Plantilla `delivery_coordination_route{1-4}` (**Utilidad**), una por ruta del día (§6.10) | HU-01, con los 4 datos obligatorios | **Encabezado:** "Hola {{customer_name}}, somos Smart Logistic Solution." · **Cuerpo:** el de su ruta (§6.10) con {{company_name}} · **Botones de respuesta rápida:** "Confirmar y enviar ubicación" / "Reprogramar". Parámetros con nombre. Sustituye a `coordinacion_entrega` |
| **M0-a** | Respuesta a «Confirmar y enviar ubicación» | Pulsa el botón de la plantilla | E10 + **M2** (sin ubicación) o **M2b** (ya hay ubicación) |
| **M0-b** | Respuesta a «Reprogramar» | Pulsa el botón de la plantilla | E09 + **M5** (lista de rutas R1–R4 por día, §6.4; rev. 4) |
| **M1** | Botones | Primer menú | **Cuerpo:** "Hola, {cliente}. Soy el asistente de entregas de Smart Logic Solutions. Tu pedido de {empresa} está listo para salir. ¿Cómo quieres coordinar la entrega?" · **Pie:** "Responde BAJA si no quieres recibir más mensajes" · **Botones:** "Confirmar entrega" / "Otra fecha u hora" / "Pedir ayuda" |
| **M1b** | Botones | Texto libre posterior (máx. 1 por intervalo) | **Cuerpo:** "Gracias, {cliente}. Guardamos tu mensaje en tu pedido. Para coordinar la entrega, elige una opción:" · mismo pie · **Botones:** "Confirmar entrega" / "Otra fecha u hora" / "Pedir ayuda" |
| **M2** | Solicitud de ubicación | Confirma y no hay ubicación | **Cuerpo:** "Gracias, {cliente}. Tu entrega quedó confirmada.\n\nPara que el mensajero llegue sin problemas, comparte tu ubicación con el botón de abajo. Si necesitas otra fecha u hora o la ayuda de una persona, escríbenos aquí.\n\nResponde BAJA si no quieres recibir más mensajes" |
| **M2b** | Botones | Confirma y ya hay ubicación (coordinación completa) | **Cuerpo:** "Tu entrega ya está confirmada y tenemos tu ubicación. Si necesitas algo más, elige una opción:" · **Pie:** línea de baja · **Botones:** "Otra fecha u hora" / "Pedir ayuda" (aprobado) |
| **M2c** | Solicitud de ubicación | Recordatorio de dato pendiente: el cliente escribe o vuelve de la pausa y aún falta la ubicación (respeta el intervalo del menú) | **Cuerpo:** "Gracias, {cliente}. Para completar la coordinación de tu entrega solo nos falta tu ubicación. Compártela con el botón de abajo.\n\nResponde BAJA si no quieres recibir más mensajes" **[PROPUESTA UX]** |
| **M3** | Botones | Ubicación válida y ya confirmada | **Cuerpo:** "Recibimos tu ubicación, {cliente}. Se la pasamos al mensajero. Tu entrega está coordinada. Si necesitas otra fecha u hora o la ayuda de una persona, elige una opción." · **Pie:** línea de baja · **Botones:** "Otra fecha u hora" / "Pedir ayuda" |
| **M3c** | Botones | Ubicación válida, aún sin confirmar | **Cuerpo:** "Recibimos tu ubicación, {cliente}. ¿Confirmas que podemos entregarte tu pedido?" · **Pie:** línea de baja · **Botones:** "Confirmar entrega" / "Otra fecha u hora" / "Pedir ayuda" **[PROPUESTA UX]** |
| **M4** | Solicitud de ubicación | Primera ubicación no válida | **Cuerpo:** "No pudimos leer esa ubicación. ¿Puedes enviarla de nuevo con el botón de abajo?\n\nResponde BAJA si no quieres recibir más mensajes" |
| **M5** | Lista | "Otra fecha u hora" o «Reprogramar» | **Cuerpo (rev. 4):** "Elige el día y la ruta de entrega que mejor te convengan para recibir tu pedido." **[PROPUESTA UX]** · **Pie:** línea de baja · **Botón:** "Ver fechas" · **Sección:** "Fechas disponibles" · **Filas:** §6.4 |
| **M5b** | Lista | Fila que ya no es válida | **Cuerpo:** "Esa opción ya no está disponible. Elige otra, por favor." + lista recalculada (aprobado) |
| **M6** | Botones | Fila válida y ya hay ubicación (cuenta como confirmación) | **Cuerpo:** "Listo, coordinamos tu entrega para el {fecha}, ruta {N} ({franja}).\n\nSi necesitas cambiarla otra vez o la ayuda de una persona, elige una opción." · **Pie:** línea de baja · **Botones:** "Otra fecha u hora" / "Pedir ayuda" |
| **M6c** | Texto | Rev. 4 (P-R4-1): el cliente reprograma a **otro día** | Se envía en ese momento, antes de M6/M6b: "Perfecto, {cliente}. Tu entrega queda para el {día dd/mm}, ruta {N} ({franja})." **[PROPUESTA UX]** (con M6/M6b puede fundirse en un solo mensaje; lo decide el ADR) |
| **M6b** | Solicitud de ubicación | Fila válida y aún falta la ubicación (aún no confirma) | **Cuerpo:** "Anotamos tu entrega para el {fecha}, ruta {N} ({franja}).\n\nPara que el mensajero llegue sin problemas, comparte tu ubicación con el botón de abajo.\n\nResponde BAJA si no quieres recibir más mensajes" **[PROPUESTA UX]** |
| **M9** | Texto | "Pedir ayuda" dentro del horario de atención | "Un agente te contactará pronto por este medio o por teléfono. Mientras tanto, guardamos en tu pedido todo lo que nos escribas aquí." ("Un agente te contactará" viene de la spec; el resto es **[PROPUESTA UX]**) |
| **M9b** | Texto | "Pedir ayuda" fuera del horario (es el mismo que el de envío, §4.5.2) | "Te contactaremos a partir de las {apertura}. Mientras tanto, guardamos en tu pedido todo lo que nos escribas aquí." Ej.: "Te contactaremos a partir de las 08:00 AM." (frase del dueño). Si la apertura no es hoy ni mañana: "…a partir de las 08:00 AM del lunes." **[PROPUESTA UX]** |
| **M10** | Texto | BAJA, STOP o botón de baja de marketing (una vez) | "Listo, {cliente}. No te enviaremos más mensajes por WhatsApp. Tu pedido sigue su curso normal." (aprobado) |
| **M11** | Plantilla `nps_post_delivery` (**Marketing**, rev. 4) | E. CLIENTE, en horario, sin baja | "Gracias por confiar en Smart Logistic Solution. Queremos conocer tu opinión sobre la entrega de tu pedido. En una escala de 0 a 10, ¿Qué tan probable es que nos recomiendes a otros clientes? 0–6 Necesitamos mejorar / 7–8 Bueno / 9–10 Excelente" (texto del dueño) · **3 botones:** "0–6 Necesitamos mejorar" / "7–8 Bueno" / "9–10 Excelente"; flujo en §6.7 |
| **M11b** | Texto | Pulsa un botón de la encuesta (o, en texto libre, número 0–10 válido), primera vez (aprobado en rev. 4) | "Gracias, {cliente}. Si quieres, cuéntanos en un mensaje el motivo de tu nota. Nos ayuda a mejorar." **[PROPUESTA UX]** |
| **M11c** | Texto | Solo si escribe texto libre sin número 0–10 en vez de pulsar un botón (una vez; rev. 4) | "Gracias, {cliente}. Para registrar tu opinión, respóndenos con un número del 0 al 10." **[PROPUESTA UX]** |
| **M12** | Texto | Comentario tras M11b (o segunda respuesta de texto sin número) | "Gracias por tu opinión, {cliente}. Nos ayuda a mejorar cada entrega." (aprobado; rev. 3 lo mueve al cierre) |
| **M13** | Texto | Escribe sobre una factura no activa (máx. 1 cada 30 min) | "Este pedido ya fue entregado o cerrado. Si tienes alguna duda, comunícate con {empresa}." (aprobado) |

**El bot no responde (el mensaje se guarda en la traza) cuando:**
- es texto libre dentro del intervalo;
- el bot está en pausa, salvo BAJA (aunque se anotan la confirmación, la ubicación y la fecha válidas);
- es una segunda ubicación no válida (se trata como texto libre);
- es un mensaje duplicado;
- está fuera de la ventana de 24 h;
- el cliente ya se dio de baja, salvo M10.

### 6.3 Límites aplicados
Todos los textos cumplen los límites de §15:
- Títulos de botón: máximo 17 caracteres ("Confirmar entrega" / "Otra fecha u hora"; "Pedir ayuda" tiene 11).
- Pie: 48 caracteres.
- Cuerpo más largo: ≈ 270 caracteres.
- Botón de lista: "Ver fechas" (10).
- Sección: "Fechas disponibles" (18).
- Título de fila: 23 caracteres como máximo; con franjas de 7, como máximo 24. Rev. 4: "Miércoles 16/12, ruta 1" = 23; descripción "Entre 11:30 AM y 2:00 PM" = 24.
- Descripción: 19 caracteres.
- Filas: 6 por defecto y nunca más de 10.

"Pedir ayuda" resuelve el exceso de "Hablar con una persona" (22). El id interactivo sigue siendo `PERSONA` (ADR 005 §7.4).

**Botones de las plantillas (rev. 3):** "Confirmar y enviar ubicación" tiene **28 caracteres** y "Reprogramar" 11. Los botones de respuesta rápida de plantilla tienen su propio límite en Meta (no está en §15, que cubre los interactivos). Como la plantilla ya está aprobada, se asume que Meta la aceptó; **el dueño debe confirmar el texto visible exacto** (puede haberse recortado) para que el webhook lo reconozca por payload y no por texto.

### 6.4 Lista de fechas (P1, aprobada)
> **Rev. 5 (spec v4.3):** **retirada** (sin lista de rutas ni de fechas).

> **Rev. 4: lista de rutas.** «Reprogramar» y "Otra fecha u hora" abren la misma lista (M5).
> - Filas: rutas R1–R4 de **hoy** cuyo inicio esté a **≥ 60 min** de ahora (nunca antes de las 08:00), y después las rutas de los **próximos días hábiles** de entrega, en orden, hasta **10 filas** (límite de §15). La ruta vigente de la factura no se ofrece.
> - Título: "Hoy {dd/mm}, ruta {N}" / "{Día} {dd/mm}, ruta {N}". Descripción: "Entre {inicio} y {fin}" (formato AM/PM de las plantillas).
> - Ejemplo (martes 15/12 a las 13:00): Hoy 15/12, ruta 2 (14:00 está a 60 min) · Hoy ruta 3 · Hoy ruta 4 · Miércoles 16/12, ruta 1…4 · Jueves 17/12, ruta 1…3 = 10 filas.
> - Elegir una fila guarda la ruta y la fecha (E12). **Cuenta como confirmación solo si ya hay ubicación** (E10 + E28 + M6); sin ubicación → M6b y la confirmación llega con la ubicación.
> - Si la fila ya no cumple el margen al elegirla → M5b con la lista recalculada.
> - Lo que sigue (franjas mañana/tarde) queda como referencia de la rev. 2.
- Se ofrecen los próximos `{días a ofrecer}` días de entrega, cada uno con sus franjas.
- Hoy cuenta si le queda una franja sin empezar; así salen 5 o 6 filas:
  - lunes a las 7:30 → 6;
  - a las 10:00 → 5;
  - a las 13:00 → 6.
- Título de fila: "{Día} {dd/mm}, {franja}" u "Hoy {dd/mm}, {franja}". Descripción: "Entre {desde} y {hasta}".

| Título (martes 15/12 a las 13:00) | Descripción |
|---|---|
| Miércoles 16/12, mañana | Entre 8:00 y 12:00 |
| Miércoles 16/12, tarde | Entre 12:00 y 18:00 |
| Jueves 17/12, mañana | Entre 8:00 y 12:00 |
| Jueves 17/12, tarde | Entre 12:00 y 18:00 |
| Viernes 18/12, mañana | Entre 8:00 y 12:00 |
| Viernes 18/12, tarde | Entre 12:00 y 18:00 |

### 6.5 Plantillas aprobadas e interactivos
| Parte | Tipo | ¿Aprobación de Meta? | Dependencia |
|---|---|---|---|
| M0 | `delivery_coordination_route1`…`route4` (**Utilidad**): encabezado con {{customer_name}}, cuerpo con {{company_name}}, 2 botones | Sí: aprobadas. Encabezado y botones confirmados en ruta 1; **rutas 2–4 a confirmar por el dueño** | «Confirmar y enviar ubicación» → M2/M2b; «Reprogramar» → M5 |
| M11 | Encuesta (**Marketing**), nombre y tipo de respuesta a confirmar | Sí: cargada y activa; consentimiento de Marketing confirmado (rev. 3) | Límites por usuario (E25), baja (§6.7) |
| M1, M1b, M2b, M3, M3c, M6 | Botones | No | Ventana de 24 h |
| M2, M2c, M4, M6b | Solicitud de ubicación | No | Ventana de 24 h |
| M5, M5b | Lista | No | Ventana de 24 h |
| M9, M9b, M10, M11b, M11c, M12, M13 | Texto | No | Ventana de 24 h |

Rev. 4: las 4 plantillas de ruta y `nps_post_delivery` están en idioma **"Spanish (DOM)"**; el código exacto de idioma para la API lo fija el ADR.

### 6.6 Diagrama del flujo de conversación
> **Rev. 5 (spec v4.3):** **superado** por el diagrama de §19.8.


```mermaid
flowchart TD
    T1["Factura pasa a DESPACHADA o PENDIENTE (lo primero)"] --> C00{"¿Envío automático encendido?"}
    C00 -- "No" --> FIN00["No se encola nada"]
    C00 -- "Sí" --> C0{"¿Ya se envió el primer contacto?"}
    C0 -- "Sí" --> FIN0["No se repite (D13)"]
    C0 -- "No" --> C1{"¿Cliente dado de baja?"}
    C1 -- "Sí" --> OM1["E05 Omitido: baja"]
    C1 -- "No" --> CN{"¿Nombre, dirección y celular válido?"}
    CN -- "No" --> DI["E26 Datos incompletos + chip. Retenido"]
    DI --> DC["Personal interno completa los datos: E27"]
    DC --> C4
    CN -- "Sí" --> C3{"¿Dentro del horario de envío?"}
    C3 -- "No" --> Q1["E03 En cola hasta la apertura"]
    Q1 --> C4{"¿Sigue elegible?"}
    C4 -- "No: anulada, E. CLIENTE, liquidada o baja" --> OM3["E05 Omitido con motivo"]
    C4 -- "Sí, en horario" --> C5
    C4 -- "Más de 48 h en cola" --> OMC["E05 Omitido: caducó en cola"]
    C4 -- "Sí, fuera de horario" --> Q1
    C3 -- "Sí" --> C5{"¿Plantilla en pausa?"}
    C5 -- "Sí" --> OM4["E05 + E19 Omitido: plantilla en pausa"]
    C5 -- "No" --> RU{"¿Queda hoy una ruta con inicio a 60 min o más?"}
    RU -- "Sí" --> M0["M0 delivery_coordination_routeN, primera ruta válida (Utilidad)"]
    RU -- "No" --> RN["E03b Programado: R1 del siguiente día hábil, envío ese día 08:00-10:30"] --> M0
    M0 --> R0{"Respuesta de Meta"}
    R0 -- "131026" --> SW["E07 Sin WhatsApp + chip"]
    R0 -- "Error temporal" --> RT["Reintento a los 5 min"] --> R1{"¿Falla otra vez?"}
    R1 -- "Sí" --> FL["E06 Fallido"]
    R1 -- "No" --> OK0
    R0 -- "Error definitivo" --> FL
    R0 -- "Aceptado" --> OK0["E04 Enviado + marcas"]

    IN["Entra un mensaje del cliente"] --> B0{"¿BAJA, STOP o botón de baja?"}
    B0 -- "Sí" --> BJ["E16 Baja + M10 una vez"]
    B0 -- "No" --> A0{"¿Factura activa?"}
    A0 -- "No" --> NA{"¿Responde a la encuesta?"}
    NA -- "Sí" --> NB{"¿Pulsó un botón de la encuesta?"}
    NB -- "Sí" --> M11b
    NB -- "No, texto libre" --> NN{"¿Número 0-10?"}
    NN -- "Sí" --> M11b
    M11b["E18 categoría + M11b pide comentario"] --> M12["Comentario: E18 + M12 una vez"]
    NN -- "No, primera vez" --> M11c["E18 texto + M11c pide número"]
    NN -- "No, otra vez" --> M12
    NA -- "No" --> M13["E23 + M13 (máx. cada 30 min)"]
    A0 -- "Sí" --> P0{"¿Bot en pausa por Pedir ayuda?"}
    P0 -- "Sí" --> PZ{"¿Confirmación, ubicación válida o fecha válida?"}
    PZ -- "Sí" --> PZA["E24 Se anota en factura y traza. Sin respuesta"]
    PZ -- "No" --> PZB["E24 Guardado. Sin respuesta"]
    P0 -- "No" --> TP{"Tipo de mensaje"}

    TP -- "Plantilla: Confirmar y enviar ubicación, o menú: Confirmar entrega" --> CF["E10 Confirmada"]
    TP -- "Plantilla: Reprogramar" --> M5
    CF --> U0{"¿Ya hay ubicación?"}
    U0 -- "No" --> M2["M2 Pedir ubicación"]
    U0 -- "Sí" --> M2b["E28 Completa + M2b"]

    TP -- "Ubicación" --> UV{"¿Coordenadas válidas?"}
    UV -- "Sí" --> UC{"¿Ya confirmada?"}
    UC -- "Sí" --> M3["E11 + E28 Completa + M3"]
    UC -- "No" --> M3c["E11 + M3c Pedir confirmación"]
    UV -- "No, primera vez" --> M4["E11b + M4 Pedir de nuevo"]
    UV -- "No, segunda vez" --> TX

    TP -- "Otra fecha u hora" --> M5["E09 + M5 Lista de 5 o 6 opciones"]
    TP -- "Fila de la lista" --> LV{"¿Ruta aún a 60 min o más?"}
    LV -- "No" --> M5b["M5b + lista nueva"]
    LV -- "Sí" --> FU{"¿Ya hay ubicación?"}
    FU -- "Sí" --> M6["E12 + E10 si faltaba (fecha + datos completos) + M6"]
    FU -- "No" --> M6b["E12 + M6b Pedir ubicación (E10 al llegar la ubicación)"]

    TP -- "Pedir ayuda" --> AT["E14 Pide atención + chip. Bot en pausa"]
    AT --> HA{"¿Dentro del horario de atención?"}
    HA -- "Sí" --> M9["M9 Un agente te contactará pronto"]
    HA -- "No" --> M9b["M9b Te contactaremos a partir de las 08:00 AM"]
    M9 --> RS["Despachador: Marcar atención resuelta"]
    M9b --> RS
    RS --> E15["E15 Resuelta. El bot responde al próximo mensaje"]

    TP -- "Texto libre" --> TX{"¿Menú enviado dentro del intervalo?"}
    TX -- "Sí" --> SL["E13 Guardado sin respuesta"]
    TX -- "No" --> DP{"¿Datos pendientes?"}
    DP -- "Falta confirmar" --> MN{"¿Primer menú?"}
    MN -- "Sí" --> M1["E13 + M1 + 3 botones"]
    MN -- "No" --> M1b["E13 + M1b + 3 botones"]
    DP -- "Confirmada, falta ubicación" --> M2c["E13 + M2c Pedir ubicación"]
    DP -- "Completa" --> M1b

    T2["Factura pasa a E. CLIENTE"] --> E0{"¿Envío encendido, elegible, con nombre, sin baja y sin encuesta previa?"}
    E0 -- "No" --> OM5["E05 Omitido con motivo (o nada si ya se envió)"]
    E0 -- "Sí" --> E1{"¿En horario y plantilla activa?"}
    E1 -- "Fuera de horario" --> Q2["E03 En cola"] --> E1
    E1 -- "Plantilla en pausa" --> OM6["E05 Omitido: plantilla en pausa"]
    E1 -- "Sí" --> M11["M11 encuesta (Marketing)"]
    M11 --> R2{"Respuesta de Meta"}
    R2 -- "Aceptado" --> E17["E17 Enviado + marcas"]
    R2 -- "Límite de marketing" --> E25["E25 No entregada por límite de marketing. Sin reintento"]
    R2 -- "131026" --> SW
    R2 -- "Otro error" --> FL
    T3["Factura pasa a RECIBIDA"] --> NADA["Sin mensajes (D3)"]
```

### 6.7 Encuesta como plantilla de Marketing (decisión del dueño; nombre a confirmar, aquí `encuesta_nps`)
- **Reglas de envío:** una vez por factura, en E. CLIENTE, dentro del horario y nunca a clientes con baja. Si en ese momento falta el nombre, se omite (E05 "faltan datos"); no se retiene. **[PROPUESTA UX]**
- **Baja fácil.**
  1. Requisitos de copy de la plantilla **[PROPUESTA UX]**:
     - saludo con {{1}};
     - una sola pregunta, sin ofertas ni enlaces promocionales;
     - pie "Responde BAJA si no quieres recibir más mensajes";
     - botón de baja de marketing, si Meta lo ofrece.
     - *(Rev. 3: el texto real lo dio el dueño, §6.2 M11. No lleva saludo con nombre ni línea de baja: **observación**, recomendable un botón de baja de marketing si Meta lo permite. No se cambia sin el dueño.)*
  2. El botón de baja de marketing cuenta como BAJA: E16 + M10, y no se envían más plantillas de ninguna categoría.
- **Límite de marketing:** se registra E25, sin reintento, sin chip y sin marcar "sin WhatsApp". El código exacto lo fija el ADR.
- **Rev. 4: plantilla `nps_post_delivery` con 3 botones** ("0–6 Necesitamos mejorar" / "7–8 Bueno" / "9–10 Excelente"). Al pulsar uno se guarda la **categoría** (E18) y llega **M11b** (comentario opcional); el siguiente texto se guarda como comentario y se cierra con **M12**. Los pasos de abajo aplican solo si el cliente escribe texto libre en vez de pulsar un botón.
- **Conversación (rev. 3, diseñada para texto libre):** la respuesta abre la ventana de 24 h.
  1. Si el mensaje contiene un único número entero de 0 a 10 ("9", "un 9", "9/10"), se anota la nota (E18) y se envía **M11b**, que pide un comentario opcional.
  2. El siguiente texto se guarda como comentario (E18) y se cierra con **M12**. Si no escribe nada más, la nota queda igual.
  3. Si no hay número válido: primera vez **M11c** (pide el número); segunda vez se guarda como comentario y se cierra con M12.
  4. Si la plantilla resulta tener botones o lista, el botón trae la nota y se sigue desde el paso 2.
  - Solo cuenta la primera nota válida. **[PROPUESTA UX]**
- **Recategorización:** la categoría esperada de la encuesta es Marketing.
- **Consentimiento:** confirmado por el dueño (rev. 3): el permiso de los clientes cubre Marketing.
- **Coste:** se controla con el interruptor y la pausa por plantilla (§4.5).

### 6.8 Datos pendientes: coordinación completa (respuesta del dueño a la pregunta 3)
> **Rev. 5 (spec v4.3):** **superado**. Ya no hay confirmación separada: el pin es la confirmación y, con el paquete en almacén, la orden queda lista en la primera ruta con corte abierto (§19.1, E30).

"El cliente debe enviar todos los datos necesarios para enviar el paquete."
- **Datos necesarios para dar la coordinación por completa:**
  1. **confirmación** de la entrega (botón «Confirmar y enviar ubicación», menú, o fecha elegida + ubicación);
  2. **ubicación válida**.
- «Confirmar y enviar ubicación» = confirmación + petición de ubicación en un solo paso (rev. 3).
- La **fecha** es opcional: si el cliente no elige otra, vale la original.
- **El bot siempre pide el siguiente dato que falte:**
  - Confirma sin ubicación → M2.
  - Envía ubicación sin confirmar → M3c.
  - Pulsa «Reprogramar» en la plantilla → M5 (lista de rutas por día, rev. 4).
  - Elige fecha sin ubicación → M6b.
    - **Rev. 4:** elegir ruta cuenta como confirmación **solo si ya hay ubicación**.
    - **Rev. 3 (dueño):** elegir otra fecha cuenta como confirmación **solo si el cliente también aporta los demás datos necesarios**. Con fecha y ubicación → E10 (origen "fecha elegida") y E28. Con fecha sin ubicación → no se confirma todavía; se registra E10 cuando llega la ubicación.
  - Escribe texto y falta la ubicación → M2c.
  - Escribe texto y falta la confirmación → M1 o M1b.
- **Con el bot en pausa:** los datos que llegan se anotan (E24). Al resolver la atención, el bot pide lo que falte en cuanto el cliente vuelva a escribir.
- **Coordinación completa:**
  - Cuando hay confirmación y ubicación, se registra **E28** una sola vez.
  - El resumen de la traza muestra "Coordinación completa".
  - El filtro "Falta ubicación" deja de incluir la factura.
- **Sin recordatorios proactivos:** el bot no envía recordatorios por su cuenta. Fuera de la ventana de 24 h no puede, y el recordatorio por plantilla es Could (HU-13). Si el cliente no responde, el despachador ve "Falta ubicación" y actúa.

### 6.9 Datos obligatorios antes de escribir (pregunta 9; ampliado en rev. 3)
"El nombre del cliente es un campo obligatorio en toda factura. Si falta, el personal interno debe completar los datos antes de iniciar."
- **Rev. 4 (vigente):** son obligatorios **3 datos**: nombre, dirección y celular válido. El horario de disponibilidad **deja de ser obligatorio** y no se pide como campo: lo sustituye la ruta que asigna el bot y que el cliente puede cambiar con «Reprogramar».
- *Rev. 3 (superado):* son obligatorios 4 datos: **nombre** (CLIENTE), **dirección** (DIRECCION), **teléfono de contacto** (CELULAR, celular válido y normalizable) y **horario de disponibilidad para entregar**.
  - **El horario de disponibilidad no existe hoy en la factura**: `CapaEntidad/Factura_Delivery.cs` y `mssql_database/Tables/dbo.FACTURA_DELIVERY.Table.sql` no tienen ningún campo así (el único `HORARIOS` es de `DELIVERY_RECOGIDA`, recogida en el comercio). **Dato nuevo para el architect** (formato sugerido: franja desde-hasta; texto libre como alternativa).
- Si alguno está vacío, solo tiene espacios o el celular no es válido al llegar el disparo, **no se envía el primer contacto**.
  - Se registra E26 y aparece el chip "Datos incompletos" con su filtro.
  - La traza muestra la franja con "Completar datos" (§4.3b).
- El envío queda **retenido**, no omitido. Al completar todos los datos (E27), sigue el flujo normal (horario, elegibilidad, caducidad de 48 h en cola).
- Ya no aplica el respaldo "cliente" de D16 para {{customer_name}}. Para {{company_name}} se mantiene el respaldo de la empresa.
- **Recomendado para el arquitecto:** que el alta y la API de facturas validen los 4 datos como obligatorios, para que el caso sea excepcional.

### 6.10 Plantilla según la ruta del día (rev. 3)
> **Rev. 5 (spec v4.3):** **retirado**. `delivery_coordination_route1..4` y `next_day` dejan de enviarse. Si el cliente pulsa tarde «Reprogramar» o «Confirmar y enviar ubicación», el bot responde con la solicitud de ubicación (B2).

| Ruta | Plantilla | Cuerpo (texto del dueño, tal cual) | Encabezado y botones |
|---|---|---|---|
| 1 | `delivery_coordination_route1` | "Tenemos un paquete 📦 de *_{{company_name}}_* programado en la primera ruta 🏍️ del día. 🕚Entrega estimada: entre *11:30 AM y 2:00 PM*" | Confirmados por captura |
| 2 | `delivery_coordination_route2` | "Su paquete 📦 de *_{{company_name}}_* está en la segunda ruta 🏍️ del día. 🕑Entrega estimada: entre *2:00 PM y 5:00 PM*" | Iguales a la ruta 1 (confirmado, rev. 4) |
| 3 | `delivery_coordination_route3` | "Su paquete 📦de *_{{company_name}}_* está en la tercera ruta 🏍️ del día. 🕓Entrega estimada: entre *4:00 PM y 7:00 PM*" | Iguales a la ruta 1 (confirmado, rev. 4) |
| 4 | `delivery_coordination_route4` | "Su paquete de _*{{company_name}} *_ está en la última ruta 🏍️ del día. 🕕Entrega estimada: entre* 6:00 PM y 9:00 PM*" | Iguales a la ruta 1 (confirmado, rev. 4) |

- Encabezado común: "Hola {{customer_name}}, somos Smart Logistic Solution." Botones: "Confirmar y enviar ubicación" / "Reprogramar".
- **Observaciones para el dueño (no se cambian):**
  - Ruta 4: el espacio en `{{company_name}} *_` y en `entre* 6:00` puede romper la negrita/cursiva en WhatsApp (el marcador no debe tener espacio junto al texto).
  - Ruta 3: falta un espacio en "📦de".
  - Las plantillas dicen "Smart Logistic Solution" y tratan de "usted"; los mensajes del bot dicen "Smart Logic Solutions" y tutean. Conviene unificar (§17).
- **La traza** muestra la ruta y su franja (E04). Si el cliente pulsa «Reprogramar», la franja de la ruta deja de valer y manda la fecha elegida (E12).
- **De dónde sale la ruta (rev. 4, dueño):** el sistema no la gestiona y el despachador no la marca. El bot elige, al enviar, la **primera ruta cuyo inicio esté a ≥ 60 min** (R1 11:30, R2 14:00, R3 16:00, R4 18:00, configurables en §4.5.3), nunca antes de las 08:00. Si hoy no queda ninguna, usa **R1 del siguiente día hábil**.
  - La ruta elegida se registra en la traza (E04) y se muestra en la Consulta y en Asignación (chip "Ruta", §4.2.2).
  - Si el envío sale de la cola (E03), la ruta se calcula en el momento del envío, no al encolar.
  - **Ruta de otro día (P-R4-1, cerrada):** si hoy no queda ruta, el primer contacto **no se envía hoy**: queda **programado** (E03b, "programado para el DD/MM 08:00") y se envía la mañana del día de la entrega, **desde las 08:00 y como tarde a las 10:30**, con `delivery_coordination_route1`. Así "primera ruta del día" es cierto. La traza y la columna WhatsApp muestran "Programado para el DD/MM 08:00" (gris, sin chip de alerta). Antes del envío se revalida la elegibilidad (E05 si ya no aplica).
  - **Reprogramar a otro día:** el bot confirma la fecha en ese momento con un texto libre (M6c), dentro de la ventana de 24 h.

## 7. Estados de UI

| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Traza | Número al instante; 5 filas esqueleto con `aria-busy` | "Esta factura no tiene eventos registrados." · con filtro: "No hay eventos de este tipo en la factura." | `role="alert"`: "No se pudo cargar la traza de la factura {N}." + **Reintentar** | Lista completa | Filtros mientras carga |
| Franja de atención | "Guardando…" | No aparece | "No se pudo marcar la atención como resuelta. Inténtalo de nuevo." · "Otro usuario ya marcó esta atención como resuelta." | E15 | Sin permiso de asignación: sin nota ni botón |
| Franja de datos incompletos | — | No aparece | Si no se puede abrir la edición: "No se pudo abrir la factura para editar." | Desaparece y se registra E27 | Sin permiso: sin botón |
| Columna WhatsApp | DataTables | Solo Ver traza | "—" con `title` "No se pudo cargar el estado de WhatsApp" | — | — |
| Filtros | "…" | "No hay facturas con «{filtro}» en este rango de fechas." | "No se pudo aplicar el filtro." | Tabla filtrada | Contador 0 atenuado |
| Configuración | `placeholder-glow` + "Cargando configuración…" | "Todavía no hay cambios registrados." | Carga: "No se pudo cargar la configuración del bot." + **Reintentar**. Guardado: errores en línea, concurrencia y "No se pudo conectar con el servidor." | "Configuración guardada" · "Envíos de {plantilla} reanudados." | Guardar sin cambios o mientras guarda; Agregar franja con 4 |
| Alerta de recategorización | — | No aparece | — | Desaparece al reanudar | — |

## 8. Design system aplicado
- **No hay `design-system/<proyecto>/MASTER.md`.** El generador propuso "Minimalism & Swiss Style" (`#2563EB`). Se descartó porque el sistema real es Bootstrap 5 (`--bs-primary: #0d6efd`). No se persistió.
- **Tokens:**
  - Bootstrap: `#0d6efd`, `bg-light`, `text-muted`, `x-small`, `rounded-pill`, `rounded-4`, `shadow-sm`.
  - Paleta del proyecto: verde `#15803d`/`#ecfdf3`, rojo `#b91c1c`/`#fef2f2`, ámbar `#a16207`/`#fefce8` (título `#854d0e`), azul `#1d4ed8`/`#eff6ff`, gris `#4b5563`/`#f3f4f6`.
  - Nuevos: teal `#0f766e`/`#f0fdfa`, cian `#0e7490`/`#ecfeff`, índigo `#4338ca`/`#eef2ff`.
- **Configuración:** clases de `Configuracion.cshtml` e interruptores de `_Delivery_Modal.cshtml`.
- **Tipografía del sistema:** eventos 14 px/600, cuerpo 13 px, metadatos 11-12 px.
- **Radios:** `rounded-4` en el modal, `rounded-3` en el resumen, 12 px en las burbujas, 999 px en los chips.

## 9. Checklist WCAG 2.1 AA

| Combinación | Ratio aprox. | Cumple |
|---|---|---|
| `#b91c1c` / `#fef2f2` | 5.9:1 | ✓ |
| `#a16207` / `#fefce8` | 4.7:1 | ✓ (no usar `#ca8a04`) |
| `#854d0e` / `#fefce8` | 6.9:1 | ✓ |
| `#4338ca` / `#eef2ff` | 6.9:1 | ✓ |
| `#0e7490` / `#ecfeff` | 5.1:1 | ✓ |
| `#15803d` / `#ecfdf3` | 4.8:1 | ✓ |
| `#0f766e` / `#f0fdfa` | 5.2:1 | ✓ |
| `#1d4ed8` / `#eff6ff` | 6.2:1 | ✓ |
| `#4b5563` / `#f3f4f6` | 6.9:1 | ✓ |
| Texto oscuro sobre `btn-warning` `#ffc107` | ~11:1 | ✓ |
| Blanco / `#0d6efd` | 4.5:1 | ✓ (justo) |
| Bootstrap `#198754` / `#d1e7dd` | ~3.8:1 | ✗ → no usar `*-subtle` |

El dev debe verificar los ratios con herramienta.

- **No depender solo del color:**
  - Chips y eventos llevan texto e ícono.
  - La lista "Datos de entrega" usa ✓/✗ y texto.
  - "Leído" va escrito.
  - "Reemplazada" lleva etiqueta.
- **Áreas táctiles de 44×44:**
  - Ver traza, número de factura, filtros y botones de los modales.
  - "Completar datos", "Marcar atención resuelta", "Ver más", copiar y mapa.
  - Días, quitar franja, Reanudar/Pausar e interruptor.
- **Foco:** anillo `:focus-visible` de 2 px `#0d6efd`. Nunca `outline:none`.
- **Teclado:**
  - Consulta: fechas → Consultar → estados → piden atención → filtros → Bot WhatsApp → tabla.
  - Traza: cerrar → resumen → franjas → filtros → último evento → controles.
  - Configuración: interruptor → horario → días → franjas → avanzadas → plantillas → historial → Cancelar → Guardar.
  - Los modales atrapan el foco, se cierran con Escape (piden confirmación si hay cambios) y devuelven el foco al disparador.
- **Lector de pantalla:**
  - `<ol aria-label>` con `<time>`.
  - `fieldset`/`legend` en los días.
  - `aria-describedby` en los errores.
  - `role="alert"` en el resumen de errores.
  - `aria-live="polite"` en el resumen del horario y en la vista previa.
  - `role="status"` en el contador.
  - Íconos con `aria-hidden`.
- **Movimiento:** scroll suave solo sin `prefers-reduced-motion`.
- **Enlaces externos:** se indica "(pestaña nueva)".

## 10. Responsive
- **Consulta:**
  - La columna WhatsApp se mantiene con `data-label` en xs.
  - Los filtros se desplazan en horizontal.
  - Los botones ocupan todo el ancho.
- **Traza (xs):**
  - Pantalla completa.
  - La hora pasa a la línea de metadatos.
  - Franjas apiladas.
  - "Datos de entrega" en líneas separadas.
  - No se oculta ningún dato.
- **Configuración:**
  - lg/md: Desde/Hasta en `col-md-3` y franjas en `row g-2`.
  - xs:
    - Pantalla completa.
    - Cada franja es una tarjeta.
    - Los días van en 2 líneas (4 + 3) de 44 px.
    - Plantillas con `data-label`.
    - Botones del pie en `w-100`.

## 11. Decisiones visuales para el README
- **Traza por factura en un modal:** se abre desde el número de factura o desde "Ver traza", igual que las devoluciones. Muestra una línea de tiempo vertical con los estados y todo lo de WhatsApp.
- **Estados de Meta como marcas:** enviado, entregado y leído van bajo cada mensaje, como en WhatsApp.
- **Chips de coordinación con texto e ícono:** "Pide atención", "Datos incompletos", "Sin WhatsApp", "Reprogramada", "Ubicación", "Confirmada" y "Baja". Un botón rojo cuenta los clientes que piden atención.
- **"Pedir ayuda" pausa el bot sin perder datos:** el bot deja de responder, pero confirmación, ubicación y fecha se siguen anotando. Fuera de horario responde "Te contactaremos a partir de las 08:00 AM".
- **Coordinación completa:** el bot pide confirmación y ubicación hasta tener ambas. La traza muestra qué falta.
- **Datos obligatorios antes de escribir:** sin nombre, dirección o celular válido, el primer mensaje queda retenido como "Datos incompletos" hasta que el personal lo completa.
- **Una plantilla por ruta del día:** el primer mensaje indica la ruta y la franja estimada, con los botones "Confirmar y enviar ubicación" y "Reprogramar"; "Pedir ayuda" solo aparece cuando el cliente ya respondió.
- **Configuración del bot para administradores:** interruptor, horario, días, franjas y plantillas, con historial de cambios.
- **Pedido de opinión como Marketing:** se envía una vez, con baja visible. Si Meta no lo entrega por sus límites, la traza lo indica.
- **Rev. 5: la ubicación es la confirmación y el bot asigna la ruta.** El cliente solo envía su pin y el bot le dice en qué ruta sale; los chips de "Reprogramada" y de "Ruta" se sustituyen por el estado de la orden (Contactando, Lista · R2, En ruta, Sin coordinación 48 h…).
- **Rev. 5: "Listas por ruta" para el despacho.** Una tarjeta por ruta de hoy con su salida, su corte y las órdenes listas, para cargar cada salida sin llamar.
- **Rev. 5: configuración de rutas y feriados.** El administrador fija las salidas, el margen de envío y el corte con una tabla calculada en vivo, y mantiene el calendario de feriados.

## 12. Necesidades de datos para el arquitecto (sin contratos)
- **Consulta, por factura:**
  - atención pendiente;
  - datos incompletos;
  - sin WhatsApp, celular inválido o sin celular;
  - fecha vigente y si está vencida;
  - ubicación, confirmación y baja;
  - coordinación completa.
  - Lo mismo en la vista de Asignación (Could).
- **Consulta global:**
  - contadores (incluidos "Datos incompletos" y "Falta ubicación");
  - atenciones pendientes;
  - estado del envío automático;
  - si el usuario es administrador o tiene permiso de asignación.
- **Traza:**
  - resumen con "Datos de entrega" y si hay historial parcial;
  - qué acciones puede hacer el usuario;
  - eventos E01-E28 con sus datos;
  - hitos.
- **Resolver atención:** nota, usuario, fecha y control de concurrencia.
- **Datos incompletos (rev. 3):**
  - primer contacto en estado "retenido por datos" (distinto de en cola o fallido);
  - qué datos faltan (nombre, dirección, celular válido; rev. 4);
  - ~~campo nuevo "horario de disponibilidad"~~ (rev. 4: ya no hace falta);
  - detección del momento en que se completan todos (E27);
  - destino de "Completar datos".
- **Configuración:**
  - `SLS_WA_CONFIG` con su versión;
  - `WhatsApp_Bot_Activo`;
  - última modificación e historial campo a campo;
  - plantillas con categoría esperada (`encuesta_nps` = Marketing), actual y anterior, pausa automática o manual, cambio anunciado y decisión;
  - vista previa de la lista.
- **Rev. 3:**
  - ruta del día (1–4) y su fecha por factura: la calcula el bot al enviar (rev. 4), con horas de ruta configurables y margen de 60 min; ruta elegida por el cliente al reprogramar;
  - categoría de la encuesta (`nps_post_delivery`) y comentario;
  - 4 plantillas `delivery_coordination_route{1-4}` con parámetros con nombre (`customer_name`, `company_name`) y payloads de los 2 botones;
  - nombre real y tipo de respuesta de la encuesta; nota 0–10 y comentario;
  - antigüedad en cola y caducidad a las 48 h (E05 "caducó en cola");
  - producción y development son dos bases de datos en el mismo servidor: configuración, cola y traza por base.
- **Cambios respecto de ADR 005:**
  - §7.5, fila 5: con el bot en pausa, se anotan confirmación, ubicación y fecha válidas.
  - Filas 6, 7, 11 y 14: pedir el dato que falte (M3c, M6b, M2c) y registrar E28.
  - Fila 13: M9 o M9b según el horario.
  - §5: retención por nombre vacío (E26/E27).
  - §6.9: `encuesta_nps` = `MARKETING`.
  - E25 para el límite de marketing.
  - Botón de baja de marketing = BAJA.
  - §7.7: "Pedir ayuda" y la eliminación del respaldo "Hola." sin nombre.
  - Endpoint de pausa manual, si se aprueba.

- **Rev. 5 (spec v4.3):**
  - estado de la orden en el bot (13 estados de §2.4 de la spec), ruta ofrecida, ruta asignada con su fecha, plantillas enviadas (n de 3) y mensajes proactivos (n de 7);
  - plazo: inicio, vencimiento calculado, congelaciones por feriado y aplazamiento por atención;
  - motivo de "Sin coordinación" (48 h / no disponible / sin WhatsApp / 2.ª devolución / devolución sin contacto posible / ubicación recibida) y la acción "gestionada" con nota;
  - número de devoluciones aceptadas por orden;
  - "Listas por ruta": por ruta de hoy, salida, corte, estado y órdenes listas (factura, cliente, empresa, pin, hora del pin, promesa incumplida);
  - configuración: inicio de ventana, salidas R1–R4, margen, corte, plazo; tabla de feriados con autor y fecha;
  - grupo por celular (órdenes agrupadas) para la traza;
  - se retiran: ruta elegida por el cliente, fecha reprogramada, horario de disponibilidad y franjas.

## 13. Preguntas abiertas para el dueño

> [!Hablar con un agente]
> 1. **Botón "Hablar con una persona" (22 caracteres) supera el límite de 20 de WhatsApp [CONFIRMAR].** Recomendación: "Hablar con persona". Alternativa: "Hablar con un agente". Bloquea el copy del menú. 

**Resolución:** el dueño decidió después en el chat **"Pedir ayuda"** (11 caracteres). Prevalece lo del chat sobre la nota "Hablar con un agente". Se aplica en M1, M1b, M2b, M3, M3c, M6, E14, el boceto y el diagrama. El id interactivo sigue siendo `PERSONA`.

> [!Estoy de acuerdo]
> 1. **Lista de fechas (P1):** ¿hoy cuenta como uno de los 3 días si le queda una franja sin empezar? Recomendación: sí, por eso la lista tiene 5 o 6 opciones. La alternativa es empezar siempre mañana (6 opciones fijas).

**Resolución:** aprobada. Hoy cuenta si le queda una franja sin empezar (§6.4). ADR 005 §7.6 ya lo implementa así.

> [!Si de acuerdo pero con un matiz importante, el cliente debe enviar todos los datos necesarios para enviar el paquete.]
> 1. **Acciones con el bot en pausa:** mientras hay atención pendiente, si el cliente pulsa "Confirmar entrega", envía su ubicación o elige una fecha de una lista anterior, ¿se anota en la factura? La spec dice que "el bot solo procesa BAJA", así que el diseño los guarda en la traza con "bot en pausa", sin anotarlos y sin responder. Alternativa: anotarlos igual (son datos útiles para el mensajero), pero sin respuesta automática.

**Resolución:**
- Con el bot en pausa, la confirmación, la ubicación y la fecha válidas **se anotan** en la factura y en la traza, sin respuesta automática (E24).
- El bot **pide siempre el dato que falte** (confirmación y ubicación) antes de dar la coordinación por completa (E28, §6.8).
- La traza y la franja de atención muestran qué falta, y el filtro "Falta ubicación" lo hace visible al despachador.

> [!De acuerdo con la recomendacion]
> 1. **Quién puede marcar la atención como resuelta.** Recomendación: los usuarios con permiso de asignación de delivery (despachadores). La alternativa es cualquier usuario interno que vea la traza (P4).

**Resolución:** solo los usuarios con permiso de asignación de delivery. Los demás ven la franja sin la nota ni el botón.

> [!De acuerdo]
> 1. **Respuestas no previstas en la spec [PROPUESTA UX]:** M12 (gracias por la opinión), M13 (pedido ya entregado o cerrado), M2b (ya confirmada), M5b (opción ya no disponible) y M10 (texto de la baja). ¿Se aprueban los textos?

**Resolución:** M2b, M5b, M10, M12 y M13 quedan aprobados. Los mensajes nuevos de esta revisión (M2c, M3c, M6b y el añadido del día en M9b) siguen como [PROPUESTA UX].

> [!Si, es el mismo horario pero debemos responder "Te contactaremos a partir de las 08:00 AM"]
> 1. **M9 fuera de horario:** si el cliente pide una persona a las 23:00, ¿se dice "pronto" o se añade "Te contactaremos a partir de las 8:00"? ¿El horario de atención de los despachadores es igual al horario de envío (8-20, L-S)?

**Resolución:**
- El horario de atención es el mismo que el de envío (§4.5.2).
- Fuera de él se envía **M9b**: "Te contactaremos a partir de las {apertura}", con "08:00 AM" por defecto.
- Si la apertura no es hoy ni mañana, se añade el día. **[PROPUESTA UX]**

> [!Estoy de acuerdo con la recomendacion]
> 1. **Visibilidad para el mensajero:** la fecha elegida y la ubicación, ¿también deben verse en la vista de Asignación y en la app del mensajero? La spec solo pide al despachador. Recomendación: los mismos chips en Asignación como Could.

**Resolución:** los chips Reprogramada, Ubicación, Confirmada y Datos incompletos se muestran en la vista de Asignación como Could. La app del mensajero queda fuera del MVP.

> [!Estan cargadas y activas en https://business.facebook.com/latest/whatsapp_manager/message_templates/]
> 1. **Texto de las plantillas:** sin el texto aprobado de `coordinacion_entrega` (incluido el texto visible de su botón) y de `encuesta_nps` (requisito previo 2), M1 y M12 no se pueden alinear al 100 % con lo que el cliente ya leyó.

**Resolución:**
- Las dos plantillas están cargadas y activas en el Administrador de WhatsApp.
- **El texto exacto sigue pendiente**: el orquestador se lo pedirá al dueño para copiarlo aquí y alinear M1 y M12. *(Rev. 3: textos recibidos, §6.2 M0/M11 y §6.10.)*
- Hay que confirmar que `encuesta_nps` figure como **Marketing** en Meta.

> [!El nombre del cliente es un campo obligatorio en toda factura. Si se da el caso, se debe agregar alguna nota o acción de parte del personal interno para que complete los datos antes de iniciar.]
> 1. **Saludo sin nombre:** si CLIENTE viene vacío, los mensajes del bot dicen "Hola." en vez de "Hola, cliente." (D16 solo aplica a las variables de la plantilla). ¿De acuerdo?

**Resolución:**
- Sin nombre **no se envía el primer contacto**.
- La factura queda marcada **"Datos incompletos"**: chip, filtro, evento E26 y franja con "Completar datos" (§4.3b, §6.9).
- Al completar el nombre se registra E27 y el envío sigue su curso.
- Se elimina el saludo "Hola." sin nombre.

**Preguntas nuevas (abiertas)**
- **A. Consentimiento para Marketing:** ¿el opt-in que obtiene la empresa cliente (D12, Condiciones del servicio §4) cubre mensajes de marketing como el pedido de opinión?
- **B. Apagar el envío automático con mensajes en cola:** ¿se envían o se omiten con el motivo "envío automático apagado"? Recomendado: omitirlos.
- **C. Pausa manual de una plantilla:** ¿se añade "Pausar" (requiere un endpoint nuevo) o bastan la pausa automática y el interruptor?
- **D. Elegir una fecha cuenta como confirmación:** ¿de acuerdo? (§6.8)
- *Rev. 3:* **A** resuelta (sí cubre Marketing). **B** resuelta (la cola se conserva; caduca a las 48 h). **D** resuelta (fecha = confirmación solo con los demás datos). **C** sigue abierta.
- **E. Textos [PROPUESTA UX] pendientes:**
  - M2c, M3c, M6b y el resto de M9;
  - el ejemplo de `encuesta_nps`;
  - confirmaciones y validaciones de la configuración;
  - historial parcial.

## 14. Trazabilidad (`search.py`, plugin ui-ux-pro-max) y fuentes
| Comando | Resultado | Uso |
|---|---|---|
| `search.py "logistics delivery dispatch admin panel" --design-system -p "SLS" --density 7 -f markdown` | Minimalism & Swiss Style, `#2563EB` | **Descartado**; no se persistió |
| `search.py "timeline activity feed" --domain ux -n 2` | 0 resultados | Reintento |
| `search.py "activity log" --domain ux -n 2` | 0 resultados | **Fallback sin coincidencia** |
| `search.py "history list chronological" --domain ux -n 2` | 0 resultados | Fallback sin coincidencia |
| `search.py "status badge color" --domain ux -n 2` | `role=status` atómico; ícono y texto además del color | Contador y chips |
| `search.py "loading skeleton" --domain ux -n 2` | Esqueleto estable con `aria-busy` | Traza y configuración |
| `search.py "empty state" --domain ux -n 2` | "Helpful message and action" | Vacíos |
| `search.py "chat conversation messages" --domain ux -n 2` | `role=alert`; éxito breve | Errores y avisos |
| `search.py "filter table" --domain ux -n 2` | Scroll o tarjetas; chips "+n" | Chips y filtros |
| `search.py "long list performance" --domain ux -n 2` | Truncar con expansión | "Ver más" |
| `search.py "keyboard focus modal" --domain ux -n 2` | Foco visible en modales | §9 |
| `search.py "date time format" --domain ux -n 2` | Fechas locales | dd/mm/aaaa |
| `search.py "progressive disclosure" --domain ux -n 2` | Sin coincidencia útil | Fallback |
| `search.py "admin" --stack html-tailwind -n 1` | 0 resultados (no aplica) | — |
| `search.py "status icons" --domain icons -n 3` | 0 resultados | Fallback: Font Awesome 6 |

**Fuentes no `search.py`:**
- Límites de §15 (documentación oficial de Meta, verificados por el orquestador; ADR 005 §0).
- Repo, en solo lectura: `Views/Configuracion/Configuracion.cshtml`, `Views/Delivery/_Delivery_Modal.cshtml`, `Views/Home/_Home_A_Delivery_Consulta.cshtml`, `Js/Home_A/Home_A_F_D_Consulta.js` y `Js/Home_A/Home_Administrativo.js`.
- ADR 005 §6.1, §6.9, §7.5 y §9.1.
- Respuestas del dueño en §13.

**Nota de memoria:** las herramientas del grafo de Obsidian no estaban disponibles. La memoria se consultó leyendo el vault directamente.

## 15. Límites de WhatsApp verificados (documentación oficial de Meta)

| Tipo de mensaje | Elemento | Límite |
|---|---|---|
| Botones de respuesta | Número de botones | máx. 3 |
| Botones de respuesta | Título de cada botón | ≤ 20 caracteres |
| Botones de respuesta | Cuerpo | ≤ 1024 caracteres |
| Botones de respuesta y lista | Pie (footer) | ≤ 60 caracteres |
| Lista | Texto del botón | ≤ 20 caracteres |
| Lista | Cuerpo | ≤ 4096 caracteres |
| Lista | Encabezado (header) | ≤ 60 caracteres |
| Lista | Secciones | ≤ 10 |
| Lista | Título de sección | ≤ 24 caracteres |
| Lista | Filas en total (todas las secciones) | ≤ 10 |
| Lista | Título de fila | ≤ 24 caracteres |
| Lista | Descripción de fila | ≤ 72 caracteres |
| Lista | ID de fila | ≤ 200 caracteres |

- Ids de este diseño: ADR 005 §7.4 (`SLS|F|{codigoId}|{yyyyMMdd}|{franja}`), muy por debajo de 200.
- La lista usa una sola sección y ningún encabezado.

## 16. Cambios rev. 3 (07/12/2026)
1. **Plantillas reales:** `coordinacion_entrega` se sustituye por `delivery_coordination_route1`…`route4` (Utilidad), con encabezado y 2 botones (§6.2 M0, §6.10). Actualizados §3.4, §4.1, §4.4, §4.5, E04, §6.5 y el diagrama.
2. **Botones de la plantilla:** «Confirmar y enviar ubicación» = E10 + M2/M2b; «Reprogramar» = E09 + M5 (M0-a, M0-b).
3. **"Pedir ayuda" solo en interactivos dentro de la ventana de 24 h** (§6.1, §3.4); nunca en plantillas.
4. **Fecha elegida = confirmación solo con los demás datos** (§6.8, E10, diagrama).
5. **4 datos obligatorios** (nombre, dirección, celular válido, horario de disponibilidad): E26/E27, chip 2, franja §4.3b, §6.9. El chip "Celular inválido" se integra en "Datos incompletos". **Horario de disponibilidad: campo nuevo** (no existe en `FACTURA_DELIVERY`).
6. **Encuesta:** texto real (M11), flujo con número 0–10 en texto libre + comentario (M11b, M11c, M12, E18, §6.7). Consentimiento de Marketing confirmado.
7. **Cola con el bot apagado:** se conserva; caduca a las 48 h (E05 "caducó en cola", §4.5.1). Producción y development: dos bases en el mismo servidor (§12).
8. Observaciones de formato en rutas 3 y 4, y diferencia de marca/tratamiento entre plantillas y bot (§6.10).

## 17. Preguntas abiertas para el dueño (rev. 3)
> **Estado en rev. 5 (spec v4.3):** se cierran todas las de esta lista.
> - P-R3-2 y P-R3-4: **cerradas**, las plantillas de ruta se retiran. El riesgo del botón pasa a T1–T3: "Enviar ubicación para confirmar" tiene 31 caracteres (alternativa "Enviar ubicación"); lo verifica el dueño en Meta (requisito previo 2 de la spec).
> - P-R3-5: **cerrada**, "usted" y "Smart Logistic Solution" (D31).
> - P-R3-7: **cerrada** sin cambio de plantilla; la baja sigue con la palabra BAJA y el error 131050 (spec §2.3).
> - P-R4-1 y P-R4-2: **cerradas**, ya no hay rutas de otro día por plantilla ni lista de rutas.
> - Preguntas nuevas de la rev. 5: §20.

- **P-R3-1. ¿De dónde sale la ruta del día (1–4)?** → **Cerrada (rev. 4):** la elige el bot (primera ruta a ≥ 60 min; si no, R1 del siguiente día hábil). Sin selector en Asignación.
  - a) La asigna el despachador al asignar mensajero (selector "Ruta 1–4" en Asignación). **Recomendada:** es quien conoce el orden real de salida y deja constancia.
  - b) Se deduce de la hora de despacho/asignación (p. ej., antes de 11:30 → ruta 1). Sin trabajo manual, pero falla si el paquete sale más tarde de lo previsto.
  - c) Campo nuevo en la factura (lo fija la empresa o el personal al registrar).
  - Y si falta la ruta al disparar: ¿se retiene como "Datos incompletos" (recomendado) o se usa la ruta 1 por defecto?
- **P-R3-2.** Confirmar encabezado y botones de las rutas 2–4 y el texto visible exacto de «Confirmar y enviar ubicación» (28 caracteres). → **Cerrada en parte (rev. 4):** rutas 2–4 iguales a la ruta 1, idioma "Spanish (DOM)". Sigue abierto el texto visible exacto del botón.
- **P-R3-3.** Nombre de la plantilla de encuesta y tipo de respuesta (botones, lista o texto libre). ¿Se aprueban M11b y M11c? → **Cerrada (rev. 4):** `nps_post_delivery`, 3 botones; M11b tras el botón; M11c solo con texto libre.
- **P-R3-4.** ¿Se corrigen los espacios de formato de la ruta 4 (y "📦de" en la ruta 3)? Implica reenviar a aprobación.
- **P-R3-5.** Marca y tratamiento: ¿"Smart Logistic Solution" con "usted" (plantillas) o "Smart Logic Solutions" con tuteo (bot)? Recomendado: alinear los mensajes del bot a la marca de las plantillas.
- **P-R3-6.** Formato del horario de disponibilidad: ¿franja desde-hasta o texto libre? ¿Debe coincidir con la ruta asignada? → **Cerrada (rev. 4):** deja de ser obligatorio; lo sustituye la ruta.
- **P-R4-1 (nueva).** Cuando el bot usa R1 del día siguiente, la plantilla dice "primera ruta del día" sin decir "mañana". ¿Se acepta o se crea una variante con fecha? → **Cerrada (dueño):** el primer contacto se envía la mañana del día de la entrega (08:00–10:30) con route1; la traza muestra "programado para el DD/MM 08:00" (E03b). Al reprogramar a otro día, el bot confirma la fecha con un texto libre (M6c).
- **P-R4-2 (nueva).** Textos [PROPUESTA UX] de M5 ("día y ruta") y M6b ("Anotamos tu entrega…").
- **P-R3-7.** La encuesta no lleva línea ni botón de baja: ¿se añade el botón de baja de marketing de Meta?

## 18. Cambios rev. 4 (07/12/2026)
1. **Ruta del día automática:** el bot elige la primera ruta con inicio a ≥ 60 min (R1 11:30, R2 14:00, R3 16:00, R4 18:00, configurables; nunca antes de las 08:00); si no queda ninguna, R1 del siguiente día hábil (§6.10, diagrama, E04). Sin selector en Asignación; la ruta se ve como chip/columna informativa "Ruta" (§4.2.2).
2. **Reprogramar = lista de rutas** R1–R4 de hoy y de los próximos días hábiles, con el mismo margen y hasta 10 filas (§6.4, M5, M0-b). Elegir ruta confirma solo si ya hay ubicación (§6.8, M6/M6b).
3. **Datos obligatorios: nombre, dirección y celular válido.** El horario de disponibilidad deja de ser obligatorio (§3.3, chip 2, §4.3b, E26/E27 vía §6.9, §12).
4. **Encuesta `nps_post_delivery`** (Marketing) con 3 botones; se guarda la categoría; M11b → M12; M11c solo con texto libre (M11, E18, §6.7, diagrama).
5. **Rutas 2–4** con el mismo encabezado y botones que la ruta 1; idioma "Spanish (DOM)" (§6.5, §6.10).
6. **Configuración:** las franjas pasan a ser las 4 rutas con horas editables (§4.5.3).
7. §17: cerradas P-R3-1, P-R3-3 y P-R3-6; P-R3-2 en parte. Siguen abiertas P-R3-4, P-R3-5, P-R3-7 y P-R4-2. P-R4-1 cerrada después: envío programado 08:00–10:30 del día de entrega con route1 (E03b, §6.10) y confirmación de fecha por texto libre al reprogramar a otro día (M6c).

## 19. Modelo v4.3: especificación vigente (rev. 5)

Fuente: spec v4.3 §2.4, HU-01/02/07/10/14-20. Lo que no está en la spec se marca **[PROPUESTA UX]**.

### 19.1 Estado de la orden y chips (Consulta, Asignación y resumen de la traza)
La columna **WhatsApp** muestra **1 chip de estado** de la orden y, como mucho, **1 marca** adicional (Baja o Promesa incumplida). Estilo de chip sin cambios (§4.2.2).

| Estado de la orden | Chip visible | Ícono | Familia | Acción |
|---|---|---|---|---|
| `NUEVA` | — (solo en la traza) | — | — | — |
| `DATOS_INCOMPLETOS` | "Datos incompletos" | `fa-user-pen` | Ámbar | **Completar datos** (§4.3b; faltan nombre, dirección o celular válido) |
| `PROGRAMADA` | "Programada · {dd/mm} 08:00" | `fa-calendar-check` | Gris | — |
| `CONTACTANDO` | "Contactando · T{n}" | `fa-paper-plane` | Teal | — |
| `EN_CONVERSACION` | "En conversación" (con pin y paquete fuera del almacén: "Ubicación · espera almacén", cian) | `fa-comments` / `fa-location-dot` | Teal / Cian | — |
| `NO_DISPONIBLE_HOY` | "No disponible hoy" | `fa-moon` | Índigo | — |
| `PAUSA_AYUDA` | "Pide atención" | `fa-headset` | Rojo | **Marcar atención resuelta** (§4.3) |
| `SIN_WHATSAPP` | "Sin WhatsApp" | `fa-phone-slash` | Ámbar | **Completar datos** para corregir el celular |
| `LISTA_PARA_RUTA` | "Lista · R{n} {h:mm AM/PM}" (+ " · {dd/mm}" si no es hoy) | `fa-route` | Verde | — |
| `EN_RUTA` | "En ruta · R{n}" | `fa-motorcycle` | Azul | — |
| `DEVUELTA_A_SLS` | "Devuelta · recoordinando" | `fa-rotate-left` | Ámbar | — |
| `SIN_COORDINACION` | "Sin coordinación 48 h" · "Sin coordinación (2.ª devolución)" · "Sin coordinación · devolución sin contacto" · "Sin coordinación · ubicación recibida" | `fa-circle-pause` | Rojo | **Marcar como gestionada** (con nota; permiso de asignación) |
| `ENTREGADA` / `CANCELADA` | — / "Cancelada" | — / `fa-ban` | — / Gris | — |
| Marca | "Promesa incumplida · R{n}" (HU-14) | `fa-triangle-exclamation` | Rojo | — |
| Marca | "Baja" | `fa-bell-slash` | Gris | — |

- El `title` de "Sin coordinación" da el motivo y la fecha: "El bot dejó de contactar el {dd/mm h:mm}. Motivo: {48 h sin respuesta / no disponible / sin WhatsApp / 2.ª devolución}."
- "Sin WhatsApp" y "Datos incompletos" no avisan al comercio (D33). Texto fijo en la franja: "No se avisa al comercio en esta etapa."
- **Asignación:** se muestran los mismos chips de estado, en solo lectura. **Sin selector de ruta.**
- **Franja "Sin coordinación" en la traza** (como §4.3, borde rojo, `fa-circle-pause`): "Sin coordinación ({motivo}). El bot dejó de contactar al cliente el {dd/mm} a las {hora}. Gestione la entrega manualmente." + nota (500 caracteres) + **Marcar como gestionada** (`btn btn-outline-danger rounded-pill fw-bold`, ≥ 44 px). Confirmación `swal`: "¿Marcar la orden como gestionada? La marca se quitará y el bot no volverá a escribir al cliente." **[PROPUESTA UX]**
- **Franja "Sin WhatsApp"** (ámbar, `fa-phone-slash`): "El número {celular} no tiene WhatsApp o no puede recibir mensajes. Corrija el celular para que el bot vuelva a escribir." + **Completar datos** con el foco en Celular. Al corregir: E41 y T1 al nuevo número (sin superar 3 plantillas).

**Resumen de la traza ("Datos de entrega")**, sustituye la lista de §4.1:
- "✓ Ubicación recibida (confirma)" / "✗ Sin ubicación"
- "Ruta: R2 · 1:30 PM · hoy" / "Ruta ofrecida: R1 · 11:30 AM" / "Sin ruta"
- "Paquete: en almacén" / "Paquete: aún no llega al almacén"
- "Plantillas: {n} de 3 · Plazo: vence {día dd/mm h:mm}" (o "Plazo: no ha empezado")

### 19.2 Filtros de la Consulta
```
Coordinación WhatsApp: (Todas) (Pide atención) (Datos incompletos) (Sin WhatsApp) (Sin coordinación) (Promesa incumplida) (No disponible hoy) (Sin ubicación) (Listas) (En ruta) (Bajas)
```
- Mismo estilo y comportamiento que §4.2.3 b.
- "Sin coordinación" muestra el motivo en el chip (HU-16). "Sin ubicación" = `CONTACTANDO` + `EN_CONVERSACION` sin pin.
- Se retiran "Falta ubicación", "Reprogramadas", "Confirmadas" y "Con ubicación".

### 19.3 Pantalla "Listas por ruta" (HU-14, despachadores)
- **Acceso:** botón `btn btn-sm btn-outline-success rounded-pill fw-bold` con `fa-route`, "Listas por ruta", junto a "Bot WhatsApp" en la Consulta y en Asignación. Abre un modal `modal-xl modal-dialog-scrollable modal-fullscreen-md-down`, `rounded-4`, mismo patrón de §4.1.
- **Layout (bento de 4 tarjetas):** `row g-3`; `col-lg-3` (4 en fila), `col-md-6` (2 × 2), `col-12` en xs (apiladas en orden R1→R4). Tarjeta `bg-white border rounded-4 shadow-sm`.
```
┌ LISTAS POR RUTA · Hoy martes 15/12 ─────────────────────── [Actualizar] [X] ┐
│ ┌ R1 · 11:30 AM ──────┐ ┌ R2 · 1:30 PM ───────┐ ┌ R3 · 3:30 PM ─┐ ┌ R4 ┐ │
│ │ [Salió]  Corte 11:30│ │ [Abierta] Corte 1:30│ │ [Abierta]      │ │    │ │
│ │ 6 listas · 1 sin    │ │ 3 listas            │ │ 0 listas       │ │    │ │
│ │ asignar (promesa)   │ │                     │ │                │ │    │ │
│ │ 000123 Ana Pérez    │ │ 000130 Luis M.      │ │ Sin órdenes    │ │    │ │
│ │ Tienda X · 10:58    │ │ Tienda Y · 12:40    │ │ listas.        │ │    │ │
│ │ [Mapa] [Traza]      │ │ [Mapa] [Traza]      │ │                │ │    │ │
│ └─────────────────────┘ └─────────────────────┘ └────────────────┘ └────┘ │
└──────────────────────────────────────────────────────────────────────────────┘
```
- **Cabecera de tarjeta:** "R{n} · Salida {h:mm AM/PM}" (16 px/700), "Corte {h:mm}" (12 px `#4b5563`) y badge de estado: **Abierta** (verde), **Cerrada** (corte pasado, antes de la salida; ámbar), **Salió** (gris). Contador "{n} listas" con `role="status"`.
- **Filas:** número de factura (botón que abre la traza), cliente, empresa, hora del pin y estado de la factura (ASIGNADA o PENDIENTE). Acciones de 44×44: **Abrir en Google Maps** (pestaña nueva) y **Copiar coordenadas**. Las que pasaron de una ruta anterior sin asignar llevan el chip "Promesa incumplida · venía de R{m}" arriba de la lista.
- **Vacío:** "Sin órdenes listas para esta ruta." **Error:** "No se pudo cargar la lista de rutas." + **Reintentar**. **Carga:** esqueleto de 4 tarjetas; ≤ 3 s.
- **Actualizar:** botón manual; refresco automático cada 60 s solo con el modal visible, anunciado con `aria-live="polite"` ("Lista actualizada a las {hora}"). **[PROPUESTA UX]**
- Solo muestra órdenes con pin válido y paquete en almacén (HU-14). En feriado: "Hoy es feriado: no hay rutas."

### 19.4 Configuración: ventana, rutas, margen, corte y plazo (HU-10)
Sustituye §4.5.2 y §4.5.3 dentro del modal de §4.5.
```
│ VENTANA DE PLANTILLAS ─────────────────────────────────────────────────── │
│ Inicio [08:00]   Fin: 5:55 PM (salida de R4 − margen)   Los 7 días, salvo │
│ feriados.                                                                  │
│ RUTAS ─────────────────────────────────────────────────────────────────── │
│ R1 salida [11:30]  R2 salida [13:30]  R3 salida [15:30]  R4 salida [18:00] │
│ Margen de envío [5] min   Corte [0] min   Plazo de la orden [48] h        │
│ ┌ Ruta │ Salida   │ Entra si el pin llega antes de │ Último T1 que la ofrece┐│
│ │ R1   │ 11:30 AM │ 11:30 AM                        │ 11:25 AM               ││
│ │ …    │          │                                 │                        ││
│ │ R4   │ 6:00 PM  │ 6:00 PM                         │ 5:55 PM                ││
│ └──────────────────────────────────────────────────────────────────────────┘│
│ FERIADOS ─────────────────────────────── 3 próximos · [Gestionar feriados] │
```
- **Inicio de ventana:** `input type="time"` (por defecto 08:00). **Fin:** solo lectura, se recalcula en vivo.
- **Salidas R1–R4:** 4 `input type="time"` con `<label>` "Salida de la ruta {n}"; nombres fijos. Sin días: las rutas operan los 7 días.
- **Margen de envío:** `input type="number"` 1–120, ayuda "El primer mensaje que ofrece una ruta sale hasta estos minutos antes de su salida."
- **Corte:** `input type="number"` 0–119, ayuda "La orden entra en una ruta si el cliente envía su ubicación antes de la salida menos estos minutos."
- **Plazo de la orden:** horas (por defecto 48), ayuda "Pasado este plazo sin ubicación, el bot deja de escribir y la factura queda marcada «Sin coordinación 48 h»."
- **Tabla calculada** (`aria-live="polite"`), como en la spec §2.4.
- **Validaciones** (en línea + resumen `role="alert"`) **[PROPUESTA UX]**:
  - "Escribe la hora de salida de la ruta {n}." · "Las salidas deben ir en orden: R1 antes que R2, R2 antes que R3 y R3 antes que R4."
  - "La primera salida debe ser posterior al inicio de la ventana más el margen de envío."
  - "Escribe un margen de envío entre 1 y 120 minutos." · "Escribe un corte entre 0 y 119 minutos."
  - **"El corte debe ser menor que el margen de envío."** (spec HU-10)
  - "Escribe un plazo en horas mayor que 0."
- Historial (§4.5.6), ejemplos: "Margen de envío: 5 → 10 min", "Corte: 0 → 3 min", "Salida R2: 13:30 → 14:00", "Feriado agregado: 25/12/2026".
- Se retiran: Desde/Hasta 08:00–20:00, días de envío, días de entrega, días a ofrecer, franjas y la vista previa de la lista.

### 19.5 Feriados (HU-10, administradores)
- Modal secundario "Feriados" desde **Gestionar feriados** (§19.4), `modal-lg`, `rounded-4`.
- **Agregar:** `input type="date"` (`min` = hoy) + "Descripción (opcional)" (60 caracteres) + **Agregar feriado** (`btn-outline-success`, `fa-plus`).
- **Tabla** (DataTable compacta, más próxima primero): Fecha ("jueves 25/12/2026"), Descripción, Agregado por ("{usuario} · {dd/mm/aaaa}"), acciones **Editar** y **Quitar** (44×44, `aria-label` con la fecha). Pasadas en gris, sin acciones.
- **Ayuda fija:** "En un feriado no se ofrecen rutas, no se envían plantillas y no cuenta para el plazo de 48 h. Las respuestas del bot siguen siendo inmediatas."
- **Errores:** "No se puede agregar una fecha pasada." · "Esa fecha ya está registrada como feriado." · "No se pudo guardar el feriado." **Quitar:** `swal` "¿Quitar el feriado del {dd/mm/aaaa}? Ese día volverá a tener rutas." **Vacío:** "No hay feriados próximos."
- Cada alta, edición o baja queda en el historial con usuario y fecha.

### 19.6 Mensajes (usted, "Smart Logistic Solution")
Variables: {cliente} = primer nombre · {empresa} · {hora} = salida "11:30 AM" · {corte} = salida − corte · {día} = "hoy" o "el miércoles 16/12". Línea de baja: pie en botones/listas, cuerpo en solicitud de ubicación y en avisos.

| Código | Tipo | Cuándo | Texto |
|---|---|---|---|
| **T1** | Plantilla `delivery_coordination_first` (Utilidad, es_DO) | HU-01 | Encabezado "Hola {{customer_name}}, somos Smart Logistic Solution." · "Tenemos su paquete de {{company_name}} listo para entregar. Envíenos su ubicación antes de las {{cutoff_time}} para confirmar y sale {{delivery_day}} en la ruta de las {{route_time}}. Si la envía más tarde, sale en la siguiente ruta disponible." · Botones "Enviar ubicación para confirmar" / "No estaré disponible" |
| **T2** | Plantilla `delivery_coordination_reminder` | HU-15, día 2 a las 08:00 | "Aún no hemos coordinado la entrega de su paquete de {{company_name}}. Envíenos su ubicación antes de las {{cutoff_time}} para confirmar y sale {{delivery_day}} en la ruta de las {{route_time}}." · mismos botones |
| **T3** | Plantilla `delivery_coordination_last_notice` | HU-15, día 3 a las 08:00 | "Este es nuestro último aviso sobre su paquete de {{company_name}}. Envíenos su ubicación antes de las {{deadline_time}} del {{deadline_date}} para programar la entrega. Después de esa hora no podremos programarla automáticamente." · mismos botones |
| **B1** | Botones (menú libre) | Texto libre (máx. 1 cada 30 min) | "Gracias, {cliente}. Para coordinar la entrega de su paquete de {empresa}, elija una opción:" · Botones "Enviar ubicación" / "No estaré disponible" / "Pedir ayuda" · pie de baja **[PROPUESTA UX]** (botones de la spec) |
| **B2** | Solicitud de ubicación | Pulsa "Enviar ubicación para confirmar", "Enviar ubicación" o un botón retirado | "Comparta la ubicación donde va a recibir su paquete." (spec) + "Puede enviar su ubicación actual o elegir otro punto en el mapa.\n\nResponda BAJA si no desea recibir más mensajes" **[PROPUESTA UX]** |
| **B3** | Texto | Pin válido, paquete en almacén, ruta de hoy | "Listo, {cliente}. Su paquete sale hoy en la ruta de las {hora} hacia la ubicación que nos envió." (spec) |
| **B3b** | Texto | Pin después de la salida de la ruta ofrecida | "La ruta de las {hora1} ya salió. Su paquete sale hoy en la ruta de las {hora2} hacia la ubicación que nos envió." (spec) |
| **B3c** | Texto | Pin después de la última salida | "Listo, {cliente}. Su paquete sale el {día dd/mm} a las {hora R1} hacia la ubicación que nos envió." (spec) |
| **B4** | Texto | Pin con el paquete aún en DESPACHADA | "Recibimos su ubicación. Su paquete sale en la primera ruta disponible cuando llegue a nuestro almacén." (spec) |
| **B4b** | Texto | Paquete llega al almacén con la ventana abierta | "Su paquete ya está en nuestro almacén y sale {día} en la ruta de las {hora}." **[PROPUESTA UX]** |
| **B5** | Texto | "No estaré disponible" | "Entendido, {cliente}. Le escribiremos {mañana / el {día dd/mm}} a partir de las 8:00 AM para coordinar la entrega. Si puede recibirlo antes, envíenos su ubicación aquí." **[PROPUESTA UX]** |
| **B6** | Botones | Retoma tras "No disponible" (08:00, ventana abierta) o equivalente libre de T2/T3 | "Buenos días, {cliente}. ¿Podemos entregarle hoy su paquete de {empresa}? Envíenos su ubicación antes de las {corte} y sale en la ruta de las {hora}." · botones de B1 **[PROPUESTA UX]** |
| **B7** | Solicitud de ubicación | Aviso libre 45 min antes del corte (máx. 1 por ruta y 2 al día, solo a quien respondió) | "Solo falta su ubicación para que su paquete salga en la ruta de las {hora}. Envíela antes de las {corte}.\n\nResponda BAJA si no desea recibir más mensajes" **[PROPUESTA UX]** |
| **B8** | Solicitud de ubicación | Pin fuera de rango (1 vez) | "No pudimos leer esa ubicación. ¿Puede enviarla de nuevo con el botón de abajo?" + baja |
| **B9** | Texto | Ubicación en tiempo real (máx. 1) | "Envíe su ubicación fija (no en tiempo real)." (spec) |
| **B10** | Texto | Promesa incumplida, ventana abierta | "Su paquete no pudo salir en la ruta de las {hora1}. Sale en la ruta de las {hora2}. Disculpe la demora." **[PROPUESTA UX]** |
| **B11** | Solicitud de ubicación (o T2/plantilla Utilidad si la ventana está cerrada) | 1.ª devolución aceptada (HU-18) | "No pudimos entregar su paquete de {empresa}. Si desea recibirlo, envíenos de nuevo su ubicación para confirmar y sale en la primera ruta disponible." **[PROPUESTA UX]** |
| **B12** | Texto | Pin con la orden en "Sin coordinación" (1 vez) | "Recibimos su ubicación. Nuestro equipo coordinará su entrega." (spec) |
| **B13** | Botones | Orden nueva del mismo celular con la ventana abierta | "Llegó otro paquete de {empresa}. ¿Lo enviamos junto a la misma ubicación?" (spec) · Botones "Sí, misma ubicación" / "Otra ubicación" **[PROPUESTA UX]** |
| **M9** | Texto | "Pedir ayuda" en horario | "Una persona de nuestro equipo le contactará pronto por este medio o por teléfono. Mientras tanto, guardamos en su pedido todo lo que nos escriba aquí." |
| **M9b** | Texto | "Pedir ayuda" fuera de horario | "Le contactaremos a partir de las 08:00 AM." (spec) |
| **M10** | Texto | BAJA / STOP | "Listo, {cliente}. No le enviaremos más mensajes por WhatsApp. Su pedido sigue su curso normal." |
| **M13** | Texto | Factura no activa (máx. 1 cada 30 min) | "Este pedido ya fue entregado o cerrado. Si tiene alguna duda, comuníquese con {empresa}." |
| **M11** | Plantilla `nps_post_delivery` (Marketing) | E. CLIENTE | Texto y 3 botones de rev. 4 (§6.2), en "usted" según la plantilla aprobada |
| **M11b / M11c / M12** | Texto | Encuesta | "Gracias, {cliente}. Si desea, cuéntenos en un mensaje el motivo de su respuesta." / "Para registrar su opinión, pulse una de las opciones o respóndanos con un número del 0 al 10." / "Gracias por su opinión, {cliente}. Nos ayuda a mejorar cada entrega." |

- **Retirados:** M0, M0-a, M0-b, M1, M1b, M2, M2b, M2c, M3, M3c, M4 (pasa a B8), M5, M5b, M6, M6b, M6c.
- **Límites:** "No estaré disponible" = 20 (límite de botón interactivo, justo); "Enviar ubicación" = 16; "Sí, misma ubicación" = 19; "Otra ubicación" = 14. En plantilla, "Enviar ubicación para confirmar" = 31 (riesgo de la spec; alternativa "Enviar ubicación").
- **Paso de ruta:** 0 mensajes (solo E31 en la traza).

### 19.7 Eventos nuevos de la traza
| Código | Título | Ícono | Familia | Detalle |
|---|---|---|---|---|
| E04 (rev. 5) | "T{n} enviada · {plantilla}" | `fa-brands fa-whatsapp` | Teal | Variables (corte, ruta, día) y marcas; "Plantillas: {n} de 3" |
| E11 (rev. 5) | "Ubicación recibida · confirma la entrega" | `fa-location-dot` | Cian | Coordenadas, mapa y copiar; "Sin pulsar botón" si llegó sola |
| E29 | "Ruta ofrecida: R{n} · salida {hora} · corte {corte}" | `fa-route` | Teal | Va junto a E04 |
| E30 | "Ruta asignada por el sistema: R{n} · salida {hora} ({hoy / dd/mm})" | `fa-route` | Verde | Sustituye a E28 |
| E31 | "Pasa a R{n}: salida de R{m} sin coordinar" | `fa-forward` | Gris | "Sin mensaje al cliente" |
| E32 | "Coordinación: {estado anterior} → {estado nuevo}" | `fa-diagram-next` | Azul | Estados en texto legible (no el código) |
| E33 | "Plazo: empieza {dd/mm h:mm} · vence {dd/mm h:mm}" · "Plazo congelado: feriado {dd/mm}" · "Cierre aplazado: atención pendiente" | `fa-hourglass-start` | Gris | — |
| E34 | "Sin coordinación: {motivo}" | `fa-circle-pause` | Rojo | "El bot deja de contactar. Gestión manual." |
| E35 | "Marcada como gestionada" | `fa-clipboard-check` | Verde | Usuario y nota |
| E36 | "Devolución aceptada: nueva coordinación (1 de 1)" · "2.ª devolución: sin nueva coordinación" · "Devolución sin contacto posible" | `fa-rotate-left` | Ámbar | Enlace al número de solicitud, si existe |
| E37 | "Promesa incumplida: R{n} salió sin factura asignada" | `fa-triangle-exclamation` | Rojo | "Pasa a R{m}." |
| E38 | "Envío omitido: {motivo}" (amplía E05) | `fa-ban` | Ámbar | "fuera del margen de envío" · "este celular ya recibió una plantilla hoy" · "máximo de 3 plantillas" · "T1 y T2 sin entregar" · "calidad del número" · "agrupada con la factura {N}" · "feriado" |
| E39 | "El cliente no estará disponible hoy" | `fa-moon` | Índigo | "Se retoma el {día dd/mm} a las 8:00 AM." |
| E40 | "Primer contacto programado para el {dd/mm} 08:00" | `fa-calendar-check` | Gris | "Ya no alcanza ninguna ruta de hoy (último envío 5:55 PM)." Sustituye a E03b |
| E41 | "Celular corregido: {antes} → {después}" | `fa-user-check` | Azul | Usuario; le sigue E04 |

### 19.8 Diagrama del flujo (v4.3)
```mermaid
flowchart TD
    A["Factura pasa a DESPACHADA o PENDIENTE (lo primero)"] --> B{"¿Nombre, dirección y celular válido?"}
    B -- "No" --> DI["DATOS_INCOMPLETOS: marca + Completar datos (sin aviso al comercio)"]
    DI --> A2["Personal completa: E27"] --> C
    B -- "Sí" --> C{"¿Feriado o después de 5:55 PM?"}
    C -- "Sí" --> PR["PROGRAMADA: 08:00 del siguiente día hábil (E40)"] --> T1
    C -- "No" --> T1["T1: ruta ofrecida = primera con último envío no pasado. Arranca el plazo"]
    T1 --> MR{"Respuesta de Meta"}
    MR -- "131026" --> SW["SIN_WHATSAPP: marca + Completar datos"]
    MR -- "Plantilla en pausa o bot apagado" --> FZ["No se envía, el plazo no corre, alerta"]
    MR -- "Aceptada" --> CT["CONTACTANDO"]
    CT --> R{"¿Qué hace el cliente?"}
    R -- "Botón Enviar ubicación" --> B2["B2 solicitud de ubicación: EN_CONVERSACION"] --> R
    R -- "Pin válido" --> AL{"¿Paquete en almacén?"}
    AL -- "No" --> B4["B4: espera almacén"] --> AL2["Pasa a PENDIENTE"] --> LS
    AL -- "Sí" --> LS["LISTA_PARA_RUTA: primera ruta con corte abierto (E30) + B3/B3b/B3c"]
    LS --> AS{"¿Factura ASIGNADA antes de la salida?"}
    AS -- "Sí" --> ER["EN_RUTA"]
    AS -- "No" --> PI["Promesa incumplida: pasa a la siguiente ruta (E37, B10 si hay ventana)"] --> AS
    R -- "No estaré disponible" --> ND["NO_DISPONIBLE_HOY + B5. 08:00 siguiente día hábil: B6 o plantilla"] --> R
    R -- "Pedir ayuda" --> PA["PAUSA_AYUDA + M9/M9b. El pin se anota"]
    R -- "Texto libre" --> B1["B1 menú (máx. 1 cada 30 min)"] --> R
    R -- "Nada" --> NR{"¿Llega el corte?"}
    NR -- "Sí" --> PS["Paso silencioso a la siguiente ruta (E31)"] --> R
    NR -- "08:00 del día siguiente" --> TN{"¿Menos de 3 plantillas, sin BAJA y T1/T2 entregadas?"}
    TN -- "Sí" --> T23["T2 o T3 (o B6 libre si la ventana sigue abierta)"] --> R
    TN -- "No" --> R
    R -- "Vence el plazo de 48 h sin pin" --> SC["SIN_COORDINACION: marca Sin coordinación 48 h. 0 mensajes más"]
    SC --> GM["Despacho: Marcar como gestionada (E35)"]
    SC -- "El cliente envía pin" --> B12["B12 + marca · ubicación recibida (sin ruta automática)"]
    ER --> EN{"¿Resultado en la puerta?"}
    EN -- "E. CLIENTE" --> M11["nps_post_delivery (Marketing)"]
    EN -- "1.ª devolución aceptada" --> DV["DEVUELTA_A_SLS + B11 (o plantilla, dentro de 3) → EN_CONVERSACION"] --> R
    EN -- "2.ª devolución aceptada" --> SC2["SIN_COORDINACION (2.ª devolución)"]
```

### 19.9 Accesibilidad y responsive de lo nuevo
- Chips y estados con texto e ícono (§9); la tarjeta de ruta no depende del color del badge (texto "Abierta / Cerrada / Salió").
- Tabla calculada de la configuración y contador de "Listas por ruta" con `aria-live="polite"`. Campos numéricos con `inputmode="numeric"` y unidades en el `<label>` ("Margen de envío (minutos)").
- Orden de foco de "Listas por ruta": Actualizar → R1 → R2 → R3 → R4 (dentro de cada tarjeta: filas en orden de hora del pin). Escape cierra y devuelve el foco al botón.
- xs: tarjetas apiladas, acciones a 44×44 en una línea; la tabla calculada pasa a tarjetas por ruta con `data-label`.

### 19.10 Fuera de esta etapa (spec §12)
No se diseñan: estados de retorno (POR RETORNAR / RETORNADA), avisos al comercio en `Home_Empresas` (S9), costo y canal del retorno, capacidad por ruta ni elección de ruta por el cliente.

## 20. Cambios rev. 5 (08/12/2026)
1. **Modelo v4.3:** el cliente no elige ruta. Se retiran «Reprogramar», la lista de rutas (§6.4), M5/M5b/M6/M6b/M6c, el chip "Reprogramada", `route1..4`, `next_day`, la configuración de franjas y §6.8/§6.10.
2. **Ubicación = confirmación.** Plantillas T1–T3 (Utilidad, es_DO) con los botones "Enviar ubicación para confirmar" / "No estaré disponible"; menú libre "Enviar ubicación" / "No estaré disponible" / "Pedir ayuda". Todo en "usted" y con la marca "Smart Logistic Solution" (§19.6).
3. **Estados de la orden como chips** y nuevas marcas: "Sin coordinación 48 h", "Sin coordinación (2.ª devolución)", "Promesa incumplida", "No disponible hoy", "Programada" (§19.1, §19.2). Franjas "Sin coordinación" (Marcar como gestionada) y "Sin WhatsApp" (Completar datos), sin aviso al comercio.
4. **Traza:** eventos E29–E41 (ruta ofrecida/asignada, paso silencioso, plazo, devoluciones, promesa incumplida, omitidos antispam, programado 08:00) y nuevo resumen "Datos de entrega" (§19.7).
5. **Pantalla "Listas por ruta"** (bento de 4 tarjetas) para el despacho (§19.3).
6. **Configuración:** inicio de ventana, salidas R1–R4 (11:30, 13:30, 15:30, 18:00), margen de envío (5), corte (0), plazo (48 h), tabla calculada y validación "corte < margen" (§19.4). **Pantalla de feriados** (§19.5).
7. **Diagrama** nuevo (§19.8): último T1 a las 5:55 PM, después a las 08:00 del día siguiente; paso de ruta sin mensaje; 48 h → "Sin coordinación"; 1 recoordinación tras devolución.
8. §17 cerrada. Avisos al comercio, estados de retorno y costo del retorno quedan para la siguiente etapa (§19.10).

**Preguntas abiertas (rev. 5, no bloquean al architect):**
- **P-R5-1.** Aprobar los textos [PROPUESTA UX] de §19.6: B1, B2 (añadido), B4b, B5, B6, B7, B10, B11 y los botones de B13.
- **P-R5-2.** Textos de las franjas y confirmaciones nuevas (§19.1) y de la pantalla de feriados (§19.5).
- **P-R5-3.** Refresco automático de "Listas por ruta" cada 60 s (§19.3).
- **P-R5-4 (dueño en Meta, requisito previo de la spec).** Si el botón de 31 caracteres no se admite, "Enviar ubicación".

Diseño UX listo para el arquitecto
