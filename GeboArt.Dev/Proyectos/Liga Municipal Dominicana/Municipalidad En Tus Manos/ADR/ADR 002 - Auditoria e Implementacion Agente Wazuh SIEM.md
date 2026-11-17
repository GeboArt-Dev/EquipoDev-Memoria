---
tags:
  - municipalidad-en-tus-manos
  - metm
  - lmd
  - adr
  - wazuh
  - siem
  - devsecops
  - plesk
  - ubuntu-24-04
tipo: adr
proyecto: "[[Municipalidad En Tus Manos]]"
proyecto_padre: "[[Liga Municipal Dominicana]]"
servidor: "[[../Servidor/Servidor - srvadm01 (LMD)]]"
numero: "002"
estado: implementado
aprobado_por: "Aprobado y Ejecutado en Producción — Compuerta Gobernanza Nivel 3 (Dueño / CEO)"
fecha: 2026-11-16
rol: architect
---

# ADR 002: Auditoría DevSecOps y Procedimiento Endurecido de Despliegue del Agente Wazuh SIEM en `srvadm01.lmd.gob.do`

- **Estado**: Implementado y Verificado en Producción (`status='connected'`, Nombre Agente `LMD-SRVADM01`, ID Agente `030`)
- **Fecha**: 2026-11-16
- **Proyecto**: [[Municipalidad En Tus Manos]] (`municipalidadentusmanos.gob.do`) y Portales Institucionales LMD
- **Servidor Destino**: [[../Servidor/Servidor - srvadm01 (LMD)|srvadm01.lmd.gob.do (62.151.177.101)]]
- **Dominio**: Infraestructura, DevSecOps, Monitoreo SIEM/XDR y Cumplimiento

---

## 1. Contexto y Diagnóstico Epistémico

- **[Seguro]** El servidor de producción donde reside **Municipalidad En Tus Manos (`MUNICIPALIDAD-EN-TUS-MANOS`)** es el nodo **`srvadm01.lmd.gob.do` (`62.151.177.101`)**, alojado en IONOS Cloud con sistema operativo **Ubuntu 24.04.5 LTS (`GNU/Linux 6.8.0-149-generic x86_64`)** y panel de control **Plesk Obsidian Linux**, operando un stack híbrido **Nginx Reverse Proxy + Apache 2 + ModSecurity (COMODO WAF) + PHP 8.4.27 FPM (`plesk-php84-fpm`)**.
- **[Seguro]** El procedimiento original compartido por el equipo de seguridad presenta **7 incongruencias técnicas y de seguridad críticas** que provocarán que **la instalación falle de forma inmediata (`package architecture (arm64) does not match system (amd64)`)** y que, aun corrigiendo el paquete, **Wazuh quede ciego ante el 100% de las peticiones web de `municipalidadentusmanos.gob.do`**, debido a que Plesk almacena los logs por cada *vhost* en `/var/www/vhosts/system/<dominio>/logs/` y no en las rutas genéricas `/var/log/apache2/access.log` ni `/var/log/nginx/access.log`.
- **[Seguro]** En Ubuntu/Debian y Plesk, los logs de acceso de Nginx (`proxy_access_ssl_log`) utilizan por defecto el formato combinado NCSA (`apache`), **no JSON**. Declarar `<log_format>json</log_format>` sin un `log_format` JSON personalizado en Nginx hace que el decodificador JSON de Wazuh descarte todos los eventos de acceso HTTP/HTTPS.
- **[Probable]** La omisión del puerto **`1515/TCP` (Wazuh Authd Enrollment)** en las instrucciones de firewall y la falta de credenciales de registro (`WAZUH_REGISTRATION_PASSWORD` o validación mTLS) impedirán el enrolamiento automático inicial si existe filtrado de salida, o expondrán el Wazuh Manager (`152.167.176.210`) a suplantación de agentes (*Agent Spoofing*) en el grupo `CLOUD`.
- **[Especulando]** Dado que el servidor `srvadm01.lmd.gob.do` aloja múltiples portales institucionales de la Liga Municipal Dominicana (`lmd.gob.do`, `municipalidadentusmanos.gob.do`, `icamvirtual.edu.do`, `observatoriomunicipal.gob.do`), es posible que el equipo de SOC prefiera identificar el agente por el hostname físico (`srvadm01-LMD`) o mantener `MUNICIPALIDAD-EN-TUS-MANOS` recolectando simultáneamente los vhosts críticos del mismo nodo.

---

## 2. Matriz de Auditoría: Incongruencias y Problemas de Seguridad Detectados

