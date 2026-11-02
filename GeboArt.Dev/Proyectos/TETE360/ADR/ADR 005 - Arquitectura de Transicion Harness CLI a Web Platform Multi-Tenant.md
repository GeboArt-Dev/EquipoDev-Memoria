---
tags: [tete360, adr, arquitectura, web-platform, multi-tenant]
tipo: adr
proyecto: TETE360
numero: "005"
estado: propuesta
aprobado_por: "Pendiente CEO (Gobernanza Nivel 3)"
fecha: 2026-10-31
referencia: "[[TETE360]]"
spec_origen: "[[Spec - TETE360 Web Platform y Consolidacion Core]]"
decisiones_clave:
  arquitectura_sistema: "Desacoplamiento Headless en 3 Capas: Core Agent Runtime + API Gateway GraphQL/REST + Frontend Moderno Next.js"
  almacenamiento: "Dual: Base de Datos Relacional PostgreSQL (Supabase/Docker) para transacciones operativas + Obsidian Vault permanente via REST API"
  segregacion: "Esquema Multi-Tenant con Row-Level Security (RLS) y aislamiento estricto por Client Workspace"
  comunicacion_agentes: "Protocolo de Streaming Server-Sent Events (SSE) y WebSockets bidireccionales con persistencia de hilos"
  gobernanza: "Compuerta síncrona Nivel 3 en base de datos con tokens de firma para la CEO"
---

# ADR 005: Arquitectura de Transición de Harness CLI a Plataforma Web Multi-Tenant Interactiva de TÊTE 360

- **Estado**: Propuesto para aprobación de la CEO (Gobernanza Nivel 3)
- **Fecha**: 2026-10-31
- **Proyecto**: [[TETE360]]
- **Dominio**: Arquitectura de Software, Multi-Tenancy, Web Platforms, Orquestación de Agentes, Sincronización de Memoria Obsidian, Telemetría y Reporting

---

## 1. Contexto y Diagnóstico Epistémico

### 1.1. Contexto Técnico Actual
[Seguro] La suite operativa **TÊTE 360** se compone de agentes especializados (Estrategia, Copywriting, SEO, Performance, Dev, QA, etc.) que operan a través de habilidades modulares (`skills/`), scripts en Node.js/Bash/PowerShell y directivas contextuales en Markdown integradas al CLI/Harness (Claude Code, Gemini CLI, Antigravity).  
[Seguro] La interacción diaria y la ejecución de flujos como `/respira`, `/dev`, `/fix` o `/seo` dependen estrictamente de que un operador humano abra una terminal local con acceso al entorno de desarrollo.  
[Probable] Esta arquitectura de "Harness Puro" es óptima para validar la solidez metodológica y la lógica interna de los agentes con bajo overhead, pero se convierte en un cuello de botella crítico para la escala de la agencia: los clientes no pueden ver sus avances, los directores de cuenta no técnicos quedan marginados, y no existe una interfaz visual interactiva que unifique tareas, campañas, métricas y reportes.  
[Probable] Para construir la aplicación web sin generar deuda técnica masiva, es imperativo no desechar el trabajo actual sino **extraer el motor de agentes a una capa headless estandarizada** e implementar una arquitectura web de 3 capas.  
[Especulando] Al formalizar esta arquitectura, TÊTE 360 pasará de ser una herramienta de uso interno de terminal a convertirse en la infraestructura troncal propietaria de la agencia y en un producto de software comercializable para otras agencias del sector.

---

## 2. Opciones Arquitectónicas Consideradas

### Opción A: Arquitectura Monolítica Tradicional (Fullstack SSR con orquestador embebido)
- Todo en un solo repositorio web (ej. Next.js con Server Actions ejecutando agentes directamente en el runtime de Node).
- **Ventajas**: Rápido de levantar en un inicio; una sola base de código.
- **Desventajas**: Bloqueo de hilos de Node en operaciones pesadas de LLM, dificultad extrema para desacoplar el CLI si se necesita operar sin UI, riesgo de timeout en peticiones largas, mala gestión de streaming de agentes complejos.

