---
tipo: decision
ambito: compartido
estado: vigente
fecha: 2026-10-28
tags: [geboart-dev, decision, semver]
---

# Decisión: versionado semántico global

Por instrucción y aclaración del dueño del 2026-10-28, **todos los proyectos deben aplicar SemVer y documentar su versionamiento en el README de cada proyecto**, incluido EquipoDev-Memoria. La versión identifica el proyecto. Referencia normativa: [SemVer 2.0.0](https://semver.org/lang/es/).

## Norma

Declarar el contrato público del proyecto y usar `MAYOR.MENOR.PARCHE`, con enteros no negativos sin ceros iniciales. Para contratos estables: MAYOR ante cambios incompatibles; MENOR ante funcionalidad compatible o deprecaciones; PARCHE ante correcciones compatibles. Reiniciar los componentes inferiores al incrementar uno superior. Clasificar el impacto sobre el proyecto, no por la cantidad de ediciones del README.

No modificar versiones publicadas. `0.y.z` indica desarrollo inicial; `1.0.0` establece el contrato estable. Los prelanzamientos como `1.1.0-rc.1` preceden a la versión final; los metadatos como `+build.42` no alteran la precedencia. Validar formato y orden conforme a la especificación oficial.

## Aplicación obligatoria

- Documentar en el README de cada proyecto su versión actual, la política SemVer, el contrato público de referencia y la fuente canónica de versión. Distinguir versiones publicadas de versiones en preparación.
- Respetar la fuente canónica existente (por ejemplo, manifiesto o archivo `VERSION`) y mantener sincronizada la versión mostrada en el README. Si el proyecto carece de ella, puede establecerse el propio README como fuente canónica; no es obligatorio crear archivos adicionales.
- Incluir en el README un historial breve de versiones con fecha y cambios, o enlazar el historial detallado existente. Conservar la numeración previa; no reiniciarla al adoptar esta norma.
- Antes de cada entrega del proyecto, clasificar el impacto, actualizar la versión donde corresponda y documentarla en el README. Una corrección editorial del README no exige por sí sola una nueva versión del proyecto.
- Como convención local durante `0.y.z`, incrementar MENOR por incompatibilidades o nuevas capacidades y PARCHE por correcciones compatibles; describir las rupturas explícitamente.
- Commits, tags, push y publicaciones siguen requiriendo autorización del dueño. La adopción de esta norma no los autoriza.

## EquipoDev-Memoria

El README de la raíz es la fuente canónica de la versión del proyecto y contiene su historial. Se adopta `0.1.0` como línea base local inicial de EquipoDev-Memoria, todavía no publicada. Su contrato público comprende los puntos de entrada de agentes, la guía común, las rutas de navegación, los metadatos requeridos y los comandos documentados de sus herramientas. La versión no identifica las versiones de los otros proyectos cuyas notas se conservan aquí.

## Evidencia y alcance

Especificación oficial consultada el 2026-10-28. La norma está vigente para todos los proyectos; su aplicación en repositorios externos debe verificarse individualmente. Esta decisión no acredita esas comprobaciones ni una publicación. La aclaración final del dueño sustituye la interpretación anterior de versionar el README como documento independiente.

[[Proyectos|Índice profesional]]
