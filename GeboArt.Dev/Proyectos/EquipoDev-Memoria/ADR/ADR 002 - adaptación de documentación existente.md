---
tipo: adr
proyecto: EquipoDev-Memoria
estado: aceptado para implementación
fecha: 2026-10-26
tags: [equipodev-memoria, adr, migracion]
---

# ADR 002 - adaptación de documentación existente

Se migra físicamente la documentación de los cuatro proyectos a las categorías canónicas. Este ADR sustituye la decisión de conservar rutas históricas del ADR 001 para el estado futuro; mantiene aquel documento y su evidencia como registro de fase 1.

## Alcance autorizado

La fase 2 de la [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Specs/Spec - estructura escalable de memoria|spec]] corresponde a «Ahora adapta la documentación existente a la nueva estructura». Continúa `--no--approve`, sin commits, modificaciones de clientes externos ni `.obsidian`.

## Mapa físico

Las rutas siguientes son relativas a cada proyecto. Se mantienen nombres de archivo salvo colisión o nombre que impida identificar el tipo; cada renombre debe constar en el mapa exhaustivo previo a aplicar.

### AgendyDB

| Origen | Destino |
| --- | --- |
| docs/architecture.md | Arquitectura/architecture.md |
| docs/domain-model.md | Arquitectura/domain-model.md |
| docs/sqlserver-support-matrix.md | Arquitectura/Datos/sqlserver-support-matrix.md |
| docs/execution-safety-policy.md | Operaciones/execution-safety-policy.md |
| docs/roadmap.md | Specs/roadmap.md |

### Equipo-Dev

`docs/specs/*` → `Specs/*`; `docs/adr/*` → `ADR/*`; `docs/qa/*` → `QA/*`. Conservar los identificadores ADR y nombres actuales para no alterar referencias semánticas.

### Kelor Original Clothing

