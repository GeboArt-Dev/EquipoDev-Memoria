---
tipo: adr
proyecto: Smart Logic Solutions
feature: anticipo-en-liquidacion
numero: 004
estado: APROBADO 05/12/2026 (enmendado 05/12/2026 tras el code review)
fecha: 2026-12-05
tags: [smart-logic-solutions, adr]
---

# ADR 004 - Anticipo en liquidación

Proyecto: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Anticipo en liquidacion|Spec - Anticipo en liquidacion]] (APROBADA 05/12/2026) · UX: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Anticipo en liquidacion|UX - Anticipo en liquidacion]] · Review: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/Review - Anticipo en liquidacion|Review - Anticipo en liquidacion]]

**Estado:** APROBADO 05/12/2026, completo. La sección de facturación R7 (§15) quedó validada por el dueño el mismo día (V-1 a V-5, §11). Enmendado el 05/12/2026 con las decisiones D-14 a D-17 tras el code review (el pago en dinero de la factura salda la deuda, anular solo admin, correcciones del revisor). · **Rama:** `development` · **Versión esperada:** `2.3.0 → 2.4.0` (commit `feat(liquidacion): ...`; el CI sube la versión menor).

> **Diagnóstico en una línea:** el anticipo y el arrastre de deuda son un problema de **libro contable por empresa que necesita serialización**. Se resuelven con:
> - un libro de movimientos al que solo se añaden filas;
> - un saldo guardado con `CHECK (SALDO >= 0)`, cuya fila sirve también de **bloqueo por empresa**;
> - aplicaciones de deuda que se pueden revertir;
> - columnas congeladas en `ENTREGA_LIQUIDACION` con `FORMATO_VERSION`;
> - **una sola fórmula**, escrita en C# (función pura) y en T-SQL (función inline), que se comparan en cada guardado y se prueban con la misma tabla de casos.
>
> **Ajuste de facturación (R7, decisión del dueño):** la factura SLS de una liquidación mantiene su valor fiscal completo: subtotal = cargos de envío, **ITBIS 0** (los cargos de envío no llevan ITBIS, V-1) y total = subtotal, todo calculado en el servidor. Lo que cambia es el pago: se registran solos tres pagos que no son dinero en mano: "Pagado con anticipo", "Compensado en liquidación" y "Transferencia de deuda". Si la empresa paga en efectivo o transferencia la factura de una liquidación roja, ese pago **salda la deuda en la misma transacción** (D-14). Así la factura no queda pendiente y ninguna deuda se cobra dos veces.

---

## 0. Antecedentes en memoria (Paso 0)

- [Seguro] **HV-FE-001** (`Aprendizajes/Hipotesis-Validadas.md`, preferir lo nativo del navegador a librerías JS) aplica a la interfaz: no se añaden librerías. Ninguna alternativa elegida coincide con una hipótesis invalidada.
- [Seguro] **Fix M1** (`Fixes/Fix - liquidacion-montos-neto-negativo.md`, 03/12/2026): el dueño entregó el `OBJECT_DEFINITION` de producción de `sp_Entrega_Liquidacion_Insertar` antes de la 007 y coincidía con el volcado. Ese volcado es de la base de PRUEBA del 02/12/2026, anterior a la 007.
- [Seguro] **Decisión del proyecto** `Decision - Novedades y version en cada cambio`: cada entrega visible lleva novedades en `Js/Notas_Version.js` y en la clave `NOVEDADES` de `Js/Tutor.js`. Los tests no fijan el número de versión.
- [Seguro] **Numeración:** ADR previos `001-integracion-whatsapp-backend`, `002-externalizar-secretos-sql-smtp` y `ADR 003 - Etiquetas de despacho multi-tamaño`. Siguiente número libre: **004**.
- [Seguro] **Stack obligatorio** (`AGENTS.md`): ASP.NET MVC 5 (.NET 4.7.2), Dapper + `Conexion.cn`, SQL Server con SP, Razor/Bootstrap 5/jQuery/DataTables/SweetAlert. La configuración se lee de `Web.config`.
- [Seguro] **Pendientes de `Inicio.md`:** la unificación `FACTURADO`/`FACTURADA` queda fuera de este ADR como pendiente aparte. La autorización de "Anular liquidación" dejó de ser pendiente: la resuelve D-15.
- [Seguro] **Code review 05/12/2026** (`QA/Review - Anticipo en liquidacion.md`): CAMBIOS REQUERIDOS, con 2 bloqueantes, 1 mayor y 6 menores. Se atienden con D-14 a D-17 (§11) y con las tareas B19–B22, F13–F14 y Q11–Q12 (§9).

## 1. Contexto

### 1.1 Historias cubiertas

| HU | Prioridad | Dónde |
|---|---|---|
| HU-1 Registrar recarga | Must | §3.1, §4.4, §6.3 |
| HU-2 Anular recarga | Must | §4.5, §6.3 |
| HU-3 Historial y cuadre | Must | §4.9, §6.3 |
| HU-4 Vista previa con anticipo | Must | §4.2, §5, §6.1 |
| HU-5 Guardar, bloqueos y concurrencia | Must | §4.3 |
| HU-6 Arrastre de deuda | Must | §3.3, §4.3 |
| HU-7 Marcar roja pagada | Must | §4.7 |
| HU-8 Anular devolviendo anticipo y deuda (solo admin, D-15) | Must | §4.6, §6.1 |
| HU-9 a HU-12 PDF | Must | §5.2, §7 |
| HU-13 Pantalla igual al PDF | Must | §7.1 |
| HU-14 Reimpresión con formato antiguo | Must | §3.2 (`FORMATO_VERSION`), §7.1 |
| HU-15 Cierre de anticipo | Should (entra en esta entrega, D-13) | §4.8, §5.3 |
| HU-16 Lista con anticipo y deuda | Could | §4.10, §7.2 |
| HU-17 Novedades | Must | §9 (F9) |
| HU-18 Factura SLS sin doble cobro (añadida por el dueño, 05/12/2026; spec §8 punto 16) | Must | §15 |

### 1.2 Estado actual verificado en el código

- [Seguro] `ENTREGA_LIQUIDACION` guarda las fechas como `NCHAR(10)` en formato `dd/mm/aaaa`, `TOTAL_NETO` con signo y `ESTADO_FACTURACION` con valor por defecto `'PENDIENTE'`.
- [Seguro] `sp_Entrega_Liquidacion_Insertar` (versión 010) lee los montos con `NOLOCK` y fuera de la transacción. No bloquea por empresa.
- [Seguro] `sp_Entrega_Liquidacion_Anular` solo exige `PENDIENTE`. Libera las facturas y pone los montos en 0.
- [Seguro] No hay un rol "administrador". El patrón que existe es `Tipo == "Interno" && permisos.HOME_ADMINISTRATIVO` (`MensajeroController.EsAdministrativo`).
- [Seguro] `Global.imprimirA4_Vertical` copia todas las etiquetas `<style>` de la página. El llenado del PDF se hace en un solo lugar: `LiquidacionImpresion.Llenar(cab, detalle)`.
- [Seguro] Pruebas existentes:
  - C#: ejecutable de un solo archivo, `Tests/WhatsAppUnitTests.cs`, compilado con `csc` en el workflow.
  - JS: `node --test` sobre módulos UMD puros.
- [Seguro] La hora RD ya existe: `CN_Mensajero.Ahora()`.
- [Seguro] (Review, hallazgos 2 y 3) `Entrega_LiquidacionController.cs:100` (`Entrega_Liquidacion_Anular`), `:180` (`_Resumida_Lista`) y `:202` (`_Detallada`) no comprueban el tipo de usuario.

## 2. Decisión

### 2.1 Resumen

1. **Datos:**
   - Tablas nuevas `EMPRESA_ANTICIPO`, `EMPRESA_ANTICIPO_MOVIMIENTO`, `LIQUIDACION_DEUDA_APLICACION` y `LIQUIDACION_CARGO_COBRO` (§15).
   - Columnas nuevas en `ENTREGA_LIQUIDACION` y `FACTURAS`, todas `NULL` o con valor por defecto.
   - Las liquidaciones existentes quedan con `FORMATO_VERSION = 1`.
2. **Fórmula única:**
   - `CapaNegocio/Liquidacion/CalculoAnticipo.cs` (pura) para la vista previa, la presentación, la reimpresión y el reparto de cobros.
   - `dbo.fn_Liquidacion_Anticipo_Calcular` (inline) para el guardado bajo bloqueo.
   - El SP rechaza cualquier diferencia entre las dos.
3. **Bloqueo por empresa:** cada operación que mueve saldo, deuda o cobro de cargos empieza bloqueando la fila `EMPRESA_ANTICIPO` (`UPDLOCK, HOLDLOCK`, `XACT_ABORT ON`). Son: guardar o anular liquidación, registrar o anular recarga, cierre, marcar o desmarcar pagada, facturar una liquidación y registrar el pago de una factura de liquidación.
4. **Una sola presentación:**
   - C# arma los textos (`PresentacionLiquidacion.Construir`).
   - Un solo módulo JS arma el HTML (`Liquidacion_Resumen_Render.js`) y se usa para la pantalla y para el PDF.
5. **Configuración:** las 3 claves del recuadro rojo van en `appSettings` (§8).
6. **Facturación (§15):** la factura de una liquidación formato 2 lleva subtotal = cargos, ITBIS 0 y total = subtotal, calculados en el servidor (V-1). Los pagos no monetarios se registran solos. Un pago en dinero sobre una factura con deuda abierta salda la deuda en la misma transacción (D-14). La factura queda pagada o pendiente exactamente por lo que la empresa debe, y la suma de sus pagos nunca supera su total.
7. **Autorización:** anular liquidación pasa a ser solo de administrador (D-15). Todas las acciones del controlador de liquidaciones exigen al menos `EsInterno()`.

### 2.2 Flujo Generar → Guardar

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario que liquida
    participant JS as Registrar.js
    participant C as Entrega_LiquidacionController
    participant CN as CN_Entrega_Liquidacion + CalculoAnticipo
    participant DB as SQL Server

    U->>JS: Elige empresa
    JS->>C: GET Anticipo_Resumen_Empresa(idEmpresa)
    C->>DB: sp_Entrega_Liquidacion_Anticipo_Resumen(@EMPRESA_ID, NULL)
    DB-->>JS: saldo, deuda + orígenes, última vigente (franja)
    U->>JS: Generar(fecha corte, no cobrar)
    JS->>C: POST Entrega_Domicilio_Liquidacion_Resumida
    C->>DB: sp_..._Anticipo_Resumen(@EMPRESA_ID, @FECHA_CORTE)
    alt fecha < corte de la última vigente
        C-->>JS: success=false, codigo=B1
    else permitida
        C->>DB: sp_Entrega_Domicilio_Liquidacion_Resumida (sin cambios)
        C->>CN: CalculoAnticipo.Calcular(recolectado, cargos, deuda, saldo)
        CN-->>C: neto, aplicado, restante, resultado, cuadro, nota
        C-->>JS: data + anticipo + presentacion
        JS->>JS: LiquidacionResumenRender.html(presentacion) en pantalla
    end
    U->>JS: Imprimir y Guardar
    JS->>C: POST Entrega_Liquidacion_Insertar(objeto + valores esperados)
    C->>CN: recalcula y compara (rechazo temprano B2/B3)
    CN->>DB: sp_Entrega_Liquidacion_Insertar
    Note over DB: BEGIN TRAN · bloqueo de la fila EMPRESA_ANTICIPO<br/>valida fecha (B1) · recalcula facturas (B3)<br/>compara saldo y deuda con signo (B2)<br/>fn_Liquidacion_Anticipo_Calcular · INSERT formato 2<br/>deudas → COBRADA · movimiento APLICACION · SALDO = restante<br/>reparte el cobro de cargos (FIFO) · sincroniza las facturas afectadas<br/>COMMIT
    DB-->>C: ID_GENERADO, SALDO_RESTANTE
    C-->>JS: success, id, saldoRestante
    JS->>C: Lista_Imprimir(id) → misma presentación congelada → PDF
