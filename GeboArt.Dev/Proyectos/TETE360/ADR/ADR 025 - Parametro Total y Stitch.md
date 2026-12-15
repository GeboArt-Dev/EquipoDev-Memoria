---
tags: [TETE360, adr]
tipo: adr
proyecto: TETE360
numero: "025"
estado: aprobado
aprobado_por: "Dueño / CEO (Spec aprobada)"
fecha: 2026-12-14
semver_objetivo: "0.13.0"
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Ejecucion Total y Stitch]]"
decisiones_clave:
  ejecucion_total: "Nuevo skill src/marketing/skills/ejecucion-total/SKILL.md con protocolo de consenso en 5 pasos (roles afectados -> operations-director -> validación IA principal), clasificación A/B/C y salvaguardas Nivel 3 inviolables"
  integracion_comandos: "Soporte del parámetro --total en /origen, /respira, /seo, /trend-hunter, /dev, /feature y /devfix con trazabilidad en Acta de Consenso e Informe de Ejecución Total"
  google_stitch_mcp: "Integración opcional de Google Stitch MCP en ux-designer (bocetos y Prompt Pack Stitch), preferencia por proyecto en UX/Preferencias-Diseno.md, referencia visual en frontend-dev y bloqueo anti-código-exportado en code-reviewer"
  sanitizacion_antigravity: "Eliminación de frontmatter skills: y resolución de tokens {{...}} para target Antigravity en scripts/package-tete360.mjs y scripts/update-plugin-local.mjs manteniendo intactos los targets Claude y Codex"
  empaquetado_v0_13_0: "Suite tests/ejecucion-total.test.mjs, bump SemVer a 0.13.0, actualización de CHANGELOG.md, README.md y nota notas-de-version/v0.13.0.md validada para usuario final"
---

# ADR 025: Parámetro `--total` (Ejecución Total por Consenso) y Bocetos con Google Stitch (`v0.13.0`)

- **Estado**: Aprobado (formalizado desde Spec aprobada)
- **Fecha**: 2026-12-14
- **Proyecto**: [[TETE360]]
- **Spec de Origen**: [[Spec - Ejecucion Total y Stitch]]
- **Versión Objetivo**: `0.13.0` (SemVer MINOR; versión previa verificada en `package.json`: `0.12.0`)
- **Dominio**: Orquestación Multi-Agente, Gobernanza por Consenso, Flujos UX con Google Stitch MCP, Empaquetado Multi-Harness y Control de Calidad

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Pre-flight Check en Memoria (`Aprendizajes/Hipotesis-Validadas.md`)
[Seguro] Se ejecutó el Paso 0 de verificación pre-flight sobre `Aprendizajes/Hipotesis-Validadas.md`. La hipótesis institucional vigente `[HV-FE-001]` establece la adopción de primitivas web estándar y la carga modular bajo demanda para evitar saturación de contexto y dependencias JS bloqueantes en frontend. Este ADR respeta íntegramente `[HV-FE-001]` al restringir Google Stitch a referencia visual en `ux-designer` y `frontend-dev`, prohibiendo la copia directa de HTML/CSS/JSX exportado y manteniendo la prevalencia de `design-system/<proyecto>/MASTER.md` y del ADR técnico del proyecto. No existen aprendizajes invalidados que contraindiquen las decisiones de [[Spec - Ejecucion Total y Stitch]].

### 1.2. Diagnóstico Técnico
[Seguro] Actualmente los flujos de TÊTE 360 (`/dev`, `/feature`, `/respira`) alternan entre un modo supervisado con pausas intermedias humanas y modos continuos (`--no-pause`, `--auto-approve`) donde cada rol adopta supuestos unilaterales sin un protocolo estructurado de escucha entre especialistas, arbitraje del orquestador y validación por la IA principal.  
[Seguro] En el submódulo `packages/equipo-dev/src`, `agents/ux-designer.md` declara `skills: ui-ux-pro-max:ui-ux-pro-max` en su frontmatter y usa los tokens `{{AGENT_GUIDE_FILE}}`, `{{CMD_TOOL}}`, `{{SEARCH_TOOL}}` y `{{UX_SEARCH_LOCATION}}` en su cuerpo. Mientras `scripts/claude-agent-transform.mjs` reconstruye el frontmatter y sustituye `CLAUDE_TOKENS` para Claude Code, `sanitizeAgentBuffer` en `scripts/package-tete360.mjs` únicamente filtra nombres de herramientas para Antigravity, dejando intactos la línea `skills:` (incompatible con el registro de Google Antigravity) y los tokens `{{...}}` en `dist/tete360/agents/`.  
[Probable] Formalizar el modificador `--total` mediante una skill dedicada (`ejecucion-total`) articulada con `operations-director`, junto con la integración opcional y no bloqueante de Google Stitch MCP y la sanitización completa del target Antigravity, eliminará fricciones en ejecuciones autónomas sin relajar ninguna compuerta de Gobernanza Nivel 3 ni exponer credenciales.  
[Especulando] La disponibilidad de un Prompt Pack Stitch y de `Preferencias-Diseno.md` por proyecto reducirá los ciclos de iteración visual temprana en features con interfaz sin comprometer la calidad del código producido por `frontend-dev`.

