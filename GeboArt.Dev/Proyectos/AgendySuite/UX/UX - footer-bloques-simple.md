---
tags: [AgendySuite, ux]
fecha: 2026-11-25
autor: ux-designer
estado: Propuesto
---

# UX - Footer por bloques (versión simple)

Proyecto: [[Proyectos/AgendySuite/Inicio]] · [[AgendySuite]] · Spec: [[Spec - footer-bloques-simple]] (v2) · Reemplaza la UI de Políticas internas de [[ADR 012 - footer-politicas-internas-y-breadcrumbs]] (breadcrumbs sin cambios).

Principio rector (palabras del dueño): "Solo permíteme definir pequeños bloques de texto y luego poder agregarlos en los espacios definidos en el footer". Cada decisión de este documento se mide contra eso: **menos controles, cero sintaxis, lo que ves es lo que sale en el documento**.

---

## 1. Historias cubiertas
| Historia (spec) | Dónde se resuelve |
|---|---|
| HU1 Gestionar bloques (CA1.1-CA1.7) | Zona 1 Biblioteca + modal de bloque + diálogo de eliminación |
| HU2 Insertar bloques en notas y espacios (CA2.1-CA2.6) | Zona 2 Espacios del pie (pestañas Cotizaciones / Facturas) |
| HU-nueva Frase central (en redacción por el PO) | Zona 3 Frase central (una por pestaña) |
| HU3 Footer literal (CA3.1-CA3.4) | Vista previa en la pantalla + sección 5.4 "Footer resultante" |
| HU4 Migración (CA4.1-CA4.4) | Aviso de migración (estado "Primera vez tras migrar") |

## 2. Recomendación y justificación de stack visual
- **Proyecto existente con design system implícito**: se respeta el stack ya adoptado (Next.js 16 + Tailwind CSS 4 + `lucide-react` + `sonner`). No se proponen librerías nuevas (cumple HV-FE-001 citado en ADR 012).
- **Componentes**: primitivas HTML nativas ya usadas en el repo: `<dialog>`/modal existente del proyecto, botones, `<ul>`, pestañas con `role="tablist"`.
- **Iconos lucide** (ya instalados): `Plus`, `Pencil`, `Trash2`, `ChevronUp`, `ChevronDown`, `X`, `FileText`, `Info`, `AlertTriangle`, `Loader2`.
- **Gráficos / KPIs**: no aplica (pantalla de configuración de textos). Se omite deliberadamente cualquier tarjeta KPI o micro-gráfico: añadirlos iría contra la prioridad de simplicidad.
- **Sin arrastrar y soltar**: reordenar con botones Subir/Bajar. Es accesible por teclado, funciona igual en móvil y no requiere librería.

## 3. Flujos de usuario y arquitectura de pantalla

### 3.1 Arquitectura
Pantalla: `Configuración > Mi empresa > Políticas internas` (`/empresas?tab=politicas`). Se mantiene el App Shell existente (Sidebar + Header + Breadcrumbs). Layout de formulario de una sola columna, ancho máx. del contenido actual de la pestaña, organizado en **3 zonas numeradas** que imitan el orden mental: "1. escribo bloques → 2. los coloco → 3. pongo una frase", con la vista previa al final.

- Las zonas 2 y 3 y la vista previa están bajo un único selector de pestañas **Cotizaciones | Facturas**: lo que cambia entre pestañas es solo "qué pie estoy armando".
- La biblioteca (zona 1) queda fuera de las pestañas porque es común a ambas.
- Los ajustes existentes (Días validez cotización/factura, Formato moneda) quedan arriba en una franja compacta "Ajustes de documentos", sin cambios (ver P-UX1).

### 3.2 Modelo de guardado (uno por tipo de cosa, nunca mezclados)
1. **Bloques** (crear, editar, eliminar): se guardan al pulsar el botón del modal o del diálogo. Persisten al instante y muestran toast.
2. **Pie de Cotizaciones / Facturas** (espacios + orden + frase): se editan en pantalla y se guardan con **una sola barra fija "Guardar cambios"** que aparece solo cuando hay cambios. Guarda ambas pestañas a la vez.

Motivo: el bloque es una "cosa" (se crea y existe); el pie es una "composición" que el usuario arma y luego confirma. Evita el "¿se guardó?" de la pantalla actual.