```

### 2.3 Archivos a crear o modificar

| Capa | Archivo | Acción |
|---|---|---|
| BD | `mssql_database/migrations/011_liquidacion_anticipo.up.sql` / `.down.sql` | Crear |
| BD (pruebas) | `mssql_database/tests/011_anticipo_casos.sql` (fuera de `migrations/`) | Crear |
| BD (volcados) | `mssql_database/Tables/*` y `Store Procedure/*` de los objetos tocados | Regenerar |
| Entidad | `CapaEntidad/Entrega_Liquidacion.cs`, `CapaEntidad/Factura.cs` | Modificar |
| Entidad | `CapaEntidad/Liquidacion_Anticipo.cs` | Crear |
| Datos | `CapaDatos/CD_Entrega_Liquidacion.cs`, `CapaDatos/CD_Factura.cs`, `TraductorErroresSql.cs` | Modificar |
| Datos | `CapaDatos/CD_Empresa_Anticipo.cs` | Crear |
| Negocio | `CapaNegocio/Liquidacion/CalculoAnticipo.cs`, `PresentacionLiquidacion.cs`, `FormatoMonto` | Crear |
| Negocio | `CN_Entrega_Liquidacion.cs`, `CN_Entrega_Domicilio_Liquidacion.cs`, `CN_Factura.cs` | Modificar |
| Negocio | `CN_Empresa_Anticipo.cs` | Crear |
| Presentación | `Controllers/Entrega_LiquidacionController.cs`, `Controllers/FacturaController.cs` | Modificar |
| Presentación | `Controllers/Empresa_AnticipoController.cs` | Crear |
| Presentación | `Controllers/BaseController.cs` (`EsInterno()`, `EsAdministrador()`) | Modificar |
| Presentación | `Filters/ConfiguracionLiquidacion.cs` | Crear |
| Vistas | `Views/Entrega_Liquidacion/_Liquidacion_Estilos.cshtml` | Crear |
| Vistas | `_Imprimir_Liquidacion.cshtml`, `_Registrar_Entrega_Liquidacion.cshtml`, `Entrega_Liquidacion.cshtml` | Modificar |
| Vistas | `Views/Empresas/_Empresa_Anticipo_Modal.cshtml`, `Empresas.cshtml` | Crear / modificar |
| Vistas | `Views/Factura/_Nueva_Factura.cshtml` y la plantilla de impresión de factura | Modificar (§15) |
| JS | `Js/Entrega_Liquidacion/Liquidacion_Resumen_Render.js` (UMD) | Crear |
| JS | `Entrega_Liquidacion.js`, `Entrega_Liquidacion_Registrar.js` | Modificar |
| JS | `Js/Empresas/Empresa_Anticipo.js`, `Js/Empresas/Empresas.js` | Crear / modificar |
| JS | `Js/Factura/Factura_Registrar.js`, `FacturaPrint.js`, `Factura.js`, `Js/Factura_Reporte/Ventas_Fiscales.js` | Modificar (§15) |
| JS | `Js/Tutor.js` | Modificar (F9, F14) |
| JS | `Views/Shared/_ConfiguracionRutas.cshtml` | Modificar |
| Config | `CapaPresentacionAdmin/Web.config` | 3 claves (§8) |
| Tests | `Tests/WhatsAppUnitTests.cs`, `Tests/Liquidacion/liquidacion-resumen-render.test.js` | Modificar / crear |
| CI | `.github/workflows/backend-iis-deploy.yml` | Añadir `Tests/Liquidacion/*.test.js` |
| Docs | `Js/Notas_Version.js`, `README.md`, tests de novedades | Modificar |

## 3. Modelo de datos

### 3.1 Saldo de anticipo: libro de movimientos + saldo guardado

**Decisión:** la fuente de verdad es `EMPRESA_ANTICIPO_MOVIMIENTO`, un libro al que solo se añaden filas, con montos con signo. `EMPRESA_ANTICIPO.SALDO` es la suma de ese libro y se actualiza en la misma transacción.

**Por qué:**
- [Seguro] `CHECK (SALDO >= 0)` hace que el motor garantice que el saldo nunca sea negativo.
- [Seguro] La fila del saldo es el punto donde se bloquea cada empresa, y no bloquea `EMPRESAS`.
- [Seguro] Permite auditar y cuadrar: `SALDO = Σ MONTO`.
- [Probable] En tabla aparte no hay que tocar `sp_Empresas_*`, de los que solo tenemos volcados de PRUEBA.

**`dbo.EMPRESA_ANTICIPO`:**
- `EMPRESA_ID INT` (PK y FK a `EMPRESAS`).
- `SALDO DECIMAL(18,2) NOT NULL DEFAULT 0` con `CHECK (SALDO >= 0)`.
- `FECHA_ACTUALIZACION DATETIME2(0)`.
- La migración siembra una fila por empresa. Si falta, los SP la crean al vuelo.

**`dbo.EMPRESA_ANTICIPO_MOVIMIENTO`:**

| Columna | Tipo | Regla |
|---|---|---|
| `ID_MOVIMIENTO` | `INT IDENTITY` | PK |
| `EMPRESA_ID` | `INT NOT NULL` | FK |
| `TIPO` | `VARCHAR(30)` | `CHECK IN ('RECARGA','ANULACION_RECARGA','APLICACION_LIQUIDACION','DEVOLUCION_ANULACION_LIQ','CIERRE_DEUDA','CIERRE_DEVOLUCION')` |
| `MONTO` | `DECIMAL(18,2)` | Signo `+` en `RECARGA` y `DEVOLUCION_ANULACION_LIQ`, `−` en el resto. Nunca 0 |
| `SALDO_RESULTANTE` | `DECIMAL(18,2)` | `CHECK (>= 0)` |
| `FECHA_DEPOSITO` | `DATE NULL` | Obligatoria en `RECARGA` |
| `COMPROBANTE` | `NVARCHAR(50) NULL` | Referencia interna del depósito (no es comprobante fiscal, V-2) |
| `NOTA` | `NVARCHAR(300) NULL` | |
| `ID_LIQUIDACION` | `INT NULL` | Obligatoria en `APLICACION`, `DEVOLUCION_ANULACION_LIQ` y `CIERRE_DEUDA` |
| `ID_MOVIMIENTO_REF` | `INT NULL` | Obligatoria en `ANULACION_RECARGA` |
| `LOTE_CIERRE` | `UNIQUEIDENTIFIER NULL` | Agrupa los movimientos de un cierre |
| `USUARIO_ID`, `FECHA_REGISTRO` | | Quién y cuándo (hora RD) |

Índices:
- `IX_EAM_EMPRESA (EMPRESA_ID, ID_MOVIMIENTO DESC)`.
- `UX_EAM_ANULACION_RECARGA UNIQUE (ID_MOVIMIENTO_REF) WHERE TIPO='ANULACION_RECARGA'`.
- `UX_EAM_LIQ UNIQUE (ID_LIQUIDACION, TIPO) WHERE TIPO IN ('APLICACION_LIQUIDACION','DEVOLUCION_ANULACION_LIQ')`.

### 3.2 Columnas nuevas en `ENTREGA_LIQUIDACION`

`TOTAL_NETO` conserva su significado actual (`recolectado − cargos`).

| Columna | Tipo | Significado |
|---|---|---|
| `FORMATO_VERSION` | `TINYINT NOT NULL DEFAULT 1` | 1 = antiguo (HU-14), 2 = con anticipo. `CHECK IN (1,2)` |
| `ANTICIPO_DISPONIBLE`, `ANTICIPO_APLICADO`, `ANTICIPO_RESTANTE` | `DECIMAL(18,2) NULL` | Valores congelados al guardar |
| `DEUDA_ANTERIOR` | `DECIMAL(18,2) NULL` | Suma de las deudas que se cobraron en esta liquidación |
| `NETO_ANTES_ANTICIPO`, `RESULTADO` | `DECIMAL(18,2) NULL` | Spec §2 |
| `CARGOS` | `DECIMAL(18,2) NULL` | Envíos a domicilio + nacionales efectivamente cobrados, sin ITBIS (V-1). Base y total de la factura (§15) |
| `CARGOS_PAGADOS` | `DECIMAL(18,2) NULL` | Suma de los cobros vigentes de esos cargos (§15) |
| `DEUDA_MONTO`, `DEUDA_PENDIENTE` | `DECIMAL(18,2) NULL` | Deuda generada y lo que falta cobrar |
| `ESTADO_DEUDA` | `VARCHAR(20) NULL` | `PENDIENTE`, `PARCIAL`, `COBRADA`, `PAGADA_TRANSFERENCIA` o `CERRADA_ANTICIPO` |

Restricciones (solo `CHECK`, sin índices filtrados en esta tabla, R5):
- **Formato 2 completo:** en formato 2 todos los campos de anticipo y deuda deben estar informados.
- **Anticipo coherente:** `0 ≤ APLICADO ≤ DISPONIBLE` y `RESTANTE = DISPONIBLE − APLICADO`.
- **Resultado:** `RESULTADO = NETO + APLICADO`.
- **Cargos:** `0 ≤ CARGOS_PAGADOS ≤ CARGOS`.
- **Deuda:** `DEUDA_*` y `ESTADO_DEUDA` son NULL los tres o informados los tres. Si están informados, `0 ≤ PENDIENTE ≤ MONTO` y el estado es coherente con lo pendiente.

Índice: `IX_EL_EMPRESA_VIGENTE (EMPRESA_ID, ID_LIQUIDACION) INCLUDE (FECHA_CORTE, ESTADO_FACTURACION, ESTADO_DEUDA, DEUDA_PENDIENTE)`.

Al anular se sigue el patrón actual: los montos quedan en 0 y la deuda en NULL. La auditoría queda en los libros, con las filas marcadas como anuladas.

### 3.3 Deuda: tabla de aplicaciones que se pueden revertir

**`dbo.LIQUIDACION_DEUDA_APLICACION`:**

| Columna | Regla |
|---|---|
| `ID_APLICACION` | PK |
| `ID_LIQUIDACION_ORIGEN`, `EMPRESA_ID` | FK |
| `TIPO` | `CHECK IN ('LIQUIDACION','TRANSFERENCIA','CIERRE')` |
| `MONTO` | `DECIMAL(18,2) > 0` |
| `ID_LIQUIDACION_COBRO` | Obligatorio en `LIQUIDACION` |
| `ID_MOVIMIENTO_ANTICIPO` | Obligatorio en `CIERRE` |
| `ID_FACTURA_PAGO` | `INT NULL`. Solo en `TRANSFERENCIA`: se informa cuando la deuda la saldó un pago en dinero de la factura (D-14) |
| `REFERENCIA` | `NVARCHAR(100) NULL`, solo en transferencia (D-5). Si `ID_FACTURA_PAGO` está informado: "Pago en factura N.º X" |
| `USUARIO_ID`, `FECHA_REGISTRO`, `ANULADA`, `ANULADA_POR`, `FECHA_ANULACION` | Auditoría y reversión |

Índices filtrados por `ANULADA = 0`: uno por `ID_LIQUIDACION_ORIGEN` y otro por `ID_LIQUIDACION_COBRO`.

Reglas:
- `DEUDA_PENDIENTE = DEUDA_MONTO − Σ aplicaciones vigentes`.
- [Seguro] Cada empresa tiene como máximo **una** liquidación con deuda pendiente, porque cada guardado cobra todas las deudas anteriores.
- Solo las liquidaciones de formato 2 generan deuda (D-12).
- Una aplicación con `ID_FACTURA_PAGO` no se puede anular desde "Desmarcar" ni desde "Anular liquidación" (D-14 c, **B11**).

## 4. Migración `011_liquidacion_anticipo` (contratos de los SP)

Convenciones:
- Sin `USE` y con `GO` entre lotes.
- `ANSI_NULLS` y `QUOTED_IDENTIFIER` en `ON`.
- `NOCOUNT` y `XACT_ABORT` en `ON` en todo SP que escriba.
- Errores con `THROW` y números propios (§4.11).
- **Prohibido usar `NOLOCK` en lecturas de dinero.**

Orden fijo de bloqueos: `EMPRESA_ANTICIPO` → `ENTREGA_LIQUIDACION` → `LIQUIDACION_DEUDA_APLICACION` → `LIQUIDACION_CARGO_COBRO` → `EMPRESA_ANTICIPO_MOVIMIENTO` → `FACTURAS` → facturas de entrega.

### 4.0 Compuerta de entrada

Al inicio de la migración:
- `THROW 51100` si `sp_Entrega_Liquidacion_Insertar` no tiene el parámetro `@REDUCIR_DOMICILIO`.
- `THROW 51100` si su definición contiene `ABS(@TOTAL_NETO - ABS(`.

Si pasa la compuerta, la migración crea tablas, columnas, `CHECK` e índices, siembra `EMPRESA_ANTICIPO` y crea la función y los SP.

### 4.1 `dbo.fn_Liquidacion_Anticipo_Calcular`

```sql
-- Contrato (ilustrativo): misma fórmula que la spec §2 y que CalculoAnticipo.Calcular
CREATE OR ALTER FUNCTION dbo.fn_Liquidacion_Anticipo_Calcular
  (@RECOLECTADO DECIMAL(18,2), @CARGOS DECIMAL(18,2), @DEUDA DECIMAL(18,2), @DISPONIBLE DECIMAL(18,2))
RETURNS TABLE AS RETURN
  SELECT NETO_ANTES_ANTICIPO, ANTICIPO_APLICADO, ANTICIPO_RESTANTE, RESULTADO;
  -- neto = rec − deuda − cargos; aplicado = MENOR(disp, cargos + deuda); restante = disp − aplicado; resultado = neto + aplicado
```

### 4.2 `dbo.sp_Entrega_Liquidacion_Anticipo_Resumen` (solo lectura)

- **Entrada:** `@EMPRESA_ID`, `@FECHA_CORTE NCHAR(10) = NULL`.
- **Primer conjunto:** `EMPRESA`, `SALDO_ANTICIPO`, `DEUDA_ANTERIOR`, `ULTIMA_VIGENTE_ID`, `ULTIMA_VIGENTE_FECHA_CORTE`, `FECHA_CORTE_PERMITIDA`. Una fecha de corte igual a la última vigente está permitida (D-3).
- **Segundo conjunto:** las liquidaciones de origen de la deuda.
- **"Última vigente":** la de fecha de corte más reciente (y mayor ID en empate) entre las que no están en `ANULADA`.

### 4.3 `dbo.sp_Entrega_Liquidacion_Insertar` (CREATE OR ALTER, a partir de la 010)

Parámetros nuevos, todos opcionales: `@ANTICIPO_DISPONIBLE`, `@DEUDA_ANTERIOR`, `@ANTICIPO_APLICADO`, `@RESULTADO` y `@FECHA_HORA_REGISTRO`.

1. Fecha de corte inválida → `THROW 51110`.
2. `BEGIN TRAN` y bloqueo por empresa: crea la fila de saldo si falta y lee `SALDO` con `UPDLOCK, HOLDLOCK`.
3. Fecha de corte anterior a la última vigente → `THROW 51103` (**B1**).
4. Recalcula los montos de facturas dentro de la transacción y sin `NOLOCK`, comparando con signo → `THROW 51101` (**B3**).
5. Calcula `@Deuda` (pendiente o parcial) con bloqueo. Una deuda saldada por pago en factura (D-14) ya no está pendiente y no entra.
6. Si la app es la versión anterior (sin parámetros nuevos) y hay saldo o deuda → `THROW 51105`. Si no hay ninguno, guarda en formato 1.
7. Saldo o deuda distintos de los que se mostraron → `THROW 51102` (**B2**). Esto cubre también el caso de que la factura se pague entre la vista previa y el guardado.
8. Recalcula con la función inline. Si `@ANTICIPO_APLICADO` o `@RESULTADO` no coinciden → `THROW 51102`.
9. `INSERT` en formato 2, con `CARGOS` y la deuda propia si `RESULTADO < 0`.
10. Inserta las aplicaciones `LIQUIDACION` de cada deuda de origen y marca esos orígenes como `COBRADA`.
11. Si aplicó anticipo: movimiento `APLICACION_LIQUIDACION (−)` y `SALDO = restante`.
12. **Cobro de cargos (§15.3):** reparte lo pagado en orden FIFO y llama a `sp_Factura_Liquidacion_Sincronizar_Pagos` por cada liquidación afectada que ya tenga factura.
13. Actualiza las facturas de entrega como en la 010.
14. Devuelve `ID_GENERADO` y `SALDO_RESTANTE` y hace `COMMIT`.

### 4.4 `dbo.sp_Empresa_Anticipo_Recarga_Registrar`

- **Entrada:** `@EMPRESA_ID`, `@MONTO DECIMAL(19,4)`, `@FECHA_DEPOSITO DATE`, `@COMPROBANTE`, `@NOTA`, `@USUARIO_ID`, `@FECHA_HORA_REGISTRO`.
- **Validaciones:**
  - Monto ≤ 0, con más de 2 decimales o mayor que 99,999,999.99 → `THROW 51111`.
  - Fecha de depósito futura en hora RD → `THROW 51112` (D-2).
- **Efecto:** bloqueo por empresa, movimiento `RECARGA (+)` y `SALDO +=` el monto.
- **Sin comprobante fiscal (V-2):** registrar una recarga no emite factura ni NCF.
- **Salida:** `ID_MOVIMIENTO` y `SALDO`.

### 4.5 `dbo.sp_Empresa_Anticipo_Recarga_Anular`

- **Validaciones:**
  - No es una recarga → `THROW 51113`.
  - Ya está anulada → `THROW 51114`.
  - Anularla dejaría el saldo negativo → `THROW 51107` (**B6**).
- **Efecto:** movimiento `ANULACION_RECARGA (−)` y `SALDO −=` el monto.

### 4.6 `dbo.sp_Entrega_Liquidacion_Anular` (CREATE OR ALTER)

**Autorización (D-15):** solo administrador (Interno + `HOME_ADMINISTRATIVO`), controlada en el controlador. Reemplaza D-10.

1. Bloqueo por empresa. Se conservan los errores actuales: no existe, ya anulada, no está `PENDIENTE`.
2. No es la última vigente → `THROW 51104` (**B7**).
3. Liquidación roja cuya deuda la pagó una factura (aplicación vigente con `ID_FACTURA_PAGO`) → `THROW 51117` (**B11**, "El pago de esta deuda está registrado en la factura N.º X"). Si la deuda está en `PAGADA_TRANSFERENCIA` (por "Marcar pagada"), `PARCIAL` o `CERRADA_ANTICIPO` → `THROW 51106` (**B9**, D-4).
4. Devuelve el anticipo: movimiento `DEVOLUCION_ANULACION_LIQ (+)` y `SALDO +=` lo aplicado.
5. Anula las aplicaciones de deuda `LIQUIDACION` que hizo esta liquidación y recalcula las liquidaciones de origen. Estas aplicaciones nunca llevan `ID_FACTURA_PAGO`.
6. Anula los cobros de cargos de este evento, recalcula `CARGOS_PAGADOS` y sincroniza las facturas afectadas (§15.3).
7. Libera las facturas de entrega y pone los montos en 0.
8. Salida: `Success`, `Message`, `ANTICIPO_DEVUELTO`, `DEUDAS_RESTAURADAS`.

[Seguro] En la práctica, una liquidación facturada ya no está `PENDIENTE` (queda `FACTURADO`) y no se puede anular. La comprobación del paso 3 es defensa en profundidad.

### 4.7 `..._Deuda_Marcar_Pagada` y `..._Deuda_Desmarcar_Pagada`

- **Marcar:**
  - **Entrada:** `@ID_LIQUIDACION` y `@REFERENCIA NVARCHAR(100) = NULL` (D-5).
  - Exige formato 2, que la liquidación no esté anulada y que la deuda esté `PENDIENTE` o `PARCIAL`.
  - Deuda ya `COBRADA` → `THROW 51109` (**B8**). Cualquier otro estado → `THROW 51115`.
  - Inserta la aplicación `TRANSFERENCIA`, reparte el cobro de cargos FIFO con forma `TRANSFERENCIA` y sincroniza las facturas.
- **Desmarcar:**
  - Exige `PAGADA_TRANSFERENCIA`.
  - Si la aplicación vigente tiene `ID_FACTURA_PAGO` → `THROW 51117` (**B11**, D-14 c). Para revertirlo habría que corregir el pago en la factura, lo cual queda fuera de esta entrega.
  - Anula la aplicación y sus cobros, devuelve la deuda a pendiente y sincroniza las facturas.

### 4.8 `dbo.sp_Empresa_Anticipo_Cierre` (HU-15, opción A)

- **Entrada:** `@EMPRESA_ID`, `@SALDO_ESPERADO`, `@DEUDA_ESPERADA`, `@NOTA`, `@USUARIO_ID`, `@FECHA_HORA_REGISTRO`.
- **Validaciones:**
  - Saldo o deuda distintos de los esperados → `THROW 51108` (**B10**).
  - Saldo 0 → `THROW 51116`.
- **Efecto (D-6):**
  - El saldo se aplica a la deuda más antigua primero, en el **orden `FECHA_CORTE, ID_LIQUIDACION`, que es el mismo en `Cierre_Preview` y en el cierre** (D-17, menor 7). Por cada liquidación de origen:
    - movimiento `CIERRE_DEUDA (−)`;
    - aplicación `CIERRE`;
    - estado `CERRADA_ANTICIPO` o `PARCIAL`;
    - cobro de cargos con forma `ANTICIPO`.
  - Si sobra, movimiento `CIERRE_DEVOLUCION (−)`.
  - Al terminar, `SALDO = 0`.
- El cierre no se puede revertir.

### 4.9 `sp_Empresa_Anticipo_Consultar` y `sp_Empresa_Anticipo_Saldos`

- **Consultar** devuelve tres conjuntos:
  1. Saldo, deuda y cuadre (`RECARGAS_VIGENTES`, `APLICADO_VIGENTE`, `CIERRE_TOTAL`, `SUMA_LIBRO`, `CUADRA`).
  2. Las liquidaciones de origen de la deuda.
  3. Los movimientos agrupados. Las anulaciones aparecen como marca sobre la fila original, no como filas propias. Orden: `FECHA_REGISTRO DESC, ID_MOVIMIENTO DESC`.
- **Saldos** devuelve `EMPRESA_ID` y `SALDO` de todas las empresas.

### 4.10 `sp_Entrega_Liquidacion_Consultar` (CREATE OR ALTER) y `sp_Entrega_Liquidacion_Obtener`

- Columnas nuevas: las de §3.2, `NETO_MOSTRAR = COALESCE(RESULTADO, TOTAL_NETO)`, `ES_ULTIMA_VIGENTE` y `ULTIMA_VIGENTE_ID` (calculadas sobre todas las liquidaciones de la empresa), y el detalle del estado de la deuda (`DEUDA_COBRADA_EN`, `DEUDA_MARCADA_POR`, `DEUDA_MARCADA_FECHA`, `DEUDA_REFERENCIA`, `DEUDA_ORIGENES` y **`DEUDA_PAGADA_EN_FACTURA`**).
- El filtro trata `FACTURADA` y `FACTURADO` como el mismo estado.
- `Obtener` devuelve una sola fila y se usa para reimprimir.

### 4.11 Códigos de error

| `THROW` | Código | Uso |
|---|---|---|
| 51100 | — | Compuerta de la migración |
| 51101 | `B3` | Montos de facturas cambiados |
| 51102 | `B2` | Anticipo, deuda o cálculo distinto de lo mostrado |
| 51103 | `B1` | Fecha de corte anterior a la última vigente |
| 51104 | `B7` | No es la última vigente |
| 51105 | `VERSION` | App anterior con saldo o deuda |
| 51106 | `B9` | Anular una roja ya pagada o cerrada |
| 51107 | `B6` | Anular la recarga dejaría saldo negativo |
| 51108 | `B10` | El cierre cambió desde la vista previa |
| 51109 | `B8` | Deuda ya cobrada en otra liquidación |
| 51110–51116 | `VALIDACION` | Entradas o estados inválidos |
| **51117** | **`B11`** | **Desmarcar o anular una deuda que se pagó en la factura N.º X (D-14 c)** |
| **51118** | **`B12`** | **Pago en dinero de una factura cuya deuda ya se cobró en la liquidación N.º X, se marcó pagada o se cerró con anticipo (D-14 d)** |
| 51120–51126 | `FACTURA` | Facturación de liquidación (§15.4). 51125 = pago parcial de una deuda abierta; 51126 = la suma de pagos superaría el total |
| 50000 y demás | — | Error técnico: mensaje genérico (D-17, menor 6) |

`CD_*` convierte los números 51100–51199 en `ReglaNegocioException(codigo, mensaje)`. **Cualquier otro error, incluido el 50000 de `RAISERROR`/`THROW` de sistema, se muestra con un mensaje genérico** y se registra en `Trace`. Solo pasan como regla los `RAISERROR` de negocio heredados que estén en una lista blanca explícita de `TraductorErroresSql` (los mensajes actuales de `sp_Factura_Registrar_Pago` y `sp_Entrega_Liquidacion_Anular`).

### 4.12 `down`

- **Repetible (D-17, menor 8):** cada comprobación y cada `DROP` van protegidos con `OBJECT_ID(...)`/`COL_LENGTH(...)`. La compuerta solo consulta las tablas nuevas si existen. Ejecutarlo dos veces seguidas no falla.
- **Compuerta `THROW 51190`:** aborta si existen filas en los libros nuevos o liquidaciones de formato 2. Revertir con datos es una acción destructiva (Gobernanza N3): solo con respaldo verificado y aprobación del dueño, o con una migración 012 hacia adelante.
- **Sin datos:**
  - Restaura los textos exactos de los SP modificados: los de liquidación desde la 010 o desde el `OBJECT_DEFINITION` de producción, y los de factura (`sp_Factura_Insertar`, `sp_Factura_Registrar_Pago` y sus consultas) desde producción (B0).
  - Elimina todo lo nuevo, incluidas las columnas de `FACTURAS`.
- **Ciclo de prueba local:** `validate → up → down → down → up`.

## 5. Función pura de cálculo (CapaNegocio)

### 5.1 Contrato

```csharp
// CapaNegocio/Liquidacion/CalculoAnticipo.cs — sin BD, sin HttpContext, sin ConfigurationManager
public static Liquidacion_Anticipo_Calculo Calcular(decimal recolectado, decimal cargos, decimal deudaAnterior, decimal anticipoDisponible);
public static Cierre_Calculo CalcularCierre(decimal saldo, IReadOnlyList<Deuda_Origen> deudasMasAntiguaPrimero);
public static IReadOnlyList<Cobro_Cargo> RepartirCobro(IReadOnlyList<Cargo_Pendiente> pendientesFifo, decimal montoAnticipo, decimal montoRetencion); // §15.3
public static Factura_Liquidacion_Montos MontosFacturaLiquidacion(decimal cargos); // §15.4: subtotal = cargos, itbis = 0, total = cargos (V-1)
public static string EstadoPagoFactura(decimal total, decimal efectivo, decimal transferencia, decimal pagoAnticipo, decimal pagoCompensado, decimal pagoTransferenciaDeuda); // §15.3
public static Pago_Factura_Validacion ValidarPagoDineroFacturaLiquidacion(decimal pendiente, string estadoDeuda, decimal efectivo, decimal transferencia); // §15.4, D-14
```

- **Entradas:** valores negativos → `ArgumentOutOfRangeException`. Se redondea a 2 decimales (`AwayFromZero`). `cargos` son solo los efectivamente cobrados, sin ITBIS (V-1): con "No cobrar envíos", ese tipo vale 0.
- **Elección de la nota.** Se usan estas letras: D = disponible, C = cargos, Dd = deuda anterior, A = aplicado, R = restante.
  - D = 0:
    - Dd = 0 y C > 0 → N4.
    - Dd = 0 y C = 0 → N12.
    - Dd > 0 y C > 0 → **N8** (D-7).
    - Dd > 0 y C = 0 → N11.
  - D > 0 y Dd = 0:
    - C = 0 → N5.
    - A = C → N1 si R > 0, N2 si R = 0.
    - A < C → N3.
  - D > 0 y Dd > 0:
    - C = 0 → N9 si A = Dd; si no, N10.
    - C > 0 → N6 si A = C + Dd (con "Su anticipo se agotó." si R = 0); si no, N7.
- **Subtexto de "Neto antes de anticipo" (D-8):**
  - Con Dd > 0 → "Recolectado menos la deuda anterior y los cargos de servicio".
  - Sin deuda → "Recolectado menos los cargos de servicio".
- **`PresentacionLiquidacion.Construir`** produce los textos de UX §5.1–§5.3. `FormatoMonto.RD` produce "RD$ 1,900.00" y "− RD$ 1,900.00" (con el signo menos U+2212).
- **`ValidarPagoDineroFacturaLiquidacion`** (D-14). Sea dinero = efectivo + transferencia:
  - `SIN_PAGO` si dinero = 0.
  - `SALDA_DEUDA` si dinero es exactamente igual a lo pendiente y la deuda está `PENDIENTE`/`PARCIAL`.
  - `ERROR_PARCIAL` (51125) si dinero es mayor que 0 y menor que lo pendiente.
  - `ERROR_EXCESO` (51123/51124) si dinero es mayor que lo pendiente.
  - `ERROR_YA_COBRADA` (B12) si dinero > 0 y la deuda está `COBRADA`, `PAGADA_TRANSFERENCIA` o `CERRADA_ANTICIPO`.
  - El SP aplica la misma regla.

### 5.2 Validación contra el SP

- En cada guardado, el SP recalcula con la función inline y rechaza con 51102 si no coincide.
- La misma tabla de casos se prueba en C# y en el script SQL.
- Además hay un escenario integral en SQL, que incluye la facturación (§15.6).

### 5.3 Pruebas unitarias obligatorias

| Test | recolectado | deuda | cargos | disponible | neto | aplicado | restante | resultado | cuadro | nota |
|---|---|---|---|---|---|---|---|---|---|---|
| Caso 1 | 7,200.00 | 0.00 | 1,900.00 | 3,000.00 | 5,300.00 | 1,900.00 | 1,100.00 | 7,200.00 | VERDE 7,200.00 | N1 |
| Caso 2 | 0.00 | 0.00 | 1,900.00 | 500.00 | −1,900.00 | 500.00 | 0.00 | −1,400.00 | ROJO 1,400.00 | N3 |
| Caso 3 | 7,200.00 | 0.00 | 1,900.00 | 0.00 | 5,300.00 | 0.00 | 0.00 | 5,300.00 | VERDE 5,300.00 | N4 |
| Caso 4 | 1,900.00 | 0.00 | 1,900.00 | 0.00 | 0.00 | 0.00 | 0.00 | 0.00 | GRIS 0.00 | N4 |
| Caso 5 | 1,000.00 | 0.00 | 1,900.00 | 2,000.00 | −900.00 | 1,900.00 | 100.00 | 1,000.00 | VERDE 1,000.00 | N1 |
| Caso 6 | 500.00 | 0.00 | 1,900.00 | 1,000.00 | −1,400.00 | 1,000.00 | 0.00 | −400.00 | ROJO 400.00 | N3 |
| Caso 7 | 1,000.00 | 400.00 | 1,900.00 | 3,000.00 | −1,300.00 | 2,300.00 | 700.00 | 1,000.00 | VERDE 1,000.00 | N6 |
| Saldo 1,100 | 2,000.00 | 0.00 | 500.00 | **1,100.00** | 1,500.00 | 500.00 | 600.00 | 2,000.00 | VERDE | N1 |
| Arrastre | 7,200.00 | **1,400.00** | 1,900.00 | 3,000.00 | 3,900.00 | 3,000.00 | 0.00 | 6,900.00 | VERDE | N7 |
| No cobrar envíos | 7,200.00 | 0.00 | **1,200.00** | 3,000.00 | 6,000.00 | 1,200.00 | 1,800.00 | 7,200.00 | VERDE | N1 |
| Deuda sin anticipo | 7,200.00 | 400.00 | 1,900.00 | 0.00 | 4,900.00 | 0.00 | 0.00 | 4,900.00 | VERDE | **N8** "No tiene anticipo disponible. Los cargos de servicio y la deuda anterior (RD$ 400.00) se descontaron de lo recolectado." |

Pruebas adicionales:
- Textos N1–N12, los tres cuadros y el subtexto del neto con y sin deuda (D-8).
- Píldora roja y `FormatoMonto`.
- Entradas negativas.
- Cierre: 2,000/400 → 1,600 · 700 sin deuda → 700 · 300/400 → quedan 100 pendientes, sin devolución · 500 con deudas de 400 y 300 → la primera cerrada y la segunda parcial con 200.
- Validaciones de recarga.
- Claves de `Web.config`.
- Pruebas de facturación de §15.6, incluidas las de `ValidarPagoDineroFacturaLiquidacion`.

Ninguna prueba fija el número de versión.

## 6. Contratos de endpoints MVC

Reglas comunes a todos los endpoints:
- Todo POST lleva `[HttpPost][ValidarAntiForgeryAjax]` y el header `RequestVerificationToken`.
- `[ValidarSesion]` y `BaseController` en todos.
- **`EsInterno()` en todas las acciones de `Entrega_LiquidacionController`**, incluidas las existentes `_Resumida_Lista` y `_Detallada` (D-16, review mayor 3). Cliente y Delivery reciben 403.
- `EsAdministrador()` = Interno + `HOME_ADMINISTRATIVO` (D-9, "por ahora"). Si no se cumple → 403.
- Error de negocio: HTTP 200 con `{ success:false, codigo, message }`.
- Hora RD con `CN_Mensajero.Ahora()`. Se recomienda moverla a `CapaNegocio/Utilidades/HoraRD.cs`.
- **Montos decimales (D-17, menor 5; opción elegida: texto + `InvariantCulture`):**
  - Todo monto que llega al servidor (`ANTICIPO_*`, `DEUDA_ANTERIOR`, `RESULTADO`, `saldoEsperado`, `deudaEsperada`, `monto` de recarga) se recibe como `string` y se convierte con `decimal.TryParse(valor, NumberStyles.Number, CultureInfo.InvariantCulture, ...)`.
  - El JS envía siempre punto decimal y sin separador de miles (`Number(x).toFixed(2)`).
  - Si no se puede convertir → `codigo:"VALIDACION"`.
  - Se descarta `<globalization culture="es-DO">` porque cambiaría el formato de fechas y números de toda la aplicación.

### 6.1 `Entrega_LiquidacionController`

| Método | Acción | Autorización | Parámetros | Respuesta |
|---|---|---|---|---|
| GET | `Anticipo_Resumen_Empresa` (nuevo) | Interno | `idEmpresa:int` | `{ success, data:{ empresa, disponible, deudaPendiente, deudaOrigenes:[{ id, fechaCorte, monto }], ultimaVigente } }` |
| POST | `Entrega_Domicilio_Liquidacion_Resumida` (ampliado) | Interno | sin cambios | `{ success, data, anticipo:{...}, presentacion }`. B1 devuelve `ultimaVigente` |
| POST | `Entrega_Domicilio_Liquidacion_Resumida_Lista`, `..._Detallada` (existentes) | **Interno (nuevo, D-16)** | sin cambios | Sin cambios; 403 si no es Interno |
| POST | `Entrega_Liquidacion_Insertar` (ampliado) | Interno | `objeto` + `ANTICIPO_DISPONIBLE, DEUDA_ANTERIOR, ANTICIPO_APLICADO, RESULTADO` (texto invariante), `REDUCIR_*` | `{ success, id, message, saldoRestante }`. Errores B1, B2, B3, VERSION |
| GET | `Entrega_Liquidacion_Consultar` (ampliado) | Interno | sin cambios | Columnas de §4.10 + `puedeAnular` (bool, según `EsAdministrador()`) |
| POST | `Entrega_Liquidacion_Lista_Imprimir` (ampliado) | Interno | `NLIQUIDACION` | `{ data, liquidacion, presentacion \| null }` |
| POST | `Entrega_Liquidacion_Anular` (ampliado) | **Admin (D-15)**. Interno no admin → 403 con mensaje; Cliente/Delivery → 403 | `idLiquidacion` | `{ success, message, anticipoDevuelto, deudasRestauradas }`. Errores B7, B9, B11 |
| POST | `Entrega_Liquidacion_Deuda_Marcar_Pagada` (nuevo) | **Admin** | `idLiquidacion, referencia?` (≤ 100) | `{ success, message }`. Error B8 |
| POST | `Entrega_Liquidacion_Deuda_Desmarcar_Pagada` (nuevo) | **Admin** | `idLiquidacion` | `{ success, message }`. Error B11 |

`Liquidacion_Presentacion` (ejemplo con el caso 7):

```json
{
  "formato": 2,
  "filas": {
    "deuda": { "visible": true, "monto": "RD$ 400.00", "subtexto": "De la liquidación N.º 684" },
    "neto": { "monto": "− RD$ 1,300.00", "subtexto": "Recolectado menos la deuda anterior y los cargos de servicio" },
    "aplicado": { "monto": "RD$ 2,300.00", "subtexto": "Disponible RD$ 3,000.00 · cubre cargos de servicio y deuda anterior" },
    "restante": { "monto": "RD$ 700.00" }
  },
  "cuadro": { "variante": "VERDE", "titulo": "SMART LOGISTIC SOLUTIONS DEBE TRANSFERIR A VALERY FASHION DREAMS",
              "subtexto": "Monto que SLS le entrega a la empresa por lo recolectado en este corte",
              "monto": "RD$ 1,000.00", "transferirA": null },
  "nota": { "codigo": "N6", "segmentos": [ { "texto": "Su anticipo cubrió ... Le queda ", "negrita": false },
                                           { "texto": "RD$ 700.00", "negrita": true },
                                           { "texto": " disponible.", "negrita": false } ] },
  "barra": { "envios": "1,900.00", "anticipoAplicado": "2,300.00", "recolectado": "1,000.00" }
}
```

En el cuadro rojo, `transferirA` = "Transferir a: Smart Logistic Solutions M&D SRL · RNC 133-64566-1 · Enviar comprobante al 849-571-0999".

### 6.2 Entidad `Entrega_Liquidacion`: propiedades nuevas

`FORMATO_VERSION`, `ANTICIPO_DISPONIBLE`, `ANTICIPO_APLICADO`, `ANTICIPO_RESTANTE`, `DEUDA_ANTERIOR`, `NETO_ANTES_ANTICIPO`, `RESULTADO`, `CARGOS`, `CARGOS_PAGADOS`, `DEUDA_MONTO`, `DEUDA_PENDIENTE`, `ESTADO_DEUDA`, `NETO_MOSTRAR`, `ES_ULTIMA_VIGENTE`, `ULTIMA_VIGENTE_ID`, `DEUDA_COBRADA_EN`, `DEUDA_MARCADA_POR`, `DEUDA_MARCADA_FECHA`, `DEUDA_REFERENCIA`, `DEUDA_ORIGENES`, `DEUDA_PAGADA_EN_FACTURA`.

### 6.3 `Empresa_AnticipoController` (nuevo)

| Método | Acción | Autorización | Parámetros | Respuesta |
|---|---|---|---|---|
| GET | `Saldos` | Interno | — | `{ success, data:[{ empresaId, saldo }] }` |
| GET | `Consultar` | Interno (solo lectura si no es admin, D-1) | `idEmpresa` | `{ success, data:{ empresa, saldo, deudaPendiente, deudaOrigenes, cuadre, movimientos:[...], esAdministrador } }` |
| POST | `Recarga_Registrar` | **Admin** | `idEmpresa, monto:string (invariante), fechaDeposito:"dd/MM/yyyy", comprobante?, nota?` | `{ success, message, saldo, idMovimiento }` o `{ success:false, codigo:"VALIDACION", errores }` |
| POST | `Recarga_Anular` | **Admin** | `idMovimiento` | `{ success, message, saldo }`. Error B6 |
| GET | `Cierre_Preview` | **Admin** | `idEmpresa` | `{ success, data:{ saldo, deudaTotal, deudas, aplicadoDeuda, devolucion, deudaRestante } }` (orden `FECHA_CORTE, ID_LIQUIDACION`) |
| POST | `Cierre_Ejecutar` | **Admin** | `idEmpresa, saldoEsperado:string, deudaEsperada:string (invariante), nota?, confirmado:true` | `{ success, message, devolucion, deudaRestante }`. Error B10 |

Los contratos de facturación están en §15.5.

## 7. Vistas y JS

### 7.1 Una sola función de render (HU-13)

- **CSS:** se extrae a `_Liquidacion_Estilos.cshtml` (bajo la clase `.liq-doc` y con los tokens de UX §5). Se incluye tanto en la impresión como en la pantalla de registro. Lo que es solo de pantalla va bajo `.liq-doc--pantalla`.
- **JS:** `Liquidacion_Resumen_Render.js`, un módulo UMD sin jQuery ni DOM.
  - Expone `html()`, `barraTotal()` y `esc()`.
  - La fila 5b solo se muestra si la deuda es mayor que 0.
  - Todo el texto se escapa.
  - Accesibilidad: `role="status"` en el cuadro y SVG con `aria-hidden`.
- **Pantalla de registro:**
  - 3 contadores en lugar de las 7 tarjetas.
  - Franja informativa con anticipo y deuda.
  - Mensajes B1 y B2 con `swal`.
  - Estados de carga con `aria-busy`.
- **PDF:** `LiquidacionImpresion.Llenar(cab, detalle, presentacion)`.
  - Formato 2: usa la misma cadena HTML de la pantalla y la barra y la nota final nuevas.
  - Formato 1: el camino actual, sin cambios.
  - El detalle empieza en la página 2.
- **Reimpresión:** usa la presentación construida con los valores congelados de la liquidación.

### 7.2 Gestión de Liquidaciones

- `NETO_MOSTRAR` en rojo con un chip de estado de la deuda: pendiente, parcial, cobrada en N.º X, pagada por transferencia (con quién y cuándo), **pagada en factura N.º X** o pagada con cierre.
- Botones **Marcar pagada** y **Desmarcar**, solo para admin. **Desmarcar** no se ofrece cuando la deuda la pagó una factura.
- **Anular (D-15):**
  - Activo solo para administradores, en la última vigente que esté `PENDIENTE`.
  - Para un Interno que no es administrador, el botón se ve **deshabilitado** (`disabled` + `aria-disabled="true"`) con el aviso "Solo un administrador puede anular liquidaciones" (atributo `title` y texto accesible con `aria-describedby`).
- Columnas de HU-16.

### 7.3 Empresas

- Columna **Anticipo** (datos de `Saldos`) con un botón alcancía de 44×44 px.
- Modal con saldo, deuda, historial, recarga, anulación y cierre.
- Quien no es admin lo ve en solo lectura (D-1).

## 8. Configuración (`Web.config`, `<appSettings>`)

```xml
<add key="Liquidacion:RazonSocialCobro" value="Smart Logistic Solutions M&amp;D SRL" />
<add key="Liquidacion:RncCobro" value="133-64566-1" />
<add key="Liquidacion:TelefonoComprobantes" value="849-571-0999" />
```

- [Seguro] El `&` tiene que ir como `&amp;`; si no, el sitio no carga. Hay una prueba que lo comprueba.
- Estos valores no son secretos. Los lee solo `ConfiguracionLiquidacion`.
- Si falta una clave, la píldora roja no se muestra y se registra una advertencia en `Trace`.
- No se añade clave de tasa ITBIS: la factura de liquidación usa ITBIS 0 por regla (V-1), no por configuración.
- No se cambia `<globalization>` (D-17, menor 5).

## 9. Plan de implementación

Antes de empezar: `git pull --tags`.

### backend-dev
| # | Tarea | Depende de |
|---|---|---|
| B0 | Verificar producción (§10.2). Pedir al dueño (no hay acceso directo a producción) el `OBJECT_DEFINITION` de `sp_Entrega_Liquidacion_Insertar/_Anular/_Consultar`, **`sp_Factura_Insertar`, `sp_Factura_Registrar_Pago`, `sp_Factura_Consultar`, `sp_Factura_Buscar_Codigo`, `sp_Factura_Reporte_Ventas_Fiscales`**. Confirmar además si existe un SP de anulación de facturas (afecta a R13) | — |
| B1 | 011: compuerta, tablas, columnas, `CHECK`, índices, siembra | B0 |
| B2 | 011: función, `_Anticipo_Resumen`, `Insertar` | B1 |
| B3 | 011: `Anular`, `Marcar_Pagada`, `Desmarcar_Pagada` | B2 |
| B4 | 011: recargas, cierre, `Consultar`, `Saldos`, `Consultar`/`Obtener` de liquidación | B2 |
| B5 | 011 `down` repetible y ciclo `validate → up → down → down → up` (D-17, menor 8) | B4, B15 |
| B6 | Script `011_anticipo_casos.sql`: casos, escenario integral y facturación (§15.6) | B2, B15 |
| B7 | `CapaEntidad` (incluida `Factura`) | — |
| B8 | `CalculoAnticipo` (con `RepartirCobro`, `MontosFacturaLiquidacion`, `EstadoPagoFactura` y `ValidarPagoDineroFacturaLiquidacion`), `PresentacionLiquidacion`, `FormatoMonto` | B7 |
| B9 | `CD_Entrega_Liquidacion`, `CD_Empresa_Anticipo`, `CD_Factura`; traducción de errores 511xx | B4, B7 |
| B10 | `CN_Entrega_Liquidacion`, `CN_Entrega_Domicilio_Liquidacion`, `CN_Empresa_Anticipo` | B8, B9 |
| B11 | `EsInterno`/`EsAdministrador` y endpoints de §6 | B10 |
| B12 | `ConfiguracionLiquidacion` y las claves de `Web.config` | B8 |
| B13 | Añadir `Tests/Liquidacion/*.test.js` al workflow | — |
| B14 | Regenerar volcados | B5 |
| **B15** | **011 (§15.3/§15.4):** `LIQUIDACION_CARGO_COBRO` (con `FORMA` `PAGO_FACTURA`), `CARGOS`/`CARGOS_PAGADOS`, `FACTURAS.PAGO_*` y `sp_Factura_Liquidacion_Sincronizar_Pagos` (excluye `PAGO_FACTURA` de `PAGO_*` y verifica 51126). Reparto FIFO en `Insertar`/`Marcar`/`Desmarcar`/`Cierre`/`Anular`. `CREATE OR ALTER` de `sp_Factura_Insertar` (formato 2: exige `ITBIS = 0` y `TOTAL = SUBTOTAL = CARGOS`, sin leer `CONFIGURACION.ITBIS`) y de `sp_Factura_Registrar_Pago`, a partir del texto de producción | B0, B3, B4 |
| **B16** | **`CN_Factura.Factura_Insertar`:** si la factura viene de una liquidación formato 2, el servidor fija subtotal = `CARGOS`, ITBIS = 0 y total = subtotal (`MontosFacturaLiquidacion`) y rechaza los montos del cliente si no coinciden. La emisión directa sigue usando la tasa de `CONFIGURACION.ITBIS` como hoy | B9, B15 |
| **B17** | **Consultas de factura** (`sp_Factura_Consultar`, `_Buscar_Codigo`, `_Reporte_Ventas_Fiscales`): devolver `PAGO_ANTICIPO`, `PAGO_COMPENSADO`, `PAGO_TRANSFERENCIA_DEUDA`, `SALDO_PENDIENTE`, `ID_LIQUIDACION`, `FORMATO_VERSION` y `ESTADO_DEUDA` | B15 |
| **B18** | **Endpoint `Factura/Liquidacion_Datos_Factura`** (§15.5), con `itbis = 0`, `estadoDeuda`, `pagoDineroPermitido` y `motivoBloqueo` | B16 |
| **B19** | **Pago en dinero que salda la deuda (D-14, review bloqueante 1).** En `sp_Factura_Insertar` y `sp_Factura_Registrar_Pago` (formato 2), aplicar la regla de §15.4: `SIN_PAGO` / `SALDA_DEUDA` / 51125 / 51123–51124 / 51118 (B12). En `SALDA_DEUDA`, en la misma transacción: aplicación `TRANSFERENCIA` con `ID_FACTURA_PAGO` y `REFERENCIA = 'Pago en factura N.º X'`, cobro `PAGO_FACTURA`, `ESTADO_DEUDA = 'PAGADA_TRANSFERENCIA'`, `DEUDA_PENDIENTE = 0` y llamada a `Sincronizar`. `CN_Factura` (`CN_Factura.cs:99`) aplica `ValidarPagoDineroFacturaLiquidacion` antes de llamar al SP. Desmarcar y Anular rechazan con 51117 (B11) | B15, B16 |
| **B20** | **Autorización (D-15 y D-16; review bloqueante 2 y mayor 3):** `Entrega_Liquidacion_Anular` exige `EsAdministrador()` (Interno no admin → 403 con mensaje, Cliente/Delivery → 403). `EsInterno()` en `_Resumida_Lista` y `_Detallada`. `Entrega_Liquidacion_Consultar` devuelve `puedeAnular` | B11 |
| **B21** | **Decimales (D-17, menor 5):** montos como `string` + `InvariantCulture` en `Entrega_Liquidacion_Insertar` (`ANTICIPO_*`, `DEUDA_ANTERIOR`, `RESULTADO`) y en `Cierre_Ejecutar` (`saldoEsperado`, `deudaEsperada`) | B11 |
| **B22** | **Errores y orden (D-17, menores 6 y 7):** `TraductorErroresSql` con lista blanca y mensaje genérico para el 50000. Sustituir el `THROW 50000` de `011.up.sql:1671-1672` por un 511xx o dejar que caiga en el genérico. Mismo `ORDER BY FECHA_CORTE, ID_LIQUIDACION` en `Cierre_Preview` (`011.up.sql:1223`) y en el cierre (`:1118`, `:459`) | B9 |

### frontend-dev
| # | Tarea | Depende de |
|---|---|---|
| F0 | `npx modern-web-guidance@latest search` (HV-FE-001) | — |
| F1 | Extraer el CSS y añadir los tokens nuevos | — |
| F2 | `Liquidacion_Resumen_Render.js` | §6.1 |
| F3 | Impresión de liquidación en formatos 1 y 2 | F1, F2 |
| F4 | Pantalla de registro | F2, B11 |
| F5 | Gestión de Liquidaciones | B11 |
| F6 | Empresas: columna y modal | B11 |
| F7 | WCAG 2.1 AA (UX §8) | F3–F6 |
| F8 | Rutas | B11, B18 |
| F9 | Novedades (`para: ["Interno"]`). La clave `NOVEDADES` cambia **solo para el tipo Interno**; Cliente y Delivery se quedan en `2026-12-v230` (D-17, menor 9). Incluir que la factura de la liquidación muestra lo pagado con anticipo, que pagarla en dinero salda la deuda y que anular liquidaciones pasa a ser solo de administradores | — |
| **F10** | **`_Nueva_Factura`, `Factura_Registrar.js` y `Factura.js` (registrar pago).** Para liquidaciones formato 2: cargar `Liquidacion_Datos_Factura`; mostrar subtotal, ITBIS 0.00 y total del servidor (sin aplicar la tasa de `CONFIGURACION`); mostrar en solo lectura "Pagado con anticipo / Compensado en liquidación / Transferencia de deuda / Pendiente". **Efectivo + transferencia solo admite 0 o exactamente lo pendiente (D-14 a).** Si la deuda ya se cobró, se marcó pagada o se cerró, los campos de dinero se deshabilitan con el motivo (B12). Antes de enviar un pago que salda la deuda, confirmar con `swal`: "Este pago marca como pagada la deuda de la liquidación N.º X; no se arrastrará al siguiente corte". **Sustituye a "limitar efectivo + transferencia a lo pendiente"** (`Factura.js:259`, `Factura_Registrar.js:272`) | B18, B19 |
| **F11** | **`FacturaPrint.js` y su plantilla:** líneas "Pagado con anticipo", "Compensado en liquidación" y "Transferencia de deuda" debajo del total, solo si son > 0 (V-5). Subtotal, ITBIS y total no cambian | B17 |
| **F12** | **`Factura.js` y `Ventas_Fiscales.js`:** columnas nuevas y mapeo del 607 aprobado (V-3) | B17 |
| **F13** | **Botón Anular y chips (D-15, D-14):** usar `puedeAnular`; para un Interno no admin, botón deshabilitado con aviso accesible; chip "Pagada en factura N.º X" y sin "Desmarcar" en ese caso; mensajes B11/B12 con `swal` (texto escapado) | B19, B20 |
| **F14** | **Menores del review:** un solo BOM en `Js/Entrega_Liquidacion/Entrega_Liquidacion.js:1` (menor 4); `NOVEDADES` de Cliente y Delivery en `2026-12-v230` en `Js/Tutor.js:8` (menor 9); el JS envía los montos con punto decimal (`toFixed(2)`) para B21 | B21 |

### qa-engineer
| # | Tarea |
|---|---|
| Q1 | Pruebas C# de §5.3 |
| Q2 | Pruebas del render: orden, fila 5b, U+2212, variantes, píldora, XSS, pantalla igual al PDF |
| Q3 | Script SQL y cuadres: saldo = libro; `DEUDA_PENDIENTE` = monto − aplicaciones; **Σ `DEUDA_PENDIENTE` = Σ (`CARGOS` − `CARGOS_PAGADOS`) por empresa** (incluye cobros `PAGO_FACTURA`); **por factura, `EFECTIVO + TRANSFERENCIA + PAGO_* ≤ TOTAL`** |
| Q4 | Concurrencia manual (incluido pagar la factura mientras se genera el siguiente corte → B2) |
| Q5 | Reimpresión en formatos 1 y 2 |
| Q6 | `npx modern-web-guidance@latest legacy-scan .` |
| Q7 | README y pruebas de novedades (Cliente/Delivery siguen en `v230`) |
| **Q9** | **Pruebas C# de facturación (§15.6), con ITBIS 0 fijo y `ValidarPagoDineroFacturaLiquidacion`** |
| **Q10** | **Escenarios de facturación en PRUEBA (§15.6), con ITBIS 0 fijo aunque `CONFIGURACION.ITBIS` sea > 0** |
| **Q11** | **Escenarios D-14 (§15.6):** pago al emitir, pago posterior, parcial rechazado, exceso rechazado, deuda ya cobrada (B12), desmarcar/anular rechazado (B11), siguiente corte sin arrastre, 607 sin exceso |
| **Q12** | **Autorización y menores:** anular con admin / Interno no admin (403 + botón deshabilitado) / Cliente / Delivery (403); `_Resumida_Lista` y `_Detallada` con Cliente/Delivery (403); binding decimal con cultura `es-DO` y `en-US`; error 50000 → mensaje genérico; `down` dos veces; BOM único |
| Q8 | `QA - Anticipo en liquidacion.md` en el vault |

### Despliegue y reversión

1. Commit `feat(liquidacion): anticipo de empresas, arrastre de deuda y pagos no monetarios en la factura de liquidación`. El CI sube la versión a **2.4.0**. Después, `git pull --tags`.
2. **development:** el CI aplica la 011. QA corre Q3–Q5 y Q10–Q12.
3. **production** (Gobernanza N3): respaldo verificado → PR → `up` → IIS. La compuerta 51100 protege la base.
4. **Después del despliegue:** correr los cuadres y cargar las recargas iniciales. Las facturas existentes no se tocan; solo se sincronizan las de formato 2 (V-4).
5. **Reversión:**
   - La app vieja funciona mientras ninguna empresa tenga saldo ni deuda. Si los hay, recibe el error `VERSION`.
   - El `down` de la base solo procede sin datos. Con datos: restaurar el respaldo o aplicar una 012.

## 10. Hallazgos resueltos o decididos

### 10.1 `'FACTURADO'` frente a `'FACTURADA'`

- [Seguro] `sp_Factura_Insertar.StoredProcedure.sql:127` escribe `'FACTURADO'`, pero la consulta y el combo de la vista (`Entrega_Liquidacion.cshtml:79`) usan `'FACTURADA'`.
- Decisión:
  - `Consultar` acepta los dos valores.
  - Las reglas nuevas solo comparan con `ANULADA` y `PENDIENTE`, así que no les afecta.
  - El `CREATE OR ALTER` de `sp_Factura_Insertar` **conserva `'FACTURADO'`**.
  - La unificación queda en Pendientes de `Inicio.md`.

### 10.2 Volcado con `ABS(...)` anterior a la 007

- [Seguro] El volcado de `sp_Entrega_Liquidacion_Insertar` (línea 94) es de PRUEBA y anterior a la 007.
- Verificación en producción (B0):
  1. `DbMigrator.exe status --dir mssql_database\Migrations --env production`: `007` y `010` tienen que estar `Aplicada`.
  2. `SELECT VersionId, Estado, AplicadaEn FROM dbo.Migraciones_Historial ORDER BY VersionId;`
  3. `SELECT CASE WHEN OBJECT_DEFINITION(OBJECT_ID('dbo.sp_Entrega_Liquidacion_Insertar')) LIKE '%ABS(@TOTAL_NETO - ABS(%' THEN 'PRE-007' ELSE 'OK' END;` y consultar `sys.parameters` para `@REDUCIR_DOMICILIO`/`@REDUCIR_NACIONAL`.
  4. `OBJECT_DEFINITION` de los SP listados en B0.
- La compuerta 51100 impide aplicar la 011 sobre una versión antigua.

## 11. Decisiones del dueño 05/12/2026

| ID | Tema | Decisión |
|---|---|---|
| D-1 | Modal de anticipo | **Aprobada**: cualquier usuario Interno lo ve en solo lectura; las acciones son solo para admin |
| D-2 | Fecha de depósito futura | **Aprobada**: no se permite (hora RD) |
| D-3 | Misma fecha de corte que la última vigente | **Aprobada**: se permite |
| D-4 | Anular una roja ya pagada | **Aprobada**: primero hay que desmarcarla. Si la pagó un cierre o una factura (D-14), no se puede anular |
| D-5 | Referencia en "Marcar pagada" | **Aprobada**: opcional, máximo 100 caracteres |
| D-6 | Cierre con saldo menor que la deuda | **Aprobada**: opción A |
| D-7 | Nota con deuda y sin anticipo | **CAMBIA → N8 de UX**: "No tiene anticipo disponible. Los cargos de servicio y la deuda anterior (RD$ X) se descontaron de lo recolectado." |
| D-8 | Subtexto del neto con deuda | **CAMBIA → texto de UX** si la deuda es > 0: "Recolectado menos la deuda anterior y los cargos de servicio". Sin deuda se mantiene el del cliente |
| D-9 | Administrador | **Aprobada (por ahora)**: Interno + `HOME_ADMINISTRATIVO` |
| D-10 | Quién puede anular liquidación | **Reemplazada por D-15** (antes: "sin cambios, cualquier Interno") |
| D-11 | Textos de UX §13 | **Aprobada** |
| D-12 | Las rojas anteriores a esta versión no generan deuda | **Aprobada** |
| D-13 | HU-15 en esta entrega | **Aprobada** |
| R7 | Doble cobro en la factura SLS | **Se ajusta en esta entrega con la opción C** (§15). Aprobada con V-1 a V-5 y D-14 |

**Validación de la sección de facturación (§15), 05/12/2026:**

| ID | Tema | Decisión del dueño |
|---|---|---|
| V-1 | ITBIS de los cargos de envío | **Los cargos de envío NO llevan ITBIS.** La factura de una liquidación sale con ITBIS 0 sobre esos cargos, calculado en el servidor, y la liquidación los descuenta sin ITBIS. **R10 queda cerrado.** La fórmula y los 7 casos no cambian |
| V-2 | Anticipo | **Es una forma de pago, no un descuento.** El depósito del anticipo no lleva comprobante fiscal propio |
| V-3 | Mapeo del 607 | **Aprobado:** anticipo y compensado → "Otras formas de pago"; transferencia de deuda → "Cheque/Transferencia/Depósito" |
| V-4 | Facturas de liquidaciones anteriores (formato 1) | **Aprobado:** no se recalculan |
| V-5 | Textos del PDF de factura | **Aprobados:** "Pagado con anticipo", "Compensado en liquidación" y "Transferencia de deuda" |

**Decisiones tras el code review (05/12/2026):**

| ID | Tema | Decisión |
|---|---|---|
| D-14 | Pago en dinero de la factura de una liquidación roja (review bloqueante 1, **opción A del dueño**) | Contexto del dueño: "por lo general, la administración aplica el pago por transferencia o en efectivo al momento de facturar la liquidación". En una factura de liquidación formato 2 con deuda `PENDIENTE`/`PARCIAL`, un pago en efectivo o transferencia (al emitirla o después) **marca en la misma transacción la deuda como pagada por transferencia**, con el mismo mecanismo que "Marcar pagada", y guarda usuario, hora RD y la referencia "Pago en factura N.º X". El siguiente corte ya no la arrastra. **(a)** Sin pagos parciales: el dinero debe ser 0 o **exactamente** lo pendiente (51125 si es menor; 51123/51124 si es mayor), coherente con la regla actual de que el pago cubre el total. **(b)** Σ pagos de la factura ≤ total siempre: el cobro `PAGO_FACTURA` queda fuera de `PAGO_*` y se verifica con 51126, así que el 607 no declara de más. **(c)** Desmarcar o anular una deuda pagada por factura → rechazo **B11** (51117): "El pago de esta deuda está registrado en la factura N.º X". **(d)** Si la deuda ya se cobró en un corte siguiente, se marcó pagada o se cerró con anticipo, el pago en dinero se rechaza → **B12** (51118) |
| D-15 | Anular liquidación (review bloqueante 2) | **Solo administradores** (Interno + `HOME_ADMINISTRATIVO`), igual que las demás acciones que mueven dinero. Interno no admin: botón deshabilitado con aviso, y 403 si llama al endpoint. Cliente y Delivery: 403. Reemplaza D-10 y sale de Pendientes de `Inicio.md` |
| D-16 | `EsInterno()` en `_Resumida_Lista` y `_Detallada` (review mayor 3) | **Aprobada** tal como la propuso el revisor |
| D-17 | Menores 4–9 del review | **Aprobadas** tal como las propuso el revisor: (4) un solo BOM; (5) **opción elegida: montos como texto + `InvariantCulture`** (se descarta `<globalization culture="es-DO">` por su impacto en toda la aplicación); (6) mensaje genérico para el error 50000 de sistema, con lista blanca de `RAISERROR` de negocio heredados; (7) mismo `ORDER BY FECHA_CORTE, ID_LIQUIDACION` en la vista previa y en el cierre; (8) `down` repetible; (9) `NOVEDADES` de Cliente y Delivery se quedan en `2026-12-v230` |

## 12. Alternativas descartadas

1. **Saldo calculado solo desde el libro:** no admite `CHECK (SALDO >= 0)` y no da una fila que bloquear.
2. **Saldo como columna de `EMPRESAS`:** obliga a tocar SP de los que solo hay volcados y mezcla los bloqueos.
3. **No verificar el cálculo en el SP:** permitiría guardar montos que no cuadran.
4. **Textos de la nota generados en JS:** duplicaría la lógica en dos sitios.
5. **Una sola columna "cobrada en X":** no permite parciales, desmarcar ni restaurar.
6. **Índices filtrados en `ENTREGA_LIQUIDACION` o `FACTURAS`:** riesgo `QUOTED_IDENTIFIER` (R5).
7. **Facturar el resultado del cuadro, o restar el anticipo en una línea "−anticipo":** ver §15.2.
8. **Aplicar la tasa de `CONFIGURACION.ITBIS` a la factura de liquidación:** descartada por V-1 (los cargos de envío no llevan ITBIS); además dejaría un saldo que la liquidación nunca cubre.
9. **Bloquear todo pago en dinero con deuda abierta (opción B del review):** descartada por el dueño (D-14). La administración cobra al facturar, y obligar a usar "Marcar pagada" aparte deja la factura EMITIDA y duplica el trabajo.
10. **Aceptar pagos parciales que dejan la deuda `PARCIAL`:** descartada (D-14 a). Rompe la regla actual de que el pago cubre el total, complica el reparto FIFO y la conciliación de la factura, y arrastrar un remanente parcial confunde al cliente. Si hace falta, se puede abrir después con su propia spec.

## 13. Seguridad

- **Autorización:** `ValidarSesion` y `EsInterno()` en **todas** las acciones de `Entrega_LiquidacionController` (incluidas `_Resumida_Lista` y `_Detallada`), para evitar IDOR por `idEmpresa`. Las escrituras que mueven dinero, **incluida Anular liquidación (D-15)**, exigen `EsAdministrador()`. Esto cierra el OWASP A01 que señaló el review.
- **CSRF:** antiforgery en todo POST.
- **Validación de entradas:**
  - Monto como texto con `InvariantCulture`, mayor que 0 y con 2 decimales como máximo (D-17).
  - Fecha no futura.
  - Longitudes 50/300/100 y rechazo de caracteres de control.
  - IDs mayores que 0.
  - Los SP y los `CHECK` vuelven a validar.
- **Sobreposteo:** los montos que manda el cliente son solo "esperados" y siempre se recalculan. Esto incluye **la factura de liquidación** (subtotal, ITBIS 0, total y el pago en dinero, que solo puede ser 0 o lo pendiente), que hoy el servidor acepta tal como llega (§15.1).
- **SQL:** solo SP con parámetros. **XSS:** escape en el render, en DataTables y en los mensajes `swal` (`text`, no `html`).
- **Integridad:**
  - Bloqueo por empresa y `XACT_ABORT` (también en `sp_Factura_Registrar_Pago`).
  - Comparaciones con signo.
  - `CHECK` en saldo, deuda y cargos.
  - Índices únicos.
  - Una sola factura por liquidación (51122).
  - Σ pagos de factura ≤ total (51126).
- **Errores:** al usuario solo le llegan los mensajes 511xx y la lista blanca de mensajes de negocio heredados. Cualquier otro error (incluido el 50000) se muestra genérico (D-17). No hay secretos nuevos.
- **Auditoría:** cada cambio guarda el usuario efectivo y la hora RD. El pago en factura que salda deuda deja la aplicación con `ID_FACTURA_PAGO` y la referencia "Pago en factura N.º X", además del `LOG_EVENTOS` actual de la factura.

## 14. Riesgos y consecuencias

| ID | Riesgo | Certeza | Mitigación |
|---|---|---|---|
| R1 | Producción distinta del volcado (incluidos los SP de factura) | [Probable] coincide, sin verificar | B0 + compuerta 51100; los `CREATE OR ALTER` de factura parten del texto de producción |
| R2 | El bloqueo por empresa alarga la transacción | [Probable] bajo | Se bloquea una sola fila |
| R3 | La app vieja guarda durante el despliegue | [Seguro] ventana de minutos | Camino de compatibilidad en el SP |
| R4 | C# y T-SQL divergen | [Probable] baja | Verificación en cada guardado + mismos casos de prueba |
| R5 | `QUOTED_IDENTIFIER` en SP heredados | [Especulando] | Sin índices filtrados en tablas heredadas |
| R6 | `STRING_AGG` no disponible | [Probable] | Usar `FOR XML PATH` |
| R7 | Doble cobro en la factura SLS | **[Seguro] confirmado** (§15.1) y reproducido por el review | §15 + D-14 en esta entrega |
| R8 | Anular solo la última vigente | [Seguro] es la decisión 3 | Mensaje B7 |
| R9 | Datos heredados desordenados | [Especulando] | Orden determinista |
| R10 | El ITBIS no lo cubre la liquidación | **CERRADO 05/12/2026** (V-1) | La factura de liquidación lleva ITBIS 0, así que el total coincide con lo que la liquidación descuenta |
| R11 | Mapeo fiscal de las formas de pago nuevas | **CERRADO 05/12/2026** (V-3) | Mapeo aprobado por el dueño |
| R12 | Facturas de liquidación emitidas antes de esta versión con ITBIS > 0 | [Probable] existen si `CONFIGURACION.ITBIS` era > 0 | Quedan como están (V-4); cualquier corrección fiscal de esas facturas es un tema aparte con el contador |
| R13 | Un pago registrado por error en la factura salda la deuda y no se puede desmarcar (B11) | [Probable] ocasional | Confirmación `swal` antes de enviar (F10); la corrección de pagos de factura queda fuera de esta entrega. [Especulando] Si en producción existe anulación de facturas (B0), debe revertir la aplicación con `ID_FACTURA_PAGO`; si no se puede en esta entrega, se bloquea anular facturas de liquidación formato 2 cuyo pago saldó una deuda |
| R14 | El Interno no admin que hoy anula liquidaciones pierde ese permiso | [Seguro] cambio de comportamiento (D-15) | Botón deshabilitado con aviso; novedades para Interno |

**Positivas:**
- Cero cálculo manual.
- Saldo, deuda y cobros que se pueden auditar.
- Reimpresión fiel.
- Pantalla igual al PDF.
- La factura ya no queda pendiente ni pide pagos ficticios.
- El servidor deja de confiar en los montos de factura que manda el cliente.
- Total de la factura de liquidación = lo que la liquidación descuenta (sin brecha de ITBIS).
- El cobro al facturar, que es la práctica habitual, salda la deuda sin pasos extra y sin doble cobro.

**Negativas:**
- 4 tablas y unos 14 SP más, y 4 SP de factura modificados.
- La fórmula existe en dos lenguajes (con verificación cruzada).
- Solo se puede anular la última liquidación vigente, y solo un administrador.
- Revertir con datos obliga a restaurar el respaldo.
- Conviven dos reglas de ITBIS: la tasa configurada en la emisión directa e ITBIS 0 en las facturas de liquidación.
- No hay pagos parciales de deuda desde la factura.

## 15. Facturación SLS de la liquidación (R7, decisión del dueño 05/12/2026), aprobada 05/12/2026 y enmendada con D-14

### 15.1 Cómo se factura hoy (evidencia)

- [Seguro] **El subtotal son los envíos de la liquidación.** Al facturar desde la lista de liquidaciones, el subtotal se llena con `json.ENVIO` (`Js/Entrega_Liquidacion/Entrega_Liquidacion.js:507-509`). Empresa, fecha y casilla quedan bloqueadas (`:514`).
- [Seguro] **`ENVIO` = envío a domicilio + envíos nacionales** de la liquidación (`mssql_database/Store Procedure/dbo.sp_Entrega_Liquidacion_Consultar.StoredProcedure.sql:32`). Son los cargos efectivamente cobrados.
- [Seguro] **ITBIS y total se calculan en el navegador:** ITBIS = subtotal × `CONFIGURACION.ITBIS`/100 y total = subtotal + ITBIS (`Js/Factura/Factura_Registrar.js:20-22` y `:173-177`).
- [Seguro] **El servidor confía en los montos del cliente.** El subtotal es de solo lectura en la pantalla (`Views/Factura/_Nueva_Factura.cshtml:194`), pero subtotal, ITBIS, total, efectivo y transferencia se envían desde el navegador (`Factura_Registrar.js:236-255`). El servidor solo valida la empresa y que el total sea > 0 (`CapaNegocio/CN_Factura.cs:50-55`).
- [Seguro] **Estado de pago:** la factura queda PAGADA solo si `efectivo + transferencia >= total`; si no, queda EMITIDA (`Factura_Registrar.js:216-219`, `dbo.sp_Factura_Insertar.StoredProcedure.sql:52-55`).
- [Seguro] **Vínculo con la liquidación:** el SP marca la liquidación como `FACTURADO`. Solo si la factura queda PAGADA marca `PAGO_EMPRESAS` en las entregas (`sp_Factura_Insertar:124-144`).
- [Seguro] **Registrar el pago después** exige `efectivo + transferencia >= TOTAL` (`sp_Factura_Registrar_Pago.StoredProcedure.sql:49`) y sobrescribe `EFECTIVO` y `TRANSFERENCIA` (`:85-89`).
- [Seguro] **Reporte 607:** solo mapea `EFECTIVO` y `TRANSFERENCIA`; "Otras Formas de Pago" va siempre en 0 (`Js/Factura_Reporte/Ventas_Fiscales.js:409-434`).
- [Seguro] **PDF de la factura:** muestra subtotal, ITBIS, total, efectivo, transferencia y estado (`Js/Factura/FacturaPrint.js:35-44`).
- [Seguro] **No se genera XML e-CF ni `FormaPago`.** `XML_ENVIADO` solo se pasa como parámetro (`CapaDatos/CD_Factura.cs:94`).
- [Seguro] **Review 05/12/2026, bloqueante 1:** en la primera implementación, la factura de una liquidación roja aceptaba efectivo/transferencia hasta lo pendiente, pero la deuda seguía PENDIENTE y se volvía a cobrar en el siguiente corte. Tras `Sincronizar`, los pagos superaban el total y el 607 declaraba de más (`011.up.sql:1730-1732`, `:1485-1487`, `CN_Factura.cs:99`, `Factura.js:259`, `Factura_Registrar.js:272`). Lo corrige D-14.

**Conclusión:**
- R7 está confirmado. Hoy la factura cobra los cargos de envío de la liquidación más el ITBIS configurado.
- **El monto base facturado es correcto: es el valor del servicio.** El doble cobro está en el **estado de pago**:
  - El sistema solo conoce efectivo y transferencia.
  - Cuando el anticipo ya pagó los cargos, o cuando se descontaron de lo recolectado (algo que ya pasa hoy), la factura queda EMITIDA, como si la empresa todavía debiera. La alternativa es registrar un efectivo o una transferencia que no existió, lo que distorsiona el 607.
  - La deuda de una liquidación roja que se cobra en el corte siguiente tampoco se refleja en su factura, y una deuda pagada en la factura no se refleja en la liquidación.
- Hallazgos adicionales:
  - [Seguro] La liquidación descuenta los cargos sin ITBIS, mientras que la factura los cobra con ITBIS. **Resuelto por V-1:** los cargos de envío no llevan ITBIS; la factura de liquidación sale con ITBIS 0.
  - [Seguro] Nada impide facturar dos veces la misma liquidación.

### 15.2 Opciones

| Opción | Descripción | Veredicto |
|---|---|---|
| A | Facturar el monto del cuadro de resultado | **Descartada.** Mezcla el dinero de los clientes de la empresa con el ingreso de SLS; el resultado puede ser 0 o negativo; el NCF no reflejaría el servicio prestado |
| B | Línea "Pagado con anticipo (−)" restada del subtotal | **Descartada.** El anticipo es un pago, no un descuento (V-2): rebajaría el ingreso declarado |
| **C (aprobada)** | Factura con el valor fiscal completo (subtotal = cargos, ITBIS 0, total = subtotal, calculados en el servidor) + pagos no monetarios registrados de forma automática: **Pagado con anticipo**, **Compensado en liquidación** y **Transferencia de deuda**. El pago en dinero de lo pendiente salda la deuda (D-14) | La factura queda PAGADA cuando estos pagos la cubren y pendiente exactamente por lo que se debe. El desglose va debajo del total, sin tocar subtotal, ITBIS ni total |

### 15.3 Cómo funciona la opción C

**Tabla nueva `dbo.LIQUIDACION_CARGO_COBRO`:**

| Columna | Regla |
|---|---|
| `ID_COBRO` | PK |
| `EMPRESA_ID` | FK |
| `ID_LIQUIDACION_CARGO` | La liquidación cuyos cargos se pagan |
| `FORMA` | `ANTICIPO`, `RETENCION`, `TRANSFERENCIA` o **`PAGO_FACTURA`** (D-14: dinero registrado en `FACTURAS.EFECTIVO`/`TRANSFERENCIA`) |
| `MONTO` | `> 0` |
| `EVENTO` | `LIQUIDACION`, `TRANSFERENCIA`, `CIERRE` o **`FACTURA`** |
| `ID_LIQUIDACION_EVENTO` | Obligatorio si el evento es una liquidación |
| `ID_APLICACION_DEUDA` | Obligatorio si es transferencia, cierre o factura |
| `USUARIO_ID`, `FECHA_REGISTRO`, `ANULADO`, `ANULADO_POR`, `FECHA_ANULACION` | Auditoría y reversión |

Índices filtrados por `ANULADO = 0`.

**Columnas que lo acompañan:**
- `CARGOS_PAGADOS` en la liquidación (con `CHECK ≤ CARGOS`); **incluye** los cobros `PAGO_FACTURA`.
- En `FACTURAS`: `PAGO_ANTICIPO`, `PAGO_COMPENSADO` y `PAGO_TRANSFERENCIA_DEUDA` (`DECIMAL(18,2) NOT NULL DEFAULT 0`, `CHECK >= 0`).

**Reparto FIFO.** Cada evento que mueve dinero se reparte sobre los cargos pendientes de la empresa, de la liquidación más antigua a la más reciente:
- **Guardar la liquidación L:**
  - Pagado = deuda anterior + cargos − máx(0, −RESULTADO).
  - Ese pagado se reparte primero como **anticipo** (hasta lo aplicado) y el resto como **retención**. El resto es pagado − aplicado, que nunca es negativo.
- **Marcar pagada:** se reparte la deuda pendiente con forma `TRANSFERENCIA`.
- **Pago en dinero de la factura (D-14):** un único cobro `PAGO_FACTURA` por lo pendiente, sobre la liquidación de esa factura (no se reparte a otras liquidaciones).
- **Cierre:** cada `CIERRE_DEUDA` se reparte con forma `ANTICIPO`.
- **Anular o desmarcar:** los cobros de ese evento quedan `ANULADO = 1`. Los cobros `PAGO_FACTURA` no se anulan desde la liquidación (B11).

**Cuadre que valida QA (invariante):** Σ `DEUDA_PENDIENTE` = Σ (`CARGOS` − `CARGOS_PAGADOS`) por empresa. [Seguro] Se cumple porque la deuda solo nace de cargos que no se pudieron cubrir. Con ITBIS 0 (V-1), además, **saldo pendiente de la factura = `CARGOS` − `CARGOS_PAGADOS`** de su liquidación = `DEUDA_PENDIENTE` de esa liquidación.

**Cómo quedan los casos de la spec:**

| Caso | Anticipo | Retención | Pendiente |
|---|---|---|---|
| 1 | 1,900 | — | — |
| 3 | — | 1,900 | — |
| 2 | 500 | — | 1,400 (entran 1,400 al marcarla pagada o al pagarla en la factura) |
| 6 | 1,000 | 500 | 400 |
| 7 | 2,300: primero 400 a la liquidación de origen, después 1,900 a L | — | — |

**`dbo.sp_Factura_Liquidacion_Sincronizar_Pagos @ID_LIQUIDACION`:** se ejecuta sobre la factura de esa liquidación si existe y está EMITIDA o PAGADA. Hace cuatro cosas:
1. Recalcula `PAGO_ANTICIPO` (cobros `ANTICIPO`), `PAGO_COMPENSADO` (cobros `RETENCION`) y `PAGO_TRANSFERENCIA_DEUDA` (cobros `TRANSFERENCIA`) a partir de los cobros vigentes. **Los cobros `PAGO_FACTURA` no entran en `PAGO_*`**, porque ese dinero ya está en `EFECTIVO + TRANSFERENCIA` (D-14 b).
2. **Verifica** que `EFECTIVO + TRANSFERENCIA + PAGO_ANTICIPO + PAGO_COMPENSADO + PAGO_TRANSFERENCIA_DEUDA ≤ TOTAL`. Si no, `THROW 51126` y se revierte toda la transacción.
3. Pone la factura en `PAGADA` si esa suma `= TOTAL`; si no, en `EMITIDA`.
4. Ajusta `PAGO_EMPRESAS` y `FECHA_PAGO_SLS` igual que hoy: los marca al pagar y los limpia si la factura vuelve a quedar pendiente.

No toca facturas anuladas ni de liquidaciones formato 1 (V-4).

### 15.4 Cambios en los SP de factura (en la 011, sobre el texto de producción)

Definiciones para una factura de liquidación formato 2:
- `Pendiente = TOTAL − (PAGO_ANTICIPO + PAGO_COMPENSADO + PAGO_TRANSFERENCIA_DEUDA)`, antes del pago en dinero. Con ITBIS 0, `Pendiente = DEUDA_PENDIENTE` de la liquidación.
- `Dinero = EFECTIVO + TRANSFERENCIA` recibido.

**`sp_Factura_Insertar`**, para liquidaciones formato 2:
1. Bloqueo por empresa.
2. Liquidación anulada → `THROW 51121`.
3. Ya facturada → `THROW 51122`.
4. Subtotal distinto de `CARGOS`, ITBIS distinto de 0 o total distinto de subtotal → `THROW 51120` (V-1; no se lee `CONFIGURACION.ITBIS`).
5. Inserta la factura con `EFECTIVO = TRANSFERENCIA = 0`, vincula la liquidación (mantiene `'FACTURADO'`) y llama a `Sincronizar`, que registra el anticipo y lo compensado.
6. **Regla del dinero (D-14):**
   - `Dinero = 0` → la factura queda EMITIDA si `Pendiente > 0`, o PAGADA si `Pendiente = 0`. La deuda sigue como esté y se arrastra al siguiente corte.
   - `Dinero > 0` y `Pendiente = 0`:
     - si la deuda está `COBRADA`, `PAGADA_TRANSFERENCIA` o `CERRADA_ANTICIPO` → `THROW 51118` (**B12**: "La deuda de esta liquidación ya se cobró en la liquidación N.º X / se marcó pagada / se cerró con anticipo");
     - si no hay deuda → `THROW 51123`.
   - `0 < Dinero < Pendiente` → `THROW 51125` ("El pago debe cubrir exactamente lo pendiente: RD$ X").
   - `Dinero > Pendiente` → `THROW 51123`.
   - `Dinero = Pendiente` y deuda `PENDIENTE`/`PARCIAL` → **en la misma transacción**:
     - guarda `EFECTIVO`/`TRANSFERENCIA`;
     - inserta la aplicación `TRANSFERENCIA` por `DEUDA_PENDIENTE`, con `ID_FACTURA_PAGO`, `REFERENCIA = 'Pago en factura N.º X'`, usuario y hora RD;
     - inserta el cobro `PAGO_FACTURA`;
     - pone `DEUDA_PENDIENTE = 0` y `ESTADO_DEUDA = 'PAGADA_TRANSFERENCIA'`;
     - llama a `Sincronizar`, que deja la factura PAGADA.

Formato 1 y la emisión directa quedan igual que hoy (la emisión directa sigue aplicando la tasa configurada).

**`sp_Factura_Registrar_Pago`** (pago posterior), para facturas de liquidación formato 2:
- Bloqueo por empresa (antes de `FACTURAS`, respetando el orden de §4).
- **La misma regla del dinero del punto 6**, con `THROW 51124` en lugar de 51123 cuando el pago excede lo pendiente.
- Para estas facturas sustituye la validación `EFECTIVO + TRANSFERENCIA >= TOTAL` (`sp_Factura_Registrar_Pago:49`). Los demás casos quedan igual que hoy.

**Garantía (D-14 b):** en ningún camino `EFECTIVO + TRANSFERENCIA + PAGO_*` supera `TOTAL` (se verifica en `Sincronizar`, 51126), por lo que el 607 nunca declara más que el total facturado.

**Reporte 607 (aprobado, V-3):**
- `EFECTIVO` → "Efectivo" y `TRANSFERENCIA` → "Cheque/Transferencia/Depósito" (como hoy).
- `PAGO_TRANSFERENCIA_DEUDA` → "Cheque/Transferencia/Depósito".
- `PAGO_ANTICIPO` + `PAGO_COMPENSADO` → "Otras formas de pago".

**Recarga de anticipo:** no genera factura ni NCF (V-2).

### 15.5 Contratos

| Método | Ruta | Autorización | Parámetros | Respuesta |
|---|---|---|---|---|
| GET | `Factura/Liquidacion_Datos_Factura` (nuevo) | Interno + `FACTURA_REGISTRAR` | `idLiquidacion` | `{ success, data:{ idLiquidacion, formato, cantidad, subtotal, itbis /* siempre 0.00 en formato 2 */, total, pagoAnticipo, pagoCompensado, pagoTransferenciaDeuda, pendiente, estadoDeuda, pagoDineroPermitido /* "NINGUNO" \| "EXACTO" */, motivoBloqueo /* texto B12 o null */, yaFacturada } }`. Error `FACTURA` si está anulada o ya facturada |
| POST | `Factura/Factura_Insertar` (contrato actual) | Sin cambios | Igual que hoy | Igual que hoy. Para formato 2, el servidor recalcula (ITBIS 0), aplica la regla del dinero y rechaza con `codigo:"FACTURA"` (51120–51126) o `codigo:"B12"` |
| POST | `Factura/Factura_Registrar_Pago` (contrato actual) | Sin cambios | Igual que hoy | Igual que hoy. Para formato 2, misma regla del dinero; errores `FACTURA` (51124–51126) o `B12`. La respuesta añade `deudaSaldada:bool` |
| GET | Consultas y reimpresión de factura | Sin cambios | Sin cambios | Añaden `PAGO_ANTICIPO`, `PAGO_COMPENSADO`, `PAGO_TRANSFERENCIA_DEUDA`, `SALDO_PENDIENTE`, `ESTADO_DEUDA` |

### 15.6 Pruebas y criterios de aceptación

**Pruebas C# (Q9):**
- `MontosFacturaLiquidacion(1,900.00)` → subtotal 1,900.00, ITBIS 0.00, total 1,900.00.
- `RepartirCobro` con los casos 1, 2, 3, 6 y 7.
- `EstadoPagoFactura`:
  - caso 1 (anticipo 1,900 / total 1,900) → PAGADA;
  - caso 6 (1,000 + 500 / total 1,900) → EMITIDA con 400.00 pendientes;
  - tras una transferencia de deuda de 400 → PAGADA.
- `ValidarPagoDineroFacturaLiquidacion` (Q11):
  - pendiente 400 y deuda PENDIENTE: 0 → `SIN_PAGO`; 400 → `SALDA_DEUDA`; 399.99 → `ERROR_PARCIAL`; 400.01 → `ERROR_EXCESO`;
  - pendiente 0 y deuda COBRADA, con 400 → `ERROR_YA_COBRADA`.

**Escenarios SQL (Q10 y Q11)**, dentro de una transacción con `ROLLBACK`. Se ejecutan con `CONFIGURACION.ITBIS` > 0 para comprobar que la factura de liquidación lo ignora:

```gherkin
Escenario: Cargos cubiertos con anticipo (caso 1)
  Dado la liquidación del caso 1 guardada (anticipo aplicado 1,900.00)
  Cuando se factura
  Entonces subtotal = 1,900.00, ITBIS = 0.00 y total = 1,900.00, aunque la tasa configurada sea mayor que 0
  Y "Pagado con anticipo" = 1,900.00
  Y la factura queda PAGADA sin digitar efectivo ni transferencia

