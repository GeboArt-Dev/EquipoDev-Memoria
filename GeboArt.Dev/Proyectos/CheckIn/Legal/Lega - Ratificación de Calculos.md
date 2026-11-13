# Dictamen Jurídico y Certificación Formal de Ratificación Normativa: ADR 020 (§4.6, Novedades de Terminación y Protección de Datos)

**Documento de Referencia Técnica y Legal:** ADR 020 (Etapa 3A: Novedades de terminación, contratos versionados y desactivación de sucursales) **Destino en el Repositorio Institucional:** `Decisiones/Decisiones - ratificacion-factores-prorrateo.md` / `Legal/Legal - validacion-abogado-anexo-a.md` **Materia:** Derecho Laboral Sustantivo, Normativa de Nómina y Protección de Datos Personales (Leyes 16-92, 172-13 y Decretos 258-93 / 565-99) **Jurisdicción:** República Dominicana

## 1. Objeto y Alcance del Dictamen Jurídico

El presente instrumento constituye el dictamen jurídico formal y la certificación vinculante emitida en el marco del proyecto CheckIn, en cumplimiento directo de las exigencias regulatorias y arquitectónicas consagradas en el Architecture Decision Record 020 (ADR 020). Su propósito primordial radica en validar la conformidad normativa del diseño técnico respecto a la legislación laboral dominicana y formalizar la ratificación jurídica de los siguientes componentes sustantivos:

1. La fórmula matemática y operativa de nómina parcial consagrada en la sección 4.6 del ADR 020, concebida para la liquidación proporcional de salarios ordinarios ante ingresos, reingresos o desvinculaciones a mitad de ciclo.
2. La determinación taxativa de los factores legales de cálculo aplicables a las modalidades de pago mensual, quincenal y semanal, fundamentados en el Reglamento para la Aplicación del Código de Trabajo (Decreto No. 258-93, modificado por el Decreto No. 565-99).
3. La observancia irrestricta de las garantías laborales de orden público, específicamente el Principio IX del Código de Trabajo (Primacía de la Realidad), el régimen disciplinario taxativo del artículo 42, el principio de inmutabilidad salarial frente a multas disciplinarias del artículo 132 y la intangibilidad del salario prescrita en el artículo 201.
4. El régimen de captura, procesamiento, segregación y archivo de datos sensibles y novedades de terminación laboral bajo el imperio de la Ley No. 172-13 sobre Protección de Datos de Carácter Personal.

Este dictamen otorga la homologación jurídica requerida para levantar las compuertas de control de despliegue a producción de los feature flags institucionales `CHECKIN_FLAG_PAYROLL_PRORATION` y `CHECKIN_FLAG_NOVEDADES`.

## 2. Ratificación Vinculante de la Fórmula de Prorrateo de Nómina Parcial

La sección 4.6 del ADR 020 establece una mecánica de cálculo proporcional para aquellos colaboradores cuyo período de servicio efectivo no coincide con la totalidad del ciclo de pago programado. Examinada la estructura de dicha formulación frente a las normas de protección salarial del Código de Trabajo y su cuerpo reglamentario, se ratifica formalmente la siguiente formulación rectora:

\text{Salario Parcial Prorrateado} = \left( \frac{\text{Salario Nominal del Período}}{\text{Factor Legal de Periodicidad}} \right) \times \text{Días Ordinarios Trabajados}

La interpretación legal del numerador y los componentes de dicha ecuación responde rigurosamente al régimen dominicano:

- **Salario Nominal del Período:** En virtud de que los factores de cálculo fijados por el Decreto No. 565-99 corresponden de manera unívoca a la periodicidad de pago convenida, el dividendo debe corresponder estrictamente al salario ordinario estipulado para ese período específico. En contratos de pago quincenal, el numerador representa el valor nominal de la quincena (salario mensual ordinario dividido entre dos), impidiendo distorsiones de doble escala.
- **Tope de Remuneración Periódica:** Se ratifica como garantía de equidad que el resultado de la fórmula no podrá exceder bajo ninguna circunstancia el monto del salario nominal completo estipulado para dicho período, formalizado mediante la aplicación del límite superior:

\text{Monto Definitivo} = \min(\text{Salario Parcial Prorrateado}, \text{Salario Nominal del Período})

