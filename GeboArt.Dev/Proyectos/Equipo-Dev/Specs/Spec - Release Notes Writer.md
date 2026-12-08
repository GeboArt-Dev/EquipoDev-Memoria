---
tipo: spec
proyecto: "Equipo-Dev"
estado: aprobada
aprobada: 2026-12-07
fecha: 2026-12-07
tags: [equipo-dev, spec]
---

# Spec - Release Notes Writer

[[Proyectos/Equipo-Dev/Inicio]] · Relacionado: [[Proyectos/Equipo-Dev/Specs/Spec - Firma del instalador v0-9-1|Spec - Firma del instalador v0-9-1]] · [[Decisión - versionado semántico global]] · [[Decisión - idioma español]]

> Confidencialidad: esta spec usa solo identificadores ficticios (`OrderController`, `SP_Ejemplo`, `CN_Ejemplo`, `SQL_00_Ejemplo`, "Proyecto X", "Proyecto Y"). Los identificadores reales de proyectos de clientes no se escriben aquí, ni en el repositorio de ningún cliente, ni en el repositorio público de Equipo-Dev (D4).

## Diagnóstico

Las notas de versión que produce el equipo hablan el idioma del desarrollador, no el del usuario final. Además, el equipo no distingue para qué audiencia escribe, ni aquí ni en los proyectos de clientes donde trabaja.

- [Seguro] Equipo-Dev se distribuye como plugin o harness para seis plataformas: claude-code, codex, antigravity, copilot, cursor y vscode-agent. Sus skills (`dev`, `dev-rules`, `devfix`, `feature`, `dev-report`, `memoria-setup`, `team-reset`) se aplican en cualquier proyecto donde esté instalado. Ninguna regula cómo se redacta para el usuario final ni distingue audiencias.
- [Seguro] `dev-rules` obliga a que toda la documentación de cualquier proyecto viva en `<vault>/GeboArt.Dev/Proyectos/<proyecto>/` y nunca en el repo. También prohíbe hacer commit, push o despliegues sin autorización del dueño.
- [Seguro] Repos piloto: el workflow de Equipo-Dev arma el cuerpo del release a partir de su `CHANGELOG.md` técnico en inglés y añade un bloque fijo de integridad que menciona GitHub. El workflow de TÊTE 360 usa `generate_release_notes: true`, que genera texto con títulos de Pull Request y enlaces de comparación de commits.
- [Probable] Los proyectos de cliente no siguen un convenio común. Algunos no tienen CHANGELOG, otros lo tienen en un formato propio, publican en GitHub, en GitLab o en ninguna plataforma, y comunican novedades por canales fuera del repo.
- [Seguro] El dueño confirmó que los identificadores de sus ejemplos originales son de proyectos reales (D4).

## 1. Objetivo

En **cualquier proyecto donde trabajen Equipo-Dev o TÊTE 360**, propio o de cliente, el equipo debe:

- Distinguir siempre si escribe para una audiencia técnica o para un usuario final no técnico.
- Traducir cada cambio para el usuario final así: **cambio técnico → impacto funcional → beneficio percibido**, con un formato verificable.
- Respetar los convenios del proyecto destino y no imponer cambios en su repositorio.

Se benefician los usuarios finales de cada proyecto, los clientes y el dueño (por la imagen de marca) y los desarrolladores, que conservan su historial técnico. Los repos de Equipo-Dev y TÊTE 360 son el primer piloto (dogfooding).

## Decisiones del dueño (2026-12-07)

Aprobación: el dueño aprobó esta spec el 2026-12-07 ("Sí, apruebo").

| Id | Decisión | Efecto en la spec |
|---|---|---|
| D1 | Nuevo requisito Must: "Quiero que el equipo tenga la capacidad de saber cuándo es una nota técnica y cuándo es una nota para el usuario final no técnico." | Historia H0. |
| D2 (era P4) | Si la nota de usuario falta o no pasa el validador, **se bloquea la publicación del release**. | H5. D8 precisa su alcance por tipo de proyecto. |
| D3 (era P3) | El bloque de integridad de Equipo-Dev se mantiene como **pie técnico separado al final del release, exento del validador**. | H3 y H5. |
| D4 (era P12) | Los identificadores de los ejemplos originales **son reales**: se eliminan y se sustituyen por ficticios. La lista privada de términos prohibidos por proyecto (H6) pasa a **Must**. | Toda la spec y H6. |
| D5 (era P2) | **Se omiten las secciones vacías** de la nota de usuario. Una sección vacía presente en la nota es una infracción. | H2 y H3. |
| D6 | **Ajuste de alcance.** La regla y `/release-notes` aplican a cualquier proyecto, propio o de cliente, donde trabajen Equipo-Dev o TÊTE 360, no solo a sus propios repos. Equipo-Dev y TÊTE 360 son el primer piloto. Texto literal del dueño: "Estas nuevas instrucciones también deben ser de cara a proyectos en los que el equipo dev esté trabajando. No es solo para uso interno del proyecto, sino también de proyectos en los que tete360 o equipo-dev estén ejecutando." | H9 (distribución con el plugin) y H10 (adaptación al proyecto destino). H6 y H8 se guardan en el vault de cada proyecto. H8 sube a Should. |
| D7 (era P1) | **Se aplica el modelo A a todos los proyectos.** La nota técnica va al CHANGELOG que ya tenga el proyecto y respeta su formato; si no tiene, va al vault. La nota de usuario va al destino configurado; si no hay destino, va al chat y al vault. En el piloto, el release lleva la nota de usuario, el pie técnico (D3) y un enlace al CHANGELOG. TÊTE 360 deja de usar las notas autogeneradas. | H5, H10 y la tabla de valores por defecto. Se descartan las opciones B y C. |
| D8 (era P4) | **Alcance del bloqueo.** Es obligatorio en Equipo-Dev y TÊTE 360. En los proyectos de cliente es opcional y viene desactivado; solo lo activa el dueño, proyecto a proyecto, sin necesitar el visto bueno del cliente. El equipo nunca entrega una nota inválida, en ningún proyecto. | H5, H10 y la tabla de valores por defecto. |

