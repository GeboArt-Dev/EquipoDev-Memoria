---
tipo: diagnostico
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-11-06
origen: /origen
roles: [architect, strategy-consultant, operations-director]
referencia_oficial: https://developers.facebook.com/documentation/mcp/whatsapp-business-tools-mcp
tags: [sls, meta, whatsapp-cloud-api, mcp, antigravity, arquitectura, estrategia]
---

# Evaluación y Diagnóstico: Meta WhatsApp Business Tools MCP en SLS

Consolidación ejecutiva del análisis técnico de arquitectura y viabilidad estratégica/comercial para la adopción del servidor oficial **WhatsApp Business Tools MCP** de Meta (`https://mcp.facebook.com/whatsapp_business_tools`) en el ecosistema **Smart Logic Solutions (SLS)** y **TÊTE 360**.

---

## 1. Resumen Ejecutivo y Veredicto Arquitectónico

- **Veredicto:** **APROBADO COMO CONTROL PLANE Y TOOLING AGÉNTICO**; **DESACONSEJADO COMO DATA PLANE TRANSACCIONAL**.
- **Principio de Separación de Planos:**
  - **Data Plane (Producción Transaccional):** Se mantiene 100% en el backend existente de SLS (ASP.NET MVC 5, C#, Dapper, SQL Server). Continúa procesando webhooks entrantes masivos con validación `X-Hub-Signature-256`, deduplicación estricta por `message_id` y encolamiento de envíos transaccionales.
  - **Control Plane (Gestión Agéntica e IDE en Antigravity):** Se adopta el servidor MCP oficial de Meta en Antigravity y flujos agénticos para tareas de DevOps, aprovisionamiento de números, registro/aprobación de plantillas HSM, suscripción de webhooks y pruebas guiadas con humanos en el bucle (*Human-in-the-Loop*).

---

## 2. Capacidades Técnicas del Servidor MCP de Meta

El servidor remoto oficial opera sobre **Streamable HTTP (SSE/HTTP)** y expone herramientas directas hacia la Graph API de Meta:

1. **Descubrimiento de Activos (`Asset Discovery`):**
   - `whatsapp_biz_businesses`: Consulta de Business Managers asociados.
   - `whatsapp_biz_accounts`: Inspección de WABAs (WhatsApp Business Accounts) y timezone/moneda.
   - `whatsapp_biz_phone_numbers`: Estado de verificación, calidad de línea y límites de mensajería (Tier 1K, 10K, etc.).
2. **Onboarding y Registro de Números:**
   - `whatsapp_biz_add_phone_number`, `whatsapp_biz_send_verification_code`, `whatsapp_biz_verify_phone_number`, `whatsapp_biz_register_phone_number`: Registro y verificación completa de líneas telefónicas mediante OTP sin ingresar a Meta Business Manager.
3. **Gestión Integral de Plantillas (HSM Copilot):**
   - `whatsapp_biz_create_template`, `whatsapp_biz_get_template`, `whatsapp_biz_update_template`, `whatsapp_biz_list_templates`: Creación, actualización y monitoreo de aprobación en tiempo real categorizadas por *Utility*, *Marketing* o *Authentication*.
4. **Configuración y Telemetría de Webhooks:**
   - `whatsapp_biz_configure_webhooks`, `whatsapp_biz_subscribe_webhook`: Configuración automática de URLs de callback y verificación de eventos.
5. **Testing Seguro de Mensajería:**
   - `whatsapp_biz_send_message`: Disparo de mensajes de prueba con confirmación interactiva humana antes del envío.

---

## 3. Topología de Integración con el Stack de SLS

```mermaid
flowchart TD
    subgraph Antigravity_IDE["Entorno Agéntico (Google Antigravity / Cursor)"]
        Agent["Agentes TÊTE 360 / SLS<br>(Architect, Dev, Copywriter, QA)"]
        MCP_Client["Cliente MCP"]
        Agent --> MCP_Client
    end

    subgraph Meta_Cloud["Infraestructura Meta Cloud API"]
        MCP_Meta["WhatsApp Business Tools MCP<br>(Control Plane)"]
        Graph_API["Meta Graph API v20.0+"]
        WABA["WhatsApp Business Account (WABA)"]
        MCP_Meta --> Graph_API
        Graph_API --> WABA
    end

    subgraph SLS_Backend["Backend Transaccional SLS (Data Plane)"]
        Webhooks["CapaPresentacionAdmin<br>Webhook Controller (/api/whatsapp)"]
        BizLogic["CapaNegocio<br>(Servicios & Orquestación)"]
        DataLayer["CapaDatos + Dapper"]
        SQL[(Microsoft SQL Server<br>Stored Procedures)]
        
        Webhooks --> BizLogic --> DataLayer --> SQL
    end

    MCP_Client -.->|OAuth 2.0 PKCE / Streamable HTTP| MCP_Meta
    Graph_API -->|POST Webhooks con X-Hub-Signature-256| Webhooks
    BizLogic -->|System User Token / Direct HTTP| Graph_API
```

### Seguridad y Credenciales
- **Autenticación MCP:** Flujo OAuth 2.0 PKCE (Meta Login for Business) a nivel usuario/desarrollador. No expone tokens crudos en los prompts.
- **Autenticación Backend SLS:** Permanece con **System User Permanent Token** almacenado en variables de entorno / `Web.config` cifrado.
- **Aislamiento de Rate Limits:** Las consultas del MCP a la Graph API (~200 req/h) no impactan el throughput transaccional de mensajería masiva de clientes en SLS.

---

## 4. Oportunidades de Negocio y Producto para SLS

1. **Template Copilot (Reducción de Ciclos de Campaña):**
   - El equipo de copywriting y marketing puede crear plantillas, validar parámetros dinámicos (`{{1}}`, `{{2}}`) y enviarlas a aprobación de Meta en menos de 3 minutos, eliminando el traspaso manual a Meta Business Manager.
2. **Onboarding WABA Guiado por IA para Clientes B2B:**
   - SLS puede ofrecer a nuevos comercios o empresas de logística un asistente de configuración que registra su número, envía el OTP y suscribe el webhook de SLS automáticamente.
3. **QA Pre-Lanzamiento Automatizado:**
   - El agente de QA (`qa-director` / `qa-engineer`) ejecuta pruebas de entrega reales sobre números designados antes de habilitar el envío masivo o cambios en los SPs de notificación.
4. **Monitoreo Proactivo de Salud de Línea:**
   - Detección temprana de bajas en la calificación de calidad del número antes de bloqueos de cuenta.

---

## 5. Matriz de Priorización de Iniciativas

| Iniciativa | Tipo | Esfuerzo | Impacto | Estado | Justificación |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Configuración de MCP en Antigravity para Dev/Ops** | Quick Win | Muy Bajo | Alto | `[Seguro]` | Habilita a los agentes a auditar WABA y plantillas directamente en el IDE. |
| **Testing de Webhooks Asistido por Agentes** | Quick Win | Bajo | Medio | `[Seguro]` | Validación ágil de suscripciones y endpoints de `CapaPresentacionAdmin`. |
| **Asistente de Creación y Auditoría de Plantillas** | Estratégica | Medio | Muy Alto | `[Probable]` | Vincula DTOs de `CapaEntidad` con los HSMs aprobados en Meta. |
| **Módulo de Auto-Onboarding WABA para Clientes SLS** | Estratégica | Medio-Alto | Muy Alto | `[Probable]` | Flujo guiado en el panel administrativo para reducir tickets de soporte L1. |

---

## 6. Delimitación y Alcance: Workspace Scope vs. Global

### Veredicto: Configuración Exclusiva por Workspace
Delimitar el servidor MCP estrictamente al workspace del proyecto (`Smart Logic Solutions (SLS)`) es la decisión técnica mandataria por cuatro razones críticas:

1. **Aislamiento de Tokens y Context Overhead:**
   - La inyección global de las 8–12 herramientas de WhatsApp consumiría de 1.500 a 3.500 tokens en el system prompt de **todas** las conversaciones de la máquina (incluso en proyectos de frontend, utilitarios o scripts ajenos a WhatsApp).
   - Previene la alucinación de herramientas (*tool hallucination*) en tareas no relacionadas.
2. **Contención de Radio de Explosión (Blast Radius):**
   - Herramientas con mutaciones destructivas o directas (`whatsapp_biz_send_message`, `whatsapp_biz_delete_template`, `whatsapp_biz_configure_webhooks`) quedan confinadas únicamente a sesiones abiertas en el workspace de SLS, evitando ejecuciones accidentales desde otros proyectos.
3. **Multi-Tenancy y Prevención de Fugas Cruzadas (Cross-Tenant Leakage):**
   - GeboArt.Dev y TÊTE 360 gestionan múltiples clientes y marcas. Aislar por workspace asegura que los identificadores de cuenta (`WABA_ID`, `PHONE_NUMBER_ID`) pertenezcan al proyecto SLS sin colisionar con otros negocios.
4. **Reproducibilidad y Mínimo Privilegio (PoLP):**
   - Permite documentar o versionar la plantilla de configuración MCP a nivel repositorio sin forzar dependencias en la configuración global del desarrollador.

---

## 7. Implementación Realizada en el Proyecto

Se implementó el servidor oficial MCP como un plugin nativo delimitado al workspace en:
- `d:\GeboArt.Dev\Smart Logic Soluctions (SLS)\.agents\plugins\sls-whatsapp-tools\plugin.json`
- `d:\GeboArt.Dev\Smart Logic Soluctions (SLS)\.agents\plugins\sls-whatsapp-tools\mcp_config.json`

Endpoint configurado:
```json
{
  "mcpServers": {
    "whatsapp_business_tools": {
      "url": "https://mcp.facebook.com/whatsapp_business_tools"
    }
  }
}
```

---

## 8. Próximos Pasos Recomendados

1. **Añadir el servidor MCP en la configuración de Antigravity:**
   ```json
   {
     "mcpServers": {
       "meta_whatsapp_tools": {
         "url": "https://mcp.facebook.com/whatsapp_business_tools"
       }
     }
   }
   ```
2. **Autenticar la cuenta Meta Business de desarrollo** para habilitar el set de herramientas en los subagentes.
3. **Formalizar ADR 002** para estandarizar la separación formal entre Control Plane (MCP) y Data Plane (C# / Dapper / SQL Server).
