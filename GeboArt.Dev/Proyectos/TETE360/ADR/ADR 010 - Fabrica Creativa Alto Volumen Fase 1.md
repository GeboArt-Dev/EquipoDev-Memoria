---
tags: [TETE360, adr]
tipo: adr
proyecto: TETE360
numero: "010"
estado: propuesta
aprobado_por: "Pendiente Dueño / CEO (Gobernanza Nivel 3)"
fecha: 2026-11-26
semver_objetivo: "0.9.0"
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Fabrica Creativa Alto Volumen Fase 1]]"
decisiones_clave:
  biblioteca_angulos: "8 verticales core particionados en references/angles/<vertical>.json + index.json (208 ángulos únicos, 26 por vertical) + CLI determinista scripts/angles-query.mjs"
  persistencia_desarme: "Archivo dedicado Cuentas/<cliente>/Desarme-<slug>.md basado en templates/respira/09-desarme-creativo.md y enlazado bidireccionalmente desde Cuentas/<cliente>/Benchmarking.md"
  timeline_json: "Generación estrictamente opcional bajo bandera --timeline-json en /trend-hunter lote y desarmar para mantener livianos los guiones de 4 columnas"
  creative_director_adr008: "Migración completa de creative-director.md a RESPIRA® (0 referencias legacy) + 3 Playbooks de Oro en references/playbooks/creative-director/ (11 roles / 33 playbooks)"
  costo_externo: "$0 USD — 100% nativo en Node.js 22 LTS (ESM), Markdown y Obsidian sin APIs de pago"
---

# ADR 010: Fábrica Creativa de Alto Volumen — Fase 1 (`v0.9.0`)

- **Estado**: Propuesta técnica para aprobación del dueño (Pausa 2 de `/dev`)
- **Fecha**: 2026-11-26
- **Proyecto**: [[TETE360]]
- **Spec de Origen**: [[Spec - Fabrica Creativa Alto Volumen Fase 1]]
- **Versión Objetivo**: `v0.9.0` (SemVer MINOR; actual verificada en `package.json`: `0.8.0`)
- **Dominio**: Arquitectura de Conocimiento Modular, CLI Determinista, Inteligencia Creativa (`/trend-hunter`), Especialización Canónica (ADR 008 / ADR 009) y Distribución Multi-Harness

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Pre-flight Check en Memoria (`Aprendizajes/Hipotesis-Validadas.md`)
[Seguro] Se ejecutó el Paso 0 consultando `Aprendizajes/Hipotesis-Validadas.md`. La hipótesis institucional validada **`[HV-FE-001]`** (2026-11-18) demostró empíricamente que inyectar más de 200 guías de referencia de forma monolítica en prompts de agentes degrada la atención del modelo y satura la ventana de contexto, mientras que una integración modular bajo demanda mediante CLI selectivo resuelve el problema sin penalizar a otros roles. Esta evidencia fundamenta directamente la partición de la biblioteca de `>200` ángulos en `references/angles/<vertical>.json` y su consulta determinista vía `scripts/angles-query.mjs`. No existen hipótesis invalidadas que bloqueen este diseño.

### 1.2. Diagnóstico Técnico
[Seguro] En `v0.8.0`, `/trend-hunter` opera exclusivamente en 3 modos (`tendencias`, `benchmark`, `lote` con matrices `4x2x2` y lotes `3x1x2` = 6 variantes) y carece de: (a) biblioteca estructurada de ángulos probados por vertical, (b) radar upstream en inglés para el mercado estadounidense (`--us`), (c) catálogo de arquetipos visuales replicables, (d) modo forense `desarmar` con expansión a 20 variaciones, (e) Hook Matrix (`10–20` ganchos `0-3s`) y (f) parametrización formal de frameworks retóricos (`PAS`, `AIDA`, `BAB`, `Demo + Objeción`) junto a un contrato opcional **Timeline JSON** para Fase 3.  
[Seguro] La inspección empírica de `src/marketing/agents/creative-director.md` confirma tres deudas técnicas activas: referencias legacy a `etapa PRODUCIR` y rutas `memoria/cuentas/` / `memoria/institucional/`, uso del nombre de herramienta legacy `web_search` en lugar de `search_web` en su frontmatter, y ausencia de sus 3 Playbooks de Oro en `references/playbooks/creative-director/` (ADR 008 cubre actualmente 10 roles / 30 playbooks).  
[Seguro] En `scripts/package-tete360.mjs`, las carpetas `references/` y `templates/` se empaquetan recursivamente con `treeFiles()` en los 3 targets oficiales (`tete360.zip`, `tete360-claude.zip`, `tete360-codex.zip`), pero el listado de scripts en `scripts/` es una lista blanca explícita (líneas 210–225); por lo tanto, `angles-query.mjs` requiere registro explícito en el empaquetador. Asimismo, `tests/trend-hunter.test.mjs` (línea 279) valida una expresión regular estricta sobre la sintaxis de `/trend-hunter` que debe actualizarse para admitir los nuevos modos sin romper la retrocompatibilidad.  
[Probable] Particionar `208` ángulos en 8 archivos JSON (~26 por vertical) y filtrarlos con un CLI en Node.js puro reducirá en más de un `85%` los tokens inyectados por consulta creativa y mantendrá tiempos de respuesta locales `< 200 ms` (muy por debajo del umbral de `2 s`).  
[Especulando] Estandarizar el contrato opcional `Timeline JSON` (`schema_version: "1.0.0"`) en Fase 1 permitirá acoplar motores de TTS y renderizado en Fase 3 sin modificar los guiones de 4 columnas ni las plantillas existentes.

