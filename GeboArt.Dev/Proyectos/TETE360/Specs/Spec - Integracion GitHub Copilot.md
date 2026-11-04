---
tags: [TETE360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-11-04
estado: aprobado
---

# Spec - Integración Oficial de GitHub Copilot en TÊTE 360

[[TETE360]]

## 1. Diagnóstico y Calibración Epistémica
- Diagnóstico: TÊTE 360 carece actualmente de soporte nativo y sincronización declarativa para entornos gobernados por GitHub Copilot (`.github/copilot-instructions.md`), lo que fragmenta la observabilidad operativa y genera desalineación en desarrolladores que utilizan VS Code / GitHub Codespaces al operar fuera de Claude Code o Gemini CLI sin los banners de rol simétricos y las directrices vinculantes de AI COO.
- Taxonomía de certeza:
  - `[Seguro]`: Los harnesses soportados actualmente sincronizan reglas globales vía `scripts/sync-global-harness-rules.mjs` y `scripts/tete360-init.mjs`.
  - `[Seguro]`: GitHub Copilot consume instrucciones de gobernanza de repositorio a través del archivo `.github/copilot-instructions.md`.
  - `[Probable]`: Los usuarios que operan en GitHub Copilot trabajan primordialmente en modo monohilo secuencial in-process, requiriendo el protocolo estricto de banners `🤖 [ROL ACTIVO]` y `🏁 [ROL COMPLETADO]`.
  - `[Especulando]`: Futuras extensiones de Copilot podrían habilitar subagentes autónomos nativos desacoplados del chat de VS Code.

## 2. Objetivo
Habilitar soporte formal y estandarizado para GitHub Copilot dentro del ecosistema TÊTE 360 mediante la generación, sincronización y empaquetado del archivo de gobernanza `.github/copilot-instructions.md`, asegurando paridad de reglas con Gemini y Claude bajo una rama dedicada (`feature/copilot-integration`).
Beneficiario: Ingenieros de software y equipos de producto que interactúan con TÊTE 360 en VS Code / Codespaces bajo GitHub Copilot.

## 3. Historias de Usuario

### Historia 1 (Core Governance): Provisión de Reglas de Copilot
Como desarrollador del ecosistema TÊTE 360, quiero que el repositorio disponga de `.github/copilot-instructions.md` con las reglas globales completas (AI COO, 16 roles, monohilo y Zero-Secrets), para que las interacciones con Copilot respeten rigurosamente el protocolo de gobernanza institucional.

### Historia 2 (Multi-harness Sync): Automatización en Scripts de Sincronización e Inicialización
Como mantenedor de infraestructura de TÊTE 360, quiero que `scripts/sync-global-harness-rules.mjs` y `scripts/tete360-init.mjs` detecten, validen y actualicen `.github/copilot-instructions.md`, para evitar divergencias entre los harnesses de IA.

### Historia 3 (Packaging & Distribution): Inclusión en Empaquetado
Como distribuidor del framework TÊTE 360, quiero que `scripts/package-tete360.mjs` incluya el soporte y artefacto de GitHub Copilot dentro del bundle de distribución, para que los proyectos downstream reciban la configuración automáticamente.

### Historia 4 (Quality Assurance): Tests Automatizados de Compatibilidad
Como QA Engineer, quiero suites de pruebas automatizadas en `tests/` que validen la presencia, estructura, directrices de roles y ausencia de secretos en `.github/copilot-instructions.md`, para prevenir regresiones operativas en CI/CD.

## 4. Criterios de Aceptación (Gherkin)

### Escenario 1.1: Generación y contenido del archivo de instrucciones
- **Dado** que se ejecuta la sincronización de reglas del harness,
- **Cuando** se procesa el target GitHub Copilot,
- **Entonces** se genera o actualiza el archivo `.github/copilot-instructions.md` conteniendo:
  - Directrices vinculantes de AI COO y gobernanza Nivel 1 a 5.
  - Catálogo y responsabilidades de los 16 roles operativos.
  - Protocolo monohilo con banners simétricos obligatorios (`🤖 [ROL ACTIVO: <nombre-rol>]` y `🏁 [ROL COMPLETADO: <nombre-rol>]`).
  - Cláusula de seguridad Zero-Secrets y directriz de memoria persistente en Obsidian.

### Escenario 2.1: Sincronización declarativa en `sync-global-harness-rules.mjs`
- **Dado** que se ejecuta `node scripts/sync-global-harness-rules.mjs`,
- **Cuando** finaliza el análisis de reglas maestras,
- **Entonces** `.github/copilot-instructions.md` refleja el contenido idéntico en directrices a `CLAUDE.md`, `GEMINI.md` y `AGENTS.md`.

### Escenario 2.2: Detección y calibración en `tete360-init.mjs`
- **Dado** un entorno nuevo o existente donde se ejecuta `node scripts/tete360-init.mjs`,
- **Cuando** se auditan los harnesses de desarrollo disponibles,
- **Entonces** el script identifica GitHub Copilot, valida la existencia de `.github/copilot-instructions.md` y lo crea en caso de omisión.

### Escenario 3.1: Empaquetado en `package-tete360.mjs`
- **Dado** el proceso de empaquetado y distribución,
- **Cuando** se ejecuta `node scripts/package-tete360.mjs`,
- **Entonces** los artefactos de GitHub Copilot se incluyen en el release package sin omisión de archivos ni links rotos.

### Escenario 4.1: Suite de tests de compatibilidad
- **Dado** el runner de pruebas del repositorio,
- **Cuando** se ejecuta `npm test`,
- **Entonces** se ejecuta un test suite específico para Copilot que comprueba:
  1. Existencia y formato Markdown válido de `.github/copilot-instructions.md`.
  2. Banners simétricos obligatorios definidos sin ambigüedad.
  3. Cero cadenas de tokens o secretos sensibles embebidos.

## 5. Prioridad MoSCoW
- **Must Have (Debe tener)**:
  - Generación de `.github/copilot-instructions.md` con gobernanza completa, roles, banners monohilo y Zero-Secrets.
  - Integración en `scripts/sync-global-harness-rules.mjs` y `scripts/tete360-init.mjs`.
  - Pruebas automatizadas de validación en `tests/`.
  - Flujo de trabajo en rama dedicada `feature/copilot-integration`.
- **Should Have (Debería tener)**:
  - Integración de `.github/copilot-instructions.md` en `scripts/package-tete360.mjs`.
  - Validación de paridad léxica entre reglas de Gemini, Claude y Copilot.
- **Could Have (Podría tener)**:
  - Snippets de prompts recomendados para invocar comandos `/respira` o `/dev` en Copilot Chat.
- **Won't Have (No tendrá en esta iteración)**:
  - Extensiones personalizadas compiladas `.vsix` para VS Code.
  - Creación de APIs o endpoints propietarios dedicados a GitHub Copilot.

## 6. Fuera de Alcance (Out of Scope)
- Desarrollo de plugins nativos o extensiones propietarias para VS Code Marketplace.
- Modificación del modelo cognitivo interno de GitHub Copilot.
- Soporte para IDEs legacy no compatibles con directrices `.github/copilot-instructions.md`.

## 7. Métrica de Éxito
- **100% de paridad**: Cero inconsistencias normativas entre `.github/copilot-instructions.md` y los estándares de Gemini/Claude.
- **100% pruebas aprobadas**: Suite de validación en `tests/` con 0 fallos en CI.
- **0 Secretos expuestos**: Auditoría de seguridad estricta con cero tokens persistidos.
- **Merge exitoso**: Pull Request limpio desde `feature/copilot-integration` hacia `production`.

## 8. Preguntas Abiertas
1. ¿Se requiere que `tete360-init.mjs` pregunte interactivamente al usuario si utiliza Copilot o debe aprovisionar el archivo de forma automática e idempotente en todos los entornos?
2. ¿Existen restricciones de longitud o formato Markdown impuestas por versiones específicas de Copilot Chat que deban delimitar el tamaño del archivo de instrucciones?

---
Spec lista para aprobación del dueño.
