---
tags: [AgendySuite, spec]
fecha: 2026-11-24
autor: Product Owner
estado: Pendiente de Aprobacion
---

# Spec - Porcentaje de Descuento Efectivo y Footer Elegante en Cotizaciones y Facturas

Proyecto: [[AgendySuite]]

## 1. Objetivo
Incorporar la visualización del porcentaje de descuento efectivo equivalente en los resúmenes de totales y transformar las notas del pie de página (footer) de cotizaciones y facturas en un bloque estructurado, elegante y jerárquico. Beneficia a los usuarios emisores y a sus clientes receptores al brindar total transparencia financiera en el ahorro otorgado y una presentación corporativa de alto impacto para datos bancarios, términos fiscales (RST) e instrucciones de pago tanto en pantalla web, enlaces públicos como en documentos PDF A4.

## 2. Historias de Usuario

### Historia 1: Cálculo reactivo del porcentaje de descuento efectivo en formularios de emisión (Must Have)
- **Como** usuario emisor al confeccionar una cotización o factura (nueva o en edición),
- **quiero** ver en tiempo real el porcentaje global de descuento equivalente calculado automáticamente sobre el monto bruto base,
- **para** conocer de inmediato el impacto porcentual de las rebajas concedidas sin tener que calcularlo manualmente con calculadora externa.

### Historia 2: Renderizado del porcentaje de descuento en vistas documentales, enlace público y PDF (Must Have)
- **Como** cliente o receptor de una cotización o factura comercial/fiscal,
- **quiero** que en el desglose final de totales la línea de descuento indique explícitamente el porcentaje efectivo equivalente (ej. `Descuento (55.56%): -RD$55,000.00`),
- **para** identificar de forma inequívoca la tasa de beneficio comercial otorgada en la propuesta económica o factura legal.

### Historia 3: Reestructuración y maquetación elegante del footer documental (Must Have)
- **Como** usuario emisor corporativo y receptor del documento,
- **quiero** que las notas fijas del footer (datos bancarios, régimen fiscal RST, notas cambiarias USD/DOP e instrucciones de pago) se presenten en una sección estructurada por tarjetas o cuadrículas con iconografía y microtipografía acorde a AgendySuite,
- **para** reemplazar el bloque de texto plano centrado y ofrecer una imagen fiduciaria moderna, legible y óptima tanto para lectura digital como para impresión en hoja A4.

### Historia 4: Retrocompatibilidad y degradación elegante de notas libres (Must Have)
- **Como** empresa que ya tiene textos libres o no estandarizados configurados en sus notas fijas,
- **quiero** que el sistema procese y estilice automáticamente cualquier formato de texto preexistente dentro del nuevo contenedor elegante sin deformar el diseño,
- **para** garantizar continuidad operativa sin requerir reconfiguraciones forzadas ni romper documentos históricos.

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Cálculo reactivo del porcentaje de descuento en formularios de creación y edición
- **Dado** que el usuario se encuentra en el formulario de creación o edición de una Cotización (`/cotizaciones/nueva`, `/cotizaciones/editar/[id]`) o Factura (`/facturas/nueva`, `/facturas/editar/[id]`),
- **Cuando** registra ítems con un Monto Bruto total de `RD$ 99,000.00` y aplica un total de descuentos de `RD$ 55,000.00`,
- **Entonces** el resumen de totales calcula reactivamente:
  $$\text{Porcentaje Descuento} = \left(\frac{55,000.00}{99,000.00}\right) \times 100 = 55.56\%$$
- **Y** la fila de descuento en la tarjeta de totales muestra de inmediato: `Descuento (55.56%): -RD$ 55,000.00` (o badge porcentual estilizado junto al monto negativo).

### Escenario 2: Comportamiento ante descuento cero en formularios y vistas
- **Dado** un documento donde la suma de descuentos de los ítems es igual a `0.00`,
- **Cuando** se visualiza la tarjeta de totales:
  1. En los formularios de creación/edición: la línea de descuento indica `Descuento (0.00%): RD$ 0.00` o permanece en estado neutro.
  2. En las vistas de consulta (`/cotizaciones/[id]`, `/facturas/[id]`, `/v/cotizacion/[token]`) y en el PDF exportado: la fila de descuento no se renderiza para evitar ruido visual, tal como opera la regla de negocio actual.

### Escenario 3: Manejo de casos borde en el cálculo porcentual (Monto Bruto cero)
- **Dado** un formulario recién iniciado sin ítems cargados o con Monto Bruto igual a `0.00`,
- **Cuando** el motor reactivo evalúa la fórmula de porcentaje,
- **Entonces** el sistema previene divisiones por cero (`0 / 0`) y asigna de forma segura `0.00%` sin emitir valores `NaN` o `Infinity`.

### Escenario 4: Persistencia y renderizado en vistas web, enlaces públicos y PDF A4
- **Dado** una cotización o factura guardada con un Monto Bruto de `RD$ 100,000.00` y descuento acumulado de `RD$ 15,000.00` (15.00%),
- **Cuando** se accede a:
  - La vista interna de visualización (`/cotizaciones/[id]`, `/facturas/[id]`),
  - La vista pública para clientes (`/v/cotizacion/[token]`),
  - O se genera la descarga/impresión directa en PDF A4 mediante `html-to-image` / `jspdf`,
- **Entonces** la tarjeta de resumen contable muestra la línea de descuento con su porcentaje formateado a dos decimales (`Descuento (15.00%): -RD$ 15,000.00`), con el mismo color y jerarquía visual en todos los canales.

