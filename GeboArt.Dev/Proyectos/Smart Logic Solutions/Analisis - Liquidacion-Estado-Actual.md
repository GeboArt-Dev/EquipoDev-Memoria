---
tipo: analisis
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-12-03
fuente: repo rama development (commit 76bc209, v2.1.1)
tags: [sls, analisis, liquidacion]
---

# Análisis: cómo funciona hoy la Liquidación (estado actual)

[[SLS|← Índice SLS]] · Relacionado: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes]] (Issue #14), [[Auditoria-Produccion-Codigo|Auditoría Producción-Código]]

> Basado en el código de `development`. Producción tiene drift documentado en los JS de liquidación; no garantiza el comportamiento en producción. SPs leídos del volcado `mssql_database\Store Procedure\` (base `db_aa1fe7_slstest`) y de `migrations\001_cambios_core.up.sql` (= `docs\paquete\SQL_01_cambios.sql`).
> [V] = verificado en código · [I] = inferencia.

## 1. Dos procesos distintos
- **A) Liquidación a EMPRESAS** (módulo `Entrega_Liquidacion`, menú "Liquidación"): SLS cobra al cliente final y entrega a la empresa lo recolectado menos costos de envío. Por empresa + fecha de corte (todo lo pendiente con `FECHA <= corte`). Incluye domicilio (`FACTURA_DELIVERY`, asignación `RECIBIDA`) y nacionales (`FACTURA_ENVIOS`, `E. TERMINAL`/`RECIBIDA`). Luego se factura (NCF) a la empresa por el monto de envíos.
- **B) Pago a MENSAJEROS** (`ReportesController`, "Pago Mensajeros" / "Pago M. Reporte"): tarifa por entrega recibida menos ISR. Independiente de A.

## 2. Flujo A (empresas)
Vista `Entrega_Liquidacion.cshtml` → `Entrega_LiquidacionController` → `CN_Entrega_Liquidacion` / `CN_Entrega_Domicilio_Liquidacion` → `CD_*` → SPs.
1. **Generar** (`Entrega_Liquidacion_Registrar.js:73`): 3 AJAX en paralelo → `sp_Entrega_Domicilio_Liquidacion_Resumida`, `_Resumida_Lista` (**escribe**: reserva filas con `CP_LIQUIDACION='dd/mm/yyyy-<EMPRESA_ID>'`), `_Detallada`.
2. **Imprimir borrador**: re-llama `_Resumida_Lista` (re-marca CP) e imprime "BORRADOR".
3. **Imprimir y guardar** → `Entrega_Liquidacion_Insertar`: el CN recalcula Resumida y rechaza si algún total difiere > 0.01; `sp_Entrega_Liquidacion_Insertar` en transacción inserta cabecera (`ESTADO_FACTURACION='PENDIENTE'`) y pone `NLIQUIDACION` en las facturas reservadas.
4. **Historial**: `sp_Entrega_Liquidacion_Consultar` (totales de tarjetas sumados en JS, excluyen ANULADA).
5. **Anular**: `sp_Entrega_Liquidacion_Anular`, solo si PENDIENTE.
6. **Facturar**: formulario de factura con `ID_LIQUIDACION` → `sp_Factura_Insertar` marca la liquidación FACTURADO y `NFACTURA_SLS` en las facturas.

## 3. Reglas de cálculo (todo en SP)
Filtro: empresa, `FECHA <= corte`, sin `NLIQUIDACION`, sin `NFACTURA_SLS`.
- `TOTAL = Σ FD.TOTAL` (solo domicilio)
- `PAGO = Σ FD.PAGO` (ya pagado a la empresa / anticipado)
- `TOTAL_RECOLECTADO = TOTAL − PAGO`
- `ENVIO_DOMICILIO = REDUCIR_ENVIO ? Σ FD.ENVIO : 0`
- `ENVIO_NACIONAL = REDUCIR_ENVIO && FACTURA_ENVIOS ? Σ FE.ENVIO : 0`
- `TOTAL_ENTREGAR = REDUCIR_ENVIO ? RECOLECTADO − ENV_DOM − ENV_NAC : RECOLECTADO`
- Sin comisiones/porcentajes. El ENVIO de domicilio viene de `EMPRESAS.COSTO_EMPRESA`; el nacional es fijo por empresa `EMPRESAS.COSTO_ENVIO_NACIONAL` (default 350, migración 001).
- Checkboxes en pantalla (marcados por defecto): "Reducir Envios" (`REDUCIR_ENVIO`) y "Envios Nacional" (`FACTURA_ENVIOS`).

## 4. Ciclo de vida
Cabecera `ENTREGA_LIQUIDACION`: PENDIENTE → FACTURADO | ANULADA.
Factura: libre → reservada (`CP_LIQUIDACION`) → liquidada (`NLIQUIDACION`) → facturada por SLS (`NFACTURA_SLS`) → pagada a empresa (`PAGO_EMPRESAS`, `FECHA_PAGO_SLS`).
Doble envío secuencial falla (cantidad real 0). [I] Dos envíos concurrentes podrían pasar (lecturas `NOLOCK` fuera de la transacción, sin índice único).

## 5. Pago a mensajeros (B)
`sp_Reporte_Pago_Delivery`: asignaciones `RECIBIDA`/`DELIVERY` sin `PAGO_DELIVERY` en rango → `Subtotal = Σ cant × EMPRESAS.MONTO_DELIVERY`; `ISR = Subtotal × CONFIGURACION.ISR/100`; `Neto = FLOOR(Subtotal − ISR)`. Pagar = `sp_DELIVERY_PAGO_Insertar` + `sp_Marcar_Pago_Delivery` (2 llamadas sin transacción común; montos llegan del cliente sin recálculo; marcado incluye `E. TERMINAL`, más amplio que el reporte).
[I] Margen SLS por entrega ≈ `COSTO_EMPRESA − MONTO_DELIVERY`.

## 6. Issue #14 (zona especial)
`sp_SLS_Liquidacion_Calcular_Zona_Especial` **no existe**. `ZONA` es solo texto (`VARCHAR(60)`) en `FACTURA_DELIVERY`/`FACTURA_ENVIOS`; no participa en ningún cálculo. `DELIVERY.DIA_PAGO` (0/1) existe pero no se usa en cálculos.

## 7. Riesgos detectados
1. [V] Filtro historial "Facturadas" roto: combo envía `FACTURADA`, BD guarda `FACTURADO` (lista vacía).
2. [V+I] "Reducir Envios" OFF + "Envios Nacional" ON → Resumida cuenta nacionales pero Lista no los reserva → Insertar falla "montos cambiaron".
3. [V] Reservas `CP_LIQUIDACION` frágiles: escritas por una consulta, sobrescritas por otro "Generar", nunca limpiadas.
4. [I] `CP_LIQUIDACION nchar(15)`: con `EMPRESA_ID` ≥ 5 dígitos se trunca/falla; la variante `-F` de `sp_Factura_Insertar` falla desde 4 dígitos.
5. [V] SP Insertar solo valida cantidad, TOTAL y TOTAL_NETO; demás montos guardados vienen del cliente.
6. [V] Sin bloqueo de concurrencia.
7. [V] `sp_Factura_Insertar` no valida estado de la liquidación (se podría facturar ANULADA/re-facturar vía API).
8. [V] Anular pone montos a 0, ignora `@USUARIO_ID`, sin `LOG_EVENTOS`.
9. [V] **Sin control de permisos en servidor**: `Entrega_LiquidacionController` y `ReportesController` solo `[ValidarSesion]`; [I] un usuario Cliente podría consultar todas las empresas o insertar/anular por URL.
10. [I] SP Resumida devuelve columnas sin alias (`COSTO_EMPRESA`, `Del_Cantidad`, `CANTIDAD_ENVIOS_NACIONALES`) → probablemente 0 en el borrador.
11. [V] Modo práctica bloquea `Resumida_Lista` → "Generar" no carga lista.
12. [V] Código muerto: `Liquidacion_Vieja.js`, ruta `principal` en `_ConfiguracionRutas.cshtml:142`, globales duplicadas en `Pago_Empresas.js`.

## Rutas clave
`CapaPresentacionAdmin\Controllers\Entrega_LiquidacionController.cs`, `CapaNegocio\CN_Entrega_Liquidacion.cs`, `CN_Entrega_Domicilio_Liquidacion.cs`, `CapaDatos\CD_Entrega_Liquidacion.cs`, `CD_Entrega_Domicilio_Liquidacion.cs`, `Js\Entrega_Liquidacion\*.js`, `mssql_database\Store Procedure\dbo.sp_Entrega_*Liquidacion*.sql`, `dbo.sp_Factura_Insertar`, `dbo.sp_Reporte_Pago_Delivery`, `ReportesController.cs`, `Js\Pago_Delivery\Pago_Delivery.js`.
