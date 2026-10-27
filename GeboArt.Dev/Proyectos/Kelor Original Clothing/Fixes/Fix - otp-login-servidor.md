---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: el inicio de sesión permitía saltarse el OTP (alerta CodeQL #27)

- **Fecha**: 2026-10-26
- **Tipo**: Remediación Rápida (Bugfix, seguridad)
- **Estado**: Resuelto y Verificado (QA APROBADO, code-reviewer APROBADO)
- **Rama**: `fix/otp-login-servidor` (backend). PR #229, **fusionado en `development` el 2026-10-26**. La alerta CodeQL #27 quedó **cerrada como corregida** (fixed) por el análisis tras el merge.

## 1. Diagnóstico y Causa Raíz (RCA)
`AccesoController.LoginJwt` calculaba `otpRequired` a partir del parámetro del request `OTP_REQUIRED`. Llamando al endpoint directamente sin ese parámetro (o con `0`) se emitían el access token y el refresh token solo con correo y clave, sin segundo factor. El BFF de Next siempre manda `"1"`, pero el backend es público. `Acceso/Index` ponía además las cookies de cliente solo con correo y clave.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaPresentacionTienda/Controllers/AccesoController.cs`:
    - `OtpExigido(otpRequiredRequest, navegadorConfiable) => !navegadorConfiable`: el flag del request ya no cuenta.
    - `LoginJwt` exige OTP salvo con un navegador de confianza válido (`HasValidBrowserTrust`: JWT firmado, `token_use=browser_trust`, ligado a `sub` y `email`).
    - `Index` exige navegador de confianza o responde `OTP_REQUIRED` sin cookies.
    - Seams de prueba `internal static`, null en producción.
  - El contrato con el frontend (`codigo=OTP_REQUIRED`, `otp_required=1`) no cambia.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `tests/KelorMVC.Tests/Services/AccesoLoginJwtOtpServidorTests.cs` (9 tests).
- **Comprobación**:
  - Sin flag, con `"0"` y con `"false"`, sin navegador de confianza: se responde `OTP_REQUIRED` y no se emite ningún token.
  - Navegador de confianza de otro cliente, o un token de acceso usado como confianza: se exige OTP.
  - `Index` sin confianza: no crea sesión.
  - Con la lógica antigua fallan 7 de los 9 tests.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultado**: APROBADO (373/373, 0 fallos)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review. Informe: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-otp-login-servidor]].
- **Pendiente tras el PR**: comprobar en el análisis CodeQL del PR que la #27 se cierra (el dueño la había descartado como "mitigated"; conviene reabrirla). Si aparece una alerta nueva sobre la cookie `CLIENTE_OTP_TRUST`, es un falso positivo (va firmada con HMAC y ligada al cliente).
- Hallazgos fuera de alcance en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]] (sección Calidad): `Restablecer` sin autenticación, cookie `CLIENTE_ID` sin firmar, refresh tokens sin revocación y contraseña SMTP en el código.

Proyecto: [[KOC]]
