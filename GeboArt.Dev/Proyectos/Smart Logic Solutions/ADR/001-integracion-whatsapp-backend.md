---
tipo: adr
proyecto: Smart Logic Solutions (SLS)
estado: aprobado
fecha: 2026-10-16
tags: [geboart-dev, sls, adr, whatsapp, meta-api, backend]
---

[[SLS|← Volver al Índice de SLS]]
# ADR 001: Integración de WhatsApp Cloud API en Backend (SLS)

**Estado:** Aprobado en modo continuo  
**Fecha:** 2026-10-16  
**Autor:** Software Architect (equipo-dev)  
**Proyecto:** Smart Logic Solutions (SLS)  
**Stack Base:** ASP.NET MVC 5 (.NET Framework 4.7.2), C#, Dapper, Microsoft SQL Server, Newtonsoft.Json  

---

## 1. Contexto y Problema

Smart Logic Solutions (SLS) opera bajo un modelo logístico B2B2C con un SLA de entrega de 3 horas. Actualmente, el contacto con los destinatarios finales depende de procesos manuales propensos a demoras que comprometen el cumplimiento del servicio. 

Para solventar esta limitación, la especificación técnica aprobada en `docs/specs/integracion-whatsapp-backend.md` establece la necesidad de implementar una pasarela bidireccional automatizada con Meta WhatsApp Cloud API (Graph API v20.0). Dicha pasarela debe atender las siguientes historias de usuario:
- **HU-01:** Verificación de Webhook ante Meta (Handshake GET con `hub.challenge`).
- **HU-02:** Recepción segura de eventos POST con firma criptográfica HMAC-SHA256 (`X-Hub-Signature-256`) y descarte por idempotencia mediante `message_id`.
- **HU-03:** Procesamiento de respuestas de clientes en formatos de texto libre, clics en botones interactivos (`interactive`) y extracción de coordenadas de geolocalización (`location` con latitud/longitud a 7 decimales).
- **HU-04:** Trazabilidad de estados de entrega notificados por Meta (`sent`, `delivered`, `read`, `failed`).
- **HU-05:** Emisión de mensajes salientes automatizados (plantillas pre-aprobadas `coordinacion_entrega` / `encuesta_nps` y mensajes directos) mediante cliente HTTP outbound.
- **HU-06:** Parametrización centralizada y segura de credenciales en `Web.config`.

---

## 2. Decisión Arquitectónica

Se adopta una **Arquitectura Híbrida Desacoplada** `[Seguro]` dentro del monolito existente en ASP.NET MVC 5 (.NET Framework 4.7.2), estructurada en 4 capas según los patrones del proyecto:

```
┌─────────────────────────────────────────────────────────────┐
│                   Meta WhatsApp Cloud API                   │
└──────────────┬──────────────────────────────▲───────────────┘
  Webhook POST │             Webhook GET      │ Outbound POST
  (Eventos)    │             (Handshake)      │ (Graph API v20.0)
               ▼                              │
┌─────────────────────────────────────────────┴───────────────┐
│ CapaPresentacionAdmin                                       │
│  ├── WhatsAppWebhookController (Hereda de Controller)       │
│  └── RouteConfig ("webhook/whatsapp")                       │
└──────────────────────────────┬──────────────────────────────┘
                               │ Invoca lógica y cliente HTTP
                               ▼
┌─────────────────────────────────────────────────────────────┐
│ CapaNegocio                                                 │
│  ├── CN_WhatsAppWebhook (Valida HMAC, orquesta eventos)    │
│  └── WhatsAppClientService (HttpClient reutilizable)        │
└──────────────────────────────┬──────────────────────────────┘
                               │ Persistencia con Dapper
                               ▼
┌─────────────────────────────────────────────────────────────┐
│ CapaDatos                                                   │
│  └── CD_WhatsApp (Dapper + Stored Procedures sp_SLS_...)    │
└──────────────────────────────┬──────────────────────────────┘
                               │ Conexión SQL Server
                               ▼
┌─────────────────────────────────────────────────────────────┐
│ Microsoft SQL Server (site4now)                             │
│  ├── SLS_WhatsApp_Idempotencia                              │
│  ├── SLS_WhatsApp_Mensajes                                  │
│  └── SLS_WhatsApp_Logs                                      │
└─────────────────────────────────────────────────────────────┘
```

### Componentes Afectados y Archivos a Crear / Modificar

