---
tipo: auditoria
proyecto: SLS
fecha: 2026-12-01
estado: parcial-solo-lectura
tags: [sls, auditoria, produccion, seguridad]
---

# Auditoría de estructura de producción (Server-CapaPresentacionAdmin)

Proyecto: [[SLS]] · Modo: solo lectura. Secretos enmascarados (`****`).

> [!WARNING] Limitación del entregable
> El agente `architect` no dispone de shell (`Get-ChildItem`, `Get-FileHash`) ni de listado de directorios. Solo puede leer archivos por ruta exacta. Los puntos 1 y 2 (inventario y diff de carpetas, hashes) **no se pudieron ejecutar**. Se incluye el script de la sección 6 para que `backend-dev` u otro rol con shell lo ejecute. Los puntos 4 y 5 se basan en archivos leídos de verdad.

## 1. Inventario de estructura
[Seguro] No ejecutado por falta de herramienta de listado. Ver script (sección 6).
Archivos confirmados por lectura directa:
- `Server-CapaPresentacionAdmin/Web.config` (112 líneas)
- `Server-CapaPresentacionAdmin/connections.config` (11 líneas)

## 2. Comparación con `CapaPresentacionAdmin/`
[Seguro] El diff de carpetas y hashes no se pudo ejecutar. Sí se comparó `Web.config` línea por línea.

| Aspecto | Repo (Development) | Producción |
|---|---|---|
| `compilation` | `debug="true"` | sin `debug` (Release) |
| Nombre de cookie auth | `.SMARTLOGISTICSOLUTIONS` | `.SMARTLOGISTICSOLUTIONS_V2` |
| `httpCookies` | ausente | `httpOnlyCookies=true`, `requireSSL=false` |
| `forms requireSSL` | ausente | `false` explícito |
| bindingRedirects | 11 | 14 (agrega System.Memory, Buffers, Threading.Tasks.Extensions) |
| Handlers | ausentes | `ExtensionlessUrlHandler` reemplazado, quita OPTIONS/TRACE |
| Comentario final | no | `ProjectGuid: 2E5A7EC8-896E-400F-B03F-2BC646A4FD22` (marca de otra herramienta de despliegue) |
| appSettings | AppVersion 1.0.1, Correo, Clave | iguales |
| Claves WhatsApp | **no existen** | **no existen** |
| `connections.config` | configSource | configSource (contenido no comparado contra repo) |

Interpretación: [Seguro] producción es un `Web.config` evolucionado del repo, no uno ajeno. Hubo un cambio deliberado de cookie y endurecimiento de handlers. [Probable] el repo está atrasado respecto a lo que se publica.

## 3. Hipótesis de por qué cambió
1. [Probable] Publicación compilada (Web Deploy o Publish a carpeta). Esa salida tiene `bin/` con DLLs y `Views/` sin `.cs`, así que la estructura se ve distinta del proyecto fuente. Se confirma con la sección 6.
2. [Probable] Existe otra rama o copia local con la versión V2, porque el cambio de cookie a `_V2` y los redirects nuevos no están en `Development`. La cookie `_V2` invalida las sesiones antiguas, lo que apunta a un despliegue mayor deliberado.
3. [Probable] Alguien publicó desde otra máquina o IDE sin commit.
4. [Probable] La marca `ProjectGuid` al final del config sugiere que lo tocó un script o herramienta externa (o un asistente de IA).
5. [Especulando] Nuevos controladores o módulos en `bin/*.dll` sin fuente en el repo. Confirmar con el comparador de ensamblados.
6. [Especulando] Hay `.bak`, `.zip` o backups en la raíz. Verificar con el script.

## 4. Web.config de producción
- `connectionStrings` va por `configSource="connections.config"` (no hay cadenas en Web.config).
- Conexiones (nombre → servidor / base). Contraseñas enmascaradas:
  - `...Settings.Conexion` → `SQL5110.site4now.net` / `db_aa1fe7_delivery` / usuario `db_aa1fe7_delivery_admin` / pass `****`
  - `...Settings.Conexion1` → `SQL5099.site4now.net` / `db_aa1fe7_kelor` / usuario `*_admin` / pass `****`
  - `...Settings.Conexion2` → `SQL5083.site4now.net` / `db_aa1fe7_mayatienda` / usuario `*_admin` / pass `****`
  - Las tres usan la misma contraseña. Es una contraseña débil y trivial. `Conexion1` no cifra (sin `Encrypt`).