## Dos audiencias, dos reglas

| Aspecto | Nota técnica | Nota para usuario final |
|---|---|---|
| Lector | Desarrolladores, mantenedores, auditoría | Usuario final no técnico del proyecto destino |
| Destino (D7) | El CHANGELOG técnico del proyecto, si existe; si no, el vault | El destino configurado (texto del release en GitHub o GitLab, archivo de novedades o comunicado); si no hay, el chat y el vault |
| Formato | El formato del CHANGELOG existente en el proyecto. Si no hay ninguno, Keep a Changelog | `Versión X.Y.Z` más las categorías `✅ Corregido`, `✨ Mejorado`, `🆕 Nuevo`, `⚡ Optimizado`, en ese orden |
| Vocabulario | Permite clases, métodos, endpoints, commits, PR y excepciones | Prohíbe los identificadores técnicos, los términos GitHub, Pull Request, Commit y Patch, y los términos privados del proyecto (H6) |
| Validador editorial (H3) | No se aplica | Obligatorio siempre. El bloqueo en CI depende del proyecto (D8) |

### Regla editorial para usuario final (lo que pidió el dueño, sin interpretar)

| Regla | Valor |
|---|---|
| Traducción | Cambio técnico → impacto funcional → beneficio para el usuario |
| Categorías permitidas y orden | `✅ Corregido`, `✨ Mejorado`, `🆕 Nuevo`, `⚡ Optimizado` |
| Prohibido | Nombres de clases, tablas, endpoints, controladores y métodos; stack traces; excepciones; los términos GitHub, Pull Request, Commit y Patch |
| Longitud | Cada punto ocupa 1 o 2 líneas, con un máximo de 120 caracteres por línea |
| Encabezado | `Versión X.Y.Z`; las secciones vacías se omiten (D5) |
| Tono | Confianza, profesionalidad, evolución constante y orientación al usuario. Nunca debe sonar a informe técnico, commit ni conversación interna |
| Pregunta de control por punto | "¿Un usuario final entendería este mensaje y percibiría valor?" Si la respuesta es no, se reescribe |

Ejemplos de referencia (ficticios):
- "Se corrigió NullReferenceException en OrderController" → "Mayor estabilidad al procesar pedidos".
- "Se actualizó el método de validación del formulario" → "Validación de información más confiable durante el registro".

## Comportamiento por defecto en un proyecto destino sin configuración (aprobado, D7 y D8)

| Aspecto | Valor por defecto |
|---|---|
| Configuración del proyecto | Se guarda en el vault: `<vault>/GeboArt.Dev/Proyectos/<Proyecto>/`. Nunca en el repo del cliente. |
| CHANGELOG técnico | Si existe, se detecta y se respeta su formato. Si no existe, no se crea en el repo sin la aprobación del dueño. La nota técnica se guarda en el vault y se entrega en el chat. |
| Nota de usuario | Se entrega en el chat y se guarda en el vault del proyecto (H8). No se publica en ninguna plataforma sin la autorización del dueño. |
| Lista privada de términos | Si no existe, solo se aplican las reglas base. |
| Bloqueo de publicación en CI | Desactivado en proyectos de cliente; solo el dueño lo activa, proyecto a proyecto. En todos los casos, el equipo nunca entrega una nota de usuario inválida (D8). |
| Idioma de la nota de usuario | Español, salvo configuración del proyecto (ver delegadas). |

## 2. Historias de usuario, 3. Criterios de aceptación y 4. Prioridad

### H0. Distinguir la audiencia: nota técnica o nota para usuario final (Must)

