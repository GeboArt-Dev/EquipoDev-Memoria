---
tipo: spec
proyecto: CheckIn
etapa: 3
subetapas: [3A, 3B]
estado: aprobado
fecha: 2026-11-10
aprobacion: dueño, 2026-11-10
tags: [checkin, spec, etapa-3]
---

# Spec — Etapa 3: Multi-empresa, Notificaciones, Novedades de terminación con contratos versionados y Desactivación de sucursales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn (índice)]] · Hoja de ruta: [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Hoja-de-Ruta-11-Requerimientos-Dueno|Hoja de Ruta — 11 Requerimientos]] · Decisiones: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Baja solo por Novedad (y ampliación: los contratos no se reabren)]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - desactivacion-sucursales-y-limites-por-plan|Desactivación de sucursales y límites por plan]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|Spec Etapa 2]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|CR Etapa 2]] · [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/docs/adr/007-turnos-recurrencia|ADR 007]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]]

> Esta Spec define el qué y el porqué. El modelo de datos, las migraciones y los contratos técnicos los define el ADR del architect.
>
> **Estado:** aprobada por el dueño el 2026-11-10. Se divide en **3A** (se implementa primero) y **3B** (ver la sección 9). Cada sub-etapa tiene su propio ADR, QA y CR.

---

## 1. Objetivo

- **Problema.** Hoy faltan o fallan varias cosas:
  - un usuario solo puede administrar una empresa;
  - el centro de notificaciones muestra datos de ejemplo;
  - un colaborador se da de baja con un interruptor que no deja causa legal;
  - el horario base es único, y cambiarlo o cerrarlo reescribe los reportes históricos (limitación R3-I2, R4-I1 y R5-M1 del CR de la Etapa 2) `[Seguro]`;
  - una sucursal cerrada no se puede retirar `[Seguro]`.
- **Beneficiarios.**
  - Dueños y contadores que administran varias razones sociales.
  - RRHH, que necesita bajas trazables y alineadas con la Ley 16-92.
  - Supervisores y administradores, que necesitan un historial de asistencia que no cambie.

## 2. Contexto verificado

- `[Seguro]` ADR 007: `Employee` guarda un solo `shiftTemplateId`, `scheduleStartDate` y `contractEndDate`, sin historial. El ADR descartó una tabla de contratos (alternativa C).
- `[Seguro]` Etapa 2: la baja pasa por un helper compartido de desactivación. Lo usan `setEmployeeActive`, la baja lógica de `deleteEmployee` y `quickSave`.
- `[Seguro]` Etapa 2: `deleteBranch` bloquea el borrado si hay historial. `Branch` no tiene campo de estado.
- `[Seguro]` Hoja de ruta: `User` tiene un único `companyId`, el ícono Store es estático y las notificaciones son un arreglo fijo.

---

## 3. Glosario de negocio (confirmado)

| Término | Definición |
|---|---|
| **Periodo de servicio** | Tramo continuo de la relación laboral, desde la fecha de ingreso hasta la fecha efectiva de la Novedad de terminación. Existe **siempre**, haya contrato o no. Define la antigüedad. |
| **Contrato** | Registro formal dentro de un periodo de servicio. Tiene modalidad (tiempo indefinido, tiempo determinado, obra o servicio determinado), vigencia y Novedad de cierre. Es obligatorio u opcional según la empresa. |
| **Horario base** | La plantilla de turno recurrente (antes "el contrato" del ADR 007). Es **versionada**: cada cambio cierra el tramo vigente y abre uno nuevo. Es independiente del contrato. |
| **Novedad de terminación** | Evento que cierra el periodo de servicio, y el contrato vigente si existe. Registra causa legal, fecha efectiva, nota y usuario, y queda auditada. Solo se puede **anular** (HU-3.20); no se edita en lo esencial. |
| **Anulación** | Deja la Novedad sin efecto como si nunca hubiera existido. **No es una reapertura**: el contrato y el periodo vuelven al estado anterior a la Novedad. |
| **Reingreso** | Nuevo periodo de servicio (con contrato nuevo si aplica) para un colaborador con todos sus periodos cerrados. La antigüedad empieza de cero. |

---

## 4. Historias de usuario

### Bloque A — Novedades de terminación y contratos versionados · **Sub-etapa 3A**

#### HU-3.1 Configurar si la empresa usa contratos · **Must** · 3A
Como ADMIN, quiero indicar si el vínculo Colaborador↔Contrato es obligatorio u opcional, para que el sistema funcione aunque la empresa no haga contratos.

- **CA-3.1.1** Dado un ADMIN en Configuración, cuando elige "Obligatorio" u "Opcional" y guarda con una nota de 5 a 500 caracteres, entonces el modo queda guardado y se audita con el valor anterior, el nuevo y la nota.
- **CA-3.1.2** Dada la migración, cuando se aplica, entonces todas las empresas existentes quedan en modo **"Opcional"**. Las empresas nuevas también nacen en "Opcional".
- **CA-3.1.3** Dado el modo "Obligatorio", cuando alguien intenta crear o reingresar un colaborador sin contrato, entonces se rechaza con "Esta empresa exige contrato" y no se crea ningún registro.
- **CA-3.1.4** Dado el modo "Opcional", cuando se crea un colaborador sin contrato, entonces queda activo con un periodo de servicio abierto, y su ficha muestra "Sin contrato".
- **CA-3.1.5** Dado el cambio de "Opcional" a "Obligatorio" con N ≥ 1 colaboradores activos sin contrato vigente, cuando el ADMIN guarda, entonces:
  - se muestra la advertencia con la lista de los N colaboradores;
  - el cambio se guarda tras la confirmación, **sin bloquear y sin crear contratos automáticos**;
  - esos N siguen activos, con la alerta "Sin contrato (la empresa exige contrato)" en la ficha y un filtro "Sin contrato" en la tabla.
- **CA-3.1.6** Dado el cambio de "Obligatorio" a "Opcional", cuando se guarda, entonces los contratos existentes no cambian.
- **CA-3.1.7** Dado un rol distinto de ADMIN, cuando intenta cambiar el modo, entonces recibe "Sin permiso".

#### HU-3.2 Historial de contratos y horarios base sin reescribir el pasado · **Must** · 3A
Como RRHH, quiero varios periodos de servicio, contratos y tramos de horario base por colaborador, sin solapes, para que ningún cambio altere los reportes de fechas anteriores.

