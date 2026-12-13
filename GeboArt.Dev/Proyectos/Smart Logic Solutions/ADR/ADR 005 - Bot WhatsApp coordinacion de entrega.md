---
tipo: adr
proyecto: Smart Logic Solutions
feature: bot-whatsapp-coordinacion-entrega
numero: 005
estado: APROBADO
fecha: 2026-12-08
aprobado: 2026-12-08
revision: 8 (modelo v4.3: orden del bot con estados propios, rutas por hora de salida los 7 días con feriados, T1-T3, ubicación = confirmación, plazo de 48 h, recoordinación tras devolución; "Listas por ruta" en tiempo real con SignalR 2; estado real de plantillas en Meta; decisiones del dueño del 08/12/2026; §22)
tags: [smart-logic-solutions, adr]
---

# ADR 005 - Bot WhatsApp de coordinación de entrega

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] (**v4.3, APROBADA 08/12/2026**) · Modelo base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Analisis - Modelo de rutas automaticas|Analisis - Modelo de rutas automaticas]] (ACEPTADO) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX - Bot WhatsApp y trazabilidad por factura]] (rev. 5; vigente §19) · Base: [[ADR/001-integracion-whatsapp-backend]] · [[Fixes/Fix - WhatsApp-Estados-Factura]] · [[Fixes/Fix - WhatsApp-Boton-Plantilla-API-v27]] · Formato: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 004 - Anticipo en liquidacion|ADR 004]]

**Estado:** **APROBADO por el dueño el 08/12/2026** ("Sí, apruebo"), revisión 8. La rev. 7 nunca se aprobó; la rev. 8 la sustituye entera. Los cambios posteriores irán en una revisión nueva. **O0 hecho:** rama `feature/whatsapp-bot-coordinacion` (`268f535`, con `development` fusionada en `e2324cf`), desde `fix/whatsapp-estado-factura` (v2.4.7) con `fix/facturas-api-archivado` (016, v2.4.8); sin push. **O1:** T1, T2 y T3 creadas en producción, las 3 en PENDING (ids 1628888799044528, 1429184472762989, 2496126394251504); en la WABA de pruebas las copia el dueño a mano.

| Rev. | Contenido (resumen; el detalle obsoleto se retiró del documento, ver §21) |
|---|---|
| 2–5 | Respuestas del dueño, cruce con UX rev. 2, códigos de Meta verificados, datos incompletos |
| 6 | Dos bases (prod/dev), migraciones 017–019 (la 016 es del /devfix de Facturas API), facturas por API en PENDIENTE disparan el bot |
| 7 | Ruta elegida por hora con margen de 60 min, víspera `next_day`, reprogramar por ruta, encuesta por categoría, `es_DO`, número de pruebas con override. **Sustituida** |
| **8** | **Modelo v4.3 (spec aprobada 08/12/2026).** El cliente no elige ruta. Orden del bot con su máquina de estados (spec §2.4). Rutas por **hora de salida** (11:30, 13:30, 15:30, 18:00), los 7 días, feriados configurables. T1 hasta **5 min** antes de la salida; corte de **0 min**. Máximo 3 plantillas (T1–T3), paso de ruta silencioso. Ubicación = confirmación. Plazo de 48 h desde T1 aceptada; al vencer, "Sin coordinación". Recoordinación tras la devolución existente. Se retiran Reprogramar, `route1..4` y `next_day`. **Decisiones del dueño (08/12/2026):** "Listas por ruta" con **SignalR 2**; textos UX aprobados; "Marcar como gestionada" con `FACTURA_DELIVERY_ASIGNAR`; **texto propio de confirmación de ubicación** (B3); **T2 sin encabezado**. **Datos verificados en Meta (08/12/2026):** botón de 31 caracteres aceptado (límite 40), T1 y T3 creadas en producción (PENDING), `nps_post_delivery` aprobada como **UTILITY** (§11) |

**Rama prevista:** `feature/whatsapp-bot-coordinacion`, desde `development`, **después de integrar el /devfix de Facturas API (016, aprobado y sin commit; O0)**.

**Versión:** `2.4.x → 2.5.0` (`feat(whatsapp): ...`).

> **Diagnóstico en una línea:** el bot es un **planificador de órdenes** alimentado por eventos de dominio que salen de la base de datos sin bloquear la operación; la coordinación (contacto, ruta, plazo) vive en una **orden del bot** separada del estado de la factura.
>
> Piezas:
> - **Trigger** en `FACTURA_DELIVERY`: historial de estados y, en la misma transacción, alta o señal de la **orden** (`SLS_WA_ORDEN`) y de la encuesta.
> - **Worker en el app pool de IIS** (applock + leases + keep-alive) que evalúa cada orden con un **planificador puro** (`PlanificadorOrden`) sobre un **calendario puro** (`CalendarioRutas`, `PlazoOrden`).
> - **Bandeja de entrada durable** y **máquina de conversación pura** (`MaquinaBot`).
> - Unicidad en el motor: 1 envío exitoso por plantilla y orden (PK), 1 plantilla por celular y día (PK).
> - **Hub SignalR 2** (`ListasRutaHub`) que avisa a "Listas por ruta" de cada cambio; el worker publica con `GlobalHost.ConnectionManager`.
> - Pantallas: traza, Consulta con estado de la orden, **Listas por ruta**, configuración (salidas, margen, corte, plazo), **feriados**, "Marcar como gestionada" y "Completar datos".

---

## 0. Antecedentes en memoria (Paso 0)

- [Seguro] `Aprendizajes/Hipotesis-Validadas.md`: ninguna hipótesis invalidada aplicable. **HV-FE-001** (sin librerías nuevas) tiene **una excepción autorizada por el dueño** en esta revisión: SignalR 2 (§3, §13.12).
- [Seguro] Numeración: ADR **005**; migraciones del bot **017** (historial), **018** (tablas, trigger, siembra) y **019** (SP). La **016** es del /devfix de Facturas API (aprobado, sin commit). Ninguna de 017–019 existe aún en el repo (`mssql_database/migrations/` llega a 015), así que su contenido se redefine sin migraciones correctoras.
- [Seguro] Patrones de ADR 004: `EsInterno()`/`EsAdministrador()`, `[ValidarAntiForgeryAjax]`, errores de negocio en HTTP 200, `THROW` con rango propio, `down` con compuerta, hora de RD, sin índices filtrados en tablas que escriben SP heredados o el trigger.
- [Seguro] Novedades obligatorias: `Notas_Version.js`, `NOVEDADES` en `Tutor.js`, README y tests sin fijar versión. Scripts SQL de casos: ASCII, sin BOM.
- [Seguro] SQL Server 2022 (site4now). Producción y development son **dos bases en el mismo servidor** y dos sitios.

**Hechos de Meta (verificados en rev. 4–8):**
- Entrada: `button.payload`, `interactive.button_reply.id`, `context.id`, `from_user_id` (BSUID) siempre; `from`/`wa_id` pueden faltar. Webhook reintentado 7 días. Graph v27.0.
- Interactivos libres: ≤ 3 botones de ≤ 20 caracteres; cuerpo ≤ 1024.
- Errores: 131026, 131047, 131049/131066, 131050, 131051, 132000, 132001, 132015, 132016 (§8.4).
- `template_category_update`, `user_preferences`; webhook overrides por WABA (`POST /{WABA_ID}/subscribed_apps` con `override_callback_uri`).
- Idioma "Spanish (DOM)" = `es_DO`.
- **Rev. 8:** mensaje interactivo de **solicitud de ubicación** (`location_request_message`) (§10.5). **Botón quick reply de plantilla: hasta 40 caracteres** según la herramienta oficial de WhatsApp Business de Meta; Meta **aceptó** "Enviar ubicación para confirmar" (31) el 08/12/2026 (§11.3). **No se admite una variable al final del cuerpo** (error 2388299, §11.5).

