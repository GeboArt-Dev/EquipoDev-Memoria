# Spec: Módulo de Nómina y Pre-nómina Comercial (/admin/nomina)

Fecha: 2026-10-16 · Estado: Aprobada formalmente por el Dueño (Decisiones Mandatorias incorporadas) · Versión: 1.1.0  
Fuentes y referencias de dominio:
- Código de Trabajo de la República Dominicana (Ley 16-92: Arts. 138, 185, 201, 203, 204, 205) [Seguro].
- Ley del Sistema Dominicano de Seguridad Social (Ley 87-01 y resoluciones CNSS) [Seguro].
- Código Tributario de la República Dominicana (Ley 11-92 y normas de retención asalariados DGII) [Seguro].
- Decisiones mandatorias del Dueño de Producto (`--auto-approve`, 2026-10-16) [Seguro].

---

## 1. Objetivo

Las pymes dominicanas pierden entre 8 y 16 horas procesando manualmente la asistencia en hojas de cálculo desarticuladas, expuestas a errores en horas extras, deducciones de TSS, retenciones de ISR y descuentos no autorizados, lo que genera riesgo de litigios laborales y multas fiscales [Seguro].

Esta funcionalidad dota a CheckIn de un motor de pre-nómina comercial integral para periodicidades Semanal, Quincenal y Mensual: consolida marcajes aprobados y turnos publicados, aplica la exactitud jurídica dominicana en retenciones e incentivos, audita tardanzas bajo estricta proporcionalidad minuto a minuto y feriados con autorización expresa de RRHH, cerrando cada periodo de corte de forma inmutable [Seguro].

Beneficiarios directos:
1. **Dueños y Directores Generales (ADMIN / SUPER_ADMIN)**: control de costo laboral en tiempo real y garantía de cumplimiento normativo y fiscal [Seguro].
2. **Gestores de Nómina y RRHH (HR)**: reducción del tiempo de liquidación a menos de 5 minutos por periodo con trazabilidad auditada de novedades [Seguro].
3. **Colaboradores (EMPLOYEE)**: transparencia absoluta mediante volantes de pago explicados línea por línea desde su portal móvil/PWA [Seguro].

---

## 2. Alcance y Matriz de Roles

| Rol | Configurar Periodos / ISR | Generar / Recalcular | Validar Novedades (Tardanzas/Feriados) | Aprobar y Cerrar | Exportar Bancos (Banreservas, BHD, Popular) | Ver Volante Propio |
|---|:---:|:---:|:---:|:---:|:---:|:---:|
| **SUPER_ADMIN** | Sí | Sí | Sí | Sí | Sí | Sí |
| **ADMIN** | Sí | Sí | Sí | Sí | Sí | Sí |
| **HR** | Sí | Sí | Sí | Sí | Sí | Sí |
| **SUPERVISOR** | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | Solo si es empleado |
| **EMPLOYEE** | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | No [Seguro] | Sí [Seguro] |

> [!IMPORTANT]
> **Confidencialidad salarial**: Los supervisores operativos no tienen visibilidad ni acceso a salarios, tarifas ni montos de pre-nómina de ningún colaborador (`/admin/nomina` restringido a SUPER_ADMIN, ADMIN y HR) [Seguro].

---

## 3. Historias de Usuario

