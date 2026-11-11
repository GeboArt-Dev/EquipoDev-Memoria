---
tags: [TETE360, fix]
---
# Fix - Directiva de Ejecución Quirúrgica (Cero Relleno) en devfix y dev-rules

Índice: [[TETE360]]

## Problema
Los skills `devfix` y `dev-rules` no definían un estilo de salida quirúrgico: ni límite para el reporte al dueño ni prohibición de preámbulos/ambigüedades.

## Resolución
- Bloque "Directiva de Ejecución Quirúrgica (Cero Relleno)" insertado antes de `## Circuito Técnico Directo` en `packages/equipo-dev/src/skills/devfix/SKILL.md` y antes de `## Memoria (Obsidian)` en `packages/equipo-dev/src/skills/dev-rules/SKILL.md`.
- Aclaración de precedencia: el límite de 10 líneas aplica al reporte final de /devfix al dueño; el Context-Folding (15-25 líneas) rige en el resto.
- Versión 0.7.9 -> 0.7.10 (package.json, README.md, CHANGELOG.md).

## Verificación
- npm test: 137 pasan, 1 falla preexistente ajena (Graph View: `AgendyDB/Inicio.md` secundario en la bóveda real). Un fallo intermitente de empaquetado (ENOTEMPTY en rmSync de dist) no se reprodujo.
- security:scan: exit 0. package: OK; directiva presente en dist/tete360, dist/codex y dist/marketplace.
- Sin test de regresión de contenido (decisión del dueño).

## Pendiente
Commit y push en el repo `Equipo-Dev` (submódulo) y actualizar el puntero en TETE360.

## Ajustes posteriores a la revisión
- Precedencia explícita: límite de 10 líneas en el reporte final de /devfix (también en el Context-Folding de ambos skills); 15-25 líneas para /dev, /feature, etc.
- Regla de evidencia: si la causa no se confirma con traza o test, detener y reportar al dueño.
- Respuesta de chat limitada al orquestador.
- CHANGELOG sin nota de submódulo; enlace a Inicio.md retirado de esta nota.

## Commits
- Submódulo Equipo-Dev (Production, publicado): b562d3c
- TETE360 (production, local, sin push): 55065b8
