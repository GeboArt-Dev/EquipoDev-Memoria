---
tags: [equipodev-memoria, adr]
tipo: adr
proyecto: EquipoDev-Memoria
estado: aceptado para implementación
fecha: 2026-10-26
---

# ADR 001 - estructura escalable de memoria

Se adopta una estructura común de entrada y una taxonomía gradual: los proyectos nuevos comparten convenciones, mientras la documentación histórica conserva sus rutas y se descubre mediante índices explícitos.

## Contexto y autorización

La [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Specs/Spec - estructura escalable de memoria|especificación]] define una memoria colectiva independiente del proveedor de IA. El dueño autorizó continuar sin pausas con `Si, continua --no--approve` el 2026-10-26. Esta autorización cubre el flujo de esta intervención; no modifica las reglas generales de aprobación ni autoriza commits o configuración externa.

La bóveda contiene 399 archivos iniciales en GeboArt.Dev. La migración previa pendiente en Git registra 377 eliminaciones: 188 equivalentes idénticos, 182 con cambios de finales de línea, seis con contenido distinto y una nota antigua vacía sin equivalente directo (`Decisiones/Decisiones.md`). Estos cambios pertenecen al estado inicial y se preservan.

## Decisión y estructura

```text
Inicio.md                         entrada de toda la bóveda
AGENTS.md / CLAUDE.md              punteros breves, sin memoria duplicada
GeboArt.Dev/
  Inicio.md                       índice del área profesional
  Guía de trabajo para agentes.md protocolo compartido
  Estructura de proyectos.md      convenciones y mapa histórico
  Decisiones/                     reglas transversales existentes
  Aprendizajes/                    conocimiento transversal
  Personas/                       se conserva sin cambios
  Plantillas/
    Inicio.md                     catálogo de plantillas
    Plantilla - proyecto.md
    Plantilla - spec.md
    Plantilla - ADR.md
    Plantilla - QA.md
    Plantilla - decisión.md
    Plantilla - aprendizaje.md
    Plantilla - contexto.md
  Proyectos/<Proyecto>/
    Inicio.md                     contexto, rutas, documentos y estado conocido
    Pendientes.md                 pendientes comprobados o estado desconocido
    Specs/ ADR/ UX/ QA/ Fixes/     solo se crean cuando tienen documentos
    Decisiones/ Aprendizajes/      conocimiento específico
    Arquitectura/ Operaciones/    opcionales según contenido real
    Contexto/                     entregas de sesión, cuando existan
    Recursos/                     adjuntos nuevos, cuando existan
    Archivo/                      material retirado, con motivo y fecha
```

No crear decenas de carpetas vacías. La escalabilidad depende de índices, identidad de proyecto y convenciones, no de replicar una jerarquía completa. Las notas personales quedan fuera de GeboArt.Dev; la raíz puede incorporar otras áreas cuando el dueño las defina.

### Mapa de organización existente

