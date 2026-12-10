---
tipo: adr
proyecto: Smart Logic Solutions
feature: formas-de-pago-y-comprobantes
estado: aprobado
fecha: 2026-12-09
tags: [smart-logic-solutions, adr]
---

# ADR 007 - Formas de pago y comprobantes

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] (APROBADA 09/12/2026, P1-P10) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] (§8.4, §8.5, §9.8, §10.3, §13) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 006 - Configuracion del bot en Opciones|ADR 006]] (página Opciones > Bot WhatsApp; se diseña encima de su rama, PR #48)

Código leído del árbol de trabajo (rama `fix/bot-entrada-telefonos-permitidos` = development v2.5.1) y del worktree `config-bot-opciones`; no se pudo ejecutar `git show origin/development` (sin shell). [Probable] No hay diferencias en las áreas tocadas.

## 1. Contexto
Cubre HU-01 a HU-10 y las tareas A1-A3 de la spec. Paso 0: `Aprendizajes/Hipotesis-Validadas.md` solo contiene HV-FE-001 (primitivas nativas en la UI): se aplica en §3. Ningún patrón invalidado coincide.

Estado verificado:
- [Seguro] El bot solo coordina **entregas a domicilio**: `SLS_WA_ORDEN.CODIGO_ID` = `FACTURA_DELIVERY.CODIGO_ID` (`sp_SLS_WA_Orden_Contexto`, 019:855). Envío Nacional (`FACTURA_ENVIOS`) no tiene orden del bot: la regla de pago no le aplica.
- [Seguro] El webhook solo guarda en la bandeja `SLS_WA_ENTRANTE` (JSON crudo, `WAMID UNIQUE`) y despierta al worker; `ProcesadorEntrada` corre en el tick (`BotDespachador`, paso 1, solo si `WhatsApp_Bot_Activo`). La comprobación de teléfonos permitidos ocurre después de registrar el mensaje y antes de decidir (`ProcesadorEntrada.cs:274`).
- [Seguro] `MaquinaBot.AplicarPin` elige B3, B4 o B12; `FiltrarVentana` anula la respuesta con la ventana cerrada. Una imagen o documento cae hoy en la fila 14 (E13 + B1).
- [Seguro] `MetaMessage` no tiene `image` ni `document`, pero la bandeja conserva el JSON completo.
- [Seguro] `SLS_WA_CONFIG_HIST.VALOR_ANTERIOR/VALOR_NUEVO` son `NVARCHAR(500)`: no caben textos de 750 a 4.096 caracteres.
- [Seguro] El despliegue (`backend-iis-deploy.yml`, msdeploy `-verb:sync`) borra todo lo que no esté en el paquete, salvo `_secrets`, `.well-known`, `connections.config` y `machineKey.secrets.config`. Una carpeta dentro del sitio se perdería.
- [Seguro] Última migración: 021. La siguiente es **022**. La rama de ADR 006 no añade migraciones.

### 1.1 A1: estado de pago (resultado)
| Campo | Dónde | Significado real | ¿Sirve? |
|---|---|---|---|
| `ESTADO_PAGO` (`EMITIDA`/`PAGADA`) | Solo en `FACTURAS` | Factura **de SLS a la empresa** (tarifas/liquidación); la calcula `CalculoAnticipo.EstadoPagoFactura` | No |
| `PAGO_EMPRESAS` (bit) | `FACTURA_DELIVERY`, `FACTURA_ENVIOS` | La empresa pagó a SLS esa factura (`sp_Factura_Insertar` lo enciende con `PAGADA`) | No |
| `PAGO` (decimal) | `FACTURA_API` (obligatorio) → `FACTURA_DELIVERY.PAGO` | Lo que el cliente final **ya pagó** a la empresa ("PAGO WEB" en Delivery) | **Sí** |

- [Seguro] Alta por API: `sp_Api_Factura_Registrar` guarda `PAGO`; `sp_Api_Factura_Actualizar_Estado` (estado 2, `TIPO_FACTURA = 2`) lo copia a `FACTURA_DELIVERY.PAGO`. Con `TIPO_FACTURA = 1` (Envío Nacional) no se copia.
- [Seguro] Alta manual: `sp_Factura_Delivery_Guardar` recibe `@PAGO` del formulario.
- [Seguro] La liquidación ya usa la regla `FD.TOTAL <= FD.PAGO → 'PAGADA'`, si no `'RECOLECTAR'` (`sp_Entrega_Domicilio_Liquidacion_Resumida_Lista`, `sp_Entrega_Liquidacion_Lista_Imprimir`).
- **Regla del bot (misma que la liquidación):** `FACTURA_PAGADA = TOTAL IS NOT NULL AND PAGO IS NOT NULL AND TOTAL <= PAGO`. Con `PAGO` nulo o un pago parcial, la factura cuenta como no pagada y **se envía** (fallback de HU-02). En un grupo se envía si al menos 1 orden no está pagada.
- [Probable] El "campo candidato" del dueño (`ESTADO_PAGO = PAGADA`) es la factura fiscal de SLS a la empresa y no la del cliente. Se pide confirmación (D1).

## 2. Decisión

### 2.1 Flujo
```mermaid
sequenceDiagram
    participant M as Meta
    participant W as Webhook
    participant K as Worker (tick)
    participant DB as SQL Server
    participant FS as Carpeta comprobantes
    M->>W: messages (location / image / document)
    W->>DB: sp_SLS_WA_Entrante_Registrar (200 inmediato)
    K->>DB: Reclamar bandeja
    K->>K: ProcesadorEntrada + MaquinaBot (permitidos, baja, ventana)
    alt pin válido con B3/B4
        K->>M: B3 o B4 (respuesta actual)
        K->>DB: sp_SLS_WA_PagoInfo_Reservar (grupo, atómico)
        K->>M: B14 formas de pago (texto libre)
        K->>DB: PagoInfo_Resultado + E42 / E43
    else imagen o PDF con pago informado
        K->>DB: sp_SLS_WA_Comprobante_Registrar (WAMID único, PENDIENTE)
        Note over K: Paso COMPROBANTES del mismo tick
        K->>M: GET /{media-id}?appsecret_proof (Bearer)
        K->>M: GET url (Bearer, host en lista blanca, máx. límite)
        K->>FS: .part → move a aaaa/mm/guid.ext
        K->>DB: Comprobante_Resultado GUARDADO + E44 por factura
        K->>M: B15 acuse (máx. 1 cada 30 min)
    end
```

### 2.2 Mensaje de formas de pago (A4)
1. **Disparo (puro):** `AplicarPin` llena `DecisionBot.PagoInfo = { Candidatas[], Pagadas[] }` solo si la respuesta elegida es B3 o B4. Candidatas: órdenes del grupo que pasaron por las ramas "lista", "en almacén" o "fuera del almacén". Excluidas: `SIN_COORDINACION`, `PAUSA_AYUDA` y `EN_RUTA`. Un botón, un texto, un pin fuera de rango o `unsupported` no lo llenan (P4).
2. **Orden:** `ProcesadorEntrada` llama a `ProcesadorPagoInfo.TrasConfirmacionAsync` **después** de `ResponderAsync`. El `await` garantiza que B14 sale después de la respuesta de Meta a B3/B4, y sale aunque B3/B4 haya fallado.
3. **Compuertas, en orden:**
   - bot activo: el paso de bandeja ya lo exige;
   - teléfono permitido y baja `TODO`: ya filtrados antes de decidir;
   - `PAGO_MENSAJE_ACTIVO = 1`; si no, E43 `DESACTIVADO`, una vez por orden;
   - descartar las órdenes pagadas (E43 `FACTURA_PAGADA` a cada una);
   - ventana de 24 h abierta; si no, E43 `FUERA_DE_VENTANA` y estado `FUERA_VENTANA`;
   - reserva atómica.
4. **Idempotencia:** tabla `SLS_WA_PAGO_INFO` (PK `CODIGO_ID`). `sp_SLS_WA_PagoInfo_Reservar` (`UPDLOCK, HOLDLOCK`) reserva con un `GRUPO_ID` nuevo las candidatas que no tienen fila o que la tienen en `FALLIDO`/`FUERA_VENTANA` [PROPUESTA ARCH, D4]. Si no reserva ninguna, se envían 0 mensajes. `ENVIADO` e `INCIERTO` nunca se vuelven a reservar: eso cubre la ubicación repetida, la recoordinación tras devolución y los reintentos de Meta por wamid. El worker ya es serie (`sp_getapplock`), así que 2 pines casi simultáneos se reservan una sola vez. Una orden B de otro grupo tiene su propia fila (P9).
5. **Envío:** `RespuestaBot { Codigo = "B14", Tipo = TEXTO }` por `IEnviadorLibre`, con el texto efectivo (columna o, si es nula, la constante `TextosBot.FormasDePagoPorDefecto`) y CRLF normalizado a LF. No toca `PROACTIVOS_USADOS` ni `PLANTILLAS_USADAS`. No lleva monto.
6. **Resultado** (`ClasificadorErroresMeta`, §8.4 de ADR 005). `ResultadoEnvioLibre` añade `StatusHttp`, `RedAntesDeEnviar` y `TimeoutDespuesDeEnviar`; los consumidores actuales no cambian.
   - Aceptado → `ENVIADO`, mensaje con `CodigoBot = B14` + `SLS_WA_MENSAJE_FACTURA` del grupo y E42 por factura (`MENSAJE_ID`).
   - `TEMPORAL` → `REINTENTO` con `PROXIMO_INTENTO_UTC = +REINTENTO_MIN` (5).
   - `INCIERTO` → `INCIERTO` + E43.
   - Ventana, definitivo o sin destino → `FALLIDO` + E43.
   - Ninguno cambia la orden ni su ruta (HU-05).
7. **Reintento:** nuevo paso `PAGO_INFO` del tick, dentro de `if (_opciones.Activo)` y después de la bandeja. `sp_SLS_WA_PagoInfo_Reclamar` (lease 120 s; `ENVIANDO` vencido → `INCIERTO`) y `sp_SLS_WA_PagoInfo_Contexto(@GrupoId)` vuelven a comprobar: orden activa y no en pausa ni sin coordinación, baja, interruptor, ventana (máximo `ULTIMO_ENTRANTE_UTC` del grupo < 24 h) y teléfono permitido. 1 solo reintento; un segundo fallo es final.

### 2.3 Comprobantes (A2, A3)
1. **Entrada:** `MetaMessage` añade `Image` y `Document` (`id`, `mime_type`, `sha256`, `filename`, `caption`). `TiposMensaje` añade `image` y `document`.
2. **Decisión (pura, `MaquinaBot`, antes de las filas 5b/6b):**
   - tipo `image`/`document`, mime declarado en {`image/jpeg`, `image/png`, `image/webp`, `application/pdf`} y al menos 1 orden activa (no `ENTREGADA` ni `CANCELADA`) con `PAGO_INFO_ESTADO = ENVIADO` → `d.Comprobante = { mediaId, mime, sha256Meta, tipo, codigoIds (activas informadas), acuse = alguna informada en estado normal }`. **Sin respuesta**: se suprime B1 y no se marca `ULTIMO_MENU_UTC`.
   - Mismo caso con otro tipo o mime (audio, video, sticker, .docx, .zip) → E45 `NO_ADMITIDO {tipo, mime}` + fila 14 actual (B1).
   - Sin pago informado → fila 14 actual, sin guardar.
   - Con la orden en `PAUSA_AYUDA` o `SIN_COORDINACION` el comprobante se guarda y no hay acuse (D5).
3. **Registro:** `sp_SLS_WA_Comprobante_Registrar` (idempotente por `WAMID UNIQUE`; devuelve el `ID` existente) + filas en `SLS_WA_COMPROBANTE_FACTURA`. Estado `PENDIENTE`. `Despertar()`. Los teléfonos no permitidos nunca llegan aquí (HU-04).
4. **Descarga:** nuevo paso `COMPROBANTES` del tick, después de `PAGO_INFO`. Lease 120 s, lote 5. Clases `ProcesadorComprobantes` + `IDescargadorMedia` (implementa `DescargadorMediaMeta` sobre el `HttpClient` del servicio):
   - a) `GET https://graph.facebook.com/{ver}/{media-id}?appsecret_proof={hmac}` con `Authorization: Bearer` (token en cabecera, nunca en la URL) → `{url, mime_type, sha256, file_size}`. Si `file_size` supera el límite: `RECHAZADO` + E45 `DEMASIADO_GRANDE`, sin acuse.
   - b) La `url` debe ser `https` y su host debe estar en la lista blanca (`*.fbsbx.com`, `*.facebook.com`, `*.whatsapp.net`). Se pide con `Bearer`, redirecciones manuales (máx. 3, misma lista) y timeout de 60 s. Se lee en flujo y se corta al pasar de `COMPROBANTE_MAX_MB` (no se confía en `Content-Length`). La URL caduca: cada reintento repite el paso a.
   - c) **Tipo real** (`TipoArchivoReal`, puro) por bytes mágicos: JPEG `FF D8 FF`, PNG `89 50 4E 47 0D 0A 1A 0A`, WEBP `RIFF....WEBP`, PDF `%PDF-`. Fuera de la lista → `RECHAZADO` + E45 `NO_ADMITIDO`. Si el tipo real difiere del declarado pero está permitido, se guarda con el real y `mimeDeclarado` queda en el evento.
   - d) SHA-256 calculado. Si Meta envió `sha256` y no coincide → `TEMPORAL`.
   - e) Escritura (`IAlmacenComprobantes`): `{raiz}/{aaaa}/{mm}/{guid32hex}.{ext}`. La extensión sale del tipo real, nunca del nombre del cliente. Se escribe a `.part` con `FileMode.CreateNew` y después se hace `File.Move`. `RUTA_RELATIVA` cumple `^\d{4}/\d{2}/[0-9a-f]{32}\.(jpg|png|webp|pdf)$` y `Path.GetFullPath` debe quedar bajo la raíz.
   - f) `sp_SLS_WA_Comprobante_Resultado` (`GUARDADO`, ruta, mime, tamaño, sha256). En la misma transacción inserta E44 por factura enlazada (clave `comp:{id}:{codigoId}:E44`). Aviso `CAMBIO_MARCA` al hub.
   - g) Acuse B15: si `acuse = true`, `sp_SLS_WA_Comprobante_Acuse_Reservar` marca de forma atómica `ULTIMO_ACUSE_UTC` en `SLS_WA_PAGO_INFO` de las facturas, salvo que haya uno de hace menos de 30 min. Además exige ventana abierta. El envío se registra como hoy (E08/E06) y no se reintenta.
