---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-02
---
# QA - fix-activacion-sin-token

Rama `fix/activacion-sin-token` en `backend/` (1.3.1) y `frontend/` (1.3.7), cambios sin commit. Nota del fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - activacion-sin-token|Fix - activacion-sin-token]]. Proyecto: [[KOC]]. No se usó BD ni se modificó código de producción.

## Tabla de verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| 1. Ninguna ruta pública activa sin token | `EndpointHeredado_NoEsAccionHttp("CLIENTE_ACTIVAR_TIENDA_WEB")` (reflexión, `[NonAction]`). `git grep` en todo el backend: único llamador de `CN_Clientes.CLIENTE_ACTIVAR_TIENDA_WEB` es esa acción; el SP solo se ejecuta en `CD_Clientes.CLIENTE_ACTIVAR_TIENDA_WEB` (sin otro llamador) y en `EjecutarActivacion` (dentro de `ActivarConToken`). Sin alias ni otros controladores. | OK |
| 2. Flujo con token sigue público y usa el SP | `FlujoConTokenDelNext_SigueSiendoAccionPublica("CLIENTE_ACTIVAR_CON_TOKEN_WEB")` (público y `[HttpPost]`); alias `ActivarConToken` sigue `[HttpPost]` y delega; `EjecutarActivacion` conserva el SP; `ActivacionConTokenTests` en verde. | OK |
| 3. Enlace antiguo sin token en el Next | `AuthActivationViewToken` caso 2 (no llama a `activarClienteConToken`, muestra el botón de reenviar) y caso 1 (con token activa). `hasActivationParams = Boolean(token)`. | OK (ver H-1) |
| 4. Tienda MVC antigua sin errores JS | `TiendaMvcAntigua_NoLlamaActivacionSinToken` (3 casos). Revisión estática: no quedan `_CLIENTE_ACTIVAR_TIENDA_WEB` ni `Nuevo_Registro_Clientes` (solo un comentario) en `.cshtml`/`.js` rastreados; la llamada del `ready` se retiró con la función; el handler de `Clientes.js` queda con el `if` vacío y el `else` intacto, sintaxis válida. | OK (ver H-2) |
| 5. Los tests de regresión fallarían con el código antiguo | Razonado con `git diff` (ver abajo). | OK |
| 6. Suites en verde | Ver cifras. | OK |
| 7. SemVer parche coherente | Backend README 1.3.0 a 1.3.1 (fuente canónica, sin otro manifiesto). Frontend 1.3.6 a 1.3.7 en `package.json`, `package-lock.json` (2 líneas) y README. | OK |

### Regresión contra el código antiguo (razonado con `git diff`)
- Backend: la acción tenía `[HttpPost]` y no `[NonAction]`, así que falla el DataRow nuevo; `_Layout.cshtml`, `_LayoutBlanco.cshtml` y `Clientes.js` contenían `_CLIENTE_ACTIVAR_TIENDA_WEB`, así que fallan los 3 casos. Son 4 fallos, como indica el Dev.
- Frontend: `no-activacion-sin-token.test.ts` falla con el código antiguo (`endpoints.ts`, `api.ts`, `authService.ts` y la vista contenían las cadenas; `endpoints.cliente.activate` existía). `AuthActivationViewToken` caso 1 pasaba también antes; el caso 2 no es discriminante (H-1).

## Cifras reales
- Backend `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj`: 572 pasan, 0 fallan, 11 omitidos (`Real_*`, requieren BD), total 583.
- Frontend `npm run lint`: 0 errores, 3 avisos preexistentes (`MenuItemsNavRegression.test.tsx`, `CatalogPageServer.tsx`, `coverage/lcov-report/block-navigation.js`).
- Frontend `npm run typecheck`: sin errores.
- Frontend `npx jest --ci`: 116 suites, 845/845. La nota del Dev decía 117/848; la diferencia (1 suite, 3 tests) es `home-seo-stale-while-revalidate.test.ts` de la otra sesión, que ya no está en el árbol (no hay cambios en `src/services/home.ts` ni su test; la rama sigue en `fix/activacion-sin-token`). No interfiere con los checks de este fix. En `package-lock.json` solo cambian las 2 líneas de versión.

## Hallazgos

### Bugs
Ninguno bloqueante ni de severidad alta.