Como **dueño**, quiero que el equipo sepa cuándo una nota es técnica y cuándo es para un usuario final no técnico, para que cada audiencia reciba el contenido y las reglas que le corresponden.

```gherkin
Escenario: Audiencia indicada explícitamente como técnica
  Dado una entrada de cambios que menciona "OrderController" y un hash de commit
  Cuando ejecuto "/release-notes --audiencia tecnica"
  Entonces la nota sigue el formato técnico del proyecto destino
  Y puede conservar "OrderController" y la referencia al commit
  Y no se le aplica el validador editorial de usuario final

Escenario: Audiencia indicada explícitamente como usuario final
  Dado la misma entrada
  Cuando ejecuto "/release-notes --audiencia usuario"
  Entonces la nota usa la cabecera "Versión X.Y.Z" y solo las 4 categorías permitidas
  Y no contiene "OrderController" ni referencias a commits
  Y pasa el validador de H3 con 0 infracciones

Escenario: Audiencia inferida por un destino técnico
  Dado que el destino es el CHANGELOG técnico del proyecto
  Y que no se indicó audiencia
  Cuando el equipo redacta la nota
  Entonces la audiencia aplicada es "técnica"
  Y la salida informa la audiencia y el motivo de la inferencia

Escenario: Audiencia inferida por un destino de usuario final
  Dado que el destino es el texto del release, un comunicado de despliegue o una sección de novedades
  Y que no se indicó audiencia
  Cuando el equipo redacta la nota
  Entonces la audiencia aplicada es "usuario final"
  Y la salida informa la audiencia y el motivo de la inferencia

Escenario: La indicación explícita prevalece sobre la inferencia
  Dado que el destino es el CHANGELOG técnico
  Y que se indicó "--audiencia usuario"
  Cuando el equipo redacta la nota
  Entonces se aplica "usuario final"
  Y la salida advierte que la audiencia no coincide con el destino habitual

Escenario: Audiencia ambigua sin indicación, en modo supervisado
  Dado que no se indicó audiencia y el destino no permite inferirla
  Cuando ejecuto "/release-notes"
  Entonces no se genera ninguna nota
  Y el comando pregunta "¿técnica o usuario final?"

Escenario: Audiencia ambigua sin indicación, en modo continuo
  Dado que no se indicó audiencia ni destino inferible
  Y que el flujo corre con "--no-pause" o "--auto-approve"
  Cuando se genera la nota
  Entonces se aplica "usuario final" (la más restrictiva)
  Y la salida deja constancia del supuesto adoptado

Escenario: Valor de audiencia no válido
  Dado que ejecuto "/release-notes --audiencia marketing"
  Cuando se procesa el comando
  Entonces no se genera ninguna nota
  Y el mensaje indica que los valores aceptados son "tecnica" y "usuario"

Escenario: Nota de usuario con jerga técnica
  Dado una nota de "usuario final" con el punto "- Se refactorizó SP_Ejemplo para corregir el commit anterior"
  Cuando la valido
  Entonces el resultado es "inválida"
  Y se reportan las infracciones "identificador técnico" (SP_Ejemplo) y "término prohibido" (commit)
  Y el equipo no la entrega como nota final

Escenario: Una misma versión con ambas notas
  Dado una versión "1.4.0" que se publica
  Cuando el equipo prepara las notas
  Entonces existen una nota técnica y una nota de usuario final de la versión 1.4.0
  Y cada una cumple las reglas de su audiencia
```

### H1. Regla editorial obligatoria para cualquier agente, en cualquier proyecto (Must)

Como **dueño**, quiero que cualquier agente de Equipo-Dev o TÊTE 360 que redacte notas de versión, changelogs para usuarios, comunicados de despliegue o novedades aplique la regla editorial en el proyecto donde trabaje, para que toda comunicación externa transmita beneficio y no implementación.

```gherkin
Escenario: La regla aplica a cualquier agente en cualquier proyecto
  Dado que un agente de Equipo-Dev o TÊTE 360 trabaja en el Proyecto X (propio o de cliente)
  Y que recibe la tarea de redactar para la audiencia "usuario final"
  Cuando produce el texto
  Entonces usa solo las 4 categorías permitidas, en orden
  Y ningún punto contiene términos prohibidos de la lista base ni de la lista privada del Proyecto X
  Y cada punto describe un beneficio para el usuario

Escenario: La regla no se aplica a artefactos técnicos
  Dado que un agente redacta un CHANGELOG técnico, un ADR, un informe QA o un Fix
  Cuando produce el texto
  Entonces la regla editorial de usuario final no se le exige

Escenario: Traducción de un cambio técnico con excepción
  Dado el cambio "Se corrigió NullReferenceException en OrderController"
  Cuando el agente lo redacta para usuario final
  Entonces el punto aparece en "✅ Corregido"
  Y no contiene "NullReferenceException" ni "OrderController"
  Y expresa un beneficio equivalente a "Mayor estabilidad al procesar pedidos"

Escenario: Reescritura por la pregunta de control
  Dado un punto que no pasa "¿Un usuario final entendería este mensaje y percibiría valor?"
  Cuando el agente revisa su borrador
  Entonces reescribe el punto antes de entregarlo
  Y ningún punto entregado se limita a describir la acción técnica sin su efecto para el usuario
```