5. **Fallos (A3):**
   - `TEMPORAL` (5xx, 429, red, timeout, hash distinto, E/S): reintentos a 1, 5 y 15 min (`INTENTOS` 1..3) y luego `FALLIDO` + E45 `NO_DESCARGADO`. Si el fallo es de carpeta, el motivo es `NO_GUARDADO`.
   - Media no disponible (404, código 131052 o id inválido 100) → `FALLIDO` sin reintento.
   - Carpeta no configurada, dentro del sitio o sin permiso de escritura → misma política, motivo `NO_GUARDADO`, más alerta `COMPROBANTE_NO_GUARDADO` (`sp_SLS_WA_Alertas`) y un campo `comprobantes` en el endpoint de salud (`OK`, `NO_CONFIGURADA`, `DENTRO_DEL_SITIO`, `SIN_PERMISO`), comprobado al arrancar con un archivo de prueba.
   - Ningún fallo envía acuse ni pone marca. Es independiente de la bandeja §8.5: el mensaje entrante ya quedó `PROCESADO`.
6. **Carpeta (HU-08):** clave `WhatsApp_Comprobantes_Ruta` en `_secrets` (ruta absoluta del servidor). En `Web.config` va con valor vacío y comentario. Valores por sitio: `<raiz-cuenta>/sls-comprobantes/produccion` y `<raiz-cuenta>/sls-comprobantes/desarrollo` (carpetas distintas, **fuera** de la carpeta de cada sitio). Permisos: la identidad del App Pool de cada sitio tiene Modificar solo sobre su carpeta, sin listado web. [Especulando] En site4now el panel permite dar ese permiso fuera de `wwwroot`; si no lo permite, decide el dueño (D2). Sin purga (R1): `sp_SLS_WA_Purga` no toca las tablas nuevas.

