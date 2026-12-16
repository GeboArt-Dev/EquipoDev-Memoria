---
tags: [smart-logic-solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: transferencia-si-llego-y-asignacion-con-recepcion
issues: [295, 297]
estado: APROBADO POR EL DUEÑO
fecha: 2026-12-15
fecha_aprobacion: 2026-12-15
autor: architect
migraciones: [064, 065]
version_objetivo: 2.33.0 (feat + fix en el mismo commit; la fija el CI)
---

# ADR 021 - «La transferencia sí llegó» (#295) y asignación con recepción (#297)

**Estado: APROBADO POR EL DUEÑO (15/12/2026)** en las decisiones D-1 a D-9 de la sección 0, que no se reabren.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]] (`CAJA_PAGO_METODO`, `sp_Caja_Pago_Metodo_Corregir`) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 020 - Pago aplicado en devolucion y reasignacion|ADR 020]] (trigger de transiciones 062, asignación 062) · [[Proyectos/Smart Logic Solutions/Aprendizaje/Aprendizaje - Transferencia marcada No recibida por error]] (rodeo probado con VF-D19753)

**Diagnóstico.** [Seguro] Los dos fallos son de regla, no de pantalla: (1) «No recibida» (`CAJA_TRANSFERENCIA.ESTADO='N'`) es un estado final por el trigger de transiciones y el método vigente sigue apuntando a esa N, así que la caja cobra todo en efectivo y «Corregir método» al mismo método da `METODO_IGUAL`; (2) la asignación individual no exige que la orden haya pasado por Recepción, deja `FACTURA_DELIVERY.ESTADO = 0` y la orden desaparece de la Consulta, del bot y de Sin coordinar. La solución añade una **acción nueva que crea una transferencia confirmada vinculada a la N, sin tocar el trigger de dinero**, y aplica en la asignación individual **la misma regla de estado que la masiva**, con una corrección de datos reversible.

Taxonomía: `[Seguro]` verificado en el código o en ADR aprobados · `[Probable]` deducción de alta confianza · `[Especulando]` hipótesis no contrastada.

**Pre-flight de memoria.** [Seguro] `Aprendizajes/Hipotesis-Validadas.md` no tiene hipótesis invalidadas sobre transferencias, triggers, asignación ni recepción: no se descarta ninguna alternativa por memoria. Restricciones heredadas: ADR 015 Enmienda 1 (una transferencia no se anula ni se borra), ADR 019 (`CAJA_PAGO_METODO` inmutable; el vigente es el de mayor `METODO_ID`), ADR 020 (trigger 062 con ramas de traslado; candado `SLS_ORDEN_<nf>`). El aprendizaje del proyecto confirma el rodeo de dos correcciones y que VF-D19753 no salía en la Consulta.

**Código leído (worktree `feat/295-297-...`, v2.32.1, última migración 063).** [Seguro] 004 (`sp_Recepcion_Recibir`), 016 y 050 (`ESTADO = 0`), 043 (`CAJA_TRANSFERENCIA`, CK, `UX_CAJA_TRANSFERENCIA_ACTIVA`, `sp_Caja_Transferencia_Confirmar`, `fn_Caja_Transferencia_Puede_Confirmar`, `sp_Caja_Recepcion_Consultar` RS6, `sp_Cierre_Caja_Transferencias_Verificar`, CK de auditoría), 044 (`sp_Caja_Transferencia_No_Recibida`), 054 (`sp_Factura_Delivery_Guardar`/`_Envios_Guardar`: nacen `FACTURADA`, `ESTADO = 0`), 058 (`CAJA_PAGO_METODO` y sus CK, `sp_Caja_Transferencia_Informar` con `ORIGEN 'I'`, `sp_Caja_Pago_Metodo_Corregir`, `sp_Caja_Pago_Incidencia_Resolver`), 062 (trigger de transiciones, `fn_Caja_Pago_Metodo`, `sp_Factura_Funciones_Asignacion`, masiva), `Factura_AsignacionController`, `Cierre_CajaController`, `WhatsAppBotController`, `PermisosPanelBot`, `ReglasTransferencia`, `ReglaNegocioException`, `Caja_Recepcion_Transferencias.js`, `WA_Pago_Metodo.js`, `WA_Panel.js`, `Devolucion_Reglas.js`, `Home_A_F_E_Asignacion.js`.

---

## 0. Decisiones del dueño (vinculantes, 15/12/2026)

