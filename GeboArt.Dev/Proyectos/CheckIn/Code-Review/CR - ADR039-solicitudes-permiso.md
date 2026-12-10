---
tags: [CheckIn, code-review]
fecha: 2026-12-09
version: 0.5.0
veredicto: APROBADO (ronda 3)
---
# CR - ADR 039 Solicitudes de permiso y avisos de emergencia (v0.5.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]. Relacionados:
- [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - ADR039-solicitudes-permiso|QA (ronda 2 APROBADO)]]
- [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR039-solicitudes-permiso|Impl]]

Revisor: code-reviewer (solo lectura). Persistido por el orquestador.

## Ronda 1: hallazgos

**Bloqueante**

B-1. `closedPeriodNote` queda en claro en `AuditLog`, también con texto de salud.
- Las acciones `actions.ts:71/98/108` hacen el fallback `?? i.note`.
- `tx.ts:342` lo escribe en `after`, y `projection.ts:122` no lo sanea.
- `audit-sanitizer` no tiene la clave.
- QA no lo detectó porque probó `runTransition` y no las Server Actions.

**Mayores**

M-2. `bulkApproveLeave` aprueba con salario por defecto (`actions.ts:119`), lo que contradice P-3.

M-3. `END_EARLY` no valida los límites de `returnAt` (≥ ahora − 15 min y ≤ fin del tramo) en `transitions.ts:102-114`.

M-4. `countsAsOnLeave` incluye `PARTIAL_LEAVE_ABSENT`, así que una misma persona cuenta a la vez como ausente y como con permiso. El ADR §2.5.2 dice solo `ON_LEAVE`.
- Decisión del orquestador: seguir el ADR.

**Menores**
- m-5. La campana no depende del flag (`topbar.tsx:128`).
- m-6. La subida de archivos ocurre dentro de una transacción de 5 s (`attachments.ts:49`).
- m-7. Los PDF se sirven `inline`, cuando deberían ser `attachment`.
- m-8. El consentimiento de salud no compara la versión.
- m-9. `healthConsentPending` se deduce de `sensitiveEnc`.
- m-10. Faltan las FK `customTypeId` y `registeredById`.
- m-11. `validate_fk` en el deploy necesita antes el reporte de huérfanos en producción. Es una compuerta del dueño antes del merge a `main`.
- m-12. P2002 en el recordatorio concurrente.
- m-13. Acción de auditoría mal remapeada (`tx.ts:297,337`), duplicación de `customNames` (sin `companyId`) y `viewerOf`; falta un comentario en un eslint-disable.

## Verificado sin hallazgos
Autorización y alcance, AES-256-GCM, enlaces HMAC ligados a la sesión, adjuntos (bytes mágicos, límites), cabeceras, recordatorio con secreto, migraciones aditivas con RLS, no penalización, concurrencia con versión e idempotencia, flag apagado (salvo m-5).

## Ronda 2: CAMBIOS REQUERIDOS
Los hallazgos B-1, M-2, M-3, M-4, m-6 a m-12 quedaron corregidos. m-5 y m-13 quedaron parciales.

Hallazgos nuevos:
- R2-1 (Mayor): la nota de cierre se perdía por `SENSITIVE_KEYS`.
- R2-2: el cajón que se mostraba con el flag apagado había cambiado.
- R2-3: la notificación usaba la acción sin remapear.

## Ronda 3: APROBADO
R2-1, R2-2 y R2-3 están corregidos.

Se acepta ocultar `closedPeriodNote` al rol EMPLOYEE: es una nota interna de nómina. El derecho de acceso que da la Ley 172-13 se atiende por el procedimiento de HR.

Quedan dos menores en el backlog:
1. El panel no muestra la nota de cierre de una solicitud sin salud, porque solo existe en `AuditLog`.
2. `EMPTY_NOTES` no incluye `closedPeriodNote`.
