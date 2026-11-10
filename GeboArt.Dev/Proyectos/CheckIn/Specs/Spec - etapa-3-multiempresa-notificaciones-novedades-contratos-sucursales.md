---
tipo: spec
proyecto: CheckIn
etapa: 3
estado: borrador
fecha: 2026-11-10
tags: [checkin, spec, etapa-3]
---

# Spec — Etapa 3: Multi-empresa, Notificaciones, Novedades de terminación con contratos versionados y Desactivación de sucursales

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/Inicio]] · Índice actual: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|CheckIn]] · Hoja de ruta: [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Hoja-de-Ruta-11-Requerimientos-Dueno|Hoja de Ruta — 11 Requerimientos]] · Decisiones: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Baja solo por Novedad (y ampliación: contratos no se reabren)]] · [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - desactivacion-sucursales-y-limites-por-plan|Desactivación de sucursales y límites por plan]] · Antecedentes: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|Spec Etapa 2]] · [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|CR Etapa 2]] · [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/docs/adr/007-turnos-recurrencia|ADR 007]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 019 - Evolucion Multi-Empresa, Login Cero Friccion, Biometria 1-N con Voz y OCR Hibrido|ADR 019]]

> Esta Spec define el qué y el porqué. El modelo de datos, las migraciones y los contratos técnicos corresponden al ADR del architect, no a este documento.

---

## 1. Objetivo

- **Problema.** Hoy cuatro cosas fallan o no existen:
  - un usuario solo puede administrar una empresa;
  - el centro de notificaciones muestra datos de ejemplo;
  - un colaborador se da de baja con un interruptor que no deja causa legal;
  - el contrato u horario base es único, así que cambiarlo o cerrarlo reescribe los reportes históricos (limitación conocida R3-I2, R4-I1 y R5-M1 del CR de la Etapa 2) `[Seguro]`.
  - Además, una sucursal cerrada no se puede retirar `[Seguro]`.
- **Beneficiarios.**
  - Dueños y contadores que administran varias razones sociales.
  - RRHH, que necesita bajas trazables y alineadas con la Ley 16-92 ante el Ministerio de Trabajo.
  - Supervisores y administradores, que necesitan un historial de asistencia que no cambie.

## 2. Contexto verificado

- `[Seguro]` ADR 007: `Employee` guarda un solo `shiftTemplateId`, `scheduleStartDate` y `contractEndDate`, sin historial. El ADR descartó una tabla de contratos por YAGNI (alternativa C).
- `[Seguro]` Etapa 2: la baja pasa por un helper compartido de desactivación, que limpia los turnos futuros y audita. Eso se hace en `setEmployeeActive`, en la baja lógica de `deleteEmployee` y en `quickSave`.
- `[Seguro]` Etapa 2: `deleteBranch` bloquea el borrado si la sucursal tiene historial. `Branch` no tiene campo de estado.
- `[Seguro]` La hoja de ruta indica que `User` tiene un único `companyId`, que el ícono Store es estático y que las notificaciones son un arreglo fijo.
- `[Seguro]` El dueño decidió que:
  - la baja solo ocurre por Novedad, y el lote genera una Novedad por colaborador;
  - los contratos no se reabren;
  - el vínculo con el contrato es configurable por empresa;
  - existe `Branch.active`.

---

## 3. Glosario de negocio (propuesto por PO, a validar por el dueño)

| Término | Definición |
|---|---|
| **Periodo de servicio** | Tramo continuo de relación laboral de un colaborador con la empresa, desde la fecha de ingreso hasta la fecha efectiva de su Novedad de terminación. Existe **siempre**, haya contrato o no. Sirve para la antigüedad y el historial. |
| **Contrato** | Registro formal dentro de un periodo de servicio. Tiene una modalidad (tiempo indefinido, tiempo determinado, obra o servicio determinado), una vigencia y una Novedad de cierre. Es obligatorio u opcional según la configuración de la empresa. |
| **Horario base** | La plantilla de turno recurrente que antes era "el contrato" del ADR 007. Desde esta etapa es **versionado**: cada cambio cierra el tramo vigente y abre otro, nunca reescribe uno pasado. |
| **Novedad de terminación** | Evento inmutable que cierra el periodo de servicio, y el contrato vigente si existe. Registra la causa legal, la fecha efectiva, la nota y el usuario, y queda auditado. |
| **Reingreso** | Apertura de un nuevo periodo de servicio (y de un contrato nuevo si aplica) para un colaborador con todos sus periodos cerrados. |

---

## 4. Historias de usuario

### Bloque A — Novedades de terminación y contratos versionados

#### HU-3.1 Configurar si la empresa usa contratos · **Must**
Como administrador de la empresa, quiero indicar si el vínculo Colaborador↔Contrato es obligatorio u opcional, para que el sistema funcione aunque la empresa no haga contratos.

- **CA-3.1.1** Dado un ADMIN en Configuración, cuando elige "Contrato obligatorio" u "Opcional" y guarda con una nota de 5 a 500 caracteres, entonces el modo queda guardado para esa empresa y se registra una entrada de auditoría con el valor anterior, el nuevo y la nota.
- **CA-3.1.2** Dado el modo "Obligatorio", cuando alguien intenta crear o reingresar un colaborador sin contrato, entonces la operación se rechaza con el mensaje "Esta empresa exige contrato" y no se crea ningún registro.
- **CA-3.1.3** Dado el modo "Opcional", cuando se crea un colaborador sin contrato, entonces queda activo con un periodo de servicio abierto, y en su ficha se ve "Sin contrato".
- **CA-3.1.4** Dado el cambio de "Opcional" a "Obligatorio" con N colaboradores activos sin contrato vigente (N ≥ 1), cuando el ADMIN intenta guardar, entonces el sistema lista los N colaboradores y bloquea el cambio hasta que N = 0. La alternativa a este bloqueo está en la pregunta P3.
- **CA-3.1.5** Dado el cambio de "Obligatorio" a "Opcional", cuando se guarda, entonces los contratos existentes no se modifican: el mismo conteo y las mismas vigencias antes y después.
- **CA-3.1.6** Dado un rol distinto de ADMIN, cuando intenta cambiar el modo, entonces recibe "Sin permiso" y no hay cambios.

#### HU-3.2 Historial de contratos y horarios base sin reescribir el pasado · **Must**
Como RRHH, quiero que cada colaborador tenga varios periodos de servicio, contratos y tramos de horario base sin solapes, para que cambiar o cerrar uno no altere los reportes de fechas anteriores.

