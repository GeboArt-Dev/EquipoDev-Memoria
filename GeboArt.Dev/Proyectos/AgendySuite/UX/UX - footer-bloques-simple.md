---
tags: [AgendySuite, ux]
fecha: 2026-11-25
autor: ux-designer
spec_version: "2.1"
estado: Propuesto
---

# UX - Footer por bloques (versión simple)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · [[AgendySuite]] · Spec: [[Spec - footer-bloques-simple]] (v2.1, aprobada por el dueño) · Reemplaza la UI de Políticas internas de [[ADR 012 - footer-politicas-internas-y-breadcrumbs]] (breadcrumbs sin cambios).

Principio rector (palabras del dueño): "Solo permíteme definir pequeños bloques de texto y luego poder agregarlos en los espacios definidos en el footer". Cada decisión de este documento se mide contra eso: **menos controles, cero sintaxis, lo que ves es lo que sale en el documento**.

Confirmaciones del dueño incorporadas (spec P2 y P3): los **créditos** son la línea institucional inferior actual del footer; la **frase central** admite hasta **200 caracteres**.

---

## 1. Historias cubiertas
| Historia (spec v2.1) | Dónde se resuelve |
|---|---|
| HU1 Gestionar bloques (CA1.1-CA1.7) | Zona 1 Biblioteca + modal de bloque + diálogo de eliminación |
| HU2 Insertar bloques en notas y espacios (CA2.1-CA2.6) | Zona 2 Espacios del pie (pestañas Cotizaciones / Facturas) |
| HU3 Footer literal (CA3.1-CA3.4) | Vista previa en la pantalla + sección 5.4 "Footer resultante" |
| HU4 Migración (CA4.1-CA4.5) | Banner "Primera vez tras migrar"; frase central vacía tras migrar |
| HU5 Frase central del footer (CA5.1-CA5.7) | Zona 3 Frase central (una por pestaña) + 5.4 |

## 2. Recomendación y justificación de stack visual
- **Proyecto existente con design system implícito**: se respeta el stack ya adoptado (Next.js 16 + Tailwind CSS 4 + `lucide-react` + `sonner`). No se proponen librerías nuevas (cumple HV-FE-001 citado en ADR 012).
- **Componentes**: primitivas HTML nativas ya usadas en el repo: modal existente del proyecto, botones, `<ul>`, pestañas con `role="tablist"`.
- **Iconos lucide** (ya instalados): `Plus`, `Pencil`, `Trash2`, `ChevronUp`, `ChevronDown`, `X`, `FileText`, `Info`, `AlertTriangle`, `Loader2`.
- **Gráficos / KPIs**: no aplica (pantalla de configuración de textos). Se omite deliberadamente cualquier tarjeta KPI o micro-gráfico: añadirlos iría contra la prioridad de simplicidad.
- **Sin arrastrar y soltar**: reordenar con botones Subir/Bajar. Es accesible por teclado, funciona igual en móvil y no requiere librería.

## 3. Flujos de usuario y arquitectura de pantalla

### 3.1 Arquitectura
Pantalla: `Configuración > Mi empresa > Políticas internas` (`/empresas?tab=politicas`). Se mantiene el App Shell existente (Sidebar + Header + Breadcrumbs). Layout de formulario de una sola columna, organizado en **3 zonas numeradas** que siguen el orden mental "1. escribo bloques → 2. los coloco → 3. pongo una frase", con la vista previa al final.

- Las zonas 2 y 3 y la vista previa están bajo un único selector de pestañas **Cotizaciones | Facturas**: lo único que cambia entre pestañas es "qué pie estoy armando".
- La biblioteca (zona 1) queda fuera de las pestañas porque es común a ambas.
- Los ajustes existentes (Días validez cotización/factura, Formato moneda) quedan arriba en una franja compacta "Ajustes de documentos", sin cambios (ver P-UX1).

### 3.2 Modelo de guardado (uno por tipo de cosa, nunca mezclados)
1. **Bloques** (crear, editar, eliminar): se guardan con el botón del modal o del diálogo. Persisten al instante y muestran toast.
2. **Pie de Cotizaciones / Facturas** (espacios + orden + frase): se editan en pantalla y se guardan con **una sola barra fija "Guardar cambios"** que aparece solo cuando hay cambios. Guarda ambas pestañas a la vez.

Motivo: el bloque es una "cosa" (se crea y existe); el pie es una "composición" que se arma y luego se confirma. Evita el "¿se guardó?" de la pantalla actual.

### 3.3 Flujos

