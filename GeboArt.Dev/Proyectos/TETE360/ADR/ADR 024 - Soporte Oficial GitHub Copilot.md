---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "024"
correlativo_secuencial: "007"
estado: aprobado
aprobado_por: "Dueño / CEO"
fecha: 2026-11-04
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Integracion GitHub Copilot]]"
decisiones_clave:
  generacion_declarativa: "Aprovisionamiento e inyección idempotente de .github/copilot-instructions.md con delimitadores globales START/END de gobernanza"
  modo_operativo_copilot: "Protocolo estricto monohilo in-process con banners simétricos canónicos obligatorios y Context-Folding hacia Obsidian"
  adaptacion_comandos_chat: "Mapeo canónico de comandos (/respira, /dev, /devfix, /seo, /trend-hunter, /origen, /start) optimizados para Copilot Chat"
  sincronizacion_multi_harness: "Integración nativa en sync-global-harness-rules.mjs y wizard tete360-init.mjs asegurando 100% de paridad con Gemini y Claude"
  empaquetado_distribucion: "Inclusión de plantillas y artefactos de Copilot en package-tete360.mjs para distribución downstream"
---

# ADR 024: Soporte Oficial e Integración de GitHub Copilot en TÊTE 360

- **Estado**: Propuesta técnica para aprobación del dueño (Pausa 2 de /dev)
- **Fecha**: 2026-11-04
- **Proyecto**: [[TETE360]]
- **Rama Git**: `feature/copilot-integration`
- **Dominio**: Gobernanza Multi-Harness, Developer Experience (DX), Automatización de Configuración y Seguridad Zero-Secrets

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Diagnóstico Técnico de la Solución
[Seguro] La ausencia de un archivo normativo `.github/copilot-instructions.md` dentro del ecosistema TÊTE 360 provoca una fragmentación operativa crítica cuando los desarrolladores interactúan desde entornos de GitHub Copilot (VS Code, GitHub Codespaces o Copilot Chat), ya que el agente opera sin el contexto de AI COO, omite la jerarquía de los 16 roles y salta las compuertas de gobernanza Nivel 3.  
[Seguro] GitHub Copilot reconoce de forma estándar y nativa el archivo `.github/copilot-instructions.md` en la raíz del repositorio, inyectando sus directrices en cada interacción de chat y en la compleción de código contextual.  
[Probable] La estandarización de `.github/copilot-instructions.md` mediante bloques delimitadores idempotentes (`<!-- START TETE360 GLOBAL GOVERNANCE RULES -->` y `<!-- END TETE360 GLOBAL GOVERNANCE RULES -->`) dentro del motor de sincronización multi-harness (`scripts/sync-global-harness-rules.mjs`) garantizará un 100% de paridad con Google Antigravity y Claude Code sin introducir sobrecarga de mantenimiento.  
[Probable] Debido a que Copilot Chat en entornos de IDE carece actualmente de herramientas de subagentes en segundo plano (`invoke_subagent`), la formalización del modo monohilo secuencial in-process con banners simétricos obligatorios (`🤖 [ROL ACTIVO]` y `🏁 [ROL COMPLETADO]`) erradicará el "root drift" y mantendrá la trazabilidad requerida por la metodología RESPIRA®.  
[Especulando] Futuras versiones de GitHub Copilot Workspace o extensiones con soporte nativo de multi-agentes podrán adoptar herramientas de despacho directo si la arquitectura desacopla el contrato de gobernanza de la capa de transporte del modelo.

### 1.2. Historias de Usuario Cubiertas (Spec de Origen)
El diseño satisface íntegramente las 4 historias de usuario aprobadas en [[Spec - Integracion GitHub Copilot]]:
- **HU1 (Core Governance)**: Generación declarativa de `.github/copilot-instructions.md` con las reglas globales canónicas, catálogo de los 16 roles, protocolo monohilo y directriz Zero-Secrets.
- **HU2 (Multi-harness Sync)**: Automatización de sincronización idempotente en `scripts/sync-global-harness-rules.mjs` y detección/calibración en `scripts/tete360-init.mjs`.
- **HU3 (Packaging & Distribution)**: Inclusión del artefacto de GitHub Copilot en el pipeline de empaquetado de `scripts/package-tete360.mjs`.
- **HU4 (Quality Assurance)**: Suite automatizada de pruebas unitarias y de integración en `tests/copilot-compatibility.test.mjs` incorporada al script `test` de `package.json`.

---

## 2. Decisión Arquitectónica

