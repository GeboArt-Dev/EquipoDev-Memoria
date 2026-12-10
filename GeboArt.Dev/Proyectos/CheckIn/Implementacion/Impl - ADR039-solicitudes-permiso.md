---
tags: [CheckIn, implementacion]
fecha: 2026-12-10
version: 0.5.0
estado: backend completo, sin commit, migración sin aplicar
---
# Implementación ADR 039 — Solicitudes de permiso y avisos de emergencia (backend)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 039 - Solicitudes de Permiso y Avisos de Emergencia]].

## Alcance entregado
- **Migración aditiva** en 4 archivos (`prisma/migrations/20261210000000_leave_enums`, `..0100_leave_model`, `..0200_leave_backfill`, `..0300_leave_validate_fk`) con RLS en las 8 tablas nuevas. Ensayada en la base desechable `checkin_adr039_test` (sin deriva, `migrate diff` vacío); no se aplicó a ninguna base real. La base de ensayo se eliminó al final.
- **Dominio puro** `src/lib/domain/leave/`: cobertura única (`shiftLeaveCoverage`) y estado del día (`leaveDayStatus`), tramos, plazo, ventana de emergencia, solapes, exceso de licencia legal, matriz de permisos, transiciones, proyección por rol, efecto en nómina, notificaciones. 187 pruebas.
- **Servidor** `src/lib/leave/` (errores, cifrado de salud, firma de enlaces, plan, transacciones con bloqueo consultivo y `version`, consultas, adjuntos, recordatorios) y `src/lib/notifications/` (Bloque 0).
- **Rutas** `/api/employee/leave/*`, `/api/employee/health-consent`, `/api/leave/attachments/{id}/link|content`, `/api/notifications*`, `/api/internal/leave/reminders`; **Server Actions** en `src/app/admin/solicitudes/actions.ts`.
- **Efectos**: corte diario (`PARTIAL_LEAVE_ABSENT`, `EMERGENCY_NOTICE`, `totalOnLeave`, `totalEmergencyNotices`), sugerencia disciplinaria corregida (empresa, sin `PUNCH_DISPUTE`, fechas locales) y `warnings` al amonestar, nómina (horas pagadas y avisos), Asistencia y Dashboard (cobertura opcional, KPI «Con permiso hoy»), baja laboral que cancela pendientes.
- **Flag** `CHECKIN_FLAG_LEAVE_REQUESTS`. Con el flag apagado el comportamiento y las tablas nuevas no se tocan. La suite histórica corre con el flag apagado (`vitest.config.ts`); el flujo nuevo se prueba con el flag encendido.

## Decisiones de implementación
- Descanso del turno asumido centrado (08:00-17:00 con 60 min: 12:00-13:00); la entidad solo guarda su duración.
- Una emergencia sin turno nunca falla: se guarda un tramo `NO_SHIFT` (I-PE-3).
- La licencia legal necesita `eventAt` en el cuerpo de creación (adición al contrato del ADR).
- Los tipos Should (maternidad, lactancia, pediatría, preaviso, doméstico y menores) están en el catálogo con `offered: false` (Q-9, segunda entrega).
- Enlaces de adjuntos firmados con HMAC (subclave HKDF de `SESSION_SECRET`, solo para firmar), ligados a la huella de la cookie de sesión.
- `leaveRoute` lee las cookies antes de evaluar el flag: sin eso el build prerenderizaba `GET /api/employee/leave/context` con la respuesta del flag apagado.

## Verificación (2026-12-10)
`npx tsc --noEmit` sin errores. `eslint` sobre los archivos tocados: 0 errores nuevos (5 `no-explicit-any` previos en `amonestaciones/route.ts`). `npm test`: 242 archivos, 3559 pruebas en verde. `npm run test:flight`: 5 en verde. `npm run build`: correcto. Integración con base real (`CHECKIN_TEST_DB_URL`): 8 pruebas en verde.

## Pendiente
- Frontend (portal, panel, centro de notificaciones) y QA.
- Aplicar la migración y encender el flag: decisión del dueño (Nivel 3). Definir `HEALTH_DATA_ENCRYPTION_KEY` y el bucket `leave-attachments` en Supabase antes de activar.
- Segunda entrega: tipos legales Should.

