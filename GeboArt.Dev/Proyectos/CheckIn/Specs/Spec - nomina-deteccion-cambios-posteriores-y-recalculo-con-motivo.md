---
tipo: spec
proyecto: CheckIn
estado: pendiente-aprobacion
fecha: 2026-11-12
autor: product-owner
tags: [checkin, spec]
---
# Spec - Nómina: detección de cambios posteriores y recálculo con motivo

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] (§2.5 I-NP-1..8, §4.4, §4.6) · [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - valor-hora-jornada-y-horas-extra-semanales|Fix 0.2.3]] · [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - eliminar-descuentos-tardanza-y-hallazgos-cr-021|Fix 0.2.2]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Decisión valor hora]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Decisión baja por Novedad]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]]

Idea del dueño (2026-11-12, textual): "algo mejor que recalcular es que la nómina pueda detectar si hay novedades post-generación de la nómina que no fueron consideradas en la nómina generada o algo parecido; entonces ahí considerar recalcular y/o que haga el recálculo automáticamente indicando el porqué se recalculó."

---

## 0. Diagnóstico del estado actual (verificado en código, 2026-11-12)

| # | Hallazgo | Certeza | Impacto |
|---|---|---|---|
| D-1 | La pre-nómina es una **foto**: al crear el periodo se calculan y guardan los items; después nada avisa si cambian marcajes, feriados, salario, jornada o reglas. Solo el botón "Recalcular" (`generatePayrollCalculation`) la pone al día, a ciegas. | [Seguro] | RRHH no sabe si la pre-nómina que revisa o cierra está al día. Es el pendiente abierto "Recalcular los periodos abiertos" del 0.2.3. |
| D-2 | El registro de auditoría del recálculo (`payroll.recalculate`) guarda solo los totales nuevos: sin "antes", sin motivo, sin desglose por colaborador. | [Seguro] | No se puede explicar por qué cambió el neto de un colaborador. |
| D-3 | Recalcular un periodo `REOPENED` lo deja en `IN_REVIEW`: se pierde la marca de que fue reabierto. | [Seguro] | Pierde trazabilidad de la rectificación (el contador `reopenCount` sí persiste). |
| D-4 | Las propuestas de recargo de feriado (`HOLIDAY_OVERTIME` en `PROPOSED`) solo se generan al **crear** el periodo; recalcular no las crea ni las actualiza. | [Seguro] | Un feriado registrado o un marcaje aprobado en feriado después de crear el periodo no produce propuesta de recargo: riesgo de **pagar de menos** (Art. 205). |
| D-5 | Recalcular usa el salario, tipo de salario y jornada **vigentes hoy** del colaborador (no hay contratos versionados hasta la 3A). | [Seguro] | Un cambio de salario con vigencia posterior al periodo altera el periodo abierto al recalcular. Lo resuelve la 3A (`EmploymentContract`). |
| D-6 | Los marcajes de un periodo `CLOSED` no se pueden aprobar, rechazar ni editar (`assertPeriodOpen`). Feriados, salario, jornada, redondeo de la empresa y versión del software sí pueden cambiar sin bloqueo. | [Seguro] para marcajes; [Probable] para el resto (no se halló guarda equivalente). | En periodos cerrados la obsolescencia viene sobre todo de feriados, Novedades retroactivas, contratos y reglas. |
| D-7 | El cálculo de horas extra usa una **ventana de contexto**: la semana lunes-domingo completa que cruza el inicio o el fin del periodo (Fix 0.2.3, B-1). | [Seguro] | Un marcaje aprobado fuera del periodo, pero dentro de esa semana de borde, puede cambiar las extra del periodo. |
| D-8 | Los items no guardan con qué versión de reglas de cálculo se generaron. | [Seguro] | No se puede saber qué periodos abiertos quedaron calculados con el motor anterior al 0.2.3. |
| D-9 | Estados reales del periodo: `DRAFT`, `IN_REVIEW`, `CLOSED`, `REOPENED`. En esta Spec, **"abierto"** = `DRAFT`, `IN_REVIEW` o `REOPENED`. | [Seguro] | — |
| D-10 | La 3A (ServicePeriod, Novedades, contratos versionados, prorrateo) **no está implementada** en el código todavía. | [Seguro] | Los motivos de la 3A se especifican aquí pero solo se pueden entregar cuando la 3A exista (ver §5 y P-8). |

