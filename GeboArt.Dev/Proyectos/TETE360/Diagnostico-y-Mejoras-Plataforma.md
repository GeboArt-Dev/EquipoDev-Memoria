---
title: "Diagnóstico Integral y Hoja de Ruta de Mejoras: Ecosistema TÊTE 360"
date: 2026-11-07
author: "AI COO (Operations Director) & Tech Lead"
contributors:
  - "Software Architect"
  - "Strategy Consultant"
status: "Propuesta para Aprobación CEO"
tags:
  - "arquitectura"
  - "estrategia"
  - "optimizacion"
  - "tete360"
  - "respira"
---

# 🚀 Diagnóstico Integral y Hoja de Ruta de Mejoras: Ecosistema TÊTE 360

## Executive Summary
El ecosistema **TÊTE 360** (compuesto por el `tete360-edge-node`, el plugin de agentes, la metodología oficial **RESPIRA®** y la memoria dual en Obsidian) posee un foso competitivo (*moat*) único en la industria al fusionar la ingeniería de software con el rendimiento publicitario omnicanal.

Sin embargo, tras la auditoría multidisciplinaria ejecutada por el **Arquitecto de Software** y el **Consultor Estratégico**, se han identificado fricciones estructurales en dos frentes:
1. **Frente Técnico (Edge-Node y Agentes)**: Acoplamiento síncrono del webhook de WhatsApp, estado volátil en RAM, condiciones de carrera en la persistencia dual hacia Obsidian, uso de Markdown como base de datos OLTP y ausencia de un colector automatizado de telemetría dual.
2. **Frente Estratégico y Operativo (Metodología y Negocio)**: Latencia en el *Time-to-First-Value* (TTFV) para nuevos clientes debido a la complejidad del setup de CAPI/CRM, fatiga de decisión en la compuerta de Gobernanza Nivel 3 (bloqueo absoluto de todo gasto > $0 USD) y falta de módulos sistemáticos de retención/LTV y atribución multitoque avanzada.

---

## 1. Diagnóstico de Cuellos de Botella Actuales

### 1.1 Deuda Técnica en el Edge-Node (`tete360-edge-node`)
* **Estado FSM en RAM (`SalesSessionTracker`)**: Las sesiones de venta residen en memoria volátil. Cualquier reinicio del proceso corta conversaciones activas y reinicia a los prospectos en el estado inicial de saludo.
* **Race Conditions en Persistencia Dual (`saveLead`)**: Ante cada mensaje entrante se disparan dos escrituras consecutivas sobre el mismo archivo Markdown. En momentos de tráfico o mensajes rápidos del usuario, ocurre colisión de I/O y pérdida de mensajes.
* **Procesamiento Síncrono del Webhook**: El webhook de Evolution API espera en el mismo ciclo HTTP la llamada a Gemini, la persistencia en Obsidian y el envío del mensaje. Latencias en el LLM (>5s) disparan reintentos de Evolution API, duplicando mensajes al cliente.
* **Obsidian Usado como Base de Datos Transaccional (OLTP)**: Escribir cada mensaje individual reescribiendo ficheros `.md` satura el indexador de Obsidian/Electron y genera bloqueos de lectura/escritura en disco.
* **Falta de AbortController y Manejo Silencioso de Errores**: Llamadas a Google AI Studio sin timeout y bloques `catch {}` vacíos que ocultan fallos en la REST API de Obsidian.

### 1.2 Fricciones Estratégicas y de Gobernanza
* **Fatiga de Aprobación CEO (Gobernanza Nivel 3 Rígida)**: Exigir compuerta síncrona manual en `Pendientes.md` para todo gasto > $0 USD crea micro-pausas que ralentizan la experimentación ágil con pruebas A/B.
* **Asimetría de Cadencia Marketing vs. Ingeniería**: El ritmo diario y ad-hoc del Media Buyer choca con los ciclos formales de ADR y sprints de desarrollo sin un canal *Fast-Track* regulado.
* **Sesgo hacia Adquisición vs. Retención**: Gran parte del funnel está orientado a la captación, desaprovechando la oportunidad de maximizar el LTV mediante flujos de post-venta, recompra y modelado de churn.

---

## 2. Soluciones y Arquitectura Objetivo

```mermaid
flowchart TD
    subgraph INGRESS["1. Ingestión y Desacoplamiento"]
        WA["Webhook Evolution API"] -->|HTTP 200 Inmediato| GW["Edge API Gateway"]
        GW -->|Keyed Mutex por Teléfono| Q["In-Memory Async Queue"]
    end

    subgraph ENGINE["2. Motor de Ventas & Estado Resiliente"]
        Q --> SE["Sales Engine"]
        SE <-->|Sesión y Transición FSM| SQLITE[("Fast Tier: SQLite WAL\n(Latencia <2ms)")]
        SE -->|Timeout 8s + Circuit Breaker| GEMINI["Gemini 1.5 Flash API"]
    end

    subgraph TELEMETRY["3. Telemetría Dual OTel"]
        SE -->|Latencia, Tokens, Errores| DUAL_METRICS["DualTelemetryCollector"]
        SE -->|Orden, CAC, Valor Venta| DUAL_METRICS
        DUAL_METRICS -->|Métricas en vivo| PROM["GET /metrics"]
    end

    subgraph PERSISTENCE["4. Sincronización Asíncrona (Outbox)"]
        SQLITE -->|Worker cada 30s o Fin de Orden| SYNC["Obsidian Outbox Sync"]
        SYNC -->|Lotes Consolidados| VAULT[("Obsidian Knowledge Vault\n(D:/EquipoDev-Memoria)")]
    end
```