**F1 Crear un bloque (HU1)**
1. Zona 1 → botón "Nuevo bloque".
2. Modal: Descripción + Texto (contador 0 / 1.000).
3. "Guardar bloque" → el modal se cierra, el bloque aparece al final de la lista con "Sin usar" y toast "Bloque guardado".
- Error: campo vacío → error junto al campo y foco en él (CA1.3). Texto > 1.000 → contador en rojo y error; no se envía (CA1.4). Descripción repetida sin distinguir mayúsculas → error en Descripción (CA1.5). Error de red → toast de error; el modal sigue abierto con lo escrito.

**F2 Colocar un bloque en un espacio (HU2, 2 clics, CA2.2)**
1. Pestaña "Cotizaciones" → espacio "Métodos de pago" → "Agregar bloque" (clic 1).
2. Menú con los bloques que aún no están en ese espacio de esa nota (CA2.3); se elige uno (clic 2).
3. El bloque aparece al final del espacio; la vista previa se actualiza al instante; aparece la barra "Guardar cambios".
4. "Guardar cambios" → toast "Pie de documentos guardado".
- Sin bloques en la biblioteca → "No hay bloques definidos" + "Nuevo bloque" (CA2.6).
- Todos los bloques ya están en ese espacio → "Todos tus bloques ya están en este espacio." + "Nuevo bloque".
- Atajo: "Nuevo bloque" desde el menú abre el modal de F1; al guardarlo, el bloque se coloca automáticamente en el espacio desde el que se abrió.

**F3 Reordenar / quitar (CA2.4)**
- Subir / Bajar en cada bloque del espacio (Subir deshabilitado en el primero, Bajar en el último). "Quitar" (X) lo saca solo de ese espacio; el bloque sigue en la biblioteca. Sin confirmación (se deshace con "Descartar" antes de guardar).

**F4 Editar un bloque (CA2.5, CA3.3)**
1. Zona 1 → "Editar".
2. Si está en uso, el modal muestra el aviso de "bloque en uso" (7.3).
3. "Guardar bloque" → todas las notas que lo usan y la vista previa muestran el texto nuevo.

**F5 Eliminar un bloque (CA1.6)**
1. Zona 1 → "Eliminar".
2. Diálogo de confirmación; si está en uso, lista exacta de dónde (nota · espacio).
3. "Eliminar bloque" → desaparece de la biblioteca y de esos espacios; toast "Bloque eliminado". Foco inicial del diálogo en "Cancelar".

**F6 Frase central (HU5)**
1. Pestaña "Cotizaciones" (o "Facturas") → zona 3 → campo "Frase central del footer" (contador 0 / 200, CA5.1).
2. Campo de **una sola línea**: si se pegan saltos de línea, cada salto se sustituye por un espacio (CA5.3).
3. La vista previa la muestra centrada, debajo de los 3 espacios y encima de los créditos (CA5.4); vacía o solo espacios = no aparece ni deja hueco (CA5.5).
4. Se guarda con la barra "Guardar cambios".
- Error: más de 200 caracteres (p. ej. al pegar) → contador en rojo + error bajo el campo; "Guardar cambios" no envía y lleva el foco al campo con error, cambiando a su pestaña si hace falta (CA5.2).

**F7 Salir con cambios sin guardar**
- Al cambiar de pestaña de Mi empresa o salir de la página con cambios pendientes: diálogo "¿Salir sin guardar?" [Seguir editando] [Salir sin guardar]. Cambiar entre Cotizaciones/Facturas NO pide nada (los cambios de ambas se conservan hasta guardar).

## 4. Pantallas y componentes (wireframes)

