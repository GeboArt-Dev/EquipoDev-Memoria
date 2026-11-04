# Actualizaciones de Municipalidad mediante GitHub Releases
Fecha: 2026-11-04. Alcance: inspección estática del checkout METM; no publicación ni prueba de actualización en producción.

## Implementación comprobada
- functions.php:32 carga inc/theme-github-updater.php.
- Repositorio predeterminado Liga-Municipal-Dominicana/municipalidad; endpoint /repos/Liga-Municipal-Dominicana/municipalidad/releases/latest (updater:10-29).
- Credencial: opción metm_github_token, luego constante GITHUB_TOKEN, luego METM_THEME_GITHUB_TOKEN (updater:76-92). La interfaz la llama Licencia; no existe validación de licencia comercial. Configurado solo indica cadena no vacía (101-105).
- Consulta con Bearer y timeout 15s; errores HTTP/red/JSON retornan null silenciosamente (33-74).
- Filtro pre_set_site_transient_update_themes (181) compara Version de style.css con tag sin prefijo v/V. Ignora borradores y prereleases. Solo registra actualización cuando versión remota es mayor (139-179). Versión local inspeccionada: 4.3.29.
- Selecciona primer asset cuyo nombre termina .zip. Prefiere assets[].url; no usa source code ZIP automático como fallback (116-136).
- Filtro http_request_args añade Bearer para github.com, api.github.com y objects.githubusercontent.com; assets usan Accept application/octet-stream (183-223).
- No se encontró auto_update_theme ni activación de instalación automática en el tema. La búsqueda usa mecanismo nativo WP; instalación manual o habilitación explícita en Apariencia > Temas. Core local wp-includes/update.php:1098 programa búsqueda twicedaily; wp-admin/includes/class-wp-automatic-updater.php:225-227 consulta auto_update_themes. Cron y políticas del servidor condicionan la ejecución.

## Pasos para administrador WordPress
1. Abrir METM > Actualizaciones GitHub, introducir token con lectura del repositorio/release en Licencia y Guardar licencia.
2. Abrir Escritorio > Actualizaciones y comprobar de nuevo. Confirmar versión nueva.
3. Actualizar ahora; para instalación desatendida habilitar actualizaciones automáticas del tema en Apariencia > Temas, si WordPress lo permite.
4. Si no aparece: verificar tag superior, release estable publicado, asset ZIP adjunto, acceso del token y conectividad. Configurado no prueba que el token funcione.

## Publicación
Script real: release/create-publish-theme-release.ps1. Requiere git y gh autenticado. Usa Development y origin/Development por defecto. Versionar style.css, confirmar todo el código y enviarlo a la rama que se empaquetará. Genera release/municipalidad.zip plano desde git archive de BaseRef; valida style.css dentro del ZIP y publica tag vX.Y.Z con ese asset. Cambios locales sin commit no entran al ZIP. La acción release puede cambiar a Development, confirmar style.css y hacer push. No se ejecutó ninguna acción de publicación en esta revisión.

## Límites
No se verificaron token, opciones de sitio, último release remoto ni instalación real. No hay evidencia para afirmar funcionamiento en producción. Inicializador /start --check: vault D:/EquipoDev-Memoria detectado vía entorno, REST conectada y acceso directo autorizado; no escribió configuración local.

## Trazabilidad completa de implementación (ampliación 2026-11-04)
Las referencias al updater corresponden a inc/theme-github-updater.php del checkout inspeccionado.