### H2. Comando `/release-notes` a partir de entrada libre (Must)

Como **dueño o desarrollador**, quiero ejecutar `/release-notes` pasándole commits, historias de usuario o tickets de un proyecto, para obtener la nota de la audiencia elegida sin redactarla a mano.

```gherkin
Escenario: Generación de nota de usuario a partir de commits
  Dado 5 mensajes de commit: 2 correcciones, 1 mejora y 2 funcionalidades nuevas
  Y la versión objetivo "1.4.0"
  Cuando ejecuto "/release-notes --audiencia usuario" con esa entrada
  Entonces la salida empieza con "Versión 1.4.0"
  Y contiene "✅ Corregido", "✨ Mejorado" y "🆕 Nuevo", en ese orden
  Y no contiene "⚡ Optimizado" (las secciones vacías se omiten, D5)
  Y pasa el validador de H3 sin infracciones

Escenario: Generación a partir de historias de usuario o tickets
  Dado historias con el formato "Como <rol>, quiero <acción>, para <beneficio>"
  Cuando ejecuto "/release-notes --audiencia usuario"
  Entonces cada historia con valor para el usuario produce como máximo un punto
  Y la nota no contiene identificadores de ticket (P7, delegada)

Escenario: Entrada vacía
  Dado que ejecuto "/release-notes" sin commits, historias, tickets ni rango de versiones
  Cuando se procesa el comando
  Entonces no se genera ninguna nota
  Y el mensaje indica qué tipos de entrada acepta el comando

Escenario: Entrada sin cambios con valor para el usuario
  Dado una entrada formada solo por cambios internos (tests, CI, refactor sin efecto visible)
  Cuando ejecuto "/release-notes --audiencia usuario"
  Entonces no se genera una nota con todas las secciones vacías
  Y se informa que no hay cambios comunicables (P5, delegada)

Escenario: Falta la versión objetivo
  Dado una entrada válida sin número de versión
  Cuando ejecuto "/release-notes"
  Entonces el comando pide la versión o la toma de la fuente canónica del proyecto (P8, delegada)
  Y no emite una cabecera sin número de versión

Escenario: Trazabilidad de lo descartado
  Dado 8 elementos de entrada, 3 de ellos sin valor para el usuario
  Cuando ejecuto "/release-notes --audiencia usuario"
  Entonces junto a la nota, y fuera de ella, se lista qué elementos se descartaron y por qué
```

### H3. Validador determinista de la nota de usuario final (Must)

Como **dueño**, quiero un validador automático que revise la nota de usuario antes de entregarla o publicarla, para no depender del criterio del agente en las reglas que se pueden medir.

