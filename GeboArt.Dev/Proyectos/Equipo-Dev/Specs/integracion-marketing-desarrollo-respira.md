---
tipo: spec
proyecto: "Equipo-Dev"
estado: aprobado
fecha: 2026-10-29
tags: [equipo-dev, marketing, spec, respira, gobernanza]
referencia: [[Proyectos/Equipo-Dev/Inicio]]
---

# Spec - Integración de Metodología RESPIRA® y Operación Unificada Marketing + Desarrollo de Software

[[Proyectos/Equipo-Dev/Inicio]] · [[Tete-Creative-Agency]]

## 1. Diagnóstico y Visión de Agencia Híbrida

La transición institucional de Equipo-Dev hacia una Agencia Integral de Marketing y Desarrollo de Software requiere articular dos fuerzas de trabajo complementarias que operaban con flujos desacoplados: la disciplina de ingeniería de software (7 agentes técnicos) y la disciplina de marketing estratégico y performance (9 roles de Tête Creative Agency). 

[Seguro] La metodología oficial rectora es **RESPIRA®** (Revelación, Estructura, Sistema, Planificación, Implementación, Resultados y Alineación), actuando como el estándar de entrega multisectorial (eCommerce, Salud y Bienestar, Servicios Profesionales, Educación).  
[Seguro] Los proyectos híbridos (ej. eCommerce de alto rendimiento, portales con embudos automatizados, plataformas webhooks/SaaS y tracking CAPI server-side) exigen coordinación estricta entre la arquitectura tecnológica y la narrativa comercial.  
[Probable] La falta de un protocolo estandarizado de handoff entre agentes de marketing e ingenieros de software genera divergencias entre los requisitos de conversión publicitaria y la viabilidad técnica del código.  
[Probable] La centralización de la memoria en Obsidian (`D:\EquipoDev-Memoria`) permite que ambos equipos mantengan contexto compartido sin colisiones ni fuga de información entre clientes.  
[Especulando] A futuro, la orquestación automatizada entre agentes mediante colas de eventos en tiempo real reducirá los tiempos de ciclo en un 40% adicional frente a la interacción manual en chat.

---

## 2. Marco Metodológico Unificado RESPIRA® para Proyectos Híbridos

La integración fusiona las 7 etapas de RESPIRA® con el ciclo de vida de desarrollo de software gobernado por Equipo-Dev:

```mermaid
flowchart TD
    subgraph RESPIRA [Marco Metodológico Rector RESPIRA®]
        R1["R — REVELACIÓN\nDiagnóstico de Negocio & Auditoría Técnica"]
        E["E — ESTRUCTURA\nBranding, Posicionamiento & Arquitectura UX"]
        S["S — SISTEMA\nEcosistema Comercial & Arquitectura de Software (ADR)"]
        P["P — PLANIFICACIÓN\nRoadmap Integrado & Compuerta CEO Nivel 3"]
        I["I — IMPLEMENTACIÓN\nProducción Creativa & Desarrollo Fullstack con QA"]
        R2["R — RESULTADOS\nAnalítica de Negocio (CAC/ROAS) & Telemetría Técnica"]
        A["A — ALINEACIÓN\nExperimentos CRO & Optimización Continua"]
        
        R1 --> E --> S --> P --> I --> R2 --> A
        A --> S
        A --> R1
    end
```

### Correspondencia Operativa por Etapas

1. **R — Revelación**:
   - **Marketing**: Auditoría de activos digitales, competencia, público objetivo y propuesta de valor (`strategy-consultant`).
   - **Desarrollo**: Diagnóstico de deuda técnica, infraestructura previa, APIs existentes y seguridad (`product-owner`, `architect`).
   - *Entregable unificado*: Documento de Diagnóstico y Oportunidad Técnica-Comercial.

2. **E — Estructura**:
   - **Marketing**: Identidad de marca, narrativa, tono de voz y lineamientos estéticos (`creative-director`, `copywriter`).
   - **Desarrollo**: Arquitectura de información, wireframes, flujos de usuario y design tokens (`ux-designer`).
   - *Entregable unificado*: Sistema de Diseño y Guía de Estructura de Conversión.

3. **S — Sistema**:
   - **Marketing**: Arquitectura de conversión, embudos TOFU/MOFU/BOFU, especificación de eventos (píxeles, CAPI) y flujos de CRM (`automation-crm`, `performance-buyer`).
   - **Desarrollo**: Arquitectura técnica de software, selección de stack, contratos de API, base de datos y modelo de seguridad (`architect`).
   - *Entregable unificado*: ADR Híbrido (Decisión Arquitectónica de Marketing + Software).

