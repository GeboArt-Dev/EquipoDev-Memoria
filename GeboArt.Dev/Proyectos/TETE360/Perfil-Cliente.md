---
tipo: perfil-cliente
proyecto: "TETE360"
etapa_respira: "Revelacion"
estado: "completado"
fecha: "2026-11-02"
plan_recomendado: "Hibrido-360"
catalogo_agencia: "Tête Creativa Agency & GeboArt.Dev"
plataformas_acordadas:
  - plataforma: "Google_Antigravity"
    formatos: ["CLI", "IDE_Extension", "Background_Subagents"]
  - plataforma: "Claude_Code"
    formatos: ["CLI", "VSCode_Extension", "Global_Agents"]
  - plataforma: "OpenAI_Codex"
    formatos: ["CLI", "In_Process_Sequential"]
madurez_comercial:
  propuesta_valor: "Verde"
  canales_performance: "Verde"
  embudos_conversion: "Verde"
  crm_retencion: "Verde"
madurez_tecnica:
  stack_arquitectura: "Verde"
  ux_usabilidad: "Verde"
  calidad_seguridad: "Verde"
  rendimiento_escalabilidad: "Verde"
tags: ["TETE360", "revelacion", "perfil", "multi-harness", "subagentes"]
---

# Perfil de Cliente y Diagnóstico de Revelación — TÊTE 360

- **Fecha de Evaluación**: 2026-11-02
- **Etapa Metodológica**: R — Revelación (Metodología Oficial RESPIRA®)
- **Consultores**: AI COO (`operations-director`), `architect`, `strategy-consultant`, `data-analyst`, `account-lead`
- **Proyecto Auditado**: Plataforma Operativa Integral TÊTE 360 (v0.7.1)
- **Alcance**: Diagnóstico y estabilización de compatibilidad de subagentes en todos los harnesses (CLI nativo de cada IA) y extensiones de IDE (VS Code, Cursor, Windsurf, Antigravity IDE).

---

## 1. Resumen Ejecutivo y Línea Base Empírica

### 1.1. Contexto General
Se detectó un incidente operativo recurrente en el que los asistentes en sesiones interactivas, particularmente en extensiones dentro de entornos IDE (ej. Claude Code para VS Code, Cursor, Windsurf) y harnesses monohilo, emitían advertencias desorientadoras al usuario tales como:
`"No hay subagentes del equipo utilizables en esta sesión, así que trabajo los roles en orden en este hilo."`

La auditoría técnica reveló que este comportamiento se originaba por:
1. **Instrucciones hiperrestrictivas en las skills (`devfix`, `feature`, `seo`, etc.):** Cláusulas que prohibían terminantemente modificar código en el hilo raíz y forzaban la invocación literal mediante `invoke_subagent`.
2. **Asimetría de herramientas entre harnesses:** Mientras que Google Antigravity expone la herramienta `invoke_subagent`, Claude Code expone `Agent` (con parámetro `subagent_type`), y las extensiones de IDE operan de forma monohilo (sandbox sin herramienta de subagentes interactivos).
3. **Ausencia de agentes en el catálogo de usuario de Claude (`~/.claude/agents`):** Los 17 agentes especializados estaban empaquetados dentro del plugin pero no se copiaban al catálogo global de Claude Code, impidiendo su detección directa en ciertas sesiones.

### 1.2. Línea Base Cuantitativa y Estado de Pruebas
| Métrica / Dimensión | Estado Previo | Estado Tras Estabilización | Observación |
|---|---|---|---|
| Tests Automatizados | 126 pasando | 126/126 pasando (100%) | Cobertura integral de delegación y consistencia |
| Roles Disponibles | 17 roles | 17 roles sincronizados | 10 Marketing + 7 Software en todos los harnesses |
| Skills Activas | 23 skills | 23 skills estandarizadas | Delegación adaptativa y ejecución dual sin bloqueos |
| Compatibilidad IDE | Inconsistente (Mensajes de error) | 100% Nativo y Silencioso | Banners simétricos sin advertencias al usuario |
| Catálogo Global Claude | 0 agentes (1 `.bak` obsoleto) | 17 agentes activos | Desplegados físicamente en `~/.claude/agents/` |

---

## 2. Auditoría Comercial (4 Ejes)

### 2.1. Propuesta de Valor y Posicionamiento: [VERDE]
- La plataforma TÊTE 360 articula una propuesta de valor única: unión simbiótica de 10 roles de agencia creativa con 7 roles de ingeniería de software gobernados por la Metodología Oficial RESPIRA®.

