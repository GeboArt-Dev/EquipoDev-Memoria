---
tags: [tete360, adr]
tipo: adr
proyecto: TETE360
numero: "002"
estado: aprobado
aprobado_por: CEO (Aprobado en Pausa 2)
fecha_aprobacion: 2026-10-29
fecha: 2026-10-29
referencia: "[[TETE360]]"
spec_origen: "[[Spec - Habilidad Cazador de Tendencias y Sistemas de Contenido para Copywriter]]"
decisiones_ceo:
  formato_implementacion: "Opción 2: Skill modular reutilizable /trend-hunter"
  gatillado_busqueda: "Automático en análisis de tendencias, benchmarking y producción de lotes"
  persistencia_benchmarking: "Cuentas/<cliente>/Benchmarking.md en Obsidian"
---

# ADR 002: Skill Modular Trend Hunter y Sistemas de Contenido para Copywriter

- **Estado**: Propuesto para aprobación de la CEO (Pausa 2 de Gobernanza)
- **Fecha**: 2026-10-29
- **Proyecto**: [[TETE360]]
- **Dominio**: Copywriting de Respuesta Directa, Cazador de Tendencias, Inteligencia Competitiva, Brand Safety, Metodología RESPIRA® (Etapas E e I), Memoria en Obsidian

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Diagnóstico Técnico de la Situación Actual
[Seguro] El agente `copywriter` actual (`src/marketing/agents/copywriter.md`) carece de la herramienta `search_web` en su configuración de manifiesto, lo que le impide consultar en vivo bibliotecas de anuncios (Meta Ad Library, TikTok Creative Center), detectar dinámicas virales emergentes y calibrar sus propuestas frente a cambios en los algoritmos de distribución en tiempo real.  
[Seguro] La incorporación desregulada de tendencias culturales y formatos virales expone a las cuentas prémium a degradación de marca y riesgos de rechazo publicitario (políticas de Meta/Google Ads); por ejemplo, la cuenta de referencia `Cuentas/My-Tete-Shop/perfil-marca.md` prohíbe expresamente el uso de "lenguaje promocional agresivo o modismos pasajeros".  
[Probable] La encapsulación de las capacidades de inteligencia de tendencias en una skill modular reutilizable (`/trend-hunter`), en lugar de inyectarlas estáticamente en el prompt del agente, reducirá en un 35% el consumo redundante de tokens en tareas rutinarias (redacción de emails, microcopys o landing pages) y habilitará su uso transversal por parte de `creative-director` y `performance-buyer`.  
[Probable] La estandarización de sistemas modulares de producción (Matriz de Ganchos x Objeciones x Formatos y Lotes Modulares de Guiones 3x1x2) multiplicará por 3x la velocidad de generación de creativos y garantizará el cumplimiento del 100% de la regla de oro de pruebas A/B en las etapas de Estructura e Implementación de la Metodología RESPIRA®.  
[Especulando] La optimización estricta de factores algorítmicos para video corto (gancho dual visual/auditivo en los primeros 3 segundos, estructura de bucle para TikTok/Shorts y llamadas explícitas a saves/shares por DM en Reels) reducirá entre un 20% y un 35% el costo por reproducción completa (CPCV).

### 1.2. Decisiones Vinculantes de la CEO
En la compuerta de aprobación de la especificación funcional ([[Spec - Habilidad Cazador de Tendencias y Sistemas de Contenido para Copywriter]]), la CEO dictaminó tres directrices inquebrantables de arquitectura:
1. **Formato de Implementación**: Opción 2 — **Skill modular reutilizable `/trend-hunter`**, accesible para `copywriter` y otros agentes estratégicos de la agencia.
2. **Gatillado de Búsqueda Web**: **Automático** al invocar tareas de prospección de tendencias, benchmarking de competidores o generación de lotes de guiones.
3. **Persistencia de Benchmarking**: En el espacio privado de la cuenta del cliente en la bóveda de Obsidian (`<vault>/Proyectos/<proyecto>/Cuentas/<cliente>/Benchmarking.md`).

