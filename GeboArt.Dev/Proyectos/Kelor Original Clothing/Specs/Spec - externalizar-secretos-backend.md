---
tags: [kelor-original-clothing, spec]
tipo: spec
proyecto: "Kelor Original Clothing"
estado: aprobada
fecha: 2026-10-26
revision: 2026-10-27
---

# Spec: externalizar y rotar los secretos del backend (SMTP, base de datos y token de purga de caché)

- Fecha: 2026-10-26.
- Revisión 2 (2026-10-27): incorpora las respuestas del dueño a P-01…P-11 (D-01…D-11).
- Revisión 3 (2026-10-27): incorpora las respuestas del dueño a Q-01…Q-06 (D-12…D-17).
- Aprobada por el dueño (2026-10-27). Respuestas a Q-07 y Q-08 registradas como D-18 y D-19.
- Tipo: seguridad (deuda registrada en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]], sección "Infraestructura y despliegue")
- Proyecto: [[KOC]]
- Repositorio afectado: `backend/` (remoto privado en GitHub, unos 670 commits). El frontend no se modifica (D-14).
- Regla de esta nota: aquí solo se citan archivos y líneas. No se copia ningún valor de contraseña, usuario, token ni cadena de conexión.

## Diagnóstico

Hay tres secretos del backend en texto plano y versionados en git: la clave de la cuenta Gmail que envía los correos a clientes, la cadena de conexión a SQL Server y el token de purga de caché. Cualquiera con acceso al repositorio, a un clon o a un paquete de despliegue puede usarlos. Quitarlos del código evita que se filtren valores nuevos. Lo que ya se filtró solo queda sin valor cuando el dueño rota las credenciales (D-12).

- `[Seguro]` (lo verificó el orquestador) La clave SMTP aparece en 4 puntos del código:
  - `CapaPresentacionTienda/Controllers/AccesoController.cs` ~L160: `ResolveOtpSenderPassword()` lee un appSetting y, si falta, usa la constante `DefaultOtpFromPassword` escrita en el código.
  - `CapaPresentacionTienda/Controllers/ClienteController.cs` L3159: `const string fromPassword` literal, usada en ~L1059, ~L2665, ~L2892 y ~L3065.
  - `CapaPresentacionAdmin/Controllers/Enviar_CorreoController.cs` L36: `const string fromPassword` literal, usada en ~L811.
  - `CapaNegocio/CN_Recursos.cs` L70: `NetworkCredential` con la cuenta y la clave escritas en el código.
- `[Seguro]` La cadena de conexión con usuario y clave está en:
  - `Web.config` de `CapaPresentacionTienda`, `CapaPresentacionAdmin` y `CapaClienteTienda` (`connectionStrings`).
  - `CapaClienteTienda/Properties/Settings.settings` y `Settings.Designer.cs`. El valor por defecto queda compilado dentro de la DLL.
  - `CapaClienteTienda/Properties/PublishProfiles/IISProfile.pubxml`.
  - `CapaPresentacionAdmin/deploy/_staging`: git lo ignora, pero contiene copias anidadas de forma recursiva que incluyen la cadena. El dueño lo usa para desplegar desde Visual Studio.
- `[Seguro]` (según Pendientes) Token de purga de caché: valor por defecto en `TiendaCacheNotificador.cs:32` y versionado en `Web.config` / `Web.Staging.config`. El frontend tiene su propia copia del token.
- `[Seguro]` Los secretos están en el historial de git al menos desde 2026-01-29. La historia no se purga (D-05).
- `[Seguro]` (lo confirmó el dueño) El usuario de BD de la aplicación tiene `db_owner`.
- `[Seguro]` (lo verificó el orquestador) `CapaDatos` hace unas 505 llamadas a procedimientos almacenados, unas 80 consultas con SQL en texto y algún `CREATE TABLE` / `DROP TABLE` en tiempo de ejecución.
- `[Seguro]` La BD está en un hosting compartido (site4now) al que se puede llegar por Internet. Desarrollo y producción usan usuarios y contraseñas distintos.

## Evaluación de criticidad (SMTP frente a BD)

