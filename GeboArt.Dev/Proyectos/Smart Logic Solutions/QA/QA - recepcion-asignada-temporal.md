---
tags: [sls, qa]
---
# QA - recepcion-asignada-temporal (migración 008, v2.1.3)

Proyecto: [[SLS|SLS]]

## Ejecución (réplica de CI `backend-iis-deploy.yml`)
- MSBuild Release de `SLS_MVC.sln`: exit 0.
- `DbMigrator.exe validate --dir mssql_database\Migrations`: exit 0, 8 migraciones válidas (008 SHA-256 851cc51b...29e7a).
- csc (Roslyn 4.1.0 de packages) del exe de tests: exit 0 (1 warning CS0219 preexistente).
- `WhatsAppUnitTests.exe`: **45 APROBADOS, 0 FALLIDOS**, exit 0 (incluye 4 `Recepción 008`).
- Limitación: los 4 tests nuevos son de texto/estructura (no ejecutan SQL; no hay conexión a BD). El comportamiento SQL se verifica por diff y traza.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| CA1 total > 0 y masivo recibe ASIGNADA y E. CLIENTE | `Recepción 008: los 5 SP aceptan ASIGNADA y E. CLIENTE` + traza | OK (SP) |
| CA2 mismo conjunto de estados en total / masivo / individuales | idem + diff 001 vs 008 | OK en SQL; **FALLA en UI individual (B1)** |
| CA3 up vs 001 solo condición de estado y mensajes | diff línea a línea (402 líneas por lado) | OK |
| CA4 estados no permitidos siguen rechazados; RECIBIDA no se re-recibe | `IN ('ASIGNADA','E. CLIENTE')` exacto; el masivo pasa la asignación a RECIBIDA | OK |
| CA5 down == 001; convenciones | `down restaura textualmente` + diff + `validate` | OK |
| JS "Recibir Todas" mensaje | `'Recibir Todas' informa 'Delivery no tiene facturas asignadas ni entregadas.'` | OK |

### CA3 detalle
`diff` entre el bloque 001 (líneas 1207-1608) y el bloque 008 up: 7 hunks, todos en líneas 36, 146, 219 (condición de estado), 250-254 y 354-359 (comentario, condición EXISTS y mensaje). Sin otro cambio.

### CA5 detalle
Bloque down desde `-- sp_Factura_Delivery_Recibir_Masivo` idéntico (diff vacío) al de 001. Up y down: BOM UTF-8, CRLF consistente con 007 (0 LF-solo), sin `USE`, 5 `CREATE OR ALTER`, 5 `GO`, terminan en `GO`.

### CA4 detalle
Filtro `DA.ESTADO IN ('ASIGNADA','E. CLIENTE')` + `TIPO='DELIVERY'` sin comodines; RECIBIDA, devueltas, LIQUIDADA, E. TERMINAL quedan fuera. Los individuales con una factura ya RECIBIDA devuelven el mensaje "no está asignada ni marcada como Entregada". Masivo y masivo pagada marcan DA.ESTADO='RECIBIDA' tras procesar, así que no se re-reciben.

### Traza de escritorio (6 ASIGNADA del 03/12/2026, rango 02/12-03/12, TIPO=DELIVERY)
- `Asignacion_Consultar_Total`: DA.ESTADO IN (...) cumple, fecha 03/12 BETWEEN 02/12 y 03/12 cumple, F.PAGO<F.TOTAL (facturas sin pagar) cumple: cantidad=6, total=SUM(F.TOTAL) > 0. El JS ya no muestra el aviso y abre el modal.
- `Recibir_Masivo`: el cursor devuelve las mismas 6 (F.TOTAL>(PAGO+EFECTIVO+TRANSFERENCIA) y mismo rango); reparte efectivo/transferencia, las pasa a RECIBIDA. OK.
- Con facturas ya pagadas (TOTAL=PAGO): `Recibir_Masivo_Pagada` las recibe con el mismo filtro de estado. OK.
- Observación (no bloqueante, preexistente de 001): total usa `F.PAGO<F.TOTAL` y masivo usa `F.TOTAL>(PAGO+EFECTIVO+TRANSFERENCIA)`; difieren solo si ya hay EFECTIVO/TRANSFERENCIA registrados sin PAGO. No se introduce en 008.

