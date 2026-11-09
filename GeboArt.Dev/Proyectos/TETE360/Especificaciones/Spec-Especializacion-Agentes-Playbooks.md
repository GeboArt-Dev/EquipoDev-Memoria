---
tags: [tete360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-11-09
estado: propuesto
version: 1.0.0
responsable: product-owner
---

# Spec - Especialización Canónica y Elevación de Maestría de Agentes TÊTE 360

Proyecto: [[TETE360]]

## 1. Objetivo
`[Seguro]` La variabilidad cualitativa y el drift operativo de los agentes al generar entregables complejos degradan la consistencia de agencia y software. Esta funcionalidad dota a los 9 agentes canónicos de TÊTE 360 de un marco de maestría técnica y operativa mediante 6 palancas estructuradas (playbooks de oro, grounding en memoria viva de Obsidian, referencias técnicas modulares, heurísticas negativas, calibración de reasoning tiers y rúbricas QA vinculantes 1-10), asegurando entregables predecibles, auditables y de nivel senior.

---

## 2. Historias de Usuario

### HU1: Playbooks de Oro y Few-Shot Canónicos (Gold Standards)
Como **AI COO y Líder Técnico**,
quiero **que cada subagente canónico disponga de un playbook de oro con ejemplos canónicos de entradas y salidas perfectas (few-shot)**,
para **eliminar la ambigüedad de formato y asegurar que todo entregable cumpla con el estándar institucional sin requerir re-trabajo**.

### HU2: Grounding en Memoria Viva y Aprendizajes Validados (Obsidian RAG)
Como **Estratega de Cuentas y Arquitecto**,
quiero **que los subagentes consulten obligatoriamente `Aprendizajes/Hipotesis-Validadas.md` y el historial específico de la cuenta en Obsidian antes de formular estrategias o código**,
para **evitar repetir experimentos fallidos, capitalizar aprendizajes previos y mantener continuidad contextual entre iteraciones**.

### HU3: Biblioteca Modular de Referencias Técnicas (`references/playbooks/`)
Como **Desarrollador y Especialista de Marketing**,
quiero **acceder a referencias técnicas modulares segregadas por disciplina (`references/playbooks/<rol>/`) cargadas por demanda**,
para **mantener el contexto base del agente liviano sin saturar la ventana de atención con documentación no relevante para la tarea**.

### HU4: Heurísticas Negativas y Anti-Patrones ("Qué NO Hacer")
Como **Director de Calidad (QA Director)**,
quiero **que la definición de cada agente contenga una matriz explícita de anti-patrones y prohibiciones operativas**,
para **erradicar alucinaciones recurrentes, uso de librerías deprecadas, claims no auditados en copys y omisión de compuertas de gobernanza**.

### HU5: Calibración de Tiers de Razonamiento (`model_tier`)
Como **Tech Lead y Gobernador de Costos/Latencia**,
quiero **asignar a cada rol y tarea un `model_tier` específico (Tier 1: High-Reasoning / Thought-Deep, Tier 2: Balanced-Execution, Tier 3: Fast-Deterministic)**,
para **optimizar el tiempo de respuesta y costo computacional garantizando máxima capacidad cognitiva donde la arquitectura o estrategia lo exigen**.

### HU6: Rúbricas de Evaluación Vinculante (Scorecards 1-10 para QA)
Como **QA Engineer y QA Director**,
quiero **evaluar los entregables mediante una rúbrica de scorecard ponderada de 1 a 10 con umbral mínimo aprobatorio de 8.5/10**,
para **hacer vinculante el rechazo automático ante deficiencias objetivas y evitar aprobaciones subjetivas**.

---

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Generación de Entregable bajo Playbook de Oro (HU1)
- **Dado** que un subagente canónico de Fase 1, 2 o 3 es invocado para producir un entregable,
- **Cuando** el subagente formula su respuesta técnica o de marketing,
- **Entonces** el formato, nomenclatura, tipología y estructura deben coincidir estrictamente con el Few-Shot canónico del playbook de su rol,
- **Y** no debe omitir ninguna de las secciones obligatorias definidas en su Gold Standard.

### Escenario 2: Grounding Obligatorio en Memoria Viva de Obsidian (HU2)
- **Dado** que se despacha una tarea vinculada a una cuenta o feature de software,
- **Cuando** el agente inicia su ejecución (Paso 0),
- **Entonces** debe realizar la lectura de `Aprendizajes/Hipotesis-Validadas.md` y de la ficha de la cuenta en Obsidian (`<vault>/GeboArt.Dev/Proyectos/<cuenta>/...`),
- **Y** si se detecta una hipótesis invalidada previa sobre la misma táctica o tecnología, debe descartarla explícitamente citando el aprendizaje histórico.

### Escenario 3: Acceso Modular a Referencias sin Context-Bloat (HU3)
- **Dado** que un agente requiere consultar convenciones técnicas especializadas (ej. CAPI Meta SHA-256, contratos OpenAPI o semántica de copys en video corto),
- **Cuando** busca resolver la especificidad técnica,
- **Entonces** consulta el archivo modular en `references/playbooks/<rol>/<modulo>.md`,
- **Y** la definición base del agente (`AGENTS.md` / prompts centrales) permanece compacta (menos de 300 líneas), delegando el detalle profundo en las referencias externas.

### Escenario 4: Detección y Bloqueo de Heurísticas Negativas (HU4)
- **Dado** que un agente genera un artefacto o propuesta,
- **Cuando** incluye un anti-patrón documentado en su matriz de "Qué NO Hacer" (ej. adjetivos vacíos en copy, commits sin test unitario, bypass de Gobernanza Nivel 3),
- **Entonces** la etapa de validación interna o QA debe clasificar la regla violada con severidad bloqueante,
- **Y** el entregable debe ser reenviado a remediación inmediata con RCA conciso.

### Escenario 5: Calibración y Respeto de Tiers de Razonamiento (HU5)
- **Dado** el despacho de roles clasificados por complejidad,
- **Cuando** se asigna la ejecución:
  - Roles Tier 1 (`architect`, `strategy-consultant`, `code-reviewer`): se ejecutan con esfuerzo de razonamiento profundo (`reasoning_effort: high` o modelo de máxima capacidad).
  - Roles Tier 2 (`backend-dev`, `copywriter`, `performance-buyer`, `seo-specialist`, `data-analyst`, `qa-director`): se ejecutan con esfuerzo balanceado (`reasoning_effort: medium`).
  - Roles Tier 3 (ejecutores deterministas, formateadores, sincronizadores): operan con latencia mínima (`reasoning_effort: low` o fast).
- **Entonces** el orquestador valida que ningún rol crítico opere por debajo de su tier cognitivo requerido.

### Escenario 6: Evaluación Vinculante con Scorecard QA 1-10 (HU6)
- **Dado** que un entregable entra en la compuerta de Aseguramiento de Calidad,
- **Cuando** el evaluador (`qa-engineer` para software, `qa-director` para marketing/estrategia) aplica el scorecard,
- **Entonces** califica 5 dimensiones objetivas de 1 a 10 con ponderación prefijada,
- **Y** si la nota global es inferior a 8.5/10 o cualquier dimensión crítica obtiene menos de 7.0/10, el entregable queda formalmente en estado `RECHAZADO` con reporte de desvíos, impidiendo el paso a la siguiente etapa de RESPIRA®.

---

## 4. Priorización y Fases de Despliegue de Agentes Canónicos

`[Seguro]` Se establece un despliegue secuencial por fases funcionales para garantizar absorción metodológica y testeo iterativo:

| Fase | Enfoque | Agentes Canónicos Incluidos | Prioridad MoSCoW | Justificación Operativa |
|---|---|---|---|---|
| **Fase 1** | **Marketing Core** | `copywriter`, `performance-buyer`, `seo-specialist` | **Must Have** | Impacto directo e inmediato en generación de ingresos, pauta activa y posicionamiento orgánico de cuentas. |
| **Fase 2** | **Software Core** | `architect`, `backend-dev`, `code-reviewer` | **Must Have** | Blindaje de infraestructura, calidad de código, observabilidad y eliminación de bugs críticos en producción. |
| **Fase 3** | **Estrategia y Calidad** | `strategy-consultant`, `qa-director`, `data-analyst` | **Should Have** | Cierre de gobernanza integral, calibración metodológica RESPIRA® y correlación avanzada de telemetría dual. |

---

## 5. Prioridad MoSCoW por Requerimiento

| Requerimiento / Componente | Prioridad | Justificación |
|---|---|---|
| R1: Playbooks de Oro (Fase 1 y Fase 2) | **Must Have** | Requisito basal para erradicar inconsistencias en los entregables primarios. |
| R2: Heurísticas Negativas / "Qué NO Hacer" | **Must Have** | Previene errores críticos recurrentes y degradación de reputación técnica/pauta. |
| R3: Rúbricas de Evaluación Vinculante (Scorecards) | **Must Have** | Mecanismo objetivo de compuerta; elimina la subjetividad en aprobaciones QA. |
| R4: Memoria Viva y RAG en Obsidian | **Must Have** | Cumplimiento estricto del mandato de memoria empresarial dual GeboArt.Dev. |
| R5: Calibración de Tiers (`model_tier`) | **Should Have** | Optimiza costo computacional y profundidad cognitiva adaptativa. |
| R6: Biblioteca Modular `references/playbooks/` | **Should Have** | Limpieza arquitectónica para prevenir saturación de contexto en subagentes. |
| R7: Playbooks de Oro (Fase 3: Estrategia y Calidad) | **Should Have** | Completa la suite canónica de los 9 agentes principales. |
| R8: Dashboard interactivo de Scorecards en Web UI | **Could Have** | Visualización en tiempo real de métricas de calidad en plataforma web. |
| R9: Fine-tuning local de modelos open-source | **Won't Have (Iteración Actual)** | Excluido en favor de prompting estructurado, RAG en Obsidian y reasoning tiers en modelos base. |

---

## 6. Fuera de Alcance (Exclusiones Explícitas)
1. Modificación de motores LLM subyacentes o reentrenamiento de pesos (fine-tuning).
2. Alteración de las compuertas de Gobernanza Nivel 3 (la aprobación del dueño/CEO sigue siendo mandataria e inviolable).
3. Agentes no canónicos o de soporte secundario en esta iteración (se limitará estrictamente a los 9 roles canónicos de Fases 1, 2 y 3).
4. Reemplazo del plugin Local REST API de Obsidian por bases de datos vectoriales propietarias cerradas.

---

## 7. Métricas de Éxito
1. **Reducción >= 60% en ciclos de re-trabajo**: Tasa de entregables rechazados en QA disminuye de forma verificable tras la adopción de los Playbooks de Oro.
2. **100% de cumplimiento de Scorecard QA >= 8.5/10**: Ningún entregable avanza a Implementación o Despliegue sin superar el umbral objetivo en sus 5 dimensiones.
3. **0 incidentes de alucinación de hipótesis**: Cero propuestas tácticas que contradigan aprendizajes documentados en `Aprendizajes/Hipotesis-Validadas.md`.
4. **100% de adopción de Anti-Patrones**: Cero inclusiones de prácticas prohibidas en las auditorías de código y creativos de marketing.
5. **Eficiencia de Contexto**: Reducción del 35% en tokens de system prompt base mediante delegación modular a `references/playbooks/`.

---

## 8. Definition of Done (DoD)
Para dar por completada la iniciativa de Especialización de Agentes:
1. `[Seguro]` Los 9 agentes canónicos cuentan con sus Playbooks de Oro y Few-Shot documentados y validados.
2. `[Seguro]` Existe el directorio físico estructurado `references/playbooks/<rol>/` con sus guías modulares accesibles.
3. `[Seguro]` Cada agente tiene formalizada su lista de anti-patrones ("Qué NO hacer") en su instrucción canónica.
4. `[Seguro]` Los scorecards 1-10 están implementados con rúbrica explícita en las herramientas de QA (`qa-engineer` y `qa-director`).
5. `[Seguro]` El hook de lectura obligatoria de `Aprendizajes/Hipotesis-Validadas.md` está activo en el protocolo de inicio de tarea.
6. `[Seguro]` La suite de pruebas de regresión y validación de agentes aprueba al 100%.

---

## 9. Preguntas Abiertas
1. `[Probable]` ¿Se consolidarán los archivos de Playbook dentro del repositorio de código en `tete360/references/playbooks/` con sincronización automática hacia Obsidian, o se mantendrán como notas exclusivas del vault? *(Propuesta PO: Mantener código/prompts en repo e instancias de aprendizaje en vault).*
2. `[Especulando]` ¿El cálculo del Scorecard QA se automatizará mediante un script evaluador LLM-as-a-Judge o permanecerá como responsabilidad analítica del subagente QA correspondiente? *(Propuesta PO: Responsabilidad del rol QA con plantilla estructurada en Markdown).*

---

Spec lista para aprobación del dueño.
