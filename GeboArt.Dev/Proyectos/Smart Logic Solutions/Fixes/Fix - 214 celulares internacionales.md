---
tags: [smart-logic-solutions, fix]
---
# Fix 214 - celulares internacionales (backend)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] - rama `fix/214-celulares-internacionales` (base origin/development 4dcbbbc), sin commit.

## RCA
La orden EM-D19271 con el numero de Portugal 351939213660 (existe en WhatsApp) quedo en "Datos incompletos". `TelefonoE164.Normalizar` solo aceptaba NANP (10 digitos 809/829/849 u 11 con 1) y `ValidacionOrden.CelularValido` (#177) exigia RD. La funcion SQL `fn_SLS_WA_TelefonoE164` (espejo, usada por los SP de DATOS_FALTANTES, Completar datos, Sin coordinar, etc.) tenia la misma limitacion.

## Decision: libphonenumber NO
Tabla propia compacta (`PaisesTelefono.Tabla`, 184 codigos UIT con largo nacional min/max). Motivos: el CI compila los tests con csc listando referencias; una dependencia obliga a restaurarla y referenciarla; la SQL necesita un espejo exacto (libphonenumber no corre en SQL); basta validar codigo de pais + largo plausible, no tipo de linea. Limite conocido: no distingue movil de fijo ni valida prefijos nacionales. Si se necesita, migrar a libphonenumber seria un cambio aparte.

## Reglas
- 10 digitos sin prefijo: solo RD (809/829/849), como antes. NANP: 11 digitos con 1 (area 2-9) o +1.
- Con `+` o `00`: internacional, 8 a 15 digitos, codigo de pais conocido y largo nacional dentro del rango del pais. `+8095551234` sigue siendo RD (compatibilidad).
- `Normalizar` (bot, webhook, ordenes guardadas) tambien acepta solo digitos como los entrega Meta (wa_id 351939213660), salvo que empiecen por 809/829/849 (RD con un digito de mas, no Corea/Vietnam).
- `NormalizarEntrada` (lo que escribe una persona; registro y Completar datos) exige `+` o `00` para internacionales.
- Valor guardado en la orden (`CelularValido`): RD = 10 digitos como siempre; resto = `+` + E.164 (ej. `+351939213660`). El E.164 sin `+` es lo que va a Meta y a `DestinoWhatsApp`; idempotencia y permitidos comparan E.164, que es igual para `351939213660` y `+351 939-213-660`.
- Mensajes: `El celular debe empezar por 809, 829 o 849.` (10 digitos no RD, o 11 que empiezan por 1 o RD), `El celular debe tener 10 dígitos; tiene N.` (hasta 9 sin +), `El celular solo puede tener números, espacios o guiones.` (caracteres/+ mal puesto/mas de 40), y nuevo `Formato de celular no reconocido. Para un número de otro país escríbalo con + y el código de país, por ejemplo +351 939 213 660.` (con + o 00 invalido, mas de 11 digitos sin +, o 11 digitos que no son RD/NANP).

## Archivos
- CapaNegocio/WhatsAppBot/TelefonoE164.cs (Analizar/Normalizar/NormalizarEntrada/IndicaInternacional, CelularValido, FormatoNoReconocido)
- CapaNegocio/WhatsAppBot/PaisesTelefono.cs (nuevo) y CapaNegocio.csproj
- CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs (CompletarDatos usa NormalizarEntrada)
- mssql_database/Migrations/046_celulares_internacionales.up/down.sql (CREATE OR ALTER fn_SLS_WA_TelefonoE164; 045 y 046 de otras ramas)
- Tests/Ordenes/CelularesInternacionalesTests.cs (nuevo, 56 comprobaciones, incluye paridad tabla C# vs SQL), Tests/WhatsAppUnitTests.cs, .github/workflows/backend-iis-deploy.yml (registro del archivo)

## Verificacion
MSBuild Debug sin errores; tests C# como el CI: 2712 aprobados, 0 fallidos; node Ordenes 15/15 (JS aun sin cambios); DbMigrator validate OK. La 046 no se ha ejecutado contra una BD.

## Contrato para el JS (frontend-dev)
Replicar en `Validacion_Orden.js`: `celular(entrada)` devuelve valor normalizado: RD 10 digitos; internacional `+digitos`; reglas y mensajes de arriba (misma tabla de paises: copiar `PaisesTelefono.Tabla`, formato `codigo:min:max`). `celularBot` = lenient (acepta solo digitos de internacional, excluye 809/829/849 de 11+ digitos). Backend valida siempre de nuevo; no hay endpoint nuevo.

## Frontend (frontend-dev)
- `Validacion_Orden.js`: puerto de `TelefonoE164.Analizar` (estricta para `celular()`, permisiva para `celularBot()`), `PAISES_TABLA` copia literal de `PaisesTelefono.Tabla`, `FORMATO_NO_RECONOCIDO` y codigo `NO_RECONOCIDO`. Valor devuelto: RD 10 digitos, resto `+<E164>` (el `+` viaja al servidor porque `Home_Empresas.js` envia `validacion.celular`).
- UI (decision): texto de ayuda bajo el campo ("RD: 10 dígitos. Otro país: + y código, ej. +351 939 213 660") en Entrega a domicilio, Envio nacional y Completar datos; sin selector de pais (columna estrecha, evita un segundo control a validar, sin librerias). Los inputs dejan `solo-numeros` (borraba el `+`) por `celular-orden` (Global.js: digitos, espacios, guiones, parentesis, puntos y un `+` inicial), maxlength 25. Errores en el mismo `invalid-feedback` existente.
- Historial (`WA_Traza.js`): MAX_CELULAR 25, ayuda con `aria-describedby`, `motivoCelular` para NO_RECONOCIDO.
- Version 2.20.8 (cola a development: #212 = 2.20.6, #213 = 2.20.7). Novedad Cliente+Interno y clave `2026-12-v2208` (Cliente e Interno) en Tutor.js; README actualizado.
- Pruebas: nuevo `Tests/Ordenes/celulares-internacionales.test.js` (9, incluye paridad de tabla y mensaje contra el C#) y ajustes en `validacion-orden.test.js`; JS 985/985, C# 2691/2691, build sin errores.

## Correcciones tras QA
- Limite de entrada de Completar datos: 25 caracteres (igual que el JS). Columna/SP y parametros Dapper son de 20, asi que `CompletarDatosAsync` envia al SP el valor normalizado (`ValidacionOrden.CelularParaGuardar`: RD 10 digitos, resto +E.164, max 16) y nunca el texto crudo.
- Migracion renumerada a 046 (up/down, compuertas 51430/51431 sin cambio).
- Mexico (52): largo nacional 10 a 11 en C#, JS (`PAISES_TABLA`) y SQL.
- SQL ignora tabuladores y saltos de linea (NCHAR 9, 10, 13) como C# y JS.
- README: restaurado "2631" en v2.20.3; v2.20.8 y conteos en 2712 pruebas C#.
- Verificacion: MSBuild 0 errores; C# 2712/2712; node 985/985; DbMigrator validate OK.

## Review
Sin coordinar acepta E.164 internacional (numeroDeE164), Mensajero conserva +, +valor tal cual en formatTelefono/formatoCelular, script SQL de casos 046, rama al dia con origin/development. C# 2759, JS 1000.