### Opción B: Microservicios Distribuidos Extremos (Kubernetes + Agente por Pod)
- Cada agente de marketing/dev como un microservicio independiente en contenedores Docker orquestados por K8s.
- **Ventajas**: Escalabilidad horizontal infinita por agente.
- **Desventajas**: Sobrecarga operativa gigantesca (*overengineering*) para la fase actual, costos de infraestructura desproporcionados, complejidad inmanejable para un equipo ágil.

### Opción C (Elegida): Arquitectura Modular Headless Desacoplada en 3 Capas
- **Capa 1: Core Agent Engine (Headless Agent Runtime)**: El motor de agentes actual se empaqueta como servicio headless consumible tanto por el CLI local como por la API Web vía SDK/HTTP/WebSockets.
- **Capa 2: Backend API & Orchestration Gateway**: API Gateway (FastAPI / Node.js Nest o Express) con PostgreSQL + Prisma/Drizzle, autenticación JWT, Row-Level Security para multi-tenancy, colas asíncronas de agentes (Redis/BullMQ) y adaptador bidireccional con Obsidian Local REST API.
- **Capa 3: Frontend Web Dashboard (Agency & Client Portal)**: Aplicación web interactiva moderna (Next.js / React + Tailwind CSS + shadcn/ui) con streaming en tiempo real (SSE), tableros kanban RESPIRA, dashboards de telemetría dual y portal interactivo para clientes.

---

## 3. Decisión y Motivos

Se aprueba formalmente la **Opción C: Arquitectura Modular Headless en 3 Capas**.

### Justificación:
1. **Preserva la inversión actual**: Todo el código de validación, scripts de handoff, conectores y directivas de agentes desarrolladas en el repositorio CLI se reutiliza como la lógica central de ejecución.
2. **Desacoplamiento Operativo**: La agencia puede continuar usando la terminal para tareas hiper-rápidas de ingeniería mientras la plataforma web corre en paralelo para gestión visual, clientes y reportabilidad.
3. **Multi-Tenancy Nativo y Seguro**: Permite aislar los datos de cada cliente a nivel de base de datos relacional y de sistema de archivos, garantizando confidencialidad absoluta entre marcas.
4. **Respeto a la Memoria Institucional**: Mantiene a Obsidian como la Bóveda Maestra de Verdad (*Source of Truth*) mediante sincronización continua, asegurando que la inteligencia de la agencia no quede atrapada en una base de datos cerrada.

---

## 4. Contratos de Arquitectura y Especificación Técnica

```mermaid
flowchart TD
    subgraph UI["Capa 3: Frontend Web (Next.js / React)"]
        AgencyUI["Agency Command Center\n(CEO & Equipo)"]
        ClientUI["Client Portal\n(Visualización & Reportes)"]
    end

    subgraph Gateway["Capa 2: Backend API Gateway"]
        AuthModule["Auth & RBAC (Multi-Tenant)"]
        RespiraEngine["Motor de Flujo RESPIRA®"]
        TaskEngine["Motor de Tareas & Backlog"]
        ReportingService["Motor de Reportes & PDFs"]
        ApprovalGate["Compuerta Nivel 3 (CEO)"]
        Queue["Cola Asíncrona (Redis/BullMQ)"]
    end

    subgraph Core["Capa 1: Core Headless & Persistencia"]
        AgentRuntime["TÊTE360 Agent Runtime\n(Orquestador, Skills, Conectores)"]
        PostgresDB[("PostgreSQL\n(Metadatos, Tareas, Métricas, Logs)")]
        ObsidianVault[("Obsidian Vault Física\n(Memoria Empresarial Canónica)")]
        ExtAPIs["APIs Externas\n(Meta, Google Ads, GSC, GA4, Shopify)"]
    end

    AgencyUI <-->|HTTPS / WebSockets / SSE| Gateway
    ClientUI <-->|HTTPS / SSE (Read Only + Feedback)| Gateway
    Gateway <--> Core
    AgentRuntime <--> ExtAPIs
    Gateway <-->|Obsidian REST API| ObsidianVault
```

