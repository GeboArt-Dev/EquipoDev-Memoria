---
tipo: spec
proyecto: CheckIn
estado: pendiente-de-aprobacion
fecha: 2026-11-12
autor: product-owner
tags: [checkin, spec]
---

# Spec - Plantillas de documentos legales: Contrato individual por tiempo indefinido y Consentimiento Ley 172-13

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn (índice)]] · Plantillas de origen: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Ruta y Uso de Documentos|Ruta y uso de documentos]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Contrato Individual de Trabajo por tiempo Indefinido|Contrato individual por tiempo indefinido]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos/Formulario Consentimiento de datos personales y sensibles|Formulario de consentimiento de datos personales y sensibles]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales|Spec Etapa 3]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - auto-onboarding-biometria-kiosco-colaboradores|Spec Auto-onboarding y biometría]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - inventario-datos-novedades-para-abogado|Ficha legal]] · [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - validacion-abogado-anexo-a|Validación del anexo A]] · [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]]

> Esta Spec define el qué y el porqué. No elige tecnología, formato interno, motor de plantillas ni modelo de datos: eso lo decide el ADR del architect.
> Requerimiento del dueño (2026-11-12): "Hay unas plantillas de documentos que forman parte de los anexos. Revisa el contenido de GeboArt.Dev/Proyectos/CheckIn/Legal/Plantilla Documentos. Debemos implementarlas."

---

## 0. Diagnóstico y contexto verificado

- `[Seguro]` La carpeta `Legal/Plantilla Documentos/` contiene **tres** archivos: la guía `Ruta y Uso de Documentos` (tabla de cuándo, ante quién y dónde se deposita cada documento), la plantilla del **Contrato individual por tiempo indefinido** (variables `{{...}}` y un "resumen de variables que alimentará el software") y la plantilla del **Formulario de consentimiento Ley 172-13** (campos `[...]`).
- `[Seguro]` La guía describe **tres** documentos: Adenda al Contrato de Trabajo, Reglamento Interior de Trabajo y Formulario de Consentimiento. **Las plantillas de la Adenda y del Reglamento Interior no existen**; solo aparecen en la guía. El contrato individual, en cambio, tiene plantilla pero **no aparece en la guía**.
- `[Seguro]` Las tres plantillas traen **marcas de cita sueltas** (`[1]`, `[1][3]`, `[12][18]`, `[23]`, etc.), **textos de ejemplo** dentro de la cláusula (`*(ej. Lunes a Viernes / Lunes a Sábado a mediodía)*`, `*(quincenal los días 15 y 30 / mensual ...)*`), **acentos graves de código** alrededor de variables y un paréntesis sin cerrar en el subtítulo del formulario ("(Conforme a la Ley No. 172-13 y el Código de Trabajo de la República Dominicana"). Nada de eso puede salir en el documento final.
- `[Seguro]` Origen de las plantillas y de los dictámenes de apoyo: asistente jurídico (NotebookLM), **sin firma ni colegiatura** (Pendientes §3.2). No sustituyen la revisión de un abogado colegiado.
- `[Seguro]` Lo que ya existe en el modelo (lectura de `prisma/schema.prisma` en el working tree de `development`, modificado y sin commit): `Company` (name, rnc opcional, address opcional, email, phone, payFrequency, biometricConsentText, contractMode), `Branch` (name, latitud y longitud; **sin dirección postal**), `Employee` (firstName, lastName, cedula, birthDate opcional, sex M/F opcional, jobTitle opcional, hireDate, salaryType MONTHLY/BIWEEKLY/WEEKLY/DAILY/HOURLY, salaryAmount, dailyNormalHours, weeklyOrdinaryCap, biometricConsentAt, biometricConsentVersion, biometricConsentRevokedAt), `EmploymentContract` (modalidad INDEFINITE/FIXED_TERM/WORK_OR_SERVICE, inicio, fin), `ServicePeriod` y `BaseScheduleSegment` (copia del horario: startTime, endTime, breakMin, weekdays). Roles: SUPER_ADMIN, ADMIN, HR, SUPERVISOR, EMPLOYEE; concesión HR auditada al ADMIN (ADR 020 §5.14).
- `[Seguro]` Ya existe un consentimiento biométrico con texto por empresa y versión fechada (diálogo en `/marcar`). No existe ninguna carga de soportes médicos en la plataforma: la etapa de licencias con adjuntos está en el backlog con los requisitos R-172-1 a R-172-4 (Pendientes §3.1, requisito legal (d) futuro).
- `[Seguro]` Decisiones vinculantes que esta Spec respeta: invariantes de no penalización I-NP-1 a I-NP-8 (ADR 020 §2.5); ius variandi (c): el uso general de la plataforma **no** se condiciona a documentos firmados; datos de salud solo para Gestión Humana (HR o ADMIN con concesión HR, P-ADR-12); la baja solo por Novedad.
- `[Seguro]` No fue posible extraer el texto del PDF del Código de Trabajo en esta sesión (falta la herramienta de lectura de PDF). Las citas de artículos de esta Spec que no vienen de notas ya validadas están marcadas `[Probable]` y deben contrastarse con el PDF local antes del ADR (ver P-12).

---

## 1. Objetivo