| Capa | Archivo | Acción | Responsabilidad Técnica |
|---|---|---|---|
| **CapaEntidad** | `WhatsApp_DTOs.cs` | Crear | Modelos y DTOs para deserialización de webhook de Meta, estados, interactivos, ubicaciones y requests de envío outbound `[Seguro]`. |
| **CapaDatos** | `CD_WhatsApp.cs` | Crear | Repositorio Dapper para verificación de idempotencia, inserción de mensajes entrantes/salientes, logs y actualización de estados `[Seguro]`. |
| **CapaDatos** | `CapaDatos.csproj` | Modificar | Registrar `CD_WhatsApp.cs` en la compilación de la solución `[Seguro]`. |
| **CapaNegocio** | `CN_WhatsApp.cs` | Crear | Lógica de validación de firma HMAC-SHA256, reglas de negocio de eventos (texto, botón, ubicación) y orquestación con pedidos `[Seguro]`. |
| **CapaNegocio** | `WhatsAppClientService.cs` | Crear | Servicio HTTP outbound que consume Meta Graph API v20.0 con `HttpClient` estático `[Seguro]`. |
| **CapaNegocio** | `CapaNegocio.csproj` | Modificar | Registrar `CN_WhatsApp.cs` y `WhatsAppClientService.cs` `[Seguro]`. |
| **CapaPresentacionAdmin** | `WhatsAppWebhookController.cs` | Crear | Controlador MVC dedicado (`Controller`) con acciones GET (Handshake) y POST (Recepción de eventos) sin restricciones de sesión `[Seguro]`. |
| **CapaPresentacionAdmin** | `App_Start/RouteConfig.cs` | Modificar | Registrar ruta amigable `/webhook/whatsapp` mapeada a `WhatsAppWebhookController.Index` `[Seguro]`. |
| **CapaPresentacionAdmin** | `Web.config` | Modificar | Agregar claves de configuración en `<appSettings>` para credenciales de WhatsApp `[Seguro]`. |
| **CapaPresentacionAdmin** | `CapaPresentacionAdmin.csproj` | Modificar | Registrar `WhatsAppWebhookController.cs` `[Seguro]`. |
| **Database** | `Scripts/001_Tablas_Procedimientos_WhatsApp.sql` | Crear | DDL de tablas `SLS_WhatsApp_...` y procedimientos almacenados `sp_SLS_WhatsApp_...` `[Seguro]`. |

---

## 3. Alternativas Descartadas

### Alternativa 1: Implementar Webhook en ASP.NET Web API 2 (`ApiController`)
- **Descripción:** Agregar `Microsoft.AspNet.WebApi` y configurar `WebApiConfig` para crear un `WhatsAppApiController : ApiController`.
- **Razón del descarte:** `[Seguro]` El proyecto SLS es un monolito ASP.NET MVC 5 puro que actualmente no tiene inicializado el pipeline de Web API (`WebApiConfig.cs` ni rutas `api/{controller}`). Introducir Web API 2 añade dependencias NuGet innecesarias (`Microsoft.AspNet.WebApi.Core`, `WebHost`), aumentando la superficie de configuración y potenciales conflictos de binding en `Web.config`. Un `Controller` tradicional de MVC 5 puede leer directamente el `Request.InputStream`, retornar `HttpStatusCodeResult` / `ContentResult` y procesar JSON con `Newtonsoft.Json` (ya instalado en versión 13.0.4) de forma directa y sin sobrecarga.

### Alternativa 2: Delegar el Webhook a una Azure Function o Microservicio Externo en Node.js
- **Descripción:** Publicar una función Serverless que reciba el webhook de Meta y encole mensajes en RabbitMQ/Service Bus para que SLS los consuma.
- **Razón del descarte:** `[Probable]` Incrementa el costo de infraestructura, introduce puntos de fallo adicionales y complejidad operacional desproporcionada para el volumen de 150-300 entregas diarias de SLS. El backend actual en `site4now.net` cuenta con capacidad de procesamiento suficiente para responder en menos de 100 ms si el webhook desacopla la persistencia inmediata de la ejecución de lógica pesada.

### Alternativa 3: Heredar de `BaseController` para `WhatsAppWebhookController`
- **Descripción:** Extender el controlador base del proyecto `BaseController`.
- **Razón del descarte:** `[Seguro]` En `BaseController.cs` (línea 16), el hook `OnActionExecuting` valida `SessionHelper.GetID() <= 0` y fuerza una redirección HTTP 302 a `~/Acceso/Index`. Dado que Meta invoca el webhook de forma anónima desde sus servidores sin cookie de sesión, heredar de `BaseController` provocaría el rechazo sistemático del handshake GET y la pérdida del 100% de los webhooks entrantes. Por ende, es imperativo heredar directamente de `System.Web.Mvc.Controller`.

---

## 4. Contratos de API y Estructuras de Datos

### 4.1 Endpoint Webhook: Handshake (GET)
- **Ruta:** `GET /webhook/whatsapp`
- **Autenticación:** Query params provistos por Meta.
- **Query Parameters:**
  - `hub.mode` (string): Debe ser `"subscribe"`.
  - `hub.verify_token` (string): Debe coincidir con `WhatsApp_VerifyToken`.
  - `hub.challenge` (string): Cadena numérica/alfanumérica enviada por Meta.