| Aspecto | Cuenta Gmail (SMTP) | Base de datos (SQL Server) |
|---|---|---|
| Qué da al atacante | `[Probable]` Enviar correos como la tienda. Si la clave es una contraseña de aplicación, puede que también dé acceso al buzón por IMAP. | `[Seguro]` Control total de la BD, porque el usuario es `db_owner`: leer, modificar y borrar datos, tablas y procedimientos. |
| Datos en riesgo | Correos de OTP, registro y restablecimiento de clave que se envían a clientes. Si hay acceso al buzón, también los enviados guardados. | Datos personales de clientes (nombre, correo, teléfono, dirección, fecha de nacimiento), pedidos, precios y hashes de claves. |
| Vector | Phishing creíble que suplanta a la tienda. Si hay acceso al buzón, robo de OTP o de enlaces de restablecimiento, y con ello toma de cuentas de clientes. | Conexión directa desde Internet al host compartido, sin pasar por la aplicación. |
| Alcance de un abuso | Reputación de la marca y cuentas de clientes concretas. | Toda la base de clientes, la integridad de pedidos y facturación y la disponibilidad del servicio. |
| Criticidad | Alta | Crítica (mayor que la SMTP) |

- `[Seguro]` Con `db_owner` confirmado, la BD es el secreto más crítico: quien tenga la cadena puede, además de leer datos, borrar tablas o cambiar procedimientos almacenados.
- `[Probable]` El token de purga de caché tiene una criticidad menor: permite forzar que se invalide la caché (carga y posible degradación del servicio), pero no da acceso a los datos.

## Decisiones del dueño (2026-10-27)

| ID | Pregunta original | Decisión | Efecto en la spec |
|---|---|---|---|
| D-01 | P-01: qué permite site4now para la configuración | No hay gestor de variables de entorno. El panel de IIS solo cambia la versión de .NET, el pipeline, el reinicio del pool y el documento por defecto. El Database Manager crea BD y usuarios, pero no pasa las cadenas a la app. Sí hay acceso por File Manager y FTP a la raíz de la cuenta, fuera de `wwwroot`. | HU-09: los secretos van en un archivo de configuración fuera del repo. Preferentemente fuera de `wwwroot`, si .NET puede leerlo desde ahí. Si no puede, dentro de `wwwroot` sin versionar y sin que se sirva por URL. El mecanismo concreto lo decide el ADR. |
| D-02 | P-02: tipo de cuenta Gmail | Personal, con verificación en dos pasos activada. | Se puede usar una contraseña de aplicación (HU-01). |
| D-03 | P-03: permisos del usuario de BD | El usuario actual tiene `db_owner`. Se puede crear otro usuario. Roles fijos disponibles: `db_accessadmin`, `db_securityadmin`, `db_ddladmin`, `db_backupoperator`, `db_datareader` y `db_datawriter`. | HU-03: ver D-16 y las restricciones para el architect. |
| D-04 | P-04: batería de humo | Cubre lectura, escritura y ejecución de procedimientos almacenados, más los envíos de correo. | Se concreta en HU-03 y HU-09. |
| D-05 | P-05: purgar la historia de git | **No se purga.** | HU-11 pasa a Won't. |
| D-06 | P-06: `deploy/_staging` | La carpeta la creó el dueño para desplegar desde VS. No se borra salvo que suponga un riesgo. | HU-12 (concretada en D-17). |
| D-07 | P-07: revisar si hubo uso indebido | No se hará. | Fuera de alcance. |
| D-08 | P-08: token de purga de caché | **Se incluye** (`TiendaCacheNotificador.cs:32`, `Web.config`, `Web.Staging.config`). | HU-14 (Must). |
| D-09 | P-09: plazo y rotación | El dueño quería mantener las mismas contraseñas si la externalización era segura. **Sustituida por D-12.** | — |
| D-10 | P-10: credenciales por entorno | Desarrollo y producción usan usuarios y contraseñas distintos. | HU-08 usa las credenciales de desarrollo; rotar una no afecta a la otra. |
| D-11 | P-11: dónde se ejecuta el control de secretos | Control **local** que impida el push a GitHub si hay secretos (hook pre-push y/o pre-commit). | HU-10 (concretada en D-13). |
| D-12 | Q-01: rotación | El dueño **rotará a mano todas** las credenciales: la contraseña de aplicación de Gmail, la contraseña de BD de producción, la de BD de desarrollo y el token de purga (backend y frontend). Lo hará **después de probar** la implementación. | HU-01 y HU-02 quedan confirmadas, con un paso posterior a QA. La rotación de la BD de desarrollo entra en HU-02 y la del token en HU-14. Nuevo "Criterio de cierre": la feature no se cierra hasta que el dueño confirme la rotación, pero eso no bloquea QA. |
| D-13 | Q-02: control obligatorio al clonar o hacer pull | `[Seguro]` (respuesta técnica del orquestador) Git no deja, por seguridad, que un repositorio instale hooks solo al clonar o hacer pull. Se acepta la alternativa más cercana: los hooks se versionan en el repo y **se activan solos la primera vez que alguien compila** tras clonar o hacer pull. Hay además un script de instalación manual de respaldo. Se pueden seguir saltando con `--no-verify`. | HU-10 añade un criterio: tras clonar y compilar una vez, un push con un secreto se rechaza sin pasos manuales. El control en el servidor de GitHub (push protection, que en repos privados de organización exige la licencia de pago Secret Protection) queda como opción futura, fuera de alcance. |
| D-14 | Q-03: token de purga del frontend | El dueño también rota a mano el token del frontend. La implementación **no modifica el frontend**. | HU-13: la guía lista exactamente cada archivo y clave (backend y frontend, local y producción) donde el dueño pone cada secreto nuevo, solo con nombres. Al terminar se avisa al dueño con esa lista. |
| D-15 | Q-04: qué credenciales están versionadas | Da igual: se rotan todas (D-12). | — |
| D-16 | Q-05: permisos para otorgar `EXECUTE` | El dueño puede ejecutar `GRANT EXECUTE` en su BD de site4now, porque su usuario es `db_owner`. | HU-03 deja de depender de ese punto. El ADR entrega el script T-SQL (crear el usuario, asignar roles y `GRANT EXECUTE`) y lo **ejecuta el dueño**. El agente solo hace `SELECT`. La contraseña nunca va en el script. HU-03 sigue dependiendo del inventario de DDL en tiempo de ejecución. |
| D-17 | Q-06: niveles anidados de `_staging` | **No se borra nada.** El architect identifica la causa de la recursión y propone cómo evitarla sin borrar. Borrar los niveles que ya existen es una acción opcional que el dueño decidirá aparte, con la evaluación de riesgo documentada. | HU-12 ajustada. |
| D-18 | Q-07: plazo de rotación | El dueño rota los 4 secretos cuando el equipo termine (QA y revisión), sin plazo fijo. Hasta entonces los valores actuales siguen siendo válidos. | Criterio de cierre (sección 5). |
| D-19 | Q-08: permisos de BD | Antes de fijar roles se analizan las operaciones reales de cada aplicación del backend (Tienda, que atiende al frontend; Admin; CapaClienteTienda). El frontend no conecta a la BD. El architect evalúa un usuario de BD por aplicación con mínimo privilegio y entrega un script T-SQL por usuario que ejecuta el dueño. | HU-03 y ADR. |