```gherkin
Escenario: Nota válida
  Dado una nota con "Versión 2.0.0" y las secciones "✅ Corregido" y "🆕 Nuevo", con un punto de menos de 120 caracteres cada una
  Cuando la valido
  Entonces el resultado es "válida" con 0 infracciones

Escenario: Término prohibido
  Dado el punto "- Se aplicó un patch al formulario de registro"
  Cuando valido la nota
  Entonces el resultado es "inválida"
  Y la infracción indica el número de línea, la regla "término prohibido" y el fragmento "patch"
  Y la detección no distingue mayúsculas de minúsculas

Escenario: Términos prohibidos de la lista base
  Dado una nota que contiene "GitHub", "Pull Request", "Commit" o "Patch"
  Cuando la valido
  Entonces se reporta una infracción "término prohibido" por cada aparición

Escenario: Identificador técnico
  Dado un punto con "NullReferenceException", "OrderController", "SP_Ejemplo", "SQL_00_Ejemplo", "/api/orders" o "validate()"
  Cuando valido la nota
  Entonces se reporta una infracción "identificador técnico" con su número de línea y el fragmento detectado

Escenario: Stack trace
  Dado la línea "at Orders.Process (OrderService.cs:42)"
  Cuando valido la nota
  Entonces se reporta una infracción "stack trace"

Escenario: Línea de más de 120 caracteres
  Dado un punto cuya línea mide 121 caracteres
  Cuando valido la nota
  Entonces se reporta una infracción "longitud" con el número de línea y la longitud medida 121
  Y una línea de exactamente 120 caracteres no genera infracción

Escenario: Punto de más de 2 líneas
  Dado un punto que ocupa 3 líneas
  Cuando valido la nota
  Entonces se reporta una infracción "punto demasiado largo"

Escenario: Categoría no permitida
  Dado una sección "🔒 Seguridad" o "Added"
  Cuando valido la nota
  Entonces se reporta una infracción "categoría no permitida" que nombra la sección

Escenario: Categorías fuera de orden
  Dado "🆕 Nuevo" antes que "✅ Corregido"
  Cuando valido la nota
  Entonces se reporta una infracción "orden de categorías"

Escenario: Sección vacía presente (D5)
  Dado la sección "⚡ Optimizado" sin viñetas
  Cuando valido la nota
  Entonces se reporta una infracción "sección vacía"

Escenario: Cabecera de versión inválida
  Dado una nota que empieza con "Release v1.2" o que no tiene cabecera
  Cuando la valido
  Entonces se reporta una infracción "cabecera de versión"

Escenario: Nota vacía
  Dado un texto vacío, o con la cabecera y ninguna sección
  Cuando lo valido
  Entonces el resultado es "inválida" con la infracción "nota sin contenido"

Escenario: Pie técnico de integridad exento (D3)
  Dado un texto de release formado por la nota de usuario seguida de un pie técnico delimitado como bloque separado
  Cuando valido el texto
  Entonces solo se evalúa la nota de usuario
  Y "GitHub", huellas o SHA256 dentro del pie técnico no generan infracciones

Escenario: Término técnico fuera del pie técnico
  Dado un término técnico fuera del bloque delimitado del pie técnico
  Cuando valido el texto
  Entonces ese término sí genera infracción

Escenario: Resultado determinista y legible por automatización
  Dada la misma nota validada 2 veces
  Cuando comparo los resultados
  Entonces ambos son idénticos
  Y una nota inválida produce un resultado de fallo que una automatización puede detectar

Escenario: Cobertura de pruebas del validador
  Dado el conjunto de reglas del validador
  Cuando se ejecuta la suite de pruebas de Equipo-Dev
  Entonces cada regla tiene al menos 1 caso que pasa y 1 que falla
  Y la suite entera está en verde
```

### H4. Generación a partir de un rango de versiones (Should)

Como **dueño**, quiero ejecutar `/release-notes` con un rango de versiones del proyecto destino, para que la nota se arme sin copiar los cambios a mano.

```gherkin
Escenario: Rango válido
  Dado un proyecto con las versiones "0.9.0" y "0.10.0" registradas
  Cuando ejecuto "/release-notes --audiencia usuario" con el rango "0.9.0..0.10.0"
  Entonces la nota se genera con la cabecera "Versión 0.10.0"
  Y solo incluye cambios posteriores a 0.9.0 y hasta 0.10.0 inclusive

Escenario: Rango inexistente o invertido
  Dado que "7.0.0" no existe, o que el rango está invertido ("0.10.0..0.9.0")
  Cuando ejecuto "/release-notes" con ese rango
  Entonces no se genera ninguna nota
  Y el mensaje indica qué versión falta o que el rango está invertido
```

### H5. Publicación en los repos piloto: Equipo-Dev y TÊTE 360 (Must; D2, D3, D7 y D8)

Como **dueño**, quiero que los releases de Equipo-Dev y TÊTE 360 usen la nota de usuario validada y conserven el CHANGELOG técnico, para probar la regla en casa antes de llevarla a los clientes.

```gherkin
Escenario: Coexistencia de ambas notas en el piloto (D7)
  Dado que se publica una versión nueva de Equipo-Dev o TÊTE 360
  Cuando se prepara el release
  Entonces CHANGELOG.md conserva su entrada Keep a Changelog con el resumen comercial, metodológico y técnico
  Y el cuerpo principal del release es la nota de usuario final de esa versión
  Y el release incluye un enlace al historial técnico de esa versión

Escenario: Pie técnico de integridad en Equipo-Dev (D3)
  Dado un release de Equipo-Dev
  Cuando se compone su texto
  Entonces el bloque de integridad y procedencia aparece al final, separado de la nota de usuario
  Y el validador no lo evalúa

Escenario: Falta la nota de usuario en el piloto (D2, D8)
  Dado un incremento de versión de Equipo-Dev o TÊTE 360 sin nota de usuario final
  Cuando se intenta publicar el release
  Entonces la publicación se bloquea y no se crea el release
  Y el motivo indica que falta la nota de usuario de esa versión

Escenario: Nota de usuario inválida en el piloto (D2, D8)
  Dado una nota de usuario con al menos 1 infracción del validador
  Cuando se intenta publicar el release de Equipo-Dev o TÊTE 360
  Entonces la publicación se bloquea y no se crea el release
  Y el motivo lista las infracciones con su número de línea

Escenario: Sin notas autogeneradas en TÊTE 360 (D7)
  Dado un release de TÊTE 360 publicado después de la adopción
  Cuando un usuario abre la página del release
  Entonces el texto no contiene títulos de Pull Request, autores ni enlaces de comparación de commits generados automáticamente
```

### H6. Lista privada de términos prohibidos por proyecto, guardada en el vault (Must, D4 y D6)

