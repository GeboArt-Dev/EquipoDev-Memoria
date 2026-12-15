---
tags: [smart-logic-solutions, spec]
tipo: spec
proyecto: Smart Logic Solutions
issue: 225
fecha: 2026-12-14
estado: PROPUESTA
autor: product-owner
---

# Spec - Eliminar facturas por lote en Sin asignar (issue #225)

> **Estado: PROPUESTA (14/12/2026).** Pendiente de aprobación del dueño y de las 3 preguntas abiertas (sección 7).

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Relacionadas: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Modificar cierre de caja con autorizacion|Spec - Modificar cierre de caja con autorizacion]] (patrón de autorización con usuario y contraseña de supervisor) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Devolucion reasignacion almacen|Spec - Devolucion reasignacion almacen]] (asignación masiva en la misma pantalla)

**Diagnóstico:** en Home Empresas › pestaña **Sin asignar** (Entrega a domicilio y Envío nacional) solo se puede eliminar una factura a la vez y cada borrado pide usuario y contraseña de supervisor. Limpiar todas las facturas Sin asignar de una empresa (caso real: JVC STORE RD en producción) exige repetir N veces la misma autorización.

Taxonomía: `[Seguro]` verificado en el issue o en el código · `[Probable]` deducción con alta confianza · `[Especulando]` hipótesis no contrastada.

## 0. Hechos de partida

| # | Hecho | Certeza |
|---|---|---|
| H1 | La eliminación individual existe en la pestaña Sin asignar de Entrega a domicilio y de Envío nacional y pide usuario y contraseña de supervisor en cada factura | [Seguro] issue #225 |
| H2 | La eliminación individual ya aplica validaciones y deja historial; esta feature reutiliza exactamente esa regla para cada factura del lote | [Seguro] issue #225 (propuesta del dueño, punto 5) |
| H3 | Existen permisos de eliminar separados para delivery y para envíos | [Seguro] issue #225 |
| H4 | La pantalla ya tiene casillas de selección de facturas (usadas por la asignación masiva) | [Seguro] issue #225 |
| H5 | En el caso de JVC STORE RD ninguna factura Sin asignar recibió mensajes del bot | [Seguro] según el dueño en el issue |
| H6 | El número exacto de facturas Sin asignar de JVC STORE RD hoy | [Especulando] (no verificado) |

## 1. Objetivo

Permitir a un usuario interno con permiso de eliminar borrar varias facturas Sin asignar de una vez, con una sola autorización de supervisor, conservando las mismas validaciones y el mismo historial que la eliminación individual. Beneficia al personal de despacho (menos pasos) y al supervisor (una sola autorización por lote, con lista previa de lo que autoriza).

## 2. Historias de usuario y criterios de aceptación

Valores de referencia: **límite por lote = 200** facturas (configurable por un administrador sin cambiar el programa).

### HU-01 — Botón "Eliminar seleccionadas" (Must)

Como usuario interno con permiso de eliminar, quiero un botón "Eliminar seleccionadas" junto a la asignación masiva, para borrar varias facturas Sin asignar en una sola operación.

- **CA-01.1** Dado un usuario con permiso de eliminar delivery, Cuando abre Entrega a domicilio › Sin asignar, Entonces ve el botón "Eliminar seleccionadas" junto a la asignación masiva.
- **CA-01.2** Dado un usuario con permiso de eliminar envíos, Cuando abre Envío nacional › Sin asignar, Entonces ve el botón "Eliminar seleccionadas".
- **CA-01.3** Dado un usuario sin permiso de eliminar delivery (o envíos), Cuando abre la pestaña Sin asignar correspondiente, Entonces el botón no aparece (no está en la página, no solo deshabilitado).
- **CA-01.4** Dado cualquier usuario, Cuando está en una pestaña distinta de Sin asignar, Entonces el botón no aparece.
- **CA-01.5** Dado un usuario con permiso de eliminar delivery pero no de envíos, Cuando abre Envío nacional › Sin asignar, Entonces el botón no aparece (y a la inversa).
- **CA-01.6** Dado 0 facturas seleccionadas, Cuando pulsa "Eliminar seleccionadas", Entonces ve el aviso "Seleccione al menos una factura" y no se abre la confirmación.

### HU-02 — Seleccionar varias o todas (Must)

Como usuario interno, quiero marcar facturas una a una o todas las del filtro actual, para armar el lote sin marcar cada casilla.