## Frontend (2026-12-09)
Tareas: portal `/marcar` (tarjeta Permisos, mis solicitudes, detalle, solicitar en 3 pasos, avisar emergencia en 3 pasos con cola sin conexión solo para emergencias); panel `/admin/solicitudes` (bandeja, detalle lateral, decisiones, lote de hasta 50, registro por un tercero); pestaña «Permisos y licencias» en Configuración; centro de notificaciones real (panel y portal); estados «Con permiso», «Emergencia avisada» y «Permiso parcial sin entrada» en Turnos (filtro por día), corte y Dashboard (tarjetas «Con permiso hoy» y «Emergencias avisadas»); aviso de emergencias pendientes en el cierre de nómina; advertencias de coincidencia al emitir una amonestación.

Archivos: `src/lib/leave-ui/*` (tipos, api, formato, estados, emergencia, cola, solicitud, bandeja, notificaciones, configuración), `src/components/leave/*`, `src/app/marcar/(leave)/*` y `permisos-card.tsx`, `src/app/admin/solicitudes/*`, `src/app/admin/configuracion/components/leave-tab.tsx`, y ajustes en shell, layout y topbar del panel, `slide-drawer`, `note-field`, `shift-presentation`, `legend`, `day-view`, Dashboard, `close-period-dialog`, `attendance-warnings-panel` y `disciplinary-modal`.

Ajuste de backend (mínimo): `listLeaveInbox` ya no borra `segments` de cada item, para que la bandeja muestre turnos y horas. Además, `SlideDrawer` ignora Escape y Tab cuando hay un `<dialog>` modal abierto encima.

Verificación: `tsc` limpio; eslint sin errores nuevos en lo tocado (los `any` de `disciplinary-modal.tsx` son previos); `npm test` 244 archivos y 3578 pruebas en verde (tests nuevos: `src/lib/leave-ui/leave-ui.test.ts` y `src/components/leave/leave-components.test.tsx`; actualizados `modules.test.ts`, `qa-rediseno` y `qa-adr019`); `test:flight` 5 en verde; `build` correcto.

Limitaciones y pendiente:
- La vista de solicitud no trae historial de eventos, quién resolvió ni quién registró; el historial se arma con las fechas del registro y la sucursal sale de la lista de sucursales.
- Los filtros de la bandeja (búsqueda, fechas, tipo, etiquetas) se aplican en el cliente sobre las páginas cargadas; `listLeaveInbox` no filtra en servidor.
- `registerRequestOnBehalf` no tiene pantalla (el diseño UX solo define el registro de emergencias).
- La cola sin conexión guarda la nota de la emergencia en `localStorage` hasta enviarla (también si es de salud); es el riesgo aceptado para que el aviso no se pierda.
- No hay pruebas de navegador (Playwright) ni verificación manual en 360 px y con lector de pantalla: queda para QA.
- Insignias de permiso por día en «Ver mis turnos» (CA-9.3) sin hacer.

## Correcciones QA ronda 1 (backend)
Fecha: 2026-12-09. Sin migración (ningún cambio de esquema). Ensayo contra la base desechable `checkin_fix039` (migraciones aplicadas con `migrate deploy`, eliminada al terminar; la base `checkin` no se tocó).