Se adopta una solución modular de provisión declarativa e idempotente estructurada en los siguientes componentes:

### 2.1. Arquitectura de Generación e Inyección Idempotente
1. **Regla Maestra Canónica Unificada**:
   La fuente única de verdad para las directrices globales sigue siendo `src/rules/AGENTS.md`. No se crearán reglas divergentes para Copilot.
2. **Plantilla Especializada de Copilot**:
   Se define un generador que fusiona:
   - El bloque de gobernanza global delimitado por marcadores HTML estándar:
     ```html
     <!-- START TETE360 GLOBAL GOVERNANCE RULES -->
     ... [Contenido canónico de src/rules/AGENTS.md] ...
     <!-- END TETE360 GLOBAL GOVERNANCE RULES -->
     ```
   - La sección especializada de ejecución de Copilot Chat:
     - Mapeo de comandos canónicos de TÊTE 360 (`/respira`, `/dev`, `/devfix`, `/seo`, `/trend-hunter`, `/origen`, `/start`).
     - Protocolo estricto monohilo secuencial con banners simétricos.
     - Context-Folding: persistencia completa en Markdown en Obsidian y síntesis ejecutiva estructurada en el chat (15 a 25 líneas).
     - Gobernanza Nivel 1 a Nivel 5 con compuerta Nivel 3 síncrona y bloqueante ante mutaciones destructivas, gasto financiero (> $0) y despliegue a producción.

### 2.2. Componentes Afectados y Archivos a Crear / Modificar

| Tipo | Archivo | Acción | Responsable |
| :--- | :--- | :--- | :--- |
| **Artefacto** | `.github/copilot-instructions.md` | Crear / Gestionar | `backend-dev` |
| **Script** | `scripts/sync-global-harness-rules.mjs` | Modificar (Agregar target Copilot) | `backend-dev` |
| **Script** | `scripts/tete360-init.mjs` | Modificar (Detección de harness Copilot/Codespaces y aprovisionamiento) | `backend-dev` |
| **Script** | `scripts/package-tete360.mjs` | Modificar (Inclusión en distribución) | `backend-dev` |
| **Test** | `tests/copilot-compatibility.test.mjs` | Crear (Suite de compatibilidad Copilot) | `backend-dev` / `qa-engineer` |
| **Config** | `package.json` | Modificar (Añadir test al script `test`) | `backend-dev` |
| **Memoria** | `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/TETE360/TETE360.md` | Modificar (Enlazar nuevo ADR) | `architect` |

---

## 3. Alternativas Descartadas

### Alternativa 1: Creación de una Extensión VSIX Propietaria para VS Code Marketplace
- **Descripción**: Desarrollar y compilar una extensión personalizada de VS Code (`.vsix`) que capture comandos y reescriba el contexto de Copilot.
- **Motivo de Descarte**: Complejidad innecesaria, costo elevado de mantenimiento del ciclo de vida del marketplace de Microsoft, y sobrecarga de instalación para el desarrollador. GitHub Copilot ya provee soporte nativo para `.github/copilot-instructions.md`, lo cual es transparente, declarativo y controlado directamente en Git.

### Alternativa 2: Inyección Estática de Reglas sin Delimitadores Idempotentes
- **Descripción**: Sobrescribir ciegamente `.github/copilot-instructions.md` en cada corrida de sincronización sin preservar configuraciones personalizadas preexistentes del repositorio.
- **Motivo de Descarte**: Destructivo ante configuraciones locales del desarrollador. El uso de delimitadores canónicos (`<!-- START TETE360 GLOBAL GOVERNANCE RULES -->`) preserva cualquier directriz propia del proyecto ubicada antes o después del bloque institucional de TÊTE 360.

### Alternativa 3: Guía Exclusiva de Markdown sin Integración en Scripts de Automatización
- **Descripción**: Proveer únicamente documentación en Obsidian y confiar en que los operadores copien manualmente el archivo `.github/copilot-instructions.md`.
- **Motivo de Descarte**: Viola el principio de automatización e idempotencia de TÊTE 360. Conlleva un alto riesgo de obsolescencia y desalineación entre harnesses.

---

## 4. Contratos y Especificaciones Técnicas

### 4.1. Contrato del Archivo `.github/copilot-instructions.md`

