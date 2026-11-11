---
tipo: decision
proyecto: CheckIn
fecha: 2026-11-10
estado: aprobada por el dueño
tags: [checkin, decision, colaboradores, novedades, etapa-3]
---

# Decisión — La baja de un colaborador solo ocurre mediante una Novedad

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · Origen: revisión de la [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|Spec Etapa 2]] · Hoja de ruta: [[GeboArt.Dev/Proyectos/CheckIn/Planificacion/Hoja-de-Ruta-11-Requerimientos-Dueno|Hoja de Ruta]]

## Decisión del dueño (2026-11-10)

Un colaborador solo se desactiva por una de estas causas:
- terminación de contrato,
- desahucio,
- fallecimiento.

La baja se genera a partir de una **Novedad** que afecta al empleado. No se permite desactivar a nadie con un interruptor suelto, ni individualmente ni en lote.

Si se habilita la activación o desactivación de colaboradores **por lote**, cada colaborador afectado debe generar su propia Novedad. Esa Novedad registra el tipo, la fecha efectiva, la nota y el usuario, y queda en la auditoría.

## Alcance

- **Etapa 2:** NO incluye el cambio de estado por lote; queda fuera a propósito.
- **Etapa 3 (siguiente):** se incorpora al alcance. Su Spec debe definir:
  - el modelo de Novedad de baja, con tipos: fin de contrato, desahucio, despido, renuncia y fallecimiento (el PO valida la tipología según la Ley 16-92),
  - el flujo individual y el flujo por lote,
  - la reactivación (reingreso),
  - el efecto en turnos futuros (limpieza mediante el helper compartido de desactivación),
  - el impacto en nómina y prestaciones.

## Implicaciones para el código actual (pendiente de revisar en Etapa 3)

Los puntos de baja que existen hoy deberán pasar por la Novedad:
- `setEmployeeActive`,
- la baja lógica de `deleteEmployee`,
- `active:false` en `quickSaveCollaboratorAndSchedule`.

---

## Ampliación del dueño (2026-11-10): los contratos no se reabren

- **No se reabren.** Un contrato que se cierra por cualquiera de las novedades de terminación que contempla la ley dominicana (Código de Trabajo, Ley 16-92) **no puede reabrirse ni prorrogarse**. Si el colaborador vuelve, se abre un **nuevo contrato**, y el anterior conserva su historial intacto.
- **Configuración por empresa.** Cada empresa decide si existe un vínculo obligatorio **Colaborador ↔ Contrato**. Algunas empresas no hacen contratos, así que el sistema debe funcionar también sin ellos.
- **Implicación técnica.** Hace falta un modelo de contratos versionado (cada contrato tiene su vigencia, su causa de cierre y está ligado a una Novedad) que reemplace al contrato único del ADR 007. Entra en el alcance de la **Etapa 3**.
- **En la Etapa 2.** Se bloquea en el código la reapertura o prórroga de un horario contractual ya cerrado. Asignar una plantilla de nuevo cuenta como un contrato nuevo que empieza en la semana visible.
