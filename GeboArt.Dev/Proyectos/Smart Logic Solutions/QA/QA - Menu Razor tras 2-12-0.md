---
tags: [Smart Logic Solutions, qa]
---
# QA - Menú Razor tras 2.12.0

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #132 · rama `fix/132-menu-razor` (sin commit) · parche 2.12.1

| Criterio | Test asociado | Resultado |
|---|---|---|
| Línea 93 corregida mínimamente y lógica del menú intacta (Cierre Caja solo a Interno con CIERRE_CAJA o HOME_ADMINISTRATIVO) | Revisión del diff: el bloque Interno abre en L13 y cierra en L186; L93 queda dentro, así que quitar la comprobación repetida es equivalente. `Test_Razor132_MenuCorregido_SinArrobaDentroDelBloque` y `Test_Cierre031_S2` actualizado | OK |
| Las vistas compilan de verdad | `aspnet_compiler -v /` sobre copia en D:\QA132tmp: corregido exit 0; con `@if` reintroducido falla con `ASPPARSE Unexpected "if" keyword after "@"` (L93) | OK |
| La prueba detecta errores de parseo | Controles `Parser_DetectaIfConArroba` y `Parser_AceptaIfSinArroba` en verde; el dev verificó la mutación (3 fallos con el menú roto) y `aspnet_compiler` confirma el mismo error | OK |
| Sin falsos positivos en las 75 vistas | `TodasLasVistas_SinErroresDeParseo` en verde; además `aspnet_compiler` de toda la app exit 0 | OK |
| Registro en CI | `Razor132_CI_ListaLosTests`: archivo en `WhatsAppUnitTests.cs` y en el workflow, con referencias `System.Web.Razor.dll` y `System.Web.WebPages.Razor.dll`. Ambas DLL son referencia del csproj (paquetes NuGet restaurados) y se copian a `Tests/bin` | OK |
| Ejecución completa | MSBuild Release exit 0; csc como en el CI y ejecución: 2076 aprobadas, 0 fallidas (README dice 2076); node con las carpetas del workflow: 533 aprobadas, 0 fallidas | OK |
| Nota 2.12.1 y README | `Notas_Version.js` 2.12.1 (Corregido, Interno, con "Dónde:"); `validar-nota` sobre el texto de la nota: válida; README con versión y recuento; ningún test fija la versión | OK |
| Mismo patrón en otras vistas | El parser Razor de las 75 vistas y el `aspnet_compiler` global no encuentran más errores | OK |

## Bugs
Ninguno.

## Observaciones (no bloqueantes)
- `validar-nota` sobre el `.js` completo da 701 infracciones porque analiza código, no texto de nota; se validó el texto de la nota extraída (válida).
- No se probó con IIS Express y sesión real (requiere BD con migraciones); la compilación de vistas cubre la causa raíz.
- Temporal en `D:\QA132tmp` (copias de compilación), eliminable por el dueño.

## Veredicto: **APROBADO**