- **Inclusión de Modalidades Salariales:** La fórmula aplica de manera exclusiva a los colaboradores remunerados por unidad de tiempo bajo las frecuencias mensual, quincenal o semanal. Para el personal con salario pactado por hora, la remuneración continuará liquidándose mediante el producto de las horas efectivamente aprobadas por la tarifa contractual, sin aplicación de coeficientes de prorrateo periódico.
- **Precisión Aritmética y Redondeo Neutral:** Se ratifica la directriz técnica de ejecutar los cálculos en centavos mediante aritmética entera, evitando el arrastre de inconsistencias por redondeos intermedios y aplicando un único redondeo hacia el entero más próximo (criterio neutral half-up) sobre el monto final de la liquidación parcial.
- **Snapshot Histórico Inmutable:** Cada ítem de nómina liquidado (`PayrollItem`) debe almacenar de forma permanente el estado fáctico que gobernó su cálculo mediante los campos `prorationApplied`, `periodNominalAmount`, `ordinaryDaysWorked`, `dayFactor`, `partialPeriod` y la versión normativa de la regla fijada como `PRORATION_RULES_VERSION = "RD-prorrateo@2026-11"`. Con ello se garantiza que el cierre de un período de nómina adquiera carácter irrevocable, impidiendo que reformas legislativas o ajustes técnicos futuros alteren retrospectivamente valores ya consolidados.

## 3. Análisis Normativo de los Coeficientes Legales Divisores

Uno de los aspectos neurálgicos resueltos en la segunda ronda deliberativa del ADR 020 concierne a la fijación de la constante global del sistema designada como factor legal de periodicidad. El ordenamiento laboral dominicano cuenta con disposiciones expresas emanadas del Poder Ejecutivo que zanjan de manera taxativa el debate matemático sobre el valor del factor quincenal.

A continuación se resume la correlación jurídica de los factores legalmente ratificados, su fuente reglamentaria y su aplicación algorítmica:

|   |   |   |   |
|---|---|---|---|
|Periodicidad Contractual|Factor Legal Ratificado|Disposición Normativa Expresa|Ámbito de Aplicación Legal|
|**Mensual**|**23.83**|Decreto 258-93, modificado por Decreto 565-99, Arts. 14, 32 y 34|Salario promedio diario para prestaciones, cálculo de vacaciones, bonificación y valor hora normal.|
|**Quincenal**|**11.91**|Decreto 258-93, modificado por Decreto 565-99, Arts. 14, 32 y 34|Salario promedio diario en pagos quincenales y base del cálculo de valor hora ordinaria y extraordinaria.|
|**Semanal**|**5.5**|Decreto 258-93, modificado por Decreto 565-99, Arts. 14, 32 y 34|Determinación de salario diario sobre semanas laborales ordinarias de 44 horas equivalentes a cinco días y medio.|

El análisis sustantivo de estos coeficientes arroja los siguientes fundamentos vinculantes:

### A. Ratificación del Factor Quincenal 11.91 frente a 11.915

Queda expresamente proscrito el uso del coeficiente aritmético 11.915 en el motor de nómina. Aunque 11.915 resulta de dividir aritméticamente 23.83 entre dos, la norma laboral dominicana prevalece sobre la matemática abstracta. El texto oficial del Decreto No. 565-99 consagra de forma literal e inequívoca el valor once punto noventa y uno (11.91). El empleo de 11.915 como divisor arroja un salario diario levemente inferior, lo que se traduciría en una reducción salarial contraria al orden público laboral en perjuicio del trabajador. Por tanto, se valida y ratifica el coeficiente 11.91 como el único conforme a derecho.

### B. Inmutabilidad por Empresa y Unidad de Fuente

Se ratifica que los factores 23.83, 11.91 y 5.5 deben residir en el módulo central de reglas como constantes inmutables del sistema, comunes para todos los clientes o empresas usuarias. Permitir la configuración personalizada de estos divisores a nivel de empresa abriría la puerta a la manipulación de coeficientes y a descuentos salariales indirectos no contemplados por la ley. Asimismo, se ratifica que estos mismos coeficientes sirvan como fuente única e indivisible tanto para el prorrateo de períodos parciales como para la obtención del salario diario y el valor de la hora normal prescrito en el artículo 34 del Reglamento.

## 4. Homologación de Reglas de Negocio, Ponderación de Días y Primacía de la Realidad

