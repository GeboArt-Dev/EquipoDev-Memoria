# Fix - Menú lateral no carga al navegar a /Ecommerce (CapaPresentacionAdmin)

**Fecha**: 2026-11-21  
**Rol**: Backend Developer  
**Estado**: Implementado y verificado (Tests en VERDE)  
**Proyecto**: Kelor Original Clothing (`backend/CapaPresentacionAdmin`)

---

## 1. Causa Raíz (RCA en máximo 5 líneas)
Al navegar vía `.ajax-link` hacia `/Ecommerce/**`, `EcommerceController.RenderEcommerceModule` retornaba siempre `View("~/Views/Ecommerce/Ecommerce.cshtml")` en vez de `PartialView`, provocando que el servidor inyectara el documento completo `_Layout.cshtml` dentro de `#main-content`. Dicha respuesta anidaba un segundo menú lateral duplicado con todos los enlaces ocultos (`hidden`) y ejecutaba `Menu.js` por segunda vez, disparando `hideParentsWithoutChildren()` que ocultaba los botones de colapso del menú principal externo. Al refrescar con F5, la petición se hacía como carga completa de página sin fragmentos anidados, por lo que el menú lateral se renderizaba correctamente.

---

## 2. Parche Mínimo Indispensable

### 2.1 `CapaPresentacionAdmin/Controllers/EcommerceController.cs` (Líneas 2367-2374)
- Se detectó petición AJAX vía `Request.IsAjaxRequest() || Request.Headers["X-Requested-With"] == "XMLHttpRequest"`.
- Cuando `esAjax == true`, se retorna `PartialView("~/Views/Ecommerce/Ecommerce.cshtml")`.
- Se conservó la codificación nativa `Windows-1252` sin BOM ni mutaciones a UTF-8.

### 2.2 `CapaPresentacionAdmin/Views/Ecommerce/Ecommerce.cshtml` y `Views/Ecommerce.cshtml`
- Se agregó el condicional estándar del panel administrativo:
  ```razor
  bool esAjax = Request.Headers["X-Requested-With"] == "XMLHttpRequest" || Request.IsAjaxRequest();
  Layout = esAjax ? null : "~/Views/Shared/_Layout.cshtml";
  ```
- Se extrajo `@Html.Partial("~/Views/Ecommerce/_EcommerceScripts.cshtml")` del bloque `@section scripts` para renderizarse directamente al pie del módulo, garantizando su ejecución tanto en navegación AJAX (procesado por jQuery `.load()`) como en carga directa de página (mediante `window.ecommerceWhenJQueryReady`), evitando que `PartialView` descarte las secciones de script.

---

## 3. Test de Regresión Automatizado

**Archivo**: `backend/tests/KelorMVC.Tests/Services/EcommerceMenuNavigationContractTests.cs`
- `EcommerceController_RenderEcommerceModule_DebeRetornarPartialViewEnPeticionesAjax`: Valida que el controlador admita `IsAjaxRequest()` y retorne `PartialView`.
- `EcommerceView_DebeConfigurarLayoutCondicionalSegunAjax`: Valida que las vistas de Ecommerce usen `Layout = esAjax ? null : ...`.
- `EcommerceView_NoDebeUsarSectionScriptsIncompatibleConPartialView`: Valida que no se use `@section scripts` y se incluyan los scripts compatibles con vistas parciales.

Resultado previo (RED): 3 pruebas fallidas.  
Resultado posterior (GREEN): 3 pruebas aprobadas (100% pass) en 203 ms.
Pruebas de codificación ADR 012 (`Admin_EcommerceController_ConservaWindows1252`): 100% pass.

---

## 4. Auditoría de Código y Seguridad (Code Reviewer)

- **OWASP & Manipulación de Cabeceras**: Evaluado. Request.Headers["X-Requested-With"] se analiza mediante comparación estricta insensible a mayúsculas contra "XMLHttpRequest". Sin riesgo de inyección ni manipulación maliciosa de cabeceras.
- **Control de Acceso / Auth Bypass**: Blindado. ResolveAuthenticatedSessionUser() se ejecuta al inicio de RenderEcommerceModule antes de cualquier bifurcación de vista. Si la sesión es inválida o nula, redirige de inmediato a Acceso/Index.
- **Validación de Entradas**: Mantenida. El parámetro module se procesa con NormalizeText y validación de lista blanca ("configuraciones", "contenido", "idioma").
- **Codificación Windows-1252 sin BOM (ADR 012)**: Verificada por análisis de encabezados binarios. 0 BOM UTF-8 detectado en los archivos modificados. Prueba de contrato Admin_EcommerceController_ConservaWindows1252 pasando al 100%.
- **Ejecución de Tests Automatizados**: 814 tests en verde (0 fallos, 11 skipped intencionales) en la suite global. 3/3 tests aprobados en EcommerceMenuNavigationContractTests.

**Hallazgos Bloqueantes**: 0 hallazgos bloqueantes detectados.

**Veredicto Final**: **LISTO PARA MERGE** [APROBADO]