```markdown
<!-- START TETE360 GLOBAL GOVERNANCE RULES -->

# ⚡ PROTOCOLO GLOBAL DE EJECUCIÓN Y GOBERNANZA TÊTE 360 (VINCULANTE)

... [Contenido canónico de src/rules/AGENTS.md] ...

<!-- END TETE360 GLOBAL GOVERNANCE RULES -->

# 🧭 GUÍA CANÓNICA DE EJECUCIÓN PARA GITHUB COPILOT CHAT

GitHub Copilot opera en este repositorio como miembro del equipo TÊTE 360 bajo los siguientes estándares de interacción y ejecución:

## 1. Modo de Operación Monohilo Secuencial In-Process
Dado que el entorno de Copilot Chat dentro de VS Code / Codespaces opera como un único hilo de ejecución:
- El asistente asume de forma fluida y secuencial las identidades especializadas requeridas según el comando invocado.
- Queda terminantemente prohibido emitir disculpas o advertencias de carencia de subagentes ("no hay subagentes disponibles").
- Emite obligatoriamente los banners simétricos de apertura y cierre:
  * Apertura: `🤖 [ROL ACTIVO: <nombre-rol>] ➔ <Acción concisa en ejecución>`
  * Cierre: `🏁 [ROL COMPLETADO: <nombre-rol>] ➔ <Entregable persistido en memoria>`

## 2. Catálogo Canónico de Comandos
Copilot responderá a los comandos canónicos ejecutando las secuencias estandarizadas:
- `/respira [cliente]`: Macro-orquestador de 7 etapas (Revelación ➔ Estructura ➔ Sistema ➔ Planificación ➔ Implementación ➔ Resultados ➔ Alineación).
- `/dev [feature]`: Ciclo completo de ingeniería (product-owner ➔ ux-designer ➔ architect ➔ backend-dev / frontend-dev ➔ qa-engineer ➔ code-reviewer) con pausas de aprobación del dueño.
- `/devfix [bug]`: Remediación rápida directa (backend-dev o frontend-dev ➔ qa-engineer ➔ code-reviewer) con RCA, parche mínimo y test de regresión obligatorio.
- `/seo [cliente]`: Auditoría técnica SEO, Keyword Research, marcado Schema.org y sinergia SEM-SEO.
- `/trend-hunter`: Minería sistemática de tendencias y generación de lotes creativos modulares.
- `/origen`: AI COO triage inicial, diagnóstico integral y despacho con compuertas de gobernanza.
- `/start`: Asistente de calibración de entorno, memoria dual y verificación de bóveda Obsidian.

## 3. Persistencia y Memoria Compartida
- Todo artefacto técnico, especificación, ADR, informe de QA o código persistente DEBE guardarse en Obsidian en `<vault>/Proyectos/<proyecto>/...`.
- Aplica Context-Folding: en Copilot Chat se emite únicamente la síntesis ejecutiva estructurada (15 a 25 líneas).

## 4. Política de Seguridad Zero-Secrets
- Queda terminantemente prohibido incluir tokens, API keys o credenciales reales en chats o archivos del repositorio.
```

### 4.2. Especificación de API de Scripts

#### Modificación en `scripts/sync-global-harness-rules.mjs`:
```javascript
// Contrato de sincronización para GitHub Copilot
export function syncCopilotInstructions(workspaceRoot, ruleContent) {
  const targetPath = path.join(workspaceRoot, '.github', 'copilot-instructions.md')
  const copilotGuide = getCopilotChatGuide() // Obtiene la guía de comandos y modo monohilo
  const fullContent = `${injectRuleBlock('', ruleContent)}\n${copilotGuide}`
  return syncRuleFile(targetPath, fullContent)
}
```
En `syncGlobalHarnessRules(opts)`:
- Se añade el procesamiento del workspace raíz (`workspaceRoot || ROOT`) para sincronizar `.github/copilot-instructions.md`.
- Se reporta en consola: `✔ [./.github/copilot-instructions.md] ➔ ACTUALIZADO / AL_DIA`.

#### Modificación en `scripts/tete360-init.mjs`:
```javascript
export function detectHarness() {
  if (process.env.ANTIGRAVITY_APP_DATA_DIR || process.env.GEMINI_API_KEY) return 'antigravity'
  if (process.env.CLAUDE_CODE || process.env.ANTHROPIC_API_KEY) return 'claude-code'
  if (process.env.CURSOR_TRACE_DIR) return 'cursor'
  if (process.env.GITHUB_COPILOT_API_KEY || process.env.COPILOT_AGENT || process.env.CODESPACES) return 'github-copilot'
  if (process.env.VSCODE_PID) return 'vscode-copilot'
  return 'terminal-cli'
}
```
En `runInit()`:
- Valida y garantiza la existencia de `.github/copilot-instructions.md` en el workspace inicializado.

