---
tipo: fix
proyecto: TETE360
estado: aprobado
fecha: 2026-11-03
tags: [tete360, fix, gobernanza, reglas-globales, anti-solo-skills, multi-harness]
---

# Fix: Sincronización Automática de Reglas Globales Multi-Harness y Erradicación del Modo "Solo-Skills"

## 1. Análisis de Causa Raíz (RCA)
1. **Falta de Inyección Global**: Aunque las skills (`origen`, `respira`, `dev`, `devfix`) y reglas (`marketing-rules`, `dev-rules`) contenían directivas de despacho de subagentes, estas solo se cargaban bajo demanda (*progressive disclosure*). Al invocar comandos, el modelo de IA base del harness carecía de una instrucción global permanente que le impidiera resolver el flujo por su cuenta usando únicamente las skills en el hilo principal.
2. **Archivos Globales Desvinculados**: Los archivos globales de los entornos (`~/.gemini/GEMINI.md`, `~/.claude/CLAUDE.md`, `~/.codex/AGENTS.md`) estaban vacíos o desactualizados sin la directriz rectora de gobernanza TÊTE 360.
3. **Ausencia de Regla Nativa del Plugin**: El plugin `tete360` no empaquetaba un directorio `rules/` con `AGENTS.md` o `GEMINI.md`, el cual es consumido de forma siempre activa (*always-on*) por harnesses como Google Antigravity.

## 2. Parche y Solución Implementada
- **Regla Canónica de Gobernanza (`src/rules/AGENTS.md` y `src/rules/GEMINI.md`)**:
  - Establece la **OBLIGATORIEDAD ESTRICTA DE USO DE SUBAGENTES (ANTI SOLO-SKILLS)**: Prohíbe terminantemente resolver requerimientos en el hilo principal basándose únicamente en skills sin convocar a los agentes.
  - Ratifica el **Paso 0 Inviolable** (despacho inmediato tras triage).
  - Prohíbe la simulación textual y fija la persistencia en Obsidian y el modo secuencial in-process para IDEs.
- **Sincronizador Automático Idempotente (`scripts/sync-global-harness-rules.mjs`)**:
  - Inyecta y actualiza de forma segura e idempotente (usando delimitadores `<!-- START/END TETE360 GLOBAL GOVERNANCE RULES -->`) las reglas en:
    * Google Antigravity: `~/.gemini/GEMINI.md`, `~/.gemini/AGENTS.md` y regla del plugin.
    * Claude Code: `~/.claude/CLAUDE.md` y regla del plugin.
    * OpenAI Codex: `~/.codex/AGENTS.md` y regla del plugin.
  - Preserva íntegramente las directrices previas del usuario fuera de los delimitadores.
- **Empaquetado e Integración de Ciclo de Vida**:
  - `package-tete360.mjs`: Empaqueta `rules/` en `dist/tete360/` y `dist/marketplace/plugins/tete360/`.
  - `update-plugin-local.mjs`: Ejecuta la sincronización global en el paso `[3.b]`.
  - `tete360-init.mjs`: Ejecuta la sincronización al inicializar con `/start`.
- **Suite de Regresión**:
  - `tests/operational-consistency.test.mjs`: Caso Gherkin E2.2 validando inyección, idempotencia, preservación de contexto y ausencia de errores (128/128 tests al 100%).

---
[[TETE360|Volver a Índice TETE360]]