- **CA-3.2.1** Dado un colaborador, cuando se intenta crear un periodo de servicio, un contrato o un tramo de horario base cuyas fechas se solapan en 1 día o más con otro del mismo tipo, entonces se rechaza con "Las fechas se solapan con <tipo> del dd/mm/aaaa al dd/mm/aaaa".
- **CA-3.2.2** Dado un horario base vigente desde la fecha F1, cuando se asigna otra plantilla desde F2 > F1, entonces el tramo anterior queda cerrado en F2 − 1 y se abre uno nuevo desde F2. Los reportes de asistencia, puntualidad y tardanzas de cualquier fecha < F2 dan resultados idénticos antes y después del cambio (0 diferencias en la prueba de regresión).
- **CA-3.2.3** Dado un contrato o tramo cerrado, cuando alguien intenta extender su fin, marcarlo indefinido o borrar su cierre, entonces la acción no existe en la interfaz y el servidor la rechaza con "Los contratos cerrados no se reabren; registra un reingreso".
- **CA-3.2.4** Dado un colaborador, cuando se abre su ficha, entonces se ve una línea de tiempo con cada periodo de servicio, cada contrato (modalidad, inicio, fin y causa de cierre) y cada tramo de horario base, en orden cronológico descendente.
- **CA-3.2.5** Dados los datos actuales del ADR 007 (plantilla, inicio y término en el colaborador), cuando se aplica la migración, entonces cada colaborador conserva exactamente su horario proyectado: los reportes de los 12 meses previos a la migración no cambian (0 diferencias en la prueba comparativa).
- **CA-3.2.6** Dado el modo "Obligatorio" con un contrato de modalidad "tiempo determinado" cuya fecha de término llegó, cuando el colaborador sigue marcando después de esa fecha, entonces la ficha muestra la alerta "Contrato vencido con colaborador en servicio (Art. 73: se reputa por tiempo indefinido)". El sistema no convierte el contrato de forma automática (ver P5).

#### HU-3.3 Registrar una Novedad de terminación individual · **Must**
Como RRHH, quiero dar de baja a un colaborador solo mediante una Novedad con su causa legal, para que la terminación quede documentada según la Ley 16-92.

- **CA-3.3.1** Dado cualquier punto de baja existente (interruptor Activo/Inactivo, baja lógica de "Eliminar", `active:false` en el modal de Turnos), cuando se usa, entonces abre el flujo de Novedad. No existe ninguna otra forma de pasar a un colaborador a inactivo. Una búsqueda en las acciones del servidor encuentra 0 rutas que desactiven sin Novedad.
- **CA-3.3.2** Dado el formulario de Novedad, cuando se elige el tipo, entonces solo se ofrecen los tipos del catálogo del Anexo A, y el formulario pide los campos obligatorios de ese tipo (columna "Datos que registra").
- **CA-3.3.3** Dados los campos comunes obligatorios (tipo, fecha efectiva, quién inicia, nota de 5 a 500 caracteres), cuando falta alguno, entonces no se registra y se marca el campo.
- **CA-3.3.4** Dado un tipo con plazo legal de comunicación (desahucio, despido o dimisión: 48 horas, Arts. 77, 91 y 100), cuando se registra, entonces la Novedad muestra "Comunicar al Ministerio de Trabajo antes de dd/mm/aaaa hh:mm" y el estado "Comunicación pendiente" hasta que se registre la fecha de depósito.
- **CA-3.3.5** Dado un desahucio ejercido por el empleador, cuando se registra, entonces se muestra el preaviso mínimo legal según la antigüedad del periodo de servicio vigente: 0 días si es menor de 3 meses, 7 si va de 3 a 6 meses, 14 si va de más de 6 meses a 1 año y 28 si supera 1 año (Art. 76). Si el preaviso registrado es menor, aparece la advertencia "Preaviso omitido o insuficiente (Art. 79)".
- **CA-3.3.6** Dado un desahucio ejercido por el empleador, cuando el usuario declara que el colaborador está de vacaciones, en suspensión por causa inherente a su persona, embarazada o hasta 3 meses después del parto, o protegido por fuero sindical, entonces el registro se bloquea con la referencia "El desahucio no surte efecto (Art. 75, 232 y 392)". La declaración es obligatoria para registrar el desahucio.
- **CA-3.3.7** Dado un despido, cuando se registra, entonces se exigen:
  - la causa del Art. 88, elegida de una lista;
  - la fecha en que el empleador conoció la falta;
  - la fecha del despido.

  Si entre ambas fechas hay más de 15 días, aparece la advertencia "Posible caducidad (Art. 90)". Si se declara embarazo, posparto de hasta 6 meses o fuero sindical, se exige además registrar la autorización previa (Art. 233: Departamento de Trabajo; Art. 391: Corte de Trabajo).
- **CA-3.3.8** Dado un despido o una dimisión con la comunicación ya registrada, cuando alguien intenta cambiar la causa, entonces se rechaza con "La causa no puede modificarse después de comunicada (Art. 92)".
- **CA-3.3.9** Dada una Novedad registrada, cuando se edita, entonces:
  - solo se pueden cambiar los datos complementarios (fechas de comunicación y depósito, número o referencia del documento, preaviso otorgado), con una nota obligatoria y una entrada de auditoría con antes y después;
  - el tipo, la causa (si ya se comunicó), la fecha efectiva y el colaborador no se pueden editar.
- **CA-3.3.10** Dada una Novedad con fecha efectiva E, cuando se confirma, entonces, en una única operación todo-o-nada:
  - el periodo de servicio vigente, el contrato vigente (si existe) y el tramo de horario base quedan cerrados en E;
  - se eliminan los turnos y excepciones con fecha > E, con el helper compartido;
  - el colaborador pasa a inactivo desde E + 1;
  - queda una entrada de auditoría por cada efecto.
- **CA-3.3.11** Dada una fecha efectiva E futura (por ejemplo, el fin del preaviso), cuando se registra la Novedad, entonces el colaborador sigue activo y puede marcar hasta E inclusive. En la tabla de Colaboradores aparece el badge "En preaviso hasta dd/mm", y el día E + 1 pasa a inactivo sin intervención manual.
- **CA-3.3.12** Dada una fecha efectiva E cuando existen marcajes del colaborador con fecha > E, cuando se intenta registrar la Novedad, entonces se bloquea y se listan esos marcajes (fecha, tipo y estado). La regla definitiva está en P6.
- **CA-3.3.13** Dado un colaborador inactivo desde E + 1, cuando intenta iniciar sesión o marcar (BYOD o quiosco), entonces el acceso se rechaza con "Colaborador sin relación laboral vigente" y no se crea ningún marcaje.
- **CA-3.3.14** Dados los reportes de asistencia, puntualidad, tardanzas y nómina de fechas ≤ E, cuando se registra la Novedad, entonces sus resultados son idénticos antes y después (0 diferencias).
- **CA-3.3.15** Dado un SUPERVISOR, cuando intenta registrar una Novedad, entonces no ve la acción y el servidor responde "Sin permiso". Pueden registrar Novedades ADMIN y HR (ver P7).