### 2.4 Configuración del texto (HU-09, sobre ADR 006)
- `SLS_WA_CONFIG` añade:
  - `PAGO_MENSAJE_ACTIVO BIT` (1, D3);
  - `PAGO_MENSAJE_TEXTO NVARCHAR(MAX)` (siembra 3.1 literal);
  - `COMPROBANTE_ACUSE_TEXTO NVARCHAR(MAX)` (siembra 3.3);
  - `COMPROBANTE_MAX_MB TINYINT` (10, rango 1-25).

  Los textos llevan `CHECK LEN <= 4096`. La siembra va en N'' dentro de un archivo UTF-8 con BOM (el migrador lee UTF-8: `MigradorSql.cs:94`).
- `SLS_WA_CONFIG_HIST.VALOR_ANTERIOR/VALOR_NUEVO` → `NVARCHAR(MAX)`. `sp_SLS_WA_Config_Guardar` acepta los 4 campos opcionales (NULL = sin cambio) y escribe historial por campo (`PAGO_MENSAJE_ACTIVO`, `PAGO_MENSAJE_TEXTO`, `COMPROBANTE_ACUSE_TEXTO`, `COMPROBANTE_MAX_MB`).
- Un solo GUARDAR y una sola `VERSION` (patrón actual de la página).

