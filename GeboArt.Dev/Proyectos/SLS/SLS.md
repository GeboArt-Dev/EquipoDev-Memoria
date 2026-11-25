---
tipo: indice
proyecto: Smart Logic Solutions (SLS)
empresa: Kelor Original Clothing / GeboArt.Dev
estado: activo
fecha: 2026-11-02
tags: [geboart-dev, sls, logistica, csharp, dotnet, dapper, mvc5]
---

# Smart Logic Solutions (SLS) — Memoria del Proyecto

Sistema integral de facturación, logística y distribución para entregas de paquetería local y nacional bajo modelo B2B2C con SLA de 3 horas.

- [[GeboArt.Dev/Proyectos/SLS/Perfil-Cliente|Perfil del Cliente y Diagnóstico 360° (Revelación)]]
- [[GeboArt.Dev/Proyectos/SLS/Diagnostico-WhatsApp-Business-MCP|Diagnóstico: WhatsApp Business Tools MCP (Meta)]]
- [[GeboArt.Dev/Proyectos/SLS/Auditoria-Tecnica-WhatsApp-Cloud-API|Auditoría Técnica: WhatsApp Cloud API en Backend]]
- [[GeboArt.Dev/Proyectos/SLS/Auditoria-Meta-Public-Profile|Auditoría y Justificación: Permiso public_profile en Meta App Review]]
- [[GeboArt.Dev/Proyectos/SLS/Pendientes|Pendientes y Backlog Priorizado]]
- [[GeboArt.Dev/Proyectos/SLS/Specs/Hoja-de-Ruta-SLS-2026|Hoja de Ruta y Plan de Modernización]]
- [[GeboArt.Dev/Guía de trabajo para agentes|Guía de trabajo común]]
- [[Proyectos|Todos los proyectos]]

---

## 1. Ficha Técnica del Proyecto

* **Repositorio:** `https://github.com/Kelor-Original-Clothing/SLS.git` (Rama activa: `Development`)
* **Stack Tecnológico:**
  * **Monolito Backend:** ASP.NET MVC 5 (.NET Framework 4.7.2) en C#.
  * **Acceso a Datos:** Dapper (Micro-ORM) sobre Microsoft SQL Server (`SQL5083.site4now.net`).
  * **Frontend:** Razor Views (`.cshtml`), Bootstrap 5, jQuery, DataTables, SweetAlert.
  * **Integraciones:** WhatsApp Cloud API (Graph API v20.0).
* **Soluciones Visual Studio:** `KelorMVC.sln` / `SLS_MVC.sln`
* **Compilación canónica:**
  ```powershell
  & "C:\Program Files\Microsoft Visual Studio\2022\Community\MSBuild\Current\Bin\MSBuild.exe" KelorMVC.sln /p:Configuration=Debug
  ```

---

## 2. Documentación por Categoría

### Arquitectura y Decisiones (ADR)
- [[GeboArt.Dev/Proyectos/SLS/ADR/001-integracion-whatsapp-backend|ADR 001: Integración de WhatsApp Cloud API en Backend]]

### Especificaciones Técnicas (Specs)
- [[GeboArt.Dev/Proyectos/SLS/Specs/Hoja-de-Ruta-SLS-2026|Hoja de Ruta y Triage Operativo 24h]]
- `Documentación/propuesta_tecnica_sls.md` (Propuesta técnica integral, estimaciones y presupuesto).

### Calidad y Pruebas (QA)
- `docs/qa/integracion-whatsapp-backend.md` (Certificación QA: 15 casos Gherkin aprobados, 0 defectos).

---

## 3. Estado Operativo Actual (Corte 02/11/2026)

- **Fase 0 (Meta Setup & Backend WhatsApp):** Código C#, Webhook criptográfico HMAC-SHA256, cliente HTTP Graph API v20.0, base de datos y pruebas unitarias 100% completados. Pendiente inyección de credenciales productivas y test de primer mensaje (Issue #11).
- **Core Logístico y Frontend:** En operación diaria. Detectada necesidad de optimización de flujo de etiqueta en facturación (Issue #16) y remediación de sincronización de pagos (Issue #2).
- **Zonas y Liquidación:** Bloqueo identificado en cálculo de mensajeros por falta de Stored Procedure (Issue #14).
