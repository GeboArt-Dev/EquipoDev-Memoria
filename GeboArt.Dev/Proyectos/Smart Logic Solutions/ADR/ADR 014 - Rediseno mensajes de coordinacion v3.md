---
tipo: adr
proyecto: Smart Logic Solutions
feature: rediseno-mensajes-de-coordinacion-v3
estado: propuesto
fecha: 2026-12-13
issue: https://github.com/Kelor-Original-Clothing/SLS/issues/162
rama: feat/162-mensajes-coordinacion-v3
tags: [smart-logic-solutions, adr]
---

# ADR 014 - Rediseño de los mensajes de coordinación (v3)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Rediseno mensajes de coordinacion v3|Spec - Rediseno mensajes de coordinacion v3]] (rev. 3.3, APROBADA 13/12/2026) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago|ADR 009]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 010 - Delivery Iniciar viaje y WhatsApp|ADR 010]] · Issue GitHub #162 · Rama `feat/162-mensajes-coordinacion-v3` (desde `development`, v2.15.3)

> **Estado: PROPUESTO, pendiente de aprobación del dueño.** Las decisiones que requieren su visto bueno están en §11 (D-01 a D-12). Si este ADR y la spec no coinciden en un texto, vale la spec.
>
> **Idea central:** una "generación de textos" (2 = actual, 3 = nueva) que **se deriva de la T1 en uso**. La T1 v3 se siembra con `GENERACION_TEXTOS = 3`; en cuanto Meta la aprueba, el selector existente la elige y, en el mismo instante, todo el bot pasa a la generación 3. Si Meta la pausa o la rechaza, o el dueño la pausa, el selector vuelve a la v2 y todo regresa a la generación 2. No hay interruptor aparte que sincronizar.

## 1. Contexto

### 1.1 Historias cubiertas
| HU | Prioridad | Dónde |
|---|---|---|
| HU-01 T1 v3 con el día | Must | §2.2, §2.3, §5.4 |
| HU-02 Convivencia v2/v3 y activación automática | Must | §2.2 |
| HU-03 Lista de rutas con el día | Must | §2.5 |
| HU-04 Línea de baja solo en el pie de la T1 v3 | Must | §2.1, §2.4 |
| HU-05 Agradecimiento sin mensajero | Must | §2.4 |
| HU-06 Sin pregunta de pago tras el pin | Must | §2.6 |
| HU-07 / HU-08 Aviso "en ruta" (variantes A y C) | Must | §2.6 |
| HU-09 Efectivo, Transferencia y comprobantes | Must | §2.6, §2.7 |
| HU-10 Silencio al llegar al almacén | Must | §2.8 |
| HU-11 Órdenes en curso | Must | §2.2.4 |
| HU-12 Plantilla "en ruta" fuera de la ventana | Should | §2.6.4 |
| HU-13 Novedades y versión | Must | §7.4 |
| HU-14 Confirmación de transferencias | Must | §2.7 |
| HU-15 Versiones nuevas sin tocar las actuales | Must | §2.1 |
| HU-16 Texto libre: estado o paso al personal | Must | §2.9 |
| HU-17 B2 con emojis y sin baja | Should | §2.4 |
| HU-18 B14 sin la pregunta redundante | Should | §2.4, §2.1.3 |
| HU-19 Reinicio tras una entrega no completada | Must | §2.10 |

### 1.2 Paso 0 (memoria)
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas). Se aplica en §3. Ningún patrón invalidado coincide con este diseño.
- [Seguro] Decisión global "sin esperas largas ni sondeos": **no se sondea a Meta** para detectar la aprobación (ADR 009 ya lo descartó). Se usa el webhook y, como respaldo manual, el botón "Comprobar en Meta" existente.
- [Seguro] Regla del proyecto: nunca editar una migración aplicada. Todo va en la migración nueva **037**.

### 1.3 Estado verificado en el código (rama `development`, v2.15.3)
- [Seguro] **Selector de plantilla:** `SelectorPlantilla.Elegir` toma la plantilla del paso, tipo `COORDINACION`, activa y con `ESTADO_META` nulo o `APPROVED`, por `PRIORIDAD` descendente y después por nombre. La v2 de la T1 tiene `PRIORIDAD = 10`.
- [Seguro] **Webhook de estado de plantillas ya implementado:** `ProcesadorWebhook.ProcesarEstadoPlantillaAsync` atiende `message_template_status_update` (lista blanca de eventos, `REINSTATED` → `APPROVED`, idioma validado, motivo saneado), llama a `sp_SLS_WA_Plantilla_Estado_Aplicar` (025) y publica `PublicarConfig()`. `Estado_Aplicar` ya escribe `SLS_WA_CONFIG_HIST` con el autor "Meta (aviso)".
- [Seguro] **Textos en código:** `TextosBot` es estático. `LineaBaja` (usted) va en el cuerpo de B2/B8 (`Solicitud`) y como pie en B1, B13; `LineaBajaTuteo` es el pie de B6, B6U, B7, B11, B17 y B18. B2 no está en la base.
- [Seguro] **Textos en la base:** `SLS_WA_CONFIG.CONFIRMACION_TEXTO`, `PAGO_PREGUNTA_TEXTO`, `PAGO_EFECTIVO_TEXTO` (025), `PAGO_MENSAJE_TEXTO`, `COMPROBANTE_ACUSE_TEXTO` (022). NULL = constante de `TextosBot`.
- [Seguro] **Menú B1 apagable:** la 036 añadió `SLS_WA_CONFIG.MENU_ACTIVO` (0 por defecto). Con el menú apagado, `MaquinaBot.MenuONada` registra E13 `MENU_APAGADO` y no responde.
- [Seguro] **Texto libre sin órdenes:** `MaquinaBot.Decidir` deja `Advertencia = "SIN_FACTURA"` si el teléfono no tiene órdenes; si todas están cerradas responde **M13** (1 cada 30 min). `SLS_WA_ATENCION.CODIGO_ID` es `NOT NULL`: hoy no existe forma de dejar pendiente una conversación sin orden.
- [Seguro] **ASIGNADA:** `ReaccionesFactura` pasa la orden a `EN_RUTA` sin mensaje; "Quitar" la devuelve a `LISTA_PARA_RUTA` (con pin) o `EN_CONVERSACION`. B4b sale al pasar a `PENDIENTE` con pin y ventana abierta.
- [Seguro] **Relación orden–mensajero:** `DELIVERY_ASIGNACION` (PK identity `CODIGO_ID`, `DELIVERY_ID`, `NFACTURA nchar(20)`, `TIPO`, `ESTADO = 'ASIGNADA'`, `EMPRESA_ID`). Cada asignación crea una fila nueva (`sp_Factura_Funciones_Asignacion`, `sp_Factura_Delivery_Envios_Asignacion_Masiva`), que también escriben `FACTURA_DELIVERY.DELIVERY_ID`. El nombre está en `DELIVERY.NOMBRE` (requerido, 150). `sp_Mensajero_Facturas` (026) ya lo une así.
- [Seguro] **Recoordinación tras devolución:** `ProcesadorOrden.RecoordinarAsync`. Con la ventana abierta envía B11 (tú, solo ruta de hoy, se aplaza de noche); con la ventana cerrada, T1/T2/T3 según `PasoRecoordinacion`; sin plantilla posible y tope agotado → `SIN_COORDINACION / DEVOLUCION_SIN_CONTACTO`.
- [Seguro] **SignalR 2 ya existe:** `Startup.cs` (OWIN) mapea `/signalr`; hub `ListasRutaHub` (solo servidor → cliente, grupo `listas`), autorizado por `AutorizarListasAttribute` con un token firmado de 15 min (`TokenListas`, clave `SignalR_ListasTokenKey` en `_secrets`) que solo acepta el tipo `Interno`. `NotificadorListasSignalR.Compartido` publica desde el worker y el controlador (mismo proceso, sin backplane).
- [Seguro] **Vista del mensajero:** `Mensajero.js` carga `GET Mensajero/Facturas` sin tiempo real.
- [Seguro] **Eventos:** el último código usado es E50. Este ADR usa E51 a E56.
- [Seguro] **Última migración:** 036. La siguiente es **037**.
- [Seguro] `SLS_WA_PLANTILLA.PASO` es `VARCHAR(2)` y `TIPO` es `VARCHAR(12)`.
- [Probable] `CapaPresentacionAdmin/Startup.cs` aparece **modificado y sin commit** en el árbol de `development`. `backend-dev` debe revisar ese cambio antes de tocar el archivo (§7).
- [Seguro] **Anexo del ADR 009 desfasado** (spec §2.2): registra el encabezado `Hola {{customer_name}}` y un cuerpo que empieza por "📦". En Meta, la T1 v2 tiene `Hola {{customer_name}}, somos Smart Logistic Solution` y "👋🚚". Se anota aquí; el ADR 009 no se modifica. El código no depende del texto de la plantilla.

## 2. Decisión

### 2.0 Vista general
```mermaid
flowchart TD
    META[Meta: message_template_status_update] -->|APPROVED v3| EA[sp_SLS_WA_Plantilla_Estado_Aplicar 037<br/>+ historial T1_EN_USO]
    BTN[Botón Comprobar en Meta] --> EA
    EA --> SEL{SelectorPlantilla T1}
    SEL -->|v3 APPROVED y activa| G3[GeneracionTextos = 3]
    SEL -->|v3 PENDING/REJECTED/PAUSED o pausa manual| G2[GeneracionTextos = 2]
    G2 --> T2X[TextosBot actual + columnas actuales<br/>comportamiento de hoy]
    G3 --> T3X[TextosBotV3 + SLS_WA_TEXTO gen 3]
    T3X --> F1[T1 v3 con dia_entrega y pie BAJA]
    T3X --> F2[B17 v3 con día en filas, B2 v3, B16 v3, sin BAJA]
    T3X --> F3[Sin B18 tras el pin, sin B4b]
    T3X --> F4[Aviso en ruta B20 al asignar]
    T3X --> F5[Texto libre: estado + botones o bandeja del personal]
    T3X --> F6[Reinicio tras devolución B22]
    F4 --> PAGO[Efectivo B19 v3 / Transferencia B14 v3 → comprobante → acuse v3]
    PAGO --> COLA[Cola Pagos por confirmar] --> HUB[mensajeroHub: pagoEstado en tiempo real]
```

### 2.1 Versionado de textos (HU-15)

#### 2.1.1 Generación de textos derivada de la T1 en uso
- Nueva columna `SLS_WA_PLANTILLA.GENERACION_TEXTOS TINYINT NOT NULL DEFAULT 2` (`CHECK` 2–9). Las filas existentes quedan en 2.
- Función pura nueva `GeneracionTextos.Activa(plantillas)`: aplica `SelectorPlantilla.Elegir(plantillas, "T1")` y devuelve su `GeneracionTextos`; si no hay T1 elegible, devuelve **2**.
- La generación se calcula **en cada decisión** (entrada del cliente, pasada de la orden, aviso en ruta, reintentos) con la lista de plantillas que ya trae el conjunto 11 de `sp_SLS_WA_Orden_Contexto` (se le añade la columna). Puede cachearse como mucho durante un tick y se invalida con `PublicarConfig()`.
- `ContextoBot`, `Pasada` (ProcesadorOrden), `ProcesadorPagoInfo`, `ProcesadorPreguntaPago` y el nuevo `ProcesadorAvisoRuta` reciben la generación; cada punto que hoy llama a `TextosBot.X(...)` elige entre `TextosBot.X` (2) y `TextosBotV3.X` (3).
- Consecuencia: la activación es **atómica y automática** (HU-02, HU-15) y la vuelta atrás también (P-04, §2.2.3).

#### 2.1.2 Textos que hoy están en código (pie BAJA, B1, B2, B17 y resto)
- Clase estática nueva **`TextosBotV3`** en `CapaNegocio/WhatsAppBot`, junto a `TextosBot`. **No se edita ninguna constante ni método existente de `TextosBot`**; los literales v2 quedan intactos (HU-15).
- `TextosBotV3` no usa `LineaBaja` ni `LineaBajaTuteo`: `Pie = null` y `Solicitud` sin la línea (HU-04).
- Versiones v3 "sin baja" de mensajes cuyo texto no cambia (B6, B6U, B7, B8, B11, B13): mismo texto que v2, sin pie ni línea. Para no duplicar literales, `TextosBotV3` llama al método v2 y quita el pie o la línea final (`SinBaja(r)`, pura, probada). B11 deja de usarse en v3 (lo sustituye B22, §2.10).
- B1 no tiene versión v3: en la generación 3 la respuesta a texto libre es la de §2.9.

#### 2.1.3 Textos que hoy están en la base (B14, B16, B18, B19, acuse)
- Tabla nueva **`SLS_WA_TEXTO`** con PK `(CLAVE, GENERACION)`. Las columnas actuales de `SLS_WA_CONFIG` **no se tocan** y siguen siendo la generación 2.
- La 037 siembra la generación 3 de 5 claves (literales de la spec, `N''`, UTF-8 con BOM):