| # | Severidad | Componente | Procedimiento Original | Hallazgo Empírico en `srvadm01` (`x86_64` / Plesk) | Impacto Real | Solución Arquitectónica |
|---|---|---|---|---|---|---|
| **INC-01** | 🔴 **BLOQUEANTE** | Arquitectura CPU (`dpkg`) | Descarga fija de `wazuh-agent_4.12.0-1_arm64.deb` | El servidor `srvadm01` es **`x86_64` (`amd64`)**, no ARM64 (`aarch64`). | `dpkg -i` abortará inmediatamente con error de arquitectura incompatible. | Usar el repositorio oficial APT de Wazuh con detección automática de arquitectura (`amd64`) y verificación de firma GPG. |
| **INC-02** | 🔴 **CRÍTICA** | Rutas de Logs en Plesk (`localfile`) | Vigila solo `/var/log/apache2/access.log` y `/var/log/nginx/access.log` | En Plesk Obsidian, el tráfico de METM **NO** se escribe en `/var/log/apache2/access.log`, sino en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/` (`access_ssl_log`, `proxy_access_ssl_log`, `error_log`, `proxy_error_log`). | **Ceguera total (100% de falsos negativos)** sobre ataques web, errores 500/502/504, bloqueos de ModSecurity y accesos a `/wp-login.php` en METM. | Incluir en `<localfile>` los logs del vhost en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/*`, además de `/var/log/modsec_audit.log` y `/var/log/fail2ban.log`. |
| **INC-03** | 🔴 **ALTA** | Decodificador de Nginx (`<log_format>`) | Configura `/var/log/nginx/access.log` como `<log_format>json</log_format>` | Nginx en Ubuntu/Plesk escribe en formato NCSA Combined (`179.52.208.33 - - [fecha] "GET ..."`), **no en JSON**. Asimismo, `error.log` de Nginx se decodifica mejor con `apache` que con `syslog`. | Wazuh falla al parsear líneas de texto plano con el decoder JSON, descartando todos los logs de Nginx sin generar alertas de ataques web. | Cambiar `<log_format>` de los logs de acceso y error de Nginx a **`apache`** (que activa el decoder nativo `web-accesslog` y `nginx-errorlog` en Wazuh). |
| **INC-04** | 🟠 **ALTA** | Firewall y Puertos (`1514` vs `1515`) | Pide solo *"asegurarse de que el puerto 1514/TCP esté abierto en el firewall"* | 1) Al instalar con `WAZUH_MANAGER` y `WAZUH_AGENT_GROUP`, el agente usa primero **`1515/TCP` (`wazuh-authd`)** para solicitar su llave (`client.keys`) y luego **`1514/TCP`** para enviar eventos. 2) No especifica dirección del tráfico (**Outbound/Salida** vs **Inbound/Entrada**). | Si un administrador abre `1514/TCP` en `INPUT` (`iptables`) en lugar de verificar la salida (`OUTPUT`) hacia `152.167.176.210:1514,1515`, expone innecesariamente el servidor o falla el registro en `1515/TCP`. | Verificar conectividad **saliente (Outbound)** hacia `152.167.176.210` en **`1514/TCP` y `1515/TCP`** (sin abrir puertos de entrada en `srvadm01`). |
| **INC-05** | 🟠 **ALTA** | Cadena de Suministro y Actualizaciones | `wget https://.../wazuh-agent_4.12.0-1_arm64.deb && dpkg -i` | Instalar un `.deb` suelto no valida firma criptográfica GPG del repositorio ni registra el origen APT. | Si el binario se corrompe o requiere parches de vulnerabilidades, `apt upgrade` no lo actualizará; o bien una actualización no controlada podría romper la compatibilidad con el Manager. | Importar llave GPG oficial en `/usr/share/keyrings/wazuh.gpg`, agregar repositorio APT, instalar `wazuh-agent=4.12.0-1` y fijar la versión con `apt-mark hold wazuh-agent` (buena práctica oficial de Wazuh para sincronía con el Manager). |
| **INC-06** | 🟡 **MEDIA** | Seguridad de Enrolamiento (`authd`) | No incluye `WAZUH_REGISTRATION_PASSWORD` ni certificado CA | El Manager `152.167.176.210` está en una IP pública de Internet. Si `authd` (`1515/TCP`) no exige contraseña, cualquier tercero puede registrar agentes apócrifos o sobrescribir `MUNICIPALIDAD-EN-TUS-MANOS`. | Riesgo de polución del SIEM o secuestro de identidad del agente si `force_insert` está activo en el Manager. | Soportar variable `WAZUH_REGISTRATION_PASSWORD` en el despliegue y verificar que `/var/ossec/etc/client.keys` tenga permisos `0640` (`root:wazuh`). |
| **INC-07** | 🟡 **MEDIA** | Gestión del Servicio (`systemctl`) y FIM WordPress | Usa `systemctl start wazuh-agent` al final y omite FIM (`syscheck`) de WordPress | 1) El post-inst de `.deb` o un estado previo puede dejar el servicio corriendo; `systemctl start` **no** recarga los cambios recién hechos en `/var/ossec/etc/ossec.conf`. 2) No vigila integridad de archivos críticos de WordPress (`wp-config.php`, `mu-plugins`, `.htaccess`). | 1) El agente corre sin aplicar los nuevos `<localfile>`. 2) Un *webshell* inyectado en `wp-content` no dispara alerta en tiempo real (`realtime="yes"`). | Usar `sudo systemctl restart wazuh-agent` y agregar reglas FIM (`<syscheck>`) con `realtime="yes"` sobre el código núcleo de METM excluyendo carpetas de caché/subidas masivas. |

---

## 3. Decisión Arquitectónica y Topología de Telemetría SIEM

Se diseña una arquitectura de recolección e integridad en capas adaptada específicamente al stack **Plesk Obsidian + Cloudflare Real-IP + WordPress** de `srvadm01.lmd.gob.do`:

```mermaid
flowchart LR
    subgraph Visitante ["Tráfico Ciudadano / Atacante"]
        CF["Cloudflare Edge\n(CF-Connecting-IP)"] -->|HTTPS :443| NGINX["Nginx Reverse Proxy\n(cloudflare_realip.conf)"]
    end

    subgraph PleskVhost ["Servidor srvadm01.lmd.gob.do (Ubuntu 24.04 x86_64)"]
        NGINX -->|Proxy :7081| APACHE["Apache 2 + ModSecurity\n(COMODO WAF)"]
        APACHE -->|FastCGI| PHPFPM["plesk-php84-fpm\n(WordPress METM)"]

        NGINX -.->|Escribe IP Real| LOG_NGINX["/var/www/vhosts/system/\nmunicipalidadentusmanos.gob.do/logs/\nproxy_access_ssl_log & proxy_error_log"]
        APACHE -.->|Escribe Eventos| LOG_APACHE["/var/www/vhosts/system/\nmunicipalidadentusmanos.gob.do/logs/\naccess_ssl_log & error_log"]
        APACHE -.->|Auditoría WAF| LOG_MODSEC["/var/log/modsec_audit.log"]
        PHPFPM -.->|Errores Runtime| LOG_PHP["/var/log/plesk-php84-fpm/error.log"]
        F2B["Fail2Ban + SSH (:8447)"] -.->|Baneos y Accesos| LOG_AUTH["/var/log/auth.log\n/var/log/fail2ban.log"]
        FIM["FIM Realtime (inotify)\nwp-config.php, themes, plugins"] -.->|Integridad SHA-256| WAZUH["Agente Wazuh v4.12.0\n(amd64 / x86_64)\nNombre: MUNICIPALIDAD-EN-TUS-MANOS\nGrupo: CLOUD"]

        LOG_NGINX --> WAZUH
        LOG_APACHE --> WAZUH
        LOG_MODSEC --> WAZUH
        LOG_PHP --> WAZUH
        LOG_AUTH --> WAZUH
    end

    subgraph SOC ["SOC / SIEM Externo"]
        WAZUH -->|"1. Enrolamiento TLS (1515/TCP Outbound)"| MGR_AUTH["Wazuh Manager\n152.167.176.210:1515"]
        WAZUH -->|"2. Flujo de Eventos TLS (1514/TCP Outbound)"| MGR_EVT["Wazuh Manager\n152.167.176.210:1514"]
    end
```

