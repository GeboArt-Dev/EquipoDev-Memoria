---
tags: [smart-logic-solutions, adr]
tipo: adr
proyecto: Smart Logic Solutions
feature: ficha-de-la-orden-v1
issue: "#298"
fase: "F2-1"
estado: PROPUESTO
fecha: 2026-12-16
autor: architect
migraciones: [066]
version_objetivo: menor (feat; la fija el CI)
---

# ADR 022 - Ficha de la orden v1 (#298, F2-1)

**Estado: PROPUESTO (16/12/2026).** Pendiente de aprobación del dueño. Las decisiones PA-1 a PA-12 de la spec son vinculantes y no se reabren; la sección 11 lista lo que este ADR necesita del dueño.

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Ficha de la orden v1|Spec - Ficha de la orden v1]] (APROBADA) · UX: [[UX - Bocetos Stitch panel por etapas]] (E8, §6.1), [[UX - Analisis del flujo interno de la orden y estructura de opciones]] · Relacionados: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008]] (Historial y `Orden_Estados`), [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 011 - Modificar cierre de caja con autorizacion|ADR 011]] (patrón de casillas de permiso, migración 031), [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 018 - Devolucion reasignacion almacen|ADR 018]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 020 - Pago aplicado en devolucion y reasignacion|ADR 020]], [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 021 - Transferencia si llego y asignacion con recepcion|ADR 021]]

**Diagnóstico.** [Seguro] La Ficha se resuelve sin tocar ninguna regla de escritura: una **lectura única en el servidor** (`sp_Orden_Ficha`, migración 066) junta los datos y los **bloqueos que ya calculan las funciones de cada acción** (`fn_Factura_Bloqueos_Asignacion`, `fn_Caja_Pago_Metodo`, `fn_Caja_Transferencia_Si_Llego`, `fn_Devolucion_Abierta`, `fn_SLS_WA_DatosFaltantes`), y una **regla pura en C#** (`ReglasFichaOrden`) decide el «Siguiente paso», qué acciones se ven (permiso actual de cada acción) y cuáles se deshabilitan con su motivo. La interfaz es un **módulo JS global** que abre un modal Bootstrap `modal-xl modal-fullscreen-lg-down` desde cualquier número de factura y **lanza los modales y pantallas actuales** sin reimplementarlos. Las dos casillas nuevas son columnas `BIT` de `USUARIOS_RESTRINCIONES`, creadas y asignadas por la 066 de forma repetible, con el mismo patrón que `CIERRE_CAJA` en la 031.

Taxonomía: `[Seguro]` verificado en el código o en ADR aprobados · `[Probable]` deducción de alta confianza que B-0/F-0 confirman · `[Especulando]` hipótesis no contrastada.

**Pre-flight de memoria.** [Seguro] `GeboArt.Dev/Aprendizajes/Hipotesis-Validadas.md` solo tiene HV-FE-001 (primitivas nativas Baseline frente a librerías JS): se aplica en §3 (acordeón móvil con `<details>/<summary>` y pestañas con desplazamiento CSS nativo). Ninguna alternativa se descarta por memoria. Restricciones heredadas: ADR 019 (`CAJA_PAGO_METODO` inmutable; sin rojo ni verde en método y confirmación, RN-8), ADR 021 (`DONDE` de «sí llegó» limitado a `RECEPCION|VERIFICAR|HISTORIAL`), ADR 018 (devolución abierta = orden ASIGNADA a quien la pidió), ADR 011 (casillas de permiso por columna y SP de usuarios con parámetros opcionales).

**Código leído (worktree `hotfix-confirmar-transferencia-abbd3d`, v2.33.1, última migración 065).** [Seguro] `CN_WhatsAppBot.cs` (`AccionPanelBot`, `PermisosPanelBot.Puede`, `OrdenEstadosAsync`, `TrazaAsync`, `HistorialEnvioAsync`, `HistorialApiAsync`), `BaseController.cs` (`EsInterno`, `EsAdministrador`, `PuedeOperarCierre`, `PuedeRecibirDinero`, `PuedeRecibirAlmacen`, caché de permisos 2 min e `InvalidarPermisos`), `WhatsAppBotController.cs` (`Traza`, `Historial_Envio`, `Historial_Api`, `Pago_Confirmar`, `Pago_No_Recibida`, `Pago_Metodo_Corregir`, `Pago_Incidencia_Resolver`), `Cierre_CajaController.cs` (`Caja_Trazabilidad_Orden` solo administrador, `Caja_Cobro_Anular`), `DespachoController.cs` (`PuedeRecibir` = `CARGAR_FACTURAS`), `HomeController.cs` (`Recibir_Almacen` = `PuedeRecibirAlmacen`, `Devolver_Comercio_Almacen` = administrador), `MensajeroController.cs` (`Devolucion_Revisar` = administrador), `ReglasCierre.cs`, `ReglasDevolucion.cs`, `ReglasTransferencia.cs`, `ReglasMetodoPago.cs`, `CN_Usuarios.cs`, `CD_Usuario.cs`, `Usuario_Restricciones.cs`, migraciones 031 (casillas y los 4 SP de usuarios; únicas redefiniciones vigentes), 034/058 (`sp_Caja_Trazabilidad_Orden`), 048/049 (`fn_Devolucion_Abierta`, `fn_Factura_Bloqueos_Asignacion`), 065 (`fn_Caja_Transferencia_Si_Llego`), `WA_Panel.js` (Historial, `data-wa-traza`, `abrirTraza`), `WA_Chips.js`, `WA_Pago_Metodo.js` (`WAPagoMetodoPanel.abrirPorCodigo`, `abrirSiLlegoPorCodigo`), `WA_Pagos.js` (`WAPagosPanel.abrir`), `WA_Sin_Coordinar_Vista.js` (modales privados gestionar/completar/contactar), `WA_Listas.js`, `Home_E_Devolver_Orden.js` (`SLS_DevolverOrden.abrir`), `Entrenamiento.js` (`SLS_Abrir_Modulo`), `Usuario.js` (casillas genéricas `R.<COLUMNA>`), renderizadores de número en `Home_A_F_D_Consulta.js`, `Home_A_F_E_Consulta.js`, `Home_A_F_D_Asignacion.js`, `Home_A_F_E_Asignacion.js`, `Factura_API.js`, `Despacho/Recepcion.js`, `Home_Administrativo.js`, tablas `FACTURA_DELIVERY` y `ENTREGA_LIQUIDACION`.

---

## 1. Contexto

### 1.1 Historias cubiertas
HU-1 a HU-12 de la spec (Must: 1, 2, 3, 4, 5, 6, 7, 10, 11; Should: 8, 9, 12). Fuera: portal de empresas, app del mensajero, buscador F1-1 (PA-9: cuando exista, su resultado llama a `SLS_Ficha.abrir`).

### 1.2 Hechos que condicionan el diseño

| # | Hecho | Fuente | Certeza |
|---|---|---|---|
| H1 | Los permisos internos son columnas `BIT` de `USUARIOS_RESTRINCIONES` (una fila por usuario de `USUARIOS`). Interno = sesión tipo `Interno` = fila en `USUARIOS`; empresas en `USUARIOS_EMPRESA`; mensajeros en `DELIVERY` | `CN_Usuarios.Usuarios_Restricciones_Sync`, `BaseController.EsInterno` | [Seguro] |
| H2 | La única redefinición vigente de `sp_Usuarios_Restricciones/_Consultar/_Insertar/_Modificar` es la de la 031, con parámetros opcionales al final (`NULL` = conservar) | grep de migraciones | [Seguro] |
| H3 | `Usuario.js` lee y guarda todas las casillas con id `R.<COLUMNA>` (`Global.llenarCheckboxesDesdeJson` / `mapearCheckboxesAObjeto`): una casilla nueva solo necesita la columna, la propiedad y el `<input>` | `Usuario.js:123,151` | [Seguro] |
| H4 | El número de la Consulta de Domicilio es `WAPanel.numeroFactura(row)` con `data-wa-traza`; un manejador delegado en `document` abre el Historial. Envío Nacional y API usan `data-wa-origen` | `WA_Panel.js:70-73,500`, `Home_A_F_E_Consulta.js:139` | [Seguro] |
| H5 | `NFACTURA` no es única entre empresas ni entre Domicilio y Nacional; la clave es `(tipo, CODIGO_ID)` o `(NFACTURA, EMPRESA_ID, tipo)`. Varias tablas (Recepción, listas de Asignación) no traen `CODIGO_ID` | `FACTURA_DELIVERY`, `Recepcion.js:58-60` | [Seguro] / [Probable] por tabla |
| H6 | Coordinación (Completar datos, Atención resuelta, Marcar gestionada) vive **dentro** del modal Historial (`WA_Panel.js` `accionResolver/accionGestionar/accionCompletar`); Sin coordinar tiene sus propios modales privados (`abrirGestionar/abrirCompletar/abrirContactar`) | `WA_Panel.js:361-449`, `WA_Sin_Coordinar_Vista.js:492-640` | [Seguro] |
| H7 | Ya existen lanzadores públicos: `WAPagoMetodoPanel.abrirPorCodigo` (Corregir método), `WAPagoMetodoPanel.abrirSiLlegoPorCodigo`, `WAPagosPanel.abrir`, `SLS_DevolverOrden.abrir`, `HA_Almacen_Abrir(modo, nFactura)`, `WAPanel.abrirTraza(id, opciones)`, `SLS_Abrir_Modulo(mod, extra)` | `WA_Pago_Metodo.js:779`, `WA_Pagos.js:709`, `Home_Empresas_Devolver_Orden.js:287`, `Home_Administrativo.js:501`, `Entrenamiento.js:31` | [Seguro] |
| H8 | Permisos actuales de las acciones (ver §6.2): Recepción = `CARGAR_FACTURAS`; Recibir en almacén = `PuedeRecibirAlmacen` (interno + `HOME_ADMINISTRATIVO`); Aceptar/Rechazar y Devolver al comercio = administrador; Confirmar/No recibida/Incidencia/«sí llegó» = administrador o `FACTURA_DELIVERY_ASIGNAR`; Corregir método = todo interno; Completar datos = `FACTURA_DELIVERY_MODIFICAR`; Atención/Gestionada/Pausar = `FACTURA_DELIVERY_ASIGNAR`; Recibir cobro = `PuedeRecibirDinero`; Trazabilidad de cobros = administrador | controladores y `PermisosPanelBot` | [Seguro] |
| H9 | La liquidación de una orden se enlaza por `FACTURA_DELIVERY.NLIQUIDACION` → `ENTREGA_LIQUIDACION.ID_LIQUIDACION` (`FECHA_REGISTRO`, `USUARIO_ID`, `ESTADO_FACTURACION`, `NFACTURA` de la factura SLS) | tablas | [Probable]: B-0 confirma que anular una liquidación limpia `NLIQUIDACION` y el equivalente en `FACTURA_ENVIOS` |
| H10 | Bootstrap 5 no apila modales de forma fiable; el proyecto ya resuelve «cerrar uno y reabrir al volver» (`WAListasRuta.cerrarParaTraza`, `traza.alCerrar`) | `WA_Panel.js:177,319` | [Seguro] |
| H11 | Libres: errores 51451–51469; migración 066 | grep | [Seguro] en el worktree |

