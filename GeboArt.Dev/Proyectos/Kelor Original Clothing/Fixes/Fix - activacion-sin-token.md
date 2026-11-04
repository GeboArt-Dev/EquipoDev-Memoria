---
tags: [kelor, fix]
tipo: fix
proyecto: "Kelor Original Clothing"
estado: en revisión (Dev hecho, pendiente QA y Reviewer)
fecha: 2026-11-02
---

# Fix: activación de cliente sin token (toma de cuentas pendientes)

- **Fecha**: 2026-11-02
- **Tipo**: Remediación Rápida (Bugfix, seguridad), backend 1.3.1 (parche sobre 1.3.0 en preparación)
- **Estado**: Dev terminado, sin commit ni push. Falta QA y Reviewer.
- **Rama**: `fix/activacion-sin-token` (backend), creada desde `origin/development`.
- Origen: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Pendientes|Pendientes]] (ADR 016, Seguridad).

## 1. Diagnóstico y Causa Raíz (RCA)
`ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB(Cliente objeto)` era una acción pública (`[HttpPost]`) que, sin sesión ni token, ejecutaba el SP `CLIENTE_ACTIVAR_TIENDA_WEB` con solo `CODIGO` (= teléfono, ADR 016) y `CORREO`. Ambos datos son fáciles de conocer, así que cualquiera podía activar una ficha pendiente y quedarse con la cuenta. Además, la tienda MVC antigua (`_Layout.cshtml`) activaba la cuenta desde la URL (`?USER=&PWS=&Codigo=`) con la misma llamada.

La versión segura ya existía: `CLIENTE_ACTIVAR_CON_TOKEN_WEB` / alias `ActivarConToken` (token de un solo uso), que usa el Next.

## 2. Parche Aplicado
- **Decisión: `[NonAction]`, no eliminar.** Igual que en [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado|el fix de restablecer clave]]. Motivos: parche mínimo, consistente con el criterio y los tests por reflexión existentes, y `CN_Clientes.CLIENTE_ACTIVAR_TIENDA_WEB` y `CD_Clientes` (incluido el SP dentro de la transacción de `ActivarConToken`, L2595) se quedan. Ningún otro código del servidor llama a la acción del controlador (búsqueda en todo el backend, sin `obj/`).
- **Archivos modificados** (backend):
  - `CapaPresentacionTienda/Controllers/ClienteController.cs`: `[NonAction]` en lugar de `[HttpPost]`.
  - `CapaPresentacionTienda/Views/Shared/_Layout.cshtml`: se retira el registro de la URL `_CLIENTE_ACTIVAR_TIENDA_WEB` y la función `Nuevo_Registro_Clientes` (y su llamada en el `ready`), que era el autoactivado por query string. El resto de la página no cambia.
  - `CapaPresentacionTienda/Views/Shared/_LayoutBlanco.cshtml`: se retira el registro de la URL.
  - `CapaClienteTienda/Scripts/Kelor/Clientes.js`: el botón `#Btn_Codigo_Cliente_Activacion_Continuar` ya no llama al servidor; queda un comentario de inoperante (el flujo MVC antiguo está en desuso).
  - `README.md`: versión 1.3.1 e historial (única fuente de versión del backend).
  - `tests/KelorMVC.Tests/Services/ClienteEndpointsRecuperacionHeredadosTests.cs`.
- Otros llamadores: ninguno. Solo los tres archivos de front MVC anteriores. `obj/` no se tocó.

## 3. Test de Regresión Obligatorio
En `ClienteEndpointsRecuperacionHeredadosTests`:
- `EndpointHeredado_NoEsAccionHttp("CLIENTE_ACTIVAR_TIENDA_WEB")`: exige `[NonAction]` por reflexión.
- `FlujoConTokenDelNext_SigueSiendoAccionPublica("CLIENTE_ACTIVAR_CON_TOKEN_WEB")`: el flujo seguro sigue público y `[HttpPost]`.
- `TiendaMvcAntigua_NoLlamaActivacionSinToken` (3 casos): `_Layout.cshtml`, `_LayoutBlanco.cshtml` y `Clientes.js` no registran ni usan la URL.

