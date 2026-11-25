---
tipo: spec
proyecto: TETE360
feature: fabrica-creativa-alto-volumen-fase-1
version_objetivo: "0.9.0"
estado: pendiente-aprobacion
fecha: 2026-11-25
tags: [TETE360, spec]
---

# Spec — Fábrica Creativa de Alto Volumen (Fase 1, v0.9.0)

**Proyecto**: [[TETE360]]  
**Versión SemVer objetivo**: `v0.9.0` (actual verificada en `package.json`: `0.8.0` `[Seguro]`)  
**Restricción económica**: 100% Nativo, `$0` en APIs externas de pago.

---

## 1. Objetivo

Escalar la capacidad de producción creativa de Tête Creative Agency desde lotes pequeños (`3x1x2` = 6 variantes) hacia una **Fábrica Creativa de Alto Volumen** capaz de prospectar tendencias upstream en EE.UU., desarmar anuncios ganadores en 20 variaciones originales y consultar más de 200 ángulos de venta probados por nicho sin saturar el contexto operativo (`[HV-FE-001]`). Beneficia directamente a la CEO, `creative-director`, `content-creator` y `copywriter`, reduciendo el tiempo de ideación y elevando el volumen de testeo A/B con `$0` en costos de APIs externas.

---

## 2. Historias de Usuario, Criterios de Aceptación y Prioridad MoSCoW

### HU-01 — Biblioteca Modular de >200 Ángulos de Venta Probados por Nicho
**Prioridad MoSCoW**: **Must**

> **Como** especialista creativo (`creative-director`, `content-creator` o `copywriter`),  
> **quiero** consultar una biblioteca modular particionada por vertical/nicho con más de 200 ángulos de venta probados filtrables por nicho, nivel de consciencia (Eugene Schwartz 1–5) y objetivo de campaña,  
> **para** acelerar la ideación persuasiva con ángulos validados sin cargar catálogos monolíticos que saturen el contexto.

**Criterios de Aceptación (Gherkin)**:
- **Dado** que existe la biblioteca modular de ángulos particionada por vertical/nicho,  
  **Cuando** se audita el inventario total de ángulos registrados,  
  **Entonces** el total verificado es estrictamente superior a `200` ángulos únicos, cada uno con identificador único, nicho, nivel de consciencia Schwartz (`1` a `5`), objetivo de campaña, premisa/promesa central y ejemplo de apertura aplicable.
- **Dado** un operador que consulta ángulos para un nicho, nivel de consciencia y objetivo específicos mediante el selector CLI determinista,  
  **Cuando** ejecuta la consulta filtrada,  
  **Entonces** recibe únicamente el subconjunto coincidente (sin volcar el catálogo completo al contexto), en menos de `2 segundos` en ejecución local y con salida determinista.
- **Dado** que se consulta un nicho o parámetro inexistente,  
  **Cuando** se ejecuta el selector de ángulos,  
  **Entonces** el sistema informa explícitamente el error y lista los nichos/niveles válidos disponibles sin fallar silenciosamente.

---

### HU-02 — Consumo Multi-Agente de Ángulos Respetando la Frontera ADR 009
**Prioridad MoSCoW**: **Must**

> **Como** `creative-director`, `content-creator` o `copywriter`,  
> **quiero** consumir la biblioteca de ángulos desde mi rol aplicando estrictamente los entregables que me corresponden según [[ADR 009 - Independizar Content Creator|ADR 009]],  
> **para** mantener coherencia estratégica entre concepto, guion audiovisual y copy escrito sin solapamiento ni duplicación de funciones.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un briefing de campaña activo para una cuenta con `Perfil-Cliente.md` y `perfil-marca.md`,  
  **Cuando** `creative-director` selecciona ángulos de la biblioteca,  
  **Entonces** los integra exclusivamente en el Concepto Narrativo (Big Idea), ejes temáticos y dirección estética sin redactar guiones de 4 columnas ni copys finales de pauta.
- **Dado** el mismo conjunto de ángulos seleccionados,  
  **Cuando** `content-creator` los consume para producción,  
  **Entonces** los traduce en ganchos `0-3s`, guiones audiovisuales de 4 columnas y formatos nativos sociales, sin redactar Primary Text, Headlines de pauta, landings ni secuencias de email.
- **Dado** el mismo conjunto de ángulos seleccionados,  
  **Cuando** `copywriter` los consume para producción,  
  **Entonces** los traduce en Primary Text, Headlines, Descripciones, CTAs escritos, copys de landing page y secuencias Email/CRM, sin producir guiones de video ni storyboards.

---

### HU-03 — Modo `/trend-hunter <cliente>: desarmar` (ADN Creativo + 20 Variaciones)
**Prioridad MoSCoW**: **Must**