#### HU-3.4 Novedades de terminación en lote · **Must**
Como RRHH, quiero aplicar la misma terminación a varios colaboradores a la vez, para atender cierres, reducciones de personal o vencimientos colectivos sin repetir el trabajo.

- **CA-3.4.1** Dados entre 1 y 200 colaboradores activos seleccionados en la tabla, cuando se elige "Registrar novedad de terminación", entonces se pide un tipo, una fecha efectiva y una nota únicos para todo el lote.
- **CA-3.4.2** Dado el lote, cuando se elige el tipo, entonces solo se ofrecen los tipos marcados "Lote: Sí" en el Anexo A. Dimisión, muerte, incapacidad y despido no están disponibles en lote (ver P8).
- **CA-3.4.3** Dado el lote, cuando se pulsa "Revisar", entonces se muestra una vista previa por colaborador con "Apto" o "Bloqueado: <motivo>", aplicando las mismas reglas de HU-3.3 de forma individual (antigüedad y preaviso de cada uno, marcajes posteriores, protecciones del Art. 75).
- **CA-3.4.4** Dado que hay al menos 1 colaborador "Bloqueado", cuando se intenta confirmar, entonces la confirmación se deshabilita hasta que el usuario lo quite de la selección. El lote es todo-o-nada, igual que en la Etapa 2.
- **CA-3.4.5** Dado un lote confirmado de N colaboradores, cuando termina, entonces existen exactamente N Novedades individuales, cada una con su propio identificador, el usuario, la fecha y la nota, y N entradas de auditoría de Novedad. Si falla una sola, no se crea ninguna.
- **CA-3.4.6** Dado un lote de 200 colaboradores, cuando se confirma, entonces la operación termina en ≤ 15 s, el mismo límite de transacción usado en la Etapa 2.

#### HU-3.5 Reingreso de un colaborador · **Must**
Como RRHH, quiero reactivar a un colaborador que vuelve, con un contrato nuevo (o sin contrato si la empresa no los usa), para conservar intacto el historial anterior.

- **CA-3.5.1** Dado un colaborador inactivo con todos sus periodos cerrados y el último cerrado en E, cuando se registra un reingreso con fecha de ingreso I ≥ E + 1, entonces se abre un nuevo periodo de servicio desde I, y el colaborador queda activo desde I.
- **CA-3.5.2** Dado el modo "Obligatorio", cuando se registra el reingreso, entonces exige crear un contrato nuevo (modalidad, inicio = I, fin o indefinido). El contrato anterior sigue cerrado y sin cambios en todos sus campos.
- **CA-3.5.3** Dado el modo "Opcional", cuando se registra el reingreso sin contrato, entonces el colaborador queda activo con "Sin contrato".
- **CA-3.5.4** Dada una fecha I ≤ E, cuando se intenta el reingreso, entonces se rechaza con "La fecha de reingreso debe ser posterior al dd/mm/aaaa".
- **CA-3.5.5** Dado un reingreso, cuando se completa, entonces el colaborador conserva su código interno y su cédula, y la antigüedad mostrada para el preaviso cuenta solo desde I (ver P9).
- **CA-3.5.6** Dado un reingreso en lote de 1 a 200 colaboradores con la misma fecha I, la misma modalidad y el mismo horario base opcional, cuando se confirma, entonces se crea un registro de reingreso por colaborador, con la misma regla todo-o-nada y vista previa de HU-3.4.
- **CA-3.5.7** Dado un reingreso, cuando se completa, entonces la plantilla biométrica, el PIN y los dispositivos vinculados quedan según la regla que resuelva P10. Hasta entonces se exige un nuevo enrolamiento con consentimiento (Ley 172-13).

#### HU-3.6 Consulta y reporte de Novedades · **Should**
Como RRHH o auditor, quiero ver y exportar todas las Novedades, para responder ante el Ministerio de Trabajo y ante el contador.

- **CA-3.6.1** Dado el reporte de Novedades, cuando se filtra por rango de fechas, tipo, sucursal o estado de comunicación, entonces se listan las Novedades que coinciden, con columnas colaborador, cédula, tipo, causa, fecha efectiva, quién inicia, fecha límite de comunicación, fecha de depósito, nota y usuario.
- **CA-3.6.2** Dada una lista filtrada, cuando se exporta a CSV, entonces el archivo trae las mismas filas y columnas que la vista (prueba con 100 Novedades: 100 filas).
- **CA-3.6.3** Dada una Novedad con comunicación pendiente cuyo plazo vence en ≤ 24 h, cuando se abre la lista, entonces aparece marcada como "Por vencer". Si el plazo ya venció sin depósito, aparece como "Vencida (Art. 93/100: se reputa sin justa causa)".

#### HU-3.7 Bajas existentes antes de esta etapa · **Must**
Como dueño, quiero que los colaboradores ya inactivos tengan un registro coherente, para que la regla "toda baja tiene Novedad" sea verificable desde el primer día.

- **CA-3.7.1** Dado cada colaborador inactivo antes de la migración, cuando esta se aplica, entonces queda con una Novedad de tipo "Baja previa sin causa registrada". Esa Novedad es de solo lectura, tiene como fecha efectiva la última fecha de desactivación auditada (o la fecha de migración si no hay auditoría) y su causa se puede completar una vez con nota (ver P11).
- **CA-3.7.2** Después de la migración, cuando se cuentan los colaboradores inactivos sin Novedad, entonces el resultado es 0.

### Bloque B — Desactivación de sucursales

#### HU-3.8 Desactivar una sucursal · **Must**
Como ADMIN, quiero desactivar una sucursal cerrada sin perder su historial, para retirarla de la operación diaria.

