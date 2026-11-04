---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
fecha: 2026-11-02
---

# Revisión - fix-activacion-sin-token (backend 1.3.1, frontend 1.3.7)

Proyecto: [[KOC]] · Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - activacion-sin-token|Fix - activacion-sin-token]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-activacion-sin-token|QA - fix-activacion-sin-token]]

- **Fecha**: 2026-11-02.
- **Alcance**: rama `fix/activacion-sin-token` en `backend/` y `frontend/`, sin commit (`git diff` + `git status`, incluidos los 2 tests sin seguimiento del frontend). Revisión del subagente `code-reviewer`; nota guardada por el orquestador porque el rol es de solo lectura.
- **Evidencia**: jest de los 2 tests nuevos 4/4; `dotnet test` filtrado (`ClienteEndpointsRecuperacionHeredadosTests` + `ActivacionConTokenTests`) 19/19. Cifras completas en el QA (backend 572/583; frontend 845/845, lint y typecheck).

## Veredicto: APROBADO (0 bloqueantes, 0 mayores nuevos, 4 menores, 2 sugerencias)

## Verificado sin defectos
- No queda ningún camino HTTP que active sin token. `ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB` (L2881) es `[NonAction]`. El SP solo se ejecuta en `CD_Clientes.CLIENTE_ACTIVAR_TIENDA_WEB` (L2356, cuyo único llamador es esa acción cerrada) y en `EjecutarActivacion` (L2595), que solo invoca `ActivarConToken` tras validar el token. `CapaClienteTienda/Controllers/HomeController.cs` y el admin no lo usan. No hay invocación dinámica en los controladores de la tienda.
- Binding de `ActivarConToken` / `CLIENTE_ACTIVAR_CON_TOKEN_WEB` (L2894-2930): solo recibe `TOKEN`. CODIGO y CORREO salen de la fila del token y no se pueden inyectar.
- El token es de un solo uso y caduca a los 30 min. Se guarda como hash SHA-256, con `UPDLOCK, ROWLOCK` y transacción. Un token usado se rechaza; uno expirado, o una ficha que no está pendiente, lo marcan como usado. Crear un token nuevo invalida los anteriores (`CD_Clientes.cs:2466-2476`, `2646-2704`).
- El reenvío desde el enlace sin token no abre nada nuevo: `SendEmail_ACTIVACION_CLIENTE` ya era público y la vista anterior ya mostraba "Reenviar". El correo va a la dirección registrada en la ficha.
- Frontend: no queda ninguna referencia a `CLIENTE_ACTIVAR_TIENDA_WEB` ni a `activarClienteTienda` fuera de los tests. `hasActivationParams = Boolean(token)` y las dependencias de `useCallback` son correctas.
- Retirar `Nuevo_Registro_Clientes` de `_Layout.cshtml` elimina también el login automático con `PWS` (contraseña en la query string).
- Coherente con [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - restablecer-clave-autenticado|Fix - restablecer-clave-autenticado]].
- SemVer de parche en los dos repos. OWASP: el fix no introduce entradas, secretos ni exposición nuevos.

## Hallazgos
| # | Severidad | Archivo:línea | Hallazgo | Solución | Estado |
|---|---|---|---|---|---|
| 1 | Mayor (previo, fuera de alcance) | backend `CapaDatos/CD_Clientes.cs:2451-2464`; `ClienteController.cs:4833-4866` | `SendEmail_ACTIVACION_CLIENTE` es público y sin rate limit. Sus mensajes distintos permiten saber si un correo existe y qué teléfono tiene; no comprueba que la ficha esté pendiente, y cada llamada invalida el token anterior, así que cualquiera puede inutilizar el enlace legítimo. | Mensaje genérico, enviar solo si la ficha está pendiente, rate limit por IP y por correo. | Pendiente |
| 2 | Menor (previo) | backend `CD_Clientes.cs:2667-2687` + `ClienteController.cs:2919-2920` | Con un token usado, expirado o rechazado, la respuesta devuelve igualmente `CODIGO` y `CORREO`. | Vaciarlos en los retornos `false`. | Pendiente |
| 3 | Menor (previo) | backend `CD_Clientes.cs:2733-2736`, `2515-2518` | `Mensaje = ex.Message` llega al cliente. | Mensaje genérico y log en el servidor. | Pendiente |
| 4 | Menor | frontend `__tests__/components/AuthActivationViewToken.test.tsx:47-52` | (H-1 del QA) El caso 2 también pasaría con el código antiguo. | Afirmar `labels.invalidLink` y el clic en "Reenviar" con `enviarActivacionCliente`. | Pendiente |
| 5 | Menor | backend `CapaClienteTienda/Scripts/Kelor/Clientes.js:288-292` | (H-2 del QA) El botón no da respuesta al usuario. | `swal` informativo en el `if`. | Pendiente |
| 6 | Menor | frontend `README.md:290` | Dice "BD, backend, frontend", que contradice el orden de despliegue de este fix. | Indicar: frontend antes o a la vez que el backend. | Pendiente |
| 7 | Sugerencia | backend `tests/KelorMVC.Tests/Services/ClienteEndpointsRecuperacionHeredadosTests.cs:43-56` | El test de texto cubre solo 3 archivos y 2 patrones. | Recorrer los `.cshtml`/`.js` de ambas tiendas (sin `obj/` ni `bin/`). | Opcional |
| 8 | Sugerencia | backend `CapaPresentacionTienda/obj/` | (H-3 del QA) Las copias de `obj/` conservan el código antiguo. | Publicar desde un build limpio. | Opcional |

## Ronda 2 (2026-11-02): APROBADO (0 bloqueantes, 0 mayores, 1 menor, 1 sugerencia)

Evidencia:
- jest de `AuthActivationViewToken.test.tsx` y `no-activacion-sin-token.test.ts`: 4/4.
- `dotnet test` filtrado: 19/19.
- Cifras completas en la sección "Ronda 2" de [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - fix-activacion-sin-token|QA - fix-activacion-sin-token]].

Hallazgos de la ronda 1:
- **4 resuelto**: el caso 2 exige "Enlace de activacion invalido", comprueba que no se llama `activarClienteTienda` y que "Reenviar" llama a `enviarActivacionCliente`.
- **5 resuelto**: `swal` informativo en `CapaClienteTienda/Scripts/Kelor/Clientes.js:290-296`. Esa copia no la cargan los layouts.
- **7 resuelto**: el detector recorre todos los `.cshtml`/`.js` de las dos capas y tiene su propio test.
- **6, en parte**: queda R2-a.

Otras comprobaciones:
- La excepción de SemVer de la 1.3.1 queda documentada y enlazada a ADR 017 Q-05.
- La versión del frontend 1.3.8 es coherente con `origin/development` en 1.3.7.

| # | Severidad | Archivo:línea | Hallazgo | Solución | Estado |
|---|---|---|---|---|---|
| R2-a | Menor (resto del 6) | frontend `README.md:290` | Sigue diciendo "Orden de despliegue: BD, backend, frontend", en contra de la sección v1.3.8. | Añadir la excepción de la v1.3.8 en esa línea. | Resuelto (2026-11-02, solo texto) |
| R2-b | Sugerencia (R2-1 del QA) | backend `ClienteEndpointsRecuperacionHeredadosTests.cs:51-54` | Al quitar los comentarios con regex, un literal con `/*` podría ocultar una llamada (falso negativo). Con los archivos actuales no ocurre. | Descartar solo las líneas de comentario o añadir el caso `"*/*"` al test del detector. | Opcional |
