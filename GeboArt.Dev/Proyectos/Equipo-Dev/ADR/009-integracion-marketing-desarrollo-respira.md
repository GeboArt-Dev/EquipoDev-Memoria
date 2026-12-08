---
tipo: adr
proyecto: "Equipo-Dev"
estado: aprobado
fecha: 2026-10-29
tags: [equipo-dev, adr, marketing, respira, gobernanza]
referencia: [[Proyectos/Equipo-Dev/Inicio]]
---

# ADR 009: Arquitectura del Motor Híbrido Unificado Marketing + Desarrollo de Software bajo Metodología RESPIRA®

- **Estado**: Aprobado por el Dueño (2026-10-29)
- **Fecha**: 2026-10-29 (Actualizado y Aprobado con directriz de despliegue por fases)
- **Organización**: GeboArt.Dev · Tête Creative Agency
- **Proyecto**: [[Proyectos/Equipo-Dev/Inicio]]
- **Decisión Clave**: Integración técnica y operacional de los 9 agentes de Marketing (Tête Team) y los 7 agentes de Desarrollo de Software (Equipo-Dev) bajo el marco metodológico rector **RESPIRA®**, gobernado por el **AI COO (`operations-director`)** como articulador central, con contratos formales de handoff en la bóveda de Obsidian (`D:\EquipoDev-Memoria`) y señalización persistente de compuertas Nivel 3 en `Pendientes.md`. La interacción con modelos IA opera de forma global y directa mediante las interfaces de terceros existentes en la fase actual de Obsidian, postergando la segregación estricta de API keys por cuenta (`~/.equipo-dev/accounts/<account_id>/credentials.json`) para la fase de desarrollo de la interfaz gráfica propietaria. En la fase actual en Obsidian **no se programa código backend ni frontend para la agencia**; los desarrolladores se activan exclusivamente para programar proyectos de software de clientes o para la futura plataforma web propietaria.

---

## 1. Contexto y Diagnóstico

### 1.1. Diagnóstico de la Operación Híbrida y Fases de Despliegue
[Seguro] La transición de Equipo-Dev hacia una Agencia Integral de Marketing y Desarrollo de Software expone una fricción estructural crítica: los flujos de ingeniería de software (gobernados por `/feature` con PO, UX, Arquitecto, Devs, QA y Reviewer) y los flujos de marketing estratégico y performance (gobernados por `/campaign` con Estrategia, Creatividad, Performance, CRM y QA Director) operaban como silos independientes.  
[Seguro] En proyectos híbridos (ej. plataformas eCommerce de alto rendimiento, embudos de conversión con checkout personalizado, arquitecturas headless y tracking CAPI server-side), la desconexión entre la narrativa publicitaria y la arquitectura de software provoca fallos recurrentes de atribución, degradación de Core Web Vitals por scripts descontrolados y retrabajo técnico.  
[Seguro] La operación actual de la agencia se fundamenta en la memoria persistente en Obsidian (`D:\EquipoDev-Memoria`) y el consumo directo de modelos IA a través de interfaces de terceros (Antigravity, extensiones de IDE, asistentes directos). Imponer en esta fase un middleware local de gestión de API keys o escribir código de software para la propia agencia generaría sobrecarga operativa innecesaria.  
[Probable] La estandarización de contratos de datos entre marketing e ingeniería, sumada al protocolo de handoffs formalizado en Markdown dentro de la memoria colectiva, eliminará las discrepancias de integración entre eventos de conversión y esquemas de backend sin alterar la fluidez de interacción con la IA.  
[Especulando] La unificación de ambos motores bajo una sola arquitectura metodológica reducirá los tiempos de ciclo de punta a punta (desde Revelación hasta Staging) en un 25% a 35% en los primeros tres meses de operación conjunta.

### 1.2. Cobertura de Historias de Usuario de la Spec Aprobada
El presente ADR formaliza las decisiones técnicas para materializar íntegramente las historias de usuario de [[integracion-marketing-desarrollo-respira]]:

- **US-01 (Ingesta y Diagnóstico en Revelación)**: Mecanismo de triage algorítmico del AI COO (`operations-director`) que clasifica la iniciativa en función del arquetipo (Híbrido, Pure-Software o Pure-Marketing), instanciando en paralelo a `strategy-consultant` y `product-owner` con contexto compartido.
- **US-02 (Diseño Conjunto en Sistema - ADR Híbrido)**: Protocolo de convergencia arquitectónica donde el `architect` consolida tanto los esquemas de bases de datos, endpoints y seguridad, como la matriz de eventos de conversión (Meta CAPI, Google Enhanced Conversions) y webhooks acordados con `automation-crm` y `performance-buyer`.
- **US-03 (Compuerta Nivel 3 en Planificación)**: Bloqueo estricto del avance hacia producción/pauta hasta que la CEO otorgue su aprobación formal, señalizada concurrentemente en la consola de ejecución y persistida en `Pendientes.md` de la bóveda.
- **US-04 (Implementación con Doble QA)**: Procedimiento sincrónico de certificación que exige aprobación técnica por `qa-engineer` (cobertura de tests $\ge 80\%$) y auditoría de políticas de pauta y tono de marca por `qa-director`.
- **US-05 (Telemetría Dual en Resultados)**: Esquema de ingesta y correlación analítica que cruza métricas de infraestructura (latencia p95, errores 5xx, Web Vitals) con indicadores de negocio (CAC, ROAS, CTR, CVR).
- **US-06 (Retroalimentación en Alineación)**: Formalización de aprendizajes empíricos validados clasificados mediante taxonomía epistémica (`[Seguro]`, `[Probable]`, `[Especulando]`) dentro de `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Aprendizajes\`.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura de **Motor Híbrido Orquestado bajo Metodología RESPIRA® con Memoria Compartida Desacoplada, Doble Compuerta de Calidad y Despliegue de Seguridad por Fases**:

```mermaid
flowchart TD
    CEO["CEO / Dueño de la Agencia\n(Compuerta Obligatoria Nivel 3)"] 
    COO["AI COO / Dirección de Operaciones\n(operations-director · Articulador Central)"]
    
    CEO <-->|Aprobación en Pendientes.md + Chat| COO

    subgraph RESPIRA [Marco Metodológico Rector RESPIRA®]
        direction TB
        F1["R — REVELACIÓN\nTriage Comercial-Técnico\n(strategy-consultant + product-owner)"]
        F2["E — ESTRUCTURA\nNarrativa, Copy & Tokens UX\n(creative-director + copywriter + ux-designer)"]
        F3["S — SISTEMA\nADR Híbrido: Software + Funnels\n(architect + automation-crm + performance-buyer)"]
        F4["P — PLANIFICACIÓN\nBacklog Integrado & Bloqueo N3\n(COO + CEO)"]
        F5["I — IMPLEMENTACIÓN\nDesarrollo Fullstack & Creativos\n(Activación de Devs solo para Proyectos de Clientes o GUI)"]
        F6["Q — DOBLE QA\nCódigo & Políticas Publicitarias\n(qa-engineer + qa-director)"]
        F7["R — RESULTADOS\nTelemetría Dual: p95 vs ROAS\n(data-analyst + backend-dev)"]
        F8["A — ALINEACIÓN\nCRO & Optimización Continua\n(strategy-consultant + architect)"]
        
        F1 --> F2 --> F3 --> F4 --> F5 --> F6 --> F7 --> F8
        F8 -.->|Retroalimentación| F3
        F8 -.->|Nuevas Hipótesis| F1
    end

    COO --> F1

    subgraph MemoriaVault ["Bóveda Colectiva D:\\EquipoDev-Memoria"]
        Handoffs["Handoffs/\n(Contratos inter-agentes tipados en Markdown)"]
        Pendientes["Pendientes.md\n(Registro de Bloqueos Nivel 3)"]
        SpecsDir["Specs/ & UX/\n(Requerimientos y Design Systems)"]
        ADRDir["ADR/\n(ADRs Híbridos y Técnicos)"]
        Aprendizajes["Aprendizajes/\n(Hipótesis Validadas [Seguro])"]
    end

    subgraph ModalidadIA ["Operación de IA por Fases"]
        FaseActual["FASE 1 (ACTUAL - OBSIDIAN):\nIA Global Directa desde Interfaces de Terceros\n(Antigravity, Extensiones IDE, Asistentes Directos)\nOperación Declarativa en Markdown · Cero Código Interno"]
        FaseFutura["FASE 2 (FUTURA - INTERFAZ GRÁFICA):\nDesarrollo de GUI Propietaria y Backend Dedicado\nAislamiento Estricto por Cuenta en Backend\n(~/.equipo-dev/accounts/<account_id>/credentials.json)"]
    end

    RESPIRA <--> MemoriaVault
    RESPIRA <--> FaseActual
    FaseActual -.->|Evolución futura| FaseFutura