Hoy RRHH redacta a mano el contrato y el consentimiento de datos, con riesgo de omitir los datos obligatorios del Art. 24, perder el plazo de depósito del Art. 22 y enrolar biometría sin un consentimiento versionado que cubra todos los fines. Esta feature genera, desde plantillas versionadas por empresa, el contrato por tiempo indefinido y el consentimiento Ley 172-13 con los datos ya registrados, valida lo que falta, controla su ciclo hasta el depósito y usa el consentimiento como **puerta previa** de la biometría y de los futuros soportes de salud. Beneficiarios: RRHH y ADMIN de cada empresa, y el colaborador como titular de sus datos.

---

## 2. Mapa de variables de las plantillas

Leyenda de origen: **E** = dato existente · **F** = falta capturar · **C** = calculado · **R** = lo completa RRHH al emitir · **K** = constante del sistema.

### 2.1 Contrato individual por tiempo indefinido

| Variable | Origen | Fuente o regla | Observación |
|---|---|---|---|
| `RAZON_SOCIAL_EMPRESA` | E / F | `Company.name` | `[Probable]` `name` es el nombre comercial, no siempre la razón social. Falta un dato "razón social" (P-4). |
| `RNC_EMPRESA` | E | `Company.rnc` | Hoy es opcional; pasa a obligatorio para emitir. |
| `DOMICILIO_LEGAL_EMPRESA` | E / F | `Company.address` | Opcional hoy; puede no ser el domicilio social. Obligatorio para emitir. |
| `NOMBRE_REPRESENTANTE`, `CEDULA_REPRESENTANTE`, `CARGO_REPRESENTANTE` | F | Representante legal de la empresa | No existe. La plantilla fija "dominicano(a), mayor de edad": falla si el representante es extranjero (P-5). |
| `DIRECCION_CENTRO_DE_TRABAJO` | F | Dirección postal de la sucursal del colaborador | `Branch` solo tiene coordenadas. |
| `NOMBRE_SOFTWARE_CONTROL` | K | "CheckIn" | No figura en el resumen de variables de la plantilla; se agrega aquí. |
| `NOMBRE_APELLIDOS_TRABAJADOR` | E | `firstName` + `lastName` | |
| `NACIONALIDAD` | F | Dato nuevo del colaborador | |
| `EDAD` | C | Años cumplidos a la **fecha de firma** desde `birthDate` | `birthDate` es opcional hoy: obligatorio para emitir. Si el resultado es menor de 18, ver R-7. |
| `SEXO` | E | `Employee.sex` (M/F → "masculino"/"femenino") | Opcional hoy. Ver minimización (R-4). |
| `ESTADO_CIVIL` | F | Dato nuevo del colaborador | Ver minimización (R-4). |
| `CEDULA_TRABAJADOR` | E | `Employee.cedula` | Extranjero sin cédula: P-6. |
| `DIRECCION_RESIDENCIA_TRABAJADOR` | F | Dato nuevo del colaborador | Dato personal; acceso restringido (HU-9). |
| `TITULO_DEL_PUESTO` | E | `Employee.jobTitle` | Opcional hoy: obligatorio para emitir. |
| `DESCRIPCION_FUNCIONES_PUESTO` | F / R | Funciones del puesto | No existe; P-7 decide si vive en un catálogo de puestos o se escribe por contrato. |
| `MONTO_SALARIO_NUMEROS` | E | `Employee.salaryAmount`, formato RD$ con separador de miles y 2 decimales | |
| `MONTO_SALARIO_LETRAS` | C | Monto en letras en español, con centavos ("con 50/100") | Debe coincidir exactamente con el monto en números (HU-2). |
| `TIPO_SALARIO` | C | `salaryType` → "mensual", "quincenal", "semanal" | DAILY y HOURLY no encajan en "salario ordinario fijo" (P-8). |
| `FRECUENCIA_PAGO` | E / C | `Company.payFrequency` | `[Probable]` Puede diferir del tipo de salario (mensual pagado por quincenas). Las fechas de corte ("15 y 30") no existen como dato: R. |
| `FECHA_INICIO_LABORES` | E | Inicio del `EmploymentContract` vinculado; si no hay, `ServicePeriod.startDate` | |
| `HORAS_DIARIAS_ORDINARIAS` | E | `Employee.dailyNormalHours` (ADR 020: migra al contrato) | |
| `HORAS_SEMANALES_ORDINARIAS` | C / E | Suma semanal del tramo de horario base vigente | `weeklyOrdinaryCap` es un **tope** (44), no la jornada pactada. Si la suma supera 44, se bloquea la emisión (HU-2). |
| `DIAS_LABORABLES_SEMANA` | C | `BaseScheduleSegment.weekdays` vigente → "lunes a viernes", "lunes, miércoles y viernes", etc. | Sin horario base fijo (rotativo o sin tramo): R. |
| `HORA_ENTRADA`, `HORA_SALIDA` | C | `startTime`, `endTime` del tramo vigente, en formato 12 h con a. m./p. m. | Turno que cruza medianoche: se indica "del día siguiente". Horario distinto por día: P-9. |
| `DURACION_DESCANSO_ALMUERZO` | C | `breakMin` del tramo vigente | |
| `DIA_DESCANSO_SEMANAL` | C / R | Días de la semana no incluidos en `weekdays` | Si hay más de un día libre, RRHH elige cuál es el descanso semanal; si no hay ninguno, se bloquea la emisión. |
| `CIUDAD_FIRMA` | R | Se propone la ciudad del domicilio de la empresa; RRHH puede cambiarla | |
| `DIA_FIRMA`, `MES_FIRMA`, `ANO_FIRMA` | R / C | Fecha de firma que RRHH confirma al emitir; día en número, mes en letras | |

