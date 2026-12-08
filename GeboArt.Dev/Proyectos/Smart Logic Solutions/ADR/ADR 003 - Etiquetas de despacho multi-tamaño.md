---
tags: [SLS, adr]
tipo: adr
proyecto: Smart Logic Solutions (SLS)
estado: aprobado
fecha: 2026-12-04
---

# ADR 003 - Etiquetas de despacho multi-tamaño (3x4, 4x4, 4x6 verticales)

Proyecto: [[SLS]] · Índice: [[SLS|SLS: memoria del proyecto]] · Spec: [[Spec - Etiquetas de despacho multi-tamaño|Spec - Etiquetas de despacho multi-tamaño]] · UX: [[UX - Etiquetas de despacho multi-tamaño|UX - Etiquetas de despacho multi-tamaño]]

**Estado:** Aprobado por el dueño el 2026-12-04 · **Rama:** `development` · **Stack:** ASP.NET MVC 5 (.NET 4.7.2), Razor, Bootstrap 5, jQuery, Font Awesome 6.5.1 (modo SVG/JS), `qrcode.min.js` (davidshimjs), SQL Server + Dapper.

> **Diagnóstico en una línea:** la etiqueta sale cortada por un defecto estructural de marcado (dos bloques de pago siempre visibles dentro de un contenedor fijo con `overflow:hidden`) agravado por una impresión que no reproduce la vista previa (`Global.imprimirEtiqueta` copia solo `innerHTML`, añade 4 mm de padding y no trae el CSS de Font Awesome). La solución es **una vista parcial única + una hoja de estilos de etiqueta en unidades físicas + un modelo de datos puro + impresión por iframe oculto con el mismo nodo y la misma CSS**. **No requiere cambios de base de datos ni de backend C#.**

---

