---
tags: [SLS, ux]
tipo: ux
proyecto: Smart Logic Solutions (SLS)
estado: listo-para-arquitecto
fecha: 2026-12-04
---

# UX: Etiquetas de despacho multi-tamaño (3x4, 4x4, 4x6)

Proyecto: [[SLS]] · Spec: [[Spec - Etiquetas de despacho multi-tamaño|Spec - Etiquetas de despacho multi-tamaño]] · Índice: [[SLS|SLS]]

> **Decisiones del dueño que prevalecen sobre la spec**: selector explícito que recuerda el último tamaño usado. Tamaños **3x4, 4x4 y 4x6, todos verticales** (no existe 6x4; donde la spec dice HU-06 "6x4 horizontal", léase **4x6 vertical, 4" de ancho x 6" de alto**). Se mantiene el estilo visual de la 4x4 actual y **no** se usa `Js/Etiquetas/Etiqueta_Envio.js`. Habrá un único bloque de pago: COD con saldo `TOTAL − PAGO` o PAGADA. Campos nuevos: No. Factura, Zona / Sector, Contenido y Notas (Notas solo en domicilio). Los campos vacíos ocultan su fila y los textos largos se cortan por líneas con "…". El QR mide al menos 20 mm en 3x4.

---

## 1. Historias cubiertas

| Historia (spec) | Cobertura en este diseño |
|---|---|
| HU-01 Elegir tamaño | §3.1 y §4.1: selector en el modal, recuerda el último tamaño, redibuja sin cerrar |
| HU-02 Arreglar la 4x4 sin cambiar su estilo | §4.3: presupuesto en mm, un solo bloque de pago, banda inferior QR + pago |
| HU-03 No. Factura, Zona, Contenido, Notas | §4.3–4.5 y §5.3: filas, rótulos, ocultar si está vacío, límite de líneas |
| HU-04 Estado de pago sin desborde | §5.2: un solo bloque (COD, PAGADA o ninguno en nacional) |
| HU-05 Plantilla 3x4 | §4.2: escalera de reducción |
| HU-06 (reinterpretada) Plantilla **4x4 → 4x6 vertical** | §4.4 |
| HU-07 QR legible | §5.4: 20 / 22 / 30 mm, zona de silencio, módulo ≥ 0,75 mm |
| HU-08 Una sola página | §4.1 (regla de impresión = mismo nodo, `@page` del tamaño, sin márgenes extra) |
| HU-09 Vista previa fiel | §3.2 y §4.1 |
| HU-10 Fecha de la factura | §11 (dato requerido); decisión del dueño pendiente (P-08) |

---

## 2. Recomendación y justificación de stack visual

- **Proyecto existente con sistema visual de facto.** Se respeta el stack que ya tiene: ASP.NET MVC 5 + Razor, **Bootstrap 5** para el modal y el selector (`btn-group` + `btn-check`), **jQuery** y la librería QR que ya está cargada (`QRCode`). **Font Awesome** (`fa-solid`) se mantiene como iconografía de la etiqueta.
- **No hay gráficos ni dashboard.** No aplican Tailwind, FlyonUI, ApexCharts, etc. Proponerlos sería ruido.
- **Tipografía de la etiqueta:** `Helvetica Neue / Helvetica / Arial` de sistema (como hoy), en **negrita (≥ 600)**. Sin webfonts, para no depender de la carga antes de imprimir.
- **No se proponen librerías nuevas.** La forma de imprimir (iframe o ventana, CSS por tamaño) la decide el architect.

---

## 3. Flujos de usuario y arquitectura de pantalla

Tipo de pantalla: **modal de Bootstrap con vista previa de un objeto impreso**. No aplican el App Shell ni el Bento Grid. La "pantalla" principal es la propia etiqueta física.

### 3.1 Flujo principal (domicilio y nacional, igual en ambos)

1. El operador pulsa **Procesar** (alta o edición) o **Imprimir** en una fila de la tabla.
2. Se abre el modal **"Imprimir etiqueta · Entrega a domicilio"** o **"Imprimir etiqueta · Envío nacional"**. El título ya no dice "4x4".
3. El selector muestra **el último tamaño usado en ese equipo y navegador**, o **4x4** si es la primera vez.
4. La vista previa se dibuja en ese tamaño. Mientras el logo y el QR no estén listos, **Imprimir** queda deshabilitado con el texto "Preparando…".
5. (Opcional) El operador cambia el tamaño. La vista previa se redibuja en ≤ 1 s sin cerrar el modal y sin perder datos, y el nuevo tamaño se guarda como preferencia.
6. Pulsa **Imprimir 3x4 / 4x4 / 4x6** (el botón repite el tamaño para confirmar). Se abre el diálogo de impresión con **1 página** del tamaño elegido.
7. El modal se cierra, como hoy.

### 3.2 Caminos de error