Como **dueño**, quiero declarar los identificadores prohibidos de cada proyecto (tablas, procedimientos, módulos internos) en la carpeta de ese proyecto en el vault, para proteger la confidencialidad de cada cliente sin tocar su repositorio ni el repositorio público de Equipo-Dev.

```gherkin
Escenario: Término privado del proyecto
  Dado que el Proyecto X declara "CN_Ejemplo" como término prohibido en su carpeta del vault "<vault>/GeboArt.Dev/Proyectos/Proyecto X/"
  Cuando valido una nota de usuario del Proyecto X que contiene "CN_Ejemplo"
  Entonces se reporta una infracción "término prohibido"

Escenario: Aislamiento entre proyectos
  Dado que el Proyecto X declara un término propio
  Cuando valido una nota del Proyecto Y
  Entonces ese término no se aplica al Proyecto Y

Escenario: La lista privada nunca sale del vault
  Dado un proyecto con lista privada de términos
  Cuando el equipo trabaja en ese proyecto, o se compila, empaqueta o publica Equipo-Dev
  Entonces la lista no aparece en el repo del cliente, en el repo de Equipo-Dev ni en ningún artefacto publicado
  Y el reporte de una infracción muestra el fragmento infractor solo a quien ejecuta la validación

Escenario: Repositorio público sin identificadores reales
  Dado el contenido publicado de Equipo-Dev (reglas, skills, tests, ejemplos)
  Cuando se busca cualquier identificador de proyectos reales de clientes
  Entonces hay 0 coincidencias

Escenario: Lista privada ausente
  Dado un proyecto sin lista privada
  Cuando valido una nota de ese proyecto
  Entonces se aplican solo las reglas base
  Y la validación no falla por la ausencia de la lista

Escenario: Vault no disponible
  Dado que el vault no responde
  Cuando ejecuto "/release-notes" para un proyecto
  Entonces se avisa al dueño de que la lista privada no pudo consultarse
  Y la nota no se entrega como final hasta resolverlo
  Y no se escribe ninguna lista ni documentación en el repo

Escenario: Excepciones permitidas
  Dado un nombre de producto o marca con formato parecido a código (P6, delegada)
  Y que el proyecto lo declara como permitido en su carpeta del vault
  Cuando valido una nota que lo contiene
  Entonces no se reporta infracción por ese término
```

### H7. Disponibilidad en todas las plataformas de Equipo-Dev (Should)

Como **usuario de Equipo-Dev**, quiero que `/release-notes`, la distinción de audiencias y la regla editorial estén disponibles en cada plataforma soportada, para obtener el mismo resultado sea cual sea mi asistente.

```gherkin
Escenario: Comando presente en cada plataforma
  Dado una compilación de Equipo-Dev para claude-code, codex, antigravity, copilot, cursor y vscode-agent
  Cuando reviso los artefactos generados de cada plataforma
  Entonces las 6 incluyen "/release-notes" o su equivalente nativo, con la opción de audiencia
  Y las 6 incluyen la regla editorial y la regla de audiencias

Escenario: Sugerencia de uso
  Dado el listado de prompts sugeridos del plugin
  Cuando lo consulto
  Entonces incluye al menos un ejemplo de "/release-notes"
```

### H8. Persistencia de la nota en el vault del proyecto destino (Should, sube desde Could por D6)

Como **dueño**, quiero que cada nota generada quede en la carpeta del proyecto destino en el vault, con su versión, su audiencia y sus fuentes, para auditar qué se comunicó a cada cliente y tener un destino por defecto cuando el proyecto no publica releases.

Sube a Should porque, [Probable], en un proyecto de cliente sin configuración el vault es el único destino persistente que no toca el repo (D7). Si H8 no se implementa en esta iteración, la nota por defecto solo se entrega en el chat.

```gherkin
Escenario: Nota guardada en el proyecto destino
  Dado una nota válida de la versión "1.4.0", audiencia "usuario final", del Proyecto X
  Cuando termina "/release-notes"
  Entonces existe la nota en "<vault>/GeboArt.Dev/Proyectos/Proyecto X/", con un nombre único que no contiene puntos
  Y registra la audiencia y qué elementos de entrada originaron cada punto
  Y queda enlazada desde el índice del Proyecto X

Escenario: Proyecto destino sin carpeta en el vault
  Dado que el Proyecto X no tiene carpeta en el vault
  Cuando termina "/release-notes"
  Entonces se crea la carpeta del proyecto con su índice, según la regla de memoria del equipo
  Y se avisa al dueño

Escenario: Nada en el repo del cliente
  Dado una nota generada para un proyecto de cliente sin destino configurado
  Cuando termina "/release-notes"
  Entonces no se ha creado ni modificado ningún archivo en el repo del cliente
```

### H9. Distribución con el plugin: cualquier proyecto hereda la regla sin tocar su repo (Must, D6)

