---
tags: [CheckIn, adr]
tipo: adr
proyecto: CheckIn
numero: 41
estado: aprobado (dueño, 2026-12-10, con todas las recomendaciones del architect)
fecha: 2026-12-10
autor: architect
backlog: "#25"
---
# ADR 041 - Alertas de Ausencia, Presentes en Vivo y Pase de Evacuación

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
Estado: **propuesto, pendiente de aprobación del dueño**
Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - alertas-ausencia-presentes-evacuacion|Spec #25 (aprobada 2026-12-10)]] · UX: [[GeboArt.Dev/Proyectos/CheckIn/UX/UX - alertas-ausencia-presentes-evacuacion|UX #25 (aprobada 2026-12-10)]] · Base compartida: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia|ADR 039]]
Antecedentes: [[003-turnos|ADR 003]] · [[004-aprobacion-marcajes|ADR 004]] · [[005-turnos-fase-2|ADR 005]] · [[007-turnos-recurrencia|ADR 007]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020 (§2.5)]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica|ADR 021]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen|ADR 034]] · [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 035 - Regimen Disciplinario Progresivo Amonestaciones Escritas Arts 42 y 47 CT|ADR 035]]
Coordinación en paralelo: ADR 040 (marcaje sin conexión en el quiosco, #24) y ADR 042 (antifraude, #25b). Este ADR no depende de ninguno de los dos (§2.9).

> **Precedencia.** Mandan la spec #25 y la UX #25 aprobadas el 2026-12-10, con todas las recomendaciones de sus preguntas abiertas (P-1 a P-18, P-UX-1 a P-UX-9 y P-UX-16). La spec quedó desactualizada en D-8 y D-11: el centro de notificaciones (`src/lib/notifications`) y las solicitudes de permiso (`src/lib/leave`, `src/lib/domain/leave`) ya existen y este ADR los reutiliza sin redefinirlos.

---

## 0. Pre-flight de memoria

- [Seguro] `GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md` solo contiene HV-FE-001 (primitivas Baseline). Se aplica en §3: `<dialog>` nativo, Screen Wake Lock API y Page Visibility API, sin librerías nuevas.
- [Grounding Memoria]: Se descarta la alternativa «Supabase Realtime para el refresco en vivo» debido a la decisión §4.4 del ADR 039 registrada el 2026-12-09 (la sesión es un JWT propio y Realtime no puede aplicar RLS por usuario sin emitir tokens de Supabase).
- [Grounding Memoria]: Se descarta la alternativa «GitHub Actions como evaluador de alertas» debido al aprendizaje del ADR 038/039 registrado el 2026-12-09 en `.github/workflows/biometrics-jobs.yml:6-7` (una cadencia por debajo de la hora consume minutos facturables; el costo manda sobre la inmediatez) y porque GitHub no garantiza puntualidad (§4.2).
- [Grounding Memoria]: Se mantiene la invariante de no penalización del ADR 020 §2.5 (I-NP-1 a I-NP-8, 2026-11-11) y la decisión del dueño de #25c (2026-12-09): una emergencia avisada en cualquier estado salvo cancelada suprime la alerta. Se consume `alertEligibility` tal cual.
- [Grounding Memoria]: Se mantiene el patrón de RLS del devfix 0.4.1 (2026-12-09): `ENABLE ROW LEVEL SECURITY` sin `FORCE` ni políticas en cada tabla nueva, verificado por `tests/rls-guard.test.ts`.
- [Grounding Memoria]: Decisión del dueño del 2026-12-10 que revoca el §4.3 del ADR 034 **solo para quioscos vinculados**. El panel y el portal siguen bajo el ADR 034: la cola sin conexión del pase (§2.6.5) no guarda selfies, códigos de empleado ni credenciales.
- [Seguro] Memoria del proyecto: al ensayar migraciones se fijan `DATABASE_URL` y `DIRECT_URL`; aplicar migraciones en staging o producción lo autoriza el dueño.

---

## 1. Contexto

### 1.1 Historias cubiertas

| Bloque | Historias | Prioridad |
|---|---|---|
| A · Alertas | HU-1, HU-2 (empresa), HU-3, HU-4 | Must / Should |
| A · Alertas (opcional) | HU-2 por sucursal (CA-2.5), HU-6 escalado | Could, se construyen si sobra capacidad (§7, Bloque 6) |
| A · Canales externos | HU-5 | Could, depende de #14: no se entrega; solo se deja el punto de extensión |
| B · Presentes | HU-7, HU-9 | Must |
| B · Pantalla de sucursal | HU-8 | Should |
| C · Evacuación | HU-10, HU-11, HU-12 | Must (sin conexión: Should) |
| C · Historial | HU-13 | Could |
| D · Transversal | HU-14 | Must |

### 1.2 Hechos verificados (rama `development`, v0.5.0, 2026-12-10)

| # | Hecho | Evidencia | Certeza |
|---|---|---|---|
| E1 | «Presentes Hoy» del Dashboard cuenta solo `ON_SHIFT` (excluye a quien está en descanso) con una ventana fija de 16 h (`STATUS_WINDOW_H`). Para el supervisor filtra a la vez `Employee.branchId` y `Punch.branchId`. | `src/lib/domain/work-status.ts:4,30`; `src/lib/admin/dashboard.ts:50-51`; `src/app/admin/page.tsx:95,121-134,223` | [Seguro] |
| E2 | El indicador «En vivo» de la barra superior es decorativo: siempre verde, hex `#28C76F` y `animate-ping`. | `src/app/admin/shell/topbar.tsx:112-119` | [Seguro] |
| E3 | El centro de notificaciones es real: `createNotification` con `dedupeKey` idempotente y punto de guardado, contador y lista con el mismo filtro, sondeo de 30 s solo con la pestaña visible. La campana real solo se monta con `leaveEnabled`. | `src/lib/notifications/service.ts:47-89`; `src/components/leave/use-unread-count.ts:6-28`; `topbar.tsx:132-136` | [Seguro] |
| E4 | `alertEligibility(shift, coverage, thresholdMin, {vacation})` existe y es la regla de exclusión por permisos. Su etiqueta de emergencia ya es «Emergencia avisada». | `src/lib/domain/leave/alert-eligibility.ts`; `src/lib/domain/leave/day-status.ts:22-23` | [Seguro] |
| E5 | Los trabajos programados son GitHub Actions horarios que llaman a `/api/internal/*` con `x-cron-secret`. `netlify.toml` no declara funciones programadas; el despliegue es `netlify deploy --build` desde GitHub Actions. | `.github/workflows/biometrics-jobs.yml:5-46`; `netlify.toml`; `src/lib/auth/cron-header.ts` | [Seguro] |
| E6 | Asistencia asocia la entrada en `[inicio − 2 h, fin)` y la salida hasta `min(fin + 4 h, inicio del siguiente turno − 1 ms)`. Muestra «Falta la salida» también **durante** un turno abierto. | `src/lib/domain/shifts.ts:71-100`; `src/lib/domain/shift-exit.ts:6,39`; `src/lib/ui/shift-presentation.ts:187-196` | [Seguro] |
| E7 | `Punch` tiene `deferred`, `receivedAt` y `clientId`. El marcaje móvil guarda como `branchId` la sucursal **del colaborador**, no la del lugar: «marcó en otra sucursal» solo puede ocurrir en un quiosco. | `prisma/schema.prisma:558-606`; `src/app/api/punches/route.ts:178` | [Seguro] |
| E8 | `DeviceType` = `KIOSK`, `EMPLOYEE_BYOD`. Las rutas del quiosco exigen sesión `role = "KIOSK"` y `Device.type = KIOSK`. La desactivación de sucursal solo suspende quioscos. La tabla de dispositivos rotula todo lo que no es quiosco como «Personal BYOD». | `schema.prisma:207-210`; `src/lib/auth/kiosk-session.ts`; `src/lib/auth/kiosk-device.ts:16`; `src/lib/branches/lifecycle.ts:27,50`; `src/app/admin/dispositivos/device-table.tsx:116-117` | [Seguro] |
| E9 | `ShiftAssignment` y `PublishedShift` son únicos por `(employeeId, date)` y copian `toleranceMin` al crear el turno. `Company.lateToleranceMin` vale 10 por defecto. No existe ninguna configuración de alertas. | `schema.prisma:510-556,314` | [Seguro] |
| E10 | `tests/rls-guard.test.ts` falla si una tabla del esquema o de una migración no tiene `ENABLE ROW LEVEL SECURITY`, o si una migración posterior la deshace. | `tests/rls-guard.test.ts:55-83` | [Seguro] |
| E11 | Los flags de servidor están apagados por defecto en producción y encendidos en desarrollo, pruebas y staging. | `src/lib/flags.ts:17-23` | [Seguro] |
| E12 | `Punch` no tiene un índice por `(companyId, branchId, occurredAt)` ni por `receivedAt`. | `schema.prisma:599-605` | [Seguro] |
| E13 | La cobertura de permisos solo se carga en los KPI de Turnos con el flag `LEAVE_REQUESTS`. | `src/lib/shifts/queries.ts:598-600` | [Seguro] |
| E14 | `mobilePrimary` se define por módulo, no por rol. El SUPERVISOR tiene hoy 3 módulos principales en móvil (Dashboard, Asistencia, Turnos), porque Colaboradores es solo de gestores. | `src/lib/admin/modules.ts:21-58` | [Seguro] |
| E15 | (Colateral) La tarjeta «Puntualidad» del Dashboard muestra una tendencia fija «+2.4% vs ayer» y un 95 % por defecto sin turnos. | `src/app/admin/page.tsx:208-258` | [Seguro]. Fuera de alcance: §9, Q-12 |

### 1.3 Diagnóstico
- [Seguro] Lo nuevo no es el cálculo: el turno efectivo, la asociación de entradas y salidas, la cobertura de permisos y las notificaciones ya existen. Lo nuevo es **cuándo** se evalúa (sin servidor persistente) y **una sola** definición de «presente» que hoy no existe (E1 frente a E6).
- [Probable] El riesgo principal es la coherencia: alertas, presentes, Dashboard, Asistencia y pase de lista tienen que salir de las mismas funciones puras. Por eso la mayor parte del ADR define funciones y no pantallas.

---

## 2. Decisión

### 2.1 Resumen

1. **Tiempo real sin servidor persistente: evaluación perezosa e idempotente montada en el sondeo que ya existe.** Cada sondeo de 30 s del centro de notificaciones (panel y portal) dispara, como mucho una vez cada 20 s por empresa, un barrido que materializa las alertas vencidas. Sin infraestructura nueva y sin invocaciones extra. Un barredor programado de respaldo (1 por minuto) queda **construido pero apagado**, a decisión del dueño por su coste (§2.2, Q-1).
2. **Presentes:** una función pura `computePresence` en `src/lib/domain/presence/` alimenta la vista de presentes, el Dashboard, la pantalla de sucursal y la lista congelada del pase. Reutiliza `associateEntries` y `associateExits` de Asistencia, de modo que «Salida no registrada» y «Falta la salida» coinciden por construcción.
3. **Alertas:** tablas propias `AbsenceAlert`, `AbsenceAlertItem` y `AbsenceAlertAction`. La unicidad `(employeeId, shiftDate)` garantiza 1 inclusión por turno. El estado de cada persona («Llegó», «Marcó en otra sucursal», «Registrada sin conexión») se **calcula al leer**, nunca se escribe. La notificación usa el `kind` `ABSENCE_ALERT` que el ADR 039 reservó.
4. **Umbral vigente al inicio del turno:** historial de solo inserción `AbsenceAlertPolicy` con `effectiveFrom`. El umbral de un turno es el de la última fila con `effectiveFrom ≤ inicio del turno`.
5. **Pase de lista:** `EvacuationRollCall` + `EvacuationRollCallEntry` (lista congelada) + `EvacuationRollCallEvent` (historial de solo inserción con `seq` monótono). Sondeo de 5 s con delta por `seq`. Gana el último cambio según su hora efectiva y los dos quedan en el historial. Cola sin conexión propia (Should).
6. **Pantalla de sucursal:** nuevo tipo de dispositivo `PRESENCE_DISPLAY` con sesión propia, emparejado con el QR existente. No puede marcar.
7. **Flag** `LIVE_ATTENDANCE` (`CHECKIN_FLAG_LIVE_ATTENDANCE`), apagado en producción. Encenderlo es una compuerta de Nivel 3.

```mermaid
flowchart LR
  subgraph Clientes
    T[Barra superior\nsondeo 30 s] -->|GET /api/notifications/unread-count| PULSE
    P1[/admin/presentes\nsondeo 30 s/] -->|GET /api/presence| PRES
    P2[Alertas de hoy\nsondeo 30 s] -->|GET /api/absence/alerts| ALR
    E2[Pase abierto\nsondeo 5 s + cola offline] -->|GET delta ?afterSeq / POST events| EVAC
    S1[Pantalla de sucursal\nsondeo 30 s] -->|GET /api/display/presence| DISP
  end
  PULSE --> SW{{maybeRunAbsenceSweep\narrendamiento 20 s por empresa}}
  CRON[[Respaldo opcional 1/min\nQ-1, apagado]] -.->|POST /api/internal/absence/sweep| SW
  SW --> PLAN[planAbsenceAlerts\npuro]
  PRES --> CP[computePresence\npuro]
  DISP --> CP
  EVAC --> CP
  ALR --> LIVE[absenceItemLiveState\npuro]
  subgraph Reutilizado
    RES[resolveEffectiveShift ADR 007]
    ASSOC[associateEntries / associateExits ADR 005]
    COV[shiftLeaveCoverage + alertEligibility ADR 039]
    NOTIF[createNotification ADR 039]
  end
  PLAN --> RES & ASSOC & COV
  CP --> RES & ASSOC & COV
  PLAN --> DB[(AbsenceAlert / Item\nNotification)]
  DB --> NOTIF
  DASH[Dashboard «Presentes ahora»] --> CP
```

### 2.2 Cómo se cumplen los umbrales de tiempo en Netlify

#### 2.2.1 Restricciones reales
- [Seguro] Netlify ejecuta funciones sin estado y por petición; no hay un proceso que «despierte» a una hora dada (E5).
- [Seguro] Las funciones programadas de Netlify tienen un límite de ejecución de 30 s, usan cron en UTC y **solo corren en despliegues publicados**, no en *deploy previews* ni *branch deploys* ([docs de Netlify](https://docs.netlify.com/build/functions/scheduled-functions/)). [Probable] Aceptan `* * * * *`; no está documentado un mínimo, y un tercero afirma un mínimo horario en planes bajos ([Crontap](https://crontap.com/blog/netlify-scheduled-functions-alternative), no verificado). Hay que comprobarlo en la cuenta.
- [Seguro] En los planes por créditos de Netlify, el cómputo de las funciones (normales, programadas y de fondo) se factura a 10 créditos por GB-hora y las peticiones web a 2 créditos por cada 10.000 ([how credits work](https://docs.netlify.com/manage/accounts-and-billing/billing/billing-for-credit-based-plans/how-credits-work/), [functions usage](https://docs.netlify.com/build/functions/usage-and-billing/)). Una conexión mantenida abierta factura cómputo durante toda su duración.
- [Seguro] GitHub Actions no programa por debajo de 5 minutos y avisa de que las ejecuciones programadas pueden retrasarse con carga alta. Cada ejecución factura al menos 1 minuto (comentario vigente en `biometrics-jobs.yml:6-7`).

#### 2.2.2 Comparación

| Opción | Cumple ≤ 2 min / ≤ 60 s / ≤ 10 s | Coste estimado | Veredicto |
|---|---|---|---|
| **Evaluación perezosa en el sondeo existente** (elegida) | Sí, si alguien de la empresa tiene CheckIn abierto. Peor caso para el destinatario con el panel abierto: 2 sondeos (≤ 60 s) | ≈ 0 extra: reutiliza las peticiones de 30 s del ADR 039. Solo un sondeo de cada ~40 paga el barrido (arrendamiento de 20 s) | **Elegida** |
| Sondeo de las vistas (30 s presentes, 5 s pase, 30 s pantalla) | ≤ 30 s + latencia; ≤ 5 s + latencia | [Especulando] ≈ 15 créditos/mes por usuario con el panel visible 8 h/día; ≈ 25 créditos/mes por pantalla de sucursal encendida 12 h/día; un simulacro de 15 min con 3 personas ≈ 540 peticiones | **Elegido** para las vistas |
| Barredor de respaldo cada minuto (Supabase Cron + `pg_net`, o función programada de Netlify) | Cumple aunque nadie tenga la app abierta | [Especulando] 43.200 invocaciones/mes del barrido ≈ 60-140 créditos/mes según la duración real y la opción | **Construido y apagado** (Q-1) |
| GitHub Actions cada 5 min | No (≥ 5 min + retrasos) | ≈ 8.640 min/mes de Actions | Descartada (§4.2) |
| SSE (Server-Sent Events) | Sí en teoría | [Probable] Prohibitivo: 1 pestaña abierta 8 h a 1 GB ≈ 8 GB-h/día ≈ 80 créditos/día por usuario; además las funciones cortan las conexiones largas y obligan a reconectar | Descartada (§4.3) |
| Supabase Realtime | Sí | Gratis en la capa de Supabase | Descartada por seguridad (§4.4) |

Las cifras de créditos son [Especulando]: dependen de la duración real de cada función, que se mide en staging (prueba P-15 de §8) antes de encender el flag.

#### 2.2.3 Presupuesto de latencia

| Requisito | Mecanismo | Peor caso de diseño |
|---|---|---|
| CA-1.2 alerta visible ≤ 2 min tras `inicio + X` | Sondeo de 30 s del destinatario → barrido con arrendamiento de 20 s → la misma respuesta devuelve el contador ya actualizado | ≤ 60 s + tiempo del barrido. Si el primer sondeo cae dentro del arrendamiento de otro barrido anterior a `inicio + X`, el siguiente (30 s después) ya lo encuentra libre |
| CA-1.5 «Llegó» ≤ 2 min | Estado calculado al leer; P2 y la barra superior sondean cada 30 s | ≤ 30 s |
| Marca diferida sincronizada tarde | Igual: la marca existe en cuanto el servidor la acepta | ≤ 30 s tras la sincronización |
| CA-7.3 / CA-8.3 presentes ≤ 60 s | Sondeo de 30 s con la pestaña visible | ≤ 30 s + consulta |
| CA-11.5 pase ≤ 10 s entre usuarios | Sondeo de 5 s con delta por `seq` | ≤ 5 s + ida y vuelta |
| CA-8.3 «Sin conexión» a los 3 min | Reloj del cliente sobre la hora del último éxito | Exacto |

[Probable] Sin el respaldo de Q-1, una alerta cuyo vencimiento ocurre sin ninguna sesión abierta en la empresa se materializa al abrir la primera. No cambia lo que el supervisor ve (la ve en cuanto abre), pero sí la métrica M-1 de producción. Por eso cada alerta guarda `evaluateAt` (debía), `createdAt` (se materializó) y `trigger` (`POLL` | `PAGE` | `CRON`), y M-1 se mide como `createdAt − max(evaluateAt, primer sondeo de la empresa posterior a evaluateAt)` mientras el respaldo esté apagado.

#### 2.2.4 Barrido perezoso (`maybeRunAbsenceSweep`)

```mermaid
sequenceDiagram
  participant C as Cliente (sondeo 30 s)
  participant R as GET /api/notifications/unread-count
  participant S as AbsenceSweepState
  participant P as planAbsenceAlerts (puro)
  participant D as Postgres
  C->>R: sondeo (sesión de panel o portal)
  R->>S: UPDATE ... SET lastRunAt = now WHERE companyId = ? AND lastRunAt < now − 20 s AND (nextDueAt ≤ now OR lastFullAt < now − 5 min) RETURNING
  alt arrendamiento obtenido
    R->>D: turnos efectivos, entradas, cobertura, ítems existentes
    R->>P: plan(now)
    P-->>R: grupos e ítems nuevos, nextDueAt
    R->>D: TX: AbsenceAlert (upsert) + AbsenceAlertItem (ON CONFLICT DO NOTHING) + Notification (dedupeKey)
  end
  R-->>C: { unread, absence: { pendingPeople, openRollCall } }
```

- **Arrendamiento** por fila (`UPDATE … WHERE lastRunAt < now − 20 s RETURNING`): funciona con el *pooler* de Supabase en modo transacción, al contrario que un `pg_advisory_lock` de sesión. [Seguro] Con varias pestañas o usuarios, como mucho un barrido cada 20 s por empresa.
- **Atajo barato:** `nextDueAt` = el siguiente `evaluateAt` pendiente de hoy, acotado a `now + 5 min`. Si `nextDueAt > now` y el último barrido completo tiene menos de 5 min, el sondeo no barre (una lectura de una fila). Publicar turnos, guardar la política y crear o resolver un permiso o una emergencia ponen `nextDueAt = now` (`touchAbsenceSweep(companyId)`, sin transacción propia).
- **Presupuesto:** 1,5 s dentro del sondeo; si no termina, procesa por sucursales y deja el resto con `nextDueAt = now`. El endpoint interno tiene 25 s por ejecución y devuelve `limitReached`, con el patrón de `biometrics-jobs.yml`.
- **Quién lo dispara:** el sondeo de la barra superior del panel y del portal (cualquier sesión de la empresa), la carga de `/admin/presentes` y, si el dueño lo enciende, `POST /api/internal/absence/sweep`.
- El mismo barrido hace también el escalado (HU-6, Could) y el cierre automático de pases de más de 12 h (CA-12.5).

### 2.3 Presentes: una sola función (`src/lib/domain/presence/`)

#### 2.3.1 Contrato

```ts
computePresence(input: {
  now: Date;
  scope: { branchId: string } | { company: true };
  employees: PresenceEmployee[];   // id, firstName, lastName, jobTitle, branchId, fieldWorker, employedNow
  shifts: EffectiveShift[];        // ayer y hoy, de resolveEffectiveShift (ADR 007), con origin y holiday
  punches: PresencePunch[];        // ventana [now − 36 h, now + 5 min], los REJECTED se ignoran dentro
  coverage: Map<string, ShiftLeaveCoverage>;  // shiftLeaveCoverage (ADR 039), sin redefinir
  vacationShiftIds: Set<string>;
  alertedShiftKeys: Set<string>;   // `${employeeId}|${shiftDate}` con AbsenceAlertItem
  branchNames: Map<string, string>;
}): PresenceSnapshot
```

`PresenceSnapshot` = `{ serverNow, counts: { present, onBreak, expectedNoEntry, expectedWithAlert, notExpected, exitNotRecorded, fieldOpen, elsewhere }, present[], expectedNoEntry[], notExpected[], exitNotRecorded[], fieldOpen[], elsewhere[] }`. Cada fila lleva solo `employeeId`, nombre, puesto, `entryAt`, `entryBranchId` y etiquetas (`ON_BREAK`, `PENDING_APPROVAL`, `NO_SHIFT_TODAY`, `OFFLINE_CAPTURED`, `FROM_OTHER_BRANCH`). Nunca selfie, coordenadas, distancia ni motivo.

#### 2.3.2 Reglas

| # | Regla |
|---|---|
| PR-R1 | **Entrada abierta.** Para cada `CLOCK_IN` no rechazado de la ventana se calcula su **plazo de salida**: si `associateEntries` la asocia a un turno, `min(fin + 4 h, inicio del siguiente turno − 1 ms)` (el mismo de `associateExits`); si no, `entrada + 12 h` (P-7). |
| PR-R2 | Si hay un `CLOCK_OUT` no rechazado en `(entrada, plazo]`, la entrada está cerrada. Si no, y `now ≤ plazo`, la entrada está **abierta**; si `now > plazo`, es una **salida no registrada**. Solo la última entrada puede estar abierta; una entrada nueva no borra la anterior de «Salidas no registradas» (CA-9.3). |
| PR-R3 | **Presente** = entrada abierta cuyo `Punch.branchId` es la sucursal evaluada. Con la última marca de jornada `BREAK_START` sin `BREAK_END` posterior lleva `ON_BREAK` y **sigue contando** como presente (glosario de la spec). `PENDING` cuenta con `PENDING_APPROVAL`. |
| PR-R4 | **Personal de campo** (`fieldWorker`) con entrada abierta va a `fieldOpen` y no suma en `present` (P-6). |
| PR-R5 | **Otra sucursal (PR-4):** para la sucursal B, quien es de A y tiene la entrada abierta en B es presente con `FROM_OTHER_BRANCH`. Para A, aparece en `elsewhere` con el nombre de B y la hora. Ninguna sucursal recibe nada más de la otra. Hoy esto solo ocurre con quioscos (E7). |
| PR-R6 | **Esperados sin entrada:** turno efectivo con `inicio ≤ now < fin`, `alertEligibility(...).expected = true` y sin entrada asociada. `expectedWithAlert` cuenta los que tienen un `AbsenceAlertItem` (hint «N con aviso enviado», P-UX-6). |
| PR-R7 | **No esperados hoy:** turno de hoy con `expected = false` (permiso, vacaciones, emergencia avisada), `isFreeDay`, feriado con turno solo proyectado (P-4) o sin turno; solo la categoría, nunca el motivo (PR-3). |
| PR-R8 | **Salidas no registradas visibles:** las de PR-R2 cuyo plazo venció en las últimas 24 h. |
| PR-R9 | `OFFLINE_CAPTURED` sale de **una sola** función `isOfflineCaptured(punch)`, hoy `punch.deferred === true`. Cuando llegue el ADR 040 se amplía ahí (§2.9). |
| PR-R10 | Vista de empresa (ADMIN, HR, SUPER_ADMIN dentro de una empresa): los totales son la suma por sucursal de la entrada; las entradas sin `branchId` cuentan en el total con «Sin sucursal». |

#### 2.3.3 Coherencia con Dashboard y Asistencia (CA-7.5, CA-9.5, P-UX-10)
- **Dashboard:** con el flag encendido, la tarjeta pasa a **«Presentes ahora»** = `counts.present` del alcance (sucursal del supervisor o empresa), hint «N en descanso» y enlace a `/admin/presentes`. Deja de usar la ventana de 16 h y de excluir a quien está en descanso. La tabla «Marcajes en vivo» toma el estado de cada fila del mismo `PresenceSnapshot`, para que la pantalla no tenga dos definiciones. Con el flag apagado sigue el cálculo actual. La rama vieja se elimina en la versión siguiente a encender el flag (tarea B7-3).
- **Portal `/marcar`:** `deriveWorkStatus` sigue para la tarjeta del propio colaborador. No es una cifra de presentes; unificarlo queda como recomendación (§9.2, R-9).
- **Asistencia:** como `computePresence` usa `associateEntries` y `associateExits`, «Salida no registrada» = turno con entrada, sin salida asociada y con el plazo vencido. Asistencia rotula «Falta la salida» también durante el turno (E6), así que **CA-9.5 se mide sobre turnos con el plazo vencido**: para una fecha D, el número de «Falta la salida» de Asistencia con `now > plazo` es igual al de «Salidas no registradas» con entrada asociada a un turno de D. Las entradas sin turno (regla de 12 h) no aparecen en Asistencia y se cuentan aparte (Q-6).
- **Corte diario (ADR 021):** no cambia (spec §7). La alerta y los presentes son del momento; el corte sigue siendo el cierre del día.

### 2.4 Alertas de ausencia

#### 2.4.1 Reglas de planificación (`planAbsenceAlerts`, puro)

| # | Regla |
|---|---|
| AL-R1 | **Candidatos:** turnos efectivos (`resolveEffectiveShift`, publicado > horario base > sin turno, ADR 007) de las fechas locales de ayer y hoy, de colaboradores con periodo de servicio vigente, `active`, en una sucursal activa (o sin sucursal), con `evaluateAt ≤ now < fin del turno`. Pasado el fin del turno no se materializa nada: lo cubre el corte. |
| AL-R2 | **Umbral vigente al inicio del turno:** `X = thresholdAt(shift.startAt, branchId)` = la última fila de `AbsenceAlertPolicy` con `effectiveFrom ≤ shift.startAt` (primero la de la sucursal, si `thresholdMin` no es nulo; si no, la de la empresa). Si en ese instante las alertas estaban apagadas o no había política y el defecto es «apagadas» (Q-2), no hay alerta. Además, si **ahora** están apagadas, no se materializa ninguna (CA-2.4). |
| AL-R3 | **Elegibilidad:** `alertEligibility(shift, coverage, X, { vacation })` del ADR 039, sin redefinir: `evaluateAt`, la exclusión por permiso, vacaciones o emergencia avisada y la etiqueta «Solicitud de permiso pendiente». La cobertura se carga **siempre** (también con `LEAVE_REQUESTS` apagado), porque las tablas existen y las solicitudes antiguas cuentan (E13). |
| AL-R4 | **Feriados (P-4):** si la fecha es `Holiday` y el turno viene solo del horario base (`origin = "contract"`), no se espera. Un turno asignado o publicado expresamente sí. |
| AL-R5 | **Entrada que evita la alerta:** cualquier `CLOCK_IN` `APPROVED` o `PENDING` asociado al turno por `associateEntries` (ventana `[inicio − 2 h, fin)`), marcado en cualquier sucursal. La entrada `REJECTED` no cuenta. Así se cumplen «marcó a tiempo», «entrada pendiente» y «marcó en otra sucursal». |
| AL-R6 | **Nocturnos:** el turno pertenece a su fecha local de inicio (ADR 003). Un turno de 22:00 a 06:00 se evalúa a las 22:00 + X del primer día; la entrada de las 21:55 cuenta por la ventana de −2 h; el turno del día anterior ya no está en su ventana de alerta a las 00:15 (AL-R1 exige `evaluateAt ≤ now < fin` y su `evaluateAt` fue la víspera, con su ítem ya creado o descartado). |
| AL-R7 | **Sucursal destinataria:** la sucursal **actual** del colaborador en el momento de materializar (D-5); se copia en el ítem. |
| AL-R8 | **Personal de campo:** se alerta igual, con la etiqueta `FIELD_WORKER` (P-6). |
| AL-R9 | **Idempotencia (CA-1.6):** índice único `AbsenceAlertItem(employeeId, shiftDate)`. Dos barridos simultáneos producen un solo ítem (`ON CONFLICT DO NOTHING`); el perdedor no notifica. |
| AL-R10 | **Agrupación (CA-1.3):** una alerta por `(companyId, branchKey, evaluateAt truncado al minuto)`, con `branchKey = branchId ?? "NONE"` (único). Si un ítem se añade después a una alerta ya notificada (por ejemplo, su entrada se rechazó más tarde), se emite una notificación adicional «1 persona más sin marcar entrada» con `dedupeKey = absence-item:{itemId}`. |

#### 2.4.2 Estado vivo de cada persona (`absenceItemLiveState`, puro, al leer)

| Orden | Condición en el momento de leer | Estado (texto de la UX §5.4) |
|---|---|---|
| 1 | Hay una acción registrada (HU-4) | «Atendida: [acción]» con quién y cuándo |
| 2 | Hay un `CLOCK_IN` asociado `PENDING` | «Entrada pendiente de aprobación» |
| 3 | Hay un `CLOCK_IN` asociado con `occurredAt ≤ evaluateAt` e `isOfflineCaptured` | «Marcó 7:58 a. m.» + «Registrada sin conexión» |
| 4 | Hay un `CLOCK_IN` asociado en otra sucursal | «Marcó en otra sucursal: Naco» |
| 5 | Hay un `CLOCK_IN` asociado (`APPROVED`) | «Llegó 8:40 a. m.» |
| 6 | Ninguna de las anteriores | «Sin marcar entrada» (pendiente) |

- Etiquetas secundarias calculadas al leer: «Turno modificado después del aviso» si el turno efectivo actual de `(employeeId, shiftDate)` ya no tiene el `shiftStartAt` copiado en el ítem, o ya no existe; «Escalada» si `escalatedAt` no es nulo; el aviso de quiosco sin conexión solo si existe un proveedor (§2.9).
- La alerta y sus ítems **nunca** se borran ni se reescriben al cambiar el estado (CA-1.5, historial).
- **Contador de la barra superior (CA-3.1, CA-3.4):** personas con estado 6 en ítems del alcance cuyo `shiftEndAt > now` o cuyo `evaluateAt` es de hoy (fecha local de RD). La lista P2 y el contador usan la misma función `pendingAbsenceItemsWhere(scope, now)` + `absenceItemLiveState`.

#### 2.4.3 Destinatarios y notificación
- `resolveAbsenceRecipients(branch, users, subscriptions)`, pura y con el patrón de `resolveLeaveRecipients`: los `SUPERVISOR` activos con `branchId` = la sucursal; si no hay ninguno, `ADMIN` y `HR` activos de la empresa (P-3); más los `ADMIN` y `HR` suscritos a esa sucursal (`AbsenceAlertSubscription`). Nunca SUPER_ADMIN ni EMPLOYEE.
- `kind` `ABSENCE_ALERT`, prioridad `HIGH`, `entity = "AbsenceAlert"`, `entityId = alert.id`, `href = /admin/presentes?vista=alertas#alerta-{id}`, `dedupeKey = absence:{alertId}`. Título «N personas sin marcar entrada»; cuerpo «[Sucursal] · turno de [hora] · aviso de [hora]». **Sin nombres** (UX N1, P-14).
- **Leída (CA-3.3):** abrir P2 con el ancla marca como leída la notificación de ese usuario (`markRead` por `entityId`). No afecta a los demás.
- **Escalado (HU-6, Could):** si a los Y minutos (`escalationMin`, 15 por defecto) ningún destinatario tiene `readAt`, se crea `ABSENCE_ALERT_ESCALATED` para ADMIN y HR (`dedupeKey = absence-esc:{alertId}`) y se fija `escalatedAt`.
- **Canales externos (HU-5):** fuera de esta entrega. El punto de extensión es `onAbsenceAlertCreated(alert)` después del `COMMIT`; #14 lo implementará con los textos de la UX §5.6.

#### 2.4.4 Acciones por persona (HU-4, Should)
- Catálogo cerrado (P-12): `CONTACTED_LATE`, `COVERED_BY_OTHER`, `NOTIFIED_ABSENCE`, `UNREACHABLE`, `NOT_APPLICABLE`. Si la acción es `NOT_APPLICABLE`, el motivo es obligatorio: `HAD_DAY_OFF`, `HAD_LEAVE`, `WRONG_SHIFT`, `PUNCHED_NOT_REFLECTED`, `OTHER` (CA-4.4). Nota opcional de 0 a 300 caracteres.
- `AbsenceAlertAction` es de solo inserción; la vigente es la última. Concurrencia optimista con `AbsenceAlertItem.actionVersion`: si cambió, `STALE` (UX «Esta acción cambió mientras la veías»).
- Registrar una acción **no** crea marcajes, solicitudes, ajustes ni amonestaciones (I-AL-1). «Avisó ausencia» no aprueba ningún permiso: la UX ofrece un **enlace** al flujo A4 del ADR 039, que es una acción aparte.

#### 2.4.5 Configuración (HU-2)
- `AbsenceAlertPolicy`: historial de solo inserción. Guardar crea una fila con `effectiveFrom = now`. CA-2.1 se cumple porque los turnos ya iniciados resuelven su umbral con una fila anterior.
- Rango de 5 a 120 (CHECK en la base y zod). X menor que `Company.lateToleranceMin` devuelve `warnings: ["BELOW_TOLERANCE"]` y guarda (P-1).
- Por sucursal (CA-2.5, Could): fila con `branchId` y `thresholdMin` (nulo = «Igual que la empresa»). El encendido es solo de empresa.
- Suscripciones de ADMIN y HR (P-3): `AbsenceAlertSubscription`, con su propia acción de guardado.

### 2.5 Pantalla de sucursal (HU-8, P-UX-13)

- **Decisión:** un uso de dispositivo **distinto** del quiosco. Se añade `PRESENCE_DISPLAY` a `DeviceType`. Motivos: (1) el quiosco no puede mostrar la lista mientras alguien marca; (2) todas las rutas del quiosco exigen `type = KIOSK` y `role = "KIOSK"` (E8), así que la pantalla **no puede marcar** sin tocar una sola línea de esas rutas.
- **Emparejamiento:** el QR de un solo uso existente (`DeviceEnrollmentToken` con `type = PRESENCE_DISPLAY`). ADMIN y HR lo generan desde Dispositivos eligiendo «Pantalla de presentes». La vinculación por OTP de 6 dígitos queda como ampliación (Q-8), porque `kiosk-otp.ts` fija `KIOSK` en 3 lugares.
- **Sesión:** cookie propia `checkin_display_session` (JWT HS256, `role = "PRESENCE_DISPLAY"`, `deviceId`, `companyId`, `branchId`, 90 días como el quiosco). Cada petición vuelve a comprobar en la base `Device` `ACTIVE`, sin `suspendedAt`, `type = PRESENCE_DISPLAY` y sucursal activa.
- `lifecycle.ts` suspende también las pantallas al desactivar la sucursal. La tabla de dispositivos rotula «Pantalla de presentes» (hoy rotularía «Personal BYOD», E8).
- **Datos (P-8):** solo nombre + inicial del apellido, puesto y total; sin IDs de colaborador, horas ni etiquetas. Si hay un pase abierto, solo `rollCallOpen: true`.
- **Ruta:** `/pantalla/presentes`, fuera de `/admin` y `/kiosk`, sondeo de 30 s y tema oscuro fijo.

### 2.6 Pase de lista de evacuación

#### 2.6.1 Ciclo de vida

```mermaid
stateDiagram-v2
  [*] --> OPEN: iniciar (REAL o DRILL), lista congelada
  OPEN --> OPEN: SET_STATUS / ADD_PERSON (eventos con seq)
  OPEN --> CLOSED: cerrar (MANUAL)
  OPEN --> CLOSED: 12 h abierto (AUTO, CA-12.5)
  CLOSED --> [*]
```

#### 2.6.2 Inicio y lista congelada (HU-10)
- Solo un pase `OPEN` por sucursal (CA-10.4), con un **índice único parcial** `("branchId") WHERE status = 'OPEN'` (SQL en la migración; Prisma no lo expresa). Un segundo intento recibe `200` con el pase existente y `alreadyOpenBy` (UX «Ana Pérez ya inició este pase…»).
- La lista sale de `computePresence({ branchId })` en el mismo instante: `present` (incluidos `ON_BREAK`, `PENDING_APPROVAL` y `FROM_OTHER_BRANCH`). Quedan fuera `exitNotRecorded` y `fieldOpen`, que la pantalla ofrece como secciones consultables con «Añadir al pase» (P-6, P-7, CA-9.2).
- Se guarda una **foto** por persona (nombre visible, puesto y etiquetas del momento). El registro cerrado no cambia si después se edita el colaborador.
- Una sola transacción: `EvacuationRollCall` + `createMany` de las entradas + evento `STARTED` + bitácora + notificación `EVACUATION_STARTED` (P-UX-4) a los demás SUPERVISOR de la sucursal, ADMIN y HR. [Probable] Con 200 personas son unos 200 `INSERT` en lote: muy por debajo de los 5 s de CA-10.2 (prueba P-12).

#### 2.6.3 Marcado y concurrencia (HU-11, CA-11.5)
- Cada cambio es un evento `{ clientEventId, entryId, type: SET_STATUS, toStatus, clientAt }`. El servidor asigna `seq` con `UPDATE "EvacuationRollCall" SET "lastSeq" = "lastSeq" + 1 … RETURNING`: la fila del pase serializa las escrituras de ese pase.
- **Gana el último cambio** según su hora efectiva: `effectiveAt = clamp(clientAt, startedAt, serverReceivedAt)`. El evento se aplica al estado vigente si `effectiveAt ≥ entry.statusEffectiveAt` (empate: el `seq` mayor). Si no, queda en el historial con `applied = false`. Así un cambio sin conexión que llega tarde no pisa uno posterior hecho con red, y los dos quedan registrados.
- `clientEventId` es único por pase: un reenvío devuelve `DUPLICATE` sin efecto.
- «Volver a Sin confirmar» solo se acepta como **Deshacer** (`undoOf` = el `clientEventId` deshecho), según P-UX-16.
- **Añadir persona (CA-11.4):** `ADD_PERSON` con `origin` `AT_ASSEMBLY` (entró sin marcar), `LATE_ENTRY` (CA-10.3), `FIELD` o `EXIT_NOT_RECORDED`. Nunca crea un marcaje.
- **«Entró después de iniciar» (CA-10.3):** se calcula en cada lectura con una consulta indexada: `CLOCK_IN` no rechazados con `branchId` = la sucursal, `occurredAt > startedAt` y sin entrada en el pase.
- **«También marcando»:** actores con eventos en los últimos 5 min, sin latidos (cero escrituras extra por sondeo).

#### 2.6.4 Lectura en vivo
`GET /api/evacuation/roll-calls/{id}?afterSeq=N` devuelve los eventos con `seq > N`, el estado vigente de las entradas afectadas, los contadores y `lastSeq`. Con `afterSeq = 0` devuelve todo. El cliente sondea cada **5 s** solo con la pestaña visible y aplica el delta sin reordenar las filas (UX E2).

#### 2.6.5 Cola sin conexión del pase (CA-11.6, Should; P-UX-7 y P-UX-14)
- Cola propia `checkin:evac-queue:{rollCallId}` en `localStorage`, con la mecánica de `src/app/marcar/offline-queue.ts` y `src/lib/leave-ui/emergency-queue.ts`: `clientEventId`, reenvío al volver la red y sin reintento de los 4xx. **Solo contiene** IDs, estados y horas. Ningún nombre, selfie, código de empleado ni credencial (ADR 034 §6.1).
- La lista con nombres vive en memoria y en `sessionStorage` de la pestaña (se borra al cerrarla).
- **Iniciar sin conexión (P-UX-7, aprobada):** solo si la pestaña de Presentes tenía cargada una foto (`sessionStorage`, con su hora). El cliente genera `clientRollCallId` y la lista. Al volver la red envía `POST /roll-calls` con `offline: { clientStartedAt, snapshotAt, employeeIds }`; el servidor valida que cada ID sea de la empresa y fusiona:
  - si ya hay un pase abierto en la sucursal, devuelve ese y añade como `AT_ASSEMBLY` a quien no esté;
  - el registro muestra «Iniciado sin conexión con la lista de las HH:MM».
- Cerrar con cambios sin enviar está deshabilitado (UX E4). Un evento que llega después de que **otro** usuario cerró el pase recibe `ROLL_CALL_CLOSED` (409) y la fila muestra «No se envió: el pase ya estaba cerrado». El registro cerrado no se modifica (CA-12.3).
- **Pantalla encendida:** hook `useScreenWakeLock(active)` con `navigator.wakeLock.request("screen")`, detección de la función, nueva solicitud en `visibilitychange` y liberación al salir. Se usa en E2 (pase abierto) y en S1 (pantalla de sucursal). [Probable] Es Baseline desde 2024. En Safari para iOS en modo de pantalla de inicio funciona desde versiones recientes; sin soporte, se muestra «Mantén la pantalla encendida mientras marcas». No se usan trucos con vídeo oculto.

#### 2.6.6 Cierre y registro (HU-12)
- `POST …/close` es idempotente. Queda `closedById`, `closedAt`, `closeMode = MANUAL`. El cierre automático lo hacen el barrido perezoso, la lectura del pase y un paso nuevo del trabajo horario existente (`closeMode = AUTO`, «Cerrado automáticamente»).
- El registro cerrado es de solo lectura en la app y en la API: no hay ninguna ruta de edición ni de borrado. Duración y «hasta la última confirmación» (CA-13.1) se calculan con los eventos.
- PDF en carta vertical, 50 personas por página, con PDFKit (ya instalado, ADR 030-035), en `GET …/pdf`. «Imprimir» usa una hoja de estilos de impresión sobre E5. «Responsable: ____» se añade sin afirmar valor legal (P-UX-8). Descargar e imprimir quedan en la bitácora.

### 2.7 Retención
- **Pases de lista:** sin borrado (P-10). La tabla de eventos es de solo inserción. Ver Q-5 (Ley 172-13, Art. 15).
- **Alertas y acciones: 12 meses** (P-10). `POST /api/internal/absence/retention` borra por lotes `AbsenceAlert` (en cascada ítems y acciones) con `evaluateAt < now − 12 meses`, y las `Notification` de `kind` `ABSENCE_ALERT*` de la misma antigüedad, con `limitReached`. Va como paso del trabajo diario de las 05:30 UTC que ya existe. Es un borrado automático (Nivel 3): se construye detrás de `CHECKIN_ABSENCE_RETENTION=on`, **apagado** hasta la confirmación del abogado (Q-4).
- La bitácora (`AuditLog`) es inmutable. Por eso **no** guarda la nota libre de las acciones (solo códigos), para que la nota se borre a los 12 meses.

### 2.8 Permisos por rol y alcance
- El alcance se **relee de la base** en cada petición con `presenceScope()` (patrón de `reviewScope`). El JWT solo identifica.

| Acción | SUPERVISOR | ADMIN / HR | SUPER_ADMIN | EMPLOYEE / KIOSK / PRESENCE_DISPLAY |
|---|---|---|---|---|
| Ver presentes | Su sucursal; sin sucursal ⇒ `NO_BRANCH` y estado vacío, nunca datos (PR-1) | Cualquier sucursal y total de empresa | Solo dentro de la empresa de su sesión; sin empresa ⇒ estado vacío | No (la pantalla de sucursal tiene su endpoint mínimo) |
| Recibir alertas | Su sucursal | Sin supervisor o suscrito (P-3); escaladas | No | No |
| Ver alertas y registrar acción | Su sucursal | Empresa | Ver dentro de la empresa; sin acciones | No |
| Configurar umbral y escalado | No (`FORBIDDEN`) | Sí | Sí, dentro de una empresa | No |
| Iniciar, marcar y cerrar un pase | Su sucursal | Cualquier sucursal (en «Toda la empresa» debe elegir una) | No | No |
| Buscar «en toda la empresa» al añadir (P-UX-9) | Sí, solo nombre y puesto, con bitácora | Sí | No | No |
| Consultar pases cerrados | Su sucursal | Empresa | No | No |

- Una entidad fuera de alcance responde `NOT_FOUND`, sin revelar que existe.

### 2.9 Coordinación con ADR 040 y ADR 042
- **Nombres propios:** tablas `Absence*` y `Evacuation*`, valor de enum `PRESENCE_DISPLAY`, `kind` `ABSENCE_ALERT`, `ABSENCE_ALERT_ESCALATED` y `EVACUATION_STARTED`, flag `LIVE_ATTENDANCE`, carpetas `src/lib/domain/presence`, `src/lib/absence` y `src/lib/evacuation`. No se toca ninguna tabla ni columna de `Punch` salvo dos índices.
- **Marcas diferidas:** todo pasa por `isOfflineCaptured(punch)` (PR-R9). Hoy cubre el `deferred` del móvil. Si el ADR 040 reutiliza `Punch.deferred` para el quiosco, no hay nada que cambiar; si añade otra columna, se amplía solo esa función.
- **Quiosco sin conexión:** puerto `KioskConnectivityPort.offlineSince(branchId, at): Date | null`, con una implementación nula por defecto (la UX no muestra el aviso sin #19/#24). El ADR 040 aporta el adaptador. No se usa `Device.lastSeenAt` como sustituto: sin latidos daría falsos «sin conexión».
- **Migraciones:** nombre con fecha de implementación y sufijo `_presence_`. Si el 040 o el 042 llegan antes, se ordena después de las suyas. Las dos tocan `Device` como mucho con valores aditivos.

### 2.10 Invariante de no penalización (I-AL-1 a I-AL-4) verificable por test
- **I-AL-1 / I-AL-2 (arquitectura):** test que recorre `src/lib/domain/presence/**`, `src/lib/absence/**`, `src/lib/evacuation/**`, `src/app/api/{presence,absence,evacuation,display}/**` y `src/app/admin/presentes/**` y falla si aparece cualquier uso de los delegados `payrollAdjustment`, `disciplinaryNotice`, `terminationNovedad`, ni escrituras (`create|update|upsert|delete`) sobre `punch` o `request`. Patrón del test I-PE-1 del ADR 039.
- **I-AL-1 (datos):** test de integración que cuenta las filas de `PayrollAdjustment`, `DisciplinaryNotice`, `TerminationNovedad`, `Request` y `Punch` antes y después de la suite de la feature: diferencia 0 (criterio de la spec §3).
- **I-AL-3 (léxico):** todos los textos viven en `src/lib/presence-ui/texts.ts`; un test falla si contienen «falta», «penaliz», «descuento», «sanci» o «amonest» (sin distinguir tildes ni mayúsculas). «Falta la salida» de Asistencia no se reutiliza (P-UX-17).
- **I-AL-4:** ninguna ruta de la feature acepta un tipo de marcaje ni crea `Punch`; «Corregir en Asistencia» es un enlace (CA-9.4). Test de que la lista de rutas nuevas no expone verbos de escritura sobre marcajes.

---

## 3. Decisión de stack visual y UI

- **Librería de componentes:** ninguna nueva. Se usa el design system propio de `src/components/ui/` y el `MASTER.md` canónico del vault (Tailwind v4 con tokens `@theme inline`), como en el ADR 039 y la UX §2. Se descartan FlyonUI, Shadcn, Mantine, DaisyUI y Tremor: introducirían un segundo sistema visual en un proyecto que ya tiene tokens y `contrast.test.ts`.
- **Primitivas Baseline (HV-FE-001):** `<dialog>` nativo para E1, E3, E4 y P3 (patrón de `bottom-nav.tsx`); `<details>/<summary>` para las secciones plegables; Page Visibility API para los sondeos; Screen Wake Lock API con detección de función; `input type="search"`, `enterkeyhint` e `inputmode="numeric"`. Sin librerías de modales, de tiempo real ni de fechas.
- **Iconografía:** `lucide-react` (instalado), con los iconos de la UX §2, verificados por la UX en la versión 1.55: `UsersRound`, `UserRoundSearch`, `Coffee`, `CloudOff`, `HardHat`, `MapPin`, `DoorOpen`, `CalendarCheck2`, `LifeBuoy`, `Siren`, `ClipboardCheck`, `UserPlus`, `Undo2`, `Printer`, `TvMinimal`, `ClockAlert`, `ShieldCheck`, `CircleCheck`, `Clock` y `CalendarClock`.
- **Gráficos:** `recharts` (instalado, ADR 036), solo en el historial de simulacros (HU-13, Could), con tabla equivalente. Presentes y alertas no llevan gráficos ni deltas (UX §2, I-AL-2).
- **Layout shell:** el App Shell existente (sidebar de 240 px, topbar con selector claro/oscuro y barra inferior móvil). Módulo nuevo **Presentes** (`UsersRound`, contador ámbar). Cifras en `KpiCard` en rejilla Bento de 2 columnas en móvil y 4 desde `lg`. El pase (E2) es una pantalla de foco sin sidebar en móvil. La pantalla de sucursal es de pantalla completa con columnas por `@container`.
- **Indicador «En vivo» (P-UX-11):** se **retira** el actual (hex y animación decorativa, E2). En su lugar, `ConnectionFreshness` lee la hora del último sondeo correcto del mismo hook de la campana: «En vivo» (`success`, sin animación) si el último éxito tiene ≤ 75 s, y «Sin conexión · datos de las HH:MM» (`warning`) si no. No se muestra si no hay sondeo (los dos flags apagados).
- **Autorización de dependencias:** no se autoriza ninguna dependencia nueva de UI, gráficos, tiempo real ni PDF. `frontend-dev` usa `lucide-react` y `recharts`; `backend-dev` usa `pdfkit`, `zod`, `jose` y `node:crypto`, ya instalados.

---

## 4. Alternativas descartadas

### 4.1 Calcular las alertas solo al leer, sin materializarlas
**Descartada.** No hay dónde garantizar CA-1.6 (1 inclusión por turno), ni la notificación en el centro, ni el historial que no se borra (CA-1.5), ni las acciones de HU-4. Materializar con unicidad lo resuelve con una sola restricción.

### 4.2 GitHub Actions como evaluador
**Descartada.** El mínimo es de 5 min y las ejecuciones programadas pueden retrasarse, lo que incumple CA-1.2. Cada 5 min costaría unos 8.640 minutos de Actions al mes, por encima de lo que el proyecto ya decidió no gastar (E5). Se mantiene para lo que no tiene urgencia: cierre de pases a las 12 h (respaldo horario) y retención diaria.

### 4.3 SSE o WebSocket propios
**Descartada.** Netlify factura el cómputo de una función durante todo el tiempo que la conexión está abierta (10 créditos por GB-hora); una pestaña abierta 8 h equivale a unos 8 GB-hora diarios por usuario. Además, [Probable] las funciones tienen una duración máxima que obliga a reconectar, y los WebSocket no se pueden servir desde una función. El sondeo con la pestaña visible cumple los umbrales con un coste dos órdenes de magnitud menor.

### 4.4 Supabase Realtime (Postgres Changes o Broadcast)
**Descartada**, por la misma razón del ADR 039 §4.4: la sesión es un JWT propio y Realtime no aplica RLS por usuario sin emitir tokens de Supabase. Las tablas nuevas tienen RLS sin políticas (nadie lee por la API de Supabase). Un canal Broadcast público expondría nombres de colaboradores a quien adivine el canal. Una variante «solo aviso, sin datos» para disparar el refresco queda como mejora futura si el sondeo resultara caro (§9, R-3).

### 4.5 Reutilizar el quiosco (`/kiosk`) como pantalla de presentes
**Descartada** (P-UX-13). El quiosco marca: mostrar la lista mientras alguien marca expone nombres a cada persona que se acerca y complica sus rutas, que hoy son de un solo propósito. Un tipo de dispositivo propio hereda el aislamiento de las rutas por `type` y `role`.

### 4.6 Guardar el estado de cada persona de la alerta («Llegó») en la base
**Descartada.** Obligaría a un proceso que reescriba ítems cuando llega una marca (también diferida), con riesgo de carreras y de divergir de Asistencia. Calcularlo al leer con `associateEntries` es exacto, barato e inmune a marcas tardías.

### 4.7 «Gana el último» por hora de llegada al servidor
**Descartada.** Un cambio hecho sin conexión a las 10:44 y enviado a las 10:50 pisaría uno hecho con red a las 10:47. La hora efectiva acotada (`clamp(clientAt, startedAt, serverReceivedAt)`) respeta el orden real, y una hora de teléfono manipulada solo puede adelantar hasta la de llegada.

---

## 5. Contratos

### 5.1 Convenciones
- Sobre de respuesta y catálogo de errores del ADR 039 §5.1: `{ "ok": true, "data": … }` o `{ "ok": false, "code", "message", "field"?, "details"? }`. Horas en ISO 8601 con zona; fechas locales de RD `YYYY-MM-DD`.
- Todas las rutas GET con datos personales responden `Cache-Control: no-store, private`. El service worker ya es *Network-Only* para `/api/*` (ADR 034).
- Las rutas POST con cookie comprueban `Origin` igual al del sitio, como las del ADR 039.
- Flag apagado: `404 FEATURE_DISABLED` en todas las rutas nuevas; la ampliación del contador no aparece.

### 5.2 Errores nuevos (además de los del ADR 039 §5.2)

| Código | HTTP | Cuándo |
|---|---|---|
| `NO_BRANCH` | 403 | SUPERVISOR sin sucursal (la UI muestra el estado vacío de PR-1) |
| `BRANCH_REQUIRED` | 422 | Iniciar un pase sin elegir sucursal en «Toda la empresa» |
| `BRANCH_INACTIVE` | 409 | Sucursal desactivada |
| `ROLL_CALL_CLOSED` | 409 | Evento o cierre sobre un pase cerrado |
| `UNDO_ONLY` | 422 | `UNCONFIRMED` sin `undoOf` (P-UX-16) |
| `ENTRY_NOT_IN_ROLL_CALL` | 422 | `SET_STATUS` sobre una persona que no está en el pase |
| `ALREADY_IN_ROLL_CALL` | 409 | `ADD_PERSON` de alguien que ya está; `details.entryId` |
| `ACTION_REASON_REQUIRED` | 422 | `NOT_APPLICABLE` sin motivo |
| `STALE` | 409 | `actionVersion` distinta; `details` con la acción vigente |
| `DISPLAY_NOT_REGISTERED` | 401 | Pantalla sin sesión válida o dispositivo revocado, suspendido o de otro tipo |

### 5.3 Pulso de la barra superior (ampliación aditiva)
`GET /api/notifications/unread-count`. Con el flag encendido dispara `maybeRunAbsenceSweep` y añade el bloque `absence` **solo** a sesiones de panel con rol que recibe alertas o ve pases.
```json
{ "ok": true, "data": {
  "unread": 4,
  "absence": {
    "enabled": true,
    "pendingPeople": 3,
    "openRollCall": { "id": "ck…", "branchName": "Piantini", "kind": "REAL", "unconfirmed": 12 }
  },
  "serverNow": "2026-12-10T08:16:05-04:00"
} }
```
- Sin el flag o sin rol: la respuesta actual sin cambios (compatibilidad con `useUnreadCount`). `openRollCall` es `null` si no hay ninguno en el alcance.

### 5.4 Presentes
`GET /api/presence?branchId={id}` | `?scope=company` (solo ADMIN, HR y SUPER_ADMIN con empresa). El SUPERVISOR no envía `branchId`: se usa el suyo, y si envía otro, `403 FORBIDDEN`.
```json
{ "ok": true, "data": {
  "serverNow": "2026-12-10T10:47:12-04:00",
  "branch": { "id": "ck…", "name": "Piantini" },
  "counts": { "present": 24, "onBreak": 3, "expectedNoEntry": 3, "expectedWithAlert": 2, "notExpected": 5, "exitNotRecorded": 2, "fieldOpen": 2, "elsewhere": 1 },
  "present": [ { "employeeId": "ck…", "name": "María Gómez", "jobTitle": "Cajera", "initials": "MG", "photoUrl": null, "entryAt": "…", "breakSince": "…", "labels": ["ON_BREAK"], "entryBranchName": null } ],
  "expectedNoEntry": [ { "employeeId": "ck…", "name": "…", "jobTitle": "…", "shiftStartAt": "…", "minutesSinceStart": 6, "alerted": false, "labels": ["PENDING_LEAVE_REQUEST", "FIELD_WORKER"] } ],
  "notExpected": [ { "employeeId": "ck…", "name": "…", "category": "LEAVE" } ],
  "exitNotRecorded": [ { "employeeId": "ck…", "name": "…", "entryAt": "…", "shiftEndAt": "…", "attendanceHref": "/admin/asistencia?empleado=ck…&fecha=2026-12-09" } ],
  "fieldOpen": [ … ], "elsewhere": [ { "employeeId": "ck…", "name": "…", "branchName": "Naco", "entryAt": "…" } ],
  "openRollCall": null
} }
```
- `category` ∈ `LEAVE`, `VACATION`, `FREE_DAY`, `EMERGENCY` (nunca el motivo). `photoUrl` solo si ya existe una foto de perfil (PR-3); hoy el modelo no la tiene, así que es `null`.
- Con `scope=company`: `counts` de empresa + `byBranch: [{ branchId, name, counts }]`; las listas, limitadas a 500 filas.
- Errores: 401, 403 `NO_BRANCH` y `FORBIDDEN`, 404 `FEATURE_DISABLED`.
- Rendimiento (CA-7.4): ≤ 2 s con 200 colaboradores en staging. Índice nuevo `Punch(companyId, branchId, occurredAt)`.

### 5.5 Alertas
`GET /api/absence/alerts?date=YYYY-MM-DD&branchId=&pendingOnly=1` (por defecto hoy; hasta 12 meses atrás, P-UX-15).
```json
{ "ok": true, "data": {
  "enabled": true,
  "alerts": [ {
    "id": "ck…", "branchName": "Piantini", "evaluateAt": "…T08:15:00-04:00", "shiftsFrom": "…T08:00:00-04:00",
    "escalated": false,
    "summary": { "people": 3, "arrived": 1, "attended": 1, "pending": 1 },
    "kioskOfflineSince": null,
    "items": [ {
      "id": "ck…", "employeeId": "ck…", "name": "María Gómez", "jobTitle": "Cajera", "shiftStartAt": "…",
      "state": { "kind": "PENDING" },
      "labels": ["PENDING_LEAVE_REQUEST"],
      "action": null, "actionVersion": 0, "canAct": true
    } ]
  } ]
} }
```
- `state.kind` ∈ `PENDING`, `ARRIVED {at}`, `ARRIVED_OFFLINE {at}`, `OTHER_BRANCH {branchName, at}`, `ENTRY_PENDING_APPROVAL {at}`, `ATTENDED {actionCode, reasonCode?, by, at}`. `labels` ∈ `PENDING_LEAVE_REQUEST`, `FIELD_WORKER`, `SHIFT_CHANGED_AFTER_ALERT`.
- `action` incluye la nota y el historial (`[{actionCode, reasonCode, note, by, at}]`) solo para quien está en alcance.

**Server Action `recordAbsenceAction`** (`src/app/admin/presentes/actions.ts`), zod espejo de:
```json
{ "$schema": "http://json-schema.org/draft-07/schema#", "title": "RecordAbsenceAction", "type": "object",
  "required": ["itemId", "actionVersion", "actionCode"],
  "properties": {
    "itemId": { "type": "string", "maxLength": 40 },
    "actionVersion": { "type": "integer", "minimum": 0 },
    "actionCode": { "enum": ["CONTACTED_LATE", "COVERED_BY_OTHER", "NOTIFIED_ABSENCE", "UNREACHABLE", "NOT_APPLICABLE"] },
    "reasonCode": { "enum": ["HAD_DAY_OFF", "HAD_LEAVE", "WRONG_SHIFT", "PUNCHED_NOT_REFLECTED", "OTHER"] },
    "note": { "type": "string", "maxLength": 300 }
  }, "additionalProperties": false }
```
Devuelve `{ ok, code?, message, fieldErrors?, conflict? }`. Errores: `ACTION_REASON_REQUIRED`, `STALE` (con la acción vigente), `NOT_FOUND`, `FORBIDDEN`. `UPDATE … WHERE id = ? AND "actionVersion" = ?`; 0 filas ⇒ `STALE`.

**Server Action `saveAbsencePolicy`** (ADMIN, HR; SUPER_ADMIN con empresa):
```json
{ "title": "SaveAbsencePolicy", "type": "object", "required": ["enabled", "thresholdMin"],
  "properties": {
    "enabled": { "type": "boolean" },
    "thresholdMin": { "type": "integer", "minimum": 5, "maximum": 120 },
    "escalation": { "type": "object", "properties": { "enabled": { "type": "boolean" }, "minutes": { "type": "integer", "minimum": 5, "maximum": 120 } } },
    "branchOverrides": { "type": "array", "maxItems": 200, "items": { "type": "object", "required": ["branchId"],
      "properties": { "branchId": { "type": "string" }, "thresholdMin": { "type": ["integer", "null"], "minimum": 5, "maximum": 120 } } } }
  }, "additionalProperties": false }
```
Respuesta: `{ ok: true, warnings: ["BELOW_TOLERANCE"]?, effectiveFrom }`. Errores: `VALIDATION_FAILED` («Indica un valor entre 5 y 120 minutos», `field: "thresholdMin"`), `FORBIDDEN`. `escalation` y `branchOverrides` se rechazan con `VALIDATION_FAILED` mientras no se construyan (Could), para no aceptar campos sin efecto.

**Server Action `saveAbsenceSubscriptions`** (ADMIN, HR): `{ branchIds: string[] (0-200) }` ⇒ reemplaza las suyas; bitácora con antes y después.

### 5.6 Pase de lista

**`POST /api/evacuation/roll-calls`**
```json
{ "$schema": "http://json-schema.org/draft-07/schema#", "title": "StartRollCall", "type": "object",
  "required": ["branchId", "kind"],
  "properties": {
    "branchId": { "type": "string", "maxLength": 40 },
    "kind": { "enum": ["REAL", "DRILL"] },
    "clientRollCallId": { "type": "string", "minLength": 8, "maxLength": 64 },
    "offline": { "type": "object", "required": ["clientStartedAt", "snapshotAt", "employeeIds"], "properties": {
      "clientStartedAt": { "type": "string", "format": "date-time" },
      "snapshotAt": { "type": "string", "format": "date-time" },
      "employeeIds": { "type": "array", "maxItems": 1000, "items": { "type": "string", "maxLength": 40 } } } }
  }, "additionalProperties": false }
```
- `201`: `{ id, kind, branchId, startedAt, startedBy, lastSeq, entries: [...], counts, startedOffline: false }`.
- `200` si ya había uno abierto: el mismo cuerpo + `alreadyOpenBy: { name, at }`.
- Idempotente por `clientRollCallId` (único por empresa).
- Errores: `BRANCH_REQUIRED`, `BRANCH_INACTIVE`, `FORBIDDEN`, `NO_BRANCH`, `VALIDATION_FAILED` (IDs ajenos a la empresa).

**`GET /api/evacuation/roll-calls/{id}?afterSeq=0`**
```json
{ "ok": true, "data": {
  "id": "ck…", "status": "OPEN", "kind": "REAL", "branchName": "Piantini", "startedAt": "…", "startedBy": "Pedro Díaz",
  "lastSeq": 57,
  "counts": { "UNCONFIRMED": 12, "MISSING": 1, "SAFE": 10, "LEFT_BEFORE": 1, "added": 1 },
  "entries": [ { "id": "ck…", "employeeId": "ck…", "name": "María Gómez", "jobTitle": "Cajera", "origin": "FROZEN",
                 "labels": ["ON_BREAK"], "status": "SAFE", "statusAt": "…", "statusBy": "Ana P.", "version": 3 } ],
  "events": [ { "seq": 57, "entryId": "ck…", "type": "SET_STATUS", "toStatus": "SAFE", "by": "Ana P.", "effectiveAt": "…", "applied": true } ],
  "lateEntries": [ { "employeeId": "ck…", "name": "…", "jobTitle": "…", "entryAt": "…" } ],
  "candidates": { "fieldOpen": [ … ], "exitNotRecorded": [ … ] },
  "activeMarkers": ["Ana P."]
} }
```
Con `afterSeq > 0`, `entries` trae solo las afectadas. `candidates` solo viene con `afterSeq = 0` o cada 30 s (`includeCandidates=1`).

**`POST /api/evacuation/roll-calls/{id}/events`** (lote de 1 a 100; lo usa también la cola sin conexión)
```json
{ "title": "RollCallEvents", "type": "object", "required": ["events"],
  "properties": { "events": { "type": "array", "minItems": 1, "maxItems": 100, "items": { "type": "object",
    "required": ["clientEventId", "type", "clientAt"],
    "properties": {
      "clientEventId": { "type": "string", "minLength": 8, "maxLength": 64 },
      "type": { "enum": ["SET_STATUS", "ADD_PERSON"] },
      "entryId": { "type": "string" },
      "employeeId": { "type": "string" },
      "toStatus": { "enum": ["SAFE", "MISSING", "LEFT_BEFORE", "UNCONFIRMED"] },
      "undoOf": { "type": "string", "maxLength": 64 },
      "origin": { "enum": ["AT_ASSEMBLY", "LATE_ENTRY", "FIELD", "EXIT_NOT_RECORDED"] },
      "clientAt": { "type": "string", "format": "date-time" } } } } },
  "additionalProperties": false }
```
Respuesta `200`: `{ results: [{ clientEventId, outcome: "APPLIED" | "SUPERSEDED" | "DUPLICATE" | "REJECTED", code?, seq?, entry? }], lastSeq }`. Un rechazo individual (`UNDO_ONLY`, `ENTRY_NOT_IN_ROLL_CALL`, `ALREADY_IN_ROLL_CALL`) no aborta el lote. Pase cerrado: `409 ROLL_CALL_CLOSED` para todo el lote.

**`POST /api/evacuation/roll-calls/{id}/close`** `{}` ⇒ `200 { status: "CLOSED", closedAt, closedBy, closeMode, summary }`; repetido ⇒ `200` con el mismo cuerpo.

**`GET /api/evacuation/roll-calls?branchId=&kind=REAL|DRILL&from=&to=&cursor=`** ⇒ historial (E6): `{ items: [{ id, startedAt, branchName, kind, people, minutesToLastConfirmation, result: {SAFE, MISSING, LEFT_BEFORE, UNCONFIRMED}, closeMode }], nextCursor }`.

**`GET /api/evacuation/roll-calls/{id}/candidates?q=jos&scope=branch|company`** (E3): `q` de 2 a 60 caracteres, búsqueda sin tildes y parametrizada, como mucho 20 resultados `{ employeeId, name, jobTitle }`. `scope=company` queda en la bitácora (P-UX-9).

**`GET /api/evacuation/roll-calls/{id}/pdf`** ⇒ `application/pdf`, `Content-Disposition: attachment`, `no-store`; bitácora `evacuation.export`.

### 5.7 Pantalla de sucursal
- Emparejamiento: `POST /api/devices/token` acepta `type: "PRESENCE_DISPLAY"` (ADMIN y HR). `POST /api/devices/pair` con un token de ese tipo crea el `Device`, emite `checkin_display_session` y responde `{ redirect: "/pantalla/presentes" }`.
- `GET /api/display/presence` (solo con la cookie de pantalla):
```json
{ "ok": true, "data": { "branchName": "Piantini", "serverNow": "…", "total": 24,
  "people": [ { "name": "Ana P.", "jobTitle": "Caja" } ], "rollCallOpen": false } }
```
Errores: `401 DISPLAY_NOT_REGISTERED`, `409 BRANCH_INACTIVE`, `404 FEATURE_DISABLED`.

### 5.8 Internos (`x-cron-secret`, `cronAuthorized`)

| Ruta | Respuesta | Disparo |
|---|---|---|
| `POST /api/internal/absence/sweep` | `{ enabled, companies, alertsCreated, itemsCreated, escalated, autoClosed, limitReached }` | Respaldo de 1 min **apagado** (Q-1) |
| `POST /api/internal/evacuation/auto-close` | `{ enabled, closed, limitReached }` | Paso nuevo del trabajo horario de `biometrics-jobs.yml` |
| `POST /api/internal/absence/retention` | `{ enabled, deletedAlerts, deletedNotifications, limitReached }` | Paso nuevo del trabajo diario de las 05:30 UTC; `enabled: false` sin `CHECKIN_ABSENCE_RETENTION=on` |

### 5.9 Esquema de datos (contrato Prisma, resumido)

```prisma
enum DeviceType { KIOSK EMPLOYEE_BYOD PRESENCE_DISPLAY }        // + 1 valor (migración aparte)
enum AbsenceActionCode   { CONTACTED_LATE COVERED_BY_OTHER NOTIFIED_ABSENCE UNREACHABLE NOT_APPLICABLE }
enum AbsenceDismissReason { HAD_DAY_OFF HAD_LEAVE WRONG_SHIFT PUNCHED_NOT_REFLECTED OTHER }
enum AbsenceTrigger      { POLL PAGE CRON }
enum EvacuationKind      { REAL DRILL }
enum EvacuationStatus    { OPEN CLOSED }
enum EvacuationCloseMode { MANUAL AUTO }
enum EvacuationPersonStatus { UNCONFIRMED SAFE MISSING LEFT_BEFORE }
enum EvacuationEntryOrigin  { FROZEN AT_ASSEMBLY LATE_ENTRY FIELD EXIT_NOT_RECORDED OFFLINE_MERGE }
enum EvacuationEventType    { STARTED SET_STATUS ADD_PERSON CLOSED AUTO_CLOSED }

model AbsenceAlertPolicy {          // historial de solo inserción (umbral vigente al inicio del turno)
  id String @id @default(cuid());  companyId String;  branchId String?   // null = empresa
  enabled Boolean?                  // solo en filas de empresa
  thresholdMin Int?                 // CHECK 5..120; null en sucursal = igual que la empresa
  escalationEnabled Boolean @default(false);  escalationMin Int @default(15)   // CHECK 5..120
  effectiveFrom DateTime;  createdById String;  createdAt DateTime @default(now())
  @@index([companyId, branchId, effectiveFrom])
}
model AbsenceAlertSubscription { companyId String; userId String; branchId String; createdAt DateTime @default(now())
  @@id([userId, branchId]); @@index([companyId, branchId]) }
model AbsenceSweepState { companyId String @id; lastRunAt DateTime?; lastFullAt DateTime?; nextDueAt DateTime?; lastRunMs Int?; lastError String? }
model AbsenceAlert {
  id String @id @default(cuid());  companyId String;  branchId String?;  branchKey String   // branchId ?? "NONE"
  evaluateAt DateTime;  shiftsFrom DateTime;  trigger AbsenceTrigger
  escalatedAt DateTime?;  createdAt DateTime @default(now())
  items AbsenceAlertItem[]
  @@unique([companyId, branchKey, evaluateAt]); @@index([companyId, evaluateAt]); @@index([branchId, evaluateAt])
}
model AbsenceAlertItem {
  id String @id @default(cuid());  companyId String;  alertId String   // FK onDelete: Cascade
  employeeId String;  branchId String?
  shiftDate DateTime @db.Date;  shiftStartAt DateTime;  shiftEndAt DateTime;  shiftOrigin String;  thresholdMin Int
  labels String[];  actionVersion Int @default(0);  createdAt DateTime @default(now())
  actions AbsenceAlertAction[]
  @@unique([employeeId, shiftDate]); @@index([companyId, shiftEndAt]); @@index([alertId])
}
model AbsenceAlertAction {          // solo inserción; vigente = la última
  id String @id @default(cuid());  companyId String;  itemId String   // FK onDelete: Cascade
  actionCode AbsenceActionCode;  reasonCode AbsenceDismissReason?    // CHECK: NOT_APPLICABLE ⇔ reasonCode no nulo
  note String?                      // CHECK length <= 300
  actorUserId String;  createdAt DateTime @default(now())
  @@index([itemId, createdAt])
}
model EvacuationRollCall {
  id String @id @default(cuid());  companyId String;  branchId String;  kind EvacuationKind
  status EvacuationStatus @default(OPEN);  clientRollCallId String?
  startedById String;  startedAt DateTime;  startedOffline Boolean @default(false);  snapshotAt DateTime
  closedById String?;  closedAt DateTime?;  closeMode EvacuationCloseMode?
  lastSeq Int @default(0);  lastConfirmationAt DateTime?
  @@unique([companyId, clientRollCallId]); @@index([companyId, branchId, startedAt])
  // + índice único parcial ("branchId") WHERE status = 'OPEN' (SQL)
}
model EvacuationRollCallEntry {
  id String @id @default(cuid());  companyId String;  rollCallId String;  employeeId String
  displayName String;  jobTitle String?;  labels String[];  origin EvacuationEntryOrigin
  status EvacuationPersonStatus @default(UNCONFIRMED)
  statusEffectiveAt DateTime?;  statusById String?;  statusSeq Int @default(0);  version Int @default(0)
  @@unique([rollCallId, employeeId]); @@index([rollCallId, status])
}
model EvacuationRollCallEvent {     // solo inserción: historial y delta del sondeo
  id String @id @default(cuid());  companyId String;  rollCallId String;  seq Int
  type EvacuationEventType;  entryId String?;  fromStatus EvacuationPersonStatus?;  toStatus EvacuationPersonStatus?
  origin EvacuationEntryOrigin?;  undoOf String?
  clientEventId String?;  clientAt DateTime?;  effectiveAt DateTime;  serverAt DateTime @default(now())
  applied Boolean @default(true);  actorUserId String?   // null = cierre automático
  @@unique([rollCallId, seq]); @@unique([rollCallId, clientEventId])
}
// Punch: + @@index([companyId, branchId, occurredAt]) y @@index([companyId, receivedAt])
```

Todas las FK a `Company` llevan `onDelete: Cascade`, igual que el resto del esquema. Las FK a `User` (actores) son `SetNull` o `Restrict`, según la bitácora. `EvacuationRollCallEntry.employeeId` es `Restrict`: un colaborador con pases no se borra (hoy la baja es lógica).

### 5.10 Migraciones (aditivas, en este orden)

| Archivo | Contenido | Nota |
|---|---|---|
| `<fecha>_presence_enums` | `ALTER TYPE "DeviceType" ADD VALUE 'PRESENCE_DISPLAY'` y `CREATE TYPE` de los enums nuevos | Va sola: Postgres no permite usar un valor de enum en la transacción que lo añade (patrón `20261210000000_leave_enums`). |
| `<fecha>_presence_model` | `CREATE TABLE` de las 9 tablas; FK; CHECK (5 a 120, nota ≤ 300, motivo ⇔ `NOT_APPLICABLE`); índice único parcial del pase abierto; los 2 índices de `Punch`; **`ALTER TABLE "<tabla>" ENABLE ROW LEVEL SECURITY;` en las 9**, sin `FORCE` ni políticas | Sin `DROP`, `RENAME` ni backfill. `tests/rls-guard.test.ts` debe seguir en verde sin excepciones nuevas. |

[Probable] Los índices de `Punch` se crean sin `CONCURRENTLY` (Prisma ejecuta la migración en una transacción). Con el volumen actual el bloqueo es de segundos. Si la tabla creciera, se separan en una migración con `CREATE INDEX CONCURRENTLY` fuera de la transacción. Aplicar las migraciones lo autoriza el dueño, con `DATABASE_URL` y `DIRECT_URL` fijadas.

### 5.11 Rutas de interfaz

| Ruta | Contenido |
|---|---|
| `/admin/presentes` | Pestaña «Ahora» (P1) |
| `/admin/presentes?vista=alertas[&fecha=…][&pendientes=1]#alerta-{id}` | «Alertas de hoy» (P2, P3) |
| `/admin/presentes?vista=pases` | Pase abierto e historial (E6) |
| `/admin/presentes/pase/[id]` | Pase abierto (E2, E3, E4), pantalla de foco |
| `/admin/presentes/pases/[id]` | Registro cerrado (E5), imprimir y PDF |
| `/admin/configuracion` (pestaña «Asistencia y Tolerancia») | Tarjeta K1 |
| `/pantalla/presentes` | Pantalla de sucursal (S1) |

---

## 6. Seguridad

- **Autenticación:** sesión de panel (`checkin_session`) para el panel y las rutas de presentes, alertas y pases; sesión de pantalla (`checkin_display_session`) solo para `/api/display/presence`; `x-cron-secret` para las rutas internas. El portal (`EMPLOYEE`) solo dispara el barrido a través del contador y nunca recibe el bloque `absence`.
- **Autorización:** matriz de §2.8, con el alcance releído de la base en cada petición. PR-1: el supervisor sin sucursal recibe `NO_BRANCH` y ningún dato. PR-2: todas las consultas filtran por `companyId` de la base. Las entidades fuera de alcance responden `NOT_FOUND`.
- **Minimización (PR-3, PR-5, Ley 172-13):** las consultas de la feature usan `select` explícitos sin `selfieKey`, `latitude`, `longitude`, `accuracyM`, `distanceM`, `faceScore` ni motivos de permiso. Un test de contrato falla si alguna respuesta contiene esas claves. La pantalla de sucursal no recibe IDs ni horas. Las notificaciones no llevan nombres.
- **Validación de entradas:** zod en todas las rutas y Server Actions (espejo de los JSON-Schema de §5), con `additionalProperties: false`; búsquedas parametrizadas sin SQL concatenado; límites de lote (100 eventos, 1.000 IDs, 200 suscripciones) y de longitud.
- **Abuso:** como mucho 1 barrido cada 20 s por empresa (arrendamiento); `RATE_LIMITED` a más de 600 eventos de pase por usuario y hora, y a más de 60 búsquedas de candidatos por usuario y hora.
- **Bitácora (CA-14.1, PR-6)** con `writeAudit` en la misma transacción. Acciones:
  - `absence.policy.update` (antes y después) y `absence.subscription.update`;
  - `absence.alert.create` (sucursal y número de personas, sin nombres; actor nulo);
  - `absence.action.record` (códigos, **sin la nota**, §2.7);
  - `evacuation.start`, `evacuation.status.set`, `evacuation.person.add`, `evacuation.search.company`, `evacuation.close`, `evacuation.autoclose` y `evacuation.export`;
  - `evacuation.view`: como mucho una por usuario y pase cada 10 min, para que el sondeo de 5 s no inunde la bitácora;
  - `device.pair` con el tipo `PRESENCE_DISPLAY`.
- **Secretos:** ninguno nuevo. `CRON_SECRET` y `SESSION_SECRET` ya existen. Si el dueño enciende el respaldo con Supabase Cron, `CRON_SECRET` se guarda en Supabase Vault y nunca en una migración ni en el repositorio.
- **RLS:** las 9 tablas nuevas con `ENABLE ROW LEVEL SECURITY` sin políticas: la API REST de Supabase con la clave anónima no ve nada; la aplicación entra con el rol propietario.
- **Navegador (ADR 034):** la cola del pase guarda solo IDs, estados y horas; los nombres van en memoria y `sessionStorage`. Al cerrar sesión se vacían las colas `checkin:evac-queue:*` del usuario.

---

## 7. Plan de implementación

Por bloques, cada uno con sus tests en verde antes del siguiente. Todo detrás de `LIVE_ATTENDANCE`.

### Bloque 0 · Esquema y flag
**backend-dev**
- [ ] B0-1: las 2 migraciones de §5.10 y el esquema Prisma. Ensayo local con `DATABASE_URL` y `DIRECT_URL`. `rls-guard.test.ts` en verde.
- [ ] B0-2: flag `LIVE_ATTENDANCE` en `src/lib/flags.ts` (`CHECKIN_FLAG_LIVE_ATTENDANCE`) y su test.
- [ ] B0-3: `src/lib/domain/devices/types.ts` y los `z.enum` de `/api/devices/token` con `PRESENCE_DISPLAY`. Verificar que ninguna ruta del quiosco lo acepta (test).

### Bloque 1 · Dominio puro (sin Prisma ni Next; `now` siempre inyectado)
**backend-dev**
- [ ] B1-1: `src/lib/domain/presence/compute-presence.ts` (§2.3) con `presence.cases.ts` compartido con QA: descanso, pendiente, diferida, otra sucursal, campo, nocturno de 22:00 a 06:00 a las 03:00, plazo de salida `fin + 4 h` y con turno siguiente, 12 h sin turno, reentrada (CA-9.3), REJECTED ignorada.
- [ ] B1-2: `isOfflineCaptured(punch)` y `KioskConnectivityPort` con la implementación nula.
- [ ] B1-3: `src/lib/domain/absence/threshold.ts` (`thresholdAt` sobre el historial) con los casos de CA-2.1 y del cambio de 15 a 5 a las 08:10.
- [ ] B1-4: `src/lib/domain/absence/plan.ts` (`planAbsenceAlerts`, AL-R1 a AL-R10), que consume `alertEligibility` sin redefinirla. Tabla de casos con todos los casos límite de HU-1.
- [ ] B1-5: `absenceItemLiveState` y `pendingAbsenceCount` (§2.4.2), y `resolveAbsenceRecipients` (§2.4.3).
- [ ] B1-6: `src/lib/domain/evacuation/apply-event.ts` (gana el último, `clamp`, deshacer, duplicados) y `freezeRollCall(snapshot)`.

### Bloque 2 · Servicios, barrido y rutas
**backend-dev**
- [ ] B2-1: adaptador `loadPresenceInput(scope, now)`: `resolveEffectiveShift` de ayer y hoy, `Holiday`, `loadLeaveSegmentsByEmployee` (siempre, AL-R3) y la ventana de marcas de 36 h.
- [ ] B2-2: `src/lib/absence/sweep.ts` (`maybeRunAbsenceSweep`, arrendamiento, `nextDueAt`, presupuesto de 1,5 s, `touchAbsenceSweep`) y la transacción de materialización con `createNotification`. Enganchar `touchAbsenceSweep` en la publicación de turnos, `saveAbsencePolicy` y en `src/lib/leave/tx.ts` (crear y resolver).
- [ ] B2-3: ampliación de `GET /api/notifications/unread-count` (§5.3), compatible hacia atrás.
- [ ] B2-4: `GET /api/presence`, `GET /api/absence/alerts` y las Server Actions `recordAbsenceAction`, `saveAbsencePolicy` y `saveAbsenceSubscriptions`, con `presenceScope()`.
- [ ] B2-5: rutas del pase (§5.6) con la transacción de inicio, el lote de eventos, el cierre, el historial, los candidatos y el PDF con PDFKit (carta, 50 por página).
- [ ] B2-6: pantalla de sucursal: `display-session.ts`, la rama `PRESENCE_DISPLAY` en `/api/devices/pair`, `GET /api/display/presence` y `lifecycle.ts` (suspender también las pantallas).
- [ ] B2-7: rutas internas (§5.8), los pasos nuevos en `biometrics-jobs.yml` (cierre automático cada hora; retención diaria) y la variable `CHECKIN_ABSENCE_RETENTION` en `.env.example` sin valor. **No** se añade el respaldo de 1 min (Q-1).
- [ ] B2-8: textos de `notificationPresentation` para `ABSENCE_ALERT`, `ABSENCE_ALERT_ESCALATED` y `EVACUATION_STARTED` (texto en `src/lib/presence-ui/texts.ts`).

### Bloque 3 · Coherencia con lo existente
**backend-dev**
- [ ] B3-1: Dashboard (§2.3.3): con el flag, «Presentes ahora» y el estado de la tabla en vivo salen de `computePresence`.
- [ ] B3-2: `topbar.tsx` recibe `notificationsEnabled = LEAVE_REQUESTS || LIVE_ATTENDANCE` (la campana real también con solo este flag).

**frontend-dev**
- [ ] F3-1: tarjeta del Dashboard renombrada «Presentes ahora», con hint «N en descanso» y enlace a `/admin/presentes`.
- [ ] F3-2: `ConnectionFreshness` sustituye al indicador «En vivo» decorativo (§3), con tokens y sin animación.

### Bloque 4 · Presentes y alertas (panel)
**frontend-dev**
- [ ] F4-1: módulo **Presentes** en `modules.ts` (`UsersRound`, contador ámbar) y `mobilePrimaryRoles: ["SUPERVISOR"]` (P-UX-12, §10). Hook compartido `usePolling(url, intervalMs)` con Page Visibility, hora del último éxito y conservación del último valor sin red.
- [ ] F4-2: indicador «Sin entrada · N» y banda de pase abierto en `topbar.tsx`, con el hueco reservado (UX T1).
- [ ] F4-3: P1 (cuatro `KpiCard` con tokens de `tones.ts`, secciones `<details>`, búsqueda, orden estable, selector de sucursal para ADMIN y HR, estado vacío PR-1 y «Actualizado hace N s»).
- [ ] F4-4: P2 y P3 (tarjetas por alerta, estados con texto e icono, filtro «Solo pendientes», selector de fecha de 12 meses, hoja `<dialog>` con `radiogroup`, motivo obligatorio y conflicto `STALE`). Marcar como leída al abrir con ancla.
- [ ] F4-5: K1 en Configuración (interruptor con confirmación al apagar, campo numérico, aviso no bloqueante bajo la tolerancia, suscripciones, «Último cambio»). Escalado y por sucursal ocultos mientras no se construyan.

### Bloque 5 · Pase de lista y pantalla de sucursal
**frontend-dev**
- [ ] F5-1: E1 (dos botones grandes que inician, foco al título) y la variante «Continuar pase de lista abierto».
- [ ] F5-2: E2 (encabezado fijo con contadores-filtro, `radiogroup` de 3 opciones ≥ 48 px, filas que no se reordenan al marcar, **Deshacer** de 10 s, aviso «Entró después de iniciar», secciones de campo y de posible salida sin marcar, sondeo de 5 s con delta).
- [ ] F5-3: `src/app/admin/presentes/evac-queue.ts` (Should) con sus tests sobre el patrón de `offline-queue.test.ts`; inicio sin conexión con la foto de `sessionStorage` (P-UX-7); estados «Pendiente de envío» y «No se envió».
- [ ] F5-4: `useScreenWakeLock` en E2 y S1, con detección de la función y el texto alternativo.
- [ ] F5-5: E3, E4 y E5 (combobox accesible, confirmación de cierre con nombres, registro de solo lectura, `DenseTable` desde 640 px, historial por persona, imprimir y PDF).
- [ ] F5-6: S1 en `/pantalla/presentes` (tema oscuro, columnas por `@container`, páginas cada 15 s con **Pausar**, «Sin conexión» a los 3 min) y el flujo de emparejamiento «Pantalla de presentes» en Dispositivos, con su rótulo en la tabla.

### Bloque 6 · Could (solo si sobra capacidad)
- [ ] B6-1 / F6-1: escalado (HU-6) y umbral por sucursal (CA-2.5), con sus campos de K1.
- [ ] F6-2: historial de simulacros con la barra de `recharts` y su tabla (HU-13).

### Bloque 7 · Cierre
- [ ] B7-1 (backend-dev): tests de arquitectura y de datos de I-AL-1 a I-AL-4 (§2.10) y test de contrato de minimización (§6).
- [ ] B7-2 (backend-dev): medir en staging la duración de `unread-count` con y sin barrido, de `/api/presence` y del inicio del pase con 200 personas, y documentar la proyección de créditos (Q-1, Q-10).
- [ ] B7-3 (backend-dev, versión siguiente a encender el flag): eliminar la rama vieja del Dashboard y `STATUS_WINDOW_H` del Dashboard.

### Calidad (`qa-engineer`)
- [ ] QA-1: suites puras (B1) y `presence.cases.ts`, incluidos los nocturnos y los plazos de salida.
- [ ] QA-2: README (versión menor según el orden de entrega y `package.json`), tabla de funciones y hooks nuevos, y nota de versión para el usuario final con el skill `release-notes`.
- [ ] QA-3: el plan de pruebas de §8.

### Revisión (`code-reviewer`)
- Una sola función de presentes (ninguna vista nueva usa `deriveWorkStatus`), `alertEligibility` sin redefinir, RLS en las 9 tablas, I-AL-1 a I-AL-4, minimización de datos y ausencia de dependencias nuevas.

---

## 8. Plan de pruebas

| # | Qué | Cómo | Criterio |
|---|---|---|---|
| P-1 | CA-1.1, CA-1.3, CA-1.4 | `planAbsenceAlerts` con reloj fijo: 4 colaboradores a las 08:00, 3 sin marca, X = 15 | 1 alerta con 3 personas a las 08:15; 0 antes |
| P-2 | CA-1.6 / idempotencia | Integración: 2 barridos concurrentes (`Promise.all`) y 10 repetidos | 1 ítem por turno; 1 notificación |
| P-3 | Casos límite de HU-1 | Tabla: permiso aprobado, pendiente, parcial, libre, feriado proyectado o publicado (P-4), nocturno, campo, PENDING, REJECTED, otra sucursal, cambio de sucursal, baja, sucursal inactiva | Resultado esperado de la spec en cada fila |
| P-4 | Umbral vigente (CA-2.1) | Cambio de 15 a 5 a las 08:10 | Turno de las 08:00 a las 08:15; turno de las 08:30 a las 08:35 |
| P-5 | CA-2.4 | Apagar a las 08:14 | 0 alertas nuevas; presentes sigue funcionando |
| P-6 | Diferidas (CA-1.5) | Marca con `occurredAt` 07:58 que llega a las 08:30 | La alerta sigue; la persona pasa a «Marcó 7:58 a. m.» + «Registrada sin conexión» en el siguiente sondeo |
| P-7 | CA-1.2 / M-1 | Staging, 20 turnos, panel del supervisor abierto | 100 % visibles ≤ 2 min (diseño ≤ 60 s); registrar `createdAt − evaluateAt` |
| P-8 | CA-3.4 | Contador = lista para el mismo usuario y momento | 0 diferencias |
| P-9 | CA-7.5 | Dashboard frente a `/admin/presentes`, por sucursal y empresa | 0 diferencias |
| P-10 | CA-9.5 | Asistencia frente a «Salidas no registradas» con el plazo vencido | 0 diferencias en turnos; las entradas sin turno, aparte (Q-6) |
| P-11 | CA-7.3, CA-7.4 | 20 marcas en staging con la vista abierta; seed de 200 colaboradores | ≥ 95 % ≤ 60 s; carga ≤ 2 s |
| P-12 | CA-10.2, CA-10.4 | Inicio con 200 presentes; 2 inicios simultáneos | ≤ 5 s; 1 solo pase abierto, el segundo recibe el existente |
| P-13 | CA-11.5 y gana el último | 2 navegadores; cambio offline con `clientAt` anterior que llega después de uno con red | Ambos ven el cambio ≤ 10 s; el vigente es el de mayor `effectiveAt`; los dos en el historial |
| P-14 | CA-11.6, P-UX-7 | Modo avión: marcar, iniciar con la foto, volver la red; cierre por otro usuario con cambios pendientes | Nada se pierde; `ROLL_CALL_CLOSED` visible por fila |
| P-15 | Coste | Duración media de las funciones en staging (B7-2) | Proyección de créditos documentada para Q-1 y Q-10 |
| P-16 | CA-12.3, CA-12.5 | Intentar editar un cerrado por API; pase de 12 h | 409 / sin rutas; «Cerrado automáticamente» |
| P-17 | CA-14.2 / PR-1 / PR-4 | 2 empresas × 2 sucursales × cada rol, por UI y por petición directa; supervisor sin sucursal | 0 fugas; estado vacío |
| P-18 | CA-14.3 / PR-5 | Test de contrato de claves prohibidas; respuesta de la pantalla | Sin selfies, GPS, motivos ni IDs en la pantalla |
| P-19 | I-AL-1 a I-AL-4 | §2.10 | 0 filas nuevas; 0 imports prohibidos; 0 palabras prohibidas |
| P-20 | Pantalla de sucursal | Dispositivo `PRESENCE_DISPLAY` contra `/api/kiosk/punch`; revocar; desactivar la sucursal | 401 en el quiosco; `DISPLAY_NOT_REGISTERED`; suspendida |
| P-21 | Wake Lock | Mock de `navigator.wakeLock`; navegador sin soporte | Solicita y libera; texto alternativo |
| P-22 | Accesibilidad | Checklist de la UX §8 a 360 px y con zoom al 200 %; `npx modern-web-guidance@latest legacy-scan .` | WCAG 2.1 AA; sin patrones obsoletos sin justificar |
| P-23 | RLS | `tests/rls-guard.test.ts` | Verde sin excepciones nuevas |
| P-24 | Retención | Con el interruptor apagado y encendido, en una base de prueba | Apagado: 0 borrados; encendido: solo > 12 meses; pases intactos |

---

## 9. Riesgos y consecuencias

### 9.1 Positivas
- [Seguro] Ninguna infraestructura nueva para cumplir los Must: se reutilizan el sondeo, las notificaciones y las funciones de turnos y permisos.
- [Seguro] Corrige «Presentes Hoy» (E1): incluye a quien está en descanso y sustituye la ventana de 16 h por el plazo de salida de Asistencia.
- [Probable] Una sola función de presentes evita tres cifras distintas entre Dashboard, Presentes y el pase.
- [Seguro] Retira un indicador decorativo que `MASTER.md` §9 prohíbe (E2).

### 9.2 Riesgos y mitigaciones

| # | Riesgo | Impacto | Mitigación |
|---|---|---|---|
| R-1 | Sin el respaldo, una alerta vence sin nadie conectado y se materializa tarde. | Medio (métrica M-1, futura #14) | `trigger` y `evaluateAt` guardados; respaldo construido y apagado (Q-1); obligatorio antes de #14. |
| R-2 | El barrido alarga algunos sondeos. | Bajo | Arrendamiento de 20 s, `nextDueAt` y presupuesto de 1,5 s; medición B7-2. |
| R-3 | Coste del sondeo con muchas pantallas y supervisores. | Medio | Solo con la pestaña visible; se puede pasar la pantalla de sucursal a 45 s sin romper el umbral de 60 s; variante «Broadcast sin datos» como mejora futura (§4.4). |
| R-4 | El turno efectivo de ayer y hoy se calcula en cada barrido. | Bajo | Mismo cálculo que `todayShiftKpis`, que ya corre en cada carga del Dashboard. |
| R-5 | El índice único parcial no lo ve Prisma (`db pull` lo perdería). | Bajo | Comentario en el esquema y test de integración de CA-10.4. |
| R-6 | Hora del teléfono manipulada en un cambio sin conexión del pase. | Bajo | `clamp` a la hora de llegada; solo afecta al orden de dos cambios del mismo pase, sin efecto laboral (CA-12.6). |
| R-7 | Wake Lock no disponible en algunos navegadores de la pantalla de sucursal. | Bajo | Texto alternativo; configurar el apagado de pantalla del dispositivo al emparejarlo (guía en README). |
| R-8 | Nombres de colegas en `sessionStorage` del teléfono de un supervisor. | Bajo | Solo mientras la pestaña está abierta; la cola persistente no tiene nombres; se vacía al cerrar sesión. |
| R-9 | `/marcar` sigue con la ventana de 16 h de `deriveWorkStatus`. | Bajo | No es una cifra de presentes; unificar en un devfix posterior. |
| R-10 | Conflictos de migración con los ADR 040 y 042 en paralelo. | Medio | Nombres propios (§2.9); la fecha de la migración se fija al integrar. |
| R-11 | Retención de pases sin borrado frente al Art. 15 de la Ley 172-13. | Medio (legal) | Q-5 al abogado; los pases son de solo inserción y se puede añadir una purga más adelante sin cambiar el modelo. |

### 9.3 Consecuencias negativas aceptadas
- Nueve tablas y dos índices sobre `Punch`.
- La ampliación de `unread-count` acopla el contador de notificaciones a esta feature (un campo opcional) a cambio de no duplicar las peticiones de la barra superior.
- El Dashboard tendrá dos ramas hasta la versión siguiente a encender el flag (B7-3).

---

## 10. Respuestas a las preguntas de la UX para el arquitecto

| # | Respuesta |
|---|---|
| **P-UX-10** | Sí: una sola función, `computePresence` (§2.3). La tarjeta pasa a «Presentes ahora», con «N en descanso» y enlace a `/admin/presentes`. Usa el plazo de salida de Asistencia en lugar de la ventana de 16 h, y el alcance del supervisor es la sucursal de la entrada. |
| **P-UX-11** | Se retira el indicador decorativo y se sustituye por `ConnectionFreshness`, con la frescura real del sondeo (§3). En Presentes se usa «Actualizado hace N s». |
| **P-UX-12** | Rutas confirmadas en §5.11; módulo con el icono `UsersRound`; `kind` `ABSENCE_ALERT`, `ABSENCE_ALERT_ESCALATED` y `EVACUATION_STARTED`. **Sí** entra en la barra inferior del SUPERVISOR: hoy tiene 3 módulos principales (E14), así que Presentes ocupa el cuarto sin desplazar a nadie. Para ADMIN y HR queda en «Más». Se añade `mobilePrimaryRoles` a los módulos. |
| **P-UX-13** | Uso aparte: dispositivo `PRESENCE_DISPLAY` con el QR existente y sesión propia (§2.5). |
| **P-UX-14** | Sí a la Screen Wake Lock API, con detección de la función, en E2 y S1. Sí a extender el patrón de `offline-queue.ts` con una cola propia que solo guarda IDs, estados y horas (§2.6.5). |
| **P-UX-15** | Basta el selector de fecha de P2, con 12 meses (§5.5). Un reporte aparte de falsas alertas (M-2) y de alertas atendidas (M-3) queda para una iteración posterior; los datos ya quedan con códigos cerrados. |
| **P-UX-17** | «Emergencia avisada» ya está unificado en el código (`day-status.ts:23`); el texto «Avisó emergencia» del ADR 039 §2.5.1 quedó desactualizado. «Falta la salida» no se reutiliza, y el criterio de CA-9.5 es el mismo por construcción (`associateExits`); se compara sobre turnos con el plazo vencido (§2.3.3). |

---

## 11. Preguntas para el dueño (con recomendación)

| # | Pregunta | Recomendación del architect |
|---|---|---|
| Q-1 | ¿Se enciende un barredor de respaldo cada minuto para materializar alertas aunque nadie tenga CheckIn abierto? Opciones: Supabase Cron + `pg_net` o función programada de Netlify. [Especulando] Entre 60 y 140 créditos de Netlify al mes; es gasto (Nivel 3). | **No en la primera entrega**: los Must se cumplen con el sondeo. El endpoint queda construido. Encenderlo con Supabase Cron cuando llegue #14 (avisos fuera de la app) o si M-1 de producción lo exige, tras la medición de B7-2. |
| Q-2 | Al encender el flag, ¿las alertas de cada empresa empiezan activadas con X = 15, o apagadas hasta que ADMIN o HR las activen? | **Activadas con 15 min** (CA-2.3). Se anuncia en la nota de versión. |
| Q-3 | ¿Se acepta que «Presentes Hoy» del Dashboard cambie de cifra al encender el flag (incluye a quien está en descanso y usa el plazo de salida de Asistencia) y pase a llamarse «Presentes ahora»? | **Sí.** Es la corrección que piden CA-7.5 y P-UX-10. Se explica en la nota de versión. |
| Q-4 | ¿Se activa ya el borrado automático de alertas y acciones a los 12 meses (P-10), o queda construido y apagado hasta que el abogado lo confirme con la Ley 172-13? | **Construido y apagado** (`CHECKIN_ABSENCE_RETENTION`), porque es un borrado automático (Nivel 3) y la spec pide confirmarlo. |
| Q-5 | Los pases no se borran nunca (P-10). La Ley 172-13 (Art. 15) pide suprimir los datos al vencer la prescripción, y para permisos se fijaron 5 años desde la terminación del contrato. ¿Se consulta si los pases deben seguir el mismo criterio? | **Sí, consultar al abogado** junto con P-17. Mientras tanto, sin borrado. |
| Q-6 | Las entradas **sin turno** que superan 12 h aparecen en «Salidas no registradas», pero Asistencia no las muestra por turno. ¿Se acepta que CA-9.5 compare solo las entradas asociadas a un turno? | **Sí.** Las demás se cuentan aparte en QA. |
| Q-7 | En el pase sin conexión, los nombres se guardan solo en la pestaña (`sessionStorage`) y la cola persistente solo lleva IDs. Si la pestaña de Presentes no estaba abierta, no se puede iniciar un pase sin red. ¿Se acepta? | **Sí.** Evita guardar listas de nombres en el teléfono de forma persistente (ADR 034). |
| Q-8 | La pantalla de sucursal se vincula con el QR existente. ¿La vinculación por código OTP de 6 dígitos queda para después? | **Sí.** El OTP fija `KIOSK` en 3 lugares y no aporta a una pantalla que se configura una vez. |
| Q-9 | ¿Se acepta un único flag `LIVE_ATTENDANCE` para alertas, presentes, pase y pantalla, cuya activación en producción es una compuerta de Nivel 3? | **Sí.** Las alertas tienen además su interruptor por empresa (CA-2.4). |
| Q-10 | ¿Se aceptan las cadencias de sondeo (30 s en la barra superior, Presentes y la pantalla; 5 s solo con un pase abierto en pantalla), con el coste que mida B7-2? | **Sí.** Son las mínimas que cumplen 60 s y 10 s. La pantalla de sucursal puede pasar a 45 s si el coste lo pide. |
| Q-11 | ¿Entran el escalado (HU-6) y el umbral por sucursal (CA-2.5) en esta entrega? | **No**: Bloque 6, solo si sobra capacidad. El modelo ya los soporta. |
| Q-12 | (Colateral, E15) La tarjeta «Puntualidad» del Dashboard muestra una tendencia fija «+2.4% vs ayer» y un 95 % sin turnos. ¿Se autoriza un devfix aparte? | **Sí**, aparte de esta feature: es un dato falso en pantalla. |

---

ADR listo para aprobación del dueño

## Adenda legal (2026-12-10)

Respuestas del cuaderno legal y su efecto en este ADR: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042]] (sección «Consecuencias para el proyecto»). Pendiente de validación por el abogado; manda sobre lo anterior cuando la contradiga.
