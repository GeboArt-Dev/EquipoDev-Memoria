---
tipo: adr
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-12-01
estado: aprobado
tags: [geboart-dev, sls, seguridad, secretos, sql, smtp, whatsapp]
---

[[SLS|← Volver al Índice de SLS]] · [[QA - Externalizar-Secretos-SQL-SMTP|QA: Externalización de Secretos SQL, SMTP y WhatsApp]]

# ADR 002: Externalización de Secretos SQL, SMTP y WhatsApp en `_secrets/appSettings.secrets.config`

**Estado:** Aprobado  
**Fecha:** 2026-12-01  
**Proyecto:** Smart Logic Solutions (SLS)  
**Rama:** `development`  
**Stack Base:** ASP.NET MVC 5 (.NET Framework 4.7.2), C#, Dapper, Microsoft SQL Server, IIS / Site4Now  

---

## 1. Contexto y Problema

Durante la auditoría de seguridad previa al despliegue en `development`, se detectó la presencia de credenciales reales en **5 archivos versionados** del repositorio:

1. `CapaPresentacionAdmin/connections.config`: cadenas de conexión SQL Server con servidor, base de datos, usuario y contraseña en texto claro.
2. `CapaPresentacionAdmin/Properties/Settings.settings`: configuración heredada de Visual Studio con cadenas de conexión SQL Server incrustadas.
3. `CapaPresentacionAdmin/Properties/Settings.Designer.cs`: código autogenerado con valores por defecto de las cadenas de conexión.
4. `CapaPresentacionAdmin/Controllers/Enviar_CorreoController.cs` (y métodos heredados en `CapaNegocio/CN_Recursos.cs`): credenciales SMTP (`Correo` y `Clave`) en texto claro para envío vía `smtp.gmail.com`.
5. `CapaPresentacionAdmin/Web.config` y `_secrets/appSettings.secrets.example.config`: exposición del valor real de `WhatsApp_VerifyToken` en archivos rastreados por Git.

Adicionalmente, el proyecto mantenía dos mecanismos paralelos para configuración sensible (`connections.config` para SQL y `_secrets/appSettings.secrets.config` para WhatsApp), lo que aumentaba la complejidad operativa en Site4Now IIS y la superficie de riesgo de fugas accidentales.

---

## 2. Decisión Arquitectónica

Se decide **unificar el 100% de las credenciales, cadenas de conexión e identificadores de entorno en un único archivo externo no versionado**: `_secrets/appSettings.secrets.config`. `CapaPresentacionAdmin/Web.config` **no declara ninguna clave secreta ni placeholders** de SQL, SMTP ni WhatsApp (`WhatsApp_PhoneNumberId` y `WhatsApp_WabaId` también movidos fuera de `Web.config`), manteniendo únicamente claves no secretas de aplicación y el enlace al archivo externo, mientras que `_secrets/appSettings.secrets.example.config` conserva placeholders seguros `PEGAR_AQUI_*`.

### 2.1 Cambios en Código y Configuración

- **`CapaDatos/Conexion.cs` (propiedades diferidas + fail-fast seguro):**
  - Se reemplazan los campos estáticos inicializados desde `ConfigurationManager.ConnectionStrings` por **propiedades estáticas diferidas** (`cn`, `cn1`, `cn2`) que leen `DB_CONEXION`, `DB_CONEXION_KELOR` y `DB_CONEXION_MAYA` desde `ConfigurationManager.AppSettings`.
  - Se centraliza la lectura en `ObtenerCadenaObligatoria(string clave)`, que valida que el valor no sea nulo/vacío ni comience con `CONFIGURAR_` o `PEGAR_AQUI_` (comparación `OrdinalIgnoreCase` sobre valor recortado).
  - Ante ausencia o placeholder, lanza `ConfigurationErrorsException($"Falta configurar la clave '{clave}' en _secrets/appSettings.secrets.config.")`, sin exponer jamás el valor real ni el placeholder en mensajes de error o logs.
  - El uso de propiedades diferidas (`=>`) evita `TypeInitializationException` al cargar el tipo en memoria antes de inyectar configuración y garantiza validación estricta en tiempo de ejecución.