Con el código antiguo (fuentes originales de `CapaPresentacionTienda` y `CapaClienteTienda`) fallan 4 de los 11 tests de la clase (la acción y los 3 archivos de front).

## 4. Verificación de No-Regresión
- `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: **572 pasan, 0 fallos, 11 omitidos (pruebas `Real_*` que requieren BD), total 583**.
- No se usó BD. Sin QA ni Reviewer todavía.
- Límite: el JS de la tienda MVC se verificó por texto, no en navegador.

## 5. Frontend
- **Rama**: `fix/activacion-sin-token` (frontend, desde `origin/development`), sin commit. Versión 1.3.6 → 1.3.7 en `package.json` y README.
- **Archivos**:
  - `src/services/endpoints.ts`: se quita `cliente.activate` (`Cliente/CLIENTE_ACTIVAR_TIENDA_WEB`).
  - `src/services/api.ts`: se elimina `clienteApi.activarClienteTienda`.
  - `src/services/authService.ts`: se eliminan `authService.activarClienteTienda` y el tipo `ActivateStoreClientPayload`.
  - `components/auth/AuthActivationView.tsx` (único llamador): activa solo con `activarClienteConToken(token)`; `hasActivationParams` = `Boolean(token)`.
- **Comportamiento**: un enlace antiguo sin token (`?email=&Codigo=`) ya no activa. Muestra el aviso de enlace inválido y el botón "Reenviar correo de activación" (`SendEmail_ACTIVACION_CLIENTE`, que manda un enlace con token).
- **Tests**:
  - `__tests__/lib/no-activacion-sin-token.test.ts`: falla si reaparece `CLIENTE_ACTIVAR_TIENDA_WEB` o `activarClienteTienda` fuera de los tests.
  - `__tests__/components/AuthActivationViewToken.test.tsx`: cubre el enlace con token y el enlace sin token.
- **Checks**:
  - lint: 0 errores (3 avisos preexistentes);
  - typecheck: sin errores;
  - jest: 117 suites, 848/848;
  - build: OK.
- **Orden de despliegue**: frontend antes o a la vez que backend. El Next ya no llama a la acción.
- **Aviso**: durante el fix otra sesión dejó cambios sin commit en el mismo árbol del frontend: `src/services/home.ts`, `__tests__/services/home-seo-stale-while-revalidate.test.ts`, sección "metadatos de la portada (v1.3.7)" del README y `package-lock.json`. Al hacer el commit, añadir los archivos uno a uno. El fix que se fusione segundo pasa a 1.3.8.

Proyecto: [[KOC]]

## Ronda 2

Corrige los hallazgos menores 5 y 7 de [[Revisión - fix-activacion-sin-token]].

- **Hallazgo 5:** `CapaClienteTienda/Scripts/Kelor/Clientes.js`, el `if` vacío de `#Btn_Codigo_Cliente_Activacion_Continuar` ahora muestra un `swal` informativo: "Activa tu cuenta desde el enlace enviado a tu correo".
- **Hallazgo 7:** `tests/KelorMVC.Tests/Services/ClienteEndpointsRecuperacionHeredadosTests.cs`, el test de texto recorre todos los `.cshtml` y `.js` de `CapaPresentacionTienda` y `CapaClienteTienda` (excluye `obj/`, `bin/`, `packages/`), quita comentarios y falla ante `_CLIENTE_ACTIVAR_TIENDA_WEB`, `/CLIENTE_ACTIVAR_TIENDA_WEB` o `Action("CLIENTE_ACTIVAR_TIENDA_WEB"`. Se añade un test del detector (detecta uso real, ignora comentarios, `CLIENTE_ACTIVAR_CON_TOKEN_WEB` no da falso positivo).
- **README:** documentada la excepción de SemVer (parche 1.3.1 en vez de MAYOR; decisión del dueño, ADR 017 Q-05, 2026-11-02).
- **Suite completa:** `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` -> 572 pasan, 0 fallan, 11 omitidos (`Real_*`, requieren BD real), total 583.
