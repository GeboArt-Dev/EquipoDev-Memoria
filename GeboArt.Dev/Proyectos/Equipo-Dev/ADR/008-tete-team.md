---
tipo: adr
proyecto: "Equipo-Dev"
estado: implementado
fecha: 2026-10-28
tags: [equipo-dev, adr, tete-team]
adaptado: 2026-10-28
---

# ADR 008: Arquitectura de Tête Team - Sistema de IA bajo Metodología Operativa TÊTE 360°

- **Estado**: Implementado
- **Fecha**: 2026-10-28
- **Organización**: Tete Creative Agency / GeboArt.Dev
- **Decisión Clave**: Implementación de un motor de subagentes y skills coordinado bajo la **Metodología Operativa TÊTE 360°**, integrando **7 Departamentos de Agencia**, **3 Tipos de Memoria Empresarial en Obsidian** y **5 Niveles de Autonomía Gobernados** mediante el comando `/campaign`.

---

## 1. Contexto y Diagnóstico

[Seguro] Tete Creative Agency requiere un equipo de marketing digital y performance que opere de forma 360° sin respuestas fragmentadas. En el modelo tradicional con agentes de IA, el riesgo recurrente es la disconexión: cuatro agentes entregan cuatro recomendaciones incompatibles o comienzan desde cero desconociendo la historia de la cuenta.

[Seguro] La metodología propietaria **TÊTE 360°** estructura el trabajo de la agencia desde la inteligencia estratégica hasta la mejora continua en 6 etapas:
1. **DESCUBRIR** (Diagnóstico)
2. **DISEÑAR** (Estrategia)
3. **PRODUCIR** (Creatividad)
4. **ACTIVAR** (Implementación)
5. **MEDIR** (Inteligencia)
6. **EVOLUCIONAR** (Optimización y Mejora Continua)

[Seguro] La documentación y memoria empresarial viven en la bóveda colectiva `D:\EquipoDev-Memoria`, desacoplada del repositorio de código.

---

## 2. Decisión

Se adopta una arquitectura de **Motor de Inteligencia Multi-Agente con Memoria Empresarial Tridimensional y Gobernanza Escalonada**:

```mermaid
flowchart TD
    CEO["CEO / Dueño de la Agencia\n(Control y Aprobaciones Nivel 3)"] --> Ops["Dirección de Operaciones\n(operations-director / Orquestador)"]
    
    subgraph Memoria["Bóveda Colectiva D:\\EquipoDev-Memoria"]
        MInst["Memoria Institucional\n(Metodología, plantillas, estándares Tête)"]
        MCuenta["Memoria por Cuenta\n(Branding, productos, historial cliente)"]
        MAprend["Memoria de Aprendizaje\n(Hipótesis validadas, benchmarks, no-supuestos)"]
    end

    Ops --> Memoria

    subgraph Departamentos["7 Departamentos de Tête Creative Agency"]
        D1["Estrategia y Consultoría\n(strategy-consultant)"]
        D2["Inteligencia y Analítica\n(data-analyst)"]
        D3["Creatividad y Contenido\n(creative-director & copywriter)"]
        D4["Performance y Conversión\n(performance-buyer)"]
        D5["Tecnología y Automatización\n(automation-crm)"]
        D6["Gestión de Cuentas\n(account-lead)"]
        D7["Control de Calidad y Políticas\n(qa-director)"]
    end

    Ops <--> Departamentos
    Departamentos <--> Memoria
    Ops --> Propuesta["Propuesta Consolidada Unificada\n(Diagnóstico + Acciones + Métricas)"]
```

---

## 3. Especificación Técnica de los Componentes

### 3.1. Subagentes en `src/agents/` (9 roles especializados)
1. `operations-director.md` (`pro`): Dirección de Operaciones y Orquestador de propuesta unificada.
2. `strategy-consultant.md` (`pro`): Diagnósticos de negocio, propuesta de valor y roadmap.
3. `data-analyst.md` (`pro`): CAC/ROAS/LTV, eventos de atribución y selección adaptativa de CRM.
4. `creative-director.md` (`pro`): Concepto narrativo (Big Idea) y guías de dirección de arte.
5. `copywriter.md` (`balanced`): Textos persuasivos y $\ge 2$ variantes A/B obligatorias.
6. `performance-buyer.md` (`balanced`): Pauta publicitaria (Meta, Google, TikTok, LinkedIn Ads), segmentación y tracking.
7. `automation-crm.md` (`balanced`): Arquitectura de embudos (TOFU/MOFU/BOFU) y secuencias de email.
8. `account-lead.md` (`balanced`): Gestión de cuentas y gobierno de la memoria de clientes.
9. `qa-director.md` (`pro`): Auditoría en vivo de políticas publicitarias oficiales, tono y variantes A/B.

### 3.2. Skills Especializadas en `src/skills/`
1. `campaign`: Orquestador de la metodología TÊTE 360° con compuertas Nivel 3.
2. `campaign-panel`: Live Dashboard con las 6 etapas del ciclo continuo.
3. `campaign-reset`: Limpieza y reinicio seguro de campañas sin alterar la memoria colectiva.
4. `reglas-marketing`: Reglas de gobernanza, los 5 niveles de autonomía y calidad.

---

## 4. Gobernanza y Niveles de Autonomía en Código
- **Nivel 1 (Consultivo)**: Solo lectura / Auditoría. Se ejecuta automáticamente.
- **Nivel 2 (Asistido)**: Generación de borradores. Se ejecuta automáticamente y se presenta a la CEO.
- **Nivel 3 (Supervisado)**: Activación de pauta, cambios sensibles de marca o presupuesto. **Bloqueo estricto hasta confirmación de la CEO**.
- **Nivel 4 (Delegado)**: Tareas rutinarias autorizadas (ej. tagging de leads). Se ejecuta automáticamente.
- **Nivel 5 (Proactivo)**: Monitoreo y detección de anomalías. Alerta a la CEO proponiendo iniciativas sin ejecución unilateral.

---

## 5. Verificación
- 57/57 tests en verde en la suite de pruebas automatizadas (`node --test --test-concurrency=1`).
- Compilador multiplataforma verificado y sincronizado con el entorno local de Antigravity.

