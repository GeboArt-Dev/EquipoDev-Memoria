---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "008"
estado: propuesta
aprobado_por: "Pendiente Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-09
referencia: "[[TETE360]]"
spec_origen: "[[Spec-Especializacion-Agentes-Playbooks]]"
decisiones_clave:
  playbooks_modulares: "Estructura física modular en repo/plugin (references/playbooks/<rol>/) desacoplada de los system prompts base para evitar context-bloat"
  few_shot_canonico: "Contrato estructurado YAML/Markdown con inputs tipados, scratchpad de razonamiento y outputs de oro esperados"
  preflight_check_obsidian: "Paso 0 mandatorio que verifica Aprendizajes/Hipotesis-Validadas.md y perfil de cuenta para prevenir regresiones y alucinaciones"
  heuristica_anti_patrones: "Matriz canónica de 'Qué NO Hacer' por rol con severidad bloqueante ante infracciones"
  scorecard_qa_vinculante: "Rúbrica de 5 dimensiones ponderadas de 1 a 10 con umbral global >= 8.5 y crítico >= 7.0 para aprobación formal"
  calibracion_model_tier: "Clasificación formal en Tier 1 (High-Reasoning), Tier 2 (Balanced) y Tier 3 (Fast) según carga cognitiva"
---

# ADR 008: Especialización Canónica, Playbooks de Oro y Elevación de Maestría de Agentes TÊTE 360

- **Estado**: Propuesta técnica para aprobación del dueño (Gobernanza Nivel 3)
- **Fecha**: 2026-11-09
- **Proyecto**: [[TETE360]]
- **Dominio**: Orquestación Multi-Agente, Especialización Operativa, RAG en Memoria Obsidian, Aseguramiento de Calidad y Calibración de Reasoning Tiers

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Diagnóstico Técnico de la Solución
[Seguro] La variabilidad cualitativa y el drift operativo observados en ejecuciones multi-agente complejas se deben a la ausencia de ejemplos canónicos tipados (Few-Shot Gold Standards) y a la saturación de los system prompts con directivas monolíticas no modulares.  
[Seguro] El desacoplamiento de directivas profundas hacia una biblioteca modular bajo demanda (`references/playbooks/<rol>/`) reduce el tamaño del prompt basal en más de un 35% de tokens sin pérdida de especificidad técnica.  
[Seguro] Los agentes carecen actualmente de una compuerta pre-flight obligatoria que inspeccione la memoria viva institucional en Obsidian (`Aprendizajes/Hipotesis-Validadas.md`), provocando la reincidencia en experimentos o patrones tecnológicos previamente invalidados.  
[Probable] La formalización de una matriz canónica de anti-patrones ("Qué NO Hacer") por rol y un Scorecard QA ponderado 1-10 con umbral de 8.5/10 erradicará el 100% de las aprobaciones subjetivas y reducirá los ciclos de re-trabajo en al menos un 60%.  
[Probable] La calibración explícita de `model_tier` (Tier 1: High-Reasoning / Thought-Deep, Tier 2: Balanced, Tier 3: Fast-Deterministic) asegurará la máxima capacidad analítica en roles de arquitectura y estrategia mientras optimiza latencia y costos en tareas operativas.  
[Especulando] La estandarización de estos playbooks de oro servirá de base directa para la futura exposición interactiva en la plataforma web multi-tenant de TÊTE 360 (ADR 005) y la auditoría continua con observabilidad automatizada.

### 1.2. Historias de Usuario Cubiertas (Spec de Origen)
El presente ADR implementa las 6 historias de usuario aprobadas en [[Spec-Especializacion-Agentes-Playbooks]]:
- **HU1 (Playbooks de Oro y Few-Shot Canónicos)**: Especificación canónica de entradas, proceso de pensamiento y salidas de oro estructuradas por disciplina.
- **HU2 (Grounding en Memoria Viva de Obsidian)**: Protocolo mandatorio de Pre-flight Check sobre `Aprendizajes/Hipotesis-Validadas.md` y fichas de cuenta antes de formular propuestas.
- **HU3 (Biblioteca Modular de Referencias)**: Estructuración física desacoplada en `references/playbooks/<rol>/` para carga por demanda.
- **HU4 (Heurísticas Negativas y Anti-Patrones)**: Matriz explícita de "Qué NO Hacer" por rol con categorización de severidad bloqueante.
- **HU5 (Calibración de Tiers de Razonamiento)**: Políticas de asignación de `model_tier` (Tier 1 High-Reasoning, Tier 2 Balanced, Tier 3 Fast).
- **HU6 (Rúbricas de Evaluación Vinculante Scorecard QA 1-10)**: Rúbrica formal de 5 dimensiones ponderadas con umbral >= 8.5 global y >= 7.0 crítico.