Como **dueño**, quiero que la regla editorial, la distinción de audiencias y `/release-notes` se distribuyan con el plugin o harness de Equipo-Dev y TÊTE 360, para que cualquier proyecto donde se instale el equipo los herede sin modificar su repositorio.

```gherkin
Escenario: Herencia en un proyecto nuevo
  Dado un proyecto de cliente donde se acaba de instalar Equipo-Dev
  Y que su repo no contiene ninguna regla de notas de versión
  Cuando un agente del equipo redacta novedades para usuarios de ese proyecto
  Entonces aplica la regla editorial y la distinción de audiencias
  Y no fue necesario añadir archivos al repo del proyecto

Escenario: Aplicación automática sin invocar el comando
  Dado que el equipo cierra una feature en el Proyecto X y debe redactar el comunicado para usuarios
  Cuando el agente produce el texto sin que se haya invocado "/release-notes"
  Entonces el texto cumple igualmente la regla editorial y pasa el validador

Escenario: La regla aplica aunque la sesión sea de otro proyecto
  Dado una sesión abierta en el proyecto TÊTE 360
  Cuando ejecuto "/release-notes" para generar la nota del Proyecto X
  Entonces se aplican la regla editorial, la configuración y la lista privada del Proyecto X, no las de TÊTE 360
  Y la nota se guarda en la carpeta del Proyecto X en el vault
  Y la salida indica explícitamente "Proyecto destino: Proyecto X"

Escenario: Proyecto destino ambiguo
  Dado una sesión de un proyecto distinto al de los cambios
  Y que la petición no indica para qué proyecto es la nota
  Cuando ejecuto "/release-notes"
  Entonces no se genera ninguna nota
  Y el comando pregunta cuál es el proyecto destino

Escenario: Actualización del plugin
  Dado una nueva versión del plugin con cambios en la regla editorial
  Cuando se actualiza el plugin en un proyecto
  Entonces la siguiente nota generada usa la regla actualizada sin cambios en el repo del proyecto
```

### H10. Adaptación a los convenios de cada proyecto destino (Must; D6, D7 y D8)

Como **dueño**, quiero que el equipo detecte o lea de la configuración del proyecto dónde está su CHANGELOG técnico y dónde va la nota de usuario, con valores por defecto si no hay nada, para respetar los convenios de cada cliente sin imponer los nuestros.

```gherkin
Escenario: Proyecto de cliente sin CHANGELOG previo
  Dado el Proyecto X, sin CHANGELOG en su repo
  Cuando ejecuto "/release-notes" para la versión "2.1.0"
  Entonces no se crea un CHANGELOG en el repo sin la aprobación del dueño
  Y la nota técnica y la nota de usuario se guardan en la carpeta del Proyecto X en el vault y se entregan en el chat
  Y la salida informa que el proyecto no tiene CHANGELOG y ofrece crearlo, pendiente de aprobación

Escenario: Proyecto de cliente con CHANGELOG propio en otro formato
  Dado el Proyecto Y, con un CHANGELOG técnico propio que no sigue Keep a Changelog
  Cuando ejecuto "/release-notes --audiencia tecnica"
  Entonces la nota técnica respeta el formato existente del Proyecto Y
  Y no se convierte ni se reescribe el historial existente
  Y la nota de usuario se genera aparte con la regla editorial

Escenario: Proyecto sin configuración
  Dado un proyecto sin configuración de notas de versión en su carpeta del vault
  Cuando ejecuto "/release-notes"
  Entonces se aplican los valores por defecto (nota en el chat y en el vault, nada en el repo, bloqueo en CI desactivado)
  Y la salida lista los valores por defecto aplicados

Escenario: Proyecto con destino configurado
  Dado que el Proyecto X declara en el vault que su nota de usuario va al texto de su release (GitHub o GitLab) o a un archivo de novedades
  Cuando ejecuto "/release-notes"
  Entonces la nota se prepara para ese destino
  Y no se publica, sube ni hace commit sin la autorización explícita del dueño

Escenario: Configuración contradictoria con lo detectado
  Dado que la configuración indica un CHANGELOG en una ruta que no existe en el repo
  Cuando ejecuto "/release-notes"
  Entonces se informa la discrepancia
  Y se aplican los valores por defecto hasta que el dueño la corrija

Escenario: Bloqueo desactivado por defecto en un cliente (D8)
  Dado un proyecto de cliente en el que el dueño no ha activado el bloqueo
  Cuando el equipo trabaja en sus notas de versión
  Entonces no se crea ni modifica ningún workflow de CI en su repo
  Y el validador se ejecuta igualmente
  Y una nota de usuario inválida no se entrega como final

Escenario: El dueño activa el bloqueo en un cliente (D8)
  Dado que el dueño activó el bloqueo de publicación en el Proyecto X
  Cuando se intenta publicar un release del Proyecto X sin nota de usuario válida
  Entonces la publicación se bloquea, igual que en el piloto
  Y la activación no requirió el visto bueno del cliente

Escenario: Activación solo por el dueño (D8)
  Dado que un agente o una petición distinta del dueño intenta activar el bloqueo en un proyecto de cliente
  Cuando se procesa la petición
  Entonces el bloqueo sigue desactivado
  Y se informa que solo el dueño puede activarlo
```