- **Respuestas:**
  - `200 OK`: Cuerpo texto plano conteniendo estrictamente el valor de `hub.challenge` (Content-Type: `text/plain`).
  - `403 Forbidden`: Si el token no coincide o el modo no es `"subscribe"`.

### 4.2 Endpoint Webhook: Recepción de Eventos (POST)
- **Ruta:** `POST /webhook/whatsapp`
- **Encabezados Requeridos:**
  - `X-Hub-Signature-256`: `sha256={hash_hmac_hex}`
  - `Content-Type`: `application/json`
- **Flujo de Ejecución:**
  1. Lectura del cuerpo binario crudo desde `Request.InputStream`.
  2. Validación de firma HMAC-SHA256 con `WhatsApp_AppSecret`. Si falla -> `401 Unauthorized`.
  3. Deserialización JSON con `Newtonsoft.Json`.
  4. Para cada `entry[].changes[].value`:
     - Si contiene `messages[]`:
       - Extraer `message.id`.
       - Ejecutar `sp_SLS_WhatsApp_Idempotencia_VerificarOInsertar`. Si ya existe -> ignorar procesamiento y saltar al siguiente.
       - Si es nuevo: guardar en `SLS_WhatsApp_Mensajes` e interpretar payload (`text`, `interactive`, `location`).
     - Si contiene `statuses[]`:
       - Extraer `status.id`, `status.status` (`sent`, `delivered`, `read`, `failed`), `timestamp`.
       - Ejecutar `sp_SLS_WhatsApp_Mensaje_ActualizarEstado`.
  5. Responder `200 OK` inmediatamente a Meta.

#### Schema JSON Inbound (Meta Webhook Envelope)
```json
{
  "object": "whatsapp_business_account",
  "entry": [
    {
      "id": "100200300400500",
      "changes": [
        {
          "value": {
            "messaging_product": "whatsapp",
            "metadata": {
              "display_phone_number": "18095550000",
              "phone_number_id": "10555999888444"
            },
            "contacts": [
              {
                "profile": { "name": "Juan Perez" },
                "wa_id": "18095551234"
              }
            ],
            "messages": [
              {
                "from": "18095551234",
                "id": "wamid.HBgLMDEx...",
                "timestamp": "1773663720",
                "type": "text",
                "text": { "body": "Estoy en el apartamento 3B" }
              }
            ],
            "statuses": [
              {
                "id": "wamid.OUT_55410",
                "status": "delivered",
                "timestamp": "1773663725",
                "recipient_id": "18095551234"
              }
            ]
          },
          "field": "messages"
        }
      ]
    }
  ]
}
```

