---
tipo: indice
proyecto: Smart Logic Solutions (SLS)
empresa: Kelor Original Clothing / GeboArt.Dev
estado: activo
fecha: 2026-12-01
tags: [geboart-dev, sls, logistica, csharp, dotnet, dapper, mvc5]
---

# Smart Logic Solutions (SLS) — Memoria del Proyecto

Sistema integral de facturación, logística y distribución para entregas de paquetería local y nacional bajo modelo B2B2C con SLA de 3 horas.

-[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente|Perfil del Cliente y Diagnóstico 360° (Revelación)]]]
-[[Diagnostico-WhatsApp-Business-MCP|Diagnóstico: WhatsApp Business Tools MCP (Meta)]]]
-[[Auditoria-Tecnica-WhatsApp-Cloud-API|Auditoría Técnica: WhatsApp Cloud API en Backend]]]
-[[Auditoria-Meta-Public-Profile|Auditoría y Justificación: Permiso public_profile en Meta App Review]]]
-[[Auditoria-Meta-Public-Profile-App-Review|Auditoría QA Completa: Permiso public_profile en Meta App Review]]]
-[[Decision-Meta-App-Review-No-Requerido|Decisión: App Review de Meta no requerido (solo números propios)]]]
-[[Decision - Novedades y version en cada cambio|Decisión: novedades y versión en cada cambio]]]
-[[Guia-Despliegue-Test-WhatsApp|Guía Operativa: Despliegue y Prueba Test WhatsApp (Development)]]]
-[[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes y Backlog Priorizado]]]
-[[Hoja-de-Ruta-SLS-2026|Hoja de Ruta y Plan de Modernización]]]
- [[GeboArt.Dev/Guía de trabajo para agentes|Guía de trabajo común]]
- [[Proyectos|Todos los proyectos]]

---

## 1. Ficha Técnica del Proyecto

* **Repositorio:** `https://github.com/Kelor-Original-Clothing/SLS.git` (Rama activa: `development`)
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
-[[001-integracion-whatsapp-backend|ADR 001: Integración de WhatsApp Cloud API en Backend]]]
-[[002-externalizar-secretos-sql-smtp|ADR 002: Externalización de Secretos SQL, SMTP y WhatsApp]]]
-[[ADR 003 - Etiquetas de despacho multi-tamaño|ADR 003: Etiquetas de despacho multi-tamaño (parcial única, CSS en mm/pt por tamaño, impresión por iframe con @page dinámico, QR SVG; sin cambios de BD)]]] (04/12/2026, aprobado por el dueño)
-[[Implementacion - Etiquetas de despacho multi-tamaño|Implementación: Etiquetas de despacho multi-tamaño]]] (04/12/2026, F-01..F-10, 18/18 tests node, build OK, pendiente QA)
-[[Implementacion - Boton Nuevo notas de version|Implementación: botón Nuevo y notas de versión]]] (04/12/2026, v2.2.0, 53 tests C# y 32 node OK)

### Especificaciones Técnicas y Guías Operativas
-[[Spec - Etiquetas de despacho multi-tamaño|Spec: Etiquetas de despacho multi-tamaño (3x4, 4x4, 4x6 vertical) + No. Factura, Zona, Contenido, Notas]]] (04/12/2026, APROBADA por el dueño 04/12/2026)
-[[Spec - integracion-whatsapp-backend|Spec: Integración WhatsApp Cloud API en Backend]]]
-[[Hoja-de-Ruta-SLS-2026|Hoja de Ruta y Triage Operativo 24h]]]
-[[Guia-Despliegue-Test-WhatsApp|Guía Operativa: Despliegue y Prueba Test WhatsApp (Development)]]]
-[[Analisis - Liquidacion-Estado-Actual|Análisis: cómo funciona hoy la Liquidación (empresas y mensajeros) + riesgos]]] (03/12/2026)
- `Documentación/propuesta_tecnica_sls.md` (Propuesta técnica integral, estimaciones y presupuesto).

### Diseño UX
-[[UX - Etiquetas de despacho multi-tamaño|UX: Etiquetas de despacho multi-tamaño (3x4, 4x4, 4x6 verticales): wireframes, medidas para térmica 203 dpi, selector y vista previa]]] (04/12/2026, listo para el arquitecto)

