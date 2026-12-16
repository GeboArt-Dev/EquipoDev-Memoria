---
tags: [smart-logic-solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: pago-aplicado-en-devolucion-y-reasignacion
issue: 287
estado: APROBADO
fecha: 2026-12-15
fecha_aprobacion: 2026-12-15
autor: architect
migracion: 062
version_objetivo: 2.32.0 (feat, sube la menor; la fija el CI)
---

# ADR 020 - Pago aplicado en devolución y reasignación (issue #287)

**Estado: APROBADO por el dueño (15/12/2026), con los cambios de la sección 0.** Las decisiones D-1 a D-7 de la sección 0 son vinculantes y sustituyen a las de la versión propuesta.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Pago aplicado en devolucion y reasignacion|Spec - Pago aplicado en devolucion y reasignacion]] (APROBADA 15/12/2026, §8 vinculante) · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 018 - Devolucion reasignacion almacen|ADR 018]] (almacén, candado por orden, regla 40 de bloqueos) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]] (`CAJA_PAGO_METODO`, `fn_Caja_Pago_Metodo`) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Notas de implementacion backend|ADR 019 - Notas de implementación backend]] (migración 058, eventos E61–E64)

**Diagnóstico.** [Seguro] Todo lo que cuenta dinero (recepción, cierre, «No recibida», «Mi dinero», liquidación) encuentra la transferencia por `CAJA_TRANSFERENCIA.ASIGNACION_ID` y la orden por `DELIVERY_ASIGNACION`, y «Recibir en almacén» borra la asignación. Por eso la solución **traslada la transferencia confirmada a una asignación viva**, con un evento inmutable que el trigger de transiciones exige como prueba: al **asignar** (asignación `ASIGNADA` del mensajero nuevo) y, tras la aprobación del dueño, también al **devolver al comercio** (asignación de servicio `E. CLIENTE` del mensajero de la última devolución). Desde ahí la orden devuelta al comercio recorre el flujo normal: «Recibir dinero» de ese mensajero (solo transferencia), cierre del día de esa recepción y liquidación como una orden entregada, con su envío y su cargo.

Taxonomía: `[Seguro]` verificado en el código o en ADR aprobados · `[Probable]` deducción de alta confianza · `[Especulando]` hipótesis no contrastada.

**Pre-flight de memoria.** [Seguro] `Aprendizajes/Hipotesis-Validadas.md` no tiene hipótesis invalidadas sobre triggers, transferencias, recepción ni liquidación: no se descarta ninguna alternativa por memoria. Restricciones heredadas que condicionan el diseño: ADR 015 Enmienda 1 (una transferencia no se anula), ADR 019 (`CAJA_PAGO_METODO` inmutable, regla única de montos §2.7) y ADR 018 (candado `SLS_ORDEN_<nf>` en todos los escritores de la orden, sin traspasos entre mensajeros).

**Código leído.** [Seguro] Migraciones 034 (`fn_Cierre_Caja_Ordenes`), 043 (`sp_Caja_Recepcion_Validar_Interno`, `sp_Caja_Recepcion_Registrar`), 044, 048, 049 (`fn_Factura_Bloqueos_Asignacion`), 051 (`fn_Caja_Recepcion_Ordenes`), 053, 055, 057 y 058 del worktree `hotfix-confirmar-transferencia` (rama `fix/277`, v2.31.1, migraciones hasta la 061), más `Factura_AsignacionController`, `ReglaNegocioException` y las reglas del bot. [Probable] Estos objetos son iguales en `origin/development` v2.31.3 (las 059–061 no los redefinen). **En esta revisión tampoco pude ejecutar `git show origin/development`** (sesión sin terminal): `backend-dev` lo confirma en B-0 antes de copiar cuerpos.

---

## 0. Cambios del dueño al aprobar (15/12/2026)

| ID | Propuesta original | Decisión del dueño (vinculante) | Efecto en este ADR |
|---|---|---|---|
| **D-1** | Hoja «Entregar» nueva con una sola opción «Cobré RD$ X en efectivo» y código `METODO_SOLO_EFECTIVO` | **«Como ya está hoy».** La hoja «Entregar» de hoy (ADR 019 §2.8) se mantiene, calculada sobre lo que falta por cobrar (TOTAL − PAGO − pago aplicado). Por P-2 la diferencia se cobra en efectivo | Se elimina `METODO_SOLO_EFECTIVO` y la hoja nueva. `sp_Mensajero_Entregar` reutiliza la rama de hoy «ya hay una transferencia: manda su monto» (058:508-514) para cualquier respuesta: registra `M` = pago aplicado + diferencia en efectivo (§5.3.5, §6.4) |
| **D-2** | La orden devuelta al comercio aporta solo el pago aplicado, sin envío ni cargo, por un bloque nuevo de la liquidación | **Al revés.** La orden entra en la liquidación **como una orden normal**, con su envío y su cargo, como si se hubiera entregado. Lo recolectado es el pago del cliente que recibió SLS; el resto se calcula igual. SLS devuelve el paquete físico al comercio | Se eliminan `fn_Liquidacion_Pagos_Devolucion` y `PAGOS_DEVOLUCION`. La orden llega a la liquidación por su asignación de servicio `RECIBIDA`. Solo en el pago parcial se resta lo no cobrado (`NO_COBRADO_DEVOLUCION`, §6.6) |
| **D-3** | El pago no entra en ningún cierre | **Al revés.** El pago entra en la recepción de caja y en el cierre **del mensajero que hizo el servicio** (el de la última asignación o devolución), **como transferencia, nunca como efectivo adeudado** | Al devolver al comercio se crea la asignación de servicio `E. CLIENTE` de ese mensajero y se le traslada la transferencia. Entra en su «Recibir dinero» desde ese momento y en el cierre del día en que la caja registra esa recepción (§2.5, §6.1, §6.2) |
| **D-4** | «No recibida» de un pago aplicado en el almacén o devuelto al comercio sigue bloqueada (51415) | Se le explicará aparte. **Se deja tal como está, como comportamiento de hoy** | En el almacén: 51415, sin cambios. Devuelto al comercio: la transferencia ya cuelga de una asignación viva, así que para conservar el bloqueo de hoy el trigger rechaza C→N con 51435 (§5.3.1). No se toca `sp_Caja_Transferencia_No_Recibida` |
| **D-5** | Asignar comprueba el permiso en el servidor | **Aprobada** | Sin cambios (§7.1) |
| **D-6** | Quitar con pago aplicado: el pago sigue a la orden; las C huérfanas antiguas no se tocan | **Aprobada** | Sin cambios |
| **D-7** | HU-9 condicionada a la prueba B-9 | **«El bot no valida el saldo del cliente. Eso es asunto del mensajero.»** HU-9 queda **fuera** | No se toca el bot; se eliminan B-9 y su prueba (§6.8) |

**Consecuencias en la spec** (las anota `product-owner`, no cambian el alcance aprobado salvo en estos puntos): RN-5 y HU-2 quedan matizadas por D-3 para la orden devuelta al comercio (el mensajero del servicio sí recibe el pago aplicado como transferencia, sin deber efectivo); HU-5 E2 y E4 quedan resueltas por P-2 y D-1; HU-9 sale de esta entrega.

---

## 1. Contexto

### 1.1 Historias cubiertas

| Historia | Cómo la cubre este ADR |
|---|---|
| HU-1 Recibir en almacén conservando el pago (Must) | `sp_Devolucion_Recibir_Almacen` deja de bloquear la C; evento `C` + E65 (§5.3.2) |
| HU-2 El mensajero de la devolución no debe (Must) | [Seguro] su asignación se borra al recibir en almacén: no aparece en su recepción ni en «Mi dinero» mientras la orden está en el almacén o reasignada. **Matiz D-3:** si la orden termina devuelta al comercio, ese mensajero recibe el pago como transferencia (nunca efectivo) |
| HU-3 Reasignar con el pago aplicado (Must) | `sp_Caja_Pago_Aplicado_Trasladar_Interno` desde Asignar individual y masiva; evento `T` + E66; columnas nuevas en `sp_Mensajero_Facturas` y lectura `sp_Orden_Pago_Aplicado_Lista` |
| HU-4 Entregar con el pago aplicado (Must) | `sp_Mensajero_Entregar` (062): sin pregunta si cubre todo; método `T` con la transferencia aplicada; recepción, cierre y liquidación por el camino de hoy |
| HU-5 Pago parcial (Must) | D-1: hoja «Entregar» de hoy sobre lo que falta; cualquier respuesta registra `M` = pago aplicado + diferencia en efectivo (P-2) |
| HU-6 Transferencia por confirmar al devolver (Must) | Bloqueo de hoy con código y mensaje nuevos (`DEV_TRANSFERENCIA_POR_CONFIRMAR`) |
| HU-7 Varias devoluciones (Must) | Una sola fila en `CAJA_TRANSFERENCIA` que se traslada cada vez; historial en `CAJA_PAGO_APLICADO_EVENTO` |
| HU-8 Accesos indebidos (Must) | Trigger que solo deja trasladar con evento válido; permiso de asignar en el servidor (D-5); ninguna ruta del mensajero toca el pago |
| HU-9 Bot (Should) | **Fuera de esta entrega (D-7).** No se toca el bot |
| HU-10 Visibilidad en Caja (Must) | Columnas nuevas en `fn_Caja_Pago_Metodo` → origen «Pago aplicado de una devolución» (o «… de una orden devuelta al comercio») en Recibir dinero y Verificar con el banco; filtro en la Consulta |
| HU-11 Novedades (Must) | §10 |
| P-5 / D-2 / D-3 Devolver al comercio | `sp_Devolucion_Devolver_Comercio` crea la asignación de servicio, traslada la C (evento `D`, E68); recepción del mensajero del servicio, cierre y liquidación por el flujo normal (§6.1, §6.2, §6.6) |
| P-6 K-FD19101057 | [Seguro] Resuelto por HU-1 sin script: transferencia C, asignación ASIGNADA, devolución PENDIENTE ALMACEN → «Recibir en almacén» funciona tras la 062 |

### 1.2 Hechos verificados que condicionan el diseño

| # | Hecho | Fuente | Certeza |
|---|---|---|---|
| F1 | `CAJA_TRANSFERENCIA` cuelga de `ASIGNACION_ID` y guarda `DELIVERY_ID`; índice único `UX_CAJA_TRANSFERENCIA_ACTIVA (ASIGNACION_ID) WHERE ESTADO IN ('P','C')` | 043:40-91 | [Seguro] |
| F2 | `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` permite solo P→C, P→N, C→N y prohíbe cambiar `ASIGNACION_ID`, `DELIVERY_ID` y el resto (51188) | 044:50-67 | [Seguro] |
| F3 | Recepción (`fn_Caja_Recepcion_Ordenes.TR_CONFIRMADA`), cierre (cobros `T` de `CAJA_MOVIMIENTO`), «No recibida» y `fn_Caja_Pago_Metodo` leen la transferencia por `ASIGNACION_ID` | 043, 044, 051, 058 | [Seguro] |
| F4 | `sp_Caja_Transferencia_No_Recibida` rechaza con 51415 si la asignación no existe y la orden no está recibida | 044:233-240 | [Seguro] |
| F5 | `sp_Devolucion_Recibir_Almacen` bloquea P y C con `DEV_ORDEN_NO_COINCIDE`, borra la asignación y deja `FACTURA_DELIVERY.DELIVERY_ID = NULL` | 048:306-324 | [Seguro] |
| F6 | `sp_Devolucion_Recibibles_Mensajero` marca `RECIBIBLE = 0` con P o C | 053:29-38 | [Seguro] |
| F7 | Asignar individual exige que no exista asignación; la masiva toma PENDIENTE y EN ALMACEN | 048:558-634, 827-837 | [Seguro] |
| F8 | `sp_Mensajero_Entregar` (058): con una transferencia activa en la asignación y método T o M no crea otra y registra T o M con su monto (`TRANSF = min(monto, saldo)`, efectivo = resto); con método E registra E por todo el saldo | 058:494-524 | [Seguro] |
| F9 | La entrega desde el panel no registra método; `fn_Caja_Pago_Metodo` deriva T o M de la transferencia activa | 048:1137, 058:247-254 | [Seguro] |
| F10 | La liquidación (`_Resumida`, `_Insertar` 057; `_Resumida_Lista`, `_Lista_Imprimir` 055) solo toma `DA.ESTADO = 'RECIBIDA'` (o `E. TERMINAL` en nacionales) y suma `FD.TOTAL − FD.PAGO`; Anular libera `NLIQUIDACION` | 055:559-720, 057:228-641 | [Seguro] |
| F11 | Las acciones de asignar solo tienen `[ValidarSesion]` | ADR 018 C8 | [Seguro] |
| F12 | `fn_Caja_Recepcion_Ordenes` solo toma `RTRIM(DA.ESTADO) = 'E. CLIENTE'`, sin devolución `PENDIENTE ALMACEN`, por mensajero y rango de `DA.FECHA`; `PENDIENTE = TOTAL − PAGO` | 051:15-76 | [Seguro] |
| F13 | `sp_Caja_Recepcion_Validar_Interno` exige `TR_CONFIRMADA ≤ PENDIENTE` (51419) y efectivo = `PENDIENTE − TR_CONFIRMADA`; `sp_Caja_Recepcion_Registrar` pone `FACTURA_DELIVERY.ESTADO_TEXTO = 'RECIBIDA'`, `FACTURA_API.ESTADO = 4` y `DA.ESTADO = 'RECIBIDA'` | 043:1011-1047, 1210-1225 | [Seguro] |
| F14 | El cierre se construye con `CAJA_RECEPCION_ORDEN` y sus movimientos (`fn_Cierre_Caja_Ordenes`), incluido `MONTO_DELIVERY` (pago del mensajero) | 034:352-391 | [Seguro] |
| F15 | `fn_Factura_Bloqueos_Asignacion` regla 40 `ORDEN_DEVUELTA_COMERCIO` impide Quitar y Asignar mientras `FACTURA_DELIVERY.ESTADO_TEXTO = 'DEVUELTA AL COMERCIO'` | 049:40-49 | [Seguro] |
| F16 | `CK_CAJA_PAGO_METODO_MONTOS` exige `EFECTIVO + TRANSFERENCIA = SALDO` y `SALDO > 0` | 058:69-71 | [Seguro] |
| F17 | `DELIVERY_ASIGNACION` no tiene triggers | grep de `mssql_database` | [Seguro] |
| F18 | Errores libres 51432–51439 en el rango de `ReglaNegocioException` (51400–51449); eventos libres E65–E68 | `ConteoCiegoTests.cs:104-105`, 058 | [Seguro] en el worktree; [Probable] en development |

