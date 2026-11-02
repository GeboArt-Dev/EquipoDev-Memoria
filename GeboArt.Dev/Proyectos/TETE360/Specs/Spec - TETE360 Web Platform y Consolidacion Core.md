---
tipo: spec
proyecto: TETE360
estado: propuesta
fecha: 2026-10-31
tags: [tete360, plataforma-web, spec, arquitectura, multi-tenant]
---

# Spec: TETE360 Web Platform y Consolidación del Core Headless

- **Estado**: Propuesta técnica estructurada
- **Fecha**: 2026-10-31
- **Proyecto**: [[TETE360]]
- **Referencia Canónica**: `D:\EquipoDev-Memoria\GeboArt.Dev\Proyectos\TETE360\Specs\Spec - TETE360 Web Platform y Consolidacion Core.md`
- **ADR Vinculado**: [[ADR 005 - Arquitectura de Transicion Harness CLI a Web Platform Multi-Tenant]]

---

## 1. Problema y Objetivo

### 1.1. Problema
[Seguro] La suite actual de **TÊTE 360** opera exclusivamente acoplada al Harness de IA en entorno local/terminal (Claude Code / Antigravity). Aunque las reglas metodológicas de RESPIRA®, la separación en 7 etapas, los conectores SEM-SEO y los scripts de validación están formalizados, carece de una capa desacoplada de presentación, persistencia relacional multi-usuario y canales interactivos para la agencia y sus clientes.  
[Probable] Operar únicamente mediante terminal restringe el acceso de roles no técnicos de la agencia (Directores de Cuenta, Estrategas, Clientes), obstaculiza el seguimiento visual del progreso de campañas y proyectos, y dificulta la orquestación colaborativa simultánea entre humanos y agentes.  
[Especulando] La transición a una plataforma web multi-tenant interactiva incrementará en más de un 300% la eficiencia de entrega de la agencia, permitirá la autogestión y visualización de valor en tiempo real por parte de clientes externos y abrirá la puerta al modelo SaaS / B2B de TÊTE 360.

### 1.2. Objetivo
Diseñar y ejecutar la estrategia fundacional de consolidación técnica del núcleo de TÊTE 360 y la hoja de ruta integral para evolucionar desde un plugin/CLI hacia una **Plataforma Web Integral Multi-Tenant**, en la cual la agencia pueda:
1. Administrar de forma aislada e interactiva cada cuenta de cliente (*Workspaces* segregados).
2. Orquestar, monitorear e interactuar con el equipo de agentes de marketing y desarrollo en tiempo real mediante streaming (SSE/WebSockets).
3. Documentar y sincronizar bidireccionalmente la memoria empresarial con la bóveda de Obsidian.
4. Gestionar el backlog híbrido de tareas (Kanban RESPIRA: tareas humanas y de agentes).
5. Visualizar dashboards de telemetría dual (rendimiento de software e impacto comercial de campañas: CAC, ROAS, CVR).
6. Generar y despachar reportes ejecutivos automatizados a clientes con compuerta de aprobación estricta de Gobernanza Nivel 3.

---

## 2. Alcance y Fuera de Alcance

### 2.1. Alcance (In Scope)
1. **Consolidación del Core Headless**:
   - Extracción de la lógica orquestadora de agentes de TÊTE 360 hacia un servicio de ejecución desacoplado (*Agent Runtime API*).
   - Formalización de contratos de datos JSON Schema para todas las etapas RESPIRA, fichas de despacho y estados de agentes.
   - Persistencia dual: Base de datos relacional para transacciones/estados operativos y conector de sincronización continua con la bóveda física de Obsidian (`$OBSIDIAN_VAULT_PATH`).
2. **Plataforma Web TÊTE 360 (Agency & Client Portal)**:
   - **Módulo de Gestión de Cuentas (Client Workspace)**: Espacios aislados por cliente con roles, accesos, identidad de marca, repositorios y configuraciones de conectores.
   - **Hub de Interacción con Agentes**: Sala de comando interactiva con streaming de tokens, visualización gráfica del grafo de agentes trabajando y compuertas de intervención humana.
   - **Gestor de Tareas y Backlog Híbrido**: Tablero interactivo con soporte de flujos RESPIRA y asignación dual (humano / agente).
   - **Dashboard de Campañas y Telemetría Dual**: Métricas de rendimiento digital cruzadas con infraestructura y analytics.
   - **Motor de Reportabilidad y Despacho Automatizado**: Constructor de informes ejecutivos con previsualización, exportación en PDF/HTML y programación de envíos vía email/webhook previa aprobación.
   - **Approval Center (Gobernanza Nivel 3)**: Bandeja de entrada de solicitudes sensibles (cambios de presupuesto, despliegues, publicaciones) con botones de aprobación explícita de la CEO.

