---
tags:
  - CheckIn
  - spec
tipo: spec
proyecto: CheckIn
estado: propuesto
fecha: 2026-11-18
p1_backlog: 8
modulo: "Motor de Nómina y Horas Extras (Week-Spanning Semanas Partidas)"
---

# Spec - Semanas-Partidas-Horas-Extras: Reglas de "Semanas Partidas" (Week-Spanning) en Horas Extras RD

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Backlog Maestro]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión: Valor hora y recargos RD]]

## 1. Objetivo
Garantizar el cálculo matemáticamente exacto y jurídicamente inexpugnable de las horas extraordinarias en nóminas quincenales cuando la semana laboral estándar dominicana (Lunes 00:00 a Domingo 23:59) queda dividida entre dos períodos de corte consecutivos (día 15 y fin de mes), erradicando contingencias sancionatorias del Ministerio de Trabajo (Arts. 147, 157, 158 y 203 del Código de Trabajo de la República Dominicana) y evitando la pérdida de horas extras devengadas o la doble imputación salarial `[Seguro]`. Beneficia directamente a los Colaboradores (quienes perciben sus recargos con exactitud legal sin merma por cortes de calendario) y a los Encargados de Nómina, Contralores y Oficiales de Cumplimiento Laboral `[Seguro]`.

## 2. Historias de Usuario

- **HU-01 (Evaluación de Semana Laboral como Unidad Indivisible)**: Como Analista de Nómina o Encargado de Gestión Humana, quiero que el motor de liquidación evalúe la semana laboral de Lunes a Domingo como un bloque de cómputo único e indivisible de 44 horas ordinarias, aun cuando el corte quincenal caiga a mitad de semana, para determinar con rigor legal cuándo un colaborador supera su jornada máxima y genera derecho a horas extras `[Seguro]`.
- **HU-02 (Atribución Cronológica Pro-Rata por Período de Corte Quincenal)**: Como Contador o Administrador, quiero que las horas trabajadas en una semana partida sean imputadas a la quincena correspondiente según el día calendario fáctico en que se ejecutaron, absorbiendo primero el umbral ordinario y liquidando el exceso extraordinario en el período que cronológicamente le corresponda, para no generar sobrecostos ni déficits contables entre quincenas `[Seguro]`.
- **HU-03 (Escalón Progresivo de Recargos al 35% y al 100% en Semanas Partidas)**: Como Oficial de Cumplimiento Laboral, quiero que las horas que excedan las 44 horas semanales se tasen al 35% hasta alcanzar las 68 horas acumuladas en la semana, y al 100% a partir de la hora 68, asegurando que la transición de tarifa respete la continuidad semanal a través del límite quincenal `[Seguro]`.
- **HU-04 (Tratamiento de Turnos Nocturnos y Feriados en la Frontera Quincenal)**: Como Supervisor de Operaciones o Analista de Nómina, quiero que los turnos nocturnos mixtos (21:00 a 07:00) que cruzan la medianoche del corte quincenal y los días feriados oficiales mantengan sus recargos correspondientes (plus del 15% nocturno y 100% feriado) imputados con precisión de tramo horario a la quincena respectiva `[Seguro]`.
- **HU-05 (Trazabilidad y Auditoría Detallada en Pre-Nómina y Recibo de Pago)**: Como Colaborador o Auditor de Cumplimiento, quiero visualizar en la pre-nómina y en el desglose analítico del colaborador la bitácora semanal del cómputo (horas ordinarias consumidas de la semana, horas imputadas a la quincena previa y horas devengadas en la quincena actual), para constatar la transparencia del cálculo ante cualquier inspección ministerial `[Seguro]`.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Evaluación de Semana Laboral como Unidad Indivisible

