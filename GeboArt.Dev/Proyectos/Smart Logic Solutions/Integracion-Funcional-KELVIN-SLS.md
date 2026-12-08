---
tipo: revision-integracion
proyecto: Smart Logic Solutions (SLS)
empresa: Kelor Original Clothing / GeboArt.Dev
estado: aprobado
veredicto: APPROVED
fecha: 2026-12-02
rama_destino: production
commit_base_sls: 318a71b35e7e6c773e03430ca05fec16854e13c7
commit_origen_kelvin: 61695a81e1a5fbd4d2bd494b266a1eb6c5f8f2ef
tags: [geboart-dev, sls, integracion, code-review, seguridad, msbuild, sql]
---

# Revisión Final: Integración Funcional `KELVIN-SLS` → `SLS` (`production`)

> **Veredicto de Revisión:** `APPROVED` (0 hallazgos bloqueantes en los cambios integrados).
> **Nota operativa:** Los cambios están aplicados en el working tree de la rama `production` (`D:\GeboArt.Dev\Smart Logic Soluctions (SLS)`) sin `git commit` ni `git push`, y **ningún script `.sql` ha sido ejecutado**.

---

## 1. Referencias de Repositorios y Estado Git

| Repositorio | Ruta Local | Rama | Commit Base (`HEAD`) | Estado Git |
|---|---|---|---|---|
| **SLS (Destino)** | `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)` | `production` | `318a71b3` (`318a71b35e7e6c773e03430ca05fec16854e13c7`) | Working tree con integración aplicada: 78 archivos modificados/eliminados (`+2279 / -87006` líneas en diff de trackeados) + módulos y scripts SQL nuevos sin trackear. |
| **KELVIN-SLS (Origen)** | `D:\GeboArt.Dev\KELVIN-SLS` | `claude/dashboard-administrativo` | `61695a81` (`61695a81e1a5fbd4d2bd494b266a1eb6c5f8f2ef`) | **Limpio (100% intacto)** — `## claude/dashboard-administrativo...origin/claude/dashboard-administrativo`. |

- Enlace al repositorio remoto SLS: `https://github.com/Kelor-Original-Clothing/SLS.git`
- Relación en memoria: [[SLS|Índice SLS]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes]] · [[002-externalizar-secretos-sql-smtp|ADR 002: Externalización de Secretos]]

---

## 2. Resumen de los 10 Bloques Funcionales Integrados

1. **App del Mensajero (Piloto móvil)**
   - Backend: `MensajeroController.cs`, `CN_Mensajero.cs`, `CD_Mensajero.cs`, `Mensajero.cs`, `MensajeroPropio.cs`.
   - Frontend: `Views/Delivery/Mensajero.cshtml`, `Js/Mensajero/Mensajero.js`, `CSS/Mensajero/Mensajero.css`.
   - Funcionalidades: listado de entregas asignadas, entrega por QR o directa, solicitud de devolución con evidencia fotográfica (WebP), historial, resumen/reporte semanal de pagos ("Mi dinero") y pestaña "Recoger".
2. **Revisión de Devoluciones del Mensajero en Inicio Administrativo**
   - `Home_Administrativo.js`, `Home_Administrador.cshtml`, `MensajeroController` (`Devoluciones_Factura`, `Devoluciones_Por_Revisar`, `Devolucion_Revisar`).
   - Permite visualizar evidencias y aceptar (libera la factura a *Sin asignar*) o rechazar (con nota obligatoria) la devolución.
3. **Despacho (Hoja de Despacho) y Recepción en SLS**
   - `DespachoController.cs`, `CN_Despacho.cs`, `CD_Despacho.cs`, `Despacho.cs`, `Js/Despacho/Hoja_Despacho.js`, `Js/Despacho/Recepcion.js`, `Views/Despacho/_Recepcion.cshtml`, `Home_Empresas.js`.
   - Armado de hoja de despacho con QR `DESPACHO-<id>` (impresión Carta y térmica 80mm) y recepción masiva/escaneada en SLS.
4. **Mensajeros de Recogida**
   - `RecogidaController.cs`, `CN_Recogida.cs`, `CD_Recogida.cs`, `Js/Delivery/Recogida_Config.js`, `DeliveryController.cs`, `Delivery.js`, `Delivery.cshtml`, `_Delivery_Modal.cshtml`.
   - Configuración de empresas, días y horarios de recogida por mensajero, más flujo de confirmación móvil.