### Restricciones para el architect (HU-03)

- `[Seguro]` `db_datareader` + `db_datawriter` no dan `EXECUTE` sobre los procedimientos almacenados, y la app depende de unas 505 llamadas a procedimientos. El ADR incluye el script T-SQL para que lo ejecute el dueño (D-16). La contraseña la escribe el dueño en el momento de ejecutarlo y no aparece en el script, el ADR, el repositorio ni el vault.
- `[Seguro]` Hay `CREATE TABLE` / `DROP TABLE` en tiempo de ejecución. Hay que inventariar si afectan solo a tablas temporales (`#tabla`) o también a tablas permanentes. `[Probable]` Las tablas temporales no necesitan `db_ddladmin`; las permanentes sí, y entonces el privilegio mínimo es mayor.
- `[Especulando]` Algún procedimiento podría usar SQL dinámico sobre objetos a los que el usuario no tiene permiso directo. El inventario debe comprobarlo.
- El usuario nuevo no debe tener `db_owner`. Si el inventario muestra que necesita `db_ddladmin` o `db_securityadmin`, el ADR lo justifica y el dueño lo aprueba.

## 1. Objetivo

Que ninguna credencial ni token del backend esté en el código fuente ni en archivos versionados, que un control local impida subir a GitHub cualquier secreto nuevo y que, después de QA, el dueño rote todas las credenciales expuestas siguiendo una lista exacta de dónde va cada una. Se benefician los clientes de la tienda (sus datos y sus cuentas), el dueño (reputación y cumplimiento) y el equipo (una sola fuente de configuración SMTP).

## 2. Historias de usuario

