---
tipo: adr
proyecto: Smart Logic Solutions
feature: rediseno-mensajes-de-coordinacion-v3
estado: aceptado
fecha: 2026-12-13
aprobado: 2026-12-13
issue: https://github.com/Kelor-Original-Clothing/SLS/issues/162
rama: feat/162-mensajes-coordinacion-v3
tags: [smart-logic-solutions, adr]
---

# ADR 014 - Rediseño de los mensajes de coordinación (v3)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Rediseno mensajes de coordinacion v3|Spec - Rediseno mensajes de coordinacion v3]] (rev. 3.3, APROBADA 13/12/2026) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 009 - T1 con Si o No y pregunta de forma de pago|ADR 009]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 010 - Delivery Iniciar viaje y WhatsApp|ADR 010]] · Issue GitHub #162 · Rama `feat/162-mensajes-coordinacion-v3` (desde `development`, v2.15.3)

> **Estado: ACEPTADO por el dueño el 13/12/2026, con cambios** (ver §11 e Historial). Si este ADR y la spec no coinciden en un texto, vale la spec, salvo en lo que el dueño decidió al aprobar este ADR (§11), que prevalece.
>
> **Idea central:** una "generación de textos" (2 = actual, 3 = nueva) que **se deriva de la T1 en uso**. La T1 v3 se siembra con `GENERACION_TEXTOS = 3`; en cuanto Meta la aprueba, el selector existente la elige y, en el mismo instante, todo el bot pasa a la generación 3. Si Meta la pausa o la rechaza, o el dueño la pausa, el selector vuelve a la v2 y todo regresa a la generación 2. No hay interruptor aparte que sincronizar.

## Historial
| Fecha | Versión | Cambio |
|---|---|---|
| 13/12/2026 | rev. 1 | PROPUESTO con decisiones D-01 a D-12 |
| 13/12/2026 | rev. 2 | **ACEPTADO** con cambios del dueño: D-02 formato único de filas `Dom 13/12 3:30-6:30 PM`; D-03 sin plantillas "en ruta" (fuera de la ventana no se envía y se registra); D-04 descartado: sin B21 ni B22, la orden devuelta reinicia la coordinación desde el principio como una orden nueva (D-07 absorbido); D-06 cambia: la respuesta de estado B23 respeta el interruptor del menú automático; bandeja "Mensajes sin orden" descartada (sin respuesta y nada entra al sistema); resto aprobado tal cual. Retirados del diseño, de la migración 037 y del plan: plantillas `delivery_on_route_*`, selector `ElegirAviso`, fuente `MENSAJERO_PRIMER_NOMBRE`, B21, B22, E56, tabla `SLS_WA_BANDEJA_SIN_ORDEN` con sus SP, endpoints y pantalla |

## 1. Contexto

### 1.1 Historias cubiertas
| HU | Prioridad | Dónde |
|---|---|---|
| HU-01 T1 v3 con el día | Must | §2.2, §2.3 |
| HU-02 Convivencia v2/v3 y activación automática | Must | §2.2 |
| HU-03 Lista de rutas con el día | Must | §2.5 |
| HU-04 Línea de baja solo en el pie de la T1 v3 | Must | §2.1, §2.4 |
| HU-05 Agradecimiento sin mensajero | Must | §2.4 |
| HU-06 Sin pregunta de pago tras el pin | Must | §2.11 |
| HU-07 / HU-08 Aviso "en ruta" (variantes A y C) | Must | §2.6 |
| HU-09 Efectivo, Transferencia y comprobantes | Must | §2.6, §2.7 |
| HU-10 Silencio al llegar al almacén | Must | §2.8 |
| HU-11 Órdenes en curso | Must | §2.2.4 |
| HU-12 Plantilla "en ruta" fuera de la ventana | **Won't (D-03)** | §2.6.4: no se crea; el caso se registra |
| HU-13 Novedades y versión | Must | §7.4 |
| HU-14 Confirmación de transferencias | Must | §2.7 |
| HU-15 Versiones nuevas sin tocar las actuales | Must | §2.1 |
| HU-16 Texto libre: estado o silencio | Must | §2.9 (ajustada por D-06 y por el descarte de la bandeja) |
| HU-17 B2 con emojis y sin baja | Should | §2.4 |
| HU-18 B14 sin la pregunta redundante | Should | §2.4, §2.1.3 |
| HU-19 Reinicio tras una entrega no completada | Must | §2.10 (ajustada por D-04: reinicio como orden nueva) |

### 1.2 Paso 0 (memoria)
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas). Se aplica en §3. Ningún patrón invalidado coincide con este diseño.
- [Seguro] Decisión global "sin esperas largas ni sondeos": **no se sondea a Meta**. Se usa el webhook y, como respaldo manual, el botón "Comprobar en Meta" existente.
- [Seguro] Regla del proyecto: nunca editar una migración aplicada. Todo va en la migración nueva **037**.

### 1.3 Estado verificado en el código (rama `development`, v2.15.3)
- [Seguro] **Selector de plantilla:** `SelectorPlantilla.Elegir` toma la plantilla del paso, tipo `COORDINACION`, activa y con `ESTADO_META` nulo o `APPROVED`, por `PRIORIDAD` descendente y después por nombre. La v2 de la T1 tiene `PRIORIDAD = 10`.
- [Seguro] **Webhook de estado de plantillas ya implementado:** `ProcesadorWebhook.ProcesarEstadoPlantillaAsync` atiende `message_template_status_update`, llama a `sp_SLS_WA_Plantilla_Estado_Aplicar` (025) y publica `PublicarConfig()`.
- [Seguro] **Textos en código:** `TextosBot` es estático. `LineaBaja` (usted) va en el cuerpo de B2/B8 y como pie en B1, B13; `LineaBajaTuteo` es el pie de B6, B6U, B7, B11, B17 y B18.
- [Seguro] **Textos en la base:** `SLS_WA_CONFIG.CONFIRMACION_TEXTO`, `PAGO_PREGUNTA_TEXTO`, `PAGO_EFECTIVO_TEXTO` (025), `PAGO_MENSAJE_TEXTO`, `COMPROBANTE_ACUSE_TEXTO` (022). NULL = constante de `TextosBot`.
- [Seguro] **Menú B1 apagable:** la 036 añadió `SLS_WA_CONFIG.MENU_ACTIVO` (0 por defecto). Con el menú apagado, `MaquinaBot.MenuONada` registra E13 `MENU_APAGADO` y no responde.
- [Seguro] **Texto libre sin órdenes:** `MaquinaBot.Decidir` deja `Advertencia = "SIN_FACTURA"` si el teléfono no tiene órdenes; si todas están cerradas responde **M13** (1 cada 30 min).
- [Seguro] **ASIGNADA:** `ReaccionesFactura` pasa la orden a `EN_RUTA` sin mensaje. B4b sale al pasar a `PENDIENTE` con pin y ventana abierta.
- [Seguro] **Relación orden–mensajero:** `DELIVERY_ASIGNACION` (PK identity `CODIGO_ID`, `DELIVERY_ID`, `NFACTURA nchar(20)`, `TIPO`, `ESTADO = 'ASIGNADA'`, `EMPRESA_ID`); cada asignación crea una fila nueva. El nombre está en `DELIVERY.NOMBRE`; `sp_Mensajero_Facturas` (026) ya lo une.
- [Seguro] **Recoordinación tras devolución:** `ProcesadorOrden.RecoordinarAsync` (B11 con ventana abierta; T1/T2/T3 con ventana cerrada; tope agotado → `SIN_COORDINACION / DEVOLUCION_SIN_CONTACTO`; plazo vencido → `PLAZO_48H`). Fija `RECOORD_UTC`.
- [Seguro] **SignalR 2 ya existe:** `Startup.cs` mapea `/signalr`; `ListasRutaHub` solo servidor → cliente, autorizado por `AutorizarListasAttribute` con token firmado `TokenListas` (15 min, clave `SignalR_ListasTokenKey` en `_secrets`) que solo acepta `Interno`.
- [Seguro] **Vista del mensajero:** `Mensajero.js` carga `GET Mensajero/Facturas` sin tiempo real.
- [Seguro] **Eventos:** el último código usado es E50. Este ADR usa E51 a E55.
- [Seguro] **Última migración:** 036. La siguiente es **037**.
- [Probable] `CapaPresentacionAdmin/Startup.cs` aparece **modificado y sin commit** en `development`. Revisarlo con el dueño antes de tocarlo (§7).
- [Seguro] **Anexo del ADR 009 desfasado** respecto de la T1 v2 en Meta (encabezado con "somos Smart Logistic Solution" y "👋🚚"). Se anota aquí; el ADR 009 no se modifica.

## 2. Decisión

### 2.0 Vista general
```mermaid
flowchart TD
    META[Meta: message_template_status_update] -->|APPROVED v3| EA[sp_SLS_WA_Plantilla_Estado_Aplicar 037<br/>+ historial PLANTILLA_EN_USO]
    BTN[Botón Comprobar en Meta] --> EA
    EA --> SEL{SelectorPlantilla T1}
    SEL -->|v3 o v3b APPROVED y activa| G3[GeneracionTextos = 3]
    SEL -->|v3 PENDING/REJECTED/PAUSED o pausa manual| G2[GeneracionTextos = 2]
    G2 --> T2X[TextosBot actual + columnas actuales<br/>comportamiento de hoy]
    G3 --> T3X[TextosBotV3 + SLS_WA_TEXTO gen 3]
    T3X --> F1[T1 v3 con dia_entrega y pie BAJA]
    T3X --> F2[B17 v3 con día en filas, B2 v3, B16 v3, sin BAJA]
    T3X --> F3[Sin B18 tras el pin, sin B4b]
    T3X --> F4[Aviso en ruta B20 al asignar, solo con ventana abierta]
    T3X --> F5[Texto libre: B23 si MENU_ACTIVO; si no o sin órdenes, silencio]
    T3X --> F6[Devolución: reinicio como orden nueva]
    F4 --> PAGO[Efectivo B19 v3 / Transferencia B14 v3 → comprobante → acuse v3]
    PAGO --> COLA[Cola Pagos por confirmar] --> HUB[mensajeroHub: pagoEstado en tiempo real]
```

