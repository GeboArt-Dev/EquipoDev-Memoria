---
tags: [kelororiginalclothing.com, qa]
---

# QA - login-logo-dark
[[Kelor Original Clothing]]

## Tabla de verificación
| Criterio Gherkin | Test Asociado | Resultado (OK / FALLA) |
|---|---|---|
| Dado que un usuario accede al login del backend administrativo (`Acceso/Index.cshtml`), la vista debe renderizar `logo_dark_kelor.svg` mediante `@Url.Content` y no invocar `LogoKelor.webp` | `KelorMVC.Tests.Services.BackendLoginLogoTests.BackendLogin_DebeUsarLogoDarkKelorSvg` | **OK** |
| El asset vectorial `logo_dark_kelor.svg` debe residir físicamente en `CapaPresentacionAdmin/Imagenes/` con tamaño superior a cero bytes | `KelorMVC.Tests.Services.BackendLoginLogoTests.BackendLogin_ArchivoLogoDarkKelorSvgExisteEnImagenes` | **OK** |
| El asset histórico `LogoKelor.webp` debe preservarse intacto en el disco y su consumo en `_Layout.cshtml` y comprobantes debe mantenerse sin alteraciones | `KelorMVC.Tests.Services.BackendLoginLogoTests.Backend_PreservaLogoKelorWebpParaOtrasVistas` | **OK** |
| El archivo de proyecto `CapaPresentacionAdmin.csproj` debe declarar ambos activos (`logo_dark_kelor.svg` y `LogoKelor.webp`) con directiva de compilación `<Content Include="..." />` | `KelorMVC.Tests.Services.BackendLoginLogoTests.Backend_CsprojDebeIncluirAmbosLogosComoContent` | **OK** |
| El archivo `.gitignore` del backend debe incluir la excepción explícita `!/CapaPresentacionAdmin/Imagenes/logo_dark_kelor.svg` para permitir el rastreo y versionado del SVG en Git | `KelorMVC.Tests.Services.BackendLoginLogoTests.Backend_GitignoreExcluyeLogoDarkKelorSvg` | **OK** |
| La suite completa de seguridad, limitador de intentos y controladores de acceso (`Acceso`) debe ejecutar limpiamente sin regresiones | Suite de regresión `FullyQualifiedName~Acceso` (127 pruebas unitarias e integración) | **OK** |
| La solución web administrativa `CapaPresentacionAdmin.csproj` debe compilar sin errores con el toolset MSBuild VS 2022 | MSBuild compilation (`Configuration=Debug`) | **OK** (0 Errores, 22 Advertencias preexistentes) |

## Verificación de Versionado en Control de Fuentes (Git)
- **Regla `.gitignore`**: Modificada de `/CapaPresentacionAdmin/Imagenes` a `/CapaPresentacionAdmin/Imagenes/*` con excepción explícita `!/CapaPresentacionAdmin/Imagenes/logo_dark_kelor.svg`.
- **Estado Git**: Se comprobó con `git status` que `CapaPresentacionAdmin/Imagenes/logo_dark_kelor.svg` figura activamente en la sección **Untracked files**, garantizando que el archivo sea incorporado al repositorio y no se pierda en despliegues automatizados (CI/CD / MSDeploy).

## Calidad Visual (Visual Definition of Done)
- **Renderizado e Iconografía**: Se incorpora el isotipo vectorial SVG oscuro `logo_dark_kelor.svg` optimizado para fondos claros/intermedios del formulario de acceso.
- **Responsividad y Accesibilidad**: Conserva la clase CSS `logo-login img-fluid`, centrado en grid Bootstrap y texto alternativo descriptivo `alt="Logo KELOR"` (WCAG 2.1 AA).
- **Aislamiento**: Ninguna otra vista, reporte ni el layout maestro del backend fue impactado indebidamente.

## Bugs encontrados
- **Total de defectos**: 0 (el hallazgo de omisión en gitignore fue subsanado satisfactoriamente por backend-dev y verificado).

## Veredicto final binario
**APROBADO**