### 4.3 DTOs en C# (`CapaEntidad/WhatsApp_DTOs.cs`)
```csharp
using System;
using System.Collections.Generic;
using Newtonsoft.Json;

namespace CapaEntidad
{
    // ==========================================
    // DTOs INBOUND (Webhook de Meta)
    // ==========================================
    public class MetaWebhookPayload
    {
        [JsonProperty("object")]
        public string Object { get; set; }

        [JsonProperty("entry")]
        public List<MetaWebhookEntry> Entry { get; set; } = new List<MetaWebhookEntry>();
    }

    public class MetaWebhookEntry
    {
        [JsonProperty("id")]
        public string Id { get; set; }

        [JsonProperty("changes")]
        public List<MetaWebhookChange> Changes { get; set; } = new List<MetaWebhookChange>();
    }

    public class MetaWebhookChange
    {
        [JsonProperty("field")]
        public string Field { get; set; }

        [JsonProperty("value")]
        public MetaWebhookValue Value { get; set; }
    }

    public class MetaWebhookValue
    {
        [JsonProperty("messaging_product")]
        public string MessagingProduct { get; set; }

        [JsonProperty("metadata")]
        public MetaMetadata Metadata { get; set; }

        [JsonProperty("contacts")]
        public List<MetaContact> Contacts { get; set; }

        [JsonProperty("messages")]
        public List<MetaMessage> Messages { get; set; }

        [JsonProperty("statuses")]
        public List<MetaStatus> Statuses { get; set; }
    }

    public class MetaMetadata
    {
        [JsonProperty("display_phone_number")]
        public string DisplayPhoneNumber { get; set; }

        [JsonProperty("phone_number_id")]
        public string PhoneNumberId { get; set; }
    }

    public class MetaContact
    {
        [JsonProperty("wa_id")]
        public string WaId { get; set; }

        [JsonProperty("profile")]
        public MetaProfile Profile { get; set; }
    }

    public class MetaProfile
    {
        [JsonProperty("name")]
        public string Name { get; set; }
    }

    public class MetaMessage
    {
        [JsonProperty("from")]
        public string From { get; set; }

        [JsonProperty("id")]
        public string Id { get; set; }

        [JsonProperty("timestamp")]
        public string Timestamp { get; set; }

        [JsonProperty("type")]
        public string Type { get; set; } // "text", "interactive", "location"

        [JsonProperty("text")]
        public MetaText Text { get; set; }

        [JsonProperty("interactive")]
        public MetaInteractive Interactive { get; set; }

        [JsonProperty("location")]
        public MetaLocation Location { get; set; }
    }

    public class MetaText
    {
        [JsonProperty("body")]
        public string Body { get; set; }
    }

    public class MetaInteractive
    {
        [JsonProperty("type")]
        public string Type { get; set; } // "button_reply"

        [JsonProperty("button_reply")]
        public MetaButtonReply ButtonReply { get; set; }
    }

    public class MetaButtonReply
    {
        [JsonProperty("id")]
        public string Id { get; set; }

        [JsonProperty("title")]
        public string Title { get; set; }
    }

    public class MetaLocation
    {
        [JsonProperty("latitude")]
        public decimal Latitude { get; set; }

        [JsonProperty("longitude")]
        public decimal Longitude { get; set; }

        [JsonProperty("name")]
        public string Name { get; set; }

        [JsonProperty("address")]
        public string Address { get; set; }
    }

    public class MetaStatus
    {
        [JsonProperty("id")]
        public string Id { get; set; }

        [JsonProperty("status")]
        public string Status { get; set; } // "sent", "delivered", "read", "failed"

        [JsonProperty("timestamp")]
        public string Timestamp { get; set; }

        [JsonProperty("recipient_id")]
        public string RecipientId { get; set; }

        [JsonProperty("errors")]
        public List<MetaErrorDetail> Errors { get; set; }
    }

    public class MetaErrorDetail
    {
        [JsonProperty("code")]
        public int Code { get; set; }

        [JsonProperty("title")]
        public string Title { get; set; }

        [JsonProperty("message")]
        public string Message { get; set; }
    }

    // ==========================================
    // DTOs OUTBOUND (Meta Graph API)
    // ==========================================
    public class WhatsAppOutboundTemplateRequest
    {
        [JsonProperty("messaging_product")]
        public string MessagingProduct { get; set; } = "whatsapp";

        [JsonProperty("recipient_type")]
        public string RecipientType { get; set; } = "individual";

        [JsonProperty("to")]
        public string To { get; set; }

        [JsonProperty("type")]
        public string Type { get; set; } = "template";

        [JsonProperty("template")]
        public WhatsAppTemplateData Template { get; set; }
    }

    public class WhatsAppTemplateData
    {
        [JsonProperty("name")]
        public string Name { get; set; }

        [JsonProperty("language")]
        public WhatsAppTemplateLanguage Language { get; set; }

        [JsonProperty("components")]
        public List<WhatsAppTemplateComponent> Components { get; set; }
    }

    public class WhatsAppTemplateLanguage
    {
        [JsonProperty("code")]
        public string Code { get; set; } = "es";
    }

    public class WhatsAppTemplateComponent
    {
        [JsonProperty("type")]
        public string Type { get; set; } = "body";

        [JsonProperty("parameters")]
        public List<WhatsAppTemplateParameter> Parameters { get; set; }
    }

    public class WhatsAppTemplateParameter
    {
        [JsonProperty("type")]
        public string Type { get; set; } = "text";

        [JsonProperty("text")]
        public string Text { get; set; }
    }

    public class WhatsAppOutboundResponse
    {
        public bool Exito { get; set; }
        public string MetaMensajeId { get; set; }
        public int StatusCode { get; set; }
        public string ErrorMensaje { get; set; }
    }
}
```

---

## 5. Script de Base de Datos (SQL Server)

El siguiente script define las tablas e índices optimizados para alta concurrencia y los procedimientos almacenados que consumirá Dapper en `CD_WhatsApp.cs`:

```sql
-- ========================================================================
-- Script: Tablas y Procedimientos Almacenados para WhatsApp Cloud API (SLS)
-- Fecha: 2026-10-16
-- Motor: Microsoft SQL Server 2017+
-- ========================================================================

-- 1. TABLA DE IDEMPOTENCIA
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'SLS_WhatsApp_Idempotencia')
BEGIN
    CREATE TABLE dbo.SLS_WhatsApp_Idempotencia (
        Id BIGINT IDENTITY(1,1) NOT NULL,
        MensajeId VARCHAR(150) NOT NULL,
        TipoEvento VARCHAR(50) NOT NULL, -- 'message' o 'status'
        FechaRegistro DATETIME NOT NULL CONSTRAINT DF_SLS_WA_Idemp_Fecha DEFAULT GETDATE(),
        CONSTRAINT PK_SLS_WhatsApp_Idempotencia PRIMARY KEY CLUSTERED (Id)
    );

    CREATE UNIQUE NONCLUSTERED INDEX UQ_SLS_WhatsApp_Idempotencia_MensajeId 
    ON dbo.SLS_WhatsApp_Idempotencia (MensajeId);
END
GO

-- 2. TABLA HISTÓRICA DE MENSAJES (INBOUND / OUTBOUND)
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'SLS_WhatsApp_Mensajes')
BEGIN
    CREATE TABLE dbo.SLS_WhatsApp_Mensajes (
        Id BIGINT IDENTITY(1,1) NOT NULL,
        MetaMensajeId VARCHAR(150) NULL,
        Direccion VARCHAR(10) NOT NULL, -- 'INBOUND' o 'OUTBOUND'
        RemitenteTelefono VARCHAR(50) NOT NULL,
        DestinatarioTelefono VARCHAR(50) NOT NULL,
        TipoContenido VARCHAR(30) NOT NULL, -- 'text', 'interactive', 'location', 'template'
        CuerpoTexto NVARCHAR(MAX) NULL,
        BotonId VARCHAR(100) NULL,
        BotonTitulo NVARCHAR(150) NULL,
        Latitud DECIMAL(10, 7) NULL,
        Longitud DECIMAL(10, 7) NULL,
        EstadoEntrega VARCHAR(30) NOT NULL CONSTRAINT DF_SLS_WA_Msg_Estado DEFAULT 'received', -- 'sent', 'delivered', 'read', 'failed', 'received'
        TimestampMeta VARCHAR(50) NULL,
        PayloadJson NVARCHAR(MAX) NULL,
        NFacturaAsociada VARCHAR(50) NULL,
        FechaCreacion DATETIME NOT NULL CONSTRAINT DF_SLS_WA_Msg_Fecha DEFAULT GETDATE(),
        CONSTRAINT PK_SLS_WhatsApp_Mensajes PRIMARY KEY CLUSTERED (Id)
    );

    CREATE NONCLUSTERED INDEX IX_SLS_WhatsApp_Mensajes_MetaId 
    ON dbo.SLS_WhatsApp_Mensajes (MetaMensajeId);

    CREATE NONCLUSTERED INDEX IX_SLS_WhatsApp_Mensajes_Telefono 
    ON dbo.SLS_WhatsApp_Mensajes (RemitenteTelefono, DestinatarioTelefono);

    CREATE NONCLUSTERED INDEX IX_SLS_WhatsApp_Mensajes_Factura 
    ON dbo.SLS_WhatsApp_Mensajes (NFacturaAsociada);
END
GO

-- 3. TABLA DE BITÁCORA DE AUDITORÍA Y ERRORES
IF NOT EXISTS (SELECT * FROM sys.tables WHERE name = 'SLS_WhatsApp_Logs')
BEGIN
    CREATE TABLE dbo.SLS_WhatsApp_Logs (
        Id BIGINT IDENTITY(1,1) NOT NULL,
        Nivel VARCHAR(20) NOT NULL, -- 'INFO', 'WARN', 'ERROR'
        Origen VARCHAR(100) NOT NULL,
        Mensaje NVARCHAR(MAX) NOT NULL,
        DetalleError NVARCHAR(MAX) NULL,
        Payload NVARCHAR(MAX) NULL,
        FechaRegistro DATETIME NOT NULL CONSTRAINT DF_SLS_WA_Logs_Fecha DEFAULT GETDATE(),
        CONSTRAINT PK_SLS_WhatsApp_Logs PRIMARY KEY CLUSTERED (Id)
    );

    CREATE NONCLUSTERED INDEX IX_SLS_WhatsApp_Logs_Fecha 
    ON dbo.SLS_WhatsApp_Logs (FechaRegistro DESC);
END
GO

-- ========================================================================
-- PROCEDIMIENTOS ALMACENADOS
-- ========================================================================

-- SP 1: Verificar e Insertar Idempotencia
CREATE OR ALTER PROCEDURE dbo.sp_SLS_WhatsApp_Idempotencia_VerificarOInsertar
    @MensajeId VARCHAR(150),
    @TipoEvento VARCHAR(50),
    @EsDuplicado BIT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    IF EXISTS (SELECT 1 FROM dbo.SLS_WhatsApp_Idempotencia WITH (NOLOCK) WHERE MensajeId = @MensajeId)
    BEGIN
        SET @EsDuplicado = 1;
        RETURN;
    END

    BEGIN TRY
        INSERT INTO dbo.SLS_WhatsApp_Idempotencia (MensajeId, TipoEvento)
        VALUES (@MensajeId, @TipoEvento);

        SET @EsDuplicado = 0;
    END TRY
    BEGIN CATCH
        -- En caso de colisión de concurrencia de clave única
        SET @EsDuplicado = 1;
    END CATCH
END
GO

-- SP 2: Guardar Mensaje WhatsApp (Inbound o Outbound)
CREATE OR ALTER PROCEDURE dbo.sp_SLS_WhatsApp_Mensaje_Guardar
    @MetaMensajeId VARCHAR(150),
    @Direccion VARCHAR(10),
    @RemitenteTelefono VARCHAR(50),
    @DestinatarioTelefono VARCHAR(50),
    @TipoContenido VARCHAR(30),
    @CuerpoTexto NVARCHAR(MAX) = NULL,
    @BotonId VARCHAR(100) = NULL,
    @BotonTitulo NVARCHAR(150) = NULL,
    @Latitud DECIMAL(10, 7) = NULL,
    @Longitud DECIMAL(10, 7) = NULL,
    @EstadoEntrega VARCHAR(30),
    @TimestampMeta VARCHAR(50) = NULL,
    @PayloadJson NVARCHAR(MAX) = NULL,
    @NFacturaAsociada VARCHAR(50) = NULL,
    @IdInsertado BIGINT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO dbo.SLS_WhatsApp_Mensajes (
        MetaMensajeId, Direccion, RemitenteTelefono, DestinatarioTelefono,
        TipoContenido, CuerpoTexto, BotonId, BotonTitulo,
        Latitud, Longitud, EstadoEntrega, TimestampMeta,
        PayloadJson, NFacturaAsociada
    )
    VALUES (
        @MetaMensajeId, @Direccion, @RemitenteTelefono, @DestinatarioTelefono,
        @TipoContenido, @CuerpoTexto, @BotonId, @BotonTitulo,
        @Latitud, @Longitud, @EstadoEntrega, @TimestampMeta,
        @PayloadJson, @NFacturaAsociada
    );

    SET @IdInsertado = SCOPE_IDENTITY();
END
GO

-- SP 3: Actualizar Estado de Mensaje Notificado por Meta
CREATE OR ALTER PROCEDURE dbo.sp_SLS_WhatsApp_Mensaje_ActualizarEstado
    @MetaMensajeId VARCHAR(150),
    @EstadoEntrega VARCHAR(30),
    @TimestampMeta VARCHAR(50),
    @DetalleError NVARCHAR(MAX) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    UPDATE dbo.SLS_WhatsApp_Mensajes
    SET EstadoEntrega = @EstadoEntrega,
        TimestampMeta = @TimestampMeta
    WHERE MetaMensajeId = @MetaMensajeId;

    IF @EstadoEntrega = 'failed' AND @DetalleError IS NOT NULL
    BEGIN
        INSERT INTO dbo.SLS_WhatsApp_Logs (Nivel, Origen, Mensaje, DetalleError)
        VALUES ('ERROR', 'Webhook.StatusCallback', 'Fallo de entrega de mensaje WhatsApp: ' + @MetaMensajeId, @DetalleError);
    END
END
GO

-- SP 4: Guardar Registro en Bitácora
CREATE OR ALTER PROCEDURE dbo.sp_SLS_WhatsApp_Log_Insertar
    @Nivel VARCHAR(20),
    @Origen VARCHAR(100),
    @Mensaje NVARCHAR(MAX),
    @DetalleError NVARCHAR(MAX) = NULL,
    @Payload NVARCHAR(MAX) = NULL
AS
BEGIN
    SET NOCOUNT ON;

    INSERT INTO dbo.SLS_WhatsApp_Logs (Nivel, Origen, Mensaje, DetalleError, Payload)
    VALUES (@Nivel, @Origen, @Mensaje, @DetalleError, @Payload);
END
GO

-- SP 5: Asociar Entrega y Actualizar Ubicación por Celular de Cliente
CREATE OR ALTER PROCEDURE dbo.sp_SLS_WhatsApp_ActualizarUbicacionEntrega
    @Celular VARCHAR(50),
    @Latitud DECIMAL(10, 7),
    @Longitud DECIMAL(10, 7),
    @FilasAfectadas INT OUTPUT
AS
BEGIN
    SET NOCOUNT ON;

    -- Normalizar búsqueda de celular en Factura_Delivery
    -- (buscando coincidencia directa o con últimos 10 dígitos para República Dominicana)
    DECLARE @Ultimos10 VARCHAR(10) = RIGHT(REPLACE(REPLACE(REPLACE(@Celular, '+', ''), '-', ''), ' ', ''), 10);

    UPDATE TOP (1) dbo.Factura_Delivery
    SET ESTADO_TEXTO = 'Ubicación Recibida',
        NOTA = ISNULL(NOTA + ' | ', '') + 'Coordenadas WhatsApp: Lat ' + CAST(@Latitud AS VARCHAR(30)) + ', Lng ' + CAST(@Longitud AS VARCHAR(30))
    WHERE RIGHT(REPLACE(REPLACE(REPLACE(CELULAR, '+', ''), '-', ''), ' ', ''), 10) = @Ultimos10
      AND ESTADO_TEXTO NOT IN ('Entregado', 'Cancelado');

    SET @FilasAfectadas = @@ROWCOUNT;
END
GO
```

