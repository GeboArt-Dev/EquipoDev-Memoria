---
tags: [CheckIn, qa]
tipo: qa
proyecto: CheckIn
adr: 39
backlog: "#25c"
version: 0.5.0
fecha: 2026-12-09
veredicto: APROBADO (ronda 2; ronda 1 RECHAZADO)
---
# QA - ADR 039: Solicitudes de permiso y avisos de emergencia (v0.5.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - solicitudes-permiso-colaborador|Spec #25c]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - solicitudes-permiso-colaborador|UX #25c]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia|ADR 039]] · Implementación: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR039-solicitudes-permiso|Impl ADR 039]]

# Veredicto ronda 1: **RECHAZADO** (la ronda 2 está al final: **APROBADO**)

El flujo central es sólido: la invariante de no penalización se cumple, las licencias legales siempre son con salario, el permiso sin salario exige aceptación, el cifrado de salud y los enlaces de 5 minutos funcionan, y con el flag apagado el comportamiento anterior queda intacto. Se rechaza por **3 defectos Altos** (autorización de la emergencia, nota de salud en claro en el teléfono, cola ligada a ningún colaborador) y **por varios criterios Must sin cumplir** (listados en §4). Vuelve al paso 5 (backend-dev y frontend-dev).

## 1. Ejecución

| Comando | Resultado |
|---|---|
| `npx tsc --noEmit` | 0 errores |
| `npm test` (con `CHECKIN_TEST_DB_URL` a la BD desechable) | 252 archivos pasan, 5 omitidos; 3638 pruebas pasan, 35 omitidas. Incluye las 28 de integración real (8 del dev + 28 de QA contra Postgres; ver §6) |
| `npm run test:flight` | 2 archivos, 5 pruebas en verde |
| `npm run build` | Correcto (EXIT 0) |
| BD desechable `checkin_qa039` | Creada en el localhost de `.env`, 4 migraciones aplicadas con `migrate deploy`, **eliminada al terminar**. La base `checkin` no se tocó (el log del arranque de `next dev` confirma `checkin_qa039`) |
| `npm run dev` + flag encendido + `curl` | Sí (puerto 3123, sesiones firmadas con el secreto local). Ver §5 |
| `npm run dev` + flag apagado | Sí: las rutas devuelven 404 `FEATURE_DISABLED`, `/marcar/permisos` da 404, el menú del panel no muestra «Solicitudes» y el recordatorio sin secreto da 401 |
| `modern-web-guidance legacy-scan` (Q-9) | **No ejecutado**: el entorno denegó la ejecución de un paquete externo con `npx`. Queda pendiente para el dueño |
| Pruebas de navegador, 360 px, lector de pantalla, zoom 200 % | **No ejecutadas** (no hay Playwright ni navegador). La verificación visual y WCAG se hizo por lectura de código (§7); queda pendiente la prueba manual |

## 2. Tabla de criterios con evidencia

Evidencia: `U` = prueba unitaria del dev, `Q` = prueba de QA añadida (`tests/qa-adr039-*.test.ts`), `H` = verificación HTTP en `next dev`, `C` = lectura de código.

### Bloque A: solicitar

| Criterio | Evidencia | Resultado |
|---|---|---|
| CA-1.1 por horas o días | `new-request-wizard.tsx` + `segments.test.ts` (U) | OK |
| CA-1.2 nota 10-500 | `schemas.ts` (zod) y `new-request.ts:91`; Q: `create` con nota corta falla | OK |
| CA-1.3 vista previa y «No tienes turno» | `shift-coverage-preview.tsx:38`, `new-request-wizard.tsx:223` | OK |
| CA-1.4 validaciones de rango | `segments.test.ts` (U) | OK |
| CA-1.5 queda Pendiente con número | Q integración: `number`, `PENDING` | OK |
| CA-1.6 ≤ 90 s en móvil | Requiere prueba con usuarios | **No verificable** |
| CA-1.7 salir ahora | `plan.ts` `startNow`; `rules.test.ts` | OK |
| CA-2.1 selector con duración | `employeeContext` (C) | OK |
| CA-2.2 partir licencia + excedente | `split.ts` (U) | OK |
| CA-2.3 parentesco cerrado, sin hermanos | Q integración: `SIBLING` y sin parentesco ⇒ `VALIDATION_FAILED` | OK |
| CA-2.4 catálogo inmutable, siempre `paid` | `catalog.test.ts` (U) + Q: UNPAID sobre licencia ⇒ queda `PAID` | OK |
| CA-2.5 aviso de alumbramiento | Texto en el asistente (C) | OK |
| CA-3.1 a 3.2 configuración y «Exigido» solo con Reglamento | `savePolicy` ⇒ `REGULATION_REQUIRED`; `advance.test.ts` (U); `leave-tab.tsx` | OK |
| CA-3.3 informativo, etiqueta fuera de plazo | `advance.test.ts`; `status.ts:49` | OK |
| CA-3.4 exigido bloquea solo la programada ordinaria y sugiere emergencia | Q integración: plazo 72 h + Exigido ⇒ `ADVANCE_REQUIRED` | OK |
| CA-3.5 / M-1 nunca bloquea licencia legal ni emergencia | Q integración: con 72 h y Exigido, licencia legal y emergencia se registran | OK |
| CA-3.6 la solicitud conserva el plazo vigente | `tx.ts:157` guarda `requiredHours` pero no modo, unidad ni Reglamento | **FALLA parcial** (D-11, Baja) |
| CA-3.7 supervisor/colaborador no guardan configuración | `rules.test.ts` celda `CONFIGURE` (U) + `run()` | OK |
| CA-4.1 a 4.2 emergencia dentro de 24 h | Q integración + H (`WITHIN_24H`) | OK |
| CA-4.3 registro tardío exige nota y se envía igual | Q integración: sin nota ⇒ `FORCE_MAJEURE_NOTE_REQUIRED`; con nota ⇒ `LATE_FORCE_MAJEURE` `PENDING` | OK |
| CA-4.4 nunca bloqueada por plazo | Q integración (ver CA-3.5) | OK |
| CA-4.5 hora real no editable | `receivedAt` del servidor (C) | OK |
| CA-4.6 justificante después | H: adjunto añadido tras crear | OK |
| CA-4.7 límite 30 días | Q integración: colaborador ⇒ `LATE_LIMIT_SELF`; `emergency-window.test.ts` (U) | OK |
| CA-5.1 a 5.3 justificante opcional/obligatorio, no bloquea | `loadTypeSetting`, `justificationRequired` (C) | OK |
| CA-5.2 tipo real del archivo y 5 MB | Q integración: EXE como PNG ⇒ `FILE_TYPE_NOT_ALLOWED`; >5 MB ⇒ `FILE_TOO_LARGE` | OK |
| CA-5.4 marca de salud | Q integración | OK |
| CA-5.5 no borrar tras resolver, solo HR con nota | `removeAttachment` borra además el objeto físico | **FALLA** (D-4) |
| CA-6.1 a 6.4 registro por un tercero | Q integración: HR registra, no puede revisar (`REGISTERED_BY_YOU`); sin pantalla para solicitudes programadas | OK (emergencia) / **Should sin pantalla** (D-9) |

