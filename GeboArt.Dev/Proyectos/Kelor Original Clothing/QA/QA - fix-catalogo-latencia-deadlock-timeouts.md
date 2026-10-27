---
tags: [kelor, qa]
origen: "docs/qa/fix-catalogo-latencia-deadlock-timeouts.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Informe de Aseguramiento de Calidad (QA)

- **Fix**: `fix-catalogo-latencia-deadlock-timeouts`
- **Fecha**: 2026-10-21
- **Responsable**: QA Engineer
- **Modo**: Remediación directa (Dev -> QA -> Reviewer)
- **Alcance**: Erradicación del deadlock sincrónico en backend (IIS/ASP.NET) y fijación de timeouts defensivos estrictos (3500ms) en frontend para catálogo.

---

## 1. Resumen de Verificación y Análisis

Se validó el parche técnico implementado para solucionar la lentitud extrema reportada en la carga del catálogo (2.1 minutos / 120 segundos).

El problema se originaba por:
1. **Deadlock en Backend (`AspNetSynchronizationContext`)**: Métodos como `PRODUCTO_SIZE_CONSULTA_WEB`, `PRODUCTO_SIZE_CONSULTA_ACTIVO_WEB`, `PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB`, `PRODUCTO_COLOR_CONSULTA_WEB` y `TIENDA_PRODUCTO_COLORES_BUSCAR_WEB_V2` invocaban tareas asíncronas con `.GetAwaiter().GetResult()` en el hilo principal del request de ASP.NET, congelando el pool de hilos hasta el timeout del servidor (120 s).
2. **Timeouts permisivos y llamadas no acotadas en Frontend**: `LOCAL_LEGACY_TIMEOUT_MS` en `api.ts` permitía esperas de hasta 120 s para llamadas legadas sin timeout explícito, y `fetchCatalogSizeFilterOptions` en `CatalogPageServer.tsx` carecía de límite defensivo con fallback.

La solución técnica corrigió los métodos a `async Task<JsonResult>` con `ConfigureAwait(false)` en backend, suprimió el fallback de 120 s en `api.ts`, estableció `CATALOG_TIMEOUT_MS = 3500` ms para consultas de catálogo, y protegió el Server Component `CatalogPageServer` con `resolveCatalogSizeFilterOptions` utilizando `Promise.race` a 3500 ms con fallback a array vacío.

---

## 2. Matriz de Criterios de Aceptación vs Resultado de Pruebas

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| **Criterio 1 (Backend Anti-Deadlock)**: Los endpoints de consulta de tallas y colores de catálogo deben ser puramente asíncronos (`Task<JsonResult>`) y no bloquear sincrónicamente el hilo de ASP.NET | `KelorMVC.Tests.Services.DualVerbsAndCompositeProductTests.ProductosController_CatalogoMetodos_SonAsincronosTaskJsonResult` | **OK** |
| **Criterio 2 (Backend Verbos Duales)**: Los controladores de catálogo y productos deben responder tanto a solicitudes HTTP GET como POST sin regresiones | `KelorMVC.Tests.Services.DualVerbsAndCompositeProductTests.Controllers_VerbosLecturaCatalogo_SoportanGetYPost` | **OK** |
| **Criterio 3 (Frontend Timeout Catálogo)**: Las consultas `fetchCatalogoSizeActivo`, `fetchOfertaPaginaProductos` y `fetchCatalogoColorActivo` deben abortarse si demoran más de 3500 ms | `catalog-performance-regression.test.ts` -> *"catalogoApi.fetchCatalogoSizeActivo enforces a 3500ms timeout"*, *"catalogoApi.fetchOfertaPaginaProductos enforces a 3500ms timeout"*, *"catalogoApi.fetchCatalogoColorActivo enforces a 3500ms timeout"* | **OK** |
| **Criterio 4 (Frontend Degradación Segura)**: La obtención de opciones de filtro por talla debe degradar a lista vacía `[]` de forma graciosa ante timeout, latencia colgada o rechazo de red sin romper el renderizado | `catalog-performance-regression.test.ts` -> *"fetchCatalogSizeFilterOptions recovers gracefully with empty array if API rejects or times out"*, *"resolveCatalogSizeFilterOptions resolves within defensive timeout when fetch hangs"*, *"resolveCatalogSizeFilterOptions handles fetch rejection safely"* | **OK** |
| **Criterio 5 (Frontend Caso Feliz Catálogo)**: Ante respuestas oportunas del backend, las opciones de talla se analizan y proyectan correctamente para los filtros del catálogo | `catalog-performance-regression.test.ts` -> *"fetchCatalogSizeFilterOptions returns parsed options on API success"*, *"resolveCatalogSizeFilterOptions resolves successfully when options return quickly"* | **OK** |

---

## 3. Auditoría de Pruebas Automatizadas

### 3.1 Suite de Pruebas Backend (.NET Framework 4.7.2 / MSTest)
- **Comando**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Total Pruebas**: 17 pasadas / 0 fallidas (100% de éxito).
- **Duración**: 421 ms.
- **Validaciones Clave**:
  - `ProductosController_CatalogoMetodos_SonAsincronosTaskJsonResult`: Valida que `PRODUCTO_SIZE_CONSULTA_WEB`, `PRODUCTO_SIZE_CONSULTA_ACTIVO_WEB`, `PRODUCTO_COLOR_CONSULTA_ACTIVO_WEB`, `PRODUCTO_COLOR_CONSULTA_WEB` y `TIENDA_PRODUCTO_COLORES_BUSCAR_WEB_V2` retornen `Task<JsonResult>`.
  - `Controllers_VerbosLecturaCatalogo_SoportanGetYPost`: Valida que los 19 métodos de `ProductosController`, 6 de `TiendaController` y 4 de `CarritoController` mantengan compatibilidad dual GET/POST.

### 3.2 Chequeo Estático de Tipos Frontend (TypeScript)
- **Comando**: `npx tsc --noEmit` en `frontend/`
- **Resultado**: Código de salida 0 (0 errores de tipado).

### 3.3 Suite de Regresión y Pruebas Frontend (Jest / React Testing Library)
- **Comando**: `npm test` en `frontend/`
- **Total Test Suites**: 42 pasadas / 42 total.
- **Total Pruebas**: 161 pasadas / 161 total (100% de éxito).
- **Suite específica de regresión**: `__tests__/services/catalog-performance-regression.test.ts` (9 tests ejecutados y aprobados en 1.559 s).

---

## 4. Bugs Encontrados

- **Ninguno detectado**. Los tests de regresión cubren los casos felices y casos límite de timeout/red inestable sin fugas de excepciones no controladas.

---

## 5. Veredicto Final

# **APROBADO**

---
Proyecto: [[KOC]]