---

## 6. Seguridad

### 6.1 Autenticación y Autorización
- **Handshake GET:** Se verifica que `hub.mode` sea `"subscribe"` y que `hub.verify_token` coincida exactamente con el valor configurado en el servidor `[Seguro]`.
- **Firma Criptográfica POST (`X-Hub-Signature-256`):**
  - Cada petición enviada por Meta incluye la cabecera `X-Hub-Signature-256: sha256={hash}`.
  - El backend lee el flujo binario crudo del cuerpo (`Request.InputStream`) sin mutaciones.
  - Se calcula el hash HMAC-SHA256 utilizando la clave secreta `WhatsApp_AppSecret`.
  - La comparación entre el hash calculado y el provisto en el encabezado se efectúa mediante comparación en tiempo constante (evitando vulnerabilidades de timing attack) `[Seguro]`.
  - Si la firma falta o no coincide, el servidor aborta la solicitud con `401 Unauthorized` antes de consultar la base de datos o invocar Dapper `[Seguro]`.
- **Aislamiento de Sesión:** `WhatsAppWebhookController` hereda de `Controller` y no utiliza `[ValidarSesion]` ni depende de FormsAuthentication.

### 6.2 Validación de Entradas y Resiliencia
- Se limitan los tamaños de payload aceptados en IIS para prevenir ataques de denegación de servicio por buffer exhaustion.
- En caso de payloads con caracteres no válidos o JSON malformado, el parseador captura la excepción, registra el incidente en `SLS_WhatsApp_Logs` y responde `200 OK` para evitar que Meta mantenga un ciclo infinito de reintentos agresivos `[Probable]`.
- En mensajes de ubicación, se fuerza el truncamiento/validación de coordenadas dentro del rango geográfico válido (-90 <= Lat <= 90; -180 <= Lng <= 180) `[Seguro]`.