### 1.3. Decisiones Aprobadas Cubiertas (Spec de Origen)
Este ADR formaliza exactamente las decisiones **A1–A4** y las especificaciones **B1–B8** y **C1–C6** de [[Spec - Ejecucion Total y Stitch]] sin añadir alcance nuevo:
- **A1 (Invocación y triage)**: Parámetro `--total` aplicable a `/origen`, `/respira`, `/dev`, `/feature`, `/devfix`, `/seo` y `/trend-hunter`, manteniendo triage selectivo (`Necesito: ✅ / No necesito: ❌`) e incorporación dinámica (`➕ Incorporado: <rol>: <motivo>`).
- **A2 (Gobernanza Nivel 3)**: Única pausa bloqueante (pauta `> $0`, despliegue a producción, operaciones destructivas, `commit` y `push`), dejando las acciones preparadas en `Pendientes.md`.
- **A3 (Mecanismo de consenso y decisión)**: Escucha de roles afectados $\rightarrow$ decisión de `operations-director` (u orquestador raíz en Equipo-Dev standalone) $\rightarrow$ validación (`CONFIRMADA` / `OBJETADA`) por la IA principal.
- **A4 (Google Stitch MCP)**: Oferta única por proyecto cuando la feature tiene interfaz y Stitch no está conectado, persistida en `UX/Preferencias-Diseno.md`, usada por `ux-designer` y consumida exclusivamente como referencia visual por `frontend-dev`.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura declarativa dividida en dos frentes coordinados:
1. **Protocolo de Ejecución Total (`--total`) en TÊTE 360 y Equipo-Dev**: centrado en la nueva skill `src/marketing/skills/ejecucion-total/SKILL.md`, propagada a las skills de orquestación y al rol `operations-director` como decisor del Paso 2, con trazabilidad obligatoria en `Decisiones/Acta de Consenso - <slug>.md` e `Informe - Ejecucion Total - <slug>.md`.
2. **Flujo Visual con Google Stitch MCP y Sanitización Antigravity**: centrado en `packages/equipo-dev/src/agents/{ux-designer,frontend-dev,code-reviewer}.md`, las skills `{dev,feature,devfix,dev-rules}/SKILL.md`, y el pipeline de empaquetado/sincronización (`scripts/package-tete360.mjs` y `scripts/update-plugin-local.mjs`) preservando intactos los targets Claude y Codex.

### 2.1. Diagrama de Flujo: Protocolo `--total` y Oferta Stitch

```mermaid
flowchart TD
    IN["Comando con --total\n(/origen, /respira, /dev, /feature, /devfix, /seo, /trend-hunter)"] --> TRIAGE["Triage Selectivo\nNecesito: ✅ / No necesito: ❌"]
    TRIAGE --> UI{"¿Feature con UI?"}
    UI -->|Sí| PREF["Leer UX/Preferencias-Diseno.md\n+ Detectar Stitch MCP"]
    UI -->|No| EXEC
    PREF --> STITCH{"¿Stitch conectado?"}
    STITCH -->|Sí| UX_S["ux-designer usa Stitch\n(o emite Prompt Pack Stitch)"]
    STITCH -->|No| STITCH_NP["--total: no bloquea\nRegistra oferta en informe final"]
    UX_S --> EXEC
    STITCH_NP --> EXEC

    EXEC["Ejecución continua de flujos"] --> DEC{"¿Requiere decisión?"}
    DEC -->|Tipo B: Nivel 3| PEND["Preparar en Pendientes.md\n(Bloqueante para firma del dueño)"]
    DEC -->|Tipo C: Insumo externo| PEND_C["Registrar en Pendientes.md\ny continuar con lo independiente"]
    DEC -->|Tipo A: Técnica / Operativa / Creativa| P1["Paso 1: Escucha\n(1-3 roles, máx. 8 líneas c/u)"]
    P1 --> P2["Paso 2: Propuesta\n(operations-director / orquestador raíz)"]
    P2 --> P3["Paso 3: Validación IA Principal\n(Checklist 5 criterios)"]
    P3 -->|CONFIRMADA| P5["Paso 5: Acta de Consenso - <slug>.md\n+ Sección en Spec/UX/ADR"]
    P3 -->|OBJETADA| P4["Paso 4: Conciliación (1 ronda)\nSi persiste: opción más reversible\n+ 'Revisable por el dueño'"]
    P4 --> P5
    P5 --> CLOSE["Cierre: Informe - Ejecucion Total - <slug>.md"]
```

### 2.2. Componentes Afectados y Archivos a Crear / Modificar

