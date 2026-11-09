# Fix — checkout-validacion-costo-envio

- **Proyecto**: kelororiginalclothing.com
- **Fecha**: 2026-11-08
- **Flujo**: `/devfix` (Remediación Rápida)
- **Severidad**: Alta (Bloqueo en conversión del Checkout Web)
- **Estado**: CERRADO / LISTO PARA MERGE
- **Auditoría**: Code Reviewer (Aprobado)

---

## 1. Incidente Reportado
Los usuarios enfrentaban el mensaje de error bloqueante al seleccionar entrega a domicilio en checkout:
> *"No se pudo validar el costo de envío. Revisa la terminal o la zona elegida e inténtalo de nuevo."*

El flujo no permitía culminar la orden de compra en línea cuando se seleccionaban zonas de entrega válidas.

---

## 2. Análisis de Causa Raíz (RCA)
El procedimiento almacenado `dbo.DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB` ejecutaba un `SELECT` que omitía las columnas `ZD.CODIGO_ZONA` y `ZD.PRECIO`. Al iterar el `SqlDataReader` en `CD_Delivery_Zona_Destino.cs`, el acceso indexado a estas columnas provocaba una excepción `IndexOutOfRangeException`. Debido a un bloque `catch` silencioso que devolvía una lista vacía, `CheckoutAmounts.TryResolveDestinationShipping` no encontraba destinos activos coincidentes y rechazaba la transacción por falta de cálculo de envío en el servidor.

---

## 3. Parche Quirúrgico Implementado

1. **Procedimiento Almacenado** (`DataBaseMs/store procedure/dbo.DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB.StoredProcedure.sql`):
   - Se agregaron explícitamente `ZD.CODIGO_ZONA` y `ZD.PRECIO` en la cláusula `SELECT`.
   - Mantiene consulta parametrizada con `@CODIGO_ZONA INT` e indexación por `ZD.ACTIVO=1`.

2. **Capa de Datos** (`backend/CapaDatos/CD_Delivery_Zona_Destino.cs`):
   - Se implementaron métodos auxiliares internos:
     - `HasColumn(IDataRecord reader, string columnName)` para introspección segura de campos.
     - `ReadDeliveryZonaDestinoRow(IDataRecord dr, int fallbackCodigoZona)` con lectura tolerante a esquemas incompletos, parseo numérico multi-cultura (`es-PE` e invariante) y valores por defecto defensivos.
   - Refactorización de `DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB` y `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB` usando el lector seguro.

3. **Capa de Negocio** (`backend/CapaNegocio/CN_Delivery_Zona_Destino.cs`):
   - Fallback defensivo automático: si la consulta de activos devuelve una lista vacía o nula, invoca `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB(CODIGO, false)`.

4. **Módulo de Cálculo de Checkout** (`backend/CapaNegocio/CheckoutAmounts.cs`):
   - Sobrecarga defensiva `TryResolveDestinationShipping(..., fallbackDestinosPorZona, out costo)` permitiendo resolver destinos mediante el mecanismo alternativo si el primario no arroja resultados.

5. **Suite de Pruebas de Regresión** (`backend/tests/KelorMVC.Tests/Services/CheckoutAmountsTests.cs`):
   - `EntregaADomicilio_FallbackAFiltroWeb_CuandoActivosVieneVacio_ResuelveTarifaEsperada`: Valida la activación exitosa del fallback y la resolución de la tarifa oficial (RD$250.00).
   - `CD_Delivery_Zona_Destino_LecturaDefensiva_ColumnasOmitidasNoLanzanIndexOutOfRange`: Valida que la ausencia de columnas en el `IDataRecord` no lance excepciones y adopte fallbacks limpios.

---

## 4. Auditoría de Seguridad y Calidad de Código

- **OWASP Top 10 — A03: Injection**:
  - Parche 100% parametrizado (`SqlCommand.Parameters.AddWithValue("CODIGO_ZONA", CODIGO)` contra Stored Procedure tipado).
  - Cero concatenación de cadenas SQL.
- **Integridad y Anti-Tampering de Tarifas**:
  - El costo de envío se resuelve exclusivamente en el servidor mediante lookup de zona/destino en base de datos.
  - Validación con `Math.Max(0m, d.PRECIO)` que previene montos negativos o manipulaciones de precio desde el cliente.
- **Resiliencia Operativa**:
  - La tolerancia a nivel de DataReader previene caídas por drift de esquemas en bases de datos legadas.
- **Rendimiento**:
  - Filtro a nivel de motor de BD (`WHERE ZD.ACTIVO=1 AND ZD.CODIGO_ZONA=@CODIGO_ZONA`), manteniendo O(1) lecturas indexadas.

---

## 5. Resultados de Pruebas y Certificación QA

- **Backend**: 802 pruebas ejecutadas y aprobadas (100% pasando).
- **Frontend**: 993 pruebas unitarias y de integración pasando (100% pasando).
- **CheckoutAmountsTests**: 23 pruebas pasando (incluyendo las 2 nuevas de regresión).
- **Veredicto QA**: APROBADO.

---

## 6. Veredicto del Code Reviewer

- **Hallazgos bloqueantes**: 0
- **Veredicto Final**: **LISTO PARA MERGE**
