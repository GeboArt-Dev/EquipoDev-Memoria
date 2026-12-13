---
tags: [smart-logic-solutions, fix]
---
# Fix - Token antiforgery en Consulta y aviso de atencion (issue #163, v2.15.4)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Problema (RCA)
Al pulsar "Marcar atencion resuelta" en Consulta > Historial de la factura aparecia "Sesion expirada". `WA_Panel.js` (resolver, gestionar orden, pausar, reanudar, coordinacion, completar datos), `WA_Listas_Ruta.js` y `WA_Config_Panel.js` envian el header `RequestVerificationToken` leido por `Global.tokenAntiforgery()` de `input[name='__RequestVerificationToken']`. Las acciones de `WhatsAppBotController` tienen `[ValidarAntiForgeryAjax]`, pero `Views/Home/Home_Administrador.cshtml` (host de esos scripts y del parcial `_Home_A_Delivery_Consulta`) no emitia `@Html.AntiForgeryToken()`: header vacio, 403, y la pantalla lo mostraba como "Sesion expirada". Ademas el aviso "El cliente pidio ayuda" enterraba lo que falta ("Falta: ubicacion.") al final de un parrafo largo.

## Cambio
- `Home_Administrador.cshtml`: `@Html.AntiForgeryToken()` una sola vez, tras el bloque de variables de permisos.
- `WA_Traza.js`: `franjaAtencion` ahora arma titulo, "Lo pidio el ...", bloque "Falta en la orden:" con chips (`faltantesAtencion`, unica regla existente: sin ubicacion; iconos Font Awesome), o "La orden tiene todos los datos" en verde; luego nota + contador, boton y texto informativo `text-muted small` al final (sin "Falta:"). Texto escapado con `esc`.
- `WhatsAppBot.css`: `.wa-falta-chip` (fondo #fef3c7, texto #78350f) y `.wa-falta-ok` (#166534).
- Novedades: `Notas_Version.js` 2.15.4 (Mejorado + Corregido, Interno), `Tutor.js` clave `2026-12-v2154`, README (registro y nº de pruebas).
- No se tocaron `VERSION` ni `Web.config` (CI).

## Tests
- C# `Test_Antiforgery_VistasConScriptsWA_EmitenToken` (toda vista con scripts WA_* que usan el token debe emitirlo; falla sin el arreglo), `Test_Antiforgery_HomeAdministrador_TokenUnico`, `Test_Traza_AvisoAtencion_FaltaArribaYTextoInformativoMuted`.
- JS `Tests/WhatsAppBot/wa-traza.test.js`: orden del aviso, chips y caso sin faltantes.
- Resultado: 2153 C# y 629 JS en verde; build Debug correcto.

## Pendiente
- Solo ubicacion tiene regla de "falta"; fecha y confirmacion no existen como dato en la cabecera de la traza.