### 3.3 Flujos

**F1 Crear un bloque (HU1)**
1. Zona 1 → botón "Nuevo bloque".
2. Modal: Descripción + Texto (contador 0 / 1.000).
3. "Guardar bloque" → el modal se cierra, el bloque aparece al final de la lista con "Sin usar" y toast "Bloque guardado".
- Error: campo vacío → error junto al campo y foco en él (CA1.3). Texto > 1.000 → el contador pasa a rojo y aparece el error; el botón no envía (CA1.4). Descripción repetida (sin distinguir mayúsculas) → error en Descripción (CA1.5). Error de red → toast de error, el modal sigue abierto con lo escrito.

**F2 Colocar un bloque en un espacio (HU2, 2 clics, CA2.2)**
1. Pestaña "Cotizaciones" → espacio "Métodos de pago" → botón "Agregar bloque" (clic 1).
2. Se abre un menú con los bloques que aún no están en ese espacio de esa nota (CA2.3); se elige uno (clic 2).
3. El bloque aparece al final del espacio; la vista previa se actualiza al instante; aparece la barra "Guardar cambios".
4. "Guardar cambios" → toast "Pie de documentos guardado".
- Sin bloques en la biblioteca → el menú muestra "No hay bloques definidos" + "Nuevo bloque" (CA2.6).
- Todos los bloques ya están en ese espacio → "Todos tus bloques ya están en este espacio." + "Nuevo bloque".
- Atajo: "Nuevo bloque" desde el menú abre el modal de F1; al guardarlo, el bloque se coloca automáticamente en el espacio desde el que se abrió.

**F3 Reordenar / quitar (CA2.4)**
- Botones Subir / Bajar en cada bloque del espacio (Subir deshabilitado en el primero, Bajar en el último). "Quitar" (X) lo saca solo de ese espacio; el bloque sigue en la biblioteca. Sin confirmación (se puede deshacer con "Descartar" antes de guardar).

**F4 Editar un bloque (CA2.5, CA3.3)**
1. Zona 1 → "Editar" en la fila.
2. Si el bloque está en uso, el modal muestra el aviso de "bloque en uso" (copy en 7.3).
3. "Guardar bloque" → todas las notas que lo usan y la vista previa muestran el texto nuevo.

**F5 Eliminar un bloque (CA1.6)**
1. Zona 1 → "Eliminar".
2. Diálogo de confirmación; si está en uso, lista exacta de dónde (nota · espacio).
3. "Eliminar bloque" → desaparece de la biblioteca y de esos espacios; toast "Bloque eliminado".
- El foco inicial del diálogo va a "Cancelar".

**F6 Frase central (HU nueva)**
1. Pestaña "Cotizaciones" (o "Facturas") → zona 3 → escribir la frase (contador 0 / 200).
2. La vista previa la muestra centrada entre los espacios y los créditos; vacía = no aparece.
3. Se guarda con la barra "Guardar cambios".

**F7 Salir con cambios sin guardar**
- Al cambiar de pestaña de Mi empresa o salir de la página con cambios pendientes: diálogo "Tienes cambios sin guardar en el pie de los documentos." [Seguir editando] [Salir sin guardar]. Cambiar entre Cotizaciones/Facturas NO pide nada (los cambios de ambas se conservan hasta guardar).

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
│    Agrega bloques a cada espacio. Los espacios vacíos no se muestran.        │
│                                                                              │
│ ┌ MÉTODOS DE PAGO ──────┐ ┌ CONDICIONES DE PAGO ──┐ ┌ INFORMACIÓN FISCAL ──┐ │
│ │┌─────────────────────┐│ │┌─────────────────────┐│ │  Y LEGAL             │ │
│ ││Cuenta Qik    [↑][↓][×]│ ││Tasa de cambio [↑][↓][×]│ │                      │ │
│ ││Qik Banco Digital... ││ ││En caso de que este..││ │ ┌ ─ ─ ─ ─ ─ ─ ─ ─ ┐ │ │
│ │└─────────────────────┘│ │└─────────────────────┘│ │   Vacío. No se     │ │
│ │┌─────────────────────┐│ │                       │ │ │ mostrará en el   │ │ │
│ ││Envío de comprobante ││ │                       │ │   documento.       │ │
│ ││          [↑][↓][×]  ││ │                       │ │ └ ─ ─ ─ ─ ─ ─ ─ ─ ┘ │ │
│ ││Enviar recibo de tr..││ │                       │ │                      │ │
│ │└─────────────────────┘│ │                       │ │                      │ │
│ │ [+ Agregar bloque]    │ │ [+ Agregar bloque]    │ │ [+ Agregar bloque]   │ │
│ └───────────────────────┘ └───────────────────────┘ └──────────────────────┘ │
│                                                                              │
│ 3  Frase central                                                             │
│    [ Gracias por elegirnos como su aliado tecnológico.                 ]     │
│    Se muestra centrada debajo de los espacios. Déjala vacía para    48 / 200 │
│    ocultarla.                                                                │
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
- En la tarjeta de un bloque colocado se ve la descripción (negrita) y 2 líneas del texto; la descripción **no** sale en el documento.
- La pestaña muestra un punto indicador si tiene cambios sin guardar: "Facturas •" (con texto oculto "con cambios sin guardar").