### 4.1. Esquema de Datos Multi-Tenant (PostgreSQL)
- **`organizations` / `agencies`**: Entidad operadora central (Tête Creative Agency).
- **`workspaces` / `clients`**: Cada cliente externo o marca propia (ej. *My Tête Shop*). Posee su configuración aislada, variables de entorno cifradas y rutas de Obsidian.
- **`users` & `memberships`**: Usuarios humanos con roles (`ceo`, `account_manager`, `specialist`, `client_viewer`).
- **`agent_sessions` & `runs`**: Sesiones interactivas de agentes con histórico de tokens, herramientas invocadas y artefactos generados.
- **`respira_stages` & `tasks`**: Entidades de seguimiento de las 7 etapas de RESPIRA, estado de la compuerta de aprobación Nivel 3 y evidencia de entrega.
- **`campaign_metrics`**: Registro de métricas de telemetría dual (inversión publicitaria, impresiones, clics, CAC, ROAS, p95 de latencia, tasa de errores).
- **`reports`**: Historial de reportes ejecutivos generados, versiones en HTML/PDF, estatus de aprobación de la CEO y logs de envío automatizado.

### 4.2. Protocolo de Sincronización con Obsidian (Memoria Empresarial)
1. **Regla de Oro**: Ningún artefacto de etapa (Perfil, Narrativa, ADR, Backlog, QA, Telemetría, Hipótesis) se considera terminado hasta que impacta físicamente en la bóveda de Obsidian.
2. **Mecanismo**: El backend expone un worker de sincronización que interactúa con la API REST local de Obsidian (`http://127.0.0.1:27124` o servidor de sync configurado). Si la base de datos se recrea desde cero, puede reconstruir su estado a partir de los archivos Markdown de la bóveda.

---

## 5. Plan de Tareas por Fases de Ejecución

- [ ] **Fase 0: Consolidación y Desacoplamiento del Core Actual**
  - Modularizar `scripts/` y `connectors/` en interfaces de TypeScript/Node exportables.
  - Generar esquemas JSON para inputs/outputs de cada agente.
  - Asegurar 100% de tests unitarios y de integración del runtime actual.
- [ ] **Fase 1: Infraestructura de Persistencia y Backend API Gateway**
  - Configurar base de datos PostgreSQL con migraciones (Prisma/Drizzle).
  - Implementar autenticación JWT y middleware RBAC con soporte multi-tenant.
  - Crear endpoints REST/WebSocket para orquestación de agentes y gestión de tareas.
  - Configurar cola Redis para ejecución no bloqueante de agentes largos.
  - Construir el adaptador bidireccional con Obsidian Local REST API.
- [ ] **Fase 2: Interfaz Web MVP (Agency Command Center)**
  - Construir shell de aplicación en Next.js con Tailwind CSS y componentes de alta calidad.
  - Módulo de visualización y administración de Clientes/Workspaces.
  - Tablero Kanban interactivo de tareas con flujo de las 7 etapas RESPIRA®.
  - Centro de Aprobaciones de Gobernanza Nivel 3 para la CEO.
- [ ] **Fase 3: Hub Interactivo de Agentes & Streaming en Tiempo Real**
  - Interfaz de chat conversacional con soporte de Markdown enriquecido, diagramas Mermaid y carruseles.
  - Streaming en tiempo real mediante SSE de los pasos que ejecutan los agentes.
  - Panel visual del grafo de ejecución de agentes en vivo.
- [ ] **Fase 4: Telemetría de Campañas y Portal del Cliente con Reportes Automatizados**
  - Dashboards interactivos de métricas publicitarias (Meta, Google Ads) y técnicas.
  - Motor de generación de reportes ejecutivos periódicos en PDF/Web.
  - Portal de acceso restringido para que el cliente final consulte avances y reportes autorizados.
  - Sistema de despacho automático vía correo/webhook tras aprobación explícita de la CEO.
- [ ] **Fase 5: Hardening, Auditoría y Despliegue en Producción**
  - Pruebas de carga, seguridad y penetración (pentesting básico).
  - Despliegue automatizado CI/CD.

---

## 6. Validación, Riesgos y Reversión

- **Validación**: La arquitectura se considerará validada cuando el piloto interno (*My Tête Shop*) sea gestionado de principio a fin desde la plataforma web, ejecutando los agentes desde la UI y sincronizando todos los artefactos en Obsidian con la compuerta Nivel 3 operando de forma estricta.
- **Plan de Reversión**: Dado el desacoplamiento headless, si cualquier componente de la UI web falla o se interrumpe, el equipo puede seguir operando con el CLI de terminal sin ninguna pérdida de capacidades operativas ni de datos.