### 2.1 Versionado de textos (HU-15)

#### 2.1.1 Generación de textos derivada de la T1 en uso (D-01)
- Nueva columna `SLS_WA_PLANTILLA.GENERACION_TEXTOS TINYINT NOT NULL DEFAULT 2` (`CHECK` 2–9). Las filas existentes quedan en 2.
- Función pura nueva `GeneracionTextos.Activa(plantillas)`: aplica `SelectorPlantilla.Elegir(plantillas, "T1")` y devuelve su `GeneracionTextos`; si no hay T1 elegible, devuelve **2**.
- La generación se calcula **en cada decisión** (entrada del cliente, pasada de la orden, aviso en ruta, reintentos) con las plantillas del conjunto 11 de `sp_SLS_WA_Orden_Contexto` (se le añade la columna). Cache como mucho de un tick, invalidada con `PublicarConfig()`.
- `ContextoBot`, `Pasada` (ProcesadorOrden), `ProcesadorPagoInfo`, `ProcesadorPreguntaPago` y el nuevo `ProcesadorAvisoRuta` reciben la generación; cada punto que hoy llama a `TextosBot.X(...)` elige entre `TextosBot.X` (2) y `TextosBotV3.X` (3).
- Consecuencia: activación **atómica y automática** (HU-02, HU-15) y vuelta atrás también (P-04, §2.2.3).

#### 2.1.2 Textos que hoy están en código
- Clase estática nueva **`TextosBotV3`** junto a `TextosBot`. **No se edita ninguna constante ni método existente de `TextosBot`** (HU-15).
- `TextosBotV3` no usa `LineaBaja` ni `LineaBajaTuteo`: `Pie = null` y `Solicitud` sin la línea (HU-04).
- Versiones v3 "sin baja" de mensajes cuyo texto no cambia (B6, B6U, B7, B8, B13): `TextosBotV3` llama al método v2 y quita el pie o la línea final (`SinBaja(r)`, pura, probada).
- B1 no tiene versión v3 (la sustituye B23, §2.9). B11 no se usa en la generación 3 (§2.10).

#### 2.1.3 Textos que hoy están en la base
- Tabla nueva **`SLS_WA_TEXTO`** con PK `(CLAVE, GENERACION)`. Las columnas actuales de `SLS_WA_CONFIG` **no se tocan** y siguen siendo la generación 2.
- La 037 siembra la generación 3 de 5 claves (literales de la spec, `N''`, UTF-8 con BOM):

| CLAVE | Mensaje | Texto v3 (spec) |
|---|---|---|
| `CONFIRMACION` | B16 | 3.3 |
| `PAGO_PREGUNTA` | 2.ª línea del aviso en ruta, variante A | 3.4, línea "👁️ Notamos…" |
| `PAGO_EFECTIVO` | B19 | 3.5 |
| `PAGO_MENSAJE` | B14 | 3.9, derivado según P-22 |
| `COMPROBANTE_ACUSE` | B15 | 3.6 |

- Lectura: `sp_SLS_WA_Texto_Listar @Generacion` y cache por tick. Si falta una fila de la generación 3, se usa la constante equivalente de `TextosBotV3` (una prueba verifica que coincide con la siembra). **Nunca** se cae a un texto de la generación 2.
- **P-22 / D-08 (aprobado):** la 037 parte del valor guardado en cada entorno (`ISNULL(PAGO_MENSAJE_TEXTO, constante v2)`) y aplica solo los 4 reemplazos exactos de la tabla 3.9. Si alguno de los 4 fragmentos no aparece exactamente una vez, siembra `TextosBotV3.FormasDePagoPorDefecto`, marca `ORIGEN = 'REVISAR'` y aparece la alerta `TEXTO_V3_REVISAR`. La migración imprime qué camino tomó, sin volcar el texto.

#### 2.1.4 Textos v3 en Opciones (D-09, aprobado)
- Opciones > Bot WhatsApp **muestra** los textos v3 en solo lectura y el indicador "Textos en uso: versión 2/3". Con la generación 3 en uso, las áreas de texto v2 se deshabilitan con el aviso "Esta versión ya no se usa". Sin endpoint de edición de textos v3 en esta iteración.

### 2.2 T1 v3 y activación automática (HU-01, HU-02, HU-11)

#### 2.2.1 Registro de la plantilla
La 037 siembra en `SLS_WA_PLANTILLA` (más `_PARAM` y `_BOTON`):

| Plantilla | Paso | Prioridad | Generación | HEADER | BODY (orden ← fuente) | Botones |
|---|---|---|---|---|---|---|
| `delivery_coordination_first_v3` | T1 | 20 | 3 | `customer_name` ← `CLIENTE_NOMBRE_SALUDO` | `company_name` ← `EMPRESA_O_GRUPO`, `dia_entrega` ← **`DIA_ENTREGA_T1`** (nueva), `rango_inicio` ← `RANGO_INICIO`, `rango_fin` ← `RANGO_FIN` | 0 `DISPONIBLE_SI` "Sí", 1 `DISPONIBLE_NO` "No" |
| `delivery_coordination_first_v3b` (plan B, D-10) | T1 | 19 | 3 | igual | `company_name`, `horario` ← **`HORARIO_T1`** (nueva) | igual |

- Ambas: `TIPO = 'COORDINACION'`, `IDIOMA = 'es_DO'`, `CATEGORIA_ESPERADA = 'UTILITY'`, `ESTADO_META = 'PENDING'`, parámetros con nombre. El pie es estático.
- **v3b** queda en `PENDING` y solo se usa si el dueño la crea en Meta (plan B). `FiltrarAlertasPausa` ya descarta la alerta de una plantilla pendiente que no es la única de su paso.
- **Fuentes de variables nuevas (`VariablesPlantilla`, puras):**
  - `DIA_ENTREGA_T1` = regla 3.1.1 con las fechas de RD: `hoy {FechaCorta}`, `mañana {FechaCorta}` o `el {FechaCorta}` (ej. "mañana domingo 13/12").
  - `HORARIO_T1` = `{DIA_ENTREGA_T1} entre las {rango_inicio} y las {rango_fin}`.
- Payload de botones: familia T existente `SLS|T1|{SI|NO}|{ruta}|{yyyyMMdd}` (sin cambios).
- Ventana de pruebas: la T1 v3 siempre lleva el día; la excepción D-A10 del ADR 009 solo afecta a la v2.

#### 2.2.2 Detección de la aprobación
```mermaid
sequenceDiagram
    participant M as Meta
    participant W as Webhook (HMAC)
    participant DB as SQL Server
    participant K as Worker / ProcesadorEntrada
    M->>W: message_template_status_update {event: APPROVED, name: delivery_coordination_first_v3}
    W->>W: firma X-Hub-Signature-256, WABA, lista blanca de event/idioma
    W->>DB: sp_SLS_WA_Plantilla_Estado_Aplicar (037)
    DB->>DB: ESTADO_META = APPROVED + CONFIG_HIST ESTADO_META
    DB->>DB: T1 en uso antes ≠ después → CONFIG_HIST (PLANTILLA_EN_USO, T1, v2 → v3)
    W->>K: PublicarConfig()
    K->>K: siguiente decisión: GeneracionTextos.Activa = 3
```
- Vía principal: el webhook existente (verificar la suscripción a `message_template_status_update` en la app de cada entorno). Respaldo: "Comprobar en Meta" (`@Origen = 'CONSULTA'`).
- **Historial (HU-02):** la 037 redefine `sp_SLS_WA_Plantilla_Estado_Aplicar` (desde la 025) para calcular la T1 en uso antes y después con la regla del selector (`fn_SLS_WA_PlantillaEnUso(@Tipo, @Paso)`, TVF en línea nueva) y, si cambia, insertar en `SLS_WA_CONFIG_HIST` (`ENTIDAD = 'PLANTILLA'`, `CLAVE = 'T1'`, `CAMPO = 'PLANTILLA_EN_USO'`, valores anterior y nuevo, autor "Meta (aviso)" o "Meta (consulta)").

#### 2.2.3 Plan B si Meta rechaza o pausa la v3 (P-02, P-04)
| Caso | Comportamiento automático | Acción del dueño |
|---|---|---|
| Meta **rechaza** la v3 antes de aprobarla | Sigue la v2 y la generación 2 | Crear `delivery_coordination_first_v3b` en Meta (ya sembrada; sin despliegue) |
| v3 aprobada y luego `PAUSED`, `DISABLED`, `REJECTED` o `PAUSA_ERROR` | Vuelve la v2 → generación 2 al instante (textos, pies BAJA, B18 tras el pin, B4b, B11, B1/M13 como hoy) | Ninguna; si Meta reactiva, vuelve sola a la 3 |
| El dueño quiere revertir todo | "Pausar" la v3 en Opciones > Plantillas | — |

#### 2.2.4 Órdenes a medio coordinar al activarse (HU-11)
- La generación se evalúa **en cada envío**, no por orden: desde la aprobación, toda orden en curso recibe textos v3.
- Orden con B18 ya enviada → al asignarse recibe variante C. Orden con pin sin B18 → variante A si no está pagada; C si está pagada.
- Botones de una B18 antigua → B19 v3 / B14 v3. "Sí"/"No" de una T1 v2 → B2 v3 / B17 v3.
- Las T1 v2 ya enviadas no reciben otra T1, salvo un reinicio por devolución (§2.10).

### 2.3 Variables y formato de fechas
- `FechaCorta` existente ("domingo 13/12"). `PrimerNombre` existente para cliente y mensajero.
- Abreviaturas de B17 v3: `Lun, Mar, Mié, Jue, Vie, Sáb, Dom` (constante en `TextosBotV3`).

