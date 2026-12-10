---
tags: [CheckIn, code-review]
tipo: code-review
proyecto: CheckIn
adr: "040"
backlog: "#24"
version: 0.6.0
fecha: 2026-12-10
veredicto: APROBADO CON OBSERVACIONES (cierre, ronda 3)
---
# CR - marcaje-offline-quiosco (ADR 040, v0.6.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040]] (con la Adenda legal y la Adenda 1) · Impl: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR040-marcaje-offline-quiosco|Impl]] · QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-offline-quiosco|QA]] · Legal: [[GeboArt.Dev/Proyectos/CheckIn/Legal/Legal - consulta-cuaderno-adr-040-042|Legal]]

El code-reviewer trabaja en solo lectura; el orquestador persistió esta nota a partir de su texto.

## Ronda 1

### Verificación previa
- `tsc --noEmit` sin errores.
- vitest: 327 archivos y 4.735 pruebas en verde; 125 omitidas (integración sin base).
- Se comprobaron las correcciones H-1 a H-5 de QA.

### Bloqueante
- **[B-1] La re-vinculación no puede vaciar la cola del equipo anterior.**
  - Dónde:
    - `src/lib/kiosk-offline/request-auth.ts:111`
    - `sync-engine.ts:143`
    - `heartbeat.ts:58`
    - `wipe.ts:59`
  - Qué pasa:
    - Tras re-vincular, `bootstrap.ts:111` devuelve `DRAINING_PREVIOUS` y el host firma con el `deviceId` anterior.
    - El `fetch` firmado adjunta la cookie del equipo **nuevo**.
    - `authenticateSignedRequest` responde 401 `KIOSK_DEVICE_INVALID` y el motor se detiene sin reintento.
  - Impacto:
    - La cola anterior nunca llega al servidor.
    - La clave nueva no se registra.
    - HU-7 falla de punta a punta. La prueba de QA no lo detecta porque llama a `receiveOfflineItems` sin pasar por la ruta.
  - Solución:
    - `credentials: "omit"` en las peticiones firmadas (§5.1: la firma basta).
    - Opcional: aceptar la cookie si `Device(cookie).previousDeviceId === device.id` y la empresa y la sucursal son las mismas.
    - Prueba de ruta: cookie del equipo nuevo + firma del anterior → 200.

### Mayor
- **[M-1] `previousDeviceId` anula una revocación hecha por el ADMIN.**
  - Dónde:
    - `src/lib/punch/offline/kiosk-state.ts:23`
    - `process.ts:132`
    - `assign.ts:67`
  - Qué pasa: `relinkedFromSameBrowser` devuelve NORMAL antes de mirar `revokedAt`. Además, `previousDeviceId` lo declara el cliente sin prueba de posesión.
  - Impacto: con la clave de sucursal y el id de un quiosco robado, las marcas de la tablet robada se procesan como normales. Rompe la métrica «0 de quiosco revocado aprobadas solas» (spec §6).
  - Solución:
    - La excepción aplica solo al vencimiento por `sessionExpiresAt` (ADR §2.10), nunca con `REVOKED` o `revokedAt`.
    - Opcional: prueba de posesión, firmando `previousDeviceId` con la clave anterior.
- **[M-2] Cambiar una decisión a APPROVED se salta la elección de hora y tipo.**
  - Dónde: `src/lib/punch/run-review.ts:117`.
  - Qué pasa: el bloque B7 (nota, `TIME_CHOICE_REQUIRED`, `TYPE_CHOICE_REQUIRED`) solo corre con `action === "APPROVE"`.
  - Impacto: una marca con `OFFLINE_CLOCK_UNTRUSTED` u `OFFLINE_TYPE_UNKNOWN` cambiada a APPROVED cuenta para nómina con hora no fiable o tipo PROVISIONAL (contradice §2.7).
  - Solución: aplicar el bloque siempre que `to === "APPROVED"`, más una prueba.

### Menor
- **[m-1]** `src/app/api/kiosk/heartbeat/route.ts:58`
  - Qué pasa: `void processPendingSubmissions(...)` puede cortarse en Netlify.
  - Solución: usar `after()` de `next/server`.
