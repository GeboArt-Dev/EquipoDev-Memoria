---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "001"
estado: aprobado
aprobado_por: CEO (Aprobado en Pausa 2)
fecha_aprobacion: 2026-10-29
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Adaptar Skills a Etapas RESPIRA]]"
---

# ADR 001: Modularización de Skills por Etapas de la Metodología Oficial RESPIRA® y Motor de Prerrequisitos

- **Estado**: Propuesto para aprobación de la CEO (Pausa 2 de Gobernanza)
- **Fecha**: 2026-10-29
- **Proyecto**: [[TETE360]]
- **Dominio**: Orquestación Multi-IA, Metodología RESPIRA®, Skills Modulares, Memoria en Obsidian

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Diagnóstico Técnico de la Situación Actual
[Seguro] La plataforma TÊTE 360 opera actualmente mediante un skill macro-orquestador monolítico (`/campaign`) que encadena rígidamente las 7 fases de la metodología RESPIRA®, impidiendo la ejecución granular, la re-iteración de fases intermedias y la auditoría aislada sin re-ejecutar el pipeline completo.  
[Seguro] El desacoplamiento de la metodología en habilidades ejecutables independientes exige preservar la integridad referencial en la memoria empresarial persistente de Obsidian (`D:\EquipoDev-Memoria`), evitando estados huérfanos y garantizando el cumplimiento inquebrantable de las compuertas de Gobernanza Nivel 3 de la CEO.  
[Probable] La fragmentación de comandos sin un motor determinista de dependencias previas incrementaría el riesgo de alucinaciones en agentes posteriores (ej. estructurar arquitectura técnica en `/sistema` sin haber cerrado la narrativa o propuesta de valor en `/estructura`).  
[Probable] El reemplazo de `/campaign` por `/respira` como macro-orquestador unificado, manteniendo compatibilidad transparente hacia atrás mediante forwarding alias, evitará disrupciones en flujos de trabajo previamente asimilados por el equipo.  
[Especulando] La ejecución modular directa mediante comandos de etapa reducirá en un 40% a 50% la latencia operativa en ciclos iterativos de optimización comercial y ajustes de infraestructura.

### 1.2. Historias de Usuario Cubiertas (Spec de Origen)
El diseño adoptado cubre el 100% de las historias de usuario aprobadas por la CEO en [[Spec - Adaptar Skills a Etapas RESPIRA]]:
- **HU1 (Invocación Modular de Etapas Individuales)**: Implementación de 7 skills dedicadas (`/revelacion`, `/estructura`, `/sistema`, `/planificacion`, `/implementacion`, `/resultados`, `/alineacion`).
- **HU2 (Etapa R — Revelación)**: Auditoría comercial, técnica y de tracking con persistencia en `Perfil-Cliente.md` y semáforo multidimensional.
- **HU3 (Etapa E — Estructura)**: Generación de narrativa de marca, pilares de contenido y especificaciones UX mobile-first en `<vault>/Proyectos/<cliente>/Estructura/`.
- **HU4 (Etapa S — Sistema)**: Formalización del `ADR-Hibrido.md` con esquemas de base de datos, APIs, hashing SHA-256 para Meta/Google CAPI y webhooks CRM.
- **HU5 (Etapa P — Planificación y Bloqueo Nivel 3)**: Consolidación de backlog y detención síncrona en compuerta de aprobación de la CEO persistida en `Pendientes.md`.
- **HU6 (Etapa I — Implementación y Doble QA)**: Producción paralela de código y creativos (mínimo 2 variantes A/B) con doble certificación vinculante (`qa-engineer` + `qa-director`).
- **HU7 (Etapa R — Resultados y Telemetría Dual)**: Correlación empírica cuantitativa de latencia técnica (p95, 5xx) con performance de negocio (CAC, ROAS, CVR).
- **HU8 (Etapa A — Alineación y Memoria de Aprendizaje)**: Capitalización estructurada de hipótesis y aprendizajes contrastados en `<vault>/Proyectos/<cliente>/Aprendizajes/`.
- **HU9 (Coexistencia de Comandos)**: Articulación sinérgica entre `/respira`, `/campaign` (legacy), `/feature` (software puro) y `/fix` (hotfixes de ingeniería).

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura de **Skills Modulares Desacopladas con Motor Determinista de Prerrequisitos de Estado en Obsidian (Dependency Gate Engine) y Macro-Orquestador de Ciclo Completo `/respira`**:

```mermaid
flowchart TD
    subgraph Orquestadores ["Capa de Entrada y Orquestación"]
        CMD_RESPIRA["/respira [cliente] [meta]"]
        CMD_LEGACY["/campaign (Alias / Forwarder)"]
        CMD_FEATURE["/feature (Software Autónomo)"]
        CMD_FIX["/fix (Hotfix Autónomo)"]
    end

    CMD_LEGACY -.->|Redirige a| CMD_RESPIRA

    subgraph Motor_Dependencias ["Motor de Validación de Prerrequisitos (respira-prerequisites.mjs)"]
        DEP_ENGINE{"¿Prerrequisito Cumplido\nen Obsidian?"}
        BLOCK_PROMPT["⏸️ BLOQUEO POR DEPENDENCIA\n1. Ejecutar etapa anterior\n2. CEO aporta documentación en chat"]
    end

    subgraph Skills_Modulares ["Skills por Etapa RESPIRA®"]
        S_REV["/revelacion"]
        S_EST["/estructura"]
        S_SIS["/sistema"]
        S_PLA["/planificacion"]
        S_IMP["/implementacion"]
        S_RES["/resultados"]
        S_ALI["/alineacion"]
    end

    subgraph Boveda_Obsidian ["Memoria Persistente (D:\EquipoDev-Memoria)"]
        VAULT_PERFIL["Perfil-Cliente.md"]
        VAULT_ESTRUC["Estructura/Narrativa-y-UX.md"]
        VAULT_SISTEMA["Sistema/ADR-Hibrido.md"]
        VAULT_PLAN["Planificacion/Backlog-y-Presupuesto.md\nPendientes.md (Compuerta Nivel 3)"]
        VAULT_IMP["Implementacion/Certificado-Doble-QA.md"]
        VAULT_RES["Resultados/Reporte-Telemetria-Dual.md"]
        VAULT_ALI["Aprendizajes/Hipotesis-Validadas.md"]
    end

    CMD_RESPIRA --> S_REV
    S_REV --> VAULT_PERFIL
    VAULT_PERFIL -.-> S_EST
    
    S_EST --> DEP_ENGINE
    DEP_ENGINE -->|No| BLOCK_PROMPT
    DEP_ENGINE -->|Sí| VAULT_ESTRUC
    VAULT_ESTRUC -.-> S_SIS

    S_SIS --> DEP_ENGINE
    DEP_ENGINE -->|Sí| VAULT_SISTEMA
    VAULT_SISTEMA -.-> S_PLA

    S_PLA --> DEP_ENGINE
    DEP_ENGINE -->|Sí| VAULT_PLAN
    VAULT_PLAN -.->|Compuerta Nivel 3 Aprobada| S_IMP

    S_IMP --> DEP_ENGINE
    DEP_ENGINE -->|Sí| VAULT_IMP
    VAULT_IMP -.-> S_RES

    S_RES --> DEP_ENGINE
    DEP_ENGINE -->|Sí| VAULT_RES
    VAULT_RES -.-> S_ALI

    S_ALI --> DEP_ENGINE
    DEP_ENGINE -->|Sí| VAULT_ALI
```

### 2.1. Componentes Afectados y Archivos del Repositorio

| Ámbito | Archivo | Acción | Responsable |
|---|---|---|---|
| **Skills Modulares** | `src/marketing/skills/revelacion/SKILL.md` | Crear | `backend-dev` |
| **Skills Modulares** | `src/marketing/skills/estructura/SKILL.md` | Crear | `backend-dev` |
| **Skills Modulares** | `src/marketing/skills/sistema/SKILL.md` | Crear | `backend-dev` |
| **Skills Modulares** | `src/marketing/skills/planificacion/SKILL.md` | Crear | `backend-dev` |
| **Skills Modulares** | `src/marketing/skills/implementacion/SKILL.md` | Crear | `backend-dev` |
| **Skills Modulares** | `src/marketing/skills/resultados/SKILL.md` | Crear | `backend-dev` |
| **Skills Modulares** | `src/marketing/skills/alineacion/SKILL.md` | Crear | `backend-dev` |
| **Macro-Orquestador** | `src/marketing/skills/respira/SKILL.md` | Crear | `backend-dev` |
| **Compatibilidad** | `src/marketing/skills/campaign/SKILL.md` | Modificar (Forwarder / Alias a `/respira`) | `backend-dev` |
| **Live Dashboard** | `src/marketing/skills/campaign-panel/SKILL.md` | Modificar (Matriz R-E-S-P-I-R-A y estados) | `frontend-dev` |
| **Motor de Prerrequisitos**| `scripts/respira-prerequisites.mjs` | Crear | `backend-dev` |
| **Validador de Contratos** | `scripts/handoff-validator.mjs` | Modificar (Añadir validadores de etapas) | `backend-dev` |
| **Plantillas de Artefactos** | `templates/respira/` (7 plantillas Markdown) | Crear | `frontend-dev` |
| **Tests Automatizados** | `tests/respira-prerequisites.test.mjs` | Crear | `qa-engineer` |
| **Tests Automatizados** | `tests/respira-stages.test.mjs` | Crear | `qa-engineer` |
| **Documentación Root** | `README.md` & `package.json` | Modificar | `qa-engineer` |

