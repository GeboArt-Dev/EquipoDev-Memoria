---
tags: [agendysuite, arquitectura, cpanel, revelacion]
tipo: auditoria-arquitectura
proyecto: AgendySuite
fase: revelacion
fecha: 2026-11-18
referencia: "[[AgendySuite]]"
autor: "Software Architect"
---

# Auditoría Técnica de Arquitectura: Viabilidad, Rendimiento y Hardening para cPanel

- **Proyecto**: [[AgendySuite]]
- **Dominio**: Backend Go, Frontend Next.js, PostgreSQL, Infraestructura Hosting cPanel / CloudLinux
- **Fase**: Metodología RESPIRA® - Etapa R (Revelación / Auditoría Técnica)
- **Estado**: Dictamen Emitido

---

## 1. Diagnóstico Epistémico y Causa Raíz del Fallo Reciente

### 1.1. Análisis RCA del Error de Inicialización de Base de Datos
```text
Error preparando la base de datos para Development: no se pudo asegurar la existencia de la base de datos agendysuite_dev: failed to connect to user=postgres database=postgres: [::1]:5433 (localhost): dial error: dial tcp [::1]:5433: connectex: No connection could be made because the target machine actively refused it.
```

- `[Seguro]` El fallo es producto de un acoplamiento en `backend/config/db.go` dentro de la función `ensureDatabaseExists()`, la cual se activa automáticamente cuando `STARTUP_ENVIRONMENT=LOCAL` (o cuando dicha variable está ausente en el archivo `.env`, cayendo por defecto a `local`).
- `[Seguro]` Dicha rutina intenta conectarse a la base de datos administrativa de mantenimiento `postgres` como superusuario en el puerto `5433` (resolviendo `localhost` a la dirección IPv6 `[::1]:5433`). Al no estar levantado el demonio PostgreSQL en dicho puerto local o rechazar conexiones IPv6, el proceso aborta con `log.Fatalf`.
- `[Seguro]` **Inviabilidad en cPanel**: En un entorno cPanel (especialmente alojamiento compartido o cuentas no-root), los usuarios carecen de permisos de superusuario (`postgres`) y no tienen acceso a la base de datos de mantenimiento `postgres`. Además, cPanel asigna prefijos obligatorios (`cpaneluser_dbname`, `cpaneluser_dbuser`) y gestiona la creación de esquemas mediante cPanel API o interfaz web. Si `STARTUP_ENVIRONMENT` se mantiene en `LOCAL` al desplegar en cPanel, el binario Go colapsará en el arranque al intentar ejecutar DDL de mantenimiento contra `postgres:5433`.

---

## 2. Topología y Modo de Ejecución en cPanel

### 2.1. Evaluación Comparativa de Modos de Ejecución

| Modo de Ejecución | Viabilidad en cPanel | Evaluación de Rendimiento | Evaluación de Seguridad | Veredicto Arquitectónico |
|---|---|---|---|---|
| **A. Application Manager (Phusion Passenger)** | **Baja / No Soportado para Go** | Regular en Node.js, nulo para binarios Go puros (requiere wrappers WSGI/CGI no oficiales). | Media. Sujeto a fallos de IPC entre Passenger y el runtime. | **Descartado**. Incompatible con el ciclo de vida del ejecutable Go. |
| **B. Docker Containers en cPanel** | **Condicional (Solo VPS/Root)** | Óptima. Aislamiento total de dependencias. | Alta. Sandbox de red y sistema de ficheros. | **Descartado para Shared Hosting**. Requiere privilegios root en WHM y CloudLinux Container Manager. |
| **C. Daemon Go (Systemd / PM2 / Watchdog) + Apache Reverse Proxy** | **100% Viable (Universal)** | Excelente. Go corre como ELF x86_64 compilado nativo, latencia < 2ms, uso de RAM < 35MB. | Muy Alta si se aplica binding exclusivo a `127.0.0.1` y binario fuera de `public_html`. | **Arquitectura Aprobada**. Estándar de la industria para Go en cPanel. |

