---
tags: [CheckIn, code-review]
fecha: 2026-12-09
version: 0.4.0
veredicto: APROBADO CON OBSERVACIONES (ronda 2; ronda 1 CAMBIOS REQUERIDOS)
---
# CR - ADR 038 Motor facial real y prueba de vida (v0.4.0)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]].
Documentos relacionados:
- [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 038 - Motor de Validacion Facial Real y Prueba de Vida|ADR 038]]
- [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - ADR038-motor-facial-real|QA (ronda 2 APROBADO)]]

Revisor: code-reviewer, en modo de solo lectura. El orquestador guarda la nota.

## Ronda 1: CAMBIOS REQUERIDOS
El resultado es 1 hallazgo Bloqueante, 7 Mayores y 9 Menores.

**Verificación:**
- `tsc`: 0 errores.
- `npm test`: 3249 pruebas pasan, 48 omitidas.
- `flight`: 5/5.
- `services/face`: 55 pruebas pasan.

**Partes correctas:**
- fallo seguro;
- guard de arranque;
- comparación en tiempo constante;
- roles y alcance;
- logs sin datos sensibles;
- límites de tamaño;
- Docker sin root;
- migración aditiva;
- idempotencia del backfill;
- cola offline.

### Bloqueante
- **B-1** `scripts/biometrics/backfill-face.ts:176` y `crypto.ts:31-32`. Si el backfill corre sin `NODE_ENV=production` y sin `BIOMETRIC_ENCRYPTION_KEY`, recifra los datos con la clave de desarrollo escrita en el código. Después los da por `ALREADY_DONE` y no se recuperan sin el respaldo.
  - Corrección: validar la configuración como si fuera producción antes de crear Prisma, y salir con código 2. Añadir un test.

### Mayores
- **M-1** `invitations.ts:231-232`. El REENROL vuelve a sellar el consentimiento (fecha y versión) aunque no se mostró. Solo debe sellarse si el colaborador lo vio; si la versión cambió, el asistente debe mostrar el paso.
- **M-2** `onboarding/complete/route.ts:57`. El REENROL crea una sesión de colaborador en el dispositivo que canjea la invitación (por ejemplo, el quiosco o el equipo de RRHH). La sesión solo debe crearse en ONBOARDING. Añadir un test.
- **M-3** `invitations.ts:222-225`. Hay un TOCTOU en el canje, con una ventana de hasta 8 s. Corrección: `updateMany` con `usedAt: null` y `count === 1`.
- **M-4** `services/face/src/config.mjs:85-88`. El perfil de vida por defecto (`silentface`) no corresponde al modelo aprobado (`minifas`). Corrección: exigir el perfil explícito y validarlo contra el SHA-256, o fijarlo en el Dockerfile.
- **M-5** `selfie-purge.ts:85-118` y `recheck.ts:18-73`. Los lotes no caben en el timeout de unos 10 s de Netlify y la auditoría se escribe al final. Corrección: presupuesto de tiempo, auditoría por lote, límites de 50 y 8, y reintento mientras quede `limitReached`.
- **M-6** `biometrics-jobs.yml:6`. Un cron cada 10 minutos consume unos 4.300 minutos de Actions al mes. Corrección: ejecutarlo cada hora o cada 30 minutos.
- **M-7** `backfill.ts:139-142`. Las referencias `KEY_COMPROMISED` y `UNREADABLE` se conservan. Corrección: borrar la plantilla, el vector y el modelo, por minimización (Ley 172-13).

### Menores
1. **`biometrics/index.ts:3`.** El barrel reexporta el descifrado legado. Debe aislarse para que solo lo use el backfill.
2. **`cron-header.ts:9-10`.** La comprobación de longitud revela el largo del secreto. Comparar los hashes y reutilizar esa función en `reconcile`.
3. **`face-check.ts:55-63`.** Un MATCH sin liveness evaluado, cuando se pidió, sale APPROVED. Debe mapearse a INCONCLUSIVE.
4. **`face-check.ts:97-99`.** El 409 `MODEL_MISMATCH` no encola el recálculo. Hay que marcarlo o documentarlo.
5. **`circuit-breaker.ts:71-73`.** El semiabierto deja pasar todas las peticiones concurrentes. Debe pasar una sola sonda.
6. **`DESPLIEGUE.md`.** El puerto correcto es 8080, no 8081.
7. **`punch-pad.tsx` y `live-punch-card.tsx`.** Tienen lógica de reintento duplicada. Extraer un hook.
8. **`reference-photo.tsx:21-25`.** El diagnóstico tras un fallo audita una lectura que no se muestra.
9. **`.claude/`.** No está bajo seguimiento; dejarlo fuera del commit.

## Ronda 2: APROBADO CON OBSERVACIONES
**Verificación:**
- B-1 y M-1 a M-7 verificados en el código, cada uno con su test.
- Menores 1, 2, 5, 6 y 8: corregidos.
- Menor 4 diferido y Menor 7 como deuda: aceptados.
- `tsc`: 0 errores.
- `npm test`: 3296 pruebas pasan.
- `flight`: 5/5.
- `services/face`: 61 pruebas pasan.

### Menores nuevos
- **R-1, regresión de M-2.** En `src/app/onboarding/[token]/page.tsx:925-955` la pantalla de éxito del REENROL habla de un «nuevo PIN» y lleva a `/marcar`, aunque no hay sesión. Debe decir que se actualizó la foto y que se sigue usando el PIN de siempre. Hay que corregirlo antes del commit.
- **N-2.** En `services/face/src/config.mjs:96-105` la tabla por hash solo valida el preprocesado. Debe guardar y exigir el perfil completo.
- **N-3.** En `selfie-purge.ts:46-59` los fallos persistentes de Storage bloquean la purga.
- **N-4.** En el workflow, una respuesta 2xx que no es JSON se trata como éxito. Hay que validar `has("limitReached")`.
- **Menor 3 (opinión del revisor).** Si el motor no evalúa la vida cuando se pidió, se rompe el contrato. Debe ir a revisión con una bandera bloqueante propia (`LIVENESS_NOT_EVALUATED`), no con la bandera informativa. No bloquea, porque el motor actual siempre evalúa la vida.

### Condiciones para el commit
1. Corregir R-1.
2. Dejar `.claude/` fuera del staging.
3. Registrar como deuda: Menor 7, N-2, N-3, N-4 y la bandera del Menor 3, salvo los que se corrijan en esta entrega.
