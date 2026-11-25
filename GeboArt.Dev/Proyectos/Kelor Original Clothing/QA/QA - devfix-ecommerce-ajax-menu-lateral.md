---
tags: [kelororiginalclothing.com, qa]
---

# QA - Corrección de Navegación AJAX y Preservación de Menú Lateral en Módulo Ecommerce (`devfix-ecommerce-ajax-menu-lateral`)

Proyecto: [[kelororiginalclothing.com]]  
Módulo: CapaPresentacionAdmin / Ecommerce (`EcommerceController.cs`, `Ecommerce.cshtml`)  
Fecha de Ejecución: 2026-11-21  
Responsable: QA Engineer  

---

## 1. Alcance de la Certificación

Auditoría técnica de control de calidad y ejecución de suites de no-regresión para validar la solución al defecto de desaparición del menú lateral en el Backend / Panel Administrativo (Frontend for Backend):
- **Defecto**: Al acceder a cualquier subruta de `/Ecommerce/**` mediante navegación interna con `.ajax-link`, el menú lateral desaparecía por completo y solo se restauraba tras recargar con F5.
- **Causa Raíz (RCA)**: `EcommerceController.RenderEcommerceModule` retornaba incondicionalmente un `View("~/Views/Ecommerce/Ecommerce.cshtml")` con layout completo (`_Layout.cshtml`), anidando un segundo `<div id="layoutSidenav">` con enlaces ocultos (`hidden`) dentro de `#main-content` y disparando nuevamente `Menu.js`, lo que colapsaba y ocultaba las secciones padre del sidebar.
- **Corrección**:
  1. `EcommerceController.RenderEcommerceModule`: Valida si la solicitud es AJAX (`Request.IsAjaxRequest()` o cabecera `X-Requested-With: XMLHttpRequest`) para retornar `PartialView("~/Views/Ecommerce/Ecommerce.cshtml")`, reservando `View(...)` para accesos directos por URL (F5).
  2. `Ecommerce.cshtml` (en `Views/Ecommerce/Ecommerce.cshtml` y fallback en `Views/Ecommerce.cshtml`): Asigna `Layout = esAjax ? null : "~/Views/Shared/_Layout.cshtml";` y sustituye `@section scripts` por la inclusión directa `@Html.Partial("~/Views/Ecommerce/_EcommerceScripts.cshtml")`, dado que `PartialView` descarta secciones de scripts Razor.
  3. Preservación estricta de codificación Windows-1252 (CP1252 / ADR 012) sin corrupción ni marcas UTF-8 BOM.

---

## 2. Matriz de Verificación de Criterios (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Navegación AJAX en Módulo Ecommerce (Caso Feliz)**<br>Dado un usuario administrador navegando con `.ajax-link` hacia `/Ecommerce/**`<br>Cuando se procesa la solicitud asíncrona en `EcommerceController`<br>Entonces el controlador retorna `PartialView` y la vista establece `Layout = null`, evitando la duplicación del layout maestro y manteniendo el menú lateral visible e interactivo. | `EcommerceMenuNavigationContractTests.EcommerceController_RenderEcommerceModule_DebeRetornarPartialViewEnPeticionesAjax` | **OK** |
| **Carga Directa por URL / F5 (Caso Límite 1)**<br>Dado un usuario accediendo directamente vía URL del navegador o refrescando con F5 en `/Ecommerce/Ecommerce_Configuraciones`<br>Cuando la petición no incluye cabeceras AJAX (`X-Requested-With`)<br>Entonces el controlador y la vista resuelven el layout maestro completo (`~/Views/Shared/_Layout.cshtml`), renderizando el contenedor principal y el sidebar desde la raíz. | `EcommerceMenuNavigationContractTests.EcommerceView_DebeConfigurarLayoutCondicionalSegunAjax` | **OK** |
| **Compatibilidad de Scripts con PartialView (Caso Límite 2)**<br>Dado el renderizado asíncrono vía `PartialView`<br>Cuando se incluye la vista de Ecommerce<br>Entonces no debe emplear `@section scripts` (incompatible con vistas parciales) e incluye `_EcommerceScripts.cshtml` de forma directa para evitar fallos de ejecución en cliente. | `EcommerceMenuNavigationContractTests.EcommerceView_NoDebeUsarSectionScriptsIncompatibleConPartialView` | **OK** |
| **Preservación de Codificación Windows-1252 (ADR 012)**<br>Dado los archivos modificados en C# y CSHTML de `CapaPresentacionAdmin`<br>Cuando se analiza la estructura de bytes en disco<br>Entonces se conservan sin marca UTF-8 BOM y con codificación ANSI / CP1252 intacta. | Inspección de firmas binarias de cabecera (`UTF8-BOM: false`, `CP1252 valid`) | **OK** |
| **Integridad de Compilación Backend**<br>Dado el proyecto `CapaPresentacionAdmin.csproj`<br>Cuando se compila con MSBuild en configuración `Debug`<br>Entonces compila limpiamente con 0 errores. | `MSBuild CapaPresentacionAdmin.csproj /p:Configuration=Debug` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

- **Layout y App Shell**: La navegación asíncrona dentro de `#main-content` no altera ni duplica el marco exterior (`#layoutSidenav`, `#layoutSidenav_nav`, `#layoutSidenav_content`), manteniendo intacta la jerarquía del menú lateral.
- **Estados Activos e Iconografía**: Se preserva la activación y despliegue del menú acordeón correspondiente sin colapso espurio de nodos padre por reejecución de selectores de `Menu.js`.
- **5 Estados de Interfaz**: Contenedor modal y módulos de idiomas, contenido y configuración conservan sus estados de carga y modales interactivos a través de `_EcommerceModals.cshtml` y `_EcommerceScripts.cshtml`.

---

## 4. Ejecución de la Suite de Pruebas Automatizadas

### Suite de Contrato Focalizada (`EcommerceMenuNavigationContractTests`)
- **Comando**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj --filter "FullyQualifiedName~EcommerceMenuNavigationContractTests"`
- **Resultados**:
  - `EcommerceController_RenderEcommerceModule_DebeRetornarPartialViewEnPeticionesAjax`: **Passed (6 ms)**
  - `EcommerceView_DebeConfigurarLayoutCondicionalSegunAjax`: **Passed (< 1 ms)**
  - `EcommerceView_NoDebeUsarSectionScriptsIncompatibleConPartialView`: **Passed (< 1 ms)**
  - Total: **3 pruebas pasadas de 3 (100% éxito)**

### Suite Global Backend (`KelorMVC.Tests`)
- **Comando**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultados**:
  - Total de Pruebas: **825**
  - Pasadas: **814**
  - Falladas: **0**
  - Omitidas (Tests de SP reales en BD): **11**
  - Tiempo de ejecución: **1 m 5 s**
  - Estado: **PASSED (Cero regresiones colaterales)**

### Compilación MSBuild (`CapaPresentacionAdmin.csproj`)
- **Comando**: `MSBuild backend\CapaPresentacionAdmin\CapaPresentacionAdmin.csproj /p:Configuration=Debug`
- **Resultado**: **Compilación exitosa (0 Errores)**

---

## 5. Registro de Bugs Encontrados

- **Bugs Encontrados Durante Validación**: **0**

---

## 6. Veredicto Final

**APROBADO**
