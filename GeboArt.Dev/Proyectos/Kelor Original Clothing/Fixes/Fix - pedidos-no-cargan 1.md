---
tags: [kelororiginalclothing.com, qa, devfix]
---
# Fix — Pedidos del cliente no cargan en `/es/pedidos`

- **Fecha**: 2026-11-09
- **Proyecto**: [[kelororiginalclothing.com]] (`Kelor Original Clothing`)
- **Flujo**: `/devfix`
- **Roles**: `backend-dev`, `qa-engineer`, `code-reviewer`

## 1. Análisis de Causa Raíz (RCA)
En la tabla `PEDIDOS_WEB`, la columna `PROVINCIA_ID` es `varchar(20)` y almacena tanto IDs numéricos de provincia (ej. `'54'` en envíos nacionales) como códigos alfanuméricos de zona de delivery (ej. `'SDE'` en pedidos `DELIVERY_PAGADA` como `P65461`).
Las consultas `CD_Pedidos.PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` y `CD_Pedidos.TIENDA_MIS_PEDIDOS_RESUMEN_WEB` (invocadas por `/api/account/orders` y `/api/account/orders/[orderCode]/products`), junto con 4 procedimientos almacenados de consulta de pedidos en `DataBaseMs`, realizaban `JOIN PROVINCIA PR ON PR.CODIGO_ID = P.PROVINCIA_ID`.
Por precedencia de tipos en SQL Server (`int` > `varchar`), el motor intentaba convertir implícitamente `P.PROVINCIA_ID` (`'SDE'`) a `INT`, lanzando `SqlException: Conversion failed when converting the varchar value 'SDE' to data type int.`
El bloque `catch` en `CD_Pedidos.cs` capturaba la excepción y retornaba una lista vacía (`new List<Pedidos>()`), provocando que `/es/pedidos` mostrara 0 pedidos para cualquier cliente con al menos una orden de delivery por zona alfanumérica.

## 2. Parche Mínimo Aplicado

### 2.1 Backend (`D:\GeboArt.Dev\kelororiginalclothing.com\backend`)
- `CapaDatos/CD_Pedidos.cs`:
  - En `PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` y `TIENDA_MIS_PEDIDOS_RESUMEN_WEB`:
    - Se reemplazó `ON PR.CODIGO_ID = P.PROVINCIA_ID` por comparación normalizada en texto:
      `ON LTRIM(RTRIM(ISNULL(CONVERT(varchar(50), PR.CODIGO_ID), ''))) = LTRIM(RTRIM(ISNULL(CONVERT(varchar(50), P.PROVINCIA_ID), '')))`.
    - Se normalizó `ON LTRIM(RTRIM(ISNULL(CONVERT(varchar(50), E.CODIGO_ID), ''))) = LTRIM(RTRIM(ISNULL(CONVERT(varchar(50), P.ESTADO_ID), '')))`.
    - En la proyección de `PROVINCIA`, se añadió fallback a `P.PROVINCIA_ID` cuando `PR.DESCRIPCION` es nulo o vacío (`LTRIM(RTRIM(ISNULL(NULLIF(LTRIM(RTRIM(ISNULL(PR.DESCRIPCION, ''))), ''), ISNULL(P.PROVINCIA_ID, '')))) AS PROVINCIA`).

### 2.2 Base de Datos (`D:\GeboArt.Dev\kelororiginalclothing.com\DataBaseMs`)
- Se actualizaron los procedimientos almacenados con el mismo patrón de `JOIN` seguro (`CONVERT(varchar(50), ...)`):
  - `store procedure/dbo.PEDIDOS_PEDIDO_CONSULTA_ESTADO_FECHA_WEB.StoredProcedure.sql`
  - `store procedure/dbo.PEDIDOS_PEDIDO_CONSULTA_VENDEDOR_ESTADO_FECHA_WEB.StoredProcedure.sql`
  - `store procedure/dbo.PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_WEB.StoredProcedure.sql`
  - `store procedure/dbo.PEDIDOS_PEDIDO_CONSULTA_WEB.StoredProcedure.sql`
  - `store procedure/dbo.PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB.StoredProcedure.sql`
  - `store procedure/dbo.PEDIDOS_PEDIDO_VENDEDOR_ESTADO_CONSULTA_WEB.StoredProcedure.sql`
- Se creó y aplicó en la instancia local la migración:
  - `migrations/2026-11-09_fix_pedidos_provincia_id_varchar_join.sql`

## 3. Pruebas de Regresión y Verificación
- **Test unitario de regresión añadido**:
  - `backend/tests/KelorMVC.Tests/Services/PedidosProvinciaJoinSqlContractTests.cs`
    - `CD_Pedidos_ConsultasDePedidosClienteNoUsanJoinImplicitoIntEnProvinciaId`
    - `DataBaseMs_ProcedimientosDePedidosNoUsanJoinImplicitoIntEnProvinciaId`