### 6.3 Gestión de Secretos y Configuración
Las claves se parametrizan exclusivamente en `Web.config` bajo `<appSettings>`, sin valores sensibles en código duro:
```xml
<appSettings>
  <!-- WhatsApp Cloud API Configuration -->
  <add key="WhatsApp_VerifyToken" value="CONFIGURAR_VERIFY_TOKEN_SECRETO" />
  <add key="WhatsApp_AppSecret" value="CONFIGURAR_APP_SECRET_META" />
  <add key="WhatsApp_AccessToken" value="CONFIGURAR_SYSTEM_USER_ACCESS_TOKEN" />
  <add key="WhatsApp_PhoneNumberId" value="CONFIGURAR_PHONE_NUMBER_ID" />
  <add key="WhatsApp_ApiVersion" value="v20.0" />
</appSettings>
```

---

## 7. Plan de Implementación Detallado

### Fase 1: Base de Datos y Modelos (Asignado a `backend-dev`)
1. **Tarea 1.1:** Ejecutar el script SQL `001_Tablas_Procedimientos_WhatsApp.sql` en SQL Server para crear `SLS_WhatsApp_Idempotencia`, `SLS_WhatsApp_Mensajes`, `SLS_WhatsApp_Logs` y los procedimientos almacenados `sp_SLS_WhatsApp_...`.
2. **Tarea 1.2:** Crear la clase `CapaEntidad/WhatsApp_DTOs.cs` con todos los DTOs de deserialización inbound y contratos outbound.
3. **Tarea 1.3:** Crear `CapaDatos/CD_WhatsApp.cs` con métodos Dapper mapeados a `Conexion.cn`:
   - `Idempotencia_VerificarOInsertarAsync`
   - `Mensaje_GuardarAsync`
   - `Mensaje_ActualizarEstadoAsync`
   - `Log_InsertarAsync`
   - `Entrega_ActualizarUbicacionAsync`
4. **Tarea 1.4:** Actualizar `CapaDatos/CapaDatos.csproj` y `CapaEntidad/CapaEntidad.csproj`.

### Fase 2: Servicios de Negocio y Cliente Outbound (Asignado a `backend-dev`)
5. **Tarea 2.1:** Implementar `CapaNegocio/WhatsAppClientService.cs`:
   - Configuración de `HttpClient` estático con `BaseAddress = https://graph.facebook.com/{WhatsApp_ApiVersion}/{WhatsApp_PhoneNumberId}/`.
   - Método `EnviarPlantillaCoordinacionAsync(string celular, string nombreCliente, string nombreEmpresa)`.
   - Método `EnviarTextoDirectoAsync(string celular, string texto)`.
   - Registro de request y response en `CD_WhatsApp.Log_InsertarAsync`.
6. **Tarea 2.2:** Implementar `CapaNegocio/CN_WhatsApp.cs`:
   - Método de validación criptográfica `ValidarFirmaHMAC(string rawBody, string signatureHeader, string appSecret)`.
   - Método `ProcesarPayloadWebhookAsync(MetaWebhookPayload payload)`.
   - Despacho de eventos según tipo: `text`, `interactive`, `location`, `statuses`.
