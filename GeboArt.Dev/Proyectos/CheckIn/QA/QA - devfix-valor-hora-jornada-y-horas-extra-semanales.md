---
tags: [checkin, qa]
---
# QA - devfix 0.2.3 valor hora por jornada y horas extra semanales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales]] · Decisión vinculante (con 2.ª respuesta): [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd]] · ADR 020 §9.4.2 (H-13, H-14).

## Veredicto: RECHAZADO
Un solo hallazgo (B-1, severidad media, arreglo de una línea). Todo lo demás cumple la Decisión del dueño con valores calculados a mano.

## Ejecución real
| Comando | Resultado |
|---|---|
| `npm test` (vitest) | 125 archivos; 124 en verde y 1 con 1 fallo (el test QA que reproduce B-1). 1 934 tests: 1 933 pasan, 1 falla. Antes de añadir el archivo QA: 124 archivos y 1 905 en verde. |
| `npm run test:flight` | 1 archivo, 3 tests en verde |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos (preexistentes, sin nuevos) |
| Migración | BD temporal `qa_tmp_023` creada y borrada por QA; `prisma migrate deploy` desde cero aplicó las 13 migraciones; `migrate diff` contra `schema.prisma`: "No difference detected". No se tocaron `checkin` ni `checkin_staging`. |

Test QA nuevo: `tests/qa-devfix-023.test.ts` (29 casos, esperados calculados a mano: VHN, capas, multiplicadores, descanso, límites locales, borde de semana, validación). Los 64 tests del dev (`overtime-weekly`, `devfix-023`, `jornada`) se revisaron y se usaron como cobertura de las acciones (crear y recalcular, alertas, formulario).

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. VHN BIWEEKLY 15 000/8 h: día 1 259.45, hora 157.43 | qa C1 (15000/11.91 = 1259.4458; /8 = 157.4307) | OK |
| 1. MONTHLY 30 000 = 157.3647; WEEKLY 5 500 = 125 | qa C1 | OK |
| 1. Jornada de 6 h: VHN mayor (209.9076) | qa C1 | OK |
| 1. Sin redondeo intermedio: 10 h al 35 % = 2 125.31 | qa C1 vía `evaluatePayrollItem` | OK |
| 1. Jornada <= 0 inválida en el motor | qa C1 (lanza RangeError) | OK |
| 2. 12 h lunes + 28 h = 40 h: 36 ord + 4 extra 35 % | qa C2 | OK |
| 2. 5 días de 10 h: 40 ord + 10 extra (no 16) | qa C2 | OK |
| 2. Semana de 70 h: 44 / 24 al 35 % / 2 al 100 % (umbral 68 sobre total) | qa C2 | OK |
| 2. Parcial 4 h/día tope 22: 24 h = 22 + 2; 6 h con jornada 4 = 4 + 2 | qa C2 | OK |
| 2. Mes de 176 h en 4 semanas de 44 h: 0 extra | qa C2 | OK |
| 3. Nocturna 1.15 y partición 21:00/07:00 (lun 18:00 a mar 08:00: 8 ord/5 noct, 6 extra/5 noct) | qa C3 | OK |
| 3. Extra nocturna 1.5525 (310.50 por 2 h a 100/h) y 2.30 (460) | qa C3 | OK |
| 3. Feriado 2.00 y 2.30 (3 h con 1 nocturna = 630) | qa C3 | OK |
| 3. Feriado fuera del conteo ordinario/extra (40 ord, 0 extra, 8 feriado) | qa C3 | OK |
| 4. Sáb 12:00 a dom 24:00: alerta `restDayWork` (8 h, 2 fechas); sáb 08-12 sin alerta; sin x2.00 | qa C4 + `devfix-023` (getPeriodAlerts) | OK |
| 5. 21:00 AST del día anterior fuera; 22:00 AST del último día dentro; turno cruzando = 2 h | qa C5 | OK |
| 5. Feriado y semana en hora local (dom 20:00-23:00 AST es extra de su semana) | qa C5 | OK |
| 5. roundingMin igual al crear y recalcular (ambos usan `employeePeriodHours` con `company.roundingMin`) | qa C5 + `devfix-023` H-14d | OK |
| 6. Semana a caballo de dos periodos: sin doble pago ni pérdida (32+12 = 44; 8+8 = 16; 70 h: 44/24/2; turno 2 h + 2 h) | qa C6 (sumas) | OK |
| 7. Rangos inclusivos 10 / 60; 10.01 y 60.01 rechazados; diaria <= semanal; alta, edición y modal (`EmployeeForm` compartido) | qa C7 + `jornada.test.tsx` | OK |
| 7. Jornada que redondea a 0 (`0.004`) debe rechazarse (H_jornada > 0 obligatorio) | qa C7 "redondea a 0" | **FALLA** |
| 8. Migración aditiva y diff vacío en BD temporal | ejecución manual descrita arriba | OK |
| 9. Sin descuentos por tardanza (`lateDeduction = 0`), sin regresiones 0.2.1/0.2.2 (1 905 tests previos en verde), pago por hora sin cambio salvo multiplicadores | suite completa + `qa-devfix-022*` | OK |

## Bugs encontrados
### B-1 (media): la validación acepta una jornada que se redondea a 0
- **Pasos:** `employeeSchema.safeParse({ ...datosValidos, dailyNormalHours: "0.004" })` (idem `weeklyOrdinaryCap: "0.004"`), o enviarlo en el formulario de alta/edición/modal.
- **Esperado:** rechazo ("debe ser mayor que 0"); la Decisión exige `H_jornada > 0`.
- **Obtenido:** pasa `.gt(0)` porque se valida antes del redondeo y luego `.transform` lo deja en `0`; se guardaría `dailyNormalHours = 0` (y la comparación diaria <= semanal también pasa con 0).
- **Impacto:** `exactHourlyRate` lanzaría RangeError con 0; `employeeJornada` lo enmascara cayendo a 8 h / 44 h en silencio, por lo que el VHN usaría una jornada distinta de la guardada.
- **Arreglo sugerido (dev):** redondear antes de validar o añadir `.refine(n => n > 0)` tras la transformación en `jornadaField` (`src/lib/admin/validation.ts`).
- **Test que lo reproduce:** `tests/qa-devfix-023.test.ts` > C7 > "jornada diaria que redondea a 0". Pasará a verde con el arreglo.

## Observaciones sin bloqueo
- La modalidad "Diario" de la tabla de la Decisión no existe en `SalaryType` (solo MONTHLY, BIWEEKLY, WEEKLY, HOURLY); `exactDailySalary` cubre HOURLY. Confirmar con el dueño si hace falta.
- Decisión de borde de semana de dev (semana entera con contexto, solo se pagan horas dentro del periodo): comprobada con sumas; sigue pendiente de confirmación del dueño.
- README del proyecto ya incluye la sección 0.2.3 del dev; QA no la modifica por estar RECHAZADO. Tras el arreglo, QA añadirá la tabla de referencia técnica si falta.
- Jornada corrida (Art. 157) y día de descanso por contrato: pendientes 3A, fuera de alcance.
