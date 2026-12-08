---
tags: [smart-logic-solutions, fix]
---
# Fix - Invitaciones empresa y mensajero (diagnóstico R, sin código tocado)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Flujos (punta a punta)
- Empresa: `Js/Empresas/Empresas.js` (chk `#chkInvitarPrimerUsuario`, l.169/260-292, envía `primerUsuario` l.389) -> `EmpresasController.Empresas_Insertar_Modificar` (l.74-171) -> `Invitar_Primer_Usuario` (l.24-52) -> `CN_Usuarios_Empresa.Usuario_Empresa_Invitar` (token/SP) -> `Servicios/Correo_Invitacion.Enviar` (l.41).
- Mensajero: `Js/Delivery/Delivery.js` -> `DeliveryController.Delivery_Insertar_Modificar` (l.66-150) -> `CN_Delivery.Delivery_Invitar` (l.94) -> `Correo_Invitacion.Enviar(..., esMensajero:true)` (l.95).
- Canal único: correo SMTP (System.Net.Mail). No hay WhatsApp ni fire-and-forget (se hace await). Servicio común => causa única.

## Causa raíz
CONFIRMADO en código: `Correo_Invitacion.Enviar` (l.29-34) lee `SLS_SMTP_HOST`, `SLS_SMTP_USUARIO`, `SLS_SMTP_CLAVE` (+ PUERTO, SSL, REMITENTE, REMITENTE_NOMBRE) y, si falta alguna, retorna Resultado=false "El correo no está configurado..." sin enviar.
CONFIRMADO en repo: el esquema de secretos vigente (`_secrets/appSettings.secrets.example.config`, README l.107, Tests l.1026-1043 y `Web.config` con `appSettings file=..\_secrets\appSettings.secrets.config`) define solo `Correo` y `Clave`. Ninguna clave `SLS_SMTP_*` existe en Web.config ni en el template de secretos (solo en docs/paquete/PRODUCCION_PASOS.md). El saneamiento de secretos (318a71b / 8c2ef4f) movió SMTP a `Correo`/`Clave`, pero Correo_Invitacion siguió con `SLS_SMTP_*`: desajuste de nombres. Tampoco hay clave de host.
Verificado: el `_secrets/appSettings.secrets.config` local tiene `Correo` y `Clave`, sin `SLS_SMTP_*` (solo nombres de claves revisados).
HIPÓTESIS dependiente de entorno (no verificable aquí): en el servidor (lo gestiona el deploy; `_secrets` se excluye del Delete en MSDeploy) puede existir la misma situación; si existieran SLS_SMTP_* hay que revisar contraseña de aplicación Gmail, puerto 587/SSL, firewall, spam. Mensaje real visible: toast de advertencia (empresa: "...el correo no salió. <motivo>"; mensajero: idem + enlace manual).
Ambos flujos fallan por el mismo motivo; las cuentas se crean y el correo no sale.

## Hallazgo secundario
`EmpresasController.Invitar_Primer_Usuario` l.48 `catch (Exception)` traga la excepción sin log (anti-patrón). Historial: Correo_Invitacion solo tocado en 318a71b y 8c2ef4f; no hay cambio reciente (v2.4.x) que lo rompa.

## Parche mínimo propuesto
1. `Servicios/Correo_Invitacion.cs` l.29-31 y l.39: leer con fallback: usuario = `SLS_SMTP_USUARIO` o `Correo`; clave = `SLS_SMTP_CLAVE` o `Clave`; host por defecto `smtp.gmail.com` (según PRODUCCION_PASOS) si no está definido; remitente por defecto = usuario. Puerto 587/SSL ya tienen default.
2. `_secrets/appSettings.secrets.example.config`: documentar opcionales `SLS_SMTP_HOST/PUERTO/SSL/REMITENTE`; y actualizar `docs/paquete/PRODUCCION_PASOS.md` al esquema real.
3. `EmpresasController.cs` l.48: registrar la excepción (System.Diagnostics.Trace) y devolver ex.Message genérico.
4. Notas de versión: Notas_Version.js (Corregido, "Dónde: Empresas y Mensajeros") + Tutor.js NOVEDADES; commit `fix(invitaciones): ...` (parche).