### 4.1 Pantalla completa, escritorio (≥ 1024 px)
```
Inicio / Configuración / Mi empresa / Políticas internas
┌──────────────────────────────────────────────────────────────────────────────┐
│ Políticas internas                                                           │
│ Textos que aparecen al pie de tus cotizaciones y facturas.                   │
│                                                                              │
│ Ajustes de documentos                                                        │
│ Días validez (Cotización) [ 15 ]  Días validez (Factura) [ 30 ]  Moneda [DOP]│
├──────────────────────────────────────────────────────────────────────────────┤
│ 1  Bloques de texto                                        [+ Nuevo bloque]  │
│    Escribe aquí tus textos una sola vez. Luego colócalos en el pie (paso 2). │
│                                                                              │
│    DESCRIPCIÓN        TEXTO                          USADO EN                │
│    Cuenta Qik         Qik Banco Digital Dominicano   Cotizaciones, Facturas  │
│                       - Cuenta Ahorro: 1010986498…        [Editar] [Eliminar]│
│    ─────────────────────────────────────────────────────────────────────     │
│    Tasa de cambio     En caso de que este documento  Cotizaciones            │
│                       presente montos en dólares…         [Editar] [Eliminar]│
│    ─────────────────────────────────────────────────────────────────────     │
│    Régimen fiscal     Tete Creativa Agency es un     Sin usar                │
│                       contribuyente acogido al RST…       [Editar] [Eliminar]│
├──────────────────────────────────────────────────────────────────────────────┤
│ Pie de:  [ Cotizaciones ]  [ Facturas ]          ← pestañas                  │
│ ════════════════                                                             │
│ 2  Espacios del pie                                                          │
│    Agrega bloques a cada espacio. Los espacios vacíos no se muestran en el   │
│    documento.                                                                │
│ ┌ MÉTODOS DE PAGO ──────┐ ┌ CONDICIONES DE PAGO ──┐ ┌ INFORMACIÓN FISCAL ──┐ │
│ │┌─────────────────────┐│ │┌─────────────────────┐│ │  Y LEGAL             │ │
│ ││Cuenta Qik  [↑][↓][×]││ ││Tasa de cambio       ││ │ ┌ ─ ─ ─ ─ ─ ─ ─ ─ ┐ │ │
│ ││Qik Banco Digital... ││ ││         [↑][↓][×]   ││ │   Vacío. No se     │ │
│ │└─────────────────────┘│ ││En caso de que este..││ │ │ mostrará en el   │ │ │
│ │┌─────────────────────┐│ │└─────────────────────┘│ │   documento.       │ │
│ ││Envío de comprobante ││ │                       │ │ └ ─ ─ ─ ─ ─ ─ ─ ─ ┘ │ │
│ ││          [↑][↓][×]  ││ │                       │ │                      │ │
│ ││Enviar recibo de tr..││ │                       │ │                      │ │
│ │└─────────────────────┘│ │                       │ │                      │ │
│ │ [+ Agregar bloque]    │ │ [+ Agregar bloque]    │ │ [+ Agregar bloque]   │ │
│ └───────────────────────┘ └───────────────────────┘ └──────────────────────┘ │
│                                                                              │
│ 3  Frase central del footer                                                  │
│    [ Gracias por preferirnos                                           ]     │
│    Se muestra centrada debajo de los espacios. Déjala vacía          23 / 200│
│    para ocultarla.                                                           │
│                                                                              │
│ Vista previa del pie de Cotizaciones                                         │
│ ┌──────────────────────────────────────────────────────────────────────────┐ │
│ │  (render real del footer, fondo blanco tipo papel; ver 5.4)              │ │
│ └──────────────────────────────────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────────────────────────────────┘
┌──────────────────────────────────────────────────────────────────────────────┐ ← barra fija inferior,
│ Tienes cambios sin guardar.                    [Descartar] [Guardar cambios] │   solo si hay cambios
└──────────────────────────────────────────────────────────────────────────────┘
```
Notas:
- Las 3 columnas de la zona 2 están en el mismo orden y con los mismos títulos que en el documento: el usuario "ve" el pie.
- En la tarjeta de un bloque colocado se ven la descripción (negrita) y 2 líneas del texto; la descripción **no** sale en el documento.
- La pestaña con cambios sin guardar muestra un punto: "Facturas •" (texto oculto "con cambios sin guardar").

### 4.2 Menú "Agregar bloque"
```
[+ Agregar bloque]
┌──────────────────────────────┐
│ Elige un bloque               │
│   Tasa de cambio              │
│   En caso de que este docu…   │
│   Régimen fiscal              │
│   Tete Creativa Agency es…    │
│ ───────────────────────────── │
│ + Nuevo bloque                │
└──────────────────────────────┘
```
- Lista los bloques de la biblioteca que no están ya en este espacio de esta nota, en el orden de la biblioteca.
- Con más de 8 bloques aparece arriba "Buscar bloque" (filtra por descripción y texto).
- Clic / Enter en un bloque = se agrega y el menú se cierra.

### 4.3 Modal "Nuevo bloque" / "Editar bloque"
```
┌ Nuevo bloque ──────────────────────────────────────────── [×] ┐
│ Descripción *                                                  │
│ [ Cuenta Qik                                            ]      │
│ Nombre corto para reconocerlo. No aparece en el documento.     │
│                                                                │
│ Texto *                                                        │
│ ┌────────────────────────────────────────────────────────────┐ │
│ │Qik Banco Digital Dominicano - Cuenta Ahorro: 1010986498    │ │
│ │THAIS CONCEPCION (402-242270-3)                             │ │
│ └────────────────────────────────────────────────────────────┘ │
│ Aparece tal cual, con sus saltos de línea.          212 / 1.000│
│                                                                │
│ (si está en uso)                                               │
│ ⓘ Este bloque se usa en: Cotizaciones · Métodos de pago,       │
│   Facturas · Métodos de pago. Al guardar, el cambio se verá en │
│   todos esos documentos, incluidos los ya emitidos.            │
│                                                                │
│                               [Cancelar]  [Guardar bloque]     │
└────────────────────────────────────────────────────────────────┘
```