## 3. Decisión de stack visual y UI
Sin dependencias nuevas (no se autoriza ningún paquete): Bootstrap 5, SweetAlert y Font Awesome ya instalados (`fa-money-check-dollar`, `fa-receipt`, `fa-file-pdf`, `fa-image`). Sin gráficos ni Bento Grid.

Siguiendo HV-FE-001, se usan primitivas nativas:
- `<details>/<summary>` para los valores largos del historial;
- `<textarea>` con contador `n / 4.096` en `aria-live="polite"` y `aria-describedby`;
- enlace `<a target="_blank" rel="noopener">` para el comprobante, sin visor JS.

Página `Configuracion_Bot`: nueva sección "Mensajes de pago" (interruptor, 2 textareas, límite en MB). Traza: eventos E42-E45 y enlace "Ver comprobante". Consulta: chip adicional "Comprobante recibido". WCAG 2.1 AA: foco visible y objetivos de 44 px (reglas existentes de `#waCfgPagina`); el estado de los eventos se transmite con texto, no solo con color.

## 4. Alternativas descartadas
- **Comprobante en la base (`VARBINARY`/FILESTREAM):** el dueño lo prohíbe y aumenta las copias de la base. Descartada.
- **Carpeta dentro del sitio (`Uploads/`):** msdeploy `-verb:sync` la borra en cada despliegue y IIS la serviría por URL directa. Descartada (solo queda como contingencia D2, en `App_Data` y con regla `skip`).
- **Descargar en el webhook:** retrasa el 200 a Meta (reintentos y duplicados). Descartada.
- **Descargar dentro de `ProcesadorEntrada`:** un fallo relanzaría el mensaje completo por la política de la bandeja (hasta 5 veces) y repetiría respuestas. Se usa una cola propia con 1/5/15. Descartada.
- **Usar `ESTADO_PAGO` o `PAGO_EMPRESAS`:** miden el pago de la empresa a SLS, no el del cliente (§1.1). Descartada.
- **Reutilizar `SLS_WA_ENVIO_PROGRAMADO`:** PK `(CODIGO_ID, TIPO)`, reservada a ENCUESTA, sin grupo y escrita por el trigger. Descartada en favor de `SLS_WA_PAGO_INFO`.
- **Nombre por wamid o por sha256:** el wamid expone datos de Meta y el sha256 hace colisionar los reenvíos del mismo archivo. Se usa un GUID aleatorio. Descartada.
- **Acción nueva en `AccionPanelBot`:** obliga a tocar la prueba que recorre el enum (`BotWebhookPanelTests.cs:363`). Se reutiliza `AccionPanelBot.Traza` (mismo permiso que la spec). Descartada.

## 5. Contratos

