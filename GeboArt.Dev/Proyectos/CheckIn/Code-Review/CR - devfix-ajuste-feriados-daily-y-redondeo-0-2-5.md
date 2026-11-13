---
tags: [checkin, code-review]
---
# CR — Devfix v0.2.5 ajuste de feriados, DAILY y redondeo
Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - ajuste-feriados-daily-y-redondeo-0-2-5|Fix]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-ajuste-feriados-daily-y-redondeo-0-2-5|QA]]

## Ronda 1 (2026-11-12): APROBADO (0 bloqueantes, 2 menores)
Verificación: vitest 139 archivos y 2 156 tests en verde (2 omitidos); test:flight 5/5; tsc exit 0; eslint 0 errores y 29 avisos preexistentes. Arts. 192, 193, 201, 203, 204 y 205 contrastados con el PDF del dueño.
- (a) Reversión de I-5: hours.ts, payroll-engine.ts, reports-engine.ts y period-hours.ts coinciden con la 0.2.3 más `holidayTailHours` de I-4; sin restos de `holidayExtra`, `holidayExtraNight`, `extraNightHours` ni `roundTo`. H5-1 restituido (paridad DAILY/HOURLY/asalariados). I-4 se mantiene.
- (b) I-7: `covered = ordByDay - ord` solo cuenta horas extra por tope semanal dentro de la jornada; solo DAILY (nómina y `buildHoursReport`); el feriado no genera horas cubiertas; sin montos negativos.
- (c) Redondeo: entrada y fin de descanso bajan, salida e inicio de descanso suben; la guarda `lastEnd` evita doble conteo; barrido 0/5/10/15 con segundos; la tardanza solo informa; UI actualizada.
- (d) `saveAdjustmentAction` filtra por `companyId`; `fixedOvertimeAmounts` y `fixedHolidayBaseAmount` salen del item guardado. Regresiones B-1, I-1, I-2, B-2, H5-1, I-4 e I-NP-1..6 en verde.
- Menores: **M-1** `round2` (hours.ts:175) puede quitar hasta 0.005 h (18 s) por categoría (menos de RD$0.50 a VHN 100); solución en la 3A: calcular desde minutos exactos o `Math.ceil(n*100 - 1e-9)/100`; anotar en la auditoría de no penalización. **M-2** Pendientes.md con líneas contradictorias (resuelto por el orquestador).
- **Auditoría de no penalización (I-NP-7): redondeo CONFORME** (nunca resta tiempo por debajo del minuto; los minutos de más, hasta `roundingMin - 1`, favorecen al colaborador y son opción del empleador; el dueño puede dejarlo en 0). Salvedad: precisión sub-minuto de M-1.
- Riesgo residual: el dictamen de apoyo no está firmado por un abogado colegiado (70 frente a 270 en I-7; tarifa plana del feriado).
**APROBADO.** Nada impide el commit de la 0.2.5.