### 4.2 Menú "Agregar bloque"
```
[+ Agregar bloque]
┌──────────────────────────────┐
│ Elige un bloque               │
│ ○ Tasa de cambio              │
│   En caso de que este docu…   │
│ ○ Régimen fiscal              │
│   Tete Creativa Agency es…    │
│ ───────────────────────────── │
│ + Nuevo bloque                │
└──────────────────────────────┘
```
- Lista los bloques de la biblioteca que no están ya en este espacio de esta nota, en el orden de la biblioteca.
- Si hay más de 8 bloques, aparece arriba un campo "Buscar bloque" (filtra por descripción y texto).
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
│ │                                                            │ │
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
Sin uso: título igual; cuerpo "Este bloque no está en ningún pie. No se puede deshacer."

### 4.5 Componentes reutilizables (para el arquitecto/frontend)
- `BibliotecaBloques` (lista + acciones), `BloqueModal` (crear/editar), `ConfirmarEliminarBloque`.
- `EspacioPie` (título, lista de `BloqueColocado`, botón `AgregarBloqueMenu`) × 3.
- `FraseCentralInput`.
- `VistaPreviaPie` = **el mismo componente de footer del documento**, alimentado con el estado sin guardar (garantiza que la vista previa sea fiel; CA3.1).
- `BarraCambiosPendientes` (fija inferior).

## 5. Especificación de componentes ricos

> No hay KPIs, gráficos ni sparklines en esta feature (configuración de textos). Los "componentes ricos" aquí son el listado de bloques, la tarjeta de bloque colocado y el propio footer.

### 5.1 Fila de la biblioteca (listado de alta fidelidad, adaptado a consola fiscal)
- Superficie plana, separador `border-b border-slate-200 dark:border-slate-700`; sin sombra por fila.
- Descripción: `text-sm font-semibold text-slate-900 dark:text-white`.
- Texto: 2 líneas máx. (`line-clamp-2`), `text-sm text-slate-600 dark:text-slate-400`, con `title`/expansión: al pulsar "Editar" se ve completo (cumple "no truncar sin ruta al detalle completo").
- "Usado en": `text-xs text-slate-600`; valores "Cotizaciones", "Facturas", "Cotizaciones, Facturas" o "Sin usar" (este en `text-slate-500`).
- Acciones: botones de texto con icono `Pencil` "Editar" y `Trash2` "Eliminar" (`text-red-700` en Eliminar), 44 px de alto.

### 5.2 Tarjeta de bloque colocado (dentro de un espacio)
- `rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 p-3`.
- Línea 1: descripción (`text-sm font-semibold`) + a la derecha 3 botones icono de 44×44: `ChevronUp` "Subir", `ChevronDown` "Bajar", `X` "Quitar".
- Línea 2: extracto de 2 líneas del texto (`text-xs text-slate-600`).
- Estado recién agregado: borde `border-primary/40` durante 1,5 s (sin animación si `prefers-reduced-motion`).

### 5.3 Espacio vacío
- Recuadro de borde discontinuo `border border-dashed border-slate-300 rounded-xl p-4 text-xs text-slate-500` con "Vacío. No se mostrará en el documento."