```

### 2.1. Estrategia de Dos Fases para el Consumo de IA y Desarrollo de Software
1. **Fase 1 (Vigente — Estructura con Obsidian e Interfaces de Terceros)**:
   - [Seguro] El equipo opera utilizando los modelos de IA de forma global y directa desde el entorno y las interfaces de terceros ya configuradas (Antigravity, extensiones de IDE y asistentes directos).
   - [Seguro] **Cero Código Interno**: La adopción de RESPIRA® se formaliza puramente mediante conocimiento declarativo, estructuración de carpetas, notas de handoff y actualización de instrucciones de agentes (`src/agents/`, `src/skills/`). No se escribe software ni backend para la agencia en esta fase.
   - [Seguro] **Regla inquebrantable**: Cero secretos, tokens de acceso o claves privadas dentro de los documentos de `D:\EquipoDev-Memoria` o en repositorios Git.
2. **Fase 2 (Evolutiva — Desarrollo de Interfaz Gráfica Propietaria)**:
   - [Seguro] Cuando se desarrolle la plataforma web / GUI propietaria de la agencia, se convocará a `backend-dev` y `frontend-dev` para programar la aplicación, el servidor y la arquitectura de aislamiento estricto de API keys por cuenta/cliente (`~/.equipo-dev/accounts/<account_id>/credentials.json`), con medición granular de cuotas y facturación individual.

### 2.2. Matriz de Agentes y Roles en la Arquitectura Híbrida RESPIRA®

| Dominio | Agente | Nivel Base | Rol en la Operación Actual (Obsidian) | Activación en Código |
|---|---|---|---|---|
| **Gobernanza / Orquestación** | `operations-director` (AI COO) | Nivel 2 / 3 | Articulador general, triage de proyectos, control de compuertas Nivel 3 y consolidación de handoffs. | Coordinación del flujo global. |
| **Marketing (Estrategia)** | `strategy-consultant` | Nivel 1 / 2 | Revelación comercial, auditoría de competidores y formulación de hipótesis de negocio. | Redacción de estrategias y briefs. |
| **Marketing (Inteligencia)** | `data-analyst` | Nivel 1 / 2 | Modelado de CAC/ROAS/LTV, eventos de atribución y telemetría de conversión en Resultados. | Modelado de datos y análisis. |
| **Marketing (Creatividad)** | `creative-director` | Nivel 2 | Concepto visual, narrativa publicitaria y lineamientos de marca transferibles a UX. | Dirección creativa y narrativa. |
| **Marketing (Contenido)** | `copywriter` | Nivel 2 | Redacción persuasiva, llamadas a la acción (CTA) y variantes A/B obligatorias ($\ge 2$). | Redacción persuasiva en Markdown. |
| **Marketing (Performance)** | `performance-buyer` | Nivel 2 / 3 | Definición de eventos publicitarios (Meta CAPI, Google Ads, TikTok), audiencias y medios. | Configuración de pauta y eventos. |
| **Marketing (Automatización)** | `automation-crm` | Nivel 2 | Especificación de embudos (TOFU/MOFU/BOFU), secuencias de nutrición y webhooks con CRM. | Arquitectura de secuencias y funnels. |
| **Marketing (Cuentas)** | `account-lead` | Nivel 1 / 2 | Custodia de la memoria de la cuenta/cliente y gobernanza de entregables. | Gestión de expedientes en Obsidian. |
| **Marketing (Calidad)** | `qa-director` | Nivel 3 | Auditoría en vivo de políticas oficiales de pauta publicitaria (Meta, Google) y tono de marca. | Control normativo publicitario. |
| **Software (Producto)** | `product-owner` | Nivel 2 | Desglose de historias de usuario con criterios Gherkin y delimitación de alcance de clientes. | Especificación formal (Specs). |
| **Software (Diseño)** | `ux-designer` | Nivel 2 | Arquitectura de información, wireframes, diseño mobile-first y design tokens (`MASTER.md`). | Diseño de interfaces de clientes. |
| **Software (Arquitectura)** | `architect` | Nivel 2 / 3 | Diseño del ADR Híbrido, contratos de APIs, modelos de datos, seguridad y trade-offs técnicos. | Arquitectura técnica de clientes / GUI. |
| **Software (Backend)** | `backend-dev` | Nivel 2 | *Inactivo para operativa interna en Obsidian*. | **Solo se activa para programar software de clientes o futura GUI**. |
| **Software (Frontend)** | `frontend-dev` | Nivel 2 | *Inactivo para operativa interna en Obsidian*. | **Solo se activa para programar interfaces de clientes o futura GUI**. |
| **Software (Calidad)** | `qa-engineer` | Nivel 2 | *Inactivo para operativa interna en Obsidian*. | **Solo se activa para probar software de clientes o futura GUI**. |
| **Software (Auditoría)** | `code-reviewer` | Nivel 3 (Solo lectura) | *Inactivo para operativa interna en Obsidian*. | **Solo se activa para auditar código de clientes o futura GUI**. |

---

## 3. Alternativas Descartadas

### 3.1. Alternativa 1: Orquestadores Monolíticos y Separados (Pilas Aisladas)
- **Descripción**: Mantener `/campaign` para Tête Team y `/feature` para Equipo-Dev de forma totalmente desvinculada, interactuando únicamente a través del chat del usuario o de carpetas `docs/` inconexas.
- **Justificación técnica del descarte**:  
  [Seguro] Genera colisiones directas de sincronización. Por ejemplo, marketing puede configurar eventos de Meta CAPI asumiendo un payload JSON específico mientras ingeniería implementa un contrato incompatible en proyectos de clientes.  
  [Seguro] Duplica el esfuerzo de auditoría y provoca que los cambios en el frontend de clientes destruyan involuntariamente los píxeles o scripts de analítica sin que QA de software lo detecte.

### 3.2. Alternativa 2: Invocar a Backend-Dev y Frontend-Dev para Construir Software Interno en la Fase Obsidian
- **Descripción**: Asignar a los desarrolladores la creación de scripts locales, servidores de backend o componentes de interfaz para la gestión interna de la agencia mientras operamos en Obsidian.
- **Justificación técnica del descarte**:  
  [Seguro] Sobreingeniería y gasto innecesario de recursos. La infraestructura actual opera plenamente sobre la bóveda de Obsidian y el uso directo de herramientas IA existentes.  
  [Seguro] La programación de software por parte de `backend-dev` y `frontend-dev` solo tiene sentido cuando se construye un entregable de código para un cliente comercial o cuando se desarrolle la plataforma web/GUI propia de la agencia.

### 3.3. Alternativa 3: Bus de Mensajes Distribuido Externo (Redis/RabbitMQ) y WebSockets
- **Descripción**: Montar un middleware con brokers de mensajería y bases de datos SQL externas para coordinar los agentes en tiempo real.
- **Justificación técnica del descarte**:  
  [Seguro] Introduce sobreingeniería innecesaria y dependencia de servicios daemon locales que complican la portabilidad entre entornos de desarrollo.  
  [Probable] El modelo declarativo basado en el sistema de archivos de Obsidian (`D:\EquipoDev-Memoria`) provee persistencia duradera, trazabilidad git, inspección humana inmediata y recuperación ante fallos sin coste operativo adicional.

---

## 4. Contratos de Datos y Protocolo de Handoffs

### 4.1. Esquema de Notas de Handoff en `Handoffs/`
Toda comunicación inter-etapas e inter-equipos debe formalizarse en un archivo Markdown estructurado ubicado en:
`D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Handoffs\Handoff-<etapa>-<origen>-a-<destino>.md`

```yaml
---
tipo: handoff
proyecto: "<proyecto>"
account_id: "<id-cuenta>"
etapa_respira: "Estructura" # Revelacion | Estructura | Sistema | Planificacion | Implementacion | DobleQA | Resultados | Alineacion
origen: "creative-director"
destino: "ux-designer"
fecha: 2026-10-29T10:00:00Z
estado: "emitido" # emitido | aceptado | observado | bloqueado
referencia_previa: "[[Spec - integracion-marketing-desarrollo-respira]]"
tags: [handoff, respira, estructura]
---
```

#### Estructura Interna del Archivo de Handoff
1. **Resumen Ejecutivo**: Propósito y contexto de la transferencia en $\le 5$ líneas.
2. **Entradas Validadas**: Lista explícita de artefactos previos consumidos con sus enlaces en la bóveda.
3. **Especificación Técnica de Salidas**:
   - Para transferencias Creatividad $\to$ UX: Diccionario de Design Tokens, Paleta de Colores, Tipografías, Key Visuals y Copys con variantes A/B.
   - Para transferencias Marketing $\to$ Arquitectura: Esquema formal de eventos de conversión y especificación de webhooks en formato JSON Schema.
4. **Guardrails y Restricciones Normativas**: Políticas de marca aplicadas y restricciones de rendimiento (ej. presupuesto máximo de JS de terceros $\le 50$ KB).
5. **Checkpoints de Aceptación por el Destinatario**: Checkboxes obligatorios que el receptor debe verificar antes de mutar el estado a `aceptado`.

```json
// Ejemplo de Contrato de Evento incluido en Handoff de Sistema (Marketing -> Arquitectura)
{
  "$schema": "https://json-schema.org/draft/2020-12/schema",
  "title": "ConversionEventPayload",
  "type": "object",
  "required": ["event_name", "event_time", "event_id", "user_data", "custom_data"],
  "properties": {
    "event_name": { "type": "string", "enum": ["PageView", "Lead", "InitiateCheckout", "Purchase"] },
    "event_time": { "type": "integer", "description": "Timestamp Unix en segundos" },
    "event_id": { "type": "string", "description": "UUID único para deduplicación Browser vs Server" },
    "user_data": {
      "type": "object",
      "required": ["client_ip_address", "client_user_agent"],
      "properties": {
        "em": { "type": "string", "pattern": "^[a-f0-9]{64}$", "description": "Email hasheado SHA-256 en minúsculas" },
        "ph": { "type": "string", "pattern": "^[a-f0-9]{64}$", "description": "Teléfono hasheado SHA-256 formato E.164" },
        "client_ip_address": { "type": "string" },
        "client_user_agent": { "type": "string" }
      }
    },
    "custom_data": {
      "type": "object",
      "properties": {
        "currency": { "type": "string", "minLength": 3, "maxLength": 3 },
        "value": { "type": "number", "minimum": 0 }
      }
    }
  }
}
```

### 4.2. Esquema del ADR Híbrido en la Etapa "Sistema"
El ADR generado en la fase Sistema para proyectos de software integra la dimensión tecnológica y comercial:

1. **Contexto Híbrido**: Objetivos de conversión del negocio, volumen transaccional proyectado y restricciones técnicas.
2. **Arquitectura de Software**:
   - Stack tecnológico seleccionado (Frontend, Backend, Base de Datos, Runtime).
   - Contratos de API REST/GraphQL y endpoints de recepción de eventos.
   - Modelo de datos relacional/NoSQL y migraciones requeridas.
3. **Arquitectura de Conversión y Funnel**:
   - Topología del embudo TOFU / MOFU / BOFU.
   - Protocolo de deduplicación de eventos (`event_id` compartido entre pixel del navegador y Server-Side CAPI).
   - Puntos de integración con CRM (Webhooks transaccionales y secuencias automatizadas).
4. **Matriz de Compensación Técnica-Comercial (Trade-Offs)**:
   - Evaluación del impacto de herramientas analíticas de terceros sobre Core Web Vitals.
   - Resolución técnica obligatoria: Despliegue preferente de analítica Server-Side (Google Tag Manager Server-Side o microservicio proxy propio en backend) para mantener LCP $< 1.5$s y CLS $< 0.1$.
5. **Seguridad y Cumplimiento Normativo (RGPD/LOPD)**: Hashing irreversible de identificadores y consentimiento de cookies.

### 4.3. Doble Telemetría en "Resultados" (Analítica Dual)
Al concluir la ventana de medición en producción (típicamente 14 días tras el despliegue), el `data-analyst` y el equipo compilan el reporte consolidado en:
`D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Resultados\Telemetria-Dual-<periodo>.md`

```markdown
# Tablero de Telemetría Dual — <Proyecto> (<Periodo>)