| Defecto | Corrección | Archivos |
|---|---|---|
| D-1 | Aprobar o rechazar una emergencia exige el permiso de revisión: un supervisor recibe `EMERGENCY_REVIEW_HR_ADMIN`. `REJECT` sobre una emergencia usa el permiso `REVIEW_EMERGENCY` en la transacción. | `domain/leave/permissions.ts`, `leave/tx.ts` |
| D-2 | `proxyReason` y `reporterName` se sanean (`cleanFreeText`) y, si la solicitud es de salud, viajan dentro del JSON cifrado (`sensitiveEnc`). La restricción `Request_proxy_reason_check` exige `proxyReason` con registro por un tercero: la columna lleva el marcador «Motivo reservado (salud)». La bitácora solo lleva `hasProxyReason` y `hasReporterName` (nunca el texto, también fuera de salud). La proyección los pone en `null` sin concesión de salud. | `leave/tx.ts`, `leave/queries.ts`, `domain/leave/projection.ts` |
| D-3 | La aprobación parcial sin salario rechaza ya los tramos no elegidos (`REJECTED`) y deja los elegidos en `REQUESTED`; al aceptar solo se aprueban los tramos vivos. | `domain/leave/transitions.ts` |
| D-4 | `removeAttachment` es borrado lógico: `deletedAt`, `deletedById`, motivo (cifrado `enc:<base64>` si es de salud) y bitácora; el objeto cifrado se conserva (5 años). Sin acceso por enlace (`NOT_FOUND`). | `leave/attachments.ts` |
| D-5 | Definición única `countsAsOnLeave(kind)` (`ON_LEAVE` o `PARTIAL_LEAVE_ABSENT`) en `day-status.ts`, usada por el Dashboard y por `totalOnLeave` del corte. | `domain/leave/day-status.ts`, `domain/daily-cut/daily-cut-engine.ts`, `shifts/summaries.ts` |
| D-6 | Una solicitud ordinaria `PENDING` o `AWAITING_EMPLOYEE` (`coverage.pendingOrdinary`) ya no cuenta como inasistencia sugerida. Se cambió la prueba de `qa-adr039-effects` que fijaba lo contrario. | `api/admin/colaboradores/[id]/amonestaciones/sugerencia/route.ts` |
| D-10a | Decisión: una emergencia cuyo tramo ya está cubierto se **acepta íntegra como aviso duplicado informativo** (etiqueta `DUPLICATE_NOTICE`, `overlap.info = DUPLICATE_EMERGENCY`); no suma horas porque la cobertura es una unión. Nunca devuelve `OWN_OVERLAP`. | `domain/leave/overlaps.ts` |
| D-10b | Solo el adjunto de una solicitud de salud (o maternidad) exige el consentimiento y queda `isHealth`. | `leave/attachments.ts` |
| D-10c | Un tercero registra una emergencia de salud sin consentimiento: **no se bloquea**. Se guarda con `isHealth`, nota genérica «Motivo reservado (salud)», sin texto de salud (tampoco `forceMajeureNote`, quién avisó ni motivo del registro) y sin `sensitiveEnc`. Etiqueta `HEALTH_CONSENT_PENDING`, campo `healthConsentPending` en la vista y notificación neutra `LEAVE_HEALTH_CONSENT` al colaborador («Pendiente tu consentimiento»). Aplica solo a emergencias; las solicitudes programadas siguen exigiendo el consentimiento. | `leave/portal.ts`, `leave/tx.ts`, `domain/leave/notification-text.ts`, `domain/leave/recipients.ts` |
| D-11a | `policySnapshot` guarda `advanceValue`, `advanceUnit`, `advanceMode`, `requiredHours`, `applied`, `regulation: { depositedAt, article } \| null` y `catalogVersion`. | `leave/tx.ts`, `leave/portal.ts` |
| D-11b | `deploy.yml` pasa `HEALTH_DATA_ENCRYPTION_KEY` (`secrets.*`) igual que los demás secretos. El dueño debe crear el secreto en el Environment antes de encender el flag. | `.github/workflows/deploy.yml` |
| D-11c | El recordatorio de 24 h incluye `AWAITING_EMPLOYEE`. | `leave/reminders.ts` |

### Contrato nuevo para el frontend (D-7: bandeja)
Archivos: `src/lib/leave/inbox.ts` (constructor del `where`, orden y conteos), `inboxQuerySchema` en `src/lib/leave/schemas.ts`, acciones en `src/app/admin/solicitudes/actions.ts`.

`listLeaveInbox(query)` (los llamadores `{ limit, cursor }` siguen funcionando). Todos los campos son opcionales y se validan en el servidor (`VALIDATION_FAILED` si no cumplen; claves desconocidas rechazadas):

