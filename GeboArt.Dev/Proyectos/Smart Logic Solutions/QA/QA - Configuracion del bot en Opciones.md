---
tipo: qa
proyecto: Smart Logic Solutions
feature: configuracion-bot-en-opciones
fecha: 2026-12-09
tags: [smart-logic-solutions, qa]
---

# QA - Configuracion del bot en Opciones

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Configuracion del bot en Opciones|Spec]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 006 - Configuracion del bot en Opciones|ADR 006]]

Rama `feat/config-bot-opciones` (base v2.5.2, cambios sin commit). Versión objetivo 2.6.0 (feat).

## Veredicto: **APROBADO**

Sin bugs Bloqueantes ni Altos. Quedan 2 observaciones menores y una lista de comprobación manual en development.slsrd.com (la navegación AJAX, el foco y la consola no se pueden ejecutar en node/C#).

## Ejecución

| Suite | Resultado |
|---|---|
| `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot` | 276 pasan, 0 fallan (antes 266: +10) |
| MSBuild Debug `SLS_MVC.sln` | Compila, 0 errores (solo avisos previos CS0219/CS0649 de Tests) |
| Suite C# (`ci2.ps1`) | 1265 aprobados, 0 fallidos (antes 1226: +39), exit 0 |

Las vistas Razor no las compila MSBuild; se revisaron a mano (ver Razor).

## Tabla de verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| CA-01.1 entrada visible a admin | `_Menu.cshtml`: `@if (tipoUsuario == "Interno" && permisos.HOME_ADMINISTRATIVO)` justo tras Configuración, `fa-brands fa-whatsapp`, texto "Bot WhatsApp" (P4). C# `CfgPag-6` | OK |
| CA-01.2 0 elementos si no admin | Entrada dentro del `@if` de servidor (no CSS); `CfgPag-6` comprueba orden, condición y una sola aparición | OK |
| CA-01.3 `ajax-link` y activa | Clase `nav-link sub-link ajax-link`; `marcarMenu()` activa el enlace y despliega `#collapsePages`; node `wa-config-pagina` (marcado del menú). Verificación visual: manual | OK |
| CA-02.1 mismas 7 secciones | `htmlFormulario` intacto (+ `#waCfgAlertasPlantillas`); `htmlPagina` reutiliza ids `waCfgCuerpo/Ultima/Guardar/Live`; `wa-config.test.js` (Página) | OK |
| CA-02.2 guardar y validar igual | No cambia `guardar`/validación/endpoints; selectores migrados a `#waCfgPagina`; `wa-config.test.js` y `BotConfigFeriadosTests` en verde | OK |
| CA-02.3 Feriados modal | `asegurarFeriados`/`abrirFeriados` intactos; `limpiarRestos()` recrea el modal en cada carga, así `hidden.bs.modal` refresca "Feriados próximos" con la closure vigente. node `wa-config-pagina` (un solo `#waModalFeriados`) | OK |
| CA-02.4 concurrencia | Lógica de servidor y `htmlConcurrencia` sin cambios; `BotConfigFeriadosTests` en verde. Con 2 sesiones: manual | OK |
| CA-02.5 pausar/reanudar | `decidirPlantilla` intacto; ahora recarga plantillas, historial y avisos de la página (`cargarAlertasPagina`) | OK |
| CA-02.6 0 regresiones | 1265/0 C# y 276/0 JS; QAC-3 y `BotWebhookPanelTests` (enum) verdes | OK |
| CA-03.1 no admin sin contenido | `Configuracion_Bot` devuelve `VistaSinPermisoResult` (ViewResult `_SinPermiso`, 403, `TrySkipIisCustomErrors`); cuerpo sin datos. C# `CfgPag-3`, `CfgPag-5` (Interno no admin, Cliente, Delivery; 0 llamadas a repositorio) | OK |
| CA-03.2 endpoints 403 | `CfgPag-4`: los 11 endpoints de configuración/plantillas/feriados/historial/alertas devuelven 403 a no admin y los contadores de repo, notificador y worker quedan en 0 | OK |
| CA-03.3 sin sesión | `[ValidarSesion]` a nivel de clase (`WhatsAppBotController.cs:51`); `CfgPag-5` verifica GET y no anónima | OK |
| CA-04.1 Consulta sin botón ni modal | `CfgPag-7`: `_Home_A_Delivery_Consulta.cshtml` y los JS sin `waModalConfig` ni `data-wa-cfg="abrir"`; grep del repo: solo queda `$("#waModalConfig").remove()` de limpieza | OK |
| CA-04.2 Listas por ruta | `WA_Listas*.js` y `WA_Panel` sin cambios funcionales (solo `urlPlantillas`); `wa-listas.test.js` verde | OK |
| CA-04.3 aviso de pausa igual | `htmlAlertas` sin opciones produce el mismo texto; test `wa-alertas` (texto idéntico, botón `abrir-plantillas` como respaldo) | OK |
| CA-04.4 / P1 indicador | `montar()` crea `<a class="ajax-link wa-ind" id="waBotIndicador" href=configuracionPagina>` solo si `esAdministrador_Bot` y existe la ruta | OK |
| CA-05.1 Revisar plantillas | `WA_Panel` pasa `urlPlantillas`; `htmlAlertas` emite `a.ajax-link` con `?seccion=plantillas` y URL escapada (test `wa-alertas`); `montarPagina` lee `data-seccion` y llama `irAPlantillas` (también si la carga de plantillas falla) | OK |
| CA-05.2 carga directa = AJAX | `seccion` va en `data-seccion` desde el servidor (lista blanca) y no depende de `location`; `CfgPag-2` (`plantillas`, `PLANTILLAS`, `<script>`, vacío, null) | OK |
| CA-06.1/06.2 sin errores de consola | Código sin referencias rotas (grep); espera a jQuery por IIFE; lectura de consola: manual | OK (manual pendiente) |
| CA-06.3 sin duplicados tras 3 cargas | node `wa-config-pagina`: 3 ejecuciones + clic en guardar = 1 petición; `off(".waCfg")`, guarda única en `window.__waCfgGuardia` | OK |
| CA-07.1 nota Mejorado | `Notas_Version.js` 2.6.0, `mejorado`, `para: ["Interno"]`, "Dónde: Opciones > Bot WhatsApp" (P3); `Tests/Notas` y `Test_Notas*` verdes | OK |
| CA-07.2 clave aviso | `Tutor.js`: `Interno: '2026-12-v260'` | OK |
| CA-07.3 README | v2.6.0 en el registro de cambios y recuentos actualizados a 1265 C# y 276 JS (líneas 69, 210, 488). VERSION/Web.config sin tocar (los sube el CI) | OK |
| CA-07.4 tipo de commit | Pendiente del dueño: `feat(whatsapp-bot): ...` para el código; después `docs(...)`/`chore(...)` | OK (a aplicar al commitear) |
| P5 aviso en la página | `cargarAlertasPagina` filtra `PLANTILLA_PAUSA`, `sinBoton`, en `#waCfgAlertasPlantillas` antes de `#waCfgPlantillas` (test `htmlFormulario` y alertas) | OK |
| Antiforgery | `@Html.AntiForgeryToken()` en la vista (`CfgPag-8`); los POST siguen con `[ValidarAntiForgeryAjax]` | OK |
| Layout.js 403 | `mostrarErrorModulo(xhr)`: con 403 pinta `responseText` o el texto estándar; aplicado en clic y en `onpopstate`; otros errores conservan el aviso genérico | OK (probar en pantalla ajena: manual) |
| `.csproj` y CI | Dos vistas como `Content Include`; `BotConfigPaginaTests.cs` en la lista `csc` del workflow y `EjecutarPruebasBotConfigPagina()` en `WhatsAppUnitTests.cs` | OK |

## Revisión Razor (no compilada por MSBuild)

- `_SinPermiso.cshtml`: patrón `esAjax`/`Layout` idéntico a otras vistas, entidad `&oacute;`, sin código inválido.
- `WhatsAppBot/Configuracion_Bot.cshtml`: `@using CapaEntidad;`, `permisos` con el mismo patrón que `Home_Administrador`, `@((SessionHelper.GetTipo() == "Interno" && permisos.HOME_ADMINISTRATIVO).ToString().ToLower())` bien formado, `data-seccion="@seccion"` codificado por Razor, scripts en el orden del ADR, sin WA_Panel ni SignalR.
- `_Menu.cshtml`: `@if { <a> }` bien cerrado, usa `tipoUsuario` (`GetTipo`).
- `_ConfiguracionRutas.cshtml`: clave nueva con coma correcta.
- Riesgo residual: la única comprobación real de Razor es el despliegue; la lista manual lo cubre (paso 1).

## Bugs encontrados

Ninguno Bloqueante, Alto ni Medio.

| # | Severidad | Observación | Pasos | Esperado / obtenido |
|---|---|---|---|---|
| O-1 | Baja | La guarda de cambios sin guardar cubre clic en `ajax-link` y `beforeunload`, pero no el botón Atrás/Adelante del navegador (`onpopstate`) | Editar un campo, pulsar Atrás | Esperable aviso (UX 4.5.7); obtenido: navega sin aviso. El ADR §2.5 solo define clic y `beforeunload`, por lo que no incumple el ADR |
| O-2 | Baja | `htmlAlertas` conserva el botón `data-wa-cfg="abrir-plantillas"` cuando no recibe `urlPlantillas` ni `sinBoton`; ya no tiene manejador | Llamar `htmlAlertas` sin opciones | El botón no hace nada. En producción siempre se pasa `urlPlantillas` (`WA_Panel`), así que no es alcanzable hoy |

## Lista de comprobación manual (development.slsrd.com tras el despliegue)

1. Con un admin (Interno con `HOME_ADMINISTRATIVO`): el menú Opciones muestra "Bot WhatsApp" justo bajo Configuración, con icono de WhatsApp; la página carga sin errores (Razor compila).
2. Con un Interno no admin, un Cliente y un Delivery: la entrada no existe (ver código fuente de la página: 0 apariciones de `Configuracion_Bot`).
3. Pulsar la entrada: carga sin recarga completa y queda activa en el menú.
4. Pegar `/WhatsAppBot/Configuracion_Bot` con un no admin, en carga directa y desde un enlace guardado: se ve "No tienes permisos suficientes para realizar esta acción." con HTTP 403 y sin datos. Sin sesión: redirige al inicio de sesión.
5. Probar en otra pantalla que responda 403 (por ejemplo Dashboard sin permiso): muestra el mismo aviso en lugar de "Hubo un problema al cargar el módulo".
6. Las 7 secciones (Estado, Ventana, Rutas R1-R4, Feriados, Avanzadas, Plantillas, Historial) muestran los mismos valores que mostraba el modal; guardar un cambio válido crea una entrada en el historial con autor y fecha; un valor inválido muestra los mismos errores.
7. Feriados: agregar, editar y eliminar; al cerrar, "Feriados próximos" se actualiza y la página mantiene su posición. Repetir tras ir a otra entrada de Opciones y volver.
8. Concurrencia con 2 sesiones de admin: el segundo guardado sobre versión vieja se rechaza con el mensaje de siempre.
9. Pausar y reanudar una plantilla: cambia el estado, queda en el historial; con una plantilla en pausa, el aviso aparece arriba de Plantillas en la página.
10. Editar un campo y pulsar otra entrada del menú: pide "¿Descartar los cambios?"; con F5 o cerrar pestaña, aviso del navegador.
11. Volver a la página 3 veces desde otras entradas, guardar una vez: una sola petición POST en la pestaña Red y una sola entrada en el historial.
12. Inicio A > Entrega Domicilio > Consulta: no hay botón "Bot WhatsApp" ni `#waModalConfig` en el DOM; "Listas por ruta" funciona; el indicador "Envío automático" solo lo ve un admin y lleva a la página.
13. Con una plantilla en pausa, pulsar "Revisar plantillas" en la Consulta: abre la página con Plantillas en pantalla y el menú activo. Repetir pegando `?seccion=plantillas` y con F5: mismo resultado.
14. Consola del navegador sin errores en carga directa y en AJAX; navegar con teclado (foco visible, objetivos de 44 px) y comprobar contraste (WCAG 2.1 AA); revisar en móvil que la barra de guardado fija no tape el contenido.
15. Con `httpErrors` personalizados en IIS, comprobar que el 403 en carga directa conserva el cuerpo de `_SinPermiso`.