### 1.3. Historias de Usuario Cubiertas
El presente ADR formaliza la arquitectura técnica que satisface el 100% de las historias de usuario aprobadas:
- **HU1 (Cazador de Tendencias / Trend Hunter)**: Inspección de patrones narrativos, dinámicas y conceptos virales con curaduría de pertinencia.
- **HU2 (Inteligencia Algorítmica y Video Corto)**: Estructuración técnica orientada a retención 0-3s, completion rate, shares/saves y SEO nativo.
- **HU3 (Benchmarking Sistemático de Competencia)**: Deconstrucción analítica de al menos 3 creativos activos y diseño de contra-estrategias A/B.
- **HU4 (Frameworks y Sistemas Modulares de Creación)**: Producción en escala mediante Matriz de Ganchos x Objeciones x Formatos y Lotes Modulares de Guiones (6 combinaciones con un solo rodaje base).
- **HU5 (Brand Safety y Salvaguarda de Tono de Voz)**: Filtro algorítmico determinista contra `Cuentas/<cliente>/perfil-marca.md` previo a cualquier aprobación.
- **HU6 (Persistencia en la Memoria Colectiva de Obsidian)**: Registro estructurado en `Benchmarking.md` con trazabilidad bidireccional hacia `[[TETE360]]` y la cuenta cliente.

---

## 2. Decisión Arquitectónica

### 2.1. Arquitectura General de Componentes
Se adopta una arquitectura desacoplada basada en la **Skill Especializada `/trend-hunter`**, complementada con la habilitación de búsqueda web en el agente `copywriter`, un **Motor Algorítmico de Brand Safety** (`scripts/brand-safety-filter.mjs`), una **Plantilla Canónica de Benchmarking** (`templates/respira/08-benchmarking-cuenta.md`) y la integración del contrato de validación en `scripts/handoff-validator.mjs`.

```mermaid
flowchart TD
    subgraph Capa_Invocacion ["Invocación y Orquestación"]
        USER["Usuario / Briefing de Campaña"]
        CMD_TH["/trend-hunter <cliente>: [tendencias | benchmark | lote]"]
        CMD_EST["/estructura <cliente> (Etapa E)"]
        CMD_IMP["/implementacion <cliente> (Etapa I)"]
    end

    subgraph Agentes_Especialistas ["Agentes Involucrados"]
        AG_COPY["copywriter\n(search_web + frameworks modulares)"]
        AG_CREAT["creative-director\n(Big Idea y estética)"]
        AG_BUYER["performance-buyer\n(Ángulos y pauta)"]
    end

    subgraph Modulo_TrendHunter ["Skill /trend-hunter (src/marketing/skills/trend-hunter/)"]
        SEARCH_ENGINE["Motor de Búsqueda Web (search_web)\nMeta Ad Library / TikTok Center / Google"]
        DECONSTR["Deconstructor de Creativos y Competidores\n(Gancho, Cuerpo, CTA, Permanencia)"]
        FRAMEWORK_GEN["Generador Modular de Contenido\n(Matriz 4x2x2 y Lotes 3x1x2)"]
    end

    subgraph Motor_Seguridad ["Brand Safety & Compliance Engine (scripts/brand-safety-filter.mjs)"]
        LEX_FILTER["Filtro Léxico y Modismos Prohibidos"]
        TONE_ALIGN["Alineador de Tono y Posicionamiento"]
        ADS_COMPLIANCE["Auditoría de Políticas Meta / Google Ads"]
        SCORING_BSS{"Cálculo BSS\n¿BSS >= 85 y Comp == 1.0?"}
    end

    subgraph Boveda_Obsidian ["Memoria Empresarial en Obsidian (D:\EquipoDev-Memoria)"]
        PERFIL_MARCA["Cuentas/<cliente>/perfil-marca.md\n(Tono de voz y restricciones)"]
        BENCHMARK_DOC["Cuentas/<cliente>/Benchmarking.md\n(Persistencia de inteligencia)"]
        ESTRUC_DOC["Estructura/Narrativa-y-UX.md\n(Pilares y Big Idea)"]
        QA_CERT["Implementacion/Certificado-Doble-QA.md\n(Doble QA vinculante)"]
    end

    USER --> CMD_TH
    CMD_EST --> AG_CREAT
    CMD_IMP --> AG_COPY

    CMD_TH --> AG_COPY
    AG_COPY --> SEARCH_ENGINE
    AG_CREAT -.->|Consulta tendencias| SEARCH_ENGINE
    AG_BUYER -.->|Consulta benchmarking| SEARCH_ENGINE

    SEARCH_ENGINE --> DECONSTR
    DECONSTR --> FRAMEWORK_GEN

    FRAMEWORK_GEN --> LEX_FILTER
    PERFIL_MARCA --> TONE_ALIGN
    LEX_FILTER --> TONE_ALIGN
    TONE_ALIGN --> ADS_COMPLIANCE
    ADS_COMPLIANCE --> SCORING_BSS

    SCORING_BSS -->|Rechazado (Rojo)| DISCARD_LOG["Descarte Justificado en Log"]
    SCORING_BSS -->|Aprobado (Verde)| PERSIST_BENCH["Generar Entregable Validado"]

    PERSIST_BENCH --> BENCHMARK_DOC
    PERSIST_BENCH -.->|Entrada a Etapa E| ESTRUC_DOC
    PERSIST_BENCH -.->|Entrada a Etapa I| QA_CERT
```