- **CA-3.2.1** Dado un colaborador, cuando se intenta crear un periodo, contrato o tramo de horario base que se solapa en 1 día o más con otro del mismo tipo, entonces se rechaza con "Las fechas se solapan con <tipo> del dd/mm/aaaa al dd/mm/aaaa".
- **CA-3.2.2** Dado un horario base vigente desde F1, cuando se asigna otra plantilla desde F2 > F1, entonces el tramo anterior se cierra en F2 − 1 y se abre uno nuevo desde F2. Los reportes de asistencia, puntualidad y tardanzas de cualquier fecha < F2 no cambian (0 diferencias en la prueba de regresión).
- **CA-3.2.3** Dado un contrato o tramo cerrado, cuando alguien intenta extender su fin, marcarlo indefinido o borrar su cierre, entonces la acción no existe en la interfaz y el servidor la rechaza con "Los contratos cerrados no se reabren; registra un reingreso o un contrato nuevo".
- **CA-3.2.4** Dado un colaborador, cuando se abre su ficha, entonces se ve una línea de tiempo con sus periodos de servicio, contratos (modalidad, inicio, fin y causa de cierre) y tramos de horario base, del más reciente al más antiguo, incluidos los periodos anteriores a un reingreso.
- **CA-3.2.5** Dados los datos actuales del ADR 007, cuando se migra, entonces cada colaborador conserva su horario proyectado. Los reportes de los 12 meses previos no cambian (0 diferencias).
- **CA-3.2.6** Dado un contrato de tiempo determinado cuyo término (fecha T) llegó sin Novedad, cuando el colaborador sigue marcando después de T, entonces:
  - la ficha muestra "Contrato vencido con colaborador en servicio (Art. 73: se reputa por tiempo indefinido)";
  - se ofrecen dos acciones: registrar la Novedad de vencimiento del término, o registrar un **contrato nuevo** de tiempo indefinido desde T + 1;
  - el contrato vencido nunca se extiende.
- **CA-3.2.7** Dado un contrato nuevo, cuando se crea, entonces solo se ofrecen las modalidades tiempo indefinido, tiempo determinado (con fecha de término obligatoria) y obra o servicio determinado (con descripción obligatoria).

#### HU-3.3 Registrar una Novedad de terminación individual · **Must** · 3A
Como RRHH, quiero dar de baja a un colaborador solo mediante una Novedad con su causa legal, para documentar la terminación según la Ley 16-92.

- **CA-3.3.1** Dado cualquier punto de baja existente (interruptor Activo/Inactivo, baja lógica de "Eliminar", `active:false` en el modal de Turnos), cuando se usa, entonces abre el flujo de Novedad. No queda ninguna ruta de servidor que desactive a un colaborador sin Novedad.
- **CA-3.3.2** Dado el formulario, cuando se elige el tipo, entonces se ofrecen solo los tipos del Anexo A, y se exigen los datos específicos de ese tipo.
- **CA-3.3.3** Dados los campos comunes obligatorios (tipo, fecha efectiva, quién inicia, nota de 5 a 500 caracteres), cuando falta alguno, entonces no se registra y se marca el campo.
- **CA-3.3.4** Dado un desahucio, despido o dimisión, cuando se registra, entonces la Novedad muestra "Comunicar al Ministerio de Trabajo antes de dd/mm/aaaa hh:mm" y el estado "Comunicación pendiente" hasta que se registre la fecha de depósito. El plazo son 48 h naturales desde la hora de comunicación al trabajador, o desde la hora del despido o de la recepción de la dimisión (Arts. 77, 91 y 100). Si el plazo vence en sábado, domingo o feriado, se muestra "Plazo en día no laborable: validar con asesor legal".
- **CA-3.3.5** Dado un desahucio del empleador, cuando se registra, entonces se muestra el preaviso mínimo legal según la antigüedad del periodo vigente (Art. 76): 0 días si es menor de 3 meses, 7 de 3 a 6 meses, 14 de más de 6 meses a 1 año y 28 si supera 1 año. Si el preaviso registrado es menor, aparece la advertencia "Preaviso omitido o insuficiente (Art. 79)".
- **CA-3.3.6** Dado un desahucio del empleador, cuando el usuario declara alguna de estas situaciones, entonces el registro se bloquea con "El desahucio no surte efecto (Arts. 75, 232 y 392)":
  - vacaciones;
  - suspensión por una causa inherente al trabajador;
  - embarazo o hasta 3 meses después del parto;
  - fuero sindical.

  La declaración es obligatoria.
- **CA-3.3.7** Dado un despido, cuando se registra, entonces se exigen la causa del Art. 88 (lista), la fecha en que se conoció la falta y la fecha del despido. Si entre ambas hay más de 15 días, aparece la advertencia "Posible caducidad (Art. 90)". Si se declara embarazo, posparto de hasta 6 meses o fuero sindical, se exige registrar la autorización previa (Art. 233: Departamento de Trabajo; Art. 391: Corte de Trabajo).
- **CA-3.3.8** Dado un despido o una dimisión con la comunicación registrada, cuando alguien intenta cambiar la causa, entonces se rechaza con "La causa no puede modificarse después de comunicada (Art. 92)".
- **CA-3.3.9** Dada una Novedad registrada, cuando se edita, entonces:
  - solo se pueden cambiar los datos complementarios (fechas de comunicación y depósito, referencia del documento, preaviso otorgado), con nota obligatoria y auditoría de antes y después;
  - el tipo, la causa ya comunicada, la fecha efectiva y el colaborador no se editan (para corregirlos, ver HU-3.20).
- **CA-3.3.10** Dada una Novedad con fecha efectiva E, cuando se confirma, entonces, en una operación todo-o-nada:
  - el periodo vigente, el contrato vigente (si existe) y el tramo de horario base quedan cerrados en E;
  - se eliminan los turnos y excepciones con fecha > E, con el helper compartido, conservando lo necesario para restaurarlos si la Novedad se anula;
  - el colaborador pasa a inactivo desde E + 1;
  - queda una auditoría por cada efecto.
- **CA-3.3.11** Dada una fecha E futura (por ejemplo, el fin del preaviso), cuando se registra, entonces el colaborador sigue activo y puede marcar hasta E inclusive. La tabla muestra el badge "En preaviso hasta dd/mm", y el día E + 1 pasa a inactivo sin intervención manual.
- **CA-3.3.12** Dada una fecha E con marcajes del colaborador ya existentes con fecha > E, cuando se registra la Novedad, entonces:
  - **no se bloquea**;
  - esos marcajes **no se borran**: quedan con el estado "Requiere revisión: posterior a la baja" y aparecen en `/admin/asistencia`;
  - para aprobarlos o rechazarlos se exige la nota obligatoria de la Etapa 1.
