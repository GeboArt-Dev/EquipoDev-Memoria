---
tipo: qa
proyecto: "Equipo-Dev"
fecha: 2026-12-08
veredicto: APROBADO
tags: [equipo-dev, qa]
---

# QA - Release Notes Writer

[[Proyectos/Equipo-Dev/Inicio]] · [[Proyectos/Equipo-Dev/Specs/Spec - Release Notes Writer|Spec - Release Notes Writer]] · [[Proyectos/Equipo-Dev/ADR/ADR 011 - Release Notes Writer|ADR 011 - Release Notes Writer]] · [[Proyectos/Equipo-Dev/Implementacion/Implementacion - Release Notes Writer|Implementacion - Release Notes Writer]]

Sin interfaz gráfica: no aplica la Calidad Visual. Solo identificadores ficticios; los tests usan vaults temporales y nunca escriben en el vault real.

## Ejecución verificada (2026-12-08)

| Repo | Comando | Total | Pasan | Fallan | Omitidos |
|---|---|---|---|---|---|
| Equipo-Dev 0.10.0 | `npm test` | 178 | 171 | 0 | 7 (ya existentes) |
| TÊTE 360 0.12.0 | `npm test` | 208 | 208 | 0 | 0 |
| TÊTE 360 | `npm run security:scan` | OK | | | |

Tests nuevos de QA: 13 en `packages/equipo-dev/tests/release-notes.qa.test.mjs` y 5 en `tests/release-notes.qa.test.mjs`. Para que `npm test` los ejecute se añadió cada archivo a la lista del script `test` de ambos `package.json` (único cambio fuera de `tests/`).

## Tabla de verificación

Leyenda: AUTO = test automático (el del dev o el de QA); CLI = verificado manualmente con el CLI; EST = revisión estática de SKILL.md y reglas (conducta del agente, no automatizable); sin test = FALLA estricta.

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| H0 audiencia explícita técnica | AUTO `audiencia técnica: no aplica el validador`; QA `H0 audiencia técnica conserva identificadores` | OK |
| H0 audiencia explícita usuario | AUTO `escenario H0: jerga técnica...`; QA `H3 término prohibido...` | OK |
| H0 inferida por destino técnico / de usuario | AUTO `inferirAudiencia: explícita prevalece...`; QA `H0 audiencia inválida o ausente` | OK |
| H0 explícita prevalece y avisa | AUTO `inferirAudiencia`; QA (aviso con destino changelog) | OK |
| H0 ambigua supervisado / continuo | AUTO `inferirAudiencia: valor no válido...`; QA (preguntar y supuesto usuario) | OK |
| H0 valor no válido | QA CLI código 2 con mensaje `tecnica, usuario`; `TECNICA` en mayúsculas también da 2 | OK |
| H0 nota con jerga técnica / ambas notas por versión | AUTO `escenario H0`; AUTO `nota de versión del piloto` (nota de usuario por versión); la nota técnica es el CHANGELOG | OK |
| H1 regla aplica a cualquier agente / no a artefactos técnicos / traducción / pregunta de control | EST: `dev-rules`, AGENTS.md, GEMINI.md, copywriter y content-creator; AUTO `skill: description con disparadores` | OK (EST) |
| H2 generación desde commits, historias, entrada vacía, sin valor, sin versión, descartados | EST: SKILL.md pasos 1 a 9 (conducta del agente). Lo medible (cabecera, orden, secciones omitidas, 0 infracciones) es AUTO | OK (EST, riesgo residual) |
| H3 nota válida | AUTO `nota válida completa` | OK |
| H3 término prohibido sin distinguir mayúsculas y lista base | QA `PATCH, pAtCh, GITHUB, Pull REQUEST, COMMITS` → código 1 | OK |
| H3 identificador técnico | QA `OrderController, SP_Ejemplo, SQL_00_Ejemplo, /api/orders, validate(), NullReferenceException` | OK |
| H3 stack trace | QA (línea de continuación); con viñeta ver D-01 | OK (con D-01) |
| H3 longitud 120 vs 121 con emoji y viñeta | QA `120 pasa; 121 falla con detalle 121, línea 4` | OK |
| H3 punto de 3 líneas | AUTO `regla punto-demasiado-largo` | OK |
| H3 categoría no permitida / orden / sección vacía / cabecera / nota vacía | QA `categoría no permitida...` y `sección vacía, cabecera inválida y nota sin contenido` | OK |
| H3 pie técnico exento / mal delimitado / término fuera del pie | QA `pie técnico: bien delimitado, sin fin, fin antes que inicio, texto posterior, duplicado, GitHub fuera` | OK |
| H3 determinismo y fallo legible | QA `determinismo byte a byte y exit 1`; AUTO `determinismo` | OK |
| H3 cobertura de reglas (1 pasa y 1 falla por regla) | AUTO: un test por regla (`regla ...`) en `release-notes.test.mjs` | OK |
| H4 rango válido / inexistente / invertido | EST: SKILL.md paso 4 (lo ejecuta el agente con git o CHANGELOG); `resolverProyectoDestino` AUTO. Prioridad Should | OK (EST, riesgo residual) |
| H5 coexistencia, pie técnico, bloqueo por nota ausente o inválida, sin notas autogeneradas | QA estático de ambos `release.yml` (orden, `--ci`, `body_path`, `generate_release_notes: false`); AUTO `release bloqueado: sin nota → 3, inválida → 1`; QA composición del pie válida | OK |
| H6 término privado, aislamiento, lista ausente | QA `H6 lista privada desde vault ficticio` (incluye `--vault` temporal, `zafiro` sin distinguir mayúsculas, Proyecto Y limpio, Proyecto Z `ausente` con código 0) | OK |
| H6 la lista nunca sale del vault | QA instantánea del vault antes y después: el CLI no escribe; QA D4 compara el repo público con los nombres y listas privadas del vault (0 coincidencias, sin imprimirlas) | OK |
| H6 vault no disponible | QA `vault ausente da 4` y `vault inexistente da 4`; el CLI no crea carpetas | OK |
| H6 excepciones permitidas | QA (`permitidos: [MarcaDemo]` exime) | OK |
| H7 6 plataformas y sugerencia | AUTO `distribución (H7)` y `Codex registra release-notes` | OK |
| H8 persistencia en el vault | EST: SKILL.md paso 9, lo ejecuta el agente con `dev-rules`; el CLI nunca escribe (QA lo comprueba). Prioridad Should | OK (EST, riesgo residual) |
| H9 herencia por plugin, proyecto en otra sesión, ambiguo | AUTO `distribución` y `resolverProyectoDestino`; QA `proyecto con ".." da 2` (`..`, `../Otro`, `A/../B`, `A\B`, `CON`, organización `..`) | OK |
| H10 sin configuración / destino / discrepancia | AUTO `config: sin configuración...` y `config: idioma... ruta de CHANGELOG inexistente` | OK |
| H10 bloqueo desactivado por defecto; activación solo por el dueño | QA `bloqueo de CI sin dueño se ignora`: sin dueño, agente, fecha inválida → `false` con aviso; dueño y fecha → `true`; proyecto sin config → `false` | OK |
| H10 CHANGELOG ajeno y sin CHANGELOG | EST: SKILL.md pasos 5 a 8 (conducta del agente) | OK (EST, riesgo residual) |