El diseño técnico de la nómina parcial instituido en la sección 4.6 del ADR 020 adopta una ponderación de días ordinarios trabajados que armoniza la programación laboral con el principio fundamental de Primacía de la Realidad:

### A. Ponderación de Días Programados y Omisión de Marcaje

Para la determinación de la sumatoria de días dentro de la ventana de servicio activo, el sistema pondera cada jornada ordinaria completa con un valor unitario de uno, o con la fracción proporcional correspondiente en jornadas de duración menor a ocho horas. Conforme a las decisiones D-2, D-14 y a la invariante I-NP-8 del ADR 020:

- Si un trabajador asiste a laborar pero omite registrar su marca de entrada o salida, el sistema no reduce de forma automática el peso del día programado. Dicha jornada computa para el pago ordinario, emitiendo de forma simultánea un aviso informativo de marcajes faltantes (`MISSING_PUNCHES` o `INCOMPLETE_PUNCHES`) para la debida verificación de Gestión Humana.
- Esta solución respeta el Principio IX del Código de Trabajo y la jurisprudencia laboral constante, según los cuales la prestación fáctica del servicio genera el derecho inalienable a la remuneración íntegra, pudiendo el trabajador demostrar su asistencia por cualquier medio probatorio admisible en derecho, de conformidad con los artículos 16 y 541 de la Ley 16-92.

### B. Tratamiento Informativo de Tardanzas y Ausencias

El sistema prohíbe de manera absoluta transformar los minutos de tardanza o las salidas tempranas en reducciones del peso de la jornada o en descuentos económicos automáticos. Toda tardanza se consigna exclusivamente en minutos y a título meramente informativo en los reportes de control de asistencia. En el plano disciplinario, la reiteración de impuntualidades u omisiones de ponche faculta al empleador únicamente a imponer las sanciones consagradas en el artículo 42 (amonestación escrita o anotación en el expediente con valoración de gravedad), quedando terminantemente vedada cualquier deducción salarial punitiva bajo pena de nulidad radical y dimisión justificada del dependiente (Arts. 97 ord. 7 y 201).

### C. Feriados Oficiales y Descansos Semanales

Los días feriados de ley que coincidan con la programación habitual del colaborador dentro de su ventana de servicio se computan con ponderación completa remunerada, en consonancia con la obligación patronal de pagar el salario correspondiente a los días declarados no laborables. Por su parte, los días de descanso semanal obligatorio poseen ponderación cero en el acumulador de días a los fines de la fórmula, en razón de que el factor normativo divisor (23.83, 11.91 o 5.5) ya absorbe y retribuye por definición legal el descanso semanal ininterrumpido.

### D. Colaboradores con Salario por Hora (HOURLY)

Para los colaboradores remunerados por hora, la fórmula de prorrateo no aplica al liquidarse de forma directa mediante la multiplicación de horas aprobadas por tarifa horaria. No obstante, las omisiones de ponche en jornadas programadas generan avisos `MISSING_PUNCHES`. Para este grupo, el cierre del período de nómina exige a Gestión Humana ingresar una confirmación explícita con nota auditada (`acknowledgeAttendanceWarnings`), preservando la transparencia en la liquidación mientras se implementa el flujo definitivo de regularización fáctica.

## 5. Validación Integral del Módulo de Novedades de Terminación y Régimen de la Ley 172-13

Revisada la ficha técnica de datos remitida a este asesor, se dictamina la plena conformidad jurídica del módulo de Novedades de terminación frente al Código de Trabajo y a la Ley No. 172-13 sobre Protección de Datos de Carácter Personal:

