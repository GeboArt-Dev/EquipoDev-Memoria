---
tipo: adr
numero: 021
estado: propuesto
proyecto: CheckIn
fecha: 2026-11-12
autor: architect
version-objetivo: 0.4.0
condiciones-activacion: [revision-abogado-colegiado-plantillas, cr-checklist-legal-aprobado, verdad-del-consentimiento-verificada, etapa-3a-integrada]
tags: [checkin, adr]
---

# ADR 021: Plantillas de documentos legales. Contrato individual por tiempo indefinido y consentimiento Ley 172-13

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn (índice)]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - plantillas-documentos-legales-contrato-consentimiento|Spec plantillas de documentos legales (aprobada)]] · Decisiones del dueño: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes §3.3]] · Plantillas de origen: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Contrato Individual de Trabajo por tiempo Indefinido|Contrato individual por tiempo indefinido]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Formulario Consentimiento de datos personales y sensibles|Formulario de consentimiento Ley 172-13]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Ruta y Uso de Documentos|Ruta y uso de documentos]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020 (Etapa 3A)]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 014 - Sistema de Colaboradores Onboarding con OCR Biometria Facial y Enrolamiento OTP|ADR 014]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 011 - Marcaje con Selfie y Validacion Facial Antisuplantacion|ADR 011]] · Legal: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - inventario-datos-novedades-para-abogado|Ficha legal]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - validacion-abogado-anexo-a|Validación del anexo A]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Lega - Ratificación de Calculos|Ratificación de cálculos]] · Decisión: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - valor-hora-jornada-normal-y-recargos-rd|Valor hora, jornada normal y recargos RD]]

> **Estado: propuesto. Requiere la aprobación del dueño.** Ningún desarrollo empieza sin ella. El uso real en producción queda además detrás de dos flags nuevos (`CHECKIN_FLAG_LEGAL_DOCUMENTS` y `CHECKIN_FLAG_DATA_CONSENT`) y de la **compuerta legal**: revisión escrita de un abogado colegiado de las dos plantillas base, incluidas las variantes que fija este ADR (§2.6 y §11).
>
> **Diagnóstico en una frase.** `[Seguro]` La feature cabe sobre el modelo de la Etapa 3A sin duplicarlo (contratos versionados, horario base, servicio, flags y concesión HR), con 1 dependencia nueva (generador de PDF de servidor), 2 migraciones aditivas, un motor de plantillas sin ejecución de código y una puerta de consentimiento que **sustituye el bloqueo actual del marcaje** por una vía alternativa sin biometría.

---

## 0. Pre-flight y diagnóstico

### 0.1 Memoria

- `[Seguro]` `Aprendizajes/Hipotesis-Validadas.md` del proyecto (H1 a H4: onboarding, canales, coste y OTP) no contiene ningún patrón invalidado que coincida con las alternativas de este ADR. La carpeta compartida `Aprendizajes/` no tiene entradas. No se descarta ninguna alternativa por grounding histórico.
- `[Seguro]` Decisiones vinculantes aplicadas: I-NP-1 a I-NP-8 y ius variandi (ADR 020 §2.5); datos de salud solo `HEALTH_AUTHORIZED` (P-ADR-12, ADR 020 §5.14); baja solo por Novedad; jornada normal por colaborador (Decisión valor hora, P-ADR-13); el Código de Trabajo es la fuente legal obligatoria (memoria del dueño); idioma español; sin atribución a Claude en git; versionado semántico (`/feature` → versión menor: **0.4.0**, después de la 0.3.0 de la 3A).
- `[Seguro]` Decisiones del dueño de Pendientes §3.3: Spec aprobada con las recomendaciones de P-2 a P-8, P-10, P-13 a P-17, P-19 y P-20; P-1 (3 días calendario con adelanto al día hábil anterior); P-9 (horario distinto por día se corrige en el borrador); P-11 (lista cerrada de estado civil); P-12 (contraste con el PDF, este paso 0); P-18 (`HAS_HOMOLOGATED_INTERNAL_REGULATIONS` y OCTAVA A/B); P-21 (bloqueo de menores de 18 con mensaje fijo). **Decisión nueva del dueño (2026-11-12, vía orquestador):** variante de la cláusula TERCERA `SCHEDULE_MODE = FIXED | VARIABLE_ROTATING` (§2.6.3).

### 0.2 Stack

- `[Seguro]` Next.js 16.4.5 App Router, React 19.3, Prisma 6.19.3 sobre PostgreSQL 16, zod 4, date-fns-tz, Tailwind v4, lucide-react, recharts, jose y `node:crypto` (`package.json` del working tree, versión 0.3.0 por la 3A sin commit).
- `[Seguro]` No hay ninguna librería de PDF. Los documentos imprimibles actuales (volante de pago, reportes) son HTML con `@media print` y `window.print()` ("Imprimir / Guardar PDF") en `src/components/payroll/payslip-document.tsx` y `src/app/globals.css`.

### 0.3 Paso 0 legal: contraste con el PDF del Código de Trabajo del dueño

Fuente: PDF del Código de Trabajo del dueño (ruta registrada en la memoria `checkin-codigo-trabajo-fuente-legal`), edición de la Secretaría de Estado de Trabajo, texto extraído con `pdftotext` al directorio temporal de la sesión (nunca al repositorio). Las citas son literales; las páginas son las de la edición impresa. `[Seguro]` en todo el texto citado; la columna "Lectura para el diseño" lleva su propia certeza.

| Art. | Texto literal (extracto relevante) | Lectura para el diseño |
|---|---|---|
| **16** (p. 32) | "Las estipulaciones del contrato de trabajo, así como los hechos relativos a su ejecución o modificación pueden probarse por todos los medios." | `[Seguro]` Base de la redacción nueva de la SEXTA y de las horas extra: el registro en CheckIn no es prueba exclusiva (I-NP-8). |
| **17** (p. 32) | "El menor emancipado, o el menor no emancipado que haya cumplido 16 años de edad, se reputan mayores de edad para los fines del contrato de trabajo. El menor no emancipado, mayor de 14 años y menor de 16 puede, celebrar contrato de trabajo [...] con la autorización de su padre y de su madre [...]" | `[Seguro]` El bloqueo de menores de 18 (P-21) es **más estricto** que la ley (que habilita desde 16, y desde 14 con autorización): es una decisión de prudencia del dueño, no una exigencia del Art. 17. El mensaje aprobado se mantiene literal. `[Probable]` La Resolución 52/2004 no está en el PDF y no se pudo contrastar. |
| **20** (p. 32) | "Cuando el contrato de trabajo conste por escrito, sus modificaciones deberán hacerse en igual forma." | `[Seguro]` Base del aviso CA-4.7 ("puede requerir una adenda"). |
| **21** (p. 33) | "El trabajador o el empleador que no sepa o no pueda firmar suplirá su firma válidamente fijando sus señas digitales en las actas relativas al contrato o a su ejecución o modificación. En este caso, las actas deberán además ser firmadas por dos testigos, los cuales certificarán que han sido leídas a las partes y que éstas las han aprobado en la forma indicada." | `[Seguro]` Confirma CA-3.4. El bloque de testigos debe incluir la **certificación de lectura y aprobación**, no solo nombre y cédula (§2.6.6). |
| **22** (p. 33) | "De todo contrato de trabajo por escrito se harán cuatro originales: uno para cada una de las partes, y los otros dos para ser remitidos por el empleador al Departamento de Trabajo o a la autoridad local que ejerza sus funciones, **dentro de los tres días de su fecha**." | `[Seguro]` Cuatro originales (CA-3.3 y P-2). `[Seguro]` El texto dice **"tres días"**, sin "hábiles", y los cuenta **desde la fecha del contrato** ("de su fecha"), no desde la firma. La plantilla ("tres (3) días hábiles siguientes a su firma") **no tiene respaldo literal** y se corrige. `[Seguro]` La decisión del dueño (3 días calendario con adelanto al día hábil anterior) **no contradice** el texto: nunca produce una fecha límite posterior a la literal; es igual o más estricta. `[Probable]` El Art. 495 (los días no laborables no se computan y el plazo que vence en día no laborable se prorroga) rige "los plazos de procedimientos para las actuaciones que deban practicar las partes" (Libro del procedimiento) y no se aplica de forma clara a esta remisión administrativa; si se aplicara, alargaría el plazo, así que la regla del dueño sigue siendo segura. |
| **24** (pp. 33-34) | "El contrato de trabajo escrito enunciará: 1. Los nombres y apellidos, nacionalidad, edad, sexo, estado civil, domicilio y residencia **de los contratantes** y las menciones legales de sus cédulas personales de identidad; 2. El servicio que el trabajador se obliga a prestar y las horas y el lugar en que deba hacerlo; 3. La retribución que habrá de percibir el trabajador con indicación de lo que gana por unidad de tiempo, por unidad de obra o de cualquier otra manera, y la forma, tiempo y lugar del pago; 4. La duración del contrato, si es por cierto tiempo, [...] o la mención de que se hace por tiempo indefinido; 5. Lo demás que las partes puedan convenir de acuerdo con la ley. Contendrá las firmas de las partes o sus señas digitales y las firmas de los testigos, si a ello hubiere lugar, según se prevé en el artículo 20." | Ver **variables obligatorias del Art. 24** justo debajo. `[Seguro]` **No exige "profesión u oficio"**: no se añade esa variable (P-12 resuelto). `[Seguro]` El ord. 5 remite al "artículo 20", pero el contenido (señas digitales y testigos) es el del Art. 21: errata del texto legal; la plantilla cita el Art. 21. |
| **34** (p. 35) | "Todo contrato de trabajo se presume celebrado por tiempo indefinido. Los contratos de trabajo celebrados por cierto tiempo o para una obra o servicio determinados, deben redactarse por escrito." | `[Seguro]` La plantilla cita "Arts. 24 ord. 4, 26 y 34" en la QUINTA: correcto. |
| **26 y 27** (p. 34) | 26: "Cuando los trabajos son de naturaleza permanente el contrato que se forma es por tiempo indefinido." 27: "Se consideran trabajos permanentes los que tienen por objeto satisfacer necesidades normales, constantes y uniformes de una empresa." | `[Seguro]` La QUINTA reproduce la definición del Art. 27; se añade su cita. |
| **36, 37 y 38** (pp. 35-36) | 36: "El contrato de trabajo obliga a lo expresamente pactado y a todas las consecuencias que sean conforme con la buena fe, la equidad, el uso o la ley." 37: disposiciones supletorias incluidas, modificables "con el objeto de favorecer al trabajador". 38: "Son nulas las cláusulas que tengan por objeto la renuncia o limitación de los derechos que acuerda este Código en beneficio de los trabajadores [...]" | `[Seguro]` OCTAVA correcta. `[Probable]` Una cláusula que condicione el pago de horas extra trabajadas a una autorización previa sería nula por el Art. 38: refuerza la corrección de §2.6.3. |
| **42** (p. 36) | "El empleador sólo puede aplicar las siguientes medidas disciplinarias: 1. Amonestación; 2. Anotación de las faltas con valoración de su gravedad en el registro del trabajador." | `[Seguro]` Ninguna cláusula puede prever multas ni descuentos (I-NP-1). |
| **43** (pp. 36-37) | "Los sistemas de controles personales del trabajador destinados a la protección de los bienes del empleador deben siempre salvaguardar la dignidad del trabajador [...] deben ser puestos en conocimiento del Departamento de Trabajo [...]" | `[Especulando]` Si un tribunal considerara la biometría facial un "sistema de control personal", la empresa debería comunicarlo al Departamento de Trabajo. Pregunta para el abogado (P-ADR21-14). |
| **44 ord. 7** (p. 37) | "Guardar rigurosamente los secretos técnicos, comerciales o de fabricación [...] así como de los asuntos administrativos reservados [...] tanto mientras dure el contrato de trabajo como después de su terminación" | `[Seguro]` SÉPTIMA, párrafo de confidencialidad, correcto. |
| **133** (pp. 61-62) | "Para que el reglamento interior de trabajo pueda ejecutarse deben llenarse los siguientes requisitos: 1. Imprimirse o escribirse con caracteres fácilmente legibles; 2. Fijarse en los lugares más visibles del establecimiento; 3. Depositarse en la oficina del Departamento de Trabajo o de la autoridad local que ejerza sus funciones, que recibirá dos ejemplares y firmará los que el empleador necesite." | `[Seguro]` El Código no usa la palabra "homologado": exige **depósito**. La OCTAVA A dice "depositado conforme al Art. 133" y la interfaz rotula el booleano como "Reglamento Interior depositado en el Ministerio de Trabajo (Art. 133)". El nombre técnico `HAS_HOMOLOGATED_INTERNAL_REGULATIONS` se conserva (decisión P-18). |
| **146** (p. 64) | "Jornada de trabajo es todo el tiempo que el trabajador no puede utilizar libremente, por estar a la disposición exclusiva de su empleador." | `[Seguro]` Base de "tiempo de trabajo efectivamente prestado" en las cláusulas de horas extra. |
| **147** (pp. 64-65) | "La duración normal de la jornada de trabajo es la determinada en el contrato. No podrá exceder de ocho horas por día ni de cuarenta y cuatro horas por semana. **La jornada semanal de trabajo terminará a las doce horas meridiano del día sábado.** No obstante, el Secretario de Estado de Trabajo podrá disponer mediante resolución [...] que la jornada semanal de determinados establecimientos termine a una hora diferente [...]" | `[Seguro]` Bloqueo de emisión si el horario supera 8 h/día o 44 h/semana (CA-2.5). `[Seguro]` Hallazgo nuevo: el trabajo después del sábado a las 12:00 m. requiere una resolución del Ministerio; el sistema no la conoce, así que emite un **aviso** (no un bloqueo). |
| **148** (p. 65) | "La jornada de trabajo en tareas o condiciones declaradas peligrosas o insalubres no podrá exceder de seis horas diarias ni de treinta y seis horas semanales. Esta jornada reducida no implica reducción del salario [...]" | `[Seguro]` La validación usa el tope del colaborador (`dailyNormalHours`, `weeklyOrdinaryCap`), que ya modela 6/36. |
| **149** (p. 65) | "Jornada diurna es la comprendida entre las siete de la mañana y las nueve de la noche. Jornada nocturna es la comprendida entre las nueve de la noche y las siete de la mañana. Jornada mixta [...] siempre que el período nocturno sea menor de tres horas; en caso contrario se reputa jornada nocturna." | `[Seguro]` El Párrafo III de la variante rotativa ("entre las 9:00 p. m. y las 7:00 a. m.") coincide con el Art. 149. `[Seguro]` El motor de nómina paga el 15 % por cada hora entre 21:00 y 07:00 (Decisión valor hora), lo que es igual o más favorable que la regla de la jornada mixta: coherente. |
| **150** (p. 65) | "La disposición del artículo 147 no es aplicable, salvo convención en contrario: 1. A los trabajadores que actúan como representantes o mandatarios del empleador; 2. A los [...] puestos de dirección o de inspección; [...] Tampoco es aplicable a los trabajadores que ejecuten labores intermitentes [...] no pueden permanecer más de diez horas diarias" | `[Seguro]` Fase 1 no modela estas excepciones: bloquea por encima de 8/44 (o del tope del colaborador). Backlog (P-ADR21-10). |
| **151** (p. 65) | Tiempo de trabajo efectivo: a disposición exclusiva, inactividad ajena a su voluntad, alimentación cuando se exige permanecer. | `[Seguro]` Citado junto al 146 en la redacción de horas extra. |
| **152** (p. 65) | "El horario de la jornada es establecido libremente en el contrato." | `[Seguro]` Respalda las dos variantes de la TERCERA (horario fijo y rol de turnos). |
| **156** (p. 66) | "Las horas de trabajo rendidas en exceso de la jornada normal y en los días declarados legalmente no laborables, deben ser pagadas, **sin excepción alguna** extraordinariamente al trabajador [...]" | `[Seguro]` Base literal para retirar la "autorización previa" como condición de pago (CA-10.2). |
| **157** (p. 66) | "La jornada debe ser interrumpida por un período intermedio de descanso, el cual no puede ser menor de una hora, después de cuatro horas consecutivas de trabajo, y de hora y media después de cinco. [...] no es aplicable a las empresas de funcionamiento continuo. Por acuerdo entre el empleador y sus trabajadores, se pueden establecer jornadas corridas de trabajo, siempre que no excedan de diez horas diarias en las actividades comerciales y de nueve, en las industriales [...]" | `[Seguro]` La variante rotativa cita el 157 correctamente ("pausas para alimentación legalmente prescritas"). `[Probable]` Para el horario fijo, una pausa menor de 60 min con más de 4 h consecutivas genera un **aviso** (no bloqueo), porque la jornada corrida pactada y el funcionamiento continuo son excepciones que el sistema no conoce. |
| **159** (pp. 66-67) | "Todo empleador está obligado a fijar en lugar visible de su establecimiento, un cartel sellado por la autoridad local de Trabajo, con estas indicaciones: 1. Las horas de principio y fin de la jornada de cada trabajador; 2. Los períodos intermedios de descanso en la jornada; 3. Los días de descanso semanal de cada trabajador." | `[Seguro]` Deber administrativo de la empresa. Este ADR solo lo **recuerda** en la emisión de la variante rotativa; no lo automatiza (no hay Spec). |
| **161** (p. 67) | "El empleador está obligado a llevar registros, conforme a modelos aprobados por el Departamento de Trabajo, en los cuales deben hacerse las siguientes menciones relativas a cada trabajador: 1. Horario de trabajo; 2. Interrupciones del trabajo y sus causas; 3. Horas trabajadas en exceso de la jornada; 4. Monto de las remuneraciones debidas; 5. Edad y sexo." | `[Seguro]` Refuerza la base legal para tratar sexo y edad. `[Probable]` CheckIn ayuda a llevar esos registros, pero no es un "modelo aprobado por el Departamento de Trabajo": ningún texto debe afirmarlo. |
| **162** (p. 67) | "La Secretaría de Estado de Trabajo puede autorizar la distribución de las horas de trabajo en un período mayor de una semana, a condición de que la duración media [...] no exceda de cuarenta y cuatro horas por semana y de que en ningún caso las horas diarias de trabajo excedan de diez." | `[Seguro]` La variante rotativa distribuye las horas **dentro de cada semana**; promediar entre semanas exige autorización ministerial. Se propone añadir "de cada semana" al texto (§2.6.3). |
| **163** (p. 67) | "Todo trabajador tiene derecho a un descanso semanal **ininterrumpido de treinta y seis horas**. Este descanso será el convenido entre las partes y puede iniciarse cualquier día de la semana. A falta de convención expresa, se inicia a partir del sábado a mediodía." | `[Seguro]` La validación de CA-2.6 pasa de "al menos un día libre" a "**36 h consecutivas libres** en la semana del horario" (un día libre de 24 h puede no bastar). |
| **164 y 165** (pp. 67-68) | 164: trabajar en el descanso da opción entre +100 % o descanso compensatorio. 165: "Los días declarados no laborables por la Constitución o las leyes, son de descanso remunerado [...]" | `[Seguro]` Sin impacto en las plantillas; ya modelado en la nómina. |
| **192, 193, 195** (pp. 72-73) | 192: salario "pagado por hora, por día, por semana, por quincena o por mes". 193: "El monto del salario es el que haya sido convenido en el contrato [...] No puede ser, en ningún caso, inferior al tipo de salario mínimo legalmente establecido." 195: "El salario puede pagarse por unidad de tiempo, por unidad de obra, por comisión [...]" | `[Seguro]` TIPO_SALARIO por unidad de tiempo. `[Probable]` El sistema no tiene tabla de salarios mínimos: no valida el Art. 193 (riesgo declarado). |
| **196** (p. 73) | "El pago del salario debe efectuarse personalmente al trabajador en día de trabajo [...] Salvo convención en contrario, se hace en el lugar donde presta servicios el trabajador. [...] Se prohibe el pago del salario mediante la expedición y entrega de fichas, vales, tarjetas, certificados u otras formas." | `[Probable]` La acreditación bancaria pactada en la CUARTA es la "convención en contrario" del Art. 196. Se mantiene, a confirmar por el abogado. |
| **198** (p. 73) | "El salario no puede ser pagado por períodos mayores de un mes. Los trabajadores que devengan salarios por hora o por día deben ser pagados semanalmente, salvo acuerdo en contrario de las partes." | `[Seguro]` Refuerza P-8: DAILY y HOURLY necesitan una variante propia. |
| **201** (p. 74) | "El pago del salario puede ser objeto de estos descuentos: 1. Los autorizados por la ley; 2. Los relativos a cuotas sindicales, previa autorización escrita del trabajador; 3. Los anticipos de salarios hechos por el empleador; 4. Los relativos a créditos otorgados por instituciones bancarias con la recomendación y garantía del empleador [...] no más de la sexta parte del salario mensual [...]; 5. Los relativos a los aportes del trabajador a planes de pensiones privados." | `[Seguro]` Hallazgo: la plantilla admite "aquellas [deducciones] expresamente autorizadas por escrito por el empleado bajo los límites del Código", que es **más amplio** que la lista cerrada del Art. 201. La CUARTA se reescribe con la lista literal (§2.6.4). |
| **203** (pp. 74-75) | "1. Por cada hora o fracción de hora trabajada en exceso de la jornada y hasta sesenta y ocho horas por semana, con un aumento no menor del treinta y cinco por ciento sobre el valor de la hora normal; 2. Por cada hora o fracción de hora trabajada en exceso de sesenta y ocho horas por semana, con un aumento no menor de ciento por ciento [...]" | `[Seguro]` Cláusulas de horas extra citan el 203 sin condiciones. |
| **204** (p. 75) | "Los salarios correspondientes a las horas de la jornada nocturna deben pagarse a los trabajadores con un aumento no menor del quince por ciento sobre el valor de la hora normal." | `[Seguro]` Párrafo III de la variante rotativa. |
| **245, 246, 247** (p. 82) | 245: "Se prohibe el trabajo de menores de catorce años." 246: menores de 16 no trabajan de noche (12 h consecutivas). 247: "La jornada de trabajo de los menores de dieciséis años no puede exceder, en ninguna circunstancia, de seis horas diarias." | `[Seguro]` Coherente con el backlog `YOUTH_EMPLOYMENT_CONTRACT` del dueño. |