- **CA-3.8.1** Dada una sucursal activa, cuando el ADMIN pulsa "Desactivar" e ingresa una nota de 5 a 500 caracteres, entonces queda inactiva y se registra una auditoría con la nota, el usuario y la fecha.
- **CA-3.8.2** Dada una sucursal con colaboradores **activos** asignados (N ≥ 1), cuando se intenta desactivarla, entonces se bloquea y se listan los N colaboradores, con la acción "Reasignar todos a <sucursal activa>". Esa reasignación usa el lote de la Etapa 2 y deja una auditoría por colaborador. Solo cuando N = 0 se permite desactivar.
- **CA-3.8.3** Dada una sucursal que es el ámbito de M supervisores (M ≥ 1), cuando se intenta desactivarla, entonces se bloquea hasta reasignar o quitar el ámbito de esos M usuarios.
- **CA-3.8.4** Dada la única sucursal activa de la empresa, cuando se intenta desactivarla, entonces se rechaza con "La empresa debe tener al menos una sucursal activa" (ver P12).
- **CA-3.8.5** Dada una sucursal inactiva, cuando se abre cualquier selector o filtro de sucursal (Colaboradores, Turnos, Asistencia, Reportes, Dispositivos, modales de alta o lote), entonces no aparece por defecto. Activando el filtro "Incluir inactivas", aparece con el badge "Inactiva". En Reportes se puede filtrar para consultar su historial.
- **CA-3.8.6** Dada una sucursal inactiva, cuando un dispositivo emparejado a ella o un colaborador intenta marcar en ella, entonces el marcaje se rechaza con "Sucursal inactiva" y no se crea ningún registro (0 marcajes con fecha posterior a la desactivación).
- **CA-3.8.7** Dada una sucursal inactiva, cuando se intenta generar un QR u OTP de emparejamiento o completar uno ya emitido, entonces se rechaza. Los dispositivos vinculados quedan revocados en el momento de desactivar (ver P13).
- **CA-3.8.8** Dada una sucursal inactiva, cuando se consultan reportes, nómina o auditoría de fechas anteriores, entonces sus marcajes y colaboradores históricos aparecen igual que antes (0 diferencias).
- **CA-3.8.9** Dados los marcajes pendientes de revisión de una sucursal desactivada, cuando se abre Asistencia, entonces siguen visibles y se pueden aprobar o rechazar con nota.
- **CA-3.8.10** Dado un HR o un SUPERVISOR, cuando intenta desactivar o reactivar, entonces no ve la acción y el servidor responde "Sin permiso", igual que la regla de "Eliminar" de la Etapa 2.

#### HU-3.9 Reactivar una sucursal · **Must**
Como ADMIN, quiero reactivar una sucursal, para reabrir una sede sin recrearla.

- **CA-3.9.1** Dada una sucursal inactiva, cuando el ADMIN pulsa "Reactivar" con nota de 5 a 500 caracteres, entonces vuelve a aparecer en selectores y acepta marcajes nuevos, y se registra una auditoría.
- **CA-3.9.2** Dada una reactivación, cuando termina, entonces ningún dispositivo revocado se restablece solo: hay que emparejarlo de nuevo. Los colaboradores no se reasignan de vuelta.

### Bloque C — Cuenta multi-empresa (Punto 9)

#### HU-3.10 Ver y cambiar de empresa desde el ícono Store · **Must**
Como usuario con acceso a varias empresas, quiero cambiar de empresa desde el ícono Store de la esquina superior izquierda, para administrarlas sin cerrar sesión.

- **CA-3.10.1** Dado un usuario con K ≥ 1 membresías activas, cuando pulsa el ícono Store, entonces ve la lista de las K empresas (nombre y su rol en cada una), con la empresa activa marcada.
- **CA-3.10.2** Dada la lista, cuando elige otra empresa, entonces en ≤ 2 clics y ≤ 3 s (p95) la interfaz muestra los datos de la empresa elegida, y se registra en la auditoría de **ambas** empresas un evento de cambio de empresa con el usuario, el origen, el destino y la fecha.
- **CA-3.10.3** Dado un usuario con K = 1, cuando pulsa el ícono, entonces solo ve su empresa y la acción "Crear nueva empresa".
- **CA-3.10.4** Dado un nuevo inicio de sesión, cuando entra, entonces aterriza en la última empresa activa que usó, si su membresía sigue activa. Si no, aterriza en otra empresa con membresía activa.
- **CA-3.10.5** Dado que la empresa activa cambió, cuando se navega por cualquier módulo, entonces sus permisos son los del rol de su membresía en esa empresa. Un usuario ADMIN en A y SUPERVISOR en B solo ve en B los módulos de SUPERVISOR.

#### HU-3.11 Crear una nueva empresa desde la cuenta · **Must**
Como dueño de varias razones sociales, quiero crear otra empresa desde mi cuenta, para no registrar una cuenta nueva por cada RNC.

- **CA-3.11.1** Dado el menú Store, cuando se pulsa "Crear nueva empresa" y se completan los mismos campos obligatorios que exige hoy el registro de empresa, más una sucursal inicial, entonces se crea la empresa y su sucursal, y el usuario queda con membresía ADMIN en ella, todo en una operación todo-o-nada.
- **CA-3.11.2** Dada la creación, cuando termina, entonces la nueva empresa pasa a ser la activa y se audita su creación.
- **CA-3.11.3** Dada la nueva empresa, cuando se consulta cualquier módulo, entonces no contiene ningún colaborador, sucursal adicional, turno, notificación ni configuración copiada de otra empresa (0 registros heredados).
- **CA-3.11.4** Dado que aún no hay planes comerciales, cuando se crea una empresa, entonces no se aplica ningún límite de cantidad. El punto queda en P14.

#### HU-3.12 Aislamiento al cambiar de empresa en sesión · **Must**
Como dueño del producto, quiero que cambiar de empresa nunca mezcle datos de otro tenant, para cumplir con la confidencialidad de cada cliente.

- **CA-3.12.1** Dada una pestaña abierta con la empresa A y otra en la que el usuario cambió a B, cuando la pestaña de A envía cualquier acción de escritura, entonces se rechaza con "La empresa activa cambió; recarga la página", hay 0 escrituras en A y en B, y la pestaña recarga en B.
- **CA-3.12.2** Dado un cambio de A a B, cuando se muestran listas, filtros guardados, selecciones de lote, drawer de notificaciones o cachés de vista, entonces no queda ningún dato de A visible en B (verificado en las pantallas Colaboradores, Turnos, Asistencia, Reportes, Sucursales, Dispositivos y Notificaciones).
- **CA-3.12.3** Dado un usuario cuya membresía en la empresa activa fue desactivada, cuando hace su siguiente petición, entonces pierde el acceso a esa empresa y pasa a otra con membresía activa, o al login si no tiene ninguna.
- **CA-3.12.4** Dado un usuario sin membresía en la empresa X, cuando intenta cambiar a X manipulando la petición, entonces se rechaza, no cambia la empresa activa y se audita el intento.
- **CA-3.12.5** Dada la suite de aislamiento, cuando se ejecuta sobre todas las acciones de servidor existentes con dos empresas de prueba, entonces hay 0 lecturas o escrituras cruzadas.