### 2.2 Formulario de consentimiento Ley 172-13

| Campo | Origen | Fuente o regla |
|---|---|---|
| Razón social, RNC, domicilio social | E / F | Igual que en el contrato |
| Nombre, cédula, cargo del colaborador | E | `firstName` + `lastName`, `cedula`, `jobTitle` |
| Departamento o área | F | No existe; P-10 |
| Correo de contacto de RRHH para derechos ARCO | F | No existe (`Company.email` es general) |
| Ciudad, día, mes y año | R / C | Fecha y ciudad de aceptación |
| Nombre y cargo del firmante de Gestión Humana | F / R | Usuario HR que emite o representante designado. La etiqueta "RNC / Cargo" de la plantilla es un error: se corrige a "Cargo" |

---

## 3. Historias de usuario y criterios de aceptación

Roles: **ADMIN**, **HR** (Gestión Humana), **SUPERVISOR**, **Colaborador**. "Documento" = contrato o consentimiento.

### HU-1 Capturar los datos que faltan para los documentos · **Must** · Fase 1
Como HR, quiero registrar en la ficha de la empresa, la sucursal y el colaborador los datos que exigen las plantillas, para no escribirlos a mano en cada documento.

- **CA-1.1** Dado un ADMIN en la configuración de la empresa, cuando guarda razón social, RNC, domicilio social, correo de contacto de RRHH y representante legal (nombre, cédula, nacionalidad y cargo), entonces los datos quedan guardados y auditados con valor anterior y nuevo.
- **CA-1.2** Dada una cédula de representante o un RNC con formato inválido, cuando se guarda, entonces se rechaza con el campo marcado. La cédula usa la misma validación que la del colaborador; el RNC, la regla de formato que fije el ADR.
- **CA-1.3** Dado un ADMIN en una sucursal, cuando guarda la dirección postal (1 a 250 caracteres), entonces queda disponible como `DIRECCION_CENTRO_DE_TRABAJO`.
- **CA-1.4** Dado un HR o ADMIN en la ficha del colaborador, cuando guarda nacionalidad, estado civil, dirección de residencia y funciones del puesto, entonces quedan guardados y auditados. El estado civil se elige de una lista cerrada (P-11); la nacionalidad, de una lista de países.
- **CA-1.5** Dado un SUPERVISOR, cuando abre la ficha de un colaborador, entonces **no** ve nacionalidad, estado civil, dirección de residencia ni salario, y el servidor no los devuelve.
- **CA-1.6** Dado un colaborador existente sin estos datos, cuando no se completan, entonces el resto de la plataforma (marcaje, turnos, nómina, portal) funciona igual que hoy (ius variandi, decisión (c)).

### HU-2 Generar el contrato desde la plantilla con variables validadas · **Must** · Fase 1
Como HR, quiero generar el contrato de un colaborador con sus datos ya cargados, para emitirlo sin errores ni omisiones del Art. 24.

- **CA-2.1** Dado un colaborador con contrato de modalidad **tiempo indefinido** (o sin contrato registrado, en modo "Opcional"), cuando HR pulsa "Generar contrato", entonces se crea un **borrador** con la versión vigente de la plantilla de la empresa y las variables resueltas según la sección 2.1. Para modalidad tiempo determinado u obra, la acción no aparece y el servidor responde "No hay plantilla para esta modalidad".
- **CA-2.2** Dado un borrador con N ≥ 1 variables obligatorias sin valor, cuando se abre, entonces se listan las N variables con el dato de origen y un enlace al lugar donde se completa. "Emitir" queda deshabilitado y el servidor lo rechaza con "Faltan datos obligatorios: <lista>".
- **CA-2.3** Dada la emisión, cuando el documento final se compone, entonces contiene **0** variables sin resolver (`{{`, `}}`, `[`…`]` de campo), **0** marcas de cita (patrón `[n]` con n numérico) y **0** textos de ejemplo de la plantilla. Un test automático lo verifica sobre las dos plantillas base.
- **CA-2.4** Dado un monto de salario, cuando se compone, entonces el monto en letras y el monto en números representan el mismo valor en el 100 % de una batería de al menos 30 montos de prueba (incluidos 0.01, 1 000 000.00, montos con centavos y miles exactos).
- **CA-2.5** Dado un horario base cuya jornada semanal supera 44 h o cuya jornada diaria supera la jornada normal del colaborador, cuando se intenta emitir, entonces se bloquea con "La jornada del horario base (X h) supera la jornada pactada o el máximo legal" `[Probable: Arts. 147 y 152, verificar en el PDF]`.
- **CA-2.6** Dado un horario base sin ningún día libre en la semana, cuando se intenta emitir, entonces se bloquea con "El horario no deja día de descanso semanal". Si deja más de un día libre, RRHH elige el día de descanso antes de emitir.
- **CA-2.7** Dado un colaborador sin horario base fijo (sin tramo vigente o rotativo), cuando se genera, entonces días laborables, horas de entrada y salida, descanso y día de descanso quedan como campos que RRHH completa en el borrador, con las mismas validaciones de CA-2.5 y CA-2.6.
- **CA-2.8** Dada una variable calculada, cuando HR intenta sobrescribirla en el borrador, entonces solo puede hacerlo en las marcadas como R en la sección 2.1. Las E y C se corrigen en su ficha de origen, para que el documento y el sistema no se contradigan.
- **CA-2.9** Dado un SUPERVISOR o un colaborador, cuando intenta generar un contrato, entonces no ve la acción y el servidor responde "Sin permiso".