```gherkin
Escenario: Determinación indivisible del ciclo semanal en quincena que corta un Miércoles
  Dado que un colaborador tiene una jornada estándar de 8 horas diarias y un tope ordinario de 44 horas semanales (Lunes a Domingo)
  Y el período quincenal "Q1" cierra el Miércoles 15 de Octubre
  Y el período quincenal "Q2" inicia el Jueves 16 de Octubre
  Y durante dicha semana el colaborador labora la siguiente distribución de horas:
    | Día | Fecha | Período | Horas Trabajadas |
    | Lunes | 13 Oct | Q1 | 9.00 |
    | Martes | 14 Oct | Q1 | 9.00 |
    | Miércoles | 15 Oct | Q1 | 9.00 |
    | Jueves | 16 Oct | Q2 | 9.00 |
    | Viernes | 17 Oct | Q2 | 9.00 |
    | Sábado | 18 Oct | Q2 | 5.00 |
    | Domingo | 19 Oct | Q2 | 0.00 |
  Cuando el motor de nómina procesa la semana completa (Lunes 13 a Domingo 19)
  Entonces el sistema computa el total acumulado de la semana en 50.00 horas fácticas
  Y reconoce que el colaborador devengó en la semana:
    - 44.00 horas ordinarias
    - 6.00 horas extras totales (3.00 horas por exceso diario de 1h en Lunes, Martes y Miércoles; y 3.00 horas por exceso semanal y diario en Jueves, Viernes y Sábado)
  Y no fragmenta el umbral semanal de 44 horas en dos umbrales aislados de 22 horas.
```

### HU-02: Atribución Cronológica Pro-Rata por Período de Corte Quincenal

```gherkin
Escenario: Imputación estricta de horas ordinarias y extras entre Q1 y Q2 sin duplicidad
  Dado el cómputo de la semana partida entre Q1 (13 al 15 Oct) y Q2 (16 al 19 Oct) del escenario anterior
  Cuando se realiza la liquidación de la nómina de Q1 (corte al 15 de Octubre)
  Entonces para Q1 se liquidan exactamente las horas ocurridas entre el 13 y el 15 de Octubre:
    - Horas ordinarias: 24.00 horas (8.00 h/día * 3 días)
    - Horas extras al 35%: 3.00 horas (1.00 h de exceso diario en Lunes, Martes y Miércoles)
    - Horas imputadas a Q1: 27.00 horas
  Y cuando posteriormente se liquida la nómina de Q2 (período del 16 al 31 de Octubre)
  Entonces el motor arrastra el acumulado ordinario previo de la semana (24.00 horas ya consumidas en Q1)
  Y para los días 16, 17 y 18 de Octubre imputa a Q2:
    - Jueves 16 Oct: 8.00 horas ordinarias + 1.00 hora extra al 35% (acumula 32.00 h ord)
    - Viernes 17 Oct: 8.00 horas ordinarias + 1.00 hora extra al 35% (acumula 40.00 h ord)
    - Sábado 18 Oct: 4.00 horas ordinarias (alcanza el tope de 44.00 h ord) + 1.00 hora extra al 35% (exceso sobre 44h)
  Y el total liquidado e imputado a Q2 correspondiente a esa semana partida es exactamente:
    - Horas ordinarias en Q2: 20.00 horas
    - Horas extras al 35% en Q2: 3.00 horas
  Y la sumatoria de horas ordinarias (24.00 + 20.00 = 44.00) y extras (3.00 + 3.00 = 6.00) coincide al 100% con la semana indivisible.
```

### HU-03: Escalón Progresivo de Recargos al 35% y al 100% en Semanas Partidas