### Escenario 5: Segmentación y presentación por bloques en el footer documental
- **Dado** que la empresa tiene configuradas notas fijas de cotización o factura que contienen información bancaria, notas legales sobre el Régimen Simplificado de Tributación (RST), política de tasa de cambio para dólares y directrices de pago,
- **Cuando** se renderiza el documento en pantalla o se exporta a PDF,
- **Entonces** el footer se despliega en una sección integrada con fondo suave (`slate-50`), bordes redondeados (`rounded-2xl`), borde perimetral sutil (`border-slate-200`) y estructura modular que agrupa:
  1. **Datos de Transferencia Bancaria**: Entidad (ej. Qik Banco Digital, Banco Popular, etc.), tipo y número de cuenta, nombre del titular y RNC/Cédula, identificados con iconografía bancaria/billetera.
  2. **Marco Tributario & Conversión**: Explicación de retenciones/RST y regla de tasa de cambio oficial si aplica, con iconografía fiscal/legal.
  3. **Instrucciones de Liquidación & Soporte**: Canal de envío de comprobante y mensaje institucional de cortesía.
- **Y** la diagramación se mantiene compacta para no forzar saltos de página indeseados en la impresión estándar A4.

### Escenario 6: Retrocompatibilidad ante notas de texto plano no formateadas
- **Dado** una empresa existente cuyo campo `notas_cotizacion` o `notas_factura` contiene un texto simple sin separadores especiales ni etiquetas,
- **Cuando** el componente visualizador de notas procesa el contenido,
- **Entonces** encapsula dicho contenido dentro del contenedor estilizado moderno de AgendySuite (borde sutil, cabecera contextual con icono y tipografía limpia), preservando los saltos de línea originales (`whitespace-pre-wrap`) y descartando por completo el estilo plano previo de texto centrado en cursiva simple.

## 4. Prioridad MoSCoW por Historia

- **Must Have**:
  - H1: Cálculo matemático exacto y reactivo del porcentaje de descuento efectivo global sobre la base imponible bruta en formularios (`cotizaciones/nueva`, `cotizaciones/editar`, `facturas/nueva`, `facturas/editar`).
  - H2: Renderizado visible y estilizado del porcentaje de descuento en el desglose de totales en vistas internas, vista pública de cotización y exportador PDF A4.
  - H3: Nuevo diseño de footer documental estructurado en tarjetas/secciones con iconografía y microtipografía acorde a AgendySuite.
  - H4: Retrocompatibilidad con textos planos preexistentes en `empresa.configuracion.notas_cotizacion` y `notas_factura`.
- **Should Have**:
  - Detección heurística de patrones comunes en notas existentes (ej: líneas con "Banco", "Cuenta", "RST", "Tasa", "WhatsApp") para organizarlas automáticamente en microtarjetas semánticas.
  - Insignia o badge visual compacto para el porcentaje (ej. badge esmeralda con tipografía monoespaciada `55.56%`).
- **Could Have**:
  - Selector o formulario con campos estructurados en la pantalla de Configuración de Empresa para guardar cuentas bancarias y notas legales en campos dedicados independientes.
- **Won't Have (esta iteración)**:
  - Editor WYSIWYG interactivo con inserción de HTML enriquecido en el pie de página.
  - Modificación del esquema de comprobante fiscal electrónico e-CF DGII (el porcentaje de descuento efectivo es un dato de presentación comercial/contable que no afecta los montos numéricos remitidos a la DGII).

## 5. Fuera de Alcance
- Alteración de las tablas de base de datos relacionales en backend: `descuento_total`, `total` e `impuestos` se conservan intactos; el porcentaje se deriva en capa de presentación a partir de los montos consolidados.
- Modificación de la lógica impositiva de ITBIS (el cálculo del impuesto continúa aplicándose sobre el subtotal neto después de descuento, conforme a las normas de la DGII).

## 6. Métricas de Éxito
- **Exactitud matemática**: 100% de coincidencia entre el porcentaje mostrado y la relación $\frac{\text{Descuento Total}}{\text{Monto Bruto}} \times 100$ redondeada a dos decimales en todas las vistas.
- **Paridad visual total**: 100% de paridad estética entre lo visualizado en la vista previa del navegador y el archivo PDF descargado/impreso.
- **Cero regresiones documentales**: 0% de rotura en cotizaciones o facturas históricas con notas antiguas o sin notas.

## 7. Preguntas Abiertas
1. **Formato visual del porcentaje de descuento**: ¿Se prefiere que el porcentaje se ubique dentro de la etiqueta de texto (ej. `Descuento (55.56%):`) o como un badge flotante al lado de la etiqueta `Descuento` `[55.56%]`? `[Probable: badge o sufijo inline discreto en tono esmeralda/verde para resaltar el ahorro sin recargar la columna]`
2. **Estructura en Configuración**: ¿Desea el Dueño mantener el campo de configuración como un área de texto libre multilínea con parser inteligente de secciones, o prefiere en una iteración próxima contar con pestañas específicas para "Cuentas Bancarias", "Régimen Fiscal" y "Políticas"? `[Probable: parser automático tolerante en esta iteración para no forzar migración de datos de configuración, con opción a campos dedicados en el futuro]`
3. **Vista pública de cotización (`/v/cotizacion/[token]`)**: Actualmente esta vista solo muestra `Documento generado por AgendySuite` en el footer; ¿debe incorporar exactamente el mismo footer corporativo elegante con las notas de la empresa que la vista interna? `[Seguro: sí, para que el cliente final que abre el enlace web visualice las cuentas bancarias para transferir y las notas legales]`
