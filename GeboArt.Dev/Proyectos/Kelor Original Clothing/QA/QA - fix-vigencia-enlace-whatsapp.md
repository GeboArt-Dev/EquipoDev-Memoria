---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# QA fix: vigencia del enlace de WhatsApp por configuración

Fecha: 2026-11-03. **Veredicto: APROBADO**, con dos hallazgos Bajos y una decisión de negocio pendiente del dueño (sección "Impacto operativo").

Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - vigencia-enlace-whatsapp|Fix - vigencia-enlace-whatsapp]]. Proyecto: [[KOC]].

Código: worktree `worktrees/backend-pedidos`, rama `feature/pedidos-acceso-por-cuenta` (PR #236), sin commit. No se modificó producción ni se hizo commit, push o cambio de rama. BD de desarrollo solo con SELECT.

## Cifras

| Comando | Resultado |
|---|---|
| `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 0 falladas, **773 aprobadas, 11 omitidas**, total 784, 55 s (coincide con el dev) |
| `escanear-secretos.ps1 -Modo arbol` | 0 hallazgos |

## Verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| La clave leída es `CART_LIFETIME_DAYS` | `LaClaveLeida_EsLaVigenciaDelCarritoDelAdmin` | OK |
| 7 días: válido a los 6 y 7, caduca a los 8 | `ConSieteDiasConfigurados_...` | OK |
| Sin valor o inválido: 2 días | `SinValorOValorInvalido_UsaElDefectoDelCarrito_DosDias` | OK |
| Rango 1-30 y `EnlaceVigente` nunca supera 30 | `ElRangoCoincideConElDelAdmin_1A30`, `EnlaceVigente_NuncaSuperaElMaximo_...` | OK |
| La incidencia no repite el valor | `SinValorOInvalido_ExplicaLaIncidencia_SinDatosPersonales` | OK |
| El controlador no usa la clave antigua | `ElControlador_NoLeeLaClaveAntigua` | OK |

Limitación de los tests: la cadena "BD -> controlador" (`LeerVigenciaEnlaceDias`) no se ejecuta en pruebas, porque lee `CN_Configuracion` directamente; solo se ejercita la política y se comprueba el texto del controlador. La lectura real y el aviso del log solo se validan en staging.

## Puntos pedidos

1. **Misma fuente, rango y defecto.** Coincide con `ClienteController.ReadCartLifetimeDays` (`ClienteController.cs:3733-3751`): BD (`TIENDA_PARAMETRO_OBTENER_WEB`, `APP_TIENDA_PARAMETRO WHERE CLAVE AND ACTIVO=1`) y luego `appSettings`, defecto 2, `NumberStyles.Integer`, ajuste a 1-30. `CarritoController.ReadEcommerceSetting` (697-715) hace BD y luego `appSettings` igual que el de `ClienteController` (3495-3513). Un cambio de comportamiento notable: `"-5"` pasaba antes a 30 (con `NumberStyles.None` caía al defecto) y ahora pasa a 1, igual que el admin. Valor en la BD de desarrollo: `CART_LIFETIME_DAYS = 2`, activo; `WHATSAPP_ENLACE_VIGENCIA_DIAS` no existe. Frontend (`cart-store.ts:23-25`, `public-config.ts:131`): 1-30, defecto 2. **Divergencia menor (B-1)**: el Next normaliza con `Number(value)` (acepta `"1.5"` como 1, y un valor vacío daría 1) y el backend usa `int.TryParse` (`"1.5"` da el defecto 2). Solo afecta a valores mal escritos en BD, que el admin no puede guardar (campo numérico con rango); sin impacto real.
2. **Clave antigua.** `grep` en todo el worktree (excluyendo `packages`, `bin`, `obj`, `.git`): una sola aparición, `WhatsappVigenciaConfiguradaTests.cs:84`, que es la aserción que comprueba que ya no está. README, plantilla `config/secretos-tienda.example.config` y test de plantilla ya no la mencionan.
3. **Rendimiento (B-2, Bajo).** Igual que antes: `VigenciaDias()` se evalúa una vez por llamada a ESTADO o REEMPLAZAR que encuentra un contacto (`WhatsappEnlaceConsulta.cs:166`) y hace un `SELECT TOP 1` con conexión nueva (del pool) a `APP_TIENDA_PARAMETRO`, sin caché. La tabla es minúscula, así que el coste es bajo y no hay regresión; el límite de intentos solo frena los fallos, no las consultas válidas. Conviene una caché en memoria de 30-60 s para este valor (y para `ReadCartLifetimeDays`, que se lee igual por registro y correo) si el tráfico crece; no es necesaria para aprobar. Además `TIENDA_PARAMETRO_OBTENER_WEB` traga los errores de BD: una caída de BD devuelve vacío y el enlace pasa al defecto de 2 días (falla hacia lo más restrictivo, con aviso "sin valor").
4. **Aviso del log.** `CarritoController.cs:387-389`: `Trace.TraceWarning("[EnlaceWhatsapp] CART_LIFETIME_DAYS: <incidencia>; el enlace vale N dia(s).")`. La incidencia es un texto fijo ("sin valor", "valor no numerico", "valor fuera de rango 1-30"); no incluye el valor recibido ni teléfono, código de carrito, token o IP. `N` es el valor efectivo ya ajustado (2 o 1 o 30), no el recibido. Se registra una vez por tipo de incidencia (campo estático; carrera benigna) y se reinicia cuando el valor vuelve a ser válido, así que una configuración que alterna válido/inválido repetiría el aviso. Va al sistema de trazas (`Trace`), no al `RegistroAcceso` de 30 días; confirmar en staging que hay un listener configurado, si no el aviso se pierde.
5. **Ajustes de tests existentes.** No debilitan seguridad: el tope baja de 90 a 30 y el defecto de 30 a 2 (más estricto); `"-5"` pasa de defecto a 1 (más corto, coherente con el admin); `EnlaceVigente(..., 500)` pasa de 90 a 30 días de antigüedad; la aserción de "falla cerrado" para fecha vacía, el límite exclusivo de 30 días + 1 s, el contacto inactivo y el token siguen intactos. La prueba de plantilla solo quita la clave eliminada. No se tocó ninguna aserción de token, sesión ni límite de intentos.
6. **Suite y escáner.** Ver cifras.

## Hallazgos

### Bloqueantes
Ninguno.

### Medios
Ninguno.

### Bajos
- **B-1:** divergencia de normalización con el Next para valores no enteros (ver punto 1); sin impacto práctico.
- **B-2:** sin caché de la vigencia (ver punto 3); sugerida, no obligatoria.
- **B-3:** el aviso va a `Trace`; confirmar listener y que alternar válido/inválido repite el aviso.

## Impacto operativo (decisión del dueño, ya señalada en el fix)

En la BD de desarrollo: 264 contactos activos, **261 con más de 2 días** y 243 con más de 30. Con el valor actual (2), 261 de 264 enlaces existentes pasan a `TOKEN_INVALIDO`; antes (30 días) 243 ya estaban caducados y 21 vivos. El código lo hace como se pidió; falta que el dueño confirme que 2 días es lo deseado y revise el valor de producción antes de desplegar. Subir el valor en el admin también alarga el carrito normal del navegador (máximo 30).

## Solo validable en staging

- La lectura real del parámetro por IIS y el aviso en el listener de trazas.
- El valor de `CART_LIFETIME_DAYS` en producción (no se consultó).
- El flujo de extremo a extremo: registro por WhatsApp, enlace a los 2/3 días, `TOKEN_INVALIDO` o estado correcto.

## Límites

Sin IIS ni staging; solo SELECT en desarrollo; frontend solo leído.

# Ronda 2 (2026-11-03): R-1, texto del correo del carrito compartido

**Veredicto ronda 2: APROBADO.** Sin bloqueantes ni medios; dos observaciones Bajas.

## Cifras

| Comando | Resultado |
|---|---|
| `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 0 falladas, **776 aprobadas, 11 omitidas**, total 787, 55 s (coincide con el dev) |
| `escanear-secretos.ps1 -Modo arbol` | 0 hallazgos |

## Verificaciones

1. **Misma regla y mismo instante.** `BuildWhatsappLinkValidityText` (`ClienteController.cs:4116-4138`) toma `FECHA_REGISTRO` del mismo contacto que usa el acceso (`CLIENTE_WHATSAPP_CONTACTO_BUSCAR_POR_CARRITO_WEB`, mismo método que `CarritoController.cs:367`) y los mismos días (`ResolverVigenciaDias` de `CART_LIFETIME_DAYS`). Calcula `registro.AddDays(dias)` sobre un `DateTimeOffset`, igual que `EnlaceVigente` (`SharedCartStatusPolicy.cs:81-90`, `fechaRegistro.AddDays(dias)`), y solo después lo convierte con `TimeZoneInfo.ConvertTime` a la zona para mostrarlo. Es el mismo instante absoluto: la conversión cambia la representación, no el momento de caducidad. `FECHA_REGISTRO` es `DATETIMEOFFSET(0)` (`CD_Clientes.cs`, `SYSDATETIMEOFFSET()`), así que no hay ambigüedad UTC/local. **Zona mostrada:** la del horario de atención (parámetro de zona horaria de WhatsApp, normalmente `America/Santo_Domingo`, UTC-4 sin horario de verano; si no se resuelve, `SA Western Standard Time`, y por último `TimeZoneInfo.Local` del servidor). `EnlaceVigente` compara instantes, sin zona. No hay desfase entre lo que dice el correo y la caducidad real. Observación B-1 (Bajo): si ninguna zona configurada se encuentra, la etiqueta "(hora local)" sería la del servidor IIS; es el comportamiento ya existente de `ResolveWhatsappTimeZoneInfo`. Además, `EnlaceVigente` admite `ahora <= vencimiento` (inclusivo) y el texto dice "hasta el" ese minuto: coherente. El `DATETIMEOFFSET(0)` trunca segundos, igual en ambos sitios.
2. **Sin contacto.** Si el contacto no se halla (o la consulta falla) se cuenta desde `DateTimeOffset.UtcNow`, es decir desde el envío. Como el correo se envía después de `CLIENTE_WHATSAPP_CONTACTO_REGISTRAR_WEB` (línea 2527 frente a 2586), el contacto existe salvo que el registro falle. En ese caso residual el acceso por enlace respondería `TOKEN_INVALIDO` (sin contacto no hay vigencia), de modo que el texto prometería días que no existen (B-2, Bajo, caso límite): no promete *más días que los configurados*, pero sí una vigencia que en realidad sería nula. Aceptable: solo ocurre si el registro del contacto falló, y entonces el flujo ya devuelve un error al cliente. No se probó por test (el controlador no se ejecuta).
3. **Sin inyección de HTML.** El texto lo arma `TextoVigenciaEnlace` solo con un `int` (`ToString` con cultura invariante), un nombre de mes de un arreglo fijo, día y año numéricos y hora formateada; no entra ningún valor de usuario ni de BD textual. Además, `BuildSharedCartEmailHtml` lo pasa por `EncodeHtml(vigenciaEnlaceTexto)` (línea 4099) antes de insertarlo. `Meses[vencimientoLocal.Month - 1]` no puede salir de rango (Month 1-12).
4. **Llamadores.** `BuildSharedCartEmailHtml` solo se llama una vez en producción (`ClienteController.cs:4218`, ya con el noveno argumento) y por reflexión en `SharedCartEmailTotalsTests.cs` (ajustado); sin otros usos en el repo. La suite compila y pasa.
5. **Tests nuevos** (`WhatsappVigenciaConfiguradaTests.cs`): el texto dice días y fecha ("2 dias", "5 de noviembre de 2026", "3:45 PM"), singular para 1 día, no contiene "mas tarde" ni "sesion normal", y el controlador usa `TextoVigenciaEnlace`. Prueban la política y el texto fuente; la lectura de BD, la zona real y el envío real del correo solo se pueden validar en staging.

## Hallazgos de la ronda

- **B-1 (Bajo):** zona de reserva `TimeZoneInfo.Local` si no se resuelve la configurada (ver punto 1).
- **B-2 (Bajo, caso límite):** sin contacto, el texto promete N días desde el envío mientras el enlace sería inválido (ver punto 2).
- Solo en staging: ver un correo real (fecha y hora de vencimiento frente a `FECHA_REGISTRO` del contacto en la zona del negocio) y que el texto del checkout del Next ("La vigencia configurada del carrito es de N días") se acepte como está; no promete nada falso, pero no menciona que el enlace cuenta desde el registro.
