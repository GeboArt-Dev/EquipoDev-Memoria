---
tags: [TETE360, adr]
tipo: adr
proyecto: TETE360
numero: "009"
estado: propuesta
aprobado_por: "Pendiente Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-25
semver_objetivo: "0.8.0"
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Independizar Content Creator]]"
decisiones_clave:
  organigrama: "Nuevo 11° departamento independiente: Creación de Contenido y Formatos Nativos -> content-creator (18 agentes totales: 11 marketing + 7 software)"
  frontera_video: "100% de guiones audiovisuales en 4 columnas (orgánico + Paid Video Ads) y matrices 4x2x2 / 3x1x2 migran a content-creator; copywriter retiene Primary Text, Headline, Descripción y CTA"
  social_seo: "Derivación opcional en /seo brief hacia content-creator para Social SEO (Reels/TikTok/Shorts), manteniendo artículos/web/blog en copywriter"
  playbooks_oro: "Creación de 3 playbooks canónicos en references/playbooks/content-creator/ y depuración de references/playbooks/copywriter/ (10 roles con playbooks de oro ADR 008)"
  empaquetado_multi_harness: "Distribución automática en Antigravity (tete360.zip), Claude Code/Desktop (tete360-claude.zip) y OpenAI Codex (tete360-codex.zip) bajo SemVer v0.8.0"
---

# ADR 009: Independizar y Crear el Agente `content-creator` en TÊTE 360

- **Estado**: Propuesta técnica para aprobación del dueño (Pausa 2 de `/dev`)
- **Fecha**: 2026-11-25
- **Proyecto**: [[TETE360]]
- **Spec de Origen**: [[Spec - Independizar Content Creator]]
- **Versión Objetivo**: `v0.8.0` (SemVer MINOR)
- **Dominio**: Arquitectura Multi-Agente, Especialización Canónica (ADR 008), Orquestación RESPIRA® y Distribución Multi-Harness

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Pre-flight Check en Memoria (`Aprendizajes/Hipotesis-Validadas.md`)
[Seguro] Se ejecutó el Paso 0 consultando `Aprendizajes/Hipotesis-Validadas.md` en la bóveda institucional. La única hipótesis registrada (`HV-FE-001`, validada el 2026-11-18) aplica a primitivas Baseline nativas en frontend web; no existen hipótesis invalidadas que entren en conflicto con el desacoplamiento de agentes de marketing ni con la arquitectura modular de playbooks en `references/playbooks/`.

### 1.2. Diagnóstico Técnico
[Seguro] En el estado actual del repositorio (`v0.7.11`), el agente `src/marketing/agents/copywriter.md` acumula dos disciplinas distintas: redacción persuasiva de respuesta directa (anuncios escritos, landing pages, email/CRM, redacción SEO) y creación de contenido nativo audiovisual (`/trend-hunter`, prospección en vivo, guiones de 4 columnas, frameworks `4x2x2` y `3x1x2`).  
[Seguro] La inspección empírica del repositorio revela un desfase histórico en el conteo de roles: actualmente existen físicamente **17 agentes** (`10` en `src/marketing/agents/` + `7` en `packages/equipo-dev/src/agents/`), aunque `scripts/package-tete360.mjs` (línea 364), `scripts/update-plugin-local.mjs` (línea 374) y `README.md` aún reportan `16 roles`. Al añadir `content-creator`, el ecosistema alcanza **18 agentes totales** (**11 de marketing** + **7 de desarrollo de software**).  
[Seguro] El empaquetador `scripts/package-tete360.mjs` carga dinámicamente todo `src/marketing/agents/*.md` y todo `references/playbooks/**`, transformando automáticamente los frontmatters para los 3 targets oficiales (Google Antigravity, Claude Code/Desktop y OpenAI Codex) mediante `scripts/claude-agent-transform.mjs`. Sin embargo, las listas cerradas de validación en tests (`tests/tete-team.test.mjs`, `tests/agent-specialization.test.mjs`, `tests/claude-code-compatibility.test.mjs`, `tests/trend-hunter.test.mjs`) y las reglas globales (`src/rules/AGENTS.md`, `src/rules/GEMINI.md`) referencian explícitamente a `copywriter` y deben actualizarse.  
[Probable] Desacoplar `content-creator` en un agente independiente con sus 3 Playbooks de Oro y depurar a `copywriter` reducirá la contaminación de contexto en prompts de marketing, elevará la precisión del triage en `/origen --no-respira` y eliminará la ambigüedad en auditorías de `qa-director`.  
[Especulando] La separación explícita preparará el terreno para futuros flujos especializados de calendario editorial y producción UGC sin requerir refactorizaciones sobre los flujos de respuesta directa o SEO editorial.