- appSettings: `AppVersion=1.0.1`, `Correo` = cuenta Gmail (con valor), `Clave` = app password de Gmail (con valor, `****`), `webpages:*`, `ClientValidationEnabled`, `UnobtrusiveJavaScriptEnabled`.
- **WhatsApp**: no hay ninguna clave `WhatsApp*` (token, phone number id, verify token, app secret). [Seguro] No están configuradas en producción. Ver [[Auditoria-Tecnica-WhatsApp-Cloud-API]].
- Autenticación: Forms, `loginUrl=~/Acceso/Index`, timeout 1440 min, `requireSSL=false`.
- Módulos: `runAllManagedModulesForAllRequests=true`, MIME `.webp`.
- Rutas: no hay rutas en config (viven en `RouteConfig`, dentro de la DLL).

## 5. Riesgos y recomendaciones
| # | Sev. | Riesgo | Recomendación |
|---|---|---|---|
| 1 | Crítico | [Seguro] Credenciales SQL de 3 bases en texto plano, contraseña idéntica y débil. Existen también en el repo local y quizá en Git. | Rotar contraseñas. Quitar `connections.config` del control de versiones. Usar un usuario distinto por base con mínimos privilegios. Requiere compuerta humana Nivel 3. |
| 2 | Crítico | [Seguro] App password de Gmail en `Web.config`, en repo y producción. | Revocar y regenerar. Mover a secretos de entorno. |
| 3 | Alto | [Seguro] Producción tiene cambios ausentes en `Development`: divergencia sin documentar. | Hacer backup completo de `Server-CapaPresentacionAdmin`. Pedir al otro desarrollador su fuente. Crear una rama `prod-snapshot` y reconciliar. |
| 4 | Alto | [Probable] Código sin control de versiones en `bin/*.dll`. | Descompilar (ILSpy) solo con fines de auditoría, o recuperar el fuente. |
| 5 | Medio | [Seguro] `requireSSL=false` en cookies de autenticación. | Activarlo si el sitio usa HTTPS. |
| 6 | Medio | [Seguro] `debug=true` en el repo. | Usar transforms de Release. |
| 7 | Info | [Seguro] Faltan claves WhatsApp en producción. | La Fase 0 de WhatsApp (Issue #11) sigue bloqueada. |
| 8 | Por verificar | Backdoors, `.aspx`/`.ashx` sueltos, webshells. | Ejecutar la sección 6 y revisar el resultado. |

## 6. Script de solo lectura para completar puntos 1 y 2 (ejecutar con un rol que tenga shell)
```powershell
$p = "D:\GeboArt.Dev\Smart Logic Soluctions (SLS)\Server-CapaPresentacionAdmin"
$r = "D:\GeboArt.Dev\Smart Logic Soluctions (SLS)\CapaPresentacionAdmin"
# Inventario
Get-ChildItem $p -Depth 1 | Select Mode,LastWriteTime,Length,FullName
# Sospechosos
Get-ChildItem $p -Recurse -Include *.bak,*.zip,*.rar,*.old,*.sql,*.ashx,*.asmx,*.config.* -ea 0 |
  Select FullName,Length,LastWriteTime
# Diff de contenido por hash relativo (no imprime contenido)
function H($b){ Get-ChildItem $b -Recurse -File -ea 0 | % { [pscustomobject]@{
  Rel=$_.FullName.Substring($b.Length); Hash=(Get-FileHash $_.FullName).Hash } } }
$a=H $p; $b=H $r
Compare-Object $a $b -Property Rel,Hash | Group Rel
# DLLs: version y fecha
Get-ChildItem "$p\bin\*.dll" | Select Name,Length,LastWriteTime,@{n='Ver';e={$_.VersionInfo.FileVersion}}
```

## 7. Próximos pasos
1. Aprobación del dueño para ejecutar el script (solo lectura).
2. Rotación de credenciales (compuerta Nivel 3).
3. Reconciliación de fuente y de `Development`.