| CLAVE | Mensaje | Texto v3 (spec) |
|---|---|---|
| `CONFIRMACION` | B16 | 3.3 |
| `PAGO_PREGUNTA` | 2.ª línea del aviso en ruta, variante A | 3.4, línea "👁️ Notamos…" |
| `PAGO_EFECTIVO` | B19 | 3.5 |
| `PAGO_MENSAJE` | B14 | 3.9, derivado según P-22 (abajo) |
| `COMPROBANTE_ACUSE` | B15 | 3.6 "¡Gracias! Recibimos su comprobante 📸." |

- Lectura: `sp_SLS_WA_Texto_Listar @Generacion` y cache por tick. Si falta una fila de la generación 3 (no debería), se usa la constante equivalente de `TextosBotV3` (que coincide con la siembra; una prueba lo verifica). **Nunca** se cae a un texto de la generación 2.
- **P-22 (B14 v3), PROPUESTA ARCH:** la 037 parte del valor **guardado** en cada entorno (`ISNULL(PAGO_MENSAJE_TEXTO, constante v2)`) y aplica solo los 4 reemplazos exactos de la tabla 3.9. Si alguno de los 4 fragmentos no aparece exactamente una vez (un administrador editó el texto), siembra la constante `TextosBotV3.FormasDePagoPorDefecto` (texto 3.9 con el bloque de cuentas por defecto), marca `ORIGEN = 'REVISAR'` y la alerta nueva `TEXTO_V3_REVISAR` aparece en el panel. La migración imprime (`PRINT`) qué camino tomó, sin volcar el texto.

#### 2.1.4 Edición de los textos v3 (D-09)
- **PROPUESTA ARCH:** en esta iteración, Opciones > Bot WhatsApp **muestra** los textos v3 (solo lectura) y el indicador "Textos en uso: versión 2/3". Mientras la generación 3 está en uso, las áreas de texto de la versión 2 se muestran deshabilitadas con el aviso "Esta versión ya no se usa". La edición de la versión 3 (`Texto_Guardar`) queda para una iteración posterior.

### 2.2 T1 v3 y activación automática (HU-01, HU-02, HU-11)

#### 2.2.1 Registro de la plantilla
La 037 siembra en `SLS_WA_PLANTILLA` (más `_PARAM` y `_BOTON`):

| Plantilla | Paso | Prioridad | Generación | HEADER | BODY (orden ← fuente) | Botones |
|---|---|---|---|---|---|---|
| `delivery_coordination_first_v3` | T1 | 20 | 3 | `customer_name` ← `CLIENTE_NOMBRE_SALUDO` | `company_name` ← `EMPRESA_O_GRUPO`, `dia_entrega` ← **`DIA_ENTREGA_T1`** (nueva), `rango_inicio` ← `RANGO_INICIO`, `rango_fin` ← `RANGO_FIN` | 0 `DISPONIBLE_SI` "Sí", 1 `DISPONIBLE_NO` "No" |
| `delivery_coordination_first_v3b` (plan B, P-02) | T1 | 19 | 3 | igual | `company_name`, `horario` ← **`HORARIO_T1`** (nueva) | igual |

- Todas: `TIPO = 'COORDINACION'`, `IDIOMA = 'es_DO'`, `CATEGORIA_ESPERADA = 'UTILITY'`, `ESTADO_META = 'PENDING'`, `FORMATO_PARAMS` con nombre (igual que la v2). El pie es estático: no se guarda ni se envía como parámetro.
- **v3b** se siembra en `PENDING` y nunca se usa salvo que el dueño la cree en Meta (plan B de P-02, D-10). Su cuerpo une día y rango en una sola variable para bajar la proporción de variables. `FiltrarAlertasPausa` ya descarta la alerta de una plantilla pendiente que no es la única de su paso.
- **Fuentes de variables nuevas (`VariablesPlantilla`, puras):**
  - `DIA_ENTREGA_T1` = regla 3.1.1 con las fechas de RD del envío y de la ruta: `hoy {FechaCorta}`, `mañana {FechaCorta}` o `el {FechaCorta}` (ej. "mañana domingo 13/12").
  - `HORARIO_T1` = `{DIA_ENTREGA_T1} entre las {rango_inicio} y las {rango_fin}`.
- Payload de botones: familia T existente `SLS|T1|{SI|NO}|{ruta}|{yyyyMMdd}` (sin cambios). Si la segunda comprobación cambia la ruta, se rearman la solicitud y `dia_entrega`.
- Ventana de pruebas: la T1 v3 siempre lleva el día; la excepción D-A10 del ADR 009 solo afecta a la v2.

#### 2.2.2 Detección de la aprobación
```mermaid
sequenceDiagram
    participant M as Meta
    participant W as Webhook (HMAC)
    participant DB as SQL Server
    participant K as Worker / ProcesadorEntrada
    M->>W: field message_template_status_update {event: APPROVED, name: delivery_coordination_first_v3}
    W->>W: firma X-Hub-Signature-256, WABA, lista blanca de event/idioma
    W->>DB: sp_SLS_WA_Plantilla_Estado_Aplicar (037)
    DB->>DB: ESTADO_META = APPROVED + CONFIG_HIST ESTADO_META
    DB->>DB: T1 en uso antes ≠ después → CONFIG_HIST (PLANTILLA_EN_USO, T1, v2 → v3, "Meta (aviso)")
    W->>K: PublicarConfig() (invalida la cache de plantillas y textos)
    K->>K: siguiente decisión: GeneracionTextos.Activa = 3
```
- Vía principal: el webhook **ya existente**. Requisito del dueño: `message_template_status_update` suscrito en la app de cada entorno (ya se hizo para el ADR 009; verificar).
- Vía de respaldo: el botón "Comprobar en Meta" (`POST /WhatsAppBot/Plantilla_Comprobar_Meta`, ADR 009), que aplica el estado con `@Origen = 'CONSULTA'`.
- **Historial (HU-02):** la 037 redefine `sp_SLS_WA_Plantilla_Estado_Aplicar` (desde la 025) para calcular la T1 en uso antes y después del cambio con la misma regla del selector (función en línea nueva `fn_SLS_WA_PlantillaEnUso(@Tipo, @Paso)`) y, si cambia, insertar en `SLS_WA_CONFIG_HIST` (`ENTIDAD = 'PLANTILLA'`, `CLAVE = 'T1'`, `CAMPO = 'PLANTILLA_EN_USO'`, `VALOR_ANTERIOR = v2`, `VALOR_NUEVO = v3`, autor "Meta (aviso)" o "Meta (consulta)", fecha).

#### 2.2.3 Plan B si Meta rechaza o pausa la v3 (P-02, P-04)
| Caso | Comportamiento automático | Acción del dueño |
|---|---|---|
| Meta **rechaza** la v3 antes de aprobarla | Sigue la v2 y la generación 2; 0 textos nuevos | Crear `delivery_coordination_first_v3b` en Meta (ya sembrada; sin despliegue). Si se aprueba, activa la generación 3 igual que la v3 |
| v3 aprobada y luego `PAUSED`, `DISABLED`, `REJECTED` o `PAUSA_ERROR` | El selector vuelve a la v2 → generación 2 al instante: textos, pies BAJA, B18 tras el pin, B4b y M13/B1 como hoy (P-04, PROPUESTA de la spec) | Ninguna; si Meta reactiva (`REINSTATED` → `APPROVED`), vuelve sola a la 3 |
| El dueño quiere revertir todo | "Pausar" la v3 en Opciones > Plantillas = interruptor de todo el rediseño | — |
- Las órdenes que cambian de generación a mitad del flujo siguen funcionando: cada payload es autosuficiente (familias T, D, R, P y B) y las tablas de pago y aviso son las mismas en ambas generaciones.

#### 2.2.4 Órdenes a medio coordinar al activarse (HU-11)
- La generación se evalúa **en el momento de cada envío**, no por orden. Desde la aprobación, toda orden en curso recibe textos v3 en sus mensajes siguientes.
- Orden con B18 ya enviada → al asignarse recibe la variante C (la reserva de `SLS_WA_PAGO_PREGUNTA` ya está `ENVIADO`).
- Orden con pin sin B18 (fallida, fuera de ventana o sin enviar) → variante A si no está pagada; C si está pagada.
- Botones "Efectivo"/"Transferencia" de una B18 antigua → B19 v3 / B14 v3 (`ElegirPago` usa la generación vigente).
- Botones "Sí"/"No" de una T1 v2 → responden según la ruta y fecha de su payload (sin cambios) con B17 v3 / B2 v3.
- Las T1 v2 ya enviadas no reciben otra T1 (el paso T1 ya está consumido).

### 2.3 Variables y formato de fechas
- `FechaCorta` existente ("domingo 13/12", minúsculas). `PrimerNombre` existente para cliente y mensajero.
- Abreviaturas de B17 v3: `Lun, Mar, Mié, Jue, Vie, Sáb, Dom` (constante en `TextosBotV3`).

### 2.4 Mensajes v3 (literales de la spec, sin línea de baja)
| Código | Tipo | Texto | Origen del texto | Cambio respecto a v2 |
|---|---|---|---|---|
| T1 v3 | Plantilla | 3.1 | Meta | Día, usted, pie BAJA |
| B2 v3 | Solicitud de ubicación | 3.8 | `TextosBotV3` | Emojis, sin baja |
| B8 v3, B13 v3, B6/B6U/B7 v3 | Igual que v2 | — | `TextosBotV3.SinBaja` | Sin baja |
| B16 v3 | Texto | 3.3; con reasignación, B16R (constante actual) + "\n\n" + 3.3 | `SLS_WA_TEXTO.CONFIRMACION` | Sin párrafos del mensajero |
| B17 v3 | Lista | Cuerpo, botón y "Otro día" sin cambios; filas con día (§2.5) | `TextosBotV3` | Día en filas, sin pie |
| B20 | Texto o botones | 3.4 variantes A y C (§2.6) | Línea 1 en `TextosBotV3`; línea 2 en `SLS_WA_TEXTO.PAGO_PREGUNTA` | Nuevo |
| B19 v3 | Texto | 3.5 | `SLS_WA_TEXTO.PAGO_EFECTIVO` | Corto, usted |
| B14 v3 | Texto | 3.9 | `SLS_WA_TEXTO.PAGO_MENSAJE` | 4 cambios de la tabla 3.9 |
| B15 v3 | Texto | 3.6 | `SLS_WA_TEXTO.COMPROBANTE_ACUSE` | Corto |
| B23 | Texto + botones | 3.7 caso 1 (§2.9) | `TextosBotV3` | Nuevo (reemplaza a B1) |
| B21 | Botones | §2.10 (D-04) | `TextosBotV3` | Nuevo |
| B22 | Lista | §2.10 (D-04) | `TextosBotV3` | Nuevo (reemplaza a B11) |

### 2.5 Filas de la lista B17 v3 (HU-03, P-01)
Función pura `TextosBotV3.FilaRango(ruta)` → `{ Titulo, Descripcion }`:
1. Si inicio y fin tienen el mismo AM/PM: `Titulo = "{Dia} {d/m} · {h:mm}–{h:mm} {AM|PM}"` (ej. `Dom 13/12 · 3:30–6:30 PM`, 24 caracteres; el guion es "–" U+2013 y el punto medio "·" U+00B7) y `Descripcion = null`.
2. Si cruza el mediodía o el título pasa de 24 caracteres: **opción a de P-01** → `Titulo = "{Dia} {d/m} · {h:mm} {AM|PM}"` (ej. `Dom 13/12 · 11:30 AM`, 20) y `Descripcion = "Hasta las {fin}"` (ej. `Hasta las 2:30 PM`).
- Invariantes probados: título ≤ 24 y descripción ≤ 72 en todas las combinaciones de rutas configurables (salidas 06:00–21:00, duración 30–360), y día + rango completo visibles en el 100 % de las filas.
- Secciones (D-A9) y reglas de rutas, orden, "Otro día" y elección: sin cambios.
- La lista se usa tras "No" de la T1, tras un "Sí" tardío, en el botón "No estaré disponible" (§2.9.3) y en el reinicio (B22, §2.10).

### 2.6 Aviso "en ruta" B20 (HU-07, HU-08, HU-12, P-05, P-11, P-12, P-15)