Escenario: Sin anticipo (caso 3)
  Entonces "Compensado en liquidación" = 1,900.00 y la factura queda PAGADA

Escenario: Roja y pago posterior con "Marcar pagada" (caso 6)
  Entonces "Pagado con anticipo" 1,000.00 + "Compensado en liquidación" 500.00 y saldo pendiente 400.00 (EMITIDA)
  Cuando un administrador marca pagada la deuda de esa liquidación
  Entonces "Transferencia de deuda" = 400.00 y la factura queda PAGADA
  Cuando se desmarca
  Entonces vuelve a EMITIDA con 400.00 pendientes

Escenario: Roja pagada en dinero al facturar (D-14)
  Dado la liquidación N.º 684 del caso 6, con deuda PENDIENTE de 400.00
  Cuando se emite su factura con transferencia 400.00
  Entonces la factura queda PAGADA con transferencia 400.00, anticipo 1,000.00 y compensado 500.00 (suma = total 1,900.00)
  Y la deuda de la N.º 684 queda PAGADA_TRANSFERENCIA con referencia "Pago en factura N.º X", usuario y hora
  Y el siguiente corte de la empresa no muestra deuda anterior
  Y el 607 declara 400.00 en "Cheque/Transferencia/Depósito" y 1,500.00 en "Otras formas de pago", sin exceder 1,900.00