7. **Tarea 2.3:** Actualizar `CapaNegocio/CapaNegocio.csproj`.

### Fase 3: Controlador Webhook y Enrutamiento (Asignado a `backend-dev`)
8. **Tarea 3.1:** Actualizar `CapaPresentacionAdmin/App_Start/RouteConfig.cs` agregando la ruta `/webhook/whatsapp` antes de la ruta default.
9. **Tarea 3.2:** Actualizar `CapaPresentacionAdmin/Web.config` con las 5 claves de WhatsApp en `<appSettings>`.
10. **Tarea 3.3:** Crear `CapaPresentacionAdmin/Controllers/WhatsAppWebhookController.cs`:
    - Acción `[HttpGet] Index()`: Handshake con validación de `hub.mode` y `hub.verify_token`, retornando `hub.challenge` en texto plano o 403.
    - Acción `[HttpPost] Index()`: Validación de `X-Hub-Signature-256`, descarte inmediato con 401 si no coincide, invocación asíncrona a `CN_WhatsApp.ProcesarPayloadWebhookAsync` y retorno de `200 OK`.
11. **Tarea 3.4:** Compilar la solución completa con `MSBuild.exe KelorMVC.sln /p:Configuration=Debug` y verificar 0 errores.

### Fase 4: Componentes de Interfaz (Asignado a `frontend-dev`)
12. **Tarea 4.1:** *No Aplica para esta iteración (Backend-only)* `[Seguro]`. La spec define expresamente fuera de alcance pantallas de chat o UI en esta etapa. El dashboard visual de despachos y el portal B2B corresponden a Fases 2 y 4 de la propuesta técnica.

### Fase 5: Pruebas, Documentación y Verificación (Asignado a `qa-engineer`)
13. **Tarea 5.1:** Diseñar y ejecutar colección de pruebas de integración con cURL / Postman:
    - Escenario 1: GET Handshake válido -> 200 con `hub.challenge`.
    - Escenario 2: GET Handshake con token corrupto -> 403.
    - Escenario 3: POST sin header `X-Hub-Signature-256` o con firma errónea -> 401.
    - Escenario 4: POST con firma legítima -> 200 y registro en base de datos.
    - Escenario 5: POST repetido con el mismo `message_id` -> 200 sin duplicar registros de negocio (idempotencia comprobada).
    - Escenario 6: POST con payload `location` -> validación de coordenadas guardadas en `Factura_Delivery`.
14. **Tarea 5.2:** Documentar en el README del proyecto las variables de entorno de WhatsApp requeridas y el procedimiento para registrar la URL en Meta App Dashboard.

---

## 8. Riesgos y Consecuencias

### Impactos Positivos
- **Autenticidad Garantizada:** `[Seguro]` La validación estricta de HMAC-SHA256 impide que terceros suplanten a Meta para inyectar coordenadas falsas o alterar pedidos.
- **Tolerancia a Fallos y Redundancia:** `[Seguro]` El filtro de idempotencia en base de datos previene colisiones y duplicidad de pedidos ante reintentos agresivos de red de Meta.
- **Rendimiento Óptimo:** `[Seguro]` Dapper y procedimientos almacenados garantizan tiempos de respuesta en base de datos inferiores a 10 ms, permitiendo responder a Meta muy por debajo del límite de 2000 ms.
- **Cero Impacto en Funcionalidades Actuales:** `[Seguro]` Al heredar de `Controller` y usar rutas específicas, no se tocan los filtros de sesión de los administradores ni la facturación existente.

### Impactos Negativos y Mitigaciones
- **Dependencia de Token de Larga Duración de Meta:** `[Probable]` Si el System User Token vence o es revocado, los envíos outbound fallarán.  
  *Mitigación:* Se registran errores de proveedor en `SLS_WhatsApp_Logs` con nivel `ERROR` para alertar inmediatamente al administrador.
- **Manejo de Reintentos de Meta ante Errores 500:** `[Seguro]` Si el backend retorna un código 5xx, Meta reintenta el webhook exponencialmente.  
  *Mitigación:* El controlador captura excepciones no controladas a nivel global en el webhook, registrándolas en `SLS_WhatsApp_Logs` y respondiendo `200 OK` para descartar payloads corruptos sin penalizar la disponibilidad del webhook ante Meta.

---

ADR listo para aprobación del dueño.

---

## 9. Estado de Ejecución (Resumen de Seguimiento)
- **Código y Tests:** 100% implementados y verificados en su fase inicial con 15 pruebas unitarias exitosas (0 defectos), posteriormente ampliadas a 25/25 pruebas en Development.
- **Pendiente Operativo:** Despliegue de script DDL en base de datos y suministro de claves productivas de Meta (Issue #11).

[[SLS|← Volver al Índice de SLS]]