### 5.1 Endpoints
| Método | Ruta | Permiso | Request | Respuesta | Errores |
|---|---|---|---|---|---|
| GET | `/WhatsAppBot/Comprobante` | `Autorizado(Traza)`: Interno + `FACTURA_DELIVERY_CONSULTAR` | `id` (long > 0) | 200 binario; `Content-Type` = mime guardado; `Content-Disposition: inline; filename="comprobante-{NFACTURA saneada}-{id}.{ext}"`; `X-Content-Type-Options: nosniff`; `Cache-Control: private, no-store` | 302 sin sesión · 403 sin permiso, Cliente o Delivery (cuerpo vacío, 0 lecturas de disco) · 404 inexistente, no `GUARDADO` o archivo faltante (ERROR en log) · 500 `INTEGRIDAD` si el SHA-256 del archivo no coincide con la ficha |
| GET | `Configuracion` (existente) | Administrador | — | añade `pagos` (esquema abajo) | sin cambios |
| POST | `Configuracion_Guardar` (existente) | Administrador + antiforgery | `ConfigPeticion` + `pagoMensajeActivo?`, `pagoMensajeTexto?`, `comprobanteAcuseTexto?`, `comprobanteMaxMb?` | `{ success, version }` | `VALIDACION` (campo y mensaje: "El texto no puede estar vacío", "Máximo 4.096 caracteres (tiene N)", "Indique de 1 a 25 MB"), `CONCURRENCIA` 51202 |
| GET | `Traza` (existente) | sin cambios | — | `eventos[]` añade `mensaje: { entregado, leido } \| null` (join a `SLS_WhatsApp_Mensajes.EntregadoUtc/LeidoUtc` por `MENSAJE_ID`) | sin cambios |
| GET | `Coordinacion_Consulta` (existente) | sin cambios | — | `data[]` añade `comprobante: { recibido: bool, cantidad: int, ultimo: date-time \| null }` | sin cambios |

```json
{ "pagos": { "type": "object", "required": ["mensajeActivo","mensajeTexto","acuseTexto","maxMb"], "properties": {
    "mensajeActivo": { "type": "boolean" },
    "mensajeTexto": { "type": "string", "minLength": 1, "maxLength": 4096 },
    "acuseTexto":   { "type": "string", "minLength": 1, "maxLength": 4096 },
    "maxMb":        { "type": "integer", "minimum": 1, "maximum": 25 } } } }
```

Validación del servidor (`ValidadorConfigBot`): los textos no pueden estar vacíos ni tener solo espacios. Se normaliza CRLF a LF y se rechazan caracteres de control salvo `\n` y `\t`. `Length <= 4096` en unidades UTF-16 (más estricto que Meta con emojis). Las alertas añaden el tipo `COMPROBANTE_NO_GUARDADO`.

### 5.2 Eventos (`SLS_WA_EVENTO.TIPO`, catálogo §9.8)
| Código | Título en la traza | `datos` |
|---|---|---|
| E42 | Formas de pago enviadas | `{ codigo: "B14", grupo: [codigoId] }` + `MENSAJE_ID` (sin texto ni cuentas) |
| E43 | Formas de pago omitidas / no enviadas | `{ motivo: FACTURA_PAGADA\|DESACTIVADO\|FUERA_DE_VENTANA\|INCIERTO\|DEFINITIVO\|TEMPORAL_AGOTADO\|SIN_DESTINO, codigo?: int }` |
| E44 | Comprobante de pago recibido · Ver comprobante | `{ comprobanteId, mime, tamano, tipoMensaje, mimeDeclarado? }` |
| E45 | Comprobante: archivo no admitido / demasiado grande / no se pudo descargar / no se pudo guardar | `{ motivo: NO_ADMITIDO\|DEMASIADO_GRANDE\|NO_DESCARGADO\|NO_GUARDADO, tipo?, mime?, tamano?, limite?, detalle? (saneado, ≤ 200) }` |

`WA_Traza` arma el enlace solo con `API_URLS.whatsapp_bot.comprobante + "?id=" + encodeURIComponent(entero)` (nueva ruta en `_ConfiguracionRutas.cshtml`). `WA_Chips.comprobante(fila)` devuelve un chip aparte (`fa-receipt`, familia cian, "Comprobante recibido", title con la fecha y la cantidad) que no compite con la regla de "como mucho 1 marca".

