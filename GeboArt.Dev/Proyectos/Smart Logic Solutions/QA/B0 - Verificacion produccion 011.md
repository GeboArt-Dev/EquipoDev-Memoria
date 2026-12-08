---
tags: [smart-logic-solutions, qa]
fecha: 2026-12-05
estado: VERIFICADO (salvo 1 hash pendiente)
---

# B0 - Verificación de producción antes de la migración 011

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio|Smart Logic Solutions]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 004 - Anticipo en liquidacion|ADR 004 - Anticipo en liquidacion]]

Fuente: resultado de `mssql_database/tests/011_B0_verificar_produccion_sqlstudio.sql` corrido por el dueño en PRODUCCIÓN (SQL Studio) el 05/12/2026. Copia literal de las definiciones en el scratchpad de la sesión (`b0-produccion/`), no en el repo.

## Resultado

| Comprobación | Resultado |
|---|---|
| Migraciones aplicadas | 001–008. **009 y 010 NO están aplicadas en producción.** |
| `sp_Entrega_Liquidacion_Insertar` | Es la versión de la **007** (compara el neto con signo, sin `ABS(@TOTAL_NETO - ABS(`). Tiene `@REDUCIR_ENVIO` / `@FACTURA_ENVIOS`, **no** `@REDUCIR_DOMICILIO`. |
| `sp_Entrega_Liquidacion_Anular`, `_Consultar` | Idénticos byte a byte al volcado de PRUEBA (SHA-256 coincide). |
| `sp_Factura_Insertar`, `_Registrar_Pago`, `_Consultar`, `_Buscar_Codigo` | Idénticos byte a byte al volcado de PRUEBA (SHA-256 coincide). |
| `sp_Factura_Reporte_Ventas_Fiscales` | Largo 1545 = largo del volcado, pero el hash salió vacío en SQL Studio y no se entregó la consulta 11. Probablemente idéntico; **pendiente de confirmar**. Hash esperado del volcado: empieza por `03B8F34E47A4BE11`. |
| Consulta 1 (compuerta) y 12–17 | No entregadas. |

## Conclusiones

1. **La 011 no pierde nada de producción en los SP de factura, Anular ni Consultar**: su base (volcados de PRUEBA) coincide exactamente con producción. No hay que cambiar la 011 por diferencias de texto.
2. `sp_Entrega_Liquidacion_Insertar` de producción difiere del volcado de PRUEBA solo en el arreglo de la 007 (neto con signo). La 011 lo reescribe completo, así que no importa.
3. **Compuerta**: aplicada sola sobre producción, la 011 fallaría con 51100 (falta `@REDUCIR_DOMICILIO`, que trae la 010). Pero `DbMigrator up` aplica todas las pendientes en orden (009 → 010 → 011), cada una en su propia transacción, en la misma corrida; cuando la 011 corre, la 010 ya está aplicada y la compuerta pasa. 009 y 010 no tienen compuertas propias y son `CREATE OR ALTER` completos.
4. **Riesgo**: 009 y 010 (v2.2/v2.3, "No cobrar envíos" por tipo) **nunca se promovieron a producción**. La promoción de la 2.4.0 lleva tres migraciones y tres versiones de comportamiento juntas. Probar 009 → 010 → 011 encadenadas en PRUEBA desde un estado igual al de producción (008) antes de promover.

## Pendiente para el dueño

- Volver a correr la **consulta 11** (definición de `sp_Factura_Reporte_Ventas_Fiscales`) o la **consulta 3** para ver su hash.
- Correr la **consulta 1** (compuerta): en producción hoy debe dar `TIENE_REDUCIR_DOMICILIO = FALLA` (esperado, falta la 010), `NETO_CON_SIGNO_SIN_ABS = OK`, `EXISTE_INSERTAR = OK`.
- Consultas 13, 14 y 17 (datos): esperado 0 / sin filas / 0.
- En PRUEBA: `DbMigrator status` para saber si allí ya están 009 y 010.