---

## 2. Decisión

### 2.1 Resumen
1. **La transferencia confirmada no se copia ni cambia de estado: se traslada.** `ASIGNACION_ID` y `DELIVERY_ID` pasan a una asignación viva. Es la misma fila, con el mismo monto, comprobante, `CONFIRMADA_EN` y `CONFIRMADA_POR_ID` (RN-1, RN-10). El estado sigue `C` (RN-11).
2. **Tabla nueva inmutable `CAJA_PAGO_APLICADO_EVENTO`**: conservado (C), trasladado al asignar (T), aplicado al entregar (E) y devuelto al comercio (D). Es la auditoría (RN-14), el marcador de «pago aplicado» y la prueba que exige el trigger.
3. **Trigger de transiciones redefinido**: además de P→C, P→N y C→N, permite C→C cambiando solo `ASIGNACION_ID` y `DELIVERY_ID` si el último evento es `T` (asignación nueva `ASIGNADA`) o `D` (asignación de servicio `E. CLIENTE` de una orden `DEVUELTA AL COMERCIO`). Y rechaza C→N si el último evento es `D` (D-4).
4. **Recibir en almacén** conserva la C (evento `C`) y sigue bloqueando la P con un mensaje nuevo (HU-6).
5. **Entregar** (D-1): con pago aplicado, lo que falta = saldo − pago aplicado. Si es 0, no pregunta y registra `T`. Si es mayor que 0, la hoja de hoy pregunta sobre esa diferencia y cualquier respuesta registra `M` (efectivo = diferencia, transferencia = pago aplicado), sin crear otra transferencia (P-2).
6. **Devolver al comercio** (D-2, D-3): no se bloquea. Crea una **asignación de servicio** `E. CLIENTE` del mensajero de la devolución, le traslada la C (evento `D`) y deja la orden en `DEVUELTA AL COMERCIO`. Desde ahí la orden entra en «Recibir dinero» de ese mensajero (efectivo 0, transferencia = pago aplicado), en el cierre del día de esa recepción y en la liquidación como una orden entregada.
7. **Pago parcial devuelto al comercio**: lo recolectado es solo el pago aplicado. `fn_Pago_Aplicado_Servicio` da el monto cobrable y lo no cobrado; la recepción, el método derivado y la liquidación lo usan.
8. **Lecturas**: `fn_Orden_Pago_Aplicado` (fuente única por orden), columnas nuevas al final de `fn_Caja_Pago_Metodo`, `sp_Mensajero_Facturas` y `sp_Mensajero_Entregas`, y `sp_Orden_Pago_Aplicado_Lista` para la Consulta y la Asignación.

### 2.2 Ciclo de vida del pago aplicado

```mermaid
stateDiagram-v2
    [*] --> EnCalle: transferencia C en la asignación de Pedro (ASIGNADA)
    EnCalle --> EnEspera: Recibir en almacén (evento C, E65). La asignación se borra
    EnEspera --> Trasladado: Asignar a Juan (evento T, E66)
    Trasladado --> EnEspera: Juan la devuelve y se recibe en almacén (evento C)
    Trasladado --> EnEspera: Quitar la asignación (sin evento; se traslada en la siguiente)
    Trasladado --> Aplicado: Juan entrega (evento E, E67; método T o M)
    Aplicado --> Recibido: Recibir dinero de Juan (cobro T)
    EnEspera --> Servicio: Devolver al comercio (evento D, E68). Asignación de servicio E. CLIENTE de quien hizo la última devolución
    Servicio --> Recibido: Recibir dinero de ese mensajero (cobro T, efectivo 0)
    Recibido --> [*]: cierre del día de la recepción y liquidación como una orden entregada (envío y cargo incluidos)
```

### 2.3 Secuencia A: recibir, reasignar, entregar y recibir el dinero

```mermaid
sequenceDiagram
    autonumber
    participant A as Almacén
    participant R as sp_Devolucion_Recibir_Almacen (062)
    participant AS as Asignar individual / masiva (062)
    participant TR as sp_Caja_Pago_Aplicado_Trasladar_Interno
    participant TG as TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION (062)
    participant M as sp_Mensajero_Entregar (062)
    participant C as Recepción, cierre y liquidación
    A->>R: Recibir (devolución de Pedro)
    R->>R: candado SLS_ORDEN · P → DEV_TRANSFERENCIA_POR_CONFIRMAR · C → se conserva
    R->>R: DELETE asignación de Pedro (como hoy) · INSERT evento C · E65
    A->>AS: Asignar a Juan
    AS->>AS: candado SLS_ORDEN · INSERT asignación ASIGNADA
    AS->>TR: @ASIGNACION_ID nueva
    TR->>TR: C en espera (UPDLOCK) · INSERT evento T
    TR->>TG: UPDATE ASIGNACION_ID, DELIVERY_ID
    TG-->>TR: válido (último evento T coincide) · si no, 51433
    Note over M: Juan pulsa ENTREGAR
    M->>M: falta = saldo − pago aplicado
    alt falta = 0
        M->>M: sin pregunta · método T · evento E · E61 + E67
    else falta > 0
        M->>M: hoja de hoy sobre lo que falta · cualquier respuesta → método M (efectivo = falta, transferencia = pago aplicado)
    end
    M->>C: la asignación E. CLIENTE tiene la C: la recepción exige solo la diferencia; cobro T a Juan; cierre y liquidación como hoy
```

### 2.4 Secuencia B: devolver al comercio (D-2, D-3)

```mermaid
sequenceDiagram
    autonumber
    participant A as Almacén
    participant DC as sp_Devolucion_Devolver_Comercio (062)
    participant TG as Trigger (062)
    participant RC as Recibir dinero de Pedro (fn_Caja_Recepcion_Ordenes 062 + sp_Caja_Recepcion_Registrar 062)
    participant CI as Cierre del día
    participant LQ as Liquidación (062)
    A->>DC: Devolver al comercio (devolución de Pedro, orden EN ALMACEN)
    DC->>DC: candado SLS_ORDEN · validaciones y UPDATE de hoy (devolución, FD DEVUELTA AL COMERCIO, FACTURA_API 5)
    DC->>DC: C en espera (UPDLOCK) · INSERT DELIVERY_ASIGNACION E. CLIENTE de Pedro, FECHA = hoy
    DC->>DC: INSERT evento D (anterior, servicio, saldo) · E68
    DC->>TG: UPDATE CAJA_TRANSFERENCIA → asignación de servicio
    TG-->>DC: válido (último evento D, asignación E. CLIENTE, orden DEVUELTA AL COMERCIO)
    Note over RC: la caja abre «Recibir dinero» de Pedro
    RC->>RC: la orden aparece: PENDIENTE = cobrable, TR_CONFIRMADA = pago aplicado, efectivo exigido 0
    RC->>RC: cobro T a Pedro · DA RECIBIDA · FD sigue DEVUELTA AL COMERCIO · FACTURA_API sigue 5
    RC->>CI: entra en el cierre del día de esa recepción como transferencia
    LQ->>LQ: la asignación RECIBIDA entra como orden normal: envío y cargo; recolectado = TOTAL − PAGO − no cobrado
```

### 2.5 Momento en que el pago de una orden devuelta al comercio entra en caja (D-3)
- [Seguro] «Devolver al comercio» solo es posible con la devolución `EN ALMACEN` (048:371), es decir, **la recepción del paquete en el almacén ya ocurrió siempre** y la asignación del mensajero ya se borró.
- Por eso el pago **no** puede entrar en la recepción en la que se recibió el paquete (053, «Recibir todas»): en ese momento aún no se sabe si la orden se reasignará (y el pago sería del mensajero que entregue, RN-3) o volverá al comercio.
- **Decisión:** el pago queda pendiente en «Recibir dinero» del mensajero del servicio **desde el momento de «Devolver al comercio»** (la asignación de servicio lleva la fecha de ese día) y **entra en el cierre del día en que la caja registra esa recepción**, como transferencia, con efectivo exigido 0. Es el mismo criterio que cualquier orden entregada (RN-5): sin recepción no hay cierre.
- Mensajero del servicio = `DELIVERY_DEVOLUCION.DELIVERY_ID` de la devolución que se devuelve al comercio (la última devolución, 048:370). [Seguro] Coincide con el `DELIVERY_ID` de la C en espera, porque «Recibir en almacén» solo conserva la C de la asignación de ese mensajero.

### 2.6 Reglas por momento (servidor; la pantalla las repite)

| Momento | Transferencia de la orden | Resultado |
|---|---|---|
| Recibir en almacén | Ninguna, N | Como hoy |
| Recibir en almacén | **P** | Bloqueo `DEV_TRANSFERENCIA_POR_CONFIRMAR` con el texto de HU-6 |
| Recibir en almacén | **C** | Se recibe; la C se conserva; evento `C`; mensaje con el monto |
| Asignar (individual o masiva) | C en espera (con eventos) | Traslado; evento `T`; «El pago aplicado de RD$ X pasa con la orden» |
| Asignar | C huérfana sin eventos (Quitar anterior a esta versión) | No se traslada (como hoy); la lista el script previo (D-6) |
| Asignar | Dos o más C en espera | 51434 `PAGO_APLICADO_DUPLICADO`; no se asigna |
| Entregar (mensajero) | Pago aplicado ≥ saldo | Sin pregunta; método `T`, efectivo 0 |
| Entregar | Pago aplicado < saldo, sin método | `METODO_REQUERIDO` con `POR_COBRAR` y `PAGO_APLICADO` (hoja de hoy) |
| Entregar | Pago aplicado < saldo, Efectivo, Transferencia o Mixto | Método `M`: efectivo = por cobrar; transferencia = pago aplicado; sin transferencia nueva (D-1, P-2) |
| Entregar desde el panel | Pago aplicado | Como hoy: sin método; `fn_Caja_Pago_Metodo` deriva T o M de la C |
| Devolver al comercio | Sin pago aplicado | Como hoy (048): sin asignación, sin cobro, sin liquidación |
| Devolver al comercio | C en espera | Asignación de servicio `E. CLIENTE` del mensajero de la devolución; traslado; evento `D`; E68 |
| «Recibir dinero» del mensajero del servicio | Asignación de servicio | Efectivo exigido 0; transferencia = cobrable; la orden queda `DEVUELTA AL COMERCIO` |
| «No recibida» (C→N) | En espera (almacén) | Como hoy: 51415 (D-4) |
| «No recibida» (C→N) | Devuelta al comercio (antes o después de la recepción) | Bloqueada como hoy: 51435 desde el trigger (D-4) |
| «No recibida» (C→N) | Trasladada (ASIGNADA) | Como hoy: permitido a administrador; Juan cobrará todo en efectivo |
| «No recibida» (C→N) | Entregada y recibida en caja | Como hoy: pasa a efectivo en la recepción de quien entregó (P-3); con cierre, Rehacer |
| Quitar | Asignación de servicio | Bloqueada por la regla 40 de hoy (`ORDEN_DEVUELTA_COMERCIO`, F15) |

---

## 3. Decisión de stack visual y UI

- [Seguro] Stack del `AGENTS.md`: **Bootstrap 5 + jQuery + Razor + DataTables + SweetAlert** donde ya se usa, `WA_Chips` y `Mensajero.css`. **No se autoriza ninguna librería nueva** (componentes, iconos ni gráficos); `frontend-dev` no instala paquetes.
- **Iconografía:** Font Awesome 6 ya cargado (`fa-receipt` para «Pago aplicado», `fa-store` para «Devuelta al comercio», `fa-warehouse` existente) siempre con texto visible.
- **Gráficos:** ninguno.
- **Layout shell:** sin cambios. Se reutilizan los modales de Almacén de devoluciones, la tarjeta y la **hoja «Entregar» de hoy** del portal (ADR 019 §2.8, sin opciones nuevas, D-1), la ventana «Recibir dinero» y la tabla de la liquidación.
- **Colores (RN-15):** chip «Pago aplicado» cian (`#0e7490` / `#ecfeff`, el de «Confirmada» del ADR 019 §7.4); chip «Devuelta al comercio» gris neutro existente; avisos con `alert-warning` existente. Sin rojo ni verde nuevos.
- No hay documento UX de esta feature: `frontend-dev` sigue §6; si el dueño lo pide, `ux-designer` lo revisa antes de F-1.

