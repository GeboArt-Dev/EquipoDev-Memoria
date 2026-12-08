---
tipo: fix
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-12-03
estado: aprobado (QA vuelta 2 + Reviewer), commit 426db45 en development (push 2026-12-03)
temporal: true
tags: [sls, fix, recepcion]
---

# Fix - Recepción de facturas ASIGNADA (temporal, migración 008)

[[SLS|← Índice SLS]] · QA: [[QA - recepcion-asignada-temporal|QA - recepcion-asignada-temporal]]

## Síntoma
Asignación de delivery → "Recibir Todas" con 6 facturas ASIGNADA del mensajero → "Este delivery no tiene facturas asignadas." y no permite recibir. La recepción individual por NFACTURA también bloqueaba las ASIGNADA.

## RCA
`001_cambios_core.up.sql` (sección "Recepción en Asignación", líneas 1242, 1352, 1425, 1458, 1562) cambió `ESTADO = 'ASIGNADA'` → `'E. CLIENTE'` en 5 SP: solo se recibe lo que el mensajero marcó Entregada desde el celular. El encabezado de la 001 decía "acepta también", el código "solo". Además `Home_A_F_D_Asignacion.js:348` bloqueaba en la UI la recepción individual de ASIGNADA.

## Decisión del dueño (03/12/2026)
Opción A, **temporal**: aceptar `ASIGNADA` y `E. CLIENTE` mientras los mensajeros no usen el celular. Cuando lo usen, una **migración 009** volverá a exigir solo `E. CLIENTE` y se revertirá la guarda JS marcada "TEMPORAL (migración 008)".

## Parche
- `mssql_database/Migrations/008_recepcion_asignada.up.sql` / `.down.sql`: 5 SP (`sp_Factura_Delivery_Recibir_Masivo`, `_Recibir_Masivo_Pagada`, `_Asignacion_Consultar_Total`, `_Recibir_NFactura`, `_Recibir_NFactura_Pagada`) con `DA.ESTADO IN ('ASIGNADA', 'E. CLIENTE')`; mensajes individuales "no está asignada ni marcada como Entregada por el mensajero". Down = texto exacto de la 001 (que es el texto de producción). SHA-256 (DbMigrator): `851cc51b16465453e2d9103d9341fdc0b5a8609c6d917ac5656525b2c8c29e7a`.
- `Home_A_F_D_Asignacion.js`: mensaje "Delivery no tiene facturas asignadas ni entregadas." y guarda individual temporal (348-352).
- README: v2.1.3, 46 pruebas.

## Tests
`Test_Recepcion008_*` (5). Antes del parche 44/2 fallidos; con el parche **46/46**. DbMigrator validate: 8 OK. Verificado por el orquestador.

## Revisión
- QA: RECHAZADO vuelta 1 (guarda JS individual) → APROBADO vuelta 2.
- Code-reviewer: APROBADO, 0 bloqueantes.
- **M1 (preexistente, ahora más expuesto):** `sp_Factura_Delivery_Recibir_Masivo` marca RECIBIDA aunque el monto no cubra el pendiente (asigna 0 a las que no alcanzan); el CN solo exige monto > 0. Con la 008 alcanza a facturas no entregadas. → [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes]] Tarea 7.
- **m1 (preexistente):** el total usa `F.PAGO<F.TOTAL` y el cursor `F.TOTAL>(PAGO+EFECTIVO+TRANSFERENCIA)` → Pendientes Tarea 7.
- `sp_Factura_Delivery_Asignacion_Buscar_NFactura` no filtra estado: no requiere cambio.

## Pendiente de verificación
Smoke en staging: "Recibir Todas" y recepción individual de una factura ASIGNADA.