| ID | Decisión | Efecto en este ADR |
|---|---|---|
| **D-1** (#297) | **Bloquear.** La asignación individual (también por escáner y la de Envíos) aplica la regla de la masiva: solo `PENDIENTE` o `EN ALMACEN` (Envíos: solo `PENDIENTE`). Si no: «La orden X no se ha recibido en Recepción: recíbela primero» | §2.1, migración 064 objeto 2, códigos 51436/51437 |
| **D-2** (#297) | La reasignación desde `EN ALMACEN` y el flujo de #287 (traslado del pago aplicado) siguen funcionando | El traslado no se toca; casos A-05 a A-07 |
| **D-3** (#297) | **Corrección de datos en la 064** (se aplica en producción al desplegar): marcar como recibidas las órdenes con `ESTADO = 0` ya asignadas y en estado operativo; nunca `DEVUELTA`, `ANULADA`, `FACTURADA`, `DESPACHADA` ni las de la API ocultas; respaldo para que el `down` revierta exactamente; la migración imprime cuántas corrigió. Igual en `FACTURA_ENVIOS` | §2.2, objeto 1 |
| **D-4** (#295) | Acción nueva «La transferencia sí llegó» sobre una N, **solo** si la orden aún no se recibió en caja y la N es la transferencia del método vigente. Con la orden ya recibida: error claro (fuera de alcance) | §3.2, `fn_Caja_Transferencia_Si_Llego` |
| **D-5** (#295) | Un solo paso: deja una transferencia **C por el mismo monto, vinculada a la N**; la N no se borra ni se modifica. Reutilizar Informar (`ORIGEN 'I'`) + Confirmar dentro de una transacción. El método vigente apunta a la nueva C | §3.1, `sp_Caja_Transferencia_Si_Llego` |
| **D-6** (#295) | Motivo obligatorio 10–500; auditoría (quién, cuándo, motivo; acción nueva en el CK); evento nuevo en la traza del bot (E69); aviso al mensajero como en una confirmación | §5 |
| **D-7** (#295) | Permiso: el mismo que confirmar pagos (`AccionPanelBot.PagoConfirmar` = administrador o `FACTURA_DELIVERY_ASIGNAR`), validado en el servidor | §4.3 |
| **D-8** (#295) | Botón donde hoy se ve una N: Recibir dinero (bloque «No recibidas»), Historial de la factura (junto a «Corregir método») y Verificar con el banco. Modal con motivo, estilo de los existentes, accesible, 800 px | §6 |
| **D-9** | Quitar de la interfaz el texto engañoso que menciona «anular la confirmación» (acción que ya no existe) | §6.4 |

---

## 1. Contexto

### 1.1 Hechos verificados que condicionan el diseño

| # | Hecho | Fuente | Certeza |
|---|---|---|---|
| F1 | La empresa crea la orden `FACTURADA` con `ESTADO = 0` (delivery y envíos) | 054:120-121, 054:273-274 | [Seguro] |
| F2 | Solo `sp_Recepcion_Recibir` pasa la orden a `PENDIENTE`, `ESTADO = 1` y llena `RECIBIDA_FECHA` (`NCHAR(10)`), `RECIBIDA_HORA` (`NCHAR(15)`), `RECIBIDA_POR` (`VARCHAR(100)`), solo desde `DESPACHADA` o `FACTURADA` | 004:30-37, 004:156-177 | [Seguro] |
| F3 | Asignar individual (`FUNCION 1`) solo exige que no exista `DELIVERY_ASIGNACION` y `TOTAL > 0`; no mira `ESTADO_TEXTO` ni `ESTADO`. Mismo hueco en la rama `ENVIOS` | 062:615-704 | [Seguro] |
| F4 | La masiva DELIVERY solo toma `PENDIENTE` o `EN ALMACEN`; la masiva ENVIOS solo `PENDIENTE` | 062:870-882, 062:908/928 | [Seguro] |
| F5 | Quitar (`FUNCION 2`) deja `ESTADO_TEXTO = 'PENDIENTE'` y no toca `ESTADO`: una orden asignada sin recepción y luego quitada queda `PENDIENTE` con `ESTADO = 0`, sin rastro de asignación | 062:707-753 | [Seguro] |
| F6 | `ESTADO = 0` se usa a propósito en: facturas API anteriores a la 016 (`PENDIENTE`), `DEVUELTA`, `ANULADA` y la vuelta a `FACTURADA` de la 050 | 016:7-11, 050:136-280 | [Seguro] |
| F7 | `CAJA_TRANSFERENCIA`: CK de estado por columnas, `UX_CAJA_TRANSFERENCIA_ACTIVA (ASIGNACION_ID) WHERE ESTADO IN ('P','C')`; tras una N se puede crear otra fila | 043:40-99 | [Seguro] |
| F8 | El trigger 062 permite P→C, P→N, C→N y traslados C→C con evento; cualquier otro cambio (incluida N→C) da 51188 | 062:103-155 | [Seguro] |
| F9 | `sp_Caja_Transferencia_Informar` (058) con `ORIGEN 'I'` exige usuario interno activo, asignación `E. CLIENTE` del mensajero, saldo > 0, ninguna P/C activa (51411) y `MONTO <= saldo` (51410); escribe E57 y auditoría `TRANSFERENCIA_INFORMADA` | 058:270-357 | [Seguro] |
| F10 | `sp_Caja_Transferencia_Confirmar` (043, vigente) admite `@TRANSFERENCIA_ID`, exige `fn_Caja_Transferencia_Puede_Confirmar` (51136), P→C, orden `ASIGNADA`/`E. CLIENTE`; `@DONDE IN ('COLA','RECEPCION','VERIFICAR')`; E53 con clave por orden (solo la primera vez) y auditoría `TRANSFERENCIA_CONFIRMADA` | 043:310-435 | [Seguro] |
| F11 | Informar y Confirmar abren su propia transacción, toman el candado `CAJA_RECEPCION|DELIVERY|id` y relanzan el error: se pueden anidar dentro de otra transacción (patrón ya usado por Corregir y por Resolver incidencia) | 058:835, 058:920 | [Seguro] |
| F12 | `CAJA_PAGO_METODO` es de solo inserción; el vigente es el de mayor `METODO_ID`; `ORIGEN 'C'` exige motivo 10–500; CK de montos: `EFECTIVO + TRANSFERENCIA = SALDO`, `SALDO > 0`, `T` sin efectivo, `M` con ambos > 0 | 058:42-95 | [Seguro] |
| F13 | `fn_Caja_Pago_Metodo` calcula el cobro por transferencia con el método vigente y el estado de **su** `TRANSFERENCIA_ID` (N → 0); la transferencia «TR» es la más reciente de la asignación; `NO_CORREGIBLE = 'CONFIRMADA'` cuando esa TR está en C | 062:225-321 | [Seguro] |
| F14 | Recibir dinero: `TR_CONFIRMADA` = suma de las C de la asignación; RS6 («No recibidas») lista solo la N **más reciente** de cada asignación de la lista (solo órdenes `E. CLIENTE` sin recepción) | 043:883-896, 051 | [Seguro] |
| F15 | Verificar con el banco lista en `NO_RECIBIDA` todas las N marcadas ese día (recibidas o no) | 043:1898-1909 | [Seguro] |
| F16 | `TR_CAJA_TRANSFERENCIA_INCIDENCIA` rechaza cualquier alta o cambio de transferencia con incidencia abierta (51420) | 058:169-179 | [Seguro] |
| F17 | Libres: errores 51436–51439 y 51444–51448 (51449 debe seguir «REGLA» por prueba); evento E69; la acción de auditoría vigente es la lista de la 043 | `ReglaNegocioException.cs`, grep de migraciones, `ConteoCiegoTests.cs:104-105` | [Seguro] en el worktree |
| F18 | `Cierre_CajaController.Caja_Transferencia_Confirmar` avisa al mensajero con `NotificadorMensajeroSignalR.PagoEstado(..., "CONFIRMADO")` tras el COMMIT; permiso `ReglasTransferencia.PuedeConfirmar` (= `PermisosPanelBot` `PagoConfirmar`) | `Cierre_CajaController.cs:472-540`, `CN_WhatsAppBot.cs:76-79` | [Seguro] |
| F19 | El único texto de interfaz con «anular la confirmación» es `WA_Pago_Metodo.js:105` (y su prueba `wa-pago-metodo.test.js:72`); los demás están en migraciones aplicadas (043/044 down) que no se editan | grep | [Seguro] |

---

## 2. #297 — Asignación con recepción (migración 064)

### 2.1 Regla nueva en la asignación individual
Dentro de `sp_Factura_Funciones_Asignacion`, `FUNCION 1`, **después** del control de hoy «La factura ya está asignada» y **antes** del `INSERT`, se lee `LTRIM(RTRIM(ESTADO_TEXTO))` de la tabla del tipo:

| Tipo | Estado de la orden | Resultado |
|---|---|---|
| DELIVERY | `PENDIENTE`, `EN ALMACEN` | Sigue como hoy (incluye el traslado del pago aplicado de #287) |
| ENVIOS | `PENDIENTE` | Sigue como hoy |
| ambos | `FACTURADA`, `DESPACHADA` | `THROW 51436` «La orden {N.º} no se ha recibido en Recepción: recíbela primero.» |
| ambos | cualquier otro (`ANULADA`, `DEVUELTA`, `DEVUELTA AL COMERCIO` sin bloqueo previo, `E. CLIENTE`/`RECIBIDA` sin asignación, etc.) | `THROW 51437` «La orden {N.º} está {estado} y no se puede asignar.» |

- Se lanza dentro del `TRY`; el `CATCH` de hoy (que ya traduce 51434) traduce también 51436 → `@CODIGO = 'ORDEN_NO_RECIBIDA_RECEPCION'` y 51437 → `@CODIGO = 'ORDEN_NO_ASIGNABLE'`, con `@MENSAJE = ERROR_MESSAGE()` y `@RESULTADO = 0`. Es el mismo patrón que `PAGO_APLICADO_DUPLICADO`.
- [Seguro] Cubre la asignación por escáner (`Home_Administrativo.js`), la pantalla de Delivery (`Home_A_F_D_Asignacion.js`) y la de Envíos (`Home_A_F_E_Asignacion.js`, función «Agregar»): las tres usan este SP.
- [Seguro] La masiva no cambia: ya aplica esta regla (F4); las órdenes `FACTURADA` salen en «omitidas · no pendientes» con su estado.
- [Seguro] Reasignar desde `EN ALMACEN` y el traslado del pago aplicado (#287) no cambian: el bloque nuevo deja pasar `EN ALMACEN` y está antes del `INSERT` y del traslado.
- La función `fn_Factura_Bloqueos_Asignacion` (049) **no** se toca: si se pusiera ahí, la regla saltaría antes que «La factura ya está asignada» y daría un mensaje falso a las órdenes asignadas.

### 2.2 Corrección de datos (D-3)
**Órdenes que se corrigen** (`[Probable]` VF-D19753 es una de ellas; lo confirma el script previo):

- **Entrega domicilio:** `FACTURA_DELIVERY` con `ESTADO = 0`, `LTRIM(RTRIM(ESTADO_TEXTO)) IN ('ASIGNADA','E. CLIENTE','RECIBIDA','EN ALMACEN','DEVUELTA AL COMERCIO')` **y** prueba de que pasó por SLS: `EXISTS DELIVERY_ASIGNACION (NFACTURA, EMPRESA_ID, TIPO='DELIVERY')` **o** `EXISTS DELIVERY_DEVOLUCION (NFACTURA)` (las `EN ALMACEN` y `DEVUELTA AL COMERCIO` ya no tienen asignación: la borró «Recibir en almacén»).
- **Envíos nacionales:** `FACTURA_ENVIOS` con `ESTADO = 0`, `LTRIM(RTRIM(ESTADO_TEXTO)) IN ('ASIGNADA','E. TERMINAL')` y `EXISTS DELIVERY_ASIGNACION (NFACTURA, EMPRESA_ID, TIPO='ENVIOS')`.
- **Nunca:** `DEVUELTA`, `ANULADA`, `FACTURADA`, `DESPACHADA`, ni `PENDIENTE` (es el caso de las facturas API ocultas a propósito, F6, y también de las quitadas tras asignarse sin recepción, F5, que no se distinguen: van al script previo como «revisar a mano»).
- [Probable] `DEVUELTA AL COMERCIO` se trata como estado operativo (la orden pasó por SLS, tuvo mensajero y devolución). El script previo la cuenta aparte para que el dueño la vea antes del despliegue.

**Qué se escribe:** `ESTADO = 1`, `RECIBIDA_POR = 'Migración 064 (#297)'`, `RECIBIDA_FECHA` = fecha de la primera asignación de la orden (o de su primera devolución si no queda asignación; si tampoco, `ESTADO_FECHA`), en el **mismo formato** que guarda hoy `sp_Recepcion_Recibir` (B-0 lo lee de filas reales), `RECIBIDA_HORA = '00:00'` (marca de dato reconstruido). No se tocan `ESTADO_TEXTO`, `FECHA_DESPACHO` ni ninguna otra columna. [Probable] Usar la fecha de la primera asignación evita que estas órdenes aparezcan como «recibidas hoy» en los informes de Recepción.

**Respaldo:** tabla nueva `dbo.MIG064_ORDEN_RECEPCION_RESPALDO`:

| Columna | Tipo | Regla |
|---|---|---|
| `TIPO` | `CHAR(1)` | `CK IN ('D','E')` (delivery, envíos) |
| `CODIGO_ID` | `INT` | PK (`TIPO`, `CODIGO_ID`) |
| `NFACTURA`, `EMPRESA_ID`, `ESTADO_TEXTO` | como la orden | auditoría |
| `ESTADO_ANTES` | tipo de `ESTADO` (B-0) | siempre 0 |
| `RECIBIDA_FECHA_ANTES`, `RECIBIDA_HORA_ANTES`, `RECIBIDA_POR_ANTES` | tipos de la 004 | valores previos (normalmente NULL) |
| `CORREGIDA_EN` | `DATETIME2(0)` | `dbo.fn_Cierre_Caja_Ahora()` |

Orden en el `up`: `INSERT ... SELECT` en el respaldo (con `NOT EXISTS`, repetible) → `UPDATE ... FROM` respaldo con `WHERE F.ESTADO = 0` → `PRINT` «064: órdenes marcadas como recibidas: {n} de entrega domicilio y {m} de envíos.» (`@@ROWCOUNT` de cada `UPDATE`). Todo en una transacción por tabla. Repetible: en una segunda pasada ya tienen `ESTADO = 1` y no se seleccionan.

**`down` de la 064:** (1) restaura `sp_Factura_Funciones_Asignacion` con el texto `Tests/Referencias/sp_Factura_Funciones_Asignacion.pre064.sql` (= cuerpo 062); (2) `UPDATE` inverso desde el respaldo solo donde `ESTADO = 1 AND RECIBIDA_POR = 'Migración 064 (#297)'` (repone `ESTADO_ANTES` y los tres `RECIBIDA_*_ANTES`); `PRINT` de las revertidas y de las que no se revierten porque alguien las cambió después (por ejemplo, una recepción real); (3) `DROP TABLE` del respaldo. Sin compuerta: la reversión es exacta para lo que la migración tocó.

### 2.3 Objetos de la migración 064

Archivos `mssql_database/Migrations/064_asignacion_exige_recepcion.up.sql` y `.down.sql` (UTF-8 con BOM, CRLF como 062/063, sin `USE`, `GO` por lote, `SET` de la 062, todo repetible).

| # | Objeto | Acción | Base | Cambio |
|---|---|---|---|---|
| 0 | Compuerta | nuevo | — | `THROW 51445` si falta la 062 (`CAJA_PAGO_APLICADO_EVENTO`, `sp_Caja_Pago_Aplicado_Trasladar_Interno`) o las columnas `RECIBIDA_*` de la 004 |
| 1 | `MIG064_ORDEN_RECEPCION_RESPALDO` + corrección de datos | nuevo | — | §2.2 |
| 2 | `sp_Factura_Funciones_Asignacion` | redefinido | **062** (copia literal) | §2.1: un bloque de lectura de estado + dos `THROW` en `FUNCION 1` (ramas ENVIOS y DELIVERY) y dos ramas en el `CATCH`. Firma y parámetros sin cambios |
| 3 | Poscondición | nuevo | — | `THROW 51445` si el SP no contiene `51436` |

Referencia: `Tests/Referencias/sp_Factura_Funciones_Asignacion.pre064.sql`. Lo que la 064 **no** toca: la masiva, `fn_Factura_Bloqueos_Asignacion`, `sp_Recepcion_Recibir`, Quitar (F5 queda como riesgo R-3) y cualquier SP de consulta.

---

## 3. #295 — «La transferencia sí llegó» (migración 065)

### 3.1 Alternativas

| ID | Alternativa | Resultado |
|---|---|---|
| **A-1 (elegida)** | SP nuevo que, en **una** transacción, llama a `sp_Caja_Transferencia_Informar` (`ORIGEN 'I'`, mismo monto) y a `sp_Caja_Transferencia_Confirmar` (`@TRANSFERENCIA_ID` de la nueva), inserta un método `ORIGEN 'C'` que apunta a la nueva C y guarda el vínculo en una tabla nueva inmutable | Reutiliza las reglas de hoy (candado, saldo, índice de una activa, incidencia, E57, E53, auditorías) y no toca el trigger de dinero. La N queda intacta |
| A-2 | Permitir N→C en `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION` | Descartada: rompe ADR 015 Enmienda 1 (la N es historial), obliga a redefinir el trigger más sensible del sistema y borra el rastro de quién dijo «No recibida» |
| A-3 | Columna `REEMPLAZA_A_ID` en `CAJA_TRANSFERENCIA` | Descartada: la fila la inserta `Informar` y el trigger impide un `UPDATE` posterior (P→P cambia columnas → 51188); habría que redefinir Informar y el trigger. La tabla aparte da el mismo vínculo sin tocarlos |
| A-4 | Automatizar el rodeo (Corregir a Efectivo y luego al método real) | Descartada: deja dos métodos falsos en el historial, dos E62, una P intermedia y exige dos motivos |
| A-5 | Redefinir `fn_Caja_Pago_Metodo` para tratar la N «reactivada» como C | Descartada: cambia la regla única de montos (ADR 019 §2.7) y la usan recepción, Mi dinero y la Consulta |

### 3.2 Cuándo se puede (regla única: `fn_Caja_Transferencia_Si_Llego`)
TVF en línea `dbo.fn_Caja_Transferencia_Si_Llego(@TRANSFERENCIA_ID INT)`, una fila si la transferencia existe. La usan el SP (bajo los candados) y la lista de Verificar. Devuelve `BLOQUEO` = el primero que se cumpla, en este orden, o NULL:

| `BLOQUEO` | Condición | Error en el SP |
|---|---|---|
| `NO_ES_NO_RECIBIDA` | `ESTADO <> 'N'` | 51413 «Esta transferencia no está marcada como no recibida.» |
| `YA_LLEGO` | ya hay fila en `CAJA_TRANSFERENCIA_SI_LLEGO` con esta N | 51439 «Ya se registró que esta transferencia llegó.» |
| `NO_VIGENTE` | hay otra transferencia más reciente en la misma asignación (cualquier estado) | 51438 «Esta orden ya tiene otra transferencia más reciente: revisa su historial.» |
| `RECIBIDA_CAJA` | `CAJA_RECEPCION_ORDEN` de la asignación o `DA.ESTADO = 'RECIBIDA'` | 51425 «La orden ya se recibió en caja: «La transferencia sí llegó» no aplica. Corrige con la anulación del cobro.» |
| `NO_ENTREGADA` | la asignación no existe o no está `E. CLIENTE` | 51424 «Solo se registra en una orden entregada y aún sin recibir en caja.» |
| `INCIDENCIA` | `CAJA_PAGO_INCIDENCIA` abierta en la asignación | 51420 (texto de hoy) |
| `PAGO_APLICADO` | la N tiene filas en `CAJA_PAGO_APLICADO_EVENTO` | 51438 «Esta transferencia es un pago aplicado de una devolución: revísala en Caja.» |
| `METODO_EFECTIVO` | método vigente (`CAJA_PAGO_METODO` de mayor id) es `E` | 51438 «El método vigente es Efectivo: si la transferencia llegó, usa Corregir método.» |
| `METODO_OTRA_TRANSFERENCIA` | método vigente `T`/`M` con `TRANSFERENCIA_ID` distinto de esta N | 51438 «El método de pago no corresponde a esta transferencia.» |
| `SIN_SALDO` | `TOTAL − PAGO <= 0` | 51424 (texto de hoy «Esta orden no tiene saldo por cobrar…») |
| `MONTO_MAYOR_SALDO` | `MONTO > TOTAL − PAGO` | 51438 «El monto de la transferencia es mayor que lo que falta por cobrar.» |

Sin método vigente (orden entregada desde el panel o anterior a la 058): se admite; el método se deriva de la N.

Columnas: `TRANSFERENCIA_ID`, `ASIGNACION_ID`, `CODIGO_ID`, `NFACTURA`, `EMPRESA_ID`, `DELIVERY_ID`, `MONTO`, `SALDO`, `METODO_VIGENTE_ID`, `METODO_NUEVO` (`'T'` si `MONTO = SALDO`, `'M'` si menor), `EFECTIVO_NUEVO` (`SALDO − MONTO`), `SI_LLEGO_TRANSFERENCIA_ID`, `SI_LLEGO_EN`, `BLOQUEO VARCHAR(30)`, `PUEDE BIT` (`BLOQUEO IS NULL`).

### 3.3 Secuencia

```mermaid
sequenceDiagram
    autonumber
    participant U as Interno con permiso de confirmar
    participant C as Cierre_CajaController.Caja_Transferencia_Si_Llego
    participant S as sp_Caja_Transferencia_Si_Llego (065)
    participant I as sp_Caja_Transferencia_Informar (058, ORIGEN I)
    participant K as sp_Caja_Transferencia_Confirmar (043)
    participant H as Hub del mensajero
    U->>C: transferenciaId (la N), motivo, donde
    C->>C: interno + PuedeConfirmar, si no 403 y constancia
    C->>S: @TRANSFERENCIA_ID, @MOTIVO, @DONDE, ejecutor
    S->>S: BEGIN TRAN · candado CAJA_RECEPCION|DELIVERY|id · candado SLS_ORDEN
    S->>S: N con UPDLOCK · fn_Caja_Transferencia_Si_Llego → BLOQUEO? → THROW
    S->>I: mismo monto, ORIGEN I → fila P nueva (E57, TRANSFERENCIA_INFORMADA)
    S->>S: la P nueva es de la misma asignación, si no 51438
    S->>K: @TRANSFERENCIA_ID nueva → P→C (E53 si es la primera, TRANSFERENCIA_CONFIRMADA)
    S->>S: INSERT CAJA_PAGO_METODO ORIGEN C → TRANSFERENCIA_ID = nueva C
    S->>S: INSERT CAJA_TRANSFERENCIA_SI_LLEGO (N → C, método, motivo)
    S->>S: E69 · auditoría TRANSFERENCIA_SI_LLEGO · COMMIT
    S-->>C: resultado
    C->>H: PagoEstado(deliveryId, nFactura, "CONFIRMADO")
    C-->>U: success + data
```

Efecto [Seguro] por F13/F14: el método vigente apunta a una C → `fn_Caja_Pago_Metodo.COBRO_TRANSFERENCIA = monto`, `TR_ESTADO = 'C'`, `NO_CORREGIBLE = 'CONFIRMADA'`; Recibir dinero ve `TR_CONFIRMADA = monto` y exige solo `PENDIENTE − monto`; la N deja de salir en «No recibidas» (ya no es la más reciente); el cierre suma el cobro `T` cuando la caja recibe la orden, como cualquier confirmada; «Mi dinero» del mensajero y la Consulta se actualizan solos. Una recepción abierta en ese momento falla con 51172 (sello cambia) y se vuelve a consultar, como hoy al confirmar.

### 3.4 Objetos de la migración 065

Archivos `mssql_database/Migrations/065_transferencia_si_llego.up.sql` y `.down.sql` (convenciones de la 062).

| # | Objeto | Acción | Base | Contenido |
|---|---|---|---|---|
| 0 | Compuerta | nuevo | — | `THROW 51447` si falta la 058 (`CAJA_PAGO_METODO`, `sp_Caja_Transferencia_Informar` con `@ORIGEN`), la 062 (`CAJA_PAGO_APLICADO_EVENTO`) o `sp_Orden_Bloquear_Interno` |
| 1 | `CK_CIERRE_CAJA_AUDITORIA_ACCION` | redefinido | 043 (lista vigente; B-0 la compara con `sys.check_constraints` de development y production) | misma lista + `'TRANSFERENCIA_SI_LLEGO'`. Guardado con `definition LIKE '%TRANSFERENCIA_SI_LLEGO%'` |
| 2 | `CAJA_TRANSFERENCIA_SI_LLEGO` + índices + trigger | nuevo | — | §3.5 |
| 3 | `fn_Caja_Transferencia_Si_Llego` | nuevo (TVF en línea) | — | §3.2 |
| 4 | `sp_Caja_Transferencia_Si_Llego` | nuevo | — | §3.6 |
| 5 | `sp_Cierre_Caja_Transferencias_Verificar` | redefinido | **043** (copia literal) | RS2: dos columnas **al final**: `SI_LLEGO_TRANSFERENCIA_ID INT NULL` y `PUEDE_SI_LLEGO BIT NOT NULL` (de objeto 3; 0 fuera del grupo `NO_RECIBIDA`). Nada más cambia |
| 6 | Poscondición | nuevo | — | `THROW 51447` si falta un objeto o la columna `PUEDE_SI_LLEGO` en el RS2 (comprobación por texto del módulo) |

Referencias: `Tests/Referencias/sp_Cierre_Caja_Transferencias_Verificar.pre065.sql` y `Tests/Referencias/CK_CIERRE_CAJA_AUDITORIA_ACCION.pre065.sql`.

**No se tocan (verificado):** `TR_CAJA_TRANSFERENCIA_SOLO_TRANSICION`, `TR_CAJA_TRANSFERENCIA_INCIDENCIA`, `CAJA_TRANSFERENCIA` (ni columnas ni CK), `sp_Caja_Transferencia_Informar`, `sp_Caja_Transferencia_Confirmar`, `sp_Caja_Transferencia_No_Recibida`, `fn_Caja_Pago_Metodo`, `fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_Consultar`/`_Validar_Interno`/`_Registrar`, `sp_Cierre_Caja_Transferencias`, `sp_SLS_WA_Pagos_Por_Confirmar` (solo lista P: no muestra N) y el bot.

**`down` de la 065:** compuerta `THROW 51448` si `CAJA_TRANSFERENCIA_SI_LLEGO` tiene filas (son dinero confirmado: se revierte solo con copia). Si está vacía: restaura `sp_Cierre_Caja_Transferencias_Verificar` (`pre065`), `DROP` de SP, función, trigger, índices y tabla, y repone el CK de la 043 (sin filas `TRANSFERENCIA_SI_LLEGO` posibles, porque solo las escribe el SP).

### 3.5 Tabla `dbo.CAJA_TRANSFERENCIA_SI_LLEGO` (solo inserción)

| Columna | Tipo | Regla |
|---|---|---|
| `SI_LLEGO_ID` | `INT IDENTITY` PK | |
| `TRANSFERENCIA_NO_RECIBIDA_ID` | `INT NOT NULL` FK `CAJA_TRANSFERENCIA` | **único** (`UX_..._NO_RECIBIDA`): una sola vez por N |
| `TRANSFERENCIA_NUEVA_ID` | `INT NOT NULL` FK `CAJA_TRANSFERENCIA` | **único** (`UX_..._NUEVA`) |
| `METODO_ID` | `INT NOT NULL` FK `CAJA_PAGO_METODO` | el método `ORIGEN 'C'` insertado |
| `ASIGNACION_ID`, `CODIGO_ID`, `NFACTURA NVARCHAR(40)`, `EMPRESA_ID`, `DELIVERY_ID` | `INT`/… `NOT NULL` | de la N |
| `MONTO` | `DECIMAL(18,2) NOT NULL` | `CK > 0`; = monto de la N |
| `DONDE` | `VARCHAR(10) NOT NULL` | `CK IN ('RECEPCION','VERIFICAR','HISTORIAL')` (pantalla real) |
| `MOTIVO` | `NVARCHAR(500) NOT NULL` | `CK dbo.fn_Cierre_Caja_Largo_Texto(MOTIVO) BETWEEN 10 AND 500` |
| `REGISTRADO_EN` | `DATETIME2(0) NOT NULL` | default `dbo.fn_Cierre_Caja_Ahora()` |
| `REGISTRADO_POR_ID`, `REGISTRADO_REAL_ID` | `INT NOT NULL` / `INT NULL` | |

Índices: los dos únicos + `IX_..._CODIGO (CODIGO_ID)`. Trigger `TR_CAJA_TRANSFERENCIA_SI_LLEGO_INMUTABLE` `INSTEAD OF UPDATE, DELETE` → `THROW 51444` «El registro de una transferencia que sí llegó no se modifica ni se borra.»

### 3.6 `sp_Caja_Transferencia_Si_Llego`

```sql
-- Contrato (no es la implementación)
CREATE OR ALTER PROCEDURE dbo.sp_Caja_Transferencia_Si_Llego
    @TRANSFERENCIA_ID INT,            -- la N
    @MOTIVO NVARCHAR(4000),           -- 10 a 500 (fn_Cierre_Caja_Largo_Texto)
    @DONDE VARCHAR(10),               -- RECEPCION | VERIFICAR | HISTORIAL
    @EJECUTOR_ID INT,
    @EJECUTOR_REAL_ID INT = NULL,
    @NOMBRE NVARCHAR(100) = NULL
-- RS1: SI_LLEGO_ID, TRANSFERENCIA_NO_RECIBIDA_ID, TRANSFERENCIA_ID, NFACTURA, CODIGO_ID, ASIGNACION_ID,
--      DELIVERY_ID, MONTO, METODO CHAR(1), EFECTIVO, TRANSFERENCIA, METODO_ID, CONFIRMADA_EN
```

1. Fuera de la transacción: `fn_Caja_Transferencia_Puede_Confirmar(@EJECUTOR_ID) = 0` → 51136; `@TRANSFERENCIA_ID < 1` o `@DONDE` fuera de la lista → 51110; motivo → 51414. `@DEL` = `DELIVERY_ID` de la N sin bloqueo; no existe → 51412.
2. `BEGIN TRAN`; candado `CAJA_RECEPCION|DELIVERY|@DEL` (51178) y `sp_Orden_Bloquear_Interno` con la factura (51178): **mismo orden que Corregir** (058:738-744).
3. La N con `UPDLOCK, HOLDLOCK`; la asignación con `UPDLOCK, HOLDLOCK`; `SELECT` de `fn_Caja_Transferencia_Si_Llego(@TRANSFERENCIA_ID)`; `BLOQUEO` no NULL → el `THROW` de §3.2.
4. `EXEC sp_Caja_Transferencia_Informar @NFACTURA, @DELIVERY_ID = @DEL, @MONTO = <monto de la N>, @EJECUTOR_ID, @EJECUTOR_REAL_ID, @ORIGEN = 'I', @SIN_RESULTADO = 1, @R_TRANSFERENCIA_ID = @NUEVA OUTPUT`. Comprobar que la fila `@NUEVA` es de `@ASIG`; si no → 51438.
5. `EXEC sp_Caja_Transferencia_Confirmar @TRANSFERENCIA_ID = @NUEVA, @DONDE = CASE @DONDE WHEN 'HISTORIAL' THEN 'COLA' ELSE @DONDE END, @NOTA = LEFT(N'La transferencia sí llegó: ' + @M, 300), @EJECUTOR_ID, @EJECUTOR_REAL_ID, @NOMBRE, @SIN_RESULTADO = 1, …OUTPUT`. [Seguro] El CK `CK_CAJA_TRANSFERENCIA_DONDE` solo admite COLA/RECEPCION/VERIFICAR; la pantalla real queda en la tabla nueva.
6. `INSERT CAJA_PAGO_METODO` (`ORIGEN 'C'`, `METODO = METODO_NUEVO`, `SALDO`, `EFECTIVO = EFECTIVO_NUEVO`, `TRANSFERENCIA = MONTO`, `TRANSFERENCIA_ID = @NUEVA`, `FORMA_BOT` de `SLS_WA_PAGO_PREGUNTA`, `REEMPLAZA_A_ID = METODO_VIGENTE_ID`, `MOTIVO = LEFT(N'La transferencia sí llegó: ' + @M, 500)`, `REGISTRADO_POR_TIPO 'U'`, ids de sesión) → `@METODO_ID`.
7. `INSERT CAJA_TRANSFERENCIA_SI_LLEGO` → `@SI_ID`.
8. `INSERT SLS_WA_EVENTO` **E69** sin condición de `SLS_WA_ORDEN` (como E62), `AUTOR_TIPO 'USUARIO'`, `CLAVE_IDEMP = 'sillego:' + @SI_ID + ':E69'`, `DATOS_JSON = { siLlegoId, transferenciaNoRecibidaId, transferenciaId, monto, metodoId, metodo, efectivo, transferencia, donde, motivo }`.
9. `EXEC sp_Cierre_Caja_Auditoria_Registrar @ACCION = 'TRANSFERENCIA_SI_LLEGO', @FECHA_DIA = @AHORA, @EJECUTOR_ID, @EJECUTOR_REAL_ID, @MOTIVO = @M, @DETALLE = 'Orden {nf}; monto RD$ {m}; llegó después de No recibida (transferencia N.º {N} → N.º {C})', @TRANSFERENCIA_ID = @NUEVA`.
10. `COMMIT`. `CATCH`: `IF XACT_STATE() <> 0 ROLLBACK; THROW` — salvo 2601/2627 sobre `UX_CAJA_TRANSFERENCIA_SI_LLEGO_NO_RECIBIDA` o `UX_CAJA_TRANSFERENCIA_ACTIVA` → `THROW 51439` (doble clic).

Auditoría resultante por acción: `TRANSFERENCIA_INFORMADA` (Informar), `TRANSFERENCIA_CONFIRMADA` (Confirmar) y `TRANSFERENCIA_SI_LLEGO` (con el motivo). [Probable] Las dos primeras son el rastro normal de una transferencia y conviene conservarlas.

---

## 4. Contratos

### 4.1 Errores (`ReglaNegocioException.CodigoDeNumero`)

| N.º | Código | Uso |
|---|---|---|
| 51436 | `ORDEN_NO_RECIBIDA_RECEPCION` | asignar una orden `FACTURADA`/`DESPACHADA` (también llega como `@CODIGO` del SP de asignación) |
| 51437 | `ORDEN_NO_ASIGNABLE` | asignar una orden en otro estado no válido |
| 51438 | `SI_LLEGO_NO_APLICA` | «sí llegó» no aplica (texto según `BLOQUEO`) |
| 51439 | `SI_LLEGO_YA_REGISTRADO` | ya registrada / doble clic |
| 51444 | `SI_LLEGO_INMUTABLE` | `UPDATE`/`DELETE` en la tabla nueva |
| 51445, 51446 | compuertas 064 up/down | siguen «REGLA» |
| 51447, 51448 | compuertas 065 up/down | siguen «REGLA» |

Se reutilizan: 51110 `VALIDACION`, 51136 `SIN_PERMISO`, 51178 `RECEPCION_OCUPADA`, 51410, 51411, 51412, 51413, 51414 `TRANSFERENCIA_MOTIVO`, 51420, 51424 `ORDEN_NO_ENTREGADA`, 51425 `ORDEN_RECIBIDA_CAJA`. 51403 y 51449 siguen «REGLA»; 51450 sigue `null`.

### 4.2 Endpoints

**E1. `POST /Factura_Asignacion/Factura_Funciones_Asignacion`** (sin cambios de firma; respuesta compatible)
```json
{
  "request": { "fecha": "string", "deliveryId": "int>0", "nFactura": "string", "tipoFactura": "DELIVERY|ENVIOS", "funcion": "1|2|3", "fechaEstado": "string" },
  "response": {
    "type": "object", "required": ["success", "message"],
    "properties": {
      "success": { "type": "boolean" },
      "message": { "type": "string" },
      "codigo": { "enum": [null, "CONFLICTO", "DEV_POR_REVISAR", "DEV_PENDIENTE_ALMACEN", "ORDEN_EN_ALMACEN", "ORDEN_DEVUELTA_COMERCIO", "ORDEN_RECIBIDA_CAJA", "PAGO_APLICADO_DUPLICADO", "ORDEN_NO_RECIBIDA_RECEPCION", "ORDEN_NO_ASIGNABLE", "VALIDACION", "SIN_PERMISO", "ERROR"] },
      "pagoAplicado": { "type": ["number", "null"] }
    }
  },
  "ejemplo_rechazo": { "success": false, "codigo": "ORDEN_NO_RECIBIDA_RECEPCION", "message": "La orden VF-D19753 no se ha recibido en Recepción: recíbela primero.", "pagoAplicado": null },
  "errores_http": { "403": "sin permiso de asignar (D-5 del ADR 020, sin cambios)" }
}
```
HTTP 200 en el rechazo de negocio (como los bloqueos de hoy). `CD_Factura_Asignacion` no cambia (lee `@CODIGO` y `@MENSAJE`).

**E2. `POST /Cierre_Caja/Caja_Transferencia_Si_Llego`** (nuevo; mismo esquema de controlador que `Caja_Transferencia_Confirmar`)
```json
{
  "request": {
    "type": "object", "required": ["transferenciaId", "motivo", "donde"],
    "properties": {
      "transferenciaId": { "type": "integer", "minimum": 1, "description": "la transferencia en N" },
      "motivo": { "type": "string", "minLength": 10, "maxLength": 500 },
      "donde": { "enum": ["RECEPCION", "VERIFICAR", "HISTORIAL"] }
    }
  },
  "response200": {
    "success": true,
    "data": {
      "siLlegoId": 0, "transferenciaNoRecibidaId": 0, "transferenciaId": 0, "nFactura": "VF-D19753", "codigoId": 0, "asignacionId": 0,
      "estado": "CONFIRMADA", "monto": 500.00, "metodo": "TRANSFERENCIA|MIXTO", "efectivo": 1800.00, "transferencia": 500.00, "confirmadaEn": "ISO-8601 UTC"
    }
  },
  "responseError": { "success": false, "codigo": "VALIDACION|TRANSFERENCIA_MOTIVO|TRANSFERENCIA_NO_ENCONTRADA|TRANSFERENCIA_ESTADO_INVALIDO|SI_LLEGO_YA_REGISTRADO|SI_LLEGO_NO_APLICA|ORDEN_RECIBIDA_CAJA|ORDEN_NO_ENTREGADA|INCIDENCIA_ABIERTA|TRANSFERENCIA_MONTO_INVALIDO|TRANSFERENCIA_YA_INFORMADA|RECEPCION_OCUPADA|SIN_PERMISO|ERROR", "message": "texto para el usuario" },
  "errores_http": { "403": "no es interno o no tiene HOME_ADMINISTRATIVO ni FACTURA_DELIVERY_ASIGNAR (DejarConstanciaDeAcceso + AccesoDenegado, como Confirmar)" }
}
```
- Validación C# previa (`ReglasTransferencia`): `transferenciaId > 0`, `donde` en lista cerrada (normalizado a mayúsculas), motivo con la misma medida que el SQL (`MotivoValido` existente); si falla → `VALIDACION`/`TRANSFERENCIA_MOTIVO` sin llamar al SP.
- Tras el COMMIT: `AvisarMensajero(r, "CONFIRMADO")` (helper existente; si falla no cambia nada).
- `metodo` sale de `ReglasMetodoPago.Nombre(...)`; `confirmadaEn` con `HoraRD.AUtc`.
- Ruta nueva en `_ConfiguracionRutas.cshtml`: `Caja_Transferencia_Si_Llego: '@Url.Action("Caja_Transferencia_Si_Llego", "Cierre_Caja")'` junto a `Caja_Transferencia_Confirmar` (la usan Caja, Verificar y el Historial).

**E3. Verificar con el banco** (acción existente que llama a `sp_Cierre_Caja_Transferencias_Verificar`; compatible): cada ítem añade `siLlegoTransferenciaId: integer|null` y `puedeSiLlego: boolean` (solo `true` en el grupo `NO_RECIBIDA`). La entidad del ítem añade `SI_LLEGO_TRANSFERENCIA_ID` y `PUEDE_SI_LLEGO`.

**E4. Recibir dinero** (`POST /Cierre_Caja/Caja_Recepcion_Consultar`): **sin cambios**. Cada ítem de `noRecibidas` ya trae `transferenciaId`, `monto`, `motivo`.

**E5. Historial** (`GET /WhatsAppBot/Pago_Metodos`): **sin cambios**. La pantalla decide con campos existentes (§6.3); el servidor vuelve a validar.

### 4.3 Permisos

| Acción | Controlador | Base de datos |
|---|---|---|
| «La transferencia sí llegó» | `EsInterno() && ReglasTransferencia.PuedeConfirmar(Permisos())` (= `AccionPanelBot.PagoConfirmar`: administrador o `FACTURA_DELIVERY_ASIGNAR`) | `fn_Caja_Transferencia_Puede_Confirmar` (51136) |
| Ver el botón | Caja: `opciones.puedeConfirmar` (ya existe en Recibir dinero); Verificar: el indicador de acciones de hoy; Historial: el permiso de confirmar del panel | — |
| Asignar | sin cambios (ADR 020 D-5) | regla nueva 51436/51437 |

[Seguro] Quien solo tiene «Cierre de caja» ve el bloque «No recibidas» pero no el botón; el texto dice «Pide a quien asigna delivery que lo registre», igual que hoy en «Por confirmar». Esto encaja con la respuesta del dueño sobre permisos separados: sin el permiso, no se ofrece la acción.

---

## 5. Auditoría y traza

| Qué | Dónde | Contenido |
|---|---|---|
| Vínculo N → C | `CAJA_TRANSFERENCIA_SI_LLEGO` | quién, cuándo, motivo, pantalla, monto, método nuevo |
| Auditoría de caja | `CIERRE_CAJA_AUDITORIA` acción `TRANSFERENCIA_SI_LLEGO` | motivo, detalle, `TRANSFERENCIA_ID` nueva (además de `TRANSFERENCIA_INFORMADA` y `TRANSFERENCIA_CONFIRMADA`) |
| Método de pago | `CAJA_PAGO_METODO` `ORIGEN 'C'` | `REEMPLAZA_A_ID`, motivo con el prefijo «La transferencia sí llegó: » |
| Historial del bot | `SLS_WA_EVENTO` **E69** (+ E57; E53 solo si es la primera confirmación de la orden) | `WA_Traza.js`: «La transferencia sí llegó: RD$ {monto} confirmada (antes «No recibida»). Motivo: {motivo}». Familia de pagos, icono `fa-circle-check`, filtro «Pagos» |
| Aviso al mensajero | hub `PagoEstado` `CONFIRMADO` | igual que al confirmar |

---

## 6. Interfaz

### 6.1 Stack visual
[Seguro] Stack del `AGENTS.md`: Bootstrap 5 + jQuery + SweetAlert donde ya se usa; Font Awesome 6 ya cargado. **No se autoriza ninguna librería nueva** (componentes, iconos ni gráficos). Sin layout nuevo. Botón: `btn btn-success` con `fa-circle-check` y texto visible (mismo color que «Confirmar» en Verificar); objetivos ≥ 44 px (`cc-t44`/`wa-btn-44`).

### 6.2 Recibir dinero (`Js/Cierre_Caja/Caja_Recepcion_Transferencias.js` + `Caja_Recepcion.js`)
- En cada `li` de «No recibidas», si `o.puedeConfirmar`: botón «La transferencia sí llegó» (`data-cc-transf="sillego"`, `data-clave = transferenciaId`). Sin permiso: texto «Pide a quien asigna delivery que lo registre».
- Formulario en línea en el mismo bloque (mismo patrón que `htmlMotivo` de «No recibida»): título «La transferencia sí llegó: orden {N.º}», texto «Se registrará una transferencia confirmada de RD$ {monto}. La marca «No recibida» queda en el historial y el mensajero solo entrega el efectivo restante.», motivo 10–500 con contador y errores `aria-invalid`, botones «Registrar que llegó» y «Cancelar».
- `Caja_Recepcion.js`: `postForm(rutas().Caja_Transferencia_Si_Llego, { transferenciaId, motivo, donde: "RECEPCION" })`; éxito → aviso «Listo: la transferencia de la orden {N.º} quedó confirmada.» y **volver a consultar** la recepción (cambia el sello).
- Funciones puras nuevas en el módulo UMD: `htmlSiLlego(item, o)`, `cuerpoSiLlego(item, motivo)`, `buscarNoRecibida(t, clave)`.

### 6.3 Historial de la factura (`WA_Pago_Metodo.js` + `WA_Panel.js` `pintarPagoTraza`)
- Regla pura `puedeSiLlego(p)`: `p.transferenciaEstado === "N" && p.corregible === true && (p.metodo === "T" || p.metodo === "M") && !p.pagoAplicado` y permiso de confirmar del panel. [Probable] coincide con `fn_Caja_Transferencia_Si_Llego` en los casos comunes (`corregible` ya exige entregada, sin recibir, sin incidencia y con saldo; la TR de la fila es la más reciente); el servidor decide los raros (51438).
- `htmlBotonSiLlego(p, o)` junto a «Corregir método»; abre un **modal Bootstrap 800 px** (`modal-lg`) con el patrón del modal «Corregir método de pago»: título «La transferencia sí llegó · {N.º}», resumen (monto, efectivo que quedará), motivo, «Registrar que llegó»/«Cancelar», foco al título, `aria-live` en el resultado, cierre con Escape.
- Éxito: dispara `waMetodoCorregido.waTraza` (el panel recarga el Historial y la Consulta como tras corregir).

### 6.4 Verificar con el banco (`Js/Cierre_Caja/Cierre_Caja_Transferencias.js`)
- Acción nueva en el mapa de acciones: `siLlego: { clave: "siLlego", ruta: "Caja_Transferencia_Si_Llego", titulo: "La transferencia sí llegó", boton: "Registrar que llegó", icono: "fa-circle-check", clase: "btn-success", motivo: true }`, con `donde: "VERIFICAR"`, en las filas `NO_RECIBIDA` con `puedeSiLlego`.
- Filas con `siLlegoTransferenciaId`: chip «Llegó después» (familia «Confirmada» existente) en lugar del botón.
- «Pagos por confirmar» no cambia: solo lista transferencias P (no hay N que mostrar).

### 6.5 Texto engañoso (D-9)
`WA_Pago_Metodo.js` `TEXTOS_BLOQUEO.CONFIRMADA` pasa a «Transferencia confirmada: solo un administrador puede marcarla «No recibida»» (y su prueba `wa-pago-metodo.test.js`). Los textos de las migraciones aplicadas no se editan; el único de una regla vigente con esa frase no existe (la 044 ya los quitó).

### 6.6 Asignación (#297)
- `Devolucion_Reglas.js`: `CODIGOS_BLOQUEO` añade `ORDEN_NO_RECIBIDA_RECEPCION` y `ORDEN_NO_ASIGNABLE` → aviso `warning` «No se puede asignar» con el `message` del servidor.
- `Home_A_F_E_Asignacion.js` (Envíos): si `codigo` es uno de esos dos, `Global.notificar_warning("No se puede asignar", message)` en vez de `notificar_error`.

### 6.7 Textos visibles (para revisión del dueño en development)
«La transferencia sí llegó», «Registrar que llegó», «Llegó después», «Se registrará una transferencia confirmada de RD$ X. La marca «No recibida» queda en el historial y el mensajero solo entrega el efectivo restante.», «Pide a quien asigna delivery que lo registre», «La orden X no se ha recibido en Recepción: recíbela primero.», «La orden X está {estado} y no se puede asignar.» y los mensajes de §3.2.

---

## 7. Seguridad y concurrencia
- **Autorización** en controlador y SP (§4.3). Sin endpoints para mensajeros ni empresas.
- **Validación**: ids `> 0`, `donde` en lista cerrada, motivo 10–500 por la misma medida en C# y SQL; todo con parámetros Dapper; textos escapados (`esc`, `MJ_Esc`). Sin secretos nuevos.
- **Concurrencia**: «sí llegó» toma `CAJA_RECEPCION|DELIVERY|id` y luego `SLS_ORDEN_<nf>` (orden de Corregir): se serializa con Recibir dinero, Confirmar, «No recibida», Corregir y Entregar. Dos «sí llegó» a la vez: el segundo ve `YA_LLEGO` o choca con `UX_CAJA_TRANSFERENCIA_ACTIVA` → 51439. Una recepción abierta falla con 51172 y se reconsulta.
- **Idempotencia**: E69 con `CLAVE_IDEMP` por `SI_LLEGO_ID`; índice único por N.
- **Gobernanza nivel 3**: la 064 **modifica datos de producción** al aplicarse y la 065 añade un camino nuevo de dinero. Copia de seguridad completa antes del `up` y `064_asignacion_recepcion_previa.sql` corrido en production con su resultado anotado en el vault **antes** de desplegar (compuerta humana: el dueño ve las cifras).

---

## 8. Plan de implementación

Rama `feat/295-297-transferencia-llego-asignacion-recepcion` (ya creada desde `origin/development`, v2.32.1). Sin commit ni push sin autorización del dueño. Finales de línea de cada archivo conservados.

### 8.1 `backend-dev` (SQL, C#, CI)
- **B-0** Confirmar en el worktree y en una copia de development: última migración 063; cuerpos base vigentes (`sp_Factura_Funciones_Asignacion` = 062; `sp_Cierre_Caja_Transferencias_Verificar` = 043; CK de auditoría = lista 043, contrastar con `sys.check_constraints`); tipo de `FACTURA_DELIVERY.ESTADO`/`FACTURA_ENVIOS.ESTADO` y formato real de `RECIBIDA_FECHA`/`RECIBIDA_HORA`; libres 51436–51439, 51444–51448 y E69.
- **B-1** Script de solo lectura `mssql_database/tests/064_asignacion_recepcion_previa.sql`: (a) órdenes que corregirá la 064 por tabla y `ESTADO_TEXTO` (VF-D19753 debe salir), (b) `DEVUELTA AL COMERCIO` aparte, (c) `PENDIENTE` con `ESTADO = 0`, sin `RECIBIDA_FECHA` y no API, para revisar a mano (no se corrigen), (d) N vigentes de órdenes entregadas sin recibir (candidatas a «sí llegó»).
- **B-2** `Tests/Referencias/sp_Factura_Funciones_Asignacion.pre064.sql`, `sp_Cierre_Caja_Transferencias_Verificar.pre065.sql`, `CK_CIERRE_CAJA_AUDITORIA_ACCION.pre065.sql`.
- **B-3** `064_asignacion_exige_recepcion.up/down.sql` (§2.3).
- **B-4** `065_transferencia_si_llego.up/down.sql` (§3.4).
- **B-5** Casos SQL `mssql_database/tests/064_asignacion_exige_recepcion_casos.sql` y `065_transferencia_si_llego_casos.sql` (§9.1), cada caso en transacción revertida.
- **B-6** `Tests/PagoAplicado/Integracion/migracion_064.ps1` y `migracion_065.ps1`: up/down/up en LocalDB sobre copia desechable, como `migracion_062.ps1`/`063.ps1` (incluye: la 064 imprime el conteo, el down revierte exactamente, la 065 down se detiene con datos).
- **B-7** CapaEntidad: `ReglaNegocioException` 51436–51439 y 51444; `Caja_Transferencia_Si_Llego_Solicitud`, `Caja_Transferencia_Si_Llego_Resultado`; ítem de Verificar + `SI_LLEGO_TRANSFERENCIA_ID`, `PUEDE_SI_LLEGO`.
- **B-8** CapaDatos: `CD_Caja_Transferencia.Si_Llego` con `ConexionAutor` (como Confirmar; `BotConexionAutorCDTests`).
- **B-9** CapaNegocio: `CN_Caja_Transferencia.Si_Llego`; `ReglasTransferencia.DondeSiLlego(string, out string)` (lista cerrada) reutilizando `MotivoValido`.
- **B-10** `Cierre_CajaController.Caja_Transferencia_Si_Llego` (E2) y propagación en Verificar (E3); ruta en `_ConfiguracionRutas.cshtml`.
- **B-11** `.csproj` con los `.cs` nuevos; compilar con el comando del `AGENTS.md`; ejecutar lo del CI (`csc` + `WhatsAppUnitTests.exe` y `node --test` de `Tests/*`).

### 8.2 `frontend-dev` (interfaz, WCAG 2.1 AA)
- **F-1** Recibir dinero (§6.2).
- **F-2** Historial: `WA_Pago_Metodo.js` (`puedeSiLlego`, `htmlBotonSiLlego`, modal) y `WA_Panel.js` (§6.3).
- **F-3** Verificar con el banco (§6.4).
- **F-4** Texto D-9 (§6.5).
- **F-5** Asignación (§6.6).
- **F-6** `WA_Traza.js`: E69 (§5).
- **F-7** Accesibilidad: foco visible, `aria-describedby` de errores, `aria-live="polite"`, contraste AA, botones ≥ 44 px, sin depender solo del color.
- **F-8** Novedades (§10) y `.csproj` si hay JS nuevos (`publicacion-js-csproj`).

### 8.3 `qa-engineer`
- **Q-1** C#: `Tests/Transferencia/SiLlego065Tests.cs` y `Tests/Asignacion/AsignacionRecepcion064Tests.cs` (estáticas de las migraciones: sin `USE`, compuertas, copia literal del cuerpo base salvo los bloques nuevos, columnas al final, `pre06x` = lo que restaura el `down`, CK con la acción nueva); `ReglaNegocioException` 51436–51439/51444 y 51403/51449 «REGLA»; controlador: 403 a mensajero, empresa, interno sin permiso y sin sesión; `VALIDACION` con `donde` o motivo inválidos; aviso al mensajero tras el éxito. Registradas en el runner `Tests/WhatsAppUnitTests.cs`.
- **Q-2** JS `node --test`: `caja-recepcion-transferencias.test.js` (botón, formulario, cuerpo), `wa-pago-metodo.test.js` (`puedeSiLlego`, texto D-9), `cierre-caja-transferencias` (acción y chip), `wa-traza.test.js` (E69), `devolucion-reglas` (códigos nuevos), `notas-version.test.js`, `publicacion-js-csproj.test.js`.
- **Q-3** Casos SQL de §9.1 y scripts de migración en LocalDB.
- **Q-4** README: versión 2.33.0, registro de cambios y número de pruebas (sin fijar la versión en las pruebas).
- **Q-5** Navegador en development.slsrd.com con el usuario de prueba: (a) orden entregada con transferencia → «No recibida» → «La transferencia sí llegó» desde Recibir dinero, desde Verificar y desde el Historial → Recibir dinero exige solo el efectivo; (b) asignar una orden `FACTURADA` → aviso; recibirla en Recepción → se asigna; (c) VF-D19753 visible en la Consulta tras la 064.

**Orden:** B-0 → B-1 → B-2 → B-3 → B-4 → B-5 → B-6 → B-7 → B-8 → B-9 → B-10 → B-11; F-1…F-8 (pueden empezar tras B-7 con contratos simulados); Q-1…Q-5 → `code-reviewer`.

---

## 9. Pruebas

### 9.1 Casos SQL

| ID | Caso | Esperado |
|---|---|---|
| A-01 | Asignar individual DELIVERY una orden `FACTURADA` | `@RESULTADO=0`, `@CODIGO='ORDEN_NO_RECIBIDA_RECEPCION'`, mensaje con la factura; sin `DELIVERY_ASIGNACION`; `ESTADO_TEXTO` y `ESTADO` sin cambios |
| A-02 | Igual con `DESPACHADA` | igual que A-01 |
| A-03 | Igual con `ANULADA` / `DEVUELTA` | `ORDEN_NO_ASIGNABLE` |
| A-04 | `PENDIENTE` (recibida) | asigna como hoy |
| A-05 | `EN ALMACEN` con devolución | asigna; evento `REASIGNADA_ALMACEN`; mensaje «desde el almacén» |
| A-06 | `EN ALMACEN` con pago aplicado en espera (#287) | asigna y traslada (evento T, E66, `@PAGO_APLICADO`) |
| A-07 | Orden ya asignada | «La factura ya está asignada.» (no 51436) |
| A-08 | ENVIOS `FACTURADA` / `PENDIENTE` | `ORDEN_NO_RECIBIDA_RECEPCION` / asigna |
| A-09 | Masiva con una `FACTURADA` y una `PENDIENTE` | idéntico a la 062 |
| A-10 | Regresión Quitar y Recibir (`FUNCION 2/3`) | idéntico a la 062 |
| A-11 | Datos: `ESTADO=0` en `ASIGNADA`, `E. CLIENTE`, `RECIBIDA`, `EN ALMACEN` (sin asignación, con devolución), `DEVUELTA AL COMERCIO`; envíos `ASIGNADA`/`E. TERMINAL` | pasan a `ESTADO=1` con `RECIBIDA_POR='Migración 064 (#297)'`; respaldo con una fila cada una; `PRINT` con los conteos |
| A-12 | Datos que no se tocan: `ESTADO=0` en `PENDIENTE` (API), `FACTURADA`, `DESPACHADA`, `DEVUELTA`, `ANULADA`; `ASIGNADA` sin asignación ni devolución | sin cambios; sin respaldo |
| A-13 | `up` dos veces | la segunda no corrige nada (`0` y `0`) |
| A-14 | `down` | `ESTADO` y `RECIBIDA_*` exactos a los de antes; una orden recibida a mano después del `up` no se revierte y se informa |
| A-15 | Tras el `up`, `sp_Factura_Delivery_Consultar_H_A` | las órdenes corregidas aparecen |
| S-01 | Orden `E. CLIENTE`, método `M` (1800/500) con `TRANSFERENCIA_ID` = N de 500 → «sí llegó» | nueva fila `C` 500 (`ORIGEN 'I'`), N intacta; método `ORIGEN 'C'` `M` 1800/500 → nueva C; fila en la tabla nueva; E57, E69; auditorías INFORMADA, CONFIRMADA, SI_LLEGO; `fn_Caja_Pago_Metodo`: `COBRO_TRANSFERENCIA=500`, `TR_ESTADO='C'` |
| S-02 | Tras S-01, Recibir dinero | `TR_CONFIRMADA=500`, efectivo exigido 1800; la N no sale en RS6; al registrar: cobro T 500 y E 1800; el cierre del día cuenta 500 como transferencia una vez |
| S-03 | Método `T` por todo el saldo | método `T`, efectivo 0 |
| S-04 | Sin método vigente (entregada desde el panel), N más reciente | se registra; método `T`/`M` derivado del monto |
| S-05 | Repetir S-01 | 51439 |
| S-06 | Orden recibida en caja | 51425; nada cambia |
| S-07 | Orden `ASIGNADA` (no entregada) | 51424 |
| S-08 | Hay una P o C más reciente en la asignación | 51438 (`NO_VIGENTE`) |
| S-09 | Método vigente `E` | 51438 (`METODO_EFECTIVO`) |
| S-10 | Incidencia abierta | 51420 |
| S-11 | N de un pago aplicado (con eventos) | 51438 (`PAGO_APLICADO`) |
| S-12 | Monto de la N mayor que el saldo actual | 51438 (`MONTO_MAYOR_SALDO`) |
| S-13 | Transferencia en P o C | 51413 |
| S-14 | Usuario sin `HOME_ADMINISTRATIVO` ni `FACTURA_DELIVERY_ASIGNAR` | 51136 |
| S-15 | Motivo de 9 / 501 caracteres; `@DONDE` inválido | 51414 / 51110 |
| S-16 | `UPDATE`/`DELETE` en `CAJA_TRANSFERENCIA_SI_LLEGO` | 51444 |
| S-17 | Verificar del día de la N, antes y después | `PUEDE_SI_LLEGO=1` / `SI_LLEGO_TRANSFERENCIA_ID` con la nueva y `PUEDE_SI_LLEGO=0`; resto de columnas y totales idénticos a la 043 |
| S-18 | Concurrencia: dos «sí llegó» a la vez; «sí llegó» contra Recibir dinero del mismo mensajero | uno gana, el otro 51439 / la recepción 51172 o espera el candado; sin filas dobles |
| S-19 | Migración 065: `up` dos veces; `down` sin filas; `down` con filas | repetible / restaura `pre065` y el CK / 51448 |
| S-20 | Regresión: Confirmar, «No recibida», Corregir método, Resolver incidencia | idénticos a hoy |

### 9.2 Criterios de aceptación → pruebas

| Criterio | Pruebas |
|---|---|
| #297 asignar exige recepción (individual, escáner, Envíos) | A-01, A-02, A-03, A-08; C# de códigos; JS `Devolucion_Reglas` |
| #297 reasignar desde almacén y #287 siguen | A-05, A-06; suites 062 en verde |
| #297 corrección de datos reversible y con conteo | A-11 a A-15; `migracion_064.ps1` |
| #295 un paso, C vinculada, N intacta | S-01, S-03, S-04 |
| #295 solo sin recibir en caja y N vigente | S-06, S-07, S-08, S-09, S-11, S-12 |
| #295 Recibir dinero y cierre exigen solo el efectivo real | S-02 |
| #295 motivo, auditoría, E69, aviso al mensajero | S-01, S-15; C# del controlador; JS `WA_Traza` |
| #295 permiso en el servidor | S-14; C# 403 |
| #295 botones en Recibir dinero, Historial y Verificar | JS de F-1, F-2, F-3; S-17; Q-5 |
| D-9 texto | `wa-pago-metodo.test.js` |
| Novedades | `notas-version.test.js` |

---

## 10. Novedades y versión
- `CapaPresentacionAdmin/Js/Notas_Version.js`: entrada **2.33.0** al inicio, fecha del día, `para: ["Interno"]`:
  - `nuevo`: «Si marcaste una transferencia como «No recibida» y sí llegó, ahora puedes registrarlo con el botón «La transferencia sí llegó». Queda confirmada y el mensajero solo entrega el efectivo restante. Dónde: Recibir dinero, Verificar con el banco e Historial de la factura.»
  - `corregido`: «Ya no se puede asignar una orden que no se ha recibido en Recepción: primero hay que recibirla. Las órdenes que se habían asignado así ya aparecen en la Consulta. Dónde: Asignación de Entrega Domicilio y de Envíos.»
  - `mejorado`: «El aviso de una transferencia confirmada ya no menciona una acción que no existe. Dónde: Historial de la factura.»
- `Js/Tutor.js`: nueva clave de `NOVEDADES.Interno`.
- `README.md`: versión actual 2.33.0, registro de cambios (migraciones 064 y 065, errores 51436–51439/51444, E69) y número de pruebas.
- **No** se tocan `VERSION` ni `Web.config`. Las pruebas no fijan el número de versión. Commit con `feat:` y `fix:` (el CI sube a 2.33.0); commits posteriores solo de novedades, README o pruebas: `docs(...)`/`chore(...)`.

---

## 11. Riesgos y despliegue en producción

| ID | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R-1 | La 064 corrige datos en producción al aplicarse | [Seguro] ocurre | Órdenes vuelven a verse en Consulta, bot y Sin coordinar; reportes que filtran `ESTADO = 1` las cuentan | Script previo B-1 corrido en production y anotado **antes**; copia de seguridad; respaldo y `down` exacto; `PRINT` del conteo en el log del despliegue |
| R-2 | `DEVUELTA AL COMERCIO` con `ESTADO = 0` tratada como operativa | [Probable] baja | Aparecen en la Consulta con su estado | Conteo aparte en B-1; si el dueño no la quiere, se quita de la lista antes del despliegue (una línea) |
| R-3 | Órdenes quitadas tras asignarse sin recepción (`PENDIENTE`, `ESTADO = 0`) no se corrigen | [Probable] baja | Siguen ocultas en la Consulta; se pueden asignar (como hoy en la masiva) | Lista «revisar a mano» de B-1; tras la 064 no se producen nuevas (la asignación exige recepción) |
| R-4 | Asignaciones por escáner que hoy «funcionan» sin pasar por Recepción empiezan a rechazarse | [Seguro] es la decisión D-1 | Cambio de hábito en la operación | Mensaje claro con la acción a seguir; novedad 2.33.0 |
| R-5 | Tres filas de auditoría por cada «sí llegó» (informada, confirmada, sí llegó) | [Seguro] | Ruido leve en la auditoría | El detalle de `TRANSFERENCIA_SI_LLEGO` las enlaza; es el rastro real |
| R-6 | `CONFIRMADA_DONDE = 'COLA'` cuando se registra desde el Historial | [Seguro] | Auditoría de Confirmar dice «Pagos por confirmar» | La pantalla real queda en `CAJA_TRANSFERENCIA_SI_LLEGO.DONDE`; no se toca el CK de la tabla de dinero |
| R-7 | E53 no se repite (clave por orden) | [Seguro] | El bot no registra una segunda confirmación | E69 cubre el Historial; el bot no se toca |
| R-8 | Redefinir `sp_Factura_Funciones_Asignacion` y `sp_Cierre_Caja_Transferencias_Verificar` | [Probable] baja | Regresión en asignar o en Verificar | Copia literal del cuerpo vigente + estáticas contra `pre06x`; A-09, A-10, S-17 |
| R-9 | Sesiones paralelas que redefinan los mismos objetos o usen 064/065 | [Probable] media | Conflicto de fusión o de numeración | Regla de ADR 018 §7: rehacer sobre el cuerpo nuevo y renumerar |
| R-10 | Producción salta varias migraciones de golpe (según el aprendizaje, producción estaba en 2.23.4) | [Probable] media | Despliegue largo; la 064 corre al final de la cadena | Desplegar en el orden del CI; verificar con B-1 tras la 063 y antes de la 064 si se hace por pasos |

**Despliegue:** PR a `development` → CI → pruebas en navegador (Q-5) → PR `development` → `production` (solo con `head` development). En producción: copia de seguridad, B-1 anotado en el vault, `up` 064 y 065 por el CI, revisar el `PRINT` de la 064, comprobar VF-D19753 en la Consulta. Reversión: `down` 065 (solo sin filas) y `down` 064 (exacto).

**Consecuencias positivas:** se acaba el rodeo de dos correcciones; la N queda como historial y la C nueva es la que cuenta; la Consulta, el bot y Sin coordinar vuelven a ver las órdenes asignadas sin recepción; la asignación individual y la masiva aplican la misma regla. **Negativas:** una tabla y un SP más en el camino del dinero; más filas de auditoría por acción; la operación debe recibir en Recepción antes de asignar siempre.

ADR listo para aprobación del dueño.
