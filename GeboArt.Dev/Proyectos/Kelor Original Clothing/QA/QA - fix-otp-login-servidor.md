---
tags: [kelor, qa]
fecha: 2026-10-26
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
adaptado: 2026-10-26
---

# QA - fix-otp-login-servidor

Proyecto: [[KOC]]

Fix: alerta CodeQL #27, bypass del OTP en `AccesoController.LoginJwt`. Repo `backend`, rama `fix/otp-login-servidor`, sin commit.

## Verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| Sin `OTP_REQUIRED` en el request se exige OTP y no se emite token | `LoginJwt_SinFlagOtpRequired_ExigeOtpYNoEmiteToken` | OK |
| `OTP_REQUIRED=0` / `false` no baja la exigencia | `LoginJwt_ConOtpRequiredCero_...`, `LoginJwt_ConOtpRequiredFalse_...` | OK |
| Navegador de confianza válido (mismo cliente, token `browser_trust`) omite OTP | `LoginJwt_ConNavegadorDeConfianzaValido_NoExigeOtp` | OK |
| Confianza de otro cliente o token de acceso usado como confianza no omite OTP | `LoginJwt_ConfianzaDeOtroCliente_ExigeOtp`, `LoginJwt_ConTokenDeAccesoComoConfianza_ExigeOtp` | OK |
| `Acceso/Index` no emite cookies solo con correo y clave | `Index_SinNavegadorDeConfianza_NoEmiteSesion` (+ caso con confianza) | OK |
| `OtpExigido` solo se relaja con navegador confiable | `OtpExigido_SoloSeRelajaConNavegadorConfiable` | OK |

## Ejecución
- Suite completa `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 373 aprobados, 0 fallidos, 0 omitidos (373 total).
- Regresión: el archivo de pruebas nuevo tiene 9 `[TestMethod]` (el dev informó 10; ver hallazgo Menor). Con la lógica anterior reinstaurada de forma temporal (OtpExigido = flag del request y no confiable; Index sin comprobación) fallan 7 de 9 y pasan 2 (los de confianza válida, que ya funcionaban). Con el parche pasan 9/9.
- No se pudo ejecutar el código anterior literal porque los tests usan los seams nuevos; se usó mutación equivalente de la lógica.
- Árbol restaurado: md5 de `AccesoController.cs` idéntico antes y después (`098a9567123fda8636b6cb9ae8a24b2a`) y `git status` idéntico. Sin commit, push ni SQL.

## Compatibilidad con el frontend Next
- `app/api/auth/login/route.ts` llama a `Acceso/LoginJwt` y siempre envía `OTP_REQUIRED=1`, `OTP_CANAL` y `REMEMBER_BROWSER` (1/0), con `OTP` si existe. Con el parche el comportamiento para el frontend es idéntico: el servidor ya exigía OTP con ese flag. Sin cambios en `OTP_REQUIRED`/`otp_required=1` (el BFF los lee de `codigo` o `otp_required`), envío del OTP ni navegador de confianza (cookie `browser_trust` validada igual que antes). Compatible.
- Llamadores de `Acceso/Index`:
  - Frontend: `endpoints.cliente.login` -> `Acceso/Index`, usado solo por `api.ts` `loginTienda`, que no tiene ningún llamador. Sin impacto.
  - Tienda MVC: `_Layout.cshtml` y `_LayoutBlanco.cshtml` registran `_Index` pero ningún JS lo usa; el login real usa `_LOGIN_JWT` (`_Layout.cshtml`, `Login.js`). Sin impacto. Las referencias de CapaPresentacionAdmin a `Acceso/Index` son de otro controlador (Admin).
  - Cualquier cliente externo que usara `Acceso/Index` con solo correo y clave ahora recibe `OTP_REQUIRED` sin cookies (cambio intencionado).

## Seams
- Son `internal static`, visibles solo a `KelorMVC.Tests` por `InternalsVisibleTo`; no son parámetros de acción ni se enlazan desde el request, por lo que no se pueden asignar desde HTTP.
- En producción son null (sin asignación fuera de los tests; el `TestCleanup` los vuelve a null). Los 4 puntos de uso caen al flujo real con `!= null`.

## Hallazgos
- Bloqueante: ninguno.
- Mayor: ninguno.
- Menor 1: el dev informó 10 tests nuevos; el archivo tiene 9. No afecta la cobertura.
- Menor 2: `OtpExigido` conserva el parámetro `otpRequiredRequest` sin usar; es intencionado (documenta que se ignora) pero puede confundir. Opcional eliminarlo.
- Menor 3: el seam `ClienteBajaWebProvider` omite la asignación de `validationMessage` en esa rama (compila; solo afecta a tests). Los seams añaden estado estático compartido: los tests no deben ejecutarse en paralelo.
- Informativo: `DefaultOtpFromPassword` en `AccesoController.cs` (línea 38) es una clave embebida en código fuente preexistente, fuera del alcance de este fix; conviene tratarla en otra alerta.

## Veredicto

**APROBADO**