### 1.3. Historias de Usuario y Decisiones Vinculantes Cubiertas
Este ADR cubre el 100% de las historias `HU-01` a `HU-06` de [[Spec - Independizar Content Creator]] e implementa las **3 decisiones vinculantes aprobadas por el dueño**:
1. **Organigrama (11 departamentos de marketing)**: Creación del nuevo departamento independiente **Creación de Contenido y Formatos Nativos** asignado a `content-creator`.
2. **Propiedad exclusiva de guiones audiovisuales (4 columnas)**: El 100% de los guiones de video en 4 columnas (orgánico/UGC y Paid Video Ads) más las matrices `4x2x2` y lotes `3x1x2` migran a `content-creator`; `copywriter` conserva el texto acompañante del anuncio (Primary Text, Headline, Descripción y CTA).
3. **Derivación opcional en `/seo brief` para Social SEO**: `/seo brief` mantiene a `copywriter` para artículos/web/blog y habilita derivación opcional a `content-creator` cuando se requiera adaptación a **Social SEO** (Reels, TikTok, YouTube Shorts).

---

## 2. Decisión Arquitectónica

Se adopta un desacoplamiento limpio por disciplina dentro del dominio de Marketing (`src/marketing/`), preservando la retrocompatibilidad de todos los comandos slash existentes y extendiendo la cobertura de Playbooks de Oro (ADR 008) de 9 a **10 roles canónicos**.

### 2.1. Diagrama de Arquitectura, Orquestación y Distribución Multi-Harness

```mermaid
flowchart TD
    subgraph Entrada ["1. Orquestación y Comandos"]
        USER["Usuario / CEO"] --> ORIGEN["/origen (--no-respira)"]
        USER --> TH["/trend-hunter\n[tendencias | benchmark | lote]"]
        USER --> SEO["/seo brief\n[web | --social]"]
        USER --> RESP["RESPIRA®\n(/estructura, /implementacion)"]
    end

    subgraph Especialistas ["2. Fronteras de Agentes de Marketing"]
        ORIGEN --> COO["operations-director\n(Triage 11 Deptos. Mkt + 7 Dev)"]
        TH --> CC["content-creator (NUEVO)\nGuiones 4 cols, 4x2x2, 3x1x2,\nUGC, Reels/TikTok/Shorts, Social SEO"]
        SEO -->|Artículos / Web / Blog| CPY["copywriter (REENFOCADO)\nPrimary Text, Headlines, CTAs,\nLandings, Email/CRM, SEO Editorial"]
        SEO -->|Social SEO opcional| CC
        RESP --> CD["creative-director\nBig Idea y Dirección de Arte"]
        RESP --> CPY
        RESP --> CC
        CC --> CD
    end

    subgraph Playbooks ["3. Playbooks de Oro Modulares (ADR 008)"]
        PB_CC["references/playbooks/content-creator/\ngold-standard | anti-patrones | checklist"] -.-> CC
        PB_CPY["references/playbooks/copywriter/\ngold-standard | anti-patrones | checklist"] -.-> CPY
    end

    subgraph Calidad ["4. Control de Calidad y Brand Safety"]
        CC & CPY & CD --> QA["qa-director\nBSS >= 85, S_comp == 100,\nScorecard 1-10, Variantes A/B"]
    end

    subgraph Build ["5. Empaquetado Multi-Harness (v0.8.0)"]
        PKG["scripts/package-tete360.mjs"] --> AG["dist/tete360.zip\n(Antigravity: snake_case)"]
        PKG --> CL["dist/tete360-claude.zip\n(Claude: PascalCase + sonnet)"]
        PKG --> CX["dist/tete360-codex.zip\n(Codex: AGENTS.md + in-process)"]
    end
```