### 2.1 Patrones Técnicos Clave
1. **Keyed Mutex + Async Queue**: Desacoplar el webhook devolviendo HTTP 200 de inmediato y encolando el procesamiento con un mutex por número de teléfono, eliminando respuestas duplicadas y colisiones de estado.
2. **Arquitectura de Persistencia Desacoplada (Tier Híbrido)**:
   - *Fast Tier (SQLite en modo WAL / LevelDB)*: Ingestión de mensajes y estado de sesión FSM ultrarrápido y tolerante a fallos/reinicios.
   - *Knowledge Tier (Obsidian)*: Sincronización asíncrona de resúmenes de leads y transcripciones por lotes (Outbox Pattern), preservando Obsidian como base de conocimiento sin saturar su I/O.
3. **DualTelemetryCollector Embebido**: Exponer un endpoint `/metrics` que unifique métricas de infraestructura (p50/p95, 5xx, tokens LLM) con métricas comerciales (CVR, volumen de pedidos, CAC atribuido), alimentando automáticamente la Etapa R de RESPIRA®.
4. **Contratos Fuertes con Zod**: Validación estricta de esquemas en catálogos de producto (`ProductCatalogSchema`), payloads de Evolution API y eventos entre agentes.

### 2.2 Innovaciones Metodológicas y de Gobernanza
1. **Gobernanza Nivel 2.5 ("Smart Gates")**:
   - *Micro-Presupuesto Autónomo ($100 - $300 USD/mes)*: Permitir al equipo de performance ejecutar pruebas A/B de bajo riesgo con reglas de desconexión automática (*kill-switch*) si CPA o ROAS no alcanzan el umbral.
   - *Nivel 3 Estricto*: Reservado exclusivamente para escalado de presupuesto (> $300 USD o incremento >20%), mutaciones destructivas en bases de datos y despliegues productivos.
2. **CEO Executive Scorecard (1 Página en Obsidian)**: Formato semanal ejecutivo (`<cliente>/Resumen-CEO.md`) enfocado en:
   - North Star Metric (Facturación neta vs. objetivo).
   - Eficiencia de Capital (Blended ROAS, CAC consolidado, Runway).
   - Salud de Infraestructura (Uptime CAPI, p95, 0 errores 5xx).
   - Decisiones Requeridas (Máximo 3 decisiones Nivel 3 con impacto económico estimado).
3. **Módulo de Retención y CRM Lifecycle**: Incorporación formal en las etapas E (Estructura) y S (Sistema) de flujos de recompra, segmentación RFM y scoring de abandono.

---

## 3. Hoja de Ruta Priorizada (Roadmap de Implementación)

### 🟢 Fase 1: Estabilización, Resiliencia y Gobernanza Ágil (Semanas 1 a 3)
* **T1.1**: Implementación de Keyed Mutex y cola asíncrona para Webhooks de WhatsApp en el Edge Node.
* **T1.2**: Incorporación de `AbortController` (timeout 8s), Circuit Breaker y logs estructurados con Pino (enmascaramiento SHA-256 de PII).
* **M1.1**: Calibración de Gobernanza Nivel 2.5 ("Smart Gates") en `marketing-rules` y `planificacion` para desbloquear pruebas A/B.
* **M1.2**: Creación de la plantilla `CEO Executive Scorecard` en Obsidian y carril *Fast-Track* para creatividades.

### 🟡 Fase 2: Persistencia Híbrida y Telemetría Dual (Semanas 4 a 7)
* **T2.1**: Implementación del Fast Tier con SQLite WAL para sesiones FSM y Outbox Sync hacia Obsidian.
* **T2.2**: Módulo `DualTelemetryCollector` con endpoint `/metrics` e integración automatizada con el reporte de la Etapa R de RESPIRA®.
* **T2.3**: Esquemas Zod para catálogos de producto y validación semántica de prerrequisitos.
* **M2.1**: Kit de Onboarding *Fast-Time-to-Value* para clientes (campañas tempranas de validación mientras se completa CAPI/CRM).
* **M2.2**: Estandarización del módulo de Retención, RFM y triggers de recompra en el CRM.

### 🔵 Fase 3: Capacidades Avanzadas de Alta Escala (Semanas 8 a 12)
* **T3.1**: Demonio de fondo para el servicio de memoria semántica de Obsidian.
* **M3.1**: Motor de Atribución Multitoque (MTA) & Marketing Mix Modeling (MMM) ligero basado en regresión bayesiana.
* **M3.2**: Módulo de telemetría in-app para clientes SaaS / Product-Led Growth (PLG).

---

## 4. Próximos Pasos Inmediatos
1. **Validación de la CEO**: Aprobar la transición de Nivel 3 absoluto a Smart Gates (Nivel 2.5) para pruebas de bajo riesgo.
2. **Despacho a Equipo-Dev**: Iniciar la Fase 1 técnica mediante `/devfix` o `/feature` para resolver el webhook asíncrono y los timeouts en el edge node.