**Variables obligatorias del Art. 24 (P-12 resuelto).** `[Seguro]` Para **cada contratante**: nombres y apellidos, nacionalidad, edad, sexo, estado civil, domicilio y residencia, y las menciones de su cédula. Además: servicio, **horas** y lugar (ord. 2); retribución por unidad de tiempo con forma, tiempo y lugar de pago (ord. 3); duración o mención "por tiempo indefinido" (ord. 4); firmas o señas digitales y testigos (ord. 5). **No exige** profesión u oficio. `[Probable]` Cuando el empleador es una persona jurídica, el "contratante" es la sociedad (razón social, RNC, domicilio social), y los datos personales del representante son una práctica notarial, no una exigencia literal: se capturan nombre, cédula, nacionalidad y cargo, y el texto conserva "mayor de edad". Se pregunta al abogado si el representante debe llevar además sexo, estado civil y domicilio (P-ADR21-2).

**Plazo del Art. 22 (P-1).** `[Seguro]` La ley dice "dentro de los tres días de su fecha": días sin calificar, contados desde la fecha del contrato. La regla del dueño (3 días calendario, y si el tercero cae en sábado, domingo o feriado, el día hábil inmediato anterior) **está respaldada**: es una lectura literal o más estricta. Lo que la ley **contradice** es la plantilla ("tres (3) días hábiles siguientes a su firma"): se corrige a "dentro de los tres (3) días de su fecha".

### 0.4 Hallazgos verificados en el código que condicionan el diseño

| # | Hallazgo | Evidencia | Impacto |
|---|---|---|---|
| H21-1 | `[Seguro]` Hoy, sin consentimiento biométrico y con selfie exigida, **el marcaje se bloquea** con 403 `BIOMETRIC_CONSENT_REQUIRED`, en BYOD y en quiosco. Esto contradice CA-5.4 y el carácter libre del consentimiento (R-5). | `src/app/api/punches/route.ts:68-76`, `src/app/api/kiosk/punch/route.ts:133-140` | La puerta nueva **sustituye** ese 403 por la vía alternativa sin biometría (D-11), detrás de `CHECKIN_FLAG_DATA_CONSENT`. |
| H21-2 | `[Seguro]` El consentimiento actual es un único booleano con versión libre (`version` por defecto "2026.1" que **envía el cliente**), sin finalidades, sin huella del contenido mostrado, sin canal ni dispositivo. | `src/app/api/employee/biometric-consent/route.ts:8-37` | Se sustituye por eventos de consentimiento con versión y hash calculados en el servidor (D-9). |
| H21-3 | `[Seguro]` La clave de cifrado cae en `SESSION_SECRET` o en una **clave de prueba fija en el código** si falta `BIOMETRIC_ENCRYPTION_KEY`. | `src/lib/domain/biometrics/crypto.ts:7, 21-26` | El consentimiento no puede afirmar "AES-256" con una clave de prueba. Tarea B21-3: fallo cerrado en producción. |
| H21-4 | `[Seguro]` Las selfies se suben **sin cifrar** a un bucket privado, con URL firmada de 15 min; sin credenciales de Supabase, el almacén es **un mapa en memoria** (no persiste). El dueño decidió no usar Supabase (P-ADR-15). | `src/lib/domain/storage/supabase-storage.ts:14-15, 61-72` | El consentimiento no puede describir el almacenamiento ni la conservación de las fotos de marcaje hasta que el dueño decida dónde viven (P-ADR21-8). |
| H21-5 | `[Seguro]` `selfieRetentionDays` (30/60/90/180) solo se configura: no hay ningún proceso que borre selfies. | `src/lib/admin/company-validation.ts:58`, grep sin otros usos | Ídem H21-4: no se afirma ningún plazo de borrado de fotos. |
| H21-6 | `[Seguro]` El borrado de la plantilla facial a los 12 meses solo ocurre **al reingresar** (decisión perezosa); nadie borra la plantilla de quien salió y no vuelve. | `src/lib/employment/tx-lifecycle.ts:222-291` | Para que el consentimiento diga "se elimina a los 12 meses de la terminación", hace falta la purga periódica (B21-11, sobre el cron de reconciliación de la 3A). |
| H21-7 | `[Seguro]` Ya existen `validateRnc` (DGII, 9 y 11 dígitos) y la validación de cédula (`cedula-rd.ts`). No existe conversión de montos a letras. | `src/lib/domain/rnc.ts`, `src/lib/domain/cedula-rd.ts` | Se reutilizan; `amount-words.ts` es nuevo. |
| H21-8 | `[Seguro]` La 3A ya trae `EmploymentContract` (modalidad), `BaseScheduleSegment` (copia del horario), `ServicePeriod`, `flags.ts`, `health-access.ts` y `btree_gist`. `dailyNormalHours` y `weeklyOrdinaryCap` siguen en `Employee`. `ShiftTemplate.kind` (FIXED/ROTATING/FLEXIBLE) existe pero está "sin uso". | `prisma/schema.prisma:126-201, 303-382, 743-813`; `src/lib/flags.ts`; migraciones `20261113000000` a `20261113020000` | Este ADR **no duplica** contratos ni horarios: los lee. Las migraciones nuevas van después de las de la 3A (§4.1). |
| H21-9 | `[Seguro]` El saneador de auditoría solo oculta credenciales y datos de salud. | `src/lib/admin/audit-sanitizer.ts:3-18` | Se amplía con los datos personales del contrato (CA-8.2). |
| H21-10 | `[Seguro]` `Branch` no tiene dirección postal; `Company.address` es libre y puede no ser el domicilio social; no hay razón social, representante ni correo de RRHH. | `prisma/schema.prisma:203-276` | Campos aditivos (§4). |
| H21-11 | `[Seguro]` No hay documento UX de esta feature en `UX/`. | Glob del vault | F21-* dependen de una UX previa (P-ADR21-15). |

---

## 1. Contexto: historias cubiertas

- **Fase 1 (Must):** HU-1 (datos que faltan), HU-2 (contrato desde plantilla), HU-3 (vista previa y PDF), HU-4 (estados y plazo de depósito), HU-5 (consentimiento como puerta de la biometría), HU-8 (auditoría), HU-9 (roles) y HU-10 (coherencia con "el sistema solo mide tiempo").
- **Fase 2:** HU-7 (personalización por empresa con cláusulas bloqueadas y editables), HU-6 (consentimiento de salud como puerta de los soportes médicos, con la etapa de licencias), P-15 (acceso del colaborador a sus documentos) y P-16 (escaneo del original, Could).
- **Fuera:** HU-11 (Adenda y Reglamento Interior), plantillas de tiempo determinado y obra, firma electrónica, depósito electrónico, salarios DAILY y HOURLY (P-8), menores de 18 (P-21).
- **Decisión nueva del dueño:** variante `VARIABLE_ROTATING` de la TERCERA (amplía P-9).

---

## 2. Decisión

### 2.1 Resumen

1. **Plantillas como datos, no como código** (D-1). Cada plantilla es un JSON estructurado de bloques (título, párrafo, lista, firma) con marcadores `{{CLAVE}}` y **variantes cerradas** (`SCHEDULE_MODE`, `REGULATIONS_CLAUSE`, `SIGNATURE_MODE`). Las versiones base viven en el repositorio como datos versionados; cada empresa recibe una copia inmutable por versión.
2. **Motor de composición puro y de una sola pasada** (D-2): sustitución literal contra un **catálogo cerrado de variables** con resolutor, validador y formateador por clave. Sin expresiones, sin bucles, sin plantillas anidadas, sin HTML. Clave desconocida o valor con `{{`/`}}` → error.
3. **Documento emitido congelado** (D-3): al emitir se guarda el cuerpo compuesto y los valores (cifrados AES-256-GCM) y un **hash SHA-256 canónico**. El PDF se regenera siempre desde esa copia; nada posterior lo altera.
4. **Ciclo** `DRAFT → ISSUED → SIGNED → DEPOSITED`, con `ANNULLED` desde ISSUED o SIGNED; protegido por trigger en Postgres (D-5).
5. **PDF de servidor** con `pdfkit` (D-6): tamaño carta, "Página X de Y" **por ejemplar**, pie con número, versión y huella; contrato en **4 ejemplares rotulados**, consentimiento físico en 2; borrador con marca "BORRADOR: sin validez".
6. **Plazo del Art. 22** como función pura (D-7), calculado al leer (sin cron), desde la fecha del documento.
7. **Consentimiento Ley 172-13 por finalidad** (D-9): eventos inmutables de aceptación y revocación con versión, hash del contenido mostrado, canal y dispositivo; cachés en `Employee` para la puerta del marcaje.
8. **Puerta previa sin bloqueo del marcaje** (D-11): ninguna captura biométrica sin (b) vigente; sin (b), el colaborador marca con código y PIN, sin selfie, y el marcaje nunca tiene efecto salarial por esa causa.
9. **Reutilización de la 3A** (D-12): `EmploymentContract` es el registro formal del contrato; `BaseScheduleSegment` alimenta el horario; `ServicePeriod` decide si se puede emitir; `flags.ts` y `health-access.ts` se extienden.
10. **Dos flags nuevos** (D-13) y **compuerta legal** de abogado colegiado (§11).

### 2.2 Modelo de dominio

```mermaid
erDiagram
  Company ||--o{ CompanyLegalRepresentative : "1 vigente, con historial"
  Company ||--o{ DocumentTemplate : "1 por tipo"
  DocumentTemplate ||--o{ DocumentTemplateVersion : "versiones inmutables"
  DocumentTemplateVersion ||--o{ LegalDocument : "emitido con"
  Employee ||--o{ LegalDocument : "contratos y consentimientos"
  EmploymentContract ||--o{ LegalDocument : "contrato formal (3A), modalidad INDEFINITE"
  ServicePeriod ||--o{ LegalDocument : "relación vigente al emitir"
  CompanyLegalRepresentative ||--o{ LegalDocument : "firmante del empleador"
  Employee ||--o{ DataConsentEvent : "ACCEPT / REVOKE por finalidad"
  DocumentTemplateVersion ||--o{ DataConsentEvent : "texto mostrado"
  LegalDocument ||--o| DataConsentEvent : "firma física del formulario"
  Device ||--o{ DataConsentEvent : "dispositivo de aceptación"
```

**Ciclo de vida del documento:**

```mermaid
stateDiagram-v2
  [*] --> DRAFT: generar (ADMIN/HR, flag LEGAL_DOCUMENTS)
  DRAFT --> DRAFT: completar datos R / cambiar variante (valores E y C en vivo)
  DRAFT --> [*]: descartar (único borrado permitido)
  DRAFT --> ISSUED: emitir (0 faltantes, validaciones legales OK, congela y calcula hash)
  ISSUED --> SIGNED: registrar firma (fecha) → calcula fecha límite Art. 22
  SIGNED --> DEPOSITED: registrar depósito (fecha + referencia del sello); fuera de plazo = marca, no bloquea
  ISSUED --> ANNULLED: anular (nota 5-500)
  SIGNED --> ANNULLED: anular (nota 5-500)
  DEPOSITED --> [*]
  ANNULLED --> [*]
```

El consentimiento físico usa `DRAFT → ISSUED → SIGNED` (no se deposita: custodia interna, según la guía de ruta). `SIGNED` en un consentimiento crea el `DataConsentEvent` de canal `PHYSICAL_SIGNATURE`.

**Puerta del consentimiento en la biometría:**

```mermaid
sequenceDiagram
  participant C as Colaborador (BYOD / quiosco)
  participant S as Servidor
  participant DB as Postgres
  C->>S: inicia enrolamiento o marcaje con selfie
  S->>DB: biometricConsentState(employee, versión vigente, ahora)
  alt (b) vigente
    S-->>C: captura permitida (enrolar o comparar)
  else sin (b), versión anterior dentro de la gracia de 30 días
    S-->>C: captura permitida + pedir nueva versión tras el marcaje
  else sin (b) o revocado
    S-->>C: 200 consentRequired + formulario (GET /api/employee/data-consent)
    C->>S: acepta (b) → POST con versionKey y contentHash
    S->>DB: DataConsentEvent ACCEPT + caché en Employee (misma tx)
    Note over C,S: si no acepta, marca con código y PIN, sin selfie (D-11); 0 imágenes capturadas
  end
```

### 2.3 Componentes y archivos

**Nuevos, dominio puro (sin Prisma ni Next), `src/lib/domain/legal-docs/`:**
- `catalog.ts`: catálogo cerrado de variables (§2.5) con `key`, etiqueta, origen E/C/R/K, ordinal del Art. 24, documentos y variantes donde aplica, validador zod, formateador, longitud máxima y sensibilidad.
- `engine.ts`: `parseTemplate` (marcadores y variantes), `validateTemplateVersion` (claves desconocidas, obligatorias del Art. 24, cláusulas bloqueadas intactas, patrón de citas y ejemplos), `compose(version, variant, values)` → bloques de texto plano, y `findResiduals(blocks)` (CA-2.3).
- `amount-words.ts`: `amountToSpanishWords(cents: bigint)` (§2.5.2).
- `schedule-clause.ts`: `proposeScheduleMode`, `deriveFixedSchedule(segment | perDayInput)`, `validateSchedule` (Arts. 147, 148, 157, 163) y formateo de horas en 12 h.
- `deposit-deadline.ts`: `depositDeadline(documentDate, signedOn, holidays)` y `depositStatus(today, …)` (§2.7).
- `age.ts`: edad en años cumplidos a una fecha local.
- `nationalities.ts`: ISO 3166-1 alfa-2 → gentilicio femenino singular ("dominicana", "venezolana", "haitiana"), que concuerda con "de nacionalidad".
- `civil-status.ts`: `SOLTERO | CASADO | UNION_LIBRE | DIVORCIADO | VIUDO` → texto concordado con el sexo ("soltero"/"soltera", "unión libre").
- `canonical-hash.ts`: serialización canónica (claves ordenadas, sin espacios, cadenas NFC) y SHA-256.
- `state-machine.ts`: transiciones permitidas por tipo de documento.
- `visibility.ts`: `projectDocumentForRole` y `projectConsentForRole` (§6.1), únicas funciones que deciden qué ve cada rol.
- `base-templates/contrato-indefinido.ts` y `base-templates/consentimiento-172-13.ts`: **datos** de las versiones base limpias (§2.6), con `baseKey`, `legalReview: { reviewer, colegiatura, date } | null`.