| Bloque Spec | Archivo | Acción | Responsable |
| :--- | :--- | :--- | :--- |
| **B1** | `src/marketing/skills/ejecucion-total/SKILL.md` | Crear (nueva skill con 8 secciones obligatorias) | `backend-dev` |
| **B2** | `src/marketing/skills/origen/SKILL.md` | Modificar (2 líneas de sintaxis + sección `--total` preservando texto) | `backend-dev` |
| **B3** | `src/marketing/skills/respira/SKILL.md` | Modificar (sintaxis `--total` + reglas Etapa P y Etapa I) | `backend-dev` |
| **B4** | `src/marketing/skills/seo/SKILL.md` | Modificar (sección corta `--total` referenciando `ejecucion-total`) | `backend-dev` |
| **B4** | `src/marketing/skills/trend-hunter/SKILL.md` | Modificar (sección corta `--total` referenciando `ejecucion-total`) | `backend-dev` |
| **B5** | `src/marketing/skills/comandos/SKILL.md` | Modificar (fila o sección `Modificador --total`) | `backend-dev` |
| **B5** | `src/marketing/skills/marketing-rules/SKILL.md` | Modificar (nueva regla numerada `"Modo Total y Protocolo de Decisión por Consenso"`) | `backend-dev` |
| **B6** | `src/marketing/agents/operations-director.md` | Modificar (añadir únicamente sección `"Decisor en Modo Total"`) | `backend-dev` |
| **B7** | `tests/ejecucion-total.test.mjs` | Crear (suite `node:test` + `assert` con aserciones B7) | `backend-dev` / `qa-engineer` |
| **B7, B8** | `package.json` | Modificar (registrar test en `scripts.test` y bump `"version": "0.13.0"`) | `backend-dev` |
| **B8** | `CHANGELOG.md` | Modificar (entrada `## [v0.13.0] - 2026-12-14`) | `backend-dev` |
| **B8** | `README.md` | Modificar (tabla releases `v0.13.0`/`v0.12.0` y enlaces descarga directa) | `backend-dev` |
| **B8** | `notas-de-version/v0.13.0.md` | Crear (nota para usuario final validada por CLI) | `backend-dev` |
| **B8** | `tests/release-notes-integration.test.mjs` | Modificar (alinear versión esperada `0.13.0` y tabla README) | `backend-dev` / `qa-engineer` |
| **C1** | `packages/equipo-dev/src/agents/ux-designer.md` | Modificar (sección Stitch MCP + ítem 13 y trazabilidad ítem 12) | `backend-dev` |
| **C2** | `packages/equipo-dev/src/agents/frontend-dev.md` | Modificar (regla Stitch solo referencia visual) | `backend-dev` |
| **C3** | `packages/equipo-dev/src/agents/code-reviewer.md` | Modificar (hallazgo bloqueante ante código Stitch pegado) | `backend-dev` |
| **C4** | `packages/equipo-dev/src/skills/dev/SKILL.md` | Modificar (`--total`, Modo Total/Consenso, 2.0 Oferta Stitch) | `backend-dev` |
| **C4** | `packages/equipo-dev/src/skills/feature/SKILL.md` | Modificar (`--total`, Modo Total/Consenso, 2.0 Oferta Stitch) | `backend-dev` |
| **C5** | `packages/equipo-dev/src/skills/devfix/SKILL.md` | Modificar (`--total`, Protocolo de Decisión técnica, cabecera) | `backend-dev` |
| **C5** | `packages/equipo-dev/src/skills/dev-rules/SKILL.md` | Modificar (sección breve `"Modo Total"`) | `backend-dev` |
| **C6** | `scripts/package-tete360.mjs` | Modificar (`sanitizeAgentBuffer` para target Antigravity) | `backend-dev` |
| **C6** | `scripts/update-plugin-local.mjs` | Modificar (preservar fuentes para Claude/Codex y sanitización Antigravity) | `backend-dev` |
| **Índice** | `<vault>/GeboArt.Dev/Proyectos/TETE360/TETE360.md` | Modificar (enlazar ADR 025) | `architect` |

---

## 3. Decisión de Stack Visual y UI

[Seguro] Esta feature no incorpora pantallas web ni componentes de frontend ejecutables dentro del repositorio de `TETE360` (cuyo stack de runtime es Node.js 22 LTS ESM puro y archivos Markdown de agentes/skills). En consecuencia, no se autorizan dependencias npm de UI o gráficos para el repositorio.  
[Seguro] En su lugar, la arquitectura formaliza la **integración opcional de Google Stitch MCP** en el flujo de diseño UI/UX de los proyectos gestionados:
- `ux-designer` mantiene la selección dinámica del stack visual, la consulta obligatoria a `ui-ux-pro-max` (`search.py`), la prioridad de `design-system/<proyecto>/MASTER.md` y la conformidad con WCAG 2.1 AA y primitivas Baseline (`[HV-FE-001]`).
- Los bocetos generados en Stitch actúan únicamente como artefacto exploratorio de referencia visual (capturas + `projectId`/`screenId` en `<vault>/GeboArt.Dev/Proyectos/<proyecto>/UX/Bocetos/<feature>/`), preservando el Layout Shell y los tokens de `MASTER.md` del proyecto destino sobre cualquier propuesta de Stitch.

---

## 4. Alternativas Descartadas

### 4.1. Reutilizar `--no-pause` / `--auto-approve` sin Protocolo de Consenso
- **Motivo de Descarte**: En `--no-pause`, cada subagente adopta supuestos unilaterales aislados. Para decisiones transversales entre marketing y software en `--total`, la ausencia de escucha multi-rol, propuesta del `operations-director` y validación de la IA principal rompe la coherencia con la memoria del proyecto y deja decisiones sin trazabilidad en `Decisiones/`.

### 4.2. Permitir la Copia o Exportación de Código HTML/CSS/JSX desde Google Stitch
- **Motivo de Descarte**: Viola `[HV-FE-001]` y las directivas de `frontend-dev` y `architect`. El código exportado de herramientas de prototipado introduce utilidades externas (como `cdn.tailwindcss.com`), colores hexadecimales fuera de `design-system/<proyecto>/MASTER.md` e incoherencias con el stack autorizado en el ADR del proyecto.

### 4.3. Aplicar Resolución de Tokens de Antigravity Directamente sobre el Buffer Compartido con Claude y Codex
- **Motivo de Descarte**: En `scripts/package-tete360.mjs`, el mapa `files` alimenta primero a Antigravity (`dist/tete360`) y posteriormente a `claudeFiles` y `codexFiles`. Si `sanitizeAgentBuffer` sustituyera `{{CMD_TOOL}}` o `{{AGENT_GUIDE_FILE}}` con valores de Antigravity sobre el mapa compartido `files`, `transformAgentForClaude` y la transformación de Codex no encontrarían los placeholders originales `{{...}}` y fallarían las aserciones de `tests/claude-code-compatibility.test.mjs`.

---

## 5. Contratos de Archivos, Esquemas y Sanitización

