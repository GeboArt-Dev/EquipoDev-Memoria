---
tags: [portal-institucional-lmd, fix]
---

# Fix - correo saliente GoSMTP 401 (diagnóstico)

Proyecto: [[Portal Institucional]]
Fecha: 2026-12-15. Diagnóstico de solo lectura en producción (lmd.gob.do, PHP 8.4). Sin cambios, sin correos de prueba. No lo causó el cambio de PHP.

## Evidencia

- Tabla `wpeu_gosmtp_email_logs`: 177 registros, todos `failed`, ninguno `sent`. El log empieza el 2026-09-03 01:13 UTC; el último envío correcto no consta en el log (no hay ninguno).
- Respuesta del proveedor `outlook`: 168 con `401 InvalidAuthenticationToken: UnableToParseTokens` y 9 con `401 InvalidAuthenticationToken: ArgumentNull`.
- Fallos por día (últimos): 2026-12-15 (1), 12-07 (1), 12-05 (2), 11-23, 11-18, 11-16 (2), 11-14 (59) y 11-15 (86) por ráfaga de "Pendientes de moderación", y goteo semanal desde 09-03.
- Por asunto (desde 12-01 y totales): Pendientes de moderación 144, Weekly Report 16, ICAM - Solicitud de Servicio 7, Departamento Jurídico-Legal - Solicitud de Servicio 3, restablecer contraseña 3, otros 4 (contraseña cambiada, comentarios, cambio de datos).
- Destinatarios: todos de dominio `@lmd.gob.do` (un único buzón por formulario, enmascarado).
- Config `gosmtp_options`: mailer `outlook` (OAuth con app de Azure / Microsoft 365), `client_id` y `client_secret` presentes (36 caracteres cada uno, enmascarados), `redirect_uri` = `https://lmd.gob.do/wp-json/gosmtp-smtp/outlook_callback`, **`get_access_token` vacío** (no hay token almacenado), `backup_connection` vacío (sin mailer de respaldo), remitente forzado `...@LIGAMUNICIPAL.onmicrosoft.com`.
- La fecha de caducidad del secreto de Azure no se ve en la config; solo se ve en el portal de Azure.
- Plugins activos: gosmtp 1.2.5 y gosmtp-pro 1.2.5; WPForms 1.8.5.1.

## Causa más probable

La conexión OAuth de Outlook no tiene token válido guardado (campo de token vacío; errores `ArgumentNull` y `UnableToParseTokens`). Es la conexión sin autorizar o con tokens perdidos/revocados, no un problema de PHP. Como el log no registra ningún envío correcto desde 2026-09-03, el fallo es anterior al 5-dic (probablemente desde antes del 3-sep). Hipótesis secundarias a descartar en Azure: secreto de cliente caducado, cambio de contraseña/MFA o licencia de la cuenta remitente. Se distinguen al reconectar.

## Pasos para el dueño

1. En Azure (Entra ID) > Registros de aplicaciones > la app de GoSMTP > Certificados y secretos: ver si el secreto caducó; si caducó, crear uno nuevo y copiar el **Valor**.
2. Comprobar en Microsoft 365 que la cuenta remitente está activa, con licencia Exchange Online y envío SMTP/Graph permitido.
3. WP Admin > GoSMTP > Ajustes > Outlook: pegar el nuevo secreto si cambió, guardar y pulsar Autorizar/Conectar; iniciar sesión con la cuenta remitente y aceptar permisos. Confirmar que la URI de redirección en Azure coincide con la indicada arriba.
4. Recomendado: configurar una conexión de respaldo en GoSMTP.

## Verificación posterior

- El dueño envía un correo de prueba desde GoSMTP > Herramientas (o reenvía una entrada de WPForms).
- Revisar en GoSMTP > Logs que aparezca un registro `sent`, o por consulta: `SELECT status,COUNT(*) FROM wpeu_gosmtp_email_logs WHERE created_at>=<fecha> GROUP BY status`.
- Confirmar recepción en el buzón de destino.

## Solicitudes sin notificar

WPForms sí guarda las entradas (tabla `wpeu_wpforms_entries`). Desde el 2026-09-03 hay 10 entradas, todas con aviso fallido (el 1 a 1 con los 10 registros de origen WPForms):

| Formulario | ID | Entradas sin aviso |
|---|---|---|
| Servicio: ICAM | 7453 | 7 (2026-09-15 a 2026-11-29) |
| Servicio: Departamento Jurídico-Legal | 7508 | 3 (2026-09-03 a 2026-11-16) |

Desde el 2026-12-05: 0 entradas nuevas (la última es del 2026-11-29). El único registro fallido de WPForms del 12-05 corresponde a un aviso tardío o reintento. Otros formularios (Contacto, SIGEF, etc.) no tienen entradas en el periodo.

Recuperación: WP Admin > WPForms > Entradas > elegir formulario > Exportar todo (CSV), o abrir cada entrada y usar "Reenviar notificación" cuando el correo esté reparado. También conviene revisar los correos de restablecimiento de contraseña y comentarios fallidos, que no llegaron a los usuarios.
