# Fix — login-logo-dark

- **Proyecto**: kelororiginalclothing.com
- **Fecha**: 2026-11-09
- **Flujo**: /fix (Remediación de Assets / Branding Backend)
- **Severidad**: Menor (Ajuste Visual de Identidad Corporativa en Login Backend)
- **Rol**: backend-dev
- **Estado**: COMPLETADO (100% Tests Pass - Listo para QA)

---

## 1. Requerimiento

El dueño del producto solicitó la siguiente actualización:
> *"En el login del backend se debe utilizar el logo logo_dark_kelor.svg - el otro debe permanecer porque se utiliza para otras cosas."*

### Regla Inviolable:
El logo anterior (`LogoKelor.webp` / `LogoKelor_Etiqueta.jpg`) **NO debe eliminarse ni modificarse** en las demás secciones, plantillas de impresión, comprobantes ni pantallas del sistema donde se utiliza activamente.

---

## 2. Inspección Técnica

1. **Punto de Entrada del Login Backend**:
   - Controlador: `backend/CapaPresentacionAdmin/Controllers/AccesoController.cs` (Acción `Index()`).
   - Vista Razor: `backend/CapaPresentacionAdmin/Views/Acceso/Index.cshtml`.
   - La vista referenciaba previamente: `<img src="/Imagenes/LogoKelor.webp" alt="Logo KELOR" class="logo-login img-fluid" />`.

2. **Existencia y Estado de Assets en Disco**:
   - `backend/CapaPresentacionAdmin/Imagenes/logo_dark_kelor.svg`: Presente (88,446 bytes).
   - `backend/CapaPresentacionAdmin/Imagenes/LogoKelor.webp`: Presente (38,146 bytes).

3. **Configuración de Proyecto ASP.NET MVC**:
   - En `backend/CapaPresentacionAdmin/CapaPresentacionAdmin.csproj`, `logo_dark_kelor.svg` no estaba registrado como elemento `<Content Include="..." />`.
   - Para garantizar que el archivo sea empaquetado y publicado correctamente por MSBuild/IIS, era imperativo incluirlo explícitamente en el `.csproj`.

---

## 3. Implementación Realizada

1. **Actualización de la Vista de Login**:
   - Archivo: `backend/CapaPresentacionAdmin/Views/Acceso/Index.cshtml`
   - Se reemplazó la ruta estática por la resolución estándar con helper Razor:
     ```html
     <img src="@Url.Content("~/Imagenes/logo_dark_kelor.svg")" alt="Logo KELOR" class="logo-login img-fluid" />
     ```
   - Esto asegura compatibilidad tanto en entornos de raíz (`/`) como en subsitios/directorios virtuales de IIS.

2. **Inclusión en el Archivo de Proyecto (`.csproj`) y Desbloqueo en `.gitignore`**:
   - Archivo: `backend/CapaPresentacionAdmin/CapaPresentacionAdmin.csproj`
   - Se agregó:
     ```xml
     <Content Include="Imagenes\logo_dark_kelor.svg" />
     ```
   - Se mantuvo intacto `<Content Include="Imagenes\LogoKelor.webp" />`.
   - Archivo: `backend/.gitignore`
   - Se reemplazó la regla bloqueante `/CapaPresentacionAdmin/Imagenes` por:
     ```gitignore
     /CapaPresentacionAdmin/Imagenes/*
     !/CapaPresentacionAdmin/Imagenes/logo_dark_kelor.svg
     ```
   - Esto permite que git versione `logo_dark_kelor.svg` evitando fallos 404 en clones limpios o CI/CD.

3. **Verificación de Preservación de Assets**:
   - `LogoKelor.webp` se conserva en su ruta y sigue siendo utilizado por:
     - `Views/Shared/_Layout.cshtml` (barra superior de administración).
     - Módulos de Facturación, Impresión de Comprobantes, Cierre de Caja y Pedidos.

---

## 4. Tests y Verificación

1. **Compilación de Backend (MSBuild Visual Studio 2022)**:
   - Comando: `& "C:\Program Files\Microsoft Visual Studio\2022\Community\MSBuild\Current\Bin\MSBuild.exe" backend/CapaPresentacionAdmin/CapaPresentacionAdmin.csproj /p:Configuration=Debug /v:minimal`
   - Resultado: **Exit Code 0 (Build Succeeded)**.

2. **Test Unitario de Regresión Creado**:
   - Archivo: `backend/tests/KelorMVC.Tests/Services/BackendLoginLogoTests.cs`
   - Cobertura de pruebas automatizadas:
     - `BackendLogin_DebeUsarLogoDarkKelorSvg`: Verifica que `Index.cshtml` referencia `logo_dark_kelor.svg` y no `LogoKelor.webp`.
     - `BackendLogin_ArchivoLogoDarkKelorSvgExisteEnImagenes`: Verifica la existencia física y tamaño > 0 del archivo SVG.
     - `Backend_PreservaLogoKelorWebpParaOtrasVistas`: Verifica que `LogoKelor.webp` existe y sigue referenciado en `_Layout.cshtml`.
     - `Backend_CsprojDebeIncluirAmbosLogosComoContent`: Verifica que ambos logos están definidos como `<Content>` en el `.csproj`.
     - `Backend_GitignoreExcluyeLogoDarkKelorSvg`: Verifica que el `.gitignore` exceptúa expresamente a `logo_dark_kelor.svg`.
   - Resultado: **5/5 pruebas aprobadas (100% Pass, 226 ms)**.

3. **Suite Completa de Acceso**:
   - Comando: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj --filter "FullyQualifiedName~Acceso"`
   - Resultado: **127/127 pruebas aprobadas (100% Pass)**.

---

## 5. Archivos Modificados

| Archivo | Tipo de Cambio | Descripción |
|---|---|---|
| `backend/CapaPresentacionAdmin/Views/Acceso/Index.cshtml` | Modificado | Referencia cambiada a `@Url.Content("~/Imagenes/logo_dark_kelor.svg")` |
| `backend/CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` | Modificado | Añadido `<Content Include="Imagenes\logo_dark_kelor.svg" />` |
| `backend/.gitignore` | Modificado | Añadida excepción `!/CapaPresentacionAdmin/Imagenes/logo_dark_kelor.svg` |
| `backend/tests/KelorMVC.Tests/Services/BackendLoginLogoTests.cs` | Creado | Suite de tests unitarios de regresión para branding, assets y gitignore |
| `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-logo-dark.md` | Actualizado | Documentación de memoria persistente en Obsidian |
| `backend/tests/KelorMVC.Tests/Services/BackendLoginLogoTests.cs` | Creado | Suite de tests unitarios de regresión para branding y assets |
| `D:/EquipoDev-Memoria/GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - login-logo-dark.md` | Creado | Documentación de memoria persistente en Obsidian |