4. **P — Planificación**:
   - **Marketing & Desarrollo**: Consolidación del backlog unificado, dependencias críticas entre creativos y desarrolladores, cronograma de releases y compuerta obligatoria de aprobación de la CEO (`operations-director` / AI COO).
   - *Entregable unificado*: Plan Operativo Conjunto y Hoja de Ruta.

5. **I — Implementación**:
   - **Marketing**: Copys finales, assets visuales, configuración de cuentas publicitarias y secuencias de nutrición (`copywriter`, `creative-director`).
   - **Desarrollo**: Código Backend, Frontend, integraciones API/webhooks, pruebas unitarias y validación de calidad técnica (`backend-dev`, `frontend-dev`, `qa-engineer`, `code-reviewer`).
   - *Entregable unificado*: Incremento desplegado en Staging y validado por QA.

6. **R — Resultados**:
   - **Marketing**: CAC, ROAS, tasas de conversión de landings y retención (`data-analyst`).
   - **Desarrollo**: Tiempos de respuesta de endpoints, tasa de error 5xx, Web Vitals y latencia de entrega de webhooks (`backend-dev`, `qa-engineer`).
   - *Entregable unificado*: Tablero de Inteligencia de Rendimiento Integral.

7. **A — Alineación**:
   - **Marketing & Desarrollo**: Formulación de hipótesis de mejora, tests A/B multivariables, optimización de velocidad de carga y refactorización técnica (`operations-director`, `strategy-consultant`, `architect`).
   - *Entregable unificado*: Registro de Aprendizaje Validado en Memoria Colectiva.

---

## 3. Gobernanza y Niveles de Autonomía (Compuertas Nivel 3)

Se establece el marco estricto de autonomía operativa bajo el modelo de 5 niveles:

- **Nivel 1 (Consultivo)**: Auditorías, benchmarking y lectura de documentación autorizada en la bóveda.
- **Nivel 2 (Asistido)**: Generación de borradores de código, ADRs preliminares, copys y maquetas UX.
- **Nivel 3 (Supervisado - Compuerta Obligatoria de la CEO)**:
  - [Seguro] Aprobación formal del Plan Estratégico y ADR conjunto antes de iniciar producción.
  - [Seguro] Despliegue de código a producción y activación de campañas publicitarias con inversión real de pauta.
  - [Seguro] Modificaciones de contratos, precios o presupuestos asignados a clientes.
- **Nivel 4 (Delegado)**: Ejecución de builds, ejecución de tests en CI, sincronización de leads de prueba y etiquetado en CRM.
- **Nivel 5 (Proactivo)**: Monitoreo continuo de errores de infraestructura o anomalías en el ROAS, emitiendo alertas al panel y proponiendo planes de acción sin ejecutar mutaciones de forma unilateral.

---

## 4. Protocolo de Comunicación Inter-Equipos (Handoffs Formales)

Para garantizar cero fricciones entre los agentes de Marketing y de Software, todo traspaso de información debe formalizarse mediante notas de handoff en Obsidian con estructura estándar:

```text
D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Handoffs\Handoff-<etapa>-<origen>-a-<destino>.md
```

### Matriz de Handoffs Críticos

| Fase RESPIRA | Origen (Emisor) | Destino (Receptor) | Artefacto Generado | Validación Previa Obligatoria |
|---|---|---|---|---|
| **Estructura** | `creative-director` | `ux-designer` | Brand Tokens & Copy Framework | Aprobación de identidad visual |
| **Sistema** | `automation-crm` & `performance-buyer` | `architect` | Event Tracking & CRM Spec (CAPI, Webhooks) | Compatibilidad de payloads y RGPD |
| **Planificación** | `operations-director` (AI COO) | `product-owner` | Matriz de Dependencias Unificada | Validación de viabilidad y cronograma |
| **Implementación** | `ux-designer` | `frontend-dev` | Pantallas, Estados y Tokens UI | Aprobación de diseño (Compuerta 2) |
| **Implementación** | `frontend-dev` / `backend-dev` | `qa-engineer` & `qa-director` | Candidate Release (Código + Tracking) | 100% tests unitarios pasando |
| **Resultados** | `qa-engineer` & `data-analyst` | `operations-director` | Reporte Unificado de Rendimiento | Telemetría técnica + conversión publicitaria |

