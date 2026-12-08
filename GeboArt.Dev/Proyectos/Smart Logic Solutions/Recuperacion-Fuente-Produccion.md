---
tipo: recuperacion
proyecto: SLS
fecha: 2026-12-01
rol: backend-dev
estado: completado
tags: [sls, produccion, descompilacion, snapshot]
---

# Recuperación de fuente de producción

Proyecto:[[SLS]]] · Previos: [[Auditoria-Produccion-Codigo]], [[Auditoria-Produccion-Estructura]]

## Rama local `prod-snapshot` (sin push), desde `production` 217b878
- 481fc8b snapshot: estado de producción 2026-12-01 (sin secretos) — Server-CapaPresentacionAdmin; `connections.config` en .gitignore; Web.config commiteado con Clave Gmail `***REDACTED***` (original intacto en disco, aparece como modificado).
- ce7fe02 snapshot: binarios bin (forzado, `bin/` estaba ignorado).
- 8a275d7 recovered-source: descompilación de DLL de producción.
- Pendiente ajeno: ` D SLS` (archivo rastreado borrado en working tree), no tocado.

## Descompilación (ilspycmd 11.2.0, tool-path en scratch)
CapaPresentacionAdmin (37 archivos), CapaNegocio (23), CapaDatos (23), CapaEntidad (42) en `Recovered-Source/`. Facturas API completo (Api_FacturaController, WebApiConfig, CN/CD/Entidad Api_Factura, EnvioModel). 20 archivos nuevos vs repo; 91 con diferencias heurísticas (ruido del descompilador). Detalle en `Recovered-Source/LEEME.md`.

## Seguridad
Contraseña SQL embebida en `Settings.cs` enmascarada. Sin clave Gmail en código. Rotar credenciales.

## Para compilar (no probado)
Añadir Web.API 2 5.3.x + Newtonsoft.Json.Bson a packages.config, referencias System.Web.Http/WebHost/Formatting, incluir los 20 archivos nuevos en los .csproj reales, invocar WebApiConfig.Register.
