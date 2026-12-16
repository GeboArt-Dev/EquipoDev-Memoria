---
tags: [smart-logic-solutions, fix]
---
# Fix - Facturas ya pagadas con pago parcial (issue 294, v2.32.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Causa raíz
En el resumen de la liquidación (Nueva Liquidación › Resumida y reimpresión de una guardada) la fila «Facturas ya pagadas — Cobradas directamente por la empresa» usaba dos reglas distintas:
- Cantidad: solo órdenes pagadas completas (`FD.TOTAL <= FD.PAGO`).
- Monto: `SUM(FD.PAGO)` de todas las órdenes, incluidos los pagos parciales por adelantado.
Caso real en development: GERIS KIDS, 4 órdenes a domicilio, GE-D19681 con total 1,800 y pago 1,500 mostraba cantidad 0 y monto RD$ 1,500. El dinero (`TOTAL_RECOLECTADO`, `TOTAL_ENTREGAR`) estaba bien; solo la cantidad confundía.

## Decisión del dueño
La cantidad cuenta toda orden con algún pago previo (`PAGO > 0`), igual que el monto. Los envíos nacionales siguen contando como hoy (siempre pagados). No cambian el monto, `TOTAL_RECOLECTADO`, `TOTAL_ENTREGAR` ni la marca por fila Pagada/RECOLECTAR (`CONCEPTO` y `FACTURA_PAGADA` siguen significando factura pagada completa).

## Cambio
- Migración nueva 063 (up y down; la 062 no se edita), solo `CREATE OR ALTER` de 3 procedimientos copiados de la 062:
  - `sp_Entrega_Domicilio_Liquidacion_Resumida`: `@Del_Pagadas` cuenta `ISNULL(FD.PAGO,0) > 0`.
  - `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` y `sp_Entrega_Liquidacion_Lista_Imprimir`: columna nueva al final `CON_PAGO_PREVIO` (BIT; domicilio = PAGO > 0, nacionales = 1).
  - `sp_Entrega_Liquidacion_Obtener` y `sp_Entrega_Domicilio_Liquidacion_Detallada` revisados: no cuentan pagadas, sin cambio.
  - Down: restaura textualmente las definiciones de la 062 (copias `Tests/Referencias/*.pre063.sql`).
- Entidad `Entrega_Domicilio_Liquidacion_Lista.CON_PAGO_PREVIO` como `bool?` (null si la base aún no tiene la 063; Dapper mapea por nombre, sin cambios en CapaDatos).
- JS: `LiquidacionResumenRender.contarConPagoPrevio(filas)` (null si ninguna fila trae la columna). La reimpresión (`Entrega_Liquidacion.js`) y el respaldo de Registrar (`conteosLista.pagadas`) lo usan; sin la columna conservan el conteo anterior.
- Novedades: nota 2.32.1 (Corregido, Interno) en `Notas_Version.js`, clave `2026-12-v2321` de Interno en `Tutor.js`, README. `VERSION` y `AppVersion` los sube el CI con el commit fix.

## Archivos
- `mssql_database/Migrations/063_facturas_pagadas_pago_parcial.up.sql` y `.down.sql`
- `mssql_database/tests/063_facturas_pagadas_pago_parcial_casos.sql`
- `Tests/Referencias/sp_Entrega_Domicilio_Liquidacion_Resumida.pre063.sql`, `..._Resumida_Lista.pre063.sql`, `sp_Entrega_Liquidacion_Lista_Imprimir.pre063.sql`
- `Tests/PagoAplicado/Integracion/migracion_063.ps1`
- `Tests/Liquidacion/facturas-pagadas-pago-parcial.test.js`
- `CapaEntidad/Entrega_Domicilio_Liquidacion_Lista.cs`
- `CapaPresentacionAdmin/Js/Entrega_Liquidacion/Liquidacion_Resumen_Render.js`, `Entrega_Liquidacion.js`, `Entrega_Liquidacion_Registrar.js`
- `CapaPresentacionAdmin/Js/Notas_Version.js`, `Js/Tutor.js`, `README.md`

## Pruebas
- SQL en LocalDB (copia de una base con la 062): 6 casos P-01 a P-06 en verde (parcial cuenta, sin pago no cuenta, completa cuenta, monto 2000 / recolectado 2000 / entregar 1600 sin cambios, `CONCEPTO` y `FACTURA_PAGADA` sin cambios, columna al final).
- `migracion_063.ps1`: 8 de 8 (up, up repetido, casos, down, restauración textual de los 3 procedimientos, down repetido, up de nuevo).
- JS: `node --test` con las carpetas del CI = 1330 en verde (11 nuevas).
- C#: compilación Debug sin errores y `WhatsAppUnitTests.exe` = 3293 aprobados, 0 fallidos. `DbMigrator validate` lista la 063.
- Pendiente para el dueño: despliegue a development y prueba en navegador con GERIS KIDS (esperado: cantidad 1).
