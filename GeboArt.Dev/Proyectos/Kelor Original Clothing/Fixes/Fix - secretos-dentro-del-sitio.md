---
tags: [kelor, fix]
---

# Fix: en staging el backend no podía leer el archivo de secretos

- **Fecha**: 2026-10-29
- **Tipo**: Remediación Rápida (Bugfix), versión 1.2.1
- **Estado**: Resuelto y verificado (2026-10-29). QA APROBADO y code-reviewer APROBADO; PR backend #233 fusionado en `development` (commit `eab1586`); despliegue a staging run 40882645266 (intento 2) en verde sin borrar `*-staging.config` ni `machineKey.secrets.config`. El dueño comprobó a mano el login de Admin, la Tienda contra la BD y el `Web.config` de Admin. [[QA - secretos-dentro-del-sitio|QA]] · [[Revisión - secretos-dentro-del-sitio|Revisión]]
- **Origen**: primer despliegue a staging de [[ADR 014 - externalizar-secretos-backend|ADR 014]] (backend PR #232, run 40799050397). Proyecto: [[KOC]].

## 1. Síntoma
Workflow en verde y sin rollback, pero el login de Admin respondía "usuario o clave incorrecta" con credenciales correctas.

## 2. Diagnóstico y causa raíz (RCA)
1. El `-setParam SecretosArchivo` sí se aplicó: el `Web.config` del servidor tenía `appSettings file="..\_secretos\admin-staging.config"`, que resuelve a `h:\root\home\kelor2023-001\www\_secretos\admin-staging.config` (ruta correcta).
2. La identidad del pool de cada subsitio de site4now **solo tiene lectura sobre su propia carpeta**. El panel no permite dar permisos a `_secretos`.
3. Si `appSettings file=` no puede leer el archivo, .NET lo **ignora sin error**. Falta `DB_CONEXION`, `SecretosConfig.Obligatorio` lanza `ConfiguracionFaltanteException` y `CD_Usuario.Usuario_Login_Usuario` la captura y devuelve `null`: el login lo muestra como usuario incorrecto.
4. Prueba del dueño: una copia hecha con el File Manager dentro del sitio dio "Access to the path ... is denied" (la copia conserva los permisos de `_secretos`). El mismo archivo subido con **Upload** dentro del sitio funcionó.
5. El smoke test no lo detectó: staging está detrás de Cloudflare Access y el paso trata 401/403/503 como OK ("Cloudflare block detected, treating as OK"). Además, en los push a `development` no hay rollback automático por artefactos.

## 3. Parche mínimo
- Archivos de secretos **dentro de la carpeta de cada sitio**, junto al `Web.config` (mismo patrón que `machineKey.secrets.config`).
- Variables `SECRETOS_ARCHIVO_TIENDA` = `tienda-staging.config` y `SECRETOS_ARCHIVO_ADMIN` = `admin-staging.config`.
- Workflow `deploy_staging` (despliegue y rollback): siempre que la variable no esté vacía, `-skip:skipAction=Delete,objectName=filePath,absolutePath=\\<nombre escapado>$`. Sin él, el siguiente sync borraría el archivo (no viene en el paquete).
- Descartado `App_Data` (plan B del ADR): el log del sync muestra `Deleting directory (...\App_Data)`.
- README.md, README.USO.md y README.TECNICO.md del backend y README raíz (1.2.1); versión en `frontend/package.json`.
- Tras la revisión: el workflow falla si `SECRETOS_ARCHIVO_*` contiene una ruta (`\`, `/` o `:`); el `-skip` va siempre que la variable no esté vacía (también en un rollback a un paquete sin el parámetro); se corrigió la descripción de `parameters.xml`. Tests: 5 en `WorkflowSecretosTests` (3 rojos sobre el workflow anterior); suite 461/461.

## 4. Test de regresión
`tests/KelorMVC.Tests/Secretos/WorkflowSecretosTests.cs` (5 tests): el `-skip` está en el msdeploy del despliegue y del rollback, fuera del `if ($declaraSecretos)`; la variable con ruta se rechaza; la expresión solo coincide con el archivo; `deploy_production` no usa el archivo. Sobre el workflow anterior fallan 3 (los otros 2 no dependen del cambio); verde después; suite completa 461/461. La expresión generada se comprobó en PowerShell: coincide con `...\adminbackendtest\admin-staging.config` y no con `Web.config`.

## 5. Pendiente / limitación conocida
- El smoke test de staging sigue sin detectar este tipo de fallo (Cloudflare Access). Opción: service token de Cloudflare Access (`CF-Access-Client-Id` / `CF-Access-Client-Secret`) en el smoke y un endpoint que compruebe que la configuración obligatoria existe. Hasta entonces, comprobar el login a mano tras cada despliegue.
- Tienda: subir `tienda-staging.config` a `tiendabackendtest\` con Upload.

## 6. Despliegue (2026-10-29)
- Intento 1 del run 40882645266: falló a propósito porque las variables `SECRETOS_ARCHIVO_*` seguían con la ruta antigua (`..\_secretos\...`). La validación nueva paró el despliegue antes de msdeploy, así que el servidor no cambió.
- Intento 2, después de cambiar las variables: Admin y Tienda en verde. Admin solo borró `App_Data` (el log de trazas del día) y Tienda no borró nada.
- Observación previa al fix: cada despliegue borra `App_Data` de Admin y con ella `admin-trace-*.log`. Va a Pendientes.
