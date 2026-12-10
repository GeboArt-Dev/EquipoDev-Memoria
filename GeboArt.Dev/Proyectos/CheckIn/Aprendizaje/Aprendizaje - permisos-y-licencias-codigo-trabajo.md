---
tags: [CheckIn, aprendizaje, legal]
fecha: 2026-12-09
fuente: Cuaderno NotebookLM «Código de Trabajo» (Ley 16-92 y Reglamento 258-93), consultado por el orquestador el 2026-12-09
---
# Aprendizaje - Permisos y licencias según el Código de Trabajo RD

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Base legal de la feature #25c (Solicitudes de permiso).

> Esta es la respuesta del cuaderno con IA, que cita artículos. Antes de aprobar una regla hay que confirmar el texto del artículo, y el abogado colegiado debe validarla.

## 1. Licencias con salario obligatorias
| Supuesto | Duración | Base legal |
|---|---|---|
| Matrimonio del trabajador | 5 días | Art. 54 CT |
| Fallecimiento de abuelos, padres, hijos o compañera | 3 días | Art. 54 CT (no cubre hermanos, tíos ni suegros) |
| Alumbramiento de la esposa o de la compañera registrada en la empresa | 2 días | Art. 54 CT |
| Maternidad | 6 semanas antes y 6 después del parto, mínimo 12 en total; el prenatal no usado se acumula | Arts. 236-237 CT; vacaciones a continuación según el Art. 238 |
| Lactancia | 3 descansos de 20 min o más al día, hasta 12 meses | Art. 240 CT; Art. 51 Regl. 258-93 |
| Atención pediátrica | Medio día al mes durante el primer año del hijo | Art. 243 CT |
| Licencia durante el preaviso | 2 medias jornadas por semana | Art. 78 CT; aviso antes de terminar la jornada del día anterior (Art. 11 Regl.) |
| Doméstico y menores | Escuela, médico y programas escolares | Arts. 254 y 264 CT |

## 2. Anticipación
- **La ley no fija un plazo general de anticipación** para pedir permisos. Ese plazo lo puede fijar el Reglamento Interior de Trabajo (Arts. 129-131 CT).
- Plazos particulares:
  - Preaviso: aviso antes de terminar la jornada del día anterior (Art. 11 Regl.).
  - Alumbramiento: la compañera debe estar registrada antes en la empresa (Art. 54).
  - Embarazo: notificación fehaciente con la fecha probable del parto (Art. 232).

## 3. Emergencias e imprevistos
- **El trabajador debe avisar dentro de las 24 horas** siguientes al hecho que le impide asistir (Art. 58 CT).
- **Fuerza mayor comprobada:** no comete falta si no avisa en esas 24 h (Art. 8 Regl. 258-93).
- **Salir durante la jornada:** debe haber manifestado antes una causa justificada (Art. 88, ordinal 13).
- **La ley no fija un plazo para entregar el justificante.** Los hechos se pueden probar por cualquier medio (Art. 541).

## 4. Límites del Reglamento Interior
- Puede fijar plazos de anticipación y requisitos de justificación.
- No puede contradecir la ley ni reducir derechos (Art. 130; Principio V; Art. 38). **No puede anular el aviso de 24 h del Art. 58 ni la fuerza mayor.**
- Sanciones: solo amonestación y anotación en el registro (Arts. 42 y 132), además del despido del Art. 88.
- Para tener efecto debe estar escrito, fijado en lugar visible y depositado en Trabajo (Art. 133). Se puede impugnar (Art. 134).

## 5. Permisos sin salario
- No existe un derecho general a pedirlos: son una suspensión por mutuo acuerdo (Arts. 50 y 51.1).
- Hay licencias sin salario obligatorias por maternidad (Arts. 235 y 241-242).

## 6. Faltar sin permiso
- **Falta aislada:** amonestación o anotación (Art. 42).
- **Despido justificado (Art. 88):**
  - Ordinal 11: 2 días seguidos o 2 en el mismo mes sin permiso ni aviso.
  - Ordinal 12: 1 día, si el puesto es crítico.
  - Ordinal 13: abandono durante la jornada.
- **Días no trabajados:** no se pagan (Arts. 185 y 192).
- **Multas y descuentos punitivos:** prohibidos (Arts. 42, 132 y 201).

## Implicaciones para CheckIn
- **La anticipación es configurable por empresa.** El valor por defecto es «sin plazo legal», con una referencia al Reglamento Interior. La empresa debe poder adjuntar o referenciar ese reglamento.
- **Permiso de emergencia:** el sistema lo acepta siempre, sin importar la anticipación configurada. Su ventana es de 24 h desde el hecho (Art. 58), y se admite registrarlo tarde por fuerza mayor (Art. 8 Regl.). Nunca se rechaza solo por llegar tarde.
- **Catálogo de licencias legales** con su duración y si son con o sin salario (Art. 54, maternidad, lactancia, pediatría y preaviso). El sistema no puede negar una licencia legal por falta de anticipación.
- **El justificante no tiene plazo legal.** Si la empresa fija uno, se trata como requisito interno.
- **Política de no penalización:** el sistema nunca descuenta ni sanciona por su cuenta. Las ausencias sin permiso solo se informan a Gestión Humana.

