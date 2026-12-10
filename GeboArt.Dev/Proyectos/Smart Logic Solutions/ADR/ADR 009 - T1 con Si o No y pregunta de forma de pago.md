---
tipo: adr
proyecto: Smart Logic Solutions
feature: t1-con-si-o-no-y-pregunta-de-forma-de-pago
estado: aprobado
fecha: 2026-12-10
tags: [smart-logic-solutions, adr]
---

# ADR 009 - T1 con Sí o No y pregunta de forma de pago

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - T1 con Si o No y pregunta de forma de pago|Spec - T1 con Si o No y pregunta de forma de pago]] (APROBADA 10/12/2026, textos P10) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] (§10, §11) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec bot v4.3]]

> **APROBADO por el dueño el 10/12/2026** ("Procesa todo --no-pause").
> - Cadencia: C1.
> - Textos aprobados: T2, T3 y los mensajes libres (P10).
> - Decisiones aceptadas: D-A1 a D-A13, incluido el texto de B16R.
>
> Los textos salen de la spec (§3.1, 3.1b, 3.1c, 3.2 a 3.5 y 3.7). Si este ADR y la spec no coinciden en un texto, vale la spec.

- **Código revisado:** árbol principal, rama `development`, v2.9.0. La migración **024** ya está en `origin/development` y redefine `sp_SLS_WA_Config_Guardar`.
- **Migración nueva:** **025**, que depende de la 024.
- **Worktree de desarrollo:** `.claude/worktrees/t1-si-no`.

## 1. Contexto
Historias de usuario cubiertas: HU-01 a HU-10, D3 y D4.

Paso 0 (memoria): `Aprendizajes/Hipotesis-Validadas.md` solo contiene HV-FE-001, que se aplica en §3. No hay ningún patrón invalidado que coincida con este diseño.

### 1.1 Decisiones del dueño (10/12/2026)
| # | Decisión |
|---|---|
| D1 | El saludo lleva el nombre del cliente y, después, el del comercio. |
| D2 | Cada plantilla nueva se usa solo cuando Meta la aprueba. Mientras tanto se usa la actual. |
| D3 | T2 y T3 también pasan a Sí / No, cada una con una plantilla nueva y un cambio independiente. |
| D4 | B6, B7 y B11 (mensajes libres) también usan Sí / No con botones de respuesta. |
| D5 | Cadencia C1: se mantienen las reglas de la v4.3. T2 sale el día hábil siguiente y T3 el día del vencimiento, con 12 h de separación, 1 plantilla por celular al día y un máximo de 3 por orden. C2 queda descartada. |
| D6 | Si el cliente pulsa "Sí" cuando la ruta ofrecida ya salió o pasó su corte, recibe la lista de rangos que quedan hoy (o del siguiente día hábil) más "Otro día". Elige un rango y después envía el pin. |
| D7 | Si el pin llega después del corte de la ruta elegida, la entrega pasa a la siguiente ruta disponible y la confirmación lo avisa (B16R). |
| P1 | Con "No", el cliente elige un rango u "Otro día", y la orden respeta la ruta elegida. Esto sustituye la regla de la v4.3 de que el cliente no elige ruta. |
| P3 | El texto 3.3 reemplaza a B3 y B4. |
| P5 | La respuesta a "Efectivo" es el texto 3.5. Si el cliente no responde, no se reenvía. |
| P10 | Textos de T2 (3.1b), T3 (3.1c) y mensajes libres (3.7) aprobados. El pie "Responde BAJA si no deseas recibir más mensajes" se mantiene en los 4 mensajes libres. |
| R | Rango = de la salida a la salida + duración (180 min por defecto, configurable entre 30 y 360). La empresa entrega hasta las 9:00 PM. |
| D-A1..D-A13 | Aceptadas (§11). |

### 1.2 Estado verificado en el código
- [Seguro] **No hay sincronización del estado de las plantillas con Meta.** `ProcesadorWebhook.cs:124-138` solo atiende `messages`, `phone_number_quality_update`, `template_category_update` y `user_preferences`. La aprobación se refleja a mano con `Plantilla_Reanudar`.
- [Seguro] **La selección de plantilla depende de que haya una sola por paso.** Se usa `FirstOrDefault(x => x.Paso == paso && x.Tipo == "COORDINACION")` en `ProcesadorOrden.cs:646` y en `ConstructorPlan.PlantillaActiva` (`ConstructorPlan.cs:86-104`). Con dos plantillas por paso, la elección sería arbitraria.
- [Seguro] **El payload se arma en cada envío** (`PayloadDeAccion`, `ProcesadorOrden.cs:549-575`). Un payload desconocido se trata como "pedir ubicación" (`IdsInteractivos.DePayloadPlantilla`, línea 79).
- [Seguro] **T2 y T3 solo salen con una ruta de hoy:** `RutaOfrecidaParaEnvio` en `PlanificadorOrden.cs:382` y `RutaDeEnvio` en `ProcesadorOrden.cs:750-753`.
- [Seguro] **Cadencia actual:** `PlanificadorOrden.Seguimiento` (líneas 305-347) no cambia. Con la ventana abierta, B6 sustituye a T2/T3. `AvisoLibre` envía B7 30 minutos antes de cada corte (líneas 389-404).
- [Seguro] **Recoordinación** (`ProcesadorOrden.cs:408-424`): con la ventana abierta se envía B11; con la ventana cerrada, T2 o T3.
- [Seguro] **No hay soporte para mensajes de lista.** `IdsInteractivos` solo reconoce `SLS|B|` y `SLS|G|`, y `InterpreteEntrada` solo lee `button_reply`.
- [Seguro] **Asignación de ruta:**
  - `MaquinaBot.AplicarPin` usa `RutaAsignada(ahora)` y responde con B3, B4 o B12. Después se envía B14 (`ProcesadorEntrada.cs:344-348`).
  - También asignan ruta `ReaccionesFactura` (líneas 56 y 62) y `PromesaIncumplida` (línea 229).
  - `PasoSilencioso` mueve `RUTA_OFRECIDA` (línea 297).
- [Seguro] **Compuerta de comprobantes:** solo se aceptan si `SLS_WA_PAGO_INFO.ESTADO = ENVIADO`, es decir, después de B14.
- [Seguro] **Últimas definiciones de los SP que se tocan** (confirmar con `grep` antes de copiar):
  - `Orden_Aplicar`: 019
  - `Plantilla_Listar`: 019
  - `Orden_Contexto`: 022
  - `Alertas`: 022
  - `Config_Obtener`: 023
  - `Config_Guardar`: 024

  Las migraciones aplicadas se registran en `dbo.Migraciones_Historial`.
- [Probable] **Webhook de estado de plantilla:** el campo `message_template_status_update` trae `{ event, message_template_name, message_template_language, reason }`. Hay que suscribirlo en cada app.
- [Probable] **Límites de los mensajes de lista:**
  - 10 filas como máximo.
  - Título de fila: 24 caracteres; descripción: 72; título de sección: 24; botón: 20; id: 200.
  - La respuesta llega en `interactive.list_reply`.

## 2. Decisión