#### HU-3.13 Configuración por empresa independiente · **Should**
Como ADMIN de varias empresas, quiero que cada empresa tenga su propia configuración, incluido el modo de contrato, para operar razones sociales con políticas distintas.

- **CA-3.13.1** Dadas las empresas A ("Contrato obligatorio") y B ("Opcional"), cuando se cambia la configuración de A, entonces la de B no cambia, y las reglas de HU-3.1 se aplican según la empresa activa.

### Bloque D — Centro de notificaciones (Punto 10)

#### HU-3.14 Notificaciones reales con contador · **Must**
Como usuario administrativo, quiero ver mis notificaciones reales de la empresa activa y cuántas no he leído, para atender lo pendiente.

- **CA-3.14.1** Dado el drawer de notificaciones, cuando se abre, entonces muestra solo las notificaciones del usuario en la empresa activa, de la más reciente a la más antigua, sin ningún dato de ejemplo fijo.
- **CA-3.14.2** Dadas U notificaciones no leídas, cuando se ve la campana, entonces el badge muestra U si 1 ≤ U ≤ 99, "99+" si U > 99, y no aparece si U = 0.
- **CA-3.14.3** Dados dos usuarios de la misma empresa, cuando uno marca una notificación como leída, entonces el estado de lectura del otro no cambia.
- **CA-3.14.4** Dado el catálogo inicial de eventos (P15), cuando ocurre cada evento, entonces se genera una notificación con título, descripción y enlace al registro. Catálogo propuesto:
  - Novedad con comunicación pendiente a ≤ 24 h del plazo;
  - plazo de comunicación vencido;
  - contrato de tiempo determinado que vence en ≤ 7 días;
  - sucursal desactivada o reactivada;
  - nueva empresa creada.

#### HU-3.15 Marcar una como leída · **Must**
- Como usuario, quiero marcar una notificación como leída, para limpiar lo que ya atendí.
- **CA-3.15.1** Dada una notificación no leída, cuando se pulsa sobre ella, entonces se marca como leída y se navega a su enlace. El badge baja en 1 sin recargar la página.
- **CA-3.15.2** Dada una notificación no leída, cuando se pulsa su botón "Marcar como leída", entonces se marca como leída sin navegar.

#### HU-3.16 Marcar varias como leídas · **Must**
- Como usuario, quiero seleccionar varias notificaciones y marcarlas como leídas, para limpiar en bloque.
- **CA-3.16.1** Dadas S notificaciones seleccionadas con casillas (S ≥ 1), cuando se pulsa "Marcar S como leídas", entonces las S quedan leídas, las no seleccionadas no cambian y el badge baja en el número de no leídas que había entre las S.
- **CA-3.16.2** Dada una selección con S = 0, cuando se ve la barra, entonces la acción está deshabilitada.

#### HU-3.17 Marcar todas como leídas · **Must**
- Como usuario, quiero marcar todas como leídas de una vez, para empezar limpio.
- **CA-3.17.1** Dadas U no leídas en la empresa activa, cuando se pulsa "Marcar todas como leídas", entonces las U quedan leídas, el badge desaparece y las notificaciones del mismo usuario en **otras** empresas no cambian.
- **CA-3.17.2** Dadas 500 notificaciones no leídas, cuando se marca todo, entonces la operación termina en ≤ 2 s.

#### HU-3.18 Indicadores por empresa en el selector · **Could**
- Como usuario multi-empresa, quiero ver en el selector Store cuántas notificaciones no leídas tengo en cada empresa, para saber dónde hay pendientes.
- **CA-3.18.1** Dadas varias empresas con no leídas, cuando se abre el selector, entonces cada empresa muestra su conteo, con la misma regla del badge.

#### HU-3.19 Volver a marcar como no leída · **Could**
- **CA-3.19.1** Dada una notificación leída, cuando se pulsa "Marcar como no leída", entonces vuelve a no leída y el badge sube en 1.

---

## 5. Prioridad MoSCoW (resumen)

| Bloque | Must | Should | Could | Won't (esta etapa) |
|---|---|---|---|---|
| A Novedades y contratos | HU-3.1, 3.2, 3.3, 3.4, 3.5, 3.7 | HU-3.6 | Adjuntos de documentos (carta, acuse del MT) | Cálculo de prestaciones |
| B Sucursales | HU-3.8, 3.9 | — | — | Borrado físico de sucursales con historial |
| C Multi-empresa | HU-3.10, 3.11, 3.12 | HU-3.13 | — | Invitar usuarios de otra cuenta, transferir empresas |
| D Notificaciones | HU-3.14, 3.15, 3.16, 3.17 | — | HU-3.18, 3.19 | Canales externos (correo, WhatsApp, push) |

---

## 6. Casos borde

| # | Caso | Comportamiento esperado | CA |
|---|---|---|---|
| CB-1 | Lote con un colaborador ya inactivo o con Novedad futura pendiente | Aparece "Bloqueado: ya tiene novedad"; el lote no se confirma hasta quitarlo | CA-3.4.3, 3.4.4 |
| CB-2 | Lote mixto en el que un colaborador tiene menos de 3 meses y otro más de 1 año | Cada Novedad guarda su propio preaviso mínimo legal (0 y 28 días) | CA-3.4.3, 3.3.5 |
| CB-3 | Falla en el colaborador 150 de 200 | Todo-o-nada: 0 Novedades creadas y el error identifica al colaborador | CA-3.4.5 |
| CB-4 | Reingreso el mismo día de la baja | Se rechaza; el reingreso mínimo es E + 1 | CA-3.5.4 |
| CB-5 | Reingreso de un colaborador cuya sucursal anterior está inactiva | Se exige elegir una sucursal activa | CA-3.8.5, 3.5.1 |
| CB-6 | Empresa sin contratos: "baja" | La Novedad cierra el periodo de servicio y el horario base; el colaborador pasa a inactivo. Las causas legales son las mismas, porque la relación laboral existe aunque no haya contrato escrito (a validar con abogado) | CA-3.3.10 |
| CB-7 | Empresa sin contratos que pasa a "Obligatorio" con activos sin contrato | Bloqueo con lista | CA-3.1.4 |
| CB-8 | Contrato de tiempo determinado vencido con el colaborador marcando | Alerta Art. 73, sin conversión automática | CA-3.2.6 |
| CB-9 | Sucursal con colaboradores activos | Bloqueo y reasignación en lote antes de desactivar | CA-3.8.2 |
| CB-10 | Sucursal con colaboradores **inactivos** únicamente | Se permite desactivar; los inactivos conservan la sucursal histórica | CA-3.8.8 |
| CB-11 | Quiosco con sesión abierta en una sucursal que se desactiva | El siguiente marcaje se rechaza con "Sucursal inactiva" | CA-3.8.6 |
| CB-12 | Pestaña en empresa A después de cambiar a B | Escritura rechazada y recarga en B | CA-3.12.1 |
| CB-13 | Lote seleccionado en A antes del cambio de empresa | La selección se descarta; 0 elementos de A en B | CA-3.12.2 |
| CB-14 | Membresía revocada a mitad de sesión | Salida a otra empresa o al login | CA-3.12.3 |
| CB-15 | Notificación cuyo enlace apunta a un registro de otra empresa o ya eliminado | No navega fuera del tenant; muestra "El registro ya no está disponible" y la marca como leída | CA-3.14.1 |
| CB-16 | Desahucio con fecha efectiva futura y luego un despido antes de esa fecha | Pendiente de definir (P16); mientras tanto, se bloquea una segunda Novedad sobre el mismo periodo | — |
| CB-17 | Muerte del trabajador registrada por RRHH | "Quién inicia" = no aplica; se pide el beneficiario de la asistencia económica (Art. 82.2) como dato informativo | Anexo A |

