# Diagnóstico y RCA: Fallo en Generación de `artifacts\admin.zip` en GitHub Actions

**Fecha**: 2026-11-08  
**Proyecto**: kelororiginalclothing.com  
**Módulo**: Backend (`CapaPresentacionAdmin.csproj`) & CI/CD (`backend-iis-deploy.yml`)  
**Error**: `Package was not generated at D:\a\backend\backend\artifacts\admin.zip`  
**Run ID**: `42522237739`  

---

## 1. Causa Raíz Exacta (RCA)

El fallo ocurrió durante el target de empaquetado de MSDeploy (`CopyAllFilesToSingleFolderForMsdeploy`):
```text
C:\Program Files\Microsoft Visual Studio\18\Enterprise\MSBuild\Microsoft\VisualStudio\v18.0\Web\Microsoft.Web.Publishing.targets(2672,5): 
error : Copying file machineKey.secrets.config to obj\Release\Package\PackageTmp\machineKey.secrets.config failed. 
Could not find file 'machineKey.secrets.config'. [D:\a\backend\backend\CapaPresentacionAdmin\CapaPresentacionAdmin.csproj]
```

### ¿Por qué ocurrió?
1. **Inclusión accidental en el `.csproj`**:
   En el archivo `backend/CapaPresentacionAdmin/CapaPresentacionAdmin.csproj` (Línea 811) se agregó:
   ```xml
   <Content Include="machineKey.secrets.config" />
   ```
2. **Archivo confidencial ignorado por Git**:
   `machineKey.secrets.config` contiene claves criptográficas de sesión y está excluido en `.gitignore`. En el servidor IIS destino, este archivo se preserva intacto de forma permanente mediante una regla `-skip` de MSDeploy.
3. **Ausencia del archivo en GitHub Actions**:
   El runner clona el repositorio limpio sin archivos gitignored. Al compilar con `/p:DeployOnBuild=true`, MSDeploy intenta copiar todos los elementos `<Content>` al paquete temporal; al no encontrar `machineKey.secrets.config`, aborta con error.
4. **Mensaje de PowerShell**:
   Al fallar MSBuild, nunca se generó `admin.zip`. PowerShell ejecutó la validación posterior `throw "Package was not generated at $packagePath"`, enmascarando el error original de MSDeploy.

---

## 2. Solución Inmediata

1. **Eliminar `<Content Include="machineKey.secrets.config" />` en `CapaPresentacionAdmin.csproj`**:
   `Web.config` sigue referenciando `<machineKey configSource="machineKey.secrets.config" />` en producción sin problema, pero MSBuild ya no intentará buscarlo ni empaquetarlo en el zip.
2. **Robustecer el workflow `.github/workflows/backend-iis-deploy.yml`**:
   Verificar `$LASTEXITCODE` inmediatamente tras la llamada a `msbuild` para capturar fallos de compilación de inmediato.
