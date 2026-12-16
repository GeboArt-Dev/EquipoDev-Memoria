---
tags: [smart-logic-solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: ficha-de-la-orden-v1
issue: "#298"
fase: "F2-1"
estado: APROBADO
fecha: 2026-12-16
aprobado: 2026-12-16
autor: architect
migraciones: [066]
version_objetivo: menor (feat; la fija el CI)
---

# ADR 022 - Ficha de la orden v1 (#298, F2-1)

**Estado: APROBADO por el dueño (16/12/2026)** con las decisiones de §0 (respuestas a P-A…P-E de la versión propuesta). Las decisiones PA-1 a PA-12 de la spec siguen vinculantes.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Ficha de la orden v1|Spec - Ficha de la orden v1]] (APROBADA) · UX: [[UX - Bocetos Stitch panel por etapas]] (E8, §6.1), [[UX - Analisis del flujo interno de la orden y estructura de opciones]] · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008]] (Historial y `Orden_Estados`), [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 011 - Modificar cierre de caja con autorizacion|ADR 011]] (patrón de casillas de permiso, migración 031), [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 018 - Devolucion reasignacion almacen|ADR 018]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 020 - Pago aplicado en devolucion y reasignacion|ADR 020]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 021 - Transferencia si llego y asignacion con recepcion|ADR 021]]

**Diagnóstico.** [Seguro] La Ficha se resuelve sin tocar ninguna regla de escritura: una **lectura única en el servidor** (`sp_Orden_Ficha`, migración 066) por **id interno de la orden** junta los datos y los **bloqueos que ya calculan las funciones de cada acción** (`fn_Factura_Bloqueos_Asignacion`, `fn_Caja_Pago_Metodo`, `fn_Caja_Transferencia_Si_Llego`, `fn_Devolucion_Abierta`, `fn_SLS_WA_DatosFaltantes`), y una **regla pura en C#** (`ReglasFichaOrden`) decide el «Siguiente paso», qué acciones se ven (permiso actual de cada acción) y cuáles se deshabilitan con su motivo. La interfaz es un **módulo JS global** que abre un modal Bootstrap `modal-xl modal-fullscreen-lg-down` desde el número de factura de las tablas y **lanza los modales y pantallas actuales** sin reimplementarlos. Las dos casillas nuevas son columnas `BIT` de `USUARIOS_RESTRINCIONES`, creadas y asignadas por la 066 de forma repetible, con el mismo patrón que `CIERRE_CAJA` en la 031.

Taxonomía: `[Seguro]` verificado en el código o en ADR aprobados · `[Probable]` deducción de alta confianza que B-0/F-0 confirman · `[Especulando]` hipótesis no contrastada.

**Pre-flight de memoria.** [Seguro] `GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md` solo tiene HV-FE-001 (primitivas nativas Baseline frente a librerías JS): se aplica en §3. Ninguna alternativa se descarta por memoria. Restricciones heredadas: ADR 019 (`CAJA_PAGO_METODO` inmutable; sin rojo ni verde en método y confirmación, RN-8), ADR 021 (`DONDE` de «sí llegó» limitado a `RECEPCION|VERIFICAR|HISTORIAL`), ADR 018 (devolución abierta = orden ASIGNADA a quien la pidió), ADR 011 (casillas de permiso por columna y SP de usuarios con parámetros opcionales).

**Código leído (worktree `hotfix-confirmar-transferencia-abbd3d`, v2.33.1, última migración 065).** [Seguro] `CN_WhatsAppBot.cs` (`AccionPanelBot`, `PermisosPanelBot.Puede`, `OrdenEstadosAsync`, `TrazaAsync`, `HistorialEnvioAsync`, `HistorialApiAsync`), `BaseController.cs`, `WhatsAppBotController.cs`, `Cierre_CajaController.cs`, `DespachoController.cs`, `HomeController.cs`, `MensajeroController.cs`, `ReglasCierre.cs`, `ReglasDevolucion.cs`, `ReglasTransferencia.cs`, `ReglasMetodoPago.cs`, `CN_Usuarios.cs`, `CD_Usuario.cs`, `Usuario_Restricciones.cs`, migraciones 031, 034/058, 048/049, 065, `WA_Panel.js`, `WA_Chips.js`, `WA_Pago_Metodo.js`, `WA_Pagos.js`, `WA_Sin_Coordinar_Vista.js`, `WA_Listas.js`, `Home_E_Devolver_Orden.js`, `Entrenamiento.js`, `Usuario.js`, renderizadores de número de las tablas de §7.3, tablas `FACTURA_DELIVERY` y `ENTREGA_LIQUIDACION`.

---

## 0. Decisiones del dueño (16/12/2026)

| Id | Pregunta | Decisión | Dónde se aplica |
|---|---|---|---|
| D-A | Asignación inicial de «Ficha: ver liquidación» (P-2) | **Solo administradores y Facturación** (`HOME_ADMINISTRATIVO = 1 OR FACTURACION = 1`) | §5.1 fila 2, §6.3 |
| D-B | Número de factura repetido entre empresas | Cada empresa tiene su propio numerador con prefijo: la repetición es improbable. **Se elimina el selector de empresa y el texto T-F41.** La Ficha se abre **siempre por el id interno de la fila** (más el tipo). Los endpoints reciben ese id, **nunca el número**; desaparece el código `AMBIGUA`. La búsqueda por número queda para la F1-1 | §2.3, §5.2, §5.3, §7.3 |
| D-C | `DEVUELTA AL COMERCIO` con pago aplicado aún por cobrar (ADR 020) | Muestra **S-12 «Cobrar al mensajero»** hasta que se cobre; después, S-16 | §6.1 |
| D-D | Órdenes API en la bandeja | **No aplica.** [Seguro según el dueño] Las órdenes de `FACTURA_API` en la bandeja (estado 1) no existen en `FACTURA_DELIVERY` ni en `FACTURA_ENVIOS` hasta la Recepción (`sp_Api_Factura_Actualizar_Estado` las copia como `PENDIENTE`: tipo 2 → Domicilio, tipo 1 → Envío Nacional), y desde ahí siguen el flujo normal de su tipo. La bandeja (Facturas API) **no enlaza a la Ficha**. Sin regla especial | §5.2 (sin `'A'`), §6.1, §7.3 |
| D-E | Alcance de lectura de la Ficha | **La Ficha respeta el permiso de consulta de cada tipo**: Domicilio exige `FACTURA_DELIVERY_CONSULTAR`, Envío Nacional `FACTURA_ENVIOS_CONSULTAR`, además de `FICHA_ORDEN`. Sin él: 403 y el número **no es clicable** para ese tipo | §5.3, §6.3, §7.3 |

---

## 1. Contexto

### 1.1 Historias cubiertas
HU-1 a HU-12 de la spec (Must: 1, 2, 3, 4, 5, 6, 7, 10, 11; Should: 8, 9, 12). Fuera: portal de empresas, app del mensajero, buscador F1-1 (PA-9 y D-B: cuando exista, resolverá el número a id interno y llamará a `SLS_Ficha.abrir`), bandeja Facturas API (D-D).

### 1.2 Hechos que condicionan el diseño

| # | Hecho | Fuente | Certeza |
|---|---|---|---|
| H1 | Los permisos internos son columnas `BIT` de `USUARIOS_RESTRINCIONES` (una fila por usuario de `USUARIOS`). Interno = sesión tipo `Interno`; empresas en `USUARIOS_EMPRESA`; mensajeros en `DELIVERY` | `CN_Usuarios`, `BaseController.EsInterno` | [Seguro] |
| H2 | La única redefinición vigente de `sp_Usuarios_Restricciones/_Consultar/_Insertar/_Modificar` es la de la 031, con parámetros opcionales al final (`NULL` = conservar) | grep de migraciones | [Seguro] |
| H3 | `Usuario.js` lee y guarda todas las casillas con id `R.<COLUMNA>`: una casilla nueva solo necesita la columna, la propiedad y el `<input>` | `Usuario.js:123,151` | [Seguro] |
| H4 | El número de la Consulta de Domicilio es `WAPanel.numeroFactura(row)` con `data-wa-traza`; un manejador delegado abre el Historial | `WA_Panel.js:70-73,500` | [Seguro] |
| H5 | La clave de una orden es `(tipo, CODIGO_ID)`. Algunas tablas (Recepción, listas de Asignación, Recibir dinero, almacén, cierre) pintan el número sin `CODIGO_ID` visible en el JS; pueden traer otro id interno (`ASIGNACION_ID`) o no traer ninguno | renderizadores de §7.3 | [Seguro] en Consulta, Sin coordinar, Listas; [Probable] en el resto (B-0) |
| H6 | Coordinación (Completar datos, Atención resuelta, Marcar gestionada) vive dentro del modal Historial; Sin coordinar tiene sus propios modales privados | `WA_Panel.js:361-449`, `WA_Sin_Coordinar_Vista.js:492-640` | [Seguro] |
| H7 | Lanzadores públicos existentes: `WAPagoMetodoPanel.abrirPorCodigo`, `WAPagoMetodoPanel.abrirSiLlegoPorCodigo`, `WAPagosPanel.abrir`, `SLS_DevolverOrden.abrir`, `HA_Almacen_Abrir(modo, nFactura)`, `WAPanel.abrirTraza(id, opciones)`, `SLS_Abrir_Modulo(mod, extra)` | archivos citados | [Seguro] |
| H8 | Permisos actuales de las acciones: ver §6.2 | controladores y `PermisosPanelBot` | [Seguro] |
| H9 | La liquidación se enlaza por `FACTURA_DELIVERY.NLIQUIDACION` → `ENTREGA_LIQUIDACION.ID_LIQUIDACION` | tablas | [Probable]: B-0 confirma la limpieza al anular y el equivalente en `FACTURA_ENVIOS` |
| H10 | Bootstrap 5 no apila modales de forma fiable; el proyecto ya resuelve «cerrar uno y reabrir al volver» (`WAListasRuta.cerrarParaTraza`, `traza.alCerrar`) | `WA_Panel.js:177,319` | [Seguro] |
| H11 | Libres: errores 51451–51469; migración 066 | grep | [Seguro] en el worktree |
| H12 | Las órdenes API solo existen como Domicilio/Nacional tras la Recepción (D-D); su Historial de bandeja se une al de la orden destino como hoy (`WA_Panel.cargarApi`) | dueño, `WA_Panel.js` | [Seguro] / [Probable] el enlace destino → API (B-0) |

