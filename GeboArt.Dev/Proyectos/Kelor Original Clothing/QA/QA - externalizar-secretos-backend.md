---
tags: [kelor-original-clothing, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: aprobado
fecha: 2026-10-27
---

# QA: externalizar los secretos del backend (fase 1)

Proyecto: [[KOC]] · Spec: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - externalizar-secretos-backend|Spec]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 014 - externalizar-secretos-backend|ADR 014]] · Guía: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Operaciones/Guía - secretos backend|Guía - secretos backend]]

- Alcance: fase 1 (`development` y staging), rama `feature/externalizar-secretos-backend` del repo `backend`, cambios sin commit. Fecha: 2026-10-27.
- Regla: esta nota no contiene valores de secretos. La evidencia de detección son recuentos por nombre de clave.
- Decisión del dueño posterior al ADR: no se crea una 2.ª contraseña de Gmail para staging; staging y producción comparten la credencial SMTP. La rotación de Gmail queda para la fase 2.

## Veredicto: APROBADO tras la segunda vuelta (2026-10-27); primera vuelta: RECHAZADO

Pendiente de rotación por el dueño (no cerrada). Primera vuelta, para el historial:

Un criterio Must de la spec falla con evidencia reproducible: HU-07, escenario "falla la autenticación" (BUG-01). Es un arreglo acotado en el dev. El resto de lo verificable en local pasa. Tras corregir BUG-01 y poner en verde `HU07_FalloDeEnvioSmtpEnClienteController_QuedaRegistradoElTipoDeFalloSinValores`, QA puede reverificar en minutos. La rotación y la fase 2 no condicionan el veredicto; la feature, cuando se apruebe, queda "pendiente de rotación por el dueño".

## Tabla de verificación

Leyenda: OK = verificado; FALLA = incumple; N/A = fase 2 o depende del dueño / del despliegue (con lo que sí se comprobó en local).

