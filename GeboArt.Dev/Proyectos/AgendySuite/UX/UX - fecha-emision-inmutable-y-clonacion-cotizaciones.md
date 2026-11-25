---
tags: [AgendySuite, ux, ui, cotizaciones]
fecha: 2026-11-25
estado: Diseño completado — Listo para Arquitectura
spec: "[[Spec - fecha-emision-inmutable-y-clonacion-cotizaciones]]"
---

# UX - Fecha de Emisión Inmutable y Clonación de Cotizaciones

Proyecto: [[AgendySuite]]  
Spec de referencia: [[Spec - fecha-emision-inmutable-y-clonacion-cotizaciones]]

---

## 1. Resumen de Decisiones de Diseño (Alineadas con Aprobación del Dueño)

1. **Precedencia de fecha manual**: El borrador permite elegir entre **Automática al enviar** (por defecto) y **Fecha manual**. Si el usuario asigna una fecha manual, la UI confirma explícitamente que esa fecha se conservará como definitiva al enviar. Si queda en automático, se sellará con la fecha/hora exacta del envío oficial (Drive + correo) con 100% de coincidencia en el PDF.
2. **Inmutabilidad completa post-envío**: Al completarse el respaldo en Google Drive y el envío por correo, **toda la cotización pasa a modo solo lectura** (sin botón "Editar", con bloqueo defensivo en `/cotizaciones/editar/[id]` y sello visual discreto en `/cotizaciones/[id]`).
3. **"Usar como referencia"**: Disponible para estados `Enviada`, `Facturada` y `Anulada`, tanto en el listado (`/cotizaciones`) como en la vista de detalle (`/cotizaciones/[id]`) y en el estado bloqueado de `/cotizaciones/editar/[id]`.

---

## 2. Mapa de Flujos de Usuario

```mermaid
flowchart TD
    A["Listado /cotizaciones"] -->|"Nueva Cotización"| B["/cotizaciones/nueva"]
    A -->|"Usar como referencia\n(Enviada, Facturada, Anulada)"| C["/cotizaciones/nueva?referencia_id=ID"]
    A -->|"Editar (solo Borrador no sellado)"| D["/cotizaciones/editar/ID"]
    A -->|"Ver Detalles"| E["/cotizaciones/ID"]

    B -->|"Fecha: Automática (default) o Manual"| F["Guardar Borrador o Generar"]
    C -->|"Banner referencia + Datos precargados\nFecha: Automática (editable)"| F

    D -->|"¿Cotización sellada/inmutable?"| G{"Verificación"}
    G -->|"No (Borrador editable)"| H["Formulario editable con control de fecha"]
    G -->|"Sí (Enviada sellada / Facturada / Anulada)"| I["Vista Bloqueada Solo Lectura\nCTA: Usar como referencia / Volver"]

    E -->|"¿Sellada?"| J{"Estado"}
    J -->|"No (Borrador)"| K["Acciones: Editar, Guardar en Drive, Enviar Correo"]
    J -->|"Sí (Enviada / Facturada / Anulada)"| L["Banner sobrio Lock + Ocultar Editar\nCTA destacado: Usar como referencia"]

    I -->|"Usar como referencia"| C
    L -->|"Usar como referencia"| C
```

---

## 3. Diseño Detallado por Pantalla y Componente

### 3.1. Componente Reutilizable: Control de Fecha de Emisión (`FechaEmisionControl`)

Se integra en la sección **Información General** de `/cotizaciones/nueva` y `/cotizaciones/editar/[id]` (ocupando la 3ª columna del grid `lg:grid-cols-3`, o en un bloque compacto de 2 columnas en pantallas medianas junto a Cliente y Suplidor).

#### Wireframe ASCII — Estado A: Automática al enviar (por defecto)

```text
+-------------------------------------------------------------------+
| Fecha de Emisión                                  [Automática]    |
| +-------------------------------+-------------------------------+ |
| | (*) Automática al enviar      | ( ) Fecha manual              | |
| +-------------------------------+-------------------------------+ |
| +---------------------------------------------------------------+ |
| | (i) Se fijará automáticamente al enviar por correo            | |
| |     Validez: 30 días a partir de la fecha de envío            | |
| +---------------------------------------------------------------+ |
+-------------------------------------------------------------------+
```

#### Wireframe ASCII — Estado B: Fecha manual

