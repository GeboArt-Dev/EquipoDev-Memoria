---
tipo: adr
proyecto: Smart Logic Solutions
feature: rediseno-cierre-de-caja
estado: APROBADO
fecha: 2026-12-13
aprobado: 2026-12-13
issue: 136
relacionados: ["#122", "#124", "#130", "#136", "#162"]
tags: [Smart Logic Solutions, adr]
---

# ADR 015 - Rediseño Cierre de caja

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[Spec - Rediseño Cierre de caja]] (APROBADA 13/12/2026, rev. 3) · UX: [[UX - Rediseño Cierre de caja]] (rev. 2, Alternativa B) · Base: [[ADR 011 - Modificar cierre de caja con autorizacion]] (#122), [[ADR 012 - Retiro parcial de efectivo]] (#130), [[ADR 013 - Trazabilidad del dinero]] (#124), [[Dev - Conteo ciego backend]] y [[Review - Conteo ciego]] (#136, migración 035), [[ADR 014 - Rediseno mensajes de coordinacion v3]] (cola «Pagos por confirmar»).

> **Estado: APROBADO 13/12/2026** por el dueño, con las recomendaciones P1, P3 y P5 y tres precisiones (§12): (1) una transferencia confirmada en «Pagos por confirmar» antes de que el mensajero llegue a SLS llega confirmada a la recepción y no se vuelve a confirmar; (2) leyenda de ③ aprobada e indicador por fila con texto e icono; (3) sin centavos en el efectivo.
>
> **En una línea.** Página única de seis secciones con resumen fijo; el efectivo se cuenta solo por denominación y el desglose se guarda inmutable con cada versión del conteo; las transferencias salen del servidor (nunca del navegador) antes de confirmar, con una lista «Verificar con el banco» que solo trae transferencias. En una segunda entrega, la transferencia nace en la entrega (mensajero o bot), se confirma en «Pagos por confirmar» o en la recepción, y la recepción exige en efectivo solo el resto. Migraciones **041** (entrega 1) y **043** (entrega 2).

## Registro
- 13/12/2026 rev. 1: PROPUESTO.
- 13/12/2026 rev. 2: **APROBADO** con P1, P3 y P5 recomendadas; leyenda de ③ aprobada; indicador por fila (§2.3, §6.1); confirmación previa en la cola sin paso extra en la recepción (§2.5, §5.6); centavos fuera (§2.2, §10); P2 y P4 cerradas.

---

## 0. Paso 0 y verificación del código

### 0.1 Memoria
- [Seguro] `Aprendizajes/Hipotesis-Validadas.md` solo contiene **HV-FE-001** (primitivas nativas antes que JS de terceros). Se aplica en §2.9: Bootstrap 5 + jQuery ya cargados, sin dependencias nuevas. Ningún patrón invalidado coincide.
- [Seguro] Regla del proyecto: no se editan migraciones aplicadas. 031-038 se redefinen solo con `CREATE OR ALTER` en migraciones nuevas, con referencia `Tests/Referencias/<objeto>.pre041.sql` / `.pre042.sql` para el `down`.
- [Seguro] La **039** ya está tomada (`039_texto_confirmacion_v3`, v2.16.1, rama de #162); en el árbol local de `development` solo llegan hasta la 038 porque no se ha hecho `git pull`. **Siguiente libre: 041** (entrega 1) y **042** (entrega 2). Renumeración (13/12/2026): la 040 ya está en producción (`040_sin_coordinar_vista`, #165, PR #179), por eso la entrega 1 es la 041 y la entrega 2 la 042. Tarea **B0**: `git pull --tags` y comprobar en `mssql_database/migrations` de `development` y de las ramas remotas abiertas antes de crear cada archivo.

### 0.2 Hechos verificados (rutas relativas al repositorio)

| # | Hecho | Evidencia |
|---|---|---|
| H1 | [Seguro] La regla única de «ciego» es `fn_Cierre_Caja_Conteo_Revelado(@DIA)` (conteo confirmado, cierre VÁLIDO o cierre anterior a la 035) | `mssql_database/migrations/035_conteo_ciego.up.sql:188-196` |
| H2 | [Seguro] `sp_Cierre_Caja_Generar_Ciego` devuelve solo cantidades, anteriores por fecha, anulado sin reemplazo, retiros VÁLIDOS y por mensajero (órdenes, recepciones). Ningún monto calculado | `035…up.sql:464-501`; `Controllers/Cierre_CajaVista.cs:139-173` |
| H3 | [Seguro] `sp_Cierre_Caja_Conteo_Confirmar/_Corregir` reciben `@EFECTIVO` y `@TRANSFERENCIA` escritos por la caja; la diferencia inicial es `E + T − TOTAL_ESPERADO`; el conteo vive en `CIERRE_CAJA_CONTEO` (uno por fecha) y `CIERRE_CAJA_CONTEO_CAMBIO` (CHECK: los montos deben diferir) | `035…up.sql:37-73, 274-406` |
| H4 | [Seguro] `sp_Cierre_Caja_Conteo_Aplicar_Interno` es el único punto que crea conteo o corrección desde Guardar/Rehacer/Corregir, bajo el candado `CIERRE_CAJA|fecha` (51195 si no) | `035…up.sql:200-271` |
| H5 | [Seguro] El cierre conserva `CONTEO_ID` y `CONTEO_CAMBIO_HASTA`; `sp_Cierre_Caja_Conteo_Detalle` filtra las correcciones `<= CONTEO_CAMBIO_HASTA` | `035…up.sql:112-120, 438-461` |
| H6 | [Seguro] La transferencia del cierre = Σ `CAJA_MOVIMIENTO` medio `'T'` VÁLIDOS de `fn_Cierre_Caja_Ordenes(D)` + `FACTURA_DELIVERY.TRANSFERENCIA` de las órdenes sin trazabilidad (L) | `034…up.sql:352-430, 483-573` |
| H7 | [Seguro] «Recibir todas» (modo M) toma la **transferencia informada** que escribe el receptor y reparte en cascada (efectivo primero, de la más antigua a la más nueva). Modo I: el receptor indica efectivo y transferencia de la orden y deben sumar el pendiente | `034…up.sql:999-1134` (`sp_Caja_Recepcion_Validar_Interno`); `CapaNegocio/ReglasRecepcion.cs:76-110` |
| H8 | [Seguro] Desde la 035 «Recibir todas» es ciega: sin pendiente; `efectivoEntregado` obligatorio; intentos con diferencia en `CAJA_RECEPCION_INTENTO` | `035…up.sql:566-768`; `Cierre_CajaController.cs:217-247` |
| H9 | [Seguro] La confirmación de pagos (#162) vive en `SLS_WA_PAGO_CONFIRMACION` (PK `CODIGO_ID` de la factura, sin monto) y **exige un comprobante GUARDADO** (51221). La cola solo lista órdenes `ASIGNADA` con comprobante | `038…up.sql:138-150, 213-273` |
| H10 | [Seguro] La forma elegida en el bot es `SLS_WA_PAGO_PREGUNTA.FORMA_ELEGIDA` (`EFECTIVO`/`TRANSFERENCIA`); «Mis entregas» ya recibe `CODIGO_ID`, `PAGO_ESTADO`, `PAGO_FORMA` | `025…up.sql:63-79`; `038…up.sql:607-652` |
| H11 | [Seguro] Permiso de confirmar: `PermisosPanelBot.Puede(PagoConfirmar)` = interno y (administrador o `FACTURA_DELIVERY_ASIGNAR`). Ver comprobante: acción `Traza` = `FACTURA_DELIVERY_CONSULTAR` | `CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs:50-93`; `WhatsAppBotController.cs:228-236, 459-471` |
| H12 | [Seguro] El aviso al mensajero tras confirmar es por hub (`NotificadorMensajero().PagoEstado`); el chip de «Mis entregas» admite `PENDIENTE`, `POR_CONFIRMAR`, `CONFIRMADO` | `WhatsAppBotController.cs:465-469`; `Js/Mensajero/Mensajero_Pago.js:13-20` |
| H13 | [Seguro] Torre de control: `EFECTIVO_HOY`, `TRANSFERENCIA_HOY` y `RECIBIDO_AYER` ya van en NULL a ciegas; **`ENVIOS_HOY` y `MENSAJEROS_HOY` no** («Ganancia SLS hoy» = `ENVIOS_HOY − MENSAJEROS_HOY` en el JS) | `035…up.sql:1585-1632`; `Js/Dashboard/Dashboard.js:48-71` |
| H14 | [Seguro] `ReglaNegocioException.CodigoDeNumero` solo traduce 51100-51199, y ese rango está prácticamente lleno (libres sueltos: 51128-51129, 51194, 51196-51198). **51400-51449 no se usa** en ningún `.sql`, `.cs` ni `.js`; compuertas libres: 51345-51348 | `CapaEntidad/ReglaNegocioException.cs:33-114`; grep sin coincidencias |
| H15 | [Seguro] El evento del bot `SLS_WA_EVENTO` no tiene CHECK de tipo; ocupados E50-E55 (E56 retirado por el ADR 014) | grep en migraciones y `MaquinaBot.cs:1093` |
| H16 | [Seguro] Pruebas que hoy exigen que Generar a ciegas no traiga claves ni montos de transferencia: CAP35-1/2; la recepción ciega con transferencia informada: CAP35-10..17; Torre: CAP35-23b/25b | `Tests/CierreCaja/Integracion/ConteoCiegoCapasIntegracion.cs:136-272` |

---

## 1. Contexto

### 1.1 Historias cubiertas

| HU | Prioridad | Entrega | Dónde |
|---|---|---|---|
| HU-1 Carga automática y sin ceros | Must | 1 (el contador de «Transferencia por confirmar» de ① en la 2) | §6.1 |
| HU-2 Secciones numeradas y resumen fijo | Must | 1 | §6.1 |
| HU-3 Contador por denominación | Must | 1 | §2.2, §5.2, §6.1 |
| HU-4 Guardar el desglose | Must | 1 | §2.2, §4.1 |
| HU-5 Transferencias precargadas en solo lectura | Must | 1 (confirmadas por construcción desde la 2) | §2.3, §5.1 |
| HU-6 Efectivo a ciegas | Must | 1 | §2.4, §7 |
| HU-7 Resultado, retiros y guardado | Must | 1 | §6.1 |
| HU-8 Ver / Rehacer / Anular | Must | 1 | §5.4 |
| HU-9 Comprobante opcional | Could | 2 | §2.6, §5.7 |
| HU-10 Accesibilidad | Should | 1 y 2 | §6 |
| HU-11 Novedades | Must | 1 y 2 | §9 |
| HU-12 Cambio a transferencia en la entrega | Must | 2 | §2.5, §4.2, §5.5-5.6 |
| HU-13 Torre de control a ciegas | Must | 1 | §4.1, §5.8 |
| Añadido del dueño: «Verificar con el banco» en ③ | Must | 1 (estados completos en la 2) | §2.7, §5.3 |
| Añadido del dueño: indicador de confirmación por fila | Must | 1 y 2 | §2.3, §6.1 |

### 1.2 Problema
El cierre muestra ceros de marcador, no ordena los pasos y obliga a escribir a mano transferencias que nadie cuenta físicamente. La recepción toma la transferencia que **dice** el mensajero sin que nadie la haya validado, así que el efectivo exigido depende de un dato de juez y parte.

---

## 2. Decisión

### 2.1 Resumen

| # | Decisión | Por qué |
|---|---|---|
| D1 | Pantalla de **seis secciones** con resumen fijo (Alt. B). Se reutilizan los endpoints existentes; «Generar» pasa a «Actualizar» y la carga es automática | RN-1..RN-3 |
| D2 | **Desglose por denominación obligatorio** para todo conteo, corrección, guardado y rehecho. El servidor calcula `efectivo = Σ valor × cantidad` y rechaza un efectivo distinto. Tabla nueva inmutable por **versión** del conteo | RN-5, RN-6 |
| D3 | **Transferencias del servidor**: Generar (ciego y revelado) trae el total y la lista de transferencias del cierre; Confirmar/Corregir/Guardar/Rehacer **ignoran** cualquier transferencia enviada y usan la calculada | RN-7, RN-10 |
| D4 | La diferencia del primer conteo queda en la práctica como la del efectivo (`E_contado + T_servidor − TOTAL_ESPERADO`); la regla v2 del supervisor no cambia | HU-6 |
| D5 | **Entidad nueva `CAJA_TRANSFERENCIA`** (entrega 2): una transferencia por asignación, con estados *Por confirmar / Confirmada / No recibida / Confirmación anulada*, monto registrado al informar, quién y cuándo en cada paso | RN-13..RN-17, HU-12 |
| D6 | **Recepción por orden, sin cascada** (entrega 2): transferencia de cada orden = su transferencia **confirmada** (dondequiera que se haya confirmado: cola, recepción o «Verificar con el banco»); efectivo exigido = pendiente − confirmada. Las órdenes con transferencia por confirmar **no entran**. El receptor no escribe transferencias | RN-15, RN-16, precisión 1 del dueño |
| D7 | Confirmación unificada: la cola «Pagos por confirmar» y la recepción llaman al mismo SP; comprobante opcional; se sigue escribiendo `SLS_WA_PAGO_CONFIRMACION` y el evento E53 para no romper el bot ni el hub | RN-11, RN-13, H9 |
| D8 | **Confirmación anulada con el cierre guardado**: solo dentro de `Rehacer` (operación `transferencia.ANULAR`, autorización de administrador). El cobro T pasa a E y la recepción registra la diferencia a nombre del mensajero | RN-17 |
| D9 | **Torre de control**: `ENVIOS_HOY` y `MENSAJEROS_HOY` también en NULL a ciegas | RN-18 |
| D10 | **«Verificar con el banco»**: endpoint de solo lectura con las transferencias de la fecha para cotejar con el estado de cuenta; nunca efectivo, pendiente ni total de factura | Añadido del dueño |
| D11 | Rango de errores nuevo **51400-51449** con su traducción en `CodigoDeNumero` | H14 |
| D12 | **Indicador de confirmación por fila** en ③ y en «Verificar con el banco»: chip con icono **y texto** (nunca solo color) a partir de un único campo `estadoConfirmacion` del servidor | Precisión 2 del dueño |

### 2.2 Desglose (D2)

- Denominaciones válidas: billetes 2000, 1000, 500, 200, 100, 50; monedas 25, 10, 5, 1. **Sin fila de centavos** (decisión del dueño; HU-3 sin cambios). Cantidad entera 0-99,999 (valor por defecto de la spec; el límite vive en una constante C# y en el CHECK, cambiable con una migración).
- **Supuesto** (no es un caso esperado): el efectivo se maneja en pesos enteros. Si algún pendiente tuviera centavos, la diferencia saldría en el conteo como cualquier otra y seguiría la regla vigente del primer conteo con diferencia; no se diseña nada específico.
- **Versión**: 0 = primer conteo; `n` = `CAMBIO_ID` de la corrección. Cada versión creada desde la 041 guarda **las 10 filas** (también las de cantidad 0): así «tiene desglose» = existen filas, y el efectivo 0 queda distinguido de «sin desglose».
- Una corrección solo de transferencia (el servidor recalculó T al guardar) copia el desglose de la versión anterior.
- **Mismo total con otras denominaciones no crea corrección** (P3 aprobada por el dueño; el CHECK de la 035 exige montos distintos). El desglose vigente sigue siendo el anterior.
- Cierre: su desglose es el de la versión `CONTEO_CAMBIO_HASTA` (o 0). No se añade columna a `CIERRE_CAJA`. El cierre anulado conserva el suyo por construcción (HU-4 «Rehacer»).
- Conteos y cierres anteriores a la 041: sin filas → «Desglose no disponible: cierre anterior al conteo por denominación».

### 2.3 Transferencias en ③ (D3, D12)

- **Total de ③** = `fn_Cierre_Caja_Totales(D).TRANSFERENCIA` (H6). Lista = un elemento por movimiento T VÁLIDO de `fn_Cierre_Caja_Movimientos(D)` más las órdenes (L) con transferencia. Σ lista = total por construcción (métrica de la spec).
- **Estado de confirmación por fila** (`estadoConfirmacion`, calculado solo por el servidor):

| Valor | Texto del chip | Icono | Clases | Dónde aparece |
|---|---|---|---|---|
| `CONFIRMADA` | «Confirmada» | `fa-circle-check` | `bg-success-subtle text-success-emphasis` | ③ y «Verificar con el banco» |
| `POR_CONFIRMAR` | «Por confirmar» | `fa-hourglass-half` | `bg-warning-subtle text-warning-emphasis` | «Verificar con el banco» (en ③ no puede aparecer: no suma, RN-16) |
| `ANTERIOR_AL_CAMBIO` | «Registrada antes del cambio» | `fa-clock-rotate-left` | `bg-secondary-subtle text-secondary-emphasis` | ③ y «Verificar con el banco» |
| `NO_RECIBIDA` | «No recibida» | `fa-circle-xmark` | `bg-danger-subtle text-danger-emphasis` | «Verificar con el banco» (entrega 2) |
| `ANULADA` | «Confirmación anulada» | `fa-ban` | `bg-danger-subtle text-danger-emphasis` | «Verificar con el banco» (entrega 2) |

  El chip lleva siempre texto visible; el icono va con `aria-hidden="true"`. Encima de la lista, un resumen «7 confirmadas · 2 registradas antes del cambio» para que se vea de un vistazo si hay algo sin confirmar.
- **Entrega 1**: los movimientos T son los que registró la recepción (dato del mensajero). Es `CONFIRMADA` si la factura tiene `SLS_WA_PAGO_CONFIRMACION`; si no, `ANTERIOR_AL_CAMBIO`.
- **Entrega 2**: todo movimiento T nuevo nace de una `CAJA_TRANSFERENCIA` confirmada (RN-8 por construcción). Los movimientos T anteriores a la 043 sin confirmación siguen como `ANTERIOR_AL_CAMBIO` y **suman** (P1 aprobada por el dueño; se recomienda desplegar la entrega 2 tras guardar el cierre del día).
- Pagos mixtos (RN-9): con la recepción por orden (D6) el movimiento T de una orden es exactamente su parte confirmada; el resto es E y queda oculto hasta confirmar.

### 2.4 Qué nunca viaja antes de confirmar el conteo
Ver §7. Lo nuevo que sí viaja a ciegas: total y lista de transferencias (por orden: número, cliente, mensajero, hora, monto **de la transferencia**, estado de confirmación, quién confirmó, comprobante) y contadores de transferencias por confirmar. Nunca `TOTAL`, `PAGO` ni `PENDIENTE` de una orden, porque en una orden mixta `pendiente − transferencia` es su efectivo.

### 2.5 Transferencia desde la entrega (D5, D6; entrega 2)

```mermaid
stateDiagram-v2
    [*] --> P: Mensajero informa en «Mis entregas»\n(o el bot tiene comprobante y nadie informó)
    P --> C: Confirmar (cola, recepción o Verificar con el banco)\nadministrador o interno con asignar delivery
    P --> N: «No recibida» + motivo (10-500)
    C --> A: Anular confirmación + motivo\nsolo administrador (con cierre guardado: dentro de Rehacer)
    N --> [*]: Se exige en efectivo en la siguiente recepción
    A --> [*]: Pasa a efectivo exigido al mensajero
```

- **Origen**: `M` = el mensajero en «Mis entregas» (todo o parte: monto > 0 y ≤ pendiente); `B` = el bot (forma Transferencia con comprobante GUARDADO) cuando el mensajero no informó: la fila se crea al confirmar o al marcar «No recibida», con monto = pendiente (RN-14).
- **Confirmada antes de llegar a SLS** (precisión 1 del dueño): si un interno con permiso ya la confirmó en «Pagos por confirmar» mientras el mensajero estaba en ruta, la orden llega a la recepción con su transferencia **confirmada y precargada**, se descuenta del efectivo exigido y **no aparece** en «Transferencias por confirmar» ni pide ninguna acción. La recepción no distingue dónde se confirmó: solo lee `ESTADO = 'C'` (regla R-REC-1 de §5.6). Confirmar de nuevo una ya confirmada devuelve `TRANSFERENCIA_YA_CONFIRMADA` sin cambiar nada (idempotente para la pantalla).
- Una sola transferencia activa (`P` o `C`) por asignación (índice único filtrado). Tras `N` o `A` el mensajero puede volver a informar solo si la orden sigue en la calle.
- **Pendiente unificado** = filas `P` + órdenes del bot con comprobante GUARDADO, sin confirmación ni fila. Lo usan la cola, la recepción, ① y «Verificar con el banco» (una sola función).
- **Historial**: en órdenes del bot se escriben eventos `SLS_WA_EVENTO` **E57** (informada, con la forma elegida en el bot), **E58** (no recibida) y **E59** (confirmación anulada); la confirmación conserva **E53**. En todas las órdenes la traza queda en `CAJA_TRANSFERENCIA` y en `Caja_Trazabilidad_Orden`.
- Devolución o «Quitar» con una fila `P`: la fila queda huérfana y deja de listarse (la cola cruza con la asignación viva). Ver riesgo R5.

### 2.6 Comprobante (HU-9)
Lo envía solo el cliente por el bot (sin cambios en el bot). Nueva acción `AccionPanelBot.ComprobanteVer` = **cualquier interno** (hoy exige `FACTURA_DELIVERY_CONSULTAR`); el endpoint `WhatsAppBot/Comprobante` pasa a usarla. Mensajero, cliente (empresa) o sin sesión: 403 (sin cambios en la validación de ruta, hash e integridad).

### 2.7 «Verificar con el banco» (D10, añadido del dueño)
Botón en ③ que abre la lista de lo que hay que cotejar con el estado de cuenta de la fecha. Grupos: **Suman en este cierre**, **Por confirmar** (entrega 2), **No recibidas** y **Confirmación anulada** (entrega 2). Columnas: orden, cliente, mensajero, monto de la transferencia, hora, **chip de estado de confirmación** (§2.3), quién y cuándo confirmó, referencia escrita en la recepción y enlace al comprobante si existe. Totales solo de transferencias. Filtro por estado. Desde la entrega 2, en esa misma lista: «Confirmar» / «No recibida» para quien tenga permiso y «Anular confirmación» para administradores (si la orden está en un cierre VÁLIDO lleva a «Rehacer»). Imprimir la lista: plantilla del navegador, sin dependencias; el chip se imprime como texto.

### 2.8 Leyenda de ③ (aprobada por el dueño)
**«Solo suman transferencias confirmadas. Verifíquelas con el banco.»**, junto al botón «Verificar con el banco», en las dos entregas. El campo tiene `aria-describedby` a la leyenda. En la entrega 1 la exactitud la da el chip por fila: lo que no esté confirmado se ve como «Registrada antes del cambio».

### 2.9 Decisión de stack visual y UI
- **Componentes:** Bootstrap 5.3 + jQuery + SweetAlert + DataTables ya cargados (`card`, `list-group`, `collapse`, `offcanvas-bottom`, `position-sticky`, `table-sm`, `badge`, `input-group`, `placeholder-glow`). No se añade librería (HV-FE-001); el proyecto tiene su sistema visual y el UX lo respeta.
- **Iconos:** Font Awesome ya cargado (`fa-calendar-alt`, `fa-rotate`, `fa-coins`, `fa-building-columns`, `fa-clipboard-check`, `fa-lock`, `fa-scale-balanced`, `fa-money-bill-transfer`, `fa-magnifying-glass-dollar`, `fa-user-shield`, `fa-save`, `fa-circle-check`, `fa-hourglass-half`, `fa-clock-rotate-left`, `fa-circle-xmark`, `fa-ban`), con `aria-hidden="true"` y texto visible.
- **Gráficos:** ninguno (pantalla operativa; la comparativa es una tabla de 3 filas).
- **Layout:** sin shell nuevo; dentro de la vista parcial existente. ≥ 992 px: `col-lg-8` secciones + `col-lg-4` resumen fijo; 576-991: una columna con resumen arriba de ②; < 576: barra inferior fija de 64 px + `offcanvas-bottom`. Modo claro/oscuro: el del layout actual (sin cambios).
- **Dependencias autorizadas:** **ninguna nueva**. `frontend-dev` no instala paquetes; consulta `npx modern-web-guidance@latest search "number input"` y `"data table accessibility"` antes de maquetar; `qa-engineer` corre `legacy-scan` sobre los JS tocados.

---

## 3. Alternativas descartadas

| Alternativa | Motivo |
|---|---|
| A. Contador como calculadora sin persistir (UX §12, opción solo frontend) | El dueño exige desglose en ticket y auditoría (RN-6) y que el servidor rechace un efectivo distinto de la suma (HU-3). Sin persistencia no hay ninguna de las dos |
| B. Columnas de denominación en `CIERRE_CAJA_CONTEO` y `_CAMBIO` | 20 columnas por tabla, `ALTER` de tablas con trigger de inmutabilidad (el trigger bloquea los `UPDATE`) y lista de billetes fija en el esquema. Una tabla hija por versión es más simple y no toca filas existentes |
| C. Guardar el desglose en el cierre en vez de en el conteo | El desglose nace al confirmar (antes del cierre) y cambia con cada corrección; el cierre ya apunta a la versión del conteo (H5) |
| D. Recepción «B» de la spec: corregir el medio en la recepción sin confirmación | Won't del dueño: vuelve a poner al receptor como juez y parte |
| E. Mantener la cascada de la 029 en «Recibir todas» con la transferencia confirmada total | Con pagos mixtos la cascada repartiría la transferencia en órdenes que no la tienen; la lista de ③ no coincidiría con lo confirmado por orden (RN-9, métrica 100 %) |
| F. Ampliar `SLS_WA_PAGO_CONFIRMACION` con monto y estados | Es del bot, por factura y sin historia de estados; la transferencia es por asignación (una orden devuelta y reasignada es otro cobro) y necesita No recibida/Anulada con motivo. Se conserva y se sigue escribiendo por compatibilidad |
| G. Crear la `CAJA_TRANSFERENCIA` del bot al guardar el comprobante (en `sp_SLS_WA_Comprobante_Resultado`) | Toca el procesamiento de medios del bot (022/038) y sus pruebas; una función de «pendiente unificado» logra lo mismo sin cambiar el bot |
| H. Anular la confirmación de una orden ya cerrada como operación suelta y avisar para rehacer | Dejaría cierres VÁLIDOS con transferencias anuladas (métrica «0 cierres … sin haberse rehecho»). Dentro de `Rehacer` la invariante es estructural, igual que `@COBRO_OPERACION` del ADR 013 |
| I. Usar números libres sueltos del rango 51100-51199 | Quedan 6 sueltos y hacen falta ~20; un bloque nuevo y contiguo es más claro (H14) |
| J. Pedir en la recepción una segunda confirmación de lo ya confirmado en la cola | Duplica trabajo sin control nuevo: el confirmador ya es quien tiene permiso; el dueño lo descartó (precisión 1) |
| K. Distinguir el estado de confirmación solo por color de la fila | No cumple WCAG 1.4.1 ni la precisión 2 del dueño; se usa chip con icono y texto |

---

## 4. Modelo de datos y migraciones

Ambas en batches con `GO`, encabezado `SET` de la 035, repetibles (`IF OBJECT_ID … IS NULL`, `IF COL_LENGTH …`, `CREATE OR ALTER`), **sin modificar datos existentes**, con casos `mssql_database/tests/04N_…_casos.sql`, volcados en `Store Procedure/` y `Tables/` y referencias `.pre04N.sql` para el `down`.

### 4.1 Migración 041 `041_cierre_caja_rediseno` (entrega 1)

**Compuertas.** Up **51345**: faltan objetos de la 035 (`CIERRE_CAJA_CONTEO`, `fn_Cierre_Caja_Conteo_Revelado`, `sp_Cierre_Caja_Conteo_Aplicar_Interno`) o de la 038 (`SLS_WA_PAGO_CONFIRMACION`). Down **51347**: ya hay filas en `CIERRE_CAJA_CONTEO_DESGLOSE` (el down no destruye datos).

**Tabla nueva `CIERRE_CAJA_CONTEO_DESGLOSE`** (solo inserción)

| Columna | Tipo | Regla |
|---|---|---|
| `CONTEO_ID` | `int NOT NULL` | FK a `CIERRE_CAJA_CONTEO` |
| `VERSION` | `int NOT NULL` | 0 = primer conteo; si no, `CAMBIO_ID` de `CIERRE_CAJA_CONTEO_CAMBIO` (lo garantiza el SP; FK no posible por el 0) |
| `DENOMINACION` | `int NOT NULL` | CHECK `IN (2000,1000,500,200,100,50,25,10,5,1)` |
| `CANTIDAD` | `int NOT NULL` | CHECK `BETWEEN 0 AND 99999` |
| `SUBTOTAL` | calculada persistida | `DENOMINACION * CANTIDAD` (`decimal(18,2)`) |

PK `(CONTEO_ID, VERSION, DENOMINACION)`. Trigger `INSTEAD OF UPDATE, DELETE` → **51188** («El conteo y sus correcciones no se borran ni se modifican.», texto de la 035).

**Tipo tabla nuevo** `dbo.TT_CAJA_DENOMINACION (DENOMINACION int PK, CANTIDAD int NOT NULL)`.

**Programación**

| Objeto | Cambio |
|---|---|
| `sp_Cierre_Caja_Desglose_Guardar_Interno` | **Nuevo**, interno: exige transacción y candado de la fecha (51195). Valida denominaciones (51401), completa las ausentes con 0, comprueba Σ = efectivo de la versión (51402) e inserta las 10 filas |
| `sp_Cierre_Caja_Conteo_Aplicar_Interno` | ALTER: recibe `@DENOMINACIONES`; tras crear conteo o corrección llama a `_Desglose_Guardar_Interno` con la versión creada. Si solo cambió la transferencia copia la versión anterior. Si no hay corrección (mismo efectivo y transferencia), no escribe |
| `sp_Cierre_Caja_Conteo_Confirmar` / `_Corregir` | ALTER: `@DENOMINACIONES` obligatorio (vacío → 51400); `@EFECTIVO` opcional (si llega y ≠ Σ → 51402); **`@TRANSFERENCIA` se conserva en la firma y se ignora**: T = `fn_Cierre_Caja_Totales(@DIA).TRANSFERENCIA` |
| `sp_Cierre_Caja_Guardar` / `_Rehacer` | ALTER: `@DENOMINACIONES` opcional. Si `@FISICO_EFECTIVO` = efectivo vigente y no llega desglose, se reutiliza el vigente; si difiere y no llega → 51400. `@FISICO_TRANSFERENCIA` se ignora: se usa la del servidor |
| `sp_Cierre_Caja_Conteo_Estado` / `_Detalle` | ALTER: un result set más con el desglose de todas las versiones visibles (`VERSION, DENOMINACION, CANTIDAD, SUBTOTAL`) |
| `sp_Cierre_Caja_Transferencias` | **Nuevo**, solo lectura (§5.1): lista de ③ con `ESTADO_CONFIRMACION` |
| `sp_Cierre_Caja_Generar_Ciego` | ALTER: RS nuevo «transferencias» (total y cantidad) — mismo cálculo que `fn_Cierre_Caja_Totales.TRANSFERENCIA` |
| `sp_Cierre_Caja_Transferencias_Verificar` | **Nuevo**, solo lectura (§5.3) |
| `sp_Dashboard_Administrativo` | ALTER (texto base 035): `ENVIOS_HOY` y `MENSAJEROS_HOY` en NULL si `fn_Cierre_Caja_Conteo_Revelado(@HOY) = 0` |
| `CK_CIERRE_CAJA_AUDITORIA_ACCION` | Sin cambios en la 041 (el desglose va en el `DETALLE` de `CONTEO_CONFIRMADO`/`CONTEO_CORRECCION`, resumido a 200 caracteres) |

**Down 041**: restaura los textos `.pre041.sql` (de la 035), borra los SP nuevos, el tipo y la tabla (solo vacía).

### 4.2 Migración 043 `043_transferencia_en_entrega` (entrega 2)

**Compuertas.** Up **51346**: falta la 041 o `CK_CIERRE_CAJA_AUDITORIA_ACCION` no está como la dejó la 035. Down **51348**: ya hay filas en `CAJA_TRANSFERENCIA` o auditoría con las acciones nuevas.

**Tabla nueva `CAJA_TRANSFERENCIA`**

| Columna | Tipo | Nulo | Regla |
|---|---|---|---|
| `TRANSFERENCIA_ID` | `int IDENTITY` | NOT NULL | PK |
| `ASIGNACION_ID` | `int` | NOT NULL | `DELIVERY_ASIGNACION.CODIGO_ID`. Sin FK (Quitar/devolución borran la asignación) |
| `CODIGO_ID` | `int` | NOT NULL | `FACTURA_DELIVERY.CODIGO_ID` (enlace con el bot y el comprobante) |
| `NFACTURA`, `EMPRESA_ID`, `DELIVERY_ID` | | NOT NULL | Copias |
| `ORIGEN` | `char(1)` | NOT NULL | CHECK `IN ('M','B')` |
| `FORMA_BOT` | `varchar(13)` | NULL | Copia de `FORMA_ELEGIDA` al informar |
| `PENDIENTE_AL_INFORMAR` | `decimal(18,2)` | NOT NULL | `TOTAL − PAGO` en ese momento |
| `MONTO` | `decimal(18,2)` | NOT NULL | CHECK `MONTO > 0 AND MONTO <= PENDIENTE_AL_INFORMAR` |
| `ESTADO` | `char(1)` | NOT NULL | CHECK `IN ('P','C','N','A')` |
| `INFORMADA_EN`, `INFORMADA_POR_ID`, `INFORMADA_REAL_ID` | `datetime2(0)`, `int`, `int` | NOT NULL/NOT NULL/NULL | Hora del servidor RD; usuario de la sesión y real («Actuar como» o administrativo viendo a un mensajero) |
| `CONFIRMADA_EN`, `CONFIRMADA_POR_ID`, `CONFIRMADA_REAL_ID`, `CONFIRMADA_DONDE` | | NULL | `DONDE IN ('COLA','RECEPCION','VERIFICAR')` (solo informativo: la recepción no lo usa para decidir) |
| `NO_RECIBIDA_EN`, `NO_RECIBIDA_POR_ID`, `MOTIVO_NO_RECIBIDA nvarchar(500)` | | NULL | |
| `ANULADA_EN`, `ANULADA_POR_ID`, `MOTIVO_ANULACION nvarchar(500)`, `ANULACION_CIERRE_ID` | | NULL | Cierre rehecho que la sacó (si aplica) |

- CHECK de coherencia por estado (como `CK_CIERRE_CAJA_RETIRO_ANULADO`): `C` exige datos de confirmación; `N` exige `fn_Cierre_Caja_Largo_Texto(MOTIVO_NO_RECIBIDA) BETWEEN 10 AND 500`; `A` exige confirmación previa y motivo 10-500.
- Índice único filtrado `UX_CAJA_TRANSFERENCIA_ACTIVA (ASIGNACION_ID) WHERE ESTADO IN ('P','C')`; índices `(CODIGO_ID)`, `(DELIVERY_ID, ESTADO)`, `(ESTADO, INFORMADA_EN)`.
- Triggers: no se borra (51188); `UPDATE` solo con transiciones `P→C`, `P→N`, `C→A` y solo de las columnas de ese paso (51188).

**Auditoría**: `CK_CIERRE_CAJA_AUDITORIA_ACCION` pasa de 20 a 24 acciones: `TRANSFERENCIA_INFORMADA`, `TRANSFERENCIA_CONFIRMADA`, `TRANSFERENCIA_NO_RECIBIDA`, `TRANSFERENCIA_ANULADA`. Columna nueva nula `CIERRE_CAJA_AUDITORIA.TRANSFERENCIA_ID int`.

**Programación**

| Objeto | Cambio |
|---|---|
| `fn_Caja_Transferencia_Pendientes()` | **Nueva**, en línea: pendiente unificado (§2.5) con asignación viva en `ASIGNADA`/`E. CLIENTE` |
| `fn_Caja_Transferencia_Confirmada(@ASIGNACION_ID)` | **Nueva**: monto `C` vigente de la asignación (0 si no hay), sin importar dónde se confirmó |
| `sp_Caja_Transferencia_Informar` | **Nuevo** (§5.5) |
| `sp_Caja_Transferencia_Confirmar` | **Nuevo**: P→C (o crea la fila del bot y la confirma). Ya `C` → 51417 sin cambios. Escribe `SLS_WA_PAGO_CONFIRMACION` si no existe y E53 (orden del bot). Candado `CAJA_RECEPCION|DELIVERY|id` para no cruzarse con una recepción del mismo mensajero |
| `sp_Caja_Transferencia_No_Recibida` | **Nuevo**: P→N (o crea la fila del bot en N), motivo 10-500, E58 |
| `sp_Caja_Transferencia_Anular_Interno` / `sp_Caja_Transferencia_Anular` | **Nuevos**: C→A. Si la orden no se recibió: solo estado. Si se recibió y está pendiente de cerrar: bajo `CIERRE_CAJA|PENDIENTES`, anula su movimiento T y lo reemplaza por E del mismo monto (`REEMPLAZA_A_ID`, mismo patrón que D-T3 del ADR 013). Si está en un cierre VÁLIDO → **51418** (se hace con Rehacer). Solo administrador (51136) |
| `sp_SLS_WA_Pagos_Por_Confirmar` | ALTER: lee `fn_Caja_Transferencia_Pendientes()`; añade `TRANSFERENCIA_ID`, `MONTO_TRANSFERENCIA`, `EFECTIVO_RESTANTE`, `ORIGEN`, `FORMA_BOT`, `CON_COMPROBANTE`; incluye `E. CLIENTE` |
| `sp_SLS_WA_Pago_Confirmar` | ALTER: delega en `sp_Caja_Transferencia_Confirmar` (sin exigir comprobante: deja de lanzar 51221). Misma salida + `MONTO` |
| `fn_SLS_WA_PagoEstado` | ALTER: `CONFIRMADO` si hay `C` o confirmación del bot; `NO_RECIBIDA` si la última fila es `N` o `A`; `POR_CONFIRMAR` si está en el pendiente unificado; si no `PENDIENTE` |
| `fn_Caja_Recepcion_Ordenes` | ALTER: columnas `TR_CONFIRMADA`, `TR_POR_CONFIRMAR (bit)`, `TRANSFERENCIA_ID` |
| `sp_Caja_Recepcion_Consultar` | ALTER (§5.6): excluye las órdenes por confirmar de la lista y del sello; RS nuevos de transferencias; el sello firma `ASIGNACION_ID|TOTAL|PAGO|TR_CONFIRMADA` |
| `sp_Caja_Recepcion_Validar_Interno` | ALTER: **sin cascada**. Por orden `TRANSF_ASIG = TR_CONFIRMADA`, `EFECTIVO_ASIG = PENDIENTE − TR_CONFIRMADA`. Modo M: la transferencia enviada debe ser NULL o igual a Σ confirmada (si no **51419**); modo I: la transferencia de la orden debe ser su confirmada (51419) y el efectivo el resto (51176). Orden por confirmar en la lista → **51416** |
| `sp_Caja_Recepcion_Registrar` | ALTER (texto base 035): `REPARTO_AUTOMATICO = 0` en las nuevas; `ENTREGADO_TRANSFERENCIA = Σ confirmada`; la diferencia es solo de efectivo |
| `fn_Cierre_Caja_Recepciones` | ALTER: `ENTREGADO_TRANSFERENCIA_VIGENTE = ENTREGADO_TRANSFERENCIA − Σ MONTO de transferencias A de sus órdenes`; `DIFERENCIA_VIGENTE` la usa. Así una confirmación anulada queda como faltante **del mensajero** y la caja cuadra (D-T2 b del ADR 013) |
| `sp_Cierre_Caja_Rehacer` | ALTER: `@TRANSFERENCIA_OPERACION = 'ANULAR'`, `@TRANSFERENCIA_ID`, `@TRANSFERENCIA_MOTIVO`; excluyente con retiro y cobro (51185); exige nivel ADMINISTRADOR en la autorización; llama a `_Anular_Interno` dentro de la misma transacción |
| `sp_Cierre_Caja_Transferencias` / `_Verificar` | ALTER: `ESTADO_CONFIRMACION` desde `CAJA_TRANSFERENCIA`; grupos Por confirmar, No recibidas, Anuladas |
| `sp_Cierre_Caja_Generar_Ciego` | ALTER: cantidad de órdenes «Transferencia por confirmar» fuera de recepción (solo número) |
| `sp_Mensajero_Facturas` | ALTER (texto base 038): `TRANSFERENCIA_ID`, `TRANSFERENCIA_MONTO`, `TRANSFERENCIA_ESTADO` de la asignación |
| `sp_Caja_Trazabilidad_Orden` | ALTER: añade las filas de `CAJA_TRANSFERENCIA` de la orden |

**Down 043**: restaura `.pre043.sql` (de la 041, 038, 035 o 034 según el objeto), quita las acciones nuevas del CHECK, la columna y la tabla (solo vacía).

### 4.3 Errores nuevos (51400-51449)

| N.º | Código | Cuándo | Entrega |
|---|---|---|---|
| 51400 | `DESGLOSE_REQUERIDO` | Confirmar/Corregir sin desglose; Guardar/Rehacer con efectivo distinto del vigente y sin desglose | 1 |
| 51401 | `DESGLOSE_INVALIDO` | Denominación desconocida o repetida; cantidad fuera de 0-99,999 o no entera | 1 |
| 51402 | `DESGLOSE_NO_CUADRA` | Efectivo enviado ≠ Σ desglose | 1 |
| 51410 | `TRANSFERENCIA_MONTO_INVALIDO` | Monto ≤ 0, > pendiente o con más de 2 decimales | 2 |
| 51411 | `TRANSFERENCIA_YA_INFORMADA` | Ya hay una `P` o `C` activa en la asignación | 2 |
| 51412 | `TRANSFERENCIA_NO_ENCONTRADA` | Id o orden sin transferencia | 2 |
| 51413 | `TRANSFERENCIA_ESTADO_INVALIDO` | Transición no permitida (confirmar una `N`, anular una `P`…) | 2 |
| 51414 | `TRANSFERENCIA_MOTIVO` | Motivo con menos de 10 o más de 500 caracteres | 2 |
| 51415 | `TRANSFERENCIA_ORDEN_NO_VALIDA` | La orden no es del mensajero o no está en `ASIGNADA`/`E. CLIENTE`, o no tiene pendiente | 2 |
| 51416 | `RECEPCION_TRANSFERENCIA_POR_CONFIRMAR` | Recibir una orden con transferencia por confirmar | 2 |
| 51417 | `TRANSFERENCIA_YA_CONFIRMADA` | Confirmar una ya confirmada (no cambia nada; la pantalla reconsulta) | 2 |
| 51418 | `TRANSFERENCIA_EN_CIERRE` | Anular suelta una transferencia de una orden en un cierre VÁLIDO | 2 |
| 51419 | `RECEPCION_TRANSFERENCIA_NO_CONFIRMADA` | La recepción envía una transferencia distinta de la confirmada | 2 |

`CodigoDeNumero` añade estos casos y `51400-51449` sin caso → `"REGLA"`. Sin permiso sigue siendo 51136 `SIN_PERMISO`.

---

## 5. Contratos

Convenciones del proyecto: POST, JSON camelCase, fechas `dd/mm/yyyy`, fecha-hora `dd/mm/yyyy HH:mm`, ejecutor siempre de la sesión. Errores de negocio: HTTP 200 `{ success:false, codigo, message, ...datos aplanados }` (`BaseController.ErrorJson`); sin permiso: 403. Las pantallas del mensajero siguen su formato `{ resultado, mensaje }`.

### 5.1 `Cierre_Caja/Cierre_Caja_Generar` `{ fecha }` (ampliado)

Bloque común nuevo, presente en los tres estados:

```json
"transferencias": {
  "total": 8450.00, "cantidad": 9,
  "porEstado": { "confirmadas": 7, "anterioresAlCambio": 2 },
  "items": [ { "movimientoId": 812, "nFactura": "F-110", "cliente": "Ana", "mensajero": "Luis", "deliveryId": 3,
               "horaRecepcion": "13/12/2026 14:05", "monto": 500.00, "estadoConfirmacion": "CONFIRMADA",
               "confirmadoPor": "Kelvin", "confirmadoEn": "13/12/2026 11:40", "comprobanteId": 55 } ],
  "error": null
}
```
`estadoConfirmacion` en ③: `CONFIRMADA` | `ANTERIOR_AL_CAMBIO` (§2.3). Si la lista falla, `transferencias = { error: "LISTA_NO_DISPONIBLE" }` y la pantalla bloquea ④ (HU-5).

| Estado | Cuándo | Claves |
|---|---|---|
| **Ciego** | `fn_Cierre_Caja_Conteo_Revelado = 0` | Las 14 claves de la 035 **+ `transferencias`** + `cantidades.transferenciasPorConfirmar` (entrega 2, número). Nada más (§7) |
| **Revelado** | Conteo confirmado, sin cierre VÁLIDO | Generación completa de siempre + `transferencias` + `conteo` con desglose (abajo) |
| **Guardado** | Cierre VÁLIDO (`vigente` no nulo) | Igual que revelado; `vigente.desgloseDisponible` (bool) |

`conteo` amplía cada versión con `desglose`:
```json
"conteo": { "conteoId": 41,
  "primero": { "efectivo": 21623.00, "transferencia": 8450.00, "diferencia": -50.00, "usuario": "Stiven", "fechaHora": "…",
               "desglose": [ { "valor": 2000, "cantidad": 3, "subtotal": 6000.00 }, "… 10 filas" ] },
  "actual":  { "efectivo": 22123.00, "transferencia": 8450.00, "desglose": [ "…" ] },
  "correcciones": [ { "cambioId": 7, "antes": { "efectivo": 21623.00, "transferencia": 8450.00, "desglose": [ "…" ] },
                      "nuevo": { "efectivo": 22123.00, "transferencia": 8450.00, "desglose": [ "…" ] }, "origen": "CORREGIR", "usuario": "…", "fechaHora": "…" } ] }
```
`desglose` es `null` en versiones anteriores a la 041.

### 5.2 Conteo

- `Cierre_Caja_Conteo_Confirmar` y `Cierre_Caja_Conteo_Corregir` — request `{ fecha, denominaciones:[{ valor, cantidad }], efectivo? }`. `transferencia` se ignora si llega. Respuestas iguales a las de la 035 (`{ yaConfirmado, generacion }`, `{ cambioId, generacion }`); la generación trae el desglose. Errores nuevos: `DESGLOSE_REQUERIDO`, `DESGLOSE_INVALIDO`, `DESGLOSE_NO_CUADRA` (C# valida antes de llamar a SQL y SQL vuelve a validar). Idempotencia: mismos montos **y** mismo desglose → `yaConfirmado`.
- `Cierre_Caja_Guardar` / `Cierre_Caja_Rehacer` — `Cierre_Caja_Solicitud` + `denominaciones?`. `fisicoTransferencia` se ignora. Rehacer añade `transferencia: { operacion: "ANULAR", transferenciaId, motivo }` (entrega 2), excluyente con `retiro` y `cobro`.
- `Cierre_Caja_Detalle` (ticket/impresión): `conteo` con desglose de la versión del cierre y de cada corrección hasta `CONTEO_CAMBIO_HASTA`; `desgloseDisponible: false` + texto «Desglose no disponible: cierre anterior al conteo por denominación».

### 5.3 `Cierre_Caja/Cierre_Caja_Transferencias_Verificar` `{ fecha }` — nuevo («Verificar con el banco»)

SP `sp_Cierre_Caja_Transferencias_Verificar @FECHA varchar(10), @EJECUTOR_ID int`. Permiso: «Cierre de caja» o administrador (51136); fecha 51110; más de 31 días 51134 (mismo plazo del cierre). **Solo lectura, sin candados, sin auditoría** (como los listados existentes).

- RS1: `HOY, FECHA_DIA`, por grupo `CANTIDAD` y `MONTO` (solo transferencias).
- RS2 (ítems): `GRUPO ('SUMA','POR_CONFIRMAR','NO_RECIBIDA','ANULADA'), TRANSFERENCIA_ID, MOVIMIENTO_ID, ASIGNACION_ID, CODIGO_ID, NFACTURA, CLIENTE, MENSAJERO, DELIVERY_ID, MONTO, HORA (recepción para SUMA; informada para el resto), ESTADO_CONFIRMACION, CONFIRMADO_POR, CONFIRMADO_EN, MOTIVO, REFERENCIA (CAJA_RECEPCION.REFERENCIA), COMPROBANTES_JSON, CIERRE_ID`.
- Alcance: `SUMA` = lo mismo que ③. `POR_CONFIRMAR`: informadas el día (si la fecha es hoy, todas las aún pendientes). `NO_RECIBIDA` y `ANULADA`: marcadas ese día.
- **Columnas prohibidas** (prueba automática): `TOTAL`, `PAGO`, `PENDIENTE`, `EFECTIVO*`, `ESPERADO*`, `DIFERENCIA*`, `PENDIENTE_AL_INFORMAR`.

Respuesta:
```json
{ "success": true, "data": {
  "fecha": "13/12/2026",
  "grupos": { "suman": { "cantidad": 9, "total": 8450.00 }, "porConfirmar": { "cantidad": 1, "total": 2000.00 },
              "noRecibidas": { "cantidad": 0, "total": 0.00 }, "anuladas": { "cantidad": 0, "total": 0.00 } },
  "items": [ { "grupo": "SUMA", "transferenciaId": 31, "nFactura": "F-110", "cliente": "Ana", "mensajero": "Luis",
               "monto": 500.00, "hora": "13/12/2026 14:05", "estadoConfirmacion": "CONFIRMADA", "confirmadoPor": "Kelvin",
               "confirmadoEn": "13/12/2026 11:40", "referencia": "BHD 99812", "comprobantes": [ { "comprobanteId": 55 } ],
               "cierreId": null, "acciones": { "confirmar": false, "noRecibida": false, "anular": true } } ],
  "puedeConfirmar": true, "puedeAnular": false } }
```
`estadoConfirmacion` admite los cinco valores de §2.3. En la entrega 1 solo hay `SUMA` (`CONFIRMADA`/`ANTERIOR_AL_CAMBIO`) y `POR_CONFIRMAR` del bot (comprobantes sin confirmar); `acciones` todas en `false`.

### 5.4 Ver / Rehacer / Anular (#122)
Sin cambios de contrato salvo §5.2. En Rehacer, ③ se recalcula con las transferencias vigentes (el servidor ya lo hace al usar `fn_Cierre_Caja_Totales`).

### 5.5 «Mis entregas» — `Mensajero/Pago_Transferencia_Informar` `{ nfactura, monto? }` (entrega 2)

- `monto` nulo = todo el pendiente; si no, 0 < monto ≤ pendiente, 2 decimales.
- Solo la orden `ASIGNADA`/`E. CLIENTE` del mensajero de la sesión (`MensajeroDeLaSesion`); administrativo viendo a un mensajero: permitido y queda su usuario real.
- SP `sp_Caja_Transferencia_Informar @NFACTURA, @DELIVERY_ID, @MONTO, @EJECUTOR_ID, @EJECUTOR_REAL_ID` → `TRANSFERENCIA_ID, ESTADO='P', MONTO, EFECTIVO_RESTANTE, INFORMADA_EN`.
- Respuesta `{ resultado:true, data:{ transferenciaId, nFactura, estado:"POR_CONFIRMAR", monto, efectivoRestante } }`; errores `{ resultado:false, codigo, mensaje }` con 51410/51411/51415.
- `Mensajero/Facturas` añade por orden `transferencia: { id, monto, estado }`.

### 5.6 Recepción (entrega 2)

**Reglas de la recepción**
- **R-REC-1** La transferencia de cada orden es la confirmada vigente (`fn_Caja_Transferencia_Confirmada`), **sin importar dónde ni cuándo se confirmó** (cola antes de llegar, recepción o «Verificar con el banco»). Llega precargada, se descuenta del efectivo exigido y no pide ninguna acción.
- **R-REC-2** Solo las transferencias en estado por confirmar aparecen en «Transferencias por confirmar» con acciones; una confirmada nunca aparece ahí.
- **R-REC-3** Lo que siga por confirmar al registrar no entra en la recepción (RN-16); lo «No recibido» entra con efectivo exigido = pendiente.
- **R-REC-4** El receptor nunca envía ni modifica transferencias (51419 si lo intenta).

`Cierre_Caja/Caja_Recepcion_Consultar` — mismo request; respuesta añade:
```json
"transferencias": {
  "confirmadas": { "total": 500.00, "items": [ { "asignacionId": 9001, "nFactura": "F-200", "monto": 500.00, "estadoConfirmacion": "CONFIRMADA",
                                                  "confirmadoPor": "Kelvin", "confirmadoEn": "13/12/2026 11:40", "conComprobante": true } ] },
  "porConfirmar": [ { "transferenciaId": 33, "codigoId": 7781, "asignacionId": 9004, "nFactura": "F-205", "cliente": "Rosa",
                      "monto": 2000.00, "origen": "M", "estadoConfirmacion": "POR_CONFIRMAR", "conComprobante": false, "comprobanteId": null, "informadaEn": "…" } ],
  "noRecibidas": [ { "asignacionId": 9006, "nFactura": "F-207", "monto": 800.00, "estadoConfirmacion": "NO_RECIBIDA", "motivo": "…" } ]
},
"puedeConfirmar": true
```
- Las órdenes de `porConfirmar` no están en `ordenes` ni en el sello. Por mensajero y rango sigue **ciego**: sin `pendienteTotal`, sin efectivo exigido, sin `total/pago/pendiente` por orden. Por factura (modo I): `efectivoOrden` = pendiente − confirmada (como hoy muestra el monto de esa orden).
- `Caja_Recepcion_Registrar`: `transferenciaInformada` deja de usarse (si llega distinta de la confirmada → `RECEPCION_TRANSFERENCIA_NO_CONFIRMADA`); en modo I `ordenes[0].transferencia` debe ser la confirmada. El resto del contrato (efectivo entregado obligatorio en M, diferencia con observación y supervisor, intentos) no cambia.
- Confirmar o marcar ahí mismo: `Cierre_Caja/Caja_Transferencia_Confirmar { transferenciaId?, codigoId?, asignacionId }` y `Cierre_Caja/Caja_Transferencia_No_Recibida { transferenciaId?, codigoId?, asignacionId, motivo }`. Permiso `ReglasTransferencia.PuedeConfirmar` (interno y administrador o `FACTURA_DELIVERY_ASIGNAR`; 403 si no, con constancia de acceso). Respuesta `{ success, data:{ transferenciaId, estado, monto } }`; si otra persona la confirmó un instante antes, `TRANSFERENCIA_YA_CONFIRMADA` y la pantalla solo reconsulta. La pantalla vuelve a llamar a Consultar (sello nuevo). Tras el COMMIT se avisa al mensajero por el hub (mejor esfuerzo, como hoy).

```mermaid
sequenceDiagram
    participant Q as Cola «Pagos por confirmar»
    participant R as Receptor
    participant C as Cierre_CajaController
    participant S as SQL
    participant H as Hub mensajero
    opt mensajero aún en ruta
        Q->>S: sp_Caja_Transferencia_Confirmar (P→C)
        S-->>H: pagoEstado CONFIRMADO
    end
    R->>C: Caja_Recepcion_Consultar {deliveryId, fechaI, fechaF}
    C->>S: sp_Caja_Recepcion_Consultar
    S-->>R: ordenes (las confirmadas ya con su T), transferencias {confirmadas, porConfirmar}, selloOrdenes (ciego)
    opt quedan por confirmar y hay un confirmador presente
        R->>C: Caja_Transferencia_Confirmar {transferenciaId}
        C->>S: sp_Caja_Transferencia_Confirmar (P→C, E53, auditoría)
        C-->>H: pagoEstado CONFIRMADO
        R->>C: Caja_Recepcion_Consultar (otra vez)
    end
    R->>C: Caja_Recepcion_Registrar {ordenes, selloOrdenes, efectivoEntregado}
    C->>S: Validar_Interno por orden: T = confirmada, E = pendiente − T
    S-->>R: recepción (diferencia solo de efectivo)
```

### 5.7 «Pagos por confirmar» (entrega 2)
- `WhatsAppBot/Pagos_Por_Confirmar`: cada fila añade `transferenciaId, montoTransferencia, efectivoRestante, origen, formaBot, conComprobante` (comprobantes como hoy). Quita la exigencia de comprobante.
- `WhatsAppBot/Pago_Confirmar { codigoId, nota? }`: igual; ahora devuelve `monto`. Sin comprobante ya no es error. Lo confirmado aquí ya no se vuelve a pedir en la recepción (R-REC-1).
- Nuevo `WhatsAppBot/Pago_No_Recibida { codigoId, motivo }` (acción `PagoConfirmar`).
- Nuevo `Cierre_Caja/Caja_Transferencia_Anular { transferenciaId, motivo }` solo administrador; en una orden con cierre VÁLIDO responde `TRANSFERENCIA_EN_CIERRE` con `cierreId` y la pantalla abre «Rehacer» con la operación.
- `WhatsAppBot/Comprobante?id=`: acción `ComprobanteVer` (cualquier interno).

### 5.8 Torre de control
`Dashboard/…` (`sp_Dashboard_Administrativo`, RS1): `ENVIOS_HOY` y `MENSAJEROS_HOY` pasan a `decimal?`, NULL a ciegas. `EFECTIVO_HOY`, `TRANSFERENCIA_HOY`, `RECIBIDO_AYER` sin cambios (ya NULL). `Dashboard_Hoy` en `CapaEntidad` cambia los dos tipos.

---

## 6. Frontend por sección

### 6.1 Cierre de caja (entrega 1)
- **Vista** `Views/Cierre_Caja/Cierre_Caja.cshtml`: se reescribe con encabezado (fecha, «Actualizar» `fa-rotate`, Retiro e Imprimir; «Más» en móvil), seis `section` con `h2` numerado, estado (Pendiente / En curso / Hecho / Bloqueado, con texto) y borde `border-start`; resumen `position-sticky`; barra inferior + `offcanvas-bottom` en < 576 px. Desaparecen `btnGenerarCierre`, `ccTarjetas` (SISTEMA/CAJA/DIFERENCIA) y `ccColCiego`. `txtEfectivoFisico_Cierre_Caja` pasa a solo lectura alimentado por el contador; `txtTransferenciaFisica_Cierre_Caja` a `readonly` + `aria-readonly` + `aria-describedby` a la leyenda.
- **① Fecha**: carga al abrir con hoy y al cambiar (antirrebote 300 ms); esqueleto mientras carga; «—» + texto en todo monto sin dato (nunca «RD$ 0.00» de marcador); error con mensaje del servidor y «Reintentar»; sin facturas: mensaje de la spec y ②-⑥ ocultas. Cantidades: facturas, mensajeros, recepciones, días anteriores; en la entrega 2, «Transferencias por confirmar: N».
- **② Contar efectivo**: módulo nuevo `Js/Cierre_Caja/Cierre_Caja_Contador.js` (UMD: lógica pura testeable en node + capa DOM). Tabla Billetes/Monedas (sin centavos), − / + de 44×44, `inputmode="numeric"`, validación entera 0-99,999 con «Escriba una cantidad entera de 0 a 99,999», subtotal por fila, total `aria-live` con antirrebote, Enter pasa de fila, «Limpiar conteo». Tras confirmar: plegada en solo lectura («Ver desglose») hasta «Corregir conteo» (aviso «El cambio queda registrado»).
- **③ Transferencias**: `Js/Cierre_Caja/Cierre_Caja_Transferencias.js`: total + cantidad + insignia «Precargado» + leyenda aprobada «Solo suman transferencias confirmadas. Verifíquelas con el banco.» + resumen por estado («7 confirmadas · 2 registradas antes del cambio») + plegable «Ver las N transferencias» (tabla / `list-group` en móvil; filtro por mensajero si > 10) con **chip de estado por fila** (§2.3: icono + texto, función pura `chipConfirmacion(estado)` compartida con la lista del banco) + botón **«Verificar con el banco»** (modal con grupos, chip por fila, filtro por estado, totales por grupo, enlace al comprobante, «Imprimir lista»). Sin transferencias: «No hay cobros por transferencia en esta fecha.» con RD$ 0.00 real. Error de lista: mensaje + «Reintentar» y ④ bloqueada.
- **④ Confirmar conteo**: habilitado con ② válido y ③ cargada; efectivo 0 pide «¿No hay efectivo?»; envía `denominaciones` (y el efectivo para el control de cuadre); errores en `#ccConteoError` (`role=alert`); éxito → foco al título de ⑤.
- **⑤ Resultado y retiros**: comparativa Contado / Sistema / Diferencia (efectivo, transferencias, total) con chips con texto y signo; primer conteo, correcciones (con desglose plegable), retiros del día con el disponible (sin botón de registrar), «Ver cómo se calcula» (lectura actual), «Dinero de los mensajeros» y «Facturas de días anteriores» plegados.
- **⑥ Guardar cierre**: observación obligatoria con faltante o primer conteo con diferencia; modal de autorización existente; «Guardar e imprimir» / «Guardar cambios» (Rehacer); tras guardar franja «Cierre guardado por X el dd/mm hh:mm» y secciones plegadas.
- **Resumen**: antes de confirmar efectivo contado en vivo, transferencias, total contado, sistema y diferencia con candado («Se verá al confirmar el conteo», patrón `aria-hidden` + `visually-hidden` del #136); después, tabla Contado / Sistema / Diferencia.
- **Reglas puras** `Cierre_Caja_Reglas.js`: estados de sección, formato «—», textos fijos (leyenda y chips), armado del request; `Cierre_Caja.js` orquesta.
- **Ticket** `Cierre_Caja_Ticket.js` / `Cierre_Caja_Impresion.js`: líneas «2,000 x 3 = 6,000.00» solo con cantidad > 0, total, primer conteo y correcciones; aviso de desglose no disponible.
- **Torre** `Js/Dashboard/Dashboard.js`: «Ganancia SLS hoy» con «Se verá al confirmar el conteo» si `ENVIOS_HOY` o `MENSAJEROS_HOY` es nulo (sin llamar a `TC_Contar`).

### 6.2 Entrega 2
- **«Mis entregas»** (`Js/Mensajero/Mensajero.js`, `Mensajero_Pago.js`): botón «El cliente pagó por transferencia» por orden con pendiente y sin transferencia activa; hoja con «Todo (RD$ x)» / «Una parte» (monto) mostrando el efectivo restante; chip `POR_CONFIRMAR` existente; chip nuevo `NO_RECIBIDA` con el texto aprobado **«Transferencia no recibida: se cobra en efectivo»** (P5). Pulsar dos veces no crea dos (51411).
- **«Pagos por confirmar»** (`Js/WhatsAppBot/WA_Pagos.js`): monto registrado antes de confirmar, origen (mensajero / bot), forma elegida en el bot, «Con comprobante», «Confirmar» sin pedir importe y «No recibida» con motivo.
- **Recepción** (`Js/Cierre_Caja/Caja_Recepcion.js`, `Caja_Recepcion_Reglas.js`, `Js/Home_A/MD_Pago_Factura_Delivery_Todas.js`, `MD_Pago_Factura_Delivery.js` y sus vistas parciales): transferencia precargada de solo lectura con su lista y chip «Confirmada» por orden (incluidas las confirmadas antes en la cola, sin botón); bloque «Transferencias por confirmar» (chip «Por confirmar») con Confirmar / No recibida solo con permiso, que reconsulta; si no hay pendientes el bloque no se muestra; campo «Efectivo entregado» igual que hoy (ciego); modo I con transferencia fija y efectivo = resto.
- **«Verificar con el banco»**: acciones por fila según `acciones` y «Anular confirmación» (administrador) que, con cierre VÁLIDO, abre Rehacer con la operación; chips de los cinco estados.

### 6.3 Accesibilidad (HU-10)
Orden de tabulación ① a ⑥; secciones bloqueadas con `aria-disabled` y texto; botones ≥ 44×44 (`cc-t44`); contraste ≥ 4.5:1 con las variables de Bootstrap (`*-text-emphasis` sobre `*-subtle`); el estado de confirmación nunca depende solo del color (WCAG 1.4.1: icono + texto); `:focus-visible` de 3 px; `prefers-reduced-motion`; errores `role="alert"`; modal de «Verificar con el banco» con `caption`, cabeceras `scope` y foco devuelto al botón.

---

## 7. Seguridad

**Conteo ciego: nunca viaja antes de confirmar** (ni en pantalla ni en la respuesta, tampoco a administradores; se evalúa con `fn_Cierre_Caja_Conteo_Revelado`): efectivo esperado, total cobrado, total esperado, diferencia, lectura teórica en dinero, «Dinero de los mensajeros» en dinero, disponible de retiros, `selloTotales`, y en ningún listado de transferencias `TOTAL`, `PAGO`, `PENDIENTE` ni efectivo por orden. Torre: `EFECTIVO_HOY`, `TRANSFERENCIA_HOY`, `RECIBIDO_AYER`, `ENVIOS_HOY`, `MENSAJEROS_HOY` en NULL. Recepción por rango: ni pendiente ni efectivo exigido.

**Sí viaja**: cantidades, retiros escritos por personas, total y lista de transferencias con su estado de confirmación, contadores de transferencias por confirmar.

**Integridad**: el efectivo solo existe como Σ desglose (C# y SQL); la transferencia del cierre y de la recepción solo la calcula el servidor; Guardar/Rehacer siguen con sello de totales, candados `CIERRE_CAJA|fecha` → `CIERRE_CAJA|PENDIENTES`, y la confirmación toma `CAJA_RECEPCION|DELIVERY|id` (mismo orden de candados que la recepción, sin interbloqueos). El estado de confirmación de cada fila lo calcula el servidor; la pantalla solo lo pinta.

**Autorización**: confirmar / no recibida = interno y (administrador o asignar delivery), en controlador **y** SQL (el SP comprueba `USUARIOS_RESTRINCIONES` como 51136). Anular confirmación = administrador; dentro de Rehacer con autorización nivel ADMINISTRADOR. Informar = mensajero de la sesión (o administrativo viendo, con usuario real). Comprobante = cualquier interno. Inmutabilidad por triggers (51188) en desglose y transferencias. Toda transición queda en `CIERRE_CAJA_AUDITORIA`.

**Validación de entradas**: denominaciones contra la lista blanca, cantidades enteras, montos `>0`, 2 decimales, motivos 10-500 con `fn_Cierre_Caja_Largo_Texto`, `nfactura` ≤ 40, ids > 0; `[ValidarAntiForgeryAjax]` en los POST del panel del bot como hoy. Sin secretos nuevos.

---

## 8. Impacto en pruebas existentes

| Prueba | Impacto | Entrega |
|---|---|---|
| CAP35-1 / CAP35-2 (`ConteoCiegoCapasIntegracion.cs`) | Añadir `transferencias` a `clavesCiego`; quitar `transferencia` de las palabras prohibidas y el monto de transferencia de `Prohibidas`; añadir prueba de que `transferencias.items` no trae `total/pago/pendiente` | 1 |
| CAP35-24..36 | Confirmar/Corregir/Guardar/Rehacer con `Denominaciones`; `FisicoTransferencia` ignorado (nuevo caso: enviar otra transferencia no cambia nada) | 1 |
| CAP35-23b / 25b | Añadir `ENVIOS_HOY` y `MENSAJEROS_HOY` nulos a ciegas y con valor revelado | 1 |
| CAP35-10..17 | Recepción: sin `TransferenciaInformada`; casos nuevos por confirmar / confirmada / 51419 | 2 |
| `ConteoCiegoTests.cs` (13) | Requests con desglose; casos de 51400-51402; transferencia ignorada | 1 |
| `TrazabilidadDineroTests.cs`, `CierreCajaAutorizacionTests.cs`, `RetiroEfectivoTests.cs` | Envoltorios que confirman el conteo: ayudante común que arma un desglose desde un monto entero | 1 |
| Casos SQL 031, 033, 034, 035 e integraciones (`#guardar`, `ejecutar_035.ps1`, `ejecutar.ps1`) | El envoltorio confirma con desglose (los montos de prueba deben ser enteros); 034: cascada sustituida por reparto por orden (casos de «Recibir todas» con transferencia informada se reescriben contra transferencias confirmadas) | 1 (desglose) y 2 (recepción) |
| `BotPagoConfirmacionTests.cs`, `BotMensajesV3Tests.cs`, `BotConfigFeriadosTests.cs` (QAC-2: lista exacta de 12 POST) | Confirmar sin comprobante ya no falla; nuevo POST `Pago_No_Recibida` → QAC-2 pasa a 13; permisos de `ComprobanteVer` | 2 |
| JS: `cierre-caja-pantalla`, `-estatico` (ids como `btnGenerarCierre`), `-reglas`, `-conteo-ciego`, `-conteo-ciego-revision`, `-ticket` | Reescritura de expectativas de la vista y del ticket; nuevas suites `cierre-caja-contador.test.js`, `cierre-caja-transferencias.test.js` (incluye `chipConfirmacion`: cada estado con texto e icono, estado desconocido → texto neutro, nunca solo color) | 1 |
| JS: `caja-recepcion.test.js`, pruebas de `Mensajero_Pago` / `WA_Pagos` | Transferencia precargada, por confirmar, chip `NO_RECIBIDA` | 2 |
| Pruebas de novedades (`Tests/Notas`, `Test_Notas*`) | Nueva entrada vigente sin fijar número | 1 y 2 |
| Volcados (CS3) | Volcados UTF-16 de cada objeto nuevo o redefinido | 1 y 2 |

Pruebas nuevas obligatorias: (a) recorrido automático de **todas** las llamadas de carga a ciegas (Generar, Verificar, Consultar recepción, Dashboard) comprobando que no aparece ningún monto de efectivo esperado ni las claves prohibidas (métrica de la spec); (b) Σ desglose = efectivo en todo conteo, corrección y cierre; (c) Σ lista ③ = total = Σ transferencias confirmadas de sus órdenes; (d) **confirmada en la cola antes de la recepción**: llega en `confirmadas`, no en `porConfirmar`, el efectivo exigido ya la descuenta y registrar no pide ninguna acción (HU-12 «Recepción con transferencia confirmada»); (e) migración 031→043 up, up repetido, down 043, down 041, up (esquema idéntico).

---

## 9. Plan de implementación y entregas

### 9.1 División en entregas (PR a `development`, issue por requerimiento con todas sus propiedades; ningún texto de GitHub menciona la memoria del proyecto)

| Entrega | Alcance | Migración | Versión |
|---|---|---|---|
| **PR 1** | Pantalla ①-⑥ + resumen, carga automática, «—», contador y desglose guardado (conteo, correcciones, cierre, ticket), transferencias del servidor en ③ con lista, chip por fila y **«Verificar con el banco»** (estados de la entrega 1), Torre a ciegas ampliada | 041 | `feat:` → menor |
| **PR 2** | Transferencia informada en la entrega, `CAJA_TRANSFERENCIA`, confirmación en cola y recepción (lo confirmado en la cola llega confirmado), No recibida, anulación (suelta y en Rehacer), recepción por orden sin cascada, comprobante para cualquier interno, ① con el contador de por confirmar, acciones y cinco estados en «Verificar con el banco» | 043 | `feat:` → menor |

PR 1 se puede desplegar solo: no cambia la recepción. PR 2 depende de PR 1 (041). Recomendación (P1): desplegar PR 2 después de guardar el cierre del día.

### 9.2 Tareas — PR 1

| # | Tarea | Responsable | Depende de |
|---|---|---|---|
| B0 | `git pull --tags`; confirmar 041 libre en `development` y ramas remotas | backend-dev | — |
| B1 | 041 up/down: tabla de desglose, tipo, triggers, compuertas 51345/51347 | backend-dev | B0 |
| B2 | 041: `_Desglose_Guardar_Interno`, ALTER de `Aplicar_Interno`, Confirmar, Corregir, Guardar, Rehacer, Estado, Detalle (transferencia del servidor) + referencias `.pre041.sql` | backend-dev | B1 |
| B3 | 041: `sp_Cierre_Caja_Transferencias` (con `ESTADO_CONFIRMACION`), `_Transferencias_Verificar`, ALTER `Generar_Ciego`, `sp_Dashboard_Administrativo` | backend-dev | B1 |
| B4 | C#: `CapaEntidad` (DTO de desglose, transferencias, verificar; `Dashboard_Hoy` nullables), `ReglaNegocioException` (51400-51449), `CapaDatos` (TVP `TT_CAJA_DENOMINACION`), `ReglasCierre` (lista blanca y suma), `CN_Cierre_Caja`, `Cierre_CajaVista`, `Cierre_CajaController` (endpoint Verificar) | backend-dev | B2, B3 |
| B5 | Casos SQL 041, ajustes de casos/integraciones 031-035, CAP35, `ConteoCiegoTests`, volcados; MSBuild y suites en verde | backend-dev | B4 |
| F1 | Vista y CSS de la página ①-⑥ + resumen + barra móvil (contrato §5.1) | frontend-dev | B4 (contrato; puede empezar con dobles) |
| F2 | `Cierre_Caja_Contador.js` (puro + DOM) y su suite node | frontend-dev | F1 |
| F3 | `Cierre_Caja_Transferencias.js`: ③ con leyenda aprobada, chip por fila y resumen por estado, lista, modal «Verificar con el banco» e impresión | frontend-dev | F1 |
| F4 | `Cierre_Caja.js` / `_Reglas.js`: carga automática, estados de sección, Confirmar/Corregir/Guardar/Rehacer con desglose | frontend-dev | F2, F3 |
| F5 | Ticket e impresión con desglose; `Dashboard.js` (Ganancia oculta) | frontend-dev | F4 |
| F6 | Accesibilidad WCAG 2.1 AA (§6.3) y revisión en 360 / 768 / 1280 px | frontend-dev | F4 |
| Q1 | Ajuste de suites JS existentes y nuevas (§8); prueba de «nada deducible a ciegas»; `legacy-scan` | qa-engineer | B5, F6 |
| Q2 | `Notas_Version.js` (Interno: pasos, carga automática, contador, transferencias precargadas con su estado, «Verificar con el banco», Torre) + clave `NOVEDADES` de `Tutor.js`, validador de notas; README (versión, registro de cambios, número de pruebas); documentación de funciones nuevas | qa-engineer | Q1 |

### 9.3 Tareas — PR 2

| # | Tarea | Responsable | Depende de |
|---|---|---|---|
| B6 | 043 up/down: `CAJA_TRANSFERENCIA`, triggers, CHECK de auditoría (24 acciones), columna `TRANSFERENCIA_ID`, compuertas 51346/51348 | backend-dev | PR 1 en `development` |
| B7 | 043: funciones de pendiente/confirmada; Informar, Confirmar (51417 idempotente), No_Recibida, Anular(_Interno); ALTER de `Pagos_Por_Confirmar`, `Pago_Confirmar`, `fn_SLS_WA_PagoEstado`, `sp_Mensajero_Facturas`, `sp_Caja_Trazabilidad_Orden`; eventos E57-E59 | backend-dev | B6 |
| B8 | 043: recepción por orden (`fn_Caja_Recepcion_Ordenes`, Consultar, Validar_Interno, Registrar) con R-REC-1..4, `fn_Cierre_Caja_Recepciones` (vigente con anuladas), Rehacer con `transferencia.ANULAR`, Verificar/Transferencias con cinco estados, Generar_Ciego con contador | backend-dev | B7 |
| B9 | C#: `ReglasTransferencia` (permiso y validación), `CN_Caja_Transferencia`, `ReglasRecepcion` (sin cascada; quitar `Repartir` del camino vivo), controladores Mensajero / Cierre_Caja / WhatsAppBot (`Pago_No_Recibida`, `ComprobanteVer`), aviso por hub | backend-dev | B8 |
| B10 | Casos SQL 043 (incluida la confirmación previa en la cola), CAP35-10..17, pruebas del bot (QAC-2 a 13 POST), volcados, migración 031→043 | backend-dev | B9 |
| F7 | «Mis entregas»: informar transferencia (todo / parte) y chip `NO_RECIBIDA` con el texto aprobado | frontend-dev | B9 |
| F8 | «Pagos por confirmar»: monto, origen, comprobante, No recibida | frontend-dev | B9 |
| F9 | Recepción («Recibir todas» e individual): precargada con chip «Confirmada», por confirmar con acciones (solo si hay), reconsulta | frontend-dev | B9 |
| F10 | «Verificar con el banco» con cinco chips, acciones y Anular → Rehacer; ① con el contador | frontend-dev | B9 |
| Q3 | Suites JS y C# (§8), recorrido HU-12 completo (incluida la confirmación en la cola antes de llegar), prueba de métricas (0 órdenes por confirmar en recepciones/cierres) | qa-engineer | F7-F10, B10 |
| Q4 | Novedades (Interno y Delivery para «Mis entregas»), `Tutor.js`, README, versión | qa-engineer | Q3 |

Orden: B0→B1→(B2‖B3)→B4→B5 ‖ F1→(F2‖F3)→F4→F5→F6 → Q1→Q2 → code-reviewer → PR 1. Luego B6→B7→B8→B9→B10 ‖ F7-F10 → Q3→Q4 → code-reviewer → PR 2.

---

## 10. Riesgos, supuestos y consecuencias

| # | Riesgo / consecuencia | Mitigación |
|---|---|---|
| R1 | [Seguro] En la entrega 1 ③ incluye transferencias registradas por la recepción sin confirmación; RN-8 solo se cumple por construcción desde la entrega 2 | Chip «Registrada antes del cambio» por fila y resumen por estado; P1 aprobada |
| R2 | [Probable] Mostrar las transferencias a ciegas da más información del día; junto con lo entregado en recepciones (riesgo ya aceptado el 13/12) permite estimar | Nunca viajan totales de factura ni pendientes; riesgo aceptado por el dueño en la spec |
| R3 | [Seguro] Órdenes con transferencia por confirmar quedan fuera de la recepción: el mensajero se va con ese dinero «en el aire» | Confirmación previa en la cola (llega confirmada), contador en ① y grupo en «Verificar con el banco»; acciones en la recepción |
| R4 | [Probable] Cambiar la cascada por reparto por orden altera reportes que leen `FACTURA_DELIVERY.EFECTIVO/TRANSFERENCIA` (ahora por orden real, más exactos) | Las recepciones anteriores no se recalculan; casos SQL de la 034 reescritos |
| R5 | [Probable] Filas `P` huérfanas tras devolución o «Quitar» | Se excluyen de todas las listas (cruce con la asignación viva); aparecen en la trazabilidad |
| R6 | [Seguro] La anulación de una confirmación ya cerrada obliga a rehacer con nivel administrador | Es lo que pide la spec (RN-17); diferencia a nombre del mensajero, la caja cuadra |
| R7 | [Seguro] Muchos objetos redefinidos en la 041-043 y pruebas de 031-035 tocadas | Referencias `.pre04N.sql`, down probado, dos PR pequeños en vez de uno |
| S1 | **Supuesto**: el efectivo se maneja en pesos enteros (decisión del dueño, sin fila de centavos). Un pendiente con centavos no es caso esperado; si ocurriera, sale como diferencia normal del conteo | Sin diseño específico |
| + | Positivo: el efectivo deja de escribirse a mano; las transferencias dejan de depender del receptor; auditoría completa por denominación y por transferencia; el estado de cada transferencia se ve por fila | — |

---

## 11. Leyenda de ③ (cerrado)
Aprobada: **«Solo suman transferencias confirmadas. Verifíquelas con el banco.»**, con el botón «Verificar con el banco» y el chip de estado por fila (§2.3).

## 12. Decisiones del dueño (13/12/2026)
- **P1** Aprobada: las transferencias registradas antes de la entrega 2 y aún sin cerrar suman en ③ con el chip «Registrada antes del cambio». Se recomienda desplegar la entrega 2 tras guardar el cierre del día.
- **P2** Leyenda aprobada (§11) + indicador visual por fila en ③ y en «Verificar con el banco» (chip con icono y texto, no solo color).
- **P3** Aprobada: recontar con el mismo total y otras denominaciones no se registra como corrección.
- **P4** Cerrada: no se usan centavos en el efectivo; el contador queda sin fila de centavos (HU-3 sin cambios). Solo queda el supuesto S1.
- **P5** Aprobada: chip del mensajero «Transferencia no recibida: se cobra en efectivo».
- **Precisión 1**: una transferencia confirmada en «Pagos por confirmar» antes de que el mensajero llegue a SLS no se vuelve a confirmar; llega confirmada y se descuenta del efectivo exigido (R-REC-1, §2.5, §5.6, prueba §8 d).

## 13. Desviaciones de implementación (entrega 1, backend)
- **7. `desgloseDisponible` en la raíz de la respuesta de Generar**: además de `desglose` por versión, `Cierre_Caja_Generar` devuelve en la raíz `desgloseDisponible` (booleano: la última versión visible del conteo tiene filas de desglose). Lo usa la pantalla para decidir entre el contador y el aviso «Desglose no disponible: cierre anterior al conteo por denominación». Detalle de las desviaciones 1 a 6 en la nota de implementación del backend.

## Enmienda 1 (13/12/2026) — Decisión del dueño: sin "Anular"
- Una transferencia no se anula: solo se **confirma** o se marca **No recibida**.
- Se eliminan la acción Anular (endpoint `Caja_Transferencia_Anular`, botón en "Verificar con el banco") y la operación `ANULAR` de Rehacer.
- Si una transferencia **confirmada** no aparece en el banco, un **administrador** la pasa de Confirmada a **No recibida** desde "Verificar con el banco". Si la fecha ya tiene cierre, se hace dentro de **Rehacer el cierre** con autorización (operación `NO_RECIBIDA`).
- Los cambios de BD van en la migración **044** (la 043 ya se aplicó en bases de prueba y no se edita).


## Renumeración por colisión con development (merge de la rama #136)

- Development trajo `042_datos_faltantes_ordenes` (issue #176; redefine `sp_SLS_WA_Traza`, `sp_SLS_WA_Coordinacion_Consulta`, `sp_SLS_WA_Orden_Estados` y crea `fn_SLS_WA_DatosFaltantes`). `DbMigrator validate` falló con «Orden duplicado (42)».
- Las migraciones de la entrega 2 pasaron de 042 a **043** (`043_transferencia_en_entrega`) y la Enmienda 1 de 043 a **044** (`044_transferencia_sin_anular`), igual que la entrega 1 pasó de 040 a 041. Este ADR ya usa la nueva numeración; las referencias `.pre042.sql` pasaron a `.pre043.sql`. Las compuertas 51346 a 51353 no cambian.
- Sin objetos compartidos: la 042 de development no redefine ninguno de los 19 objetos de la 043 ni los de la 044, así que los `.pre043.sql` y los down restauran lo mismo que antes.
