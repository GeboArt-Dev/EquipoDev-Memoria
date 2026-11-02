---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "004"
estado: aprobado
aprobado_por: CEO (Aprobado en Pausa 2)
fecha_aprobacion: 2026-10-30
fecha: 2026-10-30
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Especialista SEO e Integraciones SEM-SEO]]"
decisiones_ceo:
  publicacion: "Carga de campañas en borrador en plataformas por los agentes; publicación y activación final estrictamente humana (Nivel 3)."
  extraccion_conectores: "Modelo híbrido: bajo demanda en análisis/auditorías y sincronización fresca cuando haya campañas activas montadas."
  enlazado_externo: "Enfocado en SEO On-Page, interlinking jerárquico interno y activos enlazables; sin prospección agresiva de backlinks externos en esta fase."
  canibalizacion_marca: "Notificación explícita al operador humano con sugerencia de ajuste, sin pausar de forma automática sin confirmación."
---

# ADR 004: Especialista SEO (`seo-specialist`), Suite de Conectores SEM & SEO y Motor de Sinergia Orgánico-Pagado

- **Estado**: Propuesto para aprobación de la CEO (Pausa 2 de Gobernanza)
- **Fecha**: 2026-10-30
- **Proyecto**: [[TETE360]]
- **Dominio**: Posicionamiento Orgánico (SEO), Performance Publicitario (SEM), Conectores de Plataformas (GSC, Google Ads, GA4, Meta), Gobernanza Nivel 3, Metodología RESPIRA®

---

## 1. Contexto, Diagnóstico y Decisiones de la CEO

### 1.1. Diagnóstico Técnico de la Situación Actual
[Seguro] La suite operativa actual de TÊTE 360 cuenta con cobertura de pauta publicitaria en motores y redes mediante el agente `performance-buyer`, pero carece de un especialista técnico dedicado a la indexabilidad, rastreo, arquitectura semántica y optimización para motores de búsqueda (SEO).  
[Seguro] El repositorio no dispone de una capa desacoplada de conectores que permita extraer telemetría estructurada desde las APIs oficiales de Google Search Console, Google Ads, GA4 y Meta Marketing API, obligando al ingreso manual o hipotético de datos en los análisis de `/revelacion` y `/resultados`.  
[Probable] Esta asimetría produce un incremento directo en el Costo de Adquisición de Clientes Combinado (*Blended CAC*) al no rentabilizar la autoridad orgánica acumulada del dominio ni retroalimentar las consultas de búsqueda exitosas (*Search Query Reports*) hacia la creación de contenido orgánico y páginas pilares.  
[Probable] La ausencia de un cruce formal entre datos de subasta pagada y posicionamiento orgánico propicia la canibalización de términos de marca, desperdiciando presupuesto publicitario en clics que el sitio web captaría de forma gratuita en posición #1.  
[Especulando] La integración de un adaptador polimórfico de conectores y un motor de detección de sinergias SEM-SEO permitirá reducir entre un 15% y un 25% el CAC blended en cuentas con servicio integral activo y recuperar un 20% del presupuesto de pauta de marca para reinvertirlo en términos no de marca de alta conversión.

### 1.2. Decisiones Vinculantes de la CEO (Dueño)
En alineación estricta con la gobernanza empresarial y la definición de producto, el diseño arquitectónico implementa las cuatro directrices no negociables aprobadas por la CEO:
1. **Publicación y Activación de Campañas (Gobernanza Nivel 3)**: Los subagentes y conectores únicamente tienen autorización para estructurar, validar y cargar campañas en modo *Borrador* (*Draft*) en las plataformas publicitarias (Google Ads, Meta Ads). La publicación efectiva y activación del gasto publicitario real es una compuerta de aprobación manual estrictamente humana ejecutada por la CEO u operador habilitado.
2. **Modelo de Extracción de Conectores (Híbrido)**: La ingesta de datos se ejecuta bajo demanda cuando se invocan skills de diagnóstico o reporte (`/revelacion`, `/resultados`, `/seo report`), complementada por un mecanismo de caché local con sincronización fresca (*stale-while-revalidate*) si existen campañas activas montadas, evitando polling innecesario y saturación de cuotas de API.
3. **Estrategia de Enlazado Externo (Link Building Ético)**: La disciplina de enlaces se concentra en optimización On-Page estricta, arquitectura jerárquica SILO, interlinking contextual interno y creación de activos enlazables (*link baiting* orgánico/editorial). Queda explícitamente descartada cualquier técnica de prospección automatizada de backlinks, redes privadas de blogs (PBN) o compra de enlaces.
4. **Política de Canibalización de Marca SEM-SEO**: Cuando el motor detecte que el sitio web domina orgánicamente la posición #1-#3 con alta cuota de impresiones (>80%) y nula presión de competidores en subasta, generará una **notificación explícita con recomendación de ajuste presupuestario** en `Pendientes.md`. El sistema tiene expresamente prohibido pausar anuncios o campañas de forma desatendida.