### 2.2. Inventario Exacto de Archivos a CREAR (5 archivos)

| # | Ruta Relativa | Responsabilidad Exacta |
|---|---|---|
| 1 | `src/marketing/agents/content-creator.md` | Definición canónica del nuevo agente `content-creator` (`model_tier: balanced`, `color: orange`, `tools: [read_file, write_file, find_by_name, grep_search, search_web]`). Incluye Paso 0 Pre-flight Check, `plataformas_acordadas`, guiones en 4 columnas (orgánico + Paid Video Ads), ganchos duales 0-3s, frameworks `4x2x2` / `3x1x2`, formatos nativos (Stories, Carruseles, UGC, Shorts, Social SEO), mínimo 2 variantes A/B, Brand Safety ($BSS \ge 85$, $S_{comp} == 100$) y calibración epistémica. |
| 2 | `references/playbooks/content-creator/gold-standard.md` | Playbook Few-Shot canónico (`rol: content-creator`, `version: "1.0.0"`, `dominio: "marketing"`) con secciones 1-3 completas: diagnóstico epistémico, lote modular `3x1x2` / matriz `4x2x2`, guion audiovisual completo en 4 columnas (0-3s, 3-15s, 15-45s, 45-60s) y adaptación nativa (Carrusel / Stories / Social SEO). |
| 3 | `references/playbooks/content-creator/anti-patrones.md` | Matriz de 5 anti-patrones bloqueantes (`AP-CCR-01` a `AP-CCR-05`): guion sin 4 columnas, omisión de hook dual `0-3s`, violación de `plataformas_acordadas`, ausencia de variantes A/B en ganchos/formatos, y violación de Brand Safety / jerga vulgar / claims no comprobados. Incluye guía de remediación. |
| 4 | `references/playbooks/content-creator/checklist-calidad.md` | Checklist de auto-verificación pre-QA en 4 bloques (Pre-flight, Estructura Audiovisual/Formatos Nativos, Brand Safety/Safe Zones WCAG 2.1 AA, Persistencia y Handoff hacia `creative-director`/`qa-director`). |
| 5 | `tests/content-creator.test.mjs` | Suite dedicada de pruebas unitarias y de frontera: valida frontmatter y tools de `content-creator`, existencia e integridad de sus 3 playbooks, cero referencias residuales a "Creador de Contenido" o guion de 4 columnas en `copywriter`, liderazgo de `content-creator` en `/trend-hunter`, soporte de Social SEO en `/seo brief`, y presencia del nuevo agente en los 3 paquetes de distribución. |

### 2.3. Inventario Exacto de Archivos a MODIFICAR (21 archivos)

