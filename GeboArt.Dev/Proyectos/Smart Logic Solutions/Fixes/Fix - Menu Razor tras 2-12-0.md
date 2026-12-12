---
tags: [Smart Logic Solutions, fix]
---
# Fix - Menú Razor tras 2.12.0

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Issue #132, rama `fix/132-menu-razor`, parche 2.12.1 (sin commit ni push todavía).

## RCA
- Síntoma: «Runtime Error» en todas las páginas autenticadas de staging tras fusionar el #131 (2.12.0). Producción no afectada.
- Causa: `Views/Shared/_Menu.cshtml:93` tenía `@if (tipoUsuario == "Interno" && (...))` dentro del bloque de código abierto por `if (tipoUsuario == "Interno") {` (línea 13). Razor: `Unexpected "if" keyword after "@"`.
- Por qué el CI no lo vio: MSBuild no compila las vistas `.cshtml` (se compilan en tiempo de ejecución en IIS).

## Corrección
- Línea 93: `if (permisos.CIERRE_CAJA || permisos.HOME_ADMINISTRATIVO)` sin `@` y sin repetir la comprobación Interno (ya la cumple el bloque contenedor).
- Llaves y marcado (líneas 94-117) revisados: el `<a>` y el `<div>` anidados en código son válidos (cada bloque tiene etiqueta raíz de HTML).

## Pruebas
- Nuevo `Tests/Vistas/VistasRazorTests.cs` (`EjecutarPruebasVistasRazor`): analiza las 75 vistas con `MvcWebPageRazorHost` + `RazorTemplateEngine` (System.Web.Razor 3.3.0) y falla ante cualquier error de parseo; incluye casos de control (parser rechaza `@if` anidado, acepta `if`).
- Registrado en `Tests/WhatsAppUnitTests.cs` y en `.github/workflows/backend-iis-deploy.yml` (fuente más referencias `System.Web.Razor.dll` y `System.Web.WebPages.Razor.dll`).
- Con el `_Menu.cshtml` roto: 3 fallos (incluido `Shared/_Menu.cshtml (93,22)`); con el corregido: 2076 de C# aprobadas, 0 fallidas; 533 de JS aprobadas.
- Falsos positivos: ninguno; las 74 vistas restantes parsean sin errores.
- Se actualizó `Test_Cierre031_S2_FacturaReporte_Y_Menu`, que buscaba el texto antiguo de la condición.
- Verificación adicional: `aspnet_compiler -v /` sobre `CapaPresentacionAdmin` falla con el menú roto (ASPPARSE línea 93) y compila limpio con el corregido.
- Prueba real con IIS Express y sesión: no realizada (requiere base de datos con migraciones y usuario de prueba).

## Novedades
- `Notas_Version.js` 2.12.1 (Corregido, Interno). `Tutor.js` sin cambios (el aviso no cambia). README: registro y 2076 pruebas.

## Revisión y QA
- QA APROBADO y revisión APROBADA.
- Tres menores corregidos: (1) el control del error en `VistasRazorTests.cs` ahora exige «Unexpected "if" keyword» y la línea esperada; (2) la prueba S2/S3 usa expresión regular tolerante a sangría y saltos de línea; (3) la novedad 2.12.1 pasa a «Mejorado, todo el sistema» (sin `para`), validada con `validar-nota.mjs`.
- Hallazgo Importante del revisor, pendiente como issue aparte: el test solo detecta errores de sintaxis. Propuesta: compilar las vistas en el CI con `aspnet_compiler` o `MvcBuildViews` y añadir un smoke test con sesión.
- Re-ejecución: 2076 de C# aprobadas, 0 fallidas; node de Tests/Notas y Tests/CierreCaja en verde.
