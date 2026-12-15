---
tags: [SLS, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: devolucion-reasignacion-almacen
issue: 202
estado: APROBADO
fecha: 2026-12-14
actualizado: 2026-12-14
autor: architect
migracion: 045 (provisional; se renumera si choca al fusionar)
---

# ADR 018 - Devolución, reasignación y recepción en almacén (issue #202)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Devolucion reasignacion almacen|Spec - Devolucion reasignacion almacen]] (APROBADA, P-01..P-13) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Devolucion reasignacion almacen|UX - Devolucion reasignacion almacen]] · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 014 - Rediseno mensajes de coordinacion v3|ADR 014]] (reinicio de la coordinación) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 013 - Trazabilidad del dinero|ADR 013]] (recepción de dinero) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Anexo O4 resultados produccion|ADR 005 Anexo O4]] (devoluciones en el bot) · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Sistema-Migraciones-SQL|Sistema-Migraciones-SQL]]

**Diagnóstico:** [Seguro] el fallo no es de "Quitar" ni de "Asignar": falta un **invariante**. Ninguna regla obliga a que una devolución abierta esté a nombre de quien tiene el paquete. La solución es imponer ese invariante en la base y hacerlo cumplir en un único punto de validación, reutilizable por #145.

**Decisión del dueño (14/12/2026):** *"No se permiten traspasos entre mensajeros. Como hace Amazon, si el paquete se devolvió por la razón que sea, debe volver a almacén. Desde almacén deciden si asignarán el paquete a otro mensajero tras la coordinación con el cliente."* No existe el traspaso. El **único camino** de una devolución aceptada es:

**Pendiente de almacén → En almacén → (Asignar a otro mensajero | Devolver al comercio)**

**Invariante:** *toda devolución abierta (Por revisar o Pendiente de almacén) tiene su orden ASIGNADA al mensajero que la pidió*. [Seguro] Sin traspaso, ninguna acción cambia el poseedor de una devolución abierta: el mensajero que la pidió (`DV.DELIVERY_ID`) es siempre el que tiene el paquete hasta que el almacén lo recibe. No hay "mensajero destino" ni estados intermedios.

**Cómo se impone:**
- **Estructura:**
  - índice único filtrado de "una devolución abierta por factura";
  - estados nuevos de la orden y de la devolución.
- **Procedimiento:** función de bloqueos `fn_Factura_Bloqueos_Asignacion` y candado por orden en los escritores.
- **Datos:** migración de corrección para las huérfanas (P-08).

**Lo que sale gratis del invariante:**
- [Probable] Los contadores del panel y de la ruta del mensajero cuadran sin reescribir `sp_Dashboard_Administrativo` ni `sp_Mensajero_Ruta`. Ambos cuentan `DV.DELIVERY_ID` = el que pidió = el que la tiene.
- [Seguro] La asignación masiva ya no puede reasignar una devolución abierta: solo toma órdenes PENDIENTE y ahora también EN ALMACÉN. Lo que falta es informar las omitidas.

Todo va en la **migración 045**. [Seguro] En la carpeta `mssql_database/Migrations/` del worktree (rama `fix/202-devolucion-reasignacion-almacen`, en la v2.20.2 de `origin/development`) la última es la **044** (`044_transferencia_sin_anular`): la 045 sigue libre. [Probable] sigue libre en `origin/development` (no se pudo consultar el remoto sin Bash; regla de renumeración en §7).

Taxonomía: `[Seguro]` verificado en código o docs · `[Probable]` deducción de alta confianza · `[Especulando]` hipótesis no contrastada.

## 0. Paso 0: memoria y código leído

**Memoria:**
- `Aprendizajes/Hipotesis-Validadas.md` y `Aprendizajes.md`: ninguna hipótesis invalidada aplicable (candados, índices filtrados, estados nuevos). No se descarta ninguna alternativa por memoria.
- `Sistema-Migraciones-SQL.md` y `mssql_database/Migrations/README.md`:
  - pares `NNN_nombre.up/down.sql`;
  - SHA-256 inmutable;
  - prohibido `USE`;
  - una corrección siempre es una migración nueva.

**Código leído (solo lectura)** en el worktree de `fix/202-devolucion-reasignacion-almacen`, que es `origin/development` en la v2.20.2.

*SQL:*
- Migraciones 001 (DELIVERY_DEVOLUCION y SP del piloto), 003, 015, 018 (trigger del bot), 019 (`sp_SLS_WA_Listas_Ruta`), 031..035, 038 (`sp_SLS_WA_Orden_Contexto`, `sp_SLS_WA_Alertas`), 041, 042 (`sp_SLS_WA_Traza`), 043 (`fn_Caja_Recepcion_Ordenes`, `sp_Caja_Recepcion_Consultar` y `_Validar_Interno`, `sp_Mensajero_Facturas`, `sp_Caja_Trazabilidad_Orden`) y 044.
- Volcados `mssql_database/Store Procedure/` de `sp_Factura_Funciones_Asignacion`, `sp_Factura_Delivery_Devolucion_Revisar`, `sp_Mensajero_Entregar` y `sp_Mensajero_Devolver`.

*C#:*
- `MensajeroController`, `Factura_AsignacionController`, `HomeController`, `Home_AdministrativoController`, `BaseController`.
- `CN_Mensajero`, `CD_Mensajero`, `CD_Factura_Asignacion`, `ReglaNegocioException`.
- Bot: `ReglasCierreOrden`, `ReaccionesFactura`, `ProcesadorOrden`, `ProcesadorEntrada`.

*JS y vistas:*
- `Home_Administrativo.js`, `Home_A_F_D_Consulta.js`, `_Home_A_Delivery_Consulta.cshtml`, `_Menu.cshtml`, `WA_Traza.js`, `Notas_Version.js`, `Tutor.js`.
- Carpeta `Tests/`.

### 0.1 Hallazgos que condicionan el diseño

| # | Hallazgo | Certeza |
|---|---|---|
| C1 | `sp_Factura_Funciones_Asignacion` **no está en ninguna migración**: solo existe el volcado de la base. La 045 lo redefine con `CREATE OR ALTER` y la `down` restaura el volcado literal | [Seguro] |
| C2 | Asignar individual (FUNCION 1) no mira `ESTADO_TEXTO`. Solo exige que no haya fila en `DELIVERY_ASIGNACION` y que el TOTAL sea > 0. Hoy bloquea una devolución abierta solo de rebote ("La factura ya está asignada.") | [Seguro] |
| C3 | Quitar (FUNCION 2) borra la fila de `DELIVERY_ASIGNACION` y deja la orden PENDIENTE sin mirar devoluciones. Igual hacía Aceptar | [Seguro] |
| C4 | La recepción de dinero vigente (ADR 013/043) sale **toda** de `fn_Caja_Recepcion_Ordenes`: Consultar, Validar_Interno y el sello de "Recibir todas". Las vías antiguas de `Factura_AsignacionController` ya devuelven `MensajeViaAntigua` sin llamar a la base | [Seguro] |
| C5 | El bot reinicia la coordinación cuando ve una devolución `ACEPTADA` con id > `ULT_DEVOLUCION_ID` (`ReglasCierreOrden.EvaluarDevolucion`). Trata `ESTADO_TEXTO = 'PENDIENTE'` como "el paquete está en el almacén" (`MaquinaBot.EstadoFacturaPendiente`, `ReaccionesFactura`, `ListasRuta`). `sp_SLS_WA_Listas_Ruta` solo lista órdenes PENDIENTE/ASIGNADA | [Seguro] |
| C6 | `ReglasCierreOrden.EtiquetaDevueltaAlComercio` ya existe. `CancelarPorFactura` cierra la orden del bot si `FACTURA_API.ESTADO = 5`. **No hay** reacción para una orden no-API devuelta al comercio | [Seguro] |
| C7 | **No existe un permiso específico de devoluciones.** `MensajeroController.Devoluciones_Por_Revisar` y `Devolucion_Revisar` solo comprueban `SessionHelper.GetTipo() == "Interno"`. El acceso visible es el botón `#haDevRevisar` de la Consulta Delivery, dentro de "Inicio A." (`Home_Administrador`), que el menú muestra solo con **`HOME_ADMINISTRATIVO`** (permiso "Home Administrativo"; `BaseController.EsAdministrador()`) | [Seguro] |
| C8 | `Factura_AsignacionController.Factura_Funciones_Asignacion` y la masiva **no validan permiso en el servidor**: solo hay `[ValidarSesion]` y la comprobación en el JS | [Seguro] (fuera de alcance, ver §8) |
| C9 | El tipo de usuario del mensajero en las novedades es `"Delivery"` (no "Mensajero") | [Seguro] |
| C10 | `FACTURA_DELIVERY.ESTADO_TEXTO` es `varchar(50)`, `DELIVERY_DEVOLUCION.ESTADO` es `varchar(20)` y `DELIVERY_ASIGNACION.ESTADO` es `nchar(50)` | [Seguro] |
| C11 | La liquidación al comercio toma `DA.ESTADO = 'RECIBIDA'` / `'E. TERMINAL'`: una orden sin fila de asignación no entra | [Seguro] para 012 · [Probable] que P-11 se cumple sin tocar la liquidación (QA lo verifica) |
| C12 | Los códigos de error 51100-51199 y 51400-51449 están ocupados, y otras sesiones paralelas pueden tomar más. Las acciones de devolución de hoy usan `@RESULTADO/@MENSAJE OUTPUT`, no `THROW` | [Seguro] |

## 1. Contexto: historias cubiertas

| HU | Cobertura |
|---|---|
| HU-01 Bloquear Quitar/Asignar | `fn_Factura_Bloqueos_Asignacion` + candado por orden en `sp_Factura_Funciones_Asignacion` (§2.4, §5.2) |
| HU-02 Masiva con omitidas | `sp_Factura_Delivery_Envios_Asignacion_Masiva` con `OUTPUT` atómico y conjunto de omitidas (§5.3) |
| HU-03 Aceptar sin liberar + caja | `sp_Factura_Delivery_Devolucion_Revisar` → `PENDIENTE ALMACEN`; `fn_Caja_Recepcion_Ordenes` excluye (§5.4, §5.10) |
| HU-04 Recibir en almacén | `sp_Devolucion_Recibir_Almacen` + fotos opcionales (§5.5) |
| HU-05 Reasignar / Devolver al comercio | Único camino de salida del almacén. Asignar (individual y masiva) acepta `EN ALMACEN`; `sp_Devolucion_Devolver_Comercio` (§5.6) |
| HU-06 Traspaso | **No aplica** (decisión del dueño 14/12/2026: no hay traspasos entre mensajeros). Sin tabla, estados, SP, endpoints ni pantalla. La spec y el UX deben retirar esta historia (§9) |
| HU-07 Por revisar coherente | `sp_Factura_Delivery_Devoluciones` con el mensajero actual; Entregar cancela cualquier Por revisar (§5.4, §5.8) |
| HU-08 Contadores | Invariante (E1) + `sp_Devolucion_Almacen_Resumen` (§5.9) |
| HU-09 Portal | `sp_Mensajero_Facturas` (columnas añadidas) + `sp_Mensajero_Entregar` bloqueado (§5.8) |
| HU-10 Historial | `DELIVERY_DEVOLUCION_EVENTO` + `sp_Devolucion_Eventos_Orden` → `WA_Traza.js` (§5.11) |
| HU-11 Corrección | Bloque de datos de la 045 → `REASIGNADA` + evento `CORRECCION`; script previo de consulta (§5.12) |
| HU-12 Permisos | `EsAdministrador()` (Interno + `HOME_ADMINISTRATIVO`) en todas las acciones de almacén y de revisión (§6, Q7 confirmada) |
| HU-13 Novedades | `Notas_Version.js` + claves `NOVEDADES.Interno` y `NOVEDADES.Delivery` (§7, F-12) |

## 2. Decisión

### 2.1 Modelo de estados

**Estados de la devolución** (`DELIVERY_DEVOLUCION.ESTADO`, sin tildes por compatibilidad):

| Valor guardado | Negocio (spec §2.1) | Abierta |
|---|---|---|
| `POR REVISAR` | Por revisar | Sí |
| `RECHAZADA` | Rechazada | No |
| `PENDIENTE ALMACEN` | Pendiente de almacén | Sí |
| `EN ALMACEN` | En almacén | No |
| `DEVUELTA COMERCIO` | Devuelta al comercio | No (final) |
| `CANCELADA` | Cancelada | No |
| `REASIGNADA` | Reasignada (solo la corrección) | No |
| `ACEPTADA` | Histórico anterior a esta versión (P-08) | No, no se toca |

Un `CHECK` restringe los valores (§5.1).

**Estados nuevos de la orden** (`FACTURA_DELIVERY.ESTADO_TEXTO`, P-13): `EN ALMACEN` y `DEVUELTA AL COMERCIO`. El panel los muestra como "EN ALMACÉN" y "DEVUELTA AL COMERCIO" (mapa de `ESTADO_TEXTO` en JS). En la Consulta, `ESTADO_ID`: 6 = EN ALMACEN, 7 = DEVUELTA AL COMERCIO (el 5 ya es ANULADA).

```mermaid
stateDiagram-v2
    [*] --> POR_REVISAR: mensajero Devolver (orden ASIGNADA a A)
    POR_REVISAR --> RECHAZADA: Rechazar (nota) - sigue con A
    POR_REVISAR --> CANCELADA: Entregar al cliente
    POR_REVISAR --> PENDIENTE_ALMACEN: Aceptar - orden sigue ASIGNADA a A
    POR_REVISAR --> REASIGNADA: corrección 045 (solo datos viejos)
    PENDIENTE_ALMACEN --> EN_ALMACEN: Recibir en almacén - orden EN ALMACEN, sin mensajero
    EN_ALMACEN --> EN_ALMACEN: Asignar a otro mensajero (Historial "Reasignada desde el almacén") - orden ASIGNADA
    EN_ALMACEN --> DEVUELTA_COMERCIO: Devolver al comercio - orden DEVUELTA AL COMERCIO (final)
```

[Seguro] Desde `PENDIENTE ALMACEN` la única salida es "Recibir en almacén". Ninguna acción mueve el paquete de un mensajero a otro sin pasar por el almacén.

La pestaña "En almacén" lista por el **estado de la orden** (`ESTADO_TEXTO = 'EN ALMACEN'`), no por el de la devolución. Así una orden reasignada desde el almacén sale de la pestaña aunque su devolución siga como `EN ALMACEN` (cerrada).

### 2.2 Qué hace cada acción con las tablas

| Acción | `DELIVERY_DEVOLUCION` | `DELIVERY_ASIGNACION` | `FACTURA_DELIVERY` | `FACTURA_API` (tipo 2) |
|---|---|---|---|---|
| Devolver (mensajero) | INSERT `POR REVISAR` | sin cambio | sin cambio | sin cambio |
| Rechazar | `RECHAZADA` | sin cambio | sin cambio | sin cambio |
| **Aceptar** | `PENDIENTE ALMACEN` + `ACEPTADA_UTC` | **sin cambio** (sigue `ASIGNADA` a A) | sin cambio | sin cambio |
| **Recibir en almacén** | `EN ALMACEN` + `ALMACEN_*` | DELETE (igual que Quitar) | `EN ALMACEN`, `DELIVERY_ID = NULL`, `EFECTIVO/TRANSFERENCIA = 0`, `CONFIRMACION = ''` | `MENSAJERO_ID = NULL`, `ESTADO = 2` |
| Asignar desde el almacén | sin cambio + evento `REASIGNADA_ALMACEN` | INSERT `ASIGNADA` | `ASIGNADA` | `ESTADO = 3` |
| **Devolver al comercio** | `DEVUELTA COMERCIO` + `COMERCIO_*` | sin fila | `DEVUELTA AL COMERCIO` | **`ESTADO = 5`** (P-05) |
| Entregar (mensajero) con Por revisar | `CANCELADA` | `E. CLIENTE` | `E. CLIENTE` | `4` |

[Seguro] Todo cambio de `ESTADO_TEXTO` pasa por el trigger de la 018. Ese trigger:
- escribe `FACTURA_DELIVERY_ESTADO_HIST` (con autor por `SESSION_CONTEXT` si la conexión es `ConexionAutor`);
- pone `SENAL = 1` en `SLS_WA_ORDEN`.

Por eso el bot se entera de "Recibir en almacén" y de "Devolver al comercio" sin cambiar el trigger.

### 2.3 Bot de WhatsApp (P-12 y coherencia mínima)

Cambios **mínimos y puros**:
1. **Reinicio al recibir en almacén (P-12):**
   - `ReglasCierreOrden.EvaluarDevolucion` toma como "aceptada" una devolución con estado en `{ACEPTADA, EN ALMACEN, DEVUELTA COMERCIO}`, mediante la constante `EstadosDevolucion.LlegoAlAlmacen`.
   - `PENDIENTE ALMACEN` **no** dispara nada: la orden sigue `EN_RUTA` y el bot no ofrece ruta nueva (HU-04 E6).
   - La coordinación con el cliente para el nuevo intento ocurre siempre con el paquete ya en el almacén, que es lo que pide la decisión del dueño.
2. **`EN ALMACEN` equivale a `PENDIENTE` para el bot:**
   - lo hace una función pura nueva, `CapaEntidad.WhatsAppBot.EstadoFacturaBot.Normalizar(string)`;
   - se aplica en `CD_WhatsAppBot` al materializar `BotOrden` del contexto, un solo punto;
   - también en `ListasRuta` (el contador `SinAsignar` cuenta los dos estados);
   - `sp_SLS_WA_Listas_Ruta` se redefine con `IN ('PENDIENTE', 'EN ALMACEN', 'ASIGNADA')`.
3. **Orden no-API devuelta al comercio (Q9, confirmada por el dueño):**
   - `ReaccionesFactura.Evaluar` añade, delante de `E. CLIENTE`: `fe == "DEVUELTA AL COMERCIO"` → `CANCELADA`, etiqueta `DEVUELTA_AL_COMERCIO` (constante existente), E05 `DEVUELTA_AL_COMERCIO`;
   - `ProcesadorEntrada.FacturaCerrada` incluye ese estado;
   - el bot cierra la orden y deja de escribir al cliente.

[Seguro] La alerta `RECIBIDA_CON_DEVOLUCION` de `sp_SLS_WA_Alertas` solo cuenta `POR REVISAR`: una devolución cerrada deja de alertar (HU-10 E2) sin tocar el SP.

### 2.4 Punto de validación de Quitar/Asignar, extensible para #145

`dbo.fn_Factura_Bloqueos_Asignacion(@NFACTURA NVARCHAR(20), @TIPO VARCHAR(10), @FUNCION CHAR(1))` es una **función en línea** (TVF):
- devuelve **todas** las reglas que bloquean, una fila por regla;
- quien la llama toma `TOP (1) ... ORDER BY PRIORIDAD`.

Cada rama es un `UNION ALL` con su propia prioridad y su mensaje ya compuesto. #145 añade su rama en **su** migración (`CREATE OR ALTER FUNCTION` con todas las ramas actuales más la suya). No toca `sp_Factura_Funciones_Asignacion` ni la masiva.

| Prioridad | CODIGO | Aplica a FUNCION | Condición | Mensaje (UX §4.1; verbo según FUNCION) |
|---|---|---|---|---|
| 10 | `DEV_POR_REVISAR` | 1, 2 | devolución abierta `POR REVISAR` | "La orden {N.º} tiene una devolución por revisar. Acéptala o recházala en Devoluciones por revisar antes de quitarla / reasignarla." |
| 20 | `DEV_PENDIENTE_ALMACEN` | 1, 2 | devolución abierta `PENDIENTE ALMACEN` | "El paquete de la orden {N.º} sigue con {mensajero}. Debe volver al almacén: recíbelo allí antes de reasignarlo." |
| 30 | *(sin uso)* | — | Era el traspaso por confirmar; retirada por la decisión del dueño. El número no se reutiliza | — |
| 40 | `ORDEN_DEVUELTA_COMERCIO` | 1, 2 | `ESTADO_TEXTO = 'DEVUELTA AL COMERCIO'` | "La orden {N.º} se devolvió al comercio el {dd/mm/aaaa} y está cerrada." |
| 45 | `ORDEN_EN_ALMACEN` | 2 | `ESTADO_TEXTO = 'EN ALMACEN'` | "La orden {N.º} está en el almacén y no tiene mensajero. Asígnala a un mensajero o devuélvela al comercio." |
| 50 | *(reservado #145)* `ORDEN_RECIBIDA_CAJA` | 2 | lo define #145 | lo define #145 |

**Columnas de salida:**
- `PRIORIDAD INT`, `CODIGO VARCHAR(40)`, `MENSAJE NVARCHAR(400)`;
- `MENSAJERO NVARCHAR(150) NULL`, `FECHA DATE NULL`.

**Reglas de la función:**
- Las ramas 10 y 20 solo aplican a `@TIPO = 'DELIVERY'`. Envíos no tiene devoluciones (H10).
- La función no tiene `SCHEMABINDING`, para que se pueda redefinir sin tocar a quien la usa.
- La 045 deja un comentario `-- #145: añadir aquí la rama 50` en el cuerpo.

### 2.5 Concurrencia (HU-01 E4, HU-03 E4)

[Seguro] Sin traspaso desaparece el único escritor que cambiaba el poseedor de una devolución abierta desde otra sesión (la confirmación del mensajero B). Las carreras que quedan son interno contra interno y interno contra el mensajero que pidió (Devolver/Entregar).

- **Candado por orden:** `dbo.sp_Orden_Bloquear_Interno @NFACTURA, @OK BIT OUTPUT` es un procedimiento interno que hace `sp_getapplock @Resource = N'SLS_ORDEN_' + NFACTURA normalizada, @LockMode = 'Exclusive', @LockOwner = 'Transaction', @LockTimeout = 5000`.
  - Lo llaman dentro de su transacción los **siete** escritores de asignación y devolución: Funciones_Asignacion, Masiva, Devolver, Revisar, Recibir_Almacen, Devolver_Comercio y Entregar.
  - Si vence el tiempo, el resultado es `CONFLICTO`.
- **Masiva:** toma los candados de su lista **ordenada ascendente** y sin duplicados. Así no hay ciclos de interbloqueo: cada escritor individual toma un solo candado.
- **Transiciones guardadas:** cada `UPDATE` de estado lleva el estado esperado en el `WHERE` y se comprueba `@@ROWCOUNT`. Si es 0, el resultado es `DEV_ESTADO_CAMBIO`, con el estado actual en el mensaje.
- **Masiva atómica:** `UPDATE FACTURA_DELIVERY ... OUTPUT inserted.NFACTURA, deleted.ESTADO_TEXTO INTO @asig WHERE ESTADO_TEXTO IN ('PENDIENTE','EN ALMACEN') AND NOT EXISTS (bloqueo)`, y **después** el INSERT en `DELIVERY_ASIGNACION` desde `@asig`. Hoy hace INSERT y luego UPDATE, con una carrera posible entre dos masivas.
- **Aceptar contra Recepción de dinero:** Aceptar lee la fila de `DELIVERY_ASIGNACION` con `WITH (UPDLOCK, HOLDLOCK)`, el mismo bloqueo que toma `sp_Caja_Recepcion_Validar_Interno`.
  - Si la recepción gana, la orden queda `RECIBIDA` y Aceptar responde `DEV_ORDEN_NO_COINCIDE`.
  - Si Aceptar gana, la recepción relee `fn_Caja_Recepcion_Ordenes`, que ya la excluye, y lanza 51177.
- **Índice único filtrado** `UX_DELIVERY_DEVOLUCION_ABIERTA (NFACTURA) WHERE ESTADO IN ('POR REVISAR','PENDIENTE ALMACEN')`: es la última barrera ante dos devoluciones abiertas de la misma factura.

**Idempotencia:**
- Repetir Aceptar, Recibir o Devolver al comercio sobre una devolución que ya cambió no altera nada y devuelve `DEV_ESTADO_CAMBIO`.
- La migración es repetible: `IF COL_LENGTH ... IS NULL`, `IF OBJECT_ID ... IS NULL`, `CREATE OR ALTER`. El UPDATE de corrección se filtra por `ESTADO = 'POR REVISAR'`.

```mermaid
sequenceDiagram
    participant UI as Almacén de devoluciones (JS)
    participant C as Almacen_DevolucionesController
    participant N as CN_Devolucion_Almacen
    participant SP as sp_Devolucion_Recibir_Almacen
    participant T as trigger 018 / SLS_WA_ORDEN
    participant B as Worker del bot
    UI->>C: POST Recibir (devolucionId, nota?, fotos[0..3])
    C->>C: EsAdministrador() o 403; valida y guarda fotos (WebP)
    C->>N: Recibir(...)
    N->>SP: ConexionAutor (autor = usuario)
    SP->>SP: applock SLS_ORDEN_{NF}; ESTADO='PENDIENTE ALMACEN'? DA ASIGNADA al que pidió?
    SP->>SP: DELETE DA; FD -> EN ALMACEN; DV -> EN ALMACEN; evento RECIBIDA_ALMACEN
    SP-->>T: UPDATE ESTADO_TEXTO dispara historial + SENAL=1
    SP-->>N: RESULTADO=1, CODIGO=null, MENSAJE
    N-->>C: si falla: borra las fotos guardadas
    C-->>UI: { resultado, codigo, mensaje, data }
    B->>B: contexto: FacturaEstado EN ALMACEN -> PENDIENTE; DV EN ALMACEN -> Recoordinar (ADR 014)
```

## 3. Decisión de stack visual y UI

- **Librería de componentes:** sin cambios. Se mantiene **Bootstrap 5 + jQuery + DataTables + SweetAlert v1**, con los helpers `SLS_Estado`/`SLS_Ico` (`_Layout.cshtml`), `WA_Chips.FAMILIAS` y `Mensajero.css` (`mj-*`).
  - Justificación [Seguro]: es el stack obligatorio del `CLAUDE.md`/`AGENTS.md` del proyecto, el UX lo reutiliza sin design system nuevo y meter otra librería rompería la coherencia del panel.
- **Iconografía:** **Font Awesome 6** (ya cargado). Se añaden al mapa `SLS_ICO_MAP` las entradas `almacen: 'fa-warehouse'` y `comercio: 'fa-store'`.
- **Gráficos:** ninguno. Los contadores son tarjetas de texto (UX §5.2). No se autoriza ninguna librería de gráficos.
- **Layout shell:** el existente: barra lateral `_Menu.cshtml` y carga parcial por `.ajax-link`. La pantalla nueva usa el contenedor de la Consulta con dos pestañas `nav-tabs` (Pendientes de almacén y En almacén) y una tabla DataTables (UX §5.2, sin la pestaña de traspasos).
- **Dependencias autorizadas:** **ninguna nueva**. `frontend-dev` no instala paquetes. Todo archivo JS, CSS o cshtml nuevo debe añadirse al `CapaPresentacionAdmin.csproj` (`Tests/Notas/publicacion-js-csproj.test.js` lo verifica).
- [Seguro] `npx modern-web-guidance` no aplica a este stack (MVC 5 + jQuery). La revisión de compatibilidad la cubre el patrón ya en uso. Se asigna igualmente a `qa-engineer` el `legacy-scan` de los JS nuevos (Q-7).

## 4. Alternativas descartadas

| Alternativa | Por qué se descarta |
|---|---|
| A1. Cambiar `DELIVERY_ASIGNACION.ESTADO` a un valor nuevo (p. ej. `P. ALMACEN`) para que la recepción de dinero y "Entregar" la excluyan solos | [Seguro] Rompe el negocio de la spec ("la orden sigue ASIGNADA", §2.2). `ASIGNADA` lo leen decenas de consultas del bot, de la Torre, de Listas por ruta y del aviso en ruta B20. El cambio es invisible pero muy disperso. Es más barato excluir en `fn_Caja_Recepcion_Ordenes`, la única fuente de caja (C4) |
| A2. Que "Quitar"/"Asignar" cierren la devolución en automático (`REASIGNADA`) en vez de bloquear | Contradice HU-01 y el objetivo "la devolución sigue al paquete": se pierde dónde está el paquete físico |
| A3. Mantener "En almacén" como etiqueta sobre `PENDIENTE` | La descartó el dueño en P-13 |
| A4. Reescribir `sp_Dashboard_Administrativo` y `sp_Mensajero_Ruta` para contar por el mensajero actual | [Probable] No hace falta: el invariante hace que el que pidió sea el que la tiene. Esos SP son de los más redefinidos (031, 032, 033, 035, 041) y con sesiones paralelas activas: el riesgo de choque es alto para un beneficio nulo |
| A5. Errores con `THROW` en un rango nuevo 514xx | Las acciones de devolución ya devuelven `@RESULTADO/@MENSAJE`. Un rango nuevo choca con las migraciones paralelas (C12). Se añade `@CODIGO VARCHAR(40) OUTPUT` con valores por defecto, compatible con los que ya llaman |
| A6. Escribir los pasos de la devolución en `SLS_WA_EVENTO` | Ese registro es de la orden del bot: una factura sin orden del bot (cargada antes de activarlo) quedaría sin Historial. Se usa una tabla propia `DELIVERY_DEVOLUCION_EVENTO` que el Historial une como 3.ª fuente |
| A7. Redefinir `sp_SLS_WA_Traza` para añadir los eventos | La 042 lo acaba de redefinir y otras sesiones del bot pueden hacerlo. Se usa un SP aparte, `sp_Devolucion_Eventos_Orden`, que `CN_WhatsAppBot.TrazaAsync` llama y añade a `BotTraza.Devoluciones` |
| A8. Cambiar el trigger de la 018 para que `EN ALMACEN` cree la orden del bot | Riesgo alto: es un trigger caliente. Solo afecta a facturas sin orden del bot, anteriores a su activación (§8, R7) |
| A9. Traspaso directo del paquete entre mensajeros (tabla `DELIVERY_DEVOLUCION_TRASPASO`, confirmación del mensajero destino) | **Descartada por el dueño (14/12/2026):** todo paquete devuelto vuelve al almacén y desde allí se decide, tras coordinar con el cliente. [Seguro] Además simplifica: un estado, una tabla, tres SP, tres endpoints, una regla de bloqueo y una carrera entre sesiones menos |

## 5. Contratos

Convención de respuesta de las acciones nuevas o cambiadas, la misma de `MensajeroController`:

```json
{ "resultado": true, "codigo": null, "mensaje": "texto para el usuario", "data": { } }
```

En error de negocio: `resultado:false` y `codigo` según el catálogo §5.13, con HTTP 200. Sin permiso: **HTTP 403** sin cuerpo (`AccesoDenegado()`; en el JS, `Global.manejarError403`). Las rutas de Asignación conservan `{ success, message }` y añaden `codigo`.

### 5.1 Esquema y datos (migración 045)

**Archivos:**
- `mssql_database/Migrations/045_devolucion_almacen.up.sql` y `.down.sql`;
- `mssql_database/tests/045_devoluciones_huerfanas_previa.sql`, solo lectura (HU-11 E3);
- `mssql_database/tests/045_devolucion_almacen_casos.sql`, casos de integración al estilo de `026_..._casos.sql`.

**Compuerta del `up`:** `THROW 51200` si falta la 043 (`COL_LENGTH` de `TR_POR_CONFIRMAR` en `fn_Caja_Recepcion_Ordenes` o `OBJECT_ID('dbo.CAJA_TRANSFERENCIA')`) o la 019 (`sp_SLS_WA_Listas_Ruta`). El 51200 es el precedente de la 042.

`DELIVERY_DEVOLUCION`: columnas nuevas, todas `NULL` y solo `ALTER ... ADD` si no existen.

| Columna | Tipo | Uso |
|---|---|---|
| `ACEPTADA_UTC` | `DATETIME2(0)` | Antigüedad y vencida (72 h) |
| `ALMACEN_UTC`, `ALMACEN_POR_ID`, `ALMACEN_POR` | `DATETIME2(0)`, `INT`, `NVARCHAR(100)` | Quién recibió y cuándo |
| `ALMACEN_NOTA`, `ALMACEN_FOTOS` | `NVARCHAR(300)`, `VARCHAR(MAX)` | Opcionales (P-07); rutas `~/Devoluciones/x.webp` separadas por `|`, igual que `FOTOS` |
| `COMERCIO_UTC`, `COMERCIO_POR_ID`, `COMERCIO_POR` | `DATETIME2(0)`, `INT`, `NVARCHAR(100)` | Devolución al comercio |
| `COMERCIO_PERSONA`, `COMERCIO_NOTA` | `NVARCHAR(100)`, `NVARCHAR(300)` | Persona obligatoria; nota opcional |
| `CIERRE_MOTIVO` | `NVARCHAR(200)` | Motivo de la corrección (`REASIGNADA`) |

[Seguro] Se retira la columna `ALMACEN_ENTREGO_ID`: sin traspaso, quien entrega el paquete en el almacén es siempre el que pidió (`DELIVERY_ID`).

Además en `DELIVERY_DEVOLUCION`:
- `CK_DELIVERY_DEVOLUCION_ESTADO CHECK (ESTADO IN ('POR REVISAR','RECHAZADA','PENDIENTE ALMACEN','EN ALMACEN','DEVUELTA COMERCIO','CANCELADA','REASIGNADA','ACEPTADA'))`. Se crea `WITH CHECK` **después** de la corrección. Si hay valores desconocidos, la compuerta `THROW 51200` los lista y no se crea a medias.
- Índice `UX_DELIVERY_DEVOLUCION_ABIERTA` (§2.5), creado después de la corrección.
- Índice `IX_DELIVERY_DEVOLUCION_ESTADO (ESTADO) INCLUDE (NFACTURA, DELIVERY_ID, ACEPTADA_UTC)` para la pantalla de almacén y los contadores.

**Tabla nueva `DELIVERY_DEVOLUCION_EVENTO`** (solo se añade, nunca se modifica):
- `EVENTO_ID INT IDENTITY` PK y `DEVOLUCION_ID INT NOT NULL` FK;
- `NFACTURA NCHAR(20) NOT NULL`;
- `TIPO VARCHAR(30) NOT NULL CHECK IN ('SOLICITADA','RECHAZADA','ACEPTADA','RECIBIDA_ALMACEN','REASIGNADA_ALMACEN','DEVUELTA_COMERCIO','CANCELADA_ENTREGA','CORRECCION')`;
- `FECHA_UTC DATETIME2(3) NOT NULL DEFAULT SYSUTCDATETIME()`;
- `AUTOR_TIPO VARCHAR(10) CHECK IN ('INTERNO','MENSAJERO','SISTEMA')`, `USUARIO_ID INT NULL`, `USUARIO_NOMBRE NVARCHAR(100) NULL`;
- `DELIVERY_ID INT NULL`: el mensajero implicado (el que pidió; en `REASIGNADA_ALMACEN`, el nuevo mensajero);
- `NOTA NVARCHAR(300) NULL`, `FOTOS VARCHAR(MAX) NULL`, `PERSONA NVARCHAR(100) NULL`;
- índice `IX_DEVOLUCION_EVENTO_NFACTURA (NFACTURA, EVENTO_ID)`.

**Relleno inicial de eventos (repetible con `NOT EXISTS`):**
- `SOLICITADA` por cada devolución existente, en `FECHA_REGISTRO` pasada a UTC con `DATEADD(MINUTE, DATEDIFF(MINUTE, GETDATE(), GETUTCDATE()), FECHA_REGISTRO)`.
- `ACEPTADA`/`RECHAZADA` cuando `REVISADO_POR` no es nulo, con la fecha de `REVISION_FECHA` + `REVISION_HORA` si se puede leer (`TRY_CONVERT`); si no, `FECHA_REGISTRO`.
- Las `CANCELADA` antiguas no tienen hora: sin evento.

**Funciones nuevas:**
- `dbo.fn_Devolucion_Abierta(@NFACTURA)`, TVF en línea:
  - devuelve `DEVOLUCION_ID`, `ESTADO`, `PIDIO_ID`, `MOTIVO`, `ACEPTADA_UTC`;
  - es la única fuente de "abierta", que usan los bloqueos, la caja, Entregar y el portal.
- `dbo.fn_Devolucion_Vencida_Horas()` devuelve `72` (P-06, PA-1 confirmada). El umbral queda en un solo sitio.
- `dbo.fn_Factura_Bloqueos_Asignacion(...)` (§2.4).

**Procedimientos redefinidos** (`CREATE OR ALTER` sobre el **último cuerpo vigente**; `down` restaura ese cuerpo):

| Objeto | Cuerpo base | Cambio |
|---|---|---|
| `sp_Factura_Funciones_Asignacion` | volcado (C1) | `@CODIGO VARCHAR(40) = NULL OUTPUT` al final; candado; bloqueos antes de todo; FUNCION 1 acepta `EN ALMACEN` y escribe `REASIGNADA_ALMACEN`; mensaje de éxito específico (§5.2) |
| `sp_Factura_Delivery_Envios_Asignacion_Masiva` | 001 | candados ordenados; `UPDATE ... OUTPUT`; `EN ALMACEN`; conjunto de omitidas (§5.3) |
| `sp_Mensajero_Devolver` | 001 | candado; rechaza si hay **cualquier** devolución abierta de la factura; evento `SOLICITADA`; `@CODIGO` |
| `sp_Factura_Delivery_Devolucion_Revisar` | 001 | Aceptar → `PENDIENTE ALMACEN` sin liberar; Rechazar nombra al mensajero actual; `UPDLOCK` en DA; `@CODIGO` (§5.4) |
| `sp_Factura_Delivery_Devoluciones` | 001 | mensajero actual y "pidió"; estados nuevos; con `@POR_REVISAR=1` solo `POR REVISAR` |
| `sp_Mensajero_Entregar` | 001 | bloqueo P-04; cancela **cualquier** `POR REVISAR` de la factura; evento; `@CODIGO` (§5.8) |
| `sp_Mensajero_Facturas` | 043 | columnas de devolución **al final** (§5.8) |
| `sp_Mensajero_Devoluciones` | 001 | estados nuevos |
| `sp_Factura_Delivery_Consultar_H_A` | 001 | `ESTADO_ID` 6/7; `DEVOLUCIONES` cuenta los estados aceptados (`ACEPTADA`, `PENDIENTE ALMACEN`, `EN ALMACEN`, `DEVUELTA COMERCIO`); columna nueva `DEV_ABIERTA_ESTADO` |
| `fn_Caja_Recepcion_Ordenes` | 043 | `AND NOT EXISTS (fn_Devolucion_Abierta ... ESTADO = 'PENDIENTE ALMACEN')` en el WHERE interno (§5.10) |
| `sp_SLS_WA_Listas_Ruta` | 019 | `IN ('PENDIENTE','EN ALMACEN','ASIGNADA')` |

**Procedimientos nuevos:**
- `sp_Orden_Bloquear_Interno`;
- `sp_Devolucion_Recibir_Almacen`, `sp_Devolucion_Devolver_Comercio`;
- `sp_Devolucion_Almacen_Listar`, `sp_Devolucion_Almacen_Resumen`;
- `sp_Devolucion_Estado_Orden`, `sp_Devolucion_Eventos_Orden`;
- `sp_Devolucion_Excluidas_Recepcion`.

**`down`:**
- Restaura los 11 cuerpos anteriores y borra los objetos nuevos (procedimientos, funciones, CHECK e índices).
- La tabla `_EVENTO` y las columnas nuevas se **conservan**, con el borrado comentado como en la 001: son datos.
- Convierte los datos para que el código anterior los entienda:
  - órdenes `EN ALMACEN` → `PENDIENTE`;
  - devoluciones `PENDIENTE ALMACEN` → `POR REVISAR` (la orden sigue ASIGNADA);
  - devoluciones `EN ALMACEN` y `DEVUELTA COMERCIO` → `ACEPTADA`.
- Las órdenes `DEVUELTA AL COMERCIO` se dejan como están y se documenta.

### 5.2 Quitar / Asignar individual

**Procedimiento:**

```
sp_Factura_Funciones_Asignacion(@FECHA, @DELIVERY_ID, @NFACTURA, @TIPO_FACTURA, @FUNCION, @FECHA_ESTADO, @USUARIO_ID,
                                @MENSAJE VARCHAR(500) OUTPUT, @RESULTADO INT OUTPUT, @CODIGO VARCHAR(40) = NULL OUTPUT)
```

Orden de ejecución:
1. limpieza;
2. `BEGIN TRAN`;
3. candado (si falla, `CONFLICTO`);
4. `SELECT TOP 1 FROM fn_Factura_Bloqueos_Asignacion(...) ORDER BY PRIORIDAD`. Si hay fila: `ROLLBACK`, `@RESULTADO = 0` y `@CODIGO`/`@MENSAJE` de la fila;
5. lógica actual intacta para FUNCION 1, 2 y 3;
6. en FUNCION 1, si `ESTADO_TEXTO` era `EN ALMACEN`, se inserta el evento `REASIGNADA_ALMACEN` y `@MENSAJE = 'Orden {N.º} asignada a {mensajero} desde el almacén.'`.

**Endpoint** `POST /Factura_Asignacion/Factura_Funciones_Asignacion`:
- Request: sin cambios (`fecha, deliveryId, nFactura, tipoFactura, funcion, fechaEstado`).
- Response:

```json
{ "type": "object", "required": ["success", "message"],
  "properties": { "success": {"type": "boolean"}, "message": {"type": "string"},
                  "codigo": {"type": ["string", "null"], "enum": [null, "DEV_POR_REVISAR", "DEV_PENDIENTE_ALMACEN", "ORDEN_DEVUELTA_COMERCIO", "ORDEN_EN_ALMACEN", "CONFLICTO", "ORDEN_RECIBIDA_CAJA"] } } }
```

### 5.3 Asignación masiva

**Procedimiento:** misma firma, más un **conjunto de resultados** con las omitidas: `NFACTURA, GRUPO ('DEVOLUCION'|'NO_PENDIENTE'|'DEVUELTA_COMERCIO'), CODIGO, ESTADO_ACTUAL, MENSAJERO, FECHA`.
- `@Resultado = 1` si se asignó al menos una.
- `@Mensaje` resume: "Se asignaron {N−K} de {N} órdenes a {mensajero}." / "No se asignó ninguna orden."
- `CD_Factura_Asignacion` cambia `ExecuteAsync` por `QueryAsync` con los mismos parámetros de salida y lee los OUTPUT después de consumir el conjunto.

**Endpoint** `POST /Factura_Asignacion/Factura_Delivery_Envios_Asignacion_Masiva`:
- Request: sin cambios.
- Response:

```json
{ "success": true, "message": "Se asignaron 8 de 10 órdenes a Juan.", "asignadas": 8, "total": 10, "mensajero": "Juan",
  "omitidas": {
    "devolucion":        [ { "nFactura": "A-101", "codigo": "DEV_PENDIENTE_ALMACEN", "mensajero": "Pedro" } ],
    "noPendientes":      [ { "nFactura": "A-102", "estado": "E. CLIENTE" } ],
    "devueltasComercio": [ { "nFactura": "A-103", "fecha": "14/12/2026" } ] } }
```

El JS muestra el panel de omitidas (UX §4.2) siempre que alguna lista no esté vacía, aunque `success = true`.

### 5.4 Revisar devolución (Aceptar / Rechazar)

**Procedimiento** `sp_Factura_Delivery_Devolucion_Revisar(... , @CODIGO VARCHAR(40) = NULL OUTPUT)`. Orden de las validaciones:
1. Candado.
2. Si no existe: `DEV_NO_ENCONTRADA`.
3. Si `ESTADO <> 'POR REVISAR'`: `DEV_ESTADO_CAMBIO`, "Esta devolución ya está {estado visible en minúsculas}. No se hizo ningún cambio."
4. Si es Rechazar sin nota: `VALIDACION`.
5. Si es Aceptar y la orden no está `ASIGNADA` al que pidió (leída con `UPDLOCK, HOLDLOCK`): `DEV_ORDEN_NO_COINCIDE`, "La orden {N.º} ya no está con {mensajero}: {estado actual}."

Efectos:
- **Aceptar:** `ESTADO = 'PENDIENTE ALMACEN'`, `ACEPTADA_UTC = SYSUTCDATETIME()`, `REVISADO_*`, evento `ACEPTADA`, **sin** tocar DA/FD/FA. Mensaje: "Devolución aceptada. {mensajero} debe entregar el paquete de la orden {N.º} en el almacén."
- **Rechazar:** como hoy, más el evento. Mensaje: "Devolución rechazada. La orden {N.º} sigue con {mensajero actual}."

**Endpoints** (permiso §6: `EsAdministrador()`, Q7 confirmada):
- `POST /Mensajero/Devolucion_Revisar`:
  - Request: `{ id:int>0, aceptar:bool, nota?:string≤300 }`.
  - Response: `{ resultado, codigo, mensaje }`.
- `GET /Mensajero/Devoluciones_Por_Revisar`: devuelve `data[]` con los campos actuales más `MENSAJERO_ACTUAL_ID:int`, `MENSAJERO_ACTUAL:string`, `PIDIO_ID:int`, `PIDIO:string` (= `MENSAJERO`, por compatibilidad).
  - [Probable] Tras la corrección 045, "La tiene hoy" y "Pidió" coinciden siempre por el invariante. Se mantienen ambos campos porque el UX los muestra y sirven de comprobación visual de la corrección.
  - El contador `#haDevRevisar` sigue siendo `data.length` (diferencia 0 por construcción).

### 5.5 Recibir en almacén

**Procedimiento:**

```
sp_Devolucion_Recibir_Almacen(@DEVOLUCION_ID INT, @NOTA NVARCHAR(300) = NULL, @FOTOS VARCHAR(MAX) = NULL,
                              @FECHA NCHAR(10), @USUARIO_ID INT, @USUARIO_NOMBRE NVARCHAR(100),
                              @RESULTADO INT OUTPUT, @CODIGO VARCHAR(40) OUTPUT, @MENSAJE NVARCHAR(400) OUTPUT)
```

Pasos:
1. Candado.
2. Validaciones: estado `PENDIENTE ALMACEN` (`DEV_ESTADO_CAMBIO`); la orden sigue en DA `ASIGNADA` al que pidió, `DV.DELIVERY_ID` (`DEV_ORDEN_NO_COINCIDE`).
3. Efectos de §2.2 y evento `RECIBIDA_ALMACEN` con `DELIVERY_ID` = el que pidió (quien entregó el paquete).
4. Mensaje: "La orden {N.º} está en el almacén. Ya puedes asignarla a otro mensajero o devolverla al comercio."

**Endpoint** `POST /Almacen_Devoluciones/Recibir` (multipart):

```json
{ "request": { "devolucionId": "int>0", "nota": "string? ≤300", "fotos": "file[0..3] image/jpeg|image/png|image/webp ≤12 MB c/u" },
  "response": { "resultado": "bool", "codigo": "null|DEV_ESTADO_CAMBIO|DEV_ORDEN_NO_COINCIDE|DEV_NO_ENCONTRADA|VALIDACION|CONFLICTO|FOTO_INVALIDA",
                "mensaje": "string", "data": { "nFactura": "string", "estadoOrden": "EN ALMACEN" } } }
```

Las fotos usan la misma tubería que `MensajeroController.Devolver` (WebP, sin EXIF, 1600 px, nombre `Guid`). Se extrae a un ayudante compartido `CapaPresentacionAdmin/Filters/FotosEvidencia.cs`. Si el SP falla, se borran.

### 5.6 Devolver al comercio

**Procedimiento:** `sp_Devolucion_Devolver_Comercio(@DEVOLUCION_ID, @PERSONA NVARCHAR(100), @NOTA NVARCHAR(300) = NULL, @FECHA, @USUARIO_ID, @USUARIO_NOMBRE, @RESULTADO, @CODIGO, @MENSAJE)`.

Validaciones:
- `PERSONA` no vacía: `DEV_PERSONA_REQUERIDA`;
- orden `EN ALMACEN` y devolución `EN ALMACEN`: si no, `DEV_ESTADO_CAMBIO`.

Efectos: los de §2.2 (incluido `FACTURA_API.ESTADO = 5` para el tipo 2) y el evento `DEVUELTA_COMERCIO`. Para la no-API, el bot cierra la orden (§2.3, Q9).

**Endpoint** `POST /Almacen_Devoluciones/Devolver_Comercio`:
- Request: `{ devolucionId:int>0, persona:string 1..100, nota?:string≤300 }`.
- Response: `{ resultado, codigo, mensaje, data:{ nFactura, esApi:bool } }`.

**Asignar a otro mensajero desde el almacén:** reutiliza `Factura_Funciones_Asignacion` (FUNCION 1) y la masiva. No hay endpoint nuevo. La decisión de a quién asignar la toma el almacén tras coordinar con el cliente (el bot ya habrá reiniciado la coordinación al recibir, §2.3).

### 5.7 Traspaso: retirado

**No aplica** (decisión del dueño 14/12/2026). No hay tabla `DELIVERY_DEVOLUCION_TRASPASO`, estado `TRASPASO`, procedimientos `sp_Devolucion_Traspaso_*` ni `sp_Mensajero_Traspasos_Por_Confirmar`, endpoints `Traspaso_Registrar`, `Traspaso_Anular` ni `Mensajero/Traspaso_Confirmar`, ni códigos `DEV_TRASPASO_*`/`ENTREGA_TRASPASO_POR_CONFIRMAR`. La numeración de secciones se conserva para no romper referencias del UX y la spec.

### 5.8 Portal del mensajero

- **`GET /Mensajero/Facturas`** mantiene su forma `{ resultado, data:[...] }`.
  - `sp_Mensajero_Facturas` añade al final: `DEVOLUCION_ID`, `DEVOLUCION_ESTADO` (ahora también `PENDIENTE ALMACEN`), `DEVOLUCION_ACEPTADA_UTC`, `DEVOLUCION_DIAS:int`, `DEVOLUCION_VENCIDA:bit`.
- **`CN_Mensajero.Resumen.ASIGNADAS`** cuenta solo las que no están `PENDIENTE ALMACEN` (UX §6.1: el contador cuenta "por entregar").
- **`POST /Mensajero/Entregar`** responde `{ resultado, codigo, mensaje }`. Código nuevo:
  - `ENTREGA_DEV_ALMACEN`: "La orden {N.º} es una devolución aceptada. Llévala al almacén." (P-04).
  - Con `POR REVISAR`, la entrega cancela la devolución de **cualquier** mensajero de esa factura (HU-07 E3) y escribe `CANCELADA_ENTREGA`.
- **`GET /Mensajero/Historial`:** `devoluciones[]` añade los estados nuevos.

### 5.9 Pantalla Almacén de devoluciones

Controlador nuevo `Almacen_DevolucionesController : BaseController`, `[ValidarSesion]`. Todas las acciones exigen `EsAdministrador()` (§6).

| Método y ruta | Request | Response `data` |
|---|---|---|
| `GET /Almacen_Devoluciones/Index` | — | vista parcial; 403 sin permiso |
| `GET /Almacen_Devoluciones/Listar` | `vista: 'R'\|'A'` (obligatorio), `nfactura?: string≤20` | `R` (Pendientes de almacén): `[{ devolucionId, nFactura, codigoId, comercio, cliente, mensajeroId, mensajero, motivo, aceptadaUtc, aceptadaPor, dias, vencida, esApi }]` · `A` (En almacén): `[{ devolucionId, nFactura, codigoId, comercio, cliente, recibidaUtc, recibidaPor, entregoNombre, dias, nota, fotos:[url], esApi }]` |
| `GET /Almacen_Devoluciones/Resumen` | — | `{ fueraAlmacen, vencidas, enAlmacen, porMensajero:[{ mensajeroId, mensajero, total, vencidas }], ahoraUtc }` |
| `POST /Almacen_Devoluciones/Recibir` | §5.5 | §5.5 |
| `POST /Almacen_Devoluciones/Devolver_Comercio` | §5.6 | §5.6 |

Notas:
- En `R`, `mensajero` es a la vez el que pidió y el que tiene el paquete (invariante): no hay columnas separadas.
- En `A`, `entregoNombre` sale de `DV.DELIVERY_ID` (el que pidió).
- **Sin pestaña de histórico (PA-5, confirmada):** las devoluciones cerradas se consultan en el Historial de la orden y en la Consulta.

**Cálculo de antigüedad:**
- `dias` y `vencida` se calculan **en el servidor**: `DATEDIFF(HOUR, ACEPTADA_UTC, SYSUTCDATETIME())` y `>= fn_Devolucion_Vencida_Horas()` (72 h naturales, PA-1 confirmada).
- `dias = horas / 24` (0 = "Hoy").
- El JS no calcula la vencida. Solo pinta.

**Contadores:** tres (`fueraAlmacen`, `vencidas`, `enAlmacen`) más la tira por mensajero. [Seguro] `fueraAlmacen` = devoluciones `PENDIENTE ALMACEN`; como el poseedor es siempre el que pidió, la tira agrupa por `DV.DELIVERY_ID` sin cruzar con `DELIVERY_ASIGNACION`.

**Accesos desde la Consulta:**
- El botón "{n} paquete(s) fuera del almacén · {v} vencida(s)" llama a `Resumen`.
- Si responde 403, el botón no se muestra.

### 5.10 Recepción de dinero (P-03)

- **Exclusión:** la hace `fn_Caja_Recepcion_Ordenes` (C4). Con ella quedan excluidos a la vez:
  - la consulta por rango de "Recibir todas";
  - el sello;
  - `Validar_Interno`, que lanza 51177 si llega una orden excluida.
- **Solo se excluye Pendiente de almacén (Q11, confirmada):** las órdenes con devolución **Por revisar** siguen en la recepción de dinero. Si se recibe el dinero antes de revisar, Aceptar responde `DEV_ORDEN_NO_COINCIDE` (R6).
- **Mensaje específico para una sola orden:** en la capa de negocio de la recepción, al capturar `ReglaNegocioException` con código `RECEPCION_ORDEN_NO_RECIBIBLE` en una consulta por `NFACTURA`, se llama a `sp_Devolucion_Estado_Orden`. Si la orden está `PENDIENTE ALMACEN`, el mensaje se cambia por "La orden {N.º} no se recibe: es una devolución pendiente de almacén." El código se mantiene, así el JS sigue usando `RECEPCION_ORDEN_NO_RECIBIBLE` (UX §4.4).
- **Aviso de "Recibir todas":** `GET <controlador de Caja_Recepcion>/Devoluciones_Excluidas?deliveryId=` exige el mismo `PuedeRecibirDinero()` y llama a `sp_Devolucion_Excluidas_Recepcion @DELIVERY_ID`. Responde `{ resultado, data:[{ nFactura }] }`.
- [Seguro] No se tocan `sp_Caja_Recepcion_Consultar` ni `_Validar_Interno`, `_Registrar` o la cola de transferencias.

### 5.11 Historial

`sp_Devolucion_Eventos_Orden @CODIGO_ID` devuelve, por la `NFACTURA` y la empresa de la factura: `EVENTO_ID, DEVOLUCION_ID, TIPO, FECHA_UTC, AUTOR_TIPO, USUARIO_NOMBRE, MENSAJERO, NOTA, FOTOS(urls), PERSONA, MOTIVO`.
- `CN_WhatsAppBot.TrazaAsync` lo añade como `BotTraza.Devoluciones`.
- `WA_Traza.unir(eventos, historial, devoluciones)` los convierte en tipos `DEV_SOLICITADA`, `DEV_RECHAZADA`, `DEV_ACEPTADA`, `DEV_RECIBIDA_ALMACEN`, `DEV_REASIGNADA_ALMACEN`, `DEV_DEVUELTA_COMERCIO`, `DEV_CANCELADA_ENTREGA` y `DEV_CORRECCION`, con el catálogo de títulos, iconos y familias de UX §7 (sin las entradas de traspaso).
- Esos tipos entran en `TIPOS_ESTADOS` (filtro "Estados").
- Permiso: el que ya tiene `AccionPanelBot.Traza`.

### 5.12 Corrección de devoluciones huérfanas (HU-11, P-08)

**Predicado único,** el mismo en el script previo y en la 045:

```sql
DV.ESTADO = 'POR REVISAR'
AND NOT EXISTS (SELECT 1 FROM DELIVERY_ASIGNACION DA
                 WHERE DA.NFACTURA = DV.NFACTURA AND DA.TIPO = 'DELIVERY'
                   AND DA.DELIVERY_ID = DV.DELIVERY_ID AND RTRIM(DA.ESTADO) = 'ASIGNADA')
```

**Efecto:**
- `ESTADO = 'REASIGNADA'`;
- `CIERRE_MOTIVO = N'Cerrada por corrección: la orden fue reasignada antes de la recepción en almacén'`;
- `REVISADO_POR = 'Corrección de datos (045)'`, `REVISION_FECHA/HORA` = la de la ejecución en hora RD;
- evento `CORRECCION` con `AUTOR_TIPO = 'SISTEMA'`;
- `PRINT` del número de filas.

**Otros casos:**
- **Duplicadas abiertas:** si quedan dos `POR REVISAR` de la misma factura y del mismo mensajero, se cierra como `REASIGNADA` la más antigua, con el mismo motivo. Así el índice único se puede crear.
- **Aceptadas antes de esta versión (P-08):** **no se tocan**.

**Comprobación posterior** (en `045_devolucion_almacen_casos.sql`): ninguna fila cumple el predicado.

### 5.13 Catálogo de códigos (cadena, no número)

`CONFLICTO`, `VALIDACION`, `DEV_NO_ENCONTRADA`, `DEV_ESTADO_CAMBIO`, `DEV_ORDEN_NO_COINCIDE`, `DEV_POR_REVISAR`, `DEV_PENDIENTE_ALMACEN`, `DEV_PERSONA_REQUERIDA`, `ORDEN_EN_ALMACEN`, `ORDEN_DEVUELTA_COMERCIO`, `ENTREGA_DEV_ALMACEN`, `FOTO_INVALIDA`, `DEV_YA_ABIERTA` (Devolver con una abierta).
- Reservado para #145: `ORDEN_RECIBIDA_CAJA`.
- Recepción: se reutiliza `RECEPCION_ORDEN_NO_RECIBIBLE`.
- Los SP lo devuelven en `@CODIGO VARCHAR(40)`.
- `RespuestaAccion` añade la propiedad `Codigo`, compatible con lo actual.

## 6. Seguridad

- **Permiso (HU-12, P-09):**
  - [Seguro] Hoy no existe un permiso de devoluciones (C7).
  - Se toma como "el permiso actual" el que da acceso visible a "Devoluciones por revisar": **`HOME_ADMINISTRATIVO`** ("Home Administrativo"), con `BaseController.EsAdministrador()` (Interno + `HOME_ADMINISTRATIVO`).
  - Lo exigen todas las acciones de `Almacen_DevolucionesController` y la entrada de menú.
  - **Q7 confirmada por el dueño:** se exige también `EsAdministrador()` en `Devoluciones_Por_Revisar`, `Devoluciones_Factura` y `Devolucion_Revisar`, que hoy aceptan a cualquier Interno.
  - Sin permiso: 403 (`AccesoDenegado()`) y nada cambia.
- **Identidad del mensajero:** el id sale siempre de la sesión (Devolver, Entregar, Facturas, Historial). Sin traspaso no hay ninguna acción del portal que actúe sobre la orden de otro mensajero.
- **Validación de entradas:**
  - en el controlador: ids > 0; `nota` ≤ 300; `persona` 1..100 recortada; `vista` en la lista blanca `{'R','A'}`; `nfactura` con `CN_Mensajero.Limpiar_Factura`;
  - fotos ≤ 3 y ≤ 12 MB, `ContentType image/*`, y se **recodifican** a WebP (anula archivos disfrazados), con nombre aleatorio y sin EXIF;
  - los SP repiten las validaciones de negocio.
- **Inyección:** todo pasa por procedimientos con parámetros Dapper. `STRING_SPLIT` solo en la masiva, que ya existía, con `LTRIM/RTRIM`. Sin SQL dinámico.
- **Autoría:**
  - los escritores usan `ConexionAutor.AbrirAsync` para que el historial de estados guarde el usuario;
  - `BotConexionAutorCDTests` se amplía con los SP nuevos de `CD_Devolucion_Almacen`.
- **Peticiones:** las acciones POST nuevas exigen `Request.IsAjaxRequest()`, el patrón de `MensajeroController.Ver`.
- **Secretos:** ninguno nuevo.
- **Gobernanza nivel 3:**
  - sin gasto;
  - la migración **modifica datos de producción** (corrección `REASIGNADA` y relleno de eventos): el dueño la autoriza antes del despliegue a production, con respaldo previo (README de migraciones §6);
  - commit, push y PR solo con autorización expresa del dueño.

## 7. Plan de implementación

Rama: `fix/202-devolucion-reasignacion-almacen`. Antes de empezar, `git pull --tags`.

### backend-dev
- **B-1** Migración 045 `up`/`down` (§5.1, §5.12):
  - compuerta;
  - columnas, tabla de eventos, CHECK e índices en el orden: tabla → corrección → índice único → CHECK;
  - funciones y SP;
  - relleno de eventos.
  - Copiar cada cuerpo base **del último que lo redefine** (tabla §5.1) y comprobarlo contra el volcado `Store Procedure/`.
- **B-2** `mssql_database/tests/045_devoluciones_huerfanas_previa.sql` (solo lectura) y `045_devolucion_almacen_casos.sql`:
  - casos de invariante, bloqueos, masiva, aceptar, recibir, comercio, entregar, caja y corrección;
  - ciclo `validate → up → down --steps 1 → up` en local.
- **B-3** CapaEntidad:
  - DTOs de `Devolucion_Almacen.cs` (`Devolucion_Almacen_Fila`, `_Resumen`, `_Por_Mensajero`, `Devolucion_Evento`, `Asignacion_Omitida`);
  - `RespuestaAccion.Codigo`;
  - `WhatsAppBot/EstadoFacturaBot.cs` (pura).
- **B-4** CapaDatos:
  - `CD_Devolucion_Almacen.cs` nuevo (escritores con `ConexionAutor`);
  - `CD_Mensajero` lee `@CODIGO`;
  - `CD_Factura_Asignacion` lee `@CODIGO` y la masiva con `QueryAsync`;
  - `CD_WhatsAppBot` normaliza `FacturaEstado` y añade `Devoluciones` a la traza.
- **B-5** CapaNegocio:
  - `CN_Devolucion_Almacen.cs` y `ReglasDevolucion.cs` (pura: textos de estado del panel y del portal, `DiasTexto`, validaciones de nota, persona y fotos);
  - `CN_Mensajero` (Resumen, Revisar, Entregar);
  - `CN_Factura_Asignacion`;
  - el mensaje refinado de la recepción (§5.10).
- **B-6** Bot:
  - `ReglasCierreOrden.EvaluarDevolucion` (`EstadosDevolucion.LlegoAlAlmacen`);
  - `ReaccionesFactura` (`DEVUELTA AL COMERCIO`, Q9);
  - `ProcesadorEntrada.FacturaCerrada`;
  - `ListasRuta.SinAsignar`.
- **B-7** Controladores:
  - `Almacen_DevolucionesController` nuevo;
  - `MensajeroController` (`codigo` en Entregar, Devolver y Revisar; `EsAdministrador()` en `Devoluciones_Por_Revisar`, `Devoluciones_Factura` y `Devolucion_Revisar`, Q7);
  - `Factura_AsignacionController` (`codigo`, omitidas);
  - `Devoluciones_Excluidas` en el controlador de la recepción;
  - `Filters/FotosEvidencia.cs` (extraído de `Devolver`, sin cambiar su comportamiento).
- **B-8** Rutas `API_URLS.almacen` en `_ConfiguracionRutas.cshtml`. Añadir al `.csproj` los .cs y .cshtml nuevos.

### frontend-dev (UX §4-§9; WCAG 2.1 AA; mobile-first en el portal)
- **F-1** `_Layout.cshtml`: `SLS_ICO_MAP` (`almacen`, `comercio`).
- **F-2** Consulta Delivery:
  - `Home_A_F_D_Consulta.js`: casilla también en `EN ALMACEN`; insignias `EN ALMACEN` y `DEVUELTA AL COMERCIO`; `ESTADO_ID` 6;
  - `_Home_A_Delivery_Consulta.cshtml`: tarjeta "EN ALMACÉN" y fila de accesos con "{n} paquete(s) fuera del almacén" (UX §4.5);
  - "DEVUELTA AL COMERCIO" **solo como insignia**, sin tarjeta propia (PA-6, confirmada); el filtro `ESTADO_ID = 7` queda disponible.
- **F-3** Asignación: `Home_A_F_D_Asignacion.js` usa `notificar_warning` con el título según `codigo`; con `CONFLICTO`, recarga (UX §4.1).
- **F-4** Masiva: panel de resultado con los tres grupos, "Copiar números" y foco (UX §4.2), en `Home_Administrativo.js` y `_MD_Delivery_Envios_Asignar_Masiva.cshtml`.
- **F-5** Devoluciones por revisar: textos y botones nuevos, "Pidió/La tiene hoy", `DEV_ESTADO_CAMBIO` → aviso y recarga, `HA_Estado_Devolucion` con los estados de UX §3 sin traspaso (UX §4.3); manejo del 403 al no tener `HOME_ADMINISTRATIVO` (Q7).
- **F-6** Pantalla nueva: `Views/Almacen_Devoluciones/Index.cshtml`, `Js/Almacen/Almacen_Devoluciones.js` y `Js/Almacen/Almacen_Devoluciones_Reglas.js` (UMD puro, testeable), con:
  - dos pestañas: Pendientes de almacén y En almacén (sin histórico, PA-5);
  - los tres contadores;
  - la tira por mensajero;
  - los modales Recibir, Asignar a otro mensajero y Devolver al comercio;
  - los estados de carga, vacío, error y 403;
  - la entrada de menú en `_Menu.cshtml` solo con `HOME_ADMINISTRATIVO` (UX §5).
- **F-7** Recepción: `Caja_Recepcion.js` (y `_Reglas.js`) con el aviso de excluidas y el estado vacío (UX §4.4).
- **F-8** Portal: `Mensajero.js`, `Views/Delivery/Mensajero.cshtml` y `Mensajero.css` (`mj-alm-*`):
  - grupos "Por entregar" y "Llevar al almacén";
  - tarjeta "Llevar al almacén" sin Entregar;
  - aviso de vencidas;
  - textos del modal Devolver;
  - `MJ_Estado_Devolucion` (UX §6, sin los elementos de traspaso).
- **F-9** Historial: catálogo `DEV_*` de §5.11 en `WA_Traza.js` y unión de la 3.ª fuente (UX §7).
- **F-10** Accesibilidad: `role="status"` con frase completa, foco visible, objetivos ≥ 44 px (48 px en el portal), `prefers-reduced-motion` (UX §8).
- **F-11** Añadir al `.csproj` todo JS, CSS y cshtml nuevo.
- **F-12** Novedades:
  - entrada nueva al inicio de `Notas_Version.js` con los puntos de UX §11, sin los de traspaso;
  - los del portal con `para: ["Delivery"]` (C9) y los de almacén con `["Interno"]`;
  - cambiar las claves `NOVEDADES.Interno` y `NOVEDADES.Delivery` en `Tutor.js`.

### qa-engineer
- **Q-1** Pruebas C# puras, en `Tests/Devoluciones/DevolucionAlmacenTests.cs`, registradas como las demás en el runner de `Tests/WhatsAppUnitTests.cs`:
  - `ReglasDevolucion`: vencida en 71:59 → no y en 72:00 → sí; `DiasTexto`; mapas de estado; validaciones;
  - `EstadoFacturaBot.Normalizar`;
  - `EvaluarDevolucion`: `PENDIENTE ALMACEN` → Ninguna, `EN ALMACEN` → Recoordinar / Cerrar según el motivo;
  - `ReaccionesFactura` con `DEVUELTA AL COMERCIO` → CANCELADA/DEVUELTA_AL_COMERCIO;
  - `ListasRuta.SinAsignar` con `EN ALMACEN`.
- **Q-2** Pruebas estáticas de la migración, en `Tests/Devoluciones/Migracion045Tests.cs`, al estilo de `Entrega2Transferencia043Tests`:
  - sin `USE`, con compuerta;
  - candado en los siete SP escritores; `OUTPUT` en la masiva;
  - ramas y prioridades de `fn_Factura_Bloqueos_Asignacion` (10, 20, 40, 45; **sin** 30) y el comentario de la rama 50 (#145);
  - ninguna referencia a `TRASPASO` en la 045;
  - predicado de corrección idéntico al del script previo;
  - el `down` restaura cada cuerpo;
  - `@CODIGO` opcional al final de cada firma.
- **Q-3** `BotConexionAutorCDTests` con los SP nuevos; `VistasRazorTests` con la vista nueva.
- **Q-4** JS (node):
  - `Tests/Devoluciones/almacen-devoluciones.test.js`: reglas puras, chips, filtros, panel de omitidas y mensajes por código;
  - `Tests/Mensajero/mensajero-devoluciones-grupos.test.js`: agrupar facturas, contador por entregar, bloqueo de Entregar;
  - ampliar `wa-traza.test.js` (eventos `DEV_*`) y `caja-recepcion.test.js` (aviso de excluidas);
  - `notas-version.test.js` y `publicacion-js-csproj.test.js`.
- **Q-5** Integración SQL: `045_devolucion_almacen_casos.sql` en development, con dos sesiones en paralelo para HU-01 E4 y la carrera Aceptar contra Recepción. Verificar P-11 en la liquidación de una orden devuelta al comercio.
- **Q-6** Pruebas en el navegador sobre development.slsrd.com, con el usuario de prueba: el flujo completo A devuelve → aceptar → recibir en almacén → asignar a B, y otro caso → devolver al comercio; comprobar que Revisar exige `HOME_ADMINISTRATIVO`.
- **Q-7** `npx modern-web-guidance@latest legacy-scan` sobre los JS nuevos (informativo).
- **Q-8** README:
  - versión actual;
  - registro de cambios;
  - número de pruebas;
  - documentar los objetos nuevos y los códigos;
  - tests de novedades sin fijar la versión.

**Orden:** B-1 → B-2 → B-3 → B-4 → B-5 → B-6 → B-7 → B-8, en paralelo con F-1..F-5 sobre contratos simulados (*mocks*) → F-6..F-12 → Q-1..Q-8 → code-reviewer.

**Versión (Q10, confirmada):**
- commit `feat(devoluciones): ...` → **menor** (2.21.0 si no sale otro release antes): pantalla y estados nuevos.
- La versión la sube el CI. A mano solo `Notas_Version.js`, README y las pruebas de novedades.

**Numeración:**
- **045** es provisional. [Seguro] En el worktree la última migración es la 044, así que la 045 está libre hoy. Si #139, #146, #149 o #168 fusionan antes una 045, esta se renumera a la siguiente libre, junto con el script previo y las pruebas estáticas que la nombran.
- **Además**, si otra migración fusionada redefine alguno de los 11 objetos de §5.1 (en particular `fn_Caja_Recepcion_Ordenes`, `sp_Mensajero_Facturas` o `sp_Factura_Funciones_Asignacion`), el `CREATE OR ALTER` de la 045 se rehace sobre **ese** cuerpo nuevo y su `down` lo restaura. Nunca se edita una migración ya aplicada.

## 8. Riesgos y consecuencias

**Positivas:**
- El invariante hace imposibles las huérfanas: contadores sin diferencia y sin tocar la Torre.
- Un solo camino físico (todo devuelto vuelve al almacén): el almacén sabe siempre dónde está cada paquete y la coordinación con el cliente ocurre con el paquete en mano.
- Sin traspaso: una tabla, un estado, cuatro SP, tres endpoints, una regla de bloqueo y una carrera entre sesiones menos que en la versión anterior del ADR.
- El punto de validación de Quitar/Asignar es único y lo pueden ampliar #145 y otros.
- La caja excluye en una sola función.
- El bot cambia solo en reglas puras con pruebas.

**Negativas y riesgos:**

| # | Riesgo | Mitigación |
|---|---|---|
| R1 | Choques de fusión con las sesiones paralelas en objetos compartidos (`fn_Caja_Recepcion_Ordenes`, `sp_Mensajero_Facturas`; #145 en `sp_Factura_Funciones_Asignacion`) | Regla de §7 "Numeración"; las pruebas estáticas Q-2 detectan cuerpos desfasados; #145 solo redefine la función de bloqueos |
| R2 | [Probable] El índice filtrado exige `QUOTED_IDENTIFIER ON` y `ANSI_NULLS ON` en toda DML sobre `DELIVERY_DEVOLUCION`. Un SP antiguo creado con OFF fallaría al escribir | Los escritores de esa tabla se redefinen en la 045 (creados con ON). Q-5 lo verifica. Precedente: el índice filtrado de la 040 |
| R3 | [Probable] `sp_Mensajero_Ruta.POR_COBRAR`/`PENDIENTES` y la "En calle" de la Torre siguen contando las órdenes Pendiente de almacén (siguen ASIGNADA) | Fuera de la spec. Se propone un issue de seguimiento si el dueño lo ve confuso |
| R4 | `DELETE` de `DELIVERY_ASIGNACION` al recibir en almacén (igual que Quitar) puede dejar una transferencia del mensajero (`CAJA_TRANSFERENCIA`) sin asignación | [Especulando] caso raro (pidió devolver una orden que dice cobrada). Mismo riesgo que tiene Quitar hoy; se coordina con #145. QA lo prueba en Q-5 |
| R5 | `Factura_Funciones_Asignacion` y la masiva no validan permiso en el servidor (C8) | Fuera de alcance; se recomienda un issue de seguridad |
| R6 | Recepción de dinero de una orden **Por revisar** sigue permitida (decisión del dueño, Q11); después Aceptar responde `DEV_ORDEN_NO_COINCIDE` | Aceptado por el dueño. El mensaje de `DEV_ORDEN_NO_COINCIDE` explica el estado actual |
| R7 | Una factura sin orden del bot (anterior a su activación) que pasa a `EN ALMACEN` no crea orden nueva: el trigger solo crea en PENDIENTE/DESPACHADA | Bajo impacto; documentado (A8) |
| R8 | El relleno de `SOLICITADA` convierte `FECHA_REGISTRO` (hora del servidor) a UTC con el desfase **actual** del servidor | Error de minutos u horas solo en eventos históricos; aceptable |
| R9 | El `down` no puede deshacer una orden `DEVUELTA AL COMERCIO` | Documentado; el `down` en production solo con respaldo (README §6) |
| R10 | [Probable] Más viajes físicos: un paquete que otro mensajero podría haber llevado en la misma zona debe pasar antes por el almacén | Decisión de negocio del dueño (modelo Amazon): se prioriza la trazabilidad física sobre el ahorro de viajes |
| R11 | [Seguro] La spec (HU-06, PA-2..PA-4) y el UX (pestaña Traspasos, modal Registrar traspaso, tarjeta "Ya tengo el paquete", eventos de traspaso, novedades) aún describen el traspaso | `product-owner` y `ux-designer` retiran esas partes antes de implementar; el ADR ya no las cubre |

## 9. Respuestas del dueño (14/12/2026)

| # | Pregunta | Respuesta del dueño |
|---|---|---|
| PA-1 | "3 días" (P-06): ¿naturales o hábiles? | **Confirmada: 72 h naturales** desde la aceptación, con la hora del servidor en UTC (`fn_Devolucion_Vencida_Horas() = 72`) |
| PA-2 | ¿B puede rechazar el traspaso? | **No aplica**: no hay traspasos entre mensajeros |
| PA-3 | ¿Quién anula el traspaso? | **No aplica**: no hay traspasos entre mensajeros |
| PA-4 | Tras confirmar el traspaso, ¿B entrega o lleva al almacén? | **No aplica**: todo paquete devuelto vuelve al almacén y desde allí se asigna a otro mensajero o se devuelve al comercio |
| PA-5 | ¿Pestaña de histórico en Almacén? | **Confirmada: sin histórico**; Historial y Consulta |
| PA-6 | ¿Tarjeta propia "DEVUELTA AL COMERCIO" en la Consulta? | **Confirmada: solo la insignia** (y el filtro `ESTADO_ID = 7` disponible) |
| Q-perm | Nombre del permiso actual (P-09) | **"Home Administrativo" (`HOME_ADMINISTRATIVO`)**: es el que muestra "Inicio A." y su botón de devoluciones; no existe un permiso propio |
| Q7 | ¿Se exige también ese permiso en la revisión (hoy basta ser Interno)? | **Confirmada: sí**, `EsAdministrador()` en `Devoluciones_Por_Revisar`, `Devoluciones_Factura` y `Devolucion_Revisar` |
| Q8 | Recibir en almacén con un traspaso por confirmar | **No aplica**: no hay traspasos |
| Q9 | ¿El bot cierra la orden no-API al devolverla al comercio? | **Confirmada: sí** |
| Q10 | Tipo de versión | **Confirmada: commit `feat` → subida menor** |
| Q11 | ¿Excluir también de la recepción de dinero las órdenes con devolución **Por revisar**? | **Confirmada: no**; las Por revisar siguen en la recepción de dinero |

**Aprobado** por el dueño el 14/12/2026.

## 10. Registro de cambios

| Fecha | Cambio |
|---|---|
| 2026-12-14 | Versión inicial (PROPUESTO). |
| 2026-12-14 | Decisión del dueño "sin traspasos entre mensajeros": se elimina todo el diseño de Traspaso (tabla `DELIVERY_DEVOLUCION_TRASPASO`, estado `TRASPASO`, columna `ALMACEN_ENTREGO_ID`, SP y endpoints de registrar/confirmar/anular, regla 30 de `fn_Factura_Bloqueos_Asignacion` (sin reutilizar el número; 50 sigue reservada para #145), pestaña, portal, eventos del Historial, códigos, pruebas y Q8). Único camino: Pendiente de almacén → En almacén → (Asignar a otro mensajero \| Devolver al comercio). Se simplifican candado (siete escritores), invariante y contadores. PA-2/PA-3/PA-4/Q8 "no aplica"; PA-1, PA-5, PA-6, Q7, Q9, Q10 y Q11 respondidas. Comprobado que la 045 sigue libre en el worktree. Sigue PROPUESTO. |

ADR listo para aprobación del dueño.
