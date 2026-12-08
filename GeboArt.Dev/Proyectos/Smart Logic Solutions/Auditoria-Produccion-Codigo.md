---
tipo: auditoria
proyecto: SLS
titulo: Auditoría Producción vs Repo (código y binarios)
fecha: 2026-12-01
rol: backend-dev
modo: solo-lectura
estado: completado
tags: [sls, auditoria, produccion, drift]
---

# Auditoría Producción vs Repo — Código y binarios

Proyecto: [[SLS]]
Fuentes: `Server-CapaPresentacionAdmin` (producción) vs `CapaPresentacionAdmin` (repo; working tree en rama `production`, rama `Development` revisada vía `git ls-tree/show`). Solo lectura; reflexión `ReflectionOnly` sobre copias en proceso separado. Secretos enmascarados.

## 0. Hallazgos críticos
1. **Producción NO contiene la integración WhatsApp** (ADR 001): sin `WhatsAppWebhookController`, `WhatsAppClientService`, `CN_WhatsApp`, `CD_WhatsApp`, DTOs `Meta*`/`WhatsApp*`; sin cadenas `hub.verify_token`/`graph.facebook` en los DLL; Web.config sin `WhatsApp_VerifyToken`/`WhatsApp_AppSecret`. Por tanto el fix de verificación del webhook Meta (GET `hub.mode/verify_token/challenge` → eco del challenge, HMAC `X-Hub-Signature-256` en POST, presentes en `Development`) **no está desplegado**.
2. **Producción = código NO versionado**: existen funcionalidades solo en producción (módulo *Facturas API*, reportes de Conciliación de Pago y Rendimiento Logístico, Pago M. Reporte, ECF/ventas fiscales ampliado, costo de empresa, despacho). No existen en ninguna rama git (`production` ni `Development`/`origin/development`); sin fuente en repo (los controladores/servicios están solo compilados).
3. **El bin del repo (`CapaPresentacionAdmin\bin`, build 2026-11-02) corresponde a Development (con WhatsApp, sin los módulos de prod)**: producción y Development son ramas divergentes; ninguna contiene a la otra.
4. **Secretos en texto plano**: `Web.config` (clave de aplicación SMTP de Gmail en `appSettings` Correo/Clave, [MASCARADO]) y `connections.config` (3 cadenas SQL con usuario/clave, [MASCARADO]) en producción **y** repo; `connections.config` es idéntico (hash) en ambos. `compilation debug="true"` en producción.
5. Git: HEAD local = `production` (217b878, 2026-07-31); `Development` = 036de2b (2026-11-04). `Server-CapaPresentacionAdmin/` está sin trackear.

## 1. Binarios (bin)
Producción: 33 archivos; repo: 45 (el repo incluye .xml de documentación que prod omite). Fechas de producción (2026-12-01 09:27) son de copia, no fiables; sí el hash/tamaño.

| Ensamblado | Prod (bytes) | Repo build 02-nov (bytes) | Versión asm | Observación |
|---|---|---|---|---|
| CapaPresentacionAdmin.dll | 158 208 | 148 480 | 1.0.0.0 | distinto; prod +Api_Factura, +Factura_Reporte; repo +WhatsAppWebhook |
| CapaNegocio.dll | 89 088 | 97 792 | 1.0.0.0 | prod +CN_Api_Factura; repo +CN_WhatsApp, WhatsAppClientService |
| CapaDatos.dll | 182 784 | 181 248 | 1.0.0.0 | prod +CD_Api_Factura; repo +CD_WhatsApp |
| CapaEntidad.dll | 75 264 | 78 336 | 1.0.0.0 | prod +Api_Factura, Delivery_Pago*, Factura_Reporte*; repo +25 tipos Meta/WhatsApp |
| System.Net.Http.Formatting 5.3 / System.Web.Http 5.3 / System.Web.Http.WebHost 5.3 | presentes | **ausentes** | 5.3.61130.707 | **ensamblados nuevos en prod** (ASP.NET Web API 2 → `Api_FacturaController`, `WebApiConfig`) |
| Newtonsoft.Json.Bson 1.0.3 (+pdb) | presente | ausente | 1.0.3.29904 | nuevo en prod (dependencia de Web.Api.Client) |
| System.ValueTuple | **ausente** | 4.6.26515 | — | removido en prod (está en el Fx 4.7.2) |
| System.Text.Encodings.Web | 10.0.1226 | 10.0.526 | 10.0.x | versión distinta (prod más nueva) |
| System.Threading.Tasks.Extensions | 4.600.325 (4.6.x nuevo) | 4.6.28619 | — | versión distinta |
| Dapper | 2.1.72 | 2.1.72 | igual | hash idéntico |
| Newtonsoft.Json | 13.0.4 | 13.0.4 | igual | hash idéntico |
| MVC/Razor/WebPages 5.3/3.0, ImageProcessor 2.9, WebP, Bcl.AsyncInterfaces 9.0.x, Memory/Buffers/Unsafe | iguales | iguales | — | hash idéntico |
| CapaPresentacionAdmin.dll.config | vacío (0) | 5 033 | — | prod sin config de binding |

