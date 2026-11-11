---
tags: [checkin, fix]
---
# Fix - kiosco-dispositivo-y-nomina-bajas (v0.2.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] (el índice físico es [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]). Origen: hallazgos H-4, H-5 y H-6 de [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales]].

## RCA
- **H-5 (quiosco revocado seguía marcando):** el JWT `kiosk:<branchId>` (90 días) no tenía `deviceId` y `/api/kiosk/punch` nunca consultaba `Device`; además `/api/kiosk/activate` (clave de sucursal) emitía sesión sin crear Device, por lo que no había nada que revocar. `/api/devices/pair` sí creaba Device pero no lo ponía en el JWT.
- **H-6 (enumeración):** `punch` devolvía `EMPLOYEE_INACTIVE` (403) antes de verificar el PIN, distinguiendo códigos inactivos de inexistentes sin conocer el PIN. Login del colaborador (`src/app/login/actions.ts`) ya filtra `active: true` y responde un error genérico: sin fuga. `/marcar` y `/api/punches` usan sesión ya autenticada: sin fuga.
- **H-4 (baja sin pago del último periodo):** `nomina/actions.ts` filtraba `employee.findMany({ active: true })` en creación y en recálculo; el modelo no tiene fecha de baja, así que se usa el criterio de marcajes aprobados en el rango.

## Parche
- `deviceId` obligatorio en el JWT; `readKioskSession` rechaza JWT sin `deviceId` (re-emparejamiento forzado). Helper `verifyKioskDevice` (Device existe, mismo company y branch, tipo KIOSK, ACTIVE) usado en punch, session, deactivate y la página `/kiosk`. 401 `KIOSK_DEVICE_REVOKED` / `KIOSK_DEVICE_INVALID` + borrado de cookie; el cliente hace `router.refresh()` y vuelve al emparejamiento.
- `activate` crea un Device KIOSK ACTIVE y lo incluye en la sesión; `pair` incluye `device.id`.
- `punch`: el chequeo de inactivo se movió tras el PIN válido.
- Nómina: helper `payrollEmployeesWhere` (activos, o inactivos con marcajes APPROVED en el periodo) aplicado en creación y recálculo; `requiresManualAdjustment` en `payroll-queries` y badge "Requiere ajuste manual (baja dentro del periodo)" en el detalle del periodo (tabla y tarjetas). Sin prorrateo.

## Archivos
`src/lib/auth/kiosk-session.ts`, `src/lib/auth/kiosk-device.ts` (nuevo), `src/app/api/kiosk/{punch,session,deactivate,activate}/route.ts`, `src/app/api/devices/pair/route.ts`, `src/app/kiosk/{page,terminal-view}.tsx`, `src/app/admin/nomina/actions.ts`, `src/lib/payroll/period-employees.ts` (nuevo), `src/lib/payroll/payroll-queries.ts`, `src/app/admin/nomina/[id]/period-detail-view.tsx`, README, package.json y package-lock.json (0.2.1).

## Tests
Antes: 115 archivos, 1755 tests. Después: 116 archivos, 1767 tests, todo en verde. Nuevos: 7 en `tests/qa-kiosk-api.test.ts` (dispositivo revocado, inválido, JWT sin deviceId, session, deactivate, activate crea Device, H-6 indistinguible), 1 en `kiosk-session.test.ts`, 2 en `period-employees.test.ts`, 2 en `nomina/actions.test.ts`. Typecheck sin errores; lint 0 errores (29 warnings preexistentes, iguales a la base).

## Riesgos y decisiones
- Todos los quioscos activos deben re-emparejarse una vez (JWT antiguos rechazados).
- `activate` por clave crea un Device por cada activación; la desvinculación local no revoca el Device (queda ACTIVE en el inventario hasta revocarlo manualmente).
- Los inactivos incluidos aparecen con montos calculados como un activo (salario completo del periodo): requieren revisión manual antes de cerrar.
- Timing: código inexistente responde sin ejecutar el hash del PIN (diferencia medible); no corregido.
- Descuentos automáticos por tardanza (invariante legal del dueño), NO modificados, reportados al dueño: `src/app/admin/nomina/actions.ts` 194-210 (propone LATE_DEDUCTION, estado PROPOSED), 419-421 y 679-681 (suma los aprobados a deducciones), 247-248 (pasa 0 explícito); `src/lib/domain/payroll-engine.ts` 96-100 (`calculateLateDeduction`) y 406-408 (si `approvedLateDeduction` es undefined calcula descuento automático por `lateMinutes`).
