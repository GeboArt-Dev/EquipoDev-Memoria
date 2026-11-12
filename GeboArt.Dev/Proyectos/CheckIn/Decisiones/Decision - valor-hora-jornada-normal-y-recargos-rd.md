---
tipo: decision
proyecto: CheckIn
fecha: 2026-11-11
autor: dueño (redactado por el orquestador)
tags: [checkin, decision, nomina, legal]
---
# Decisión: valor hora, jornada normal por colaborador y recargos (RD)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] (H-13, H-14, P-ADR-13 y P-ADR-14, §9.4.2 y §9.4.5)

## Decisiones del dueño (2026-11-11)
- **P-ADR-14 autorizado:** devfix 0.2.3 para H-13 y H-14 ya, por el flujo dev → QA → CR.
- **P-ADR-13 resuelto: la jornada normal NO es fija en 8 h.** El Art. 34 del Reglamento 258-93 divide el salario diario "entre el número de horas de la jornada normal".

## Fundamento aportado por el dueño
- **Art. 147 CT:** la jornada normal es la que fija el contrato, con un tope de 8 h/día y 44 h/semana. El tope es un máximo, no un estándar. Un contrato de 4, 6 o 7 h/día tiene esa jornada normal.
- **Art. 148 CT:** en labores peligrosas o insalubres, máximo 6 h/día y 36 h/semana, **sin reducción de salario** (divisor 6).
- **Art. 247 CT:** menores de 16 años, máximo 6 h/día.
- **Art. 150 CT y Resolución 04/93:** en labores intermitentes o de sola presencia (guardianes, serenos, porteros, conserjes), hasta 10 h/día y 60 h/semana.

## Reglas para el motor
**Paso 1, Valor de la Hora Normal (VHN), Art. 34 del Regl. 258-93.** `H_jornada` es la jornada diaria normal pactada del colaborador.
| Modalidad | Salario diario | VHN |
|---|---|---|
| Mensual | S / 23.83 | S / (23.83 × H_jornada) |
| Quincenal | S / 11.91 | S / (11.91 × H_jornada) |
| Semanal | S / 5.5 | S / (5.5 × H_jornada) |
| Diario | S | S / H_jornada |
`H_jornada > 0` es obligatorio.

**Paso 2, recargos.**
| Concepto | Base | Multiplicador sobre el VHN |
|---|---|---|
| Hora ordinaria | Art. 34 Regl. | 1.00 |
| Hora nocturna ordinaria (21:00–07:00) | Art. 204 CT | 1.15 (es decir, un plus del 15 % sobre la hora ya pagada) |
| Hora extra hasta 68 h semanales | Art. 203.1 CT | 1.35 |
| Hora extra nocturna hasta 68 h | Arts. 203 y 204 | 1.35 × 1.15 = 1.5525 |
| Hora extra por encima de 68 h semanales | Art. 203.2 CT | 2.00 |
| Hora extra nocturna por encima de 68 h | Arts. 203 y 204 | 2.00 × 1.15 = 2.30 |
| Feriado o descanso semanal (sin compensatorio) | Arts. 164 y 205 CT | 2.00 (nocturna: 2.30) |

**Algoritmo:**
- El corte de horas extra es **por semana laborada**: el contador de las 68 h se reinicia cada semana, aunque la nómina sea quincenal o mensual.
- Las horas ordinarias de la semana llegan hasta el `tope_semanal_ordinario` del colaborador (44 h a jornada completa; 36 h en labores insalubres). A partir de ahí son extra al 35 % hasta las 68 h acumuladas, y al 100 % desde ahí.
- Las horas entre las 21:00 y las 07:00 (hora local) se marcan como nocturnas. Un intervalo que cruza las 21:00 o las 07:00 se parte en dos tramos, diurno y nocturno.
- Las horas en feriado o descanso se pagan con su multiplicador y no entran en el conteo ordinario/extra (según el pseudocódigo del dueño).

**Datos por colaborador:**
- `modalidad_pago` (ya existe como `SalaryType`).
- `horas_jornada_diaria`: decimal, por ejemplo 8, 6, 4 o 10.
- `tope_semanal_ordinario`: decimal, por ejemplo 44 o 36.

## Aclaraciones del dueño, 2.ª respuesta (2026-11-11) — VINCULANTES
**1. Exceso diario sin superar el tope semanal: SÍ son horas extra** (Arts. 147, 156 y 203.1 CT). Ejemplo: 12 h el lunes con jornada de 8 h y 40 h en la semana da **4 h extra el lunes**, aunque no se pasen las 44 h.
- **Algoritmo, en dos capas y sin doble conteo:**
  1. **Diaria:** ordinarias del día = min(horas del día, `horas_jornada_diaria`). El exceso del día es extra.
  2. **Semanal:** se van sumando las ordinarias de la semana. Las que superan el `tope_semanal_ordinario` pasan a ser extra.
  3. **Escala de 68 h:** se mide con el total trabajado acumulado en la semana (ordinarias + extra). Las extra hasta la hora 68 se pagan al 35 %; desde la 68, al 100 %.
  Una hora es extra por la capa diaria **o** por la semanal, y nunca se cuenta dos veces.