---

## 4. Alternativas evaluadas

| ID | Alternativa | Resultado |
|---|---|---|
| **A-1 (elegida)** | Trasladar la fila C a una asignación viva (al asignar: `ASIGNADA`; al devolver al comercio: asignación de servicio `E. CLIENTE`), con evento obligatorio y trigger que lo verifica | Recepción, cierre y liquidación siguen leyendo por asignación (F3); una sola fila por orden (RN-10); el índice único sigue valiendo. Para la devuelta al comercio, D-2 y D-3 piden justo el flujo de una orden entregada |
| A-2 | Trasladar al **entregar** | Descartada: mientras la orden está con Juan la C seguiría a nombre de Pedro (HU-2, HU-3) y la entrega desde el panel quedaría sin traslado |
| A-3 | **Copiar** la C en una fila nueva | Descartada: dos C de la misma orden (contra RN-10) y riesgo de doble conteo; retirar la antigua exigiría un estado nuevo (RN-11) o una «No recibida» falsa |
| A-4 | Ligar el pago a la **orden** sin tocar `ASIGNACION_ID` | Descartada: obliga a cambiar todas las consultas de recepción, cierre, Rehacer y «No recibida» (riesgo de regresión muy alto) |
| A-5 | `SESSION_CONTEXT` como permiso del trigger | Descartada: estado oculto y sin auditoría |
| A-6 | Trigger `AFTER INSERT` en `DELIVERY_ASIGNACION` | Descartada: tabla caliente con muchos escritores heredados |
| A-7 | Liquidar el pago como **anticipo** de la empresa | Descartada: el anticipo no es dinero recolectado y D-2 pide liquidarla como orden normal |
| A-8 | Bloque nuevo `PAGOS_DEVOLUCION` en la liquidación, sin envío ni cargo y sin cierre (propuesta original de D-2 y D-3) | **Descartada por el dueño** al aprobar (D-2 y D-3 al revés) |
| A-9 | Asignación de servicio creada directamente en `RECIBIDA` | Descartada: se saltaría «Recibir dinero» y el cierre, contra D-3 |
| A-10 | Meter el pago en la recepción en la que se recibió el paquete en el almacén (053) | Descartada: en ese momento no se sabe si la orden se reasignará; el pago sería de otro mensajero (RN-3) |
| A-11 | Registrar una fila en `CAJA_PAGO_METODO` para la asignación de servicio | Descartada: `CK_CAJA_PAGO_METODO_MONTOS` (F16) y `ORIGEN` solo admiten entrega o corrección; `fn_Caja_Pago_Metodo` ya deriva `T` de la C (F9) |
| A-12 | Que la recepción ponga la orden devuelta en `RECIBIDA` como cualquier otra | Descartada: borraría el estado `DEVUELTA AL COMERCIO` (RN-11), la API del comercio vería «entregada» y la regla 40 dejaría de proteger la orden (F15) |
| A-13 | Desbloquear Recibir también con la transferencia **P** | Descartada por P-1 |

---

## 5. Contratos

### 5.1 Modelo de datos (migración 062)

**`dbo.CAJA_PAGO_APLICADO_EVENTO`** (nueva; solo inserción)

| Columna | Tipo | Regla |
|---|---|---|
| `EVENTO_ID` | `INT IDENTITY` PK | orden cronológico |
| `TRANSFERENCIA_ID` | `INT NOT NULL` | `CAJA_TRANSFERENCIA.TRANSFERENCIA_ID` |
| `CODIGO_ID` | `INT NOT NULL` | `FACTURA_DELIVERY.CODIGO_ID` |
| `NFACTURA` | `NVARCHAR(40) NOT NULL` | |
| `EMPRESA_ID` | `INT NOT NULL` | |
| `TIPO` | `CHAR(1) NOT NULL` | `CK IN ('C','T','E','D')`: C conservado al recibir en almacén, T trasladado al asignar, E aplicado al entregar, D devuelto al comercio (trasladado a la asignación de servicio) |
| `DEVOLUCION_ID` | `INT NULL` | obligatorio en C y D |
| `ASIGNACION_ANTERIOR_ID`, `DELIVERY_ANTERIOR_ID` | `INT NULL` | obligatorios en C, T y D |
| `ASIGNACION_NUEVA_ID`, `DELIVERY_NUEVO_ID` | `INT NULL` | obligatorios en T, E y D (en E = la que entrega; en D = la asignación de servicio y su mensajero) |
| `METODO_ID` | `INT NULL` | obligatorio en E |
| `SALDO_ORDEN` | `DECIMAL(18,2) NULL` | obligatorio en D: `TOTAL − PAGO` al devolver (auditoría del pago parcial) |
| `MONTO` | `DECIMAL(18,2) NOT NULL` | `> 0`; el de la transferencia |
| `REGISTRADO_EN` | `DATETIME2(0) NOT NULL` | `dbo.fn_Cierre_Caja_Ahora()` (hora RD) |
| `REGISTRADO_POR_TIPO` | `CHAR(1) NOT NULL` | `CK IN ('U','D')` |
| `REGISTRADO_POR_ID` | `INT NULL` | |
| `REGISTRADO_POR_NOMBRE` | `NVARCHAR(100) NULL` | |

- CK de coherencia por `TIPO`.
- Índices: `IX_..._TR (TRANSFERENCIA_ID, EVENTO_ID)`, `IX_..._CODIGO (CODIGO_ID, EVENTO_ID)`, `UX_..._FINAL (TRANSFERENCIA_ID) WHERE TIPO IN ('E','D')` (se aplica o se devuelve una sola vez) y **`UX_..._SERVICIO (ASIGNACION_NUEVA_ID) WHERE TIPO = 'D'`** (identifica la asignación de servicio).
- Trigger `TR_CAJA_PAGO_APLICADO_EVENTO_INMUTABLE` `INSTEAD OF UPDATE, DELETE` → `THROW 51432`.
- **Pago aplicado** = fila de `CAJA_TRANSFERENCIA` en `C` con al menos un evento. **Asignación de servicio** = `DELIVERY_ASIGNACION` cuyo `CODIGO_ID` es `ASIGNACION_NUEVA_ID` de un evento `D`.

**`dbo.ENTREGA_LIQUIDACION`** (existente): columnas nuevas `NO_COBRADO_DEVOLUCION DECIMAL(18,2) NULL` y `CANT_DEVUELTAS_COMERCIO INT NULL` (patrón de `SERVICIOS_PREPAGADOS`, 055). NULL en las liquidaciones anteriores.

**`dbo.DELIVERY_ASIGNACION`** (existente): sin columnas nuevas. La asignación de servicio se inserta con las columnas de hoy (`FECHA`, `DELIVERY_ID`, `NFACTURA`, `TIPO='DELIVERY'`, `ESTADO='E. CLIENTE'`, `ESTADO_FECHA`, `USUARIO_ID`, `EMPRESA_ID`, `PAGO_DELIVERY=0`, patrón 048:594).

**`dbo.CAJA_TRANSFERENCIA`** y **`dbo.CAJA_PAGO_METODO`**: sin columnas nuevas.

### 5.2 Objetos de la migración 062 (lista final)

Archivos: `mssql_database/Migrations/062_pago_aplicado_devolucion.up.sql` y `.down.sql` (UTF-8 con BOM, CRLF, sin `USE`, batches con `GO`, `SET ANSI_NULLS ON` y `QUOTED_IDENTIFIER ON`, todo repetible). **Copia de seguridad antes del `up` en production** (gobernanza nivel 3: cambia un trigger de dinero, la recepción de caja y cinco procedimientos de liquidación). Cada redefinición parte del **último cuerpo vigente**, guardado en `Tests/Referencias/<objeto>.pre062.sql`.

| # | Objeto | Acción | Cuerpo base | Cambio |
|---|---|---|---|---|
| 0 | Compuerta | nuevo | — | `THROW 51442` si falta la 058 (`CAJA_PAGO_METODO`, `fn_Caja_Pago_Metodo`), la 053, la 057 (`@ENVIO_NACIONAL_NO_COBRADO`), la 051 o `sp_Orden_Bloquear_Interno` |
| 1 | `CAJA_PAGO_APLICADO_EVENTO` + índices + trigger 51432 | nuevo | — | §5.1 |
| 2 | `ENTREGA_LIQUIDACION.NO_COBRADO_DEVOLUCION`, `CANT_DEVUELTAS_COMERCIO` | nuevo | — | `IF COL_LENGTH ... IS NULL ALTER TABLE ... ADD` |
| 3 | `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` | redefinido | 044 | §5.3.1 |
| 4 | `fn_Orden_Pago_Aplicado(@CODIGO_ID)` | nuevo (TVF en línea) | — | §5.3.3 |
| 5 | `fn_Pago_Aplicado_Servicio(@ASIGNACION_ID)` | nuevo (TVF en línea) | — | §5.3.7 |
| 6 | `fn_Caja_Pago_Metodo` | redefinido | 058 | Para una asignación de servicio, `SALDO` = cobrable (de objeto 5); el resto de la regla §2.7 del ADR 019 no cambia. Columnas al final: `PAGO_APLICADO BIT`, `PAGO_APLICADO_MONTO`, `POR_COBRAR`, `DEVUELTA_COMERCIO BIT` |
| 7 | `sp_Caja_Pago_Aplicado_Trasladar_Interno` | nuevo | — | §5.3.4 |
| 8 | `sp_Devolucion_Recibir_Almacen` | redefinido | 048 | §5.3.2 |
| 9 | `sp_Devolucion_Recibibles_Mensajero` | redefinido | 053 | `RECIBIBLE = 0` solo con P; motivo = texto de HU-6; al final `PAGO_APLICADO` |
| 10 | `sp_Devolucion_Almacen_Listar` | redefinido | 048 | Vista R: al final `TR_ESTADO`, `TR_MONTO`. Vista A: al final `PAGO_APLICADO`, `POR_COBRAR`, `PAGO_CONFIRMADO_EN`, `MENSAJERO_SERVICIO` (quien recibirá el pago si se devuelve al comercio) |
| 11 | `sp_Factura_Funciones_Asignacion` | redefinido | 048 | FUNCION 1 DELIVERY: tras el `INSERT` llama a objeto 7 y añade el texto del traslado. Parámetro al final `@PAGO_APLICADO DECIMAL(18,2) = NULL OUTPUT`. FUNCION 2 y 3 sin cambios (la regla 40 ya bloquea Quitar en la asignación de servicio, F15) |
| 12 | `sp_Factura_Delivery_Envios_Asignacion_Masiva` | redefinido | 048 | Traslado por cada orden asignada con pago en espera (orden ascendente de factura); segundo conjunto `trasladados` tras el de omitidas |
| 13 | `sp_Mensajero_Facturas` | redefinido | 048 | Al final `PAGO_APLICADO`, `POR_COBRAR`. `COBRAR_CLIENTE` no cambia |
| 14 | `sp_Mensajero_Entregar` | redefinido | 058 | §5.3.5 (D-1) |
| 15 | `sp_Mensajero_Entregas` | redefinido | 058 | Al final `DEVUELTA_COMERCIO BIT` y `PAGO_APLICADO DECIMAL(18,2) NULL` (de objeto 6) para que «Mi dinero» rotule la orden; montos sin cambios de fórmula |
| 16 | `sp_Devolucion_Devolver_Comercio` | redefinido | 048 | §5.3.6 (D-2, D-3) |
| 17 | `fn_Caja_Recepcion_Ordenes` | redefinido | 051 | §5.3.8: `PENDIENTE` = cobrable para la asignación de servicio. Mismas columnas y mismo orden |
| 18 | `sp_Caja_Recepcion_Registrar` | redefinido | 043 | §5.3.8: para la asignación de servicio no cambia `FACTURA_DELIVERY.ESTADO_TEXTO`/`ESTADO_FECHA` ni `FACTURA_API.ESTADO`; todo lo demás igual |
| 19 | `sp_Entrega_Domicilio_Liquidacion_Resumida` | redefinido | 057 | §6.6 |
| 20 | `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` | redefinido | 055 | §6.6 |
| 21 | `sp_Entrega_Liquidacion_Insertar` | redefinido | 057 | §6.6 |
| 22 | `sp_Entrega_Liquidacion_Lista_Imprimir` | redefinido | 055 | §6.6 |
| 23 | `sp_Entrega_Liquidacion_Obtener` | redefinido | 057 | Columnas al final `NO_COBRADO_DEVOLUCION`, `CANT_DEVUELTAS_COMERCIO` |
| 24 | `sp_Orden_Pago_Aplicado_Lista(@CODIGO_IDS NVARCHAR(MAX))` | nuevo | — | `STRING_SPLIT` con `TOP (500)` y `TRY_CONVERT(INT)` > 0; `CROSS APPLY fn_Orden_Pago_Aplicado`; solo lectura |
| 25 | Poscondición | nuevo | — | `THROW 51442` si falta un objeto o la columna `DEVUELTA_COMERCIO` en `fn_Caja_Pago_Metodo` |
| 26 | `sp_Entrega_Domicilio_Liquidacion_Detallada` (010) | **condicional** | 010 o posterior | Solo si B-0 confirma que alguna pantalla lo usa: misma resta de lo no cobrado que objeto 20. Si no se usa, no se toca y se anota |