### 5.4 Footer resultante en el documento (vista interna, impresión/PDF y enlace público)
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

                 Gracias por elegirnos como su aliado tecnológico.
──────────────────────────────────────────────────────────────────────────────────────
   Tete Creativa Agency · Documento generado electrónicamente por AgendySuite · República Dominicana
```
Reglas visuales:
- **Títulos de espacio**: los 3 nombres fijos en mayúsculas, `text-xs font-bold tracking-widest text-slate-800` (como hoy). Texto del título: "Métodos de pago", "Condiciones de pago", "Información fiscal y legal" (ver P-UX3 sobre "&").
- **Cuerpo de cada bloque**: texto literal, `text-xs leading-relaxed text-slate-700 whitespace-pre-line break-words`. **Sin** descripción del bloque, sin subtítulos, sin texto añadido por el sistema. Si un espacio tiene varios bloques, se separan con un espacio vertical (`space-y-3`), sin líneas ni viñetas.
- **Columnas**: solo los espacios con bloques, siempre en el orden fijo Métodos → Condiciones → Fiscal. 3 con contenido = 3 columnas; 2 = 2 columnas; 1 = 1 columna (ancho máx. legible ~65ch). Impresión respeta el mismo número de columnas.
- **Frase central**: debajo de las columnas, centrada, `mt-6 text-sm font-medium text-slate-700 text-center max-w-2xl mx-auto`, una sola línea lógica (puede envolver). Sin comillas ni cursiva añadidas. Vacía = no se renderiza (ni espacio reservado).
- **Créditos**: línea institucional actual, separada por `border-t border-slate-200`, centrada, `text-[11px] text-slate-500`. Siempre visible.
- **Casos**: 3 espacios vacíos + frase → solo frase + créditos. Todo vacío → solo créditos (CA3.2).
- **Números de cuenta** (CA3.4): al renderizarse literal se conservan espacios y saltos del usuario; `break-words` (no `break-all`) para no partir el número.
- **Botón "Copiar cuenta"**: se recomienda retirarlo (ver P-UX2) para cumplir "sin textos añadidos por el sistema".

## 6. Estados de UI
| Estado | Dónde | Qué se ve (copy exacto en sección 7) |
|---|---|---|
| Carga | Toda la pestaña | Skeleton: 3 filas grises en zona 1, 3 columnas grises en zona 2, barra gris en zona 3. Botones deshabilitados. `aria-busy="true"`. |
| Error de carga | Toda la pestaña | Banner rojo suave arriba con [Reintentar]; zonas ocultas (no mostrar datos parciales que luego se guarden encima). |
| Biblioteca vacía | Zona 1 | Ilustración nula (solo icono `FileText`), texto de vacío y botón "Nuevo bloque". Zona 2 se muestra igual, con espacios vacíos. |
| Espacio vacío | Zona 2 | Recuadro discontinuo (5.3). |
| Sin bloques para agregar | Menú Agregar | "No hay bloques definidos" + "Nuevo bloque" (CA2.6). |
| Todos ya agregados | Menú Agregar | "Todos tus bloques ya están en este espacio." + "Nuevo bloque". |
| Bloque en uso | Modal editar / diálogo eliminar | Aviso informativo (editar) o advertencia (eliminar) con lista nota · espacio. |
| Validación | Modal bloque, frase | Error bajo el campo, borde `border-red-600`, `aria-invalid`. |
| Cambios sin guardar | Barra fija + punto en pestaña | Barra con [Descartar] [Guardar cambios]. |
| Guardando | Barra / botón modal | Botón con `Loader2` y "Guardando…", deshabilitado; resto editable bloqueado. |
| Guardado | Toast sonner | Éxito, 3 s. La barra desaparece. |
| Error al guardar | Toast sonner + barra se mantiene | No se pierden los cambios; se puede reintentar. |
| Deshabilitado | Botones Subir/Bajar en extremos; "Guardar bloque" mientras guarda | `disabled`, `opacity-50`, cursor normal. |
| Sesión expirada (401) | Global | Comportamiento existente de la app. |
| Primera vez tras migrar (HU4) | Arriba de zona 1 | Banner informativo descartable (una vez por usuario/empresa). |

## 7. Copy exacto (español)

### 7.1 Encabezados y ayudas
- Título pestaña: **Políticas internas**
- Subtítulo: "Textos que aparecen al pie de tus cotizaciones y facturas."
- Franja superior: **Ajustes de documentos** · "Días validez (Cotización)" · "Días validez (Factura)" · "Formato moneda" (labels actuales).
- Zona 1: **1. Bloques de texto** · "Escribe aquí tus textos una sola vez. Luego colócalos en el pie (paso 2)." · Botón: "Nuevo bloque"
- Columnas lista: "Descripción" · "Texto" · "Usado en" · valor vacío "Sin usar"
- Acciones fila: "Editar" · "Eliminar"
- Selector: "Pie de:" · pestañas "Cotizaciones" · "Facturas"
- Zona 2: **2. Espacios del pie** · "Agrega bloques a cada espacio. Los espacios vacíos no se muestran en el documento."
- Espacios: "Métodos de pago" · "Condiciones de pago" · "Información fiscal y legal"
- Botón de espacio: "Agregar bloque"
- Espacio vacío: "Vacío. No se mostrará en el documento."
- Zona 3: **3. Frase central** · label (visible): "Frase central del pie de Cotizaciones" / "...de Facturas" · placeholder: "Ej.: Gracias por confiar en nosotros." · ayuda: "Se muestra centrada debajo de los espacios. Déjala vacía para ocultarla." · contador "48 / 200"
- Vista previa: **Vista previa del pie de Cotizaciones** / **...de Facturas** · nota: "Así se verá en el documento, en la impresión/PDF y en el enlace público."

### 7.2 Menú Agregar bloque
- Encabezado: "Elige un bloque"
- Buscar (si > 8): label "Buscar bloque", placeholder "Descripción o texto"
- Sin resultados de búsqueda: "Ningún bloque coincide con la búsqueda."
- Sin bloques: "No hay bloques definidos" + "Nuevo bloque"
- Todos agregados: "Todos tus bloques ya están en este espacio." + "Nuevo bloque"

### 7.3 Modal bloque
- Título: "Nuevo bloque" / "Editar bloque"
- "Descripción" (requerido) · ayuda: "Nombre corto para reconocerlo. No aparece en el documento."
- "Texto" (requerido) · ayuda: "Aparece tal cual, con sus saltos de línea." · contador "212 / 1.000"
- Aviso en uso: "Este bloque se usa en: {Cotizaciones · Métodos de pago, Facturas · Métodos de pago}. Al guardar, el cambio se verá en todos esos documentos, incluidos los ya emitidos."
- Botones: "Cancelar" · "Guardar bloque" · guardando: "Guardando…"
- Errores:
  - "Escribe una descripción."
  - "Escribe el texto del bloque."
  - "El texto admite hasta 1.000 caracteres. Tienes {n}."
  - "Ya existe un bloque con la descripción “{descripción}”."
  - "La descripción admite hasta 80 caracteres." (ver P-UX4)

### 7.4 Eliminar
- Título: "¿Eliminar el bloque “{descripción}”?"
- En uso: "Este bloque está en uso en:" + lista "• {Nota} · {Espacio}" + "Se quitará de esos espacios y dejará de aparecer en todos los documentos, incluidos los ya emitidos. No se puede deshacer."
- Sin uso: "Este bloque no está en ningún pie. No se puede deshacer."
- Botones: "Cancelar" · "Eliminar bloque"

### 7.5 Barra y diálogo de salida
- Barra: "Tienes cambios sin guardar." · "Descartar" · "Guardar cambios" · guardando "Guardando…"
- Descartar (sin diálogo extra; restaura lo último guardado).
- Salida: título "¿Salir sin guardar?" · cuerpo "Tienes cambios sin guardar en el pie de los documentos." · botones "Seguir editando" · "Salir sin guardar"

### 7.6 Toasts (sonner)
- "Bloque guardado" · "Bloque eliminado" · "Pie de documentos guardado"
- Error: "No se pudo guardar. Revisa tu conexión e inténtalo de nuevo." · "No se pudo eliminar el bloque. Inténtalo de nuevo."

### 7.7 Carga, error y migración
- Biblioteca vacía: título "Aún no tienes bloques" · texto "Crea tu primer bloque, por ejemplo tus datos bancarios o tu régimen fiscal." · botón "Nuevo bloque"
- Error de carga: "No se pudieron cargar las políticas internas." · botón "Reintentar"
- Migración: "Pasamos tus notas anteriores a bloques. Revisa que cada uno esté en el espacio correcto." · botón "Entendido". Los bloques migrados sin espacio reconocible tienen la descripción "Nota anterior" (CA4.3).

### 7.8 Textos para lectores de pantalla
- Botones icono: "Subir {descripción} en {espacio}", "Bajar {descripción} en {espacio}", "Quitar {descripción} de {espacio}".
- Botón agregar: "Agregar bloque a {espacio} de {Cotizaciones|Facturas}".
- Anuncios (`aria-live="polite"`): "{descripción} agregado a {espacio}." · "{descripción} movido a la posición {i} de {n}." · "{descripción} quitado de {espacio}."
- Pestaña con cambios: "Facturas, con cambios sin guardar".

## 8. Design system aplicado
- No existe `design-system/AgendySuite/MASTER.md` en el repo. **No se generó** con `--persist`: escribiría una carpeta nueva en el repo y la regla del proyecto es no crear documentación fuera del vault; además el proyecto ya tiene un lenguaje visual implícito (CLAUDE.md: consola fiscal/contable, superficies planas, bordes discretos, morado solo como acento). Se usan **solo tokens/clases ya presentes** en `empresas/page.tsx`, `DocumentFooter.tsx` y `globals.css` (ver P-UX5).
- **Color**: acento `--color-primary #4f46e5` (hover `#4338ca`) solo en: pestaña activa, botón "Guardar cambios"/"Guardar bloque", "Nuevo bloque", foco. Neutros slate-200/300 (bordes), slate-500/600/700/800/900 (texto). Destructivo `red-700` (texto) / `red-600` (botón Eliminar bloque). Info `sky-50`/`sky-800` para el aviso de bloque en uso; advertencia `amber-50`/`amber-800` para eliminar en uso.
- **Tipografía**: la de la app. Títulos de zona `text-base font-semibold`; cuerpo `text-sm`; ayudas/contadores `text-xs`; títulos de espacio `text-xs font-bold uppercase tracking-widest`.
- **Espaciado**: zonas separadas por `border-t border-slate-200` + `pt-6 mt-6`; dentro `space-y-4`; columnas `gap-4`.
- **Radios**: contenedor `rounded-2xl` (existente), tarjetas/inputs `rounded-xl`, botones `rounded-xl` (no pill, se eliminan los chips redondos actuales).
- **Sombras**: solo el contenedor de la pestaña (`shadow-sm` existente) y la barra fija (`shadow-md` superior). Nada más.
- **Vista previa**: fondo `bg-white` y texto oscuro también en modo oscuro (representa papel, igual que el documento actual que fuerza `dark:text-slate-800`).
- **Densidad**: formulario, densidad baja-media (equivalente 4).