## Segunda consulta (2026-12-09): cómputo de los días del Art. 54
- **Texto literal del Art. 54:** «El empleador está obligado a conceder al trabajador cinco días de licencia con disfrute de salario, con motivo de la celebración del matrimonio de éste; tres días, en los casos de fallecimiento de cualquiera de sus abuelos, padres e hijos, o de su compañera, y dos días para el caso de alumbramiento de la esposa o de la compañera debidamente registrada en la empresa.»
- **La ley no define si los días son laborables o calendario.** No hay regla de cómputo aplicable a las licencias. El Art. 177 (vacaciones) sí dice «días laborables», y el Art. 495 trata los plazos procesales, no las licencias.
- **Principio VIII:** ante una duda, se aplica lo más favorable al trabajador, que son los **días laborables**.
- **Inicio:** el Art. 55 dice «desde el día en que ha ocurrido el hecho». Si el hecho cae en un día no laborable o después de la jornada, la licencia empieza el primer día laborable siguiente (Principio VIII).
- **Texto literal del Art. 58:** «Es obligación del trabajador dar aviso al empleador de la causa que le impida asistir a su trabajo dentro de las veinticuatro horas de ocurrir el hecho que justifique la suspensión de los efectos del contrato.»
- **Texto literal del Art. 8 del Reglamento 258-93:** «No incurre en falta el trabajador que por causa de fuerza mayor, debidamente comprobada, no avise al empleador dentro de las veinticuatro horas siguientes la causa que le impide asistir a su trabajo.»

## Tercera consulta (2026-12-09): dudas legales del ADR 039
1. **Hecho durante la jornada (Q-1).**
   - La ley no lo regula. Se aplica el Art. 55 junto con el Principio VIII.
   - La licencia del Art. 54 **empieza el día laborable siguiente**.
   - El día del hecho se paga completo: el tiempo trabajado (Art. 192) y el resto de la jornada sin descuento.
   - Confirma la recomendación Q-1 del arquitecto.
2. **Permiso sin salario (Q-2).**
   - Requiere **mutuo consentimiento** (Art. 51.1, texto literal: «El mutuo consentimiento de las partes»).
   - El empleador **no puede** convertir en no remunerada una licencia legal (Principio V; Art. 38).
   - Imponer una suspensión sin causa legal es suspensión ilegal y da causa de dimisión justificada (Art. 97.3).
   - La ley no exige forma escrita (salvo el Art. 20, si el contrato es escrito). Aun así conviene registrarlo para la prueba (Art. 541).
   - Confirma Q-2: la aceptación del colaborador queda registrada en el sistema.
3. **Conservación (Q-10).**
   - Plazos que sí fija la ley:
     - Libro de Visitas: 5 años como mínimo (Art. 89 del Reglamento).
     - Comprobantes de propina: 12 meses (Art. 47 del Reglamento).
   - La ley no fija plazo para los registros de asistencia (Art. 161), la nómina ni los justificantes.
   - Prescripción de acciones:
     - 1 mes para horas extra (Art. 701);
     - 2 meses para despido, dimisión, desahucio y cesantía (Art. 702);
     - 3 meses para las demás acciones (Art. 703);
     - el plazo empieza a correr al día siguiente de terminado el contrato, con un límite de 1 año hacia atrás (Art. 704).
   - Criterio prudencial de las fuentes del cuaderno: **5 años desde la terminación** del contrato, para cubrir también las fiscalizaciones de la TSS y la DGII.
4. **Certificado médico.**
   - **La ley no obliga a presentarlo en una ausencia común por enfermedad** (Art. 51.6). Solo exige el aviso de 24 h (Art. 58), y la prueba es libre (Art. 541).
   - Hay certificado obligatorio solo en casos concretos:
     - embarazo o parto fuera del descanso (Art. 241);
     - trabajo perjudicial durante el embarazo (Art. 235);
     - menores de edad (Art. 248).
   - El Reglamento Interior puede exigir justificantes, siempre que no limite derechos (Art. 38).
   - Implicación: **el justificante no debe ser obligatorio por defecto**; cada empresa lo configura en su Reglamento Interior.
5. **Emergencia avisada después de 24 h sin fuerza mayor.**
   - Sí cuenta como inasistencia sin notificación para el Art. 88, ordinal 11.
   - 1 día de ausencia permite una amonestación o anotación (Art. 42) y no pagar el día (Art. 192).
   - 2 días seguidos, o 2 en el mismo mes, son justa causa de despido (Art. 88.11 y 89), con caducidad de 15 días (Art. 90) y aviso en 48 h (Art. 91).
   - **En CheckIn esto solo se informa a Gestión Humana.** Ninguna decisión es automática (ADR 020).
