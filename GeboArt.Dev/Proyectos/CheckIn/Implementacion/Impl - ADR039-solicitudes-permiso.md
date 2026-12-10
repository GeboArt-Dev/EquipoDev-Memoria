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