## 9. Checklist de accesibilidad WCAG 2.1 AA
- [x] **Contraste texto ≥ 4.5:1**: slate-900/800/700/600 sobre blanco (≥ 7:1); slate-500 sobre blanco 4.8:1 (solo textos secundarios, nunca menor); blanco sobre `#4f46e5` ≈ 6.3:1; red-700 sobre blanco ≈ 6.5:1. En modo oscuro: slate-400 sobre slate-900 ≈ 6.9:1. Prohibido `slate-400` sobre blanco.
- [x] **Elementos gráficos ≥ 3:1**: bordes de inputs slate-300 reforzados en foco; borde discontinuo del espacio vacío es decorativo (el texto lo explica).
- [x] **Áreas táctiles ≥ 44×44 px**: Subir/Bajar/Quitar, Editar/Eliminar, Agregar bloque, pestañas, cerrar modal, opciones del menú (`min-h-11`).
- [x] **Foco visible**: `focus-visible:ring-2 focus-visible:ring-primary/60 ring-offset-2` en todo control.
- [x] **Teclado**: orden de Tab = orden visual (zona 1 → pestañas → espacio 1 → 2 → 3 → frase → barra). Pestañas: flechas ←/→ cambian, Home/End, `role="tablist"`/`tab`/`tabpanel`, `aria-selected`. Menú Agregar: Enter/Espacio abre, ↑/↓ recorren, Enter elige, Esc cierra y devuelve el foco al botón. Modales: foco al primer campo (diálogo eliminar: a "Cancelar"), Tab atrapado, Esc cierra, al cerrar el foco vuelve al botón que lo abrió.
- [x] **Reordenar**: tras Subir/Bajar el foco sigue en el mismo botón del bloque movido (o pasa al otro botón si el actual queda deshabilitado) y se anuncia la nueva posición. Tras Quitar, el foco va al siguiente bloque o al botón "Agregar bloque".
- [x] **Formularios**: labels visibles (no solo placeholder), `aria-describedby` con ayuda y contador, `aria-invalid` + mensaje en error; si "Guardar bloque" falla por validación, el foco va al primer campo con error.
- [x] **Contadores**: `aria-live="polite"` solo cuando quedan ≤ 50 caracteres o se supera el límite (evita ruido).
- [x] **Estructura**: cada zona es `<section aria-labelledby>`; la lista de bloques es `<ul>`; cada espacio es un `<section>` con su título como encabezado.
- [x] **Movimiento**: resaltado de "recién agregado" sin animación con `prefers-reduced-motion`.
- [x] **Zoom 200 % / reflow 320 px**: sin scroll horizontal; textos no recortados sin ruta al completo.