| ID | Historia | Prioridad |
|---|---|---|
| HU-01 | Como dueño, quiero sustituir la contraseña de aplicación de Gmail por otra nueva y revocar la expuesta después de probar la implementación, para que la clave filtrada deje de servir. | Must (lo ejecuta el dueño después de QA) |
| HU-02 | Como dueño, quiero cambiar las contraseñas de BD de producción y de desarrollo (o deshabilitar el usuario `db_owner` de la app si HU-03 lo sustituye) después de probar la implementación, para que las cadenas filtradas dejen de dar acceso. | Must (lo ejecuta el dueño después de QA) |
| HU-03 | Como dueño, quiero que la aplicación use un usuario de BD sin `db_owner`, con solo los permisos que necesita, creado por mí con un script que me entrega el ADR, para que una filtración futura tenga menos impacto. | Should (depende del inventario de DDL) |
| HU-04 | Como desarrollador, quiero que el backend lea la cuenta y la clave SMTP de una configuración externa al repositorio, sin valores por defecto en el código, para que la clave no esté en el fuente. | Must |
| HU-05 | Como desarrollador, quiero una sola fuente de configuración SMTP para todos los envíos (tienda, admin y capa de negocio), para cambiar la credencial en un único sitio. | Must |
| HU-06 | Como desarrollador, quiero que la cadena de conexión no esté en ningún `Web.config`, `Settings.*` ni `.pubxml` versionado, y que el código la lea de una configuración externa al repositorio, para que la BD no quede expuesta desde el repo. | Must |
| HU-07 | Como operador, quiero que la aplicación registre un error claro cuando falte un secreto, sin mostrar su valor, para diagnosticar una mala configuración sin filtrar nada. | Must |
| HU-08 | Como desarrollador, quiero ejecutar el backend en local con las credenciales de desarrollo sin tocar archivos versionados, para trabajar sin riesgo de commitear un secreto. | Must |
| HU-09 | Como dueño, quiero que producción (IIS en site4now) lea los secretos de un archivo de configuración fuera del repositorio, que yo subo por File Manager o FTP, para que el cambio no corte el servicio y el archivo no se pueda descargar. | Must |
| HU-10 | Como dueño, quiero que, en cualquier clon, un control se active solo al compilar e impida hacer push a GitHub si el cambio contiene un secreto, para que no vuelva a subirse ninguno sin depender de que cada persona lo instale. | Must |
| HU-11 | Como dueño, quiero purgar la historia de git. | Won't (D-05) |
| HU-12 | Como dueño, quiero saber qué riesgo supone `CapaPresentacionAdmin/deploy/_staging`, que se evite la recursión anidada sin borrar nada y que esa carpeta no se publique en el sitio, para seguir desplegando desde VS sin exponer más copias del secreto. | Should |
| HU-13 | Como dueño, quiero una guía en el vault con la lista exacta de archivos y claves (backend y frontend, local y producción) donde poner cada secreto nuevo, solo con nombres, para rotar todo sin olvidar ningún sitio. | Must (es necesaria para HU-01, HU-02 y HU-14) |
| HU-14 | Como desarrollador, quiero que el token de purga de caché se lea de la misma configuración externa, sin valor por defecto en `TiendaCacheNotificador.cs` ni valor en `Web.config` / `Web.Staging.config`, y que el dueño lo rote en el backend y el frontend después de QA, para que el token no esté en el repositorio y el filtrado deje de servir. | Must |

## 3. Criterios de aceptación

### HU-01: rotar la credencial SMTP (Must, después de QA)
```gherkin
Escenario: la clave expuesta queda revocada
  Dado que QA aprobó la implementación
  Y el dueño revocó la contraseña de aplicación expuesta y creó otra siguiendo la guía de HU-13
  Cuando se intenta autenticar por SMTP con la clave que estaba en el repositorio
  Entonces Gmail rechaza la autenticación

Escenario: el envío sigue funcionando con la credencial nueva
  Dado que la credencial nueva está cargada en la configuración externa de producción
  Cuando se solicita un OTP de login, un correo de registro y un restablecimiento de clave
  Entonces llegan los 3 correos al buzón de prueba en 5 minutos como máximo

Escenario: QA no depende de la rotación
  Dado que el dueño todavía no ha rotado ninguna credencial
  Cuando QA valida HU-03 a HU-10, HU-12, HU-13 y HU-14
  Entonces puede aprobarlas con las credenciales actuales cargadas en la configuración externa
```