Dado que el dominio de `TETE360` es un sistema multi-agente basado en Markdown, Node.js ESM y compilación de plugins, los contratos formales definen esquemas de frontmatter, estructuras obligatorias de documentos, reglas de CLI/flags y transformaciones deterministas de empaquetado.

### 5.1. Contratos de Nueva Skill `src/marketing/skills/ejecucion-total/SKILL.md` (B1)

#### Contrato de Frontmatter (YAML)
```yaml
---
name: ejecucion-total
description: "Protocolo del parámetro --total: ejecución completa de una solicitud sin pausas de aprobación; las decisiones se resuelven por consenso (roles afectados → operations-director → validación de la IA principal) y Nivel 3 sigue bloqueante. Se carga cuando cualquier comando incluye --total."
---
```

#### Estructura de 8 Secciones Obligatorias
1. **Sintaxis**:
   - Comandos admitidos: `/origen --total [--no-respira] <cliente>: <solicitud>`, `/respira --total`, `/dev --total`, `/feature --total`, `/devfix --total`, `/seo --total`, `/trend-hunter --total` y reanudación `continuemos con X --total`.
   - Normalización de flag: insensible a mayúsculas/minúsculas, válido en cualquier posición de la línea, extraído de la descripción neta antes de pasarla a los roles. Precedencia: `--total` > `--no-pause` / `--auto-approve`.
2. **Ficha de despacho**:
   - Cabecera textual obligatoria: `Modo: Total / Consenso (aprobaciones sustituidas por Protocolo de Decisión; Nivel 3 sigue bloqueante)`.
   - Línea obligatoria dentro de la ficha estándar: `⏸️ GOBERNANZA: Nivel 1 autónomo + Protocolo de Decisión; Nivel 3 bloqueante`.
3. **Delegación adaptativa**:
   - **Caso A (subagentes disponibles)**: despacho real mediante `invoke_subagent` o `Agent` (prohibida simulación textual).
   - **Caso B (entorno monohilo)**: adopción secuencial de roles con banners simétricos `🤖 [ROL ACTIVO: <rol>] ➔ ...` y `🏁 [ROL COMPLETADO: <rol>] ➔ ...`, más Context-Folding con síntesis de 15 a 25 líneas en el chat y documento completo en `<vault>`.
4. **Semántica**:
   - Mantenimiento del triage `Necesito:` / `No necesito:` y adición en caliente mediante `➕ Incorporado: <rol>: <motivo>`.
   - Cero pausas humanas de aprobación intermedia.
   - Encadenamiento completo de los flujos necesarios hasta su Definition of Done (ejemplo: `/dev` seguido de `/seo`).
   - Etapas dependientes de métricas reales post-lanzamiento o compuerta Nivel 3 quedan preparadas en `Pendientes.md`, continuando con todo trabajo independiente.
5. **Clasificación de decisiones**:
   - **Tipo A (Operativa, técnica o creativa)**: se resuelve mediante el Protocolo de Decisión de 5 pasos.
   - **Tipo B (Nivel 3)**: no se resuelve por consenso; queda preparada con recomendación en `Pendientes.md`.
   - **Tipo C (Insumo externo)**: credenciales, accesos, datos del cliente ausentes en memoria o validaciones legales quedan registrados en `Pendientes.md` y se continúa con el resto.
6. **Protocolo de Decisión (5 pasos)**:
   - **Paso 1 — Escucha**: de 1 a 3 roles afectados emiten un bloque fijo de máximo 8 líneas (`Opción`, `Justificación` citando Spec, ADR, `design-system/<proyecto>/MASTER.md`, `Decisiones/` o `Aprendizajes/`, `Riesgo`, `Reversibilidad`). Si la recomendación ya obra en su artefacto, se reutiliza sin re-invocar. Decisiones del mismo paso se agrupan en una sola ronda.
   - **Paso 2 — Propuesta**: `operations-director` decide (en Equipo-Dev standalone, el orquestador raíz asume este paso).
   - **Paso 3 — Validación de la IA principal**: evaluación contra checklist de 5 criterios: (1) coherencia con memoria del proyecto, (2) no cruza Nivel 3 ni salvaguardas inviolables, (3) opción más reversible o de menor costo de cambio, (4) costo `$0` o dentro del presupuesto aprobado, (5) cumplimiento de seguridad, privacidad y políticas publicitarias. Resultado binario: `CONFIRMADA` u `OBJETADA` (con motivo explícito).
   - **Paso 4 — Conciliación**: máximo 1 ronda devolviendo la objeción al orquestador; si persiste desacuerdo, se adopta la opción más reversible que cumpla la memoria y se etiqueta `"Revisable por el dueño"`.
   - **Paso 5 — Registro**: escritura en `Acta de Consenso - <slug>.md` y enlace en sección `"Decisiones por consenso"` dentro de los artefactos afectados (Spec, UX o ADR).
7. **Salvaguardas inviolables**:
   - Prohibido `commit` y `push` sin autorización explícita del dueño.
   - Prohibidos comandos destructivos, gasto real (`> $0`) y despliegue a producción.
   - Límite de 3 vueltas en QA / Code Review (si persisten bloqueos, detener rama e informar al dueño).
   - Rechazos de `qa-director` por brand safety o políticas publicitarias no anulables por consenso.
   - Prohibido inventar datos del cliente (métricas, testimonios, cifras).
   - Cero secretos o API keys en repositorio, vault, chat o commits.
8. **Cierre**: generación de `<vault>/GeboArt.Dev/Proyectos/<proyecto>/Informe - Ejecucion Total - <slug>.md`.

### 5.2. Contratos de Artefactos de Trazabilidad en Obsidian (B1, A4)