---

## 3. Alternativas Descartadas

### 3.1. Alternativa 1: Monolito Paramétrico mediante Flags (`/campaign --stage=<etapa>`)
- **Descripción**: Mantener un único skill `/campaign` agregando el flag `--stage` para aislar la ejecución.
- **Razón del descarte**:  
  [Seguro] Genera una sobrecarga cognitiva innecesaria en la invocación diaria de la CEO y del equipo frente a comandos directos y memorables (`/revelacion`, `/estructura`, etc.).  
  [Seguro] Un archivo único de skill que concentre la lógica y prompts de las 7 etapas excede las buenas prácticas de mantenibilidad, aumentando el riesgo de alucinación por contaminación de contexto y dificultando el versionado granular.

### 3.2. Alternativa 2: Ejecución Permisiva sin Chequeo de Prerrequisitos (Pipeline Abierto)
- **Descripción**: Permitir que cualquier skill de etapa se ejecute en cualquier momento sin verificar artefactos previos en Obsidian, dejando la consistencia al criterio manual del operador.
- **Razón del descarte**:  
  [Seguro] Vulneraría directamente la directriz vinculante número 3 de la CEO ("Bloqueo mandatorio si falta la etapa anterior").  
  [Seguro] Produciría degradación severa en los entregables: diseñar CAPI y webhooks (`/sistema`) sin conocer los flujos ni la propuesta de valor (`/estructura`) conduce a retrabajos masivos de arquitectura y fallos de atribución publicitaria.

### 3.3. Alternativa 3: Almacenamiento de Estado en Base de Datos SQL/NoSQL Local en lugar de Obsidian
- **Descripción**: Montar SQLite o Redis local para registrar el estado de cada etapa y compuerta.
- **Razón del descarte**:  
  [Seguro] Rompe el principio fundamental de Memoria Empresarial en Obsidian como Fuente Única de Verdad (Single Source of Truth).  
  [Seguro] Añade dependencias de infraestructura y procesos daemon locales innecesarios cuando el sistema de archivos de la bóveda ya provee persistencia atómica, trazabilidad humana directa y búsqueda semántica mediante grafos.

---

## 4. Especificación de Contratos y Protocolos

### 4.1. Catálogo de Comandos y Sintaxis de Invocación