### 2.4 Mensajes v3 (literales de la spec, sin línea de baja)
| Código | Tipo | Texto | Origen | Cambio respecto a v2 |
|---|---|---|---|---|
| T1 v3 / v3b | Plantilla | 3.1 / §9.2 | Meta | Día, usted, pie BAJA |
| B2 v3 | Solicitud de ubicación | 3.8 | `TextosBotV3` | Emojis, sin baja |
| B8 v3, B13 v3, B6/B6U/B7 v3 | Igual que v2 | — | `TextosBotV3.SinBaja` | Sin baja |
| B16 v3 | Texto | 3.3; con reasignación, B16R + "\n\n" + 3.3 | `SLS_WA_TEXTO.CONFIRMACION` | Sin párrafos del mensajero |
| B17 v3 | Lista | Cuerpo, botón y "Otro día" sin cambios; filas §2.5 | `TextosBotV3` | Día en filas, sin pie |
| B20 | Texto o botones | 3.4 variantes A y C | Línea 1 en `TextosBotV3`; línea 2 en `SLS_WA_TEXTO.PAGO_PREGUNTA` | Nuevo |
| B19 v3 | Texto | 3.5 | `SLS_WA_TEXTO.PAGO_EFECTIVO` | Corto, usted |
| B14 v3 | Texto | 3.9 | `SLS_WA_TEXTO.PAGO_MENSAJE` | 4 cambios de la tabla 3.9 |
| B15 v3 | Texto | 3.6 | `SLS_WA_TEXTO.COMPROBANTE_ACUSE` | Corto |
| B23 | Texto + botones | 3.7 caso 1 (§2.9) | `TextosBotV3` | Nuevo (sustituye a B1 en gen 3, con la misma condición `MENU_ACTIVO`) |

### 2.5 Filas de la lista B17 v3 (HU-03, D-02)
Función pura `TextosBotV3.FilaRango(ruta)` → `{ Titulo, Descripcion }`:
- **Formato único (D-02):** `Titulo = "{Dia} {d/m} {h:mm}-{h:mm} {AM|PM}"`, con el AM/PM **de la hora de fin**, guion corto ASCII `-`, sin "·" y sin ceros a la izquierda en la hora. `Descripcion = null`.
  - Ejemplos: `Dom 13/12 3:30-6:30 PM` (22), `Dom 13/12 6:00-9:00 PM` (22), R1 `Dom 13/12 11:30-2:30 PM` (23).
- [Seguro] Longitud máxima posible: día 3 + espacio + `dd/mm` 5 + espacio + `hh:mm-hh:mm` 11 + espacio + meridiano 2 = **24**. Todas las combinaciones caben.
- Respaldo defensivo (no alcanzable con este formato): si un título pasara de 24, `Titulo = "{Dia} {d/m} {h:mm} {AM|PM}"` y `Descripcion = "Hasta las {fin}"`. Una prueba demuestra que no se activa.
- [Probable] Un rango que cruza el mediodía se lee con el meridiano del fin (`11:30-2:30 PM`); aprobado por el dueño.
- Secciones (D-A9) y reglas de rutas, orden, "Otro día" y elección: sin cambios.

### 2.6 Aviso "en ruta" B20 (HU-07, HU-08, P-05, P-11, P-12, P-15)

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
    PA->>DB: sp_SLS_WA_AvisoRuta_Contexto (revalida EN_RUTA, asignación, baja, permitido, ventana, pagada, pregunta, PAGO_INFO, interruptor)
    alt ventana de 24 h cerrada
        PA->>DB: AvisoRuta_Resultado OMITIDO + E52 FUERA_DE_VENTANA (0 envíos)
    else alguna orden no pagada, sin pregunta ni B14 y con el interruptor encendido
        PA->>DB: sp_SLS_WA_PagoPregunta_Reservar (025, sin cambios)
        PA->>M: B20 variante A [Efectivo SLS|P|lider|EFE] [Transferencia SLS|P|lider|TRF]
        PA->>DB: PagoPregunta_Resultado ENVIADO (E48) + AvisoRuta_Resultado ENVIADO (E51 A)
    else
        PA->>M: B20 variante C (solo línea 1)
        PA->>DB: AvisoRuta_Resultado ENVIADO (E51 C)
    end
```
- **Tabla nueva `SLS_WA_AVISO_RUTA`**, PK `(CODIGO_ID, ASIGNACION_ID)`; `ASIGNACION_ID` = `DELIVERY_ASIGNACION.CODIGO_ID` vigente (fila `ASIGNADA`, `TIPO = 'DELIVERY'`, misma `NFACTURA` y empresa, la más reciente). `Registrar` idempotente (`NOT EXISTS` con `UPDLOCK, HOLDLOCK`): como mucho 1 aviso por asignación.
- **Agrupación:** el reclamo junta filas vencidas del mismo `TELEFONO_E164` y `DELIVERY_ID`; espera `AGRUPACION_ESPERA_SEG` (60 s por defecto). 1 mensaje por grupo, líder = menor `CODIGO_ID`.
- **Paso nuevo `AVISO_RUTA` del tick**, dentro de `if (_opciones.Activo)`, después de `PAGO_INFO` y antes de `COMPROBANTES`. Clase `ProcesadorAvisoRuta` + reglas puras `ReglasAvisoRuta`.
- **Tiempo (P-12 = 5 min):** tick de 30 s + espera de 60 s + 1 reintento temporal a los `REINTENTO_MIN`.

#### 2.6.2 Compuertas (en orden; si una se cumple se registra **E52** con el motivo y no se envía)
| # | Compuerta | Motivo E52 |
|---|---|---|
| 1 | Generación 2 en el momento de la reacción (no se registra fila) | — |
| 2 | Orden sin pin (P-11) | `SIN_PIN` |
| 3 | La orden ya no está `EN_RUTA` o la asignación cambió | `ASIGNACION_CAMBIADA` |
| 4 | Mismo mensajero que el último aviso `ENVIADO` de la orden en el mismo día RD | `MISMO_MENSAJERO` |
| 5 | Baja `TODO` o teléfono no permitido | `BAJA` / `NO_PERMITIDO` |
| 6 | Ventana de 24 h cerrada (D-03: no hay plantilla "en ruta") | `FUERA_DE_VENTANA` |
| 7 | Fallo de Meta (`ClasificadorErroresMeta`) | `DEFINITIVO` / `INCIERTO` / `TEMPORAL_AGOTADO` / `SIN_DESTINO` |

#### 2.6.3 Variante (función pura `ReglasAvisoRuta.Variante`)
- **A** si `PAGO_MENSAJE_ACTIVO = 1` **y** al menos una orden del grupo no está pagada (`TOTAL <= PAGO` falso, ADR 007) **y** esa orden no tiene `PAGO_PREGUNTA = ENVIADO/INCIERTO` ni `PAGO_INFO = ENVIADO` **y** `PagoPregunta_Reservar` reserva al menos una.
- **C** en cualquier otro caso.
- Texto:
  - Línea 1: `🚚 Su orden está en ruta con nuestro mensajero {PrimerNombre(DELIVERY.NOMBRE)}.`; sin nombre: `🚚 Su orden está en ruta con nuestro mensajero.` (P-05).
  - Variante A: línea 1 + `"\n"` + `SLS_WA_TEXTO(PAGO_PREGUNTA, 3)`, botones `Efectivo` / `Transferencia` (familia P existente); la respuesta sigue `sp_SLS_WA_PagoPregunta_Elegir` (E50) con B19 v3 o B14 v3.
  - Variante C: solo la línea 1, sin botones (HU-08).
- **Reasignación a otro mensajero (P-15):** nuevo `ASIGNACION_ID` → nuevo aviso C con el nuevo nombre. Máximo 1 aviso por asignación.
- No cambia el estado de la orden, la ruta, los montos ni la factura.

#### 2.6.4 Fuera de la ventana de 24 h (HU-12, D-03)
- **No se crean plantillas "en ruta".** Motivo del dueño: el bot solo ofrece rutas del mismo día o la primera del día siguiente, y la asignación ocurre minutos antes de salir, así que la conversación casi nunca supera las 24 h.
- Si ocurre, no se envía nada y queda **E52 `FUERA_DE_VENTANA`** en el Historial. El mensajero sigue viendo el estado de pago en su pantalla. P-06 queda sin objeto; sin gasto en Meta.

### 2.7 Estado de pago separado y cola "Pagos por confirmar" (HU-14, D-05)

#### 2.7.1 Modelo
| Estado | Regla (SQL y C#, misma definición) |
|---|---|
| `CONFIRMADO` | Existe fila en `SLS_WA_PAGO_CONFIRMACION` para el `CODIGO_ID` |
| `POR_CONFIRMAR` | No confirmado y existe al menos un `SLS_WA_COMPROBANTE` `GUARDADO` enlazado |
| `PENDIENTE` | Ninguno de los anteriores |

- Estado **derivado**: la orden sigue `EN_RUTA`. `POR_CONFIRMAR` nace en la misma transacción que ya guarda el comprobante (`sp_SLS_WA_Comprobante_Resultado`, 022, **no se redefine**). La compuerta de comprobantes del ADR 007 no cambia.
- **Tabla nueva `SLS_WA_PAGO_CONFIRMACION`** (PK `CODIGO_ID`): `CONFIRMADO_UTC`, `CONFIRMADO_POR_ID`, `CONFIRMADO_POR_NOMBRE`, `NOTA`, `ULTIMO_COMPROBANTE_ID`, `FACTURA_TOTAL`, `FACTURA_PAGO`. Solo inserción.
- **Sin estado RECHAZADO** (fuera de alcance).

#### 2.7.2 Reglas aprobadas (D-05)
- **Quién confirma:** Interno con el permiso de **asignar delivery** o administrador. Nuevas acciones `AccionPanelBot.PagoConfirmar` y `AccionPanelBot.PagosPorConfirmar`; se actualiza la prueba que recorre el enum.
- **Monto:** sin comparación automática; la cola muestra `TOTAL`, `PAGO` y **por cobrar** junto a los comprobantes.
- **Varios comprobantes:** todos listados (el más reciente primero); se confirma **por orden**; un comprobante posterior a `CONFIRMADO` no reabre la cola (queda en la traza, E44).
- **Órdenes agrupadas:** cada orden aparece en la cola; "Confirmar" envía una orden por petición.
- **Disponibilidad:** la cola y el estado del mensajero funcionan desde el despliegue, también con la generación 2.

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
    Note over DB,N: el worker publica también POR_CONFIRMAR al guardar un comprobante
```
- **Hub nuevo `MensajeroHub`** (`[HubName("mensajeroHub")]`), solo servidor → cliente; grupo `mj:{deliveryId}` tomado **del token**.
- **Autorización:** `AutorizarMensajeroAttribute` valida `TokenListas` de tipo `Mensajero`; `AuthorizeHubMethodInvocation` devuelve `false`. Token emitido por `GET /Mensajero/Tiempo_Real_Token` con `UsuarioId = MensajeroDeLaSesion()` y la clave existente `SignalR_ListasTokenKey`. `AutorizarListasAttribute` sigue aceptando solo `Interno`.
- **Publicador:** `NotificadorMensajeroSignalR` (mejor esfuerzo, WARN si falla) e interfaz `INotificadorMensajero` en `CapaNegocio`.
- **Cliente:** `Mensajero.js` con `jquery.signalR-2.4.3.min.js` (ya en `Scripts`), renovación del token y recarga de `Mensajero/Facturas` al reconectar o en `visibilitychange`. Sin tiempo real, funciona igual con la recarga.
- **Textos (D-11, aprobados):** "Transferencia por confirmar: espere en la ubicación" (ámbar, `fa-hourglass-half`) y "Pago confirmado" (verde, `fa-circle-check`). Sin chip con `PENDIENTE`.