#### 2.6.1 Disparo e idempotencia
```mermaid
sequenceDiagram
    participant DESP as Despacho (asigna)
    participant DB as SQL Server
    participant PO as ProcesadorOrden (tick)
    participant PA as ProcesadorAvisoRuta (paso AVISO_RUTA)
    participant M as Meta
    DESP->>DB: DELIVERY_ASIGNACION (nueva fila) + FACTURA_DELIVERY ASIGNADA
    DB-->>PO: señal de la orden (trigger existente)
    PO->>PO: ReaccionesFactura: ASIGNADA → EN_RUTA (+ AvisoRuta si generación 3)
    PO->>DB: sp_SLS_WA_AvisoRuta_Registrar(codigoId, asignacionId, deliveryId, telefono, listoUtc = ahora + AGRUPACION_ESPERA_SEG)
    PA->>DB: sp_SLS_WA_AvisoRuta_Reclamar (vencidos, agrupados por teléfono + mensajero, lease 120 s)
    PA->>DB: sp_SLS_WA_AvisoRuta_Contexto (revalida EN_RUTA, misma asignación, baja, permitido, ventana, pagada, pregunta, PAGO_INFO, interruptor)
    alt alguna orden no pagada, sin pregunta ni B14 y con el interruptor encendido
        PA->>DB: sp_SLS_WA_PagoPregunta_Reservar (025, sin cambios)
        PA->>M: B20 variante A [Efectivo SLS|P|lider|EFE] [Transferencia SLS|P|lider|TRF]
        PA->>DB: PagoPregunta_Resultado ENVIADO (E48) + AvisoRuta_Resultado ENVIADO (E51 A)
    else
        PA->>M: B20 variante C (solo línea 1)
        PA->>DB: AvisoRuta_Resultado ENVIADO (E51 C)
    end
```
- **Tabla nueva `SLS_WA_AVISO_RUTA`**, PK `(CODIGO_ID, ASIGNACION_ID)`, donde `ASIGNACION_ID` = `DELIVERY_ASIGNACION.CODIGO_ID` vigente (la fila `ASIGNADA`, `TIPO = 'DELIVERY'`, misma `NFACTURA` y empresa, la más reciente). `Registrar` es idempotente (PK + `IGNORE_DUP_KEY` o `NOT EXISTS` con `UPDLOCK, HOLDLOCK`): un cambio a ASIGNADA procesado varias veces produce como mucho 1 aviso por asignación (HU-07 "Reintentos").
- **Agrupación (HU-07 "Órdenes agrupadas"):** el reclamo junta las filas vencidas del mismo `TELEFONO_E164` y el mismo `DELIVERY_ID`. La espera `AGRUPACION_ESPERA_SEG` (028, 60 s por defecto) cubre el caso de asignar varias facturas seguidas. 1 mensaje por grupo, líder = menor `CODIGO_ID`.
- **Paso nuevo `AVISO_RUTA` del tick**, dentro de `if (_opciones.Activo)`, después de `PAGO_INFO` y antes de `COMPROBANTES`. Clase `ProcesadorAvisoRuta` + reglas puras `ReglasAvisoRuta` (decisión de variante y motivos).
- **Tiempo (P-12 = 5 min, PROPUESTA ARCH aceptando la de la spec):** tick de 30 s + espera de 60 s + 1 reintento temporal a los `REINTENTO_MIN` (5). [Probable] El 95 % sale en < 2 min.

#### 2.6.2 Compuertas (en orden; si una se cumple se registra **E52** con el motivo y no se envía)
| # | Compuerta | Motivo E52 |
|---|---|---|
| 1 | Generación 2 en el momento de la reacción (no se registra fila) | — (sin evento; comportamiento actual) |
| 2 | Orden sin pin (P-11, PROPUESTA: solo con pin) | `SIN_PIN` |
| 3 | La orden ya no está `EN_RUTA` o la asignación cambió antes del envío | `ASIGNACION_CAMBIADA` |
| 4 | Mismo mensajero que el último aviso `ENVIADO` de la orden en el mismo día RD ("Quitar" y volver a asignar) | `MISMO_MENSAJERO` |
| 5 | Baja `TODO` o teléfono no permitido | `BAJA` / `NO_PERMITIDO` |
| 6 | Ventana de 24 h cerrada y sin plantilla "en ruta" aprobada (HU-07) | `FUERA_DE_VENTANA` |
| 7 | Fallo de Meta (`ClasificadorErroresMeta`) | `DEFINITIVO` / `INCIERTO` / `TEMPORAL_AGOTADO` / `SIN_DESTINO` |

#### 2.6.3 Variante (función pura `ReglasAvisoRuta.Variante`)
- **A** si: interruptor `PAGO_MENSAJE_ACTIVO = 1` **y** al menos una orden del grupo no está pagada (`TOTAL <= PAGO` falso o nulos, regla de ADR 007) **y** esa orden no tiene `PAGO_PREGUNTA = ENVIADO/INCIERTO` ni `PAGO_INFO = ENVIADO` **y** `PagoPregunta_Reservar` reserva al menos una. Las órdenes del grupo ya pagadas no se reservan (E49 `FACTURA_PAGADA`, como hoy).
- **C** en cualquier otro caso: pagada, pregunta ya hecha, B14 ya enviado, interruptor apagado (P-11) o reserva vacía.
- Texto:
  - Línea 1: `🚚 Su orden está en ruta con nuestro mensajero {PrimerNombre(DELIVERY.NOMBRE)}.`; sin nombre: `🚚 Su orden está en ruta con nuestro mensajero.` (P-05, PROPUESTA aceptada).
  - Variante A: línea 1 + `"\n"` + `SLS_WA_TEXTO(PAGO_PREGUNTA, 3)`, botones `Efectivo` / `Transferencia` con ids de la familia P existente (`SLS|P|{lider}|EFE|TRF`). La respuesta sigue el flujo vigente de `sp_SLS_WA_PagoPregunta_Elegir` (E50) con B19 v3 o B14 v3.
  - Variante C: solo la línea 1, sin botones. 0 textos con "ya está pagada", "👁️" o "pagar al recibir" (HU-08).
- **Reasignación a otro mensajero (P-15, PROPUESTA aceptada):** nueva fila (nuevo `ASIGNACION_ID`) → nuevo aviso con el nuevo nombre. Como la pregunta ya quedó `ENVIADO`, sale variante C. Máximo 1 aviso por asignación.
- No cambia el estado de la orden, la ruta, los montos ni la factura (HU-07 "Sin cambios en la orden"). Cuenta en `PROACTIVOS_USADOS` igual que B11 hoy.

#### 2.6.4 Fuera de la ventana de 24 h: plantillas nuevas (HU-12, P-06, D-03)
- Se proponen **2 plantillas UTILITY** (las crea el dueño, §9), porque una plantilla tiene botones fijos:
  - `delivery_on_route_pay_v1` (variante A): cuerpo = texto 3.4 A con `{{courier_name}}`; botones de respuesta rápida `Efectivo` / `Transferencia`.
  - `delivery_on_route_v1` (variante C): cuerpo = texto 3.4 C con `{{courier_name}}`.
- Registro: `TIPO = 'AVISO_RUTA'`, `PASO = 'RA'` / `'RC'`, `GENERACION_TEXTOS = 3`, `ESTADO_META = 'PENDING'`, `PRIORIDAD = 10`. `courier_name` ← fuente nueva `MENSAJERO_PRIMER_NOMBRE`, respaldo `de Smart Logistic Solution` (Meta no admite variables vacías; [Probable] casi nunca se usa porque `DELIVERY.NOMBRE` es obligatorio). Selector `SelectorPlantilla.ElegirAviso(plantillas, paso)` con la misma regla y `TIPO = 'AVISO_RUTA'`. Se activan solas al aprobarlas Meta (webhook existente).
- **P-06, PROPUESTA ARCH:** sin pie BAJA (la regla 3.0 dice que la línea va solo en la T1 v3; "BAJA" escrita sigue funcionando); **no** cuentan para el máximo de 3 plantillas de coordinación por orden ni para el límite de 1 por celular al día (son avisos de una entrega ya coordinada; el límite propio es 1 por asignación); sí respetan la baja `TODO` y la calidad roja del número.
- **Gobernanza Nivel 3:** cada envío de plantilla fuera de la ventana **se cobra** como conversación de Utilidad. Hasta que el dueño las cree y Meta las apruebe, el comportamiento es el de HU-07: no se envía y queda E52 `FUERA_DE_VENTANA` (sin gasto).
- Medición: E52 `FUERA_DE_VENTANA` cuenta las asignaciones fuera de la ventana (riesgo §8 de la spec).

### 2.7 Estado de pago separado y cola "Pagos por confirmar" (HU-14)

#### 2.7.1 Modelo
- **Estado derivado**, no columna de la orden: la orden sigue `EN_RUTA` todo el tiempo.