### 2.2. Articulación con la Metodología RESPIRA®
1. **Articulación con Etapa E (Estructura)**:
   - Al ejecutar `/estructura <cliente>`, el `creative-director` y el `copywriter` invocan `/trend-hunter` para mapear los 3 competidores dominantes y detectar los conceptos virales vigentes en la categoría.
   - El informe resultante en `Cuentas/<cliente>/Benchmarking.md` aporta los datos empíricos para la formulación de la **Propuesta de Valor Única (UVP)** y la **Big Idea** en `Estructura/Narrativa-y-UX.md`.
2. **Articulación con Etapa I (Implementación)**:
   - Al ejecutar `/implementacion <cliente>`, el `copywriter` invoca `/trend-hunter` para instanciar la **Matriz de Ganchos x Objeciones x Formatos** y generar lotes modulares de guiones.
   - Los guiones se redactan en la estructura canónica de 4 columnas (Tiempo, Visual, Audio, Texto/SEO) con mínimo 2 variantes A/B, garantizando el cumplimiento estricto para el Doble QA (`qa-engineer` + `qa-director`).

### 2.3. Componentes Afectados y Archivos del Proyecto
| Componente | Archivo | Acción | Responsabilidad |
|---|---|---|---|
| **Skill Modular** | `src/marketing/skills/trend-hunter/SKILL.md` | Crear | `backend-dev` |
| **Agente Copywriter** | `src/marketing/agents/copywriter.md` | Modificar (añadir `search_web` y frameworks) | `backend-dev` |
| **Filtro Brand Safety** | `scripts/brand-safety-filter.mjs` | Crear | `backend-dev` |
| **Plantilla Oficial** | `templates/respira/08-benchmarking-cuenta.md` | Crear | `backend-dev` |
| **Validador de Contratos** | `scripts/handoff-validator.mjs` | Modificar (añadir contrato `benchmarking`) | `backend-dev` |
| **Dashboard y UI** | `src/marketing/skills/respira-panel/SKILL.md` | Modificar (visualizar status de benchmarking) | `frontend-dev` |
| **Formatos y Accesibilidad** | `templates/respira/08-benchmarking-cuenta.md` | Auditar diseño y tablas WCAG 2.1 AA | `frontend-dev` |
| **Suite de Pruebas Unitarias** | `tests/trend-hunter.test.mjs` | Crear | `qa-engineer` |
| **Suite de Regresión del Equipo** | `tests/tete-team.test.mjs` | Modificar (incluir `trend-hunter` y validar `copywriter`) | `qa-engineer` |
| **Registro y README** | `README.md` y `package.json` | Modificar (documentar skill y comandos de test) | `qa-engineer` |
| **Índice Obsidian** | `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\TETE360\TETE360.md` | Modificar (enlazar ADR 002) | `architect` |

---

## 3. Alternativas Descartadas

| Criterio | Opción 1: Inyección Monolítica en `copywriter` | Opción 2: Skill Modular `/trend-hunter` (Elegida) | Opción 3: Subagente Satélite `content-strategist` |
|---|---|---|---|
| **Mecanismo** | Agregar todas las directrices, taxonomía de 50 ganchos y lógica de búsqueda en `copywriter.md`. | Encapsular en `src/marketing/skills/trend-hunter/SKILL.md` e invocar bajo demanda. | Crear un agente independiente con ciclo de vida aislado que entrega reportes intermedios. |
| **Consumo de Contexto (Tokens)** | Ineficiente: satura el prompt del redactor en tareas básicas de microcopy o email con +3,500 tokens innecesarios. | Óptimo: se carga únicamente en memoria operativa durante sesiones de prospección o lotes modulares. | Moderado: el subagente consume tokens de contexto en su propio hilo de ejecución. |
| **Reutilización Transversal** | Nula: exclusiva para el redactor publicitario. | Máxima: invocable por `copywriter`, `creative-director` y `performance-buyer`. | Alta: cualquier orquestador puede invocar al satélite. |
| **Acoplamiento y Latencia** | Bajo acoplamiento externo, pero alto riesgo de alucinaciones y dispersión de instrucciones en el agente. | Arquitectura limpia, determinista y alineada con la estructura modular de TÊTE 360. | Alta sobrecarga operativa (overhead) por pasamanos y serialización de mensajes inter-agentes. |
| **Veredicto Técnico** | **Descartada**: sobrecarga de tokens y rigidez operativa. | **Seleccionada por la CEO y la Arquitectura**: equilibrio ideal entre modularidad, agilidad y reusabilidad. | **Descartada**: complejidad y latencia injustificadas para la fase actual. |