### 2.8 Silencio al llegar al almacén (HU-10)
- `ReaccionesFactura.Evaluar` recibe la generación: `AvisoB4b = ventanaAbierta && generacion < 3`. La transición y la asignación de ruta no cambian.

### 2.9 Mensaje libre del cliente (HU-16, D-06, P-16, P-18)

#### 2.9.1 Decisión (cambios en `MaquinaBot`, solo con la generación 3)
| Situación (tras baja, encuesta, pin, botones y comprobante, que no cambian) | Generación 2 (hoy) | Generación 3 |
|---|---|---|
| Teléfono sin órdenes (`SIN_FACTURA`) | WARN, sin respuesta | Igual: sin respuesta |
| Todas las órdenes entregadas, canceladas o `SIN_COORDINACION` | M13 o E13 | **Sin respuesta (0 M13)** |
| Al menos una orden activa o pendiente (incluye `PAUSA_AYUDA` y `DEVUELTA_A_SLS`) con `MENU_ACTIVO = 1` | B1 | **B23** (§2.9.2) |
| Igual con `MENU_ACTIVO = 0` | E13 `MENU_APAGADO`, sin respuesta | **Igual: silencio**, E13 `MENU_APAGADO` (D-06) |
| Tipo no soportado tras B9 | B1 o nada | B23 o nada, con la misma regla de `MENU_ACTIVO` |
- **Cliente sin órdenes activas ni pendientes:** el bot no responde y **no se crea nada nuevo en el sistema** (sin atención, sin bandeja, sin evento de negocio). Solo queda lo técnico que ya existe: la fila de `SLS_WA_ENTRANTE` (necesaria para la idempotencia por `message_id`, purgada por `RETENCION_DIAS`) y el WARN del log. El dueño atiende esas conversaciones desde la app WhatsApp Business del móvil (supuesto de coexistencia, §10).
- **Frecuencia:** como mucho 1 B23 cada `MENU_INTERVALO_MIN` (30 min) por conversación, con `ULTIMO_MENU_UTC`. Los mensajes intermedios quedan como E13 `SIN_RESPUESTA_INTERVALO`. Un botón pulsado siempre se atiende.
- Evento **E54** "Estado informado al cliente" por orden listada.

#### 2.9.2 Texto B23 (función pura `TextosBotV3.EstadoCliente`)
- Una orden: `👋 Hola nuevamente {NOMBRE}. El estado actual de su orden es: {ETIQUETA}.`; sin nombre: `👋 Hola nuevamente. El estado actual de su orden es: {ETIQUETA}.`
- Varias (P-16): `👋 Hola nuevamente {NOMBRE}. El estado actual de sus órdenes es:` + una línea `• {comercio}: {etiqueta}` por orden activa; líneas iguales se unen; máximo 8 líneas y `• y {n} más`. Cuerpo ≤ 1.024.
- **Etiquetas (`EstadoCliente.Etiqueta`, pura, nunca muestra estados internos ni "almacén"):**

| Situación | Etiqueta |
|---|---|
| Sin pin (incluye una orden reiniciada tras devolución que aún no confirmó la ubicación) | `Pendiente de su ubicación` |
| Con pin y ruta asignada o elegida | `Programada para el {FechaCorta} de {inicio} a {fin}` |
| `EN_RUTA` | `En ruta con nuestro mensajero {PrimerNombre}` (sin nombre: `En ruta con nuestro mensajero`) |
| `NO_DISPONIBLE_HOY` sin ruta elegida futura | `Reprogramada para el {FechaCorta(retoma)}` |
| `PAUSA_AYUDA` | `Un miembro de nuestro equipo le contactará` |
- **P-16, ruta que ya pasó:** si la ruta asignada ya terminó y la orden no está `EN_RUTA`, la etiqueta usa `CalendarioRutas.RutaAsignadaConEleccion(ahora, …)`. Nunca se muestra una ruta pasada.

#### 2.9.3 Botones
| Orden menos avanzada (las de pausa no cuentan) | Botones |
|---|---|
| Sin ubicación | `Enviar ubicación` (`UBIC`), `No estaré disponible` (`RUTAS`, nueva), `Pedir ayuda` (`PERSONA`) |
| Con ubicación, sin mensajero | `Cambiar ubicación` (`UBIC`), `No estaré disponible` (`RUTAS`), `Pedir ayuda` (`PERSONA`) |
| `EN_RUTA` | Solo `Pedir ayuda` |
| Todas en `PAUSA_AYUDA` | Sin botones |
- Ids `SLS|B|{codigoId}|{acción}`; **`RUTAS`** entra en la lista blanca; `NODISP` se mantiene para botones antiguos.
- **P-18:** `RUTAS` → B17 v3 con `RangosTrasNo(rutaActual)` o `RangosDisponibles(ahora)` (incluye rutas de hoy aún elegibles); `UBIC` → B2 v3 manteniendo la ruta elegida; `PERSONA` → flujo de ayuda actual.
- Títulos ≤ 20 caracteres. Sin pie.

### 2.10 Reinicio de la coordinación tras DEVUELTA_A_SLS (HU-19, D-04, D-07)
```mermaid
flowchart TD
    D[Devolución aceptada: Recoordinar] --> P{Plazo vencido?}
    P -->|sí| SC[SIN_COORDINACION PLAZO_48H, como hoy]
    P -->|no| G{Generación 3?}
    G -->|no| B11[Comportamiento actual: B11 / T2-T3]
    G -->|sí| R[sp_SLS_WA_Orden_Reiniciar: estado NUEVA, ciclo en cero, sin ruta elegida, ubicación por confirmar + E55]
    R --> T1[Flujo normal de una orden nueva: T1 v3 en la siguiente oportunidad dentro del horario]
    T1 -->|Sí| U[Ubicación del flujo normal: B13 v3 si el celular ya tiene un pin; si no, B2 v3]
    T1 -->|No| L[B17 v3]
    T1 -->|sin respuesta| T23[Cadencia normal T2/T3 → SIN_COORDINACION si se agota]
    L --> U
    U --> F[B16 v3 → asignación → aviso en ruta, variante C si la pregunta ya consta]
```
- **Decisión del dueño (D-04):** con la generación 3, la orden devuelta **vuelve a pendiente y el bot reinicia la coordinación desde el principio, como una orden nueva**. Sin mensajes nuevos (no hay B21 ni B22) y sin B11.
- **Implementación:** `RecoordinarAsync`, en la generación 3 y sin plazo vencido, llama al SP nuevo **`sp_SLS_WA_Orden_Reiniciar`** (transaccional e idempotente por devolución), que:
  - pasa `SLS_WA_ORDEN` a `NUEVA` y fija `RECOORD_UTC`;
  - pone en cero el ciclo de coordinación de la orden (paso, plantillas usadas en el ciclo, próximo envío, ruta elegida y rango), para que el planificador envíe la T1 v3 en la siguiente oportunidad dentro del horario. `backend-dev` toma los nombres exactos de las columnas de las migraciones 018/019/025 con `grep`;
  - registra **E55** "Coordinación reiniciada".
- **Se conservan:** el contador de devoluciones, la regla vigente del plazo de 48 h, el límite de 1 plantilla por celular al día, la calidad del número, el pin guardado (solo para ofrecerlo en B13), la forma de pago elegida, `SLS_WA_PAGO_INFO`, los comprobantes y la confirmación de pago.
- **Ubicación:** la orden reiniciada se trata como sin ubicación confirmada (`RECOORD_UTC > UBICACION_UTC`). Tras "Sí", el flujo normal ofrece **B13 v3** ("Sí, misma ubicación" / "Otra ubicación") si el celular ya tiene un pin, o B2 v3.
- **Ventana de 24 h (D-07):** no hay rama propia; la T1 es una plantilla y funciona con la ventana abierta o cerrada. Si el ciclo se agota sin respuesta, la orden termina en `SIN_COORDINACION` como cualquier orden nueva, visible para el personal.
- [Probable] Al poner el ciclo en cero, una orden devuelta puede recibir hasta 3 plantillas más; el límite diario por celular lo acota.
- 0 menciones de "devuelta", "almacén" o `DEVUELTA_A_SLS` al cliente.

### 2.11 Pin y pregunta de pago (HU-05, HU-06)
- Con la generación 3, `ProcesadorEntrada` **no** llama a `ProcesadorPreguntaPago.TrasConfirmacionAsync` tras B16: 0 B18 y 0 B14 en respuesta a un pin. Con la generación 2, igual que hoy.
- B13 ("Sí, misma ubicación") confirma con B16 v3.

