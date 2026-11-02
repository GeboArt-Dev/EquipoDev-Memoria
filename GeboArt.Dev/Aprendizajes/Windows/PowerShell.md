# PowerShell

## Actualización automatica de aplicaciones con WINGET

### 1. Crea un archivo "Automatic-App-Updates.ps1" con la siguiente instrucción
```
winget source update
winget upgrade --all `
    --silent `
    --accept-package-agreements `
    --accept-source-agreements

Add-Content `
    -Path "C:\Scripts\Actualizaciones.log" `
    -Value "$(Get-Date) - Actualización completada"
```
### 2. Crea la tarea de ejecución automatíca
```
$action = New-ScheduledTaskAction `
    -Execute "powershell.exe" `
    -Argument "-ExecutionPolicy Bypass -File C:\Scripts\ActualizarApps.ps1"

$trigger = New-ScheduledTaskTrigger `
    -Weekly `
    -DaysOfWeek Monday `
    -At 8:00AM

Register-ScheduledTask `
    -TaskName "Actualizar Aplicaciones Winget" `
    -Action $action `
    -Trigger $trigger `
    -RunLevel Highest `
    -Force
```
### 3. Ver tareas programadas
```
schtasks /query | findstr Winget
```