## 1. Objetivo

Que RRHH sepa en todo momento si una pre-nómina está **al día** con los datos que la originan y, cuando no lo está, **por qué** (qué cambió, quién lo cambió, a qué colaboradores afecta y cuánto). El recálculo deja de ser un botón a ciegas y pasa a ser un evento explicado y auditable; un periodo cerrado nunca cambia en silencio. Beneficiarios: Gestión Humana / RRHH (control y cierre), el ADMIN (rectificaciones auditadas) y el colaborador (cobra lo que corresponde a su tiempo trabajado).

## 2. Conceptos de negocio

- **Insumo del cálculo**: todo dato del que depende el importe de un item. Catálogo cerrado en §2.1.
- **Periodo al día / desactualizado**: un periodo está **al día** si ningún insumo cambió después de su último cálculo; si alguno cambió, está **desactualizado** y acumula una lista de **motivos pendientes**.
- **Motivo**: un cambio concreto en un insumo (categoría, qué entidad, fecha y hora del cambio, quién lo hizo, colaboradores afectados).
- **Recálculo**: nuevo cálculo del periodo que consume todos los motivos pendientes y deja un **registro de recálculo** con antes/después.
- **Propuesta de diferencias** (solo periodos cerrados): simulación del recálculo que **no modifica** el periodo y solo informa.

### 2.1 Catálogo de motivos (insumos que vuelven obsoleto un periodo)

| Código | Cambio posterior al último cálculo | Alcance que lo hace relevante | Disponible |
|---|---|---|---|
| MAR-APR | Marcaje que pasa a `APPROVED` (alta directa, aprobación de un `PENDING`) | Fecha del marcaje dentro del periodo **o de su ventana de contexto semanal** (D-7), de un colaborador incluido o incluible | Fase 1 |
| MAR-REJ | Marcaje que deja de estar `APPROVED` (rechazado, anulado) | Igual que MAR-APR | Fase 1 |
| MAR-EDI | Marcaje aprobado con hora o tipo editados | Igual que MAR-APR (fecha antigua o nueva) | Fase 1 |
| FER | Feriado creado, editado o eliminado | Fecha dentro del periodo o de su ventana de contexto | Fase 1 |
| COL-SAL | Cambio de tipo de salario o monto | Colaborador incluido en el periodo | Fase 1 (en Fase 2 solo si el contrato versionado tiene vigencia que solapa el periodo) |
| COL-JOR | Cambio de jornada diaria o tope semanal | Colaborador incluido en el periodo | Fase 1 (en Fase 2, por vigencia) |
| EMP-RED | Cambio del redondeo de marcajes de la empresa | Todos los periodos abiertos de la empresa | Fase 1 |
| REG | Cambio de versión de las reglas de cálculo (motor, factores, parámetros TSS/ISR) o encendido/apagado del prorrateo | Todos los periodos abiertos de la empresa | Fase 1 |
| ELG | Colaborador que pasa a ser incluible o deja de serlo (alta, baja, reingreso) | Solape con el periodo | Fase 1 con el criterio actual (0.2.1); Fase 2 con `ServicePeriod` |
| NOV | Novedad de terminación registrada, anulada o dejada sin efecto, con fecha efectiva dentro del periodo o anterior a su fin | Colaborador afectado | Fase 2 (3A) |
| CON | Contrato o tramo de horario creado o cerrado con vigencia que solapa el periodo | Colaborador afectado | Fase 2 (3A) |

**No vuelven obsoleto el periodo** (no cambian importes): cambios de tolerancia de tardanza (I-NP-3: la tardanza no afecta la nómina), de nombre, foto, sucursal, dispositivo o PIN. Los **ajustes manuales** ya recalculan el item del colaborador al guardarse (comportamiento vigente) y quedan registrados como motivo informativo `AJU` en el siguiente registro de recálculo, sin marcar el periodo como desactualizado. Datos bancarios: ver P-6.

## 3. Historias de usuario, criterios de aceptación y prioridad