### 1.3. Historias de Usuario Cubiertas (Spec de Origen)
El presente ADR formaliza la solución técnica para el 100% de los requerimientos aprobados en [[Spec - Especialista SEO e Integraciones SEM-SEO]]:
- **HU1 (Auditoría Web Técnica y Core Web Vitals)**: Evaluación de `robots.txt`, `sitemap.xml`, directivas `meta robots`, canonicals y métricas LCP, INP, CLS.
- **HU2 (Keyword Research y Topic Clusters)**: Agrupación semántica por intención de búsqueda (Informativa, Navegacional, Comercial, Transaccional) y matriz de mapeo URL-Keyword anti-canibalización.
- **HU3 (Optimización On-Page y Arquitectura SILO)**: Jerarquía semántica de encabezados (H1 único, H2/H3 secuenciales), longitud de metadatos (Title ≤ 60 chars, Meta Description 120-155 chars) y marcado estructurado Schema.org en formato JSON-LD.
- **HU4 (Estrategia de Enlazado y Co-creación Editorial)**: Briefs SEO estructurados para `copywriter`, directivas de interlinking interno (mínimo 2 enlaces contextuales hacia páginas pilares) y pautas White-Hat.
- **HU5 (Informes de Rendimiento SEO y KPIs Orgánicos)**: Desglose de impresiones, clics, CTR, posición media (GSC) y sesiones orgánicas con conversiones (GA4) en `Resultados/Reporte-Telemetria-Dual.md`, alertando anomalías (>20% de caída en 7 días).
- **HU6 (Habilidad de Integración y Conectores de Plataformas SEM & SEO)**: Conectores estandarizados para GSC, Google Ads, GA4 y Meta Ads API / CAPI con aislamiento de secretos (*Zero-Secrets*) y cruce bidireccional de inteligencia.
- **HU7 (Integración Metodológica RESPIRA®)**: Articulación del `seo-specialist` y sus artefactos en las 7 etapas del ciclo metodológico con validación de prerrequisitos.

---

## 2. Decisión Arquitectónica y Diseño de Componentes

Se adopta una arquitectura desacoplada de **Agente Especialista SEO (`seo-specialist`), Skill Modular Multi-Comando `/seo`, Capa de Adaptadores de Conectividad SEM-SEO Polimórfica y Motor de Sinergia Bidireccional con Gobernanza Nivel 3**:

```mermaid
flowchart TD
    subgraph Orquestacion_RESPIRA ["Orquestación y Habilidades Modulares"]
        RESPIRA_STAGE["Etapas RESPIRA®\n(/revelacion, /estructura, /sistema, /resultados)"]
        SKILL_SEO["Skill Modular /seo\n(audit | keywords | onpage | brief | synergy | report)"]
    end

    subgraph Agente_SEO ["Especialista Orgánico"]
        AGENT_SEO["seo-specialist.md\n(Estrategia On-Page, SILO, Schema.org, Briefs)"]
    end

    subgraph Agentes_Colaboradores ["Colaboración Interdepartamental"]
        PB["performance-buyer\n(SEM / Ads)"]
        CW["copywriter\n(Redacción)"]
        UX["ux-designer\n(Core Web Vitals)"]
        QA["qa-director / qa-engineer\n(Doble QA)"]
    end

    subgraph Capa_Conectores ["Capa Unificada de Conectores (src/marketing/connectors/)"]
        ADAPTER["PlatformAdapter (Fachada Polimórfica)"]
        GSC_CONN["GoogleSearchConsoleConnector"]
        GADS_CONN["GoogleAdsConnector"]
        GA4_CONN["GA4AnalyticsConnector"]
        META_CONN["MetaAdsConnector"]
        CACHE_MGR["ConnectorCacheManager\n(.cache/connectors/ - TTL Híbrido)"]
    end

    subgraph Motor_Sinergia ["Motor de Inteligencia SEM-SEO (scripts/sem-seo-synergy.mjs)"]
        SYNERGY_ENG["SEM-SEO Synergy Engine"]
        OPP_SEO["Oportunidades SEO\n(Alto CPC / Baja Posición Orgánica)"]
        BRAND_CANNIBAL["Detección de Canibalización de Marca\n(Pos #1 Orgánica + Cero Competencia)"]
    end

    subgraph Gobernanza_Seguridad ["Gobernanza y Aislamiento de Secretos"]
        ENV_LOCAL[".env.local / Env Vars\n(Zero-Secrets en Git y Vault)"]
        SCANNER["vault-security-scanner.mjs\n(Interceptor Pre-Escritura Obsidian)"]
        GOV_GATE["Compuerta Nivel 3 (CEO)\n(Notificación en Pendientes.md)"]
    end

    subgraph Boveda_Memoria ["Memoria Persistente Obsidian (D:\\EquipoDev-Memoria)"]
        VAULT_PERFIL["Perfil-Cliente.md"]
        VAULT_ESTRUC["Estructura/Narrativa-y-UX.md"]
        VAULT_SISTEMA["Sistema/ADR-Hibrido.md"]
        VAULT_PEND["Pendientes.md (Compuerta Nivel 3)"]
        VAULT_REPORT["Resultados/Reporte-Telemetria-Dual.md"]
    end

    SKILL_SEO --> AGENT_SEO
    RESPIRA_STAGE --> SKILL_SEO
    AGENT_SEO <--> PB
    AGENT_SEO <--> CW
    AGENT_SEO <--> UX
    AGENT_SEO <--> QA

    SKILL_SEO --> ADAPTER
    ADAPTER --> GSC_CONN
    ADAPTER --> GADS_CONN
    ADAPTER --> GA4_CONN
    ADAPTER --> META_CONN
    ADAPTER <--> CACHE_MGR

    GSC_CONN -.-> ENV_LOCAL
    GADS_CONN -.-> ENV_LOCAL
    GA4_CONN -.-> ENV_LOCAL
    META_CONN -.-> ENV_LOCAL

    ADAPTER --> SYNERGY_ENG
    SYNERGY_ENG --> OPP_SEO
    SYNERGY_ENG --> BRAND_CANNIBAL

    BRAND_CANNIBAL --> GOV_GATE
    GOV_GATE --> VAULT_PEND

    OPP_SEO --> VAULT_ESTRUC
    ADAPTER --> VAULT_REPORT

    VAULT_PEND -.-> SCANNER
    VAULT_REPORT -.-> SCANNER
    VAULT_PERFIL -.-> SCANNER
```

### 2.1. Componentes Afectados y Archivos del Repositorio