### 4.4 Diálogo "Eliminar bloque"
```
┌ ¿Eliminar el bloque "Cuenta Qik"? ──────────────────────────────┐
│ ⚠ Este bloque está en uso en:                                   │
│   • Cotizaciones · Métodos de pago                              │
│   • Facturas · Métodos de pago                                  │
│ Se quitará de esos espacios y dejará de aparecer en todos los   │
│ documentos, incluidos los ya emitidos. No se puede deshacer.    │
│                                                                 │
│                           [Cancelar]  [Eliminar bloque]         │
└─────────────────────────────────────────────────────────────────┘
```
Sin uso: mismo título; cuerpo "Este bloque no está en ningún pie. No se puede deshacer."

### 4.5 Componentes reutilizables (para el arquitecto/frontend)
- `BibliotecaBloques` (lista + acciones), `BloqueModal` (crear/editar), `ConfirmarEliminarBloque`.
- `EspacioPie` (título, lista de `BloqueColocado`, `AgregarBloqueMenu`) × 3.
- `FraseCentralInput` (una línea, contador /200).
- `VistaPreviaPie` = **el mismo componente de footer del documento**, alimentado con el estado sin guardar (vista previa fiel; CA3.1, CA5.4).
- `BarraCambiosPendientes` (fija inferior).

## 5. Especificación de componentes ricos

> Sin KPIs, gráficos ni sparklines (configuración de textos). Los componentes ricos son el listado de bloques, la tarjeta de bloque colocado y el propio footer.

### 5.1 Fila de la biblioteca
- Superficie plana, separador `border-b border-slate-200 dark:border-slate-700`; sin sombra por fila.
- Descripción: `text-sm font-semibold text-slate-900 dark:text-white`.
- Texto: 2 líneas máx. (`line-clamp-2`), `text-sm text-slate-600 dark:text-slate-400`; el texto completo se ve con "Editar".
- "Usado en": `text-xs text-slate-600`; valores "Cotizaciones", "Facturas", "Cotizaciones, Facturas" o "Sin usar".
- Acciones: botones de texto con icono `Pencil` "Editar" y `Trash2` "Eliminar" (`text-red-700`), 44 px de alto.

### 5.2 Tarjeta de bloque colocado
- `rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-3`.
- Línea 1: descripción (`text-sm font-semibold`) + 3 botones icono de 44×44: `ChevronUp` Subir, `ChevronDown` Bajar, `X` Quitar.
- Línea 2: extracto de 2 líneas (`text-xs text-slate-600`).
- Recién agregado: borde `border-primary/40` durante 1,5 s (sin animación con `prefers-reduced-motion`).

### 5.3 Espacio vacío
- `border border-dashed border-slate-300 rounded-xl p-4 text-xs text-slate-500`: "Vacío. No se mostrará en el documento."

### 5.4 Footer resultante (vista interna, impresión/PDF y enlace público)
```
──────────────────────────────────────────────────────────────────────────────────────
MÉTODOS DE PAGO                CONDICIONES DE PAGO             INFORMACIÓN FISCAL Y LEGAL
Qik Banco Digital Dominicano   En caso de que este documento   Este documento es un
- Cuenta Ahorro: 1010986498    presente montos en dólares      presupuesto/proforma y no
THAIS CONCEPCION               (USD$), para fines de pago en   constituye una factura fiscal.
(402-242270-3)                 moneda nacional (RD$), utilizar
                               la tasa de "Venta" publicada    Tete Creativa Agency es un
Enviar recibo de transferencia por el Banco Central...         contribuyente acogido al
en respuesta al mensaje de                                     Régimen Simplificado de
correo donde recibió este                                      Tributación (RST).
documento.

                           Gracias por preferirnos
──────────────────────────────────────────────────────────────────────────────────────
   Tete Creativa Agency · Documento generado electrónicamente por AgendySuite · República Dominicana
```
Reglas visuales:
- **Títulos de espacio**: nombres fijos en mayúsculas, `text-xs font-bold tracking-widest text-slate-800` (como hoy): "Métodos de pago", "Condiciones de pago", "Información fiscal y legal" (ver P-UX3).
- **Cuerpo de cada bloque**: texto literal, `text-xs leading-relaxed text-slate-700 whitespace-pre-line break-words`. **Sin** descripción del bloque, subtítulos ni texto añadido por el sistema. Varios bloques en un espacio se separan con espacio vertical (`space-y-3`), sin líneas ni viñetas.
- **Columnas**: solo los espacios con bloques, en orden fijo Métodos → Condiciones → Fiscal. 3 con contenido = 3 columnas; 2 = 2; 1 = 1 (ancho máx. ~65ch). Impresión respeta el mismo número.
- **Frase central (HU5)**: debajo de las columnas, centrada, `mt-6 text-sm font-medium text-slate-700 text-center max-w-2xl mx-auto`, una línea lógica (puede envolver visualmente si no cabe; nunca se recorta). Sin comillas, cursiva ni formato añadidos. Solo en el tipo de documento de su nota (CA5.4). Vacía = no se renderiza ni reserva hueco (CA5.5).
- **Créditos** (confirmado por el dueño: la línea institucional actual): separada por `border-t border-slate-200`, centrada, `text-[11px] text-slate-500`. Siempre visible.
- **Casos**: 3 espacios vacíos + frase → frase + créditos (CA5.6). Todo vacío → solo créditos (CA3.2).
- **Números de cuenta** (CA3.4): se conservan espacios y saltos del usuario; `break-words` (no `break-all`) para no partir el número.
- **Botón "Copiar cuenta"**: se recomienda retirarlo (P-UX2) para cumplir "sin textos añadidos por el sistema".

