---
tags: [kelor, wiki]
origen: "frontend/docs/wiki/Despliegue.md"
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Guía de Despliegue en IIS (Producción)

Esta guía documenta los pasos necesarios para desplegar la aplicación Frontend (Next.js) en un servidor con Internet Information Services (IIS). El proyecto está preparado para ejecutarse utilizando **HTTP Platform Handler** e integrarse con nuestro pipeline de GitHub Actions.

## 1. Requisitos del Servidor IIS

Para que Next.js funcione correctamente sobre IIS, el servidor de Windows debe tener instalados los siguientes componentes:

- **IIS (Internet Information Services)**: Habilitado desde las características de Windows.
- **Node.js**: Instalado globalmente en el servidor (preferiblemente v20 o superior). La ruta de `node.exe` debe estar en las variables de entorno del sistema (PATH).
- **HttpPlatformHandler v1.2**: Es el módulo oficial de Microsoft que permite a IIS actuar como proxy inverso para arrancar y gestionar procesos como el de Node.js. [Descargar aquí](https://www.iis.net/downloads/microsoft/httpplatformhandler).
- **Servidor FTP**: Configurado en IIS si se desea utilizar el despliegue automatizado por GitHub Actions.

## 2. Configuración del Application Pool (Grupo de aplicaciones)

En el administrador de IIS, crea un nuevo grupo de aplicaciones para el frontend con las siguientes características:
- **Versión de .NET CLR**: `Sin código administrado` (No Managed Code), ya que Node.js ejecutará el servidor, no ASP.NET.
- **Modo de canalización**: Integrada.
- **Identidad**: Si experimentas problemas de lectura/escritura (especialmente en la carpeta `.next/cache`), cambia la identidad del Pool a un usuario con privilegios sobre la carpeta del proyecto, o dale permisos explícitos al usuario `IIS AppPool\NombreDeTuPool` sobre el directorio raíz.

## 3. Preparación del Sitio en IIS

1. Crea un nuevo sitio en IIS apuntando a una carpeta vacía (por ejemplo: `C:\inetpub\wwwroot\kelor-frontend`).
2. Asigna el grupo de aplicaciones configurado en el paso anterior.
3. Asegúrate de configurar los **Bindings (Enlaces)** correspondientes (HTTP/HTTPS y dominio).

## 4. Archivos Críticos de Despliegue

El despliegue de nuestra aplicación requiere empacar la versión **Standalone** de Next.js, lo cual minimiza el tamaño y las dependencias de producción.

Los archivos base que deben existir en la raíz del servidor IIS son:
- `.next/standalone/`: Todo el código empaquetado de la aplicación.
- `.next/static/`: Activos estáticos generados por Next.js.
- `public/`: Archivos públicos como imágenes y favicon.
- `web.config`: Archivo maestro que configura el `HttpPlatformHandler`.
- `.env.production`: Variables de entorno, como la URL del backend (`BACKEND_TARGET`).
- `server.js`: Punto de entrada generado por Next.js (ligeramente modificado por nuestro CI para inyectar variables de entorno).

## 5. El archivo `web.config`

El repositorio ya cuenta con un archivo `web.config` preparado en la raíz del frontend. Este archivo intercepta todo el tráfico (`path="*"`) y se lo entrega a `node server.js`. Además:
- Inyecta el puerto dinámico de IIS (`%HTTP_PLATFORM_PORT%`) en la variable `PORT`.
- Elimina cabeceras CORS previas si es necesario para evitar colisiones.
- Escribe los logs de consola de Node.js en la carpeta `./logs/node.log`. (Se requiere crear la carpeta `logs/` si no existe).

## 6. Despliegue Automatizado (GitHub Actions)

El despliegue ya se encuentra automatizado mediante el archivo `.github/workflows/deploy.yml`. 

### Proceso interno del Workflow:
1. Instala dependencias y compila el proyecto (`npm run build`).
2. Copia la salida `standalone`, los archivos `static`, el `.env.production` y el `web.config` a una carpeta de preparación.
3. Se conecta al servidor IIS por medio de **FTP**.
4. **Protección de archivos en uso**: Antes de transferir los nuevos archivos, el script coloca un archivo llamado `app_offline.htm` en la raíz de IIS. Esto es una convención nativa que le dice a IIS que detenga el Application Pool y libere los archivos temporalmente, evitando errores de "Archivo bloqueado" durante el reemplazo.
5. Sincroniza todos los archivos (borrando archivos viejos obsoletos) y al finalizar elimina el `app_offline.htm` para reactivar la aplicación.

> [!WARNING]
> En `.github/workflows/deploy.yml`, el paso de **Health check** está deshabilitado intencionalmente (`exit 0`). Esto se configuró de tal manera para evitar falsos positivos que causen Rollback automatizados innecesarios mientras se estabiliza la infraestructura de Cloudflare y los accesos Zero Trust.

## 7. Solución de Problemas Comunes

- **Error 502.3 Bad Gateway**: Generalmente ocurre porque `node.exe` no está en el PATH del servidor, o porque la aplicación crasheó al iniciar. Revisa el archivo de log en la carpeta `./logs/node.log`.
- **Archivos CSS o estáticos devolviendo error 404**: Asegúrate de que las carpetas `.next/static` y `public/` estén transferidas correctamente al mismo nivel que `server.js`.
- **Errores de variables de entorno**: Verifica que el archivo `.env.production` tenga la inyección del helper de Next (`require("@next/env").loadEnvConfig`) correctamente implementada en la cabecera del `server.js`, lo cual es realizado automáticamente por nuestro CI.

---
Proyecto: [[KOC]]
