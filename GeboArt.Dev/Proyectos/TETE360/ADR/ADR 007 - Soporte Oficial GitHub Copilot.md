---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "007"
correlativo_alias: "024"
estado: propuesta
aprobado_por: "Pendiente Dueño / CEO"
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

# ADR 007: Soporte Oficial e Integración de GitHub Copilot en TÊTE 360 (Alias: [[ADR 024 - Soporte Oficial GitHub Copilot]])

- **Estado**: Propuesta técnica para aprobación del dueño (Pausa 2 de /dev)
- **Fecha**: 2026-11-04
- **Proyecto**: [[TETE360]]
- **Rama Git**: `feature/copilot-integration`
- **Dominio**: Gobernanza Multi-Harness, Developer Experience (DX), Automatización de Configuración y Seguridad Zero-Secrets
- **Nota de Correlativo**: Registrado canónicamente como [[ADR 024 - Soporte Oficial GitHub Copilot]] en alineación con el plan de infraestructura multi-harness.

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

Consulte el documento principal y detallado en [[ADR 024 - Soporte Oficial GitHub Copilot]].

ADR listo para aprobación del dueño.