| Comando | Argumentos | Agentes Involucrados | Prerrequisito Obligatorio | Artefacto Generado en Obsidian |
|---|---|---|---|---|
| `/respira` | `[--auto-approve] <cliente>: <objetivo>` | AI COO (`operations-director`) + 9 Agentes | Ninguno (inicia ciclo) | Orquesta secuencia completa respetando artefactos previos |
| `/revelacion` | `<cliente>: <contexto / fuentes>` | `operations-director`, `strategy-consultant`, `data-analyst`, `account-lead` | Ninguno (etapa inicial) | `<vault>/Proyectos/<cliente>/Perfil-Cliente.md` |
| `/estructura` | `<cliente>: [foco]` | `creative-director`, `copywriter`, `ux-designer` | `Perfil-Cliente.md` aprobado | `<vault>/Proyectos/<cliente>/Estructura/Narrativa-y-UX.md` |
| `/sistema` | `<cliente>: [especificaciones]` | `architect`, `automation-crm`, `performance-buyer`, `backend-dev` | `Estructura/Narrativa-y-UX.md` | `<vault>/Proyectos/<cliente>/Sistema/ADR-Hibrido.md` |
| `/planificacion`| `<cliente>: [presupuesto / fechas]`| `operations-director`, `account-lead` | `Sistema/ADR-Hibrido.md` | `<vault>/Proyectos/<cliente>/Planificacion/Backlog-y-Presupuesto.md` + Bloqueo en `Pendientes.md` |
| `/implementacion`| `<cliente>: [sprint]` | `backend-dev`, `frontend-dev`, `copywriter`, `performance-buyer`, `qa-engineer`, `qa-director` | Aprobación Nivel 3 en `Pendientes.md` | `<vault>/Proyectos/<cliente>/Implementacion/Certificado-Doble-QA.md` + Código / Creativos |
| `/resultados` | `<cliente>: [ventana_tiempo]` | `data-analyst`, `performance-buyer`, `backend-dev` | Implementación certificada (`Certificado-Doble-QA.md`) | `<vault>/Proyectos/<cliente>/Resultados/Reporte-Telemetria-Dual.md` |
| `/alineacion` | `<cliente>: [foco_aprendizaje]`| `operations-director`, `strategy-consultant` | `Resultados/Reporte-Telemetria-Dual.md` | `<vault>/Proyectos/<cliente>/Aprendizajes/Hipotesis-Validadas.md` |
| `/respira-panel`| `[cliente]` (o `/campaign-panel`) | Todos (Monitor de visualización) | Ninguno | Salida formateada en Markdown / consola |

---

### 4.2. Contratos de Frontmatter y Estructura por Artefacto

#### A. Contrato Etapa R: `<vault>/Proyectos/<cliente>/Perfil-Cliente.md`
```yaml
---
tipo: perfil-cliente
proyecto: "<cliente>"
etapa_respira: "Revelacion"
estado: "completado" # completado | propuesto
fecha: "YYYY-MM-DD"
plan_recomendado: "Starter" # Starter | Performance | Brand-Dominance | Hibrido-360
madurez_comercial:
  propuesta_valor: "Verde" # Verde | Amarillo | Rojo
  canales_performance: "Amarillo"
  embudos_conversion: "Rojo"
  crm_retencion: "Rojo"
madurez_tecnica:
  stack_arquitectura: "Amarillo"
  ux_usabilidad: "Verde"
  calidad_seguridad: "Amarillo"
  rendimiento_escalabilidad: "Verde"
tags: ["<cliente>", "revelacion", "perfil"]
---
```
**Secciones Requeridas en el Cuerpo**:
1. `## 1. Resumen Ejecutivo y Línea Base Empírica`
2. `## 2. Auditoría Comercial (4 Ejes)`
3. `## 3. Auditoría Técnica e Infraestructura (4 Ejes)`
4. `## 4. Diagnóstico por Semáforo y Cuellos de Botella`
5. `## 5. Recomendación Formal de Plan y Próximos Pasos`

---

#### B. Contrato Etapa E: `<vault>/Proyectos/<cliente>/Estructura/Narrativa-y-UX.md`
```yaml
---
tipo: estructura
proyecto: "<cliente>"
etapa_respira: "Estructura"
estado: "completado"
fecha: "YYYY-MM-DD"
referencia_revelacion: "[[Perfil-Cliente]]"
tags: ["<cliente>", "estructura", "branding", "ux"]
---
```
**Secciones Requeridas en el Cuerpo**:
1. `## 1. Posicionamiento Estratégico y Propuesta de Valor Única (UVP)`
2. `## 2. Narrativa de Marca, Tono de Voz y Pilares de Contenido`
3. `## 3. Big Idea y Concepto de Campaña`
4. `## 4. Arquitectura de Experiencia de Usuario (Flujos Mobile-First)`
5. `## 5. Wireframes de Pantallas Críticas y Design Tokens`

---

#### C. Contrato Etapa S: `<vault>/Proyectos/<cliente>/Sistema/ADR-Hibrido.md`
```yaml
---
tipo: adr-hibrido
proyecto: "<cliente>"
etapa_respira: "Sistema"
estado: "propuesto" # propuesto | aprobado
fecha: "YYYY-MM-DD"
referencia_estructura: "[[Estructura/Narrativa-y-UX]]"
seguridad_pii: "SHA-256"
tags: ["<cliente>", "sistema", "adr-hibrido", "tracking"]
---
```
**Secciones Requeridas en el Cuerpo**:
1. `## 1. Contexto y Objetivos del Sistema Híbrido`
2. `## 2. Arquitectura de Software y Modelado de Datos (Esquemas)`
3. `## 3. Contratos de API y Endpoints de Integración`
4. `## 4. Especificación Server-Side CAPI (Meta / Google) con Algoritmo SHA-256 para PII`
5. `## 5. Mapeo de Eventos y Webhooks hacia CRM (HubSpot / Klaviyo)`