## 1. Métricas Técnicas de Infraestructura y Rendimiento
| Métrica Técnica | Medición Observada | Umbral SLA / Aceptación | Estado |
|---|---|---|---|
| Latencia de Endpoints (p95) | 142 ms | $\le 250$ ms | ✔ Óptimo |
| Tasa de Error HTTP (5xx) | 0.02% | $\le 0.10\%$ | ✔ Óptimo |
| Core Web Vitals — LCP | 1.18 s | $\le 2.50$ s | ✔ Bueno |
| Core Web Vitals — INP | 64 ms | $\le 200$ ms | ✔ Bueno |
| Core Web Vitals — CLS | 0.04 | $\le 0.10$ | ✔ Bueno |
| Latencia de Despacho Webhook CAPI | 310 ms | $\le 1000$ ms | ✔ Óptimo |

## 2. Métricas Comerciales y de Conversión Publicitaria
| Métrica de Negocio | Medición Observada | Meta de Campaña | Desviación |
|---|---|---|---|
| Costo por Adquisición (CAC) | $18.40 USD | $\le $22.00 USD | -16.3% (Favorable) |
| Retorno del Gasto Publicitario (ROAS)| 3.85x | $\ge 3.00$x | +28.3% (Favorable) |
| Tasa de Conversión Landing (CVR) | 4.62% | $\ge 3.50\%$ | +32.0% (Favorable) |
| Event Match Quality (Meta CAPI EMQ) | 8.6 / 10 | $\ge 7.5 / 10$ | ✔ Excelente |
| Tasa de Entrega Email CRM | 99.1% | $\ge 98.0\%$ | ✔ Óptimo |