```mermaid
flowchart TD
    subgraph Internet ["Perímetro Externo (HTTPS:443)"]
        CLIENT["Cliente / Navegador Web"]
    end

    subgraph cPanelServer ["Servidor cPanel / CloudLinux"]
        subgraph Perimeter ["Apache Web Server (DocumentRoot)"]
            APACHE["Apache 2.4 con mod_proxy + SSL"]
            HTACCESS["~/public_html/.htaccess\n(Reverse Proxy & Header Rewrites)"]
        end

        subgraph PrivateArea ["Espacio Privado Aislado (~/)"]
            ENV[".env (Permisos 0600)"]
            BIN["agendysuite-api (ELF Linux x64)"]
            UPLOADS["uploads/ (Almacenamiento y Docs)"]
            CERTS["certificados_dgii/ (Cifrados AES-GCM)"]
        end

        subgraph LocalNetwork ["Red Loopback Interna (127.0.0.1)"]
            DAEMON["Proceso Daemon Go (Puerto 8089)"]
        end

        subgraph DataLayer ["Capa de Datos"]
            PG_LOCAL["PostgreSQL cPanel (Puerto 5432)\nPrefijo: cpaneluser_agendysuite"]
            PG_REMOTE["PostgreSQL Gestionado (Supabase/Neon/RDS)\nSSL Pooler (Puerto 6543 / 5432)"]
        end
    end

    CLIENT -->|HTTPS /api/*| APACHE
    APACHE --> HTACCESS
    HTACCESS -->|ProxyPass http://127.0.0.1:8089| DAEMON
    DAEMON -.->|Lee configuración| ENV
    DAEMON -.->|Lee/Escribe archivos| UPLOADS
    DAEMON -.->|Carga claves| CERTS
    DAEMON -->|Conexión pgxpool| PG_LOCAL
    DAEMON -.->|Alternativa Cloud| PG_REMOTE
```

---

## 3. Restricciones Críticas y Requerimientos de Infraestructura

### 3.1. Restricción de Puertos y Bindings de Red
- `[Seguro]` Go no puede ni debe hacer bind en puertos privilegiados (`80`, `443`) en cPanel.
- `[Seguro]` El backend DEBE forzar su escucha en `127.0.0.1:<PORT>` (e.g. `127.0.0.1:8089`) mediante `LISTEN_ADDR=127.0.0.1:8089`.
- `[Seguro]` Queda estrictamente prohibido utilizar `0.0.0.0` en cPanel: un bind en `0.0.0.0:8089` expondría la API sin pasar por las reglas de filtrado de Apache, mod_security, ni certificados TLS gestionados por cPanel AutoSSL/cPanel Comodo.

### 3.2. Gestión de PostgreSQL en cPanel
- `[Seguro]` **Puerto**: El servicio PostgreSQL interno en cPanel escucha en el puerto estándar `5432` (a diferencia del entorno de desarrollo local configurado en `5433`).
- `[Seguro]` **Bypass de Creación Automática de Bases**: En cPanel DEBE configurarse obligatoriamente `STARTUP_ENVIRONMENT=REMOTO` en el archivo `.env`. Con este ajuste, el método `shouldEnsureDatabaseExists()` retorna `false`, evitando que el software intente conectarse a la base `postgres` inexistente o sin privilegios.
- `[Probable]` Si el hosting cPanel no tiene habilitado el módulo PostgreSQL en WHM (común en proveedores que solo ofrecen MySQL/MariaDB), la arquitectura debe respaldarse con PostgreSQL gestionado remoto (Supabase / Neon) vía pooler con `sslmode=require`.

---

## 4. Hardening de Seguridad Perimetral y Almacenamiento