| Origen | Destino y criterio |
| --- | --- |
| Aprendizaje/* | Aprendizajes/* |
| Backend/Plan backend.md | Specs/Backend/Plan backend.md |
| Frontend/Plan frontend*.md | Specs/Frontend/ (mismo nombre) |
| Frontend/Wiki frontend - Desarrollo.md | Arquitectura/Frontend/ (mismo nombre) |
| Frontend/Wiki frontend - Instalacion.md, Despliegue.md, Mantenimiento.md, Uso.md | Operaciones/Frontend/ (mismo nombre) |
| Frontend/Wiki frontend - Home.md | Contexto/Frontend/ (índice histórico; actualizar sus enlaces) |
| DataBaseMs/* | Arquitectura/DataBaseMs/* para diseño; Operaciones/DataBaseMs/* para ejecución de migraciones, administración o CI/CD; determinar por contenido |
| Estado/* | Contexto/* |
| design-system/* | UX/Sistema de diseño/* |
| requirements/docs/requirements.md | Specs/Requisitos/requirements.md |
| requirements/docs/audit.md | QA/Requisitos/audit.md |
| requirements/docs/github-issues-2026-02-18-auth-security.md | Fixes/Seguridad/github-issues-2026-02-18-auth-security.md si describe remediaciones; QA/Seguridad/ si solo registra hallazgos |
| requirements/*.pdf | Recursos/Requisitos/ (mismo nombre) |
| requirements/requirements.legacy.txt | Recursos/Requisitos/requirements.legacy.txt; conservar bytes, no inferir retiro por el nombre |
| workplans/* | Clasificación individual descrita abajo |

Specs, UX, ADR, QA, Fixes, Decisiones ya canónicas se mantienen. No crear una segunda copia de documentos migrados. Mantener documentos distintos aunque se parezcan.

Clasificar cada Markdown de `workplans` por título y contenido, usando nombres como pista: corrección, hotfix o RCA → `Fixes/Planes/`; decisiones explícitas → `Decisiones/`; diseño de interacción → `UX/Planes/`; release, despliegue o runbook → `Operaciones/Entregas/`; mediciones, pruebas o regresiones ejecutadas → `QA/Planes/`; requisitos o plan de implementación de funcionalidad → `Specs/Planes/`; contratos/diseño técnico → `Arquitectura/Planes/`; correspondencia/handover → `Contexto/`. Añadir subcarpeta de módulo solo si es inequívoco (Frontend, Backend, DataBaseMs). Un plan de prueba no es evidencia de prueba ejecutada. Un caso mixto se clasifica por su propósito principal y el mapa registra el motivo; no dejar una carpeta genérica workplans como excepción.

Registros `.log`, resultado Lighthouse `.json`, ZIP y otros binarios de workplans/artifacts van a `Recursos/Evidencias/`, preservando subrutas útiles y bytes. Notas Markdown dentro de artifacts se clasifican por contenido. Ningún artefacto se elimina ni se declara archivado solo por antigüedad. Un archivo realmente inclasificable queda en `Contexto/Por clasificar/` con justificación individual visible, sin aparentar clasificación resuelta.

### Municipalidad En Tus Manos

La versión sigue siendo una dimensión dentro de cada categoría: `<Categoría>/Versión 2/<Área>/<archivo>`. Así todos los proyectos comparten el primer nivel y se conserva el contexto temático.

| Área de origen en Versión 2 | Destino |
| --- | --- |
| 00-Home/* y Dashboard.md de raíz | Contexto/Versión 2/00-Home/* y Contexto/Versión 2/Dashboard.md |
| 01-Vision, 09-Roadmap, 16-Product | Specs/Versión 2/<área>/* |
| 02-Arquitectura, 03-Dominios, 04-Datos, 05-GIS, 06-IA, 10-API, 11-Modelado-DDD, 12-Integraciones, 13-Modulos, 18-Database-Design | Arquitectura/Versión 2/<área>/* |
| 07-Seguridad | Arquitectura/Versión 2/07-Seguridad/*; runbooks operativos, si existen, a Operaciones/Versión 2/Seguridad/ |
| 08-DevOps | Operaciones/Versión 2/08-DevOps/* |
| 14-Engineering, 17-Quality | QA/Versión 2/<área>/* (políticas de calidad, no aprobación actual) |
| 15-AI-Development, 20-AI-Agents | Arquitectura/Versión 2/<área>/* |
| 19-Frontend | UX/Versión 2/19-Frontend/* si es diseño visual; Arquitectura/Versión 2/19-Frontend/* si es arquitectura técnica |
| 21-Standards | Operaciones/Versión 2/21-Standards/* |
| 99-ADR | ADR/Versión 2/* |
| Import-Manifest.ps1, MunicipalidadManifest.txt | Recursos/Importacion/Versión 2/ (bytes intactos, describirlos como artefactos históricos con rutas históricas) |

Las áreas vacías no se replican. Los índices finales agrupan por categorías y versión, enlazando cada documento real. No aplanar los dos Dashboard ni los Inicio distintos.

## Metadatos y contenido

Añadir campos faltantes de notas Markdown: `tipo`, `proyecto`, `estado`, `fecha`, `tags`. Preservar frontmatter existente y valores históricos. Sin fecha documental verificable usar `fecha: null`; sin estado explícito usar `estado: no determinado`. Añadir `adaptado: 2026-10-26` para distinguir la migración de la fecha de origen. El nombre puede aportar fecha solo si inequívoca; la evidencia de extracción se registra. No convertir QA histórico en vigente ni completar aprobaciones.

El cuerpo conserva hechos, títulos, tablas y estados. Solo se permiten cambios de enlaces y navegación necesarios. No cambiar comandos ni rutas de repositorios de código que aparezcan como evidencia histórica. Conservar encabezados y sus anclas; cualquier renombre de archivo conserva alias legible.

## Migración segura y evidencia

1. Capturar una baseline nueva inmediatamente antes de aplicar: rutas relativas y SHA256 de todos los archivos actuales del área, junto al diagnóstico de enlaces. Conservar intacta la evidencia de fase 1 en `Validacion/`, incluidos JSON y script. La copia adicional de recuperación es `C:\Users\geboa\AppData\Local\Temp\equipodev-memoria-pre-adaptacion-20261026-101331.zip`; verificar existencia antes de depender de ella.
2. Materializar un mapa exhaustivo JSON por archivo con origen, destino, hash esperado, clasificación/motivo, transformaciones previstas y hash final. Debe incluir también archivos conservados. Validar destinos absolutos dentro de la bóveda, unicidad sin distinción de mayúsculas, ausencia de colisiones y enlaces calculados antes de escribir.
3. Comprobar nuevamente el hash de cada fuente justo antes de transformar/mover. Si cambió, detener ese archivo, conservar la edición actual y recalcular explícitamente su transformación; nunca copiar encima desde baseline. Verificar también ausencia del destino. Releer la fuente al verificar el movimiento para detectar cambios concurrentes. Usar operaciones por archivo, sin borrado recursivo.
4. Aplicar enlaces mediante el mapa desde toda la bóveda, no solo los archivos movidos. Resolver enlaces relativos desde la ubicación original antes de producir la nueva referencia; preservar alias, fragmentos, embeds y URL encoding. No sustituir cadenas globalmente dentro de bloques de código ni enlaces externos.
5. Los 28 enlaces rotos y tres ambiguos conocidos requieren resolución contextual individual. El diagnóstico incluye falsos positivos del parser: dos expresiones regex en ADR de Kelor y una ruta externa `/d:/...`; corregir el parser con pruebas específicas. Cuatro enlaces cortos del Wiki Home corresponden a las notas reales `Wiki frontend - Instalacion/Uso/Desarrollo/Mantenimiento`. En Municipalidad hay nombres prefijados resolubles, tres referencias ambiguas a Copiloto entre IA y Módulos y notas inexistentes como Context-Map, Aggregates, Domain-Events o Fase-2. Si existe destino inequívoco, corregir; si la nota no existe, conservar el texto y declarar la referencia pendiente sin inventar una nota vacía o elegir un homónimo. Registrar diagnóstico por referencia. Los destinos efectivamente corregidos deben resolver; los pendientes no se disfrazan de éxito.
6. Actualizar Inicio de proyectos, guía de estructura, README y evidencia de fase 2. Los textos históricos ADR001/QA fase1 no se reescriben para simular el estado nuevo; se añade navegación de fase 2 desde el índice actual. Evitar modificar JSON/script de fase1 y sus referencias históricas.
7. Comparar bytes de no-Markdown y archivos solo trasladados. Para Markdown transformados, la comparación debe demostrar que, retirando exclusivamente metadatos añadidos y revirtiendo los reemplazos de enlaces registrados, el contenido original se conserva. No aceptar un manifiesto que meramente declare todas las diferencias permitidas sin comprobarlas.

## Verificación y entrega

QA usa nueva baseline y mapa de fase 2, prueba conservación, ausencia de colisiones, metadatos, enlaces entrantes/salientes y recorrido desde cada Inicio. El validador de fase 2 debe ser un archivo nuevo para no alterar la evidencia de fase 1. Registrar comandos reproducibles, conteos de movimientos, transformaciones, defectos previos corregidos/pendientes y cualquier concurrencia. Reviewer comprueba clasificación representativa de cada proyecto y los grupos heterogéneos de workplans. Sin comprobación visual de Obsidian ni integración real por cliente, declararlas pendientes.

Proyecto: [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|EquipoDev-Memoria]]
