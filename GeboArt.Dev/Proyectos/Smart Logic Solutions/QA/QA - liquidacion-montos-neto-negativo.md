---
tags: [sls, qa]
---
# QA - liquidacion-montos-neto-negativo

Proyecto: [[SLS|SLS]] · Flujo /devfix · Migración `007_liquidacion_montos` · Rama `development` (sin commit)

## Ejecución (Release, comandos de `backend-iis-deploy.yml`)
| Paso | Resultado |
|---|---|
| `MSBuild SLS_MVC.sln /p:Configuration=Release` | OK (exit 0) |
| `DbMigrator.exe validate --dir mssql_database\migrations` | OK, 7 migraciones válidas (007 SHA-256 `4e24cb27...5d886c`) |
| csc de `Tests\WhatsAppUnitTests.cs` | OK (1 warning CS0219 preexistente) |
| `WhatsAppUnitTests.exe` | **41 APROBADOS, 0 FALLIDOS** (exit 0), incluidas las 4 pruebas `Liquidación 007` |

Limitación: las pruebas operan sobre el texto T-SQL; no hay ejecución contra SQL Server (prohibido conectar a bases remotas). El comportamiento de los SP se verificó por traza de escritorio.

## Verificación de criterios
| Criterio | Test / evidencia | Resultado |
|---|---|---|
| CA1 neto negativo ya no lanza error; sigue lanzando si difiere | Test_Liquidacion007_Insertar_CompararNetoConSigno; diff contra volcado: única línea de lógica cambiada `ABS(@TOTAL_NETO - ABS(@Real_Total_Entregar))` -> `ABS(@TOTAL_NETO - @Real_Total_Entregar)`; cantidad y TOTAL intactos (`> 0`) | OK |
| CA2 R✘/Nac✔ lista y reserva nacionales con mismos filtros | Test_Liquidacion007_Lista_RamaElse_...; revisión: SELECT y UPDATE de FE con E. TERMINAL/RECIBIDA, TIPO='ENVIOS', FECHA_D <= corte, sin NLIQUIDACION/NFACTURA_SLS, mismo `@CpLiquidacion_Valor`, guardados por `@FACTURA_ENVIOS = 1` | OK |
| CA3 R✔/Nac✘ y ambos✘ sin cambios salvo signo | Rama `IF @REDUCIR_ENVIO = 1` de Lista idéntica a 001 secc. 9 (diff); en ambos✘ el bloque FE no devuelve filas ni actualiza (`@FACTURA_ENVIOS=0`) | OK |
| CA4 down restaura texto previo; idempotencia; convenciones | Test_Liquidacion007_Down_Restaura...; diff: down/Insertar == volcado (idéntico); down/Lista == 001 secc. 9 (idéntico salvo el `GO` final del extracto); solo `CREATE OR ALTER`, sin tablas/datos; BOM UTF-8, CRLF y cierre `GO` como 001-006; 2 batches up y down (Test_Liquidacion007_Migraciones_...) | OK |

## Traza OXACA (recolectado 300, envío domicilio 600, 7 nacionales 2,450; d = paquetes de domicilio)
CN_Entrega_Liquidacion recalcula con Resumida y compara con signo (tolerancia 0.01); Insertar recalcula con CP_LIQUIDACION reservado por Lista.

| Combinación | Resumida (cantidad / neto) | Lista reserva | Insertar recalcula | Antes | Ahora |
|---|---|---|---|---|---|
| Reducir✔ / Nac✘ | d / 300-600 = **-300** | FD (+ FE, ver hallazgo 1) | d / -300; `ABS(-300-(-300))=0` | Falla: `ABS(-300-ABS(-300))=600` | **Guarda** |
| Reducir✘ / Nac✔ | d+7 / **+300** (envíos no se reducen) | FD y FE (nuevo) | Env_Cantidad=7 → d+7 / 300 | Falla: FE sin reservar, Insertar contaba d (descuadre de cantidad) | **Guarda** |
| Ambos✔ | d+7 / 300-600-2450 = **-2,750** | FD y FE | d+7 / -2,750 | Falla (signo) | **Guarda** |
| Ambos✘ (control) | d / 300 | FD | d / 300 | Guarda | Guarda (sin cambio) |

Control negativo (CA1): si cambia la cantidad, TOTAL o TOTAL_NETO entre Generar e Insertar, `ABS(diff) > 0` sigue disparando el RAISERROR.

## Bugs encontrados
Ninguno bloqueante.

## Hallazgos
1. (No bloqueante, preexistente, fuera de alcance) Con Reducir✔/Nac✘, Lista (rama R=1) lista y reserva también FE aunque `FACTURA_ENVIOS=0`; Insertar no los liquida y quedan con `CP_LIQUIDACION` sin consumir (se re-reservan en la siguiente generación) y aparecen en el listado impreso. CA3 pide no cambiar esa rama; sugerido como mejora posterior.
2. (Riesgo documentado, no bloqueo) El texto de `sp_Entrega_Liquidacion_Insertar` proviene del volcado de la base de prueba (`db_aa1fe7_slstest`); producción podría diferir. Verificar el SP de producción antes de promover. El `down` restaura ese mismo volcado, no necesariamente el original de producción.
3. (Informativo) Lista filtra por `FECHA_D` (columna creada en 001-006, presente en staging) mientras Resumida/Insertar usan `TRY_CONVERT(DATE, FECHA, 103)`; coinciden mientras `FECHA_D` se derive igual de `FECHA`. Preexistente.
4. (Informativo) Las pruebas son de texto; se recomienda smoke funcional en staging tras `up` con la empresa OXACA en las 3 combinaciones.

## Documentación
README actualizado: secciones "Nuevas Capacidades y Cambios" y "Referencia Técnica de Funciones y Hooks" (liquidacion-montos-neto-negativo). Versión: la fija el auto-bump de CI por Conventional Commit `fix:` (parche).

## Veredicto: **APROBADO**