| Situación | Comportamiento |
|---|---|
| El logo del cliente no carga o no existe | Se oculta el logo y se conserva su espacio. El logo SLS sigue a la derecha. No bloquea la impresión |
| Falla la generación del QR o falta `NFACTURA` | Dentro del marco del QR va el texto "QR NO DISPONIBLE" (7 pt). Arriba de la vista previa sale una alerta `alert-warning`: "No se pudo generar el código QR. Puedes imprimir, pero no se podrá escanear." Imprimir sigue habilitado (es decisión del dueño, ver Preguntas abiertas) |
| El contenido medido supera el marco (red de seguridad) | Se avisa con `alert-warning` en el modal: "El contenido no cabe en 3x4. Prueba 4x4 o 4x6." El tamaño más grande queda resaltado. **No debería ocurrir nunca** si se aplican los límites de §5.3. Esta comprobación es la defensa ante datos imprevistos |
| `localStorage` guarda un valor inválido (p. ej. "6x4" o un valor de `Etiqueta_Envio.js`) | Se ignora y se usa 4x4 |
| La impresora no está configurada al mismo tamaño | No se puede detectar (spec §3). Debajo del selector hay un texto de ayuda permanente: "Configura la impresora con este mismo tamaño y escala 100 %." |

---

## 4. Pantallas y componentes

### 4.1 Modal "Imprimir etiqueta" (común a domicilio y nacional)

```
┌────────────────────────────────────────────────────────┐
│ [ico print] Imprimir etiqueta · Entrega a domicilio [X]│  header bg-dark, texto blanco
├────────────────────────────────────────────────────────┤
│ Tamaño de etiqueta                                     │  barra de herramientas (bg-light)
│ ┌──────────┬──────────┬──────────┐                     │  grupo de radios btn-check
│ │   3x4    │ ■ 4x4 ■  │   4x6    │                     │  altura ≥ 44 px por opción
│ │ 76x102 mm│102x102 mm│102x152 mm│                     │  2.ª línea: medidas en mm
│ └──────────┴──────────┴──────────┘                     │
│ Configura la impresora con este mismo tamaño y escala  │  texto de ayuda #495057
│ 100 %.                                   Vista al 100 %│  indicador de escala (derecha)
├────────────────────────────────────────────────────────┤
│  (alerta warning opcional: QR o desborde)              │
│  ┌──────────── escenario gris (#e9ecef) ────────────┐  │
│  │          ┌──────── hoja blanca ────────┐         │  │  hoja = tamaño de página real
│  │          │  ┌── marco negro redondeado ─┐        │  │  con la misma CSS que se imprime
│  │          │  │      ETIQUETA             │        │  │
│  │          │  └───────────────────────────┘        │  │
│  │          └─────────────────────────────┘         │  │
│  └──────────────────────────────────────────────────┘  │
├────────────────────────────────────────────────────────┤
│ [Cerrar]                              [ico Imprimir 4x4]│  botones de 44 px de alto (no btn-sm)
└────────────────────────────────────────────────────────┘
```