### 1.3. Historias de Usuario y Decisiones Vinculantes Cubiertas
Este ADR cubre el 100% de las historias `HU-01` a `HU-07` de [[Spec - Fabrica Creativa Alto Volumen Fase 1]] e implementa las **3 decisiones vinculantes aprobadas por el dueño**:
1. **8 Verticales Core (`>200` ángulos)**: Particionado en `references/angles/<vertical>.json` + `references/angles/index.json` (**26 ángulos por vertical = 208 ángulos únicos**) consultables mediante `scripts/angles-query.mjs`.
2. **Persistencia dedicada de `desarmar`**: Archivo independiente `Cuentas/<cliente>/Desarme-<slug>.md` (plantilla `templates/respira/09-desarme-creativo.md`) enlazado bidireccionalmente desde `Cuentas/<cliente>/Benchmarking.md`.
3. **Timeline JSON opcional**: Emitido exclusivamente bajo la bandera explícita `--timeline-json` en `/trend-hunter lote` y `/trend-hunter desarmar`.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura **100% nativa y de costo `$0`** compuesta por cuatro subsistemas desacoplados: (1) Biblioteca Modular de Ángulos + CLI determinista, (2) Extensión de `/trend-hunter` con `desarmar`, `--us`, Hook Matrix y `--timeline-json`, (3) Elevación de `creative-director` a RESPIRA® + ADR 008 (11 roles / 33 playbooks), y (4) Actualización de playbooks de `content-creator` y referencias cruzadas en `copywriter` preservando intactas las fronteras de [[ADR 009 - Independizar Content Creator|ADR 009]].

### 2.1. Diagrama de Arquitectura y Flujo de Fábrica Creativa (Fase 1)

```mermaid
flowchart TD
    subgraph Biblioteca ["1. Biblioteca Modular de Ángulos (HU-01 / HU-02)"]
        IDX["references/angles/index.json\n(8 verticales, taxonomía Schwartz 1-5)"] --> VJSON["references/angles/<vertical>.json\n(26 ángulos c/u = 208 totales)"]
        VJSON --> CLI["scripts/angles-query.mjs\n(--vertical --consciencia --objetivo --limit --json)"]
    end

    subgraph Roles ["2. Consumo Multi-Agente — Frontera ADR 009"]
        CLI -->|Big Idea y Ejes| CD["creative-director\n(RESPIRA® + 3 Playbooks ADR 008)"]
        CLI -->|Hooks 0-3s y Guiones 4 cols| CC["content-creator\n(PAS/AIDA/BAB/Demo + Hook Matrix)"]
        CLI -->|Primary Text, Headlines, Landing, Email| CPY["copywriter\n(Respuesta Directa Escrita)"]
    end

    subgraph TrendHunter ["3. /trend-hunter Ampliado (HU-03 / HU-04 / HU-05 / HU-06)"]
        TH_US["tendencias --us\n(Radar Upstream EE.UU. + Arquetipos)"] --> CC
        TH_BM["benchmark\n(Cuentas/<cliente>/Benchmarking.md)"] --> CC
        TH_DES["desarmar\n(ADN 6 ejes + 20 variaciones)"] --> CC
        TH_LOT["lote [--hook-matrix] [--timeline-json]\n(4x2x2, 3x1x2, 10-20 Hooks, JSON opcional)"] --> CC
    end

    subgraph CalidadPersistencia ["4. Brand Safety, Contratos y Obsidian"]
        CC --> BSF["scripts/brand-safety-filter.mjs\n(BSS >= 85 y S_comp == 100)"]
        BSF --> DES_MD["Cuentas/<cliente>/Desarme-<slug>.md\n(enlazado desde Benchmarking.md)"]
        BSF --> LOT_MD["Lote / Hook Matrix / Timeline JSON\n(opcional --timeline-json)"]
        DES_MD & LOT_MD --> HVAL["scripts/handoff-validator.mjs\n(Contrato 'desarme' y 'benchmarking')"]
    end

    subgraph Build ["5. Empaquetado Multi-Harness (v0.9.0)"]
        PKG["scripts/package-tete360.mjs"] --> AG["dist/tete360.zip"]
        PKG --> CL["dist/tete360-claude.zip"]
        PKG --> CX["dist/tete360-codex.zip"]
    end
```

### 2.2. Inventario Exacto de Archivos a CREAR (15 archivos)