### HU-3 Vista previa y PDF descargable para imprimir · **Must** · Fase 1
Como HR, quiero ver el documento tal como se imprimirá y descargarlo en PDF, para imprimir los originales que exige la ley.

- **CA-3.1** Dado un borrador o un documento emitido, cuando HR abre la vista previa, entonces ve el mismo contenido y paginación que el PDF. Las variables sin valor del borrador se resaltan con su nombre legible ("Falta: Estado civil").
- **CA-3.2** Dado un contrato emitido, cuando se descarga el PDF, entonces trae tamaño carta, numeración "Página X de Y" en cada hoja, el número de documento y la versión de la plantilla en el pie, y los bloques de firma del empleador y del trabajador.
- **CA-3.3** Dado un contrato emitido, cuando se descarga el PDF para impresión, entonces trae **4 ejemplares** idénticos con la leyenda de destino (P-2): Empleador, Trabajador, Ministerio de Trabajo (1) y Ministerio de Trabajo (2).
- **CA-3.4** Dado un colaborador que no sabe o no puede firmar, cuando HR marca esa opción al emitir, entonces el bloque de firma del trabajador incluye el espacio para la huella digital y dos bloques de testigo (nombre y cédula) `[Probable: Art. 21, verificar en el PDF]`.
- **CA-3.5** Dado un borrador, cuando se descarga, entonces cada página lleva la marca "BORRADOR: sin validez".
- **CA-3.6** Dada cualquier descarga de un documento emitido, cuando ocurre, entonces queda auditada (usuario, fecha y hora, documento), porque contiene datos personales.

### HU-4 Ciclo de estados del contrato y aviso del plazo de depósito · **Must** · Fase 1
Como HR, quiero registrar cuándo se firmó y cuándo se depositó cada contrato, para no incumplir el plazo del Art. 22.

- **CA-4.1** Dado un contrato, cuando avanza, entonces solo sigue esta secuencia: **Borrador → Emitido → Firmado → Depositado**. Además, un Emitido o Firmado puede pasar a **Anulado** con nota de 5 a 500 caracteres; un Depositado no se anula. Nunca se borra un documento emitido.
- **CA-4.2** Dada la emisión, cuando se confirma, entonces el documento guarda una **copia inmutable** del texto compuesto y de los valores de las variables. Cambiar después la ficha del colaborador, la empresa o la plantilla no altera ese documento (0 diferencias al volver a descargarlo).
- **CA-4.3** Dado un contrato emitido, cuando HR registra "Firmado" con la fecha de firma (no futura, no anterior a la fecha de emisión menos 30 días), entonces el sistema calcula la **fecha límite de depósito**: 3 días a partir de la firma según la regla que fije P-1, excluyendo los feriados de la tabla de feriados de la empresa si P-1 resuelve "hábiles".
- **CA-4.4** Dado un contrato Firmado, cuando HR registra "Depositado" con la fecha de depósito y una referencia de sello o recepción (1 a 120 caracteres), entonces pasa a Depositado. Si la fecha de depósito supera la fecha límite, queda marcado "Depositado fuera de plazo" sin bloquear.
- **CA-4.5** Dado un contrato Firmado sin depósito, cuando falta 1 día o menos para la fecha límite, entonces aparece "Depósito por vencer: dd/mm/aaaa" en el listado de documentos y en la ficha del colaborador. Vencida la fecha, aparece "Depósito vencido".
- **CA-4.6** Dado el listado de documentos de la empresa, cuando HR filtra por estado, tipo, sucursal o plazo (por vencer, vencido), entonces ve las coincidencias con colaborador, tipo, número, versión de plantilla, estado, fecha de firma, fecha límite y fecha de depósito.
- **CA-4.7** Dado un colaborador con un contrato Firmado o Depositado cuyo salario, puesto, jornada u horario base cambia después, cuando se abre su ficha, entonces aparece "Las condiciones actuales difieren del contrato firmado: puede requerir una adenda" (la adenda queda fuera de alcance; HU-11).
- **CA-4.8** Dado cualquier cambio de estado, cuando se confirma, entonces queda auditado con usuario, fecha y hora, estado anterior y nuevo y nota cuando aplique.

### HU-5 Consentimiento Ley 172-13 como puerta previa de la biometría · **Must** · Fase 1
Como Colaborador, quiero leer y aceptar de forma expresa el tratamiento de mis datos antes de que se capte mi biometría, para ejercer un consentimiento libre e informado.