**Hechos de SignalR 2 (documentación oficial de Microsoft, rev. 8):**
- [Seguro] Negociación de transporte: **WebSockets → Server-Sent Events → Forever Frame (solo IE) → long polling**; si un transporte no cumple sus requisitos, SignalR pasa al siguiente sin intervención (https://learn.microsoft.com/en-us/aspnet/signalr/overview/getting-started/introduction-to-signalr).
- [Seguro] WebSockets exige **IIS 8 o superior, Windows Server 2012 o superior y la característica WebSocket habilitada en IIS**; además, pipeline **integrado** (en modo clásico SSE puede retrasarse hasta 30 s) y **plena confianza** (https://learn.microsoft.com/en-us/aspnet/signalr/overview/getting-started/supported-platforms).
- [Especulando] No hay documentación pública de site4now sobre WebSockets en sus planes compartidos (O12 lo confirma con el proveedor). El diseño funciona igual con SSE o long polling.

## 1. Contexto

### 1.1 Historias cubiertas (spec v4.3)

| HU | Prioridad | Dónde |
|---|---|---|
| HU-01 Primer contacto T1 | Must | §5, §7, §8 |
| HU-02 Conversación (ubicación = confirmación, No disponible, ayuda, baja) | Must | §6, §10 |
| HU-03 Encuesta `nps_post_delivery` | Must | §8.2, §10.4 |
| HU-04–06, HU-09 Ligado, orden de estados, atribución, grupo, nada se pierde | Must | §8.5, §9, §10.1 |
| HU-07 Datos incompletos y sin WhatsApp (gestión interna) | Must | §6, §13.6 |
| HU-08 Fallos y alertas | Must | §8.4, §13.1 |
| HU-10 Horario, calendario, feriados y configuración | Must | §5, §13.7, §13.8 |
| HU-11 Traza | Must | §9.8, §13.2 |
| HU-14 Primera ruta disponible y "Listas por ruta" (≤ 3 s, en tiempo real) | Must | §5, §6, §13.4, §13.12 |
| HU-15 Cadencia T1–T3 | Must | §7 |
| HU-16 Cierre a las 48 h y "Marcar como gestionada" | Must | §5.4, §6, §13.5 |
| HU-18 Recoordinación tras devolución | Must | §1.3, §6.3 |
| HU-19 Antispam | Must | §7 |
| HU-20 Plantillas nuevas | Must | §11, §17.2 |
| HU-12 / HU-13 | Should / Could | Fuera; el modelo los admite |
| HU-17 Avisos al comercio | Siguiente etapa (S9) | — |

### 1.2 Estado actual verificado en el código

- [Seguro] No hay historial de estados; el único trigger es `TR_FACTURA_DELIVERY_FECHA_D` (`001_cambios_core.up.sql:114-123`).
- [Seguro] Estados reales: FACTURADA, DESPACHADA, PENDIENTE, ASIGNADA, E. CLIENTE, RECIBIDA, ANULADA (`001:462-469`); ningún SP del repo pone ANULADA (O4).
- [Seguro] Al menos 13 caminos cambian el estado, todos en SP (recogida, recepción, reversa masiva, asignar/quitar, asignación masiva, entrega, devolución aceptada, recepción final ×4, cambio manual, eliminación, alta por API en PENDIENTE). Por eso el historial va en un trigger (§4).
- [Seguro] Webhook actual: marca idempotencia antes de procesar, `CD_WhatsApp` se traga excepciones, pierde mensajes sin `from`, no lee `context`/`from_user_id`, responde 200 aunque no guarde.
- [Seguro] `WhatsAppBotones.ConfirmaEntregaOk = "CONFIRMA_ENTREGA_OK"` (`CapaEntidad/WhatsApp_DTOs.cs:116-120`); idioma fijo `"es"` en `CapaEntidad/WhatsApp_DTOs.cs:227` y `CapaNegocio/WhatsAppClientService.cs:167` y `:208`.
- [Seguro] `FACTURA_DELIVERY`: `CLIENTE varchar(150)`, `CELULAR nchar(20)`, `DIRECCION varchar(250)`, `NOTA varchar(max)`, `NLIQUIDACION int` (`mssql_database/Tables/dbo.FACTURA_DELIVERY.Table.sql:13-16,24,32`). No hay columnas de ruta: la ruta vive en la orden del bot.
- [Seguro] Editar una factura exige `FACTURA_DELIVERY_MODIFICAR` (`Controllers/Factura_DeliveryController.cs:197-201`). La Consulta administrativa no edita facturas.
- [Seguro] La sesión de la aplicación es de ASP.NET (`SessionHelper`); no hay autenticación por cookie OWIN. Relevante para autorizar el hub (§13.12).
- [Seguro] IIS compartido sin `AlwaysRunning`; el pool se recicla y se duerme.

### 1.3 Hallazgos que la spec deja al architect (§11 de la spec)

| # | Pregunta | Hallazgo | Fuente |
|---|---|---|---|
| 1 | Proceso de devolución y estado en que deja la factura | [Seguro] El mensajero solicita con `sp_Mensajero_Devolver` (queda **POR REVISAR**, la factura sigue ASIGNADA). La oficina decide con **`sp_Factura_Delivery_Devolucion_Revisar`**: **ACEPTADA** borra `DELIVERY_ASIGNACION`, pone la factura en **PENDIENTE** (vacía `EFECTIVO`, `TRANSFERENCIA`, `CONFIRMACION`, `DELIVERY_ID`) y `FACTURA_API.ESTADO = 2`; **RECHAZADA** deja la factura ASIGNADA. Si el mensajero entrega con una solicitud abierta, pasa a **CANCELADA**. | `001_cambios_core.up.sql:1075-1116`, `:1141-1200` (efecto en `:1177-1189`), `:1059-1061`; `CapaDatos/CD_Mensajero.cs:73-89` |
| 1b | ¿Es el único camino de "retorno a SLS"? | [Seguro] Es el único que deja rastro de devolución. **"Quitar" en Asignación** (`sp_Factura_Funciones_Asignacion`) hace la misma transición ASIGNADA → PENDIENTE **sin** fila en `DELIVERY_DEVOLUCION` (`001:1139`). La "devolución a la empresa" (`FACTURA_DEVOLUCIONES`) se llena al **eliminar** la factura y está prohibida en ASIGNADA, E. CLIENTE y RECIBIDA. **Decisión:** el bot solo recoordina si existe una `DELIVERY_DEVOLUCION` **ACEPTADA** nueva; "Quitar" devuelve la orden a `LISTA_PARA_RUTA` sin mensaje; la eliminación la pasa a `CANCELADA`. | `001:47-50`, `001:1139`; `Store Procedure/dbo.sp_Factura_Delivery_Eliminar.StoredProcedure.sql:59-64,71-83` |
| 1c | ¿Guarda motivo? | [Seguro] Sí: `DELIVERY_DEVOLUCION.MOTIVO VARCHAR(60) NOT NULL`, con 2 valores: `CLIENTE NO RESPONDE` y `CLIENTE NO QUIERE EL PRODUCTO`; además `NOTA` del mensajero y `REVISION_NOTA` de la oficina. **Decisión:** `CLIENTE NO QUIERE EL PRODUCTO` = "rechazo del cliente" → **no** se recoordina: `SIN_COORDINACION` con motivo `RECHAZO_CLIENTE` (texto UX pendiente, O9). | `001:58-59,66-68`, `001:1107-1108`; `CapaNegocio/CN_Mensajero.cs:24`; `Views/Delivery/Mensajero.cshtml:183-184` |
| 2 | ¿Un paquete devuelto puede entrar por la recepción 008 (ASIGNADA → RECIBIDA)? | [Seguro] **Una devolución ya ACEPTADA, no** (la factura está en PENDIENTE y sin `DELIVERY_ASIGNACION`). **Un paquete devuelto sin solicitud, o con la solicitud POR REVISAR o RECHAZADA, sí**: la 008 acepta `DA.ESTADO IN ('ASIGNADA','E. CLIENTE')` sin mirar `DELIVERY_DEVOLUCION`, y `Recibir_Masivo` barre **todas** las ASIGNADA del mensajero en el rango de fechas. **Decisión:** ASIGNADA → RECIBIDA sin pasar por E. CLIENTE cierra la orden como `ENTREGADA` con la etiqueta `SIN_ENTREGA_CONFIRMADA` (sin encuesta); si además hay una devolución POR REVISAR, se registra una **alerta** "Recibida con devolución por revisar". Cuantificar con la consulta 10 de O4. | `008_recepcion_asignada.up.sql:44-53,159,232,264-269,357-374`; `001:1164-1167,1179-1180` |
| 3 | Nombre real de "Factura_Completar_Datos" y si corrige un celular sin WhatsApp | [Seguro] **No existe** en el repo. El único camino de edición es `Factura_DeliveryController.Factura_Delivery_Guardar_Modificar` → `CD_Factura_Delivery.Factura_Delivery_Guardar_Modificar` → `sp_Factura_Delivery_Guardar`, que reescribe **todos** los campos. **Decisión (nombre definitivo):** acción `WhatsAppBot/Factura_Completar_Datos` → `CD_WhatsAppBot.Factura_Completar_Datos` → **`sp_SLS_WA_Factura_Completar_Datos`**. La rev. 7 **no** corregía un celular sin WhatsApp. **Rev. 8:** también lo sustituye si la orden está en `SIN_WHATSAPP`; el trigger reactiva la orden, se registra E41 y sale T1 al número nuevo sin superar 3 plantillas (§13.6). | `Controllers/Factura_DeliveryController.cs:179,201,211`; `CapaDatos/CD_Factura_Delivery.cs:130,166-169` |
| 4 | Envío dentro del margen (T1 a las 17:54) | [Probable] Sí: tick de 30 s más `Despertar()` tras cada SP que cambia estado (§8.1). Comprobación final antes del HTTP (§5.3): si ya no queda ruta ofrecible, la orden pasa a `PROGRAMADA`. [Seguro] Ningún T1 sale después de `salida(R4) − margen`. | §5.3 |
| 5 | Meta: botón de 31, variables, tarifa, ubicación en tiempo real | Botón: **aceptado** (§11.3). Variables: parámetros con nombre, nunca al final del cuerpo (§11.1, §11.5). Ubicación: §10.5. **Tarifa RD:** no verificada → Q2 (no bloquea) | §10.5, §11 |

## 2. Decisión

### 2.1 Resumen

1. **Historial (§4).** Trigger `TR_FACTURA_DELIVERY_ESTADO_HIST`, sin cambios de concepto desde la rev. 6.
2. **Orden del bot (§6, §9.2).** `SLS_WA_ORDEN`, 1 por factura, con su estado (`NUEVA` … `CANCELADA`), ruta ofrecida y asignada, plazo, contador de plantillas y próxima revisión. La crea el trigger al pasar a DESPACHADA o PENDIENTE (si el envío automático está encendido); el worker la gobierna.
3. **Calendario (§5).** `CalendarioRutas` (puro): 4 salidas configurables, margen de envío (5) y corte (0), ventana de plantillas 08:00 → salida R4 − margen (17:55), 7 días, feriados. `PlazoOrden` (puro): 48 h desde T1 aceptada, pausa en feriados, redondeo al siguiente corte.
4. **Cadencia y antispam (§7).** `PlanificadorOrden` (puro) decide T1/T2/T3, avisos libres, paso silencioso, promesa incumplida y vencimiento. Topes: 3 plantillas y 7 proactivos por orden, 1 plantilla por celular y día (con agrupación), 12 h entre plantillas, calidad del número.
5. **Worker (§8).** `BotDespachador` con applock + leases + keep-alive; reverifica antes de enviar; 1 reintento solo en errores temporales.
6. **Conversación (§10).** `MaquinaBot.Decidir` (pura): ubicación válida = confirmación, respondida con el **texto del dueño** (B3, §10.6); "No estaré disponible"; "Pedir ayuda"; baja; solicitud de ubicación con `location_request_message`; `unsupported`/ubicación en tiempo real → se pide la ubicación fija.
7. **Plantillas (§11).** `delivery_coordination_first` (T1), `_reminder` (T2, **sin encabezado**), `_last_notice` (T3), Utilidad, `es_DO`, parámetros con nombre, botones por índice (`ENVIAR_UBICACION`, `NO_DISPONIBLE`). `nps_post_delivery` **aprobada como UTILITY** (§11.6). Se siembran **en pausa** hasta su aprobación en la WABA de cada entorno (O1).
8. **Devoluciones (§6.3).** Reacción a la devolución existente: 1 recoordinación; 2.ª devolución o rechazo del cliente → `SIN_COORDINACION`.
9. **Pantallas (§13).** Consulta (estado de la orden + marca), traza (E29–E41), **Listas por ruta**, **configuración** (salidas, margen, corte, plazo), **feriados**, **Marcar como gestionada** (`FACTURA_DELIVERY_ASIGNAR`, confirmado por el dueño), **Completar datos** (también celular sin WhatsApp), chips en Asignación (solo lectura).
10. **Tiempo real (§13.12, decisión del dueño).** "Listas por ruta" se actualiza por **SignalR 2** (`Microsoft.AspNet.SignalR` 2.4.3, OWIN sobre MVC 5): el servidor publica avisos sin datos personales y el cliente recarga `Listas_Ruta`. Transporte negociado (WebSockets, SSE o long polling). Hub autorizado con un token firmado de los mismos permisos que la pantalla. Sin refresco periódico.
11. **Se mantiene de rev. 6/7:** historial con trigger, applock + leases, keep-alive, bandeja durable, idempotencia y firma HMAC, dos bases con guarda `DB_NAME()`, idioma por plantilla (`es_DO`), número de pruebas con override del webhook de su WABA a `https://development.slsrd.com/webhook/whatsapp`, filtro de WABA y número por entorno, encuesta `nps_post_delivery` con `NPS_DETRACTOR`/`NPS_PASIVO`/`NPS_PROMOTOR`.
12. **Gasto (N3):** `ENCOLAR_ACTIVO = 0`, `WhatsApp_Bot_Activo = false`, las 3 plantillas nuevas y `nps_post_delivery` nacen en pausa en la base del bot.
13. **Compromiso operativo (nuevo):** el texto de confirmación promete que **el mensajero contactará al cliente antes de llegar**. El sistema no lo automatiza; es una obligación de operaciones (O13, riesgo §18).

### 2.2 Flujo de un cambio de estado

```mermaid
sequenceDiagram
    autonumber
    actor U as Mensajero / oficina / API
    participant APP as Controlador + CD (SESSION_CONTEXT)
    participant SP as SP existente (sin cambios)
    participant TR as TR_FACTURA_DELIVERY_ESTADO_HIST
    participant DB as Historial + SLS_WA_ORDEN + cola de encuesta
    participant W as BotDespachador (applock, leases, keepalive)
    participant META as Graph API v27.0
    participant HUB as ListasRutaHub (SignalR)

    U->>APP: Recoger / Recibir / Asignar / Quitar / Entregar / Devolución / alta por API
    APP->>SP: sp_set_session_context(autor) + EXEC sp_...
    SP->>TR: UPDATE o INSERT FACTURA_DELIVERY (1..N filas)
    TR->>DB: historial (de → a, autor, UTC)
    TR->>DB: si ENCOLAR_ACTIVO y pasa a DESPACHADA/PENDIENTE: INSERT orden NUEVA (PK, IGNORE_DUP_KEY)
    TR->>DB: si la orden existe: SENAL = 1, PROXIMA_REVISION = ahora (estado o CLIENTE/DIRECCION/CELULAR)
    TR->>DB: si pasa a E. CLIENTE y la encuesta no está en pausa: cola ENCUESTA
    SP-->>APP: resultado igual que hoy
    APP->>W: Despertar()
    W->>DB: sp_getapplock + reclamar órdenes con PROXIMA_REVISION <= ahora (lease 120 s)
    W->>DB: contexto (factura, historial nuevo, conversación, devoluciones, config, feriados, calidad)
    W->>W: PlanificadorOrden(orden, contexto, ahoraRD) → transición + acciones + próxima revisión
    alt T1/T2/T3 (ventana cerrada)
        W->>DB: reservar celular-día + paso (PK) y ENVIANDO
        W->>META: POST /messages (plantilla, es_DO, parámetros con nombre, payloads por índice)
        W->>DB: aceptado → mensaje + E04/E29 (+ E33 si es T1) + CONTACTANDO
    else equivalente libre (ventana abierta)
        W->>META: texto o interactivo libre (B6/B7/B10/B11/B4b/B13)
    else paso silencioso / promesa incumplida / vencimiento
        W->>DB: E31 / E37 / E34 sin mensaje (B10 solo con ventana abierta)
    end
    W-->>HUB: tras el COMMIT, si cambió algo visible en Listas: aviso (sin datos personales)
```

### 2.3 Flujo de un mensaje entrante

```mermaid
sequenceDiagram
    autonumber
    participant META as Meta (webhook)
    participant WH as WhatsAppWebhookController
    participant IN as SLS_WA_ENTRANTE
    participant W as BotDespachador
    participant MB as MaquinaBot (pura)
    participant DB as SP del bot
    participant HUB as ListasRutaHub

    META->>WH: POST (X-Hub-Signature-256)
    WH->>WH: HMAC en tiempo constante
    WH->>WH: entry.id = WhatsApp_WabaId y phone_number_id = WhatsApp_PhoneNumberId del entorno (si no, INFO y 200 sin guardar)
    WH->>IN: sp_SLS_WA_Entrante_Registrar(wamid, ...)
    alt no se pudo guardar
        WH-->>META: 500 → Meta reintenta
    else NUEVO / REINTENTAR / YA_PROCESADO
        WH->>DB: statuses, template_category_update, user_preferences, phone_number_quality_update (inline, idempotente)
        WH-->>META: 200
        WH->>W: Despertar()
    end
    W->>IN: reclamar PENDIENTE/ERROR (FIFO)
    W->>DB: sp_SLS_WA_Factura_Resolver(context.id → grupo; BSUID; teléfono)
    W->>MB: Decidir(entrada, órdenes del grupo, conversación, ahoraRD, config)
    MB-->>W: eventos + transiciones de orden + respuesta
    W->>DB: aplicar (una transacción)
    W-->>HUB: si la orden quedó LISTA_PARA_RUTA: aviso ORDEN_LISTA
    W->>META: respuesta (solo dentro de la ventana de 24 h; con pin válido = B3 del dueño)
    W->>IN: PROCESADO (si falla → ERROR y reintento)
```

### 2.4 Archivos a crear o modificar

| Capa | Archivo | Acción |
|---|---|---|
| BD | `mssql_database/migrations/017_factura_historial_estados.{up,down}.sql` | Crear |
| BD | `mssql_database/migrations/018_whatsapp_bot_modelo.{up,down}.sql` | Crear (contenido rev. 8, §14.2) |
| BD | `mssql_database/migrations/019_whatsapp_bot_procedimientos.{up,down}.sql` | Crear (contenido rev. 8, §14.3) |
| BD (pruebas) | `mssql_database/tests/017_…`, `018_…`, `019_…_casos.sql` | Crear (ASCII, sin BOM, guarda de base) |
| BD (servidor) | `mssql_database/tests/005_exportar_definiciones_servidor.sql` (O4) | Crear |
| Entidad | `CapaEntidad/WhatsApp_DTOs.cs` (`parameter_name`, `WhatsAppBotones.EnviarUbicacion/NoDisponible/Nps*` + legados, `unsupported`, `location_request_message`), `CapaEntidad/WhatsApp/Bot_Modelos.cs` (incluye `AvisoListas`) | Modificar / crear |
| Datos | `CapaDatos/CD_WhatsAppBot.cs` (lanza excepciones), `CapaDatos/ConexionAutor.cs` + uso en los CD que cambian estado | Crear / modificar |
| Negocio (puras) | `TelefonoE164`, `CalendarioRutas`, `PlazoOrden`, `PlanificadorOrden`, `AgrupadorCelular`, `MaquinaBot`, `TextosBot`, `ClasificadorErroresMeta`, `IdsInteractivos`, `ValidadorConfigBot`, `DatosRequeridos`, `CategoriaNps`, `VariablesPlantilla`, **`TokenListas`** | Crear |
| Negocio | `BotDespachador`, `ProcesadorOrden`, `ProcesadorEncuesta`, `ProcesadorEntrada`, `PurgaRetencion`, `CN_WhatsAppBot`, `Infraestructura/KeepAliveService.cs` + `KeepAliveConfig.cs`, `Utilidades/HoraRD.cs`, **`Infraestructura/INotificadorListas.cs`** | Crear |
| Negocio | `CN_WhatsApp.cs`, `WhatsAppClientService.cs` (plantilla genérica, idioma de la plantilla, solicitud de ubicación) | Modificar |
| Presentación | `WhatsAppWebhookController.cs` (filtro de entorno, `unsupported`, calidad), `SaludController.cs`, `WhatsAppBotController.cs`, `Filters/FiltroAutorCambio.cs`, `FilterConfig.cs`, `Global.asax.cs`, `RouteConfig.cs` | Modificar / crear |
| Presentación (SignalR) | **`Startup.cs`**, **`Hubs/ListasRutaHub.cs`**, **`Hubs/AutorizarListasAttribute.cs`**, **`Infraestructura/NotificadorListasSignalR.cs`**, `packages.config`, `Web.config` (binding redirects de Owin) | Crear / modificar |
| Vistas | `_Home_A_Delivery_Consulta.cshtml`, `_WA_Traza_Modal.cshtml`, `_WA_Config_Modal.cshtml`, **`_WA_Listas_Ruta_Modal.cshtml`**, **`_WA_Feriados_Modal.cshtml`**, vista de Asignación (chips + botón "Listas por ruta") | Modificar / crear |
| JS | `Home_A_F_D_Consulta.js`, `Home_A_F_D_Asignacion.js`, `WhatsAppBot/WA_Traza.js`, `WA_Traza_Render.js`, `WA_Config.js`, **`WA_Listas_Ruta.js`**, **`WA_Feriados.js`**, **`WA_Chips.js`**, **`Scripts/jquery.signalR-2.4.3.min.js`** (del paquete) | Modificar / crear |
| CSS | `Content/WA_Traza.css` | Crear |
| Rutas | `_ConfiguracionRutas.cshtml` (incluye la URL del token y `/signalr`) | Modificar |
| Config | `Web.config`, `_secrets/appSettings.secrets.example.config` | §13.11 |
| Tests | `Tests/WhatsAppUnitTests.cs`, `Tests/WhatsAppBot/*.test.js` | Modificar / crear |
| CI | `.github/workflows/backend-iis-deploy.yml` | Tests JS, secretos, post-deploy del keepalive, restaurar paquetes NuGet nuevos |
| Docs | `Notas_Version.js`, `Tutor.js`, `README.md`, tests de novedades | Modificar |

## 3. Decisión de stack visual y UI

- **Componentes:** Bootstrap 5 existente (UX §2). Se descartan FlyonUI, DaisyUI y Shadcn: segunda fuente de estilos sin beneficio (HV-FE-001).
- **Iconos:** Font Awesome 6 ya cargado (`fa-route`, `fa-motorcycle`, `fa-moon`, `fa-circle-pause`, `fa-forward`, `fa-diagram-next`, `fa-hourglass-start`, `fa-rotate-left`, `fa-calendar-check`, `fa-phone-slash`, `fa-user-pen`, `fa-user-check`, `fa-clipboard-check`, `fa-tower-broadcast` para el indicador "En vivo").
- **Gráficos:** ninguno; métricas por SQL (Q9).
- **Layout:** el actual. Traza en `modal-lg modal-dialog-scrollable`. **"Listas por ruta"**: `modal-xl modal-dialog-scrollable modal-fullscreen-md-down`, bento de 4 tarjetas (`row g-3`, `col-lg-3`/`col-md-6`/`col-12`, UX §19.3), con un indicador de conexión en la cabecera ("En vivo" / "Reconectando…" / "Sin conexión en vivo · Actualizar") [PROPUESTA ARCH, texto a confirmar por UX]. Feriados: `modal-lg` con DataTable compacta (UX §19.5). Sin selector dark/light nuevo.
- **Dependencias autorizadas (rev. 8, decisión del dueño):**
  - **NuGet:** `Microsoft.AspNet.SignalR` **2.4.3** (metapaquete: `Microsoft.AspNet.SignalR.Core`, `Microsoft.AspNet.SignalR.SystemWeb`, `Microsoft.AspNet.SignalR.JS`), con sus dependencias transitivas `Microsoft.Owin`, `Microsoft.Owin.Host.SystemWeb`, `Microsoft.Owin.Security` y `Owin`. Solo en `CapaPresentacionAdmin`. `backend-dev` queda autorizado a instalarlos.
  - **Cliente:** `jquery.signalR-2.4.3.min.js` (incluido en `Microsoft.AspNet.SignalR.JS`; requiere jQuery, ya presente).
  - **No se autoriza** ningún otro paquete npm ni NuGet (ni el backplane `Microsoft.AspNet.SignalR.SqlServer`, §13.12).
- Frontend restante: Bootstrap 5, jQuery, DataTables, SweetAlert v1, Font Awesome 6. Backend: BCL .NET 4.7.2, Dapper, Newtonsoft.

## 4. Historial de estados (sin cambios de concepto)

Trigger **`dbo.TR_FACTURA_DELIVERY_ESTADO_HIST`** (`AFTER INSERT, UPDATE`), set-based, diseñado para no fallar nunca (sin `CHECK` ni FK en lo que escribe, tamaños ≥ origen, `LEFT` en textos, sin índices filtrados, `IGNORE_DUP_KEY`, sin conjuntos de resultados):

1. Sale si no hay filas o si el UPDATE no toca `ESTADO_TEXTO`, `CLIENTE`, `DIRECCION` ni `CELULAR`.
2. **Historial** (si `UPDATE(ESTADO_TEXTO)`): una fila por `CODIGO_ID` cuyo estado cambió, en `FACTURA_DELIVERY_ESTADO_HIST` (`ID` bigint PK, `CODIGO_ID`, `NFACTURA`, `OPERACION` I/U, `ESTADO_DE`, `ESTADO_A`, `FECHA_UTC`, `AUTOR_TIPO`/`AUTOR_ID`/`AUTOR_NOMBRE`, `ORIGEN`, `FUENTE_AUTOR` C/F/N; índices por `CODIGO_ID` y `(ESTADO_A, FECHA_UTC)`). Hitos en `SLS_SISTEMA_HITO` (`HISTORIAL_ESTADOS_DESDE`, `KEEPALIVE_INICIO`, `KEEPALIVE_ULTIMO_OK`), por base.
3. **Orden (rev. 8):**
   - `ESTADO_A IN ('DESPACHADA','PENDIENTE')` y `SLS_WA_CONFIG.ENCOLAR_ACTIVO = 1` → `INSERT SLS_WA_ORDEN (CODIGO_ID, NFACTURA, ESTADO_ORDEN='NUEVA', PROXIMA_REVISION_UTC=ahora, SENAL=1)` con `IGNORE_DUP_KEY` (lo primero que ocurra; DESPACHADA → PENDIENTE no crea otra).
   - Cualquier cambio de estado de una factura con orden → `UPDATE SLS_WA_ORDEN SET SENAL = 1, PROXIMA_REVISION_UTC = ahora`. El worker interpreta la transición leyendo el historial posterior a `ULT_HIST_ID` (idempotente).
4. **Encuesta:** `ESTADO_A = 'E. CLIENTE'` y `nps_post_delivery` sin pausa manual → `INSERT SLS_WA_ENVIO_PROGRAMADO (CODIGO_ID, 'ENCUESTA')` (PK + `IGNORE_DUP_KEY`).
5. **Datos** (`UPDATE(CLIENTE) OR UPDATE(DIRECCION) OR UPDATE(CELULAR)`, solo filas cuyo valor cambió): `UPDATE SLS_WA_ORDEN SET SENAL = 1, PROXIMA_REVISION_UTC = ahora, DATOS_CAMBIO_UTC, DATOS_CAMBIO_POR_*` (de `SESSION_CONTEXT`) y, si cambió el celular, `CELULAR_ANTERIOR = deleted.CELULAR`. No decide si están completos: lo reevalúa el worker (`DatosRequeridos`). No escribe en `SLS_WA_EVENTO` (tiene índice filtrado).

**Autor:** `SESSION_CONTEXT` (`sls.autor_*`, `sls.origen`) escrito por `ConexionAutor` desde `FiltroAutorCambio` (MVC y Web API) en `CD_Recogida`, `CD_Despacho`, `CD_Factura_Asignacion`, `CD_Mensajero` (incluida `Devolucion_Revisar`), `CD_Factuacion_Sincronizacion`, `CD_Factura_Delivery` (incluido `Guardar_Modificar`), `CD_Api_Factura`, `CD_Factura_Delivery_Asignacion_Entregar` y `CD_WhatsAppBot`; si no, deducido de la fila; si no, `SISTEMA`. [Probable] `sp_reset_connection` limpia el contexto: se escribe siempre (Q5).

**Facturas anteriores:** sin fila `I` = historial parcial; hitos E21 desde la fila y solo antes de `HISTORIAL_ESTADOS_DESDE`.

**Descartado:** modificar los 13 SP (volcados no fiables), `LOG_EVENTOS` (genérica, sin índice), CDC/Change Tracking (SQL Agent o sin valor anterior), historial desde C# (no ve masivos ni scripts), autor como parámetro (cambia firmas de producción).

## 5. Rutas, calendario y plazo (rev. 8)

### 5.1 Parámetros (`SLS_WA_CONFIG`)

| Parámetro | Defecto | Regla (`ValidadorConfigBot`) |
|---|---|---|
| `VENTANA_INICIO` | 08:00 | Múltiplo de 5 min; `salida(R1) − MARGEN ≥ VENTANA_INICIO` |
| `RUTAS_SALIDA` | `1|11:30;2|13:30;3|15:30;4|18:00` | 4 rutas fijas, salidas estrictamente crecientes, múltiplos de 5 min, ≤ 23:55. Hora de Santo Domingo, sin días: aplican los 7 días |
| `MARGEN_ENVIO_MIN` | 5 | Entero 1–120 |
| `CORTE_MIN` | 0 | Entero 0–119 y **< `MARGEN_ENVIO_MIN`** |
| `PLAZO_ORDEN_H` | 48 | Entero 1–168 |
| Fin de la ventana | — | **Derivado:** `salida(R4) − MARGEN_ENVIO_MIN` (17:55). No se guarda |
| `MENU_INTERVALO_MIN`, `REINTENTO_MIN`, `DATOS_REVISION_MIN`, `RETENCION_DIAS` | 30 / 5 / 10 / 90 | Sin cambios |
| Fijos en código (no en UI) | — | 3 plantillas y 7 proactivos por orden; 12 h entre plantillas; aviso libre 45 min antes del corte, máx. 1 por ruta y 2 por día; umbral de bajas 2 % semanal; "Pedir ayuda" congela el cierre máx. 24 h |

**Feriados:** tabla `SLS_WA_FERIADO` (§9.9). Un feriado no ofrece rutas, no envía plantillas ni proactivos, no cuenta para el plazo. Las respuestas del bot son inmediatas siempre.

**Horario de atención** (M9 vs. M9b): la ventana de plantillas en un día no feriado (como en rev. 6: atención = envío).

### 5.2 `CalendarioRutas` (pura; recibe `ahoraRD`, config y feriados)

| Función | Definición |
|---|---|
| `EsHabil(d)` | `d` no está en `SLS_WA_FERIADO` |
| `EnVentana(t)` | `EsHabil(día(t))` y `VENTANA_INICIO ≤ hora(t) ≤ salida(R4) − MARGEN` |
| `RutaOfrecida(t)` | En un día hábil, la primera ruta `r` con `t ≤ salida(r) − MARGEN`. Si no hay, `null` (no se envía T1/T2 ese día). Variables: `cutoff_time = salida − CORTE`, `route_time = salida`, `delivery_day = "hoy"` (siempre; no hay víspera) |
| `RutaAsignada(t)` | Primera ruta `r` de hoy (hábil) con `t < salida(r) − CORTE`; si no hay, **R1 del siguiente día hábil** |
| `EstadoRuta(r, t)` | `ABIERTA` si `t < salida − CORTE`; `CERRADA` si `salida − CORTE ≤ t < salida`; `SALIO` si `t ≥ salida` |
| `SiguienteApertura(t)` | `VENTANA_INICIO` del siguiente día hábil (o de hoy si aún no llegó y hoy es hábil) |

**Ejemplos (defecto: margen 5, corte 0):**

| Momento | Resultado |
|---|---|
| T1 a las 09:40 | Ofrece R1: `cutoff_time` "11:30 AM", `route_time` "11:30 AM", "hoy" |
| T1 a las 11:25 / 11:26 | R1 / R2 |
| Factura a PENDIENTE a las 17:50 | T1 ≤ 17:55 con R4 de hoy |
| A las 17:54 y el worker no llega antes de las 17:55 | `PROGRAMADA` para las 08:00 del siguiente día hábil (E40) |
| 17:56, 18:30, 22:00 | `PROGRAMADA`; T1 entre 08:00 y 08:05 con R1 "hoy" |
| Domingo 09:00 no feriado | T1 inmediato con R1 del domingo |
| Martes 21:00 con miércoles feriado | T1 el jueves 08:00 |
| Pin 11:28 / 11:30 / 18:05 (PENDIENTE) | R1 hoy / R2 hoy / R1 del siguiente día hábil (B3 dice "11:30 AM" / "1:30 PM" / "el miércoles 16/12 a las 11:30 AM") |
| Corte 3 min | R1 solo si el pin llega antes de las 11:27 |
| Margen 10 min | Último T1 con R1 a las 11:20; último del día a las 17:50 |

### 5.3 Envío dentro del margen (comprobación final)

Justo antes del HTTP de T1/T2, `ProcesadorOrden` recalcula `RutaOfrecida(ahora + 20 s)` (margen de seguridad por latencia). Si es `null`, no envía: T1 → `PROGRAMADA` (E40); T2 → siguiente apertura. Si cambió de ruta, se envía con la nueva y E29 lo refleja. [Seguro] Así se cumple "0 T1 después de `salida − margen`" aunque el worker llegue tarde (arranque en frío).

### 5.4 `PlazoOrden` (pura)

- **Inicio:** cuando Meta acepta el **primer contacto** de la orden (T1, o B13 si el primer contacto fue libre con la ventana abierta, §7.4). Sin aceptación no hay plazo ni cierre (HU-08, HU-16).
- **Cálculo:** se suman `PLAZO_ORDEN_H` horas contando solo el tiempo de días hábiles (cada feriado congela 24 h) y se **redondea al siguiente corte** (`salida − CORTE`) de un día hábil. Ej.: T1 lunes 09:40 → miércoles 09:40 → **miércoles 11:30**; con martes feriado → **jueves 11:30**.
- **Recálculo:** al agregar o quitar un feriado, el worker recalcula `PLAZO_VENCE_UTC` de las órdenes con plazo en curso (E33 "Plazo recalculado"). Un cambio de `PLAZO_ORDEN_H`, salidas o corte solo afecta a los plazos que empiecen después.
- **Devolución aceptada (1.ª):** `vence = max(vigente, PlazoOrden.Redondear(devolución + 24 h))` [Probable: el redondeo al corte se aplica por coherencia; la spec solo dice "+ 24 h"].
- **Pedir ayuda:** si al vencer hay atención abierta, el cierre se aplaza hasta que se resuelva, como máximo 24 h (E33 "Cierre aplazado").
- **No aplica** si la orden está `LISTA_PARA_RUTA`, `EN_RUTA` o cerrada.

## 6. Máquina de estados de la ORDEN del bot (spec §2.4, UX §19.1)

No son estados de factura: la factura conserva sus 7 estados y el bot no la modifica (salvo la NOTA con el pin, como hoy).

### 6.1 Diagrama

```mermaid
stateDiagram-v2
    [*] --> NUEVA: factura a DESPACHADA o PENDIENTE (trigger)
    NUEVA --> DATOS_INCOMPLETOS: falta nombre, direccion o celular valido (E26)
    DATOS_INCOMPLETOS --> NUEVA: datos completados (E27)
    NUEVA --> PROGRAMADA: fuera de ventana, feriado o sin ruta ofrecible (E40)
    NUEVA --> CONTACTANDO: T1 aceptada (inicia plazo)
    PROGRAMADA --> CONTACTANDO: T1 aceptada (inicia plazo)
    CONTACTANDO --> SIN_WHATSAPP: 131026
    SIN_WHATSAPP --> NUEVA: celular corregido (E41)
    CONTACTANDO --> CONTACTANDO: paso silencioso (E31) o T2/T3
    CONTACTANDO --> EN_CONVERSACION: el cliente responde
    CONTACTANDO --> LISTA_PARA_RUTA: pin valido y PENDIENTE
    EN_CONVERSACION --> LISTA_PARA_RUTA: pin valido y PENDIENTE (o llega a PENDIENTE con pin)
    EN_CONVERSACION --> NO_DISPONIBLE_HOY: No estare disponible
    NO_DISPONIBLE_HOY --> EN_CONVERSACION: 08:00 del siguiente dia habil
    NO_DISPONIBLE_HOY --> LISTA_PARA_RUTA: pin valido
    EN_CONVERSACION --> PAUSA_AYUDA: Pedir ayuda
    PAUSA_AYUDA --> EN_CONVERSACION: atencion resuelta
    LISTA_PARA_RUTA --> LISTA_PARA_RUTA: salida sin ASIGNADA (E37, ruta siguiente)
    LISTA_PARA_RUTA --> EN_RUTA: factura ASIGNADA
    EN_RUTA --> LISTA_PARA_RUTA: Quitar en Asignacion (sin devolucion)
    EN_RUTA --> ENTREGADA: E. CLIENTE o RECIBIDA
    EN_RUTA --> DEVUELTA_A_SLS: 1.a devolucion ACEPTADA (no rechazo)
    DEVUELTA_A_SLS --> EN_CONVERSACION: B11 o plantilla enviada
    DEVUELTA_A_SLS --> SIN_COORDINACION: sin contacto posible
    EN_RUTA --> SIN_COORDINACION: 2.a devolucion o rechazo del cliente
    CONTACTANDO --> SIN_COORDINACION: vence el plazo
    EN_CONVERSACION --> SIN_COORDINACION: vence el plazo
    NO_DISPONIBLE_HOY --> SIN_COORDINACION: vence el plazo
    SIN_WHATSAPP --> SIN_COORDINACION: vence el plazo
    SIN_COORDINACION --> EN_RUTA: el despacho la asigna
    ENTREGADA --> [*]
    CANCELADA --> [*]
```

`CANCELADA` se alcanza desde cualquier estado no final (factura eliminada, ANULADA o liquidada); se omite del diagrama por legibilidad.

### 6.2 Reacción a los estados de la factura (los lee el worker del historial)

| Transición de la factura | Efecto en la orden |
|---|---|
| — → DESPACHADA / PENDIENTE (lo primero) | Crea `NUEVA` (trigger) |
| DESPACHADA → PENDIENTE | No repite T1. Si ya hay pin válido → `LISTA_PARA_RUTA` (`RutaAsignada(ahora)`, E30) + **B4b** si la ventana está abierta |
| PENDIENTE → ASIGNADA | → `EN_RUTA` (desde cualquier estado no final, incluido `SIN_COORDINACION`; quita marcas salvo "gestionada") |
| ASIGNADA → PENDIENTE **con** `DELIVERY_DEVOLUCION` ACEPTADA nueva | §6.3 |
| ASIGNADA → PENDIENTE **sin** devolución ("Quitar") | → `LISTA_PARA_RUTA` si tiene pin (nueva `RutaAsignada`, E30), si no → `EN_CONVERSACION`; sin mensaje |
| → E. CLIENTE | → `ENTREGADA`; encuesta (cola aparte) |
| ASIGNADA → RECIBIDA (sin E. CLIENTE, migración 008) | → `ENTREGADA` con etiqueta `SIN_ENTREGA_CONFIRMADA`; si hay devolución POR REVISAR → alerta (§1.3 #2). Sin encuesta |
| → ANULADA, eliminada (DELETE) o liquidada | → `CANCELADA`; se cancelan los envíos programados (E05 con motivo) |

### 6.3 Devolución (HU-18; proceso existente, el bot solo reacciona)

1. El worker busca `DELIVERY_DEVOLUCION` con `ESTADO='ACEPTADA'`, misma factura y `CODIGO_ID > ORDEN.ULT_DEVOLUCION_ID` (idempotente; guarda el id).
2. `MOTIVO = 'CLIENTE NO QUIERE EL PRODUCTO'` → `SIN_COORDINACION`, motivo `RECHAZO_CLIENTE` (E36 + E34). Sin mensaje.
3. Si es la **2.ª** aceptada → `SIN_COORDINACION`, motivo `SEGUNDA_DEVOLUCION` (E36 "2.ª devolución"). La factura queda PENDIENTE.
4. Si es la 1.ª → `DEVUELTA_A_SLS` (E36), se borra la ruta asignada, `vence` según §5.4 y:
   - ventana de 24 h abierta → **B11** libre (solicitud de ubicación) a cualquier hora;
   - cerrada → **T2** si no se envió; si no, **T3** si no se envió (con el vencimiento nuevo), dentro de la ventana de plantillas y del tope de 3 [Probable: la spec dice "otra plantilla de Utilidad dentro del máximo de 3"; T3 es la única que queda];
   - tope agotado y ventana cerrada → `SIN_COORDINACION`, motivo `DEVOLUCION_SIN_CONTACTO`.
   - Enviado el mensaje → `EN_CONVERSACION`; al recibir el pin → `LISTA_PARA_RUTA` (HU-14) y B3.
5. RECHAZADA o CANCELADA: nada (la factura sigue ASIGNADA).

### 6.4 Motivos de `SIN_COORDINACION`

`PLAZO_48H` (con submotivo del estado al vencer: sin respuesta / no disponible / sin WhatsApp), `SEGUNDA_DEVOLUCION`, `DEVOLUCION_SIN_CONTACTO`, `RECHAZO_CLIENTE` (nuevo, O9). Sub-marca `UBICACION_RECIBIDA` cuando el cliente envía un pin después del cierre (no se asigna ruta). `GESTIONADA_UTC` quita la marca (E35); el bot no vuelve a escribir proactivamente.

## 7. Cadencia T1–T3 y antispam (`PlanificadorOrden`, pura)

**Entrada:** orden, conversación, factura, plantillas enviadas, celular-día, calidad del número, `ahoraRD`, config, feriados. **Salida:** transición, acciones (`ENVIAR_PLANTILLA(paso)`, `ENVIAR_LIBRE(código)`, `EVENTO`, `MARCAR`, `AVISO_LISTAS`) y `PROXIMA_REVISION_UTC`.

### 7.1 Calendario de contacto

| Paso | Cuándo | Condiciones |
|---|---|---|
| T1 | Al crear la orden si `EnVentana(ahora)` y `RutaOfrecida(ahora)`; si no, `SiguienteApertura` (`PROGRAMADA`, E40) | Datos completos, sin baja, plantilla ACTIVA, `WhatsApp_Bot_Activo`. Si no hay envío posible → no se envía, **el plazo no empieza**, alerta (E38 + alerta) |
| T2 | `VENTANA_INICIO` del siguiente día hábil con ≥ 12 h desde la última plantilla (por eso su texto dice "la entrega de hoy") | Estado `CONTACTANDO`, `EN_CONVERSACION` o `NO_DISPONIBLE_HOY`, sin pin. Si T2 no está aprobada (§11.5), se salta a la regla de T3 y queda E38 "T2 no disponible" |
| T3 | `VENTANA_INICIO` del día hábil en que vence el plazo, ≥ 12 h desde la anterior y antes del vencimiento | Además: T1 o T2 llegaron a `delivered` (si ninguno → no T3, E38 "T1 y T2 sin entregar") |
| Equivalente libre | En la hora de T2/T3 con la **ventana de 24 h abierta** | Se envía B6 (libre) en lugar de la plantilla; no cuenta en las 3 |
| Aviso libre B7 | `corte(r) − 45 min` de cada ruta de hoy, solo a `EN_CONVERSACION` sin pin con ventana abierta y dentro de la ventana de plantillas | Máx. 1 por ruta y 2 por día |
| Retoma de `NO_DISPONIBLE_HOY` | `VENTANA_INICIO` del siguiente día hábil | B6 libre si la ventana sigue abierta; si no, la siguiente plantilla no usada (T2 o T3), que cuenta |
| Paso silencioso | `ahora ≥ corte(ruta ofrecida)` | `RUTA_OFRECIDA` = siguiente ruta (o R1 del siguiente día hábil), E31, **0 mensajes** |
| Promesa incumplida | `ahora ≥ salida(ruta asignada)` y la factura no está ASIGNADA | Siguiente ruta (`RutaAsignada(ahora)`), E37, marca, alerta y aviso `CAMBIO_MARCA` al hub; **B10** solo con ventana abierta |
| Vencimiento | `ahora ≥ PLAZO_VENCE_UTC` (≤ 5 min por el tick) | `SIN_COORDINACION` (§6.4), se cancelan los envíos pendientes |

[Probable] Si T2 se reprograma fuera de las 08:00 (calidad del número, agrupación o retoma tardía), "la entrega de hoy" sigue siendo correcto porque T2 solo se envía cuando `RutaOfrecida` es de hoy; la comprobación final (§5.3) lo garantiza.

### 7.2 Topes (todos en el motor o en la reserva previa al HTTP)

- **≤ 1 envío exitoso por plantilla y orden:** PK `SLS_WA_ORDEN_PLANTILLA (CODIGO_ID, PASO)`. Un T1 fallido por 131026 no cuenta como exitoso: se puede reenviar tras corregir el celular.
- **≤ 3 plantillas por orden:** consecuencia de la PK (3 pasos) + `PLANTILLAS_USADAS`.
- **≤ 7 proactivos por orden** (plantillas + libres proactivos): `PROACTIVOS_USADOS`.
- **≤ 1 plantilla de coordinación por celular y día:** PK `SLS_WA_CELULAR_DIA (TELEFONO_E164, FECHA_RD)`, reservada en la misma transacción que pasa la orden a `ENVIANDO`. La encuesta (otra conversación, tras la entrega) no consume este cupo.
- **≥ 12 h entre plantillas** de la misma orden.
- **Calidad del número** (`phone_number_quality_update`): amarilla → no T2; roja → solo T1 (y sin encuesta). Alerta al administrador.
- **Bajas:** con baja `TODO`, 0 plantillas y 0 proactivos; el plazo sigue.
- **Umbral:** bajas > 2 % de los contactados en 7 días → alerta (cálculo diario).

### 7.3 Agrupación por celular (HU-19)

Al reservar la plantilla del celular `P` para hoy, `AgrupadorCelular` (pura) reúne las órdenes de `P` con plantilla debida hoy:
- Paso enviado = el **menor** paso pendiente del grupo; las órdenes que ya usaron ese paso quedan fuera y pasan al siguiente día hábil (E38 "agrupada / este celular ya recibió una plantilla hoy").
- `company_name` = "Tienda X y Tienda Y" (2 empresas, ≤ 60 caracteres) o "{n} comercios".
- Ruta ofrecida común (se calcula en el envío); en T3, `deadline_*` = el vencimiento más temprano del grupo.
- El mensaje se liga a todas las facturas (`SLS_WA_MENSAJE_FACTURA`); cuenta como plantilla para cada orden; inicia el plazo de las que no lo tenían.
- **Un pin vale para todas las órdenes del grupo** que estén activas (en almacén → lista; en DESPACHADA → espera almacén).

### 7.4 Orden nueva con la ventana abierta (B13)

Si una orden `NUEVA` tiene datos completos y el celular tiene la ventana de 24 h abierta por otra orden activa: en lugar de T1 se envía **B13** libre ("Llegó otro paquete de {empresa}. ¿Lo enviamos junto a la misma ubicación?", botones aprobados "Sí, misma ubicación" `SLS|G|{id}|MISMA` / "Otra ubicación" `OTRA`). Su aceptación por Meta cuenta como primer contacto (inicia el plazo) y como proactivo. "Misma" copia el último pin válido del celular (fila 8 de §10.3); "Otra" → B2.

## 8. Worker, cola y envíos

### 8.1 Dónde corre y cómo sobrevive a IIS

- `BotDespachador` con `HostingEnvironment.RegisterObject`; tick cada 30 s con `QueueBackgroundWorkItem`; `Despertar()` desde el webhook, `Bot_Activar`, `Factura_Completar_Datos`, `Feriado_*`, `Orden_Marcar_Gestionada`, `Atencion_Resolver` y **`ConexionAutor`** tras cada SP que cambia estado (para cumplir "≤ 5 min" y el margen de 17:55).
- **Guarda de base:** si `DB_NAME()` ≠ `WhatsApp_Bot_BaseDatosEsperada`, no arranca, ERROR y el endpoint de salud lo informa.
- **Exclusión:** `sp_getapplock('SLS_WA_WORKER')` con conexión dedicada (ámbito de base: prod y dev no se bloquean).
- **Reclamo con lease** (contrato ilustrativo):

```sql
-- sp_SLS_WA_Orden_Reclamar: no reclama envios proactivos si ENCOLAR_ACTIVO = 0 (solo transiciones sin envio)
UPDATE TOP (@Lote) O WITH (ROWLOCK, READPAST, UPDLOCK)
   SET LEASE_HASTA_UTC = DATEADD(SECOND, @LeaseSeg, SYSUTCDATETIME()), INSTANCIA = @Instancia
OUTPUT inserted.CODIGO_ID, inserted.ESTADO_ORDEN, inserted.VERSION
  FROM dbo.SLS_WA_ORDEN O
 WHERE O.PROXIMA_REVISION_UTC <= SYSUTCDATETIME()
   AND (O.LEASE_HASTA_UTC IS NULL OR O.LEASE_HASTA_UTC < SYSUTCDATETIME())
   AND O.ESTADO_ORDEN NOT IN ('ENTREGADA','CANCELADA');
```

- **Leases vencidos:** la orden se vuelve a reclamar; un envío `ENVIANDO` sin respuesta pasa a `INCIERTO` (no se reintenta).
- **Orden del tick:** 1) bandeja (siempre; el bot responde aunque `ENCOLAR_ACTIVO = 0`; solo `WhatsApp_Bot_Activo = false` lo impide); 2) órdenes debidas; 3) encuestas; 4) alertas (plantillas, calidad, umbral de bajas, plantilla en pausa con órdenes esperando); 5) **avisos de cambio de estado de ruta** (`ESTADO_RUTA` al llegar el corte o la salida de cada ruta de hoy, §13.12); 6) purga diaria.
- **Publicación en tiempo real:** después de cada `COMMIT` que cambia algo visible en "Listas por ruta", el worker llama a `INotificadorListas.Publicar(aviso)` (§13.12). Es "mejor esfuerzo": un fallo se registra como WARN y nunca deshace ni retrasa la transición.
- **Lote** 20; timeout HTTP 15 s.
- **Interruptor apagado:** no se crean órdenes nuevas (sin inundación al encender) y no se envía nada proactivo; las transiciones por estado de factura y las respuestas siguen. Al encender, las órdenes `NUEVA`/`PROGRAMADA` que sigan elegibles reciben T1 (el plazo no corrió). `Bot_Activar(true)` devuelve cuántas.

