---
tags: [SLS, fix]
---

# Fix - Quitar no debe quitar ordenes recibidas en caja (#145)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Relacionado: #124 (trazabilidad del dinero), #202 (ADR 018, dejo la regla 50 reservada).
Rama local: `fix/145-quitar-recibidas-caja` (sobre el commit de #202). Version prevista: 2.21.1 (parche). Migracion provisional 049.

## RCA
`sp_Factura_Funciones_Asignacion` (FUNCION 2, Quitar) borraba la asignacion y ponia en 0 efectivo y transferencia sin mirar el estado. Con una orden RECIBIDA en caja el dinero ya se entrego; #124 conserva sus cobros y una orden con cobro registrado no se puede volver a recibir, asi que quedaba en un estado sin salida. #202 centralizo los bloqueos en `fn_Factura_Bloqueos_Asignacion` y dejo la regla 50 para este issue.

## Parche (minimo)
- Migracion `049_quitar_recibidas_caja` (up/down): redefine solo `fn_Factura_Bloqueos_Asignacion` = cuerpo de la 048 + regla 50 `ORDEN_RECIBIDA_CAJA` (FUNCION 2, Delivery). Compuertas 51250 (up) y 51251 (down). El down restaura textualmente la funcion de la 048.
- "Recibida en caja" = asignacion DELIVERY_ASIGNACION RECIBIDA, o FACTURA_DELIVERY RECIBIDA, o fila de CAJA_RECEPCION_ORDEN ligada a la asignacion actual (no a la factura: una recepcion vieja de otra asignacion no bloquea). La anulacion de cobro con reemplazo (#124) no cambia ese estado.
- Texto: "La orden {N.} ya se recibio en caja y no se puede quitar. Si el cobro esta mal, anulalo en Recepciones de hoy." Prioridad 50 (despues de 10, 20, 40 y 45; con una devolucion abierta se avisa primero de la devolucion).
- Asignar y masiva: no se agrega la regla. Asignar ya rechaza una orden con asignacion ("La factura ya esta asignada") y la masiva solo toma PENDIENTE o EN ALMACEN (una RECIBIDA sale como NO_PENDIENTE).
- `sp_Factura_Funciones_Asignacion` no cambia: ya devuelve CODIGO y MENSAJE de la funcion y hace ROLLBACK antes de tocar nada.
- Pantalla (Asignacion): no hay boton por fila; Quitar es una accion del selector. `AlmacenReglas.avisoQuitarRecibida` avisa sin llamar al servidor si el numero escrito figura RECIBIDA en la tabla cargada; el rechazo del servidor (`ORDEN_RECIBIDA_CAJA`) se muestra con su mensaje y titulo "No se puede quitar".
- Novedad 2.21.1 (Interno, Corregido, con "Donde:") y clave `2026-12-v2211` solo de Interno; el test de claves de Notas se ajusto (Interno >= Delivery).

## Pruebas
- Regresion demostrada en LocalDB: sin la 049, Quitar una RECIBIDA devolvia resultado 1 y ponia el efectivo en 0; con la 049 devuelve ORDEN_RECIBIDA_CAJA y no cambia nada.
- SQL: `mssql_database/tests/049_quitar_recibidas_caja_casos.sql`, 15 casos en verde (no recibida igual que antes, RECIBIDA rechazada sin cambios, recepcion de caja ligada, recepcion vieja no bloquea, Asignar y masiva, envios, prioridad con devolucion). Ciclo DbMigrator up, down, up y validate correctos.
- C#: `Tests/Devoluciones/Quitar145Tests.cs` (4 nuevas); 2697 en verde (2693 antes).
- JS: `Tests/Mensajero/quitar-recibidas-caja.test.js` (6 nuevas); 1036 en verde (1030 antes).
- Nota: en la base de pruebas usada (copia de una LocalDB con 044 y 045 marcada como baseline), 24 casos de `048_devolucion_almacen_casos.sql` fallan con y sin la 049 (mismo conjunto); no los causa este cambio.

## Pendiente
Numero de migracion provisional (049): confirmar al integrar. Sin commit ni push.