---

## 2. Decisión

### 2.1 Resumen
1. **Migración 066** (esquema de permisos + SP de **solo lectura**): 2 casillas nuevas con asignación inicial repetible, los 4 SP de usuarios redefinidos sobre el cuerpo de la 031, 4 SP de lectura de la Ficha y, solo si B-0 lo exige, la columna de id interno añadida al final de los SP de lista que no la devuelven (§5.1 fila 13). Ningún SP, trigger, función o tabla de escritura de órdenes, dinero, devoluciones o bot cambia.
2. **Servidor**: `OrdenController` (nuevo, `BaseController`, `[ValidarSesion]`) con 6 GET de solo lectura por `(tipo, codigoId)`; `CN_Orden_Ficha` compone; `ReglasFichaOrden` (pura) calcula «Siguiente paso» y acciones; `TextosFicha` es la fuente única de los textos T-F (sin T-F41).
3. **Interfaz**: 3 JS nuevos en `Js/Orden/` cargados en `_Layout` + 1 CSS; helper `SLS_Ficha.numero(ref, htmlActual)` que cada tabla usa para pintar el número: con P-1 y consulta del tipo abre la Ficha; si no, devuelve exactamente el HTML de hoy. La Ficha convive con el Historial (PA-4).

### 2.2 Componentes

```mermaid
flowchart LR
    subgraph Navegador
        T[Tablas del panel<br/>SLS_Ficha.numero tipo+id] -->|clic data-sls-ficha| F[Orden_Ficha.js<br/>modal-xl / fullscreen-lg-down]
        F --> V[Orden_Ficha_Vista.js<br/>HTML puro UMD]
        F --> A[Orden_Ficha_Acciones.js<br/>registro clave → lanzador]
        A --> M1[WAPagoMetodoPanel<br/>Corregir método · sí llegó]
        A --> M2[WAPagosPanel<br/>Confirmar · No recibida · Incidencia]
        A --> M3[WAPanel.abrirTraza<br/>Completar · Atención · Gestionada]
        A --> M4[SLS_DevolverOrden · HA_Almacen_Abrir<br/>Devoluciones]
        A --> M5[SLS_Abrir_Modulo<br/>Recepción · Asignación · Recibir dinero]
    end
    subgraph Servidor
        F -->|GET Orden/Ficha?tipo&codigoId| C[OrdenController]
        F -->|GET pestañas| C
        C --> N[CN_Orden_Ficha]
        N --> R[ReglasFichaOrden<br/>Siguiente paso + acciones]
        N --> P[PermisosFicha · PermisosPanelBot<br/>ReglasCierre · ReglasDevolucion · ReglasTransferencia]
        N --> D[CD_Orden_Ficha] --> S[(sp_Orden_Ficha*<br/>solo lectura)]
        N --> W[CN_WhatsAppBot<br/>Traza · Historial_Envio/Api · OrdenEstados]
    end
    M1 & M2 & M3 & M4 -->|hidden.bs.modal| F
```

### 2.3 Secuencia de apertura y refresco

```mermaid
sequenceDiagram
    autonumber
    participant U as Interno con P-1 y consulta del tipo
    participant T as Tabla de origen
    participant F as Orden_Ficha.js
    participant C as OrdenController
    participant N as CN_Orden_Ficha
    participant S as sp_Orden_Ficha
    U->>T: clic en «F-001234»
    T->>F: SLS_Ficha.abrir({tipo, codigoId}, {opener})
    F->>C: GET /Orden/Ficha?tipo=D&codigoId=123
    C->>C: EsInterno && FICHA_ORDEN && consulta del tipo, si no 403
    C->>N: Ficha(tipo, codigoId, permisos)
    N->>S: @TIPO, @CODIGO_ID
    S-->>N: foto (datos + bloqueos de las funciones de cada acción)
    N->>N: ReglasFichaOrden: situación S-xx, acciones visibles/habilitadas/motivo, sello
    N-->>C: respuesta
    C-->>F: JSON
    F->>C: GET /Orden/Ficha_Linea_Tiempo (en paralelo)
    U->>F: «Corregir método»
    F->>F: guarda estado y oculta la Ficha
    F->>F: WAPagoMetodoPanel.abrirPorCodigo(...)
    Note over F: al cerrarse el modal de la acción (hidden.bs.modal)
    F->>C: GET /Orden/Ficha (recarga) y reabre la Ficha en la misma pestaña
    F->>F: sello distinto → marca «la orden cambió»
    U->>F: Cerrar / Esc
    F->>T: si cambió: evento slsOrdenCambiada → la tabla se recarga sin perder página
```

### 2.4 Archivos

**Crear**
- `mssql_database/Migrations/066_ficha_orden.up.sql`, `066_ficha_orden.down.sql`
- `Tests/Referencias/sp_Usuarios_Restricciones.pre066.sql`, `sp_Usuarios_Consultar.pre066.sql`, `sp_Usuarios_Insertar.pre066.sql`, `sp_Usuarios_Modificar.pre066.sql` (= cuerpos 031) y, si aplica §5.1 fila 13, un `<sp>.pre066.sql` por cada SP de lista ampliado
- `mssql_database/tests/066_ficha_orden_casos.sql`, `066_ficha_orden_paridad.sql`, `066_ficha_orden_previa.sql`
- `Tests/Ficha/Integracion/migracion_066.ps1`
- `CapaEntidad/Orden/Orden_Ficha.cs`, `CapaEntidad/Orden/Orden_Ficha_Foto.cs`
- `CapaDatos/CD_Orden_Ficha.cs`
- `CapaNegocio/Orden/ReglasFichaOrden.cs`, `TextosFicha.cs`, `PermisosFicha.cs`, `CN_Orden_Ficha.cs`
- `CapaPresentacionAdmin/Controllers/OrdenController.cs`
- `CapaPresentacionAdmin/Js/Orden/Orden_Ficha_Vista.js`, `Orden_Ficha.js`, `Orden_Ficha_Acciones.js`
- `CapaPresentacionAdmin/CSS/Orden/Orden_Ficha.css`
- Pruebas: `Tests/Ficha/*.cs`, `Tests/Ficha/*.test.js` (§9)

**Modificar** (sin cambiar comportamiento para quien no tiene P-1)
- `CapaEntidad/Usuario_Restricciones.cs`, `CapaEntidad/Usuario.cs` (+2 propiedades)
- `CapaDatos/CD_Usuario.cs` (+2 parámetros en Insertar/Modificar)
- `Views/Usuario/_Usuario_Procesos.cshtml` (+2 casillas), `Js/Usuario/Usuario.js` (P-1 marcada por defecto al crear)
- `Views/Shared/_Layout.cshtml` (scripts + `window.SLS_FICHA`), `Views/Shared/_ConfiguracionRutas.cshtml` (rutas `orden_ficha`)
- Enganche del número (§7.3): `WA_Panel.js`, `WA_Listas.js`, `WA_Sin_Coordinar.js`, `WA_Pagos.js`, `Home_A_F_D_Consulta.js`, `Home_A_F_E_Consulta.js`, `Home_A_F_D_Asignacion.js`, `Home_A_F_E_Asignacion.js`, `Home_Administrativo.js`, `Despacho/Recepcion.js`, `Caja_Recepcion.js`, `Caja_Recepcion_Transferencias.js`, `Cierre_Caja_Transferencias.js`, `Cierre_Caja_Trazabilidad.js`; y, donde falte el id (§5.1 fila 13), el DTO C# de esa lista
- Ganchos mínimos de lanzadores (§7.4): `WA_Panel.js`, `WA_Pagos.js`, `WA_Sin_Coordinar_Vista.js`, `WA_Listas_Ruta.js`, páginas destino de §7.5
- `.csproj` de las 4 capas
- `Js/Notas_Version.js`, `Js/Tutor.js`, `README.md`, runner `Tests/WhatsAppUnitTests.cs`
- **No se toca** `Factura_API.js` (D-D).

