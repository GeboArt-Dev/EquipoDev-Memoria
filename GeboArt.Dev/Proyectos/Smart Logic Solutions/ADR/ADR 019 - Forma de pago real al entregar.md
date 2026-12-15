---
tags: [smart-logic-solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: forma-de-pago-real-al-entregar
estado: APROBADO
fecha: 2026-12-15
revision: 2 (respuestas del dueño a D-8, D-9 y D-11, 15/12/2026)
autor: architect
migracion: 057
version_objetivo: 2.28.0 (feat, sube la menor; la fija el CI)
---

**Renumeración de eventos (15/12/2026).** El #269 ya usa E59 y E60 en el Historial del bot. Los eventos de esta feature pasan a ser E61 (método registrado al entregar), E62 (corrección), E63 (incidencia abierta) y E64 (incidencia resuelta). Donde este documento dice E59, E60, E61 o E62 para esta feature, léase E61, E62, E63 o E64.


# ADR 019 - Forma de pago real al entregar

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Forma de pago real al entregar|Spec - Forma de pago real al entregar]] (APROBADA v2, ajuste 4) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Forma de pago real al entregar|UX - Forma de pago real al entregar]] · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 015 - Rediseño Cierre de caja|ADR 015]] (transferencia en la entrega, Enmienda 1 «sin Anular») · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 013 - Trazabilidad del dinero|ADR 013]] (recepción y movimientos) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 018 - Devolucion reasignacion almacen|ADR 018]] (candado por orden, devolución a almacén) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 014 - Rediseno mensajes de coordinacion v3|ADR 014]] (cola «Pagos por confirmar», `mensajeroHub`)

**Diagnóstico.** [Seguro] La caja exige efectivo que el cliente pagó por transferencia porque la entrega (`sp_Mensajero_Entregar`, migración 048) solo cambia el estado a `E. CLIENTE` y nunca registra cómo se cobró; informar la transferencia es un botón aparte y opcional (`Pago_Transferencia_Informar`). La solución es **un dato nuevo, inmutable y separado** (método de pago reportado) que se escribe en la **misma transacción** que la entrega, y que **reutiliza** `CAJA_TRANSFERENCIA` para todo lo que ya calcula la caja. Ningún estado de la orden, de la factura ni del bot cambia; la recepción, el cierre y la liquidación siguen leyendo exactamente lo mismo que hoy.

Taxonomía: `[Seguro]` verificado en el código de `development` (copia de solo lectura `lectura-development`) o en ADR aprobados · `[Probable]` deducción de alta confianza · `[Especulando]` hipótesis no contrastada.

**Pre-flight de memoria.** [Seguro] `Aprendizajes/Hipotesis-Validadas.md` no tiene hipótesis invalidadas de SQL, transacciones, triggers ni de este proyecto: no se descarta ninguna alternativa por memoria. [Seguro] Restricción heredada que **sí** condiciona el diseño: ADR 015, Enmienda 1 (13/12/2026), «una transferencia no se anula: solo se confirma o se marca No recibida» (ver D-7).