| Criterio Gherkin | Test asociado / evidencia | Resultado |
|---|---|---|
| HU-01 la clave expuesta queda revocada; el envío sigue con la credencial nueva | Lo hace el dueño tras QA (fase 2 para Gmail) | N/A |
| HU-01 QA no depende de la rotación | QA validó con las credenciales actuales en el archivo externo | OK |
| HU-02 credenciales expuestas dejan de dar acceso / app funciona tras rotar | Lo hace el dueño tras QA | N/A |
| HU-03 inventario previo de DDL | ADR §4.4 (3 sentencias clasificadas con archivo y línea) y `script0-precondiciones.sql` (solo lectura). No se ejecutó contra la BD | OK (revisión estática) |
| HU-03 el script no contiene contraseña y lo ejecuta el dueño | `grep` de password/CREATE LOGIN/CREATE USER en `tools/secretos/sql/*.sql`: 0; usa `:setvar USUARIO_APP`; script 1 con guarda de BD | OK |
| HU-03 usuario nuevo sin `db_owner` / no altera esquema permanente / humo con permisos limitados | Requiere que el dueño cree el usuario y ejecute los scripts | N/A |
| HU-04 sin clave SMTP en el código | `QaAceptacion` + `grep` en `*.cs` (324 archivos sin tests): `fromPassword`, `DefaultOtpFromPassword`, `EnvarCorreo`, `ConvertirSha512`: 0; único `NetworkCredential(` en `CN_Correo.cs` L85 con valores configurados; `Contrato_NoQuedanCredencialesSmtpEnElCodigo` | OK |
| HU-04 sin valor por defecto si falta la configuración | `Integracion_SinArchivoExterno...`, `EnvioCorreoSinConfiguracionTests`, `CN_CorreoTests.Enviar_SinClave...`: no se envía nada | OK |
| HU-05 todos los envíos usan la misma configuración | 0 `new SmtpClient` fuera de `CN_Correo.cs`; los 13 puntos de envío (Acceso, Cliente x11, Admin) llaman a `CN_Correo.CrearCliente(CN_Correo.ObtenerOpciones())` | OK |
| HU-05 un solo punto de lectura SMTP | `SMTP_FROM_PASSWORD` solo en `CN_Correo.cs` (1 archivo); `Contrato_SmtpFromPasswordSoloApareceEnCNCorreo` | OK |
| HU-06 sin credenciales de BD en archivos versionados | Recuento de los valores reales (usuario y contraseña de BD, 8 claves) sobre los 8059 archivos versionados o no ignorados del repo: 0 coincidencias (control positivo sobre `_secretos`: 8 de 8). `ConfiguracionVersionadaTests`. `Settings.Designer.cs` y `Settings.settings` de Admin y CapaClienteTienda sin ajuste `Conexion` | OK |
| HU-06 la DLL no lleva la cadena compilada | `CapaClienteTienda.dll` compilado en Release desde una copia limpia tipo CI: 0 coincidencias (UTF-8 y UTF-16, ambas alineaciones). Los paquetes Web Deploy de Tienda y Admin (886 y 1327 archivos): 0 | OK |
| HU-07 falta un secreto: error con el nombre de la clave, sin valores, mensaje genérico al cliente | `SecretosConfigTests`, `EnvioCorreoSinConfiguracionTests`, `Integracion_SinArchivoExterno...` (AppDomain, ruta real): traza con `DB_CONEXION`, 0 valores; Tienda responde 403 sin token configurado (`CN_CachePurgaTests`) | OK |
| HU-07 falla la autenticación: el log registra el tipo de fallo sin valores | `HU07_FalloDeEnvioSmtpEnClienteController_...`: ningún registro en el log al fallar el envío (BUG-01). BD: ningún `catch` registra la cadena (T-04, `grep` de `ConnectionString` en `CapaDatos`: 0) | **FALLA** |
| HU-08 el desarrollador arranca en local con credenciales de desarrollo | Tienda en IIS Express (puerto 64018) con `_secretos\backend-tienda.config`: 13 tipos de producto y 3 productos del catálogo leídos de la BD de desarrollo; `git status` sin secretos. El envío real de un OTP no se hizo (restricción: no enviar correos) | OK (sin envío real) |
| HU-08 el archivo local no entra con `git add` | `HU08_GitIgnoraLosArchivos...`: `_secretos/`, `*.secrets.config`, `secretos-*.config`, `.env*` ignorados; `*.example.config` no. El archivo real está fuera del repo | OK |
| HU-09 archivo fuera de wwwroot / no descargable / despliegue / un deploy no pisa los secretos | Depende de T-01 y del despliegue a staging. En local: `/_secretos/...`, `/Web.config`, `/bin/...dll` y `/deploy/_staging/...` dan 404; `msdeploy -setParam SecretosArchivo` sustituye `appSettings/@file` en el paquete resultante (Tienda y Admin) | N/A |
| HU-10 activación automática tras clonar y compilar | `HU10_TrasClonarYCompilar...`: clon con `core.hooksPath` vacío; tras `msbuild` queda `.githooks`; el push con secreto sale con código distinto de 0, mensaje `Ajustes.config:2:` sin el valor, y el remoto no cambia | OK |
| HU-10 activación tras pull | Mismo mecanismo (el target corre en cada compilación sin hooks activos) | OK |
| HU-10 la compilación no repite la configuración | Misma prueba: 2.ª compilación, `.git/config` idéntico y código 0 | OK |
| HU-10 script de instalación manual | `HU10_PushLimpio...`: `instalar-hooks.ps1` activa los hooks; pre-commit bloquea `NetworkCredential` literal con `Correo.cs:1:`; el pre-push rechaza una rama nueva con un secreto en un commit intermedio y la rama no llega al remoto | OK |
| HU-10 push limpio y menos de 30 s | Misma prueba, aserción `< 30 s` en verde (hooks reales, git real, remoto local) | OK |
| HU-10 estado inicial limpio | `escanear-secretos.ps1 -Modo arbol`: 0 hallazgos (verificado antes y después de editar los README). Excepciones en `.secretscan-allow`: 4 de pruebas con justificación y 2 de H-11 (`machineKey`) | OK |
| HU-10 límite `--no-verify` documentado | Guía §8, `README.USO.md` y `tools/secretos/README.md`; el test confirma que `--no-verify` pasa | OK |
| HU-12 evaluación de riesgo y sin borrar | ADR §2.6; no se borró nada. Medir niveles (T-10) depende del dueño en VS | N/A (medición del dueño) |
| HU-12 no se crean más niveles tras 2 publicaciones | Requiere publicar desde VS | N/A |
| HU-12 la carpeta no se publica | Paquete Admin con `deploy/_staging` de 3 niveles simulado en una copia limpia: 1604 entradas, 0 con `_staging`; `hiddenSegments` `deploy` presente; 404 local | OK |
| HU-13 lista exacta por secreto / sin valores / cubre configuración inicial | Guía §2 y §3; recuento de valores en la guía: 0 | OK |
| HU-13 aviso al dueño | Lo hace el orquestador | N/A |
| HU-14 el token no está en el repo | `TiendaCacheNotificador.cs` y `TiendaController.cs` usan `CN_CachePurga`; `Web.config`/`Web.Staging.config` sin la clave; recuento: 0 | OK |
| HU-14 la purga sigue funcionando | Receptor local: con el token del archivo externo responde 200; con un token inválido se rechaza (401, que FormsAuth entrega como 302). La purga de extremo a extremo desde el Admin no se ejecutó | OK (receptor) |
| HU-14 falta el token | `CN_CachePurgaTests`: el emisor no envía y registra solo el nombre; el receptor responde 403 | OK |
| HU-14 rotación coordinada | Lo hace el dueño tras QA | N/A |
| Cierre: la rotación no bloquea QA | Aplicado: este veredicto no depende de ella | OK |