---

## 3. Decisión de stack visual y UI

| Ámbito | Decisión | Justificación |
|---|---|---|
| Librería de componentes | **Bootstrap 5.3.8 ya cargado** (`modal`, `nav-tabs`, `badge`, `alert`, `btn`). **No se autoriza ninguna librería nueva** | Stack obligatorio del `AGENTS.md`; bocetos E8 aprobados sobre Bootstrap; los modales a reutilizar son Bootstrap |
| Modal | `modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-lg-down` | `-lg-down` = pantalla completa por debajo de 992 px, el corte de HU-1 |
| Acordeón móvil | `<details>/<summary>` nativo en < 992 px; en ≥ 992 px las mismas cajas abiertas en fila | HV-FE-001: primitiva Baseline, sin JS de colapso, teclado y lector de pantalla nativos |
| Pestañas | `nav nav-tabs` con `role="tablist"` y flechas; en móvil `overflow-x: auto` + `scroll-snap-type: x` | Patrón accesible; desplazamiento nativo |
| Iconos | **Font Awesome 6 ya cargado** | Suite actual del panel |
| Gráficos | **Ninguno** | La Ficha no muestra métricas |
| Layout shell | **Sin cambios**: menú lateral y barra superior actuales; la Ficha es una capa modal | Restricción del dueño |
| Chips | `WAChips` y chips de `WA_Pago_Metodo`; nunca rojo ni verde en método/confirmación (RN-8) | HU-2 |
| Alternativa nativa descartada | `<dialog>` nativo | Convive mal con los modales Bootstrap de las acciones (foco, `backdrop`, Esc) (H10) |

**Autorización de dependencias:** ninguna instalación. `frontend-dev` usa solo lo ya cargado (Bootstrap 5.3.8, jQuery, Font Awesome 6, SweetAlert, DataTables).

---

## 4. Alternativas descartadas

| ID | Alternativa | Por qué se descarta |
|---|---|---|
| **A-1 (elegida)** | Lectura única `sp_Orden_Ficha` por id interno que reutiliza las funciones de bloqueo + regla pura C# + lanzadores existentes | Una ida al servidor (≤ 2 s), sin tocar escrituras, reglas comprobables |
| A-2 | Calcular «Siguiente paso» y acciones en JS con los datos de las tablas | Viola RF-4 y daría resultados distintos según la tabla (HU-1) |
| A-3 | Reescribir cada SP de acción para que llame a una función común `fn_Orden_Puede_<X>` | Redefine SP de dinero y devoluciones con alto riesgo y fuera de alcance; sustituida por la prueba de paridad RF-5 (§9.3). Deuda para F3 |
| A-4 | Componer la Ficha en el navegador con los endpoints actuales | 6–8 peticiones, permisos sueltos y reglas en el cliente |
| A-5 | Sustituir el Historial por la Ficha | Contradice PA-4 |
| A-6 | P-1 reutilizando `FACTURA_DELIVERY_CONSULTAR` | Contradice PA-4/PA-5; la consulta por tipo se exige **además** de P-1 (D-E) |
| A-7 | Tabla nueva de permisos por clave | Rompe el patrón vigente (H1/H3) |
| A-8 | Abrir por número de factura (+ empresa) con selector si hay varias | Descartada por el dueño (D-B): improbable con numeradores con prefijo; el id interno es exacto |

---

## 5. Contratos

### 5.1 Migración 066 (`066_ficha_orden.up.sql` / `.down.sql`)
Convenciones de la 062–065: UTF-8 con BOM, CRLF, sin `USE`, `GO` por lote, mismos `SET`, todo repetible.

| # | Objeto | Acción | Base | Contenido |
|---|---|---|---|---|
| 0 | Compuerta | nuevo | — | `THROW 51461` si falta la 065 (`fn_Caja_Transferencia_Si_Llego`), la 049 (`fn_Factura_Bloqueos_Asignacion` con regla 50), la 058 (`fn_Caja_Pago_Metodo`), la 042 (`fn_SLS_WA_DatosFaltantes`) o las columnas `CIERRE_CAJA*` de la 031 |
| 1 | `USUARIOS_RESTRINCIONES.FICHA_ORDEN` | nuevo | patrón `LEGADO` de la 031 | Lote A: `IF COL_LENGTH(...,'FICHA_ORDEN') IS NULL ALTER TABLE ... ADD FICHA_ORDEN BIT NULL;` · Lote B: `UPDATE ... SET FICHA_ORDEN = 1 WHERE FICHA_ORDEN IS NULL;` (todo interno, PA-4; la consulta por tipo sigue mandando, D-E) · Lote C: `ALTER COLUMN ... BIT NOT NULL` + `DF_USUARIOS_RESTRINCIONES_FICHA_ORDEN DEFAULT ((1))` si no existe |
| 2 | `USUARIOS_RESTRINCIONES.FICHA_LIQUIDACION` | nuevo | igual | Lote B: `SET FICHA_LIQUIDACION = CASE WHEN HOME_ADMINISTRATIVO = 1 OR FACTURACION = 1 THEN 1 ELSE 0 END WHERE FICHA_LIQUIDACION IS NULL` (**D-A**; B-0 confirma el nombre exacto de la columna de Facturación) · `DF ... DEFAULT ((0))` |
| 3 | `PRINT` | nuevo | — | «066: Ficha de la orden asignada a {n} usuarios internos; Ficha: ver liquidación a {m}.» |
| 4 | `sp_Usuarios_Restricciones` | redefinido | **031** (copia literal) | + `R.FICHA_ORDEN, R.FICHA_LIQUIDACION` al final del `SELECT` |
| 5 | `sp_Usuarios_Consultar` | redefinido | **031** | + `ISNULL(R.FICHA_ORDEN, 0) AS FICHA_ORDEN, ISNULL(R.FICHA_LIQUIDACION, 0) AS FICHA_LIQUIDACION` |
| 6 | `sp_Usuarios_Insertar` | redefinido | **031** | + `@FICHA_ORDEN BIT = NULL, @FICHA_LIQUIDACION BIT = NULL`; `INSERT` con `ISNULL(@FICHA_ORDEN, 1)`, `ISNULL(@FICHA_LIQUIDACION, 0)`; `LOG_EVENTOS` `PERMISO_FICHA` si alguna queda en 1 |
| 7 | `sp_Usuarios_Modificar` | redefinido | **031** | + los dos parámetros (`NULL` = conservar); `LOG_EVENTOS` `PERMISO_FICHA` con antes/después si cambian |
| 8 | `sp_Orden_Ficha` | nuevo | — | §5.2 (solo lectura) |
| 9 | `sp_Orden_Ficha_Pago` | nuevo | — | §5.2 |
| 10 | `sp_Orden_Ficha_Entrega` | nuevo | — | §5.2 |
| 11 | `sp_Orden_Ficha_Liquidacion` | nuevo | — | §5.2 |
| 12 | Poscondición | nuevo | — | `THROW 51461` si falta una columna o un SP, o si el texto de algún `sp_Orden_Ficha*` contiene `INSERT INTO dbo.`, `UPDATE dbo.`, `DELETE`, `MERGE`, `sp_getapplock` o `EXEC dbo.sp_` |
| 13 | SP de lista sin id interno (solo los que B-0 identifique) | redefinido | cuerpo vigente (copia literal, con `pre066`) | **Solo** se añade al final del `SELECT` la columna `CODIGO_ID` (o el id que corresponda) para que la tabla pueda abrir la Ficha por id (D-B). Ningún otro cambio; prueba estática de «copia + 1 columna». Si una lista no puede darlo sin tocar lógica, su número **no** se hace clicable en F2-1 y se anota |

**`down` de la 066:** restaura los SP redefinidos desde `Tests/Referencias/*.pre066.sql`, `DROP` de los 4 `sp_Orden_Ficha*`, de los dos `DF_` y de las dos columnas; `PRINT` de cuántos usuarios tenían cada casilla en 1. Compuerta `THROW 51462` solo si las columnas tienen dependencias fuera de los objetos de la 066.

**Repetible:** una segunda pasada del `up` no cambia nada (`WHERE ... IS NULL` vacío; `CREATE OR ALTER`). Lo que un administrador desmarque después no se vuelve a marcar.

[Probable] La carpeta `mssql_database/Store Procedure/` es una exportación histórica: no se edita.

### 5.2 SP de lectura

Reglas comunes: `SET NOCOUNT ON;` sin pistas de bloqueo, sin escrituras, sin datos de otras órdenes. `@TIPO` fuera de `('D','E')` o `@CODIGO_ID < 1` → `THROW 51110`. **No hay entrada por número de factura** (D-B) ni tipo `'A'` (D-D).