### 2.1 Flujo (igual para T1, T2, T3, B6, B6U, B7 y B11)
```mermaid
sequenceDiagram
    participant C as Cliente
    participant M as Meta
    participant K as Worker
    participant DB as SQL Server
    alt ventana de 24 h cerrada (cadencia v4.3)
        K->>DB: Selector del paso Tn: _v2 si ESTADO_META = APPROVED y activa, si no la actual
        K->>M: Tn v2 (rango, payloads SLS|Tn|SI|r|f y SLS|Tn|NO|r|f)
    else ventana abierta (B6, B6U, B7, B11)
        K->>M: mensaje libre con botones Sí / No (ids SLS|D|id|Bx|SI|r|f)
    end
    alt Sí con la ruta ofrecida aún disponible
        C->>M: Sí
        K->>DB: RUTA_ELEGIDA = ruta ofrecida
        K->>M: B2 (pin)
    else No, o Sí con la ruta ya salida o su corte pasado
        C->>M: No / Sí tardío
        K->>M: B17 lista: rangos que quedan hoy (o siguiente hábil) + "Otro día"
        alt elige rango
            C->>M: list_reply SLS|R|id|3|20261210
            K->>DB: RUTA_ELEGIDA = R3
            K->>M: B2 (o B16 si ya había pin)
        else Otro día
            K->>M: B5 (NO_DISPONIBLE_HOY)
        end
    end
    C->>M: pin
    alt corte de la ruta elegida aún no pasó
        K->>DB: ruta = la elegida
        K->>M: B16 confirmación
    else pin después del corte (o sin elección)
        K->>DB: ruta = primera disponible (regla v4.3)
        K->>M: B16R (aviso de la nueva ruta) + B16
    end
    opt no pagada, interruptor encendido, 1 vez por orden y grupo
        K->>M: B18 "¿Cómo vas a pagar?" [Efectivo] [Transferencia]
    end
    alt Efectivo
        K->>M: B19 (1 vez)
    else Transferencia
        K->>M: B14 cuentas (ADR 007, 1 vez); se aceptan comprobantes
    end
```

### 2.2 Registro de plantillas y cambio por plantilla
**Plantillas nuevas.** La migración 025 siembra 3 plantillas. Todas comparten estos valores:
- `IDIOMA`: el de la plantilla actual del mismo paso (`es_DO`).
- `TIPO = 'COORDINACION'` y `CATEGORIA_ESPERADA = 'UTILITY'`.
- `PAUSA_MANUAL = 0`, `ESTADO_META = 'PENDING'` y `PRIORIDAD = 10`.
- Botones: `0 DISPONIBLE_SI "Sí"` y `1 DISPONIBLE_NO "No"`.

| Plantilla | Paso | HEADER (texto) | BODY (parámetros en orden ← fuente) |
|---|---|---|---|
| `delivery_coordination_first_v2` | T1 | `Hola {{customer_name}}` ← `CLIENTE_NOMBRE_SALUDO` | `company_name` ← `EMPRESA_O_GRUPO` (respaldo "Smart Logistic Solution"), `rango_inicio` ← `RANGO_INICIO`, `rango_fin` ← `RANGO_FIN` |
| `delivery_coordination_reminder_v2` | T2 | `Hola {{customer_name}}` | `company_name`, `rango_inicio`, `rango_fin` |
| `delivery_coordination_last_notice_v2` | T3 | `Hola {{customer_name}}` | `company_name`, `rango_inicio`, `rango_fin`, `deadline_time` ← `VENCE_HORA`, `deadline_date` ← `VENCE_FECHA` |

Las tres plantillas tienen el mismo encabezado (spec §3.1, 3.1b y 3.1c). La T2 actual no tiene encabezado; la nueva sí.

**Columnas nuevas en `SLS_WA_PLANTILLA`:**
- `ESTADO_META VARCHAR(20) NULL`. NULL significa "sin dato" y la plantilla se trata como aprobada.
- `ESTADO_META_UTC DATETIME2(3) NULL`.
- `ESTADO_META_MOTIVO NVARCHAR(300) NULL`.
- `PRIORIDAD TINYINT NOT NULL DEFAULT 0`.

**Selector.** `SelectorPlantilla.Coordinacion(plantillas, paso)` es una función pura:
- **Candidatas:** plantillas del paso pedido, de tipo `COORDINACION`, activas y con `EstadoMeta` nulo o igual a `APPROVED`.
- **Orden:** `Prioridad` de mayor a menor y, después, `Nombre`.
- **Usos:**
  - `ProcesadorOrden.EnviarPlantillaAsync` (sustituye la línea 646).
  - `ConstructorPlan.PlantillaActiva`.
  - `sp_SLS_WA_Alertas`, con la misma regla escrita en SQL.

Cada paso cambia de plantilla por su cuenta.

**Detección de la aprobación.** Hay dos vías:
- **Webhook:** nuevo `case "message_template_status_update"`.
  - Filtra por WABA.
  - Exige un nombre de 80 caracteres o menos y un `event` de la lista blanca.
  - Trata `REINSTATED` como `APPROVED`.
  - Llama a `sp_SLS_WA_Plantilla_Estado_Aplicar @Nombre, @EstadoMeta, @Idioma, @Motivo, @Origen='WEBHOOK'`.
- **Botón "Comprobar en Meta":** `POST /WhatsAppBot/Plantilla_Comprobar_Meta`.
  - Consulta a Meta con:

    ```text
    GET https://graph.facebook.com/{ver}/{WhatsApp_WabaId}/message_templates?name={nombre}&fields=name,status,language,category
    ```

    con `Authorization: Bearer` y `appsecret_proof`.
  - Toma la fila cuyo `language` coincide con el de la plantilla.
  - Aplica el estado con `@Origen='CONSULTA'`.
  - La llamada a Meta vive en `IConsultorPlantillasMeta`.

**`Estado_Aplicar`:**
- Bloquea con `UPDLOCK`.
- Escribe en `SLS_WA_CONFIG_HIST` solo si el estado cambió.
- Con `APPROVED`, actualiza `IDIOMA`.
- Devuelve `NOMBRE, ESTADO_ANTERIOR, ESTADO_META, CAMBIO`.
- Después se llama a `PublicarConfig()`.

**Efectos:**
- Hasta que Meta aprueba la plantilla nueva se envía la actual; desde la aprobación, la nueva.
- Si la nueva queda rechazada, pausada, desactivada o en `PAUSA_ERROR`, vuelve a usarse la actual.
- Pausar la plantilla nueva sirve para dar marcha atrás.

**Variables y payload:**
- `RANGO_INICIO` = `Hora(Salida)`.
- `RANGO_FIN` = `Hora(Salida + RangoDuracionMin)`.
- Payload: `SLS|{T1|T2|T3}|{SI|NO}|{ruta}|{yyyyMMdd}`, con la ruta y la fecha que vio el cliente.
- Si la segunda comprobación cambia la ruta (`ProcesadorOrden.cs:710-714`), la solicitud se vuelve a armar.

**Rutas que ofrecen T2 y T3:**
- Solo rutas de hoy (normalmente R1, porque salen a las 8:00).
- No salen en la ventana de pruebas ni después de R4 menos el margen.
- La lista que sigue a un "No" sí puede incluir el siguiente día hábil.