### HU-1 · Detectar que el periodo está desactualizado (Must)
Como RRHH, quiero ver en la lista y en el detalle de la nómina si un periodo está desactualizado y por qué, para no revisar ni cerrar una pre-nómina que no refleja los datos actuales.

- **CA-1.1** Dado un periodo `IN_REVIEW` calculado a las 10:00, cuando a las 11:00 un supervisor aprueba un marcaje `PENDING` del 2026-11-05 (dentro del periodo), entonces en la siguiente carga del detalle el periodo muestra el estado "Desactualizado" con 1 motivo `MAR-APR` que indica colaborador, fecha del marcaje, quién lo aprobó y la hora de la aprobación.
- **CA-1.2** Dado un periodo del 2026-11-09 al 2026-11-22, cuando se aprueba un marcaje del domingo 2026-11-08 (fuera del periodo pero en la semana de contexto), entonces el periodo queda desactualizado con motivo `MAR-APR` marcado "semana de borde".
- **CA-1.3** Dado un periodo abierto, cuando se registra un feriado con fecha dentro del periodo, entonces el periodo queda desactualizado con motivo `FER` que nombra el feriado y su fecha, y la cantidad de colaboradores con horas ese día.
- **CA-1.4** Dado un periodo abierto con 3 colaboradores, cuando se cambia el salario de 1 de ellos, entonces aparece 1 motivo `COL-SAL` que nombra solo a ese colaborador; los otros 2 no figuran como afectados.
- **CA-1.5** Dado un periodo abierto, cuando cambia algo del catálogo "no obsoleta" (§2.1), entonces el periodo sigue "Al día" y no se registra motivo.
- **CA-1.6** Dado un periodo abierto con 5 motivos pendientes, cuando se consulta la lista de periodos, entonces el periodo muestra la insignia "Desactualizado (5)" y el resto de los periodos al día no muestra insignia.
- **CA-1.7** Dado un cambio relevante para 2 periodos abiertos (ventana de contexto compartida), entonces ambos quedan desactualizados con el mismo motivo.
- **CA-1.8** Dado un periodo con 500 colaboradores y 200 motivos pendientes, cuando se abre el detalle, entonces el estado y la lista de motivos se muestran en ≤ 2 s en el entorno de staging.

### HU-2 · Recalcular con motivo y ver el antes/después (Must)
Como RRHH, quiero recalcular un periodo desactualizado y ver qué cambió por colaborador, para validar las diferencias antes de cerrar.

- **CA-2.1** Dado un periodo desactualizado, cuando RRHH pulsa "Recalcular", entonces el sistema muestra antes de aplicar: la lista de motivos y, por colaborador afectado, bruto, deducciones de ley, neto y horas (ordinarias, extra 35 %, extra 100 %, nocturnas, feriado) antes y después; RRHH confirma o cancela. Cancelar no altera nada.
- **CA-2.2** Dado que RRHH confirma, entonces el periodo queda "Al día", los motivos pasan a "Aplicados" y se crea 1 registro de recálculo (HU-4).
- **CA-2.3** Dado un periodo "Al día", cuando RRHH pulsa "Recalcular", entonces se permite (recálculo de verificación), con motivo obligatorio escrito por el usuario (mínimo 10 caracteres), y el registro indica "Sin cambios detectados" si las cifras no varían.
- **CA-2.4** Dado un colaborador cuyo neto **disminuye** con el recálculo, entonces su fila se resalta y la confirmación exige marcar "Revisé las disminuciones" (casilla) antes de aplicar.
- **CA-2.5** Dado un periodo `REOPENED`, cuando se recalcula, entonces sigue en `REOPENED` (corrige D-3) hasta un nuevo cierre.
- **CA-2.6** Dado que mientras RRHH revisaba la vista previa entró un motivo nuevo, cuando confirma, entonces el sistema rechaza la confirmación con el mensaje "Hubo cambios nuevos; revise la vista previa actualizada" y no aplica nada.

### HU-3 · Preservar ajustes manuales y propuestas de feriado (Must)
Como RRHH, quiero que el recálculo respete las decisiones que ya tomé sobre ajustes, para no perder trabajo ni pagar de menos.

