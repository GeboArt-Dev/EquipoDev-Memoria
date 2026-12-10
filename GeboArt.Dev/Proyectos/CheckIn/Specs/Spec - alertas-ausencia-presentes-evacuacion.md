---
tipo: spec
proyecto: CheckIn
estado: aprobada
fecha: 2026-12-09
autor: product-owner
backlog: "#25"
tags: [CheckIn, spec]
---
# Spec - Alertas de ausencia en tiempo real, presentes en vivo y pase de lista de evacuación

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Backlog: [[GeboArt.Dev/Proyectos/CheckIn/Pendientes|Pendientes]] (#25; relacionadas #14, #19, #24, #33) · Antecedentes: [[003-turnos|ADR 003]] · [[004-aprobacion-marcajes|ADR 004]] · [[005-turnos-fase-2|ADR 005]] · [[007-turnos-recurrencia|ADR 007]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica|ADR 021 (cortes diarios)]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020 (§2.5 no penalización)]] · [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-3-multiempresa-notificaciones-novedades-contratos-sucursales|Spec Etapa 3 (3B notificaciones)]]

**Estado: aprobada por el dueño (2026-12-10).** Esta spec define el qué y el porqué; la tecnología, el modelo de datos y la forma de actualizar en vivo los decide el architect en el ADR.

---

## 0. Diagnóstico del estado actual (memoria y código, 2026-12-09)

| # | Hallazgo | Certeza | Implicación para esta feature |
|---|---|---|---|
| D-1 | El turno efectivo de un día se resuelve con precedencia: excepción puntual publicada (`PublishedShift`, incluido `isFreeDay = true` = libre) > horario base proyectado por contrato > sin turno (ADR 007). Lo que cuenta para asistencia es lo **publicado** (ADR 005). | [Seguro] | "Colaborador esperado" se define sobre el turno efectivo publicado, nunca sobre el borrador. |
| D-2 | El turno pertenece a su fecha local de inicio; si `endTime <= startTime` cruza medianoche (ADR 003 §2.2). Zona RD UTC-4 fija. | [Seguro] | Turno nocturno: la alerta se dispara respecto de `inicio`, aunque ocurra el día anterior al fin. |
| D-3 | El estado de asistencia se calcula al leer; ADR 003 decidió **sin refresco automático** ("no se refrescan solos, sin sondeo"). | [Seguro] | "En tiempo real" es un requisito nuevo; el architect decide cómo cumplir los umbrales de §6. |
| D-4 | Ya existen "Presentes ahora" y "En vivo" en el Dashboard (`deriveWorkStatus`), que excluyen marcajes `REJECTED` (ADR 004). | [Seguro] | La vista de presentes debe coincidir con esa definición o sustituirla; no dos cifras distintas. |
| D-5 | `Punch.status`: `APPROVED`, `PENDING` (fuera de geocerca o fallo facial), `REJECTED`. `Punch.branchId` es la sucursal del marcaje; `Employee.branchId` es la sucursal del colaborador. `ShiftAssignment`/`PublishedShift` **no** guardan sucursal: el turno sigue a la sucursal actual del colaborador (ADR 003). | [Seguro] | Hay que distinguir "sucursal donde se le espera" (la del colaborador) de "sucursal donde está" (la del marcaje). |
| D-6 | `Employee.fieldWorker = true` significa "GPS sin geocerca" (personal de campo). | [Seguro] | Personal de campo no está físicamente en la sucursal aunque haya marcado. |
| D-7 | `Punch.deferred` y `clientId` ya existen: el móvil (`/marcar`) puede marcar sin internet y sincronizar después con la hora del dispositivo (`occurredAt`). El quiosco offline es la feature #24, en spec. | [Seguro] | Una marca hecha a tiempo puede llegar tarde al servidor y generar una falsa alerta. |
| D-8 | `Request` con `type` `LEAVE`/`VACATION` y `status` `PENDING`/`APPROVED`/`REJECTED`, con `startDate`/`endDate`. | [Seguro] en esquema; [Probable] que todavía no haya flujo completo de solicitud (backlog #29). | Permiso o vacaciones aprobados cubren el turno; pendientes no. |
| D-9 | `Holiday` existe por empresa y fecha; en Turnos es **solo informativo** (ADR 005 §2.1.6): no quita turnos. | [Seguro] | El feriado no suprime por sí solo un turno publicado (ver P-4). |
| D-10 | Roles: `SUPER_ADMIN`, `ADMIN`, `HR`, `SUPERVISOR`, `EMPLOYEE`. El supervisor tiene **un** `branchId` (alcance). No existe un rol "encargado" distinto. ADR 004 corrigió que un supervisor sin sucursal veía toda la empresa (debe ver vacío). | [Seguro] | "Supervisor o encargado" = `SUPERVISOR` de la sucursal, salvo que el dueño decida otra cosa (P-2). |
| D-11 | El centro de notificaciones del panel mostraba un arreglo fijo de ejemplo; la versión real es parte de la 3B (Spec Etapa 3). No hay tabla de notificaciones en el esquema. | [Seguro] a 2026-11-10; [Probable] que siga igual hoy. | El aviso "dentro de la app" exige un lugar real donde verlo: depende de la 3B o de un buzón propio de esta feature (P-15). |
| D-12 | El corte diario (ADR 021) ya cuenta programados, asistidos, tardanzas y ausencias al **cierre** del día, por correo. | [Seguro] | Esta feature cubre lo que el corte no: **durante** el día. Las cifras deben ser coherentes con el corte. |
| D-13 | ADR 035 ya detecta tardanzas e inasistencias para que Gestión Humana emita, a mano, amonestaciones (Art. 42). Hay un backlog aparte de "alertas por faltas y tardanzas repetidas para Gestión Humana". | [Seguro] | Esta feature **no** es la de reincidencia ni alimenta sanciones: es operativa, del mismo día. |
| D-14 | Decisión vigente de no penalización (ADR 020 §2.5, I-NP-1..7): prohibido calcular, sugerir o aplicar descuentos o multiplicadores por tardanzas o faltas; la falta sin justificar es "0 horas laboradas" (Arts. 192, 196, 211). | [Seguro] | Invariante de esta spec (§3). |

---

## 1. Problema y valor de negocio

**Problema.** Hoy el supervisor se entera de que alguien no llegó cuando nota el puesto vacío, o al leer el corte diario de la noche (D-12): demasiado tarde para cubrir el turno. Tampoco tiene una lista fiable de quién está dentro de la sucursal en este momento, y en una emergencia (incendio, sismo, amenaza) no hay forma de comprobar que todos los que entraron salieron. `[Seguro]` por D-3 y D-12.

**Beneficiarios.** Supervisores de sucursal (cubrir puestos el mismo día), ADMIN y Gestión Humana (visión de la operación), colaboradores (seguridad en emergencias) y la empresa (continuidad del servicio y evidencia de diligencia en seguridad).

**Valor de negocio.**
- `[Probable]` En retail, farmacias y gastronomía (perfil de clientes de CheckIn), un puesto descubierto sin aviso cuesta ventas y atención; avisar a los X minutos permite llamar al colaborador o reasignar a otro antes de que se note.
- `[Probable]` El pase de lista de evacuación es un argumento de venta diferencial frente a relojes biométricos que solo registran horas.
- `[Especulando]` Un registro fechado del pase de lista puede servir como evidencia de diligencia del empleador en inspecciones de seguridad laboral; requiere confirmación legal (P-17).

---

## 2. Glosario de negocio

| Término | Definición propuesta |
|---|---|
| **Turno efectivo** | El turno del colaborador en una fecha según D-1 (publicado). `isFreeDay = true` o sin turno = no trabaja ese día. |
| **Colaborador esperado** | Activo, con periodo de servicio vigente en la fecha, con turno efectivo que **empieza** en la ventana evaluada y **sin** permiso o vacaciones **aprobados** que cubran el inicio del turno. |
| **Umbral X** | Minutos después del inicio del turno a los que se evalúa si el colaborador marcó entrada. Configurable (HU-2). |
| **Sin entrada** | Colaborador esperado que, al llegar a `inicio + X`, no tiene ninguna entrada (`CLOCK_IN`) no rechazada asociada a ese turno. |
| **Alerta de ausencia** | Aviso informativo al responsable de la sucursal con la lista de colaboradores "sin entrada" de un mismo instante de evaluación. **No es una falta registrada ni un dato de nómina.** |
| **Presente** | Colaborador cuya última marca de jornada no rechazada en las últimas horas es una entrada sin salida posterior. Se cuenta en la sucursal del **marcaje** de esa entrada. Si la última marca es inicio de descanso, se muestra como "En descanso" (presente, posiblemente fuera del edificio). |
| **Salida no registrada (presente fantasma)** | Presente cuya entrada superó el límite de P-7 sin salida. Deja de contar como presente y pasa a una lista aparte. |
| **Pase de lista de evacuación** | Evento iniciado por una persona autorizada en una sucursal, que congela la lista de presentes de ese momento para marcar a cada persona en el punto de reunión. |

---

## 3. Invariante de no penalización (obligatorio, verificable por QA y CR)

- **I-AL-1.** Ninguna alerta, estado "sin entrada", "salida no registrada" o resultado de un pase de lista crea, modifica ni propone: marcajes, ajustes de nómina, descuentos, solicitudes, amonestaciones (`DisciplinaryNotice`), Novedades ni cambios de estado laboral.
- **I-AL-2.** La alerta no se usa como prueba de falta: la inasistencia, si la hay, la siguen determinando los marcajes y turnos como hoy (corte diario, nómina, ADR 035). Una alerta resuelta o no resuelta no cambia ningún cálculo.
- **I-AL-3.** Los textos de la interfaz y de los avisos no contienen palabras de sanción ("falta", "penalización", "descuento", "sanción", "amonestación"). Se usa "sin marcar entrada", "no ha llegado", "salida no registrada".
- **I-AL-4.** El supervisor no puede marcar "salida" por el colaborador desde estas vistas; cualquier corrección de marcajes sigue los flujos existentes (registro por supervisor y aprobación, ADR 004) con su auditoría.
- **Criterio verificable:** tras ejecutar la suite de QA de esta feature sobre una empresa de prueba, el conteo de filas nuevas en `PayrollAdjustment`, `DisciplinaryNotice`, `TerminationNovedad`, `Request` y `Punch` atribuibles a esta feature es **0**.

---

## 4. Roles y privacidad

| Acción | SUPERVISOR | ADMIN | HR | SUPER_ADMIN | EMPLOYEE |
|---|---|---|---|---|---|
| Recibir alertas de ausencia | Solo de su sucursal | Todas las sucursales de su empresa, si se suscribe o si no hay supervisor (P-3) | Igual que ADMIN | No (salvo que opere dentro de una empresa) | No (los avisos al colaborador son #14) |
| Ver presentes en vivo | Solo su sucursal | Todas las de su empresa | Todas las de su empresa | Solo dentro de la empresa seleccionada | No |
| Configurar umbral X | No | Sí | Sí | Sí | No |
| Iniciar pase de lista | Su sucursal | Cualquier sucursal de su empresa | Cualquier sucursal de su empresa | No | No (P-9) |
| Marcar personas en el pase | Su sucursal | Sí | Sí | No | No |
| Consultar registros de pases cerrados | Su sucursal | Sí | Sí | No | No |

Reglas de privacidad:
- **PR-1.** Un supervisor solo ve colaboradores, alertas, presentes y pases de **su** sucursal. Un supervisor sin sucursal asignada ve un estado vacío ("No tienes una sucursal asignada"), nunca datos de la empresa (coherente con el hallazgo de seguridad de ADR 004).
- **PR-2.** Ningún usuario ve datos de otra empresa (aislamiento multi-empresa vigente).
- **PR-3.** Las vistas muestran solo lo necesario: nombre, foto de perfil si ya existe, puesto, hora de entrada y sucursal del marcaje. **No** se muestran selfies de marcaje, ubicación GPS, distancia, datos de salud ni el motivo de un permiso (solo "Permiso aprobado" o "Vacaciones").
- **PR-4.** Si un colaborador de la sucursal A marca en la sucursal B, el supervisor de A ve "Marcó en otra sucursal: B" y la hora; el supervisor de B lo ve como presente en B. Ninguno ve el resto de la plantilla de la otra sucursal.
- **PR-5.** La vista en pantalla compartida (HU-8) muestra menos datos que la del móvil (P-8) y solo funciona en dispositivos de la empresa registrados para esa sucursal.
- **PR-6.** Toda consulta de un pase de lista y toda acción sobre alertas o pases queda en la bitácora con usuario, fecha y hora.

---

## 5. Destinatarios y canales de las alertas

| Canal | Alcance en esta iteración | Prioridad |
|---|---|---|
| **Dentro de la app (panel admin, escritorio y móvil)**: indicador con contador en la barra superior + lista de alertas del día + acceso directo a la vista de presentes de la sucursal | Incluido | Must |
| Push del navegador o de la PWA | Dependencia de #14 (Notificaciones multicanal) | Could |
| WhatsApp | Dependencia de #14 | Could |
| Correo | Dependencia de #14 (el corte diario por correo de ADR 021 no cambia) | Could |
| SMS | Fuera de alcance | Won't |

- Destinatario principal: los usuarios `SUPERVISOR` activos con `branchId` = sucursal del colaborador esperado.
- Si la sucursal no tiene supervisor activo: los `ADMIN` y `HR` activos de la empresa (recomendación de P-3).
- Esta feature **no** avisa al colaborador ausente; recordarle que marque es parte de #14.

---

## 6. Historias de usuario, criterios de aceptación y prioridad

### Bloque A — Alertas de ausencia

#### HU-1 · Detectar a los colaboradores esperados sin entrada a los X minutos (Must)
Como supervisor de sucursal, quiero saber a los X minutos del inicio de cada turno quién no ha marcado entrada, para cubrir el puesto ese mismo día.

- **CA-1.1 (caso base)** Dado X = 15 y un colaborador de la sucursal A con turno publicado 08:00-16:00 hoy y sin marcas, cuando son las 08:15, entonces el supervisor de A recibe una alerta que lo incluye con nombre, puesto, hora de inicio "08:00 a. m." y el texto "Sin marcar entrada".
- **CA-1.2 (tiempo)** La alerta está visible en la app como máximo **2 minutos** después de `inicio + X` (medido en staging sobre 20 turnos).
- **CA-1.3 (agrupación)** Dado 4 colaboradores de la sucursal A con turnos que empiezan a las 08:00, cuando 3 no marcan, entonces se genera **una** alerta con 3 personas, no 3 alertas.
- **CA-1.4 (marcó a tiempo)** Dado un colaborador que marcó entrada a las 07:58 (`APPROVED`), entonces no aparece en ninguna alerta.
- **CA-1.5 (llegó después de la alerta)** Dado un colaborador incluido en una alerta, cuando marca entrada a las 08:40, entonces en ≤ 2 minutos la alerta lo muestra como "Llegó 08:40 a. m." y deja de contarlo como pendiente; no se genera un aviso nuevo.
- **CA-1.6 (una sola vez)** Un mismo turno de un mismo colaborador genera como máximo **1** inclusión en alertas, aunque la evaluación se repita.
- **Casos límite:**

| Caso | Dado / Cuando | Entonces |
|---|---|---|
| **Permiso o vacaciones aprobados** | `Request` `LEAVE` o `VACATION` en `APPROVED` cuyo rango cubre el inicio del turno | No se le alerta. En la vista de presentes de la sucursal figura en "No esperados hoy: Permiso" o "Vacaciones", sin motivo. |
| Permiso **pendiente** de aprobar | `Request` en `PENDING` que cubre el inicio | Se le alerta con la etiqueta "Solicitud de permiso pendiente" (P-5). |
| Permiso que cubre solo parte del día | Permiso aprobado que termina antes del inicio del turno | Se le alerta normalmente. |
| **Día libre** | Turno efectivo con `isFreeDay = true`, o día no incluido en el horario base, o sin turno | No se le alerta. Si aun así marca entrada, aparece como presente con la etiqueta "Sin turno hoy". |
| **Feriado** | Fecha registrada en `Holiday` | Según P-4 (recomendación: se alerta solo si el turno fue asignado o publicado expresamente para ese día; no se alerta por turnos que solo vienen proyectados del horario base). |
| **Turno nocturno** que cruza medianoche | Turno 22:00 de hoy a 06:00 de mañana, X = 15 | La evaluación ocurre a las 22:15 de hoy; la entrada marcada a las 21:55 de hoy cuenta. Un turno 22:00-06:00 del día anterior no genera alerta a las 00:15. |
| **Personal de campo** (`fieldWorker`) | Colaborador de campo de la sucursal A sin marcas a `inicio + X` | Se le alerta igual (debe marcar entrada desde donde esté), con la etiqueta "Personal de campo" (P-6). |
| **Marca pendiente de aprobación** | Entrada `PENDING` (fuera de geocerca o fallo facial) antes de `inicio + X` | **No** se le alerta; en la vista figura "Entrada pendiente de aprobación". |
| Marca **rechazada** | Única entrada del turno en `REJECTED` | Se le alerta como "Sin marcar entrada" (el rechazo excluye la marca, como en ADR 004). |
| **Varias sucursales** | Colaborador de A marca entrada en B a las 07:59 | No se alerta a A como ausencia; A ve "Marcó en otra sucursal: B". |
| Cambio de sucursal del colaborador | El colaborador pasó de A a B antes del inicio del turno | La alerta va al supervisor de B (sucursal actual, D-5). |
| **Marca offline** (móvil hoy; quiosco si existe #24) | Entrada con `occurredAt` 07:58 que llega al servidor a las 08:30 (`deferred`) | Si la alerta ya salió, en ≤ 2 minutos tras la sincronización el colaborador pasa a "Marcó 07:58 a. m. (registrada sin conexión)" y se retira de los pendientes. Nunca se borra la alerta: queda el historial. |
| Quiosco sin conexión conocido | Existe #19 o #24 y el quiosco de la sucursal está sin conexión en `inicio + X` | La alerta muestra el aviso "El quiosco de la sucursal está sin conexión desde HH:MM; puede haber marcas sin enviar". Si no existen #19/#24, no se muestra (dependencia). |
| Turno cambiado después de empezar | El turno se cambia o se quita después de `inicio + X` | La alerta ya emitida conserva lo que se vio y muestra "Turno modificado después del aviso". |
| Colaborador dado de baja | Novedad de terminación con fecha efectiva ≤ hoy | No se le alerta (sin periodo de servicio vigente). |
| Sucursal desactivada | `Branch.active = false` | No se generan alertas para esa sucursal. |
| Turno que empezó antes de activar la feature o antes de un umbral cambiado | El umbral se cambia a las 08:10 de 15 a 5 | Los turnos ya iniciados conservan el umbral vigente al inicio del turno (mismo criterio que la tolerancia, ADR 003 §2.3). |

#### HU-2 · Configurar el umbral X (Must; anulación por sucursal: Could)
Como ADMIN o HR, quiero fijar a cuántos minutos del inicio del turno se avisa, para adaptarlo a mi operación.

- **CA-2.1** Dado ADMIN en la configuración de la empresa, cuando guarda X = 20, entonces los turnos que empiezan después de guardar se evalúan a los 20 minutos y queda una entrada en la bitácora con valor anterior y nuevo.
- **CA-2.2** El valor acepta enteros en el rango de P-1 (recomendación: 5 a 120); fuera de rango muestra el error "Indica un valor entre 5 y 120 minutos" y no guarda.
- **CA-2.3** Dado un valor por defecto (P-1, recomendación 15), cuando la empresa no lo ha cambiado, entonces se usa ese valor.
- **CA-2.4** ADMIN o HR pueden **apagar** las alertas de ausencia para la empresa; con ellas apagadas, no se genera ninguna alerta y la vista de presentes sigue funcionando.
- **CA-2.5 (Could)** Una sucursal puede tener un X propio que prevalece sobre el de la empresa.
- **CA-2.6** Un SUPERVISOR no ve ni puede enviar el formulario de configuración (respuesta "Sin permiso" si lo intenta directamente).

#### HU-3 · Recibir y consultar las alertas dentro de la app (Must)
Como supervisor, quiero ver las alertas en el panel, en el móvil y en el escritorio, para actuar sin depender de otro canal.

- **CA-3.1** La barra superior muestra un contador de personas "sin marcar entrada" pendientes de hoy en el alcance del usuario; al pulsarlo se abre la lista de alertas del día, de la más reciente a la más antigua.
- **CA-3.2** Cada alerta muestra: sucursal, hora de evaluación, personas incluidas y el estado de cada una (Sin marcar entrada / Llegó HH:MM / Marcó en otra sucursal / Atendida).
- **CA-3.3** Una alerta es "leída" para el usuario que la abre; marcar como leída no cambia nada para los demás destinatarios.
- **CA-3.4** El contador coincide con la lista para el mismo usuario y momento (0 diferencias en QA).
- **CA-3.5** La vista funciona en un móvil de 360 px de ancho sin desplazamiento horizontal.
- **CA-3.6** Un supervisor de A nunca ve alertas de B (PR-1), verificado con 2 sucursales y 2 supervisores.

#### HU-4 · Registrar qué se hizo con cada persona (Should)
Como supervisor, quiero anotar qué hice con cada persona de la alerta, para que quede constancia de cómo se cubrió el puesto.

- **CA-4.1** Para cada persona de una alerta puedo elegir una acción del catálogo de P-12 (recomendación: "Contactado, llega tarde", "Puesto cubierto por otro colaborador", "Avisó ausencia", "No se pudo contactar", "No correspondía la alerta") con nota opcional de hasta 300 caracteres.
- **CA-4.2** La acción queda en la bitácora con usuario, fecha y hora; se puede cambiar, y el cambio también queda registrado.
- **CA-4.3** Registrar una acción **no** crea marcajes, solicitudes, ajustes ni amonestaciones (I-AL-1). "Avisó ausencia" no aprueba ningún permiso.
- **CA-4.4** "No correspondía la alerta" pide elegir un motivo ("Tenía día libre", "Tenía permiso", "Turno mal asignado", "Marcó y no se reflejó", "Otro") para medir falsas alertas (§8).

#### HU-5 · Recibir la alerta por canales externos (Could, depende de #14)
Como supervisor, quiero recibir la alerta en mi teléfono aunque no tenga el panel abierto, para enterarme a tiempo.

- **CA-5.1** Cuando #14 esté disponible y el supervisor haya activado un canal externo, la misma alerta se envía por ese canal con el número de personas y un enlace al panel, **sin** nombres en la vista previa de la notificación (P-14).
- **CA-5.2** El envío externo no sustituye al aviso dentro de la app: si el canal falla, la alerta en la app existe igual.
- **CA-5.3** Si #14 no está disponible, esta historia no se entrega y no bloquea la iteración.

#### HU-6 · Escalar alertas no vistas (Could)
Como ADMIN, quiero que si nadie abre una alerta en Y minutos me llegue a mí, para que ningún puesto quede descubierto por un supervisor ausente.

- **CA-6.1** Dado Y (P-13, recomendación 15 minutos), cuando ningún destinatario abre la alerta en Y minutos, entonces la alerta aparece también para ADMIN y HR de la empresa con la etiqueta "Escalada".

### Bloque B — Presentes en vivo

#### HU-7 · Ver quién está dentro de mi sucursal ahora (Must)
Como supervisor, quiero ver en el móvil quién entró y no ha salido, para saber con quién cuento en este momento.

- **CA-7.1** La vista lista los presentes de la sucursal con nombre, puesto, hora de entrada y, si aplica, etiquetas: "En descanso", "Entrada pendiente de aprobación", "Sin turno hoy", "Registrada sin conexión", "De otra sucursal".
- **CA-7.2** Encabezado con 4 cifras del momento: Presentes, Esperados sin entrada, No esperados hoy (permiso, vacaciones, libre), Salidas no registradas.
- **CA-7.3 (en vivo)** Una marca aceptada por el servidor se refleja en la vista abierta en **≤ 60 segundos** sin que el usuario recargue (medido en staging con 20 marcas).
- **CA-7.4** Con 200 colaboradores en la sucursal, la vista carga en **≤ 2 segundos** en staging.
- **CA-7.5** La cifra "Presentes" coincide con "Presentes ahora" del Dashboard para la misma sucursal y momento (D-4); 0 diferencias en QA.
- **CA-7.6** ADMIN y HR pueden cambiar de sucursal con un selector y ver un total de empresa; el SUPERVISOR no tiene selector.
- **Casos límite:**

| Caso | Entonces |
|---|---|
| Entrada `REJECTED` | No cuenta como presente. |
| Entrada `PENDING` | Cuenta como presente con la etiqueta "Entrada pendiente de aprobación" (criterio de seguridad: mejor contarlo que omitirlo). |
| Inicio de descanso sin fin | Presente con "En descanso desde HH:MM". |
| Salida marcada | Deja de ser presente en ≤ 60 s. |
| **Personal de campo** | Se muestra en una sección aparte "Personal de campo con jornada abierta", fuera de la cifra "Presentes en la sucursal" (P-6). |
| **Varias sucursales** | Cuenta en la sucursal del marcaje de la entrada; en la suya aparece como "En otra sucursal: B". |
| **Turno nocturno** | Quien entró a las 22:00 de ayer y no ha salido a las 03:00 sigue presente. |
| **Marca offline** sincronizada tarde | Aparece al sincronizarse con su hora real y la etiqueta "Registrada sin conexión". |

#### HU-8 · Ver los presentes en una pantalla de la sucursal (Should)
Como encargado, quiero mostrar los presentes en una pantalla de la sucursal, para que el equipo y el encargado de turno lo vean de un vistazo.

- **CA-8.1** Modo pantalla de solo lectura, sin acciones, que solo se abre en un dispositivo de la empresa registrado para esa sucursal (PR-5).
- **CA-8.2** Muestra el nivel de detalle de P-8 (recomendación: nombre y primera letra del apellido, puesto y cifra total; sin horas ni etiquetas de aprobación).
- **CA-8.3** Se actualiza con el mismo umbral de CA-7.3 y muestra "Actualizado hace N s"; si pasan más de 3 minutos sin actualizar, muestra "Sin conexión: datos de las HH:MM".

#### HU-9 · Evitar presentes fantasma por salidas olvidadas (Must)
Como supervisor, quiero que quien olvidó marcar la salida no siga contando como presente, para que la lista de presentes y la de evacuación sean fiables.

- **CA-9.1** Dado un colaborador con entrada y sin salida, cuando pasa el límite de P-7 (recomendación: fin del turno + 4 h, el mismo margen con el que ADR 005 asocia salidas; sin turno, 12 h desde la entrada), entonces deja de contar en "Presentes" y pasa a "Salidas no registradas" con la hora de entrada.
- **CA-9.2** Un colaborador en "Salidas no registradas" **no** entra en la lista de un pase de evacuación iniciado después (sí aparece en una sección consultable "Posible salida sin marcar", P-7).
- **CA-9.3** Si vuelve a marcar entrada, la nueva entrada lo hace presente y la anterior sigue en "Salidas no registradas" para su corrección por los flujos existentes.
- **CA-9.4** Esta vista **no** registra salidas automáticas ni manuales (I-AL-4); ofrece un enlace a Asistencia para que el supervisor corrija por el flujo vigente.
- **CA-9.5** El conteo de "Salidas no registradas" de un día coincide con los casos "Falta la salida" que reporta Asistencia para esa fecha (0 diferencias en QA).

### Bloque C — Pase de lista de evacuación

#### HU-10 · Iniciar el pase de lista (Must)
Como supervisor, en una emergencia quiero abrir con un solo toque la lista de quién estaba dentro, para comprobar en el punto de reunión que todos salieron.

- **CA-10.1** Desde la vista de presentes, el botón "Iniciar pase de lista de evacuación" pide confirmación y la elección "Emergencia real" o "Simulacro"; en ≤ 2 toques desde la vista queda abierto.
- **CA-10.2** Al iniciar, la lista se **congela** con los presentes de la sucursal en ese instante (incluidos "En descanso" y "Entrada pendiente de aprobación"; excluidos "Salidas no registradas" y personal de campo, salvo P-6), y se genera en **≤ 5 segundos** con 200 presentes.
- **CA-10.3** Las marcas posteriores al inicio no cambian la lista congelada; una entrada marcada después del inicio aparece en un aviso "Entró después de iniciar el pase: N personas" con opción de añadirlas.
- **CA-10.4** Solo puede haber 1 pase abierto por sucursal; un segundo intento abre el existente.
- **CA-10.5** Queda en la bitácora quién lo inició, cuándo, tipo (real o simulacro) y la lista congelada.

#### HU-11 · Marcar a cada persona en el punto de reunión (Must)
Como supervisor, quiero marcar a cada persona como a salvo o no localizada, para saber en segundos a quién falta buscar.

- **CA-11.1** Cada persona tiene los estados: "Sin confirmar" (inicial), "A salvo", "No localizado", "Salió antes (confirmado)". Cambiar de estado requiere 1 toque y queda con hora y usuario.
- **CA-11.2** Encabezado con el conteo en vivo por estado; "Sin confirmar" y "No localizado" se muestran primero.
- **CA-11.3** Búsqueda por nombre que encuentra a una persona en una lista de 200 en ≤ 1 segundo.
- **CA-11.4** Se puede añadir a una persona de la empresa que no estaba en la lista (entró sin marcar) con el estado "Añadido en el punto de reunión"; no crea ningún marcaje (I-AL-1).
- **CA-11.5** Si 2 usuarios autorizados marcan en el mismo pase, ambos ven los cambios del otro en ≤ 10 segundos; ante 2 cambios a la misma persona gana el último y ambos quedan en el historial.
- **CA-11.6** Con conexión degradada, lo marcado sin red no se pierde y se envía al volver la conexión (Should; P-11).

#### HU-12 · Cerrar el pase y conservar el registro (Must)
Como Gestión Humana, quiero un registro cerrado de cada pase de lista, para tener evidencia de la evacuación o del simulacro.

- **CA-12.1** "Cerrar pase" pide confirmación; si quedan personas "Sin confirmar" o "No localizado", la confirmación muestra cuántas y sus nombres.
- **CA-12.2** El registro cerrado muestra: sucursal, tipo, inicio, cierre, duración, quién lo inició y cerró, y por persona estado final, hora y usuario de cada cambio.
- **CA-12.3** El registro cerrado no se puede editar ni borrar desde la app; se conserva según P-10.
- **CA-12.4** Se puede descargar o imprimir un resumen de 1 página por cada 50 personas (formato a definir por UX).
- **CA-12.5** Un pase abierto más de 12 horas se cierra solo con la marca "Cerrado automáticamente" y sus estados tal como estaban.
- **CA-12.6** El resultado de un pase (incluido "No localizado") no genera ninguna consecuencia laboral ni de nómina (I-AL-1).

#### HU-13 · Historial de simulacros (Could)
Como ADMIN, quiero ver los simulacros por sucursal con su duración, para medir y mejorar la preparación.

- **CA-13.1** Lista de pases por sucursal filtrable por tipo y fechas, con duración desde el inicio hasta que el último "Sin confirmar" cambió de estado.

### Bloque D — Transversal

#### HU-14 · Auditoría y privacidad (Must)
Como dueño, quiero que todo quede registrado y que nadie vea lo que no le corresponde, para cumplir con la Ley 172-13 y con la segregación por sucursal.

- **CA-14.1** Cambio de umbral, encendido o apagado de alertas, acciones sobre alertas, inicio, cambios, cierre y consulta de pases quedan en la bitácora con usuario, fecha, hora y empresa.
- **CA-14.2** Prueba de alcance: con 2 empresas y 2 sucursales por empresa, cada usuario de cada rol solo obtiene los datos de la matriz de §4; 0 fugas en QA, incluido el intento por URL o petición directa.
- **CA-14.3** Ninguna vista de esta feature muestra selfies de marcaje, coordenadas GPS ni motivos de permisos (PR-3).
- **CA-14.4** Se cumple I-AL-1 a I-AL-4 (criterio verificable de §3).

### Resumen MoSCoW

| Historia | Prioridad |
|---|---|
| HU-1 Detectar sin entrada a los X min | Must |
| HU-2 Configurar umbral X (empresa) | Must (por sucursal: Could) |
| HU-3 Alertas dentro de la app | Must |
| HU-4 Registrar la acción tomada | Should |
| HU-5 Canales externos | Could (depende de #14) |
| HU-6 Escalado de alertas no vistas | Could |
| HU-7 Presentes en vivo (móvil) | Must |
| HU-8 Presentes en pantalla de sucursal | Should |
| HU-9 Presentes fantasma | Must |
| HU-10 Iniciar pase de evacuación | Must |
| HU-11 Marcar a salvo / no localizado | Must (sin conexión: Should) |
| HU-12 Cerrar y conservar el registro | Must |
| HU-13 Historial de simulacros | Could |
| HU-14 Auditoría y privacidad | Must |

---

## 7. Fuera de alcance (esta iteración)

- Cualquier penalización, descuento, ajuste de nómina, amonestación o cambio de estado laboral derivado de alertas o pases (I-AL-1).
- Alertas de reincidencia de faltas y tardanzas para Gestión Humana (backlog propio, Art. 42).
- Avisos al colaborador (recordatorio de marcar, turno publicado): #14.
- Implementar push, WhatsApp, correo o SMS; aquí solo se deja la dependencia (HU-5).
- Asignar o sugerir automáticamente un reemplazo para cubrir el puesto; cambio de turnos entre colaboradores (#29).
- Alertas de salida anticipada, de no regreso del descanso o de horas extra no autorizadas (#27, #28).
- Rastreo continuo de ubicación de personas o mapa en vivo; el sistema solo usa las marcas.
- Visitantes, contratistas o clientes en el pase de evacuación (solo personas registradas de la empresa).
- Integración con alarmas, sistemas de incendio o botones de pánico.
- Supervisor regional con varias sucursales y aprobaciones multinivel (#33).
- Telemetría de conexión del quiosco (#19) y marcaje offline del quiosco (#24): se usan si existen, no se construyen aquí.
- Cambios en el corte diario (ADR 021), en la nómina o en ADR 035.

---

## 8. Métricas de éxito

| # | Indicador | Meta | Cómo se mide |
|---|---|---|---|
| M-1 | Alertas emitidas a tiempo | ≥ 99 % visibles ≤ 2 min después de `inicio + X` | Diferencia entre hora de emisión y `inicio + X`, staging y 30 días de producción |
| M-2 | Falsas alertas por día libre, permiso aprobado, feriado no laborable o marca a tiempo | 0 en la suite de QA; ≤ 3 % de las personas alertadas marcadas "No correspondía" en 30 días | Motivos de CA-4.4 |
| M-3 | Alertas atendidas | ≥ 70 % de las personas alertadas con acción registrada en ≤ 30 min, a los 60 días | Acciones de HU-4 |
| M-4 | Puestos cubiertos el mismo día | Línea base en las 2 primeras semanas; `[Especulando]` +20 % de "Puesto cubierto" a los 90 días | Acciones de HU-4 |
| M-5 | Coherencia de presentes | 0 diferencias entre vista de presentes, Dashboard y Asistencia en QA | CA-7.5 y CA-9.5 |
| M-6 | Frescura de la vista | ≥ 95 % de marcas reflejadas ≤ 60 s | CA-7.3 en staging |
| M-7 | Presentes fantasma | `[Especulando]` -30 % de "Salidas no registradas" por semana a los 60 días frente a las 2 primeras semanas | Conteo semanal de HU-9 |
| M-8 | Simulacro de evacuación | En un piloto con ≥ 30 presentes, 100 % de la lista con estado distinto de "Sin confirmar" en ≤ 10 min | Registro de HU-12 |
| M-9 | Adopción | ≥ 60 % de los supervisores de empresas piloto abren la vista de presentes al menos 3 días por semana a los 30 días | Bitácora de accesos |
| M-10 | No penalización | 0 registros de nómina, disciplina, Novedades, solicitudes o marcajes creados por esta feature | Auditoría de CR y QA (§3) |

---

## 9. Dependencias

- **3B (notificaciones reales del panel)** o un buzón propio de esta feature para HU-3 (P-15). `[Probable]` hoy el centro de notificaciones es de ejemplo (D-11).
- **#14** para HU-5. **#24** y **#19** mejoran los casos offline (HU-1, HU-7) pero no bloquean.
- **#29** (solicitudes de permisos y vacaciones): sin flujo de solicitudes, la exclusión por permiso depende de que existan `Request` aprobados cargados por otra vía (P-5).

---

## 10. Preguntas abiertas para el dueño (con recomendación)

| # | Pregunta | Recomendación del PO |
|---|---|---|
| P-1 | Valor por defecto y rango de X. ¿Debe ser mayor o igual a la tolerancia de tardanza (hoy 10 min por defecto)? | 15 min por defecto, rango 5-120, y avisar (sin bloquear) si X es menor que la tolerancia. |
| P-2 | ¿"Supervisor o encargado" es el rol `SUPERVISOR` actual, o hace falta un rol o designación nueva (p. ej., encargado de turno sin acceso al panel)? | Usar `SUPERVISOR` en esta iteración; una designación "encargado de turno" se evalúa con #33. |
| P-3 | Si una sucursal no tiene supervisor activo, ¿a quién va la alerta? | A ADMIN y HR de la empresa. Además, ADMIN y HR pueden suscribirse a sucursales concretas. |
| P-4 | Feriados: ¿se alerta por turnos de un feriado? | Alertar solo si el turno de ese día fue asignado o publicado expresamente; no alertar por turnos proyectados solo desde el horario base en un feriado. Requiere confirmar que la operación no da por hecho que el horario base trabaja feriados. |
| P-5 | ¿Una solicitud de permiso **pendiente** excluye de la alerta? ¿Y mientras no exista el flujo #29? | No excluye; se alerta con la etiqueta "Solicitud de permiso pendiente". Solo `APPROVED` excluye. Sin #29, se excluye a quien tenga un `Request` aprobado registrado por HR. |
| P-6 | Personal de campo: ¿se le alerta, cuenta como presente en la sucursal y entra al pase de evacuación? | Alertar sí; presentes en una sección aparte; excluido del pase por defecto, con opción de añadirlo a mano. |
| P-7 | Límite para considerar "salida no registrada": ¿fin de turno + 4 h y 12 h sin turno? | Sí, por coherencia con la ventana de salida de ADR 005. Mostrar a estas personas en una sección consultable del pase, sin incluirlas en la lista. |
| P-8 | Pantalla compartida: ¿qué datos se muestran? | Nombre y primera letra del apellido, puesto y total; sin horas, etiquetas ni fotos. Solo en dispositivos de la empresa registrados para la sucursal. |
| P-9 | ¿Quién puede iniciar un pase de evacuación? ¿Debería poder hacerlo una brigadista que no tiene acceso al panel? | SUPERVISOR de la sucursal, ADMIN y HR. Las brigadas se evalúan después, con un permiso específico. |
| P-10 | ¿Cuánto tiempo se conservan los registros de pases y de alertas? | Pases: mismo plazo que la bitácora (no se borran). Alertas y acciones: 12 meses. Confirmar con abogado por Ley 172-13. |
| P-11 | ¿El pase debe funcionar sin conexión en el punto de reunión? | Sí, como Should: la lista abierta se puede seguir marcando sin red y se sincroniza al volver. |
| P-12 | Catálogo de acciones de HU-4 | El propuesto en CA-4.1; ninguna acción con efecto laboral. |
| P-13 | Escalado (HU-6): ¿se quiere y con qué Y? | Sí, como Could, con Y = 15 min, destino ADMIN y HR. |
| P-14 | En canales externos (#14), ¿se permiten nombres de colaboradores en la vista previa? | No: solo número de personas y enlace; los nombres se ven al entrar autenticado. |
| P-15 | Orden con la 3B: ¿esperar al centro de notificaciones real o que esta feature traiga su propia lista de alertas? | Que esta feature traiga su lista de alertas del día (HU-3) y la integre en el centro de notificaciones cuando exista la 3B, para no bloquearla. |
| P-16 | Orden con #24 (quiosco offline): ¿se implementa antes, después o en paralelo? | En paralelo; los criterios offline de esta spec funcionan con el `deferred` del móvil y se amplían al quiosco cuando llegue #24. |
| P-17 | ¿Se valida con el abogado que la vista de presentes y el registro de evacuación están cubiertos por el consentimiento de datos actual (Ley 172-13) y si el registro sirve como evidencia de seguridad laboral? | Sí; enviar un resumen de datos y finalidades junto con la revisión pendiente del texto de consentimiento. |
| P-18 | ¿Las alertas se evalúan también para el inicio de turnos partidos o la vuelta del descanso? | No en esta iteración: solo el inicio del turno. |

---

**Aprobada por el dueño el 2026-12-10**, con todas las recomendaciones del product-owner en las preguntas abiertas.