- **[m-2]** `src/lib/punch/offline/review-lists.ts:46`
  - Qué pasa: un SUPERVISOR puede descargar por id la foto de un intento «Marca alterada».
  - Solución: aplicar `hideIntegrity(scope)`.
- **[m-3]** `wipe-receipt/route.ts:26` y `service.ts:191`
  - Qué pasa: un recibo `UNLINKED` u `OFFLINE_DISABLED` firmado con la clave retirada puede retirar la clave vigente.
  - Solución: rechazarlo si `usingRetiredKey`, o retirar solo si `auth.kid === device.offlineKeyId`.
- **[m-4]** `service.ts:182-186`
  - Qué pasa: la autorización de borrado por QR no es de un solo uso ni se comprueba su `expiresAt`.
- **[m-5]** `admin-settings.ts:29,59,76` y `assign.ts:31-36`
  - Qué pasa: validan a mano y no con zod (ADR §5.10).
  - Solución: esquemas `.strict()` siguiendo `review-validation.ts`.

### Observaciones
- **[O-1] El guard de arranque puede tumbar producción** (`src/instrumentation.ts:16`). Con el flag encendido y una clave ausente o inválida no arranca nada.
  - Con `CHECKIN_ENV=staging` el flag se enciende por defecto.
  - Recomendación: comprobar `assertKioskOfflineConfig` en `deploy.yml` antes de `netlify deploy` y documentarlo en DESPLIEGUE.
- **[O-2] Migraciones `20261210000500` y `20261210000600`:**
  - Son aditivas, con RLS sin FORCE, CHECK y backfill de `sessionExpiresAt` solo en quioscos ACTIVE.
  - El cliente Prisma selecciona las columnas nuevas, así que el código exige la migración aunque el flag esté apagado.
- **[O-3] Doble marca posible tras el límite de 6 s** (`terminal-view.tsx:450-456`): termina como `OFFLINE_POSSIBLE_DUPLICATE` PENDING.
  - Riesgo aceptado en el ADR §2.13.
  - Sugerencia: guardar `deviceId` en `/api/kiosk/punch`.
- **[O-4] Criptografía conforme:**
  - P1363 y validación del punto de la curva.
  - ECDH-ES efímera + HKDF-SHA-256 + AES-256-GCM con la cabecera como AAD; IV de 12 bytes.
  - `timingSafeEqual` y firma verificada antes de abrir.
  - Claves no exportables, rotación por `sealKid` y sin valores por defecto.
  - Detalle: la efímera ECDH se genera `extractable: true` (`crypto-client.ts:106`); puede ser `false`.
- **[O-5] Privacidad y regresión verificadas:**
  - El PIN no aparece en logs ni en la base.
  - Con `consent = false` no se toma foto y el servicio la descarta.
  - La compuerta está vacía y congelada.
  - El SW v4 mantiene las garantías de la 0.5.1.
  - Sin el flag, el comportamiento no cambia.
  - `acknowledgeOfflineKiosks` se evalúa después de las marcas PENDING.
  - El modelo `public/kiosk-face/blaze_face_short_range.tflite` no tiene SHA-256 fijado. Sugerencia: verificarlo en `copy-kiosk-face-assets.mjs`.

### Preexistente, a Pendientes
- `deploy.yml` ejecuta `prisma migrate deploy` en cada push a `main`: hacer merge equivale a aplicar migraciones. Decidir si se añade una aprobación del Environment.

### Veredicto ronda 1: CAMBIOS REQUERIDOS
Corregir B-1, M-1 y M-2, cada uno con su prueba.

## Ronda 2

**Veredicto: CAMBIOS REQUERIDOS.** tsc limpio; vitest 334 archivos y 4.779 pruebas en verde (125 omitidas sin base). Resueltos sin regresiones B-1 (`credentials: "omit"` solo con firmante; latido sin firmante con `same-origin`), M-1, M-2 (servidor e interfaz), m-1, m-2, m-3, m-5, O-1, O-4 y O-5. El `.tflite` debe incluirse en el commit. m-4 quedó incompleto e introduce:

