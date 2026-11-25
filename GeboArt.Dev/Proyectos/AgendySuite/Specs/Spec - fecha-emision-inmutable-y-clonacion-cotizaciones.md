---
tags: [AgendySuite, spec]
fecha: 2026-11-25
estado: Pendiente de aprobación del Dueño
---

# Spec - Fecha de Emisión Inmutable y Clonación de Cotizaciones

Proyecto: [[AgendySuite]]

## Diagnóstico de Negocio
- `[Seguro]` Actualmente toda cotización nace con la fecha de creación del registro en borrador sin permitir al usuario definir una fecha de emisión manual ni actualizarla cuando se envía oficialmente al cliente.
- `[Seguro]` Al ejecutar el envío oficial (respaldo en Google Drive + envío de correo al cliente), el documento cambia a estado `Enviada`, pero su fecha de emisión permanece inalterada respecto a la creación inicial y no existe ningún bloqueo de inmutabilidad posterior.
- `[Seguro]` La fecha de vencimiento ("Vence en") no se almacena de forma independiente sino que se calcula a partir de la fecha de emisión más los días de validez; cualquier cambio o sellado de la fecha de emisión repercute directamente en el vencimiento mostrado al cliente y en el PDF generado.
- `[Seguro]` No existe actualmente ninguna acción para usar una cotización enviada como referencia y crear una nueva cotización en borrador.
- `[Probable]` Sin sellado e inmutabilidad de fecha tras el envío oficial, los clientes pueden recibir presupuestos con fechas desactualizadas o inconsistentes con el PDF respaldado en Google Drive y enviado por correo.

---

## 1. Objetivo
Garantizar la trazabilidad y veracidad comercial de las cotizaciones en AgendySuite para los usuarios emisores y sus clientes, permitiendo gestionar la fecha de emisión en borrador, sellarla de forma inmutable una vez respaldada en Google Drive y enviada por correo, y reutilizar cotizaciones enviadas como referencia para emitir nuevos presupuestos sin alterar el documento histórico.

---

## 2. Historias de Usuario

- **H1 (Fecha de emisión en Borrador)**: Como usuario emisor de cotizaciones, quiero definir manualmente una fecha de emisión o dejarla en modo automático mientras la cotización está en borrador, para preparar presupuestos con anticipación sin fijar prematuramente su fecha comercial.
- **H2 (Sellado de fecha al guardar en Drive y enviar por correo)**: Como usuario emisor de cotizaciones, quiero que al completarse el envío oficial (respaldo en Google Drive y envío por correo electrónico) se selle la fecha de emisión definitiva y se recalcule la fecha de vencimiento acorde a los días de validez, para que el documento oficial, el PDF respaldado y el correo recibido por el cliente reflejen exactamente la fecha comercial vigente.
- **H3 (Inmutabilidad post-envío)**: Como dueño del negocio, quiero que una vez respaldada en Google Drive y enviada por correo la fecha de emisión de la cotización no pueda modificarse desde la interfaz ni por solicitudes directas al sistema, para preservar la integridad auditable del documento entregado al cliente.
- **H4 (Usar como referencia / Clonar cotización)**: Como usuario emisor de cotizaciones, quiero crear una nueva cotización en borrador tomando como referencia una cotización ya enviada, para reutilizar cliente, ítems, precios, descuentos, notas por ítem y observaciones sin volver a digitarlos y sin alterar el documento original.
- **H5 (Retrocompatibilidad de cotizaciones históricas)**: Como usuario del sistema, quiero que todas las cotizaciones registradas antes de este cambio conserven intacta su fecha de emisión, su vencimiento y su historial, para no distorsionar registros comerciales ni reportes previos.

---

## 3. Criterios de Aceptación (Gherkin)

### H1 — Fecha de emisión en Borrador
```gherkin
Escenario 1.1: Definir fecha de emisión manual al crear un borrador
  Dado que el usuario se encuentra creando una nueva cotización
  Cuando selecciona una fecha de emisión manual (ej. "2026-12-01") y guarda la cotización como Borrador
  Entonces la cotización se guarda en estado "Borrador" con fecha de emisión "2026-12-01"
  Y la fecha de vencimiento mostrada corresponde exactamente a "2026-12-01" más los días de validez configurados.

Escenario 1.2: Dejar fecha de emisión automática en Borrador
  Dado que el usuario crea o edita una cotización en estado "Borrador" sin definir una fecha manual
  Cuando guarda el borrador
  Entonces la cotización se guarda indicando que la fecha de emisión quedará definida al momento del envío oficial
  Y el usuario puede volver a editarla para asignar una fecha manual antes del envío oficial.

Escenario 1.3: Modificar fecha de emisión mientras permanece en Borrador
  Dado que existe una cotización en estado "Borrador" que no ha sido respaldada en Google Drive ni enviada por correo
  Cuando el usuario edita la cotización y cambia la fecha de emisión a "2026-12-05"
  Entonces el sistema guarda la nueva fecha "2026-12-05"
  Y actualiza el vencimiento mostrado a "2026-12-05" más los días de validez.
```