| # | MoSCoW | Historia |
|---|---|---|
| **H1** | **Must** | Como HR o Admin, quiero configurar los periodos de corte de pago (Semanal, Quincenal o Mensual) y el esquema de retención de ISR en los ajustes de la empresa, para adaptar la liquidación a la estructura operativa y financiera de la organización. |
| **H2** | **Must** | Como HR o Admin, quiero generar y pre-visualizar el cálculo de pre-nómina de un periodo consolidando solo marcajes aprobados y turnos publicados, para conocer los importes devengados antes de cualquier desembolso. |
| **H3** | **Must** | Como HR o Admin, quiero ver el desglose legal dominicano de cada empleado (salario base, horas regulares, extras al 35% y 100%, nocturnidad al 15%, TSS e ISR configurable), para asegurar exactitud ante el MT, TSS y DGII. |
| **H4** | **Must** | Como HR o Admin, quiero recibir alertas preventivas y propuestas consolidadas de novedades (marcajes pendientes, turnos sin salida, tardanzas acumuladas minuto a minuto y marcajes en días feriados), para revisar inconsistencias antes de la liquidación definitiva. |
| **H5** | **Must** | Como HR o Admin, quiero validar y formalizar las novedades de tardanza y feriados trabajados con justificación expresa antes de su aplicación económica, para cumplir con los Arts. 185, 201 y 205 del Código de Trabajo de RD y evitar descuentos o recargos automáticos arbitrarios. |
| **H6** | **Must** | Como Admin o HR, quiero aprobar y cerrar formalmente un periodo de nómina bloqueando toda edición o marcaje en ese rango de fechas, para garantizar la inmutabilidad jurídica de los pagos y auditorías. |
| **H7** | **Must** | Como Empleado y HR, quiero consultar y descargar volantes de pago individuales transparentes y explicados línea por línea (incluyendo minutos exactos de tardanza descontada y feriados trabajados), para verificar haberes y deducciones de forma comprensible. |
| **H8** | **Should** | Como HR o Admin, quiero ingresar novedades individuales generales (bonos, comisiones, cuotas de préstamos, adelantos) con notas obligatorias, para gestionar débitos y créditos no derivados del reloj de asistencia. |
| **H9** | **Should** | Como HR o Admin, quiero exportar la nómina aprobada a archivos TXT para dispersión bancaria priorizada (1. Banreservas, 2. Banco BHD, 3. Banco Popular Dominicano) y resumen TSS, para agilizar el pago masivo. |
| **H10** | **Could** | Como Admin, quiero reabrir excepcionalmente un periodo cerrado mediante justificación auditada de doble confirmación, en caso de rectificaciones materiales comprobadas antes de la dispersión final. |
| **H11** | **Won't (esta entrega)** | Dispersión bancaria por integración directa API host-to-host; generación y firma digital de formularios DGT-3/DGT-4 automatizada del Ministerio de Trabajo; liquidación de prestaciones laborales definitivas (desahucio/dimisión). |

---

## 4. Criterios de Aceptación Detallados (Gherkin)

### H1. Configuración de Periodicidad y Esquema de ISR por Empresa (Must)

```gherkin
Escenario: Configuración de periodicidad de pago
  Dado que soy ADMIN en los ajustes de configuración de la empresa
  Cuando selecciono la frecuencia de pago
  Entonces el sistema me permite elegir entre tres esquemas:
    | Frecuencia | Estructura de Cortes |
    | WEEKLY | 52 periodos anuales con corte semanal (ej. lunes a domingo) |
    | BIWEEKLY | Q1 (día 1 al 15 del mes) y Q2 (día 16 al último día del mes) |
    | MONTHLY | Día 1 al último día de cada mes natural |
  Y los periodos de nómina se generan automáticamente según la frecuencia seleccionada

Escenario: Configuración del esquema de retención de ISR
  Dado que soy ADMIN en los ajustes de la empresa
  Cuando configuro la política de retención de ISR de asalariados
  Entonces puedo seleccionar entre los métodos admitidos:
    | Esquema ISR | Comportamiento |
    | OPCION_A_DIVIDIDO | Retención del 50% proyectado en Q1 y ajuste reliquidado con horas extras/variables en Q2 (o prorrateo equitativo semanal) |
    | OPCION_B_CIERRE_MES | Cero retención de ISR en cortes intermedios y retención del 100% acumulado en el último corte del mes |
  Y la opción seleccionada rige el motor de cálculo para todos los colaboradores del tenant [Seguro]
```

### H2. Generación y Cálculo Automatizado de Pre-nómina (Must)

```gherkin
Escenario: Solo marcajes aprobados son computados
  Dado un empleado con salario mensual de RD$ 30,000.00 en periodicidad quincenal
  Y en el periodo tiene 80 horas regulares aprobadas, 1 marcaje con estado "PENDING" de 4 horas y 1 marcaje "REJECTED" de 2 horas
  Cuando el gestor HR ejecuta "Calcular Pre-nómina" para el periodo
  Entonces el cálculo de horas regulares incluye estrictamente las 80 horas de marcajes con estado "APPROVED"
  Y el sistema excluye las 4 horas del marcaje "PENDING" y las 2 horas del marcaje "REJECTED"
  Y genera una advertencia destacada indicando que existen marcajes pendientes sin resolver en el periodo

Escenario: Cálculo de tarifa horaria ordinaria dominicana (Art. 138 Ley 16-92)
  Dado un colaborador con esquema salarial "MONTHLY" y salario base de RD$ 38,128.00
  Cuando se calcula su tarifa horaria base
  Entonces la tarifa por hora ordinaria es exactamente RD$ 200.00 (RD$ 38,128.00 / 190.64 horas, donde 190.64 = 23.83 días × 8 horas diarias) [Seguro]
  Y para un empleado con esquema "HOURLY" de RD$ 250.00/hora, la tarifa horaria base es exactamente RD$ 250.00 [Seguro]
```