- **`CapaPresentacionAdmin/Controllers/Enviar_CorreoController.cs` (credenciales SMTP externalizadas):**
  - Se eliminan los literales de correo y contraseña SMTP en `SendEmail_Delivery_Entrega_Factura` y `SendEmail_Delivery_Entrega_Factura_Envio`.
  - Se implementa `ObtenerCredencialSmtpObligatoria(string clave)` para leer `Correo` y `Clave` desde `ConfigurationManager.AppSettings` con la misma validación fail-fast (`ConfigurationErrorsException` sin fuga de valores).

- **Centralización de `Web.config` y plantilla `_secrets/appSettings.secrets.example.config`:**
  - `CapaPresentacionAdmin/Web.config` elimina `<connectionStrings configSource="connections.config" />` y **no declara ninguna clave secreta ni placeholders** de SQL, SMTP ni WhatsApp (`DB_CONEXION`, `DB_CONEXION_KELOR`, `DB_CONEXION_MAYA`, `Correo`, `Clave`, `WhatsApp_VerifyToken`, `WhatsApp_AppSecret`, `WhatsApp_AccessToken`, `WhatsApp_PhoneNumberId` y `WhatsApp_WabaId` fueron movidos fuera de `Web.config`). Conserva únicamente las claves no secretas de aplicación (`webpages:*`, `AppVersion`, `ClientValidationEnabled`, `UnobtrusiveJavaScriptEnabled`, `WhatsApp_ApiVersion`, `WhatsApp_EnableTestEndpoint="false"`) y el enlace `file="..\_secrets\appSettings.secrets.config"` (transformado a `_secrets\appSettings.secrets.config` en Release por `Web.Release.config`).
  - `_secrets/appSettings.secrets.example.config` incluye todas las claves SQL, SMTP y WhatsApp con prefijo `PEGAR_AQUI_*` (incluyendo `WhatsApp_VerifyToken` sanitizado) y `WhatsApp_EnableTestEndpoint="false"` por defecto.

- **Eliminación de artefactos legados y código muerto:**
  - Se eliminan del repositorio `CapaPresentacionAdmin/connections.config`, `CapaPresentacionAdmin/Properties/Settings.settings` y `CapaPresentacionAdmin/Properties/Settings.Designer.cs` (junto con sus referencias en `CapaPresentacionAdmin/CapaPresentacionAdmin.csproj`).
  - Se eliminan en `CapaNegocio/CN_Recursos.cs` los métodos muertos `ConvertirSha512` y `EnvarCorreo` (que contenían credenciales SMTP heredadas sin referencias activas en la solución).
  - Se añade `CapaPresentacionAdmin/connections.config` a `.gitignore` junto a `_secrets/*.config` (`!_secrets/appSettings.secrets.example.config`) para impedir re-commits accidentales.

---

## 3. Arquitectura Dual: Desarrollo Local vs. Servidor Remoto (Site4Now IIS)

| Aspecto | Desarrollo Local | Servidor Remoto (Site4Now IIS) |
|---|---|---|
| **Ubicación del archivo de secretos** | `<raíz-repo>/_secrets/appSettings.secrets.config` (fuera de `CapaPresentacionAdmin/`) | `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` (dentro de la raíz del sitio IIS) |
| **Atributo `<appSettings file="...">`** | `..\_secrets\appSettings.secrets.config` (`Web.config`) | `_secrets\appSettings.secrets.config` (transformado por `Web.Release.config` vía `xdt:Transform="SetAttributes(file)"`) |
| **Blindaje HTTP en IIS** | N/A (fuera del root web) | `<hiddenSegments><add segment="_secrets" /></hiddenSegments>` en `Web.config` ➔ IIS bloquea acceso directo con **HTTP `404.8`** |
| **Preservación en Web Deploy (`msdeploy`)** | N/A | `-skip:objectName=setAcl` y `-skip:skipAction=Delete,absolutePath=\\_secrets(\\|$)` en despliegues y rollbacks |
| **Aprovisionamiento / Recarga** | Copiar desde `_secrets/appSettings.secrets.example.config` | Subir único archivo con **Upload** en File Manager de Site4Now + ejecutar **Recycle App Pool** tras cualquier cambio |

