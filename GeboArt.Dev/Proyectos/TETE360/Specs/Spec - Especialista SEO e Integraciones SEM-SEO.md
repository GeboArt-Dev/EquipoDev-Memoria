---
tags: [tete360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-10-30
estado: aprobado
aprobado_por: CEO
fecha_aprobacion: 2026-10-30
decisiones_ceo:
  publicacion: "Carga de campañas en borrador en plataformas por los agentes; publicación y activación final estrictamente humana (Nivel 3)."
  extraccion_conectores: "Modelo híbrido: bajo demanda en análisis/auditorías y sincronización fresca cuando haya campañas activas."
  enlazado_externo: "Enfocado en SEO On-Page, interlinking interno y activos enlazables; sin prospección agresiva de backlinks externos en esta fase."
  canibalizacion_marca: "Notificación explícita al operador humano con sugerencia de ajuste, sin pausar de forma automática sin confirmación."
---

# Spec - Especialista SEO e Integraciones SEM-SEO

Proyecto: [[TETE360]]

## 1. Objetivo y Justificación de Negocio

[Seguro] Actualmente la agencia cuenta con cobertura operativa de SEM (publicidad de pago en buscadores y redes) mediante el rol `performance-buyer`, pero carece de un especialista dedicado al posicionamiento orgánico (SEO) y de una capa estandarizada de conectividad hacia las plataformas clave de tráfico y atribución (Google Search Console, Google Ads, GA4, Meta Ads). Esta asimetría genera dependencia excesiva del presupuesto de pauta publicitaria [Probable] e incrementa el Costo de Adquisición de Clientes (CAC) al no capitalizar la autoridad de dominio ni la intención de búsqueda comercial sostenida.

El **objetivo** de esta especificación es:
1. Definir formalmente las capacidades, responsabilidades y entregables del subagente/rol **`seo-specialist`** (Especialista en Posicionamiento Orgánico y Estrategia SEO).
2. Definir la suite de **conectores e integraciones SEM-SEO** con gobernanza de credenciales no destructiva para automatizar la extracción de telemetría y retroalimentar bidireccionalmente el ciclo de adquisición digital.
3. Articular al especialista SEO y sus flujos con los 7 departamentos de Tête Creative Agency y el ciclo metodológico **RESPIRA®**.

**Beneficiario directo:** Clientes y marcas propias de Tête Creative Agency (eCommerce, clínicas/salud, servicios B2B, marcas personales) y el equipo de operaciones híbrido (Marketing + Software), que dispondrán de tracción orgánica medible y sinergia directa entre tráfico pagado y orgánico.

---

## 2. Definición del Rol `seo-specialist` y Articulación en TÊTE 360

### 2.1 Identidad y Misión del Rol
El **`seo-specialist`** es el estratega técnico y de contenidos responsable de maximizar la visibilidad, indexabilidad, autoridad y captación orgánica calificada en motores de búsqueda (Google, Bing, motores de respuesta de IA). 

### 2.2 Relación y Sinergias con el Ecosistema de Agentes

| Rol Colaborador | Departamento / Área | Modo de Articulación y Entregable Compartido |
|---|---|---|
| `performance-buyer` | Performance y Conversión (SEM) | **Sinergia SEM-SEO**: Intercambio de términos de búsqueda ganadores (Search Query Reports) para crear contenido orgánico, y validación de CTR/conversión en pauta para optimizar titles/descriptions orgánicas. Coordinación para no canibalizar pujas de marca. |
| `copywriter` | Creatividad y Contenido | **Co-creación Editorial**: El `seo-specialist` genera el Brief de Contenido SEO (keyword primaria, LSI/semánticas, estructura Hn, intención de búsqueda, longitud mínima, FAQ schema); el `copywriter` redacta el artículo respetando la voz de marca y el ángulo persuasivo. |
| `ux-designer` | Estructura / UX | **Arquitectura y Core Web Vitals**: Auditoría conjunta de jerarquía de navegación, enlazado interno visual (breadcrumbs), diseño de snippets estructurados, legibilidad móvil y optimización de interacción (INP, LCP, CLS). |
| `data-analyst` | Inteligencia y Analítica | **Telemetría Dual y Atribución**: Integración de métricas orgánicas (GSC, GA4) con dashboards de rendimiento, modelos de atribución multicanal y análisis de cohortes orgánicas. |
| `backend-dev` | Tecnología y Automatización | **SEO Técnico e Infraestructura**: Implementación de directivas HTTP (redirecciones 301, canonicals, encabezados de caché), generación dinámica de XML sitemaps, renderizado SSR/SSG y conectores con APIs de plataformas. |
| `qa-director` | Gobernanza y QA | **Validación de Calidad SEO**: Verificación de directrices técnicas antes de despliegue a producción (cero enlaces rotos 404, metadatos únicos, ausencia de `noindex` accidental). |

---

## 3. Historias de Usuario y Criterios de Aceptación (Gherkin)

### HU1: Auditoría Web Técnica y Core Web Vitals
Como **`seo-specialist`**,  
quiero **ejecutar diagnósticos técnicos exhaustivos de rastreo, indexación y rendimiento de carga web**,  
para **detectar y resolver barreras técnicas que impidan a los motores de búsqueda rastrear e indexar eficientemente las URLs del sitio**.

#### Criterios de Aceptación:
- **Escenario 1.1: Auditoría de indexabilidad y directivas técnicas**
  - **Dado** un dominio web analizado en la fase de auditoría o mantenimiento,
  - **Cuando** el `seo-specialist` evalúa los archivos de configuración y encabezados HTTP,
  - **Entonces** debe generar un informe técnico que identifique: estado y sintaxis de `robots.txt`, existencia y validez de `sitemap.xml`, directivas `meta robots` (index/noindex, follow/nofollow) y consistencia de etiquetas `canonical` auto-referenciadas o cruzadas,
  - **Y** debe alertar con severidad crítica si existen páginas estratégicas bloqueadas con directivas `noindex` o con código de estado HTTP 4xx/5xx.

- **Escenario 1.2: Medición de Core Web Vitals y rendimiento móvil**
  - **Dado** un conjunto de plantillas de página clave (Home, Categoría, Detalle de Producto/Servicio, Post de Blog),
  - **Cuando** se ejecuta la auditoría de velocidad y experiencia de página,
  - **Entonces** debe registrar métricas de LCP (Largest Contentful Paint ≤ 2.5s), INP (Interaction to Next Paint ≤ 200ms) y CLS (Cumulative Layout Shift ≤ 0.1),
  - **Y** debe categorizar cada URL en estado (Bueno / Necesita Mejora / Pobre) junto con la lista priorizada de recomendaciones para `frontend-dev` y `backend-dev`.

---

### HU2: Investigación y Análisis de Palabras Clave (Keyword Research)
Como **`seo-specialist`**,  
quiero **investigar, agrupar y mapear palabras clave según su volumen, dificultad e intención de búsqueda**,  
para **estructurar la estrategia de contenido y captar tráfico cualificado con alta probabilidad de conversión**.

#### Criterios de Aceptación:
- **Escenario 2.1: Matriz de Clusters Temáticos e Intención de Búsqueda**
  - **Dado** un nicho comercial, producto o servicio definido en el brief de la cuenta,
  - **Cuando** se procesa la investigación de palabras clave,
  - **Entonces** debe generar un documento de Keyword Research categorizando los términos en 4 intenciones: Informativa, Navegacional, Comercial y Transaccional,
  - **Y** debe agrupar los términos en Topic Clusters (tema pilar y subtemas de soporte) indicando volumen estimado de búsqueda, nivel de competencia y prioridad de negocio.

- **Escenario 2.2: Mapeo de URL a Keyword (Evitar Canibalización)**
  - **Dado** el inventario existente o planificado de URLs de una cuenta,
  - **Cuando** se asignan las palabras clave objetivo,
  - **Entonces** cada URL estratégica debe tener asignada 1 keyword primaria única y entre 3 y 8 keywords semánticas/secundarias (LSI),
  - **Y** el informe debe detectar y señalar explícitamente cualquier canibalización interna donde dos o más URLs compitan por la misma intención de búsqueda primaria.

---

### HU3: Optimización On-Page y Arquitectura de la Información
Como **`seo-specialist`**,  
quiero **definir la arquitectura jerárquica SILO, optimizar los metadatos y especificar el marcado de datos estructurados Schema.org**,  
para **facilitar la comprensión semántica de los contenidos por parte de los motores de búsqueda y maximizar el CTR orgánico**.

#### Criterios de Aceptación:
- **Escenario 3.1: Arquitectura SILO y Jerarquía Semántica**
  - **Dado** un sitio web en fase de diseño o reestructuración,
  - **Cuando** se define la arquitectura de la información,
  - **Entonces** el `seo-specialist` debe modelar la estructura en formato SILO (Categoría Pilar -> Subcategoría -> Artículo/Producto),
  - **Y** debe auditar que cada página posea una jerarquía semántica válida con un único `H1` descriptivo y uso secuencial ordenado de `H2`, `H3` sin saltos estructurales.

- **Escenario 3.2: Especificación de Metadatos y Datos Estructurados Schema.org**
  - **Dado** un tipo de página (ej. artículo de blog, página de producto, servicio local, FAQ),
  - **Cuando** se elabora la ficha de optimización On-Page,
  - **Entonces** debe definir la plantilla de `Title` (≤ 60 caracteres) y `Meta Description` (entre 120 y 155 caracteres) conteniendo la palabra clave primaria y llamada a la acción,
  - **Y** debe proporcionar el esquema JSON-LD válido según Schema.org (`Article`, `Product`, `LocalBusiness`, `FAQPage`, `BreadcrumbList`) listo para implementación técnica.

---

### HU4: Estrategia de Enlazado y Publicación Editorial
Como **`seo-specialist`**,  
quiero **coordinar con el `copywriter` la producción de artículos de blog y gobernar la estrategia de enlazado interno y externo**,  
para **transferir autoridad de dominio interna (PageRank), posicionar términos informativos y atraer backlinks legítimos**.

#### Criterios de Aceptación:
- **Escenario 4.1: Brief Editorial SEO y Co-creación con Copywriter**
  - **Dado** un tema priorizado del calendario editorial,
  - **Cuando** el `seo-specialist` emite el brief de redacción para el `copywriter`,
  - **Entonces** el brief debe incluir: keyword principal, palabras clave secundarias LSI, preguntas frecuentes extraídas de "Otras personas también buscan", extensión sugerida y directrices de densidad natural sin keyword stuffing,
  - **Y** tras la redacción del `copywriter`, el `seo-specialist` debe auditar y visar que el texto mantenga la intención de búsqueda antes del paso a QA.

- **Escenario 4.2: Gobierno de Enlazado Interno (Interlinking) y Directrices Externas**
  - **Dado** un artículo nuevo o página existente a publicar,
  - **When** se revisa la red de enlaces,
  - **Entonces** debe incluir al menos 2 enlaces internos contextuales hacia páginas transaccionales/pilares de mayor jerarquía con textos ancla (anchor text) descriptivos y no genéricos,
  - **Y** debe definir directrices de link building externo ético (White-Hat: relaciones públicas digitales, menciones de marca, activos enlazables) prohibiendo expresamente redes privadas de blogs (PBN) o compra masiva de enlaces spam.

---

### HU5: Informes de Rendimiento SEO y KPIs Orgánicos
Como **`data-analyst`** y **`seo-specialist`**,  
quiero **generar informes periódicos de visibilidad orgánica, rankings, impresiones, clics y conversiones**,  
para **demostrar el retorno de inversión orgánica (ROI SEO) y retroalimentar la estrategia de contenidos y performance**.

#### Criterios de Aceptación:
- **Escenario 5.1: Consolidación de Métricas Orgánicas Oficiales**
  - **Dado** un período mensual o quincenal de seguimiento de una cuenta,
  - **Cuando** se genera el reporte de rendimiento SEO en `<vault>/Proyectos/<cliente>/Resultados/`,
  - **Entonces** el informe debe desglosar cuantitativamente:
    1. Impresiones orgánicas totales y clics totales (fuente: Google Search Console).
    2. CTR orgánico promedio y posición media por cluster de keywords.
    3. Sesiones orgánicas y usuarios nuevos orgánicos (fuente: Google Analytics 4).
    4. Conversiones orgánicas (leads calificados, ventas eCommerce) y tasa de conversión orgánica.
  - **Y** debe comparar las variaciones período contra período (MoM) y año contra año (YoY).

- **Escenario 5.2: Detección y Alerta de Desvíos o Caídas de Tráfico**
  - **Dado** un seguimiento continuo de telemetría orgánica,
  - **Cuando** se detecte una caída súbita superior al 20% en clics orgánicos o impresiones en un lapso de 7 días,
  - **Entonces** el sistema debe clasificar la causa raíz en una de tres categorías: `Técnica` (errores de rastreo, caídas de servidor, cambios de código), `Algorítmica` (actualización de Google Core Update) o `Estacional/Demanda`,
  - **Y** registrar de inmediato una recomendación de mitigación en `Pendientes.md`.

---

### HU6: Habilidad de Integración y Conectores de Plataformas SEM & SEO
Como **Orquestador del Sistema y AI COO**,  
quiero **contar con una suite de conectores estandarizados para Google Search Console, Google Ads, Google Analytics 4 y Meta Ads API / CAPI**,  
para **extraer datos, cruzar rendimiento de tráfico de pago con orgánico y asegurar un flujo de datos unificado sin exponer credenciales**.

#### Criterios de Aceptación:
- **Escenario 6.1: Gobernanza y Aislamiento de Credenciales (Zero Secrets)**
  - **Dado** que se requiere conectar una cuenta cliente a las APIs de Google (GSC, GA4, Ads) o Meta (Marketing API / CAPI),
  - **Cuando** se configuran los conectores de la plataforma,
  - **Entonces** las credenciales sensibles (Service Account JSON, OAuth Tokens, Pixel Access Tokens) deben almacenarse exclusivamente en variables de entorno seguras de servidor (`.env.local` / Secret Manager),
  - **Y** queda estrictamente bloqueado registrar cualquier token, secreto o API key dentro del repositorio git o en las notas de la bóveda de Obsidian (`d:\EquipoDev-Memoria\`).

- **Escenario 6.2: Extracción Estandarizada y Esquema Unificado de Datos**
  - **Dado** un conector activado para una cuenta cliente específica,
  - **Cuando** se invoca la sincronización de métricas de SEM y SEO,
  - **Entonces** el conector debe devolver un payload estructurado normalizado que contenga: `account_id`, `plataforma` (GSC | GAds | GA4 | MetaAds), `tipo_canal` (organico | pagado), `fecha`, `metricas` (impresiones, clics, costo, conversiones, ingresos),
  - **Y** el conector debe soportar manejo de cuotas (rate limits) y reintentos idempotentes con retroceso exponencial.

- **Escenario 6.3: Cruce Bidireccional de Inteligencia SEM-SEO**
  - **Dado** que se han extraído datos consolidados de Google Search Console y Google Ads,
  - **Cuando** el `seo-specialist` y el `performance-buyer` auditan el rendimiento combinado,
  - **Entonces** el sistema debe emitir una matriz de oportunidades con dos vistas:
    1. *Oportunidad SEO:* Términos de búsqueda con alto CPC y alta tasa de conversión en Google Ads que actualmente no ranquean en el Top 10 orgánico.
    2. *Optimización SEM:* Términos donde el sitio ya ranquea en posición orgánica #1-#3 con alto CTR, para evaluar la reducción o exclusión de puja de marca y ahorrar presupuesto publicitario.

---

### HU7: Integración en el Ciclo Metodológico RESPIRA® y Orquestación TÊTE 360
Como **AI COO y Líder del Ecosistema TÊTE 360**,  
quiero **que las actividades del `seo-specialist` y los conectores SEM-SEO se integren formalmente en cada etapa de RESPIRA®**,  
para **asegurar una ejecución armónica entre marketing, creatividad e ingeniería de software**.

#### Criterios de Aceptación:
- **Escenario 7.1: Participación en Etapa R (Revelación)**
  - **Dado** el inicio de un diagnóstico de cuenta o prospecto,
  - **Cuando** se ejecuta `/revelacion`,
  - **Entonces** el `seo-specialist` realiza la auditoría SEO inicial (indexación, autoridad de dominio estimada, perfil de enlaces tóxicos, Core Web Vitals) y el `performance-buyer` audita el histórico de cuentas publicitarias,
  - **Y** sus conclusiones se consolidan en `<vault>/Proyectos/<cliente>/Perfil-Cliente.md` bajo el semáforo integral de la agencia.

- **Escenario 7.2: Participación en Etapa E (Estructura) y S (Sistema)**
  - **Dado** que la cuenta avanza a definición de propuesta de valor y arquitectura técnica,
  - **Cuando** se ejecutan `/estructura` y `/sistema`,
  - **Entonces** en `/estructura` el `seo-specialist` y `ux-designer` entregan la arquitectura SILO y jerarquía de páginas,
  - **Y** en `/sistema` se formaliza en el `ADR-Hibrido.md` el contrato de datos para el marcado Schema.org, la configuración de URLs canónicas y la conexión con las APIs de GSC, GA4 y Meta CAPI.

- **Escenario 7.3: Participación en Etapa P (Planificación) y Compuerta Nivel 3**
  - **Dado** que se elabora el backlog unificado de tareas para el siguiente sprint o ciclo,
  - **Cuando** se ejecuta `/planificacion`,
  - **Entonces** las tareas de optimización SEO y campañas SEM se integran en un único backlog consolidado en `Pendientes.md`,
  - **Y** cualquier acción que requiera contratación de herramientas de pago de terceros, presupuesto de link building o cambios mayores en arquitectura de URLs se detiene en la compuerta de aprobación Nivel 3 de la CEO.

- **Escenario 7.4: Participación en Etapa I (Implementación) y R (Resultados)**
  - **Dado** el backlog aprobado por la CEO,
  - **Cuando** se ejecuta `/implementacion`, el `seo-specialist` valida los entregables en pre-producción junto a `qa-engineer` y `qa-director`,
  - **Y** en `/resultados`, se reporta la telemetría dual correlacionando métricas de servidor (latencia, errores 5xx) con visibilidad SEO y conversiones de SEM.

---

## 4. Prioridad MoSCoW

| Historia de Usuario | Prioridad | Justificación de Negocio |
|---|---|---|
| **HU1: Auditoría Web Técnica y Core Web Vitals** | **Must Have** | Base técnica ineludible. Un sitio no indexable o con baja velocidad deprime tanto el ranking orgánico como la calidad de las landing pages de pago. |
| **HU2: Keyword Research y Topic Clusters** | **Must Have** | Define qué contenido producir y qué intención atacar, evitando el desperdicio de esfuerzo editorial. |
| **HU3: Optimización On-Page y Arquitectura SILO** | **Must Have** | Permite a los motores interpretar correctamente los contenidos y maximiza la tasa de clics orgánicos (CTR). |
| **HU6: Habilidad de Integración y Conectores SEM & SEO** | **Must Have** | Requisito explícito del dueño para conectar Google Search Console, Google Ads, GA4 y Meta Ads de manera unificada y segura. |
| **HU7: Integración Metodológica RESPIRA®** | **Must Have** | Garantiza la gobernanza unificada de Tête Creative Agency y previene el trabajo aislado o desalineado de los agentes. |
| **HU4: Estrategia de Enlazado y Publicación de Blog** | **Should Have** | Esencial para la tracción de contenido continuo y distribución de autoridad interna junto al Copywriter. |
| **HU5: Informes de Rendimiento SEO y KPIs Orgánicos** | **Should Have** | Vital para monitorear el ROI orgánico y reportar resultados a la CEO y clientes. |
| **Integración con motores de búsqueda de IA (GEO / LLM Optimization)** | **Could Have** | Optimización de respuestas para ChatGPT Search, Perplexity y Google Gemini Overviews (evaluable en siguiente fase). |
| **Automatización autónoma de compras de pauta o dominios sin autorización** | **Won't Have** | Excluido por diseño. Toda acción financiera o compra externa requiere Gobernanza Nivel 3 (aprobación expresa de la CEO). |

---

## 5. Matriz de Roles y Responsabilidades: SEO vs. SEM

Para erradicar fricciones operativas y solapamientos, se establece la siguiente matriz de responsabilidades entre el Especialista SEO (`seo-specialist`) y el Especialista SEM / Performance (`performance-buyer`):

| Dominio Operativo | Especialista SEO (`seo-specialist`) | Especialista SEM (`performance-buyer`) | Sinergia / Intersección |
|---|---|---|---|
| **Objetivo Principal** | Captación orgánica sostenible a mediano/largo plazo; autoridad y presencia de marca permanente. | Captación pagada inmediata a corto plazo; validación rápida de ofertas y escalado directo. | Balance del CAC blended (combinado) entre tráfico de pago y orgánico. |
| **Palabras Clave** | Investigación orientada a intención informativa, comercial y transaccional amplia (long-tail y clusters). | Selección de keywords transaccionales con alta intención de compra y concordancias específicas para puja. | Transferencia de Search Query Reports (términos ganadores de ads hacia artículos SEO; términos orgánicos hacia pauta). |
| **Canales y Plataformas** | Google Search Console, Bing Webmaster Tools, Schema.org, Sitemaps, Blog / CMS. | Google Ads, Meta Ads Manager, TikTok Ads, LinkedIn Campaign Manager. | Google Analytics 4 (GA4) y plataformas de atribución multicanal. |
| **Optimización de Landing Pages** | Auditoría de Core Web Vitals, marcado de datos estructurados, jerarquía Hn, metadatos, indexabilidad. | Optimización de tasa de conversión (CRO), relevancia de anuncio vs página, velocidad de carga para Ad Rank. | La optimización de velocidad beneficia tanto el posicionamiento SEO como el Quality Score en Google Ads. |
| **Presupuesto y Costes** | Costo operativo de producción de contenidos, optimización técnica y herramientas (sin costo por clic). | Presupuesto publicitario directo (ad spend) en subastas en tiempo real por cada clic o impresión. | Coordinación estricta para evitar pujar en Google Ads por términos de marca donde el tráfico orgánico sea monopólico (ahorro de pauta). |
| **Publicación de Contenido** | Briefs detallados para artículos de blog, FAQs, guías pilares y glosarios. | Creación de copies persuasivos para anuncios, ganchos de texto y extensiones de anuncio junto a Copywriter. | Reutilización de copies de alto CTR de anuncios pagados en títulos y meta descriptions orgánicas. |
| **Gobernanza Nivel 3** | Requiere aprobación CEO para reestructuración de URLs, cambios de dominio o inversión en software SEO. | Requiere aprobación CEO obligatoria para cualquier activación, incremento o reasignación de gasto publicitario. | Presentación conjunta en la etapa de Planificación (`/planificacion`) de la Propuesta Consolidada. |

---

## 6. Fuera de Alcance (Exclusiones de esta Iteración)

1. **Adquisición masiva o automatizada de enlaces externos (Black-Hat SEO o PBNs)**: Se prohíben explícitamente prácticas que violen las directrices de calidad para webmasters de Google.
2. **Mutación autónoma de campañas publicitarias vivas**: Ningún agente modificará pujas o presupuestos en Google Ads o Meta Ads sin la autorización síncrona de la CEO en Gobernanza Nivel 3.
3. **Escritura o almacenamiento de credenciales en texto plano**: Queda estrictamente excluido el almacenamiento de secretos o tokens de API en las notas markdown de Obsidian o en repositorios de código.
4. **Construcción de dashboards de visualización propietarios (BI)**: En esta iteración se utiliza la telemetría nativa de GA4, Search Console y Looker Studio / reportes markdown en Obsidian, sin desarrollar un software de analítica personalizado desde cero.
5. **Reescritura de core de plataformas CMS de clientes**: El `seo-specialist` emite especificaciones técnicas y directrices; la modificación de código fuente en sitios de terceros corresponde a los desarrolladores asignados o a la aprobación técnica de la cuenta.

---

## 7. Métricas de Éxito Cuantitativas

1. **Visibilidad e Indexabilidad (SEO Técnico):**
   - 100% de páginas estratégicas indexables sin errores críticos de rastreo (cero códigos 4xx o 5xx en sitemaps principales).
   - Core Web Vitals en estado "Bueno" (LCP ≤ 2.5s, CLS ≤ 0.1, INP ≤ 200ms) en al menos el 85% de las URLs auditadas.
2. **Crecimiento Orgánico Calificado:**
   - Incremento mínimo de +25% en clics orgánicos totales tras 90 días de implementación de la estrategia de clusters de contenido.
   - Posicionamiento en Top 10 para al menos el 30% de las palabras clave principales de los topic clusters definidos.
3. **Eficiencia Sinergia SEM-SEO:**
   - Reducción del 15% al 25% en el Costo por Adquisición Combinado (Blended CAC) en cuentas con servicio integral activo.
   - Detección y reducción de gasto ineficiente en pauta de marca cuando la cobertura orgánica en posición #1 supere el 80% de cuota de impresiones.
4. **Seguridad y Gobernanza de Integraciones:**
   - 0 incidentes de filtración o exposición de API keys y credenciales en git o memoria de Obsidian.
   - 100% de cumplimiento en compuertas de gobernanza Nivel 3 para presupuestos de pauta publicitaria.

---

## 8. Preguntas Abiertas y Decisiones Clave para Aprobación del Dueño (CEO)

1. **Nivel de Autonomía en Publicación de Contenidos del Blog:**
   - *Pregunta:* ¿El `seo-specialist` junto con el `copywriter` tendrán autonomía delegada (Nivel 4) para publicar artículos de blog una vez aprobados los briefs en la fase de Planificación, o cada artículo requerirá aprobación individual de la CEO previa a su publicación (Nivel 3)?
2. **Definición del Mecanismo de Conectores API (SEM-SEO):**
   - *Pregunta:* Para las conexiones a Google Search Console, Google Ads, GA4 y Meta Ads, ¿se optará por un servicio centralizado de sincronización programada (ej. worker en backend con Service Account) o por ejecución bajo demanda activada por comandos de consola (`/resultados`)?
3. **Alcance de la Estrategia de Enlazado Externo (Link Building):**
   - *Pregunta:* ¿Tête Creative Agency ofrecerá servicios activos de link building mediante relaciones públicas digitales y gestión de menciones externas, o la estrategia inicial se concentrará estrictamente en On-Page, Interlinking interno y creación de activos enlazables (link baiting orgánico)?
4. **Política de Canibalización de Marca SEM vs SEO:**
   - *Pregunta:* ¿Se autoriza formalmente la política de pausar o minimizar pujas de marca en Google Ads cuando la marca ya ocupe la posición orgánica #1 y no existan competidores directos pujando por su nombre?

---

Spec lista para aprobación del dueño.