---

## 2. Decisión

### 2.1 Resumen
1. **Migración 066** (solo esquema de permisos + SP de **solo lectura**): 2 casillas nuevas con asignación inicial repetible, los 4 SP de usuarios redefinidos sobre el cuerpo de la 031 y 5 SP de lectura de la Ficha. Ningún SP, trigger, función o tabla de escritura de órdenes, dinero, devoluciones o bot cambia.
2. **Servidor**: `OrdenController` (nuevo, `BaseController`, `[ValidarSesion]`) con 6 GET de solo lectura; `CN_Orden_Ficha` compone; `ReglasFichaOrden` (pura, sin E/S) calcula «Siguiente paso» y acciones; `TextosFicha` es la fuente única de T-F01…T-F90.
3. **Interfaz**: 3 JS nuevos en `Js/Orden/` cargados en `_Layout` + 1 CSS; helper `SLS_Ficha.numero(...)` que cada tabla usa para pintar el número (con P-1 abre la Ficha; sin P-1 devuelve exactamente el HTML de hoy). La Ficha **convive** con el Historial (PA-4): los chips «Historial» de la columna WhatsApp siguen abriendo el Historial.

### 2.2 Componentes

```mermaid
flowchart LR
    subgraph Navegador
        T[Tablas del panel<br/>SLS_Ficha.numero] -->|clic data-sls-ficha| F[Orden_Ficha.js<br/>modal-xl / fullscreen-lg-down]
        F --> V[Orden_Ficha_Vista.js<br/>HTML puro UMD]
        F --> A[Orden_Ficha_Acciones.js<br/>registro clave → lanzador]
        A --> M1[WAPagoMetodoPanel<br/>Corregir método · sí llegó]
        A --> M2[WAPagosPanel<br/>Confirmar · No recibida · Incidencia]
        A --> M3[WAPanel.abrirTraza<br/>Completar · Atención · Gestionada]
        A --> M4[SLS_DevolverOrden · HA_Almacen_Abrir<br/>Devoluciones de #231]
        A --> M5[SLS_Abrir_Modulo<br/>Recepción · Asignación · Recibir dinero]
    end
    subgraph Servidor
        F -->|GET Orden/Ficha| C[OrdenController]
        F -->|GET pestañas| C
        C --> N[CN_Orden_Ficha]
        N --> R[ReglasFichaOrden<br/>Siguiente paso + acciones]
        N --> P[PermisosPanelBot · ReglasCierre<br/>ReglasDevolucion · ReglasTransferencia]
        N --> D[CD_Orden_Ficha] --> S[(sp_Orden_Ficha*<br/>solo lectura)]
        N --> W[CN_WhatsAppBot<br/>Traza · Historial_Envio/Api · OrdenEstados]
    end
    M1 & M2 & M3 & M4 -->|hidden.bs.modal| F
```

### 2.3 Secuencia de apertura y refresco