**Descartado:** envío síncrono (> 1 s), `Task.Run` (muere al reciclar), Hangfire (dependencia), servicio de Windows y SQL Agent (no disponibles en site4now), Service Broker (complejidad), pulso externo (rechazado por el dueño).

### 8.2 Reverificación antes de enviar

`sp_SLS_WA_Orden_Contexto` trae en una lectura: factura (estado, liquidación, cliente, dirección, celular, empresa), historial desde `ULT_HIST_ID`, devoluciones nuevas, conversación, bajas, plantillas (pausa, idioma, categoría), celular-día, calidad, config y feriados.

| # | Condición | Resultado |
|---|---|---|
| 1 | Factura eliminada / ANULADA / liquidada | `CANCELADA`, E05 (`FACTURA_ELIMINADA` / `ANULADA_EN_COLA` / `LIQUIDADA`) |
| 2 | Estado de factura que ya no admite contacto (E. CLIENTE, RECIBIDA) | Transición de §6.2, se cancela el envío (E05 `E_CLIENTE_EN_COLA` / `ESTADO_NO_ELEGIBLE`) |
| 3 | Baja `TODO` | E05 `BAJA`; sin envío |
| 4 | Datos incompletos (`DatosRequeridos`: `CLIENTE`, `DIRECCION`, `CELULAR` válido) | `DATOS_INCOMPLETOS`, E26 una vez, sin plazo ni aviso al comercio |
| 5 | Plantilla en pausa (manual, por error o por categoría) o `WhatsApp_Bot_Activo = false` | Sin envío, sin plazo; E38 + alerta; se reintenta en `DATOS_REVISION_MIN` |
| 6 | Topes de §7.2 | E38 con motivo; siguiente apertura |
| 7 | Fuera de ventana / feriado / sin ruta ofrecible | `PROGRAMADA` (E40) o siguiente apertura |
| 8 | Staging fuera de `WhatsApp_Bot_TelefonosPermitidos` | E05 `NO_PERMITIDO_ENTORNO` |
| 9 | Todo correcto | Reserva (paso + celular-día) → `ENVIANDO` → comprobación final §5.3 → HTTP |

**Encuesta** (`ProcesadorEncuesta`, cola `SLS_WA_ENVIO_PROGRAMADO` tipo `ENCUESTA`): en ventana y día hábil; sin celular/inválido → E05; baja `TODO` → E05; **baja `MARKETING` → también se omite** (E05 `PREFERENCIA_CLIENTE`) por cortesía: con la plantilla en UTILITY Meta no la bloquearía, pero el cliente pidió no recibir promociones y una encuesta no es imprescindible [decisión ARCH, confirmable por el dueño]; sin nombre si la plantilla usa `customer_name` → E05 `DATOS_INCOMPLETOS`; fuera de horario → E03 y espera.

### 8.3 Resultado del envío

Si Meta acepta: una transacción guarda el mensaje (+ `SLS_WA_MENSAJE_FACTURA`), `SLS_WA_ORDEN_PLANTILLA` = `ENVIADA`, contadores, E04 + E29 (+ E33 y `CONTACTANDO` si es el primer contacto). `statuses` posteriores actualizan `ENTREGADA`/`LEIDA`/`FALLIDA` (orden y tolerancia a duplicados por `SLS_WhatsApp_Mensajes`).

### 8.4 Errores (`ClasificadorErroresMeta`, tabla oficial)

| Clase | Códigos | Acción |
|---|---|---|
| `NO_ENTREGABLE` | 131026 | Orden → `SIN_WHATSAPP` (marca + "Completar datos"), E07, sin reintento; el paso no cuenta como exitoso |
| `LIMITE_MARKETING` | 131049, 131066 | Solo afectan a plantillas MARKETING. **Ninguna plantilla del bot lo es hoy** (T1–T3 y `nps_post_delivery` son UTILITY); se conserva la clasificación por si Meta recategoriza: E25/E06, sin reintento, + alerta |
| `OPTOUT_MARKETING` | 131050 | Igual: no esperado con plantillas UTILITY; si llega, baja `MARKETING`, E16 (`alcance: MARKETING`) |
| `FUERA_DE_VENTANA` | 131047 | E06, sin reintento (no se envían libres fuera de la ventana) |
| `PLANTILLA_INVALIDA` | 132000, 132001, 132015, 132016 | E06 + `PAUSA_ERROR` de esa plantilla + alerta (132001 también = idioma inexistente) |
| `TEMPORAL` | 5xx, 429, 130429, 131000, 131016, 131048, 131056, red antes de enviar | 1 reintento a los 5 min (repite §5.3) |
| `INCIERTO` | Timeout después de enviar | `INCIERTO` + E06; no se reintenta |
| `DEFINITIVO` | Resto | E06 saneado |

Los mismos criterios se aplican a `statuses.failed`.

### 8.5 Bandeja de entrada (sin cambios)

`NUEVO`/`REINTENTAR`/`YA_PROCESADO`; si no se guarda → 500; FIFO; reintentos a 1, 5 y 15 min hasta 5 veces → `DESCARTADO`; la purga nunca borra lo de menos de 8 días; el filtro de entorno descarta (INFO, 200, sin guardar) lo que no es de la WABA y el número del sitio.

## 9. Modelo de datos (018)

```mermaid
erDiagram
    FACTURA_DELIVERY ||--o{ FACTURA_DELIVERY_ESTADO_HIST : "CODIGO_ID (sin FK)"
    FACTURA_DELIVERY ||--o| SLS_WA_ORDEN : "1 por factura"
    SLS_WA_ORDEN ||--o{ SLS_WA_ORDEN_PLANTILLA : "PK CODIGO_ID+PASO"
    SLS_WA_CELULAR_DIA ||--o{ SLS_WhatsApp_Mensajes : "plantilla del dia"
    FACTURA_DELIVERY ||--o{ SLS_WA_ENVIO_PROGRAMADO : "ENCUESTA"
    FACTURA_DELIVERY ||--o| SLS_WA_CONVERSACION : "1 por factura"
    SLS_WhatsApp_Mensajes ||--o{ SLS_WA_MENSAJE_FACTURA : "grupo"
    SLS_WA_CONVERSACION ||--o{ SLS_WA_ATENCION : abre
    FACTURA_DELIVERY ||--o{ SLS_WA_EVENTO : traza
    SLS_WA_ENTRANTE ||--o| SLS_WhatsApp_Mensajes : MENSAJE_ID
    SLS_WA_PLANTILLA ||--o{ SLS_WA_PLANTILLA_PARAM : "parametros con nombre"
    SLS_WA_PLANTILLA ||--o{ SLS_WA_PLANTILLA_BOTON : "botones por indice"
    SLS_WA_CONFIG ||--o{ SLS_WA_CONFIG_HIST : auditoria
    SLS_WA_FERIADO ||--o{ SLS_WA_CONFIG_HIST : auditoria
```

**Convenciones:** `DATETIME2(3)` UTC, `NOCOUNT` y `XACT_ABORT`, `THROW 512xx`. Sin `CHECK` ni índices filtrados en lo que escribe el trigger (`..._HIST`, `SLS_WA_ORDEN`, `SLS_WA_ENVIO_PROGRAMADO`). SignalR no necesita tablas (sin backplane). Textos con emojis (B3, T2): columnas `NVARCHAR` y JSON UTF-8.

### 9.1 `SLS_WA_CONFIG` (fila única) y `SLS_WA_CONFIG_HIST`

Columnas: `ID` (`CHECK ID = 1`), `ENCOLAR_ACTIVO` (0), `VENTANA_INICIO`, `RUTAS_SALIDA`, `MARGEN_ENVIO_MIN`, `CORTE_MIN`, `PLAZO_ORDEN_H`, `MENU_INTERVALO_MIN`, `REINTENTO_MIN`, `DATOS_REVISION_MIN`, `RETENCION_DIAS`, **`CALIDAD_NUMERO`** (`VERDE`/`AMARILLA`/`ROJA`, + `CALIDAD_UTC`), `ACTUALIZADO_*`, `VERSION` (rowversion). Historial por campo (`ENTIDAD` = `CONFIG` / `PLANTILLA` / **`FERIADO`**, `CAMPO`, `VALOR_ANTERIOR`, `VALOR_NUEVO`, `MOTIVO`, usuario y fecha), no se purga.

### 9.2 `SLS_WA_ORDEN` (nueva; escrita por el trigger y el worker)

