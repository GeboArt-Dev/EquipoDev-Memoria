---
tipo: implementacion
proyecto: "Equipo-Dev"
fecha: 2026-12-07
estado: implementado-pendiente-qa
tags: [equipo-dev, implementacion]
adr: "[[Proyectos/Equipo-Dev/ADR/ADR 011 - Release Notes Writer|ADR 011]]"
spec: "[[Proyectos/Equipo-Dev/Specs/Spec - Release Notes Writer|Spec - Release Notes Writer]]"
---

# Implementacion - Release Notes Writer

[[Proyectos/Equipo-Dev/Inicio]] · ADR: [[Proyectos/Equipo-Dev/ADR/ADR 011 - Release Notes Writer|ADR 011]] · Spec: [[Proyectos/Equipo-Dev/Specs/Spec - Release Notes Writer|Spec - Release Notes Writer]] · Proyecto afectado: [[Proyectos/TETE360/Inicio|TETE360]]

Estado: código en el árbol de trabajo de ambos repos, sin commits, push, tags ni releases. Pendiente de QA y code review.

## Entrega 1: Equipo-Dev 0.10.0 (submódulo `packages/equipo-dev`)

Creados:
- `src/skills/release-notes/SKILL.md`, `references/regla-editorial.md`, `references/bloqueo-ci-clientes.md`
- `src/skills/release-notes/scripts/nota-usuario.mjs` (módulo puro, 14 reglas), `config-proyecto.mjs` (vault solo lectura), `validar-nota.mjs` (CLI `validar` y `escanear`, códigos 0 a 5)
- `notas-de-version/v0.10.0.md` (válida), `tests/release-notes.test.mjs` (44 tests)
- `plugins/equipo-dev/skills/release-notes/` (copia del marketplace, regenerada con `npm run build:marketplace`)

Modificados: `src/skills/dev-rules/SKILL.md` (sección "Comunicación para usuario final" y exclusión de notas `exportable: false` en la exportación), `platforms/copilot/templates/copilot-instructions.md`, `platforms/cursor/templates/.cursorrules`, `scripts/codex.mjs` (entrada en `SKILLS` y copia de `references/` y `scripts/` al paquete Codex), `scripts/host-plugins.mjs` (textos "ocho skills"), `src/manifest.json` (versión y prompt sugerido), `package.json` (versión y script `test`), `.github/workflows/release.yml`, `CHANGELOG.md`, `CHANGELOG.es.md`, `README.md`, `README.es.md`, `tests/codex.test.mjs` (7 skills, 19 recursos), `tests/host-plugins.test.mjs` (8 skills), `plugins/equipo-dev/**` y `.claude-plugin/marketplace.json` (regenerados).

Workflow: el job `build` conserva la compuerta de entrada en `CHANGELOG.md`, valida `notas-de-version/v$VERSION.md` con `--ci` (falla el job y no hay firma, publicación ni release) y copia la nota a `dist/release/release-notes.md`; el job `publish` solo concatena la nota con el pie técnico delimitado (`<!-- pie-tecnico:inicio/fin -->`) y el enlace al historial técnico, sin validar (sin checkout).

## Entrega 2: TÊTE 360 0.12.0

Creados: `notas-de-version/v0.12.0.md` (válida), `tests/release-notes-integration.test.mjs` (10 tests).

Modificados: `src/rules/AGENTS.md` y `src/rules/GEMINI.md` (sección 5), `src/marketing/skills/marketing-rules/SKILL.md` (regla 11), `src/marketing/agents/copywriter.md` y `content-creator.md` (una sección breve), `.github/workflows/release.yml` (pasos "Validate User Release Note" y "Compose Release Body", `generate_release_notes: false`, `body_path`, tag por `env:`), `CHANGELOG.md`, `README.md` (enlaces a v0.12.0, v0.11.0 como Previous; se retira la fila v0.10.1 por la política de retención), `package.json` (0.12.0 y script `test`), `CLAUDE.md` (`Organización en memoria: GeboArt.Dev` y `Proyecto en memoria: TETE360`), `tests/creative-factory-phase2.test.mjs` y `tests/creative-factory-phase3.test.mjs` (solo las aserciones de versión fijadas a 0.10.1/0.11.0, que el incremento de versión rompía).

## Verificación

| Comprobación | Resultado |
|---|---|
| Equipo-Dev `npm test` | 165 tests, 158 pasan, 0 fallan, 7 omitidos (los mismos 7 omitidos de antes) |
| Equipo-Dev `npm run check:marketplace` | sincronizado |
| `node scripts/build.mjs --target all` | el skill con `scripts/` y `references/` llega a las 6 plataformas |
| TÊTE 360 `npm test` | 203 tests, 203 pasan (línea base previa: 193 de 193) |
| TÊTE 360 `npm run security:scan` | sin hallazgos (código 0) |
| Validador sobre `v0.10.0.md` y `v0.12.0.md` (`--ci`) | válida, código 0 |