### 4.1. Aislamiento Estricto de DocumentRoot (`public_html`)
- `[Seguro]` **Anti-Patrón de Fuga de Credenciales**: Ningún archivo `.env`, binario Go compilado, ni certificado digital DGII (`.p12`) puede residir dentro del directorio público `~/public_html/`. Si Apache sufre un error de configuración o `mod_proxy` se deshabilita, un archivo `.env` en `public_html` sería descargable públicamente.
- **Estructura de Directorios Recomendada**:
  ```text
  /home/cpaneluser/
  ├── agendysuite-backend/          <-- FUERA DE public_html
  │   ├── agendysuite-api          <-- Binario compilado (chmod 0700)
  │   ├── .env                     <-- Variables sensibles (chmod 0600)
  │   └── uploads/                 <-- Subidas privadas
  └── public_html/                 <-- ÁREA PÚBLICA APACHE
      ├── .htaccess                <-- Directivas mod_proxy hacia 127.0.0.1:8089
      └── index.html (o frontend)  <-- Assets estáticos
  ```

### 4.2. Configuración Canónica de `.htaccess` (Apache Reverse Proxy)
Para canalizar las peticiones hacia el daemon Go manteniendo la seguridad y las cabeceras reales de cliente:

```apache
# ~/public_html/.htaccess
RewriteEngine On

# 1. Prohibir acceso a archivos ocultos y sensibles
<FilesMatch "^\.">
    Order allow,deny
    Deny from all
</FilesMatch>

# 2. Inyección de Headers de Seguridad y Proxy
RequestHeader set X-Forwarded-Proto "https"
RequestHeader set X-Real-IP %{REMOTE_ADDR}s

# 3. Reverse Proxy hacia el Daemon Go en Loopback
RewriteCond %{REQUEST_URI} ^/api/ [NC,OR]
RewriteCond %{REQUEST_URI} ^/uploads/ [NC]
RewriteRule ^(.*)$ http://127.0.0.1:8089/$1 [P,L]

ProxyPassReverse / http://127.0.0.1:8089/
```

### 4.3. Propagación de Cabeceras Reales e IP en Go (Chi)
- `[Seguro]` En `backend/cmd/api/main.go`, el enrutador Chi debe incorporar `middleware.RealIP` antes del logger y de los handlers de autenticación. De lo contrario, todas las peticiones registrarán `127.0.0.1` como dirección IP de origen, anulando la auditoría de seguridad y el rate limiting.

---

## 5. Rendimiento y Gobernanza de Recursos (CloudLinux / LVE)

### 5.1. Restricciones LVE en Entornos cPanel Compartidos
Los servidores cPanel con CloudLinux imponen límites rígidos por usuario:
1. **Memoria Física (PMEM)**: Comúnmente entre 1024 MB y 2048 MB.
2. **Procesos Concurrentes (NPROC)**: Límite de 50 a 100 procesos.
3. **Conexiones Concurrentes (EP / Entry Processes)**: Límite de 20 a 40 conexiones simultáneas.
4. **Uso de CPU**: Entre 100% y 200% (1 a 2 cores lógicos).

### 5.2. Evaluación de Impacto: Go vs Node.js Next.js
- `[Seguro]` **Backend Go**: Consumo nominal en reposo de 15 MB a 35 MB de RAM. Inicia en < 50ms. No satura NPROC al usar un único proceso multihilo con goroutines ligeras. Excelente compatibilidad con LVE.
- `[Seguro]` **Frontend Next.js (Node.js Standalone)**: Un proceso de Node.js Next.js 16 consume típicamente entre 250 MB y 500 MB en reposo, con picos de > 800 MB durante Server-Side Rendering (SSR). Ejecutar simultáneamente Go + Node.js Next.js en una cuenta cPanel con 1 GB de RAM provocará caídas por Out-Of-Memory (OOM / Error 503 Service Temporarily Unavailable de LVE).
- `[Probable]` **Recomendación de Rendimiento**:
  - Opción recomendada: Desplegar el frontend Next.js como SPA estático (`output: 'export'`) servido directamente por Apache desde `public_html`, o alojarlo en un servicio Edge (Cloudflare Pages / Netlify) conectado vía API al backend en cPanel. Esto libera el 100% de la cuota LVE para el backend Go y la base de datos.