## 3. Decisión de stack visual y UI
- **Dependencias:** ninguna nueva (Bootstrap 5.3.8, jQuery, SweetAlert, DataTables, Font Awesome Free 6.5.1 y `jquery.signalR-2.4.3.min.js` ya instalados). **No se autoriza ningún paquete nuevo.**
- **Iconografía:** `fa-money-check-dollar` (cola), `fa-hourglass-half`, `fa-circle-check`, `fa-route` (traza), `fa-arrow-rotate-left` (reinicio en la traza).
- **Gráficos:** no aplica.
- **Layout:** sin cambios de shell. La cola se abre en `<dialog>` nativo (HV-FE-001) con `showModal()`, foco inicial en el título y cierre con Esc; tabla HTML simple.
- **Primitivas nativas:** `<dialog>`, `<details>/<summary>` para los textos v3 de solo lectura, `<a target="_blank" rel="noopener">` para comprobantes, `aria-live="polite"` en el contador y el chip de pago.
- **WCAG 2.1 AA:** objetivos ≥ 44 px, foco visible de 3 px, estado de pago con texto y no solo color, contraste ≥ 4.5:1.
- **Pantallas afectadas:** Consulta del bot (botón "Pagos por confirmar (n)"), Opciones > Bot WhatsApp (indicador de generación, textos v3 de solo lectura, columna "Generación"), traza (E51–E55, B20, B23), "Mis entregas" (chip de pago y tiempo real).

## 4. Alternativas descartadas
| Alternativa | Motivo |
|---|---|
| Interruptor `GENERACION_ACTIVA` en `SLS_WA_CONFIG` | Duplica el estado de la plantilla; derivarlo del selector es atómico y reversible |
| Sondear a Meta periódicamente | Contradice la decisión global "sin sondeos" y el ADR 009 |
| Generación fijada por orden | Contradice HU-11 y HU-15 |
| Columnas `*_V3` en `SLS_WA_CONFIG` | Obliga a redefinir `Config_Obtener`/`Config_Guardar`; `SLS_WA_TEXTO` es extensible |
| Editar `TextosBot` o las constantes v2 | Prohibido por HU-15; rompería la vuelta automática a la v2 |
| Columna `ESTADO_PAGO` materializada | Exige redefinir `Comprobante_Resultado` o arriesga desincronizarse |
| Usar `FACTURA_DELIVERY.PAGO` para la confirmación | Cambiaría montos y liquidación |
| Hub de listas compartido para el mensajero | Expondría avisos internos a mensajeros |
| Polling de `Mensajero/Facturas` | Carga innecesaria; SignalR ya está desplegado |
| Plantillas "en ruta" fuera de la ventana | **Descartadas por el dueño (D-03):** la asignación ocurre minutos antes de salir; sin costo por envío |
| B22 (lista de reinicio) y B21 (confirmar ubicación) | **Descartadas por el dueño (D-04):** el reinicio reutiliza el flujo de una orden nueva |
| Bandeja "Mensajes sin orden" en el panel | **Descartada por el dueño:** sin respuesta y nada entra al sistema; atención desde la app WhatsApp Business |
| B23 independiente del interruptor del menú | **Descartada por el dueño (D-06)** |
| Filas con "·", guion largo y "Hasta las…" en R1 | **Descartada por el dueño (D-02):** formato único que siempre cabe en 24 |

## 5. Contratos

### 5.1 Endpoints
| Método | Ruta | Permiso | Request | Respuesta 200 | Errores |
|---|---|---|---|---|---|
| GET | `/WhatsAppBot/Pagos_Por_Confirmar` | Interno + `PagosPorConfirmar` | — | `PagosPorConfirmar` | 403 · 500 `ERROR_CARGA` |
| POST | `/WhatsAppBot/Pago_Confirmar` (`[ValidarAntiForgeryAjax]`) | Interno + `PagoConfirmar` o administrador | `PagoConfirmarPeticion` | `{ success: true, estado: "CONFIRMADO", confirmadoUtc }` | 400 `VALIDACION` · 404 `NO_EXISTE` · 409 `NO_POR_CONFIRMAR` / `YA_CONFIRMADO` · 403 |
| GET | `/Mensajero/Tiempo_Real_Token` | `[ValidarSesion]` + `MensajeroDeLaSesion()` | — | `{ resultado: true, token, expiraUtc }` | 200 `{ resultado: false, codigo: "SIN_TIEMPO_REAL" }` · 200 `{ resultado:false, mensaje }` si no es mensajero |
| GET | `/Mensajero/Facturas` (existente) | Sin cambios | — | Añade `CODIGO_ID`, `PAGO_ESTADO`, `PAGO_FORMA`, `PAGO_CONFIRMADO_UTC` | Sin cambios |
| GET | `/WhatsAppBot/Configuracion` (existente) | Administrador | — | Añade `textosV3` (solo lectura) y `generacionEnUso` | Sin cambios |
| GET | `/WhatsAppBot/Plantillas` (existente) | Sin cambios | — | Añade `generacionTextos` | Sin cambios |
| POST | `/webhook/whatsapp` (existente) | HMAC `X-Hub-Signature-256` | `message_template_status_update` (ADR 009) | 200 (500 si no se guarda) | 401 |
| Hub | `/signalr` hub `mensajeroHub` | Token tipo `Mensajero` en `?t=` | Sin métodos invocables | Cliente `pagoEstado(AvisoPago)` | Conexión rechazada |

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
{ "$schema": "https://json-schema.org/draft/2020-12/schema", "$id": "AvisoPago", "type": "object",
  "required": ["nfactura", "estado", "secuencia"], "additionalProperties": false,
  "properties": {
    "nfactura": { "type": "string", "maxLength": 40 },
    "estado": { "enum": ["PENDIENTE", "POR_CONFIRMAR", "CONFIRMADO"] },
    "secuencia": { "type": "string", "maxLength": 40 } } }
```
- Errores de negocio con el formato vigente del panel `{ success:false, codigo, message }`; 403 con el aviso estándar.

### 5.2 Eventos nuevos (`SLS_WA_EVENTO.TIPO`)
| Código | Autor | Título en la traza | `datos` |
|---|---|---|---|
| E51 | BOT | Aviso "en ruta" enviado | `{ codigo: "B20", variante: "A"\|"C", asignacionId, grupo: [codigoId] }` + `MENSAJE_ID` |
| E52 | BOT | Aviso "en ruta" no enviado | `{ motivo: SIN_PIN\|ASIGNACION_CAMBIADA\|MISMO_MENSAJERO\|BAJA\|NO_PERMITIDO\|FUERA_DE_VENTANA\|DEFINITIVO\|INCIERTO\|TEMPORAL_AGOTADO\|SIN_DESTINO, asignacionId }` |
| E53 | INTERNO | Pago confirmado | `{ comprobanteId, total, pago }` + autor |
| E54 | BOT | Estado informado al cliente | `{ codigo: "B23", etiqueta, botones: [..] }` |
| E55 | BOT | Coordinación reiniciada | `{ devolucionId }` |
- Claves de idempotencia: `ruta:{asignacionId}:{codigoId}:E51|E52`, `pago:{codigoId}:E53`, `reinicio:{devolucionId}:E55`.

### 5.3 Migración `037_mensajes_coordinacion_v3` (up/down, repetible, UTF-8 con BOM, sin `USE`)
- **Compuerta 51200:** falta la 036 (`MENU_ACTIVO`), la 025 (`ESTADO_META`, `sp_SLS_WA_PagoPregunta_Reservar`) o la 026 (`sp_Mensajero_Facturas` con `MENSAJERO_NOMBRE`).

```sql
-- Ilustrativo (contrato, no implementación)
ALTER TABLE dbo.SLS_WA_PLANTILLA ADD GENERACION_TEXTOS TINYINT NOT NULL CONSTRAINT DF_SLS_WA_PLANTILLA_GEN DEFAULT (2)
  CONSTRAINT CK_SLS_WA_PLANTILLA_GEN CHECK (GENERACION_TEXTOS BETWEEN 2 AND 9);

CREATE TABLE dbo.SLS_WA_TEXTO (CLAVE VARCHAR(40) NOT NULL, GENERACION TINYINT NOT NULL, TEXTO NVARCHAR(MAX) NOT NULL,
  ORIGEN VARCHAR(12) NOT NULL /* MIGRACION|REVISAR */, ACTUALIZADO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(),
  VERSION ROWVERSION NOT NULL,
  CONSTRAINT PK_SLS_WA_TEXTO PRIMARY KEY (CLAVE, GENERACION),
  CONSTRAINT CK_SLS_WA_TEXTO_CLAVE CHECK (CLAVE IN ('CONFIRMACION','PAGO_PREGUNTA','PAGO_EFECTIVO','PAGO_MENSAJE','COMPROBANTE_ACUSE')),
  CONSTRAINT CK_SLS_WA_TEXTO_LEN CHECK (LEN(TEXTO) BETWEEN 1 AND 4096));

CREATE TABLE dbo.SLS_WA_AVISO_RUTA (CODIGO_ID INT NOT NULL, ASIGNACION_ID INT NOT NULL, DELIVERY_ID INT NULL, TELEFONO_E164 VARCHAR(20) NULL,
  GRUPO_ID UNIQUEIDENTIFIER NULL, LIDER_CODIGO_ID INT NULL,
  ESTADO VARCHAR(14) NOT NULL /* PENDIENTE|ENVIANDO|REINTENTO|ENVIADO|OMITIDO|FALLIDO|INCIERTO, CHECK */,
  VARIANTE CHAR(1) NULL /* A|C */, MOTIVO VARCHAR(20) NULL,
  INTENTOS TINYINT NOT NULL DEFAULT 0, LISTO_UTC DATETIME2(3) NOT NULL, PROXIMO_INTENTO_UTC DATETIME2(3) NULL,
  LEASE_HASTA_UTC DATETIME2(3) NULL, INSTANCIA VARCHAR(60) NULL, REGISTRADO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(),
  ENVIADO_UTC DATETIME2(3) NULL, MENSAJE_ID BIGINT NULL, ERROR_CODIGO INT NULL, ERROR_TEXTO NVARCHAR(300) NULL,
  CONSTRAINT PK_SLS_WA_AVISO_RUTA PRIMARY KEY (CODIGO_ID, ASIGNACION_ID));   -- IX (ESTADO, LISTO_UTC), IX (GRUPO_ID)