#### Contrato 1: `<vault>/GeboArt.Dev/Proyectos/<proyecto>/Decisiones/Acta de Consenso - <slug>.md`
```markdown
---
tags: [<proyecto>, decision, consenso]
tipo: acta-consenso
proyecto: <proyecto>
fecha: YYYY-MM-DD
---

# Acta de Consenso — <Título / Slug>

Proyecto: [[<proyecto>]]

## D-1: <Título de la decisión>
- **Contexto**: <situación que requiere decisión>
- **Opciones evaluadas**:
  1. <Opción A>
  2. <Opción B>
- **Posiciones por rol** (máx. 8 líneas c/u):
  - `<rol-1>`: Opción <X> | Justificación (cita memoria) | Riesgo | Reversibilidad
- **Propuesta del orquestador** (`operations-director` / orquestador raíz): <opción elegida y fundamento>
- **Validación de la IA principal**: `CONFIRMADA` | `OBJETADA` — <evaluación de los 5 criterios>
- **Decisión final**: <opción adoptada> *(si hubo desacuerdo persistente: "Revisable por el dueño")*
- **Reversibilidad**: Alta | Media | Baja — <costo de cambio>
- **Artefactos afectados**: [[Spec - ...]], [[UX - ...]], [[ADR ...]]
```
Y en cada artefacto afectado (Spec, UX o ADR):
```markdown
## Decisiones por consenso
- [[Acta de Consenso - <slug>#D-1|D-1: <Título>]] — <resumen de 1 línea>
```

#### Contrato 2: `<vault>/GeboArt.Dev/Proyectos/<proyecto>/Informe - Ejecucion Total - <slug>.md`
Debe incluir obligatoriamente las secciones:
1. Resumen ejecutivo.
2. Flujos ejecutados.
3. Artefactos producidos.
4. Tabla de decisiones `D-n` con columnas: `ID | Decisión | Propuso | Validación | Reversible`.
5. Pendientes de firma Nivel 3 (referenciando `Pendientes.md`).
6. Insumos externos requeridos.
7. Riesgos identificados.
8. Oferta Stitch pendiente (incluida una sola vez si quedó pendiente durante la ejecución).

#### Contrato 3: `<vault>/GeboArt.Dev/Proyectos/<proyecto>/UX/Preferencias-Diseno.md`
```markdown
---
tags: [<proyecto>, ux, preferencias-diseno]
proyecto: <proyecto>
fecha_actualizacion: YYYY-MM-DD
---

# Preferencias de Diseño — <proyecto>

Proyecto: [[<proyecto>]]

- **stitch**: `aceptado` | `rechazado` | `pendiente`
- **fecha_respuesta**: YYYY-MM-DD
- **projectId**: <id-de-proyecto-stitch-si-aplica>
```
Reglas de contrato: si el archivo no existe o falta el campo `stitch`, se evalúa como `pendiente`. El `projectId` no es secreto y puede almacenarse; la clave API (`X-Goog-Api-Key`) **nunca** se persiste aquí.

### 5.3. Contratos de Modificación en TÊTE 360 (B2–B6)

- **`src/marketing/skills/origen/SKILL.md` (B2)**: Añadir las 2 líneas `/origen --total <cliente/proyecto>: <problema, brief o necesidad>` y `/origen --total --no-respira <cliente/proyecto>: <problema, brief o necesidad>` y la subsección `### Parámetro \`--total\`` que carga `ejecucion-total` (sin `--no-respira`: ciclo RESPIRA completo por consenso; con `--no-respira`: triage y flujos directos hasta concluir), preservando íntegro el contenido actual.
- **`src/marketing/skills/respira/SKILL.md` (B3)**: Añadir `--total` a la sintaxis; en Etapa P el plan se aprueba por consenso salvo asignación monetaria real (`> $0`) que queda en `Pendientes.md`; en Etapa I avanza con entregables `$0` (código, creativos, configuraciones en borrador o pausadas).
- **`src/marketing/skills/seo/SKILL.md` y `src/marketing/skills/trend-hunter/SKILL.md` (B4)**: Añadir sección corta `--total` referenciando `ejecucion-total` para completar la cadena sin pausas intermedias manteniendo QA y Brand Safety vinculantes.
- **`src/marketing/skills/comandos/SKILL.md` y `src/marketing/skills/marketing-rules/SKILL.md` (B5)**: En `comandos/SKILL.md`, fila o sección `Modificador \`--total\`` citando `ejecucion-total`. En `marketing-rules/SKILL.md`, nueva regla numerada `"## 12. Modo Total y Protocolo de Decisión por Consenso"` citando `--total` y `ejecucion-total`.
- **`src/marketing/agents/operations-director.md` (B6)**: Añadir únicamente la sección `## Decisor en Modo Total` (conservando ediciones previas del usuario en el working tree), definiendo su rol en el Paso 2 del protocolo y el formato de propuesta (opción elegida, síntesis de posiciones recibidas, justificación en memoria del proyecto, reversibilidad y verificación de no cruce de Nivel 3).

### 5.4. Contratos de Modificación en `packages/equipo-dev/src` (C1–C5)