## Decisiones conservadoras

1. `idioma` distinto de `es`, `bloqueoCi` sin dueño y fecha, y ruta de CHANGELOG inexistente: aviso y valor por defecto, no error.
2. Proyecto o organización con caracteres reservados, separadores o `..`: código 2 (uso incorrecto); vault inexistente o con enlace simbólico: código 4.
3. Texto después del marcador `pie-tecnico:fin` se considera delimitación inválida y se valida todo el texto.
4. Una sección no permitida (por ejemplo "Seguridad") sigue contando como sección para sus viñetas, de modo que no aparecen `punto-fuera-de-categoria` en cascada.
5. Primera línea no vacía que no es cabecera: se reporta `cabecera-version`; solo se consume como cabecera si no es viñeta ni categoría conocida.
6. `escanear` omite binarios (byte NUL), archivos de más de 2 MiB, `.git/`, `node_modules/`, enlaces simbólicos y aplica un `.gitignore` básico (sin negaciones).
7. En Codex el skill se publica con sus `references/` y `scripts/` (el ADR solo pedía el mapa `SKILLS`); sin ellos el bucle de validación no podía ejecutarse. El paquete pasa de 13 a 19 recursos.
8. No se modificó el paso "Check Version" del workflow de TÊTE 360 (interpola `github.event.inputs` en `run:`); el ADR acota el endurecimiento a los pasos nuevos. Queda como recomendación.

## No verificado
- Ejecución real de los workflows en GitHub Actions (solo contrato estático y simulación local de los `printf` y del CLI).
- `npm run harness:sync` (escribe en los directorios del usuario) y la validación con lista privada real del vault (`escanear` sobre ambos repos): son tareas de QA (Q2, Q3, Q4).
- La métrica de ≥ 90 % de notas válidas al primer intento y la prueba con 5 lectores.
- El puntero del submódulo de TÊTE 360 no se actualiza hasta que haya commit en Equipo-Dev; los tests de TÊTE 360 leen el skill del árbol de trabajo del submódulo.

## Correcciones tras review (2026-12-08)

Origen: [[Proyectos/Equipo-Dev/QA/Review - Release Notes Writer|Review - Release Notes Writer]] (CAMBIOS REQUERIDOS). Sin commits, push ni tags.

- I-01: `config-proyecto.mjs` (`leerNota`) hace `lstat` del archivo; enlace simbólico o archivo no normal lanza `ErrorConfig(4)`, `ENOENT` devuelve null. Test con `fs.symlinkSync` sobre un vault temporal (con `skip` si faltan privilegios) para `Config` y `Terminos privados`.
- I-02: el paso "Validate User Release Note" de TÊTE 360 comprueba que existe el CLI y, si no, falla con `::error::` que pide actualizar el submódulo a Equipo-Dev >= 0.10.0. Test de contrato actualizado.
- M-01: la regex de stack trace acepta viñeta opcional; aserción de `tests/release-notes.qa.test.mjs` actualizada y test nuevo.
- M-02: `references/regla-editorial.md` documenta `permitidos` (vault) y `--permitir` (CI) para falsos positivos de marcas; bundle `plugins/` regenerado, `check:marketplace` sincronizado.
- No tocados por instrucción: I-03, B-01 (puntero del submódulo) y `codesign.pfx`.

Resultados: Equipo-Dev 180 tests, 173 pasan, 0 fallan, 7 omitidos previos. TÊTE 360 208 de 208. `security:scan` código 0. Validador `--ci` sobre `v0.10.0.md` y `v0.12.0.md`: válida.

## Cambios adicionales aprobados por el dueño (2026-12-08, TÊTE 360 0.12.0)

- I-03: en `.github/workflows/release.yml` el paso "Check Version" pasa `github.event.inputs.tag_name`, `github.event.inputs.force`, `github.ref` y `github.ref_name` por `env:` (`INPUT_TAG`, `INPUT_FORCE`, `REF_FULL`, `REF_NAME`) y los usa entrecomillados. Revisado todo el workflow: no quedan `${{ }}` dentro de `run:`. Test de contrato nuevo (recorre todos los bloques `run:` y falla ante cualquier `${{`).
- `.gitignore` de TÊTE 360: añadido `*.pfx`; `codesign.pfx` no se movió, leyó ni borró y ya no aparece en `git status`.
- `CHANGELOG.md` 0.12.0: línea técnica de seguridad. `notas-de-version/v0.12.0.md` no cambia (no aporta valor al usuario final) y sigue válida.
- Resultados: TÊTE 360 `npm test` 210 de 210; `security:scan` código 0.