```text
+-------------------------------------------------------------------+
| Fecha de Emisión                                      [Manual]    |
| +-------------------------------+-------------------------------+ |
| | ( ) Automática al enviar      | (*) Fecha manual              | |
| +-------------------------------+-------------------------------+ |
| +---------------------------------------------------------------+ |
| |  01 / 12 / 2026                                      [cal]    | |
| +---------------------------------------------------------------+ |
| (✓) Vence el 31/12/2026 (30 días de validez)                      |
|     Esta fecha se conservará como definitiva al enviar.           |
+-------------------------------------------------------------------+
```

#### Especificación UI (Tailwind + Lucide Icons)
- **Segmented Control** (`role="radiogroup"`, `aria-label="Modo de fecha de emisión"`):
  - Contenedor: `grid grid-cols-2 p-1 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700`
  - Opción activa: `bg-white dark:bg-slate-800 text-slate-900 dark:text-white shadow-sm font-semibold`
  - Opción inactiva: `text-slate-500 dark:text-slate-400 hover:text-slate-700 dark:hover:text-slate-200 font-medium`
  - Iconos: `Clock` (`w-3.5 h-3.5`) para **Automática al enviar** y `Calendar` (`w-3.5 h-3.5`) para **Fecha manual**.
- **Panel Automático**:
  - Contenedor: `mt-2 px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200/80 dark:border-slate-700/80 text-xs`
  - Línea principal: `<Info className="w-3.5 h-3.5 text-primary shrink-0 mt-0.5" />` + *"Se fijará automáticamente al enviar por correo"*.
  - Línea secundaria: *"Validez: **{validez_dias} días** a partir del envío"*.
- **Panel Manual**:
  - Input nativo `<input type="date" />`: `mt-2 w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm focus:ring-2 focus:ring-primary/50 focus:border-primary outline-none transition-all`.
  - Si el usuario cambia de `Automática` a `Manual` y no había fecha previa, prellenar el input con la fecha local de hoy (`YYYY-MM-DD`) para evitar un campo vacío inválido.
  - Feedback en vivo (`aria-live="polite"`):
    - `text-xs text-slate-600 dark:text-slate-300 mt-1.5 flex items-center gap-1.5` con `<CalendarCheck className="w-3.5 h-3.5 text-emerald-600 dark:text-emerald-400" />`:
      *"Vence el **{DD/MM/YYYY}** ({validez_dias} días de validez)"*.
    - Micro-copy de regla de negocio (`text-[11px] text-slate-500 dark:text-slate-400 mt-0.5`):
      *"Esta fecha se conservará como definitiva al enviar."*
- **Validación**:
  - Si modo === `manual` y el input está vacío al intentar guardar, mostrar `toast.error("Selecciona una fecha de emisión manual o cambia a modo automático")` y enfocar el input.

---

### 3.2. Creación de Cotización y Flujo "Usar como referencia" (`/cotizaciones/nueva`)

Cuando la ruta incluye `?referencia_id=[id]`:

#### Wireframe ASCII — Banner de Referencia

```text
+-------------------------------------------------------------------------+
| [CopyPlus] Creada tomando como referencia la cotización CT260000015     |
|            Los datos fueron precargados como un borrador independiente. |
|                                      [Ver original ↗]   [×]             |
+-------------------------------------------------------------------------+
```

#### Especificación UI y Comportamiento
- **Ubicación**: Justo debajo del header (`Nueva Cotización`) y encima del contenedor del formulario.
- **Estilo del Banner**:
  - `flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-indigo-50/80 dark:bg-indigo-950/40 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-900 dark:text-indigo-200 animate-in fade-in slide-in-from-top-2 duration-300`
  - Icono izquierdo: `CopyPlus` (`w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0`).
  - Texto: *"Creada tomando como referencia la cotización **CT260000015**"* + subtexto discreto *"Los cambios aquí no afectan el documento original."*
  - Acción secundaria: `<Link href="/cotizaciones/[referencia_id]" target="_blank">` con icono `ExternalLink` (`w-3.5 h-3.5`) *"Ver original"*.
  - Botón cerrar banner (`X`, `aria-label="Ocultar aviso de referencia"`): solo oculta el banner visual, no limpia los datos cargados.
- **Estado de carga de referencia**:
  - Mientras se obtiene `GET /cotizaciones/[referencia_id]`, mostrar un skeleton ligero o indicador inline *"Cargando datos de referencia..."* para evitar que el usuario empiece a escribir antes de la precarga.
  - Si `referencia_id` no existe o falla la petición: mostrar `toast.error("No se pudo cargar la cotización de referencia")` y continuar como cotización nueva en blanco.
