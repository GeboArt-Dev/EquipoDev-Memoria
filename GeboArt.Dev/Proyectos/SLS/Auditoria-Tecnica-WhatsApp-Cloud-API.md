---
tipo: auditoria-tecnica
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-11-06
responsable: backend-dev
referencias: [docs/adr/001-integracion-whatsapp-backend.md, docs/specs/integracion-whatsapp-backend.md, docs/qa/integracion-whatsapp-backend.md]
tags: [sls, meta, whatsapp-cloud-api, auditoria, backend, seguridad]
---

# Auditoría Técnica: Estado de Integración de WhatsApp Cloud API (SLS)

## 1. Semáforos de Estado General

| Componente | Semáforo | Estado Actual | Observaciones |
|---|:---:|---|---|
| **Credenciales y Tokens** | 🟡 | **Parcialmente Configurado** | `WhatsApp_VerifyToken` generado y seguro. Claves sensibles (`AppSecret`, `AccessToken`, `PhoneNumberId`) con placeholders en espera de aprovisionamiento en Meta. |
| **Calidad y Estado del Número** | 🔴 | **No Configurado / Sin Registrar** | Sin ID de teléfono de producción registrado. No es posible consultar Graph API hasta aprovisionar la línea corporativa (Issue #11). |
| **Configuración WABA** | 🔴 | **Bloqueada por Verificación** | Meta exige verificación empresarial y eliminación de correos `@gmail.com` a favor de dominio corporativo `@slsrd.com` (Issue #19 y #20). |
| **Controlador de Webhook Backend** | 🟢 | **100% Operativo y Certificado** | Controlador `WhatsAppWebhookController`, validación HMAC-SHA256 en tiempo constante, idempotencia Dapper y 20/20 tests en PASS. |
| **Infraestructura y Rutas** | 🟡 | **Desacoplamiento Pendiente** | Ruta `/webhook/whatsapp` lista; pendiente despliegue bajo `admin.slsrd.com` (Issue #23) antes de registrar en Meta Console. |

---

## 2. Inspección de Parámetros y Configuración en SLS

Análisis de `CapaPresentacionAdmin/Web.config` (Líneas 18-24):

```xml
<!-- WhatsApp Cloud API Configuration -->
<add key="WhatsApp_VerifyToken" value="SLS_MetaVerify_2026_40f5015e9c824d84a38659704b7a1cf0" />
<add key="WhatsApp_AppSecret" value="CONFIGURAR_APP_SECRET_META" />
<add key="WhatsApp_AccessToken" value="CONFIGURAR_SYSTEM_USER_ACCESS_TOKEN" />
<add key="WhatsApp_PhoneNumberId" value="CONFIGURAR_PHONE_NUMBER_ID" />
<add key="WhatsApp_ApiVersion" value="v20.0" />
```

### Inventario de Parámetros
- `WhatsApp_VerifyToken`: **Configurado y Seguro** (`SLS_MetaVerify_2026_40f5015e...`). Alta entropía (64 bits hex).
- `WhatsApp_AppSecret`: **Pendiente** (`CONFIGURAR_APP_SECRET_META`).
- `WhatsApp_AccessToken`: **Pendiente** (`CONFIGURAR_SYSTEM_USER_ACCESS_TOKEN`). Debe ser un *System User Permanent Token* sin expiración.
- `WhatsApp_PhoneNumberId`: **Pendiente** (`CONFIGURAR_PHONE_NUMBER_ID`).
- `WhatsApp_ApiVersion`: **Configurado** (`v20.0`).
- `WhatsApp_WabaId` / `WhatsApp_AppId`: No presentes en `Web.config`; recomendada su parametrización opcional para trazabilidad en llamadas MCP/Graph API.

---

## 3. Estado de Meta Graph API v20.0 / v21.0

Dado que `WhatsApp_PhoneNumberId`, `WhatsApp_AccessToken` y `WabaId` se encuentran actualmente en estado de placeholder (`CONFIGURAR_...`), las llamadas HTTP directas a Graph API (`/v20.0/{phone_number_id}` y `/v20.0/{waba_id}`) se encuentran deshabilitadas para prevenir errores de autenticación (OAuthException 190) y no alterar cuotas de la plataforma.

### Causa Raíz del Bloqueo en Meta
Según la auditoría de incidencias GitHub y el centro de seguridad de Meta Business Platform:
1. **Issue #19:** Meta emitió una notificación crítica de "Acción Requerida" exigiendo desvincular 3 cuentas con correos públicos (`@gmail.com`) y sustituirlas por cuentas de dominio corporativo (`@slsrd.com`). Hasta no completar este paso, las solicitudes de revisión de la App (`whatsapp_business_messaging`, `public_profile`, `whatsapp_business_management`) permanecen en estado "No enviada".
2. **Issue #11:** La configuración del número de prueba y el envío del primer mensaje de test se encuentra bloqueado por la falta de verificación de Meta.

---

## 4. Auditoría Técnica de Código Backend en SLS

### 4.1 Handshake GET (Verificación de Webhook)
- **Ubicación:** `CapaPresentacionAdmin/Controllers/WhatsAppWebhookController.cs` (Líneas 21-38).
- **Ruta Registrada:** `GET /webhook/whatsapp` vía `RouteConfig.cs`.
- **Implementación:**
  - Extrae `hub.mode`, `hub.verify_token` y `hub.challenge`.
  - Compara `hub.mode == "subscribe"` y `hub.verify_token == WhatsApp_VerifyToken`.
  - Retorna HTTP 200 con `hub.challenge` plano (`text/plain`, UTF-8).
  - Rechaza con HTTP 403 Forbidden ante cualquier discrepancia.
  - **Aislamiento de Sesión:** Hereda de `System.Web.Mvc.Controller` (no de `BaseController`), garantizando que no existan redirecciones 302 hacia `/Acceso/Index` provocadas por `SessionHelper`.

### 4.2 Recepción POST y Criptografía HMAC-SHA256
- **Ubicación:** `WhatsAppWebhookController.cs` (Líneas 43-104) y `CapaNegocio/CN_WhatsApp.cs` (Líneas 18-80).
- **Implementación:**
  - Lee el flujo binario crudo `Request.InputStream` sin mutaciones.
  - Valida el encabezado `X-Hub-Signature-256` extrayendo el prefijo `sha256=`.
  - Calcula HMAC-SHA256 usando `WhatsApp_AppSecret`.
  - **Mitigación de Timing Attacks:** Implementa `CompararEnTiempoConstante` mediante acumulador de disyunción bit a bit (`diff |= a[i] ^ b[i]`), impidiendo ataques por análisis de tiempos de respuesta.
  - Si la firma no coincide o está ausente, rechaza inmediatamente con HTTP 401 Unauthorized y persiste un log en `SLS_WhatsApp_Logs`.

### 4.3 Deduplicación e Idempotencia por `message_id`
- **Ubicación:** `CapaNegocio/CN_WhatsApp.cs` (Líneas 107-120), `CapaDatos/CD_WhatsApp.cs`, `Scripts/001_Tablas_Procedimientos_WhatsApp.sql`.
- **Implementación:**
  - Base de Datos: Índice único no clusterizado `UQ_SLS_WhatsApp_Idempotencia_MensajeId` sobre `SLS_WhatsApp_Idempotencia(MensajeId)`.
  - Stored Procedure: `sp_SLS_WhatsApp_Idempotencia_VerificarOInsertar` con aislamiento transaccional y bloque `TRY...CATCH`.
  - Comportamiento: Si un mensaje reintentado por Meta ya fue procesado, se descarta silenciosamente la duplicación de negocio y se retorna HTTP 200 OK a Meta para cancelar la cola de reintentos.

### 4.4 Procesamiento Multicanal y Saliente
- **Texto Libre:** Registrado en historial `SLS_WhatsApp_Mensajes`.
- **Botones Interactivos:** Reconocimiento de `CONFIRMA_ENTREGA_OK` y actualización automática de estado de entrega en `Factura_Delivery`.
- **Geolocalización GPS:** Extracción y validación de coordenadas (rango -90/90 lat, -180/180 lng) con precisión `decimal(10, 7)` en SQL y C#, asociándolas al número telefónico del cliente.
- **Cliente Saliente:** `WhatsAppClientService.cs` implementa envíos outbound mediante `HttpClient` estático y tipado para `coordinacion_entrega`, `encuesta_nps` y texto libre.

### 4.5 Certificación de Pruebas Unitarias
Ejecución en consola de `WhatsAppUnitTests.exe`:
- **Resultado:** 20/20 pruebas en **PASS** (100% de éxito, 0 defectos, 0 advertencias).
- Cobertura completa de HU-01 a HU-06.

---

## 5. Próximos Pasos Técnicos para Pase a Producción

1. **[F0-08 / Issue #23] Desacoplamiento de Subdominio en Hosting (Site4Now / IIS):**
   - Habilitar subdominio `admin.slsrd.com` con certificado SSL (Let's Encrypt).
   - Registrar la URL definitiva en Meta Console: `https://admin.slsrd.com/webhook/whatsapp`.
   - Garantiza que el futuro frontend en Next.js sobre `slsrd.com` (Fase 4) no intercepte los webhooks.
2. **[F0-06 / Issue #19 y #20] Superación de Verificación de Meta Business:**
   - Crear buzón corporativo bajo `@slsrd.com` para la administración técnica en Meta.
   - Invitar y confirmar el nuevo administrador en Meta Business Portfolio.
   - Desvincular las 3 cuentas `@gmail.com` según la exigencia de Meta.
   - Enviar a revisión los permisos `whatsapp_business_messaging` y `whatsapp_business_management`.
3. **[F0-05 / Issue #11] Aprovisionamiento de Línea y Token Permanente:**
   - Registrar la línea telefónica exclusiva de SLS en el portal de WhatsApp Cloud API.
   - Generar un *System User Access Token* de larga duración/permanente con roles de mensajería.
   - Obtener el `Phone Number ID` y el `App Secret` de la aplicación de Meta.
4. **Despliegue de Base de Datos Remota:**
   - Ejecutar `Scripts/001_Tablas_Procedimientos_WhatsApp.sql` sobre la base de datos de producción en `SQL5083.site4now.net` (`SLS_WhatsApp_Idempotencia`, `SLS_WhatsApp_Mensajes`, `SLS_WhatsApp_Logs`).
5. **Parametrización Segura en Producción:**
   - Reemplazar en el `Web.config` desplegado en IIS los placeholders con los valores reales generados.
6. **Validación End-to-End en Vivo:**
   - Ejecutar prueba de verificación GET ("Verificar y guardar" en Meta Developer Console).
   - Suscribir el evento `messages`.
   - Disparar mensaje de prueba saliente vía `WhatsAppClientService.EnviarPlantillaCoordinacionAsync` hacia número de staging.
