---
tipo: diagnostico-cliente
proyecto: Smart Logic Solutions (SLS)
empresa: Kelor Original Clothing / GeboArt.Dev
etapa: R - Revelacion
fecha: 2026-11-02
estado: consolidado
tags: [geboart-dev, sls, diagnostico, revelacion, propuesta, auditoria]
---

# Perfil del Cliente y Diagnóstico 360° — Smart Logic Solutions (SLS)

## 1. Resumen Ejecutivo de la Cuenta y Propuesta Formal
- **Documento Contractual Base:** `PDMW2600000006 - Smart Logistic Solution.pdf` (09/07/2026, 13 págs, GeboArt.Dev).
- **Modelo de Negocio:** Logística B2B2C para entregas locales y nacionales con SLA estricto de **3 horas** y tiempo de primer contacto al destinatario inferior a **1 hora**.
- **Inversión y Condiciones Comerciales:**
  - **Precio Especial SLS:** USD $7,950 (Precio estándar de lista: USD $11,300).
  - **Mantenimiento Mensual Recurrente:** USD $650 / mes (inicia tras 30 días de garantía post-despliegue).
  - **Condición de Inicio:** Anticipo del 50% o primeras cuotas del plan financiado seleccionado.
  - **Gastos Excluidos a Cargo de SLS:** Costos por conversación de Meta Cloud API, Google Maps Geocoding API, dominios y servidores.
- **Hoja de Ruta:** 148 horas hombre de ingeniería distribuidas en 7 fases (Fases 0 a 6), proyectadas en 14 semanas calendario.

---

## 2. Inventario de lo Realizado hasta la Fecha

### A. Ingeniería de Software y Backend
- **ADR 001 Aprobado (`docs/adr/001-integracion-whatsapp-backend.md`):** Arquitectura híbrida desacoplada sobre el monolito ASP.NET MVC 5 (.NET Framework 4.7.2) con Dapper y SQL Server (`site4now.net`).
- **Pasarela Backend de WhatsApp Cloud API (100% en código - Issue #18):**
  - Webhook seguro (`/webhook/whatsapp`) con validación de handshake (`hub.challenge`) y firma criptográfica `X-Hub-Signature-256` en tiempo constante.
  - Deduplicación estricta por idempotencia con índice único en base de datos.
  - DTOs de serialización/deserialización para texto, botones interactivos y geolocalización GPS.
  - Cliente saliente `WhatsAppClientService` para consumo de Graph API v20.0 (`coordinacion_entrega`, `encuesta_nps` y texto libre).
- **Script SQL DDL (`Scripts/001_Tablas_Procedimientos_WhatsApp.sql`):** 3 tablas creadas (`SLS_WhatsApp_Idempotencia`, `SLS_WhatsApp_Mensajes`, `SLS_WhatsApp_Logs`) y 5 Stored Procedures optimizados.
- **Certificación QA (`docs/qa/integracion-whatsapp-backend.md`):** Suite de 20 pruebas unitarias aprobadas, cobertura de criterios Gherkin al 100%, 0 errores y 0 warnings en MSBuild.

### B. Frontend y Operativa Inmediata
- **Quick-Win Completado (Issue #16):** Automatización de apertura inmediata de la vista previa e impresión de etiquetas al procesar facturas en `Home_Empresas.js`.

---

## 3. Estado de Issues y Backlog en Repositorio GitHub

| Issue | Descripción | Estado | Prioridad / Impacto |
|:---|:---|:---:|:---:|
| **#18** | feat(whatsapp): backend pasarela Meta Cloud API | **Cerrado ✅** | Core Backend WhatsApp |
| **#16** | Vista previa automática de etiqueta al procesar factura | **Cerrado ✅** | P0 (Frontend Quick-Win) |
| **#11** | Configurar número de prueba y enviar 1er mensaje test (Fase 0) | **Pendiente ⏸️** | P1 (Crítico / Bloqueado por credenciales) |
| **#2** | Error sincronización facturas pagadas (Maya/Kelor hacia SLS) | **Pendiente ⏸️** | P1 (Bug Core Financiero) |
| **#14** | Procedimiento cálculo de recargo por zona especial mensajero | **Pendiente ⏸️** | P2 (Blocker Base de Datos) |
| **#13** | Registro y validación de transferencias en recepción | **Pendiente** | P2 (Feature Backend/UI) |
| **#15** | Autorregistro de empresas con código OTP por correo | **Pendiente** | P3 (Feature Full-Stack) |
| **#1** | Módulo de zonas especiales de mensajería (Fase 2) | **Pendiente** | P3 (Feature Arquitectura) |
| **#5** | Algoritmo de rutas rotativas por zonas (Fase 2) | **Pendiente** | P4 (Optimización Algorítmica) |

---

## 4. Requerimientos Críticos para Continuar los Próximos Pasos

### 🛑 Dependencias Externas / Bloqueos del Cliente (Fase 0)
1. **Documentación Legal de SLS:** RNC, Registro Mercantil o factura corporativa a nombre legal de "Smart Logic Solutions" para verificación formal de la WABA en Meta Business Manager.
2. **Línea Telefónica Exclusiva:** Número telefónico nuevo (SIM o virtual) sin cuentas activas previas de WhatsApp.
3. **Método de Pago en Meta:** Tarjeta de crédito corporativa vinculada a Meta Business Platform para saldo de conversaciones.
4. **Aprobación de Copys de Plantillas:** Visto bueno formal de las plantillas `coordinacion_entrega` y `encuesta_nps`.
5. **Formalización Contractual:** Confirmación del plan comercial (pago único con 5% dto. o financiamiento) y recepción del anticipo del 50%.
6. **API Key de Google Maps:** Llave con facturación activa para geocodificación de direcciones en Fase 2.

### 🛠️ Acciones Técnicas Inmediatas
1. **Migración SQL en Staging/Producción:** Ejecutar `Scripts/001_Tablas_Procedimientos_WhatsApp.sql` en SQL Server remoto (`site4now.net`).
2. **Parametrización de Secretos:** Configurar en `Web.config` las credenciales finales de Meta (`VerifyToken`, `AppSecret`, `AccessToken`, `PhoneNumberId`).
3. **Despacho del Sprint Técnico Inmediato:**
   - Resolver bug core de sincronización de pagos (Issue #2).
   - Implementar Stored Procedure y método Dapper de liquidación de zonas especiales (Issue #14).

