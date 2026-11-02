---
tipo: indice
proyecto: EquipoDev-Memoria
estado: vigente
fecha: 2026-10-26
tags: [geboart-dev, indice]
---

# EquipoDev-Memoria

Bóveda Obsidian de memoria colectiva. Repositorio local: `D:\EquipoDev-Memoria`. Esta mejora no configura clientes externos.

- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Pendientes|Pendientes]]
- [[GeboArt.Dev/Guía de trabajo para agentes|Guía común]]
- [[Proyectos|Todos los proyectos]]

## Documentación

- [[GeboArt.Dev/Decisiones/Decisión - versionado semántico global|Versionado del proyecto documentado en el README]]

- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/ADR/ADR 001 - estructura escalable de memoria|ADR/ADR 001 - estructura escalable de memoria]]
- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Specs/Spec - estructura escalable de memoria|Specs/Spec - estructura escalable de memoria]]

Evidencia en `Validacion/`. Consultar el comando reproducible en el README de la bóveda. La adaptación actual está APROBADA por QA y sin bloqueantes en revisión. Las reservas de fase 1 se conservan como evidencia histórica; la fase actual usa su propia línea base y suplementos de concurrencia.


## Evidencia

- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Validacion/Evidencia - estructura escalable de memoria|Conservación y verificaciones de desarrollo]]
- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/QA/QA - estructura escalable de memoria|QA independiente y reserva de conservación global]]
- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/QA/Revision - estructura escalable de memoria|Revisión final y límites del cierre]]

## Adaptación de documentación existente

- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/ADR/ADR 002 - adaptación de documentación existente|Diseño de la migración]]
- Mapa, respaldo y resultado actuales: `Validacion/Adaptacion/`.
- Validación actual: `Herramientas/adaptar_documentacion.py validate --root .`. La reserva anterior pertenece exclusivamente a fase 1.

- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/QA/QA - adaptación de documentación|QA independiente de la adaptacion]]

## Cierre de la adaptación

- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Fixes/Fix - adaptar-documentacion-existente|Fix resuelto y verificado]]
- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/QA/Revision - adaptación de documentación|Revisión final sin bloqueantes]]
- [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Aprendizajes/Aprendizaje - migrar notas con ediciones concurrentes|Aprendizaje sobre migración y concurrencia]]