## 0. Grounding de memoria (Paso 0)

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` → **HV-FE-001** (Baseline nativo frente a dependencias JS): aplica. La solución usa primitivas nativas Baseline (`@page size`, `line-clamp`/`-webkit-line-clamp`, `print-color-adjust`, iframe + `window.print`, `HTMLImageElement.decode()`, `matchMedia`/`afterprint`) y **no añade librerías**. Ningún patrón propuesto coincide con una hipótesis invalidada.
- [Seguro] No existen notas en `Proyectos/SLS/Decisiones/` ni `Proyectos/SLS/Aprendizaje/` que afecten a impresión o etiquetas.
- [Seguro] ADR previos: `001-integracion-whatsapp-backend`, `002-externalizar-secretos-sql-smtp` → siguiente número libre: **003**.

---

## 1. Contexto (historias cubiertas)

| Historia | Prioridad | Cobertura en este ADR |
|---|---|---|
| HU-01 Elegir tamaño (selector, recuerda el último) | Must | §2.4, §2.6 |
| HU-02 4x4 sin corte, mismo estilo | Must | §2.2, §2.3 |
| HU-03 No. Factura, Zona, Contenido, Notas | Must | §5 (contrato), §2.3 |
| HU-04 Un único bloque de pago (saldo `TOTAL − PAGO` o PAGADA) | Must | §5.3 |
| HU-05 Plantilla 3x4 | Must | §2.3 |
| HU-06 Plantilla 4x6 vertical | **Must** (el dueño pidió explícitamente los 3 tamaños; nota del orquestador) | §2.3 |
| HU-07 QR legible (≥ 20 mm en 3x4) | Must | §2.7 |
| HU-08 Una sola página | Must | §2.5 |
| HU-09 Vista previa fiel | Should | §2.5, §2.6 |
| HU-10 Fecha de la factura | Could (se implementa: coste nulo) | §5.2 |
| HU-11 Detección automática de papel | Won't | — |

### 1.1 Constataciones técnicas que condicionan el diseño

| # | Hallazgo | Evidencia | Certeza |
|---|---|---|---|
| C-01 | `Global.imprimirEtiqueta` (`Js/Global.js` 476-538) abre `window.open`, escribe `contenido.innerHTML` (pierde el contenedor con marco, `display:flex` y `height`), fija `@page 4in 4in`, añade `padding:4mm` al `body` e inyecta `p, span, div { font-size:12px }`, que **sobrescribe** los tamaños de letra de la etiqueta | Lectura de código | [Seguro] |
| C-02 | Font Awesome se carga como **SVG + JS** (`Scripts/fontawesome/all.js` dentro de `main-bundle.min.js`). Los `<i>` ya están convertidos en `<svg class="svg-inline--fa">` en el DOM, pero su CSS de dimensionado se inyecta en el `<head>` de la página principal y **no viaja** a la ventana de impresión | `bundleconfig.json`; cabecera `Font Awesome Free 6.5.1` | [Seguro] carga · [Probable] que la ausencia de ese CSS sea la causa de los iconos vacíos/deformes impresos |
| C-03 | QR generado a 45 px (≈ 12 mm) con `CorrectLevel.H` | `Home_Empresas.js` 635-639 y 1112-1116 | [Seguro] |
| C-04 | `txtProvincia_Etiqueta_Imprimir` nunca se llena. `Factura_Delivery` **no tiene** campo provincia. `Factura_Envios` sí tiene `PROVINCIA`, pero `sp_Factura_Envios_Guardar` **no lo persiste** (no está en el INSERT) y el formulario no lo envía; en envíos la columna `DIRECCION` se rotula "Provincia - Terminal" en la tabla | `CapaEntidad/*.cs`; `mssql_database/migrations/001_cambios_core.up.sql` 290-379; `Home_Empresas.js` 770 | [Seguro] entidad/SP · [Probable] que `PROVINCIA` venga vacío en registros creados desde esta pantalla |
| C-05 | **Reimpresión:** `sp_Factura_Delivery_Consultar` devuelve `NFACTURA, FECHA, CLIENTE, CELULAR, DIRECCION, ZONA, DESCRIPCION, NOTA, TOTAL, PAGO, RUTA_IMAGEN`. `sp_Factura_Envios_Consultar` devuelve `NFACTURA, FECHA, CLIENTE, CELULAR, DIRECCION, ZONA, DESCRIPCION, PROVINCIA, TOTAL, RUTA_IMAGEN` (sin `NOTA`, correcto por P-07). Las entidades C# exponen esas propiedades y la fila de DataTables las entrega completas al botón Imprimir | `001_cambios_core.up.sql` 411-523; `Home_Empresas.js` 201 y 831 | [Seguro] en el script de migración versionado · [Probable] que producción tenga la 001 aplicada (las columnas `ZONA/DESCRIPCION` ya se guardan y se editan hoy) |
| C-06 | `NFACTURA` es `NCHAR(20)` en BD → la fila trae espacios de relleno; `FECHA` llega como texto `dd/mm/yyyy` en ambos caminos (datepicker `dd/mm/yy` y columna `VARCHAR`) | SP y `Home_Empresas.js` 262, 881 | [Seguro] |
| C-07 | La fecha impresa hoy sale de `$("#txtFecha").text()` (fecha del sistema) | `Home_Empresas.js` 631, 1108 | [Seguro] |
| C-08 | `Global.imprimirEtiqueta` solo tiene 2 llamadores: los dos parciales que este ADR sustituye | Grep en `CapaPresentacionAdmin` (excluido `Publish-Test`) | [Seguro] |
| C-09 | `#contenedor-Etiqueta-Imprimir` existe en `Home_Empresas.cshtml` (364) y **ningún JS lo usa** | Grep | [Seguro] |
| C-10 | El csproj es de estilo antiguo: cada archivo publicable necesita su `<Content Include>` explícito | `CapaPresentacionAdmin.csproj` 468, 579, 588, 802-803 | [Seguro] |
| C-11 | `qrcode.min.js` expone el modelo interno `_oQRCode` tras `makeCode` | `Scripts/qrcode.min.js` | [Seguro] existencia · [Probable] métodos `getModuleCount()`/`isDark(r,c)` (nombres de prototipo no minificados en esta librería) |

**Conclusión de backend:** [Seguro] los datos que la etiqueta necesita ya llegan por los dos caminos (Procesar y Reimpresión). **No se modifica ningún SP, entidad, controlador ni migración.** `backend-dev` solo interviene en CI (paso de pruebas JS) y, opcionalmente, en tests estructurales C#.

---

## 2. Decisión

### 2.1 Vista general

```mermaid
flowchart LR
    A[Procesar<br/>Guardar_Modificar_Factura*] -->|objeto + nFacturaFull + rutaImagen| F
    B[Botón Imprimir fila<br/>DataTables row.data] --> F
    F[Factura_Delivery_Etiqueta_Imprimir / Factura_Envios_Etiqueta_Imprimir<br/>firmas intactas] -->|tipo, fuente| M[EtiquetaDespachoModelo.construir<br/>funciones puras]
    M -->|modelo normalizado| R[EtiquetaDespacho.Abrir<br/>render + selector + escala]
    P[(localStorage<br/>sls_etiqueta_despacho_tamano)] <--> R
    R --> V[_Etiqueta_Despacho.cshtml<br/>modal + plantilla única]
    V --> C[CSS/Etiqueta_Despacho.css<br/>unidades físicas, clases por tamaño]
    R -->|Imprimir| I[iframe oculto<br/>mismo nodo .etq-hoja + misma CSS + CSS de FA + @page dinámico]
    I --> W[window.print 1 página]
```

### 2.2 Estructura de componentes: **una sola vista parcial compartida**

- **Se crea** `CapaPresentacionAdmin/Views/Home_Empresas/_Etiqueta_Despacho.cshtml`: modal "Imprimir etiqueta", barra con selector de tamaño, escenario de vista previa y **una única plantilla de etiqueta** con todos los bloques (logos, fecha/teléfono, zona, destinatario, dirección, contenido, notas, banda QR + No. Factura + bloque de pago, pie "¡GRACIAS POR TU COMPRA!").
- La plantilla **no lleva estilos en línea ni IDs internos**: cada nodo de dato se marca con `data-etq="<campo>"` (p. ej. `data-etq="zona"`), y la visibilidad de bloques se controla con el atributo `hidden` y con clases de modificador en la raíz. Esto evita colisiones de IDs (hoy `LOGO_SLS_ETIQUETA` está duplicado en ambos parciales) y permite clonar el nodo al iframe sin IDs repetidos.
- Variantes por **modificador de clase** en la raíz `.etq-hoja`:
  - Tamaño: `etq--3x4` | `etq--4x4` | `etq--4x6`.
  - Tipo: `etq--domicilio` | `etq--nacional` (nacional oculta Notas y bloque de pago, muestra No. Factura en grande y el pie de agradecimiento).
  - Pago: `etq--cod` | `etq--pagada` (solo domicilio). **Solo existe un bloque de pago en el DOM** con dos variantes de contenido; nunca dos cajas.
- **Se eliminan** `_Etiqueta_Factura_Delivery.cshtml` y `_Etiqueta_Factura_Envios.cshtml` (y sus `<Content Include>`). Las copias de `Publish-Test/` no se tocan (las regenera el despliegue).
- Justificación: [Seguro] los dos parciales actuales divergen en estilo (rótulos a 6 px en envíos, ilegibles) y en estructura; la spec exige el mismo estilo y el mismo contenido en ambos tipos salvo Notas/pago. Una plantilla única con modificadores elimina la duplicación (6 combinaciones tamaño × tipo con un solo marcado).

### 2.3 Hoja de estilos de la etiqueta: `CSS/Etiqueta_Despacho.css`

- **Se crea** `CapaPresentacionAdmin/CSS/Etiqueta_Despacho.css`, enlazada desde `Home_Empresas.cshtml` (vista previa) y desde el iframe de impresión (impresión). **Misma CSS en ambos lados** = fidelidad (HU-09).
- Todo el selector queda **acotado bajo `.etq-hoja`** (no contamina la página) y la hoja **se auto-resetea** (box-sizing, márgenes, `hr`, `line-height`, familia y peso tipográfico): no depende del reboot de Bootstrap, que existe en la vista previa pero no en el iframe.
- **Unidades físicas exclusivamente:** `mm` para cajas y `pt` para tipografía. Nada en `px` dentro de la etiqueta.
- **Tokens por tamaño como custom properties** en cada modificador (`--etq-ancho`, `--etq-alto`, `--etq-margen`, `--etq-padding`, `--fs-zona`, `--fs-monto`, `--qr-lado`, `--logo-cli-w/h`, `--logo-sls-w/h`, `--lin-direccion`, `--lin-contenido`, `--lin-notas`, `--lin-zona`, `--lin-destinatario`, `--ico`). Los valores son los de UX §4.3-4.5, §5.4, §5.5 y §7, con los límites de líneas de §2.3.2.
- **Garantía estructural de "nada se corta" (CA-02.4 / CA-04.5):**
  - `.etq-marco` = `display:flex; flex-direction:column; height:100%`.
  - Cabecera, fila fecha/teléfono y **banda inferior (QR + factura + pago)**: `flex: none` (altura propia, anclada al fondo).
  - Zona de datos (zona, destinatario, dirección, contenido, notas): `flex: 1 1 auto; min-height: 0; overflow: hidden`. [Seguro] por semántica de flexbox, el excedente de los datos **solo puede recortarse dentro de su propia caja**; nunca empuja la banda de pago fuera del marco.
  - Truncado por líneas con `line-clamp` (`display:-webkit-box; -webkit-box-orient:vertical; -webkit-line-clamp: var(--lin-…)`), Baseline en Chrome/Edge, con "…" nativo (P-05).
- Color: **todo `#000` sobre `#fff`**; pastilla negra con `print-color-adjust: exact` (y prefijo `-webkit-`). Se eliminan `#555`/`#333`.
- Iconos FA: tamaño fijado por la propia hoja (`.etq-hoja svg.svg-inline--fa { width: var(--ico); height: var(--ico) }`), de modo que **no dependen** del CSS inyectado por FA (defensa en profundidad frente a C-02).
- Sin webfonts: `"Helvetica Neue", Helvetica, Arial, sans-serif`, pesos 600-900.

#### 2.3.1 Distribución por tamaño (resumen; detalle en UX §4)

| | 3x4 | 4x4 | 4x6 |
|---|---|---|---|
| Página (ancho x alto) | 76,2 x 101,6 mm | 101,6 x 101,6 mm | 101,6 x 152,4 mm |
| Margen de seguridad página → marco | 1,5 mm | 2 mm | 2 mm |
| QR (lado total incl. zona de silencio) | 20 mm | 22 mm | 30 mm |
| Monto COD | 14 pt | 16 pt | 20 pt |
| Zona / Sector (el mayor de los datos, P-06) | 11 pt | 12 pt | 16 pt |
| Bloque de pago | sin icono, rótulo "CONTRA ENTREGA" | icono + "COBRO CONTRA ENTREGA" | icono + "COBRO CONTRA ENTREGA" |
| Pie "¡GRACIAS POR TU COMPRA!" | solo nacional | solo nacional | solo nacional |

- **Decisión sobre el pie (P-11):** se conserva **solo en nacional y en los 3 tamaños** (comportamiento actual). [Probable] cabe en los 3 porque nacional no tiene fila de Notas ni bloque de pago (libera ≥ 6,5 mm frente al presupuesto de domicilio, y el pie ocupa 4 mm). Domicilio no lo lleva. Esto sustituye la propuesta de UX "solo en 4x6".
- La escalera de reducción de la 3x4 (UX §4.5 pasos 1-4) **viene aplicada en la plantilla** vía tokens. Los pasos 5-6 son red de seguridad (§2.6.4).

#### 2.3.2 Límites de líneas (fuente de verdad)

Se aplica la **tabla aprobada en la spec (P-05)**; la propuesta divergente de UX §5.3 (Contenido 2/2/3) queda **no adoptada** hasta que el dueño la apruebe. Destinatario y provincia no están en la spec: se toman de UX.

| Campo | 3x4 | 4x4 | 4x6 | Si no cabe |
|---|---|---|---|---|
| Zona / Sector | 1 | 1 | 2 | "…" |
| Destinatario | 1 | 1 | 2 | "…" |
| Dirección | 2 | 2 | 3 | "…" |
| Contenido (`DESCRIPCION`) | 1 | 2 | 2 | "…" |
| Notas (solo domicilio) | 2 | 2 | 3 | "…" |
| Fecha, Teléfono, No. Factura, Monto | 1, **nunca se trunca** | ídem | ídem | reducción de letra hasta el mínimo (§2.6.3) |

- **Línea de provincia/ciudad:** **se elimina de la plantilla** en esta iteración. Motivo: [Seguro] domicilio no tiene el dato; [Probable] en nacional `PROVINCIA` llega vacío en registros de esta pantalla y la provincia ya está dentro de `DIRECCION` ("Provincia - Terminal"). Mostrarla solo cuando la fila la trae rompería CA-03.5 (Procesar ≠ Reimpresión). Sin cambios de BD.

### 2.4 Selector de tamaño y persistencia

- Grupo de radios Bootstrap (`btn-check` + `label`) con `role="radiogroup"`, orden 3x4 · 4x4 · 4x6, según UX §4.1 y §8.
- **Persistencia:** `localStorage`, clave **`sls_etiqueta_despacho_tamano`** (distinta de `sls_etiqueta_tamano` de `Etiqueta_Envio.js`, que **no se lee ni se escribe**). Lista blanca `["3x4","4x4","4x6"]`; cualquier otro valor o ausencia → `"4x4"` (CA-01.1). Acceso envuelto en `try/catch` (modo privado o almacenamiento bloqueado → 4x4 sin error).
- Se guarda **al cambiar de tamaño y al pulsar Imprimir**. Una sola preferencia para domicilio y nacional.
- Cambio de tamaño: solo cambia el modificador de clase de `.etq-hoja`, regenera el QR al nuevo lado, reajusta fuentes, recalcula escala y anuncia en `aria-live`. Sin recarga de parcial ni de datos (CA-01.3, objetivo < 1 s; [Probable] < 100 ms).

### 2.5 Estrategia de impresión: **iframe oculto con el mismo nodo, la misma CSS y `@page` dinámico**

1. Al pulsar Imprimir: se clona **`.etq-hoja` completa** (`outerHTML`, incluye marco, flex y las fuentes ajustadas en línea por §2.6.3). No se clona el escalador de la vista previa (la escala visual nunca llega al papel).
2. Se crea un `<iframe>` oculto (`position:fixed; width:0; height:0; border:0`) en el mismo origen y se escribe un documento mínimo:
   - `<base href="{origin}/">` para que logos y CSS resuelvan igual que en la página.
   - `<link rel="stylesheet">` a `CSS/Etiqueta_Despacho.css` con la misma versión de caché (`?v=`).
   - `<style>` con el CSS de Font Awesome obtenido de la API pública del runtime cargado (`window.FontAwesome.dom.css()`); si no existiera, la etiqueta sigue correcta por la regla de tamaño de iconos de §2.3.
   - `<style>` generado desde la **tabla constante de tamaños** (no desde datos de usuario): `@page { size: <ancho>mm <alto>mm; margin: 0 }`, `html, body { margin:0; padding:0; width:<ancho>mm; height:<alto>mm; overflow:hidden }`.
   - La hoja impresa mide **alto − 0,3 mm** y lleva `break-inside: avoid`, para evitar la página en blanco extra por redondeo del motor de impresión (dentro de la tolerancia ±1 mm de CA-02.3).
3. Se espera a: `load` de la hoja de estilos del iframe, `decode()` de todas las `<img>` del iframe (logo cliente, logo SLS; un logo que falla no bloquea), con **tiempo máximo de 3 s**. Luego `iframe.contentWindow.focus(); iframe.contentWindow.print()`.
4. Limpieza: se elimina el iframe en `afterprint` del iframe, con *fallback* por temporizador. El modal se cierra como hoy (UX §3.1 paso 7) y el foco vuelve al disparador.
5. `Global.imprimirEtiqueta` **se elimina** de `Js/Global.js` (C-08: sin llamadores tras el cambio). El resto de funciones de impresión de `Global.js` (`imprimirTicket`, `imprimirA4_*`) no se tocan.

- [Seguro] Al imprimir desde un iframe con su propio `@page`, la página principal no se ve afectada y el diálogo muestra 1 página del tamaño elegido (HU-08), siempre que la impresora esté al mismo tamaño y escala 100 % (texto de ayuda permanente, UX §3.2).
- [Seguro] Sin `window.open`: no hay bloqueador de ventanas emergentes ni ventana parpadeante.

### 2.6 Render, escala y ajuste (módulo `Js/Etiquetas/Etiqueta_Despacho.js`)

#### 2.6.1 API pública (`window.EtiquetaDespacho`)

| Función | Responsabilidad |
|---|---|
| `Abrir(tipo, fuente, extras)` | Carga el parcial en `#contenedor-Etiqueta-Imprimir` (una sola vez, vía `Global.cargarFormularioDinamico`), construye el modelo con `EtiquetaDespachoModelo.construir`, pinta, aplica el tamaño recordado y muestra el modal |
| `CambiarTamano(tamano)` | Normaliza, persiste, re-pinta (QR, ajuste de fuentes, escala, desborde) |
| `Imprimir()` | Flujo §2.5 |

- Todo dato de usuario se escribe con `textContent` (jQuery `.text()`), **nunca** con `innerHTML`.
- El botón Imprimir queda en "Preparando…" (deshabilitado, `aria-disabled`) hasta que el logo cliente resuelva (`decode()` o error) con tiempo máximo de 3 s; el QR es síncrono.

#### 2.6.2 Escala de la vista previa (CA-09.2)

- La hoja se maqueta siempre a tamaño físico. Un envoltorio `.etq-escalador` aplica `transform: scale(f)` con `f = min(1, altoDisponible / altoHojaPx, anchoDisponible / anchoHojaPx)` (función pura, §6.1) y fija su caja contenedora a `hoja × f` para no dejar hueco. [Seguro] `transform` no altera las medidas de layout (`scrollWidth/clientWidth`), así que el ajuste de fuentes y la detección de desborde son idénticos a cualquier escala. Recalcula en `resize`. Indicador "Vista al NN %".

#### 2.6.3 Campos que nunca se truncan (Fecha, Teléfono, No. Factura, Monto)

- Marcados con `data-etq-min-pt`. Tras pintar: mientras `scrollWidth > clientWidth` y la letra sea > mínimo, se reduce 0,5 pt. La letra resultante queda **en línea** sobre el nodo, así viaja al iframe. Mínimos: monto 14 pt (CA-05.2), resto 7,5 pt. La decisión "¿reducir otro paso?" es una función pura (§6.1).

#### 2.6.4 Red de seguridad de desborde (UX §3.2)

- Tras el ajuste: si la zona de datos desborda (`scrollHeight > clientHeight + 1`), se aplica la escalera UX §4.5 paso 5 (Notas → 1 línea, Contenido → 1 línea, Dirección → 1 línea, por ese orden) añadiendo clases de reducción; si aún desborda, `alert-warning` "El contenido no cabe en 3x4. Prueba 4x4 o 4x6." con el tamaño mayor resaltado. Imprimir sigue habilitado. Zona, Fecha, Teléfono, No. Factura, QR y Monto **nunca** se ocultan. Por diseño (§2.3) la banda de pago no puede salirse en ningún caso.

### 2.7 QR al tamaño final, vectorial

- Se genera con la librería ya cargada (`new QRCode(nodoFueraDePantalla, { text: nFactura, correctLevel: QRCode.CorrectLevel.M })`) y se lee la matriz de `_oQRCode` (`getModuleCount()`, `isDark(r,c)`) para construir un **`<svg>` inline** con `viewBox` en módulos, `shape-rendering: crispEdges` y **zona de silencio de 2 módulos** dentro del marco blanco. El SVG se dimensiona por CSS a `--qr-lado` (20/22/30 mm): es nítido a cualquier dpi y no se estira ningún bitmap.
- **Corrección H → M** (aceptado de UX §5.4): un No. Factura de hasta 14 bytes cabe en versión 1 (21 módulos) → 25 módulos con la zona de silencio → **0,80 mm/módulo en 3x4** (≥ 0,75 mm). [Probable] para `NFACTURA` de 15-26 bytes (versión 2) el módulo baja a 0,69 mm en 3x4 (ver R-03).
- **Fallback:** si `_oQRCode` no está disponible (cambio de librería), se usa la imagen que genera la propia librería a ≥ 12 px/mm del lado final con `image-rendering: pixelated`.
- Sin `NFACTURA` o con error: marco con "QR NO DISPONIBLE" + `alert-warning`; Imprimir habilitado (propuesta UX P-12, pendiente de confirmación del dueño; ver §9).

---

## 3. Decisión de Stack Visual y UI

| Ítem | Decisión | Justificación |
|---|---|---|
| Librería de componentes UI | **Bootstrap 5 existente** (modal, `btn-check`, `btn-group`, `alert-warning`) | [Seguro] ya cargada en `site-styles.min.css` / `main-bundle.min.js`; el dueño exige el estilo actual. FlyonUI/DaisyUI/Shadcn/Mantine no aplican a un monolito Razor + jQuery ni a un impreso térmico |
| Iconografía | **Font Awesome 6.5.1 existente** (`fa-solid`) | [Seguro] es la iconografía actual de la etiqueta (CA-02.2) |
| Visualización de datos | **No aplica** | Sin métricas ni KPIs |
| QR | **`qrcode.min.js` existente**, render SVG propio | Sin dependencia nueva |
| Layout shell | **No aplica** (modal sobre `Home_Empresas`; sin Sidebar/Topbar/Bento) | La pantalla es un documento impreso de tamaño fijo |
| Primitivas Baseline (HV-FE-001) | `@page size`, `line-clamp`, `print-color-adjust`, iframe + `print()`, `HTMLImageElement.decode()`, evento `afterprint`, custom properties CSS | Sustituyen cualquier librería de impresión/PDF |
| **Autorización explícita de dependencias** | **No se autoriza ninguna dependencia nueva** (ni npm, ni NuGet, ni CDN). `frontend-dev` usa exclusivamente Bootstrap 5, jQuery, Font Awesome 6.5.1 y `qrcode.min.js` ya presentes. Las pruebas usan el runner nativo de Node (`node:test`), sin paquetes | — |

---

## 4. Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| A1. Reutilizar `Js/Etiquetas/Etiqueta_Envio.js` | Prohibido por el dueño (P-03): estilo distinto. |
| A2. Mantener dos parciales (delivery y envíos) y añadir 3 tamaños a cada uno | 6 plantillas que mantener; ya divergen hoy (rótulos de 6 px en envíos). Contradice CA-02.5 (mismo estilo en todo). |
| A3. Tres parciales, uno por tamaño | Duplica el marcado 3 veces. Las diferencias entre tamaños son de medidas y tokens, no de estructura: se resuelven con CSS. |
| A4. `window.print()` sobre la página principal con `@media print` que oculte todo menos la etiqueta | `@page` es global al documento: no se puede cambiar por tamaño sin reescribir hojas en caliente, y el modal/backdrop de Bootstrap interfieren con el layout impreso. [Probable] más frágil que un documento aislado. |
| A5. Corregir `Global.imprimirEtiqueta` (ventana nueva) | Requiere reconstruir en la ventana todo el CSS y FA igual que el iframe, pero añade bloqueador de pop-ups y parpadeo de ventana. Sin ventaja. |
| A6. Generar PDF en cliente (html2canvas + jsPDF, ya usados en `Global.exportarPDF`) | Rasteriza el texto (peor nitidez en térmica), añade latencia y un paso extra para el operador. Contrario a HV-FE-001. |
| A7. Render en servidor (PDF/ZPL) | Fuera de alcance (spec §6: sin impresión directa ni ZPL). Coste y complejidad desproporcionados. |
| A8. Ajuste automático de tamaño por `@media print` (opción (a) de la spec) | El navegador no expone el papel del diálogo [Seguro]; descartado por el dueño (P-01). |
| A9. Añadir `PROVINCIA` al guardado de envíos para la línea grande de la dirección | Cambio de BD/SP no pedido por la spec; la provincia ya va dentro de `DIRECCION` en nacional [Probable]. |

---

## 5. Contratos

> Esta feature **no expone ni modifica endpoints HTTP** ni esquema de datos. Los contratos son: (a) la entrada ya existente de las funciones JS, (b) el modelo normalizado de la etiqueta y (c) la persistencia local. Los endpoints que alimentan los datos (`Factura_Delivery_Guardar_Modificar`, `Factura_Envios_Guardar_Modificar`, `Factura_Delivery_Consultar`, `Factura_Envios_Consultar`) **no cambian**.

### 5.1 Entrada (`fuente`) por camino

| Campo de entrada | Domicilio · Procesar | Domicilio · Reimpresión (fila `sp_Factura_Delivery_Consultar`) | Nacional · Procesar | Nacional · Reimpresión (fila `sp_Factura_Envios_Consultar`) |
|---|---|---|---|---|
| `NFACTURA` | `data.nFacturaFull` ‖ `objeto.NFACTURA` | `NFACTURA` (NCHAR, con relleno) | `data.nFacturaFull` ‖ `objeto.NFACTURA` | `NFACTURA` |
| `FECHA` | `objeto.FECHA` (`#txtFechaFactura_F_D_R_M`, `dd/mm/yyyy`) | `FECHA` | `objeto.FECHA` (`#txtFechaFactura_F_E_R_M`) | `FECHA` |
| `CELULAR` | `objeto.CELULAR` | `CELULAR` | `objeto.CELULAR` | `CELULAR` |
| `CLIENTE` | `objeto.CLIENTE` | `CLIENTE` | `objeto.CLIENTE` | `CLIENTE` |
| `DIRECCION` | `objeto.DIRECCION` | `DIRECCION` | `objeto.DIRECCION` | `DIRECCION` |
| `ZONA` | `objeto.ZONA` | `ZONA` | `objeto.ZONA` | `ZONA` |
| `DESCRIPCION` | `objeto.DESCRIPCION` | `DESCRIPCION` | `objeto.DESCRIPCION` | `DESCRIPCION` |
| `NOTA` | `objeto.NOTA` | `NOTA` | — (se ignora) | — (no existe) |
| `TOTAL` | `objeto.TOTAL` (número) | `TOTAL` (decimal) | — (se ignora) | — (se ignora) |
| `PAGO` | `objeto.PAGO` (`pagoFinal`) | `PAGO` (decimal) | — | — |
| `RUTA_IMAGEN` | `data.rutaImagen` ‖ fallback actual (primera fila de la tabla) | `RUTA_IMAGEN` | ídem domicilio | `RUTA_IMAGEN` |

[Seguro] Las firmas `Factura_Delivery_Etiqueta_Imprimir(json)` y `Factura_Envios_Etiqueta_Imprimir(json)` se conservan; pasan a ser envoltorios de una línea sobre `EtiquetaDespacho.Abrir("DOMICILIO" | "NACIONAL", json)`. Los cuatro llamadores (`Home_Empresas.js` 201, 541, 831, 1045) no cambian. `Factura_*_Etiqueta_G_M_Imprimir` (que usan `Etiqueta_Envio.js`) **no se tocan** (fuera de alcance).

### 5.2 Modelo normalizado (salida de `EtiquetaDespachoModelo.construir`)

Contrato (JSON-Schema abreviado; ilustrativo, no es código de producción):

```json
{
  "$id": "EtiquetaDespachoModelo",
  "type": "object",
  "required": ["tipo","nFactura","fecha","telefono","zona","destinatario","direccion","contenido","notas","logoUrl","pago","mostrar"],
  "properties": {
    "tipo":         { "enum": ["DOMICILIO","NACIONAL"] },
    "nFactura":     { "type": "string", "description": "trim(NFACTURA); '' si falta → QR NO DISPONIBLE" },
    "fecha":        { "type": "string", "pattern": "^(\\d{2}/\\d{2}/\\d{4})?$", "description": "FECHA de la factura normalizada a dd/mm/yyyy, sin hora. Acepta dd/mm/yyyy, yyyy-mm-dd[...]. Nunca usa #txtFecha" },
    "telefono":     { "type": "string", "description": "Global.formatTelefono(trim(CELULAR)) en ambos tipos" },
    "zona":         { "type": "string", "description": "trim(ZONA); '' oculta la fila" },
    "destinatario": { "type": "string", "description": "trim(CLIENTE) en mayúsculas" },
    "direccion":    { "type": "string", "description": "trim(DIRECCION)" },
    "contenido":    { "type": "string", "description": "trim(DESCRIPCION); '' oculta la fila (registros antiguos)" },
    "notas":        { "type": "string", "description": "DOMICILIO: trim(NOTA); NACIONAL: siempre ''" },
    "logoUrl":      { "type": "string", "description": "RUTA_IMAGEN sin '~', absoluta respecto de location.origin; '' oculta el logo conservando su espacio" },
    "pago": {
      "oneOf": [
        { "type": "null", "description": "NACIONAL" },
        { "type": "object", "required": ["estado","saldoCentavos","montoTexto"],
          "properties": {
            "estado":        { "enum": ["COD","PAGADA"] },
            "saldoCentavos": { "type": "integer", "minimum": 0, "description": "max(0, cent(TOTAL) − cent(PAGO))" },
            "montoTexto":    { "type": "string", "description": "'RD$ #,##0.00' del saldo; '' si PAGADA" }
          } }
      ]
    },
    "mostrar": {
      "type": "object",
      "description": "Banderas derivadas: telefono, zona, contenido, notas, logoCliente, pago, pieGracias (= tipo NACIONAL)"
    }
  }
}
```

### 5.3 Reglas de pago (CA-04.1 a CA-04.4)

- Importes convertidos a **centavos enteros** (acepta número o texto con comas; inválido o vacío → 0). Se evita el error de coma flotante.
- `PAGO >= TOTAL` → `PAGADA` (mantiene la regla actual, incluido `TOTAL = 0`).
- `PAGO < TOTAL` → `COD` con `saldo = TOTAL − PAGO`. Ejemplo normativo: TOTAL 1500, PAGO 500 → `RD$ 1,000.00`. No se imprime total ni abono (P-04).
- `NACIONAL` → `pago = null`: sin bloque de pago ni PAGADA.

### 5.4 Persistencia local

| Clave | Valores | Por defecto | Lectura | Escritura |
|---|---|---|---|---|
| `localStorage["sls_etiqueta_despacho_tamano"]` | `"3x4"`, `"4x4"`, `"4x6"` | `"4x4"` | Al abrir el modal | Al cambiar de tamaño y al imprimir |

### 5.5 Rutas de vistas

- `_ConfiguracionRutas.cshtml`: se sustituyen `factura_delivery.modal_E_F_D` y `factura_envios.modal_E_F_E` por **una** clave `etiqueta_despacho: { modal: '_Etiqueta_Despacho' }`. Carga por `HomeController.CargarModulo(nombreVista, carpeta="Home_Empresas")` (existente).

### 5.6 Esquema / migraciones

- **Ninguna.** [Seguro] por C-05.

---

## 6. Seguridad

- **Autenticación/autorización:** sin cambios. La reimpresión ya está condicionada por `puedeImprimir_Delivery` / `puedeImprimir_Envios` en la tabla, y el guardado por `EmpresaPermitida` en los controladores.
- **XSS:** todos los datos de usuario (cliente, dirección, zona, descripción, notas, factura) se escriben con `textContent`. El clon al iframe usa `outerHTML` del DOM ya escapado. El `<style>` del `@page` se genera **solo** desde la tabla constante de tamaños, nunca desde datos o `localStorage` (la clave pasa por lista blanca).
- **URL del logo:** se acepta solo ruta relativa del sitio o `http(s)`; cualquier otro esquema (`javascript:`, `data:`) se descarta y se oculta el logo.
- **Iframe:** mismo origen, sin `allow-*` extra, se destruye tras imprimir.
- **Secretos:** ninguno implicado.
- **Observación fuera de alcance:** [Probable] `HomeController.CargarModulo` compone `~/Views/{carpeta}/{nombreVista}.cshtml` sin lista blanca. No es explotable para leer archivos arbitrarios (solo resuelve vistas Razor existentes), pero conviene registrarlo en `Pendientes` para una revisión aparte. No se toca en esta feature.
- **Gobernanza:** sin gasto ni mutaciones destructivas de datos. El borrado de los dos parciales antiguos y de `Global.imprimirEtiqueta` es código, reversible por git.

---

## 7. Plan de implementación

### 7.1 `frontend-dev`

| # | Tarea | Archivos |
|---|---|---|
| F-01 | Crear el **modelo puro** (sin DOM ni jQuery): `normalizarTamano`, `dimensiones(tamano)` (tabla constante de §2.3.1), `aCentavos`, `calcularPago`, `formatearMonto`, `normalizarFecha`, `limpiarTexto`, `normalizarLogoUrl(ruta, origin)`, `construir(tipo, fuente, { formatearTelefono, origin })`, `calcularEscala`, `siguienteTamanoFuente`, `qrSvgPath(count, isDark, zonaSilencio)`. Patrón UMD mínimo: expone `window.EtiquetaDespachoModelo` y `module.exports` si existe | **Crear** `CapaPresentacionAdmin/Js/Etiquetas/Etiqueta_Despacho_Modelo.js` |
| F-02 | Crear la **hoja de estilos** acotada a `.etq-hoja`, en mm/pt, con tokens por tamaño, auto-reset, `line-clamp`, flex con banda anclada, pastilla con `print-color-adjust`, tamaño de iconos SVG, estilos de vista previa (escenario, escalador) separados bajo `.etq-escenario` | **Crear** `CapaPresentacionAdmin/CSS/Etiqueta_Despacho.css` |
| F-03 | Crear la **vista parcial única**: modal (`modal-fullscreen-sm-down`, ~480 px, sin `data-bs-keyboard="false"`), barra con selector (radiogroup, 44 px), texto de ayuda `#495057`, región `aria-live`, alerta, escenario/escalador, plantilla `.etq-hoja` con `data-etq`, footer con Cerrar/Imprimir de 44 px. Sin estilos en línea ni IDs internos en la etiqueta | **Crear** `CapaPresentacionAdmin/Views/Home_Empresas/_Etiqueta_Despacho.cshtml` |
| F-04 | Crear el **módulo de render/impresión** `window.EtiquetaDespacho` (`Abrir`, `CambiarTamano`, `Imprimir`): carga única del parcial en `#contenedor-Etiqueta-Imprimir`, pintado con `textContent`, QR SVG (§2.7), ajuste de fuentes (§2.6.3), escala (§2.6.2), red de desborde (§2.6.4), estado "Preparando…", persistencia (§5.4), impresión por iframe (§2.5), foco y accesibilidad (UX §8) | **Crear** `CapaPresentacionAdmin/Js/Etiquetas/Etiqueta_Despacho.js` |
| F-05 | Convertir `Factura_Delivery_Etiqueta_Imprimir(json)` y `Factura_Envios_Etiqueta_Imprimir(json)` en envoltorios de `EtiquetaDespacho.Abrir`. Conservar la limpieza actual de la instancia del modal de formulario y del backdrop. **No** tocar `Factura_*_Etiqueta_G_M_Imprimir` ni `Etiqueta_Fecha_Texto` | **Modificar** `CapaPresentacionAdmin/Js/Home_E/Home_Empresas.js` (605-653, 1082-1125) |
| F-06 | Enlazar `CSS/Etiqueta_Despacho.css` y los dos JS nuevos (modelo antes que render, ambos antes de `Home_Empresas.js`) con `?v=@v` | **Modificar** `CapaPresentacionAdmin/Views/Home_Empresas/Home_Empresas.cshtml` (~366-368) |
| F-07 | Sustituir las claves `modal_E_F_D` / `modal_E_F_E` por `etiqueta_despacho.modal` | **Modificar** `CapaPresentacionAdmin/Views/Shared/_ConfiguracionRutas.cshtml` (36, 48) |
| F-08 | Eliminar los parciales antiguos y `Global.imprimirEtiqueta` (verificar antes con grep que no hay otros llamadores fuera de `Publish-Test`) | **Eliminar** `Views/Home_Empresas/_Etiqueta_Factura_Delivery.cshtml`, `Views/Home_Empresas/_Etiqueta_Factura_Envios.cshtml`; **Modificar** `Js/Global.js` (476-538) |
| F-09 | Registrar en el csproj los 4 archivos nuevos y quitar los 2 eliminados (C-10) | **Modificar** `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` (~468, ~579, 802-803) |
| F-10 | Compilar la solución con MSBuild (comando del `AGENTS.md`) y verificar que el parcial se publica | — |

### 7.2 `backend-dev` (solo CI; sin cambios de C#/SQL de negocio)

| # | Tarea | Archivos |
|---|---|---|
| B-01 | Añadir en el job de pruebas un paso `node --test Tests/Etiquetas/` (Node ya presente en los runners de Windows de GitHub [Probable]; si no, `actions/setup-node` sin coste) que falle el build si algún test falla | **Modificar** `.github/workflows/backend-iis-deploy.yml` (junto al paso de `WhatsAppUnitTests`, ~153-183) |

### 7.3 `qa-engineer`

| # | Tarea | Archivos |
|---|---|---|
| Q-01 | Pruebas unitarias del modelo puro (§8.1) con `node:test` + `node:assert`, sin dependencias | **Crear** `Tests/Etiquetas/etiqueta-despacho-modelo.test.js` |
| Q-02 | Pruebas estructurales (texto) en la suite C# existente (§8.2) | **Modificar** `Tests/WhatsAppUnitTests.cs` |
| Q-03 | Checklist manual de impresión (§8.3) con capturas antes/después para CA-02.2 / CA-02.5 | `<vault>/GeboArt.Dev/Proyectos/SLS/QA/QA - Etiquetas de despacho multi-tamaño.md` |
| Q-04 | README: sección de la feature (decisiones visuales de UX §10) y versión **2.2.0** (feature → menor) mediante el mecanismo existente (`scripts/bump-version.ps1` / release de CI: `VERSION`, `Web.config`, `README.md`). No hay `package.json` en el repo | `README.md`, `VERSION`, `CapaPresentacionAdmin/Web.config` |
| Q-05 | Documentar con comentarios de cabecera las funciones públicas de `Etiqueta_Despacho_Modelo.js` y `Etiqueta_Despacho.js` | Archivos de F-01 y F-04 |

### 7.4 Orden

F-01 → Q-01 (en paralelo con F-02/F-03) → F-04 → F-05..F-09 → F-10 → B-01 → Q-02 → Q-03 → Q-04/Q-05 → `code-reviewer`.

---

## 8. Estrategia de pruebas

### 8.1 Automatizable (unitarias, `node:test`) sobre `Etiqueta_Despacho_Modelo.js`

| Función | Casos mínimos |
|---|---|
| `calcularPago` | PAGO 0 → COD y saldo = TOTAL (CA-04.1); PAGO = TOTAL y PAGO > TOTAL → PAGADA (CA-04.2); 1500/500 → COD `RD$ 1,000.00` (CA-04.3); 0,1 + 0,2 vs 0,3 sin error de coma flotante; texto con comas `"1,500.00"`; `null`/`""`/`"abc"` → 0; TOTAL 0 y PAGO 0 → PAGADA |
| `construir` | NACIONAL → `pago = null`, `notas = ''` aunque llegue `NOTA` (CA-03.6, CA-04.4), `mostrar.pieGracias = true`; DOMICILIO → `pieGracias = false`; campos vacíos o solo espacios → bandera `mostrar.* = false` (CA-03.2); `NFACTURA` NCHAR con relleno → recortado; mismo resultado para el objeto de Procesar y la fila de Reimpresión con los mismos datos (CA-03.5) |
| `normalizarFecha` | `dd/mm/yyyy` → igual; `yyyy-mm-dd` y `yyyy-mm-ddThh:mm` → `dd/mm/yyyy`; con hora → sin hora (CA-10.1); vacío → `''` (nunca la fecha del sistema) |
| `normalizarTamano` | `"3x4"/"4x4"/"4x6"` → igual; `"6x4"`, `"4x6h"`, `null`, `"<script>"` → `"4x4"` (CA-01.1, UX §3.2) |
| `dimensiones` | 3x4 = 76,2 x 101,6; 4x4 = 101,6 x 101,6; 4x6 = 101,6 x 152,4; QR 20/22/30; monto ≥ 14 pt; QR 4x6 ≥ QR 4x4 y monto/zona 4x6 ≥ 4x4 (CA-06.2, CA-06.3, CA-07.2) |
| `normalizarLogoUrl` | `~/Imagenes/x.webp` → absoluta; `http(s)` se respeta; `javascript:` y `data:` → `''` |
| `calcularEscala` | 4x6 en 1366x768 → < 1 y sin desborde; 3x4 y 4x4 en escritorio → 1 |
| `siguienteTamanoFuente` | no baja del mínimo; se detiene cuando ya cabe |
| `qrSvgPath` | matriz conocida de 21 módulos → número de módulos oscuros correcto y `viewBox` = 21 + 2 × zona |

### 8.2 Automatizable (estructural, texto) en `Tests/WhatsAppUnitTests.cs`

- `_Etiqueta_Despacho.cshtml` contiene los tres valores del selector y **un solo** contenedor de bloque de pago.
- `Etiqueta_Despacho.js` y `Etiqueta_Despacho_Modelo.js` no contienen `#txtFecha"`, `sls_etiqueta_tamano"` ni `innerHTML =` con datos.
- `Home_Empresas.js` ya no contiene `width: 45, height: 45` ni `Global.imprimirEtiqueta`.
- El csproj incluye los 4 archivos nuevos y no los 2 eliminados.

### 8.3 Checklist manual (Chrome y Edge, impresora PDF configurada a cada tamaño, escala 100 %)

Matriz: 3 tamaños × {Domicilio COD, Domicilio PAGADA, Domicilio parcial, Nacional} × {Procesar, Reimpresión} × {Chrome, Edge}.

1. 0 elementos fuera del marco en vista previa y en PDF con textos al máximo (Descripción 100, Notas 300, Zona 60, Dirección 250 caracteres) (CA-02.1, CA-02.4, CA-04.5).
2. PDF de exactamente 1 página, vertical, de la medida del tamaño ±1 mm (CA-02.3, CA-05.3, CA-06.1, CA-08.1, CA-08.2).
3. Iconos visibles en el PDF (regresión C-02) y pastilla negra rellena.
4. Vista previa y PDF con los mismos saltos de línea y "…" (CA-09.1); 4x6 entera en 1366x768 sin scroll (CA-09.2).
5. Selector: primera vez 4x4; recuerda 4x6 tras recargar; cambio < 1 s sin cerrar el modal (CA-01.1 a CA-01.4).
6. Reimpresión igual que tras Procesar (CA-03.5); fecha = fecha de la factura (CA-10.1).
7. QR: medir 20/22/30 mm en el PDF; escanear 10/10 con el lector de SLS desde PDF impreso (CA-07.1; con etiquetadora real cuando se conozca el hardware, P-10b).
8. Captura antes/después de la 4x4 y capturas de 3x4/4x6 para validación del dueño (CA-02.2, CA-02.5).
9. Logo inexistente: se oculta y conserva espacio; Imprimir no se bloquea más de 3 s.
10. Accesibilidad del modal: Tab/flechas/Escape, foco al abrir y al cerrar, `aria-live` (UX §8).

---

## 9. Riesgos y consecuencias

| # | Riesgo / consecuencia | Tipo | Certeza | Mitigación |
|---|---|---|---|---|
| R-01 | Página en blanco extra por redondeo del motor de impresión cuando el contenido mide exactamente la página | Negativo | [Probable] | Hoja = alto − 0,3 mm, `overflow:hidden` en `html/body`, `break-inside: avoid`; verificado en §8.3 punto 2 |
| R-02 | El driver de la etiquetadora real aplica márgenes no imprimibles o escala ≠ 100 % | Negativo | [Probable] | Margen de seguridad 1,5-2 mm; texto de ayuda permanente; validación con hardware real pendiente (P-10b) |
| R-03 | `NFACTURA` de 15-26 bytes → QR versión 2 → módulo 0,69 mm en 3x4, por debajo del objetivo de 0,75 mm; zona de silencio de 2 módulos (la norma ISO pide 4) | Negativo | [Especulando] sobre la lectura real | Prueba 10/10 (CA-07.1). Si falla: subir el QR de 3x4 a 22 mm (la banda tiene holgura de alto) |
| R-04 | Dependencia del miembro interno `_oQRCode` de `qrcode.min.js` | Negativo | [Seguro] que es interno | Librería vendorizada y estática; fallback a la imagen de la librería (§2.7); test estructural |
| R-05 | Diferencias sub-milimétricas de rasterizado de texto entre pantalla e impresión pueden cambiar un salto de línea | Negativo | [Probable] | Reservas de 3,5/2,7/11 mm de los presupuestos UX; la banda de pago está protegida por estructura, no por medida |
| R-06 | `PROVINCIA` poblada en algunos registros de nacional (p. ej. por sincronización) queda sin mostrarse | Negativo menor | [Probable] | Decisión consciente por CA-03.5; la provincia ya figura en `DIRECCION` |
| R-07 | Usuarios con la preferencia antigua `sls_etiqueta_tamano` no la verán reflejada | Neutro | [Seguro] | Clave nueva con lista blanca; arranque en 4x4 |
| R-08 | Se elimina toda duplicación de plantillas y el defecto del doble bloque de pago desaparece por construcción | Positivo | [Seguro] | — |
| R-09 | Impresión determinista: mismo nodo, misma CSS, `@page` exacto, iconos y QR vectoriales | Positivo | [Probable] | §8.3 |
| R-10 | Sin cambios de BD ni backend: despliegue solo de estáticos y vistas; reversión por git | Positivo | [Seguro] | — |

### Puntos pendientes del dueño (no bloquean la implementación; se aplica el valor por defecto indicado)

- **P-12:** si el QR falla, ¿imprimir con aviso o bloquear? → por defecto, **imprimir con aviso**.
- **P-05 (UX):** ¿Contenido 2/2/3 líneas (UX) en lugar de 1/2/2 (spec)? → por defecto, **spec aprobada (1/2/2)**.
- **P-09b:** prioridad de logos en 3x4 → por defecto, **los dos logos** (cliente 30x10 mm, SLS 18x10 mm).
- **P-10b:** modelo y dpi de la etiquetadora real para cerrar CA-05.2 y CA-07.1.