**Nuevos, servidor (`server-only`), `src/lib/legal-docs/`:**
- `context.ts`: `loadDocContext(tx, companyId, employeeId, onDate)` → DTO tipado. **Solo** selecciona `Company`, `CompanyLegalRepresentative`, `Branch`, `Employee`, `ServicePeriod`, `EmploymentContract` y `BaseScheduleSegment`. Nunca `Punch`, `PayrollItem`, `PayrollAdjustment` ni reportes (I-NP, CA-10.1).
- `tx.ts`: `createDraftTx`, `updateDraftTx`, `discardDraftTx`, `issueDocumentTx`, `recordSignatureTx`, `recordDepositTx`, `annulDocumentTx`, `ensureCompanyTemplatesTx` (copia perezosa de las versiones base).
- `pdf.ts`: render con `pdfkit` desde los bloques congelados o del borrador.
- `consent.ts`: `biometricConsentState`, `assertBiometricCaptureAllowed`, `acceptConsentTx`, `revokeConsentTx`, `recordPhysicalConsentTx`.
- `queries.ts`: listado con filtros y estados de plazo, línea de tiempo del colaborador y diferencias con el contrato firmado (CA-4.7).
- `crypto.ts`: cifrado del contenido congelado con la clave de `BIOMETRIC_ENCRYPTION_KEY` reutilizando `encryptBiometricTemplate` (sin dependencia nueva).

**Nuevos, app:**
- `src/app/admin/documentos/page.tsx` (listado, Bento de conteos), `src/app/admin/documentos/[id]/page.tsx` (borrador, vista previa, acciones), `src/app/admin/documentos/actions.ts` (server actions de §5).
- `src/app/api/legal-documents/[id]/pdf/route.ts` (descarga).
- `src/app/api/employee/data-consent/route.ts` y `src/app/api/kiosk/data-consent/route.ts`.
- `src/app/marcar/data-consent-dialog.tsx` (sustituye a `biometric-consent-dialog.tsx` con el flag encendido).

**Modificados:**
- `prisma/schema.prisma` y dos migraciones nuevas (§4).
- `src/lib/flags.ts`: `FeatureFlag` añade `"LEGAL_DOCUMENTS" | "DATA_CONSENT"`; el mensaje de `FeatureDisabledError` pasa a depender del flag.
- `src/app/api/punches/route.ts`, `src/app/api/kiosk/punch/route.ts`, `src/app/api/onboarding/complete/route.ts` y la ruta de re-enrolamiento del quiosco: `assertBiometricCaptureAllowed` y vía alternativa (D-11).
- `src/app/api/employee/biometric-consent/route.ts`: con `DATA_CONSENT` encendido responde 410 `USE_DATA_CONSENT`; apagado, sin cambios.
- `src/app/admin/configuracion/*`: pestaña "Datos legales de la empresa" y representante; la pestaña Privacidad deja editable `biometricConsentText` solo con el flag apagado.
- `src/app/admin/sucursales/*`: dirección postal.
- Ficha del colaborador (`src/app/admin/empleados/[id]/page.tsx` de la 3A): pestañas "Datos del contrato" y "Documentos".
- `src/lib/admin/audit-sanitizer.ts`: claves personales del contrato (§6.4).
- `src/lib/domain/biometrics/crypto.ts`: fallo cerrado en producción sin `BIOMETRIC_ENCRYPTION_KEY` (H21-3).
- `src/lib/employment/reconcile.ts` (3A): purga de plantillas faciales a los 12 meses de la terminación (H21-6).
- `next.config.*`: `serverExternalPackages: ["pdfkit"]` si el empaquetado lo requiere (B21-0).
- `src/lib/admin/modules.ts`: entrada "Documentos" en el menú (ADMIN y HR).

### 2.4 Motor de plantillas (D-1, D-2)

**Formato de la plantilla (contrato ilustrativo, no es código de producción):**

```json
{
  "baseKey": "contrato-indefinido@2026.11-r1",
  "docType": "EMPLOYMENT_CONTRACT_INDEFINITE",
  "blocks": [
    { "id": "PARTES_EMPLEADOR", "kind": "paragraph", "locked": true, "art24": [1],
      "text": "De una parte, la entidad {{RAZON_SOCIAL_EMPRESA}}, [...]" },
    { "id": "TERCERA", "kind": "clause", "locked": true, "art24": [2],
      "variants": { "selector": "SCHEDULE_MODE",
        "options": { "FIXED": [ { "kind": "paragraph", "text": "..." } ],
                     "VARIABLE_ROTATING": [ { "kind": "paragraph", "text": "..." } ] } } },
    { "id": "FIRMAS", "kind": "signature", "locked": true,
      "variants": { "selector": "SIGNATURE_MODE", "options": { "STANDARD": [], "DIGITAL_MARKS_WITH_WITNESSES": [] } } }
  ]
}
```

**Reglas del motor:**
- Marcador: exactamente `{{` + `[A-Z][A-Z0-9_]{1,59}` + `}}`. Cualquier otra aparición de `{{` o `}}` es error de plantilla.
- **Una sola pasada**: los valores sustituidos nunca se vuelven a analizar. Un valor que contenga `{{`, `}}`, caracteres de control (salvo salto de línea en `jobDuties`) o supere su longitud máxima se rechaza en el validador de la ficha **y** en el motor.
- Normalización NFC, recorte de espacios y colapso de espacios múltiples en todos los valores.
- **Sin HTML ni Markdown en la salida**: el resultado son bloques de texto plano con marcas de énfasis declaradas por el bloque (por ejemplo, negrita en el nombre de la cláusula), nunca por el valor. El PDF los dibuja como texto; la interfaz los pinta con nodos de texto de React (escape automático). Prohibido `dangerouslySetInnerHTML` en `src/app/admin/documentos/**` (test de arquitectura).
- Selectores de variante: lista cerrada (`SCHEDULE_MODE`, `REGULATIONS_CLAUSE`, `SIGNATURE_MODE`). El valor lo decide el servidor (o RRHH dentro de la lista), nunca el texto de la plantilla.
- `validateTemplateVersion` rechaza: clave desconocida (`UNKNOWN_VARIABLE`, CA-7.4); falta de una variable con ordinal del Art. 24 (`MISSING_REQUIRED_VARIABLE`, CA-7.3); bloque `locked` cuyo texto difiere de la versión base (`LOCKED_CLAUSE_MODIFIED`, fase 2); residuos (`[n]`, `(ej.`, `*(`, acentos graves, corchetes de campo `[MAYÚSCULAS]`).
- `findResiduals(blocks)` se ejecuta en **cada emisión** y en un test sobre las dos plantillas base: 0 `{{`, 0 `}}`, 0 `\[\d+\]`, 0 `(ej.`, 0 acentos graves, 0 `\[[A-ZÁÉÍÓÚÑ /]+\]` (CA-2.3).

### 2.5 Catálogo de variables

Leyenda: **E** dato existente · **N** dato nuevo (§4) · **C** calculado · **R** lo completa RRHH en el borrador · **K** constante. "Art. 24" indica el ordinal que la hace obligatoria. Toda variable obligatoria sin valor bloquea la emisión con `MISSING_DATA` y su enlace de corrección (CA-2.2). Las E y C solo se corrigen en su ficha (CA-2.8).

#### 2.5.1 Contrato individual por tiempo indefinido

| Clave | Origen | Fuente o regla | Art. 24 | Validación y formato |
|---|---|---|---|---|
| `RAZON_SOCIAL_EMPRESA` | N | `Company.legalName` | 1 | 2-200; mayúsculas tal como se registró |
| `RNC_EMPRESA` | E | `Company.rnc` | 1 | `validateRnc` (9 dígitos jurídica u 11 física); formato con guiones |
| `DOMICILIO_LEGAL_EMPRESA` | N | `Company.legalAddress` | 1 | 5-250 |
| `NOMBRE_REPRESENTANTE` | N | representante vigente a la fecha del documento | 1 | 3-160 |
| `NACIONALIDAD_REPRESENTANTE` | N | `CompanyLegalRepresentative.nationality` | 1 | ISO alfa-2 → gentilicio (sustituye "dominicano(a)" fijo, P-5) |
| `CEDULA_REPRESENTANTE` | N | `CompanyLegalRepresentative.cedula` | 1 | validación de cédula del colaborador; formato 000-0000000-0 |
| `CARGO_REPRESENTANTE` | N | `CompanyLegalRepresentative.position` | — | 2-120 |
| `DIRECCION_CENTRO_DE_TRABAJO` | N | `Branch.postalAddress` de la sucursal del colaborador a la fecha | 2 | 1-250 (CA-1.3) |
| `NOMBRE_SOFTWARE` | K | "CheckIn" | — | unifica `NOMBRE_SOFTWARE_CONTROL` (SEXTA) y la variable nueva del dueño (TERCERA rotativa) |
| `TRATAMIENTO_TRABAJADOR` | C | `sex` → "el señor" / "la señora" | — | sustituye "el señor/la señora" |
| `NOMBRE_APELLIDOS_TRABAJADOR` | E | `firstName` + `lastName` | 1 | mayúsculas |
| `NACIONALIDAD` | N | `Employee.nationality` | 1 | ISO alfa-2 → gentilicio |
| `EDAD` | C | años cumplidos a la **fecha del documento** desde `birthDate` | 1 | en letras y número: "treinta y dos (32)". **< 18 → `MINOR_BLOCKED`** con el mensaje literal de P-21 |
| `SEXO` | E | `Employee.sex` → "masculino" / "femenino" | 1 | obligatorio para emitir |
| `ESTADO_CIVIL` | N | `Employee.civilStatus` | 1 | enum cerrado (P-11), concordado con el sexo |
| `CEDULA_TRABAJADOR` | E | `Employee.cedula` | 1 | formato 000-0000000-0 |
| `DOMICILIADO_TRABAJADOR` | C | `sex` → "domiciliado y residente" / "domiciliada y residente" | — | sustituye "domiciliado/a y residente" |
| `DIRECCION_RESIDENCIA_TRABAJADOR` | N | `Employee.residenceAddress` | 1 | 5-250; dato personal (§6.1) |
| `TITULO_DEL_PUESTO` | E | `Employee.jobTitle` | 2 | 2-120 |
| `DESCRIPCION_FUNCIONES_PUESTO` | N | `Employee.jobDuties` (P-7, texto libre) | 2 | 10-2 000 |
| `MONTO_SALARIO_NUMEROS` | E | `Employee.salaryAmount` | 3 | "15,450.50" (coma de miles, punto decimal, 2 decimales) |
| `MONTO_SALARIO_LETRAS` | C | `amountToSpanishWords` | 3 | debe representar el mismo valor (CA-2.4) |
| `TIPO_SALARIO` | C | `salaryType`: MONTHLY "mensual", BIWEEKLY "quincenal", WEEKLY "semanal" | 3 | DAILY y HOURLY → `UNSUPPORTED_SALARY_TYPE` (P-8) |
| `FRECUENCIA_PAGO` | E/C | `Company.payFrequency` → "mensual", "quincenal", "semanal" | 3 | — |
| `FECHAS_DE_PAGO` | R | texto de RRHH ("los días 15 y 30 de cada mes") | 3 | 5-120; sustituye el texto de ejemplo |
| `FECHA_INICIO_LABORES` | E | `EmploymentContract.startDate` (INDEFINITE) o, si no hay, `ServicePeriod.startDate` | 4 | "1 de diciembre de 2026" |
| `HORAS_DIARIAS_ORDINARIAS` | E | `dailyNormalHours` (vía `jornadaFor`, §2.11) | 2 | > 0 y ≤ 8 (o ≤ 6 si el tope semanal es 36) |
| `HORAS_SEMANALES_ORDINARIAS` | C | suma semanal del horario (FIXED) | 2 | ≤ `weeklyOrdinaryCap` y ≤ 44 → si no, `SCHEDULE_EXCEEDS_LEGAL` |
| `HORARIO_SEMANAL` | C/R | solo FIXED: "lunes a viernes de 8:00 a. m. a 5:00 p. m. y sábado de 8:00 a. m. a 12:00 m." | 2 | sustituye `DIAS_LABORABLES_SEMANA`, `HORA_ENTRADA` y `HORA_SALIDA` (permite horario distinto por día, P-9) |
| `DURACION_DESCANSO_ALMUERZO` | C/R | solo FIXED: `breakMin` por día ("sesenta (60) minutos") | 2 | aviso Art. 157 |
| `DIA_DESCANSO_SEMANAL` | C/R | día o tramo libre elegido; debe contener 36 h consecutivas libres | 2 | `NO_WEEKLY_REST` si no hay 36 h (Art. 163) |
| `DIAS_ANTICIPACION_TURNO` | N | solo VARIABLE_ROTATING: `Company.shiftNoticeHours` → "cuarenta y ocho (48) horas" | 2 | entero 24-168, por defecto 48 (P-ADR21-3) |
| `CIUDAD_FIRMA` | R | propuesta: `Company.legalCity` | 5 | 2-80 |
| `DIA_FIRMA`, `MES_FIRMA`, `ANO_FIRMA` | R/C | fecha del documento que confirma RRHH; día en letras y número, mes en letras, año en número | 5 | no futura más de 30 días; no anterior a 30 días |
| `NOMBRE_TESTIGO_1/2`, `CEDULA_TESTIGO_1/2` | — | **no se rellenan**: líneas en blanco para escribir a mano | 5 | solo `SIGNATURE_MODE = DIGITAL_MARKS_WITH_WITNESSES` |

**Variantes:** `SCHEDULE_MODE` (FIXED, VARIABLE_ROTATING), `REGULATIONS_CLAUSE` (A si `hasHomologatedInternalRegulations`, B si no; **no** la elige RRHH), `SIGNATURE_MODE` (STANDARD, DIGITAL_MARKS_WITH_WITNESSES, CA-3.4).

`[Seguro]` **Ninguna** variable se alimenta de marcajes, tardanzas, faltas, nómina ni reportes (CA-10.1): `loadDocContext` no las consulta y un test de arquitectura impide importar `src/lib/punch/**`, `src/lib/payroll/**`, `src/lib/reports/**` y `src/lib/domain/payroll*` desde `src/lib/legal-docs/**` y `src/lib/domain/legal-docs/**`.

#### 2.5.2 Monto en letras

- Entrada en centavos enteros (`bigint`), sin flotantes.
- Salida en mayúsculas: "QUINCE MIL CUATROCIENTOS CINCUENTA PESOS DOMINICANOS CON 50/100". Reglas: "UN PESO DOMINICANO" en singular; apócope "VEINTIÚN MIL", "UN MIL" no ("MIL"); "UN MILLÓN DE PESOS" cuando el resto de millones es exacto; "CERO PESOS DOMINICANOS CON 01/100" para 0.01.
- El texto base de la CUARTA pasa a "{{MONTO_SALARIO_LETRAS}} (RD$ {{MONTO_SALARIO_NUMEROS}})" para que "PESOS DOMINICANOS" no se repita.
- Verificación CA-2.4: batería fija de ≥ 30 montos y una prueba de propiedad con un **analizador inverso** de letras a número que solo existe en los tests.

#### 2.5.3 Formulario de consentimiento

| Clave | Origen | Regla |
|---|---|---|
| `RAZON_SOCIAL_EMPRESA`, `RNC_EMPRESA`, `DOMICILIO_LEGAL_EMPRESA` | N/E | iguales que en el contrato |
| `NOMBRE_APELLIDOS_TRABAJADOR`, `CEDULA_TRABAJADOR`, `TITULO_DEL_PUESTO` | E | iguales que en el contrato |
| `SUCURSAL_TRABAJADOR` | E | `Branch.name` (P-10: sustituye "Departamento") |
| `CORREO_ARCO` | N | `Company.hrContactEmail` (correo válido, 5-254) |
| `CIUDAD_FIRMA`, `DIA_FIRMA`, `MES_FIRMA`, `ANO_FIRMA` | R/C | físico: los confirma RRHH; digital: ciudad de `legalCity` y fecha de aceptación |
| `NOMBRE_FIRMANTE_RRHH`, `CARGO_FIRMANTE_RRHH` | R | usuario HR que emite o representante; la etiqueta "RNC / Cargo" se corrige a "Cargo" |
| `PLAZO_RETENCION_BIOMETRIA` | K | "doce (12) meses" (validación del anexo A, pregunta 5) |
| `PLAZO_CONSERVACION_GENERAL` | K | "cinco (5) años" (validación del anexo A, pregunta 7) |

### 2.6 Plantillas base limpias (versión `2026.11-r1`)

`[Seguro]` La redacción de este apartado es la **propuesta técnica del architect** para que el abogado colegiado la revise (R-1). Elimina las marcas de cita, los textos de ejemplo, los acentos graves y el paréntesis sin cerrar, y alinea cada afirmación con el Código y con lo que el sistema hace. Las cláusulas marcadas **bloqueadas** no se editan por empresa (P-19); solo se elige su variante.

#### 2.6.1 Clasificación de cláusulas (P-19)

| Bloque | Bloqueada | Motivo |
|---|---|---|
| Partes (empleador y trabajador) | Sí | Art. 24 ord. 1 |
| PRIMERA (objeto y servicio) | Sí | Art. 24 ord. 2 |
| SEGUNDA (lugar) | Sí | Art. 24 ord. 2 |
| TERCERA (jornada y horario, FIXED o VARIABLE_ROTATING) | Sí | Art. 24 ord. 2, Arts. 147-163, 203 y 204; no penalización |
| CUARTA (remuneración y descuentos) | Sí | Art. 24 ord. 3, Arts. 195, 196 y 201 |
| QUINTA (duración) | Sí | Art. 24 ord. 4 |
| SEXTA (política digital) | Sí | I-NP-8, Art. 16 |
| SÉPTIMA, primer párrafo (datos) | Sí | Ley 172-13; consentimiento separado |
| SÉPTIMA, párrafo de confidencialidad | **Editable** (fase 2) | Art. 44 ord. 7; política propia de la empresa |
| OCTAVA (A o B) | Sí | Arts. 36, 37 y 133 |
| NOVENA opcional "Otras estipulaciones" | **Editable** (fase 2) | Art. 24 ord. 5; con el filtro de §6.3 |
| Cierre y firmas | Sí | Arts. 21 y 22 |

#### 2.6.2 Cambios de texto del contrato (respecto de la plantilla de origen)