---

## 7. Fuera de alcance

- Cálculo monetario de prestaciones laborales (preaviso, cesantía, asistencia económica, vacaciones, salario de Navidad, salarios caídos, penalidad del Art. 86). **Justificación:** depende de salarios promedio, del divisor 23.83 y de una reforma del Código de Trabajo aún no promulgada (Anexo A.3). Requiere validación de un contador colegiado. En esta etapa solo se capturan los datos y las fechas límite.
- Generación de cartas, formularios oficiales o envío electrónico al Ministerio de Trabajo.
- Adjuntos de documentos a la Novedad (Could, ver la sección 5).
- Suspensión del contrato (Arts. 51 y siguientes), licencias e incapacidades temporales que no terminan la relación laboral.
- Seguimiento judicial (demanda, sentencia, calificación de justificado o injustificado por el tribunal).
- Novedades no terminales (aumentos, cambios de puesto, amonestaciones).
- Planes comerciales y sus límites de empresas, sucursales y colaboradores.
- Invitar a otros usuarios a una empresa, transferir la propiedad, eliminar o desactivar empresas.
- Colaboradores en varias empresas a la vez y login sin empresa (Etapa 4).
- Notificaciones por correo, WhatsApp o push; preferencias de notificación por usuario.
- Concurrencia optimista R3-M1 (deuda P2 separada), salvo que el ADR decida absorberla.

## 8. Métricas de éxito

| Métrica | Umbral | Verificación |
|---|---|---|
| Colaboradores inactivos sin Novedad | 0 | Consulta de conteo posterior a la migración y después de 30 días de uso |
| Rutas de baja sin Novedad | 0 | Revisión de código y tests sobre las acciones de servidor |
| Diferencias en reportes históricos tras una Novedad, un cambio de horario base o un reingreso | 0 diferencias en un set de 50 colaboradores × 12 meses | Prueba comparativa antes y después |
| Novedades con fecha de depósito registrada dentro de las 48 h | ≥ 90 % a 60 días del lanzamiento (línea base desde el lanzamiento) | Reporte de Novedades |
| Marcajes aceptados en sucursales inactivas | 0 | Consulta de marcajes con fecha > desactivación |
| Lecturas o escrituras cruzadas entre empresas | 0 | Suite de aislamiento (CA-3.12.5) |
| Cambio de empresa | ≤ 2 clics y ≤ 3 s p95 | Medición en staging |
| Marcar todas como leídas (500) | ≤ 2 s | Prueba de rendimiento |
| Usuarios con ≥ 2 empresas a 90 días | Sin umbral hasta definir planes (P14) | Conteo de membresías |

---

## 9. Propuesta de división: 3A y 3B

`[Probable]` La etapa completa tiene 19 historias, 4 bloques y 3 migraciones de datos con riesgo distinto (historial de contratos, `Branch.active` y membresías). Hacerlas en un solo ciclo repetiría la experiencia de la Etapa 2, que necesitó 5 rondas de QA y 5 de CR con un alcance menor `[Seguro]`.

| Sub-etapa | Contenido | Justificación |
|---|---|---|
| **3A — Integridad laboral** | Bloques A y B (HU-3.1 a 3.9) | Resuelve la limitación conocida que hoy reescribe el historial (R3-I2, R4-I1, R5-M1) y alinea las bajas con la Ley 16-92. La desactivación de sucursales comparte el patrón "dar de baja con trazabilidad" y la reasignación en lote. No depende de multi-empresa, porque la configuración ya es por empresa. |
| **3B — Multi-empresa y notificaciones** | Bloques C y D (HU-3.10 a 3.19) | Toca la sesión y el aislamiento de tenant en todo el sistema, así que conviene sobre un dominio ya estable. Las notificaciones aprovechan los eventos de 3A (plazos de 48 h, contratos por vencer) para no nacer vacías. |

Si el dueño prefiere respetar el orden original de la hoja de ruta (Puntos 9 y 10 primero), se invierte 3A↔3B. El costo es que el catálogo de notificaciones arranca sin los eventos de Novedades (P1).

---

## 10. Preguntas abiertas para el dueño