---

#### D. Contrato Etapa P: `<vault>/Proyectos/<cliente>/Planificacion/Backlog-y-Presupuesto.md`
```yaml
---
tipo: planificacion
proyecto: "<cliente>"
etapa_respira: "Planificacion"
estado: "esperando_aprobacion_ceo" # esperando_aprobacion_ceo | aprobado
bloqueo_id: "BLK-RESPIRA-<cliente>-<YYYYMMDD>"
fecha: "YYYY-MM-DD"
presupuesto_total_usd: 0.00
tags: ["<cliente>", "planificacion", "gobernanza-n3"]
---
```
**Mecanismo Concurrente en `Pendientes.md`**:
```markdown
- [ ] ⏸️ **Compuerta Nivel 3 [BLK-RESPIRA-<cliente>-<YYYYMMDD>]** (YYYY-MM-DD) | Etapa: **PLANIFICACIÓN** | Cuenta: **<cliente>**
  - Motivo: Aprobación de Backlog Consolidado, Presupuesto y Asignación de Recursos
  - Estado: Esperando aprobación de la CEO
```

---

#### E. Contrato Etapa I: `<vault>/Proyectos/<cliente>/Implementacion/Certificado-Doble-QA.md`
```yaml
---
tipo: certificacion-qa
proyecto: "<cliente>"
etapa_respira: "Implementacion"
estado: "APROBADO" # APROBADO | RECHAZADO
fecha: "YYYY-MM-DD"
cobertura_tests_software: 100 # Porcentaje
auditoria_politicas_ads: "100% CUMPLIMIENTO" # 100% CUMPLIMIENTO | RECHAZADO
variantes_ab_creativos: 2 # Mínimo 2 requeridas
tags: ["<cliente>", "implementacion", "doble-qa"]
---
```
**Secciones Requeridas en el Cuerpo**:
1. `## 1. Alcance de la Implementación (Software y Marketing)`
2. `## 2. Dictamen de QA de Software (qa-engineer)` (Suite de tests, contratos)
3. `## 3. Dictamen de QA de Políticas de Anuncios (qa-director)` (Meta/Google Ads compliance)
4. `## 4. Matriz de Variantes A/B Producidas`
5. `## 5. Veredicto Final de Habilitación para Despliegue`

---

#### F. Contrato Etapa R (Resultados): `<vault>/Proyectos/<cliente>/Resultados/Reporte-Telemetria-Dual.md`
```yaml
---
tipo: reporte-resultados
proyecto: "<cliente>"
etapa_respira: "Resultados"
estado: "completado"
fecha: "YYYY-MM-DD"
metricas_clave:
  p95_ms: 180
  error_rate_5xx_pct: 0.02
  cac_usd: 12.50
  roas: 4.2
  cvr_pct: 3.8
tags: ["<cliente>", "resultados", "telemetria-dual"]
---
```
**Secciones Requeridas en el Cuerpo**:
1. `## 1. Resumen Ejecutivo del Periodo Evaluado`
2. `## 2. Telemetría de Infraestructura y Rendimiento Web (p95, 5xx, Web Vitals)`
3. `## 3. Métricas de Performance Comercial (CAC, ROAS, Conversión, LTV)`
4. `## 4. Matriz de Correlación Dual (Impacto Técnico sobre Negocio)`
5. `## 5. Anomalías Detectadas y Recomendaciones de Ajuste`

---

#### G. Contrato Etapa A: `<vault>/Proyectos/<cliente>/Aprendizajes/Hipotesis-Validadas.md`
```yaml
---
tipo: aprendizaje
proyecto: "<cliente>"
etapa_respira: "Alineacion"
estado: "consolidado"
fecha: "YYYY-MM-DD"
certeza_epistemica: "[Seguro]" # [Seguro] | [Probable] | [Especulando]
tags: ["<cliente>", "aprendizaje", "hipotesis-validadas"]
---
```
**Secciones Requeridas en el Cuerpo**:
1. `## 1. Hipótesis Inicial Formulada`
2. `## 2. Datos Empíricos Observados (Resultados Cuantitativos)`
3. `## 3. Aprendizaje Institucional Validado`
4. `## 4. Decisión Estratégica Adoptada (Escalar / Iterar / Descartar)`