| Lugar | Texto de origen | Texto base nuevo | Motivo |
|---|---|---|---|
| Representante | "dominicano(a), mayor de edad" | "de nacionalidad {{NACIONALIDAD_REPRESENTANTE}}, mayor de edad" | P-5 |
| Trabajador | "el señor/la señora [...] domiciliado/a y residente en" | "{{TRATAMIENTO_TRABAJADOR}} [...] {{DOMICILIADO_TRABAJADOR}} en" | Concordancia |
| TERCERA FIXED, horario | lista con `DIAS_LABORABLES_SEMANA`, `HORA_ENTRADA`, `HORA_SALIDA` y "(ej. ...)" | "Horario: {{HORARIO_SEMANAL}}. Período de descanso o almuerzo: {{DURACION_DESCANSO_ALMUERZO}}. Descanso semanal: treinta y seis (36) horas ininterrumpidas, que comprenden el día {{DIA_DESCANSO_SEMANAL}} (Art. 163 del Código de Trabajo)." | P-9, Art. 163 |
| TERCERA FIXED, horas extra | "[...] con los recargos previstos en el Artículo 203 del Código de Trabajo, requiriendo autorización previa de la administración" | "Todo tiempo de trabajo efectivamente prestado (Arts. 146 y 151) por encima de la jornada normal estipulada se considerará hora extraordinaria y se pagará con los recargos del Artículo 203 del Código de Trabajo, sin excepción alguna (Art. 156). La prolongación de la jornada se coordinará con EL EMPLEADOR, sin que dicha coordinación condicione el pago del tiempo efectivamente trabajado." | CA-10.2, I-NP-8, Arts. 38 y 156 |
| CUARTA, monto | "{{LETRAS}} PESOS DOMINICANOS (RD$ {{NUMEROS}})" | "{{MONTO_SALARIO_LETRAS}} (RD$ {{MONTO_SALARIO_NUMEROS}})" | §2.5.2 |
| CUARTA, base | "Por unidad de tiempo mensual / quincenal (`{{TIPO_SALARIO}}`)" | "Por unidad de tiempo: {{TIPO_SALARIO}}." | Art. 195 |
| CUARTA, frecuencia | "Pagadero de forma `{{FRECUENCIA_PAGO}}` *(quincenal los días 15 y 30 / ...)*" | "Pagadero de forma {{FRECUENCIA_PAGO}}, {{FECHAS_DE_PAGO}}." | CA-2.3 |
| CUARTA, descuentos | "[...] TSS, DGII y aquellas expresamente autorizadas por escrito por el empleado bajo los límites del Código de Trabajo." | "El salario convenido se pagará de manera íntegra. Solo podrán aplicarse los descuentos que permite el Artículo 201 del Código de Trabajo: los autorizados por la ley, entre ellos los aportes a la Seguridad Social (Ley 87-01) y las retenciones del Impuesto sobre la Renta; las cuotas sindicales, con autorización escrita del trabajador; los anticipos de salario hechos por EL EMPLEADOR; los créditos bancarios otorgados con la recomendación y garantía de EL EMPLEADOR, hasta la sexta parte del salario mensual; y los aportes del trabajador a planes de pensiones privados. Ningún descuento podrá originarse en tardanzas, ausencias u omisiones de registro." | Art. 201 (lista cerrada), Art. 42, I-NP-1 |
| QUINTA | "[...] necesidades normales, constantes y uniformes de la empresa" | ídem, con cita "(Arts. 25, 26, 27 y 34)" | Arts. 26-27 |
| SEXTA | "[...] se compromete a registrar sus marcas de manera puntual [...] reconociendo dicha plataforma como el medio fáctico institucional para canalizar sus reportes de jornada." | "[...] EL TRABAJADOR registrará sus entradas, salidas y pausas en la plataforma conforme a las instrucciones de EL EMPLEADOR, que la reconoce como medio institucional de registro, sin perjuicio de que la ejecución del contrato pueda probarse por todos los medios (Art. 16). La omisión o el retraso de un registro no implica pérdida ni descuento del salario correspondiente al tiempo efectivamente trabajado; solo podrá dar lugar a las medidas del Artículo 42." | CA-10.3, I-NP-8, Arts. 16 y 42 |
| SÉPTIMA, datos | "[...] sujetándose ambas partes al Formulario de Consentimiento Expreso de Datos Sensibles (Ley 172-13) anexo a este instrumento" | "EL EMPLEADOR tratará los datos de identificación laboral y los registros de jornada de EL TRABAJADOR para la ejecución de este contrato y el cumplimiento de sus obligaciones legales, conforme a la Ley 172-13. El tratamiento de datos biométricos y de salud requiere un consentimiento separado, libre y revocable, cuya negativa no afecta la relación de trabajo." | R-8; consentimiento libre (R-5) |
| OCTAVA A | "[...] y el Reglamento Interior de Trabajo homologado de la empresa" | "[...] su Reglamento de Aplicación (Decreto No. 258-93) y el Reglamento Interior de Trabajo de la empresa, depositado conforme al Artículo 133 del Código de Trabajo." | P-18, Art. 133 |
| OCTAVA B | — | "[...] por las disposiciones obligatorias y de orden público del Código de Trabajo de la República Dominicana (Ley 16-92) y su Reglamento de Aplicación (Decreto No. 258-93)." | P-18 |
| Cierre | "[...] dentro de los tres (3) días hábiles siguientes a su firma" | "[...] para ser remitidos por EL EMPLEADOR al Departamento de Trabajo o a la autoridad local que ejerza sus funciones, dentro de los tres (3) días de su fecha (Art. 22)." | §0.3 |
| Título | "(Redactado conforme al Artículo 24 [...])" | sin cambios, sin marcas | — |

> `[Probable]` Los textos A y B de la OCTAVA que aprobó el dictamen de apoyo no están en el vault. Si difieren de los de esta tabla, prevalecen los del dictamen; el dueño debe aportarlos (P-ADR21-13).

#### 2.6.3 TERCERA, variante `VARIABLE_ROTATING` (decisión nueva del dueño)

Texto del dueño con los ajustes mínimos que exige el contraste (subrayados en la columna "Ajuste"):

> **TERCERA: JORNADA DE TRABAJO, TURNOS ROTATIVOS Y HORARIO VARIABLE (Arts. 24 ord. 2, 147, 152, 157, 163, 203 y 204).** La duración normal de la jornada ordinaria convenida será de un máximo de cuarenta y cuatro (44) horas semanales, distribuidas de manera variable entre los días laborables **de cada semana** conforme a los requerimientos operacionales y de servicio de EL EMPLEADOR.
> **PÁRRAFO I (Distribución y publicación de turnos):** EL EMPLEADOR elaborará y comunicará a EL TRABAJADOR el rol de turnos y las horas exactas de inicio y término de cada jornada diaria con una antelación no menor de {{DIAS_ANTICIPACION_TURNO}} a su entrada en vigor, mediante publicación en la plataforma digital oficial ({{NOMBRE_SOFTWARE}}) y en el cartel de horarios del establecimiento **previsto en el Artículo 159 del Código de Trabajo**.
> **PÁRRAFO II (Límites legales y descansos):** la jornada diaria ordinaria no podrá exceder de ocho (8) horas, o del límite especial que resulte aplicable, y contará con las pausas para alimentación legalmente prescritas (Art. 157); EL TRABAJADOR disfrutará de un descanso semanal ininterrumpido de por lo menos treinta y seis (36) horas consecutivas (Art. 163), asignado rotativamente en el cronograma semanal.
> **PÁRRAFO III (Horas extraordinarias y nocturnidad):** todo tiempo de trabajo **efectivamente prestado (Arts. 146 y 151)** que exceda la jornada diaria programada o el tope ordinario semanal de cuarenta y cuatro (44) horas se considerará extraordinario y se pagará con los recargos del Artículo 203, **sin excepción alguna (Art. 156) y sin que su pago dependa de autorización previa**; las horas prestadas entre las 9:00 p. m. y las 7:00 a. m. devengarán el recargo nocturno del Artículo 204.

| Ajuste | Motivo | Certeza |
|---|---|---|
| "de cada semana" | Distribuir más allá de una semana exige autorización (Art. 162) | `[Seguro]` |
| Se elimina "(ej. 48 o 72 horas)" y el valor ya incluye la unidad | CA-2.3; el nombre de la clave dice "DIAS" pero el ejemplo del dueño está en horas: se guarda en horas (P-ADR21-3) | `[Seguro]` |
| "y/o en el cartel general" → "y en el cartel [...] del Artículo 159" | El cartel es obligatorio, no alternativo (Art. 159) | `[Seguro]` |
| "por disposición del empleador" → "efectivamente prestado (Arts. 146 y 151)" + "sin excepción alguna (Art. 156) y sin que su pago dependa de autorización previa" | "Por disposición del empleador" puede leerse como que el tiempo prestado con su conocimiento, pero sin orden expresa, no se paga. El Art. 146 define la jornada por la disposición del trabajador hacia el empleador y el Art. 156 ordena pagar "sin excepción alguna" (primacía de la realidad, I-NP-8) | `[Probable]`; redacción final del abogado |
| Se añade la cita de artículos al título | Coherencia con las demás cláusulas | `[Seguro]` |

**Reglas de diseño de la variante:**
- Bloqueada: RRHH solo elige el modo.
- **Propuesta automática del modo** (`proposeScheduleMode`): FIXED si el colaborador tiene un `BaseScheduleSegment` vigente a la fecha del documento y no se han introducido excepciones por día; VARIABLE_ROTATING si no tiene tramo vigente, si la plantilla de origen del tramo tiene `kind ∈ {ROTATING, FLEXIBLE}` o si RRHH introdujo un horario distinto por día que no quiere fijar en el contrato. RRHH puede cambiarlo en el borrador.
- Con VARIABLE_ROTATING **no se imprimen** `HORARIO_SEMANAL`, `DURACION_DESCANSO_ALMUERZO`, `DIA_DESCANSO_SEMANAL` ni `HORAS_SEMANALES_ORDINARIAS`; el motor rechaza la versión si la variante los contiene.
- `[Probable]` El texto fija 8 h y 44 h. Con un colaborador de jornada distinta (`dailyNormalHours ≠ 8` o `weeklyOrdinaryCap ≠ 44`, por ejemplo tiempo parcial o labores insalubres del Art. 148), el contrato fijaría una jornada normal mayor que la pactada en el sistema, en perjuicio del trabajador. **Fase 1: se bloquea** con `ROTATING_REQUIRES_FULL_TIME` ("La variante de turnos rotativos solo aplica a jornada de 8 h diarias y 44 h semanales; para otra jornada se requiere una variante revisada por el abogado"). Recomendación: parametrizar 8 y 44 con las variables de jornada (P-ADR21-4).
- La emisión muestra el recordatorio (no automatizado): "Recuerde fijar y mantener actualizado el cartel de horarios sellado por la autoridad de Trabajo (Art. 159)".
- `[Probable]` El Art. 24 ord. 2 exige "las horas" en que se presta el servicio. La variante las remite al rol de turnos publicado con límites máximos. Pregunta explícita para el abogado en la compuerta legal.

#### 2.6.4 Formulario de consentimiento: alineación con lo que el sistema hace (P-17, CA-5.9)

| Sección | Texto de origen | Texto base nuevo | Verificación técnica que debe ser cierta al publicar |
|---|---|---|---|
| Subtítulo | "(Conforme a la Ley No. 172-13 y el Código de Trabajo de la República Dominicana" | paréntesis cerrado | — |
| Identificación | "Departamento: [DEPARTAMENTO O ÁREA]" | "Sucursal: {{SUCURSAL_TRABAJADOR}}" | P-10 |
| II. Declaración | consentimiento único | tres casillas independientes, ninguna marcada: **(a)** identificación y registro de jornada, **(b)** biometría facial, **(c)** datos de salud | CA-5.2 y D-10 |
| III. Segregación de roles | "Gestión Humana / Médico Laboral" | "personal autorizado de Gestión Humana" | `[Seguro]` No existe el rol médico (R-6) |
| III. Seguridad | "Los datos personales y sensibles se mantendrán cifrados en reposo (AES-256) y en tránsito" | "La plantilla biométrica facial, los datos de salud y el contenido de los documentos laborales emitidos se almacenan cifrados (AES-256-GCM). La comunicación con la plataforma se realiza por conexiones cifradas (HTTPS). El resto de los datos se protege con control de acceso por roles y aislamiento por empresa." | `[Seguro]` `faceTemplateEnc` y `sensitiveDetailsEnc` cifrados; contenido de documentos cifrado por D-3; clave dedicada obligatoria en producción (B21-3); `[Probable]` HTTPS de la plataforma de despliegue. **No** se afirma cifrado de selfies (H21-4) |
| III. Fotografías de marcaje | (no existe) | se omite hasta resolver P-ADR21-8 | H21-4, H21-5 |
| IV. Conservación | "hasta cinco (5) años [...] las plantillas biométricas [...] serán eliminados" | "Los registros laborales se conservan durante la relación de trabajo y hasta cinco (5) años después de su terminación, para atender fiscalizaciones laborales, de seguridad social o tributarias. La plantilla biométrica facial se elimina al revocar el consentimiento (b) o a los doce (12) meses de la terminación si no hay reingreso." | B21-11 (purga) y D-11 (borrado al revocar) en producción **antes** de activar el flag |
| IV. Derechos ARCO | "[CORREO DE CONTACTO DE RRHH]" | "{{CORREO_ARCO}}"; añade "puede revocar en cualquier momento los consentimientos (b) y (c) sin efecto alguno sobre su salario ni su relación de trabajo" | CA-5.4 y CA-5.6 |
| Firma de la empresa | "RNC / Cargo" | "Cargo" | Spec §2.2 |

**Finalidad (a).** `[Probable]` El tratamiento de los datos de identificación y de jornada tiene base en el contrato y en la obligación legal de llevar registros (Art. 161), no en el consentimiento; negarlo no puede impedir la relación ni el marcaje. La casilla (a) se rotula "Declaro haber sido informado del tratamiento de mis datos de identificación y de registro de jornada" y su ausencia no tiene ningún efecto técnico (P-ADR21-5).

#### 2.6.5 Ejemplares (P-2 y CA-5.7)

- Contrato: un PDF con 4 ejemplares idénticos, cada uno con la leyenda en el encabezado de cada página: "Ejemplar para EL EMPLEADOR", "Ejemplar para EL TRABAJADOR", "Ejemplar para el Ministerio de Trabajo (1)" y "Ejemplar para el Ministerio de Trabajo (2)". La numeración "Página X de Y" se reinicia en cada ejemplar.
- Consentimiento físico: 2 ejemplares ("Expediente laboral" y "Colaborador").
- Descarga individual (`set=single`): un ejemplar sin leyenda de destino, para revisión.

#### 2.6.6 Firmas (CA-3.4, Art. 21)

- STANDARD: bloques "POR EL EMPLEADOR" (nombre, cargo, razón social) y "EL TRABAJADOR" (nombre y cédula), con línea de firma.
- DIGITAL_MARKS_WITH_WITNESSES: el bloque del trabajador añade un recuadro "Señas digitales" y dos bloques de testigo con líneas en blanco para nombre, cédula y firma, precedidos del texto: "Los testigos que suscriben certifican que el presente contrato ha sido leído a las partes y que estas lo han aprobado en la forma indicada (Art. 21 del Código de Trabajo)."

### 2.7 Plazo de depósito del Art. 22 (D-7, P-1)

`depositDeadline(documentDate, signedOn, holidays)`, pura, en fechas locales de la empresa (`America/Santo_Domingo`):
1. `base = min(documentDate, signedOn)`. La ley cuenta desde "su fecha" (la del documento); si la firma real es anterior, se usa la anterior. Si la firma es posterior a la fecha del documento, se avisa: "La fecha de firma difiere de la fecha del contrato; el plazo del Art. 22 se cuenta desde la fecha del contrato." `[Seguro]` Así nunca se calcula un límite posterior al literal.
2. `d = base + 3 días calendario`.
3. Mientras `d` sea sábado, domingo o un feriado de la tabla `Holiday` de la empresa, `d = d − 1`.
4. Si al retroceder `d < base` o `d` no es hábil y no hay ningún día hábil en `[base, base + 3]`, entonces `d = base + 3` y `compressed = true`, con el aviso "No hay día hábil dentro del plazo de 3 días: deposite el primer día hábil y conserve la constancia de recepción."
5. Estado de lectura (sin cron): `DUE_SOON` si `hoy ≥ d − 1` y no está depositado; `OVERDUE` si `hoy > d`; `DEPOSITED_LATE` si `depositedOn > d` (marca, sin bloqueo, CA-4.4).

Día hábil = lunes a viernes que no está en `Holiday`. `[Probable]` Las oficinas de Trabajo no reciben depósitos en sábado; si el dueño quiere tratar el sábado como hábil, es una constante (P-ADR21-12, por defecto no).

### 2.8 Consentimiento como puerta previa (D-9, D-10, D-11)

- **Estado vigente** (`biometricConsentState(employee, currentVersion, now)`): `GRANTED` si el último evento de (b) es ACCEPT de la versión vigente; `GRACE` si es ACCEPT de una versión anterior y `now < publishedAt(vigente) + 30 días` (P-14); `NONE` o `REVOKED` en los demás casos. La versión vigente es la `DocumentTemplateVersion` publicada del tipo consentimiento de la empresa.
- **Captura biométrica** (enrolamiento por invitación, `/marcar`, re-enrolamiento en quiosco, comparación facial en el marcaje, identificación 1:N futura): solo con `GRANTED` o `GRACE`. Con `GRACE`, se marca con normalidad y se muestra el formulario nuevo después del marcaje.
- **Sin (b)** (`NONE`, `REVOKED` o `GRACE` vencida): el servidor **no** recibe ni guarda imagen alguna, no compara, y el marcaje sigue por código y PIN (quiosco) o por la sesión del colaborador (BYOD), con geocerca y QR como hoy. Estado del marcaje: `APPROVED` por defecto; `PENDING` con motivo `NO_BIOMETRIC_CONSENT` solo si la empresa activa `Company.nonBiometricPunchReview` (P-13). En ese caso, el cierre de nómina lista esos pendientes y exige resolverlos, como los demás pendientes, para que no tengan efecto salarial (I-NP-8). Nunca se trata como falta ni crea Novedad (I-NP-4).
- **Revocación de (b)** (CA-5.6): en la misma transacción, evento REVOKE, `biometricConsentRevokedAt = now`, `faceTemplateEnc = null` (D-11: se borra, no solo se inhabilita) y auditoría `dataConsent.revoke` + `employee.biometric.delete`. Lo registra HR (canal `HR_RECORDED`) o el propio colaborador desde el portal (canal `SELF`).
- **Consentimiento de salud (c)** (fase 2, HU-6): la etapa de licencias llamará a `assertHealthDataConsent(employee)` antes de recibir un soporte. Este ADR deja el modelo (`healthDataConsentAt`, `healthDataConsentVersion`, `healthDataConsentRevokedAt`) y el evento, sin carga de archivos.
- **Firma física** (CA-5.7): HR emite el formulario, lo imprime en 2 ejemplares y registra la firma con fecha y finalidades marcadas en papel; se crea el evento con canal `PHYSICAL_SIGNATURE` y `documentId`.
- **Evidencia** (CA-5.3): colaborador, `templateVersionId`, `versionKey`, `contentHash` del texto exacto mostrado (compuesto con sus datos), finalidades, `occurredAt`, canal, `deviceId` (del `Device` de la sesión o del quiosco) y actor. **Sin** geolocalización, IP, user-agent completo ni imagen.