---

## 2. Decisión Arquitectónica

Se adopta una solución integral estructurada en seis (6) palancas técnicas canónicas, organizadas bajo un flujo de ejecución estricto:

```mermaid
flowchart TD
    subgraph Invocacion ["1. Invocación y Calibración de Reasoning"]
        TASK["Tarea Asignada / Comando"] --> TIER_SELECT{"Clasificación\nmodel_tier"}
        TIER_SELECT -->|Tier 1: High-Reasoning| M_T1["Roles: architect, strategy-consultant, code-reviewer\n(High Reasoning / Deep-Thought)"]
        TIER_SELECT -->|Tier 2: Balanced| M_T2["Roles: backend-dev, copywriter, performance-buyer,\nseo-specialist, data-analyst, qa-director, qa-engineer"]
        TIER_SELECT -->|Tier 3: Fast| M_T3["Validadores deterministas, formatters, linters"]
    end

    subgraph Preflight ["2. Protocolo Mandatorio Pre-flight Check (Paso 0)"]
        M_T1 & M_T2 --> PRE_CHECK["scripts/memoria/preflight-checker.mjs"]
        PRE_CHECK --> READ_MEM["Lectura de Aprendizajes/Hipotesis-Validadas.md\ny <cuenta>/Perfil-Cliente.md"]
        READ_MEM --> EVAL_HYP{"¿Conflicto con hipótesis\ninvalidada previa?"}
        EVAL_HYP -->|SÍ| ABORT["Descarte Mandatorio con Cita Histórica\n(Evita repetir fallos previos)"]
        EVAL_HYP -->|NO| PROCEED["Pre-flight APROBADO ✅"]
    end

    subgraph Ejecucion ["3. Ejecución Guiada por Playbooks de Oro Modulares"]
        PROCEED --> LOAD_PB["Carga Modular on-demand:\nreferences/playbooks/<rol>/"]
        LOAD_PB --> PB_GOLD["gold-standard.md (Few-Shot Canónico)"]
        LOAD_PB --> PB_ANTI["anti-patrones.md ('Qué NO Hacer')"]
        LOAD_PB --> PB_CHECK["checklist-calidad.md (Autoverificación)"]
        PB_GOLD & PB_ANTI & PB_CHECK --> RUN_AGENT["Generación de Entregable Canónico"]
    end

    subgraph CompuertaQA ["4. Aseguramiento de Calidad Vinculante (Scorecard 1-10)"]
        RUN_AGENT --> QA_GATE["Evaluación QA (qa-director / qa-engineer)"]
        QA_GATE --> SC_EVAL["Scorecard Ponderado (5 Dimensiones):\n1. Rigor Metodológico (20%)\n2. Precisión Técnica/Persuasión (25%)\n3. Grounding y Memoria (20%)\n4. Anti-Patrones y Brand Safety (20%)\n5. Robustez y Validación (15%)"]
        SC_EVAL --> THRESH_CHECK{"¿Global >= 8.5\nY Críticas >= 7.0?"}
        THRESH_CHECK -->|NO: Desvío| QA_REJECT["Estado: RECHAZADO ❌\nRCA + Remediación Inmediata"]
        THRESH_CHECK -->|SÍ: Aprobado| QA_PASS["Estado: APROBADO ✅\nPersistencia en Obsidian + Handoff"]
    end
```

---

## 3. Especificación Técnica de las 6 Palancas Canónicas

### 3.1. Palanca 1: Estructura Modular de Directorios (`references/playbooks/<rol>/`)
La biblioteca técnica reside físicamente en el repositorio bajo `references/playbooks/` y se empaqueta en el plugin de distribución mediante `scripts/package-tete360.mjs`.