Resumen: OK 25, FALLA 1, N/A 8 (dueño, T-01, despliegue o fase 2).

## Verificaciones transversales pedidas

- Valores por defecto de secretos en el código: ninguno literal. Excepción de comportamiento: ver BUG-02 (clave derivada para los tokens del carrito compartido).
- Settings.Designer.cs: sin cadena en Admin ni en CapaClienteTienda.
- Una sola ruta SMTP: sí (`CN_Correo`). `CN_Correo.Enviar` (que clasifica y registra fallos) no tiene llamadores: ver BUG-01.
- Paquete Web Deploy: sin `_staging`, sin `deploy/` y sin archivos de secretos; 0 valores en 2213 archivos. Construido desde una copia limpia del árbol con los comandos exactos del CI (`msbuild ... /p:DeployOnBuild=true /p:WebPublishMethod=Package`). El paquete lleva `parameters.xml` con `SecretosArchivo`.
- Emisor y receptor del token: Admin (`TiendaCacheNotificador.DespacharPurga` -> `CN_CachePurga.TryResolverTokenEmisor`) y Tienda (`CACHE_PURGAR_WEB` -> `CN_CachePurga.Validar`). Frontend: sin referencias (T-17).
- Workflow: los 12 hunks del diff están antes de la línea 401, donde empieza `deploy_production`; ese job no se toca. Las partes cambiadas son los pasos de escaneo en `build` (rama distinta de master) y en `deploy_staging`, la variable `SECRETOS_ARCHIVO_*` obligatoria y el `-setParam` en el sync y el rollback. El workflow no se ejecutó en GitHub (pendiente del dueño).
- Plantillas `.example`: 8 claves de Tienda y 4 de Admin con marcadores `__X__`; el escáner las acepta con marcador y rechaza un valor real (`probar-escaner.ps1`).
- Hooks reales: ejecutados solo en repos temporales del scratchpad. En el repo real `core.hooksPath` sigue sin fijarse (todas las compilaciones con `CI=true`).

## Humo local de Tienda

IIS Express, puerto 64018, `CapaPresentacionTienda` con el archivo externo `..\..\_secretos\backend-tienda.config` y la BD de desarrollo (solo lecturas).

- `GET /Tienda/TIENDA_TIPO_PRODUCTO_ACTIVO_CONSULTA_WEB` -> 200, 13 tipos.
- `POST /Tienda/TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB` (tipo con más productos) -> 3 productos: la aplicación leyó `DB_CONEXION`.
- `POST /Tienda/CACHE_PURGAR_WEB`: token del archivo externo -> 200; token inválido -> 302 (401 reescrito por FormsAuth; ver O-1).
- 404 en `/_secretos/...`, `/Web.config`, `/bin/CapaDatos.dll` y `/deploy/_staging/Web.config`.
- `REVIEW_INVITE_DISPATCH_ENABLED` no está definida: el servicio de invitaciones de reseña no arranca. No se envió ningún correo.
- No ejecutado: Admin local, envío de correos reales, pago Azul y login de cliente. Un "sin archivo externo" por HTTP tampoco: lo cubre la prueba de integración en un AppDomain con la ruta real de `ConfigurationManager`.

