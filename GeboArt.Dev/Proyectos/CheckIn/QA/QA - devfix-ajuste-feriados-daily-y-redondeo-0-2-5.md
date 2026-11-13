---
tags: [checkin, qa]
---
# QA - devfix 0.2.5 ajuste de feriados, DAILY con exceso semanal y redondeo

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - ajuste-feriados-daily-y-redondeo-0-2-5]] · QA previo: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-feriados-i4-i5]] · CR de origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - devfix-feriados-i4-i5]] · Decisión: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd]]

## Veredicto: APROBADO
Sin bugs bloqueantes ni mayores. Dos observaciones menores y una pregunta abierta al dueño (270 frente a 70). Importes propios calculados a mano (VHN 150: DAILY 1 200, HOURLY 150; MONTHLY 23 830 con VHN 125) en `tests/qa-devfix-025.test.ts` (18 tests, independientes del dev). Sin BD, sin migración, sin commits.

## Contraste con el Código de Trabajo (PDF del dueño)
Arts. 192 (salario = compensación del trabajo realizado), 193 (monto convenido), 201 (descuentos enumerados), 203 (hora o fracción, 35 % hasta 68 h, 100 % sobre 68 h), 204 (nocturna, no menor del 15 %), 205 (día no laborable, salario aumentado en 100 %): texto verificado, coincide con lo citado por el dev. Las reglas implementadas son pisos legales respetados; el redondeo direccional y la tarifa 2.00 / 2.30 no quedan por debajo de ninguno.

## Ejecución real
| Comando | Resultado |
|---|---|
| `npx vitest run` (antes de mi archivo) | 138 archivos, 2 138 pasan, 2 omitidos |
| `npx vitest run tests/qa-devfix-025.test.ts` | 18 de 18 |
| `npm run test:flight` | 5 de 5 |
| `npx tsc --noEmit` | 0 errores |
| `npx eslint` | 0 errores, 29 avisos preexistentes |
Versión 0.2.5 en `package.json`, `package-lock.json` (raíz y paquete), README del repo y README canónico (sección 0.2.5).

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| (a) Feriado a tarifa plana, sin 35 % acumulado: lun feriado 08:00-20:00 = 3 600 DAILY y HOURLY | qa-devfix-025 (a) 1 | OK |
| (a) Feriado fuera del tope semanal y la escala de 68 h (6 jornales + 8 x 150) | (a) 2 | OK |
| (a) Nocturno 2.30 y extra nocturna tras el feriado: 2 490.75 en DAILY y HOURLY | (a) 3 | OK |
| (a) H5-1: horas fuera de la jornada cobran base + recargo (DAILY = HOURLY = asalariados) | (a) 1, (d) 1 | OK |
| (a) I-4 se mantiene: resto max(8 - cola, 0) = 6 h = 900 + recargo 390 | (a) 4 | OK |
| (b) I-7: sáb 8 h tras 40 h: 7 410 = HOURLY | (b) 1 | OK |
| (b) Exceso diario no cubierto: 8 025 = HOURLY | (b) 2 | OK |
| (b) Sobre 68 h: 12 660 = HOURLY | (b) 3 | OK |
| (b) Reportes = nómina en horas clasificadas | (b) 5 | OK |
| (b) Ambigüedad 270 / 70 fijada en el comportamiento actual (70) | (b) 4 | OK |
| (c) 08:07-17:02: 15 min = 9.25 h; 10 = 9.1667; 5 = 9; 0 = exacto | (c) 1, 2, 3 | OK |
| (c) Barrido minutos (0-59) x segundos x opciones 0/5/10/15: inicio nunca sube, fin nunca baja, exceso menor que el paso | (c) 4 | OK |
| (c) Descansos: inicio sube, fin baja, sin doble conteo | (c) 5 | OK |
| (c) `workedMinutes` de turnos: 555 / 535 / 495 con descanso | (c) 6 | OK |
| (c) Tolerancia solo informativa (sin descuento ni cambio de horas) | (c) 7 | OK |
| (d) MONTHLY, BIWEEKLY y WEEKLY: mismo adicional de 2 000 | (d) 1 | OK |
| (d) saveAdjustmentAction e items guardados: reevaluación con `fixedOvertimeAmounts` y `fixedHolidayBaseAmount` conserva el bruto; flujo con BD simulada en `tests/qa-devfix-024.test.ts` | (d) 2 + suite existente | OK |
| (d) Regresión B-1, I-1, I-2, B-2, H5-1, I-4 e I-NP-1..6 | suites existentes (qa-devfix-023, 023-r5, 024, reportes) en verde | OK |

## Discrepancias y pregunta al dueño
- **270 frente a 70 (ambigüedad declarada por el dev, confirmada).** El dictamen dice "2 h extra a VHN 100 = 270 de recargo sobre 800 de jornal". Para horas fuera del jornal (exceso diario) 270 = 2 x 135 es el pago completo y lo implementado coincide (lunes de 10 h = 1 070). Para horas dentro del jornal (exceso semanal) el código paga 2 x 35 = 70; leer "270" literalmente pagaría la base dos veces (200 de más). Art. 203 exige "aumento no menor del 35 % sobre la hora normal", así que 70 cumple el piso y da paridad con HOURLY. **Pregunta:** ¿confirma que en DAILY el exceso semanal cobre solo el recargo (70), o desea el sobrepago de 270 por favorabilidad? Recomendación QA: 70, y validarlo con abogado colegiado.
- El dictamen es de apoyo (NotebookLM) sin firma de abogado colegiado; las reglas de I-5 revertido y redondeo quedan sujetas a esa validación.

## Observaciones (no bloqueantes)
| ID | Severidad | Descripción | Pasos / esperado vs obtenido |
|---|---|---|---|
| O-1 | Menor | `summarizePeriodHours` redondea las horas a 2 decimales al más cercano (`round2`), así que con regla 0 el pago puede bajar hasta 0.005 h (18 s). | HOURLY 150, 08:25-16:00 = 7.5833 h: esperado 1 137.50, obtenido 1 137.00. Preexistente al fix; afecta menos de 1 peso por categoría. Sugerir `round2` solo al mostrar. |
| O-2 | Menor | `workedMinutes` (turnos, solo presentación) trunca los segundos con `Math.floor`. | Con regla 0, 08:00:00 a 16:00:59 muestra 480 min. No afecta nómina ni reportes. |
| O-3 | Informativa | Redondeo a favor puede pagar hasta `roundingMin - 1` min más por marca (08:07-17:02 con 15 min paga 20 min más). Es la lectura adoptada; el dueño puede dejar la regla en 0. | Documentado en el Fix. |
| O-4 | Documental | Las viñetas históricas de la 0.2.4 en ambos README (I-5 y "Engine y reportes" con `extraNightHours`) conservan la regla anterior, marcada REVERTIDO. | Ya había una fila obsoleta `PeriodHours.holidayExtra` en la tabla de referencia: la reemplacé por `holidayExcess`, `overtimeCovered`, `roundDown` y `roundUp` en ambos README. |

## Bugs encontrados
Ninguno.

## Archivos escritos por QA
`tests/qa-devfix-025.test.ts` y la tabla de referencia técnica de los dos README.