| Campo | Valor | Efecto |
|---|---|---|
| `status` / `statuses` | `PENDING`, `AWAITING_EMPLOYEE`, `APPROVED`, `REJECTED`, `CANCELLED`, `REVOKED` | Pestaña «Por resolver» = `status: "PENDING"`; «Resueltas» = `statuses` con los otros cinco |
| `emergencyOnly` | boolean | Pestaña «Emergencias» y banda «Emergencias sin revisar» (`status: "PENDING"` + `emergencyOnly: true`) |
| `type` | `licencia`, `permiso`, `emergencia`, `propio` | Mismo significado que `tipo` de la URL |
| `employeeId`, `branchId` | id | El supervisor queda atado a su sucursal; pedir otra devuelve vacío |
| `from`, `to` | `YYYY-MM-DD` | Inicio de la solicitud (`startDate`) dentro del rango, en fechas locales RD (equivale a `desde`/`hasta`) |
| `search` | texto ≤ 80 | Solo dígitos: número de solicitud; si no, cada palabra contra nombre y apellido |
| `tags` | `sin-resolver`, `fuera-plazo`, `despues-24h`, `justificante` | Equivalen a `etiquetas` de la URL; se combinan con AND |
| `order` | `oldest`, `newest` | Por defecto `oldest` si solo se piden estados abiertos (`PENDING`/`AWAITING_EMPLOYEE`), `newest` en el resto (CA-7.1) |
| `cursor`, `limit` | id, 1-50 (20 por defecto) | Paginación con cursor; `nextCursor` o `null` |

`getLeaveInboxCounts()` devuelve `{ toResolve, emergenciesUnreviewed, staleOver24h, awaitingEmployee, resolved, all, emergencies }` calculados con `groupBy` sobre TODO el alcance del rol (HR y ADMIN: la empresa; supervisor: su sucursal), sin aplicar los filtros de la lista. Mapa: KPI y pestaña «Por resolver» = `toResolve`; banda de emergencias = `emergenciesUnreviewed`; «Sin resolver» a HR/ADMIN (CA-7.9) = `staleOver24h`; «Resueltas» = `resolved` (todo lo que no es `PENDING`); «Todas» = `all`; «Emergencias» = `emergencies`. El frontend debe dejar de contar sobre la página cargada y pasar los filtros de la URL a `listLeaveInbox` (el filtrado y el orden cliente de `leave-ui/inbox.ts` ya no son necesarios).

### Contrato nuevo para el frontend (D-9)
- **Horas de permiso en nómina.** `PeriodDetail.items[].paidLeaveHours` y `unpaidLeaveHours` (números) alimentan la sábana; `getPayslipDetail().item` los trae como número (antes viajaba el `Decimal` crudo a componentes cliente). `PayslipData.hoursSummary.paidLeaveHours` y `unpaidLeaveHours` (opcionales) alimentan el volante. Hecho: dos columnas en el CSV de la sábana (`export-dialog.tsx`). Pendiente visual: mostrar las columnas en la tabla de `period-detail-view.tsx` y una línea en `payslip-document.tsx` y `payslip-pdf.ts`.
- **Cierre de nómina.** `PeriodDetail.leaveRequests: { pendingRequests, emergenciesUnreviewed, href } | null` (`null` con el flag apagado). `pendingRequests` cuenta solicitudes `PENDING` cuyo inicio cae en el periodo, el mismo conjunto que lista `href` (`/admin/solicitudes?tab=por-resolver&desde=…&hasta=…`). Hecho: sección con enlace en `close-period-dialog.tsx`.
- **Reporte de asistencia.** El filtro `onLeave` (`true`, `"true"` o `"1"`) existe en `reportFilterSchema` y en `loadReportDashboardData`: deja solo a los colaboradores con algún turno cubierto por un permiso aprobado (definición única de cobertura). Con el flag encendido cada fila trae `onLeaveDays`; sin el flag no hay `onLeaveDays` y el filtro no actúa. Pendiente visual: casilla «Con permiso» en `reports-dashboard.tsx` (mostrarla solo si las filas traen `onLeaveDays`) y columna en `attendance-view.tsx`. La sábana de nómina no tiene filtro de colaboradores en servidor.

### Otros cambios de contrato
- Vista de solicitud (`loadLeaveView`, bandeja, portal): `healthConsentPending` (boolean) y `reporterName`/`proxyReason` en `null` sin concesión de salud. Etiquetas nuevas al crear: `HEALTH_CONSENT_PENDING`, `DUPLICATE_NOTICE`.
- Para completar una emergencia de salud registrada sin consentimiento: el colaborador da el consentimiento (`POST /api/employee/health-consent`) y luego puede adjuntar el justificante y responder; el portal debe invitarlo al ver `healthConsentPending` o la notificación `LEAVE_HEALTH_CONSENT`.
- La cola sin conexión (D-12, D-13) y las insignias de «Ver mis turnos» (D-8) quedan para el frontend.