- **`agents/ux-designer.md` (C1)**:
  - Conservar sin cambios el frontmatter `tools` y la regla `"{{CMD_TOOL}} SOLO para ejecutar search.py"`.
  - Añadir sección `## Extra opcional: bocetos con Google Stitch (MCP)` con:
    - Frase literal: `"El código que genera Stitch nunca se copia al proyecto"`.
    - Detección de herramientas MCP (`generate_screen_from_text`, `list_projects`, `mcp__stitch__*`) y lectura de `<vault>/GeboArt.Dev/Proyectos/<proyecto>/UX/Preferencias-Diseno.md`.
    - Procedimiento conectado en 5 pasos (reutilizar/crear proyecto `<proyecto>`, prompt por pantalla con historia/layout/tokens `MASTER.md`/dispositivo `MOBILE` o `DESKTOP`/estados sin datos privados, máx. 1-2 variantes, validación contra design system y WCAG 2.1 AA, guardado de referencias e imágenes en `<vault>/GeboArt.Dev/Proyectos/<proyecto>/UX/Bocetos/<feature>/` sin descargar código).
    - Emisión de `"Prompt Pack Stitch"` en el documento UX cuando el agente carece de herramientas MCP pero el orquestador tiene Stitch disponible.
    - Bloque `"Oferta Stitch"` con enlace `https://stitch.withgoogle.com` → Settings → API Keys y comandos de configuración exclusivos con marcador `TU-CLAVE`:
      - Claude Code: `claude mcp add stitch --transport http https://stitch.googleapis.com/mcp --header "X-Goog-Api-Key: TU-CLAVE" -s user`
      - Antigravity: `{"mcpServers":{"stitch":{"serverUrl":"https://stitch.googleapis.com/mcp","headers":{"X-Goog-Api-Key":"TU-CLAVE"}}}}`
      - Codex: `~/.codex/config.toml` con `[mcp_servers.stitch]`, `url = "https://stitch.googleapis.com/mcp"`, `http_headers = { "X-Goog-Api-Key" = "TU-CLAVE" }`
    - Actualización de Salida obligatoria: añadir **13. Bocetos Stitch (referencia visual)** y ampliar **12. Trazabilidad** con prompts Stitch. Precedencia de `MASTER.md` y ADR; fallback garantizado a `ui-ux-pro-max`.
- **`agents/frontend-dev.md` (C2)**: Regla explícita de consumir `"Bocetos Stitch"` exclusivamente como referencia visual (layout, jerarquía, espaciado), prohibiendo pegar HTML/CSS/JSX exportado, implementando con el stack autorizado en el ADR y tokens de `MASTER.md`, y reportando divergencias.
- **`agents/code-reviewer.md` (C3)**: Criterio de hallazgo `[Bloqueante]` ante detección de código exportado de Stitch pegado (ej. `cdn.tailwindcss.com` o hexadecimales fijos fuera de tokens del design system).
- **`skills/dev/SKILL.md` y `skills/feature/SKILL.md` (C4)**:
  - Argumento `[--total | --no-pause | --auto-approve]`.
  - En `Modos de Ejecución`: añadir **Modo Total / Consenso** y cabecera `Modo: Total / Consenso (aprobaciones sustituidas por Protocolo de Decisión; Nivel 3 sigue bloqueante)`. Cargar `ejecucion-total` cuando esté disponible (TÊTE 360) e incluir resumen de 6 a 8 líneas para Equipo-Dev standalone. Sustituir `"adopta supuestos razonables"` en modo total por el Protocolo de Decisión.
  - En el paso 2, añadir subpaso **2.0 Oferta Stitch** (una vez por proyecto, solo con interfaz) con el árbol de estados (`conectado`, `pendiente` supervisado, `--no-pause` / `--total`, `rechazado`, `aceptado` no conectado).
- **`skills/devfix/SKILL.md` y `skills/dev-rules/SKILL.md` (C5)**:
  - `devfix/SKILL.md`: aceptar `--total`, aplicar Protocolo de Decisión en decisiones técnicas (entre causas raíz o parches) y emitir cabecera `Modo: Total / Consenso (aprobaciones sustituidas por Protocolo de Decisión; Nivel 3 sigue bloqueante)`.
  - `dev-rules/SKILL.md`: añadir sección breve `"Modo Total"` con las salvaguardas inviolables.

### 5.5. Contrato de Sanitización Antigravity y Resolución de Tokens (C6)

En `scripts/package-tete360.mjs` y `scripts/update-plugin-local.mjs`:

1. **Mapa de Tokens Canónicos para Antigravity (`ANTIGRAVITY_TOKENS`)**:
   ```javascript
   const ANTIGRAVITY_TOKENS = {
     '{{AGENT_GUIDE_FILE}}': '`GEMINI.md` / `AGENTS.md`',
     '{{CMD_TOOL}}': '`run_command`',
     '{{SEARCH_TOOL}}': '`find_by_name / grep_search`',
     '{{UX_SEARCH_LOCATION}}': '   - Búscalo con `find_by_name`: `~/.gemini/config/plugins/**/ui-ux-pro-max/scripts/search.py`.'
   }
   ```
2. **Reglas de `sanitizeAgentBuffer(data)` para Target Antigravity**:
   - Mantener la traducción y limpieza existente de herramientas (`memory_read`, `web_search` → `search_web`, `web_fetch` → `read_url_content`, `execute_command` → `run_command`, eliminación de herramientas Claude).
   - Eliminar la línea `skills:` exclusivamente dentro del bloque frontmatter YAML (`/^---\r?\n([\s\S]*?)\r?\n---/`), removiendo `/^skills:.*\r?\n?/gm` para evitar romper el registro de `ux-designer` en Google Antigravity sin alterar menciones en el cuerpo.
   - Resolver los tokens `{{AGENT_GUIDE_FILE}}`, `{{CMD_TOOL}}`, `{{SEARCH_TOOL}}` y `{{UX_SEARCH_LOCATION}}` en el cuerpo del agente para Antigravity.