## Tests añadidos

Archivo: `backend/tests/KelorMVC.Tests/Secretos/QaAceptacionSecretosTests.cs` (6 pruebas).

| Prueba | Cubre | Resultado |
|---|---|---|
| `Integracion_ArchivoExternoSeFusionaPorLaRutaRealYGanaElExterno` | `appSettings file=` real (ruta relativa `..\ext`), fusión y precedencia, `Conexion.cn` por la ruta real, 0 trazas | OK |
| `Integracion_SinArchivoExternoLaAppNoCaeEnElArranqueYFallaControladaSinValores` | archivo ausente: sin error de arranque, `ConfiguracionFaltanteException(DB_CONEXION)`, nombre en la traza y 0 valores | OK |
| `HU07_FalloDeEnvioSmtpEnClienteController_QuedaRegistradoElTipoDeFalloSinValores` | fallo de envío (host `127.0.0.1:1`, sin salida de correo) debe dejar traza sin valores | **FALLA (BUG-01)** |
| `HU08_GitIgnoraLosArchivosDeSecretosPeroNoLasPlantillasExample` | ignorados de git | OK |
| `HU10_TrasClonarYCompilarUnaVezElPushConSecretoSeRechazaSinPasosManuales` | clon, compilación, idempotencia, rechazo del push, remoto intacto, `--no-verify` | OK |
| `HU10_PushLimpioPasaEnMenosDe30sYElPreCommitBloqueaLoPreparado` | script de respaldo, push limpio < 30 s, pre-commit, pre-push en rama nueva | OK |

Suite completa (`dotnet test`, `CI=true`): 447 pruebas, 446 en verde, 1 en rojo (la de BUG-01, que se deja a propósito como regresión). Antes de mis pruebas: 441 en verde, confirmado de forma independiente. Las pruebas usan valores ficticios y repos temporales (`TMP` apuntado al scratchpad en mi ejecución).

## Bugs

### BUG-01 (Media, bloqueante): los fallos de envío SMTP no dejan ningún registro (HU-07, escenario "falla la autenticación")
- Dónde: `CapaPresentacionTienda/Controllers/ClienteController.cs` L1081, 2678, 2897, 3875, 4122, 4210 y 4513 (catch con `CN_Correo.MensajeSeguro`), y `CapaPresentacionAdmin/Controllers/Enviar_CorreoController.cs` L822. `CN_Correo.Enviar` registra el tipo de fallo, pero nadie la llama.
- Pasos: configurar `SMTP_HOST=127.0.0.1`, `SMTP_PORT=1` (o una credencial inválida) y provocar un envío desde `ClienteController` (por ejemplo OTP de registro). Ejecutar `HU07_FalloDeEnvioSmtpEnClienteController_...`.
- Esperado (spec): el log registra el tipo de fallo sin la credencial. Obtenido: ninguna entrada. Antes del cambio el cliente veía `ex.Message`; ahora ve un mensaje genérico y el operador no tiene ningún dato para diagnosticar (clave de aplicación revocada, red, etc.). Justo después de rotar Gmail esto importa.
- Arreglo sugerido: usar `CN_Correo.Enviar` en esos puntos, o que `MensajeSeguro` registre `ex.GetType().Name` y el `StatusCode` de `SmtpException` con `Trace.TraceError`, nunca el mensaje ni valores. Añadir lo mismo en el Admin.

### BUG-02 (Baja, no bloqueante): clave derivada de la aplicación para el token del carrito compartido si falta la configuración
- Dónde: `CapaPresentacionTienda/Controllers/CarritoController.cs` L145 y `ClienteController.cs` L181 (`ResolveWhatsappSharedCartTokenSecret`): si no hay secreto dedicado ni `JWT_SECRET`, firman con una semilla construida con `AppDomainAppId`, `AppDomainAppPath` y un literal, predecible.
- Pasos: arrancar Tienda sin `JWT_SECRET` ni `WHATSAPP_SHARED_CART_TOKEN_SECRET`; los tokens `/c/<código>` se firman con esa clave.
- Esperado (T-08): la falta de `JWT_SECRET` produce un fallo controlado y no un respaldo. Obtenido: el JWT sí falla de forma controlada; los tokens del carrito compartido usan un respaldo adivinable. Código anterior a la feature; con el archivo externo ausente la app tampoco tiene `DB_CONEXION`, así que el riesgo práctico es bajo. Se recomienda fallar cerrado o abrir un `/fix`.