- **CA-02.1** Dado la tabla Sin asignar, Cuando marco N casillas, Entonces el contador del lote muestra N.
- **CA-02.2** Dado un filtro de empresa y fechas con M facturas, Cuando marco "Seleccionar todas", Entonces quedan seleccionadas las M facturas del filtro y el contador muestra M.
- **CA-02.3** Dado "Seleccionar todas" marcado, Cuando desmarco una factura, Entonces el contador muestra M − 1 y "Seleccionar todas" queda desmarcado.
- **CA-02.4** Dado facturas seleccionadas, Cuando cambio el filtro (empresa o fechas) o la tabla se recarga, Entonces la selección se vacía y el contador muestra 0.
- **CA-02.5** Dado una selección de más de 200 facturas, Cuando pulso "Eliminar seleccionadas", Entonces veo el aviso "El máximo por lote es 200 facturas; seleccionó N" y no se abre la confirmación.
- **CA-02.6** La misma selección sigue sirviendo para la asignación masiva (la casilla no cambia su uso actual).

### HU-03 — Confirmación previa con la lista (Must)

Como usuario interno, quiero ver cuántas facturas se van a eliminar y cuáles son antes de pedir la autorización, para evitar borrar algo por error.

- **CA-03.1** Dado N facturas seleccionadas (1 ≤ N ≤ 200), Cuando pulso "Eliminar seleccionadas", Entonces aparece una confirmación con el texto "Se eliminarán N facturas" y la lista de las N con número de factura y cliente.
- **CA-03.2** Dado la confirmación abierta, Cuando pulso "Cancelar", Entonces no se pide autorización, no se elimina nada y la selección se conserva.
- **CA-03.3** Dado la confirmación abierta, Cuando pulso "Continuar", Entonces se pide usuario y contraseña de supervisor una sola vez.

### HU-04 — Una sola autorización de supervisor para todo el lote (Must)

Como supervisor, quiero autorizar el lote completo con mi usuario y contraseña una sola vez, para no repetir la autorización por cada factura.

- **CA-04.1** Dado credenciales de supervisor válidas, Cuando se confirma el lote de N facturas, Entonces se pide la autorización exactamente 1 vez (no N).
- **CA-04.2** Dado credenciales incorrectas o de un usuario que no puede autorizar eliminaciones según la regla actual de la eliminación individual, Cuando se envía el lote, Entonces no se elimina ninguna factura (0 de N) y se muestra el mismo aviso de error que en la eliminación individual.
- **CA-04.3** Dado un error de credenciales, Cuando el usuario vuelve a intentar, Entonces puede reintentar sin volver a seleccionar las facturas.
- **CA-04.4** Las reglas de bloqueo por intentos fallidos que ya tenga la autorización individual se aplican igual al lote (un lote fallido cuenta como 1 intento).

### HU-05 — Eliminación factura por factura con las mismas reglas (Must)

Como dueño del negocio, quiero que cada factura del lote se elimine con las mismas validaciones e historial que la eliminación individual, para no perder trazabilidad.

- **CA-05.1** Dado un lote de N facturas válidas, Cuando se autoriza, Entonces se eliminan las N y cada una deja en el historial el mismo registro que dejaría la eliminación individual, con el usuario que autorizó.
- **CA-05.2** Dado una factura del lote que ya no está en Sin asignar (fue asignada, cambió de estado o ya fue eliminada) en el momento de procesarla, Cuando se procesa el lote, Entonces esa factura no se elimina y las demás sí.
- **CA-05.3** Dado una factura del lote que no pertenece a la empresa del filtro con el que se armó el lote, Cuando se procesa, Entonces no se elimina y las demás sí.
- **CA-05.4** Dado una factura que la eliminación individual rechazaría por cualquiera de sus validaciones, Cuando va en el lote, Entonces también se rechaza con el mismo motivo.
- **CA-05.5** Dado un lote enviado con más facturas que el límite configurado (aunque la pantalla lo impida), Cuando llega al servidor, Entonces se rechaza el lote completo y no se elimina ninguna.
- **CA-05.6** Dado un usuario sin permiso de eliminar del tipo correspondiente (delivery o envíos), Cuando envía un lote directamente al servidor, Entonces se rechaza completo, no se elimina ninguna y no se registra nada como eliminación.
- **CA-05.7** Dado una petición sin la protección contra envíos falsificados de formularios que usa el resto del panel, Cuando llega al servidor, Entonces se rechaza sin eliminar nada.
- **CA-05.8** Dado un lote de Entrega a domicilio que incluye una factura de Envío nacional (o a la inversa), Cuando se procesa, Entonces esa factura se rechaza con motivo y las demás siguen.

### HU-06 — Resumen del resultado (Must)

Como usuario interno, quiero un resumen de cuántas se eliminaron y cuáles no con su motivo, para saber qué falta resolver.

- **CA-06.1** Dado un lote procesado, Cuando termina, Entonces veo "Eliminadas: X de N" y, si hubo rechazos, "No eliminadas: Y" con la lista de cada una (número de factura, cliente y motivo).
- **CA-06.2** X + Y = N en todo resumen.
- **CA-06.3** Los motivos posibles se muestran en lenguaje de negocio, como mínimo: "Ya no está en Sin asignar", "No pertenece a la empresa seleccionada", "No es del tipo de esta pestaña" y el motivo propio de cualquier validación de la eliminación individual.
- **CA-06.4** Dado el resumen cerrado, Cuando vuelvo a la pantalla, Entonces la tabla Sin asignar se ha recargado, no muestra las X eliminadas y la selección está vacía.
- **CA-06.5** Dado Y = 0, Entonces el resumen no muestra la sección de no eliminadas.