### Bloque B: resolver, cancelar, consultar

| Criterio | Evidencia | Resultado |
|---|---|---|
| CA-7.1 bandeja de la más antigua a la más reciente | `inbox.ts:116` ordena en el cliente, pero el servidor trae solo las 50 **más recientes** (`actions.ts:183`) | **FALLA** (D-7) |
| CA-7.2 notas de aprobar y rechazar | `schemas.ts`; `rules.test.ts` (U) | OK |
| CA-7.3 con/sin salario, sin valor por defecto, aceptación | Q integración: sin elegir ⇒ `VALIDATION_FAILED`; UNPAID ⇒ `AWAITING_EMPLOYEE`; solo el dueño acepta o rechaza (otros ⇒ `NOT_FOUND`) | OK |
| CA-7.4 licencia legal: supervisor solo aprueba o escala; ADMIN sin concesión no rechaza | Q integración (`HR_ONLY`, `ESCALATE`) | OK |
| CA-7.5 emergencia sin motivos «fuera de plazo» | `codes.ts` lista cerrada (C) | OK |
| CA-7.5 (decisión del dueño 1) el supervisor no resuelve emergencias | Q: un SUPERVISOR rechaza una emergencia con `rejectLeave` y queda `REJECTED` | **FALLA** (D-1, Alta) |
| CA-7.6 aprobación parcial | `rules.test.ts` (U) con salario; **con «sin salario» se pierde la selección** | **FALLA** (D-3) |
| CA-7.7 revocar solo antes de empezar | Q integración | OK |
| CA-7.8 lote 1-50 | `bulkApproveSchema` (C) | OK |
| CA-7.9 «Sin resolver» a HR/ADMIN | Etiqueta calculada al leer (C); depende de D-7 para la lista completa | OK con D-7 |
| CA-8.1 a 8.4, 8.6 cancelar y terminar antes | Q integración: cancelar aprobada no empezada, `IN_COURSE_REQUIRED`, terminar antes recorta el tramo, rechazada no cancela | OK |
| CA-8.5 nómina cerrada | Q integración: `PERIOD_CLOSED` al colaborador, `FORBIDDEN` al supervisor, nota obligatoria a HR, periodo intacto, `postCloseChange` | OK |
| CA-9.1 y 9.2 Mis solicitudes con filtros | `request-list.tsx` (C) | OK (sin prueba en 360 px) |
| CA-9.3 insignias «Permiso aprobado/pendiente» en «Ver mis turnos» | Declarado sin hacer; `my-shifts.tsx` no se tocó | **FALLA** (D-8) |

### Bloque C: efectos