- **P1** ¿Aprueba dividir en 3A (Novedades, contratos y sucursales) y 3B (multi-empresa y notificaciones), en ese orden?
- **P2** ¿Confirma el glosario: el "periodo de servicio" existe siempre y el "contrato" es una capa opcional? ¿El horario base pasa a ser versionado e independiente del contrato?
- **P3** Al pasar a "Contrato obligatorio" con activos sin contrato, ¿se bloquea (propuesta) o se crea un contrato indefinido automático desde la fecha de ingreso?
- **P4** ¿Qué modalidades de contrato se ofrecen: indefinido, tiempo determinado, obra o servicio? ¿Alguna más (por ejemplo, prueba o temporada)? (A validar con abogado.)
- **P5** Contrato de tiempo determinado vencido y el colaborador sigue trabajando (Art. 73): ¿solo alerta (propuesta) o conversión automática a indefinido?
- **P6** Si hay marcajes posteriores a la fecha efectiva, ¿se bloquea (propuesta), se anulan con nota o se permite?
- **P7** ¿Quién puede registrar Novedades: ADMIN y HR (propuesta)? ¿HR puede registrar despidos?
- **P8** ¿Qué tipos se permiten en lote? Propuesta: cierre o reducción de personal, vencimiento del término, conclusión de obra y desahucio del empleador. ¿Se admite despido en lote?
- **P9** En el reingreso, ¿la antigüedad empieza de cero (propuesta) o se acumula cuando no se pagaron prestaciones? (A validar con abogado.)
- **P10** En el reingreso, ¿se conservan la plantilla biométrica, el PIN y los dispositivos, o se exige re-enrolamiento con nuevo consentimiento (propuesta)?
- **P11** Bajas previas a esta etapa: ¿basta la Novedad "Baja previa sin causa registrada" (propuesta) o RRHH debe completar la causa real de cada una?
- **P12** ¿Toda empresa debe tener al menos una sucursal activa?
- **P13** ¿Los dispositivos de una sucursal desactivada se revocan (propuesta) o solo se suspenden y se restablecen al reactivarla?
- **P14** ¿Hay límite de empresas por cuenta mientras no existan planes? Propuesta: sin límite.
- **P15** ¿Aprueba el catálogo inicial de eventos de notificación de CA-3.14.4? ¿Por cuánto tiempo se conservan las notificaciones?
- **P16** ¿Una Novedad futura (por ejemplo, un desahucio en preaviso) puede sustituirse por otra (por ejemplo, un despido o la muerte) antes de su fecha efectiva? ¿Cómo se anula una Novedad registrada por error, sabiendo que los contratos no se reabren?
- **P17** ¿El plazo de 48 h se cuenta en horas naturales, o se ajusta cuando vence en fin de semana o feriado? (Ver TC/1695/25; a validar con abogado.)
- **P18** ¿El modo de contrato se fija al crear la empresa? ¿Cuál es el valor por defecto para las empresas existentes? Propuesta: "Opcional", para no bloquear a nadie.

---

## Anexo A — Causas de terminación según el Código de Trabajo (Ley 16-92)

> Estado legal: `[Seguro]` La Ley 16-92 está vigente. `[Probable]` Una reforma del Código de Trabajo aprobada por la Cámara de Diputados en primera lectura (mayo de 2026) no llegó a promulgarse, y el proyecto se reintrodujo el 28 de agosto de 2026. Según la prensa, no modifica la cesantía ni el Art. 86. **Hay que revisar el estado de la reforma antes del ADR.** La ley dice "Departamento de Trabajo o autoridad local"; hoy esa función corresponde al Ministerio de Trabajo.

### A.1 Catálogo de tipos de Novedad

**Campos comunes a todos los tipos:**
- tipo;
- fecha efectiva;
- quién inicia: empleador, trabajador, ambos o no aplica;
- nota (5-500);
- usuario y fecha de registro.

| Tipo | Clase | Artículo | Datos específicos que registra | Plazo de comunicación | Lote |
|---|---|---|---|---|---|
| Mutuo consentimiento | Sin responsabilidad | Art. 68.1, Art. 71 | Fecha del acuerdo; ante quién se formalizó (Departamento o Ministerio de Trabajo, o Notario); referencia del acta | No aplica. Validez solo si se hace ante esas autoridades (Art. 71) | No |
| Conclusión de la obra o servicio | Sin responsabilidad | Art. 68.2, Art. 72 | Obra o servicio; fecha de conclusión; modalidad de contrato = obra o servicio | A validar con abogado | Sí |
| Vencimiento del término | Sin responsabilidad | Art. 68.2, Art. 73 | Fecha de término pactada; constancia de que no continuó prestando servicios (si continúa, el contrato se reputa indefinido) | A validar con abogado | Sí |
| Caso fortuito o fuerza mayor | Sin responsabilidad | Art. 74 | Descripción del hecho; fecha | A validar con abogado | Sí |
| Muerte del trabajador | Sin responsabilidad (imposibilidad de ejecución) | Art. 68.3, Art. 82.2, Art. 212 | Fecha de defunción; beneficiario designado ante el Departamento de Trabajo o Notario, o el orden legal (cónyuge e hijos menores, después padres o abuelos, después herederos) | No aplica | No |
| Incapacidad física o mental, o inhabilitación del trabajador | Sin responsabilidad | Art. 82.2 | Tipo de incapacidad; fecha; referencia del soporte (sin almacenar datos médicos sensibles: a validar con abogado por la Ley 172-13) | No aplica | No |
| Enfermedad o ausencia justificada por 1 año | Sin responsabilidad | Art. 82.3 | Fecha del primer día de ausencia; fecha en que se cumple 1 año | No aplica | No |
| Muerte o incapacidad del empleador con fin de la empresa | Sin responsabilidad | Art. 82.1 | Fecha; constancia de terminación de la empresa | A validar con abogado | Sí |
| Quiebra con cierre, cierre o reducción definitiva de personal | Sin responsabilidad | Art. 82.4, Art. 56 | Motivo (quiebra, cierre, reducción); **autorización del Departamento de Trabajo** (número y fecha) | Autorización previa (procedimiento del Art. 56; a validar con abogado) | Sí |
| Desahucio ejercido por el empleador | Con responsabilidad | Art. 69.1, Arts. 75-80, 86 | Fecha de notificación escrita al trabajador; días de preaviso otorgados frente al mínimo legal (Art. 76); preaviso trabajado o pagado; fecha de depósito en el Departamento de Trabajo; fecha límite de pago (fecha efectiva + 10 días, Art. 86); declaración de ausencia de las protecciones del Art. 75 (vacaciones, suspensión, embarazo o posparto de 3 meses según el Art. 232, fuero sindical según el Art. 392). Sin causa (por definición) | **48 h** tras la comunicación al trabajador (Art. 77) | Sí |
| Desahucio ejercido por el trabajador ("renuncia") | Con responsabilidad | Art. 69.1, Arts. 75-76 | Fecha de recepción de la comunicación; preaviso dado por el trabajador | A validar con abogado si el empleador debe depositarlo | No |
| Despido | Con responsabilidad | Art. 69.2, Arts. 87-95 | Causa del Art. 88 (lista de 19 ordinales); fecha en que se conoció la falta (caducidad de 15 días, Art. 90); fecha del despido; fecha de comunicación al trabajador y de depósito en el Departamento de Trabajo; causa inmutable después de comunicada (Art. 92); autorización previa si hay embarazo o posparto de 6 meses (Art. 233) o fuero sindical (Art. 391, Corte de Trabajo) | **48 h** (Art. 91). Si no se comunica, se reputa sin justa causa (Art. 93) | No (P8) |
| Dimisión | Con responsabilidad | Art. 69.3, Arts. 96-102 | Causa del Art. 97 (lista de 14 ordinales) alegada por el trabajador; fecha de dimisión; fecha de recepción por el empleador; si el trabajador la presentó ante la autoridad de trabajo | El **trabajador** la comunica en 48 h (Art. 100); el sistema solo registra la recepción. Caducidad de 15 días (Art. 98) | No |
| Baja previa sin causa registrada | Técnica (migración) | — | Fecha efectiva estimada; procedencia | No aplica | — |