| Grupo | Columnas |
|---|---|
| Identidad | `CODIGO_ID` PK (`IGNORE_DUP_KEY`), `NFACTURA`, `CREADA_UTC` |
| Estado | `ESTADO_ORDEN` (`NUEVA`, `DATOS_INCOMPLETOS`, `PROGRAMADA`, `CONTACTANDO`, `EN_CONVERSACION`, `NO_DISPONIBLE_HOY`, `PAUSA_AYUDA`, `SIN_WHATSAPP`, `LISTA_PARA_RUTA`, `EN_RUTA`, `DEVUELTA_A_SLS`, `ENTREGADA`, `SIN_COORDINACION`, `CANCELADA`), `ESTADO_ANTERIOR`, `ESTADO_UTC`, `ETIQUETA_CIERRE` (`SIN_ENTREGA_CONFIRMADA`) |
| Ruta | `RUTA_OFRECIDA`, `FECHA_RUTA_OFRECIDA`, `RUTA_ASIGNADA`, `FECHA_RUTA_ASIGNADA`, `RUTA_ASIGNADA_UTC`, `PROMESA_INCUMPLIDA_DE`, `NO_DISPONIBLE_FECHA` |
| Plazo | `PLAZO_INICIO_UTC`, `PLAZO_VENCE_UTC`, `CIERRE_APLAZADO_HASTA_UTC` |
| Contadores | `PLANTILLAS_USADAS` (0–3), `PROACTIVOS_USADOS` (0–7), `ULTIMA_PLANTILLA_UTC`, `AVISOS_LIBRES_FECHA`, `AVISOS_LIBRES_HOY`, `AVISOS_LIBRES_RUTAS` |
| Cierre | `MOTIVO_SIN_COORD`, `SUBMOTIVO`, `SIN_COORD_UTC`, `UBICACION_TRAS_CIERRE_UTC`, `GESTIONADA_UTC`, `GESTIONADA_POR_ID`, `GESTIONADA_POR_NOMBRE`, `GESTIONADA_NOTA` |
| Devolución | `DEVOLUCIONES_ACEPTADAS`, `ULT_DEVOLUCION_ID`, `RECOORD_UTC` |
| Datos | `DATOS_FALTANTES`, `DATOS_FALTANTES_INICIALES`, `DATOS_INCOMPLETOS_DESDE_UTC`, `DATOS_CAMBIO_UTC`, `DATOS_CAMBIO_POR_TIPO/ID/NOMBRE`, `CELULAR_ANTERIOR` |
| Planificación | `SENAL`, `ULT_HIST_ID`, `PROXIMA_REVISION_UTC`, `LEASE_HASTA_UTC`, `INSTANCIA`, `VERSION` (rowversion) |

Índices: `(PROXIMA_REVISION_UTC)` incluyendo `ESTADO_ORDEN`, `(FECHA_RUTA_ASIGNADA, RUTA_ASIGNADA)` para "Listas por ruta", `(ESTADO_ORDEN)`. Sin filtrados.

### 9.3 `SLS_WA_ORDEN_PLANTILLA`, `SLS_WA_CELULAR_DIA`, `SLS_WA_MENSAJE_FACTURA` (nuevas)

- `SLS_WA_ORDEN_PLANTILLA`: PK `(CODIGO_ID, PASO)` (`T1`/`T2`/`T3`), `PLANTILLA`, `ESTADO` (`RESERVADA`, `ENVIANDO`, `ENVIADA`, `ENTREGADA`, `FALLIDA`, `INCIERTA`), `MENSAJE_ID`, `GRUPO_ID`, `ENVIADA_UTC`, `ERROR_*`. Una fila `FALLIDA` por 131026 se reutiliza al corregir el celular.
- `SLS_WA_CELULAR_DIA`: PK `(TELEFONO_E164, FECHA_RD)`, `GRUPO_ID`, `MENSAJE_ID`, `RESERVADA_UTC`. Purga a los 90 días.
- `SLS_WA_MENSAJE_FACTURA`: PK `(MENSAJE_ID, CODIGO_ID)`; liga un saliente a todas las facturas del grupo.

### 9.4 `SLS_WA_ENVIO_PROGRAMADO`

Queda **solo para `ENCUESTA`** (PK `(CODIGO_ID, TIPO)` + `IGNORE_DUP_KEY`, estados `PENDIENTE`, `PROCESANDO`, `ENVIANDO`, `REINTENTO`, `ENVIADO`, `OMITIDO`, `FALLIDO`, `INCIERTO`). Se retiran `ESPERA_DATOS`, `ELEGIBLE_DESDE_UTC`, `PROGRAMADO_PARA_UTC`, `MODO_ENVIO`, `RUTA_ENVIADA`, `FECHA_RUTA_ENVIADA` y los datos completados (pasan a la orden).

### 9.5 `SLS_WA_ENTRANTE`, `SLS_WhatsApp_Mensajes`

- Bandeja sin cambios (`WAMID UNIQUE`, estado, lease, remitente, `MENSAJE_JSON`).
- Mensajes ampliada: teléfonos `NULL`; `CODIGO_ID` (principal), `BSUID`, `CONTEXT_ID`, `ROL`, `CODIGO_BOT` (T1–T3, B1–B13, M9, M9b, M10, M11–M13), `PLANTILLA`, `GRUPO_ID`, `CONTENIDO_JSON`, estados ordenados con marcas y errores.

### 9.6 `SLS_WA_CONVERSACION` (mensajería por factura)

`CODIGO_ID` PK, `NFACTURA`, `TELEFONO_E164`, `BSUID`, `ATENCION_ID`, `UBICACION_LAT`/`UBICACION_LNG` (`DECIMAL(10,7)`), `UBICACION_UTC`, `UBICACION_SIN_BOTON`, `UBICACION_REPEDIDA` (B8), `B9_ENVIADO_UTC`, `B12_ENVIADO_UTC`, `ULTIMO_MENU_UTC`, `ULTIMO_M13_UTC`, `ULTIMO_M9B_UTC`, `ENCUESTA_WAMID`, `ENCUESTA_CATEGORIA` (`DETRACTOR`/`PASIVO`/`PROMOTOR`), `ENCUESTA_PASO` (`CATEGORIA`/`COMENTARIO`/`FIN`), `ENCUESTA_AGRADECIDA`, `SIN_WHATSAPP`, `ULTIMO_ENTRANTE_UTC`, `ULTIMO_SALIENTE_UTC`, `VERSION`. Se retiran `CONFIRMADA_*`, `REPROG_*`, `COORD_COMPLETA_UTC`, `ULTIMO_M2C_UTC` y `ESTADO_BOT`.

### 9.7 `SLS_WA_ATENCION`, `SLS_WA_BAJA` (sin cambios)

- Atención: `ORIGEN` (`CLIENTE`/`MANUAL`), apertura, resolución con nota; resolver exige `FACTURA_DELIVERY_ASIGNAR`, error 51201 si ya está resuelta, E15.
- Baja: `ALCANCE` `TODO` (BAJA/STOP) o `MARKETING` (131050, `user_preferences`); índices únicos filtrados por `(teléfono, alcance)` y `(BSUID, alcance)`; no se purga.

### 9.8 `SLS_WA_EVENTO` (catálogo UX §5.2 + §19.7)

`ID`, `CODIGO_ID`, `FECHA_UTC`, `TIPO VARCHAR(4)`, `AUTOR_*` (`BOT`, `CLIENTE`, `META`, `SISTEMA`, `USUARIO`), `MENSAJE_ID`, `DATOS_JSON`, `CLAVE_IDEMP` (`UNIQUE` filtrado).

| Código | Uso rev. 8 | `datos` |
|---|---|---|
| E01, E02, E21 | Historial e hitos | — |
| E03 | Encuesta en espera fuera de horario | `{enviarDesde}` |
| E04 | "T{n} enviada · {plantilla}" | `{plantilla, paso, variables, grupo[], plantillasUsadas}` |
| E05 | Envío omitido por elegibilidad | `{motivo, valorOriginal}` |
| E06, E07 | Fallido / sin WhatsApp | `{codigo, texto, reintentoA, incierto}` |
| E08 | Mensaje del bot | `{codigo}` (B1–B13, M9–M13) |
| E09 | Botón pulsado | `{payload, legado}` |
| E11 / E11b | Ubicación recibida = confirmación / no válida | `{lat, lng, sinBoton, grupo[]}` |
| E13 | Texto u otro tipo | etiquetas `SIN_RESPUESTA_INTERVALO`, `FUERA_DE_VENTANA`, `UNSUPPORTED`, `STICKER`, `REACCION` |
| E14, E15 | Pide ayuda / resuelta | `{fueraDeHorario}` / `{nota}` |
| E16, E17, E18, E19, E23, E24, E25 | Como en rev. 7 (E18 con `categoria` y `comentario`) | — |
| E26, E27 | Datos incompletos / completados | `{faltan[]}` / `{campos:[{campo, nuevo}]}` |
| E29 | Ruta ofrecida | `{ruta, salida, corte, fecha}` |
| E30 | Ruta asignada por el sistema | `{ruta, salida, fecha}` |
| E31 | Paso silencioso | `{de, a}` |
| E32 | Cambio de estado de la orden | `{de, a, etiqueta?}` |
| E33 | Plazo: inicio / vencimiento / congelado / recalculado / cierre aplazado | `{inicio, vence, motivo}` |
| E34, E35 | Sin coordinación / gestionada | `{motivo, submotivo}` / `{nota}` |
| E36 | Devolución | `{devolucionId, numero, motivo, resultado}` |
| E37 | Promesa incumplida | `{ruta, siguiente}` |
| E38 | Envío omitido por antispam, margen, plantilla en pausa o no disponible, o calidad | `{motivo}` |
| E39 | No disponible hoy | `{retomaEl}` |
| E40 | Programado para las 08:00 | `{fecha}` |
| E41 | Celular corregido | `{antes, despues}` (purga a 90 días: se vacían los valores) |

Retirados: E10 (integrado en E11), E12, E28 (sustituido por E30). Pin con la orden en `PAUSA_AYUDA` = E11 con etiqueta `BOT_EN_PAUSA`.

### 9.9 `SLS_WA_FERIADO` (nueva)

`FECHA DATE` PK, `DESCRIPCION NVARCHAR(60) NULL`, `CREADO_UTC`, `CREADO_POR_ID`, `CREADO_POR_NOMBRE`, `ACTUALIZADO_*`. Altas, ediciones y bajas auditadas en `SLS_WA_CONFIG_HIST` (`ENTIDAD = 'FERIADO'`).

### 9.10 `SLS_WA_PLANTILLA`, `_PARAM`, `_BOTON`

- `SLS_WA_PLANTILLA`: `NOMBRE` PK, `IDIOMA` (`es_DO`), `NOMBRE_VISIBLE`, `TIPO` (`COORDINACION` / `ENCUESTA`), **`PASO`** (`T1`/`T2`/`T3`/NULL), `FORMATO_PARAMS` (`NAMED`), categorías esperada/actual/anterior, `PAUSA_CATEGORIA`, `PAUSA_MANUAL`, `PAUSA_ERROR` (+ código y fecha), `CAMBIO_ANUNCIADO_PARA_UTC`, `DECISION_*`. ACTIVA = sin ninguna pausa. **Categoría esperada = `UTILITY` para las 4** (incluida `nps_post_delivery`); si `template_category_update` la pasa a MARKETING → `PAUSA_CATEGORIA` + alerta (gasto distinto: decide el dueño). Se retiran `RUTA` y `FRANJA_RUTA`.
- `_PARAM` (PK `NOMBRE_PLANTILLA, COMPONENTE, ORDEN`): `COMPONENTE` ∈ `HEADER`/`BODY`, `PARAM_NOMBRE`, `FUENTE` ∈ `CLIENTE_NOMBRE_SALUDO`, `EMPRESA_O_GRUPO`, `CORTE_HORA`, `SALIDA_HORA`, `DIA_ENTREGA`, `VENCE_HORA`, `VENCE_FECHA`; `RESPALDO` ("Smart Logistic Solution" para `company_name`; nulo para el resto). El envío arma los componentes **solo con las filas sembradas** (T2 no tiene `HEADER`).
- `_BOTON` (PK `NOMBRE_PLANTILLA, INDICE`): `INDICE` 0..2, `TIPO` `QUICK_REPLY`, `ACCION` ∈ `PEDIR_UBICACION`, `NO_DISPONIBLE`, `NPS_DETRACTOR`, `NPS_PASIVO`, `NPS_PROMOTOR`, `BAJA_MARKETING`; `TEXTO_VISIBLE` informativo.
- Se retira `SLS_FACTURA_ENTREGA_DATOS` (la ruta vive en la orden).

## 10. Conversación (`MaquinaBot.Decidir`, pura)

### 10.1 Resolución de la factura

`context.id` → **todas las facturas del mensaje** (`SLS_WA_MENSAJE_FACTURA`) → id interactivo (con comprobación cruzada) → BSUID → teléfono (todas las órdenes activas de coordinación del teléfono). Si nada resuelve: WARN, sin respuesta.

### 10.2 Ids y payloads (contrato)

| Elemento | Id / payload | Acción |
|---|---|---|
| T1/T2/T3 índice 0 "Enviar ubicación para confirmar" | `ENVIAR_UBICACION` (`WhatsAppBotones.EnviarUbicacion`) | `PEDIR_UBICACION` |
| T1/T2/T3 índice 1 "No estaré disponible" | `NO_DISPONIBLE` (`WhatsAppBotones.NoDisponible`) | `NO_DISPONIBLE` |
| `nps_post_delivery` índices 0/1/2 | `NPS_DETRACTOR` / `NPS_PASIVO` / `NPS_PROMOTOR` | Categoría |
| **Legados** (plantillas retiradas): `CONFIRMA_ENTREGA_OK`, `REPROGRAMA_ENTREGA` y cualquier payload desconocido de un botón de plantilla de coordinación | — | `PEDIR_UBICACION` + E09 `legado` (spec HU-20) |
| Menú libre B1/B6 | `SLS|B|{codigoId}|UBIC` / `NODISP` / `PERSONA` — regex `^SLS\|B\|(\d{1,9})\|(UBIC|NODISP|PERSONA)$` | Ídem |
| B13 | `SLS|G|{codigoId}|MISMA` / `OTRA` — regex `^SLS\|G\|(\d{1,9})\|(MISMA|OTRA)$` | Copiar pin / B2 |

Payloads = constantes de código (única fuente de verdad); `_BOTON` declara la acción por índice; el envío solo incluye los índices sembrados.

### 10.3 Tabla de decisión

Antes de cualquier respuesta no plantilla se comprueba la ventana de 24 h (si está cerrada: E13 `FUERA_DE_VENTANA`, sin envío). "Orden activa de coordinación" = estado ∉ {`ENTREGADA`, `CANCELADA`}.