## Observaciones (sin severidad de bug)

- O-1: `CACHE_PURGAR_WEB` devuelve 401 y FormsAuth lo reescribe a 302 hacia `Tienda/Home`. Comportamiento previo; el emisor ignora la respuesta.
- O-2: `CN_Correo.EsFalloDeAutenticacion` clasifica con `ClientNotPermitted` y `MustIssueStartTlsFirst`; Gmail rechaza una clave inválida con otro código, por lo que `FalloAutenticacion` casi nunca se activaría. Revisar al resolver BUG-01.
- O-3: un `-setParam SecretosArchivo` sobre un paquete estable anterior que no declara el parámetro (rollback a una versión previa a la feature) no está probado; verificarlo en el primer rollback real.
- O-4: H-11: `machineKey` de Admin en texto plano, aceptado en `.secretscan-allow` como pendiente del dueño. Es un secreto versionado que el escáner no bloquea; la decisión es del dueño (guía §11).
- O-5: `backend-tienda.config` colocado dentro del repo no queda ignorado por nombre; solo lo bloquearía el escáner por contenido (guía §8).
- O-6: la lectura de `appSettings file=` fuera de `wwwroot` en site4now sigue sin verificarse hasta T-01.

## Pendiente del dueño o del despliegue (no condiciona este veredicto)

T-01 (spike FTP en staging), verificación del workflow en GitHub, T-10 en Visual Studio, subir los archivos de staging y crear las variables `SECRETOS_ARCHIVO_*`, scripts T-SQL de desarrollo, decisión H-11, limpieza de `.pubxml`, rotación (fase 1 tras QA; Gmail y producción en la fase 2, R-PROD).

## Segunda vuelta (2026-10-27)

Veredicto: **APROBADO** (fase 1). La feature queda "pendiente de rotación por el dueño" y la fase 2 sigue sin ejecutarse.

| Punto | Resultado | Evidencia |
|---|---|---|
| BUG-01 cerrado | OK | `CN_Correo.RegistrarFallo` es la vía única. La prueba `HU07_...` (sin modificar) pasa. Prueba nueva `R2_RegistroDeFalloSmtp_NoIncluyeValoresNiMensajesEnClienteYAcceso`: con una credencial, un remitente, un destinatario, un host y un OTP ficticios, la traza real de `ClienteController` y `AccesoController` es solo `[CN_Correo] Fallo de envio SMTP (SmtpException, estado GeneralFailure).` x2. No aparece ninguno de esos valores ni el texto de la excepción |
| BUG-02 cerrado | OK | `R2_CarritoCompartido_FirmaConJwtSecretYFallaCerradoSinSecretos`: con `JWT_SECRET` presente el token se emite, es determinista y cambia con el código; con un secreto corto o vacío el token sale vacío (falla cerrado) |
| H-11 en el paquete (riesgo crítico) | OK, no entra | Paquete Admin construido con los comandos del CI desde el árbol REAL (donde existe `CapaPresentacionAdmin/machineKey.secrets.config`): 1604 entradas, 0 con `machinekey` o `.secrets.config`, 0 con `_staging`, y 0 de los 2 valores de la machineKey dentro del paquete extraído. El `.csproj` no menciona el archivo (no es Content) y `OnlyFilesToRunTheApp` solo publica los elementos del proyecto |
| Admin arranca con `configSource` | OK | IIS Express (puerto 64019): `/` -> 200 sin error de configuración |
| `/machineKey.secrets.config` | OK | 404 (también 404 en `/Web.config`, `/bin/CapaDatos.dll`, `/deploy/_staging/Web.config`) |
| `-skip` del workflow | OK en alcance, sintaxis válida; pendiente del primer despliegue | Líneas 318 y 370, antes de la línea 403 (`deploy_production`): solo en el sync y el rollback de `deploy_staging`. `msdeploy -verb:sync` con ese `-skip` y `-setParam` se ejecutó en local contra un paquete: el analizador lo acepta (1607 cambios, 0 errores). Que preserve de verdad el archivo en el servidor no se puede comprobar fuera de GitHub y site4now |
| Suite completa | OK | 454 pruebas, 454 en verde (452 del dev + 2 mías), 0 en rojo |
| Release | OK | `KelorMVC.sln` Release con 0 errores y `CapaClienteTienda` Release con 0 errores |
| Escáner `-Modo arbol` | OK | 0 hallazgos |
| Recuento de valores reales | OK | Árbol (8063 archivos no ignorados): 0 coincidencias de las 8 claves y 0 de los 2 valores de la machineKey. Paquete Admin del árbol real (1327 archivos): 0 |
| Guía §5 y §11 y READMEs | OK | Reflejan machineKey con `configSource`, plantilla, `-skip`, ignorados por nombre, `RegistrarFallo` y `CN_SecretoCarritoCompartido`. Recuento de valores en la guía y los READMEs: 0 |
| O-5 | OK | `.gitignore` y la regla S07 cubren `backend-*.config`, `*-staging.config`, `*-produccion.config`, `machinekey-*.config` y `*.secrets.config` |

