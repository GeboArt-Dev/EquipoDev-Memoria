---
tags: [SLS, fix]
---
# Fix - Antiforgery en Entrega_LiquidacionController

Proyecto: [[SLS]] · Flujo /devfix · 05/12/2026

## RCA
Los POST del controlador (resumen/lista que reserva CP_LIQUIDACION, insertar y anular liquidación) solo tenían `[ValidarSesion]` (cookie de sesión). Una página externa podía disparar un POST cross-site con la sesión del usuario (CSRF) y reservar/insertar/anular liquidaciones. El proyecto no tenía patrón AJAX de antiforgery (solo `InvitacionController` con `[ValidateAntiForgeryToken]` en un form clásico).

## Cambio
- Nuevo filtro `CapaPresentacionAdmin/Filters/ValidarAntiForgeryAjaxAttribute.cs`: lee el token del header `RequestVerificationToken` (o del campo `__RequestVerificationToken`) y llama `AntiForgery.Validate(cookie, token)`. Falla con HTTP 403 y JSON `{success:false, data:[], message}`. Elegido porque el módulo envía JSON (Resumida) y el atributo estándar no lee headers ni cuerpos JSON.
- Aplicado a los 6 `[HttpPost]` del controlador: Insertar, Anular, Domicilio_Liquidacion_Resumida, _Resumida_Lista, _Detallada, Lista_Imprimir. El GET Consultar no cambia.
- JS: `headers: { RequestVerificationToken: $("input[name='__RequestVerificationToken']").first().val() }` en cada POST de `Entrega_Liquidacion.js`, `Entrega_Liquidacion_Registrar.js` (incluye los 2 DataTables) y `Liquidacion_Vieja.js`.
- Vistas: `@Html.AntiForgeryToken()` en `Entrega_Liquidacion.cshtml` y `_Registrar_Entrega_Liquidacion.cshtml` (se cargan por AJAX sin layout).
- csproj: `Compile Include` del filtro.
- Tests (3 nuevos, suite 59/59): todo POST del controlador tiene el atributo; todo `type: "POST"` del módulo JS envía el token; las vistas emiten el token.

## Ajustes tras QA
- Mensaje al usuario ante 403: helper local `slsError403(xhr)` en cada JS del módulo (sin tocar Layout.js). Muestra con `Global.notificar_error` el `responseJSON.message` o el respaldo "Su sesión de la página expiró. Recargue la página e intente de nuevo." Usado en los `error:` de todos los POST (Resumida, Resumida_Lista, Insertar, Lista_Imprimir, Anular) y en los `error:` nuevos de los 2 DataTables (evita el alert por defecto).
- Filtro: `Response.TrySkipIisCustomErrors = true` para que IIS no reemplace el JSON del 403.
- Test JS más robusto: para cada `type: "POST"` toma el bloque `{...}` del objeto ajax (llaves balanceadas) y exige `RequestVerificationToken` y `slsError403` dentro. Suite 59/59.

## Ajustes tras revisión
- Filtro: si el usuario no está autenticado responde 401 `{sesionExpirada:true, mensaje:"Sesión expirada"}` (mismo formato que `[ValidarSesion]`, que el filtro antecede) con `TrySkipIisCustomErrors`; también captura `InvalidOperationException` de `AntiForgery.Validate` y falla cerrado con el mismo 403 JSON.
- Centralizado en `Js/Global.js` (cargado en `_Layout`, por lo que está en toda página del módulo): `Global.tokenAntiforgery()` y `Global.manejarError403(xhr)` (401 redirige a `LOGIN_URL` o `/Acceso/Index`, igual que Layout.js; 403 muestra SweetAlert). Reemplazan las copias `slsError403` y los selectores repetidos en `Entrega_Liquidacion.js` y `Entrega_Liquidacion_Registrar.js`.
- `Liquidacion_Vieja.js` revertido (código muerto, ninguna vista lo carga); los POST del controlador siguen protegidos.
- Test de comportamiento `Test_Antiforgery_Filtro_RechazaSinTokenOTokenInvalido`: 4 casos de token ausente/inválido (403, JsonResult, TrySkipIisCustomErrors) y no autenticado (401 sesionExpirada), sin excepción. Test JS ajustado a 7 POST. Suite 60/60.
- Compilación de la suite (README.md y workflow `backend-iis-deploy.yml`): añadidas las referencias `System.Web.WebPages.dll` y `System.Web.Helpers.dll`.

## Cómo probar manualmente
1. Abrir Liquidaciones, generar una liquidación directa, registrar, reimprimir y anular: todo funciona igual.
2. En consola del navegador, `$.post('/Entrega_Liquidacion/Entrega_Liquidacion_Anular',{idLiquidacion:1})` sin header: responde 403 con el mensaje de sesión expirada.
3. Dejar la pantalla abierta, cerrar sesión/borrar cookies y volver a operar: 403, recargar resuelve.

## Riesgos
- Pantallas abiertas antes del despliegue (sin token en el DOM) recibirán 403 hasta recargar.
- El token se liga a la cookie antiforgery; si el usuario borra cookies con la pantalla abierta, debe recargar.
- Otros consumidores de estos endpoints (scripts/integraciones externas) deberán enviar el token; no se encontró ninguno en el repo.