### HU-02: rotar las credenciales de BD de producción y desarrollo (Must, después de QA)
```gherkin
Escenario: las credenciales expuestas dejan de dar acceso
  Dado que QA aprobó la implementación
  Y el dueño cambió las contraseñas de BD de producción y de desarrollo, o deshabilitó el usuario expuesto
  Cuando alguien se conecta a cada BD con la cadena que estaba en el repositorio
  Entonces el servidor rechaza el inicio de sesión en las 2 BD

Escenario: la aplicación funciona tras la rotación
  Dado que las credenciales vigentes están cargadas en la configuración externa de cada entorno
  Cuando se ejecuta la batería de humo de HU-09 en producción y el arranque de HU-08 en local
  Entonces el 100 % de los casos pasa sin error de conexión ni de autenticación
```

### HU-03: usuario de BD sin db_owner (Should, depende del inventario de DDL)
```gherkin
Escenario: inventario de permisos previo
  Dado el código de CapaDatos
  Cuando se inventarían las sentencias DDL que se ejecutan en tiempo de ejecución
  Entonces cada una queda clasificada como tabla temporal o tabla permanente, con su archivo y su línea
  Y el ADR indica los roles y permisos mínimos resultantes

Escenario: el script lo ejecuta el dueño y no contiene la contraseña
  Dado el script T-SQL que entrega el ADR (crear el usuario, asignar roles y GRANT EXECUTE)
  Cuando se revisa su contenido
  Entonces no contiene ninguna contraseña, sino un marcador que el dueño sustituye al ejecutarlo
  Y lo ejecuta el dueño, no el agente

Escenario: el usuario nuevo no es propietario
  Dado que la aplicación se conecta con el usuario dedicado
  Cuando se consultan sus roles en la BD
  Entonces no tiene db_owner
  Y solo tiene los roles y permisos aprobados en el ADR, incluido EXECUTE sobre los procedimientos

Escenario: el usuario nuevo no puede alterar el esquema permanente
  Dado que el inventario confirma que el DDL en tiempo de ejecución es solo sobre tablas temporales
  Cuando el usuario dedicado intenta crear, modificar o borrar una tabla permanente o un procedimiento almacenado
  Entonces el servidor rechaza la operación por falta de permisos

Escenario: batería de humo con permisos limitados
  Dado que la aplicación usa el usuario dedicado
  Cuando se ejecuta la batería de humo de HU-09
  Entonces el 100 % de los casos pasa sin errores de permisos
```

### HU-04: SMTP desde configuración externa (Must)
```gherkin
Escenario: no queda ninguna clave SMTP en el código
  Dado el código de la rama que se entrega
  Cuando se buscan constantes o literales de credencial SMTP en los 4 archivos citados en el diagnóstico
  Entonces hay 0 coincidencias, incluidas la constante DefaultOtpFromPassword y las fromPassword

Escenario: no hay valor por defecto si falta la configuración
  Dado que la configuración externa no define la clave SMTP
  Cuando el backend intenta enviar un correo
  Entonces no se envía ningún correo con una credencial de respaldo
  Y se aplica el comportamiento de HU-07
```

### HU-05: una sola fuente SMTP (Must)
```gherkin
Escenario: todos los envíos usan la misma configuración
  Dado que se cambia la clave SMTP solo en la configuración externa
  Cuando se envían el OTP (AccesoController), los correos de ClienteController, el correo del admin (Enviar_CorreoController) y el de CN_Recursos
  Entonces los 4 envíos usan la credencial nueva sin cambiar el código

Escenario: no hay lecturas paralelas
  Dado el código de la rama que se entrega
  Cuando se cuentan los puntos del código que obtienen la cuenta o la clave SMTP
  Entonces solo hay 1 (antes eran 4)
```

### HU-06: cadena de conexión fuera del repositorio (Must)
```gherkin
Escenario: no hay credenciales de BD en archivos versionados
  Dado el árbol de archivos versionados de la rama que se entrega
  Cuando se revisan los Web.config de CapaPresentacionTienda, CapaPresentacionAdmin y CapaClienteTienda, Settings.settings, Settings.Designer.cs y los .pubxml
  Entonces ninguno contiene un usuario ni una contraseña de BD

Escenario: la DLL no lleva la cadena compilada
  Dado el binario compilado de CapaClienteTienda
  Cuando se buscan en él las credenciales de BD actuales
  Entonces no aparece ninguna
```