| Estado | Regla (SQL y C#, misma definición) |
|---|---|
| `CONFIRMADO` | Existe fila en `SLS_WA_PAGO_CONFIRMACION` para el `CODIGO_ID` |
| `POR_CONFIRMAR` | No confirmado y existe al menos un `SLS_WA_COMPROBANTE` `GUARDADO` enlazado (`SLS_WA_COMPROBANTE_FACTURA`) |
| `PENDIENTE` | Ninguno de los anteriores |

- Ventaja: la transición a `POR_CONFIRMAR` ocurre en la misma transacción que ya guarda el comprobante (`sp_SLS_WA_Comprobante_Resultado`, 022, que **no se redefine**). No hay estado que se desincronice.
- La compuerta de comprobantes (`SLS_WA_PAGO_INFO = ENVIADO`, ADR 007) **no cambia** (riesgo de la spec §8).
- **Tabla nueva `SLS_WA_PAGO_CONFIRMACION`** (PK `CODIGO_ID`): `CONFIRMADO_UTC`, `CONFIRMADO_POR_ID`, `CONFIRMADO_POR_NOMBRE`, `NOTA NVARCHAR(300) NULL`, `ULTIMO_COMPROBANTE_ID` (el más reciente al confirmar), `FACTURA_TOTAL` y `FACTURA_PAGO` (copia del momento, para auditoría). Solo inserción: no se edita ni se borra desde la aplicación.
- **Sin estado RECHAZADO** ni acción Rechazar (fuera de alcance).

#### 2.7.2 Valores por defecto (D-05, PROPUESTA ARCH)
- **Quién confirma:** personal Interno con el permiso de **asignar delivery** (el mismo que resuelve atenciones, `PermisosPanelBot`) o administrador. Nueva acción `AccionPanelBot.PagoConfirmar` (lista) y `AccionPanelBot.PagosPorConfirmar` (consulta, permiso de consultar). Se actualiza la prueba que recorre el enum.
- **Monto:** no hay comparación automática (no se lee el comprobante). La cola muestra `TOTAL`, `PAGO` y **por cobrar** (`TOTAL − ISNULL(PAGO,0)`) junto a los comprobantes, y quien confirma compara a ojo.
- **Varios comprobantes:** la cola los lista todos (el más reciente primero) con su enlace `GET /WhatsAppBot/Comprobante?id=` (ADR 007). Se confirma **por orden**. Un comprobante que llega después de `CONFIRMADO` no reabre la cola; queda en la traza (E44).
- **Órdenes agrupadas** (un comprobante enlazado a varias facturas): cada orden aparece en la cola; la acción "Confirmar" del panel envía una sola orden por petición.
- **Disponibilidad:** la cola y el estado en la vista del mensajero funcionan desde el despliegue (no envían nada al cliente). Con la generación 2 también se ven los comprobantes `POR_CONFIRMAR`.

#### 2.7.3 Tiempo real al mensajero (P-20 = 10 s)
```mermaid
sequenceDiagram
    participant A as Administración (panel)
    participant C as WhatsAppBotController.Pago_Confirmar
    participant DB as SQL Server
    participant N as NotificadorMensajeroSignalR
    participant H as mensajeroHub (grupo mj:{deliveryId})
    participant MJ as Mensajero.js
    A->>C: POST {codigoId, nota?} + antiforgery
    C->>DB: sp_SLS_WA_Pago_Confirmar (UPDLOCK; exige POR_CONFIRMAR; E53)
    DB-->>C: {estado: CONFIRMADO, deliveryId, nfactura}
    C->>N: PublicarPagoEstado(deliveryId, nfactura, CONFIRMADO)
    N->>H: pagoEstado {nfactura, estado, secuencia}
    H->>MJ: pagoEstado
    MJ->>MJ: actualiza la tarjeta (o recarga Mensajero/Facturas)
    Note over DB,N: el worker publica también POR_CONFIRMAR al guardar un comprobante (paso COMPROBANTES)
```
- **Hub nuevo `MensajeroHub`** (`[HubName("mensajeroHub")]`), solo servidor → cliente, mismo patrón que `ListasRutaHub`: `OnConnected`/`OnReconnected` agregan la conexión al grupo `mj:{deliveryId}`, donde `deliveryId` sale **del token**, nunca de la consulta.
- **Autorización:** atributo nuevo `AutorizarMensajeroAttribute` que valida `TokenListas` con tipo `Mensajero`; `AuthorizeHubMethodInvocation` devuelve `false`. El token lo emite `GET /Mensajero/Tiempo_Real_Token` con `UsuarioId = MensajeroDeLaSesion()` (el Delivery de la sesión o el que eligió un Interno administrativo, ADR 010) y la misma clave `SignalR_ListasTokenKey` (sin secretos nuevos). `AutorizarListasAttribute` sigue aceptando solo `Interno`, así que un token de mensajero no abre el hub de listas ni al revés.
- **Publicador:** `NotificadorMensajeroSignalR` (instancia única por proceso, mejor esfuerzo, igual que `NotificadorListasSignalR`), interfaz `INotificadorMensajero` en `CapaNegocio` para que el worker publique `POR_CONFIRMAR` al terminar `Comprobante_Resultado GUARDADO`.
- **Cliente:** `Mensajero.js` conecta con `jquery.signalR-2.4.3.min.js` (ya en `Scripts`), renueva el token antes de expirar y, al reconectar o al volver la pestaña visible (`visibilitychange`), recarga `Mensajero/Facturas`. Sin tiempo real (`SIN_TIEMPO_REAL`), la pantalla funciona igual con la recarga existente.
- [Probable] La latencia de SignalR en el mismo proceso es < 2 s: cumple P-20 con margen.
- **Texto que ve el mensajero (UX pendiente, D-11, PROPUESTA ARCH):** chip "Transferencia por confirmar: espere en la ubicación" (ámbar, `fa-hourglass-half`) y "Pago confirmado" (verde, `fa-circle-check`). Sin chip con `PENDIENTE`.

### 2.8 Silencio al llegar al almacén (HU-10)
- `ReaccionesFactura.Evaluar` recibe la generación: `AvisoB4b = ventanaAbierta && generacion < 3`. La transición a `LISTA_PARA_RUTA` y la asignación de ruta no cambian. Con la generación 3, 0 mensajes B4b y 0 avisos por paquete tarde (no se registra nada nuevo).

### 2.9 Mensaje libre del cliente (HU-16, P-16, P-18)

#### 2.9.1 Decisión (cambios en `MaquinaBot`, solo con la generación 3)
| Situación (tras baja, encuesta, pin, botones y comprobante, que no cambian) | Generación 2 (hoy) | Generación 3 |
|---|---|---|
| Teléfono sin órdenes (`SIN_FACTURA`) | WARN, sin respuesta | Sin respuesta + **bandeja del personal** (§2.9.4) |
| Todas las órdenes entregadas, canceladas o `SIN_COORDINACION` | M13 o E13 | Sin respuesta (0 M13) + bandeja del personal |
| Al menos una orden activa (incluye `PAUSA_AYUDA` y `DEVUELTA_A_SLS`) | B1 si `MENU_ACTIVO`, si no nada | **B23** respuesta de estado (§2.9.2) |
| Tipo no soportado tras B9 | B1 o nada | B23 |
- **`MENU_ACTIVO` (036) solo gobierna B1 de la generación 2** (D-06, PROPUESTA ARCH): B23 es la respuesta aprobada que reemplaza a B1 y no depende de ese interruptor.
- **Frecuencia (D-06):** como mucho 1 B23 cada `MENU_INTERVALO_MIN` (30 min por defecto) por conversación, con la marca existente `ULTIMO_MENU_UTC`. Los mensajes intermedios quedan como E13 `SIN_RESPUESTA_INTERVALO`. Un botón pulsado siempre se atiende.
- Evento **E54** "Estado informado al cliente" `{ etiquetas: [..], botones: [..] }` por orden listada.

#### 2.9.2 Texto B23 (función pura `TextosBotV3.EstadoCliente`)
- Una orden: `👋 Hola nuevamente {NOMBRE}. El estado actual de su orden es: {ETIQUETA}.`; sin nombre: `👋 Hola nuevamente. El estado actual de su orden es: {ETIQUETA}.`
- Varias (P-16, PROPUESTA aceptada): `👋 Hola nuevamente {NOMBRE}. El estado actual de sus órdenes es:` + una línea `• {comercio}: {etiqueta}` por orden activa. Las líneas con el mismo comercio y la misma etiqueta se unen (cubre las órdenes agrupadas). Máximo 8 líneas; si hay más, se añade `• y {n} más`. Cuerpo ≤ 1.024.
- **Etiquetas (`EstadoCliente.Etiqueta`, pura, nunca muestra estados internos ni "almacén"):**

| Situación | Etiqueta |
|---|---|
| Sin pin, o reinicio con la ubicación sin confirmar (`RECOORD_UTC > UBICACION_UTC`) | `Pendiente de su ubicación` |
| Con pin y ruta asignada o elegida (incluye paquete en traslado o en almacén) | `Programada para el {FechaCorta} de {inicio} a {fin}` |
| `EN_RUTA` | `En ruta con nuestro mensajero {PrimerNombre}` (sin nombre: `En ruta con nuestro mensajero`) |
| `NO_DISPONIBLE_HOY` sin ruta elegida futura | `Reprogramada para el {FechaCorta(retoma)}` |
| `PAUSA_AYUDA` | `Un miembro de nuestro equipo le contactará` |
- **P-16, ruta "Programada" que ya pasó (PROPUESTA ARCH):** si la salida + duración de la ruta asignada ya pasó y la orden no está `EN_RUTA`, la etiqueta usa la ruta que el sistema asignaría ahora (`CalendarioRutas.RutaAsignadaConEleccion(ahora, …)`, la misma regla que aplica `ReaccionesFactura` al llegar el paquete). Nunca se muestra una ruta pasada.

#### 2.9.3 Botones (ids existentes de la familia B, más una acción nueva)
| Orden menos avanzada (sin ubicación < con ubicación < en ruta; las de pausa no cuentan) | Botones |
|---|---|
| Sin ubicación | `Enviar ubicación` (`UBIC`), `No estaré disponible` (`RUTAS`, nueva), `Pedir ayuda` (`PERSONA`) |
| Con ubicación, sin mensajero | `Cambiar ubicación` (`UBIC`), `No estaré disponible` (`RUTAS`), `Pedir ayuda` (`PERSONA`) |
| `EN_RUTA` | Solo `Pedir ayuda` |
| Todas en `PAUSA_AYUDA` | Sin botones |
- Ids `SLS|B|{codigoId}|{acción}` (`IdsInteractivos.CrearMenu`). La acción nueva **`RUTAS`** entra en la lista blanca de acciones; `NODISP` (B5) se mantiene para los botones antiguos.
- **P-18, PROPUESTA ARCH:**
  - `No estaré disponible` (`RUTAS`): B17 v3 con `RangosTrasNo(rutaActual)` si la orden tiene ruta asignada o elegida; si no, `RangosDisponibles(ahora)`. **Incluye rutas de hoy aún elegibles** (es lo que permite recibir más tarde el mismo día). Al elegir, rige la regla vigente de B17 (R1–R4 de ADR 009).
  - `Cambiar ubicación` (`UBIC`): B2 v3; **mantiene la ruta elegida**. El pin nuevo sigue la regla del pin (`RutaAsignadaConEleccion`; si pasó el corte, B16R + B16 v3).
  - `Pedir ayuda` (`PERSONA`): flujo de ayuda actual (`PAUSA_AYUDA`, atención, M9/M9b). El siguiente texto libre muestra `Un miembro de nuestro equipo le contactará`.
- Títulos ≤ 20 caracteres ("No estaré disponible" = 20). Sin pie.

#### 2.9.4 Bandeja del personal para clientes sin órdenes activas
- **Tabla nueva `SLS_WA_BANDEJA_SIN_ORDEN`**: una fila **abierta** por teléfono (índice único filtrado `TELEFONO_E164 WHERE ATENDIDA_UTC IS NULL`; con BSUID si no hay teléfono). Columnas: `ID`, `TELEFONO_E164`, `BSUID`, `PRIMER_ENTRANTE_ID`, `ULTIMO_ENTRANTE_ID` (FK lógica a `SLS_WA_ENTRANTE`), `PRIMER_UTC`, `ULTIMO_UTC`, `MENSAJES INT`, `ULTIMA_ORDEN_CODIGO_ID NULL` (la más reciente cerrada, si existe), `ATENDIDA_UTC`, `ATENDIDA_POR_ID`, `ATENDIDA_POR_NOMBRE`, `NOTA`.
- `DecisionBot.BandejaSinOrden = true` → `ProcesadorEntrada` llama a `sp_SLS_WA_Bandeja_Registrar` (crea o actualiza la fila abierta; idempotente por `ENTRANTE_ID`). El mensaje queda guardado en `SLS_WA_ENTRANTE` (ya ocurre hoy).
- **Señal en el panel:** botón con contador **"Mensajes sin orden (n)"** en la Consulta del bot, junto a las atenciones. Abre una lista con teléfono enmascarado (salvo permiso de consultar), hora, número de mensajes, el texto de los mensajes (escapado, ≤ 500 caracteres, solo tipo texto; el resto como "[imagen]", "[audio]"…), enlace a la última orden cerrada (traza) y la acción **"Marcar atendida"** (nota opcional). Se refresca con el aviso `cambioMarca` existente del hub de listas.
- La respuesta al cliente la da el personal por su canal habitual (llamada o WhatsApp); responder desde el panel queda fuera de alcance (riesgo §10).
- Retención: la purga existente (`RETENCION_DIAS`) borra las filas atendidas más antiguas. `backend-dev` verifica con `grep` la última definición de `sp_SLS_WA_Purga` antes de redefinirla en la 037.

### 2.10 Reinicio de la coordinación tras DEVUELTA_A_SLS (HU-19)
```mermaid
flowchart TD
    D[Devolución aceptada: Recoordinar] --> P{Plazo vencido?}
    P -->|sí| SC[SIN_COORDINACION PLAZO_48H, como hoy]
    P -->|no| G{Generación 3?}
    G -->|no| B11[Comportamiento actual: B11 / T2-T3]
    G -->|sí| V{Ventana 24 h abierta?}
    V -->|sí| H{Dentro del horario de envío?}
    H -->|sí| B22[B22: lista de rutas con día, usted, sin baja → EN_CONVERSACION]
    H -->|no| ESP[Programa para la siguiente apertura; si para entonces la ventana cerró → rama cerrada]
    V -->|no| TPL[Plantillas actuales T1/T2/T3 según PasoRecoordinacion, como hoy]
    TPL -->|sin plantilla y tope agotado| SC2[SIN_COORDINACION DEVOLUCION_SIN_CONTACTO, visible para el personal]
    B22 --> R[Cliente elige ruta]
    R --> U{Ubicación confirmada tras el reinicio?}
    U -->|no| B21[B21: ¿misma ubicación? Sí, misma ubicación / Otra ubicación]
    B21 -->|misma| PIN[AplicarPin con el pin guardado → B16 v3]
    B21 -->|otra| B2[B2 v3 → pin → B16 v3]
    PIN --> FLUJO[Flujo normal: aviso en ruta, pago]
    B2 --> FLUJO
```
- **Reutilización de B11:** con la generación 3, B11 **no se usa**: su texto está en tú, solo ofrece rutas de hoy y obliga a aplazar de noche. Se sustituye por **B22** (lista B17 v3 con `RangosDisponibles(ahora)`, que puede incluir el siguiente día hábil porque las filas dicen el día). Se reutiliza la lógica de `RecoordinarAsync` (plazo, contador de devoluciones, `PROACTIVOS_USADOS`, estado `EN_CONVERSACION`, avisos a listas).
- **Textos nuevos (D-04, requieren aprobación del dueño):**
  - B22 (cuerpo de la lista): `No pudimos completar la entrega de su paquete de {empresa}. Elija un nuevo horario para recibirlo:` — botón "Ver horarios", filas §2.5, "Otro día".
  - B21 (botones): `¿Le entregamos en la misma ubicación que nos compartió?` — `Sí, misma ubicación` (`MISMA`) / `Otra ubicación` (`OTRA`), títulos ya existentes.
  - Alternativa si el dueño no aprueba B21: tras elegir la ruta se envía B2 v3 (texto ya aprobado) y el cliente vuelve a enviar el pin.
- **Ubicación sin confirmar:** regla pura `RecoordUtc > UbicacionUtc` (columnas existentes `SLS_WA_ORDEN.RECOORD_UTC` y `SLS_WA_CONVERSACION.UBICACION_UTC`). En ese estado, la fila R2 de `MaquinaBot` (rango elegible con pin) responde B21 en lugar de B16 y fija `RutaElegida` sin reasignar. `MISMA` aplica el pin guardado de la orden (si no hay, el último pin del celular, como B13).
- **Horario:** el primer mensaje del reinicio sale en ≤ 5 min (HU-19) si la devolución se registra dentro del horario de envío; fuera de él se programa para la siguiente apertura (como los demás mensajes proactivos).
- **Ventana cerrada (decisión del architect, D-07):** se mantiene el camino actual con las plantillas aprobadas (T1 si nunca salió, si no T2 y T3 v2, dentro del tope de 3 y la calidad). Sus respuestas "Sí"/"No" llevan al flujo v3 (B2 v3 / B17 v3). Sin plantilla posible y con el tope agotado, `SIN_COORDINACION / DEVOLUCION_SIN_CONTACTO`, que el personal ya ve en el panel. [Probable] T2/T3 siguen en tú (Won't de la spec).
- **Forma de pago ya elegida o comprobante (PROPUESTA ARCH):** se **conservan** `SLS_WA_PAGO_PREGUNTA` (forma elegida), `SLS_WA_PAGO_INFO` (B14 enviado), los comprobantes y la confirmación de pago. En la nueva asignación el aviso sale en variante C (la pregunta ya consta) y el mensajero ve el estado de pago vigente (si ya estaba `CONFIRMADO`, el dinero ya se recibió).
- Etiqueta para el cliente durante el reinicio: la del punto de coordinación (§2.9.2); 0 menciones de "devuelta", "almacén" o `DEVUELTA_A_SLS`.

### 2.11 Pin y pregunta de pago (HU-05, HU-06)
- Con la generación 3, `ProcesadorEntrada` **no** llama a `ProcesadorPreguntaPago.TrasConfirmacionAsync` tras B16: 0 B18 y 0 B14 en respuesta a un pin. La pregunta pasa al aviso en ruta (§2.6). Con la generación 2, igual que hoy.
- B13 ("Sí, misma ubicación") confirma con B16 v3.

## 3. Decisión de stack visual y UI
- **Dependencias:** ninguna nueva. Bootstrap 5.3.8, jQuery, SweetAlert, DataTables y Font Awesome Free 6.5.1 ya cargados; cliente SignalR `jquery.signalR-2.4.3.min.js` ya incluido en `Scripts`. **No se autoriza ningún paquete nuevo**; librería de componentes: Bootstrap existente (no aplica cambiar de librería en un monolito Razor).
- **Iconografía:** Font Awesome existente: `fa-money-check-dollar` (cola), `fa-hourglass-half` (por confirmar), `fa-circle-check` (confirmado), `fa-inbox` (mensajes sin orden), `fa-route` (en ruta, traza).
- **Gráficos:** no aplica (sin KPIs en esta iteración).
- **Layout:** sin cambios de shell (sidebar y topbar actuales). Los listados nuevos se abren en `<dialog>` nativo (HV-FE-001) con `showModal()`, foco inicial en el título y cierre con Esc; tabla HTML simple sin DataTables (pocas filas).
- **Primitivas nativas (HV-FE-001):** `<dialog>`, `<details>/<summary>` para los textos v3 de solo lectura en Opciones, `<a target="_blank" rel="noopener">` para los comprobantes, `aria-live="polite"` en los contadores y en el chip de pago del mensajero.
- **Accesibilidad WCAG 2.1 AA:** objetivos ≥ 44 px, foco visible de 3 px, estado de pago transmitido con texto y no solo con color, contraste ≥ 4.5:1 en los chips.
- **Pantallas afectadas:** Consulta del bot (botones "Pagos por confirmar (n)" y "Mensajes sin orden (n)"), Opciones > Bot WhatsApp (indicador de generación, textos v3 de solo lectura, columnas de plantillas "Generación"), traza (E51–E56, B20–B23), "Mis entregas" del mensajero (chip de pago y tiempo real).
- **Autorización de dependencias para `frontend-dev`:** solo las ya instaladas; ninguna instalación.

## 4. Alternativas descartadas
| Alternativa | Motivo |
|---|---|
| Interruptor `GENERACION_ACTIVA` en `SLS_WA_CONFIG` que el webhook enciende | Duplica el estado de la plantilla: si el webhook o la pausa manual fallan a mitad, la T1 y los textos quedan desalineados. Derivarlo del selector es atómico y reversible |
| Sondear a Meta periódicamente | Contradice la decisión global "sin sondeos" y el ADR 009; el webhook ya existe y el botón "Comprobar en Meta" cubre el respaldo |
| Generación fijada por orden (la T1 que recibió) | Contradice HU-11 y HU-15: los textos anteriores deben dejar de usarse para nuevos envíos desde la aprobación |
| Columnas `*_V3` en `SLS_WA_CONFIG` | Obliga a redefinir `Config_Obtener`/`Config_Guardar` (cuerpos de 130 líneas) y a añadir columnas en cada generación futura; la tabla `SLS_WA_TEXTO` es extensible y no toca la configuración actual |
| Editar `TextosBot` o las constantes v2 | Prohibido por HU-15; además rompería la vuelta automática a la v2 (P-04) |
| Columna `ESTADO_PAGO` materializada en `SLS_WA_ORDEN` | Exige redefinir `Comprobante_Resultado` (022) o arriesga desincronizarse si el worker cae entre dos pasos; el estado derivado es exacto |
| Usar `FACTURA_DELIVERY.PAGO` para marcar la confirmación | Cambiaría montos de la factura y la liquidación (fuera de alcance de la spec) |
| Hub de listas compartido para el mensajero | El grupo `listas` es de personal interno y su autorización solo acepta `Interno`; mezclarlo expondría avisos internos a mensajeros |
| Sondeo (polling) de `Mensajero/Facturas` cada 5 s | Carga innecesaria en el hosting compartido y peor latencia; SignalR ya está desplegado |
| Usar `SLS_WA_ATENCION` para clientes sin orden | `CODIGO_ID` es `NOT NULL` y la atención pausa una orden; cambiarlo afectaría a todos los consumidores |
| Reutilizar B11 en el reinicio | Texto en tú y solo con rutas de hoy (aplazamiento nocturno); B22 dice el día y va en usted |
| Una sola plantilla "en ruta" con botones para A y C | Una plantilla tiene botones fijos; la variante C no debe mostrar botones de pago (HU-08) |
| Formato b de P-01 (inicio en el título en todas las filas) | Pierde el formato pedido por el dueño en las filas que sí caben (la mayoría) |

## 5. Contratos

### 5.1 Endpoints
| Método | Ruta | Permiso | Request | Respuesta 200 | Errores |
|---|---|---|---|---|---|
| GET | `/WhatsAppBot/Pagos_Por_Confirmar` | Interno + `PagosPorConfirmar` (consultar delivery) | — | `PagosPorConfirmar` | 403 · 500 `ERROR_CARGA` |
| POST | `/WhatsAppBot/Pago_Confirmar` (`[ValidarAntiForgeryAjax]`) | Interno + `PagoConfirmar` (asignar delivery) o administrador | `PagoConfirmarPeticion` | `{ success: true, estado: "CONFIRMADO", confirmadoUtc }` | 400 `VALIDACION` · 404 `NO_EXISTE` · 409 `NO_POR_CONFIRMAR` / `YA_CONFIRMADO` · 403 |
| GET | `/WhatsAppBot/Bandeja_Sin_Orden` | Interno + consultar delivery | `soloAbiertas` (bool, por defecto true) | `BandejaSinOrden` | 403 |
| POST | `/WhatsAppBot/Bandeja_Sin_Orden_Atender` (antiforgery) | Interno + asignar delivery | `{ id: long > 0, nota?: string ≤ 300 }` | `{ success: true }` | 400 · 404 · 409 `YA_ATENDIDA` · 403 |
| GET | `/Mensajero/Tiempo_Real_Token` | `[ValidarSesion]` + `MensajeroDeLaSesion()` | — | `{ resultado: true, token, expiraUtc }` | 200 `{ resultado: false, codigo: "SIN_TIEMPO_REAL" }` sin clave · 200 `{ resultado:false, mensaje }` si no es mensajero |
| GET | `/Mensajero/Facturas` (existente) | Sin cambios | — | Cada fila añade `CODIGO_ID`, `PAGO_ESTADO`, `PAGO_FORMA`, `PAGO_CONFIRMADO_UTC` | Sin cambios |
| GET | `/WhatsAppBot/Configuracion` (existente) | Administrador | — | Añade `textosV3` y `generacionEnUso` | Sin cambios |
| GET | `/WhatsAppBot/Plantillas` (existente) | Sin cambios | — | Cada plantilla añade `generacionTextos` | Sin cambios |
| POST | `/webhook/whatsapp` (existente) | HMAC `X-Hub-Signature-256` | `message_template_status_update` (esquema del ADR 009) | 200 (500 si no se guarda) | 401 |
| Hub | `/signalr` hub `mensajeroHub` | Token tipo `Mensajero` en `?t=` | Sin métodos invocables | Método de cliente `pagoEstado(AvisoPago)` | Conexión rechazada |

```json
{ "$schema": "https://json-schema.org/draft/2020-12/schema", "$id": "PagoConfirmarPeticion", "type": "object",
  "required": ["codigoId"], "additionalProperties": false,
  "properties": {
    "codigoId": { "type": "integer", "minimum": 1 },
    "nota": { "type": ["string", "null"], "maxLength": 300 } } }
```
```json
{ "$schema": "https://json-schema.org/draft/2020-12/schema", "$id": "PagosPorConfirmar", "type": "object",
  "required": ["success", "data"],
  "properties": {
    "success": { "const": true },
    "data": { "type": "array", "items": { "type": "object",
      "required": ["codigoId", "nfactura", "cliente", "empresa", "total", "pago", "porCobrar", "estadoOrden", "mensajero", "comprobantes", "porConfirmarDesdeUtc"],
      "properties": {
        "codigoId": { "type": "integer" },
        "nfactura": { "type": "string", "maxLength": 40 },
        "cliente": { "type": ["string", "null"] },
        "empresa": { "type": ["string", "null"] },
        "total": { "type": ["number", "null"] },
        "pago": { "type": ["number", "null"] },
        "porCobrar": { "type": ["number", "null"] },
        "estadoOrden": { "type": "string" },
        "mensajero": { "type": ["string", "null"], "maxLength": 150 },
        "porConfirmarDesdeUtc": { "type": "string", "format": "date-time" },
        "comprobantes": { "type": "array", "items": { "type": "object", "required": ["id", "mime", "guardadoUtc"],
          "properties": { "id": { "type": "integer" }, "mime": { "enum": ["image/jpeg", "image/png", "image/webp", "application/pdf"] }, "guardadoUtc": { "type": "string", "format": "date-time" } } } } } } } } }
```
```json
{ "$schema": "https://json-schema.org/draft/2020-12/schema", "$id": "BandejaSinOrden", "type": "object",
  "required": ["success", "data"],
  "properties": {
    "success": { "const": true },
    "data": { "type": "array", "items": { "type": "object",
      "required": ["id", "telefono", "primerUtc", "ultimoUtc", "mensajes", "textos"],
      "properties": {
        "id": { "type": "integer" },
        "telefono": { "type": "string", "maxLength": 20, "description": "E.164; enmascarado si no tiene permiso de consultar" },
        "primerUtc": { "type": "string", "format": "date-time" },
        "ultimoUtc": { "type": "string", "format": "date-time" },
        "mensajes": { "type": "integer", "minimum": 1 },
        "ultimaOrdenCodigoId": { "type": ["integer", "null"] },
        "textos": { "type": "array", "maxItems": 20, "items": { "type": "object", "required": ["utc", "tipo"],
          "properties": { "utc": { "type": "string", "format": "date-time" }, "tipo": { "type": "string", "maxLength": 30 }, "texto": { "type": ["string", "null"], "maxLength": 500 } } } },
        "atendidaUtc": { "type": ["string", "null"], "format": "date-time" },
        "atendidaPor": { "type": ["string", "null"] } } } } } }
```
```json
{ "$schema": "https://json-schema.org/draft/2020-12/schema", "$id": "AvisoPago", "type": "object",
  "required": ["nfactura", "estado", "secuencia"], "additionalProperties": false,
  "properties": {
    "nfactura": { "type": "string", "maxLength": 40 },
    "estado": { "enum": ["PENDIENTE", "POR_CONFIRMAR", "CONFIRMADO"] },
    "secuencia": { "type": "string", "maxLength": 40 } } }
```
- Errores de negocio con el formato vigente del panel: HTTP 200/409 `{ success:false, codigo, message }` (decisión 88 del bot); 403 sin permiso con el aviso estándar.
- `Mensajero/Facturas`: `PAGO_ESTADO` ∈ `PENDIENTE | POR_CONFIRMAR | CONFIRMADO`; `PAGO_FORMA` ∈ `EFECTIVO | TRANSFERENCIA | null`.

### 5.2 Eventos nuevos (`SLS_WA_EVENTO.TIPO`)
| Código | Autor | Título en la traza | `datos` |
|---|---|---|---|
| E51 | BOT | Aviso "en ruta" enviado | `{ codigo: "B20", variante: "A"\|"C", asignacionId, plantilla?: string, grupo: [codigoId] }` + `MENSAJE_ID` |
| E52 | BOT | Aviso "en ruta" no enviado | `{ motivo: SIN_PIN\|ASIGNACION_CAMBIADA\|MISMO_MENSAJERO\|BAJA\|NO_PERMITIDO\|FUERA_DE_VENTANA\|DEFINITIVO\|INCIERTO\|TEMPORAL_AGOTADO\|SIN_DESTINO, asignacionId, codigo? }` |
| E53 | INTERNO | Pago confirmado | `{ comprobanteId, total, pago }` + autor (usuario) |
| E54 | BOT | Estado informado al cliente | `{ codigo: "B23", etiqueta, botones: [..] }` |
| E55 | BOT | Coordinación reiniciada | `{ codigo: "B22", devolucionId, rutas: [ {ruta, fecha} ] }` |
| E56 | BOT | Confirmación de ubicación pedida | `{ codigo: "B21" }` |
- Claves de idempotencia: `ruta:{asignacionId}:{codigoId}:E51|E52`, `pago:{codigoId}:E53`. El Historial no copia textos, cuentas ni montos del comprobante.

### 5.3 Migración `037_mensajes_coordinacion_v3` (up/down, repetible, UTF-8 con BOM por los literales `N''`, sin `USE`)
- **Compuerta 51200:** falta la 036 (`SLS_WA_CONFIG.MENU_ACTIVO`) o la 025 (`SLS_WA_PLANTILLA.ESTADO_META`, `sp_SLS_WA_PagoPregunta_Reservar`) o la 026 (`sp_Mensajero_Facturas` con `MENSAJERO_NOMBRE`).
- **Verificar antes de escribir:** si existe un `CHECK` sobre `SLS_WA_PLANTILLA.TIPO` o `PASO` que impida `AVISO_RUTA`/`RA`/`RC`, se amplía en la 037 (no se editan la 018 ni la 019).

```sql
-- Ilustrativo (contrato, no implementación)
ALTER TABLE dbo.SLS_WA_PLANTILLA ADD GENERACION_TEXTOS TINYINT NOT NULL CONSTRAINT DF_SLS_WA_PLANTILLA_GEN DEFAULT (2)
  CONSTRAINT CK_SLS_WA_PLANTILLA_GEN CHECK (GENERACION_TEXTOS BETWEEN 2 AND 9);

CREATE TABLE dbo.SLS_WA_TEXTO (CLAVE VARCHAR(40) NOT NULL, GENERACION TINYINT NOT NULL, TEXTO NVARCHAR(MAX) NOT NULL,
  ORIGEN VARCHAR(12) NOT NULL /* MIGRACION|REVISAR|USUARIO */, ACTUALIZADO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(),
  ACTUALIZADO_POR_ID INT NULL, ACTUALIZADO_POR_NOMBRE NVARCHAR(100) NULL, VERSION ROWVERSION NOT NULL,
  CONSTRAINT PK_SLS_WA_TEXTO PRIMARY KEY (CLAVE, GENERACION),
  CONSTRAINT CK_SLS_WA_TEXTO_CLAVE CHECK (CLAVE IN ('CONFIRMACION','PAGO_PREGUNTA','PAGO_EFECTIVO','PAGO_MENSAJE','COMPROBANTE_ACUSE')),
  CONSTRAINT CK_SLS_WA_TEXTO_LEN CHECK (LEN(TEXTO) BETWEEN 1 AND 4096));

CREATE TABLE dbo.SLS_WA_AVISO_RUTA (CODIGO_ID INT NOT NULL, ASIGNACION_ID INT NOT NULL, DELIVERY_ID INT NULL, TELEFONO_E164 VARCHAR(20) NULL,
  GRUPO_ID UNIQUEIDENTIFIER NULL, LIDER_CODIGO_ID INT NULL,
  ESTADO VARCHAR(14) NOT NULL /* PENDIENTE|ENVIANDO|REINTENTO|ENVIADO|OMITIDO|FALLIDO|INCIERTO, CHECK */,
  VARIANTE CHAR(1) NULL /* A|C */, PLANTILLA VARCHAR(80) NULL, MOTIVO VARCHAR(20) NULL,
  INTENTOS TINYINT NOT NULL DEFAULT 0, LISTO_UTC DATETIME2(3) NOT NULL, PROXIMO_INTENTO_UTC DATETIME2(3) NULL,
  LEASE_HASTA_UTC DATETIME2(3) NULL, INSTANCIA VARCHAR(60) NULL, REGISTRADO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(),
  ENVIADO_UTC DATETIME2(3) NULL, MENSAJE_ID BIGINT NULL, ERROR_CODIGO INT NULL, ERROR_TEXTO NVARCHAR(300) NULL,
  CONSTRAINT PK_SLS_WA_AVISO_RUTA PRIMARY KEY (CODIGO_ID, ASIGNACION_ID));   -- IX (ESTADO, LISTO_UTC), IX (GRUPO_ID)

CREATE TABLE dbo.SLS_WA_PAGO_CONFIRMACION (CODIGO_ID INT NOT NULL PRIMARY KEY, CONFIRMADO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(),
  CONFIRMADO_POR_ID INT NOT NULL, CONFIRMADO_POR_NOMBRE NVARCHAR(100) NOT NULL, NOTA NVARCHAR(300) NULL,
  ULTIMO_COMPROBANTE_ID BIGINT NOT NULL, FACTURA_TOTAL DECIMAL(18,2) NULL, FACTURA_PAGO DECIMAL(18,2) NULL);

CREATE TABLE dbo.SLS_WA_BANDEJA_SIN_ORDEN (ID BIGINT IDENTITY PRIMARY KEY, TELEFONO_E164 VARCHAR(20) NULL, BSUID VARCHAR(150) NULL,
  PRIMER_ENTRANTE_ID BIGINT NOT NULL, ULTIMO_ENTRANTE_ID BIGINT NOT NULL, PRIMER_UTC DATETIME2(3) NOT NULL, ULTIMO_UTC DATETIME2(3) NOT NULL,
  MENSAJES INT NOT NULL DEFAULT 1, ULTIMA_ORDEN_CODIGO_ID INT NULL,
  ATENDIDA_UTC DATETIME2(3) NULL, ATENDIDA_POR_ID INT NULL, ATENDIDA_POR_NOMBRE NVARCHAR(100) NULL, NOTA NVARCHAR(300) NULL,
  CONSTRAINT CK_SLS_WA_BANDEJA_DESTINO CHECK (TELEFONO_E164 IS NOT NULL OR BSUID IS NOT NULL));
-- UX filtrados: (TELEFONO_E164) WHERE ATENDIDA_UTC IS NULL AND TELEFONO_E164 IS NOT NULL; (BSUID) WHERE ATENDIDA_UTC IS NULL AND TELEFONO_E164 IS NULL
```
- **Siembra:** plantillas v3, v3b, `delivery_on_route_pay_v1` y `delivery_on_route_v1` (+ `_PARAM` y `_BOTON`); `SLS_WA_TEXTO` generación 3 (5 claves; `PAGO_MENSAJE` según P-22, §2.1.3). Ninguna fila existente de `SLS_WA_CONFIG` ni de `SLS_WA_PLANTILLA` cambia de valor (solo se añade la columna con su valor por defecto 2).
- **Funciones y SP nuevos:** `fn_SLS_WA_PlantillaEnUso` (TVF en línea), `sp_SLS_WA_Texto_Listar`, `sp_SLS_WA_AvisoRuta_Registrar | _Reclamar | _Contexto | _Resultado`, `sp_SLS_WA_Pagos_Por_Confirmar`, `sp_SLS_WA_Pago_Confirmar` (51220 `NO_EXISTE`, 51221 `NO_POR_CONFIRMAR`, 51222 `YA_CONFIRMADO`; `UPDLOCK, HOLDLOCK`; E53 en la misma transacción; devuelve `DELIVERY_ID` y `NFACTURA` vigentes), `sp_SLS_WA_Bandeja_Registrar | _Listar | _Atender` (51223 `YA_ATENDIDA`).
- **SP redefinidos con `CREATE OR ALTER` desde su última definición (confirmar con `grep` antes de copiar):**
  - `sp_SLS_WA_Orden_Contexto` (025): conjunto 1 añade al final `ASIGNACION_ID`, `MENSAJERO_ID`, `MENSAJERO_NOMBRE`, `PAGO_ESTADO`; conjunto 11 añade `GENERACION_TEXTOS`. No se mueven índices de conjuntos.
  - `sp_SLS_WA_Plantilla_Estado_Aplicar` (025): historial `PLANTILLA_EN_USO` (§2.2.2).
  - `sp_SLS_WA_Plantilla_Listar` (025): `GENERACION_TEXTOS`.
  - `sp_Mensajero_Facturas` (026): añade al final `CODIGO_ID`, `PAGO_ESTADO`, `PAGO_FORMA`, `PAGO_CONFIRMADO_UTC`.
  - `sp_SLS_WA_Coordinacion_Consulta` (022): añade `PAGO_ESTADO` (chip) y los contadores `PAGOS_POR_CONFIRMAR` y `BANDEJA_SIN_ORDEN_ABIERTAS`.
  - `sp_SLS_WA_Alertas` (025): alerta `TEXTO_V3_REVISAR`.
  - `sp_SLS_WA_Purga` (última definición): filas atendidas de la bandeja y avisos cerrados fuera de retención.
  - Volcados actualizados en `mssql_database/Store Procedure/`.
- **Down (compuerta 51291 si `SLS_WA_PAGO_CONFIRMACION` tiene filas, para no perder la auditoría sin exportarla):** restaura las definiciones anteriores de los 7 SP, borra las tablas, funciones, plantillas sembradas no usadas (las usadas se pausan, patrón de la 025), la columna con su `DEFAULT`/`CHECK`. [Seguro] Se pierden los avisos en ruta, la bandeja y los textos v3.
- **Script de casos:** `mssql_database/tests/037_mensajes_coordinacion_v3_casos.sql` en transacción con `ROLLBACK` y `THROW 51037` por caso fallido (§8.3).
- La 037 no se edita una vez aplicada en cualquier entorno, incluida una LocalDB (regla del proyecto).

### 5.4 Contratos C# (firmas ilustrativas, no implementación)
```csharp
public static class GeneracionTextos { public const byte Actual = 2; public const byte V3 = 3; public static byte Activa(IEnumerable<BotPlantillaEstado> plantillas); }
public static class TextosBotV3 { /* B2, B8, B13, B16, B17 (FilaRango), B19, B14, B15, B20(variante), B21, B22, B23 (EstadoCliente), SinBaja(RespuestaBot) */ }
public static class EstadoCliente { public static string Etiqueta(OrdenBot o, CalendarioRutas cal, DateTime ahora); }
public static class ReglasAvisoRuta { public static string Variante(IList<BotAvisoRutaOrden> grupo, bool interruptor); public static string MotivoOmision(BotAvisoRutaContexto c); }
public interface INotificadorMensajero { void PublicarPagoEstado(int deliveryId, string nfactura, string estado); }
```
- `OrdenBot` añade `AsignacionId`, `MensajeroNombre`, `PagoEstado`, `RecoordUtc`, `UbicacionUtc`. `ContextoBot` añade `Generacion` y `TextosV3` (diccionario por clave). `DecisionBot` añade `BandejaSinOrden`. `ReaccionFactura` añade `AvisoRuta` (bool) y `AsignacionId`.

## 6. Seguridad
- **Webhook:** sin cambios en el camino crítico: firma HMAC `X-Hub-Signature-256` contra `WhatsApp_AppSecret` (401 si no coincide) antes de leer el cuerpo, filtro por WABA y número, lista blanca de `event` e idioma, `reason` saneado y truncado a 300.
- **Idempotencia:** entrantes por `message_id`/`wamid` (`UQ_SLS_WA_ENTRANTE_WAMID`, sin cambios); aviso en ruta por `(CODIGO_ID, ASIGNACION_ID)`; pregunta de pago por la reserva atómica existente; confirmación por PK `CODIGO_ID` + `UPDLOCK, HOLDLOCK`; bandeja por `ENTRANTE_ID`; eventos con `CLAVE_IDEMP`.
- **Autorización:**
  - Cola y bandeja: `[ValidarSesion]` + `Autorizado(AccionPanelBot.X)` en el servidor; Cliente y Delivery → 403. `Pago_Confirmar` y `Bandeja_Sin_Orden_Atender` exigen antiforgery (`[ValidarAntiForgeryAjax]`).
  - Hub del mensajero: token firmado (HMAC, nonce, 15 min, comparación en tiempo constante, `TokenListas`) de tipo `Mensajero`; el grupo sale del token, nunca del cliente; sin métodos invocables. Un mensajero solo recibe avisos de sus facturas.
- **Validación de entrada:** `codigoId`/`id` enteros > 0; `nota` ≤ 300 sin caracteres de control (salvo `\n`); acción `RUTAS` en la lista blanca de `IdsInteractivos` con regex `\z` y `CodigoId` comprobado contra el grupo del remitente (regla vigente); textos v3 con el `CHECK` de longitud.
- **XSS:** los textos del cliente en la bandeja y los nombres se escapan con `esc()` en JS; el panel nunca inserta HTML del cliente.
- **Datos personales:** los avisos SignalR solo llevan `nfactura`, `estado` y `secuencia`; teléfonos enmascarados en logs (`DestinoWhatsApp.Enmascarado`); la bandeja muestra el teléfono completo solo con permiso de consultar; purga por `RETENCION_DIAS`.
- **Secretos:** ninguno nuevo. Se reutiliza `SignalR_ListasTokenKey` (en `_secrets`); token de Meta en cabecera `Authorization` con `appsecret_proof`; nada en el código, el ADR ni el repositorio.
- **Gobernanza Nivel 3:** (1) las plantillas "en ruta" fuera de la ventana tienen **costo por envío**: solo se usan si el dueño las crea y Meta las aprueba (D-03); (2) la migración 037 se aplica con la aprobación del dueño en cada entorno; su `down` tiene compuerta si hay confirmaciones de pago; (3) crear la v3/v3b en Meta lo hace el dueño.

## 7. Plan de implementación
**Antes de empezar:** `git pull --tags` en `development`; revisar el cambio local sin commit de `CapaPresentacionAdmin/Startup.cs` con el dueño (no mezclarlo con esta rama). Rama `feat/162-mensajes-coordinacion-v3` (worktree propio). No se hace commit ni push sin autorización del dueño.

### 7.1 `backend-dev`
| # | Tarea | Archivos |
|---|---|---|
| B1 | Migración 037 up/down (§5.3), volcados de SP y script de casos; ciclo `validate → up → down → up` en LocalDB descartable | `mssql_database/migrations/037_mensajes_coordinacion_v3.up.sql`, `.down.sql`, `mssql_database/tests/037_mensajes_coordinacion_v3_casos.sql`, `mssql_database/Store Procedure/*` |
| B2 | Entidades: `BotPlantillaEstado`/`BotPlantilla` (`GeneracionTextos`), `BotOrden` (asignación, mensajero, pago, `RecoordUtc`), DTOs de texto, aviso en ruta, pago por confirmar, bandeja, `AvisoPago` | `CapaEntidad/WhatsAppBot/*`, `CapaEntidad/Mensajero.cs` |
| B3 | Capa de datos: llamadas a los SP nuevos y columnas nuevas | `CapaDatos/CD_WhatsAppBot*`, `LlamadasBot`, `CD_Mensajero` |
| B4 | Puras: `GeneracionTextos`, `TextosBotV3` (incluye `FilaRango`, `SinBaja`, `EstadoCliente`), `EstadoCliente.Etiqueta`, `ReglasAvisoRuta`, fuentes `DIA_ENTREGA_T1`, `HORARIO_T1`, `MENSAJERO_PRIMER_NOMBRE` en `VariablesPlantilla`, `SelectorPlantilla.ElegirAviso`, acción `RUTAS` en `IdsInteractivos` | `CapaNegocio/WhatsAppBot/*` (archivos nuevos `GeneracionTextos.cs`, `TextosBotV3.cs`, `EstadoCliente.cs`, `ReglasAvisoRuta.cs`) |
| B5 | `MaquinaBot`: generación en `ContextoBot`; texto libre §2.9 (B23, bandeja, `MENU_ACTIVO` solo en gen 2); `RUTAS`; R2 en reinicio → B21; `MISMA`/`OTRA` en reinicio; textos v3 en todas las respuestas | `MaquinaBot.cs` |
| B6 | `ReaccionesFactura`: `AvisoB4b` solo gen 2; `AvisoRuta` + `AsignacionId` en ASIGNADA | `ReaccionesFactura.cs` |
| B7 | `ProcesadorOrden`: generación por pasada; `AvisoRuta_Registrar` en la reacción; reinicio B22 (§2.10); T1 con `dia_entrega`; B6/B6U/B7 sin baja en gen 3 | `ProcesadorOrden.cs`, `ConstructorPlan.cs`, `PlanificadorOrden.cs` |
| B8 | `ProcesadorAvisoRuta` + paso `AVISO_RUTA` en `BotDespachador` (dentro de `Activo`, tras `PAGO_INFO`) con reintento temporal único | `ProcesadorAvisoRuta.cs` (nuevo), `BotDespachador.cs` |
| B9 | `ProcesadorEntrada`: sin `TrasConfirmacionAsync` en gen 3; `Bandeja_Registrar`; textos v3 de B14/B15/B19 en `ProcesadorPagoInfo`, `ProcesadorPreguntaPago` y `ComprobantesPago`; publicar `POR_CONFIRMAR` tras `GUARDADO` | `ProcesadorEntrada.cs`, `ProcesadorPagoInfo.cs`, `ProcesadorPreguntaPago.cs`, `ComprobantesPago.cs` |
| B10 | Cache de plantillas y textos por tick invalidada por `PublicarConfig()` | `CN_WhatsAppBot.cs`, `AdaptadoresBot.cs` |
| B11 | Hub y publicador: `MensajeroHub`, `AutorizarMensajeroAttribute`, `NotificadorMensajeroSignalR`, `INotificadorMensajero`, cableado en `ArranqueBot`; `Startup.cs` solo si hace falta (el hub se descubre por `MapSignalR`) | `CapaPresentacionAdmin/Hubs/*`, `CapaPresentacionAdmin/Infraestructura/*` |
| B12 | Controladores: `Pagos_Por_Confirmar`, `Pago_Confirmar`, `Bandeja_Sin_Orden`, `Bandeja_Sin_Orden_Atender` (+ `AccionPanelBot`, `PermisosPanelBot`); `Mensajero/Tiempo_Real_Token`; campos nuevos en `Configuracion` y `Plantillas`; rutas en `_ConfiguracionRutas.cshtml` | `WhatsAppBotController.cs`, `MensajeroController.cs`, `Views/Shared/_ConfiguracionRutas.cshtml` |
| B13 | CI: añadir los tests nuevos a la lista de `csc` del workflow | `.github/workflows/backend-iis-deploy.yml` |

### 7.2 `frontend-dev` (después de B2 y B12)
| # | Tarea | Archivos |
|---|---|---|
| F1 | Consulta del bot: botones con contador "Pagos por confirmar (n)" y "Mensajes sin orden (n)"; `<dialog>` con la cola (comprobantes, total, pago, por cobrar, mensajero, "Confirmar" con SweetAlert de confirmación y nota opcional) y con la bandeja ("Marcar atendida"); refresco con `cambioMarca` | `Js/WhatsAppBot/WA_Pagos.js` (nuevo, UMD puro + capa jQuery), `WA_Panel.js`, `Views/Home/_Home_A_Delivery_Consulta.cshtml`, `CSS/WhatsAppBot/WhatsAppBot.css` |
| F2 | Chip de pago en la Consulta (`PAGO_ESTADO`) que no compite con la marca única | `Js/WhatsAppBot/WA_Chips.js` |
| F3 | Traza: E51–E56 y B20–B23 en el catálogo | `Js/WhatsAppBot/WA_Traza.js` |
| F4 | Opciones > Bot WhatsApp: indicador "Textos en uso: versión N", textos v3 de solo lectura en `<details>`, v2 deshabilitados con el aviso cuando la 3 está en uso, columna "Generación" en Plantillas | `Js/WhatsAppBot/WA_Config.js`, `WA_Config_Panel.js` |
| F5 | Mis entregas: chip de pago (`aria-live`), conexión a `mensajeroHub` con token, renovación, recarga en `visibilitychange` y al reconectar; script SignalR antes de `Mensajero.js` | `Js/Mensajero/Mensajero.js`, `Js/Mensajero/Mensajero_Pago.js` (nuevo, UMD puro), `Views/Delivery/Mensajero.cshtml`, `CSS/Mensajero/Mensajero.css`, csproj |
| F6 | WCAG 2.1 AA (§3) | — |
| F7 | Novedades (§7.4) | `Js/Notas_Version.js`, `Js/Tutor.js` |

### 7.3 `qa-engineer`
| # | Tarea |
|---|---|
| Q1 | Pruebas de §8 (C#, node y SQL) y regresión completa |
| Q2 | `npx modern-web-guidance@latest legacy-scan .` sin patrones obsoletos nuevos sin justificar (HV-FE-001) |
| Q3 | README: versión menor, registro de cambios y número de pruebas; tests de novedades (`Tests/Notas`, `Test_Notas*`) sin fijar el número de versión |
| Q4 | XML doc de las clases puras nuevas y JSDoc de `WA_Pagos`, `Mensajero_Pago` |
| Q5 | Prueba manual en development (navegador interno, usuario de prueba) del recorrido completo con la generación 3 forzada en LocalDB/development (v3 marcada `APPROVED` con `Estado_Aplicar @Origen='CONSULTA'` solo en desarrollo) |
| Q6 | Informe `QA - Rediseno mensajes de coordinacion v3` en la memoria del proyecto |

**Commit y PR:** un PR hacia `development` con `feat(whatsapp-bot): mensajes de coordinacion v3 (#162)` (versión menor por el CI). Ajustes posteriores al release como `docs(...)` o `chore(...)`. Sin atribución automática ni referencias a la memoria local en GitHub.

### 7.4 Novedades (borrador; validar con `validar-nota.mjs --proyecto` hasta 0 infracciones)
- `Notas_Version.js`, entrada nueva con `para: ["Interno"]` salvo indicación:
  - Mejorado: el primer mensaje al cliente indica el día de la entrega. Dónde: Bot WhatsApp.
  - Mejorado: la lista de horarios muestra el día en cada opción. Dónde: Bot WhatsApp.
  - Mejorado: el aviso para darse de baja aparece solo en el primer mensaje. Dónde: Bot WhatsApp.
  - Nuevo: el cliente recibe un aviso cuando su orden sale con el mensajero y ahí elige cómo pagar. Dónde: Bot WhatsApp.
  - Mejorado: menos mensajes al cliente: se quitan el aviso de almacén y la mención del mensajero al enviar la ubicación. Dónde: Bot WhatsApp.
  - Nuevo: lista de pagos por confirmar para validar las transferencias; el mensajero ve la confirmación al momento. Dónde: Panel y vista del mensajero.
  - Mejorado: si el cliente escribe, el bot le indica el estado de su orden y le ofrece opciones. Dónde: Bot WhatsApp.
  - Nuevo: si escribe un cliente sin órdenes en curso, la conversación pasa directo al personal para que le responda. Dónde: Bot WhatsApp.
  - Mejorado: si una entrega no se pudo completar, el bot vuelve a coordinarla con el cliente. Dónde: Bot WhatsApp.
  - Mejorado: todos los mensajes nuevos al cliente usan el trato de usted y son más cortos. Dónde: Bot WhatsApp.
  - `para: ["Delivery", "Interno"]`: Nuevo: ves al momento si la transferencia de tu entrega ya fue confirmada. Dónde: Mis entregas.
- Nota: los cambios al cliente solo se ven cuando Meta apruebe la T1 v3; conviene que la nota diga "cuando se active la nueva plantilla" si el dueño publica antes de la aprobación (D-12).
- `Tutor.js`: nuevas claves de `NOVEDADES.Interno` y `NOVEDADES.Delivery` (sin fijar el valor en las pruebas).
- README: versión menor, registro de cambios, número de pruebas.

## 8. Plan de pruebas

### 8.1 C# (archivos nuevos registrados en `Main` y en el `csc` del workflow)
**`Tests/WhatsAppBot/BotMensajesV3Tests.cs`**
- `GeneracionTextos.Activa`: v3 `PENDING` → 2; `APPROVED` → 3; `APPROVED` + pausa manual → 2; `REJECTED`/`PAUSED`/`DISABLED`/`PAUSA_ERROR` → 2; v3 rechazada y v3b aprobada → 3; sin T1 → 2.
- `DIA_ENTREGA_T1`: sábado 12/12 19:42 con R1 del 13/12 → "mañana domingo 13/12"; 09:40 con R3 del mismo día → "hoy sábado 12/12"; domingo 13/12 19:00 con lunes feriado → "el martes 15/12". `HORARIO_T1` compuesto.
- T1 v3: 4 parámetros del cuerpo en orden, `customer_name` en el encabezado igual que la v2, botones Sí/No, siembra coincide con la spec 3.1 (lectura del archivo de la 037).
- `FilaRango`: `Dom 13/12 · 3:30–6:30 PM` (24), `Dom 13/12 · 6:00–9:00 PM`, `Dom 13/12 · 1:30–4:30 PM`; R1 → `Dom 13/12 · 11:30 AM` + "Hasta las 2:30 PM"; barrido de salidas 06:00–21:00 cada 5 min × duraciones 30–360 → título ≤ 24, descripción ≤ 72, día y rango completos; abreviaturas con tilde.
- Literales v3 byte a byte con la spec (B2 3.8, B16 3.3, B19 3.5, B14 3.9, B15 3.6, B20 A/C 3.4, B23 3.7); 0 "BAJA" en todos los mensajes v3 salvo la T1; 0 palabras de tú de la lista de HU-15 en los textos nuevos.
- `TextosBot` sin cambios: hash de los literales v2 igual al de `development` (protección HU-15).
- `SinBaja` en B6, B6U, B7, B8, B11, B13: mismo texto, sin pie ni línea.
- P-22: valor guardado igual al por defecto → 4 reemplazos exactos; valor editado → constante v3 + `ORIGEN = REVISAR`.
- `MaquinaBot` gen 3: texto libre sin ubicación → B23 "Pendiente de su ubicación" + 3 botones; con ubicación → "Cambiar ubicación"; `EN_RUTA` → solo "Pedir ayuda"; pausa → etiqueta de ayuda sin botones; varias órdenes → líneas por comercio, sin entregadas; agrupadas → 1 línea; `MENU_ACTIVO = 0` → B23 igual; 2 textos en 10 min → 1 B23; sin órdenes → 0 respuestas + `BandejaSinOrden`; todas entregadas → 0 M13 + bandeja; 0 estados internos ni "almacén" en etiquetas (barrido de estados); ruta asignada ya pasada → etiqueta con la siguiente ruta elegible.
- Gen 2 (regresión): B1/M13 y menú apagado como hoy; pin → B16 + B18; B4b con pin y ventana.
- `RUTAS`: con ruta R2 asignada hoy → R3, R4 (+ siguiente hábil si no quedan); sin ruta → `RangosDisponibles`; `UBIC` mantiene `RutaElegida`.
- HU-06: pin válido gen 3 → solo B16 v3, 0 B18, 0 B14.
- HU-10: `ReaccionesFactura` gen 3 → `AvisoB4b = false`; gen 2 → igual que hoy.
- HU-11: B18 antigua + "Efectivo" en gen 3 → B19 v3; "Sí" de una T1 v2 → B2 v3.
- Reinicio: devolución con ventana abierta en horario → B22 + E55, 0 plantillas; fuera de horario → programada a la apertura; ventana cerrada → T2/T3 como hoy; elegir ruta con pin anterior → B21 + E56; `MISMA` → B16 v3; `OTRA` → B2 v3; forma de pago y comprobantes conservados; etiqueta "Pendiente de su ubicación" hasta confirmar.

**`Tests/WhatsAppBot/BotAvisoRutaTests.cs`**
- No pagada + interruptor → variante A con los 2 botones (ids familia P), líneas separadas por un solo `\n`, E51 A + E48.
- Pagada (`TOTAL <= PAGO`) → C, 0 "👁️", 0 "pagar al recibir", 0 "ya está pagada", 0 B18.
- Pregunta ya `ENVIADO` o `PAGO_INFO = ENVIADO` → C. Interruptor apagado → C.
- Sin pin → E52 `SIN_PIN`. Ventana cerrada sin plantilla → E52 `FUERA_DE_VENTANA`, 0 envíos. Con plantilla `RA` aprobada → plantilla A con `courier_name`.
- Sin nombre → "🚚 Su orden está en ruta con nuestro mensajero."; "Juan Pérez" → "Juan".
- 2 órdenes del mismo celular y mensajero → 1 aviso, ≤ 1 pregunta. Reacción procesada 3 veces → 1 aviso. Reasignación a otro mensajero → 2.º aviso C con el nuevo nombre; mismo mensajero el mismo día → E52 `MISMO_MENSAJERO`.
- `TEMPORAL` → 1 reintento; luego E52 `TEMPORAL_AGOTADO`. La orden, la ruta y los montos no cambian.

**`Tests/WhatsAppBot/BotPagoConfirmacionTests.cs`**
- Estado derivado: sin comprobante → PENDIENTE; comprobante `GUARDADO` → POR_CONFIRMAR; confirmación → CONFIRMADO; comprobante posterior → sigue CONFIRMADO.
- `Pago_Confirmar`: Interno con permiso → 200 + E53 + `PublicarPagoEstado` llamado con el `DELIVERY_ID` vigente; sin permiso, Cliente o Delivery → 403; sin antiforgery → rechazo; `PENDIENTE` → 409 `NO_POR_CONFIRMAR`; repetido → 409 `YA_CONFIRMADO`; 0 mensajes al cliente.
- Comprobante con gen 3 → acuse v3; gen 2 → acuse actual.

**`Tests/WhatsAppBot/BotMensajeroTiempoRealTests.cs`**
- Token tipo `Mensajero` abre `mensajeroHub` y no `listasRutaHub`; token `Interno` no abre `mensajeroHub`; alterado, expirado o sin clave → rechazo; invocaciones del cliente → `false`; el grupo usa el id del token; `AvisoPago` sin datos personales; fallo del hub → WARN sin excepción.

**`Tests/WhatsAppBot/BotMigracion037Tests.cs`**
- Par up/down, UTF-8 con BOM, sin `USE`, compuertas 51200/51291, 7 `CREATE OR ALTER`, `CHECK` de `SLS_WA_TEXTO`, siembra de 4 plantillas y 5 textos, ninguna `UPDATE` sobre `SLS_WA_CONFIG` ni sobre filas existentes de `SLS_WA_PLANTILLA`, el down restaura las definiciones previas.

### 8.2 Node
- `Tests/WhatsAppBot/wa-pagos.test.js`: render de la cola y la bandeja (escapado, `aria-live`, contadores, estados vacíos, enlace de comprobante solo con id entero).
- `Tests/Mensajero/mensajero-pago.test.js`: chip por estado (texto y no solo color), aplicación de `pagoEstado` a la factura correcta, descarte de secuencias viejas, sin datos personales.
- `wa-traza.test.js`: E51–E56 y B20–B23. `wa-config.test.js`: indicador de generación, textos v3 de solo lectura, v2 deshabilitados con la 3 en uso. `notas-version.test.js`: notas por texto, ≤ 120 caracteres, `para` correcto, sin términos técnicos.

### 8.3 SQL (`037_..._casos.sql`, transacción con `ROLLBACK`)
- `GENERACION_TEXTOS` por defecto 2 en filas existentes; v3 = 3.
- `Estado_Aplicar` v3 `APPROVED` → `CONFIG_HIST` con `PLANTILLA_EN_USO` v2 → v3; `PAUSED` → v3 → v2; repetido sin cambio → 0 filas nuevas.
- `AvisoRuta_Registrar` dos veces → 1 fila; `Reclamar` agrupa por teléfono y mensajero; `Resultado` idempotente con E51/E52.
- `Pago_Confirmar`: estados y errores 51220–51222; E53 una sola vez; `Pagos_Por_Confirmar` excluye confirmadas.
- `Bandeja_Registrar`: 2 mensajes del mismo teléfono → 1 fila abierta con `MENSAJES = 2`; tras atender, un nuevo mensaje abre otra.
- `Orden_Contexto`: columnas nuevas al final y mismo número de conjuntos; `sp_Mensajero_Facturas` conserva las columnas de la 026.
- P-22: los dos caminos de la siembra de `PAGO_MENSAJE`.
- up → down → up.

### 8.4 Manual con el dueño (development)
- v3 `PENDING`: recorrido completo igual que hoy (textos actuales con su baja).
- v3 aprobada (o forzada en desarrollo): T1 con el día y el pie; No → lista con día; pin → solo agradecimiento; asignar → aviso A; Transferencia → B14 v3 → comprobante → acuse → cola → Confirmar → el mensajero lo ve sin recargar en ≤ 10 s; texto libre en cada estado; cliente sin órdenes → bandeja; devolución → B22 → B21; pausar la v3 → vuelve todo a la versión actual.

## 9. Textos para Meta (los crea el dueño)
**Común:** categoría UTILITY, idioma "Spanish (DOM)" (`es_DO`), variables con nombre, en la WABA de cada entorno. Después de crearlas, verificar la suscripción a `message_template_status_update`.

### 9.1 `delivery_coordination_first_v3` (T1, spec 3.1, literal aprobado)
Encabezado `Hola {{customer_name}}, somos Smart Logistic Solution`; cuerpo, pie y botones exactamente como la spec 3.1. Ejemplos: `Alejandro`, `MANDADOS SLS`, `mañana domingo 13/12`, `11:30 AM`, `2:30 PM`.

### 9.2 `delivery_coordination_first_v3b` (solo si Meta rechaza la v3, D-10)
Mismo encabezado, pie y botones; cuerpo:
```text
👋🚚 Tenemos un paquete de {{company_name}} listo para entregar.

🕒 ¿Estará disponible para recibirlo {{horario}}?

👇 Toque una opción para responder.
```
Ejemplos: `MANDADOS SLS`, `mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM`.

### 9.3 Aviso en ruta fuera de la ventana (solo si el dueño aprueba D-03; tiene costo por envío)
- `delivery_on_route_pay_v1`, botones de respuesta rápida `Efectivo` y `Transferencia`, sin pie:
```text
🚚 Su orden está en ruta con nuestro mensajero {{courier_name}}.
👁️ Notamos que su orden es para *pagar al recibir*. ¿Cómo va a pagar?
```
- `delivery_on_route_v1`, sin botones ni pie:
```text
🚚 Su orden está en ruta con nuestro mensajero {{courier_name}}.
```
Ejemplo: `Juan`.

## 10. Riesgos y consecuencias
**A favor**
- [+] Activación y reversión automáticas y atómicas, con un solo punto de verdad (la T1 en uso); "Pausar la v3" es el interruptor de todo el rediseño.
- [+] 0 cambios en textos, columnas, constantes o migraciones existentes (HU-15).
- [+] La pregunta de pago reutiliza la reserva y la elección existentes (ADR 009) y la compuerta de comprobantes no cambia (ADR 007).
- [+] Estado de pago exacto sin sincronización; tiempo real con la infraestructura SignalR ya desplegada.
- [+] Menos mensajes por orden (sin B4b, sin B18 tras el pin, sin pies repetidos).

**En contra / riesgos**
| Riesgo | Nivel | Mitigación |
|---|---|---|
| Todo depende de que Meta apruebe la T1 v3 | [Seguro] | v3b pre-sembrada (plan B sin despliegue); botón "Comprobar en Meta" si el webhook no llega |
| Si la suscripción al webhook de plantillas falta en un entorno, la v3 no se activa sola | [Probable] | Verificarla al crear la plantilla; "Comprobar en Meta" |
| Órdenes en curso que solo recibieron la T1 v2 (sin pie) pasan a mensajes sin línea de baja | [Probable] | "BAJA" escrita sigue funcionando; afecta solo a la transición |
| Mezcla de tú y usted (T2/T3 v2 en el reinicio con ventana cerrada, B6/B7 sin cambio de texto) | [Probable] | Won't de la spec; T2/T3 v3 en otra iteración |
| Asignaciones fuera de la ventana sin plantilla aprobada: el cliente contra entrega no recibe la pregunta | [Probable] | E52 `FUERA_DE_VENTANA` lo mide; D-03 |
| Costo de las plantillas "en ruta" fuera de la ventana | [Seguro] si se aprueban | Gobernanza: decide el dueño (D-03) |
| Mensajero esperando en la puerta si nadie atiende la cola | [Probable] | Contador visible en el panel; medir comprobante → confirmación |
| Clientes sin órdenes sin respuesta si nadie mira la bandeja; no se puede responder desde el panel | [Probable] | Contador en el panel; respuesta por el canal habitual; responder desde el panel en otra iteración |
| Comprobante con monto distinto al de la factura | [Probable] | Quien confirma ve total, pago y por cobrar; sin comparación automática |
| Etiqueta "Programada" desfasada si el paquete llega tarde | [Probable] | Se recalcula con la siguiente ruta elegible; nunca se muestra una ruta pasada |
| La 037 redefine 7 SP: conflicto con otra rama que los toque | [Probable] | Partir de la última definición con `grep`; renumerar antes de aplicar en un entorno compartido |
| Cambio local sin commit en `Startup.cs` | [Probable] | Revisarlo con el dueño antes de empezar |
| La hora de RD y el "mañana" del `dia_entrega` en el cambio de día (23:59 → 00:00) | [Probable] | Se calcula con la hora de RD del envío real (tras la segunda comprobación) |
| [Especulando] Meta podría considerar la variable `courier_name` (nombre de persona) como dato sensible al revisar la plantilla | [Especulando] | Alternativa: plantilla sin nombre ("con nuestro mensajero") |

## 11. Decisiones que requieren la aprobación del dueño
| # | Decisión | Propuesta |
|---|---|---|
| **D-01** | Mecanismo de activación y vuelta atrás (P-04) | Generación derivada de la T1 en uso: aprobar la v3 activa todo; si Meta la pausa o rechaza, o el dueño la pausa, todo vuelve a la versión actual automáticamente |
| **D-02** | Formato de filas de la lista (P-01) | Opción a: formato pedido cuando cabe; si no (R1), `Dom 13/12 · 11:30 AM` + descripción `Hasta las 2:30 PM` |
| **D-03** | Aviso en ruta fuera de la ventana (HU-12, P-06) — **gasto > $0** | 2 plantillas UTILITY (A con botones, C sin botones), sin pie BAJA, fuera del tope de 3 y del límite diario, 1 por asignación. Sin ellas: no se envía y queda registrado |
| **D-04** | Textos nuevos del reinicio (HU-19) | B22 "No pudimos completar la entrega de su paquete de {empresa}. Elija un nuevo horario para recibirlo:" y B21 "¿Le entregamos en la misma ubicación que nos compartió?" (Sí, misma ubicación / Otra ubicación). Alternativa sin B21: pedir el pin de nuevo con B2 |
| **D-05** | Confirmación de transferencias (HU-14) | Confirma quien tiene el permiso de asignar delivery o es administrador; sin comparación automática de montos; todos los comprobantes visibles; confirmación por orden; la cola funciona desde el despliegue |
| **D-06** | Respuesta a texto libre | No depende del interruptor del menú B1; como mucho 1 respuesta cada 30 min (intervalo del menú) |
| **D-07** | Reinicio con la ventana cerrada | Plantillas actuales (T2/T3 v2) como hoy; sin plantilla posible, sin coordinación y visible para el personal |
| **D-08** | B14 v3 (P-22) | Partir del valor guardado en cada entorno; si fue editado, texto v3 por defecto + alerta para revisarlo |
| **D-09** | Edición de los textos v3 en Opciones | Solo lectura en esta iteración; edición en la siguiente |
| **D-10** | Plan B de Meta (P-02) | Pre-sembrar `delivery_coordination_first_v3b` (día y rango en una sola variable) para crearla sin despliegue si Meta rechaza la v3 |
| **D-11** | Texto que ve el mensajero (UX pendiente) | "Transferencia por confirmar: espere en la ubicación" / "Pago confirmado" (o pasar por `ux-designer`) |
| **D-12** | Publicación de las novedades | Publicarlas con el despliegue indicando que se activan al aprobarse la nueva plantilla, o esperar a la aprobación |

**Valores por defecto ya resueltos (se confirman al aprobar):** P-05 primer nombre y "con nuestro mensajero" sin nombre; P-11 solo con pin y variante C con el interruptor apagado; P-12 5 min; P-15 nuevo aviso C con el nuevo nombre, 1 por asignación (y no se repite con el mismo mensajero el mismo día); P-16 formato de varias órdenes de 3.7.1 y ruta recalculada si ya pasó; P-18 "No estaré disponible" incluye rutas de hoy aún elegibles, "Pedir ayuda" = flujo actual, "Cambiar ubicación" mantiene la ruta elegida; P-20 10 s; forma de pago y comprobantes se conservan en el reinicio.

ADR listo para la aprobación del dueño.