### 5.3 Migración `022_whatsapp_pago_comprobantes` (up/down, repetible, compuerta 51200 si falta la 019)
```sql
-- Ilustrativo (contrato, no implementación)
CREATE TABLE dbo.SLS_WA_PAGO_INFO (CODIGO_ID INT NOT NULL PRIMARY KEY, GRUPO_ID UNIQUEIDENTIFIER NOT NULL, LIDER_CODIGO_ID INT NOT NULL,
  WAMID_ORIGEN VARCHAR(150) NOT NULL, ESTADO VARCHAR(12) NOT NULL /* RESERVADO|ENVIANDO|REINTENTO|ENVIADO|FALLIDO|INCIERTO|FUERA_VENTANA */,
  INTENTOS TINYINT NOT NULL DEFAULT 0, PROXIMO_INTENTO_UTC DATETIME2(3) NULL, LEASE_HASTA_UTC DATETIME2(3) NULL, INSTANCIA VARCHAR(60) NULL,
  RESERVADO_UTC DATETIME2(3) NOT NULL, ENVIADO_UTC DATETIME2(3) NULL, MENSAJE_ID BIGINT NULL, ULTIMO_ACUSE_UTC DATETIME2(3) NULL,
  ERROR_CODIGO INT NULL, ERROR_TEXTO NVARCHAR(300) NULL);            -- IX (ESTADO, PROXIMO_INTENTO_UTC), IX (GRUPO_ID)
CREATE TABLE dbo.SLS_WA_COMPROBANTE (ID BIGINT IDENTITY PRIMARY KEY, WAMID VARCHAR(150) NOT NULL UNIQUE, MENSAJE_ID BIGINT NULL,
  MEDIA_ID VARCHAR(100) NOT NULL, TIPO_MENSAJE VARCHAR(10) NOT NULL, MIME_DECLARADO VARCHAR(100) NULL, SHA256_META VARCHAR(100) NULL,
  TELEFONO_E164 VARCHAR(20) NULL, BSUID VARCHAR(150) NULL, ACUSE BIT NOT NULL,
  ESTADO VARCHAR(12) NOT NULL /* PENDIENTE|DESCARGANDO|REINTENTO|GUARDADO|RECHAZADO|FALLIDO, CHECK */, INTENTOS TINYINT NOT NULL DEFAULT 0,
  PROXIMO_INTENTO_UTC DATETIME2(3) NOT NULL, LEASE_HASTA_UTC DATETIME2(3) NULL, INSTANCIA VARCHAR(60) NULL,
  RECIBIDO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(), GUARDADO_UTC DATETIME2(3) NULL,
  RUTA_RELATIVA VARCHAR(60) NULL, MIME VARCHAR(50) NULL, TAMANO_BYTES INT NULL, SHA256 BINARY(32) NULL,
  MOTIVO VARCHAR(20) NULL, ERROR_TEXTO NVARCHAR(300) NULL);          -- UX filtrado RUTA_RELATIVA, IX (ESTADO, PROXIMO_INTENTO_UTC)
CREATE TABLE dbo.SLS_WA_COMPROBANTE_FACTURA (COMPROBANTE_ID BIGINT NOT NULL REFERENCES dbo.SLS_WA_COMPROBANTE(ID), CODIGO_ID INT NOT NULL,
  PRIMARY KEY (COMPROBANTE_ID, CODIGO_ID));                          -- IX (CODIGO_ID)
```
- SP nuevos: `sp_SLS_WA_PagoInfo_Reservar | _Resultado | _Reclamar | _Contexto`, `sp_SLS_WA_Comprobante_Registrar | _Reclamar | _Resultado | _Obtener | _Acuse_Reservar`.
- `CREATE OR ALTER` de: `sp_SLS_WA_Config_Obtener`, `sp_SLS_WA_Config_Guardar`, `sp_SLS_WA_Orden_Contexto` (conjunto 1: `FACTURA_TOTAL`, `FACTURA_PAGO`, `FACTURA_PAGADA`, `PAGO_INFO_ESTADO`, añadidos al final de las columnas), `sp_SLS_WA_Traza`, `sp_SLS_WA_Coordinacion_Consulta` (`COMPROBANTE_RECIBIDO`, `COMPROBANTE_CANTIDAD`, `COMPROBANTE_ULTIMO_UTC`) y `sp_SLS_WA_Alertas`.
- **Down:** restaura los cuerpos de la 019, borra las tablas y SP nuevos y las columnas (con sus `DEFAULT`/`CHECK`), y devuelve `CONFIG_HIST` a `NVARCHAR(500)` con la compuerta 51291 si existe algún valor de más de 500 caracteres (hay que exportarlo antes). La 022 no se edita una vez aplicada.

## 6. Seguridad
- **Autenticación/autorización:** `[ValidarSesion]` + `Autorizado(AccionPanelBot.Traza)` en el servidor. Las acciones de configuración siguen siendo solo de administrador (ADR 006). El enlace en la traza no da acceso por sí mismo.
- **Path traversal:** la búsqueda es solo por `id`. La ruta sale de la base, se valida con la regex de §2.3.e y con el prefijo de `GetFullPath`. Ningún dato del cliente (`filename`, `caption`) forma parte de la ruta.
- **Contenido:** lista blanca por bytes mágicos, tamaño cortado en flujo, mime fijo + `nosniff`, `no-store`. [Probable] El visor PDF del navegador está aislado; un PDF malicioso sigue siendo un riesgo residual (sin antivirus en el hosting).
- **SSRF:** se descarga solo de hosts de Meta por `https` (lista blanca y redirecciones verificadas).
- **Secretos:** token en `Authorization` y `appsecret_proof` (HMAC del token con `WhatsApp_AppSecret`) en la llamada Graph. Se reutiliza el saneador de logs de `WhatsAppClientService` (`appsecret_proof`, `Bearer`). La ruta de la carpeta vive en `_secrets`. Nada nuevo en el código ni en el vault.
- **Datos:** la traza no copia el texto ni las cuentas (HU-05). E45 sanea los motivos. Comprobantes solo para Internos. Cada lectura queda en el log con el usuario y el id.
- **Gobernanza:** los mensajes libres dentro de la ventana no tienen costo. La creación de carpetas y los permisos del App Pool en el hosting los hace el dueño (acción manual).

## 7. Plan de implementación
**DB (backend-dev)**
1. `mssql_database/migrations/022_whatsapp_pago_comprobantes.up.sql` / `.down.sql` (§5.3; UTF-8 con BOM; siembra literal 3.1/3.3) y `mssql_database/tests/022_whatsapp_pago_comprobantes_casos.sql`.

**backend-dev**