- **CA-3.1** Dado un periodo con ajustes `APPROVED`, `CONDONED` y `REJECTED`, cuando se recalcula, entonces conservan estado, monto, concepto, justificación y revisor sin cambios (0 diferencias).
- **CA-3.2** Dado un feriado o un marcaje en feriado que entró después de crear el periodo (D-4), cuando se recalcula, entonces se crea la propuesta `HOLIDAY_OVERTIME` en `PROPOSED` con el recargo correspondiente (diurno 1.00, nocturno 1.30 sobre el valor hora) y el motivo que la originó.
- **CA-3.3** Dada una propuesta `HOLIDAY_OVERTIME` aún `PROPOSED` cuyo cálculo cambia, entonces se actualiza su monto y queda en el registro con antes/después.
- **CA-3.4** Dado un recargo de feriado ya `APPROVED` cuyo valor recalculado difiere, entonces el monto aprobado **no** se modifica y se muestra el aviso "Recargo aprobado (RD$ X) difiere del recalculado (RD$ Y)" para decisión de RRHH.
- **CA-3.5** En ningún recálculo se crea, sugiere ni prellena un ajuste de categoría deducción a partir de asistencia (I-NP-1, I-NP-6). Verificable con test: 0 ajustes `DEDUCTION` creados por el sistema en cualquier recálculo.
- **CA-3.6** Dado un colaborador que deja de ser incluible (ELG) y su item existe, entonces el item **no** se borra en silencio: se marca "Revisar inclusión" y RRHH decide; la decisión queda en el registro.

### HU-4 · Registro auditable del recálculo (Must)
Como ADMIN o auditor, quiero consultar el historial de recálculos de un periodo, para explicar cada cambio de importe.

- **CA-4.1** Cada recálculo deja un registro con: periodo, fecha y hora, disparador (usuario con nombre y rol, o "Sistema" con la regla que lo disparó), modo (manual, automático, verificación), estado del periodo antes y después, versión de reglas antes y después, lista de motivos aplicados (código, entidad, fecha del cambio, autor del cambio), y por colaborador afectado bruto, deducciones, neto y horas antes/después; totales del periodo antes/después.
- **CA-4.2** El detalle del periodo ofrece "Historial de recálculos" ordenado del más reciente al más antiguo; cada entrada se abre en ≤ 1 clic y muestra el motivo en texto legible ("Se recalculó porque: se aprobó 1 marcaje de Juan Pérez del 05/11 y se registró el feriado del 06/11").
- **CA-4.3** Los registros no se pueden editar ni borrar desde la aplicación por ningún rol.
- **CA-4.4** El registro respeta las restricciones de datos de salud (ADR 020 §7.2): un motivo `NOV` de clase SALUD se muestra como "Novedad reservada a Gestión Humana" a quien no esté autorizado.
- **CA-4.5** Un recálculo sin motivos pendientes ni texto del usuario no se puede registrar (no hay recálculo sin porqué).

### HU-5 · Bloqueo de cierre con periodo desactualizado (Must)
Como dueño, quiero que no se pueda cerrar una nómina desactualizada, para que lo exportado al banco y a la TSS refleje los datos vigentes.

- **CA-5.1** Dado un periodo con ≥ 1 motivo pendiente, cuando RRHH intenta cerrarlo, entonces el cierre se rechaza con "La nómina tiene N cambios sin aplicar; recalcule antes de cerrar" y enlace a la lista de motivos.
- **CA-5.2** Dado un periodo al día, el cierre funciona como hoy.
- **CA-5.3** Si entra un motivo entre la apertura del diálogo de cierre y la confirmación, el cierre se rechaza (0 periodos cerrados con motivos pendientes, verificable por consulta).

### HU-6 · Cambios posteriores al cierre: propuesta, nunca recálculo silencioso (Must)
Como ADMIN, quiero saber si después de cerrar un periodo cambió algo que lo afecta, para decidir con datos si reabro y rectifico.