5. **Torre de Control (Dashboard Administrativo)**
   - `DashboardController.cs`, `CN_Dashboard.cs`, `CD_Dashboard.cs`, `Dashboard_Administrativo.cs`, `Views/Dashboard/Dashboard.cshtml`, `Js/Dashboard/Dashboard.js`, `CSS/Dashboard/`.
   - KPIs operativos diarios con caché compartida (15s), gráfica de 14 días, podio de empresas y alertas operativas (incluyendo facturas sin recoger vía `sp_Dashboard_Sin_Recoger`).
6. **Mensajeros en Ruta (Tiempo Real)**
   - `RutaController.cs`, `CN_Mensajero.Ruta`, `Mensajero_Ruta.cs`, `Js/Ruta/Ruta_Mensajeros.js`.
   - Monitoreo en vivo cada 20s respaldado por caché compartida en servidor (10s).
7. **Módulo de Entrenamiento ("Ayuda — Cómo usarme") y Modo Práctica**
   - `AyudaController.cs`, `CN_Tutorial.cs`, `CD_Tutorial.cs`, `Tutorial.cs`, `Views/Ayuda/Ayuda.cshtml`, `Js/Ayuda/Ayuda.js`, `Js/Entrenamiento.js`, `Js/Tutor.js`, `Filters/PracticaFilter.cs`.
   - Guías interactivas por audiencia, seguimiento de recorridos y bloqueo fail-closed de mutaciones cuando la cookie `sls_practica=1` está activa.
8. **Impersonation ("Actuar Como")**
   - `ActuarComoController.cs`, `Filters/SessionHelper.cs`, `Views/Shared/_ActuarComo.cshtml`.
   - Suplantación temporal en sesión del servidor para personal interno autorizado (`Delivery` o `Cliente`) con franja visual persistente y retorno seguro a administrador.
9. **Seguridad Multi-Tenant, Envío Nacional Fijo y Rendimiento**
   - `BaseController.EmpresaPermitida(...)` aplicado en `Factura_DeliveryController` y `Factura_EnviosController`.
   - Costo fijo de envío nacional por empresa (`EMPRESAS.COSTO_ENVIO_NACIONAL`, RD$350 por defecto) calculado en servidor al crear facturas.
   - `Factura_Conteo` (`Facturas_Contar`), `CompresionJsonFilter.cs`, `VersionArchivosFilter.cs`, `SLS_ConsultaCompartida` y carga bajo demanda `SLS_CargarLibreria` en `Global.js`.
10. **PWA / Auto-actualización, UI Común y Documentación de Paquete**
    - `AppController.cs` (`/App/Version`, `/App/Manifiesto`), `Js/Actualizar.js`, iconos PWA (`icono-192.png`, `icono-512.png`, `icono-512-borde.png`), `CSS/SLS_Modulos_Comunes.css`.
    - Actualización de `Web.config` (`AppVersion` `1.0.1` → `2.0.0`), bundles (`bundleconfig.json`, `site-styles.min.css`, `main-bundle.min.js`), vistas compartidas (`_Layout.cshtml`, `_Menu.cshtml`, `_ConfiguracionRutas.cshtml`) y paquete de despliegue en `docs/paquete/`.

---

## 3. Exclusión de Diseño "Vidrio", 3D (`.glb`) y `Iconos3D`

Confirmado mediante inspección estática sobre `CapaPresentacionAdmin/Views`, `CapaPresentacionAdmin/Js` y `CapaPresentacionAdmin/CSS`:
- **0 referencias** a estilos o tema `"Vidrio"`.
- **0 referencias** a modelos 3D (`.glb`).
- **0 referencias** a `Iconos3D`.
- Las vistas integradas (`Dashboard.cshtml`, `Mensajero.cshtml`, `_Recepcion.cshtml`, `Ayuda.cshtml`, `SLS_Modulos_Comunes.css`) utilizan **Bootstrap 5 Claro** y **Font Awesome**.
- Los archivos `.webp` presentes en la aplicación corresponden únicamente a activos preexistentes de marca/impresión/dashboard en `CapaPresentacionAdmin/Imagenes/` (`Logo.webp`, `Logo_Blanco_Negro.webp`, `Subir_Imagen.webp`, `SLS.webp`, `Imagenes/Dashboard/*.webp`), sin introducción del pack 3D/WebP descartado (salvo la conversión de fotos de evidencia subidas por mensajeros en `~/Devoluciones/*.webp` vía `ImageProcessor`).

---

## 4. Verificación de Compilación (`MSBuild` Release + Vistas Razor)

