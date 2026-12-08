---
tipo: spec
proyecto: Smart Logic Solutions (SLS)
estado: aprobado
fecha: 2026-10-16
tags: [geboart-dev, sls, spec, whatsapp, meta-api, backend]
---

[[SLS|← Volver al Índice de SLS]]
# Especificación de Producto: Integración de WhatsApp Cloud API en Backend (SLS)

## 1. Objetivo
Smart Logic Solutions (SLS) carece de un canal digital automatizado para contactar a los destinatarios finales de paquetes en su modelo B2B2C, provocando demoras operativas que ponen en riesgo el SLA de entrega de 3 horas. Esta especificación define los requerimientos de backend para la comunicación bidireccional segura con Meta WhatsApp Cloud API (verificación de webhook, autenticación criptográfica, idempotencia, procesamiento de eventos/mensajes y envíos salientes de plantillas) en beneficio de los despachadores y destinatarios de paquetes de SLS.

## 2. Historias de Usuario

### HU-01: Verificación de Webhook ante Meta (Handshake)
- **Como** Administrador del Sistema de SLS,
- **quiero** que el backend responda satisfactoriamente a la solicitud de validación HTTP GET enviada por Meta,
- **para** completar el registro del Webhook en la consola de desarrolladores y habilitar el flujo de eventos.

### HU-02: Recepción Segura e Idempotente de Eventos Entrantes
- **Como** Oficial de Operaciones y Seguridad de SLS,
- **quiero** que cada notificación HTTP POST entrante sea validada criptográficamente con HMAC-SHA256 y filtrada por identificador único de mensaje (`message_id`),
- **para** garantizar la autenticidad del emisor y prevenir duplicidad en la creación o actualización de registros ante reintentos de red de Meta.

### HU-03: Procesamiento de Respuestas de Clientes (Texto, Botones y Ubicación)
- **Como** Despachador Logístico de SLS,
- **quiero** que el backend interprete mensajes de texto libre, clics en botones de confirmación y coordenadas de geolocalización nativas de WhatsApp,
- **para** actualizar el estado de disponibilidad del destinatario y capturar su ubicación exacta con el fin de asignar su cuadrante de entrega.

### HU-04: Trazabilidad y Actualización de Estados de Mensajes
- **Como** Supervisor de Servicio de SLS,
- **quiero** registrar los estados de entrega notificados por Meta (`sent`, `delivered`, `read`, `failed`) para cada mensaje saliente,
- **para** auditar el avance del contacto con el destinatario y detectar proactivamente fallos de comunicación.

### HU-05: Emisión de Mensajes Salientes Automatizados (Outbound Templates y Respuestas)
- **Como** Sistema de Despacho de SLS,
- **quiero** enviar mensajes de plantilla autorizados por Meta (`coordinacion_entrega` y `encuesta_nps`) y mensajes conversacionales directos mediante Meta Graph API,
- **para** iniciar de forma autónoma el contacto al recibir paquetes de empresas clientes y recopilar la evaluación de servicio post-entrega.

### HU-06: Parametrización Centralizada de Credenciales de WhatsApp
- **Como** Administrador de Infraestructura de SLS,
- **quiero** gestionar las claves de acceso, secretos y variables de WhatsApp desde la configuración externa del sistema,
- **para** evitar la exposición de credenciales sensibles y facilitar la gestión operativa entre entornos.

## 3. Criterios de Aceptación (Gherkin)

### HU-01: Verificación de Webhook ante Meta (Handshake)
```gherkin
Escenario: Verificación exitosa con token y modo válidos
  Dado que Meta envía una solicitud HTTP GET al endpoint del Webhook
  Y contiene los parámetros:
    | Parámetro        | Valor               |
    | hub.mode         | "subscribe"         |
    | hub.verify_token | "TOKEN_CONFIGURADO" |
    | hub.challenge    | "1158201444"        |
  Cuando el backend valida los parámetros contra la configuración del sistema
  Entonces el backend responde con código de estado HTTP 200
  Y el cuerpo de la respuesta contiene únicamente la cadena "1158201444"
  Y el tiempo de procesamiento no excede los 1000 milisegundos

Escenario: Rechazo de verificación con credenciales inválidas
  Dado que se recibe una solicitud HTTP GET al endpoint del Webhook
  Y el parámetro "hub.verify_token" no coincide con el configurado o "hub.mode" es distinto de "subscribe"
  Cuando el backend procesa los parámetros
  Entonces el backend responde con código de estado HTTP 403 Forbidden
  Y no se devuelve el valor de "hub.challenge"
```