- **Datos precargados obligatorios**:
  - `cliente_id`, `suplidor_id`, `validez_dias`, `notas`, `tipo_ecf`.
  - `detalles`: cada ítem con `producto_id`, `descripcion`, `unidad`, `cantidad`, `precio_unitario`, `tasa_itbis`, `descuento`, `nota` y `nota_abierta: Boolean(d.nota)`.
  - **NO precargar**: `documento_suplidor_url`, `google_drive_url`, `numero_cotizacion`, `estado`, ni `fecha_emision`.
  - **Fecha de emisión**: inicia en modo **Automática al enviar** (editable por el usuario).

---

### 3.3. Edición de Borrador y Guardia Solo Lectura (`/cotizaciones/editar/[id]`)

#### Caso A: Cotización Editable (Borrador no sellado)
- Muestra el formulario habitual con el nuevo `FechaEmisionControl` en la sección superior:
  - Si la cotización tiene fecha manual definida → inicia en modo **Fecha manual** con esa fecha cargada y el cálculo en vivo de vencimiento.
  - Si la cotización está en modo automático → inicia en modo **Automática al enviar**.
- Los botones superiores mantienen su flujo (`Guardar Borrador`, `Guardar Cambios`, `Guardar y enviar`).

#### Caso B: Cotización Sellada / Solo Lectura (Acceso directo por URL a `/cotizaciones/editar/[id]`)
Aplica cuando la cotización fue sellada (Drive + correo completados) o se encuentra en estado `Facturada` o `Anulada` (o `Enviada` inmutable).

#### Wireframe ASCII — Pantalla de Bloqueo Solo Lectura

```text
  ← Volver al detalle

        +-------------------------------------------------------+
        |                        ( 🔒 )                         |
        |                                                       |
        |       Cotización sellada en modo solo lectura         |
        |                                                       |
        |  La cotización #CT260000015 fue respaldada en Google  |
        |  Drive y enviada al cliente el 25/11/2026. Para       |
        |  preservar su integridad, no puede ser modificada.    |
        |                                                       |
        |  +-------------------------------------------------+  |
        |  |  Emitida: 25/11/2026   |   Estado: Enviada      |  |
        |  +-------------------------------------------------+  |
        |                                                       |
        |  [ + Usar como referencia ]     [ ← Volver al detalle]|
        +-------------------------------------------------------+
```

#### Especificación UI
- Contenedor centrado: `max-w-xl mx-auto mt-10 bg-white dark:bg-slate-800 rounded-3xl shadow-sm border border-slate-200 dark:border-slate-700 p-8 sm:p-10 text-center space-y-6`.
- Icono: círculo `w-16 h-16 mx-auto rounded-2xl bg-slate-100 dark:bg-slate-700/60 flex items-center justify-center` con `<Lock className="w-8 h-8 text-slate-600 dark:text-slate-300" />`.
- Título: `text-xl sm:text-2xl font-bold text-slate-900 dark:text-white` → *"Cotización sellada en modo solo lectura"*.
- Descripción adaptada según estado:
  - `Enviada` (sellada): *"La cotización **#{numero}** fue respaldada en Google Drive y enviada por correo el **{fecha}**. Para preservar su validez comercial, no admite modificaciones."*
  - `Facturada`: *"La cotización **#{numero}** ya fue convertida en factura y no puede editarse."*
  - `Anulada`: *"La cotización **#{numero}** está anulada y no puede editarse."*
- Resumen contextual (pill/card `bg-slate-50 dark:bg-slate-900/50 rounded-xl p-3.5 border border-slate-100 dark:border-slate-700 flex items-center justify-center gap-6 text-xs text-slate-600 dark:text-slate-400`): Fecha de emisión + Badge de estado.
- Acciones:
  - CTA Primario: `<button>` → **Usar como referencia** (`CopyPlus`, `bg-primary hover:bg-primary-hover text-white px-5 py-2.5 rounded-xl font-medium shadow-sm`) → navega a `/cotizaciones/nueva?referencia_id=${id}`.
  - CTA Secundario: `<Link href="/cotizaciones/${id}">` → **Volver al detalle** (`bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 px-5 py-2.5 rounded-xl font-medium`).

---

### 3.4. Vista de Detalle (`/cotizaciones/[id]`)

#### Barra de Acciones Superior (`print:hidden`)