- **Verificación contra SQL Server (`db_aa1fe7_kelordevelopment`)**:
  - La consulta de `PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` para el cliente `8492019392` retorna ahora los 6 pedidos (`P65462`, `P65461`, `P65460`, `P65459`, `P65458`, `P65455`) sin error de conversión.
  - Los SPs `PEDIDOS_PEDIDO_CONSULTA_ESTADO_FECHA_WEB`, `PEDIDOS_PEDIDO_CONSULTA_VENDEDOR_ESTADO_FECHA_WEB`, `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_WEB`, `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB` y `PEDIDOS_PEDIDO_VENDEDOR_ESTADO_CONSULTA_WEB` ejecutan sin excepción sobre pedidos con `PROVINCIA_ID = 'SDE'`.

## 4. Validación QA (`qa-engineer`)

### 4.1 Tabla de Verificación

| Criterio / Escenario | Test Asociado | Resultado |
| :--- | :--- | :---: |
| **G1**: `CD_Pedidos` no ejecuta `JOIN` implícito `int = varchar` en `PROVINCIA_ID` ni `ESTADO_ID` en las consultas de pedidos del cliente (`PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` y `TIENDA_MIS_PEDIDOS_RESUMEN_WEB`), aplicando fallback de `PROVINCIA` hacia `P.PROVINCIA_ID` para zonas alfanuméricas (`'SDE'`). | `PedidosProvinciaJoinSqlContractTests.CD_Pedidos_ConsultasDePedidosClienteNoUsanJoinImplicitoIntEnProvinciaId` | **OK** |
| **G2**: Los 6 procedimientos almacenados de pedidos en `DataBaseMs` (`dbo.PEDIDOS_PEDIDO_*.StoredProcedure.sql`) eliminan el `JOIN` directo `ON PR.CODIGO_ID = P.PROVINCIA_ID` y normalizan las comparaciones con `CONVERT(varchar(50), ...)`. | `PedidosProvinciaJoinSqlContractTests.DataBaseMs_ProcedimientosDePedidosNoUsanJoinImplicitoIntEnProvinciaId` | **OK** |
| **G3**: No-regresión de la suite integral de Backend (.NET Framework 4.7.2). | `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (811 passed, 0 failed, 11 skipped de DB real, 1m 01s) | **OK** |
| **G4**: No-regresión de contratos de API de acceso a pedidos y denegación de órdenes en Frontend (Next.js / Jest). | `npm test -- __tests__/services/pedidos-acceso-api-contracts.test.ts __tests__/api/account-orders-denial.test.ts` (2 suites, 9 passed, 0 failed, 2.045s) | **OK** |

### 4.2 Bugs Encontrados
- Ninguno (0 bugs abiertos).

### 4.3 Veredicto Final
- **Veredicto**: **APROBADO**

## 5. Revisión de Código (`code-reviewer`)

### 5.1 Matriz de Auditoría Técnica y Seguridad (OWASP)

| Criterio de Control | Estado | Evidencia Observada |
| :--- | :---: | :--- |
| **Seguridad OWASP (Inyección SQL y Control de Acceso)** | **[VERDE]** | Consultas en `CD_Pedidos.cs` (`PEDIDOS_PEDIDO_CLIENTE_CONSULTA_TIENDA_WEB` y `TIENDA_MIS_PEDIDOS_RESUMEN_WEB`) conservan parametrización estricta (`@CLIENTE_ID`) y guarda previa `string.IsNullOrWhiteSpace(clienteId)`. Los 6 SPs modificados operan exclusivamente con parámetros tipados (`@ESTADO`, `@FECHA`, `@FECHAI`, `@FECHAF`, `@VENDEDOR_ID`). |
| **Blindaje de Secretos y Trazas** | **[VERDE]** | Cero credenciales expuestas en el diff. El bloque `catch` registra únicamente en `Trace.TraceError` sin filtrar stack traces ni estructura SQL hacia el cliente HTTP. |
| **Alcance del Parche Mínimo y Lógica SQL** | **[VERDE]** | Se eliminó la conversión implícita `varchar -> int` reemplazando `ON PR.CODIGO_ID = P.PROVINCIA_ID` por comparación normalizada `CONVERT(varchar(50), ...)` y fallback de descripción hacia `P.PROVINCIA_ID` cuando el código corresponde a una zona alfanumérica (`'SDE'`). |
| **Ejecución Empírica de Pruebas de Regresión** | **[VERDE]** | `PedidosProvinciaJoinSqlContractTests` (`2 passed, 0 failed`, 253 ms) + contratos de acceso/denegación de pedidos en Frontend (`9 passed, 0 failed`, 1.41 s) + suite integral validada en QA (`811 passed`). |

### 5.2 Registro de Hallazgos Bloqueantes
0 hallazgos bloqueantes detectados.

### 5.3 Veredicto de Code Review
- **Veredicto**: **LISTO PARA MERGE** (**APROBADO**)