```sql
-- Contrato (no es la implementación)
CREATE OR ALTER PROCEDURE dbo.sp_Orden_Ficha
    @TIPO CHAR(1),     -- 'D' Domicilio (FACTURA_DELIVERY) · 'E' Envío Nacional (FACTURA_ENVIOS)
    @CODIGO_ID INT     -- id interno de la orden
-- RS1 (0 o 1 fila): la foto (§5.2.1). 0 filas → NO_EXISTE en C#.
```

[Probable] Si una tabla solo dispone de `ASIGNACION_ID`, el JS no llama con él: B-0 decide entre añadir `CODIGO_ID` a esa lista (§5.1 fila 13) o resolverlo en el propio SP de lista. La Ficha solo acepta `(tipo, codigoId)`.

#### 5.2.1 Columnas de RS1 (`Orden_Ficha_Foto`)

| Grupo | Columnas | Origen (reutilizado) |
|---|---|---|
| Identidad | `TIPO`, `CODIGO_ID`, `NFACTURA`, `EMPRESA_ID`, `EMPRESA`, `ORIGEN_API_ID` (id de `FACTURA_API` si la orden vino por API, para unir su Historial) | tabla del tipo; enlace API (B-0) |
| Estado guardado | `ESTADO_TEXTO` (sin renombrar), `ESTADO_RECEPCION`, `RECIBIDA_FECHA` | tabla del tipo |
| Asignación vigente | `ASIGNACION_ID`, `ASIGNACION_ESTADO`, `MENSAJERO_ID`, `MENSAJERO` | `DELIVERY_ASIGNACION` + `DELIVERY` |
| Devolución | `DEVOLUCION_ID`, `DEVOLUCION_ESTADO` | `fn_Devolucion_Abierta` (048) |
| Bloqueos de Ruta | `ASIGNAR_BLOQUEO`, `ASIGNAR_MENSAJE`, `QUITAR_BLOQUEO`, `QUITAR_MENSAJE` | `TOP (1) ... ORDER BY PRIORIDAD` de `fn_Factura_Bloqueos_Asignacion(@NF, tipo, '1' / '2')` (049) |
| Pago | `METODO`, `METODO_ID`, `TR_ID`, `TR_ESTADO` (`P/C/N`), `NO_CORREGIBLE`, `TRANSFERENCIA_P_ID`, `INCIDENCIA_ID`, `SI_LLEGO_PUEDE`, `SI_LLEGO_BLOQUEO`, `SI_LLEGO_TRANSFERENCIA_ID`, `PAGO_APLICADO` | `fn_Caja_Pago_Metodo` (062), `fn_Caja_Transferencia_Por_Confirmar` (043), `CAJA_PAGO_INCIDENCIA` (058), `fn_Caja_Transferencia_Si_Llego` (065), `fn_Orden_Pago_Aplicado` (062) |
| Caja | `RECIBIDA_CAJA`, `POR_COBRAR_CAJA` (la orden está hoy en el conjunto de `fn_Caja_Recepcion_Ordenes`, incluida la `DEVUELTA AL COMERCIO` con pago aplicado del ADR 020), `RECEPCION_ID`, `RECEPCION_HOY`, `RECEPCION_CON_CIERRE` | `CAJA_RECEPCION_ORDEN`, `fn_Caja_Recepcion_Ordenes`, `fn_Cierre_Caja_Hoy()` |
| Bot | `CONVERSACION_ESTADO`, `ATENCION_ID`, `DATOS_FALTANTES`, `SIN_WHATSAPP`, `SIN_COORDINAR`, `BOT_PAUSABLE` | `SLS_WA_*`, `fn_SLS_WA_DatosFaltantes` (042); condiciones copiadas con cita |
| Entrada | `RECIBIBLE` (copia de `sp_Recepcion_Recibir` 004), `EDITABLE` (regla 055, #258), `DEVOLVIBLE_EMPRESA` (regla 050) | copia literal con cita |
| Liquidación | `LIQUIDACION_ID`, `LIQUIDACION_FECHA` | `NLIQUIDACION` → `ENTREGA_LIQUIDACION` |
| Sello | `SELLO CHAR(64)` | `HASHBYTES('SHA2_256', CONCAT(...columnas anteriores...))` en minúsculas |

[Probable] Para `'E'` las columnas de pago, caja y bot salen `NULL`/0 (PA-7).

#### 5.2.2 SP de pestañas (`@TIPO`, `@CODIGO_ID`)
- `sp_Orden_Ficha_Pago`: métodos de `CAJA_PAGO_METODO` (con `ORIGEN`, montos, reemplazos, motivo, quién y cuándo), transferencias `CAJA_TRANSFERENCIA`, vínculos `CAJA_TRANSFERENCIA_SI_LLEGO`, incidencias, eventos de pago aplicado, comprobantes (id y fecha). Sin totales del día ni de otras órdenes.
- `sp_Orden_Ficha_Entrega`: asignaciones, entrega (fecha y autor de E. CLIENTE / E. TERMINAL), devoluciones (motivo, fotos, estado con `fn_Devolucion_Estado_Texto`, recepción en almacén, entrega al comercio).
- `sp_Orden_Ficha_Liquidacion`: `ID_LIQUIDACION`, `FECHA_REGISTRO`, generada por, `ESTADO_FACTURACION`, factura SLS asociada y su estado. Sin montos.

«Datos y conversación» no tiene SP nuevo: usa `TrazaAsync` / `HistorialEnvioAsync`.

### 5.3 Endpoints (`OrdenController`, todos `[HttpGet]`, `SinCache()`)

**Entrada común a E1–E6:** `tipo` ∈ {`D`,`E`} y `codigoId` entero > 0. No se acepta número de factura (D-B).

**Control común (antes de leer la base), `PermisosFicha.PuedeAbrir(tipo, permisos)`:**
`EsInterno()` **y** `FICHA_ORDEN` **y** consulta del tipo (`D` → `FACTURA_DELIVERY_CONSULTAR`, `E` → `FACTURA_ENVIOS_CONSULTAR`) (D-E). Si falla → **403** sin cuerpo. Errores de negocio en HTTP 200 `{ success:false, codigo, message }`.

**E1. `GET /Orden/Ficha?tipo&codigoId`**
```json
{
  "request": {
    "type": "object",
    "required": ["tipo", "codigoId"],
    "properties": {
      "tipo": { "enum": ["D", "E"] },
      "codigoId": { "type": "integer", "minimum": 1 }
    },
    "additionalProperties": false
  },
  "response200": {
    "type": "object", "required": ["success", "data"],
    "properties": {
      "success": { "const": true },
      "data": {
        "type": "object",
        "required": ["orden", "sello", "cabecera", "grupos", "pestanas"],
        "properties": {
          "orden": { "type": "object", "properties": { "tipo": { "enum": ["D", "E"] }, "codigoId": { "type": "integer" }, "nFactura": { "type": "string" }, "empresaId": { "type": "integer" }, "origenApiId": { "type": ["integer", "null"] }, "asignacionId": { "type": ["integer", "null"] } } },
          "sello": { "type": "string", "pattern": "^[0-9a-f]{64}$" },
          "cabecera": {
            "type": "object",
            "properties": {
              "titulo": { "type": "string", "description": "T-F01" },
              "empresa": { "type": "string" },
              "tipo": { "enum": ["Domicilio", "Nacional"] },
              "estado": { "type": "string", "description": "ESTADO_TEXTO guardado, sin renombrar" },
              "bot": { "type": ["object", "null"], "description": "fila BotOrdenEstado de Orden_Estados; null en Nacional (T-F07)" },
              "metodo": { "enum": ["E", "T", "M", "S", null] },
              "transferencia": { "enum": ["P", "C", "N", null] },
              "incidencia": { "type": "boolean" },
              "mensajero": { "type": ["string", "null"], "description": "null → T-F05" },
              "liquidacion": { "type": ["object", "null"], "properties": { "numero": { "type": ["integer", "null"] }, "fecha": { "type": ["string", "null"] }, "texto": { "type": "string", "description": "T-F03 o T-F04" } }, "description": "ausente sin P-2" }
            }
          },
          "siguientePaso": {
            "type": ["object", "null"],
            "properties": {
              "situacion": { "pattern": "^S-(0[1-9]|1[0-8])$" },
              "texto": { "type": "string", "description": "T-F11 a T-F28 ({mensajero} resuelto en S-07)" },
              "acciones": { "type": "array", "maxItems": 2, "items": { "type": "string" } },
              "requiereOtroPermiso": { "type": "boolean", "description": "true → T-F31 sin botones" }
            }
          },
          "grupos": {
            "type": "array",
            "items": {
              "type": "object",
              "properties": {
                "clave": { "enum": ["ENTRADA", "COORDINACION", "RUTA", "PAGO", "CAJA", "DEVOLUCION", "EMPRESA"] },
                "titulo": { "type": "string" },
                "acciones": {
                  "type": "array", "minItems": 1,
                  "items": {
                    "type": "object", "required": ["clave", "texto", "habilitada", "lanzador"],
                    "properties": {
                      "clave": { "type": "string" },
                      "texto": { "type": "string", "description": "texto actual de la acción (PA-12)" },
                      "habilitada": { "type": "boolean" },
                      "motivo": { "type": ["string", "null"], "description": "T-F50 a T-F80 si habilitada = false" },
                      "lanzador": {
                        "type": "object",
                        "properties": {
                          "tipo": { "enum": ["modal", "pantalla", "enlace"] },
                          "destino": { "type": "string" },
                          "parametros": { "type": "object", "description": "ids que pide el modal actual: codigoId, asignacionId, transferenciaId, incidenciaId, devolucionId, metodoIdActual, nFactura, empresaId" }
                        }
                      }
                    }
                  }
                }
              }
            }
          },
          "pestanas": { "type": "array", "items": { "enum": ["LINEA", "PAGO", "ENTREGA", "DATOS", "LIQUIDACION"] } }
        }
      }
    }
  },
  "responseError": {
    "success": false,
    "codigo": "VALIDACION | NO_EXISTE | ERROR",
    "message": "texto para el usuario (NO_EXISTE = T-F40)"
  },
  "errores_http": { "403": "no interno, sin sesión, sin FICHA_ORDEN o sin la consulta del tipo (D-E)" }
}
```

**E2. `GET /Orden/Ficha_Linea_Tiempo?tipo&codigoId`** → `{ success, data, plazoOrdenH }` con el **mismo objeto** que hoy devuelven `Traza` (`D`) / `Historial_Envio` (`E`); si `ORIGEN_API_ID` no es nulo, se une en el servidor el Historial de la bandeja (`HistorialApiAsync`) como hace hoy `WA_Panel.cargarApi`. Control común.

**E3. `GET /Orden/Ficha_Pago?tipo=D&codigoId`** → `{ success, data: { metodos[], transferencias[], siLlego[], incidencias[], pagoAplicado[], comprobantes[], cobros[] | null } }`. Además del control común, P-3 = `EsAdministrador() || FACTURA_DELIVERY_ASIGNAR || CIERRE_CAJA` (si no, 403). `cobros` = `Trazabilidad_Orden` solo si `EsAdministrador()` (PA-6). `tipo = 'E'` → `VALIDACION` (PA-7).

**E4. `GET /Orden/Ficha_Entrega?tipo&codigoId`** → `{ success, data: { asignaciones[], entrega | null, devoluciones[] } }`. Control común.

**E5. `GET /Orden/Ficha_Datos?tipo&codigoId`** → `{ success, data: { cabecera, mensajes[] } }` desde `TrazaAsync` / `HistorialEnvioAsync`. Control común.

**E6. `GET /Orden/Ficha_Liquidacion?tipo&codigoId`** → `{ success, data: { liquidacion | null } }`. Control común + P-2, si no 403.

Validación C# (`ReglasFichaOrden.ValidarReferencia`, antes de la base): `tipo` en lista cerrada (mayúsculas), `codigoId > 0`; fallo → `VALIDACION`. Todo con parámetros Dapper.

Rutas en `_ConfiguracionRutas.cshtml`: `API_URLS.orden_ficha = { ficha, lineaTiempo, pago, entrega, datos, liquidacion }`. `_Layout.cshtml`: `window.SLS_FICHA = { domicilio: interno && FICHA_ORDEN && FACTURA_DELIVERY_CONSULTAR, nacional: interno && FICHA_ORDEN && FACTURA_ENVIOS_CONSULTAR, liquidacion: interno && FICHA_LIQUIDACION }` (solo decide qué se pinta; el servidor vuelve a comprobar).

### 5.4 Errores
| N.º | Uso |
|---|---|
| 51110 | validación en los SP de lectura (reutilizado) |
| 51451 | la orden no existe (solo en los SP de pestañas `sp_Orden_Ficha_Pago/Entrega/Liquidacion`; E1 devuelve 0 filas y el servidor responde `NO_EXISTE`) |
| 51461 | compuertas y poscondición del `up` de la 066 |
| 51462 | compuerta del `down` |

Códigos JSON: `VALIDACION`, `NO_EXISTE`, `ERROR` (sin `AMBIGUA`, D-B).

---

## 6. Reglas calculadas en el servidor

### 6.1 «Siguiente paso» (`ReglasFichaOrden.SiguientePaso(foto)`)
Función pura: evalúa las 18 situaciones en el orden aprobado (PA-8) y devuelve la primera que cumple.

| Prec. | Id | Predicado sobre la foto | Principal · secundaria |
|---|---|---|---|
| 1 | S-11 | `INCIDENCIA_ID != null` | `INCIDENCIA_REVISAR` |
| 2 | S-10 | `ESTADO = 'E. CLIENTE' && TRANSFERENCIA_P_ID != null` | `PAGO_CONFIRMAR` · `PAGO_NO_RECIBIDA` |
| 3 | S-06 | `ESTADO = 'ASIGNADA' && DEVOLUCION_ESTADO = 'POR REVISAR'` | `DEV_ACEPTAR` · `DEV_RECHAZAR` |
| 4 | S-08 | `DEVOLUCION_ESTADO = 'PENDIENTE ALMACEN'` ¹ | `RECIBIR_ALMACEN` |
| 5 | S-04 | `ESTADO = 'PENDIENTE' && ATENCION_ID != null` | `ATENCION_RESUELTA` |
| 6 | S-03 | `ESTADO = 'PENDIENTE' && (DATOS_FALTANTES != '' || SIN_WHATSAPP)` | `COMPLETAR_DATOS` |
| 7 | S-02 | `ESTADO = 'DESPACHADA'` | `RECIBIR_PAQUETE` |
| 8 | S-05 | `ESTADO = 'PENDIENTE'` | `ASIGNAR` |
| 9 | S-09 | `ESTADO = 'EN ALMACEN'` | `ASIGNAR` · `DEVOLVER_COMERCIO` |
| 10 | S-12 | `(ESTADO = 'E. CLIENTE' || (ESTADO = 'DEVUELTA AL COMERCIO' && PAGO_APLICADO)) && POR_COBRAR_CAJA` (**D-C**) | `RECIBIR_COBRO` |
| 11 | S-17 | `TIPO = 'E' && ESTADO = 'ASIGNADA'` | `IR_ASIGNACION_NACIONAL` (pantalla) |
| 12 | S-07 | `TIPO = 'D' && ESTADO = 'ASIGNADA'` | — (texto con `{mensajero}`) |
| 13 | S-01 | `ESTADO = 'FACTURADA'` | — |
| 14 | S-13 | `ESTADO = 'RECIBIDA' && LIQUIDACION_ID == null` | — |
| 15 | S-15 | `ESTADO = 'DEVUELTA'` | — |
| 16 | S-14 | `ESTADO = 'RECIBIDA' && LIQUIDACION_ID != null` | — |
| 17 | S-16 | `ESTADO IN ('ANULADA','DEVUELTA AL COMERCIO')` (la devuelta con cobro pendiente ya cayó en S-12) | — |
| 18 | S-18 | `TIPO = 'E' && ESTADO = 'E. TERMINAL'` | — |

¹ [Seguro] `PENDIENTE ALMACEN` es estado de `DELIVERY_DEVOLUCION`; la orden está `ASIGNADA` (ADR 018).

[Probable] `E. CLIENTE` ya cobrada en caja pero aún sin `RECIBIDA`: no cumple S-12 (`POR_COBRAR_CAJA = 0`); B-0 confirma si ese estado existe tras el cobro (hoy el cobro pasa la orden a `RECIBIDA`). Defensa: si ningún predicado cumple (estado no previsto), `siguientePaso = null` y el bloque no se muestra; la prueba de catálogo vigila que los estados reales de producción caigan todos en una situación. Con D-D no hay caso API especial.

Después, por usuario: las acciones de la situación se filtran con §6.2. Si alguna es visible y habilitada se envían sus claves; si la situación tiene acción pero el usuario no tiene permiso para ninguna → `acciones = []`, `requiereOtroPermiso = true` (T-F31).

### 6.2 Acciones (`ReglasFichaOrden.Acciones(foto, permisos)`)
Visibilidad = permiso actual de la acción y que aplique al tipo (PA-7: en Nacional se ocultan bot, pago, caja y devolución). Habilitación = predicado tomado de la misma función o condición que usa la acción al ejecutarse.

| Grupo | Clave · texto actual | Visible si (permiso actual) | Habilitada si (estado) | Motivo | Lanzador |
|---|---|---|---|---|---|
| Entrada | `RECIBIR_PAQUETE` · Recibir | `CARGAR_FACTURAS` | `RECIBIBLE` | T-F50 | pantalla Recepción |
| Entrada | `EDITAR` · Editar | permiso actual de Inicio E. [Probable, B-0] | `EDITABLE` (055) | T-F52 | pantalla Inicio E. |
| Entrada | `DEVOLVER_EMPRESA` · Devolver | permiso actual de `Factura_*_Devolver_Lote` [Probable, B-0] | `DEVOLVIBLE_EMPRESA` (050) | T-F53 | modal `SLS_DevolverOrden.abrir` |
| Coordinación | `COMPLETAR_DATOS` · Completar datos | `FACTURA_DELIVERY_MODIFICAR` | `DATOS_FALTANTES != ''` o `SIN_WHATSAPP` | T-F54 | `WAPanel.abrirTraza(..., { enfocar: "completar" })` |
| Coordinación | `ATENCION_RESUELTA` · Marcar atención resuelta | `FACTURA_DELIVERY_ASIGNAR` | `ATENCION_ID != null` | T-F55 | `WAPanel.abrirTraza(..., { enfocar: "resolver" })` |
| Coordinación | `MARCAR_GESTIONADA` · Marcar como gestionada | `FACTURA_DELIVERY_ASIGNAR` | `SIN_COORDINAR` | T-F56 | `WAPanel.abrirTraza(..., { enfocar: "gestionar" })` |
| Coordinación | `CONTACTAR` · Contactar | `FACTURA_DELIVERY_ASIGNAR` | celular válido | T-F57 | `WASinCoordinarVista.abrirContactar` |
| Coordinación | `PAUSAR_BOT` · Pausar el bot | `FACTURA_DELIVERY_ASIGNAR` | `BOT_PAUSABLE` | T-F58 | `WAListasRuta.abrirPausar` |
| Ruta | `ASIGNAR` · Asignar | `FACTURA_DELIVERY_ASIGNAR` / `FACTURA_ENVIOS_ASIGNAR` | D: `ESTADO IN ('PENDIENTE','EN ALMACEN') && ASIGNACION_ID == null && ASIGNAR_BLOQUEO == null`; E: `PENDIENTE` | T-F59 o `ASIGNAR_MENSAJE` | pantalla Asignación |
| Ruta | `QUITAR` · Quitar | `FACTURA_DELIVERY_QUITAR` / `FACTURA_ENVIOS_QUITAR` | `ASIGNACION_ID != null && QUITAR_BLOQUEO == null` | T-F70 o `QUITAR_MENSAJE` | pantalla Asignación |
| Pago | `CORREGIR_METODO` · Corregir método de pago | todo interno | `METODO != null && NO_CORREGIBLE == null` | T-F71 | `WAPagoMetodoPanel.abrirPorCodigo` |
| Pago | `PAGO_CONFIRMAR` / `PAGO_NO_RECIBIDA` | `PermisosPanelBot.Puede(PagoConfirmar)` | `TRANSFERENCIA_P_ID != null` | T-F72 | `WAPagosPanel.abrir({ codigoId })` |
| Pago | `INCIDENCIA_REVISAR` · Revisar | `PagoIncidenciaResolver` | `INCIDENCIA_ID != null` | T-F73 | `WAPagosPanel.abrir({ codigoId, pestana: "incidencias" })` |
| Pago | `SI_LLEGO` · La transferencia sí llegó | `ReglasTransferencia.PuedeConfirmar` | `SI_LLEGO_PUEDE` | T-F74 | `WAPagoMetodoPanel.abrirSiLlegoPorCodigo` (`DONDE = 'HISTORIAL'`) |
| Caja | `RECIBIR_COBRO` · Recibir | `ReglasCierre.PuedeRecibirDinero` | `POR_COBRAR_CAJA && TRANSFERENCIA_P_ID == null && INCIDENCIA_ID == null` (incluye la devuelta con pago aplicado, D-C) | T-F75 / T-F76 | pantalla Recibir dinero con la orden buscada |
| Caja | `ANULAR_COBRO` · Anular cobro | `ReglasCierre.PuedeOperar` | `RECEPCION_HOY && !RECEPCION_CON_CIERRE` | T-F77 | pantalla Recepciones de hoy |
| Devolución | `DEV_ACEPTAR` / `DEV_RECHAZAR` | `EsAdministrador()` | `DEVOLUCION_ESTADO = 'POR REVISAR'` | T-F78 | modal actual de la Consulta (#231) |
| Devolución | `RECIBIR_ALMACEN` · Recibir en almacén | `PuedeRecibirAlmacen` | `DEVOLUCION_ESTADO = 'PENDIENTE ALMACEN'` | T-F79 | `HA_Almacen_Abrir("recibir", nf)` |
| Devolución | `DEVOLVER_COMERCIO` · Devolver al comercio | `EsAdministrador()` | `ESTADO = 'EN ALMACEN'` | T-F80 | `HA_Almacen_Abrir("comercio", nf)` [Probable] |
| Empresa | `IR_LIQUIDACION` · Ir a Liquidación | P-2 | siempre | — | enlace a la pantalla actual |

Notas:
- [Seguro] Correcciones informativas a la columna «Permiso» de la spec §5 (manda el permiso real): Recibir paquete = `CARGAR_FACTURAS`; Recibir en almacén = `PuedeRecibirAlmacen`; Completar datos = `FACTURA_DELIVERY_MODIFICAR`.
- Las acciones que abren el Historial ya no necesitan comprobar `FACTURA_DELIVERY_CONSULTAR` aparte: es condición para abrir la Ficha de Domicilio (D-E).
- Un grupo sin acciones visibles no se envía (HU-4). Orden de grupos y acciones fijo.
- RF-5: donde la condición vive dentro de un SP de escritura, `sp_Orden_Ficha` la copia literal con cita archivo:línea y la prueba de paridad (§9.3) ejecuta la acción real.

### 6.3 Permisos de la Ficha (`PermisosFicha`)

| Id | Casilla (T-F90) | Columna | Controla | Asignación inicial (066) | Nuevos usuarios |
|---|---|---|---|---|---|
| P-1 | Ficha de la orden | `FICHA_ORDEN` | E1–E6 y el número clicable, **siempre junto con la consulta del tipo** (D-E) | todo interno | marcada por defecto |
| P-2 | Ficha: ver liquidación | `FICHA_LIQUIDACION` | E6, chip de liquidación, `IR_LIQUIDACION` | `HOME_ADMINISTRATIVO` o `FACTURACION` (**D-A**) | desmarcada |
| P-3 | (sin casilla) | — | E3 | `EsAdministrador() || FACTURA_DELIVERY_ASIGNAR || CIERRE_CAJA` | — |

`PermisosFicha.PuedeAbrir(tipo, p) = EsInterno && p.FICHA_ORDEN && (tipo == 'D' ? p.FACTURA_DELIVERY_CONSULTAR : p.FACTURA_ENVIOS_CONSULTAR)`. Tras guardar un usuario, `BaseController.InvalidarPermisos` hace efectivo el cambio.

---

## 7. Interfaz

### 7.1 Módulos
- **`Orden_Ficha_Vista.js`** (UMD puro, `node --test`): `htmlModal()`, `htmlCabecera(d)`, `htmlSiguientePaso(sp, acciones)`, `htmlGrupos(grupos, { movil })`, `htmlPestanas(lista, activa)`, `htmlPago(d)`, `htmlEntrega(d)`, `htmlDatos(d)`, `htmlLiquidacion(d)`, `htmlNumero(ref, htmlActual, puede)`. Todo texto por `WAChips.esc`. Nunca construye «Pagada»/«Pago: Pendiente».
- **`Orden_Ficha.js`**: `SLS_Ficha = { abrir({tipo, codigoId}, opciones), numero(ref, htmlActual), puede(tipo), recargar(), estado() }`. Manejador delegado único en `[data-sls-ficha]`. Pide E1 y E2 en paralelo; las demás pestañas al abrirlas. Guarda `{ ref, pestana, sello, cambio, opener }`.
- **`Orden_Ficha_Acciones.js`**: registro `{ destino: function (parametros, fin) }` para cada lanzador de §6.2. Oculta la Ficha antes de lanzar y la reabre y recarga al cerrarse el modal de la acción. Pantallas: cierra la Ficha y navega con `SLS_Abrir_Modulo(mod, "?ficha=" + clave + "&nf=" + nf + "&emp=" + id)` (el número solo sirve para precargar el buscador de la pantalla destino, que ya trabaja por número).

### 7.2 Modal escritorio / móvil
- `modal-xl modal-dialog-scrollable modal-fullscreen-lg-down`; título T-F01 con `aria-labelledby`; foco al título al abrir; Esc, X y «Cerrar» cierran; el foco vuelve al número que la abrió (o se busca por `data-sls-ficha-id`).
- Orden visual: cabecera → `alert alert-primary` «Siguiente paso» → 7 cajas en fila (≥ 992 px) / `<details>` apiladas (< 992 px) → pestañas → cuerpo.
- Acción deshabilitada: `<button disabled aria-disabled="true" aria-describedby="motivo-X">` + motivo **visible**. Contraste ≥ 4.5:1. Controles ≥ 44 × 44 px en móvil. Foco visible. `aria-live="polite"` para «Cargando…».

### 7.3 Enganche del número (PA-2, D-B, D-D, D-E)
Cada renderizador sustituye el HTML del número por `SLS_Ficha.numero({ tipo, codigoId }, htmlActual)`. Si `codigoId` falta o `SLS_Ficha.puede(tipo)` es falso, devuelve `htmlActual` sin tocar (incluido el `data-wa-traza` de hoy). Si no, emite `<button type="button" class="btn btn-link p-0 fw-bold text-primary sls-ficha-num" data-sls-ficha data-tipo data-id>` con `fa-file-invoice`.

| # | Tabla | Archivo:ubicación | Id | Certeza del id |
|---|---|---|---|---|
| 1 | Entrega Domicilio › Consulta | `Home_A_F_D_Consulta.js:94-97` | `D` + `CODIGO_ID` | [Seguro] |
| 2 | Entrega Domicilio › Asignación (tabla y escáner) | `Home_A_F_D_Asignacion.js:115, 177, 186` | `D` + id de fila | [Probable] B-0 |
| 3 | Envío Nacional › Consulta | `Home_A_F_E_Consulta.js:78` | `E` + `CODIGO_ID` | [Seguro] |
| 4 | Envío Nacional › Asignación | `Home_A_F_E_Asignacion.js:46, 134` | `E` + id | [Probable] B-0 |
| 5 | Recepción (por recibir y recibidos) | `Despacho/Recepcion.js:60, 92` | tipo de la fila + id | [Probable] B-0 |
| 6 | Sin coordinar | `WA_Sin_Coordinar.js:351` | `D` + `CodigoId` | [Seguro] |
| 7 | Pagos por confirmar e Incidencias | `WA_Pagos.js` | `D` + id | [Probable] |
| 8 | Recibir dinero (por cobrar, No recibidas) | `Caja_Recepcion.js`, `Caja_Recepcion_Transferencias.js` | `D` + id | [Probable] B-0 |
| 9 | Recepciones de hoy | `Caja_Recepcion.js` | `D` + id | [Probable] B-0 |
| 10 | Listas por ruta | `WA_Listas.js:141` | `D` + id | [Seguro] |
| 11 | Paquetes en el almacén | `Home_Administrativo.js:429` | `D` + id | [Probable] B-0 |
| 12 | Cierre de caja › Paso 2 | `Cierre_Caja_Transferencias.js` | `D` + id | [Probable] B-0 |
| 13 | Trazabilidad de una orden | `Cierre_Caja_Trazabilidad.js` | `D` + id | [Probable] B-0 |

Fuera: Facturas API (bandeja, D-D), reportes (PA-2), Torre de control (sin números). Donde la lista no traiga el id, §5.1 fila 13; si no es posible, ese número queda como hoy y se anota.

Refresco de la tabla de origen: `$(document).trigger("slsOrdenCambiada", ref)`; cada pantalla con recarga propia se suscribe (`ajax.reload(null, false)`).

### 7.4 Ganchos mínimos (sin cambiar el comportamiento actual)
- `WA_Panel.js` `abrirTraza(id, opciones)`: acepta `opciones.alCerrar` y `opciones.enfocar ∈ {completar, resolver, gestionar}`.
- `WA_Pagos.js` `abrir(opciones)`: `opciones.codigoId` enfoca la fila; `opciones.pestana = "incidencias"`.
- `WA_Sin_Coordinar_Vista.js`: exporta `abrirContactar(fila, opener)`.
- `WA_Listas_Ruta.js`: exporta `abrirPausar(codigoId, opener)`.
- Si una acción no existe como acción por orden, se retira de la Ficha (spec §5); nunca se crea un formulario nuevo.

### 7.5 Pantallas destino con la orden ya buscada (PA-3)
`?ficha=<clave>&nf=<n>&emp=<id>` lo leen: Recepción, Asignación Domicilio/Nacional, Recibir dinero, Recepciones de hoy, Inicio E. Valores validados con la regla del campo de cada pantalla; nunca se ejecuta la acción sola.

---

## 8. Seguridad
- **Autenticación/autorización:** `[ValidarSesion]` + `PermisosFicha.PuedeAbrir(tipo)` (interno, P-1 y consulta del tipo, D-E) en cada GET antes de leer la base; P-2/P-3 por pestaña; cada acción sigue validando en su endpoint actual. Empresas y mensajeros: 403.
- **Validación de entradas:** `tipo` lista cerrada, `codigoId` entero > 0; ningún texto libre llega a la base (D-B); query de pantallas destino revalidada; Dapper parametrizado; `THROW 51110`.
- **Solo lectura comprobable:** poscondición de la 066, prueba estática y checksum antes/después; E1–E6 solo `GET` sin auditoría (PA-10).
- **Exposición:** sin datos de otras órdenes; cobros solo administrador; la Ficha nunca muestra un tipo de orden a quien no puede consultarlo (D-E).
- **XSS:** todo texto escapado. **Secretos:** ninguno. **CSRF:** solo GET.
- **Gobernanza nivel 3:** la 066 escribe permisos para los usuarios existentes. Antes de desplegar a production se corre `066_ficha_orden_previa.sql` (solo lectura: quién recibe P-1 y P-2, y quién de ellos no podrá abrirla por no tener consulta del tipo) y se anota el resultado en el vault. Despliegue por el flujo normal.

---

## 9. Pruebas a escribir

### 9.1 C# (`Tests/Ficha/`)
- `ReglasFichaOrdenSiguientePasoTests`: un caso por situación S-01…S-18; precedencias (S-11/S-10; S-04/S-03/S-05; S-06/S-08); **D-C**: `DEVUELTA AL COMERCIO` con pago aplicado y `POR_COBRAR_CAJA` → S-12, ya cobrada → S-16; S-07 con `{mensajero}`; estado no previsto → `null`; sin permiso → `requiereOtroPermiso`.
- `ReglasFichaOrdenAccionesTests`: por acción: oculta sin permiso, deshabilitada con motivo exacto, habilitada; grupo vacío no se envía; Nacional oculta bot/pago/caja/devolución; `RECIBIR_COBRO` habilitada en la devuelta con pago aplicado.
- `PermisosFichaTests`: **D-E** (P-1 sin consulta del tipo → no abre; con consulta de Domicilio y sin la de Nacional → abre `D`, no `E`); **D-A** (P-2); P-3.
- `TextosFichaTests`: cada T-F coincide con la spec §8, **sin T-F41**; ninguna respuesta contiene «Pagada», «Pago: Pendiente» ni «Pendiente de pago».
- `OrdenControllerTests`: 403 a empresa, mensajero, sin sesión, sin P-1, **sin consulta del tipo**; 403 en E3 sin P-3 y E6 sin P-2; `VALIDACION` con `tipo` fuera de `D/E` (incluido `A`), `codigoId` ≤ 0 o ausente, y **parámetro `nFactura` ignorado/rechazado**; `NO_EXISTE` con T-F40; cabecera sin `liquidacion` sin P-2; `cobros = null` si no es administrador; nunca devuelve `AMBIGUA`.
- `Migracion066Tests`: sin `USE`; compuertas; `IF COL_LENGTH`; `UPDATE ... WHERE ... IS NULL`; regla de P-2 = `HOME_ADMINISTRATIVO OR FACTURACION`; SP redefinidos = `pre066` + solo los bloques nuevos (y SP de lista = copia + 1 columna); `sp_Orden_Ficha*` sin escrituras y sin parámetro `@NFACTURA`.
- `CDUsuarioFichaTests`: parámetros nuevos enviados; `CN_Usuarios` no los anula.

### 9.2 JS (`node --test`, `Tests/Ficha/`)
- `orden-ficha-vista.test.js`: cabecera, chips con texto y `aria-label`, T-F05/06/07, motivo visible, `<details>` en móvil, pestañas, escape, sin «Pagada».
- `orden-ficha-numero.test.js`: sin `codigoId` o sin `SLS_FICHA.domicilio/nacional` del tipo → devuelve exactamente `htmlActual`; con permiso → `data-sls-ficha data-tipo data-id`; nunca emite número de factura como clave.
- `orden-ficha-acciones.test.js`: cada `destino` existe y llama al lanzador con sus parámetros.
- Regresión de los ganchos (`abrirTraza` sin opciones igual que hoy, `WAPagosPanel`, Sin coordinar, Listas por ruta).
- `factura-api-sin-ficha.test.js`: `Factura_API.js` no emite `data-sls-ficha` (D-D).
- `notas-version.test.js`, `publicacion-js-csproj.test.js`.

### 9.3 SQL (`mssql_database/tests/`, transacción revertida)
- `066_ficha_orden_casos.sql`: fixtures por situación (incluida la de D-C) → columnas esperadas; id inexistente → 0 filas; `@TIPO = 'A'` → 51110; checksum de las tablas antes/después igual; usuarios: P-1 a todos, P-2 solo a administradores y Facturación, segunda pasada sin cambios, `Modificar` con `NULL` conserva y con 0/1 cambia con `LOG_EVENTOS`.
- `066_ficha_orden_paridad.sql` (RF-5): por fixture y acción con SP de escritura, habilitada ⇒ la acción real no falla por regla de estado; deshabilitada ⇒ falla con su código actual.
- `migracion_066.ps1`: up/down/up en LocalDB.
- `066_ficha_orden_previa.sql`: conteos y nombres para production.

### 9.4 Criterios → pruebas
| Criterio | Pruebas |
|---|---|
| HU-1 abrir desde las tablas, misma Ficha, abrir no cambia nada | numero.test, checksum 066, inventario §7.3 en QA |
| HU-2 cabecera, sin «Pagada» | vista.test, TextosFichaTests |
| HU-3 Siguiente paso (≥ 1 caso por situación) | SiguientePasoTests, 066 casos |
| HU-4 acciones, motivo, oculta sin permiso | AccionesTests, paridad RF-5 |
| HU-5…HU-9 pestañas | ControllerTests, vista.test, 066 casos |
| HU-10 permisos (con D-A y D-E) | PermisosFichaTests, ControllerTests 403, 066 usuarios |
| HU-11 novedades | notas-version.test |
| HU-12 Nacional y órdenes de origen API (ya como Domicilio/Nacional) | S-17/S-18, unión del Historial API en E2 |
| ≤ 2 s p95 | QA en development (50 aperturas) |

---

## 10. Plan de implementación

Rama nueva desde `origin/development` actualizado (`git pull --tags`): `feat/298-f2-1-ficha-orden`. Sin commit ni push sin autorización del dueño.

### 10.1 `backend-dev`
- **B-0** Verificar: cuerpos vigentes de los 4 SP de usuarios = 031; libres 51461/51462; nombre exacto de la columna de Facturación (D-A); firmas de `fn_Caja_Transferencia_Por_Confirmar`, `fn_Orden_Pago_Aplicado`, `fn_SLS_WA_DatosFaltantes`, `fn_Caja_Recepcion_Ordenes`; cita archivo:línea de cada regla copiada (004, 055, 050, Atención/Gestionada/Pausar, Devolver lote, Inicio E.); `NLIQUIDACION`; enlace orden → `FACTURA_API` (`ORIGEN_API_ID`); **inventario de las 13 tablas de §7.3: qué endpoint/SP las llena y si devuelve el id interno**, con la lista de SP que la 066 debe ampliar (fila 13) para que el frontend lo use.
- **B-1** `Tests/Referencias/*.pre066.sql`.
- **B-2** `066_ficha_orden.up.sql` / `.down.sql` (§5.1, §5.2), incluida la fila 13.
- **B-3** `066_ficha_orden_casos.sql`, `_paridad.sql`, `_previa.sql`.
- **B-4** `migracion_066.ps1`.
- **B-5** CapaEntidad: `Usuario_Restricciones` y `Usuario` (+2), `Orden_Ficha_Foto`, `Orden_Ficha`; id añadido a los DTO de lista de la fila 13.
- **B-6** CapaDatos: `CD_Usuario`, `CD_Orden_Ficha`.
- **B-7** CapaNegocio: `TextosFicha` (sin T-F41), `PermisosFicha` (con D-E), `ReglasFichaOrden` (con D-C), `CN_Orden_Ficha`.
- **B-8** `OrdenController` (E1–E6 solo por `tipo` + `codigoId`); rutas; `window.SLS_FICHA` por tipo.
- **B-9** `.csproj`; compilar; correr lo del CI.

### 10.2 `frontend-dev`
- **F-0** Datos de ejemplo de E1–E6 desde §5.3.
- **F-1** `Orden_Ficha_Vista.js` + CSS.
- **F-2** `Orden_Ficha.js` (sin lista de candidatos).
- **F-3** `Orden_Ficha_Acciones.js` y ganchos de §7.4.
- **F-4** Enganche del número en las 13 tablas por `{tipo, codigoId}` con `SLS_Ficha.puede(tipo)` (D-E); las que dependan de la fila 13 esperan a B-5/B-8; `Factura_API.js` no se toca (D-D).
- **F-5** Pantallas destino con `?ficha=`.
- **F-6** Usuarios: 2 casillas (T-F90) y P-1 marcada al crear.
- **F-7** Accesibilidad y revisión a 360, 768, 992, 1280 y 1440 px.
- **F-8** Novedades (`Notas_Version.js`, `para: ["Interno"]`, texto a aprobar) + clave en `Tutor.js`; `.csproj`.

### 10.3 `qa-engineer`
- **Q-1** Pruebas C# y JS de §9 que falten; runner.
- **Q-2** SQL de §9.3 y `migracion_066.ps1`.
- **Q-3** README (versión menor, cambios, número de pruebas) y documentación de `SLS_Ficha`, `ReglasFichaOrden`, `PermisosFicha` y ganchos.
- **Q-4** Navegador en development: las 13 tablas abren la Ficha correcta por id; usuario sin consulta de un tipo ve el número como hoy y recibe 403 en la URL directa; 50 aperturas (p95 ≤ 2 s); paridad de acciones; móvil a pantalla completa.

### 10.4 Orden y paralelismo
```mermaid
flowchart LR
    B0[B-0 incl. inventario de ids] --> B1[B-1] --> B2[B-2] --> B3[B-3] --> B4[B-4]
    B0 --> B5[B-5] --> B6[B-6] --> B7[B-7] --> B8[B-8] --> B9[B-9]
    B2 -. contrato SQL .-> B6
    F0[F-0] --> F1[F-1] --> F2[F-2] --> F3[F-3] --> F4[F-4] --> F5[F-5] --> F7[F-7] --> F8[F-8]
    B0 -. lista de tablas con id .-> F4
    B5 --> F6[F-6]
    B8 --> INT[Integración con E1-E6 reales]
    F4 --> INT
    INT --> Q[Q-1…Q-4] --> R[code-reviewer]
```
- En paralelo: backend B-0…B-9 y frontend F-0…F-3 desde el día 1. F-4 empieza por las tablas con id [Seguro] (Consulta D/E, Sin coordinar, Listas) y sigue con las demás cuando B-0 entregue el inventario. F-6 espera a B-5.

---

## 11. Riesgos y consecuencias

| ID | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R-1 | Deriva entre la regla copiada en `sp_Orden_Ficha` y la del SP de la acción | [Probable] media | Acción habilitada que el servidor rechaza | Prueba de paridad; cita en cada copia; A-3 como deuda F3 |
| R-2 | Rendimiento de la lectura | [Probable] baja | > 2 s | Una orden por llamada por clave primaria; pestañas perezosas; Q-4 |
| R-3 | La 066 escribe permisos en producción | [Seguro] | Todos los internos con consulta ven la Ficha | Script previo anotado; `down` exacto; desmarcable |
| R-4 | Modales de acciones abiertos desde otra capa | [Probable] media | Foco perdido o doble fondo | Ocultar y reabrir (patrón `cerrarParaTraza`); regresión de ganchos |
| R-5 | Tablas cuyo origen no devuelve el id interno | [Probable] media | Número no clicable o SP de lista ampliado | B-0 inventaria; fila 13 = copia literal + 1 columna con `pre066`; si no se puede, el número queda como hoy y se anota |
| R-6 | «sí llegó» desde la Ficha queda auditado con `DONDE = 'HISTORIAL'` | [Seguro] | Auditoría dice «Historial» | Aceptado (ADR 021) |
| R-7 | Caché de permisos (2 min) | [Probable] baja | Retraso | `InvalidarPermisos`; comportamiento ya aceptado |
| R-8 | Sesiones paralelas que usen 066 o redefinan los SP de usuarios o de lista | [Probable] media | Conflicto | Rehacer sobre el cuerpo nuevo y renumerar (ADR 018 §7) |
| R-9 | Un lanzador que no exista como acción por orden | [Probable] baja | Acción no lanzable | Se retira de la Ficha |

**Consecuencias positivas:** una sola puerta a la orden desde las tablas, exacta por id; «qué falta» y «quién puede» calculados en el servidor con las reglas reales y respetando la consulta de cada tipo; ningún cambio en escrituras, estados ni dinero; base para F1-1 y F2-2…F2-6. **Negativas:** 4 SP de lectura que mantener alineados (vigilados por la paridad); posibles SP de lista ampliados con una columna; 13 renderizadores tocados; un controlador nuevo y 3 JS globales más.

---

## 12. Novedades y versión
- `Notas_Version.js`: entrada nueva (versión por el CI con `feat:`), `nuevo` con «Dónde:», `para: ["Interno"]`, texto a aprobar por el dueño (propuesta: «Ahora puedes abrir la ficha de una orden tocando su número en las tablas: ves en qué punto está, el siguiente paso y sus acciones. Dónde: tablas de Entrega a domicilio, Envío nacional, Recepción, Caja y Coordinación.»).
- `Tutor.js`: clave nueva en `NOVEDADES.Interno`.
- `README.md`: versión, registro de cambios y número de pruebas. No se tocan `VERSION` ni `Web.config` a mano.

ADR aprobado por el dueño el 16/12/2026.