| # | Ruta Relativa | Responsabilidad Exacta |
|---|---|---|
| 1 | `references/angles/index.json` | Índice maestro de los 8 verticales core, conteo total (`208`), versión del esquema (`1.0.0`), enums canónicos (`consciencia_schwartz` `1..5`, `objetivo`, `formato_sugerido`) y rutas relativas a cada archivo `<vertical>.json`. |
| 2 | `references/angles/ecommerce-dtc.json` | 26 ángulos únicos (`ECO-001`..`ECO-026`) cubriendo niveles Schwartz `1..5` y objetivos de campaña para E-commerce / DTC. |
| 3 | `references/angles/saas-b2b.json` | 26 ángulos únicos (`SAA-001`..`SAA-026`) para SaaS / B2B. |
| 4 | `references/angles/infoproductos-educacion.json` | 26 ángulos únicos (`INF-001`..`INF-026`) para Infoproductos / Educación. |
| 5 | `references/angles/salud-bienestar-estetica.json` | 26 ángulos únicos (`SAL-001`..`SAL-026`) para Salud / Bienestar / Estética (100% compliance ads, cero claims médicos prohibidos). |
| 6 | `references/angles/servicios-locales.json` | 26 ángulos únicos (`LOC-001`..`LOC-026`) para Servicios Locales. |
| 7 | `references/angles/inmobiliaria.json` | 26 ángulos únicos (`INM-001`..`INM-026`) para Inmobiliaria. |
| 8 | `references/angles/gastronomia-hospitalidad.json` | 26 ángulos únicos (`GAS-001`..`GAS-026`) para Gastronomía / Hospitalidad. |
| 9 | `references/angles/finanzas-consultoria.json` | 26 ángulos únicos (`FIN-001`..`FIN-026`) para Finanzas / Consultoría (100% compliance ads, cero promesas financieras garantizadas). |
| 10 | `scripts/angles-query.mjs` | Selector CLI determinista (ESM, cero dependencias) con soporte para `--vertical`, `--consciencia`, `--objetivo`, `--limit`, `--json`, `--list-verticals` y `--stats`, además de exports programáticos para tests. |
| 11 | `templates/respira/09-desarme-creativo.md` | Plantilla oficial de `Cuentas/<cliente>/Desarme-<slug>.md`: frontmatter tipado, Ficha Forense de ADN Creativo (6 ejes), tabla de 20 variaciones originales (`5 Hooks × 2 Ángulos × 2 Formatos`), auditoría Brand Safety, bloque opcional Timeline JSON y enlace `[[Benchmarking]]`. |
| 12 | `references/playbooks/creative-director/gold-standard.md` | Playbook de Oro Few-Shot de `creative-director` (ADR 008): Concepto Narrativo (Big Idea), ejes temáticos derivados de `angles-query.mjs` y Guía de Dirección de Arte (paleta, tipografía, encuadres, Safe Zones WCAG 2.1 AA). |
| 13 | `references/playbooks/creative-director/anti-patrones.md` | Matriz de 5 anti-patrones bloqueantes (`AP-CRD-01`..`AP-CRD-05`) y guía de remediación canónica. |
| 14 | `references/playbooks/creative-director/checklist-calidad.md` | Checklist pre-handoff en 4 bloques (Pre-flight, Big Idea y Dirección de Arte, Frontera ADR 009 / WCAG 2.1 AA, Persistencia Obsidian). |
| 15 | `tests/creative-factory-phase1.test.mjs` | Suite automatizada de Fase 1: integridad de >200 ángulos, CLI `angles-query.mjs` (felices, borde y `< 2s`), `/trend-hunter` ampliado (`--us`, arquetipos, `desarmar`, `--hook-matrix`, `--timeline-json`), migración RESPIRA® y 3 playbooks de `creative-director`, frontera ADR 009 y empaquetado multi-harness. |

### 2.3. Inventario Exacto de Archivos a MODIFICAR (16 archivos)