- **CA-5.1** Dado un colaborador sin consentimiento vigente de la versión actual, cuando inicia el enrolamiento biométrico por **cualquier** vía (auto-onboarding por invitación, `/marcar` o re-enrolamiento en quiosco), entonces se le muestra el formulario completo con sus datos resueltos y no se capta ninguna imagen ni plantilla facial hasta que acepte.
- **CA-5.2** Dado el formulario, cuando el colaborador acepta, entonces lo hace con casillas **separadas por finalidad** (P-3): (a) datos de identificación y asistencia, (b) biometría facial, (c) datos de salud. La casilla (b) habilita el enrolamiento; la (c) habilita la futura carga de soportes de salud. Ninguna viene marcada por defecto.
- **CA-5.3** Dada una aceptación, cuando se registra, entonces se guarda como evidencia: colaborador, versión del texto, identificador del contenido exacto mostrado, finalidades aceptadas, fecha y hora, canal (BYOD, quiosco o firma física registrada por HR) y dispositivo. No se guarda la geolocalización ni ningún dato adicional.
- **CA-5.4** Dado un colaborador que **no** acepta la casilla (b), cuando intenta marcar, entonces puede marcar sin biometría por la vía alternativa que fije P-13, y el sistema **no** lo bloquea ni lo trata como falta. Rechazar la biometría no tiene ningún efecto sobre el salario, el estado laboral ni las Novedades (I-NP-4).
- **CA-5.5** Dada una nueva versión del texto del consentimiento, cuando se publica, entonces los colaboradores con una versión anterior conservan su biometría y se les pide la nueva versión en su siguiente marcaje biométrico, según P-14.
- **CA-5.6** Dado un colaborador que revoca el consentimiento (b), cuando HR registra la revocación o el colaborador la solicita, entonces su plantilla biométrica se inhabilita en el mismo acto, se registra la fecha de revocación y pasa a la vía alternativa de CA-5.4.
- **CA-5.7** Dado un colaborador que firma el formulario en papel, cuando HR registra la firma física con fecha y finalidades, entonces cuenta como aceptación con canal "firma física" y el PDF del formulario queda disponible para imprimir (2 ejemplares: expediente y colaborador).
- **CA-5.8** Dado el consentimiento, cuando se consulta su estado, entonces HR y ADMIN ven las finalidades aceptadas y las fechas; el SUPERVISOR solo ve "Biometría habilitada: sí/no".
- **CA-5.9** Dado el formulario, cuando el colaborador lo ve, entonces el texto no afirma ninguna medida de seguridad, plazo o rol que el sistema no cumpla en ese momento (R-6). El product-owner y el code-reviewer lo verifican contra el ADR antes de publicar cada versión.

### HU-6 Consentimiento de salud como puerta previa de los soportes médicos · **Must** · Fase 2 (con la etapa de licencias)
Como Colaborador, quiero que se me pida consentimiento expreso para datos de salud la primera vez que subo un soporte médico, para que mis datos sensibles solo se traten con mi autorización.

- **CA-6.1** Dado un colaborador sin la casilla (c) aceptada en la versión vigente, cuando intenta subir por primera vez una licencia o incapacidad, entonces se le muestra el consentimiento y el soporte no se recibe hasta que acepte (R-172 de Pendientes §3.1).
- **CA-6.2** Dado un colaborador que no acepta la casilla (c), cuando no sube el soporte, entonces puede entregarlo a Gestión Humana por fuera del sistema; el sistema no lo bloquea ni lo penaliza.
- **CA-6.3** Dados los soportes y el estado de la casilla (c), cuando se consultan, entonces solo los ven HR y el ADMIN con concesión HR; ADMIN sin concesión y SUPERVISOR reciben "Datos reservados a Gestión Humana".

### HU-7 Plantillas versionadas y personalizables por empresa · **Should** · Fase 2
Como ADMIN, quiero adaptar el texto de las plantillas a mi empresa con historial de versiones, para cumplir mis políticas sin perder trazabilidad.

- **CA-7.1** Dada una empresa nueva, cuando se crea, entonces recibe las **plantillas base** del sistema (contrato indefinido y consentimiento) ya limpias de citas y textos de ejemplo, en su versión vigente.
- **CA-7.2** Dado un ADMIN que edita una plantilla, cuando guarda, entonces se crea una **versión nueva** (número, autor, fecha, nota de 5 a 500 caracteres) y la anterior queda intacta. Los documentos ya emitidos siguen ligados a la versión con que se emitieron.
- **CA-7.3** Dada una versión editada a la que le falta alguna variable obligatoria del Art. 24 (sección 2.1, filas de partes, servicio, lugar, jornada, salario, duración y fecha y lugar de celebración), cuando se intenta publicar, entonces se rechaza con "Falta la variable obligatoria: <nombre>".
- **CA-7.4** Dada una versión editada que usa una variable que no existe en el catálogo, cuando se intenta publicar, entonces se rechaza con "Variable desconocida: <nombre>".
- **CA-7.5** Dada una versión editada, cuando se publica, entonces se muestra la diferencia con la versión anterior y el aviso "Las modificaciones del texto son responsabilidad de la empresa; deben revisarse con un abogado". Queda auditada.
- **CA-7.6** Dada la plantilla base del sistema, cuando GeboArt publica una versión nueva, entonces las empresas con texto propio no se modifican y reciben el aviso "Hay una nueva versión base disponible".
- **CA-7.7** Dado un HR o SUPERVISOR, cuando intenta editar o publicar una plantilla, entonces no ve la acción y el servidor responde "Sin permiso".

### HU-8 Auditoría de documentos · **Must** · Fase 1
Como dueño, quiero que cada acción sobre un documento quede registrada, para responder ante una inspección o un litigio.

- **CA-8.1** Dada cualquiera de estas acciones: generar borrador, emitir, descargar emitido, cambiar estado, anular, aceptar o revocar consentimiento, publicar versión de plantilla, entonces queda **una** entrada de auditoría con actor, empresa, documento, acción, fecha y hora y, si aplica, nota y estado anterior y nuevo.
- **CA-8.2** Dada una entrada de auditoría de un documento, cuando se consulta, entonces **no** contiene el texto del documento ni los valores de nacionalidad, estado civil, dirección o salario, solo su referencia.
- **CA-8.3** Dado el historial de un colaborador, cuando HR lo abre, entonces ve la línea de tiempo de sus documentos (tipo, número, versión, estado y fechas).