| Origen actual | Destino de esta intervención | Acceso común |
| --- | --- | --- |
| AgendyDB/docs/* | Se conserva | Nuevo Inicio enlaza arquitectura, dominio, seguridad, roadmap y matriz SQL Server |
| Equipo-Dev/docs/{specs,adr,qa}/* | Se conserva | Nuevo Inicio enlaza documentos por tipo y declara las rutas históricas |
| Kelor Original Clothing/* | Se conserva | Inicio existente se mantiene y se corrigen enlaces ambiguos; `Aprendizaje` es ruta histórica |
| Municipalidad En Tus Manos/Versión 2/* | Se conserva | Nuevo Inicio raíz enlaza los índices y áreas de Versión 2 |
| Decisiones, Aprendizajes, Personas | Se conservan | Índice profesional enlaza notas reales; no enlazar carpetas vacías como notas |
| EquipoDev-Memoria | Nuevo proyecto | Inicio enlaza spec, ADR, evidencia, QA y revisión de esta intervención |

No se mueven archivos históricos en esta fase: una migración física masiva rompería referencias externas sin mejorar la búsqueda local. Las rutas existentes son excepciones explícitas; los nuevos proyectos usan la convención canónica. Una futura migración física requiere mapa de cada ruta y actualización de consumidores externos.

## Contratos documentales

- Los índices y notas nuevas usan enlaces wikilink con ruta completa relativa a la bóveda, por ejemplo `GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio`, para evitar colisiones de nombres como Inicio o Pendientes.
- Metadatos mínimos para nuevas notas sustantivas: `tipo`, `proyecto` (o `ambito: compartido`), `estado`, `fecha` en ISO y `tags`. Añadir `actualizado` al revisar contenido; no inventar fechas de documentos históricos.
- Nombres: prefijo de tipo y tema legible; ADR incluye secuencia por proyecto. Evitar puntos adicionales en nombres nuevos como convención de interoperabilidad, sin afirmar una limitación universal de Obsidian o MCP.
- Plantillas identificadas con `tipo: plantilla`; marcadores se escriben como texto o código, no como wikilinks operativos inexistentes.
- Estado técnico desconocido se declara desconocido. Un QA histórico no demuestra el estado actual de un proyecto.
- Correcciones y conocimiento reutilizable se guardan en su ámbito; los índices enlazan, no copian el contenido.
- Cualquier modificación de enlaces en notas históricas preserva su texto y significado restantes. No normalizar masivamente frontmatter o codificación.

## Acceso de IA y navegación

AGENTS.md y CLAUDE.md remiten a la guía común y al Inicio profesional, indicando la ruta local y el proyecto de esta bóveda. La guía define: leer guía y reglas compartidas, seleccionar proyecto, leer Inicio/Pendientes/decisiones relevantes, buscar notas relacionadas y registrar evidencia al terminar. El acceso directo por filesystem es suficiente cuando la bóveda es legible y escribible; MCP de grafo es opcional. Si no hay acceso a la bóveda, informar el bloqueo y no crear una memoria alternativa silenciosa.

Documentar un ejemplo de puntero para repositorios externos con `Organización en memoria` y `Proyecto en memoria`, sin escribir fuera del workspace. No afirmar que cada cliente ya consulta la memoria: esta entrega valida archivos y protocolo, no clientes externos ni sincronización. Conservar controles de seguridad y aprobación generales de la guía; `--no--approve` solo aplica al flujo actual.

## Plan de implementación

1. Conservar el inventario inicial SHA256 de `C:\Users\geboa\AppData\Local\Temp\equipo-memoria-before-20261026.json` como evidencia del proyecto; capturar además un diagnóstico inicial de enlaces antes de modificar notas históricas.
2. Crear índices de área, cinco proyectos y catálogo de plantillas. Mantener el contenido existente del Inicio de Kelor. Crear Pendientes solo donde falta, indicando ausencia de evaluación actual y enlazando fuentes existentes cuando corresponda.
3. Escribir convenciones, mapa histórico, siete plantillas, punteros raíz y actualizar guía, Inicio raíz y README. Las áreas globales vacías se describen como rutas, sin enlaces que finjan notas existentes.
4. Corregir enlaces obsoletos/ambiguos en los índices y guía afectados. Si la creación de nuevos Inicio/Pendientes causa ambigüedad en referencias históricas, resolver dichas referencias por proyecto cuando el destino sea inequívoco y registrar la transformación.
5. Crear un validador Python sin dependencias en el proyecto de memoria y evidencia JSON/Markdown con hashes, archivos nuevos/modificados y diagnóstico de enlaces. No modificar `.obsidian`, fuentes de otros repos ni índices de Git.
6. Ejecutar QA y revisión independientes; registrar resultados en QA y enlazarlos desde Inicio del proyecto. Actualizar README con comandos y límites reales. No añadir package.json ni inventar una versión anterior: es una bóveda documental.

## Verificación reproducible

El validador recibe la raíz de la bóveda y el inventario inicial, y excluye `.git` y `.obsidian`. Comprueba conservación de los 399 originales por ruta y hash; las modificaciones permitidas se detallan por archivo y motivo en un manifiesto, sin aceptar automáticamente cualquier diferencia. No hay movimientos esperados. Toda ausencia inesperada falla.

Analiza wikilinks y enlaces Markdown locales, excluyendo bloques de código y marcadores de plantillas; separa externos, rutas de repositorios, anclas y formatos no soportados. Para wikilinks sin ruta registra ambigüedad si hay varios candidatos, salvo resolución local inequívoca. Los enlaces de navegación nuevos o modificados deben resolverse; los defectos históricos se comparan con la línea base y se reportan sin ocultarlos. Debe fallar ante regresiones, pérdida de archivos o modificaciones no declaradas. La evidencia incluye los límites del resolver y no se presenta como validación visual del cliente Obsidian.

Verificar manualmente la navegación raíz → área → cada uno de cinco proyectos y plantillas; verificar que los punteros usan una única guía. QA debe aportar el comando exacto, conteos y veredicto, distinguiendo defectos históricos de regresiones. El reviewer confirma conservación de contenido y alcance.

## Consecuencias y límites

Se obtiene un punto de entrada consistente con bajo riesgo de migración. Persisten carpetas históricas distintas, expresamente documentadas, a cambio de conservar referencias y estructura útil. Quedan fuera la configuración real de clientes, MCP y comprobación visual de Obsidian; no bloquean la validación documental local, pero tampoco se consideran realizadas.

Proyecto: [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|EquipoDev-Memoria]]
