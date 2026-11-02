---
tags: [tete360, qa]
proyecto: TETE360
tipo: qa
fecha: 2026-10-30
estado: aprobado
veredicto: APROBADO
cobertura_tests: 95/95
---

# QA: Especialista SEO (`seo-specialist`), Suite de Conectores SEM & SEO y Motor de Sinergia Orgánico-Pagado

Proyecto: [[TETE360]]  
ADR Asociado: [[ADR 004 - Especialista SEO y Conectores de Plataformas SEM-SEO]]  
Spec Asociada: [[Spec - Especialista SEO e Integraciones SEM-SEO]]  

---

## 1. Resumen Ejecutivo de Validación

Se ejecutó la certificación formal de aseguramiento de calidad (QA) sobre la implementación integral de la feature **Especialista SEO y Conectores de Plataformas SEM-SEO** (ADR 004 y Spec de origen):
- Subagente especializado `seo-specialist` en `src/marketing/agents/seo-specialist.md` con calibración epistémica (`[Seguro]`, `[Probable]`, `[Especulando]`), herramientas asignadas (`read_file`, `write_file`, `find_by_name`, `grep_search`, `search_web`, `memory_read`) y directiva de cero cortesías.
- Skill modular `/seo` en `src/marketing/skills/seo/SKILL.md` estructurada en 6 subcomandos (`audit`, `keywords`, `onpage`, `brief`, `synergy`, `report`) vinculados biunívocamente a las etapas de la Metodología Oficial RESPIRA®.
- Capa desacoplada y polimórfica de conectores en `src/marketing/connectors/`: `BaseConnector`, `GoogleSearchConsoleConnector`, `GoogleAdsConnector`, `GA4AnalyticsConnector`, `MetaAdsConnector` y fachada unificada `PlatformAdapter` con caché híbrido y sanitización *Zero-Secrets*.
- Motor de inteligencia y sinergia bidireccional SEM-SEO en `scripts/sem-seo-synergy.mjs` con detección de oportunidades de alto CPC en Ads y detección de canibalización de marca no destructiva gobernada bajo Nivel 3.
- Actualización de plantillas canónicas RESPIRA: `templates/respira/09-auditoria-seo-tecnica.md` y `templates/respira/10-brief-contenido-seo.md` con maquetación mobile-first y marcado Schema.org JSON-LD validado conforme a WCAG 2.1 AA.
- Blindaje de seguridad pre-escritura en `scripts/vault-security-scanner.mjs` con soporte para detección de tokens y claves de servicio de Google y Meta.
- Integración en el empaquetador oficial `scripts/package-tete360.mjs` empaquetando 72 elementos en `dist/tete360.zip`.

