---
tags: [checkin, qa]
---
# QA - devfix 0.2.4 feriados I-4 e I-5

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - feriados-i4-i5]] · CR de origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-valor-hora-jornada-y-horas-extra-semanales]] (ronda 4) · QA previo: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-valor-hora-jornada-y-horas-extra-semanales]] · Decisión: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd]]

## Veredicto: APROBADO
Sin bugs en I-4 ni en I-5. Esperados recalculados a mano con importes propios (VHN 150 y 120; jornal 1 200, 960, 900 y 720) en `tests/qa-devfix-024.test.ts` (25 tests, independientes del dev). Sin BD, sin migración, sin commits.

## Ejecución real
| Comando | Resultado |
|---|---|
| `npx vitest run` | 136 archivos, 2 113 tests en verde (2 omitidos) |
| `npm run test:flight` | 5 en verde |
| `npx tsc --noEmit` | sin errores |
| `npx eslint .` | 0 errores, 29 avisos preexistentes |

Fuente legal contrastada con el PDF del dueño: Art. 165 (feriado de descanso remunerado salvo coincidencia con el descanso semanal), Art. 203 (extra 35 % hasta 68 h, 100 % después) y Art. 205 (servicio en día no laborable, salario aumentado en 100 %). Los textos citados en el Fix coinciden.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| I-4 cola 4 h (dom 20:00-lun 04:00): resto 8-4 h a VHN, DAILY y HOURLY; bruto 2 647.5 | I-4 cola 4 h | OK |
| I-4 favorabilidad: con cola >= sin tocar el feriado (2 467.5) | I-4 favorabilidad | OK |
| I-4 dom 22:00-lun 06:00 (cola 6 h): resto 2 h; bruto 2 715 | I-4 cola 6 h | OK |
| I-4 jornada de 6 h: resto 6-2 h; bruto 2 378.25 | I-4 jornada 6 h | OK |
| I-4 cola >= jornada: resto 0; DAILY = HOURLY = 2 989.5; MONTHLY 19 427.1 sin resto | I-4 cola mayor que jornada | OK |
| I-4 sin salto 7.9 h / 8 h (0.1, 0, 0) y jornada 6 | I-4 sin salto | OK |
| I-4 periodo que empieza en el feriado: A + B = un solo periodo (1 267.5 + 1 290 = 2 557.5) | I-4 periodos A y B | OK |
| I-4 turno propio en el feriado sin resto; domingo sin pago | I-4 turno propio / domingo | OK |
| I-5 feriado 12 h: 8 ord + 4 extra a 1.35 + 1.00; DAILY = HOURLY 3 810; mensual, quincenal, semanal | I-5 12 h | OK |
| I-5 extra nocturna de feriado 2.7025: 3 174.9 | I-5 extra nocturna | OK |
| I-5 el feriado consume el tope semanal (HOURLY 8 610) | I-5 tope semanal | OK |
| I-5 escala de 68 h con domingo feriado: 8 h a 1.35 y 4 h a 2.00; 14 460 sin doble conteo | I-5 escala de 68 h | OK |
| I-5 dom 14:00-lun 06:00: lunes extra completa | I-5 dom a lun | OK |
| buildHoursReport = nómina (DAILY y HOURLY, 2 escenarios) | buildHoursReport | OK |
| Recalcular DAILY y HOURLY con víspera: 1 800 y plus 67.5 | Recalcular | OK |
| saveAdjustmentAction conserva regularAmount y plus nocturno (DAILY, HOURLY, MONTHLY, BIWEEKLY, WEEKLY) | saveAdjustmentAction x5 | OK |
| I-NP-1/2: tardanza y falta no restan; el resto es siempre >= 0 | Invariantes I-NP | OK |
| Regresión B-1, I-1, I-2, B-2, H5-1 (H5-1 queda sustituido por I-5: 14:00-06:00 = 3 102) | `period-boundary-daily`, `qa-devfix-023-r3/r5`, `holiday-crossing`, suite completa | OK |
| Versión 0.2.4 en `package.json`, `package-lock.json` (2 sitios) y README del repo; README canónico con la sección 0.2.4 y la tabla de referencia técnica | verificación directa | OK |

## Bugs encontrados
Ninguno bloqueante.

## Observaciones (no bloquean)
1. **Ambigüedad legal para el abogado colegiado, convención 2.7025:** que el 35 % del Art. 203 y el 100 % del Art. 205 se sumen (2.35) y que el 15 % nocturno del Art. 204 se aplique sobre ese total es una interpretación. El Art. 205 aplica "por convención entre las partes". Una lectura alterna (extra 1.35 con feriado 2.00 sin sumar, o 15 % solo sobre la hora base) daría otro importe; el sistema usa la más favorable al trabajador (principio VIII).
2. **DAILY con exceso semanal (ya señalado por el dev):** el jornal paga 8 h por día laborado y las horas sobre el tope semanal cobran además 1.35, es decir, base + 1.35. HOURLY y asalariados no. Pendiente de decisión del dueño.
3. **I-NP-7 (redondeo):** `roundTo` redondea al minuto múltiplo más cercano (08:07 a 08:00 favorece; 17:02 a 17:00 perjudica 2 min). Preexistente y no tocado por esta ronda; sigue abierto para la auditoría de 3A.
4. Los periodos ya calculados no cambian hasta usar Recalcular.