### HU-07 — Novedades y documentación (Must)

Como usuario interno, quiero ver la novedad en el aviso de novedades del sistema, para saber que la función existe.

- **CA-07.1** Dado la nueva versión desplegada, Cuando un usuario interno entra al panel, Entonces ve la novedad "Nuevo: eliminar varias facturas Sin asignar a la vez" con "Dónde: Home Empresas › Sin asignar (Entrega a domicilio y Envío nacional)", visible solo para usuarios internos.
- **CA-07.2** El README refleja la versión nueva y el cambio en su registro.

### HU-08 — Pruebas automáticas (Must)

Como dueño, quiero pruebas automáticas de las reglas del lote, para que no se rompan en cambios futuros.

- **CA-08.1** Existen pruebas en verde para: sin permiso (rechazo total), factura fuera de Sin asignar (rechazo con motivo), factura de otra empresa (rechazo con motivo), límite superado (rechazo total), credenciales incorrectas (0 eliminadas) y lote válido (N eliminadas con historial).
- **CA-08.2** Existen pruebas en verde de la pantalla para: contador de selección, "Seleccionar todas", vaciado al cambiar filtro, aviso de límite, y armado del resumen (X + Y = N, motivos).

## 3. Prioridad MoSCoW

| Historia | Prioridad |
|---|---|
| HU-01 Botón con control de permiso y pestaña | Must |
| HU-02 Selección varias o todas | Must |
| HU-03 Confirmación previa con lista | Must |
| HU-04 Una sola autorización | Must |
| HU-05 Eliminación con las mismas reglas | Must |
| HU-06 Resumen del resultado | Must |
| HU-07 Novedades y README | Must |
| HU-08 Pruebas automáticas | Must |
| Exportar o imprimir el resumen del lote | Could |
| Deshacer una eliminación por lote | Won't |

## 4. Fuera de alcance

- Deshacer o restaurar facturas eliminadas (ni individual ni por lote).
- Eliminar por lote en pestañas distintas de Sin asignar (asignadas, en ruta, entregadas, etc.) o en otras pantallas (Consulta, Facturas API, Envío nacional fuera de Home Empresas).
- Cambiar las reglas, validaciones o el historial de la eliminación individual.
- Cambiar quién puede autorizar eliminaciones o crear permisos nuevos.
- Eliminar facturas de varias empresas en un mismo lote sin filtro de empresa (ver P-01).
- Avisos al comercio o al cliente por la eliminación.

## 5. Métrica de éxito

- Eliminar 50 facturas Sin asignar de una empresa requiere 1 autorización de supervisor (hoy 50).
- 100 % de las facturas eliminadas por lote tienen en el historial el registro con el usuario que autorizó (verificable comparando eliminadas vs. registros del día).
- 0 facturas eliminadas cuando las credenciales son incorrectas, el usuario no tiene permiso o el lote supera el límite (pruebas de HU-08).
- 0 facturas fuera de Sin asignar eliminadas por lote en los primeros 30 días (revisión del historial).
- Caso JVC STORE RD: todas sus facturas Sin asignar eliminadas en ≤ ceil(total / 200) lotes, con X + Y = N en cada resumen.

## 6. Riesgos

- [Probable] Un supervisor que autoriza un lote grande puede no revisar la lista entera; la confirmación con lista (HU-03) mitiga pero no elimina el riesgo de borrado por error, y no hay deshacer.
- [Especulando] Si alguna factura Sin asignar ya tiene conversación del bot, eliminarla podría dejar al cliente con mensajes de una orden inexistente (ver P-02).

## 7. Preguntas abiertas

- **P-01 — Filtro de empresa obligatorio.** ¿El botón solo debe funcionar con una empresa concreta en el filtro (no con "Todas")? Si se permite "Todas", la regla "pertenece a la empresa del filtro" no aplica. Recomendación PO: exigir una empresa seleccionada.
- **P-02 — Facturas con conversación del bot.** Si una factura Sin asignar ya recibió mensajes del bot (coordinación iniciada), ¿el lote la elimina igual o la rechaza con motivo "Tiene coordinación de WhatsApp iniciada"? En el caso de JVC STORE RD no aplica (H5).
- **P-03 — "Seleccionar todas" frente a la paginación.** Si el filtro tiene más facturas de las que se ven en la página actual de la tabla, ¿"Seleccionar todas" debe tomar todas las del filtro (todas las páginas, hasta el límite de 200) o solo las visibles en la página?