```mermaid
sequenceDiagram
    autonumber
    participant U as Interno con P-1
    participant T as Tabla de origen
    participant F as Orden_Ficha.js
    participant C as OrdenController
    participant N as CN_Orden_Ficha
    participant S as sp_Orden_Ficha
    U->>T: clic en «F-001234»
    T->>F: SLS_Ficha.abrir({tipo, codigoId | nFactura+empresaId, opener})
    F->>C: GET /Orden/Ficha
    C->>C: EsInterno && FICHA_ORDEN, si no 403
    C->>N: Ficha(ref, permisos)
    N->>S: tipo, codigoId | nFactura, empresaId
    S-->>N: RS1 foto (datos + bloqueos de las funciones de cada acción) · RS2 candidatos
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
- `Tests/Referencias/sp_Usuarios_Restricciones.pre066.sql`, `sp_Usuarios_Consultar.pre066.sql`, `sp_Usuarios_Insertar.pre066.sql`, `sp_Usuarios_Modificar.pre066.sql` (= cuerpos 031)
- `mssql_database/tests/066_ficha_orden_casos.sql`, `066_ficha_orden_paridad.sql`, `066_ficha_orden_previa.sql`
- `Tests/Ficha/Integracion/migracion_066.ps1`
- `CapaEntidad/Orden/Orden_Ficha.cs` (DTO de §5.3), `CapaEntidad/Orden/Orden_Ficha_Foto.cs`
- `CapaDatos/CD_Orden_Ficha.cs`
- `CapaNegocio/Orden/ReglasFichaOrden.cs`, `TextosFicha.cs`, `PermisosFicha.cs`, `CN_Orden_Ficha.cs`
- `CapaPresentacionAdmin/Controllers/OrdenController.cs`
- `CapaPresentacionAdmin/Js/Orden/Orden_Ficha_Vista.js`, `Orden_Ficha.js`, `Orden_Ficha_Acciones.js`
- `CapaPresentacionAdmin/CSS/Orden/Orden_Ficha.css`
- Pruebas: `Tests/Ficha/*.cs`, `Tests/Ficha/*.test.js` (§9)

**Modificar** (sin cambiar comportamiento para quien no tiene P-1)
- `CapaEntidad/Usuario_Restricciones.cs`, `CapaEntidad/Usuario.cs` (+2 propiedades)
- `CapaDatos/CD_Usuario.cs` (+2 parámetros en Insertar/Modificar; lectura por mapeo)
- `CapaPresentacionAdmin/Views/Usuario/_Usuario_Procesos.cshtml` (+2 casillas), `Js/Usuario/Usuario.js` (P-1 marcada por defecto al crear)
- `Views/Shared/_Layout.cshtml` (scripts + `window.SLS_FICHA`), `Views/Shared/_ConfiguracionRutas.cshtml` (rutas `orden_ficha`)
- Enganche del número (§7.3): `Js/WhatsAppBot/WA_Panel.js`, `WA_Chips.js` (solo `botonTraza` no cambia), `WA_Listas.js`, `WA_Sin_Coordinar.js`, `WA_Pagos.js`, `Js/Home_A/Home_A_F_D_Consulta.js`, `Home_A_F_E_Consulta.js`, `Home_A_F_D_Asignacion.js`, `Home_A_F_E_Asignacion.js`, `Home_Administrativo.js`, `Js/Factura_API/Factura_API.js`, `Js/Despacho/Recepcion.js`, `Js/Cierre_Caja/Caja_Recepcion.js`, `Caja_Recepcion_Transferencias.js`, `Cierre_Caja_Transferencias.js`, `Cierre_Caja_Trazabilidad.js`
- Ganchos mínimos de lanzadores (§7.4): `WA_Panel.js` (`abrirTraza` acepta `alCerrar` y `enfocar`), `WA_Pagos.js` (`abrir({ codigoId })`), `WA_Sin_Coordinar_Vista.js` (exporta `abrirContactar`), `WA_Listas_Ruta.js` (exporta `abrirPausar`), páginas destino de §7.5 (leen `?ficha=`)
- `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj`, `CapaNegocio.csproj`, `CapaDatos.csproj`, `CapaEntidad.csproj`
- `Js/Notas_Version.js`, `Js/Tutor.js`, `README.md`, runner `Tests/WhatsAppUnitTests.cs`

---

## 3. Decisión de stack visual y UI

| Ámbito | Decisión | Justificación |
|---|---|---|
| Librería de componentes | **Bootstrap 5.3.8 ya cargado** (`modal`, `nav-tabs`, `badge`, `alert`, `btn`). **No se autoriza ninguna librería nueva** | Stack obligatorio del `AGENTS.md`; bocetos E8 aprobados sobre Bootstrap; los modales a reutilizar son Bootstrap |
| Modal | `modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-lg-down` | `-lg-down` = pantalla completa por debajo de 992 px, el corte exacto de HU-1 |
| Acordeón móvil (cajas por etapa) | `<details>/<summary>` nativo en < 992 px; en ≥ 992 px las mismas cajas se ven abiertas en fila (`details[open]` forzado por CSS + atributo) | HV-FE-001: primitiva Baseline, sin JS de colapso, teclado y lector de pantalla nativos |
| Pestañas | `nav nav-tabs` con `role="tablist"`, flechas izquierda/derecha; en móvil `overflow-x: auto` + `scroll-snap-type: x` | Mismo patrón accesible que la barra de pasos de los bocetos; desplazamiento nativo |
| Iconos | **Font Awesome 6 ya cargado** (`fa-file-invoice`, `fa-arrow-right`, `fa-clock-rotate-left`, iconos de estado actuales) | Ya es la suite del panel; no se añade Lucide/Tabler |
| Gráficos | **Ninguno** | La Ficha no muestra métricas ni KPI |
| Layout shell | **Sin cambios**: menú lateral actual, barra superior actual; la Ficha es una capa modal sobre la pantalla de origen | Restricción del dueño (menú actual) |
| Chips | `WAChips` (bot, método, confirmación, incidencia) para que texto y color sean los mismos que en la Consulta; nunca rojo ni verde en método/confirmación (RN-8) | HU-2 |
| Alternativa nativa descartada | `<dialog>` nativo en lugar del modal Bootstrap | Convive con modales Bootstrap de las acciones y con su `backdrop`/foco; mezclar dos sistemas de capa rompe el foco y Esc (H10) |

**Autorización de dependencias:** no hay paquetes que instalar. `frontend-dev` usa solo lo ya cargado (Bootstrap 5.3.8, jQuery, Font Awesome 6, SweetAlert, DataTables).

---

## 4. Alternativas descartadas

| ID | Alternativa | Por qué se descarta |
|---|---|---|
| **A-1 (elegida)** | Lectura única `sp_Orden_Ficha` que reutiliza las funciones de bloqueo existentes + regla pura C# + lanzadores existentes | Una ida al servidor (≤ 2 s), sin tocar escrituras, reglas comprobables por pruebas |
| A-2 | Calcular «Siguiente paso» y acciones en JS con los datos de las tablas | Viola RF-4 (el servidor decide) y daría resultados distintos según la tabla de origen (HU-1 «misma Ficha») |
| A-3 | Reescribir cada SP de acción para que llame a una función `fn_Orden_Puede_<X>` común | Máxima coherencia, pero redefine SP de dinero y devoluciones (`sp_Caja_*`, 048, 050, 058, 062, 064) con alto riesgo de regresión y fuera del alcance «sin cambios en las reglas». Se sustituye por la **prueba de paridad** RF-5 (§9.3). Queda como deuda para F3 |
| A-4 | Que la Ficha llame a los endpoints actuales (`Traza`, `Pago_Metodos`, `Orden_Estados`, `Caja_Recepcion_Consultar`…) desde el navegador y componga | 6–8 peticiones (riesgo para ≤ 2 s), cada una con su permiso propio (un interno con P-1 recibiría 403 sueltos) y reglas repartidas en el cliente |
| A-5 | Sustituir el modal Historial por la Ficha | Contradice PA-4 (conviven en F2-1) |
| A-6 | Casilla P-1 reutilizando `FACTURA_DELIVERY_CONSULTAR` | Contradice PA-4/PA-5 (casillas nuevas) y no cubre Nacional/API |
| A-7 | Tabla nueva de permisos por clave (`USUARIOS_PERMISO`) | Rompe el patrón vigente (columnas `BIT`, H1/H3) y la caché de `Usuario_Restricciones` |

---

## 5. Contratos

### 5.1 Migración 066 (`066_ficha_orden.up.sql` / `.down.sql`)
Convenciones de la 062–065: UTF-8 con BOM, CRLF, sin `USE`, `GO` por lote, mismos `SET`, todo repetible.

| # | Objeto | Acción | Base | Contenido |
|---|---|---|---|---|
| 0 | Compuerta | nuevo | — | `THROW 51461` si falta la 065 (`fn_Caja_Transferencia_Si_Llego`), la 049 (`fn_Factura_Bloqueos_Asignacion` con regla 50), la 058 (`fn_Caja_Pago_Metodo`), la 042 (`fn_SLS_WA_DatosFaltantes`) o las columnas `CIERRE_CAJA*` de la 031 |
| 1 | `USUARIOS_RESTRINCIONES.FICHA_ORDEN` | nuevo | patrón `LEGADO` de la 031 | Lote A: `IF COL_LENGTH(...,'FICHA_ORDEN') IS NULL ALTER TABLE ... ADD FICHA_ORDEN BIT NULL;` · Lote B: `UPDATE ... SET FICHA_ORDEN = 1 WHERE FICHA_ORDEN IS NULL;` (**todo interno**, PA-4) · Lote C: `ALTER COLUMN FICHA_ORDEN BIT NOT NULL` si admite NULL + `DF_USUARIOS_RESTRINCIONES_FICHA_ORDEN DEFAULT ((1))` si no existe |
| 2 | `USUARIOS_RESTRINCIONES.FICHA_LIQUIDACION` | nuevo | igual | Lote B: `SET FICHA_LIQUIDACION = CASE WHEN HOME_ADMINISTRATIVO = 1 OR FACTURACION = 1 OR FACTURA_CONSULTAR = 1 THEN 1 ELSE 0 END WHERE FICHA_LIQUIDACION IS NULL` (propuesta de HU-10; ver P-A en §11) · `DF ... DEFAULT ((0))` |
| 3 | `PRINT` | nuevo | — | «066: Ficha de la orden asignada a {n} usuarios internos; Ficha: ver liquidación a {m}.» (solo cuenta las filas del lote B de esa pasada) |
| 4 | `sp_Usuarios_Restricciones` | redefinido | **031** (copia literal) | + `R.FICHA_ORDEN, R.FICHA_LIQUIDACION` al final del `SELECT` |
| 5 | `sp_Usuarios_Consultar` | redefinido | **031** | + `ISNULL(R.FICHA_ORDEN, 0) AS FICHA_ORDEN, ISNULL(R.FICHA_LIQUIDACION, 0) AS FICHA_LIQUIDACION` al final |
| 6 | `sp_Usuarios_Insertar` | redefinido | **031** | + `@FICHA_ORDEN BIT = NULL, @FICHA_LIQUIDACION BIT = NULL` al final; `INSERT` con `ISNULL(@FICHA_ORDEN, 1)`, `ISNULL(@FICHA_LIQUIDACION, 0)`; `LOG_EVENTOS` acción `PERMISO_FICHA` si alguna queda en 1 |
| 7 | `sp_Usuarios_Modificar` | redefinido | **031** | + los dos parámetros (`NULL` = conservar el valor actual, como `CIERRE_CAJA`); `UPDATE` y rama `INSERT` con los nuevos; `LOG_EVENTOS` `PERMISO_FICHA` con antes/después si cambian |
| 8 | `sp_Orden_Ficha` | nuevo | — | §5.2 (solo lectura) |
| 9 | `sp_Orden_Ficha_Pago` | nuevo | — | §5.2 |
| 10 | `sp_Orden_Ficha_Entrega` | nuevo | — | §5.2 |
| 11 | `sp_Orden_Ficha_Liquidacion` | nuevo | — | §5.2 |
| 12 | Poscondición | nuevo | — | `THROW 51461` si falta una columna, un SP, o si el texto de algún `sp_Orden_Ficha*` contiene `INSERT INTO dbo.`, `UPDATE dbo.`, `DELETE`, `MERGE`, `sp_getapplock` o `EXEC dbo.sp_` (solo se admiten tablas variables) |

**`down` de la 066:** restaura los 4 SP desde `Tests/Referencias/*.pre066.sql`, `DROP` de los 4 `sp_Orden_Ficha*`, `DROP` de los dos `DF_` y de las dos columnas, `PRINT` de cuántos usuarios tenían cada casilla en 1 (se pierde la asignación: aviso, no compuerta; no hay datos de negocio). Compuerta `THROW 51462` solo si las columnas tienen dependencias inesperadas (`sys.sql_expression_dependencies` fuera de los objetos de la 066).

**Repetible:** segunda pasada del `up` no cambia nada (`WHERE ... IS NULL` vacío; `CREATE OR ALTER`). Un administrador que desmarca P-1 a alguien después del `up` no se ve afectado por otra pasada.

[Probable] La carpeta `mssql_database/Store Procedure/` es una exportación histórica: no se edita (como en la 031).

### 5.2 SP de lectura

Reglas comunes: `SET NOCOUNT ON; SET TRANSACTION ISOLATION LEVEL READ COMMITTED;` sin pistas de bloqueo, sin escrituras, sin parámetro de ejecutor (los permisos se deciden en C#; los SP no devuelven datos de otras órdenes). `@TIPO` fuera de `('D','E','A')`, `@CODIGO_ID < 1`, `@NFACTURA` vacía o > 20 → `THROW 51110` (texto de hoy «… no es válido»).

```sql
-- Contrato (no es la implementación)
CREATE OR ALTER PROCEDURE dbo.sp_Orden_Ficha
    @TIPO CHAR(1),                 -- 'D' Domicilio · 'E' Envío Nacional · 'A' bandeja API
    @CODIGO_ID INT = NULL,         -- id de FACTURA_DELIVERY / FACTURA_ENVIOS / FACTURA_API
    @NFACTURA NVARCHAR(20) = NULL, -- alternativa cuando la tabla no tiene el id
    @EMPRESA_ID INT = NULL         -- opcional con @NFACTURA
-- RS1 (0 o 1 fila): la foto (§5.2.1). Si @TIPO = 'A' y la factura API ya pasó a Domicilio o Nacional, RS1 es la de la orden destino y ORIGEN_API_ID = el id API.
-- RS2: candidatos cuando @NFACTURA coincide con más de una orden (TIPO, CODIGO_ID, NFACTURA, EMPRESA_ID, EMPRESA, ESTADO_TEXTO); RS1 vacío en ese caso.
```

#### 5.2.1 Columnas de RS1 (`Orden_Ficha_Foto`)

| Grupo | Columnas | Origen (reutilizado) |
|---|---|---|
| Identidad | `TIPO`, `CODIGO_ID`, `NFACTURA`, `EMPRESA_ID`, `EMPRESA`, `ORIGEN_API_ID`, `ES_API` | tabla del tipo; `FACTURA_API` destino (ADR 008) |
| Estado guardado | `ESTADO_TEXTO` (sin renombrar), `ESTADO_RECEPCION` (`ESTADO` bit), `RECIBIDA_FECHA` | tabla del tipo |
| Asignación vigente | `ASIGNACION_ID`, `ASIGNACION_ESTADO`, `MENSAJERO_ID`, `MENSAJERO` | `DELIVERY_ASIGNACION` + `DELIVERY` |
| Devolución | `DEVOLUCION_ID`, `DEVOLUCION_ESTADO` | `fn_Devolucion_Abierta(@NF)` (048) |
| Bloqueos de Ruta | `ASIGNAR_BLOQUEO`, `ASIGNAR_MENSAJE`, `QUITAR_BLOQUEO`, `QUITAR_MENSAJE` | `TOP (1) ... ORDER BY PRIORIDAD` de `fn_Factura_Bloqueos_Asignacion(@NF, tipo, '1' / '2')` (049) |
| Pago | `METODO` (`E/T/M/S`), `METODO_ID`, `TR_ID`, `TR_ESTADO` (`P/C/N`), `NO_CORREGIBLE`, `TRANSFERENCIA_P_ID`, `INCIDENCIA_ID`, `SI_LLEGO_PUEDE`, `SI_LLEGO_BLOQUEO`, `SI_LLEGO_TRANSFERENCIA_ID`, `PAGO_APLICADO` | `fn_Caja_Pago_Metodo` (062), `fn_Caja_Transferencia_Por_Confirmar` (043), `CAJA_PAGO_INCIDENCIA` abierta (058), `fn_Caja_Transferencia_Si_Llego` de la N vigente (065), `fn_Orden_Pago_Aplicado` (062) |
| Caja | `RECIBIDA_CAJA` (misma condición que la regla 50 de la 049), `RECEPCION_ID`, `RECEPCION_HOY`, `RECEPCION_CON_CIERRE` | `CAJA_RECEPCION_ORDEN`, `DELIVERY_ASIGNACION.ESTADO`, `fn_Cierre_Caja_Hoy()` |
| Bot | `CONVERSACION_ESTADO`, `ATENCION_ID` abierta, `DATOS_FALTANTES`, `SIN_WHATSAPP`, `SIN_COORDINAR` (no gestionada), `BOT_PAUSABLE` | `SLS_WA_*` y `fn_SLS_WA_DatosFaltantes` (042); condiciones copiadas literalmente de los SP de Atención/Gestionada/Pausar (B-0 las cita con archivo:línea) |
| Entrada | `RECIBIBLE` (`ESTADO_TEXTO IN ('FACTURADA','DESPACHADA')` y no API, copia de `sp_Recepcion_Recibir` 004), `EDITABLE` (regla de la 055, #258), `DEVOLVIBLE_EMPRESA` (regla de la 050) | copia literal de cada regla con cita |
| Liquidación | `LIQUIDACION_ID`, `LIQUIDACION_FECHA` | `NLIQUIDACION` → `ENTREGA_LIQUIDACION` (H9) |
| Sello | `SELLO CHAR(64)` | `HASHBYTES('SHA2_256', CONCAT(...todas las columnas anteriores...))` en minúsculas: cambia si cambia cualquier dato que la Ficha muestra o usa para decidir |

[Probable] Para `'E'` las columnas de pago, caja y bot salen `NULL`/0 (el bot no coordina nacionales, ADR 008; el dinero de nacionales no pasa por caja, spec de Trazabilidad).

#### 5.2.2 SP de pestañas (solo lectura, `@TIPO`, `@CODIGO_ID` ya resueltos)
- `sp_Orden_Ficha_Pago`: RS1 métodos de `CAJA_PAGO_METODO` de la orden (todos, con `ORIGEN`, montos, `REEMPLAZA_A_ID`, motivo, quién y cuándo: RN-12); RS2 transferencias `CAJA_TRANSFERENCIA` (estado, monto, informada/confirmada/no recibida: quién, cuándo, dónde, nota/motivo); RS3 vínculos `CAJA_TRANSFERENCIA_SI_LLEGO`; RS4 incidencias (`CASO`, motivo al resolver); RS5 eventos de pago aplicado (#287); RS6 comprobantes (`SLS_WA_COMPROBANTE_FACTURA`: id y fecha; el archivo se ve por `WhatsAppBot/Comprobante` con su permiso actual). **Sin totales del día ni de otras órdenes.**
- `sp_Orden_Ficha_Entrega`: RS1 asignaciones (mensajero, fecha, estado final, quién asignó si consta en `FACTURA_*_ESTADO_HIST`); RS2 entrega (fecha y autor de E. CLIENTE / E. TERMINAL desde el historial de estados, y si la marcó un interno); RS3 devoluciones `DELIVERY_DEVOLUCION` (motivo, fotos, estado con `fn_Devolucion_Estado_Texto`, aceptada, recepción en almacén, horas en almacén, entrega al comercio).
- `sp_Orden_Ficha_Liquidacion`: RS1 una fila: `ID_LIQUIDACION`, `FECHA_REGISTRO`, generada por (nombre), `ESTADO_FACTURACION`, factura SLS asociada (`NFACTURA`) y su estado guardado. **Sin montos de la liquidación.**

«Datos y conversación» no tiene SP nuevo: usa la `Cabecera` y los eventos de mensajes de `TrazaAsync` (mismos datos y escape que hoy).

### 5.3 Endpoints (`OrdenController`, todos `[HttpGet]`, `SinCache()`, JSON con los ajustes de `WhatsAppBotController`)

Control común (antes de leer la base): `!EsInterno()` → **403**; `!PermisosFicha.PuedeAbrir(permisos)` (= `FICHA_ORDEN`) → **403** sin cuerpo (empresas y mensajeros incluidos: HU-10). Errores de negocio en HTTP 200 `{ success:false, codigo, message }`.

**E1. `GET /Orden/Ficha`**
```json
{
  "request": {
    "type": "object",
    "properties": {
      "tipo": { "enum": ["D", "E", "A"] },
      "codigoId": { "type": "integer", "minimum": 1 },
      "nFactura": { "type": "string", "minLength": 1, "maxLength": 20, "description": "sin caracteres de control (ReglasDevolucion.MAX_NFACTURA)" },
      "empresaId": { "type": "integer", "minimum": 1 }
    },
    "oneOf": [ { "required": ["tipo", "codigoId"] }, { "required": ["nFactura"] } ]
  },
  "response200": {
    "type": "object", "required": ["success", "data"],
    "properties": {
      "success": { "const": true },
      "data": {
        "type": "object",
        "required": ["orden", "sello", "cabecera", "grupos", "pestanas"],
        "properties": {
          "orden": { "type": "object", "properties": { "tipo": { "enum": ["D", "E", "A"] }, "codigoId": { "type": "integer" }, "nFactura": { "type": "string" }, "empresaId": { "type": "integer" }, "origenApiId": { "type": ["integer", "null"] }, "asignacionId": { "type": ["integer", "null"] } } },
          "sello": { "type": "string", "pattern": "^[0-9a-f]{64}$" },
          "cabecera": {
            "type": "object",
            "properties": {
              "titulo": { "type": "string", "description": "T-F01" },
              "empresa": { "type": "string" },
              "tipo": { "enum": ["Domicilio", "Nacional"] },
              "estado": { "type": "string", "description": "valor guardado ESTADO_TEXTO, sin renombrar" },
              "bot": { "type": ["object", "null"], "description": "fila BotOrdenEstado tal como la devuelve Orden_Estados; null en Nacional (chip T-F07)" },
              "metodo": { "enum": ["E", "T", "M", "S", null] },
              "transferencia": { "enum": ["P", "C", "N", null] },
              "incidencia": { "type": "boolean" },
              "mensajero": { "type": ["string", "null"], "description": "null → chip T-F05" },
              "liquidacion": { "type": ["object", "null"], "properties": { "numero": { "type": ["integer", "null"] }, "fecha": { "type": ["string", "null"] }, "texto": { "type": "string", "description": "T-F03 o T-F04" } }, "description": "ausente sin P-2" }
            }
          },
          "siguientePaso": {
            "type": ["object", "null"],
            "properties": {
              "situacion": { "pattern": "^S-(0[1-9]|1[0-8])$" },
              "texto": { "type": "string", "description": "T-F11 a T-F28 (con {mensajero} resuelto en S-07)" },
              "acciones": { "type": "array", "maxItems": 2, "items": { "type": "string", "description": "clave de acción visible y habilitada" } },
              "requiereOtroPermiso": { "type": "boolean", "description": "true → mostrar T-F31 y ningún botón" }
            }
          },
          "grupos": {
            "type": "array",
            "items": {
              "type": "object",
              "properties": {
                "clave": { "enum": ["ENTRADA", "COORDINACION", "RUTA", "PAGO", "CAJA", "DEVOLUCION", "EMPRESA"] },
                "titulo": { "type": "string", "description": "T-F35" },
                "acciones": {
                  "type": "array", "minItems": 1,
                  "items": {
                    "type": "object", "required": ["clave", "texto", "habilitada", "lanzador"],
                    "properties": {
                      "clave": { "type": "string" },
                      "texto": { "type": "string", "description": "texto actual de la acción (PA-12)" },
                      "habilitada": { "type": "boolean" },
                      "motivo": { "type": ["string", "null"], "description": "T-F50 a T-F80 cuando habilitada = false" },
                      "lanzador": {
                        "type": "object",
                        "properties": {
                          "tipo": { "enum": ["modal", "pantalla", "enlace"] },
                          "destino": { "type": "string", "description": "clave del registro Orden_Ficha_Acciones.js" },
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
    "codigo": "VALIDACION | NO_EXISTE | AMBIGUA | ERROR",
    "message": "texto para el usuario (NO_EXISTE = T-F40)",
    "candidatos": "solo con AMBIGUA: [{ tipo, codigoId, nFactura, empresa, estado }]"
  },
  "errores_http": { "403": "no interno, sin sesión válida o sin FICHA_ORDEN" }
}
```

**E2. `GET /Orden/Ficha_Linea_Tiempo?tipo&codigoId`** → `{ success, data: <BotTraza | BotHistorialEnvio | BotHistorialApi> , plazoOrdenH }`, el **mismo objeto** que hoy devuelven `Traza` / `Historial_Envio` / `Historial_Api` (incluida la unión API + destino de `WA_Panel.cargarApi`, ahora en el servidor, y las rutas de fotos con `Url.Content`). Permiso: P-1 (HU-10). Errores: `VALIDACION`, `NO_EXISTE`.

**E3. `GET /Orden/Ficha_Pago?tipo&codigoId`** → `{ success, data: { metodos[], transferencias[], siLlego[], incidencias[], pagoAplicado[], comprobantes[], cobros[] | null } }`. Permiso P-3 = `EsAdministrador() || FACTURA_DELIVERY_ASIGNAR || CIERRE_CAJA` (si no, 403 y la pestaña no se ofrece). `cobros` = resultado de `objRecepcion.Trazabilidad_Orden` **solo si `EsAdministrador()`** (permiso actual de `Caja_Trazabilidad_Orden`, PA-6); si no, `null`. Solo `tipo = 'D'` (en Nacional la pestaña no se ofrece: PA-7).

**E4. `GET /Orden/Ficha_Entrega?tipo&codigoId`** → `{ success, data: { asignaciones[], entrega | null, devoluciones[] } }`. P-1.

**E5. `GET /Orden/Ficha_Datos?tipo&codigoId`** → `{ success, data: { cabecera (Cliente, Celular, Direccion, Sector, Ubicacion, Ruta, Empresa), mensajes[] } }` desde `TrazaAsync` (`D`) o `HistorialEnvioAsync` (`E`, sin teléfonos como hoy). P-1.

**E6. `GET /Orden/Ficha_Liquidacion?tipo&codigoId`** → `{ success, data: { liquidacion | null } }`. Permiso P-2 (`FICHA_LIQUIDACION`), si no 403.

Validación C# (antes del SP, `ReglasFichaOrden.ValidarReferencia`): `tipo` en lista cerrada (mayúsculas), `codigoId > 0`, `nFactura` recortada 1–20 sin controles, `empresaId > 0` si llega; fallo → `VALIDACION` sin tocar la base. Todo con parámetros Dapper.

Rutas nuevas en `_ConfiguracionRutas.cshtml`: `API_URLS.orden_ficha = { ficha, lineaTiempo, pago, entrega, datos, liquidacion }`. `_Layout.cshtml`: `window.SLS_FICHA = { puede: @(interno && FICHA_ORDEN), liquidacion: @(interno && FICHA_LIQUIDACION) }` (solo indica qué pintar; el servidor vuelve a comprobar).

### 5.4 Errores
| N.º | Uso |
|---|---|
| 51110 | validación en los SP de lectura (reutilizado) |
| 51461 | compuertas y poscondición del `up` de la 066 (siguen «REGLA» en `ReglaNegocioException`) |
| 51462 | compuerta del `down` |

Códigos JSON nuevos: `NO_EXISTE` (ya existe en el panel), `AMBIGUA`.

---

## 6. Reglas calculadas en el servidor

### 6.1 «Siguiente paso» (`ReglasFichaOrden.SiguientePaso(foto)`)
Función pura: evalúa las 18 situaciones en el orden de precedencia aprobado (PA-8) y devuelve la primera que cumple. Cada predicado usa **solo** columnas de la foto.

| Prec. | Id | Predicado sobre la foto | Principal · secundaria |
|---|---|---|---|
| 1 | S-11 | `INCIDENCIA_ID != null` | `INCIDENCIA_REVISAR` |
| 2 | S-10 | `ESTADO = 'E. CLIENTE' && TR_ESTADO = 'P'` (`TRANSFERENCIA_P_ID != null`) | `PAGO_CONFIRMAR` · `PAGO_NO_RECIBIDA` |
| 3 | S-06 | `ESTADO = 'ASIGNADA' && DEVOLUCION_ESTADO = 'POR REVISAR'` | `DEV_ACEPTAR` · `DEV_RECHAZAR` |
| 4 | S-08 | `DEVOLUCION_ESTADO = 'PENDIENTE ALMACEN'` ¹ | `RECIBIR_ALMACEN` |
| 5 | S-04 | `ESTADO = 'PENDIENTE' && ATENCION_ID != null` | `ATENCION_RESUELTA` |
| 6 | S-03 | `ESTADO = 'PENDIENTE' && (DATOS_FALTANTES != '' || SIN_WHATSAPP)` | `COMPLETAR_DATOS` |
| 7 | S-02 | `ESTADO = 'DESPACHADA'` | `RECIBIR_PAQUETE` |
| 8 | S-05 | `ESTADO = 'PENDIENTE'` | `ASIGNAR` |
| 9 | S-09 | `ESTADO = 'EN ALMACEN'` | `ASIGNAR` · `DEVOLVER_COMERCIO` |
| 10 | S-12 | `ESTADO = 'E. CLIENTE'` (sin P ni incidencia) | `RECIBIR_COBRO` |
| 11 | S-17 | `TIPO = 'E' && ESTADO = 'ASIGNADA'` | `IR_ASIGNACION_NACIONAL` (pantalla) |
| 12 | S-07 | `TIPO = 'D' && ESTADO = 'ASIGNADA'` | — (texto con `{mensajero}`) |
| 13 | S-01 | `ESTADO = 'FACTURADA'` | — |
| 14 | S-13 | `ESTADO = 'RECIBIDA' && LIQUIDACION_ID == null` | — |
| 15 | S-15 | `ESTADO = 'DEVUELTA'` | — |
| 16 | S-14 | `ESTADO = 'RECIBIDA' && LIQUIDACION_ID != null` | — |
| 17 | S-16 | `ESTADO IN ('ANULADA','DEVUELTA AL COMERCIO')` | — |
| 18 | S-18 | `TIPO = 'E' && ESTADO = 'E. TERMINAL'` | — |
| — | (ninguna) | orden API aún en la bandeja sin destino, u otro estado no previsto | `siguientePaso = null`: el bloque no se muestra (ver P-D en §11) |

¹ [Seguro] `PENDIENTE ALMACEN` es estado de `DELIVERY_DEVOLUCION`, no de la orden (048); con la invariante del ADR 018 la orden está `ASIGNADA`.

Después, por usuario: las acciones de la situación se filtran con §6.2. Si alguna es **visible y habilitada** se envían sus claves; si la situación tiene acción pero el usuario no tiene el permiso de ninguna → `acciones = []`, `requiereOtroPermiso = true` (T-F31). Una acción de la situación nunca sale deshabilitada en el bloque (si el estado la bloquea, se omite: por construcción no debería ocurrir y lo vigila la prueba de coherencia).

**Revisión del catálogo (el dueño lo aprobó tal cual; observaciones para su conocimiento, sin cambiarlo):**
- [Probable] **S-16 con pago aplicado:** por el ADR 020, una orden `DEVUELTA AL COMERCIO` con transferencia trasladada **entra en Recibir dinero** del mensajero de la devolución. Mientras no se cobre, «Orden cerrada» es engañoso (P-C en §11).
- [Seguro] **Órdenes API sin destino** no caen en ninguna situación (P-D).
- [Probable] **S-18 / S-13 en Nacional:** una `E. TERMINAL` puede estar aún sin liquidar (057); T-F28 dice «Sin pasos pendientes». Menor; se deja como está.
- [Seguro] Las situaciones son excluyentes por `ESTADO` salvo S-11/S-10/S-12 (todas `E. CLIENTE`) y S-03/S-04/S-05 (todas `PENDIENTE`), que la precedencia ya ordena.

### 6.2 Acciones (`ReglasFichaOrden.Acciones(foto, permisos)`)
Visibilidad = **permiso actual de la acción** (y del lanzador cuando difiere) y que aplique al tipo (PA-7: en Nacional se ocultan bot, pago, caja y devolución). Habilitación = predicado de estado tomado de la **misma función o condición** que usa la acción al ejecutarse.

| Grupo | Clave · texto actual | Visible si (permiso actual) | Habilitada si (estado) | Motivo | Lanzador |
|---|---|---|---|---|---|
| Entrada | `RECIBIR_PAQUETE` · Recibir | `CARGAR_FACTURAS` (`DespachoController.PuedeRecibir`) | `RECIBIBLE` | T-F50; API: T-F51 | pantalla Recepción |
| Entrada | `EDITAR` · Editar | permiso actual de Inicio E. «Actuar como» [Probable, B-0] | `EDITABLE` (regla 055, #258) | T-F52 | pantalla Inicio E. |
| Entrada | `DEVOLVER_EMPRESA` · Devolver | `FACTURA_DELIVERY_ELIMINAR` / `FACTURA_ENVIOS_ELIMINAR` u otro que use hoy `Factura_*_Devolver_Lote` [Probable, B-0] | `DEVOLVIBLE_EMPRESA` (050: `FACTURADA/DESPACHADA/PENDIENTE`) | T-F53 | modal `SLS_DevolverOrden.abrir` |
| Coordinación | `COMPLETAR_DATOS` · Completar datos | `FACTURA_DELIVERY_MODIFICAR` **y** `FACTURA_DELIVERY_CONSULTAR` (abre el Historial) | `DATOS_FALTANTES != ''` o `SIN_WHATSAPP` (mismo predicado que muestra el formulario hoy) | T-F54 | `WAPanel.abrirTraza(..., { enfocar: "completar" })` |
| Coordinación | `ATENCION_RESUELTA` · Marcar atención resuelta | `FACTURA_DELIVERY_ASIGNAR` y `_CONSULTAR` | `ATENCION_ID != null` | T-F55 | `WAPanel.abrirTraza(..., { enfocar: "resolver" })` |
| Coordinación | `MARCAR_GESTIONADA` · Marcar como gestionada | `FACTURA_DELIVERY_ASIGNAR` (+ `_CONSULTAR`) | `SIN_COORDINAR` | T-F56 | `WAPanel.abrirTraza(..., { enfocar: "gestionar" })` |
| Coordinación | `CONTACTAR` · Contactar | `FACTURA_DELIVERY_ASIGNAR` (vista Sin coordinar) | celular válido | T-F57 | `WASinCoordinarVista.abrirContactar` |
| Coordinación | `PAUSAR_BOT` · Pausar el bot | `FACTURA_DELIVERY_ASIGNAR` (`ConversacionPausar`) | `BOT_PAUSABLE` | T-F58 | `WAListasRuta.abrirPausar` |
| Ruta | `ASIGNAR` · Asignar | `FACTURA_DELIVERY_ASIGNAR` / `FACTURA_ENVIOS_ASIGNAR` | D: `ESTADO IN ('PENDIENTE','EN ALMACEN') && ASIGNACION_ID == null && ASIGNAR_BLOQUEO == null`; E: `PENDIENTE` (064) | T-F59 o `ASIGNAR_MENSAJE` de la función | pantalla Asignación |
| Ruta | `QUITAR` · Quitar | `FACTURA_DELIVERY_QUITAR` / `FACTURA_ENVIOS_QUITAR` | `ASIGNACION_ID != null && QUITAR_BLOQUEO == null` | T-F70 (regla 50) o `QUITAR_MENSAJE` | pantalla Asignación |
| Pago | `CORREGIR_METODO` · Corregir método de pago | todo interno (`PagoMetodoCorregir`) | `METODO != null && NO_CORREGIBLE == null` (`fn_Caja_Pago_Metodo`) | T-F71 (o texto actual de `TEXTOS_BLOQUEO` según `NO_CORREGIBLE`) | `WAPagoMetodoPanel.abrirPorCodigo` |
| Pago | `PAGO_CONFIRMAR` / `PAGO_NO_RECIBIDA` · Confirmar · No recibida | `PermisosPanelBot.Puede(PagoConfirmar)` | `TRANSFERENCIA_P_ID != null` | T-F72 | `WAPagosPanel.abrir({ codigoId })` |
| Pago | `INCIDENCIA_REVISAR` · Revisar | `PagoIncidenciaResolver` | `INCIDENCIA_ID != null` | T-F73 | `WAPagosPanel.abrir({ codigoId, pestana: "incidencias" })` |
| Pago | `SI_LLEGO` · La transferencia sí llegó | `ReglasTransferencia.PuedeConfirmar` | `SI_LLEGO_PUEDE` (`fn_Caja_Transferencia_Si_Llego`) | T-F74 | `WAPagoMetodoPanel.abrirSiLlegoPorCodigo` (`DONDE = 'HISTORIAL'`, CK vigente) |
| Caja | `RECIBIR_COBRO` · Recibir | `ReglasCierre.PuedeRecibirDinero` | `ESTADO = 'E. CLIENTE' && !RECIBIDA_CAJA && TRANSFERENCIA_P_ID == null && INCIDENCIA_ID == null` (`fn_Caja_Recepcion_Ordenes`) | T-F75 / T-F76 | pantalla Recibir dinero con la orden buscada |
| Caja | `ANULAR_COBRO` · Anular cobro | `ReglasCierre.PuedeOperar` | `RECEPCION_HOY && !RECEPCION_CON_CIERRE` | T-F77 | pantalla Recepciones de hoy |
| Devolución | `DEV_ACEPTAR` / `DEV_RECHAZAR` · Aceptar · Rechazar | `EsAdministrador()` (`Devolucion_Revisar`) | `DEVOLUCION_ESTADO = 'POR REVISAR'` | T-F78 | modal actual de la Consulta (#231) |
| Devolución | `RECIBIR_ALMACEN` · Recibir en almacén | `PuedeRecibirAlmacen` | `DEVOLUCION_ESTADO = 'PENDIENTE ALMACEN'` | T-F79 | `HA_Almacen_Abrir("recibir", nf)` |
| Devolución | `DEVOLVER_COMERCIO` · Devolver al comercio | `EsAdministrador()` | `ESTADO = 'EN ALMACEN'` | T-F80 | `HA_Almacen_Abrir("comercio", nf)` [Probable] |
| Empresa | `IR_LIQUIDACION` · Ir a Liquidación | P-2 | siempre | — | enlace a la pantalla actual |

Notas:
- [Seguro] Correcciones a la columna «Permiso» de la spec §5 (informativas, el permiso real manda): Recibir paquete = `CARGAR_FACTURAS`; Recibir en almacén = `PuedeRecibirAlmacen` (que hoy equivale a administrador); Completar datos = `FACTURA_DELIVERY_MODIFICAR`.
- Un grupo sin acciones visibles no se envía (HU-4). El orden de grupos y acciones es fijo (tabla).
- `RF-5`: el predicado de cada fila es la condición que la acción comprueba hoy; donde vive dentro de un SP de escritura (Recepción, Atención, Gestionada, Pausar, Devolver a la empresa, Editar), `sp_Orden_Ficha` la **copia literal con cita archivo:línea** y la prueba de paridad (§9.3) ejecuta la acción real.

### 6.3 Permisos de la Ficha (`PermisosFicha`)

| Id | Casilla (T-F90) | Columna | Controla | Asignación inicial (066) | Nuevos usuarios |
|---|---|---|---|---|---|
| P-1 | Ficha de la orden | `FICHA_ORDEN` | E1, E2, E4, E5; abrir desde el número | **todo interno** (todas las filas de `USUARIOS_RESTRINCIONES`) | marcada por defecto (`DF 1`, `ISNULL(@,1)` y casilla marcada al crear) |
| P-2 | Ficha: ver liquidación | `FICHA_LIQUIDACION` | E6, chip de liquidación, acción `IR_LIQUIDACION` | `HOME_ADMINISTRATIVO` o `FACTURACION` o `FACTURA_CONSULTAR` (P-A) | desmarcada (`DF 0`) |
| P-3 | (sin casilla) | — | E3 | `EsAdministrador() || FACTURA_DELIVERY_ASIGNAR || CIERRE_CAJA` | — |

Tras guardar un usuario, `BaseController.InvalidarPermisos` (ya existe) hace efectivo el cambio en ≤ 1 petición. Las casillas se marcan y desmarcan como cualquier otra en Opciones › Usuarios (H3).

---

## 7. Interfaz

### 7.1 Módulos
- **`Orden_Ficha_Vista.js`** (UMD puro, probado con `node --test`): `htmlModal()`, `htmlCabecera(d)`, `htmlSiguientePaso(sp, acciones)`, `htmlGrupos(grupos, { movil })`, `htmlPestanas(lista, activa)`, `htmlPago(d)`, `htmlEntrega(d)`, `htmlDatos(d)`, `htmlLiquidacion(d)`, `htmlCandidatos(lista)`, `htmlNumero(ref, htmlActual, puede)`. Todo texto pasa por `WAChips.esc`. Cabecera en el orden de HU-2; chips del bot con `WAChips.htmlColumna(bot, ctx)`; método/confirmación/incidencia con los chips de `WA_Pago_Metodo`. Nunca construye «Pagada»/«Pago: Pendiente».
- **`Orden_Ficha.js`** (pegamento jQuery/Bootstrap): `SLS_Ficha = { abrir(ref, opciones), numero(ref, htmlActual), recargar(), estado() }`. Manejador delegado único `click` en `[data-sls-ficha]` (`.slsFicha` namespace). Pide E1 y E2 en paralelo; las demás pestañas se cargan al abrirlas (y se recargan tras una acción solo si están abiertas). Guarda `{ ref, pestana, sello, cambio, opener }`.
- **`Orden_Ficha_Acciones.js`**: registro `{ destino: function (parametros, fin) }` para cada lanzador de §6.2. Antes de lanzar: oculta la Ficha (sin destruir estado); al `hidden.bs.modal` del modal de la acción (o al callback `alCerrar` en `abrirTraza`) llama a `fin()` → reabre la Ficha y `recargar()`. Pantallas: cierra la Ficha y navega con `SLS_Abrir_Modulo(mod, "?ficha=" + clave + "&nf=" + nf + "&emp=" + id)`.

### 7.2 Modal escritorio / móvil
- `modal-xl modal-dialog-scrollable modal-fullscreen-lg-down`; título T-F01 con `fa-file-invoice` y `id` para `aria-labelledby`; foco al título al abrir (como el Historial); Esc, X y «Cerrar» (T-F37) cierran; el foco vuelve al número que la abrió (o se busca por `data-sls-ficha-id` si la tabla se redibujó).
- Orden visual: cabecera (chips con texto y `aria-label`) → `alert alert-primary` «Siguiente paso» (T-F10 + texto; botones `btn-sm`, en móvil `w-100`) → 7 cajas `border rounded p-2` en fila (≥ 992 px) / `<details>` apiladas (< 992 px) → pestañas → cuerpo.
- Acción deshabilitada: `<button disabled aria-disabled="true" aria-describedby="motivo-X">` + `<div id="motivo-X" class="small text-body-secondary">` con el motivo **visible** (no solo tooltip). Contraste ≥ 4.5:1 (`#4b5563`). Controles ≥ 44 × 44 px en móvil (`wa-btn-44`). Foco visible `outline 3px #1d4ed8`. `aria-live="polite"` para «Cargando…» y el resultado de recargas.
- Sin P-1 la Ficha no existe para ese usuario: `SLS_FICHA.puede = false` → `SLS_Ficha.numero` devuelve `htmlActual` sin tocar.

### 7.3 Enganche del número (todas las tablas, PA-2)
Cada renderizador sustituye su HTML del número por `SLS_Ficha.numero(ref, htmlActual)`, donde `ref` lleva lo que la fila ya tiene. Con P-1 el número es `<button type="button" class="btn btn-link p-0 fw-bold text-primary sls-ficha-num" data-sls-ficha data-tipo data-id | data-nf data-emp>` con `fa-file-invoice`; sin P-1, `htmlActual` (lo de hoy, incluido el `data-wa-traza` de la Consulta que abre el Historial).

| # | Tabla | Archivo:ubicación | `ref` | Certeza |
|---|---|---|---|---|
| 1 | Entrega Domicilio › Consulta | `Home_A_F_D_Consulta.js:94-97` (`WAPanel.numeroFactura`) | `D` + `CODIGO_ID` | [Seguro] |
| 2 | Entrega Domicilio › Asignación (tabla y lista del escáner) | `Home_A_F_D_Asignacion.js:115, 177, 186` | `nf` + `EMPRESA_ID` si viene | [Probable] |
| 3 | Envío Nacional › Consulta | `Home_A_F_E_Consulta.js:78` | `E` + `CODIGO_ID` | [Seguro] |
| 4 | Envío Nacional › Asignación | `Home_A_F_E_Asignacion.js:46, 134` | `nf` (+ empresa) | [Probable] |
| 5 | Facturas API | `Factura_API.js:92` | `A` + `CODIGO_ID` | [Seguro] |
| 6 | Recepción (por recibir y recibidos) | `Despacho/Recepcion.js:60, 92` | `nf` + tipo de la fila | [Probable] |
| 7 | Sin coordinar | `WA_Sin_Coordinar.js:351` (`htmlFactura`) | `D` + `CodigoId` | [Seguro] |
| 8 | Pagos por confirmar e Incidencias | `WA_Pagos.js` | `D` + id de la fila | [Probable] |
| 9 | Recibir dinero (por cobrar, No recibidas) | `Caja_Recepcion.js`, `Caja_Recepcion_Transferencias.js` | `nf` | [Probable] |
| 10 | Recepciones de hoy | `Caja_Recepcion.js` | `nf` | [Probable] |
| 11 | Listas por ruta | `WA_Listas.js:141` | `D` + id | [Seguro] |
| 12 | Paquetes en el almacén | `Home_Administrativo.js:429` | `nf` | [Seguro] |
| 13 | Cierre de caja › Paso 2 (Verificar con el banco) | `Cierre_Caja_Transferencias.js` | `nf` | [Probable] |
| 14 | Historial de cierres › Trazabilidad de una orden | `Cierre_Caja_Trazabilidad.js` | `nf` | [Probable] |

Fuera: reportes (PA-2), Torre de control (no lista órdenes: `Dashboard.cshtml` sin número de factura, [Seguro]). Una fila con solo `nf` que coincide con varias órdenes muestra la lista de candidatos (P-B).

Tabla de origen refrescada al cerrar si `cambio = true`: `$(document).trigger("slsOrdenCambiada", ref)`; cada pantalla que ya tiene una función de recarga (`recargar` de la Consulta, `WAPagosPanel.recargar`, Sin coordinar `cargar`, etc.) se suscribe en una línea, sin perder filtro ni página (`ajax.reload(null, false)`).

### 7.4 Ganchos mínimos en módulos existentes (sin cambiar su comportamiento actual)
- `WA_Panel.js` `abrirTraza(id, opciones)`: acepta `opciones.alCerrar` (ya existe internamente) y `opciones.enfocar ∈ {completar, resolver, gestionar}` → tras pintar, enfoca/abre ese bloque.
- `WA_Pagos.js` `abrir(opciones)`: `opciones.codigoId` filtra o enfoca la fila de esa orden; `opciones.pestana = "incidencias"`.
- `WA_Sin_Coordinar_Vista.js`: exporta `abrirContactar(fila, opener)` (función existente) en `WASinCoordinarVista`.
- `WA_Listas_Ruta.js`: exporta `abrirPausar(codigoId, opener)` (modal existente).
- Si al implementar un lanzador resulta que la acción no existe como acción por orden, **se retira de la Ficha** (spec §5), nunca se crea un formulario nuevo; `frontend-dev` lo anota en sus notas de implementación.

### 7.5 Pantallas destino con la orden ya buscada (PA-3)
`?ficha=<clave>&nf=<n>&emp=<id>` lo lee la inicialización de: Recepción (`Recepcion.js`: rellena el escáner y marca la fila), Asignación Domicilio/Nacional (rellena `txtNFactura` sin enviar), Recibir dinero (`Caja_Recepcion.js`: consulta por factura como hoy), Recepciones de hoy (filtra), Inicio E. (abre el editor si está permitido). Valores validados con la misma regla que el campo de cada pantalla; nunca se ejecuta la acción sola.

---

## 8. Seguridad
- **Autenticación/autorización:** `[ValidarSesion]` + `EsInterno()` + `FICHA_ORDEN` en cada GET antes de leer la base; P-2/P-3 por pestaña; cada acción sigue validando en su endpoint actual (HU-4 «el servidor sigue comprobando»). Empresas y mensajeros: 403 sin datos.
- **Validación de entradas:** lista cerrada de `tipo`, enteros > 0, `nFactura` 1–20 sin controles, query de pantallas destino revalidada; Dapper parametrizado; SP de lectura con `THROW 51110`.
- **Solo lectura comprobable:** poscondición de la 066 y prueba estática sin `INSERT/UPDATE/DELETE/MERGE/applock/EXEC sp_` en los `sp_Orden_Ficha*`; prueba SQL de checksum antes/después (HU-1 «abrir no cambia nada»); E1–E6 solo `GET` sin `TempData` ni auditoría (PA-10: no se registra la apertura).
- **Exposición:** sin totales del día ni datos de otras órdenes (RF-8); cobros detallados solo administrador; teléfonos solo en «Datos y conversación» y como hoy en el Historial; comprobantes por el endpoint actual con su permiso.
- **XSS:** todo texto escapado en `Orden_Ficha_Vista.js`; los motivos y textos del servidor son constantes de `TextosFicha`, igualmente escapados.
- **Secretos:** ninguno nuevo. **CSRF:** no aplica (solo GET); los POST de las acciones conservan su antiforgery.
- **Gobernanza nivel 3:** la 066 **escribe en producción** las dos casillas para los usuarios existentes (asignación de permisos). Compuerta humana: correr `066_ficha_orden_previa.sql` (solo lectura: cuántos internos recibirán P-1 y P-2, con nombres) en production y anotar el resultado en el vault **antes** de desplegar. Nada se despliega a producción sin el flujo normal (PR a development → pruebas → PR development → production).

---

## 9. Pruebas a escribir

### 9.1 C# (`Tests/Ficha/`, registradas en `Tests/WhatsAppUnitTests.cs`)
- `ReglasFichaOrdenSiguientePasoTests`: **un caso por situación S-01…S-18**, más precedencia (S-11 sobre S-10; S-04 sobre S-03 sobre S-05; S-06 sobre S-08), `S-07` con `{mensajero}`, API sin destino → `null`, sin permiso → `requiereOtroPermiso` sin botones.
- `ReglasFichaOrdenAccionesTests`: por acción de §6.2: oculta sin permiso, visible y deshabilitada con el motivo exacto, habilitada; grupo vacío no se envía; Nacional oculta bot/pago/caja/devolución (PA-7); `ASIGNAR_MENSAJE` de la función se usa como motivo cuando existe.
- `PermisosFichaTests`: P-1/P-2/P-3 y combinaciones con `PermisosPanelBot`, `ReglasCierre`, `ReglasDevolucion`.
- `TextosFichaTests`: cada T-F coincide con la tabla aprobada de la spec §8; **ningún texto ni respuesta serializada contiene «Pagada», «Pago: Pendiente» ni «Pendiente de pago»** (RF-3).
- `OrdenControllerTests` (con `Negocio()` y `Usuario()` sustituibles como en `WhatsAppBotController`): 403 a empresa, mensajero, interno sin P-1, sin sesión; 403 en E3 sin P-3 y E6 sin P-2; `VALIDACION` con tipo/ids/nFactura inválidos sin llamar a la base; `NO_EXISTE` con T-F40; `AMBIGUA` con candidatos; cabecera sin `liquidacion` sin P-2; `cobros = null` si no es administrador.
- `Migracion066Tests` (estáticas): sin `USE`; compuertas; columnas con `IF COL_LENGTH`; `UPDATE ... WHERE ... IS NULL`; los 4 SP = `pre066` + solo los bloques nuevos; `pre066` = lo que restaura el `down`; `sp_Orden_Ficha*` sin escrituras; usa `fn_Factura_Bloqueos_Asignacion`, `fn_Caja_Pago_Metodo`, `fn_Caja_Transferencia_Si_Llego`, `fn_Devolucion_Abierta`.
- `CDUsuarioFichaTests`: `Insertar/Modificar` envían `@FICHA_ORDEN`/`@FICHA_LIQUIDACION`; `CN_Usuarios` no los anula.

### 9.2 JS (`node --test`, `Tests/Ficha/`)
- `orden-ficha-vista.test.js`: orden de la cabecera, chips con texto y `aria-label`, T-F05/06/07 en datos vacíos, motivo visible con `aria-describedby`, `<details>` en móvil, pestañas según `pestanas`, escape de HTML, sin «Pagada».
- `orden-ficha-numero.test.js`: con `puede=false` devuelve exactamente `htmlActual`; con `true` emite `data-sls-ficha` con `tipo/id` o `nf/emp`.
- `orden-ficha-acciones.test.js`: cada `destino` de §6.2 existe en el registro y llama al lanzador con los parámetros; pantalla → `SLS_Abrir_Modulo` con query válida.
- Regresión de los ganchos: `wa-panel` (`abrirTraza` sin opciones igual que hoy), `wa-pagos`, `wa-sin-coordinar`, `wa-listas-ruta`.
- `notas-version.test.js`, `publicacion-js-csproj.test.js` (los 3 JS y el CSS en el `.csproj`).

### 9.3 SQL (`mssql_database/tests/`, cada caso en transacción revertida)
- `066_ficha_orden_casos.sql`: fixtures por situación S-01…S-18 → `sp_Orden_Ficha` devuelve las columnas esperadas; resolución por `nf` única, ambigua (RS2) e inexistente; API con y sin destino; **checksum de las tablas de la orden antes/después de llamar a los 4 SP = igual**; 51110 con entradas inválidas; usuarios: `up` asigna P-1 a todos y P-2 según regla, segunda pasada no cambia, `Modificar` con `NULL` conserva, con 0/1 cambia y deja `LOG_EVENTOS PERMISO_FICHA`.
- `066_ficha_orden_paridad.sql` (**RF-5**): por fixture y por acción con SP de escritura (asignar `FUNCION 1`, quitar `FUNCION 2`, `sp_Recepcion_Recibir`, Confirmar, No recibida, Corregir, «sí llegó», resolver incidencia, Recibir almacén, Devolver al comercio, Atención, Gestionada, Pausar, Devolver a la empresa): si la foto dice habilitada → ejecutar la acción real **no** falla por regla de estado; si dice deshabilitada → falla con su código actual. Todo en `BEGIN TRAN … ROLLBACK`.
- `Tests/Ficha/Integracion/migracion_066.ps1`: up/down/up en LocalDB sobre copia desechable (como `migracion_064/065.ps1`), con el `PRINT` de conteos y `down` que restaura `pre066`.
- `066_ficha_orden_previa.sql` (solo lectura, para producción): conteo y nombres de internos que reciben P-1 y P-2.

### 9.4 Criterios → pruebas
| Criterio | Pruebas |
|---|---|
| HU-1 abrir desde las 14 tablas, misma Ficha, abrir no cambia nada | numero.test, checksum 066, lista QA del inventario §7.3 |
| HU-2 cabecera, sin «Pagada» | vista.test, TextosFichaTests |
| HU-3 Siguiente paso 100 % (≥ 1 caso por situación) | SiguientePasoTests, 066 casos |
| HU-4 acciones, motivo, oculta sin permiso, servidor sigue comprobando | AccionesTests, paridad RF-5, controladores actuales sin cambios |
| HU-5…HU-9 pestañas | ControllerTests, vista.test, 066 casos |
| HU-10 permisos | PermisosFichaTests, ControllerTests 403, 066 usuarios |
| HU-11 novedades | notas-version.test |
| HU-12 Nacional y API | SiguientePaso S-17/S-18, API con destino, PA-7 |
| ≤ 2 s p95 | QA en development (50 aperturas) |

---

## 10. Plan de implementación

Rama nueva desde `origin/development` actualizado (`git pull --tags` antes): `feat/298-f2-1-ficha-orden`. Sin commit ni push sin autorización del dueño. Finales de línea de cada archivo conservados.

### 10.1 `backend-dev` (SQL, C#, CI)
- **B-0** Verificar en el worktree y en una copia de development: cuerpos vigentes de los 4 SP de usuarios = 031 (`sys.sql_modules`); que ninguna migración posterior los cambió; libres 51461/51462; nombres y firmas de `fn_Caja_Transferencia_Por_Confirmar`, `fn_Orden_Pago_Aplicado`, `fn_SLS_WA_DatosFaltantes`; **citar archivo:línea** de cada regla de estado copiada (004 Recepción, 055 Editar #258, 050 Devolver a la empresa, 019/040/020 Atención/Gestionada/Pausar, permiso de Devolver lote y de Inicio E.); `NLIQUIDACION` y su limpieza al anular; condición de «recepción con cierre» para Anular cobro.
- **B-1** `Tests/Referencias/*.pre066.sql` (4 SP, cuerpo 031).
- **B-2** `066_ficha_orden.up.sql` / `.down.sql` (§5.1, §5.2).
- **B-3** `066_ficha_orden_casos.sql`, `066_ficha_orden_paridad.sql`, `066_ficha_orden_previa.sql` (§9.3).
- **B-4** `Tests/Ficha/Integracion/migracion_066.ps1`.
- **B-5** CapaEntidad: `Usuario_Restricciones` y `Usuario` (+2), `Orden/Orden_Ficha_Foto.cs`, `Orden/Orden_Ficha.cs` (respuesta de §5.3 y DTO de pestañas).
- **B-6** CapaDatos: `CD_Usuario` (+2 parámetros), `CD_Orden_Ficha` (`QueryMultipleAsync` de los 4 SP).
- **B-7** CapaNegocio: `TextosFicha`, `PermisosFicha`, `ReglasFichaOrden` (pura), `CN_Orden_Ficha` (resolución, composición, `CN_WhatsAppBot.OrdenEstadosAsync/TrazaAsync/HistorialEnvioAsync/HistorialApiAsync`, `CN_Caja_Recepcion.Trazabilidad_Orden` solo administrador, unión API + destino como `WA_Panel.cargarApi`).
- **B-8** `OrdenController` (E1–E6) con `Negocio()`/`Usuario()` virtuales; rutas en `_ConfiguracionRutas.cshtml`; `window.SLS_FICHA` en `_Layout.cshtml`.
- **B-9** `.csproj` de las 4 capas; compilar con el comando del `AGENTS.md`; correr lo del CI (`csc` + `WhatsAppUnitTests.exe` y `node --test`).

### 10.2 `frontend-dev` (interfaz, WCAG 2.1 AA)
- **F-0** Fixtures JSON de E1–E6 a partir de §5.3 (permiten trabajar sin el backend).
- **F-1** `Orden_Ficha_Vista.js` + `CSS/Orden/Orden_Ficha.css` (§7.1, §7.2).
- **F-2** `Orden_Ficha.js` (modal, carga en paralelo, pestañas perezosas, sello y `slsOrdenCambiada`, foco y Esc, candidatos).
- **F-3** `Orden_Ficha_Acciones.js` y ganchos de §7.4.
- **F-4** Enganche del número en las 14 tablas (§7.3) y suscripción a `slsOrdenCambiada`.
- **F-5** Pantallas destino con `?ficha=` (§7.5).
- **F-6** Usuarios: 2 casillas en `_Usuario_Procesos.cshtml` (texto T-F90, `aria-describedby` con ayuda breve) y P-1 marcada en `Nuevo_Usuario`.
- **F-7** Accesibilidad (§7.2) y revisión a 360, 768, 992, 1280 y 1440 px.
- **F-8** Novedades (`Notas_Version.js`, punto «Nuevo» con «Dónde:», `para: ["Interno"]`, texto a aprobar por el dueño) + clave nueva de `NOVEDADES` en `Tutor.js`; `.csproj` con los JS y el CSS.

### 10.3 `qa-engineer`
- **Q-1** Pruebas C# de §9.1 y JS de §9.2 (si backend/frontend no las dejaron completas); runner actualizado.
- **Q-2** SQL de §9.3 y `migracion_066.ps1` en LocalDB.
- **Q-3** README: versión menor, registro de cambios (migración 066, casillas, `OrdenController`) y número de pruebas (sin fijar la versión en las pruebas); documentación JSDoc/XML de `SLS_Ficha`, `ReglasFichaOrden` y los ganchos.
- **Q-4** Navegador en development.slsrd.com con el usuario de prueba: las 14 tablas abren la Ficha; 50 aperturas (p95 ≤ 2 s); cada acción desde la Ficha y desde su sitio actual da el mismo resultado; interno sin P-1 ve lo de hoy; móvil a pantalla completa.

### 10.4 Orden y paralelismo
```mermaid
flowchart LR
    B0[B-0] --> B1[B-1] --> B2[B-2] --> B3[B-3] --> B4[B-4]
    B0 --> B5[B-5] --> B6[B-6] --> B7[B-7] --> B8[B-8] --> B9[B-9]
    B2 -. contrato SQL .-> B6
    F0[F-0 desde este ADR] --> F1[F-1] --> F2[F-2] --> F3[F-3] --> F4[F-4] --> F5[F-5] --> F7[F-7] --> F8[F-8]
    B5 --> F6[F-6]
    B8 --> INT[Integración F-2/F-3 con E1-E6 reales]
    F4 --> INT
    INT --> Q[Q-1…Q-4] --> R[code-reviewer]
```
- **En paralelo:** backend (B-0…B-9) y frontend F-0…F-5 desde el día 1 (contrato §5.3 + fixtures). F-6 espera a B-5 (nombres de propiedades). La integración real espera a B-8.
- **Secuencial dentro de backend:** SQL (B-1→B-4) y C# (B-5→B-8) pueden ir en paralelo tras B-0; B-6 necesita el contrato de RS de B-2.

---

## 11. Preguntas para el dueño (no bloquean empezar; bloquean publicar)
- **P-A Asignación inicial de «Ficha: ver liquidación».** La spec (HU-10) propone administradores y Facturación; el encargo habla de «todo interno». Recomiendo la de la spec (una línea en la 066 lo cambia). ¿Cuál?
- **P-B Número repetido entre empresas.** Cuando una tabla solo tiene el número y hay varias órdenes con él, la Ficha muestra una lista para elegir. Texto propuesto **T-F41**: «Hay varias órdenes con el número {número}: elige la empresa.» ¿Se aprueba?
- **P-C S-16 con pago aplicado** (ADR 020): una `DEVUELTA AL COMERCIO` cuyo pago aún se cobra en Recibir dinero mostraría «Orden cerrada». ¿Se deja así en F2-1 o se trata como S-12 («Cobrar al mensajero») hasta que se cobre?
- **P-D Orden API aún en la bandeja** (sin pasar a Domicilio/Nacional): ninguna de las 18 situaciones aplica. Propuesta: no mostrar el bloque «Siguiente paso» (sin texto nuevo). ¿De acuerdo?
- **P-E P-1 a todo interno** permite ver el historial de órdenes de un tipo (p. ej. Nacional o API) a internos que hoy no tienen «Consultar» de ese tipo. Es lo que dice HU-10/PA-4; confirmo que es intencional.

---

## 12. Riesgos y consecuencias

| ID | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| R-1 | Deriva entre la regla copiada en `sp_Orden_Ficha` y la del SP de la acción si alguien cambia esta después | [Probable] media | Acción habilitada que el servidor rechaza (RF-5) | Prueba de paridad que ejecuta la acción real; comentario con cita en cada copia; A-3 como deuda F3 |
| R-2 | Rendimiento: una lectura con varias funciones TVF por orden | [Probable] baja | > 2 s | Una sola orden por llamada; índices existentes por `NFACTURA`/`ASIGNACION_ID`; pestañas perezosas; medición Q-4 |
| R-3 | La 066 escribe permisos en producción | [Seguro] ocurre | Todos los internos ven la Ficha | Script previo con nombres anotado en el vault; `down` exacto de esquema; el administrador puede desmarcar |
| R-4 | Modales de acciones no pensados para abrirse desde otra capa (foco, `backdrop`) | [Probable] media | Foco perdido o doble fondo | Ocultar la Ficha antes y reabrir al `hidden.bs.modal` (patrón `cerrarParaTraza`); pruebas de regresión de cada gancho |
| R-5 | Tablas sin `CODIGO_ID` ni empresa | [Probable] media | Ambigüedad por número | Resolución por `nf` con candidatos (P-B); F-4 añade `empresaId` cuando la fila ya lo trae |
| R-6 | «sí llegó» lanzado desde la Ficha queda auditado con `DONDE = 'HISTORIAL'` | [Seguro] | Auditoría dice «Historial» | Aceptado: no se toca el CK de dinero (ADR 021) |
| R-7 | Caché de permisos (2 min) al cambiar casillas en otro servidor de la granja | [Probable] baja | Retraso de 2 min | `InvalidarPermisos` local; comportamiento ya aceptado para el resto de casillas |
| R-8 | Sesiones paralelas que usen 066 o redefinan los SP de usuarios | [Probable] media | Conflicto de número o de cuerpo | Regla del ADR 018 §7: rehacer sobre el cuerpo nuevo y renumerar |
| R-9 | Un lanzador de §6.2 que no exista como acción por orden | [Probable] baja | Acción que no se puede lanzar | Se retira de la Ficha (spec §5), nunca formulario nuevo; queda anotado |

**Consecuencias positivas:** una sola puerta a la orden desde cualquier tabla; «qué falta» y «quién puede» calculados por el servidor con las reglas reales; ningún cambio en escrituras, estados ni dinero; base para F1-1 (buscador) y F2-2…F2-6. **Negativas:** 4 SP de lectura más que mantener alineados con las reglas de las acciones (vigilados por la paridad); 14 renderizadores tocados; un controlador nuevo y 3 JS globales más en `_Layout`.

---

## 13. Novedades y versión
- `Notas_Version.js`: entrada nueva (versión la fija el CI con `feat:`), `nuevo` con «Dónde:», `para: ["Interno"]`, texto a aprobar por el dueño (propuesta: «Ahora puedes abrir la ficha de cualquier orden tocando su número en las tablas: ves en qué punto está, el siguiente paso y sus acciones. Dónde: cualquier tabla del panel.»).
- `Tutor.js`: clave nueva en `NOVEDADES.Interno` para que el aviso se muestre una vez.
- `README.md`: versión, registro de cambios y número de pruebas. No se tocan `VERSION` ni `Web.config` a mano.

ADR listo para aprobación del dueño.
