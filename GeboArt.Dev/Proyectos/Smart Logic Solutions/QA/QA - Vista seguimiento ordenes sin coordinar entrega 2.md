---
tags: [Smart Logic Solutions, qa]
---
# QA - Vista seguimiento ordenes sin coordinar, entrega 2 (HU-20, HU-21)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #165 · Rama `feat/165-ventana-aparte-sesion` (worktree `SLS-wt-165-e2`, sin commit) · Fecha 13/12/2026
Fuentes: Spec §5, ADR 016 "Entrega 2", UX "Entrega 2".

## Resultados de ejecucion
| Prueba | Resultado |
|---|---|
| MSBuild Debug de `SLS_MVC.sln` | OK, 0 errores |
| `WhatsAppUnitTests.exe` (compilado con la lista de archivos del CI) | **2545 APROBADOS, 0 FALLIDOS** (antes de mis cambios: 2539 + 1 fallido = 2540) |
| `node --test` en `Tests/` (55 archivos) | **803 pasan, 0 fallan** |

Total correcto de pruebas C#: **2545** (README decia 2497, estimado; ya corregido a 2545 en las dos menciones).

## Matriz criterio -> evidencia
| Criterio Gherkin | Evidencia | Resultado |
|---|---|---|
| HU-20 Desacoplar: ventana sin menu ni cabecera, mismas funciones | E2-SC20 (accion y ViewBag), E2-SC22 (`_LayoutVentana` sin `_Menu`/Tutor/Notas; vista elige layout), mismo JS/vista; revision de `_LayoutVentana.cshtml`. Abrir ventana real: E2E pendiente | OK |
| HU-20 Recordar tamano y filtros | node: `claveAlmacen`, filtros ida y vuelta/invalidos/caducidad, `tamanoVentana`, `featuresVentana`; claves `sls_wa_sc_v1_{uid}_*` solo con uid valido y todo en try/catch (revision de `WA_Sin_Coordinar_Vista.js` 625-639). Persistencia real: E2E pendiente | OK |
| HU-20 Una sola ventana | Nombre fijo `slsSinCoordinar` (node `NOMBRE_VENTANA`, `featuresVentana` sin noopener). `window.open` real: E2E pendiente | OK (unitario) |
| HU-20 Permisos HU-02/HU-09 | E2-SC20 (sin ASIGNAR -> 403 `VistaSinPermisoResult`; con permiso -> vista), E2-SC21 (403 en la comprobacion) | OK |
| HU-21 Aviso en <= 1 min, lista no actualizada, ninguna accion sin sesion | E2-SC18/19 (401 JSON con cabecera, sin redireccion Forms), node `clasificarRespuesta`/`decidirComprobacion`, `CONEXION.sesionExpirada`, `tituloVentana`; temporizador 50 s + timeout 8 s < 60 s (revision); bloqueo de `ajaxPost` en `est.sesion==="expirada"` (revision) y 401 de servidor. 401 real tras Forms: E2E pendiente | OK |
| HU-21 Volver a entrar con filtros | E2-SC17 (anti open-redirect), E2-SC22 (`DestinoTrasLogin`, login con `txtReturnUrl`/`ReturnUrl:`), guardado en `filtros_principal`/`filtros_ventana` (node). E2E pendiente | OK |

## Revisiones especificas
- **Anti open-redirect:** `RetornoLogin.Resolver` exige tipo Interno, longitud <= 200, `/` inicial, rechaza `//`, `\`, `%`, `?`, `#`, controles y todo lo que no coincida exacto con la lista blanca; devuelve la cadena canonica del servidor. E2-SC17 cubre `//evil.com`, `/\evil.com`, URL absoluta, `?`, `#`, `..`, `%2F%2F`, CRLF, `javascript:` y 201 caracteres. Nueva prueba E2-QA: ni `Request.RawUrl` ni `Redirect(ReturnUrl)` crudo; GET y POST pasan por `DestinoTrasLogin`. OK.
- **Sin la cabecera `X-SLS-Sesion` el comportamiento no cambia:** `Decidir` devuelve `Seguir` (E2-SC18/19, incluido valor `AVISO` o distinto); el unico cambio sin cabecera es el GET no AJAX de las dos paginas, que ahora va al login con `ReturnUrl` en vez de la redireccion de Forms. `BaseController`, `Layout.js` y `main-bundle` sin cambios; el gancho de `Global.js` sin `SLS_Al401` redirige igual (node global-al401). OK.
- **Riesgo del prefiltro jQuery (verificado en `Scripts/jquery-3.7.1.js`):** los prefiltros corren en la linea 9391 y `jqXHR.fail(s.error)` se instala en la 9491, asi que el prefiltro puede reemplazar `s.error` a tiempo. `s.error` es la misma referencia que `$.ajaxSettings.error`, por lo que la comparacion `===` funciona. Limitacion: una llamada que pase su propio `error:` no se envuelve (la cubre el gancho de `Global.manejarError403` o `.fail`). Riesgo descartado; prueba permanente E2-QA.
- **localStorage por usuario:** clave con `uid` entero > 0, si no, no guarda ni lee; solo filtros, ids y medidas. OK.
- **Boton:** no se dibuja en la ventana (`@if (!ventana)`) y lleva `d-none d-md-inline-flex` (oculto en movil). Cubierto por E2-QA.
- **Novedades:** `Notas_Version.js` 2.18.0 con todos los puntos `para: ["Interno"]`, "Donde:" y sin terminos tecnicos (node notas); `Tutor.js` `NOVEDADES.Interno = '2026-12-v2180'` y su lista `CAMBIOS.Interno` actualizada. OK.