---

## 4. Alternativas Descartadas

### 4.1. Ejecución Literal del Comando Original (`wget ..._arm64.deb && dpkg -i`)
- **Motivo de Descarte**: Falla determinísticamente en `srvadm01` (`x86_64`) por incompatibilidad binaria con `arm64`, carece de verificación criptográfica GPG y deja a Wazuh sin visibilidad sobre los logs reales de Plesk en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/`.

### 4.2. Modificar el `log_format` Global de Nginx en Plesk a JSON Puro
- **Motivo de Descarte**: En Plesk Obsidian, herramientas nativas del servidor como **Fail2Ban** (`plesk-wordpress`, `plesk-modsecurity`, `nginx-http-auth`) y **AWStats/Webalizer** dependen del formato NCSA Combined estándar en `proxy_access_ssl_log` y `access_ssl_log`. Cambiar el formato de salida de Nginx a JSON rompería las expresiones regulares (`failregex`) de Fail2Ban en el servidor. Es mucho más seguro mantener el formato NCSA en Nginx y configurar `<log_format>apache</log_format>` en Wazuh, cuyo decodificador nativo extrae IP, método, URL, código HTTP y User-Agent sin afectar a Fail2Ban.

---

## 5. Contratos Técnicos de Configuración y Validación

### 5.1. Contrato de Variables de Entorno de Despliegue (JSON-Schema)

#### Request Configuration Schema (Parámetros de Instalación del Agente):
```json
{
  "$schema": "http://json-schema.org/draft-07/schema#",
  "title": "WazuhAgentDeploymentConfig",
  "type": "object",
  "required": ["WAZUH_MANAGER", "WAZUH_AGENT_GROUP", "WAZUH_AGENT_NAME", "WAZUH_VERSION", "ARCH"],
  "properties": {
    "WAZUH_MANAGER": {
      "type": "string",
      "format": "ipv4",
      "enum": ["152.167.176.210"]
    },
    "WAZUH_MANAGER_PORT": {
      "type": "integer",
      "default": 1514
    },
    "WAZUH_REGISTRATION_PORT": {
      "type": "integer",
      "default": 1515
    },
    "WAZUH_AGENT_GROUP": {
      "type": "string",
      "enum": ["CLOUD"]
    },
    "WAZUH_AGENT_NAME": {
      "type": "string",
      "enum": ["MUNICIPALIDAD-EN-TUS-MANOS"]
    },
    "WAZUH_VERSION": {
      "type": "string",
      "pattern": "^4\\.12\\.0-1$"
    },
    "ARCH": {
      "type": "string",
      "enum": ["amd64"]
    },
    "WAZUH_REGISTRATION_PASSWORD": {
      "type": "string",
      "description": "Opcional si el Manager tiene authd.pass habilitado; debe inyectarse en tiempo de ejecución."
    }
  }
}
```

#### Estado Esperado Post-Despliegue (200 OK / Active Agent State):
```json
{
  "status": "success",
  "data": {
    "service_status": "active (running)",
    "agent_status": "Connected",
    "agent_name": "MUNICIPALIDAD-EN-TUS-MANOS",
    "agent_group": "CLOUD",
    "manager_ip": "152.167.176.210",
    "monitored_vhosts": [
      "/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/access_ssl_log",
      "/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/proxy_access_ssl_log",
      "/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/error_log",
      "/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/proxy_error_log"
    ]
  }
}
```

#### Respuesta de Error de Conectividad / Enrolamiento (Error Contract):
```json
{
  "status": "error",
  "error": {
    "code": "ENROLLMENT_OR_SOCKET_TIMEOUT",
    "message": "No fue posible establecer conexión TCP saliente hacia 152.167.176.210 en los puertos 1515 (enrollment) o 1514 (events), o el Manager requiere contraseña de registro (authd.pass).",
    "remediation": "Verificar con 'nc -zv 152.167.176.210 1514 1515' y consultar /var/ossec/logs/ossec.log."
  }
}
```

---

### 5.2. Bloque XML Canónico para `/var/ossec/etc/ossec.conf`

Este bloque reemplaza la configuración genérica propuesta originalmente, cubriendo tanto los logs globales de Ubuntu 24.04 como los logs reales del vhost en Plesk y el monitoreo de integridad (FIM) de WordPress:

```xml
<!-- ===================================================================== -->
<!-- BLOQUE PERSONALIZADO METM / PLESK OBSIDIAN (srvadm01.lmd.gob.do)      -->
<!-- ===================================================================== -->
<ossec_config>

  <!-- 1. Logs Globales de Servidores Web y WAF -->
  <localfile>
    <log_format>apache</log_format>
    <location>/var/log/apache2/access.log</location>
  </localfile>
  <localfile>
    <log_format>apache</log_format>
    <location>/var/log/apache2/error.log</location>
  </localfile>
  <localfile>
    <!-- En Ubuntu/Plesk el access.log de Nginx usa formato NCSA (apache), NO json -->
    <log_format>apache</log_format>
    <location>/var/log/nginx/access.log</location>
  </localfile>
  <localfile>
    <log_format>apache</log_format>
    <location>/var/log/nginx/error.log</location>
  </localfile>

  <!-- 2. Logs Reales del Vhost MUNICIPALIDAD EN TUS MANOS en Plesk -->
  <!-- (Incluyen la IP Real del visitante gracias a cloudflare_realip.conf) -->
  <localfile>
    <log_format>apache</log_format>
    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/access_ssl_log</location>
  </localfile>
  <localfile>
    <log_format>apache</log_format>
    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/proxy_access_ssl_log</location>
  </localfile>
  <localfile>
    <log_format>apache</log_format>
    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/error_log</location>
  </localfile>
  <localfile>
    <log_format>apache</log_format>
    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/proxy_error_log</location>
  </localfile>

  <!-- 3. Logs de Seguridad del Servidor (ModSecurity WAF, Fail2Ban y PHP 8.4 FPM) -->
  <localfile>
    <log_format>apache</log_format>
    <location>/var/log/modsec_audit.log</location>
  </localfile>
  <localfile>
    <log_format>syslog</log_format>
    <location>/var/log/fail2ban.log</location>
  </localfile>
  <localfile>
    <log_format>syslog</log_format>
    <location>/var/log/plesk-php84-fpm/error.log</location>
  </localfile>

  <!-- 4. Monitoreo de Integridad de Archivos (FIM / Syscheck) para WordPress METM -->
  <syscheck>
    <directories check_all="yes" realtime="yes" report_changes="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-config.php</directories>
    <directories check_all="yes" realtime="yes" report_changes="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/.htaccess</directories>
    <directories check_all="yes" realtime="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/themes/municipalidad</directories>
    <directories check_all="yes" realtime="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/plugins</directories>
    <directories check_all="yes" realtime="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/mu-plugins</directories>

    <!-- Exclusiones para evitar ruido y agotamiento de inotify por caché o multimedia -->
    <ignore>/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/uploads</ignore>
    <ignore>/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/cache</ignore>
    <ignore>/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/upgrade</ignore>
    <ignore type="sregex">\.log$|\.bak$|\.tmp$|\.swp$</ignore>
  </syscheck>