- **CA-6.1** Dado un periodo `CLOSED`, cuando cambia un insumo relevante (p. ej. `FER`, `COL-SAL`, `REG`, `NOV`), entonces el periodo muestra "Cambios posteriores al cierre (N)" y sus importes, items, exportaciones y volantes **no cambian** (0 diferencias verificables).
- **CA-6.2** Dado ese periodo, cuando el ADMIN pulsa "Ver diferencias", entonces ve una propuesta con antes/después por colaborador y totales, rotulada "Simulación: no modifica la nómina cerrada", y la consulta queda auditada.
- **CA-6.3** Desde la propuesta, el ADMIN o SUPER_ADMIN puede reabrir con la reapertura auditada existente (motivo obligatorio); el motivo de reapertura se precarga con el resumen de los motivos y es editable. HR no puede reabrir (regla vigente).
- **CA-6.4** Las diferencias **a cargo del trabajador** se muestran solo como información; el sistema no propone ninguna deducción por ellas (I-NP-6).
- **CA-6.5** Ningún proceso automático recalcula un periodo `CLOSED` (verificable por test y por auditoría: 0 registros de recálculo sobre periodos en estado `CLOSED`).

### HU-7 · Periodos calculados con reglas anteriores (Must)
Como RRHH, quiero saber qué periodos abiertos se calcularon con una versión de reglas anterior, para ponerlos al día tras un cambio normativo o un fix del motor (caso actual: 0.2.3).

- **CA-7.1** Cada cálculo deja constancia de la versión de reglas usada.
- **CA-7.2** Cuando la versión vigente difiere, todos los periodos abiertos quedan desactualizados con motivo `REG` "Reglas de cálculo actualizadas de vA a vB" y un enlace a la nota de cambios.
- **CA-7.3** Los periodos abiertos creados antes de existir esta función se tratan como "versión de reglas desconocida" y quedan desactualizados con motivo `REG` en la primera carga.
- **CA-7.4** Los periodos cerrados con versión anterior muestran solo el aviso informativo de HU-6, sin cambio de importes.

### HU-8 · Recálculo automático en periodos abiertos (Should; sujeto a P-1)
Como RRHH, quiero que el sistema pueda recalcular solo los periodos abiertos cuando cambian sus insumos, indicando el porqué, para no tener que hacerlo a mano.

- **CA-8.1** La opción se activa por empresa en Configuración, **desactivada por defecto**, y solo ADMIN puede cambiarla (cambio auditado).
- **CA-8.2** Con la opción activa, el recálculo automático solo aplica a periodos `DRAFT` e `IN_REVIEW`; nunca a `REOPENED` ni `CLOSED`.
- **CA-8.3** Si el recálculo automático **disminuye** el neto de algún colaborador, no se aplica: el periodo queda desactualizado y espera la confirmación de RRHH (HU-2, CA-2.4).
- **CA-8.4** Cada recálculo automático genera su registro con disparador "Sistema" y los motivos, y un aviso visible en el detalle ("Recalculado automáticamente el 12/11 a las 15:04 porque…") hasta que RRHH lo marque como visto.
- **CA-8.5** Los cambios recibidos en un intervalo de 5 minutos se agrupan en un solo recálculo automático por periodo.

### HU-9 · Avisos en la interfaz (Must)
Como RRHH, quiero avisos claros y no intrusivos, para actuar sin buscar.

- **CA-9.1** Detalle del periodo: banner con estado ("Al día" / "Desactualizado (N)" / "Cambios posteriores al cierre (N)"), resumen de motivos agrupados por código y botón de acción según rol y estado.
- **CA-9.2** Tabla de colaboradores del periodo: indicador por fila en los colaboradores afectados por motivos pendientes y filtro "Solo afectados".
- **CA-9.3** Panel o lista de nómina: insignia por periodo (CA-1.6).
- **CA-9.4** Volante: si el item se recalculó después de su primer cálculo, muestra "Última actualización: fecha y hora" (sin detalle de motivos).
- **CA-9.5** Los textos cumplen el design system vigente y el contraste WCAG 2.1 AA ya exigido en el proyecto.

### HU-10 · Volante explicado al colaborador (Could)
Como colaborador, quiero ver en mi volante que mi pago fue corregido y la razón general, para entender una diferencia. — Depende de las notificaciones de la Etapa 3B; se especifica aparte.