## 10. Responsive
| Ancho | Zona 1 Biblioteca | Zona 2 Espacios | Zona 3 / Vista previa | Barra |
|---|---|---|---|---|
| ≥ 1024 px | Tabla de 3 columnas + acciones a la derecha | 3 columnas lado a lado (como el pie) | Ancho completo; preview a 3 columnas | Fija inferior, alineada al contenido |
| 640-1023 px | Filas en 2 líneas: descripción + "Usado en" arriba, texto abajo, acciones a la derecha | 1 columna, espacios apilados en orden | Preview a 2/3 columnas según el footer (`md:`) | Igual |
| < 640 px | Tarjetas apiladas: descripción, texto (2 líneas), "Usado en", acciones en fila de 2 botones de 44 px | Apilados; pestañas Cotizaciones/Facturas a ancho completo (50/50) | Frase a ancho completo; preview apilada 1 columna (como el documento en móvil) | Fija inferior a ancho completo, botones 50/50 |

- Modales y menú "Agregar bloque": en < 640 px se muestran como hoja a pantalla completa con encabezado fijo y botones abajo.
- No se oculta ningún dato en móvil: "Usado en" y todas las acciones siguen visibles.
- Sin arrastrar: Subir/Bajar idénticos en todas las resoluciones.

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
│ CONDICIONES DE PAGO        │
│ …                          │
│ 3 Frase central            │
│ [______________________]   │
│ Vista previa …             │
├────────────────────────────┤
│ Cambios sin guardar        │
│ [Descartar][Guardar camb.] │
└────────────────────────────┘
```

## 11. Decisiones visuales para README
- **Tres pasos numerados**: Políticas internas se organiza en "1. Bloques de texto", "2. Espacios del pie" y "3. Frase central", con vista previa al final. Se eliminan los marcadores `###`, los chips "+ bloque" y "Insertar todos".
- **Biblioteca única de bloques**: cada bloque tiene descripción (solo interna) y texto (hasta 1.000 caracteres) y muestra dónde se usa. Eliminar un bloque en uso pide confirmación con la lista exacta de espacios afectados.
- **Espacios que imitan el pie**: los 3 espacios fijos se editan en 3 columnas con el mismo orden y títulos que el documento, por pestaña Cotizaciones/Facturas. Se agregan bloques en 2 clics y se reordenan con Subir/Bajar, accesibles por teclado.
- **Footer literal**: el documento muestra solo el texto de los bloques bajo el título de su espacio, una frase central opcional y los créditos. Los espacios vacíos y la frase vacía no se muestran.
- **Un solo botón de guardado para el pie**: la composición del pie se guarda con una barra "Guardar cambios" que solo aparece si hay cambios; los bloques se guardan desde su propio modal.

