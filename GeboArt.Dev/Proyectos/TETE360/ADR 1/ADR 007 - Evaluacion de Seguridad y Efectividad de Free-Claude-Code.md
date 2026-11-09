---
tags: [tete360, adr, seguridad, arquitectura]
tipo: adr
estado: descartado
fecha: 2026-11-04
fecha_cierre: 2026-11-04
proyecto: TETE360
resolucion: RECHAZADO / DESCARTADO POR EL USUARIO
---

# ADR 007 — Evaluación Técnica de Seguridad, Riesgo y Efectividad de Free-Claude-Code para Uso Local

> **ESTADO DE GOBERNANZA:** `RECHAZADO / DESCARTADO POR EL USUARIO` (2026-11-04)  
> **DICTAMEN FINAL:** No se implementará, clonará ni integrará `free-claude-code` en ningún entorno ni flujo operativo.

---

## 📌 Nota de Cierre y Descarte Definitivo

Por decisión expresa del dueño/usuario, se **descarta por completo y de forma definitiva** la implementación, prueba o adopción de [free-claude-code](https://github.com/Alishahryar1/free-claude-code). 

### Motivos del Descarte:
1. **Riesgo Inaceptable de Privacidad:** El enrutamiento de peticiones agénticas hacia backends en la nube no regulados (NVIDIA NIM, OpenRouter, DeepSeek) expondría la propiedad intelectual, código fuente y metadatos de proyectos a terceros.
2. **Inviabilidad en Calidad de Código:** La fragilidad del tool use (especialmente en la herramienta `Edit` con modelos abiertos de tamaño moderado) genera degradación severa frente a los estándares de desarrollo de TETE360.
3. **Deuda de Mantenimiento:** Alta volatilidad frente a las actualizaciones continuas de `@anthropic-ai/claude-code`, requiriendo un esfuerzo de mantenimiento no justificado.
4. **Estado del Espacio de Trabajo:** Ninguna rama temporal (`eval/free-claude-code`), worktree ni archivo foráneo fue persistido en el repositorio principal, el cual se mantiene 100% íntegro, limpio y sin alteraciones.

Este registro se conserva en la memoria arquitectónica de Obsidian con fines históricos y de gobernanza técnica institucional.

---

## Contexto Histórico

El usuario solicitó analizar la viabilidad, riesgos de seguridad y efectividad funcional del proyecto de código abierto [free-claude-code](https://github.com/Alishahryar1/free-claude-code) (desarrollado por Ali Khokhar) para su eventual uso local aislado, manteniendo el repositorio principal de TETE360 completamente desacoplado e incorrupto.

Claude Code (`@anthropic-ai/claude-code`) es el harness CLI oficial de Anthropic orientado a ingeniería asistida por agentes. Opera habitualmente consumiendo la API propietaria de Anthropic (`api.anthropic.com`), con un costo por token asociado a modelos de la familia Claude 3.5 Sonnet y Opus. El repositorio `free-claude-code` propone desacoplar la interfaz y el motor de ejecución del CLI para redirigir el tráfico a proveedores de modelos de lenguaje alternativos, gratuitos o autoalojados localmente.

Esta evaluación arquitectónica examinó en profundidad el mecanismo técnico, la topología de red, los vectores de ataque, el cumplimiento de términos de servicio y la fidelidad operativa frente a la experiencia estándar de Claude Code.

---

## Decisión Técnica Original

### 1. Diagnóstico de la Solución
[Seguro] `free-claude-code` es un proxy inverso local desarrollado en Python (FastAPI / Uvicorn) que intercepta el tráfico del CLI oficial de Claude Code mediante la redefinición canónica de la variable de entorno `ANTHROPIC_BASE_URL=http://localhost:8000`, traduciendo bidireccionalmente el protocolo Anthropic Messages API (`/v1/messages` con streaming SSE y llamadas a herramientas) hacia APIs compatibles con OpenAI, Gemini o modelos locales ejecutados en Ollama / vLLM / LM Studio.

### 2. Dictamen Arquitectónico Previo al Descarte
**RECOMENDADO CON RESERVAS (CONDICIONADO)** exclusivamente para entornos de experimentación personal, laboratorios locales de investigación de modelos abiertos y tareas no sensibles.  
**NO RECOMENDADO** para entornos de trabajo corporativo, flujos con datos confidenciales o integración en el pipeline de producción de TETE360.  
*(Dictamen superado por la decisión de descarte total por el usuario).*

---

## Taxonomía de Certeza Epistémica

Toda inferencia y afirmación en este documento se calibra bajo la taxonomía:
- `[Seguro]`: Verificado empíricamente en el código fuente, especificación de protocolos HTTP/SSE y documentación oficial.
- `[Probable]`: Deducción técnica de alta probabilidad basada en patrones contrastados de arquitectura de LLMs y compatibilidad de tooling.
- `[Especulando]`: Hipótesis pendiente de validación empírica en runtime local bajo escenarios de carga extrema.

---

## Análisis Técnico

### 1. Mecanismo Técnico y Topología de Red

```mermaid
flowchart LR
    subgraph LocalMachine ["Entorno Local"]
        CC["Claude Code CLI<br/>(@anthropic-ai/claude-code)"]
        ENV["Variables de Entorno<br/>ANTHROPIC_BASE_URL=http://localhost:8000<br/>ANTHROPIC_API_KEY=dummy-token"]
        
        subgraph ProxyGateway ["free-claude-code (FastAPI / 127.0.0.1:8000)"]
            Router["FastAPI Router<br/>/v1/messages & /v1/models"]
            Translator["Protocol Translator<br/>Anthropic schema &lt;-&gt; OpenAI/NIM/Ollama"]
            SSEBuffer["SSE Stream Re-assembler<br/>Keepalive Ping & Tool Chunks"]
            TierMapper["Model Tier Router<br/>Opus / Sonnet / Haiku mapping"]
        end
        
        LocalLLM["Ollama / LM Studio<br/>(Local Hardware)"]
    end
    
    subgraph CloudProviders ["Proveedores Cloud Externos"]
        NIM["NVIDIA NIM API<br/>(Free Tier / Quotas)"]
        OR["OpenRouter API<br/>(Free Models)"]
        DS["DeepSeek API<br/>(deepseek-chat / coder)"]
    end

    CC -->|1. Request Anthropic JSON| Router
    Router --> Translator
    Translator --> TierMapper
    TierMapper -.->|Ruta A: Zero-Cloud| LocalLLM
    TierMapper -.->|Ruta B: API Externa| NIM
    TierMapper -.->|Ruta C: API Externa| OR
    TierMapper -.->|Ruta D: API Externa| DS
    
    NIM -->|Chunks OpenAI| SSEBuffer
    LocalLLM -->|Chunks OpenAI| SSEBuffer
    SSEBuffer -->|Anthropic SSE Events| CC
```

#### Protocolos y Puntos de Intercepción:
- **Sobrescritura de Base URL:** `[Seguro]` El cliente oficial `@anthropic-ai/claude-code` lee nativamente `process.env.ANTHROPIC_BASE_URL`. Cuando este valor se asigna a `http://localhost:8000`, la librería cliente omite `https://api.anthropic.com` sin requerir modificaciones binarias al paquete de npm ni parches en memoria (`monkey-patching`).
- **Endpoints Emulados:** El servidor FastAPI expone:
  - `POST /v1/messages`: Endpoint principal para la generación de mensajes e interacciones conversacionales/agénticas.
  - `GET /v1/models`: Listado sintético de modelos para satisfacer verificaciones de pre-vuelo del cliente.
- **Traducción del Esquema de Mensajes:**
  - Petición entrante: Anthropic empaqueta `system` como parámetro de nivel superior, `messages` como arreglo `{role: "user" | "assistant", content: string | array}` y herramientas en `tools` con JSON Schema.
  - Transformación: El proxy transforma este payload a la especificación de OpenAI Chat Completions (`messages: [{role: "system", content: ...}]`) requerida por la mayoría de backends alternativos.
- **Mapeo Granular por Tiers de Agentes:**
  Claude Code utiliza internamente tres niveles de modelo:
  - Tarea Principal / Arquitectura: `claude-3-opus` o `claude-3-5-sonnet`.
  - Subagentes y Búsquedas Rápidas: `claude-3-5-haiku`.
  `free-claude-code` intercepta el nombre del modelo solicitado y lo sustituye por el modelo configurado en `.env`.
- **Manejo de Streaming y Server-Sent Events (SSE):**
  - Claude Code espera eventos SSE estrictos de Anthropic: `message_start`, `content_block_start`, `content_block_delta`, `content_block_stop`, `message_delta` y `message_stop`.
  - El proxy descompone los chunks `choices[0].delta` del proveedor alternativo y los reempaqueta dinámicamente en deltas de Anthropic con Keepalive pings.

---

## Matriz de Evaluación de Seguridad y Riesgo

| Eje de Evaluación | Nivel de Riesgo | Hallazgo Técnico | Mitigación Arquitectónica |
|---|:---:|---|---|
| **Seguridad de Credenciales** | 🟡 MEDIO | `[Seguro]` Requiere dummy key en `ANTHROPIC_API_KEY`. Las claves de terceros se almacenan en `.env`. Si no se protege el bind a `127.0.0.1`, cualquier cliente de red local podría consumir tokens. | Forzar `HOST=127.0.0.1` y configurar `PROXY_AUTH_TOKEN`. |
| **Exfiltración y Privacidad de Código** | 🔴 ALTO *(en Cloud)*<br/>🟢 BAJO *(con Ollama)* | `[Seguro]` Cuando se conecta a backends en la nube (NVIDIA NIM, OpenRouter, DeepSeek), **todo el contexto del proyecto, rutas, contenidos de archivos y prompts son enviados a servidores de terceros**. | Usar backends locales (Ollama offline). |
| **Certificados e Inyección MITM** | 🟢 BAJO | `[Seguro]` Opera sobre HTTP simple local (`http://localhost:8000`). No requiere certificados raíz autofirmados. | Confinamiento a localhost. |
| **Términos de Servicio (ToS) y Baneo** | 🟡 MEDIO | `[Seguro]` No arriesga la cuenta de Anthropic. En proveedores gratuitos (NVIDIA NIM), el uso intensivo agota cuotas rápidamente (40 req/min) con errores HTTP 429. | Aplicar rate limiting y rotación. |
| **Cadena de Suministro (Supply Chain)** | 🟡 MEDIO | `[Seguro]` Repositorio comunitario AGPL-3.0. Dependencias de Python con riesgo estándar de supply chain. | Aislamiento en `venv`/`uv` auditado con `pip-audit`. |

---

## Conclusión

El análisis arquitectónico confirma que la herramienta, aunque técnicamente viable mediante el uso legítimo de `ANTHROPIC_BASE_URL`, introduce riesgos de privacidad inadmisibles al enrutar datos hacia proveedores cloud de terceros y presenta deficiencias funcionales en la ejecución de herramientas de edición de código (`Edit`).

Con la decisión del dueño de descartar la herramienta, se da por cerrado el ciclo sin impacto alguno en el repositorio `TETE360`.

---

**ADR archivado como DESCARTADO POR EL USUARIO.**