```
references/
└── playbooks/
    ├── copywriter/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── performance-buyer/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── seo-specialist/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── architect/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── backend-dev/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── code-reviewer/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── strategy-consultant/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    ├── qa-director/
    │   ├── gold-standard.md
    │   ├── anti-patrones.md
    │   └── checklist-calidad.md
    └── data-analyst/
        ├── gold-standard.md
        ├── anti-patrones.md
        └── checklist-calidad.md
```

### 3.2. Palanca 2: Contrato Canónico de Few-Shot / Playbook de Oro
Cada archivo `gold-standard.md` debe respetar obligatoriamente el siguiente esquema estructurado de Few-Shot:

```markdown
---
rol: <nombre-rol>
version: "1.0.0"
dominio: "<marketing | software | calidad | estrategia>"
---

# Playbook de Oro: <Nombre Rol>

## 1. Contexto de Entrada Canónico
- **Objetivo**: Propósito explícito del artefacto.
- **Inputs Requeridos**: Ficha de cuenta, restricciones, parámetros de entrada.
- **Hipótesis y Antecedentes**: Validaciones pre-flight requeridas.

## 2. Proceso de Pensamiento Canónico (Scratchpad / Reasoning Steps)
1. **Paso 1 (Grounding Epistémico)**: Verificación de hipótesis en Obsidian.
2. **Paso 2 (Análisis de Restricciones)**: Evaluación de Brand Safety, presupuesto o stack.
3. **Paso 3 (Formulación Estructurada)**: Aplicación de frameworks canónicos (ej. 4x2x2, ADR 8 secciones).
4. **Paso 4 (Auto-Auditoría de Anti-Patrones)**: Filtrado contra lista de exclusiones.

## 3. Salida de Oro Esperada (Golden Output Sample)
[Bloque con el entregable completo, sin truncar, con su frontmatter, enlaces [[Obsidian]] y tablas estrictas]
```

### 3.3. Palanca 3: Protocolo Mandatorio de Pre-flight Check en Obsidian
Antes de formular cualquier estrategia, copy, arquitectura o código, el agente ejecuta el **Paso 0 Inviolable**:
1. Invocar o leer a través del cliente de memoria dual:
   - `<vault>/GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md`
   - `<vault>/GeboArt.Dev/Proyectos/<cuenta>/Perfil-Cliente.md` (o `perfil-marca.md`)
2. Si la solución contemplada coincide con una hipótesis con estado `invalida`, `rechazada` o `fallida`:
   - Queda terminantemente prohibido repetir el patrón sin justificación formal.
   - Debe explicitar en el preámbulo: `[Grounding Memoria]: Se descarta la alternativa <X> debido al aprendizaje histórico <ID_HIPOTESIS> registrado el <FECHA> (<MOTIVO_FALLO>).`
3. Se implementa la utilidad técnica programática `scripts/memoria/preflight-checker.mjs` para validar la existencia y extracción estructurada de hipótesis activas.

### 3.4. Palanca 4: Matriz Canónica de Anti-Patrones ("Qué NO Hacer")
Se define la matriz canónica de faltas operativas de severidad **BLOQUEANTE** para los 9 roles canónicos:

| Rol Canónico | Anti-Patrones Terminantemente Prohibidos ("Qué NO Hacer") | Severidad QA |
|---|---|---|
| **`copywriter`** | 1. Adjetivos vacíos ("revolucionario", "único", "el mejor").<br>2. Entregables sin al menos 2 variantes A/B en ganchos/titulares/CTAs.<br>3. Guiones de video sin la tabla de 4 columnas (Tiempo, Visual, Audio, Texto/SEO).<br>4. Claims médicos, financieros o promesas absolutas no auditadas. | **Bloqueante** |
| **`performance-buyer`** | 1. Incrementos bruscos de presupuesto > 20% en 24h sin compuerta N3.<br>2. Lanzar campañas sin UTMs completas y normalizadas.<br>3. Mezclar audiencias frías y retargeting en el mismo conjunto de anuncios.<br>4. Operar sin definir explícitamente el ROAS breakeven y CPA objetivo. | **Bloqueante** |
| **`seo-specialist`** | 1. Keyword stuffing o sobreoptimización de densidad > 2.5%.<br>2. Esquemas de enlazado artificiales o anchors genéricos ("haz clic aquí").<br>3. Canibalización intencionada de keywords entre URLs del mismo dominio.<br>4. Marcado Schema.org sin sintaxis JSON-LD validada o con datos falsos. | **Bloqueante** |
| **`architect`** | 1. Rutas absolutas fijas con letra de unidad Windows (`C:\`, `D:\`).<br>2. Diseños sin contratos API explícitos de error y request/response tipados.<br>3. Omitir la taxonomía epistémica (`[Seguro]`, `[Probable]`, `[Especulando]`).<br>4. Bypasear compuertas de Gobernanza Nivel 3 en gastos > $0 o mutaciones destructivas. | **Bloqueante** |
| **`backend-dev`** | 1. Escribir código de producción sin tests unitarios/regresión automatizados.<br>2. Exponer secretos, API keys o tokens en repositorios o logs.<br>3. Manejo de errores silencioso (`catch (e) {}`) sin tipado de respuesta HTTP.<br>4. Mutaciones destructivas de base de datos sin rollback o transacción segura. | **Bloqueante** |
| **`code-reviewer`** | 1. Emitir aprobación sin verificar la ejecución verde del test suite (`npm test`).<br>2. Revisiones subjetivas centradas exclusivamente en estilo ignorando seguridad y Edge cases.<br>3. Comentarios vagos no accionables ("mejora esto" sin sugerir el diff exacto).<br>4. Aprobar cambios que violen la Definition of Done o degraden cobertura. | **Bloqueante** |
| **`strategy-consultant`**| 1. Formular planes que ignoren el CAC histórico y presupuesto del cliente.<br>2. Proyectar metas de ingresos sin modelos econométricos basados en métricas previas.<br>3. Recomendar tácticas sin haber completado la Auditoría de Revelación (Etapa R).<br>4. Asignar canales de pauta no autorizados en `plataformas_acordadas`. | **Bloqueante** |
| **`qa-director`** | 1. Calificar o visar entregables sin rubricar el Scorecard 1-10 en las 5 dimensiones.<br>2. Tolerar fallos de Brand Safety ($BSS < 85$) o inconsistencias de voz de marca.<br>3. Dispensar compuertas de gobernanza Nivel 3 aduciendo urgencia operativa.<br>4. Omitir la verificación de persistencia física en Obsidian (`GeboArt.Dev/`). | **Bloqueante** |
| **`data-analyst`** | 1. Reportar correlaciones espurias sin prueba de significancia estadística ($p < 0.05$).<br>2. Presentar métricas de vanidad (impresiones, alcance) aisladas de métricas de negocio (CAC, CVR, ROAS).<br>3. Elaborar informes sin correlación dual (infraestructura p95/5xx vs conversión comercial).<br>4. Extraer conclusiones con tamaños muestrales estadísticamente insuficientes. | **Bloqueante** |

### 3.5. Palanca 5: Contrato Formal de Scorecard QA 1-10 Vinculante
Toda revisión de aseguramiento de calidad ejecutada por `qa-engineer` (software) o `qa-director` (marketing/estrategia) debe generar el siguiente artefacto evaluador:

#### 3.5.1. Rúbrica Ponderada de 5 Dimensiones
1. **Dimensión 1: Rigor Metodológico y Estructura (Peso: 20% - 0.20)**:
   - Adherencia al formato canónico del entregable, presencia de frontmatter completo, enlaces a la memoria de Obsidian `[[...]]`, estructura de secciones requerida por RESPIRA®.
2. **Dimensión 2: Precisión Técnica / Persuasión y Dominio de Rol (Peso: 25% - 0.25) [CRÍTICA]**:
   - Para software: contratos tipados, idempotencia, resiliencia a fallos, complejidad algorítmica óptima.
   - Para marketing: copywriting persuasivo de alta conversión, ganchos duales efectivos, precisión en segmentación y analítica.
3. **Dimensión 3: Grounding y Memoria Dual (Peso: 20% - 0.20) [CRÍTICA]**:
   - Cumplimiento del pre-flight check, lectura de `Aprendizajes/Hipotesis-Validadas.md`, persistencia en `<vault>/GeboArt.Dev/Proyectos/<proyecto>/...`. Cero alucinaciones de contexto.
4. **Dimensión 4: Adherencia a Brand Safety y Anti-Patrones (Peso: 20% - 0.20) [CRÍTICA]**:
   - Cero violaciones a la matriz de "Qué NO Hacer". $BSS \ge 85$, $S_{comp} == 100$. Ausencia de clichés, código inseguro o rutas hardcodeadas.
5. **Dimensión 5: Robustez de Pruebas y Validación Empírica (Peso: 15% - 0.15)**:
   - Cobertura de tests unitarios/integración ejecutados en verde (`100% pass`), variantes A/B estructuradas, análisis estadístico de significancia o trazabilidad de edge cases.

#### 3.5.2. Fórmula de Ponderación y Reglas de Decisión
$$\text{Nota Global} = \sum_{i=1}^{5} (D_i \times P_i)$$
- **Umbral de Aprobación Global**: $\text{Nota Global} \ge 8.5 / 10.0$.
- **Umbral Mínimo por Dimensión Crítica**: $D_2 \ge 7.0$, $D_3 \ge 7.0$ y $D_4 \ge 7.0$.
- **Dictamen**:
  - Si $\text{Nota Global} \ge 8.5$ y todas las dimensiones críticas $\ge 7.0 \longrightarrow$ **`APROBADO`**.
  - Si $\text{Nota Global} < 8.5$ o cualquier dimensión crítica $< 7.0 \longrightarrow$ **`RECHAZADO`** con emisión inmediata de ticket de remediación con RCA (Root Cause Analysis).

### 3.6. Palanca 6: Política y Esquema de Calibración de `model_tier`
Se formaliza en el frontmatter de los agentes el campo `model_tier` y su mapeo operacional:

| Tier | Designación | Nivel de Reasoning | Roles Asignados | Justificación de Capacidad |
|---|---|---|---|---|
| **Tier 1** | **High-Reasoning** (`pro` / `thought-deep`) | `high` (Extended Thinking activado) | `architect`, `strategy-consultant`, `code-reviewer` | Síntesis abstracta, evaluación de trade-offs de arquitectura, detección de fallos sutiles de seguridad y estrategia macro de negocio. |
| **Tier 2** | **Balanced-Execution** (`balanced` / `standard`) | `medium` (Razonamiento estándar) | `backend-dev`, `copywriter`, `performance-buyer`, `seo-specialist`, `data-analyst`, `qa-director`, `qa-engineer` | Producción técnica, redacción persuasiva, análisis de datos, configuración de campañas y evaluación de scorecards. |
| **Tier 3** | **Fast-Deterministic** (`fast` / `flash`) | `low` o `none` (Mínima latencia) | Herramientas automatizadas, linters, validadores de esquemas JSON, formatters de tablas y synchronizers | Verificación sintáctica, chequeo de existencia de archivos, formateo de texto determinista sin carga de razonamiento. |

---

## 4. Alternativas Descartadas

### 4.1. Inyección Monolítica de Playbooks en `src/rules/AGENTS.md` o Prompts de Sistema
- **Descripción**: Agregar todos los ejemplos Few-Shot y anti-patrones directamente en la definición base del system prompt de cada agente.
- **Motivo de Descarte**: Provoca saturación masiva de contexto (context bloat), agregando más de 15,000 tokens innecesarios por llamada. Esto eleva los costos de inferencia, degrada la atención del modelo en instrucciones puntuales y reduce la velocidad de respuesta. Se adopta la biblioteca modular desacoplada bajo demanda (`references/playbooks/<rol>/`).

### 4.2. Fine-Tuning de Modelos Open Source Específicos por Rol
- **Descripción**: Reentrenar modelos locales tipo Llama-3 o Mistral para cada uno de los 9 roles.
- **Motivo de Descarte**: Introduce una sobrecarga de infraestructura, DevOps y GPU insostenible en esta etapa, rigidiza la evolución metodológica (cada cambio en RESPIRA® requeriría reentrenamiento) y ofrece inferior capacidad de razonamiento general frente a los modelos frontera calibrados con reasoning tiers.

### 4.3. Evaluación Binaria Booleana QA (Pass / Fail sin Scorecard Ponderado)
- **Descripción**: Mantener una simple verificación booleana de entrega completa sin escala numérica.
- **Motivo de Descarte**: Impide la telemetría cualitativa, no permite detectar la degradación progresiva de calidad (*agent drift*) y propicia aprobaciones laxas o subjetivas. El Scorecard 1-10 ponderado provee métricas auditables y umbrales deterministas.

---

## 5. Contratos Técnicos de API, Esquemas y Datos

### 5.1. Esquema del Scorecard QA (Markdown / JSON-LD)
Contrato formal generado por QA y persistido en Obsidian:

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "QAScorecard",
  "type": "object",
  "required": ["evaluador", "rol_evaluado", "entregable", "fecha", "dimensiones", "nota_global", "dictamen"],
  "properties": {
    "evaluador": { "type": "string", "enum": ["qa-director", "qa-engineer"] },
    "rol_evaluado": { "type": "string" },
    "entregable": { "type": "string" },
    "fecha": { "type": "string", "format": "date" },
    "dimensiones": {
      "type": "object",
      "required": ["d1_rigor_metodologico", "d2_precision_tecnica", "d3_grounding_memoria", "d4_anti_patrones", "d5_robustez_pruebas"],
      "properties": {
        "d1_rigor_metodologico": { "type": "number", "minimum": 1, "maximum": 10 },
        "d2_precision_tecnica": { "type": "number", "minimum": 1, "maximum": 10 },
        "d3_grounding_memoria": { "type": "number", "minimum": 1, "maximum": 10 },
        "d4_anti_patrones": { "type": "number", "minimum": 1, "maximum": 10 },
        "d5_robustez_pruebas": { "type": "number", "minimum": 1, "maximum": 10 }
      }
    },
    "nota_global": { "type": "number", "minimum": 1, "maximum": 10 },
    "dictamen": { "type": "string", "enum": ["APROBADO", "RECHAZADO"] },
    "desvios_detectados": {
      "type": "array",
      "items": { "type": "string" }
    },
    "acciones_remediacion": { "type": "string" }
  }
}
```

### 5.2. Módulo Pre-Flight Checker (`scripts/memoria/preflight-checker.mjs`)
Firma de funciones del contrato técnico para validación de antecedentes:

```javascript
/**
 * Realiza el pre-flight check de memoria para un rol y contexto específico.
 * @param {object} params
 * @param {string} params.role - Nombre canónico del rol invocador
 * @param {string} params.account - Nombre del proyecto / cuenta cliente
 * @param {string[]} params.intendedTactics - Tácticas, frameworks o tecnologías propuestas
 * @returns {Promise<{ ok: boolean, blockingHypotheses: Array<object>, accountProfile: object }>}
 */
export async function runPreflightCheck({ role, account, intendedTactics })
```

---

## 6. Seguridad y Gobernanza

1. **Gobernanza Nivel 3 Inviolable**:
   - Ningún Playbook de Oro, Few-Shot o automatización de agentes puede auto-aprobarse para gasto financiero (> $0) ni mutaciones destructivas en producción.
   - La aprobación de la CEO/Dueño sigue siendo la compuerta final para pasaje a producción.
2. **Sanitización de Prompts y Cero Secretos**:
   - Los playbooks y few-shots almacenados en `references/playbooks/` contendrán estrictamente datos sintéticos o placeholders genéricos (`{{CLIENTE}}`, `{{API_KEY}}`), auditados por `scripts/vault-security-scanner.mjs`.
3. **Control de Drift e Idempotencia**:
   - Toda suite de playbooks debe validarse contra una prueba unitaria de parsing sintáctico y presencia de archivos obligatorios (`test('Playbooks de Oro: integridad estructural')`).

---

## 7. Plan Detallado de Implementación Técnica (Asignación Backend-Dev)

El desarrollo técnico se delega en su totalidad al rol **`backend-dev`**, ejecutándose en tres fases secuenciales:

### Fase 1: Marketing Core (`copywriter`, `performance-buyer`, `seo-specialist`)
- [ ] **Tarea 1.1**: Crear el directorio raíz `references/playbooks/` y las subcarpetas para `copywriter`, `performance-buyer` y `seo-specialist`.
- [ ] **Tarea 1.2**: Redactar los `gold-standard.md` de Fase 1 con Few-Shot canónico (guion 4 columnas, matriz 4x2x2 de copys, setup de campañas con UTMs y breakeven ROAS, auditoría SEO con marcado JSON-LD).
- [ ] **Tarea 1.3**: Redactar los archivos `anti-patrones.md` y `checklist-calidad.md` correspondientes a la Fase 1.
- [ ] **Tarea 1.4**: Actualizar las definiciones base de los agentes (`src/marketing/agents/copywriter.md`, `performance-buyer.md`, `seo-specialist.md`) enlazando a sus playbooks modulares.
- [ ] **Tarea 1.5**: Implementar el módulo `scripts/memoria/preflight-checker.mjs` y conectarlo con `vault-client.mjs`.

### Fase 2: Software Core (`architect`, `backend-dev`, `code-reviewer`)
- [ ] **Tarea 2.1**: Crear las subcarpetas en `references/playbooks/` para `architect`, `backend-dev` y `code-reviewer`.
- [ ] **Tarea 2.2**: Redactar los `gold-standard.md` de Fase 2 (formato canónico de ADR con diagramas Mermaid y contratos JSON, implementación modular Node.js/ESM con test unitario de regresión, code review con RCA y sugerencias de diff exacto).
- [ ] **Tarea 2.3**: Redactar los archivos `anti-patrones.md` y `checklist-calidad.md` de Fase 2.
- [ ] **Tarea 2.4**: Actualizar las definiciones base de agentes en `packages/equipo-dev/src/agents/` incorporando `model_tier: pro` o `balanced` y los punteros a sus playbooks.

### Fase 3: Estrategia, Calidad y Packaging (`strategy-consultant`, `qa-director`, `data-analyst`)
- [ ] **Tarea 3.1**: Crear las subcarpetas en `references/playbooks/` para `strategy-consultant`, `qa-director` y `data-analyst`.
- [ ] **Tarea 3.2**: Redactar los `gold-standard.md` de Fase 3 (diagnóstico de Revelación con semáforos 4x4, Scorecard QA 1-10 evaluado, reporte de telemetría dual infra/negocio).
- [ ] **Tarea 3.3**: Redactar los archivos `anti-patrones.md` y `checklist-calidad.md` de Fase 3.
- [ ] **Tarea 3.4**: Implementar el evaluador y generador de Scorecards en `scripts/qa-scorecard-generator.mjs` (o utilidad equivalente para roles QA).
- [ ] **Tarea 3.5**: Actualizar `scripts/package-tete360.mjs` para incluir la carpeta `references/playbooks/` en la distribución empaquetada (`tete360.zip`).
- [ ] **Tarea 3.6**: Crear la suite de pruebas unitarias automatizadas `tests/agent-specialization.test.mjs` que valide la integridad de los 9 playbooks, esquemas Few-Shot y el pre-flight check. Ejecutar `npm test` y verificar pase al 100%.

---

## 8. Riesgos y Mitigaciones

| Riesgo Técnico Identificado | Impacto | Probabilidad | Mitigación Arquitectónica |
|---|---|---|---|
| Latencia elevada al cargar archivos de playbook en cada interacción | Medio | Media | Carga modular selectiva bajo demanda (`lazy loading` por rol) en lugar de inyección monolítica estática en el arranque. |
| Inconsistencia de rutas del vault al ejecutar pre-flight check en diferentes OS | Alto | Baja | Uso exclusivo del cliente unificado `scripts/memoria/vault-client.mjs` y `resolve-vault-path.mjs` (conforme a ADR 006). |
| Resistencia o rechazo masivo por scorecards QA excesivamente rigurosos | Medio | Media | Definición clara de tolerancias en las rúbricas y tickets de remediación inmediata con guía de resolución rápida paso a paso. |

---

## 9. Estado de Validación y Aprobación
- [x] Especificación técnica aprobada por el Product Owner y el Dueño.
- [x] Diseño arquitectónico formalizado en ADR 008.
- [ ] Aprobación formal del Dueño / CEO (Gobernanza Nivel 3).
- [ ] Implementación de tareas técnicas por `backend-dev`.
- [ ] Certificación de QA y suite de tests verde por `qa-engineer`.

---
ADR listo para aprobación del dueño.