| # | Ruta Relativa | Modificación Requerida |
|---|---|---|
| 1 | `src/marketing/skills/trend-hunter/SKILL.md` | Ampliar sintaxis a `[tendencias [--us] \| benchmark \| desarmar \| lote [--hook-matrix] [--timeline-json]]`; añadir Radar Upstream EE.UU., Catálogo de 8 Arquetipos Visuales Replicables, protocolo `desarmar` (6 ejes + 20 variaciones + `Desarme-<slug>.md`), Hook Matrix (`10–20` hooks `0-3s`), frameworks retóricos (`PAS`, `AIDA`, `BAB`, `Demo + Objeción`) y contrato opcional Timeline JSON. |
| 2 | `src/marketing/skills/comandos/SKILL.md` | Actualizar fila `/trend-hunter` reflejando los modos ampliados y la persistencia `Cuentas/<cliente>/Desarme-<slug>.md`. |
| 3 | `src/marketing/agents/creative-director.md` | Migrar 100% a RESPIRA® (Etapas E y I), eliminar `PRODUCIR` y rutas `memoria/cuentas/` / `memoria/institucional/`, corregir tool legacy `web_search` → `search_web`, enlazar `references/playbooks/creative-director/`, añadir Paso 0 Pre-flight Check, matriz `AP-CRD-01`..`AP-CRD-05` y consumo de `scripts/angles-query.mjs` respetando ADR 009. |
| 4 | `src/marketing/agents/content-creator.md` | Añadir consumo de `scripts/angles-query.mjs` (traducción exclusiva a ganchos `0-3s`, guiones 4 cols y formatos nativos), referencia a modos ampliados de `/trend-hunter` (`--us`, `desarmar`, `--hook-matrix`, `--timeline-json`), catálogo de arquetipos y frameworks `PAS`/`AIDA`/`BAB`/`Demo + Objeción`. |
| 5 | `src/marketing/agents/copywriter.md` | Añadir referencia cruzada al consumo de `scripts/angles-query.mjs` traduciéndolo exclusivamente a Primary Text, Headlines, Descripciones, CTAs, Landing Pages y Email/CRM, manteniendo 100% la frontera ADR 009. |
| 6 | `references/playbooks/content-creator/gold-standard.md` | Subir `version` a `"1.1.0"`, declarar explícitamente el framework retórico (`PAS`, `AIDA`, `BAB`, `Demo + Objeción`) en los guiones de 4 columnas, añadir muestra de **Hook Matrix** (`10` hooks `0-3s`) y ejemplo opcional de **Timeline JSON** (`--timeline-json`). |
| 7 | `references/playbooks/content-creator/anti-patrones.md` | Subir `version` a `"1.1.0"`, incorporar detección de ausencia de framework retórico declarado y de Timeline JSON inválido cuando se activa `--timeline-json`. |
| 8 | `references/playbooks/content-creator/checklist-calidad.md` | Subir `version` a `"1.1.0"`, agregar verificaciones de consulta selectiva en `scripts/angles-query.mjs`, framework retórico explícito en guiones 4 columnas, 20 variaciones en `desarmar` y validez de Timeline JSON si aplica `--timeline-json`. |
| 9 | `templates/respira/08-benchmarking-cuenta.md` | Añadir subsección de enlaces a desarmes forenses dedicados (`[[Desarme-<slug>]]`) manteniendo 100% intactas las secciones obligatorias actuales. |
| 10 | `scripts/handoff-validator.mjs` | Registrar contrato `desarme` en `STAGE_CONTRACT_DEFINITIONS` (frontmatter y secciones obligatorias de `Desarme-<slug>.md`). |
| 11 | `scripts/package-tete360.mjs` | Agregar `'angles-query.mjs'` al arreglo de scripts empaquetados (líneas 210–225) para su distribución automática en Antigravity, Claude Code y OpenAI Codex. |
| 12 | `package.json` | Incrementar `version` a `"0.9.0"`, añadir script `"angles:query": "node scripts/angles-query.mjs"` y agregar `tests/creative-factory-phase1.test.mjs` al script `"test"`. |
| 13 | `README.md` | Actualizar versión/badges a `v0.9.0`, documentar Fábrica Creativa Fase 1 (biblioteca >200 ángulos, `npm run angles:query`, modos ampliados de `/trend-hunter`) y actualizar cobertura de Playbooks de Oro a **11 roles / 33 playbooks**. |
| 14 | `CHANGELOG.md` | Registrar entrada `[0.9.0]` detallando todas las capacidades de Fábrica Creativa Fase 1 y la migración RESPIRA® de `creative-director`. |
| 15 | `tests/agent-specialization.test.mjs` | Añadir `creative-director` (`tier: 'pro'`, `domain: 'marketing'`) a `CANONICAL_ROLES` elevando la validación ADR 008 de 10 a **11 roles canónicos**. |
| 16 | `tests/trend-hunter.test.mjs` | Actualizar la aserción de sintaxis de `/trend-hunter` (línea 279) para validar los modos ampliados (`tendencias`, `benchmark`, `desarmar`, `lote`) conservando el 100% de las pruebas Gherkin E1–E6. |

---

## 3. Decisión de Stack Visual y UI

[Seguro] **No aplica stack de interfaz web (UI) en esta iteración.** La Fase 1 (`v0.9.0`) opera 100% en CLI Node.js 22 LTS (ESM), archivos JSON particionados, definiciones Markdown y plantillas Obsidian.
- En cumplimiento de `[HV-FE-001]` (`Aprendizajes/Hipotesis-Validadas.md`), se mantienen `0` dependencias JavaScript externas y `0` bundles de interfaz web.
- Las plantillas (`09-desarme-creativo.md`, `08-benchmarking-cuenta.md`) y los playbooks de `creative-director` y `content-creator` refuerzan los criterios de accesibilidad WCAG 2.1 AA: etiquetas semafóricas textuales (`[VERDE]`, `[AMARILLO]`, `[ROJO]`), contraste mínimo $\ge 4.5:1$ en overlays y Safe Zones mobile-first (20% superior e inferior libres).

---

## 4. Alternativas Descartadas

### 4.1. Archivo Monolítico Único (`references/angles-catalog.md` o `angles.json` con >200 entradas)
- **Grounding Memoria**: `[Grounding Memoria]: Se descarta la alternativa de catálogo monolítico único debido al aprendizaje histórico HV-FE-001 registrado el 2026-11-18 (inyectar más de 200 guías indiscriminadamente satura el context window del agente y degrada su precisión).`
- **Motivo Adicional**: [Seguro] Incrementa el consumo de tokens por invocación en >80% y dificulta el mantenimiento por vertical.