### HU-02: Recepción Segura e Idempotente de Eventos Entrantes
```gherkin
Escenario: Recepción y validación exitosa de firma HMAC-SHA256
  Dado que Meta envía una petición HTTP POST al endpoint del Webhook con un payload JSON de eventos
  Y el encabezado "X-Hub-Signature-256" incluye la firma legítima calculada con el App Secret
  Cuando el backend computa la firma HMAC-SHA256 sobre el cuerpo de la petición
  Entonces la firma coincide exactamente con la del encabezado
  Y el sistema acepta el payload respondiendo con código HTTP 200 en un lapso no mayor a 2000 milisegundos

Escenario: Rechazo tajante de peticiones con firma inválida o ausente
  Dado que se recibe una petición HTTP POST en el endpoint del Webhook
  Y el encabezado "X-Hub-Signature-256" está ausente o su valor difiere de la firma computada con el App Secret
  Cuando el backend ejecuta la verificación de autenticidad
  Entonces el sistema responde de inmediato con código de estado HTTP 401 Unauthorized
  Y el contenido del payload se descarta sin almacenarse en las tablas operativas

Escenario: Descarte de mensajes duplicados por control de idempotencia
  Dado que el sistema tiene registrado previamente un mensaje con identificador "wamid.HBgLMDEx..."
  Cuando Meta reintenta el envío y remite una petición POST con el mismo "message_id" = "wamid.HBgLMDEx..."
  Y la firma "X-Hub-Signature-256" es válida
  Entonces el sistema verifica la existencia previa del identificador en la tabla de idempotencia
  Y omite reprocesar las reglas de negocio vinculadas al mensaje
  Y responde con código de estado HTTP 200 para confirmar la recepción a Meta
```

### HU-03: Procesamiento de Respuestas de Clientes (Texto, Botones y Ubicación)
```gherkin
Escenario: Recepción de mensaje de texto libre
  Dado un destinatario con una entrega pendiente registrada
  Cuando el cliente envía un mensaje de texto con contenido "Ya estoy en la oficina"
  Y el payload recibido por Webhook presenta "type": "text" con el número del remitente y texto indicado
  Entonces el sistema guarda el mensaje en el historial conversacional
  Y asocia el registro a la entrega activa correspondiente a ese número telefónico

Escenario: Recepción de respuesta interactiva por botón
  Dado un destinatario que recibió un mensaje interactivo con botones de confirmación
  Cuando el cliente presiona el botón cuya respuesta contiene "button_reply.id" igual a "CONFIRMA_ENTREGA_OK"
  Y el Webhook recibe el evento con "type": "interactive"
  Entonces el sistema actualiza el estado de la entrega a "Confirmado por Cliente"
  Y genera el registro para solicitar la geolocalización al cliente

Escenario: Recepción y extracción de coordenadas geográficas
  Dado un destinatario que comparte su ubicación nativa de WhatsApp
  Cuando el Webhook recibe un mensaje con "type": "location" que contiene:
    | Campo     | Valor      |
    | latitude  | 18.486058  |
    | longitude | -69.931211 |
  Entonces el sistema extrae las coordenadas preservando como mínimo 6 cifras decimales
  Y almacena la latitud y longitud en la entrega asociada para su posterior clasificación en cuadrante de zona
  Y actualiza el estado del pedido a "Ubicación Recibida"
```

### HU-04: Trazabilidad y Actualización de Estados de Mensajes
```gherkin
Escenario: Registro de estados de mensaje entregado y leído
  Dado un mensaje saliente registrado con identificador "wamid.OUT_55410"
  Cuando Meta remite una notificación de estado en el payload de Webhook con:
    | Campo     | Valor              |
    | id        | "wamid.OUT_55410"  |
    | status    | "delivered"        |
    | timestamp | "1773663720"       |
  Entonces el sistema actualiza el estado del mensaje a "delivered"
  Y guarda la marca temporal de recepción reportada por Meta

Escenario: Manejo y auditoría de mensaje fallido (failed)
  Dado un mensaje saliente registrado con identificador "wamid.OUT_55410"
  Cuando Meta remite un evento de estado con "status": "failed" y detalles de error del proveedor
  Entonces el sistema actualiza el estado a "failed"
  Y almacena el código y descripción del error en la bitácora de auditoría
  Y genera una alerta visible para el despachador indicando fallo en el canal WhatsApp
```

### HU-05: Emisión de Mensajes Salientes Automatizados (Outbound Templates y Respuestas)
```gherkin
Escenario: Envío exitoso de plantilla de coordinación de entrega
  Dado un nuevo paquete registrado en el sistema con destinatario "18095551234"
  Cuando el servicio de backend solicita el envío de la plantilla "coordinacion_entrega" con los parámetros requeridos
  Entonces el cliente HTTP realiza la llamada POST a Meta Graph API v20.0
  Y recibe una respuesta HTTP 200 que contiene el identificador asignado por Meta en "messages[0].id"
  Y el mensaje queda registrado en la base de datos con estado "sent"

Escenario: Fallo en envío saliente por token no autorizado o error de proveedor
  Dado un intento de envío a un número no válido o con token de Meta vencido
  Cuando el cliente HTTP de backend invoca la Meta Graph API y recibe un código HTTP 400 o 401
  Entonces el sistema captura el código de error y mensaje provisto por Meta
  Y registra el intento fallido en la bitácora de auditoría sin generar excepciones no controladas en el flujo del sistema
```