| Acción | Borrador (editable) | Enviada (sellada) | Facturada | Anulada |
| :--- | :---: | :---: | :---: | :---: |
| **Facturar** | ✅ | ✅ | ❌ | ❌ |
| **Registrar anticipo** | ✅ | ✅ | ❌ | ❌ |
| **Editar** (`Pencil`) | ✅ | ❌ *(oculto)* | ❌ *(oculto)* | ❌ *(oculto)* |
| **Usar como referencia** (`CopyPlus`) | ❌ | ✅ *(destacado)* | ✅ *(CTA principal)* | ✅ *(CTA principal)* |
| **Anular** (`XCircle`) | ✅ | ✅ | ❌ | ❌ |
| **Imprimir / Descargar / Copiar Enlace** | ✅ | ✅ | ✅ | ✅ |
| **Guardar en Drive** | ✅ | ✅ *(si no tiene respaldo)* | ❌ / opcional | ❌ |
| **Enviar Correo** (`Send`) | ✅ *(sella al completar)* | ✅ *(reenvío sin alterar fecha)* | ❌ | ❌ |

> [!IMPORTANT]
> Estilo del botón **"Usar como referencia"** en `/cotizaciones/[id]`:
> - En estado `Enviada`: `bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-700/50 px-3 sm:px-4 py-2 text-sm font-medium rounded-xl inline-flex items-center gap-2 whitespace-nowrap`.
> - En estados `Facturada` y `Anulada` (donde no hay botón primario "Enviar Correo"): elevar a botón primario `bg-primary hover:bg-primary-hover text-white shadow-sm shadow-primary/20` para guiar al usuario a reutilizar el presupuesto.

#### Banner Sobrio de Documento Sellado (`print:hidden`)
Ubicado entre la barra de acciones superior y el contenedor `#pdf-content` (`max-w-4xl mx-auto`). Visible únicamente cuando la cotización es inmutable (`fecha_emision_sellada === true` o `estado` en `['Enviada', 'Facturada', 'Anulada']` según bandera del backend).

```text
+-----------------------------------------------------------------------------+
| [Lock] Documento sellado e inmutable · Emitida el 25/11/2026                |
|                               ¿Necesitas cambios? Usar como referencia →    |
+-----------------------------------------------------------------------------+
```

- Contenedor: `max-w-4xl mx-auto px-4 py-3 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200/80 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm print:hidden`.
- Izquierda: `<Lock className="w-4 h-4 text-slate-500 dark:text-slate-400 shrink-0" />` + texto `text-slate-600 dark:text-slate-300`:
  *"Documento sellado e inmutable · Fecha de emisión: **{DD/MM/YYYY}**"*.
- Derecha: enlace ligero `<Link href="/cotizaciones/nueva?referencia_id=${cotizacion.id}">` con `text-xs font-semibold text-primary hover:underline inline-flex items-center gap-1`: *"¿Necesitas cambios? Usar como referencia →"*.

#### Bloque "Detalles de Cotización" en el Papel A4 (`#pdf-content`)
- **Mantener limpio y formal para el cliente**: NO incluir iconos de candado ni avisos internos dentro de `#pdf-content`.
- **Cuando es Borrador con fecha automática** (aún sin enviar):
  - En pantalla, mostrar la fecha proyectada actual (`DD/MM/YYYY`) o *"Por definir al enviar"* en la vista previa; al pulsar **Enviar Correo**, el flujo debe asegurar que el PDF capturado (`#pdf-content`) ya muestre la **fecha exacta sellada** antes de subir a Drive y enviar por correo (100% de coincidencia entre BD, PDF y correo).

---

### 3.5. Listado de Cotizaciones (`/cotizaciones`)

#### Columnas `Fecha` y `Vence en`
- **Cotización con fecha definida o sellada**:
  - `Fecha`: `DD/MM/YYYY` + micro-icono `<Lock className="w-3 h-3 text-slate-400 inline ml-1.5" />` con `title="Fecha sellada e inmutable"` cuando esté sellada.
  - `Vence en`: `DD/MM/YYYY` calculado con `fecha_emision + validez_dias`.
- **Borrador con fecha automática (pendiente de envío)**:
  - `Fecha`: `<span className="italic text-slate-400 dark:text-slate-500 text-xs">Al enviar</span>`
  - `Vence en`: `<span className="italic text-slate-400 dark:text-slate-500 text-xs">{validez_dias || 30} días tras envío</span>`