### 2.3 Ids interactivos y payloads (`IdsInteractivos`)
| Familia | Formato (regex con `\z`) | Uso |
|---|---|---|
| Plantilla v2 | `^SLS\|T([1-3])\|(SI\|NO)\|([1-4])\|(\d{8})\z` | T1, T2 y T3 v2 |
| Disponibilidad libre | `^SLS\|D\|(\d{1,9})\|(B6\|B6U\|B7\|B11)\|(SI\|NO)\|([1-4])\|(\d{8})\z` | B6, B6U, B7 y B11 |
| Rango | `^SLS\|R\|(\d{1,9})\|([1-4])\|(\d{8})\z` | Fila de B17 |
| Otro día | `^SLS\|R\|(\d{1,9})\|OTRO\z` | Fila "Otro día" |
| Pago | `^SLS\|P\|(\d{1,9})\|(EFE\|TRF)\z` | B18 |

- Las familias T y D se convierten en `AccionBoton { Accion = DISPONIBLE_SI|DISPONIBLE_NO, Origen, Ruta, Fecha }`.
- En las familias D, R y P se comprueba que el `CodigoId` pertenezca al grupo.
- Un id mal formado se trata como heredado o desconocido.
- Se añaden `WhatsAppBotones.DisponibleSi` y `WhatsAppBotones.DisponibleNo`.
- No cambian `SLS|B|`, `SLS|G|` ni los botones de las plantillas actuales.

### 2.4 Máquina de conversación (`MaquinaBot`)
- `OrdenBot` añade `RutaOfrecida`, `FechaRutaOfrecida`, `RutaElegida`, `FechaRutaElegida`, `PreguntaPagoEstado` y `FormaPagoElegida`.
- `ContextoBot` añade `TextoConfirmacion` y la duración del rango.
- S1, S2 y N1 funcionan igual sea cual sea el mensaje de origen.

| # | Entrada | Condición | Eventos | Transición (en `EN_RUTA` solo se registra E09) | Respuesta |
|---|---|---|---|---|---|
| S1 | Sí | `RutaElegible(r, f, ahora)` | E46 `{origen, respuesta:"SI", ruta, fecha, vigente:true}` | `RutaElegida = (r, f)`. `CONTACTANDO`, `NUEVA`, `PROGRAMADA` o `DEVUELTA_A_SLS` pasan a `EN_CONVERSACION`. `NO_DISPONIBLE_HOY` pasa a `EN_CONVERSACION` y se limpia. | **B2** |
| S2 (D6) | Sí | `ahora > salida − margen`, o la fecha ya pasó | E46 `{..., vigente:false}` | Como S1, pero sin fijar `RutaElegida` | **B17** con `RangosDisponibles` + "Otro día", y prefijo "La ruta de las {hora} ya salió." |
| N1 | No | — | E46 `{respuesta:"NO", ...}` | Como S2 | **B17** con `RangosTrasNo` + "Otro día" |
| R1 | Rango | Elegible y sin pin | E47 `{ruta, fecha, rango, vencido:false}` | `RutaElegida = RutaOfrecida = (k, d)` | **B2** |
| R2 | Rango | Elegible y con pin (D-A4) | E47 + E30 `{elegida:true}` | `RutaElegida`; se reasigna si la orden está en `LISTA_PARA_RUTA` o en almacén | **B16** |
| R3 | Rango | Ya no elegible | E47 `{vencido:true}` | — | **B17** con prefijo "Ese horario ya no está disponible." |
| R4 | Otro día | — | E47 `{otroDia:true}` + E39 | `NoDisponible` + `LimpiarRutaElegida` | **B5** |
| P1 | Pago | Orden activa | §2.7 | — | Según la forma de pago |
| PIN (D7) | Pin válido | — | E11 + E30 `{elegida, reasignada, rutaAnterior?}` | `RutaAsignadaConEleccion(ahora, RutaElegida, FechaRutaElegida)` | **B16**; si hubo reasignación, **B16R** + **B16**. B12 no cambia. |

- B13 confirma con B16 y aplica la misma reasignación.
- Si el plazo de 48 h vence sin pin, la orden pasa a `SIN_COORDINACION` aunque el cliente haya elegido un rango.
- `TransicionBot` añade `RutaOfrecida`, `RutaElegida` y `LimpiarRutaElegida`.
- Autores: el BOT registra E30, E39, E48 y E49; el CLIENTE registra E46, E47 y E50.

### 2.5 Calendario, ruta elegida y formato
`ConfigBot.RangoDuracionMin` toma su valor de `RANGO_DURACION_MIN` (180 por defecto).

| Función pura (`CalendarioRutas`) | Regla |
|---|---|
| `RutaElegible(r, fecha, ahora)` | La fecha es día hábil, está entre hoy y el siguiente día hábil, y además es posterior a hoy o `ahora <= salida − margen`. |
| `RangosDisponibles(ahora)` | Rutas de hoy con `ahora <= salida − margen`. Si no queda ninguna, las 4 del siguiente día hábil. |
| `RangosTrasNo(r, f, ahora)` | Rutas del día `f` posteriores a `r` que sigan elegibles. Si no queda ninguna, las 4 del siguiente día hábil después de `f`. Si `f < hoy`, `RangosDisponibles`. |
| `RutaAsignadaConEleccion(t, rE, fE)` | La ruta elegida si `fE > t.Date` o `t < fE + Corte(rE)`. Si no, `RutaAsignada(t)` con `Reasignada = (rE != null)`. |
| `PrimeraRutaElegible(ahora)` | `RangosDisponibles(ahora)[0]` |
| `FinRango(ruta)` | `Salida + RangoDuracionMin` |

- `RutaAsignadaConEleccion` se usa en `AplicarPin` y en `ReaccionesFactura` (líneas 56 y 62). En `ReaccionesFactura` no se envía mensaje.
- **B7 / `AvisoLibre` (D-A5):** si el cliente eligió una ruta y sigue vigente, solo se avisa de esa ruta o de una posterior.
- **B17** (`TiposRespuesta.Lista`):
  - Texto 3.2, con prefijo en los casos S2 y R3.
  - Botón: "Ver horarios".
  - Una sección "Hoy" o "Jueves 11/12" con una fila por rango, por ejemplo "11:30 AM a 2:30 PM".
  - Una sección "Otras opciones" con "Otro día".
  - Como máximo 5 filas.
- **B16:** el texto 3.3 literal, configurable. Reemplaza a B3 y B4.
- **B16R (D-A13, aceptado):** texto constante que va en el mismo mensaje, antes de B16:
  ```text
  La ruta de las {hora_elegida} ya salió. Su entrega queda en la ruta de {inicio} a {fin}{dia}.
  ```
  `{dia}` vale " del jueves 11/12" cuando la ruta no es de hoy.

