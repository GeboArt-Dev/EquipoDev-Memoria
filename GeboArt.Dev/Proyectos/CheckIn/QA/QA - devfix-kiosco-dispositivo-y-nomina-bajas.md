---
tags: [checkin, qa]
---
# QA - devfix-kiosco-dispositivo-y-nomina-bajas (v0.2.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - kiosco-dispositivo-y-nomina-bajas]]. Origen: ADR 020 §0.1 (H-4, H-5, H-6).

Tests nuevos: `tests/qa-devfix-021.test.ts` (11 tests; rutas reales, JWT real, `verifyKioskDevice` real contra inventario en memoria, `where` de nómina evaluado contra datos).

## Ejecución
- Suite completa: 117 archivos, 1778 tests, todo en verde (base del dev 116/1767; +1 archivo, +11 tests QA).
- `tsc --noEmit`: 0 errores. `eslint .`: 0 errores, 29 warnings (preexistentes).

## Verificación
| Criterio | Test | Resultado |
|---|---|---|
| H-5a Device REVOKED/SUSPENDED: punch y session 401/inactivo, cookie borrada, sin marcaje | qa-devfix-021 H-5(a) | OK |
| H-5a /kiosk con Device revocado/suspendido vuelve a KioskActivationView; ACTIVE muestra terminal | H-5(a) x2 | OK |
| H-5b JWT sin deviceId rechazado (JWT real firmado) | H-5(b) | OK |
| H-5c deviceId de otra empresa / otra sucursal / tipo no KIOSK = INVALID (helper y punch) | H-5(c) | OK |
| H-5d activate crea Device; pair incluye device.id (respuesta y sesión) | qa-kiosk-api (activate) + H-5(d) | OK |
| H-5e Multi-tenant: where `{id, companyId, branchId, type:KIOSK}` | H-5(e) | OK |
| H-6a Inactivo+PIN malo == inexistente == activo+PIN malo (status 401 y cuerpo idénticos); 3 fallos de inactivo => 429 | H-6(a) | OK |
| H-6b Inactivo+PIN correcto => 403 EMPLOYEE_INACTIVE, sin marcaje | H-6(b) | OK |
| H-6c Timing residual | H-6(c) (medición) | OK (hallazgo) |
| H-4a Inactivo con APPROVED en el periodo aparece en creación y recálculo | H-4 creación/recálculo | OK |
| H-4a Badge `requiresManualAdjustment` | Revisión de código (`payroll-queries.ts` `!active`; `period-detail-view.tsx` 368 y 503); sin test de render | OK parcial, ver hallazgo B |
| H-4b Inactivo sin marcajes / solo PENDING / fuera de rango no aparece | H-4 creación | OK |
| H-4c Activos sin cambio de importes (item idéntico con y sin inactivos) | H-4 creación | OK |
| H-4d Sin prorrateo: inactivo con mismas horas y salario = importes del activo | H-4 creación | OK |

## Invariante legal (Arts. 42, 132, 201 CT RD)
El diff del devfix no añade lógica de multas ni descuentos por tardanza/falta (búsqueda de late/deduct/tard/multa en líneas añadidas: solo fixtures de test). Cumple.

## Hallazgos (no bloquean)
- **A (Baja, timing residual H-6c):** código inexistente responde en ~0,2 ms; PIN incorrecto en ~37 ms (hash). Permite enumerar códigos por tiempo, mitigado por rate limit de 3 intentos/60 s por `branchId:code` y por requerir sesión de quiosco válida. Recomendación: hash ficticio constante cuando no existe el colaborador.
- **B (Baja):** el badge de ajuste manual no tiene test de render; solo verificado por lectura.
- **C (Baja, ya documentado por dev):** `activate` crea un Device por activación y la desvinculación local no lo revoca; todos los quioscos deben re-emparejarse una vez.
- **D (Media, preexistente, fuera de alcance, para el dueño): LATE_DEDUCTION viola la invariante legal.** `src/app/admin/nomina/actions.ts` 194-210 (propone LATE_DEDUCTION), 419-421 y 679-681 (suma los aprobados a deducciones); `src/lib/domain/payroll-engine.ts` 96-100 (`calculateLateDeduction`) y 406-408 (descuento automático por `lateMinutes` si `approvedLateDeduction` es undefined). Las rutas de creación/recálculo pasan 0 explícito, pero la aprobación manual sí descuenta. Requiere decisión del dueño; no bloquea este fix.

## Bugs
Ninguno en el alcance del devfix.

## Veredicto: **APROBADO**