| # | Ruta Relativa | Modificación Requerida |
|---|---|---|
| 1 | `src/marketing/agents/copywriter.md` | Reenfocar al 100% en Redacción Publicitaria de Respuesta Directa (anuncios escritos: Primary Text, Headline, Descripción, CTA; landing pages; secuencias email/CRM; artículos/web desde `/seo brief`). Eliminar "y Creador de Contenido", directrices de `/trend-hunter`, guiones de 4 columnas y formatos de video corto. Conservar `search_web` (para investigación de ángulos/competencia escrita), Pre-flight Check, `plataformas_acordadas`, mínimo 2 variantes A/B y Brand Safety ($BSS \ge 85$, $S_{comp} == 100$). |
| 2 | `references/playbooks/copywriter/gold-standard.md` | Depurar muestra de oro para enfocarse exclusivamente en respuesta directa escrita: Matriz de copy de anuncios escritos (Primary Text + Headline + Descripción + CTA con variantes A/B), estructura de Landing Page de conversión o secuencia Email, y parámetros UTM. Retirar la sección de guion audiovisual de 4 columnas (migrada a `content-creator`). |
| 3 | `references/playbooks/copywriter/anti-patrones.md` | Reemplazar `AP-CPY-03` (guion sin 4 columnas) y `AP-CPY-05` (omisión de hook audiovisual 0-3s) por anti-patrones de copywriting escrito (`AP-CPY-03`: ausencia de CTA inequívoco o propuesta de valor clara; `AP-CPY-05`: copy genérico sin adaptación al nivel de consciencia ni jerarquía escaneable). |
| 4 | `references/playbooks/copywriter/checklist-calidad.md` | Retirar ítem de guion de video en 4 columnas; añadir verificación de variantes A/B en titulares, primary text, CTAs y asuntos de email. |
| 5 | `src/marketing/agents/operations-director.md` | Actualizar protocolo de triage `/origen --no-respira` para diferenciar explícitamente el despacho a `content-creator` (video corto, guiones 4 cols, UGC, tendencias, redes sociales) frente a `copywriter` (anuncios escritos, landings, email, SEO editorial). |
| 6 | `src/marketing/agents/seo-specialist.md` | Añadir a `content-creator` en la sección de Colaboración Interdepartamental y en Etapa I (Implementación) como receptor opcional de briefs adaptados a **Social SEO** (Reels, TikTok, YouTube Shorts), manteniendo artículos/web/blog en `copywriter`. |
| 7 | `src/marketing/agents/qa-director.md` | Incluir referencia explícita en la validación de variantes A/B a ganchos audiovisuales/formatos nativos de `content-creator` junto a los titulares/copys escritos de `copywriter`. |
| 8 | `src/marketing/skills/trend-hunter/SKILL.md` | Reasignar rol líder de `copywriter` a `content-creator` en modo subagentes (`subagent_type: "content-creator"`), modo in-process secuencial (banners `🤖 [ROL ACTIVO: content-creator]` / `🏁 [ROL COMPLETADO: content-creator]`) y cabecera descriptiva. |
| 9 | `src/marketing/skills/implementacion/SKILL.md` | Incorporar a `content-creator` en la sección *Marketing y Creatividad* (producción de guiones 4 columnas, lotes `3x1x2` y formatos nativos con mínimo 2 variantes A/B) junto a `copywriter` (textos persuasivos escritos de pauta, landings y email). |
| 10 | `src/marketing/skills/estructura/SKILL.md` | Incorporar a `content-creator` en *Agentes Especialistas Involucrados* para la definición de pilares, formatos nativos y dinámicas por plataforma, manteniendo a `copywriter` en voz de marca, tono comunicacional y UVP escrita. |
| 11 | `src/marketing/skills/seo/SKILL.md` | Actualizar subcomando `/seo brief <cliente> <tema>` y matriz RESPIRA® (Etapa I) para documentar la derivación opcional a `content-creator` en formatos de **Social SEO** (Reels/TikTok/Shorts) manteniendo artículos/web/blog en `copywriter`. |
| 12 | `src/marketing/skills/origen/SKILL.md` | Actualizar la lista de especialistas en diagnóstico 360° y en ruteo directo `--no-respira`: `/trend-hunter` (`content-creator → creative-director → qa-director`) y diferenciación entre `copywriter` y `content-creator`. |
| 13 | `src/marketing/skills/comandos/SKILL.md` | Actualizar cadena de `/trend-hunter` (`content-creator → creative-director → qa-director`), `/estructura`, `/implementacion` y `/seo` (nota opcional Social SEO). |
| 14 | `src/marketing/skills/marketing-rules/SKILL.md` | Actualizar descripción ("11 departamentos de marketing") y sección 9 (Diagnóstico Holístico Inicial Multi-Rol) incluyendo a `content-creator` (Contenido Nativo y Video Corto). |
| 15 | `src/rules/AGENTS.md` | Actualizar línea 13: `- **Contenido y Video (/trend-hunter)**: Convocar a content-creator ➔ creative-director ➔ qa-director.` |
| 16 | `src/rules/GEMINI.md` | Mantener 100% de paridad con `src/rules/AGENTS.md` actualizando línea 13 a `content-creator ➔ creative-director ➔ qa-director`. |
| 17 | `templates/respira/08-benchmarking-cuenta.md` | Actualizar línea 23 (*Especialistas Involucrados*) reemplazando `copywriter` por `content-creator` (`content-creator`, `creative-director`, `performance-buyer`). |
| 18 | `scripts/package-tete360.mjs` | Actualizar comentario de cabecera y log final (líneas 4 y 364) para calcular y reportar dinámicamente el conteo real de agentes empaquetados (**18 roles**: 11 de marketing + 7 de desarrollo) en lugar del literal desfasado `16 roles`. |
| 19 | `scripts/update-plugin-local.mjs` | Actualizar logs de resumen (líneas 300 y 374) para reflejar **18 agentes integrados (11 Marketing + 7 Software)** de forma dinámica o sincronizada. |
| 20 | `package.json`, `README.md` y `CHANGELOG.md` | Incrementar `version` a `"0.8.0"` y añadir `tests/content-creator.test.mjs` al script `test` en `package.json`. Actualizar `README.md` (badges/enlaces a `v0.8.0`, tabla de 11 departamentos de marketing, cadena `/trend-hunter`, `/estructura`, `/implementacion`, `/seo`, sección de invocación individual de 18 roles y sección de Playbooks de Oro). Registrar entrada `[0.8.0]` en `CHANGELOG.md`. |
| 21 | Tests existentes (`tests/tete-team.test.mjs`, `tests/agent-specialization.test.mjs`, `tests/trend-hunter.test.mjs`, `tests/claude-code-compatibility.test.mjs`) | Añadir `content-creator` a `MARKETING_AGENTS` (11 roles), `CANONICAL_ROLES` (10 roles con playbooks) y `ALL_ROLES` (18 roles); migrar las aserciones de guion en 4 columnas de `copywriter` hacia `content-creator` en `tests/trend-hunter.test.mjs` y agregar aserción de compatibilidad Claude/Antigravity para `content-creator`. |

