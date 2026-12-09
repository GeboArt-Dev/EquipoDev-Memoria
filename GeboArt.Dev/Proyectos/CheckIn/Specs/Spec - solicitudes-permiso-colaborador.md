---
tipo: spec
proyecto: CheckIn
estado: aprobada por el dueño (2026-12-09)
fecha: 2026-12-09
autor: product-owner
backlog: "#25c"
tags: [CheckIn, spec]
---
# Spec - Solicitudes de permiso del colaborador (programadas y de emergencia)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Backlog: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]] (#25c; absorbe la parte de permisos de #29; relacionadas #14, #20, #25, #33) · Base legal: [[GeboArt.Dev/Proyectos/CheckIn/Aprendizaje/Aprendizaje - permisos-y-licencias-codigo-trabajo|Aprendizaje - Permisos y licencias CT]] · Relacionadas: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - alertas-ausencia-presentes-evacuacion|Spec #25 alertas]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020 (§2.5 no penalización)]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica|ADR 021 (corte diario)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - nomina-deteccion-cambios-posteriores-y-recalculo-con-motivo|Spec cambios posteriores a la nómina]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - plantillas-documentos-legales-contrato-consentimiento|Spec plantillas legales (P-18 Reglamento Interior)]]

**Estado: pendiente de aprobación del dueño.** Esta spec define el qué y el porqué. La tecnología, el modelo de datos y la forma de guardar los adjuntos los decide el architect en el ADR.

> **Advertencia legal.** Los artículos citados vienen del aprendizaje legal, que se basa en la respuesta del cuaderno con IA (NotebookLM). Antes de aprobar las reglas R-L hay que contrastar cada una con el PDF del Código de Trabajo (Ley 16-92) y del Reglamento 258-93, y un abogado colegiado debe validarlas. Las reglas sin respaldo están en §11 como preguntas abiertas. Ante una duda se aplica lo más favorable al trabajador (Principio VIII).

---

## 0. Diagnóstico del estado actual (memoria y código, 2026-12-09)

| # | Hallazgo | Certeza | Implicación |
|---|---|---|---|
| D-1 | Ya existe el modelo `Request` con `type` (`LEAVE`, `VACATION`, `PUNCH_DISPUTE`), `status` (`PENDING`, `APPROVED`, `REJECTED`), `startDate`/`endDate` (instantes), `reason` opcional y `reviewedBy` en texto (`prisma/schema.prisma:552-567`). | [Seguro] | **Esta feature amplía `Request` de tipo `LEAVE`; no crea otra entidad de solicitudes.** Le faltan: estado cancelada, nota de resolución, fecha de resolución, tipo de licencia del catálogo, con o sin salario, marca de emergencia, adjuntos y quién la registró. Lo decide el architect. |
| D-2 | El corte diario ya marca `JUSTIFIED_LEAVE` a quien tiene un `Request` `LEAVE` o `VACATION` aprobado que toca el día y no marcó entrada (`src/lib/domain/daily-cut/daily-cut-engine.ts:68-76, 122, 153-171`). Basta con que el rango toque el día: no distingue entre un permiso de 2 horas y uno de día completo. | [Seguro] | Las cifras del corte, de Asistencia y de las alertas deben coincidir (CA-10.5). Hay que precisar la cobertura parcial. |
| D-3 | No se encontró ninguna pantalla de solicitudes, ni en el portal `/marcar` ni en `/admin` (búsqueda de rutas `solicitudes`, `permisos` y `vacaciones`). | [Probable] (búsqueda por nombre de archivo, no por contenido) | Hoy los `Request` aprobados solo pueden venir de datos sembrados o de otra vía. |
| D-4 | El centro de notificaciones del panel muestra un arreglo fijo de ejemplo (`src/components/admin/notifications-drawer.tsx:16-41`). No existe ninguna tabla de notificaciones. | [Seguro] | Los avisos dentro de la app dependen de la 3B o de la solución que adopte la spec #25 (P-15 de esa spec). |
| D-5 | `TerminationNovedad` cubre solo terminaciones. Sus tipos de clase SALUD se cifran y solo los ve Gestión Humana (ADR 020 §2.1.10 y §7.2; `audit-sanitizer` cambia el tipo por `RESTRICTED_HEALTH`). | [Seguro] | Los permisos **no** son Novedades. El patrón de datos de salud (cifrado, solo HR y bitácora saneada) se reutiliza para los justificantes médicos. |
| D-6 | Pendientes §3.1 dejó registrado el requisito legal (d) para licencias e incapacidades con adjuntos: solo los ven HR y el futuro médico ocupacional; consentimiento explícito la primera vez, versionado y con fecha; adjuntos cifrados con URL firmada (R-172-1 a R-172-4). | [Seguro] | Se incorpora como HU-16. |
| D-7 | Invariante de no penalización vigente (ADR 020 §2.5, I-NP-1 a I-NP-8): el sistema no calcula, sugiere ni aplica descuentos; una falta son 0 horas y nunca rebaja de forma automática; el asalariado cobra el nominal y Gestión Humana recibe un aviso `MISSING_PUNCHES`; los ajustes manuales no se prellenan con datos de asistencia. | [Seguro] | §3 de esta spec. Un permiso sin salario **no** produce un descuento automático en esta iteración (P-4). |
| D-8 | ADR 035 detecta tardanzas e inasistencias (Art. 88, ordinal 11: 2 en el mismo mes o 2 consecutivas) para que Gestión Humana amoneste a mano. | [Seguro] | Un día o tramo cubierto por un permiso aprobado no puede contar como inasistencia ni tardanza (HU-13). |
| D-9 | `Holiday` existe por empresa y fecha; el turno efectivo sale de `PublishedShift` o del horario base (ADR 005, 007 y 020). El turno pertenece a su fecha local de inicio, y si `endTime <= startTime` cruza la medianoche (ADR 003). | [Seguro] | Reglas de feriado, día sin turno y turno nocturno de §7. |
| D-10 | Roles: `SUPER_ADMIN`, `ADMIN`, `HR`, `SUPERVISOR` (con un solo `branchId`) y `EMPLOYEE`. La concesión de HR al ADMIN es explícita y auditada (`User.hrGrantedAt`). | [Seguro] | La matriz de §4 usa estos roles. |
| D-11 | La spec de plantillas legales aprobó la variable `HAS_HOMOLOGATED_INTERNAL_REGULATIONS` para indicar que la empresa tiene un Reglamento Interior homologado (P-18). | [Seguro] que está aprobada en la spec; [Probable] que todavía no exista en el código | La anticipación solo puede exigirse si existe un Reglamento Interior vigente (Art. 133). |
| D-12 | `PayrollItem.attendanceWarnings` guarda los avisos `MISSING_PUNCHES` e `INCOMPLETE_PUNCHES` por fecha programada (`src/lib/domain/payroll/attendance-warnings.ts`). | [Seguro] | Un día cubierto por una licencia aprobada no debe producir esos avisos (HU-12). |

---

## 1. Objetivo