> **Como** `content-creator` operando `/trend-hunter`,  
> **quiero** ejecutar el modo `desarmar` sobre un anuncio o pieza de referencia para generar una ficha forense de ADN creativo y expandirla automáticamente a 20 variaciones originales adaptadas al cliente,  
> **para** replicar mecánicas de retención ganadoras sin copiar creativos de terceros y escalar el volumen de testeo en pauta y orgánico.

**Criterios de Aceptación (Gherkin)**:
- **Dado** un creativo de referencia (URL, transcripción o descripción de anuncio ganador) y la cuenta `<cliente>` con `Perfil-Cliente.md` y `perfil-marca.md`,  
  **Cuando** se invoca `/trend-hunter <cliente>: desarmar`,  
  **Entonces** se genera una **Ficha Forense de ADN Creativo** que documenta obligatoriamente los 6 ejes: (1) hook dual `0-3s` (visual + verbal), (2) telemetría de pacing y frecuencia de cortes (en segundos), (3) arquetipo visual dominante, (4) estructura retórica (`PAS`, `AIDA`, `BAB` o `Demo + Objeción`), (5) densidad de overlay en pantalla y (6) oferta/CTA.
- **Dado** la ficha forense completada y las `plataformas_acordadas` del cliente,  
  **Cuando** se ejecuta la expansión creativa,  
  **Entonces** se producen exactamente `20` variaciones originales (ej. matriz `5 Hooks × 2 Ángulos × 2 Formatos`), `100%` adaptadas a la oferta del cliente y estrictamente limitadas a los canales/formatos autorizados en `plataformas_acordadas`.
- **Dado** el lote de 20 variaciones generadas,  
  **Cuando** pasa por validación de Brand Safety (`brand-safety-filter.mjs`),  
  **Entonces** cada variación aprobada cumple $BSS \ge 85$ y $S_{comp} == 100$; cualquier variación por debajo del umbral es marcada como bloqueada y reemplazada o excluida antes del handoff.

---

### HU-04 — Radar Upstream EE.UU. (`--us`) y Catálogo de Arquetipos Visuales en `/trend-hunter tendencias`
**Prioridad MoSCoW**: **Must**

> **Como** `content-creator`,  
> **quiero** invocar `/trend-hunter <cliente>: tendencias --us` y disponer de un catálogo de arquetipos visuales replicables,  
> **para** detectar formatos virales y ángulos de respuesta directa que están escalando en el mercado de EE.UU. antes de su saturación en LATAM/ES y mapearlos a arquetipos ejecutables.

**Criterios de Aceptación (Gherkin)**:
- **Dado** la invocación `/trend-hunter <cliente>: tendencias --us`,  
  **Cuando** se realiza la prospección de tendencias,  
  **Entonces** la búsqueda prioriza fuentes y señales del mercado estadounidense (inglés / US market), entrega al menos `3` tendencias/formatos upstream transferibles al nicho del cliente y documenta explícitamente su adaptación cultural/lingüística al mercado objetivo del cliente respetando `plataformas_acordadas`.
- **Dado** el catálogo de arquetipos visuales replicables integrado en `/trend-hunter`,  
  **Cuando** se clasifica cada tendencia o referencia analizada,  
  **Entonces** cada hallazgo queda etiquetado con al menos `1` arquetipo visual canónico del catálogo (con descripción de encuadre, ritmo de cortes y nivel de complejidad de producción).

---

### HU-05 — Modo Hook Matrix (10–20 Variaciones `0-3s`) en `/trend-hunter lote`
**Prioridad MoSCoW**: **Must**

> **Como** `content-creator`,  
> **quiero** generar una **Hook Matrix** de entre `10` y `20` variaciones de ganchos duales `0-3s` dentro de `/trend-hunter <cliente>: lote`,  
> **para** multiplicar el testeo de retención inicial (thumbstop rate) reutilizando cuerpos base sin incrementar linealmente el costo de rodaje.

**Criterios de Aceptación (Gherkin)**:
- **Dado** una invocación de `/trend-hunter <cliente>: lote` solicitando el modo Hook Matrix,  
  **Cuando** se genera la matriz de ganchos,  
  **Entonces** el entregable contiene entre `10` y `20` variaciones distintas de `0-3s`, cada una con: código identificador, familia psicológica (Curiosidad, Dolor, Contrarian o Prueba Social), gancho visual, gancho verbal, texto overlay (máximo `7` palabras, Safe Zone mobile-first) y plataforma autorizada de `plataformas_acordadas`.
- **Dado** la Hook Matrix generada,  
  **Cuando** se somete a `brand-safety-filter.mjs`,  
  **Entonces** el `100%` de los hooks entregados alcanzan $BSS \ge 85$ y $S_{comp} == 100$, y coexisten sin romper los frameworks previos `4x2x2` y `3x1x2`.

---