- **CA-3.3.13** Dado un colaborador inactivo desde E + 1, cuando intenta iniciar sesión o marcar (BYOD o quiosco), entonces se rechaza con "Colaborador sin relación laboral vigente" y se crean 0 marcajes.
- **CA-3.3.14** Dados los reportes de asistencia, puntualidad, tardanzas y nómina de fechas ≤ E, cuando se registra la Novedad, entonces los resultados son idénticos antes y después (0 diferencias).
- **CA-3.3.15** Dado un SUPERVISOR, cuando intenta registrar una Novedad, entonces no ve la acción y el servidor responde "Sin permiso". ADMIN y HR pueden registrar todos los tipos.
- **CA-3.3.16** Dado un periodo que ya tiene una Novedad vigente con fecha efectiva futura, cuando se intenta registrar otra Novedad, entonces:
  - se rechaza con "Ya existe una novedad pendiente; anúlala o espera su fecha efectiva";
  - la única excepción es una causa de imposibilidad de ejecución (muerte o incapacidad del trabajador, Art. 82.2) con fecha efectiva anterior. En ese caso la Novedad anterior queda "Sin efecto por novedad posterior", con auditoría.

#### HU-3.4 Novedades de terminación en lote · **Must** · 3A
Como RRHH, quiero aplicar la misma terminación a varios colaboradores, para atender cierres o vencimientos colectivos sin repetir el trabajo.

- **CA-3.4.1** Dados de 1 a 200 colaboradores activos seleccionados, cuando se elige "Registrar novedad de terminación", entonces se pide un tipo, una fecha efectiva y una nota comunes.
- **CA-3.4.2** Dado el lote, cuando se elige el tipo, entonces **solo** se ofrecen:
  - vencimiento del término;
  - conclusión de la obra o servicio;
  - mutuo consentimiento;
  - quiebra con cierre, cierre o reducción definitiva de personal (Art. 82.4).

  Despido, desahucio, dimisión, muerte, incapacidad y los demás tipos **solo se registran de forma individual**, y el servidor rechaza esos tipos en lote.
- **CA-3.4.3** Dado un lote de mutuo consentimiento, cuando se revisa, entonces se permite una referencia de acta común o una por colaborador en la vista previa.
- **CA-3.4.4** Dado el lote, cuando se pulsa "Revisar", entonces se muestra una vista previa por colaborador con "Apto" o "Bloqueado: <motivo>". Se aplican de forma individual las reglas de HU-3.3: modalidad de contrato compatible, Novedad pendiente y marcajes posteriores (estos se muestran como "Se marcarán para revisión", sin bloquear).
- **CA-3.4.5** Dado que hay al menos 1 colaborador "Bloqueado", cuando se intenta confirmar, entonces la confirmación se deshabilita hasta quitarlo de la selección (todo-o-nada, igual que en la Etapa 2).
- **CA-3.4.6** Dado un lote confirmado de N colaboradores, cuando termina, entonces existen exactamente N Novedades individuales y N auditorías. Si falla una, no se crea ninguna.
- **CA-3.4.7** Dado un lote de 200, cuando se confirma, entonces termina en ≤ 15 s.

#### HU-3.5 Reingreso de un colaborador · **Must** · 3A
Como RRHH, quiero reactivar a un colaborador que vuelve con un contrato nuevo (o sin contrato si la empresa lo permite), para conservar intacto su historial.

- **CA-3.5.1** Dado un colaborador inactivo cuyo último periodo cerró en E, cuando se registra un reingreso con fecha I ≥ E + 1 y nota obligatoria, entonces se abre un nuevo periodo de servicio desde I, y el colaborador queda activo desde I.
- **CA-3.5.2** Dado el modo "Obligatorio", cuando se registra el reingreso, entonces exige un contrato nuevo con inicio = I. Los contratos anteriores no cambian en ningún campo.
- **CA-3.5.3** Dado el modo "Opcional", cuando se registra el reingreso sin contrato, entonces el colaborador queda activo con "Sin contrato".
- **CA-3.5.4** Dada una fecha I ≤ E, cuando se intenta el reingreso, entonces se rechaza con "La fecha de reingreso debe ser posterior al dd/mm/aaaa".
- **CA-3.5.5** Dado un reingreso, cuando se completa, entonces:
  - se conservan el código interno y la cédula;
  - la **antigüedad empieza de cero desde I**, y se usa para el preaviso y las alertas;
  - los periodos anteriores siguen visibles en la línea de tiempo (CA-3.2.4).
- **CA-3.5.6** Dado un reingreso, cuando han pasado **menos de 12 meses** entre E y I y el consentimiento biométrico (Ley 172-13) sigue vigente, entonces se conserva la plantilla biométrica y no se pide re-enrolamiento. En cualquier otro caso, la plantilla queda inhabilitada y se exige re-enrolar con un nuevo consentimiento antes del primer marcaje biométrico.
- **CA-3.5.7** Dado un reingreso, cuando se completa, entonces el PIN se conserva. Los vínculos de dispositivos personales (BYOD) que se revocaron con la baja no se restablecen; el colaborador los vuelve a vincular.
- **CA-3.5.8** Dado un reingreso en lote de 1 a 200 colaboradores con la misma fecha I, modalidad y horario base opcional, cuando se confirma, entonces se crea un reingreso por colaborador, con vista previa y la regla todo-o-nada de HU-3.4.
- **CA-3.5.9** Dado un colaborador cuya sucursal anterior está inactiva, cuando se reingresa, entonces se exige elegir una sucursal activa.

#### HU-3.20 Anular una Novedad registrada por error · **Must** · 3A
Como RRHH, quiero anular una Novedad registrada por error, para dejar sin efecto el cierre sin reabrir contratos.

- **CA-3.20.1** Dada una Novedad vigente, cuando se pulsa "Anular", entonces la acción solo está disponible si se cumple **al menos una** de estas condiciones:
  - (a) no se registró la fecha de depósito ante el Ministerio de Trabajo;
  - (b) no han pasado 48 h desde el registro de la Novedad.

  Fuera de esas condiciones, la acción no aparece y el servidor la rechaza con "La novedad ya fue comunicada y no puede anularse".
- **CA-3.20.2** Dada una anulación, cuando se confirma con una nota de 5 a 500 caracteres, entonces la Novedad queda en estado "Anulada" (visible, no borrada), con el usuario, la fecha y la nota, y se audita.
- **CA-3.20.3** Dada una anulación, cuando termina, entonces el periodo de servicio, el contrato y el tramo de horario base vuelven exactamente al estado previo a la Novedad. Se considera que el cierre **nunca existió** y no aparece como reapertura en la línea de tiempo ni en la auditoría de contratos.
- **CA-3.20.4** Dada una anulación cuya fecha efectiva ya había pasado, cuando termina, entonces:
  - el colaborador vuelve a activo;
  - se restauran los turnos y excepciones eliminados por la Novedad;
  - los marcajes rechazados en el intervalo no se recrean, y se muestra un aviso con la cantidad de intentos rechazados;
  - los marcajes marcados "Requiere revisión: posterior a la baja" vuelven a su estado anterior.