### H3. Desglose Salarial y Deducciones Legales Dominicanas (Must)

```gherkin
Escenario: Cálculo de horas extras semanales (Art. 203 Ley 16-92)
  Dado un empleado con tarifa ordinaria de RD$ 150.00 por hora
  Y durante una semana laboral acumula 52 horas de trabajo efectivo aprobadas (límite ordinario legal: 44 horas)
  Cuando se liquida la semana
  Entonces se liquidan 44 horas ordinarias a RD$ 150.00 (RD$ 6,600.00)
  Y 8 horas extras con recargo del 35% a RD$ 202.50 por hora (RD$ 1,620.00, donde tarifa extra = 150 × 1.35) [Seguro]
  Y cualquier hora extra que sobrepase las 68 horas semanales se remunera con recargo del 100% a RD$ 300.00 por hora (tarifa × 2.0) [Seguro]

Escenario: Recargo por jornada nocturna (Art. 204 Ley 16-92)
  Dado un intervalo de trabajo aprobado de 18:00 a 00:00 (6 horas de jornada)
  Y la franja nocturna legal dominicana comprende de 21:00 a 07:00
  Cuando se procesa el turno
  Entonces el sistema computa 3 horas diurnas (18:00 a 21:00) a tarifa ordinaria
  Y 3 horas nocturnas (21:00 a 00:00) a tarifa ordinaria más el 15% de recargo nocturno [Seguro]

Escenario: Retenciones de TSS (Ley 87-01 y resoluciones CNSS)
  Dado un empleado con salario cotizable en el mes de RD$ 40,000.00
  Y el salario mínimo cotizable nacional TSS vigente es RD$ 25,000.00 (tope AFP = 20 mínimos = RD$ 500,000.00; tope SFS = 10 mínimos = RD$ 250,000.00) [Seguro]
  Cuando se calculan las deducciones de ley para el empleado
  Entonces la retención de AFP Empleado es RD$ 1,148.00 (RD$ 40,000.00 × 2.87%)
  Y la retención de SFS Empleado es RD$ 1,216.00 (RD$ 40,000.00 × 3.04%)
  Y en el aporte patronal informativo se computa AFP (7.10%), SFS (7.09%), SRL (1.10%) e INFOTEP (1.00%)

Escenario: Retención de Impuesto Sobre la Renta según configuración empresarial
  Dado un colaborador con ingreso neto gravable mensual de RD$ 56,454.00 (proyección anual: RD$ 677,448.00)
  Y el impuesto anual proyectado corresponde a RD$ 41,839.80 (RD$ 3,486.65 mensual) [Seguro]
  Cuando la empresa tiene configurado el esquema de retención "OPCION_A_DIVIDIDO" en periodo quincenal
  Entonces en la primera quincena (Q1) se retiene el 50% (RD$ 1,743.33)
  Y en la segunda quincena (Q2) se retiene el saldo ajustado según ingresos totales acumulados del mes calendario
```

### H4. Alertas Preventivas y Detección de Novedades sin Descuento Automático (Must)

```gherkin
Escenario: Prohibición de descuento automático por tardanzas (Arts. 185 y 201 Código de Trabajo RD)
  Dado un colaborador que acumuló 45 minutos de tardanza sobre la tolerancia en el periodo
  Cuando el sistema compila la pre-nómina
  Entonces el sistema NO deduce automáticamente ningún monto económico del salario del colaborador
  Y presenta en el panel de control una alerta/propuesta de novedad titulada "Tardanzas Consolidadas por Revisar"
  Y desglosa los marcajes con fecha, turno esperado, hora de entrada y minutos exactos de desviación

Escenario: Detección de marcajes en días feriados sin recargo automático
  Dado que un colaborador registró y tiene aprobado un marcaje en un día festivo oficial configurado en el calendario
  Cuando se genera la pre-nómina
  Entonces el sistema NO adjudica automáticamente el recargo del 100% de feriado trabajado
  Y genera una alerta de novedad para RRHH: "Marcaje en Feriado Pendiente de Autorización Operativa"
  Y requiere confirmación expresa de subordinación y necesidad operativa por parte de RRHH [Seguro]
```