### 2.9 Generación de PDF (D-6)

- `pdfkit` en un route handler de Node (no Edge), fuentes estándar Helvetica y Helvetica-Bold (WinAnsi cubre á, é, í, ó, ú, ñ, ü, ¿ y ¡), tamaño carta 612 × 792 pt, márgenes de 72 pt, `bufferPages` para escribir el pie de cada ejemplar al final.
- Pie: "Página X de Y · {número} · Plantilla {baseKey} v{n} · Huella {12 primeros hex del contentHash}". Encabezado: leyenda del ejemplar. Borrador: marca de agua diagonal "BORRADOR: sin validez" en cada página y faltantes como "[Falta: Estado civil]" sobre fondo gris (CA-3.1, CA-3.5).
- **Determinismo**: metadatos fijos (`CreationDate = issuedAt`, `Producer` y `Creator` constantes, sin ID aleatorio) y versión exacta de `pdfkit` fijada en `package.json` sin `^`. Al emitir se guarda `issuedPdfSha256` del PDF completo de 4 ejemplares; QA verifica que una descarga posterior produce el mismo hash (CA-4.2). Actualizar `pdfkit` exige regenerar y comparar las huellas de fixtures (riesgo declarado).
- **Vista previa** (CA-3.1): la página del borrador incrusta el mismo PDF (`<iframe>` sobre la ruta de descarga con `disposition=inline`), así el contenido y la paginación son idénticos; un panel HTML lateral lista los faltantes con enlaces a su ficha.
- `[Probable]` `pdfkit` lee sus métricas de fuente del sistema de archivos; con el empaquetado de Next puede requerir `serverExternalPackages`. B21-0 lo verifica en el build de Netlify antes de cualquier otra tarea (spike de 0,5 días). Los devs leen la guía local de Next sobre `serverExternalPackages` antes de tocar la configuración.

### 2.10 Feature flags (D-13)

| Flag | Por defecto | Qué controla | Condición de activación en producción (Nivel 3, solo el dueño) |
|---|---|---|---|
| `CHECKIN_FLAG_LEGAL_DOCUMENTS` | off en producción; on en desarrollo y staging | Generar, emitir, descargar, firmar, depositar y anular contratos y formularios físicos; menú "Documentos" | (1) revisión escrita del abogado colegiado de la plantilla del contrato (FIXED, VARIABLE_ROTATING, OCTAVA A y B, firmas) registrada en el vault y en `legalReview`; (2) CR con checklist legal (CL-1 a CL-12) APROBADO |
| `CHECKIN_FLAG_DATA_CONSENT` | off en producción; on en desarrollo y staging | Formulario nuevo por finalidades, puerta de captura biométrica, sustitución del 403 por la vía alternativa, revocación con borrado | (1) revisión del abogado del formulario; (2) CL-8 verificado (cada afirmación del texto es cierta en producción: B21-3 y B21-11 desplegados, P-ADR21-8 resuelto); (3) CR APROBADO |

- Mismo mecanismo que la 3A (`resolveFlag`, solo servidor, sin `NEXT_PUBLIC_`). El servidor responde `FEATURE_DISABLED` con un mensaje propio de cada flag.
- Los datos nuevos de la ficha (HU-1) **no** dependen de ningún flag: se pueden capturar desde el primer despliegue (CA-1.6: no condicionan nada).
- En desarrollo y staging, mientras `legalReview` sea `null`, cada PDF emitido lleva en el pie "Plantilla pendiente de revisión legal: no usar con colaboradores reales".
- Con `DATA_CONSENT` apagado, todo sigue como hoy (incluido el 403 de H21-1). Recomendación: activarlo en cuanto se cumplan sus condiciones, porque el 403 actual es el principal riesgo legal del consentimiento (R-5).

### 2.11 Coordinación con la Etapa 3A (D-12)

| Tema | Regla |
|---|---|
| Contrato formal | `EmploymentContract` (3A) es el único registro de modalidad y fechas. El documento referencia `employmentContractId`. Sin contrato y con `contractMode = OPTIONAL`, el borrador ofrece crearlo con `createContractAction` de la 3A (modalidad INDEFINITE, nota obligatoria; P-20). Con `REQUIRED`, ya debe existir. FIXED_TERM o WORK_OR_SERVICE → `NO_TEMPLATE_FOR_MODALITY` (CA-2.1). |
| Horario | Se lee el `BaseScheduleSegment` vigente a la fecha del documento. El documento no crea ni modifica tramos. |
| Jornada | `jornadaFor(employee, contract)` es el único adaptador que lee `dailyNormalHours` y `weeklyOrdinaryCap` (hoy en `Employee`; si la 3A los traslada a `EmploymentContract`, solo cambia el adaptador). |
| Relación vigente | Emitir exige un `ServicePeriod` abierto que cubra la fecha del documento (`NO_EMPLOYMENT_ON_DATE`). Una Novedad posterior **no** anula documentos ya emitidos y no borra el aviso de depósito (el deber legal persiste). |
| Diferencias posteriores (CA-4.7) | Se comparan los valores congelados de salario, puesto, jornada y horario con los vigentes; el aviso es de solo lectura. |
| Migraciones | Las dos de este ADR llevan marcas de tiempo **posteriores a todas las de la 3A, incluida su M4** (§4.1). Se crean con `migrate dev --create-only` cuando el esquema de la 3A esté cerrado. No se tocan las migraciones `20261113*`. |
| Archivos compartidos | `flags.ts`, `audit-sanitizer.ts`, `reconcile.ts`, la ficha del colaborador y las rutas de marcaje están modificados sin commit por la 3A: este trabajo arranca **después del commit de la 3A** (B21-* dependen de ese hito). |
| Concesión HR | `isHealthAuthorized` (3A) decide la visibilidad de la finalidad (c). |
| Cron | La purga de biometría se añade a la reconciliación diaria de la 3A; sin cron nuevo. |
| Versión | La 3A publica 0.3.0; esta feature, 0.4.0. |

---

## 3. Decisión de stack visual y UI

- **Librería de componentes.** `[Seguro]` No se incorpora ninguna. El ADR 019 §3.5 prohíbe librerías nuevas y el proyecto tiene design system propio (`Documentacion/design-system/checkin/MASTER.md`) y componentes en `src/components/ui/`. Se reutilizan `Dialog`, `SlideDrawer`, `Badge`, `Alert`, `Field`, `Button`, `BentoCard`, `EmptyState` y `NoteField` de la 3A.
- **Iconografía.** `lucide-react` (ya instalado): `FileText`, `FileSignature`, `Stamp`, `CalendarClock`, `ShieldCheck`, `Lock`, `AlertTriangle` y `Printer`.
- **Gráficos.** Ninguno: la información es documental y legal. `recharts` no se toca.
- **Layout shell.** El existente (sidebar fija, topbar con selector claro/oscuro, barra inferior en móvil). Bento en `/admin/documentos`: 4 tarjetas de conteo (Borradores, Por vencer, Vencidos, Depositados este mes) sin gráficos; 4 columnas en ≥ 1024 px, 2 en `sm`, 1 en móvil. Vista previa a dos columnas en escritorio (PDF + panel de faltantes) y apilada en móvil.
- **Autorización explícita de dependencias.** Se autoriza a `backend-dev` a instalar **`pdfkit`** (licencia MIT, coste $0) en versión exacta y sus tipos de desarrollo, sujeto a la aprobación del dueño de este ADR (P-ADR21-1). No se autoriza ningún otro paquete. El cifrado usa `node:crypto`.

---

## 4. Modelo de datos y migraciones

> Todo el DDL es ilustrativo. Las migraciones se generan con `prisma migrate dev --create-only` y se completan a mano (CHECK, EXCLUDE, triggers y RLS), siguiendo el patrón de la 3A. No hay base de producción (D-11 del ADR 020): se aplican desde cero.

### 4.1 Orden y riesgo

| # | Migración | Contenido | Reversible | Riesgo | Autorización |
|---|---|---|---|---|---|
| L1 | `2026112000xxxx_legal_docs_columns` | Enums nuevos y columnas **aditivas** en `Company`, `Branch` y `Employee`, todas opcionales o con valor por defecto | Sí (`DROP COLUMN`) | Bajo | Dueño (cambio de BD) |
| L2 | `2026112001xxxx_legal_docs_model` | Tablas `CompanyLegalRepresentative`, `DocumentTemplate`, `DocumentTemplateVersion`, `LegalDocument`, `DataConsentEvent`; CHECK, EXCLUDE (usa `btree_gist`, ya creado por la M2 de la 3A), triggers de inmutabilidad, índices y RLS | Sí (`migrate reset`) | Medio (triggers) | Dueño |

La marca de tiempo definitiva se fija al crearlas, siempre mayor que la última migración de la 3A. No hay backfill: las empresas existentes reciben sus plantillas base de forma perezosa (`ensureCompanyTemplatesTx`) la primera vez que se genera un documento o se consulta el consentimiento.

### 4.2 Diff de Prisma (resumen)

```prisma
enum CivilStatus { SOLTERO CASADO UNION_LIBRE DIVORCIADO VIUDO }                 // P-11
enum LegalDocumentType { EMPLOYMENT_CONTRACT_INDEFINITE DATA_CONSENT_172_13 }
enum LegalDocumentStatus { DRAFT ISSUED SIGNED DEPOSITED ANNULLED }
enum TemplateVersionStatus { PUBLISHED RETIRED }                                    // DRAFT de edición en fase 2
enum TemplateOrigin { BASE CUSTOM }
enum ConsentAction { ACCEPT REVOKE }
enum ConsentChannel { BYOD KIOSK PHYSICAL_SIGNATURE HR_RECORDED SELF }
enum PunchReviewReason { NO_BIOMETRIC_CONSENT }                                     // si la empresa activa la revisión

model Company {   // L1
  legalName                         String?   // razón social (P-4)
  legalAddress                      String?   // domicilio social
  legalCity                         String?   // ciudad propuesta para la firma
  hrContactEmail                    String?   // derechos ARCO
  hasHomologatedInternalRegulations Boolean   @default(false)   // P-18; rótulo UI "depositado (Art. 133)"
  shiftNoticeHours                  Int       @default(48)      // DIAS_ANTICIPACION_TURNO; CHECK 24..168
  nonBiometricPunchReview           Boolean   @default(false)   // P-13
  legalDocumentSeq                  Int       @default(0)
}
model Branch {    // L1
  postalAddress String?                      // CHECK char_length 1..250
}
model Employee {  // L1 (datos personales del contrato: solo ADMIN y HR)
  nationality      String?                   // ISO 3166-1 alfa-2; CHECK ~ '^[A-Z]{2}$'
  civilStatus      CivilStatus?
  residenceAddress String?                   // 5..250
  jobDuties        String?                   // 10..2000
  healthDataConsentAt        DateTime?       // caché de (c) (R-172-2)
  healthDataConsentVersion   String?
  healthDataConsentRevokedAt DateTime?
  // biometricConsentAt / biometricConsentVersion / biometricConsentRevokedAt: existentes, pasan a ser caché de (b)
}
model Punch {     // L1
  reviewReason PunchReviewReason?
}

model CompanyLegalRepresentative {   // L2 — uno vigente por empresa, con historial (P-5)
  id String @id @default(cuid())
  companyId String
  fullName String; cedula String; nationality String; position String
  validFrom DateTime @db.Date; validTo DateTime? @db.Date
  note String; createdById String; createdAt DateTime @default(now())
  @@index([companyId, validFrom])
}
model DocumentTemplate {             // L2
  id String @id @default(cuid())
  companyId String; type LegalDocumentType; origin TemplateOrigin @default(BASE)
  createdAt DateTime @default(now())
  @@unique([companyId, type])
}
model DocumentTemplateVersion {      // L2 — inmutable una vez creada
  id String @id @default(cuid())
  companyId String; templateId String
  versionNumber Int                  // 1, 2, 3 ... por plantilla
  baseKey String                     // "contrato-indefinido@2026.11-r1"
  body Json                          // bloques, variantes y marcas locked
  bodyHash String                    // SHA-256 canónico del body
  legalReview Json?                  // { reviewer, colegiatura, date } o null
  status TemplateVersionStatus @default(PUBLISHED)
  publishedAt DateTime; publishedById String?   // null = copia automática de la base
  note String?                       // 5..500 en versiones CUSTOM (fase 2)
  @@unique([templateId, versionNumber])
  @@index([companyId, status])
}
model LegalDocument {                // L2
  id String @id @default(cuid())
  companyId String; employeeId String
  type LegalDocumentType
  number Int?                        // asignado al emitir (legalDocumentSeq); null en DRAFT
  status LegalDocumentStatus @default(DRAFT)
  templateVersionId String
  employmentContractId String?       // 3A; obligatorio en contratos al emitir (CHECK)
  servicePeriodId String?
  branchId String?                   // copia de la sucursal al emitir
  representativeId String?           // firmante del empleador al emitir
  draftInputs Json @default("{}")    // solo variables R y variantes elegidas (sin datos E/C)
  documentDate DateTime? @db.Date    // "su fecha" (Art. 22) = DIA/MES/ANO_FIRMA
  signCity String?
  // Congelado al emitir:
  renderedBodyEnc Bytes?             // bloques compuestos, AES-256-GCM
  variablesEnc Bytes?                // valores resueltos, AES-256-GCM
  contentHash String?                // SHA-256 canónico (templateVersionId, bodyHash, variantes, valores, bloques, rendererVersion)
  rendererVersion String?            // "pdfkit@x.y.z/layout-1"
  issuedPdfSha256 String?
  issuedAt DateTime?; issuedById String?
  // Ciclo:
  signedOn DateTime? @db.Date; signedRecordedById String?
  depositDeadline DateTime? @db.Date; deadlineCompressed Boolean @default(false)
  depositedOn DateTime? @db.Date; depositRef String?; depositedLate Boolean @default(false); depositRecordedById String?
  annulledAt DateTime?; annulledById String?; annulNote String?
  createdById String; createdAt DateTime @default(now()); updatedAt DateTime @updatedAt
  version Int @default(0)            // concurrencia optimista
  @@unique([companyId, number])
  @@index([companyId, status, depositDeadline])
  @@index([companyId, employeeId, createdAt])
  @@index([companyId, type, status])
}
model DataConsentEvent {             // L2 — solo INSERT
  id String @id @default(cuid())
  companyId String; employeeId String
  action ConsentAction
  templateVersionId String; versionKey String
  contentHash String                 // huella del texto exacto mostrado
  purposeIdentification Boolean      // (a) acuse de información
  purposeBiometrics Boolean          // (b)
  purposeHealth Boolean              // (c)
  channel ConsentChannel
  deviceId String?; documentId String?
  actorUserId String?                // HR que registra (físico o revocación)
  note String?
  occurredAt DateTime @default(now())
  @@index([companyId, employeeId, occurredAt])
}
```

### 4.3 Garantías de integridad

| Garantía | Base de datos | Aplicación |
|---|---|---|
| Un representante vigente por empresa | `EXCLUDE USING gist ("companyId" WITH =, daterange("validFrom","validTo",'[]') WITH &&)` | `setLegalRepresentativeTx` cierra el anterior en la misma transacción |
| Versión de plantilla inmutable | trigger `BEFORE UPDATE OR DELETE` en `DocumentTemplateVersion`: solo permite cambiar `status` de PUBLISHED a RETIRED | No existe acción de edición |
| Documento congelado | trigger `legal_document_frozen`: si `OLD.status <> 'DRAFT'`, rechaza cambios en `templateVersionId`, `employeeId`, `type`, `number`, `documentDate`, `renderedBodyEnc`, `variablesEnc`, `contentHash`, `issuedPdfSha256`, `issuedAt`; DELETE solo si `status = 'DRAFT'` | `discardDraftTx` solo en DRAFT |
| Transiciones válidas | el mismo trigger valida `OLD.status → NEW.status` contra la tabla de §2.2 (por tipo) | `state-machine.ts`; error `INVALID_TRANSITION` |
| Emitido completo | `CHECK (status = 'DRAFT' OR (number IS NOT NULL AND contentHash IS NOT NULL AND renderedBodyEnc IS NOT NULL AND issuedAt IS NOT NULL AND documentDate IS NOT NULL))` | `issueDocumentTx` |
| Contrato con registro formal | `CHECK (type <> 'EMPLOYMENT_CONTRACT_INDEFINITE' OR status = 'DRAFT' OR "employmentContractId" IS NOT NULL)` | P-20 |
| Depósito solo en contratos | `CHECK (type = 'EMPLOYMENT_CONTRACT_INDEFINITE' OR (status <> 'DEPOSITED' AND "depositDeadline" IS NULL))` | — |
| Referencia y nota | `CHECK (char_length("depositRef") BETWEEN 1 AND 120)`, `CHECK (status <> 'ANNULLED' OR char_length("annulNote") BETWEEN 5 AND 500)` | zod |
| Eventos de consentimiento inmutables | trigger que rechaza UPDATE y DELETE en `DataConsentEvent`; `CHECK (action = 'ACCEPT' OR NOT "purposeIdentification")` (no se revoca el acuse (a)) | `consent.ts` |
| Caché coherente | — | `acceptConsentTx` y `revokeConsentTx` actualizan los campos de `Employee` en la misma transacción que el evento |
| Datos de la ficha | `CHECK` de longitudes y de `nationality ~ '^[A-Z]{2}$'`; `CHECK ("shiftNoticeHours" BETWEEN 24 AND 168)` | zod |
| Tenant | `companyId` en todas las tablas, FKs validadas contra la empresa y `ENABLE ROW LEVEL SECURITY` (patrón `enable_rls`) | Toda consulta filtra por el `companyId` de la sesión |

---

## 5. Contratos

### 5.0 Convenciones