### 4.2. Anexar los Desarmes de 20 Variaciones dentro de `Cuentas/<cliente>/Benchmarking.md`
- **Motivo de Descarte**: [Seguro] Descartada por **Decisión Vinculante #2 del dueño**. Anexar múltiples desarmes de 20 variaciones en un solo documento convertiría `Benchmarking.md` en un archivo inmanejable (>1,500 líneas), rompiendo la legibilidad y el Context-Folding en Obsidian.

### 4.3. Emitir Siempre el Bloque Timeline JSON en Todos los Guiones de `/trend-hunter lote`
- **Motivo de Descarte**: [Seguro] Descartada por **Decisión Vinculante #3 del dueño**. Duplicaría la extensión y el costo en tokens de cada guion estándar de 4 columnas cuando el usuario solo necesita rodaje humano. La bandera `--timeline-json` mantiene liviano el flujo por defecto.

### 4.4. Integrar APIs Externas de Ad Spy (Foreplay, Atria, Meta Ad Library Scraper Pago)
- **Motivo de Descarte**: [Seguro] Viola la restricción económica `$0` de Fase 1 y añade secretos de terceros innecesarios frente a la prospección nativa con `search_web` y la biblioteca local versionada.

---

## 5. Contratos Técnicos, Esquemas JSON y CLI

### 5.1. Contrato JSON-Schema de `references/angles/index.json`

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "AnglesIndex",
  "type": "object",
  "required": ["schema_version", "total_angles", "schwartz_levels", "objetivos_validos", "verticals"],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "total_angles": { "type": "integer", "minimum": 201 },
    "schwartz_levels": {
      "type": "object",
      "required": ["1", "2", "3", "4", "5"],
      "properties": {
        "1": { "type": "string" },
        "2": { "type": "string" },
        "3": { "type": "string" },
        "4": { "type": "string" },
        "5": { "type": "string" }
      }
    },
    "objetivos_validos": {
      "type": "array",
      "items": { "type": "string", "enum": ["captacion", "conversion", "retencion", "reactivacion", "autoridad"] },
      "minItems": 5
    },
    "verticals": {
      "type": "array",
      "minItems": 8,
      "maxItems": 8,
      "items": {
        "type": "object",
        "required": ["slug", "nombre", "archivo", "prefijo_id", "count"],
        "properties": {
          "slug": {
            "type": "string",
            "enum": [
              "ecommerce-dtc",
              "saas-b2b",
              "infoproductos-educacion",
              "salud-bienestar-estetica",
              "servicios-locales",
              "inmobiliaria",
              "gastronomia-hospitalidad",
              "finanzas-consultoria"
            ]
          },
          "nombre": { "type": "string", "minLength": 3 },
          "archivo": { "type": "string", "pattern": "^[a-z-]+\\.json$" },
          "prefijo_id": { "type": "string", "pattern": "^[A-Z]{3}$" },
          "count": { "type": "integer", "minimum": 25 }
        }
      }
    }
  }
}
```

### 5.2. Contrato JSON-Schema de `references/angles/<vertical>.json`

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "VerticalAnglesFile",
  "type": "object",
  "required": ["schema_version", "vertical", "nombre", "angles"],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "vertical": { "type": "string" },
    "nombre": { "type": "string" },
    "angles": {
      "type": "array",
      "minItems": 25,
      "items": {
        "type": "object",
        "required": [
          "id",
          "vertical",
          "consciencia_schwartz",
          "objetivo",
          "trigger",
          "objecion",
          "hook_seed",
          "formato_sugerido"
        ],
        "properties": {
          "id": { "type": "string", "pattern": "^[A-Z]{3}-[0-9]{3}$" },
          "vertical": { "type": "string" },
          "consciencia_schwartz": { "type": "integer", "minimum": 1, "maximum": 5 },
          "objetivo": {
            "type": "string",
            "enum": ["captacion", "conversion", "retencion", "reactivacion", "autoridad"]
          },
          "trigger": { "type": "string", "minLength": 15 },
          "objecion": { "type": "string", "minLength": 10 },
          "hook_seed": { "type": "string", "minLength": 15 },
          "formato_sugerido": {
            "type": "array",
            "minItems": 1,
            "items": { "type": "string", "minLength": 3 }
          }
        }
      }
    }
  }
}
```

### 5.3. Contrato CLI de `scripts/angles-query.mjs`

#### Request / Invocación CLI:
```text
node scripts/angles-query.mjs [--vertical <slug>] [--consciencia <1..5>] [--objetivo <objetivo>] [--limit <1..50>] [--json] [--list-verticals] [--stats]
```
- **Defaults**: `--limit 10` cuando se omite; formato de salida Markdown tabular compacto si no se pasa `--json`.
- **Exports ESM**: `loadAnglesIndex()`, `loadVerticalAngles(vertical)`, `queryAngles({ vertical, consciencia, objetivo, limit })`, `VALID_VERTICALS`, `VALID_OBJETIVOS`.