### HU-07: fallo claro sin exponer el valor (Must)
```gherkin
Escenario: falta un secreto
  Dado que la configuración externa no define la clave SMTP, la cadena de conexión o el token de purga de caché
  Cuando el backend lo necesita
  Entonces el log registra un error con el nombre de la clave que falta
  Y el log no incluye ningún valor de credencial, ni completo ni parcial
  Y el cliente recibe un mensaje genérico, sin detalles de configuración

Escenario: falla la autenticación
  Dado que la credencial configurada no es válida
  Cuando falla un envío SMTP o una conexión a BD
  Entonces el log registra el tipo de fallo sin el valor de la credencial ni la cadena completa
```

### HU-08: ejecución en local (Must)
```gherkin
Escenario: un desarrollador configura su entorno
  Dado un clon limpio del repositorio y la guía de HU-13
  Cuando el desarrollador carga las credenciales de desarrollo en su configuración externa local
  Entonces el backend arranca, conecta a la BD de desarrollo y envía un OTP de prueba
  Y git status no muestra ningún archivo versionado modificado con secretos

Escenario: el archivo local de secretos no se puede commitear por descuido
  Dado que el desarrollador tiene su configuración local con valores
  Cuando ejecuta git add sobre todo el repositorio
  Entonces ese archivo no entra en el área de preparación
```

### HU-09: funcionamiento en producción (Must)
```gherkin
Escenario: el archivo de secretos vive fuera del repositorio
  Dado que el dueño subió el archivo de configuración de producción por File Manager o FTP
  Cuando se revisa su ubicación
  Entonces está fuera de wwwroot
  O, si el ADR justifica que .NET no puede leerlo desde ahí, está dentro de wwwroot, no está versionado y su extensión la bloquea IIS

Escenario: el archivo no se puede descargar
  Dado el archivo de configuración de producción en su ubicación final
  Cuando se pide su ruta por HTTP y por HTTPS desde Internet
  Entonces la respuesta es 403 o 404 y no devuelve ningún contenido del archivo

Escenario: despliegue con configuración externa
  Dado que el archivo de configuración de producción está cargado
  Cuando se despliega la versión nueva
  Entonces en los primeros 15 minutos tras el despliegue pasa el 100 % de la batería de humo
  Y la batería cubre: lectura de catálogo, escritura (pedido de prueba), ejecución de procedimientos almacenados (login de cliente) y los envíos de correo (OTP, registro, restablecimiento de clave, correo del admin y envío de CN_Recursos)

Escenario: un despliegue no pisa los secretos
  Dado que producción ya tiene su archivo de configuración
  Cuando se publica una versión nueva desde Visual Studio con el perfil de publicación
  Entonces el archivo de configuración de producción no cambia ni se borra
```

### HU-10: control local que se activa solo al compilar (Must)
```gherkin
Escenario: activación automática tras clonar
  Dado un clon nuevo del repositorio, sin ningún paso de instalación manual
  Cuando el desarrollador compila la solución una vez
  Y después intenta hacer push de un commit que añade una contraseña, una cadena de conexión con credenciales, una clave SMTP o un token literal
  Entonces el push se rechaza antes de enviar nada a GitHub
  Y el mensaje indica el archivo y la línea sin mostrar el valor completo

Escenario: activación automática tras hacer pull
  Dado un clon existente en el que el control todavía no está activo
  Cuando el desarrollador hace pull de la rama que contiene esta feature y compila una vez
  Entonces el control queda activo y se cumple el escenario anterior

Escenario: la compilación no repite la configuración
  Dado un clon en el que el control ya está activo
  Cuando se compila otra vez
  Entonces la configuración del control no cambia y la compilación no falla por ese motivo

Escenario: script de instalación manual de respaldo
  Dado un clon en el que no se ha compilado
  Cuando el desarrollador ejecuta el script de instalación que se documenta en la guía de HU-13
  Entonces el control queda activo y un push con un secreto se rechaza

Escenario: push limpio
  Dado un cambio sin secretos
  Cuando el desarrollador ejecuta git push
  Entonces el control lo deja pasar
  Y no añade más de 30 segundos al push

Escenario: estado inicial limpio
  Dado el código de la rama que se entrega
  Cuando se ejecuta el control sobre todo el árbol de trabajo
  Entonces encuentra 0 secretos, y cualquier excepción queda justificada y documentada

Escenario: límite conocido documentado
  Dado la guía de HU-13
  Cuando se consulta la sección del control
  Entonces indica que el control se puede saltar con --no-verify y que no existe un control en el servidor de GitHub
```

### HU-11: purgar la historia de git (Won't)
Sin criterios. Decisión D-05: la historia no se reescribe.

