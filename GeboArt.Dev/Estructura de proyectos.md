---
tipo: guia
ambito: compartido
estado: vigente
fecha: 2026-10-26
tags: [geboart-dev, guia]
---

# Estructura de proyectos

## Proyectos nuevos

```text
GeboArt.Dev/
  Inicio.md
  Guía de trabajo para agentes.md
  Estructura de proyectos.md
  Decisiones/                reglas compartidas
  Aprendizajes/              lecciones compartidas
  Personas/                 contactos y responsabilidades
  Plantillas/               modelos reutilizables
  Proyectos/<Proyecto>/
    Inicio.md               identidad, repositorios, contexto e índice
    Pendientes.md           trabajo aplazado y fuentes
    Specs/                  qué y por qué
    UX/                     flujos y diseño cuando aplique
    ADR/                    decisiones de arquitectura
    QA/                     evidencia y revisiones
    Fixes/                  causa, corrección y regresión
    Decisiones/             reglas específicas
    Aprendizajes/           conocimiento específico
    Arquitectura/           dominios, datos, API y componentes
    Operaciones/            instalación, despliegue y mantenimiento
    Contexto/               entregas entre sesiones
    Recursos/               adjuntos nuevos
    Archivo/                notas retiradas con motivo y fecha
```

Crear carpetas solo cuando contienen una nota. Un proyecto empieza con Inicio y Pendientes; añadir áreas según necesidad. Los repositorios y módulos se describen en Inicio: un proyecto puede incluir varios repositorios.

## Documentación existente adaptada

La fase 2 trasladó la documentación histórica a las categorías comunes. Las notas conservan sus hechos, títulos y estados; solo cambian metadatos, navegación y enlaces. La evidencia de fase 1 describe el estado anterior y no se reescribe.

| Proyecto | Adaptación |
| --- | --- |
| AgendyDB | docs distribuido entre Arquitectura, Operaciones y Specs |
| Equipo-Dev | docs/specs, docs/adr y docs/qa pasan a Specs, ADR y QA |
| Kelor Original Clothing | Aprendizajes en plural; módulos bajo categorías; workplans clasificados por propósito; adjuntos en Recursos |
| Municipalidad En Tus Manos | Categorías comunes con Versión 2 y áreas temáticas como subcarpetas |

Los índices de proyecto enlazan todos los documentos y recursos. `fecha: null` y `estado: no determinado` indican información histórica desconocida; `adaptado` identifica la fecha de esta organización. No se archiva material solo por antigüedad. Scripts de importación antiguos se conservan como recursos históricos y mantienen sus rutas originales en el contenido.

Mapa exhaustivo y respaldo: `GeboArt.Dev/Proyectos/EquipoDev-Memoria/Validacion/Adaptacion/`. Para nuevos documentos usar la categoría correspondiente; las antiguas carpetas dejaron de ser destinos de escritura.

## Nombres, metadatos y enlaces

Usar `Spec - tema`, `ADR NNN - tema`, `QA - tema`, `Fix - tema`, `Decisión - tema`, `Aprendizaje - tema` y `Contexto - AAAA-MM-DD - tema`. Evitar puntos adicionales como convención de interoperabilidad. La secuencia ADR pertenece a cada proyecto.

Metadatos mínimos: `tipo`, `proyecto` o `ambito: compartido`, `estado`, `fecha` ISO y `tags`. Añadir `actualizado` al revisar una nota; no inventar fechas de evidencia histórica. Distinguir propuesta, vigente, sustituido y archivado. QA es un resultado fechado, no una garantía actual.

Los enlaces operativos incluyen la ruta completa desde la bóveda, por ejemplo `GeboArt.Dev/Proyectos/Nombre/Inicio`, con alias legible. No enlazar carpetas como notas. Sustituir marcadores de plantillas antes de crear enlaces.

## Ciclo de vida

1. Crear Inicio y Pendientes con contexto confirmado y repositorios conocidos.
2. Copiar la plantilla y crear solo la carpeta necesaria.
3. Enlazar notas desde Inicio y el proyecto desde el índice profesional.
4. Registrar hechos, evidencia, próximos pasos y dudas en Contexto; no copiar conversaciones ni secretos.
5. Una nota sustituida enlaza su sucesora. Mover a Archivo solo con motivo, fecha, mapa y actualización de enlaces.

Una regla compartida pertenece al área global; una decisión de negocio particular pertenece a su proyecto. Los índices enlazan la fuente, no copian su contenido.

[[GeboArt.Dev/Inicio|GeboArt.Dev]]
