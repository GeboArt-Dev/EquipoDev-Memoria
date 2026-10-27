---
tags: [equipodev-memoria, spec]
tipo: spec
proyecto: EquipoDev-Memoria
estado: especificado
fecha: 2026-10-26
---

# Spec - estructura escalable de memoria

La bóveda necesita una estructura común de navegación y documentación por proyecto, conservando el conocimiento existente y ofreciendo un punto de entrada verificable para distintas IA.

## Autorización y contexto

El dueño solicitó analizar y mejorar `GeboArt.Dev` para proyectos de programación y desarrollo web. El 2026-10-26 indicó `Si, continua --no--approve`: se continúa con especificación, diseño, implementación y validación sin nuevas pausas. Esto no autoriza commits, publicación ni cambios en configuraciones externas de las IA.

La inspección inicial muestra cuatro proyectos con estructuras heterogéneas: AgendyDB usa `docs`, Equipo-Dev `docs/specs`, `docs/adr` y `docs/qa`, Kelor carpetas por tipo, y Municipalidad una estructura temática dentro de `Versión 2`. Git ya registra 377 eliminaciones y una carpeta `GeboArt.Dev` sin seguimiento; este estado es anterior a esta feature y no se debe revertir ni asumir como pérdida sin comparar los archivos.

## Objetivo

Permitir que una persona o agente encuentre el contexto, estado, decisiones y documentación técnica de cualquier proyecto desde índices comunes, sin depender de recuerdos privados de una IA. La bóveda completa sigue admitiendo notas personales; esta intervención se limita al área profesional `GeboArt.Dev` y a sus entradas desde la raíz.

## Alcance funcional

1. Definir una estructura canónica sencilla para proyectos nuevos: inicio, pendientes, especificaciones, arquitectura/ADR, UX, QA, correcciones, decisiones y aprendizajes. Las áreas técnicas adicionales se crean cuando contienen información útil; no se exige una taxonomía vacía extensa.
2. Dar a cada proyecto existente un índice navegable y una indicación explícita de dónde están sus documentos, estado y pendientes conocidos. No inventar estados de entrega ni convertir QA histórico en aprobación actual.
3. Separar decisiones y aprendizajes compartidos de los específicos de cada proyecto, y mantener sus notas existentes.
4. Proveer plantillas reutilizables para inicio de proyecto, especificación, ADR, QA, decisión, aprendizaje y entrega de contexto entre sesiones. Definir metadatos mínimos, convenciones de nombres y enlaces relativos a la raíz de la bóveda.
5. Normalizar la organización existente mediante un mapa de origen y destino. Conservar la estructura temática de proyectos que la necesitan; el arquitecto decide qué movimientos aportan valor y qué contenido se mantiene con enlaces desde el índice. Los artefactos históricos, adjuntos y registros existentes se conservan aunque no sean notas de uso diario.
6. Actualizar la guía común y las entradas raíz necesarias para explicar el recorrido de consulta: guía, índice general, proyecto, decisiones y notas relevantes. Añadir entradas compatibles con agentes (`AGENTS.md` y `CLAUDE.md`) como punteros breves, sin duplicar la memoria sustantiva.
7. Documentar consulta y escritura mediante acceso directo al sistema de archivos cuando está disponible. El MCP de grafo es una mejora opcional; si no existe, usar índices y búsqueda textual. Si la bóveda no es accesible, informar el bloqueo y no inventar ni guardar una memoria alternativa silenciosamente.
8. Explicar cómo vincular repositorios externos mediante punteros a esta bóveda, sin editar ni afirmar que los clientes externos quedaron configurados. Distinguir documentación del protocolo, verificación local y prueba real por cliente.

## Conservación y migración

- Tomar un inventario de archivos antes de los movimientos, con rutas y hashes de contenido, y registrar el mapa final.
- No borrar notas, sobrescribir colisiones ni restaurar archivos desde Git por defecto. Ante una colisión, conservar ambas fuentes y resolverla de forma explícita.
- Actualizar los enlaces afectados por los movimientos tanto en índices como en notas; no modificar el significado de documentos históricos.
- Identificar enlaces rotos preexistentes y comprobar que la reorganización no añade nuevos. Registrar por separado enlaces ambiguos, externos o que el validador no puede resolver.
- Conservar los cambios pendientes del dueño y evitar ajustes de apariencia, plugins o estado de sesión en `.obsidian`.
- Mantener trazabilidad de las transformaciones para que la migración sea revisable y reversible mediante el mapa, sin depender de un commit automático.

## Criterios de aceptación

1. Desde `Inicio.md` se llega al índice de GeboArt.Dev y desde él a los cinco proyectos, incluido EquipoDev-Memoria.
2. Cada proyecto tiene una entrada común que enlaza su documentación real; todos los enlaces nuevos o modificados se resuelven sin ambigüedad dentro de la bóveda.
3. Una guía describe la estructura, metadatos, convención de nombres, creación de proyectos, límites entre contenido compartido y específico, y archivo histórico.
4. Las plantillas definidas están disponibles desde un índice; sus marcadores se identifican como ejemplos y no se confunden con enlaces rotos operativos.
5. Los puntos de entrada para agentes remiten a la misma guía y contienen un recorrido de consulta aplicable por sistema de archivos, sin requerir MCP.
6. Cada archivo del inventario inicial tiene destino conservado o una transformación documentada; los archivos que solo se movieron conservan su hash. No desaparece contenido por sobrescrituras o eliminación.
7. Un chequeo reproducible de enlaces y conservación produce evidencia y diferencia defectos previos de regresiones. QA registra comandos, resultados y limitaciones; la revisión no deja hallazgos bloqueantes.
8. README e índices reflejan el resultado real y declaran que la configuración y consulta efectiva desde cada cliente de IA externo no se han validado en esta intervención.