### 2.6 Mensajes nuevos o cambiados
| Código | Tipo | Texto | Límite |
|---|---|---|---|
| B6 (cambia) | Botones Sí / No / Pedir ayuda (D-A11) | Spec 3.7, fila B6, + pie BAJA | 1.024 |
| B6U (nuevo) | Botones Sí / No / Pedir ayuda | Spec 3.7, fila "B6 (último aviso)", + pie BAJA | 1.024 |
| B7 (cambia) | Botones Sí / No | Spec 3.7, fila B7, + pie BAJA | 1.024 |
| B11 (cambia) | Botones Sí / No | Spec 3.7, fila B11, + pie BAJA | 1.024 |
| B16 | Texto | 3.3 (configurable) | 4.096 |
| B16R | Prefijo de B16 | §2.5 | 300 |
| B17 | Lista | 3.2 | 1.024 |
| B18 | Botones Efectivo / Transferencia | 3.4 (configurable) | 1.024 |
| B19 | Texto | 3.5 (configurable) | 4.096 |
| B14 | Texto | Sin cambios | — |

- Las respuestas no suman a `PROACTIVOS_USADOS`.
- B6, B6U, B7 y B11 son mensajes proactivos.
- El máximo de 3 plantillas por orden no cambia.

### 2.7 Pregunta de forma de pago (`ProcesadorPreguntaPago`)
1. **Cuándo se dispara.** En `ProcesadorEntrada` (paso 6), `TrasConfirmacionAsync` sustituye a la de `ProcesadorPagoInfo`. Se ejecuta después de B16, aunque B16 falle, y nunca lanza excepciones.
2. **Compuertas.** Si alguna se cumple, no se pregunta y se registra E49 con el motivo:
   - Interruptor `PAGO_MENSAJE_ACTIVO` apagado (`DESACTIVADO`).
   - Factura ya pagada (`FACTURA_PAGADA`).
   - `PagoInfoEstado = ENVIADO` (`YA_INFORMADO`).
   - Ventana de 24 h cerrada.
   - Falla la reserva atómica.
3. **Una sola pregunta por orden y por grupo.**
   - Tabla `SLS_WA_PAGO_PREGUNTA`, con PK `CODIGO_ID`.
   - `_Reservar` usa `UPDLOCK, HOLDLOCK`.
   - Solo se reserva si no hay fila o si la fila está en `FALLIDO` o `FUERA_VENTANA`.
4. **Envío de B18.** El resultado se clasifica con `ReglasPagoInfo.ClasificarFallo`:
   - Aceptado: `ENVIADO` + E48.
   - `TEMPORAL`: se reintenta una sola vez, en el paso `PAGO_PREGUNTA` (lease de 120 s).
   - Cualquier otro: E49.
5. **Respuesta del cliente.** `_Elegir` registra un E50 por orden.
   - **Efectivo:** B19 una sola vez, sin cuentas bancarias.
   - **Transferencia:** se llama a `ProcesadorPagoInfo.TrasConfirmacionAsync`, que envía B14 como máximo una vez, con E42 y las reglas de comprobantes vigentes.
   - Si la respuesta llega sin pregunta registrada, se registra E09.
6. Un comprobante que llega sin haber elegido Transferencia sigue la regla actual: se responde B1 y no se guarda.
7. No se tocan la orden, la ruta, los montos ni la factura.

### 2.8 Configuración
**Columnas nuevas en `SLS_WA_CONFIG`:**
- `RANGO_DURACION_MIN SMALLINT NOT NULL DEFAULT 180`, con `CHECK` entre 30 y 360.
- `CONFIRMACION_TEXTO`, de hasta 4.096 caracteres.
- `PAGO_PREGUNTA_TEXTO`, de hasta 1.024 caracteres.
- `PAGO_EFECTIVO_TEXTO`, de hasta 4.096 caracteres.

**Reglas:**
- Los textos se siembran con los literales de la spec. NULL significa "usar la constante".
- `Config_Guardar` recibe 4 parámetros opcionales y guarda historial por campo.
- `ValidadorConfigBot` añade los errores `RANGO_DURACION` y `TEXTO_LARGO`.
- B16R y los textos 3.7 son constantes de `TextosBot`.

### 2.9 Transición y compatibilidad
- Las plantillas actuales y los B6 ya enviados conservan sus botones.
- Si se vuelve a la versión anterior, un payload v2 se trata como desconocido y lleva a "pedir ubicación".
- Si el cliente ya recibió B14, se registra `YA_INFORMADO` y no se le pregunta.
- En la ventana de pruebas solo sale T1, y la T1 v2 no indica el día (D-A10).

### 2.10 Mensajes libres con Sí / No (spec 3.7, literales)
- Todos terminan con `LineaBaja` ("Responde BAJA si no deseas recibir más mensajes").
- Usan ids de la familia D.
- `{cliente}` es el primer nombre del cliente; `{empresa}` es la empresa o el grupo.

| Código | Cuándo se envía | Ruta ofrecida | Texto (spec 3.7) | Botones |
|---|---|---|---|---|
| **B6** | Ventana abierta, paso **T2** | Primera disponible de hoy | "Hola {cliente}. Aún no hemos coordinado la entrega de tu paquete de {empresa}. ¿Estarás disponible para recibirlo hoy entre las {rango_inicio} y las {rango_fin}?" | Sí / No / Pedir ayuda |
| **B6U** | Ventana abierta, paso **T3** | Primera disponible de hoy | "Hola {cliente}. Este es nuestro último aviso sobre tu paquete de {empresa}. ¿Estarás disponible para recibirlo hoy entre las {rango_inicio} y las {rango_fin}? Si no coordinamos la entrega antes de las {deadline_time} del {deadline_date}, no podremos programarla automáticamente." | Sí / No / Pedir ayuda |
| **B7** | `AvisoLibre`: 30 min antes del corte, con la ventana abierta y sin pin | La ruta del aviso (D-A5) | "Aún falta coordinar tu paquete de {empresa}. ¿Estarás disponible para recibirlo hoy entre las {rango_inicio} y las {rango_fin}?" | Sí / No |
| **B11** | Recoordinación con la ventana abierta | Primera elegible **de hoy** | "No pudimos entregar tu paquete de {empresa}. ¿Estarás disponible para recibirlo entre las {rango_inicio} y las {rango_fin}?" | Sí / No |

- **B6 y B6U.** `ProcesadorOrden.cs:488-492` hoy siempre envía B6. Con este cambio:
  - En el paso T2 (o el primero de la secuencia) se envía B6.
  - En el paso T3 se envía B6U. `deadline_*` sale de `VENCE_*`, igual que en la plantilla.
- **B11 [PROPUESTA ARCH, derivada del texto aprobado].**
  - Solo se envía con una ruta de hoy, porque el texto no dice el día.
  - De noche, con la ventana abierta, se programa para el inicio de la ventana del siguiente día hábil.
  - Si para entonces la ventana de 24 h se cerró, se envía T2 o T3, como hoy.
- "Sí" lleva a S1 o S2; "No" lleva a N1.
- B7 ya no pide la ubicación directamente.
- B11 mantiene el estado `EN_CONVERSACION`.
- Los botones antiguos de B6 (`SLS|B|id|UBIC|NODISP|PERSONA`) siguen funcionando.

### 2.11 Cadencia de T2 y T3 (D5: C1)
- **Sin cambios respecto a la v4.3.**
  - T2 sale la mañana del día hábil siguiente.
  - T3 sale la mañana del día del vencimiento.
  - Las dos ofrecen la primera ruta de hoy.