- **Ubicación del selector:** una **barra propia entre el header y la vista previa**, alineada a la izquierda. Es lo primero que se recorre con Tab después del título. Va como grupo de radios (`role="radiogroup"`, `aria-label="Tamaño de etiqueta"`) con tres opciones en este orden: **3x4 · 4x4 · 4x6**, de menor a mayor.
- **Ancho del modal:** fijo, unos **480 px** (la 4x4 y la 4x6 miden 4" = 384 px CSS de ancho, más el escenario). Al cambiar de tamaño el ancho no varía y la 3x4 se centra, para que el modal no "salte".
- **Vista previa con escala fiel:**
  - La etiqueta se maqueta **siempre a su tamaño físico en unidades CSS** (`in`/`mm`, 1 in = 96 px CSS). Así los saltos de línea, los truncados y lo oculto son **idénticos** en pantalla y en papel.
  - Si no cabe en el alto disponible (la 4x6 mide 576 px CSS de alto y en 1366x768 hay unos 450 px útiles), se aplica **solo una escala visual uniforme** al escenario: `factor = min(1, alto disponible / alto de la hoja, ancho disponible / ancho de la hoja)`. Nunca se vuelve a maquetar a otro tamaño. Sin scroll horizontal (CA-09.2).
  - El indicador "Vista al NN %" deja claro cuándo la vista está reducida. Al 100 % el tamaño en pantalla depende del DPI del monitor: "fiel" significa proporción y contenido idénticos, no milímetros exactos en la pantalla.
  - La **hoja blanca** representa la página completa, con margen de seguridad incluido. Así el operador ve que el marco no toca el borde.
- **Regla de impresión (para el architect):** se imprime **el mismo nodo de la vista previa, incluido el contenedor con su marco**, con la misma hoja de estilos, `@page { size: <ancho> <alto>; margin: 0 }` del tamaño elegido y **sin padding extra en `body`**.
  - Hallazgo: hoy `Global.imprimirEtiqueta` (`Js/Global.js` ~476-538) copia solo el `innerHTML`, con lo que **pierde el marco redondeado y el layout flex**. Además añade `padding: 4mm` al `body` (fija `@page` en 4in), no carga Font Awesome (los iconos salen vacíos en papel) e inyecta una regla global de 12 px.
  - Por eso hoy **la impresión no es igual a la vista previa** y el corte se agrava en papel. Detalle técnico de la constatación: [Seguro] por lectura del código.

### 4.2 Estructura común de la etiqueta (orden de bloques, de arriba abajo)

| # | Bloque | Domicilio | Nacional | Si está vacío |
|---|---|---|---|---|
| 1 | **Cabecera de logos**: logo cliente a la izquierda, logo SLS a la derecha | Sí | Sí | Sin logo cliente: se oculta la imagen y el SLS sigue a la derecha |
| — | Separador (línea 0,4 mm) | | | |
| 2 | **Fecha │ Teléfono** (icono + rótulo + valor, con divisor vertical) | Sí | Sí | Sin teléfono: se ocultan la celda y el divisor, y Fecha ocupa el ancho completo |
| — | Separador | | | |
| 3 | **Zona / Sector**: el texto más grande de la zona de datos (CA-03.4, pendiente de P-06) | Sí | Sí | Se oculta la fila entera |
| 4 | **Destinatario** (icono `fa-image-portrait`) | Sí | Sí | Nunca debería venir vacío. Si viene, se oculta |
| 5 | **Dirección** (icono `fa-location-dot`): 1.ª línea provincia/ciudad en grande, luego la dirección | Sí | Sí | Sin provincia: se oculta solo esa línea |
| 6 | **Contenido**: rótulo en línea "CONTENIDO:" + texto (icono `fa-box`) | Sí | Sí | Se oculta (registros antiguos) |
| 7 | **Notas**: rótulo en línea "NOTAS:" + texto (icono `fa-file-lines`) | Sí | **Nunca** | Se oculta. Desaparece la línea fija "NOTAS: ____" |
| — | Separador | | | |
| 8 | **Banda inferior**: QR enmarcado a la izquierda; a la derecha, **No. Factura** + **bloque de pago** | Sí | QR + No. Factura en grande (sin pago) | — |
| 9 | Pie "¡GRACIAS POR TU COMPRA!" | Solo si P-11 = sí y solo en 4x6 | Solo si P-11 = sí y solo en 4x6 | — |

- **Cambio de disposición respecto a la 4x4 actual (único cambio estructural):** el QR deja de ir centrado en su propia fila y pasa a la **banda inferior junto al bloque de pago**. Eso libera unos 25 mm de alto, y así caben los 4 campos nuevos sin salir del marco. Se conservan todos los elementos de estilo: marco negro redondeado, logos, iconos, QR con marco redondeado, caja de pago redondeada con pastilla negra.
- **El espacio sobrante se queda al final de la zona de datos** (bloques 3–7 alineados arriba). La banda inferior va **anclada al fondo del marco**, así que el QR y el pago caen siempre en el mismo sitio, lo que agiliza el escaneo en cadena.
- **No. Factura** se imprime como texto en la banda, encima del bloque de pago, con el rótulo "No. FACTURA". Así queda junto al QR, que codifica ese mismo valor (lectura humana del código).

### 4.3 Wireframe 4x4 (101,6 x 101,6 mm), domicilio con COD y todos los campos

```
 ┌─ página 101,6 mm ───────────────────────────────────┐
 │ 2 mm margen de seguridad                            │
 │ ╭─ marco 0,5 mm, radio 3 mm, padding 2,5 mm ─────╮  │
 │ │ [LOGO CLIENTE 32x11 mm]       [LOGO SLS 24x11] │  │ 11,0 mm
 │ │────────────────────────────────────────────────│  │  1,5
 │ │ [cal] FECHA          ┃ [tel] TELÉFONO          │  │  6,5
 │ │       01/12/2026     ┃       (809) 555-0000    │  │
 │ │────────────────────────────────────────────────│  │  1,5
 │ │ ZONA / SECTOR                                  │  │  7,0
 │ │ NACO - PIANTINI                     (12 pt)    │  │
 │ │ [per] DESTINATARIO                             │  │  6,5
 │ │       JUAN PÉREZ RODRÍGUEZ             (1 lín.)│  │
 │ │ [loc] SANTO DOMINGO D.N.          (11 pt)      │  │ 11,4
 │ │       C/ Las Palmas #12, Edif. Torre Azul,     │  │
 │ │       Apto 4B, frente al parque…      (2 lín.) │  │
 │ │ [box] CONTENIDO: 2 camisas talla M, 1 pantalón │  │  6,5
 │ │       jean azul…                      (2 lín.) │  │
 │ │ [not] NOTAS: Llamar 10 min antes, dejar con el │  │  6,5
 │ │       conserje si no hay nadie…       (2 lín.) │  │
 │ │                (hueco libre ≥ 3 mm)            │  │
 │ │────────────────────────────────────────────────│  │  1,5
 │ │ ╭────────╮  No. FACTURA  F-000123   (9 pt)     │  │
 │ │ │        │  ╭───────────────────────────────╮  │  │
 │ │ │  QR    │  │[$] COBRO CONTRA ENTREGA ▐COBRAR▌│  │ 25,0
 │ │ │ 22 mm  │  │ RD$ 1,250.00          (16 pt)  │  │  │
 │ │ ╰────────╯  ╰───────────────────────────────╯  │  │
 │ ╰────────────────────────────────────────────────╯  │
 └─────────────────────────────────────────────────────┘
```

Presupuesto vertical 4x4 (área útil **91,6 mm**). Caso máximo con todos los campos llenos: 11 + 1,5 + 6,5 + 1,5 + 7 + 6,5 + 11,4 + 6,5 + 6,5 + 3,2 (4 huecos de 0,8) + 1,5 + 25 = **88,1 mm**. Sobran **3,5 mm** de reserva.

### 4.4 Wireframe 4x4 → **4x6 vertical** (101,6 x 152,4 mm)

```
 ╭─ marco (área útil 90,6 x 141,4 mm) ────────────╮
 │ [LOGO CLIENTE 38x16 mm]      [LOGO SLS 30x16]  │ 16,0 mm
 │────────────────────────────────────────────────│  1,5
 │ [cal] FECHA            ┃ [tel] TELÉFONO        │  8,0   (valores 11 pt)
 │────────────────────────────────────────────────│  1,5
 │ ZONA / SECTOR                                  │ 15,8   (16 pt, 2 lín.)
 │ NACO - PIANTINI - TORRE                        │
 │ [per] DESTINATARIO                             │ 12,6   (12 pt, 2 lín.)
 │       JUAN PÉREZ RODRÍGUEZ                     │
 │ [loc] SANTO DOMINGO D.N.            (13 pt)    │ 17,6   (dir. 10 pt, 3 lín.)
 │       C/ … 3 líneas …                          │
 │ [box] CONTENIDO: … 3 líneas …       (9 pt)     │ 11,1
 │ [not] NOTAS: … 3 líneas …           (9 pt)     │ 11,1
 │                (hueco libre)                   │
 │────────────────────────────────────────────────│  1,5
 │ ╭──────────╮ No. FACTURA  F-000123  (11 pt)    │
 │ │          │ ╭────────────────────────────╮    │
 │ │   QR     │ │[$] COBRO CONTRA ENTREGA      │   │ 33,0
 │ │  30 mm   │ │ RD$ 1,250.00     (20 pt)     │   │
 │ │          │ │              ▐ COBRAR ▌      │   │
 │ ╰──────────╯ ╰────────────────────────────╯    │
 │      ♥  ¡GRACIAS POR TU COMPRA!  ♥  (solo P-11)│  4,0
 ╰────────────────────────────────────────────────╯
```

Presupuesto 4x6 (área útil **141,4 mm**): 16 + 1,5 + 8 + 1,5 + 15,8 + 12,6 + 17,6 + 11,1 + 11,1 + 5 (5 huecos de 1) + 1,5 + 33 = **134,7 mm**. Sobran **6,7 mm**, así que cabe el pie opcional (4 mm) con 2,7 mm de reserva. Los tamaños de letra de la 4x6 recuperan y superan los de la 4x4 actual (CA-06.2: monto y Zona ≥ 4x4).

### 4.5 Wireframe 3x4 (76,2 x 101,6 mm)

```
 ╭─ marco (área útil 68,2 x 93,6 mm) ─╮
 │ [LOGO CLIENTE 30x10]  [SLS 18x10]  │ 10,0 mm
 │────────────────────────────────────│  1,2
 │ [cal] FECHA      ┃ [tel] TELÉFONO  │  6,0   (valores 8 pt)
 │       01/12/2026 ┃ (809) 555-0000  │
 │────────────────────────────────────│  1,2
 │ ZONA / SECTOR                      │  7,0   (11 pt, 1 lín.)
 │ NACO - PIANTINI                    │
 │ [per] DESTINATARIO                 │  6,5   (9 pt, 1 lín.)
 │       JUAN PÉREZ RODRÍGUEZ…        │
 │ [loc] SANTO DOMINGO D.N.  (9 pt)   │ 10,3   (dir. 7,5 pt, 2 lín.)
 │       C/ Las Palmas #12, Edif.     │
 │       Torre Azul, Apto 4B…         │
 │ [box] CONTENIDO: 2 camisas talla   │  6,4   (7,5 pt, 2 lín.)
 │       M, 1 pantalón jean azul…     │
 │ [not] NOTAS: Llamar 10 min antes,  │  6,4   (7,5 pt, 2 lín.)
 │       dejar con el conserje…       │
 │            (hueco libre)           │
 │────────────────────────────────────│  1,2
 │ ╭───────╮ No. FACTURA F-000123     │
 │ │  QR   │ ╭──────────────────────╮ │ 23,0
 │ │ 20 mm │ │CONTRA ENTREGA ▐COBRAR▌│ │
 │ ╰───────╯ │RD$ 1,250.00  (14 pt) │ │
 │           ╰──────────────────────╯ │
 ╰────────────────────────────────────╯
```

Presupuesto 3x4 (área útil **93,6 mm**): 10 + 1,2 + 6 + 1,2 + 7 + 6,5 + 10,3 + 6,4 + 6,4 + 3,2 + 1,2 + 23 = **82,4 mm**. Sobran **11,2 mm**. El ancho es la restricción real (unos 46 caracteres por línea frente a unos 55 de la 4x4); el alto no lo es.

**Escalera de reducción en 3x4** (se aplica en este orden; cada paso solo si el anterior no basta. Los pasos 1–4 ya vienen aplicados en la plantilla base):
1. **Se quita el icono del bloque de pago** (`fa-hand-holding-dollar`) y en la pastilla queda solo el texto. El rótulo pasa de "COBRO CONTRA ENTREGA" a "CONTRA ENTREGA".
2. **Logo SLS reducido** a un máximo de 18 x 10 mm (≈ 55 % del de 4x4). El logo del cliente conserva la prioridad (30 x 10 mm), porque identifica al remitente ante el destinatario. Si P-09 lo pide, se cambia la prioridad.
3. **Iconos de las filas a 3 mm** y separación icono-texto de 1,5 mm.
4. **Separadores de 1,2 mm** en vez de 1,5 mm y huecos de 0,8 mm.
5. Si un dato aún desborda (red de seguridad), se recorta **primero Notas** (a 1 línea), **luego Contenido** (a 1 línea) y **después la Dirección** (sin tocar la línea de provincia). **Nunca** se reducen ni se ocultan Zona, Fecha, Teléfono, No. Factura, el QR ni el monto.
6. **El logo SLS se oculta solo como último recurso**, si el dueño lo aprueba en P-09. Hoy no hace falta: sobran 11 mm.

---

## 5. Especificación de componentes ricos (adaptada a la etiqueta impresa)

> En este proyecto no aplican tarjetas KPI, sparklines ni gráficos: la feature es un documento térmico monocromo. Las equivalencias son el bloque de pago (el "KPI" que el mensajero debe leer de un vistazo), el QR y las filas de datos.

### 5.1 Filas de datos (componente "fila con icono")
- Estructura: `[icono 3,5–4,5 mm] [rótulo en mayúsculas, negrita] / [valor]`. En Contenido y Notas el rótulo va en línea ("CONTENIDO: texto…") para ahorrar una línea.
- **Todo el texto en negro puro `#000`.** Se eliminan los grises `#555555` y `#333333` de la 4x4 actual: en térmica de 203 dpi el gris se tramea y el texto sale "picado". La jerarquía se marca con tamaño y peso, nunca con color.
- Peso mínimo 600. Rótulos en 700–800 y valores en 700–900. Se evita el peso 400, porque las fuentes finas desaparecen con el calor bajo.

### 5.2 Bloque de pago (uno solo, nunca dos)

| Caso | Condición | Contenido | Pastilla negra |
|---|---|---|---|
| **COD** | Domicilio y `PAGO < TOTAL` | Rótulo "COBRO CONTRA ENTREGA" (3x4: "CONTRA ENTREGA") y monto **`TOTAL − PAGO`** con formato `RD$ #,##0.00` | "COBRAR" con icono `fa-circle-dollar-to-slot` (sin icono en 3x4), a la derecha del rótulo |
| **PAGADA** | Domicilio y `PAGO ≥ TOTAL` | Sin monto. Solo la pastilla centrada en la caja, más grande | "PAGADA" con icono `fa-circle-check`, a 11 / 12 / 14 pt (3x4 / 4x4 / 4x6) |
| **Nacional** | Envío nacional | **Sin bloque de pago** (CA-04.4). A la derecha del QR, "No. FACTURA" en grande (12 / 14 / 18 pt) | — |

- **Pago parcial:** se imprime **solo el saldo** `TOTAL − PAGO`, como decidió el dueño. Mostrar "Total X · Abonado Y" (7 pt, solo en 4x6) queda como **propuesta no implementada** hasta que el dueño cierre P-04.
- Caja: borde 0,4 mm, radio 2,5 mm y padding de 1,5–2 mm. Fila 1: rótulo a la izquierda y pastilla a la derecha. Fila 2: monto **en una sola línea, nunca partido**.
- Si el monto no cabe a su tamaño, baja hasta el mínimo de 14 pt. Por cálculo, "RD$ 123,456.00" cabe a 14 pt en 3x4 (≈ 38 mm de unos 40 mm útiles).
- Pastilla: fondo negro sólido, texto blanco en negrita y radio 1,5 mm. Es el único texto invertido de la etiqueta.

### 5.3 Reglas de líneas por campo y tamaño (cierra la tabla de la spec, P-05)

| Campo | 3x4 | 4x4 | 4x6 | Si no cabe |
|---|---|---|---|---|
| Zona / Sector | 1 | 1 | 2 | "…" |
| Destinatario | 1 | 1 | 2 | "…" |
| Provincia/ciudad (línea grande de dirección) | 1 | 1 | 1 | "…" |
| Dirección | 2 | 2 | 3 | "…" |
| Contenido (máx. 100 car. en el formulario) | 2 | 2 | 3 | "…" |
| Notas (sin máximo en el formulario) | 2 | 2 | 3 | "…" |
| Fecha, Teléfono, No. Factura, Monto | 1, **nunca se trunca** | 1, nunca | 1, nunca | se reduce la letra hasta el mínimo de §7 |

- Capacidad aproximada por línea con texto de datos en Arial bold y mayúsculas/minúsculas mezcladas (sirve para preparar los datos de prueba de QA): **3x4 ≈ 46, 4x4 ≈ 55, 4x6 ≈ 50 caracteres**. En la 4x6 la letra es mayor.
- Con esto, Contenido (100 car.) cabe completo en 3x4 casi siempre (2 × 46 = 92) y en 4x4 siempre (110). Notas largas (300 car.) se cortan en todos los tamaños.
- La guía de ui-ux-pro-max (Essential Text Truncation, Critical) advierte que no conviene truncar información esencial. Mitigación:
  - La vista previa muestra el corte antes de imprimir.
  - El texto completo está en el sistema y se llega a él desde el QR.
  - Los datos esenciales para entregar y cobrar (Zona, Teléfono, Factura, Monto) nunca se truncan.
- Que las Notas cortadas generen un aviso al operador queda en Preguntas abiertas.

### 5.4 QR enmarcado

| | 3x4 | 4x4 | 4x6 |
|---|---|---|---|
| Lado del QR impreso | **20 mm** | **22 mm** | **30 mm** |
| Marco (borde 0,5 mm, radio 2 mm) | lado exterior ≈ 22,5 mm | ≈ 25 mm | ≈ 33 mm |
| Zona de silencio blanca dentro del marco | ≥ 4 módulos (≈ 2,5 mm), incluida en el lado del QR | ídem | ídem |

- Hoy el QR se genera a 45 x 45 px (≈ 12 mm) dentro de un contenedor de 75 px. **El QR actual impreso mide unos 12 mm**, así que el nuevo es casi el doble en todos los tamaños.
- **Requisitos para el architect:**
  - Generar el QR **al tamaño final**, no estirar uno pequeño, y sin suavizado (`image-rendering: pixelated` o equivalente).
  - Módulo ≥ **0,75 mm (≈ 6 puntos a 203 dpi)**.
  - Con un No. Factura corto (versión 1–2, 21–25 módulos), 20 mm da 0,8–0,95 mm por módulo, que cumple.
  - Bajar la corrección de **H a M** agranda los módulos sin cambiar el contenido. Se sugiere, pero lo valida el architect.

### 5.5 Cabecera de logos

| | 3x4 | 4x4 | 4x6 |
|---|---|---|---|
| Logo cliente (máx. ancho x alto, `object-fit: contain`, izquierda) | 30 x 10 mm | 32 x 11 mm | 38 x 16 mm |
| Logo SLS (`Logo_Blanco_Negro.webp`, derecha) | **18 x 10 mm** | 24 x 11 mm | 30 x 16 mm |

---

## 6. Estados de UI

| Estado | Modal / selector | Vista previa | Botón Imprimir |
|---|---|---|---|
| **Carga** (al abrir o al cambiar de tamaño) | Selector activo. Durante el redibujado (< 1 s) no se bloquea | Se mantiene la etiqueta anterior hasta pintar la nueva, sin parpadeo en blanco | Deshabilitado, con spinner y el texto "Preparando…" hasta que el QR y el logo terminen (con un tiempo máximo; si el logo no llega, se sigue sin él) |
| **Vacío** (campos opcionales) | — | Las filas vacías se ocultan sin rótulo, sin "____" y sin hueco reservado (§4.2) | Habilitado |
| **Error** | `alert-warning` arriba de la vista previa (§3.2) | QR: marco con "QR NO DISPONIBLE". Desborde: aviso y sugerencia de un tamaño mayor | QR: habilitado (P-12). Desborde: habilitado con aviso |
| **Éxito** | Se abre el diálogo de impresión y el modal se cierra (como hoy). Se guarda la preferencia de tamaño | — | — |
| **Deshabilitado** | El tamaño activo se marca con `btn-dark` relleno y los inactivos con `btn-outline-dark` | — | Deshabilitado con `disabled` y `aria-disabled`, con contraste del texto ≥ 4,5:1 sobre el fondo deshabilitado |

---

## 7. Design system aplicado

- **No existe `design-system/SLS/MASTER.md`.** La propuesta genérica de `search.py --design-system` (azul #2563EB / naranja, Playfair Display) **se descarta**: la etiqueta es un impreso térmico monocromo y el dueño exige conservar el estilo de la 4x4 actual. Por eso no se ejecutó `--persist`, que además escribiría documentación dentro del repo, y la regla global es tenerla en el vault.
- Los tokens de abajo **salen de la vista actual** `_Etiqueta_Factura_Delivery.cshtml` y se ajustan para la térmica. Son el sistema de facto de la etiqueta. El modal usa los tokens de Bootstrap 5 que ya hay (`bg-dark`, `bg-light`, `btn-dark`, `btn-outline-dark`, `rounded-pill`).

| Token | 3x4 | 4x4 | 4x6 | Origen / nota |
|---|---|---|---|---|
| Color de texto, borde y pastilla | `#000` | `#000` | `#000` | Se quitan `#555`/`#333` (térmica) |
| Fondo | `#fff` | `#fff` | `#fff` | — |
| Margen de seguridad página → marco | 1,5 mm | 2 mm | 2 mm | Tolerancia de troquel y driver |
| Marco: borde / radio / padding | 0,5 mm / 3 mm / 2 mm | 0,5 mm (2 px) / 3 mm (≈ 12 px actual) / 2,5 mm | 0,5 mm / 3 mm / 3 mm | Actual: 2 px, 12 px, 16 px |
| Separador (`hr`) | 0,4 mm | 0,4 mm (1,5 px actual) | 0,4 mm | ≥ 3 puntos a 203 dpi |
| Rótulo (mayúsculas, 800) | **6 pt** | 6,5 pt | 7,5 pt | Actual: 9–10 px ≈ 6,75–7,5 pt |
| Fecha / Teléfono (valor) | 8 pt | 9 pt | 11 pt | Actual: 12 px = 9 pt |
| Zona / Sector | 11 pt | 12 pt | 16 pt | Nuevo; el mayor de los datos |
| Destinatario | 9 pt | 10,5 pt | 12 pt | Actual: 14 px = 10,5 pt |
| Provincia/ciudad | 9 pt | 11 pt | 13 pt | Actual: 15 px ≈ 11 pt |
| Dirección | 7,5 pt | 8,5 pt | 10 pt | Actual: 12 px = 9 pt |
| Contenido / Notas | 7,5 pt | 8 pt | 9 pt | Nuevo |
| No. Factura | 8 pt | 9 pt | 11 pt | Nacional: 12 / 14 / 18 pt |
| Monto COD | **14 pt** | 16 pt | 20 pt | Actual: 22 px = 16,5 pt |
| Texto de la pastilla | 8 pt | 9 pt | 11 pt | Actual: 11 px ≈ 8 pt |
| Interlineado | 1,15 | 1,15 | 1,15 | — |
| Iconos de fila | 3 mm | 3,7 mm (14 px) | 4,5 mm | — |

**Mínimos legibles en térmica de 203 dpi (8 puntos/mm):**
- Rótulo en mayúsculas negrita ≥ **6 pt**. La altura de mayúscula queda en ≈ 1,5 mm, unos 12 puntos.
- Dato ≥ **7,5 pt**, por encima del 7 pt de CA-05.2.
- Monto ≥ **14 pt** (CA-05.2).
- Líneas ≥ 0,35 mm, unos 3 puntos.
- La vista de envíos actual usa rótulos de 6 px (4,5 pt). **No es legible** y desaparece con el diseño unificado.

---

## 8. Checklist de accesibilidad WCAG 2.1 AA (modal; la etiqueta impresa es contenido físico)

- [x] **Contraste:**
  - Texto del header blanco sobre `bg-dark` #212529: 15,4:1.
  - Ayuda `#495057` sobre `#f8f9fa`: ≈ 7,6:1. **No** usar `text-muted`/`#6c757d` sobre `bg-light`, porque da ≈ 4,46:1 y no llega al mínimo.
  - Botones `btn-dark` y `btn-outline-dark`: ≥ 4,5:1.
  - Etiqueta: negro sobre blanco, 21:1.
- [x] **Áreas táctiles ≥ 44 x 44 px:**
  - Cada opción del selector mide ≥ 44 px de alto (dos líneas).
  - Los botones Cerrar e Imprimir pasan de `btn-sm` (≈ 31 px) a tamaño normal con `min-height: 44px`.
  - El botón X del header lleva un área de clic de 44 x 44 px.
- [x] **Foco visible:** anillo `:focus-visible` de Bootstrap en las opciones (`btn-check` + `label`), Cerrar, Imprimir y X. Al abrir, el foco va a la opción de tamaño activa.
- [x] **Teclado:**
  - Tab recorre: X → selector (una sola parada; las flechas ←/→ cambian de tamaño) → Cerrar → Imprimir.
  - Espacio o Enter activa el botón con foco.
  - **Escape cierra el modal.** Se recomienda quitar `data-bs-keyboard="false"`: el modal no tiene datos que perder.
  - Al cerrar, el foco vuelve al botón que lo abrió.
- [x] **Semántica:**
  - `role="radiogroup"` con `aria-label` en el selector.
  - La vista previa lleva `aria-label="Vista previa de la etiqueta 4x4"`, que se actualiza al cambiar.
  - El cambio de tamaño se anuncia en una región `aria-live="polite"` ("Vista previa 3x4 actualizada").
  - Los logos llevan `alt` ("Logo de la empresa", "Logo SLS").
- [x] **Movimiento:** sin animaciones en el redibujado. Bajo `prefers-reduced-motion` se respeta la transición del modal de Bootstrap.

---

## 9. Responsive

- El **impreso no es responsive**: cada tamaño tiene una plantilla fija en unidades físicas. No se usan media queries de impresión para adaptarlo (opción (a) descartada por el dueño).
- **Modal:**
  - Escritorio (≥ 992 px): ancho fijo de unos 480 px, vista al 100 % en 3x4 y 4x4. La 4x6 se escala si el alto no alcanza (≈ 79 % en 1366x768).
  - Tablet (640–991 px): igual que escritorio.
  - Móvil (< 640 px): `modal-fullscreen-sm-down`. El selector ocupa el ancho completo (3 columnas iguales) y la vista se escala al ancho disponible (≈ 85 % en 360 px para 4x4).
  - En ningún caso se recorta la etiqueta ni hay scroll horizontal. Solo cambia la escala visual del escenario, nunca la maquetación.

---

## 10. Decisiones visuales para README

1. **Selector de tamaño (3x4, 4x4, 4x6 verticales).** El modal "Imprimir etiqueta" incluye un selector de tamaño que recuerda el último usado en cada equipo. Cada tamaño tiene su propia plantilla en medidas físicas.
2. **Un solo bloque de pago.** La etiqueta muestra COBRAR con el saldo pendiente (`TOTAL − PAGO`) o PAGADA, nunca los dos. Esto elimina el desborde de la 4x4.
3. **QR junto al pago.** El QR pasa a la banda inferior junto al pago y al No. Factura, lo que libera espacio para Zona, Contenido y Notas sin salir del marco.
4. **Campos que se adaptan.** Los campos vacíos no se imprimen y los textos largos se cortan con "…" según un límite de líneas por tamaño. Fecha, teléfono, factura y monto nunca se truncan.
5. **Pensado para térmica.** Texto 100 % negro, negrita ≥ 600 y mínimos de 6 pt (rótulos), 7,5 pt (datos) y 14 pt (monto), legibles a 203 dpi.
6. **QR más grande.** El QR mide 20 / 22 / 30 mm (3x4 / 4x4 / 4x6), casi el doble que antes (≈ 12 mm), para lectura fiable.
7. **Vista previa fiel.** La vista previa se maqueta al tamaño físico y solo se escala visualmente. Lo que se imprime es el mismo nodo con la misma hoja de estilos.

---

## 11. Necesidades de datos para el architect (sin endpoints ni contratos)

| Dato | Domicilio | Nacional | Nota |
|---|---|---|---|
| Logo de la empresa cliente (`RUTA_IMAGEN`) | Sí | Sí | Opcional |
| Fecha **de la factura** (`FECHA`) | Sí | Sí | Hoy se toma la fecha de la cabecera del sistema (P-08 / HU-10) |
| Teléfono del destinatario (`CELULAR`) formateado | Sí | Sí | Hoy en nacional no se formatea (`Global.formatTelefono` solo en domicilio) |
| Zona / Sector (`ZONA`) | Sí | Sí | También al reimprimir desde la tabla (CA-03.5) |
| Destinatario (`CLIENTE`) | Sí | Sí | — |
| **Provincia / ciudad** | Sí | Sí | Hoy existe el elemento `txtProvincia_Etiqueta_Imprimir`, pero **el JS nunca lo llena**. Hay que confirmar si existe el dato; si no, la línea se oculta |
| Dirección (`DIRECCION`) | Sí | Sí | — |
| Contenido (`DESCRIPCION`) | Sí | Sí | — |
| Notas (`NOTA`) | Sí | No | No existe en nacional |
| No. Factura completo (texto visible y QR) | Sí | Sí | Después de guardar, el valor completo (`nFacturaFull`) |
| `TOTAL` y `PAGO` | Sí | No | Saldo = `TOTAL − PAGO`, y estado COD o PAGADA |
| Tipo de despacho (domicilio / nacional) | Sí | Sí | Decide qué bloques se muestran |
| Preferencia de tamaño por equipo y navegador | Sí | Sí | Una sola preferencia para los dos tipos. No reutilizar valores incompatibles de `sls_etiqueta_tamano` (de `Etiqueta_Envio.js`) sin validarlos |

---

## 12. Trazabilidad (`search.py` de ui-ux-pro-max)

Script: `~/.claude/plugins/synced/.../ui-ux-pro-max~g3/.claude/skills/ui-ux-pro-max/scripts/search.py`. Stack detectado: ASP.NET MVC 5 (`*.csproj`, `SLS_MVC.sln`) + Bootstrap 5 + jQuery.

| Consulta | Resultado | Uso |
|---|---|---|
| `"logistics shipping label monochrome print" --design-system` | Swiss/minimalista, azul/naranja, Playfair | **Descartado**: no aplica a térmica monocroma y el dueño exige el estilo actual. Se toma solo "alto contraste y jerarquía tipográfica clara" |
| `"print label legibility" --domain ux` | Compact Label Overflow (High) | Pastillas COBRAR/PAGADA en una línea; monto nunca partido |
| `"text truncation line clamp" --domain ux` | Essential Text Truncation (Critical) | Datos esenciales nunca truncados y mitigación de §5.3 |
| `"print stylesheet" --domain ux` → reintento `"print output"` | 0 resultados | **Fallback sin coincidencia**: las reglas de impresión y térmica salen de las especificaciones físicas de 203 dpi, no de la base |
| `"segmented control selection" --domain ux` | Cancellable State Transitions (High) | Al cambiar de tamaño rápido, se fija el estado final sin depender de transiciones |
| `"radio group keyboard" --domain ux` | Keyboard Navigation (High) | Orden de Tab = orden visual; selector como una sola parada con flechas |
| `"remember user preference" --domain ux` | Sin coincidencia relevante (breadcrumbs / reduced motion) | Reduced motion en §8; la preferencia de tamaño sale de la decisión del dueño |
| `"condensed sans legibility small" --domain typography` | Barlow Condensed / DM Sans | **Descartado**: se mantienen las fuentes de sistema (Arial/Helvetica) por fidelidad al estilo y para no depender de cargar webfonts antes de imprimir |
| `"modal radio group" --stack html-tailwind` | Group/peer states | No aplica (Bootstrap). El equivalente es `btn-check` + `label` |

---

## Preguntas abiertas

- **P-04 (abierta en parte):** ¿se añade en la 4x6 la línea secundaria "Total X · Abonado Y" en pagos parciales? La base imprime solo el saldo.
- **P-05:** ¿apruebas la tabla de líneas de §5.3? Difiere de la spec en que la 3x4 sube Contenido a 2 líneas (sobra alto) y la 4x6 da 3 líneas a Contenido y Notas. ¿Las Notas cortadas deben avisar en el modal ("Las notas no caben completas en 3x4")?
- **P-06:** ¿Zona / Sector es el dato más grande (diseño actual: 11 / 12 / 16 pt) o basta con que se vea?
- **P-09:** en 3x4 la prioridad es el logo del cliente y el SLS se reduce a 18 x 10 mm. ¿Se acepta? ¿Se permite ocultar el SLS como último recurso?
- **P-11:** ¿se mantiene "¡GRACIAS POR TU COMPRA!"? En el diseño solo cabe con holgura en 4x6.
- **P-12 (nueva):** si el QR no se puede generar, ¿se permite imprimir con aviso (propuesta) o se bloquea la impresión?
- **P-13 (nueva):** ¿se crea un `design-system/SLS/MASTER.md` (en el vault) para todo SLS, o la etiqueta se rige solo por los tokens de §7?
- **Provincia/ciudad:** ¿existe ese dato en la factura? Hoy la línea grande de la dirección nunca se llena.

---

Diseño UX listo para el arquitecto.