| Ámbito | Archivo | Acción | Responsable |
|---|---|---|---|
| **Agente Especialista** | `src/marketing/agents/seo-specialist.md` | Crear | `backend-dev` |
| **Skill Modular** | `src/marketing/skills/seo/SKILL.md` | Crear | `backend-dev` |
| **Arquitectura Conectores** | `src/marketing/connectors/base-connector.mjs` | Crear | `backend-dev` |
| **Arquitectura Conectores** | `src/marketing/connectors/gsc-connector.mjs` | Crear | `backend-dev` |
| **Arquitectura Conectores** | `src/marketing/connectors/gads-connector.mjs` | Crear | `backend-dev` |
| **Arquitectura Conectores** | `src/marketing/connectors/ga4-connector.mjs` | Crear | `backend-dev` |
| **Arquitectura Conectores** | `src/marketing/connectors/meta-connector.mjs` | Crear | `backend-dev` |
| **Arquitectura Conectores** | `src/marketing/connectors/platform-adapter.mjs` | Crear | `backend-dev` |
| **Motor de Sinergia** | `scripts/sem-seo-synergy.mjs` | Crear | `backend-dev` |
| **Seguridad de Bóveda** | `scripts/vault-security-scanner.mjs` | Modificar (añadir regex Google Service Account, API Keys y OAuth) | `backend-dev` |
| **Templates Canónicos** | `templates/respira/09-auditoria-seo-tecnica.md` | Crear | `frontend-dev` |
| **Templates Canónicos** | `templates/respira/10-brief-contenido-seo.md` | Crear | `frontend-dev` |
| **Pruebas Automatizadas** | `tests/seo-specialist.test.mjs` | Crear | `qa-engineer` |
| **Pruebas Automatizadas** | `tests/platform-connectors.test.mjs` | Crear | `qa-engineer` |
| **Pruebas Automatizadas** | `tests/sem-seo-synergy.test.mjs` | Crear | `qa-engineer` |
| **Pruebas Existentes** | `tests/tete-team.test.mjs` | Modificar (incorporar `seo-specialist` y skill `seo`) | `qa-engineer` |
| **Empaquetado y Plugin** | `scripts/package-tete360.mjs` | Modificar (incluir conectores en empaquetado `dist/`) | `backend-dev` |
| **Índice Memoria Vault** | `d:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\TETE360\TETE360.md` | Modificar (enlazar ADR 004) | `backend-dev` |

---

## 3. Alternativas Descartadas

| Alternativa Evaluada | Veredicto | Justificación Técnica Objetiva del Descarte |
|---|---|---|
| **1. Uso exclusivo de APIs SaaS de terceros (ej. Ahrefs / Semrush API)** | **Descartada** | [Seguro] Implica un coste fijo mensual recurrente elevado ($200-$500/mes) que no es viable para todas las cuentas, genera dependencia de vendor-lockin y no provee datos de primera parte (*first-party data*) reales de conversión o cuota de impresión directa de las cuentas publicitarias propias. Se priorizan las APIs oficiales de Google y Meta, dejando APIs SEO de terceros como enriquecimiento secundario opcional. |
| **2. Daemon de Sincronización Continua 24/7 en Segundo Plano** | **Descartada** | [Seguro] Google Search Console tiene latencia de consolidación de datos de 48 a 72 horas, por lo que un demonio continuo consume recursos de cómputo inútilmente y expone al sistema a bloqueos por cuota de API (*Rate Limits*). El modelo híbrido (bajo demanda + caché fresco con TTL) cumple con exactitud los requerimientos de telemetría sin sobrecostes de infraestructura. |
| **3. Pausado Automático Desatendido de Campañas de Marca en Canibalización (Nivel 4/5)** | **Descartada** | [Seguro] Excluida expresamente por la CEO. En entornos altamente competitivos de subasta, un competidor agresivo puede ingresar pujando por la marca en tiempo real; pausar la pauta automáticamente sin confirmación humana arriesga pérdida catastrófica de ventas inmediatas y degradación del Ad Rank acumulado. |
| **4. Almacenamiento de Tokens de Acceso dentro de los Documentos de Obsidian** | **Descartada** | [Seguro] Viola frontalmente la política *Zero-Secrets* de Tête Creative Agency. La bóveda de Obsidian se sincroniza y respalda entre entornos de agentes; exponer un token en texto plano compromete las cuentas comerciales y activa el bloqueo crítico del escáner de seguridad pre-escritura. |

---

## 4. Contratos de API, CLI y Esquemas de Datos

### 4.1. Interfaz Polimórfica de Conectores (`BaseConnector`)

Todos los conectores de plataforma extienden la clase abstracta `BaseConnector`, asegurando tipado, manejo de cuotas, reintentos con backoff exponencial e idempotencia:

```javascript
// Contrato base para conectores de plataforma SEM-SEO
export class BaseConnector {
  /**
   * @param {string} platform - 'gsc' | 'google_ads' | 'ga4' | 'meta_ads'
   * @param {Object} config - Configuración de autenticación saneada (sin secretos crudos en logs)
   */
  constructor(platform, config = {}) {
    if (this.constructor === BaseConnector) {
      throw new Error("BaseConnector es una clase abstracta y no puede instanciarse directamente.")
    }
    this.platform = platform
    this.config = config
  }

  /**
   * Extrae métricas de la plataforma normalizadas
   * @param {Object} queryParams
   * @param {string} queryParams.accountId - ID de cuenta publicitaria o propiedad web
   * @param {string} queryParams.startDate - Formato YYYY-MM-DD
   * @param {string} queryParams.endDate - Formato YYYY-MM-DD
   * @param {string[]} queryParams.metrics - Lista de métricas solicitadas
   * @param {string[]} [queryParams.dimensions] - Dimensiones de desglose
   * @returns {Promise<NormalizedMetricPayload>}
   */
  async fetchMetrics(queryParams) {
    throw new Error("Método fetchMetrics() debe ser implementado por el conector hijo.")
  }

  /**
   * Ejecuta una llamada HTTP con reintentos idempotentes y retroceso exponencial
   */
  async executeWithRetry(fn, maxRetries = 3, baseDelayMs = 1000) {
    let attempt = 0
    while (attempt < maxRetries) {
      try {
        return await fn()
      } catch (error) {
        attempt++
        if (attempt >= maxRetries || !this.isRetryableError(error)) {
          throw error
        }
        const delay = baseDelayMs * Math.pow(2, attempt) + Math.random() * 200
        await new Promise(resolve => setTimeout(resolve, delay))
      }
    }
  }

  isRetryableError(error) {
    const status = error?.status || error?.statusCode
    return status === 429 || (status >= 500 && status <= 504)
  }
}
```

### 4.2. Contrato de Datos Normalizado (`NormalizedMetricPayload`)

Payload estandarizado en formato JSON emitido por la fachada `PlatformAdapter`:

```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "NormalizedMetricPayload",
  "type": "object",
  "required": ["account_id", "plataforma", "tipo_canal", "rango_fechas", "metricas_totales", "desglose"],
  "properties": {
    "account_id": { "type": "string" },
    "plataforma": { "type": "string", "enum": ["gsc", "google_ads", "ga4", "meta_ads"] },
    "tipo_canal": { "type": "string", "enum": ["organico", "pagado"] },
    "rango_fechas": {
      "type": "object",
      "required": ["inicio", "fin"],
      "properties": {
        "inicio": { "type": "string", "format": "date" },
        "fin": { "type": "string", "format": "date" }
      }
    },
    "metricas_totales": {
      "type": "object",
      "required": ["impresiones", "clics"],
      "properties": {
        "impresiones": { "type": "integer", "minimum": 0 },
        "clics": { "type": "integer", "minimum": 0 },
        "ctr": { "type": "number", "minimum": 0, "maximum": 1 },
        "costo_total": { "type": "number", "minimum": 0 },
        "cpc_medio": { "type": "number", "minimum": 0 },
        "posicion_media": { "type": "number", "minimum": 0 },
        "conversiones": { "type": "number", "minimum": 0 },
        "valor_conversiones": { "type": "number", "minimum": 0 }
      }
    },
    "desglose": {
      "type": "array",
      "items": {
        "type": "object",
        "required": ["termino_o_url", "impresiones", "clics"],
        "properties": {
          "termino_o_url": { "type": "string" },
          "impresiones": { "type": "integer" },
          "clics": { "type": "integer" },
          "ctr": { "type": "number" },
          "posicion": { "type": "number" },
          "cpc": { "type": "number" },
          "conversiones": { "type": "number" }
        }
      }
    }
  }
}
```

### 4.3. Contrato de Sinergia y Notificación de Canibalización

Estructura de payload emitida por `scripts/sem-seo-synergy.mjs`:

```json
{
  "cliente": "my-tete-shop",
  "fecha_analisis": "2026-10-30",
  "oportunidades_seo": [
    {
      "keyword": "crema hidratante con acido hialuronico",
      "gads_cpc": 1.45,
      "gads_conversiones": 18,
      "posicion_organica_actual": null,
      "accion_recomendada": "Crear artículo pilar e integrar en SILO /cuidado-facial/"
    }
  ],
  "alertas_canibalizacion_marca": [
    {
      "keyword_marca": "my tete shop skincare",
      "posicion_organica": 1.1,
      "cuota_impresion_organica": 0.94,
      "ctr_organico": 0.42,
      "gads_gasto_30d": 320.50,
      "gads_cpc_medio": 0.65,
      "competidores_en_subasta": 0,
      "severidad": "media",
      "recomendacion_ceo": "Evaluar reducción de puja o exclusión en campaña de marca para ahorrar ~$320/mes",
      "requiere_aprobacion_nivel_3": true
    }
  ]
}
```

### 4.4. Contratos de CLI y Subcomandos del Skill `/seo`

La invocación en chat o CLI opera bajo la siguiente firma determinista:

| Comando | Parámetros | Artefacto Generado / Actualizado |
|---|---|---|
| `/seo audit [cliente] [--cwv]` | Cuenta cliente obligatoria | `<vault>/Proyectos/<cliente>/Resultados/Auditoria-SEO-Tecnica.md` |
| `/seo keywords [cliente] [cluster]` | Cuenta y término semilla | `<vault>/Proyectos/<cliente>/Estructura/Keyword-Research.md` |
| `/seo onpage [cliente] [ruta]` | URL interna o ruta relativa | Salida técnica con metadatos y Schema JSON-LD para `frontend-dev` |
| `/seo brief [cliente] [tema]` | Tema del calendario | `<vault>/Proyectos/<cliente>/Estructura/Brief-SEO-[tema].md` |
| `/seo synergy [cliente]` | Cuenta cliente | `<vault>/Proyectos/<cliente>/Planificacion/Matriz-Sinergia-SEM-SEO.md` |
| `/seo report [cliente]` | Cuenta cliente | `<vault>/Proyectos/<cliente>/Resultados/Reporte-Telemetria-Dual.md` |

---

## 5. Seguridad, Aislamiento de Secretos y Cumplimiento