### Won't (esta iteración)
- Recalcular automáticamente periodos cerrados o reabiertos.
- Generar ajustes retroactivos en el periodo siguiente (ver P-3).

## 4. Invariantes que esta Spec no puede romper

- **I-NP-1..8 (ADR 020 §2.5):** el recálculo solo mide tiempo; ningún motivo produce descuentos, multas ni ajustes de deducción prellenados; la tardanza no es insumo de nómina; una omisión de marcaje no rebaja automáticamente (el asalariado cobra el nominal y se avisa a GH).
- **Ajustes manuales (vigente):** justificación obligatoria; no se editan ajustes `LATE_DEDUCTION` heredados; ajustes de periodos cerrados no se alteran; el recálculo conserva el estado de cada ajuste (HU-3).
- **Cierre inmutable (ADR 004/006):** los marcajes de periodos cerrados no cambian; la reapertura es solo ADMIN/SUPER_ADMIN con motivo y queda auditada.
- **Fix 0.2.3:** el recálculo usa las mismas reglas que la creación (redondeo de la empresa, semana de contexto, feriado por día calendario, jornada guardada en el item para los ajustes).

## 5. Fases propuestas

- **Fase 1 (sobre el modelo actual):** HU-1, HU-2, HU-3, HU-4, HU-5, HU-6, HU-7, HU-9 con los motivos MAR-*, FER, COL-*, EMP-RED, REG, ELG (criterio 0.2.1). Resuelve el pendiente "Recalcular los periodos abiertos" del 0.2.3 con trazabilidad.
- **Fase 2 (con la 3A integrada):** motivos NOV y CON, ELG por `ServicePeriod`, vigencias de contrato en COL-*, prorrateo en REG, restricción de salud en el registro (CA-4.4).
- **Fase 3 (opcional):** HU-8 recálculo automático, si el dueño lo aprueba (P-1).

## 6. Fuera de alcance

- Ajustes retroactivos automáticos en el periodo siguiente por diferencias de periodos cerrados.
- Rectificativas ante la TSS o la DGII y reexportación automática de archivos bancarios.
- Notificaciones al colaborador por correo, WhatsApp o push (Etapa 3B).
- Disputas y regularización de marcaje, y alertas del Art. 42 (Etapa 3C).
- Versionado histórico de la configuración de la empresa (tolerancia, redondeo) para reportes de asistencia (riesgo §4.5 del ADR 020).
- Cambiar las reglas de cálculo en sí (horas, recargos, prorrateo): esta Spec solo detecta y explica sus efectos.

## 7. Métricas de éxito

| Métrica | Umbral |
|---|---|
| Motivos del catálogo Fase 1 cubiertos por tests de detección (cambio → periodo desactualizado con el motivo correcto) | 100 % (11 códigos en Fase 2) |
| Falsos positivos: cambios "no obsoleta" que marcan un periodo | 0 en la suite |
| Periodos cerrados con motivos pendientes al momento del cierre | 0 (consulta de verificación) |
| Recálculos sobre periodos `CLOSED` | 0 |
| Recálculos sin al menos 1 motivo o texto del usuario | 0 |
| Registros de recálculo con antes/después por cada colaborador cuyo neto cambió | 100 % |
| Ajustes `APPROVED`/`CONDONED`/`REJECTED` alterados por un recálculo | 0 |
| Ajustes de deducción creados por el sistema en recálculos | 0 (I-NP-6) |
| Tiempo de carga del estado y motivos con 500 colaboradores y 200 motivos (staging) | ≤ 2 s |
| Periodos abiertos existentes marcados con motivo `REG` tras el despliegue | 100 % |

## 8. Riesgos