### H5. Validación y Carga Formal de Novedades por RRHH (Must)

```gherkin
Escenario: Carga y justificación de novedad por descuento de tardanza proporcional minuto a minuto
  Dado que RRHH revisa la alerta de 45 minutos de tardanza acumulada de un empleado con salario mensual de RD$ 47,660.00 (jornada de 8 horas)
  Y el colaborador no presentó justificación válida de fuerza mayor o diligencia autorizada
  Cuando RRHH aprueba y carga la novedad económica de tardanza
  Entonces el sistema calcula el descuento con proporcionalidad estricta minuto a minuto:
    | Fórmula Legal | Monto |
    | Salario diario (RD$ 47,660 / 23.83) | RD$ 2,000.00 |
    | Salario por hora (RD$ 2,000 / 8) | RD$ 250.00 |
    | Valor exacto por minuto (RD$ 250 / 60) | RD$ 4.166667 |
    | Descuento total (RD$ 4.166667 × 45 minutos) | RD$ 187.50 |
  Y queda prohibido aplicar multas punitivas o redondeos arbitrarios al alza en perjuicio del trabajador [Seguro]
  Y el sistema registra el motivo y el usuario de RRHH que validó la novedad

Escenario: Autorización expresa de Feriado Trabajado (Art. 205 Ley 16-92)
  Dado un empleado con salario mensual de RD$ 47,660.00 (salario diario legal = RD$ 2,000.00) que laboró en día feriado con turno autorizado
  Cuando el gestor HR valida y confirma la novedad "Feriado Trabajado Autorizado"
  Entonces el sistema computa el pago legal correspondiente al día trabajado más el 100% de recargo (día pagado al doble):
    | Concepto | Monto |
    | Salario ordinario del día (RD$ 47,660 / 23.83) | RD$ 2,000.00 |
    | Recargo legal del 100% (Art. 205) | RD$ 2,000.00 |
    | Remuneración total de la jornada feriada | RD$ 4,000.00 |
  Y el concepto se adiciona a los ingresos brutos del periodo con etiqueta "Feriado Trabajado (Recargo 100%)"
```

### H6. Aprobación y Cierre de Periodo con Bloqueo de Asistencia (Must)

```gherkin
Escenario: Cierre exitoso y activación del bloqueo de periodo inmutable
  Dado un periodo de nómina sin alertas bloqueantes pendientes
  Cuando el usuario ADMIN pulsa "Aprobar y Cerrar Periodo" e introduce su confirmación
  Entonces el estado del periodo pasa a "CERRADO"
  Y se registra el evento en `AuditLog` con usuario, timestamp y total pagado
  Y se invoca la verificación de `assertPeriodOpen` impidiendo que cualquier marcaje, modificación o aprobación en dicho rango pueda ser ejecutado
  Y el sistema marca los registros de la pre-nómina como inmutables y de solo lectura

Escenario: Rechazo de alteración de marcajes en periodo cerrado
  Dado que el periodo está "CERRADO"
  Cuando un supervisor o HR intenta modificar o aprobar un marcaje diferido perteneciente a ese rango
  Entonces la operación es rechazada con el error de negocio `PERIOD_CLOSED`
  Y se muestra el mensaje "No es posible modificar marcajes pertenecientes a un periodo de nómina cerrado" [Seguro]
```

### H7. Volantes de Pago Transparentes Línea por Línea (Must)

```gherkin
Escenario: Detalle transparente en el volante de pago
  Dado un empleado que tuvo 45 minutos de tardanza descontada validada y 1 feriado trabajado autorizado en el periodo
  Cuando el empleado o RRHH visualiza el volante de pago
  Entonces se muestran desglosados en líneas independientes:
    | Sección | Línea Desglosada | Monto |
    | Ingresos | Salario Base Ordinario | Según periodo |
    | Ingresos | Feriado Trabajado (Recargo 100% Art. 205) | + RD$ 2,000.00 |
    | Deducciones | AFP (2.87%) | - Monto ley |
    | Deducciones | SFS (3.04%) | - Monto ley |
    | Deducciones | Retención ISR | - Monto ley |
    | Deducciones | Descuento Tardanza (45 min @ RD$ 4.17/min) | - RD$ 187.50 |
  Y el empleado dispone de la opción "Descargar PDF" para conservar el comprobante legal
```