## 3. Matriz de Correlación Cruzada (Causa Técnica <-> Efecto Negocio)
- **Hallazgo 1**: La reducción de LCP de 2.1s a 1.18s mediante compresión WebP y server-side rendering elevó la conversión en dispositivos móviles un 14.2%.
- **Hallazgo 2**: La implementación del `event_id` server-side mitigó la pérdida de atribución por ad-blockers, incrementando el ROAS registrado en un 22% frente a la medición exclusiva client-side.
```

### 4.4. Mecanismo de Señalización en `Pendientes.md` de la Bóveda
[Seguro] Para materializar la decisión del dueño sobre el canal dual de notificación de Compuertas Nivel 3, todo bloqueo operativo se registra de forma persistente en `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Pendientes.md` y emite simultáneamente un bloque de alerta en consola/chat.

#### Formato de Señalización en `Pendientes.md`
```markdown
### ⏸️ [BLOQUEO-NIVEL-3] [BLK-20261029-01] — <Proyecto> (<Cuenta>)
- **Etapa RESPIRA**: P — Planificación
- **Solicitado por**: `operations-director` (AI COO)
- **Tipo de Acción**: Aprobación de Plan Operativo Integrado y Asignación Presupuestaria
- **Documentos de Soporte**:
  - [[ADR 009 - integracion-marketing-desarrollo-respira]]
  - [[Plan-Operativo-Lanzamiento-Hibrido]]