### Pruebas y verificación
- `it.fails` de D-1, D-2, D-3, D-4, D-5 y D-6 convertidos en `it`. Nuevas: `src/lib/domain/leave/qa-round1.test.ts` (D-1, D-2, D-3, D-5), `src/lib/leave/inbox.test.ts` (D-7), pruebas de integración de D-2, D-4, D-7, D-9, D-10a, D-10b, D-10c y D-11 en `tests/qa-adr039-integration.test.ts`, prueba del reporte en `reports-engine.test.ts`. Actualizadas: `segments.test.ts` (emergencia cubierta), `qa-adr039-effects` (D-6), y los mocks de `qa-devfix-022/023-flight` (`request.count`).
- `npx tsc --noEmit`: 0 errores. `npm test` con `CHECKIN_TEST_DB_URL` a `checkin_fix039`: 254 archivos y 3663 pruebas en verde, 5 archivos omitidos (los de integración que usan otra variable); incluye las 34 de integración de QA. `npm run test:flight`: 5 en verde. `npm run build`: correcto. Eslint sin errores en lo tocado.
- Sin logs ni fixtures con datos de salud reales; las pruebas usan textos sintéticos.

## Correcciones QA ronda 1 (frontend)
Fecha: 2026-12-09. Sin cambios de esquema ni de lógica de backend. Sin commit, push ni cambios en la base.