---

## 5. Seguridad y Mitigaciones

1. **Garantía Zero-Secrets**:
   - `[Seguro]` Ningún script persistirá o consumirá tokens o variables de entorno sensibles dentro del archivo `.github/copilot-instructions.md`.
   - Se incorpora un validador regex en la suite de pruebas que escanea `.github/copilot-instructions.md` para certificar la ausencia de claves (`sk-ant-`, `AIzaSy`, `ghp_`, tokens Bearer, etc.).
2. **Prevención de Sobrescritura Destructiva**:
   - Si `.github/copilot-instructions.md` ya existe y contiene personalizaciones externas, la función `injectRuleBlock` preserva el contenido fuera de los delimitadores `<!-- START ... -->` y `<!-- END ... -->`.
3. **Respeto a Git y Control de Versiones**:
   - Todo cambio se desarrolla en la rama aislada `feature/copilot-integration`, impidiendo alteraciones no revisadas en la rama protegida `production`.

---

## 6. Plan de Implementación Detallado

Las tareas están desglosadas de forma atómica y secuencial con asignación explícita:

### Fase 1: Implementación de Código y Generadores (`backend-dev`)
1. **Tarea 1.1**: Crear y verificar el directorio `.github/` y el archivo de gobernanza `.github/copilot-instructions.md` integrando el bloque global canónico y la guía canónica de comandos de Copilot Chat.
2. **Tarea 1.2**: Modificar `scripts/sync-global-harness-rules.mjs` para incorporar el target `.github/copilot-instructions.md`, asegurando inyección idempotente con delimitadores canónicos y salida CLI formateada.
3. **Tarea 1.3**: Actualizar `scripts/tete360-init.mjs` para soportar la detección de `github-copilot` / `vscode-copilot` y asegurar el aprovisionamiento de `.github/copilot-instructions.md` durante `/start` e inicialización programática.
4. **Tarea 1.4**: Actualizar `scripts/package-tete360.mjs` para incluir el artefacto `.github/copilot-instructions.md` en los paquetes de distribución y templates del framework.

### Fase 2: Aseguramiento de Calidad y Pruebas Automatizadas (`qa-engineer` / `backend-dev`)
5. **Tarea 2.1**: Implementar la suite de pruebas `tests/copilot-compatibility.test.mjs` cubriendo:
   - Existencia, sintaxis Markdown y completitud estructural de `.github/copilot-instructions.md`.
   - Paridad léxica estricta con `src/rules/AGENTS.md`.
   - Presencia de banners simétricos obligatorios y catálogo de los 16 roles.
   - Presencia y exactitud del catálogo de comandos de Copilot Chat.
   - Idempotencia de sincronización (segunda ejecución no altera contenido).
   - Escaneo de seguridad Zero-Secrets (0 tokens o API keys).
6. **Tarea 2.2**: Incorporar `tests/copilot-compatibility.test.mjs` al script `test` de `package.json` y ejecutar `npm test` verificando que todas las suites pasen al 100% (cero fallos).

### Fase 3: Gobernanza, Memoria y Cierre (`architect` / `code-reviewer`)
7. **Tarea 3.1**: Actualizar el índice del proyecto en Obsidian `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/TETE360/TETE360.md` enlazando formalmente el ADR.
8. **Tarea 3.2**: Emitir la revisión de código por `code-reviewer` certificando cumplimiento de DoD y solicitar la autorización del dueño para merge hacia `production`.

---

## 7. Riesgos y Consecuencias

| Riesgo / Consecuencia | Probabilidad / Impacto | Mitigación |
| :--- | :--- | :--- |
| **Divergencia de directrices entre harnesses** | [Seguro] / Alto | Sincronización automática unificada desde `src/rules/AGENTS.md` ejecutada en `npm test` y CI. |
| **Límite de ventana de contexto en Copilot Chat** | [Probable] / Bajo | Guía sintetizada de alta densidad semántica; la documentación exhaustiva reside en Obsidian. |
| **Colisión con personalizaciones de usuario en `.github`** | [Probable] / Medio | Uso estricto de delimitadores idempotentes `<!-- START/END TETE360... -->` que respetan contenido adyacente. |
| **Exposición accidental de secretos** | [Probable] / Crítico | Escáner regex preventivo en pre-commit y suite de tests de seguridad dedicada. |

---

ADR listo para aprobación del dueño.