**Problema.** Hoy el colaborador pide permiso de palabra o por mensajería. No queda constancia de la fecha, del rango de horas ni de la justificación, y la empresa no puede demostrar que respetó las licencias legales ni los plazos de su Reglamento Interior. En la operación, un permiso aprobado se ve como una ausencia: dispara alertas falsas (#25) y cuenta como inasistencia en el régimen disciplinario (ADR 035). [Probable]

**Beneficiarios.**
- El colaborador: pide y sigue sus permisos desde el móvil, con constancia escrita.
- El supervisor y Gestión Humana: resuelven en un solo lugar y con una regla clara.
- La empresa: cumple los Arts. 54, 58 y 129-134 del CT y tiene evidencia ante una inspección o una demanda.

---

## 2. Reglas legales (cada regla cita su base; contrastar con el PDF antes de aprobar)

| # | Regla | Base legal | Certeza |
|---|---|---|---|
| R-L-1 | Licencias con salario obligatorias: matrimonio del trabajador (5 días), fallecimiento de abuelos, padres, hijos o compañera (3 días; no cubre hermanos, tíos ni suegros) y alumbramiento de la esposa o de la compañera registrada en la empresa (2 días). | Art. 54 CT | [Seguro] según el aprendizaje |
| R-L-2 | Maternidad: 6 semanas antes y 6 después del parto, 12 como mínimo; el descanso prenatal no usado se acumula al posnatal. Las vacaciones pueden ir a continuación. | Arts. 236-238 CT | [Seguro] según el aprendizaje |
| R-L-3 | Lactancia: 3 descansos de 20 minutos o más al día, hasta los 12 meses del hijo. | Art. 240 CT; Art. 51 Regl. 258-93 | [Seguro] según el aprendizaje |
| R-L-4 | Atención pediátrica: medio día al mes durante el primer año del hijo. | Art. 243 CT | [Seguro] según el aprendizaje |
| R-L-5 | Licencia durante el preaviso: 2 medias jornadas por semana; el trabajador avisa antes de terminar la jornada del día anterior. | Art. 78 CT; Art. 11 Regl. 258-93 | [Seguro] según el aprendizaje |
| R-L-6 | Trabajo doméstico y menores: permisos para escuela, médico y programas escolares. | Arts. 254 y 264 CT | [Seguro] según el aprendizaje; alcance por precisar (P-10) |
| R-L-7 | **La ley no fija un plazo general de anticipación** para pedir permisos. Lo puede fijar el Reglamento Interior. | Arts. 129-131 CT | [Seguro] según el aprendizaje |
| R-L-8 | El Reglamento Interior solo tiene efecto si está escrito, fijado en un lugar visible y depositado en el Ministerio de Trabajo; se puede impugnar. | Arts. 133 y 134 CT | [Seguro] según el aprendizaje |
| R-L-9 | El Reglamento Interior no puede contradecir la ley ni reducir derechos. **No puede anular el aviso de 24 h ni la excusa por fuerza mayor.** Por tanto, ningún plazo interno bloquea una licencia legal ni una emergencia. | Art. 130 y Art. 38 CT; Principio V | [Seguro] según el aprendizaje |
| R-L-10 | Emergencia: el trabajador avisa dentro de las 24 horas siguientes al hecho que le impide asistir. | Art. 58 CT | [Seguro] según el aprendizaje |
| R-L-11 | Fuerza mayor comprobada: no hay falta aunque el aviso llegue después de 24 h. | Art. 8 Regl. 258-93 | [Seguro] según el aprendizaje |
| R-L-12 | Para salir durante la jornada, el trabajador debe haber manifestado antes una causa justificada. | Art. 88, ordinal 13 CT | [Seguro] según el aprendizaje |
| R-L-13 | La ley no fija plazo para presentar el justificante, y los hechos se prueban por cualquier medio. Si la empresa fija un plazo, es un requisito interno. | Art. 541 CT | [Seguro] según el aprendizaje |
| R-L-14 | No hay un derecho general a permisos sin salario: son una suspensión por mutuo acuerdo. | Arts. 50 y 51.1 CT | [Seguro] según el aprendizaje |
| R-L-15 | Faltar sin permiso: la falta aislada solo admite amonestación o anotación; 2 días seguidos o 2 en el mismo mes sin permiso ni aviso pueden justificar el despido; los días no trabajados no se pagan; **las multas y los descuentos punitivos están prohibidos**. | Arts. 42, 88 (ords. 11-13), 132, 185, 192 y 201 CT | [Seguro] según el aprendizaje |
| R-L-16 | Ante una duda de interpretación se aplica la norma más favorable al trabajador. | Principio VIII CT | [Seguro] |

---

## 3. Invariantes (verificables por QA y CR)

- **I-PE-1 (no penalización).** Ninguna solicitud, rechazo, cancelación ni plazo incumplido crea, modifica ni propone: descuentos, multas, `PayrollAdjustment`, `DisciplinaryNotice`, `TerminationNovedad` ni cambios de estado laboral (Arts. 42, 132 y 201; ADR 020 I-NP-1, I-NP-4 e I-NP-6). Criterio: tras la suite de QA, 0 filas nuevas en esas tablas atribuibles a esta feature.
- **I-PE-2 (licencia legal no bloqueable por plazo).** Ningún plazo de anticipación configurado impide **registrar** una licencia legal del catálogo (R-L-9).
- **I-PE-3 (emergencia siempre admitida).** El sistema acepta siempre una solicitud de emergencia. Nunca se rechaza ni se bloquea solo por llegar fuera de las 24 h (R-L-10, R-L-11).
- **I-PE-4 (textos neutros).** Los textos de la interfaz y de los avisos no usan "falta", "sanción", "descuento" ni "penalización". Se usa "fuera del plazo del Reglamento Interior", "registrado después de 24 h" y "sin permiso registrado".
- **I-PE-5 (rechazo sin efecto automático).** Si una solicitud se rechaza, el tiempo no trabajado sigue siendo lo que digan los marcajes y los turnos, como hoy (0 horas). No se genera ninguna consecuencia adicional.
- **I-PE-6 (sin autoaprobación).** Nadie aprueba ni rechaza su propia solicitud.

---

## 4. Roles y alcance

| Acción | EMPLOYEE | SUPERVISOR | HR | ADMIN | SUPER_ADMIN |
|---|---|---|---|---|---|
| Crear, ver y cancelar sus propias solicitudes | Sí | Sí (como colaborador, si tiene ficha) | Sí (ídem) | Sí (ídem) | No |
| Registrar una solicitud en nombre de un colaborador (HU-6) | No | Su sucursal | Toda la empresa | Toda la empresa | No |
| Aprobar o rechazar un permiso ordinario | No | Su sucursal (P-1) | Sí | Sí | No |
| Rechazar una licencia legal (solo por no cumplir el supuesto legal) | No | No | Sí | Solo con concesión HR | No |
| Ver el contenido de un justificante médico o de un motivo de salud | Solo el suyo | No | Sí | Solo con concesión HR | No |
| Configurar la anticipación, los tipos y los requisitos | No | No | Sí | Sí | No |

- **PR-1.** El supervisor solo ve las solicitudes de colaboradores de su sucursal. Un supervisor sin sucursal ve un estado vacío (coherente con ADR 004).
- **PR-2.** Ningún usuario ve datos de otra empresa.
- **PR-3.** Si la sucursal no tiene supervisor activo, resuelven HR y ADMIN (P-1).

---

## 5. Glosario

| Término | Definición |
|---|---|
| **Permiso ordinario** | Ausencia que pide el colaborador por un motivo propio que no figura en el catálogo legal. La empresa puede concederla o no. Por defecto es **con salario** salvo que se acuerde lo contrario (P-3). |
| **Licencia legal** | Tipo del catálogo de §6 (HU-2) que la ley concede con su duración (R-L-1 a R-L-6). |
| **Permiso programado** | Se pide **antes** de que empiece el tiempo solicitado. |
| **Permiso de emergencia** | Se registra porque un hecho imprevisto impide asistir o obliga a salir. Puede registrarse antes, durante o después del hecho. |
| **Hecho** | El momento del imprevisto que declara el colaborador. Desde ahí se cuentan las 24 h del Art. 58. |
| **Cobertura** | El tramo de tiempo del turno efectivo que el permiso aprobado cubre: completo (día o días) o parcial (rango de horas). |
| **Plazo de anticipación** | Las horas o días mínimos entre la solicitud y el inicio del permiso, fijados por la empresa con referencia a su Reglamento Interior (R-L-7, R-L-8). |

---

## 6. Historias de usuario, criterios de aceptación y prioridad

### Bloque A — Solicitar

#### HU-1 · Solicitar un permiso programado por horas o por días (Must)
Como colaborador, quiero pedir un permiso desde el móvil indicando la fecha y el rango de horas, o días completos, con una nota de justificación, para dejar constancia y saber si me lo aprueban.

- **CA-1.1** Dado un colaborador en el portal (`/marcar`), cuando elige "Solicitar permiso", entonces puede escoger: (a) **por horas**, una fecha y un rango de hora inicial y final, o (b) **días completos**, una fecha inicial y una final.
- **CA-1.2 (nota obligatoria)** La nota de justificación es obligatoria, de 10 a 500 caracteres. Vacía o con menos de 10 caracteres muestra "Explica el motivo del permiso (mínimo 10 caracteres)" y no envía.
- **CA-1.3 (vista previa)** Antes de enviar se muestra un resumen: turnos afectados con su horario, horas que cubre el permiso y tipo. Si el rango no toca ningún turno efectivo, se muestra "No tienes turno en ese horario" (ver §7).
- **CA-1.4 (validaciones)** La hora final es posterior a la inicial; el rango por horas no supera 24 h; un permiso por días no supera el máximo de P-8. Los errores se muestran junto al campo.
- **CA-1.5 (resultado)** Al enviar, la solicitud queda en "Pendiente", con número, fecha y hora de envío, y aparece en "Mis solicitudes" en ≤ 2 s.
- **CA-1.6 (tiempo de uso)** Un colaborador completa una solicitud por horas en ≤ 90 s (mediana de 10 usuarios de prueba, en un móvil de 360 px de ancho y sin desplazamiento horizontal).
- **CA-1.7 (salida durante la jornada)** Si el colaborador está dentro de su turno, puede pedir un permiso que empiece "ahora" para salir antes. La solicitud queda registrada **antes** de la salida, como constancia de la causa previa (R-L-12).

#### HU-2 · Elegir el tipo: licencia legal o permiso ordinario (Must; ver prioridad por tipo)
Como colaborador, quiero elegir si mi permiso es una licencia que da la ley, para que se me conceda lo que me corresponde sin depender del criterio de nadie.

| Tipo del catálogo | Duración por defecto | Con o sin salario | Base | Prioridad |
|---|---|---|---|---|
| Matrimonio del trabajador | 5 días (P-5) | Con salario | Art. 54 | Must |
| Fallecimiento de abuelo, padre, madre, hijo o hija, o de la esposa o compañera | 3 días (P-5) | Con salario | Art. 54 | Must |
| Alumbramiento de la esposa o de la compañera registrada | 2 días (P-5) | Con salario | Art. 54 | Must |
| Maternidad (pre y posnatal) | 12 semanas como mínimo | Según P-6 | Arts. 236-238 | Should (solo registro y efecto en asistencia; el cálculo de pago, P-6) |
| Lactancia | 3 descansos de ≥ 20 min al día durante 12 meses | Con salario | Art. 240; Art. 51 Regl. | Should |
| Atención pediátrica | Medio día al mes durante el primer año del hijo | Con salario | Art. 243 | Should |
| Licencia en preaviso | 2 medias jornadas por semana | Con salario | Art. 78; Art. 11 Regl. | Should (P-9) |
| Doméstico y menores (escuela, médico, programas escolares) | Según el caso | Por precisar | Arts. 254 y 264 | Could (P-10) |
| **Permiso ordinario** | Lo que pida el colaborador | Según P-3 | Arts. 50 y 51.1 para el sin salario | Must |

- **CA-2.1** El selector muestra los tipos con su duración y la etiqueta "Con salario (licencia legal)" cuando aplica. Al elegir una licencia de días, la fecha final se propone sola según la duración y P-5.
- **CA-2.2** Si el colaborador pide **más** días que los legales, la solicitud se parte en dos: la licencia legal y un permiso ordinario por el excedente, y la vista previa lo muestra antes de enviar.
- **CA-2.3** El tipo "Fallecimiento" pide elegir el parentesco de una lista cerrada (abuelo/a, padre, madre, hijo/a, esposa o compañera). No ofrece hermanos, tíos ni suegros (Art. 54); para ellos se usa el permiso ordinario.
- **CA-2.4** El catálogo es del sistema, con su versión y su base legal. **La empresa no puede reducir la duración ni quitar el salario** de una licencia legal (R-L-9). Puede añadir tipos propios de permiso ordinario (P-11).
- **CA-2.5** La licencia por alumbramiento muestra el aviso "La ley exige que la compañera esté registrada en la empresa (Art. 54)". El sistema no bloquea la solicitud; Gestión Humana verifica el supuesto (P-7).

#### HU-3 · Configurar la anticipación y los requisitos de la empresa (Must)
Como ADMIN o HR, quiero fijar con cuánta anticipación se piden los permisos ordinarios, con referencia a nuestro Reglamento Interior, para ordenar la operación sin violar la ley.

- **CA-3.1** La configuración de permisos tiene: plazo de anticipación de los permisos ordinarios (horas o días; por defecto **0, "sin plazo legal"**, R-L-7), modo del plazo (**Informativo**, por defecto, o **Exigido**, P-2), referencia al Reglamento Interior (artículo y fecha de depósito, o el documento) y, por tipo, si el justificante es opcional u obligatorio (HU-5).
- **CA-3.2** El modo **Exigido** solo se puede activar si la empresa declara que su Reglamento Interior está depositado en el Ministerio de Trabajo, con la fecha de depósito (Art. 133; D-11). Sin esa declaración la opción aparece deshabilitada con el texto "Para exigir un plazo, el Reglamento Interior debe estar depositado en el Ministerio de Trabajo (Art. 133)".
- **CA-3.3 (Informativo)** Una solicitud ordinaria fuera de plazo se envía con la etiqueta "Fuera del plazo del Reglamento Interior (N h)", que ve quien la resuelve.
- **CA-3.4 (Exigido)** Una solicitud **ordinaria programada** fuera de plazo no se envía como programada: el sistema muestra "Tu empresa pide N horas de anticipación (Reglamento Interior, art. X). Si se trata de un imprevisto, regístralo como emergencia" y ofrece el botón para hacerlo.
- **CA-3.5 (nunca bloquea)** Con cualquier configuración, una licencia legal (HU-2) o una emergencia (HU-4) se registra sin importar la anticipación (I-PE-2, I-PE-3). QA lo verifica con el plazo en 72 h y el modo Exigido.
- **CA-3.6** Cada cambio de configuración queda en la bitácora con el valor anterior y el nuevo. Las solicitudes ya enviadas conservan el plazo vigente cuando se enviaron.
- **CA-3.7** Un SUPERVISOR o un EMPLOYEE que intente guardar la configuración recibe "Sin permiso" (también por petición directa).

#### HU-4 · Registrar un permiso de emergencia (Must)
Como colaborador, quiero avisar de un imprevisto aunque sea a última hora o después del hecho, para cumplir con el aviso de 24 h y no quedar como ausente sin aviso.

- **CA-4.1** "Emergencia" es una opción visible en el primer paso del formulario. Pide: fecha y hora del hecho, tramo de ausencia (horas o días; puede estar en curso o ya pasado) y nota obligatoria (CA-1.2).
- **CA-4.2 (dentro de 24 h)** Si el registro ocurre ≤ 24 h después del hecho, la solicitud queda con la etiqueta "Aviso dentro de 24 h (Art. 58)".
- **CA-4.3 (registro tardío)** Si ocurre > 24 h después del hecho, el formulario pide además "¿Qué te impidió avisar antes?" (obligatorio, 10-500 caracteres) y la solicitud queda con la etiqueta "Registrado después de 24 h, fuerza mayor alegada (Art. 8 Regl. 258-93)". **Se envía igual** (I-PE-3).
- **CA-4.4** Una emergencia nunca se bloquea por el plazo de anticipación ni por el modo Exigido (CA-3.5).
- **CA-4.5** Las 24 h se cuentan desde la hora del hecho declarada; el sistema guarda también la hora real del registro (no editable).
- **CA-4.6** El colaborador puede adjuntar el justificante más tarde (HU-5); la falta de justificante no impide enviar.
- **CA-4.7** Límite de registro tardío: P-12 (recomendación: hasta 30 días después del hecho por el colaborador; después, solo Gestión Humana).

#### HU-5 · Adjuntar un justificante (Must; obligatoriedad por tipo: Should)
Como colaborador, quiero adjuntar una foto o un PDF del justificante, para respaldar mi solicitud sin llevar papeles.

- **CA-5.1** Por defecto el adjunto es **opcional**. La empresa puede marcarlo como obligatorio por tipo (CA-3.1).
- **CA-5.2** Formatos admitidos: JPG, PNG y PDF, de hasta 5 MB por archivo y 3 archivos por solicitud. Se valida el tipo real del archivo, no solo la extensión, como en los documentos de Puestos (ADR 024).
- **CA-5.3** Un justificante "obligatorio" **no** impide enviar la solicitud: queda con la etiqueta "Justificante pendiente" y se puede añadir después (R-L-13: la ley no fija plazo). Si la empresa fija un plazo, al vencer solo se avisa a Gestión Humana; la solicitud no se rechaza ni se anula sola (I-PE-1).
- **CA-5.4** El colaborador marca si el justificante o el motivo es **de salud**. En ese caso se aplica HU-16.
- **CA-5.5** Se pueden añadir adjuntos a una solicitud pendiente o aprobada; no se pueden borrar después de resuelta (solo Gestión Humana, con nota y en la bitácora).

#### HU-6 · Registrar una solicitud en nombre de un colaborador (Should)
Como supervisor o Gestión Humana, quiero registrar el permiso de un colaborador que no puede hacerlo (por ejemplo, porque está hospitalizado), para que su aviso conste a tiempo.

- **CA-6.1** El supervisor (de su sucursal), HR o ADMIN puede crear la solicitud indicando "Avisó por: teléfono, mensaje, en persona u otra persona", con nota obligatoria.
- **CA-6.2** Para las 24 h del Art. 58 cuenta la hora del aviso que declara quien registra; la solicitud guarda quién la registró y cuándo.
- **CA-6.3** Quien la registra no puede aprobarla (I-PE-6): la resuelve otra persona autorizada. Si es el único autorizado de la empresa, aplica P-13.
- **CA-6.4** El colaborador ve la solicitud en "Mis solicitudes" con la etiqueta "Registrada por [nombre]".

### Bloque B — Resolver, cancelar y consultar

#### HU-7 · Aprobar o rechazar con nota (Must)
Como supervisor o Gestión Humana, quiero aprobar o rechazar cada solicitud con una nota, para que el colaborador conozca la decisión y el motivo.

- **CA-7.1** La bandeja de solicitudes del panel lista las pendientes del alcance del usuario (PR-1), de la más antigua a la más reciente, con colaborador, tipo, tramo, turnos afectados, etiquetas (emergencia, fuera de plazo, registrado después de 24 h, justificante pendiente) y antigüedad.
- **CA-7.2** **Aprobar** exige una nota opcional de hasta 500 caracteres. **Rechazar** exige una nota obligatoria de 10 a 500 caracteres. Las dos guardan quién, cuándo y la nota.
- **CA-7.3 (con o sin salario)** Al aprobar un permiso ordinario, quien aprueba indica "Con salario" o "Sin salario" (P-3). Si el colaborador pidió con salario y se aprueba sin salario, la solicitud pasa a "Pendiente de aceptación del colaborador" y solo queda aprobada cuando este acepta (mutuo acuerdo, Arts. 50 y 51.1). Si no acepta, queda rechazada con la nota "No aceptó el permiso sin salario".
- **CA-7.4 (licencia legal)** Una licencia legal **no** se puede rechazar por anticipación ni por necesidades del servicio. Solo HR (o ADMIN con concesión HR) puede rechazarla, eligiendo un motivo de una lista cerrada: "No corresponde el supuesto legal (parentesco, hijo menor de 1 año, etc.)", "Duplicada" u "Otro" con nota. El supervisor solo puede aprobarla o pasarla a Gestión Humana.
- **CA-7.5 (emergencia)** Una emergencia no se puede rechazar con el motivo "fuera de plazo" ni "registrada tarde": esos motivos no existen en la lista. Se puede rechazar por "El hecho no justifica la ausencia" o "Información falsa o incompleta", con nota.
- **CA-7.6 (aprobación parcial)** Quien resuelve puede aprobar solo una parte del tramo (por ejemplo, 2 de 3 días). La parte no aprobada queda rechazada con la misma nota obligatoria.
- **CA-7.7** Una solicitud resuelta se puede **revocar** solo antes de que empiece el permiso, por HR o ADMIN, con nota obligatoria. Una licencia legal no se puede revocar salvo por el motivo "No corresponde el supuesto legal".
- **CA-7.8** Se pueden resolver varias solicitudes a la vez (lote de 1 a 50) con una sola nota; cada una queda con su registro en la bitácora. Las licencias legales y las emergencias quedan fuera de los rechazos por lote.
- **CA-7.9 (antigüedad)** Una solicitud pendiente más de P-14 horas (recomendación: 24 h) aparece también para HR y ADMIN con la etiqueta "Sin resolver". No se aprueba ni se rechaza sola.

#### HU-8 · Cancelar mi solicitud (Must)
Como colaborador, quiero cancelar una solicitud que ya no necesito, para volver a trabajar mi turno con normalidad.

- **CA-8.1** Pendiente: el colaborador la cancela en cualquier momento, con un motivo opcional. Queda en "Cancelada por el colaborador".
- **CA-8.2** Aprobada y no empezada: el colaborador la cancela; quien la aprobó recibe un aviso (HU-14). El turno vuelve a esperarse con normalidad en asistencia y alertas en ≤ 2 minutos.
- **CA-8.3** Aprobada y en curso: el colaborador solo puede "Terminar antes", indicando la hora de regreso. El tramo ya transcurrido queda cubierto; el resto deja de estarlo.
- **CA-8.4** Rechazada o con el permiso ya terminado: no se puede cancelar.
- **CA-8.5** Si el tramo cae en un periodo de nómina cerrado, no se puede cancelar ni terminar antes desde el portal: se aplica §7, caso "Nómina cerrada".
- **CA-8.6** Cancelar nunca borra la solicitud: queda en el historial con su estado.

#### HU-9 · Consultar mis solicitudes (Must)
Como colaborador, quiero ver el estado de mis solicitudes y la nota de quien las resolvió, para saber a qué atenerme.

- **CA-9.1** "Mis solicitudes" muestra las de los últimos 12 meses con: tipo, tramo, estado (Pendiente, Pendiente de aceptación, Aprobada con salario, Aprobada sin salario, Rechazada, Cancelada), etiquetas, nota de resolución, quién resolvió y cuándo.
- **CA-9.2** Filtro por estado y por año. Funciona en un móvil de 360 px sin desplazamiento horizontal.
- **CA-9.3** En "Mis turnos" del portal, el día o el tramo cubierto se ve con la etiqueta "Permiso aprobado" o "Permiso pendiente".

### Bloque C — Efectos

#### HU-10 · Efecto en asistencia y reportes (Must)
Como Gestión Humana, quiero que un permiso aprobado aparezca como tal en Asistencia y en los reportes, para no confundirlo con una ausencia.

- **CA-10.1** Un turno cubierto por completo por un permiso aprobado y sin marcajes se muestra como "Permiso" (o el nombre de la licencia), no como "Ausente".
- **CA-10.2 (parcial)** Con un permiso parcial aprobado:
  - si cubre el inicio del turno, la entrada dentro del permiso o hasta la tolerancia después de su fin **no** cuenta como tardanza;
  - si cubre el final del turno, la salida al empezar el permiso **no** cuenta como salida temprana;
  - las horas del permiso se muestran aparte ("Permiso: 2 h").
- **CA-10.3** Un permiso **pendiente** no cambia el estado de asistencia: se muestra con la etiqueta "Solicitud de permiso pendiente".
- **CA-10.4** Si el colaborador marca y trabaja dentro de un tramo con permiso aprobado, las horas trabajadas cuentan como trabajadas (primacía de la realidad) y se muestra el aviso "Trabajó durante un permiso aprobado".
- **CA-10.5 (coherencia)** Para una misma fecha y sucursal, el corte diario (ADR 021), Asistencia, el Dashboard y las alertas (#25) dan el mismo número de colaboradores con permiso: 0 diferencias en QA. El corte diario deja de tratar como día justificado un permiso parcial que no cubre el turno completo (D-2).
- **CA-10.6** El reporte de asistencia y la sábana de horas permiten filtrar por "Con permiso" y mostrar el tipo, **sin** el motivo ni la nota (PR de HU-16).

#### HU-11 · Efecto en las alertas de ausencia (#25) (Must)
Como supervisor, quiero que las alertas no me avisen de quien tiene permiso aprobado, para no perder tiempo con falsos avisos.

- **CA-11.1** Un permiso **aprobado** que cubre el inicio del turno excluye al colaborador de la alerta de ausencia. En la vista de presentes figura en "No esperados hoy: Permiso", sin el motivo (Spec #25, caso límite "Permiso o vacaciones aprobados").
- **CA-11.2** Un permiso **pendiente** que cubre el inicio no excluye: la alerta lo incluye con la etiqueta "Solicitud de permiso pendiente" (Spec #25, P-5).
- **CA-11.3** Un permiso aprobado que termina **antes** del inicio del turno no afecta la alerta.
- **CA-11.4 (Should)** Con un permiso parcial aprobado que cubre el inicio, la evaluación de la alerta se hace en el fin del permiso + X minutos, no en el inicio del turno + X.
- **CA-11.5** Si un permiso se aprueba, se cancela o se revoca después de emitida la alerta, la alerta lo refleja en ≤ 2 minutos ("Permiso aprobado a las HH:MM" o "Permiso cancelado") sin borrar el historial.
- **CA-11.6** Una emergencia registrada **antes** de la evaluación de la alerta lo incluye con la etiqueta "Avisó emergencia (pendiente)" en lugar de "Sin marcar entrada".

#### HU-12 · Efecto en la nómina (Must)
Como Gestión Humana, quiero que la nómina refleje los permisos sin descontar nada por su cuenta, para pagar lo que corresponde según la ley.

- **CA-12.1 (asalariado, con salario)** Un permiso o licencia con salario de un colaborador con salario fijo (`MONTHLY`, `BIWEEKLY`, `WEEKLY`) no cambia el importe: cobra el nominal (ADR 020 I-NP-2) y el día cubierto **no** genera el aviso `MISSING_PUNCHES` ni `INCOMPLETE_PUNCHES`.
- **CA-12.2 (por hora o por día, con salario)** Para `HOURLY` y `DAILY`, las horas programadas cubiertas por una **licencia legal** aprobada se pagan como horas ordinarias, sin recargos (Art. 54 y R-L-1 a R-L-4: "con salario"). Cómo se valoran las horas de un permiso ordinario con salario: P-4.
- **CA-12.3 (sin salario)** Un permiso aprobado sin salario **no** produce ningún descuento automático en esta iteración (I-PE-1). La nómina muestra al colaborador con el aviso "Permiso sin salario: N días o N h" para que Gestión Humana decida el ajuste manual, que el sistema **no** prellena (ADR 020 I-NP-6). Ver P-4.
- **CA-12.4** El volante y la sábana de nómina muestran las horas o días de permiso por tipo, como dato informativo.
- **CA-12.5 (pendientes al cerrar)** Al cerrar un periodo de nómina, si hay solicitudes pendientes en su rango, el diálogo de cierre muestra "N solicitudes de permiso sin resolver en este periodo" con un enlace a la bandeja. No bloquea el cierre (P-15).
- **CA-12.6 (nómina cerrada)** Ninguna acción sobre una solicitud modifica un periodo `CLOSED` (ADR 020 §4.4; ADR 033 `PERIOD_CLOSED_IMMUTABLE`). Ver §7.

#### HU-13 · Efecto en el régimen disciplinario (Must)
Como Gestión Humana, quiero que los días y las horas con permiso aprobado no cuenten como faltas ni tardanzas, para no amonestar a nadie por error.

- **CA-13.1** La detección de umbrales de ADR 035 excluye los días cubiertos por un permiso aprobado (inasistencias del Art. 88, ord. 11) y los minutos cubiertos por un permiso parcial (tardanzas).
- **CA-13.2** Un día con una solicitud **pendiente** o una emergencia registrada no se cuenta como inasistencia sin aviso mientras no se resuelva; se muestra como "Con aviso pendiente de resolución" (Principio VIII; Art. 58).
- **CA-13.3** Una emergencia registrada después de 24 h queda marcada así en el expediente, pero **no** crea ninguna amonestación ni la propone (I-PE-1). Gestión Humana actúa a mano, si procede, por el Art. 42.
- **CA-13.4** Si Gestión Humana abre una amonestación por una fecha con un permiso pendiente o aprobado, el sistema muestra el aviso "Esta fecha tiene un permiso [estado]".

### Bloque D — Transversal

#### HU-14 · Notificaciones dentro de la app (Must)
Como colaborador y como responsable, quiero enterarme dentro de la app de cada cambio en una solicitud, para actuar a tiempo.

| Evento | Destinatario | Texto mínimo |
|---|---|---|
| Solicitud nueva | Supervisor de la sucursal; si no hay, HR y ADMIN | "Nueva solicitud de permiso de [nombre] para [fecha]" |
| Emergencia nueva | Ídem, marcada como prioritaria | "Emergencia: [nombre] avisa que no podrá asistir [tramo]" |
| Aprobada, rechazada, aprobada sin salario (pendiente de aceptación) o revocada | Colaborador | Estado y nota |
| Cancelada o terminada antes | Quien la aprobó y el supervisor | "[nombre] canceló su permiso del [fecha]" |
| Pendiente más de P-14 h | HR y ADMIN | "Solicitud sin resolver desde hace N h" |
| Justificante obligatorio vencido (si la empresa fijó plazo) | HR | "Justificante pendiente de [nombre]" |

- **CA-14.1** El aviso es visible en el panel (y en el portal del colaborador) en ≤ 1 minuto desde el evento.
- **CA-14.2** El contador de no leídas del panel coincide con la lista (0 diferencias en QA). Marcar como leída solo afecta al usuario que la lee.
- **CA-14.3** Ningún aviso muestra el motivo de salud ni el contenido del justificante (HU-16).
- **CA-14.4** Push, WhatsApp y correo dependen de #14 y quedan fuera de esta iteración.
- **CA-14.5** La entrega depende del centro de notificaciones real (D-4). Ver P-16.

#### HU-15 · Auditoría (Must)
Como dueño, quiero que cada paso de una solicitud quede registrado, para tener evidencia ante una inspección o una demanda.

- **CA-15.1** Quedan en la bitácora, con usuario, fecha, hora, empresa, estado anterior y nuevo: crear, registrar en nombre de otro, añadir adjunto, aprobar (total o parcial, con o sin salario), rechazar, aceptar o rechazar el sin salario, cancelar, terminar antes, revocar, y cambiar la configuración.
- **CA-15.2** Cada **visualización o descarga** de un justificante médico queda en la bitácora con el usuario.
- **CA-15.3** En la bitácora, los datos de salud se registran saneados: solo "motivo reservado (salud)", sin la nota ni el adjunto (mismo criterio que `RESTRICTED_HEALTH`, D-5).
- **CA-15.4** La solicitud guarda la versión del catálogo legal y la configuración de anticipación vigentes al enviarla.
- **CA-15.5** Ninguna solicitud se borra físicamente desde la app.

#### HU-16 · Privacidad de los justificantes médicos (Ley 172-13) (Must)
Como colaborador, quiero que mis datos de salud solo los vea Gestión Humana, para que mi supervisor y mis compañeros no conozcan mi diagnóstico.

- **CA-16.1** Si el colaborador marca "de salud" (CA-5.4), la nota y los adjuntos solo los ven el propio colaborador, HR y el ADMIN con concesión HR (D-10). El supervisor ve "Motivo reservado (salud)" y "Justificante entregado: sí o no", y puede aprobar o rechazar el **tiempo** sin ver el contenido.
- **CA-16.2** La primera vez que un colaborador adjunta un justificante de salud, debe marcar una casilla de consentimiento explícito para el tratamiento de datos de salud. El consentimiento guarda la versión del texto y la fecha (R-172-2). Sin consentimiento, puede enviar la solicitud sin el adjunto.
- **CA-16.3** Los adjuntos de salud se guardan cifrados y solo se descargan por un enlace temporal de ≤ 5 minutos, para usuarios autorizados (R-172-3 y R-172-4).
- **CA-16.4** Prueba de alcance: con 2 empresas, 2 sucursales y un usuario por rol, 0 accesos indebidos a notas o adjuntos de salud, incluidos los intentos por URL o petición directa.
- **CA-16.5** Plazo de conservación de los justificantes: P-17.

#### HU-17 · Reporte de permisos para Gestión Humana (Should)
Como Gestión Humana, quiero un reporte de permisos por periodo, sucursal y tipo, para planificar y responder a una inspección.

- **CA-17.1** Filtros: fechas, sucursal, tipo, estado, emergencia, fuera de plazo y registrado después de 24 h.
- **CA-17.2** Columnas: colaborador, tipo, tramo, horas o días, con o sin salario, estado, quién resolvió y cuándo. Sin el motivo de salud.
- **CA-17.3** Exportación CSV con neutralización de fórmulas, como en los reportes DGT.

### Resumen MoSCoW

| Historia | Prioridad |
|---|---|
| HU-1 Solicitud programada por horas o días | Must |
| HU-2 Catálogo: Art. 54 y permiso ordinario | Must (maternidad, lactancia, pediatría y preaviso: Should; doméstico y menores: Could) |
| HU-3 Anticipación configurable | Must |
| HU-4 Emergencia (24 h y registro tardío) | Must |
| HU-5 Justificante adjunto | Must (obligatorio por tipo: Should) |
| HU-6 Registro en nombre de otro | Should |
| HU-7 Aprobar o rechazar con nota | Must |
| HU-8 Cancelación por el colaborador | Must |
| HU-9 Mis solicitudes | Must |
| HU-10 Efecto en asistencia | Must |
| HU-11 Efecto en alertas (#25) | Must (reevaluación al fin del permiso parcial: Should) |
| HU-12 Efecto en nómina | Must |
| HU-13 Efecto en régimen disciplinario | Must |
| HU-14 Notificaciones dentro de la app | Must |
| HU-15 Auditoría | Must |
| HU-16 Privacidad de justificantes médicos | Must |
| HU-17 Reporte de permisos | Should |

---

## 7. Casos límite

| Caso | Dado / Cuando | Entonces |
|---|---|---|
| **Solape con otra solicitud propia** | Existe una solicitud pendiente o aprobada que se cruza con el tramo nuevo | No se envía: "Ya tienes una solicitud para ese horario (nº N)". Se puede cancelar la anterior o pedir solo el tramo libre. |
| Solape con vacaciones aprobadas | Un `Request` `VACATION` aprobado cubre el tramo | No se envía: "Ese día estás de vacaciones". Excepción: maternidad seguida de vacaciones (Art. 238) no se considera solape. |
| Solape con una licencia legal en curso | Licencia de fallecimiento en curso y el colaborador pide otra licencia | Se admite: los días ya cubiertos no se cuentan dos veces; la vista previa muestra los días nuevos. |
| Solape con marcajes existentes | El tramo de una emergencia ya pasada contiene marcajes aprobados | Se envía con el aviso "Hay marcajes en ese horario". Las horas marcadas siguen contando como trabajadas (CA-10.4). |
| **Permiso sobre un feriado** | El tramo incluye una fecha de `Holiday` sin turno publicado para ese día | El feriado no se cuenta como día de permiso ni consume días de una licencia, si P-5 se resuelve como días laborables. |
| Feriado con turno publicado | El colaborador tiene turno publicado en un feriado y pide permiso | Se trata como un día con turno normal. |
| **Día sin turno o día libre** | Permiso ordinario cuyo tramo completo no toca ningún turno efectivo | No se envía: "No tienes turno en ese horario". Si solo una parte no tiene turno, se envía y la vista previa marca los días sin turno, que no cuentan. |
| Licencia legal en día sin turno | Licencia de fallecimiento que incluye un día libre | Se registra. Ese día cuenta o no según P-5. |
| Turno cambiado después de aprobar | Se publica otro horario para un día con permiso aprobado | El permiso conserva su tramo. Si ya no toca ningún turno, se muestra "El turno cambió después de aprobar el permiso" a quien lo aprobó y al colaborador. |
| **Turno nocturno** | Turno 22:00 de hoy a 06:00 de mañana y permiso de 02:00 a 04:00 de mañana | El permiso pertenece al turno que empieza hoy (fecha de inicio del turno, ADR 003). Un permiso de día completo para "hoy" cubre el turno completo de 22:00 a 06:00. |
| Permiso que cruza la medianoche | Rango 22:00-02:00 | Se admite como un solo permiso por horas (≤ 24 h, CA-1.4). |
| **Nómina cerrada** | Se aprueba, revoca, cancela o rechaza una solicitud cuyo tramo cae en un periodo `CLOSED` | El periodo no cambia. La acción solo la hacen HR o ADMIN, con nota obligatoria, y genera el aviso "Cambio posterior al cierre: requiere ajuste manual en la próxima nómina", según la Spec de cambios posteriores a la nómina. El portal del colaborador no permite cancelar ni terminar antes (CA-8.5). |
| Nómina en revisión | Periodo en `IN_REVIEW` o `REOPENED` | El cambio se refleja al recalcular; el periodo muestra "Cambió un permiso después del cálculo". |
| Colaborador dado de baja | Novedad de terminación con fecha efectiva E | No se pueden pedir permisos con fechas > E. Las solicitudes pendientes posteriores a E se cancelan con la nota "Fin de la relación laboral" y quedan en el historial. |
| Colaborador en preaviso | Novedad de desahucio vigente con E ≥ hoy | Se ofrece la licencia del Art. 78 (si P-9 la incluye), con el aviso "Avisa antes de terminar tu jornada del día anterior (Art. 11 Regl.)". |
| Cambio de sucursal | El colaborador pasa de la sucursal A a B con una solicitud pendiente | La resuelve el supervisor de B (sucursal actual). La ya resuelta no cambia. |
| Varias solicitudes para un mismo día | Dos permisos por horas en el mismo turno sin solaparse | Se admiten; las horas se suman. |
| Supervisor que pide permiso | Un SUPERVISOR con ficha de colaborador pide un permiso | Lo resuelven HR o ADMIN, nunca él mismo (I-PE-6). |
| Hora del dispositivo | El móvil tiene la hora mal | La hora de envío es la del servidor. La hora del hecho la declara el usuario. |

---

## 8. Fuera de alcance (esta iteración)

- Solicitudes de **vacaciones** y cambio de turnos entre colaboradores: siguen en #29. El cartel anual de vacaciones es #16.
- Disputas de marcaje (`PUNCH_DISPUTE`) y regularización de marca: Etapa 3C y #20.
- **Incapacidades médicas con subsidio** de la Seguridad Social y su cálculo (P-6, P-18).
- Cálculo automático del pago de la maternidad y de cualquier descuento por permiso sin salario (P-4, P-6).
- Saldo o cupo anual de permisos ordinarios.
- Aprobaciones multinivel o por supervisor regional (#33).
- Avisos por push, WhatsApp, correo o SMS (#14).
- Generar o redactar el Reglamento Interior: solo se referencia (la plantilla está pendiente en la Spec de plantillas legales).
- Cualquier sanción, amonestación o propuesta de despido derivada de un permiso (I-PE-1).

---

## 9. Métricas de éxito

| # | Indicador | Meta | Cómo se mide |
|---|---|---|---|
| M-1 | Licencias legales y emergencias bloqueadas por el plazo | 0 en la suite de QA (con plazo 72 h y modo Exigido) y 0 en producción | Tests de CA-3.5 y bitácora |
| M-2 | Falsas alertas de ausencia por permiso aprobado | 0 en QA; ≤ 1 % de las alertas marcadas "Tenía permiso" en 30 días | Motivos de la HU-4 de la Spec #25 |
| M-3 | Coherencia de cifras de permiso | 0 diferencias entre corte diario, Asistencia, Dashboard y alertas | CA-10.5 |
| M-4 | Tiempo de resolución | ≥ 80 % de las solicitudes programadas resueltas en ≤ 24 h, a los 60 días | Diferencia entre envío y resolución |
| M-5 | Tiempo de solicitud | Mediana ≤ 90 s en móvil | Prueba con 10 usuarios (CA-1.6) |
| M-6 | Adopción | ≥ 70 % de los permisos de las empresas piloto registrados en la app a los 60 días | Comparación con lo que declare Gestión Humana del piloto |
| M-7 | Emergencias con aviso a tiempo | Línea base en las 4 primeras semanas; [Especulando] ≥ 85 % registradas en ≤ 24 h | Etiqueta de CA-4.2 |
| M-8 | No penalización | 0 filas en `PayrollAdjustment`, `DisciplinaryNotice` y `TerminationNovedad` creadas por esta feature | I-PE-1, auditoría de CR |
| M-9 | Privacidad | 0 accesos indebidos a datos de salud | CA-16.4 |
| M-10 | Inasistencias mal contadas | 0 días con permiso aprobado contados como inasistencia en ADR 035 | CA-13.1 en QA |

---

## 10. Dependencias

- **Centro de notificaciones real** (3B) o la solución que se adopte en la Spec #25 (P-15 de esa spec), para HU-14.
- **Spec #25 (alertas):** HU-11 implementa los casos "permiso aprobado" y "permiso pendiente" de esa spec. Si #25 se entrega antes, esa spec usa los `Request` aprobados existentes.
- **Spec de cambios posteriores a la nómina**, para el caso "Nómina cerrada".
- **Flag `CHECKIN_FLAG_NOVEDADES`**: la licencia del Art. 78 depende de que existan Novedades de desahucio (P-9).
- **Variable del Reglamento Interior** de la Spec de plantillas legales (D-11), para el modo Exigido.

---

## 11. Preguntas abiertas para el dueño (con recomendación del PO)

| # | Pregunta | Recomendación |
|---|---|---|
| P-1 | ¿Quién aprueba los permisos ordinarios: el supervisor de la sucursal, Gestión Humana o ambos? ¿Y si la sucursal no tiene supervisor? | El supervisor de la sucursal o HR/ADMIN, quien llegue primero. Sin supervisor, HR y ADMIN. Las licencias legales solo las rechaza HR. |
| P-2 | ¿El plazo de anticipación debe **bloquear** el envío (modo Exigido) o solo **informar**? | Informativo por defecto. Exigido solo con Reglamento Interior depositado (Art. 133), y nunca para licencias legales ni emergencias (Art. 130). Aun en modo Exigido, ofrecer la vía de emergencia. |
| P-3 | Un permiso ordinario aprobado, ¿es con o sin salario por defecto? | Que quien aprueba lo elija siempre, sin valor por defecto. Si el colaborador pidió con salario y se aprueba sin salario, el colaborador debe aceptarlo (mutuo acuerdo, Arts. 50 y 51.1). |
| P-4 | Efecto económico: (a) ¿el sistema descuenta solo el permiso sin salario, o lo deja como aviso para un ajuste manual? (b) ¿Cómo se pagan a un colaborador por hora o por día las horas de un permiso ordinario con salario? | (a) Solo aviso y ajuste manual sin prellenar en esta iteración, por coherencia con ADR 020 I-NP-6; se revisa con el abogado si una suspensión pactada puede automatizarse. (b) Como horas ordinarias de su turno programado, igual que las licencias legales (CA-12.2). |
| P-5 | Los días de las licencias del Art. 54 (5, 3 y 2), ¿son laborables o calendario? ¿Desde qué día empiezan a contar (el del hecho o el siguiente)? | Laborables según el turno del colaborador, y contados desde el primer día de turno a partir del hecho, por ser lo más favorable (Principio VIII). Confirmar con el abogado y con el PDF del CT. |
| | **RESUELTA 2026-12-09 (consulta al cuaderno del Código de Trabajo, a confirmar en el texto oficial):** la ley no define el cómputo de los días del Art. 54. Hay una duda de interpretación y el Principio VIII manda aplicar lo más favorable: **días laborables según el turno del colaborador**, porque contar días calendario haría que el descanso semanal (Art. 163) y los feriados (Art. 165) consumieran la licencia. La ley sí usa «días laborables» en el Art. 177 (vacaciones). **Inicio:** el Art. 55 dice que la suspensión surte efecto desde el día del hecho. Si el hecho ocurre en un día no laborable o después de la jornada, la licencia empieza el primer día laborable siguiente (Principio VIII). Si ocurre antes de la jornada, empieza ese mismo día. | |
| P-6 | Maternidad: ¿el pago lo hace la empresa, la Seguridad Social (subsidio) o ambos? ¿Qué debe hacer la nómina? | En esta iteración, solo registro y efecto en asistencia y alertas. El pago, en una spec aparte después de consultar al abogado y al contador. |
| P-7 | Alumbramiento: ¿cómo se acredita que la compañera está "registrada en la empresa" (Art. 54)? | Que Gestión Humana lo verifique al aprobar. Como Could, que el colaborador pueda declarar a su compañera en su ficha. |
| P-8 | Duración máxima de un permiso ordinario en una sola solicitud. | 15 días calendario; más tiempo requiere HR. |
| P-9 | ¿Se incluye ya la licencia de preaviso (Art. 78), que depende de las Novedades de desahucio detrás del flag? | Sí como Should, visible solo cuando el flag esté activo y exista un desahucio vigente. |
| P-10 | ¿Se cubren en esta iteración los permisos de trabajadores domésticos y menores (Arts. 254 y 264)? ¿Hay clientes con ese personal? | Could; incluirlos solo si hay un cliente piloto con ese personal. |
| P-11 | ¿La empresa puede crear tipos propios de permiso ordinario (por ejemplo, "Diligencia personal" o "Estudios")? | Sí, como Should, siempre como permiso ordinario, sin tocar el catálogo legal. |
| P-12 | ¿Hasta cuándo puede el colaborador registrar una emergencia tardía? | 30 días después del hecho; después, solo HR o ADMIN, con nota. |
| P-13 | En una empresa con un solo administrador, ¿quién resuelve las solicitudes que él registra o las suyas propias? | Permitir que el único administrador resuelva, pero con la etiqueta "Resuelta por quien la registró" en la bitácora. |
| P-14 | ¿A partir de cuántas horas sin resolver se avisa a HR y ADMIN? | 24 horas; para emergencias, 2 horas. |
| P-15 | ¿Las solicitudes pendientes deben bloquear el cierre de la nómina? | No: solo un aviso en el cierre (CA-12.5). |
| P-16 | ¿Esperar al centro de notificaciones de la 3B o que esta feature lo construya junto con la #25? | Construirlo una sola vez, junto con la #25, como lista de avisos por usuario, y no duplicarlo. Que el architect decida el orden. |
| P-17 | ¿Cuánto tiempo se conservan los justificantes médicos y las notas de salud? | El mismo plazo que se fije para los demás datos de salud. Consultarlo con el abogado (Ley 172-13) y mientras tanto no borrar. |
| P-18 | Las incapacidades médicas (licencia médica con subsidio de la Seguridad Social) no figuran en el aprendizaje legal. ¿Se tratan aquí como permiso ordinario con justificante de salud, o en una spec aparte? | Aquí, como permiso ordinario con justificante de salud y sin cálculo de subsidio; una spec aparte para el subsidio. |
| P-19 | ¿El supervisor puede aprobar un permiso de salud sin ver el justificante, o lo aprueba siempre HR? | El supervisor aprueba el tiempo sin ver el contenido; HR valida el documento cuando llegue (CA-16.1). |
| P-20 | ¿Se valida con un abogado colegiado y con el PDF del CT el catálogo de §2 (R-L-1 a R-L-16) antes de implementar? | Sí, como compuerta previa al ADR: los artículos vienen de un cuaderno con IA. |
| P-21 | ¿Las licencias de lactancia (3 descansos diarios durante 12 meses) se registran una sola vez como licencia recurrente, o una solicitud por día? | Una sola licencia recurrente con las franjas de cada día, aprobada una vez por HR. |

---

Spec lista para aprobación del dueño.


## Decisión del dueño 2026-12-09: rediseño de la emergencia (prevalece sobre las historias y CA de emergencia anteriores)
Las emergencias no tienen aviso previo. La emergencia es un **aviso**, no una solicitud.
1. **Qué registra el colaborador:** «Tuve una emergencia», con fecha, horas o días afectados y una nota breve. No aplica ninguna regla de anticipación.
2. **Efecto inmediato, sin esperar aprobación:**
   - Se suprime la alerta de ausencia (#25) de ese tramo.
   - El supervisor ve «Emergencia avisada», no «Ausente».
   - La disciplina del ADR 035 no cuenta ese tramo como falta mientras esté sin revisar.
3. **Registro por terceros:** si el colaborador está incapacitado, el supervisor o Gestión Humana registran el aviso en su nombre. Queda en la bitácora quién lo registró y por qué.
4. **Plazos legales:**
   - Aviso dentro de las 24 h del hecho: cumple el Art. 58.
   - Aviso posterior: se registra igual y se pide la explicación de fuerza mayor (Art. 8 del Reglamento 258-93).
   - Nunca se rechaza por llegar tarde. Se mantiene P-12: hasta 30 días lo registra el colaborador; después, solo HR o ADMIN.
5. **Justificante:** se puede adjuntar después, sin plazo legal.
6. **Revisión posterior de Gestión Humana:**
   - Confirma la justificación y decide si el tiempo es con o sin salario (P-3).
   - Un aviso sin revisar no genera descuentos ni sanciones.
   - Un rechazo no tiene efecto automático: queda como información para Gestión Humana.
7. **P-14 resuelta:** un aviso de emergencia sin revisar se recuerda a HR y ADMIN a las **24 h**, igual que las demás solicitudes. Se descarta el umbral de 2 h.