| Defecto | Corrección | Archivos |
|---|---|---|
| D-12 | Un aviso de salud encolado guarda solo `scenario`, `range`, `eventAt`, `isHealth`, `clientId` y `deviceNoticeAt`, con la nota genérica «Aviso de emergencia registrado sin conexión.» (nunca el texto ni `forceMajeureNote`). El asistente avisa al colaborador que podrá completar el detalle al volver la conexión. Si el aviso de salud ya lleva más de 24 h y no hay red, no se encola (necesita su explicación): se le dice que lo envíe con conexión y su texto sigue en pantalla. Se comprueba el consentimiento antes de encolar (`NO_CONSENT`). | `lib/leave-ui/emergency-queue.ts`, `components/leave/emergency-wizard.tsx` |
| D-13 | Cada elemento guarda `employeeId`; solo se reenvían los de la sesión (`EmployeeScope` en el layout de permisos y en el portal). Lo de otra persona se borra sin enviarse. Vencimiento de 72 h (`QUEUE_TTL_MS`): los vencidos se descartan y se avisa con un mensaje neutro. Un 401 no descarta el aviso (se reenvía cuando el mismo colaborador vuelve a entrar). La cola se vacía al cerrar sesión: `LogoutForm` (cliente) reemplaza el formulario de `logout` en `employee-header.tsx` y `shell/user-card.tsx`; `logout` es el único camino de cierre (`destroySession` solo se usa ahí). | `components/leave/{use-emergency-queue.ts,employee-scope.tsx,logout-form.tsx}`, `app/marcar/{portal-shell.tsx,page.tsx,employee-header.tsx}`, `app/marcar/(leave)/layout.tsx` |
| D-7 | `/admin/solicitudes` lee los filtros de la URL en el servidor (`searchParams`) y llama a `listLeaveInbox(filtersToQuery(...))`, a `listLeaveInbox(BAND_QUERY)` para la banda y a `getLeaveInboxCounts()` para KPIs, pestañas y banda. Cambiar un filtro navega (`router.push` en transición, `aria-busy`); abrir el detalle sigue siendo solo URL. «Ver más» pide la siguiente página con los mismos filtros y el cursor; las páginas extra se reinician cuando el servidor entrega otra lista. Filtros nuevos en la URL: `colaborador` y `orden`. Se eliminaron `applyFilters`, `inboxCounts`, `unreviewedEmergencies` y el filtrado y orden en cliente. Pestañas: Por resolver = `status PENDING`; Emergencias = `emergencyOnly`; Resueltas = los otros cinco estados; Todas = sin estado. | `app/admin/solicitudes/{page.tsx,inbox.tsx}`, `lib/leave-ui/inbox.ts` |
| D-8 | Insignias «Permiso aprobado», «Permiso aprobado en parte», «Permiso pendiente» y «Emergencia avisada» (ámbar) por día en «Ver mis turnos». **Ajuste mínimo de backend:** `loadMyShifts` añade `MyDay.leave` (solo con el flag encendido, en un `try/catch` para que nunca rompa la lista) usando `loadLeaveSegmentsByEmployee` y `shiftLeaveCoverage` ya existentes; la clasificación vive en `domain/leave/my-day.ts`. | `lib/shifts/queries.ts`, `lib/domain/leave/my-day.ts`, `lib/ui/shift-text.ts`, `app/marcar/my-shifts.tsx` |
| D-9 (visual) | Sábana: columna «Horas de permiso» y fila en la tarjeta móvil, solo si algún colaborador tiene horas. Volante en pantalla y PDF: línea informativa solo si `paidLeaveHours` o `unpaidLeaveHours` es mayor que cero. Reporte de asistencia: casilla «Con permiso» (visible si las filas traen `onLeaveDays` o el filtro ya está activo; se envía también en la exportación) y columna con total. La sección de solicitudes pendientes del cierre se revisó en código: ámbar, enlace «Ver solicitudes» y texto informativo. | `nomina/[id]/period-detail-view.tsx`, `components/payroll/payslip-document.tsx`, `lib/domain/payroll/payslip-pdf.ts`, `lib/ui/leave-hours.ts`, `reportes/{reports-dashboard.tsx,components/attendance-view.tsx}` |
| D-10c | Si la vista trae `healthConsentPending`, el detalle del portal muestra una invitación a dar el consentimiento y, ya dado, un texto que lo invita a agregar el justificante y a completar el detalle con una nota cuando se revise el aviso. Etiqueta «Pendiente tu consentimiento» (portal) o «Pendiente el consentimiento del colaborador» (panel). La notificación `LEAVE_HEALTH_CONSENT` lleva al detalle con icono propio. | `components/leave/request-detail.tsx`, `lib/leave-ui/{status.ts,notifications.ts,types.ts}` |
| D-10a | `DUPLICATE_NOTICE` (y `HEALTH_CONSENT_PENDING`) de la respuesta de alta se muestran con texto neutro en el aviso enviado y en el registro por un tercero del panel. | `lib/leave-ui/status.ts`, `emergency-wizard.tsx`, `register-drawer.tsx` |
| D-2 | `proxyDisplay` muestra «Reservado (salud)» cuando `proxyReason` o `reporterName` llegan en `null` en una solicitud de salud. | `lib/leave-ui/status.ts`, `detail-drawer.tsx` |

### Pruebas y verificación
- `it.fails` de D-12 y D-13 en `tests/qa-adr039-queue.test.ts` convertidos en `it` (con el contrato nuevo de la cola). Nuevas: `leave-ui.test.ts` (cola: vencimiento, salud, consentimiento, colaborador, cierre de sesión; filtros de la bandeja hacia el servidor), `leave-ui/status-qa1.test.ts` (D-2, D-10a, D-10c), `domain/leave/my-day.test.ts` (D-8), `ui/leave-hours.test.ts` (D-9) y `reportes/components/attendance-view.test.tsx` (D-9).
- `npx tsc --noEmit`: 0 errores. Eslint sobre lo tocado: 0 errores (avisos previos de variables sin uso en `payslip-document.tsx` y `payslip-data-engine.ts`). `npm test` (sin `CHECKIN_TEST_DB_URL`): 253 archivos y 3629 pruebas en verde, 10 archivos omitidos (integración). `npm run test:flight`: 5 en verde. `npm run build`: correcto.

