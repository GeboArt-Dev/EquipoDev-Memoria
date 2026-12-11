---
tags: [smart-logic-solutions, review]
---
# Review - Ocultar errores de base de datos en login

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #95 · Rama `fix/95-ocultar-errores-bd-login` (sin commit) · Versión 2.11.3 (parche)
Relacionado: [[Fixes/Fix - Ocultar errores de base de datos en login]] · [[QA/QA - Ocultar errores de base de datos en login]]
Fecha: 11/12/2026

## Verificación propia
- Suite C# (`Tests/bin/WhatsAppUnitTests.exe`, binarios posteriores a los fuentes modificados): 1833 aprobados, 0 fallidos (incluye los 4 asserts de `Test_Seguridad_Login_ErrorBD_NoExponeDetalle`).
- `node --test Tests/Notas`: 26 de 26 en verde.
- Camino del login revisado: `CD_Acceso` -> `CN_Acceso` -> `AccesoController.Index (POST)` -> `Views/Acceso/Index.cshtml`. El controlador solo devuelve `oLogin.Mensaje` o textos fijos (l. 44, 99, 103); la vista pinta con `.text()` (sin XSS) y su `error:` usa texto fijo. `Usuarios_Restricciones_Sync` captura todo y devuelve permisos vacíos. Sin `customErrors` en Web.config: valor por defecto RemoteOnly (sin YSOD remoto). No queda fuga en el camino del login.

## Hallazgos

### Bloqueantes
0 hallazgos bloqueantes detectados.

### Importantes
- [Importante] Tests/WhatsAppUnitTests.cs:311-330 - El test prueba el helper aislado y la ausencia literal de `ex.Message` en el código fuente, pero no el comportamiento del camino real CN -> CD. | Impacto: un catch que devuelva `ex.ToString()`, `$"{ex}"`, `ex.InnerException.Message` o una variable `e.Message` pasaría el test. Un `ex.Message` legítimo en un log rompería el test sin motivo. | Solución: añadir un assert de comportamiento sin BD. El exe de pruebas no tiene `DB_CONEXION`, así que `Conexion.cn` lanza `ConfigurationErrorsException` dentro del try de `ValidarUsuario`: `var r = new CapaNegocio.CN_Acceso().Validar("u", "c").GetAwaiter().GetResult(); Assert(r.EsValido == 0 && r.Mensaje == CapaDatos.CD_Acceso.MENSAJE_SERVICIO_NO_DISPONIBLE && !r.Mensaje.Contains("DB_CONEXION"), "Login BD: CN_Acceso.Validar devuelve el mensaje genérico si la BD falla");` (para no depender del config del proceso, ejecutarlo con `EjecutarEnAppDomainConConfig("", ...)`). Con eso, el escaneo del fuente (l. 328-329) se puede eliminar o dejar como complemento.