### Bloqueante
- **[R2-1]** `src/lib/kiosk-offline/service.ts:202`: el servidor comprueba `expiresAt` al recibir el recibo, no al borrar. Un quiosco sin red que borra dentro de los 30 min y envía el recibo después recibe 409 `AUTHORIZATION_EXPIRED`; `wipe.ts:61` lo descarta y el borrado autorizado queda sin auditoría `kiosk.offline.wipe` (rastro legal §2.10). Solución: no rechazar por vencimiento al recibir (basta emisión para ese equipo, un solo uso y firma); auditar `lateReceipt: true` si `now > expiresAt`. Prueba: QR emitido hace 2 h y no usado → 204 + auditoría.

### Mayor
- **[R2-2]** `wipe.ts:29-30`, `:61`: el un solo uso en el equipo solo mira recibos pendientes; tras enviar el primero, el mismo QR vigente vuelve a vaciar la cola y el 409 `AUTHORIZATION_USED` se descarta sin rastro. Solución: guardar los `authorizationId` usados en `meta` persistente y rechazar en `applyAdminWipe`; en el servidor, ante `AUTHORIZATION_USED` con `deletedItems > 0`, auditar antes del 409. Prueba: segundo escaneo tras enviar el recibo → `INVALID` sin borrar.

### A Pendientes
- `deploy.yml:58-66`: la comprobación de configuración corre después de `prisma migrate deploy`; moverla antes.
- `deploy.yml:66`: en despliegues manuales a staging el flag cuenta como encendido si `CHECKIN_FLAG_KIOSK_OFFLINE` no está definida; definirla `off` en el Environment staging (o los secretos) y alinear `CHECKIN_ENV` con Netlify.
- Ya registrados: prueba de posesión de `previousDeviceId`, carrera de dos recibos simultáneos con la misma autorización, `migrate deploy` en cada push a `main`.

## Cierre (ronda 3)

**Veredicto: APROBADO CON OBSERVACIONES.** tsc limpio; vitest 334 archivos y 4.785 pruebas en verde (125 omitidas sin base). 0 bloqueantes. Revisión acotada a los cambios de la ronda 2; sin regresiones en el resto del #24.

- **R2-1 resuelto:** `service.ts:206-208` acepta el recibo tardío y audita `kiosk.offline.wipe` con `lateReceipt: true` (`:231`); `AUTHORIZATION_EXPIRED` eliminado del servicio. La autorización se busca por `companyId`, `entity` y `entityId` (`:203`); la firma es obligatoria (`wipe-receipt/route.ts:17-18`) y el recibo es de un solo uso (`:209-214`).
- **R2-2 resuelto:** `wipe.ts:33-36` guarda el id usado en `meta.usedWipeAuthorizations` antes de borrar y rechaza su reutilización; el servidor audita `kiosk.offline.wipeRejected` con el rango de `seq` (`service.ts:212`). Carrera auditada con `AUTHORIZATION_RACE` (`:232-238`).
- **deploy.yml:** comprobación de configuración antes de `prisma migrate deploy` (`:61-67`); `CHECKIN_ENV` único en el job (`:39`) y enviado a Netlify solo si tiene valor (`:96-98`); sin valores escritos; con el flag apagado sale con 0 sin leer claves.

### A Pendientes
- `wipe-receipt-service.test.ts:8-18`: falta una prueba de que una autorización de otro equipo devuelve `AUTHORIZATION_UNKNOWN` (el código es correcto).
- `wipe.ts:66` y `wipe.test.ts:70-72` mencionan el código retirado `AUTHORIZATION_EXPIRED`.
- La carrera puede duplicar el registro `AUTHORIZATION_RACE`; impedirla requiere una restricción única (migración).
- Antes del próximo despliegue manual a staging: `CHECKIN_FLAG_KIOSK_OFFLINE=off` en el Environment staging (o los tres secretos).
- Incluir `public/kiosk-face/blaze_face_short_range.tflite` en el commit.