## 12. Necesidades de datos para el arquitecto
(Sin definir endpoints ni contratos.)
- **Biblioteca**: por empresa, lista de bloques con identificador estable, descripción, texto (con saltos de línea), orden de creación, y para cada bloque **dónde se usa** (nota × espacio) para "Usado en" y los avisos de editar/eliminar.
- **Composición por nota** (Cotizaciones y Facturas): para cada uno de los 3 espacios, la lista ordenada de identificadores de bloque.
- **Frase central**: un texto por nota (Cotizaciones, Facturas), ≤ 200 caracteres, vacío permitido.
- **Validaciones que la UI necesita del servidor**: descripción duplicada (sin distinguir mayúsculas), límites de 1.000 / 200 / 80 caracteres, aislamiento por empresa.
- **Guardado de la composición**: guardar las dos notas (espacios + frase) en una sola acción, todo o nada.
- **Eliminar bloque**: debe quitarlo también de las composiciones que lo usan, en la misma operación.
- **Migración**: indicador de si la empresa acaba de ser migrada (para el banner único) y si el usuario ya lo descartó.
- **Documentos** (vista interna, impresión/PDF, enlace público): composición resuelta (título de espacio + textos en orden) + frase central + razón social, para el tipo de documento correspondiente.

## 13. Preguntas abiertas
- **P-UX1** Los campos "Días validez" y "Formato moneda" siguen en esta pestaña en una franja superior compacta. ¿Prefieres moverlos a la pestaña "Parámetros" para que Políticas internas sea solo el pie? *Recomendación*: moverlos en otra iteración; por ahora quedan arriba sin cambios.
- **P-UX2** Botón "Copiar cuenta" del footer actual (solo pantalla, no impresión). Choca con CA3.1 "sin textos añadidos por el sistema". *Recomendación*: retirarlo.
- **P-UX3** El documento actual dice "Información Fiscal & Legal"; la spec dice "Información fiscal y legal". *Recomendación*: usar "Información fiscal y legal" (en mayúsculas en el documento).
- **P-UX4** La spec no fija largo de la descripción. *Recomendación*: 80 caracteres (igual que el título actual).
- **P-UX5** No existe `design-system/AgendySuite/MASTER.md`. ¿Autorizas generarlo con `search.py --design-system --persist` (crea carpeta en el repo) en una tarea aparte? Esta UX no lo necesita.
- **P-UX6** Frase central: se diseña como una sola línea lógica sin saltos de línea. Confirmar con la historia que redacta el PO.