### HU-06 — Frameworks de Respuesta Directa y Contrato Opcional Timeline JSON en `content-creator`
**Prioridad MoSCoW**: **Should**

> **Como** `content-creator` y operador del ecosistema TETE360,  
> **quiero** parametrizar explícitamente los frameworks de respuesta directa (**PAS, AIDA, BAB, Demo + Objeción**) en los playbooks de `content-creator` y disponer de un contrato opcional de salida **Timeline JSON** para guiones de video corto,  
> **para** estandarizar la estructura persuasiva de cada guion y dejar las piezas listas para futuros motores de TTS/renderizado en Fase 3 sin depender de servicios externos hoy.

**Criterios de Aceptación (Gherkin)**:
- **Dado** los playbooks de `content-creator` (`gold-standard.md`, `anti-patrones.md`, `checklist-calidad.md`),  
  **Cuando** se redacta un guion audiovisual de 4 columnas,  
  **Entonces** el guion declara explícitamente el framework retórico aplicado (`PAS`, `AIDA`, `BAB` o `Demo + Objeción`) mapeado a los bloques de tiempo (`0-3s`, `3-15s`, `15-45s`, `45-60s`).
- **Dado** un guion de video corto en 4 columnas para el cual se solicita el contrato opcional Timeline JSON,  
  **Cuando** se emite la salida estructurada,  
  **Entonces** el JSON cumple un esquema validable con metadatos de pieza (duración total, relación de aspecto, framework, plataforma) y una lista ordenada de escenas/segmentos con tiempos de inicio/fin en segundos, descripción visual, texto de locución, SFX/audio, texto overlay y safe zone, sin invocar ninguna API externa.

---

### HU-07 — Higiene, Alineación RESPIRA® y 3 Playbooks de Oro para `creative-director`
**Prioridad MoSCoW**: **Must**

> **Como** `creative-director` y líder de calidad del ecosistema TETE360,  
> **quiero** actualizar la definición de `creative-director` eliminando nomenclatura legacy (`etapa PRODUCIR`, `memoria/cuentas/...`) hacia **Metodología RESPIRA®** (`Etapa E / I`, `Cuentas/<cliente>/...`, Pre-flight Check en memoria) y contar con sus **3 Playbooks de Oro** bajo el estándar [[ADR 008 - Especializacion Canonica y Playbooks de Oro de Agentes TETE360|ADR 008]],  
> **para** operar con la misma trazabilidad, estándares de calidad y grounding en memoria que el resto de los agentes especializados.

**Criterios de Aceptación (Gherkin)**:
- **Dado** el archivo de definición de `creative-director` (`src/marketing/agents/creative-director.md`),  
  **Cuando** se inspecciona su contenido,  
  **Entonces** existen `0` referencias a la etapa legacy `PRODUCIR` o rutas legacy `memoria/cuentas/` / `memoria/institucional/`, y declara explícitamente su participación en **Etapa E (Estructura)** y **Etapa I (Implementación)** de **RESPIRA®**, el Paso 0 Pre-flight Check en `Aprendizajes/Hipotesis-Validadas.md`, la consulta a `Cuentas/<cliente>/perfil-marca.md` y el consumo de la biblioteca de ángulos respetando ADR 009.
- **Dado** el directorio de playbooks de `creative-director` (`references/playbooks/creative-director/`),  
  **Cuando** se audita contra el estándar ADR 008,  
  **Entonces** existen los `3` archivos canónicos completos: `gold-standard.md` (con ejemplo Few-Shot de Big Idea y guía de dirección de arte), `anti-patrones.md` (con catálogo de faltas bloqueantes `AP-CRD-01`..`AP-CRD-05`) y `checklist-calidad.md` (con verificación pre-handoff y grounding en memoria).

---

## 3. Resumen de Priorización MoSCoW

| ID | Historia | Prioridad |
|---|---|---|
| HU-01 | Biblioteca Modular >200 Ángulos + Selector CLI determinista | **Must** |
| HU-02 | Consumo Multi-Agente respetando frontera ADR 009 | **Must** |
| HU-03 | Nuevo modo `/trend-hunter <cliente>: desarmar` (ADN + 20 variaciones) | **Must** |
| HU-04 | Flag `--us` (Radar Upstream EE.UU.) + Catálogo de Arquetipos Visuales | **Must** |
| HU-05 | Modo Hook Matrix (10–20 variaciones `0-3s`) en `/trend-hunter lote` | **Must** |
| HU-06 | Frameworks PAS/AIDA/BAB/Demo+Objeción + Contrato opcional Timeline JSON | **Should** |
| HU-07 | Higiene RESPIRA® y 3 Playbooks de Oro de `creative-director` (ADR 008) | **Must** |

---

## 4. Fuera de Alcance (Exclusiones Explícitas de Fase 1 — `v0.9.0`)

