---
tags: [smart-logic-solutions, fix]
tipo: fix
proyecto: "Smart Logic Solutions"
estado: aprobado (QA APROBADO, reviewer APROBADO)
fecha: 2026-12-09
version: 2.5.1 (prevista, commit fix)
rama: fix/bot-entrada-telefonos-permitidos
---

# Fix: el bot solo atiende mensajes entrantes de los teléfonos permitidos

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## Contexto
Las pruebas reales del bot solo pueden hacerse en producción (admin.slsrd.com): la app de Meta usa `development.slsrd.com` como URL de la app y la cuenta de producción (+1 849-571-0999) tiene URL propia hacia admin (ver issues #21 y #23). Para probar sin molestar a clientes reales se usa `WhatsApp_Bot_TelefonosPermitidos` con `WhatsApp_Bot_EsProduccion = true`.

## Causa raíz
La lista de teléfonos permitidos solo se aplicaba a los envíos que inicia el bot (`ProcesadorOrden`, `ProcesadorEncuesta`). `ProcesadorEntrada` no la consultaba: un cliente real con una orden activa que escribiera al número recibía respuesta del bot y sus respuestas (confirmación, ubicación, encuesta) cambiaban su orden.

## Cambio
- `CapaNegocio/WhatsAppBot/ProcesadorEntrada.cs`: recibe `OpcionesProcesadorOrden` y reutiliza `TelefonoPermitido`. Si el remitente no está permitido, el mensaje se registra en el historial (`RegistrarMensajeAsync`) y se corta antes de `MaquinaBot.Decidir`, `AplicarAsync`, `Avisar` y `ResponderAsync`. `ResultadoEntrada.NoPermitido = true`. Traza con wamid, sin teléfono ni texto.
- Remitente solo con BSUID sin teléfono resuelto: no permitido cuando la regla restringe. Con celular conocido no permitido se omite `RegistrarContactoAsync`.
- Lista vacía + producción: sin cambios. Lista vacía fuera de producción: no responde (cierre por defecto, igual que los envíos proactivos).
- `CN_WhatsAppBot.cs` (`ArranqueBot.CrearDespachador`): pasa las mismas opciones (`po`).
- Respuestas a la encuesta entrantes cubiertas por el mismo corte. `ProcesadorWebhook` y `user_changed_user_id` sin cambios (no responden ni tocan la orden).
- Sin efectos laterales del registro: no hay triggers sobre `SLS_WhatsApp_Mensajes` ni `SLS_WA_MENSAJE_FACTURA`; el mensaje solo aparece en la Traza del panel interno.

## Pruebas
- Nuevo `Tests/WhatsAppBot/BotEntradaPermitidosTests.cs` (registrado en `WhatsAppUnitTests.cs` y en el workflow): no permitido, permitido, sin opciones, lista vacía por entorno, solo BSUID, encuesta, reintento sin eventos ni envíos, conexión de opciones, longitud ≤ 120 de la nota vigente.
- MSBuild Debug OK; suite C# del CI **1226 aprobadas, 0 fallidas**; `node --test` **259/259**.
- QA: [[QA/QA - Bot entrada telefonos permitidos]] — APROBADO.
- Reviewer: CAMBIOS REQUERIDOS (nota de versión de 146 caracteres) → corregido → APROBADO.

## Notas de versión
- `Notas_Version.js` 2.5.1, Corregido, Interno: "En pruebas, el bot de WhatsApp solo responde a los celulares de prueba y no cambia otras órdenes. Dónde: Bot WhatsApp." Validador `release-notes`: válida.
- Se creó la lista privada del proyecto ([[Release Notes/Terminos privados - Release Notes Smart Logic Solutions]]) con `permitidos: [WhatsApp]`.
- README: entrada v2.5.1 y 1226 pruebas. `VERSION`/`Web.config` los sube el CI con el commit `fix(bot): ...`.

## Configuración para probar en producción (`_secrets` de admin)
`WhatsApp_Bot_Activo=true`, `WhatsApp_Bot_EsProduccion=true`, `WhatsApp_Bot_TelefonosPermitidos=<celulares E.164 sin +, separados por coma>`, `WhatsApp_Bot_BaseDatosEsperada=<DB_NAME() de producción>`, `WhatsApp_WabaId=1985279146202664`, `WhatsApp_PhoneNumberId=1107128269141731`; reciclar el App Pool. Al terminar las pruebas, vaciar la lista para atender a todos.

## Riesgo residual (menor)
`BotWebhookPanelTests.cs`: si falla el `Assert(iRef > 0)`, el `LastIndexOf` siguiente lanza excepción en vez de un fallo limpio.