### HU-9 Acceso por roles a los documentos · **Must** · Fase 1
Como dueño, quiero que solo las personas autorizadas vean los documentos, para cumplir la minimización de la Ley 172-13.

- **CA-9.1** Dado un contrato, cuando se consulta, entonces lo ven ADMIN y HR de la misma empresa; el SUPERVISOR y otras empresas reciben "Sin permiso" (verificado en el servidor en cada consulta, también en la descarga).
- **CA-9.2** Dado el consentimiento, cuando se consulta, entonces aplica CA-5.8; los soportes de salud, CA-6.3.
- **CA-9.3** Dado un colaborador, cuando consulta sus propios documentos, entonces aplica P-15 (fase 2).

### HU-10 Coherencia con "el sistema solo mide tiempo" · **Must** · Fase 1
Como dueño, quiero que los documentos no introduzcan deducciones ni sanciones automáticas, para no contradecir I-NP-1 a I-NP-8.

- **CA-10.1** Dado cualquier documento generado, cuando se emite, entonces **ninguna** variable ni cláusula se alimenta de datos de asistencia (tardanzas, faltas, marcajes) y la emisión no crea, propone ni prellena ajustes de nómina.
- **CA-10.2** Dada la cláusula de horas extraordinarias de la plantilla base ("requiriendo autorización previa de la administración"), cuando se publique la versión base, entonces su redacción no permite leer que la hora extra trabajada sin autorización deja de pagarse (primacía de la realidad, I-NP-8). La redacción final la fija el abogado colegiado (R-3).
- **CA-10.3** Dada la cláusula de política digital ("registrar sus marcas de manera puntual"), cuando se publique la versión base, entonces no establece ninguna consecuencia salarial por omisión o tardanza de marcaje.
- **CA-10.4** Dado el CR de la feature, cuando se audita, entonces verifica CA-10.1 a CA-10.3 dentro de la auditoría de no penalización.

### HU-11 Adenda y Reglamento Interior · **Won't (esta iteración)**
Como HR, quiero generar la Adenda al contrato y el Reglamento Interior de Trabajo, para cumplir la guía de ruta de documentos.

- **CA-11.1** Dada esta iteración, cuando HR busca la Adenda o el Reglamento Interior, entonces no existen como documento generable. Se implementan cuando el dueño entregue sus plantillas, con Spec propia.

---

## 4. Qué genera el sistema y qué completa RRHH

| Lo genera o calcula el sistema | Lo completa o confirma RRHH |
|---|---|
| Datos de la empresa, el representante y la sucursal ya registrados | Ciudad y fecha de firma |
| Datos del colaborador ya registrados (nombre, cédula, sexo, nacionalidad, estado civil, dirección, puesto) | Funciones del puesto, si no hay catálogo (P-7) |
| Edad a la fecha de firma | Día de descanso si hay más de un día libre |
| Monto en letras y en números, tipo de salario y frecuencia | Fechas de corte de pago |
| Jornada diaria y semanal, días laborables, horas de entrada y salida y descanso desde el horario base | Horario completo cuando no hay horario base fijo |
| Texto final limpio (sin citas ni ejemplos), paginación, ejemplares y bloques de firma | Opción "no sabe o no puede firmar" (testigos) |
| Fecha límite de depósito y avisos | Fecha de firma, fecha de depósito y referencia del sello |
| Evidencia de la aceptación digital del consentimiento | Registro de la firma física del consentimiento |

---

## 5. Fases

