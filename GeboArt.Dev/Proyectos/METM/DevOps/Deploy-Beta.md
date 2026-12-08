# Protocolo y Scripts de Despliegue a Beta (METM)

## 1. Resumen Ejecutivo
Para actualizar de forma rápida, eficiente y atómica el tema WordPress `municipalidad` en el ambiente Beta (`beta.municipalidadentusmanos.gob.do`), se han desarrollado dos scripts automatizados (`deploy-beta.ps1` y `deploy-beta.sh`).

El proceso empaqueta el tema localmente con `tar` excluyendo código fuente de control de versiones (`.git`), entornos virtuales (`node_modules`), pruebas (`tests`), mapas de depuración (`*.map`), logs (`*.log`), archivos temporales y backups. El paquete comprimido (~4.6 MB) es transferido vía SCP al servidor remoto por el puerto SSH `2222` con autenticación por llave privada, se extrae en la ruta destino de Plesk y se reasignan automáticamente los propietarios y permisos (`755` para carpetas y `644` para archivos).

---

## 2. Parámetros de Infraestructura

| Parámetro | Valor | Notas |
| :--- | :--- | :--- |
| **Host Remoto** | `62.151.177.101` | **Crítico:** `srvadm01.lmd.gob.do` está tras Cloudflare (puerto 2222 filtrado). Usar IP directa. |
| **Puerto SSH** | `2222` | Configuración no estándar de OpenSSH en el servidor. |
| **Usuario SSH** | `root` | Permite gestionar ownership y permisos en Plesk. |
| **Llave Privada** | `C:\Users\geboa\.ssh\lmd_server_key` | Permisos restringidos a usuario local. |
| **Ruta Destino Remota** | `/var/www/vhosts/municipalidadentusmanos.gob.do/beta.municipalidadentusmanos.gob.do/wp-content/themes/municipalidad` | Raíz del tema en Plesk. |
| **Propietario / Grupo Plesk** | `elated-rhodes_ugjoan10u0h:psacln` | Auto-detectado dinámicamente con `stat -c '%U:%G'`. |
| **Permisos Normalizados** | `755` directorios / `644` archivos | Previene errores 403 Forbidden y fallos de lectura web. |

---

## 3. Modo de Uso

### PowerShell (Windows - Recomendado)

```powershell
# 1. Despliegue interactivo estándar (pide confirmación)
.\deploy-beta.ps1

# 2. Despliegue directo sin confirmación con backup remoto automático
.\deploy-beta.ps1 -Force -Backup

# 3. Simulación Dry-Run (verifica empaquetado y muestra comandos sin transferir)
.\deploy-beta.ps1 -DryRun
```

### Bash (Git Bash / WSL / Linux)

```bash
# 1. Despliegue interactivo
./deploy-beta.sh

# 2. Despliegue directo con backup previo
./deploy-beta.sh --force --backup

# 3. Simulación Dry-Run
./deploy-beta.sh --dry-run
```

---

## 4. Filtros de Exclusión Aplicados
Para maximizar la velocidad de transferencia y prevenir contaminación del servidor web, se excluyen:
- `.git/`, `.github/`, `.vscode/`, `.idea/`, `.sln`, `.code-workspace`
- `node_modules/`, `release/`, `tests/`
- `*.log`, `*.zip`, `*.tar`, `*.tar.gz`, `*.map`, `*.bak`, `*.tmp`
- Archivos locales de configuración TÊTE 360 y scripts de despliegue (`deploy-beta.ps1`, `deploy-beta.sh`).

---

## 5. Pruebas y Validación de Calidad
- **Suite de pruebas de despliegue:** `tests/test-deploy-scripts.ps1` (100% aprobadas: 7/7).
- **Suite PHP de regresión:** `tests/run-tests.php` (100% aprobadas: 10/10).
- **Tiempo medio de despliegue:** ~5 a 7 segundos.