---

## 5. Motor Determinista de Prerrequisitos de Estado

### 5.1. Matriz de Dependencias Cruzadas

```text
Etapa Solicitada   | Prerrequisito Requerido                 | Archivo en Bóveda Obsidian
-------------------|-----------------------------------------|-------------------------------------------------------
/revelacion        | Ninguno                                 | (Punto de entrada inicial)
/estructura        | Revelación Completada                   | <vault>/Proyectos/<cliente>/Perfil-Cliente.md
/sistema           | Estructura Completada                   | <vault>/Proyectos/<cliente>/Estructura/Narrativa-y-UX.md
/planificacion     | Sistema Diseñado (ADR Híbrido)          | <vault>/Proyectos/<cliente>/Sistema/ADR-Hibrido.md
/implementacion    | Planificación Aprobada por la CEO (N3)  | <vault>/Proyectos/<cliente>/Pendientes.md (Checkbox [x])
/resultados        | Implementación y Doble QA Aprobado      | <vault>/Proyectos/<cliente>/Implementacion/Certificado-Doble-QA.md
/alineacion        | Resultados Evaluados (Telemetría Dual)  | <vault>/Proyectos/<cliente>/Resultados/Reporte-Telemetria-Dual.md
```

### 5.2. Algoritmo de Bloqueo y Recuperación Flexible
El motor `scripts/respira-prerequisites.mjs` implementa la siguiente lógica determinista:

1. **Inspección de Artefacto Predecesor**:
   - Comprueba si el archivo físico existe en la ruta canónica del cliente.
   - Parsea el frontmatter YAML y valida que el campo `estado` sea válido (`completado`, `aprobado` o `APROBADO`).
   - Para la etapa de `/implementacion`, verifica además que en `Pendientes.md` no existan compuertas abiertas (`- [ ] ⏸️ **Compuerta Nivel 3...**`) para el ID de bloqueo correspondiente.
2. **Respuesta en caso de Incumplimiento**:
   - Emite una alerta de bloqueo con formato unificado en consola:
     ```text
     ================================================================================
     ⏸️ ETAPA BLOQUEADA POR FALTA DE PRERREQUSITO — METODOLOGÍA RESPIRA®
     ================================================================================
     Etapa solicitada: <Etapa>
     Cliente / Proyecto: <Cliente>
     Prerrequisito faltante: <Ruta de Archivo Esperado>
     
     Para continuar, elige una de las siguientes opciones:
     1. Ejecuta primero la etapa previa requerida: /<comando_previo>
     2. Si ya cuentas con información previa externa, comparte la documentación
        o brief directamente en este chat para generar el artefacto base.
     ================================================================================
     ```
   - La ejecución se suspende de inmediato sin alterar el estado del proyecto ni emitir handoffs huérfanos.

---

## 6. Seguridad, Gobernanza y Manejo de Datos Sensibles

### 6.1. Aislamiento y Control de Inyecciones
[Seguro] Las rutas a la bóveda son saneadas mediante normalización estricta (`path.resolve` y verificación contra la ruta base de la bóveda `D:\EquipoDev-Memoria`) para impedir ataques de directory traversal (`../`).

### 6.2. Política de Cero Secretos en Memoria Persistente y Repositorios
[Seguro] Queda terminantemente prohibido almacenar API keys, access tokens, credenciales SMTP o passwords de Meta/Google Ads en los artefactos de Obsidian o en los repositorios Git.  
[Seguro] Toda especificación de eventos en `/sistema` que transmita PII (Personally Identifiable Information) hacia Meta CAPI o Google Enhanced Conversions exige normalización previa (trim + lowercase) y hashing criptográfico irreversible mediante **SHA-256** antes de cualquier serialización en red.

### 6.3. Gobernanza Nivel 3 (Compuertas Síncronas)
[Seguro] El avance desde `/planificacion` hacia `/implementacion` está estrictamente condicionado a la firma de la CEO. Ningún proceso en segundo plano ni agente de IA puede auto-aprobarse este paso salvo que se suministre explícitamente el flag `--auto-approve` autorizado por el dueño.

---

## 7. Plan de Implementación y Asignación de Tareas

El plan se estructura en tareas atómicas asignadas unívocamente a los tres roles de ejecución de acuerdo a la matriz de responsabilidades:

### Fase 1: Motor Central de Dependencias y Contratos (backend-dev)
- **T1.1 [backend-dev]**: Crear `scripts/respira-prerequisites.mjs` implementando la función `validateStagePrerequisites(vaultPath, project, stage)` con validación de frontmatter, existencia de archivos y resolución de bloqueos Nivel 3 en `Pendientes.md`.
- **T1.2 [backend-dev]**: Actualizar `scripts/handoff-validator.mjs` para validar exhaustivamente los contratos de las 7 etapas según la especificación de la Sección 4.2.
- **T1.3 [backend-dev]**: Crear las 7 skills modulares en `src/marketing/skills/` (`revelacion`, `estructura`, `sistema`, `planificacion`, `implementacion`, `resultados`, `alineacion`) con sus respectivos metadatos, prompts de especialistas y validaciones de prerrequisitos.
- **T1.4 [backend-dev]**: Crear el macro-orquestador `src/marketing/skills/respira/SKILL.md` y actualizar `src/marketing/skills/campaign/SKILL.md` como alias forwarder hacia `/respira`.

### Fase 2: Formateo de Plantillas, Live Dashboard y Accesibilidad (frontend-dev)
- **T2.1 [frontend-dev]**: Crear las 7 plantillas canónicas de artefactos Markdown en `templates/respira/` asegurando estructura jerárquica limpia, compatibilidad mobile-first en Obsidian y tablas de fácil lectura.
- **T2.2 [frontend-dev]**: Actualizar `src/marketing/skills/campaign-panel/SKILL.md` (y crear puntero `respira-panel`) para visualizar en tiempo real la matriz de 7 etapas R-E-S-P-I-R-A, estado por disciplina (Marketing vs Software) y compuertas Nivel 3.
- **T2.3 [frontend-dev]**: Asegurar que los dashboards de consola y salidas visuales cumplan con el estándar de legibilidad y accesibilidad (WCAG 2.1 AA en contrastes textuales de consola y emojis de estado deterministas: `○`, `●`, `⏸`, `✔`, `✖`).

### Fase 3: Suite de Pruebas, Cobertura y Documentación (qa-engineer)
- **T3.1 [qa-engineer]**: Crear la suite automatizada `tests/respira-prerequisites.test.mjs` verificando el bloqueo ante archivos ausentes, desbloqueo tras generar artefactos válidos y verificación de firma Nivel 3.
- **T3.2 [qa-engineer]**: Crear `tests/respira-stages.test.mjs` validando la consistencia de contratos de frontmatter y secciones obligatorias para las 7 etapas.
- **T3.3 [qa-engineer]**: Ejecutar pruebas de no regresión para confirmar que `/feature` y `/fix` continúan operando sin interferencias.
- **T3.4 [qa-engineer]**: Actualizar `README.md` del repositorio y `package.json` integrando los nuevos comandos de test en `npm test`.

---

## 8. Riesgos y Consecuencias

### 8.1. Consecuencias Positivas
- **Modularidad Total**: Capacidad de auditar o re-ejecutar etapas aisladas (ej. re-testear `/resultados` tras cambios en la infraestructura) sin disparar ejecuciones completas innecesarias.
- **Gobernanza Blindada**: Imposibilidad técnica de avanzar a despliegue o gasto publicitario sin la validación previa de la CEO y la doble certificación QA.
- **Trazabilidad Institucional Inmutable**: Toda la evolución comercial y técnica queda registrada en artefactos estructurados en la memoria colectiva de Obsidian.
- **Cero Regresiones**: Convivencia armónica garantizada entre `/respira`, `/campaign` (legacy), `/feature` y `/fix`.

### 8.2. Consecuencias Negativas y Mitigaciones
- **Fricción por Dependencias Estrictas**: Si un operador olvida correr la etapa previa, la ejecución se detiene.  
  *Mitigación*: El mensaje de error es altamente descriptivo y ofrece la opción 2 (ingerir brief/documentación externa directamente en el chat para crear el artefacto de inmediato).
- **Mantenimiento de 8 Archivos de Skill en lugar de 1**: Incremento en la cantidad de definiciones de skills.  
  *Mitigación*: Se centraliza la lógica común en `scripts/respira-prerequisites.mjs` y `scripts/handoff-validator.mjs`, manteniendo los archivos `SKILL.md` limpios y enfocados en su disciplina.

---

Proyecto: [[TETE360]]  
ADR listo para aprobación del dueño.