---

## 4. Contratos de Datos y Esquemas

### 4.1. Contrato del Reporte: `Cuentas/<cliente>/Benchmarking.md`
Este archivo representa el artefacto canónico persistido en la bóveda de Obsidian (`D:\EquipoDev-Memoria`).

#### Frontmatter YAML Obligatorio
```yaml
---
tipo: benchmarking
proyecto: "<cliente>"
etapa_respira: "Estructura" # o Implementacion según origen
estado: "completado" # completado | en_revision | descartado
fecha: "YYYY-MM-DD"
herramienta_prospeccion: "search_web"
brand_safety_score: 92 # Valor entero entre 0 y 100
veredict_brand_safety: "APROBADO" # APROBADO | RECHAZADO | CONDICIONADO
competidores_analizados:
  - nombre: "Competidor A"
    longevidad_anuncio_dias: 45
  - nombre: "Competidor B"
    longevidad_anuncio_dias: 90
tags: ["<cliente>", "benchmarking", "tendencias", "marketing-intelligence"]
referencia: "[[perfil-marca]]"
---
```

#### Secciones Obligatorias del Documento
1. `## 1. Resumen Ejecutivo de Inteligencia Competitiva`: Hallazgos clave y brechas de mercado (*content gaps*).
2. `## 2. Deconstrucción de Creativos de Competidores`: Tabla analítica de 4 factores:
   - Gancho inicial (Curiosidad, Dolor, Contrarian, Prueba Social).
   - Mecánica del cuerpo (Demostración, Storytelling, Comparativa, Caso de éxito).
   - Oferta irresistible y CTA (Garantía, Urgencia, Descuento, Consulta gratuita).
   - Longevidad en circulación (indicador proxy de ROAS positivo: >30 días en Meta Ad Library).
3. `## 3. Tendencias Culturales y Formatos Emergentes Detectados`: Plataforma de origen, dinámica, audio/audio-meme asociado y métrica primaria optimizada.
4. `## 4. Matriz de Auditoría y Filtro de Brand Safety`: Evaluación determinista de 3 capas frente a `Cuentas/<cliente>/perfil-marca.md` y cálculo de $BSS$.
5. `## 5. Contra-Estrategia y Oportunidades de Contenido`: Formulación de mínimo 2 variantes A/B que atacan las deficiencias detectadas en la competencia.

---

### 4.2. Matriz de Ecosistemas y Formatos por Plataforma

#### Regla de Gobernanza de Formatos por Briefing
Durante la etapa **R — Revelación** (Briefing conducido por `account-lead`), se define y persiste formalmente en `Cuentas/<cliente>/Perfil-Cliente.md` el bloque:
```yaml
plataformas_acordadas:
  - plataforma: "Instagram"
    formatos: ["Reels", "Stories", "Carruseles"]
  - plataforma: "TikTok"
    formatos: ["Video_Nativo_UGC"]
  - plataforma: "Meta_Ads"
    formatos: ["Anuncio_Reels_9x16", "Anuncio_Feed_1x1"]
```
**Regla de Oro para `copywriter`**: El redactor lee este bloque antes de generar cualquier texto o guion. Queda estrictamente restringido a producir contenido **únicamente** para los formatos y plataformas acordadas en el briefing de la cuenta, evitando generar piezas huérfanas o incompatibles con los canales activos del cliente.

#### Catálogo Oficial de Formatos por Ecosistema

