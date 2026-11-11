---
tipo: decision
proyecto: CheckIn
fecha: 2026-11-10
estado: aprobada por el dueño
tags: [checkin, decision, sucursales, planes, etapa-3]
---

# Decisión: desactivación de sucursales y límites por plan comercial

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]] · Relacionada: [[GeboArt.Dev/Proyectos/CheckIn/Decisiones/Decision - baja-colaborador-solo-por-novedad|Baja de colaborador solo por Novedad]] · CR: [[GeboArt.Dev/Proyectos/CheckIn/Code-Review/CR - etapa-2-tablas-modales-colaboradores-sucursales-turnos-lotes|CR Etapa 2]]

## 1. Desactivación de sucursales (opción B, aprobada)

- **Contexto.** `Branch` no tiene campo de estado. En la Etapa 2, `deleteBranch` bloquea el borrado si la sucursal tiene historial (colaboradores, marcajes, dispositivos, tokens o supervisores). El efecto es que una sucursal cerrada nunca se puede retirar.
- **Decisión.** En la **Etapa 3** se añade `Branch.active Boolean @default(true)`. Es una migración aditiva y no destructiva; aplicarla en la BD requiere la autorización del dueño en el momento de ejecutarla.
- **Alcance en la Etapa 3:**
  - Desactivar y reactivar la sucursal, con nota y auditoría.
  - Ocultarla en selectores y filtros por defecto, con un filtro opcional para "inactivas".
  - Bloquear marcajes nuevos y el emparejamiento de dispositivos en una sucursal inactiva.
  - Conservar el historial.
  - Definir qué pasa con los colaboradores asignados: reasignarlos antes, o aplicar la regla que defina la Spec.
- **Coherencia.** Sigue el mismo principio que los colaboradores: nada con historial se borra, se da de baja de forma trazable.

## 2. Tope del directorio de turnos (500)

- **Decisión.** Por ahora se mantiene el tope de 500 colaboradores con aviso en la tabla.
- **Visión del dueño.** La cantidad de Empresas, Sucursales y Colaboradores la limitarán los **planes comerciales**, que todavía no están definidos.
- **Pendiente para más adelante.** Cuando se definan los planes, los límites se aplicarán en el servidor (alta de empresas, sucursales y colaboradores). Según el tope máximo del plan más alto se decidirá si hace falta paginación en el servidor.
