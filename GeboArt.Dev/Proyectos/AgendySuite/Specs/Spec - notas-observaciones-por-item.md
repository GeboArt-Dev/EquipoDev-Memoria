---
tags: [AgendySuite, spec]
fecha: 2026-11-24
autor: Product Owner
estado: Pendiente de Aprobacion
---

# Spec - Notas y Observaciones por Ítem en Cotizaciones y Facturas

Proyecto: [[AgendySuite]]

## 1. Objetivo
Permitir la incorporación de notas u observaciones específicas a nivel de ítem/renglón tanto en la emisión/edición de cotizaciones como de facturas, asegurando su visualización e impresión clara (web, PDF y vistas públicas) y su transferencia automática al convertir cotizaciones en facturas. Beneficiarios directos: usuarios emisores de comprobantes y sus clientes finales receptores del desglose detallado de servicios o productos.

## 2. Historias de Usuario

### Historia 1: Nota/Observación por ítem en Cotizaciones (Must Have)
- **Como** usuario emisor de cotizaciones,
- **quiero** ingresar un texto explicativo u observación opcional en cada ítem del formulario de creación y edición de cotizaciones,
- **para** detallar especificaciones particulares, garantías o alcances específicos de cada producto o servicio cotizado sin saturar el título principal del renglón.

### Historia 2: Nota/Observación por ítem en Facturas directas (Must Have)
- **Como** usuario emisor de facturas,
- **quiero** agregar una nota u observación opcional a cada ítem en el formulario de creación y edición de facturas,
- **para** documentar precisiones contractuales, números de serie, lotes o aclaraciones de entrega en la transacción fiscal.

### Historia 3: Transferencia íntegra de notas al convertir Cotización a Factura (Must Have)
- **Como** usuario de facturación,
- **quiero** que al convertir una cotización existente en factura comercial/fiscal, cada ítem conserve íntegramente la nota u observación registrada en la cotización,
- **para** evitar reescritura manual, discrepancias o pérdida de condiciones pactadas con el cliente.

### Historia 4: Visualización e impresión web, PDF y enlaces públicos (Must Have)
- **Como** usuario emisor y cliente receptor,
- **quiero** visualizar e imprimir las notas de cada ítem renderizadas inmediatamente debajo de la descripción del producto/servicio con jerarquía visual subordinada,
- **para** disponer de lectura cómoda e inequívoca del alcance de cada ítem tanto en pantalla interna, documentos impresos/PDF y en las vistas públicas por token.

### Historia 5: Retrocompatibilidad e integridad histórica (Must Have)
- **Como** administrador de la plataforma,
- **quiero** que todos los ítems de cotizaciones y facturas creados con anterioridad a este cambio sigan funcionando con normalidad sin notas (valor nulo o vacío),
- **para** no alterar la integridad de datos históricos, cálculos contables ni la emisión de comprobantes fiscales previos.

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Ingreso y persistencia de nota por ítem en Cotización
- **Dado** que el usuario se encuentra en el formulario de "Nueva Cotización" o "Editar Cotización",
- **Cuando** añade un ítem o edita un renglón e ingresa el texto "Incluye 3 meses de soporte preventivo" en el campo de nota/observación del ítem y guarda el documento,
- **Entonces** el sistema persiste dicho texto asociado al ítem y, al reabrir la edición, el campo contiene exactamente "Incluye 3 meses de soporte preventivo".

### Escenario 2: Omisión opcional de la nota en ítem
- **Dado** que el usuario añade un producto estándar sin observaciones accesorias,
- **Cuando** deja el campo de nota/observación vacío y guarda la cotización o factura,
- **Entonces** el sistema almacena el ítem con valor vacío/nulo sin emitir error de validación ni advertencia bloqueante.

### Escenario 3: Conversión de Cotización a Factura preservando notas de ítem
- **Dado** una cotización existente con dos ítems:
  | Ítem | Descripción | Nota Ítem |
  | :--- | :--- | :--- |
  | 1 | Mantenimiento AC | Incluye limpieza de filtros y carga gas |
  | 2 | Repuesto Capacitor | Modelo 45uF 370V original |
- **Cuando** el usuario pulsa la acción "Convertir a Factura" (`/facturas/nueva?cotizacion_id=...`),
- **Entonces** la pantalla de nueva factura se precarga con ambos ítems reflejando sus respectivas notas ("Incluye limpieza de filtros y carga gas" y "Modelo 45uF 370V original") disponibles para confirmación o ajuste antes de emitir.

