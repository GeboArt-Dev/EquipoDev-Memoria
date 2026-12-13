---
tags: [smart-logic-solutions, review]
---
# Review - Rediseno mensajes de coordinacion v3 (issue #162)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] | ADR 014 | Dev: [[Dev/Dev - Rediseno mensajes de coordinacion v3 backend]]

Veredicto del code-reviewer: **LISTO PARA MERGE**. 0 bloqueantes, 0 mayores, 5 menores.

| # | Menor | Resolución |
|---|-------|-----------|
| 1 | `AvisoPago.Secuencia` era `long`; el ADR 5.1 la define como texto | Ahora `string` (ticks con cultura invariante) en el DTO, en `AvisoPagoMensajero` y en `Pago_Confirmar`. `Mensajero_Pago.js` ya compara por longitud y texto (sin perder precisión); pruebas C# y JS ajustadas. |
| 2 | Contratos con nombres distintos a los del ADR | Nota "Ajustes de implementación" en el ADR 014 con los nombres reales (`Pagos_Por_Confirmar`, `Pago_Confirmar` sin `confirmadoUtc`, `Tiempo_Real_Token` con `expiraEl`). |
| 3 | Columnas de `SLS_WA_PAGO_CONFIRMACION` admiten NULL | Documentado en el ADR (el SP garantiza valor); la migración 037 no se toca porque ya se aplicó en una base local. |
| 4 | `_acuseV3` como campo de instancia en `ProcesadorComprobantes` | Ahora es variable local y parámetro (`ProcesarFichaAsync` → `GuardarAsync` → `AcuseAsync`); sin estado compartido entre lotes. |
| 5 | `Pago_Confirmar(int codigoId)` sin validación de ausencia | `int? codigoId`; si falta responde `{success:false, codigo:"VALIDACION"}` sin tocar la base; prueba nueva `PC3 validacion`. |

Verificación tras los ajustes: MSBuild Debug 0 errores; C# 2339 aprobadas, 0 fallidas; node 688 aprobadas, 0 fallidas.
