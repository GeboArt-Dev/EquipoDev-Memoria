---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: endpoints que permitían cambiar la clave o el correo de otra cuenta

- **Fecha**: 2026-10-26
- **Tipo**: Remediación Rápida (Bugfix, seguridad), versión 1.1.3
- **Estado**: Resuelto y Verificado. code-reviewer APROBADO (5 rondas). QA APROBADO en la validación final (396/396 sobre `f8f9bdd`). PR #230 **fusionado en `development`** el 2026-10-26.
- **Rama**: `fix/restablecer-clave-autenticado` (backend), con `development` integrado (incluye el #229). PR backend #230 (sin merge). Suite con development integrado: 396/396.

## 1. Diagnóstico y Causa Raíz (RCA)
Varios endpoints públicos heredados de la tienda MVC cambiaban credenciales confiando en datos del request, sin sesión ni token:
- `Acceso/Restablecer`: tomaba un `Clienteid` (entero) del formulario. Además, `int.Parse` sin validar lanzaba excepciones.
- `CLIENTE_MODIFICAR_CLAVE_TIENDA_WEB` (correo + clave) y `CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB` (correo, clave y celular por `CODIGO`).
- `CLIENTE_MODIFICAR_TIENDA_WEB`: el correo de cualquier `CODIGO_ID`, que permitía una toma de cuenta en dos pasos: cambiar el correo y luego recuperar la clave.

El mecanismo seguro (token de un solo uso en `APP_CLIENTE_PASSWORD_RESET_TOKEN`) ya existía y lo usa el Next.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaPresentacionTienda/Controllers/AccesoController.cs`: `Restablecer(Token, Clave, ConfirmarClave)`. Delega en `CLIENTE_PASSWORD_RESET_CON_TOKEN_WEB` (token hasheado, de un solo uso y válido 30 min; el cliente sale del token). Aplica una política de clave de 6 a 128 caracteres y `NormalizeText` antes del hash, responde con un mensaje genérico y no consume el token si la clave es inválida.
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs`:
    - `[NonAction]` en `CLIENTE_MODIFICAR_CLAVE_TIENDA_WEB`, `CLIENTE_BUSCAR_CORREO_WEB`, `SendEmail_Restablecer_Clave` y `CLIENTE_MODIFICAR_TIENDA_TIENDA_WEB`. Solo los usaba la tienda MVC, en desuso; su modal "olvidé mi contraseña" queda inoperante.
    - `CLIENTE_MODIFICAR_TIENDA_WEB` exige la sesión JWT (`TryResolveProfileTarget`) y responde `SESION_REQUERIDA` si no la hay. `AplicarIdentidadDeCuenta` fuerza `CODIGO_ID`, `CODIGO`, `CORREO` y `CELULAR` desde la cuenta, así que el body solo cambia nombre, contacto y fecha de nacimiento.
  - `backend/CapaPresentacionTienda/Views/Acceso/Restablecer.cshtml`: usa `Token` en lugar de `Clienteid`.
- El flujo de recuperación del Next no cambia (`CLIENTE_RECUPERAR_CLAVE_SOLICITAR_WEB` y `CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB`).
- **Cambio de comportamiento:** el checkout del Next (`modificarClienteTienda`, best-effort) antes fallaba siempre porque no enviaba `CODIGO_ID`. Ahora, con sesión, actualiza el nombre, el contacto y la fecha de nacimiento de la cuenta.

## 3. Test de Regresión Obligatorio
- **Archivos de prueba**: `tests/KelorMVC.Tests/Services/AccesoRestablecerClaveTests.cs`, `ClienteEndpointsRecuperacionHeredadosTests.cs`, `ClientePerfilSesionTests.cs`.
- **Comprobación**:
  - restablecer sin token o con `Clienteid` → rechazo sin cambiar la clave;
  - entrada no numérica → respuesta controlada;
  - `[NonAction]` verificado por reflexión;
  - perfil sin sesión, con sesión de otra cuenta o con `CODIGO_ID` ajeno → rechazo;
  - correo y celular del body → no se guardan;
  - normalización de espacios en la clave.

  Cada test falla con la versión anterior a su ronda.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultado**: 387/387, 0 fallos (ejecución del orquestador sobre la versión final).
- **Revisión de Seguridad**: sin hallazgos Bloqueantes en la ronda 5. Informe QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-restablecer-clave-autenticado]].
- La BD usa `SQL_Latin1_General_CP1_CI_AS`: guardar el correo en minúsculas no afecta al login.
- Pendientes derivados en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]]:
  - flujo propio para cambiar correo o celular;
  - contraseña SMTP en el código;
  - política de clave en el servidor para la ruta del Next;
  - vista `Restablecer` huérfana;
  - cookie `CLIENTE_ID`.

Proyecto: [[KOC]]