Escenario: Roja pagada en dinero después de facturar (D-14)
  Dado la factura de la N.º 684 EMITIDA con 400.00 pendientes
  Cuando se registra el pago con efectivo 400.00
  Entonces la factura queda PAGADA y la deuda PAGADA_TRANSFERENCIA en la misma transacción

Escenario: Pago parcial o en exceso (D-14 a)
  Cuando se intenta pagar 300.00 o 500.00 sobre 400.00 pendientes
  Entonces se rechaza (51125 / 51123 o 51124) y ni la factura ni la deuda cambian

Escenario: Deuda ya cobrada en el corte siguiente (D-14 d)
  Dado la liquidación N.º 684 roja, facturada, con 400.00 pendientes
  Cuando se guarda la siguiente liquidación que cobra esa deuda (caso 7)
  Entonces la factura de la N.º 684 suma 400.00 en "Pagado con anticipo" y queda PAGADA
  Y un intento posterior de registrar dinero en esa factura se rechaza con B12
  Y si se anula esa liquidación siguiente, la factura de la N.º 684 vuelve a 400.00 pendientes

Escenario: No se desmarca ni se anula una deuda pagada en factura (D-14 c)
  Dado la deuda de la N.º 684 pagada en la factura N.º X
  Cuando un administrador intenta desmarcarla o anular la liquidación
  Entonces se rechaza con B11 "El pago de esta deuda está registrado en la factura N.º X"