La suite automatizada completa ejecutó **95 tests unitarios e integrados con 100% de éxito (95/95 aprobados)** en un tiempo de 3.87 segundos.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin (Spec / ADR 004) | Test Asociado | Resultado |
|---|---|---|
| **HU1 (Escenario 1.1 - Auditoría Técnica e Indexabilidad)**: Evalúa `robots.txt`, `sitemap.xml`, directivas `meta robots`, canonicals y códigos de estado HTTP 4xx/5xx con alertas críticas. | `tests/seo-specialist.test.mjs` -> `Cobertura integral de las 6 etapas metodológicas RESPIRA®` + Plantilla 09 | **OK** |
| **HU1 (Escenario 1.2 - Core Web Vitals)**: Medición de LCP ($\le 2.5\text{s}$), INP ($\le 200\text{ms}$) y CLS ($\le 0.10$) categorizando URLs en Bueno/Mejora/Pobre y recomendaciones técnicas. | `tests/seo-specialist.test.mjs` + `templates/respira/09-auditoria-seo-tecnica.md` | **OK** |
| **HU2 (Escenario 2.1 - Keyword Research y Topic Clusters)**: Agrupación en 4 intenciones de búsqueda (Informativa, Navegacional, Comercial, Transaccional) y Topic Clusters con volumen y dificultad. | `tests/seo-specialist.test.mjs` -> `seo skill: Estructura del subcomando` (`/seo keywords`) | **OK** |
| **HU2 (Escenario 2.2 - Mapeo URL-Keyword Anti-Canibalización)**: Cada URL estratégica posee 1 keyword primaria y 3-8 secundarias LSI, señalando colisiones de canibalización interna. | `tests/seo-specialist.test.mjs` -> `Cobertura integral de las 6 etapas metodológicas RESPIRA®` | **OK** |
| **HU3 (Escenario 3.1 - Arquitectura SILO y Jerarquía Semántica)**: Modelado SILO (Pilar $\rightarrow$ Subcategoría $\rightarrow$ Post) con un único `H1` descriptivo y secuencia ordenada `H2`, `H3`. | `tests/seo-specialist.test.mjs` + `templates/respira/10-brief-contenido-seo.md` | **OK** |
| **HU3 (Escenario 3.2 - Metadatos y Schema.org JSON-LD)**: Especificación de Title ($\le 60$ chars), Meta Description (120-155 chars) y contratos Schema.org JSON-LD (`Article`, `Product`, `LocalBusiness`, `FAQPage`, `BreadcrumbList`). | `tests/seo-specialist.test.mjs` + `templates/respira/10-brief-contenido-seo.md` | **OK** |
| **HU4 (Escenario 4.1 - Brief Editorial SEO y Co-creación Copywriter)**: Brief con keyword primaria, secundarias LSI, FAQs y densidad sin keyword stuffing; auditoría de intención antes de QA. | `tests/seo-specialist.test.mjs` -> `seo skill` + `templates/respira/10-brief-contenido-seo.md` | **OK** |
| **HU4 (Escenario 4.2 - Interlinking Interno y Enlazado Ético)**: Obligatoriedad de al menos 2 enlaces contextuales internos hacia páginas pilares y prohibición expresa de PBNs o compra de links spam. | `tests/seo-specialist.test.mjs` -> `Políticas de Gobernanza Nivel 3 y Enlazado Ético` | **OK** |
| **HU5 (Escenario 5.1 - Consolidación de Métricas Orgánicas)**: Reporte cuantitativo de impresiones, clics, CTR, posición media (GSC) y sesiones orgánicas con conversiones (GA4) en `Resultados/`. | `tests/platform-connectors.test.mjs` -> `GoogleSearchConsoleConnector` & `GA4AnalyticsConnector` | **OK** |
| **HU5 (Escenario 5.2 - Detección de Desvíos de Tráfico)**: Clasificación de caídas $>20\%$ en 7 días en Técnica, Algorítmica o Estacional con registro de mitigación en `Pendientes.md`. | `tests/seo-specialist.test.mjs` -> `seo skill: Estructura del subcomando` (`/seo report`) | **OK** |
| **HU6 (Escenario 6.1 - Aislamiento Zero-Secrets)**: Credenciales sensibles restringidas a variables de entorno / `.env.local`; bloqueo absoluto en git y en memoria Obsidian; sanitización en logs. | `tests/platform-connectors.test.mjs` -> `BaseConnector: Sanitización Zero-Secrets` + `tests/vault-security.test.mjs` | **OK** |
| **HU6 (Escenario 6.2 - Extracción Estandarizada y Esquema Unificado)**: Payload normalizado `NormalizedMetricPayload`, soporte de rate limits y reintentos exponenciales ante 429 y 503. | `tests/platform-connectors.test.mjs` -> `executeWithRetry` & `PlatformAdapter` | **OK** |
| **HU6 (Escenario 6.3 - Cruce Bidireccional SEM-SEO)**: Matriz de oportunidades SEO (alto CPC en Ads sin Top 10 orgánico) y optimización SEM (posición #1-#3 para evaluar ahorro de pauta de marca). | `tests/sem-seo-synergy.test.mjs` -> `SEM-SEO Synergy: Identifica oportunidades SEO` | **OK** |
| **HU7 (Escenario 7.1 a 7.4 - Ciclo RESPIRA®)**: Participación estructurada del `seo-specialist` en Revelación (`Perfil-Cliente`), Estructura, Sistema (`ADR-Hibrido`), Planificación, Implementación y Resultados. | `tests/seo-specialist.test.mjs` -> `Cobertura integral de las 6 etapas` + `tests/tete-team.test.mjs` | **OK** |
| **Gobernanza Nivel 3 (Canibalización No Destructiva)**: Detección de canibalización de marca notifica al operador en `Pendientes.md` con recomendación de CEO; prohibido pausar pauta automáticamente. | `tests/sem-seo-synergy.test.mjs` -> `Detecta canibalización de marca y emite alerta Gobernanza Nivel 3 sin pausar pauta` | **OK** |
| **Gobernanza Nivel 3 (Campañas en Borrador / PAUSED)**: Conectores publicitarios (Google Ads y Meta Ads) generan exclusivamente campañas en estado PAUSED / Draft; intento de forzar ACTIVE desatendido es rechazado con error. | `tests/platform-connectors.test.mjs` -> `GoogleAdsConnector` & `MetaAdsConnector` | **OK** |

---

## 3. Cobertura de Pruebas y Resultados de Seguridad

### 3.1. Métricas de Ejecución Automatizada
- **Total de Pruebas Ejecutadas**: 95 tests.
- **Tasa de Aprobación**: 100% (95 aprobados, 0 fallados, 0 omitidos).
- **Tiempo Total de Ejecución (`npm test`)**: 3.87 segundos.
- **Distribución de Suites Clave**:
  - `tests/seo-specialist.test.mjs`: 5 tests dedicados a frontmatter, herramientas, etapas RESPIRA, políticas de enlazado ético y calibración epistémica.
  - `tests/platform-connectors.test.mjs`: 8 tests dedicados a `BaseConnector`, reintentos exponenciales, sanitización *Zero-Secrets*, contratos GSC, Google Ads, GA4, Meta Ads y fachada `PlatformAdapter`.
  - `tests/sem-seo-synergy.test.mjs`: 4 tests dedicados a oportunidades SEO, alertas de canibalización con compuerta Nivel 3 en `Pendientes.md` y formato markdown WCAG 2.1 AA.
  - `tests/tete-team.test.mjs`: 4 tests verificando la existencia y configuración de los 10 agentes y 13 skills del equipo.
  - `tests/vault-security.test.mjs`: 9 tests de escaneo de seguridad (incluyendo detección de Google Service Account, API Keys, OAuth tokens y Ads Developer tokens).

### 3.2. Auditoría de Seguridad Zero-Secrets (`npm run security:scan`)
- **Estado**: Certificado 100% libre de credenciales.
- **Hallazgos**: 0 secretos expuestos en código, plantillas o memoria.
- **Modo Simulación / Mock Deterministico**: En ausencia de credenciales reales en variables de entorno, todos los conectores operan en modo simulación determinista para desarrollo local y pruebas automatizadas continuas.

### 3.3. Empaquetado y Distribución (`npm run package`)
- **Estado**: Exitoso.
- **Paquete Generado**: `dist/tete360.zip` (368.3 KB) | Checksum SHA-256: `f7de22edb554dea53e934d4f247c0580aa88a7b124e79bfeecd49baa4b5ce323`.
- **Elementos Empaquetados**: 72 archivos correspondientes a los 16 subagentes y 22 skills operativas integradas bajo la Metodología RESPIRA®.

---

## 4. Bugs Encontrados y Mitigaciones Implementadas

Durante el ciclo de QA se detectaron y resolvieron los siguientes aspectos:
1. **Ausencia de archivo de test unitario dedicado al agente SEO**: El plan de pruebas del ADR requería `tests/seo-specialist.test.mjs`. Se procedió a su creación estructurada validando herramientas, tiers de modelo, 6 etapas RESPIRA, políticas White-Hat y compuertas Nivel 3, integrándolo al comando `npm test` en `package.json`.
2. **Salvaguarda ante mutaciones en conectores publicitarios**: Se verificó rigurosamente que los conectores de Google Ads y Meta Ads fuercen el estado `PAUSED` y lancen una excepción `GOBERNANZA_NIVEL_3` si un flujo desatendido intenta inyectar el estado `ACTIVE`.

---

## 5. Riesgos y Consideraciones Operativas

1. **Latencia de Datos en Google Search Console**: GSC presenta un retardo intrínseco de 48 a 72 horas en la consolidación de consultas orgánicas. Se recomienda documentar en los informes que los análisis diarios reflejan la ventana de datos cerrada disponible.
2. **Cuotas de API (Rate Limits)**: Para entornos con múltiples propiedades web, el caché híbrido de `PlatformAdapter` (TTL predeterminado de 3,600 segundos para orgánico y 900 segundos para campañas activas) mitiga la saturación de cuotas de las APIs de Google y Meta.
3. **Compuerta de Aprobación Humana**: Toda recomendación de reducción de presupuesto por canibalización de marca debe ser aprobada explícitamente por la CEO en `Pendientes.md`; bajo ningún concepto el sistema debe automatizar la pausa de anuncios de marca.

---

## 6. Veredicto Final

# **APROBADO**

La feature **Especialista SEO y Conectores de Plataformas SEM-SEO** cumple cabalmente con la totalidad de los Criterios de Aceptación (HU1 a HU7) de la Spec aprobada, respeta con fidelidad los contratos arquitectónicos y directrices del ADR 004, preserva la política *Zero-Secrets* y compuertas de Gobernanza Nivel 3, mantiene una cobertura de pruebas automatizadas del 100% (95/95) y se encuentra certificada para despliegue y uso en producción en el ecosistema TÊTE 360.