## Bugs encontrados
| # | Severidad | Archivo | Detalle | Estado |
|---|---|---|---|---|
| 1 | Mayor (rompia CI) | `Tests/WhatsAppBot/BotSinCoordinarTests.cs`, `Test_SC16_Novedades` | Buscaba la nota de la entrega 1 solo en la 1a o 2a posicion. Con la nota 2.18.0 encima queda 3a: SC16 fallaba (2539/1). Pasos: compilar y ejecutar la suite en la rama. Esperado: verde; obtenido: `[FAIL] SC16: la nota mas reciente trae en Nuevo el punto...` | **Corregido por QA** (localiza la nota que contiene el punto, sin depender de la posicion) |
| 2 | Menor | `README.md` | Conteo estimado 2497 | **Corregido por QA** a 2545 |
| 3 | Menor / observacion | `WA_Sin_Coordinar_Vista.js` `prefiltro` | Una peticion de la vista que pase `error:` propio no se envuelve; solo la cubre `SLS_Al401` via `.fail`/`manejarError403`. Hoy ninguna lo hace (revision) | Sin accion |

Tests que anadi: `Test_E2_QA_Estaticas` (5 aserciones: orden de jQuery, boton, cabecera y envoltorio del prefiltro, ReturnUrl sin uso crudo, 401 solo en `WhatsAppBotController` y `Layout.js` intacto) y el arreglo de SC16. No se toco codigo de produccion.

## Prueba E2E pendiente tras desplegar a development
1. `window.open` de la ventana aparte: sin menu, tamano y posicion recordados, mismos filtros tras cerrar y reabrir.
2. Pulsar de nuevo el boton con la ventana abierta: se enfoca y no se recarga (nota del modal intacta); aviso con bloqueador de ventanas emergentes.
3. 401 real tras Forms: cerrar sesion en otra pestana, aviso en <= 60 s en la principal y en la aparte, "Acciones" deshabilitado, "Iniciar sesion de nuevo" vuelve con filtros.
4. Iniciar sesion en otra pestana: recuperacion automatica; otro usuario: recarga; usuario sin ASIGNAR: 403.
5. `ReturnUrl=//evil.com`, `https://evil.com`, `/Acceso/Cerrar_Sesion` llevan al inicio de siempre.
6. Regresion: otra pantalla (Listas por ruta) con sesion cerrada se comporta como antes; `Layout.js` en la ventana restaura la direccion (D3).
7. Visual y accesibilidad (WCAG 2.1 AA, foco, 5 estados, aviso sticky, movil 768-991 px solo icono).

## Veredicto: **APROBADO**
Condicionado solo a la prueba E2E listada tras desplegar a development. Sin hallazgos bloqueantes en codigo de produccion.

## E2E en development (2.18.0, 13/12/2026)
Probado en development.slsrd.com con el navegador interno tras fusionar el PR #186:
- Botón «Abrir en ventana aparte» visible en la vista principal; con ventanas emergentes bloqueadas muestra el aviso «Su navegador bloqueó la ventana aparte…». OK.
- `/WhatsAppBot/Sin_Coordinar_Ventana`: sin menú ni botón; título con contadores «(2 · 1 vencida) Sin coordinar · SLS»; filtro guardado en `sls_wa_sc_v1_{uid}_filtros_ventana` y restaurado al recargar. OK.
- `Sin_Coordinar_Sesion`: 200 con sesión; 401 JSON `sesionExpirada` sin cookie y con `X-SLS-Sesion`; sin la cabecera → redirección al login (comportamiento global intacto). OK.
- `ReturnUrl=//evil.com` → campo vacío; ruta canónica → se conserva. OK.
- 401 simulado: aviso fijo con texto de la spec, estado «Sin actualizar · sesión expirada», «Actualizar» y acciones deshabilitadas, borde rojo, título «Sesión expirada…». Al volver la sesión, la vista se recarga sola con su ruta y filtros. OK.
- Hallazgo menor: la línea «Muestra los datos de las 10:14 p. m..» lleva doble punto cuando la hora termina en «p. m.».
- No probado: foco de una ventana ya abierta y tamaño/posición recordados (el navegador interno no abre ventanas emergentes desde clics automáticos).

## Fix doble punto en la hora (2.18.1)

Worktree `SLS-wt-165-fix`, rama `fix/165-hora-aviso-sesion`. Proyecto: [[Smart Logic Solutions]].

| Verificación | Resultado |
|---|---|
| MSBuild Debug (tras restore de paquetes) | OK, 0 errores |
| Exe de tests (csc como CI, 48 fuentes) | OK, 2547 aprobados, 0 fallidos (sin ajustar tests C#) |
| `node --test Tests/` | OK, 819 pass, 0 fail |
| `cerrarFrase`: "p. m." y "a. m." sin duplicar, "22:14" recibe punto, "" y null devuelven "" | OK (test nuevo en wa-sin-coordinar.test.js) |
| Otros textos con la hora | Único consumo: WA_Sin_Coordinar_Vista.js:789 (corregido). Línea 771 ("a las <hora>") no añade punto tras la hora: sin duplicado |

Bugs: ninguno. Veredicto: **APROBADO**