#### Successful Response (`exit 0`, modo `--json`):
```json
{
  "status": "success",
  "filters": {
    "vertical": "ecommerce-dtc",
    "consciencia": 2,
    "objetivo": "conversion",
    "limit": 5
  },
  "meta": {
    "total_matched": 6,
    "returned": 5,
    "catalog_total": 208
  },
  "data": [
    {
      "id": "ECO-007",
      "vertical": "ecommerce-dtc",
      "consciencia_schwartz": 2,
      "objetivo": "conversion",
      "trigger": "Costo oculto de reemplazar productos baratos cada pocos meses",
      "objecion": "El precio inicial parece más alto que una alternativa genérica",
      "hook_seed": "Si compras lo más barato dos veces al año, ya pagaste el doble",
      "formato_sugerido": ["Split-Screen-Contraste", "UGC-Camara-Directa"]
    }
  ]
}
```

#### Error Response (`exit 1`, modo `--json` o mensaje estructurado en `stderr`):
```json
{
  "status": "error",
  "error": {
    "code": "INVALID_VERTICAL",
    "message": "El vertical 'automotriz' no existe en la biblioteca de ángulos.",
    "field": "--vertical",
    "valid_values": [
      "ecommerce-dtc",
      "saas-b2b",
      "infoproductos-educacion",
      "salud-bienestar-estetica",
      "servicios-locales",
      "inmobiliaria",
      "gastronomia-hospitalidad",
      "finanzas-consultoria"
    ]
  }
}
```
Códigos de error tipados obligatorios: `INVALID_VERTICAL`, `INVALID_CONSCIENCIA` (valores válidos: `1..5`), `INVALID_OBJETIVO`, `INVALID_LIMIT` (`1..50`), `UNKNOWN_FLAG`.

### 5.4. Contrato Ampliado de `/trend-hunter` y Esquema **Timeline JSON** (`--timeline-json`)

#### Sintaxis Canónica:
```text
/trend-hunter <cliente>: [tendencias [--us] | benchmark | desarmar | lote [--hook-matrix] [--timeline-json]]
```

- **Catálogo de 8 Arquetipos Visuales Replicables** (integrado en `trend-hunter/SKILL.md`): `UGC-Camara-Directa`, `Split-Screen-Contraste`, `Green-Screen-Analisis`, `POV-Primera-Persona`, `Demo-Macro-ASMR`, `Whiteboard-Explicativo`, `B-Roll-Cinematico-VO`, `Entrevista-Callejera-Podcast` (cada uno con encuadre, rango de cortes en segundos y complejidad `Baja`/`Media`/`Alta`).
- **Plantilla `templates/respira/09-desarme-creativo.md`**:
  - Ruta en Obsidian: `<vault>/GeboArt.Dev/Proyectos/<cliente>/Cuentas/<cliente>/Desarme-<slug>.md` (enlazado desde `Cuentas/<cliente>/Benchmarking.md`).
  - Frontmatter obligatorio: `tipo: desarme-creativo`, `proyecto`, `etapa_respira`, `estado`, `fecha`, `anuncio_origen`, `arquetipo_visual`, `framework_retorico`, `variaciones_generadas: 20`, `brand_safety_score`, `veredict_brand_safety`, `referencia: "[[Benchmarking]]"`.
  - Secciones obligatorias (validadas por `scripts/handoff-validator.mjs` bajo clave `desarme`):
    1. `Ficha Forense de ADN Creativo (6 Ejes)`
    2. `Matriz de 20 Variaciones Originales` (`5 Hooks × 2 Ángulos × 2 Formatos`, 100% dentro de `plataformas_acordadas`)
    3. `Auditoría de Brand Safety` ($BSS \ge 85$ y $S_{comp} == 100$)
    4. `Guiones Priorizados en 4 Columnas` (y bloque opcional `Timeline JSON` si `--timeline-json`).