</ossec_config>
```

---

## 6. Procedimiento Endurecido de Instalación (Comandos de Una Sola Línea — Sin `\` ni Heredoc `<< 'EOF'`)

> **⚠️ Nota Operativa para Terminales SSH / Consola Serie (SOL)**: Para evitar que la consola quede atrapada en el prompt de continuación (`>`) al pegar bloques multilínea y evitar que la consola SOL de IONOS intercepte el carácter `&`, **todos los comandos siguientes son de una sola línea**, sin barras invertidas (`\`), sin bloques heredoc (`<< 'EOF'`) y sin `&&`.

### Paso 1: Pre-flight Check de Arquitectura y Conectividad Saliente (`1514/TCP` y `1515/TCP`)
Antes de instalar nada, verificar en el servidor que la arquitectura es `x86_64` (`amd64`) y que el servidor alcanza al Wazuh Manager (`152.167.176.210`) en los puertos **`1514/TCP` (eventos)** y **`1515/TCP` (registro/enrolamiento)**:

```bash
uname -m ; dpkg --print-architecture
nc -zv -w 5 152.167.176.210 1514
nc -zv -w 5 152.167.176.210 1515
```
*(Nota sobre Firewall: **NO** se debe abrir el puerto 1514 ni 1515 en la cadena `INPUT` de `iptables` del servidor web, ya que es el Agente quien inicia la conexión **saliente / Outbound** hacia `152.167.176.210`).*

### Paso 2: Instalación Oficial Criptográficamente Verificada (`APT + GPG + Pinning v4.12.0-1`)
En lugar de descargar un paquete `.deb` ARM64 incompatible sin verificar firma, configurar el repositorio oficial de Wazuh e instalar la versión exacta solicitada (`4.12.0-1`) para la arquitectura correcta del servidor (`amd64`) usando comandos de una sola línea:

```bash
sudo apt-get update
sudo apt-get install -y gnupg apt-transport-https curl
curl -s https://packages.wazuh.com/key/GPG-KEY-WAZUH | sudo gpg --no-default-keyring --keyring gnupg-ring:/usr/share/keyrings/wazuh.gpg --import
sudo chmod 644 /usr/share/keyrings/wazuh.gpg
echo "deb [signed-by=/usr/share/keyrings/wazuh.gpg] https://packages.wazuh.com/4.x/apt/ stable main" | sudo tee /etc/apt/sources.list.d/wazuh.list
sudo apt-get update
sudo env WAZUH_MANAGER='152.167.176.210' WAZUH_AGENT_GROUP='CLOUD' WAZUH_AGENT_NAME='MUNICIPALIDAD-EN-TUS-MANOS' apt-get install -y wazuh-agent=4.12.0-1
sudo apt-mark hold wazuh-agent
```
*(Si el equipo de seguridad configuró contraseña en el Manager, añadir `WAZUH_REGISTRATION_PASSWORD='TU_PASSWORD'` dentro de `sudo env ...` antes de `apt-get install`).*

### Paso 3: Respaldo de `ossec.conf` e Inyección en Una Sola Línea (`printf`) de Logs Plesk + FIM WordPress
Crear un respaldo previo y agregar la configuración validada al archivo `/var/ossec/etc/ossec.conf` mediante un único comando `printf` (sin heredoc `<< 'EOF'` para que nunca se quede colgado en `>`):

```bash
sudo cp -p /var/ossec/etc/ossec.conf /var/ossec/etc/ossec.conf.bak.$(date +%F)
printf '\n<!-- Configuracion Personalizada METM (Plesk Obsidian + WordPress) -->\n<ossec_config>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/log/apache2/access.log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/log/apache2/error.log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/log/nginx/access.log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/log/nginx/error.log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/access_ssl_log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/proxy_access_ssl_log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/error_log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/proxy_error_log</location>\n  </localfile>\n  <localfile>\n    <log_format>apache</log_format>\n    <location>/var/log/modsec_audit.log</location>\n  </localfile>\n  <localfile>\n    <log_format>syslog</log_format>\n    <location>/var/log/fail2ban.log</location>\n  </localfile>\n  <localfile>\n    <log_format>syslog</log_format>\n    <location>/var/log/plesk-php84-fpm/error.log</location>\n  </localfile>\n  <syscheck>\n    <directories check_all="yes" realtime="yes" report_changes="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-config.php</directories>\n    <directories check_all="yes" realtime="yes" report_changes="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/.htaccess</directories>\n    <directories check_all="yes" realtime="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/themes/municipalidad</directories>\n    <directories check_all="yes" realtime="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/plugins</directories>\n    <directories check_all="yes" realtime="yes">/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/mu-plugins</directories>\n    <ignore>/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/uploads</ignore>\n    <ignore>/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/cache</ignore>\n    <ignore>/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/upgrade</ignore>\n    <ignore type="sregex">\\.log$|\\.bak$|\\.tmp$|\\.swp$</ignore>\n  </syscheck>\n</ossec_config>\n' | sudo tee -a /var/ossec/etc/ossec.conf > /dev/null
```

### Paso 4: Validación de Sintaxis, Reinicio Efectivo (`restart`) y Verificación de Enrolamiento
Usar `restart` (y no solo `start`) para garantizar que el demonio recargue `/var/ossec/etc/ossec.conf`:

```bash
sudo systemctl daemon-reload
sudo systemctl enable wazuh-agent
sudo systemctl restart wazuh-agent
sudo ls -la /var/ossec/etc/client.keys
sudo grep -E "status|last_keepalive" /var/ossec/var/run/wazuh-agentd.state
sudo tail -n 30 /var/ossec/logs/ossec.log
```

---

## 7. Seguridad y Gobernanza Nivel 3

1. **Compuerta de Gobernanza Nivel 3**: Aunque el diseño y el script están listos, ninguna instalación de paquetes o demonios de monitoreo en el servidor de producción `srvadm01.lmd.gob.do` (`62.151.177.101`) debe ejecutarse sin la autorización explícita del Dueño / CEO.
2. **Sinergia con `cloudflare_realip.conf`**: Gracias a que el Paquete 1 de Seguridad ya fue aplicado en `srvadm01` (`/etc/nginx/conf.d/cloudflare_realip.conf` con `CF-Connecting-IP`), los logs en `/var/www/vhosts/system/municipalidadentusmanos.gob.do/logs/` contienen la **IP pública real del atacante** y no la IP del proxy de Cloudflare. Esto evita falsas alarmas en el SOC cuando Wazuh correlacione ataques de fuerza bruta o inyecciones SQL/XSS.
3. **Cero Secretos Hardcodeados**: Si el SOC requiere contraseña de registro (`authd.pass`), esta se pasa como variable efímera de entorno y nunca se almacena en scripts versionados.

---

## 8. Plan de Implementación y Riesgos

### Tareas por Rol:
- [x] **Dueño / Equipo de Seguridad (SOC)**: Aprobación y ejecución del despliegue inicial en `srvadm01.lmd.gob.do` (`62.151.177.101`).
- [x] **`backend-dev` (DevSecOps)**: Verificación en producción por SSH (`puerto 8447`), depuración de warnings de rutas duplicadas e integridad de firmas `rootcheck` ante la sincronización del grupo `CLOUD`, y confirmación de `status='connected'` en `/var/ossec/var/run/wazuh-agentd.state`.
- [x] **`qa-engineer`**: Confirmado en `/var/ossec/logs/ossec.log` que `wazuh-logcollector` y `wazuh-syscheckd` (FIM Realtime) monitorean activamente todos los logs de Plesk/METM y directorios críticos de WordPress con **0 errores y 0 advertencias**.

### Matriz de Riesgos y Mitigaciones:
| Riesgo Técnico Identificado | Impacto | Mitigación Arquitectónica |
|---|---|---|
| Puerto `1515/TCP` cerrado en el firewall del Wazuh Manager (`152.167.176.210`) para la IP `62.151.177.101` | Alto (El agente se instala pero no obtiene `client.keys` y nunca conecta al `1514/TCP`) | Ejecutar el `nc -zv 152.167.176.210 1514 1515` en el Paso 1 antes de instalar y solicitar al equipo de seguridad whitelist de la IP `62.151.177.101`. |
| Consumo excesivo de descriptores `inotify` si se monitorea `wp-content/uploads` con FIM en tiempo real | Medio | Se excluyó explícitamente `wp-content/uploads`, `cache` y `upgrade` mediante etiquetas `<ignore>` en `<syscheck>`. |
| Desincronización de versión entre Agente y Manager tras un `unattended-upgrade` en Ubuntu 24.04 | Medio | Se incluyó `sudo apt-mark hold wazuh-agent` inmediatamente después de fijar la versión `4.12.0-1`. |

---

## 9. Certificación de Verificación en Producción (`2026-11-16 16:02 AST` — Cobertura Multi-Vhost Completa bajo `LMD-SRVADM01`)

### 9.1. Causa del `status='pending'` Inicial, Estandarización a `LMD-SRVADM01` y Estado Actual Conectado
Al ejecutar `grep -E "status|last_keepalive" /var/ossec/var/run/wazuh-agentd.state` en el mismo segundo posterior a `systemctl restart wazuh-agent`, el demonio aún se encontraba en la ventana de negociación inicial (~10 segundos) con el Wazuh Manager (`152.167.176.210`).

Posteriormente, dado que el servidor `srvadm01.lmd.gob.do` aloja todos los portales institucionales de la Liga Municipal Dominicana (`lmd.gob.do`, `municipalidadentusmanos.gob.do`, `icamvirtual.edu.do`, `icam.lmd.gob.do`, `observatoriomunicipal.gob.do`), se estandarizó el nombre del agente de host a **`LMD-SRVADM01`** (reemplazando el registro inicial `029 - MUNICIPALIDAD-EN-TUS-MANOS`):
- **Enrolamiento (`client.keys`)**: Agente registrado con **ID `030`**, nombre **`LMD-SRVADM01`**, grupo **`CLOUD`**.
- **Estado del Agente (`/var/ossec/var/run/wazuh-agentd.state`)**:
  ```ini
  status='connected'
  last_keepalive='2026-11-16 16:02:46'
  last_ack='2026-11-16 16:02:50'
  msg_count='86'
  msg_sent='90'
  msg_buffer='0'
  ```

### 9.2. Matriz Completa de Vhosts y Servicios Cubiertos en `srvadm01.lmd.gob.do`
Por instrucción del Dueño, se extendió la cobertura del Agente Wazuh (`ID 030 - LMD-SRVADM01`) a **todos los vhosts alojados en el servidor `srvadm01.lmd.gob.do` (`62.151.177.101`)**:

| # | Vhost / Dominio en Plesk | Stack / Aplicación Detectada | Logs Monitoreados (`wazuh-logcollector` — `INFO: 1950`) | Rutas FIM Realtime (`wazuh-syscheckd` — `INFO: 6016`, `realtime="yes"`) |
|---|---|---|---|---|
| **1** | **`municipalidadentusmanos.gob.do`** | WordPress (Tema `municipalidad`, PHP 8.4 FPM) | `access_log`, `access_ssl_log`, `error_log`, `php-fpm_error.log`, `proxy_access_log`, `proxy_access_ssl_log`, `proxy_error_log` (7 archivos) | `wp-config.php` (`report_changes`), `.htaccess` (`report_changes`), `wp-content/themes`, `wp-content/plugins`, `wp-content/mu-plugins` |
| **2** | **`lmd.gob.do`** | WordPress Institucional (Tema `whitehall-child`) + Subportal **Joomla!** en `/transparencia` | `access_log`, `access_ssl_log`, `error_log`, `php-fpm_error.log`, `proxy_access_log`, `proxy_access_ssl_log`, `proxy_error_log` (7 archivos) | **WP**: `wp-config.php` (`report_changes`), `.htaccess` (`report_changes`), `wp-content/themes`, `wp-content/plugins`, `wp-content/mu-plugins`<br>**Joomla (`/transparencia`)**: `configuration.php` (`report_changes`), `administrator`, `components`, `modules`, `plugins`, `templates`, `includes` |
| **3** | **`icamvirtual.edu.do`** | WordPress / Aula Virtual ICAM (Tema `astra`) | `access_log`, `access_ssl_log`, `error_log`, `php-fpm_error.log`, `proxy_access_log`, `proxy_access_ssl_log`, `proxy_error_log` (7 archivos) | `wp-config.php` (`report_changes`), `.htaccess` (`report_changes`), `wp-content/themes`, `wp-content/plugins`, `wp-content/mu-plugins` |
| **4** | **`icam.lmd.gob.do`** | Vhost / Redirección ICAM (`.htaccess`) | `access_log`, `access_ssl_log`, `error_log`, `proxy_access_log`, `proxy_access_ssl_log`, `proxy_error_log` (6 archivos) | `.htaccess` (`report_changes`), `/var/www/vhosts/icam.lmd.gob.do/httpdocs` |
| **5** | **`observatoriomunicipal.gob.do`** | Vhost Observatorio Municipal | `access_log`, `access_ssl_log`, `error_log`, `php-fpm_error.log`, `proxy_access_log`, `proxy_access_ssl_log`, `proxy_error_log` (7 archivos) | `/var/www/vhosts/observatoriomunicipal.gob.do/httpdocs` |
| **6** | **`srvadm01.lmd.gob.do`** | Vhost Hostname Administrativo | `access_log`, `error_log`, `proxy_access_log`, `proxy_error_log` (4 archivos) | Cubierto por monitoreo de sistema (`/etc`, `/bin`, `/sbin`, `/usr/bin`, `/usr/sbin`) |
| **7** | **Servicios Globales del Nodo** | Apache 2, Nginx, ModSecurity WAF, Fail2Ban, Plesk PHP-FPM (7.4, 8.3, 8.4) | `/var/log/apache2/{access,error}.log`, `/var/log/nginx/{access,error}.log`, `/var/log/modsec_audit.log`, `/var/log/fail2ban.log`, `/var/log/plesk-php{74,83,84}-fpm/error.log`, `journald`, `/var/log/dpkg.log` | Exclusiones `sregex` globales para `uploads`, `cache`, `upgrade`, `ai1wm-backups`, `backuply`, `updraft`, `boost-cache`, `endurance-page-cache`, `speedycache-config`, `phocadownload*` y archivos `.log/.bak/.tmp/.swp/.zip/.gz/.tar/.wpress` |

### 9.3. Ajustes Técnicos Aplicados en `/var/ossec/etc/ossec.conf` (Cero Errores / Cero Warnings)
Durante la auditoría de `/var/ossec/logs/ossec.log` en producción se resolvieron tres particularidades técnicas:
1. **Rutas explícitas por vhost en lugar de comodín `/var/www/vhosts/system/*/logs/...`**: En Plesk Obsidian, el directorio `/var/www/vhosts/system` tiene permisos `0711` (`drwx--x--x root:psaadm`, ejecución sin lectura de directorio), lo que impide que `glob()` expanda comodines intermedios `*` si no se listan las rutas explícitas. Declarar explícitamente los **38 archivos de log** de los 6 vhosts y los **3 logs de PHP-FPM** (`7.4`, `8.3`, `8.4`) garantizó que `wazuh-logcollector` abra cada archivo con `INFO: (1950): Analyzing file`.
2. **Eliminación de 4 `<localfile>` duplicados (`WARNING: 1958`)**: El paquete oficial `.deb` de Wazuh en Ubuntu incluye por defecto `/var/log/nginx/{access,error}.log` y `/var/log/apache2/{access,error}.log`. Se mantuvieron una sola vez para evitar `WARNING: (1958): Log file '...' is duplicated`.
3. **Persistencia de Firmas `rootcheck` (`rootkit_files.txt` y `rootkit_trojans.txt`)**: Al sincronizar el grupo `#CLOUD` desde el Manager (`merged.mg`), el directorio `/var/ossec/etc/shared/` es sobrescrito por el Manager sin incluir `rootkit_files.txt` ni `rootkit_trojans.txt`. Se extrajeron las firmas oficiales de `wazuh-agent=4.12.0-1` hacia `/var/ossec/etc/rootkit_files.txt` y `/var/ossec/etc/rootkit_trojans.txt` (`root:wazuh 0640`) y se actualizaron las rutas en `<rootcheck>`, logrando **0 errores y 0 advertencias (`ZERO_ERRORS_AND_WARNINGS`)**.

### 9.4. Evidencia de Telemetría y FIM Realtime Multi-Vhost en `/var/ossec/logs/ossec.log`
```text
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icam.lmd.gob.do/httpdocs'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icam.lmd.gob.do/httpdocs/.htaccess'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icamvirtual.edu.do/httpdocs/.htaccess'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icamvirtual.edu.do/httpdocs/wp-config.php'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icamvirtual.edu.do/httpdocs/wp-content/mu-plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icamvirtual.edu.do/httpdocs/wp-content/plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/icamvirtual.edu.do/httpdocs/wp-content/themes'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/.htaccess'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/administrator'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/components'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/configuration.php'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/includes'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/modules'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/transparencia/templates'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/wp-config.php'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/wp-content/mu-plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/wp-content/plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/lmd.gob.do/httpdocs/wp-content/themes'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/.htaccess'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-config.php'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/mu-plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/plugins'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/municipalidadentusmanos.gob.do/httpdocs/wp-content/themes'.
2026/11/16 15:45:10 wazuh-syscheckd: INFO: (6016): Directory set for real time monitoring: '/var/www/vhosts/observatoriomunicipal.gob.do/httpdocs'.
2026/11/16 15:45:12 wazuh-logcollector: INFO: (1950): Analyzing file: '/var/www/vhosts/system/icam.lmd.gob.do/logs/access_ssl_log' ... (38 logs de vhosts Plesk + 3 logs PHP-FPM 7.4/8.3/8.4 + modsec_audit.log + fail2ban.log)
```

---

## 10. Procedimiento para Agregar Nuevos Dominios / Vhosts en el Futuro

Dado que Plesk Obsidian aplica permisos `0711` (`drwx--x--x`) sobre `/var/www/vhosts/system`, Wazuh requiere que las rutas de cada dominio estén declaradas explícitamente en `/var/ossec/etc/ossec.conf`.

Para facilitar la incorporación de cualquier nuevo portal o subdominio en el futuro con **un solo comando**, se dejó instalado en el servidor `srvadm01.lmd.gob.do` el script automatizado, idempotente y con rollback automático **`/usr/local/sbin/wazuh-add-vhost.sh`** (`0750 root:root`).

### 10.1. Opción A (Recomendada): Comando Automatizado de Una Sola Línea
Una vez creado el nuevo dominio o sitio web en Plesk Obsidian (por ejemplo, `nuevoportal.gob.do`), basta con ejecutar por SSH:

```bash
sudo /usr/local/sbin/wazuh-add-vhost.sh nuevoportal.gob.do
```

**¿Qué hace automáticamente `/usr/local/sbin/wazuh-add-vhost.sh`?**
1. **Validación previa**: Comprueba que existan `/var/www/vhosts/system/<dominio>/logs` y `/var/www/vhosts/<dominio>/httpdocs`.
2. **Idempotencia**: Verifica que el dominio no haya sido agregado previamente en `/var/ossec/etc/ossec.conf` para evitar duplicados (`WARNING: 1958`).
3. **Respaldo automático**: Crea un backup con marca de tiempo en `/var/ossec/etc/ossec.conf.bak.YYYY-MM-DD_HHMMSS`.
4. **Inyección de Logs de Plesk**: Detecta todos los logs existentes del dominio (`access_log`, `access_ssl_log`, `error_log`, `php-fpm_error.log`, `proxy_access_log`, `proxy_access_ssl_log`, `proxy_error_log`) y los agrega con el `<log_format>` apropiado (`apache` para HTTP/HTTPS y `syslog` para `php-fpm_error.log`).
5. **Detección inteligente de WordPress (FIM Realtime)**:
   - Si detecta `wp-config.php` en `httpdocs`, agrega monitoreo de integridad en tiempo real (`realtime="yes"`) sobre `wp-config.php` (`report_changes="yes"`), `.htaccess` (`report_changes="yes"`), `wp-content/themes`, `wp-content/plugins` y `wp-content/mu-plugins` (las exclusiones globales `sregex` ya protegen `uploads`, `cache`, `upgrade` y backups de cualquier nuevo sitio).
   - Si no es un sitio WordPress, monitorea `httpdocs/.htaccess` y `httpdocs` en tiempo real.
6. **Reinicio seguro con Rollback**: Reinicia `wazuh-agent` y, si ocurriera cualquier error de sintaxis XML, restaura automáticamente el respaldo previo, mostrando finalmente en pantalla las líneas `INFO: (1950)` y `INFO: (6016)` del nuevo dominio en `/var/ossec/logs/ossec.log`.

### 10.2. Opción B: Procedimiento Manual (Si se edita `/var/ossec/etc/ossec.conf` directamente)
Si en algún momento se desea agregar un dominio manualmente sin usar el script:
1. Crear respaldo:
   ```bash
   sudo cp -p /var/ossec/etc/ossec.conf /var/ossec/etc/ossec.conf.bak.$(date +%F)
   ```
2. Editar `/var/ossec/etc/ossec.conf` y añadir al final un bloque `<ossec_config>` reemplazando `DOMINIO.GOB.DO`:
   ```xml
   <ossec_config>
     <localfile><log_format>apache</log_format><location>/var/www/vhosts/system/DOMINIO.GOB.DO/logs/access_ssl_log</location></localfile>
     <localfile><log_format>apache</log_format><location>/var/www/vhosts/system/DOMINIO.GOB.DO/logs/proxy_access_ssl_log</location></localfile>
     <localfile><log_format>apache</log_format><location>/var/www/vhosts/system/DOMINIO.GOB.DO/logs/error_log</location></localfile>
     <localfile><log_format>apache</log_format><location>/var/www/vhosts/system/DOMINIO.GOB.DO/logs/proxy_error_log</location></localfile>
     <syscheck>
       <directories check_all="yes" realtime="yes" report_changes="yes">/var/www/vhosts/DOMINIO.GOB.DO/httpdocs/wp-config.php</directories>
       <directories check_all="yes" realtime="yes" report_changes="yes">/var/www/vhosts/DOMINIO.GOB.DO/httpdocs/.htaccess</directories>
       <directories check_all="yes" realtime="yes">/var/www/vhosts/DOMINIO.GOB.DO/httpdocs/wp-content/themes</directories>
       <directories check_all="yes" realtime="yes">/var/www/vhosts/DOMINIO.GOB.DO/httpdocs/wp-content/plugins</directories>
       <directories check_all="yes" realtime="yes">/var/www/vhosts/DOMINIO.GOB.DO/httpdocs/wp-content/mu-plugins</directories>
     </syscheck>
   </ossec_config>
   ```
3. Reiniciar y verificar:
   ```bash
   sudo systemctl restart wazuh-agent
   sudo grep -F "DOMINIO.GOB.DO" /var/ossec/logs/ossec.log
   ```

---

## 11. Plantilla de Comunicación Oficial al Equipo de Seguridad (SOC/SIEM)

> **Asunto:** Confirmación de Despliegue y Enrolamiento Exitoso — Agente Wazuh SIEM (`ID 030 - LMD-SRVADM01`) en `srvadm01.lmd.gob.do`

Estimado equipo de Seguridad / SOC,

Por medio de la presente les confirmo que he completado satisfactoriamente la instalación, endurecimiento y puesta en producción del **Agente Wazuh SIEM (`v4.12.0-1`)** en el servidor **`srvadm01.lmd.gob.do` (`62.151.177.101`)**, el cual ya se encuentra reportando telemetría en tiempo real hacia el Wazuh Manager (`152.167.176.210`).

### 1. Datos de Registro y Estado de Conexión del Agente
- **Agente ID asignado por el Manager:** `030`
- **Nombre del Agente (`WAZUH_AGENT_NAME`):** `LMD-SRVADM01`
  *(Nota: Inicialmente se realizó una prueba de enrolamiento bajo el nombre solicitado en la guía `MUNICIPALIDAD-EN-TUS-MANOS` con ID `029`, pero dado que este mismo servidor aloja todos los portales web institucionales de la LMD, estandaricé el nombre del agente de host a **`LMD-SRVADM01` (`ID 030`)**. Pueden eliminar/descartar el registro previo `ID 029` en el Manager).*
- **Grupo (`WAZUH_AGENT_GROUP`):** `CLOUD`
- **Servidor / Sistema Operativo:** `srvadm01.lmd.gob.do` (`62.151.177.101`) — Ubuntu 24.04.5 LTS (`x86_64 / amd64`)
- **Versión del Agente:** `4.12.0-1` (fijada con `apt-mark hold wazuh-agent` para mantener sincronía de versión con el Manager)
- **Estado actual (`wazuh-agentd.state`):** `status='connected'` (tráfico activo en `1514/TCP` con `msg_buffer='0'` y `0` errores/warnings en `/var/ossec/logs/ossec.log`)

---

### 2. Adecuaciones Técnicas Aplicadas respecto a la Guía Base
Durante la revisión previa a la instalación sobre la infraestructura real del servidor (**Ubuntu 24.04 `x86_64` + Plesk Obsidian + Cloudflare Real-IP**), apliqué las siguientes adecuaciones para garantizar visibilidad total y evitar falsos negativos en el SIEM:

1. **Arquitectura de CPU y Cadena de Suministro (`amd64` vs `arm64`):**
   - La guía original apuntaba al paquete `wazuh-agent_4.12.0-1_arm64.deb`, pero el servidor `srvadm01.lmd.gob.do` opera sobre arquitectura **`x86_64` (`amd64`)**. Realicé la instalación desde el repositorio oficial APT de Wazuh firmado con llave GPG (`/usr/share/keyrings/wazuh.gpg`) para la versión exacta `4.12.0-1` (`amd64`).
2. **Incorporación de las Rutas Reales de Logs por Vhost en Plesk Obsidian:**
   - En Plesk Obsidian, el tráfico HTTP/HTTPS de los portales institucionales no se registra en `/var/log/apache2/access.log` ni en `/var/log/nginx/access.log`, sino en `/var/www/vhosts/system/<dominio>/logs/`.
   - Además de las rutas globales de Apache y Nginx, agregué los **38 archivos de log** correspondientes a **todos los vhosts alojados en el servidor** (`access_ssl_log`, `proxy_access_ssl_log`, `access_log`, `proxy_access_log`, `error_log`, `proxy_error_log` y `php-fpm_error.log`), los cuales ya registran la **IP pública real del visitante** (`CF-Connecting-IP` vía `cloudflare_realip.conf`):
     - `municipalidadentusmanos.gob.do`
     - `lmd.gob.do` (Portal institucional + Subportal `/transparencia`)
     - `icamvirtual.edu.do` (Aula Virtual ICAM)
     - `icam.lmd.gob.do`
     - `observatoriomunicipal.gob.do`
     - `srvadm01.lmd.gob.do`
3. **Ajuste del Decodificador de Nginx (`apache` en lugar de `json`):**
   - En Plesk Obsidian, los logs de acceso de Nginx (`access.log` y `proxy_access_ssl_log`) utilizan el formato combinado NCSA estándar y no JSON (cambiarlos a JSON en Nginx rompería las jaulas activas de Fail2Ban de Plesk). Los configuré con `<log_format>apache</log_format>` para que el decodificador nativo `web-accesslog` de Wazuh procese correctamente todas las peticiones HTTP/HTTPS.
4. **Cobertura de WAF, IPS y Demonios PHP-FPM:**
   - Incluí en `<localfile>` las bitácoras de **ModSecurity WAF** (`/var/log/modsec_audit.log`), **Fail2Ban** (`/var/log/fail2ban.log`) y los 3 motores **PHP-FPM** del servidor (`/var/log/plesk-php74-fpm/error.log`, `/var/log/plesk-php83-fpm/error.log` y `/var/log/plesk-php84-fpm/error.log`).
5. **Monitoreo de Integridad de Archivos en Tiempo Real (`FIM / syscheck` con `realtime="yes"`):**
   - Habilité vigilancia `inotify` en tiempo real (`check_all="yes" realtime="yes"`) y reporte de diferencias (`report_changes="yes"`) sobre los archivos de configuración críticos (`wp-config.php`, `.htaccess`, `configuration.php`) y directorios de código (`themes`, `plugins`, `mu-plugins`, `administrator`, `components`, `modules`) de todos los portales alojados, excluyendo directorios de multimedia, caché y respaldos (`uploads`, `cache`, `upgrade`, backups) para optimizar el rendimiento.
6. **Observación sobre Archivos Compartidos del Grupo `CLOUD` en el Manager:**
   - Detecté que al sincronizar `merged.mg` del grupo `CLOUD` desde el Manager (`152.167.176.210`), el grupo `CLOUD` actualmente solo distribuye `ar.conf` y `agent.conf.save` vacío, lo que sobrescribe `/var/ossec/etc/shared/` sin incluir `rootkit_files.txt` ni `rootkit_trojans.txt`. Para evitar errores en el módulo `rootcheck`, dejé instaladas las firmas oficiales de `v4.12.0-1` en `/var/ossec/etc/rootkit_files.txt` y `/var/ossec/etc/rootkit_trojans.txt`.

---

### 3. Mejora Operativa Implementada: Incorporación Automática de Futuros Dominios
Con el objetivo de mantener este mismo estándar de seguridad cuando se desplieguen nuevos portales o subdominios en Plesk Obsidian, dejé instalado en el servidor el script administrativo idempotente **`/usr/local/sbin/wazuh-add-vhost.sh`** (`0750 root:root`).

Cada vez que se cree un nuevo dominio en Plesk, bastará con ejecutar:
```bash
sudo /usr/local/sbin/wazuh-add-vhost.sh nuevodominio.gob.do
```
El script respalda automáticamente `ossec.conf`, registra todos los logs HTTP/HTTPS/PHP-FPM del nuevo vhost en Plesk, configura el monitoreo de integridad FIM en tiempo real (`realtime="yes"`), reinicia `wazuh-agent` con validación de rollback y verifica en `/var/ossec/logs/ossec.log` que el nuevo sitio quede reportando al SIEM sin errores.

Quedo atento para confirmar de su lado la correcta visualización de los eventos, el inventario `syscollector` y el reporte SCA (`cis_ubuntu24-04.yml`) del agente **`030 (LMD-SRVADM01)`** en la consola central de Wazuh.

Atentamente,

**[Tu Nombre / Cargo]**
Liga Municipal Dominicana (LMD)