Comando ejecutado sobre `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)\KelorMVC.sln`:
```powershell
& "C:\Program Files\Microsoft Visual Studio\2022\Community\MSBuild\Current\Bin\MSBuild.exe" "D:\GeboArt.Dev\Smart Logic Soluctions (SLS)\KelorMVC.sln" /p:Configuration=Release /p:MvcBuildViews=true /v:minimal /nologo
```
- **Resultado:** Código de salida **`0`** (0 errores).
- **Artefactos compilados:** `CapaEntidad.dll`, `CapaDatos.dll`, `CapaNegocio.dll`, `CapaPresentacionAdmin.dll` y compilación completa de vistas Razor (`MvcBuildViews=true`).

---

## 5. Auditoría de Seguridad y Calidad

### 5.1 Controles Verificados (Sin hallazgos bloqueantes)

1. **IDOR Multi-Tenant (`BaseController.cs`, `Factura_DeliveryController.cs`, `Factura_EnviosController.cs`)**
   - `BaseController.EmpresaPermitida(int empresaPedida)` (`BaseController.cs:47-50`) fuerza `SessionHelper.GetEMPRESA_ID()` siempre que `SessionHelper.GetTipo() == "Cliente"`.
   - `Factura_DeliveryController`: aplica `EmpresaPermitida(...)` en `Factura_Delivery_Consultar` (`L51`), `Facturas_Contar` (`L76`) y `Factura_Delivery_Guardar_Modificar` (`L209`).
   - `Factura_EnviosController`: aplica `EmpresaPermitida(...)` en `Factura_Envios_Consultar` (`L50`) y `Factura_Envios_Guardar_Modificar` (`L188`), además de recalcular `ENVIO` y `TOTAL` en servidor desde `COSTO_ENVIO_NACIONAL` al crear (`CODIGO_ID == 0`).
   - `DespachoController`: deriva la empresa desde sesión (`EmpresaQueDespacha()` y `Hoja()`) sin confiar en parámetros del cliente cuando `Tipo == "Cliente"`.
   - `MensajeroController`: utiliza `MensajeroDeLaSesion()` en todas las operaciones del mensajero (`Facturas`, `Recogida`, `Recogida_Confirmar`, `Resumen`, `Semana`, `Historial`, `Entregar`, `Devolver`), sin aceptar `deliveryId` desde la petición.

2. **Impersonation (`ActuarComoController.cs`, `SessionHelper.cs`)**
   - `ActuarComoController`: protegido con `[ValidarSesion]` y `[SessionState(SessionStateBehavior.Required)]`.
   - `PuedeActuar()` (`ActuarComoController.cs:22-30`) valida estrictamente `SessionHelper.GetTipoReal() == "Interno"` y permiso `USUARIO_MODIFICAR` sobre `SessionHelper.GetIDReal()`.
   - `Iniciar` (`L56-97`) exige `[HttpPost]` y `Request.IsAjaxRequest()`, verifica que el mensajero o usuario de empresa destino exista y esté activo, confirma la pertenencia real a la empresa antes de fijar `Session[SessionHelper.CLAVE_ACTUAR]` y limpia `PermisosUsuario`.
   - `SessionHelper.GetUserData()` (`SessionHelper.cs:20-29`) solo aplica `CLAVE_ACTUAR` si la cookie real de `FormsAuthentication` pertenece a `"Interno"`.

3. **Modo Práctica (`PracticaFilter.cs`, `FilterConfig.cs`)**
   - Registrado globalmente en `FilterConfig.cs:12`.
   - Diseño **fail-closed**: cuando existe la cookie `sls_practica=1`, únicamente pasan peticiones `GET`/`HEAD`, los controladores libres (`Acceso`, `Invitacion`), la lista explícita `CONSULTAS_POST`, y acciones que cumplan `NOMBRE_CONSULTA` sin contener verbos mutantes (`Guardar|Insertar|Modificar|Eliminar|Registrar|Recibir|Asignar|Marcar|Anular`). Cualquier otro `POST` / escritura es bloqueado con respuesta JSON `practica: true`.

4. **Secretos y Configuración (`Web.config`, `connections.config`)**
   - `git diff CapaPresentacionAdmin/Web.config`: **únicamente** actualiza `AppVersion` de `1.0.1` a `2.0.0`.
   - `git diff CapaPresentacionAdmin/connections.config`: **vacío** (sin cambios).
   - **Aviso preexistente (sin modificar en esta integración):** persisten las claves `<add key="Correo" ... />` y `<add key="Clave" ... />` en texto claro en `CapaPresentacionAdmin/Web.config:16-17` dentro de la rama `production`. Se recomienda rotar dicha contraseña de aplicación y externalizar las credenciales SMTP fuera del repositorio según `ADR 002`.

