---
tags: [smart-logic-solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: pago-aplicado-en-devolucion-y-reasignacion
issue: 287
estado: PROPUESTO
fecha: 2026-12-15
autor: architect
migracion: 062
version_objetivo: 2.32.0 (feat, sube la menor; la fija el CI)
---

# ADR 020 - Pago aplicado en devolución y reasignación (issue #287)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Pago aplicado en devolucion y reasignacion|Spec - Pago aplicado en devolucion y reasignacion]] (APROBADA 15/12/2026, §8 vinculante) · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 018 - Devolucion reasignacion almacen|ADR 018]] (almacén, candado por orden) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]] (`CAJA_PAGO_METODO`, `fn_Caja_Pago_Metodo`) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Notas de implementacion backend|ADR 019 - Notas de implementación backend]] (migración 058, eventos E61–E64)

**Diagnóstico.** [Seguro] Todo lo que cuenta dinero (recepción, cierre, «No recibida», «Mi dinero», liquidación) encuentra la transferencia por `CAJA_TRANSFERENCIA.ASIGNACION_ID`, y «Recibir en almacén» borra esa asignación. La solución que no toca ninguna de esas consultas es **trasladar la transferencia confirmada a la asignación nueva en el momento de asignar**, con un traslado auditado e inmutable que el trigger de transiciones exige como prueba. Mientras la orden está en el almacén, la transferencia queda «en espera» (su asignación ya no existe) y no cuenta para nadie. Para «Devolver al comercio», el pago entra en la liquidación por un bloque nuevo y explícito, porque hoy esa orden no entra.

Taxonomía: `[Seguro]` verificado en el código o en ADR aprobados · `[Probable]` deducción de alta confianza · `[Especulando]` hipótesis no contrastada.

**Pre-flight de memoria.** [Seguro] `Aprendizajes/Hipotesis-Validadas.md` no tiene hipótesis invalidadas sobre triggers, transferencias ni liquidación: no se descarta ninguna alternativa por memoria. Restricciones heredadas que sí condicionan el diseño: ADR 015 Enmienda 1 (una transferencia no se anula), ADR 019 (`CAJA_PAGO_METODO` inmutable, regla única de montos §2.7) y ADR 018 (candado `SLS_ORDEN_<nf>` en todos los escritores de la orden, sin traspasos entre mensajeros).

**Código leído.** [Seguro] Migraciones 043, 044, 048, 049, 050, 053, 055, 057 y 058 del worktree `hotfix-confirmar-transferencia` (rama `fix/277`, v2.31.1, con migraciones hasta la 061), más `Factura_AsignacionController`, `ReglaNegocioException` y las reglas del bot. [Probable] Los objetos que toca este ADR son iguales en `origin/development` v2.31.3 (las 059–061 no los redefinen). **No pude ejecutar `git show origin/development`** en esta sesión: `backend-dev` lo confirma en el paso B-0 antes de copiar cuerpos.

---

## 1. Contexto

### 1.1 Historias cubiertas

| Historia | Cómo la cubre este ADR |
|---|---|
| HU-1 Recibir en almacén conservando el pago (Must) | `sp_Devolucion_Recibir_Almacen` deja de bloquear la C; evento `C` (conservado) + E65 (§5.3.2) |
| HU-2 El mensajero de la devolución no debe (Must) | [Seguro] sin cambios de consulta: su asignación se borra al recibir, así que no aparece en su recepción ni en «Mi dinero»; el traslado cambia `DELIVERY_ID` al nuevo mensajero |
| HU-3 Reasignar con el pago aplicado (Must) | `sp_Caja_Pago_Aplicado_Trasladar_Interno` llamado por Asignar individual y masiva; evento `T` + E66; columnas nuevas en `sp_Mensajero_Facturas` y lectura `sp_Orden_Pago_Aplicado_Lista` |
| HU-4 Entregar con el pago aplicado (Must) | `sp_Mensajero_Entregar` (062): sin pregunta si cubre todo; método `T` con la transferencia aplicada; recepción, cierre y liquidación sin cambios |
| HU-5 Pago parcial (Must) | Método `M` = diferencia en efectivo + pago aplicado; Transferencia y Mixto rechazados (`METODO_SOLO_EFECTIVO`) por P-2 |
| HU-6 Transferencia por confirmar al devolver (Must) | Bloqueo de hoy con código y mensaje nuevos (`DEV_TRANSFERENCIA_POR_CONFIRMAR`) |
| HU-7 Varias devoluciones (Must) | Una sola fila en `CAJA_TRANSFERENCIA` que se traslada cada vez; historial de traslados en `CAJA_PAGO_APLICADO_EVENTO` |
| HU-8 Accesos indebidos (Must) | Trigger que solo deja trasladar con evento válido; permiso de asignar comprobado **en el servidor** (D-5); mensajero sin ninguna ruta que toque el pago |
| HU-9 Bot (Should) | Sin cambios de textos; tarea B-9 de verificación y, si hace falta, una regla pura (§6.8) |
| HU-10 Visibilidad en Caja (Must) | Columna `PAGO_APLICADO` en `fn_Caja_Pago_Metodo` → origen «Pago aplicado de una devolución» en Recibir dinero y Verificar con el banco; filtro en la Consulta |
| HU-11 Novedades (Must) | §10 |
| Decisión 6 / P-5 Devolver al comercio | `sp_Devolucion_Devolver_Comercio` registra el evento `D`; la liquidación suma el pago con `fn_Liquidacion_Pagos_Devolucion` (§6.6) |
| P-6 K-FD19101057 | [Seguro] Resuelto por HU-1 sin script: transferencia C, asignación ASIGNADA, devolución PENDIENTE ALMACEN → «Recibir en almacén» funciona tras la 062 |

### 1.2 Hechos verificados que condicionan el diseño

| # | Hecho | Fuente | Certeza |
|---|---|---|---|
| F1 | `CAJA_TRANSFERENCIA` cuelga de `ASIGNACION_ID` y guarda también `DELIVERY_ID`; índice único `UX_CAJA_TRANSFERENCIA_ACTIVA (ASIGNACION_ID) WHERE ESTADO IN ('P','C')` | 043:40-91 | [Seguro] |
| F2 | `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` (044) permite solo P→C, P→N, C→N y prohíbe cambiar `ASIGNACION_ID`, `DELIVERY_ID` y el resto de datos (51188) | 044:50-67 | [Seguro] |
| F3 | Recepción (`fn_Caja_Recepcion_Ordenes`, `TR_CONFIRMADA` por asignación), cierre (cobros `T` de `CAJA_RECEPCION_ORDEN`), `sp_Caja_Transferencia_No_Recibida(_Interno)` y `fn_Caja_Pago_Metodo` leen la transferencia por `ASIGNACION_ID` | 043, 044, 051, 058 | [Seguro] |
| F4 | `sp_Caja_Transferencia_No_Recibida` rechaza con 51415 «La orden ya no está en la calle» si la asignación no existe y la orden no está recibida | 044:233-240 | [Seguro] |
| F5 | `sp_Devolucion_Recibir_Almacen` bloquea P y C con `DEV_ORDEN_NO_COINCIDE` y luego borra la fila de `DELIVERY_ASIGNACION` | 048:306-321 | [Seguro] |
| F6 | `sp_Devolucion_Recibibles_Mensajero` («Recibir todas» de la recepción) marca `RECIBIBLE = 0` con P o C | 053:29-38 | [Seguro] |
| F7 | Asignar individual (FUNCION 1) exige que no exista ninguna asignación de la factura; la masiva toma PENDIENTE y EN ALMACEN con `UPDATE ... OUTPUT` | 048:558-634, 827-837 | [Seguro] |
| F8 | `sp_Mensajero_Entregar` (058), con una fila C ya existente y método T/M, no crea otra transferencia y registra T o M con su monto; con método E registra E por todo el saldo | 058:494-524 | [Seguro] |
| F9 | La entrega desde el panel (`sp_SLS_Factura_Delivery_Asignacion_Entregar`) no registra método; `fn_Caja_Pago_Metodo` deriva T o M de la transferencia activa | 048:1137, 058:247-254 | [Seguro] |
| F10 | La liquidación (`sp_Entrega_Domicilio_Liquidacion_Resumida` e `_Insertar`, 057; `_Resumida_Lista`, 055) solo toma `DA.ESTADO = 'RECIBIDA'` (o `E. TERMINAL` en nacionales); la reserva es `FACTURA_DELIVERY.CP_LIQUIDACION` y la marca `NLIQUIDACION`; Anular libera `NLIQUIDACION` de toda factura de esa liquidación | 055:559-670, 057:228-641, 057:758 | [Seguro] |
| F11 | `Factura_AsignacionController.Factura_Funciones_Asignacion` y la masiva solo tienen `[ValidarSesion]`: no comprueban permiso en el servidor | ADR 018 C8; controlador actual | [Seguro] |
| F12 | `fn_SLS_WA_PagoEstado` ya devuelve CONFIRMADO con la fila C de la asignación viva o con `SLS_WA_PAGO_CONFIRMACION` | 043:2317 | [Seguro] |
| F13 | Errores libres: 51432–51439 y 51442–51448 dentro del rango que `ReglaNegocioException` mapea (51400–51449); 51403 y 51449 los fija una prueba como «REGLA» y 51450 debe seguir sin mapear | `ConteoCiegoTests.cs:104-105` | [Seguro] en el worktree; [Probable] en development |
| F14 | Eventos del Historial libres: E65–E68 (E59–E60 del #269, E61–E64 de la 058); `SLS_WA_EVENTO.TIPO` no tiene CHECK | 058, grep | [Seguro] en el worktree; [Probable] en development |

---

## 2. Decisión

### 2.1 Resumen
1. **La transferencia confirmada no se copia ni se cambia de estado: se traslada.** Al asignar una orden que tiene un pago aplicado en espera, `CAJA_TRANSFERENCIA.ASIGNACION_ID` y `DELIVERY_ID` pasan a la asignación y al mensajero nuevos. Es la misma fila, con el mismo monto, comprobante, `CONFIRMADA_EN` y `CONFIRMADA_POR_ID` (RN-1, RN-10). El estado sigue `C` (RN-11).
2. **Tabla nueva inmutable `CAJA_PAGO_APLICADO_EVENTO`**: cada hecho del pago aplicado (conservado, trasladado, aplicado al entregar, devuelto al comercio). Es la auditoría (RN-14), el marcador de «esto es un pago aplicado» y **la prueba que exige el trigger** para dejar trasladar.
3. **Trigger de transiciones redefinido** (texto 044 + una rama): además de P→C, P→N y C→N, permite C→C cambiando solo `ASIGNACION_ID` y `DELIVERY_ID` si el último evento de esa transferencia es un traslado `T` con esa asignación anterior y nueva, la anterior ya no existe y la nueva está ASIGNADA de la misma factura. Ningún otro camino puede mover el dinero (RN-12, HU-8).
4. **Recibir en almacén** deja pasar la C (la conserva: evento `C`) y sigue bloqueando la P con un mensaje nuevo (decisión 5, HU-6).
5. **Entregar** (058 redefinido): con pago aplicado, saldo por cobrar = saldo − pago aplicado. Si es 0, no pregunta y registra método `T`. Si es mayor que 0, solo admite Efectivo y registra método `M` (efectivo = diferencia, transferencia = pago aplicado). Desde ahí **recepción, cierre, «Mi dinero» y liquidación funcionan sin cambiar ni una consulta** (F3).
6. **Devolver al comercio** no se bloquea: registra el evento `D` y la orden entra en la liquidación de su empresa con el monto del pago aplicado como dinero recolectado, por un bloque nuevo de la liquidación (§6.6).
7. **Lecturas**: `fn_Orden_Pago_Aplicado(@CODIGO_ID)` (fuente única por orden, también en el almacén), tres columnas nuevas al final de `fn_Caja_Pago_Metodo` y de `sp_Mensajero_Facturas`, y `sp_Orden_Pago_Aplicado_Lista` para la Consulta y la Asignación.

### 2.2 Ciclo de vida del pago aplicado

```mermaid
stateDiagram-v2
    [*] --> EnCalle: transferencia C en la asignación de Pedro (ASIGNADA)
    EnCalle --> EnEspera: Recibir en almacén (evento C, E65). La asignación se borra; la fila C queda sin asignación viva
    EnEspera --> Trasladado: Asignar a Juan (evento T, E66). ASIGNACION_ID y DELIVERY_ID pasan a Juan
    Trasladado --> EnEspera: Juan la devuelve y se recibe en almacén (evento C)
    Trasladado --> EnEspera: Quitar la asignación (sin evento; se traslada en la siguiente)
    Trasladado --> Aplicado: Juan entrega (evento E, E67; método T o M)
    Aplicado --> Recibido: Recibir dinero de Juan (cobro T en su recepción; sin cambios)
    Recibido --> [*]: cierre y liquidación como cualquier orden
    EnEspera --> AlComercio: Devolver al comercio (evento D, E68)
    AlComercio --> [*]: liquidación de la empresa (bloque PAGOS_DEVOLUCION)
```

### 2.3 Secuencia: recibir, reasignar, entregar y recibir el dinero

```mermaid
sequenceDiagram
    autonumber
    participant A as Almacén (Almacen_Devoluciones)
    participant R as sp_Devolucion_Recibir_Almacen (062)
    participant AS as sp_Factura_Funciones_Asignacion / Masiva (062)
    participant TR as sp_Caja_Pago_Aplicado_Trasladar_Interno
    participant TG as TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION (062)
    participant M as sp_Mensajero_Entregar (062)
    participant C as Recepción, cierre y liquidación (sin cambios)
    A->>R: Recibir (devolución de Pedro)
    R->>R: candado SLS_ORDEN · P → DEV_TRANSFERENCIA_POR_CONFIRMAR · C → se conserva
    R->>R: DELETE asignación de Pedro (como hoy) · INSERT evento C · E65
    A->>AS: Asignar a Juan
    AS->>AS: candado SLS_ORDEN · INSERT asignación de Juan (ASIGNADA)
    AS->>TR: @ASIGNACION_ID nueva
    TR->>TR: busca la C en espera de la orden (UPDLOCK) · INSERT evento T
    TR->>TG: UPDATE ASIGNACION_ID, DELIVERY_ID
    TG-->>TR: válido (último evento T coincide) · si no, 51433
    TR->>TR: E66
    Note over M: Juan pulsa ENTREGAR
    M->>M: saldo por cobrar = saldo − pago aplicado
    alt cubre todo
        M->>M: sin pregunta · método T (TRANSFERENCIA_ID) · evento E · E61 + E67
    else parcial
        M->>M: exige Efectivo · método M (efectivo = diferencia) · evento E · E61 + E67
    end
    M->>C: la asignación E. CLIENTE ya tiene la C: TR_CONFIRMADA descuenta, cobro T a Juan, cierre y liquidación como hoy
```

### 2.4 Reglas por momento (servidor; la pantalla las repite)

| Momento | Transferencia de la orden | Resultado |
|---|---|---|
| Recibir en almacén | Ninguna, N | Como hoy |
| Recibir en almacén | **P** (fila de la asignación) | Bloqueo: `DEV_TRANSFERENCIA_POR_CONFIRMAR` con el texto de HU-6 (decisión 5) |
| Recibir en almacén | **C** | Se recibe; la C se conserva; evento `C`; mensaje con el monto |
| Asignar (individual o masiva) | C en espera (con eventos) | Traslado a la asignación nueva; evento `T`; mensaje «El pago aplicado de RD$ X pasa con la orden» |
| Asignar | C huérfana **sin** eventos (de un Quitar anterior a esta versión) | No se traslada (como hoy); la lista el script previo (D-6) |
| Asignar | Dos o más C en espera de la misma orden | 51434 `PAGO_APLICADO_DUPLICADO`; no se asigna (integridad antes que comodidad) |
| Entregar (mensajero) | Pago aplicado ≥ saldo | Sin pregunta (`@METODO` se ignora); método `T`, efectivo 0 |
| Entregar | Pago aplicado < saldo, sin método | `METODO_REQUERIDO` con `POR_COBRAR` y `PAGO_APLICADO` |
| Entregar | Pago aplicado < saldo, Efectivo | Método `M`: efectivo = por cobrar; transferencia = pago aplicado |
| Entregar | Pago aplicado < saldo, Transferencia o Mixto | `METODO_SOLO_EFECTIVO` (P-2: una sola transferencia activa por orden) |
| Entregar desde el panel | Pago aplicado | Como hoy (D-8 del ADR 019): sin método; `fn_Caja_Pago_Metodo` deriva T o M de la C; la caja descuenta igual |
| Devolver al comercio | C en espera | No se bloquea (decisión 6); evento `D`; entra en la liquidación |
| «No recibida» (C→N) | En espera (almacén o comercio) | Como hoy: 51415 (D-4) |
| «No recibida» (C→N) | Trasladada (ASIGNADA) | Como hoy: permitido a administrador; Juan cobrará todo en efectivo |
| «No recibida» (C→N) | Recibida en caja | Como hoy: pasa a efectivo **en la recepción de quien entregó** (P-3); con cierre, Rehacer |

### 2.5 Decisiones que necesitan al dueño

| ID | Decisión propuesta | Por qué se pregunta |
|---|---|---|
| **D-1** | Con pago aplicado parcial, la hoja «Entregar» muestra solo **«Cobré RD$ X en efectivo»** (una opción, ya marcada) más el resumen «Pago aplicado RD$ A + efectivo RD$ X = total». No hay Transferencia ni Mixto. Los escenarios 2 y 4 de HU-5 (mixto sobre la diferencia) quedan sustituidos por P-2. | La spec (HU-5) y P-2 dicen cosas distintas; P-2 manda. |
| **D-2** | En la liquidación, la orden devuelta al comercio aporta **solo el monto del pago aplicado** como dinero recolectado. **No** se cobra envío ni cargo por esa orden (hoy una devolución al comercio no tiene cargo) y no cuenta como paquete. | La spec no dice si SLS cobra el envío de una orden devuelta. Si el dueño quiere cobrarlo, se añade como cargo en el mismo bloque. |
| **D-3** | Ese pago **no entra en ningún cierre de caja**: no hay mensajero ni recepción. Sigue visible en el Historial de la orden y en la liquidación con el origen «Pago de una orden devuelta al comercio». | RN-5 solo habla de órdenes entregadas. |
| **D-4** | «No recibida» de un pago aplicado **en el almacén o devuelto al comercio** sigue bloqueado como hoy (51415). En el almacén se puede hacer después de asignar. Para el devuelto al comercio no hay vía en esta iteración (queda con el reembolso, HU-12). | Habilitarlo exige redefinir `sp_Caja_Transferencia_No_Recibida` y decidir qué pasa con una liquidación ya guardada. |
| **D-5** | **Asignar (individual y masiva) comprueba el permiso en el servidor**: personal interno con `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO`; si no, 403. Hoy solo lo comprueba la pantalla (F11). | Desde esta versión asignar mueve dinero entre mensajeros (RN-12, HU-8). [Probable] Coincide con lo que la pantalla ya exige; `backend-dev` lo confirma en el JS de asignación. |
| **D-6** | Quitar a un mensajero una orden con pago aplicado: el pago sigue a la orden y se traslada en la siguiente asignación. Las transferencias C que quedaron sin asignación por un Quitar **anterior** a esta versión no se tocan (el script previo las lista para decidir caso por caso). | Cambia el efecto de Quitar en órdenes con pago aplicado. Lo de antes se mantiene igual. |
| **D-7** | HU-9 (Should) va en esta entrega solo si B-9 demuestra que el bot hoy pregunta la forma de pago a una orden con transferencia confirmada que cubre el saldo. Si hace falta tocar los SP de contexto del bot, HU-9 pasa a un issue aparte. | Las reglas de «pagada» del bot están en varios SP (022, 025, 038) y RN-11/decisión 7 piden no cambiar el bot. |

---

## 3. Decisión de stack visual y UI

- [Seguro] Stack del `AGENTS.md`: **Bootstrap 5 + jQuery + Razor + DataTables + SweetAlert** donde ya se usa, `WA_Chips` y `Mensajero.css`. **No se autoriza ninguna librería nueva** (componentes, iconos ni gráficos); `frontend-dev` no instala paquetes.
- **Iconografía:** Font Awesome 6 ya cargado (`fa-receipt` para «Pago aplicado», `fa-warehouse` existente) con texto visible.
- **Gráficos:** ninguno.
- **Layout shell:** sin cambios. Se reutilizan el modal «Recibir» y «Devolver al comercio» de Almacén de devoluciones, la tarjeta y la hoja «Entregar» del portal (ADR 019 §2.8) y la tabla de la liquidación.
- **Colores (RN-15):** chip «Pago aplicado» cian (`#0e7490` / `#ecfeff`, el de «Confirmada» del ADR 019 §7.4) con icono; «Saldo por cobrar» en texto normal; el aviso de transferencia por confirmar usa `alert-warning` existente. Sin rojo ni verde nuevos.
- No hay documento UX de esta feature: `frontend-dev` sigue §6 de este ADR; si el dueño lo pide, `ux-designer` lo revisa antes de F-1.

---

## 4. Alternativas evaluadas

| ID | Alternativa | Resultado |
|---|---|---|
| **A-1 (elegida)** | Trasladar la fila C (`UPDATE ASIGNACION_ID, DELIVERY_ID`) al **asignar**, con evento de traslado obligatorio y trigger que lo verifica | Ninguna consulta de dinero cambia (F3); una sola fila por orden (RN-10); el índice único sigue valiendo porque la asignación nueva no tiene otra activa |
| A-2 | Trasladar al **entregar** (dentro de `sp_Mensajero_Entregar`) | Descartada: mientras la orden está asignada a Juan la C seguiría a nombre de Pedro (HU-2, HU-3), la tarjeta, la Consulta y el bot leerían la transferencia equivocada, y la entrega desde el panel (D-8 del ADR 019) quedaría sin traslado, con lo que la caja exigiría todo en efectivo |
| A-3 | **Copiar** la C en una fila nueva C de la asignación nueva y dejar la antigua | Descartada: dos C de la misma orden (contra RN-10 y la métrica «0 órdenes con más de 1 pago aplicado vigente»), riesgo de doble conteo en lecturas por `CODIGO_ID` (`fn_SLS_WA_PagoEstado`, Trazabilidad, Verificar). Retirar la antigua exigiría un estado nuevo (prohibido por RN-11) o marcarla «No recibida», que es falso (justo lo que la spec quiere evitar) |
| A-4 | Columna o tabla que liga el pago a la **orden** (`PAGO_APLICADO_ASIGNACION_ID`, `CAJA_PAGO_APLICADO(CODIGO_ID → ASIGNACION_ID vigente)`) sin tocar `ASIGNACION_ID` | Descartada: obliga a cambiar cada consulta que busca la transferencia por asignación: `fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_Registrar` (sello), `fn_Caja_Transferencia_Confirmada`, `sp_Caja_Transferencia_No_Recibida(_Interno)`, `sp_Cierre_Caja_Rehacer`, `fn_Cierre_Caja_Recepciones`, `sp_Cierre_Caja_Transferencias_Verificar`, `fn_Caja_Pago_Metodo`… Son los SP con sello y cuadre del cierre (A-6 del ADR 019). El riesgo de regresión es muy alto para el mismo resultado |
| A-5 | Trasladar con `SESSION_CONTEXT` como permiso del trigger | Descartada: estado oculto y sin auditoría. El evento inmutable es a la vez la prueba y el registro (mismo criterio que A-8 del ADR 019) |
| A-6 | Trigger `AFTER INSERT` en `DELIVERY_ASIGNACION` que traslada solo | Descartada: tabla caliente con muchos escritores heredados (A8 del ADR 018); un fallo del trigger rompería cualquier asignación, también la de envíos |
| A-7 | Liquidación de la orden devuelta al comercio como **anticipo** de la empresa (`EMPRESA_ANTICIPO_MOVIMIENTO`) | Descartada: el anticipo es saldo a favor para cargos, no dinero recolectado; mezcla conceptos y el dueño pidió que entre en la liquidación «como está hoy» |
| A-8 | Liquidar la orden devuelta creando una asignación `RECIBIDA` ficticia | Descartada: finge una entrega, cobraría el envío y `TOTAL − PAGO` en vez del pago aplicado (incorrecto en un pago parcial) |
| A-9 | Desbloquear Recibir también con la transferencia **P** | Descartada por la decisión 5 del dueño (P-1) |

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
| `TIPO` | `CHAR(1) NOT NULL` | `CK IN ('C','T','E','D')`: C = conservado al recibir en almacén, T = trasladado a una asignación, E = aplicado al entregar, D = devuelto al comercio (a liquidación) |
| `DEVOLUCION_ID` | `INT NULL` | obligatorio en C y D |
| `ASIGNACION_ANTERIOR_ID`, `DELIVERY_ANTERIOR_ID` | `INT NULL` | obligatorios en C y T |
| `ASIGNACION_NUEVA_ID`, `DELIVERY_NUEVO_ID` | `INT NULL` | obligatorios en T y E (en E = la asignación que entrega) |
| `METODO_ID` | `INT NULL` | obligatorio en E (`CAJA_PAGO_METODO`) |
| `MONTO` | `DECIMAL(18,2) NOT NULL` | `> 0`; el de la transferencia |
| `REGISTRADO_EN` | `DATETIME2(0) NOT NULL` | `dbo.fn_Cierre_Caja_Ahora()` (hora RD, RN-14) |
| `REGISTRADO_POR_TIPO` | `CHAR(1) NOT NULL` | `CK IN ('U','D')`: U = usuario interno, D = mensajero |
| `REGISTRADO_POR_ID` | `INT NULL` | |
| `REGISTRADO_POR_NOMBRE` | `NVARCHAR(100) NULL` | |

- CK de coherencia por `TIPO` (columnas obligatorias de la tabla anterior).
- Índices: `IX_CAJA_PAGO_APLICADO_EVENTO_TR (TRANSFERENCIA_ID, EVENTO_ID)`, `IX_CAJA_PAGO_APLICADO_EVENTO_CODIGO (CODIGO_ID, EVENTO_ID)`, **`UX_CAJA_PAGO_APLICADO_EVENTO_FINAL (TRANSFERENCIA_ID) WHERE TIPO IN ('E','D')`** (un pago aplicado se aplica o se devuelve una sola vez: idempotencia y RN-9).
- Trigger `TR_CAJA_PAGO_APLICADO_EVENTO_INMUTABLE` `INSTEAD OF UPDATE, DELETE` → `THROW 51432`.
- **Pago aplicado** = fila de `CAJA_TRANSFERENCIA` en `C` con al menos un evento en esta tabla.

**`dbo.ENTREGA_LIQUIDACION`** (existente): columnas nuevas `PAGOS_DEVOLUCION DECIMAL(18,2) NULL` y `CANT_PAGOS_DEVOLUCION INT NULL` (patrón de `SERVICIOS_PREPAGADOS` de la 055). NULL en las liquidaciones anteriores.

**`dbo.CAJA_TRANSFERENCIA`** (existente): **sin columnas nuevas**. Cambia solo el trigger de transiciones (§5.2, objeto 3).

### 5.2 Objetos de la migración 062, uno por uno

Archivos: `mssql_database/Migrations/062_pago_aplicado_devolucion.up.sql` y `.down.sql` (UTF-8 con BOM, CRLF, sin `USE`, batches con `GO`, `SET ANSI_NULLS ON` y `QUOTED_IDENTIFIER ON`, todo repetible). Copia de seguridad antes del `up` en production (gobernanza nivel 3: cambia procedimientos de liquidación y un trigger de dinero). Cada redefinición parte del **último cuerpo vigente**, que se guarda en `Tests/Referencias/<objeto>.pre062.sql`.

| # | Objeto | Acción | Cuerpo base | Cambio |
|---|---|---|---|---|
| 0 | Compuerta | nuevo | — | `THROW 51442` si falta `CAJA_PAGO_METODO` o `fn_Caja_Pago_Metodo` (058), `sp_Devolucion_Recibibles_Mensajero` (053), el parámetro `@ENVIO_NACIONAL_NO_COBRADO` de `sp_Entrega_Liquidacion_Insertar` (057) o `sp_Orden_Bloquear_Interno` (048) |
| 1 | `CAJA_PAGO_APLICADO_EVENTO` + índices + trigger 51432 | nuevo | — | §5.1 |
| 2 | `ENTREGA_LIQUIDACION.PAGOS_DEVOLUCION`, `CANT_PAGOS_DEVOLUCION` | nuevo | — | `IF COL_LENGTH ... IS NULL ALTER TABLE ... ADD` |
| 3 | `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` | redefinido | 044 | §5.3.1 |
| 4 | `fn_Orden_Pago_Aplicado(@CODIGO_ID INT)` | nuevo (TVF en línea) | — | §5.3.3 |
| 5 | `fn_Caja_Pago_Metodo` | redefinido | 058 | Mismas columnas en el mismo orden; añade al final `PAGO_APLICADO BIT` (la C de la asignación tiene eventos), `PAGO_APLICADO_MONTO DECIMAL(18,2)` (`min(monto, SALDO)`, 0 si no hay) y `POR_COBRAR DECIMAL(18,2)` (`SALDO − PAGO_APLICADO_MONTO`, mínimo 0). La regla de `COBRO_*` (§2.7 del ADR 019) **no cambia** |
| 6 | `sp_Caja_Pago_Aplicado_Trasladar_Interno` | nuevo | — | §5.3.4 |
| 7 | `sp_Devolucion_Recibir_Almacen` | redefinido | 048 | §5.3.2 |
| 8 | `sp_Devolucion_Recibibles_Mensajero` | redefinido | 053 | `RECIBIBLE = 0` solo con P; `MOTIVO_NO_RECIBIBLE` = texto de HU-6; columnas al final `PAGO_APLICADO DECIMAL(18,2) NULL` (monto de la C de su asignación) |
| 9 | `sp_Devolucion_Almacen_Listar` | redefinido | 048 | Vista R: al final `TR_ESTADO CHAR(1) NULL` (P o C de la asignación de quien pidió), `TR_MONTO`. Vista A: al final `PAGO_APLICADO`, `POR_COBRAR`, `PAGO_CONFIRMADO_EN` (de `fn_Orden_Pago_Aplicado`) |
| 10 | `sp_Factura_Funciones_Asignacion` | redefinido | 048 | FUNCION 1, rama DELIVERY: tras el `INSERT` de la asignación lee su `CODIGO_ID` (`OUTPUT inserted.CODIGO_ID`), llama a objeto 6 y añade al mensaje «El pago aplicado de RD$ X pasa con la orden.» FUNCION 2 y 3 sin cambios. Parámetro nuevo al final `@PAGO_APLICADO DECIMAL(18,2) = NULL OUTPUT` |
| 11 | `sp_Factura_Delivery_Envios_Asignacion_Masiva` | redefinido | 048 | Rama DELIVERY: el `INSERT` de `DELIVERY_ASIGNACION` guarda `inserted.CODIGO_ID, inserted.NFACTURA` en `@nuevas`; para cada una con pago aplicado en espera (`fn_Orden_Pago_Aplicado ... UBICACION = 'ALMACEN'`, en orden ascendente de factura, el mismo de los candados) llama a objeto 6. Devuelve un segundo conjunto de resultados `trasladados` (NFACTURA, PAGO_APLICADO), después del de omitidas, que no cambia de forma (ver §5.6 E3) |
| 12 | `sp_Mensajero_Facturas` | redefinido | 048 | Columnas al final: `PAGO_APLICADO DECIMAL(18,2) NULL`, `POR_COBRAR DECIMAL(18,2)` (= `COBRAR_CLIENTE` sin pago aplicado). `COBRAR_CLIENTE` no cambia (compatibilidad) |
| 13 | `sp_Mensajero_Entregar` | redefinido | 058 | §5.3.5 |
| 14 | `sp_Devolucion_Devolver_Comercio` | redefinido | 048 | §5.3.6 |
| 15 | `fn_Liquidacion_Pagos_Devolucion(@EMPRESA_ID INT, @FECHA_CORTE DATE, @CP VARCHAR(30))` | nuevo (TVF en línea) | — | §6.6 |
| 16 | `sp_Entrega_Domicilio_Liquidacion_Resumida` | redefinido | 057 | §6.6 |
| 17 | `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` | redefinido | 055 | §6.6 |
| 18 | `sp_Entrega_Liquidacion_Insertar` | redefinido | 057 | §6.6 |
| 19 | `sp_Entrega_Liquidacion_Lista_Imprimir` (055) y `sp_Entrega_Liquidacion_Obtener` (057) | redefinidos | 055 / 057 | Filas `TIPO = 'DEVUELTA'` en el detalle impreso y columnas `PAGOS_DEVOLUCION`, `CANT_PAGOS_DEVOLUCION` al final |
| 20 | `sp_Orden_Pago_Aplicado_Lista(@CODIGO_IDS NVARCHAR(MAX))` | nuevo | — | `STRING_SPLIT` con `TOP (500)` y `TRY_CONVERT(INT)` > 0 (patrón 058); `CROSS APPLY fn_Orden_Pago_Aplicado`. Solo lectura, `READ COMMITTED` |
| 21 | Poscondición | nuevo | — | `THROW 51442` si falta algún objeto o la columna `PAGO_APLICADO` en `fn_Caja_Pago_Metodo` |

**Lo que la 062 no toca (verificado que no hace falta):** `fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_*`, `fn_Caja_Transferencia_Confirmada`, `fn_Caja_Transferencia_Por_Confirmar`, `sp_Caja_Transferencia_Confirmar`, `sp_Caja_Transferencia_No_Recibida(_Interno)`, `sp_Cierre_Caja_*`, `fn_Cierre_Caja_*`, `sp_Mensajero_Entregas`, `sp_Mensajero_Entregadas_Caja`, `sp_Caja_Pago_Metodo_Lista` (usa `PM.*` y hereda las columnas nuevas), `sp_SLS_Factura_Delivery_Asignacion_Entregar`, `fn_Factura_Bloqueos_Asignacion`, `fn_SLS_WA_PagoEstado`, `sp_Entrega_Liquidacion_Anular` ([Seguro] ya libera `FACTURA_DELIVERY.NLIQUIDACION` de toda factura de la liquidación, 057:758), `CAJA_PAGO_METODO` y sus triggers, `TR_CAJA_TRANSFERENCIA_INCIDENCIA`, `CK_CIERRE_CAJA_AUDITORIA_ACCION`.

### 5.3 Contratos de los objetos SQL

#### 5.3.1 `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` (062)
`AFTER UPDATE`. Una fila es válida si cumple **una** de dos ramas:
- **Transición (como 044):** `(D.ESTADO='P' AND I.ESTADO IN ('C','N')) OR (D.ESTADO='C' AND I.ESTADO='N')`, con todas las columnas inmutables de hoy iguales (incluidas `ASIGNACION_ID` y `DELIVERY_ID`).
- **Traslado (nueva):** `D.ESTADO='C' AND I.ESTADO='C' AND I.ASIGNACION_ID <> D.ASIGNACION_ID`; todas las demás columnas iguales (incluidas las de confirmación); y además:
  - el **último** evento de la transferencia (`MAX(EVENTO_ID)`) es `TIPO='T'` con `ASIGNACION_ANTERIOR_ID = D.ASIGNACION_ID`, `ASIGNACION_NUEVA_ID = I.ASIGNACION_ID` y `DELIVERY_NUEVO_ID = I.DELIVERY_ID`;
  - no existe `DELIVERY_ASIGNACION` con `CODIGO_ID = D.ASIGNACION_ID`;
  - existe `DELIVERY_ASIGNACION` con `CODIGO_ID = I.ASIGNACION_ID`, `TIPO='DELIVERY'`, `RTRIM(ESTADO)='ASIGNADA'`, la misma `NFACTURA` y la misma `EMPRESA_ID`;
  - no existe `CAJA_RECEPCION_ORDEN` de `D.ASIGNACION_ID`.

Errores: C→C con cambio de asignación que no cumple → `THROW 51433` «El pago aplicado solo se traslada al asignar la orden desde el almacén.»; cualquier otra violación → 51188 (texto de hoy).

#### 5.3.2 `sp_Devolucion_Recibir_Almacen` (062)
Firma de hoy + `@PAGO_APLICADO DECIMAL(18,2) = NULL OUTPUT` al final.
1. Pasos 1–3 de hoy (validación, candado `SLS_ORDEN`, devolución `PENDIENTE ALMACEN`, asignación ASIGNADA de quien pidió con `UPDLOCK, HOLDLOCK`).
2. Lee la transferencia activa de **esa** asignación con `UPDLOCK, HOLDLOCK` (serializa con Confirmar y «No recibida», que bloquean la misma fila).
   - `P` → `ROLLBACK`, `@CODIGO='DEV_TRANSFERENCIA_POR_CONFIRMAR'`, `@MENSAJE` = «La orden {N.º} tiene una transferencia por confirmar. Confírmala o márcala No recibida en Pagos por confirmar; si la confirmas, se conservará como pago aplicado.» (HU-6).
   - `C` → continúa y recuerda `TRANSFERENCIA_ID`, `MONTO`.
3. `UPDATE`/`DELETE` de hoy (la asignación se borra; la C queda en espera).
4. Si hay C: `INSERT CAJA_PAGO_APLICADO_EVENTO` (`TIPO='C'`, `DEVOLUCION_ID`, `ASIGNACION_ANTERIOR_ID`, `DELIVERY_ANTERIOR_ID = @DEL`, `MONTO`, usuario) + `SLS_WA_EVENTO` **E65** (`{transferenciaId, monto, devolucionId, mensajeroDevolucion}`, `CLAVE_IDEMP = 'pagoaplicado:<eventoId>:E65'`) para todas las órdenes (criterio D-10 del ADR 019).
5. Evento `RECIBIDA_ALMACEN` de hoy. `COMMIT`.
6. Mensaje: el de hoy + (con C) « El pago aplicado de RD$ {monto} se conserva y pasará al mensajero que entregue la orden.»; `@PAGO_APLICADO = monto`.

Códigos: los de hoy (`VALIDACION`, `DEV_NO_ENCONTRADA`, `CONFLICTO`, `DEV_ESTADO_CAMBIO`, `DEV_ORDEN_NO_COINCIDE`, `ERROR`) + `DEV_TRANSFERENCIA_POR_CONFIRMAR`. Una C sin incidencia es la única forma posible (las incidencias solo existen en `E. CLIENTE`).

#### 5.3.3 `fn_Orden_Pago_Aplicado(@CODIGO_ID)`
Una fila como máximo: la `CAJA_TRANSFERENCIA` más reciente con `CODIGO_ID = @CODIGO_ID`, `ESTADO = 'C'` y al menos un evento.

| Columna | Significado |
|---|---|
| `CODIGO_ID`, `NFACTURA`, `EMPRESA_ID` | orden |
| `TRANSFERENCIA_ID`, `MONTO`, `CONFIRMADA_EN`, `CONFIRMADA_POR` (nombre), `CON_COMPROBANTE` | la transferencia original |
| `ASIGNACION_ID`, `DELIVERY_ID`, `MENSAJERO` | dónde está ahora (NULL en el almacén) |
| `UBICACION` | `ALMACEN` (sin asignación viva y último evento C, o asignación quitada), `ASIGNADA`, `ENTREGADA` (E. CLIENTE sin recepción), `RECIBIDA` (con `CAJA_RECEPCION_ORDEN`), `COMERCIO` (último evento D) |
| `SALDO`, `POR_COBRAR` | `TOTAL − PAGO` (mínimo 0) y `SALDO − min(MONTO, SALDO)` |
| `ULTIMO_EVENTO`, `ULTIMO_EVENTO_EN` | para el Historial y la Consulta |
| `LIQUIDACION_ID` | `FACTURA_DELIVERY.NLIQUIDACION` si `UBICACION = 'COMERCIO'` y ya está liquidada |

#### 5.3.4 `sp_Caja_Pago_Aplicado_Trasladar_Interno`
Parámetros: `@ASIGNACION_ID INT` (la nueva), `@USUARIO_ID INT`, `@USUARIO_NOMBRE NVARCHAR(100) = NULL`, `@R_TRANSFERENCIA_ID INT = NULL OUTPUT`, `@R_MONTO DECIMAL(18,2) = NULL OUTPUT`.
1. `@@TRANCOUNT = 0` → `THROW 51189` (uso interno: quien llama abre la transacción y ya tiene el candado `SLS_ORDEN`). **No** toma `CAJA_RECEPCION|DELIVERY|id`: evita el cruce con `sp_Mensajero_Entregar`, que toma ese candado antes que el de la orden (§7.3).
2. Lee la asignación nueva (`TIPO='DELIVERY'`, ASIGNADA) y su factura (`NFACTURA` + `EMPRESA_ID` → `CODIGO_ID`). No existe → `THROW 51433`.
3. Candidatas con `UPDLOCK, HOLDLOCK`: `CAJA_TRANSFERENCIA` con `CODIGO_ID`, `ESTADO='C'`, `ASIGNACION_ID <> @ASIGNACION_ID`, sin asignación viva, sin `CAJA_RECEPCION_ORDEN` y con eventos. 0 → sale sin hacer nada (`@R_* = NULL`). Más de 1 → `THROW 51434` «La orden {N.º} tiene más de un pago confirmado en espera. Revísala en Caja antes de asignarla.»
4. `INSERT` evento `T` y `UPDATE CAJA_TRANSFERENCIA SET ASIGNACION_ID = @ASIGNACION_ID, DELIVERY_ID = <mensajero nuevo> WHERE TRANSFERENCIA_ID = @id AND ESTADO = 'C' AND ASIGNACION_ID = <anterior>`; `@@ROWCOUNT <> 1` → 51433.
5. `SLS_WA_EVENTO` **E66** (`{transferenciaId, monto, asignacionAnterior, asignacionNueva, mensajeroNuevo}`).

#### 5.3.5 `sp_Mensajero_Entregar` (062)
Misma firma que la 058 (parámetros al final con valores por defecto, salida `@MENSAJE`, `@RESULTADO`, `@CODIGO`). Cambios sobre el texto 058, en orden:
1. Tras leer la asignación y el saldo: `@AP_ID`, `@AP_MONTO` = la C de `@ASIG` **con evento T a esta asignación** (pago aplicado). `@APLICADO = min(@AP_MONTO, @SALDO)`; `@POR_COBRAR = @SALDO − @APLICADO`.
2. Rama ya `E. CLIENTE` (reintento): además de lo de hoy, si el método registrado tiene `TRANSFERENCIA_ID = @AP_ID` y `@METODO` es NULL o `E` → `YA_ENTREGADA` con `@RESULTADO = 1`.
3. Con pago aplicado:
   - `@POR_COBRAR = 0` → no se exige método (`@METODO` se ignora).
   - `@POR_COBRAR > 0` y `@METODO` NULL → `METODO_REQUERIDO`.
   - `@POR_COBRAR > 0` y `@METODO IN ('T','M')` → `ROLLBACK`, `@CODIGO='METODO_SOLO_EFECTIVO'`, `@MENSAJE` = «Esta orden ya tiene un pago aplicado de RD$ {A}. La diferencia de RD$ {X} se cobra en efectivo.»
4. `UPDATE` de estado de hoy.
5. Registro del método (en lugar de la tabla §2.4 del ADR 019 cuando hay pago aplicado): `@POR_COBRAR = 0` → `METODO='T'`, `EFECTIVO=0`, `TRANSFERENCIA=@SALDO`; si no → `METODO='M'`, `EFECTIVO=@POR_COBRAR`, `TRANSFERENCIA=@APLICADO`. `TRANSFERENCIA_ID = @AP_ID`. **No** llama a `Informar`. Sin incidencia (la C no es «por confirmar»).
6. Evento `E` (`METODO_ID`, `ASIGNACION_NUEVA_ID=@ASIG`, `DELIVERY_NUEVO_ID=@DELIVERY_ID`) + E61 (como hoy) + **E67** (`{transferenciaId, monto, metodoId, porCobrar}`).
7. Todos los conjuntos de resultados (éxito, reintento, `METODO_REQUERIDO`, `MONTO_INVALIDO`) añaden al final `POR_COBRAR DECIMAL(18,2)`, `PAGO_APLICADO DECIMAL(18,2) NULL`, `PAGO_APLICADO_ID INT NULL`.
8. `CATCH`: lo de hoy; además 2601/2627 sobre `UX_CAJA_PAGO_APLICADO_EVENTO_FINAL` → se trata como reintento (relee y responde como el paso 2).

Sin pago aplicado el comportamiento es **idéntico** a la 058 (prueba de regresión S-14).

#### 5.3.6 `sp_Devolucion_Devolver_Comercio` (062)
Firma de hoy + `@PAGO_APLICADO DECIMAL(18,2) = NULL OUTPUT` al final. Tras las validaciones de hoy y antes del `COMMIT`: si `fn_Orden_Pago_Aplicado(CODIGO_ID).UBICACION = 'ALMACEN'` → evento `D` + **E68** (`{transferenciaId, monto, devolucionId, persona}`). Mensaje: el de hoy + « El pago aplicado de RD$ {monto} queda en SLS y entra en la liquidación de {comercio}.» No se bloquea (decisión 6). Códigos: los de hoy.

### 5.4 `down` de la 062
1. Compuerta `THROW 51443` si hay filas en `CAJA_PAGO_APLICADO_EVENTO` o alguna liquidación con `PAGOS_DEVOLUCION` no NULL: «La 062 ya tiene datos; restaure la copia o haga una migración correctiva» (patrón de los `down` de 043, 044 y 058).
2. Restaura con `CREATE OR ALTER` los textos `pre062` (en este orden, para no dejar referencias rotas a `fn_Orden_Pago_Aplicado`): `sp_Entrega_Liquidacion_Obtener`, `sp_Entrega_Liquidacion_Lista_Imprimir`, `sp_Entrega_Liquidacion_Insertar`, `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista`, `sp_Entrega_Domicilio_Liquidacion_Resumida`, `sp_Devolucion_Devolver_Comercio`, `sp_Mensajero_Entregar`, `sp_Mensajero_Facturas`, `sp_Factura_Delivery_Envios_Asignacion_Masiva`, `sp_Factura_Funciones_Asignacion`, `sp_Devolucion_Almacen_Listar`, `sp_Devolucion_Recibibles_Mensajero`, `sp_Devolucion_Recibir_Almacen`, `fn_Caja_Pago_Metodo`, `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` (044).
3. `DROP` de `sp_Orden_Pago_Aplicado_Lista`, `fn_Liquidacion_Pagos_Devolucion`, `sp_Caja_Pago_Aplicado_Trasladar_Interno`, `fn_Orden_Pago_Aplicado`, trigger e índices y tabla `CAJA_PAGO_APLICADO_EVENTO`.
4. `DROP COLUMN` de `ENTREGA_LIQUIDACION.PAGOS_DEVOLUCION` y `CANT_PAGOS_DEVOLUCION` (la compuerta ya garantizó que están vacías).

### 5.5 Códigos de error y de resultado

| Nº / código | `ReglaNegocioException.CodigoDeNumero` | Texto |
|---|---|---|
| 51432 | `PAGO_APLICADO_INMUTABLE` | El historial del pago aplicado no se modifica ni se borra. |
| 51433 | `PAGO_APLICADO_TRASLADO_INVALIDO` | El pago aplicado solo se traslada al asignar la orden desde el almacén. |
| 51434 | `PAGO_APLICADO_DUPLICADO` | La orden {N.º} tiene más de un pago confirmado en espera. Revísala en Caja antes de asignarla. |
| 51442 / 51443 | compuertas up / down | — |
| `DEV_TRANSFERENCIA_POR_CONFIRMAR` (cadena, `@CODIGO`) | — | texto de HU-6 (§5.3.2) |
| `METODO_SOLO_EFECTIVO` (cadena, `@CODIGO`) | — | §5.3.5 paso 3 |
| `PAGO_APLICADO_DUPLICADO` (cadena en Asignar) | — | `sp_Factura_Funciones_Asignacion` captura 51434 en su `CATCH` y devuelve ese `@CODIGO` con el texto (en vez del genérico); la masiva lo pone como omitida `GRUPO='PAGO_APLICADO'` antes de asignar (pre-chequeo en el mismo `WHERE` de omitidas) |

`backend-dev` confirma con `git grep` en `origin/development` que 51432–51434, 51442–51443 y E65–E68 siguen libres (si no, toma los siguientes libres del mismo rango y lo anota).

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

**E2. `GET /Almacen_Devoluciones/Listar`** (modificado, compatible): vista `R` añade `transferenciaEstado: "POR_CONFIRMAR"|"CONFIRMADA"|null` y `transferenciaMonto`; vista `A` añade `pagoAplicado`, `porCobrar`, `pagoConfirmadoEn` (ISO, hora RD). **`POST /Almacen_Devoluciones/Devolver_Comercio`**: `data` añade `pagoAplicado: number|null`.

**E3. `POST /Factura_Asignacion/Factura_Funciones_Asignacion`** y **`.../Factura_Delivery_Envios_Asignacion_Masiva`** (modificados): **403** si la sesión no es personal interno con `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO` (D-5). Individual: añade `pagoAplicado: number|null` y `codigo` admite `PAGO_APLICADO_DUPLICADO`. Masiva: añade `trasladados: [ { "nFactura": "K-FD19101057", "pagoAplicado": 1000.00 } ]` y `omitidas.pagoAplicado: [ { "nFactura": "", "codigo": "PAGO_APLICADO_DUPLICADO" } ]`. `CD_Factura_Asignacion` lee los traslados como segundo conjunto (`QueryMultiple`) **solo** tras el de omitidas, que no cambia de forma.

**E4. `GET /Mensajero/Facturas`** (modificado, compatible): cada elemento de `data` añade `PAGO_APLICADO: number|null` y `POR_COBRAR: number`. La hoja «Entregar» se abre si `POR_COBRAR > 0` (antes, `COBRAR_CLIENTE > 0`).

**E5. `POST /Mensajero/Entregar`** (modificado; contrato del ADR 019 E1 más):
```json
{
  "codigoAñade": ["METODO_SOLO_EFECTIVO"],
  "dataAñade": {
    "porCobrar": { "type": "number", "minimum": 0 },
    "pagoAplicado": { "type": ["number", "null"] },
    "pagoAplicadoId": { "type": ["integer", "null"] }
  }
}
```
Con `METODO_SOLO_EFECTIVO`, `data` trae `porCobrar` y `pagoAplicado` para repintar la hoja. `ReglasMetodoPago` en C# solo valida formato; la regla del pago aplicado la decide el SP (el C# no conoce el monto aplicado sin otra consulta).

**E6. `GET /WhatsAppBot/Pagos_Aplicados?codigoIds=1,2,3`** (nuevo; `AccionPanelBot.PagoMetodos`, personal interno, mismo permiso que `Pago_Metodos`)
```json
{
  "response200": {
    "success": true,
    "data": [ { "CodigoId": 0, "NFactura": "", "TransferenciaId": 0, "Monto": 0, "ConfirmadaEn": "", "ConfirmadaPor": "",
                "Ubicacion": "ALMACEN|ASIGNADA|ENTREGADA|RECIBIDA|COMERCIO", "Mensajero": null, "Saldo": 0, "PorCobrar": 0,
                "UltimoEvento": "C|T|E|D", "UltimoEventoEn": "", "LiquidacionId": null } ]
  },
  "errores": ["VALIDACION (lista vacía, más de 500 ids o no numéricos)", "403"]
}
```

**E7. `GET /WhatsAppBot/Pago_Metodos`, `POST /Cierre_Caja/Caja_Recepcion_Consultar`, `.../Cierre_Caja_Transferencias_Verificar`** (modificados, compatibles): cada elemento de `pagos` / cada fila añade `pagoAplicado: bool` (de `fn_Caja_Pago_Metodo.PAGO_APLICADO`) y el texto `origen` pasa a «Pago aplicado de una devolución» cuando es verdadero (`ReglasMetodoPago.TextoOrigen` con un parámetro nuevo). La fecha mostrada es `CONFIRMADA_EN` original (no cambia en el traslado).

**E8. Liquidación** (`Entrega_LiquidacionController`, acciones de hoy de vista previa, guardar, imprimir y obtener; modificadas, compatibles): el resumen añade `PAGOS_DEVOLUCION` y `CANT_PAGOS_DEVOLUCION`; el detalle añade filas `TIPO = "DEVUELTA"`, `CONCEPTO = "PAGO_DEVOLUCION"`, `ENVIO = 0`, `TOTAL = monto`; guardar acepta `pagosDevolucion: number|null` (si viene, el SP lo compara: 51101 si cambió).

Error de red o 500 en cualquier endpoint: mensaje genérico de `TraductorErroresSql`, como hoy.

---

## 6. Impacto por área

### 6.1 Recepción («Recibir dinero»)
[Seguro] Sin cambios de SP. Tras el traslado, la C cuelga de la asignación de Juan: `fn_Caja_Recepcion_Ordenes.TR_CONFIRMADA` la descuenta (efectivo exigido = saldo − pago aplicado), `sp_Caja_Recepcion_Registrar` crea el cobro `T` a nombre de Juan y el sello incluye `TR_CONFIRMADA` como hoy. Pedro no tiene asignación de esa orden: no aparece en su recepción (HU-2). Cambio visible: la celda de origen dice «Pago aplicado de una devolución» (E7).
«Recibir todas» (053): la devolución con C pasa a ser recibible; con P muestra el texto de HU-6.

### 6.2 Cierre de caja
[Seguro] Sin cambios de SP. El cobro `T` de la recepción de Juan entra en el cierre del día de esa recepción, una sola vez (HU-4 E3, RN-5). Antes de entregarse y recibirse no hay cobro, así que no entra en ningún cierre (HU-2 E2). «Verificar con el banco» muestra el origen nuevo y la fecha de confirmación original (HU-10).

### 6.3 «Mi dinero» e Historial del mensajero
[Seguro] Sin cambios de SP: `sp_Mensajero_Entregas` (058) usa `fn_Caja_Pago_Metodo.COBRO_*`, que con el método `T`/`M` registrado da Transferencia = pago aplicado y Efectivo = diferencia; ya recibida, usa lo que dio la caja. Pedro no tiene la asignación (borrada al recibir en almacén): nada suma ni se le exige. La tarjeta «Por entregar» muestra «Pago aplicado (transferencia) RD$ A» y «Pendiente RD$ X» (E4), sin botones para cambiarlo.

### 6.4 Pregunta de forma de pago al entregar
| Pago aplicado | Hoja «Entregar» | Método registrado |
|---|---|---|
| Cubre el saldo | No se abre (como una orden sin saldo); el botón entrega directo con el aviso «Pagada con el pago aplicado de RD$ A» | `T`, transferencia = saldo |
| Parcial | Se abre con una sola opción marcada «Cobré RD$ X en efectivo» y el resumen «Pago aplicado RD$ A + efectivo RD$ X = RD$ total» (D-1) | `M`, efectivo = X, transferencia = A |
| Ninguno | Como hoy (ADR 019) | Como hoy |

Si el JS antiguo envía `TRANSFERENCIA` o `MIXTO`, el servidor responde `METODO_SOLO_EFECTIVO` y nada cambia.

### 6.5 «No recibida» posterior
[Seguro] Sin cambios: tras el traslado, `sp_Caja_Transferencia_No_Recibida` busca la recepción por la asignación de la C, que es la de quien entregó. Si ya se recibió, el cobro `T` pasa a efectivo en la recepción de Juan y la diferencia queda a su nombre (P-3, RN-13: solo administrador, Rehacer si está en un cierre). En el almacén o devuelta al comercio: 51415 (D-4).

### 6.6 Liquidación de la empresa
- **Orden entregada con pago aplicado:** [Seguro] sin cambios; su asignación de Juan llega a `RECIBIDA` y entra con `TOTAL − PAGO` como cualquier orden (HU-4 E3).
- **Orden devuelta al comercio con pago aplicado (decisión 6):** bloque nuevo.
  - `fn_Liquidacion_Pagos_Devolucion(@EMPRESA_ID, @FECHA_CORTE, @CP)` devuelve `CODIGO_ID, NFACTURA, FECHA, CLIENTE, DIRECCION, TRANSFERENCIA_ID, MONTO` de las órdenes con `FACTURA_DELIVERY.EMPRESA_ID = @EMPRESA_ID`, `RTRIM(ESTADO_TEXTO) = 'DEVUELTA AL COMERCIO'`, `FECHA_D <= @FECHA_CORTE`, `NLIQUIDACION` y `NFACTURA_SLS` vacíos, `(@CP IS NULL OR CP_LIQUIDACION = @CP)`, y una C de esa orden cuyo último evento es `D`. `MONTO = min(T.MONTO, TOTAL − PAGO)`. Une por `CODIGO_ID` (sin la ambigüedad de `NFACTURA` entre empresas).
  - `_Resumida`: `@Dev_Total`, `@Dev_Cant` con `@CP = NULL`; `TOTAL_ENTREGAR = (lo de hoy) + @Dev_Total`; columnas nuevas al final `PAGOS_DEVOLUCION`, `CANT_PAGOS_DEVOLUCION`. `TOTAL`, `PAGO`, `TOTAL_RECOLECTADO` y `CantidadPaquetes` **no cambian** (se mantiene `TOTAL_RECOLECTADO = TOTAL − PAGO`, D-2).
  - `_Resumida_Lista`: tercer `UNION ALL` con `TIPO = 'DEVUELTA'`, `CONCEPTO = 'PAGO_DEVOLUCION'`, `ENVIO = 0`, `TOTAL = MONTO`, `FACTURA_PAGADA = 0`, `SERVICIO_PREPAGADO = 0`; y la reserva `UPDATE FACTURA_DELIVERY SET CP_LIQUIDACION = @Cp` por `CODIGO_ID` de la función.
  - `_Insertar`: parámetro nuevo al final `@PAGOS_DEVOLUCION DECIMAL(18,2) = NULL`; `@Dev_Total` con `@CP = @CpLiquidacion_Valor`; `@Real_Total_Entregar += @Dev_Total`; la base del anticipo pasa a `fn_Liquidacion_Anticipo_Calcular(@Real_Total_Recolectado + @Dev_Total, @Cargos, @Deuda, @Saldo, @Prep_Total)` (el dinero de la devolución es dinero que SLS tiene de la empresa); compara `@PAGOS_DEVOLUCION` si no es NULL (51101); guarda `PAGOS_DEVOLUCION`, `CANT_PAGOS_DEVOLUCION`; marca `NLIQUIDACION` y limpia `CP_LIQUIDACION` de esas facturas por `CODIGO_ID`. La aplicación anterior (sin parámetros de anticipo) se rechaza con 51105 si `@Dev_Total > 0` (mismo patrón que `@Prep_Total`).
  - `_Anular`: [Seguro] sin cambios; ya libera `NLIQUIDACION` de toda factura de la liquidación.
  - C#: `CalculoAnticipo.Calcular` y `PresentacionLiquidacion` suman `PAGOS_DEVOLUCION` a la base del cálculo y muestran la línea «Pagos de clientes en órdenes devueltas al comercio (N): RD$ X». [Probable] Ningún JS recalcula `TOTAL_RECOLECTADO` como `TOTAL − PAGO` del detalle; `frontend-dev` lo comprueba en `Entrega_Liquidacion.js` y `Entrega_Liquidacion_Registrar.js` y separa las filas `DEVUELTA` en la tabla y en la impresión.

### 6.7 Devolver al comercio
No se bloquea. El modal muestra antes de confirmar «Esta orden tiene un pago aplicado de RD$ X. SLS se queda con el pago y entrará en la liquidación de {comercio}.» El estado de la orden (`DEVUELTA AL COMERCIO`), de la devolución y de `FACTURA_API` es el de hoy (RN-11). La orden liquidada queda bloqueada para edición por la regla de la 054 (`NLIQUIDACION`).

### 6.8 Bot de WhatsApp (HU-9, Should, D-7)
- [Seguro] Ningún texto cambia (decisión 7, P-4).
- [Seguro] `fn_SLS_WA_PagoEstado` ya da `CONFIRMADO` durante todo el ciclo: en el almacén por `SLS_WA_PAGO_CONFIRMACION` (si se confirmó desde la cola, el bot o la recepción) y, tras el traslado, por la fila C de la asignación viva. El comprobante sigue en el Historial y no vuelve a «Pagos por confirmar», porque `fn_Caja_Transferencia_Por_Confirmar` excluye la orden con `SLS_WA_PAGO_CONFIRMACION` o con fila en la asignación viva (HU-9 E2).
- [Especulando] Si el bot pregunta la forma de pago o envía las cuentas por `FACTURA_PAGADA` (`TOTAL ≤ PAGO`, 022/025/038) sin mirar `PAGO_ESTADO`, una orden con pago aplicado total recibiría la pregunta. Tarea B-9: prueba C# que reproduce el caso. Si falla, la regla pura `ReglasPagoBot.SinCobroPendiente(orden) = FacturaPagada || (PagoEstado == "CONFIRMADO" && PagoAplicadoCubre)` necesita la columna `PAGO_APLICADO_CUBRE` en el SP de contexto del bot. Por D-7, ese cambio iría en un issue aparte.

### 6.9 Consulta de entregas, Asignación e Historial
- Consulta (`Home_A_F_D_Consulta.js`): carga por lotes `Pagos_Aplicados` (E6) junto a `Pago_Metodos`; columna «Pago» con el chip «Pago aplicado RD$ A» y «Por cobrar RD$ X»; filtro en pastilla «Con pago aplicado de devolución» (HU-10 E2).
- Asignación (`Home_A_F_D_Asignacion.js`): mismas cifras en la fila de la orden; tras asignar, el aviso usa el `message` del servidor (ya incluye el traslado).
- Historial de la orden (`WA_Traza.js`): manejadores E65 «Pago aplicado conservado al recibir en almacén», E66 «Pago aplicado trasladado a {mensajero}», E67 «Pago aplicado al entregar ({mensajero})», E68 «Pago aplicado a la liquidación por devolución al comercio», con monto, usuario, fecha y hora del servidor (RN-14, HU-7). Familia cian, icono `fa-receipt`, en el filtro «Pagos».

---

## 7. Seguridad, concurrencia e idempotencia

### 7.1 Autorización
| Acción | Controlador | Base de datos |
|---|---|---|
| Recibir en almacén / Devolver al comercio | `EsAdministrador()` como hoy | candado `SLS_ORDEN`; la C se lee con `UPDLOCK` |
| Asignar individual y masiva | **nuevo en el servidor (D-5):** interno + `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO`; si no, 403 | traslado solo con evento válido (trigger 51433) |
| Entregar | `MensajeroDeLaSesion()` como hoy; el mensajero sale de la sesión | el SP comprueba que la asignación más reciente es suya (HU-8 E2) |
| Ver pago aplicado (E6) | `EsInterno()` (`AccionPanelBot.PagoMetodos`) | solo lectura |
| Confirmar / «No recibida» | como hoy (`fn_Caja_Transferencia_Puede_Confirmar`; C→N solo administrador) | como hoy |
| Mensajero, empresa o sin sesión | ninguna ruta cambia el pago aplicado: no hay endpoint que lo modifique; `Pago_Transferencia_Informar` ya no existe (D-9 del ADR 019) | trigger: ni `UPDATE` directo ni `DELETE` (51188/51433/51432) |

### 7.2 Validación de entradas
Ids `> 0`; `codigoIds` solo enteros y como máximo 500; `nfactura` con `CN_Mensajero.Limpiar_Factura`; `metodo` en lista cerrada; montos los decide el servidor (el cliente no envía el pago aplicado). Todo con parámetros Dapper, sin SQL dinámico. Textos escapados (`MJ_Esc`, `esc`). Sin secretos nuevos.

### 7.3 Concurrencia
- **Recibir contra Confirmar/«No recibida»:** ambos bloquean la fila de `CAJA_TRANSFERENCIA` (`UPDLOCK, HOLDLOCK`). Si gana la N, se recibe sin pago aplicado (HU-6 E3). Si gana Recibir, la asignación ya no existe y la N responde 51415.
- **Asignar contra Asignar:** candado `SLS_ORDEN` (masiva en orden ascendente, ADR 018) + `UPDLOCK` de la C. Si dos aciertan a la vez, el trigger rechaza la segunda (el último evento ya no coincide).
- **Asignar contra Entregar:** el traslado no toma `CAJA_RECEPCION|DELIVERY|id` (Entregar lo toma antes que `SLS_ORDEN`; tomarlo después en Asignar abriría un ciclo). La recepción no ve órdenes ASIGNADAS, así que no hace falta.
- **Doble toque al entregar:** `UX_CAJA_PAGO_METODO_ENTREGA` (058) + `UX_CAJA_PAGO_APLICADO_EVENTO_FINAL` → `YA_ENTREGADA` idempotente.
- **Liquidación:** el bloque nuevo vive dentro de la transacción y del candado por empresa de `_Insertar` (`sp_Empresa_Anticipo_Bloquear`) y de la reserva por `CP_LIQUIDACION`, como el resto.

### 7.4 «Como hoy» garantizado
| Área | Garantía |
|---|---|
| Estados (RN-11) | Ningún objeto nuevo escribe `ESTADO_TEXTO`, `DELIVERY_ASIGNACION.ESTADO`, `DELIVERY_DEVOLUCION.ESTADO`, `FACTURA_API.ESTADO` ni `CAJA_TRANSFERENCIA.ESTADO`. El traslado deja `ESTADO='C'` |
| Órdenes sin pago aplicado | Recibir con C es el único cambio de comportamiento; sin transferencia, P, N o sin eventos, todo es igual (regresión S-14, S-15, S-22) |
| Pago adelantado | Nada escribe `FACTURA_DELIVERY.PAGO` |
| Ganancia del mensajero | Sin cambios (fuera de alcance) |

---

## 8. Plan de implementación

Rama sugerida `feat/287-pago-aplicado-devolucion` desde `development` (tras `git pull --tags`). Sin commit ni push sin autorización del dueño.

### 8.1 `backend-dev` (backend, SQL y C#)
- **B-0** `git pull --tags`; confirmar con `git show origin/development:<ruta>` que la última migración es la 061 y que los cuerpos base de §5.2 (044, 048, 053, 055, 057, 058) son los vigentes; confirmar libres 51432–51434, 51442–51443 y E65–E68.
- **B-1** Script de solo lectura `mssql_database/tests/062_pago_aplicado_previa.sql`: (a) órdenes con devolución `PENDIENTE ALMACEN` y transferencia P o C (debe salir K-FD19101057 con C); (b) transferencias C sin asignación viva y sin recepción (huérfanas heredadas, D-6); (c) órdenes con más de una C. Se corre en development y en production antes del despliegue y el resultado se anota en el vault.
- **B-2** `Tests/Referencias/*.pre062.sql` con los 15 cuerpos de §5.4 paso 2.
- **B-3** `062_pago_aplicado_devolucion.up.sql`: objetos 0–21 en el orden de §5.2.
- **B-4** `062_...down.sql` (§5.4) y ciclo `validate → up → down --steps 1 → up` en LocalDB.
- **B-5** Casos SQL `mssql_database/tests/062_pago_aplicado_casos.sql` (§9.1).
- **B-6** CapaEntidad: `Pago_Aplicado.cs` (`Orden_Pago_Aplicado` = columnas de `fn_Orden_Pago_Aplicado`); `Caja_Pago_Metodo_Vista` añade `PAGO_APLICADO`, `PAGO_APLICADO_MONTO`, `POR_COBRAR`; `Mensajero_Factura` añade `PAGO_APLICADO`, `POR_COBRAR`; `Mensajero_Entrega_Pago` añade `POR_COBRAR`, `PAGO_APLICADO`, `PAGO_APLICADO_ID`; DTOs de liquidación con `PAGOS_DEVOLUCION`, `CANT_PAGOS_DEVOLUCION`; `ReglaNegocioException.CodigoDeNumero` 51432–51434 (sin tocar 51403, 51449 ni 51450).
- **B-7** CapaDatos: `CD_Devolucion_Almacen` (salida `@PAGO_APLICADO` en Recibir y Devolver), `CD_Factura_Asignacion` (salida individual; segundo conjunto de la masiva con `QueryMultiple`), `CD_Mensajero.Entregar` (columnas nuevas), `CD_Caja_Pago_Metodo.Pagos_Aplicados(codigoIds)` (nuevo), `CD_Entrega_Liquidacion` (parámetro y columnas).
- **B-8** CapaNegocio: `ReglasPagoAplicado.cs` (pura): `PorCobrar(saldo, aplicado)`, `MensajeSoloEfectivo(aplicado, porCobrar)`, `TextoUbicacion(ubicacion)`, `MensajePorConfirmarAlmacen(nf)`. `ReglasMetodoPago.TextoOrigen(..., pagoAplicado)`. `CalculoAnticipo.Calcular` y `PresentacionLiquidacion` con `PAGOS_DEVOLUCION`. `CN_Factura_Asignacion` y `CN_Devolucion_Almacen` propagan `pagoAplicado`. `CN_WhatsAppBot`: `AccionPanelBot.PagoMetodos` cubre `Pagos_Aplicados`.
- **B-9** Bot (HU-9, D-7): prueba que reproduce «pago aplicado total + recoordinación» con `BotPreguntaPagoTests`/`BotPagoInfoTests`; informar el resultado al Tech Lead antes de tocar código del bot.
- **B-10** Controladores: `Factura_AsignacionController` con el permiso de servidor (D-5) en las dos acciones (403 con `AccesoDenegado()`) y `pagoAplicado`/`trasladados`; `Almacen_DevolucionesController` (`data.pagoAplicado`, columnas de `Listar`); `MensajeroController.Entregar` (`data.porCobrar`, `pagoAplicado`, código `METODO_SOLO_EFECTIVO`); `WhatsAppBotController.Pagos_Aplicados` (GET, E6); `Cierre_CajaController` (origen); `Entrega_LiquidacionController` (parámetro y campos). Ruta nueva en `_ConfiguracionRutas.cshtml` (`API_URLS.pagosAplicados`).
- **B-11** Añadir al `.csproj` los `.cs` nuevos; compilar la solución sin advertencias nuevas; ejecutar el runner C# y `node --test`.

### 8.2 `frontend-dev` (interfaz, mobile-first y WCAG 2.1 AA)
- **F-1** `Js/Almacen/Almacen_Devoluciones_Reglas.js` (UMD puro): `textoRecibir(fila)` («El pago se conserva y pasará al mensajero que entregue la orden» con el monto; aviso de HU-6 con P y botón Recibir deshabilitado con `aria-disabled` y texto), `chipPagoAplicado(fila)`, `textoComercio(fila)`. `Almacen_Devoluciones.js`: modal Recibir, pestaña «En almacén» con «Pago aplicado» y «Saldo por cobrar», modal Devolver al comercio con el aviso de §6.7, manejo de `DEV_TRANSFERENCIA_POR_CONFIRMAR`.
- **F-2** `Js/Cierre_Caja/Caja_Recepcion.js` y su `_Reglas.js`: «Recibir todas» con el nuevo motivo; origen «Pago aplicado de una devolución» en la celda de método; `Cierre_Caja_Transferencias.js` (Verificar) con el origen nuevo.
- **F-3** Portal: `Js/Mensajero/Mensajero_Pago.js` (puras y exportadas): `porCobrar(f)`, `htmlPagoAplicado(f)` («Pago aplicado (transferencia) RD$ A»; «Pendiente RD$ X»), `htmlHojaSoloEfectivo(f)` (D-1), `resumenPagoAplicado(a, x, total)`. `Mensajero.js`: `MJ_Entregar_Directo`, `MJ_Marcar_Entrega` y `MJ_QR_Leido` usan `POR_COBRAR`; maneja `METODO_SOLO_EFECTIVO`; tarjeta sin botones de cambio del pago. `Mensajero.css`: `.mj-pago-aplicado` (cian, icono y texto; columna en 360 px).
- **F-4** Asignación (`Home_A_F_D_Asignacion.js`, `Home_Administrativo.js` para la masiva): cifras del pago aplicado por orden (E6), aviso con `trasladados` y omitidas `PAGO_APLICADO_DUPLICADO`; 403 con `Global.manejarError403`.
- **F-5** Consulta (`Home_A_F_D_Consulta.js`): carga por lotes de E6, columna, chip y filtro «Con pago aplicado de devolución».
- **F-6** Historial (`WA_Traza.js`): manejadores E65–E68 (§6.9).
- **F-7** Liquidación (`Entrega_Liquidacion.js`, `Entrega_Liquidacion_Registrar.js` e impresión): filas `DEVUELTA` en sección propia, línea de total «Pagos de clientes en órdenes devueltas al comercio», envío de `pagosDevolucion` al guardar.
- **F-8** `WA_Chips.js`: función `pagoAplicado(monto)` en familia cian; sin rojo ni verde (RN-15).
- **F-9** Accesibilidad: montos con texto completo, foco visible, objetivos ≥ 44 px (48 px en el portal), `aria-live="polite"` en los avisos, contraste AA.
- **F-10** Novedades (§10) y `.csproj` (`publicacion-js-csproj`).

### 8.3 `qa-engineer`
- **Q-1** Pruebas C# en `Tests/PagoAplicado/PagoAplicado062Tests.cs` (estáticas de la migración al estilo de `FormaPagoEntrega058Tests`) y `Tests/PagoAplicado/ReglasPagoAplicadoTests.cs`, registradas en el runner de `Tests/WhatsAppUnitTests.cs`.
- **Q-2** Pruebas JS `node --test`: `Tests/Mensajero/mensajero-pago-aplicado.test.js`, `Tests/Devoluciones/almacen-pago-aplicado.test.js`, ampliar `caja-recepcion.test.js`, `wa-traza.test.js`, `contratos-capas.test.js` (liquidación), `notas-version.test.js`, `publicacion-js-csproj.test.js`.
- **Q-3** Verificar en development los casos SQL de §9.1 (ejecutados por backend), incluida la concurrencia (dos sesiones).
- **Q-4** README: versión actual, registro de cambios y número de pruebas (sin fijar la versión en las pruebas); documentar la tabla, los SP y los códigos nuevos.
- **Q-5** Prueba en el navegador en development.slsrd.com con el usuario de prueba: devolución con transferencia confirmada → recibir → asignar a otro → entregar (total y parcial) → recibir dinero → cierre; y otra → devolver al comercio → vista previa y guardado de la liquidación → anular.
- **Q-6** `npx modern-web-guidance@latest legacy-scan` sobre los JS tocados (informativo).

**Orden:** B-0 → B-1 → B-2 → B-3 → B-4 → B-5 → B-6 → B-7 → B-8 → B-10 → B-11 (B-9 en paralelo), luego F-1…F-10 (F-1 a F-3 pueden empezar con contratos simulados tras B-6), luego Q-1…Q-6 → `code-reviewer`.

---

## 9. Pruebas

### 9.1 Casos SQL (`062_pago_aplicado_casos.sql`, base local; cada caso en una transacción que se revierte)
| ID | Caso | Esperado |
|---|---|---|
| S-01 | Orden con C (RD$ 1,000) y devolución PENDIENTE ALMACEN → Recibir | `RESULTADO=1`; DA borrada; FD `EN ALMACEN`; la C intacta (mismo `MONTO`, `CONFIRMADA_EN`, `CONFIRMADA_POR_ID`, `ASIGNACION_ID` antiguo); 1 evento C; 1 E65; `@PAGO_APLICADO=1000` |
| S-02 | Igual con P | `DEV_TRANSFERENCIA_POR_CONFIRMAR`; nada cambia |
| S-03 | P → «No recibida» → Recibir | `RESULTADO=1`; sin evento; `fn_Orden_Pago_Aplicado` vacío; Pedro sin recepción de esa orden |
| S-04 | Sin transferencia → Recibir | idéntico a la 048 (estado, eventos, mensaje) |
| S-05 | Tras S-01, Asignar (FUNCION 1) a Juan | C con `ASIGNACION_ID`/`DELIVERY_ID` de Juan, `ESTADO='C'`; evento T; E66; `UBICACION='ASIGNADA'` |
| S-06 | Tras S-01, masiva con esa orden y otras dos sin pago | 3 asignadas; 1 traslado; `trasladados` con 1 fila |
| S-07 | `UPDATE` directo de `ASIGNACION_ID` sin evento | 51433; nada cambia |
| S-08 | `UPDATE` directo de `MONTO` o de `CONFIRMADA_EN` en una C | 51188 |
| S-09 | `UPDATE`/`DELETE` en `CAJA_PAGO_APLICADO_EVENTO` | 51432 |
| S-10 | Tras S-05, Juan entrega sin método (cubre todo) | `E. CLIENTE`; método `T` (efectivo 0, transferencia 1000, `TRANSFERENCIA_ID` = la C); evento E; E61 y E67; sin incidencia ni transferencia nueva |
| S-11 | Pago aplicado 500, total 2,000: sin método / con T / con M / con E | `METODO_REQUERIDO` (`POR_COBRAR=1500`) / `METODO_SOLO_EFECTIVO` / `METODO_SOLO_EFECTIVO` / método `M` (efectivo 1500, transferencia 500) |
| S-12 | Tras S-10, recepción de Juan | efectivo exigido 0; cobro `T` 1000 a Juan; `fn_Cierre_Caja_Totales.TRANSFERENCIA` del día lo cuenta una vez; Pedro: 0 en su recepción y en `sp_Mensajero_Entregas` |
| S-13 | Tras S-12, liquidación de la empresa | la orden entra con `TOTAL − PAGO` como cualquier `RECIBIDA` |
| S-14 | Regresión: entrega sin pago aplicado con E, T, M, C previa (no aplicada) y saldo 0 | idéntico a la 058 (mismas filas y resultados) |
| S-15 | Reintento de S-10 (doble toque) | `YA_ENTREGADA`, `RESULTADO=1`, sin filas nuevas |
| S-16 | HU-7: Pedro → almacén → Juan → almacén → Ana → entrega → recepción | una sola fila C; eventos C, T, C, T, E en orden; 1000 solo a Ana en recepción, cierre y liquidación; nada a Pedro ni a Juan |
| S-17 | Tras S-01, Devolver al comercio | `RESULTADO=1`; evento D; E68; FD `DEVUELTA AL COMERCIO`; `fn_Liquidacion_Pagos_Devolucion` devuelve 1 fila de 1000 |
| S-18 | Tras S-17: vista previa, guardar y anular la liquidación | `PAGOS_DEVOLUCION=1000`, `TOTAL_ENTREGAR` +1000, `TOTAL_RECOLECTADO` sin cambio; guardar marca `NLIQUIDACION`; anular la libera; segunda vista previa la incluye de nuevo |
| S-19 | Pago parcial 500 devuelto al comercio | `MONTO=500` en la liquidación |
| S-20 | «No recibida» de una C en espera (almacén) y de una devuelta al comercio | 51415; nada cambia |
| S-21 | «No recibida» tras S-12 (administrador, sin cierre) | el cobro `T` de Juan pasa a efectivo y `ANULADA_MONTO_COBRO` queda a su nombre (P-3) |
| S-22 | Concurrencia: dos sesiones Recibir contra «No recibida» y Asignar contra Asignar | un solo ganador; sin filas huérfanas ni dobles traslados |
| S-23 | Dos C en espera de la misma orden (datos forzados) → Asignar | 51434 / `PAGO_APLICADO_DUPLICADO`; no se asigna |
| S-24 | K-FD19101057 en una copia de development | Recibir funciona y el resultado coincide con S-01 |
| S-25 | Migración: `up` dos veces, `down` con datos (51443), `down` sin datos, `up` | repetible; restauración igual a los textos `pre062` |

### 9.2 Pruebas C#
- `ReglasPagoAplicadoTests`: `PorCobrar` (0, parcial, aplicado mayor que el saldo → 0, centavos), `MensajeSoloEfectivo` (texto exacto con `N2`), `TextoUbicacion`, `MensajePorConfirmarAlmacen` (texto de HU-6).
- `ReglasMetodoPago.TextoOrigen` con `pagoAplicado = true` → «Pago aplicado de una devolución».
- `CalculoAnticipo` con `pagosDevolucion` (0 deja todo igual que hoy; con monto, el neto sube lo mismo) y `PresentacionLiquidacion` (línea nueva).
- `ReglaNegocioException.CodigoDeNumero` 51432–51434; 51403 y 51449 siguen «REGLA»; 51450 sigue NULL (prueba existente).
- Controladores: `Factura_Funciones_Asignacion` y la masiva devuelven 403 a mensajero, empresa, interno sin permiso y sin sesión, y aceptan a interno con `FACTURA_DELIVERY_ASIGNAR` o `HOME_ADMINISTRATIVO`; `Pagos_Aplicados` 403 a no internos y `VALIDACION` con más de 500 ids; `MensajeroController.Entregar` propaga `METODO_SOLO_EFECTIVO` con `data`.
- Estáticas de la migración (`PagoAplicado062Tests`): sin `USE`; compuertas 51442/51443; el trigger conserva las tres transiciones y añade solo la rama de traslado; `sp_Mensajero_Entregar` 062 contiene el texto 058 más las ramas nuevas; cada SP redefinido conserva sus columnas en el mismo orden y añade las nuevas al final; los `pre062` coinciden con lo que restaura el `down`; los cinco SP de liquidación usan `fn_Liquidacion_Pagos_Devolucion`.
- `BotConexionAutorCDTests`: los escritores nuevos o redefinidos usan `ConexionAutor`.
- B-9: prueba del bot (§6.8).

### 9.3 Pruebas JS (`node --test`)
- `Mensajero_Pago`: `porCobrar`, `htmlPagoAplicado` (monto, «Pendiente RD$ 0.00», sin botones, escape), `htmlHojaSoloEfectivo` (una sola opción marcada, resumen), decisión de abrir la hoja con `POR_COBRAR`.
- `Almacen_Devoluciones_Reglas`: texto de conservación, aviso y botón deshabilitado con P, chip, aviso de devolución al comercio.
- `Caja_Recepcion_Reglas`: motivo nuevo de «Recibir todas»; origen.
- `WA_Traza`: E65–E68 con título, monto, usuario y hora.
- `Home_A_F_D_Consulta`: filtro «Con pago aplicado de devolución».
- Liquidación: sección `DEVUELTA` separada y suma igual a `PAGOS_DEVOLUCION`.
- Chips sin clases `success`/`danger` ni rojo/verde.
- `notas-version` y `publicacion-js-csproj`.

### 9.4 Criterios de aceptación → pruebas

| Criterio (spec) | Pruebas |
|---|---|
| HU-1 E1 Caso real K-FD19101057 | S-01, S-24; JS almacén (textos «Pago aplicado» y «Saldo por cobrar»); Q-5 |
| HU-1 E2 Antes de confirmar | JS `textoRecibir`; Q-5 |
| HU-1 E3 Sin transferencia | S-04 |
| HU-1 E4 Historial | S-01 (E65 con monto, usuario y hora RD); JS `WA_Traza` E65 |
| HU-2 E1 Mi dinero / Recibir dinero de Pedro | S-12 (Pedro 0), S-16 |
| HU-2 E2 Cierre del día de la devolución | S-01 + S-12 (sin cobro hasta la recepción de Juan) |
| HU-3 E1 Asignar a otro | S-05, S-06; JS asignación (aviso de traslado); E66 |
| HU-3 E2 Asignar al mismo mensajero | S-05 con Pedro: traslado igual; suma solo al entregar (S-10/S-12 con Pedro) |
| HU-3 E3 «Por entregar» | JS `htmlPagoAplicado`; columnas de `sp_Mensajero_Facturas` (estática) |
| HU-3 E4 Consulta y asignación | JS consulta/asignación con E6; C# `Pagos_Aplicados` |
| HU-4 E1 Cubre todo | S-10; JS (la hoja no se abre) |
| HU-4 E2 Suma a Juan | S-12 (`COBRO_TRANSFERENCIA=1000`, efectivo 0); Pedro sin cambios; la orden no vuelve a «Pagos por confirmar» (consulta de `fn_Caja_Transferencia_Por_Confirmar` en S-10) |
| HU-4 E3 Recepción, cierre y liquidación | S-12, S-13; C# `TextoOrigen` |
| HU-5 E1 Diferencia en efectivo | S-11 (E → M 1500/500); S-12 adaptado (exige 1500); JS hoja |
| HU-5 E2 Mixto sobre la diferencia | **Sustituido por P-2 (D-1)**: S-11 (M → `METODO_SOLO_EFECTIVO`); C# controlador |
| HU-5 E3 Cuadre | S-11: `PAGO + aplicado + efectivo = TOTAL` (diferencia 0.00) |
| HU-5 E4 Diferencia por transferencia | **Resuelto por P-2**: S-11 (T → `METODO_SOLO_EFECTIVO`) |
| HU-6 E1 Bloqueo con mensaje | S-02; JS aviso |
| HU-6 E2 Se confirma después | S-02 → confirmar → S-01 |
| HU-6 E3 Se marca No recibida | S-03 |
| HU-7 Dos devoluciones | S-16; JS `WA_Traza` orden cronológico |
| HU-8 E1 Mensajero | S-07, S-08, S-09; C# 403 en asignar; no existe endpoint del mensajero que toque el pago (estática de rutas) |
| HU-8 E2 Otro mensajero | S-16 (Pedro no puede entregar: «no está asignada a ti»); `sp_Mensajero_Facturas` solo lista las ASIGNADAS suyas |
| HU-8 E3 Empresa o sin sesión | C# 403 en asignar y en `Pagos_Aplicados` |
| HU-8 E4 Interno sin permiso | C# 403 en asignar (D-5); Recibir con `EsAdministrador()` (prueba existente) |
| HU-9 E1–E3 Bot | B-9; S-10 (`fn_Caja_Transferencia_Por_Confirmar` no incluye la orden) |
| HU-10 E1 Recibir dinero y cierre | C# `TextoOrigen`; JS `Caja_Recepcion`/Verificar; S-12 (`CONFIRMADA_EN` original) |
| HU-10 E2 Filtro de la Consulta | JS consulta |
| HU-11 Novedades | `notas-version.test.js` (puntos y `para`) |
| Decisión 6 Devolver al comercio | S-17, S-18, S-19; JS liquidación |
| Métrica «0 diferencias sin pago aplicado» | S-04, S-14; suites existentes de recepción, cierre, Rehacer, liquidación, devolución, bot y «Mi dinero» en verde |

---

## 10. Novedades y versión

**`CapaPresentacionAdmin/Js/Notas_Version.js`**: entrada nueva al inicio con la `version` que produzca el CI (2.32.0 si no sale otro release antes; confirmar tras `git pull --tags`) y la fecha del día:
- `mejorado`:
  - `{ para: ["Interno"], texto: "Una orden devuelta con transferencia confirmada ya se recibe en el almacén y conserva el pago. Dónde: Almacén de devoluciones › Recibir en almacén." }`
  - `{ para: ["Interno"], texto: "Al asignar o devolver al comercio una orden con pago aplicado verás el pago y lo que falta por cobrar. Dónde: Almacén de devoluciones, Asignación y Consulta de entregas." }`
  - `{ para: ["Delivery"], texto: "Si la orden ya tiene un pago aplicado, cuenta como tu transferencia y solo cobras la diferencia en efectivo. Dónde: Mis entregas › Por entregar › Entregar." }`
- `nuevo`:
  - `{ para: ["Interno"], texto: "El pago de una orden devuelta al comercio entra en la liquidación de la empresa. Dónde: Liquidaciones." }`
  - `{ para: ["Interno"], texto: "Filtra las órdenes con pago aplicado de una devolución. Dónde: Consulta de entregas." }`

`Js/Tutor.js`: cambiar las claves `NOVEDADES.Interno` y `NOVEDADES.Delivery`. Sin identificadores técnicos en los textos.

**Versión:** un commit `feat(devoluciones): pago aplicado en devolución y reasignación` (sin atribución a Claude) → el CI sube la menor. Los commits posteriores que solo toquen novedades, README o pruebas van como `docs(...)` o `chore(...)`. A mano: `Notas_Version.js`, `README.md` y las pruebas de novedades sin fijar el número.

---

## 11. Riesgos y consecuencias

| Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|
| Redefinir cinco SP de liquidación (los más sensibles) | [Probable] media | Montos de liquidación distintos | Cambio aditivo (bloque nuevo, columnas al final); con `@Dev_Total = 0` el resultado es idéntico (S-14, S-18, suites de liquidación); `PAGOS_DEVOLUCION` comparado como `SERVICIOS_PREPAGADOS` |
| Trigger de transiciones redefinido | [Probable] baja | Una transición legítima rechazada | La rama de 044 se copia literal; la nueva solo admite C→C con evento; S-07, S-08 y regresión de Confirmar, «No recibida», Rehacer e incidencias |
| Cuerpos base desfasados en development (no se pudo leer con git en esta sesión) | [Probable] baja | `CREATE OR ALTER` que pisa un cambio reciente | B-0 obligatorio; las estáticas comparan con `pre062` |
| Choque con una sesión paralela que redefina los mismos SP (asignación, entrega, liquidación) | [Probable] media | Conflicto de fusión | Regla de ADR 018 §7: rehacer sobre el cuerpo nuevo y renumerar si hace falta |
| El JS de la liquidación recalcula totales desde el detalle | [Especulando] | Totales en pantalla distintos de los guardados | F-7 separa la sección `DEVUELTA`; prueba JS de suma |
| Comprobación de permiso nueva en Asignar (D-5) bloquea a alguien que hoy asigna | [Probable] baja | Usuario sin acceso | Mismo permiso que la pantalla; se anuncia en novedades si el dueño lo decide |
| Transferencias C huérfanas de Quitar anteriores (D-6) | [Especulando] | Dinero confirmado sin dueño, como hoy | Script B-1 las lista; seguimiento como `/fix` |
| `sp_Factura_Devolver_Empresa`/`Cancelar_Empresa` sobre una orden PENDIENTE con pago aplicado tras un Quitar | [Especulando] baja | Pago en espera en una orden cerrada por la empresa | Fuera de alcance; el script B-1 y la Consulta (filtro) lo hacen visible; seguimiento propuesto |
| El Historial sigue mostrando «informada por Pedro» en la transferencia original | [Seguro] | Duda de lectura en HU-2 E1 | Es el dato de auditoría (quién la informó), no un cobro; la cifra de dinero de Pedro es 0 (S-12) |
| HU-9 requiere tocar los SP de contexto del bot | [Especulando] | Alcance mayor | D-7: se separa en otro issue |
| `down` imposible con datos | [Seguro] | Reversión solo con copia | Compuerta 51443 (política de la carpeta de migraciones) |

**Consecuencias positivas:** se acaba la «No recibida» falsa para poder recibir en el almacén; cada peso se cuenta una vez y a quien entrega; recepción, cierre, «Mi dinero» y la regla de montos del ADR 019 no se tocan; la auditoría del pago aplicado es inmutable; asignar pasa a comprobar el permiso en el servidor.
**Negativas:** un trigger de dinero con una rama más; cinco SP de liquidación y cinco de devolución, asignación y entrega redefinidos; una vía más (devuelta al comercio) en la liquidación que el equipo debe conocer.

---

## 12. Estado de las decisiones
- **Vinculantes (spec §8, dueño 15/12/2026):** P-1 a P-8 aplicadas tal cual.
- **Pendientes de aprobación del dueño:** D-1 (hoja solo efectivo en el pago parcial), D-2 (la orden devuelta aporta solo el pago aplicado, sin envío), D-3 (no entra en el cierre), D-4 (sin «No recibida» en el almacén ni devuelta al comercio), D-5 (permiso de asignar en el servidor), D-6 (Quitar con pago aplicado; huérfanas antiguas no se tocan), D-7 (HU-9 condicionada).

ADR listo para aprobación del dueño.