CREATE TABLE dbo.SLS_WA_PAGO_CONFIRMACION (CODIGO_ID INT NOT NULL PRIMARY KEY, CONFIRMADO_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME(),
  CONFIRMADO_POR_ID INT NOT NULL, CONFIRMADO_POR_NOMBRE NVARCHAR(100) NOT NULL, NOTA NVARCHAR(300) NULL,
  ULTIMO_COMPROBANTE_ID BIGINT NOT NULL, FACTURA_TOTAL DECIMAL(18,2) NULL, FACTURA_PAGO DECIMAL(18,2) NULL);
```
- **Siembra:** solo 2 plantillas, `delivery_coordination_first_v3` y `delivery_coordination_first_v3b` (+ `_PARAM` y `_BOTON`); `SLS_WA_TEXTO` generación 3 (5 claves). Ninguna fila existente de `SLS_WA_CONFIG` ni de `SLS_WA_PLANTILLA` cambia de valor. **Sin plantillas "en ruta" y sin objetos de bandeja.**
- **Funciones y SP nuevos:** `fn_SLS_WA_PlantillaEnUso`, `sp_SLS_WA_Texto_Listar`, `sp_SLS_WA_AvisoRuta_Registrar | _Reclamar | _Contexto | _Resultado`, `sp_SLS_WA_Pagos_Por_Confirmar`, `sp_SLS_WA_Pago_Confirmar` (51220 `NO_EXISTE`, 51221 `NO_POR_CONFIRMAR`, 51222 `YA_CONFIRMADO`; `UPDLOCK, HOLDLOCK`; E53 en la misma transacción), **`sp_SLS_WA_Orden_Reiniciar`** (51223 `NO_DEVUELTA`; idempotente por devolución; E55).
- **SP redefinidos con `CREATE OR ALTER` desde su última definición (confirmar con `grep`):**
  - `sp_SLS_WA_Orden_Contexto` (025): conjunto 1 añade al final `ASIGNACION_ID`, `MENSAJERO_ID`, `MENSAJERO_NOMBRE`, `PAGO_ESTADO`; conjunto 11 añade `GENERACION_TEXTOS`.
  - `sp_SLS_WA_Plantilla_Estado_Aplicar` (025): historial `PLANTILLA_EN_USO`.
  - `sp_SLS_WA_Plantilla_Listar` (025): `GENERACION_TEXTOS`.
  - `sp_Mensajero_Facturas` (026): añade al final `CODIGO_ID`, `PAGO_ESTADO`, `PAGO_FORMA`, `PAGO_CONFIRMADO_UTC`.
  - `sp_SLS_WA_Coordinacion_Consulta` (022): `PAGO_ESTADO` y contador `PAGOS_POR_CONFIRMAR`.
  - `sp_SLS_WA_Alertas` (025): alerta `TEXTO_V3_REVISAR`.
  - `sp_SLS_WA_Purga` (última definición): avisos en ruta cerrados fuera de `RETENCION_DIAS` (las confirmaciones no se purgan).
  - Volcados actualizados en `mssql_database/Store Procedure/`.
- **Down (compuerta 51291 si `SLS_WA_PAGO_CONFIRMACION` tiene filas):** restaura las definiciones anteriores de los 7 SP; borra tablas, función y SP nuevos, las 2 plantillas si no se usaron (si se usaron, se pausan) y la columna con su `DEFAULT`/`CHECK`.
- **Script de casos:** `mssql_database/tests/037_mensajes_coordinacion_v3_casos.sql` en transacción con `ROLLBACK` y `THROW 51037` por caso fallido.

### 5.4 Contratos C# (firmas ilustrativas, no implementación)
```csharp
public static class GeneracionTextos { public const byte Actual = 2; public const byte V3 = 3; public static byte Activa(IEnumerable<BotPlantillaEstado> plantillas); }
public static class TextosBotV3 { /* B2, B8, B13, B16, B17 (FilaRango), B19, B14, B15, B20(variante), B23 (EstadoCliente), SinBaja(RespuestaBot) */ }
public static class EstadoCliente { public static string Etiqueta(OrdenBot o, CalendarioRutas cal, DateTime ahora); }
public static class ReglasAvisoRuta { public static string Variante(IList<BotAvisoRutaOrden> grupo, bool interruptor); public static string MotivoOmision(BotAvisoRutaContexto c); }
public interface INotificadorMensajero { void PublicarPagoEstado(int deliveryId, string nfactura, string estado); }
```
- `OrdenBot` añade `AsignacionId`, `MensajeroNombre`, `PagoEstado`, `RecoordUtc`, `UbicacionUtc`. `ContextoBot` añade `Generacion` y `TextosV3`. `ReaccionFactura` añade `AvisoRuta` y `AsignacionId`.

## 6. Seguridad
- **Webhook:** sin cambios: firma HMAC `X-Hub-Signature-256` contra `WhatsApp_AppSecret` (401 si no coincide) antes de leer el cuerpo, filtro por WABA y número, lista blanca de `event` e idioma, `reason` saneado.
- **Idempotencia:** entrantes por `message_id`/`wamid` (`UQ_SLS_WA_ENTRANTE_WAMID`); aviso por `(CODIGO_ID, ASIGNACION_ID)`; pregunta de pago por la reserva atómica; confirmación por PK + `UPDLOCK, HOLDLOCK`; reinicio por devolución; eventos con `CLAVE_IDEMP`.
- **Autorización:** cola con `[ValidarSesion]` + `Autorizado(AccionPanelBot.X)`; Cliente y Delivery → 403; `Pago_Confirmar` con antiforgery. Hub del mensajero con token firmado de tipo `Mensajero` (HMAC, nonce, 15 min, comparación en tiempo constante); grupo tomado del token; sin métodos invocables.
- **Validación de entrada:** `codigoId` entero > 0; `nota` ≤ 300 sin caracteres de control; acción `RUTAS` en la lista blanca con regex `\z` y `CodigoId` comprobado contra el grupo del remitente; `CHECK` de longitud en los textos.
- **XSS:** nombres y notas escapados con `esc()`.
- **Datos personales:** avisos SignalR solo con `nfactura`, `estado` y `secuencia`; teléfonos enmascarados en logs; los mensajes de clientes sin órdenes no se copian a ninguna tabla nueva.
- **Secretos:** ninguno nuevo; se reutiliza `SignalR_ListasTokenKey` (en `_secrets`).
- **Gobernanza Nivel 3:** sin gasto nuevo (D-03). La 037 se aplica con aprobación del dueño en cada entorno; su `down` tiene compuerta si hay confirmaciones. Crear la v3 (y la v3b si hace falta) en Meta lo hace el dueño.

## 7. Plan de implementación
**Antes de empezar:** `git pull --tags` en `development`; revisar con el dueño el cambio sin commit de `CapaPresentacionAdmin/Startup.cs`. Rama `feat/162-mensajes-coordinacion-v3` (worktree propio). Sin commit ni push sin autorización del dueño.

### 7.1 `backend-dev`
| # | Tarea | Archivos |
|---|---|---|
| B1 | Migración 037 up/down (§5.3), volcados de SP y script de casos; ciclo `validate → up → down → up` en LocalDB | `mssql_database/migrations/037_mensajes_coordinacion_v3.up.sql`, `.down.sql`, `mssql_database/tests/037_mensajes_coordinacion_v3_casos.sql`, `mssql_database/Store Procedure/*` |
| B2 | Entidades: `GeneracionTextos` en plantillas, `BotOrden` (asignación, mensajero, pago, `RecoordUtc`), DTOs de texto, aviso en ruta, pago por confirmar, `AvisoPago` | `CapaEntidad/WhatsAppBot/*`, `CapaEntidad/Mensajero.cs` |
| B3 | Capa de datos: SP nuevos y columnas nuevas | `CapaDatos/CD_WhatsAppBot*`, `LlamadasBot`, `CD_Mensajero` |
| B4 | Puras: `GeneracionTextos`, `TextosBotV3` (`FilaRango` D-02, `SinBaja`, `EstadoCliente`), `EstadoCliente.Etiqueta`, `ReglasAvisoRuta`, `DIA_ENTREGA_T1` y `HORARIO_T1` en `VariablesPlantilla`, acción `RUTAS` en `IdsInteractivos` | `CapaNegocio/WhatsAppBot/*` (nuevos `GeneracionTextos.cs`, `TextosBotV3.cs`, `EstadoCliente.cs`, `ReglasAvisoRuta.cs`) |
| B5 | `MaquinaBot`: generación en `ContextoBot`; texto libre §2.9 (B23 solo con `MENU_ACTIVO`; sin órdenes activas o pendientes, silencio y 0 M13); `RUTAS`; textos v3 | `MaquinaBot.cs` |
| B6 | `ReaccionesFactura`: `AvisoB4b` solo gen 2; `AvisoRuta` + `AsignacionId` en ASIGNADA | `ReaccionesFactura.cs` |
| B7 | `ProcesadorOrden`: generación por pasada; `AvisoRuta_Registrar`; reinicio con `Orden_Reiniciar` en gen 3 (§2.10) y verificación de que el planificador trata la orden como nueva; T1 con `dia_entrega`; B6/B6U/B7 sin baja en gen 3 | `ProcesadorOrden.cs`, `ConstructorPlan.cs`, `PlanificadorOrden.cs` |
| B8 | `ProcesadorAvisoRuta` + paso `AVISO_RUTA` en `BotDespachador` con reintento temporal único; ventana cerrada → E52 `FUERA_DE_VENTANA` | `ProcesadorAvisoRuta.cs` (nuevo), `BotDespachador.cs` |
| B9 | `ProcesadorEntrada`: sin `TrasConfirmacionAsync` en gen 3; textos v3 de B14/B15/B19; publicar `POR_CONFIRMAR` tras `GUARDADO` | `ProcesadorEntrada.cs`, `ProcesadorPagoInfo.cs`, `ProcesadorPreguntaPago.cs`, `ComprobantesPago.cs` |
| B10 | Cache de plantillas y textos por tick invalidada por `PublicarConfig()` | `CN_WhatsAppBot.cs`, `AdaptadoresBot.cs` |
| B11 | `MensajeroHub`, `AutorizarMensajeroAttribute`, `NotificadorMensajeroSignalR`, `INotificadorMensajero`, cableado en `ArranqueBot` | `CapaPresentacionAdmin/Hubs/*`, `CapaPresentacionAdmin/Infraestructura/*` |
| B12 | Controladores: `Pagos_Por_Confirmar`, `Pago_Confirmar` (+ `AccionPanelBot`, `PermisosPanelBot`); `Mensajero/Tiempo_Real_Token`; campos nuevos en `Configuracion` y `Plantillas`; rutas en `_ConfiguracionRutas.cshtml` | `WhatsAppBotController.cs`, `MensajeroController.cs`, `Views/Shared/_ConfiguracionRutas.cshtml` |
| B13 | CI: tests nuevos en la lista de `csc` del workflow | `.github/workflows/backend-iis-deploy.yml` |

### 7.2 `frontend-dev` (después de B2 y B12)
| # | Tarea | Archivos |
|---|---|---|
| F1 | Consulta del bot: botón "Pagos por confirmar (n)"; `<dialog>` con la cola y "Confirmar" (SweetAlert, nota opcional); refresco con `cambioMarca` | `Js/WhatsAppBot/WA_Pagos.js` (nuevo, UMD puro + capa jQuery), `WA_Panel.js`, `Views/Home/_Home_A_Delivery_Consulta.cshtml`, `CSS/WhatsAppBot/WhatsAppBot.css` |
| F2 | Chip de pago en la Consulta (`PAGO_ESTADO`) | `Js/WhatsAppBot/WA_Chips.js` |
| F3 | Traza: E51–E55, B20 y B23 | `Js/WhatsAppBot/WA_Traza.js` |
| F4 | Opciones: indicador "Textos en uso: versión N", textos v3 de solo lectura en `<details>`, v2 deshabilitados con la 3 en uso, columna "Generación" | `Js/WhatsAppBot/WA_Config.js`, `WA_Config_Panel.js` |
| F5 | Mis entregas: chip con los textos D-11 (`aria-live`), conexión a `mensajeroHub`, renovación de token, recarga en `visibilitychange` y al reconectar | `Js/Mensajero/Mensajero.js`, `Js/Mensajero/Mensajero_Pago.js` (nuevo, UMD puro), `Views/Delivery/Mensajero.cshtml`, `CSS/Mensajero/Mensajero.css`, csproj |
| F6 | WCAG 2.1 AA (§3) | — |
| F7 | Novedades (§7.4) | `Js/Notas_Version.js`, `Js/Tutor.js` |

### 7.3 `qa-engineer`
| # | Tarea |
|---|---|
| Q1 | Pruebas de §8 (C#, node y SQL) y regresión completa |
| Q2 | `npx modern-web-guidance@latest legacy-scan .` sin patrones obsoletos nuevos sin justificar |
| Q3 | README: versión menor, registro de cambios y número de pruebas; tests de novedades sin fijar el número de versión |
| Q4 | XML doc de las clases puras nuevas y JSDoc de `WA_Pagos`, `Mensajero_Pago` |
| Q5 | Prueba manual en development con la generación 3 forzada solo en desarrollo |
| Q6 | Informe `QA - Rediseno mensajes de coordinacion v3` en la memoria del proyecto |

**Commit y PR:** un PR hacia `development` con `feat(whatsapp-bot): mensajes de coordinacion v3 (#162)`. Sin atribución automática ni referencias a la memoria local en GitHub.

### 7.4 Novedades (D-12: con el despliegue; validar con `validar-nota.mjs --proyecto` hasta 0 infracciones)
- `Notas_Version.js`, `para: ["Interno"]` salvo indicación. Primera línea: los cambios en los mensajes al cliente se activan cuando WhatsApp apruebe la nueva plantilla.
  - Mejorado: el primer mensaje al cliente indica el día de la entrega. Dónde: Bot WhatsApp.
  - Mejorado: la lista de horarios muestra el día en cada opción. Dónde: Bot WhatsApp.
  - Mejorado: el aviso para darse de baja aparece solo en el primer mensaje. Dónde: Bot WhatsApp.
  - Nuevo: el cliente recibe un aviso cuando su orden sale con el mensajero y ahí elige cómo pagar. Dónde: Bot WhatsApp.
  - Mejorado: menos mensajes al cliente: se quitan el aviso de almacén y la mención del mensajero al enviar la ubicación. Dónde: Bot WhatsApp.
  - Nuevo: lista de pagos por confirmar para validar las transferencias; el mensajero ve la confirmación al momento. Dónde: Panel y vista del mensajero.
  - Mejorado: si el cliente escribe y el menú automático está encendido, el bot le indica el estado de su orden con opciones. Dónde: Bot WhatsApp.
  - Mejorado: si una entrega no se pudo completar, el bot vuelve a coordinarla desde el principio. Dónde: Bot WhatsApp.
  - Mejorado: los mensajes nuevos al cliente usan el trato de usted y son más cortos. Dónde: Bot WhatsApp.
  - `para: ["Delivery", "Interno"]`: Nuevo: ves al momento si la transferencia de tu entrega ya fue confirmada. Dónde: Mis entregas.
- `Tutor.js`: claves nuevas de `NOVEDADES.Interno` y `NOVEDADES.Delivery`.

## 8. Plan de pruebas

### 8.1 C#
**`Tests/WhatsAppBot/BotMensajesV3Tests.cs`**
- `GeneracionTextos.Activa`: v3 `PENDING` → 2; `APPROVED` → 3; `APPROVED` + pausa manual → 2; `REJECTED`/`PAUSED`/`DISABLED`/`PAUSA_ERROR` → 2; v3 rechazada y v3b aprobada → 3; sin T1 → 2.
- `DIA_ENTREGA_T1`: "mañana domingo 13/12", "hoy sábado 12/12", "el martes 15/12" con feriado. `HORARIO_T1` compuesto.
- T1 v3: 4 parámetros en orden, encabezado, botones Sí/No, siembra igual a la spec 3.1.
- `FilaRango` (D-02): `Dom 13/12 3:30-6:30 PM`, `Dom 13/12 6:00-9:00 PM`, `Dom 13/12 1:30-4:30 PM`, R1 `Dom 13/12 11:30-2:30 PM` (23); `Descripcion` nula; sin "·" ni "–"; barrido de salidas 06:00–21:00 cada 5 min × duraciones 30–360 × fechas de 1 y 2 dígitos → título ≤ 24 y el respaldo "Hasta las" nunca se activa; abreviaturas con tilde.
- Literales v3 byte a byte con la spec; 0 "BAJA" en mensajes v3 salvo la T1.
- `TextosBot` sin cambios: hash de los literales v2 igual al de `development`.
- `SinBaja` en B6, B6U, B7, B8, B13.
- P-22: los dos caminos (reemplazos exactos / constante + `REVISAR`).
- `MaquinaBot` gen 3 con `MENU_ACTIVO = 1`: B23 por situación y botones de §2.9.3; varias órdenes; agrupadas; 1 B23 por intervalo; barrido de etiquetas sin estados internos; ruta pasada → siguiente elegible.
- `MaquinaBot` gen 3 con `MENU_ACTIVO = 0`: órdenes activas → 0 respuestas + E13 `MENU_APAGADO`.
- `MaquinaBot` gen 3 sin órdenes o todas cerradas: 0 respuestas, 0 M13, 0 atenciones, 0 eventos de negocio.
- Gen 2 (regresión): B1/M13 y menú apagado como hoy; pin → B16 + B18; B4b; devolución → B11 como hoy.
- `RUTAS` y `UBIC` según P-18.
- HU-06: pin válido gen 3 → solo B16 v3.
- HU-10: `AvisoB4b = false` en gen 3.
- HU-11: B18 antigua → B19 v3; "Sí" de T1 v2 → B2 v3.
- HU-19 / D-04: devolución en gen 3 → `Orden_Reiniciar` y T1 v3 en la siguiente pasada dentro del horario, con la ventana abierta o cerrada; "Sí" con pin previo → B13 v3, sin pin → B2 v3; forma de pago y comprobantes conservados; nueva asignación → variante C si la pregunta consta; plazo vencido → `PLAZO_48H`; 0 B11 en gen 3.

**`Tests/WhatsAppBot/BotAvisoRutaTests.cs`**
- Variante A con 2 botones (familia P), E51 A + E48; pagada → C sin textos de pago; pregunta o B14 ya enviados → C; interruptor apagado → C.
- Sin pin → E52 `SIN_PIN`; ventana cerrada → E52 `FUERA_DE_VENTANA` y 0 envíos.
- Nombre del mensajero (primer nombre / sin nombre).
- Agrupación, idempotencia (3 procesamientos → 1 aviso), reasignación → C con el nuevo nombre, mismo mensajero el mismo día → `MISMO_MENSAJERO`.
- `TEMPORAL` → 1 reintento y luego `TEMPORAL_AGOTADO`; la orden no cambia.

**`Tests/WhatsAppBot/BotPagoConfirmacionTests.cs`**
- Estado derivado en los 4 casos; `Pago_Confirmar` con permisos, antiforgery, 409 y publicación al hub; acuse v3/v2 según generación.

**`Tests/WhatsAppBot/BotMensajeroTiempoRealTests.cs`**
- Tokens por tipo y hub, alterado/expirado/sin clave, invocaciones del cliente → `false`, grupo desde el token, `AvisoPago` sin datos personales, fallo del hub → WARN.

**`Tests/WhatsAppBot/BotMigracion037Tests.cs`**
- Par up/down, UTF-8 con BOM, sin `USE`, compuertas 51200/51291, 7 `CREATE OR ALTER`, siembra de exactamente 2 plantillas (0 `delivery_on_route_*`) y 5 textos, 0 objetos `SLS_WA_BANDEJA*`, ninguna `UPDATE` sobre filas existentes de `SLS_WA_CONFIG` o `SLS_WA_PLANTILLA`.

### 8.2 Node
- `wa-pagos.test.js` (cola: escapado, `aria-live`, contador, vacío, enlace con id entero), `mensajero-pago.test.js` (chip D-11, `pagoEstado`, secuencias viejas), `wa-traza.test.js` (E51–E55, B20, B23), `wa-config.test.js` (generación, solo lectura), `notas-version.test.js`.

### 8.3 SQL (`037_..._casos.sql`)
- `GENERACION_TEXTOS` 2 en filas existentes; v3 y v3b = 3.
- `Estado_Aplicar`: historial `PLANTILLA_EN_USO` al cambiar; nada si no cambia.
- `AvisoRuta_*`: idempotencia y agrupación.
- `Pago_Confirmar` y `Pagos_Por_Confirmar`: estados, errores 51220–51222, E53 único.
- `Orden_Reiniciar`: devuelta → NUEVA con el ciclo en cero, E55 único; repetido sin cambios; no devuelta → 51223; pago y comprobantes intactos.
- `Orden_Contexto` y `sp_Mensajero_Facturas`: columnas nuevas al final.
- P-22: los dos caminos. up → down → up.

### 8.4 Manual con el dueño (development)
- v3 `PENDING`: todo igual que hoy.
- v3 aprobada (o forzada en desarrollo): T1 con el día; lista con el formato D-02; pin → solo agradecimiento; asignar → aviso A; Transferencia → comprobante → cola → Confirmar → el mensajero lo ve en ≤ 10 s; texto libre con menú encendido (B23) y apagado (silencio); cliente sin órdenes → silencio; devolución → T1 v3 de nuevo; pausar la v3 → todo vuelve a la versión actual.

## 9. Textos para Meta (los crea el dueño)
**Común:** UTILITY, "Spanish (DOM)" (`es_DO`), variables con nombre, en la WABA de cada entorno; verificar la suscripción a `message_template_status_update`.

### 9.1 `delivery_coordination_first_v3` (spec 3.1, literal aprobado)
Encabezado `Hola {{customer_name}}, somos Smart Logistic Solution`; cuerpo, pie y botones como la spec 3.1. Ejemplos: `Alejandro`, `MANDADOS SLS`, `mañana domingo 13/12`, `11:30 AM`, `2:30 PM`.

### 9.2 `delivery_coordination_first_v3b` (solo si Meta rechaza la v3, D-10)
Mismo encabezado, pie y botones; cuerpo:
```text
👋🚚 Tenemos un paquete de {{company_name}} listo para entregar.

🕒 ¿Estará disponible para recibirlo {{horario}}?

👇 Toque una opción para responder.
```
Ejemplos: `MANDADOS SLS`, `mañana domingo 13/12 entre las 11:30 AM y las 2:30 PM`.

## 10. Riesgos y consecuencias
**A favor**
- [+] Activación y reversión automáticas y atómicas con un solo punto de verdad; "Pausar la v3" es el interruptor de todo el rediseño.
- [+] 0 cambios en textos, columnas, constantes o migraciones existentes.
- [+] La pregunta de pago reutiliza la reserva existente; la compuerta de comprobantes no cambia.
- [+] Estado de pago exacto; tiempo real con la infraestructura SignalR existente.
- [+] Ningún gasto nuevo en Meta y ningún texto nuevo para el reinicio.

**En contra / riesgos**
| Riesgo | Nivel | Mitigación |
|---|---|---|
| Todo depende de que Meta apruebe la T1 v3 | [Seguro] | v3b pre-sembrada; "Comprobar en Meta" |
| Falta la suscripción al webhook de plantillas en un entorno | [Probable] | Verificarla al crear la plantilla |
| **Supuesto de coexistencia:** los clientes sin órdenes (y los que escriben con el menú apagado) no reciben respuesta del bot; el dueño los atiende desde la app WhatsApp Business. Si el número no tiene coexistencia con la Cloud API, esos mensajes **no se ven en ninguna parte** | [Especulando] hasta que el dueño lo verifique | El dueño lo está verificando; si no hay coexistencia, abrir un issue para una vía de lectura (por ejemplo, lista de solo lectura sobre `SLS_WA_ENTRANTE`) |
| Con coexistencia, una respuesta manual desde la app y el bot pueden actuar sobre el mismo número | [Probable] | El personal puede pausar la orden (pausa manual / ayuda) |
| Asignación fuera de la ventana: sin aviso ni pregunta de pago | [Probable] (poco frecuente según el dueño) | E52 `FUERA_DE_VENTANA` lo mide; el mensajero ve el estado de pago |
| Con el menú apagado (valor por defecto) B23 no sale | [Seguro] | Decisión del dueño (D-06); encender `MENU_ACTIVO` cuando se quiera |
| El reinicio pone el ciclo en cero: hasta 3 plantillas más por orden devuelta | [Probable] | Límite diario por celular, calidad del número y plazo de 48 h |
| Rango que cruza el mediodía con un solo meridiano | [Probable] | Aprobado por el dueño (D-02); la T1 muestra ambos meridianos |
| Mezcla de tú y usted (T2/T3 v2, B6/B7) | [Probable] | Won't de la spec |
| Mensajero esperando si nadie atiende la cola | [Probable] | Contador visible en el panel |
| Comprobante con monto distinto | [Probable] | Total, pago y por cobrar visibles al confirmar |
| La 037 redefine 7 SP | [Probable] | Partir de la última definición con `grep` |
| Cambio sin commit en `Startup.cs` | [Probable] | Revisarlo con el dueño antes de empezar |
| "Mañana" del `dia_entrega` en el cambio de día | [Probable] | Se calcula con la hora de RD del envío real |

## 11. Decisiones del dueño (finales, 13/12/2026)
| # | Decisión | Resultado final |
|---|---|---|
| **D-01** | Activación y vuelta atrás | **Aprobada tal cual** |
| **D-02** | Formato de filas | **Cambiada:** todas `Dom 13/12 3:30-6:30 PM` (sin "·", guion corto, meridiano del fin, ≤ 24); R1 `Dom 13/12 11:30-2:30 PM`; sin descripción (respaldo solo defensivo) |
| **D-03** | Aviso en ruta fuera de la ventana | **Rechazada:** sin plantillas "en ruta"; no se envía y queda E52 `FUERA_DE_VENTANA` |
| **D-04** | B22/B21 del reinicio | **Descartada:** la orden devuelta vuelve a pendiente y reinicia la coordinación como una orden nueva |
| **D-05** | Confirmación de transferencias | **Aprobada** |
| **D-06** | Respuesta a texto libre | **Cambiada:** B23 solo con `MENU_ACTIVO = 1`; apagado → silencio como hoy |
| **D-07** | Reinicio con la ventana cerrada | **Absorbida por D-04:** flujo normal de coordinación |
| **D-08** | B14 v3 (P-22) | **Aprobada (por defecto)** |
| **D-09** | Textos v3 en Opciones | **Aprobada:** solo lectura |
| **D-10** | Plan B de Meta | **Aprobada:** v3b pre-sembrada (§9.2) |
| **D-11** | Textos del mensajero | **Aprobada:** "Transferencia por confirmar: espere en la ubicación" / "Pago confirmado" |
| **D-12** | Novedades | **Aprobada:** con el despliegue, indicando que se activan al aprobarse la plantilla |
| — | Bandeja "Mensajes sin orden" | **Descartada:** sin respuesta y nada entra al sistema; atención desde la app WhatsApp Business (supuesto de coexistencia, §10) |
| — | P-05, P-06, P-11, P-12, P-15, P-16, P-18, P-20, P-22 | **Aprobados:** P-05 primer nombre / "con nuestro mensajero"; P-06 sin objeto (D-03); P-11 solo con pin y C con el interruptor apagado; P-12 5 min; P-15 aviso C con el nuevo nombre, 1 por asignación; P-16 formato de 3.7.1 y ruta recalculada; P-18 según §2.9.3; P-20 10 s; P-22 = D-08 |

ADR aceptado: listo para `backend-dev` y `frontend-dev`.

## Ajustes de implementación (13/12/2026)
Nombres reales de los contratos tal como quedaron en el código; prevalecen sobre los nombres provisionales del ADR.
- `GET WhatsAppBot/Pagos_Por_Confirmar` devuelve la cola con los comprobantes ya interpretados (`Comprobantes:[{ComprobanteId, GuardadoUtc, Mime}]`).
- `POST WhatsAppBot/Pago_Confirmar(codigoId, nota)` responde `{success, codigoId, nFactura, estado:"CONFIRMADO"}` y no devuelve `confirmadoUtc`. Sin `codigoId` responde `{success:false, codigo:"VALIDACION"}`.
- `GET Mensajero/Tiempo_Real_Token` responde `{resultado, token, expiraEl}` (o `SIN_TIEMPO_REAL`).
- `AvisoPago.secuencia` viaja como texto (ticks UTC); el cliente compara por longitud y luego por texto.
- En `SLS_WA_PAGO_CONFIRMACION` las columnas CONFIRMADO_POR_ID, CONFIRMADO_POR_NOMBRE y ULTIMO_COMPROBANTE_ID admiten NULL; el procedimiento `sp_SLS_WA_Pago_Confirmar` garantiza que siempre se escriban con valor. La migración 037 no se modifica (ya aplicada en una base local de prueba).

- **Migración renumerada a 038** (13/12/2026): development incorporó `037_atencion_nota_opcional` (#169), así que la migración de este ADR es `038_mensajes_coordinacion_v3` (up, down y `mssql_database/tests/038_mensajes_coordinacion_v3_casos.sql`). Donde este ADR dice «037» léase 038. La 038 no redefine `sp_SLS_WA_Atencion_Resolver` (lo único que toca la 037 de development), de modo que su down no restaura nada de la 037. Compuertas: 51200 (up) y 51291 (down). La 037 v3 solo se aplicó en bases LocalDB desechables.
