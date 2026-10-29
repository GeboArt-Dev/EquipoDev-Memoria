---
tags: [tete360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-10-29
estado: aprobado
aprobado_por: CEO
fecha_aprobacion: 2026-10-29
decisiones_ceo:
  sintaxis: "Comandos modulares directos (/revelacion, /estructura, /sistema, /planificacion, /implementacion, /resultados, /alineacion) y el macro-orquestador global unificado es /respira en lugar de /campaign"
  dependencias: "Bloqueo mandatorio si falta la etapa anterior, solicitando la ejecución previa o que la CEO comparta documentación en ese momento"
  diferenciacion_marketing: "Para marketing la etapa es estrictamente /revelacion; /diagnostico queda diferenciado"
  panel: "El panel en vivo adopta explícitamente el monitor de las 7 etapas R-E-S-P-I-R-A"
---

# Spec - Adaptar Skills a las Etapas de la Metodología Oficial RESPIRA®

Proyecto: [[TETE360]]

## 1. Objetivo
Resolver la rigidez operativa actual permitiendo la ejecución modular y granular de cada una de las 7 etapas de la metodología RESPIRA® como skills independientes o parametrizadas, garantizando que el equipo y la CEO puedan invocar, auditar y re-ejecutar etapas individuales sin perder la continuidad del estado en la memoria de Obsidian ni vulnerar las compuertas de gobernanza Nivel 3.

## 2. Historias de Usuario

### HU1: Invocación Modular de Etapas Individuales
Como **Operador o Líder de Departamento**,
quiero **invocar skills específicos para cada una de las etapas (R, E, S, P, I, R, A) de manera aislada**,
para **avanzar, iterar o auditar una fase concreta sin forzar la ejecución secuencial completa de una campaña**.

### HU2: Etapa R — Revelación (Diagnóstico y Madurez)
Como **AI COO / Consultor Estratégico**,
quiero **ejecutar la etapa de Revelación para auditar la madurez comercial, técnica y de tracking de un cliente**,
para **establecer la línea base empírica, identificar cuellos de botella y recomendar el plan de servicio adecuado**.

### HU3: Etapa E — Estructura (Narrativa, Branding y UX)
Como **Director Creativo / UX Designer**,
quiero **ejecutar la etapa de Estructura consolidando posicionamiento, propuesta de valor, guías de estilo y wireframes UX mobile-first**,
para **definir la narrativa comercial y la experiencia de usuario antes de cualquier desarrollo técnico**.

### HU4: Etapa S — Sistema (Arquitectura Híbrida y Tracking)
Como **Arquitecto de Soluciones / Ingeniero de Automatización**,
quiero **ejecutar la etapa de Sistema para diseñar el ADR Híbrido, contratos de API, esquemas de bases de datos, CAPI Server-Side con hashing SHA-256 y webhooks de CRM**,
para **blindar técnicamente la infraestructura antes de asignar recursos de implementación**.

### HU5: Etapa P — Planificación y Compuerta de Gobernanza Nivel 3
Como **CEO (Dueño)**,
quiero **que la etapa de Planificación genere un backlog unificado con cronograma y presupuesto, y detenga la ejecución en una compuerta estricta de aprobación Nivel 3**,
para **mantener el control estratégico y financiero antes de incurrir en costos de desarrollo o pauta**.

### HU6: Etapa I — Implementación y Doble Certificación QA
Como **Líder de Desarrollo y Marketing Performance**,
quiero **ejecutar la etapa de Implementación con producción paralela (código fullstack + creativos con variantes A/B) y doble certificación QA (técnica y políticas publicitarias en vivo)**,
para **asegurar que todo entregable cumpla con el 100% de los estándares de código y de cumplimiento publicitario antes del despliegue**.

### HU7: Etapa R — Resultados y Telemetría Dual
Como **Analista de Datos / Especialista DevOps**,
quiero **ejecutar la etapa de Resultados para correlacionar métricas de infraestructura (latencia p95, errores 5xx) con métricas comerciales (CAC, ROAS, conversión)**,
para **evaluar el impacto real de los sistemas técnicos sobre el rendimiento del negocio**.

### HU8: Etapa A — Alineación y Memoria de Aprendizaje
Como **AI COO / Estratega de Negocio**,
quiero **ejecutar la etapa de Alineación para registrar experimentos validados y desvíos corregidos en la memoria empresarial de Obsidian**,
para **cerrar el ciclo iterativo y capitalizar el conocimiento institucional para futuras iteraciones**.

### HU9: Coexistencia con Comandos Existentes (/campaign, /feature, /fix)
Como **Orquestador del Sistema**,
quiero **que las skills de etapas individuales se articulen de forma transparente con `/campaign`, `/feature` y `/fix`**,
para **evitar colisiones de comandos, estados inconsistentes en la bitácora o duplicación de responsabilidades**.

---

## 3. Criterios de Aceptación (Gherkin)

### Escenario 1: Ejecución independiente de Etapa R (Revelación)
- **Dado** que se invoca la etapa de Revelación para un cliente existente o nuevo,
- **Cuando** finaliza el procesamiento del diagnóstico,
- **Entonces** se debe generar o actualizar el archivo en `<vault>/Proyectos/<cliente>/Perfil-Cliente.md`,
- **Y** debe contener una evaluación en semáforo (Verde/Amarillo/Rojo) en al menos 4 ejes comerciales y 4 ejes técnicos,
- **Y** debe recomendar formalmente 1 de los 3 planes de servicio aplicables sin mutar archivos fuera de la cuenta.

### Escenario 2: Ejecución independiente de Etapa E (Estructura)
- **Dado** que existe un diagnóstico aprobado en la cuenta del cliente,
- **Cuando** se ejecuta la etapa de Estructura,
- **Entonces** se generan los entregables de branding (narrativa, tono de voz, pilares de contenido) y arquitectura UX (flujos y pantallas mobile-first),
- **Y** se persisten en `<vault>/Proyectos/<cliente>/Estructura/` y `docs/ux/` del repositorio si aplica,
- **Y** no se debe generar código funcional ni contratos de base de datos en esta etapa.

### Escenario 3: Ejecución de Etapa S (Sistema) y generación de ADR Híbrido
- **Dado** que los requerimientos de estructura y UX están definidos,
- **Cuando** se ejecuta la etapa de Sistema,
- **Entonces** se genera el documento `ADR - Arquitectura Híbrida` en `<vault>/Proyectos/<cliente>/Sistema/ADR-Hibrido.md`,
- **Y** el documento debe especificar: esquema de datos, endpoints/contratos, especificación de Meta/Google CAPI Server-Side con algoritmo SHA-256 para PII, y mapeo de eventos de webhook a CRM,
- **Y** debe quedar marcado con estado `propuesto` a la espera de la etapa de Planificación.

### Escenario 4: Bloqueo mandatorio en Compuerta Nivel 3 en Etapa P (Planificación)
- **Dado** que se ha completado el consolidado de backlog y estimación en la etapa de Planificación,
- **Cuando** el AI COO prepara el plan de entrega,
- **Entonces** la ejecución debe pausarse obligatoriamente emitiendo una alerta visual explícita en consola,
- **Y** debe registrarse una entrada en `<vault>/Proyectos/<cliente>/Pendientes.md` con categoría `Gobernanza Nivel 3 - CEO`,
- **Y** el sistema no debe permitir avanzar a la etapa de Implementación hasta que se registre la confirmación expresa de la CEO (`--auto-approve` o aprobación manual).

### Escenario 5: Doble certificación de QA en Etapa I (Implementación)
- **Dado** que el plan fue aprobado por la CEO y se completó la producción de piezas de marketing y código de software,
- **Cuando** se ejecuta el paso de validación en la etapa de Implementación,
- **Entonces** el `qa-engineer` debe verificar que la suite de tests de software pase con 100% de éxito,
- **Y** el `qa-director` debe validar en tiempo real el cumplimiento de políticas publicitarias oficiales contra Meta y Google Ads para cada creativo y copy,
- **Y** si al menos una validación falla, el entregable queda en estado `RECHAZADO` impidiendo el paso a despliegue o activación.

### Escenario 6: Telemetría Dual en Etapa R (Resultados)
- **Dado** que una campaña o funcionalidad se encuentra activa con datos de telemetría recopilados,
- **Cuando** se ejecuta la etapa de Resultados,
- **Entonces** se genera un reporte consolidado en `<vault>/Proyectos/<cliente>/Resultados/Reporte-Telemetria-Dual.md`,
- **Y** el reporte debe correlacionar obligatoriamente métricas técnicas (latencia p95 <= umbral definido, tasa de errores HTTP 5xx < 0.1%) con métricas de performance comercial (CAC, ROAS, tasa de conversión),
- **Y** debe resaltar discrepancias donde la degradación técnica impacte directamente la conversión.

### Escenario 7: Capitalización en Memoria en Etapa A (Alineación)
- **Dado** que se concluyó la evaluación de resultados de una iteración,
- **Cuando** se ejecuta la etapa de Alineación,
- **Entonces** se debe crear o actualizar una nota en `<vault>/Proyectos/<cliente>/Aprendizajes/` con frontmatter `tags: [<cliente>, aprendizaje]`,
- **Y** la nota debe documentar la hipótesis inicial, el resultado empírico numérico, el aprendizaje institucional y la decisión (iterar, escalar o descartar),
- **Y** queda estrictamente prohibido registrar suposiciones teóricas no respaldadas por métricas de la etapa de Resultados.

### Escenario 8: Invocación articulada y coexistencia de comandos
- **Dado** que el usuario requiere ejecutar una etapa particular,
- **Cuando** escribe el comando de etapa (ej. `/revelacion` o `/respira revelacion`),
- **Entonces** el comando lee el contexto actual del cliente en Obsidian sin reiniciar las etapas previas aprobadas,
- **Y** si se ejecuta `/campaign`, este orquesta la secuencia completa respetando las etapas ya completadas previamente (marcador de progreso ◌),
- **Y** los comandos `/feature` (desarrollo puro de software) y `/fix` (corrección rápida) continúan operando de forma autónoma sin exigir artefactos de marketing publicitario.

---

## 4. Prioridad MoSCoW

| Historia de Usuario | Prioridad | Justificación |
|---|---|---|
| HU1: Invocación Modular de Etapas | **Must Have** | Requisito fundamental para habilitar el desacoplamiento de la metodología. |
| HU2: Etapa R — Revelación (Diagnóstico) | **Must Have** | Puerta de entrada para evaluar clientes y fijar la línea base empírica. |
| HU4: Etapa S — Sistema (ADR Híbrido) | **Must Have** | Requisito crítico para definir contratos técnicos y tracking server-side. |
| HU5: Etapa P — Planificación y Compuerta Nivel 3 | **Must Have** | Salvaguarda obligatoria de gobernanza financiera y estratégica de la CEO. |
| HU6: Etapa I — Implementación y Doble QA | **Must Have** | Motor de entrega del equipo; garantiza calidad de código y políticas de pauta. |
| HU9: Coexistencia con /campaign, /feature y /fix | **Must Have** | Impide regresiones o incompatibilidades en el ecosistema de skills existente. |
| HU3: Etapa E — Estructura (Narrativa y UX) | **Should Have** | Necesaria para proyectos con interfaz y branding integral, modulable si ya existen activos. |
| HU7: Etapa R — Resultados (Telemetría Dual) | **Should Have** | Esencial para cerrar el ciclo cuantitativo tras activación en producción. |
| HU8: Etapa A — Alineación (Aprendizajes) | **Should Have** | Capitaliza el conocimiento institucional en la bóveda de Obsidian. |

---

## 5. Fuera de Alcance (Exclusiones de esta Iteración)
1. Modificación de la lógica interna de compilación de código de los frameworks cliente (Next.js, FastAPI, etc.).
2. Integración directa mediante APIs vivas a pasarelas de pago para cobro automático a clientes de la agencia.
3. Automatización de la compra de medios (pauta real en cuentas publicitarias de Meta/Google) sin confirmación humana previa.
4. Rediseño del core de Obsidian Local REST API o plugins externos no propietarios.
5. Reescritura completa del skill `/fix` (el flujo técnico directo de remediación rápida permanece inalterado).

---

## 6. Métricas de Éxito
1. **100% de cobertura de etapas**: Las 7 etapas de RESPIRA® deben contar con especificación operativa y capacidad de invocación individual o orquestada.
2. **0 violaciones de Gobernanza Nivel 3**: Ningún despliegue a producción o gasto económico en pauta publicitaria puede ejecutarse sin la autorización explícita de la CEO.
3. **100% de trazabilidad en Obsidian**: Cada etapa ejecutada de forma aislada debe generar o actualizar su correspondiente artefacto en la bóveda sin dejar estados huérfanos.
4. **0 conflictos entre comandos**: Invocaciones concurrentes o sucesivas de `/campaign`, `/feature`, `/fix` y las nuevas skills de etapa deben mantener la coherencia del estado del proyecto sin sobreescribir destructivamente datos previos.
5. **Reducción del 40% en tiempo de ciclo para iteraciones parciales**: La capacidad de re-ejecutar una sola etapa (ej. solo `/estructura` o solo `/resultados`) debe reducir el tiempo de iteración frente a re-ejecutar el pipeline completo.

---

## 7. Decisiones Aprobadas por la CEO (Dueño)

1. **Sintaxis de Invocación**:
   - Comandos directos modulares por etapa: `/revelacion`, `/estructura`, `/sistema`, `/planificacion`, `/implementacion`, `/resultados`, `/alineacion`.
   - El macro-orquestador del ciclo completo unificado es **/respira** (reemplazando `/campaign`).
2. **Manejo de Dependencias entre Etapas**:
   - Bloqueo mandatorio si falta la etapa anterior en Obsidian o si no hay documentación previa relacionada compartida por la CEO en ese momento.
3. **Diferenciación con `/diagnostico`**:
   - Para el equipo de marketing la etapa es explícitamente **/revelacion**. `/diagnostico` se preserva para diagnósticos de madurez preliminares (dev, 360).
4. **Visualización en Panel**:
   - El panel de campaña/operaciones adopta explícitamente el monitor de las 7 etapas R-E-S-P-I-R-A y el estado de gobernanza.

---

Spec lista para aprobación del dueño.