- [Probable] **Ruido de avisos:** en periodos con mucha aprobación de marcajes, el banner puede mostrar cientos de motivos. Mitigación: agrupar por código y colaborador (CA-9.1).
- [Probable] **Cambios mientras se revisa:** dos personas aprobando marcajes y recalculando a la vez. Mitigación: CA-2.6 y CA-5.3.
- [Seguro] **D-5:** hasta la 3A, un cambio de salario con efecto futuro afecta al periodo abierto al recalcular. Mitigación en Fase 1: el motivo `COL-SAL` lo hace visible y la vista previa lo muestra antes de aplicar.
- [Especulando] **Recálculo automático percibido como "el sistema cambió mi nómina":** por eso desactivado por defecto, sin disminuciones automáticas y con aviso persistente (HU-8).
- [Probable] **Cambios fuera de la aplicación** (scripts, cargas directas a la base de datos) no se detectarían como motivos. Mitigación: la huella de versión de reglas y una verificación de "recálculo de verificación" (CA-2.3); el ADR debe decidir si detecta también por comparación de resultados.
- [Seguro] **Dependencia de la 3A** para NOV y CON: si la 3A cambia su modelo, la Fase 2 se reajusta.

## 9. Preguntas abiertas para el dueño (con recomendación)

1. **P-1 Recálculo automático.** ¿Lo quiere (HU-8) o basta con detectar y recalcular con 1 clic con el motivo autogenerado? **Recomendación:** Fase 1 sin automático; HU-8 como Fase 3, por empresa, apagado por defecto, solo `DRAFT`/`IN_REVIEW` y sin aplicar disminuciones de neto.
2. **P-2 Cierre con cambios pendientes.** ¿Se bloquea siempre o se permite cerrar con una justificación? **Recomendación:** bloquear siempre, sin excepción; descartar un marcaje aprobado o un feriado puede pagar de menos.
3. **P-3 Diferencias de periodos cerrados.** ¿Solo reabrir y rectificar, o también llevar la diferencia como ajuste al periodo siguiente? **Recomendación:** en esta iteración solo propuesta + reapertura auditada. El ajuste en el periodo siguiente, en una Spec aparte, solo para diferencias **a favor** del trabajador como ingreso propuesto; las diferencias a cargo del trabajador solo se informan (I-NP-6) y requieren validación del abogado antes de cualquier tratamiento.
4. **P-4 Quién recalcula.** Hoy recalcula cualquier rol que pase `requireManager` [Probable: ADMIN, SUPER_ADMIN, HR y quizá SUPERVISOR]. **Recomendación:** recalcular, ADMIN, SUPER_ADMIN y HR; ver diferencias de cerrados, ADMIN, SUPER_ADMIN y HR; reabrir, solo ADMIN y SUPER_ADMIN (regla vigente); SUPERVISOR solo ve el estado.
5. **P-5 Semana de borde.** ¿Un cambio en la semana de contexto fuera del periodo marca el periodo como desactualizado? **Recomendación:** sí (afecta las horas extra, D-7).
6. **P-6 Datos bancarios.** Se congelan al crear el item y el recálculo hoy no los actualiza. ¿Un cambio de cuenta marca el periodo? **Recomendación:** no como motivo de importes; aviso separado "Datos bancarios cambiaron" antes de cerrar o exportar, y actualización solo con confirmación de RRHH en periodos abiertos.
7. **P-7 Versión de reglas.** ¿Marcar todos los periodos abiertos como desactualizados en cada cambio del motor? **Recomendación:** sí, solo cuando cambie la versión de reglas de cálculo (no en cada versión del software).
8. **P-8 Ubicación en el roadmap.** ¿Antes, dentro o después de la 3A? **Recomendación:** Fase 1 ya (antes de seguir con la 3A), porque cierra el pendiente "Recalcular periodos abiertos" del 0.2.3 con trazabilidad; Fase 2 dentro del alcance de la 3A.
9. **P-9 Retención del historial de recálculos.** **Recomendación:** igual que la auditoría actual, sin borrado mientras exista el periodo; plazo legal mínimo a confirmar con el abogado (no se inventa aquí).
10. **P-10 Recargo de feriado aprobado que difiere.** **Recomendación:** no tocar el aprobado; avisar a RRHH (CA-3.4).
11. **P-11 Colaborador que deja de ser incluible.** **Recomendación:** no borrar el item en silencio; "Revisar inclusión" con decisión de RRHH registrada (CA-3.6).
12. **P-12 Volante.** ¿Mostrar "Última actualización" al colaborador? **Recomendación:** sí, sin detalle de motivos (CA-9.4); el detalle explicado al colaborador queda para la Etapa 3B.

---

Spec lista para aprobación del dueño.