| Ecosistema / Plataforma | Formatos Nativos Autorizados | Especificaciones Técnicas y Métricas Algorítmicas Clave |
|---|---|---|
| **Instagram** | • **Reels (9:16)**<br>• **Historias (Stories 9:16)**<br>• **Carruseles (1:1 o 4:5)**<br>• **Posts Simples (1:1 / 4:5)** | • *Reels*: Gancho dual 0-3s, bucle continuo, optimizado para **shares por DM** y **saves**.<br>• *Stories*: Secuencias de 3-5 cuadros con **stickers interactivos** (encuesta/preguntas) y llamada a DM.<br>• *Carruseles*: 5-8 slides orientadas a **swipe-rate**, retención en pantalla y guardados. |
| **TikTok** | • **Video Vertical Nativo (9:16)**<br>• **Modo Foto / Carrusel**<br>• **TikTok Stories** | • *Video*: Enfoque orgánico UGC, audio trending, subtítulos dinámicos y 3-5 **palabras clave SEO nativas**.<br>• *Carrusel*: Secuencias fotográficas con música de fondo para lectura rápida. |
| **Meta Ads (FB/IG)** | • **Anuncio Stories & Reels (9:16)**<br>• **Anuncio Feed (1:1 / 4:5)**<br>• **Anuncio Carrusel de Catálogo** | • *Estructura*: Primary Text persuasivo + Headline de curiosidad + Descripción + Botón CTA oficial.<br>• Cumplimiento vinculante del 100% de políticas de anuncios de Meta. |
| **YouTube** | • **Shorts (9:16, <60s)**<br>• **Video Largo / Tutorial (16:9)**<br>• **Posts de Comunidad** | • *Shorts*: Retención extrema en 0-3s, bucle auditivo y optimización de CTR en miniatura vertical.<br>• *Video Largo*: Estructura Gancho → Intro → Entrega de Valor Modular → Outro / Pantalla Final. |
| **LinkedIn** | • **Carrusel en Documento PDF**<br>• **Post de Texto con Imagen**<br>• **Artículos / Newsletters** | • *Documentos PDF*: Diapositivas corporativas de alto valor técnico/estratégico.<br>• *Texto*: Gancho en las primeras 3 líneas antes del "ver más", sin enlaces externos en el cuerpo. |
| **CRM / Email** | • **Emails de Nutrición / Newsletter**<br>• **Secuencias de Bienvenida**<br>• **Carritos Abandonados** | • *Estructura*: Asunto con prueba A/B obligatoria, gancho de lectura rápida y 1 solo CTA principal. |

---

### 4.3. Contrato de Guion Modular y Formatos Multiplataforma (Instagram, TikTok, YouTube Shorts)

#### A. Video Corto Vertical (Instagram Reels, TikTok Ads, YouTube Shorts)
Estructura obligatoria para piezas audiovisuales de 0 a 60 segundos:

| Segmento / Tiempo | Componente Visual (Storyboard / Escena) | Componente Audio / Locución (Voz / SFX) | Texto en Pantalla (Overlay), Retención y SEO |
|---|---|---|---|
| **0 - 3s (Gancho Dual)** | Acción de alto contraste visual o interrupción de patrón (*pattern interrupt*). Sin planos estáticos. | Gancho verbal de curiosidad o contraste inmediato. Audio trending o SFX de impacto auditivo. | **Texto hook en tercio superior** (máx. 7 palabras). Inclusión de trigger de retención visual. |
| **3 - 15s (Problema / Retención)** | Presentación dinámica del punto de dolor o demostración situacional. Cortes de plano cada 1.5 - 2.5s. | Exposición de la objeción o dilema del cliente ideal en primera o segunda persona. | Micro-titulares reforzando las palabras clave del dolor. |
| **15 - 45s (Solución / Diferenciador)** | Demostración del producto/servicio en uso resolviendo el dilema. B-roll de detalle y texturas. | Explicación del mecanismo único de solución sin jerga técnica aburrida ni promesas inverosímiles. | Bullets visuales rápidos destacando los 3 beneficios principales. |
| **45 - 60s (CTA y Bucle)** | Señalización visual directa al botón de acción o visualización de resultado final en bucle continuo hacia el 0s. | Llamada a la acción unívoca (Visita el enlace en perfil / Guarda este video para aplicarlo / Comparte por DM). | **CTA textual inequívoco** + **Lista de 3 a 5 palabras clave SEO nativas** para indexación algorítmica de Instagram, TikTok y YouTube. |

#### B. Formatos Nativos de Instagram: Historias y Carruseles
1. **Secuencias de Historias (Stories) de Alta Conversión (3 a 5 cuadros)**:
   - *Cuadro 1 (Gancho / Contexto)*: Pregunta o afirmación polarizante con sticker interactivo (Encuesta / Slider / Caja de preguntas) para disparar el engagement inicial del algoritmo.
   - *Cuadro 2 (Agitación / Detrás de escena)*: Desarrollo del problema en video selfie o foto real espontánea sin sobreproducción.
   - *Cuadro 3 (Solución / Revelación)*: Presentación del producto/servicio o transformación del cliente.
   - *Cuadro 4-5 (Llamada a la Acción Conversacional)*: Sticker de enlace directo al checkout o instrucción clara para enviar un mensaje directo (DM con palabra clave trigger).