### H8. Novedades Manuales Adicionales (Should)

```gherkin
Escenario: Inclusión de bonificación o cuota de préstamo
  Dado un periodo en estado "BORRADOR" o "EN_REVISION"
  Cuando HR añade una novedad a un colaborador: tipo "DESCUENTO", concepto "Cuota Préstamo", monto RD$ 1,500.00
  Entonces el salario neto a pagar se ajusta en exactamente RD$ 1,500.00
  Y se exige un campo de justificación de mínimo 5 caracteres
```

### H9. Exportación de Archivos Bancarios Priorizados y TSS (Should)

```gherkin
Escenario: Generación de archivos de dispersión bancaria en orden prioritario
  Dado un periodo de nómina cerrado con colaboradores que disponen de cuenta bancaria registrada
  Cuando el usuario accede a "Exportar Archivos de Dispersión"
  Entonces las opciones de exportación se presentan en el orden estricto de prioridad definido:
    1. "Exportar TXT Banreservas" (Prioridad 1)
    2. "Exportar TXT Banco BHD" (Prioridad 2)
    3. "Exportar TXT Banco Popular Dominicano" (Prioridad 3)
  Y el archivo generado cumple estrictamente con las especificaciones de formato de transferencias de nómina del banco respectivo
  Y la suma de los créditos individuales coincide exactamente con el monto total neto del lote
```

---

## 5. Casos Borde y Reglas Laborales Dominicanas

### 5.1. Esquemas de Periodicidad Admitidos (Semanal, Quincenal, Mensual)
- **Semanal**: Límite ordinario de 44 horas semanales. Toda hora suplementaria hasta 68 horas se liquida con 35% de recargo; sobre 68 horas, al 100% [Seguro].
- **Quincenal**: Colaboradores mensualizados a tiempo completo sin ausencias perciben el 50% de su salario en Q1 y el 50% en Q2, independientemente de si el mes finaliza en día 28, 29, 30 o 31 [Probable].
- **Mensual**: Ciclo integral del día 1 al último día del mes calendario con liquidación consolidada [Seguro].
- **Factor Legal Diario y Horario**:
  - `Salario Diario = Salario Mensual / 23.83` (Art. 138 Código de Trabajo RD) [Seguro].
  - `Salario Hora = Salario Diario / Horas Jornada Diaria` (ej. `Salario Mensual / 190.64` para jornada de 8 horas) [Seguro].
  - `Salario Minuto = Salario Hora / 60` [Seguro].

### 5.2. Descuento por Tardanzas (Arts. 185 y 201 Código de Trabajo RD)
- **Prohibición de multas y retenciones automáticas**: El empleador no puede imponer multas ni realizar deducciones salariales automáticas no autorizadas [Seguro].
- **Principio de proporcionalidad estricta minuto a minuto**: Quedan prohibidos los redondeos abusivos en contra del empleado (ej. penalizar con 1 hora un retraso de 15 minutos) [Seguro].
- **Flujo de revisión y contradicción**: El sistema detecta y consolida las tardanzas como una propuesta de novedad en la pre-nómina. El descuento económico solo surte efecto cuando RRHH lo revisa, valida y carga formalmente, brindando oportunidad al colaborador de justificar fuerza mayor o diligencia externa autorizada [Seguro].
- **Fórmula legal**:
  $$\text{Valor Minuto} = \frac{\text{Salario Mensual}}{23.83 \times \text{Horas Jornada} \times 60}$$
  $$\text{Descuento Tardanza} = \text{Valor Minuto} \times \text{Minutos de Tardanza Aprobados}$$
- **Transparencia**: Todo descuento aplicado debe figurar explícitamente en el volante de pago detallando los minutos imputados y la tarifa aplicada [Seguro].

### 5.3. Feriados Trabajados (Art. 205 Ley 16-92)
- **Principio de subordinación y control de costes**: Un marcaje en día feriado no genera recargo automático, evitando sobrecostos por asistencias no requeridas.
- **Autorización expresa obligatoria**: Requiere validación y aprobación formal de RRHH basada en necesidad operativa del turno o rol [Seguro].
- **Fórmula legal (Día al doble)**:
  $$\text{Salario Diario} = \frac{\text{Salario Mensual}}{23.83}$$
  $$\text{Remuneración Jornada Feriada} = \text{Salario Diario} + (\text{Salario Diario} \times 1.00) = \text{Salario Diario} \times 2$$
  El recargo del 100% adicional se agrega formalmente a los ingresos devengados [Seguro].