## 6. Estados de UI
| Estado | Dónde | Qué se ve (copy en sección 7) |
|---|---|---|
| Carga | Toda la pestaña | Skeleton: 3 filas en zona 1, 3 columnas en zona 2, barra en zona 3. Controles deshabilitados. `aria-busy="true"`. |
| Error de carga | Toda la pestaña | Banner rojo suave con [Reintentar]; zonas ocultas (no mostrar datos parciales que luego se guarden encima). |
| Biblioteca vacía | Zona 1 | Icono `FileText`, texto de vacío y "Nuevo bloque". Zona 2 visible con espacios vacíos. |
| Espacio vacío | Zona 2 | Recuadro discontinuo (5.3). |
| Frase vacía | Zona 3 / vista previa | Campo con placeholder; en la vista previa no aparece nada entre espacios y créditos. |
| Sin bloques para agregar | Menú Agregar | "No hay bloques definidos" + "Nuevo bloque" (CA2.6). |
| Todos ya agregados | Menú Agregar | "Todos tus bloques ya están en este espacio." + "Nuevo bloque". |
| Bloque en uso | Modal editar / diálogo eliminar | Aviso informativo (editar) o advertencia (eliminar) con lista nota · espacio. |
| Validación | Modal bloque, frase | Error bajo el campo, borde `border-red-600`, `aria-invalid`. |
| Cambios sin guardar | Barra fija + punto en pestaña | [Descartar] [Guardar cambios]. |
| Guardando | Barra / botón modal | `Loader2` + "Guardando…", deshabilitado. |
| Guardado | Toast sonner | Éxito, 3 s; la barra desaparece. |
| Error al guardar | Toast + barra se mantiene | No se pierden los cambios; se puede reintentar. |
| Deshabilitado | Subir/Bajar en extremos; botones durante guardado | `disabled`, `opacity-50`. |
| Sesión expirada (401) | Global | Comportamiento existente de la app. |
| Primera vez tras migrar (HU4) | Arriba de zona 1 | Banner informativo descartable una vez; frases centrales vacías (CA4.5). |

## 7. Copy exacto (español)

### 7.1 Encabezados y ayudas
- Título: **Políticas internas** · subtítulo "Textos que aparecen al pie de tus cotizaciones y facturas."
- Franja superior: **Ajustes de documentos** (labels actuales sin cambios).
- Zona 1: **1. Bloques de texto** · "Escribe aquí tus textos una sola vez. Luego colócalos en el pie (paso 2)." · "Nuevo bloque"
- Columnas lista: "Descripción" · "Texto" · "Usado en" · vacío "Sin usar" · acciones "Editar" · "Eliminar"
- Selector: "Pie de:" · pestañas "Cotizaciones" · "Facturas"
- Zona 2: **2. Espacios del pie** · "Agrega bloques a cada espacio. Los espacios vacíos no se muestran en el documento."
- Espacios: "Métodos de pago" · "Condiciones de pago" · "Información fiscal y legal" · botón "Agregar bloque" · vacío "Vacío. No se mostrará en el documento."
- Zona 3: **3. Frase central del footer** (label visible, CA5.1; nombre accesible "Frase central del footer de Cotizaciones" / "...de Facturas") · placeholder "Ej.: Gracias por preferirnos" · ayuda "Se muestra centrada debajo de los espacios. Déjala vacía para ocultarla." · contador "23 / 200"
- Vista previa: **Vista previa del pie de Cotizaciones** / **...de Facturas** · "Así se verá en el documento, en la impresión/PDF y en el enlace público."

### 7.2 Menú Agregar bloque
- "Elige un bloque" · buscar (si > 8): label "Buscar bloque", placeholder "Descripción o texto"
- Sin resultados: "Ningún bloque coincide con la búsqueda."
- Sin bloques: "No hay bloques definidos" + "Nuevo bloque"
- Todos agregados: "Todos tus bloques ya están en este espacio." + "Nuevo bloque"