### Fixes
-[[Fix - Scrollbar sidebar multinavegador|Fix: Scrollbar fina del menú lateral en todos los navegadores]]] (05/12/2026)
-[[Fix - Antiforgery Entrega Liquidacion|Fix: Antiforgery (CSRF) en POST de Entrega_Liquidacion]]] (05/12/2026)
-[[Fix - Liquidacion toggle No cobrar envios|Fix: Liquidación directa — toggle "No cobrar envios" y siempre ambos tipos (migración 009)]]] (05/12/2026)
-[[Fix - recepcion-asignada-temporal|Fix: Recepción de facturas ASIGNADA — temporal (migración 008)]]] (03/12/2026)
-[[Fix - liquidacion-montos-neto-negativo|Fix: Liquidación a empresas — "Los montos han cambiado" (migración 007)]]] (03/12/2026)
-[[Fix - Webhook-Meta-Verification|Fix: Verificación Webhook Meta]]]

### Calidad y Pruebas (QA)
-[[QA - Scrollbar sidebar multinavegador|QA: Scrollbar fina del menú lateral multinavegador]]] — APROBADO, 61/61 + node 10/10, build OK; reviewer LISTO PARA MERGE tras vuelta 2 (`@supports not selector(::-webkit-scrollbar)`); pendiente Ctrl+F5 visual.
-[[QA - Etiquetas de despacho multi-tamaño|QA: Etiquetas de despacho multi-tamaño]]] — APROBADO vuelta 3 (ajuste de diseño: aire entre campos + pie GRACIAS en 54/54, escalera sin activarse, sin regresión de truncado; 28 node + 51 C#, 54/54 PDF Chrome+Edge); pendiente checklist con etiquetadora real. v2.2.0.
-[[Review - Etiquetas de despacho multi-tamaño|Review: Etiquetas de despacho multi-tamaño]]] — APROBADO (0 Bloqueantes, 1 Mayor B-01 monto 3x4, 2 Menores iframe, 4 Nits).
-[[QA - Antiforgery Entrega Liquidacion|QA: Antiforgery en Entrega_Liquidacion]]] — APROBADO, 59/59, build OK, filtro 8/8 con HttpContext simulado; 2 hallazgos menores de UX ante 403.
-[[QA - Liquidacion toggle No cobrar envios|QA: Liquidación toggle No cobrar envios (migración 009)]]] — APROBADO (validación 3: botones btn-check Domicilio/Nacionales, v2.3.1; 66/66, node 45/45, build OK).
-[[QA - recepcion-asignada-temporal|QA: Recepción ASIGNADA temporal (migración 008)]]] — APROBADO vuelta 2, 46/46.
-[[QA - liquidacion-montos-neto-negativo|QA: Liquidación montos neto negativo (migración 007)]]] — APROBADO, 41/41.
-[[QA - Externalizar-Secretos-SQL-SMTP|QA: Externalización de Secretos SQL, SMTP y WhatsApp]]] (29/29 pruebas unitarias, higiene CI sobre 117 archivos y validación empírica `CapaDatos.Conexion` en .NET Framework 4.7.2).
-[[QA - Despliegue-Test-WhatsApp-Development|QA: Despliegue Test WhatsApp (Development)]]] (25/25 pruebas unitarias y validación de paquete `Publish-Test\`).
-[[QA - integracion-whatsapp-backend|QA: Integración WhatsApp Cloud API en Backend]]] (Certificación QA inicial: 15 casos Gherkin aprobados, 0 defectos).

---

## 3. Estado Operativo Actual (Corte 02/11/2026)

- **Fase 0 (Meta Setup & Backend WhatsApp):** Código C#, Webhook criptográfico HMAC-SHA256, cliente HTTP Graph API v20.0, base de datos y pruebas unitarias 100% completados. Pendiente inyección de credenciales productivas y test de primer mensaje (Issue #11).
- **Core Logístico y Frontend:** En operación diaria. Detectada necesidad de optimización de flujo de etiqueta en facturación (Issue #16) y remediación de sincronización de pagos (Issue #2).
- **Zonas y Liquidación:** Bloqueo identificado en cálculo de mensajeros por falta de Stored Procedure (Issue #14).