### HU-12: deploy/_staging (Should)
```gherkin
Escenario: evaluación de riesgo registrada
  Dado el contenido actual de CapaPresentacionAdmin/deploy/_staging
  Cuando se evalúa su riesgo
  Entonces queda documentado en el ADR si contiene secretos, cuántos niveles anidados hay, si git lo ignora, si se incluye en algún paquete de publicación y cuál es la causa de la recursión
  Y no se borra ningún archivo ni nivel anidado

Escenario: no se crean más niveles anidados
  Dado que se aplicó la corrección que propone el ADR
  Cuando el dueño publica 2 veces seguidas desde Visual Studio
  Entonces el número de niveles anidados dentro de _staging no aumenta

Escenario: la carpeta no se publica en el sitio
  Dado el sitio de producción tras una publicación
  Cuando se pide por HTTP y por HTTPS la ruta de _staging o de cualquier archivo suyo
  Entonces la respuesta es 404 o 403
  Y el paquete o la carpeta publicada no contiene _staging
```

### HU-13: guía de configuración y lista de rotación (Must)
```gherkin
Escenario: lista exacta por secreto
  Dado la guía en el vault
  Cuando el dueño consulta dónde poner cada secreto nuevo
  Entonces para cada uno (contraseña de aplicación de Gmail, credencial de BD de producción, credencial de BD de desarrollo y token de purga) encuentra la ruta exacta del archivo y el nombre exacto de la clave
  Y la lista separa backend y frontend, y local y producción
  Y el token de purga figura tanto en el backend como en el frontend

Escenario: la guía no contiene valores
  Dado la guía en el vault
  Cuando se revisa su contenido
  Entonces no contiene ningún valor de secreto, ni completo ni parcial

Escenario: aviso al dueño
  Dado que la implementación está terminada
  Cuando el orquestador informa al dueño
  Entonces le entrega la lista de archivos y claves de la guía (solo nombres)

Escenario: la guía cubre la configuración inicial
  Dado un desarrollador nuevo con un clon limpio
  Cuando sigue la guía
  Entonces configura su entorno local (HU-08) y, si hace falta, activa el control a mano (HU-10)
```

### HU-14: token de purga de caché (Must)
```gherkin
Escenario: el token no está en el repositorio
  Dado el código y los archivos versionados de la rama que se entrega
  Cuando se revisan TiendaCacheNotificador.cs, Web.config y Web.Staging.config
  Entonces no contienen ningún valor del token ni un valor por defecto

Escenario: la purga sigue funcionando
  Dado que el token está cargado en la configuración externa
  Cuando el admin guarda un cambio que dispara la purga de caché
  Entonces la purga se completa igual que antes del cambio

Escenario: falta el token
  Dado que la configuración externa no define el token
  Cuando el backend intenta notificar la purga
  Entonces no se envía la notificación con un token de respaldo
  Y se aplica el comportamiento de HU-07

Escenario: rotación coordinada después de QA
  Dado que QA aprobó la implementación
  Y el dueño cargó el token nuevo en el backend y en el frontend siguiendo la guía de HU-13
  Cuando el admin guarda un cambio que dispara la purga
  Entonces la purga se completa
  Y una petición de purga con el token anterior se rechaza
```

## 4. Prioridad MoSCoW (resumen)

- **Must**: HU-01, HU-02 (las ejecuta el dueño después de QA), HU-04, HU-05, HU-06, HU-07, HU-08, HU-09, HU-10, HU-13, HU-14.
- **Should**: HU-03 (depende del inventario de DDL), HU-12.
- **Won't**: HU-11 (D-05).

Orden recomendado, `[Probable]`:
1. Implementación: el código lee de la configuración externa (HU-04 a HU-08 y HU-14). El control local se activa solo al compilar (HU-10) antes del primer push de la rama.
2. Guía y lista de rotación en el vault (HU-13).
3. El dueño sube el archivo de configuración de producción, con las credenciales actuales, y se despliega (HU-09 y HU-12).
4. Si el inventario lo permite, el dueño ejecuta el script del ADR para crear el usuario limitado y se cambia en la configuración (HU-03).
5. QA valida con las credenciales actuales.
6. **Después de QA**, el dueño rota a mano todas las credenciales siguiendo la lista de HU-13 (HU-01, HU-02 y la rotación de HU-14) y repite la batería de humo.
7. El dueño confirma la rotación. Solo entonces se cierra la feature.

## 5. Criterio de cierre de la feature