**Notas sobre la tipología del dueño.**
- "Fin de contrato" corresponde a vencimiento del término, conclusión de la obra o servicio, o mutuo consentimiento, según el caso.
- "Renuncia" corresponde, en la ley, al desahucio ejercido por el trabajador, o a la dimisión si alega una justa causa.
- "Fallecimiento" corresponde a la muerte del trabajador (Art. 82.2).
- Jubilación o pensión no aparece como causa en los artículos verificados: **a validar con abogado** (Ley 87-01).

### A.2 Impacto en prestaciones (solo datos a capturar; el cálculo queda fuera de alcance)

| Causa | Preaviso | Cesantía | Asistencia económica | Vacaciones no disfrutadas | Salario de Navidad proporcional |
|---|---|---|---|---|---|
| Mutuo consentimiento, conclusión de obra, vencimiento del término | No | No | No | Sí (Art. 184) | Sí (Art. 220) |
| Muerte o incapacidad del trabajador, ausencia de 1 año, quiebra o cierre autorizado, muerte o incapacidad del empleador con fin de la empresa | No (sustituido) | No (sustituido) | **Sí, Art. 82:** 5 días (3-6 meses), 10 días (6-12 meses), 15 días por año (>1 año) | Sí | Sí |
| Caso fortuito o fuerza mayor | A validar con abogado | A validar | A validar | Sí | Sí |
| Desahucio del empleador | Sí: 7/14/28 días o indemnización equivalente (Arts. 76, 79) | Sí (Art. 80) | No | Sí | Sí |
| Desahucio del trabajador | El trabajador debe preaviso (Art. 76); si lo omite, indemniza (Art. 79) | No (la cesantía solo aplica si el empleador ejerce el desahucio) | No | Sí | Sí |
| Despido justificado | No | No | No | Sí | Sí |
| Despido injustificado o no comunicado (declarado por tribunal) | Sí (Art. 95) | Sí (Art. 95) | No | Sí | Sí. Además hasta 6 meses de salarios caídos (Art. 95.3) |
| Dimisión justificada (tribunal) | Sí (Art. 101 → Art. 95) | Sí | No | Sí | Sí |
| Dimisión injustificada | A validar con abogado (Art. 102) | No | No | Sí | Sí |

**Datos transversales que deben quedar capturados:**
- fecha de ingreso y antigüedad del periodo de servicio;
- tipo de salario;
- fecha efectiva;
- fecha límite de pago de preaviso y cesantía (fecha efectiva + 10 días; si no se paga, 1 día de salario por cada día de retraso, Art. 86);
- fecha límite del salario de Navidad (20 de diciembre, Art. 220), con la constancia escrita del monto (Art. 221).

**Vacaciones proporcionales:** corresponden con más de 5 meses de servicio según la escala de 6 a 12 días de los Arts. 179-180. Su alcance para toda terminación antes de cumplir un año es discutido: **a validar con contador o abogado**. La participación en beneficios (Art. 223) no se verificó: **a validar**.

### A.3 Fuentes consultadas

- Ministerio de Trabajo, texto oficial del Código de Trabajo (Ley 16-92): https://mt.gob.do/wp-content/uploads/2024/07/codigo_de_trabajo.pdf
- Guzmán Ariza, texto íntegro del Código: https://drlawyer.com/espanol/leyes/codigo-de-trabajo-de-la-republica-dominicana-ley-16-92/
- Pellerano & Herrera, Ley 16-92: https://phlaw.com/es/ley-16-92-codigo-de-trabajo-de-la-republica-dominicana/
- Justia, Código de Trabajo RD: https://docs.republica-dominicana.justia.com/nacionales/codigos/codigo-de-trabajo.pdf
- Arts. 75-86 (desahucio): https://calculadoralaboral.com/codigo-de-trabajo/terminacion-del-contrato-de-trabajo-por-desahucio/
- Arts. 389-394 (fuero sindical): https://calculadoralaboral.com/codigo-de-trabajo/fuero-sindical/
- Arts. 219-222 (salario de Navidad): https://drleyes.com/codigos/codigo-de-trabajo/arts-219-al-222-salario-de-navidad/
- Asistencia económica, Art. 82: https://aprendiendoderecho.com/la-asistencia-economica/ · https://morillosurielabogados.com/en/asistencia-economica-en-caso-de-muerte-o-incapacidad-del-trabajador/
- Dimisión: https://aprendiendoderecho.com/la-dimision-laboral/
- Protección de la maternidad (Arts. 232-233): https://aprendiendoderecho.com/proteccion-de-la-maternidad/
- Código de Trabajo anotado, Arts. 95-102: https://carloshernandezcontreras.com/wp-content/uploads/2020/06/3.-C%C3%B3digo-de-Trabajo-Anotado-LHR-arts.-95-102-Tomo-1.pdf
- Tribunal Constitucional TC/1695/25 (cómputo de las 48 h): https://tribunalsitestorage.blob.core.windows.net/media/65958/tc-1695-25-tc-04-2024-1131.pdf
- Tribunal Constitucional TC/0654/23 (autorización por fuero sindical): https://tribunalsitestorage.blob.core.windows.net/media/38331/tc-0654-23-tc-04-2022-0092.pdf
- Art. 86 (penalidad): https://eldinero.com.do/300820/penalidad-del-articulo-86-es-peor-que-la-cesantia-en-el-codigo-de-trabajo/
- Vacaciones (Arts. 179-184): https://siemprealdia.co/republica-dominicana/derecho-laboral/paso-a-paso-calculo-de-vacaciones/
- Estado de la reforma laboral: https://www.diariolibre.com/politica/congreso-nacional/2026/05/20/aprueban-reforma-laboral-con-mas-licencia-de-paternidad/3540367 · https://siemprealdia.co/republica-dominicana/derecho-laboral/reforma-al-codigo-de-trabajo-en-republica-dominicana/

**A validar con abogado o contador:**
- plazos de comunicación de las causas sin responsabilidad;
- el procedimiento del Art. 56;
- el efecto en prestaciones del caso fortuito y de la dimisión injustificada;
- la jubilación como causa;
- el alcance de las vacaciones proporcionales;
- el Art. 223;
- el cómputo de las 48 h;
- el texto exacto del Art. 390.

---

Spec lista para aprobación del dueño.