Notas de la segunda vuelta:
- Restos en `objRelease` (`AspnetCompileMerge`, `__TestProfilesForFilePreview__`) de compilaciones antiguas, ignorados por git, aún contienen valores antiguos; los binarios actuales (`bin`) están limpios. Se borran con una compilación limpia.
- El archivo `machineKey.secrets.config` queda fuera del paquete solo porque el proyecto no lo incluye. Si alguien lo añade al `.csproj` como Content (por ejemplo con "Incluir en el proyecto" en VS), se publicaría. Mantenerlo sin incluir.
- Antes de desplegar Admin a staging, el dueño debe subir `machineKey.secrets.config` a la raíz del sitio (si falta, error 500.19). La primera sincronización real con `-skip` queda como pendiente del primer despliegue.
- Sin bugs nuevos.
- Pendientes del dueño sin cambios: T-01, verificar el workflow en GitHub, T-10 en VS, subir archivos de staging y variables `SECRETOS_ARCHIVO_*`, scripts T-SQL, limpieza de `.pubxml`, rotación y fase 2.

## Documentación

- README del repo (en el repo, CRLF): `backend/README.md` (bloques "Nuevas Capacidades y Cambios (ADR 014)" y "Referencia Técnica de Funciones y Hooks (ADR 014)"), `backend/README.USO.md` (sección "Configuración de secretos" y nota de despliegue), `backend/README.TECNICO.md` (entrada 2026-10-27), `backend/tools/secretos/README.md` (nuevo) y README raíz.
- Versión 1.2.0 (menor): README raíz, `frontend/package.json` y `frontend/package-lock.json`. Los `AssemblyInfo` están todos en 1.0.0.0 mientras el README ya iba por 1.1.4: el repo no los mantiene y no se tocaron.

Proyecto: [[KOC]]

## Revisión de código (2026-10-28)

- Veredicto final del code-reviewer: **APROBADO**. Hubo 4 vueltas.
  - **Vuelta 1:** `-setParam` incompatible con paquetes anteriores y hueco en la regla S03 del escáner (bloqueantes); S01 con espacios, escáner tolerante a fallos de git y aviso JWT/carrito compartido (importantes).
  - **Vuelta 2:** el modo push solo comparaba el árbol final; se cambió a `git log -p` por commit.
  - **Vuelta 3:** los merge commits no se analizaban; se añadió `--diff-merges=first-parent`.
  - **Vuelta 4:** sin hallazgos.
- Verificación final del orquestador: 456/456 tests en verde, escáner `-Modo arbol` con 0 hallazgos, `core.hooksPath` sin fijar en el repo real y cambios sin commit en `feature/externalizar-secretos-backend`.
- Requisito nuevo: git 2.31 o superior para el modo push del escáner (documentado en `tools/secretos/README.md`).
- Estado de la feature: **fase 1 lista, pendiente de commit/push autorizado por el dueño, de los pasos del dueño en staging y de la rotación (fase 2)**.