#### Contrato JSON-Schema de **Timeline JSON** (`--timeline-json`, preparado para Fase 3):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "CreativeTimelineV1",
  "type": "object",
  "required": ["schema_version", "piece_id", "cliente", "plataforma", "aspect_ratio", "duration_sec", "framework", "arquetipo_visual", "scenes"],
  "properties": {
    "schema_version": { "type": "string", "const": "1.0.0" },
    "piece_id": { "type": "string", "minLength": 3 },
    "cliente": { "type": "string", "minLength": 2 },
    "plataforma": { "type": "string", "minLength": 2 },
    "aspect_ratio": { "type": "string", "enum": ["9:16", "4:5", "1:1", "16:9"] },
    "duration_sec": { "type": "number", "minimum": 6, "maximum": 180 },
    "framework": { "type": "string", "enum": ["PAS", "AIDA", "BAB", "Demo + Objeción"] },
    "arquetipo_visual": { "type": "string", "minLength": 3 },
    "brand_safety": {
      "type": "object",
      "required": ["bss", "compliance", "verdict"],
      "properties": {
        "bss": { "type": "number", "minimum": 85, "maximum": 100 },
        "compliance": { "type": "integer", "const": 100 },
        "verdict": { "type": "string", "const": "APROBADO" }
      }
    },
    "scenes": {
      "type": "array",
      "minItems": 4,
      "items": {
        "type": "object",
        "required": ["scene_index", "start_sec", "end_sec", "segment", "visual", "voiceover", "sfx", "overlay_text", "safe_zone"],
        "properties": {
          "scene_index": { "type": "integer", "minimum": 1 },
          "start_sec": { "type": "number", "minimum": 0 },
          "end_sec": { "type": "number", "exclusiveMinimum": 0 },
          "segment": { "type": "string", "enum": ["hook_0_3s", "problem_3_15s", "solution_15_45s", "cta_loop_45_60s"] },
          "visual": { "type": "string", "minLength": 10 },
          "voiceover": { "type": "string", "minLength": 5 },
          "sfx": { "type": "string" },
          "overlay_text": { "type": "string", "maxLength": 70 },
          "safe_zone": { "type": "string", "enum": ["upper_third", "center_safe", "lower_safe"] }
        }
      }
    }
  }
}
```

### 5.5. Contrato de Fronteras Multi-Agente al Consumir Ángulos (Preservación ADR 009)

| Rol | Comando de Consulta | Traducción Permitida del Ángulo | Prohibición Explícita (ADR 009) |
|---|---|---|---|
| `creative-director` | `node scripts/angles-query.mjs --vertical <v> --consciencia <1-5>` | Big Idea, ejes temáticos de campaña y dirección de arte | No redacta guiones de 4 columnas ni copys finales de pauta |
| `content-creator` | `node scripts/angles-query.mjs --vertical <v> --objetivo <o>` | Hooks duales `0-3s`, guiones 4 columnas (`PAS`/`AIDA`/`BAB`/`Demo + Objeción`), Hook Matrix y formatos nativos | No redacta Primary Text, Headlines, landings ni secuencias Email/CRM |
| `copywriter` | `node scripts/angles-query.mjs --vertical <v> --consciencia <1-5>` | Primary Text, Headlines, Descripciones, CTAs escritos, Landing Pages y secuencias Email/CRM | No produce guiones de video en 4 columnas, storyboards ni `/trend-hunter` |

---

## 6. Seguridad, Brand Safety y Gobernanza Nivel 3

1. **Zero-Secrets y Costo `$0`**: Ningún archivo JSON, script CLI, plantilla o playbook contiene claves, tokens o llamadas de red pagas. Validado deterministamente por `npm run security:scan`.
2. **Validación de Entrada y Blindaje Path Traversal en `scripts/angles-query.mjs`**: El parámetro `--vertical` se valida estrictamente contra una lista blanca cerrada (`VALID_VERTICALS` leída desde `index.json`); nunca se interpola entrada arbitraria del usuario en `path.join()` para impedir ataques de *path traversal* (`../`).
3. **Compliance Publicitario en Verticales Sensibles**: Los 52 ángulos de `salud-bienestar-estetica.json` y `finanzas-consultoria.json` deben redactarse con `0` promesas médicas absolutas ni promesas de enriquecimiento garantizado, superando `scripts/brand-safety-filter.mjs` con $BSS \ge 85$ y $S_{comp} == 100$.
4. **Cero Rutas Absolutas Windows**: Todo script, JSON, playbook y plantilla usa exclusivamente rutas relativas (`references/angles/...`) o tokens contextuales (`<vault>/GeboArt.Dev/...`).
5. **Gobernanza Nivel 3**: Esta iteración tiene coste `$0` USD y no realiza mutaciones destructivas ni gasto en pauta. La aprobación de este ADR (Pausa 2), la sincronización local (`npm run harness:sync`) y la publicación de release `v0.9.0` quedan sujetas a confirmación explícita del dueño.

---

## 7. Plan de Implementación Atómico por Roles

### Tareas Asignadas a `backend-dev` (Orden Estricto de Ejecución)
- [ ] **Tarea 1 (Biblioteca de >200 Ángulos)**: Crear `references/angles/index.json` y los 8 archivos `references/angles/<vertical>.json` con 26 ángulos únicos cada uno (**208 totales**), respetando el JSON-Schema de las Secciones 5.1–5.2 y 100% Brand Safety en verticales sensibles.
- [ ] **Tarea 2 (CLI Determinista `angles-query.mjs`)**: Implementar `scripts/angles-query.mjs` con flags `--vertical`, `--consciencia`, `--objetivo`, `--limit`, `--json`, `--list-verticals`, `--stats`, lista blanca anti-path-traversal, códigos de error tipados y exports ESM.
- [ ] **Tarea 3 (Plantilla y Contrato de `desarmar`)**: Crear `templates/respira/09-desarme-creativo.md`, enlazar `[[Desarme-<slug>]]` en `templates/respira/08-benchmarking-cuenta.md` y registrar el contrato `desarme` en `scripts/handoff-validator.mjs`.
- [ ] **Tarea 4 (Ampliación de `/trend-hunter` y `/comandos`)**: Actualizar `src/marketing/skills/trend-hunter/SKILL.md` (`--us`, 8 Arquetipos Visuales, `desarmar` con 6 ejes + 20 variaciones, `--hook-matrix` 10–20 hooks, frameworks `PAS`/`AIDA`/`BAB`/`Demo + Objeción`, `--timeline-json`) y `src/marketing/skills/comandos/SKILL.md`.
- [ ] **Tarea 5 (Migración `creative-director` + 3 Playbooks de Oro ADR 008)**: Actualizar `src/marketing/agents/creative-director.md` (RESPIRA® Etapas E/I, 0 referencias legacy, `search_web`, Pre-flight Check, `AP-CRD-01`..`AP-CRD-05`, consumo de ángulos ADR 009) y crear `references/playbooks/creative-director/{gold-standard,anti-patrones,checklist-calidad}.md`.
- [ ] **Tarea 6 (Actualización `content-creator` y `copywriter`)**: Actualizar `src/marketing/agents/content-creator.md`, sus 3 playbooks en `references/playbooks/content-creator/` (`version: "1.1.0"`, frameworks `PAS`/`AIDA`/`BAB`/`Demo + Objeción`, Hook Matrix y muestra opcional Timeline JSON) y añadir referencia cruzada de `angles-query.mjs` en `src/marketing/agents/copywriter.md` sin romper ADR 009.
- [ ] **Tarea 7 (Empaquetado, Versión `0.9.0` y Documentación)**: Agregar `'angles-query.mjs'` a `scripts/package-tete360.mjs`; subir `package.json` a `"0.9.0"`, añadir script `"angles:query"` y registrar `tests/creative-factory-phase1.test.mjs`; actualizar `README.md` y `CHANGELOG.md`.
- [ ] **Tarea 8 (Suite de Pruebas)**: Crear `tests/creative-factory-phase1.test.mjs`, actualizar `tests/agent-specialization.test.mjs` (11 roles canónicos) y actualizar la regex de sintaxis en `tests/trend-hunter.test.mjs` (línea 279).

### Tareas Asignadas a `frontend-dev`
- N/A (feature 100% CLI/Markdown/JSON sin interfaz web).

### Tareas Asignadas a `qa-engineer`
- [ ] **Tarea 9 (Ejecución de Tests y Seguridad)**: Ejecutar `npm test` (18 suites, 100% verde, 0 regresiones) y `npm run security:scan` (0 hallazgos).
- [ ] **Tarea 10 (Auditoría de Empaquetado Multi-Harness y Rendimiento CLI)**: Ejecutar `npm run package` y validar que `dist/tete360.zip`, `dist/tete360-claude.zip` y `dist/tete360-codex.zip` incluyen `scripts/angles-query.mjs`, `references/angles/*.json`, `references/playbooks/creative-director/*` y `templates/respira/09-desarme-creativo.md`; verificar tiempo de respuesta de `angles-query.mjs` `< 2 s`.
- [ ] **Tarea 11 (Higiene, Brand Safety y Compatibilidad)**: Verificar `0` referencias legacy en `creative-director.md`, `0` rutas absolutas Windows en el repo, Brand Safety ($BSS \ge 85$, $S_{comp} == 100$) sobre ángulos sensibles y cumplimiento de `tests/content-creator.test.mjs`.

### Tareas Asignadas a `code-reviewer`
- [ ] **Tarea 12 (Revisión Final)**: Auditar cumplimiento de las 3 decisiones vinculantes, esquema JSON de los 208 ángulos, fronteras ADR 009, paridad ADR 008 (11 roles / 33 playbooks), SemVer `0.9.0` y documentación actualizada.

---

## 8. Riesgos, Consecuencias y Mitigaciones

| Riesgo / Consecuencia | Certeza | Impacto | Mitigación Arquitectónica |
|---|---|---|---|
| **Ruptura de `tests/trend-hunter.test.mjs` por cambio de sintaxis en `SKILL.md`** | `[Seguro]` | Alto | Actualizar la regex de línea 279 en `tests/trend-hunter.test.mjs` en la misma iteración, preservando retrocompatibilidad de `tendencias`, `benchmark` y `lote`. |
| **Falsos positivos de Brand Safety en ángulos de Salud o Finanzas** | `[Probable]` | Medio | Validar los archivos `salud-bienestar-estetica.json` y `finanzas-consultoria.json` mediante test automatizado contra `scripts/brand-safety-filter.mjs` ($S_{comp} == 100$). |
| **Omisión de `scripts/angles-query.mjs` en paquetes ZIP multi-harness** | `[Seguro]` | Alto | Registrar explícitamente `'angles-query.mjs'` en `scripts/package-tete360.mjs` y añadir aserción de presencia en los 3 ZIPs dentro de `tests/creative-factory-phase1.test.mjs`. |
| **Desalineación de conteo entre `index.json` y los 8 archivos `<vertical>.json`** | `[Probable]` | Medio | Validar en test automatizado que `index.total_angles === sum(vertical.count) === ángulos reales > 200` y que no existan IDs duplicados. |
| **Consecuencia positiva: escalado 3x–10x en volumen de testeo creativo con `$0` costo externo** | `[Probable]` | Positivo | Permite pasar de lotes `3x1x2` (6 variantes) a `desarmar` (20 variaciones) y Hook Matrix (`10–20` hooks) sin context-bloat (`[HV-FE-001]`). |
