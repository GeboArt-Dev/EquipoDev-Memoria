---
tags: [kelor, qa]
tipo: qa
proyecto: "Kelor Original Clothing"
estado: vigente
fecha: 2026-11-03
---

# QA fix: `CLIENTE_ELIMINAR_TIENDA_WEB` sin sesión

Fecha: 2026-11-03. **Veredicto: APROBADO.** Sin bloqueantes ni medios; dos observaciones Bajas.

Fix: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Fixes/Fix - eliminar-cliente-sin-sesion|Fix - eliminar-cliente-sin-sesion]]. Proyecto: [[KOC]].

Código: worktree `worktrees/backend-eliminar`, rama `fix/eliminar-cliente-sin-sesion` (desde d16f54f), sin commit. No se modificó producción ni se hizo commit, push o cambio de rama. Sin BD.

## Cifras

| Comando | Resultado |
|---|---|
| `dotnet test tests/KelorMVC.Tests/KelorMVC.Tests.csproj` | 0 falladas, **788 aprobadas, 11 omitidas**, total 799, 1 min 17 s (coincide con el dev) |
| `escanear-secretos.ps1 -Modo arbol` | 0 hallazgos |

## Tabla de verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| La acción no es HTTP | `EndpointHeredado_NoEsAccionHttp("CLIENTE_ELIMINAR_TIENDA_WEB")` (`[NonAction]`) | OK |
| La MVC no referencia la URL (Presentación y ClienteTienda) | `TiendaMvcAntigua_NoLlamaEliminarClienteSinSesion` (2 capas) | OK |
| El detector ignora comentarios y detecta usos reales | `DetectorEliminarSinSesion_DetectaUsoRealIgnoraComentarios` | OK (ver B-1) |

## Validaciones

1. **Sin ruta HTTP hacia el SP.** Búsqueda en todo el árbol (sin `packages`, `bin`, `obj`): el nombre solo aparece en `CN_Clientes.cs:574` y `CD_Clientes.cs` (capas internas), en la acción `ClienteController.cs:2697` ahora `[NonAction]` (L2696), en un comentario de los dos `Clientes.js` y en README y tests. No hay alias, `[ActionName]`, otro controlador, `CapaClienteTienda` (solo el comentario del JS) ni admin. La ruta genérica `{controller}/{action}/{id}` no despacha una `[NonAction]`. Las dos vistas de layout ya no registran `_CLIENTE_ELIMINAR_TIENDA_WEB` ni llaman a `Url.Action` para ella. Solo `CN_`/`CD_`, que solo la acción llamaba, siguen existiendo (el fix lo declara).
2. **Admin intacto.** Usa `ClientesController.Cliente_Eliminar` (`CapaPresentacionAdmin/Controllers/ClientesController.cs:119`) desde `Js/Cliente/Cliente.js:381`; no tocado por el diff y sin relación con el SP retirado.
3. **JS de la MVC (revisión estática; no probado en navegador).** El manejador de "Revisar Datos" (`Clientes.js:295` en Presentación; análogo en ClienteTienda) ya no usa `$.MisUrls.url._CLIENTE_ELIMINAR_TIENDA_WEB`: solo llama a `swal({...})` informativo, sin acceso a una URL indefinida, y el diff mantiene balanceadas las llaves del manejador. "Reenviar" (`Btn_Codigo_Cliente_Activacion_Reenviar`, L283) sigue llamando a `Enviar_Correo_Activacion_Cliente`, que usa `_CLIENTE_ACTIVAR_CLAVE` (`Url.Action("SendEmail_ACTIVACION_CLIENTE")`, registrada en `_Layout.cshtml:610`) y no depende de la URL retirada; "Continuar" también es independiente. Observación: en `Views/Tienda/Home.cshtml` el id `Btn_Codigo_Cliente_Activacion_Revisar_Datos` está duplicado (L1285 y L1293); es previo al fix y jQuery solo enlaza el primero.
4. **Los tests discriminan.** Con el código anterior el dev reporta 3 de 15 fallos (acción sin `[NonAction]`, referencias en Presentación y en ClienteTienda), lo cual es coherente con el diff: antes la acción era `[HttpPost]` y el layout y el JS contenían la URL. Detector probado con casos propios con la misma expresión .NET y el mismo recorte de comentarios:

   | Entrada | ¿Detectada? |
   |---|---|
   | `url: $.MisUrls.url._CLIENTE_ELIMINAR_TIENDA_WEB,` | sí |
   | `"https://tienda.com/Cliente/CLIENTE_ELIMINAR_TIENDA_WEB"` en cadena | sí |
   | `@Url.Action("CLIENTE_ELIMINAR_TIENDA_WEB", "Cliente")` | sí |
   | comentario `//` o `/* */` o `@* *@` con la URL | no (correcto) |
   | `@Url.Action('CLIENTE_ELIMINAR_TIENDA_WEB', 'Cliente')` (comillas simples) | **no** |
   | URL concatenada `"…CLIENTE_ELIMINAR_"+"TIENDA_WEB"` | **no** |
   | cadena con `//` antes del uso en la misma línea (`var a="// x"; var u="/Cliente/CLIENTE_ELIMINAR_TIENDA_WEB";`) | **no** (el recorte de `//` borra el resto de la línea) |
   | cadenas con `/*` y `*/` que encierran un uso | **no** |

   B-1 (Bajo): el detector es un control de defensa en profundidad; la protección real es `[NonAction]`, comprobada por reflexión, que no se puede eludir con esas formas. Una mejora sería ampliar el patrón a comillas simples y no recortar `//` dentro de cadenas.
5. **Suite y escáner.** Ver cifras.
6. **README.** El cambio está integrado en la entrada 2.0.0 (sin sección 2.0.1; `grep -c "2\.0\.1"` = 0) y explica que la acción deja de ser HTTP, que el Next y el admin no la usan y que "Revisar Datos" queda informativo en la MVC antigua. Coherente con la política (incompatible por seguridad en la versión MAYOR en preparación).

## Hallazgos

- **Bloqueantes / Medios:** ninguno.
- **B-1 (Bajo):** límites del detector (ver punto 4).
- **B-2 (Bajo, informativo):** quien se equivoca al registrarse en la MVC queda con la ficha pendiente y debe contactar a la tienda (efecto declarado y aceptado, la MVC se sustituye por el Next). Las fichas `ESTADO=0 AND ACTIVO=0` ya creadas no se limpian; el SP y `CN_`/`CD_` se conservan sin uso.

## Solo validable en navegador o staging

- Clic real en "Revisar Datos" y "Reenviar" en la MVC (aviso visible, sin errores de consola).
- Que `POST /Cliente/CLIENTE_ELIMINAR_TIENDA_WEB` responde 404 en IIS.

## Límites

Sin navegador, IIS ni BD; el JS se revisó por lectura del diff.