- Se mantienen 12 h entre plantillas, 1 por celular al día y un máximo de 3 por orden.
- No se toca el planificador.

## 3. Decisión de stack visual y UI
- **Dependencias:** ninguna nueva. Se usan Bootstrap 5, jQuery, SweetAlert y Font Awesome Free 6.5.1, que ya están en el proyecto. **No se autoriza ningún paquete.**
- **Componentes:** primitivas nativas (HV-FE-001).
- **Opciones > Bot WhatsApp > "Primer mensaje y pago"** (icono `fa-comments-dollar`):
  - Duración del rango, con vista previa.
  - Aviso si el rango termina después de las 9:00 PM o de la medianoche.
  - 3 cuadros de texto con contador `aria-live="polite"`.
- **Plantillas:**
  - Columna "Estado en Meta" con chip.
  - Marca "En uso" por paso.
  - Botón "Comprobar en Meta" (`fa-rotate`, `aria-label` con el nombre de la plantilla, 44 px).
- **Historial (`WA_Traza`):**
  - E46 a E50.
  - B6, B6U, B7 y B11.
  - B16, B16R y B17 a B19.
  - E30 con `elegida` y `reasignada`.
- **Accesibilidad:** WCAG 2.1 AA.

## 4. Alternativas descartadas
- **Aprobar plantillas solo a mano, sondear Meta o usar un interruptor "usar v2":** permiten activar una plantilla antes de que Meta la apruebe, o gastan llamadas sin necesidad.
- **Botones para los rangos:** WhatsApp admite como máximo 3 botones, y puede haber más rangos.
- **Decidir con `RUTA_OFRECIDA`:** ese campo cambia con el tiempo, así que el payload lleva la ruta y la fecha que vio el cliente.
- **Guardar la pregunta en `SLS_WA_PAGO_INFO`:** rompería la compuerta de comprobantes.
- **Asignar la ruta al tocar una opción de la lista:** contradice D29, porque el pin es el que confirma.
- **Mantener la ruta elegida aunque el pin llegue tarde:** contradice D7.
- **Que T2/T3 ofrezcan rutas de otro día:** contradice el ADR 008.
- **Una sola plantilla v2 para todos los pasos:** Meta aprueba cada texto por separado.
- **Cadencia C2:** el dueño la descartó.
- **B11 de noche ofreciendo la ruta de mañana sin decir el día:** el cliente lo leería como un horario de hoy.

## 5. Contratos

### 5.1 Endpoints
| Método | Ruta | Permiso | Request | Respuesta 200 | Errores |
|---|---|---|---|---|---|
| GET | `/WhatsAppBot/Configuracion` | Administrador | — | + `primerContacto` | 403 |
| POST | `/WhatsAppBot/Configuracion_Guardar` (`[ValidarAntiForgeryAjax]`) | Administrador | `ConfigPeticion` + `rangoDuracionMin?`, `confirmacionTexto?`, `pagoPreguntaTexto?`, `pagoEfectivoTexto?` | `{ success, version }` | 400 `VALIDACION` (`RANGO_DURACION`, `TEXTO_VACIO`, `TEXTO_LARGO`, `TEXTO_CONTROL`) · 409 `CONCURRENCIA` · 403 |
| GET | `/WhatsAppBot/Plantillas` | Sin cambios | — | + `estadoMeta`, `estadoMetaUtc`, `estadoMetaMotivo`, `prioridad`, `enUso` | Sin cambios |
| POST | `/WhatsAppBot/Plantilla_Comprobar_Meta` (antiforgery) | Igual que `Plantilla_Reanudar` | `{ plantilla }` (`^[a-z0-9_]{1,80}$`) | `{ success, estadoMeta, idioma, cambio }` | 400 · 404 `NO_EXISTE`/`NO_ENCONTRADA_EN_META` · 403 · 429 `ESPERE` (30 s) · 502 `META_NO_DISPONIBLE` (15 s)/`META_SIN_PERMISO` |
| POST | `/webhook/whatsapp` | HMAC | `field = message_template_status_update` | 200 (500 si no se guarda) | 401 |

```json
{ "$id": "PrimerContacto", "type": "object",
  "required": ["rangoDuracionMin","confirmacionTexto","pagoPreguntaTexto","pagoEfectivoTexto"],
  "properties": {
    "rangoDuracionMin":  { "type": "integer", "minimum": 30, "maximum": 360 },
    "confirmacionTexto": { "type": "string", "minLength": 1, "maxLength": 4096 },
    "pagoPreguntaTexto": { "type": "string", "minLength": 1, "maxLength": 1024 },
    "pagoEfectivoTexto": { "type": "string", "minLength": 1, "maxLength": 4096 } } }
```
```json
{ "$id": "WebhookEstadoPlantilla", "type": "object", "required": ["event","message_template_name"],
  "properties": {
    "event": { "enum": ["APPROVED","PENDING","REJECTED","PAUSED","DISABLED","FLAGGED","REINSTATED","PENDING_DELETION","IN_APPEAL","LIMIT_EXCEEDED","ARCHIVED"] },
    "message_template_name": { "type": "string", "maxLength": 80 },
    "message_template_language": { "type": "string", "pattern": "^[a-z]{2,3}(_[A-Z]{2})?$" },
    "reason": { "type": ["string","null"], "maxLength": 300 } } }
```

### 5.2 Eventos
| Código | Autor | Título | `datos` |
|---|---|---|---|
| E46 | CLIENTE | Respondió Sí / No | `{ origen: T1\|T2\|T3\|B6\|B6U\|B7\|B11, respuesta, ruta, fecha, vigente, payload }` |
| E47 | CLIENTE | Eligió horario / Otro día / Horario ya no disponible | `{ ruta?, fecha?, rango?, vencido, otroDia }` |
| E48 | BOT | Pregunta de forma de pago enviada | `{ codigo:"B18", grupo }` + `MENSAJE_ID` |
| E49 | BOT | Pregunta de forma de pago omitida o no enviada | `{ motivo: FACTURA_PAGADA\|DESACTIVADO\|YA_INFORMADO\|FUERA_DE_VENTANA\|INCIERTO\|DEFINITIVO\|TEMPORAL_AGOTADO\|SIN_DESTINO, codigo? }` |
| E50 | CLIENTE | Forma de pago elegida o cambiada | `{ forma, anterior }` |
| E30 (ya existe) | BOT | Ruta asignada | + `elegida`, `reasignada`, `rutaAnterior?` |

### 5.3 Migración `025_plantillas_si_no_pregunta_pago` (up/down, repetible, UTF-8 con BOM, sin `USE`)
**Compuerta:** `THROW 51200` si falta la 023 (`PRUEBA_ACTIVA`) o la 024 (según `dbo.Migraciones_Historial`).