### Observaciones
- **H-1 (Baja): el caso 2 de `AuthActivationViewToken` no es discriminante.** Con el código antiguo y `?email=&Codigo=`, la vista llamaría a `authService.activarClienteTienda`, que no existe en el mock; el `TypeError` cae en el `catch` y la vista muestra los botones de la rama de error, incluido "Reenviar". Así `findByRole(reenviar)`, `not.toHaveBeenCalled` y `not.toHaveProperty` también pasarían. La regresión queda cubierta por `no-activacion-sin-token.test.ts`, por eso no bloquea. Mejora sugerida: afirmar el mensaje de enlace inválido (`labels.invalidLink`) y/o mockear `activarClienteTienda` y afirmar que no se llama. Además, el reenvío con enlace antiguo no se prueba con clic (la vista toma correo y código de la URL, así que debería funcionar).
- **H-2 (Baja): botón muerto en la tienda MVC antigua.** `#Btn_Codigo_Cliente_Activacion_Continuar` queda sin acción cuando el código coincide (sin error JS, sin feedback). Aceptable, el flujo MVC está en desuso.
- **H-3 (Info): el test de front MVC es por texto**, no en navegador (límite ya declarado por el Dev). Las copias bajo `CapaPresentacionTienda/obj/` (no rastreadas) aún contienen el código antiguo; se regeneran en el siguiente build y no son parte del despliegue desde fuentes.
- **H-4 (Info): orden de despliegue.** Desplegar el frontend antes o junto con el backend; el Next antiguo llamaría a una acción que ahora devuelve 404.

## Veredicto final

**APROBADO**

## Ronda 2

Cambios: `swal` informativo en `Clientes.js`, detector de texto ampliado a todos los `.cshtml`/`.js` de las dos capas con test propio, test de componente reforzado, versión frontend 1.3.8, README de ambos. Sin tocar producción, rama ni `worktrees/`.

| Comprobación | Evidencia | Resultado |
|---|---|---|
| Test de front discrimina | El caso 2 ahora exige el texto "Enlace de activacion invalido", `activarClienteTienda` (mock jest.fn) no llamado y el clic en "Reenviar" invoca `enviarActivacionCliente` con `toAddress`, `User`, `Codigo`. Con el componente antiguo (`email`+`Codigo` sin token) se llamaría a `activarClienteTienda` (devuelve `undefined`, vista en error con otro mensaje y `activarClienteConToken` sin token): fallan la aserción de no llamada y la del mensaje. Razonado con `git diff` del componente; el árbol no se modificó. Cierra H-1. | OK |
| Detector sin falsos negativos | Script Node con las mismas regex sobre las versiones de `HEAD` de `_Layout.cshtml`, `_LayoutBlanco.cshtml` y `Clientes.js`: las 3 siguen detectadas tras quitar comentarios. | OK |
| Detector sin falsos positivos | Las 3 versiones actuales no dan coincidencia; `git grep` sobre `.cshtml`/`.js`: solo `Clientes.js` (comentario, que se elimina). El test del detector cubre uso real, comentarios y `CON_TOKEN`. | OK |
| `swal` no rompe el JS | Revisado el diff: llamada con objeto bien cerrado dentro del `if`, `else` intacto, mismo patrón `swal({icon,title,text,type})` que el resto del archivo. Cierra H-2. | OK |
| Versión coherente | Frontend 1.3.8 en `package.json`, lock (2 líneas) y README; `origin/development` está en 1.3.7. Backend 1.3.1 con la excepción de SemVer documentada (cerrar endpoint = MAYOR por política, parche por decisión del dueño, ADR 017 Q-05). | OK |

### Cifras reales (ronda 2)
- Backend `dotnet test`: 572 pasan, 0 fallan, 11 omitidos, total 583 (el caso por capa reduce 3 a 2 casos y se suma el test del detector).
- Frontend: lint 0 errores (3 avisos preexistentes), typecheck sin errores, `npm run test:ci` 116 suites, 845/845, build OK.

### Observaciones
- **R2-1 (Info/Baja):** el quitado de comentarios es por regex: una cadena que contenga `/*` o `//` (no precedido de `:`) podría ocultar texto y dar un falso negativo. Con los archivos actuales y antiguos no ocurre; riesgo teórico aceptable.
- H-3 y H-4 siguen vigentes (JS verificado por texto; el README del frontend ya documenta el orden de despliegue).

**Veredicto Ronda 2: APROBADO**