2. `CapaEntidad`:
   - `MetaMessage.Image/Document` (`MetaMedia`);
   - `BotConfig` y `ConfigPeticion` (4 campos);
   - `BotOrden` (`FacturaPagada`, `PagoInfoEstado`);
   - DTO de `PagoInfo` y `Comprobante`.
3. `CapaDatos/CD_WhatsAppBot`: métodos de los SP nuevos y alterados.
4. `CapaNegocio/WhatsAppBot`:
   - `InterpreteEntrada` y `MensajeEntrante` (media);
   - `MaquinaBot` (`PagoInfo`, `Comprobante`, E45 `NO_ADMITIDO`, supresión de B1);
   - `TextosBot` (`FormasDePagoPorDefecto`, `AcuseComprobantePorDefecto`, B14/B15);
   - `ReglasPagoInfo` (pura) y `ProcesadorPagoInfo`;
   - `TipoArchivoReal`, `IAlmacenComprobantes`/`AlmacenComprobantesDisco`, `IDescargadorMedia`/`DescargadorMediaMeta` y `ProcesadorComprobantes`;
   - `ResultadoEnvioLibre` + `EnviadorLibreWhatsApp.Convertir` (clasificación);
   - `ValidadorConfigBot` (textos y MB);
   - `BotDespachador`: pasos `PAGO_INFO` y `COMPROBANTES` dentro de `Activo`, y el estado de la carpeta en la salud.
5. `WhatsAppBotController`: acción `Comprobante` (§5.1, resultado probable sin `HttpContext`), campos `pagos` en `Configuracion` y `Configuracion_Guardar`, `mensaje` en `Traza` y `comprobante` en `Coordinacion_Consulta`.
6. `Web.config` (`WhatsApp_Comprobantes_Ruta` vacía y comentada) y `_secrets/appSettings.secrets.example.config` (sección 7: ruta absoluta fuera del sitio, una por sitio, permiso Modificar del App Pool, incluirla en las copias de seguridad).
7. `.github/workflows/backend-iis-deploy.yml`: añadir los tests nuevos a la lista de `csc`. Las reglas `skip` de msdeploy no se tocan (salvo D2-B).

**frontend-dev**

8. `Js/WhatsAppBot/WA_Config.js` / `WA_Config_Panel.js`:
   - sección "Mensajes de pago" en `#waCfgPagina` (interruptor, textareas con contador, MB);
   - validación cliente idéntica a la del servidor;
   - `hayCambios()` incluye los campos;
   - historial con `<details>` para valores de más de 120 caracteres.
9. `Js/WhatsAppBot/WA_Traza.js`: E42-E45 en `CATALOGO`, marcas de entregado/leído en E42 y enlace "Ver comprobante" escapado. `_ConfiguracionRutas.cshtml`: `whatsapp_bot.comprobante`.
10. `Js/WhatsAppBot/WA_Chips.js` + `WA_Panel.js`: chip `comprobante` en la columna WhatsApp de la Consulta. `CSS/WhatsAppBot/WhatsAppBot.css`: variante del chip y estilos de la sección (44 px, foco).
11. Novedades: `Js/Notas_Version.js` entrada "Nuevo: tras enviar su ubicación, el cliente recibe las formas de pago y sus comprobantes se ven en la traza. Dónde: Bot WhatsApp." con `para: ["Interno"]`; clave `NOVEDADES.Interno` en `Js/Tutor.js` = `'2026-12-v270'` (si ADR 006 sale antes como 2.6.0).

**qa-engineer**

12. Pruebas de §7.1, `README.md` (versión 2.7.0, registro de cambios y número de pruebas), `Tests/Notas` y `Test_Notas*` sin fijar la versión, y JSDoc/XML doc de `ProcesadorComprobantes`, `ReglasPagoInfo` y `WA_Chips.comprobante`. Commit de la funcionalidad: `feat(whatsapp-bot): formas de pago tras la ubicacion y comprobantes`. Los ajustes posteriores van como `docs(...)`/`chore(...)`. Antes de empezar: `git pull --tags`.

### 7.1 Plan de pruebas
- **C#** (`Tests/WhatsAppBot/BotPagoComprobanteTests.cs`, nuevo):
  - regla de pagada (`1000/1000` → sí; `1000/999.99`, `PAGO` nulo → no; `0/0` → sí, como la liquidación); grupo mixto → 1 envío y E43 a la pagada;
  - `AplicarPin`: B3/B4 → candidatas; B12, pausa, sin coordinación, en ruta, solo botón, texto, pin fuera de rango, `unsupported` → ninguna;
  - `ProcesadorEntrada` con dobles:
    - orden de llamadas B3 → B14;
    - B3 con fallo definitivo → B14 igual;
    - interruptor apagado → 0;
    - teléfono no permitido → 0 envíos y 0 `Comprobante_Registrar`;
    - reserva rechazada → 0;
    - `TEMPORAL` → `REINTENTO`; `INCIERTO` → sin reintento;
    - ventana cerrada → E43;
  - texto enviado idéntico byte a byte (UTF-8) a 3.1, sin "Ã", ≤ 4.096, y el literal de la 022 igual a la constante (se lee el archivo);
  - `ValidadorConfigBot` acepta 4.096 y rechaza vacío, solo espacios y 4.097;
  - media:
    - imagen con pago informado → `Comprobante` sin B1;
    - sin pago informado → B1;
    - audio o .docx → E45 + B1;
    - `TipoArchivoReal` con los 4 tipos, `MZ` renombrado a .pdf → rechazo y png declarado como jpeg → png;
  - `ProcesadorComprobantes`:
    - éxito → E44 por factura;
    - 3 archivos → 1 acuse;
    - más de 10 MB (por `file_size` y en flujo) → `RECHAZADO` sin acuse;
    - 5xx → 1/5/15 y `FALLIDO`;
    - 404 → sin reintento;
    - carpeta inválida o dentro del sitio → `NO_GUARDADO` + alerta;
    - wamid duplicado → 1 ficha;
    - host fuera de la lista blanca → rechazo;
  - acción `Comprobante`: Interno sin permiso, Cliente y Delivery → 403 y 0 lecturas; 404; 500 por integridad; cabeceras exactas.