```gherkin
Escenario: Cruce de la barrera de 68 horas semanales en la segunda mitad de la semana partida
  Dado que un colaborador trabaja jornadas intensivas durante una semana partida que corta el día 15
  Y acumula en Q1 (Lunes 13 a Miércoles 15) un total de 36.00 horas (24.00 ordinarias y 12.00 extras al 35%)
  Y continúa laborando en Q2 (Jueves 16 a Domingo 19) un total de 36.00 horas adicionales
  Cuando el motor totaliza las 72.00 horas de la semana completa
  Entonces el acumulado semanal se clasifica estrictamente en:
    - Horas ordinarias semanales: 44.00 horas
    - Horas extras al 35% (tramo de 44.01 a 68.00 horas): 24.00 horas
    - Horas extras al 100% (exceso sobre 68.00 horas): 4.00 horas
  Y la imputación a Q2 refleja exactamente:
    - Horas ordinarias restantes: 20.00 horas (para completar las 44.00)
    - Horas extras al 35% restantes: 12.00 horas (para completar las 24.00 al 35%)
    - Horas extras al 100%: 4.00 horas
  Y ningún tramo de horas al 100% se anticipa a Q1 ni se duplica en Q2.
```

### HU-04: Tratamiento de Turnos Nocturnos y Feriados en la Frontera Quincenal

```gherkin
Escenario: Turno nocturno que cruza la medianoche entre quincenas (15 al 16 de Octubre)
  Dado un colaborador que inicia su jornada laboral el Miércoles 15 de Octubre a las 22:00:00
  Y finaliza su jornada el Jueves 16 de Octubre a las 06:00:00 (duración total 8.00 horas)
  Y no existen horas extras en esa jornada individual
  Cuando el motor procesa el corte quincenal de Q1 al día 15 de Octubre 23:59:59
  Entonces el tramo de 22:00 a 24:00 (2.00 horas con recargo nocturno del 15%, factor 1.15) se imputa a la nómina de Q1
  Y el tramo de 00:00 a 06:00 del 16 de Octubre (6.00 horas con recargo nocturno del 15%, factor 1.15) se imputa a la nómina de Q2
  Y el conteo de la jornada diaria a efectos de horas extras computa las 8.00 horas como una sola jornada continua vinculada al día de inicio (15 de Octubre).

Escenario: Feriado legal dominicano ubicado en la porción de semana perteneciente a Q1
  Dado que el Lunes 13 de Octubre es feriado oficial según el calendario del Ministerio de Trabajo
  Y el colaborador labora 8.00 horas ese Lunes 13 de Octubre
  Cuando se calcula la semana partida
  Entonces las 8.00 horas del Lunes se liquidan en Q1 con recargo del 100% (factor 2.00x VHN)
  Y no se computan dentro del acumulador ordinario semanal de 44 horas (Arts. 164 y 205 CT y Decisión 2026-11-11).
```

### HU-05: Trazabilidad y Auditoría Detallada en Pre-Nómina y Recibo de Pago

```gherkin
Escenario: Desglose explicativo en auditoría de nómina para una semana partida
  Dado que un administrador inspecciona la pre-nómina de Q2 en "/admin/nomina"
  Cuando abre el drawer lateral o detalle de asistencia de un colaborador con semana partida
  Entonces el sistema muestra un bloque de auditoría específico titulado "Cómputo de Semana Partida (L-D)":
    | Parámetro | Valor Desplegado |
    | Rango de Semana | Lunes 13/10/2026 al Domingo 19/10/2026 |
    | Horas Ordinarias Previa Quincena (Q1) | 24.00 h |
    | Horas Extras Previa Quincena (Q1) | 3.00 h |
    | Horas Ordinarias Liquidando en Período (Q2) | 20.00 h |
    | Horas Extras Liquidando en Período (Q2) | 3.00 h |
    | Estado del Tope Semanal | 44.00 h ordinarias alcanzadas el Sábado 18/10 |
  Y permite descargar la traza de auditoría en formato estructurado para sustentar la liquidación ante el inspector de trabajo.
```

## 4. Prioridad MoSCoW