**SP de recepción y liquidación que obligan D-2 y D-3** (respuesta al dueño): recepción `fn_Caja_Recepcion_Ordenes` (17) y `sp_Caja_Recepcion_Registrar` (18); liquidación `_Resumida` (19), `_Resumida_Lista` (20), `_Insertar` (21), `_Lista_Imprimir` (22), `_Obtener` (23) y, si sigue en uso, `_Detallada` (26). [Seguro] Con pago aplicado total los cambios 17, 19–23 no alteran ninguna cifra (lo no cobrado es 0): solo entran en juego con el pago parcial y para rotular la orden.

**Lo que la 062 no toca (verificado):** `sp_Caja_Recepcion_Validar_Interno` y `sp_Caja_Recepcion_Consultar` (heredan `PENDIENTE` de la función), `fn_Caja_Transferencia_Confirmada`, `fn_Caja_Transferencia_Por_Confirmar`, `sp_Caja_Transferencia_Confirmar`, `sp_Caja_Transferencia_No_Recibida(_Interno)` (el bloqueo de D-4 va en el trigger), `sp_Cierre_Caja_*` y `fn_Cierre_Caja_*` (leen `CAJA_RECEPCION_ORDEN` y movimientos, F14), `sp_Mensajero_Entregadas_Caja`, `sp_Caja_Pago_Metodo_Lista` (usa `PM.*`), `sp_SLS_Factura_Delivery_Asignacion_Entregar`, `fn_Factura_Bloqueos_Asignacion`, `sp_Entrega_Liquidacion_Anular`, `fn_Liquidacion_Anticipo_Calcular`, `CAJA_PAGO_METODO` y sus triggers, `TR_CAJA_TRANSFERENCIA_INCIDENCIA`, y **todo el bot** (`fn_SLS_WA_PagoEstado` y SP de contexto, D-7).

### 5.3 Contratos de los objetos SQL

#### 5.3.1 `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` (062)
`AFTER UPDATE`. Una fila es válida si cumple **una** de tres ramas:
- **Transición (como 044):** `(D.ESTADO='P' AND I.ESTADO IN ('C','N')) OR (D.ESTADO='C' AND I.ESTADO='N')`, con todas las columnas inmutables iguales. **Excepción D-4:** si `D.ESTADO='C' AND I.ESTADO='N'` y el último evento de la transferencia es `D` → `THROW 51435`.
- **Traslado al asignar:** `D.ESTADO='C' AND I.ESTADO='C' AND I.ASIGNACION_ID <> D.ASIGNACION_ID`; demás columnas iguales; último evento (`MAX(EVENTO_ID)`) `TIPO='T'` con `ASIGNACION_ANTERIOR_ID = D.ASIGNACION_ID`, `ASIGNACION_NUEVA_ID = I.ASIGNACION_ID`, `DELIVERY_NUEVO_ID = I.DELIVERY_ID`; no existe la asignación anterior; la nueva es `DELIVERY`, `ASIGNADA`, misma `NFACTURA` y `EMPRESA_ID`; no hay `CAJA_RECEPCION_ORDEN` de la anterior.
- **Traslado al devolver al comercio:** igual que la anterior, pero el último evento es `TIPO='D'`, la asignación nueva está en `E. CLIENTE`, `FACTURA_DELIVERY.ESTADO_TEXTO = 'DEVUELTA AL COMERCIO'` y no hay `CAJA_RECEPCION_ORDEN` de ninguna de las dos.

Errores: traslado que no cumple → 51433 «El pago aplicado solo se traslada al asignar la orden o al devolverla al comercio.»; C→N con último evento D → 51435 «El pago de una orden devuelta al comercio no se marca No recibida.»; cualquier otra violación → 51188 (texto de hoy).

#### 5.3.2 `sp_Devolucion_Recibir_Almacen` (062)
Firma de hoy + `@PAGO_APLICADO DECIMAL(18,2) = NULL OUTPUT` al final.
1. Pasos de hoy hasta leer la asignación ASIGNADA de quien pidió (`UPDLOCK, HOLDLOCK`).
2. Transferencia activa de esa asignación con `UPDLOCK, HOLDLOCK`: `P` → `ROLLBACK`, `DEV_TRANSFERENCIA_POR_CONFIRMAR`, mensaje de HU-6; `C` → continúa.
3. `UPDATE`/`DELETE` de hoy (la C queda en espera).
4. Con C: evento `C` + **E65** (`CLAVE_IDEMP = 'pagoaplicado:<eventoId>:E65'`).
5. Evento `RECIBIDA_ALMACEN` de hoy. `COMMIT`.
6. Mensaje de hoy + « El pago aplicado de RD$ {monto} se conserva y pasará al mensajero que entregue la orden.»

Códigos: los de hoy + `DEV_TRANSFERENCIA_POR_CONFIRMAR`.

#### 5.3.3 `fn_Orden_Pago_Aplicado(@CODIGO_ID)`
Una fila como máximo: la `CAJA_TRANSFERENCIA` más reciente con `CODIGO_ID`, `ESTADO='C'` y al menos un evento.

| Columna | Significado |
|---|---|
| `CODIGO_ID`, `NFACTURA`, `EMPRESA_ID` | orden |
| `TRANSFERENCIA_ID`, `MONTO`, `CONFIRMADA_EN`, `CONFIRMADA_POR`, `CON_COMPROBANTE` | la transferencia original |
| `ASIGNACION_ID`, `DELIVERY_ID`, `MENSAJERO` | dónde está ahora (NULL en el almacén) |
| `UBICACION` | `ALMACEN`, `ASIGNADA`, `ENTREGADA` (E. CLIENTE sin recepción), `RECIBIDA` (con recepción), `COMERCIO` (último evento D) |
| `RECIBIDA_CAJA` | `BIT`: hay `CAJA_RECEPCION_ORDEN` de la asignación actual (sirve para COMERCIO) |
| `SALDO`, `POR_COBRAR` | `TOTAL − PAGO` (mínimo 0) y `SALDO − min(MONTO, SALDO)` |
| `ULTIMO_EVENTO`, `ULTIMO_EVENTO_EN` | Historial y Consulta |
| `LIQUIDACION_ID` | `FACTURA_DELIVERY.NLIQUIDACION` si ya está liquidada |

#### 5.3.4 `sp_Caja_Pago_Aplicado_Trasladar_Interno`
Sin cambios respecto a la propuesta: `@ASIGNACION_ID` (nueva), `@USUARIO_ID`, `@USUARIO_NOMBRE`, salidas `@R_TRANSFERENCIA_ID`, `@R_MONTO`. Exige transacción abierta (51189) y no toma `CAJA_RECEPCION|DELIVERY|id`. Candidatas `C` en espera con `UPDLOCK, HOLDLOCK`; 0 → nada; más de 1 → 51434. Evento `T`, `UPDATE` con `@@ROWCOUNT = 1` (si no, 51433) y **E66**.

#### 5.3.5 `sp_Mensajero_Entregar` (062, D-1 «como hoy»)
Misma firma que la 058. Cambios mínimos sobre el texto 058:
1. Tras leer la asignación y el saldo: `@AP_ID`, `@AP_MONTO` = la C de `@ASIG` cuyo último evento es `T` a esta asignación. `@APLICADO = min(@AP_MONTO, @SALDO)`; `@POR_COBRAR = @SALDO − @APLICADO`.
2. Rama ya `E. CLIENTE` (reintento): si el método registrado tiene `TRANSFERENCIA_ID = @AP_ID`, responde `YA_ENTREGADA` con `@RESULTADO = 1` sea cual sea `@METODO` (la forma de pago no se cambia desde la app, como hoy).
3. Con pago aplicado:
   - `@POR_COBRAR = 0` → no se exige método.
   - `@POR_COBRAR > 0` y `@METODO` NULL → `METODO_REQUERIDO` de hoy; el conjunto de resultados lleva además `POR_COBRAR` y `PAGO_APLICADO` para que la hoja de hoy muestre lo que falta.
   - `@MONTO_TRANSFERENCIA` no se usa ni se valida (como hoy cuando ya hay transferencia: «manda su monto», 058:510).
4. `UPDATE` de estado de hoy.
5. Registro del método: con pago aplicado **cualquier** `@METODO` (E, T, M o NULL con falta 0) entra en la rama de hoy «ya hay una transferencia» (058:508-514): `TRANSFERENCIA = @APLICADO`, `EFECTIVO = @POR_COBRAR`, `METODO = 'T'` si el efectivo es 0 y `'M'` si no; `TRANSFERENCIA_ID = @AP_ID`; no llama a `Informar`; sin incidencia. En el código el único cambio es que la condición `IF @METODO = 'E'` (058:501) pasa a `IF @METODO = 'E' AND @AP_ID IS NULL`.
6. Evento `E` + E61 (como hoy) + **E67** (`{transferenciaId, monto, metodoId, porCobrar}`).
7. Todos los conjuntos de resultados añaden al final `POR_COBRAR`, `PAGO_APLICADO`, `PAGO_APLICADO_ID`.
8. `CATCH`: lo de hoy; además 2601/2627 sobre `UX_CAJA_PAGO_APLICADO_EVENTO_FINAL` → reintento (paso 2).

Sin pago aplicado el comportamiento es **idéntico** a la 058 (regresión S-14).

#### 5.3.6 `sp_Devolucion_Devolver_Comercio` (062, D-2 y D-3)
Firma de hoy + `@PAGO_APLICADO DECIMAL(18,2) = NULL OUTPUT` y `@MENSAJERO_SERVICIO NVARCHAR(150) = NULL OUTPUT` al final.
1. Pasos de hoy hasta el `UPDATE` de `FACTURA_DELIVERY` (`DEVUELTA AL COMERCIO`) y `FACTURA_API` (5), sin cambios. `@DEL` = mensajero de la devolución.
2. Pago aplicado en espera de la orden (`CODIGO_ID`, `ESTADO='C'`, con eventos, sin asignación viva, último evento `C`) con `UPDLOCK, HOLDLOCK`. Ninguno → sigue como hoy. Más de uno → `ROLLBACK`, `@CODIGO='PAGO_APLICADO_DUPLICADO'`.
3. `INSERT DELIVERY_ASIGNACION` (`FECHA = @FECHA`, `DELIVERY_ID = @DEL`, `TIPO='DELIVERY'`, `ESTADO='E. CLIENTE'`, `ESTADO_FECHA = @FECHA`, `USUARIO_ID`, `EMPRESA_ID`, `PAGO_DELIVERY = 0`) con `OUTPUT inserted.CODIGO_ID`. `FACTURA_DELIVERY.DELIVERY_ID` sigue NULL como hoy ([Probable] la recepción usa `DA.DELIVERY_ID`, F12).
4. Evento `D` (`DEVOLUCION_ID`, anterior = asignación borrada y `@DEL`, nueva = asignación de servicio y `@DEL`, `SALDO_ORDEN`, `MONTO`).
5. `UPDATE CAJA_TRANSFERENCIA SET ASIGNACION_ID = <servicio>, DELIVERY_ID = @DEL WHERE TRANSFERENCIA_ID = @id AND ESTADO = 'C' AND ASIGNACION_ID = <anterior>`; `@@ROWCOUNT <> 1` → 51433.
6. **E68** (`{transferenciaId, monto, cobrable, devolucionId, persona, mensajeroServicio, asignacionServicio}`).
7. Evento `DEVUELTA_COMERCIO` de hoy. `COMMIT`.
8. Mensaje de hoy + « El pago del cliente de RD$ {cobrable} queda en SLS: entra en Recibir dinero de {mensajero} como transferencia (sin efectivo) y la orden se liquida a {comercio} como una entrega, con su envío.»

No toma el candado `CAJA_RECEPCION|DELIVERY|id`: una recepción de ese mensajero abierta en ese momento detecta la orden nueva con el control de lista y sello de hoy (51172) y pide volver a consultar.

#### 5.3.7 `fn_Pago_Aplicado_Servicio(@ASIGNACION_ID)` (nueva)
Una fila si `@ASIGNACION_ID` es una asignación de servicio (evento `D` con `ASIGNACION_NUEVA_ID = @ASIGNACION_ID`); vacía en cualquier otro caso.

| Columna | Regla |
|---|---|
| `TRANSFERENCIA_ID`, `DEVOLUCION_ID`, `MONTO` | del evento D y de la C |
| `SALDO` | `TOTAL − PAGO` vivo (mínimo 0) |
| `COBRABLE` | `min(MONTO, SALDO)` mientras la C esté en `C` (siempre, por 51435) |
| `NO_COBRADO` | `SALDO − COBRABLE` (0 con pago aplicado total) |