## Revisión estática de los workflows

- TÊTE 360: `Validate User Release Note` va antes de build, tests, scan, composición y publicación. Recibe el tag por `env` y lo valida con `case`; el `run:` no interpola `${{ }}`. Publica con `body_path` y `generate_release_notes: false`. El checkout usa `submodules: recursive`.
- Equipo-Dev: `Validate user release note (blocking)` está en el job de build, antes de subir artefactos, de firmar y de crear el release. Usa `VERSION` ya verificado contra `package.json`. En el job de publicación el pie va entre las marcas, una sola vez.
- Hallazgo previo sin cambios (no es de esta feature): en TÊTE 360, el paso `Check Version...` interpola `${{ github.event.inputs.tag_name }}` dentro de `run:` (líneas 48 a 62). Lo sanea el paso nuevo antes de usarlo, pero no el propio paso. Se recomienda pasarlo por `env` en otra iteración.

## Confidencialidad (D4)

- No hay carpetas `Release Notes` en `GeboArt.Dev/Proyectos/*` del vault, así que no existe lista privada que comparar.
- Se comparó el contenido de `packages/equipo-dev` (sin `.git`, `node_modules` ni `dist`) con los nombres de todas las carpetas de proyectos de clientes del vault: 0 coincidencias reales. La coincidencia con la carpeta de la propia organización (`GeboArtDev`) está en código previo de detección de caché de VS Code y se trata como propia.
- `dist/` está ignorado por git.

## Bugs encontrados

| Id | Severidad | Descripción | Pasos | Esperado vs obtenido |
|---|---|---|---|---|
| D-01 | Baja | La primera línea de un stack trace con viñeta no se etiqueta `stack trace`. | Validar `- at Orders.Process (OrderService.cs:42)` bajo `✅ Corregido`. | Esperado: `[stack trace]` en esa línea. Obtenido: solo `[identificador técnico] "OrderService.cs"`; la nota igualmente es inválida (código 1). Las líneas de continuación sí se etiquetan. |
| D-02 | Media (precondición de despliegue) | El workflow de TÊTE 360 invoca `packages/equipo-dev/src/skills/release-notes/scripts/validar-nota.mjs`, pero el submódulo apunta al commit v0.9.1, que no contiene el skill. | Hacer checkout recursivo del commit actual de TÊTE 360 y ejecutar el paso `Validate User Release Note`. | Esperado: valida la nota. Obtenido: el módulo no existe y el release queda bloqueado (falla en modo seguro, pero es un bloqueo no deseado). Se resuelve actualizando el puntero del submódulo a Equipo-Dev 0.10.0 antes de publicar TÊTE 360 0.12.0. |

Ningún defecto bloqueante ni de seguridad.

## Riesgo residual

H1, H2, H4, H8 y los escenarios de H10 sobre CHANGELOG ajeno dependen de que el agente siga SKILL.md; no son automatizables. Se mitigan con el validador obligatorio y la regla global. La métrica de primer intento (spec, sección 6) debe medirse en las 10 primeras ejecuciones.

## Veredicto final

**APROBADO.** Todo lo determinista (validador, CLI, configuración, bloqueo, workflows, distribución, confidencialidad) está cubierto y en verde. D-01 es menor. D-02 es una precondición de despliegue que el orquestador debe cumplir antes de publicar (actualizar el submódulo tras publicar Equipo-Dev 0.10.0).