### 5.3. Sintonización del Pool de Base de Datos (`pgxpool`)
- `[Seguro]` El pool de conexiones en `backend/config/db.go` debe limitarse explícitamente para evitar agotar las conexiones máximas permitidas de PostgreSQL en cPanel (`max_connections` del servidor suele ser 100 compartido entre todos los sitios).
- Parámetros canónicos para cPanel:
  - `MaxConns`: 15 conexiones.
  - `MinConns`: 2 conexiones.
  - `MaxConnIdleTime`: 5 minutos.
  - `MaxConnLifetime`: 30 minutos.

---

## 6. Semáforo de Madurez Técnica (Metodología RESPIRA®)

| Dimensión Técnica | Semáforo | Hallazgo Principal | Mitigación Inmediata |
|---|:---:|---|---|
| **Arquitectura de Ejecución** | 🟡 **AMARILLO** | Go no se integra en Passenger nativo; requiere orquestación daemon independiente. | Configurar proceso en background con watchdog / cron `@reboot` y Apache `mod_proxy`. |
| **Configuración de Base de Datos** | 🔴 **ROJO** | Fallo crítico en `ConnectDB`: acoplamiento a base `postgres` local en puerto 5433 (`::1`). | Establecer `STARTUP_ENVIRONMENT=REMOTO` y parametrizar puerto `5432` con prefijos cPanel. |
| **Seguridad Perimetral y Secretos** | 🟡 **AMARILLO** | Riesgo de exposición si `.env` o certificados se ubican dentro de `public_html`. | Reubicar directorio de trabajo fuera de `public_html` con permisos UNIX `0600` en `.env`. |
| **Rendimiento y Cuotas LVE** | 🟢 **VERDE** (Backend) / 🔴 **ROJO** (Fullstack Node) | Go es sumamente ligero (<35MB RAM). Next.js standalone compromete cuota LVE de 1GB. | Exportar frontend estático a `public_html` o hospedar frontend en CDN Edge. |
| **Protección contra Abuso** | 🟡 **AMARILLO** | Ausencia de Rate Limiting en memoria en Go; riesgo de consumir Entry Processes (EP). | Implementar middleware de Rate Limiting en endpoints públicos (`/api/auth/*`). |

---

## 7. Plan de Acción y Tareas de Implementación

### Fase 1: Remediación del Arranque y Conectividad DB (Inmediato)
1. **Separación de Entorno en `.env` de cPanel**:
   Configurar explícitamente:
   ```env
   STARTUP_ENVIRONMENT=REMOTO
   DATABASE_PROFILE=Production
   LISTEN_ADDR=127.0.0.1:8089
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_USER=cpaneluser_dbuser
   DB_PASSWORD=secreto_seguro
   DB_NAME=cpaneluser_agendysuite
   ```
2. **Corrección en `backend/config/db.go`**:
   Permitir que la variable `DB_PORT` respete el valor inyectado en modo remoto y omitir cualquier intento de inspección de la base de datos `postgres` cuando `startupEnv != StartupEnvironmentLocal`.

### Fase 2: Hardening del Servidor Web y Proxy (Despliegue)
1. Crear el script de compilación para Linux de 64 bits:
   ```bash
   CGO_ENABLED=0 GOOS=linux GOARCH=amd64 go build -ldflags="-s -w" -o agendysuite-api ./cmd/api
   ```
2. Configurar `~/public_html/.htaccess` con las reglas de reverse proxy y cabeceras `X-Real-IP` y `X-Forwarded-Proto`.
3. Inyectar `middleware.RealIP` en el router Chi de `backend/cmd/api/main.go`.

### Fase 3: Automatización de Resiliencia del Proceso
1. Crear un script watchdog en `~/agendysuite-backend/watchdog.sh` para verificar cada 5 minutos si el puerto `8089` responde; en caso negativo, relanzar el proceso Go en segundo plano.
2. Registrar el watchdog en la interfaz de **Cron Jobs** de cPanel:
   ```cron
   */5 * * * * /home/cpaneluser/agendysuite-backend/watchdog.sh > /dev/null 2>&1
   @reboot /home/cpaneluser/agendysuite-backend/watchdog.sh > /dev/null 2>&1
   ```