3. **Aislamiento Estricto entre Targets (Antigravity vs. Claude vs. Codex)**:
   - Los mapas `claudeFiles` (`transformAgentForClaude`) y `codexFiles` deben consumir los agentes **antes** de aplicar la resolución de `ANTIGRAVITY_TOKENS` (o desde un mapa intermedio con herramientas sanitizadas pero tokens `{{...}}` intactos), manteniendo el target Claude (`dist/marketplace` y `dist/tete360-claude.zip`) sin ningún cambio de comportamiento.
   - En `scripts/update-plugin-local.mjs`: si `DIST_PKG` (`dist/tete360`) ya contiene la salida sanitizada para Antigravity, la generación del marketplace local (`dist/marketplace`) y el despliegue hacia `~/.claude/plugins/tete360` no deben re-leer archivos ya resueltos con `ANTIGRAVITY_TOKENS` esperando `CLAUDE_TOKENS`; deben preservar la carpeta `dist/marketplace` producida por `package-tete360.mjs` (o aplicar `transformAgentForClaude` desde los archivos fuente cuando se compile localmente).

### 5.6. Contratos de Pruebas (`tests/ejecucion-total.test.mjs`) y Release `0.13.0` (B7, B8)

- **Suite `tests/ejecucion-total.test.mjs`** (registrada en `scripts.test` de `package.json`, usando `node:test` + `assert`):
  - Valida cadenas obligatorias en `ejecucion-total/SKILL.md`, skills de marketing B2–B5, skills de software C4–C5, agentes C1–C2 (`ux-designer.md` y `frontend-dev.md`), y ausencia de claves Google reales (`/AIza[0-9A-Za-z-_]{35}/`) en todos los archivos modificados/creados.
  - Valida además la sanitización Antigravity de `ux-designer.md` en `dist/tete360/agents/ux-designer.md` (sin línea `skills:` en frontmatter y sin tokens `{{...}}` sin resolver) y la integridad intacta del target Claude en `dist/marketplace/plugins/tete360/agents/ux-designer.md`.
- **Artefactos de Release `0.13.0` (B8)**:
  - `package.json`: `"version": "0.13.0"`.
  - `CHANGELOG.md`: entrada `## [v0.13.0] - 2026-12-14` cubriendo nivel comercial, metodológico y técnico con referencia a `ADR 025`.
  - `README.md`: tabla de releases con `v0.13.0` como `Latest Release` y `v0.12.0` como `Previous Release` (retirando fila `v0.11.0`), y enlaces de descarga directa actualizados a `v0.13.0`.
  - `notas-de-version/v0.13.0.md`: cabecera `Versión 0.13.0`, categorías `🆕 Nuevo` y `✨ Mejorado`, puntos de máximo 120 caracteres, sin términos técnicos prohibidos, validada con `node packages/equipo-dev/src/skills/release-notes/scripts/validar-nota.mjs validar --archivo notas-de-version/v0.13.0.md --version 0.13.0 --audiencia usuario --ci --proyecto TETE360` con código de salida `0`.
  - `tests/release-notes-integration.test.mjs`: actualizar las aserciones de versión fija `0.12.0` (en el test de versión/README/nota y lista de confidencialidad) a `0.13.0` para coherencia de la suite.

---

## 6. Seguridad y Gobernanza Nivel 3

1. **Zero-Secrets Estricto (`TU-CLAVE`)**:
   - `[Seguro]` Ningún archivo de agente, skill, ADR, spec, preferencia de diseño o nota de versión puede contener credenciales reales. Todas las instrucciones de configuración MCP para Stitch utilizan exclusivamente el marcador literal `TU-CLAVE`.
   - `tests/ejecucion-total.test.mjs` verifica explícitamente que ningún archivo nuevo o modificado coincida con `/AIza[0-9A-Za-z-_]{35}/`, complementando `npm run security:scan` y `scripts/vault-security-scanner.mjs`.
2. **Inviolabilidad de Gobernanza Nivel 3 en Modo Total**:
   - `[Seguro]` `--total` nunca autoriza gasto publicitario (`> $0`), despliegues a producción, comandos destructivos (`rm`, `drop table`, borrado de datos, migraciones destructivas) ni `git commit` / `git push`. Toda acción Nivel 3 se prepara documentada en `Pendientes.md` para firma humana.
3. **Límites de Calidad y Brand Safety**:
   - `[Seguro]` Los rechazos de `qa-director` por brand safety o políticas publicitarias no pueden revertirse mediante el Protocolo de Decisión por Consenso.
   - Los bucles de `qa-engineer` y `code-reviewer` mantienen un tope máximo de 3 vueltas antes de escalar al dueño.
4. **Integridad de Submódulo y Working Tree**:
   - `[Seguro]` Los cambios previos sin commitear del usuario en el working tree se preservan íntegramente; prohibido ejecutar `git add`, `git commit` o `git push` sin autorización explícita del dueño.

---

## 7. Plan de Implementación

