---
tipo: evidencia
proyecto: EquipoDev-Memoria
estado: verificado localmente
fecha: 2026-10-26
tags: [equipodev-memoria, validacion]
---

# Evidencia — estructura escalable de memoria

Implementación documental local completada; pendiente de QA y revisión independientes. La autorización sin pausas aplica a esta intervención y no cambia las reglas generales del equipo.

## Conservación

El inventario inicial contiene 399 archivos de GeboArt.Dev, más Inicio.md y README.md raíz (401 total). Todos permanecen en su ruta. 395 mantienen exactamente su hash; seis cambios están declarados con motivo y hash final en `transformaciones.json`: guía, Inicio/README raíz, índice de Kelor y dos referencias a Pendientes en Fix/QA de Kelor. Estas dos referencias se calificaron porque las nuevas entradas de otros proyectos creaban ambigüedad. No se cambió su contenido de negocio.

El estado Git previo (377 eliminaciones y GeboArt.Dev sin seguimiento) se conservó. No se ejecutó commit ni se modificó `.obsidian`. Las carpetas históricas conservan su ruta; el mapa está en Estructura de proyectos.

## Comprobaciones de desarrollo

- Cinco pruebas del validador aprobadas: pérdida/cambio no declarado, hash final, defecto histórico frente a regresión, nombres duplicados y exclusión de ejemplos de código.
- Conservación y enlaces: cero errores y cero regresiones.
- 402 enlaces resueltos, 28 rotos y tres ambiguos históricos, 198 externos o de repositorios. El detalle por fuente y destino está en `resultado.json`.
- Los defectos históricos no se limpiaron fuera del alcance; no se presenta la bóveda completa como libre de enlaces rotos.

Comandos exactos en el README raíz. La línea base fue capturada antes de modificar notas; contiene hashes y diagnóstico previo. El manifiesto enumera solo cambios autorizados, sin aceptar diferencias arbitrarias.

## Límites

No se probó la interfaz Obsidian, un MCP de grafo ni la consulta real por clientes IA externos. El resolver estático cubre wikilinks y Markdown inline; no comprueba anclas, enlaces de referencia ni HTML. Las notas históricas se leen en UTF-8 o CP1252 sin normalizarlas masivamente.

[[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|Inicio del proyecto]]