- **Cero APIs externas de pago o suscripciones de terceros**: Queda excluida cualquier integración con APIs de pago de scraping (Meta Ad Library API paga, Foreplay, Atria, TikTok Commercial API, etc.).
- **Fase 2 (Inteligencia de Rendimiento y Automatización Externa)**: Quedan fuera la descarga/transcripción automática de video binario mediante servicios externos, el análisis computer-vision de fotogramas y la ingesta automática de métricas de retención/ROAS desde plataformas de pauta.
- **Fase 3 (Generación Multimedia y Renderizado)**: Quedan fuera los motores de síntesis de voz (TTS), avatares IA, generación de video/B-roll con modelos generativos y ensamblaje/renderizado automático de MP4 a partir del Timeline JSON.
- **Modificación de fronteras de roles**: No se altera la separación de responsabilidades establecida en ADR 009 entre `content-creator`, `copywriter` y `creative-director`.
- **Interfaz gráfica web**: Todo el alcance opera de forma nativa en CLI/Markdown/Obsidian dentro del ecosistema actual.

---

## 5. Métricas de Éxito (Indicadores Numéricos Verificables)

1. **Cobertura de Biblioteca de Ángulos**: $\ge 201$ ángulos únicos verificados por test automatizado, con 100% de metadatos obligatorios completos (nicho, nivel Schwartz `1–5`, objetivo).
2. **Eficiencia de Contexto (`[HV-FE-001]`)**: La consulta CLI filtrada devuelve únicamente los ángulos del filtro solicitado (reducción $\ge 80\%$ de tokens frente a cargar el catálogo completo) en $< 2\text{ s}$.
3. **Capacidad de Expansión en `desarmar`**: Generación determinista de `20` variaciones originales por ejecución (`5 × 2 × 2` u otra descomposición equivalente) con `100%` de cumplimiento de `plataformas_acordadas` y Brand Safety ($BSS \ge 85$, $S_{comp} == 100$).
4. **Volumen de Hook Matrix**: Generación estructurada de `10` a `20` hooks `0-3s` por invocación en `/trend-hunter lote` sin regresión en `4x2x2` ni `3x1x2`.
5. **Higiene y Paridad ADR 008**: `0` referencias legacy (`PRODUCIR`, `memoria/cuentas/`) en `src/marketing/agents/creative-director.md` y `3/3` Playbooks de Oro validados por suite de tests (`npm test` con `100%` de pruebas en verde y `0` regresiones en las 17 suites existentes `[Seguro]`).
6. **Costo Operativo Externo**: `$0` en APIs o dependencias externas de pago.

---

## 6. Riesgos y Calibración Epistémica

- `[Seguro]` `package.json` se encuentra en `0.8.0` con 17 suites de pruebas activas; introducir `v0.9.0` requiere mantener compatibilidad total con los contratos existentes de `/trend-hunter` (`tendencias`, `benchmark`, `lote`) y ADR 009.
- `[Seguro]` `src/marketing/agents/creative-director.md` contiene actualmente referencias legacy (`etapa PRODUCIR`, `memoria/cuentas/<cliente>/perfil-marca.md`, `memoria/institucional/estandares-de-calidad.md`) y carece de playbooks en `references/playbooks/creative-director/`.
- `[Probable]` Sin un filtro CLI determinista, una biblioteca de >200 ángulos degradaría el contexto del LLM y aumentaría latencia y alucinaciones; el particionado por vertical + CLI mitiga este riesgo.
- `[Especulando]` La adopción de la expansión a 20 variaciones en `desarmar` reducirá el costo por creativo testeado en campañas piloto de My Tête Shop; esto deberá validarse empíricamente en Etapa R (Resultados) de RESPIRA®.

---

## 7. Preguntas Abiertas (Decisiones de Negocio Pendientes)

1. **Lista de verticales iniciales para los >200 ángulos**: ¿La CEO aprueba poblar inicialmente los 8 verticales core de agencia (E-commerce/DTC, SaaS/B2B, Infoproductos/Educación, Salud/Bienestar/Estética, Servicios Locales, Inmobiliaria, Gastronomía/Hospitalidad, Finanzas/Consultoría — ~25–30 ángulos por vertical) o desea priorizar otros nichos específicos?
2. **Ruta de persistencia del modo `desarmar`**: ¿La ficha forense + 20 variaciones deben guardarse en un artefacto independiente por anuncio (`Cuentas/<cliente>/Desarme-<slug>.md`) o anexarse a `Cuentas/<cliente>/Benchmarking.md`?
3. **Activación del contrato opcional Timeline JSON**: ¿Debe generarse solo bajo bandera explícita (ej. `--timeline-json` en `/trend-hunter lote` / `desarmar`) para mantener livianos los guiones estándar de 4 columnas?

---

**Estado**: Spec lista para aprobación del dueño.
