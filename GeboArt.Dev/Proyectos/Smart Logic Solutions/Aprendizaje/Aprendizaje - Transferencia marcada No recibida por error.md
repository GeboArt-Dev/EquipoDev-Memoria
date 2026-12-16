---
tags: [smart-logic-solutions, aprendizaje]
---
# Transferencia marcada «No recibida» por error

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Fecha: 15/12/2026. Caso de origen: VF-D19753 (development). Versiones analizadas: 2.32.0 y 2.23.4.

## El problema
- «No recibida» (estado N) es final: no se puede deshacer ni volver a confirmar.
- Marcarla no cambia la forma de pago guardada de la orden. Por eso «Corregir método» al mismo método falla con «El método nuevo es igual al actual».
- Mientras siga en N, Recibir dinero le cobra todo al mensajero en efectivo («No recibida — Se cobra en efectivo»).

## Procedimiento desde 2.32.0: orden entregada y aún sin recibir en caja
1. Inicio A. → Entrega Domicilio → Consulta. Buscar la orden; en la columna Método pulsar «Corregir método».
2. Paso intermedio: elegir «Efectivo». Motivo: «Paso intermedio: la transferencia sí llegó al banco». Guardar corrección.
3. «Corregir método» otra vez: elegir lo real («Transferencia», o «Una parte de cada uno» con el monto transferido). Motivo: «La transferencia sí llegó; se marcó No recibida por error». Esto crea una transferencia nueva por confirmar.
4. Confirmarla en «Pagos por confirmar» (o en el bloque de transferencias de Recibir dinero).
5. Recibir dinero del mensajero con normalidad: la transferencia cuenta como confirmada y solo se exige el efectivo real.

Si en el paso 2 «Efectivo» aparece como «(actual)», saltar al paso 3.

Probado en development con VF-D19753, mixta 1,800 + 500: transferencia nueva n.º 43, confirmada; el efectivo a recibir quedó en 1,800.

## Si la orden ya se recibió en caja
- Ya no se puede corregir el método.
- Mismo día: «Ver recepciones de hoy» → Detalle → «Anular cobro», con reemplazo efectivo + transferencia, motivo y autorización de supervisor. Si ya está en un cierre: «Anular cobro y rehacer el cierre» (ADMIN).
- La transferencia sigue en N y la recepción conserva el efectivo «entregado» original. Recepción de otro día: no hay botón.

## Producción 2.23.4 (antes de subir la 2.32)
- No existe «Corregir método». Único rodeo: «Recibir pago» individual por el total en efectivo y, el mismo día, «Anular cobro» con reemplazo efectivo + transferencia.

## Prevención
Antes de marcar «No recibida», revisar el banco o esperar al mensajero.

## Pendiente
Falta una acción directa «La transferencia sí llegó» sobre una N (issue por crear si el dueño lo aprueba).

VF-D19753 no aparece en Consulta aunque otras órdenes entregadas sí (por ejemplo VF-D19752). Posible ESTADO = 0 en FACTURA_DELIVERY. Sin Consulta, no hay botón «Corregir método».
