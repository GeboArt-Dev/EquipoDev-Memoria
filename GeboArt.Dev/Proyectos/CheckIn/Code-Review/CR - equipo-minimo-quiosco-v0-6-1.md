---
tags: [CheckIn, code-review]
veredicto: APROBADO (cierre, ronda 2)
fecha: 2026-12-11
version: 0.6.1
---
# CR - equipo-minimo-quiosco-v0-6-1

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]
ADR: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 040 - Marcaje Sin Conexion en el Quiosco|ADR 040, Adenda 2]]
Impl: [[GeboArt.Dev/Proyectos/CheckIn/Implementacion/Impl - ADR040-marcaje-offline-quiosco|Impl ADR 040]]
QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - marcaje-offline-quiosco|QA Adenda 2]]

El code-reviewer trabaja en solo lectura, así que el orquestador guardó esta nota a partir de su texto.

**Alcance:** rama `development` sobre `ef1d6a3`, sin commit.

## Ronda 1

### Verificación
- tsc sin errores.
- vitest sin base: 342 archivos y 4.900 pruebas en verde.
- H-6 verificado después por QA contra una base desechable: 33 de 33. Con la suite completa: 4.997 pruebas en verde.

### Bloqueantes
0.

### Lo comprobado
- **Latido:**
  - `capabilitySchema` es `.strict()`, con catálogo cerrado, un máximo de 12 motivos, sin repetidos y con motivo obligatorio si es `UNSUPPORTED`.
  - El JSON se reescribe entero y solo llega a ADMIN (`page.tsx:76`).
  - Un informe no puede subir la elegibilidad, y `device-key` respeta `UNSUPPORTED_DEVICE`.
- **Migración `20261211000100`:** aditiva, añade una columna `JSONB` anulable.
- **jsqr:**
  - Versión fijada 1.4.0, con licencia Apache-2.0, cargada solo con `import()`.
  - El texto leído se valida antes de verificarlo, y no se ejecuta ni se navega.
  - El shell lo precarga y `sw.js` no cambia.
- **Avisos y regresión:**
  - El aviso de equipo compatible no es modal.
  - El marcaje en línea nunca se bloquea.
  - Sin el flag, nada cambia.
- **`qrcode` 1.5.4:** sigue en `dependencies`, porque se usa en producción.

### Observaciones
- **[O-1 · Media]** `camera-session.ts:12-23` y `terminal-view.tsx:317`.
  - Hay una carrera entre dos aperturas de cámara de la estación. Puede dejar sin registrar la pista viva y reabrir A2-1 (dos streams a la vez).
  - Solución: esperar también la apertura en curso, añadir un contador de generación y una prueba con dos aperturas que resuelven en orden inverso.
- **[O-2 · Baja, WCAG 2.4.3]** `kiosk-offline-views.tsx:189-231`.
  - El modal de equipo no compatible no atrapa el foco.
  - Solución: usar `<dialog>.showModal()` o el `Dialog` compartido, o poner `inert` en el `<main>`.
- **[O-3 · Baja]** `kiosk-offline-views.tsx:185`.
  - Escape escucha en todo el documento, así que un Escape ajeno marca el aviso como leído para siempre.
  - Solución: escuchar en la `section`, o usar el evento `cancel` del `<dialog>`.
- **[O-4 · Baja, WCAG 4.1.3]** `kiosk-offline-views.tsx:239`.
  - El aviso no modal no se anuncia a los lectores de pantalla.
  - Solución: `aria-live="polite"` o `role="status"`.
- **[O-5 · Baja]** `device-check.ts:96-98` y `kiosk-offline-host.tsx:157-158`.
  - El cliente no filtra el informe contra el catálogo ni quita los repetidos. Un código desconocido hace que cada latido devuelva 400.
  - Solución: deduplicar y filtrar contra `CAPABILITY_CODES`, y validar el `level` guardado en `meta`.

### A Pendientes (preexistente)
- **[P-1]** `deactivation-modal.tsx:132` y `:44-49`.
  - El texto pegado en K4 no tiene `maxLength` ni validación de forma.
  - Solución: `maxLength` y `isPlausibleWipeToken` antes de `applyToken`.
- **[P-2]** H-6: cerrado por QA contra una base desechable.
- **[P-3]** A2-4 y S-4: `applyConstraints` y la confirmación de A2-1 en un iPhone real.

### Veredicto
**APROBADO CON OBSERVACIONES.** Conviene corregir O-1 antes del piloto en iPhone. El orquestador decide corregir O-1 a O-5 y P-1 antes del commit.

## Cierre (ronda 2)

**Veredicto: LISTO PARA MERGE.** tsc limpio; vitest 342 archivos y 4.907 pruebas en verde. O-1 a O-5 y P-1 cerradas, sin bloqueantes ni regresiones (O-1 verificado además con una simulación aparte).

### Observaciones residuales
- **[O-1b · Media]** `camera-session.ts:44`: `probeCameraSettings` espera `stationOpening` con `if`, no con `while`; con apertura A en curso, B esperando y un sondeo concurrente, puede haber 2 pistas vivas (simulado). Solución: `while (stationOpening) await stationOpening.catch(() => undefined);` y prueba «A en curso, B esperando y sondeo: máximo 1». Antes del piloto en iPhone.
- **[O-2b · Baja, WCAG 2.4.3]** `kiosk-offline-views.tsx:181-185`: el `<dialog>` se desmonta abierto y el foco cae en `body`. Solución: `useLayoutEffect` con limpieza `if (d.open) d.close()`.
- **[O-4b · Baja, WCAG 4.1.3]** `terminal-view.tsx:859-861`: la región `aria-live` se monta con su contenido; dejar el contenedor fijo y montar dentro solo el aviso.
- **[O-5b · Baja]** `device-check.ts:102-105`: un `UNSUPPORTED` guardado puede quedar sin motivos tras depurarlo; devolver `null` en ese caso.

El orquestador decide corregir O-1b, O-2b, O-4b y O-5b antes del commit.