**Renumeración (15/12/2026).** La migración de esta feature es la **058** (la 057 la ocupa el #268; el #269 usó la 059). Donde este ADR dice 057, léase 058. La 058 no toca los objetos de WhatsApp que redefine la 059.

**Aprobación (15/12/2026).** El dueño aprobó el ADR completo, con D-7 («Correcto») y D-10 («Sí»).

**Revisión 2 (15/12/2026).** El dueño aprobó D-8 («Correcto») y D-9 («Bien») y cambió D-11: el Historial y «Mi dinero» de la app del mensajero **sí** muestran, por orden y en total, Efectivo, Transferencia y Total (= Efectivo + Transferencia). Cambios: §2.5 (D-11), §2.7 (regla de montos), §5.2 (objetos 5 y 8b), §5.6 (E10–E12), §6, §9, §10 y §11. D-7 y D-10 siguen sin respuesta.

---

## 1. Contexto

### 1.1 Historias cubiertas
| Historia | Cómo la cubre este ADR |
|---|---|
| HU-1 Pregunta obligatoria | `sp_Mensajero_Entregar` exige método si el saldo es > 0 (§5.2, §5.3) |
| HU-2 Pago mixto | Montos validados en C#, JS y SP; transferencia parcial vía `sp_Caja_Transferencia_Informar` |
| HU-3 Comprobante del bot sin duplicar | Una sola fila activa por asignación (`UX_CAJA_TRANSFERENCIA_ACTIVA`, ya existe) y regla «la transferencia activa existente manda» (§2.4) |
| HU-4 Sin saldo, devoluciones, API | Saldo 0: sin pregunta ni registro; `sp_Mensajero_Devolver` no cambia; la orden de API pasa por el mismo SP |
| HU-5 Quitar botón opcional | Se retira la acción `Pago_Transferencia_Informar` y el modal `#MJ_Transferencia` |
| HU-6 Corrección interna | `sp_Caja_Pago_Metodo_Corregir` (nuevo) |
| HU-7 Ver método y confirmación | `fn_Caja_Pago_Metodo` + `sp_Caja_Pago_Metodo_Lista` (lectura única), `sp_Mensajero_Entregadas_Caja` y, por D-11, `sp_Mensajero_Entregas` con Efectivo/Transferencia/Total en Historial y «Mi dinero» |
| HU-8 Novedades | `Notas_Version.js` (§10) |
| HU-9 Incidencia de conciliación | `CAJA_PAGO_INCIDENCIA` + `sp_Caja_Pago_Incidencia_Resolver` + trigger de bloqueo (§2.3, §5.5) |

### 1.2 Lo que ya existe y se reutiliza (verificado)
- [Seguro] `CAJA_TRANSFERENCIA` (043; CK de estado V2 y transiciones P→C, P→N, C→N de la 044), una activa (P o C) por asignación, nunca se borra.
- [Seguro] `sp_Caja_Transferencia_Informar` (043) acepta asignaciones `ASIGNADA` o `E. CLIENTE`, valida monto ≤ pendiente y toma el candado `CAJA_RECEPCION|DELIVERY|<id>`.
- [Seguro] `fn_Caja_Transferencia_Por_Confirmar` (043) une las filas P y las órdenes del bot con comprobante `GUARDADO` sin fila en `CAJA_TRANSFERENCIA`; deja de tomar la del bot en cuanto existe una fila para la asignación (RN-31).
- [Seguro] `fn_Caja_Recepcion_Ordenes` (051) marca `TR_POR_CONFIRMAR` y `sp_Caja_Recepcion_Consultar` (043) saca esas órdenes de la recepción. Efectivo exigido = pendiente − `TR_CONFIRMADA` (`ReglasRecepcion.Resumen`).
- [Seguro] `sp_Caja_Transferencia_Confirmar` (043) y `sp_Caja_Transferencia_No_Recibida` (044) crean la fila del bot (C o N) si no existe; exigen `fn_Caja_Transferencia_Puede_Confirmar` (administrador o `FACTURA_DELIVERY_ASIGNAR`).
- [Seguro] `sp_Orden_Bloquear_Interno` (048), candado `SLS_ORDEN_<nf>`.
- [Seguro] `mensajeroHub` con `PagoEstado(deliveryId, AvisoPago)` tras confirmar o marcar «No recibida» (`WhatsAppBotController.Pago_Confirmar`/`Pago_No_Recibida`).
- [Seguro] Historial del bot (`sp_SLS_WA_Traza`, 042) lee `SLS_WA_EVENTO` por `CODIGO_ID` sin exigir `SLS_WA_ORDEN`.
- [Seguro] Historial y «Mi dinero» de la app del mensajero: `MensajeroController.Historial`, `Resumen` y `Semana` → `CN_Mensajero` → `CD_Mensajero.Entregas` → `sp_Mensajero_Entregas` (definición vigente en la 001; nunca se redefinió). Los totales de ganancia salen de `CN_Mensajero.Totales` (`Mensajero_Totales`: `CANTIDAD`, `BRUTO`, `DESCUENTO`, `NETO`) y la pantalla los pinta con `MJ_Totales` y `MJ_Tarjeta_Entrega` (`Mensajero.js`).

---

## 2. Decisión

### 2.1 Resumen
1. **Dato nuevo, tabla nueva e inmutable `CAJA_PAGO_METODO`**: una fila por registro (entrega) o corrección; la vigente es la de mayor `METODO_ID` de la asignación. Es a la vez el dato y su auditoría (RN-12).
2. **Incidencia en tabla nueva `CAJA_PAGO_INCIDENCIA`**: una abierta como máximo por asignación; solo pasa de Abierta a Resuelta; nunca se borra. El doble cobro (Caso B) es una columna de la incidencia (`DOBLE_COBRO_MONTO`), no una tabla.
3. **La transferencia sigue siendo `CAJA_TRANSFERENCIA`**: la entrega con Transferencia o mixto llama a `sp_Caja_Transferencia_Informar`; la confirmación y «No recibida» son las de hoy. Se añade solo el origen `I` (registrada por el personal interno).
4. **Entregar = un solo SP y una sola transacción** (`sp_Mensajero_Entregar` redefinido): estado de hoy + método + transferencia + incidencia.
5. **Bloqueo de la incidencia en un solo punto**: trigger `TR_CAJA_TRANSFERENCIA_INCIDENCIA` que rechaza cualquier alta o cambio de la transferencia de una asignación con incidencia abierta. Así Confirmar/No recibida de la cola, de la recepción, de «Verificar con el banco» y del bot quedan bloqueados sin reescribir esos SP. El resolvedor cierra primero la incidencia y luego llama a los SP existentes, todo en una transacción.
6. **Lectura única** (`fn_Caja_Pago_Metodo` + `sp_Caja_Pago_Metodo_Lista`) para consulta de entregas, Historial del bot, Recibir dinero y cierre: los SP grandes de recepción y cierre **no se redefinen**; el controlador añade los datos a su respuesta.
7. **Montos cobrados al cliente por orden (D-11)**: una sola regla en `fn_Caja_Pago_Metodo` (`COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL`, §2.7) que usan la sección «Entregadas por entregar en caja», el Historial y «Mi dinero» de la app del mensajero; los totales son la suma de las órdenes y se calculan en `CN_Mensajero.Totales`.

### 2.2 Flujo de entrega
```mermaid
sequenceDiagram
    autonumber
    participant App as App mensajero (Mensajero.js)
    participant C as MensajeroController.Entregar
    participant N as CN_Mensajero + ReglasMetodoPago
    participant SP as sp_Mensajero_Entregar (057)
    participant TR as sp_Caja_Transferencia_Informar
    App->>App: saldo > 0 → hoja «Entregar» (sin opción marcada)
    App->>C: POST nfactura, metodo, montoTransferencia
    C->>N: valida sesión y montos (mismo texto que la pantalla)
    N->>SP: @METODO, @MONTO_TRANSFERENCIA, @EJECUTOR_REAL_ID
    SP->>SP: BEGIN TRAN · candado CAJA_RECEPCION|DELIVERY|id · candado SLS_ORDEN_nf
    SP->>SP: validaciones de hoy (dueño, ASIGNADA, devolución en almacén)
    SP->>SP: saldo = TOTAL − PAGO; 0 → entrega de hoy sin método
    SP->>SP: UPDATE E. CLIENTE (igual que hoy)
    alt Transferencia o mixto y sin transferencia activa
        SP->>TR: @ORIGEN 'M', @MONTO (anidado)
    end
    SP->>SP: INSERT CAJA_PAGO_METODO (ORIGEN 'E')
    alt Efectivo total y transferencia por confirmar (fila P o comprobante del bot)
        SP->>SP: INSERT CAJA_PAGO_INCIDENCIA (A) + evento E61
    end
    SP->>SP: evento E59 · COMMIT
    SP-->>C: resultado + método registrado
    C-->>App: { resultado, data }
    App->>App: tarjeta pasa a «Entregadas por entregar en caja»
```

### 2.3 Incidencia y su resolución
```mermaid
flowchart LR
    A[Entrega: Efectivo total<br/>con transferencia por confirmar] --> B[(CAJA_PAGO_INCIDENCIA<br/>ESTADO = A)]
    B -->|trigger 51420| X[Confirmar / No recibida<br/>desde cola, recepción, Verificar o bot: rechazado]
    B --> C{Revisar en Pagos por confirmar}
    C -->|Caso A| D[UPDATE incidencia → R, CASO A<br/>EXEC sp_Caja_Transferencia_No_Recibida]
    C -->|Caso B| E[UPDATE incidencia → R, CASO B, DOBLE_COBRO_MONTO<br/>EXEC sp_Caja_Transferencia_Confirmar DONDE=COLA]
    D --> F[Recibir dinero: todo el saldo en efectivo]
    E --> G[Recibir dinero: saldo − transferencia confirmada]
```
[Seguro] Mientras está abierta, la transferencia sigue por confirmar, así que `fn_Caja_Recepcion_Ordenes.TR_POR_CONFIRMAR = 1` y la orden no entra en «Recibir dinero» ni en la liquidación (RN-24, RN-28, RN-29) **sin tocar esas consultas**.

### 2.4 Reglas de la entrega (servidor; la pantalla las repite)
| Situación al entregar (saldo > 0) | Elige | Transferencia | Método registrado | Incidencia |
|---|---|---|---|---|
| Sin transferencia ni comprobante | Efectivo | — | E (efectivo = saldo) | No |
| Sin transferencia | Transferencia | Informar M por el saldo → P | T | No |
| Sin transferencia | Mixto (0 < t < saldo) | Informar M por t → P | M (t y saldo − t) | No |
| Comprobante del bot pendiente, sin fila | Transferencia | Informar M por el saldo; sustituye la del bot (HU-3) | T | No |
| Comprobante del bot pendiente, sin fila | Mixto | Informar M por t; sustituye la del bot (RN-31) | M | No |
| Comprobante del bot pendiente o fila P | **Efectivo** | Sin cambios (se conserva) | E | **Sí** (RN-23) |
| Fila P o C ya existente | Transferencia o mixto | **No se crea otra**; manda el monto de la fila activa | T si monto = saldo; si no, M con efectivo = saldo − monto | No |
| Fila C ya existente | Efectivo | Sin cambios | E (RN-18; la caja exige saldo − confirmada, como hoy) | No |
| Saldo = 0 | — (no se pregunta) | — | Ninguno (RN-5) | No |

- [Probable] El caso «fila P o C ya existente» solo se da en órdenes informadas con el botón antiguo antes de la puesta en marcha o confirmadas desde el comprobante del bot antes de entregar; es transitorio. Se registra lo que de verdad hay en `CAJA_TRANSFERENCIA` porque el monto de una transferencia no se cambia (RN-27) y el mensajero no puede marcar «No recibida».
- [Seguro] Lo elegido en el bot se guarda en `CAJA_PAGO_METODO.FORMA_BOT` solo como dato (RN-6).

### 2.5 Decisiones explícitas (Tech Lead §13 de la UX, técnicas y respuestas del dueño)
| ID | Decisión | Estado |
|---|---|---|
| **D-1 (P-1)** | La hoja «Entregar» **no** dice al mensajero que hay un comprobante pendiente ni ya confirmado. Las tarjetas de «Por entregar» siguen mostrando sus chips de hoy (solo cambian colores). | Pendiente |
| **D-2 (P-2, Caso B)** | La transferencia queda Confirmada y la orden entra en «Recibir dinero» con la transferencia descontada, como hoy con el pago doble. El efectivo cobrado de más **solo** se registra en la incidencia (`DOBLE_COBRO_MONTO`, a nombre del mensajero); **no** se recibe en caja dentro del sistema. **Se corrige RN-32** (§2.6). | Pendiente |
| **D-3 (P-3)** | El total «Efectivo que debes entregar en caja» **excluye las órdenes con transferencia por confirmar, incluidas las que tienen incidencia abierta**, igual que hoy la recepción. Es exactamente lo que exigiría «Recibir dinero» ahora: Σ (saldo − transferencia confirmada) de las órdenes sin transferencia por confirmar (`ReglasRecepcion.Resumen`). El mensajero **no** ve la marca de incidencia, solo el chip «Transferencia pendiente de validar». Texto bajo el total: «No incluye órdenes con transferencia pendiente de validar.» (ajusta el texto de la UX §4.2). Este total es distinto de los montos «Cobrado al cliente» de D-11, que describen cómo pagó el cliente. | Pendiente |
| **D-4 (P-4)** | Origen en la cola: «Con comprobante» + «Indicada también por el mensajero al entregar». | Pendiente |
| **D-5 (P-5 a P-7)** | La regla sin rojo ni verde aplica solo a los chips y botones de pago que toca esta feature: chips de método, de confirmación de la transferencia e incidencia (§7.4) y los chips de transferencia de `Mensajero_Pago.CHIPS`; «Pago confirmado» de `WA_Chips.pago()` pasa de verde a cian (texto igual). Los botones Confirmar/No recibida, contadores, avisos `alert-success`, el ámbar de «Pago por confirmar» del bot y los chips de `Cierre_Caja_Transferencias.CHIPS` **no cambian**. «Ya está pagada», «Ya pagada» y «Por cobrar» se quedan como están. | Pendiente |
| **D-6 (P-8, P-9, P-10)** | La incidencia se resuelve **solo** en «Pagos por confirmar» (en «Recibir dinero» se muestra el texto que remite allí). Los intentos sin permiso se tratan **como hoy** (403 en el controlador y 51136 en el SP, sin registro nuevo). Un interno actúa en la app del mensajero solo si hoy ya puede: `MensajeroDeLaSesion()` ya permite al administrativo (`HOME_ADMINISTRATIVO`) entregar por el mensajero que eligió; verá la hoja y quedará como `REGISTRADO_REAL_ID`. | Pendiente |
| **D-7 (técnica)** | **HU-6 «de Transferencia pendiente a Efectivo»: la transferencia pasa a «No recibida» (P→N) con el motivo «Corrección del método de pago: <motivo>»**, no a un estado «Anulada». Motivo: la Enmienda 1 del ADR 015 prohíbe anular transferencias y la 044 retiró la transición; el efecto en caja es idéntico (el monto se exige en efectivo) y la fila no se borra. El Historial y la consulta lo muestran como «No recibida (corrección del método)». La UX §5 «Anulada por corrección» no se implementa. Alternativa descartada en §4 (A-4). | **Sin respuesta del dueño** |
| **D-8 (técnica)** | **La entrega desde el panel interno (`Factura_EntregarController.EntregarFactura` → `sp_SLS_Factura_Delivery_Asignacion_Entregar`) sigue como hoy, sin pregunta.** Esas órdenes quedan «Sin registrar» y se corrigen con HU-6. La métrica «0 entregas con saldo sin método» se mide **solo** sobre la entrega del mensajero. | **Aprobada por el dueño 15/12/2026** («Correcto») |
| **D-9 (técnica)** | Se retira el endpoint `POST /Mensajero/Pago_Transferencia_Informar` (no solo el botón): si quedara, el mensajero podría cambiar el método después de entregar (RN-20, HU-1). El SP `sp_Caja_Transferencia_Informar` se conserva y lo usan la entrega y la corrección. | **Aprobada por el dueño 15/12/2026** («Bien») |
| **D-10 (técnica)** | Los eventos nuevos del Historial del bot (E59–E62) se escriben para **todas** las órdenes, no solo para las que conoce el bot, porque HU-7 pide el Historial completo para cualquier orden y `sp_SLS_WA_Traza` ya lee eventos sin exigir `SLS_WA_ORDEN`. Los eventos de transferencia existentes (E53, E57, E58) siguen con su condición actual. | **Sin respuesta del dueño** |
| **D-11 (cambiada por el dueño)** | **El Historial y «Mi dinero» de la app del mensajero muestran, por orden y en total, el monto en Efectivo, el monto en Transferencia y el Total (= Efectivo + Transferencia).** Se redefine `sp_Mensajero_Entregas` (única fuente de las dos pantallas) para devolver los montos por orden con la regla de §2.7; `CN_Mensajero.Totales` suma los montos en los mismos bloques donde hoy suma la ganancia. Detalle de pantalla en §2.8. | **Decidida por el dueño 15/12/2026** |

### 2.6 Redacción corregida de RN-32 (para actualizar la spec)
> **RN-32 Doble cobro (Caso B).** Solo se registra en la incidencia: monto en efectivo reportado y mensajero. La orden entra en «Recibir dinero» con la transferencia confirmada descontada, como hoy con el pago doble; el efectivo cobrado de más **no** se recibe en caja dentro del sistema. Devolverlo al cliente o ajustarlo queda fuera del sistema.

### 2.7 Regla única de montos cobrados por orden (D-11)
Se calcula en `fn_Caja_Pago_Metodo` (una sola vez, para la app del mensajero y, si se quiere, para la consulta interna). `SALDO` = `TOTAL − PAGO` (mínimo 0).

| Situación de la orden | `COBRO_TRANSFERENCIA` | `COBRO_EFECTIVO` |
|---|---|---|
| Saldo 0 (ya pagada antes) | 0 | 0 |
| `RECIBIDA` en caja | `min(transferencia confirmada, saldo)` (lo que la caja dio por transferencia; `fn_Caja_Transferencia_Confirmada`) | `SALDO − COBRO_TRANSFERENCIA` |
| `E. CLIENTE` con método vigente E/T/M | `TRANSFERENCIA` del método vigente; **0** si la transferencia a la que apunta está «No recibida» | `SALDO − COBRO_TRANSFERENCIA` |
| `E. CLIENTE` sin método (anteriores a la versión o entregadas desde el panel) | monto de la transferencia activa (P o C), o 0 | `SALDO − COBRO_TRANSFERENCIA` |

- `COBRO_TOTAL = COBRO_EFECTIVO + COBRO_TRANSFERENCIA = SALDO` siempre (invariante probado en C# y SQL).
- [Seguro] Con método Efectivo e incidencia abierta o resuelta como Caso B, mientras la orden siga `E. CLIENTE` se muestra lo que reportó el mensajero (todo efectivo); al recibirla en caja se muestra lo que dio la caja. El doble cobro **no** se muestra al mensajero (coherente con D-3).
- [Probable] Los montos son informativos y no cambian la ganancia (`GANA_BRUTO`, `DESCUENTO`, `GANA_NETO`) ni el cálculo de pago al mensajero.

### 2.8 UX ajustada por D-11 (sustituye la exclusión de la UX §4.3)
`ux-designer` actualiza la UX §4.3 con esto; `frontend-dev` lo implementa:
- **Tarjeta de entrega** (`MJ_Tarjeta_Entrega`, compartida por Historial y por la lista de la semana de «Mi dinero»): debajo de la línea de ganancia, un bloque «Cobrado al cliente» con tres valores en fila: «Efectivo RD$ X», «Transferencia RD$ Y», «Total RD$ Z» (Total en negrita). Si `COBRO_TRANSFERENCIA > 0`, al lado de Transferencia el chip de confirmación de la transferencia (Pendiente índigo, Confirmada cian, No recibida gris fuerte; §7.4). Con saldo 0: «Ya pagada» en lugar de los tres valores. Sin chips de método ni de incidencia.
- **Historial: resumen** (`#mjHistorialResumen`): además de los chips de hoy, una fila «Cobrado en estas fechas: Efectivo RD$ X · Transferencia RD$ Y · Total RD$ Z» (suma de las entregas listadas; las devoluciones no suman).
- **Mi dinero**: el bloque de totales (`MJ_Totales`) añade, debajo del Neto y separado por una línea, «Cobrado al cliente» con Efectivo, Transferencia y Total en los cuatro bloques (Por cobrar, Falta llevar el dinero, Siguiente cobro, Ganado en la semana) y en el total de la semana.
- **Reporte semanal impreso**: tres columnas nuevas «Efectivo», «Transferencia», «Total cobrado» y una línea de totales con las tres sumas.
- Accesibilidad: montos con texto completo (no solo iconos), `MJ_Monto` para el formato, contraste AA, sin rojo ni verde nuevos; en 360 px los tres valores pasan a columna.

---

## 3. Decisión de stack visual y UI

- [Seguro] Proyecto existente con sistema visual de hecho: **Bootstrap 5 + jQuery + Razor**, DataTables en la consulta, `<dialog>` nativo en la cola de pagos, SweetAlert v1 solo donde ya se usa (entrega sin saldo). **No se autoriza ninguna librería nueva** (ni de componentes, ni de iconos, ni de gráficos).
- **Iconografía:** Font Awesome 6 ya cargado (`fa-solid`) más los emojis 💵 🏦 ⚠️ con `aria-hidden` y texto visible.
- **Gráficos:** ninguno (feature operativa, sin KPIs; los totales de D-11 son cifras, no gráficos).
- **Layout shell:** sin cambios; la hoja «Entregar» reutiliza el esqueleto Bootstrap de `#MJ_Transferencia` (que se retira) con `data-bs-backdrop="static"`; el modal «Corregir método» es un modal Bootstrap `modal-dialog-centered` (`modal-fullscreen-sm-down`).
- **Primitivas nativas:** radios nativos con `btn-check`, `fieldset`/`legend`, `inputmode="decimal"`, `<dialog>` existente. No se ejecutó `modern-web-guidance` (sin red en esta sesión); `qa-engineer` corre el `legacy-scan` (§9.4).
- **Autorización de dependencias:** no aplica; `frontend-dev` **no** instala paquetes.

---

## 4. Alternativas descartadas

| ID | Alternativa | Por qué se descarta |
|---|---|---|
| A-1 | Columnas nuevas en `DELIVERY_ASIGNACION` o `FACTURA_DELIVERY` (`METODO_PAGO`, `MONTO_EFECTIVO`…) | [Seguro] Son tablas heredadas con triggers de historial (`TR_FACTURA_DELIVERY_ESTADO_HIST`, 017/018) y muchos escritores; una columna mutable pierde el valor anterior (RN-12 exige anterior y nuevo, quién, cuándo y motivo) y obligaría a una tabla de auditoría aparte. La tabla inmutable da dato y auditoría en uno. |
| A-2 | Guardar el método solo en `SLS_WA_EVENTO` | [Seguro] Es un historial de texto JSON sin restricciones; no garantiza una sola entrega (índice único), ni efectivo + transferencia = saldo, ni sirve para filtrar la consulta. |
| A-3 | Estado nuevo de la orden («Pendiente de conciliación») o de la transferencia («I» incidencia) | Prohibido por la spec (RN-1) y por el dueño («No toques los estados»). La incidencia es un dato administrativo. |
| A-4 | Reintroducir la transición P→A («Anulada por corrección») | Contradice la Enmienda 1 del ADR 015 y obliga a un CK V3 y a cambiar el trigger de transiciones; el efecto en caja es el mismo que P→N (D-7). |
| A-5 | Redefinir `sp_Caja_Transferencia_Confirmar` y `sp_Caja_Transferencia_No_Recibida` para rechazar con incidencia abierta | Dos SP grandes copiados para una sola línea de regla, con riesgo de regresión en cola, recepción, Verificar y bot. Un trigger cubre todos los caminos (también los futuros). |
| A-6 | Redefinir `sp_Caja_Recepcion_Consultar` y los SP del cierre para añadir método y origen | Son los SP con sello y cuadre del cierre; cualquier cambio de texto arriesga «Los datos cambiaron». Se enriquecen las respuestas en el controlador con la lectura única (`sp_Caja_Pago_Metodo_Lista`). |
| A-7 | Botón opcional de transferencia más una alerta si no se usa | Es el diseño que falló con M-FD56792; la spec lo retira (HU-5). |
| A-8 | `SESSION_CONTEXT` para dejar pasar al resolvedor por el trigger | Innecesario: el resolvedor pasa la incidencia a Resuelta **antes** de llamar a Confirmar/No recibida dentro de la misma transacción; si algo falla, todo se revierte. Menos estado oculto. |
| A-9 | Para D-11, calcular los montos en C# con una segunda consulta (`sp_Caja_Pago_Metodo_Lista`) por cada carga del Historial y de «Mi dinero» | Dos viajes a la base por pantalla y la regla de §2.7 repartida entre SQL y C#. Añadir las columnas a `sp_Mensajero_Entregas` (única fuente de ambas pantallas) con `OUTER APPLY fn_Caja_Pago_Metodo` mantiene una sola regla y una sola consulta. |

---

## 5. Contratos

### 5.1 Modelo de datos (migración 057)

**`dbo.CAJA_PAGO_METODO`** (nueva; solo inserción)
| Columna | Tipo | Regla |
|---|---|---|
| `METODO_ID` | `INT IDENTITY` PK | |
| `ASIGNACION_ID` | `INT NOT NULL` | `DELIVERY_ASIGNACION.CODIGO_ID` (TIPO `DELIVERY`) |
| `CODIGO_ID` | `INT NOT NULL` | `FACTURA_DELIVERY.CODIGO_ID` |
| `NFACTURA` | `NVARCHAR(40) NOT NULL` | |
| `EMPRESA_ID`, `DELIVERY_ID` | `INT NOT NULL` | |
| `ORIGEN` | `CHAR(1) NOT NULL` | `CK IN ('E','C')`: E = entrega del mensajero, C = corrección interna |
| `METODO` | `CHAR(1) NOT NULL` | `CK IN ('E','T','M')` |
| `SALDO` | `DECIMAL(18,2) NOT NULL` | `> 0` (total − pago adelantado al registrar) |
| `EFECTIVO`, `TRANSFERENCIA` | `DECIMAL(18,2) NOT NULL` | `>= 0`; `EFECTIVO + TRANSFERENCIA = SALDO`; E ⇒ T = 0; T ⇒ E = 0; M ⇒ ambos > 0 |
| `TRANSFERENCIA_ID` | `INT NULL` | fila de `CAJA_TRANSFERENCIA` a la que se refiere (si hay) |
| `FORMA_BOT` | `VARCHAR(13) NULL` | `SLS_WA_PAGO_PREGUNTA.FORMA_ELEGIDA` al registrar (RN-6) |
| `REEMPLAZA_A_ID` | `INT NULL` | método vigente anterior (corrección); NULL = antes «Sin registrar» |
| `MOTIVO` | `NVARCHAR(500) NULL` | ORIGEN C ⇒ `fn_Cierre_Caja_Largo_Texto` entre 10 y 500; ORIGEN E ⇒ NULL |
| `REGISTRADO_EN` | `DATETIME2(0) NOT NULL` | `dbo.fn_Cierre_Caja_Ahora()` (hora RD) |
| `REGISTRADO_POR_TIPO` | `CHAR(1) NOT NULL` | `CK IN ('D','U')`: D = DELIVERY, U = USUARIOS |
| `REGISTRADO_POR_ID`, `REGISTRADO_REAL_ID` | `INT NOT NULL`, `INT NULL` | quién y, si actuó otro (administrativo en la app), quién de verdad |

Índices: `UX_CAJA_PAGO_METODO_ENTREGA` único `(ASIGNACION_ID) WHERE ORIGEN = 'E'` (una sola entrega registrada: idempotencia); `IX_CAJA_PAGO_METODO_ASIGNACION (ASIGNACION_ID, METODO_ID)`; `IX_CAJA_PAGO_METODO_CODIGO (CODIGO_ID)`.
Trigger `TR_CAJA_PAGO_METODO_INMUTABLE` `INSTEAD OF UPDATE, DELETE` → `THROW 51421`.
**Vigente** = `TOP 1 … ORDER BY METODO_ID DESC` de la asignación.

**`dbo.CAJA_PAGO_INCIDENCIA`** (nueva)
| Columna | Tipo | Regla |
|---|---|---|
| `INCIDENCIA_ID` | `INT IDENTITY` PK | |
| `ASIGNACION_ID`, `CODIGO_ID`, `NFACTURA`, `EMPRESA_ID`, `DELIVERY_ID` | como arriba | |
| `METODO_ID` | `INT NOT NULL` | método de la entrega que la abrió |
| `TRANSFERENCIA_ID` | `INT NULL` | fila P si existía; NULL si era el comprobante del bot sin fila |
| `MONTO_COMPROBANTE` | `DECIMAL(18,2) NOT NULL` | `> 0` (monto por confirmar: fila P o saldo de la orden del bot) |
| `EFECTIVO_REPORTADO` | `DECIMAL(18,2) NOT NULL` | `> 0` (= saldo) |
| `ABIERTA_EN` | `DATETIME2(0) NOT NULL` | hora RD |
| `ESTADO` | `CHAR(1) NOT NULL` | `CK IN ('A','R')` |
| `CASO` | `CHAR(1) NULL` | `CK IN ('A','B')` |
| `MOTIVO` | `NVARCHAR(500) NULL` | 10 a 500 |
| `RESUELTA_EN`, `RESUELTA_POR_ID`, `RESUELTA_REAL_ID` | `DATETIME2(0)`, `INT`, `INT` NULL | |
| `DOBLE_COBRO_MONTO` | `DECIMAL(18,2) NULL` | CASO B ⇒ `= EFECTIVO_REPORTADO`; si no, NULL |

CK de coherencia: `ESTADO='A'` ⇒ `CASO, MOTIVO, RESUELTA_*, DOBLE_COBRO_MONTO` NULL; `ESTADO='R'` ⇒ `CASO`, `MOTIVO` válido, `RESUELTA_EN`, `RESUELTA_POR_ID` no NULL.
Índices: `UX_CAJA_PAGO_INCIDENCIA_ABIERTA` único `(ASIGNACION_ID) WHERE ESTADO = 'A'`; `IX_CAJA_PAGO_INCIDENCIA_ESTADO (ESTADO, ABIERTA_EN)`.
Triggers: `TR_CAJA_PAGO_INCIDENCIA_NO_BORRAR` (`INSTEAD OF DELETE` → 51429) y `TR_CAJA_PAGO_INCIDENCIA_SOLO_RESOLVER` (`AFTER UPDATE`: solo A→R y sin cambiar las columnas de apertura → 51429).

**`dbo.CAJA_TRANSFERENCIA`** (existente): solo cambia el CK de origen → `CK_CAJA_TRANSFERENCIA_ORIGEN_V2 CHECK (ORIGEN IN ('M','B','I'))`. Con `I`, `INFORMADA_POR_ID` es un `USUARIOS.CODIGO_ID`. Trigger nuevo `TR_CAJA_TRANSFERENCIA_INCIDENCIA` (`AFTER INSERT, UPDATE`): si alguna fila de `inserted` es de una asignación con incidencia `A` → `THROW 51420`. Los triggers 043/044 no cambian.

**Por qué tablas nuevas:** inmutabilidad y unicidad por restricción (no por código), auditoría completa sin tocar `CK_CIERRE_CAJA_AUDITORIA_ACCION`, y un `down` limpio.

### 5.2 Objetos SQL de la migración 057, uno por uno

Archivos: `mssql_database/Migrations/057_forma_pago_real_entrega.up.sql` y `.down.sql`. Sin `USE`, batches con `GO`, `SET` de sesión como la 043/044, todo idempotente (`IF OBJECT_ID … IS NULL`, `CREATE OR ALTER`, CK e índices por nombre). Antes: copia de seguridad (gobernanza nivel 3). Las migraciones aplicadas **no se editan**.

| # | Objeto | Acción | Detalle |
|---|---|---|---|
| 0 | Compuerta | nuevo | `THROW 51440` si falta `CAJA_TRANSFERENCIA`, `CK_CAJA_TRANSFERENCIA_ESTADO_V2` (044), `sp_Orden_Bloquear_Interno` (048) o `fn_Caja_Recepcion_Ordenes` (051). |
| 1 | `CK_CAJA_TRANSFERENCIA_ORIGEN` | reemplazo | `DROP` si existe y `ADD CK_CAJA_TRANSFERENCIA_ORIGEN_V2` (`M`,`B`,`I`) si no existe. |
| 2 | `CAJA_PAGO_METODO` + índices + `TR_CAJA_PAGO_METODO_INMUTABLE` | nuevo | §5.1. |
| 3 | `CAJA_PAGO_INCIDENCIA` + índices + 2 triggers | nuevo | §5.1. |
| 4 | `TR_CAJA_TRANSFERENCIA_INCIDENCIA` | nuevo | §5.1. Mensaje 51420: «Esta orden tiene un posible conflicto de pago. Resuélvelo en Pagos por confirmar.» |
| 5 | `fn_Caja_Pago_Metodo(@ASIGNACION_ID)` | nuevo (TVF en línea) | Devuelve una fila: `SALDO`, `METODO` (`E`,`T`,`M`; `S` = «Sin registrar» si la asignación está `E. CLIENTE`/`RECIBIDA`, saldo > 0, sin método ni transferencia; derivado de la última transferencia si no hay método y sí transferencia, RN-22; NULL con saldo 0), `METODO_EFECTIVO`, `METODO_TRANSFERENCIA`, `METODO_ID`, `METODO_ORIGEN` (`E`,`C`,`D` derivado), `METODO_EN`, `METODO_POR` (nombre), `TR_ID`, `TR_ESTADO` (`P`,`C`,`N`; `P` también para el comprobante del bot sin fila), `TR_MONTO`, `TR_ORIGEN` (`M`,`B`,`I`), `TR_ORIGEN_DETALLE` (`ENTREGA`, `BOTON`, `INTERNO`, `BOT`), `TR_REGISTRADA_POR`, `CON_COMPROBANTE`, `TR_POR_CONFIRMAR`, `TR_CONFIRMADA`, **`COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL` (regla §2.7, D-11)**, `INCIDENCIA_ID` (abierta), `INCIDENCIA_ULTIMA_ID`, `INCIDENCIA_CASO`, `DOBLE_COBRO_MONTO`, `RECIBIDA`, `CORREGIBLE` y `NO_CORREGIBLE` (`NO_ENTREGADA`, `SIN_SALDO`, `RECIBIDA`, `INCIDENCIA`, `CONFIRMADA`). |
| 6 | `sp_Caja_Transferencia_Informar` | **redefinido** (texto 043 + cambios) | Parámetros nuevos al final con valor por defecto: `@ORIGEN CHAR(1) = 'M'`, `@SIN_RESULTADO BIT = 0`, `@R_TRANSFERENCIA_ID INT = NULL OUTPUT`, `@R_MONTO DECIMAL(18,2) = NULL OUTPUT`. Con `M`, todo igual que hoy. Con `I`: `@EJECUTOR_ID` debe ser `USUARIOS` activo (51136), solo asignaciones `E. CLIENTE`, `INFORMADA_POR_ID = @EJECUTOR_ID`, detalle de auditoría «registrada por el personal». Errores de hoy (51110, 51136, 51178, 51410, 51411, 51415). |
| 7 | `sp_Mensajero_Entregar` | **redefinido** (texto 048 + cambios) | §5.3. Parámetros nuevos al final: `@METODO CHAR(1) = NULL`, `@MONTO_TRANSFERENCIA DECIMAL(19,4) = NULL`, `@EJECUTOR_REAL_ID INT = NULL`. Firma de salida de hoy (`@MENSAJE`, `@RESULTADO`, `@CODIGO`) + un result set con el método registrado. |
| 8 | `sp_Mensajero_Entregadas_Caja(@DELIVERY_ID)` | nuevo | Asignaciones `TIPO='DELIVERY'`, `ESTADO='E. CLIENTE'` del mensajero, sin `CAJA_RECEPCION_ORDEN`; columnas `NFACTURA, CLIENTE, EMPRESA, FECHA_ENTREGA (ESTADO_FECHA), SALDO` + las de `fn_Caja_Pago_Metodo` **sin** `INCIDENCIA_*` (D-3), incluidos `COBRO_*`. |
| **8b** | **`sp_Mensajero_Entregas`** | **redefinido** (texto 001 + columnas al final, D-11) | Mismos parámetros, filtros, orden y columnas de hoy, en el mismo orden. Añade al final, vía `OUTER APPLY dbo.fn_Caja_Pago_Metodo(DA.CODIGO_ID)`: `ASIGNACION_ID`, `SALDO`, `COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL`, `TR_ESTADO` (`P`,`C`,`N`, NULL). **No** devuelve método, origen ni incidencia. [Seguro] El `JOIN` de hoy a `FACTURA_DELIVERY` por `NFACTURA` sin empresa **no se cambia** (fuera de alcance; anotado como seguimiento en §8). |
| 9 | `sp_Caja_Pago_Metodo_Lista(@ASIGNACION_IDS NVARCHAR(MAX) = NULL, @CODIGO_IDS NVARCHAR(MAX) = NULL)` | nuevo | `STRING_SPLIT` con `TOP (500)` y `TRY_CONVERT(INT)` > 0 (patrón de la 042). Por `CODIGO_ID` toma la asignación DELIVERY más reciente. Devuelve `ASIGNACION_ID, CODIGO_ID, NFACTURA` + `fn_Caja_Pago_Metodo`. Solo lectura, `READ COMMITTED`. |
| 10 | `sp_Caja_Pago_Metodo_Corregir` | nuevo | §5.4. |
| 11 | `sp_Caja_Pago_Incidencia_Resolver` | nuevo | §5.5. |
| 12 | `sp_SLS_WA_Pagos_Por_Confirmar` | **redefinido** (texto 043 + columnas al final) | Añade `ORIGEN_DETALLE`, `REGISTRADA_POR`, `INCIDENCIA_ID`, `METODO_REPORTADO`, `EFECTIVO_REPORTADO`, `MONTO_COMPROBANTE`, `ENTREGADA_EN`, `SALDO`. `ORDER BY` primero las filas con incidencia abierta y luego el orden de hoy. Las columnas existentes no cambian de nombre ni de orden. |
| 13 | `sp_Caja_Trazabilidad_Orden` | **redefinido** (texto 043 + ramas) | La fila «TRANSFERENCIA» informada distingue `ORIGEN='I'`: «Transferencia registrada por el personal». Añade dos ramas `UNION ALL`: métodos (`CAJA_PAGO_METODO`) e incidencias (`CAJA_PAGO_INCIDENCIA`), con `TIPO` `METODO_PAGO` e `INCIDENCIA_PAGO`. |
| 14 | Poscondición | nuevo | `THROW 51440` si falta algún objeto. |

Lo que la 057 **no** toca (como hoy): `fn_Caja_Transferencia_Por_Confirmar`, `fn_Caja_Transferencia_Confirmada`, `fn_Caja_Transferencia_Puede_Confirmar`, `sp_Caja_Transferencia_Confirmar`, `sp_Caja_Transferencia_No_Recibida(_Interno)`, `sp_SLS_WA_Pago_Confirmar`, `sp_SLS_WA_Pago_No_Recibida`, `fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_*`, `sp_Cierre_Caja_*`, `fn_Cierre_Caja_*`, SP de liquidación (055), `sp_Mensajero_Facturas`, `sp_Mensajero_Devolver`, `sp_Mensajero_Devoluciones`, `sp_SLS_Factura_Delivery_Asignacion_Entregar`, `fn_SLS_WA_PagoEstado`, triggers 043/044, `CK_CIERRE_CAJA_AUDITORIA_ACCION`.

**Down (`057_forma_pago_real_entrega.down.sql`):**
1. Compuerta `THROW 51441` si hay filas en `CAJA_PAGO_METODO` o `CAJA_PAGO_INCIDENCIA`, o filas `CAJA_TRANSFERENCIA.ORIGEN = 'I'` («La 057 ya tiene datos; restaure la copia o haga una migración correctiva»), igual que los `down` de la 043 y la 044.
2. Restaura primero con `CREATE OR ALTER` el texto exacto de: `sp_Mensajero_Entregas` (001), `sp_Mensajero_Entregar` (048), `sp_Caja_Transferencia_Informar` (043), `sp_SLS_WA_Pagos_Por_Confirmar` (043), `sp_Caja_Trazabilidad_Orden` (043). Esos textos se guardan en `Tests/Referencias/*.pre057.sql` (patrón de la 043). Restaurar `sp_Mensajero_Entregas` antes de borrar `fn_Caja_Pago_Metodo` evita una referencia rota.
3. `DROP` de `sp_Caja_Pago_Incidencia_Resolver`, `sp_Caja_Pago_Metodo_Corregir`, `sp_Caja_Pago_Metodo_Lista`, `sp_Mensajero_Entregadas_Caja`, `fn_Caja_Pago_Metodo`, `TR_CAJA_TRANSFERENCIA_INCIDENCIA`, triggers y tablas nuevas.
4. `DROP CK_CAJA_TRANSFERENCIA_ORIGEN_V2` y `ADD CK_CAJA_TRANSFERENCIA_ORIGEN` (`M`,`B`).

Códigos de error nuevos (verificar con `grep` que siguen libres antes de fijarlos; 51430/51431 ya los usa la 046):
| Nº | Código (`ReglaNegocioException.CodigoDeNumero`) | Texto |
|---|---|---|
| 51420 | `INCIDENCIA_ABIERTA` | Esta orden tiene un posible conflicto de pago. Resuélvelo en Pagos por confirmar. |
| 51421 | `METODO_INMUTABLE` | El método de pago registrado no se modifica ni se borra. |
| 51422 | `METODO_MONTO_INVALIDO` | La transferencia debe ser mayor que 0 y menor que RD$ {saldo}.`||{saldo}` |
| 51423 | `INCIDENCIA_YA_RESUELTA` | Esta incidencia ya se resolvió. |
| 51424 | `ORDEN_NO_ENTREGADA` | Solo se corrige el método de una orden entregada. |
| 51425 | `ORDEN_RECIBIDA_CAJA` | Orden ya recibida en caja: corrige con la anulación del cobro. |
| 51426 | `TRANSFERENCIA_CONFIRMADA` | Transferencia confirmada: solo un administrador puede marcarla «No recibida». |
| 51427 | `METODO_IGUAL` | El método nuevo es igual al actual. |
| 51428 | `DATOS_CAMBIARON` | El método de pago cambió mientras lo editabas. Se actualizó la información. |
| 51429 | `INCIDENCIA_INMUTABLE` | La incidencia no se borra ni se cambia fuera de su resolución. |
| 51440 / 51441 | compuertas up / down | — |

### 5.3 `sp_Mensajero_Entregar` (057): orden exacto
1. Normaliza `@NF` como hoy. Valida `@METODO IN ('E','T','M')` o NULL; con `M`, `@MONTO_TRANSFERENCIA` > 0 y con 2 decimales; con `E`/`T` se ignora el monto.
2. `BEGIN TRAN`. **Candado 1:** `CAJA_RECEPCION|DELIVERY|<@DELIVERY_ID>` (mismo recurso y modo que la recepción y `Informar`; evita el ciclo applock ↔ fila con `sp_Caja_Recepcion_Registrar`). **Candado 2:** `sp_Orden_Bloquear_Interno`. Fallo → `@CODIGO='CONFLICTO'` como hoy.
3. Lectura de la asignación **más reciente** `TIPO='DELIVERY'` de la factura con `UPDLOCK, HOLDLOCK` (`ORDER BY CODIGO_ID DESC`; hoy no había `ORDER BY`).
4. Ya `E. CLIENTE` del mismo mensajero: si existe método `ORIGEN='E'` y coincide `METODO` y montos → `@RESULTADO=1`, `@CODIGO='YA_ENTREGADA'` y el mismo result set (idempotente ante doble toque o reintento). Si no coincide → `@RESULTADO=0`, `@CODIGO='METODO_YA_REGISTRADO'`. Sin método `E` (entregada antes de la versión o por el panel) → mensaje de hoy «ya está marcada como entregada», `@CODIGO='YA_ENTREGADA'`, `@RESULTADO=0`.
5. Resto de validaciones de hoy (no asignada a ti, ya recibida, `ENTREGA_DEV_ALMACEN`).
6. Saldo = `TOTAL − PAGO` (mínimo 0) de `FACTURA_DELIVERY` unida por `NFACTURA` **y** `EMPRESA_ID`. Saldo > 0 y `@METODO` NULL → `@CODIGO='METODO_REQUERIDO'`, `@RESULTADO=0`, result set con `NFACTURA, CLIENTE, EMPRESA, TOTAL, PAGO, SALDO` (para el QR). `M` con monto ≥ saldo → `@CODIGO='MONTO_INVALIDO'` + `SALDO`.
7. Los `UPDATE` de hoy (estado, `FACTURA_API`, cancelación de devoluciones POR REVISAR y su evento).
8. Si saldo > 0: aplica la tabla §2.4. `Informar` se llama anidado con `@ORIGEN='M'`, `@EJECUTOR_ID=@DELIVERY_ID`, `@EJECUTOR_REAL_ID`, `@SIN_RESULTADO=1`. Inserta `CAJA_PAGO_METODO` (`ORIGEN='E'`, `REGISTRADO_POR_TIPO='D'`). Abre la incidencia si corresponde. Eventos E59 (y E61).
9. `COMMIT`. `CATCH`: `IF XACT_STATE() <> 0 ROLLBACK`; mapea `ERROR_NUMBER()` a `@CODIGO`: 51410 → `MONTO_INVALIDO`, 51178 → `CONFLICTO`, 2601/2627 sobre `UX_CAJA_PAGO_METODO_ENTREGA` → `YA_ENTREGADA` (relee y responde como el paso 4), resto → `ERROR` con el mensaje genérico de hoy.
- [Probable] Con `XACT_ABORT ON`, un `THROW` dentro de `Informar` deja `@@TRANCOUNT = 0` y el `CATCH` externo recibe el número original; `backend-dev` lo prueba con un caso SQL que fuerce 51410 dentro de la entrega (§9.3, S-07).

Result set de éxito: `NFACTURA, SALDO, METODO, EFECTIVO, TRANSFERENCIA, TRANSFERENCIA_ID, TRANSFERENCIA_ESTADO ('P'|'C'|NULL)`. No devuelve la incidencia (D-3).

### 5.4 `sp_Caja_Pago_Metodo_Corregir`
Parámetros: `@ASIGNACION_ID INT = NULL`, `@CODIGO_ID INT = NULL`, `@METODO CHAR(1)`, `@MONTO_TRANSFERENCIA DECIMAL(19,4) = NULL`, `@MOTIVO NVARCHAR(4000)`, `@METODO_ID_ACTUAL INT = NULL` (lo que vio la pantalla; NULL = «Sin registrar» o derivado), `@EJECUTOR_ID INT` (USUARIOS), `@EJECUTOR_REAL_ID INT = NULL`.
1. Validación: identificador (51110), `@METODO` (51110), motivo 10–500 (51414), monto de `M` (51422). `@EJECUTOR_ID` activo en `USUARIOS` (51136).
2. Resuelve el mensajero sin bloquear; `BEGIN TRAN`; candado `CAJA_RECEPCION|DELIVERY|id`; `sp_Orden_Bloquear_Interno`; relee con `UPDLOCK, HOLDLOCK`.
3. En este orden: no `E. CLIENTE` → 51424; existe `CAJA_RECEPCION_ORDEN` → 51425; incidencia abierta → 51420; transferencia activa `C` → 51426; saldo 0 → 51424; método vigente ≠ `@METODO_ID_ACTUAL` → 51428; igual método y montos → 51427.
4. Transferencia actual: fila `P` → `UPDATE … ESTADO='N'` con `MOTIVO_NO_RECIBIDA = LEFT('Corrección del método de pago: ' + motivo, 500)`, `NO_RECIBIDA_POR_ID = @EJECUTOR_ID` (transición P→N ya permitida; D-7) + auditoría `TRANSFERENCIA_NO_RECIBIDA` vía `sp_Cierre_Caja_Auditoria_Registrar` + E58 si el bot conoce la orden (como hoy). Comprobante del bot sin fila y el nuevo método es `E` → `INSERT` de la fila `B` en `N` (mismo cuerpo que `sp_Caja_Transferencia_No_Recibida`). Si el nuevo método es `T`/`M` y hay comprobante del bot sin fila, la nueva fila `I` lo sustituye (RN-31).
5. Nuevo método con transferencia → `EXEC sp_Caja_Transferencia_Informar @ORIGEN='I'` por el saldo (`T`) o por `t` (`M`).
6. `INSERT CAJA_PAGO_METODO` (`ORIGEN='C'`, `REEMPLAZA_A_ID`, `MOTIVO`, `REGISTRADO_POR_TIPO='U'`). Evento E60 con antes/después y montos.
7. `COMMIT` y result set: `METODO_ID, NFACTURA, DELIVERY_ID, METODO, EFECTIVO, TRANSFERENCIA, TRANSFERENCIA_ID, TRANSFERENCIA_ESTADO, ANTES_METODO, ANTES_EFECTIVO, ANTES_TRANSFERENCIA`.

### 5.5 `sp_Caja_Pago_Incidencia_Resolver`
Parámetros: `@INCIDENCIA_ID INT`, `@CASO CHAR(1)`, `@MOTIVO NVARCHAR(4000)`, `@EJECUTOR_ID INT`, `@EJECUTOR_REAL_ID INT = NULL`, `@NOMBRE NVARCHAR(100) = NULL`.
1. `fn_Caja_Transferencia_Puede_Confirmar(@EJECUTOR_ID) = 0` → 51136 (RN-30, mismo permiso que hoy). `@CASO IN ('A','B')` (51110). Motivo 10–500 (51414).
2. Lee la incidencia sin bloquear (no existe → 51412 reutilizado: «No se encontró la incidencia»). `BEGIN TRAN`; candado `CAJA_RECEPCION|DELIVERY|id`.
3. `UPDATE CAJA_PAGO_INCIDENCIA SET ESTADO='R', CASO, MOTIVO, RESUELTA_*, DOBLE_COBRO_MONTO = CASE WHEN @CASO='B' THEN EFECTIVO_REPORTADO END WHERE INCIDENCIA_ID=@ID AND ESTADO='A'`; `@@ROWCOUNT <> 1` → 51423.
4. Caso A → `EXEC sp_Caja_Transferencia_No_Recibida @ASIGNACION_ID, @MOTIVO, … , @SIN_RESULTADO=1, @SOLO_POR_CONFIRMAR=1`. Caso B → `EXEC sp_Caja_Transferencia_Confirmar @ASIGNACION_ID, @DONDE='COLA', @NOTA=LEFT(@MOTIVO,300), … , @SIN_RESULTADO=1`. Como la incidencia ya está en R dentro de la transacción, el trigger 51420 deja pasar; si el SP interno falla, se revierte también la incidencia.
5. Evento E62 (`caso`, `motivo`, `dobleCobro`). `COMMIT`. Result set: `INCIDENCIA_ID, CASO, NFACTURA, CODIGO_ID, DELIVERY_ID, TRANSFERENCIA_ID, TRANSFERENCIA_ESTADO ('N'|'C'), DOBLE_COBRO_MONTO`.

### 5.6 Endpoints

Convenciones: las respuestas de `MensajeroController` usan `{ resultado, codigo, mensaje, data }`; las de `WhatsAppBotController`, `{ success, codigo, message, … }` con 403 sin permiso; las de `Cierre_CajaController`, las de hoy. Montos en JSON como número con 2 decimales.

**E1. `POST /Mensajero/Entregar`** (modificado; sesión de hoy: mensajero o administrativo vía `MensajeroDeLaSesion()`)
```json
{
  "request": {
    "type": "object",
    "required": ["nfactura"],
    "properties": {
      "nfactura": { "type": "string", "minLength": 1, "maxLength": 100 },
      "metodo": { "type": ["string", "null"], "enum": ["EFECTIVO", "TRANSFERENCIA", "MIXTO", null] },
      "montoTransferencia": { "type": ["number", "null"], "exclusiveMinimum": 0, "multipleOf": 0.01 }
    }
  },
  "response200": {
    "type": "object",
    "required": ["resultado"],
    "properties": {
      "resultado": { "type": "boolean" },
      "codigo": { "type": ["string", "null"], "enum": [null, "YA_ENTREGADA", "METODO_REQUERIDO", "METODO_INVALIDO", "MONTO_INVALIDO", "METODO_YA_REGISTRADO", "CONFLICTO", "ENTREGA_DEV_ALMACEN", "ERROR"] },
      "mensaje": { "type": "string" },
      "data": {
        "type": ["object", "null"],
        "properties": {
          "nFactura": { "type": "string" }, "cliente": { "type": "string" }, "empresa": { "type": "string" },
          "total": { "type": "number" }, "pago": { "type": "number" }, "saldo": { "type": "number" },
          "metodo": { "type": ["string", "null"], "enum": ["EFECTIVO", "TRANSFERENCIA", "MIXTO", null] },
          "efectivo": { "type": "number" }, "transferencia": { "type": "number" },
          "transferenciaEstado": { "type": ["string", "null"], "enum": ["POR_CONFIRMAR", "CONFIRMADA", null] }
        }
      }
    }
  }
}
```
- `MONTO_INVALIDO` lleva `data.saldo` y el mensaje exacto de HU-2. `METODO_REQUERIDO` lleva `data` con cliente, empresa, total, pago y saldo (QR).
- Validación en `CN_Mensajero.Entregar` con `ReglasMetodoPago` antes del SP; el SP repite y manda (RN-13).

**E2. `GET /Mensajero/Facturas`** (modificado, compatible): `data` no cambia; se añade al mismo nivel:
```json
{ "entregadasCaja": { "cantidad": 3, "efectivoAEntregar": 3150.00,
  "ordenes": [ { "nFactura": "F-301", "cliente": "Juan Gómez", "empresa": "Tienda X", "saldo": 2000.00,
    "metodo": "MIXTO", "efectivo": 1500.00, "transferencia": 500.00, "total": 2000.00,
    "transferenciaEstado": "POR_CONFIRMAR", "transferenciaMonto": 500.00, "fechaEntrega": "15/12/2026" } ] } }
```
`transferenciaEstado ∈ {POR_CONFIRMAR, CONFIRMADA, NO_RECIBIDA, null}`; `metodo ∈ {EFECTIVO, TRANSFERENCIA, MIXTO, SIN_REGISTRAR}`; `efectivo`/`transferencia`/`total` = `COBRO_*` (§2.7). `efectivoAEntregar` lo calcula el servidor (D-3). Sin datos de incidencia.

**E3. `POST /Mensajero/Pago_Transferencia_Informar`**: **se elimina** (D-9, aprobada). La ruta sale de `_ConfiguracionRutas.cshtml` y de `API_URLS.mensajero`.

**E4. `GET /WhatsAppBot/Pago_Metodos?codigoIds=1,2,3`** (nuevo; `AccionPanelBot.PagoMetodos` = personal interno)
Response `{ success, data: [ { CodigoId, AsignacionId, NFactura, Saldo, Metodo: "E|T|M|S|null", Efectivo, Transferencia, MetodoId, MetodoOrigen: "E|C|D", MetodoEn, MetodoPor, TransferenciaId, TransferenciaEstado: "P|C|N|null", TransferenciaMonto, TransferenciaOrigen: "M|B|I|null", TransferenciaOrigenDetalle: "ENTREGA|BOTON|INTERNO|BOT|null", TransferenciaRegistradaPor, ConComprobante, IncidenciaId, IncidenciaCaso, DobleCobroMonto, Recibida, Corregible, NoCorregible: "NO_ENTREGADA|SIN_SALDO|RECIBIDA|INCIDENCIA|CONFIRMADA|null" } ] }`. Errores: `VALIDACION` (lista vacía, > 500 ids o no numéricos), 403.

**E5. `POST /WhatsAppBot/Pago_Metodo_Corregir`** (nuevo; `[ValidarAntiForgeryAjax]`, AJAX, `AccionPanelBot.PagoMetodoCorregir` = personal interno)
```json
{
  "request": {
    "type": "object",
    "required": ["metodo", "motivo"],
    "properties": {
      "codigoId": { "type": ["integer", "null"], "minimum": 1 },
      "asignacionId": { "type": ["integer", "null"], "minimum": 1 },
      "metodo": { "enum": ["EFECTIVO", "TRANSFERENCIA", "MIXTO"] },
      "montoTransferencia": { "type": ["number", "null"], "exclusiveMinimum": 0, "multipleOf": 0.01 },
      "motivo": { "type": "string", "minLength": 10, "maxLength": 500 },
      "metodoIdActual": { "type": ["integer", "null"], "minimum": 1 }
    },
    "anyOf": [ { "required": ["codigoId"] }, { "required": ["asignacionId"] } ]
  },
  "response200": { "success": true, "data": { "metodoId": 0, "nFactura": "", "metodo": "", "efectivo": 0, "transferencia": 0, "transferenciaId": 0, "transferenciaEstado": "", "antes": { "metodo": "", "efectivo": 0, "transferencia": 0 } } },
  "errores": ["VALIDACION", "TRANSFERENCIA_MOTIVO", "METODO_MONTO_INVALIDO", "METODO_IGUAL", "INCIDENCIA_ABIERTA", "ORDEN_RECIBIDA_CAJA", "TRANSFERENCIA_CONFIRMADA", "ORDEN_NO_ENTREGADA", "DATOS_CAMBIARON", "CONFLICTO", "403"]
}
```
Tras el `COMMIT`: `NotificadorMensajero().PagoEstado(deliveryId, AvisoPago{ NFactura, Estado = POR_CONFIRMAR | NO_RECIBIDA | METODO })` para que la app recargue la sección.

**E6. `GET /WhatsAppBot/Pagos_Por_Confirmar`** (modificado, compatible): cada fila añade `OrigenDetalle`, `RegistradaPor`, `IncidenciaId` y, si hay incidencia, `Incidencia: { MetodoReportado, EfectivoReportado, MontoComprobante, EntregadaEn, Saldo, FormaBot }`. Las filas con incidencia llegan primero.

**E7. `POST /WhatsAppBot/Pago_Incidencia_Resolver`** (nuevo; `[ValidarAntiForgeryAjax]`, `AccionPanelBot.PagoConfirmar`, la misma regla de hoy)
```json
{
  "request": { "type": "object", "required": ["incidenciaId", "caso", "motivo"],
    "properties": { "incidenciaId": { "type": "integer", "minimum": 1 }, "caso": { "enum": ["A", "B"] },
                    "motivo": { "type": "string", "minLength": 10, "maxLength": 500 } } },
  "response200": { "success": true, "incidenciaId": 0, "caso": "A", "nFactura": "", "transferenciaId": 0, "estado": "NO_RECIBIDA|CONFIRMADO", "dobleCobro": null },
  "errores": ["VALIDACION", "TRANSFERENCIA_MOTIVO", "NO_EXISTE", "INCIDENCIA_YA_RESUELTA", "CONFLICTO", "403"]
}
```
Tras el `COMMIT`: `PagoEstado(deliveryId, { NFactura, Estado = NO_RECIBIDA | CONFIRMADO })` (lo de hoy).

**E8. `POST /Cierre_Caja/Caja_Recepcion_Consultar`** (modificado, compatible): añade `pagos: [ { asignacionId, metodo, efectivo, transferencia, transferenciaEstado, transferenciaOrigenDetalle, transferenciaRegistradaPor, incidenciaAbierta, dobleCobroMonto } ]` para las órdenes de RS2, RS4 y RS5. Permiso y SP de hoy; la lectura extra usa `sp_Caja_Pago_Metodo_Lista` por `@ASIGNACION_IDS`.

**E9. `POST /Cierre_Caja/Cierre_Caja_Transferencias` y `…_Verificar`** (modificados, compatibles): cada fila añade `origen` (texto) desde la misma lectura por `ASIGNACION_ID`. Sin cambio de SP, permisos, totales ni sellos.

**E10. `GET /Mensajero/Historial?fechaI&fechaF`** (modificado, compatible; D-11). Sesión, rango de fechas por defecto (30 días) y `devoluciones` como hoy. Cada elemento de `entregas` añade los campos de `sp_Mensajero_Entregas` 8b, y la respuesta añade `totales`:
```json
{
  "entregaItemAñade": {
    "type": "object",
    "required": ["ASIGNACION_ID", "SALDO", "COBRO_EFECTIVO", "COBRO_TRANSFERENCIA", "COBRO_TOTAL"],
    "properties": {
      "ASIGNACION_ID": { "type": "integer" },
      "SALDO": { "type": "number", "minimum": 0 },
      "COBRO_EFECTIVO": { "type": "number", "minimum": 0 },
      "COBRO_TRANSFERENCIA": { "type": "number", "minimum": 0 },
      "COBRO_TOTAL": { "type": "number", "minimum": 0, "description": "= COBRO_EFECTIVO + COBRO_TRANSFERENCIA = SALDO" },
      "TR_ESTADO": { "type": ["string", "null"], "enum": ["P", "C", "N", null] }
    }
  },
  "totales": {
    "type": "object",
    "required": ["CANTIDAD", "BRUTO", "DESCUENTO", "NETO", "COBRO_EFECTIVO", "COBRO_TRANSFERENCIA", "COBRO_TOTAL"],
    "description": "Mensajero_Totales de las entregas listadas (las devoluciones no suman)"
  }
}
```
Errores: los de hoy (`NoEsMensajero` sin sesión válida; `resultado:false` con mensaje genérico ante fallo).

**E11. `GET /Mensajero/Resumen`** (modificado, compatible; D-11): los bloques `POR_COBRAR`, `SIGUIENTE_COBRO`, `FALTA_LLEVAR_DINERO` y `GANADO_SEMANA` son `Mensajero_Totales` y, al añadir los tres campos a esa clase, cada uno trae `COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA` y `COBRO_TOTAL` de las mismas entregas que ya suma. Sin campos nuevos en el objeto raíz.

**E12. `GET /Mensajero/Semana?semana`** (modificado, compatible; D-11): cada elemento de `ENTREGAS` trae los campos de E10; `TOTALES`, `COBRADO` y `PENDIENTE` traen los tres campos `COBRO_*`.

Error de red o 500 en cualquier endpoint: mensaje genérico de `TraductorErroresSql` (como hoy).

### 5.7 Eventos del Historial del bot (`SLS_WA_EVENTO`, D-10)
| Tipo | Cuándo | `AUTOR_TIPO` | `DATOS_JSON` | `CLAVE_IDEMP` |
|---|---|---|---|---|
| E59 | método registrado al entregar | `USUARIO` (id del mensajero, como E57) | `{metodoId, metodo, efectivo, transferencia, saldo, formaBot}` | `metodo:<id>:E59` |
| E60 | método corregido | `USUARIO` | `{metodoId, antes:{metodo,efectivo,transferencia}, despues:{…}, motivo}` | `metodo:<id>:E60` |
| E61 | incidencia abierta | `SISTEMA` | `{incidenciaId, montoComprobante, efectivoReportado}` | `incidencia:<id>:E61` |
| E62 | incidencia resuelta | `USUARIO` | `{incidenciaId, caso, motivo, dobleCobro}` | `incidencia:<id>:E62` |
[Probable] Ningún consumidor usa la existencia de eventos para decidir si una orden es del bot; `backend-dev` lo confirma con `grep "FROM dbo.SLS_WA_EVENTO"` antes de escribir (si alguno lo hace, se aplica la condición de E57 y se documenta).

---

## 6. Cambios por capa, archivo por archivo

### 6.1 CapaEntidad
- `CapaEntidad/Caja_Pago_Metodo.cs` (nuevo): `Caja_Pago_Metodo_Vista` (columnas de `fn_Caja_Pago_Metodo`), `Caja_Pago_Metodo_Solicitud` (corrección), `Caja_Pago_Metodo_Resultado`, `Caja_Pago_Incidencia_Solicitud`, `Caja_Pago_Incidencia_Resultado`, `Mensajero_Entrega_Pago` (resultado de entregar), `Mensajero_Entregada_Caja` y `Mensajero_Entregadas_Caja` (lista + total). Constantes `MetodoPago { EFECTIVO="E", TRANSFERENCIA="T", MIXTO="M", SIN_REGISTRAR="S" }`.
- `CapaEntidad/Mensajero.cs` (D-11): `Mensajero_Entrega` añade `ASIGNACION_ID`, `SALDO`, `COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL` (`decimal`) y `TR_ESTADO` (`string`); `Mensajero_Totales` añade `COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA`, `COBRO_TOTAL`. `Mensajero_Factura` sin cambios.
- `CapaEntidad/ReglaNegocioException.cs`: `CodigoDeNumero` añade 51420–51429.
- `CapaEntidad/WhatsAppBot_DTOs.cs`: `BotPagoPorConfirmar` añade `OrigenDetalle`, `RegistradaPor`, `IncidenciaId`, `Incidencia` (clase nueva `BotPagoIncidencia`).

### 6.2 CapaDatos
- `CapaDatos/CD_Mensajero.cs`: `Entregar(deliveryId, ejecutorRealId, nfactura, fecha, metodo, montoTransferencia)` pasa los 3 parámetros nuevos y lee el result set. Nuevo `Entregadas_Caja(deliveryId)`. `Entregas(...)` **sin cambios de código** (Dapper mapea las columnas nuevas por nombre).
- `CapaDatos/CD_Caja_Pago_Metodo.cs` (nuevo): `Lista(asignacionIds, codigoIds)`, `Corregir(solicitud)`, `Resolver_Incidencia(solicitud)`; errores con `TraductorErroresSql.Traducir`; conexión con autor (`ConexionAutor`) como los demás escritores.
- `CapaDatos/TraductorErroresSql.cs`: 51422 entra en `EsConDatosDeRecepcion`/`DeRecepcion` para leer `saldo` tras `||`.
- `CapaDatos/CD_Caja_Transferencia.cs`: `Informar` deja de usarse desde el controlador; se conserva para pruebas o se elimina junto con `CN_Caja_Transferencia.Informar` (decide `backend-dev` según las pruebas existentes).
- CD de la cola (`_pagosPanel` de `CN_WhatsAppBot`): mapea las columnas nuevas de `sp_SLS_WA_Pagos_Por_Confirmar`.

### 6.3 CapaNegocio
- `CapaNegocio/ReglasMetodoPago.cs` (nuevo, puro y probado): `Codigo(string json) → E|T|M|null`, `Montos(metodo, saldo, montoTransferencia, out efectivo, out transferencia) → string error`, `MensajeMonto(saldo)` = «La transferencia debe ser mayor que 0 y menor que RD$ {saldo:N2}», `MotivoValido` (reutiliza `ReglasTransferencia.MotivoValido`), `EfectivoAEntregar(IEnumerable<Mensajero_Entregada_Caja>)` (reutiliza `ReglasRecepcion.Resumen` sobre las que no tienen transferencia por confirmar), `PuedeCorregir(bool esInterno)`, `PuedeResolver(Usuario_Restricciones)` = `ReglasTransferencia.PuedeConfirmar`, `TextoOrigen(origen, detalle, conComprobante, registradaPor)`, `TextoNoCorregible(codigo)` (textos de UX §6.6).
- `CapaNegocio/CN_Mensajero.cs`: `Entregar(deliveryId, ejecutorRealId, nfactura, metodo, monto)` valida con `ReglasMetodoPago` y llama a CD; `Facturas` → `Facturas_Con_Entregadas(deliveryId)` (lista de hoy + `Entregadas_Caja` + total). **D-11:** `Totales(lista, isr)` suma además `COBRO_EFECTIVO`, `COBRO_TRANSFERENCIA` y `COBRO_TOTAL` (sumas exactas, sin redondeo extra; la ganancia sigue con su `Math.Round`/`Math.Floor` de hoy). `Resumen` y `Semana` no cambian de lógica (heredan los campos por `Totales`).
- `CapaNegocio/CN_Caja_Pago_Metodo.cs` (nuevo): `Lista`, `Corregir`, `Resolver_Incidencia`; normaliza y valida; el SP manda.
- `CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs`: `AccionPanelBot.PagoMetodos` y `PagoMetodoCorregir` (interno), `PagoIncidenciaResolver` reutiliza la regla de `PagoConfirmar`.
- `CapaNegocio/ReglasTransferencia.cs`: `EstadoVisible` sin cambios.

### 6.4 Controladores
- `MensajeroController`: `Entregar(string nfactura, string metodo = null, decimal? montoTransferencia = null)` pasa `SessionHelper.GetIDReal()` y devuelve `data`; `Facturas` añade `entregadasCaja`; **D-11:** `Historial` añade `totales = CN_Mensajero.Totales(entregas, isr)` (expone el ISR con el mismo `Isr()` que usa `Resumen`; si se prefiere, un método `CN_Mensajero.Historial(...)` que devuelva entregas y totales); `Resumen` y `Semana` sin cambio de código; **se elimina** `Pago_Transferencia_Informar` (D-9).
- `WhatsAppBotController`: `Pago_Metodos` (GET), `Pago_Metodo_Corregir` (POST + antiforgery + `Request.IsAjaxRequest()`), `Pago_Incidencia_Resolver` (POST + antiforgery); avisos al hub tras el `COMMIT` en `try/catch` como `Pago_Confirmar`.
- `Cierre_CajaController`: `Caja_Recepcion_Consultar`, `Cierre_Caja_Transferencias`, `Cierre_Caja_Transferencias_Verificar` añaden `pagos`/`origen` (si la lectura extra falla, se responde lo de hoy sin esos campos y se registra en `Trace`: la caja nunca se bloquea por un dato informativo).
- `Factura_EntregarController`: **sin cambios** (D-8, aprobada).

### 6.5 Vistas
- `Views/Delivery/Mensajero.cshtml`: se retira `#MJ_Transferencia`; se añade `#MJ_Entregar` (UX §4.1) y el contenedor de «Entregadas por entregar en caja»; **D-11:** contenedor de la fila «Cobrado en estas fechas» bajo `#mjHistorialResumen` y estilos de impresión del reporte semanal con las columnas nuevas.
- `Views/Shared/_ConfiguracionRutas.cshtml`: rutas `pagoMetodos`, `pagoMetodoCorregir`, `pagoIncidenciaResolver`; se retira la de informar transferencia.
- `Views/Home/_Home_A_Delivery_Consulta.cshtml`: fila de filtros «Método», «Transferencia» y «Con incidencia de pago»; contenedor del modal «Corregir método».
- Vista de la cola (la que aloja el `<dialog>` de `WA_Pagos.js`): sin cambios de marcado.

### 6.6 JS y CSS
- `Js/Mensajero/Mensajero_Pago.js`: `htmlHojaEntregar(f)`, `validarMixto(texto, saldo)` (regla «mayor que 0 y **menor** que el saldo», texto de HU-2), `resumenMixto`, `resumenRegistro`, `htmlEntregadasCaja(e)`; **D-11:** `htmlCobrado(e)` (bloque «Cobrado al cliente» por orden con chip de confirmación; «Ya pagada» con saldo 0) y `htmlCobradoTotales(t)` (Efectivo · Transferencia · Total); `CHIPS.CONFIRMADO` cian (texto «Transferencia confirmada»), `NO_RECIBIDA` gris fuerte, `POR_CONFIRMAR` índigo; se retiran `htmlBotonTransferencia` y `htmlHojaTransferencia`. Todo puro y exportado para `node --test`.
- `Js/Mensajero/Mensajero.js`: `MJ_Entregar_Directo`, `MJ_Marcar_Entrega` y `MJ_QR_Leido` abren la hoja si `COBRAR_CLIENTE > 0` (o si el servidor responde `METODO_REQUERIDO`); botón «Entregando…» con `aria-busy`; errores según UX §3.1; `MJ_Aplicar_Pago` recarga la sección; se retiran `MJ_Abrir_Transferencia` y `MJ_Pintar_Transferencia`. **D-11:** `MJ_Tarjeta_Entrega` añade `MJ_Pago.htmlCobrado(e)`; `MJ_Cargar_Historial` pinta `htmlCobradoTotales(r.totales)`; `MJ_Totales` añade la sección «Cobrado al cliente» cuando el objeto trae `COBRO_TOTAL`; `MJ_Imprimir_Semana` añade las columnas Efectivo, Transferencia y Total cobrado y su línea de totales.
- `CSS/Mensajero/Mensajero.css`: opciones `.mj-metodo` (64/48 px, ✓, borde 2 px); **D-11:** `.mj-cobrado` (tres valores en fila, columna en < 400 px), sin colores nuevos fuera de §7.4.
- `Js/WhatsAppBot/WA_Chips.js`: familia `grisFuerte`; funciones `metodo(v)`, `confirmacion(v)`, `incidencia()`, `dobleCobro(monto)`; `pago()` «Pago confirmado» verde → cian.
- `Js/WhatsAppBot/WA_Pagos.js`: `ORIGENES` por `OrigenDetalle` (D-4; «Registrada por <usuario>»); fila con incidencia arriba con borde ámbar y un solo botón «Revisar»; panel de revisión en línea; `resolverIncidencia` con `validarMotivo` existente; aviso `alert-primary`.
- `Js/WhatsAppBot/WA_Pago_Metodo.js` (nuevo): modal «Corregir método» compartido (consulta e Historial del bot) y funciones puras (`antesDespues`, `consecuencia`, `textoNoCorregible`).
- `Js/WhatsAppBot/WA_Traza.js`: manejadores E59–E62; línea de cabecera «Método · Transferencia» y botón «Corregir método de pago» (interno).
- `Js/Home_A/Home_A_F_D_Consulta.js`: columnas «Método» y «Transferencia» tras «Estado», carga por lotes de `Pago_Metodos` (≤ 500 ids), filtros en pastilla y botón por fila.
- `Js/Cierre_Caja/Caja_Recepcion.js` y `Caja_Recepcion_Transferencias.js`: celda «Método» por orden; en «Por confirmar» la fila con incidencia muestra el chip ámbar y «Resuelve esta incidencia en «Pagos por confirmar».» en lugar de los botones; línea «Doble cobro registrado: RD$ X».
- `Js/Cierre_Caja/Cierre_Caja_Transferencias.js`: columna «Origen» (los chips existentes no cambian, D-5).
- `Js/Notas_Version.js` y `Js/Tutor.js`: §10.
- `CapaPresentacionAdmin.csproj`: incluir `WA_Pago_Metodo.js` y los `.cs` nuevos (el test `publicacion-js-csproj` lo exige).

---

## 7. Seguridad, idempotencia y «como hoy»

### 7.1 Autenticación y autorización
| Acción | Controlador | SP |
|---|---|---|
| Entregar con método | `[ValidarSesion]` + `MensajeroDeLaSesion()` (mensajero o administrativo, como hoy); el id **nunca** viene de la pantalla | `@EJECUTOR` = mensajero de la sesión; `@EJECUTOR_REAL_ID` = usuario real |
| Ver entregadas, Historial, Resumen, Semana (D-11) | `MensajeroDeLaSesion()` como hoy: cada mensajero ve solo lo suyo | lectura por `@DELIVERY_ID` de la sesión |
| Ver métodos (consulta, Historial del bot) | `EsInterno()` (`AccionPanelBot.PagoMetodos`) | lectura |
| Corregir método | `EsInterno()` + antiforgery + AJAX (RN-17) | `USUARIOS` activo (51136) |
| Resolver incidencia | `PermisosPanelBot` = la regla de `PagoConfirmar` (RN-30) | `fn_Caja_Transferencia_Puede_Confirmar` (51136) |
| Mensajero, empresa o sin sesión en corregir/resolver | 403 / `NoEsMensajero` (como hoy, D-6) | — |

### 7.2 Validación de entradas
- `nfactura` con `CN_Mensajero.Limpiar_Factura` (como hoy); `metodo` en lista cerrada; montos `decimal` > 0, ≤ 2 decimales y < saldo (C#, JS y SP); motivo 10–500 sin contar blancos (`fn_Cierre_Caja_Largo_Texto`); `codigoIds` solo enteros, ≤ 500; fechas del Historial con `CN_Mensajero.LeerFecha` y semana acotada a [-52, 0] (como hoy). Todo SQL parametrizado con Dapper; sin SQL dinámico. Textos de la pantalla escapados (`MJ_Esc`, `esc`).
- Secretos: ninguno nuevo. `mensajeroHub` usa el token firmado existente.

### 7.3 Idempotencia y concurrencia
- **Doble toque al entregar:** botón deshabilitado en la pantalla + candado por mensajero y por orden + índice único `UX_CAJA_PAGO_METODO_ENTREGA` + respuesta idempotente `YA_ENTREGADA` con el mismo dato (§5.3, paso 4). Nunca se crean dos métodos de entrega ni dos transferencias (`UX_CAJA_TRANSFERENCIA_ACTIVA`, ya existe).
- **Entrega vs recepción:** mismo candado `CAJA_RECEPCION|DELIVERY|id` tomado **primero**; la recepción ya no ve la orden mientras siga `ASIGNADA`.
- **Corrección vs recepción, confirmación o resolución:** mismo candado y relectura con `UPDLOCK, HOLDLOCK`; versión optimista `metodoIdActual` → 51428.
- **Dos personas resolviendo:** `UPDATE … WHERE ESTADO='A'` + `@@ROWCOUNT` → 51423 «Esta incidencia ya se resolvió. Se actualizó la lista.»
- **Confirmar/No recibida con incidencia abierta desde cualquier pantalla o el bot:** trigger 51420.
- **Lecturas de D-11:** solo lectura en `READ COMMITTED`; un cambio simultáneo se ve en la siguiente carga (el hub `pagoEstado` ya provoca la recarga).
- **Hora:** `fn_Cierre_Caja_Ahora()` (RD) en todas las filas nuevas; la de `ESTADO_FECHA` sigue saliendo de `CN_Mensajero.Ahora()` como hoy.

### 7.4 Colores de los chips de esta feature (RN-8)
Método Efectivo gris (#4b5563/#f3f4f6), Transferencia azul (#1d4ed8/#eff6ff), Sin registrar gris con borde discontinuo; confirmación Pendiente índigo (#4338ca/#eef2ff), Confirmada cian (#0e7490/#ecfeff), No recibida gris fuerte (#374151/#e5e7eb); incidencia ámbar (#a16207/#fefce8), exclusiva; doble cobro gris fuerte. Siempre icono + texto. Los montos de D-11 van en texto normal, sin color.

### 7.5 Cómo se mantiene «como hoy»
| Área | Por qué no cambia |
|---|---|
| Estados de orden, factura, API y bot (RN-1) | `sp_Mensajero_Entregar` hace los mismos `UPDATE`; nada nuevo escribe `ESTADO`, `ESTADO_TEXTO`, `FACTURA_API` ni tablas `SLS_WA_ORDEN`. `fn_SLS_WA_PagoEstado` no cambia. |
| Pago adelantado (RN-16) | Ningún objeto escribe `FACTURA_DELIVERY.PAGO`. |
| Recibir dinero | `fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_*` y `ReglasRecepcion` intactos; solo leen `CAJA_TRANSFERENCIA`, que se escribe con los SP de hoy. Efectivo exigido = saldo − confirmada; las por confirmar (incluidas las con incidencia) quedan fuera. «Sin registrar» = todo en efectivo (RN-22). |
| «No recibida» (RN-15) | `sp_Caja_Transferencia_No_Recibida` de la 044 sin cambios; el método registrado se conserva en `CAJA_PAGO_METODO`. |
| Cierre y Rehacer (RN-16, RN-27) | SP del cierre intactos; C→N solo administrador y con Rehacer si está en un cierre, como hoy. El origen se añade en el controlador. |
| Liquidación (RN-19, RN-28) | SP de la 055 intactos; solo toman asignaciones `RECIBIDA`. |
| Ganancia y pago al mensajero | `GANA_BRUTO`, `DESCUENTO`, `GANA_NETO`, `PAGADO` y los bloques de «Mi dinero» se calculan igual; D-11 solo **añade** columnas y campos. |
| Devolver, cancelar, quitar (RN-10, RN-21) | `sp_Mensajero_Devolver`, `sp_Factura_Devolver_Empresa`, `sp_Factura_Cancelar_Empresa` y `fn_Factura_Bloqueos_Asignacion` intactos. |
| Contador de «Pagos por confirmar» (RN-33) | La incidencia es la misma fila por confirmar que ya contaba; no hay plazo ni avisos nuevos. |

### 7.6 Compatibilidad con órdenes anteriores
- [Seguro] No se migran datos: la 057 no inserta filas en `CAJA_PAGO_METODO`.
- Orden entregada antes de la versión, sin transferencia → «Sin registrar» (derivado), todo en efectivo, corregible con HU-6 hasta recibirla. En el Historial y «Mi dinero» del mensajero aparece con Efectivo = saldo (o con lo que dio la caja si ya está `RECIBIDA`).
- Con transferencia (incluidas las 6 del script, que son filas de `CAJA_TRANSFERENCIA`) → Método derivado (`METODO_ORIGEN='D'`) Transferencia o mixto con su confirmación.
- Orden asignada antes de la versión con transferencia informada por el botón antiguo → al entregar manda la fila existente (§2.4).
- La app del mensajero cargada antes del despliegue llama a `Entregar` sin método → `METODO_REQUERIDO`; la versión nueva del JS (cache-busting por `AppVersion`) abre la hoja. [Probable] El navegador refresca el JS por el sufijo de versión del layout; si no, el servidor sigue impidiendo entregar sin método. El JS antiguo ignora los campos nuevos de Historial, Resumen y Semana (respuestas compatibles).

---

## 8. Riesgos y consecuencias

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Transacción anidada (`Entregar` → `Informar`; `Resolver` → `Confirmar`/`No_Recibida`) con errores de recuento (266) | [Probable] baja | Entrega o resolución fallida con mensaje genérico | Casos SQL S-07 y S-15 que fuerzan el error interno; `CATCH` con `XACT_STATE()` |
| Ciclo de bloqueos entrega ↔ recepción | [Probable] baja | Tiempo de espera 10 s | Candado del mensajero primero (mismo orden que recepción e `Informar`) |
| Trigger 51420 bloquea un camino legítimo no previsto | [Especulando] | Confirmación rechazada | Solo actúa con incidencia abierta; mensaje que remite a la cola; prueba de regresión de cola, recepción, Verificar y bot |
| Eventos E59–E62 en órdenes que el bot no conoce alteran alguna consulta | [Probable] baja | Contadores del panel del bot | `grep` de consumidores antes de escribir (D-10) |
| Entrega desde el panel sin método (D-8, aprobada) | Seguro | Órdenes «Sin registrar» | Corrección HU-6; métrica acotada |
| Interno corrige a Efectivo una transferencia real (P→N) | Probable | Se exige efectivo de más | Motivo obligatorio, Historial y auditoría `TRANSFERENCIA_NO_RECIBIDA`; se corrige de nuevo antes de recibir |
| `down` imposible con datos | Seguro | Reversión solo por copia de seguridad | Compuerta 51441 explícita; política de la carpeta de migraciones (roll-forward) |
| Pruebas existentes que dependen de `Pago_Transferencia_Informar`, de `#MJ_Transferencia` o del texto de `sp_Mensajero_Entregas` | Seguro | CI en rojo | Tarea QA-2: actualizarlas (no borrarlas sin sustituir la cobertura) |
| D-11: coste de `OUTER APPLY fn_Caja_Pago_Metodo` en el Historial (hasta 30 días o más por mensajero) | [Probable] bajo | Carga algo más lenta | TVF en línea con índices por `ASIGNACION_ID`; QA mide con 500 entregas (S-22) |
| D-11: el mensajero ve montos distintos antes y después de recibir (Caso B o corrección) | Probable | Duda del mensajero | Regla §2.7 documentada; la cifra final es la de la caja |
| `sp_Mensajero_Entregas` une `FACTURA_DELIVERY` solo por `NFACTURA` (herencia de la 001) | [Probable] baja | Fila duplicada si dos empresas repiten número | Fuera de alcance; seguimiento propuesto como `/fix` aparte |

Consecuencias positivas: cero scripts para casos como M-FD56792; auditoría inmutable del método; la caja no cambia; la lectura única evita tocar SP con sello; el mensajero ve en su Historial y «Mi dinero» cuánto cobró en efectivo y por transferencia. Negativas: dos tablas y un trigger más sobre `CAJA_TRANSFERENCIA`; la corrección a Efectivo se ve como «No recibida (corrección)» y no como «Anulada» (D-7); un SP heredado más redefinido (`sp_Mensajero_Entregas`).

---

## 9. Plan de implementación

### 9.1 `backend-dev` (en orden)
1. `git pull --tags` sobre `development`; confirmar que la última migración es la 056 y que 51420–51429 y 51440–51441 siguen libres.
2. Guardar en `Tests/Referencias/` los textos `pre057` de `sp_Mensajero_Entregas` (001), `sp_Mensajero_Entregar` (048), `sp_Caja_Transferencia_Informar` (043), `sp_SLS_WA_Pagos_Por_Confirmar` (043) y `sp_Caja_Trazabilidad_Orden` (043).
3. `057_forma_pago_real_entrega.up.sql`: objetos 0–5 (CK, tablas, triggers, TVF con `COBRO_*`).
4. Redefinir `sp_Caja_Transferencia_Informar` (§5.2-6) y `sp_Mensajero_Entregar` (§5.3).
5. Nuevos `sp_Mensajero_Entregadas_Caja`, `sp_Caja_Pago_Metodo_Lista`, `sp_Caja_Pago_Metodo_Corregir`, `sp_Caja_Pago_Incidencia_Resolver`; redefinir `sp_Mensajero_Entregas` (8b, D-11).
6. Redefinir `sp_SLS_WA_Pagos_Por_Confirmar` y `sp_Caja_Trazabilidad_Orden`; poscondición.
7. `057_…down.sql` (§5.2) y ciclo `validate → up → down --steps 1 → up` en local.
8. CapaEntidad (§6.1, incluidos `Mensajero_Entrega` y `Mensajero_Totales`), `ReglaNegocioException`, `TraductorErroresSql`.
9. CapaDatos (§6.2) y CapaNegocio (§6.3) con `ReglasMetodoPago` y `CN_Mensajero.Totales` ampliado.
10. Controladores (§6.4: `Historial` con `totales`) y rutas en `_ConfiguracionRutas.cshtml`; retirar `Pago_Transferencia_Informar`.
11. Casos SQL S-01 a S-22 (§9.3) en la base local.
12. Compilación de la solución sin advertencias nuevas.

### 9.2 `frontend-dev` (en orden, tras el paso 10 de backend)
1. `Mensajero_Pago.js` (funciones puras, chips, `htmlCobrado`, `htmlCobradoTotales`) y sus pruebas `node --test`.
2. Hoja «Entregar» en `Mensajero.cshtml` + `Mensajero.js` (botón, QR, errores, foco, `aria-busy`); retirar `#MJ_Transferencia` y el botón opcional.
3. Sección «Entregadas por entregar en caja» con total y recarga por `pagoEstado`.
4. **D-11 Historial:** bloque «Cobrado al cliente» en `MJ_Tarjeta_Entrega` y fila de totales del rango bajo el resumen (§2.8).
5. **D-11 Mi dinero:** sección «Cobrado al cliente» en `MJ_Totales` (4 bloques y total de la semana), tarjetas de la semana y reporte semanal impreso con las 3 columnas y totales.
6. `WA_Chips.js` (familias y funciones nuevas; «Pago confirmado» cian).
7. `WA_Pagos.js`: origen, fila con incidencia, panel «Revisar», resolver.
8. `WA_Pago_Metodo.js` + modal y su uso en `Home_A_F_D_Consulta.js` (columnas, filtros, botón) y `WA_Traza.js` (cabecera, E59–E62).
9. Recibir dinero y cierre (`Caja_Recepcion*.js`, `Cierre_Caja_Transferencias.js`).
10. CSS mínimo (`.mj-metodo`, `.mj-cobrado`); revisión WCAG 2.1 AA de UX §8 y §2.8 (contraste, foco, teclado, 44 px, `aria-live`, 360 px).
11. `Notas_Version.js` y `Tutor.js` (§10); `CapaPresentacionAdmin.csproj`.

### 9.3 `qa-engineer`: pruebas por criterio de aceptación
Runner C# propio (`Tests/`), `node --test` (`Tests/…*.test.js`, `Tests/Notas`) y casos SQL contra la base local (S-xx, ejecutados por backend y verificados por QA).

| Criterio | Prueba |
|---|---|
| HU-1 pregunta y rechazo sin método | C#: `ReglasMetodoPago.Codigo` y `Montos`; fuente de `sp_Mensajero_Entregar` exige `METODO_REQUERIDO` con saldo > 0 (patrón `Migracion048Tests`). SQL S-01 (sin método → `METODO_REQUERIDO`, orden sigue `ASIGNADA`), S-02 (E → `E. CLIENTE` + 1 fila E), S-03 (T → fila P por el saldo + método T). JS: la hoja no marca ninguna opción y Confirmar sin elegir muestra «Elige cómo pagó el cliente.» |
| HU-1 estados iguales | SQL S-04: tras entregar, `DELIVERY_ASIGNACION`, `FACTURA_DELIVERY`, `FACTURA_API` y `FACTURA_DELIVERY_ESTADO_HIST` iguales a una entrega con la 056; `PAGO` sin cambio. |
| HU-1 bot no decide / sin cambio del mensajero | SQL S-05 (FORMA_BOT contraria se guarda y no decide); S-06 (segunda entrega con otro método → `METODO_YA_REGISTRADO`); C#: el controlador ya no tiene `Pago_Transferencia_Informar`. |
| HU-2 mixto | C#: `Montos` con 0, negativo, 3 decimales, = saldo, > saldo, válido (diferencia 0.00); mensaje exacto. JS: `validarMixto` y `resumenMixto` («RD$ 500.00 transferencia + RD$ 1,500.00 efectivo»). SQL S-08 (mixto → P parcial; tras confirmar, recepción exige 1,500.00). |
| HU-2 / RN-31 mixto con comprobante | SQL S-09: comprobante pendiente + mixto → 1 fila M parcial, la del bot sale de `fn_Caja_Transferencia_Por_Confirmar`, 0 incidencias. |
| HU-3 | SQL S-10 (comprobante pendiente + T → 1 sola transferencia, una fila en la cola con `ConComprobante` y `OrigenDetalle=ENTREGA`); S-11 (C previa + T → sin fila nueva); S-12 (C previa + E → método E, sin incidencia, efectivo exigido = saldo − C). |
| HU-4 | SQL S-13 (saldo 0 → sin método, entrega de hoy); C#/fuente: `sp_Mensajero_Devolver` intacto; JS: sin hoja con `COBRAR_CLIENTE = 0`. |
| HU-5 | Node: `Mensajero.cshtml` sin `#MJ_Transferencia`; `Mensajero_Pago.js` sin `htmlBotonTransferencia`; rutas sin informar transferencia. |
| HU-6 | SQL S-16 (Sin registrar → T: fila `I` P, método C, recepción deja de exigir); S-17 (T pendiente → E: P→N con motivo «Corrección…», método C); S-18 (rechazos 51424/51425/51420/51426/51427/51428 y motivo < 10 → 51414). C#: permisos del controlador (interno sí; mensajero, empresa, sin sesión 403). JS: `antesDespues` y `consecuencia`. |
| HU-7 | SQL S-19 (`fn_Caja_Pago_Metodo`: «Sin registrar», derivado de transferencia, mixto, incidencia, `Corregible`). C#: `EfectivoAEntregar` excluye por confirmar e incidencias (D-3). JS: chips sin clases `success`/`danger`/verde/rojo; filtros. |
| **HU-7 / D-11 montos por orden** | SQL S-21: `COBRO_*` en cada fila de §2.7 (saldo 0; E; T pendiente; M; T «No recibida» → todo efectivo; sin método con P; `RECIBIDA` con confirmada parcial; Caso B antes y después de recibir) y `COBRO_TOTAL = COBRO_EFECTIVO + COBRO_TRANSFERENCIA = SALDO` en todas. Fuente: `sp_Mensajero_Entregas` 057 conserva columnas, filtros y orden de la 001 y añade las nuevas al final; no expone `INCIDENCIA` ni `METODO_ORIGEN`. |
| **D-11 totales** | C#: `CN_Mensajero.Totales` suma `COBRO_*` (lista vacía → 0; centavos sin pérdida; Total = Efectivo + Transferencia) y deja `BRUTO`, `DESCUENTO`, `NETO` iguales a hoy (pruebas existentes en verde). C#: `MensajeroController.Historial` devuelve `totales` de las entregas listadas (no de las devoluciones). JS: `htmlCobrado` (tres valores, chip según `TR_ESTADO`, «Ya pagada» con saldo 0, escape de textos), `htmlCobradoTotales`, `MJ_Totales` con y sin `COBRO_TOTAL` (compatibilidad), reporte semanal con 3 columnas y suma igual a la de pantalla. SQL S-22: Historial de 500 entregas responde en < 2 s en la base local. |
| HU-8 | Node `Tests/Notas`: nota vigente con los puntos de §10 y `para` correctos; coherencia `VERSION`/`Web.config`. |
| HU-9 | SQL S-14 (E con comprobante pendiente → 1 incidencia A, transferencia intacta, orden fuera de recepción); S-15 (Caso A → N y recepción exige todo; Caso B → C, `DOBLE_COBRO_MONTO`, recepción exige saldo − C); S-20 (Confirmar/No recibida desde cola, recepción, Verificar y bot con incidencia → 51420; dos resoluciones simultáneas → 51423; borrar incidencia → 51429). C#: `PuedeResolver` = `PuedeConfirmar`. |
| Regresión «como hoy» | Suites existentes de recepción, cierre, Rehacer, liquidación, devolución, bot y «Mi dinero» en verde; S-07 (error dentro de `Informar` revierte la entrega entera). |
| Migración | C#: el up/down cumplen el patrón (sin `USE`, compuertas, pares, textos `pre057` iguales a los restaurados en el down, incluido `sp_Mensajero_Entregas` de la 001). |

### 9.4 `qa-engineer`: además
- Actualizar las pruebas que usan `Pago_Transferencia_Informar` (`Tests/CierreCaja/Entrega2Transferencia043Tests.cs`, `Tests/CierreCaja/Integracion/Entrega2ContratoIntegracion.cs`) para cubrir el mismo SP a través de la entrega, y las que comparan el texto de `sp_Mensajero_Entregas` si las hay.
- `npx modern-web-guidance@latest legacy-scan .` sobre los JS tocados (si hay red).
- README: versión actual, registro de cambios y número de pruebas (sin fijar la versión en los tests).
- Prueba en el navegador en `development` tras el despliegue (memoria del dueño), incluidos Historial, «Mi dinero» y el reporte semanal impreso del mensajero de prueba.

---

## 10. Novedades y versión

**`CapaPresentacionAdmin/Js/Notas_Version.js`**: nueva entrada al inicio, `version` = la que produzca el CI (2.28.0 si no hay otro release antes; confirmar tras `git pull --tags`), `fecha` del día. Textos (validarlos con la regla del proyecto; sin identificadores técnicos):
- `nuevo`:
  - `{ para: ["Delivery"], texto: "Al entregar, indica cómo pagó el cliente: efectivo, transferencia o una parte de cada uno. Dónde: Mis entregas › Por entregar › Entregar." }`
  - `{ para: ["Delivery"], texto: "Ves tus órdenes entregadas hasta que SLS recibe el dinero y el efectivo que debes llevar. Dónde: Mis entregas › Entregadas por entregar en caja." }`
  - `{ para: ["Delivery"], texto: "Cada entrega muestra cuánto cobraste en efectivo, por transferencia y el total, también sumado. Dónde: Historial y Mi dinero." }`
  - `{ para: ["Interno"], texto: "Corrige el método de pago de una orden entregada que aún no se recibió en caja. Dónde: Consulta de entregas › Corregir método." }`
  - `{ para: ["Interno"], texto: "Si el mensajero reporta efectivo y hay un comprobante pendiente, se abre «Posible conflicto de pago» para revisarlo. Dónde: Pagos por confirmar." }`
- `mejorado`:
  - `{ para: ["Delivery"], texto: "Ya no hay un botón aparte para informar transferencias: se indica al entregar. Dónde: Mis entregas › Por entregar." }`
  - `{ para: ["Interno"], texto: "Las columnas Método y Transferencia muestran cómo pagó el cliente y si la transferencia se validó. Dónde: Consulta de entregas, Recibir dinero e Historial." }`
- `Js/Tutor.js`: nueva clave en `NOVEDADES` para que el aviso se muestre de nuevo.

**Versión:** un solo commit `feat(entrega): forma de pago real al entregar` (sin atribución a Claude) → el CI sube la **menor**. Los commits posteriores que solo toquen novedades, README o tests van como `docs(...)`/`chore(...)`. `VERSION` y `Web.config` (`AppVersion`) los actualiza el CI; a mano: `Notas_Version.js`, `README.md` y los tests de novedades sin fijar número.

---

## 11. Estado de las decisiones
- **Aprobadas por el dueño (15/12/2026):** D-8 («Correcto»), D-9 («Bien»).
- **Decidida por el dueño (15/12/2026):** D-11 cambiada: Historial y «Mi dinero» con Efectivo, Transferencia y Total por orden y en total (§2.7, §2.8, E10–E12). `ux-designer` debe reflejar §2.8 en la UX §4.3.
- **Sin respuesta del dueño:** D-7 (corrección a Efectivo como «No recibida (corrección)» en lugar de «Anulada») y D-10 (eventos E59–E62 para todas las órdenes).
- **Pendientes de aprobación:** D-1 a D-6 (decisiones del Tech Lead sobre la UX §13) y el texto corregido de **RN-32** (§2.6).

ADR listo para aprobación del dueño.
