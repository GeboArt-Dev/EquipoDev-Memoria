---
tipo: adr
proyecto: Smart Logic Solutions
feature: trazabilidad-del-dinero
estado: APROBADO
aprobado: 2026-12-12
revision: 1
fecha: 2026-12-12
issue: 124
rama: feat/124-trazabilidad-dinero (worktree SLS-wt-124, al día con development v2.13.0)
relacionados: ["#122", "#125", "#116", "#130", "#136"]
tags: [Smart Logic Solutions, adr]
---

# ADR 013 - Trazabilidad del dinero

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Trazabilidad del dinero|Spec - Trazabilidad del dinero]] (APROBADA 12/12/2026, P1-P15) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 011 - Modificar cierre de caja con autorizacion|ADR 011]] (con su Anexo A) y [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 012 - Retiro parcial de efectivo|ADR 012]] (con su §15 y Anexo A) · Antecedentes: [[Fixes/Fix - Cierre de caja por fecha de recepcion]] (#125), [[Fixes/Fix - Cobro pago parcial y cierre de caja]] (#116) · Issue #124

> **Estado: APROBADO por el dueño (12/12/2026)**, con las recomendaciones de D-T1 a D-T6 (§14).
>
> **Solución en una línea.** La recepción de dinero de un mensajero pasa a ser una operación del servidor que, en una sola transacción, marca las órdenes RECIBIDAS (como hoy) y además guarda la **recepción** (quién, cuándo, cuánto entregó y la diferencia autorizada), una fila por **orden recibida** con su fecha de cobro y un **movimiento** por orden y medio. El cierre deja de leer el efectivo y la transferencia de la factura y se construye con las órdenes recibidas **pendientes de cerrar**; guarda su detalle completo en tablas de solo inserción. Todo reutiliza el candado `CIERRE_CAJA|fecha`, el verificador de autorización, la auditoría, los permisos y los plazos del #122. Migración **034**.

---

## 0. Paso 0 (memoria) y verificación del código

### 0.1 Memoria
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas antes que JS de terceros). Se aplica en §8: Bootstrap 5.3 ya cargado, sin dependencias nuevas. Ningún patrón invalidado coincide con este diseño.
- [Seguro] [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Anexo O4 resultados produccion|ADR 005 - Anexo O4]] (08/12/2026): en producción los mensajeros **no usan** «Entregada» desde el celular (no hay E. CLIENTE); la entrega se registra al recibir. Consecuencia para la fecha de cobro: hoy casi todas las órdenes llegarán sin fecha del celular y la caja tomará el valor inicial (fecha de asignación) (§2.5).
- [Seguro] El [[Fixes/Fix - Cierre de caja por fecha de recepcion]] dejó escrito: «Completo (#124): marcar en cada asignación el cierre que la contó y tomar en el siguiente cierre lo recibido y aún no cerrado». Es exactamente el mecanismo que la spec da por existente en P4 (§1.2, verificación 1).

### 0.2 Alcance de la verificación
- [Seguro] Se leyó el árbol de trabajo worktree SLS-wt-124 (rama `feat/124-trazabilidad-dinero`, igual a `development` v2.13.0). No se modificó nada. Las migraciones llegan hasta la **033** (`033_retiro_parcial_efectivo`); **034 es el siguiente número libre** en ese árbol. La rama no trae código propio del #124.
- [Seguro] El arquitecto no tuvo terminal: no comprobó otras ramas remotas. Tarea **B0** (§12): `git ls-tree` de `mssql_database/Migrations` en las ramas remotas antes de crear la 034.
- [Seguro] **Rangos THROW.** Negocio 51100-51199 (`ReglaNegocioException.CodigoDeNumero`): ocupados 51100-51169, 51190 y 51199. Este ADR usa **51170-51189**. Compuertas: ocupadas 51300-51304, 51320-51324, 51330-51332, 51391-51395; este ADR usa **51340-51342** (up) y **51396-51397** (down). Ningún `.sql`, `.cs` ni `.js` usa esos números.
- [Seguro] Precedente de tipo tabla: `dbo.TT_Liquidacion_Id` (migración 011) y Dapper 2.1.72 (`CapaDatos/packages.config`): `AsTableValuedParameter` disponible.

### 0.3 Hechos verificados en el código (rutas relativas al repositorio)

| # | Hecho | Evidencia |
|---|---|---|
| H1 | [Seguro] Recepción individual de Caso B: exige EF + TR = pendiente (TOTAL − PAGO), escribe `EFECTIVO`/`TRANSFERENCIA` en la factura y pone `ESTADO_FECHA = @FECHA` en `DELIVERY_ASIGNACION` y `FACTURA_DELIVERY`. No recibe usuario | `mssql_database/Migrations/029_cobro_pago_parcial.up.sql`, `sp_Factura_Delivery_Recibir_NFactura` |
| H2 | [Seguro] «Recibir todas» de Caso B: filtra por mensajero y **rango de fecha de asignación** (`DA.FECHA` entre FECHAI y FECHAF), exige EF + TR = pendiente total y reparte en cascada (efectivo primero, luego transferencia) de la más vieja a la más nueva | `029…up.sql`, `sp_Factura_Delivery_Recibir_Masivo` |
| H3 | [Seguro] «Recibir todas» se hace en **dos pasos**: primero `Recibir_Masivo_Pagada` (Caso A, `F.TOTAL = F.PAGO`) sin preguntar, después el modal del Caso B con dos campos (Efectivo y Transferencia) que el usuario escribe; la pantalla **no** calcula «el resto como efectivo»: solo muestra la diferencia pendiente | `Js/Home_A/Home_A_F_D_Asignacion.js:532-754`, `Views/Home/_MD_Pago_Factura_Delivery_Todas.cshtml:39-53` |
| H4 | [Seguro] Una orden con `PAGO > TOTAL` no la toma ninguno de los dos SP masivos (uno exige `TOTAL = PAGO`, el otro `TOTAL > PAGO + EF + TR`) | `008…up.sql:161`, `029…up.sql:51` |
| H5 | [Seguro] La fecha de recepción la pone el navegador: `#txtFecha` se rellena en `Js/Layout.js:44` y se envía como `Fecha`/`fecha`/`fechaProceso` | `Home_A_F_D_Asignacion.js:474, 512, 538, 700` |
| H6 | [Seguro] Las acciones de recepción de `Factura_AsignacionController` solo tienen `[ValidarSesion]`: no comprueban tipo de usuario ni permiso, y no registran quién recibe | `Controllers/Factura_AsignacionController.cs:15, 181-319` |
| H7 | [Seguro] «Entregada» desde el celular pone `ESTADO = 'E. CLIENTE'` y `ESTADO_FECHA = @FECHA` (fecha del celular); la recepción la sobrescribe con la de recepción | `Store Procedure/dbo.sp_Mensajero_Entregar…sql:36-39`; H1 |
| H8 | [Seguro] La devolución solo se pide con la orden en ASIGNADA; al aceptarla se borra la asignación y se ponen en 0 `EFECTIVO`, `TRANSFERENCIA` y `CONFIRMACION` | `001_cambios_core.up.sql:1075-1201` (`sp_Mensajero_Devolver`, `sp_Factura_Delivery_Devolucion_Revisar`) |
| H9 | [Seguro] «Quitar» (función 2) borra la asignación y pone en 0 el efectivo y la transferencia **sin comprobar el estado**: también quita una orden RECIBIDA | `Store Procedure/dbo.sp_Factura_Funciones_Asignacion…sql:101-148` |
| H10 | [Seguro] El cierre de un día toma las órdenes `RECIBIDA`, `DELIVERY`, con `ESTADO_FECHA = @DIA`, y suma `FACTURA_DELIVERY.EFECTIVO/TRANSFERENCIA`. No hay ninguna marca de «pendiente de cerrar» ni paso al cierre siguiente | `033…up.sql:331-400` (`fn_Cierre_Caja_Totales`) |
| H11 | [Seguro] Con un cierre guardado, las recepciones posteriores de la misma fecha solo producen un aviso: «N facturas recibidas después del cierre · RD$ X. No están en el cierre N.º … Rehaga el cierre para incluirlas» | `CapaNegocio/ReglasCierre.cs:198-205`, `Js/Cierre_Caja/Cierre_Caja.js:445-449` |
| H12 | [Seguro] `CIERRE_CAJA_FACTURA` tiene PK `(CIERRE_ID, GRUPO, ASIGNACION_ID)`, `GRUPO IN ('A','D')` (la `'D'` reservada para el #124) y un trigger de inmutabilidad; Guardar y Rehacer solo insertan `'A'` | `031…up.sql:151-169, 684-686, 899-901` |
| H13 | [Seguro] `sp_Cierre_Caja_Detalle` con `DETALLE_COMPLETO` lanza 51148 «La impresión con todas las facturas del cierre todavía no está disponible» | `033…up.sql:1526-1527` |
| H14 | [Seguro] El disponible de retiros es `fn_Cierre_Caja_Totales(HOY).EFECTIVO − RET_MONTO` (`EFECTIVO_ESPERADO`), que a su vez es la suma de `FACTURA_DELIVERY.EFECTIVO` de lo recibido hoy | `033…up.sql:391, 804-822, 863-864` |
| H15 | [Seguro] Módulo del mensajero: cada orden asignada muestra «Cobrar al cliente» = `TOTAL − PAGO` (`COBRAR_CLIENTE`) o «Ya está pagada». No hay un «total recolectado»: la pestaña «Dinero» muestra lo que **el mensajero gana** (bruto, impuestos, neto), y el historial muestra «Falta llevar el dinero a SLS» en las E. CLIENTE, sin montos de la orden | `026…up.sql:30`, `Js/Mensajero/Mensajero.js:38-46, 72-74, 286-294, 325-329` |
| H16 | [Seguro] Pantalla administrativa «Mensajeros en ruta»: «Por cobrar» = Σ(TOTAL − PAGO) **solo de las ASIGNADA** (no cuenta las E. CLIENTE) | `001…up.sql:2124` (`sp_Mensajero_Ruta`), `Js/Ruta/Ruta_Mensajeros.js:68` |
| H17 | [Seguro] Liquidación: `@REDUCIR_DOMICILIO` y `@REDUCIR_NACIONAL` (NULL = toma `@REDUCIR_ENVIO`) | `010_liquidacion_descuento_por_tipo.up.sql:15-28` |
| H18 | [Seguro] Envío nacional: la recepción solo pone `E. TERMINAL`; no toca dinero | `sp_Factura_Funciones_Asignacion…sql:150-179` |
| H19 | [Seguro] `DELIVERY_ASIGNACION.CODIGO_ID` identifica la asignación (`ASIGNACION_ID` en `fn_Cierre_Caja_Anteriores`); `DA.USUARIO_ID` es quien **asignó**, no quien recibió | `031…up.sql:347`; `sp_Factura_Funciones_Asignacion…sql:71` |

---

## 1. Contexto

### 1.1 Historias cubiertas

| HU | Prioridad | Dónde |
|---|---|---|
| HU-1 Recibir el dinero de un mensajero | Must | §2.2-2.4, §3, §5.1, §7.1 |
| HU-2 Diferencia al recibir | Must | §2.4, §5.1, §7.1, §7.5 |
| HU-3 Fecha de cobro | Must | §2.5, §5.1 |
| HU-4 Cierre con movimientos y detalle completo | Must | §2.6, §3.5-3.7, §5.3, §7.3-7.4 |
| HU-5 Rehacer y anular respetan cierres posteriores | Must | §2.6, §4, §5.3 |
| HU-6 Trazabilidad por orden y por mensajero | Should | §5.5, §7.5 |
| HU-7 Corregir un movimiento | Must | §2.7, §5.2 |
| HU-8 Cierres anteriores a la puesta en marcha | Must | §2.8, §3.9 |
| HU-9 Acceso restringido | Must | §6 |
| HU-10 Notas de versión | Must | §12 F9 |

### 1.2 Qué existe, qué existe en parte y qué es nuevo (verificado en v2.13.0)

| # | Regla o decisión de la spec | Clasificación | Evidencia y qué falta |
|---|---|---|---|
| E1 | Caso A / Caso B y fórmula de la liquidación «total − envío − pago adelantado» (P6) | **Ya existe** | Spec §0.1 y H17. Sin cambios (RN-18) |
| E2 | Parámetros «descontar envío de domicilio / nacional» con compatibilidad por el general (P15) | **Ya existe** | H17. Sin cambios |
| E3 | La recepción del envío nacional no mueve dinero (P15, RN-2) | **Ya existe** | H18. Sin cambios; la recepción nueva solo trata `TIPO = 'DELIVERY'` |
| E4 | El módulo del mensajero muestra por orden el monto a cobrar (TOTAL − PAGO) | **Ya existe** | H15. Sin cambios |
| E5 | «Total recolectado» en el módulo del mensajero | **No existe con ese nombre** | H15-H16: ver verificación 2 (§1.3). La spec no pide cambiarlo; no se toca |
| E6 | Cobro exacto del pendiente (#116, RN-2) | **Ya existe** | H1-H2. Se conserva la regla dentro del SP nuevo de recepción (51176) |
| E7 | «Recibir todas» por mensajero y rango de fechas de asignación, con total pendiente y reparto en cascada (P10) | **Existe parcialmente** | H2-H4. Falta: escribir solo la transferencia y tomar el resto como efectivo (hoy se escriben los dos), un solo paso para Caso A y Caso B, guardar la entrega (totales reales, quién, hora), marcar el reparto como automático, registrar una diferencia física y cubrir `PAGO > TOTAL` |
| E8 | Devolución por el mensajero (solo ASIGNADA), aceptación, orden sin asignar y reasignación (§0.6) | **Ya existe** | H8. Sin cambios (P8). Ningún movimiento se toca porque solo existen en órdenes recibidas |
| E9 | «Quitar» se queda como está (P8) | **Ya existe** | H9. Sin cambios. Hallazgo: quita también órdenes RECIBIDAS; los movimientos no se borran (RN-3) y la recepción nueva rechaza recibir de nuevo una orden que ya tiene cobro (51173). Ver D-T6 |
| E10 | P4: las órdenes recibidas después de guardar el cierre pasan al cierre siguiente | **No existe** | Verificación 1 (§1.3). Lo que existe es el aviso de «tardías» y rehacer el cierre del día (H10-H11). **Lo implementa este ADR** (§2.6). Ver D-T1 |
| E11 | Cierre por fecha de recepción (#125) | **Ya existe** | H10. Se mantiene **solo para las órdenes recibidas antes de la puesta en marcha** (§2.8) |
| E12 | Un VÁLIDO por fecha, rehacer y anular con autorización, plazos, bloqueo 5/15, sello, auditoría (#122, RN-13) | **Ya existe** | ADR 011. Se reutiliza; se amplían Generar, Guardar, Rehacer, Anular y Detalle |
| E13 | Lista de órdenes guardada con el cierre | **Existe parcialmente** | H12: solo `'A'`. Falta `'D'`, los movimientos y las recepciones del cierre |
| E14 | Impresión «con todas las facturas del cierre» | **Existe parcialmente** | H13: modo reservado. Se habilita (§7.4) |
| E15 | Desglose «del día / días anteriores» por fecha de asignación | **Ya existe** | ADR 011 §2.5. Se mantiene; la fecha de asignación sale de la orden recibida |
| E16 | Permisos «Cierre de caja» y «Autorizar cierres de caja», modal de autorización | **Ya existe** | ADR 011 §2.4 y ADR 012 §2.5. Se reutilizan sin cambios de regla |
| E17 | Recepción solo por usuarios con «Cierre de caja» (P11) | **Nuevo** | H6: hoy cualquier sesión puede recibir |
| E18 | Fecha y hora de recepción del servidor (P9, RN-5) | **Existe parcialmente** | `fn_Cierre_Caja_Hoy/Ahora` existen (031); la recepción usa la fecha del navegador (H5) |
| E19 | Quién recibió | **Nuevo** | H19 |
| E20 | Fecha de entrega del celular | **Existe parcialmente** | H7: existe en `ESTADO_FECHA` hasta la recepción. Falta conservarla (se copia a la orden recibida) |
| E21 | Fecha de cobro (P5, RN-4) | **Nuevo** | — |
| E22 | Movimientos, recepción por mensajero, diferencia autorizada (P2), anulación de movimientos (P12), trazabilidad, consulta de diferencias | **Nuevo** | — |
| E23 | Retiros restados del esperado y disponible (#130, RN-15) | **Existe parcialmente** | H14. Falta cambiar la fuente del efectivo (verificación 4) |
| E24 | Cierres anteriores intactos (P1, RN-19) | **Nuevo** (regla de corte) | §2.8 |
| E25 | Novedades para Internos (HU-10) | **Ya existe** (mecanismo) | `Js/Notas_Version.js`, `Js/Tutor.js` |

### 1.3 Verificaciones que la spec dejó para el ADR

1. **Paso de las órdenes recibidas tras el cierre al cierre siguiente (P4).** [Seguro] **No está implementado** en v2.13.0. Revisado: `fn_Cierre_Caja_Totales` en `mssql_database/Migrations/033_retiro_parcial_efectivo.up.sql:331-400` (filtro `ESTADO_FECHA = @DIA`), `sp_Cierre_Caja_Guardar/Rehacer` (031 y 033), `CapaNegocio/ReglasCierre.cs:198-205` y `Js/Cierre_Caja/Cierre_Caja.js:445-449`. La rama `feat/124-trazabilidad-dinero` (worktree) es igual a `development` y no lo trae. Lo que existe: una orden recibida con la fecha D después de guardar el cierre de D queda fuera de todo cierre, la pantalla lo avisa («recibidas después del cierre») y la única vía para incluirla es **rehacer** el cierre de D con autorización. El #125 lo dejó explícitamente para el #124 (§0.1). **Este ADR lo implementa** como «pendientes de cerrar» (§2.6) y pide confirmación en D-T1.
2. **«Total recolectado» del módulo del mensajero.** [Seguro] No existe un total recolectado en el módulo del mensajero. Por orden asignada se muestra «Cobrar al cliente» = **pendiente** (TOTAL − PAGO). El listado de entregas no muestra montos de la orden (devuelve `FD.TOTAL` pero la tarjeta no lo dibuja) y la pestaña «Dinero» es la **ganancia** del mensajero. En la pantalla administrativa «Mensajeros en ruta», «Por cobrar» = Σ pendiente de las ASIGNADA (las E. CLIENTE no cuentan). El total de «Recibir todas» también es el **pendiente** (`sp_Factura_Delivery_Asignacion_Consultar_Total`, 029). Conclusión: todo lo que se muestra está en base **pendiente**, coherente con RN-6 («esperado = suma de los pendientes»). Sin cambios.
3. **Cómo se registra en pantalla una diferencia física con «Recibir todas».** Decisión en §2.4: el modal pide la **transferencia informada**; el sistema calcula el **efectivo esperado** = pendiente − transferencia (solo lectura); un campo **«Efectivo entregado»** viene prellenado con el esperado. Si el personal lo cambia, aparece la diferencia (faltante o sobrante) y se exige observación de 10 o más caracteres y autorización de supervisor. Los movimientos siempre suman el pendiente (lo que pagaron los clientes); la diferencia queda en la recepción, a nombre del mensajero.
4. **Ajuste del efectivo disponible de los retiros (#130).** [Seguro] El disponible ya se calcula con `fn_Cierre_Caja_Totales(HOY)` (H14). Al cambiar esa función (§3.8) para que el efectivo salga de los **movimientos pendientes de cerrar** más las órdenes sin trazabilidad del día, el disponible, la lista de retiros, Generar y Guardar quedan alineados sin tocar sus SP. Solo cambian: (a) `sp_Cierre_Caja_Retiro_Insertar_Interno` toma además el candado compartido `CIERRE_CAJA|PENDIENTES` (§4); (b) si el dueño elige D-T2 (b), el disponible suma las diferencias de efectivo de las recepciones (el dinero que de verdad entró).

---

## 2. Decisión

### 2.1 Resumen

| # | Decisión | Por qué |
|---|---|---|
| T1 | **Tres tablas nuevas**: `CAJA_RECEPCION` (la entrega de un mensajero), `CAJA_RECEPCION_ORDEN` (cada orden recibida en esa entrega, Caso A incluido) y `CAJA_MOVIMIENTO` (cada cobro por orden y medio). Ninguna se borra; los movimientos solo pasan de V a A | RN-1, RN-3, RN-6 |
| T2 | **Una sola operación de servidor** (`sp_Caja_Recepcion_Registrar`) sustituye a las 4 vías actuales de recepción de domicilio: marca RECIBIDA como hoy y escribe recepción, órdenes y movimientos en la misma transacción | RN-17, HU-1; evita órdenes recibidas sin movimiento |
| T3 | **«Recibir todas» en un paso** con Caso A y Caso B juntos; transferencia informada, efectivo = el resto, «Efectivo entregado» para la diferencia física | P10, RN-7, RN-10 |
| T4 | **Unidad de cierre = la orden recibida** (`CAJA_RECEPCION_ORDEN.CIERRE_ID`, NULL = pendiente de cerrar). Un solo puntero por orden: un movimiento no puede estar en dos cierres VÁLIDOS por construcción | RN-8, métrica «0 movimientos en dos cierres» |
| T5 | **Cierre de D = órdenes pendientes con recepción ≤ D** (más, en Rehacer, las suyas) **+ órdenes sin trazabilidad recibidas en D** (criterio del #125) | P4 (implementado aquí), RN-11, RN-12, RN-19 |
| T6 | **Detalle guardado completo** en `CIERRE_CAJA_FACTURA` (grupos `'D'` y `'A'`) y en dos tablas nuevas de solo inserción: `CIERRE_CAJA_MOVIMIENTO` y `CIERRE_CAJA_RECEPCION` | RN-9, RN-11 (el anulado conserva su detalle) |
| T7 | **Candado global `CIERRE_CAJA|PENDIENTES`** tomado después del candado de la fecha en toda operación que reclama o suelta pendientes | Dos cierres de fechas distintas no pueden reclamar la misma orden (§4) |
| T8 | **Fecha y hora de recepción del servidor**; `ESTADO_FECHA` se escribe con `fn_Cierre_Caja_Hoy()` y se ignora cualquier fecha del navegador | P9, RN-5 |
| T9 | **Fecha de entrega del celular conservada** en la orden recibida antes de sobrescribir `ESTADO_FECHA`; fecha de cobro validada entre asignación y recepción | P5, RN-4 |
| T10 | **Auditoría, autorización y permisos del #122** sin cambios de regla; 4 acciones nuevas y 2 columnas en `CIERRE_CAJA_AUDITORIA` | RN-16, P11, P12 |
| T11 | **Corte por existencia de registro**, sin fecha de corte: una orden RECIBIDA sin fila en `CAJA_RECEPCION_ORDEN` es «anterior a la trazabilidad» y se rige por el criterio del #125 | P1, RN-19, HU-8 |
| T12 | **La liquidación no cambia** y `FACTURA_DELIVERY.EFECTIVO/TRANSFERENCIA` se siguen escribiendo (reparto) para los reportes existentes | RN-18 |

### 2.2 Flujo de recepción

```mermaid
sequenceDiagram
    participant U as Receptor (pantalla Asignación)
    participant C as Cierre_CajaController
    participant N as CN_Caja_Recepcion
    participant S as sp_Caja_Recepcion_Registrar
    participant V as sp_Cierre_Caja_Autorizacion_Verificar
    U->>C: POST Caja_Recepcion_Consultar {deliveryId, fechaI, fechaF} o {nFactura}
    C-->>U: órdenes (Caso A y B), pendiente, fecha de entrega del celular, fecha de cobro inicial, selloOrdenes, hoy, ahora
    U->>U: escribe transferencia informada; efectivo esperado = pendiente − transferencia; efectivo entregado (prellenado)
    alt diferencia distinta de 0.00
        U->>U: observación (10+) y modal de autorización (variante «recepcion»)
    end
    U->>C: POST Caja_Recepcion_Registrar {deliveryId, modo, ordenes[], transferencia, efectivoEntregado, referencia, observacion?, selloOrdenes, autorizacion?}
    C->>N: formato, montos (>= 0, 2 decimales), hash de la clave sin recortar
    N->>S: EXEC con TVP de órdenes
    S->>S: prevalidación sin candado (permiso, montos, fechas de cobro, sello) — 51170-51177
    opt diferencia
        S->>V: SUPERVISOR (transacción propia, COMMIT)
    end
    S->>S: BEGIN TRAN + applock CAJA_RECEPCION|DELIVERY|id + UPDLOCK de las asignaciones + sello otra vez
    S->>S: número de recepción; INSERT recepción, órdenes y movimientos; UPDATE asignación y factura (RECIBIDA, ESTADO_FECHA = hoy RD, EF/TR del reparto); FACTURA_API = 4; auditoría
    S-->>U: {recepcionId, fechaHora, esperado, entregado, diferencia, movimientos}
```

### 2.3 Recepción: reglas

- **Origen de las órdenes.** Modo `M` («Recibir todas»): todas las asignaciones `TIPO='DELIVERY'`, `ESTADO IN ('ASIGNADA','E. CLIENTE')`, del mensajero, con `DA.FECHA` entre FECHAI y FECHAF (igual que hoy, H2), **Caso A y Caso B juntos**. Modo `I` (individual): una sola orden escaneada.
- **Caso A** = pendiente ≤ 0 (`TOTAL <= PAGO`; cubre también `PAGO > TOTAL`, H4). Queda RECIBIDA, con fila en `CAJA_RECEPCION_ORDEN` (`PENDIENTE = 0`) y **sin movimiento** (RN-2, P13).
- **Caso B, modo I.** El usuario escribe efectivo y transferencia de esa orden; deben sumar exactamente el pendiente (51176, #116). Un movimiento por medio con monto > 0; `REPARTO_AUTOMATICO = 0`. `ENTREGADO = ESPERADO` (sin diferencia: ver D-T4).
- **Caso B, modo M.** El usuario escribe la **transferencia informada** `TR` (0 ≤ TR ≤ pendiente total, 51170). `EFECTIVO_ESPERADO = PENDIENTE_TOTAL − TR`. Reparto en cascada **idéntico al de la 029** (efectivo primero, luego transferencia, de la asignación más antigua a la más nueva) sobre `EFECTIVO_ESPERADO` y `TR`; un movimiento por orden y medio con monto > 0; `REPARTO_AUTOMATICO = 1`. La suma de movimientos = pendiente total, siempre.
- **Lo entregado.** `ENTREGADO_TRANSFERENCIA = TR` (lo que informa el mensajero; la verificación una por una es del #136). `ENTREGADO_EFECTIVO` = lo que escribe el personal (por defecto, el esperado). `DIFERENCIA = ENTREGADO_EFECTIVO + ENTREGADO_TRANSFERENCIA − ESPERADO_TOTAL` (negativa = faltante).
- **Idempotencia.** Índice único en `CAJA_RECEPCION_ORDEN(ASIGNACION_ID)` y `UPDLOCK, HOLDLOCK` sobre las asignaciones: un doble clic o dos pestañas no reciben dos veces (la segunda recibe 51172 o 51173).
- **Sello de órdenes.** Consultar devuelve `selloOrdenes` (SHA-256 de la lista ordenada `ASIGNACION_ID|TOTAL|PAGO`); el SP lo recalcula dentro del candado. Si alguien asignó, quitó o recibió algo del rango entre consultar y guardar → **51172** «Las órdenes del mensajero cambiaron…» (mismo patrón que el sello del cierre).
- **Escrituras que se conservan** (las mismas de las 4 SP actuales): `DELIVERY_ASIGNACION.ESTADO = 'RECIBIDA'`, `FACTURA_DELIVERY.ESTADO_TEXTO = 'RECIBIDA'`, `EFECTIVO`, `TRANSFERENCIA` (las del reparto o las indicadas), `CONFIRMACION` (referencia) e `INFORMACION` (nota, modo I), `FACTURA_API.ESTADO = 4`. **Cambia**: `ESTADO_FECHA = CONVERT(nchar(10), fn_Cierre_Caja_Hoy(), 103)`.
- **Una orden que ya tiene cobro** (fila en `CAJA_RECEPCION_ORDEN` con movimientos VÁLIDOS, aunque se haya quitado y reasignado: H9) → **51173**. No cambia «Quitar» (P8).

### 2.4 Diferencia al recibir (RN-10, P2) — verificación 3

- Tolerancia RD$ 0.00. Si `DIFERENCIA <> 0`: observación de 10 a 500 caracteres (`fn_Cierre_Caja_Largo_Texto`, 51175) y autorización con `sp_Cierre_Caja_Autorizacion_Verificar @NIVEL='SUPERVISOR'` (la recepción siempre es de hoy, así que nunca hace falta el nivel administrador). Stiven sin «Autorizar cierres de caja» recibe 51130 (HU-2 esc. 3).
- Sin diferencia, las credenciales que lleguen se ignoran (no se verifican ni cuentan), como en Guardar del #122.
- La diferencia es de **efectivo** (la transferencia entregada es la informada). Queda en `CAJA_RECEPCION` a nombre del mensajero, en la auditoría (`RECEPCION_DIFERENCIA`) y en la consulta de diferencias (HU-2 esc. 4).
- Cómo afecta al cierre: **D-T2** (§14). Recomendación (b): el esperado del cierre suma las diferencias de las recepciones que incluye, para que un faltante del mensajero ya autorizado no vuelva a aparecer como faltante de la caja.

### 2.5 Fecha de cobro (RN-4, P5)

```
FECHA_ASIG   = TRY_CONVERT(date, DA.FECHA, 103)                    -- asignación vigente al mensajero que cobra
FECHA_REC    = fn_Cierre_Caja_Hoy()
FECHA_CEL    = CASE WHEN DA.ESTADO = 'E. CLIENTE' THEN TRY_CONVERT(date, DA.ESTADO_FECHA, 103) END   -- leída ANTES de sobrescribir
CEL_VALIDA   = FECHA_CEL BETWEEN FECHA_ASIG AND FECHA_REC
FECHA_COBRO  = CEL_VALIDA ? FECHA_CEL (la caja no la puede cambiar; si la envía distinta -> 51174)
                          : fecha enviada por la caja (valor inicial FECHA_ASIG); fuera de [FECHA_ASIG, FECHA_REC] -> 51174
ORIGEN_FECHA = CEL_VALIDA ? 'C' (celular) : 'R' (recepción)
```
- Solo para órdenes con pendiente > 0 (las de Caso A no cobran: `FECHA_COBRO` NULL).
- [Probable] Si el celular tuviera la fecha mal (fuera del rango), se trata como «sin fecha del celular» y la caja la indica; no se bloquea la recepción por un dato que la caja no puede corregir. Decisión del arquitecto (no cambia P5).
- `FECHA_ENTREGA_CELULAR` se guarda tal cual en la orden recibida aunque no sea válida: «la fecha de entrega del celular ya no se sobrescribe» (RN-4) se cumple conservándola ahí. `DA.ESTADO_FECHA` sigue pasando a la fecha de recepción para no romper reportes que la leen (`sp_Mensajero_Entregas`, filtros de Asignación, `ESTADO_FECHA` del #125).
- «Días con el mensajero» = `DATEDIFF(day, FECHA_COBRO, FECHA_REC)` (HU-3 esc. 1: 1 día).
- La fecha de cobro no interviene en la elección del cierre (HU-3 esc. 4).

### 2.6 Cómo se construye el cierre (RN-8, RN-11, RN-12, P4)

Para una fecha `D` y su cierre VÁLIDO vigente `VIG` (NULL si no hay):

```
ORDENES(D) =
    -- (T) con trazabilidad
    { ro ∈ CAJA_RECEPCION_ORDEN : r.FECHA_DIA <= D  AND (ro.CIERRE_ID IS NULL OR ro.CIERRE_ID = VIG) }
  ∪ -- (L) sin trazabilidad (recibidas antes de la puesta en marcha): criterio #125 sin cambios
    { da ∈ DELIVERY_ASIGNACION : RECIBIDA, DELIVERY, ESTADO_FECHA = D, sin fila en CAJA_RECEPCION_ORDEN }

MOVIMIENTOS(D) = movimientos VÁLIDOS de las órdenes (T) de ORDENES(D)
EFECTIVO       = Σ MOVIMIENTOS(D) medio 'E'  + Σ (L).EFECTIVO
TRANSFERENCIA  = Σ MOVIMIENTOS(D) medio 'T'  + Σ (L).TRANSFERENCIA
DIF_MENSAJEROS = Σ DIFERENCIA vigente de las recepciones de las órdenes (T)       -- se usa según D-T2
```

- **Guardar D** (no hay `VIG`): reclama `(T)` con `CIERRE_ID IS NULL` y `FECHA_DIA <= D`. Una orden recibida el 12/12 después de guardar el cierre del 12/12 queda pendiente y la reclama el cierre del 13/12 (P4, HU-5 esc. 1).
- **Rehacer D**: el cierre nuevo toma **sus propias** órdenes (`CIERRE_ID = VIG`) y las pendientes con recepción ≤ D. Nunca toca una orden con `CIERRE_ID` de otro cierre VÁLIDO (RN-12, HU-5 esc. 1 y 3). Una recibida el 13/12 nunca entra en un rehecho del 12/12 (recepción > D).
- **Anular sin reemplazo**: `CIERRE_ID = NULL` de sus órdenes; vuelven a pendientes y las reclama el siguiente cierre que se guarde (RN-11). El detalle del anulado queda en las tablas de solo inserción.
- **Todas las órdenes de una recepción comparten `FECHA_DIA`** y por tanto entran juntas en el mismo cierre; Guardar y Rehacer lo comprueban (si una recepción quedara partida → 51133).
- **Grupo del detalle**: `'A'` si `FECHA_ASIGNACION < D`, si no `'D'` (regla del #122, sin cambios). Una orden recibida tarde el 12/12 que entra en el cierre del 13/12 aparece como «de días anteriores» con su fecha de asignación.
- **Cierre de una fecha pasada** (D < hoy, con autorización de administrador del #122): aplica la misma regla; puede reclamar pendientes con recepción ≤ D.
- [Seguro] La invariante «cada orden (T) está en 0 o 1 cierre VÁLIDO» es estructural (un solo puntero). La invariante «el puntero solo apunta a un cierre VÁLIDO» la mantienen Guardar, Rehacer y Anular dentro de la transacción y la comprueba la consulta de métricas (§10.6).

### 2.7 Corrección de movimientos (RN-14, P12)

- Operación **«Anular cobro de la orden»** sobre una orden recibida: anula **todos** sus movimientos VÁLIDOS (pasan a `'A'`, nunca se borran) y, según D-T3, inserta los movimientos de **reemplazo** (por ejemplo, corrige el medio o la fecha de cobro). Motivo de 10 a 500 caracteres y autorización: supervisor si la recepción es de hoy; administrador de 1 a 31 días; más de 31 días → 51181.
- Orden **pendiente de cerrar**: operación suelta (`sp_Caja_Movimiento_Anular`) bajo `CIERRE_CAJA|PENDIENTES`.
- Orden **en un cierre VÁLIDO**: solo con **«Anular cobro y rehacer el cierre»**, que es `sp_Cierre_Caja_Rehacer` con `@COBRO_OPERACION = 'ANULAR'` (mismo patrón que `@RETIRO_OPERACION` del ADR 012 §5.3): una sola autorización, una sola transacción; si cualquier parte falla, nada cambia (HU-7 esc. 3). `@RETIRO_OPERACION` y `@COBRO_OPERACION` son excluyentes (51185).
- `FACTURA_DELIVERY.EFECTIVO/TRANSFERENCIA` se ponen al nuevo total por medio de los movimientos VÁLIDOS de la orden (compatibilidad de reportes).
- La recepción conserva sus importes originales; su «diferencia vigente» se calcula al consultar = `ENTREGADO − Σ movimientos VÁLIDOS de sus órdenes` (HU-7 esc. 1).

### 2.8 Corte de la puesta en marcha (P1, RN-19, HU-8)

- La 034 **no modifica ningún dato** existente: tablas nuevas vacías, columnas nuevas con valor por defecto, objetos nuevos o modificados.
- Una orden ya RECIBIDA no tiene fila en `CAJA_RECEPCION_ORDEN` → sigue el criterio del #125 (`ESTADO_FECHA = D`), sin movimientos.
- Cierres existentes: `DETALLE_COMPLETO = 0` (columna nueva). Sus montos, estado y detalle no cambian. Al reimprimir con detalle completo → 51148 con el texto nuevo «Detalle completo no disponible: cierre anterior a la trazabilidad del dinero.» y se ofrecen «Solo el resumen» y, si `DETALLE_GUARDADO = 1`, el detalle de días anteriores (#122).
- Día de la instalación: lo recibido antes (sin fila) entra por (L) en el cierre de ese día; lo recibido después (con fila) entra por (T). Ninguna orden queda en dos cierres VÁLIDOS ni fuera de todo cierre (HU-8 esc. 2), porque (L) y (T) son disjuntos por construcción.
- Momento de puesta en marcha para la métrica: `MIN(CAJA_RECEPCION.FECHA_HORA)`.

### 2.9 Decisión de stack visual y UI
- **Librería de componentes:** Bootstrap 5.3 ya cargado (modales, `table`, `form-check`, `invalid-feedback`, `collapse`), más DataTables y SweetAlert ya presentes en Asignación. No se añade librería: el proyecto tiene su sistema visual y el #122/#130 lo usan (HV-FE-001).
- **Iconografía:** Font Awesome 6 ya cargado (`fa-hand-holding-dollar`, `fa-motorcycle`, `fa-money-bill-wave`, `fa-building-columns`, `fa-scale-unbalanced`, `fa-route`, `fa-ban`, `fa-print`), con `aria-hidden="true"` y texto siempre visible.
- **Gráficos:** ninguno. Control de dinero: se lee mejor en cifras y tablas.
- **Layout:** sin shell nuevo. La recepción se integra en la pantalla de Asignación de domicilio (sustituye los modales actuales); el detalle del cierre, en la pantalla de Cierre de caja existente; las consultas de trazabilidad y diferencias, como pestañas de Cierre de caja (Historial).
- **Modal de autorización:** se **extiende** `CierreCajaAutorizacion.abrir(cfg)` con `variante: "recepcion" | "anular-cobro"` y `resumenSimple` (ya existe desde el #130). No se crea otro modal.
- **Dependencias autorizadas:** **ninguna nueva.** `frontend-dev` no instala paquetes; consulta `npx modern-web-guidance@latest search "form validation"` y `"data table accessibility"` antes de maquetar; `qa-engineer` ejecuta `legacy-scan` sobre los JS tocados.

### 2.10 Alternativas descartadas

| Alternativa | Motivo del descarte |
|---|---|
| **A. Seguir leyendo `FACTURA_DELIVERY.EFECTIVO/TRANSFERENCIA` y añadir solo una bitácora** | La factura guarda un solo valor por medio; «Quitar» y la devolución los ponen en 0 (H8-H9). El cierre no podría probar de qué cobros se compone (RN-8, RN-9) |
| **B. Marcar el cierre en `DELIVERY_ASIGNACION`** (columna `CIERRE_ID`) | «Quitar» y la devolución **borran** la fila (H8-H9): se perdería la marca y el rastro (RN-3). La orden recibida es un registro propio que no se borra |
| **C. Puntero de cierre en cada movimiento** | Los movimientos de una orden van siempre juntos y las órdenes de Caso A no tienen movimientos pero también se cierran (P13). Un puntero por orden cubre los dos casos y deja el movimiento inmutable salvo V → A |
| **D. Tabla de enlace cierre-orden sin puntero, con índice único filtrado** | El filtro necesitaría el estado del cierre (otra tabla); habría que duplicarlo y mantenerlo. El puntero único hace la invariante estructural |
| **E. ALTER de las 4 SP de recepción actuales** | Son 2 pasos separados (Caso A y Caso B) con salida `@MENSAJE/@RESULTADO` y fecha del navegador; una entrega con órdenes de los dos casos no se podría registrar como una sola recepción (HU-1 esc. 3). Las 4 SP se conservan sin cambios (compatibilidad del despliegue) y dejan de llamarse desde la aplicación (§5.6) |
| **F. Fecha de corte guardada en una tabla de parámetros** | Innecesaria: la existencia de la fila en `CAJA_RECEPCION_ORDEN` separa lo nuevo de lo anterior sin ventanas ni relojes (T11) |
| **G. Candado por fecha solamente** | Guardar del 13/12 y Rehacer del 12/12 usan candados distintos y podrían reclamar la misma orden pendiente. Hace falta `CIERRE_CAJA|PENDIENTES` (§4) |
| **H. Recepción en ciego o transferencias una por una** | Es el #136 (fuera de alcance) |
| **I. Guardar la fecha del celular en una columna nueva de `DELIVERY_ASIGNACION`** | La fila se borra con «Quitar»/devolución; además `ESTADO_FECHA` ya la tiene hasta la recepción. Basta copiarla a la orden recibida |
| **J. JSON (`OPENJSON`) para la lista de órdenes** | Depende del nivel de compatibilidad de la base; el proyecto ya usa tipos tabla (`TT_Liquidacion_Id`) con Dapper |

---

## 3. Modelo de datos y migración 034

Archivos: `mssql_database/Migrations/034_trazabilidad_dinero.up.sql` y `.down.sql`, en batches con `GO`, con el encabezado `SET` de la 033 (índices filtrados y columnas calculadas). Casos: `mssql_database/tests/034_trazabilidad_dinero_casos.sql`. Referencias del `down`: `Tests/Referencias/<objeto>.pre034.sql` tomadas de la **033** (o de la 031 para `sp_Cierre_Caja_Anular`, que la 033 no redefine).

### 3.1 Compuertas del `up`
- **51340:** faltan objetos de la 031, 032 o 033 (`CIERRE_CAJA_RETIRO`, `fn_Cierre_Caja_Retiros`, `CIERRE_CAJA.RETIROS_MONTO`, `sp_Cierre_Caja_Retiro_Insertar_Interno`, `CIERRE_CAJA_FACTURA`). «Compuerta 034: aplique primero las migraciones 031, 032 y 033.»
- **51341:** `CK_CIERRE_CAJA_FACTURA_GRUPO` no admite `'D'`, o ya existen filas `GRUPO='D'`. «Compuerta 034: la lista de facturas de cierres no está como la dejó la 031.»
- **51342 (poscondición):** sigue habiendo como máximo un `ESTADO='V' AND LEGADO=0` por fecha y **cero** filas en las tablas nuevas. Defensiva.
- **Compatibilidad con producción.** Producción tiene hoy 031-032 y pronto 033. La 034 **exige** la 033 (51340), así que el orden obligatorio es 033 → 034. El CI aplica las pendientes en orden con `DbMigrator up` (ADR 012 H14); si el #130 y el #124 salen en el mismo despliegue, se aplican las dos en ese orden. La 034 es **repetible**: cada `CREATE TABLE`/`ADD` va dentro de `IF OBJECT_ID(...) IS NULL` / `IF COL_LENGTH(...) IS NULL`, los índices y restricciones con `IF NOT EXISTS (sys.indexes / sys.check_constraints)`, y los módulos con `CREATE OR ALTER`.

### 3.2 `CAJA_RECEPCION` (nueva)

| Columna | Tipo | Nulo | Regla |
|---|---|---|---|
| `RECEPCION_ID` | `int` | NOT NULL | PK. Correlativo `MAX + 1` bajo `sp_getapplock 'CAJA_RECEPCION|NUMERO'` (sin huecos, como los retiros) |
| `DELIVERY_ID` | `int` | NOT NULL | Mensajero |
| `MENSAJERO` | `nvarchar(150)` | NOT NULL | Copia de `DELIVERY.NOMBRE` |
| `MODO` | `char(1)` | NOT NULL | CHECK `IN ('M','I')` (Recibir todas / individual) |
| `FECHA_DIA` | `date` | NOT NULL | `fn_Cierre_Caja_Hoy()` |
| `FECHA_HORA` | `datetime2(0)` | NOT NULL | `fn_Cierre_Caja_Ahora()` |
| `RANGO_DESDE`, `RANGO_HASTA` | `date` | NULL | Rango de asignación (modo M) |
| `ORDENES_CANTIDAD`, `ORDENES_PAGADAS` | `int` | NOT NULL | Total y de Caso A |
| `ESPERADO_EFECTIVO`, `ESPERADO_TRANSFERENCIA`, `ESPERADO_TOTAL` | `decimal(18,2)` | NOT NULL | CHECK `ESPERADO_TOTAL = ESPERADO_EFECTIVO + ESPERADO_TRANSFERENCIA` y `>= 0` |
| `ENTREGADO_EFECTIVO`, `ENTREGADO_TRANSFERENCIA` | `decimal(18,2)` | NOT NULL | `>= 0` |
| `DIFERENCIA` | calculada persistida | | `ENTREGADO_EFECTIVO + ENTREGADO_TRANSFERENCIA − ESPERADO_TOTAL` |
| `REPARTO_AUTOMATICO` | `bit` | NOT NULL | 1 en modo M |
| `REFERENCIA` | `nvarchar(100)` | NULL | Referencia de pago (hoy `CONFIRMACION`) |
| `OBSERVACION` | `nvarchar(500)` | NULL | |
| `RECEPTOR_ID`, `RECEPTOR_REAL_ID` | `int` | NOT NULL / NULL | Ejecutor y «Actuar como» |
| `AUTORIZADO_POR_ID` | `int` | NULL | |
| `AUTORIZACION_PROPIA` | `bit` | NULL | |

- `CK_CAJA_RECEPCION_DIFERENCIA`: `DIFERENCIA = 0 OR (AUTORIZADO_POR_ID IS NOT NULL AND fn_Cierre_Caja_Largo_Texto(OBSERVACION) BETWEEN 10 AND 500)` (misma expresión de blancos que `CK_CIERRE_CAJA_FALTANTE`).
- Índices `IX_CAJA_RECEPCION_DELIVERY (DELIVERY_ID, FECHA_DIA)` e `IX_CAJA_RECEPCION_FECHA (FECHA_DIA)`.
- Trigger `TR_CAJA_RECEPCION_INMUTABLE` (`INSTEAD OF UPDATE, DELETE`) → **51188**.

### 3.3 `CAJA_RECEPCION_ORDEN` (nueva)

| Columna | Tipo | Nulo | Regla |
|---|---|---|---|
| `RECEPCION_ID` | `int` | NOT NULL | FK a `CAJA_RECEPCION` |
| `ASIGNACION_ID` | `int` | NOT NULL | `DELIVERY_ASIGNACION.CODIGO_ID`. **Sin FK** (la asignación se puede borrar con Quitar) |
| `NFACTURA` | `nchar(20)` | NOT NULL | |
| `EMPRESA_ID`, `DELIVERY_ID` | `int` | NOT NULL | Copias |
| `FECHA_ASIGNACION` | `date` | NULL | Copia de `DA.FECHA` (NULL si no se puede convertir: cuenta en `ASIGNACION_FECHA_INVALIDA`, como en el #122) |
| `SUBTOTAL`, `ENVIO`, `TOTAL`, `PAGO` | `decimal(18,2)` | NOT NULL | Copias de la factura al recibir |
| `PENDIENTE` | `decimal(18,2)` | NOT NULL | `MAX(TOTAL − PAGO, 0)` |
| `MONTO_DELIVERY`, `ISR_PORC` | `decimal(18,2)` | NOT NULL | Copias (para que el cierre no dependa de la asignación) |
| `FECHA_ENTREGA_CELULAR` | `date` | NULL | §2.5 |
| `FECHA_COBRO` | `date` | NULL | NULL si `PENDIENTE = 0` |
| `ORIGEN_FECHA_COBRO` | `char(1)` | NULL | `'C'` celular, `'R'` recepción |
| `FECHA_DIA` | `date` | NOT NULL | Copia de la recepción (para el índice del cierre) |
| `CIERRE_ID` | `int` | NULL | FK a `CIERRE_CAJA`. NULL = pendiente de cerrar |

- PK `(RECEPCION_ID, ASIGNACION_ID)`; índice único `UX_CAJA_RECEPCION_ORDEN_ASIGNACION (ASIGNACION_ID)`; índice `IX_CAJA_RECEPCION_ORDEN_PENDIENTE (CIERRE_ID, FECHA_DIA) INCLUDE (PENDIENTE, TOTAL, PAGO)`; índice `IX_CAJA_RECEPCION_ORDEN_NFACTURA (NFACTURA)`.
- CHECK `PENDIENTE >= 0`, `(PENDIENTE = 0 AND FECHA_COBRO IS NULL) OR (PENDIENTE > 0 AND FECHA_COBRO IS NOT NULL AND ORIGEN_FECHA_COBRO IN ('C','R'))`.
- Trigger `TR_CAJA_RECEPCION_ORDEN_SOLO_CIERRE` (`INSTEAD OF DELETE` → 51188; `AFTER UPDATE`: si cambia cualquier columna distinta de `CIERRE_ID` → 51188 y se revierte).

### 3.4 `CAJA_MOVIMIENTO` (nueva)

| Columna | Tipo | Nulo | Regla |
|---|---|---|---|
| `MOVIMIENTO_ID` | `int` | NOT NULL | PK. Correlativo bajo `sp_getapplock 'CAJA_MOVIMIENTO|NUMERO'` (tomado siempre después de los demás) |
| `TIPO` | `varchar(10)` | NOT NULL | CHECK `IN ('COBRO')` (RN-2; ampliable por el #136) |
| `RECEPCION_ID`, `ASIGNACION_ID` | `int` | NOT NULL | FK compuesta a `CAJA_RECEPCION_ORDEN` |
| `NFACTURA`, `EMPRESA_ID`, `DELIVERY_ID` | | NOT NULL | Copias (mensajero que cobró) |
| `MEDIO` | `char(1)` | NOT NULL | CHECK `IN ('E','T')` |
| `MONTO` | `decimal(18,2)` | NOT NULL | CHECK `> 0` |
| `FECHA_COBRO` | `date` | NOT NULL | |
| `FECHA_DIA`, `FECHA_HORA` | `date`, `datetime2(0)` | NOT NULL | De la recepción |
| `RECEPTOR_ID` | `int` | NOT NULL | |
| `REPARTO_AUTOMATICO` | `bit` | NOT NULL | |
| `REEMPLAZA_A_ID` | `int` | NULL | Movimiento anulado al que corrige (D-T3) |
| `ESTADO` | `char(1)` | NOT NULL | DEFAULT `'V'`, CHECK `IN ('V','A')` |
| `ANULADO_EN`, `ANULADO_POR_ID`, `ANULACION_AUTORIZADA_POR_ID`, `ANULACION_PROPIA`, `MOTIVO_ANULACION nvarchar(500)`, `ANULACION_CIERRE_ID` | | NULL | Igual que `CIERRE_CAJA_RETIRO` |

- `CK_CAJA_MOVIMIENTO_ANULADO`: como `CK_CIERRE_CAJA_RETIRO_ANULADO`.
- Índices `IX_CAJA_MOVIMIENTO_ORDEN (ASIGNACION_ID, ESTADO) INCLUDE (MEDIO, MONTO)`, `IX_CAJA_MOVIMIENTO_DELIVERY (DELIVERY_ID, FECHA_DIA)`.
- Triggers `TR_CAJA_MOVIMIENTO_NO_BORRAR` (→ 51188) y `TR_CAJA_MOVIMIENTO_SOLO_ANULAR` (solo V → A y las 6 columnas de anulación; → 51188). Mismo patrón que los retiros.

### 3.5 `CIERRE_CAJA_FACTURA` (columnas nuevas, todas NULL; la tabla sigue siendo de solo inserción)
`ORIGEN char(1)` (`'T'` con trazabilidad, `'L'` anterior; NULL en filas de la 031), `RECEPCION_ID int`, `FECHA_RECEPCION date`, `FECHA_HORA_RECEPCION datetime2(0)`, `RECEPTOR nvarchar(170)`, `FECHA_ENTREGA_CELULAR date`, `FECHA_COBRO date`, `PENDIENTE decimal(18,2)`. Se guardan **todas** las órdenes del cierre en `'D'` y `'A'` (las de Caso A con `COBRADO = 0`, P13).

### 3.6 `CIERRE_CAJA_MOVIMIENTO` y `CIERRE_CAJA_RECEPCION` (nuevas, solo inserción)
- `CIERRE_CAJA_MOVIMIENTO`: `CIERRE_ID`, `MOVIMIENTO_ID`, `ASIGNACION_ID`, `RECEPCION_ID`, `DELIVERY_ID`, `MENSAJERO nvarchar(150)`, `MEDIO`, `MONTO`, `FECHA_COBRO`, `FECHA_HORA_RECEPCION`, `REPARTO_AUTOMATICO`. PK `(CIERRE_ID, MOVIMIENTO_ID)`.
- `CIERRE_CAJA_RECEPCION`: `CIERRE_ID`, `RECEPCION_ID`, `DELIVERY_ID`, `MENSAJERO`, `FECHA_HORA`, `RECEPTOR nvarchar(170)`, `ESPERADO_VIGENTE`, `ENTREGADO_EFECTIVO`, `ENTREGADO_TRANSFERENCIA`, `DIFERENCIA_VIGENTE`, `AUTORIZO nvarchar(170)`. PK `(CIERRE_ID, RECEPCION_ID)`.
- Trigger `INSTEAD OF UPDATE, DELETE` → 51147 (el mismo texto de la 031: «La auditoría y el detalle de cierres no se pueden modificar ni borrar.»).

### 3.7 `CIERRE_CAJA` (columnas nuevas)

| Columna | Tipo | Regla |
|---|---|---|
| `DETALLE_COMPLETO` | `bit NOT NULL DEFAULT 0 WITH VALUES` | 1 en todo cierre guardado por Guardar/Rehacer de la 034 |
| `RECEPCIONES_CANTIDAD` | `int NULL` | NULL en los cierres anteriores |
| `MOVIMIENTOS_CANTIDAD` | `int NULL` | |
| `DIF_MENSAJEROS` | `decimal(18,2) NULL` | Σ diferencias vigentes de las recepciones incluidas |
| `ORDENES_PAGADAS` | `int NULL` | Caso A del cierre (bloque «Órdenes ya pagadas sin cobro») |

- `CK_CIERRE_CAJA_DETALLE_COMPLETO`: `DETALLE_COMPLETO = 0 OR (DETALLE_GUARDADO = 1 AND RECEPCIONES_CANTIDAD IS NOT NULL AND MOVIMIENTOS_CANTIDAD IS NOT NULL)`.
- [Seguro] `TOTAL_RECOLECTADO`, `EFECTIVO`, `TRANSFERENCIA`, `DIFERENCIA` y `RETIROS_*` conservan su significado; los cierres anteriores no se recalculan.

### 3.8 Programación de la 034 (up)

| Objeto | Cambio |
|---|---|
| `dbo.TT_CAJA_RECEPCION_ORDEN` | **Nuevo** tipo tabla: `ASIGNACION_ID int PK`, `FECHA_COBRO date NULL`, `EFECTIVO decimal(19,4) NULL`, `TRANSFERENCIA decimal(19,4) NULL` (los dos últimos solo en modo I) |
| `dbo.TT_CAJA_COBRO` | **Nuevo** tipo tabla para el reemplazo de D-T3: `MEDIO char(1)`, `MONTO decimal(19,4)`, `FECHA_COBRO date` |
| `fn_Cierre_Caja_Ordenes(@DIA)` | **Nueva**, en línea: `ORDENES(D)` de §2.6 con `ORIGEN`, `GRUPO`, importes, efectivo/transferencia (de movimientos VÁLIDOS para `'T'`, de la factura para `'L'`), `RECEPCION_ID`, fechas. Una sola fuente para Totales, Anteriores, Generar y Guardar |
| `fn_Cierre_Caja_Totales(@DIA)` | ALTER: agrega desde `fn_Cierre_Caja_Ordenes`. **Mismas columnas y nombres** que la 033 (Generar, Guardar, Rehacer, Retiro_Disponible y Retiro_Listar no cambian por esto), más `ORDENES_PAGADAS`, `RECEPCIONES_CANTIDAD`, `MOVIMIENTOS_CANTIDAD`, `DIF_MENSAJEROS`. `EFECTIVO_ESPERADO` y `TOTAL_ESPERADO` según D-T2. `SELLO_TOTALES` añade al final `'|' + firma de órdenes (T) + '|' + firma de movimientos VÁLIDOS + '|' + DIF_MENSAJEROS` (firmas con `FOR XML PATH`, como `RET_FIRMA`) |
| `fn_Cierre_Caja_Anteriores(@DIA)` | ALTER: `SELECT … FROM fn_Cierre_Caja_Ordenes(@DIA) WHERE GRUPO = 'A'` (mismas columnas) |
| `fn_Cierre_Caja_Movimientos(@DIA)` | **Nueva**: movimientos VÁLIDOS de `ORDENES(D)` con mensajero y fechas |
| `sp_Caja_Recepcion_Consultar` | **Nuevo**, solo lectura (§5.1) |
| `sp_Caja_Recepcion_Registrar` | **Nuevo** (§5.1) |
| `sp_Caja_Movimiento_Anular_Interno` | **Nuevo**, uso interno: exige transacción y los candados (51189) |
| `sp_Caja_Movimiento_Anular` | **Nuevo** (§5.2) |
| `sp_Caja_Recepcion_Listar` | **Nuevo**, solo lectura: recepciones por fecha o por mensajero y rango (HU-6 esc. 2) |
| `sp_Caja_Recepcion_Detalle` | **Nuevo**, solo lectura: una recepción con órdenes, movimientos (V y A) y diferencia vigente |
| `sp_Caja_Trazabilidad_Orden` | **Nuevo**, solo lectura (HU-6 esc. 1) |
| `sp_Caja_Diferencias_Mensajero` | **Nuevo**, solo lectura (HU-2 esc. 4) |
| `sp_Cierre_Caja_Generar` | ALTER: RS1 con las columnas nuevas; RS8 órdenes del cierre (todas); RS9 movimientos; RS10 resumen por mensajero; RS11 recepciones. RS1-RS7 sin cambios de forma |
| `sp_Cierre_Caja_Guardar` | ALTER (§5.3) |
| `sp_Cierre_Caja_Rehacer` | ALTER (§5.3) + `@COBRO_OPERACION`, `@COBRO_ASIGNACION_ID`, `@COBRO_REEMPLAZO dbo.TT_CAJA_COBRO READONLY` |
| `sp_Cierre_Caja_Anular` | ALTER (031): suelta las órdenes (`CIERRE_ID = NULL`) bajo `CIERRE_CAJA|PENDIENTES` |
| `sp_Cierre_Caja_Detalle` | ALTER: `DETALLE_COMPLETO` habilitado si `DETALLE_COMPLETO = 1` (RS5 órdenes, RS6 movimientos, RS7 recepciones, RS8 resumen por mensajero); si no, 51148 con el texto nuevo |
| `sp_Cierre_Caja_Listar_Por_Rango` | ALTER: `DETALLE_COMPLETO`, `RECEPCIONES_CANTIDAD`, `DIF_MENSAJEROS` |
| `sp_Factura_Reporte_Conciliacion_Pagos` | ALTER: `DETALLE_COMPLETO`, `DIF_MENSAJEROS`; `ESTADO_CUADRE` según D-T2 |
| `sp_Cierre_Caja_Retiro_Insertar_Interno` | ALTER: toma `sp_getapplock 'CIERRE_CAJA|PENDIENTES'` en modo **Shared** después del candado de la fecha y antes de calcular el disponible. Nada más |
| `sp_Cierre_Caja_Auditoria_Registrar` | ALTER: parámetros opcionales `@RECEPCION_ID`, `@MOVIMIENTO_ID` |
| `sp_Cierre_Caja_Autorizacion_Verificar` | ALTER: parámetros opcionales `@RECEPCION_ID`, `@MOVIMIENTO_ID` (se copian a la auditoría). **Lógica sin cambios** |
| `sp_Cierre_Caja_Insertar` (compatibilidad 031) | ALTER: `THROW 51186` «Esta forma de guardar el cierre ya no está disponible. Actualice la página.». No tiene llamadas desde C# (ADR 012 H15); si se usara, crearía un cierre sin reclamar pendientes |
| `sp_Factura_Delivery_Recibir_*` (4) y `_Asignacion_Consultar_Total` | **Sin cambios.** Dejan de llamarse desde la aplicación (§5.6) |

### 3.9 `CIERRE_CAJA_AUDITORIA`
- Columnas `RECEPCION_ID int NULL`, `MOVIMIENTO_ID int NULL` e índices.
- `CK_CIERRE_CAJA_AUDITORIA_ACCION` se vuelve a crear con los 14 valores de la 033 más **`RECEPCION_REGISTRO`**, **`RECEPCION_DIFERENCIA`**, **`MOVIMIENTO_ANULACION`** y **`RECEPCION_RECHAZO`**. Los intentos fallidos, bloqueos y accesos denegados siguen siendo `INTENTO_FALLIDO`, `BLOQUEO` y `ACCESO_DENEGADO` con `DETALLE = 'Recepción'` o `'Anular cobro'`.
- Las líneas de `CIERRES_CAMBIADOS_24H` y `FALTANTES_AUTORIZADOS_24H` de `sp_Dashboard_Administrativo` **no se tocan** (la prueba de ADR 012 H11 las lee con expresión regular). La Torre no cambia en esta versión.

### 3.10 Down (034)
1. **51396:** si no existe `CAJA_RECEPCION` → «Compuerta 034 (down): la migración 034 no está aplicada.»
2. **51397:** si `CAJA_RECEPCION` tiene filas, o algún cierre tiene `DETALLE_COMPLETO = 1`, o la auditoría tiene acciones `RECEPCION_*`/`MOVIMIENTO_*` → «Compuerta 034 (down): ya hay recepciones registradas. Exporte los datos y decida con el dueño antes de revertir.» Gobernanza nivel 3: revertir con datos borra información de dinero.
3. Restaura **textualmente** desde `Tests/Referencias/*.pre034.sql`: `fn_Cierre_Caja_Totales`, `fn_Cierre_Caja_Anteriores`, `sp_Cierre_Caja_Generar`, `_Guardar`, `_Rehacer`, `_Anular`, `_Detalle`, `_Listar_Por_Rango`, `_Insertar`, `_Auditoria_Registrar`, `_Autorizacion_Verificar`, `_Retiro_Insertar_Interno` y `sp_Factura_Reporte_Conciliacion_Pagos` (13 objetos; primero los SP, después las funciones).
4. Borra los SP nuevos, `fn_Cierre_Caja_Ordenes`, `fn_Cierre_Caja_Movimientos` y los 2 tipos tabla.
5. Borra triggers y tablas nuevas (`CIERRE_CAJA_MOVIMIENTO`, `CIERRE_CAJA_RECEPCION`, `CAJA_MOVIMIENTO`, `CAJA_RECEPCION_ORDEN`, `CAJA_RECEPCION`).
6. Borra las columnas nuevas de `CIERRE_CAJA_FACTURA` y `CIERRE_CAJA` (con su CHECK y DEFAULT) y de la auditoría; vuelve a crear `CK_CIERRE_CAJA_AUDITORIA_ACCION` con los 14 valores de la 033.
- [Seguro] Un `down` inmediatamente después del `up` devuelve la base exactamente a la 033. El `down` de la 033 exige antes el de la 034. No se edita ninguna migración aplicada (regla del proyecto).

---

## 4. Concurrencia

Candados (todos `sp_getapplock` exclusivo de transacción, 10 s; **siempre en este orden** para no crear interbloqueos):

| Orden | Recurso | Quién lo toma |
|---|---|---|
| 1 | `CAJA_RECEPCION|DELIVERY|<id>` | Registrar recepción (serializa las entregas de un mismo mensajero) |
| 2 | `CIERRE_CAJA|<fecha>` (el del #122) | Guardar, Rehacer, Anular cierre; retiros (#130); Anular cobro (con la fecha de la recepción) |
| 3 | `CIERRE_CAJA|PENDIENTES` | **Exclusivo**: Guardar, Rehacer, Anular cierre, Anular cobro. **Compartido**: `Retiro_Insertar_Interno` |
| 4 | `CAJA_RECEPCION|NUMERO`, `CAJA_MOVIMIENTO|NUMERO`, `CIERRE_CAJA_RETIRO|NUMERO` | Numeración correlativa |

- [Seguro] **Dos cierres no reclaman la misma orden.** Guardar del 13/12 y Rehacer del 12/12 tienen candados de fecha distintos pero los dos necesitan `PENDIENTES` exclusivo: se ejecutan uno detrás del otro y el segundo ve el puntero ya puesto (su sello cambió → 51133). Además el `UPDATE … SET CIERRE_ID = @NUEVO WHERE CIERRE_ID IS NULL OR CIERRE_ID = @VIG` se comprueba con `@@ROWCOUNT` contra la lista insertada en el detalle (si no coincide → 51133 y ROLLBACK).
- [Seguro] **Recepción y cierre.** La recepción **no** toma `CIERRE_CAJA|fecha`: solo **añade** órdenes pendientes. Una recepción confirmada entre Generar y Guardar cambia el sello → 51133 «Los datos cambiaron desde que generó el cierre; vuelva a generarlo» (HU-4 esc. 6). Una recepción que se confirma **durante** la transacción de Guardar, después del recálculo, no entra (el `UPDATE` solo marca las órdenes listadas) y queda pendiente para el siguiente cierre.
- [Seguro] **Retiros.** El disponible se calcula con `PENDIENTES` compartido: ningún cierre puede reclamar órdenes mientras se comprueba el tope; varios retiros de la misma fecha siguen serializados por el candado de la fecha (ADR 012 §4.3). Las recepciones solo **suben** el disponible.
- [Seguro] **Anular cobro.** Toma la fecha de la recepción y `PENDIENTES`; relee con `UPDLOCK` que la orden siga pendiente (si la reclamó un cierre en ese instante → 51182 «está en el cierre N.º X»).
- [Probable] Espera máxima de 10 s; si vence → 51178 (recepción) o 51167/51132 (cierre y retiros, sin cambios), todos con «Intente de nuevo».

---

## 5. Reglas por operación (pseudocódigo)

Términos del ADR 011 §4.1 (`PUEDE_OPERAR`, `ES_SUP`, `ES_ADMIN`, `TEXTO_OK`, `NIVEL(DIAS)`).

### 5.1 Recepción
```
CONSULTAR(e, deliveryId, fechaI, fechaF | nFactura):
  si no PUEDE_OPERAR(e) -> 51136
  ordenes = asignaciones DELIVERY, ASIGNADA o E. CLIENTE, del mensajero, DA.FECHA en el rango (o la factura indicada),
            sin fila en CAJA_RECEPCION_ORDEN para su ASIGNACION_ID
  por orden: TOTAL, PAGO, PENDIENTE, FECHA_ASIG, FECHA_CEL, CEL_VALIDA, FECHA_COBRO_INICIAL, YA_COBRADA (51173 si nFactura)
  devuelve ordenes, pendienteTotal, pagadas, selloOrdenes, hoy, ahora

REGISTRAR(e, deliveryId, modo, ordenes[TVP], tr?, efEntregado?, referencia?, nota?, obs?, sello, aut?):
  si no PUEDE_OPERAR(e) -> 51136                                   (auditoría ACCESO_DENEGADO la hace el controlador)
  montos: negativos, > 2 decimales, TR > pendienteTotal, modo I con EF + TR <> pendiente -> 51170 / 51176
  lista vacía o mensajero sin órdenes -> 51171
  cada orden: asignada a ese mensajero y en ASIGNADA/E. CLIENTE -> si no 51177; ya cobrada -> 51173
  cada fecha de cobro dentro de [FECHA_ASIG, HOY]; si CEL_VALIDA, igual a FECHA_CEL -> si no 51174
  ESPERADO = Σ pendientes; ESP_EF = modo M ? ESPERADO − TR : Σ EF; ESP_TR = modo M ? TR : Σ TR
  ENT_EF = modo M ? (efEntregado ?? ESP_EF) : ESP_EF; ENT_TR = ESP_TR
  DIF = ENT_EF + ENT_TR − ESPERADO
  si DIF <> 0 y no TEXTO_OK(obs) -> 51175
  si DIF <> 0 y no hay aut -> 51141
  si DIF <> 0: VERIFICAR(e, aut, 'SUPERVISOR', contexto 'Recepción')   -- 51130 / 51131; intento confirmado
  TRAN:
    applock CAJA_RECEPCION|DELIVERY|deliveryId (51178)
    relee las asignaciones WITH (UPDLOCK, HOLDLOCK); sello recalculado <> sello -> 51172
    applock CAJA_RECEPCION|NUMERO; id = MAX + 1; INSERT CAJA_RECEPCION (FECHA_DIA, FECHA_HORA del servidor)
    INSERT CAJA_RECEPCION_ORDEN por orden (copias, FECHA_ENTREGA_CELULAR leída antes del UPDATE, FECHA_COBRO, CIERRE_ID NULL)
    reparto (modo M: cascada de la 029; modo I: lo indicado) -> applock CAJA_MOVIMIENTO|NUMERO; INSERT CAJA_MOVIMIENTO (monto > 0)
    comprobación: Σ movimientos = ESPERADO (si no, 51172 y ROLLBACK)
    UPDATE DELIVERY_ASIGNACION / FACTURA_DELIVERY / FACTURA_API como hoy, con ESTADO_FECHA = hoy RD (dd/mm/yyyy)
    auditoría RECEPCION_REGISTRO (RECEPCION_ID, DETALLE 'Mensajero X; órdenes N; esperado; entregado')
    si DIF <> 0: auditoría RECEPCION_DIFERENCIA (autorizador, propia, OBSERVACION, DETALLE con la diferencia)
  COMMIT
  CATCH: 51172/51173/51178 -> RECEPCION_RECHAZO (después del ROLLBACK); THROW
```

### 5.2 Anular cobro de una orden pendiente de cerrar
```
ANULAR_COBRO(e, asignacionId, motivo, reemplazo[TVP]?, aut):
  si no PUEDE_OPERAR(e) -> 51136
  ro = CAJA_RECEPCION_ORDEN(asignacionId) (51179); sin movimientos VÁLIDOS -> 51180
  DIAS = DATEDIFF(day, ro.FECHA_DIA, HOY); DIAS > 31 -> 51181
  si ro.CIERRE_ID no es NULL -> 51182 (cierreId)
  si no TEXTO_OK(motivo) -> 51137
  reemplazo según D-T3 (opción a: obligatorio, Σ = Σ anulado, medios E/T, montos > 0, fecha de cobro en rango) -> 51183 / 51174
  si no hay aut -> 51141
  VERIFICAR(e, aut, NIVEL(DIAS), contexto 'Anular cobro')
  TRAN: applock CIERRE_CAJA|ro.FECHA_DIA; applock PENDIENTES; EXEC _Anular_Interno; COMMIT

ANULAR_INTERNO(...):                                  -- exige transacción y candados (51189)
  relectura WITH (UPDLOCK, HOLDLOCK): ya no pendiente -> 51182; ya anulados -> 51180
  UPDATE movimientos VÁLIDOS -> 'A' (anulación, ANULACION_CIERRE_ID si viene de Rehacer)
  INSERT reemplazos (REEMPLAZA_A_ID, mismo RECEPCION_ID/ASIGNACION_ID, REPARTO_AUTOMATICO = 0)
  UPDATE FACTURA_DELIVERY EF/TR = Σ VÁLIDOS por medio
  auditoría MOVIMIENTO_ANULACION por movimiento (MOVIMIENTO_ID, motivo, autorizador, DETALLE con monto y medio)
```

### 5.3 Guardar, Rehacer y Anular cierre (cambios sobre 031/033)
```
GUARDAR(...):                                           -- prevalidación y autorización del #122/#130 sin cambios
  TRAN:
    applock CIERRE_CAJA|D (51132); **applock CIERRE_CAJA|PENDIENTES (51132)**
    VÁLIDO existente -> 51127; recálculo de fn_Cierre_Caja_Totales(D); sello <> -> 51133
    INSERT CIERRE_CAJA (… , DETALLE_COMPLETO = 1, RECEPCIONES_CANTIDAD, MOVIMIENTOS_CANTIDAD, DIF_MENSAJEROS, ORDENES_PAGADAS)
    retiros guardados (033, sin cambios)
    **INSERT CIERRE_CAJA_FACTURA 'D' y 'A' desde fn_Cierre_Caja_Ordenes(D)** (antes solo 'A')
    **INSERT CIERRE_CAJA_MOVIMIENTO y CIERRE_CAJA_RECEPCION**
    **UPDATE CAJA_RECEPCION_ORDEN SET CIERRE_ID = @NUEVO WHERE (ASIGNACION_ID) IN (órdenes 'T' insertadas) AND CIERRE_ID IS NULL**
    comprobaciones (51133 + ROLLBACK si falla): COUNT('D'+'A') = CANTIDAD_FACTURAS; Σ COBRADO = TOTAL_RECOLECTADO;
      Σ movimientos E/T + (L) = EFECTIVO/TRANSFERENCIA; @@ROWCOUNT = órdenes 'T'; ANT_* (031); RETIROS_* (033); ninguna recepción partida
    auditoría (DETALLE añade '; recepciones: N; movimientos: M')
  COMMIT

REHACER(...):                                           -- 031/033 + @COBRO_OPERACION
  prevalidación actual; si @COBRO_OPERACION = 'ANULAR': validaciones de §5.2 contra la orden (debe tener CIERRE_ID = cierreId -> si no 51182)
  @RETIRO_OPERACION y @COBRO_OPERACION a la vez -> 51185
  VERIFICAR(e, aut, NIVEL(DIAS del cierre))             -- una sola autorización
  TRAN:
    applock fecha; **applock PENDIENTES**; relecturas del #122
    sello (estado ANTES del cambio) <> -> 51133
    anula el viejo (sin tocar todavía los punteros), INSERT del nuevo VÁLIDO
    **si ANULAR: EXEC Movimiento_Anular_Interno(ANULACION_CIERRE_ID = nuevo)**   -- orden: igual que la nota del ADR 012 §5.3
    recálculo con fn_Cierre_Caja_Ordenes(D) tomando como propias las del viejo; detalle, punteros (CIERRE_ID = viejo o NULL -> nuevo)
    comprobaciones de Guardar; auditoría MODIFICACION (CAMBIOS con RECEPCIONES_CANTIDAD, MOVIMIENTOS_CANTIDAD, DIF_MENSAJEROS)
  COMMIT

ANULAR(...):                                            -- 031 + soltar punteros
  TRAN: applock fecha; **applock PENDIENTES**; 'A' sin reemplazo; **UPDATE CAJA_RECEPCION_ORDEN SET CIERRE_ID = NULL WHERE CIERRE_ID = @CIERRE_ID**; auditoría
```
- [Seguro] El cierre anulado conserva sus filas en `CIERRE_CAJA_FACTURA`, `CIERRE_CAJA_MOVIMIENTO` y `CIERRE_CAJA_RECEPCION` (RN-11, HU-5 esc. 4).
- [Seguro] Rehacer nunca selecciona órdenes con `CIERRE_ID` de otro cierre VÁLIDO: la consulta solo admite `NULL` o el id del viejo (RN-12).

### 5.4 Fórmulas del cierre (RN-15, D-T2)
```
TOTAL_RECOLECTADO = EFECTIVO + TRANSFERENCIA                 -- Σ del detalle (diferencia 0.00 con el detalle)
D-T2 (a) EFECTIVO_ESPERADO = EFECTIVO − RET_MONTO
         TOTAL_ESPERADO    = TOTAL_RECOLECTADO − RET_MONTO
D-T2 (b) EFECTIVO_ESPERADO = EFECTIVO + DIF_MENSAJEROS − RET_MONTO          -- recomendada
         TOTAL_ESPERADO    = TOTAL_RECOLECTADO + DIF_MENSAJEROS − RET_MONTO
DIFERENCIA (cierre)        = ROUND(FISICO_TOTAL − TOTAL_ESPERADO, 2)       -- faltante y autorización del #122 sin cambios
DISPONIBLE (retiros)       = EFECTIVO_ESPERADO de HOY (bajo PENDIENTES compartido)
```

### 5.5 Consultas
- **Trazabilidad de una orden** (`NFACTURA`): en orden cronológico, asignaciones vigentes y recepciones de esa factura, devoluciones (`DELIVERY_DEVOLUCION`), fecha de entrega del celular, cada movimiento (monto, medio, mensajero, fecha de cobro, recepción N.º, fecha y hora, receptor, estado), anulaciones y reemplazos, y el cierre (`CIERRE_CAJA_MOVIMIENTO` → cierre, estado V/A) en el que quedó cada movimiento. [Probable] Las asignaciones borradas por «Quitar» antes de la recepción no dejan rastro (la tabla no tiene historial): se muestra lo que existe (H9).
- **Dinero de un mensajero** (rango): por recepción, fecha y hora, efectivo y transferencia entregados, esperado vigente, diferencia vigente, receptor; total del rango = Σ movimientos VÁLIDOS del rango (comprobación en el SP).
- **Diferencias por mensajero** (rango): cantidad de recepciones, total entregado, total esperado, Σ diferencias (vigentes); la suma de diferencias coincide con la de las recepciones del rango.

### 5.6 Vías antiguas de recepción
- `Factura_AsignacionController`: `Factura_Delivery_Asignacion_Recibir_NFactura`, `Factura_Delivery_Recibir_NFactura_Pagada`, `Factura_Delivery_Recibir_Masivo`, `Factura_Delivery_Recibir_Masivo_Pagada` y `Factura_Delivery_Asignacion_Consultar_Total` responden `{ status:false, success:false, mensaje/message: "La recepción cambió. Actualice la página (Ctrl+F5)." }` sin llamar al SP. Se conservan solo para pestañas abiertas con el JS anterior durante el despliegue.
- La función 3 (envíos nacionales, E. TERMINAL), Asignar y Quitar **no cambian**.

---

## 6. Seguridad y permisos

| Tema | Medida |
|---|---|
| Acceso | Todas las acciones nuevas van en `Cierre_CajaController`, detrás de su `OnActionExecuting` (Interno con «Cierre de caja» o administrador; 403 sin cuerpo y `ACCESO_DENEGADO` auditado como máximo 1 vez por usuario y acción cada 60 s). Los SP de escritura vuelven a leer el permiso en la base (51136; la caché de 2 min no abre la puerta) |
| P11 | Recibir pasa a exigir «Cierre de caja» o administrador. **Impacto**: quien hoy recibe en Asignación sin ese permiso deja de poder hacerlo. La pantalla de Asignación recibe `capacidades.recibir` y oculta la función «Recibir» y el botón «Recibir todas» si es `false` |
| Consultas | Trazabilidad por orden, dinero por mensajero y diferencias por mensajero: solo **administradores** (HU-2 esc. 4 y HU-6 dicen «administrador»); 403 al resto. La lista de recepciones **de hoy** y su detalle: cualquier usuario con «Cierre de caja» (la necesita para anular un cobro) |
| Autorizador | `sp_Cierre_Caja_Autorizacion_Verificar` sin cambios de regla: activo, único, nivel por plazo, bloqueo 5/15 compartido con cierres y retiros, S-1 por ejecutor. Nunca autorizan Delivery ni Empresa |
| Contraseña | Igual que #122/#130: solo POST, sin recortar, hash en C#, variable local en el SP, nunca en logs, auditoría ni respuesta |
| Entradas | Validadas en C# (`ReglasRecepcion`) y otra vez en el SP: montos `decimal(19,4)` para detectar el tercer decimal; `deliveryId` y `asignacionId` enteros > 0; fechas `dd/mm/yyyy` exactas; textos con largo máximo (referencia 100, nota 500, observación y motivo 500); `modo` en lista cerrada. Dapper con parámetros y TVP (sin SQL dinámico) |
| Fecha y hora | Siempre del servidor (`fn_Cierre_Caja_Hoy/Ahora`, RD). El controlador ignora cualquier `fecha`/`hora` que envíe el navegador (HU-1 esc. 4) |
| Ejecutor | Sale de la sesión (`GetID()`, `GetIDReal()`); el servidor sobrescribe cualquier `ejecutorId` o `claveHash` del cliente |
| Integridad | Triggers: recepciones inmutables; órdenes recibidas solo cambian `CIERRE_ID`; movimientos solo V → A; detalle del cierre de solo inserción. CHECK de diferencia autorizada, montos y estados |
| Mensajero, Cliente, sin sesión | 403 (HU-9). Los ID de Delivery y de Cliente pueden coincidir con un `USUARIOS.CODIGO_ID`: el filtro de usuario Interno es obligatorio (ADR 011 §2.4) |
| CSRF | [Probable] Igual que #122/#130 (riesgo transversal R7 del ADR 011). Las escrituras con diferencia o anulación exigen contraseña de un autorizador |
| Secretos | Ninguno nuevo |
| Gobernanza nivel 3 | Sin gastos. La 034 no cambia datos; copia de seguridad completa antes de desplegar; el `down` con recepciones lo decide el dueño (51397) |

---

## 7. Contratos

Convención de `BaseController.ErrorJson` (ADR 011 §5): éxito `{ success:true, data }`; error de negocio HTTP 200 `{ success:false, codigo, message, ...datos }`; sin permiso 403 sin cuerpo; error técnico, mensaje genérico. JSON en camelCase, fechas `dd/mm/yyyy`, fecha y hora `dd/mm/yyyy HH:mm`, montos como número. Todas son `POST` en `Cierre_Caja/`.

### 7.1 Endpoints nuevos

| Acción | Request | `data` de éxito | Errores (`codigo`) |
|---|---|---|---|
| `Caja_Recepcion_Consultar` | `{ deliveryId, fechaI, fechaF }` o `{ nFactura }` | `{ hoy, ahora, mensajero:{ id, nombre }, ordenes:[ordenRecibible], pendienteTotal, cantidadPagadas, cantidadPorCobrar, selloOrdenes, capacidades }` | `SIN_PERMISO`, `RECEPCION_SIN_ORDENES`, `RECEPCION_ORDEN_YA_RECIBIDA` (`recepcionId`), `RECEPCION_ORDEN_NO_RECIBIBLE`, `VALIDACION`; 403 |
| `Caja_Recepcion_Registrar` | `RecepcionSolicitud` | `{ recepcionId, fechaHora, esperado:{efectivo, transferencia, total}, entregado:{efectivo, transferencia}, diferencia, ordenes, movimientos:[movimiento] }` | `RECEPCION_MONTO_INVALIDO`, `RECEPCION_COBRO_INEXACTO`, `RECEPCION_SIN_ORDENES`, `RECEPCION_DATOS_CAMBIARON`, `RECEPCION_ORDEN_YA_RECIBIDA`, `RECEPCION_ORDEN_NO_RECIBIBLE`, `RECEPCION_FECHA_COBRO` (`asignacionId`), `RECEPCION_DIFERENCIA_REQUIERE`, `REQUIERE_AUTORIZACION`, `AUTORIZACION_NO_VALIDA`, `AUTORIZACION_BLOQUEADA`, `RECEPCION_OCUPADA`, `SIN_PERMISO`; 403 |
| `Caja_Recepcion_Listar` | `{ fecha? }` (vacío = hoy) o `{ deliveryId, desde, hasta }` (solo administradores) | `{ recepciones:[recepcion], totales:{ efectivo, transferencia, esperado, diferencia } }` | `VALIDACION`; 403 |
| `Caja_Recepcion_Detalle` | `{ recepcionId }` | `{ recepcion, ordenes:[ordenRecibida], movimientos:[movimiento] }` | `RECEPCION_NO_ENCONTRADA`; 403 |
| `Caja_Cobro_Anular` | `{ asignacionId, motivo, reemplazo?:[{ medio, monto, fechaCobro }], autorizacion }` | `{ asignacionId, anulados:[movimientoId], reemplazos:[movimiento], diferenciaRecepcion }` | `MOVIMIENTO_NO_ENCONTRADO`, `MOVIMIENTO_YA_ANULADO`, `MOVIMIENTO_FUERA_PLAZO`, `MOVIMIENTO_EN_CIERRE` (`cierreId`), `MOVIMIENTO_REEMPLAZO_INVALIDO`, `RECEPCION_FECHA_COBRO`, `MOTIVO_CORTO`, `REQUIERE_AUTORIZACION`, `AUTORIZACION_NO_VALIDA`, `AUTORIZACION_BLOQUEADA`, `RETIRO_OCUPADO`/`CONCURRENCIA`, `SIN_PERMISO`; 403 |
| `Caja_Trazabilidad_Orden` | `{ nFactura }` | `{ nFactura, eventos:[{ fechaHora, tipo, texto, monto?, medio?, mensajero?, usuario?, recepcionId?, movimientoId?, cierreId?, estado? }] }` | `VALIDACION`; 403 (no administrador) |
| `Caja_Diferencias_Mensajero` | `{ desde, hasta }` | `{ filas:[{ deliveryId, mensajero, recepciones, entregado, esperado, diferencia }], total:{…} }` | `VALIDACION`; 403 (no administrador) |

```json
{
  "RecepcionSolicitud": {
    "type": "object", "additionalProperties": false,
    "required": ["deliveryId", "modo", "ordenes", "selloOrdenes"],
    "properties": {
      "deliveryId": { "type": "integer", "minimum": 1 },
      "modo": { "enum": ["M", "I"] },
      "rango": { "type": "object", "properties": { "desde": { "type": "string", "pattern": "^\\d{2}/\\d{2}/\\d{4}$" }, "hasta": { "type": "string", "pattern": "^\\d{2}/\\d{2}/\\d{4}$" } } },
      "ordenes": {
        "type": "array", "minItems": 1, "maxItems": 500,
        "items": {
          "type": "object", "required": ["asignacionId"],
          "properties": {
            "asignacionId": { "type": "integer", "minimum": 1 },
            "fechaCobro": { "type": ["string", "null"], "pattern": "^\\d{2}/\\d{2}/\\d{4}$" },
            "efectivo": { "type": ["number", "null"], "minimum": 0, "multipleOf": 0.01, "description": "Solo modo I" },
            "transferencia": { "type": ["number", "null"], "minimum": 0, "multipleOf": 0.01, "description": "Solo modo I" }
          }
        }
      },
      "if": { "properties": { "modo": { "const": "I" } } },
      "then": { "properties": { "ordenes": { "maxItems": 1 } } },
      "transferenciaInformada": { "type": "number", "minimum": 0, "multipleOf": 0.01, "description": "Solo modo M; <= pendienteTotal" },
      "efectivoEntregado": { "type": ["number", "null"], "minimum": 0, "multipleOf": 0.01, "description": "Solo modo M; null = el esperado" },
      "referencia": { "type": ["string", "null"], "maxLength": 100 },
      "nota": { "type": ["string", "null"], "maxLength": 500 },
      "observacion": { "type": ["string", "null"], "maxLength": 500, "description": "Obligatoria (10+) si hay diferencia" },
      "selloOrdenes": { "type": "string", "pattern": "^[0-9a-f]{64}$" },
      "autorizacion": { "$ref": "ADR 011 §5.2 autorizacion", "description": "Obligatoria si hay diferencia" }
    }
  },
  "ordenRecibible": {
    "asignacionId": "integer", "nFactura": "string", "empresa": "string", "cliente": "string",
    "fechaAsignacion": "dd/mm/yyyy", "total": "number", "pago": "number", "pendiente": "number", "pagada": "boolean",
    "fechaEntregaCelular": "dd/mm/yyyy|null", "fechaCobroInicial": "dd/mm/yyyy|null", "fechaCobroEditable": "boolean"
  },
  "recepcion": {
    "recepcionId": "integer", "fechaHora": "dd/mm/yyyy HH:mm", "deliveryId": "integer", "mensajero": "string", "modo": "M|I",
    "ordenes": "integer", "pagadas": "integer", "esperado": "number", "entregadoEfectivo": "number", "entregadoTransferencia": "number",
    "diferencia": "number (original)", "esperadoVigente": "number", "diferenciaVigente": "number",
    "repartoAutomatico": "boolean", "receptor": "string", "autorizo": "string|null", "observacion": "string|null",
    "cierreId": "integer|null (null = pendiente de cerrar)", "puedeAnular": "boolean"
  },
  "ordenRecibida": "ordenRecibible + { recepcionId, fechaCobro, origenFechaCobro: 'C'|'R', diasConMensajero, cierreId|null, cobrado }",
  "movimiento": {
    "movimientoId": "integer", "asignacionId": "integer", "nFactura": "string", "medio": "E|T", "monto": "number",
    "mensajero": "string", "fechaCobro": "dd/mm/yyyy", "fechaHoraRecepcion": "dd/mm/yyyy HH:mm", "receptor": "string",
    "repartoAutomatico": "boolean", "estado": "V|A", "reemplazaA": "integer|null",
    "anuladoEn": "string|null", "anuladoPor": "string|null", "anulacionAutorizo": "string|null", "motivoAnulacion": "string|null",
    "cierreId": "integer|null"
  }
}
```

### 7.2 Endpoints existentes ampliados

| Acción | Cambio |
|---|---|
| `Cierre_Caja_Generar` | `totales` añade `ordenesPagadas`, `recepcionesCantidad`, `movimientosCantidad`, `difMensajeros`. En la raíz: `ordenes:[ordenCierre]` (todas, con `grupo` D/A y `origen` T/L), `movimientos:[movimiento]`, `porMensajero:[{ deliveryId, mensajero, efectivo, transferencia, total, recepciones, diferencias }]`, `recepciones:[recepcion]`. `tardias` sigue igual (ahora significa «pendientes que tomaría un rehecho») |
| `Cierre_Caja_Guardar` | Sin cambios de request ni de respuesta |
| `Cierre_Caja_Rehacer` | Request: `cobro?: { operacion:"ANULAR", asignacionId, reemplazo?:[…] }` (excluyente con `retiro`). Respuesta: lo actual + `cobroAnulado: { asignacionId, anulados, reemplazos } \| null` |
| `Cierre_Caja_Anular` | Sin cambios de contrato |
| `Cierre_Caja_Detalle` | `modo: "DETALLE_COMPLETO"` disponible si `detalleDisponible.completo = true`: añade `ordenes`, `movimientos`, `recepciones`, `porMensajero` guardados. `detalleDisponible.completo = cierre.detalleCompleto`; `motivoNoDisponible` con el texto de 51148 |
| `Cierre_Caja_Historial` | `filas[].detalleCompleto`, `filas[].recepcionesCantidad`, `filas[].difMensajeros` |
| `Factura_Reporte/ObtenerReporteConciliacionPagos` | Filas con `DETALLE_COMPLETO`, `DIF_MENSAJEROS`; `ESTADO_CUADRE` según D-T2 |

`ordenCierre` = `{ asignacionId, nFactura, empresaId, grupo:"D"|"A", origen:"T"|"L", fechaAsignacion, mensajero, total, pago, pendiente, efectivo, transferencia, cobrado, recepcionId|null, fechaHoraRecepcion|null, receptor|null, fechaEntregaCelular|null, fechaCobro|null, diasConMensajero|null }`.

### 7.3 Códigos de error (51170-51189)

| THROW | `codigo` | Texto para el usuario | Datos extra |
|---|---|---|---|
| 51170 | `RECEPCION_MONTO_INVALIDO` | «Revise los montos: no pueden ser negativos, llevan hasta 2 decimales y la transferencia no puede superar el pendiente (RD$ {X}).» | `pendiente` |
| 51171 | `RECEPCION_SIN_ORDENES` | «El mensajero no tiene órdenes para recibir en ese rango.» | — |
| 51172 | `RECEPCION_DATOS_CAMBIARON` | «Las órdenes del mensajero cambiaron desde que abrió la recepción. Vuelva a consultarlas.» | — |
| 51173 | `RECEPCION_ORDEN_YA_RECIBIDA` | «La orden {n} ya se recibió en la recepción N.º {id}.» | `nFactura`, `recepcionId` |
| 51174 | `RECEPCION_FECHA_COBRO` | «La fecha de cobro debe estar entre la asignación y la recepción.» (texto de la spec) | `asignacionId` |
| 51175 | `RECEPCION_DIFERENCIA_REQUIERE` | «La diferencia requiere observación y autorización.» | `diferencia` |
| 51176 | `RECEPCION_COBRO_INEXACTO` | «El monto recibido (efectivo + transferencia) debe ser igual al pendiente de la orden {n}: RD$ {X}.» (texto de la 029) | `pendiente` |
| 51177 | `RECEPCION_ORDEN_NO_RECIBIBLE` | «La orden {n} no está asignada a este mensajero ni marcada como Entregada.» | `nFactura` |
| 51178 | `RECEPCION_OCUPADA` | «Otra persona está recibiendo el dinero de este mensajero. Intente de nuevo.» | — |
| 51179 | `MOVIMIENTO_NO_ENCONTRADO` | «La orden indicada no tiene cobros registrados.» | — |
| 51180 | `MOVIMIENTO_YA_ANULADO` | «El cobro de esta orden ya fue anulado por {usuario} a las {HH:mm}.» | `anuladoPor`, `anuladoA` |
| 51181 | `MOVIMIENTO_FUERA_PLAZO` | «Los cobros de más de 31 días ya no se pueden anular.» | — |
| 51182 | `MOVIMIENTO_EN_CIERRE` | «Este cobro está en el cierre N.º {id}. Para anularlo hay que rehacer ese cierre con autorización.» | `cierreId` |
| 51183 | `MOVIMIENTO_REEMPLAZO_INVALIDO` | «El cobro de reemplazo debe sumar RD$ {X}, con montos mayores que 0.00 en efectivo o transferencia.» | `monto` |
| 51184 | `RECEPCION_NO_ENCONTRADA` | «La recepción indicada no existe.» | — |
| 51185 | `COBRO_OPERACION_INVALIDA` | «Indique un solo cambio (retiro o cobro) al rehacer el cierre.» | — |
| 51186 | `REGLA` | «Esta forma de guardar el cierre ya no está disponible. Actualice la página.» | — |
| 51187 | — | Reservado | — |
| 51188 | `REGLA` | «Las recepciones y los cobros no se borran ni se modifican; se anulan.» | — |
| 51189 | `REGLA` | «No se pudo completar la operación. Intente de nuevo.» (uso interno) | — |
| 51148 | `MODO_NO_DISPONIBLE` | **Texto nuevo:** «Detalle completo no disponible: cierre anterior a la trazabilidad del dinero.» | — |

- Se reutilizan sin cambios 51127, 51130-51141, 51143, 51147 y los de retiros.
- `CodigoDeNumero` añade 51170-51185; 51186-51189 caen en `REGLA`. `TraductorErroresSql` convierte con el separador `||`: 51170 → `pendiente`; 51173 → `nFactura`, `recepcionId`; 51174 → `asignacionId`; 51175 → `diferencia`; 51176 → `pendiente`; 51177 → `nFactura`; 51180 → `anuladoPor`, `anuladoA`; 51182 → `cierreId`; 51183 → `monto`.

---

## 8. Cambios de pantalla

### 8.1 Asignación de domicilio (recepción)
- **«Recibir todas»** abre un solo modal «Recibir dinero de {mensajero}» (sustituye a `_MD_Pago_Factura_Delivery_Todas` y al paso automático de pagadas):
  - cabecera con fecha y hora del servidor en texto (no editables, HU-1 esc. 4) y el rango de asignación;
  - resumen: «{n} órdenes por cobrar · RD$ {pendiente}» y «{m} órdenes ya pagadas (sin cobro)»;
  - campo **«Transferencia que informa el mensajero»**; línea de solo lectura **«Efectivo que debe entregar: RD$ {pendiente − transferencia}»**;
  - campo **«Efectivo entregado»** prellenado con el esperado; si cambia, bloque `alert-warning` con «Faltante de RD$ X» o «Sobrante de RD$ X», campo «Observación» obligatorio (10+) y el botón pasa a «Continuar a autorización»;
  - tabla plegable de órdenes (N.º, empresa, asignada el, pendiente, fecha de cobro). La fecha de cobro es un `input type="date"` solo en las que no traen fecha del celular (`min` = asignación, `max` = hoy), con el valor inicial de la asignación; las del celular se muestran en texto con «(celular)»;
  - «Referencia de pago» (como hoy);
  - al guardar: comprobante en pantalla con N.º de recepción, hora, esperado, entregado, diferencia y «Reparto por orden: automático».
- **Recepción individual** (función «Recibir»): el modal actual de efectivo/transferencia se mantiene y añade la fecha de cobro con la misma regla. Orden pagada: confirmación simple. Ambas llaman a `Caja_Recepcion_Registrar` con `modo: "I"`.
- **Lista «Recepciones de hoy»** (botón en la barra de Asignación): recepciones con hora, mensajero, esperado, entregado, diferencia, receptor y estado de cierre; detalle con órdenes y movimientos; acción **«Anular cobro»** por orden (pendientes de cerrar) o **«Anular cobro y rehacer el cierre»** (lleva a Cierre de caja en modo Rehacer con el cobro pendiente, patrón `window.SLS_CierreCobroPendiente` igual que `SLS_CierreRetiroPendiente`).
- Sin permiso (`capacidades.recibir = false`): no se muestran «Recibir» ni «Recibir todas».

### 8.2 Cierre de caja
- Bloques separados (HU-4 esc. 2): **«Cobros de órdenes»** (cantidad, efectivo, transferencia), **«Órdenes ya pagadas sin cobro»** (cantidad, RD$ 0.00) y, del #130, **«Retiros del día»**. Se mantienen el desglose del #122 y la línea por fecha de asignación.
- **«Resumen por mensajero»**: tabla con efectivo, transferencia, total, recepciones y diferencias; fila de total igual al total del cierre.
- Línea «Diferencias de mensajeros (autorizadas): RD$ X» y, con D-T2 (b), «Esperado en caja = cobros − retiros + diferencias de mensajeros».
- Aviso de «pendientes de cerrar»: con un cierre guardado, el aviso actual de «tardías» cambia a «{n} órdenes recibidas después del cierre · RD$ X. Pasarán al próximo cierre que se guarde.» y mantiene «Rehacer» como opción.
- Lista desplegable «Ver órdenes del cierre» con todas las órdenes (no solo las de días anteriores).

### 8.3 Impresión, Historial, Conciliación y consultas
- Diálogo «Imprimir cierre»: tercera opción **«Resumen con detalle de facturas»** (`DETALLE_COMPLETO`), con el ticket de todas las órdenes agrupadas por mensajero y la suma igual al total del resumen. Para cierres con `detalleCompleto = false`: aviso de 51148 y solo «Solo el resumen» y, si hay lista, el detalle de días anteriores.
- Historial: columna «Detalle» (completo / días anteriores / no disponible) y «Dif. mensajeros».
- Conciliación: columna «Dif. mensajeros».
- Pestañas nuevas en Historial (solo administradores): **«Dinero por mensajero»** (HU-6 esc. 2), **«Diferencias por mensajero»** (HU-2 esc. 4) y buscador **«Trazabilidad de una orden»** (HU-6 esc. 1).
- Accesibilidad WCAG 2.1 AA: `label` explícito en cada campo, `aria-describedby` para errores, `role="status"` para el esperado y la diferencia, tablas con `caption` y `scope`, foco al primer error, colores con texto (nunca solo color).

---

## 9. Auditoría (RN-16)

| Evento | Acción | Datos |
|---|---|---|
| Recepción registrada | `RECEPCION_REGISTRO` | Ejecutor, real, fecha y hora, `RECEPCION_ID`, `DETALLE` con mensajero, órdenes, esperado y entregado |
| Recepción con diferencia | `RECEPCION_DIFERENCIA` | + autorizador, propia, `OBSERVACION`, monto de la diferencia en `DETALLE` |
| Cobro anulado | `MOVIMIENTO_ANULACION` (una por movimiento) | Ejecutor, autorizador, `MOTIVO`, `MOVIMIENTO_ID`, monto y medio; `CIERRE_NUEVO_ID` si fue rehaciendo |
| Rechazo por concurrencia o datos cambiados | `RECEPCION_RECHAZO` / `RECHAZO_CONCURRENCIA` / `RECHAZO_DATOS_CAMBIARON` | Ejecutor, `DETALLE` |
| Intento fallido, bloqueo | `INTENTO_FALLIDO`, `BLOQUEO` (sin cambios) | `DETALLE = 'Recepción'` o `'Anular cobro'` |
| Acceso denegado | `ACCESO_DENEGADO` (sin cambios) | Acción HTTP |

---

## 10. Plan de pruebas

### 10.1 Unitarias C# (`Tests/CierreCaja/TrazabilidadDineroTests.cs`)
- TU1 `ReglasRecepcion.ValidarMontos`: negativos, 3 decimales, transferencia > pendiente, modo I con suma ≠ pendiente.
- TU2 `ReglasRecepcion.Reparto`: la cascada reproduce la de la 029 (casos con efectivo exacto, mixto, todo transferencia, 1 orden).
- TU3 `ReglasRecepcion.FechaCobro`: celular válido, celular fuera de rango, sin celular, límites (igual a asignación y a hoy).
- TU4 `ReglasRecepcion.Diferencia`: 0, faltante de 1.00, sobrante; exige observación 10+ y autorización.
- TU5 `CodigoDeNumero` 51170-51189 y `TraductorErroresSql` (datos extra).
- TU6 Controlador: `fecha`/`hora`/`ejecutorId`/`claveHash` del cliente ignorados; 403 para Delivery, Cliente, interno sin permiso, inactivo; consultas de administrador con 403 a no administradores.

### 10.2 Estructurales (texto de la migración y volcados)
- TS1 Compuertas 51340-51342 y 51396-51397; repetibilidad (`IF OBJECT_ID`/`COL_LENGTH`/`sys.indexes`).
- TS2 Todo `THROW` del TRY de Guardar/Rehacer que deba auditarse está en el CATCH (la prueba existente sigue cumpliéndose con los nuevos).
- TS3 `fn_Cierre_Caja_Totales` conserva todas las columnas de la 033 con el mismo nombre.
- TS4 Los volcados de los objetos redefinidos se comparan con la 034 (mitigación R-R5 del ADR 012).
- TS5 Las líneas de `sp_Dashboard_Administrativo` de H11 (ADR 012) intactas (la 034 no lo toca).

### 10.3 Node (`Tests/CierreCaja/caja-recepcion.test.js` y ajustes)
- TJ1 Modal de «Recibir todas»: efectivo esperado = pendiente − transferencia; diferencia y su texto; botón «Continuar a autorización».
- TJ2 Fecha de cobro: editable solo sin celular; `min`/`max`.
- TJ3 Ticket con `DETALLE_COMPLETO`: suma de la lista = total del resumen; bloques; resumen por mensajero.
- TJ4 Aviso de cierre anterior (texto de 51148) y opciones ofrecidas.
- TJ5 Ajustar las pruebas que fijan las opciones de impresión y el texto de 51148.

### 10.4 Casos SQL (`034_trazabilidad_dinero_casos.sql`, LocalDB, up/down/up)
- TC1 HU-1 esc. 1: 10 órdenes, RD$ 10,000.00, transferencia 5,000.00 → recepción, 20 movimientos o menos (uno por orden y medio con monto > 0), Σ = 10,000.00, `REPARTO_AUTOMATICO = 1`, fecha y hora del servidor.
- TC2 Individual mixta (1,000 E + 500 T) → 2 movimientos sin marca.
- TC3 Caso A en la misma entrega → orden recibida sin movimiento; aparece con 0.00 en el cierre.
- TC4 `PAGO > TOTAL` → tratada como Caso A (H4).
- TC5 Diferencia sin observación/autorización → 51175/51141; con supervisor → guarda y audita; Stiven sin permiso de autorizar → 51130.
- TC6 Fecha de cobro: celular conservado aunque `ESTADO_FECHA` pase a la recepción; fuera de rango → 51174.
- TC7 Doble recepción de la misma asignación → 51173 (o 51172); recepción después de Quitar + reasignar → 51173.
- TC8 HU-4 esc. 1: 40 órdenes (34 con cobro, 6 pagadas) → detalle completo, totales = Σ detalle, punteros puestos.
- TC9 HU-4 esc. 6: recepción entre Generar y Guardar → 51133.
- TC10 HU-5 esc. 1: cierre 12/12, recepción tardía del 12/12, cierre 13/12 la toma; rehacer 12/12 no la toma; el 13/12 idéntico.
- TC11 HU-5 esc. 2: sin cierre posterior, el rehecho del 12/12 la toma.
- TC12 HU-5 esc. 4: anular sin reemplazo → pendientes; el siguiente cierre los toma; el anulado conserva su detalle.
- TC13 HU-7: anular cobro pendiente (con reemplazo según D-T3); en cierre → 51182; «anular y rehacer» atómico (fallo en cualquier punto → nada cambia).
- TC14 HU-8: cierres existentes idénticos antes y después del `up` (checksum de `CIERRE_CAJA` y `CIERRE_CAJA_FACTURA`); orden recibida antes del `up` entra por (L); después, por (T); ninguna en dos cierres.
- TC15 Triggers: UPDATE/DELETE de recepciones, órdenes (salvo `CIERRE_ID`), movimientos (salvo V → A) y detalle → 51188/51147.
- TC16 Retiros (#130): disponible = efectivo de movimientos pendientes (+ diferencias con D-T2 b) − retiros; un retiro mayor → 51151.
- TC17 `down` con recepciones → 51397; `down` limpio → base igual a la 033.

### 10.5 Concurrencia (dos conexiones reales, como `QA-HU3-concurrencia-anular`)
- TQ1 Guardar 13/12 y Rehacer 12/12 a la vez con una orden pendiente → la orden queda en un solo cierre.
- TQ2 Dos «Recibir todas» del mismo mensajero a la vez → una pasa, la otra 51178/51172.
- TQ3 Retiro y Guardar de una fecha pasada a la vez → el tope se respeta.

### 10.6 Métricas de la spec (consultas de solo lectura de QA)
- 0 órdenes (T) con `CIERRE_ID` de un cierre no VÁLIDO; 0 movimientos VÁLIDOS en dos cierres VÁLIDOS (por `CIERRE_CAJA_MOVIMIENTO` de cierres V).
- Totales de cada cierre con `DETALLE_COMPLETO = 1` = Σ de su detalle (cantidad, efectivo, transferencia).
- 100 % de órdenes Caso B recibidas desde `MIN(CAJA_RECEPCION.FECHA_HORA)` con Σ movimientos VÁLIDOS = `PENDIENTE`.
- 100 % de recepciones con `DIFERENCIA <> 0` con observación y autorizador.
- 0 órdenes RECIBIDAS de domicilio, sin fila en `CAJA_RECEPCION_ORDEN`, con `ESTADO_FECHA` posterior al día de la puesta en marcha.
- 0 movimientos de envíos nacionales (no existen por construcción: `TIPO='DELIVERY'`).

### 10.7 Integración manual (qa-engineer)
Recibir todas con y sin diferencia, individual, pagadas, anular cobro (suelto y rehaciendo), cierre con todos los bloques, reimpresión con detalle completo y de un cierre anterior, Historial, Conciliación, consultas de administrador, acceso de cada tipo de usuario, teclado y lector de pantalla en el modal nuevo.

---

## 11. Despliegue, riesgos y consecuencias

### 11.1 Orden
1. **B0:** `git fetch --all`; confirmar que `034_` está libre en las ramas remotas; `git pull --tags`.
2. PR a `development` con QA APROBADO y revisión sin bloqueantes. A `production` solo por PR desde `development`.
3. **Copia de seguridad completa** (gobernanza nivel 3).
4. Desplegar **después de guardar el cierre del día** (el sello cambia de fórmula: un cierre generado y no guardado recibiría 51133).
5. El CI aplica 033 (si aún no está) y 034 con `DbMigrator up` y publica la app.
6. Humo: una «Recibir todas» pequeña en staging, una con diferencia autorizada, un cierre con detalle completo, su reimpresión, Historial, Conciliación; comprobación de TC14 sobre producción (checksum de cierres antes y después).
7. Commit `feat(caja): …` → el CI sube la versión menor. Novedades solo para Internos con «Dónde:», README, pruebas de novedades sin fijar la versión.

### 11.2 Reversión
- Antes de registrar recepciones: `down` de la 034 y app anterior, sin pérdida.
- Con recepciones: la compuerta 51397 lo impide; decide el dueño tras exportar.

### 11.3 Riesgos

| # | Riesgo / consecuencia | Mitigación |
|---|---|---|
| R1 | [Seguro] P4 no existía: el comportamiento de los cierres cambia (las tardías pasan solas al siguiente cierre en vez de quedar fuera hasta rehacer) | D-T1; aviso nuevo en pantalla (§8.2); novedades |
| R2 | [Seguro] P11 quita la recepción a quien hoy la hace sin «Cierre de caja» (H6) | D-T5; asignar el permiso a quien corresponda antes de desplegar |
| R3 | [Seguro] «Quitar» puede quitar una orden RECIBIDA (H9). Los movimientos quedan (RN-3) y la orden ya no se puede volver a recibir (51173), pero la factura queda «PENDIENTE» con EF/TR en 0 | D-T6; issue aparte para proteger «Quitar» si el dueño lo pide |
| R4 | [Probable] Un cierre de fecha pasada guardado tarde puede reclamar pendientes que ya contaron para el disponible de los retiros de hoy; el efectivo esperado de hoy podría quedar negativo | `retirosSuperanEfectivo` del #130 lo avisa en pantalla y ticket; el dinero no se pierde, cambia de cierre |
| R5 | [Seguro] Cambian los contratos de Generar, Detalle, Historial, Conciliación y Rehacer (solo añaden campos); se retiran 5 acciones de Asignación | Los JS se cambian a la vez; las acciones viejas responden «Actualice la página» |
| R6 | [Probable] Pruebas que comparan volcados con la 031/033 fallan al regenerarlos | TS4 (comparar con la última migración que define cada objeto) |
| R7 | [Probable] El candado global `PENDIENTES` serializa cierres de fechas distintas | Operaciones cortas; 10 s de espera |
| R8 | [Seguro] Producción casi no usa «Entregada» desde el celular (ADR 005 Anexo O4): la fecha de cobro será, en general, la de asignación indicada por la caja | Es lo decidido en P5; mejora cuando los mensajeros usen el celular |
| R9 | [Probable] Sin D-T2 (b), un faltante de mensajero autorizado reaparece como faltante del cierre y pide otra autorización | D-T2 |
| R10 | [Seguro] Rangos 51170-51189 y compuertas 51340-51342/51396-51397 consumidos | — |
| Positivo | Cada peso recibido tiene mensajero, fecha de cobro, hora y receptor; el cierre se puede reimprimir y auditar completo; las tardías ya no quedan fuera; un movimiento no puede estar en dos cierres por construcción; los cierres antiguos no cambian | |
| Negativo | 5 tablas y 2 tipos tabla nuevos, 2 funciones y 8 SP nuevos, 12 objetos modificados; la recepción pasa a ser más estricta (permiso, fecha del servidor) | Pruebas TU, TS, TJ, TC, TQ |

---

## 12. Tareas

### backend-dev (incluye DevOps/CI)
- **B0** Rama y número de migración (§11.1 paso 1).
- **B1** `Tests/Referencias/*.pre034.sql` de los 13 objetos (§3.10).
- **B2** Migración 034 `up`: compuertas, tablas (§3.2-3.6), columnas (§3.5, §3.7, §3.9), tipos tabla, triggers, índices.
- **B3** `fn_Cierre_Caja_Ordenes`, `fn_Cierre_Caja_Movimientos`, ALTER de `fn_Cierre_Caja_Totales` y `fn_Cierre_Caja_Anteriores` (§2.6, §5.4, con la opción de D-T2).
- **B4** `sp_Caja_Recepcion_Consultar` y `_Registrar` (§5.1).
- **B5** `sp_Caja_Movimiento_Anular_Interno` y `_Anular` (§5.2, con la opción de D-T3).
- **B6** ALTER de Generar, Guardar, Rehacer (`@COBRO_OPERACION`), Anular, Detalle, Listar_Por_Rango, Conciliación, Insertar (51186), Auditoria_Registrar, Autorizacion_Verificar y Retiro_Insertar_Interno (§3.8, §5.3).
- **B7** SP de consulta: Listar, Detalle, Trazabilidad_Orden, Diferencias_Mensajero.
- **B8** Migración 034 `down` (§3.10).
- **B9** CapaEntidad (DTO de recepción, orden, movimiento), CapaDatos (`CD_Caja_Recepcion` con TVP, `TraductorErroresSql`), CapaNegocio (`ReglasRecepcion`, `CN_Caja_Recepcion`, Rehacer con cobro).
- **B10** `Cierre_CajaController` y `Cierre_CajaVista` (§7); `capacidades.recibir` para Asignación; acciones viejas de `Factura_AsignacionController` (§5.6).
- **B11** Volcados UTF-16 con BOM; registro de las pruebas C# nuevas en el `csc` del CI.
- **B12** Pruebas TU, TS (C#), TC y TQ; MSBuild Debug sin errores.
- **B13** Nota `Fixes/Dev - Trazabilidad del dinero backend.md` con desviaciones.

### frontend-dev
- **F1** Modal «Recibir dinero de {mensajero}» y recepción individual con fecha de cobro (§8.1), mobile-first y WCAG 2.1 AA.
- **F2** `Cierre_Caja_Autorizacion.js`: variantes `recepcion` y `anular-cobro` (sin romper las existentes).
- **F3** Lista «Recepciones de hoy», detalle y «Anular cobro» / «Anular cobro y rehacer el cierre» (`SLS_CierreCobroPendiente`).
- **F4** `Cierre_Caja.js`: bloques, resumen por mensajero, diferencias de mensajeros, aviso de pendientes, lista completa.
- **F5** `Cierre_Caja_Ticket.js` e `Cierre_Caja_Impresion.js`: `DETALLE_COMPLETO` y aviso de cierres anteriores.
- **F6** Historial (columnas y 3 pestañas de administrador) y Conciliación.
- **F7** Vistas `.cshtml` y `_ConfiguracionRutas.cshtml` (sin `@` en bloques de código); ocultar «Recibir»/«Recibir todas» sin permiso.
- **F8** Pruebas TJ; ajustar las que fijan textos de impresión y 51148.
- **F9** Novedades solo para Internos con «Dónde:» (recepción por mensajero, fecha de cobro, detalle completo del cierre, pendientes que pasan al siguiente cierre), clave de `NOVEDADES` en `Tutor.js`, `validar-nota.mjs` con 0 infracciones.
- **F10** `npx modern-web-guidance@latest search` (validación de formularios, tablas accesibles) antes de maquetar.

### qa-engineer
- **Q1** Pruebas TU, TS, TJ, TC, TQ, la lista §10.7 y las métricas §10.6 (con la comprobación de cierres antes/después de instalar).
- **Q2** README (versión, registro de cambios, número de pruebas) y documentación de `ReglasRecepcion`, `CN_Caja_Recepcion`, los SP nuevos y los contratos §7.
- **Q3** `<proy>/QA/QA - Trazabilidad del dinero.md`.
- **Q4** `npx modern-web-guidance@latest legacy-scan .` sobre los JS tocados.

---

## 13. Decisiones del arquitecto que no cambian reglas del dueño
- Unidad de cierre = orden recibida con un puntero (T4); candado `PENDIENTES` (T7); corte por existencia de registro (T11).
- La transferencia entregada es la informada; la diferencia es solo de efectivo (§2.4). La verificación una por una es del #136.
- La fecha del celular fuera de rango se trata como ausente (§2.5).
- Las 4 SP de recepción quedan sin cambios y sin llamadas (§5.6); `sp_Cierre_Caja_Insertar` lanza 51186.
- Consultas de trazabilidad y diferencias solo para administradores (texto de HU-2 y HU-6).

---

## 14. Preguntas abiertas para el dueño

| ID | Pregunta | Opciones | Recomendación |
|---|---|---|---|
| D-T1 | **P4 no está programado.** Hoy, una orden recibida después de guardar el cierre del día queda fuera de todo cierre (solo se avisa y hay que rehacer el cierre de ese día). ¿Adoptamos que pase sola al siguiente cierre? | (a) Sí: el cierre de un día toma todo lo recibido hasta ese día que no esté en otro cierre (lo que describe la spec en HU-5 y RN-11). (b) No: se mantiene el criterio actual y lo tardío solo entra rehaciendo el cierre de su día; HU-5 esc. 1 y RN-11 no aplican | **(a)**. Es lo que la spec ya da por hecho y lo que el #125 dejó para este issue |
| D-T2 | Cuando un mensajero entrega de menos (o de más) y se autoriza, ¿cómo cuenta esa diferencia en el cierre de caja? | (a) Como dice RN-15: el cierre espera todo lo cobrado; el faltante del mensajero vuelve a salir como faltante del cierre y pide otra autorización. (b) El cierre espera lo que realmente entró (cobrado − retiros ± diferencias de mensajeros ya autorizadas); el faltante del mensajero se ve en su línea y en el resumen por mensajero, sin repetirse | **(b)**. Evita autorizar dos veces el mismo dinero y deja la diferencia del cierre solo para la caja |
| D-T3 | La spec pide anular un cobro erróneo (HU-7) y, a la vez, que lo cobrado por una orden sea siempre su pendiente (RN-18). ¿Se puede anular un cobro sin registrar otro? | (a) Solo con reemplazo por el mismo total (sirve para corregir el medio o la fecha de cobro). (b) También sin reemplazo: la orden queda marcada «cobro anulado» y su recepción muestra la diferencia recalculada. (c) Sin reemplazo y deshaciendo la recepción de la orden (issue aparte) | **(a)** en esta versión. Mantiene la coherencia con la liquidación; (c) si el dueño necesita deshacer recepciones |
| D-T4 | En la recepción **individual** (una orden escaneada), ¿se puede registrar una diferencia física? | (a) No: lo cobrado es exactamente el pendiente (#116); si falta dinero se usa «Recibir todas». (b) Sí: se añade «Efectivo entregado» también en el modal individual | **(a)**. El modal individual ya obliga a cuadrar; la diferencia es propia de la entrega del mensajero |
| D-T5 | Con P11, recibir dinero exige «Cierre de caja». Hoy **cualquier usuario con sesión** puede recibir en Asignación. ¿Confirmamos el cambio? | (a) Sí; el dueño asigna «Cierre de caja» a quien deba recibir antes del despliegue. (b) Crear un permiso aparte «Recibir dinero» | **(a)**. Es lo decidido en P11 y no añade permisos |
| D-T6 | «Quitar» hoy también quita órdenes ya RECIBIDAS. P8 dice no tocarlo. Con trazabilidad, esa orden no se podrá volver a recibir (su cobro ya está registrado). ¿Está bien? | (a) Sí, y se abre un issue aparte para que «Quitar» no permita quitar órdenes recibidas. (b) Sí, sin issue. (c) Permitir recibirla de nuevo (habría dos cobros de la misma factura) | **(a)** |

---


### 14.1 Decisiones del dueño (12/12/2026)

El dueño aprobó el ADR con las recomendaciones:
- **D-T1 (a):** las órdenes recibidas después de guardar el cierre pasan solas al siguiente cierre (pendientes de cerrar, §2.6).
- **D-T2 (b):** el cierre espera lo que realmente entró (cobrado − retiros ± diferencias de mensajeros ya autorizadas); el faltante del mensajero se ve en su línea y en el resumen por mensajero, sin volver a pedir autorización.
- **D-T3 (a):** un cobro solo se anula con reemplazo por el mismo total (corrige medio o fecha de cobro).
- **D-T4 (a):** en la recepción individual no se registra diferencia física; lo cobrado es exactamente el pendiente.
- **D-T5 (a):** recibir dinero exige el permiso «Cierre de caja»; el dueño lo asigna a quien reciba antes del despliegue.
- **D-T6 (a):** se acepta que una orden recibida y quitada no pueda volver a recibirse; se abre un issue aparte para que «Quitar» no permita quitar órdenes recibidas.

## 15. Registro
- **12/12/2026:** el arquitecto deja el ADR en PROPUESTO. Leyó la spec aprobada (P1-P15), los ADR 011 y 012 (con §15 y Anexo A), las notas de #125 y el código del worktree `SLS-wt-124` (rama `feat/124-trazabilidad-dinero`, igual a `development` v2.13.0, migraciones hasta la 033). Sin terminal: el número 034 queda [Probable] hasta B0 en las ramas remotas. No modificó el repositorio.
- **12/12/2026:** el dueño aprueba el ADR con las recomendaciones de D-T1 a D-T6 (§14.1).