#### 5.3.8 Recepción (objetos 17 y 18)
- `fn_Caja_Recepcion_Ordenes`: `OUTER APPLY fn_Pago_Aplicado_Servicio(DA.CODIGO_ID) S`; `PENDIENTE = CASE WHEN S.TRANSFERENCIA_ID IS NOT NULL THEN S.COBRABLE ELSE (lo de hoy) END`. [Seguro] `TR_CONFIRMADA` sale de `fn_Caja_Transferencia_Confirmada`, que suma la C de la asignación; con `MONTO ≤ SALDO` (la confirmación no admite más que el pendiente) `TR_CONFIRMADA = COBRABLE` y la validación 51419 (`TR_CONFIRMADA > PENDIENTE`) no salta. **Efectivo exigido = 0.** Sello, «Recibir todas», fecha de cobro (la asignación es del mismo día) y el resto, sin cambios. [Probable] Si una C antigua tuviera `MONTO > SALDO`, `PENDIENTE` sería menor que `TR_CONFIRMADA` y saltaría 51419, como hoy con cualquier orden; el script B-1 lo comprueba.
- `sp_Caja_Recepcion_Registrar`: en el `UPDATE` de `FACTURA_DELIVERY`, `ESTADO_TEXTO` y `ESTADO_FECHA` quedan como estaban cuando la asignación es de servicio (`EXISTS` en `CAJA_PAGO_APLICADO_EVENTO` con `TIPO='D'` y `ASIGNACION_NUEVA_ID = R.ASIGNACION_ID`); el `UPDATE` de `FACTURA_API` excluye esas asignaciones. `EFECTIVO`, `TRANSFERENCIA`, `CONFIRMACION`, `DELIVERY_ASIGNACION.ESTADO = 'RECIBIDA'`, `CAJA_RECEPCION_ORDEN`, `CAJA_MOVIMIENTO` y auditoría: igual que hoy. `sp_Caja_Recepcion_Validar_Interno` y `#R_ORD` no cambian.

### 5.4 `down` de la 062
1. Compuerta `THROW 51443` si hay filas en `CAJA_PAGO_APLICADO_EVENTO` o alguna liquidación con `NO_COBRADO_DEVOLUCION` o `CANT_DEVUELTAS_COMERCIO` no NULL.
2. Restaura con `CREATE OR ALTER` los textos `pre062`, en este orden: `sp_Entrega_Liquidacion_Obtener`, `sp_Entrega_Liquidacion_Lista_Imprimir`, `sp_Entrega_Liquidacion_Insertar`, `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista`, `sp_Entrega_Domicilio_Liquidacion_Resumida`, (`_Detallada` si se tocó), `sp_Caja_Recepcion_Registrar`, `fn_Caja_Recepcion_Ordenes`, `sp_Devolucion_Devolver_Comercio`, `sp_Mensajero_Entregas`, `sp_Mensajero_Entregar`, `sp_Mensajero_Facturas`, `sp_Factura_Delivery_Envios_Asignacion_Masiva`, `sp_Factura_Funciones_Asignacion`, `sp_Devolucion_Almacen_Listar`, `sp_Devolucion_Recibibles_Mensajero`, `sp_Devolucion_Recibir_Almacen`, `fn_Caja_Pago_Metodo`, `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` (044).
3. `DROP` de `sp_Orden_Pago_Aplicado_Lista`, `sp_Caja_Pago_Aplicado_Trasladar_Interno`, `fn_Pago_Aplicado_Servicio`, `fn_Orden_Pago_Aplicado`, trigger, índices y tabla `CAJA_PAGO_APLICADO_EVENTO`.
4. `DROP COLUMN` de `ENTREGA_LIQUIDACION.NO_COBRADO_DEVOLUCION` y `CANT_DEVUELTAS_COMERCIO`.

### 5.5 Códigos de error y de resultado

| Nº / código | `ReglaNegocioException.CodigoDeNumero` | Texto |
|---|---|---|
| 51432 | `PAGO_APLICADO_INMUTABLE` | El historial del pago aplicado no se modifica ni se borra. |
| 51433 | `PAGO_APLICADO_TRASLADO_INVALIDO` | El pago aplicado solo se traslada al asignar la orden o al devolverla al comercio. |
| 51434 | `PAGO_APLICADO_DUPLICADO` | La orden {N.º} tiene más de un pago confirmado en espera. Revísala en Caja antes de asignarla. |
| 51435 | `PAGO_APLICADO_COMERCIO_NO_RECIBIDA` | El pago de una orden devuelta al comercio no se marca No recibida. |
| 51442 / 51443 | compuertas up / down | — |
| `DEV_TRANSFERENCIA_POR_CONFIRMAR` (`@CODIGO`) | — | texto de HU-6 |
| `PAGO_APLICADO_DUPLICADO` (`@CODIGO` en Asignar y en Devolver al comercio) | — | captura de 51434 o detección previa |

**Eliminado:** `METODO_SOLO_EFECTIVO` (D-1). `backend-dev` confirma con `git grep` en `origin/development` que 51432–51435, 51442–51443 y E65–E68 siguen libres.

### 5.6 Endpoints

Convenciones de hoy: `MensajeroController` `{ resultado, codigo, mensaje, data }`; `Almacen_DevolucionesController` `{ resultado, codigo, mensaje, data }` y 403 sin cuerpo; `Factura_AsignacionController` `{ success, message, codigo }`; `WhatsAppBotController` `{ success, codigo, message, data }`. Montos como número con 2 decimales.

**E1. `POST /Almacen_Devoluciones/Recibir`** (modificado, compatible; permiso de hoy `EsAdministrador()`)
```json
{
  "request": { "devolucionId": "int>0", "nota": "string? <=300", "fotos": "file[0..3]" },
  "response": {
    "type": "object", "required": ["resultado", "mensaje"],
    "properties": {
      "resultado": { "type": "boolean" },
      "codigo": { "enum": [null, "DEV_ESTADO_CAMBIO", "DEV_ORDEN_NO_COINCIDE", "DEV_NO_ENCONTRADA", "VALIDACION", "CONFLICTO", "FOTO_INVALIDA", "DEV_TRANSFERENCIA_POR_CONFIRMAR", "ERROR"] },
      "mensaje": { "type": "string" },
      "data": { "type": ["object", "null"], "properties": {
        "nFactura": { "type": "string" }, "estadoOrden": { "const": "EN ALMACEN" },
        "pagoAplicado": { "type": ["number", "null"], "minimum": 0.01 } } }
    }
  }
}
```

**E2. `GET /Almacen_Devoluciones/Listar`** (modificado, compatible): vista `R` añade `transferenciaEstado: "POR_CONFIRMAR"|"CONFIRMADA"|null` y `transferenciaMonto`; vista `A` añade `pagoAplicado`, `porCobrar`, `pagoConfirmadoEn` y `mensajeroServicio`.

**E2b. `POST /Almacen_Devoluciones/Devolver_Comercio`** (modificado, compatible)
```json
{
  "response": {
    "properties": {
      "codigo": { "enum": [null, "DEV_PERSONA_REQUERIDA", "VALIDACION", "DEV_NO_ENCONTRADA", "CONFLICTO", "DEV_ESTADO_CAMBIO", "PAGO_APLICADO_DUPLICADO", "ERROR"] },
      "data": { "type": ["object", "null"], "properties": {
        "pagoAplicado": { "type": ["number", "null"] },
        "mensajeroServicio": { "type": ["string", "null"] } } }
    }
  }
}
```

**E3. `POST /Factura_Asignacion/Factura_Funciones_Asignacion`** y **`.../Factura_Delivery_Envios_Asignacion_Masiva`** (modificados): **403** si la sesión no es personal interno con `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO` (D-5). Individual: añade `pagoAplicado: number|null`; `codigo` admite `PAGO_APLICADO_DUPLICADO`. Masiva: añade `trasladados: [ { "nFactura": "K-FD19101057", "pagoAplicado": 1000.00 } ]` y `omitidas.pagoAplicado`. `CD_Factura_Asignacion` lee los traslados como segundo conjunto (`QueryMultiple`) solo tras el de omitidas.

**E4. `GET /Mensajero/Facturas`** (modificado, compatible): cada elemento añade `PAGO_APLICADO: number|null` y `POR_COBRAR: number`. La hoja «Entregar» de hoy se abre si `POR_COBRAR > 0` (antes, `COBRAR_CLIENTE > 0`) y pregunta sobre `POR_COBRAR`.

**E5. `POST /Mensajero/Entregar`** (modificado; contrato del ADR 019 E1 más):
```json
{
  "codigoAñade": [],
  "dataAñade": {
    "porCobrar": { "type": "number", "minimum": 0 },
    "pagoAplicado": { "type": ["number", "null"] },
    "pagoAplicadoId": { "type": ["integer", "null"] }
  }
}
```
Con `METODO_REQUERIDO`, `data` trae `porCobrar` y `pagoAplicado` para la hoja de hoy. `ReglasMetodoPago` en C# solo valida formato.

**E5b. `GET /Mensajero/Entregas`** («Mi dinero», modificado, compatible): cada fila añade `DEVUELTA_COMERCIO: bool` y `PAGO_APLICADO: number|null`.

**E6. `GET /WhatsAppBot/Pagos_Aplicados?codigoIds=1,2,3`** (nuevo; `AccionPanelBot.PagoMetodos`, personal interno)
```json
{
  "response200": {
    "success": true,
    "data": [ { "CodigoId": 0, "NFactura": "", "TransferenciaId": 0, "Monto": 0, "ConfirmadaEn": "", "ConfirmadaPor": "",
                "Ubicacion": "ALMACEN|ASIGNADA|ENTREGADA|RECIBIDA|COMERCIO", "RecibidaCaja": false, "Mensajero": null, "Saldo": 0, "PorCobrar": 0,
                "UltimoEvento": "C|T|E|D", "UltimoEventoEn": "", "LiquidacionId": null } ]
  },
  "errores": ["VALIDACION (lista vacía, más de 500 ids o no numéricos)", "403"]
}
```

**E7. `GET /WhatsAppBot/Pago_Metodos`, `POST /Cierre_Caja/Caja_Recepcion_Consultar`, `.../Cierre_Caja_Transferencias_Verificar`** (modificados, compatibles): cada pago añade `pagoAplicado: bool` y `devueltaComercio: bool`; `origen` = «Pago aplicado de una devolución» o «Pago aplicado de una orden devuelta al comercio» (`ReglasMetodoPago.TextoOrigen` con dos parámetros nuevos). Fecha mostrada: `CONFIRMADA_EN` original.

**E8. Liquidación** (`Entrega_LiquidacionController`, acciones de hoy; modificadas, compatibles): el resumen añade `NO_COBRADO_DEVOLUCION` y `CANT_DEVUELTAS_COMERCIO`; el detalle añade a cada fila `DEVUELTA_COMERCIO: bool` y `NO_COBRADO: number` (la fila `TOTAL` ya viene neta de lo no cobrado; `CONCEPTO` y `TIPO` sin valores nuevos); guardar acepta `noCobradoDevolucion: number|null` (51101 si cambió).

Error de red o 500: mensaje genérico de `TraductorErroresSql`, como hoy.

---

## 6. Impacto por área

### 6.1 Recepción («Recibir dinero»)
- **Orden entregada con pago aplicado:** [Seguro] sin cambios de lógica: tras el traslado la C cuelga de la asignación de Juan, `TR_CONFIRMADA` la descuenta (efectivo = diferencia), cobro `T` a Juan. Pedro no tiene asignación de esa orden (HU-2).
- **Orden devuelta al comercio (D-3):** desde «Devolver al comercio», la orden aparece en «Recibir dinero» del mensajero de la última devolución con efectivo exigido 0 y transferencia confirmada = pago del cliente. Al registrar la recepción: cobro `T` a su nombre, asignación `RECIBIDA`, orden sigue `DEVUELTA AL COMERCIO`. La celda de origen dice «Pago aplicado de una orden devuelta al comercio».
- «Recibir todas» (053): la devolución con C pasa a ser recibible; con P muestra el texto de HU-6.

### 6.2 Cierre de caja
[Seguro] Sin cambios de SP: el cierre se arma con `CAJA_RECEPCION_ORDEN` y movimientos (F14). El cobro `T` entra en el cierre del día de la recepción, una sola vez. Antes de la recepción no entra en ningún cierre (HU-2 E2, RN-5). Para la orden devuelta al comercio, el cierre incluye además `MONTO_DELIVERY` (pago del servicio al mensajero) como en cualquier orden recibida: ver pendiente P-A en §12.

### 6.3 «Mi dinero» e Historial del mensajero
[Seguro] `sp_Mensajero_Entregas` usa `fn_Caja_Pago_Metodo.COBRO_*`: con el método `T`/`M` (entrega) o derivado (servicio) da Transferencia = pago aplicado y Efectivo = diferencia (0 en la devuelta al comercio, porque `SALDO` = cobrable). La fila de la devuelta al comercio se rotula «Devuelta al comercio · pago del cliente» (`DEVUELTA_COMERCIO`). La tarjeta «Por entregar» muestra «Pago aplicado (transferencia) RD$ A» y «Pendiente RD$ X», sin botones para cambiarlo.