## Tests de regresión (Tests/WhatsAppUnitTests.cs, `Test_Invitacion_*`)
- Resolución de credenciales: con solo `Correo`/`Clave` y host por defecto, `Enviar` no devuelve "no está configurado" (extraer método interno `ResolverConfig` testeable).
- Con `SLS_SMTP_*` presentes tienen prioridad sobre `Correo`/`Clave`.
- Sin ninguna credencial retorna Resultado=false con mensaje de configuración.
- Test de coherencia: toda clave que lea Correo_Invitacion existe en el template de secretos.
- `Html(...)` incluye enlace y usuario escapados (mensajero y empresa).

## Verificación de la dueña (entorno)
- En el servidor, `_secrets\appSettings.secrets.config`: confirmar `Correo` y `Clave` (contraseña de aplicación, 2FA) o añadir `SLS_SMTP_*`; definir host del proveedor.
- Probar con "Reenviar" en Empresas -> Usuario y Mensajeros tras desplegar; revisar spam. Mientras tanto el enlace de activación se puede copiar del aviso del mensajero.

## Implementación (Dev)
Nota: tras `git pull --tags` VERSION ya era 2.4.2 (release del fix de migración 012), así que las novedades van como 2.4.3 (el CI subirá el parche con el commit `fix:`). No se tocó VERSION ni AppVersion. Sin commit ni push.
- `CapaPresentacionAdmin/Servicios/Correo_Invitacion.cs`: nueva `ConfigSmtp` + `ResolverConfig(Func<string,string>)` (SLS_SMTP_* > Correo/Clave; host smtp.gmail.com, 587, SSL, remitente = usuario; placeholders PEGAR_AQUI/CONFIGURAR_ cuentan como vacío); `MensajeNoConfigurado` nombra ambas opciones; `Enviar` mantiene su firma y usa la config resuelta.
- `CapaPresentacionAdmin/Controllers/EmpresasController.cs` (~l.48-52): `catch (Exception ex)` registra con `System.Diagnostics.Trace.TraceError` (mecanismo ya usado en Global.asax.cs); respuesta al usuario igual.
- `_secrets/appSettings.secrets.example.config`: opcionales SLS_SMTP_* en comentario. `docs/paquete/PRODUCCION_PASOS.md`: esquema Correo/Clave + opcionales.
- Novedades: `Js/Notas_Version.js` (2.4.3, Corregido, Interno, "Dónde"), `Js/Tutor.js` NOVEDADES.Interno = `2026-12-v243`, `README.md` (v2.4.3, 95 pruebas).
- Tests: `Tests/WhatsAppUnitTests.cs` `Test_Invitacion_001..004` (a-d). `Tests/Notas/notas-version.test.js`: nuevo test 2.4.3 y ajustes (notaVigente("2.10.0") = 2.4.3; el test 2.4.1 ya no exige NOTAS[0]).
- Resultado: MSBuild Debug OK (0 errores); suite C# 95/95 (91 + 4); `node --test` Etiquetas+Notas+Liquidacion 106/106.
- Test (a) con código anterior: no compila (no existe ResolverConfig) y, funcionalmente, el código viejo exigía SLS_SMTP_HOST y devolvía "no está configurado" con solo Correo/Clave.

### Ajustes de revisión
- Ruta corregida a `_secrets\appSettings.secrets.config` en `Correo_Invitacion.cs:14` y `PRODUCCION_PASOS.md:35`.
- `ResolverConfig`: credenciales por par (SLS_SMTP_USUARIO+CLAVE solo si ambos; si no Correo+Clave). `Test_Invitacion_005` cubre solo-usuario, solo-clave y puerto "abc" = 587.
- Nota 2.4.3 menciona también los correos de nueva contraseña (Tutor.js sigue en v243).
- Resultado: C# 96/96, JS 106/106, build OK. README: 96 pruebas.

### Cierre del /devfix (2026-12-06)
- QA: APROBADO — ver [[QA - Invitaciones empresa y mensajero]].
- Code reviewer: APROBADO (0 bloqueantes, 0 mayores); 4 menores aplicados en "Ajustes de revisión".
- Estado: cambios sin commit en `development`, pendientes de autorización de la dueña. Commit previsto: `fix(invitaciones): ...` → CI sube a v2.4.3.
- Acción en servidor: `Correo` y `Clave` válidos (contraseña de aplicación) en `_secrets\appSettings.secrets.config`.
