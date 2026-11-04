---
tipo: adr
proyecto: Smart Logic Solutions (SLS)
estado: aprobado
fecha: 2026-10-16
tags: [geboart-dev, sls, adr, whatsapp, meta-api, backend]
---

# ADR 001: Integración de WhatsApp Cloud API en Backend (SLS)

**Estado:** Aprobado en modo continuo  
**Fecha:** 2026-10-16  
**Autor:** Software Architect (equipo-dev)  
**Proyecto:** Smart Logic Solutions (SLS)  
**Stack Base:** ASP.NET MVC 5 (.NET Framework 4.7.2), C#, Dapper, Microsoft SQL Server, Newtonsoft.Json  

---

## 1. Contexto y Problema

Smart Logic Solutions (SLS) opera bajo un modelo logístico B2B2C con un SLA de entrega de 3 horas. Actualmente, el contacto con los destinatarios finales depende de procesos manuales propensos a demoras que comprometen el cumplimiento del servicio.

Para solventar esta limitación, la especificación técnica establece la necesidad de implementar una pasarela bidireccional automatizada con Meta WhatsApp Cloud API (Graph API v20.0).

---

## 2. Decisión Arquitectónica

Se adoptó una **Arquitectura Híbrida Desacoplada** dentro del monolito existente en ASP.NET MVC 5 (.NET Framework 4.7.2), estructurada en 4 capas:

1. **CapaPresentacionAdmin:** `WhatsAppWebhookController` (hereda de `Controller` directo para evitar redirección de sesión de `BaseController`), mapeado a `/webhook/whatsapp`.
2. **CapaNegocio:** `CN_WhatsApp` (validación de firma criptográfica `X-Hub-Signature-256` en tiempo constante, descarte por idempotencia, orquestación) y `WhatsAppClientService` (`HttpClient` estático reutilizable para Graph API v20.0).
3. **CapaDatos:** `CD_WhatsApp` (persistencia Dapper en tablas `SLS_WhatsApp_Idempotencia`, `SLS_WhatsApp_Mensajes`, `SLS_WhatsApp_Logs`).
4. **CapaEntidad:** `WhatsApp_DTOs` (contratos tipados para webhooks, estados y requests salientes).

---

## 3. Estado de Ejecución
- **Código y Tests:** 100% implementados y verificados con 15 pruebas unitarias exitosas (0 defectos).
- **Pendiente Operativo:** Despliegue de script DDL en base de datos y suministro de claves de Meta (Issue #11).

[[GeboArt.Dev/Proyectos/SLS/SLS|← Volver al Índice de SLS]]