### 5.4. Régimen de Retención de ISR Configurable (DGII Ley 11-92)
- El ISR sobre asalariados es un tributo anual de retención mensual administrado por la DGII [Seguro].
- **Ajustes de Empresa**: Cada tenant configura su modalidad:
  - **Opción A (Dividida / Prorrateada)**: Retención del 50% proyectado en la primera quincena y ajuste definitivo en la segunda quincena con los ingresos variables acumulados del mes [Probable].
  - **Opción B (Cierre de Mes)**: Retención total del 100% de la cuota en el último corte del mes calendario [Probable].

### 5.5. Formatos Bancarios de Dispersión Priorizados
- Los lotes de pago electrónico se generan según la siguiente prioridad técnica de exportación:
  1. **Banreservas**: Formato TXT de nómina institucional (Prioridad 1) [Seguro].
  2. **Banco BHD**: Formato TXT multi-crédito empresarial (Prioridad 2) [Seguro].
  3. **Banco Popular Dominicano**: Formato TXT estándar de pagos masivos (Prioridad 3) [Seguro].

### 5.6. Topes Cotizables de la Seguridad Social (TSS Ley 87-01)
- Topes normativos fijados por el CNSS sobre el salario mínimo nacional cotizable:
  - AFP: Tope de 20 salarios mínimos cotizables [Seguro].
  - SFS: Tope de 10 salarios mínimos cotizables [Seguro].
  - SRL: Tope de 40 salarios mínimos cotizables [Probable].
- Deducciones del empleado: AFP 2.87%, SFS 3.04% aplicadas hasta el tope correspondiente [Seguro].

---

## 6. Fuera de Alcance (Exclusiones de esta Fase)

1. Dispersión bancaria automática mediante conexión directa API host-to-host (se suministran archivos planos TXT validados) [Seguro].
2. Cálculo y finiquito de prestaciones laborales por desahucio, dimisión o despido con preaviso y auxilio de cesantía (alcance de módulo posterior) [Seguro].
3. Integración telemática directa con el sistema SIRLA del Ministerio de Trabajo para planillas DGT-3 y DGT-4 [Seguro].
4. Soporte multi-divisa (la nómina opera exclusivamente en Pesos Dominicanos `DOP`) [Seguro].
5. Declaración jurada automática interactiva en la oficina virtual de DGII (IR-3 / IR-4) [Seguro].

---

## 7. Métricas de Éxito del Módulo

| Métrica | Objetivo Medible | Método de Verificación |
|---|---|---|
| **Tiempo de Generación** | < 5 segundos para nóminas de hasta 200 empleados | Medición en servidor / logs de ejecución de cálculo de pre-nómina |
| **Tiempo de Procesamiento Administrativo** | Reducción del tiempo de cierre de periodo de > 6 horas a < 15 minutos para RRHH | Medición de tiempos de usuario y seguimiento operativo |
| **Exactitud de Cálculos Fiscales y Laborales** | 100% de coincidencia (cero centavos de discrepancia) en TSS (Ley 87-01) e ISR (DGII) frente al simulador oficial | Suite de pruebas unitarias automatizadas contra casos patrón validados |
| **Integridad Legal en Tardanzas y Feriados** | 0 descuentos de tardanza y 0 recargos de feriado aplicados sin confirmación expresa y auditada de RRHH | Verificación en base de datos (`AuditLog` y novedades vinculadas a usuario validador) |
| **Inmutabilidad Post-Cierre** | 0 modificaciones de asistencia permitidas en periodos con estado "CERRADO" | Pruebas de regresión y estrés sobre `assertPeriodOpen` |
| **Adopción de Volantes Digitales** | > 85% de colaboradores consultando su volante digital sin requerir impresión física | Telemetría de consulta y descarga en portal de empleado |

---

## 8. Preguntas Abiertas

*No existen preguntas abiertas de negocio pendientes en esta iteración*: las definiciones de periodicidad (Semanal, Quincenal, Mensual), esquema configurable de ISR por empresa, tratamiento de tardanzas como novedades validadas minuto a minuto, aprobación expresa de feriados trabajados y priorización de formatos bancarios (Banreservas -> BHD -> Popular) han sido resueltas formalmente por el dueño del proyecto mediante decisión mandatoria [Seguro].

---

Spec formalmente aprobada por el dueño. Lista para el UX Designer.