---

## 3. Decisión de Stack Visual y UI

[Seguro] **No aplica stack de interfaz web (UI) en esta iteración.** La feature opera exclusivamente en la capa de definiciones de agentes Markdown, playbooks modulares (`references/playbooks/`), skills de orquestación, scripts CLI en Node.js 22 LTS (ESM) y suites de pruebas nativas (`node --test`).  
- En cumplimiento de `[HV-FE-001]` (`Aprendizajes/Hipotesis-Validadas.md`), no se introducen dependencias JS ni componentes frontend.
- Las salidas de consola de `scripts/update-plugin-local.mjs` y las plantillas Markdown (`08-benchmarking-cuenta.md`) conservan los estándares vigentes de accesibilidad WCAG 2.1 AA (semáforos textuales `[VERDE]`/`[AMARILLO]`/`[ROJO]` y Safe Zones mobile-first).

---

## 4. Alternativas Descartadas

### 4.1. Mantener `copywriter` como agente dual con sub-modos internos (`--mode=ads` / `--mode=video`)
- **Motivo de Descarte**: [Seguro] Mantiene el prompt basal sobrecargado, obliga a cargar playbooks mixtos que violan la cohesión de ADR 008 y genera falsos negativos en el triage de `/origen --no-respira` cuando se solicita únicamente copy de landing page o únicamente guiones de TikTok.

### 4.2. Agrupar `content-creator` y `copywriter` en un mismo departamento ("Redacción y Contenido")
- **Motivo de Descarte**: [Seguro] Descartada por **Decisión Vinculante #1 del dueño**. Separar en el 11° departamento independiente (**Creación de Contenido y Formatos Nativos**) visibiliza métricas y entregables distintos (retención 0-3s, watch time, saves/shares vs CTR, CVR y ventas directas).