### HU-06: Parametrización Centralizada de Credenciales de WhatsApp
```gherkin
Escenario: Validación de parámetros mandatorios al iniciar el servicio
  Dado que la aplicación inicia su ciclo de ejecución
  Cuando se inicializan los servicios de integración con WhatsApp
  Entonces el sistema valida la presencia obligatoria de:
    | Variable                      | Descripción                          |
    | WhatsApp_VerifyToken          | Token para validación de handshake   |
    | WhatsApp_AppSecret            | Clave secreta para cálculo HMAC      |
    | WhatsApp_AccessToken          | Token de acceso a Meta Graph API     |
    | WhatsApp_PhoneNumberId        | ID del número de teléfono en Meta    |
    | WhatsApp_ApiVersion           | Versión de Graph API (ej. v20.0)     |
  Y si alguna variable obligatoria falta o está vacía, se interrumpe el arranque del componente emitiendo un registro de error crítico
```

## 4. Prioridad MoSCoW
- **Must Have:**
  - HU-01: Verificación de Webhook ante Meta (GET handshake con `hub.challenge`).
  - HU-02: Recepción segura con validación `X-Hub-Signature-256` y descarte por idempotencia con `message_id`.
  - HU-03: Procesamiento de texto, botones interactivos y captura de coordenadas de geolocalización (`location`).
  - HU-04: Captura y actualización de estados de mensajes (`sent`, `delivered`, `read`, `failed`).
  - HU-05: Cliente de envío saliente (plantillas pre-aprobadas y respuestas directas) a Meta Graph API.
  - HU-06: Parametrización segura de credenciales de WhatsApp.
- **Should Have:**
  - Detección de expiración de ventana conversacional de 24 horas para bloquear envíos directos fuera de plantilla.
  - Temporizador de inactividad que marque el pedido como no contactado si el cliente no responde en 30 minutos.
- **Could Have:**
  - Soporte de recepción de notas de voz o imágenes para casos de direcciones complejas.
- **Won't Have (esta iteración):**
  - Panel visual de administración de plantillas de WhatsApp (se gestionan en Meta Business Manager).
  - Interfaz de chat web multiagente para operadores dentro del ERP.
  - Portal web de clientes en Next.js (correspondiente a Fase 4).

## 5. Fuera de Alcance
1. Gestión administrativa del registro y verificación de empresa ante Meta Business Manager (cubierto en Fase 0 administrativa).
2. Interfaz gráfica de usuario tipo mensajería instantánea en el ERP.
3. Cálculo de polígonos/cuadrantes de zonas logísticas y algoritmos de ruteo (consumirán los datos extraídos, pero pertenecen a la Fase 2/3 de Logística).
4. Portal Web B2B para clientes en Next.js y Tailwind CSS (Fase 4).
5. Cobro o procesamiento de pagos dentro de la conversación de WhatsApp.

## 6. Métricas de Éxito
- **Disponibilidad del Webhook:** 100% de peticiones válidas de Meta respondidas con código HTTP 200 en un tiempo menor o igual a 2000 ms.
- **Eficacia de Seguridad:** 100% de peticiones sin firma criptográfica válida HMAC-SHA256 rechazadas con código HTTP 401 antes de acceder a la base de datos.
- **Efectividad de Idempotencia:** 0% de mensajes duplicados procesados ante reintentos de Meta con el mismo `message_id`.
- **Exactitud de Geolocalización:** 100% de mensajes de ubicación procesados con almacenamiento de latitud y longitud a un mínimo de 6 posiciones decimales.
- **Éxito en Despacho Saliente:** Tasa de aceptación por Meta Graph API >= 98% sobre destinatarios con WhatsApp activo.

## 7. Preguntas Abiertas
1. ¿Cuál es el umbral de tiempo máximo de espera definido por el negocio para que el cliente responda antes de transferir el pedido a gestión telefónica manual? `[Probable]`
2. ¿Qué respuesta automatizada debe emitirse si el destinatario escribe un mensaje no estructurado fuera de las opciones del flujo guiado? `[Especulando]`
3. ¿Cuál es la regla de negocio aplicable si el número del destinatario no cuenta con cuenta activa de WhatsApp y el envío saliente reporta estado `failed`? `[Probable]`
4. ¿Los números de teléfono provistos por las empresas clientes están garantizados en formato internacional E.164 (ej. 1809XXXXXXX) o el backend debe asumir y añadir el prefijo de República Dominicana (+1) por defecto si falta? `[Probable]`
5. ¿Quién asumirá la rotación y actualización del System User Access Token de larga duración cuando expire en Meta? `[Seguro]`

---
Spec lista para aprobación del dueño.