### 6.4 Hoja «Entregar» (D-1, «como hoy»)
| Pago aplicado | Hoja «Entregar» | Método registrado |
|---|---|---|
| Cubre el saldo | No se abre (como una orden sin saldo); aviso «Pagada con el pago aplicado de RD$ A» | `T`, transferencia = saldo |
| Parcial | **La hoja de hoy**, con sus mismas opciones, sobre lo que falta por cobrar (RD$ X); encima, la línea del pago aplicado que ya muestra la tarjeta y el texto «La diferencia se cobra en efectivo: la orden ya tiene su transferencia» | `M`, efectivo = X, transferencia = A, responda lo que responda (P-2; misma rama que hoy cuando la orden ya tiene una transferencia, F8) |
| Ninguno | Como hoy (ADR 019) | Como hoy |

No hay hoja nueva, opción nueva ni código de error nuevo. [Probable] Hoy la hoja no avisa de que una transferencia ya existente manda sobre la respuesta; la línea de texto es el único añadido visual.

### 6.5 «No recibida» posterior
- Entregada: sin cambios (P-3).
- En el almacén: 51415 (D-4, como hoy).
- Devuelta al comercio: 51435 desde el trigger (D-4, como hoy), antes y después de la recepción.

### 6.6 Liquidación de la empresa (D-2)
- **Orden entregada con pago aplicado:** [Seguro] sin cambios; su asignación llega a `RECIBIDA` y entra con `TOTAL − PAGO`.
- **Orden devuelta al comercio con pago aplicado:** entra **como una orden normal** cuando su asignación de servicio está `RECIBIDA` (tras «Recibir dinero»): cuenta como paquete, su envío entra en `ENVIO_DOMICILIO` (cargo) si la empresa lo descuenta, y lo recolectado es el pago del cliente.
  - **Pago total** (`MONTO = TOTAL − PAGO`): [Seguro] ninguna fórmula cambia; `NO_COBRADO = 0`.
  - **Pago parcial:** lo recolectado de esa orden es `COBRABLE`, no `TOTAL − PAGO`. Cambios mínimos, todos con `OUTER APPLY fn_Pago_Aplicado_Servicio(DA.CODIGO_ID) S`:
    - `_Resumida`: `@Dev_No_Cobrado = SUM(ISNULL(S.NO_COBRADO, 0))`, `@Dev_Cant = COUNT(S.TRANSFERENCIA_ID)`; `TOTAL_RECOLECTADO = @Del_Total − @Del_Pago − @Dev_No_Cobrado`; `TOTAL_ENTREGAR` sale de ese recolectado; columnas al final `NO_COBRADO_DEVOLUCION`, `CANT_DEVUELTAS_COMERCIO`. `TOTAL`, `PAGO`, `ENVIO`, `CantidadPaquetes` no cambian.
    - `_Insertar`: el mismo cálculo con `CP_LIQUIDACION`; parámetro al final `@NO_COBRADO_DEVOLUCION DECIMAL(18,2) = NULL` comparado (51101); la aplicación anterior (sin parámetros de anticipo) se rechaza con 51105 si `@Dev_No_Cobrado > 0` (patrón de `@Prep_Total`); guarda las dos columnas. El anticipo usa `@Real_Total_Recolectado` ya neto, sin otra fórmula.
    - `_Resumida_Lista` y `_Lista_Imprimir`: fila `TOTAL = FD.TOTAL − FD.PAGO − ISNULL(S.NO_COBRADO, 0)`; al final `DEVUELTA_COMERCIO` y `NO_COBRADO`. Reserva por `CP_LIQUIDACION` sin cambios (la orden ya está `RECIBIDA`).
    - `_Obtener`: columnas guardadas al final.
  - `_Anular`: sin cambios (libera `NLIQUIDACION`).
  - C#: `PresentacionLiquidacion` muestra «Órdenes devueltas al comercio (N)» y, si hay, «No cobrado al cliente RD$ X». [Probable] `CalculoAnticipo` recibe `TOTAL_RECOLECTADO` del servidor y no necesita cambios; `backend-dev` lo confirma en B-0 junto con que ningún JS recalcula `TOTAL − PAGO` del detalle.
- La orden liquidada queda bloqueada para edición por la regla de la 054 (`NLIQUIDACION`).

### 6.7 Devolver al comercio
No se bloquea. El modal muestra antes de confirmar «Esta orden tiene un pago del cliente de RD$ X. SLS se queda con el pago: entrará en Recibir dinero de {mensajero} como transferencia y la orden se liquidará a {comercio} como una entrega, con su envío.» El estado de la orden, de la devolución y de `FACTURA_API` es el de hoy (RN-11) y se mantiene después de la recepción.

### 6.8 Bot de WhatsApp (HU-9, D-7)
**Fuera de esta entrega.** El bot no valida el saldo del cliente; es asunto del mensajero. No se toca ningún SP ni texto del bot y no hay prueba B-9. [Seguro] `fn_SLS_WA_PagoEstado` y `fn_Caja_Transferencia_Por_Confirmar` no se redefinen.

### 6.9 Consulta de entregas, Asignación e Historial
- Consulta (`Home_A_F_D_Consulta.js`): carga por lotes de E6; chip «Pago aplicado RD$ A», «Por cobrar RD$ X» y, si aplica, «Devuelta al comercio»; filtro «Con pago aplicado de devolución» (HU-10 E2).
- Asignación (`Home_A_F_D_Asignacion.js`): mismas cifras; el aviso tras asignar usa el `message` del servidor.
- Historial (`WA_Traza.js`): E65 «Pago aplicado conservado al recibir en almacén», E66 «Pago aplicado trasladado a {mensajero}», E67 «Pago aplicado al entregar ({mensajero})», E68 «Orden devuelta al comercio: el pago del cliente pasa a Recibir dinero de {mensajero}», con monto, usuario, fecha y hora del servidor. Familia cian, `fa-receipt`, filtro «Pagos».

---

## 7. Seguridad, concurrencia e idempotencia

### 7.1 Autorización
| Acción | Controlador | Base de datos |
|---|---|---|
| Recibir en almacén / Devolver al comercio | `EsAdministrador()` como hoy | candado `SLS_ORDEN`; la C se lee con `UPDLOCK` |
| Asignar individual y masiva | **en el servidor (D-5, aprobada):** interno + `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO`; si no, 403 | traslado solo con evento válido (51433) |
| Entregar | `MensajeroDeLaSesion()` como hoy | la asignación más reciente debe ser suya |
| Recibir dinero | permiso de hoy (`CIERRE_CAJA` o `HOME_ADMINISTRATIVO`, 51136) | sin cambios |
| Ver pago aplicado (E6) | `EsInterno()` | solo lectura |
| Confirmar / «No recibida» | como hoy | trigger: 51435 en la devuelta al comercio |
| Mensajero, empresa o sin sesión | ninguna ruta cambia el pago aplicado | trigger: ni `UPDATE` directo ni `DELETE` (51188/51433/51432) |

### 7.2 Validación de entradas
Ids `> 0`; `codigoIds` solo enteros y como máximo 500; `nfactura` con `CN_Mensajero.Limpiar_Factura`; `metodo` en lista cerrada; los montos del pago aplicado y de lo no cobrado los decide el servidor. Todo con parámetros Dapper, sin SQL dinámico. Textos escapados (`MJ_Esc`, `esc`). Sin secretos nuevos.

### 7.3 Concurrencia
- **Recibir contra Confirmar/«No recibida»:** ambos bloquean la fila de `CAJA_TRANSFERENCIA`. Gana uno; el otro responde con el estado nuevo.
- **Asignar contra Asignar, Asignar contra Devolver al comercio:** candado `SLS_ORDEN` + `UPDLOCK` de la C; el trigger rechaza un segundo traslado (el último evento ya no coincide).
- **Asignar contra Entregar:** el traslado no toma `CAJA_RECEPCION|DELIVERY|id` (evita el ciclo con Entregar).
- **Devolver al comercio contra Recibir dinero del mismo mensajero:** Devolver no toma el candado de la recepción; la recepción ya abierta falla con 51172 («Las órdenes del mensajero cambiaron…») y se vuelve a consultar, como cuando se asigna o se entrega algo durante una recepción.
- **Doble toque al entregar:** `UX_CAJA_PAGO_METODO_ENTREGA` + `UX_CAJA_PAGO_APLICADO_EVENTO_FINAL` → `YA_ENTREGADA`.
- **Doble Devolver al comercio:** la devolución ya no está `EN ALMACEN` (`DEV_ESTADO_CAMBIO`, como hoy) y `UX_..._FINAL` impide un segundo evento D.
- **Liquidación:** dentro de la transacción y del candado por empresa de `_Insertar`, como el resto.

### 7.4 «Como hoy» garantizado
| Área | Garantía |
|---|---|
| Estados (RN-11) | Ningún objeto escribe `ESTADO_TEXTO` nuevo ni cambia `DELIVERY_DEVOLUCION.ESTADO`, `FACTURA_API.ESTADO` ni `CAJA_TRANSFERENCIA.ESTADO`. La asignación de servicio usa `E. CLIENTE` y `RECIBIDA`, estados existentes. La recepción deja la orden `DEVUELTA AL COMERCIO` |
| Órdenes sin pago aplicado | Idénticas en entrega, recepción, cierre y liquidación (S-14, S-25, S-26) |
| Pago adelantado | Nada escribe `FACTURA_DELIVERY.PAGO` |
| Bot | Sin cambios (D-7) |

---

## 8. Plan de implementación

Rama sugerida `feat/287-pago-aplicado-devolucion` desde `development` (tras `git pull --tags`). Sin commit ni push sin autorización del dueño.

### 8.1 `backend-dev` (backend, SQL y C#)
- **B-0** `git pull --tags`; confirmar con `git show origin/development:<ruta>` que la última migración es la 061 y que los cuerpos base de §5.2 (043, 044, 048, 051, 053, 055, 057, 058) son los vigentes; confirmar libres 51432–51435, 51442–51443 y E65–E68; decidir si `sp_Entrega_Domicilio_Liquidacion_Detallada` sigue en uso (objeto 26); confirmar que `CalculoAnticipo` y los JS de liquidación no recalculan `TOTAL − PAGO`; confirmar que ningún proceso del bot ni informe lee `DELIVERY_ASIGNACION` en `E. CLIENTE`/`RECIBIDA` para enviar mensajes al cliente.
- **B-1** Script de solo lectura `mssql_database/tests/062_pago_aplicado_previa.sql`: (a) órdenes con devolución `PENDIENTE ALMACEN` y transferencia P o C (debe salir K-FD19101057 con C); (b) C sin asignación viva y sin recepción (D-6); (c) órdenes con más de una C; (d) C con `MONTO > TOTAL − PAGO`. Se corre en development y production antes del despliegue y se anota en el vault.
- **B-2** `Tests/Referencias/*.pre062.sql` con los cuerpos de §5.4 paso 2.
- **B-3** `062_pago_aplicado_devolucion.up.sql`: objetos 0–25 (y 26 si aplica) en el orden de §5.2.
- **B-4** `062_...down.sql` (§5.4) y ciclo `validate → up → down --steps 1 → up` en LocalDB.
- **B-5** Casos SQL `mssql_database/tests/062_pago_aplicado_casos.sql` (§9.1).
- **B-6** CapaEntidad: `Pago_Aplicado.cs`; `Caja_Pago_Metodo_Vista` (+`PAGO_APLICADO`, `PAGO_APLICADO_MONTO`, `POR_COBRAR`, `DEVUELTA_COMERCIO`); `Mensajero_Factura` (+`PAGO_APLICADO`, `POR_COBRAR`); `Mensajero_Entrega_Pago` (+`POR_COBRAR`, `PAGO_APLICADO`, `PAGO_APLICADO_ID`); fila de «Mi dinero» (+`DEVUELTA_COMERCIO`, `PAGO_APLICADO`); DTOs de liquidación (+`NO_COBRADO_DEVOLUCION`, `CANT_DEVUELTAS_COMERCIO`, detalle `DEVUELTA_COMERCIO`, `NO_COBRADO`); `ReglaNegocioException.CodigoDeNumero` 51432–51435 (sin tocar 51403, 51449 ni 51450).
- **B-7** CapaDatos: `CD_Devolucion_Almacen` (salidas de Recibir y Devolver), `CD_Factura_Asignacion` (salida individual; `QueryMultiple` en la masiva), `CD_Mensajero.Entregar` y `.Entregas` (columnas), `CD_Caja_Pago_Metodo.Pagos_Aplicados`, `CD_Entrega_Liquidacion` (parámetro y columnas).
- **B-8** CapaNegocio: `ReglasPagoAplicado.cs` (pura): `PorCobrar`, `TextoUbicacion`, `MensajePorConfirmarAlmacen`, `TextoDevueltaComercio`. `ReglasMetodoPago.TextoOrigen(..., pagoAplicado, devueltaComercio)`. `PresentacionLiquidacion` con las líneas nuevas. Propagación de `pagoAplicado` y `mensajeroServicio`.
- **B-9** *Eliminada (D-7).*
- **B-10** Controladores: `Factura_AsignacionController` con el permiso de servidor (D-5) y `pagoAplicado`/`trasladados`; `Almacen_DevolucionesController` (Recibir, Listar, Devolver_Comercio); `MensajeroController.Entregar` y `Entregas`; `WhatsAppBotController.Pagos_Aplicados`; `Cierre_CajaController` (origen); `Entrega_LiquidacionController`. Ruta nueva en `_ConfiguracionRutas.cshtml` (`API_URLS.pagosAplicados`).
- **B-11** `.csproj` con los `.cs` nuevos; compilar sin advertencias nuevas; runner C# y `node --test`.