- **Compromiso Presupuestario**: $1,500 USD en inversión de pauta publicitaria + $180 USD/mes herramientas SaaS.
- **Timestamp de Bloqueo**: 2026-10-29T11:30:00Z
- **Estado Actual**: `ESPERANDO_APROBACION_CEO`
- [ ] **CONFIRMACIÓN FORMAL DE LA CEO**: (Marcar con 'X' y registrar fecha para desbloquear ejecución de Nivel 4)
```

#### Alerta Dual en Consola / Chat del Orquestador
```text
================================================================================
⏸️ COMPUERTA DE GOBERNANZA NIVEL 3 ACTIVA — ESPERANDO DECISIÓN DE LA CEO
================================================================================
Proyecto: <Proyecto> | Cuenta: <Cuenta> | Etapa: PLANIFICACIÓN
Bloqueo ID: BLK-20261029-01
Motivo: Aprobación requerida de Plan Operativo y Presupuesto antes de Implementación.
Registro persistido en: D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Pendientes.md

Acción requerida: Responde "APROBADO" en este chat o actualiza el checkbox en Pendientes.md.
================================================================================
```

---

## 5. Seguridad y Gestión de Secretos

### 5.1. Esquema de Operación de Secretos y Modelos IA por Fases

#### 5.1.1. Fase 1 (Vigente — Estructura con Obsidian e Interfaces de Terceros)
[Seguro] En la fase actual, la IA se consume directamente a través de las interfaces y asistentes de terceros configurados (Antigravity, extensiones de IDE, interfaces de chat).  
- **Cero Middleware Local de Claves**: No se requiere crear ni administrar perfiles locales `credentials.json` en esta fase.
- **Cero Secretos en Memoria ni Git**: Permanece estrictamente prohibido incluir API keys, tokens de acceso o variables de entorno en la bóveda `D:\EquipoDev-Memoria` o en repositorios de código.

#### 5.1.2. Fase 2 (Evolutiva — Interfaz Gráfica Propietaria)
[Seguro] La segregación estricta por cuenta/cliente se activará formalmente cuando comience el desarrollo de la interfaz gráfica y plataforma web propia de la agencia:
- **Almacén Seguro Multitenant**: `~/.equipo-dev/accounts/<account_id>/credentials.json` o servicio de bóveda de secretos en backend.
- **Aislamiento de Cuotas y Costes**: Despacho de peticiones a OpenAI, Anthropic, Google Vertex y Meta Graph API con credenciales aisladas por cuenta para facturación transparente e individualizada.

### 5.2. Filtro Pre-Escritura Automático en Obsidian
[Seguro] Antes de persistir cualquier archivo en `D:\EquipoDev-Memoria`, los scripts y el orquestador validan el contenido contra expresiones regulares de seguridad que impiden el depósito de:
- Tokens OpenAI: `sk-[a-zA-Z0-9]{32,}` o `sk-proj-[a-zA-Z0-9_-]{50,}`
- Tokens Anthropic: `sk-ant-[a-zA-Z0-9_-]{40,}`
- Tokens Meta Graph API: `EAA[a-zA-Z0-9]{50,}`
- Cabeceras de autenticación: `Bearer\s+[a-zA-Z0-9_.-]{20,}`
- Claves Privadas: `-----BEGIN [A-Z ]+ PRIVATE KEY-----`

### 5.3. Privacidad de Datos y Cumplimiento Normativo (RGPD / CAPI)
- Todo dato de identificación personal (PII) recopilado para atribución publicitaria (email, teléfono, dirección) se somete a normalización y hashing unidireccional SHA-256 en memoria antes de ser transmitido a las APIs externas.
- Queda prohibido registrar PII real en los artefactos de la bóveda de Obsidian o en los logs de tests.

---

## 6. Plan de Implementación y Activación de Roles por Fases

[Seguro] Se aclara y delimita el alcance de activación de los desarrolladores (`backend-dev` y `frontend-dev`): en la fase operativa actual basada en Obsidian e interfaces de terceros, **no se programa código de aplicación interna para la agencia**, puesto que la integración metodológica RESPIRA® se sostiene mediante directrices declarativas en Markdown y configuración de prompts/skills.

### 6.1. Fase Actual (Operación en Obsidian — Cero Código Interno de Agencia)
La operación actual se materializa puramente mediante conocimiento estructurado, gobernanza y plantillas:
- **Configuración Declarativa de Memoria**: Creación de las plantillas de Handoff tipadas en `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\<proyecto>\Handoffs\`.
- **Alineación de Prompts e Instrucciones**: Actualización de las directrices metodológicas en `src/agents/` y `src/skills/` (`campaign`, `feature`, `reglas-marketing`, `reglas-equipo`) para seguir las 7 etapas de RESPIRA® y el canal dual de señalización en `Pendientes.md`.
- **Intervención de Roles**: Participan el `operations-director` (AI COO), `product-owner`, `strategy-consultant` y `architect`. **No se invoca a `backend-dev` ni `frontend-dev` para tareas internas de la agencia**.

### 6.2. Activación de Desarrolladores en Proyectos de Software para Clientes (Flujo Operativo RESPIRA®)
`backend-dev` y `frontend-dev` se activan exclusivamente bajo el ciclo de vida de proyectos contratados por clientes:
- **Etapa I — Implementación**: Cuando una iniciativa de un cliente (ej. eCommerce, plataforma de reservas, portal transaccional) supera la etapa Sistema (ADR Híbrido) y Planificación (Aprobación CEO Nivel 3), se convocan los desarrolladores para construir el código de producción del cliente, sus endpoints y sus interfaces.
- **Etapa Q — Doble QA**: `qa-engineer` valida la cobertura de tests del cliente junto a `qa-director`.

### 6.3. Activación de Desarrolladores para la Plataforma / GUI Propietaria (Fase Futura)
Cuando el Dueño determine iniciar formalmente el desarrollo de la interfaz gráfica web propietaria de Equipo-Dev / Tête Creative Agency:
- `backend-dev`: Programación del backend de la plataforma, API multitenant, y gestor de credenciales aisladas por cuenta (`AccountCredentialManager`).
- `frontend-dev`: Construcción de la interfaz web responsiva, dashboard interactivo de gobernanza y visualización de telemetría dual.

---

## 7. Riesgos y Consecuencias Técnicas

### 7.1. Riesgos y Mitigaciones
| Riesgo Técnico Identificado | Nivel de Severidad | Probabilidad | Estrategia de Mitigación |
|---|---|---|---|
| **Cuello de botella por latencia en Compuerta Nivel 3** (el equipo queda ocioso esperando confirmación del Dueño). | Alta | Alta | [Probable] Notificación dual inmediata (consola en vivo + `Pendientes.md`). Soporte de flags de bypass controlados (`--no-pause` / `--auto-approve`) exclusivos para entornos de desarrollo autorizados. |
| **Degradación de rendimiento web por scripts de marketing en clientes** (pérdida de Core Web Vitals por píxeles client-side). | Alta | Media | [Seguro] Política de arquitectura obligatoria en el ADR Híbrido: toda analítica de alto volumen debe canalizarse mediante CAPI Server-Side con deduplicación por `event_id`. |
| **Filtro accidental de secretos en Obsidian** durante la interacción directa con IAs en la fase actual. | Alta | Baja | [Seguro] Interceptor regex pre-escritura obligatorio antes de mutar cualquier archivo en la bóveda. |
| **Obsolescencia de APIs publicitarias externas** (roturas por cambios en esquemas de Meta Graph API o Google Ads). | Media | Media | [Seguro] Pruebas de integración automatizadas y auditoría en vivo por `qa-director` contrastando la documentación oficial antes de activar campañas. |

### 7.2. Consecuencias Técnicas
- **Consecuencias Positivas**:
  - Cero fricción operativa en la fase actual: el equipo continúa utilizando la IA global y directamente desde las interfaces existentes sin sobrecargas administrativas ni desarrollo innecesario de código.
  - Asignación precisa de recursos: los desarrolladores de software se preservan exclusivamente para proyectos facturables de clientes o para la construcción formal de la futura GUI.
  - Gobernanza estricta sin bloqueos ciegos: trazabilidad completa en `Pendientes.md` de Obsidian.
- **Consecuencias Negativas**:
  - En la fase actual, la atribución de costes de tokens a clientes específicos depende del reporte de las plataformas externas y no de un corte por clave local.

---

## 8. Verificación y Definición de Terminado (DoD)
Para dar por consolidada la presente decisión arquitectónica:
1. Existencia y validación sintáctica de `ADR 009` en la bóveda `D:\EquipoDev-Memoria`.
2. Alineación de las directrices de los agentes y skills con las 7 fases de RESPIRA®.
3. Cero código generado en el repositorio para la operativa interna actual en Obsidian.

ADR formalmente aprobado por el dueño el 2026-10-29. Arquitectura adoptada como norma operativa oficial.
