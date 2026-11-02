---
tipo: pendientes
proyecto: EquipoDev-Memoria
estado: vigente
fecha: 2026-10-26
tags: [geboart-dev, pendientes]
---

# Pendientes — EquipoDev-Memoria

- Verificar la adopción de [[GeboArt.Dev/Decisiones/Decisión - versionado semántico global|SemVer documentado en el README]] en los repositorios de AgendyDB, Equipo-Dev, Kelor y Municipalidad: versión del proyecto coherente con su fuente canónica, política, contrato e historial o enlace al historial. La norma ya está vigente; su aplicación externa no está comprobada.

- Configurar punteros de repositorios externos y comprobar una consulta real por cada cliente IA. No se validaron Obsidian visual ni el grafo MCP.
- Resolver las 12 referencias históricas sin destino que permanecen en `Validacion/Adaptacion/resultado.json`: diez ocurrencias en Municipalidad y dos logs de QA de Kelor. No quedan enlaces ambiguos ni regresiones; no crear documentos o pruebas ficticias para completar esas referencias.

## Estado de la adaptación

QA APROBADO y revisión sin bloqueantes. La reserva de fase 1 permanece como registro histórico y no describe el estado actual: la nueva línea base incorporó las notas existentes, y los suplementos posteriores registran de forma reversible los cambios externos y el renombre del índice a KOC. La conservación documental actual está verificada; la exactitud funcional de las decisiones de otros proyectos no se certifica aquí.

## Herramientas del equipo (uso de tokens)
- Asignar un modelo más barato a los subagentes `equipo-dev:frontend-dev` (21 % del uso).
- Revisar qué carga el plugin `equipo-dev` (73 % del uso) y desactivarlo en proyectos que no lo usen.
- La convención `Inicio.md` por proyecto colisiona en el grafo (identifica notas por nombre) cuando haya más de un proyecto.


[[EDM|Inicio del proyecto]]
