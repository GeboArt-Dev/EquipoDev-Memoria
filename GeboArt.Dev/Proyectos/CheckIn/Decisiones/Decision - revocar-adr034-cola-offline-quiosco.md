---
tags: [CheckIn, decision]
fecha: 2026-12-10
estado: vigente
---
# Decisión - Revocar la prohibición de cola offline del ADR 034 §4.3 (solo quioscos)

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]] · Spec: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - marcaje-offline-quiosco|Spec - Marcaje sin conexión en el quiosco]] · ADR afectado: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 034 - Estandarizacion PWA Modo Quiosco Fullscreen|ADR 034]]

## Contexto
El ADR 034 §4.3 descartó guardar marcas y selfies en el dispositivo. Su §6.1 fija como invariante que ninguna selfie, código de empleado ni credencial se guarde en el navegador. La spec #24 (marcaje sin conexión en el quiosco) no puede cumplirse con esa regla (P-1 de la spec).

## Decisión del dueño (2026-12-10)
**Revocada la prohibición**, con este alcance:
- Solo para **quioscos vinculados** a una sucursal con el **modo offline activado** por un ADMIN (desactivado por defecto).
- Los datos guardados cumplen el §4 de la spec #24: cifrados y firmados, sin PIN legible, sin plantillas biométricas, borrados ≤ 60 s tras la confirmación del servidor y borrado total al revocar o desvincular.
- El móvil del colaborador (`/marcar`) y el resto de la PWA siguen bajo el ADR 034 sin cambios.

El dueño aprobó en el mismo acto las specs #24, #25 y #25b con todas las recomendaciones del product-owner.

## Siguiente paso
El architect emite un ADR nuevo que sustituya el §4.3 y ajuste el §6.1 del ADR 034 dentro de ese alcance. El ADR nuevo pasa por la aprobación del dueño.