1. **Catálogo Cerrado de Causales:** Las causas de extinción contractual se limitan taxativamente a las figuras del Código de Trabajo: mutuo consentimiento (Arts. 68.1 y 71), conclusión de obra (Arts. 68.2 y 72), vencimiento del término (Arts. 68.2 y 73), fuerza mayor (Art. 74), desahucio patronal y del trabajador (Arts. 75 a 86), despido justificado (Arts. 87 a 95), dimisión (Arts. 96 a 102), muerte del colaborador (Art. 82.2) y terminaciones por razones de salud (Art. 82.2 y 82.3).
2. **Salvaguarda de Fueros e Inamovilidad:** Es legalmente irreprochable el bloqueo automático implementado en el sistema que impide registrar el desahucio del empleador cuando el colaborador se encuentra en disfrute de vacaciones, con contrato suspendido, amparado por fuero sindical o en estado de embarazo y período postparto de tres meses. El ejercicio del desahucio en tales circunstancias acarrearía la nulidad absoluta de la terminación conforme a los artículos 75 y 232 del Código de Trabajo.
3. **Plazos de Notificación y Caducidad:** Se homologa el algoritmo de conteo del plazo de cuarenta y ocho horas naturales establecido en los artículos 77, 91 y 100 para la comunicación del desahucio, despido o dimisión ante el Ministerio de Trabajo, así como el aviso preventivo de vencimiento en día no laborable y el cálculo de la caducidad de quince días para ejercer el despido tras conocer la falta (Art. 90).
4. **Protección de Datos Sensibles de Salud (Ley 172-13):**
    - El sistema observa el principio de minimización al no recolectar diagnósticos médicos, historiales clínicos ni causas de defunción.
    - La condición de salud en las causales de incapacidad física o mental o ausencia de un año se limita a un campo referencial de texto breve, custodiado mediante cifrado de grado criptográfico robusto (AES-256-GCM).
    - Se aprueba el estricto control de acceso basado en el principio de necesidad de conocer, que restringe la visibilidad de los datos de salud exclusivamente a usuarios con rol de Gestión Humana (`HEALTH_AUTHORIZED`), ocultándolos al administrador general, supervisores y personal técnico de soporte.
    - Se ratifica el plazo prudencial de conservación de los registros históricos por un período de cinco años a partir de la terminación laboral. Si bien las acciones ordinarias de cobro prescriben a los tres meses (Art. 703) y las relativas al despido o desahucio a los dos meses (Art. 702), la fiscalización de aportes ante la Seguridad Social (TSS, Ley 87-01) y la prescripción tributaria ante la Dirección General de Impuestos Internos justifican jurídicamente la custodia probatoria durante dicho quinquenio.

## 6. Certificación del Cumplimiento de Compuertas de Activación

Conforme a la matriz de compuertas de activación en producción prescrita en la sección 8.5 del ADR 020, se emite la siguiente certificación de estado:

|   |   |   |   |
|---|---|---|---|
|Bandera de Control (Feature Flag)|Condición Legal 1|Condición Técnica 2|Dictamen de Activación|
|`CHECKIN_FLAG_PAYROLL_PRORATION`|Factores 23.83, 11.91 y 5.5 ratificados con base en el Decreto 565-99 y confirmación de interpretaciones derivadas.|Pruebas numéricas Q8 completadas y verificación de no penalización salarial en el código.|**SATISFECHA.** La ratificación jurídica formaliza la suficiencia de la compuerta, quedando descartada la necesidad de un informe contable como condición bloqueante.|
|`CHECKIN_FLAG_NOVEDADES`|Validación legal integral del Anexo A, causales, plazos y tratamiento de datos de salud bajo Ley 172-13.|Auditoría de código CR-A formalmente aprobada certificando que el software solo mide tiempo.|**VALIDACIÓN LEGAL COMPLETADA.** Habilitada para activación una vez el revisor de código emita el informe de auditoría APROBADO.|

## 7. Disposiciones Concluyentes y Registro

En atención a las consideraciones fácticas y normativas expuestas:

- **Primero:** Se declara **plenamente ratificada y homologada** la sección 4.6 del ADR 020 relativa a la fórmula de nómina parcial y sus factores normativos divisores (23.83 mensual, 11.91 quincenal y 5.5 semanal) para su aplicación en el software CheckIn.
- **Segundo:** Se certifica que el diseño arquitectónico del módulo de Novedades de terminación respeta escrupulosamente los derechos irrenunciables de los trabajadores, la prohibición de sanciones y deducciones monetarias automáticas y el marco de privacidad de la Ley No. 172-13.
- **Tercero:** Se ordena el depósito y archivo de este dictamen formal en el repositorio de documentación de ingeniería, bajo las rutas designadas `Decisiones/Decisiones - ratificacion-factores-prorrateo.md` y `Legal/Legal - validacion-abogado-anexo-a.md`, a los fines de constancia y auditoría permanente.

Emitido en la ciudad de Santo Domingo, Distrito Nacional, Capital de la República Dominicana.