- **CA-3.20.5** Dada una Novedad creada en lote, cuando se anula, entonces solo se anula la de ese colaborador. Se permite anular varias del mismo lote con una sola nota; se genera una anulación y una auditoría por Novedad.
- **CA-3.20.6** Dado un rol, cuando intenta anular, entonces lo pueden hacer ADMIN y HR. SUPERVISOR recibe "Sin permiso".

#### HU-3.6 Consulta y reporte de Novedades · **Should** · 3A
Como RRHH o auditor, quiero ver y exportar las Novedades, para responder ante el Ministerio de Trabajo y ante el contador.

- **CA-3.6.1** Dado el reporte, cuando se filtra por fechas, tipo, sucursal, estado (Vigente, Anulada, Sin efecto) o estado de comunicación, entonces se listan las coincidencias con estas columnas: colaborador, cédula, tipo, causa, fecha efectiva, quién inicia, fecha límite de comunicación, fecha de depósito, estado, nota y usuario.
- **CA-3.6.2** Dada una lista filtrada, cuando se exporta a CSV, entonces trae las mismas filas y columnas (100 Novedades = 100 filas).
- **CA-3.6.3** Dada una comunicación pendiente que vence en ≤ 24 h, cuando se abre la lista, entonces aparece "Por vencer". Si ya venció, aparece "Vencida (Art. 93/100: se reputa sin justa causa)".

#### HU-3.7 Bajas existentes antes de esta etapa · **Must** · 3A
Como dueño, quiero que los colaboradores ya inactivos tengan un registro coherente, para que la regla "toda baja tiene Novedad" se pueda verificar desde el primer día.

- **CA-3.7.1** Dado cada colaborador inactivo antes de la migración, cuando esta se aplica, entonces recibe una Novedad "Baja previa sin causa registrada". Su fecha efectiva es la última desactivación auditada, o la fecha de migración si no hay auditoría. RRHH puede completar la causa real una sola vez, con nota y auditoría. No es anulable.
- **CA-3.7.2** Después de la migración, el conteo de colaboradores inactivos sin Novedad es 0.

### Bloque B — Desactivación de sucursales · **Sub-etapa 3A**

#### HU-3.8 Desactivar una sucursal · **Must** · 3A
Como ADMIN, quiero desactivar una sucursal cerrada sin perder su historial, para retirarla de la operación diaria.

- **CA-3.8.1** Dada una sucursal activa, cuando el ADMIN pulsa "Desactivar" con una nota de 5 a 500 caracteres, entonces queda inactiva y se audita la nota, el usuario y la fecha.
- **CA-3.8.2** Dada una sucursal con N ≥ 1 colaboradores **activos** asignados, cuando se intenta desactivarla, entonces se bloquea y se listan los N colaboradores con la acción "Reasignar todos a <sucursal activa>" (lote de la Etapa 2, con una auditoría por colaborador). Solo cuando N = 0 se permite desactivar.
- **CA-3.8.3** Dada una sucursal que es el ámbito de M ≥ 1 supervisores, cuando se intenta desactivarla, entonces se bloquea hasta reasignarlos o quitarles el ámbito.
- **CA-3.8.4** Dada la única sucursal activa de la empresa, cuando se intenta desactivarla, entonces se rechaza con "La empresa debe tener al menos una sucursal activa".
- **CA-3.8.5** Dada una sucursal inactiva, cuando se abre cualquier selector o filtro de sucursal (Colaboradores, Turnos, Asistencia, Reportes, Dispositivos, modales de alta y de lote), entonces no aparece por defecto. Con "Incluir inactivas" aparece con el badge "Inactiva", y en Reportes se puede consultar su historial.
- **CA-3.8.6** Dada una sucursal inactiva, cuando un dispositivo o un colaborador intenta marcar en ella, entonces se rechaza con "Sucursal inactiva" (0 marcajes con fecha posterior a la desactivación).
- **CA-3.8.7** Dada una desactivación, cuando se confirma, entonces todos los dispositivos de la sucursal quedan **suspendidos** (no revocados): no marcan, no se emparejan y muestran "Sucursal inactiva". No se pueden generar ni completar QR u OTP de emparejamiento para esa sucursal.
- **CA-3.8.8** Dada una sucursal inactiva, cuando se consultan reportes, nómina o auditoría de fechas anteriores, entonces sus datos aparecen igual que antes (0 diferencias). Los colaboradores **inactivos** conservan la sucursal como dato histórico y no impiden la desactivación.
- **CA-3.8.9** Dados marcajes pendientes de revisión de una sucursal desactivada, cuando se abre Asistencia, entonces siguen visibles y se pueden revisar con nota.
- **CA-3.8.10** Dado un HR o SUPERVISOR, cuando intenta desactivar o reactivar, entonces no ve la acción y el servidor responde "Sin permiso".

#### HU-3.9 Reactivar una sucursal · **Must** · 3A
Como ADMIN, quiero reactivar una sucursal, para reabrir una sede sin recrearla.

- **CA-3.9.1** Dada una sucursal inactiva, cuando el ADMIN pulsa "Reactivar" con nota de 5 a 500 caracteres, entonces vuelve a los selectores y acepta marcajes, y se audita.
- **CA-3.9.2** Dada una reactivación, cuando termina, entonces:
  - los dispositivos que quedaron suspendidos por la desactivación se **reactivan automáticamente** sin re-emparejar;
  - los dispositivos revocados individualmente durante la suspensión siguen revocados;
  - los colaboradores no se reasignan de vuelta.

### Bloque C — Cuenta multi-empresa (Punto 9) · **Sub-etapa 3B**

#### HU-3.10 Ver y cambiar de empresa desde el ícono Store · **Must** · 3B
Como usuario con varias empresas, quiero cambiar de empresa desde el ícono Store, para administrarlas sin cerrar sesión.

- **CA-3.10.1** Dado un usuario con K ≥ 1 membresías activas, cuando pulsa Store, entonces ve las K empresas (nombre y rol) con la activa marcada.
- **CA-3.10.2** Dada la lista, cuando elige otra empresa, entonces en ≤ 2 clics y ≤ 3 s (p95) ve la empresa elegida, y se audita el cambio en ambas empresas (usuario, origen, destino y fecha).
- **CA-3.10.3** Dado K = 1, cuando pulsa Store, entonces ve su empresa y "Crear nueva empresa".
- **CA-3.10.4** Dado un nuevo inicio de sesión, cuando entra, entonces aterriza en su última empresa activa si la membresía sigue activa. Si no, en otra empresa con membresía activa.
- **CA-3.10.5** Dado el cambio de empresa, cuando navega, entonces los permisos son los del rol de su membresía en la empresa activa. Si es ADMIN en A y SUPERVISOR en B, en B solo ve los módulos de SUPERVISOR.