### 4.3. Repartir guiones de video en 4 columnas entre `content-creator` (orgánico) y `copywriter` (Paid Video Ads)
- **Motivo de Descarte**: [Seguro] Descartada por **Decisión Vinculante #2 del dueño**. Duplicar las reglas de tabla de 4 columnas, hooks duales 0-3s y matrices `4x2x2`/`3x1x2` en dos agentes generaría divergencia documental y doble mantenimiento en `qa-director`.

---

## 5. Contratos Técnicos, Esquemas y Fronteras Inter-Agente

### 5.1. Contrato de Fronteras de Responsabilidad (Sin Solapamiento)

| Entregable / Flujo | `content-creator` | `copywriter` | `creative-director` | `seo-specialist` |
|---|---|---|---|---|
| Prospección de tendencias, audios virales y `Benchmarking.md` (`/trend-hunter`) | **Propietario (Líder)** | No participa | Co-revisor estético | No participa |
| Guiones de video corto en 4 columnas (Orgánico, UGC y **Paid Video Ads**) | **Propietario 100%** | No redacta guiones | Valida dirección visual | Aporta keywords en Social SEO |
| Matrices `4x2x2` y Lotes Modulares `3x1x2` (6 variantes por rodaje) | **Propietario 100%** | No participa | Valida coherencia Big Idea | No participa |
| Formatos nativos sociales (Stories interactivas, Carruseles, Shorts, UGC) | **Propietario 100%** | No participa | Define guías de arte | Opcional en Social SEO |
| Primary Text, Headlines, Descripciones y CTAs de anuncios pagos | No participa | **Propietario 100%** | Valida tono de campaña | No participa |
| Copys de Landing Pages, microcopys de formularios y Email/CRM | No participa | **Propietario 100%** | Define estética general | Define H1-H3 y Schema.org |
| Artículos, blog y páginas web desde `/seo brief` | No participa | **Propietario (Ejecutor)** | No participa | **Propietario (Brief)** |
| Adaptación de `/seo brief` a **Social SEO** (Reels/TikTok/Shorts) | **Ejecutor Opcional** | No participa | Opcional | **Propietario (Brief)** |

### 5.2. Contrato JSON-Schema de Agente Canónico y Transformación Multi-Harness

Todo archivo en `src/marketing/agents/*.md` debe cumplir el siguiente contrato de frontmatter (validado por `scripts/frontmatter.mjs` y transformado por `scripts/claude-agent-transform.mjs`):

