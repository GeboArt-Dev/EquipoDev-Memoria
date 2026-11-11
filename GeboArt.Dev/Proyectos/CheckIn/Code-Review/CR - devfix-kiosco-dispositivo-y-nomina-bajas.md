---
tags: [checkin, code-review]
fecha: 2026-11-11
autor: code-reviewer
---
# CR - devfix-kiosco-dispositivo-y-nomina-bajas (v0.2.1)

Índice: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Fix: [[GeboArt.Dev/Proyectos/CheckIn/Fixes/Fix - kiosco-dispositivo-y-nomina-bajas]]. QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-kiosco-dispositivo-y-nomina-bajas]]. ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales]] (H-4, H-5, H-6, §5.13, §6.2, §7).

**Veredicto: APROBADO** (0 bloqueantes; 4 importantes por resolver o aceptar por escrito antes de cerrar el DoD).

## Verificación ejecutada
- `npx vitest run`: 117 archivos, 1778 tests, todo en verde.
- `npx tsc --noEmit`: sin errores. `eslint` sobre los archivos tocados: 0 errores.
- Alcance: diff del working tree en `development` más `src/lib/auth/kiosk-device.ts`, `src/lib/payroll/period-employees.ts` (y su test) y `tests/qa-devfix-021.test.ts`. Excluido: `prisma/migrations/20261110000000_reconcile_baseline/` (M0).

## Bloqueantes
Ninguno.

## Importantes
- **I-1** `src/lib/payroll/payroll-queries.ts:271`: `requiresManualAdjustment: !i.employee.active` se calcula al leer con el estado actual. Una nómina CLOSED antigua mostrará "Requiere ajuste manual (baja dentro del periodo)" para cualquiera que se dé de baja después, aunque trabajara todo el periodo. Impacto: aviso falso en nóminas cerradas y confusión en auditoría. Solución mínima: `requiresManualAdjustment: period.status !== "CLOSED" && !i.employee.active`. Solución definitiva: guardar el flag en `PayrollItem` al crear o recalcular.
- **I-2** `src/app/api/kiosk/deactivate/route.ts:50` y `src/app/api/kiosk/activate/route.ts:50`: desvincular solo borra la cookie y el Device queda ACTIVE. Además, `activate` crea un Device nuevo en cada activación. Impacto: un JWT copiado sigue funcionando hasta 90 días, y el inventario se llena de quioscos huérfanos activos. Solución: antes de `destroyKioskSession()` en deactivate, ejecutar `db.device.updateMany({ where: { id: session.deviceId, companyId: session.companyId }, data: { status: "REVOKED", revokedAt: new Date() } })`, con su test.
- **I-3** `src/app/api/kiosk/punch/route.ts:32`, `deactivate/route.ts:21`, `session/route.ts:16` y `src/lib/auth/kiosk-session.ts:40`: el contrato se aparta del ADR 020.
  - §5.13 define `DEVICE_REVOKED`/`DEVICE_SUSPENDED` con 403 y, en session, el campo `blocked`. El código usa `KIOSK_DEVICE_REVOKED`/`KIOSK_DEVICE_INVALID` con 401 y `error`.
  - §6.2 dice que los JWT sin `deviceId` siguen protegidos por la comprobación de sucursal y que re-emparejar es opcional. El fix los rechaza y obliga a re-emparejar todos los quioscos. Es la decisión segura, porque la comprobación de sucursal activa todavía no existe.
  - Solución: addendum al ADR 020 (o nota en `Decisiones/`) que fije los códigos de 0.2.1 y su correspondencia con los de 3A, más la aceptación explícita del dueño del re-emparejamiento masivo al desplegar.
- **I-4** `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/CheckIn/Documentacion/README.md`: el README canónico no registra 0.2.1. La entrada solo está en el `README.md` del repo, que se define como puntero. Impacto: el DoD queda incompleto. Solución: copiar la sección "Cambios 0.2.1" al README canónico del vault.

## Menores
- **M-1** `src/app/api/kiosk/punch/route.ts:76`: un código inexistente responde sin ejecutar `verifySecret`, así que la diferencia de tiempo permite enumerar códigos (§7). Hace falta una sesión de quiosco válida y hay límite de intentos por código. Solución: verificar contra un hash ficticio constante cuando `!emp || !emp.pinHash`.
- **M-2** `src/app/admin/nomina/actions.ts:196`: al incluir bajas, también se generan propuestas LATE_DEDUCTION (estado PROPOSED, no aplicadas) para ellas. No es un descuento nuevo, pero amplía el alcance de la lógica preexistente que se revisa aparte. Conviene excluir a los inactivos de esas propuestas o tratarlo junto con esa revisión.
- **M-3** `src/app/admin/nomina/actions.ts:383`: una baja sin marcajes APPROVED en el rango sigue fuera del recálculo. Si ya tenía item, ese item se queda y los totales del periodo no lo suman (preexistente, el fix lo reduce). Tampoco se cubre a quien cobra salario fijo y no marca. El ADR resuelve ambos casos con `ServicePeriod` en 3A; hay que dejarlo anotado en Pendientes.
- **M-4** `src/app/kiosk/page.tsx:30`: con dispositivo inválido se muestra la pantalla de activación pero la cookie no se borra al renderizar (un componente de servidor no puede hacerlo). Se borra en la siguiente llamada a `/api/kiosk/session` o al volver a activar. Es aceptable y se deja documentado.

## Cumplimiento
- Seguridad del quiosco: comprobación de dispositivo en cada petición, aislada por empresa y sucursal con datos de la sesión firmada. JWT HS256 con algoritmo fijado. Cookie httpOnly, secure en producción y sameSite lax.
- Invariante legal del dueño: el diff no introduce descuentos ni multas por tardanza o falta.
- Importes de los activos sin cambios. Las bajas incluidas cobran el salario completo y llevan el aviso (P-ADR-2, sin prorrateo).
- Versión 0.2.1 en `package.json`, `package-lock.json` y `README.md` del repo (falta en el canónico, ver I-4).
