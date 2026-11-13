---
tags: [checkin, code-review]
---
# CR — Devfix v0.2.4 feriados I-4 e I-5
Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - feriados-i4-i5|Fix]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-feriados-i4-i5|QA]]

## Ronda 1 (2026-11-12)
**Veredicto: APROBADO** (0 bloqueantes, 2 importantes, 3 menores).
- Verificación: vitest 136 archivos y 2 113 tests en verde (2 omitidos); test:flight 5 en verde; tsc sin errores; eslint 0 errores y 29 avisos preexistentes. Arts. 163-165 y 203-205 CT contrastados con el PDF del dueño.
- I-4 cerrado: `holidayRestHours = max(jornada - cola, 0)`, continuo, sin doble base; contrato inclusive, domingo excluido y turno propio excluido; periodo que empieza en feriado A + B = un solo periodo. I-5 cerrado: el feriado consume jornada, tope y escala; recargos 2.35, 2.7025 y 3.00 / 3.45; `holidayExtra` evita el doble conteo. `saveAdjustmentAction` deriva `fixedHolidayBaseAmount` de `regularAmount` y conserva los items antiguos. companyId correcto. Sin regresión en B-1, I-1, I-2 ni B-2; H5-1 sustituido.
- Importantes: **I-6** lectura multiplicativa del Art. 205 (1.35 × 2 = 2.70; nocturna 3.105; sobre 68 h 4.00) frente a la suma aplicada (2.35); la Obs. 1 del QA ("lectura más favorable") es inexacta; decidir con el principio VIII (`calculateHolidayPay`, payroll-engine.ts:86-98). **I-7** DAILY con exceso semanal paga la base dos veces (VHN 100, sábado: DAILY 1 340 frente a HOURLY 940); preexistente, más frecuente con I-5.
- Menores: **I-NP-7** `roundTo` al más cercano (salida 17:02 pierde 2 min; propuesta: entrada floor, salida ceil, o sin redondeo) → auditoría 3A; **M-5 y M-7** volante sin el resto I-4 ni los feriados remunerados; columnas del reporte no suman `totalHours` (documentado).
**APROBADO.** Nada impide el commit (incluir `src/lib/domain/holiday-i4-i5.test.ts` y `tests/qa-devfix-024.test.ts`, sin seguimiento). Pendiente: I-6 e I-7 con el dueño; Recalcular los periodos abiertos.