### Escenario 4: Duplicación de ítem preservando la nota
- **Dado** que un usuario tiene un ítem en la tabla con una nota diligenciada,
- **Cuando** presiona el botón "Duplicar ítem",
- **Entonces** la nueva fila clonada copia la cantidad, descripción, unidad, precio, descuento y también la nota u observación de dicho ítem.

### Escenario 5: Renderizado en vista previa, PDF y vista pública de Cotización y Factura
- **Dado** un documento (cotización o factura) con ítems que poseen nota/observación y otros que no,
- **Cuando** se visualiza en la vista de detalle interno (`/cotizaciones/[id]`, `/facturas/[id]`), en la vista pública por token (`/v/cotizacion/[token]`) o se genera la exportación PDF / impresión directa,
- **Entonces** en la columna "Descripción":
  1. Los ítems con nota muestran el título principal y, justo debajo, la nota en tipografía secundaria (ej. estilo cursivo o color tenue contrastado) sin desbordar el renglón.
  2. Los ítems sin nota no muestran espacios vacíos adicionales ni etiquetas residuales.

### Escenario 6: Compatibilidad con facturación electrónica e-CF DGII
- **Dado** que una factura con notas por ítem es enviada a la DGII,
- **Cuando** se genera la estructura de comprobante fiscal electrónico,
- **Entonces** la nota u observación no altera los campos obligatorios de la tabla de detalles requeridos por la normativa fiscal dominicana (precio, cantidad, ITBIS, exenciones e indicadores de facturación).

## 4. Prioridad MoSCoW por Historia

- **Must Have**:
  - H1: Campo opcional de Nota/Observación en creación y edición de Cotizaciones.
  - H2: Campo opcional de Nota/Observación en creación y edición de Facturas.
  - H3: Transferencia fiel de las notas por ítem al convertir Cotización a Factura.
  - H4: Renderizado subordinado en tabla de ítems en vistas de lectura, vistas públicas y descarga/impresión PDF.
  - H5: Retrocompatibilidad completa con registros existentes (campo opcional / nullable).
- **Should Have**:
  - Mecanismo en el formulario para expandir/colapsar o agregar la nota de renglón sin sobrecargar visualmente el ancho de la tabla si el dispositivo tiene pantalla estrecha.
- **Could Have**:
  - Plantillas de notas rápidas de renglón frecuentes (ej. "Garantía de fábrica 1 año", "No incluye instalación").
- **Won't Have (esta iteración)**:
  - Adjuntos multimedia o imágenes a nivel de ítem.
  - Editor de texto enriquecido (WYSIWYG/HTML) dentro de la nota del ítem (el campo es texto plano).

## 5. Fuera de Alcance
- Modificación del esquema fiscal DGII e-CF: las notas de ítem son de carácter descriptivo comercial e interno; no sustituyen la descripción formal del bien o servicio ni alteran los nodos normativos del XML fiscal.
- Notas por ítem en documentos de compra/gasto a suplidores o recepciones de almacén si no forman parte de los flujos de cotización y venta directa.

## 6. Métricas de Éxito
- **Integridad de conversión**: 100% de las notas registradas en ítems de cotización se trasladan sin truncamiento al borrador de factura resultante.
- **Tasa de renderizado en salida documental**: 100% de los documentos PDF emitidos y vistas públicas muestran la nota inmediatamente debajo del ítem correspondiente cuando esté presente.
- **Retrocompatibilidad**: 0% de errores o fallos en la apertura, edición o consulta de facturas y cotizaciones preexistentes creadas sin dicho campo.

## 7. Preguntas Abiertas
1. **Límite de caracteres**: ¿Se establece un límite específico de longitud para la nota por ítem (por ejemplo, 255 o 500 caracteres) para prevenir desbordamientos en el diseño A4 del PDF, o se permite texto libre multilínea? `[Probable: límite sugerido de 250 a 500 caracteres de texto plano]`
2. **Disposición en tabla de edición**: ¿Se prefiere que el campo de nota se visualice como un input/textarea secundario integrado debajo de la celda de descripción en la misma fila, o como un botón "+ Nota" que despliegue el campo de forma contextual? `[Probable: botón o enlace discreto "+ Nota" que revele el campo debajo de la descripción para mantener compacta la tabla cuando no se use]`
3. **Visibilidad en Notas de Crédito / Débito (e-CF 34/33)**: Cuando se emite una Nota de Crédito que modifica ítems de una factura origen que contenía notas, ¿deben arrastrarse también las notas de los ítems afectados? `[Probable: sí, en modo de ajuste por ítems]`