#### HU-3.11 Crear una nueva empresa · **Must** · 3B
Como dueño de varias razones sociales, quiero crear otra empresa desde mi cuenta, para no registrar una cuenta por cada RNC.

- **CA-3.11.1** Dado "Crear nueva empresa", cuando se completan los campos obligatorios del registro de empresa actual más una sucursal inicial, entonces se crean la empresa, la sucursal y la membresía ADMIN en una operación todo-o-nada.
- **CA-3.11.2** Dada la creación, cuando termina, entonces la nueva empresa pasa a ser la activa, queda en modo de contrato "Opcional" y se audita su creación.
- **CA-3.11.3** Dada la nueva empresa, cuando se consulta, entonces tiene 0 registros heredados de otras empresas.
- **CA-3.11.4** Sin planes comerciales definidos, cuando se crea una empresa, entonces no se aplica ningún límite de cantidad.

#### HU-3.12 Aislamiento al cambiar de empresa en sesión · **Must** · 3B
Como dueño del producto, quiero que cambiar de empresa nunca mezcle datos de otro tenant, para cumplir con la confidencialidad de cada cliente.

- **CA-3.12.1** Dada una pestaña con la empresa A después de cambiar a B en otra pestaña, cuando la pestaña de A envía una escritura, entonces se rechaza con "La empresa activa cambió; recarga la página", hay 0 escrituras en A y en B, y la pestaña recarga en B.
- **CA-3.12.2** Dado un cambio de A a B, cuando se muestran listas, filtros, selecciones de lote, el drawer de notificaciones o las cachés de vista, entonces no queda ningún dato de A visible. Se verifica en Colaboradores, Turnos, Asistencia, Reportes, Sucursales, Dispositivos, Novedades y Notificaciones.
- **CA-3.12.3** Dada una membresía desactivada en la empresa activa, cuando el usuario hace su siguiente petición, entonces pierde el acceso y pasa a otra empresa con membresía activa, o al login si no tiene ninguna.
- **CA-3.12.4** Dado un usuario sin membresía en X, cuando intenta cambiar a X manipulando la petición, entonces se rechaza, la empresa activa no cambia y se audita el intento.
- **CA-3.12.5** Dada la suite de aislamiento sobre todas las acciones de servidor con dos empresas de prueba, cuando se ejecuta, entonces hay 0 lecturas o escrituras cruzadas.

#### HU-3.13 Configuración independiente por empresa · **Should** · 3B
- **CA-3.13.1** Dadas A ("Obligatorio") y B ("Opcional"), cuando se cambia la configuración de A, entonces B no cambia, y las reglas de HU-3.1 se aplican según la empresa activa.

### Bloque D — Centro de notificaciones (Punto 10) · **Sub-etapa 3B**

#### HU-3.14 Notificaciones reales con contador · **Must** · 3B
Como usuario administrativo, quiero ver mis notificaciones reales de la empresa activa y cuántas no he leído, para atender lo pendiente.

- **CA-3.14.1** Dado el drawer, cuando se abre, entonces muestra solo las notificaciones del usuario en la empresa activa, de la más reciente a la más antigua, sin datos de ejemplo fijos.
- **CA-3.14.2** Dadas U no leídas, cuando se ve la campana, entonces el badge muestra U si 1 ≤ U ≤ 99, "99+" si U > 99, y no aparece si U = 0.
- **CA-3.14.3** Dados dos usuarios de la misma empresa, cuando uno marca como leída, entonces el estado del otro no cambia.
- **CA-3.14.4** Cuando ocurre un evento del catálogo inicial, entonces se notifica a los ADMIN y HR de la empresa con título, descripción y enlace. Catálogo:
  - Novedad con comunicación pendiente a ≤ 24 h del plazo;
  - plazo de comunicación vencido;
  - contrato de tiempo determinado que vence en ≤ 7 días;
  - contrato vencido con el colaborador en servicio (CA-3.2.6);
  - marcajes "Requiere revisión: posterior a la baja";
  - sucursal desactivada o reactivada;
  - nueva empresa creada (solo a su creador).
- **CA-3.14.5** Dado un enlace a un registro que ya no está disponible o pertenece a otra empresa, cuando se pulsa, entonces no sale de la empresa activa, muestra "El registro ya no está disponible" y marca la notificación como leída.

#### HU-3.15 Marcar una como leída · **Must** · 3B
- **CA-3.15.1** Dada una no leída, cuando se pulsa sobre ella, entonces se marca leída y navega a su enlace. El badge baja en 1 sin recargar.
- **CA-3.15.2** Dada una no leída, cuando se pulsa "Marcar como leída", entonces se marca leída sin navegar.

#### HU-3.16 Marcar varias como leídas · **Must** · 3B
- **CA-3.16.1** Dadas S ≥ 1 notificaciones seleccionadas, cuando se pulsa "Marcar S como leídas", entonces las S quedan leídas, las no seleccionadas no cambian y el badge baja en las no leídas que había entre las S.
- **CA-3.16.2** Con S = 0, la acción está deshabilitada.

#### HU-3.17 Marcar todas como leídas · **Must** · 3B
- **CA-3.17.1** Dadas U no leídas en la empresa activa, cuando se pulsa "Marcar todas como leídas", entonces las U quedan leídas, el badge desaparece y las de otras empresas no cambian.
- **CA-3.17.2** Con 500 no leídas, la operación termina en ≤ 2 s.

#### HU-3.18 Conteo por empresa en el selector · **Could** · 3B
- **CA-3.18.1** Dadas varias empresas con no leídas, cuando se abre Store, entonces cada empresa muestra su conteo con la regla del badge.

#### HU-3.19 Volver a marcar como no leída · **Could** · 3B
- **CA-3.19.1** Dada una leída, cuando se pulsa "Marcar como no leída", entonces vuelve a no leída y el badge sube en 1.

---

## 5. Prioridad MoSCoW por sub-etapa

| Sub-etapa | Bloque | Must | Should | Could | Won't (esta etapa) |
|---|---|---|---|---|---|
| **3A** | A Novedades y contratos | HU-3.1, 3.2, 3.3, 3.4, 3.5, 3.7, 3.20 | HU-3.6 | Adjuntos (carta, acuse del MT) | Cálculo de prestaciones |
| **3A** | B Sucursales | HU-3.8, 3.9 | — | — | Borrado físico con historial |
| **3B** | C Multi-empresa | HU-3.10, 3.11, 3.12 | HU-3.13 | — | Invitar usuarios, transferir o eliminar empresas |
| **3B** | D Notificaciones | HU-3.14, 3.15, 3.16, 3.17 | — | HU-3.18, 3.19 | Correo, WhatsApp y push |

---

## 6. Casos borde