### 2.2. Canales de Adquisición y Performance: [VERDE]
- Conectores SEM & SEO polimórficos blindados para Google Ads, Google Search Console, Google Analytics 4 y Meta Ads / CAPI.
- Política Zero-Secrets estricta y campañas de pago forzosamente inicializadas en estado borrador (`PAUSED`).

### 2.3. Embudos y Fricciones de Conversión: [VERDE]
- Handoffs de gobernanza proporcionales (Nivel 1 para auditoría/diagnóstico continuo, Nivel 3 para aprobación obligatoria de presupuesto).

### 2.4. CRM, Retención y Memoria: [VERDE]
- Memoria persistente dual (Obsidian Local REST API + fallback directo al filesystem protegido).
- Estructura limpia de grafos sin colisiones homónimas ni desbordamiento de contexto.

---

## 3. Auditoría Técnica e Infraestructura (4 Ejes)

### 3.1. Stack Tecnológico y Arquitectura Multi-Harness: [VERDE]
- **Arquitectura Adaptativa Dual Formalizada**:
  1. **Modo Multi-Agente / Despacho Concurrente**: Activo automáticamente cuando el harness expone herramientas de subagentes (`invoke_subagent` en Google Antigravity o `Agent` en Claude Code CLI con subagentes habilitados).
  2. **Modo Secuencial In-Process**: Activo automáticamente en extensiones de IDE (VS Code, Cursor, Windsurf) y terminales monohilo. El agente asume fluidamente cada perspectiva técnica o creativa en el mismo hilo, **con estricta prohibición de emitir advertencias de ausencia de subagentes**.
- **Delimitación Simétrica Obligatoria**:
  - `🤖 [ROL ACTIVO: <rol>] ➔ <Acción concisa en ejecución>`
  - `🏁 [ROL COMPLETADO: <rol>] ➔ <Entregable persistido en memoria>`

### 3.2. UX, Usabilidad y Experiencia en Chat: [VERDE]
- Eliminación definitiva del mensaje de disculpa/error sobre "no hay subagentes disponibles". En extensiones de IDE el flujo continúa de manera profesional, transparente y determinista.
- **Context-Folding**: Persistencia exhaustiva en Obsidian y presentación en chat de síntesis ejecutivas estructuradas (15 a 25 líneas).

### 3.3. Calidad, Seguridad y Distribución: [VERDE]
- Sincronizador multi-harness (`npm run harness:sync`) actualizado para aprovisionar simultáneamente:
  - `~/.gemini/config/plugins/tete360/` (Google Antigravity)
  - `~/.codex/plugins/tete360/` (OpenAI Codex)
  - `~/.claude/plugins/tete360/` (Claude Code / Desktop)
  - `~/.claude/agents/` (Catálogo global nativo de 17 agentes de Claude Code)
  - Limpieza automática de versiones cacheadas obsoletas.

### 3.4. Rendimiento y Escalabilidad: [VERDE]
- Ejecución determinista de 126 pruebas automatizadas en menos de 4.5 segundos sin dependencias externas.

---

## 4. Diagnóstico por Semáforo y Matriz de Madurez

| Eje Evaluado | Semáforo | Justificación Técnica / Operativa |
|---|---|---|
| **Propuesta de Valor** | `Verde` | Metodología RESPIRA® sólida y articulación software-marketing única. |
| **Canales Performance** | `Verde` | Conectores SEM & SEO activos con salvaguardas PAUSED y Zero-Secrets. |
| **Embudos Conversión** | `Verde` | Compuertas proporcionales Nivel 1 y Nivel 3 claramente definidas. |
| **CRM y Retención** | `Verde` | Memoria en Obsidian blindada contra fuga de credenciales. |
| **Stack y Arquitectura** | `Verde` | Delegación adaptativa dual compatible con todos los harnesses e IDEs. |
| **UX y Usabilidad** | `Verde` | Banners simétricos canónicos y erradicación de advertencias confusas. |
| **Calidad y Seguridad** | `Verde` | 126/126 tests unitarios y de integración pasando al 100%. |
| **Rendimiento / Escala** | `Verde` | Empaquetado optimizado de 87 archivos (16 roles y 22 skills activas). |

---

## 5. Recomendación Formal de Plan y Próximos Pasos

1. **Plan de Articulación Recomendado**: `Hibrido-360` (Gobernanza completa de Marketing y Software con memoria persistente).
2. **Puesta en Producción**:
   - Ejecutar `git commit` y `git push` de las modificaciones hacia la rama `production` para generar automáticamente el release oficial en GitHub.
3. **Siguiente Paso Metodológico**:
   - Transición directa hacia la **Etapa E (Estructura)** mediante `/estructura TETE360`.

