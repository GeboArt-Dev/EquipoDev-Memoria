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

## 7. Pasos obligatorios después de cada despliegue

Origen: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 015 - rendimiento-imagenes-catalogo-portada|ADR 015]] y [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - cache-formato-imagen-lcp-movil|Fix - cache-formato-imagen-lcp-movil]].

> [!NOTE]
> **Desde frontend v1.3.4 el workflow `deploy.yml` hace solo estos pasos** ([[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - automatizar-post-despliegue|Fix - automatizar-post-despliegue]]):
> - Conserva `.next/cache` en el servidor (`--exclude '^\.next/cache/'`).
> - Si el commit cambia `next.config.js`, `proxy.ts` o `src/lib/image-accept.ts`, o si se lanza a mano con `limpiar_cache_imagenes`, borra `.next/cache/images` y purga Cloudflare (`<host>/_next/image`; nunca "Purge everything").
> - Siempre calienta las imágenes, comprueba `/es`, `/api/keepalive` y el formato WebP, y revisa el `node.log` más reciente.
>
> Requiere en GitHub (repo frontend): el secreto `CF_API_TOKEN`, la variable `CF_ZONE_ID` y la variable `SITE_URL` en cada entorno. Si falta alguno, el paso correspondiente se salta con un aviso.
>
> **Lo que queda manual:** revisar los avisos (`::warning::`) del log de Actions. Los pasos de abajo siguen siendo válidos para hacerlos a mano si el workflow avisa o si se despliega por otra vía.

**Por qué:**
- Hasta v1.3.3 el despliegue sincronizaba borrando archivos obsoletos y vaciaba `.next\cache\images` en el servidor.
- El optimizador de imágenes genera cada imagen nueva de una en una. Por eso, la primera visita de un catálogo grande o de la portada tarda varios segundos.

**Pasos (manuales, si el workflow avisa):**
1. **Calentar la caché de imágenes** desde el repo `frontend`, justo después de desplegar y antes de avisar al cliente:
   - Test: `npm run warm:images -- --base https://tiendafrontendtest.kelororiginalclothing.com`
   - Producción: lo mismo con su URL.
   - Debe terminar con `Fallidas: 0`. Si hay fallos, se puede repetir; `--strict` hace que salga con 1.
2. **Comprobar el formato en Cloudflare.** Pide dos veces la misma URL de `/_next/image` copiada de la página, una con `Accept: image/jpeg` y otra con `Accept: image/webp`:
   ```bash
   curl -s -o /dev/null -D - -H "Accept: image/webp" "<URL de /_next/image>" | grep -i "content-type\|cf-cache-status"
   ```
   Las dos deben devolver `content-type: image/webp`, y la segunda `cf-cache-status: HIT`.

**Purgar `/_next/image*` en Cloudflare** solo cuando:
- cambie la configuración de imágenes (`formats`, `deviceSizes`, `imageSizes` o calidad en `next.config.js`);
- o cambie la normalización del `Accept` en `proxy.ts`.

Después de purgar, repite los pasos 1 y 2.

> [!CAUTION]
> No borres la carpeta `.next` entera en el servidor: contiene el build que ejecuta Node. Windows lo permite con la tienda en marcha porque Node no mantiene abiertos esos archivos, pero las páginas aún no cargadas dan 500 y, al siguiente reinicio (reciclaje o apagado por inactividad), la tienda da 502 hasta redesplegar. Para limpiar la caché de imágenes, borra solo `.nextcacheimages` y repite los pasos 1 y 2.

**Ping interno contra el apagado por inactividad** (desde v1.3.2; ver [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - keepalive-pool-iis|Fix - keepalive-pool-iis]]):
- Configúralo una vez por pool, no en cada despliegue. Las variables van en la configuración de variables de entorno del pool IIS, no en el repo ni en `deploy.yml`. Las variables del pool sobreviven a los despliegues, pero hay que volver a crearlas si se recrea el pool.
  - Test (`development-test`):
    - `KEEPALIVE_URL=https://tiendafrontendtest.kelororiginalclothing.com/api/keepalive`
    - `KEEPALIVE_ALLOWED_HOSTS=tiendafrontendtest.kelororiginalclothing.com` (obligatoria: si falta, el ping se rechaza).
  - Producción: las mismas dos variables, con su dominio.
- Después de añadirlas o cambiarlas, recicla el pool.
- **Secreto de confianza con el backend** (desde v1.4.0, ADR 017). En el mismo sitio, las variables de entorno del pool, añade `LEGACY_BFF_TRUST_SECRET`.
  - **Valor:** el mismo que `BFF_CONFIANZA_SECRET` del archivo de secretos del backend de ese entorno, con 32 caracteres o más.
  - **Cómo generarlo y dónde va el del backend:** [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Guía - secretos backend|Guía - secretos backend]].
  - **Dónde no va:** en `.env.production`, en el repo ni en `deploy.yml`.
  - **Si falta:** el BFF no envía la IP real del cliente al backend.
  - Recicla el pool después de añadirlo.
- **En cada despliegue**, comprueba que `logs/node.log` contiene `[keepalive] activo (intervalo ~120 s).`.
  - Si aparece `[keepalive] inactivo: KEEPALIVE_URL no definida.`, Node no recibió las variables del pool.
  - Si aparece `[keepalive] URL rechazada` o avisos de ping con código HTTP (por ejemplo 3xx o 403), revisa la allowlist y que Cloudflare (Access, WAF o reglas de redirección) no bloquee `/api/keepalive`.
- El ping no evita el arranque en frío tras un reciclaje periódico del pool ni tras un despliegue: para eso está el paso 1.

> [!WARNING]
> Cloudflare guarda una sola versión de cada URL e ignora `Vary: Accept`. En cualquier prueba manual contra el CDN, envía siempre `Accept: image/webp`. Hasta la versión 1.3.1, una petición sin WebP podía dejar un JPEG cacheado para todos. Detalle en [[Aprendizaje - cdn ignora vary accept en next image]].

## 8. Solución de Problemas Comunes

- **Error 502.3 Bad Gateway**: Generalmente ocurre porque `node.exe` no está en el PATH del servidor, o porque la aplicación crasheó al iniciar. Revisa el archivo de log en la carpeta `./logs/node.log`.
- **Archivos CSS o estáticos devolviendo error 404**: Asegúrate de que las carpetas `.next/static` y `public/` estén transferidas correctamente al mismo nivel que `server.js`.
- **Errores de variables de entorno**: Verifica que el archivo `.env.production` tenga la inyección del helper de Next (`require("@next/env").loadEnvConfig`) correctamente implementada en la cabecera del `server.js`, lo cual es realizado automáticamente por nuestro CI.

---
Proyecto: [[KOC]]