| # | Caso | Comportamiento | CA |
|---|---|---|---|
| CB-1 | Lote con un colaborador inactivo o con Novedad pendiente | "Bloqueado"; no se confirma hasta quitarlo | 3.4.4, 3.4.5 |
| CB-2 | Lote con un tipo individual (despido o desahucio) enviado por manipulación | Rechazo del servidor y 0 Novedades | 3.4.2 |
| CB-3 | Falla en el colaborador 150 de 200 | Todo-o-nada: 0 Novedades; el error identifica al colaborador | 3.4.6 |
| CB-4 | Reingreso el mismo día de la baja | Rechazo; el mínimo es E + 1 | 3.5.4 |
| CB-5 | Reingreso a los 13 meses, o con el consentimiento revocado | Re-enrolamiento biométrico obligatorio | 3.5.6 |
| CB-6 | Empresa sin contratos: "baja" | La Novedad cierra el periodo de servicio y el horario base; las causas legales son las mismas, porque la relación laboral existe aunque no haya contrato escrito | 3.3.10 |
| CB-7 | Paso a "Obligatorio" con activos sin contrato | Advertencia y lista, sin bloqueo ni contratos automáticos | 3.1.5 |
| CB-8 | Contrato de tiempo determinado vencido con el colaborador marcando | Alerta del Art. 73 y contrato nuevo o Novedad, nunca extensión | 3.2.6 |
| CB-9 | Marcajes ya existentes posteriores a la fecha efectiva | Se marcan "Requiere revisión", no se borran; los nuevos se rechazan | 3.3.12, 3.3.13 |
| CB-10 | Anulación de una Novedad 3 días después, ya depositada | No permitida | 3.20.1 |
| CB-11 | Anulación de una Novedad sin depositar, con fecha efectiva ya pasada | El colaborador vuelve a activo y se restauran sus turnos | 3.20.4 |
| CB-12 | Muerte del trabajador durante el preaviso de un desahucio | La Novedad de muerte prevalece y el desahucio queda "Sin efecto por novedad posterior" | 3.3.16 |
| CB-13 | Sucursal con colaboradores activos | Bloqueo y reasignación en lote | 3.8.2 |
| CB-14 | Sucursal con colaboradores solo inactivos | Se permite desactivar; conservan la sucursal histórica | 3.8.8 |
| CB-15 | Quiosco con sesión abierta en una sucursal que se desactiva | El siguiente marcaje se rechaza y el dispositivo queda suspendido | 3.8.6, 3.8.7 |
| CB-16 | Un dispositivo suspendido que se revoca a mano y luego se reactiva la sucursal | Sigue revocado | 3.9.2 |
| CB-17 | Pestaña en la empresa A después de cambiar a B | Escritura rechazada y recarga en B | 3.12.1 |
| CB-18 | Selección de lote hecha en A antes del cambio | Se descarta; 0 elementos de A en B | 3.12.2 |
| CB-19 | Membresía revocada a mitad de sesión | Salida a otra empresa o al login | 3.12.3 |
| CB-20 | Notificación que apunta a otro tenant o a un registro eliminado | No navega; aviso y se marca leída | 3.14.5 |

---

## 7. Fuera de alcance

- Cálculo monetario de prestaciones (preaviso, cesantía, asistencia económica, vacaciones, salario de Navidad, salarios caídos, penalidad del Art. 86). **Justificación:** depende de salarios promedio, del divisor 23.83 y de una reforma no promulgada, y requiere validación de un contador colegiado. Solo se capturan datos y fechas límite.
- Cartas, formularios oficiales o envío electrónico al Ministerio de Trabajo.
- Adjuntos de documentos (Could).
- Suspensiones, licencias e incapacidades temporales que no terminan la relación laboral.
- Seguimiento judicial (demanda, sentencia, calificación por el tribunal).
- Novedades no terminales (aumentos, cambios de puesto, amonestaciones).
- Planes comerciales y sus límites.
- Invitar usuarios a una empresa, transferir la propiedad, eliminar o desactivar empresas.
- Colaboradores en varias empresas y login sin empresa (Etapa 4).
- Canales externos de notificación y preferencias por usuario.
- Concurrencia optimista R3-M1 (deuda P2 separada), salvo que el ADR la absorba.

## 8. Métricas de éxito

| Métrica | Umbral | Sub-etapa | Verificación |
|---|---|---|---|
| Colaboradores inactivos sin Novedad vigente | 0 | 3A | Conteo posterior a la migración y a los 30 días |
| Rutas de baja sin Novedad | 0 | 3A | Revisión y tests de acciones |
| Diferencias en reportes históricos tras una Novedad, cambio de horario, reingreso o anulación | 0 en 50 colaboradores × 12 meses | 3A | Prueba comparativa |
| Novedades depositadas dentro de las 48 h | ≥ 90 % a 60 días | 3A | Reporte de Novedades |
| Marcajes aceptados en sucursales inactivas o de colaboradores dados de baja | 0 | 3A | Consulta posterior a la fecha de corte |
| Lecturas o escrituras cruzadas entre empresas | 0 | 3B | Suite CA-3.12.5 |
| Cambio de empresa | ≤ 2 clics y ≤ 3 s p95 | 3B | Medición en staging |
| Marcar todas (500) | ≤ 2 s | 3B | Prueba de rendimiento |

---

## 9. División aprobada: 3A y 3B

| Sub-etapa | Historias | Orden | Justificación |
|---|---|---|---|
| **3A — Integridad laboral** | Bloque A: HU-3.1, 3.2, 3.3, 3.4, 3.5, 3.6, 3.7, 3.20 · Bloque B: HU-3.8, 3.9 | **Primero** | Resuelve la reescritura del historial (R3-I2, R4-I1, R5-M1) y alinea las bajas con la Ley 16-92. No depende de multi-empresa. |
| **3B — Multi-empresa y notificaciones** | Bloque C: HU-3.10 a 3.13 · Bloque D: HU-3.14 a 3.19 | Después de 3A | Toca la sesión y el aislamiento de tenant en todo el sistema; conviene sobre un dominio estable. Las notificaciones aprovechan los eventos de 3A. |

Cada sub-etapa sigue su propio flujo: ADR, aprobación, desarrollo, QA y CR. El CA-3.12.2 incluye Novedades porque 3A existirá cuando se implemente 3B.

---

## 10. Decisiones del dueño y resoluciones del PO (2026-11-10)

### Decisiones del dueño