| Paso | Implementación y evidencia |
|---|---|
| Carga | functions.php:32 require_once desde get_stylesheet_directory(). El código debe cargarse para registrar los hooks; si el tema no está activo o un child theme cambia la ruta, no asumir disponibilidad. |
| Configuración | updater:10-30 define constantes OWNER, REPO, THEME_SLUG, TOKEN y RELEASE_ENDPOINT solo si no están definidas. Se pueden definir antes en wp-config.php. |
| Menú | admin_menu (:238) llama register_settings_page (:227), add_submenu_page bajo metm-admin, capacidad manage_options, slug metm-theme-github-updater (:229-235). |
| Registro del dato | admin_init (:254) registra grupo metm_theme_github_updater y opción metm_github_token (:244-250), string, sanitize_text_field, valor inicial vacío. |
| Formulario | render_settings_page exige manage_options (:260); POST a options.php (:296); settings_fields del mismo grupo (:297); input password id/name metm_github_token (:304-307); submit Guardar licencia (:318). |
| Nonce y guardado | Core wp-admin/includes/plugin.php:2354-2357 emite option_page, action update y nonce del grupo. wp-admin/options.php:29-48 controla capacidad, :246 valida nonce y :345 ejecuta update_option para opciones permitidas. No hay endpoint AJAX propio. |
| Lectura | get_auth_token (:77-89): get_option metm_github_token si no vacío, luego constante PHP GITHUB_TOKEN, luego constante PHP METM_THEME_GITHUB_TOKEN. NO se lee getenv ni variables de entorno automáticamente. |
| Estado UI | license_configured (:101-103) comprueba únicamente cadena no vacía. La UI repuebla el input password con el token efectivo; password oculta visualmente, no cifra el HTML ni el almacenamiento. |
| Petición release | request_latest_release (:34-72) usa token, Accept application/vnd.github+json, User-Agent WordPress, X-GitHub-Api-Version 2022-11-28, Authorization Bearer cuando existe, wp_remote_get timeout 15. |
| Respuesta | Errores WP_Error, HTTP fuera de 2xx, body vacío o JSON no objeto retornan null (:53-69); no hay log/mensaje de error propio. |
| Detección | pre_set_site_transient_update_themes (:181) llama check_github_update; requiere checked, tema existente, tag, release estable (:143-158). Extrae Version de style.css; quita v/V del tag; version_compare local < remoto (:161-169). |
| Paquete | pick_package_url (:117-136) elige primer asset con nombre .zip, prioriza API asset.url, luego browser_download_url. No usa zipball_url ni source archive automático. |
| Oferta a WordPress | transient.response[municipalidad] recibe theme, new_version, url de release, package de asset (:170-175). WordPress muestra la actualización y conserva su caché nativa. No hay TTL propio en updater. |
| Descarga | Core Theme_Upgrader lee transient y pasa package al motor (class-theme-upgrader.php:305-327); WP_Upgrader:337 llama download_url. Filtro http_request_args (:224) añade Bearer (:211), Accept octet-stream para /releases/assets/ (:213-214). Otros requests a hosts permitidos reciben Accept JSON. |
| Alcance auth | should_attach_auth permite github.com, api.github.com, objects.githubusercontent.com (:194); el filtro aplica a requests HTTP de WordPress a esos hosts, no solo al repo de este tema. |
| Instalación | Core WP_Upgrader gestiona descarga, descompresión, WP_Filesystem, selección de origen y copia; Theme_Upgrader se encarga de destino raíz themes, reemplazo/backup y limpieza de caché. El updater no implementa escritor de archivos ni upgrader_source_selection. |
| Automática | La oferta no habilita instalación desatendida. Core class-wp-automatic-updater.php:225-227 consulta auto_update_themes y aplica filtros/políticas. Requiere opt-in y ejecución cron viable. |

### Configuración mínima alternativa por constante
Preferir registrar el token mediante la pantalla existente. Como alternativa, definir en wp-config.php antes de cargar WordPress:

```php
// Marcador: sustituir por una credencial real fuera del repositorio del tema.
define('METM_THEME_GITHUB_TOKEN', 'REEMPLAZAR_POR_TOKEN_DE_LECTURA');
```

No crear esa constante dentro del ZIP distribuido. Si metm_github_token ya contiene un valor, tiene precedencia sobre esta constante; una credencial vieja en la opción puede impedir usar la nueva constante. GITHUB_TOKEN también es una constante PHP en este código: una variable de entorno homónima por sí sola no se consume. No se consultaron ni mostraron credenciales reales.

### ZIP plano: dependencia que debe validarse
El script usa git archive sin --prefix y exige style.css en raíz. El asset se llama municipalidad.zip. Core wp-admin/includes/file.php:1222-1240 intenta tomar Content-Disposition attachment; filename=... y renombrar el archivo temporal. WP_Upgrader:378 deriva directorio temporal del nombre; :575-588 selecciona la única carpeta interna si existe o conserva el directorio de extracción para ZIP plano; :642-643 usa basename(source) como carpeta de destino debajo de themes. Por ello, con el ZIP plano y URL API numérica, el nombre de descarga efectivo importa. El updater no corrige el slug mediante upgrader_source_selection. No se verificó una descarga real, su Content-Disposition, el renombrado temporal ni el destino final: no afirmar que el ZIP plano garantiza por sí solo themes/municipalidad.

### Requisitos de una implementación endurecida (propuestos, no implementados)
Validar credenciales con respuesta visible sin mostrar secretos; seleccionar asset por nombre exacto; garantizar directorio municipalidad al instalar (empaquetado explícito o selección de origen controlada); limitar auth al repositorio/asset pertinente; registrar fallos API y verificar paquete, versión y destino en staging. Mantener distinción entre detectar nuevas releases y activar instalación automática.