### Limitaciones y pendiente
- La sábana de nómina no tiene filtro «Con permiso» (no existe filtro de colaboradores en servidor); solo se agregó la columna.
- Para un aviso de emergencia aún pendiente de revisión, el servidor no admite todavía la nota de respuesta (`EMPLOYEE_REPLY` exige estado resuelto): tras el consentimiento el colaborador puede adjuntar el justificante y completar el detalle cuando se revise. Si se quiere completar el detalle en estado pendiente hace falta abrir esa transición en backend (decisión del dueño).
- `DUPLICATE_NOTICE` no se persiste en la vista de la solicitud (solo viaja en la respuesta de alta), así que se muestra al crearla.
- Sin verificación en navegador (360 px, lector de pantalla, zoom 200 %): sigue pendiente para QA, igual que el `legacy-scan`.

## Correcciones CR ronda 1
Fecha: 2026-12-09. Origen: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - ADR039-solicitudes-permiso]]. Sin commit. Todo cubierto por pruebas; la integración corrió contra la base desechable `checkin_cr039` (ya eliminada; la base `checkin` no se tocó).

| Hallazgo | Corrección | Archivos |
|---|---|---|
| B-1 | Sin fallbacks `?? i.note` / `?? i.partial?.note`; `closedPeriodNote` en bitácora solo con el flag `POST_CLOSE_CHANGE` y, si la solicitud es de salud, solo `hasClosedPeriodNote: true`; `sanitizeLeaveForAudit` quita `closedPeriodNote` y `deleteNote`; `closedperiodnote` en `SENSITIVE_KEYS` (queda `[REDACTED]` también en no-salud). | `solicitudes/actions.ts`, `leave/tx.ts`, `domain/leave/projection.ts`, `admin/audit-sanitizer.ts` |
| M-2 | `bulkApproveLeave` sin `payTreatment` por defecto: ordinarias/propias fallan por ítem con `VALIDATION_FAILED`; las legales van con salario. El diálogo del lote (`BulkApproveDialog`) ya exigía «Con salario / Sin salario» sin valor inicial cuando hay ordinarias o propias: sin cambios. | `solicitudes/actions.ts` |
| M-3 | `END_EARLY`: `returnAt` entre ahora − 15 min y el fin del último tramo vivo; fuera, `VALIDATION_FAILED` (incluye fecha inválida). | `domain/leave/transitions.ts` |
| M-4 | `countsAsOnLeave = kind === "ON_LEAVE"`; `PARTIAL_LEAVE_ABSENT` cuenta solo en ausencias (Dashboard y corte), ADR §2.5.2. | `domain/leave/day-status.ts` |
| m-5 | `Topbar` recibe `leaveEnabled` (desde `admin/layout.tsx`): con el flag encendido monta `NotificationBell`; apagado, el botón y el cajón anteriores. El portal ya montaba la campana solo con `leaveEnabled`. | `admin/shell/topbar.tsx`, `admin/layout.tsx` |
| m-6 | La subida va antes de la transacción (con verificación previa del cupo); la transacción lleva `timeout` de 30 s; si falla la confirmación se borra el objeto. | `leave/attachments.ts` |
| m-7 | PDF con `Content-Disposition: attachment`; imágenes `inline`; cualquier otro tipo `attachment`. | `leave/content-disposition.ts`, ruta `content` |
| m-8 | `hasCurrentHealthConsent` exige `healthConsentVersion === HEALTH_CONSENT_VERSION` en `portal.ts` (registro, emergencia por tercero y `given` del contexto) y en `attachments.ts`. | `leave/health-crypto.ts`, `portal.ts`, `attachments.ts` |
| m-9 | `healthConsentPending` = salud + registrada por tercero + el colaborador no tiene consentimiento vigente (ya no depende de `sensitiveEnc`). | `leave/queries.ts` |
| m-10 | Migración aditiva `20261210000400_leave_extra_fks`: FK `Request.customTypeId` -> `CustomLeaveType` (NO ACTION) y `Request.registeredById` -> `User` (SET NULL), ambas `NOT VALID`; relaciones añadidas al schema (`migrate diff` vacío). El informe de huérfanos ahora revisa también esas dos columnas. | `prisma/schema.prisma`, migración, `scripts/leave-orphans-report.mjs` |
| m-11 | Sección «ADR 039» en `DESPLIEGUE.md`: compuerta previa al merge (respaldo, informe de huérfanos, `HEALTH_DATA_ENCRYPTION_KEY` en Environment y Netlify, bucket privado `leave-attachments`, secretos del cron) y orden de encendido del flag con rollback. | `DESPLIEGUE.md` (bóveda) |
| m-12 | `createNotification` captura `P2002` con `dedupeKey` y devuelve `null`; dentro de una transacción usa un `SAVEPOINT` para no dejarla abortada. | `notifications/service.ts` |
| m-13 | `tx.ts` usa la acción remapeada (`action`) en `nextState`, la acción de bitácora y el resultado; `customNames` unificado en `customNamesFor` (con `companyId`, exportada); `viewerOf(actor)` extraído a `projection.ts` y usado en 4 sitios; comentario del `eslint-disable` en `use-unread-count.ts`. | `leave/tx.ts`, `leave/queries.ts`, `solicitudes/actions.ts`, `leave/attachments.ts`, `use-unread-count.ts` |