5. **Anti-XSS en Renders JavaScript**
   - `Global.js:772-776` provee `window.HE_Esc` (escapa `&`, `<`, `>`, `"`, `'`).
   - `Home_Administrativo.js` escapa con `HE_Esc(...)` todos los campos provenientes de usuario/BD en el modal de devoluciones (`NFACTURA`, `MENSAJERO`, `EMPRESA`, `CLIENTE`, `MOTIVO`, `NOTA`, `REVISADO_POR`, `REVISION_*`, URLs de fotos y `r.mensaje`).
   - `Mensajero.js` (`MJ_Esc`), `Recepcion.js` (`RC_Esc`), `Hoja_Despacho.js` (`esc`) y `Dashboard.js` (`TC_Esc`) aplican escape DOM (`$('<div>').text(...).html()`) antes de insertar datos de usuario/BD en HTML.
   - `Home_Empresas.js` manipula valores mediante `.text(...)`, DataTables y SweetAlert (`text:`), sin concatenar HTML crudo de usuario.

### 5.2 Observaciones No Bloqueantes (Deuda / Defensa en Profundidad)

- **Endpoints preexistentes en `Factura_DeliveryController` / `Factura_EnviosController`:** `Factura_Delivery_Consultar_H_A` (`L86`), `Factura_Envios_Consultar_H_A` (`L65`), `Factura_Delivery_Obtener_Id` (`L234`) y `Factura_Envios_Obtener_id` (`L225`) son código preexistente de `production` que no filtran por `Interno` o `EmpresaPermitida(...)`. Conviene endurecerlos en una iteración posterior si se busca aislamiento estricto de secuencias/consultas históricas administrativas.
- **Consistencia de escape en atributos:** `MJ_Esc`, `RC_Esc`, `TC_Esc` y `esc` usan `$('<div>').text(...).html()` (no escapa `"`/`'`, aunque en `Mensajero.js:94` se remueve `'` explícitamente). Unificar todos los módulos hacia `window.HE_Esc` en una limpieza futura mejora la uniformidad defensiva.

---

## 6. Checklist Ordenado de Despliegue SQL (NO Ejecutado)

> **IMPORTANTE:** Todos los scripts están en `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)\docs\paquete\`. Ninguno ha sido ejecutado por el equipo de revisión.

Ejecutar en SQL Server Management Studio (previo backup completo de la base de datos y preferiblemente fuera de horario pico por creación de índices en `SQL_01`), **estrictamente en este orden**:

- [ ] **0. Backup previo:** Realizar copia de seguridad completa de la base de datos de producción (`db_aa1fe7_delivery`) y respaldo de la carpeta publicada actual.
- [ ] **1. `SQL_01_cambios.sql`:** Columnas nuevas (`ZONA`, `DESCRIPCION`, invitación empresas/mensajeros, `DIA_PAGO`, `COSTO_ENVIO_NACIONAL`), índices de rendimiento, tabla `DELIVERY_DEVOLUCION`, procedimientos de piloto mensajero, devoluciones, envío nacional fijo y liquidaciones.
- [ ] **2. `SQL_03_entrenamiento.sql`:** Tablas y procedimientos del módulo de entrenamiento ("Ayuda — Cómo usarme") y carga inicial de guías.
- [ ] **3. `SQL_05_dashboard.sql`:** Procedimientos `sp_Dashboard_Administrativo` y `sp_Dashboard_Sin_Recoger` para la Torre de control.
- [ ] **4. `SQL_07_despacho_recepcion.sql`:** Tablas, columnas y procedimientos para Hojas de Despacho y Recepción en SLS.
- [ ] **5. `SQL_09_recogida.sql`:** Configuración y flujo operativo de mensajeros de recogida.
- *(Nota: `SQL_06_arreglos.sql` contiene parches puntuales ya consolidados en `SQL_01_cambios.sql` para entornos donde `SQL_01` se aplicó previamente; `SQL_02`, `SQL_04`, `SQL_08` y `SQL_10` son scripts de rollback).*

---

## 7. Acciones Pendientes para el Dueño / Operador

1. **Probar y aplicar los scripts SQL en orden** (`SQL_01` → `SQL_03` → `SQL_05` → `SQL_07` → `SQL_09`) sobre entorno de pruebas / producción previo backup.
2. **Revisar `CapaPresentacionAdmin/Web.config` (líneas 16-17):** rotar la contraseña de aplicación del correo expuesto en `production` (`Correo` / `Clave`) y configurar las claves `SLS_SMTP_*` en el servidor según `docs/paquete/PRODUCCION_PASOS.md` y `ADR 002` (sin exponer secretos en Git).
3. **Confirmar y versionar en Git:** revisar los cambios en `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)` (`git status`) y ejecutar `git add`, `git commit` y `git push` a `production` cuando estés listo para desplegar.