- Server actions en `src/app/admin/documentos/actions.ts` (salvo indicación). Resultado común, igual que la 3A: éxito `{ ok: true, ... }`; error `{ ok: false, code: LegalDocErrorCode, message: string, field?: string, missing?: MissingVar[] }`.
- Validación con zod `.strict()`; fechas `z.iso.date()`; notas `z.string().trim().min(5).max(500)`; ids `z.cuid()`.
- El rol y la concesión HR se releen de la BD en cada acción (patrón `shiftScope`). `DOC_MANAGER = ADMIN | HR` **de la empresa** (sin SUPER_ADMIN, D-14). `ADMIN_ONLY = ADMIN`.
- Flags: `assertEnabled("LEGAL_DOCUMENTS")` o `assertEnabled("DATA_CONSENT")` antes de validar el resto.
- Concurrencia optimista: toda mutación de documento envía `expectedVersion`; si difiere, `STALE`.
- Auditoría: una entrada por acción en la misma transacción (§6.4).

```ts
type MissingVar = { key: string; label: string; source: "COMPANY" | "REPRESENTATIVE" | "BRANCH" | "EMPLOYEE" | "CONTRACT" | "SCHEDULE" | "DRAFT"; fixHref: string };
type ScheduleWarning = { code: "SATURDAY_AFTER_NOON_ART147" | "BREAK_ART157" | "SIGN_DATE_DIFFERS"; message: string };
```

**`LegalDocErrorCode`:**

| Código | Mensaje (es-DO) | CA |
|---|---|---|
| `FORBIDDEN` | "Sin permiso" | 2.9, 7.7, 9.1 |
| `FEATURE_DISABLED` | "Los documentos legales aún no están habilitados." / "El nuevo consentimiento de datos aún no está habilitado." | §2.10 |
| `INVALID` | primer error de zod, junto al campo | 1.2 |
| `NOT_FOUND` | "El registro no existe o no pertenece a esta empresa" | 9.1 |
| `STALE` | "Otro usuario cambió este documento. Recarga para ver los datos actuales." | — |
| `MISSING_DATA` | "Faltan datos obligatorios: <lista>" | 2.2 |
| `NO_TEMPLATE_FOR_MODALITY` | "No hay plantilla para esta modalidad" | 2.1 |
| `UNSUPPORTED_SALARY_TYPE` | "No hay plantilla para salario diario o por hora" | P-8 |
| `MINOR_BLOCKED` | "La contratación de personas menores de 18 años requiere un protocolo legal diferenciado conforme a los Arts. 17 y 245 y sgtes. del Código de Trabajo y la Resolución 52/2004. Función deshabilitada temporalmente." | P-21 |
| `SCHEDULE_EXCEEDS_LEGAL` | "La jornada del horario base (X h) supera la jornada pactada o el máximo legal" | 2.5 |
| `NO_WEEKLY_REST` | "El horario no deja un descanso semanal ininterrumpido de 36 horas (Art. 163)" | 2.6 |
| `REST_DAY_REQUIRED` | "Elige el día de descanso semanal" | 2.6 |
| `ROTATING_REQUIRES_FULL_TIME` | "La variante de turnos rotativos solo aplica a jornada de 8 h diarias y 44 h semanales; para otra jornada se requiere una variante revisada por el abogado" | §2.6.3 |
| `NO_EMPLOYMENT_ON_DATE` | "Sin relación laboral en esa fecha" | §2.11 |
| `CONTRACT_RECORD_REQUIRED` | "Registra primero el contrato de tiempo indefinido del colaborador" | P-20 |
| `NOT_OVERRIDABLE` | "Este dato se corrige en su ficha de origen" | 2.8 |
| `TEMPLATE_RESIDUALS` | "La plantilla contiene marcas, ejemplos o variables sin resolver" (bloquea la emisión; nunca debería ocurrir) | 2.3 |
| `INVALID_TRANSITION` | "No se puede pasar de <estado> a <estado>" | 4.1 |
| `INVALID_SIGN_DATE` | "La fecha de firma no puede ser futura ni anterior en más de 30 días a la emisión" | 4.3 |
| `INVALID_DEPOSIT_DATE` | "La fecha de depósito no puede ser futura ni anterior a la firma" | 4.4 |
| `STALE_CONSENT_VERSION` | "El texto del consentimiento cambió. Vuelve a leerlo." | 5.5 |
| `CONSENT_REQUIRED` | (no es error de usuario) señal para mostrar el formulario | 5.1 |

### 5.1 Datos de la ficha (HU-1; sin flag)

```ts
// src/app/admin/configuracion/actions.ts — ADMIN_ONLY
updateCompanyLegalProfileAction(z.object({
  legalName: z.string().trim().min(2).max(200),
  rnc: z.string().trim().refine(isValidRnc),                 // validateRnc
  legalAddress: z.string().trim().min(5).max(250),
  legalCity: z.string().trim().min(2).max(80),
  hrContactEmail: z.email().max(254),
  hasHomologatedInternalRegulations: z.boolean(),
  shiftNoticeHours: z.int().min(24).max(168),
  nonBiometricPunchReview: z.boolean(),
  expectedUpdatedAt: z.iso.datetime(),
}).strict()) → { ok: true; updatedAt } | Err(FORBIDDEN | INVALID | STALE)

setLegalRepresentativeAction(z.object({
  fullName: z.string().trim().min(3).max(160),
  cedula: z.string().refine(isValidCedula),
  nationality: z.string().regex(/^[A-Z]{2}$/),
  position: z.string().trim().min(2).max(120),
  validFrom: z.iso.date(),
  note: Note,
}).strict()) → { ok: true; representativeId } | Err(FORBIDDEN | INVALID | OVERLAP)

// src/app/admin/sucursales/actions.ts — ADMIN_ONLY
updateBranchPostalAddressAction(z.object({ branchId: Id, postalAddress: z.string().trim().min(1).max(250) }).strict())
  → { ok: true } | Err(FORBIDDEN | INVALID | NOT_FOUND)

// src/app/admin/empleados/actions.ts — DOC_MANAGER
updateEmployeeContractDataAction(z.object({
  employeeId: Id,
  nationality: z.string().regex(/^[A-Z]{2}$/).nullable().optional(),
  civilStatus: z.enum(["SOLTERO","CASADO","UNION_LIBRE","DIVORCIADO","VIUDO"]).nullable().optional(),
  residenceAddress: z.string().trim().min(5).max(250).nullable().optional(),
  jobDuties: z.string().trim().min(10).max(2000).nullable().optional(),
  birthDate: z.iso.date().optional(), sex: z.enum(["M","F"]).optional(), jobTitle: z.string().trim().min(2).max(120).optional(),
}).strict()) → { ok: true } | Err(FORBIDDEN | INVALID | NOT_FOUND)
```
- Lectura para SUPERVISOR: el servidor **no selecciona** `nationality`, `civilStatus`, `residenceAddress`, `jobDuties` ni `salaryAmount` (CA-1.5). Test de proyección por rol.

### 5.2 Borrador, emisión y ciclo (HU-2, HU-3, HU-4; flag `LEGAL_DOCUMENTS`; DOC_MANAGER)

```ts
createDocumentDraftAction(z.object({
  employeeId: Id,
  type: z.enum(["EMPLOYMENT_CONTRACT_INDEFINITE","DATA_CONSENT_172_13"]),
}).strict()) → { ok: true; documentId; version: 0; proposedScheduleMode?: "FIXED" | "VARIABLE_ROTATING"; missing: MissingVar[]; warnings: ScheduleWarning[] }
  | Err(FORBIDDEN | FEATURE_DISABLED | NOT_FOUND | NO_TEMPLATE_FOR_MODALITY | UNSUPPORTED_SALARY_TYPE | MINOR_BLOCKED | NO_EMPLOYMENT_ON_DATE)

updateDocumentDraftAction(z.object({
  documentId: Id, expectedVersion: z.int().nonnegative(),
  inputs: z.object({
    scheduleMode: z.enum(["FIXED","VARIABLE_ROTATING"]).optional(),
    fixedSchedule: z.array(z.object({                         // P-9: horario por día; prellenado desde el tramo vigente
      weekday: z.int().min(0).max(6), start: HHmm, end: HHmm, breakMin: z.int().min(0).max(240),
    }).strict()).min(1).max(7).optional(),
    restDay: z.int().min(0).max(6).optional(),
    payDates: z.string().trim().min(5).max(120).optional(),
    signCity: z.string().trim().min(2).max(80).optional(),
    documentDate: z.iso.date().optional(),
    signatureMode: z.enum(["STANDARD","DIGITAL_MARKS_WITH_WITNESSES"]).optional(),
    hrSignerName: z.string().trim().min(3).max(160).optional(),   // consentimiento
    hrSignerPosition: z.string().trim().min(2).max(120).optional(),
  }).strict(),
}).strict()) → { ok: true; version; missing: MissingVar[]; warnings: ScheduleWarning[] } | Err(... | STALE | NOT_OVERRIDABLE | INVALID)

discardDocumentDraftAction(z.object({ documentId: Id, expectedVersion: z.int() }).strict()) → { ok: true } | Err(... | INVALID_TRANSITION)

issueDocumentAction(z.object({
  documentId: Id, expectedVersion: z.int(),
  confirm: z.literal(true),           // "He revisado el documento y sus datos"
}).strict()) → { ok: true; number: string; contentHash: string; issuedAt: IsoDateTime }
  | Err(... | MISSING_DATA | SCHEDULE_EXCEEDS_LEGAL | NO_WEEKLY_REST | REST_DAY_REQUIRED | ROTATING_REQUIRES_FULL_TIME
         | MINOR_BLOCKED | CONTRACT_RECORD_REQUIRED | TEMPLATE_RESIDUALS | NO_EMPLOYMENT_ON_DATE | STALE)

recordSignatureAction(z.object({ documentId: Id, expectedVersion: z.int(), signedOn: z.iso.date() }).strict())
  → { ok: true; depositDeadline?: IsoDate; deadlineCompressed: boolean; warnings: ScheduleWarning[] } | Err(... | INVALID_SIGN_DATE | INVALID_TRANSITION)
  // Consentimiento: requiere además purposes (ver §5.3, recordPhysicalConsentAction)

recordDepositAction(z.object({
  documentId: Id, expectedVersion: z.int(),
  depositedOn: z.iso.date(), depositRef: z.string().trim().min(1).max(120),
}).strict()) → { ok: true; depositedLate: boolean } | Err(... | INVALID_DEPOSIT_DATE | INVALID_TRANSITION)

annulDocumentAction(z.object({ documentId: Id, expectedVersion: z.int(), note: Note }).strict())
  → { ok: true } | Err(... | INVALID_TRANSITION)

listLegalDocumentsAction(z.object({
  type: z.enum([...]).optional(), status: z.enum([...]).optional(), branchId: Id.optional(),
  deadline: z.enum(["DUE_SOON","OVERDUE"]).optional(), employeeId: Id.optional(),
  page: z.int().min(1).default(1), pageSize: z.int().min(10).max(100).default(25),
}).strict()) → { ok: true; total; counts: { DRAFT; DUE_SOON; OVERDUE; DEPOSITED_THIS_MONTH };
  rows: { id; employeeName; employeeCode; branchName; type; number?; templateVersion; status;
          documentDate?; signedOn?; depositDeadline?; depositedOn?; deadlineState?: "DUE_SOON" | "OVERDUE" | "DEPOSITED_LATE" }[] }

getEmployeeDocumentsTimelineAction(z.object({ employeeId: Id }).strict())
  → { ok: true; items: { id; type; number?; templateVersion; status; dates: {...} }[]; contractDiffers: boolean }
```

- **Emisión** (`issueDocumentTx`, una transacción, bloqueo por empresa para el número): relee el contexto, compone, ejecuta todas las validaciones y `findResiduals`, asigna `number = ++legalDocumentSeq`, cifra cuerpo y valores, calcula `contentHash`, renderiza el PDF completo para `issuedPdfSha256`, cambia a ISSUED y audita. Si el render falla, la transacción se revierte.
- **Formato del número:** `CT-00001` (contrato) y `CD-00001` (consentimiento), con secuencia única por empresa.

### 5.3 Consentimiento (HU-5; flag `DATA_CONSENT`)

```ts
// Server actions, DOC_MANAGER
recordPhysicalConsentAction(z.object({
  documentId: Id, expectedVersion: z.int(), signedOn: z.iso.date(),
  purposes: z.object({ identification: z.boolean(), biometrics: z.boolean(), health: z.boolean() }).strict(),
}).strict()) → { ok: true; consentEventId } | Err(FORBIDDEN | FEATURE_DISABLED | INVALID_TRANSITION | INVALID_SIGN_DATE | STALE)

revokeConsentAction(z.object({
  employeeId: Id,
  purposes: z.object({ biometrics: z.boolean(), health: z.boolean() }).strict().refine(p => p.biometrics || p.health),
  note: Note,
}).strict()) → { ok: true; templateDeleted: boolean } | Err(FORBIDDEN | FEATURE_DISABLED | NOT_FOUND | INVALID)
// health solo HEALTH_AUTHORIZED; si no, FORBIDDEN
```

**`GET /api/employee/data-consent`** (sesión EMPLOYEE)

```json
{
  "request": "sin cuerpo",
  "response200": {
    "type": "object", "additionalProperties": false,
    "required": ["versionKey", "contentHash", "blocks", "state"],
    "properties": {
      "versionKey": { "type": "string", "example": "consentimiento-172-13@2026.11-r1#v1" },
      "contentHash": { "type": "string", "pattern": "^[a-f0-9]{64}$" },
      "blocks": { "type": "array", "items": { "type": "object", "required": ["kind", "text"],
        "properties": { "kind": { "enum": ["heading", "paragraph", "list", "purpose"] }, "text": { "type": "string" }, "purpose": { "enum": ["identification", "biometrics", "health"] } } } },
      "state": { "type": "object", "properties": {
        "biometrics": { "enum": ["GRANTED", "GRACE", "NONE", "REVOKED"] },
        "health": { "enum": ["GRANTED", "NONE", "REVOKED"] } } }
    }
  },
  "errors": { "401": { "error": "UNAUTHORIZED" }, "409": { "error": "FEATURE_DISABLED" } }
}
```

**`POST /api/employee/data-consent`** (sesión EMPLOYEE)

```json
{
  "request": {
    "type": "object", "additionalProperties": false,
    "required": ["versionKey", "contentHash", "purposes"],
    "properties": {
      "versionKey": { "type": "string", "maxLength": 120 },
      "contentHash": { "type": "string", "pattern": "^[a-f0-9]{64}$" },
      "purposes": { "type": "object", "additionalProperties": false, "required": ["identification", "biometrics", "health"],
        "properties": { "identification": { "type": "boolean" }, "biometrics": { "type": "boolean" }, "health": { "type": "boolean" } } }
    }
  },
  "response200": { "type": "object", "required": ["acceptedAt", "state"], "properties": { "acceptedAt": { "type": "string", "format": "date-time" }, "state": { "$ref": "#/state" } } },
  "errors": {
    "400": { "error": "INVALID", "message": "string" },
    "401": { "error": "UNAUTHORIZED" },
    "409": { "error": "STALE_CONSENT_VERSION | FEATURE_DISABLED", "message": "string" }
  }
}
```
- El servidor **recompone** el texto y compara `contentHash`; si difiere, `STALE_CONSENT_VERSION` (nunca confía en la versión del cliente, H21-2). Aceptar con las tres casillas en `false` es válido: registra el acuse y no habilita nada.

**`POST /api/kiosk/data-consent`** (cookie de quiosco con `deviceId`, `verifyKioskDevice` de la 3A)

```json
{
  "request": {
    "type": "object", "additionalProperties": false,
    "required": ["employeeCode", "pin", "versionKey", "contentHash", "purposes"],
    "properties": {
      "employeeCode": { "type": "string", "maxLength": 32 },
      "pin": { "type": "string", "minLength": 4, "maxLength": 32 },
      "versionKey": { "type": "string" }, "contentHash": { "type": "string", "pattern": "^[a-f0-9]{64}$" },
      "purposes": { "$ref": "#/purposes" }
    }
  },
  "response200": { "type": "object", "required": ["acceptedAt"], "properties": { "acceptedAt": { "type": "string", "format": "date-time" } } },
  "errors": {
    "400": { "error": "INVALID" },
    "401": { "error": "KIOSK_UNAUTHORIZED | KIOSK_DEVICE_REVOKED | KIOSK_DEVICE_INVALID | INVALID_CREDENTIALS" },
    "403": { "error": "DEVICE_SUSPENDED | BRANCH_INACTIVE | NO_EMPLOYMENT" },
    "409": { "error": "STALE_CONSENT_VERSION | FEATURE_DISABLED" },
    "429": { "error": "RATE_LIMITED" }
  }
}
```
- Orden anti-enumeración de la 3A: PIN primero (hash ficticio si no existe el código), después estado laboral. Mismo limitador de `kiosk-rate-limit.ts`. Para obtener el texto, `GET /api/kiosk/data-consent?employeeCode=` no existe: el texto se devuelve solo tras validar el PIN en un paso previo (`POST /api/kiosk/data-consent/preview` con `employeeCode` y `pin` → `{ versionKey, contentHash, blocks }`, mismos errores).

**Cambios en las rutas de marcaje** (con `DATA_CONSENT` encendido):

```json
{
  "POST /api/punches y POST /api/kiosk/punch": {
    "cambio": "se elimina el 403 BIOMETRIC_CONSENT_REQUIRED",
    "sin (b) vigente": "si llega 'selfie' se descarta sin leer ni guardar; no se compara; el marcaje sigue y la respuesta añade consentRequired",
    "response200 (campo nuevo)": { "consentRequired": { "type": "boolean" }, "biometricMode": { "enum": ["FACE", "NONE"] } },
    "errores": "sin cambios respecto del contrato vigente de la 3A (§5.13 e I-3 del ADR 020)"
  },
  "POST /api/onboarding/complete y re-enrolamiento en quiosco": {
    "cambio": "biometricConsentAccepted deja de bastar: se exige (b) GRANTED registrado por /api/employee/data-consent o por el flujo de invitación",
    "error nuevo": { "403": { "error": "BIOMETRIC_CONSENT_REQUIRED", "message": "Acepta el consentimiento de biometría para enrolar tu rostro, o continúa sin biometría" } },
    "garantia": "0 imágenes recibidas antes del ACCEPT de (b): el cliente no abre la cámara y el servidor rechaza el cuerpo con imagen"
  },
  "POST /api/employee/biometric-consent": { "410": { "error": "USE_DATA_CONSENT" } }
}
```

### 5.4 Descarga de PDF (HU-3; flag `LEGAL_DOCUMENTS`; DOC_MANAGER)

**`GET /api/legal-documents/{id}/pdf?set=all|single&disposition=attachment|inline`**