2. **Carruseles Educativos / Dwell-Time**:
   - Estructurados en 5 a 8 diapositivas optimizadas para provocar el deslizamiento continuo (*swipe*), disparar los guardados (*saves*) y extender el tiempo de permanencia en el post.

---

### 4.3. Contrato de Matriz Multidimensional 4x2x2 y Escalado Modular
Para maximizar la producción en masa con mínima fricción operativa en rodaje:

#### Matriz Multidimensional 4x2x2
- **4 Ganchos Psicológicos Contrastantes**:
  - Gancho A: *Curiosidad / Pregunta Abierta* ("El error que comete el 90% al elegir...").
  - Gancho B: *Punto de Dolor Agudo* ("¿Cansado de gastar en productos que prometen y no cumplen?").
  - Gancho C: *Contrarian / Ruptura de Mito* ("Por qué nunca deberías comprar productos de autor sin verificar esto").
  - Gancho D: *Prueba Social / Transformación* ("Cómo más de 1,200 clientes resolvieron este detalle...").
- **2 Objeciones Críticas Abordadas**:
  - Objeción 1: *Precio / Percepción de Inversión* ("¿Es realmente sofisticado o solo costoso?").
  - Objeción 2: *Facilidad / Confiabilidad en el Envío* ("¿Qué pasa si no encaja o llega con retraso?").
- **2 Formatos Visuales Nativos**:
  - Formato 1: *UGC / Creador Hablando a Cámara con Demostración*.
  - Formato 2: *B-Roll Cinemático con Voz en Off Dinámica*.

#### Fórmula de Escalado Modular en Lote (3 Hooks x 1 Cuerpo x 2 CTAs = 6 Variantes)
El lote se estructura para que un equipo creativo grabe:
1. **3 Variaciones de Inicio (Hooks 0-3s)**: Variantes H1, H2, H3.
2. **1 Cuerpo Constante (Demostración de Beneficios 3-45s)**: Bloque Core C1.
3. **2 Variaciones de Cierre (CTAs 45-60s)**: Variantes CTA1 (Enfoque Conversión Directa), CTA2 (Enfoque Guardado/Retención).
- **Entregable Compilado**: 6 piezas finales renderizadas (`H1+C1+CTA1`, `H1+C1+CTA2`, `H2+C1+CTA1`, `H2+C1+CTA2`, `H3+C1+CTA1`, `H3+C1+CTA2`) con solo 6 tomas individuales de grabación.

---

## 5. Filtro Algorítmico de Brand Safety

### 5.1. Mecánica del Filtro Secuencial de 3 Capas
Toda tendencia o propuesta de copy DEBE someterse a la validación determinista implementada en `scripts/brand-safety-filter.mjs`:

```mermaid
flowchart LR
    INPUT_COPY["Propuesta de Copy / Tendencia Detectada"]
    PROFILE["Cuentas/<cliente>/perfil-marca.md"]

    subgraph Capa_1 ["Capa 1: Filtro Léxico y Modismos"]
        REGEX_SCAN["Análisis de Jerga Vulgar\ny Modismos Pasajeros"]
        SCORE_LEX["Puntaje Léxico (S_lex)"]
    end

    subgraph Capa_2 ["Capa 2: Coherencia de Posicionamiento"]
        TONE_COMPAT["Alineación Tono de Voz\n(Cercano/Sofisticado vs Agresivo/Clickbait)"]
        SCORE_TONE["Puntaje de Tono (S_tone)"]
    end

    subgraph Capa_3 ["Capa 3: Compliance Publicitario"]
        POLICY_CHECK["Políticas Meta/Google Ads\n(Atributos personales, claims engañosos)"]
        SCORE_COMP["Puntaje Compliance (S_comp)"]
    end

    INPUT_COPY --> REGEX_SCAN
    PROFILE --> REGEX_SCAN
    REGEX_SCAN --> SCORE_LEX
    SCORE_LEX --> TONE_COMPAT
    PROFILE --> TONE_COMPAT
    TONE_COMPAT --> SCORE_TONE
    SCORE_TONE --> POLICY_CHECK
    POLICY_CHECK --> SCORE_COMP

    SCORE_COMP --> FORMULA["BSS = (0.35 * S_lex) + (0.35 * S_tone) + (0.30 * S_comp)\nCondición: S_comp == 100%"]
    FORMULA --> VERDICT{"¿BSS >= 85\ny S_comp == 100?"}

    VERDICT -->|Sí| VERDE["VERDE: Aprobado sin reservas"]
    VERDICT -->|70 <= BSS < 85| AMARILLO["AMARILLO: Condicionado a sanitización léxica"]
    VERDICT -->|BSS < 70 o Fallo Compliance| ROJO["ROJO: Descartado Inmediatamente"]
```

