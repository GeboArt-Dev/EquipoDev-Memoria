
# Automatización de Actualizaciones en macOS con `launchd` (Entorno Multiusuario)

Este método utiliza un demonio global de sistema (`LaunchDaemon`) que se ejecuta con privilegios de **Root**. Funcionará de forma automática en segundo plano, incluso si la Mac se encuentra en la pantalla de inicio de sesión o si hay múltiples usuarios utilizando el equipo.

---

## Requisitos Previos

1. Asegúrate de haber movido tu script de actualización a una ruta global accesible por el sistema (por ejemplo, `/usr/local/bin/auto_update.sh`).
2. Dale permisos de ejecución al script si no lo has hecho:
   ```bash
   sudo chmod +x /usr/local/bin/auto_update.sh
   ```

---

## Paso 1: Crear el archivo de configuración `.plist`

Los servicios de `launchd` se configuran mediante archivos de tipo Propiedad de Lista (`.plist`). Para que se ejecute a nivel de sistema, debemos crearlo en la carpeta global de demonios.

1. Abre la Terminal y crea el archivo ejecutando el siguiente comando:
   ```bash
   sudo nano /Library/LaunchDaemons/com.usuario.autoupdate.plist
   ```

2. Copia por completo el siguiente bloque de código y pégalo dentro del editor en la Terminal:

```xml
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://apple.com">
<plist version="1.0">
<dict>
    <key>Label</key>
    <string>com.usuario.autoupdate</string>
    
    <key>ProgramArguments</key>
    <array>
        <string>/usr/local/bin/auto_update.sh</string>
    </array>
    
    <key>StartCalendarInterval</key>
    <dict>
        <key>Hour</key>
        <integer>23</integer>
        <key>Minute</key>
        <integer>0</integer>
        <key>Weekday</key>
        <integer>7</integer>
    </dict>
    
    <key>StandardOutPath</key>
    <string>/Library/Logs/auto_update.log</string>
    
    <key>StandardErrorPath</key>
    <string>/Library/Logs/auto_update_err.log</string>
</dict>
</plist>
```

3. Guarda los cambios en `nano` presionando la combinación de teclas **`Ctrl + O`**, luego presiona **`Enter`** para confirmar el nombre, y finalmente sal del editor con **`Ctrl + X`**.

> 💡 **Nota sobre la programación:** Este archivo está configurado de manera predeterminada para ejecutarse de forma invisible **todos los domingos a las 23:00 (11:00 PM)**.

---

## Paso 2: Ajustar los permisos del archivo `.plist`

Por seguridad, macOS exige de manera estricta que los archivos alojados en `LaunchDaemons` pertenezcan exclusivamente al usuario `root` y tengan los permisos adecuados. Ejecuta los siguientes dos comandos:

```bash
sudo chown root:wheel /Library/LaunchDaemons/com.usuario.autoupdate.plist
sudo chmod 644 /Library/LaunchDaemons/com.usuario.autoupdate.plist
```

---

## Paso 3: Cargar y activar la tarea en el sistema

Una vez creado y asegurado el archivo, debes indicarle al motor de `launchd` que registre y active la nueva tarea programada:

```bash
sudo launchctl load -w /Library/LaunchDaemons/com.usuario.autoupdate.plist
```

---

## Comandos Útiles de Mantenimiento

### Verificar si la tarea está cargada
Para comprobar si el sistema reconoció tu tarea correctamente, busca el identificador en la lista activa:
```bash
sudo launchctl list | grep com.usuario.autoupdate
```

### Forzar una ejecución de prueba inmediata
Si no quieres esperar hasta el domingo para comprobar si funciona, puedes obligar a `launchd` a lanzar el script inmediatamente:
```bash
sudo launchctl kickstart -k system/com.usuario.autoupdate
```

### Leer el historial de actualizaciones (Logs)
Cualquier administrador de la Mac puede revisar si las actualizaciones se completaron con éxito leyendo los archivos de registro globales:
```bash
cat /Library/Logs/auto_update.log
```

### Desactivar la automatización por completo
Si en el futuro deseas borrar esta tarea programada, primero debes descargarla del sistema y luego eliminar el archivo físico:
```bash
sudo launchctl unload -w /Library/LaunchDaemons/com.usuario.autoupdate.plist
sudo rm /Library/LaunchDaemons/com.usuario.autoupdate.plist
```
````