### 7.3 Modal bloque
- Título: "Nuevo bloque" / "Editar bloque"
- "Descripción" · ayuda "Nombre corto para reconocerlo. No aparece en el documento."
- "Texto" · ayuda "Aparece tal cual, con sus saltos de línea." · contador "212 / 1.000"
- En uso: "Este bloque se usa en: {Nota · Espacio, ...}. Al guardar, el cambio se verá en todos esos documentos, incluidos los ya emitidos."
- Botones: "Cancelar" · "Guardar bloque" · "Guardando…"
- Errores: "Escribe una descripción." · "Escribe el texto del bloque." · "El texto admite hasta 1.000 caracteres. Tienes {n}." · "Ya existe un bloque con la descripción “{descripción}”." · "La descripción admite hasta 80 caracteres." (P-UX4)

### 7.4 Frase central
- Error: "La frase admite hasta 200 caracteres. Tienes {n}."

### 7.5 Eliminar
- Título: "¿Eliminar el bloque “{descripción}”?"
- En uso: "Este bloque está en uso en:" + "• {Nota} · {Espacio}" + "Se quitará de esos espacios y dejará de aparecer en todos los documentos, incluidos los ya emitidos. No se puede deshacer."
- Sin uso: "Este bloque no está en ningún pie. No se puede deshacer."
- Botones: "Cancelar" · "Eliminar bloque"

### 7.6 Barra y salida
- Barra: "Tienes cambios sin guardar." · "Descartar" · "Guardar cambios" · "Guardando…"
- Salida: "¿Salir sin guardar?" · "Tienes cambios sin guardar en el pie de los documentos." · "Seguir editando" · "Salir sin guardar"

### 7.7 Toasts (sonner)
- "Bloque guardado" · "Bloque eliminado" · "Pie de documentos guardado"
- "No se pudo guardar. Revisa tu conexión e inténtalo de nuevo." · "No se pudo eliminar el bloque. Inténtalo de nuevo."

### 7.8 Carga, error y migración
- Biblioteca vacía: "Aún no tienes bloques" · "Crea tu primer bloque, por ejemplo tus datos bancarios o tu régimen fiscal." · "Nuevo bloque"
- Error de carga: "No se pudieron cargar las políticas internas." · "Reintentar"
- Migración: "Pasamos tus notas anteriores a bloques. Revisa que cada uno esté en el espacio correcto." · "Entendido". Bloques sin espacio reconocible: descripción "Nota anterior" (CA4.3).

### 7.9 Lectores de pantalla
- "Subir {descripción} en {espacio}" · "Bajar {descripción} en {espacio}" · "Quitar {descripción} de {espacio}" · "Agregar bloque a {espacio} de {Cotizaciones|Facturas}"
- `aria-live="polite"`: "{descripción} agregado a {espacio}." · "{descripción} movido a la posición {i} de {n}." · "{descripción} quitado de {espacio}."
- Pestaña con cambios: "Facturas, con cambios sin guardar".

## 8. Design system aplicado
- No existe `design-system/AgendySuite/MASTER.md`. **No se generó** con `--persist` (crearía carpeta en el repo; ver P-UX5). Se usan **solo tokens/clases ya presentes** en `empresas/page.tsx`, `DocumentFooter.tsx` y `globals.css`, coherentes con CLAUDE.md (consola fiscal/contable, superficies planas, bordes discretos, morado solo como acento).
- **Color**: acento `--color-primary #4f46e5` (hover `#4338ca`) solo en pestaña activa, "Guardar cambios", "Guardar bloque", "Nuevo bloque" y foco. Neutros slate-200/300 (bordes), slate-500…900 (texto). Destructivo `red-700`/`red-600`. Info `sky-50`/`sky-800` (bloque en uso); advertencia `amber-50`/`amber-800` (eliminar en uso).
- **Tipografía**: la de la app. Títulos de zona `text-base font-semibold`; cuerpo `text-sm`; ayudas/contadores `text-xs`; títulos de espacio `text-xs font-bold uppercase tracking-widest`.
- **Espaciado**: zonas separadas por `border-t border-slate-200` + `pt-6 mt-6`; dentro `space-y-4`; columnas `gap-4`.
- **Radios**: contenedor `rounded-2xl` (existente), tarjetas/inputs/botones `rounded-xl` (se eliminan los chips pill actuales).
- **Sombras**: solo contenedor (`shadow-sm` existente) y barra fija (`shadow-md`).
- **Vista previa**: `bg-white` y texto oscuro también en modo oscuro (representa papel, como el documento actual).
- **Densidad**: formulario, baja-media (≈ 4).