| Historia de Usuario | Prioridad | Justificación de Negocio |
|---|---|---|
| **HU-01: Evaluación Indivisible Lunes-Domingo** | **Must Have** | Núcleo legal obligatorio bajo Arts. 147 y 203 CT. La semana es la unidad indivisible de ley `[Seguro]`. |
| **HU-02: Atribución Cronológica Pro-Rata entre Quincenas** | **Must Have** | Requisito contable indispensable para evitar pago doble o retención indebida de horas entre cortes quincenales `[Seguro]`. |
| **HU-03: Escalón Progresivo 35% y 100%** | **Must Have** | Mandato legal estricto de la escala de 68 horas del Art. 203.2 CT `[Seguro]`. |
| **HU-04: Turnos Nocturnos y Feriados en Frontera** | **Should Have** | Necesario para empresas con turnos 24/7 y manufactura nocturna; previene inconsistencias de tramos horarios `[Probable]`. |
| **HU-05: Trazabilidad y Auditoría en Pre-Nómina** | **Must Have** | Imprescindible para responder a reclamos de colaboradores e inspecciones del Ministerio de Trabajo (DGT) `[Seguro]`. |

## 5. Fuera de Alcance

- Jornadas atípicas autorizadas mediante convenio colectivo que establezcan promedios bisemanales o mensuales (Art. 158 CT) `[Seguro]`.
- Regímenes especiales laborales excluidos de la jornada común (trabajo marítimo, transporte de larga distancia, servicio doméstico según Arts. 258+ CT) `[Seguro]`.
- Compensación en descanso sustitutorio acordada voluntariamente entre partes fuera de la nómina regular (Art. 164 CT genera alerta a Gestión Humana, pero no se auto-compensa en dinero sin validación) `[Seguro]`.
- Re-liquidación retroactiva automática de quincenas históricas ya cerradas y pagadas con anterioridad a la vigencia de este módulo `[Seguro]`.

## 6. Métricas de Éxito

1. **Exactitud Matemática**: `0.00%` de discrepancia entre la sumatoria de horas extras liquidadas en las dos quincenas de una semana partida versus el cómputo de la semana corrida `[Seguro]`.
2. **Duplicidad Cero**: `0` casos de horas ordinarias o extras duplicadas en el corte de nómina de la segunda quincena del mes `[Seguro]`.
3. **Desempeño de Cómputo**: Latencia p95 `< 120 ms` en el recálculo y resolución de semanas partidas para una nómina quincenal de 1,000 colaboradores `[Probable]`.
4. **Consistencia DGT-2**: `100%` de coincidencia entre las horas extras acumuladas en el Formulario DGT-2 mensual y la suma de horas extras liquidadas en la primera y segunda quincena del mes respectivo `[Seguro]`.

## 7. Preguntas Abiertas

1. **Manejo de Marcajes Tardíos o Modificaciones Aprobadas en Q1 tras el Cierre de Nómina**: Si un supervisor aprueba el día 18 un marcaje omitido del día 14 (perteneciente a Q1 ya pagada), ¿el motor debe imputar la diferencia de horas extras resultantes como un ajuste/retroactivo en Q2 con etiqueta "Ajuste Semana Partida Q1", o debe exigir una nómina complementaria de Q1? `[Probable]`
2. **Definición de Jornada Diaria para Turnos que Inician el Día 15 a las 23:00**: Si bien el turno computa legalmente en la fecha de inicio para efectos de jornada diaria (15 de Octubre), ¿la empresa prefiere a nivel contable pagar el salario base completo de ese turno en Q1, o prorratear estrictamente la hora de 23:00-24:00 en Q1 y las horas de 00:00-07:00 en Q2? `[Especulando]`
3. **Manejo del Mes de Febrero (28 o 29 días)**: Al cortar la segunda quincena de febrero el día 28/29, ¿la semana que cruza a marzo se corta el 28/29 para Q2 de febrero y la fracción restante (ej. 1 al 3 de marzo) se arrastra a la Q1 de marzo manteniendo el acumulador de 44h? `[Probable]`

---
Spec lista para aprobación del dueño.