Escenario: El anticipo nunca rebaja la base fiscal
  Entonces en ningún caso cambian subtotal, ITBIS ni total por el anticipo o la compensación

Escenario: Montos manipulados y doble factura
  Cuando el cliente envía un subtotal distinto de los cargos de la liquidación o un ITBIS distinto de 0
  Entonces se rechaza con codigo FACTURA
  Y una segunda factura para la misma liquidación se rechaza

Escenario: Facturas anteriores intactas (V-4)
  Dado una factura de una liquidación formato 1
  Cuando se aplica la 011 y se sincronizan pagos
  Entonces su subtotal, ITBIS, total, efectivo, transferencia y estado no cambian

Escenario: 607 (V-3)
  Entonces "Pagado con anticipo" + "Compensado en liquidación" salen en "Otras formas de pago"
  Y "Transferencia de deuda" sale en "Cheque/Transferencia/Depósito"
  Y para toda factura de liquidación la suma de formas de pago es menor o igual que el total
```

**Escenarios de autorización (Q12):**

```gherkin
Escenario: Anular liquidación (D-15)
  Dado la última liquidación vigente PENDIENTE de una empresa
  Cuando un administrador la anula
  Entonces se anula
  Cuando un Interno sin HOME_ADMINISTRATIVO abre la lista
  Entonces ve el botón Anular deshabilitado con el aviso "Solo un administrador puede anular liquidaciones"
  Y si llama al endpoint recibe 403 y la liquidación no cambia
  Cuando un usuario Cliente o Delivery llama al endpoint
  Entonces recibe 403

Escenario: Consultas de liquidación (D-16)
  Cuando un usuario Cliente o Delivery llama a _Resumida_Lista o _Detallada
  Entonces recibe 403
```

### 15.7 Validaciones del dueño (cerradas 05/12/2026)

- **V-1 ITBIS:** los cargos de envío no llevan ITBIS. Factura de liquidación con ITBIS 0, calculado en el servidor; la liquidación los descuenta sin ITBIS. R10 cerrado. La fórmula y los 7 casos no cambian.
- **V-2 Anticipo:** forma de pago, no descuento. El depósito del anticipo no lleva comprobante fiscal propio.
- **V-3 Mapeo del 607:** aprobado tal como en §15.4.
- **V-4 Facturas viejas:** las de liquidaciones formato 1 no se recalculan.
- **V-5 Textos del PDF de factura:** "Pagado con anticipo", "Compensado en liquidación" y "Transferencia de deuda", aprobados.
- **D-14 (tras el review):** el pago en dinero es 0 o exactamente lo pendiente; si es lo pendiente, salda la deuda en la misma transacción; B11 y B12 como se describen en §15.4.
