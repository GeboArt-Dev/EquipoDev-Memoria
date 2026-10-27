---
tags: [kelor, fix]
origen: "docs/fixes/fix-catalogo-deadlock-timeouts.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Latencia y Deadlock en Catalogo

- **Fecha**: 2026-10-21
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
En `ProductosController.cs`, métodos como `PRODUCTO_SIZE_CONSULTA_WEB` ejecutaban `.GetAwaiter().GetResult()` síncronamente sobre tareas asíncronas bajo `AspNetSynchronizationContext`, causando un interbloqueo (deadlock) que congelaba la solicitud por 120s. En el frontend, `LOCAL_LEGACY_TIMEOUT_MS = 120000` y la ausencia de timeout en `fetchCatalogSizeFilterOptions()` retenían el render SSR de Next.js por 2.1 minutos hasta expirar.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaPresentacionTienda/Controllers/ProductosController.cs`: Transformación de 5 métodos de catálogo en acciones asíncronas nativas `async Task<JsonResult>` con `await`.
  - `backend/CapaNegocio/CN_Producto_Color.cs` y `CN_Producto_Size.cs`: Incorporación de `ConfigureAwait(false)` en llamadas a capa de datos.
  - `backend/CapaNegocio/CN_Tienda_Productos.cs`: Aislamiento en `Task.Run` con fallback defensivo para consultas secundarias de catálogo.
  - `frontend/src/services/api.ts`: Eliminación del default de 120s en `LOCAL_LEGACY_TIMEOUT_MS` y aplicación de `CATALOG_TIMEOUT_MS = 3500` a todas las consultas de catálogo.
  - `frontend/components/catalog/CatalogPageServer.tsx`: Encapsulación de `fetchCatalogSizeFilterOptions()` en `resolveCatalogSizeFilterOptions()` con timeout defensivo `Promise.race` de 3500 ms y degradación a `[]`.
  - `frontend/src/services/productService.ts`: Exportación de `clearSizeCatalogMemoryCache()` para aislamiento de pruebas.
  - `README.md`: Documentación de la remediación y actualización de la tabla técnica.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/services/catalog-performance-regression.test.ts` y `backend/tests/KelorMVC.Tests/Services/DualVerbsAndCompositeProductTests.cs`
- **Comprobación**: Valida que los métodos del controlador backend sean `Task<JsonResult>`, que las peticiones frontend aborten a los 3500 ms y que el render de catálogo degrade de forma segura sin congelarse ante demoras del backend.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (17/17 OK) y `npm test` en frontend (42 suites, 161 tests OK, `npx tsc --noEmit` 0 errores)
- **Resultado**: APROBADO (0 fallos, suite íntegra en verde)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (OWASP mitigado contra DoS por agotamiento de hilos y bloqueos de SSR)

---
Proyecto: [[KOC]]