## 9. Checklist de accesibilidad WCAG 2.1 AA
- [x] **Contraste ≥ 4.5:1**: slate-900/800/700/600 sobre blanco ≥ 7:1; slate-500 sobre blanco ≈ 4.8:1 (solo secundarios); blanco sobre `#4f46e5` ≈ 6.3:1; red-700 sobre blanco ≈ 6.5:1; oscuro: slate-400 sobre slate-900 ≈ 6.9:1. Prohibido slate-400 sobre blanco.
- [x] **Gráficos ≥ 3:1**: bordes de inputs reforzados en foco; borde discontinuo del espacio vacío es decorativo (lo explica el texto).
- [x] **Táctil ≥ 44×44 px**: Subir/Bajar/Quitar, Editar/Eliminar, Agregar bloque, pestañas, cerrar modal, opciones del menú (`min-h-11`).
- [x] **Foco visible**: `focus-visible:ring-2 focus-visible:ring-primary/60 ring-offset-2` en todo control.
- [x] **Teclado**: Tab = orden visual (zona 1 → pestañas → espacios 1-3 → frase → barra). Pestañas: ←/→, Home/End, `role="tablist"/"tab"/"tabpanel"`, `aria-selected`. Menú: Enter/Espacio abre, ↑/↓, Enter elige, Esc cierra y devuelve el foco. Modales: foco al primer campo (eliminar: a "Cancelar"), foco atrapado, Esc cierra, foco vuelve al disparador.
- [x] **Reordenar**: tras Subir/Bajar el foco sigue en el bloque movido y se anuncia la posición; tras Quitar, al siguiente bloque o a "Agregar bloque".
- [x] **Formularios**: labels visibles, `aria-describedby` (ayuda + contador), `aria-invalid` + mensaje; al fallar el guardado, foco al primer campo con error.
- [x] **Contadores**: `aria-live="polite"` solo con ≤ 50 (bloque) / ≤ 20 (frase) caracteres restantes o al superar el límite.
- [x] **Estructura**: cada zona `<section aria-labelledby>`; biblioteca `<ul>`; cada espacio `<section>` con encabezado.
- [x] **Movimiento**: sin animación con `prefers-reduced-motion`.
- [x] **Reflow 320 px / zoom 200 %**: sin scroll horizontal ni textos recortados sin ruta al completo.

## 10. Responsive
| Ancho | Zona 1 | Zona 2 | Zona 3 / Vista previa | Barra |
|---|---|---|---|---|
| ≥ 1024 px | Tabla 3 columnas + acciones | 3 columnas como el pie | Ancho completo; preview 3 columnas | Fija inferior |
| 640-1023 px | Filas en 2 líneas | Espacios apilados | Preview 2/3 columnas (`md:`) | Igual |
| < 640 px | Tarjetas apiladas, acciones 2 botones de 44 px | Apilados; pestañas 50/50 | Frase a ancho completo; preview 1 columna | Ancho completo, botones 50/50 |

- Modales y menú "Agregar bloque" en < 640 px: hoja a pantalla completa con botones abajo.
- No se oculta ningún dato en móvil ("Usado en" y acciones visibles). Subir/Bajar iguales en todas las resoluciones.

```
Móvil (< 640 px)
┌────────────────────────────┐
│ 1 Bloques de texto         │
│ [+ Nuevo bloque]           │
│ ┌────────────────────────┐ │
│ │Cuenta Qik              │ │
│ │Qik Banco Digital Dom…  │ │
│ │Usado en: Cotizaciones, │ │
│ │Facturas                │ │
│ │[Editar]     [Eliminar] │ │
│ └────────────────────────┘ │
│ [Cotizaciones][ Facturas ] │
│ 2 Espacios del pie         │
│ MÉTODOS DE PAGO            │
│ ┌────────────────────────┐ │
│ │Cuenta Qik    [↑][↓][×] │ │
│ │Qik Banco Digital…      │ │
│ └────────────────────────┘ │
│ [+ Agregar bloque]         │
│ CONDICIONES DE PAGO …      │
│ 3 Frase central del footer │
│ [Gracias por preferirnos ] │
│                   23 / 200 │
│ Vista previa …             │
├────────────────────────────┤
│ Tienes cambios sin guardar │
│ [Descartar][Guardar camb.] │
└────────────────────────────┘
```