*(Nota: Las reglas `-skip:skipAction=Delete` en el workflow conservan también `machineKey.secrets.config`, `.well-known` y `connections.config` únicamente por compatibilidad con servidores previos o rollback).*

---

## 4. Higiene en CI/CD y Validación Automatizada

El workflow `.github/workflows/backend-iis-deploy.yml` refuerza el control preventivo en el paso **`Verify repository secrets hygiene`**:

1. **Bloqueo de configuración legada:** Falla el build si existe `CapaPresentacionAdmin/connections.config` o si `Web.config` referencia `configSource="connections.config"`.
2. **Validación estricta de `Web.config` sin secretos ni placeholders:** Verifica que `CapaPresentacionAdmin/Web.config` declare `appSettings/@file="..\_secrets\appSettings.secrets.config"`, `WhatsApp_EnableTestEndpoint="false"` y **0** claves secretas (`DB_CONEXION`, `DB_CONEXION_KELOR`, `DB_CONEXION_MAYA`, `Correo`, `Clave`, `WhatsApp_VerifyToken`, `WhatsApp_AppSecret`, `WhatsApp_AccessToken`), bloqueando el build si alguna está presente en `Web.config`.
3. **Escaneo estático de credenciales:** Analiza todos los archivos `*.cs`, `*.config` y `*.settings` (excluyendo `packages/`, `bin/`, `obj/`, `.git/`, `Publish-Test/`, `artifacts/` y `_secrets/appSettings.secrets.config`) para bloquear:
   - Tokens de Meta (`EAA[A-Za-z0-9]{30,}`).
   - Contraseñas en cadenas de conexión (`Password=...` sin prefijo `CONFIGURAR_` ni `PEGAR_AQUI_`).
   - Literales de contraseña en `new NetworkCredential(..., "...")`.
4. **Cobertura de pruebas unitarias (`Tests/WhatsAppUnitTests.cs`):** Se amplía la suite de 25 a **29 pruebas unitarias**, validando la ausencia total de las 10 claves secretas/IDs de SQL, SMTP y WhatsApp en `Web.config`, los placeholders `PEGAR_AQUI_*` en `_secrets/appSettings.secrets.example.config` y, en `AppDomain` aislado, el comportamiento fail-fast y lectura válida de `Conexion.cn`, `Conexion.cn1`, `Conexion.cn2` y `Enviar_CorreoController.ObtenerCredencialSmtpObligatoria`.

---

## 5. Consecuencias y Rotación Obligatoria de Credenciales

### Consecuencias Positivas
- **Archivo único por ambiente:** Operación simplificada en Site4Now (un solo archivo `_secrets/appSettings.secrets.config` reemplaza a `connections.config` + secretos dispersos).
- **Fail-fast seguro:** Cualquier entorno mal configurado falla explícitamente identificando la clave faltante sin filtrar secretos en excepciones o trazas.
- **Paquete compilado puro (`admin.zip`):** Verificado en CI sin secretos, sin `connections.config`, sin símbolos `.pdb` y sin directivas `<setAcl>`.

### Consecuencias Operativas y Mitigaciones
- **Migración en ambientes existentes:** Antes o inmediatamente después de desplegar este cambio en `staging`/`production`, se debe poblar `/<carpeta-del-sitio>/_secrets/appSettings.secrets.config` con las 3 cadenas SQL, credenciales SMTP y secretos de Meta, seguido de **Recycle App Pool**.
- **Rotación recomendada de credenciales históricas:** Dado que las credenciales anteriores de SQL Server, SMTP y `WhatsApp_VerifyToken` estuvieron presentes en commits históricos del repositorio, es **obligatorio rotar**:
  1. Contraseñas de los usuarios de SQL Server usados en `DB_CONEXION`, `DB_CONEXION_KELOR` y `DB_CONEXION_MAYA`.
  2. Contraseña / App Password de la cuenta SMTP (`Clave`).
  3. Token de verificación de Webhook (`WhatsApp_VerifyToken`) en Meta for Developers y en `_secrets/appSettings.secrets.config`.