| # | Decisión | CA afectados |
|---|---|---|
| P1 | División en 3A (A y B) y 3B (C y D); 3A primero | Secciones 5 y 9 |
| P3 | Al pasar a "Obligatorio": advertir y listar, sin bloquear ni crear contratos | CA-3.1.5 |
| P6 | Marcajes posteriores a la fecha efectiva: los nuevos se rechazan; los existentes se marcan para revisión, no se borran | CA-3.3.12, 3.3.13 |
| P8 | En lote solo fin de término, fin de obra, mutuo acuerdo y cierre; despido y desahucio solo individuales | CA-3.4.2 |
| P9 | La antigüedad empieza de cero con el contrato nuevo; el historial anterior sigue visible | CA-3.5.5 |
| P10 | No re-enrolar si pasaron < 12 meses y el consentimiento (Ley 172-13) sigue vigente; si no, re-enrolar | CA-3.5.6 |
| P13 | Dispositivos de una sucursal desactivada: suspendidos y reactivados junto con ella | CA-3.8.7, 3.9.2 |
| P16 | Anulación con nota y auditoría, sin efecto retroactivo ("nunca existió", no es reapertura), solo antes de comunicarla al MT o dentro de las 48 h | HU-3.20 |
| P18 | Modo por defecto en empresas existentes: "Opcional" | CA-3.1.2 |

### Resoluciones del PO (preguntas menores)

| # | Resolución | Criterio |
|---|---|---|
| P2 | Se confirma el glosario: el periodo de servicio existe siempre, el contrato es una capa opcional y el horario base se versiona por separado | Coherente con P18 (opcional) y con la ampliación "los contratos no se reabren" |
| P4 | Modalidades: tiempo indefinido, tiempo determinado y obra o servicio determinado (CA-3.2.7) | Son las que reconocen los Arts. 72 y 73 de la Ley 16-92; "prueba" o "temporada" no se añaden |
| P5 | Contrato vencido con el colaborador en servicio: alerta, y RRHH elige entre registrar la Novedad o un contrato nuevo indefinido desde T + 1 (CA-3.2.6) | El Art. 73 reputa el contrato como indefinido; un contrato nuevo respeta la regla de no reabrir |
| P7 | ADMIN y HR registran y anulan todos los tipos; SUPERVISOR no (CA-3.3.15, 3.20.6) | Igual que la Etapa 2, donde HR gestiona personal en `deleteEmployee` |
| P11 | Bajas previas: Novedad "Baja previa sin causa registrada", con causa completable una vez y no anulable (CA-3.7.1) | Permite verificar la regla sin bloquear la migración |
| P12 | Toda empresa debe tener al menos 1 sucursal activa (CA-3.8.4) | Las altas, reingresos y marcajes requieren una sucursal activa |
| P14 | Sin límite de empresas por cuenta mientras no haya planes (CA-3.11.4) | Decisión del dueño sobre los límites por plan |
| P15 | Se adopta el catálogo de CA-3.14.4, ampliado con los eventos de P5 y P6 | Usa los eventos de 3A |
| P16b | Una Novedad futura solo cede ante muerte o incapacidad del trabajador (Art. 82.2); otros casos requieren anularla (CA-3.3.16) | Esas causas hacen imposible ejecutar el contrato |
| P17 | 48 h naturales, con aviso si el plazo vence en día no laborable (CA-3.3.4) | Conservador; el cómputo exacto se valida con abogado (TC/1695/25) |
| P19 | En el reingreso se conserva el PIN y se re-vinculan los dispositivos personales (CA-3.5.7) | Coherente con P10: la credencial se mantiene y los dispositivos revocados no se restablecen solos |

### A confirmar con el dueño

- **C1, retención de notificaciones.** ¿Cuánto tiempo se conservan las leídas? Propuesta: 12 meses. No bloquea 3A.
- **C2, interpretación de P16.** Se entendió que la anulación procede si se cumple **cualquiera** de estas condiciones: (a) aún no se registró el depósito ante el MT, o (b) no han pasado 48 h desde el registro. Si la intención era exigir **ambas** (sin depósito **y** dentro de las 48 h), se ajusta CA-3.20.1.

---

## Anexo A — Causas de terminación según el Código de Trabajo (Ley 16-92)

> **Validación obligatoria.**
> - Este anexo es una investigación del PO, **no asesoría legal**, y lo debe validar un **abogado laboral** antes de cerrar el ADR de 3A.
> - **Antes del ADR también hay que revisar el estado de la reforma del Código de Trabajo.** Fue aprobada en primera lectura por la Cámara de Diputados en mayo de 2026, no está promulgada y se reintrodujo el 28/08/2026. Según la prensa, no toca la cesantía ni el Art. 86.
> - La ley dice "Departamento de Trabajo o autoridad local"; hoy esa función la ejerce el Ministerio de Trabajo.

### A.1 Catálogo de tipos de Novedad

Campos comunes a todos los tipos:
- tipo;
- fecha efectiva;
- quién inicia: empleador, trabajador, ambos o no aplica;
- nota (5-500);
- usuario y fecha de registro;
- estado: Vigente, Anulada o Sin efecto.

| Tipo | Clase | Artículo | Datos específicos | Plazo de comunicación | Lote |
|---|---|---|---|---|---|
| Mutuo consentimiento | Sin responsabilidad | 68.1, 71 | Fecha del acuerdo; ante quién se formalizó (Departamento o Ministerio de Trabajo, o Notario); referencia del acta | Solo es válido ante esas autoridades (Art. 71) | **Sí** |
| Conclusión de la obra o servicio | Sin responsabilidad | 68.2, 72 | Obra o servicio; fecha de conclusión | A validar con abogado | **Sí** |
| Vencimiento del término | Sin responsabilidad | 68.2, 73 | Fecha de término pactada; constancia de que no continúa (si continúa, se reputa indefinido) | A validar con abogado | **Sí** |
| Caso fortuito o fuerza mayor | Sin responsabilidad | 74 | Descripción y fecha | A validar con abogado | No |
| Muerte del trabajador | Sin responsabilidad (imposibilidad) | 68.3, 82.2, 212 | Fecha de defunción; beneficiario designado o el orden legal (cónyuge e hijos menores, después padres o abuelos, después herederos) | No aplica | No |
| Incapacidad física o mental, o inhabilitación | Sin responsabilidad | 82.2 | Tipo y fecha; referencia del soporte, sin datos médicos sensibles (validar con abogado por la Ley 172-13) | No aplica | No |
| Enfermedad o ausencia justificada por 1 año | Sin responsabilidad | 82.3 | Primer día de ausencia; fecha en que se cumple el año | No aplica | No |
| Muerte o incapacidad del empleador con fin de la empresa | Sin responsabilidad | 82.1 | Fecha; constancia de terminación | A validar con abogado | No |
| Quiebra con cierre, cierre o reducción definitiva de personal | Sin responsabilidad | 82.4, 56 | Motivo; **autorización del Departamento de Trabajo** (número y fecha) | Autorización previa (procedimiento del Art. 56, a validar) | **Sí** |
| Desahucio del empleador | Con responsabilidad | 69.1, 75-80, 86 | Notificación escrita; preaviso otorgado frente al mínimo legal (Art. 76); preaviso trabajado o pagado; fecha de depósito; fecha límite de pago (fecha efectiva + 10 días, Art. 86); declaración de las protecciones del Art. 75 (vacaciones, suspensión, Arts. 232 y 392). Sin causa | **48 h** (Art. 77) | No |
| Desahucio del trabajador ("renuncia") | Con responsabilidad | 69.1, 75-76 | Fecha de recepción; preaviso dado por el trabajador | A validar con abogado | No |
| Despido | Con responsabilidad | 69.2, 87-95 | Causa del Art. 88 (19 ordinales); fecha en que se conoció la falta (caducidad de 15 días, Art. 90); fechas del despido, de la comunicación y del depósito; causa inmutable después de comunicada (Art. 92); autorización previa por embarazo o posparto (Art. 233) o fuero sindical (Art. 391) | **48 h** (Art. 91); si no se comunica, se reputa injustificado (Art. 93) | No |
| Dimisión | Con responsabilidad | 69.3, 96-102 | Causa del Art. 97 (14 ordinales); fecha; recepción por el empleador; si se presentó ante la autoridad | El **trabajador** avisa en 48 h (Art. 100); caducidad de 15 días (Art. 98) | No |
| Baja previa sin causa registrada | Técnica | — | Fecha estimada y procedencia | No aplica | — |