## 11. Decisiones visuales para README
- **Tres pasos numerados**: Políticas internas se organiza en "1. Bloques de texto", "2. Espacios del pie" y "3. Frase central del footer", con vista previa al final. Se eliminan los marcadores `###`, los chips "+ bloque" y "Insertar todos".
- **Biblioteca única de bloques**: cada bloque tiene descripción (solo interna) y texto (hasta 1.000 caracteres) y muestra dónde se usa. Eliminar un bloque en uso pide confirmación con la lista de espacios afectados.
- **Espacios que imitan el pie**: los 3 espacios fijos se editan en 3 columnas con el mismo orden y títulos que el documento, por pestaña Cotizaciones/Facturas. Se agregan bloques en 2 clics y se reordenan con Subir/Bajar accesibles por teclado.
- **Footer literal**: el documento muestra solo el texto de los bloques bajo el título de su espacio, la frase central (hasta 200 caracteres, centrada) y la línea institucional de créditos. Espacios vacíos y frase vacía no se muestran.
- **Un solo guardado para el pie**: la composición se guarda con la barra "Guardar cambios", visible solo si hay cambios; los bloques se guardan desde su propio modal.

## 12. Necesidades de datos para el arquitecto
(Sin definir endpoints ni contratos.)
- **Biblioteca**: por empresa, bloques con identificador estable, descripción, texto con saltos de línea, orden de creación y, por bloque, **dónde se usa** (nota × espacio).
- **Composición por nota** (Cotizaciones y Facturas): por cada uno de los 3 espacios, la lista ordenada de identificadores de bloque.
- **Frase central**: un texto por nota, ≤ 200 caracteres, una línea (saltos → espacio), vacío permitido; vacía tras la migración (CA4.5); no va al XML e-CF.
- **Validaciones de servidor**: descripción duplicada (sin distinguir mayúsculas), límites 1.000 / 200 / 80, aislamiento por empresa (CA1.7, CA5.7).
- **Guardado de composición**: ambas notas (espacios + frase) en una sola acción, todo o nada.
- **Eliminar bloque**: lo quita también de las composiciones que lo usan, en la misma operación.
- **Migración**: indicador de empresa recién migrada (banner único) y si el usuario ya lo descartó.
- **Documentos** (vista interna, impresión/PDF, enlace público): composición resuelta (título de espacio + textos en orden) + frase central + razón social, según el tipo de documento.

## 13. Preguntas abiertas
Resueltas por el dueño: créditos = línea institucional inferior actual (spec P2); frase central ≤ 200 caracteres (spec P3); frase en una línea (CA5.3).
- **P-UX1** "Días validez" y "Formato moneda" siguen arriba en esta pestaña. ¿Moverlos a "Parámetros" en otra iteración? *Recomendación*: sí, más adelante; ahora sin cambios.
- **P-UX2** Botón "Copiar cuenta" del footer actual (solo pantalla). Choca con CA3.1 "sin textos añadidos por el sistema". *Recomendación*: retirarlo.
- **P-UX3** Título "Información Fiscal & Legal" (actual) vs "Información fiscal y legal" (spec). *Recomendación*: el de la spec.
- **P-UX4** Largo máximo de la descripción no definido en la spec. *Recomendación*: 80 caracteres (como el título actual).
- **P-UX5** ¿Autorizas generar `design-system/AgendySuite/MASTER.md` con `search.py --design-system --persist` en una tarea aparte? Esta UX no lo necesita.

## 14. Trazabilidad (`search.py`, ui-ux-pro-max)
Script: `~/.claude/plugins/synced/.../ui-ux-pro-max~g3/.claude/skills/ui-ux-pro-max/scripts/search.py` (intérprete `python`). Stack detectado: `frontend/package.json` (Next.js 16, Tailwind 4) + CLAUDE.md.

| Comando | Resultado usado |
|---|---|
| `search.py "reusable text snippets library" --domain ux` | Essential Text Truncation (Critical) → extracto de 2 líneas con ruta al texto completo; Text Reflow → sin cajas de alto fijo. |
| `search.py "reorder list keyboard" --domain ux` | Keyboard Navigation (High) → Tab = orden visual; reordenar con botones, no arrastrar. |
| `search.py "delete confirmation dialog" --domain ux` | Confirmation Dialogs (High) → diálogo antes de eliminar; Confirmation Messages → toasts. |
| `search.py "unsaved changes warning" --domain ux` | Cancellable State Transitions → estado final directo. Barra + diálogo de salida: **fallback sin coincidencia** específica. |
| `search.py "character counter textarea" --domain ux` | 0 resultados. |
| `search.py "input count limit" --domain ux` (reintento) | Input Labels (High) → label visible siempre. Contador: **fallback sin coincidencia**. |
| `search.py "inline form validation error" --domain ux` | Focusable Error Summary / Inline Validation → error junto al campo, foco al primer error. |
| `search.py "empty state" --domain ux` | Empty States → mensaje + acción. |
| `search.py "form tabs accessibility" --stack nextjs` | `scroll={false}` al cambiar `?tab=` (ya en ADR 012). |

Diseño UX listo para el arquitecto.