```json
{
  "request": {
    "params": { "id": { "type": "string", "format": "cuid" } },
    "query": { "set": { "enum": ["all", "single"], "default": "all" }, "disposition": { "enum": ["attachment", "inline"], "default": "attachment" } }
  },
  "response200": {
    "headers": {
      "Content-Type": "application/pdf",
      "Content-Disposition": "attachment; filename=\"CT-00012-<codigo>.pdf\"",
      "Cache-Control": "no-store",
      "X-Content-Type-Options": "nosniff"
    },
    "body": "PDF binario: borrador con marca de agua, o emitido desde la copia congelada"
  },
  "errors": {
    "401": { "error": "UNAUTHORIZED" },
    "403": { "error": "FORBIDDEN" },
    "404": { "error": "NOT_FOUND" },
    "409": { "error": "FEATURE_DISABLED" },
    "500": { "error": "PDF_RENDER_FAILED" }
  }
}
```
- La descarga de un documento emitido se audita (CA-3.6); la del borrador no contiene datos congelados pero también se audita como `legalDoc.draft.preview` (solo conteo, sin valores).
- El nombre de archivo usa el número y el código del colaborador, nunca el nombre ni la cédula.

### 5.5 Plantillas por empresa (HU-7, fase 2; ADMIN_ONLY; flag `LEGAL_DOCUMENTS`)

```ts
previewTemplateVersionAction({ type, editableBlocks: { blockId: string; text: string }[] })
  → { ok: true; diff: DiffLine[]; errors: TemplateIssue[]; warnings: TemplateIssue[] }
publishTemplateVersionAction({ type, editableBlocks, note: Note, expectedVersionNumber: z.int(), acknowledgeLegalResponsibility: z.literal(true) })
  → { ok: true; versionNumber } | Err(UNKNOWN_VARIABLE | MISSING_REQUIRED_VARIABLE | LOCKED_CLAUSE_MODIFIED | PENALTY_TERMS_BLOCKED | STALE | FORBIDDEN)
```
- Solo los bloques `editable` (§2.6.1); los bloqueados se copian de la base. Aviso CA-7.5 y diferencia visible. Una base nueva de GeboArt no modifica versiones CUSTOM y crea el aviso "Hay una nueva versión base disponible" (CA-7.6).

---

## 6. Seguridad

### 6.1 Matriz de acceso (verificada en el servidor en cada consulta, también en la descarga)

| Recurso | ADMIN | HR | ADMIN con concesión HR | SUPERVISOR | EMPLOYEE (propio) | SUPER_ADMIN | Otra empresa |
|---|---|---|---|---|---|---|---|
| Datos legales de la empresa y representante | Lee y edita | Lee | Lee y edita | — | — | — | 404 |
| Dirección postal de sucursal | Lee y edita | Lee | Lee y edita | Lee (su ámbito) | — | — | 404 |
| Nacionalidad, estado civil, residencia, funciones, salario | Lee y edita | Lee y edita | Lee y edita | **No** (no se seleccionan) | Fase 2 (P-15) | **No** (D-14) | 404 |
| Contratos (borrador, emitido, PDF) | Todo | Todo | Todo | **No** | Fase 2 (P-15) | **No** | 404 |
| Estado del consentimiento (a) y (b) con fechas | Lee | Lee y registra | Lee y registra | "Biometría habilitada: sí/no" | Lee y acepta o revoca | **No** | 404 |
| Estado de (c) salud | **No** ("Datos reservados a Gestión Humana") | Lee y registra | Lee y registra | **No** | Lee y acepta o revoca | **No** | 404 |
| Plantillas (fase 2) | Edita y publica | Lee | Edita y publica | — | — | — | 404 |

- `visibility.ts` es la única función de proyección; Q21-9 la prueba con todas las filas y superficies (ficha, listado, PDF, auditoría, línea de tiempo).
- Los documentos no aparecen en exportaciones generales (CSV de reportes o nómina) ni en el centro de notificaciones con datos personales.

### 6.2 Validación de entradas e inyección

- zod `.strict()` en todo; longitudes máximas; NFC; rechazo de `{{`, `}}` y caracteres de control en cualquier valor que llegue a una plantilla.
- Sustitución de una sola pasada sobre un catálogo cerrado: no hay ejecución de código, evaluación de expresiones, `eval`, `Function`, motores con lógica (Handlebars, EJS, Liquid, MDX) ni HTML. La salida es texto plano dibujado por `pdfkit` o por nodos de texto de React.
- PDF: el nombre del archivo y los metadatos se construyen con valores saneados (número y código); nunca con texto libre de RRHH.
- Ids siempre filtrados por `companyId` de la sesión; nunca se acepta `companyId` del cliente.
- `Cache-Control: no-store` y `nosniff` en la descarga.

### 6.3 Personalización (fase 2, R-9)

- Solo bloques editables. Filtro de términos de sanción (`multa`, `penaliza`, `descuento`, `deducción`, `rebaja`, `sanción pecuniaria`, `retención` y variantes con y sin tilde): si aparecen en un bloque editable, `PENALTY_TERMS_BLOCKED`, sin anulación posible por la empresa. `[Especulando]` El filtro no es exhaustivo; la mitigación principal es que deducciones, jornada y política digital están bloqueadas, y el aviso de responsabilidad legal (CA-7.5).

### 6.4 Auditoría (HU-8)

| Acción | `action` | `before` / `after` (sin valores personales, CA-8.2) |
|---|---|---|
| Ficha de empresa | `company.legalProfile.update` | valores de empresa (no son personales) |
| Representante | `company.legalRepresentative.set` | nombre y cargo; cédula enmascarada (últimos 4) |
| Dirección de sucursal | `branch.postalAddress.update` | valor (no personal) |
| Datos del contrato del colaborador | `employee.contractData.update` | **solo** `changedFields: string[]` |
| Generar, actualizar, descartar borrador | `legalDoc.draft.create` / `.update` / `.discard` | tipo, versión de plantilla, variante elegida |
| Vista previa | `legalDoc.draft.preview` | — |
| Emitir | `legalDoc.issue` | número, `contentHash`, versión |
| Descargar emitido | `legalDoc.download` | número, `set` |
| Firma, depósito, anulación | `legalDoc.sign` / `.deposit` / `.annul` | estado anterior y nuevo, fechas, referencia, nota |
| Aceptar o revocar consentimiento | `dataConsent.accept` / `.revoke` | versión, finalidades, canal; (c) solo como `RESTRICTED_HEALTH` |
| Borrado de plantilla facial | `employee.biometric.delete` | motivo (`CONSENT_REVOKED` o `RETENTION_12M`) |
| Publicar plantilla (fase 2) | `legalTemplate.publish` | versión, `bodyHash`, nota |

- `audit-sanitizer.ts` añade `nationality`, `civilstatus`, `residenceaddress`, `jobduties`, `salaryamount`, `renderedbodyenc`, `variablesenc` y `cedula` (fuera de `company.legalRepresentative.set`, donde se enmascara).

### 6.5 Secretos y cifrado

- `BIOMETRIC_ENCRYPTION_KEY` (32 bytes, hex) obligatoria en producción: sin ella, `encrypt` y `decrypt` lanzan y el arranque de las rutas afectadas responde 500 (B21-3). Se elimina el uso de `SESSION_SECRET` y de la clave de prueba fuera de `NODE_ENV=test`. `[Seguro]` Afecta también a `faceTemplateEnc` y `sensitiveDetailsEnc` de la 3A: el dueño debe tener la variable configurada antes del despliegue (sin coste).
- Ningún secreto, cadena de conexión ni valor de clave se escribe en documentos, logs ni auditoría.

### 6.6 Gobernanza

- Migraciones L1 y L2 en entornos compartidos: autorización del dueño. Activar cada flag en producción: Nivel 3, solo el dueño, con la evidencia legal en el vault. Instalar `pdfkit`: aprobación del dueño de este ADR (coste $0). Sin commits, push ni despliegues sin autorización.

---

## 7. Plan de implementación

Estimación: S ≈ 0,5 días · M ≈ 1-2 días · L ≈ 3-4 días. **Hito previo obligatorio:** commit de la Etapa 3A backend (el working tree tiene sus cambios sin commit; no se tocan).

```mermaid
flowchart LR
  E3A[Commit Etapa 3A] --> B0[B21-0 spike pdfkit en Netlify]
  E3A --> B1[B21-1 L1 columnas]
  B1 --> B2[B21-2 L2 tablas y triggers]
  B4[B21-4 dominio puro: catálogo, motor, letras, horario, plazo, edad] --> B5
  B6[B21-6 plantillas base limpias] --> B5[B21-5 contexto y tx de documentos]
  B2 --> B5
  B7[B21-7 flags] --> B5
  B0 --> B8[B21-8 PDF]
  B5 --> B8
  B5 --> B9[B21-9 server actions y rutas]
  B8 --> B9
  B2 --> B10[B21-10 consentimiento y puerta]
  B7 --> B10
  B3[B21-3 clave de cifrado fallo cerrado] --> B10
  B10 --> B11[B21-11 purga biometría 12 meses]
  B1 --> B12[B21-12 ficha empresa, sucursal, colaborador]
  B5 --> B13[B21-13 auditoría y saneador]
  UX[UX - plantillas-documentos-legales] --> F1
  B12 --> F1[F21-1 fichas]
  B9 --> F2[F21-2 listado Documentos]
  B9 --> F3[F21-3 borrador y vista previa]
  F3 --> F4[F21-4 ciclo firma, depósito, anulación]
  B10 --> F5[F21-5 diálogo de consentimiento BYOD y quiosco]
  B10 --> F6[F21-6 consentimiento en ficha y revocación]
  F1 & F2 & F4 & F5 & F6 & B11 & B13 --> Q[QA Q21-*]
  Q --> CR[CR estándar + checklist legal CL-*]
  CR --> LEG[Compuerta legal y Nivel 3]
```

### 7.1 backend-dev (incluye DevOps)

| # | Tarea | Depende | Est. | Tests |
|---|---|---|---|---|
| B21-0 | Spike: `pdfkit` con versión exacta; render de 1 página con tildes en un route handler de Node; build de Next y empaquetado de la función de Netlify; `serverExternalPackages` solo si hace falta. Informe en `Implementacion/` | Commit 3A, aprobación de P-ADR21-1 | S | Render en el build; PDF abre con tildes y ñ; tamaño de la función dentro del límite |
| B21-1 | **L1**: enums y columnas aditivas (§4.2) con CHECK | Commit 3A | S | `migrate reset` + seed en verde; `migrate diff` vacío; defaults correctos |
| B21-2 | **L2**: tablas, EXCLUDE del representante, triggers de inmutabilidad y transición, CHECKs, índices y RLS | B21-1 | M | Integración en Postgres 16: UPDATE de un emitido rechazado; DELETE de un emitido rechazado; transición inválida rechazada; evento de consentimiento inmutable; solape de representantes 23P01 |
| B21-3 | Clave de cifrado con fallo cerrado en producción (H21-3); `encryptDocumentPayload` sobre `node:crypto` | — | S | Sin clave y `NODE_ENV=production` → error; en test usa la clave de test; descifrado de `faceTemplateEnc` existente sigue funcionando con la clave configurada |
| B21-4 | Dominio puro: `catalog`, `engine`, `amount-words`, `schedule-clause`, `deposit-deadline`, `age`, `nationalities`, `civil-status`, `canonical-hash`, `state-machine`, `visibility` | — (paralelo) | L | Unitarios: residuos, clave desconocida, inyección `{{` en valores, una sola pasada; ≥ 30 montos + propiedad con analizador inverso; 44 h, 8 h, 6/36, 36 h de descanso, sábado después de 12:00, pausa Art. 157, cruce de medianoche, horario por día; plazo con fines de semana, feriados, base = min(fecha, firma) y comprimido; edad 17 años 364 días → bloqueo y 18 exactos → permitido; proyección por rol |
| B21-5 | `context.ts` y `tx.ts` (borrador, actualización, descarte, emisión, firma, depósito, anulación) con concurrencia optimista y número por empresa; `ensureCompanyTemplatesTx` | B21-2, B21-4, B21-6, B21-7 | L | Integración: emitir congela (cambiar ficha, sucursal y plantilla después → `contentHash` y bytes del PDF idénticos); emisión concurrente de dos documentos → números distintos; STALE; P-20 en OPTIONAL y REQUIRED; FIXED_TERM bloqueado; DAILY bloqueado; sin periodo → `NO_EMPLOYMENT_ON_DATE` |
| B21-6 | Plantillas base limpias como datos (§2.6), con `legalReview: null` | — (paralelo) | M | Test de residuos sobre las dos; todas las variables en el catálogo; las obligatorias del Art. 24 presentes en las dos variantes |
| B21-7 | `flags.ts`: `LEGAL_DOCUMENTS` y `DATA_CONSENT`, mensajes por flag, `.env.example` y README | Commit 3A | S | OFF en producción, ON en staging; ningún `NEXT_PUBLIC_` |
| B21-8 | `pdf.ts`: carta, márgenes, ejemplares rotulados con "Página X de Y" por ejemplar, pie con número, versión y huella, marca de agua de borrador, faltantes resaltados, firmas STANDARD y con testigos, metadatos deterministas, `issuedPdfSha256` | B21-0, B21-5 | M | 4 ejemplares con numeración reiniciada; 2 en consentimiento; misma huella al volver a descargar; aviso de revisión legal pendiente en staging |
| B21-9 | Server actions de §5.1 a §5.4 y ruta de PDF, con errores tipados y auditoría | B21-5, B21-8 | M | Por CA: 2.1-2.9, 3.1-3.6, 4.1-4.8; FORBIDDEN para SUPERVISOR, EMPLOYEE y SUPER_ADMIN; otra empresa → 404 |
| B21-10 | `consent.ts` y rutas de §5.3: estado, aceptación por BYOD y quiosco (PIN primero), firma física, revocación con borrado de la plantilla, gracia de 30 días; cambios en `api/punches`, `api/kiosk/punch`, `api/onboarding/complete` y re-enrolamiento; 410 en `biometric-consent`; `reviewReason` y PENDING solo con `nonBiometricPunchReview` | B21-2, B21-3, B21-7 | L | Sin (b): 0 imágenes guardadas, marcaje 200 con `consentRequired`; con (b): flujo actual; revocación → `faceTemplateEnc` nulo en la misma tx; versión anterior en gracia → captura permitida; gracia vencida → vía alternativa; `contentHash` manipulado → 409; flag OFF → comportamiento actual intacto (tests de 0.2.x y 3A en verde) |
| B21-11 | Purga de plantillas faciales a los 12 meses de la terminación sin reingreso, dentro de `reconcileEmploymentStatus` de la 3A; idempotente; auditoría por colaborador | B21-10 | S | Fixture con baja hace 12 meses y 1 día → borrada; 11 meses → conservada; reingreso → regla de la 3A sin cambios |
| B21-12 | Acciones de la ficha (§5.1): empresa, representante, sucursal y colaborador; proyección por rol en las consultas existentes | B21-1, B21-2 | M | CA-1.1 a 1.6; SUPERVISOR no recibe los campos (inspección del objeto devuelto); RNC y cédula inválidos rechazados |
| B21-13 | Saneador de auditoría y entradas de §6.4 | B21-5 | S | CA-8.1 (una entrada por acción) y CA-8.2 (0 valores personales en `before`/`after`) |

### 7.2 frontend-dev (Bento y mobile-first, WCAG 2.1 AA)

| # | Tarea | Depende | Est. |
|---|---|---|---|
| F21-0 | Leer `UX - plantillas-documentos-legales` (pendiente, P-ADR21-15) y las guías locales de Next | UX | — |
| F21-1 | Configuración: pestaña "Datos legales" (razón social, RNC con `getRncValidationFeedback`, domicilio, ciudad, correo ARCO, Reglamento Interior "depositado (Art. 133)", anticipación de turnos, revisión de marcajes sin biometría) y representante con historial; dirección postal en sucursales; pestaña "Datos del contrato" en la ficha (nacionalidad con buscador de países, estado civil de lista cerrada, residencia, funciones) | B21-12 | M |
| F21-2 | `/admin/documentos`: Bento de 4 conteos, filtros (estado, tipo, sucursal, plazo), tabla con chips "Depósito por vencer: dd/mm/aaaa" y "Depósito vencido", estado vacío | B21-9 | M |
| F21-3 | Borrador: vista previa PDF incrustada + panel de faltantes con enlaces; selector de variante de horario con la propuesta; editor de horario por día (FIXED); día de descanso; fechas de pago; ciudad y fecha; modo de firma; avisos (Art. 147 sábado, Art. 157, fecha de firma distinta); recordatorio del cartel Art. 159 en rotativo; diálogo de emisión con confirmación | B21-9 | L |
| F21-4 | Ciclo: registrar firma (muestra fecha límite y aviso de plazo comprimido), registrar depósito (fecha y referencia), anular (nota), descargar 4 ejemplares o uno; línea de tiempo en la ficha; aviso CA-4.7 | F21-3 | M |
| F21-5 | `DataConsentDialog` en `/marcar`, onboarding y quiosco: texto completo, 3 casillas sin marcar, botones "Aceptar selección" y "Continuar sin biometría"; la cámara no se abre sin (b); mensaje tras marcaje en gracia | B21-10 | M |
| F21-6 | Ficha: estado del consentimiento por rol (CA-5.8, CA-6.3), revocación con nota, emisión del formulario físico y registro de firma con finalidades | B21-10, F21-4 | S |

### 7.3 qa-engineer