## Fuera de alcance

- Migrar o borrar memorias privadas de Codex, Claude u otras herramientas.
- Configurar clientes, sincronización remota, servidores MCP, embeddings, RAG o almacenamiento en nube.
- Cambiar código o reglas de negocio de los proyectos documentados.
- Rediseñar toda la bóveda personal, depurar historiales, eliminar artefactos o publicar cambios.
- Garantizar que un cliente de IA no configurado consulte siempre esta memoria.

## Flujo y validación

No se crea una interfaz de aplicación; se omite el rol UX de pantallas. El ADR debe justificar la navegación documental, la estructura final, el mapa de migración y la estrategia de validación. Se ejecutan después implementación, QA y revisión, conservando sus resultados en este proyecto.

No hay preguntas bloqueantes: se adopta migración conservadora, acceso por archivos y adaptación incremental de las estructuras históricas. Cualquier limitación de validación de Obsidian o de clientes externos debe quedar explícita en la entrega.

## Fase 2 - adaptación de la documentación existente

### Solicitud y continuidad

El dueño solicitó: «Excelente. Ahora adapta la documentación existente a la nueva estructura». Esta fase continúa con la autorización `--no--approve`, sin commits ni publicación. La fase 1 creó navegación, plantillas y protocolo común y conservó las carpetas históricas; sus documentos y verificaciones siguen siendo evidencia de aquella fase. La fase 2 sustituye la excepción de mantener las rutas históricas por una migración efectiva a la taxonomía canónica descrita en `GeboArt.Dev/Estructura de proyectos.md`.

### Alcance de adaptación

- Clasificar y trasladar la documentación existente de AgendyDB, Equipo-Dev, Kelor Original Clothing y Municipalidad En Tus Manos a las categorías canónicas según su contenido: Specs, UX, ADR, QA, Fixes, Decisiones, Aprendizajes, Arquitectura, Operaciones, Contexto, Recursos y Archivo. Mantener subcarpetas de módulos o versiones cuando aporten contexto; no aplanar documentos distintos ni archivar por mera antigüedad.
- Normalizar metadatos de las notas existentes y nombres cuando sea necesario para identificar el tipo o evitar colisiones, preservando título, cuerpo, fechas conocidas, estado y veredictos históricos. La fecha de migración no sustituye la fecha de la evidencia; lo desconocido se declara como desconocido o pendiente de clasificación, sin inventarlo.
- Actualizar los índices, referencias internas, enlaces Markdown y wikilinks afectados, además de la guía de estructura y mapa de conservación. Cada documento debe ser localizable desde su proyecto y existir una sola fuente canónica de cada nota migrada.
- Conservar adjuntos y recursos no Markdown, manteniendo relaciones relativas o actualizándolas mediante el mapa. Los registros, scripts y evidencias existentes no se eliminan como parte de la adaptación.
- Generar una línea base nueva del estado actual antes de las transformaciones de fase 2, incorporando las ediciones concurrentes de Kelor ya presentes. La línea base y reservas de fase 1 permanecen intactas: la nueva captura no prueba ni reescribe la conservación de la fase anterior.
- Verificar la fuente inmediatamente antes de escribir o mover. Si cambió desde la captura, conservar la edición actual y reconciliarla explícitamente; nunca sobrescribir con una copia anterior. Registrar las diferencias concurrentes y el tratamiento aplicado.

### Criterios de aceptación de fase 2

1. Un mapa exhaustivo identifica para cada archivo de origen su destino o conservación justificada; las categorías documentales antiguas quedan migradas. Cualquier excepción técnica o archivo sin clasificación tiene motivo concreto y queda visible en la entrega.
2. Las notas migradas incorporan metadatos mínimos coherentes y mantienen sus hechos, contenido y estado histórico. No se convierte una propuesta en decisión vigente ni un QA pasado en validación actual.
3. No se pierde ni sobrescribe contenido. Los traslados sin transformación conservan hash; los archivos transformados cuentan con comparación que limita las diferencias a metadatos, nombres, enlaces y ajustes documentados de navegación. Recursos no documentales mantienen su contenido.
4. Los enlaces nuevos o transformados se resuelven de forma inequívoca; se comprueban enlaces hacia archivos migrados desde toda la bóveda y referencias relativas entre notas y recursos. Los defectos previos se distinguen de las regresiones y se documentan las limitaciones del validador.
5. Los índices de los proyectos y la guía reflejan las rutas efectivas, sin presentar el mapa sin movimientos de fase 1 como estado actual. Se conserva la evidencia histórica de fase 1.
6. La nueva evidencia de QA y revisión identifica fase 2, línea base, mapa, comandos y resultados reales; informa separadamente cualquier edición concurrente, excepción o verificación pendiente. No se reutiliza la aprobación anterior como prueba de esta migración.

El ADR debe concretar el mapa y el algoritmo de conservación antes de implementar. Se mantiene fuera de alcance la configuración de clientes externos, la edición de repositorios de código y la modificación de `.obsidian`.

Proyecto: [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|EquipoDev-Memoria]]