## 5. Fuera de alcance

- Traducir automáticamente la nota a otros idiomas (Won't).
- Distribuir la nota a usuarios finales por correo, redes sociales, dentro de la app o web (Won't). El equipo prepara el texto; el envío no forma parte de esta iteración.
- Publicar en GitHub, GitLab u otra plataforma sin la autorización explícita del dueño (Won't, por la regla de seguridad del equipo).
- Activar el bloqueo en CI de un cliente sin que lo decida el dueño (Won't, D8).
- Convertir o reescribir el CHANGELOG existente de un proyecto, o entradas y releases ya publicados (Won't).
- Aplicar el validador editorial a la nota técnica o al pie técnico de integridad (Won't, D3).
- Cambiar la retención de releases y la firma o atestación de los repos piloto (Won't).
- Evaluar automáticamente el tono o el "valor percibido". El validador solo comprueba reglas medibles (Won't).
- Audiencias distintas de "técnica" y "usuario final" (Won't).
- Elegir la tecnología, el formato de la configuración por proyecto o el diseño del validador y del comando (le corresponde al architect).

## 6. Métrica de éxito

| Indicador | Umbral | Cómo se verifica |
|---|---|---|
| Releases del piloto publicados con nota de usuario inválida o ausente | 0 (bloqueo, D2 y D8) en los 2 releases siguientes de Equipo-Dev y de TÊTE 360 | Validar el texto de cada release publicado |
| Notas de usuario entregadas como finales con infracciones, en cualquier proyecto | 0 | Resultado del validador registrado en cada nota del vault |
| Proyectos de cliente que necesitaron cambios en su repo para tener la regla | 0 | Revisión de los cambios del repo tras instalar el plugin |
| Archivos de lista privada o identificadores de clientes en repos de clientes o en el repo público | 0 | Búsqueda en esos repos |
| Audiencia y proyecto destino determinados correctamente | 100 % de los casos de H0, H9 y H10 cubiertos por tests en verde | Suite de tests |
| Notas de usuario válidas al primer intento, sin edición manual | ≥ 90 % en las primeras 10 ejecuciones, de las que al menos 3 sean en proyectos de cliente | Registro del validador |
| Cobertura de reglas del validador | 100 % de reglas con ≥ 1 caso que pasa y ≥ 1 que falla | Suite de tests |
| Comprensión por usuarios no técnicos | ≥ 4 de 5 lectores entienden cada punto y le ven valor (propuesta, P10) | Prueba con 5 lectores sobre la primera nota real de un proyecto de cliente |
| Plataformas con el comando disponible | 6 de 6 | Inspección de los artefactos compilados |

## 7. Preguntas abiertas

No hay decisiones de negocio pendientes que bloqueen el ADR: P1 quedó resuelta por D7 y P4 por D8.

### Delegadas al architect (criterio conservador, a revisar por el dueño en el ADR)

El architect adopta en cada caso la opción más conservadora y la deja explícita en el ADR para que el dueño la revise.

- **P5. Cambios sin valor para el usuario:** ¿se descartan siempre? Si una versión solo tiene cambios internos, ¿se publica una nota genérica o se bloquea?
- **P6. Excepciones de marca con formato de código:** ¿se permiten? ¿Se mantienen por proyecto en el vault?
- **P7. Identificadores de ticket** ("#123", "PROJ-45"): ¿están prohibidos en la nota de usuario de todos los proyectos?
- **P8. Versión:** si falta, ¿se toma de la fuente canónica del proyecto? ¿Se aceptan prelanzamientos?
- **P9. Idioma:** ¿español por defecto, con la posibilidad de configurar otro por proyecto de cliente? ¿Equipo-Dev necesita la nota también en inglés?
- **P10. Conteo de 120 caracteres:** ¿línea completa con la viñeta y cada emoji como 1? ¿Se acepta la prueba con 5 lectores como métrica?
- **P11. Agentes de marketing:** ¿la regla obliga también a `copywriter` y `content-creator` de TÊTE 360 cuando redactan novedades de producto para un cliente?
- **P13. Carpeta de TÊTE 360:** los cambios de workflow y CHANGELOG de TÊTE 360 no tienen carpeta de proyecto en el vault. ¿Se crea una o se documentan aquí?
- **P14. Categorías:** ¿las categorías y sus emojis son fijos en todos los proyectos, o un cliente puede pedir otros nombres manteniendo el orden?

Spec aprobada por el dueño el 2026-12-07.