### H2 — Sellado de fecha al guardar en Drive y enviar por correo
```gherkin
Escenario 2.1: Sellado automático al completar respaldo en Drive y envío por correo
  Dado que existe una cotización en estado "Borrador" sin fecha de emisión manual definida y con validez de 30 días
  Cuando el usuario ejecuta el envío oficial y se completan con éxito tanto el respaldo en Google Drive como el envío por correo electrónico en la fecha "2026-11-25"
  Entonces la fecha de emisión queda fijada en "2026-11-25"
  Y la fecha de vencimiento reflejada en pantalla, en la vista pública y en el PDF respaldado/enviado corresponde a "2026-12-25"
  Y la cotización pasa a estado "Enviada" con marca de fecha sellada.

Escenario 2.2: Conservación de fecha manual definida por el usuario al enviar (sujeto a confirmación de Pregunta Abierta #1)
  Dado que existe una cotización en estado "Borrador" con fecha de emisión manual definida en "2026-11-20"
  Cuando el usuario ejecuta el envío oficial y se completan con éxito el respaldo en Google Drive y el envío por correo
  Entonces la fecha de emisión sellada se mantiene en "2026-11-20"
  Y el PDF respaldado en Google Drive y adjunto en el correo coincide 100% con esa fecha y su vencimiento calculado.

Escenario 2.3: Fallo parcial en Google Drive o en envío de correo
  Dado que una cotización en "Borrador" intenta enviarse oficialmente
  Cuando falla la subida a Google Drive o falla el envío del correo electrónico
  Entonces la cotización NO queda marcada como fecha sellada/inmutable
  Y el usuario puede corregir el inconveniente y reintentar el envío oficial.

Escenario 2.4: Solo respaldo en Google Drive sin envío de correo
  Dado que una cotización en "Borrador" se respalda únicamente en Google Drive sin enviarse por correo al cliente
  Cuando el usuario vuelve a editar la cotización
  Entonces la fecha de emisión todavía NO se bloquea como inmutable hasta que se complete el envío por correo.
```

### H3 — Inmutabilidad post-envío
```gherkin
Escenario 3.1: Bloqueo visual de la fecha de emisión en la interfaz
  Dado que una cotización ya completó el respaldo en Google Drive y el envío por correo
  Cuando el usuario abre la cotización para visualizarla o editarla
  Entonces el campo de fecha de emisión se muestra en modo solo lectura con indicación explícita de fecha sellada/inmutable
  Y no permite seleccionar ni escribir una nueva fecha.

Escenario 3.2: Rechazo de modificación de fecha por solicitud directa al sistema
  Dado que una cotización ya tiene fecha sellada tras haberse guardado en Google Drive y enviado por correo
  Cuando se recibe una solicitud de actualización intentando enviar una fecha de emisión distinta a la sellada
  Entonces el sistema rechaza la modificación de la fecha (error de validación) y mantiene intacta la fecha de emisión original en el registro.
```

### H4 — Usar como referencia / Clonar cotización
```gherkin
Escenario 4.1: Crear nueva cotización usando una cotización enviada como referencia
  Dado que existe una cotización en estado "Enviada" con número "CT260000015", cliente, 3 ítems (con precios, descuentos y notas por ítem), días de validez y observaciones
  Cuando el usuario selecciona la acción "Usar como referencia" desde el listado o desde el detalle de dicha cotización
  Entonces se abre el formulario de nueva cotización precargado con el mismo cliente, suplidor origen (si aplica), días de validez, observaciones y los 3 ítems completos (descripción, unidad, cantidad, precio, ITBIS, descuento y notas por ítem)
  Y la nueva cotización inicia en estado "Borrador" con fecha de emisión editable y sin vínculo al archivo de Google Drive de la cotización original.

Escenario 4.2: Emisión independiente de la cotización clonada
  Dado que el usuario generó una nueva cotización usando como referencia "CT260000015"
  Cuando modifica ítems o fecha de emisión y guarda la nueva cotización
  Entonces el sistema asigna un número de cotización nuevo y consecutivo distinto a "CT260000015"
  Y la cotización original "CT260000015" conserva intactos su número, fecha de emisión, estado, PDF en Drive y detalles.
```