```sql
-- Ilustrativo (contrato, no implementación)
ALTER TABLE dbo.SLS_WA_PLANTILLA ADD ESTADO_META VARCHAR(20) NULL, ESTADO_META_UTC DATETIME2(3) NULL, ESTADO_META_MOTIVO NVARCHAR(300) NULL,
  PRIORIDAD TINYINT NOT NULL CONSTRAINT DF_SLS_WA_PLANTILLA_PRIORIDAD DEFAULT (0);
ALTER TABLE dbo.SLS_WA_ORDEN ADD RUTA_ELEGIDA TINYINT NULL CONSTRAINT CK_SLS_WA_ORDEN_RUTA_ELEGIDA CHECK (RUTA_ELEGIDA BETWEEN 1 AND 4),
  FECHA_RUTA_ELEGIDA DATE NULL, RUTA_ELEGIDA_UTC DATETIME2(3) NULL;
ALTER TABLE dbo.SLS_WA_CONFIG ADD RANGO_DURACION_MIN SMALLINT NOT NULL CONSTRAINT DF_SLS_WA_CONFIG_RANGO DEFAULT (180)
    CONSTRAINT CK_SLS_WA_CONFIG_RANGO CHECK (RANGO_DURACION_MIN BETWEEN 30 AND 360),
  CONFIRMACION_TEXTO NVARCHAR(MAX) NULL, PAGO_PREGUNTA_TEXTO NVARCHAR(MAX) NULL, PAGO_EFECTIVO_TEXTO NVARCHAR(MAX) NULL;   -- + CHECK LEN 4096/1024/4096
CREATE TABLE dbo.SLS_WA_PAGO_PREGUNTA (CODIGO_ID INT NOT NULL PRIMARY KEY, GRUPO_ID UNIQUEIDENTIFIER NOT NULL, LIDER_CODIGO_ID INT NOT NULL,
  WAMID_ORIGEN VARCHAR(150) NOT NULL, ESTADO VARCHAR(12) NOT NULL /* RESERVADO|ENVIANDO|REINTENTO|ENVIADO|FALLIDO|INCIERTO|FUERA_VENTANA */,
  INTENTOS TINYINT NOT NULL DEFAULT 0, PROXIMO_INTENTO_UTC DATETIME2(3) NULL, LEASE_HASTA_UTC DATETIME2(3) NULL, INSTANCIA VARCHAR(60) NULL,
  RESERVADO_UTC DATETIME2(3) NOT NULL, ENVIADO_UTC DATETIME2(3) NULL, MENSAJE_ID BIGINT NULL, ERROR_CODIGO INT NULL, ERROR_TEXTO NVARCHAR(300) NULL,
  FORMA_ELEGIDA VARCHAR(13) NULL /* EFECTIVO|TRANSFERENCIA */, FORMA_UTC DATETIME2(3) NULL, EFECTIVO_RESPONDIDO_UTC DATETIME2(3) NULL);
```

**Siembra (literales `N''`):**
- Textos exactos de §9 (spec §3.1, 3.1b y 3.1c).
- `_PARAM`: `customer_name` en el HEADER de las 3 plantillas; el BODY en el orden de §2.2.
- `_BOTON`: Sí / No.
- Configuración: textos 3.3, 3.4 y 3.5.

**SP nuevos:**
- `sp_SLS_WA_Plantilla_Estado_Aplicar`.
- `sp_SLS_WA_PagoPregunta_Reservar`, `_Resultado`, `_Reclamar`, `_Contexto` y `_Elegir`.

**SP modificados con `CREATE OR ALTER`, partiendo de su última definición:**
- `Plantilla_Listar` (019).
- `Orden_Contexto` (022): el conjunto 1 añade `PREGUNTA_PAGO_ESTADO` y `FORMA_PAGO_ELEGIDA`; el conjunto 11 añade `ESTADO_META` y `PRIORIDAD`.
- `Orden_Aplicar` (019): añade `@RutaElegida`, `@FechaRutaElegida` y `@LimpiarRutaElegida`.
- `Alertas` (022).
- `Config_Obtener` (023).
- `Config_Guardar` (024).

**Down (compuerta 51291):**
- Restaura las definiciones anteriores y borra lo nuevo.
- Las plantillas v2 sin uso se borran; las usadas se pausan.
- [Seguro] Se pierden las elecciones de ruta y de forma de pago.

La migración no se edita una vez aplicada.

## 6. Seguridad
- **Autorización:**
  - La configuración es solo para administradores (403 si no lo es).
  - `Comprobar_Meta` exige el permiso de `Plantilla_Reanudar` y antiforgery.
  - El webhook sigue validando la firma HMAC `X-Hub-Signature-256` y filtra por WABA y número.
- **Validación de entrada:**
  - Regex de lista blanca con `\z` y longitud máxima.
  - `CodigoId` comprobado contra el grupo.
  - Fecha leída con `ParseExact`.
  - Ruta entre 1 y 4, y fecha entre hoy y el siguiente día hábil.
  - `event` y `language` en lista blanca.
  - `reason` saneado.
- **Secretos:** el token va en `Authorization` junto con `appsecret_proof`, y los logs se sanean. No hay secretos nuevos.
- **Datos:**
  - B17 y B18 no muestran montos.
  - El Historial no copia textos ni cuentas bancarias.
- **Gobernanza:** las plantillas son de categoría UTILITY y la cadencia no cambia, así que el costo tampoco. El dueño crea las plantillas, suscribe el webhook y aplica la 025.

## 7. Plan de implementación
- **Worktree:** `.claude/worktrees/t1-si-no`, sobre `development` actualizado (incluye la 024).
- **Commit:** `feat(whatsapp-bot): plantillas con Si o No, rangos y pregunta de forma de pago` (versión menor). No se hace commit ni push sin autorización del dueño.

**backend-dev**
1. Migración 025 (up y down) y `mssql_database/tests/025_plantillas_si_no_pregunta_pago_casos.sql`.
2. `CapaEntidad`:
   - `MetaInteractive.ListReply`
   - DTO de lista
   - `WhatsAppBotones`
   - `BotConfig` y `ConfigPeticion`
   - `BotOrden`
   - `BotPlantillaEstado` y `BotPlantilla`
   - DTOs de `PagoPregunta`
   - `BotOrdenCambio`
3. `CapaDatos/CD_WhatsAppBot` y `LlamadasBot`.
4. `CapaNegocio/WhatsAppBot`:
   - `SelectorPlantilla`.
   - `ProcesadorOrden`: selector, `FinRango`, payload, B6 o B6U según el paso, y B11 solo con ruta de hoy.
   - `ConstructorPlan`, `VariablesPlantilla` y `ConfigBot`.
   - `InterpreteEntrada`, `CalendarioRutas`, `IdsInteractivos` y `MaquinaBot`.
   - `TextosBot`: B6, B6U, B7 y B11 de la spec 3.7 con `LineaBaja`; B16, B16R y B17 a B19; eliminar B3 y B4.
   - `ReaccionesFactura` y `PlanificadorOrden.AvisoLibre`.
   - `ConstructorMensajesBot.Lista` y `EnviadorLibreWhatsApp`.
   - `ProcesadorPreguntaPago` y el paso `PAGO_PREGUNTA`.
   - `ProcesadorEntrada` y `ProcesadorWebhook`.
   - `IConsultorPlantillasMeta`.
   - `ValidadorConfigBot` y `CN_WhatsAppBot`.