### Pruebas añadidas o ajustadas
- `src/lib/leave/leave-actions.integration.test.ts` (nueva): llama a las Server Actions (`reviewEmergency`, `approveLeave`, `revokeLeave`, `rejectLeave`, `bulkApproveLeave`) sobre solicitudes de salud con nómina cerrada; ninguna fila de `AuditLog` contiene la nota de salud, de resolución ni de cierre; el lote falla por ítem sin tratamiento.
- `src/lib/leave/leave-cr.integration.test.ts` (nueva): m-6 (subida antes de la transacción y borrado del objeto), m-8, m-9, m-10 (FK `NOT VALID` que rechazan filas nuevas inválidas) y m-12 (P2002 con transacción aún utilizable).
- `rules.test.ts` (bordes de `returnAt`), `qa-round1.test.ts` y `tests/qa-adr039-coherence.test.ts` (M-4), `health-crypto.test.ts` (m-8), `content-disposition.test.ts` (m-7), `tests/cr-adr039-topbar-flag.test.tsx` (m-5).

### Resultados
`tsc` sin errores; eslint sin errores sobre lo tocado (5 avisos previos de variables sin uso en `daily-cut`); `npm test` con `CHECKIN_TEST_DB_URL` contra `checkin_cr039`: 263 archivos y 3704 pruebas en verde (5 archivos/35 pruebas omitidas de otras integraciones que requieren su propia base); `test:flight` 5/5; `build` correcto.

### Correcciones CR ronda 2
Base desechable `checkin_cr039b` (eliminada); la base `checkin` no se tocó. Sin commit.
- **R2-1 (Mayor)**: `closedperiodnote` sale de `SENSITIVE_KEYS`. Sin salud, la nota de cierre queda en claro en la bitácora (`closedPeriodNote`), como `resolutionNote`. Con salud y cambio posterior al cierre (`POST_CLOSE_CHANGE`) se guarda dentro del JSON cifrado (`encryptHealthJson({ ...prev, closedPeriodNote })`) y la bitácora solo lleva `hasClosedPeriodNote: true`. `LeaveNotes.closedPeriodNote` se descifra en `toSource`: HR con concesión la lee en el detalle; el colaborador no la ve (la proyección la anula para el rol EMPLOYEE). Archivos: `audit-sanitizer.ts`, `leave/tx.ts`, `leave/queries.ts`, `domain/leave/projection.ts`. Test: `leave-actions.integration.test.ts` (sin salud en claro; con salud ausente de `AuditLog` y descifrable por HR).
- **R2-2**: el cajón anterior (del commit 20662bd) se recuperó como `LegacyNotificationsDrawer` (`components/admin/legacy-notifications-drawer.tsx`) con la campana `LegacyNotificationBell`; el `Topbar` los monta con el flag apagado. `tests/cr-adr039-topbar-flag.test.tsx` comprueba el cajón que se abre (avisos de ejemplo, sin el centro real).
- **R2-3**: las notificaciones de `applyTransitionTx` usan la acción remapeada (`action`). Test de integración: rechazar una emergencia notifica `REVIEWED_NOT_JUSTIFIED` y audita `leave.emergency.review`.
- Resultados: `tsc` limpio; eslint sin hallazgos en lo tocado; `npm test` con integración 263 archivos y 3707 pruebas en verde (5 archivos omitidos de otras integraciones); `test:flight` 5/5; `build` correcto.