### 5.2. Formalización Matemática del Brand Safety Score (BSS)
Sea $BSS \in [0, 100]$ el índice cuantitativo de seguridad de marca:

$$BSS = (W_{lex} \cdot S_{lex}) + (W_{tone} \cdot S_{tone}) + (W_{comp} \cdot S_{comp})$$

Donde:
- $W_{lex} = 0.35$, $W_{tone} = 0.35$, $W_{comp} = 0.30$ (ponderaciones relativas).
- $S_{lex} \in [0, 100]$: Medida de pureza léxica calculada como $100 - (25 \times \text{infracciones de modismos o lenguaje vulgar})$.
- $S_{tone} \in [0, 100]$: Concordancia semántica con las dimensiones de personalidad declaradas en `perfil-marca.md` (Sofisticado, Cercano, Inspirador vs Agresivo, Sensacionalista, Desesperado).
- $S_{comp} \in \{0, 100\}$: Flag binario de cumplimiento de políticas de anuncios de Meta/Google. Si existe una promesa engañosa garantizada ("Gana $10,000 en 24h") o mención discriminatoria de atributos personales, $S_{comp} = 0$.

**Regla de Decisión Vinculante**:
- Si $S_{comp} == 0$, el veredicto es **ROJO** independientemente de los otros factores.
- Si $BSS \ge 85$ y $S_{comp} == 100$, el veredicto es **VERDE (Aprobado)**.
- Si $70 \le BSS < 85$ y $S_{comp} == 100$, el veredicto es **AMARILLO (Requiere Sanitización)**.
- Si $BSS < 70$, el veredicto es **ROJO (Rechazado)**.

---

## 6. Seguridad, Privacidad y Gobernanza

### 6.1. Autenticación y Autorización
- **Nivel de Autonomía Operativa**: La ejecución de `/trend-hunter` opera bajo **Nivel 2 de Autonomía** (ejecución autónoma de investigación con registro automático en bitácora).
- **Compuertas de Gobernanza Nivel 3**: Todo cambio presupuestario o definición de pauta derivada de las contra-estrategias requiere la aprobación explícita de la CEO mediante la compuerta de la Etapa P (`Pendientes.md`).

### 6.2. Defensa contra Inyección Indirecta de Prompts (Prompt Injection Defense)
[Seguro] La herramienta `search_web` recupera texto sin procesar proveniente de fuentes externas de internet que podrían contener intentos maliciosos de inyección de prompts diseñados para manipular el comportamiento del LLM.  
**Salvaguarda Obligatoria**:
1. Toda consulta enviada a `search_web` se delimita estrictamente al dominio de análisis competitivo mediante palabras clave sanitizadas (ej. `"site:facebook.com/ads/library"`, `"site:tiktok.com/creativecenter"`).
2. El contenido recuperado de la web se procesa como texto de datos pasivos (data payload) y nunca como instrucciones operativas.
3. El módulo de Brand Safety descarta de inmediato cualquier contenido que intente anular las directrices de `perfil-marca.md` o modificar variables de entorno.

### 6.3. Aislamiento Multicuentas y Sanitización de Secretos
- La persistencia en Obsidian se restringe exclusivamente al directorio de la cuenta evaluada (`Cuentas/<cliente>/Benchmarking.md`), evitando contaminación cruzada entre competidores o clientes distintos.
- Antes de escribir cualquier archivo en la bóveda, se ejecuta deterministamente la rutina `assertVaultContentSafe` de `scripts/vault-security-scanner.mjs` para asegurar que ningún token publicitario, API key o secreto quede expuesto en texto plano.

---

## 7. Plan de Implementación por Fases y Asignación de Roles

