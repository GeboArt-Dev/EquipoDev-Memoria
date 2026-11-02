---
tipo: metodologia
proyecto: Tete-Creative-Agency
estado: vigente
fecha: 2026-10-31
tags: [tete-creative-agency, metodologia, 360, respira, diagnostico-inicial]
---

# Metodología Operativa TÊTE 360° & Protocolo de Diagnóstico Inicial

TÊTE 360° es el marco metodológico unificado de Tête Creativa Agency para orquestar de manera sinérgica el **Marketing Estratégico** y el **Desarrollo de Software**.

## 1. El Principio de Diagnóstico Holístico Inicial Multi-Rol (Revelación Integral)

> [!IMPORTANT]
> **REGLA MANDATORIA DE ADMISIÓN**:
> Todo cliente nuevo que ingresa a la agencia (bien sea que comience desde cero con una idea o que ya posea una marca, web o negocio en marcha) **debe ser diagnosticado obligatoriamente en cada una de las áreas cubiertas por los roles especializados de la agencia**.

El diagnóstico no puede limitarse a redes sociales ni a un simple análisis visual; se articula a través de un **Sondeo 360° en dos ejes simultáneos**:

```mermaid
flowchart TD
    Cliente["Cliente Nuevo (Desde cero o con activos existentes)"] --> Diag["Diagnóstico Holístico Inicial Multi-Rol\n(Etapa R — Revelación)"]
    
    subgraph Eje1["Eje Comercial, Marca & Marketing"]
        D1["Estrategia & Propuesta de Valor (strategy-consultant)"]
        D2["Identidad Visual & Concepto (creative-director)"]
        D3["Mensaje, Copywriting & Contenidos (copywriter)"]
        D4["Embudos, CRM & Automatización (automation-crm)"]
        D5["Tráfico, Pauta & Conversión (performance-buyer)"]
        D6["Posicionamiento Orgánico SEO (seo-specialist)"]
    end

    subgraph Eje2["Eje Técnico, Software & Plataforma"]
        T1["Arquitectura & Stack Web (architect)"]
        T2["Experiencia UX / Usabilidad Mobile (frontend-dev)"]
        T3["Seguridad WebSafe & Código (code-reviewer / backend-dev)"]
        T4["Rendimiento, Core Web Vitals & CWV (qa-engineer)"]
        T5["Telemetría de Eventos, CAPI & Tracking (data-analyst)"]
    end

    Diag --> Eje1
    Diag --> Eje2
    Eje1 --> Dictamen["Dictamen y Plan de Intervención RESPIRA®"]
    Eje2 --> Dictamen
```

---

## 2. El Ciclo de Vida RESPIRA® (7 Etapas Canónicas)

1. **R — Revelación (Diagnóstico Inicial 360°)**:
   - Levantamiento de brief, objetivos de negocio, clientes ideales y barreras operativas.
   - Auditoría técnica completa (semáforos 4x4 en comercial y técnico).
   - Determinación del *Fit Score* y recomendación formal del plan (Foundation, Systems, Growth o Desarrollo a Medida).
2. **E — Estructura (Arquitectura de Marca y UX)**:
   - Definición del posicionamiento único, propuesta de valor (UVP) y Big Idea.
   - Arquitectura de la información, flujos de usuario (wireframes UX) y lineamientos de comunicación.
3. **S — Sistema (Ecosistema Digital y Arquitectura de Software)**:
   - Mapeo de canales, CRM GoHighLevel, pipelines, etiquetas y calendarios.
   - Definición de arquitectura técnica (ADRs), contratos de API, webhooks y tracking server-side (CAPI).
4. **P — Planificación (Backlog Híbrido y Calendario)**:
   - Cronograma mensual de contenidos, campañas publicitarias y sprints de software.
   - Asignación de recursos, presupuestos y compuerta síncrona de Gobernanza Nivel 3.
5. **I — Implementación (Producción Dual y Doble QA)**:
   - Producción creativa de piezas y copys con mínimo 2 variantes A/B.
   - Desarrollo de código backend/frontend con pruebas unitarias y de integración.
   - Doble QA vinculante: QA de Políticas Publicitarias (`qa-director`) y QA Técnico de Software (`qa-engineer`).
6. **R — Resultados (Telemetría Dual en Tiempo Real)**:
   - Cruce de métricas de marketing (CAC, ROAS, CTR, conversiones) con métricas de plataforma (p95, errores 5xx, CWV).
   - Generación de informes ejecutivos mensuales orientados a decisiones de negocio.
7. **A — Alineación (Optimización y Mejora Continua)**:
   - Contraste empírico de hipótesis en `Aprendizajes/hipotesis-validadas.md`.
   - Iteración de funnels, refinamiento de código y escalabilidad del negocio.