| Prio. | Condición | Eventos / transición | Respuesta |
|---|---|---|---|
| 0 | Sin factura | WARN | ninguna |
| 1 | BAJA / STOP | E16, baja `TODO` (el plazo sigue) | M10 una vez |
| 2 | Baja activa | E13/E09 | ninguna |
| 3 | Respuesta de encuesta (`NPS_*` o texto con `ENCUESTA_PASO = COMENTARIO`) | E18 | M11b; luego M11c o M12 (sin cambios) |
| 4 | Factura no activa (orden `ENTREGADA`/`CANCELADA` o factura cerrada) | E23 | M13 (máx. 1 cada 30 min) |
| 5 | `SIN_COORDINACION` + pin válido | E11, sub-marca `UBICACION_RECIBIDA`, NOTA; sin ruta; aviso `CAMBIO_MARCA` | B12 una vez |
| 5b | `SIN_COORDINACION` + otra cosa | E13 | ninguna |
| 6 | `PAUSA_AYUDA` + pin válido | E11 `BOT_EN_PAUSA`, NOTA; si PENDIENTE, `RUTA_ASIGNADA` silenciosa (E30) y aviso `ORDEN_LISTA` | ninguna |
| 6b | `PAUSA_AYUDA` + otra cosa | E24 | ninguna |
| 7 | `PEDIR_UBICACION` (plantilla, legado o `UBIC`) | E09; `CONTACTANDO`/`NO_DISPONIBLE_HOY` → `EN_CONVERSACION` | **B2** (`location_request_message`); pulsar no confirma |
| 8 | Pin válido (`location`, lat −90..90, lng −180..180), con o sin botón | E11 (`sinBoton`), NOTA con ≥ 6 decimales, aplicado al grupo. PENDIENTE → `LISTA_PARA_RUTA` (`RutaAsignada(ahora)`, E30, E32, aviso `ORDEN_LISTA`). DESPACHADA → `EN_CONVERSACION` con pin. `LISTA_PARA_RUTA` → actualiza el pin, conserva la ruta. `EN_RUTA` → actualiza el pin | **B3 (texto del dueño, §10.6)** con la ruta asignada (hoy u otro día, misma plantilla de texto) / **B4** (paquete aún en DESPACHADA, variante actual) / B3 con la ruta vigente si ya estaba lista / B12 (en ruta) [PROPUESTA ARCH] |
| 9 | Pin fuera de rango (1.ª vez / repetido) | E11b + WARN | B8 / como fila 14 |
| 10 | `unsupported` (ubicación en tiempo real u otro tipo no soportado, 131051) | E13 `UNSUPPORTED` | **B9** una vez (solicitud de ubicación: "Envíe su ubicación fija (no en tiempo real)"); después, como fila 14 |
| 9b | `sticker` o `reaction` con todas las órdenes normales con `TienePin` (LISTA_PARA_RUTA, EN_CONVERSACION con pin esperando almacén, EN_RUTA); se evalúa antes de la fila 10 (issue #154, v2.15.2) | E13 `STICKER` / `REACCION` | Sin respuesta (no B1 ni B9). Si alguna orden normal no tiene pin, sigue la fila 14 |
| 11 | `NO_DISPONIBLE` (plantilla o `NODISP`) | E39; → `NO_DISPONIBLE_HOY`, sale de las rutas de hoy (se borra la ruta asignada de hoy y se avisa `CAMBIO_MARCA`) | B5. En `EN_RUTA`: E09 + atención automática + M9 [PROPUESTA ARCH] |
| 12 | `PERSONA` | E14; → `PAUSA_AYUDA` (guarda `ESTADO_ANTERIOR`) | M9 (en horario) / M9b |
| 13 | B13 `MISMA` / `OTRA` | Copia el último pin válido del celular y aplica la fila 8 / E09 | Fila 8 / B2 |
| 14 | Texto u otro tipo (imagen, audio…) | E13; dentro del intervalo de menú: sin respuesta | B1 (máx. 1 cada 30 min) |

- **Vuelta de la pausa:** al resolver la atención, la orden vuelve a `ESTADO_ANTERIOR` (o `LISTA_PARA_RUTA` si mientras tanto llegó el pin con el paquete en almacén). No se envía nada.
- **Grupo:** las transiciones se aplican a cada orden del grupo en una transacción; la respuesta es una sola.
- **Orden:** transacción → aviso al hub → envío → registro. Destino `to` o `recipient` (BSUID).

### 10.4 Encuesta `nps_post_delivery`

3 botones → `NPS_DETRACTOR`/`NPS_PASIVO`/`NPS_PROMOTOR` → `ENCUESTA_CATEGORIA` + E18 → M11b (comentario opcional, ≤ 1000, sin caracteres de control) → M11c/M12; un segundo botón → E09 "ya respondida". Sin botón de baja (opt-out por texto y `user_preferences`). La purga de 90 días vacía el comentario y conserva la categoría. **Categoría real: UTILITY (aprobada)**; efectos en §11.6.

### 10.5 Ubicación: verificación en Meta y diseño

- [Seguro] **Existe la solicitud de ubicación**: mensaje `interactive` con `type: "location_request_message"`, cuerpo (≤ 1024) y `action: { "name": "send_location" }`; WhatsApp muestra el botón "Enviar ubicación" que abre la pantalla de compartir, y la respuesta llega como un `messages` webhook de tipo `location`. Es un mensaje libre: solo dentro de la ventana de 24 h. Fuente: https://developers.facebook.com/documentation/business-messaging/whatsapp/messages/location-request-messages/ (y https://developers.facebook.com/docs/whatsapp/cloud-api/guides/send-messages/).
- [Seguro] Los tipos que la Cloud API no soporta llegan como `type: "unsupported"` con `errors[].code = 131051` ("Message type unknown") y `unsupported.type`. Fuente: https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/reference/messages/unsupported
- [Probable] **La ubicación en tiempo real no llega como pin**: la documentación oficial no la lista entre los mensajes entrantes y la guía de coexistencia la marca "Not supported" en la Cloud API (https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/onboarding-business-app-users/). → **Q2** la prueba con el número de pruebas y guarda el payload real.
- **Diseño:** se acepta `type = location` (pin actual o elegido en el mapa; `name`/`address` se guardan si vienen). `unsupported` (o un `location` sin coordenadas) → **B9** una vez por orden. Si la ubicación en tiempo real no generara ningún webhook, el cliente queda en `EN_CONVERSACION` y recibe B7/T2/T3 según la cadencia (riesgo §18).
- **Contrato ilustrativo (B2):**

```json
{ "messaging_product": "whatsapp", "recipient_type": "individual", "to": "18095551234", "type": "interactive",
  "interactive": { "type": "location_request_message",
    "body": { "text": "Comparta la ubicación donde va a recibir su paquete.\n\nPuede enviar su ubicación actual o elegir otro punto en el mapa.\n\nResponda BAJA si no desea recibir más mensajes" },
    "action": { "name": "send_location" } } }
```

### 10.6 Textos (`TextosBot`)

- **Aprobados por el dueño (08/12/2026)**: los textos de UX §19.6, incluidos **B1, el añadido de B2, B4, B4b, B5, B6, B7, B10, B11 y los botones de B13**; también los textos de las **franjas** (§19.1) y de la **pantalla de feriados** (§19.5). Se implementan tal cual, en "usted" y con la marca "Smart Logistic Solution".
- **B3 — confirmación de ubicación (texto del dueño, 08/12/2026; sustituye a B3/B3b/B3c como mensaje base).** Mensaje libre de texto dentro de la ventana de 24 h, enviado cuando el pin deja la orden en `LISTA_PARA_RUTA` (o actualiza el pin de una orden ya lista). Texto exacto (con saltos de línea y emojis):

```text
Perfecto 👌, hemos recibido su ubicación 📍

Su pedido ha sido programado para entrega en la ruta de las {ruta_hora} 🚚.

Antes de llegar, nuestro mensajero le contactará directamente para coordinar los últimos detalles 📲.

Le recomendamos mantener su teléfono disponible para agilizar la entrega.

¡Gracias por preferirnos! 😊
```

  - El dueño escribió `{{delivery_day}}` en esa posición; en código la variable es **`{ruta_hora}`** = hora de salida de la ruta **asignada** en formato "11:30 AM". Si la ruta no es de hoy, el valor lleva el día delante: "el miércoles 16/12 a las 11:30 AM" → "…en la ruta de las el miércoles…" no es gramatical, así que `TextosBot` usa la forma **"…programado para entrega en la ruta del miércoles 16/12 a las 11:30 AM 🚚."** cuando no es hoy [PROPUESTA ARCH mínima; si el dueño prefiere el texto literal en todos los casos, solo cambia la constante]. Hoy: "…en la ruta de las 11:30 AM 🚚."
  - Sin línea de baja (es una respuesta a una acción del cliente).
  - **Compromiso operativo:** la frase "nuestro mensajero le contactará directamente" no la cumple el sistema; es una obligación de operaciones (O13).
  - B3b ("la ruta ofrecida ya salió") y B3c ("siguiente día") se **retiran**: la diferencia queda expresada por `{ruta_hora}`. La traza sigue registrando E31/E30 para auditar que la ruta asignada difiere de la ofrecida.
  - **B4** (pin con el paquete aún en DESPACHADA) mantiene la variante actual de UX §19.6; cuando la factura pasa a PENDIENTE, **B4b**.
- Siguen pendientes solo los dos [PROPUESTA ARCH] de §10.3 (respuesta a un pin y a "No estaré disponible" con la orden en ruta), la forma de B3 cuando la ruta no es de hoy, y los textos de O9 (motivo `RECHAZO_CLIENTE`, etiqueta `SIN_ENTREGA_CONFIRMADA`, alerta "Recibida con devolución por revisar", indicador de conexión de §3).
- Variables: `{cliente}` primer nombre en tipo título; `{hora}`/`{ruta_hora}` "11:30 AM"; `{corte}` = salida − corte; `{día}` "hoy" o "el miércoles 16/12". Línea de baja en el pie de botones y en el cuerpo de las solicitudes de ubicación y avisos; no en B3, M9, M9b, M10 ni M12. Límites: botones de mensajes **libres** ≤ 20 ("No estaré disponible" = 20; "Sí, misma ubicación" = 19). Textos guardados y enviados en UTF-8 (emojis).

## 11. Plantillas (HU-20)

### 11.1 Siembra (018) y variables

| Plantilla | Paso | Categoría | HEADER | BODY (parámetros con nombre) | Botones |
|---|---|---|---|---|---|
| `delivery_coordination_first` | T1 | UTILITY | `customer_name` | `company_name`, `cutoff_time`, `delivery_day`, `route_time` | 0 `PEDIR_UBICACION`, 1 `NO_DISPONIBLE` |
| `delivery_coordination_reminder` | T2 | UTILITY | **ninguno** (decisión del dueño) | **`customer_name`, `company_name`, `cutoff_time`, `route_time`** (sin `delivery_day`: el texto dice "la entrega de hoy") | ídem |
| `delivery_coordination_last_notice` | T3 | UTILITY | `customer_name` | `company_name`, `deadline_time`, `deadline_date` | ídem |
| `nps_post_delivery` | — | **UTILITY** (aprobada) | (según la aprobada) | (según la aprobada) | 0/1/2 `NPS_*` |

- Todas `IDIOMA = 'es_DO'`, **`PAUSA_MANUAL = 1`** al sembrar; se reanudan con `Plantilla_Reanudar` cuando estén aprobadas en la WABA del entorno (estado real en §11.5).
- `VariablesPlantilla` (pura): `customer_name` = primer nombre (≤ 20); `company_name` = empresa o grupo (respaldo "Smart Logistic Solution"); `cutoff_time`/`route_time`/`deadline_time` = "h:mm AM/PM"; `delivery_day` = "hoy"; `deadline_date` = "miércoles 16/12" (es-DO). Con el corte en 0, `cutoff_time = route_time` (spec). Cada plantilla recibe solo las variables que tiene sembradas (§9.10).
- Contrato del envío (T1; T2 omite el componente `header` y lleva `customer_name` en `body`):

```json
{ "messaging_product": "whatsapp", "to": "18095551234", "type": "template",
  "template": { "name": "delivery_coordination_first", "language": { "code": "es_DO" },
    "components": [
      { "type": "header", "parameters": [ { "type": "text", "parameter_name": "customer_name", "text": "Ana" } ] },
      { "type": "body", "parameters": [
          { "type": "text", "parameter_name": "company_name", "text": "Tienda X" },
          { "type": "text", "parameter_name": "cutoff_time", "text": "11:30 AM" },
          { "type": "text", "parameter_name": "delivery_day", "text": "hoy" },
          { "type": "text", "parameter_name": "route_time", "text": "11:30 AM" } ] },
      { "type": "button", "sub_type": "quick_reply", "index": "0", "parameters": [ { "type": "payload", "payload": "ENVIAR_UBICACION" } ] },
      { "type": "button", "sub_type": "quick_reply", "index": "1", "parameters": [ { "type": "payload", "payload": "NO_DISPONIBLE" } ] } ] } }
```

### 11.2 Retiradas (estado real en Meta, 08/12/2026)

| Plantilla | Estado / idioma en Meta | Uso por el bot |
|---|---|---|
| `delivery_coordination_route1` | es_DO | Ninguno |
| `delivery_coordination_route2`, `route3`, `route4` | idioma `es` | Ninguno |
| `delivery_coordination_next_day` | PENDING, **obsoleta** | Ninguno |

Ninguna se siembra ni se envía (spec HU-20). Sus botones, si un cliente los pulsa en un mensaje antiguo, se tratan como legados (§10.2). Borrarlas en Meta (y retirar `next_day` de la revisión pendiente) es decisión del dueño (O7). `coordinacion_entrega` sigue reconocida solo como legado de entrada.

### 11.3 Límite del botón de plantilla — resuelto

- [Seguro] **Meta aceptó "Enviar ubicación para confirmar" (31 caracteres)** al crear T1 y T3 el 08/12/2026, y la herramienta oficial de WhatsApp Business de Meta indica **hasta 40 caracteres** por etiqueta de botón quick reply de plantilla.
- El límite de **25** que aún muestran algunas páginas de la documentación pública (p. ej. custom-marketing-templates y coupon-templates) se considera **desactualizado**. No se usa la alternativa "Enviar ubicación".
- El bot no depende del texto (payload por índice). El límite de 20 caracteres sigue vigente para los botones de mensajes interactivos **libres** (§10.6).

### 11.4 Idioma

`SLS_WA_PLANTILLA.IDIOMA` por plantilla (`es_DO` = "Spanish (DOM)", https://developers.facebook.com/documentation/business-messaging/whatsapp/templates/supported-languages/); `WhatsAppClientService` deja de usar `"es"` fijo (`:167`, `:208`) y el valor por defecto del DTO (`WhatsApp_DTOs.cs:227`). Un idioma inexistente da 132001 → pausa por error de esa plantilla + alerta, sin reintentar con otro idioma. Cambios de parámetros, botones o idioma: script SQL auditado (sin UI en el MVP).

### 11.5 Estado de O1 (08/12/2026)

| Plantilla | WABA de producción (Messaging Account 1985279146202664) | WABA de pruebas |
|---|---|---|
| `delivery_coordination_first` (T1) | Creada, es_DO, UTILITY, **PENDING** (id 1628888799044528) | Pendiente de crear |
| `delivery_coordination_last_notice` (T3) | Creada, es_DO, UTILITY, **PENDING** (id 2496126394251504) | Pendiente de crear |
| `delivery_coordination_reminder` (T2) | Primer intento rechazado al crearla (error 2388299: variable al final). **Nueva estructura del dueño (sin encabezado, todo en el cuerpo, con emojis y su frase final): pendiente de enviar a Meta** | Pendiente de crear |
| `nps_post_delivery` | **APPROVED, UTILITY** | Verificar en Q2 |

- [Seguro] Regla de Meta incorporada: **ningún cuerpo puede terminar en una variable** (2388299). Se añade a la revisión de plantillas para futuras altas.
- Mientras T2 no esté aprobada en la WABA del entorno, sigue en pausa y la cadencia aplica la regla de §7.1 (salta a T3; E38 "T2 no disponible"); la orden no se queda bloqueada.
- Al aprobarse T2, Q2 confirma con `GET message_templates` que sus parámetros son exactamente `customer_name`, `company_name`, `cutoff_time` y `route_time` en `BODY` y que no hay `HEADER`; si difieren, se ajusta la siembra con un script auditado antes de reanudarla.

### 11.6 Efectos de `nps_post_delivery` como UTILITY

- **Costo:** se factura con la tarifa de Utilidad (menor que Marketing); dentro de una ventana de servicio abierta no tiene costo según el modelo de precios por mensaje de Meta [Probable: confirmar la tarifa de RD en Q2].
- **Límites de Marketing:** 131049/131066 y 131050 **no aplican**; se mantiene su clasificación solo como defensa (§8.4).
- **Baja de marketing:** Meta no bloquea una plantilla UTILITY para quien desactivó marketing; el bot igualmente **omite la encuesta** a quien tenga baja `MARKETING` (§8.2, decisión ARCH confirmable). La baja `TODO` bloquea todo.
- **Recategorización:** si Meta la cambia a MARKETING (`template_category_update`), se pausa por categoría y alerta (§9.10).

## 12. Teléfono

`TelefonoE164.Normalizar`: 10 dígitos con 809/829/849 → "1" + número; 11 dígitos que empiezan por 1 → válido (NANP); resto → `INVALIDO`; vacío → `SIN_CELULAR`. En la coordinación, `SIN_CELULAR` e `INVALIDO` son datos incompletos (`CELULAR`).

## 13. Contratos

**Reglas comunes de `WhatsAppBotController : BaseController`:** `[ValidarSesion]` + `EsInterno()`; `[ValidarAntiForgeryAjax]` en los POST; errores de negocio en HTTP 200 `{ success:false, codigo, message, errores? }`; 403 sin permiso; fechas ISO con `-04:00`.

### 13.1 Endpoints

| Método | Acción | Permiso | Entrada | Respuesta / errores |
|---|---|---|---|---|
| GET | `Traza` | `FACTURA_DELIVERY_CONSULTAR` | `codigoId > 0` | `TrazaRespuesta` / `NO_EXISTE` |
| GET | `Coordinacion_Consulta` | ídem | `FECHAI, FECHAF, ESTADO_ID` | `CoordinacionRespuesta` (§13.3) |
| GET | **`Orden_Estados`** (sustituye a `Ruta_Facturas`) | `FACTURA_DELIVERY_ASIGNAR` o `_CONSULTAR` | `codigoIds` (1..500 enteros > 0) | `{ success, data:[{ codigoId, estadoOrden, chip, marca }] }` / `VALIDACION` |
| GET | **`Listas_Ruta`** | `FACTURA_DELIVERY_ASIGNAR` o `_CONSULTAR` | — (hoy RD) | `ListasRutaRespuesta` (§13.4) |
| GET | **`Listas_Ruta_Token`** | ídem (los mismos que la pantalla) | — | `{ success, token, expiraEl }` (§13.12) |
| GET | `Atencion_Facturas` | `_CONSULTAR` | — | filas de la Consulta |
| POST | `Atencion_Resolver` | `FACTURA_DELIVERY_ASIGNAR` | `{ codigoId, atencionId, nota ≤ 500 }` | `{ success, evento }` / `YA_RESUELTA`, `NO_EXISTE`, `VALIDACION` |
| POST | **`Orden_Marcar_Gestionada`** | `FACTURA_DELIVERY_ASIGNAR` (spec HU-16; **confirmado por el dueño 08/12/2026**) | §13.5 | §13.5 |
| POST | **`Factura_Completar_Datos`** | `FACTURA_DELIVERY_MODIFICAR` | §13.6 | §13.6 |
| POST | `Conversacion_Pausar` (Could) | `FACTURA_DELIVERY_ASIGNAR` | `{ codigoId, nota }` | `{ success, evento }` / `YA_PAUSADA`, `BAJA`, `SIN_ORDEN` |
| GET / POST | `Configuracion` / `Configuracion_Guardar` | Administrador | — / `ConfigPeticion` | §13.7 |
| POST | `Bot_Activar` | Administrador | `{ activo, version, motivo }` | `{ success, activo, version, pendientesT1 }` |
| GET | **`Feriados`** | Administrador | `incluirPasados` (bool) | §13.8 |
| POST | **`Feriado_Guardar`** / **`Feriado_Quitar`** | Administrador | §13.8 | §13.8 |
| GET | `Plantillas` | Administrador | — | `{ data:[PlantillaEstado] }` |
| POST | `Plantilla_Pausar` / `Plantilla_Reanudar` | Administrador | `{ plantilla, motivo }` | `{ success, plantilla }` |
| GET | **`Alertas_Bot`** | Administrador | — | `{ data:[{ tipo: PLANTILLA_PAUSA|CALIDAD|UMBRAL_BAJAS|SIN_ENVIO_POSIBLE|RECIBIDA_CON_DEVOLUCION, detalle, desde }] }` |
| GET | `Configuracion_Historial` | Administrador | `pagina, tamano (10)` | `{ data:[HistorialItem], total }` |

Retirados: `Ruta_Facturas`, `Factura_Ruta_Asignar`, `DatosIncompletos_Facturas`.

### 13.2 `TrazaRespuesta` (cambios rev. 8)

Se mantienen `factura` (sin `ruta`), `flags.atencion`, `flags.baja`, `flags.envioAutomaticoActivo`, `encuesta`, `historialParcial`, `truncado` y `eventos` (`tipo` con el catálogo de §9.8). Se sustituyen `datosEntrega` y `factura.ruta` por:

```json
{ "orden": { "type": ["object", "null"], "properties": {
    "estado": { "enum": ["NUEVA","DATOS_INCOMPLETOS","PROGRAMADA","CONTACTANDO","EN_CONVERSACION","NO_DISPONIBLE_HOY","PAUSA_AYUDA","SIN_WHATSAPP","LISTA_PARA_RUTA","EN_RUTA","DEVUELTA_A_SLS","ENTREGADA","SIN_COORDINACION","CANCELADA"] },
    "rutaOfrecida": { "type": ["object", "null"], "properties": { "ruta": { "type": "integer" }, "salida": { "type": "string" }, "corte": { "type": "string" }, "fecha": { "type": "string", "format": "date" } } },
    "rutaAsignada": { "type": ["object", "null"], "properties": { "ruta": { "type": "integer" }, "salida": { "type": "string" }, "fecha": { "type": "string", "format": "date" }, "promesaIncumplidaDe": { "type": ["integer", "null"] } } },
    "paquete": { "enum": ["EN_ALMACEN", "FUERA_DEL_ALMACEN", "EN_RUTA", "CERRADO"] },
    "ubicacion": { "type": ["object", "null"], "properties": { "lat": { "type": "number" }, "lng": { "type": "number" }, "fecha": { "type": "string", "format": "date-time" }, "sinBoton": { "type": "boolean" } } },
    "plantillas": { "type": "object", "properties": { "usadas": { "type": "integer", "maximum": 3 }, "maximo": { "const": 3 } } },
    "plazo": { "type": ["object", "null"], "properties": { "inicio": { "type": "string", "format": "date-time" }, "vence": { "type": "string", "format": "date-time" }, "aplazadoHasta": { "type": ["string", "null"] } } },
    "programadaPara": { "type": ["string", "null"], "format": "date-time" },
    "marcas": { "type": "array", "items": { "type": "object", "properties": {
        "tipo": { "enum": ["SIN_COORDINACION","DATOS_INCOMPLETOS","SIN_WHATSAPP","PROMESA_INCUMPLIDA","NO_DISPONIBLE_HOY","BAJA"] },
        "motivo": { "type": ["string", "null"], "description": "PLAZO_48H|SEGUNDA_DEVOLUCION|DEVOLUCION_SIN_CONTACTO|RECHAZO_CLIENTE" },
        "submotivo": { "type": ["string", "null"] }, "faltan": { "type": "array", "items": { "enum": ["CLIENTE","DIRECCION","CELULAR"] } },
        "celularNoValido": { "type": ["string", "null"] }, "desde": { "type": "string", "format": "date-time" } } } },
    "gestionada": { "type": ["object", "null"], "properties": { "por": { "type": "string" }, "fecha": { "type": "string" }, "nota": { "type": "string" } } } } },
  "acciones": { "type": "object", "properties": {
    "resolverAtencion": { "type": "boolean" }, "completarDatos": { "type": "boolean" },
    "corregirCelular": { "type": "boolean" }, "marcarGestionada": { "type": "boolean" }, "pausar": { "type": "boolean" } } } }
```

`acciones`: `resolverAtencion` y `marcarGestionada` = `FACTURA_DELIVERY_ASIGNAR` + estado; `completarDatos`/`corregirCelular` = `FACTURA_DELIVERY_MODIFICAR` + marca `DATOS_INCOMPLETOS`/`SIN_WHATSAPP`; `pausar` = `false` hasta B16. Carga ≤ 3 s con 100 eventos (Q7).

### 13.3 `CoordinacionRespuesta` (UX §19.1–§19.2)

```json
{ "success": true,
  "data": [ { "codigoId": 123, "estadoOrden": "LISTA_PARA_RUTA",
              "chip": { "codigo": "LISTA", "ruta": 2, "salida": "13:30", "fecha": "2026-12-08", "hoy": true, "plantillaN": null },
              "marca": { "tipo": "PROMESA_INCUMPLIDA", "ruta": 1 },
              "faltan": [], "motivoSinCoordinacion": null, "subMarca": null } ],
  "contadores": { "atencion": 3, "datosIncompletos": 1, "sinWhatsApp": 2, "sinCoordinacion": 4, "promesaIncumplida": 1,
                  "noDisponibleHoy": 2, "sinUbicacion": 9, "listas": 11, "enRuta": 7, "bajas": 1 },
  "atencionGlobal": 3, "envioAutomaticoActivo": true }
```

- 1 chip de estado + como mucho 1 marca (Baja o Promesa incumplida); la UI arma el texto (UX §19.1).
- `sinUbicacion` = `CONTACTANDO` + `EN_CONVERSACION` sin pin. Los contadores corresponden al resultado cargado; `atencionGlobal` es global.
- `sp_Factura_Delivery_Consultar_H_A` no se modifica (el bot une por `CODIGO_ID` en su SP).

### 13.4 `Listas_Ruta` (UX §19.3)

`sp_SLS_WA_Listas_Ruta(@HoyRD)`: lectura sin bloqueos sobre `SLS_WA_ORDEN` (índice por fecha y ruta) + factura + conversación. Incluye solo órdenes con pin válido y paquete en almacén o ya ASIGNADA (HU-14), con `FECHA_RUTA_ASIGNADA = hoy`. ≤ 3 s. **Es la única fuente de datos de la pantalla**: el hub (§13.12) solo avisa de que hay que recargarla.

```json
{ "type": "object", "required": ["success", "data"], "properties": {
  "success": { "const": true },
  "data": { "type": "object", "required": ["fecha", "feriado", "rutas", "generadoEl", "secuencia"], "properties": {
    "fecha": { "type": "string", "format": "date" }, "feriado": { "type": "boolean" },
    "generadoEl": { "type": "string", "format": "date-time" },
    "secuencia": { "type": "string", "description": "Último aviso aplicado (§13.12); el cliente descarta avisos anteriores o iguales" },
    "rutas": { "type": "array", "maxItems": 4, "items": { "type": "object", "properties": {
      "ruta": { "type": "integer", "minimum": 1, "maximum": 4 }, "salida": { "type": "string", "pattern": "^\\d{2}:\\d{2}$" },
      "corte": { "type": "string" }, "estado": { "enum": ["ABIERTA", "CERRADA", "SALIO"] },
      "total": { "type": "integer" }, "sinAsignar": { "type": "integer" },
      "ordenes": { "type": "array", "items": { "type": "object", "properties": {
        "codigoId": { "type": "integer" }, "nFactura": { "type": "string" }, "cliente": { "type": ["string", "null"] },
        "empresa": { "type": "string" }, "pinFecha": { "type": "string", "format": "date-time" },
        "lat": { "type": "number" }, "lng": { "type": "number" },
        "estadoFactura": { "enum": ["PENDIENTE", "ASIGNADA"] },
        "promesaIncumplidaDe": { "type": ["integer", "null"] } } } } } } } } } } }
```

Errores: HTTP 200 `{ success:false, codigo:"ERROR_CARGA" }` (la UI muestra "No se pudo cargar la lista de rutas." + Reintentar). En feriado, `feriado = true` y `rutas` vacío. **Se retira el refresco automático cada 60 s** (decisión del dueño): se mantiene el botón "Actualizar" manual.

### 13.5 `Orden_Marcar_Gestionada` (HU-16)

```json
{ "type": "object", "required": ["codigoId", "nota"], "additionalProperties": false, "properties": {
  "codigoId": { "type": "integer", "minimum": 1 },
  "nota": { "type": "string", "minLength": 1, "maxLength": 500 } } }
```

- Permiso `FACTURA_DELIVERY_ASIGNAR` (confirmado por el dueño: "Si me parece bien").
- `sp_SLS_WA_Orden_Marcar_Gestionada`: solo si `ESTADO_ORDEN = 'SIN_COORDINACION'` y `GESTIONADA_UTC IS NULL`; escribe `GESTIONADA_*`, E35 (autor usuario). La orden sigue cerrada para el bot (0 proactivos). Tras el COMMIT, aviso `CAMBIO_MARCA`.
- Respuesta: `{ success, evento: "E35" }` / `NO_EXISTE`, `NO_SIN_COORDINACION`, `YA_GESTIONADA`, `VALIDACION` (nota vacía, > 500 o con caracteres de control).

### 13.6 `Factura_Completar_Datos` (HU-07; nombre definitivo, §1.3 #3)

```json
{ "type": "object", "required": ["codigoId"], "additionalProperties": false, "properties": {
  "codigoId": { "type": "integer", "minimum": 1 },
  "cliente":   { "type": ["string", "null"], "maxLength": 150 },
  "direccion": { "type": ["string", "null"], "maxLength": 250 },
  "celular":   { "type": ["string", "null"], "maxLength": 20, "description": "Debe normalizar con TelefonoE164" } } }
```

- `sp_SLS_WA_Factura_Completar_Datos` (una transacción, `SESSION_CONTEXT` del usuario): `CLIENTE` (mayúsculas) y `DIRECCION` solo si están vacíos; `CELULAR` si está vacío, **no normaliza**, o la orden está en **`SIN_WHATSAPP`**; el nuevo debe normalizar y ser distinto del anterior. Texto recortado, sin caracteres de control.
- El trigger señala la orden (y guarda `CELULAR_ANTERIOR`); el worker registra E27 (datos) o **E41** (celular corregido) y, si ya no falta nada, la orden vuelve a `NUEVA` → T1 según HU-01 (el paso T1 fallido por 131026 se reutiliza; si ya hay 3 plantillas exitosas, E38 "máximo de 3 plantillas").
- Respuesta: `{ success, faltan:[...], evento: "E27"|"E41"|null, envio: "EN_COLA"|"PROGRAMADO"|"NO_ELEGIBLE"|"SIGUE_INCOMPLETA"|"MAXIMO_PLANTILLAS"|"ORDEN_CERRADA" }` / `YA_TIENE_DATO`, `NO_EXISTE`, `VALIDACION`.
- Otras vías de edición (modal de empresas, API, scripts) también señalan la orden por el trigger; revisión de respaldo cada `DATOS_REVISION_MIN`.

### 13.7 Configuración (UX §19.4)

`ConfigRespuesta.data`: `{ encolarActivo, conexionServidorActiva, ventanaInicio, ventanaFin (calculado), rutas:[{ruta, salida}], margenEnvioMin, corteMin, plazoOrdenH, menuIntervaloMin, reintentoMin, tablaCalculada:[{ruta, salida, entraAntesDe, ultimoT1}], feriadosProximos:[{fecha, descripcion}] (3), calidadNumero, plantillas:[PlantillaEstado], pendientesT1, actualizadoPor, actualizadoEl, version }`.

```json
{ "type": "object", "required": ["ventanaInicio", "rutas", "margenEnvioMin", "corteMin", "plazoOrdenH", "menuIntervaloMin", "version"],
  "additionalProperties": false, "properties": {
  "ventanaInicio": { "type": "string", "pattern": "^([01]\\d|2[0-3]):[0-5][05]$" },
  "rutas": { "type": "array", "minItems": 4, "maxItems": 4, "items": { "type": "object", "required": ["ruta", "salida"], "properties": {
      "ruta": { "type": "integer", "minimum": 1, "maximum": 4 }, "salida": { "type": "string", "pattern": "^([01]\\d|2[0-3]):[0-5][05]$" } } } },
  "margenEnvioMin": { "type": "integer", "minimum": 1, "maximum": 120 },
  "corteMin": { "type": "integer", "minimum": 0, "maximum": 119 },
  "plazoOrdenH": { "type": "integer", "minimum": 1, "maximum": 168 },
  "menuIntervaloMin": { "type": "integer", "minimum": 5, "maximum": 240 },
  "version": { "type": "string" } } }
```

- Errores `VALIDACION` con `errores[].codigo`: `SALIDA_REQUERIDA`, `SALIDAS_ORDEN`, `PRIMERA_SALIDA` (`salida(R1) − margen < ventanaInicio`), `MARGEN_RANGO`, `CORTE_RANGO`, **`CORTE_NO_MENOR_MARGEN`**, `PLAZO_RANGO`; `CONCURRENCIA` con `usuario` y `fecha` del otro cambio. Mensajes: UX §19.4.
- El interruptor se guarda con `Bot_Activar` (encadenando `version`). Las rutas ya asignadas no se recalculan; las ofrecidas y los envíos futuros usan los valores nuevos. Tras guardar salidas o corte se publica `CONFIG` al hub.
- Ya no existen: `ventanaFin` editable, `diasEnvio`, `diasHabilesEntrega`, `diasOpciones`, `rutasInicio`, `rutaMargenMin`, `vispera*`, `caducidadColaHoras`.

### 13.8 Feriados (UX §19.5)

- `Feriados` → `{ success, data:[{ fecha, descripcion, agregadoPor, agregadoEl, pasado }] }` (más próxima primero).
- `Feriado_Guardar`:

```json
{ "type": "object", "required": ["fecha"], "additionalProperties": false, "properties": {
  "fechaOriginal": { "type": ["string", "null"], "format": "date", "description": "null = alta; valor = edición" },
  "fecha": { "type": "string", "format": "date" },
  "descripcion": { "type": ["string", "null"], "maxLength": 60 } } }
```

- `Feriado_Quitar`: `{ fecha }`. Errores: `FECHA_PASADA` (fecha < hoy RD, también al quitar una pasada), `DUPLICADA`, `NO_EXISTE`, `VALIDACION`. Cada cambio audita en `SLS_WA_CONFIG_HIST`, llama a `Despertar()` (el worker reprograma las órdenes `PROGRAMADA` de esa fecha y recalcula los plazos en curso, E33) y, si afecta a hoy, publica `CONFIG` al hub.

### 13.9 Salud y webhook

- `GET /salud/ping` (anónimo): 404 si el host no está permitido, 429 por IP, 200 `ok` con `no-store`.
- Webhook: DTO con `context`, `from_user_id`, `contacts.user_id`, **`unsupported`** y `errors[]` del mensaje, `template_category_update`, `user_preferences`, **`phone_number_quality_update`** [Probable: forma del payload a verificar en Q2]. Ruteo por `change.field`; cualquier otro → INFO. Ninguna excepción se traga; 500 solo si algo no se persistió. Filtro de entorno tras la firma.

### 13.10 Entornos de Meta (se mantiene de rev. 7)

- Development usa el **número de pruebas** de otra WABA de la misma app, con **override del callback a nivel de esa WABA** hacia `https://development.slsrd.com/webhook/whatsapp` (`POST /{WABA_ID_PRUEBAS}/subscribed_apps` con `override_callback_uri` y el `verify_token` de development; se comprueba con `GET /{WABA_ID_PRUEBAS}/subscribed_apps`). Fuente: https://developers.facebook.com/documentation/business-messaging/whatsapp/webhooks/override/
- Producción sigue con el callback de la app (Messaging Account 1985279146202664). AppSecret común (misma app): la firma se valida igual.
- Cada sitio procesa solo `entry[].id = WhatsApp_WabaId` y `metadata.phone_number_id = WhatsApp_PhoneNumberId`.
- Las plantillas son de cada WABA: T1–T3 y `nps_post_delivery` deben existir y aprobarse en las dos (O1, §11.5); Q2 las compara.

### 13.11 Configuración del servidor (solo nombres)

| Clave | Dónde | Uso |
|---|---|---|
| `WhatsApp_Bot_Activo` | `Web.config` (`false`) | Con `false` no sale nada hacia Meta |
| `WhatsApp_Bot_WorkerIntervaloSeg` / `LoteTamano` / `LeaseSeg` / `HttpTimeoutSeg` | `Web.config` | 30 / 20 / 120 / 15 |
| `WhatsApp_Bot_BaseDatosEsperada` | `_secrets` (por sitio) | Guarda `DB_NAME()` |
| `WhatsApp_Bot_TelefonosPermitidos` | `_secrets` | Staging |
| `WhatsApp_PhoneNumberId`, `WhatsApp_WabaId`, `WhatsApp_AccessToken`, `WhatsApp_VerifyToken` | `_secrets` (por entorno) | Producción: número y WABA reales; development: número de pruebas |
| `WhatsApp_AppSecret` | `_secrets` | Igual en los dos entornos |
| `WhatsApp_ApiVersion` | `_secrets` / `Web.config` | `v27.0` |
| **`SignalR_ListasTokenKey`** | `_secrets` (por sitio, ≥ 32 bytes aleatorios en Base64) | Firma HMAC-SHA256 del token del hub (§13.12) |
| **`SignalR_ListasTokenMin`**, **`SignalR_ConnectionTimeoutSeg`** | `Web.config` | 15 / 90 |
| `KEEPALIVE_URL`, `KEEPALIVE_ALLOWED_HOSTS`, `KEEPALIVE_INTERVAL_MS` | Entorno o `_secrets` | Keep-alive: GET cada 120 s ± 10 % a la URL pública HTTPS (sin `localhost`), sin redirecciones, timeout 10 s, solo 2xx; ping de relevo en `Stop()`; CI post-deploy consulta `SLS_SISTEMA_HITO` de la base del sitio y hace rollback en producción si falla |

### 13.12 Tiempo real de "Listas por ruta" con SignalR 2 (decisión del dueño, 08/12/2026)

**Decisión:** ASP.NET SignalR **2.4.3** hospedado en OWIN (`Microsoft.Owin.Host.SystemWeb`) dentro del mismo sitio MVC 5 / .NET 4.7.2. Sustituye al refresco cada 60 s de UX §19.3.

**Arranque:**
- `Startup.cs` con `[assembly: OwinStartup(typeof(Startup))]`; `app.MapSignalR("/signalr", new HubConfiguration { EnableDetailedErrors = false, EnableJavaScriptProxies = false })`. OWIN convive con `Global.asax` (sin cambiar el pipeline MVC ni la sesión).
- `GlobalHost.Configuration`: `ConnectionTimeout = SignalR_ConnectionTimeoutSeg` (90 s, por debajo de los 100 s de espera del proxy de Cloudflare para long polling), `KeepAlive = 10 s`, `DisconnectTimeout = 30 s`, `DefaultMessageBufferSize = 100`.
- `Web.config`: binding redirects de `Microsoft.Owin*`; IIS en pipeline integrado (requisito de SignalR).

**Transporte (negociado por SignalR, sin código propio):**
- [Seguro] Orden de negociación: **WebSockets → Server-Sent Events → Forever Frame (solo IE) → long polling** (Microsoft, §0).
- [Seguro] WebSockets solo si el servidor de site4now es IIS 8+ en Windows Server 2012+ con la característica **WebSocket Protocol** habilitada, y si Cloudflare lo deja pasar (lo hace por defecto).
- [Especulando] No consta si site4now habilita WebSockets en planes compartidos → **O12** lo pregunta al proveedor y **Q12** registra el transporte real (`connection.transport.name`) en development y en producción.
- Si WebSockets no está disponible: **SSE** y, si un proxy lo almacena en búfer, **long polling**. Ambos funcionan sin cambios de código; latencia esperada ≤ 1 s con SSE y ≤ 2 s con long polling [Probable].
- El cliente no fuerza ningún transporte. Para pruebas, Q12 fuerza `transport: ['longPolling']` y `['serverSentEvents']`.

**Hub `ListasRutaHub` (solo servidor → cliente):**
- Sin métodos invocables por el cliente. Al conectar, el hub añade la conexión al grupo `listas`.
- Métodos de cliente:

| Método | Cuándo lo publica | Origen |
|---|---|---|
| `ordenLista(aviso)` | Una orden queda `LISTA_PARA_RUTA` (pin válido con paquete en almacén, llegada a PENDIENTE con pin, asignación silenciosa en pausa, "Quitar" con pin) — "orden confirmada" | Worker (`ProcesadorEntrada`, `ProcesadorOrden`) |
| `pasoRuta(aviso)` | La orden cambia de ruta asignada: **promesa incumplida** (E37) o reasignación tras "Quitar" | Worker (`PlanificadorOrden`) |
| `cambioMarca(aviso)` | Cambia algo visible de una orden de la lista: pasa a `EN_RUTA`, sale de la lista (`NO_DISPONIBLE_HOY`, devolución, cancelada, entregada), marca "Promesa incumplida", "Sin coordinación" con ubicación recibida, "Marcar como gestionada" | Worker y controladores |
| `estadoRuta(aviso)` | Una ruta de hoy pasa a `CERRADA` (corte) o `SALIO` (salida) | Worker (paso 5 del tick) |
| `config(aviso)` | Cambian las salidas, el corte o un feriado de hoy | `Configuracion_Guardar`, `Feriado_*` |

- **Aviso (sin datos personales):** `{ tipo, secuencia, codigoId?, ruta?, rutaAnterior?, fecha, emitidoEl }`. Ni nombres, ni coordenadas, ni teléfonos: el cliente vuelve a pedir `Listas_Ruta`. `secuencia` = `{arranqueUtc}-{n}` por proceso para descartar duplicados.
- **Cliente (`WA_Listas_Ruta.js`):** conecta al abrir el modal y se desconecta al cerrarlo; ante cualquier aviso recarga `Listas_Ruta` con anti-rebote de 2 s; al **conectar y al reconectar** recarga siempre; muestra el indicador "En vivo" / "Reconectando…" / "Sin conexión en vivo · Actualizar" y anuncia "Lista actualizada a las {hora}" con `aria-live="polite"`. Si la conexión no se restablece en 60 s, queda el botón "Actualizar" manual y un reintento con espera creciente (5, 10, 30, 60 s).

**Autorización del hub (mismos permisos que la pantalla):**
- [Seguro] La sesión de la aplicación es de ASP.NET (`SessionHelper`) y los hubs de SignalR 2 no tienen acceso a `HttpContext.Session`; tampoco hay cookie de autenticación OWIN. Por eso se usa un **token firmado de corta duración**:
  1. `GET WhatsAppBot/Listas_Ruta_Token` (`[ValidarSesion]`, `EsInterno()`, `FACTURA_DELIVERY_ASIGNAR` o `_CONSULTAR`) devuelve `{ token, expiraEl }`.
  2. `token = Base64Url(usuarioId | tipoUsuario | expiraUtc | nonce) + "." + Base64Url(HMAC-SHA256(SignalR_ListasTokenKey, carga))`, válido `SignalR_ListasTokenMin` (15) minutos.
  3. El cliente lo pasa en `connection.qs = { t: token }` antes de `start()` y pide uno nuevo antes de cada reconexión.
  4. `AutorizarListasAttribute : AuthorizeAttribute` sobrescribe `AuthorizeHubConnection` (firma en tiempo constante y expiración) y `AuthorizeHubMethodInvocation` (siempre `false`).
- La clave es distinta por sitio (prod/dev). El token no se registra en logs; `EnableDetailedErrors = false`; sin CORS; HTTPS obligatorio.

**Publicación desde el worker:**
- `NotificadorListasSignalR : INotificadorListas` usa `GlobalHost.ConnectionManager.GetHubContext<ListasRutaHub>().Clients.Group("listas").{método}(aviso)`. `CapaNegocio` solo conoce la interfaz.
- Se llama **después del COMMIT** y en "fuego y olvido": `try/catch` con WARN, sin reintentos y sin bloquear el tick.
- Los controladores (`Orden_Marcar_Gestionada`, `Configuracion_Guardar`, `Feriado_*`) publican igual tras su transacción.

**Varias instancias del pool:**
- [Probable] En site4now cada sitio tiene un solo app pool con un solo proceso de trabajo (sin web garden). Prod y dev son sitios distintos: sus hubs están separados.
- Durante un **reciclado solapado** conviven dos procesos unos segundos: los clientes reconectan al nuevo y **recargan al reconectar**, así que no se pierde ningún cambio. El worker solo corre en uno a la vez (applock).
- Con web garden o varios servidores haría falta un backplane (`Microsoft.AspNet.SignalR.SqlServer`). **No se instala ahora**; queda como trabajo futuro [Especulando].

**Rendimiento:** decenas de despachadores como máximo; [Probable] despreciable para IIS compartido. Q7 mide las recargas de `Listas_Ruta` con 10 clientes.

**Descartado:** refresco cada 60 s (rechazado por el dueño); `System.Net.WebSockets` propio; ASP.NET Core SignalR (no corre sobre .NET Framework 4.7.2 / MVC 5); SSE propio con `PushStreamContent`; enviar los datos completos por el hub.

## 14. Migraciones

- **016:** /devfix de Facturas API (aprobado, sin commit; O0). **017–019:** bot, creadas después de integrar la 016. Errores 51200–51299; `down` repetibles con compuerta; ciclo `validate → up → down → down → up` **solo en development**; en producción solo `up` con confirmación del dueño.

### 14.1 `017_factura_historial_estados`

Historial, hitos y trigger **solo con la rama de historial**. `down` con compuerta 51290. (Sin cambios respecto de rev. 7.)

### 14.2 `018_whatsapp_bot_modelo` (contenido rev. 8)

- **Crea:** `SLS_WA_CONFIG` (+ `_HIST`), **`SLS_WA_FERIADO`**, **`SLS_WA_ORDEN`**, **`SLS_WA_ORDEN_PLANTILLA`**, **`SLS_WA_CELULAR_DIA`**, **`SLS_WA_MENSAJE_FACTURA`**, `SLS_WA_ENVIO_PROGRAMADO` (solo encuesta), `SLS_WA_ENTRANTE`, `SLS_WA_CONVERSACION`, `SLS_WA_ATENCION`, `SLS_WA_BAJA`, `SLS_WA_EVENTO`, `SLS_WA_PLANTILLA` (+ `_PARAM`, `_BOTON`).
- **Ya no crea:** `SLS_FACTURA_ENTREGA_DATOS`; columnas de ruta/franja/víspera/caducidad.
- **ALTER** de `SLS_WhatsApp_Mensajes` (§9.5).
- **Trigger** `CREATE OR ALTER` con las ramas 3, 4 y 5 de §4.
- **Siembra:** config (`ENCOLAR_ACTIVO = 0`, `VENTANA_INICIO = 08:00`, `RUTAS_SALIDA = '1|11:30;2|13:30;3|15:30;4|18:00'`, `MARGEN_ENVIO_MIN = 5`, `CORTE_MIN = 0`, `PLAZO_ORDEN_H = 48`, `MENU_INTERVALO_MIN = 30`, `REINTENTO_MIN = 5`, `DATOS_REVISION_MIN = 10`, `RETENCION_DIAS = 90`, `CALIDAD_NUMERO = 'VERDE'`); las 4 plantillas de §11.1 en pausa manual, **categoría esperada `UTILITY` en todas**, con parámetros y botones (**T2: 4 parámetros en `BODY`, ninguno en `HEADER`**); ningún feriado.
- `down` con compuerta 51291.

### 14.3 `019_whatsapp_bot_procedimientos` (contenido rev. 8)

- **Mantiene** (ajustados): `sp_SLS_WA_Entrante_Registrar/Reclamar/Resultado`, `sp_SLS_WA_Factura_Resolver`, `sp_SLS_WA_Factura_Anotar`, `sp_SLS_WA_Mensaje_Registrar`, `sp_SLS_WA_Mensaje_Estado_Aplicar`, `sp_SLS_WA_Plantilla_*`, `sp_SLS_WA_Config_*`, `sp_SLS_WA_Atencion_*`, `sp_SLS_WA_Baja_*`, `sp_SLS_WA_Preferencia_Marketing_Aplicar`, `sp_SLS_WA_Traza`, `sp_SLS_WA_Coordinacion_Consulta`, `sp_SLS_WA_Encuesta_*`, `sp_SLS_WA_Purga`, `sp_SLS_WA_Factura_Completar_Datos` (con la regla de `SIN_WHATSAPP`).
- **Nuevos:** `sp_SLS_WA_Orden_Reclamar`, `sp_SLS_WA_Orden_Contexto`, `sp_SLS_WA_Orden_Aplicar` (transición + eventos + contadores con `VERSION`; devuelve si cambió algo visible en "Listas por ruta"), `sp_SLS_WA_Orden_Reservar_Envio`, `sp_SLS_WA_Orden_Resultado_Envio`, `sp_SLS_WA_Orden_Estados`, `sp_SLS_WA_Listas_Ruta`, `sp_SLS_WA_Orden_Marcar_Gestionada`, `sp_SLS_WA_Feriado_Listar/Guardar/Quitar`, `sp_SLS_WA_Calidad_Aplicar`, `sp_SLS_WA_Alertas`.
- **Retirados:** `sp_SLS_WA_Envio_Contexto` de primer contacto, `sp_SLS_WA_Ruta_Guardar`, `sp_SLS_WA_Ruta_Facturas`, `sp_SLS_WA_Factura_Ruta_Asignar`, `sp_SLS_WA_DatosIncompletos_Facturas`.
- `down`: `DROP PROCEDURE IF EXISTS`.

**Flujos existentes:** [Seguro] ningún SP existente cambia; el trigger solo escribe en tablas nuevas; emergencia: `DISABLE TRIGGER`.

## 15. Seguridad

| Acción | Permiso |
|---|---|
| Traza, Consulta, Orden_Estados | `FACTURA_DELIVERY_CONSULTAR` (Orden_Estados también con `_ASIGNAR`) |
| **Listas por ruta** (`Listas_Ruta`, `Listas_Ruta_Token` y conexión al hub) | `FACTURA_DELIVERY_ASIGNAR` o `FACTURA_DELIVERY_CONSULTAR`, usuario interno |
| Resolver atención, **Marcar como gestionada**, pausar | `FACTURA_DELIVERY_ASIGNAR` (spec HU-16, UX §19.1, confirmado por el dueño) |
| **Completar datos** (incluida la corrección del celular sin WhatsApp) | `FACTURA_DELIVERY_MODIFICAR` |
| Configuración, feriados, plantillas, alertas, activar | Administrador |

- **Webhook:** HMAC `X-Hub-Signature-256` en tiempo constante con `WhatsApp_AppSecret`; idempotencia por `wamid` en la bandeja; filtro de WABA y número del entorno; verify token por entorno.
- **Hub SignalR:** token HMAC de 15 min emitido con los permisos de la pantalla; validación en tiempo constante; sin métodos invocables; avisos sin datos personales; clave por sitio en `_secrets`; token fuera de los logs; `EnableDetailedErrors = false`; mismo origen y HTTPS.
- **Entradas:** CSRF; regex de ids (`SLS|B|…`, `SLS|G|…`); lista cerrada de payloads (`WhatsAppBotones`); `codigoIds` ≤ 500 enteros > 0; coordenadas en rango; notas ≤ 500 y comentario de encuesta ≤ 1000 sin caracteres de control; fechas de feriado ISO y no pasadas; `ValidadorConfigBot` en servidor; SQL siempre parametrizado (Dapper + SP).
- **"Completar datos"** no sobrescribe datos correctos: nombre y dirección solo si vacíos; celular solo si vacío, inválido o sin WhatsApp; autor en E27/E41.
- **Datos personales:** coordenadas visibles solo a usuarios internos; retención de 90 días; la traza, las bajas y el historial no se purgan; plazo legal en O6.
- **Secretos:** solo en `_secrets` por entorno; ninguno en repo ni en este ADR (los ids de WABA y de plantilla no son secretos).
- **N3 (gasto > $0):** encender `ENCOLAR_ACTIVO`, activar `WhatsApp_Bot_Activo` en producción, reanudar T1–T3 y `nps_post_delivery` → solo el dueño (O3). Borrar plantillas en Meta (destructivo) → solo el dueño (O7).

## 16. Alternativas descartadas

| Decisión | Elegida | Descartada (motivo) |
|---|---|---|
| Historial | Trigger + `SESSION_CONTEXT` | 13 SP; `LOG_EVENTOS`; CDC; C# |
| Estado de coordinación | **Orden del bot (`SLS_WA_ORDEN`) separada de la factura** | Estados de factura nuevos: la spec lo prohíbe (D30) y rompería reportes y SP heredados. Derivar el estado en cada consulta: no permite plazo, contadores ni unicidad en el motor |
| Disparo | Outbox en el trigger (orden + señal) | Encolar desde C#: no ve masivos ni scripts |
| Interpretar transiciones | **Cursor sobre el historial (`ULT_HIST_ID`)** en el worker | Lógica de devolución en el trigger |
| Ruta | **Ofrecida al enviar; asignada al recibir el pin** | Elección del cliente (rev. 7): retirada por el dueño. Asignar al enviar: incumple "primera ruta disponible" |
| Recontacto | **3 pasos con PK + celular-día con PK** | 1 plantilla por ruta (8–9 en 48 h): costo, calidad del número y acoso |
| Paso de ruta | Silencioso (E31) | Mensaje por ruta: spec lo prohíbe |
| Víspera | **Ninguna**; T1 a las 08:00 del siguiente día hábil | `next_day` 17:00–20:00 (rev. 7): retirada por el dueño (D11) |
| Plazo | Desde T1 aceptada, pausa en feriados, redondeo al corte | Desde la entrada: consume el plazo con fallos de SLS (RO4) |
| Solicitud de ubicación | `location_request_message` (nativo) | Pedir el pin por texto |
| Confirmación de ubicación | **B3 único del dueño con `{ruta_hora}`** | B3/B3b/B3c separados: más textos sin aportar información distinta al cliente |
| Ubicación en tiempo real | B9 una vez | Intentar leerla: la Cloud API no la entrega como pin |
| Agrupación | Paso mínimo del grupo y PK celular-día | Una plantilla por orden: incumple HU-19 |
| Devolución | Reaccionar a `DELIVERY_DEVOLUCION` ACEPTADA | Crear solicitudes desde el bot (D32); tratar "Quitar" como devolución |
| Feriados | Tabla propia auditada | `Web.config`: sin auditoría ni pantalla |
| **Actualización de "Listas por ruta"** | **SignalR 2 con avisos + recarga HTTP** (dueño) | Refresco cada 60 s; WebSockets propios, SSE propio, ASP.NET Core SignalR, datos completos por el hub (§13.12) |
| **Autorización del hub** | **Token HMAC de corta duración emitido con la sesión** | Sesión ASP.NET en el hub: no disponible en SignalR 2. Cookie OWIN nueva: cambiaría la autenticación de toda la aplicación |
| **Escalado del hub** | **Sin backplane; resincronización al reconectar** | Backplane SQL Server: dependencia y carga sin necesidad |
| **Texto del botón de plantilla** | "Enviar ubicación para confirmar" (aceptado por Meta) | "Enviar ubicación": ya no hace falta (§11.3) |
| Worker | `IRegisteredObject` + applock + lease + keepalive | Síncrono; `Task.Run`; Hangfire; Windows; SQL Agent; Service Broker; pulso externo |
| "Completar datos" | Endpoint propio + SP de completar | `sp_Factura_Delivery_Guardar`: reescribe todos los campos |
| Idioma | `IDIOMA` por plantilla | `"es"` fijo (132001) |
| Entrantes en development | Override del callback de la WABA de pruebas | Segunda app de Meta; pruebas en producción |

## 17. Plan de implementación

### 17.1 Tareas

| # | Responsable | Tarea | Depende de |
|---|---|---|---|
| **O0** | Dueño | Autorizar commit e integración del /devfix de Facturas API (016) en `development` | — |
| **O1** | Dueño | **En curso (§11.5).** Producción: T1 y T3 creadas (PENDING); **enviar a Meta T2 con su nueva estructura** (§17.2). WABA de pruebas: crear las 3. Avisar cuando estén APPROVED | — |
| **O4** | Dueño | Ejecutar en SSMS las consultas de solo lectura de §17.3 en producción y repetirlas en development | — |
| O11 | Dueño | Número de pruebas: override del webhook de su WABA a `https://development.slsrd.com/webhook/whatsapp`, comprobar con `GET /{WABA_ID}/subscribed_apps`, cargar `_secrets` de development | B12 |
| **O12** | Dueño | Preguntar a site4now si el plan del sitio corre IIS 8+ con **WebSocket Protocol** habilitado, pipeline integrado y plena confianza; cargar `SignalR_ListasTokenKey` en `_secrets` de cada sitio | — |
| **O13** | Dueño + operaciones | **Compromiso operativo de B3:** instruir a los mensajeros para que **contacten al cliente antes de llegar** (el texto se lo promete); definir el canal (llamada o WhatsApp personal) y cómo se verifica | Antes de O3 |
| O8 | Dueño + operaciones | Validar que pueden cargar una orden confirmada justo antes de la salida (corte 0); si no, subir el corte (< margen) | — |
| O9 | `ux-designer` | Textos del motivo `RECHAZO_CLIENTE`, de la etiqueta `SIN_ENTREGA_CONFIRMADA`, de la alerta "Recibida con devolución por revisar", del indicador de conexión de "Listas por ruta" (§3), respuesta a pin/No disponible con la orden en ruta (filas 8 y 11 de §10.3) y forma de B3 cuando la ruta no es de hoy (§10.6) | — |
| B1 | `backend-dev` | Migración 017 + casos | O0, O4 |
| B2 | `backend-dev` | `ConexionAutor`, `FiltroAutorCambio` y `Despertar()` tras los SP que cambian estado | B1 |
| B3 | `backend-dev` | Funciones puras: `CalendarioRutas`, `PlazoOrden`, `PlanificadorOrden`, `AgrupadorCelular`, `DatosRequeridos`, `VariablesPlantilla`, `TelefonoE164`, `CategoriaNps`, `ClasificadorErroresMeta`, `IdsInteractivos`, `ValidadorConfigBot`, `TokenListas` + tests | — |
| B4 | `backend-dev` | Migración 018 (tablas, trigger con ramas 3–5, siembra con categoría UTILITY y T2 sin encabezado) + casos | B1 |
| B5 | `backend-dev` | Migración 019 + casos | B4 |
| B6 | `backend-dev` | DTO (`parameter_name`, `unsupported`, `errors`, calidad, payloads nuevos y legados) + `CD_WhatsAppBot` | B5 |
| B7 | `backend-dev` | `MaquinaBot` (tabla de §10.3) y `TextosBot` con B3 del dueño (`{ruta_hora}`) | B3 |
| B8 | `backend-dev` | `WhatsAppClientService`: plantilla genérica (idioma, componentes según los parámetros sembrados, botones sembrados) y `location_request_message` | B6 |
| B9 | `backend-dev` | `ProcesadorOrden` (reverificación §8.2, reserva, comprobación final §5.3, resultado §8.3–§8.4, devoluciones §6.3, T2 no disponible) y `ProcesadorEncuesta` (UTILITY, baja de marketing por cortesía) | B3, B6, B8 |
| B10 | `backend-dev` | `ProcesadorEntrada` (grupo, `unsupported`, legados) | B6, B7, B8 |
| B11 | `backend-dev` | `BotDespachador` (applock, leases, orden del tick, avisos de estado de ruta, alertas, purga, guarda de base) | B9, B10 |
| B12 | `backend-dev` | Webhook (filtro de entorno, `phone_number_quality_update`, 500 si no persiste) | B6, B11 |
| B13 | `backend-dev` | `WhatsAppBotController` (§13.1) | B5, B6 |
| B14 | `backend-dev` | Claves por entorno (§13.11), CI (tests JS, secretos, restauración NuGet, post-deploy) | B11, B15, B17 |
| B15 | `backend-dev` | Keepalive + `/salud/ping` | B3, B5 |
| B16 | `backend-dev` (Could) | `Conversacion_Pausar` | B13 |
| **B17** | `backend-dev` | **SignalR:** instalar `Microsoft.AspNet.SignalR` 2.4.3 (autorizado, §3) en `CapaPresentacionAdmin`; `Startup.cs`, binding redirects; `ListasRutaHub`, `AutorizarListasAttribute`, `INotificadorListas` + `NotificadorListasSignalR` (`GlobalHost.ConnectionManager`), publicación tras el COMMIT; endpoint `Listas_Ruta_Token` | B11, B13 |
| F1 | `frontend-dev` | Columna WhatsApp: 1 chip de estado + 1 marca (UX §19.1) en la Consulta, con `WA_Chips.js` compartido | B13 |
| F2 | `frontend-dev` | Filtros de UX §19.2 y contadores | F1 |
| F3 | `frontend-dev` | Traza: resumen "Datos de entrega" de §19.1 y eventos E29–E41 | B13 |
| F4 | `frontend-dev` | Franjas (textos aprobados): atención, datos incompletos (mini formulario de 3 campos), **sin WhatsApp** (foco en Celular), **sin coordinación** con nota + "Marcar como gestionada" (`swal`) | F3 |
| F5 | `frontend-dev` | Alertas del bot (plantilla en pausa, calidad, umbral de bajas, sin envío posible, recibida con devolución) | B13 |
| F6 | `frontend-dev` | Configuración UX §19.4 (inicio, salidas R1–R4, margen, corte, plazo, tabla calculada en vivo con `aria-live`, validaciones, historial) | B13 |
| F7 | `frontend-dev` | Modal de feriados UX §19.5 (textos aprobados) | B13 |
| F8 | `frontend-dev` | **"Listas por ruta"** UX §19.3 **con SignalR**: token → `$.hubConnection('/signalr')` + `createHubProxy('listasRutaHub')`, recarga con anti-rebote de 2 s, resincronización al conectar/reconectar, indicador de conexión, reconexión con espera creciente, desconexión al cerrar el modal; botón "Actualizar"; sin refresco periódico | B13, B17 |
| F9 | `frontend-dev` | Asignación: chips de estado en solo lectura con `Orden_Estados` + botón "Listas por ruta" (Must) | F1, F8 |
| F10 | `frontend-dev` | WCAG 2.1 AA (UX §19.9: foco, 44×44, `aria-live`, texto + ícono, el indicador de conexión no depende del color, Escape devuelve el foco) y responsive | F1–F9 |
| F11 | `frontend-dev` | Novedades (`Notas_Version.js`, `Tutor.js`) | F1–F9 |
| Q1 | `qa-engineer` | Tests C#: ejemplos de §5.2, plazo (§5.4), cadencia T1–T3 y topes (§7, incluido "T2 no disponible"), agrupación, cada fila de §10.3, **B3 exacto (hoy y otro día, saltos de línea y emojis)**, JSON de T1 (con encabezado) y T2 (sin encabezado) y de `location_request_message`, `ValidadorConfigBot` | B3, B7, B8 |
| Q2 | `qa-engineer` | Verificaciones de Meta en development: payload real de la **ubicación en tiempo real** y de otros `unsupported`; `GET message_templates` en las dos WABA (nombre, idioma, categoría, componentes y parámetros —T2 sin `HEADER`—, botones, texto del botón de 31 caracteres); forma de `parameter_name`, `user_preferences` y `phone_number_quality_update`; B3 con emojis visible en Android/iOS; tarifa vigente de Utilidad para RD | B12, O1 |
| Q3 | `qa-engineer` | `node --test` de la traza, los chips y "Listas por ruta" (render, anti-rebote, descarte de avisos duplicados, resincronización al reconectar con un doble del cliente SignalR) | F3, F8 |
| Q4 | `qa-engineer` | Scripts SQL de casos en development con guarda (§17.5) | B1, B4, B5 |
| Q5–Q7 | `qa-engineer` | `SESSION_CONTEXT`; rendimiento del trigger (≤ 1 s extra por factura, 20 facturas masivas); traza y "Listas por ruta" ≤ 3 s con 10 clientes conectados | — |
| Q8 | `qa-engineer` | E2E con el número de pruebas (§17.4) | B12, B15, B17, F4, F6–F9, O1, O11 |
| Q9 | `qa-engineer` | Script de métricas de la spec §8 | B5 |
| Q10 | `qa-engineer` | README (versión 2.5.0, cambios, número de pruebas, dependencia SignalR), documentación de funciones puras y tests de novedades | todo |
| Q11 | `qa-engineer` | `npx modern-web-guidance@latest legacy-scan .` sobre las vistas nuevas, si el entorno lo permite (sin añadir dependencias) | F10 |
| **Q12** | `qa-engineer` | **SignalR:** tests C# de `TokenListas` (válido, alterado, expirado, otra clave), de `AutorizarListasAttribute` y de que el aviso no contiene datos personales; fallo del notificador no afecta a la transición; en development: transporte negociado real, forzar `longPolling` y `serverSentEvents`, aviso en ≤ 2 s en 2 navegadores, reciclado del pool con resincronización, usuario sin permiso sin token (403) | B17, F8 |
| O2 | Dueño | Suscribir `template_category_update`, `user_preferences` y `phone_number_quality_update` | B12 |
| O3 | Dueño (N3) | Activación en producción: plantillas aprobadas, reanudarlas, `WhatsApp_Bot_Activo = true`, `ENCOLAR_ACTIVO = 1` | Q8, Q12, O13 |
| O5 | Dueño | `KEEPALIVE_*` + regla de Cloudflare | B15 |
| O6 | Dueño (legal) | Política de privacidad y Condiciones: plazo de retención y uso de la ubicación | — |
| O7 | Dueño (N3, destructivo) | Retirar en Meta `route1..4` y `next_day` (esta última está PENDING y obsoleta) cuando T1–T3 estén en producción | O3 |

### 17.2 Plantillas para WhatsApp Manager (O1; listas para copiar)

**Pasos comunes** (en las dos WABA): Administrador de WhatsApp → Plantillas de mensajes → Crear plantilla → Categoría **Utilidad** → Nombre → Idioma **Spanish (DOM)** (`es_DO`) → Tipo de variable **Nombre** → Encabezado (solo T1 y T3) → Cuerpo → sin pie → Botones **Respuesta rápida (personalizado)** × 2 → muestras de cada variable → Enviar. **Regla de Meta:** el cuerpo no puede terminar en una variable (error 2388299).

**Plantilla 1 — T1** (producción: creada, PENDING, id 1628888799044528)

| Campo | Valor (copiar tal cual) |
|---|---|
| Nombre | `delivery_coordination_first` |
| Categoría / idioma | Utilidad / Spanish (DOM) `es_DO` |
| Encabezado (texto) | `Hola {{customer_name}}, somos Smart Logistic Solution.` |
| Cuerpo | `Tenemos su paquete de {{company_name}} listo para entregar. Envíenos su ubicación antes de las {{cutoff_time}} para confirmar y sale {{delivery_day}} en la ruta de las {{route_time}}. Si la envía más tarde, sale en la siguiente ruta disponible.` |
| Botón 1 (respuesta rápida) | `Enviar ubicación para confirmar` |
| Botón 2 (respuesta rápida) | `No estaré disponible` |
| Ejemplos | `customer_name` = `Ana` · `company_name` = `Tienda X` · `cutoff_time` = `11:30 AM` · `delivery_day` = `hoy` · `route_time` = `11:30 AM` |

**Plantilla 2 — T2** (estructura nueva del dueño, 08/12/2026; **pendiente de enviar a Meta**)

| Campo | Valor |
|---|---|
| Nombre | `delivery_coordination_reminder` |
| Categoría / idioma | Utilidad / Spanish (DOM) `es_DO` |
| Encabezado | **Ninguno** |
| Cuerpo | **Texto del dueño** (con emojis y su frase final), todo en el cuerpo, que usa exactamente las variables `{{customer_name}}`, `{{company_name}}`, `{{cutoff_time}}` y `{{route_time}}`, se refiere a "la entrega de hoy" y **no termina en una variable**. Sin `{{delivery_day}}`. El texto definitivo es el que el dueño envíe a Meta; Q2 lo registra al aprobarse |
| Botón 1 (respuesta rápida) | `Enviar ubicación para confirmar` |
| Botón 2 (respuesta rápida) | `No estaré disponible` |
| Ejemplos | `customer_name` = `Luis` · `company_name` = `Tienda Y` · `cutoff_time` = `1:30 PM` · `route_time` = `1:30 PM` |

**Plantilla 3 — T3** (producción: creada, PENDING, id 2496126394251504)

| Campo | Valor (copiar tal cual) |
|---|---|
| Nombre | `delivery_coordination_last_notice` |
| Categoría / idioma | Utilidad / Spanish (DOM) `es_DO` |
| Encabezado (texto) | `Hola {{customer_name}}, somos Smart Logistic Solution.` |
| Cuerpo | `Este es nuestro último aviso sobre su paquete de {{company_name}}. Envíenos su ubicación antes de las {{deadline_time}} del {{deadline_date}} para programar la entrega. Después de esa hora no podremos programarla automáticamente.` |
| Botón 1 (respuesta rápida) | `Enviar ubicación para confirmar` |
| Botón 2 (respuesta rápida) | `No estaré disponible` |
| Ejemplos | `customer_name` = `María` · `company_name` = `Tienda Z` · `deadline_time` = `11:30 AM` · `deadline_date` = `miércoles 16/12` |

- Los nombres de las variables deben escribirse exactamente así (minúsculas y guion bajo): el bot las envía por nombre.
- El **orden de los botones** importa (índice 0 = ubicación, índice 1 = no disponible); el texto visible no.
- Tras la aprobación en cada WABA, Q2 lee la plantilla (`GET message_templates`) y el administrador la reanuda en la configuración del bot de ese entorno.

### 17.3 Consultas O4 (solo lectura; copiar en SSMS)

```sql
-- O4 - SOLO LECTURA. Ejecutar en produccion y repetir en development.
SET NOCOUNT ON;
-- 0) Base y version (deja constancia de la base usada)
SELECT DB_NAME() AS BASE, @@VERSION AS VERSION, SYSDATETIME() AS AHORA;
-- 1) Definicion real del SP de entrega (el volcado de PRUEBA no es fiable)
SELECT OBJECT_DEFINITION(OBJECT_ID(N'dbo.sp_SLS_Factura_Delivery_Asignacion_Entregar')) AS DEFINICION;
-- 2) Modulos que escriben ANULADA en FACTURA_DELIVERY
SELECT OBJECT_SCHEMA_NAME(object_id) + '.' + OBJECT_NAME(object_id) AS OBJETO
  FROM sys.sql_modules WHERE definition LIKE '%ANULADA%' AND definition LIKE '%FACTURA_DELIVERY%';
-- 3) Estados y bit de visibilidad presentes
SELECT RTRIM(ESTADO_TEXTO) AS ESTADO_TEXTO, ESTADO, COUNT(*) AS N
  FROM dbo.FACTURA_DELIVERY GROUP BY RTRIM(ESTADO_TEXTO), ESTADO ORDER BY 1, 2;
-- 4) Triggers existentes en FACTURA_DELIVERY
SELECT name, is_disabled FROM sys.triggers WHERE parent_id = OBJECT_ID(N'dbo.FACTURA_DELIVERY');
-- 5) Facturas activas sin nombre de cliente
SELECT RTRIM(ESTADO_TEXTO) AS ESTADO_TEXTO, ESTADO, COUNT(*) AS SIN_NOMBRE
  FROM dbo.FACTURA_DELIVERY
 WHERE NULLIF(LTRIM(RTRIM(CLIENTE)), '') IS NULL AND ESTADO_TEXTO IN ('DESPACHADA','PENDIENTE','ASIGNADA')
 GROUP BY RTRIM(ESTADO_TEXTO), ESTADO;
-- 6) Facturas activas sin direccion o sin celular
SELECT SUM(CASE WHEN NULLIF(LTRIM(RTRIM(DIRECCION)), '') IS NULL THEN 1 ELSE 0 END) AS SIN_DIRECCION,
       SUM(CASE WHEN NULLIF(LTRIM(RTRIM(CELULAR)), '') IS NULL THEN 1 ELSE 0 END) AS SIN_CELULAR
  FROM dbo.FACTURA_DELIVERY WHERE ESTADO_TEXTO IN ('DESPACHADA','PENDIENTE','ASIGNADA');
-- 7) Devoluciones por estado y motivo
SELECT ESTADO, MOTIVO, COUNT(*) AS N FROM dbo.DELIVERY_DEVOLUCION GROUP BY ESTADO, MOTIVO ORDER BY ESTADO, MOTIVO;
-- 8) Facturas con 2 o mas devoluciones aceptadas
SELECT RTRIM(NFACTURA) AS NFACTURA, COUNT(*) AS ACEPTADAS
  FROM dbo.DELIVERY_DEVOLUCION WHERE ESTADO = 'ACEPTADA'
 GROUP BY RTRIM(NFACTURA) HAVING COUNT(*) >= 2 ORDER BY ACEPTADAS DESC;
-- 9) Modulos que tocan DELIVERY_DEVOLUCION (otros caminos de devolucion en el servidor)
SELECT OBJECT_SCHEMA_NAME(object_id) + '.' + OBJECT_NAME(object_id) AS OBJETO
  FROM sys.sql_modules WHERE definition LIKE '%DELIVERY_DEVOLUCION%';
-- 10) Riesgo 008: devolucion POR REVISAR o RECHAZADA cuya factura ya esta RECIBIDA
SELECT DV.CODIGO_ID, RTRIM(DV.NFACTURA) AS NFACTURA, DV.ESTADO AS DEVOLUCION, DV.MOTIVO,
       RTRIM(FD.ESTADO_TEXTO) AS ESTADO_FACTURA, DV.FECHA_REGISTRO
  FROM dbo.DELIVERY_DEVOLUCION DV
  JOIN dbo.FACTURA_DELIVERY FD ON RTRIM(FD.NFACTURA) = RTRIM(DV.NFACTURA)
 WHERE DV.ESTADO IN ('POR REVISAR','RECHAZADA') AND RTRIM(FD.ESTADO_TEXTO) = 'RECIBIDA'
 ORDER BY DV.FECHA_REGISTRO DESC;
-- 11) Celulares con varias facturas activas (dimensiona la agrupacion)
SELECT TOP (20) RTRIM(CELULAR) AS CELULAR, COUNT(*) AS ACTIVAS
  FROM dbo.FACTURA_DELIVERY
 WHERE ESTADO_TEXTO IN ('DESPACHADA','PENDIENTE','ASIGNADA') AND NULLIF(LTRIM(RTRIM(CELULAR)), '') IS NOT NULL
 GROUP BY RTRIM(CELULAR) HAVING COUNT(*) > 1 ORDER BY ACTIVAS DESC;
-- 12) Longitud real de CLIENTE (validacion de Completar datos)
SELECT COL_LENGTH('dbo.FACTURA_DELIVERY', 'CLIENTE') AS BYTES_CLIENTE;
```

### 17.4 Escenarios E2E (Q8, development con el número de pruebas)

- **T1:** 09:40 (R1), 11:25/11:26 (R1/R2), 17:50 (R4), 17:54 con worker retrasado (programada), 17:56 y 22:00 (08:00–08:05 del día siguiente), domingo 09:00, martes 21:00 con miércoles feriado (jueves), DESPACHADA → PENDIENTE (no repite), 20 facturas masivas (20 T1), Meta caído (la operación no falla).
- **Conversación:** botón índice 0 → B2 nativa; pin con y sin botón → **B3 del dueño** (hoy y otro día); pin a las 11:28/11:30/18:05; pin en DESPACHADA → B4 y luego PENDIENTE → B4b; pin fuera de rango; **ubicación en tiempo real** (registrar payload) → B9; "No estaré disponible" → B5 y retoma a las 08:00; "Pedir ayuda" en y fuera de horario; BAJA; factura cerrada → M13; botones legados de `route1..4`.
- **Cadencia:** sin respuesta (T2 sin encabezado el martes 08:00, T3 miércoles 08:00, nada más), T2 en pausa (salta a T3), ventana abierta (libres en lugar de T2/T3), T1 y T2 sin `delivered` (sin T3), 12 h, 2 órdenes del mismo celular (1 plantilla agrupada; pin para ambas), B13, calidad amarilla/roja.
- **Rutas:** paso silencioso (0 mensajes), promesa incumplida (E37, B10 con ventana), "Quitar" en Asignación, "Listas por ruta" **actualizada en vivo** al llegar un pin, al asignar la factura, al pasar el corte y la salida, y tras "Marcar como gestionada".
- **Plazo:** vencimiento miércoles 11:30; con feriado jueves; atención abierta aplaza ≤ 24 h; pin tras el cierre → B12; Marcar como gestionada (usuario con y sin `FACTURA_DELIVERY_ASIGNAR`).
- **Devoluciones:** 1.ª aceptada (ventana abierta → B11; cerrada → T2/T3), "no quiere el producto" → sin coordinación, 2.ª aceptada, rechazada (nada), 3 plantillas agotadas → "devolución sin contacto"; recepción 008 de una ASIGNADA con devolución POR REVISAR (alerta).
- **Datos:** cada dato faltante; Completar datos; 131026 → corregir celular → T1 al número nuevo.
- **Configuración:** margen 10, corte 3, corte ≥ margen (rechazo), feriado agregado/quitado (plazos recalculados).
- **Encuesta:** `nps_post_delivery` UTILITY (3 botones, comentario, segundo botón); cliente con baja de marketing → omitida (E05).
- **Operación:** interruptor apagado, reciclado del pool (el worker sigue y "Listas por ruta" resincroniza), keepalive, base equivocada (no arranca), webhook de development solo recibe su WABA.

### 17.5 Casos SQL obligatorios (Q4)

- **017:** C1–C8 (historial set-based, `@@ROWCOUNT`, autor, masivos).
- **018:** C1 INSERT de orden al pasar a DESPACHADA con `ENCOLAR_ACTIVO = 1` (y ninguna con 0); C2 DESPACHADA → PENDIENTE no crea otra; C3 masivo de 20 filas; C4 señal por cambio de estado; C5 señal + `CELULAR_ANTERIOR` por cambio de celular; C6 alta por API en PENDIENTE crea orden; C7 E. CLIENTE encola encuesta (y no con la plantilla en pausa); C8 siembra de config y de las 4 plantillas en pausa, categoría UTILITY, con parámetros (T2 sin `HEADER`) y botones; C9 PK de `SLS_WA_ORDEN_PLANTILLA` y `SLS_WA_CELULAR_DIA`; C10 trigger sin errores con `SLS_WA_*` vacías.
- **019:** reclamo con lease y `READPAST`; reserva concurrente del mismo celular-día (solo una gana); `Orden_Aplicar` con `VERSION` y su indicador "cambió en Listas"; `Listas_Ruta` solo con pin y almacén; `Marcar_Gestionada` (estado incorrecto, doble marca); `Completar_Datos` (vacío, ya tiene dato, celular inválido, **celular con `SIN_WHATSAPP`**, longitud); `Feriado_Guardar` (pasada, duplicada, edición); `Coordinacion_Consulta` (contadores cuadran); purga a 90 días.

### 17.6 Estrategia de pruebas

Funciones puras con `ahoraRD`, config y feriados como parámetros (sin reloj interno). SQL con `ROLLBACK` en development (guarda `@BD_ESPERADA` → `THROW 51299` si no coincide; el nombre real de la base no se escribe en el repo). E2E de entrantes y de SignalR solo en development. En producción solo `up` con confirmación del dueño.

## 18. Riesgos y consecuencias

**Positivas:** ninguna orden espera una acción manual mientras el bot pueda coordinarla; promesa "primera ruta disponible" anclada al pin; costo acotado (≤ 3 plantillas, ≤ 1 por celular y día, todas UTILITY); historial completo; ningún entrante se pierde; unicidad en el motor; configuración y feriados auditados; el despacho ve en vivo qué sale en cada ruta; confirmación al cliente con el tono de la marca.

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| **Promesa de B3 incumplida: el mensajero no contacta al cliente antes de llegar** | [Probable] Media | Medio (confianza del cliente, entregas fallidas) | O13 (instrucción y canal definidos antes de O3); se puede medir con las devoluciones "CLIENTE NO RESPONDE" de órdenes confirmadas |
| Operaciones no cumple la ruta asignada (riesgo aceptado) | [Probable] Media | Alto | "Listas por ruta" en vivo, E37 + alerta, B10; métrica "% en ruta asignada" |
| Corte de 0 min: pin a las 17:59 asignado a R4 que operaciones no alcanza a cargar | [Probable] Media | Medio | O8; subir el corte (< margen) |
| Picos en R1 (noche, fin de semana, feriados) | [Probable] Alta | Medio | Distribución por ruta (Q9); capacidad por ruta fuera de alcance (S8) |
| T1/T3 rechazadas en la revisión o T2 no aprobada | [Seguro] hoy T1 y T3 están PENDING y T2 sin enviar | Bloquea O3 (T2 solo degrada) | Siembra en pausa; T2 opcional en la cadencia (§7.1) |
| Variables de T2 aprobadas distintas de la siembra | Baja | Medio (132000 al enviar) | Q2 compara con `GET message_templates` antes de reanudarla; `PAUSA_ERROR` + alerta |
| Plantillas no creadas en la WABA de pruebas | [Seguro] hoy | Bloquea Q8 | O1 |
| Recategorización de una plantilla a MARKETING | Baja | Medio (costo) | `PAUSA_CATEGORIA` + alerta; decide el dueño |
| Ubicación en tiempo real sin webhook | [Especulando] Baja | Medio | B7/T2/T3 siguen la cadencia; Q2 confirma |
| site4now sin WebSockets | [Especulando] Media | Bajo | SSE o long polling automáticos; O12 y Q12 |
| site4now sin plena confianza o en pipeline clásico | [Especulando] Baja | Medio | O12 antes de B17; la pantalla sigue con "Actualizar" |
| Cloudflare corta long polling largos o almacena SSE en búfer | [Probable] Baja | Bajo | `ConnectionTimeout = 90 s`; reserva a long polling; Q12 |
| Aviso perdido entre procesos durante un reciclado | [Probable] Baja | Bajo | Recarga completa al reconectar |
| Dependencias nuevas (SignalR/OWIN) | Baja | Medio | Versión fija 2.4.3, binding redirects, CI con restauración NuGet |
| Emojis mal codificados (B3, T2) | Baja | Bajo | `NVARCHAR`, JSON UTF-8, Q1/Q2 |
| Agrupación con pasos distintos | [Probable] Media | Bajo | Paso mínimo + diferir (E38) |
| Paquete devuelto recibido por la 008 | [Probable] Media | Medio | Etiqueta `SIN_ENTREGA_CONFIRMADA`, alerta, consulta 10 de O4 |
| "Quitar" confundido con devolución | Baja | Medio | Solo cuenta `DELIVERY_DEVOLUCION` ACEPTADA nueva |
| Arranque en frío del pool a las 17:5x | Media | Bajo | Keepalive, `Despertar()`, comprobación final (§5.3) |
| Error del trigger | Baja | Alto | Solo escribe tablas nuevas; casos C1–C10; `DISABLE TRIGGER` |
| Calidad del número en amarillo/rojo | Media | Alto | Reglas de §7.2, umbral de bajas, alertas |
| `phone_number_quality_update` / `user_preferences` con otra forma | Media | Medio | Q2 antes de O3 |
| Dos bases en el mismo servidor | Baja | Alto | Guarda `DB_NAME()`; applock por base; clave del hub por sitio |
| Tarifa de RD no verificada | [Probable] | Bajo | Q2; meta de ≤ 1,6 plantillas por entrega |

**Efecto del reciclado:** las órdenes se vuelven a reclamar al vencer el lease; `ENVIANDO` sin respuesta → `INCIERTO`; las `PROGRAMADA` conservan su `PROXIMA_REVISION_UTC`; los clientes de "Listas por ruta" reconectan y recargan.

## 19. Preguntas técnicas: estado tras la rev. 8

| # | Tema | Estado |
|---|---|---|
| X1 | Facturas por API ocultas/borradas | Cerrada: /devfix 016 (O0) |
| X2 | Permisos | **Cerrada (dueño 08/12/2026):** "Completar datos" `FACTURA_DELIVERY_MODIFICAR`; "Marcar como gestionada" `FACTURA_DELIVERY_ASIGNAR`; "Listas por ruta" `_ASIGNAR` o `_CONSULTAR` |
| X3–X7 | Ruta del día, horario de disponibilidad, víspera | Obsoletas por el modelo v4.3 |
| X5 | Idioma | Cerrada: `es_DO`; Q2 verifica |
| X6 | Entrantes en development | Cerrada: override de la WABA de pruebas (O11) |
| X8 | Spec §11.1–11.3 (devolución, 008, Completar datos) | Cerrada (§1.3) |
| X9 | Ubicación en tiempo real | Parcial: diseño cerrado (B9); payload real en Q2 |
| X10 | Botón de 31 caracteres | Cerrada: aceptado por Meta (límite 40) |
| X11 | Tarifa RD | Abierta, no bloquea (Q2) |
| X12 | Refresco de "Listas por ruta" | Cerrada (dueño): SignalR 2; transporte real en O12/Q12 |
| X13 | Textos UX [PROPUESTA] | Cerrada (dueño, 08/12/2026) |
| X14 | Categoría de `nps_post_delivery` | Cerrada: UTILITY aprobada (§11.6) |
| X15 | T2 | **Cerrada en estructura (dueño):** sin encabezado, 4 variables, "la entrega de hoy"; texto final al enviarlo a Meta |
| X16 | Confirmación de ubicación | **Cerrada (dueño):** B3 propio; abierta solo la forma cuando la ruta no es de hoy (O9) |

## 20. Decisiones del dueño vigentes (registro)

- 07/12/2026: keepalive interno (sin pulso externo); facturas por API en PENDIENTE disparan el bot; dos bases; permiso de Marketing de los clientes; "Pedir ayuda" solo en interactivos; idioma `es_DO`; número de pruebas con override por WABA; encuesta con 3 botones y categoría; 90 días de retención.
- 08/12/2026 (spec v4.3): modelo base aceptado; 7 días + feriados; sin víspera; margen 5 y corte 0 configurables; 3 plantillas; ubicación = confirmación; plazo de 48 h; devolución por el proceso existente con 1 recoordinación; sin avisos al comercio en esta etapa.
- 08/12/2026 (UX rev. 5): "Listas por ruta" con **SignalR** ("Mejor SignalR que es el equivalente a un WebSockets"); textos UX aprobados; las 3 plantillas nuevas las crea el dueño en WhatsApp Manager (O1).
- 08/12/2026 (Meta): T1 y T3 creadas en producción con el botón de 31 caracteres; `nps_post_delivery` aprobada como UTILITY.
- 08/12/2026: "Marcar como gestionada" con `FACTURA_DELIVERY_ASIGNAR` ("Si me parece bien"); **texto propio de confirmación de ubicación** (B3, §10.6), con el compromiso de que el mensajero contacte al cliente antes de llegar; **T2 sin encabezado**, todo en el cuerpo con emojis, variables `customer_name`, `company_name`, `cutoff_time`, `route_time`.
- 08/12/2026: rama `feature/whatsapp-bot-coordinacion` (`268f535`) con la 016 fusionada (O0) y `development` traída (`e2324cf`).
- 08/12/2026: T2 `delivery_coordination_reminder` creada con el texto del dueño (PENDING, id 1429184472762989), sin encabezado, variables `customer_name`, `company_name`, `cutoff_time`, `route_time`.
- **08/12/2026: ADR 005 rev. 8 APROBADO ("Sí, apruebo").**
- **08/12/2026, decisiones tras O4 en producción ("Sí, acepto"), ver [[ADR 005 - Anexo O4 resultados produccion]]:**
  - D-O4-1: opción A. La encuesta también sale al pasar de ASIGNADA a RECIBIDA en ≤24 h sin devolución abierta, detrás de `ENCUESTA_EN_RECIBIDA = 0` (apagado) y `ENCUESTA_RECIBIDA_MAX_H = 24` en la siembra de la 018. RECIBIDA puede usarse como señal de cierre. A futuro, los mensajeros marcan la entrega en el celular.
  - D-O4-3: el bot ignora el bit `ESTADO` de visibilidad.
  - D-O4-4: el dueño ejecuta el script 016 de reactivación ya corregido (`7722dd9`) antes de activar el bot (O14 antes de O3).
  - D-O4-2 (respondida el 08/12/2026 con un recorrido en development, factura JS-D17684): el mensajero pulsa "Devolver" en /Delivery/Home (motivo "El cliente no responde" o "No quiere el producto", evidencia obligatoria y nota opcional). La devolución queda "Por revisar" y la factura sigue a su nombre. SLS la revisa en "Devoluciones del mensajero": si la acepta, la factura queda sin asignar; si la rechaza, sigue con el mensajero. Esto confirma el diseño: la nueva coordinación sale de la devolución aceptada.
  - **Facturas API (análisis en el anexo O4 §9):** aceptar la devolución no borra nada (FACTURA_DELIVERY pasa a PENDIENTE y FACTURA_API a 2). El estado "Devolucion" (5) solo lo pone el botón "Eliminar factura" de Facturas API, que no toca FACTURA_DELIVERY. Decisiones del dueño del 08/12/2026:
    - D-O4-5: **No.** "Eliminar factura" sigue como está; convertirlo en "Devolver al comercio" queda como sugerencia pendiente por analizar en `Pendientes.md`. El bot sí cancela la orden (CANCELADA, sin mensaje) cuando FACTURA_API pasa a 5 o se borra la fila (trigger AFTER DELETE), según el anexo §9.
    - D-O4-6: **Sí.** Si el motivo es "No quiere el producto", la orden se cierra en SIN_COORDINACION/RECHAZO_CLIENTE sin mensaje, antes del conteo de devoluciones. Un motivo desconocido cierra sin escribir. Solo se recoordina con "El cliente no responde".
    - D-O4-7: **Sí.** Una factura que el comercio reenvía hereda el cierre de la anterior (misma empresa y NFACTURA) y no se envía otra T1.
    - Con esto se aprueban los cambios del anexo §9 a la 018 (AFTER DELETE, EMPRESA_ID, DEVOLUCION_BASE_ID) y a la 019 (contexto por empresa y base, FACTURA_API_ESTADO, conjunto 12). Ninguna de las dos está aplicada todavía en ninguna base.
- **08/12/2026, D-B9-1 (dueño: "Inclúyelo ahora y guardar la relación de teléfono que tenemos y el código interno de Meta"):** la v2.5.0 incluye el envío por BSUID (identificador de usuario de Meta) y guarda la relación entre el celular de la factura y el BSUID que llega en el webhook. Diseño en [[ADR 005 - Anexo B9 ajustes 019 y agrupacion]] §BSUID.
- 08/12/2026: T1–T3 creadas también en la cuenta de prueba **Test Messaging Account (3218729708313317)**, idénticas a las de producción y en PENDING: `delivery_coordination_first` 3013900572113848, `delivery_coordination_reminder` 1624488865629672 y `delivery_coordination_last_notice` 1516406016598437. Ya existían allí route1–4.
- 08/12/2026: el dueño borró por error `nps_post_delivery` (es_DO) de la cuenta de prueba. Meta bloquea reusar el nombre en es_DO unas 4 semanas (error 2388023), así que se recreó como **`nps_post_delivery` en `es`** (id 2238107537584531, PENDING), con texto idéntico al de producción (1083205751280715, es_DO, APPROVED, que no se tocó). **Para las pruebas en development (Q4):** después de aplicar la 018, ejecutar `UPDATE dbo.SLS_WA_PLANTILLA SET IDIOMA = 'es' WHERE NOMBRE = 'nps_post_delivery';` solo en la base de development. En producción se queda en es_DO.

## 21. Retirado en la rev. 8 (no implementar)

- ~~Selección de ruta por hora de inicio con margen de 60 min (`RutasEntrega.Elegir`), `RUTAS_INICIO` 11:30/14:00/16:00/18:00, `RUTA_MARGEN_MIN`~~ → salidas 11:30/13:30/15:30/18:00, margen 5 y corte 0 (§5).
- ~~Víspera `delivery_coordination_next_day` (17:00–20:00), regla de la mañana con `route1`, `MODO_ENVIO`, `VISPERA_*`, O12 de la rev. 7~~ → sin víspera; T1 a las 08:00 del siguiente día hábil.
- ~~Plantillas `delivery_coordination_route1..4`, `FRANJA_RUTA`, `RUTA` en `SLS_WA_PLANTILLA`~~ → T1–T3 (§11).
- ~~Reprogramar, lista de rutas `SLS|R|…`, `REPROG_*`, M5/M5b/M6/M6b, E12, chip "Reprogramada", `RUTA_ORIGEN = CLIENTE`~~ → el cliente no elige ruta; botón "No estaré disponible".
- ~~Confirmación como dato aparte (E10, `CONFIRMADA_*`, M2/M2b/M2c/M3/M3c), "coordinación completa" (E28, `COORD_COMPLETA_UTC`), filtro "Falta ubicación"~~ → ubicación = confirmación (E11), E30 ruta asignada.
- ~~B3b y B3c como mensajes separados~~ → B3 único del dueño con `{ruta_hora}` (§10.6).
- ~~`SLS_FACTURA_ENTREGA_DATOS`, `Ruta_Facturas`, `sp_SLS_WA_Ruta_Guardar`, `sp_SLS_WA_Ruta_Facturas`~~ → ruta en `SLS_WA_ORDEN`; `Orden_Estados`.
- ~~Caducidad de 48 h en cola (`CADUCIDAD_COLA_H`, `CADUCO_EN_COLA`), `ELEGIBLE_DESDE_UTC`, `PROGRAMADO_PARA_UTC`, `ESPERA_DATOS` en la cola~~ → plazo de la orden desde T1 aceptada.
- ~~`VENTANA_FIN` editable, `DIAS_ENVIO`, `DIAS_HABILES_ENTREGA`, `DIAS_OPCIONES`~~ → fin derivado, 7 días, feriados.
- ~~"Sin recordatorios proactivos"~~ → T2/T3 y avisos libres limitados (§7).
- ~~1 primer contacto por factura (PK `CODIGO_ID, TIPO` en la cola)~~ → 1 envío exitoso por paso y orden + 1 plantilla por celular y día.
- ~~Refresco automático de "Listas por ruta" cada 60 s~~ → SignalR 2 (§13.12).
- ~~"Sin librerías nuevas" sin excepción~~ → excepción autorizada: SignalR 2.4.3 + OWIN (§3).
- ~~Límite de 25 caracteres del botón de plantilla y alternativa "Enviar ubicación"~~ → aceptado con 31 (límite 40) (§11.3).
- ~~`nps_post_delivery` como MARKETING (costo de Marketing, 131049/131066 y 131050 como casos esperados)~~ → UTILITY (§11.6).
- ~~T2 con encabezado `customer_name`, `delivery_day` en el cuerpo y cuerpo terminado en `{{route_time}}.`~~ → sin encabezado, 4 variables, "la entrega de hoy" (§11.1, §17.2).

## 22. Cambios rev. 8

1. **Modelo v4.3** con la máquina de estados de la **orden del bot** (`SLS_WA_ORDEN`, 14 estados) separada de la factura (§6).
2. **Calendario puro:** salidas configurables, 7 días, feriados; T1 hasta 5 min antes de la salida; corte 0; ventana 08:00–17:55 derivada; comprobación final antes del HTTP (§5).
3. **Plazo** de 48 h desde el primer contacto aceptado, pausa en feriados, redondeo al corte, aplazamiento por ayuda, extensión por devolución (§5.4, §6.4).
4. **Cadencia T1–T3** y antispam en el motor, agrupación por celular y B13 (§7).
5. **Ubicación = confirmación**, `location_request_message`, `unsupported`/tiempo real → B9 (§10.5).
6. **Plantillas** T1–T3 con parámetros con nombre y botones por índice, sembradas en pausa; legados → solicitud de ubicación (§11); datos para WhatsApp Manager (§17.2).
7. **Devolución:** hallazgos con cita y diseño de 1 recoordinación, rechazo y 2.ª devolución (§1.3, §6.3).
8. **Pantallas y contratos nuevos:** `Listas_Ruta`, `Listas_Ruta_Token`, `Orden_Marcar_Gestionada`, `Feriados`/`Feriado_Guardar`/`Feriado_Quitar`, `Orden_Estados`, `Alertas_Bot`; `Configuracion` nueva; `Factura_Completar_Datos` corrige el celular sin WhatsApp (§13).
9. **Migraciones 017–019** redefinidas (§14).
10. **"Listas por ruta" en tiempo real con SignalR 2.4.3 (OWIN)** por decisión del dueño (§3, §13.12; tareas B17, F8, Q12).
11. **Textos UX aprobados** por el dueño (§10.6).
12. **Plan** con tareas B1–B17, F1–F11, Q1–Q12 y O0–O13 (§17).
13. **Datos verificados en Meta (08/12/2026):**
    - botón de 31 caracteres aceptado (límite 40), y el 25 de la documentación marcado como desactualizado (§11.3);
    - estado de O1 en producción: T1 y T3 PENDING (§11.5);
    - `nps_post_delivery` es UTILITY, con su efecto en costo, en 131049/131066/131050 y en la baja de marketing (§11.6, §8.2, §8.4);
    - estado real de `route1..4` y `next_day` (§11.2).
14. **Decisiones del dueño (08/12/2026):**
    - "Marcar como gestionada" queda con `FACTURA_DELIVERY_ASIGNAR`;
    - **B3 con el texto del dueño** sustituye a B3/B3b/B3c: la variable es `{ruta_hora}` y lleva el día cuando no es hoy; B4 se mantiene;
    - **compromiso operativo** de que el mensajero contacte al cliente antes de llegar (O13, riesgo nuevo);
    - **T2 sin encabezado**, con las variables `customer_name`, `company_name`, `cutoff_time` y `route_time` y "la entrega de hoy"; queda pendiente de enviar a Meta (§11.1, §11.5, §17.2).

## 23. Pendiente del dueño

1. **O0:** autorizar commit e integración del /devfix 016.
2. **O1:** enviar T2 a Meta con su nueva estructura (cuerpo que no termine en variable); crear las 3 en la WABA de pruebas; avisar cuando T1–T3 estén APPROVED.
3. **O13:** acordar con operaciones que el mensajero contacte al cliente antes de llegar (lo promete B3).
4. **O4:** ejecutar las consultas de §17.3 (solo lectura) en producción y development.
5. **O12:** confirmar con site4now WebSockets (IIS 8+), pipeline integrado y plena confianza; cargar `SignalR_ListasTokenKey` por sitio.
6. **O8:** confirmar con operaciones el corte de 0 min.
7. **O11:** override del webhook de la WABA de pruebas y `_secrets` de development.
8. Confirmar: B3 cuando la ruta no es de hoy ("…en la ruta del miércoles 16/12 a las 11:30 AM"), la omisión de la encuesta a quien tenga baja de marketing (§8.2) y los dos [PROPUESTA ARCH] de §10.3 (respuesta a pin y a "No disponible" con la orden en ruta).
9. **Aprobar expresamente este ADR (rev. 8).**

---
ADR 005 **APROBADO** 08/12/2026 (revisión 8: modelo v4.3 con orden del bot, rutas por salida, T1-T3, ubicación = confirmación con texto del dueño, plazo de 48 h, recoordinación tras devolución, "Listas por ruta" con SignalR 2 y estado real de plantillas en Meta).