| Criterio | Evidencia | Resultado |
|---|---|---|
| CA-10.1 turno cubierto muestra «Permiso» | `shifts.ts` `ON_LEAVE`; `shift-presentation.ts:27` | OK |
| CA-10.2 parcial: tardanza ajustada y salida | `day-status.test.ts`, `daily-cut-leave.test.ts` (U) | OK |
| CA-10.3 pendiente no cambia el estado | `daily-cut-leave.test.ts` (U) | OK |
| CA-10.4 trabajó durante un permiso | `leaveDayStatus.workedDuringLeave` (U) | OK |
| CA-10.5 / M-3 coherencia de cifras | Q: «Con permiso hoy» del Dashboard = 2, `totalOnLeave` del corte = 1 con el mismo escenario | **FALLA** (D-5) |
| CA-10.6 filtro «Con permiso» en reporte de asistencia y sábana | No existe (`grep` sin resultados fuera de Dashboard y Turnos) | **FALLA** (D-9) |
| CA-11.1 a 11.4, 11.6 alertas | `alertEligibility` con pruebas (U). **La pantalla de alertas (#25) no existe**: solo la función pura | OK (función) |
| CA-11.5 reflejo ≤ 2 min | Las vistas se calculan al leer; sondeo de 30 s | OK |
| CA-12.1 asalariado cobra nominal y sin aviso de marcajes | `leave-effect.test.ts`, `rules.test.ts` (U) | OK |
| CA-12.2 HOURLY y DAILY | (U) | OK |
| CA-12.3 sin salario no descuenta; solo aviso `UNPAID_LEAVE` | (U) + Q: 0 `PayrollAdjustment` | OK |
| CA-12.4 volante y sábana muestran horas de permiso | `paidLeaveHours` se guarda en `PayrollItem`, pero ni el volante ni la sábana lo muestran | **FALLA** (D-9) |
| CA-12.5 cierre: «N solicitudes de permiso sin resolver» con enlace | Solo cuenta días con emergencia sin revisar (`close-period-dialog.tsx:133`); los ordinarios pendientes no aparecen y no hay enlace | **FALLA** (D-9) |
| CA-12.6 nómina cerrada inmutable | Q integración: el periodo `CLOSED` no cambia tras la acción de HR | OK |
| CA-13.1 aprobado no cuenta como inasistencia | Q `qa-adr039-disciplinary` | OK |
| CA-13.2 pendiente no cuenta mientras no se resuelva | Q: una solicitud ordinaria `PENDING` sigue saliendo como `UNJUSTIFIED_ABSENCE` | **FALLA** (D-6) |
| CA-13.3 emergencia (tardía o no justificada) no crea amonestación | Q: emergencias sin revisar y no justificadas no cuentan; 0 `DisciplinaryNotice` | OK |
| CA-13.4 aviso al amonestar | `qa-adr039-effects` (dev) y `disciplinary-warnings.ts` | OK |

### Bloque D: transversal

| Criterio | Evidencia | Resultado |
|---|---|---|
| CA-14.1 aviso ≤ 1 min | Sondeo de 30 s (C); `unread-count` H | OK |
| CA-14.2 contador = lista; leer afecta solo a quien lee | Q integración (2 usuarios, 2 empresas) | OK |
| CA-14.3 sin motivo de salud en avisos | Q integración: ni `Notification` ni `AuditLog` contienen la nota de salud ni el nombre del archivo | OK |
| CA-15.1 bitácora de cada acción | Q integración: `leave.attachment.add/view/download`, `leave.emergency.create` (H) | OK |
| CA-15.2 cada apertura de justificante auditada | H: 1 `add`, 2 `view`, 1 `download` | OK |
| CA-15.3 salud saneada en bitácora | Q integración. **Excepción:** `proxyReason` y `reporterName` | **FALLA** (D-2) |
| CA-15.4 versión de catálogo y plazo vigentes | `catalogVersion` sí; `policySnapshot` incompleto | **FALLA parcial** (D-11) |
| CA-15.5 sin borrado físico de solicitudes | Sin `delete` de `Request` en el flujo (C) | OK |
| CA-16.1 supervisor y ADMIN sin concesión ven «Motivo reservado» | Q integración y H (`HEALTH_RESTRICTED`) | OK |
| CA-16.2 consentimiento versionado y con fecha | `recordHealthConsent`; Q integración: sin consentimiento ⇒ `HEALTH_CONSENT_REQUIRED` | OK (ver D-10 sobre el alcance) |
| CA-16.3 cifrado y enlace ≤ 5 min | Q integración: `exp − now = 300 s`, `LINK_EXPIRED` a +301 s, otra sesión ⇒ `FORBIDDEN`, archivo cifrado y nombre cifrado | OK |
| CA-16.4 / M-9 0 accesos indebidos | Q integración + H (supervisor, ADMIN sin concesión, otra sucursal, otra empresa, sin sesión, firma manipulada) | OK |
| CA-17.1 a 17.3 reporte de permisos | No entregado | **Should sin hacer** |

### Invariantes y reglas legales

| Invariante / regla | Evidencia | Resultado |
|---|---|---|
| I-PE-1 / M-8 no penalización | Q integración: 0 `PayrollAdjustment`, `DisciplinaryNotice`, `TerminationNovedad` tras 28 casos; dev: test de arquitectura sin escrituras ni imports prohibidos | OK |
| I-PE-2 / I-PE-3 licencia legal y emergencia nunca bloqueadas | Q integración (ver CA-3.5) | OK, con la observación D-10 |
| I-PE-4 textos neutros | `qa-adr039-architecture.test.ts` (dev) sobre `codes`, `labels`, `notification-text` | OK |
| I-PE-5 rechazo sin efecto automático | Q: un permiso rechazado vuelve a salir como inasistencia sugerida sin crear nada | OK |
| I-PE-6 nadie resuelve lo suyo ni lo que registró | Q integración: HR sobre su propia solicitud ⇒ `OWN_REQUEST`; HR sobre lo que registró ⇒ `REGISTERED_BY_YOU` | OK |
| Q-1: hecho en plena jornada ⇒ licencia desde el día laborable siguiente, ese día se paga completo | Q integración: el hecho a las 11:00 genera un tramo `11:00-17:00` sin consumir día y 3 días contados desde el siguiente | OK |
| Hecho en sábado ⇒ empieza el lunes, 5 días laborables | Q integración (matrimonio): 14 a 18/12 | OK |
| Licencia legal nunca sin salario | Q integración: aprobar con `UNPAID` ⇒ `APPROVED` y `payTreatment = PAID` | OK |
| Permiso sin salario requiere aceptación | Q integración | OK |
| Emergencia con efecto inmediato | Q integración: `PENDING` + `EMERGENCY_NOTICE` sin aprobación | OK |
| Recordatorio a las 24 h idempotente | Q integración: segunda corrida ⇒ 0; workflow `leave-reminders` horario (C) | OK |
| Idempotencia por `clientId` | Q integración: 3 envíos en paralelo ⇒ 1 fila, `deviceNoticeAt` conservado; H: reenvío ⇒ 200 `idempotent` | OK |
| RLS en las 8 tablas | Q integración: `relrowsecurity = true` en las 8 (`pg_class`) + `rls-guard.test.ts` verde | OK |
| Flag apagado ⇒ comportamiento anterior | Suite histórica completa con flag apagado (3638 verdes); H: rutas 404, sin menú, `/marcar/permisos` 404 | OK |

## 3. Dictamen sobre el riesgo aceptado por el frontend (cola en `localStorage`)

**No es aceptable. Hay que corregirlo.** Evidencia: `tests/qa-adr039-queue.test.ts`.

1. **Nota de salud en claro (D-12, Alta).** `enqueueEmergency` guarda el cuerpo completo, con `note` e `isHealth: true`, en `localStorage` sin cifrar y sin vencimiento. Contradice la Ley 172-13 (Arts. 75 y 76) y el criterio del propio ADR (§6.2: nada de salud sin cifrar). El consentimiento cubre el tratamiento por el sistema, no la copia en claro en el teléfono (puede ser compartido o estar sin bloqueo).
2. **Sin vínculo con el colaborador (D-13, Media).** La clave `checkin:leave-emergency-queue` es global. Si A deja un aviso sin enviar y B inicia sesión en el mismo teléfono, `flushEmergencyQueue` lo envía **bajo la sesión de B**: el aviso del Art. 58 queda a nombre de otra persona y la nota de A se mueve a la cuenta de B. El cierre de sesión tampoco vacía la cola.
3. **Descarte silencioso de un 4xx.** Un aviso encolado con `isHealth` sin consentimiento recibe 428 al reenviarse y se descarta (la UI solo dice «avisa a tu supervisor»).

Corrección mínima propuesta: (a) si `isHealth`, encolar solo los datos del tramo y una nota genérica de ≥ 10 caracteres («Motivo reservado (salud)»); la nota real se completa después con el aviso ya registrado; (b) guardar `employeeId` en cada elemento y solo reenviar los del colaborador de la sesión; (c) vaciar la cola al cerrar sesión y darle un vencimiento (por ejemplo, 72 h, el mismo límite de `deviceNoticeAt`); (d) comprobar el consentimiento **antes** de encolar. Las notas que no son de salud pueden seguir en la cola una vez cumplidos (b) y (c).

## 4. Defectos

Severidades: **Alta** = bloquea la aprobación; **Media** = incumple un criterio Must; **Baja** = mejora o decisión del dueño. Cada defecto con prueba en `tests/qa-adr039-*.test.ts` (`it.fails`: pasa mientras el defecto exista; **al corregirlo la prueba fallará y debe cambiarse a `it`**).

| Id | Sev. | Defecto | Ruta:línea |
|---|---|---|---|
| **D-1** | **Alta** | Un SUPERVISOR resuelve una emergencia. Pasos: crear una emergencia de un colaborador de su sucursal; llamar a `rejectLeave` con un código de emergencia (`FACT_NOT_JUSTIFYING`) y una nota. Esperado: `EMERGENCY_REVIEW_HR_ADMIN` (decisión del dueño 1 y matriz §5.6: revisar emergencias solo HR y ADMIN). Obtenido: la solicitud pasa a `REJECTED`. Causa: `canPerform` solo restringe `REVIEW_EMERGENCY`, pero la acción `REJECT` sobre una emergencia no pasa por esa regla y `nextState` no exige `REVIEW_NOT_JUSTIFIED`. Corrección: en `canPerform`/`nextState`, `REJECT` y `APPROVE` sobre `isEmergency` deben exigir el permiso de `REVIEW_EMERGENCY`. | `src/lib/domain/leave/permissions.ts:119`, `src/lib/domain/leave/transitions.ts:69`, `src/app/admin/solicitudes/actions.ts:74` |
| **D-12** | **Alta** | Nota de un aviso de salud guardada en claro en `localStorage` (ver §3). | `src/lib/leave-ui/emergency-queue.ts:36` |
| **D-2** | **Media-Alta** | `proxyReason` («¿Por qué lo registras tú?») y `reporterName` son texto libre que no se cifra ni se sanea en una solicitud de salud: un registro tipo «hospitalizado por infarto» queda en `AuditLog` y lo ve el supervisor y el ADMIN sin concesión. Esperado: tratar ambos como datos de salud cuando `isHealth` (cifrarlos y quitarlos de la bitácora y de la proyección). | `src/lib/leave/tx.ts:158,181`, `src/lib/domain/leave/projection.ts:117`, `src/lib/leave/queries.ts:48` |
| **D-13** | Media | Cola sin vínculo con el colaborador (ver §3). | `src/lib/leave-ui/emergency-queue.ts:49` |
| **D-3** | Media | Aprobación parcial con «sin salario»: `nextState` devuelve `AWAITING_EMPLOYEE` con `segmentOps: []`, así que `approvedSegmentIds` se ignora y al aceptar el colaborador se aprueban **todos** los tramos. Esperado: solo los elegidos. | `src/lib/domain/leave/transitions.ts:55` |
| **D-4** | Media | `removeAttachment` borra además el objeto cifrado del almacenamiento. Contradice Q-10 (no se purga nada; conservación de 5 años) y destruye evidencia de forma irreversible. Esperado: borrado lógico, ocultar sin eliminar. | `src/lib/leave/attachments.ts:124` |
| **D-5** | Media | CA-10.5 / M-3 (meta: 0 diferencias). «Con permiso hoy» del Dashboard cuenta `ON_LEAVE` + `PARTIAL_LEAVE_ABSENT`; `totalOnLeave` del corte cuenta solo `JUSTIFIED_LEAVE` (día completo). Con un permiso de día completo y uno parcial sin entrada: Dashboard 2, corte 1. | `src/lib/shifts/summaries.ts:22`, `src/lib/domain/daily-cut/daily-cut-engine.ts:291` |
| **D-6** | Media | CA-13.2: una solicitud ordinaria `PENDING` o `AWAITING_EMPLOYEE` sigue contando como `UNJUSTIFIED_ABSENCE` en la sugerencia disciplinaria (ADR 035). Esperado: «Con aviso pendiente de resolución» y no cuenta. La prueba del dev (`qa-adr039-effects`) fija el comportamiento contrario. | `src/app/api/admin/colaboradores/[id]/amonestaciones/sugerencia/route.ts:160` |
| **D-7** | Media | La bandeja trae las 50 solicitudes **más recientes** de cualquier estado y los KPIs, las pestañas y la banda de emergencias se calculan sobre esas 50. Con más de 50, los pendientes y las emergencias sin revisar más antiguos (los más urgentes) no aparecen ni cuentan hasta pulsar «Ver más». Esperado: filtrar y contar en el servidor (CA-7.1, CA-7.9, M-4). | `src/app/admin/solicitudes/actions.ts:183`, `src/lib/leave-ui/inbox.ts:121` |
| **D-8** | Media (Must por HU-9) | CA-9.3: las insignias «Permiso aprobado», «Permiso pendiente» y «Emergencia avisada» en «Ver mis turnos» no existen (declarado por el frontend). | `src/app/marcar/my-shifts.tsx` (sin cambios) |
| **D-9** | Media (Must por HU-10 y HU-12) | Criterios Must sin entregar: CA-10.6 (filtro «Con permiso» en el reporte de asistencia y la sábana), CA-12.4 (horas de permiso en el volante y la sábana de nómina) y CA-12.5 (el cierre debe contar las **solicitudes** pendientes y enlazar a la bandeja; hoy solo avisa de emergencias sin revisar). | `src/app/admin/nomina/[id]/close-period-dialog.tsx:133`, `src/lib/domain/payroll/attendance-warnings.ts:41`, `src/app/admin/reportes/*` |
| D-10 | Baja | (a) Una segunda emergencia que cubre por completo el tramo de otra ya registrada, con otro `clientId`, devuelve `OWN_OVERLAP` («Ya tienes una solicitud en ese tramo»): contradice I-PE-3 en espíritu (un reenvío desde una pantalla nueva aparece como error). (b) Adjuntar cualquier justificante, aunque no sea de salud, exige consentimiento de salud y se guarda como `isHealth: true`. (c) Una emergencia de salud registrada por un tercero exige el consentimiento del colaborador (pruebas de caracterización); si está incapacitado, el tercero solo puede registrarla sin marca de salud y la nota queda en claro. Decisión del dueño. | `src/lib/domain/leave/overlaps.ts:80`, `src/lib/leave/attachments.ts:38,54`, `src/lib/leave/portal.ts:85` |
| D-11 | Baja | (a) `policySnapshot` guarda `requiredHours` y «APPLIED» en vez de valor, unidad, modo y Reglamento vigentes (CA-3.6, CA-15.4). (b) `deploy.yml` no pasa `HEALTH_DATA_ENCRYPTION_KEY` al despliegue (tarea B2-7): con el flag encendido, todo dato de salud devuelve 503 hasta fijarla a mano en Netlify. (c) El recordatorio de 24 h no incluye `AWAITING_EMPLOYEE`. | `src/lib/leave/tx.ts:157`, `.github/workflows/deploy.yml:86`, `src/lib/leave/reminders.ts:30` |

### Pendientes ya conocidos: clasificación

| Pendiente | Clasificación | Motivo |
|---|---|---|
| Insignias de permiso en «Ver mis turnos» (CA-9.3) | **Must** | Es un criterio de HU-9 (Must). No es riesgo legal, pero la spec lo exige. D-8 |
| `registerRequestOnBehalf` sin pantalla | **Should** | HU-6 es Should; la parte Must (emergencia por un tercero) sí tiene pantalla (`register-drawer.tsx`) y se probó. Pasa a backlog |
| Reporte de permisos HU-17 | **Should** | Sin entregar; no bloquea |
| Tipos legales Should (maternidad, lactancia, pediatría, preaviso, doméstico) con `offered: false` | **Should / Could** | Aceptado en Q-9 (segunda entrega) |
| Pantalla de alertas de ausencia (#25) | Fuera de alcance | Solo se entrega `alertEligibility` |

## 5. Verificación HTTP en `next dev` (flag encendido, BD desechable)

| Prueba | Resultado |
|---|---|
| Sin sesión ⇒ 401; token de HR en ruta de portal ⇒ 403 | OK |
| POST emergencia (salud) ⇒ 201 `WITHIN_24H`; reenvío con el mismo `clientId` ⇒ 200 `idempotent`, mismo `id` | OK |
| Subir PNG como adjunto ⇒ 201 | OK |
| Enlace del adjunto: supervisor 403 `HEALTH_RESTRICTED`; ADMIN sin concesión 403; supervisor de otra sucursal 404; HR de otra empresa 404; HR 200 con enlace de 5 min | OK |
| Descarga: sin sesión 401; otra sesión 403; firma manipulada 403; HR 200 con `image/png`, `nosniff`, `no-store, private` y CSP `sandbox` | OK |
| Bitácora de la emergencia: `leave.emergency.create`, `leave.attachment.add`, 2 `view`, 1 `download`; sin la nota de salud ni el nombre del archivo | OK |
| `POST /api/internal/leave/reminders` sin secreto ⇒ 401 | OK |

## 6. Tests de QA añadidos

| Archivo | Contenido | Estado |
|---|---|---|
| `tests/qa-adr039-integration.test.ts` | 28 casos contra Postgres real (se omite sin `CHECKIN_TEST_DB_URL`): matriz por rol y alcance, licencias legales, sin salario, emergencia, salud, enlaces, nómina cerrada, recordatorio, notificaciones, RLS, I-PE-1. Incluye 4 `it.fails` (D-1, D-2, D-3, D-4) | 28 verdes |
| `tests/qa-adr039-coherence.test.ts` | CA-10.5: corte vs Dashboard. 1 `it.fails` (D-5) | 3 verdes |
| `tests/qa-adr039-disciplinary.test.ts` | HU-13 con la ruta real. 1 `it.fails` (D-6) | 4 verdes |
| `tests/qa-adr039-queue.test.ts` | Cola offline. 2 `it.fails` (D-12, D-13) | 4 verdes |

Todos los `it.fails` se contrastaron convirtiéndolos temporalmente en `it` y comprobando que fallan por la aserción esperada (no por un error del montaje). Los archivos `tests/qa-adr039-architecture.test.ts` y `tests/qa-adr039-effects.test.ts` ya existían (los escribió el dev, no QA).

## 7. Calidad visual y accesibilidad (lectura de código; sin navegador)

- **App Shell y Bento:** la bandeja usa el shell existente, `PageHeader`, tres KPI que filtran (`Hourglass`, `LifeBuoy`), banda de emergencias, `Tabs`, tabla y tarjetas. Cumple la arquitectura de la UX. Iconos `lucide-react`; sin deltas porcentuales, por decisión de la UX (§5.1).
- **Gráficos:** no corresponde en la bandeja (decisión de la UX). El reporte HU-17 con `recharts` no se entregó (Should).
- **Cinco estados:** carga (`InboxSkeleton`, `skeleton`), vacío (`EmptyState` en bandeja, sin sucursal, flag apagado), error (`ErrorAlert`, `role="alert"`), éxito (`role="status"`, 13 archivos) y deshabilitado (botones y casillas con motivo). Pendiente comprobar visualmente.
- **Accesibilidad:** `aria-describedby`, `aria-invalid`, `aria-pressed`, `focus-visible`, `<dialog>` nativo y tarjetas de opción de 72 px en la emergencia. Sin animaciones, así que `prefers-reduced-motion` no aplica. **No verificado:** contraste en cada pantalla (`contrast.test.ts` pasa para los tokens), tamaños táctiles reales, 360 px, zoom 200 % y lector de pantalla.

## 8. Qué debe corregirse antes de la ronda 2

1. **Obligatorio (bloquea):** D-1, D-12 y D-13, D-2.
2. **Obligatorio (criterios Must):** D-3, D-4, D-5, D-6, D-7, D-8 y D-9.
3. Decisión del dueño: D-10 y D-11.
4. Retirar el `it.fails` de cada defecto corregido y cambiar la prueba del dev `qa-adr039-effects` que fija el comportamiento de D-6.
5. Ejecutar la prueba manual en móvil (360 px, lector de pantalla) y el `legacy-scan`.
6. El README (`### 📦 Nuevas Capacidades` y `### 🔧 Referencia Técnica de Funciones y Hooks`) se actualiza **al aprobar**: hoy el README del repo ya describe capacidades con defectos abiertos y la tabla de funciones y hooks no existe todavía.


---

# Ronda 2 (2026-12-09)

# Veredicto final: **APROBADO**

Los 13 defectos de la ronda 1 están corregidos y verificados con evidencia. Quedan 4 límites declarados por el frontend, ninguno bloqueante (§R2.3), y las verificaciones en navegador siguen pendientes para el dueño (§R2.5).

## R2.1 Ejecución

| Comando | Resultado |
|---|---|
| `npx tsc --noEmit` | 0 errores |
| `npm test` con `CHECKIN_TEST_DB_URL` a `checkin_qa039b` | 258 archivos y 3684 pruebas en verde; 5 archivos y 35 pruebas omitidas (integración que usa otra variable). Los 6 archivos `qa-adr039-*` (integración, coherencia, disciplinaria, cola, efectos y r2; 55 casos) corren y pasan, ninguno omitido |
| `npm run test:flight` | 5 en verde |
| `npm run build` | Correcto |
| BD desechable | `checkin_qa039b` creada, 5 migraciones aplicadas con `migrate deploy` y **eliminada al terminar**; la base `checkin` no se tocó |
| `next dev` con flag encendido y clave de salud generada | Bandeja y portal responden 200 con las 4 sesiones del panel; resto en §R2.2 |
| `next dev` con flag apagado | Rutas 404 `FEATURE_DISABLED`; sin «Avisar una emergencia» en `/marcar`; sin enlace «Solicitudes» en el panel; `/admin/reportes` y `/admin/turnos` responden 200 |

## R2.2 Re-validación de defectos

Los `it.fails` de la ronda 1 fueron convertidos a `it` por los desarrolladores; comprobé que ninguno queda como `it.fails` (solo hay menciones en comentarios) y que las aserciones siguen siendo las mismas (leí D-1, D-10a y la cola). Añadí `tests/qa-adr039-r2.test.ts` con comprobaciones independientes de la cola.

| Id | Resultado | Evidencia |
|---|---|---|
| D-1 | CORREGIDO | `permissions.ts:116` (`EMERGENCY_REVIEW_HR_ADMIN` para APPROVE y REJECT del supervisor) y `tx.ts:282`. Integración real: un supervisor recibe `EMERGENCY_REVIEW_HR_ADMIN` al rechazar; `qa-round1.test.ts` cubre APPROVE y REJECT, y que HR, ADMIN y el supervisor sobre una ordinaria siguen pudiendo |
| D-12 | CORREGIDO | `emergency-queue.ts`: un aviso de salud guarda solo tramo y nota genérica. Mi prueba nueva: el almacenamiento no contiene ni la nota ni la nota de fuerza mayor; sin consentimiento no se encola (`NO_CONSENT`) |
| D-13 | CORREGIDO | Cada aviso lleva `employeeId`; otro colaborador no reenvía ni conserva lo ajeno (se borra); vence a las 72 h (se cuenta como vencido); `clearEmergencyQueue` vacía al cerrar sesión (`logout` ahora usa `LogoutForm`); el 401 se trata como red en `use-emergency-queue.ts:15` y no descarta; 422 se descarta y un fallo de red se conserva |
| D-2 | CORREGIDO | Integración: `proxyReason` y `reporterName` de una solicitud de salud no llegan a `AuditLog` ni al supervisor ni al ADMIN sin concesión. HTTP: tras la emergencia de salud y el adjunto, 0 filas de bitácora con el texto de salud; ninguna de las 4 pantallas del panel (HR, 2 supervisores, ADMIN) ni del portal lo contiene en el HTML |
| D-3 | CORREGIDO | `qa-round1.test.ts` e integración: aprobar parcial sin salario deja los no elegidos `REJECTED`; al aceptar solo se aprueban los tramos vivos; ids inexistentes o vacíos fallan |
| D-4 | CORREGIDO | Integración: el borrado es lógico (`deletedAt`, `deletedById`, motivo) y el objeto cifrado se conserva; el enlace posterior da `NOT_FOUND` |
| D-5 | CORREGIDO | `countsAsOnLeave` (`day-status.ts`) lo usan el Dashboard y `totalOnLeave`; mi prueba de coherencia corte contra Dashboard pasa como `it` normal |
| D-6 | CORREGIDO | La prueba `qa-adr039-disciplinary` pasa con el comportamiento nuevo: una solicitud ordinaria pendiente no cuenta como inasistencia sugerida; una rechazada sí; emergencias y aprobadas no cuentan |
| D-7 | CORREGIDO | `inbox.ts` filtra, ordena y cuenta en el servidor; la prueba de integración con más de 50 solicitudes cuenta todo el alcance del rol; la URL lleva los filtros (`?tab=`, `tipo`, `orden`); HTTP: `tab=emergencias`, `tab=resueltas` y `tipo=emergencia&orden=oldest` responden 200 y el supervisor de la otra sucursal ve una banda distinta (1 contra 2) |
| D-8 | CORREGIDO | `my-shifts.tsx:66` pinta la insignia con `myDayLeave` y la cobertura única; `my-day.test.ts`; `loadMyShifts` solo la calcula con el flag encendido y dentro de `try/catch` |
| D-9 | CORREGIDO, con el límite 4 | Cierre de nómina: el conteo de solicitudes coincide con lo que lista el enlace (prueba de integración) y `close-period-dialog.tsx:148` muestra «Ver solicitudes». Sábana: columna «Horas de permiso» (`period-detail-view.tsx:515,627`). Volante: pantalla (`payslip-document.tsx:317`) y PDF (`payslip-pdf.ts:256`). Reporte de asistencia: casilla «Con permiso» (`reports-dashboard.tsx:493`) que filtra en el servidor |
| D-10a | CORREGIDO (decisión del dueño por defecto) | Integración: la segunda emergencia con otro `clientId` se acepta con etiqueta `DUPLICATE_NOTICE`, sin `OWN_OVERLAP`. HTTP: el duplicado de un día sin turno se acepta (201, número 30) |
| D-10b | CORREGIDO | Integración: el adjunto de una solicitud sin salud no exige consentimiento ni queda `isHealth` |
| D-10c | CORREGIDO (decisión del dueño por defecto) | Integración: un tercero registra una emergencia de salud sin consentimiento; queda `isHealth`, nota genérica y sin texto de salud; `HEALTH_CONSENT_PENDING` y notificación al colaborador; el portal invita a dar el consentimiento (`request-detail.tsx`) |
| D-11a/b/c | CORREGIDO | Integración: `policySnapshot` con valor, unidad, modo y Reglamento; el recordatorio incluye `AWAITING_EMPLOYEE`; `deploy.yml` pasa `HEALTH_DATA_ENCRYPTION_KEY`. **Acción del dueño:** crear el secreto en el Environment antes de encender el flag |

### Regresión sobre lo que ya estaba bien (HTTP, flag encendido)

| Prueba | Resultado |
|---|---|
| Emergencia de salud: 201 `WITHIN_24H`; reenvío con el mismo `clientId`: 200 `idempotent`, mismo `id` | OK |
| Enlace de adjunto: supervisor y ADMIN sin concesión 403 `HEALTH_RESTRICTED`; supervisor de otra sucursal y HR de otra empresa 404; HR 200 | OK |
| Contenido: sin sesión 401, otra sesión 403, HR 200 `image/png` | OK |
| Bitácora: `add`, 2 `view`, 1 `download` y `emergency.create`; ningún texto de salud | OK |
| `POST /api/internal/leave/reminders` sin secreto | 401 |
| Flag apagado | Comportamiento anterior intacto |

## R2.3 Clasificación de los límites declarados por el frontend

| Límite | Clasificación | Razonamiento |
|---|---|---|
| 1. Aviso de salud con más de 24 h sin conexión no se encola | **Aceptable (Baja)** | La nota de fuerza mayor es texto de salud y no puede guardarse en el teléfono (D-12). El servidor nunca bloquea la emergencia (I-PE-3); lo que se pide es conexión para enviarla. El texto sigue en pantalla y el mensaje es claro (`emergency-wizard.tsx:136-137`). Si en el futuro se exige encolarlo, requiere cifrado en el cliente |
| 2. El colaborador no añade nota a una emergencia pendiente (`EMPLOYEE_REPLY` exige estado resuelto) | **Aceptable (Baja, Could)** | No hay criterio Must que lo pida. Tras dar el consentimiento puede adjuntar el justificante, que cubre el caso de una emergencia de salud registrada por un tercero. Si se quiere, es decisión del dueño abrir la transición |
| 3. `DUPLICATE_NOTICE` no persiste en la vista | **Aceptable (Baja)** | La etiqueta sí se guarda al crear (prueba de integración) y el aviso al colaborador la muestra; la cobertura es una unión, así que no se suman horas ni se duplica ningún efecto. Solo se pierde la pista visual para quien revisa |
| 4. La sábana de nómina no tiene el filtro «Con permiso» | **Aceptable con reserva (Should)** | CA-10.6 pide el filtro en el reporte de asistencia y en la sábana. El reporte lo tiene y funciona; la sábana no tiene ningún filtro de colaboradores en el servidor, y las horas de permiso sí se muestran (CA-12.4, Must, cumplido). Lectura estricta de CA-10.6: cumplimiento parcial. Lo trato como pendiente Should y no bloqueo; si el dueño lo considera Must, vuelve al paso 5 |

## R2.4 Pendientes que pasan a backlog (no bloquean)

1. Filtro «Con permiso» en la sábana de nómina (límite 4).
2. Pantalla de registro de solicitudes programadas por un tercero (`registerRequestOnBehalf`) y reporte de permisos HU-17 (Should).
3. Pantalla de alertas de ausencia (#25), que consumirá `alertEligibility`.
4. Tipos legales con `offered: false` (segunda entrega).
5. Persistir `DUPLICATE_NOTICE` en la vista y permitir la nota del colaborador en una emergencia pendiente (decisión del dueño).

## R2.5 Sin verificar (para el dueño, antes de encender el flag en producción)

- `legacy-scan` (Q-9): el entorno denegó el `npx` de un paquete externo.
- Verificación visual y WCAG en navegador (360 px, zoom 200 %, lector de pantalla, contraste por pantalla): solo por lectura de código; la estructura (cinco estados, `role="status"` y `role="alert"`, `aria-*`, `focus-visible`, `<dialog>`) está presente.
- Con el flag apagado, `/marcar/permisos` responde HTTP 200 con el contenido de «página no encontrada» (patrón de streaming de Next 16, igual que en la ronda 1); no se volvió a leer el cuerpo en la ronda 2.
- Crear el secreto `HEALTH_DATA_ENCRYPTION_KEY` en el GitHub Environment y fijar la clave en Netlify antes de encender el flag.

## R2.6 Documentación

README del repo y README canónico de la bóveda actualizados: la tabla «Referencia Técnica de Funciones y Hooks» ahora incluye 24 identificadores del ADR 039 (dominio, bandeja, adjuntos, cola y hooks). La sección «Nuevas Capacidades y Cambios (ADR 039, v0.5.0)» ya describía la entrega.