### H5 — Retrocompatibilidad
```gherkin
Escenario 5.1: Preservación de cotizaciones históricas
  Dado que existen cotizaciones creadas antes de la puesta en producción de esta funcionalidad
  Cuando un usuario consulta el listado, detalle, PDF o enlace público de una cotización histórica
  Entonces su fecha de emisión original y su fecha de vencimiento calculada permanecen exactamente iguales a antes del cambio
  Y las cotizaciones históricas que ya se encuentran en estado "Enviada" o "Facturada" con respaldo en Google Drive son tratadas como fecha sellada/inmutable.
```

---

## 4. Prioridad MoSCoW

| Historia | Prioridad | Justificación de negocio |
| :--- | :---: | :--- |
| **H1 — Fecha de emisión en Borrador** | **Must** | Habilita la regla #1 del Dueño (fecha definida por el usuario en borrador). |
| **H2 — Sellado al guardar en Drive y enviar por correo** | **Must** | Habilita la regla #2 del Dueño y garantiza consistencia entre BD, PDF en Drive y correo. |
| **H3 — Inmutabilidad post-envío** | **Must** | Cumple el bloqueo obligatorio tras el envío oficial tanto en interfaz como en validaciones de negocio. |
| **H4 — Usar como referencia / Clonar cotización** | **Must** | Requerimiento explícito del Dueño para emitir nuevas cotizaciones a partir de una ya sellada. |
| **H5 — Retrocompatibilidad** | **Must** | Evita regresiones o alteración de fechas en documentos históricos ya entregados a clientes. |

---

## 5. Fuera de Alcance
- Cambios en el flujo de fechas de **Facturas** o comprobantes fiscales (e-CF / DGII).
- Versionado encadenado visual o árbol genealógico de cotizaciones (ej. `CT260000015-v2`); la clonación genera una cotización nueva con numeración secuencial estándar.
- Reenvío automático de correos históricos o regeneración masiva de PDFs ya almacenados en Google Drive.
- Modificación de reglas de cálculo de ITBIS, descuentos o totales documentales.

---

## 6. Métrica de Éxito
- **100%** de las cotizaciones enviadas oficialmente (Google Drive + correo) presentan coincidencia exacta entre la fecha de emisión almacenada, la mostrada en pantalla/enlace público y la impresa en el PDF enviado.
- **0** modificaciones exitosas de `fecha_emision` en cotizaciones selladas post-envío (tanto vía interfaz como vía solicitudes directas).
- **100%** de los datos comerciales (cliente, ítems, precios, descuentos, notas por ítem y observaciones) preservados al usar una cotización como referencia, reduciendo el tiempo de creación de una cotización recurrente a menos de 30 segundos.
- **0** alteraciones de fecha en el 100% de las cotizaciones históricas existentes tras el despliegue.

---

## 7. Preguntas Abiertas
1. **Precedencia cuando el usuario define fecha manual en borrador**: Si en borrador el usuario ingresó manualmente una fecha (ej. ayer o dentro de 2 días) y luego ejecuta el envío oficial (Drive + correo), ¿se conserva esa fecha manual como fecha sellada definitiva, o el envío oficial debe sobrescribirla siempre con la fecha del momento del envío? *(Propuesta por defecto: conservar la fecha manual definida por el usuario, y asignar automáticamente la fecha del momento del envío solo cuando el usuario no fijó una fecha manual).*
2. **Alcance del bloqueo post-envío**: Luego de guardar en Google Drive y enviar por correo, ¿solo queda bloqueada la fecha de emisión (permitiendo seguir editando ítems/notas como actualmente) o toda la cotización debe quedar bloqueada en modo solo lectura obligando a usar "Usar como referencia" para emitir cambios?
3. **Estados habilitados para "Usar como referencia"**: ¿Desea habilitar la acción "Usar como referencia" únicamente en cotizaciones `Enviada`, o también en cotizaciones `Facturada` y `Anulada` para reutilizar presupuestos históricos? *(Propuesta por defecto: habilitar en `Enviada`, `Facturada` y `Anulada`).*

---
Spec lista para aprobación del dueño.