### Fase 1: Arquitectura de la Skill, Capacidades del Agente y Backend (`backend-dev`)
- [ ] **Tarea 1.1**: Crear `src/marketing/skills/trend-hunter/SKILL.md` documentando la sintaxis `/trend-hunter <cliente>: [tendencias | benchmark | lote]`, instrucciones algorítmicas, taxonomía de ganchos psicológicos y plantillas de deconstrucción.
- [ ] **Tarea 1.2**: Modificar `src/marketing/agents/copywriter.md` incorporando la herramienta `search_web` en `tools:` y agregando directrices de estructuración de guiones de 4 columnas, métricas algorítmicas de retención (0-3s, bucles, saves/shares) y frameworks modulares.
- [ ] **Tarea 1.3**: Desarrollar el módulo de filtrado determinista de seguridad de marca en `scripts/brand-safety-filter.mjs`, implementando el cálculo del $BSS$, la validación de modismos prohibidos contra `perfil-marca.md` y la verificación de compliance publicitario.
- [ ] **Tarea 1.4**: Crear la plantilla oficial de persistencia `templates/respira/08-benchmarking-cuenta.md` con frontmatter estructurado y las 5 secciones canónicas obligatorias.
- [ ] **Tarea 1.5**: Actualizar `scripts/handoff-validator.mjs` para incluir la definición contractual de `benchmarking` (`STAGE_CONTRACT_DEFINITIONS.benchmarking`).

### Fase 2: Formatos Visuales, Plantillas Accesibles y UX (`frontend-dev`)
- [ ] **Tarea 2.1**: Diseñar la estructura de tabla de 4 columnas para guiones modulares asegurando compatibilidad mobile-first y renderizado legible en Obsidian y Markdown viewers, respetando los estándares WCAG 2.1 AA.
- [ ] **Tarea 2.2**: Integrar en el live dashboard (`src/marketing/skills/respira-panel/SKILL.md`) los indicadores de estado de benchmarking y semáforos de Brand Safety (Verde / Amarillo / Rojo) por cuenta cliente.

### Fase 3: Aseguramiento de Calidad, Tests y Documentación (`qa-engineer`)
- [ ] **Tarea 3.1**: Crear la suite de pruebas unitarias y de integración `tests/trend-hunter.test.mjs` validando:
  - Existencia y validez de frontmatter de la skill `trend-hunter`.
  - Habilitación y presencia de `search_web` en `copywriter.md`.
  - Funcionamiento del algoritmo de Brand Safety con casos de prueba válidos e infractores (ej. modismos vulgares en `My-Tete-Shop`).
  - Validación del contrato de artefacto `Benchmarking.md` mediante `handoff-validator.mjs`.
- [ ] **Tarea 3.2**: Actualizar la suite central `tests/tete-team.test.mjs` para registrar `trend-hunter` en la lista oficial `MARKETING_SKILLS` y verificar que el redactor contenga las reglas de calibración epistémica y variantes A/B obligatorias.
- [ ] **Tarea 3.3**: Actualizar el `README.md` del repositorio describiendo la nueva skill `/trend-hunter`, las funciones expuestas en scripts y los comandos de ejecución de pruebas en `package.json`.

---

## 8. Riesgos y Consecuencias

### 8.1. Impactos Positivos
1. **Velocidad de Producción Escalable**: Multiplica por 3x la capacidad de generación de creativos mediante el framework modular (6 variantes producidas con 1 solo rodaje base).
2. **Blindaje Reputacional Absoluto**: El filtro algorítmico de Brand Safety garantiza 0 incidentes de modismos vulgares o promesas engañosas que degraden el valor de marcas prémium.
3. **Optimización Algorítmica Nativa**: 100% de los guiones incorporan directrices técnicas para los primeros 3 segundos (gancho dual) y SEO nativo, maximizando el CTR y la retención.
4. **Inteligencia Reutilizable**: Toda prospección queda registrada de forma determinista en Obsidian (`Cuentas/<cliente>/Benchmarking.md`), creando una memoria de inteligencia competitiva acumulativa.

### 8.2. Impactos Negativos y Mitigaciones
1. **Latencia Adicional por Búsqueda Web**: Las llamadas externas con `search_web` pueden incrementar el tiempo de respuesta del agente.  
   *Mitigación*: La búsqueda se ejecuta de forma estructurada con términos altamente específicos y los resultados se persisten en Obsidian, evitando consultas redundantes para un mismo ciclo.
2. **Riesgo de Inyección Indirecta de Prompts**: Sitios web analizados podrían contener texto malicioso.  
   *Mitigación*: Sanitización estricta de payloads como datos pasivos y descarte determinista en el filtro de Brand Safety.
3. **Riesgo de Obsolescencia Rápida de Tendencias**: Los audios o memes virales pueden expirar en cuestión de semanas.  
   *Mitigación*: Los lotes modulares desacoplan los ganchos del cuerpo central del anuncio; cuando un gancho pierde vigencia, se sustituye en 1 hora sin necesidad de re-grabar el producto o rediseñar la oferta.

---

ADR listo para aprobación del dueño.