```gherkin
Escenario: cierre condicionado a la rotación
  Dado que QA dio APROBADO y el code-reviewer no tiene hallazgos bloqueantes
  Cuando el dueño confirma que rotó los 4 secretos (Gmail, BD de producción, BD de desarrollo y token de purga en backend y frontend)
  Y que la batería de humo pasó con los valores nuevos
  Entonces la feature se marca como cerrada
  Y la confirmación queda registrada con fecha en la nota de QA de la feature (solo que se hizo, sin valores)

Escenario: la rotación no bloquea QA
  Dado que el dueño aún no ha rotado los secretos
  Cuando QA valida la implementación
  Entonces QA puede dar APROBADO
  Y la feature queda en estado "pendiente de rotación por el dueño", no cerrada
```

## 6. Fuera de alcance

- Purgar o reescribir la historia de git (D-05).
- Revisar si las credenciales ya se usaron de forma indebida (D-07).
- Borrar `CapaPresentacionAdmin/deploy/_staging` o sus niveles anidados (D-17). Es una acción opcional que el dueño decidirá aparte.
- Modificar el código o la configuración del frontend (D-14). El dueño rota a mano el token del frontend siguiendo la guía de HU-13.
- Un control en el servidor de GitHub (push protection). En repos privados de organización exige la licencia de pago Secret Protection. Queda como opción futura (D-13).
- Migrar el backend a .NET Core o .NET moderno.
- Cambiar de proveedor de correo (por ejemplo, un servicio transaccional con clave de API revocable y dominio propio). Queda como opción futura.
- Secretos del repo `DataBaseMs`.
- Rediseñar el flujo de activación con clave en la URL (Issue 2 de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/Seguridad/github-issues-2026-02-18-auth-security]]).
- Los demás hallazgos de seguridad de Pendientes (cookie `CLIENTE_ID` sin firmar, `AccesoController.Restablecer` sin autenticación, `OTP_REQUIRED` decidido por el request). Tienen su propio `/fix`.
- Cifrar en BD los datos personales de los clientes.

## 7. Métrica de éxito

| Métrica | Valor actual | Objetivo |
|---|---|---|
| Puntos del código con credenciales SMTP literales o por defecto | 4 | 0 |
| Puntos del código que leen la configuración SMTP | 4 | 1 |
| Archivos versionados con credenciales de BD | 6 (3 `Web.config`, `Settings.settings`, `Settings.Designer.cs`, `.pubxml`) | 0 |
| Archivos versionados o código con el token de purga | 3 (`TiendaCacheNotificador.cs`, `Web.config`, `Web.Staging.config`) | 0 |
| Secretos que detecta el control en la rama que se entrega | sin medir | 0 |
| Pushes de prueba con un secreto que se rechazan tras clonar y compilar una vez, sin pasos manuales | n/a | 100 % de los casos de prueba |
| Respuesta HTTP al pedir el archivo de secretos de producción y `_staging` | sin medir | 403 o 404 en el 100 % de las pruebas |
| Batería de humo en producción (antes y después de la rotación) | n/a | 100 % de los casos sin error |
| Logs con valores de secretos tras forzar un fallo de configuración | sin medir | 0 apariciones |
| Niveles anidados nuevos en `_staging` tras 2 publicaciones seguidas | sin medir (crece) | 0 |
| Secretos de la guía de HU-13 con archivo y clave exactos por entorno | n/a | 4 de 4 (token en backend y frontend) |
| Secretos expuestos que siguen siendo válidos tras la confirmación del dueño | 4 (Gmail, BD de producción, BD de desarrollo y token) | 0 |
| Usuario de BD de la aplicación con `db_owner` | sí | no (si el inventario de HU-03 lo permite) |

## 8. Preguntas abiertas

No hay preguntas bloqueantes. Quedan dos que no bloquean:

- ~~Q-07~~ resuelta en D-18. Texto original: ¿hay un plazo máximo entre el APROBADO de QA y la rotación del dueño? Mientras no se rote, los valores actuales siguen siendo válidos y legibles en la historia de git.
- ~~Q-08~~ resuelta en D-19. Texto original: si el inventario de DDL de HU-03 muestra cambios sobre tablas permanentes, ¿acepta el dueño dar `db_ddladmin` al usuario de la app o prefiere dejar HU-03 para otra iteración? Se responderá al aprobar el ADR.

Spec lista para aprobación del dueño.

Proyecto: [[KOC]]