### 8.2 `frontend-dev` (interfaz, mobile-first y WCAG 2.1 AA)
- **F-1** `Js/Almacen/Almacen_Devoluciones_Reglas.js` (UMD puro): `textoRecibir(fila)`, `chipPagoAplicado(fila)`, `textoComercio(fila)` (con `mensajeroServicio`). `Almacen_Devoluciones.js`: modal Recibir, pestaña «En almacén» con «Pago aplicado» y «Saldo por cobrar», modal Devolver al comercio con el aviso de §6.7, manejo de `DEV_TRANSFERENCIA_POR_CONFIRMAR` y `PAGO_APLICADO_DUPLICADO`.
- **F-2** Caja: `Caja_Recepcion.js` y `_Reglas.js` («Recibir todas» con el motivo nuevo; origen «Pago aplicado de una devolución» o «… de una orden devuelta al comercio»; chip «Devuelta al comercio»); `Cierre_Caja_Transferencias.js` (Verificar) con el origen.
- **F-3** Portal (D-1): `Js/Mensajero/Mensajero_Pago.js` (puras): `porCobrar(f)`, `htmlPagoAplicado(f)`, `textoDiferenciaEfectivo(a, x)`. `Mensajero.js`: `MJ_Entregar_Directo`, `MJ_Marcar_Entrega` y `MJ_QR_Leido` deciden con `POR_COBRAR`; **la hoja «Entregar» de hoy se reutiliza sin opciones nuevas**, con el monto = `POR_COBRAR` y la línea del pago aplicado encima; «Mi dinero» rotula `DEVUELTA_COMERCIO`. `Mensajero.css`: `.mj-pago-aplicado` (cian, icono y texto; columna en 360 px).
- **F-4** Asignación (`Home_A_F_D_Asignacion.js`, `Home_Administrativo.js`): cifras del pago aplicado (E6), aviso con `trasladados` y omitidas; 403 con `Global.manejarError403`.
- **F-5** Consulta (`Home_A_F_D_Consulta.js`): E6 por lotes, chips y filtro.
- **F-6** Historial (`WA_Traza.js`): E65–E68.
- **F-7** Liquidación (`Entrega_Liquidacion.js`, `Entrega_Liquidacion_Registrar.js` e impresión): las órdenes devueltas al comercio **en la misma tabla de órdenes** (orden normal, D-2) con la etiqueta «Devuelta al comercio»; líneas «Órdenes devueltas al comercio (N)» y, si hay, «No cobrado al cliente RD$ X»; envío de `noCobradoDevolucion` al guardar.
- **F-8** `WA_Chips.js`: `pagoAplicado(monto)` cian y `devueltaComercio()` gris; sin rojo ni verde.
- **F-9** Accesibilidad: montos con texto completo, foco visible, objetivos ≥ 44 px (48 px en el portal), `aria-live="polite"` en avisos, contraste AA.
- **F-10** Novedades (§10) y `.csproj` (`publicacion-js-csproj`).

### 8.3 `qa-engineer`
- **Q-1** C#: `Tests/PagoAplicado/PagoAplicado062Tests.cs` (estáticas de la migración) y `ReglasPagoAplicadoTests.cs`, registradas en el runner de `Tests/WhatsAppUnitTests.cs`.
- **Q-2** JS `node --test`: `mensajero-pago-aplicado.test.js`, `almacen-pago-aplicado.test.js`, ampliar `caja-recepcion.test.js`, `wa-traza.test.js`, `contratos-capas.test.js` (liquidación), `notas-version.test.js`, `publicacion-js-csproj.test.js`.
- **Q-3** Verificar en development los casos SQL de §9.1, incluida la concurrencia (dos sesiones).
- **Q-4** README: versión, registro de cambios y número de pruebas (sin fijar la versión en las pruebas); documentar tabla, funciones, SP y códigos nuevos.
- **Q-5** Navegador en development.slsrd.com con el usuario de prueba: (a) devolución con transferencia confirmada → recibir → asignar a otro → entregar (total y parcial) → recibir dinero → cierre; (b) otra → devolver al comercio → «Recibir dinero» del mensajero de la devolución (efectivo 0) → cierre → vista previa y guardado de la liquidación (con envío) → anular.
- **Q-6** `npx modern-web-guidance@latest legacy-scan` sobre los JS tocados (informativo).

**Orden:** B-0 → B-1 → B-2 → B-3 → B-4 → B-5 → B-6 → B-7 → B-8 → B-10 → B-11, luego F-1…F-10 (F-1 a F-3 pueden empezar con contratos simulados tras B-6), luego Q-1…Q-6 → `code-reviewer`.

---

## 9. Pruebas

### 9.1 Casos SQL (`062_pago_aplicado_casos.sql`, base local; cada caso en una transacción que se revierte)
| ID | Caso | Esperado |
|---|---|---|
| S-01 | Orden con C (RD$ 1,000) y devolución PENDIENTE ALMACEN → Recibir | `RESULTADO=1`; DA borrada; FD `EN ALMACEN`; la C intacta; 1 evento C; 1 E65; `@PAGO_APLICADO=1000` |
| S-02 | Igual con P | `DEV_TRANSFERENCIA_POR_CONFIRMAR`; nada cambia |
| S-03 | P → «No recibida» → Recibir | `RESULTADO=1`; sin evento; `fn_Orden_Pago_Aplicado` vacío |
| S-04 | Sin transferencia → Recibir | idéntico a la 048 |
| S-05 | Tras S-01, Asignar a Juan | C con asignación y mensajero de Juan, `ESTADO='C'`; evento T; E66; `UBICACION='ASIGNADA'` |
| S-06 | Tras S-01, masiva con esa orden y dos sin pago | 3 asignadas; 1 traslado; `trasladados` con 1 fila |
| S-07 | `UPDATE` directo de `ASIGNACION_ID` sin evento | 51433 |
| S-08 | `UPDATE` directo de `MONTO` o `CONFIRMADA_EN` | 51188 |
| S-09 | `UPDATE`/`DELETE` en `CAJA_PAGO_APLICADO_EVENTO` | 51432 |
| S-10 | Tras S-05, Juan entrega sin método (cubre todo) | `E. CLIENTE`; método `T` (efectivo 0, transferencia 1000, `TRANSFERENCIA_ID` = la C); evento E; E61 y E67; sin incidencia ni transferencia nueva |
| S-11 | D-1: pago aplicado 500, total 2,000: sin método / E / T / M (con cualquier monto) | `METODO_REQUERIDO` con `POR_COBRAR=1500` / método `M` (efectivo 1500, transferencia 500, `TRANSFERENCIA_ID` = la C) en los tres casos; ninguna transferencia nueva; sin incidencia |
| S-12 | Tras S-10, recepción de Juan | efectivo exigido 0; cobro `T` 1000 a Juan; el cierre lo cuenta una vez; Pedro: 0 en su recepción y en «Mi dinero» |
| S-13 | Tras S-12, liquidación | la orden entra con `TOTAL − PAGO` como cualquier `RECIBIDA` |
| S-14 | Regresión: entrega sin pago aplicado con E, T, M, C previa (no aplicada) y saldo 0 | idéntico a la 058 |
| S-15 | Reintento de S-10 y de S-11 con otro método | `YA_ENTREGADA`, `RESULTADO=1`, sin filas nuevas |
| S-16 | HU-7: Pedro → almacén → Juan → almacén → Ana → entrega → recepción | una sola C; eventos C, T, C, T, E; 1000 solo a Ana; nada a Pedro ni a Juan |
| S-17 | Tras S-01, Devolver al comercio | `RESULTADO=1`; asignación de servicio `E. CLIENTE` de Pedro con fecha del día; C trasladada a ella; evento D con `SALDO_ORDEN`; E68; FD `DEVUELTA AL COMERCIO`; `FACTURA_API` 5; `@MENSAJERO_SERVICIO` = Pedro |
| S-18 | Tras S-17, «Recibir dinero» de Pedro (individual y «Recibir todas») | la orden aparece con `PENDIENTE=1000`, `TR_CONFIRMADA=1000`, efectivo exigido 0; al registrar: cobro `T` 1000 a Pedro, DA `RECIBIDA`, FD sigue `DEVUELTA AL COMERCIO`, `FACTURA_API` sigue 5; `fn_Cierre_Caja_Ordenes` del día la incluye con `TRANSFERENCIA=1000` y su `MONTO_DELIVERY` |
| S-19 | Tras S-18, liquidación (vista previa, guardar, anular) | entra como orden normal: cuenta como paquete, su `ENVIO` en el cargo, `TOTAL_RECOLECTADO = TOTAL − PAGO`, `NO_COBRADO_DEVOLUCION = 0`, `CANT_DEVUELTAS_COMERCIO = 1`, detalle `DEVUELTA_COMERCIO = 1`; guardar marca `NLIQUIDACION`; anular la libera |
| S-20 | Pago parcial: total 2,000, pago aplicado 500 → Devolver → recepción → liquidación | recepción `PENDIENTE=500`, efectivo 0; «Mi dinero» de Pedro T 500 / E 0; liquidación `TOTAL_RECOLECTADO` = suma de hoy − 1500, `NO_COBRADO_DEVOLUCION=1500`, fila `TOTAL=500`, envío cobrado; `_Insertar` con `@NO_COBRADO_DEVOLUCION` distinto → 51101 |
| S-21 | Tras S-17 y antes de S-18 | la orden no está en ninguna liquidación ni cierre (RN-5) |
| S-22 | «No recibida» en el almacén; en la devuelta al comercio antes y después de S-18 | 51415 / 51435 / 51435; nada cambia |
| S-23 | Quitar o Asignar la orden de S-17 | `ORDEN_DEVUELTA_COMERCIO` (regla 40) |
| S-24 | Devolver al comercio sin pago aplicado | idéntico a la 048: sin asignación, sin evento, fuera de la recepción y de la liquidación |
| S-25 | Regresión de recepción: orden normal | `PENDIENTE`, sello, movimientos, FD `RECIBIDA` y `FACTURA_API` 4 idénticos a la 043/051 |
| S-26 | Regresión de liquidación sin órdenes devueltas | `_Resumida`, `_Insertar`, `_Resumida_Lista`, `_Lista_Imprimir` y `_Obtener` dan las mismas cifras y columnas de hoy más las nuevas en 0/NULL |
| S-27 | Concurrencia: Recibir contra «No recibida»; Asignar contra Asignar; Asignar contra Devolver al comercio; Devolver contra una recepción abierta de Pedro | un solo ganador; recepción abierta → 51172; sin filas huérfanas ni dobles traslados |
| S-28 | Dos C en espera de la misma orden → Asignar y Devolver al comercio | `PAGO_APLICADO_DUPLICADO`; nada cambia |
| S-29 | K-FD19101057 en una copia de development | Recibir funciona y coincide con S-01 |
| S-30 | Migración: `up` dos veces, `down` con datos (51443), `down` sin datos, `up` | repetible; restauración igual a los `pre062` |

### 9.2 Pruebas C#
- `ReglasPagoAplicadoTests`: `PorCobrar` (0, parcial, aplicado mayor → 0, centavos), `TextoUbicacion` (incluida `COMERCIO`), `MensajePorConfirmarAlmacen`, `TextoDevueltaComercio`.
- `ReglasMetodoPago.TextoOrigen` con `pagoAplicado` y con `devueltaComercio`.
- `PresentacionLiquidacion`: líneas nuevas solo con `CANT_DEVUELTAS_COMERCIO > 0`; con 0 la salida es idéntica a hoy.
- `ReglaNegocioException.CodigoDeNumero` 51432–51435; 51403 y 51449 siguen «REGLA»; 51450 sigue NULL.
- Controladores: asignar (individual y masiva) 403 a mensajero, empresa, interno sin permiso y sin sesión; acepta interno con `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO`; `Pagos_Aplicados` 403 a no internos y `VALIDACION` con más de 500 ids; `Devolver_Comercio` propaga `pagoAplicado` y `mensajeroServicio`.
- Estáticas (`PagoAplicado062Tests`): sin `USE`; compuertas 51442/51443; el trigger conserva las tres transiciones y añade las dos ramas de traslado y la excepción 51435; `sp_Mensajero_Entregar` 062 contiene el texto 058 con la condición `@AP_ID IS NULL` en la rama de efectivo y no contiene `METODO_SOLO_EFECTIVO`; `fn_Caja_Recepcion_Ordenes` conserva columnas y orden; `sp_Caja_Recepcion_Registrar` solo cambia los dos `UPDATE` de estado; cada SP redefinido añade columnas al final; los cinco SP de liquidación usan `fn_Pago_Aplicado_Servicio`; los `pre062` coinciden con lo que restaura el `down`.
- `BotConexionAutorCDTests`: los escritores nuevos o redefinidos usan `ConexionAutor`.