---

## 5. Historias de Usuario

### US-01: Ingesta y Diagnóstico de Proyectos Híbridos en Etapa Revelación
- **Historia**: Como AI COO de la agencia unificada, quiero clasificar una nueva iniciativa comercial determinando si requiere Marketing, Software o ambos dominios, para asignar los roles especializados pertinentes bajo la metodología RESPIRA®.
- **Prioridad**: Must Have.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1**: Proyecto requiere integración de software y pauta digital
    - **Dado** que un cliente solicita un eCommerce con embudo de captación y tracking en tiempo real,
    - **Cuando** el AI COO procesa el requerimiento en la etapa de Revelación,
    - **Entonces** genera el expediente en `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<cliente>\` e invoca en paralelo al `strategy-consultant` y al `product-owner`.
  - **Escenario 2**: Proyecto clasificado como de dominio único
    - **Dado** que el requerimiento es exclusivamente una campaña de branding en redes sociales sin desarrollo,
    - **Cuando** el AI COO realiza el triage,
    - **Entonces** asigna únicamente los agentes de Tête Team, excluyendo la sobrecarga operativa de los agentes de ingeniería de software.

### US-02: Diseño de Arquitectura Conjunta en Etapa Sistema (ADR Híbrido)
- **Historia**: Como Arquitecto de Software, quiero coordinar con el Automation Architect y el Performance Buyer la especificación de eventos, webhooks y puntos de integración, para generar un ADR técnico-comercial coherente antes de escribir código.
- **Prioridad**: Must Have.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1**: Acuerdo de contrato de datos para eventos de conversión
    - **Dado** que la campaña requiere enviar eventos Purchase a Meta CAPI y al CRM,
    - **Cuando** el `architect` elabora el ADR técnico,
    - **Entonces** incorpora el schema JSON formal de los payloads de webhooks acordados con `automation-crm` y valida su persistencia segura.
  - **Escenario 2**: Conflicto de viabilidad técnica en requisitos de marketing
    - **Dado** que marketing solicita una herramienta de tracking que penaliza el Core Web Vitals en más de 40%,
    - **Cuando** el `architect` evalúa la integración,
    - **Entonces** documenta la compensación (trade-off) en el ADR proponiendo una implementación Server-Side y bloquea el avance hasta acuerdo unificado.

### US-03: Compuerta de Aprobación Estratégica de la CEO en Etapa Planificación (Nivel 3)
- **Historia**: Como CEO (Dueño), quiero revisar y aprobar formalmente el Plan Operativo Conjunto antes de que los equipos comiencen la producción creativa o el desarrollo técnico, para mantener el control estratégico y financiero del proyecto.
- **Prioridad**: Must Have.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1**: Espera de aprobación explícita del Dueño
    - **Dado** que el AI COO finalizó el plan conjunto de marketing y software en la fase Planificación,
    - **Cuando** el plan queda consolidado en la bóveda,
    - **Entonces** el sistema marca el estado en `pending_approval` e impide que los agentes de desarrollo o creativos muten el estado a `in_progress` hasta que exista el registro de aprobación de la CEO.
  - **Escenario 2**: Rechazo u observaciones de la CEO
    - **Dado** que la CEO rechaza el presupuesto de herramientas SaaS o los plazos de entrega,
    - **Cuando** emite sus observaciones,
    - **Entonces** el AI COO redistribuye las tareas de ajuste a los agentes responsables preservando el historial de cambios en el registro de auditoría.

### US-04: Implementación Sincronizada con Doble QA (Técnico + Políticas de Marketing)
- **Historia**: Como QA Director de Marketing y QA Engineer de Software, queremos validar el entregable conjunto en un entorno de staging antes del despliegue, para certificar que el software funciona sin fallos y que los activos cumplen con las normativas publicitarias y de marca.
- **Prioridad**: Must Have.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1**: Validación exitosa cruzada
    - **Dado** un portal web con checkout y píxeles desplegado en staging,
    - **Cuando** el `qa-engineer` valida la suite de tests automatizados (cobertura ≥ 80%) y el `qa-director` audita el cumplimiento de políticas de Meta/Google y legibilidad de marca,
    - **Entonces** ambos emiten veredicto `APROBADO`, habilitando la solicitud de compuerta para despliegue productivo.
  - **Escenario 2**: Bloqueo por discrepancia en políticas publicitarias
    - **Dado** que el software funciona perfectamente pero el copy contiene un claim prohibido por políticas publicitarias,
    - **Cuando** el `qa-director` ejecuta la auditoría,
    - **Entonces** rechaza el release con estatus `BLOQUEADO` y devuelve la tarea al `copywriter` sin afectar el código base.

### US-05: Telemetría Integrada en Etapa Resultados (Analítica Dual)
- **Historia**: Como AI Data Analyst y Backend Dev, quiero consolidar las métricas de conversión comercial con el desempeño de la infraestructura, para correlacionar la velocidad del software con el ROAS de las campañas.
- **Prioridad**: Should Have.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1**: Generación de informe dual en la memoria colectiva
    - **Dado** un proyecto con 14 días de operación en producción,
    - **Cuando** se cierra la ventana de medición de la etapa Resultados,
    - **Entonces** se compila un informe en Obsidian que contrasta latencia p95, tasas de error y tiempos de carga frente a conversiones, CAC y rebote publicitario.

### US-06: Retroalimentación y Aprendizaje Validado en Etapa Alineación
- **Historia**: Como AI COO, quiero registrar los aprendizajes empíricos validados en la memoria de la bóveda, para que los futuros proyectos reutilicen configuraciones probadas tanto en software como en pauta digital.
- **Prioridad**: Should Have.
- **Criterios de Aceptación (Gherkin)**:
  - **Escenario 1**: Registro de práctica validada
    - **Dado** un test A/B donde un flujo de checkout con Server-Side Events aumentó la conversión un 18%,
    - **Cuando** se concluye la etapa de Alineación,
    - **Entonces** el AI COO guarda una nota en `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Aprendizajes\` clasificada como `[Seguro]` con procedencia de datos empíricos.

---

## 6. Fuera de Alcance

Para la presente iteración, quedan expresamente excluidos los siguientes elementos:

1. [Seguro] Desarrollo de una plataforma web independiente con GUI propietaria (SaaS Web App) para la gestión de la agencia (se gestiona íntegramente mediante agentes y Obsidian en `D:\EquipoDev-Memoria`).
2. [Seguro] Pasarelas de cobro desatendido o auto-facturación automática sin supervisión humana.
3. [Seguro] Agentes con permisos de auto-despliegue a producción o mutación de presupuestos publicitarios sin aprobación explícita de la CEO (Nivel 3).
4. [Probable] Integraciones bidireccionales en tiempo real con sockets propietarios para Asana, Monday o ClickUp (la fuente única de verdad operativa permanece en la bóveda de Obsidian).

---

## 7. Métricas de Éxito

| Indicador | Meta Cuantitativa | Método de Medición |
|---|---|---|
| **Completitud de Handoffs** | 100% de proyectos híbridos | Validación de notas en `Handoffs/` antes de pasar a Implementación |
| **Integridad de Gobernanza** | 0 acciones de Nivel 3 sin aprobación | Auditoría de git y logs en Obsidian contra firmas de la CEO |
| **Tiempo de Ciclo Revelación -> Staging** | Reducción ≥ 25% | Comparación de timestamps entre inicio y cierre de fase I |
| **Calibración Epistémica en Documentación** | 100% de diagnósticos etiquetados | Verificación sintáctica de etiquetas `[Seguro]`, `[Probable]`, `[Especulando]` |
| **Aislamiento de Cuentas** | 0 incidentes de fuga de datos | Verificación de que cada nota referencia únicamente a su `account_id` |

---

## 8. Decisiones del Dueño (Preguntas Abiertas Resueltas)

1. **Gestión y Facturación de API Keys [Resuelto]**: Las API keys de modelos LLM se gestionan y segregan de manera **individual por cuenta/cliente**, incluyendo nuestra propia empresa (Tête Creative Agency / GeboArt.Dev), garantizando aislamiento de costos y trazabilidad financiera.
2. **Canal de Notificación de Bloqueos Nivel 3 [Resuelto]**: El orquestador notificará de forma dual mediante el panel en consola de chat/Live Dashboard y registrará automáticamente la solicitud de aprobación en `Pendientes.md` de la bóveda de Obsidian.
3. **Soporte de Idioma**: Operación estándar en español para todas las especificaciones y flujos institucionales.

---

Spec aprobada por el dueño el 2026-10-28. Handoff a Arquitectura (ADR 009).