## Bugs / hallazgos
### B1 - BLOQUEANTE: la recepción individual sigue bloqueada en la UI para ASIGNADA
- Ubicación: `CapaPresentacionAdmin/Js/Home_A/Home_A_F_D_Asignacion.js:348`.
- Pasos: Asignación de delivery, escribir el NFACTURA de una factura ASIGNADA (no entregada) y procesar.
- Esperado (decisión del dueño): se abre el modal de pago / se recibe, como acepta el SP `Recibir_NFactura`.
- Obtenido: `if (String(d.ESTADO||'').trim().toUpperCase() !== 'E. CLIENTE')` muestra "no está marcada como Entregada por el mensajero" y hace `return`; el SP 008 nunca se invoca. Incoherente con "Recibir todas" y con los SP.
- Fix sugerido: aceptar `ASIGNADA` y `E. CLIENTE` en esa comparación y ajustar el texto del mensaje (y revertir junto con 009). Falta además un test que cubra esta guarda.
- Severidad: Alta (CA2 incumplido en el flujo individual; el defecto reportado "Recibir Todas" sí queda resuelto).

### H2 - Menor, informativo
- `docs/paquete/SQL_01_cambios.sql` y `SQL_06_arreglos.sql` (paquete histórico versionado) conservan el texto 'E. CLIENTE' de los 5 SP. No participan en CI ni en DbMigrator; no es defecto salvo que se reutilice ese paquete manualmente.
- `CN_Mensajero.cs:193` (FALTA_LLEVAR_DINERO), `Home_Empresas_Dashboard.js`, `Empresa_Reporte_EstadoEnvios.js`, `003_dashboard` filtran 'E. CLIENTE' como métrica/visualización de entregas, no de recepción: coherentes, sin acción.
- Los 5 SP no tienen otro consumidor con filtro de estado distinto (grep en CN, CD, controladores, JS, vistas y migraciones 002-007).

## Veredicto
(Vuelta 1) RECHAZADO - por B1 (bloqueante): corregir la guarda de `Home_A_F_D_Asignacion.js:348`, añadir test y volver a QA. El resto (008 up/down, validate, suite 45/45, Recibir Todas) está en verde.

---
## Vuelta 2 (B1 corregido)
- MSBuild Release: exit 0. `DbMigrator validate`: exit 0, 8 migraciones; 008 SHA-256 851cc51b...29e7a sin cambios.
- Suite: **46 APROBADOS, 0 FALLIDOS**, exit 0 (nuevo test `la guarda JS de recepción individual acepta ASIGNADA y E. CLIENTE`: PASS).
- B1: `Home_A_F_D_Asignacion.js:348-352` ahora rechaza solo si el estado no es 'ASIGNADA' ni 'E. CLIENTE'; mensaje "no está asignada ni marcada como Entregada por el mensajero." Traza: buscar NFACTURA ASIGNADA -> guarda pasa -> si TOTAL<=PAGO va a `Recibir_NFactura_Pagada`, si no abre el modal de pago -> `Factura_Delivery_Asignacion_Recibir_Pago_Efectivo_Transferencia` valida solo montos (sin estado) -> `Recibir_NFactura` (SP 008 acepta ASIGNADA). CORREGIDO.
- Otras guardas: controlador y CN de Buscar_NFactura no filtran por estado (solo null/vacío). Sin más comprobaciones de 'E. CLIENTE' en el flujo de recepción (grep JS/CN/CD/vistas).
- Riesgo residual no verificable sin BD (no bloqueante): `sp_Factura_Delivery_Asignacion_Buscar_NFactura` no está en las migraciones 001-008 (SP preexistente); su filtro de estado interno no se pudo inspeccionar. La existencia de la guarda JS de 001 sugiere que ya devuelve ASIGNADA. Recomendado un smoke manual: buscar una factura ASIGNADA en staging.

### Veredicto final: **APROBADO**