### 5.1. Paradigma Zero-Secrets y Aislamiento de Entorno
1. **Credenciales en Entorno Seguro**: Todas las claves privadas, credenciales de cuenta de servicio de Google (*Service Account JSON*), tokens de actualización OAuth (*Refresh Tokens*) y *System User Access Tokens* de Meta deben inyectarse exclusivamente a través de variables de entorno del sistema o en archivos locales no rastreados (`.env.local` registrado en `.gitignore`).
2. **Cero Tokens en Bóveda Obsidian**: Queda terminantemente prohibido escribir secretos, API keys o cadenas codificadas en Base64 en cualquier nota de `D:\EquipoDev-Memoria\`.
3. **Ofuscación en Logs y Salidas**: Las clases de conectores implementan un método de saneamiento que sustituye credenciales sensibles por firmas ofuscadas (ej. `ya29.***...[OCULTO]`).

### 5.2. Endurecimiento del Escáner de Bóveda (`vault-security-scanner.mjs`)
Se amplía la batería de expresiones regulares del escáner pre-escritura para detectar firmas de credenciales de Google Cloud y Ads:

```javascript
// Nuevos patrones añadidos a SECRET_PATTERNS en vault-security-scanner.mjs
{ name: 'Google Service Account Key', regex: /"type":\s*"service_account"|"private_key":\s*"-----BEGIN/ },
{ name: 'Google API Key', regex: /AIza[0-9A-Za-z-_]{35}/ },
{ name: 'Google OAuth Token', regex: /ya29\.[0-9A-Za-z-_]+/ },
{ name: 'Google Ads Developer Token', regex: /developer[-_]?token\s*[:=]\s*["'][a-zA-Z0-9_-]{15,}["']/i }
```

Cualquier intento de un agente o proceso automatizado de persistir una nota conteniendo estos patrones abortará la operación de escritura inmediatamente con un error de seguridad tipado `[VAULT_SECURITY_ALERT]`.

---

## 6. Plan Detallado de Tareas de Implementación

Las tareas están descompuestas atómicamente, ordenadas secuencialmente y asignadas de manera unívoca a los roles técnicos correspondientes:

```mermaid
flowchart TD
    T1["Tarea 1 (backend-dev)\nAgente seo-specialist.md y Manifiestos"]
    T2["Tarea 2 (backend-dev)\nAdaptadores y Conectores SEM-SEO (Base, GSC, GAds, GA4, Meta)"]
    T3["Tarea 3 (backend-dev)\nMotor de Sinergia y Notificador Canibalización"]
    T4["Tarea 4 (frontend-dev)\nPlantillas Canónicas SEO y Metadatos Schema.org"]
    T5["Tarea 5 (qa-engineer)\nSuite de Pruebas Unitarias e Integración"]
    T6["Tarea 6 (backend-dev + qa-engineer)\nEmpaquetado, Scanner de Seguridad y Sync"]

    T1 --> T2
    T2 --> T3
    T1 --> T4
    T2 --> T5
    T3 --> T5
    T4 --> T5
    T5 --> T6
```

### Tarea 1: Agente `seo-specialist.md` y Manifiestos de Plataforma
- **Responsable**: `backend-dev`
- **Archivos**:
  - `src/marketing/agents/seo-specialist.md` (Crear con frontmatter, herramientas `read_file`, `write_file`, `find_by_name`, `grep_search`, `search_web`, `memory_read`, calibración epistémica y cero cortesías).
  - `src/marketing/skills/seo/SKILL.md` (Crear con la documentación de subcomandos y mapeo con las 7 etapas RESPIRA®).
- **Criterio de Aceptación**: `seo-specialist` y `seo` reconocidos por los parsers de frontmatter y validados contra los estándares de concisión y rigor epistémico.

### Tarea 2: Adaptadores y Conectores SEM-SEO con Interfaz Polimórfica Unificada
- **Responsable**: `backend-dev`
- **Archivos**:
  - `src/marketing/connectors/base-connector.mjs` (Clase base abstracta con backoff exponencial y reintentos idempotentes).
  - `src/marketing/connectors/gsc-connector.mjs` (Conector GSC con soporte para consultas de búsqueda, sitemaps y cobertura).
  - `src/marketing/connectors/gads-connector.mjs` (Conector Google Ads para consultas de búsqueda, CPC, clics y modo borrador).
  - `src/marketing/connectors/ga4-connector.mjs` (Conector Google Analytics 4 para sesiones orgánicas y eventos de conversión).
  - `src/marketing/connectors/meta-connector.mjs` (Conector Meta Ads para métricas de campañas de pago y deduplicación CAPI).
  - `src/marketing/connectors/platform-adapter.mjs` (Fachada polimórfica que devuelve `NormalizedMetricPayload` y gestiona caché TTL local).
- **Criterio de Aceptación**: Todos los conectores soportan ejecución simulada (*mock mode*) cuando no se inyecten credenciales reales de entorno, permitiendo pruebas deterministas en local.

### Tarea 3: Motor de Sinergia SEM-SEO y Notificador de Canibalización
- **Responsable**: `backend-dev`
- **Archivos**:
  - `scripts/sem-seo-synergy.mjs` (Lógica de cruce de datos GSC vs Google Ads, detección de oportunidades y reglas de canibalización).
- **Criterio de Aceptación**: Genera el objeto JSON de sinergia y formatea una recomendación en markdown lista para anexar a `Pendientes.md` bajo Gobernanza Nivel 3 sin pausar ninguna campaña.

### Tarea 4: Templates Canónicos y Artefactos en Obsidian para Auditoría y Contenido
- **Responsable**: `frontend-dev`
- **Archivos**:
  - `templates/respira/09-auditoria-seo-tecnica.md` (Estructura visual mobile-first para informe de CWV, canonicals, robots y enlaces rotos).
  - `templates/respira/10-brief-contenido-seo.md` (Estructura de especificación editorial para `copywriter`: H1, H2-H3, FAQs, JSON-LD Schema.org, metadatos y enlaces internos).
- **Criterio de Aceptación**: Cumplimiento de accesibilidad WCAG 2.1 AA en las tablas y bloques de código markdown, y compatibilidad con renderizado visual en Obsidian.

### Tarea 5: Suite Automatizada de Pruebas Unitarias y de Integración
- **Responsable**: `qa-engineer`
- **Archivos**:
  - `tests/seo-specialist.test.mjs` (Pruebas unitarias de definición, herramientas, calibración epistémica y handoffs del agente).
  - `tests/platform-connectors.test.mjs` (Pruebas del adaptador polimórfico, manejo de reintentos, validación de schema y aislamiento de credenciales).
  - `tests/sem-seo-synergy.test.mjs` (Pruebas del motor de cruce de datos y verificación de que no pausa campañas de forma autónoma).
  - `tests/tete-team.test.mjs` (Actualización de arrays `MARKETING_AGENTS` con `seo-specialist` y `MARKETING_SKILLS` con `seo`).
- **Criterio de Aceptación**: Ejecución limpia con `node --test` al 100% de aserciones aprobadas sin dependencias externas.

### Tarea 6: Empaquetado, Scanner de Seguridad y Sincronización
- **Responsable**: `backend-dev` (con certificación vinculante de `qa-engineer`)
- **Archivos**:
  - `scripts/vault-security-scanner.mjs` (Ampliación con patrones Google Cloud/Ads).
  - `scripts/package-tete360.mjs` (Inclusión de `src/marketing/connectors/` en el árbol de empaquetado `dist/tete360/`).
  - `package.json` (Adición de los nuevos tests en el script `"test"`).
  - `d:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\TETE360\TETE360.md` (Enlace canónico al ADR 004).
- **Criterio de Aceptación**: `npm test` exitoso, `npm run security:scan` limpio y `npm run package` generando el artefacto ZIP íntegro con su suma de verificación SHA-256.

---

## 7. Matriz de Consecuencias y Riesgos

### 7.1. Consecuencias Positivas
- **Autonomía y Precisión Orgánica**: Capacidad técnica integral para diagnosticar sitios web, generar marcado estructurado y gobernar el SEO técnico dentro de la agencia.
- **Eficiencia de Inversión (Reducción de CAC)**: El cruce de términos de búsqueda entre pauta y orgánico maximiza el impacto presupuestario, evitando gastar en términos donde la marca domina orgánicamente.
- **Flujo de Trabajo Homogéneo**: Integración limpia del `seo-specialist` con `copywriter`, `ux-designer` y `performance-buyer` sin fisuras de responsabilidad.
- **Blindaje de Secretos**: Aislamiento estricto de credenciales de plataformas publicitarias y de búsqueda en variables de entorno, protegido por el escáner pre-escritura.

### 7.2. Consecuencias Negativas y Trade-offs
- **Dependencia de Mock Data en Entornos de Desarrollo**: Dado que las credenciales reales de Google Ads o Meta CAPI pertenecen a clientes y están restringidas, los tests automáticos deben depender de simulaciones y mocks bien tipados [Seguro].
- **Mantenimiento de Contratos de APIs de Terceros**: Las APIs de Google Ads y Meta Marketing API experimentan deprecaciones anuales de versión; requerirá revisión periódica de versiones en el adaptador [Probable].

### 7.3. Riesgos y Estrategias de Mitigación

| Riesgo Identificado | Nivel de Certeza | Probabilidad / Impacto | Estrategia de Mitigación Arquitectónica |
|---|---|---|---|
| **Saturación de Cuotas de API (Rate Limits)** | `[Probable]` | Media / Alto | Implementación de `executeWithRetry` con backoff exponencial y capa de caché local en `.cache/connectors/` con TTL de 24h para datos consolidados. |
| **Exposición Accidental de Tokens OAuth o Service Account Keys** | `[Probable]` | Baja / Crítico | Endurecimiento de `vault-security-scanner.mjs` con regex para credenciales de Google/Meta y validación pre-escritura en todo guardado. |
| **Pausado Indeseado de Pauta de Marca en Campañas Activas** | `[Seguro]` | Nula / Crítico | Por diseño de la CEO, el motor de sinergia solo emite alertas y recomendaciones informativas; carece de capacidad técnica de pausado desatendido. |
| **Canibalización Interna de URLs de Contenido** | `[Probable]` | Media / Medio | La matriz de mapeo Keyword-URL audita que cada término primario esté asignado exclusivamente a una única URL pilar. |

---

ADR listo para aprobación del dueño.
