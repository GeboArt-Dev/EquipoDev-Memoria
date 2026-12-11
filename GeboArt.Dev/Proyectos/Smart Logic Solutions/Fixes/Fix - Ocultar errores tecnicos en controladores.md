---
tags: [smart-logic-solutions, fix]
---
# Fix - Ocultar errores tecnicos en controladores

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #96 · Rama `fix/96-ocultar-errores-tecnicos` (sin commit) · Parche
Relacionado: [[Fixes/Fix - Ocultar errores de base de datos en login]] (issue #95)
Fecha: 11/12/2026

## RCA
Los `catch (Exception ex)` de los controladores copiaban `ex.Message` a Json, ViewBag, TempData o al estado HTTP. Ese texto incluye detalles técnicos (SQL, servidores, respuesta cruda de la DGII, SMTP). Además, la capa de negocio y de datos envolvía los errores con `"Error en ...: " + ex.Message` y lanzaba las validaciones como `Exception` genérica, así que el controlador no podía distinguir un aviso para el usuario de un fallo técnico. `Trace.TraceError` no tenía destino persistente (sin `<system.diagnostics>`), por lo que el detalle se perdía.

## Cambios
- `CapaDatos/ErroresUsuario.cs` (nuevo): `Mensaje(contexto, ex)` devuelve el texto de `ReglaNegocioException` (o de un error SQL traducible por `TraductorErroresSql`); en cualquier otro caso registra `Trace.TraceError("[contexto] " + ex)` y devuelve "Ocurrió un error inesperado. Inténtalo de nuevo o contacta al administrador." `Registrar(contexto, ex)` solo deja el log.
- 51 usos de `ex.Message` sustituidos en 16 controladores (Api_Factura, Base, Cierre_Caja, Comprobante_Fiscal, Configuracion, EmpresaReporte, Entrega_Liquidacion, Enviar_Correo, Factura, Factura_Asignacion, Factura_Delivery, Factura_Entregar, Factura_Envios, Factura_Reporte, Home, Home_Administrativo, Reportes). El inventario encontró además Factura_Entregar, Factura_Reporte, Home, Home_Administrativo y Reportes, que no estaban en la lista inicial. Los prefijos tipo "Error en el servidor: " se eliminan porque el mensaje ya es completo.
- Validaciones convertidas a `ReglaNegocioException("VALIDACION", ...)` para que se sigan viendo: `CN_Entrega_Liquidacion` (7 throws), `CN_Factura` (empresa, total, fechas de reportes), `CN_Api_Factura` (empresa y token). Los envoltorios `catch (Exception) { throw new Exception("Error en CN_...") }` ahora dejan pasar `ReglaNegocioException` (`CN_Factura`, `CN_Factura_Asignacion`).
- `Api_FacturaController`: `catch (ArgumentException)` pasa a `catch (ReglaNegocioException)` (400 con el mensaje de validación).
- `Factura_EntregarController`: el aviso de correo fallido queda "(Nota: no se pudo enviar el correo de entrega.)" y el detalle va al log.
- `FacturaController` (DGII): "Factura guardada, pero hubo un problema con DGII. " + mensaje seguro; la respuesta cruda de la DGII queda solo en el log.
- Log: `CapaPresentacionAdmin/Infraestructura/RegistroTrace.cs` + llamada en `Global.asax.cs` `Application_Start` con `Server.MapPath("~/App_Data/Logs")`; archivo mensual `sls-trace-AAAAMM.log`, listener único e idempotente. `Web.config` declara `<system.diagnostics><trace autoflush="true" />`. La ruta no va en Web.config porque una relativa en IIS resuelve al directorio de w3wp. `App_Data/Logs/.gitkeep` y `.gitignore` (`App_Data/Logs/*`). `Web.Release.config` no toca diagnostics. IIS no sirve App_Data.
- `Tests/Errores/ErroresUsuarioTests.cs` añadido a `.github/workflows/backend-iis-deploy.yml` (lista de csc) y registrado en `Tests/WhatsAppUnitTests.cs`.

## Corrección tras QA RECHAZADO (fugas indirectas B1/B2)
- 63 usos más de `ex.Message` en CapaDatos (15 CD_*), CapaNegocio (10 CN_*) y `ServicioECF`: los campos `Mensaje`/retornos tipo `(false, "...: " + ex.Message)` ahora usan `ErroresUsuario.Mensaje("Clase.Metodo", ex)`; los `throw new Exception("..." + ex.Message)` pasan a `throw new Exception("...", ex)` (el detalle va como InnerException al log).
- `Correo_Invitacion`: "No se pudo enviar el correo de invitación." y detalle al log. `CN_Recursos.ConvertirBase64` ya no devuelve `ex.Message` como texto (devuelve vacío y registra).
- Excluidos a propósito (comentado en el test): CD_Acceso.cs y CN_Acceso.cs (fix #95), CD_WhatsApp.cs, WhatsAppClientService.cs, WhatsAppBot/, Migraciones/ (log o fuera de alcance), y ErroresUsuario/Traductores (leen SqlError.Message para traducir).
- Test: el escaneo ahora cubre Controllers + CapaDatos + CapaNegocio + Servicios + Infraestructura con el identificador real de cada `catch (X nombre)`; test de comportamiento Cierre de caja CN->CD sin BD (mensaje genérico) y validación conservada. Suite: 1857 aprobados, 0 fallidos.
- Riesgo conocido: SP heredados que lanzaban RAISERROR con texto de negocio fuera de la lista blanca de `TraductorErroresSql` ahora salen genéricos (el texto queda en el log).

## Casos de validación conservados
- Liquidación: "Debe indicar los datos de la liquidación.", "Debe seleccionar una empresa válida.", "No hay paquetes disponibles/pendientes...", "No se ha identificado un usuario válido...", "El código de la liquidación no es válido." (ya eran `ReglaNegocioException` los B1/B2/B3).
- Factura: "Debe especificar una empresa.", "El total de la factura debe ser mayor a 0.", "Las fechas de inicio y fin son obligatorias." (reportes).
- API: empresa inválida y token obligatorio (400).
- Errores de negocio de SPs traducidos por `TraductorErroresSql` (51100-51199 y lista blanca 50000) y los `out string Mensaje` / campos `Mensaje` de los SP siguen igual (no pasan por excepciones).

## Tests (1853 aprobados, 0 fallidos en total)
`Errores 01-07`: helper no devuelve el texto y registra en Trace; regla de negocio se conserva y no se registra; validaciones CN conservadas (9 casos); `ErrorJson` genérico vs regla; escaneo de `Controllers/*.cs` (patrón `ex|e|exc|exception|error|inner` + `.Message|ToString(|InnerException|StackTrace`, excluye comentarios y `RegistrarLogSeguroAsync`) con test del propio patrón sin falsos positivos; Web.config, Global.asax, `.gitkeep` y escritura real en archivo con autoflush.

## Pendiente / notas
- `ServicioECF.ProcesarFacturaElectronica` sigue devolviendo `ex.Message` hacia el controlador, pero ya se filtra en `FacturaController` y queda en el log.
- Sin rotación/limpieza de logs más allá del archivo mensual.

## Observación B3 (QA aprobó)
- `WhatsAppClientService`: `ErrorMensaje` ya no lleva `ex.Message` (rechazo local "Solicitud invalida. Revisa los datos del mensaje.", fallo de envío genérico, advertencia de BD secundaria sin detalle); el detalle va a `ErroresUsuario.Registrar` y al log interno. `WhatsAppWebhookController.TestSend` queda limpio porque solo devuelve ese `ErrorMensaje`. Se quitó de las exclusiones del escaneo (el escaneo tolera argumentos de llamadas `IntentarLogAsync`/`Log_InsertarAsync`). Suite: 1857 aprobados, 0 fallidos.

## Cambios pedidos por el code-reviewer
- `.gitignore`: `[Ll]ogs/` ignoraba `App_Data/Logs`; se añadió `!CapaPresentacionAdmin/App_Data/Logs/` antes de `Logs/*` y la negación de `.gitkeep`. Verificado con `git check-ignore -v` y `git add -n`: `.gitkeep` se versiona y los `.log` no. Test `Errores 07c2` lo comprueba con `git check-ignore` (se omite si no hay git).
- Workflow: `-skip:skipAction=Delete,absolutePath=\\App_Data\\Logs(\\|$)` en los 4 bloques de msdeploy, con el estilo del skip de Comprobantes.
- `RegistroTrace`: listener propio `ListenerArchivoMensual` que deriva el archivo por mes al escribir (con lock; un fallo de disco no tumba la app) y `LimpiarAntiguos` al iniciar (más de 6 meses).
- `ErroresUsuario.Mensaje` recorre la cadena `InnerException` (máx. 10) buscando `ReglaNegocioException` o SqlException traducible.
- `WhatsAppClientService.IntentarLogAsync` enmascara el campo `"to"` del payload (queda `***1234`); la línea 796 citada no existe en esta rama (el archivo tiene ~630 líneas), el único punto donde el teléfono entraba al log era el payload.
- Tests `Errores 08a-08e`. Suite C#: 1863 aprobados, 0 fallidos. `node --test Tests`: 404/406; solo fallan E46 y E47 (preexistentes por fecha).
