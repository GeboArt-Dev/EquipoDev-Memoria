---
tags: [SLS, spec]
tipo: spec
proyecto: Smart Logic Solutions (SLS)
estado: aprobada
fecha: 2026-12-04
aprobada: 2026-12-04
---

# Spec: etiquetas de despacho en varios tamaños (3x4, 4x4, 4x6 vertical)

> **Estado: APROBADA por el dueño el 04/12/2026.** Las decisiones están en la sección 0. Siguiente paso: ADR del `architect`.

Proyecto: [[SLS]] · Índice: [[SLS|SLS: memoria del proyecto]] · Relacionado: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes]] (Issue #16)

## 0. Decisiones del dueño (04/12/2026)

| Pregunta | Decisión | Origen |
|---|---|---|
| P-01. Cómo se elige el tamaño | Opción **(b)**: selector explícito de tamaño en el modal. Recuerda el último tamaño usado en ese equipo y navegador (localStorage). | Dueño |
| P-02. Orientación | **Todos los tamaños son verticales.** El "6x4" era un error: el tamaño correcto es **4x6 vertical** (4" de ancho x 6" de alto). Tamaños finales: **3x4** (3" x 4"), **4x4** (4" x 4") y **4x6** (4" x 6"). | Dueño |
| P-03. Estilo y componente | Se mantiene el estilo de la 4x4 actual (`_Etiqueta_Factura_Delivery.cshtml` / `_Etiqueta_Factura_Envios.cshtml`) y de ella se derivan la 3x4 y la 4x6. **No se reutiliza `Etiqueta_Envio.js`**, y sus otros tamaños no entran en el selector. **Criterio obligatorio:** la 4x4 actual sale CORTADA (el bloque PAGADA/COBRAR se sale por el borde inferior en la vista previa). En todos los tamaños, todo el contenido debe caber dentro del borde, tanto en la vista previa como en la impresión. | Dueño |
| P-04. Pago parcial | Solo se muestra el saldo pendiente (`TOTAL − PAGO`) en el bloque de cobro contra entrega. No se muestran el total ni el abono. | Propuesta aplicada (el dueño no respondió) |
| P-05. Límites de texto | Se aprueba la tabla de líneas por campo y tamaño de HU-03 (la columna 6x4 pasa a 4x6). El texto que no cabe termina en "…" y no se avisa al operador. | Por defecto |
| P-06. Jerarquía de la Zona | La Zona / Sector es el texto más grande dentro de los datos del destinatario (CA-03.4). | Por defecto |
| P-07. Envío nacional | Las Notas en Envío nacional quedan fuera de alcance (es para el futuro). En nacional, la fila de Notas no se muestra. Nacional no tiene bloque de cobro ni PAGADA, como hoy. | Propuesta aplicada (el dueño no respondió) |
| P-08. Fecha | Se imprime la fecha de la factura (`FECHA`), no la del sistema, y sin hora (HU-10). | Por defecto |
| P-09. Logos en 3x4 | Salen los dos logos, el de la empresa y el de SLS (CA-05.1). | Por defecto |
| P-10. Hardware de pruebas | La aceptación se hace con una impresora PDF configurada a cada tamaño, en Chrome y Edge (CA-08.1). La prueba con etiquetadora real queda abierta: falta saber modelo y dpi (ver sección 8). | Por defecto |
| P-11. Texto fijo | Se mantiene lo de hoy: la nacional conserva "¡GRACIAS POR TU COMPRA!" y a la de domicilio no se le añade. | Por defecto (no cambiar el comportamiento actual) |

## 1. Objetivo

Hoy la etiqueta 4x4 que sale al registrar una orden de despacho (Entrega a domicilio o Envío nacional) tiene dos fallos. Sale cortada, porque el bloque PAGADA/COBRAR se sale del borde. Además, no imprime No. Factura, Zona / Sector, Descripción del contenido ni Notas, aunque el formulario ya los pide. Tampoco hay formatos para etiquetadoras de 3x4 y 4x6 vertical. Esto afecta a las **empresas cliente** que despachan (OXACA y otras) y a los **mensajeros y operadores de SLS**, que clasifican por zona y cobran contra entrega con la etiqueta.

## 2. Contexto técnico observado (solo constatación, no es diseño)

| Hallazgo | Ruta | Certeza |
|---|---|---|
| El modal que ve el dueño ("Imprimir Etiqueta 4x4", COBRO CONTRA ENTREGA, COBRAR y PAGADA) es una vista parcial con tamaño fijo `width:4in;height:4in` | `CapaPresentacionAdmin/Views/Home_Empresas/_Etiqueta_Factura_Delivery.cshtml` | [Seguro] |
| La etiqueta se desborda porque hay **dos bloques de pago que se dibujan siempre a la vez**: `#DIV_ETIQUETA_DELIVERY_TOTAL` (monto y COBRAR) y `#DIV_ETIQUETA_DELIVERY_TOTAL1` (PAGADA). El JS solo cambia el texto `#lblEstadoPago_Etiqueta_Delivery` y nunca oculta ninguno de los dos. El contenido mide más de 4" y el contenedor tiene `overflow:hidden` | mismo archivo, líneas 81-108 | [Seguro] |
| El modal antiguo de Envío nacional también tiene tamaño fijo de 4x4 y no muestra cobro | `CapaPresentacionAdmin/Views/Home_Empresas/_Etiqueta_Factura_Envios.cshtml` | [Seguro] |
| Las funciones que llenan esos modales son `Factura_Delivery_Etiqueta_Imprimir(json)` y `Factura_Envios_Etiqueta_Imprimir(json)`. Se llaman al pulsar "Procesar" (`Guardar_Modificar_Factura` / `Guardar_Modificar_Factura_Envios`) y con el botón Imprimir de cada fila de la tabla | `CapaPresentacionAdmin/Js/Home_E/Home_Empresas.js` (aprox. líneas 531-553, 605-653, 1035-1054, 1082-1125) | [Seguro] |
| Con pago parcial, la etiqueta de domicilio muestra el **TOTAL** y no el saldo pendiente. Pone PAGADA cuando `pago >= total` | `Home_Empresas.js` aprox. líneas 646-649 | [Seguro] |
| La fecha de la etiqueta sale de `$("#txtFecha").text()`, que es la fecha del sistema en la cabecera, y no de `json.FECHA`, la fecha de la factura | `Home_Empresas.js` líneas 631 y 1108 | [Seguro] |
| Existe otro componente de etiquetas con varios tamaños y un estilo distinto. **Por decisión del dueño (P-03) no se reutiliza** | `CapaPresentacionAdmin/Js/Etiquetas/Etiqueta_Envio.js` (`window.EtiquetaEnvio`) | [Seguro] |
| `Home_Empresas.cshtml` carga ese componente, pero en este flujo solo lo usan `Factura_Delivery_Etiqueta_G_M_Imprimir` y `Factura_Envios_Etiqueta_G_M_Imprimir`. "Procesar" y el botón Imprimir de la tabla siguen abriendo el modal antiguo de 4x4 | `Views/Home_Empresas/Home_Empresas.cshtml` líneas 366-368; `Home_Empresas.js` líneas 583 y 1065 | [Seguro] que el flujo descrito usa el modal antiguo · [Probable] que las funciones `_G_M_` no se llamen desde esta pantalla |
| Hay copias publicadas de las vistas en `Publish-Test/site/Views/Home_Empresas/` | `Publish-Test/...` | [Seguro] |

### Campos solicitados: dónde están hoy

| Campo | Formulario de domicilio (`_Registrar_Editar_Factura_Delivery.cshtml`) | Formulario nacional (`Home_Empresas.js`, guardado de Envíos) | Modelo | ¿Llega a la etiqueta 4x4 actual? |
|---|---|---|---|---|
| No. Factura | `#txtNFactura_F_D_R_M` → `NFACTURA` (tras guardar usa `data.nFacturaFull`) | `#txtNFactura_F_E_R_M` → `NFACTURA` | `Factura_Delivery.NFACTURA` / `Factura_Envios.NFACTURA` | Llega en `json.NFACTURA` pero **solo se usa para el QR**, no se imprime como texto [Seguro] |
| Zona / Sector | `#txtZona_F_D_R_M` (maxlength 60) → `ZONA` | `#txtZona_F_E_R_M` → `ZONA` | `ZONA` en las dos entidades | Llega en `json.ZONA` y **no se imprime** [Seguro] |
| Descripción del contenido | `#txtDescripcion_F_D_R_M` (maxlength 100, obligatorio en JS) → `DESCRIPCION` | `#txtDescripcion_F_E_R_M` (obligatorio) → `DESCRIPCION` | `DESCRIPCION` en las dos entidades | Llega en `json.DESCRIPCION` y **no se imprime** [Seguro] |
| Notas adicionales | `#txtNota_F_D_R_M` (textarea, sin maxlength) → `NOTA` | **No hay** (fuera de alcance, P-07) | `Factura_Delivery.NOTA`; **`Factura_Envios` no tiene `NOTA`** | Domicilio: llega en `json.NOTA` pero se imprime una línea fija "NOTAS: ____" [Seguro]. Nacional: no existe el dato [Seguro en entidad y JS de guardado; Probable en BD] |

Al reimprimir desde la tabla, la etiqueta recibe la fila de la consulta. Que esa fila traiga `ZONA`, `DESCRIPCION` y `NOTA` depende del SP de consulta. Cuando se edita, el formulario los lee de la fila (`json.ZONA`, `json.DESCRIPCION`, `json.NOTA`), así que **[Probable]** sí vienen.

## 3. Cómo se elige el tamaño (decidido, P-01)

- Hay un **selector explícito** en el modal (3x4 / 4x4 / 4x6), una plantilla por tamaño y un tamaño de página fijo. El resultado es predecible. Se recuerda el último tamaño usado en cada equipo y navegador (localStorage).
- Se descarta la adaptación automática: el navegador no puede leer el papel elegido en el diálogo de impresión [Seguro].
- La forma de implementarlo la decide el `architect` en el ADR, con dos condiciones del dueño: derivar de la 4x4 actual y no reutilizar `Etiqueta_Envio.js`.

## 4. Definición de tamaños (decidido, P-02)

| Tamaño | Ancho x Alto | Orientación |
|---|---|---|
| 3x4 | 3" x 4" (76.2 x 101.6 mm) | Vertical |
| 4x4 | 4" x 4" (101.6 x 101.6 mm) | Cuadrada (tamaño y estilo actuales, ya corregida) |
| 4x6 | 4" x 6" (101.6 x 152.4 mm) | Vertical |

## 5. Historias de usuario, criterios de aceptación y prioridad

### HU-01: Elegir el tamaño de la etiqueta. **Must**
Como operador de la empresa cliente, quiero elegir el tamaño (3x4, 4x4 o 4x6) en el modal de impresión, para que la etiqueta coincida con el rollo de mi etiquetadora.

- **CA-01.1** Dado que abro la etiqueta de una orden por primera vez en un equipo, cuando aparece el modal, entonces viene seleccionado 4x4 y el selector ofrece exactamente 3 opciones: 3x4, 4x4 y 4x6.
- **CA-01.2** Dado que imprimí con 4x6, cuando abro otra etiqueta en el mismo equipo y navegador (aunque haya recargado la página), entonces el selector ya muestra 4x6.
- **CA-01.3** Dado que el modal está abierto, cuando cambio de tamaño, entonces la vista previa se vuelve a dibujar con el nuevo tamaño en 1 s o menos, sin cerrar el modal y sin perder datos.
- **CA-01.4** Dado que la etiqueta se abre al pulsar "Procesar" o con el botón Imprimir de la tabla, cuando aparece el modal, entonces en los dos casos se ven el mismo selector y el mismo contenido.

### HU-02: Arreglar y reordenar la 4x4 sin cambiar su estilo ni su tamaño. **Must**
Como operador, quiero que la 4x4 conserve su aspecto actual (logos arriba, iconos, bloques con borde redondeado, bloque de cobro resaltado) y que nada se salga del borde, para que lo impreso sea legible y profesional.

- **CA-02.1** Dado una orden de domicilio con cualquier estado de pago, cuando veo la vista previa 4x4, entonces ningún elemento sobresale del marco de 4" x 4". Debe haber 0 elementos cortados, tanto en la vista previa como en el PDF impreso.
- **CA-02.2** Dado la 4x4 rediseñada, cuando la comparo con la actual, entonces conserva el logo de la empresa, el logo de SLS, la iconografía, la tipografía, los bordes redondeados y el bloque de cobro en negro. El dueño lo valida con una captura de antes y otra de después.
- **CA-02.3** Dado la 4x4, cuando la imprimo, entonces mide 4" x 4" (±1 mm) en papel.
- **CA-02.4 (obligatorio, aplica a los 3 tamaños)** Dado cualquier tamaño (3x4, 4x4 o 4x6) y cualquier caso de datos (campos de texto al máximo de su límite; COD, PAGADA o pago parcial), cuando miro la vista previa del modal y lo impreso o el PDF, entonces todo el contenido queda dentro del borde. El bloque PAGADA/COBRAR se ve entero y 0 elementos cruzan el borde inferior ni los laterales.
- **CA-02.5** Dado la 3x4 y la 4x6, cuando las comparo con la 4x4, entonces usan los mismos logos, la misma iconografía, la misma tipografía, los mismos bordes redondeados y el mismo bloque de cobro en negro. Solo cambian las dimensiones y la distribución. El dueño lo valida con capturas.

### HU-03: Mostrar No. Factura, Zona / Sector, Descripción y Notas. **Must**
Como mensajero u operador de SLS, quiero ver en la etiqueta el número de factura, la zona o sector, qué contiene el paquete y las notas, para clasificar por ruta, comprobar el contenido y seguir las instrucciones sin consultar el sistema.

- **CA-03.1** Dado una orden de domicilio con No. Factura, Zona, Descripción y Notas llenos, cuando veo la etiqueta en cualquiera de los 3 tamaños, entonces aparecen los 4 datos con su rótulo ("No. Factura", "Zona / Sector", "Contenido", "Notas") y con el mismo texto guardado. En Envío nacional aparecen No. Factura, Zona y Contenido.
- **CA-03.2** Dado que Zona o Notas vienen vacíos o solo con espacios, cuando se dibuja la etiqueta, entonces esa fila no aparece (ni rótulo, ni línea en blanco, ni "____") y el espacio se reparte entre el resto.
- **CA-03.3** Dado una Descripción de 100 caracteres o unas Notas de 300 caracteres, cuando se dibuja la etiqueta, entonces el texto ocupa varias líneas, como máximo las de la tabla de límites para ese tamaño. Si no cabe, termina en "…" y no se avisa al operador. Nunca empuja otros bloques fuera del marco.
- **CA-03.4** Dado una etiqueta impresa, cuando leo la Zona, entonces su texto es el más grande de los datos del destinatario (P-06).
- **CA-03.5** Dado que reimprimo la etiqueta desde la tabla, cuando se abre, entonces muestra los mismos datos que justo después de "Procesar".
- **CA-03.6** Dado una orden de Envío nacional, cuando se dibuja la etiqueta en cualquier tamaño, entonces no aparece la fila de Notas (ni rótulo, ni línea en blanco, ni "____") (P-07).

Límites aprobados (P-05):

| Dato | 3x4 | 4x4 | 4x6 |
|---|---|---|---|
| Dirección | 2 líneas | 2 líneas | 3 líneas |
| Descripción | 1 línea | 2 líneas | 2 líneas |
| Notas | 2 líneas | 2 líneas | 3 líneas |
| Zona | 1 línea | 1 línea | 2 líneas |

### HU-04: Estado de pago (cobro contra entrega o PAGADA) sin desborde. **Must**
Como mensajero, quiero ver un único bloque de pago que diga sin dudas cuánto cobrar o que ya está pagada, para no cobrar de más ni de menos.

- **CA-04.1** Dado una orden de domicilio con `PAGO = 0`, cuando se dibuja la etiqueta, entonces aparece solo el bloque "COBRO CONTRA ENTREGA RD$ <total>" con COBRAR y no aparece ningún bloque PAGADA.
- **CA-04.2** Dado una orden con `PAGO >= TOTAL`, cuando se dibuja la etiqueta, entonces aparece solo el bloque "PAGADA", sin monto a cobrar y dentro del marco.
- **CA-04.3** Dado una orden con pago parcial (`0 < PAGO < TOTAL`), por ejemplo TOTAL 1,500 y PAGO 500, cuando se dibuja la etiqueta, entonces el bloque COBRAR muestra solo RD$ 1,000.00 (`TOTAL − PAGO`). No se imprimen ni el total ni el abono (P-04).
- **CA-04.4** Dado una orden de Envío nacional, cuando se dibuja la etiqueta, entonces no aparece ningún bloque de cobro ni PAGADA (P-07).
- **CA-04.5** En los 3 tamaños, el bloque de pago queda entero dentro del marco, en la vista previa y en lo impreso (0 px fuera del borde; ver CA-02.4).

### HU-05: Diseño propio de la 3x4 (vertical). **Must**
Como operador con etiquetadora de 3x4, quiero una plantilla pensada para 3" x 4" vertical y derivada del estilo de la 4x4, para leer todos los datos obligatorios.

- **CA-05.1** Dado el tamaño 3x4, cuando imprimo una orden con todos los campos llenos, entonces se ven los dos logos (empresa y SLS), la fecha, el teléfono, el destinatario, la dirección, el No. Factura, la Zona, la Descripción, las Notas (solo en domicilio), el bloque de pago (solo en domicilio) y el QR, sin que nada se corte.
- **CA-05.2** El texto de los datos mide al menos 7 pt y el monto a cobrar al menos 14 pt en papel. [Especulando: son umbrales de legibilidad propuestos que se aplican por defecto; se ajustan si la prueba con la etiquetadora real no los cumple].
- **CA-05.3** Dado el tamaño 3x4, cuando imprimo, entonces mide 3" x 4" (±1 mm) en papel, en vertical.

### HU-06: Diseño propio de la 4x6 (vertical). **Should**
Como operador con etiquetadora courier de 4x6, quiero una plantilla vertical de 4" de ancho x 6" de alto derivada del estilo de la 4x4, que aproveche la altura extra, para leer los datos a mayor tamaño.

- **CA-06.1** Dado el tamaño 4x6, cuando imprimo una orden completa, entonces caben todos los datos de CA-05.1 en una sola página vertical de 4" x 6" (101.6 x 152.4 mm, ±1 mm), sin que nada se corte.
- **CA-06.2** El monto a cobrar y la Zona salen a un tamaño igual o mayor que en la 4x4.
- **CA-06.3** El QR mide igual o más que en la 4x4.

### HU-07: QR legible en el tamaño más pequeño. **Must**
Como operador de SLS, quiero escanear el QR de cualquier etiqueta, para registrar la orden sin teclear.

- **CA-07.1** Dado una etiqueta 3x4 impresa en una térmica de 203 dpi, cuando escaneo el QR con el lector o la cámara que usa SLS hoy, entonces devuelve exactamente el No. Factura en 10 de 10 intentos.
- **CA-07.2** El QR mide al menos 20 mm de lado en la 3x4 y al menos el tamaño actual en la 4x4 y la 4x6. [Especulando: el mínimo de 20 mm se aplica por defecto y hay que validarlo con el lector real].

### HU-08: Imprimir sin páginas en blanco de más. **Must**
Como operador, quiero que cada etiqueta salga en una sola etiqueta física, para no gastar rollo ni desalinear la siguiente.

- **CA-08.1** Dado cualquiera de los 3 tamaños, cuando pulso Imprimir y la impresora tiene configurado ese mismo tamaño con escala al 100 %, entonces se imprime exactamente 1 página, sin páginas en blanco antes ni después. Se comprueba en Chrome y Edge con una impresora PDF configurada a cada tamaño.
- **CA-08.2** Dado que pulso Imprimir, cuando sale el diálogo de impresión, entonces su vista previa muestra 1 página, en vertical.

### HU-09: Vista previa fiel a lo impreso. **Should**
Como operador, quiero que la vista previa del modal sea igual a lo que se imprime, para detectar errores antes de gastar etiquetas.

- **CA-09.1** Dado cualquier tamaño, cuando comparo la vista previa del modal con lo impreso (o el PDF), entonces tienen los mismos bloques, en el mismo orden y con los mismos saltos de línea y textos recortados.
- **CA-09.2** Dado una pantalla de 1366 x 768 px, cuando abro la vista previa de la 4x6, entonces se ve entera dentro del modal, sin barras de desplazamiento (escalada si hace falta) y sin que se corte ningún bloque.

### HU-10: La fecha de la etiqueta es la de la factura. **Could**
Como operador, quiero que la etiqueta muestre la fecha de la factura, para que una reimpresión no cambie la fecha impresa.

- **CA-10.1** Dado una factura del 01/12/2026 que se reimprime el 04/12/2026, cuando abro la etiqueta, entonces la fecha impresa es 01/12/2026, sin hora (P-08).

### HU-11: Detectar el tamaño leyéndolo de la impresora. **Won't** (en esta iteración)
Como operador, quiero que la etiqueta detecte sola el papel configurado en la impresora. Queda fuera porque el navegador no da acceso a ese dato (P-01, sección 3).

## 6. Fuera de alcance

- Detectar automáticamente el papel elegido en el diálogo de impresión del sistema operativo o del driver.
- Tamaños distintos de 3x4, 4x4 y 4x6 vertical. Las orientaciones horizontales.
- Reutilizar o adaptar `Etiqueta_Envio.js` y sus tamaños (P-03). Su retirada o limpieza tampoco entra en esta iteración.
- Añadir el campo "Notas" al formulario, la entidad y la base de datos de Envío nacional (P-07, para el futuro).
- Bloque de cobro o estado de pago en la etiqueta de Envío nacional.
- Imprimir el total y el abono en las órdenes con pago parcial (P-04).
- Avisar al operador cuando un texto no cabe (P-05).
- Cambiar el contenido del QR (sigue codificando el No. Factura).
- Impresión masiva o por lotes de etiquetas, y la Hoja de despacho (`Hoja_Despacho.js`).
- Etiquetas en otras pantallas (Home Administrador, Recepción, Mensajero).
- Cambiar los campos, la obligatoriedad o las longitudes del formulario de registro.
- Imprimir directo a la impresora sin el diálogo (ESC/POS, ZPL, agentes locales).
- Actualizar a mano las copias de `Publish-Test/` (las genera el despliegue).
- Cambiar el texto fijo "¡GRACIAS POR TU COMPRA!" (P-11).

## 7. Métrica de éxito

- 0 etiquetas con contenido fuera del borde en un muestreo de 20 órdenes reales (10 COD, 5 PAGADA, 5 con pago parcial), en los 3 tamaños, en la vista previa y en el PDF (60 combinaciones y 120 comprobaciones).
- El 100 % de las etiquetas de prueba muestran No. Factura y Descripción, y también Zona y Notas cuando tienen valor (Notas solo en domicilio).
- El 100 % de las etiquetas de prueba con pago parcial muestran exactamente `TOTAL − PAGO`.
- 10 de 10 lecturas correctas del QR en la 3x4 con el lector de SLS.
- 1 sola página por impresión en los 3 tamaños (0 páginas en blanco de más) en Chrome y Edge.
- En las 2 semanas siguientes al despliegue, 0 reportes de clientes por "etiqueta cortada" o "falta un dato en la etiqueta". [Especulando: hoy no hay una medición base de reportes].

## 8. Preguntas abiertas (pendientes, no bloquean el ADR)

- **P-10b. Hardware real:** ¿qué modelos de etiquetadora y qué resolución (203 / 300 dpi) usan los clientes, y cuál sirve para validar CA-05.2, CA-07 y CA-08 con un equipo real? Mientras no se sepa, la aceptación se hace con una impresora PDF.
- **P-09b. Logos en 3x4:** si en la 3x4 los dos logos no caben a un tamaño legible, ¿cuál tiene prioridad, el de la empresa cliente o el de SLS? Por defecto se exigen los dos (CA-05.1).

### Decididas por defecto (registro)
P-05, P-06, P-08, P-09, P-10 y P-11 se resolvieron con la propuesta por defecto que ya estaba en la spec o manteniendo el comportamiento actual (ver la sección 0). P-04 y P-07 se resolvieron con la propuesta del PO porque el dueño no respondió.

---

Spec APROBADA por el dueño (04/12/2026). Lista para el ADR del `architect`.