#### Columna `Acciones`
- Mejorar accesibilidad del contenedor de acciones: cambiar `opacity-0 group-hover:opacity-100` a `opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:focus-within:opacity-100` (visible en móvil y accesible por teclado).
- Reglas de visibilidad por estado:
  - **Editar** (`Pencil`): visible **solo** cuando la cotización NO está sellada y su estado es `Borrador` (nunca en `Enviada` sellada, `Facturada` ni `Anulada`).
  - **Usar como referencia** (`CopyPlus`): visible cuando `cot.estado` está en `['Enviada', 'Facturada', 'Anulada']`.
    - `onClick={() => router.push(\`/cotizaciones/nueva?referencia_id=${cot.id}\`)}`
    - `title="Usar como referencia"` y `aria-label={\`Usar cotización ${cot.numero_cotizacion} como referencia\`}`
    - Clases: `p-2 text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary/50`.

---

## 4. Estados Vacíos, Carga y Errores (Edge Cases)

| Escenario | Comportamiento UX Esperado |
| :--- | :--- |
| **Fallo al subir a Drive o enviar correo** | La cotización permanece editable (no se muestra banner de sellado ni se oculta "Editar"). Toast de error claro indicando qué paso falló para permitir reintento. |
| **Solo respaldo en Drive sin envío de correo** | La cotización sigue editable (criterio H2 — Escenario 2.4). No se bloquea hasta completar ambos pasos (Drive + correo). |
| **Cotización histórica ya `Enviada` o `Facturada`** | Se renderiza como sellada/inmutable (sin botón Editar, con banner `Lock` y botón "Usar como referencia"), preservando su fecha original intacta. |
| **Precarga de referencia con cliente inactivo o borrado** | Si `cliente_id` no aparece en la lista activa, mantener el valor o notificar con `toast.warning("Verifica el cliente seleccionado")` sin romper el formulario. |
| **Modo manual sin fecha seleccionada** | Validación inline + `toast.error` impidiendo enviar el formulario con fecha manual vacía. |
| **Dispositivos móviles (< 640px)** | El segmented control `Automática / Manual` se apila o ajusta sin desbordar; los botones de acciones en tabla permanecen visibles (`opacity-100 sm:opacity-0`); el banner de sellado cambia a `flex-col`. |

---

## 5. Checklist de Accesibilidad (WCAG 2.1 AA)

- [x] **Contraste de color**: Todos los textos, badges y banners cumplen relación ≥ 4.5:1 en Light Mode y Dark Mode (`slate-600/slate-900` sobre `slate-50/white`; `slate-300/white` sobre `slate-800/900`).
- [x] **Navegación por teclado**: `role="radiogroup"` en el selector de modo de fecha, `focus-visible:ring-2 focus-visible:ring-primary/50` en botones interactivos, y `focus-within:opacity-100` en las filas de la tabla.
- [x] **Lectores de pantalla**: `aria-label` explícitos en botones de solo icono (`Usar cotización CT... como referencia`), `aria-live="polite"` en el cálculo dinámico de fecha de vencimiento.
- [x] **Impresión / PDF limpio**: Todas las ayudas visuales nuevas (banner sellado, barra de acciones, tooltips) llevan `print:hidden` para no interferir con `html-to-image` / `jsPDF` ni con la impresión del navegador.

---

## 6. Notas de Handoff para el Arquitecto de Software

1. **Bandera de inmutabilidad en API**: El frontend necesita un campo claro en el DTO de cotización (ej. `fecha_emision_sellada: boolean` o `es_inmutable: boolean`, además de `fecha_emision_manual: boolean` o `fecha_emision: string | null` en borrador) para decidir de forma determinista cuándo mostrar modo automático vs manual, cuándo ocultar "Editar" y cuándo bloquear `/cotizaciones/editar/[id]`.
2. **Sincronización PDF ↔ Fecha Sellada al enviar**: En `/cotizaciones/[id]`, el PDF se genera en el cliente desde `#pdf-content` con `html-to-image` + `jsPDF`. Si la cotización estaba en modo automático, el Arquitecto debe definir el orden exacto (ej. fijar/previsualizar la fecha de sellado en el DOM antes de capturar `#pdf-content`, o sellar atómicamente con el timestamp enviado/confirmado) para garantizar **100% de coincidencia** entre BD, PDF en Drive y PDF adjunto en correo.
3. **Next.js App Router (`useSearchParams`)**: En `/cotizaciones/nueva/page.tsx`, al introducir `useSearchParams()` para leer `referencia_id`, envolver el contenido en `<Suspense>` para evitar errores de prerender/build de Next.js.