### Tareas Asignadas a `backend-dev`
1. **Tarea 1 (B1)**: Crear `src/marketing/skills/ejecucion-total/SKILL.md` con frontmatter exacto y las 8 secciones obligatorias, incluyendo el Protocolo de Decisión de 5 pasos y los contratos de `Acta de Consenso - <slug>.md` e `Informe - Ejecucion Total - <slug>.md`.
2. **Tarea 2 (B2–B6)**: Actualizar `src/marketing/skills/origen/SKILL.md`, `respira/SKILL.md`, `seo/SKILL.md`, `trend-hunter/SKILL.md`, `comandos/SKILL.md`, `marketing-rules/SKILL.md` y añadir únicamente la sección `"Decisor en Modo Total"` en `src/marketing/agents/operations-director.md` conservando los cambios previos del usuario.
3. **Tarea 3 (C1–C3)**: Actualizar `packages/equipo-dev/src/agents/ux-designer.md` (sección Google Stitch MCP, Oferta Stitch con `TU-CLAVE`, ítem 13 e ítem 12, preservando `tools` y la regla de `{{CMD_TOOL}}`), `frontend-dev.md` (referencia visual) y `code-reviewer.md` (criterio bloqueante anti-código Stitch).
4. **Tarea 4 (C4–C5)**: Actualizar `packages/equipo-dev/src/skills/dev/SKILL.md`, `feature/SKILL.md`, `devfix/SKILL.md` y `dev-rules/SKILL.md` incorporando `--total`, `Modo: Total / Consenso`, subpaso `2.0 Oferta Stitch` y sección `"Modo Total"`.
5. **Tarea 5 (C6)**: Actualizar `sanitizeAgentBuffer` en `scripts/package-tete360.mjs` y el flujo equivalente en `scripts/update-plugin-local.mjs` para eliminar `skills:` del frontmatter y resolver `ANTIGRAVITY_TOKENS` únicamente en el target Antigravity, manteniendo intactos los targets Claude y Codex.
6. **Tarea 6 (B7–B8)**: Crear `tests/ejecucion-total.test.mjs`, actualizar `package.json` (`scripts.test` y `"version": "0.13.0"`), `CHANGELOG.md`, `README.md`, `tests/release-notes-integration.test.mjs` y crear `notas-de-version/v0.13.0.md` validada con `validar-nota.mjs`.

### Tareas Asignadas a `frontend-dev`
- Sin tareas de implementación de interfaz (el alcance de `TETE360` en este ADR comprende únicamente definiciones de agentes/skills y scripts de empaquetado/test en Node.js).

### Tareas Asignadas a `qa-engineer`
1. **Tarea 7**: Ejecutar `npm test`, `npm run security:scan` y `npm run package` verificando que `tests/ejecucion-total.test.mjs`, `tests/claude-code-compatibility.test.mjs` y `tests/release-notes-integration.test.mjs` pasen al 100% y que `dist/tete360.zip` mantenga tamaño $\le 1.2\text{ MB}$.
2. **Tarea 8**: Validar `notas-de-version/v0.13.0.md` mediante `validar-nota.mjs` (`--ci --proyecto TETE360`) con 0 infracciones y comprobar en `dist/tete360/agents/ux-designer.md` la ausencia de `skills:` y de tokens `{{...}}` sin resolver.
3. **Tarea 9**: Emitir el reporte de QA en `<vault>/GeboArt.Dev/Proyectos/TETE360/QA/QA - Ejecucion Total y Stitch.md` y mantener actualizado `README.md` (sección de capacidades y referencia técnica si aplica).

### Tareas de Cierre (`code-reviewer` y `architect`)
1. **Tarea 10 (`architect`)**: Enlazar este ADR 025 en `<vault>/GeboArt.Dev/Proyectos/TETE360/TETE360.md`.
2. **Tarea 11 (`code-reviewer`)**: Auditar el diff completo contra las secciones B1–B8 y C1–C6 de la Spec, este ADR 025, la ausencia de secretos y el resultado en verde de `npm test`.

---

## 8. Riesgos y Consecuencias

| Riesgo / Consecuencia | Certeza / Impacto | Mitigación Arquitectónica |
| :--- | :--- | :--- |
| **Colisión de tokens `{{...}}` entre Antigravity y Claude/Codex en `package-tete360.mjs` / `update-plugin-local.mjs`** | `[Seguro]` / Alto | Aplicar `ANTIGRAVITY_TOKENS` únicamente después o en copia separada del mapa base que alimenta a `transformAgentForClaude` y Codex; verificar con `tests/claude-code-compatibility.test.mjs`. |
| **Fallo de `tests/release-notes-integration.test.mjs` por aserciones fijas a `0.12.0`** | `[Seguro]` / Medio | Actualizar en el mismo lote B8 las aserciones de versión y nota de usuario en `tests/release-notes-integration.test.mjs` hacia `0.13.0`. |
| **Regresión en tests existentes de `/origen`, `/respira`, `/dev` o `/feature`** | `[Probable]` / Medio | Preservar íntegro el texto base existente en `origen/SKILL.md` (B2) y mantener compatibilidad con `--no-respira`, `--no-pause` y `--auto-approve`. |
| **Filtración accidental de API keys reales de Google Stitch** | `[Probable]` / Crítico | Uso obligatorio del marcador `TU-CLAVE`, verificación regex `/AIza[0-9A-Za-z-_]{35}/` en `tests/ejecucion-total.test.mjs` y escaneo en `npm run security:scan`. |
| **Bucle infinito o sobrecarga de tokens durante consenso en `--total`** | `[Probable]` / Medio | Límite estricto de 1-3 roles afectados, bloques de máximo 8 líneas, reutilización de recomendaciones ya escritas, 1 sola ronda de conciliación y tope de 3 vueltas en QA/Review. |

### Consecuencias Positivas y Negativas
- **Positivas**: Ejecuciones completas de principio a fin sin pausas humanas intermedias con decisiones trazables (`Acta de Consenso`), protección intacta de Nivel 3 y Brand Safety, soporte estructurado de Google Stitch sin deuda técnica de código exportado, y registro limpio de `ux-designer` en Google Antigravity.
- **Negativas**: Incremento moderado de artefactos en `<vault>` por ejecución `--total` (`Acta de Consenso` e `Informe - Ejecucion Total`) y necesidad de mantener sincronizado el submódulo `packages/equipo-dev` con el repositorio raíz en la entrega final del dueño.

---

ADR listo para aprobación del dueño.