- **Excepción, no modelada en el 0.2.3:** el acuerdo expreso de jornada corrida (Art. 157: hasta 9 h en industria o 10 h en comercio sin extra) o la distribución autorizada por Trabajo (Art. 162). Por defecto no se aplica. Queda como pendiente un campo por contrato en la 3A.

**2. Tiempo parcial: confirmado.** La jornada normal es la del contrato (Art. 147). Toda hora por encima del tope pactado es extra al 35 % (Arts. 156 y 203.1). En RD no existen las "horas complementarias" a tarifa ordinaria.

**3. Descanso semanal: alerta a Gestión Humana, sin pago automático.**
- **Regla supletoria (Art. 163):** si no hay pacto, el descanso de 36 h va del sábado a las 12:00 m. hasta el final del domingo.
- **Art. 164:** si el trabajador labora en su descanso, elige entre el salario con el 100 % de aumento o un descanso compensatorio la semana siguiente. El sistema no puede saber cuál eligió ni si el descanso es rotativo.
- **Comportamiento del 0.2.3:**
  - No se aplica automáticamente el recargo de descanso.
  - Se genera una **alerta o pendiente para Gestión Humana** cuando hay horas trabajadas en la franja supletoria (sábado 12:00 a domingo 24:00, hora local) o en el día de descanso, si el modelo lo conoce.
  - Esas horas se pagan como ordinarias o extra según las capas anteriores, hasta que Gestión Humana decida.
  - Los **feriados** sí llevan el ×2.00 automático.

**Valor por defecto de los existentes:** 8 h diarias y 44 h semanales.

## Aclaraciones del dueño, 3.ª respuesta (2026-11-11) — VINCULANTES
1. **Semana a caballo de dos periodos: APROBADO.** La semana se calcula completa (capas diaria y semanal, escala de 68 h), y cada periodo paga solo las horas que caen dentro de él. Así no hay doble pago ni horas perdidas.
2. **Turno que cruza la medianoche: APROBADO.** Para la capa diaria cuenta como una sola jornada, la del día en que empezó. El feriado se determina por el día calendario de cada tramo. El dueño considera ambos criterios conformes con la Ley 16-92.
3. **Modalidad "Diario": añadir.** El `SalaryType` debe incluir la modalidad diaria (salario diario = S; VHN = S / H_jornada), como indica la tabla del Paso 1.

## Instrucción del dueño (2026-11-11): el Código de Trabajo es la fuente legal obligatoria
Toda regla de negocio se contrasta con el Código de Trabajo y el Reglamento 258-93 (PDF del dueño, `C:\Users\geboa\Downloads\codigo_de_trabajo.pdf`). No se inventan reglas.

### Contraste del criterio de días laborados para la modalidad DAILY (propuesto por dev en la ronda 3)
| Criterio de dev | Base legal | Resultado |
|---|---|---|
| Un día con marcaje paga el jornal completo aunque tenga pocas horas | Art. 193 (salario convenido); más favorable al trabajador | Conforme |
| Un día sin marcaje no se paga | Art. 192 (el salario retribuye el trabajo realizado) | Conforme como regla general. **Excepción:** las licencias retribuidas del Art. 54 (matrimonio 5 días, fallecimiento 3, alumbramiento 2) se pagan. Pendiente para Novedades (3A). |
| **El feriado no trabajado no se paga** | **Art. 165: los días no laborables por ley "son de descanso remunerado para el trabajador, salvo que coincidan con el día de descanso semanal"** | **VIOLA LA LEY. Hay que corregirlo.** |

**Regla corregida:**
- **DAILY:** el feriado que cae dentro del periodo, mientras el contrato está vigente, se paga como un jornal (S), aunque no se trabaje. Solo se exceptúa si coincide con el descanso semanal. Sin pacto, el descanso es el supletorio del Art. 163: desde el sábado a mediodía, es decir, el domingo.
  - Un feriado en sábado se paga completo, porque solo coincide en parte con el descanso. Ante la duda se aplica el principio VIII (lo más favorable al trabajador).
  - Si además se trabaja el feriado, se aplica el Art. 205 (×2.00), sin pagar dos veces la base.
- **HOURLY:** el Art. 165 también aplica. El feriado no trabajado se paga como un salario diario = VHN × jornada normal (Reglamento, Art. 32 a), con la misma excepción del descanso semanal.
- **MONTHLY, BIWEEKLY y WEEKLY:** el salario fijo ya incluye el feriado; no hay que cambiar nada.