5. `WhatsAppBotController`: acción `Plantilla_Comprobar_Meta`, campos nuevos y la ruta `whatsapp_bot.plantillaComprobarMeta` en `_ConfiguracionRutas.cshtml`.

**frontend-dev**

6. `WA_Config.js` y `WA_Config_Panel.js`: sección "Primer mensaje y pago", con la misma validación que el servidor y `hayCambios()`.
7. `htmlPlantillas`: "Estado en Meta", "En uso" y el botón "Comprobar en Meta".
8. `WA_Traza.js`: E46 a E50, B6, B6U, B7, B11, B16, B16R, B17 a B19 y E30.
9. Novedades en `Notas_Version.js` y `Tutor.js`:
   - Formato: `para: ["Interno"]`. Ejecutar `validar-nota.mjs --proyecto` hasta que no quede ninguna infracción.
   - "Nuevo: los mensajes del bot preguntan al cliente si puede recibir en el horario de la ruta (Sí/No). Dónde: Bot WhatsApp."
   - "Nuevo: si el cliente responde No o la ruta ya salió, elige otro horario disponible. Dónde: Bot WhatsApp."
   - "Mejorado: nuevo mensaje de confirmación; avisa si la entrega pasó a otra ruta. Dónde: Bot WhatsApp."
   - "Mejorado: las cuentas bancarias solo se envían si el cliente elige pagar por transferencia. Dónde: Bot WhatsApp."
   - "Nuevo: puedes cambiar la duración del horario de entrega y los textos de pago. Dónde: Opciones > Bot WhatsApp."
   - "Nuevo: ves si cada plantilla está aprobada en Meta. Dónde: Opciones > Bot WhatsApp > Plantillas."

**qa-engineer**

10. Pruebas de §8:
    - Añadir `BotPlantillasSiNoTests.cs`, `BotPreguntaPagoTests.cs` y `BotMigracion025Tests.cs` a la lista de `csc` de `.github/workflows/backend-iis-deploy.yml`.
    - Actualizar `BotMaquinaTests`, `BotPagoInfoTests`, `BotWebhookPanelTests`, `BotConfigPaginaTests`, `BotProcesadorOrdenTests`, `BotPlanificadorTests` y `BotAjustesB9Tests`.
11. README: versión menor, registro de cambios y número de pruebas.
12. Pruebas de novedades sin fijar el número de versión.
13. Documentación JSDoc y XML.

**Dueño**

14. Crear las 3 plantillas en cada WABA (§9).
15. Suscribir `message_template_status_update`.
16. Aplicar la 025.

## 8. Plan de pruebas
**C# (`BotPlantillasSiNoTests.cs`)**
- **Selector por paso:**
  - `PENDING` → la actual.
  - `APPROVED` → la v2.
  - `APPROVED` + pausa → la actual.
  - `REJECTED`, `PAUSED` o `PAUSA_ERROR` → la actual.
  - Ninguna candidata → `null`.
  - `EstadoMeta` nulo → elegible.
  - Cada paso es independiente.
- **Variables:**
  - T1 a las 09:40 → "11:30 AM" / "2:30 PM".
  - T1 a las 17:50 → "6:00 PM" / "9:00 PM".
  - Con 120 min de duración → "1:30 PM".
  - **T2 v2 con HEADER `customer_name`** y 3 parámetros en el BODY.
  - T3 v2 con `deadline_*`.
- **Restricciones de envío:**
  - T2 y T3 v2 solo salen con una ruta de hoy.
  - A las 22:14, con la ventana de pruebas, solo sale T1.
  - La cadencia queda igual (regresión).
- **Ids:**
  - Familias T, D (incluida B6U), R y P válidas.
  - Inválidos: T4, ruta 5, fecha 20261332, salto de línea, más de 64 caracteres y `CodigoId` ajeno.
- **`CalendarioRutas`:**
  - `RangosTrasNo` con los casos de HU-03 y con un feriado.
  - Límites de `RutaElegible`.
  - `RutaAsignadaConEleccion` con R3 elegida: a las 15:29 → R3; a las 15:31 → R4 con `Reasignada`; sin elección → sin `Reasignada`; elegida mañana → mañana.
  - Títulos de 24 caracteres o menos.
- **`MaquinaBot`:**
  - S1 desde todos los orígenes, con E46 y su origen.
  - S2: R1 ofrecida y "Sí" a las 12:10 → B17 con R2, R3, R4 y "Otro día".
  - S2: "Sí" a R4 a las 17:58 → las 4 rutas del siguiente día hábil; elige → B2 → pin → B16.
  - N1 y R1 a R4.
  - PIN:
    - Elige R1 y manda el pin a las 11:45 → R2. Se envía B16R ("La ruta de las 11:30 AM ya salió. Su entrega queda en la ruta de 1:30 PM a 4:30 PM.") + B16, y E30 con `reasignada:true, rutaAnterior:1`.
    - Pin a tiempo → solo B16.
    - Pin sin elección → solo B16.
    - Pin después de R4 → R1 del siguiente día hábil, con " del jueves 11/12".
  - B13 y los botones antiguos siguen igual.
- **Mensajes libres:**
  - B6, B6U, B7 y B11 coinciden letra por letra con la spec 3.7, incluido el pie BAJA.
  - Paso T2 → B6; paso T3 → B6U con `deadline_*`.
  - "Pedir ayuda" → `PAUSA_AYUDA`.
  - B7 respeta la ruta elegida.
  - **B11 a las 22:00 con la ventana abierta → no se envía y se programa para el inicio de la ventana del siguiente día hábil.**
  - Si la ventana está cerrada en ese momento → T2 o T3.
  - B11 con ruta de hoy → se envía y la orden queda `EN_CONVERSACION`.
- **Plazo:**
  - Con rango elegido y sin pin al vencer → `SIN_COORDINACION`.
  - `ReaccionesFactura` reasigna la ruta.
- **Textos:**
  - B16 coincide byte a byte con 3.3.
  - La siembra de T1, T2 y T3 coincide con la spec 3.1, 3.1b y 3.1c.
  - La lista B17 respeta los límites.
- **Webhook:**
  - Aplica el estado y publica la configuración.
  - Descarta mensajes de otra WABA.
  - Ignora `event` desconocidos.
  - `REINSTATED` → `APPROVED`.
- **`Comprobar_Meta`:**
  - Respuestas 403, 400, `META_SIN_PERMISO` y 429.
  - El token no aparece en la URL ni en los logs.

**C# (`BotPreguntaPagoTests.cs`)**
- No pagada → B16, después B18, y ningún B14.
- Pagada → no se pregunta y se registra E49.
- Interruptor apagado → no se pregunta.
- Mensaje repetido → una sola B18.
- Grupo mixto → una sola B18.
- `YA_INFORMADO` → no se pregunta.
- Un solo reintento.
- Efectivo → una B19 y ningún B14.
- Transferencia → B14 + E42, y el comprobante se guarda.
- Efectivo y después Transferencia → B14 una sola vez.
- Comprobante después de Efectivo → B1.
- `PROACTIVOS_USADOS` no cambia.