| # | Tarea | Est. |
|---|---|---|
| Q21-1 | Matriz de trazabilidad CA → test para HU-1 a HU-5, HU-8 a HU-10 y la variante rotativa | M |
| Q21-2 | **Limpieza** (CA-2.3): test automático sobre las dos plantillas base en todas sus variantes y sobre 20 documentos emitidos de muestra: 0 `{{`, `}}`, `[n]`, `(ej.`, acentos graves y corchetes de campo | S |
| Q21-3 | **Montos** (CA-2.4): ≥ 30 casos fijos (0.01, 1.00, 21 000.00, 100 000.00, 1 000 000.00, 1 000 001.50, 15 450.50, etc.) y propiedad con 1 000 montos aleatorios contra el analizador inverso | S |
| Q21-4 | **Horario y jornada**: 44 h y 8 h exactas (permitido), 44,5 h (bloqueo), tope 36 (Art. 148), sin 36 h libres (bloqueo), varios días libres sin elegir (bloqueo), sábado 13:00 (aviso), pausa de 30 min con 5 h seguidas (aviso), cruce de medianoche ("del día siguiente"), horario por día; **rotativo**: no imprime horario fijo, `DIAS_ANTICIPACION_TURNO` en letras y número, rechazo fuera de 24-168, bloqueo con jornada distinta de 8/44, propuesta del modo según el tramo y la plantilla | M |
| Q21-5 | **Inmutabilidad y estados**: cambiar ficha, sucursal, representante y plantilla tras emitir → 0 diferencias (hash y bytes del PDF); transiciones inválidas por servidor y por trigger; un DEPOSITED no se anula; un emitido no se borra | M |
| Q21-6 | **Plazo del Art. 22**: tabla de casos (firma lunes a domingo; tercer día en sábado, domingo y feriado; feriado encadenado; base = min(fecha, firma); comprimido); avisos "por vencer" y "vencido" con `vi.setSystemTime`; depósito fuera de plazo marcado sin bloquear | S |
| Q21-7 | **Menores y modalidades**: 17 años y 364 días → mensaje literal de P-21; FIXED_TERM y WORK_OR_SERVICE → sin acción y `NO_TEMPLATE_FOR_MODALITY`; DAILY y HOURLY → `UNSUPPORTED_SALARY_TYPE` | S |
| Q21-8 | **PDF**: carta, "Página X de Y" por ejemplar, 4 ejemplares rotulados, 2 en consentimiento, marca de borrador en cada página, señas digitales con la certificación del Art. 21, pie con número, versión y huella | S |
| Q21-9 | **Roles y tenant**: matriz §6.1 × superficies (ficha, listado, PDF, línea de tiempo, auditoría, respuestas de API), incluidas "ADMIN sin concesión", "con concesión" y "con concesión retirada" para (c); otra empresa → 404 | M |
| Q21-10 | **Consentimiento**: 0 capturas sin (b) por cualquier vía (consulta de verificación de `faceTemplateEnc` y del almacén de selfies antes y después); marcaje sin biometría aceptado y sin efecto salarial (nómina idéntica a la de un marcaje con selfie del mismo horario); PENDING solo con la opción de empresa y visible en el cierre; revocación borra la plantilla; gracia de 30 días; evidencia completa sin geolocalización | M |
| Q21-11 | **No penalización** (HU-10, I-NP-1 a 8): test de arquitectura de importaciones (§2.5.1); la emisión no crea `PayrollAdjustment` ni cambia `PayrollItem`; texto de la TERCERA (ambas variantes), CUARTA y SEXTA sin condición de autorización previa ni consecuencia salarial | S |
| Q21-12 | **Flags**: OFF → `FEATURE_DISABLED` con cliente manipulado y comportamiento actual de consentimiento intacto; ON → flujo nuevo | S |
| Q21-13 | Accesibilidad (360 px, teclado, lector de pantalla en el diálogo de consentimiento y en el borrador), README y versión **0.4.0** en `package.json`, `package-lock.json`, README del repo y README canónico; filas de referencia técnica de las funciones nuevas | M |

### 7.4 code-reviewer

| # | Tarea | Salida |
|---|---|---|
| CR | Revisión estándar | `CR - plantillas-documentos-legales` |
| CL | **Checklist legal** (condición de los dos flags), con evidencia de archivo y línea | sección del mismo CR |

| # | Comprobación legal | Criterio |
|---|---|---|
| CL-1 | Art. 24: cada ordinal tiene sus variables en las dos variantes de la TERCERA | Lista de §2.5.1 en verde |
| CL-2 | Art. 22: el cierre dice "dentro de los tres (3) días de su fecha"; 0 apariciones de "hábiles" en el contrato; la función de plazo implementa §2.7 | Revisión + Q21-6 |
| CL-3 | Horas extra: ninguna cláusula condiciona el pago a autorización ni usa "por disposición del empleador" como requisito; cita Arts. 146, 151, 156 y 203 | Texto de la TERCERA FIXED y VARIABLE_ROTATING |
| CL-4 | CUARTA: descuentos limitados a la lista literal del Art. 201; ninguno originado en tardanzas, ausencias u omisiones | Texto |
| CL-5 | SEXTA: sin consecuencia salarial; prueba por todos los medios (Art. 16) | Texto |
| CL-6 | OCTAVA: A solo con `hasHomologatedInternalRegulations = true`; B en los demás casos; RRHH no puede forzarla | Test + texto |
| CL-7 | SÉPTIMA: no ata el consentimiento biométrico ni de salud al contrato | Texto |
| CL-8 | **Verdad del consentimiento** (CA-5.9): cada afirmación de seguridad, roles y plazos es cierta en el código desplegable (AES solo donde se cifra; clave dedicada; sin rol médico; purga a 12 meses; borrado al revocar; nada sobre selfies mientras siga abierto P-ADR21-8) | Tabla de §2.6.4 con evidencia |
| CL-9 | Menores: bloqueo con el mensaje literal | Q21-7 |
| CL-10 | Art. 21: bloque de testigos con la certificación de lectura y aprobación | PDF |
| CL-11 | Limpieza: 0 marcas de cita, ejemplos y variables sin resolver | Q21-2 |
| CL-12 | No penalización: ninguna variable alimentada por asistencia y ninguna escritura en nómina; extiende CR-A del ADR 020 | Q21-11 |

---

## 8. Decisiones (D-n) y alternativas descartadas

| D | Decisión | Alternativas descartadas y motivo |
|---|---|---|
| D-1 | Plantillas como JSON de bloques con variantes cerradas, versiones base en el repositorio y copia inmutable por empresa | (a) Markdown con `{{}}` libre: no permite marcar bloques bloqueados ni variantes sin lógica en la plantilla. (b) Plantillas en archivos `.docx`: requiere librerías de Office y no hay forma fiable de validar residuos ni bloqueos. (c) Texto solo en la BD sin base en el repositorio: pierde la revisión de código del texto legal |
| D-2 | Motor propio de una sola pasada con catálogo cerrado | Handlebars, EJS, Liquid o MDX: introducen lógica, helpers y riesgo de ejecución o inyección; el caso de uso no necesita bucles ni expresiones |
| D-3 | Copia congelada cifrada + `contentHash` canónico + `issuedPdfSha256` | (a) Guardar solo el PDF en almacenamiento: no hay almacenamiento persistente decidido (H21-4) y añade coste y URLs firmadas. (b) Regenerar desde los datos vivos: viola CA-4.2. (c) Hash solo de los bytes del PDF: depende de la versión de la librería |
| D-4 | Valores E y C en vivo en el borrador; solo R persiste | Copiar todo al crear el borrador: el borrador se desincroniza de la ficha y obliga a "refrescar" |
| D-5 | Inmutabilidad y transiciones en trigger además de la aplicación | Solo en la aplicación: un script o una acción futura podría alterar un documento firmado |
| D-6 | `pdfkit` en el servidor | (a) `window.print()` (patrón actual): sin archivo descargable estable, sin "Página X de Y" fiable entre navegadores, márgenes del usuario, sin huella. (b) Puppeteer o Chromium sin cabeza: decenas de MB, límites de la función de Netlify y arranque lento. (c) `@react-pdf/renderer`: numeración global, no por ejemplar, sin fusionar documentos (exigiría una segunda librería), y riesgo de compatibilidad con React 19.3. (d) `pdf-lib` solo: no compone texto con saltos de línea |
| D-7 | Plazo calculado al leer, desde min(fecha del documento, firma), 3 días calendario con retroceso a día hábil | (a) Días hábiles (plantilla de origen): sin respaldo en el Art. 22. (b) Desde la firma solamente: la ley cuenta desde "su fecha". (c) Cron de avisos: no hay infraestructura de tareas propia y el estado se deriva sin coste |
| D-8 | Edad a la fecha del documento, en letras y número | Edad a la fecha de alta: el Art. 24 la exige al contratar |
| D-9 | Eventos de consentimiento inmutables con caché en `Employee` | (a) Solo campos en `Employee` (modelo actual): no guarda finalidades, contenido, canal ni historial (H21-2). (b) Solo eventos sin caché: la puerta del marcaje haría una consulta de agregación en cada marcaje |
| D-10 | Tres finalidades; (a) como acuse sin efecto técnico | Un consentimiento único (plantilla de origen): no es específico por finalidad e impide negarse solo a la biometría |
| D-11 | Sin (b), marcaje por código y PIN sin imagen; revocar borra la plantilla | (a) Mantener el 403 actual: consentimiento no libre (R-5). (b) Solo inhabilitar la plantilla al revocar: conserva un dato biométrico sin base; el borrado es más simple y coincide con la validación del anexo A |
| D-12 | Reutilizar `EmploymentContract`, `BaseScheduleSegment`, `ServicePeriod`, `flags.ts` y la concesión HR de la 3A | Un modelo de contrato propio de documentos: duplicaría la modalidad y las fechas y podría contradecir la 3A |
| D-13 | Dos flags | Uno solo: el consentimiento corrige un riesgo actual (403) y no debe esperar a la revisión del contrato, ni al revés |
| D-14 | SUPER_ADMIN sin acceso a datos personales del contrato ni a documentos | Acceso de soporte: contrario a la minimización; si hace falta soporte, se crea una concesión auditada en otra Spec |
| D-15 | Datos personales del contrato capturados solo para el contrato y auditados por nombre de campo | Auditar valores: contradice CA-8.2 |
| D-16 | Variante rotativa bloqueada a 8/44 en la fase 1 | Usar el texto fijo con cualquier jornada: fijaría una jornada normal mayor que la pactada (perjuicio al trabajador) |

---

## 9. Riesgos y consecuencias

### 9.1 Positivas

- `[Seguro]` 0 contratos con omisiones del Art. 24 por diseño (bloqueo de emisión).
- `[Seguro]` El consentimiento deja de bloquear el marcaje y pasa a ser libre, específico, versionado y probado con huella del contenido.
- `[Seguro]` Ningún documento firmado puede cambiar después (trigger + hash).
- `[Seguro]` El texto del contrato corrige tres puntos que contradecían el Código (plazo "hábiles", autorización previa de horas extra, descuentos más amplios que el Art. 201).
- `[Probable]` RRHH reduce a menos de 5 min la preparación de un contrato con la ficha completa (métrica de la Spec).

### 9.2 Negativas y riesgos

| # | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R21-1 | Las plantillas y los dictámenes no tienen firma de abogado colegiado; un defecto se multiplica por cada empresa | `[Seguro]` | Compuerta legal (§11), `legalReview` en la versión y aviso en el pie |
| R21-2 | `pdfkit` y el empaquetado de Next/Netlify | `[Probable]` | B21-0 antes de todo; versión exacta |
| R21-3 | Cambio de versión de `pdfkit` altera los bytes del PDF de documentos emitidos | `[Probable]` | El hash legal es el canónico del contenido; `issuedPdfSha256` se usa para detectar deriva; actualizar exige prueba de huellas |
| R21-4 | Sin la vía biométrica, aumenta el riesgo de suplantación para quien no consiente | `[Seguro]` | PIN y geocerca siguen; revisión opcional de la empresa; es el precio de un consentimiento libre |
| R21-5 | El consentimiento afirma algo que deja de ser cierto por un cambio posterior del código | `[Probable]` | CL-8 en cada versión del texto; test que falla si `faceTemplateEnc` deja de cifrarse o si falta la purga |
| R21-6 | Selfies sin almacenamiento persistente decidido y sin purga (H21-4, H21-5) | `[Seguro]` | Fuera de alcance; P-ADR21-8 condiciona la activación de `DATA_CONSENT` |
| R21-7 | La variante rotativa podría no satisfacer "las horas" del Art. 24 ord. 2 a juicio de un tribunal | `[Probable]` | Pregunta expresa al abogado; FIXED es la propuesta por defecto cuando hay horario único |
| R21-8 | El sistema no valida el salario mínimo (Art. 193) ni las excepciones del Art. 150 | `[Seguro]` | Riesgo declarado en la emisión ("Verifique el salario mínimo aplicable"); backlog |
| R21-9 | Fase 2: una empresa introduce sanciones en bloques editables | `[Especulando]` | Bloques sensibles bloqueados, filtro de términos y aviso de responsabilidad |
| R21-10 | Coordinación con la 3A: archivos compartidos sin commit | `[Seguro]` | Arranque tras el commit de la 3A; migraciones con marca posterior |
| R21-11 | La clave obligatoria rompe un despliegue sin `BIOMETRIC_ENCRYPTION_KEY` | `[Seguro]` | Documentarla en `.env.example` y en el runbook; fallo explícito y temprano |
| R21-12 | Art. 43 (sistemas de control personal) podría exigir comunicar la biometría al Departamento de Trabajo | `[Especulando]` | Pregunta al abogado (P-ADR21-14) |

---

## 10. Preguntas abiertas para el dueño (con recomendación)

| #          | Pregunta                                                                                                                                                        | Recomendación                                                                                                                                                           |
| ---------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| P-ADR21-1  | ¿Autoriza instalar `pdfkit` (MIT, $0) como única dependencia nueva?                                                                                             | **Sí.** Es la opción más ligera que da ejemplares con "Página X de Y" propia y huella estable (D-6).                                                                    |
| P-ADR21-2  | Art. 24 ord. 1 pide los datos personales "de los contratantes". ¿El representante del empleador debe llevar también sexo, estado civil y domicilio?             | Si debe llevarlos                                                                                                                                                       |
| P-ADR21-3  | `DIAS_ANTICIPACION_TURNO` se llama "días" pero su ejemplo está en horas. ¿Unidad y valor por defecto?                                                           | Guardar en **horas** (24 a 168), por defecto **48**, y renombrar la clave a `HORAS_ANTICIPACION_TURNO` antes de publicar la plantilla.                                  |
| P-ADR21-4  | La variante rotativa fija 8 h y 44 h en el texto. ¿Se parametriza con la jornada pactada del colaborador?                                                       | **Sí**, con `{{HORAS_DIARIAS_ORDINARIAS}}` y `{{HORAS_SEMANALES_ORDINARIAS}}`, validado por el abogado. Hasta entonces, bloqueo para jornadas distintas de 8/44 (D-16). |
| P-ADR21-5  | ¿La finalidad (a) es un acuse de información y no un consentimiento (base legal: contrato y Art. 161)?                                                          | **Sí**: su ausencia no tiene efecto técnico; confirmarlo con el abogado.                                                                                                |
| P-ADR21-6  | Al revocar la biometría, ¿se **borra** la plantilla (y no solo se inhabilita)?                                                                                  | **Sí, borrar** (D-11); coincide con la validación del anexo A.                                                                                                          |
| P-ADR21-7  | Si la fecha real de firma difiere de la fecha impresa del contrato, ¿basta con contar el plazo desde la anterior y avisar, o se exige anular y volver a emitir? | Contar desde la anterior y avisar; recomendar volver a emitir si difieren.                                                                                              |
| P-ADR21-8  | Las selfies se guardan sin cifrar y, sin Supabase, en memoria; no se borran por `selfieRetentionDays`. ¿Dónde vivirán y con qué purga?                          | Decidir el almacenamiento en un devfix o Spec propia **antes** de activar `DATA_CONSENT`; mientras, el formulario no menciona las fotos de marcaje.                     |
| P-ADR21-9  | ¿El retiro del 403 de consentimiento (H21-1) va con el flag `DATA_CONSENT` o como devfix inmediato?                                                             | Con el flag, y activarlo en cuanto se cumplan sus condiciones: sin el formulario nuevo no hay registro informado de la negativa.                                        |
| P-ADR21-10 | Excepciones del Art. 150 (dirección, intermitentes) y jornada corrida del Art. 157: ¿se modelan?                                                                | No en la fase 1: bloqueo por encima de 8/44 y aviso en la pausa; backlog con Spec propia.                                                                               |
| P-ADR21-11 | Trabajo después del sábado 12:00 m. (Art. 147): ¿aviso o bloqueo?                                                                                               | **Aviso**, porque existen resoluciones ministeriales que el sistema no conoce.                                                                                          |
| P-ADR21-12 | ¿El sábado cuenta como día hábil para el retroceso del plazo de depósito?                                                                                       | **No** (lunes a viernes sin feriados), lo más estricto.                                                                                                                 |
| P-ADR21-13 | Los textos A y B de la OCTAVA aprobados por el dictamen no están en el vault.                                                                                   | Aportarlos; si no, se usan los de §2.6.2 y los revisa el abogado.                                                                                                       |
| P-ADR21-14 | ¿Debe la empresa comunicar la biometría al Departamento de Trabajo por el Art. 43?                                                                              | Incluirlo en las preguntas al abogado colegiado.                                                                                                                        |
| P-ADR21-15 | No hay documento UX de esta feature.                                                                                                                            | Convocar a `ux-designer` (`UX - plantillas-documentos-legales`) antes de las tareas F21-*; el backend puede avanzar en paralelo.                                        |
| P-ADR21-16 | ¿Cifrar el contenido congelado de los documentos emitidos?                                                                                                      | **Sí** (D-3): reduce la exposición en copias de la BD y permite afirmarlo en el consentimiento.                                                                         |

---

## 11. Compuertas de activación (Nivel 3, solo el dueño)

| Flag | Condición 1 | Condición 2 | Condición 3 | Evidencia en el vault |
|---|---|---|---|---|
| `CHECKIN_FLAG_LEGAL_DOCUMENTS` | Revisión escrita de un **abogado colegiado** (nombre, número de colegiatura y fecha) de la plantilla del contrato: FIXED, VARIABLE_ROTATING, OCTAVA A y B, firmas, y respuestas a P-ADR21-2, 4 y 14 | CR con CL-1 a CL-7 y CL-9 a CL-12 APROBADO | `legalReview` cargado en la versión base publicada | `Legal/Legal - revision-abogado-plantillas-documentos` (por crear) y `Code-Review/CR - plantillas-documentos-legales` |
| `CHECKIN_FLAG_DATA_CONSENT` | Revisión del abogado colegiado del formulario y de P-ADR21-5 y 6 | CL-8 verificado sobre lo desplegado (B21-3 y B21-11 en producción; P-ADR21-8 resuelto) | CR APROBADO | Ídem |

La release 0.4.0 puede desplegarse con los dos flags apagados: la ficha legal funciona y el comportamiento de consentimiento y marcaje es el actual.

---

## 12. Handoff

- **backend-dev:** B21-0 a B21-13, en el orden de §7, después del commit de la Etapa 3A y con este ADR aprobado.
- **frontend-dev:** F21-1 a F21-6, después de la UX (P-ADR21-15).
- **qa-engineer:** Q21-1 a Q21-13; salida `QA - plantillas-documentos-legales`.
- **code-reviewer:** CR estándar y checklist legal CL-1 a CL-12; salida `CR - plantillas-documentos-legales`.