#### Request / Input Schema (Fuente Canónica Antigravity — JSON-Schema Draft-07):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CanonicalAgentFrontmatter",
  "type": "object",
  "required": ["name", "description", "model_tier", "color", "tools"],
  "properties": {
    "name": { "type": "string", "pattern": "^[a-z][a-z0-9-]*$" },
    "description": { "type": "string", "minLength": 40 },
    "model_tier": { "type": "string", "enum": ["pro", "balanced", "light"] },
    "color": { "type": "string", "minLength": 3 },
    "tools": {
      "type": "array",
      "minItems": 1,
      "items": {
        "type": "string",
        "enum": ["read_file", "write_file", "edit_file", "find_by_name", "grep_search", "search_web", "web_fetch", "run_command"]
      }
    }
  }
}
```

#### Successful Transformation Output (Target Claude Code / Desktop — `200 / Valid`):
```json
{
  "status": "valid",
  "target": "claude-code",
  "frontmatter": {
    "name": "content-creator",
    "model": "sonnet",
    "tools": "Read, Write, Glob, Grep, WebSearch"
  },
  "playbook_path": "references/playbooks/content-creator/"
}
```

#### Error Response (Fallo de Validación en Suite de Pruebas — `400 / Invalid`):
```json
{
  "status": "error",
  "error": {
    "code": "AGENT_CONTRACT_VIOLATION",
    "message": "El agente 'content-creator' declara herramientas incompatibles con el registry destino o carece de puntero a references/playbooks/content-creator/.",
    "field": "frontmatter.tools"
  }
}
```

### 5.3. Contrato de Invocación de `/seo brief` con Derivación Social SEO
- **Por defecto (Web / Editorial)**: `/seo brief <cliente> <tema>` $\rightarrow$ `seo-specialist` genera `<vault>/GeboArt.Dev/Proyectos/<cliente>/Estructura/Brief-SEO-[tema].md` y deriva a `copywriter` para redacción de artículo/landing.
- **Modo Social SEO (Opcional)**: `/seo brief <cliente> <tema> --social` (o cuando el brief indique explícitamente formato `Reels` / `TikTok` / `Shorts`) $\rightarrow$ `seo-specialist` incluye sección de *Keywords de Social SEO y Búsqueda Nativa* y deriva a `content-creator` para guion en 4 columnas.

---

## 6. Seguridad, Brand Safety y Gobernanza Nivel 3

1. **Zero-Secrets Inviolable**: Ningún agente, playbook, skill o test puede incluir credenciales reales, tokens o llaves API. Validado deterministamente con `npm run security:scan`.
2. **Aislamiento de Registries Multi-Harness**:
   - `src/marketing/agents/content-creator.md` declara exclusivamente herramientas en formato Antigravity (`read_file`, `write_file`, `find_by_name`, `grep_search`, `search_web`).
   - `scripts/package-tete360.mjs` garantiza que el paquete Antigravity (`tete360.zip`) jamás incluya tools PascalCase de Claude (`Read`, `WebSearch`) y que `tete360-claude.zip` jamás incluya tools snake_case ni `model_tier`.
3. **Brand Safety y `plataformas_acordadas`**: `content-creator` hereda la compuerta obligatoria contra `scripts/brand-safety-filter.mjs` ($BSS \ge 85$ y $S_{comp} == 100$) y la restricción estricta a `plataformas_acordadas` en `Perfil-Cliente.md`.
4. **Gobernanza Nivel 3**: Esta iteración tiene coste de infraestructura `$0` USD y no ejecuta publicaciones ni gasto en pauta real. La sincronización local de harnesses (`npm run harness:sync`) y la publicación de release `v0.8.0` en GitHub quedan sujetas a confirmación final del dueño.

---

## 7. Plan de Implementación Atómico por Roles

### Tareas Asignadas a `backend-dev` (Orden Estricto de Ejecución)
- [ ] **Tarea 1 (Agente `content-creator`)**: Crear `src/marketing/agents/content-creator.md` cumpliendo el contrato JSON-Schema de la Sección 5.2, Paso 0 Pre-flight Check, guiones 4 columnas, `4x2x2`/`3x1x2`, formatos nativos, Brand Safety y calibración epistémica.
- [ ] **Tarea 2 (Playbooks de Oro de `content-creator`)**: Crear `references/playbooks/content-creator/gold-standard.md`, `anti-patrones.md` (`AP-CCR-01`..`AP-CCR-05`) y `checklist-calidad.md` siguiendo el contrato ADR 008.
- [ ] **Tarea 3 (Reenfoque de `copywriter` y sus Playbooks)**: Depurar `src/marketing/agents/copywriter.md` y sus 3 playbooks en `references/playbooks/copywriter/` para eliminar todo contenido de guiones audiovisuales y `/trend-hunter`, enfocándolo 100% en respuesta directa escrita.
- [ ] **Tarea 4 (Colaboradores y Reglas Globales)**: Actualizar `src/marketing/agents/operations-director.md`, `src/marketing/agents/seo-specialist.md`, `src/marketing/agents/qa-director.md`, `src/rules/AGENTS.md`, `src/rules/GEMINI.md` y `templates/respira/08-benchmarking-cuenta.md`.
- [ ] **Tarea 5 (Skills y Comandos)**: Actualizar `trend-hunter`, `implementacion`, `estructura`, `seo`, `origen`, `comandos` y `marketing-rules` bajo `src/marketing/skills/`.
- [ ] **Tarea 6 (Empaquetado, Versión `0.8.0` y Documentación)**: Actualizar conteo dinámico/real (18 roles) en `scripts/package-tete360.mjs` y `scripts/update-plugin-local.mjs`; subir `package.json` a `"0.8.0"`; actualizar `README.md` (11 departamentos, 18 roles, v0.8.0) y `CHANGELOG.md`.
- [ ] **Tarea 7 (Suite de Pruebas)**: Crear `tests/content-creator.test.mjs`, actualizar `tests/tete-team.test.mjs`, `tests/agent-specialization.test.mjs`, `tests/trend-hunter.test.mjs`, `tests/claude-code-compatibility.test.mjs` y registrar el nuevo archivo de test en `package.json`.

### Tareas Asignadas a `frontend-dev`
- N/A (feature de arquitectura multi-agente sin componentes de interfaz web).

### Tareas Asignadas a `qa-engineer`
- [ ] **Tarea 8 (Validación de Suite y Seguridad)**: Ejecutar `npm test` (100% verde) y `npm run security:scan` (0 hallazgos).
- [ ] **Tarea 9 (Validación de Paquetes Multi-Harness)**: Ejecutar `npm run package` y verificar que `dist/tete360.zip`, `dist/tete360-claude.zip` y `dist/tete360-codex.zip` contienen `agents/content-creator.md` y `references/playbooks/content-creator/*` con herramientas correctamente aisladas por harness.
- [ ] **Tarea 10 (Auditoría de Cero Solapamiento y Cero Rutas Windows)**: Verificar 0 referencias residuales a `copywriter` como "Creador de Contenido" o líder de `/trend-hunter`, y confirmar 0 rutas absolutas Windows en `src/`, `references/` y `templates/`.

### Tareas Asignadas a `code-reviewer`
- [ ] **Tarea 11 (Revisión Final)**: Auditar cumplimiento de las 3 decisiones vinculantes del dueño, adherencia a ADR 008, SemVer `0.8.0`, integridad de `README.md`/`CHANGELOG.md` y ausencia de regresiones.

---

## 8. Riesgos, Consecuencias y Mitigaciones

| Riesgo / Consecuencia | Certeza | Impacto | Mitigación Arquitectónica |
|---|---|---|---|
| **Ruptura de tests existentes por migración de guiones 4 columnas fuera de `copywriter`** | `[Seguro]` | Alto | Actualizar `tests/trend-hunter.test.mjs` en la misma iteración para validar guiones 4 columnas en `content-creator` y respuesta directa en `copywriter`. |
| **Desincronización de reglas globales en harnesses ya instalados (`~/.gemini`, `~/.claude`, `~/.codex`)** | `[Probable]` | Medio | Actualizar `src/rules/AGENTS.md` y `src/rules/GEMINI.md` y ejecutar `npm run harness:sync` tras la aprobación final para inyectar idempotente la nueva cadena de `/trend-hunter`. |
| **Inconsistencia en el conteo de roles (16 vs 17 vs 18)** | `[Seguro]` | Bajo | Corregir el conteo histórico en `package-tete360.mjs`, `update-plugin-local.mjs` y `README.md` usando la cifra exacta verificada empíricamente: **18 roles (11 Marketing + 7 Software)**. |
| **Ambigüedad en `/seo brief` entre texto web y Social SEO** | `[Probable]` | Bajo | Definir contrato determinista: por defecto `/seo brief` va a `copywriter` (web/blog); solo con flag `--social` o formato audiovisual explícito se deriva a `content-creator`. |
| **Consecuencia positiva: mayor precisión creativa y menor context-bloat** | `[Probable]` | Positivo | Prompts más enfocados, playbooks de oro específicos por disciplina y métricas diferenciadas (conversión escrita vs retención audiovisual). |