NuGet: `packages.config` del repo NO lista Web API (Microsoft.AspNet.WebApi.*/Client/Core) ni Newtonsoft.Json.Bson → paquetes instalados en el equipo del otro desarrollador y no commiteados.

## 2. Controladores / vistas / JS
**Solo producción** (sin fuente en repo):
- Controladores/tipos: `Api_FacturaController` (`RecibirFactura`, `ActualizarEstado`, `ConsultarFacturas`), `WebApiConfig`, `EnvioModel`, `CD/CN_Api_Factura`.
- Acciones nuevas: `Factura_ReporteController.Factura_Reporte_Rendimiento_Logistico / Factura_Reporte_Ventas_Fiscales / ObtenerReporteConciliacionPagos`; `Home_AdministrativoController.Api_Factura_Listar_Admin / Api_Factura_Eliminar_Admin`; `ReportesController.Marcar_Y_Registrar_Pago_Delivery / Pago_Delivery_Reporte / Obtenersp_Reporte_Pago_Consulta_Delivery`; `Factura_Delivery|Envios.*_Modificar_Estado / *_Obtener_Id`; `Insertar_Delivery_Pago`; `sp_Usuarios_Empresa_Restablecer`.
- Vistas: `Factura_Reporte\_Conciliacion_Pago`, `_Rendimiento_Logistico`, `Reportes\Pago_Delivery_Reporte`.
- JS: `Factura_API\Factura_API.js` (+CSS Factura_API), `Factura_Reporte\Conciliacion_Pago.js`, `Rendimiento_Logistico.js`, `Pago_Delivery\Pago_Delivery_Reporte.js`, `Entrega_Liquidacion\Liquidacion_Vieja.js` (respaldo manual).
- Carpetas/archivos: `.well-known\acme-challenge` (Let's Encrypt/ACME), `politicas-de-privacidad\index.html` (política de privacidad; típico requisito Meta/WhatsApp).
- Entidades/campos nuevos: `Empresas.TOKEN_SEGURIDAD`, `COSTO_EMPRESA`; `Factura_*.FECHA_DESPACHO/HORA_DESPACHO`; permisos `Usuario.FACTURA_API`, `FACTURA_API_ELIMINAR`; `Usuario_Empresa.CORREO/RESTABLECER`; `Entrega_Domicilio_Liquidacion.CANTIDAD_ENVIOS_NACIONALES/Del_Cantidad`.
- Menú: ítem "Pago M. Reporte"; pestaña "Facturas API" en Home Administrador.

**Solo repo**: `Js\Factura\Factura_Pago.js`; archivos fuente `.cs` (no desplegables); `CD/CN/Controller WhatsApp` en Development; `Empresa_ReporteController.cs`, `ServicioECF.cs`, `Utilidades.cs`; en `Development`: `Scripts/001_Tablas_Procedimientos_WhatsApp.sql`, `Tests/WhatsAppUnitTests.cs`, docs ADR/spec/QA.

**Diferencias en archivos comunes** (líneas distintas prod/repo): `Home_Empresas.js` 662/97, `Entrega_Liquidacion.js` 521/479, `Ventas_Fiscales.js` 472/63, `Factura.js` 389/177, `Entrega_Liquidacion_Registrar.js` 357/318, `_Ventas_Fiscales_ECF.cshtml` 262/40, `Cierre_Caja*.js`, `Global.js` 143/48, `Home_Empresas.cshtml` 131/48, `Home_Administrador.cshtml` 74/11. Más de 30 vistas con 1–2 líneas (probable bump de `AppVersion`/normalización). `Web.config`: contenido equivalente al repo salvo formato/codificación; **no hay cambios en appSettings de WhatsApp**.

## 3. Integración WhatsApp (ADR 001)
| Elemento | Development | Producción |
|---|---|---|
| WhatsAppWebhookController (GET verify + POST HMAC) | Sí | **No** |
| WhatsAppClientService / CN_WhatsApp / CD_WhatsApp | Sí | **No** |
| Tablas/SPs WhatsApp (001_*.sql) | Script | Sin evidencia en binarios |
| AppSettings `WhatsApp_*` | Requeridos | **Ausentes** |
| Fix verificación webhook Meta | Presente | **No desplegado** |
La `.well-known` y la política de privacidad en prod sugieren preparación del registro de la app Meta, sin el backend.

## 4. Tabla de cambios
| Cambio | Dónde | Probable motivo | Riesgo |
|---|---|---|---|
| Módulo Facturas API (`Api_FacturaController`, Web API 2, permisos FACTURA_API) | CapaPresentacionAdmin/Negocio/Datos/Entidad + JS/CSS | Integración externa de facturas (recepción/consulta/estado) con token por empresa | **Alto**: API pública sin fuente versionada; `TOKEN_SEGURIDAD` por empresa; superficie de ataque nueva |
| Ensamblados Web API 2 + Newtonsoft.Bson | bin | Dependencias del módulo anterior | Medio: no en packages.config → build irreproducible |
| Reportes Conciliación de Pago / Rendimiento Logístico / Ventas Fiscales ECF | Factura_Reporte, vistas+JS | Funcionalidad nueva (contabilidad/ECF DGII) | Medio: sin tests ni fuente; SPs desconocidos |
| Pago M. Reporte, `Marcar_Y_Registrar_Pago_Delivery`, `Insertar_Delivery_Pago` | ReportesController, Pago_Delivery*.js | Nueva liquidación/pago a mensajeros | Medio-alto: escribe datos financieros |
| Campos COSTO_EMPRESA, FECHA/HORA_DESPACHO, CANTIDAD_ENVIOS_NACIONALES | Entidad/BD | Cambios de modelo; requieren columnas/SPs en BD | **Alto**: drift de esquema BD no documentado |
| Reset de usuarios empresa (`sp_Usuarios_Empresa_Restablecer`, CORREO) | Usuario_Empresa | Recuperación de acceso | Medio |
| Cambios mayores en Home_Empresas.js, Entrega_Liquidacion.js, Factura.js, Global.js | Js/ | Hotfixes/mejoras manuales | Medio: cambios sin PR |
| `Liquidacion_Vieja.js` | Js/Entrega_Liquidacion | Respaldo manual de archivo | Bajo |
| WhatsApp backend ausente | Todo | Prod desplegada desde otra línea (`production`/código local) y no desde Development | **Alto**: webhook Meta fallaría (404); fix no aplicado |
| `.well-known/acme-challenge`, `politicas-de-privacidad` | raíz | SSL (ACME) y requisito Meta | Bajo |
| System.Text.Encodings.Web / Tasks.Extensions más nuevos, ValueTuple removido | bin | Reinstalación/actualización de paquetes en otra máquina | Bajo-medio: redirects de binding en Web.config |
| Secretos en claro (SMTP, 3 cadenas SQL), `debug="true"` | Web.config, connections.config | Práctica heredada | **Alto**: credenciales en repo/prod; rotar |
| `Server-CapaPresentacionAdmin` sin trackear; HEAD `production` ≠ Development | git | Falta de gobernanza de ramas | Medio |

## 5. Recomendaciones
1. Congelar despliegues; descompilar/recuperar fuente de `Api_Factura*`, reportes y ECF del equipo del otro desarrollador (o ILSpy sobre los DLL de prod) y versionarlos en rama dedicada.
2. Obtener esquema BD de producción (columnas/SPs nuevos) antes de cualquier migración WhatsApp (`001_Tablas_Procedimientos_WhatsApp.sql`).
3. Reconciliar `production` ↔ `Development` (merge de WhatsApp sobre la base real de prod) y añadir paquetes Web API a `packages.config`.
4. Rotar credenciales SMTP/SQL y sacarlas a configuración fuera del repo.

Limitaciones: PDB/DLL analizados por metadatos de tipos y métodos; no se descompiló lógica ni se consultó la BD. Bin del repo es un build previo (02-nov) que puede no reflejar el código fuente actual.