**C# (`BotMigracion025Tests.cs`)**
- Sin `USE`.
- Con compuerta.
- 6 `CREATE OR ALTER`.
- `CHECK` correctos.
- Archivo con BOM.
- Siembra de las 3 v2 con HEADER.

**Node**
- `wa-config.test.js`: sección "Primer mensaje y pago" y columna "Estado en Meta".
- `wa-traza.test.js`: E46 a E50, B6, B6U, B7, B11, B16, B16R, B17 a B19 y E30 con `reasignada`.
- Regresión del resto.

**SQL (`025_..._casos.sql`, con `ROLLBACK`)**
- `Estado_Aplicar`.
- `PagoPregunta_Reservar` y `_Elegir`.
- `Orden_Aplicar` con ruta elegida.
- `Config_Guardar` y sus `CHECK`.
- Siembra y `IDIOMA`.
- `Alertas`.
- up → down → up.

**Pruebas manuales con el dueño**
- Plantilla en `PENDING` → sale la actual.
- Al aprobarse la v2 → cambia ese paso.
- Recorridos:
  - Sí → pin → B16 → B18 → Transferencia → B14 → comprobante.
  - No → lista → R3.
  - "Sí" tardío.
  - Pin tardío → B16R.
  - Otro día.
  - B11.

## 9. Textos para enviar las plantillas a Meta (lo hace el dueño; literales de la spec)
**Configuración común de las 3 plantillas:**
- Categoría UTILITY.
- Idioma "Spanish (DOM)" (`es_DO`).
- Variables con nombre.
- Encabezado de texto: `Hola {{customer_name}}` (ejemplo `Kelvin`).
- Botones de respuesta rápida: 1 `Sí`, 2 `No`.
- Sin pie.
- Se crean en la WABA de cada entorno.

### 9.1 `delivery_coordination_first_v2` (T1, spec 3.1)
```text
Tenemos un paquete de {{company_name}} listo para entregar. ¿Estarás disponible para recibirlo entre las {{rango_inicio}} y las {{rango_fin}}?
```
Ejemplos: `MANDADOS SLS`, `11:30 AM`, `2:30 PM`.

### 9.2 `delivery_coordination_reminder_v2` (T2, spec 3.1b)
```text
Aún no hemos coordinado la entrega de tu paquete de {{company_name}}. ¿Estarás disponible para recibirlo hoy entre las {{rango_inicio}} y las {{rango_fin}}?
```
Ejemplos: `MANDADOS SLS`, `11:30 AM`, `2:30 PM`.

### 9.3 `delivery_coordination_last_notice_v2` (T3, spec 3.1c)
```text
Este es nuestro último aviso sobre tu paquete de {{company_name}}. ¿Estarás disponible para recibirlo hoy entre las {{rango_inicio}} y las {{rango_fin}}? Si no coordinamos la entrega antes de las {{deadline_time}} del {{deadline_date}}, no podremos programarla automáticamente.
```
Ejemplos: `MANDADOS SLS`, `11:30 AM`, `2:30 PM`, `9:40 AM`, `sábado 12/12`.

Después de crearlas, hay que suscribir `message_template_status_update` en el webhook de cada app.

## 10. Riesgos y consecuencias
**A favor**
- [+] Un solo flujo Sí/No.
- [+] Cambio automático, independiente y reversible.
- [+] Sin cambios de cadencia ni de costo.
- [+] La reasignación está en una sola función y se avisa al cliente.

**En contra**
- [−] Cambia la regla de que el cliente no elige ruta. [Probable] La carga puede concentrarse en algunas rutas; se puede vigilar en "Listas por ruta".
- [−] Habrá 3 aprobaciones de Meta en paralelo. Mientras tanto, unas órdenes usarán plantillas actuales y otras v2; funciona porque cada payload es autosuficiente.
- [−] B7 añade un toque más antes de enviar la ubicación.
- [−] Un B11 de noche se aplaza a la mañana siguiente.
- [−] [Especulando] Puede que el token no tenga permiso para leer plantillas. En ese caso solo funciona el webhook, y si tampoco llega, la plantilla nueva no se activa (falla de forma segura).
- [−] La T1 v2 no dice el día de la entrega.
- [−] Con una duración de 360 min, el rango de R4 termina a medianoche.
- [−] La 025 redefine 6 SP.
- [−] [Probable] Algunos clientes de WhatsApp muestran peor las listas. Si el cliente responde con texto, recibe B1.

## 11. Decisiones del dueño (todas resueltas el 10/12/2026)
- **Decisiones principales:** D5 (cadencia C1), D6, D7 y P10 (textos aprobados).
- **Recomendaciones aceptadas:**
  - **D-A1:** Cambio automático al recibir APPROVED; "Pausar" fuerza la plantilla actual.
  - **D-A2:** Nombres `_v2`, encabezado `Hola {{customer_name}}` en las 3 e idioma `es_DO`.
  - **D-A3:** "Sí" vale hasta la salida menos el margen.
  - **D-A4:** Si el cliente elige un rango después del pin, se reasigna la ruta y se envía B16.
  - **D-A5:** B7 no ofrece rutas anteriores a la elegida.
  - **D-A6:** Efectivo y Transferencia respetan el interruptor de pago.
  - **D-A7:** La confirmación es editable.
  - **D-A8:** Quien ya recibió las cuentas no recibe la pregunta.
  - **D-A9:** El día va en el título de la sección de la lista.
  - **D-A10:** Fin de producción automático.
  - **D-A11:** B6 y B6U conservan "Pedir ayuda".
  - **D-A12:** T2 y T3 v2 solo ofrecen rutas de hoy.
  - **D-A13:** Texto de B16R aceptado.
- **Derivadas por el architect al alinear con la spec 3.7:**
  - B6U es la variante de último aviso de B6 (paso T3).
  - B11 solo se envía con una ruta de hoy y, de noche, se aplaza al inicio de la ventana del siguiente día hábil.

## Anexo 10/12/2026: textos enviados a Meta

El dueño pidió emojis y Meta exige que el cuerpo no termine en variable. Se enviaron a revisión (UTILITY, es_DO, encabezado `Hola {{customer_name}}`, botones Sí / No):

- `delivery_coordination_first_v2` (id 1519936850003387): «📦 Tenemos un paquete de {{company_name}} listo para entregar. / 🕒 ¿Estarás disponible para recibirlo entre las {{rango_inicio}} y las {{rango_fin}}? / 👇 Toca una opción para responder.»
- `delivery_coordination_reminder_v2` (id 2014377546185657): «⏰ Aún no hemos coordinado la entrega de tu paquete de {{company_name}}. 📦 / 🕒 ¿Estarás disponible para recibirlo hoy entre las {{rango_inicio}} y las {{rango_fin}}? / 👇 Toca una opción para responder.»
- `delivery_coordination_last_notice_v2` (id 2365158900899927): «⚠️ Este es nuestro último aviso sobre tu paquete de {{company_name}}. 📦 / 🕒 ¿Estarás disponible para recibirlo hoy entre las {{rango_inicio}} y las {{rango_fin}}? / 📅 Si no coordinamos la entrega antes de las {{deadline_time}} del {{deadline_date}}, no podremos programarla automáticamente.»

El código solo depende de los nombres de las variables, no del cuerpo.