**Correspondencia con la tipología del dueño:**
- "Fin de contrato" corresponde a vencimiento del término, conclusión de la obra o servicio, o mutuo consentimiento.
- "Renuncia" corresponde al desahucio del trabajador, o a la dimisión si alega una justa causa.
- "Fallecimiento" corresponde a la muerte del trabajador (Art. 82.2).
- Jubilación o pensión no aparece en los artículos verificados: **a validar con abogado** (Ley 87-01).

### A.2 Impacto en prestaciones (solo datos a capturar)

| Causa | Preaviso | Cesantía | Asistencia económica | Vacaciones no disfrutadas | Salario de Navidad |
|---|---|---|---|---|---|
| Mutuo consentimiento, obra, término | No | No | No | Sí (Art. 184) | Sí (Art. 220) |
| Causas del Art. 82 | No (sustituido) | No (sustituido) | **Sí:** 5 días (3-6 meses), 10 días (6-12 meses), 15 días por año (>1 año) | Sí | Sí |
| Caso fortuito o fuerza mayor | A validar | A validar | A validar | Sí | Sí |
| Desahucio del empleador | Sí: 7, 14 o 28 días o indemnización (Arts. 76, 79) | Sí (Art. 80) | No | Sí | Sí |
| Desahucio del trabajador | Lo debe el trabajador (Arts. 76, 79) | No | No | Sí | Sí |
| Despido justificado | No | No | No | Sí | Sí |
| Despido injustificado o no comunicado | Sí (Art. 95) | Sí (Art. 95) | No | Sí | Sí; además hasta 6 meses de salarios caídos (Art. 95.3) |
| Dimisión justificada | Sí (Arts. 101 y 95) | Sí | No | Sí | Sí |
| Dimisión injustificada | A validar (Art. 102) | No | No | Sí | Sí |

**Datos transversales que se capturan:**
- antigüedad del periodo;
- tipo de salario;
- fecha efectiva;
- fecha límite de pago de preaviso y cesantía (+10 días; si no se paga, 1 día de salario por cada día de retraso, Art. 86);
- fecha límite del salario de Navidad (20 de diciembre, Art. 220), con la constancia escrita del monto (Art. 221).

Pendiente de validar: el alcance de las vacaciones proporcionales (más de 5 meses, Arts. 179-180) y la participación en beneficios (Art. 223).

### A.3 Fuentes

- Ministerio de Trabajo, texto oficial: https://mt.gob.do/wp-content/uploads/2024/07/codigo_de_trabajo.pdf
- Guzmán Ariza: https://drlawyer.com/espanol/leyes/codigo-de-trabajo-de-la-republica-dominicana-ley-16-92/
- Pellerano & Herrera: https://phlaw.com/es/ley-16-92-codigo-de-trabajo-de-la-republica-dominicana/
- Justia: https://docs.republica-dominicana.justia.com/nacionales/codigos/codigo-de-trabajo.pdf
- Desahucio, Arts. 75-86: https://calculadoralaboral.com/codigo-de-trabajo/terminacion-del-contrato-de-trabajo-por-desahucio/
- Fuero sindical, Arts. 389-394: https://calculadoralaboral.com/codigo-de-trabajo/fuero-sindical/
- Salario de Navidad, Arts. 219-222: https://drleyes.com/codigos/codigo-de-trabajo/arts-219-al-222-salario-de-navidad/
- Asistencia económica, Art. 82: https://aprendiendoderecho.com/la-asistencia-economica/ · https://morillosurielabogados.com/en/asistencia-economica-en-caso-de-muerte-o-incapacidad-del-trabajador/
- Dimisión: https://aprendiendoderecho.com/la-dimision-laboral/
- Maternidad, Arts. 232-233: https://aprendiendoderecho.com/proteccion-de-la-maternidad/
- Código anotado, Arts. 95-102: https://carloshernandezcontreras.com/wp-content/uploads/2020/06/3.-C%C3%B3digo-de-Trabajo-Anotado-LHR-arts.-95-102-Tomo-1.pdf
- TC/1695/25 (cómputo de las 48 h): https://tribunalsitestorage.blob.core.windows.net/media/65958/tc-1695-25-tc-04-2024-1131.pdf
- TC/0654/23 (fuero sindical): https://tribunalsitestorage.blob.core.windows.net/media/38331/tc-0654-23-tc-04-2022-0092.pdf
- Art. 86: https://eldinero.com.do/300820/penalidad-del-articulo-86-es-peor-que-la-cesantia-en-el-codigo-de-trabajo/
- Vacaciones: https://siemprealdia.co/republica-dominicana/derecho-laboral/paso-a-paso-calculo-de-vacaciones/
- Reforma laboral: https://www.diariolibre.com/politica/congreso-nacional/2026/05/20/aprueban-reforma-laboral-con-mas-licencia-de-paternidad/3540367 · https://siemprealdia.co/republica-dominicana/derecho-laboral/reforma-al-codigo-de-trabajo-en-republica-dominicana/

**A validar con abogado laboral:**
- plazos de comunicación de las causas sin responsabilidad;
- el procedimiento del Art. 56;
- las prestaciones en caso fortuito y en dimisión injustificada;
- la jubilación como causa;
- las vacaciones proporcionales y el Art. 223;
- el cómputo de las 48 h;
- el texto del Art. 390;
- el tratamiento de datos médicos (Ley 172-13).

---

Spec aprobada por el dueño (2026-11-10). Siguiente paso: ADR de la Sub-etapa 3A.