- **Node:**
  - `wa-traza.test.js`: E42-E45 y enlace solo con id entero escapado;
  - `wa-chips.test.js`: chip comprobante y convivencia con la marca;
  - `wa-config.test.js`: sección, contador, límite y `<details>`.
- **SQL** (`022_..._casos.sql`, en transacción con rollback, como en 019-021):
  - reserva idempotente (2 llamadas → 1);
  - grupo parcial;
  - reelegibilidad de `FALLIDO` y no de `ENVIADO`/`INCIERTO`;
  - `Comprobante_Registrar` idempotente;
  - `Resultado` inserta E44 por factura una sola vez;
  - acuse cada 30 min;
  - `FACTURA_PAGADA` por casos;
  - `COMPROBANTE_RECIBIDO` en la Consulta;
  - historial con un texto de 4.096 caracteres;
  - `CHECK` > 4.096;
  - siembra con `UNICODE` del primer carácter = 55357 (💳) y sin `Ã`;
  - la purga no toca las tablas nuevas;
  - up → down → up.
- **E2E** (número de pruebas):
  - pin → B3 + B14 en ≤ 1 min;
  - foto → acuse y enlace en la traza;
  - PDF;
  - despliegue → archivo presente y SHA-256 igual;
  - URL directa a la carpeta → inaccesible.

## 8. Riesgos y consecuencias
- [+] El cliente conoce las formas de pago al confirmar. Los comprobantes quedan trazables por factura sin tocar montos ni estados. La cola propia aísla los fallos de Meta y de la carpeta del resto del bot.
- [−] [Especulando] El hosting compartido puede impedir escribir fuera de la carpeta del sitio (D2). Sin carpeta válida, cada comprobante termina en `NO_GUARDADO` (visible y con alerta, pero sin archivo).
- [−] Los comprobantes no entran en las copias de la base: el dueño debe incluir la carpeta en las copias del hosting. Crecimiento sin purga hasta decidir R1 ([Probable] 200 KB-2 MB por archivo).
- [−] La regla de pagada depende de que las empresas envíen `PAGO` correcto. Si una empresa manda `PAGO = 0` en un pedido pagado, el cliente recibirá B14 (D1).
- [−] La 022 reescribe 6 SP de la 019 (`CREATE OR ALTER`). Cualquier cambio futuro debe partir de la 022. Riesgo de conflicto si otra rama altera los mismos SP.
- [−] Un archivo de más del límite no recibe respuesta (spec literal). [Probable] El cliente puede reenviarlo; si se quiere avisar, sería un texto nuevo.
- [−] `Length` UTF-16 cuenta los emojis como 2: el límite efectivo es algo menor que el de Meta (seguro, no dañino).

## 9. Decisiones que necesitan al dueño
- **D1** Regla de "pagada" = `FACTURA_DELIVERY.PAGO >= TOTAL` (la de la liquidación). `ESTADO_PAGO` no aplica (es la factura de SLS a la empresa). Envío Nacional queda fuera porque el bot no lo coordina.
- **D2** Carpeta fuera del sitio por sitio (producción y desarrollo). El dueño la crea en el panel del hosting y da Modificar al App Pool. Contingencia B solo con aprobación: `App_Data/Comprobantes` + `-skip:skipAction=Delete` en las 4 llamadas de msdeploy (incumple la letra de HU-08).
- **D3** `PAGO_MENSAJE_ACTIVO = 1` al aplicar la 022 (el bot sigue gobernado por `WhatsApp_Bot_Activo`).
- **D4** [PROPUESTA ARCH] Un envío `FALLIDO` o fuera de ventana se puede volver a intentar con un pin posterior; uno `ENVIADO` o `INCIERTO`, nunca.
- **D5** Con la orden en `PAUSA_AYUDA` o `SIN_COORDINACION` el comprobante se guarda sin acuse.
- **D6** Los PDF se muestran `inline` en el navegador (alternativa: descarga como adjunto).

ADR listo para aprobación del dueño.

## Aprobación del dueño (09/12/2026)

APROBADO. D1, D3, D4, D5 y D6 tal como se propusieron.
- **D2:** se usa la alternativa: `App_Data\Comprobantes` dentro de cada sitio, con regla `skip` en el despliegue (msdeploy) para que no se borre ni se sobrescriba, igual que `_secrets`. `App_Data` no se sirve por HTTP. La carpeta debe entrar en las copias de seguridad del hosting. Se acepta que esto se aparta de la letra de HU-08 ("fuera del sitio").