### 2.2. Fuera de Alcance (Out of Scope)
- Sustituir la bóveda de Obsidian como fuente canónica de conocimiento empresarial institucional; Obsidian sigue siendo la memoria permanente no negociable.
- Ejecutar publicaciones y activaciones publicitarias en vivo sin supervisión humana (violación directa de Gobernanza Nivel 3).
- Facturación y cobro automático por tarjeta en este hito inicial (se gestionará administrativamente).

---

## 3. Requisitos Funcionales y Técnicos

### 3.1. Requisitos Funcionales (RF)
- **RF-01 (Aislamiento de Cuentas)**: Cada cliente debe tener un *Workspace* estanco donde solo personal y agentes asignados tengan visibilidad de sus datos, activos y campañas.
- **RF-02 (Interacción Conversacional Streaming)**: Chat multi-agente en tiempo real que permita invocar `/origen`, `/respira`, `/dev`, `/seo`, `/trend-hunter` con visualización paso a paso de artefactos y herramientas invocadas.
- **RF-03 (Tablero de Flujo RESPIRA)**: Panel visual kanban que refleje las 7 etapas de RESPIRA (R, E, S, P, I, R, A) con bloqueo síncrono en Etapa P (Planificación) para aprobación presupuestaria.
- **RF-04 (Sincronizador Obsidian REST API)**: Toda nota, ADR, spec, perfil o telemetría generada en la plataforma web debe sincronizarse de inmediato en la bóveda física en su ruta canónica.
- **RF-05 (Generación y Despacho de Reportes)**: Motor de generación de reportes semanales/mensuales de avance y ROI con previsualización web y compuerta de aprobación para envío por correo o portal del cliente.

### 3.2. Requisitos No Funcionales (RNF)
- **RNF-01 (Seguridad & RBAC)**: Autenticación robusta con soporte de JWT, refresh tokens, y control de acceso basado en roles (SuperAdmin / CEO, Account Director, Specialist, External Client Guest).
- **RNF-02 (Latencia de Streaming)**: Primer token entregado en UI en < 1.2 segundos mediante Server-Sent Events (SSE).
- **RNF-03 (Integridad y Resilencia)**: Si la conexión websocket/SSE se interrumpe, el agente debe continuar su ejecución en el backend y persistir el estado sin pérdida de contexto.
- **RNF-04 (Auditoría Inviolable)**: Registro cronológico append-only de todas las intervenciones de agentes y aprobaciones de Gobernanza Nivel 3.

---

## 4. Criterios de Aceptación Verificables

1. [ ] **Fase de Consolidación Core completada**: Contratos JSON Schema y suite de pruebas para el motor headless de agentes pasando al 100%.
2. [ ] **Prueba de Aislamiento Multi-Tenant**: Un usuario autenticado en el Workspace del Cliente A no puede acceder a briefs, métricas ni memorias del Cliente B.
3. [ ] **Sincronización Bidireccional Verificada**: Un artefacto creado en la UI web se refleja de forma idéntica en `$OBSIDIAN_VAULT_PATH/Proyectos/<cliente>/`, y viceversa.
4. [ ] **Compuerta Nivel 3 Bloqueante**: Ninguna tarea con etiqueta `sensible: true` o `presupuesto > 0` puede pasar a estado `completada` o disparar despacho externo sin el clic y confirmación criptográfica/JWT de la CEO.
5. [ ] **Generador de Reportes Funcional**: Generación exitosa de un informe ejecutivo consolidado en formato web/PDF con métricas de campaña y telemetría técnica.

---

## 5. Riesgos y Preguntas Abiertas

1. **Riesgo**: Latencia y saturación de concurrencia al ejecutar múltiples sesiones de agentes LLM en paralelo.
   - *Mitigación*: Implementación de colas asíncronas de tareas (Redis / BullMQ o Celery) y gestión de cuotas de tokens por workspace.
2. **Riesgo**: Desalineación entre la base de datos relacional y los archivos Markdown de Obsidian.
   - *Mitigación*: Considerar a Obsidian como el almacenamiento de conocimiento y artefactos definitivos, y a la base de datos relacional como el índice de estado operativo y caché indexada.
3. **Pregunta abierta**: ¿Se desplegará inicialmente en infraestructura on-premise local para la agencia o en nube privada (GCP / Supabase / AWS)? (Pendiente decisión técnica en ADR 005).