### 9.3 Pruebas JS (`node --test`)
- `Mensajero_Pago`: `porCobrar`, `htmlPagoAplicado` (monto, «Pendiente RD$ 0.00», sin botones, escape), `textoDiferenciaEfectivo`; la hoja se abre con `POR_COBRAR > 0` y muestra ese monto; las opciones de la hoja son las de hoy (sin opciones nuevas).
- `Almacen_Devoluciones_Reglas`: textos de conservación y de devolución al comercio (con mensajero), aviso y botón deshabilitado con P.
- `Caja_Recepcion_Reglas`: motivo de «Recibir todas»; los dos orígenes; chip «Devuelta al comercio».
- `WA_Traza`: E65–E68.
- `Home_A_F_D_Consulta`: filtro.
- Liquidación: la orden devuelta en la tabla normal con etiqueta; líneas de resumen; suma de filas = `TOTAL_RECOLECTADO`.
- Chips sin rojo ni verde; `notas-version` y `publicacion-js-csproj`.

### 9.4 Criterios de aceptación → pruebas

| Criterio (spec) | Pruebas |
|---|---|
| HU-1 E1 Caso real K-FD19101057 | S-01, S-29; JS almacén; Q-5 |
| HU-1 E2 Antes de confirmar | JS `textoRecibir`; Q-5 |
| HU-1 E3 Sin transferencia | S-04 |
| HU-1 E4 Historial | S-01; JS `WA_Traza` E65 |
| HU-2 E1 Mi dinero / Recibir dinero de Pedro | S-12, S-16 (orden reasignada: Pedro 0). Matiz D-3: S-18 y S-20 (orden devuelta al comercio: solo transferencia, efectivo 0) |
| HU-2 E2 Cierre del día de la devolución | S-01 + S-12; S-21 |
| HU-3 E1 Asignar a otro | S-05, S-06; JS asignación; E66 |
| HU-3 E2 Asignar al mismo mensajero | S-05 con Pedro |
| HU-3 E3 «Por entregar» | JS `htmlPagoAplicado`; estática de `sp_Mensajero_Facturas` |
| HU-3 E4 Consulta y asignación | JS con E6; C# `Pagos_Aplicados` |
| HU-4 E1 Cubre todo | S-10; JS (la hoja no se abre) |
| HU-4 E2 Suma a Juan | S-12 |
| HU-4 E3 Recepción, cierre y liquidación | S-12, S-13; C# `TextoOrigen` |
| HU-5 E1 Diferencia en efectivo | S-11 (E → M 1500/500); recepción exige 1500 (S-12 adaptado); JS hoja con 1500 |
| HU-5 E2 Mixto sobre la diferencia | **Resuelto por P-2 y D-1:** S-11 (M → `M` 1500/500, sin transferencia nueva) |
| HU-5 E3 Cuadre | S-11: `PAGO + aplicado + efectivo = TOTAL` |
| HU-5 E4 Diferencia por transferencia | **Resuelto por P-2 y D-1:** S-11 (T → `M` 1500/500) |
| HU-6 E1–E3 | S-02, S-02 → confirmar → S-01, S-03 |
| HU-7 Dos devoluciones | S-16; JS `WA_Traza` |
| HU-8 E1 Mensajero | S-07, S-08, S-09; C# 403; sin endpoint del mensajero que toque el pago |
| HU-8 E2 Otro mensajero | S-16; `sp_Mensajero_Facturas` solo lista las ASIGNADAS suyas |
| HU-8 E3 Empresa o sin sesión | C# 403 |
| HU-8 E4 Interno sin permiso | C# 403 en asignar (D-5); Recibir con `EsAdministrador()` |
| HU-9 | **Fuera (D-7)** |
| HU-10 E1 Recibir dinero y cierre | C# `TextoOrigen`; JS Caja/Verificar; S-12, S-18 |
| HU-10 E2 Filtro de la Consulta | JS consulta |
| HU-11 Novedades | `notas-version.test.js` |
| P-5 / D-2 Liquidación como orden normal | S-19, S-20, S-26; JS liquidación |
| D-3 Recepción y cierre del mensajero del servicio | S-17, S-18, S-21, S-27 |
| D-4 «No recibida» como hoy | S-22 |
| Métrica «0 diferencias sin pago aplicado» | S-04, S-14, S-24, S-25, S-26; suites existentes de recepción, cierre, Rehacer, liquidación, devolución y «Mi dinero» en verde |

---

## 10. Novedades y versión

**`CapaPresentacionAdmin/Js/Notas_Version.js`**: entrada nueva al inicio con la `version` que produzca el CI (2.32.0 si no sale otro release antes; confirmar tras `git pull --tags`) y la fecha del día:
- `mejorado`:
  - `{ para: ["Interno"], texto: "Una orden devuelta con transferencia confirmada ya se recibe en el almacén y conserva el pago. Dónde: Almacén de devoluciones › Recibir en almacén." }`
  - `{ para: ["Interno"], texto: "Al asignar una orden con pago aplicado verás el pago y lo que falta por cobrar, y el pago pasa al nuevo mensajero. Dónde: Almacén de devoluciones, Asignación y Consulta de entregas." }`
  - `{ para: ["Delivery"], texto: "Si la orden ya tiene un pago aplicado, cuenta como tu transferencia y solo cobras lo que falta, en efectivo. Dónde: Mis entregas › Por entregar › Entregar." }`
- `nuevo`:
  - `{ para: ["Interno"], texto: "Si una orden con pago del cliente se devuelve al comercio, el pago entra en Recibir dinero del mensajero que la devolvió (solo transferencia) y la orden se liquida al comercio como una entrega, con su envío. Dónde: Almacén de devoluciones, Recibir dinero y Liquidaciones." }`
  - `{ para: ["Delivery"], texto: "Si una orden que devolviste vuelve al comercio con un pago del cliente, ese pago aparece como tu transferencia y no debes efectivo por ella. Dónde: Mi dinero." }`
  - `{ para: ["Interno"], texto: "Filtra las órdenes con pago aplicado de una devolución. Dónde: Consulta de entregas." }`

`Js/Tutor.js`: cambiar las claves `NOVEDADES.Interno` y `NOVEDADES.Delivery`. Sin identificadores técnicos en los textos.

**Versión:** un commit `feat(devoluciones): pago aplicado en devolución y reasignación` (sin atribución a Claude) → el CI sube la menor. Commits posteriores que solo toquen novedades, README o pruebas: `docs(...)` o `chore(...)`. A mano: `Notas_Version.js`, `README.md` y las pruebas de novedades sin fijar el número.

---

## 11. Riesgos y consecuencias

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Redefinir la recepción (`fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_Registrar`) | [Probable] baja | Cobros de órdenes normales distintos | Cambio acotado a filas con evento D; regresión S-25 y suites 043/051; el sello y la validación no cambian |
| Redefinir cinco SP de liquidación | [Probable] baja | Montos de liquidación distintos | Con pago total o sin órdenes devueltas las cifras son idénticas (S-19, S-26); la resta solo actúa en el pago parcial |
| Pago del servicio al mensajero por la orden devuelta (`MONTO_DELIVERY` en el cierre) | [Seguro] ocurre con el flujo normal | Cambia la ganancia del mensajero en esos casos (la spec dejó la ganancia fuera de alcance) | Pendiente P-A del dueño; si no la aprueba, la recepción guarda `MONTO_DELIVERY = 0` para la asignación de servicio (una línea más en el objeto 18) |
| Informes que cuentan entregas por `DELIVERY_ASIGNACION` `E. CLIENTE`/`RECIBIDA` (dashboard, rendimiento del mensajero) | [Probable] media | La orden devuelta al comercio con pago cuenta como una entrega | Es coherente con «como si se hubiera entregado» (D-2); pendiente P-B si el dueño la quiere fuera de esos conteos |
| Trigger de transiciones redefinido | [Probable] baja | Una transición legítima rechazada | Rama 044 literal; S-07, S-08, S-22 y regresión de Confirmar, «No recibida», Rehacer e incidencias |
| Cuerpos base desfasados en development (no se pudo leer con git) | [Probable] baja | `CREATE OR ALTER` que pisa un cambio reciente | B-0 obligatorio; estáticas contra `pre062` |
| Choque con una sesión paralela que redefina asignación, entrega, recepción o liquidación | [Probable] media | Conflicto de fusión | Regla de ADR 018 §7: rehacer sobre el cuerpo nuevo y renumerar si hace falta |
| El mensajero responde «Transferencia» en la hoja de hoy y la caja le exige efectivo | [Probable] baja | Confusión | Es el comportamiento de hoy con una transferencia ya existente (D-1); la hoja dice que la diferencia se cobra en efectivo y «Mi dinero» lo muestra |
| C con `MONTO > TOTAL − PAGO` | [Especulando] | 51419 en la recepción | Script B-1 (d); mismo efecto que hoy en cualquier orden |
| Transferencias C huérfanas de Quitar anteriores (D-6) | [Especulando] | Dinero confirmado sin dueño, como hoy | Script B-1 (b) |
| `down` imposible con datos | [Seguro] | Reversión solo con copia | Compuerta 51443 |

**Consecuencias positivas:** se acaba la «No recibida» falsa; cada peso se cuenta una vez y a quien hizo el servicio; la orden devuelta al comercio sigue el flujo normal de recepción, cierre y liquidación (con envío); la auditoría es inmutable; asignar comprueba el permiso en el servidor; el bot no se toca.
**Negativas:** un trigger de dinero con dos ramas más; recepción y cinco SP de liquidación redefinidos; existe un tipo de asignación (de servicio) que el equipo debe conocer; la orden devuelta al comercio cuenta como entrega en los informes por asignación.

---

## 12. Estado de las decisiones
- **Vinculantes (spec §8, dueño 15/12/2026):** P-1 a P-8 aplicadas tal cual.
- **Aprobadas por el dueño al aprobar el ADR (15/12/2026):** D-1 («como ya está hoy»), D-2 (orden normal con envío y cargo), D-3 (recepción y cierre del mensajero del servicio, como transferencia), D-4 (como hoy; se le explicará aparte), D-5, D-6, D-7 (HU-9 fuera). Detalle en la sección 0.
- **Pendientes del dueño (no bloquean el inicio de B-0 a B-5):**
  - **P-A** Con el flujo normal, el cierre paga al mensajero del servicio su `MONTO_DELIVERY` (menos ISR) por la orden devuelta al comercio, como en una entrega. ¿Se le paga? Por defecto **sí** (D-2/D-3: «un mensajero hizo el servicio»).
  - **P-B** ¿La orden devuelta al comercio con pago debe contar como entrega en los informes y el dashboard que cuentan asignaciones? Por defecto **sí**, sin cambios.
  - **P-C** Al explicarle D-4: confirmar que la devuelta al comercio sigue sin admitir «No recibida» (51435).

ADR listo para aprobación del dueño.

---

## Enmienda 1 (rondas 2 y 3 de QA/revision) - APROBADA por el dueño (15/12/2026)

Esta enmienda recoge lo implementado en la migracion 062 y sustituye lo indicado en §5.1, §5.8, E3, §7.1 (D-5), F-1 y B-10.

1. **Indices unicos de evento (D-6, S-32).** `UX_CAJA_PAGO_APLICADO_EVENTO_FINAL (TRANSFERENCIA_ID) WHERE TIPO='D'` (solo devolucion final). Para la reasignacion (TIPO='E') existe `UX_CAJA_PAGO_APLICADO_EVENTO_ENTREGA (TRANSFERENCIA_ID, ASIGNACION_NUEVA_ID) WHERE TIPO='E'`. El CATCH de duplicado captura el indice ENTREGA para E y FINAL para D. Casos SQL S-32 a-f.
2. **Permiso de asignar por tipo (D-5).** El servidor normaliza `tipoFactura` a un valor cerrado (`ReglasPagoAplicado.TipoAsignacionValido`: TrimEnd(' ') y lista blanca DELIVERY/ENVIOS, otro valor da VALIDACION antes del permiso) y pasa ese valor normalizado al SP, de modo que C# y SQL toman la misma rama. `funcion` solo admite 1, 2 o 3. DELIVERY exige FACTURA_DELIVERY_ASIGNAR o HOME_ADMINISTRATIVO; ENVIOS acepta ademas FACTURA_ENVIOS_ASIGNAR (**confirmado por el dueño el 15/12/2026**).
3. **F-1 como modal de Consulta.** No existe `Almacen_DevolucionesController` ni pestaña «En almacén»: se implementa como modal «Paquetes en el almacén» en Consulta, con endpoint POST `HomeController.Devoluciones_En_Almacen` (antiforgery, permiso de recibir en almacén, salida escapada). Muestra Pago aplicado y Saldo por cobrar.
4. **Objeto 26.** `sp_Entrega_Domicilio_Liquidacion_Detallada` se redefine con `fn_Pago_Aplicado_Servicio`; el down la restaura a su definicion pre062 (casos S-20i y S-20j).
5. **Devolver al comercio** exige que el ultimo evento de la asignacion sea C.