## 14. Trazabilidad (`search.py`, ui-ux-pro-max)
Script: `~/.claude/plugins/synced/.../ui-ux-pro-max~g3/.claude/skills/ui-ux-pro-max/scripts/search.py` (intérprete `python`). Stack detectado: `frontend/package.json` (Next.js 16, Tailwind 4) + CLAUDE.md.

| Comando | Resultado usado |
|---|---|
| `search.py "reusable text snippets library" --domain ux` | Essential Text Truncation (Critical) → extracto de 2 líneas con ruta al texto completo (Editar); Text Reflow → sin cajas de alto fijo. |
| `search.py "reorder list keyboard" --domain ux` | Keyboard Navigation (High) → orden de Tab = orden visual; reordenar con botones, no arrastrar. |
| `search.py "delete confirmation dialog" --domain ux` | Confirmation Dialogs (High) → diálogo antes de eliminar; Confirmation Messages → toasts de éxito. |
| `search.py "unsaved changes warning" --domain ux` | Cancellable State Transitions → estado final directo (no depender de animaciones) en agregar/mover. Sin guía específica de "cambios sin guardar": barra + diálogo de salida por criterio estándar (fallback). |
| `search.py "character counter textarea" --domain ux` | 0 resultados. |
| `search.py "input count limit" --domain ux` (reintento) | Input Labels (High) → label visible siempre; contador como ayuda. Contador en sí: **fallback sin coincidencia**. |
| `search.py "inline form validation error" --domain ux` | Focusable Error Summary / Inline Validation → error junto al campo, foco al primer error al guardar. |
| `search.py "empty state" --domain ux` | Empty States → mensaje + acción ("Aún no tienes bloques" + "Nuevo bloque"). |
| `search.py "form tabs accessibility" --stack nextjs` | Link scroll → `scroll={false}` al cambiar `?tab=` (ya en ADR 012). |

No se ejecutó `--design-system --persist` (ver P-UX5).

Diseño UX listo para el arquitecto.