### Menores
- [Menor] CapaDatos/CD_Acceso.cs:17-24 - Diseño: mezcla un mensaje para el usuario y el registro de errores dentro de la clase de acceso a datos, y `CN_Acceso` depende de `CD_Acceso` para un asunto transversal. No rompe las capas, porque CN ya referencia CD, y sigue el precedente `CapaDatos/ApiErrores.cs` y `TraductorErroresSql.cs`. | Solución (seguimiento opcional): moverlo a una clase estática propia, `CapaDatos/AccesoErrores.cs` (`public static class AccesoErrores { public const string MensajeServicioNoDisponible = "..."; public static string Registrar(Exception ex) {...} }`), igual que `ApiErrores`, o generalizar `ApiErrores.Registrar(contexto, ex, mensaje)`.
- [Menor] CapaDatos/CD_Acceso.cs:22 - `Trace.TraceError` no tiene destino persistente: `CapaPresentacionAdmin/Web.config` no declara `<system.diagnostics>`, así que solo se escribe en `DefaultTraceListener` (OutputDebugString) y en producción el detalle se pierde. Pasa lo mismo con `ApiErrores` y `TraductorErroresSql`. | Impacto: se pierde el diagnóstico, no hay riesgo de seguridad. | Solución (issue aparte): añadir en Web.config `<system.diagnostics><trace autoflush="true"><listeners><add name="archivo" type="System.Diagnostics.TextWriterTraceListener" initializeData="App_Data\Logs\trace.log" /></listeners></trace></system.diagnostics>` (o el destino del hosting) y revisar la redacción del README («se registra solo en el servidor»).
- [Menor] CapaPresentacionAdmin/Controllers/AccesoController.cs:101 - `catch (Exception)` responde un texto fijo correcto pero no registra nada (preexistente). | Solución: `catch (Exception ex) { System.Diagnostics.Trace.TraceError("[Acceso] Error inesperado en login: " + ex); return Json(...); }`.
- [Menor] CapaNegocio/CN_Acceso.cs:35-38 - El catch es casi inalcanzable, porque `CD_Acceso.ValidarUsuario` ya captura todo y `ConvertirSha256` recibe una cadena no vacía. No es un fallo, porque es defensivo y usa el mismo helper. Se anota para que no se lea como cobertura. Sin cambio requerido.
- [Menor] CapaDatos/CD_Acceso.cs:41 + AccesoController.cs:99 - `Login.Mensaje` puede venir del propio `sp_ValidarAcceso`, que no está versionado en `mssql_database/` y no se pudo auditar. Si el SP devuelve `ERROR_MESSAGE()` en `Mensaje`, quedaría una fuga fuera del alcance de este fix. | Solución: verificar el SP en la BD (o versionarlo en una migración) y confirmar que solo devuelve textos fijos.
- [Menor] Tests/WhatsAppUnitTests.cs:2746 - La decisión sobre Cliente viene en la práctica de un test preexistente que fija la regex `Cliente: '2026-12-v24[5-9]'` en `Tutor.js`. Eso va contra el espíritu de AGENTS.md («los tests no deben fijar el número de versión») y bloqueará cualquier novedad futura para Cliente. | Solución (seguimiento): relajar a `Cliente: '\d{4}-\d{2}-v\d+'` y comprobar la novedad de anticipo por su texto.

## Decisión sobre Cliente
Excluir a Cliente es aceptable para este parche, pero el motivo que da la nota del Fix («no les corresponde») no es exacto. Los usuarios Cliente usan el mismo `AccesoController` y estaban igual de expuestos. Lo que justifica excluirlos es otra cosa: la novedad describe un caso de fallo poco frecuente, no aporta valor de uso y, a clientes externos, un aviso emergente sobre fallos del sistema les comunica más incidente que mejora. Recomendación: mantenerla para Interno y Delivery, corregir el motivo en la nota del Fix y relajar el test de la l. 2746 para que la decisión no dependa de él.

## Reglas de AGENTS.md
- Novedad en `Notas_Version.js` con `{ para, texto }`, «Dónde:» y menos de 120 caracteres: cumple.
- Clave `NOVEDADES` de `Tutor.js` actualizada para Interno y Delivery: cumple.
- README con versión, registro de cambios y número de pruebas (1833), sin tocar la entrada histórica v2.11.0 (1829): cumple.
- `VERSION` y `Web.config` sin bump manual (lo hace el CI): cumple. El commit debe ser de tipo `fix(...)` para que el CI publique la 2.11.3 como parche.
- Sin secretos: el test usa un usuario ficticio (`usuario_prueba_bd`). Cumple.
- Ni commit ni push: cumple.

## Seguimiento fuera del alcance
Unos 51 usos de `ex.Message` en `CapaPresentacionAdmin/Controllers` (la nota del Fix habla de unos 135 en total) siguen el mismo patrón de fuga. Se recomienda un issue aparte.

## Veredicto
**APROBADO / LISTO PARA MERGE**: 0 bloqueantes, 1 importante (se recomienda añadir el assert de comportamiento antes del merge) y 6 menores para seguimiento.