- **Fase 0 (compuerta, sin desarrollo de uso real):** revisión de las dos plantillas base por un **abogado colegiado** (R-1) y verificación en el PDF del Código de Trabajo de los Arts. 21, 22, 24, 147, 152 y 163 (P-12). Sin esta compuerta, la feature puede desarrollarse y probarse, pero no habilitarse para uso real en producción (mismo patrón que las compuertas del ADR 020).
- **Fase 1 (Must):** HU-1, HU-2, HU-3, HU-4, HU-5, HU-8, HU-9 y HU-10, con las plantillas base del sistema (sin edición por empresa).
- **Fase 2 (Should / Must diferido):** HU-7 (personalización por empresa) y HU-6 (consentimiento de salud, junto con la etapa de licencias con adjuntos); acceso del colaborador a sus documentos (P-15); carga del escaneo del original firmado (Could, P-16).
- **Fase 3 (Won't en esta iteración):** HU-11 y las plantillas de tiempo determinado y obra o servicio.

Multi-empresa: cada documento, plantilla y consentimiento pertenece a una sola empresa y no se ve desde otra. El cambio de empresa desde el ícono Store (3B) no requiere nada adicional de esta feature `[Probable]`.

---

## 6. Fuera de alcance

- Firma electrónica con validez legal (Ley 126-02) y cualquier firma manuscrita digitalizada sobre el PDF.
- Depósito electrónico o envío automático al Ministerio de Trabajo o al Departamento de Trabajo.
- Plantillas de Adenda y de Reglamento Interior de Trabajo hasta que existan (HU-11), y el depósito de 2 ejemplares del Reglamento (Art. 133 según la guía).
- Contratos por tiempo determinado y por obra o servicio (no hay plantilla).
- Cálculo de prestaciones, cartas de desahucio o despido y cualquier documento de terminación.
- Carga de soportes médicos (la habilita la etapa de licencias; aquí solo se define su puerta de consentimiento).
- Depuración automática por vencimiento del plazo de conservación (pendiente de que el abogado fije los plazos).
- Traducción de los documentos a otros idiomas.

---

## 7. Métricas de éxito

- **0** documentos emitidos con variables sin resolver, marcas de cita o textos de ejemplo (test automático sobre el 100 % de las plantillas publicadas y muestreo de 20 documentos en QA).
- **100 %** de los contratos emitidos con todas las variables obligatorias del Art. 24 con valor.
- **≥ 95 %** de los contratos firmados en los 60 días posteriores a la activación con estado Depositado dentro de la fecha límite.
- **100 %** de los enrolamientos biométricos nuevos posteriores a la activación con un consentimiento (b) vigente registrado antes de la primera captura; **0** capturas sin consentimiento (consulta de verificación en QA).
- **0** colaboradores bloqueados para marcar por no aceptar la biometría o no tener contrato firmado (ius variandi).
- Tiempo de generación de un contrato con la ficha completa, desde "Generar" hasta el PDF de 4 ejemplares: **≤ 5 min** de trabajo de RRHH en la prueba de usabilidad con 5 contratos.
- **0** hallazgos de deducción o sanción automática en la auditoría de no penalización de la feature.

---

## 8. Riesgos

| # | Riesgo | Certeza | Mitigación propuesta |
|---|---|---|---|
| R-1 | Las plantillas y los dictámenes provienen de un asistente jurídico, no de un abogado colegiado. Un contrato defectuoso emitido a escala multiplica la contingencia para cada empresa usuaria. | `[Seguro]` | Fase 0: revisión y aprobación escrita de un abogado colegiado antes del uso real; aviso en la emisión "Plantilla base revisada por: <nombre, fecha>". |
| R-2 | El plazo de depósito: la plantilla dice "tres (3) días **hábiles**"; el texto del Art. 22 puede decir solo "tres días". Calcular hábiles cuando la ley dice calendario hace que la empresa deposite tarde. | `[Probable]` | P-1; mientras no se verifique, avisar con el cómputo más estricto (días calendario). |
| R-3 | La cláusula de horas extra condicionada a "autorización previa" puede leerse como renuncia a cobrar la hora extra trabajada sin autorización (Art. 16, primacía de la realidad, I-NP-8). | `[Probable]` | CA-10.2 y revisión del abogado. |
| R-4 | Minimización (Ley 172-13): la plantilla pide sexo, estado civil, nacionalidad, edad y domicilio. `[Probable]` El Art. 24 ord. 1 los exige como datos de las partes, lo que da base legal al tratamiento, pero solo para el contrato. | `[Probable]` | Capturarlos solo para el contrato, acceso solo ADMIN/HR, nunca en reportes ni exportaciones generales, y verificar el Art. 24 en el PDF (P-12). Si el Art. 24 no los exige, se retiran. |
| R-5 | Consentimiento "libre" en una relación de subordinación: si negarse a la biometría impide marcar, el consentimiento no es libre. | `[Probable]` | CA-5.4 y P-13: vía alternativa sin biometría. |
| R-6 | El formulario afirma medidas que hoy no son ciertas o no son verificables: cifrado AES-256 de **todos** los datos personales en reposo (`[Probable]` hoy solo se cifran la plantilla facial y los detalles de salud de las Novedades; la BD es Postgres local, sin Supabase, P-ADR-15), un rol "Médico Laboral" que no existe y una conservación de 5 años de la biometría que contradice el borrado a los 12 meses tras la baja ya aprobado. Afirmar en un documento firmado una medida que no se cumple es un riesgo legal propio. | `[Seguro]` en el rol y la contradicción de plazos; `[Probable]` en el cifrado | CA-5.9: ajustar el texto a lo que el sistema hace (P-17). |
| R-7 | Menores de edad: la edad calculada puede ser menor de 18; el contrato de menores tiene reglas propias. | `[Especulando]` | Bloquear la emisión si la edad < 18 con "Requiere tratamiento especial de menores: consultar asesor legal" hasta que el dueño decida. |
| R-8 | La cláusula OCTAVA remite al "Reglamento Interior de Trabajo homologado de la empresa" y la SÉPTIMA al formulario "anexo a este instrumento". Si la empresa no tiene Reglamento o no se entrega el formulario junto al contrato, el contrato contiene una referencia falsa. | `[Seguro]` | P-18; entregar el consentimiento como anexo del mismo paquete de impresión. |
| R-9 | Personalización por empresa (HU-7): un ADMIN puede introducir cláusulas de multas o descuentos que el sistema no puede detectar de forma fiable. | `[Probable]` | Aviso de responsabilidad, diferencia visible, auditoría; P-19 decide si se limita la edición a cláusulas concretas. |
| R-10 | El nombre de la guía `Ruta y Uso de Documentos` contiene un punto; el grafo no indexa notas con punto en el nombre. | `[Seguro]` | Renombrarla (decisión del dueño, fuera de esta Spec). |

---

## 9. Preguntas abiertas para el dueño (con recomendación)

- **P-1 Plazo de depósito del Art. 22.** ¿Tres días hábiles o calendario? **Recomendación:** verificar el texto del Art. 22 en el PDF; hasta entonces, días calendario (lo más estricto para la empresa, sin riesgo de depositar tarde). 
- **P-2 Ejemplares del PDF.** ¿Un PDF con los 4 ejemplares rotulados (Empleador, Trabajador, Ministerio 1 y 2) o un solo original para imprimir 4 veces? **Recomendación:** un PDF con 4 ejemplares rotulados; evita imprimir de menos.
- **P-3 Consentimiento granular.** La plantilla trae un único consentimiento para identificación, biometría y salud. ¿Lo separamos en tres casillas? **Recomendación:** sí, tres casillas independientes en el mismo documento; la Ley 172-13 exige consentimiento específico por finalidad y permite negarse a la biometría sin negarse a lo demás.
- **P-4 Razón social.** ¿Agregamos "razón social" separada del nombre comercial? **Recomendación:** sí, obligatoria para emitir; el nombre comercial sigue en la interfaz.
- **P-5 Representante legal.** ¿Uno por empresa o varios (con vigencia)? ¿Nacionalidad variable? **Recomendación:** uno vigente por empresa con historial y nacionalidad como dato; se quita el "dominicano(a)" fijo de la plantilla.
- **P-6 Colaborador extranjero sin cédula.** ¿Pasaporte u otro documento? **Recomendación:** fuera de la fase 1 (la cédula es obligatoria hoy en el alta); registrar como pendiente.
- **P-7 Funciones del puesto.** ¿Catálogo de puestos por empresa o texto libre por contrato? **Recomendación:** texto libre en la ficha del colaborador en la fase 1 (1 a 2 000 caracteres); catálogo de puestos en el backlog.
- **P-8 Salario diario y por hora.** La plantilla habla de "salario ordinario fijo" mensual o quincenal. ¿Se genera contrato para DAILY y HOURLY? **Recomendación:** fase 1 solo MONTHLY, BIWEEKLY y WEEKLY; DAILY y HOURLY requieren una variante de cláusula que redacte el abogado.
- **P-9 Horario distinto por día** (por ejemplo, sábado medio día). El horario base tiene una sola hora de entrada y salida. **Recomendación:** si el colaborador tiene excepciones recurrentes, RRHH completa el horario a mano en el borrador (CA-2.7).
- **P-10 Departamento o área.** No existe. ¿Lo agregamos o usamos la sucursal? **Recomendación:** usar la sucursal en la fase 1 y quitar "Departamento" de la plantilla; agregar departamentos solo si el dueño lo pide.
- **P-11 Lista de estado civil.** **Recomendación:** soltero(a), casado(a), unión libre, divorciado(a), viudo(a), validada por el abogado.
- **P-12 Verificación en el Código de Trabajo.** Contrastar en el PDF local los Arts. 21, 22, 24 (en especial si exige sexo, estado civil y profesión), 147, 152 y 163 antes del ADR. **Recomendación:** que el architect lo haga como paso 0 del ADR y cite el texto; si el Art. 24 pide "profesión u oficio", agregarlo como variable.
- **P-13 Vía alternativa a la biometría.** ¿Cómo marca quien no consiente? **Recomendación:** código y PIN sin selfie, con el marcaje en "pendiente de revisión" solo si la empresa lo configura, y nunca con efecto salarial.
- **P-14 Colaboradores ya enrolados con el consentimiento actual.** ¿Re-consentimiento obligatorio al publicar el nuevo formulario? **Recomendación:** pedir la nueva versión en el siguiente marcaje biométrico, con 30 días de gracia; sin aceptación al vencer la gracia, pasa a la vía alternativa (no se bloquea).
- **P-15 Acceso del colaborador a sus documentos** (derecho de acceso, Ley 172-13). **Recomendación:** fase 2, solo lectura y descarga de sus documentos emitidos desde el portal.
- **P-16 Escaneo del original firmado.** ¿Guardamos el escaneo? **Recomendación:** Could, en la fase 2; en la fase 1 basta la fecha y la referencia del sello, sin archivos (minimización).
- **P-17 Texto del consentimiento.** ¿Autoriza ajustar la plantilla a lo que el sistema hace (cifrado real, roles reales, plazos coherentes: biometría borrada a los 12 meses tras la baja, resto 5 años)? **Recomendación:** sí, y que lo valide el abogado colegiado (R-6).
- **P-18 Reglamento Interior inexistente.** ¿Qué dice la cláusula OCTAVA en empresas sin Reglamento homologado? **Recomendación:** la empresa declara si tiene Reglamento; si no, la cláusula se compone sin esa mención (texto alternativo aprobado por el abogado).
- **P-19 Alcance de la personalización.** ¿Edición libre de todo el texto o solo de cláusulas marcadas como editables? **Recomendación:** solo cláusulas editables marcadas en la plantilla base (las del Art. 24, deducciones, jornada y política digital quedan bloqueadas), para no permitir sanciones encubiertas.
- **P-20 Vínculo con el contrato registrado.** ¿Generar el documento crea el registro de contrato (modalidad indefinida) si no existe? **Recomendación:** no automáticamente; si no hay contrato registrado, la acción ofrece crearlo con nota (en modo "Obligatorio" ya debe existir).
- **P-21 Menores de 18.** **Recomendación:** bloquear la emisión hasta definir el tratamiento con el abogado (R-7).

---

Spec lista para aprobación del dueño.
