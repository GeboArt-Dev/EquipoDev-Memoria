---
tipo: adr
proyecto: Smart Logic Solutions
feature: configuracion-bot-en-opciones
estado: aprobado
fecha: 2026-12-09
tags: [smart-logic-solutions, adr]
---

# ADR 006 - Configuracion del bot en Opciones

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Configuracion del bot en Opciones|Spec - Configuracion del bot en Opciones]] (APROBADA 09/12/2026, P1-P5) · Base: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005]] · [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Decisiones/Decision - Bot WhatsApp elecciones de implementacion|Decisiones del bot]] (#116: espera a `DOMContentLoaded` si jQuery no existe)

## 1. Contexto
Cubre HU-01 a HU-07. Solo cambia el lugar: reglas, endpoints JSON, validaciones y textos no cambian.
Estado verificado (base v2.5.1):
- [Seguro] Los 11 endpoints de configuración, plantillas, feriados, historial y alertas ya exigen administrador en el servidor: `PermisosPanelBot.Puede` devuelve `esAdministrador` (`CapaNegocio/WhatsAppBot/CN_WhatsAppBot.cs:59-70`) y cada acción responde `AccesoDenegado()` = 403 (`WhatsAppBotController.cs:270-373`). `[ValidarSesion]` en la clase redirige sin sesión (CA-03.3). No hace falta tocar permisos.
- [Seguro] `Configuracion` ya es la acción GET JSON y la prueba QAC-3 resuelve las URL con `typeof(WhatsAppBotController).GetMethod(nombre)` (`BotConfigFeriadosTests.cs:430`): una sobrecarga con el mismo nombre lanzaría `AmbiguousMatchException`.
- [Seguro] `WA_Config_Panel.enlazar()` hace `$(document).off(".waCfg")` antes de enlazar: volver a ejecutar el script no duplica manejadores delegados.
- [Seguro] `#waModalFeriados` se añade a `body` y sobrevive a la navegación AJAX; sus eventos `hidden.bs.modal` quedan ligados al cierre (closure) de la primera ejecución. [Probable] Tras volver a la página, cerrar Feriados no refresca "Feriados próximos" (fallo latente que la página nueva haría visible).
- [Seguro] `Layout.js` (`.ajax-link`) carga con `$('#main-content').load(url)` y hace `pushState` en el callback, es decir, después de ejecutar los scripts de la vista: la vista no puede leer `location` para saber la sección. Ante un error solo muestra "Hubo un problema al cargar el módulo".
- [Seguro] Ninguna página de Opciones restringe hoy la acción de página (solo el menú oculta la entrada). No existe vista estándar de "sin permiso"; el texto estándar del sistema es "No tienes permisos suficientes para realizar esta acción." (`Global.js:145`).

## 2. Decisión
1. **Ruta**: nueva acción `GET WhatsAppBot/Configuracion_Bot?seccion=plantillas` en `WhatsAppBotController` (sin controlador nuevo, sin colisión de nombre). Usa `Autorizado(AccionPanelBot.Configuracion, ...)`; no se añade valor al enum (la prueba `BotWebhookPanelTests.cs:363` recorre el enum completo).
2. **Rechazo (P2)**: si no es administrador, la acción devuelve la vista compartida nueva `Views/Shared/_SinPermiso.cshtml` con HTTP 403 (`Response.TrySkipIisCustomErrors = true`) y el texto estándar. En `Layout.js`, si el `.load` (clic o `onpopstate`) recibe 403, pinta `xhr.responseText` (o el mismo texto si viene vacío) en lugar del aviso genérico. El cuerpo no contiene datos de configuración.
3. **Vista** `Views/WhatsAppBot/Configuracion_Bot.cshtml` con el patrón `Layout = esAjax ? null : _Layout`, la bandera `var esAdministrador_Bot` (mismo criterio que `Home_Administrador.cshtml:26`), `WhatsAppBot.css` y un contenedor `<div id="waCfgPagina" data-seccion="@ViewBag.Seccion">`. `seccion` se valida en el servidor contra una lista blanca (`plantillas`; cualquier otro valor se convierte en vacío) y se emite como atributo, así funciona igual por F5 y por AJAX (CA-05.2).
4. **Reutilización**: `WA_Config.js` sustituye `htmlModal()` por `htmlPagina()`, con los mismos ids internos (`waCfgTitulo`, `waCfgCuerpo`, `waCfgUltima`, `waCfgGuardar`, `waCfgLive`) y una barra inferior fija con GUARDAR. `htmlFormulario` añade `<div id="waCfgAlertasPlantillas">` dentro de la sección Plantillas, antes de `#waCfgPlantillas` (P5). `WA_Config_Panel.js` cambia `abrir()` por `montarPagina()`: se ejecuta al cargar el script si existe `#waCfgPagina`. Los selectores `#waModalConfig ...` pasan a `#waCfgPagina ...`. El modal de Feriados se mantiene como modal.
5. **Navegación sin manejadores duplicados (CA-06.3)**: se mantiene `off(".waCfg")` y además: (a) al iniciar, si existe un `#waModalFeriados` anterior, se cierra, se ejecuta `dispose` y se quita del DOM antes de recrearlo; (b) la guarda de "¿Descartar los cambios?" (UX 4.5.7, antes en `hide.bs.modal`) pasa a un listener en fase de captura sobre `.ajax-link` y a `beforeunload`, registrados una sola vez mediante una referencia guardada en `window` que se retira antes de volver a añadirse; solo actúa si `#waCfgPagina` existe y `hayCambios()`.
6. **Carga de scripts**: en carga directa los scripts del cuerpo se ejecutan antes del `main-bundle` (jQuery): se mantiene el patrón IIFE con espera a `DOMContentLoaded` (decisión #116). En AJAX, jQuery ejecuta los `<script src>` en orden. Orden en la vista: `WA_Chips`, `WA_Alertas`, `WA_Config`, `WA_Feriados`, `WA_Config_Panel`. No se carga `WA_Panel` ni SignalR.
7. **Ir a Plantillas y marcar el menú**: tras pintar Plantillas, si `data-seccion="plantillas"` se reutiliza `irAPlantillas()` (foco y `scrollIntoView` en `#waCfgH5`). Al montar, la página marca como activa la entrada `a.ajax-link[href^=".../WhatsAppBot/Configuracion_Bot"]` del menú y despliega `#collapsePages` (CA-01.3 y CA-05.1, también cuando se llega desde el aviso).
8. **Aviso en la página (P5)**: `montarPagina` pide `alertas` (endpoint existente) y pinta en `#waCfgAlertasPlantillas` solo las de tipo `PLANTILLA_PAUSA`, con `WAAlertas.htmlAlertas(lista, { sinBoton: true })`. Se recarga después de pausar o reanudar.
9. **Consulta (HU-04, P1)**: `montar()` deja de crear el botón "Bot WhatsApp". El indicador pasa a ser `<a class="ajax-link wa-ind" id="waBotIndicador" href="{configuracionPagina}">Envío automático: activo/apagado</a>`, solo si `esAdministrador_Bot`, y no crea `#waModalConfig`. "Revisar plantillas" pasa de `data-wa-cfg="abrir-plantillas"` a `<a class="ajax-link ..." href="{configuracionPagina}?seccion=plantillas">`: `WA_Alertas` recibe `opciones.urlPlantillas`, que `WA_Panel` le pasa desde `API_URLS`.
10. **Menú (P4)**: en `_Menu.cshtml`, justo debajo de Configuración: `@if (tipoUsuario == "Interno" && permisos.HOME_ADMINISTRATIVO)` con `<a class="nav-link sub-link ajax-link" href="@Url.Action("Configuracion_Bot","WhatsAppBot")"><i class="fa-brands fa-whatsapp me-2"></i> Bot WhatsApp</a>`. Usa `GetTipo()` (igual que `EsAdministrador()`), no `GetTipoReal()`.
11. **Rutas**: `_ConfiguracionRutas.cshtml` añade `whatsapp_bot.configuracionPagina: '@Url.Action("Configuracion_Bot","WhatsAppBot")'`.

## 3. Stack visual y UI
Sin dependencias nuevas: Bootstrap 5, SweetAlert, Font Awesome (`fa-brands fa-whatsapp`, ya en uso) y `WhatsAppBot.css`. La página usa una tarjeta `card shadow-sm border-0` a ancho completo con las 7 secciones en una sola columna (el formulario ya es responsivo), barra de guardado `position: sticky; bottom: 0` y objetivos táctiles de 44 px (se añade `#waCfgPagina` a las reglas que hoy existen para `#waModalConfig`). No hay gráficos ni Bento Grid: es un formulario de configuración. No se autoriza ningún paquete nuevo.

## 4. Alternativas descartadas
- **Controlador nuevo `BotConfiguracionController`**: duplica `Autorizado`/`Usuario()` y los puntos de sustitución que usan las pruebas (`ControladorCfgPrueba`). Descartada.
- **Hash `#plantillas`**: el fragmento no llega al servidor y `pushState` se ejecuta después de los scripts de la vista, así que en AJAX la vista lee la URL anterior. Descartada en favor de `?seccion=` validado en el servidor.
- **Seguir abriendo el modal dentro de la página**: no cumple la decisión del dueño de "página propia" y mantiene el problema del foco y la pantalla completa en móvil. Descartada.
- **Valor nuevo `AccionPanelBot.ConfiguracionPagina`**: obliga a tocar las pruebas que recorren el enum y no aporta nada, porque la regla es la misma que `Configuracion`. Descartada.

## 5. Contratos
Endpoints JSON: **sin cambios** (ADR 005 §13.7, §13.8). Nuevo:

| Método | Ruta | Request | Respuesta | Errores |
|---|---|---|---|---|
| GET | `/WhatsAppBot/Configuracion_Bot` | query `seccion?: "plantillas"` (cualquier otro valor se ignora) | 200 `text/html`: vista con `#waCfgPagina[data-seccion]` (parcial si llega `X-Requested-With`) | 302 a `~/Acceso/Index` sin sesión · 403 `text/html` con la vista `_SinPermiso` si no es administrador |

`WA_Alertas.htmlAlertas(alertas, { primera?: bool, sinBoton?: bool, urlPlantillas?: string })`: con `urlPlantillas` el botón es un enlace `ajax-link` a `urlPlantillas + "?seccion=plantillas"`; con `sinBoton` no se pinta. La URL se escapa con `esc`. Sin esquema de datos ni migraciones.

## 6. Seguridad
Doble control: el menú no genera la entrada (CA-01.2) y la acción comprueba `EsAdministrador()` en el servidor (CA-03.1). Los endpoints ya están protegidos (403) y los POST mantienen `[ValidarAntiForgeryAjax]`. El token sale del `@Html.AntiForgeryToken()` del layout en carga directa; en AJAX, del que ya existe en la página (`Global.tokenAntiforgery()`). [Probable] La vista debe incluir `@Html.AntiForgeryToken()` por si el layout no lo emite: frontend-dev lo comprueba. `seccion` se filtra con lista blanca y nunca se refleja sin filtrar. Sin secretos nuevos.

## 7. Plan de implementación
**backend-dev**
1. `WhatsAppBotController.cs`: acción `Configuracion_Bot(string seccion)` (403 con `_SinPermiso` o la vista, `ViewBag.Seccion` en lista blanca). Resultado `VistaSinPermisoResult : ViewResult` que fija 403 y `TrySkipIisCustomErrors` (se puede probar sin `HttpContext`).
2. `Views/Shared/_SinPermiso.cshtml` (patrón `esAjax`, texto estándar) y `Views/WhatsAppBot/Configuracion_Bot.cshtml` (esqueleto, bandera, CSS y scripts en el orden de §2.6). Registrar las dos en `CapaPresentacionAdmin.csproj` (`Content Include`).
3. `_ConfiguracionRutas.cshtml`: `configuracionPagina`. `_Menu.cshtml`: entrada condicionada (§2.10).

**frontend-dev**
4. `Js/WhatsAppBot/WA_Config.js`: `htmlPagina()` en lugar de `htmlModal()` y `#waCfgAlertasPlantillas` en la sección Plantillas.
5. `Js/WhatsAppBot/WA_Config_Panel.js`: `montarPagina`, selectores `#waCfgPagina`, limpieza de `#waModalFeriados`, guarda de salida única, marcado del menú, ir a Plantillas, aviso P5; `montar()` solo crea el indicador enlace (P1); eliminar `abrir`, `asegurarModal` y el enlace `abrir-plantillas`.
6. `Js/WhatsAppBot/WA_Alertas.js` (`urlPlantillas`, `sinBoton`) y `WA_Panel.js` (pasa `urlPlantillas`).
7. `Js/Layout.js`: 403 en `.load` (clic y `onpopstate`) muestra la respuesta o el texto estándar.
8. `CSS/WhatsAppBot/WhatsAppBot.css`: `#waCfgPagina` en las reglas de 44 px y foco, y la barra fija. Accesibilidad WCAG 2.1 AA: `h1` de página "Bot WhatsApp", `role=status` en `#waCfgLive` y foco visible.
9. Novedades: entrada "Mejorado" en `Js/Notas_Version.js` ("La configuración del bot de WhatsApp ahora está en el menú. Dónde: Opciones > Bot WhatsApp", `para: ["Interno"]`, P3) y clave `NOVEDADES.Interno` en `Js/Tutor.js` (`'2026-12-v260'`).

**qa-engineer**
10. Pruebas de §8, `README.md` (versión 2.6.0, registro de cambios y número de pruebas) y JSDoc de `montarPagina` y `htmlAlertas`. Commit de la funcionalidad: `feat(whatsapp-bot): configuracion del bot en Opciones`. Los ajustes posteriores que solo toquen novedades, README o pruebas van como `docs(...)`/`chore(...)`. `git pull --tags` antes de empezar.

## 8. Plan de pruebas
**C#**: nuevo `Tests/WhatsAppBot/BotConfigPaginaTests.cs`, añadido a la lista de `csc` de `.github/workflows/backend-iis-deploy.yml`.
- Administrador → `ViewResult` "Configuracion_Bot"; `seccion` = `plantillas`, `PLANTILLAS`, `<script>` y vacío → `ViewBag.Seccion` ∈ {"plantillas", ""}.
- No administrador (Interno sin `HOME_ADMINISTRATIVO`, Cliente, Delivery) → `VistaSinPermisoResult` 403, sin llamadas al repositorio.
- Por cada endpoint de configuración, plantillas, feriados, historial y alertas: un no administrador recibe 403 y los contadores del repositorio espía y del notificador quedan en 0 (CA-03.2).
- Fuentes: `_Menu.cshtml` contiene la entrada dentro de `@if (... HOME_ADMINISTRATIVO)`, después de Configuración y con `fa-whatsapp`; `_Home_A_Delivery_Consulta.cshtml` y los JS no contienen `waModalConfig` ni `data-wa-cfg="abrir"`; la vista nueva está en el `.csproj`; QAC-3 sigue en verde con `configuracionPagina`.

**Node** (`Tests/WhatsAppBot/*.test.js`):
- `wa-config.test.js`: el test "Modal" pasa a "Página" (`htmlPagina` con `waCfgGuardar` deshabilitado y sin `modal`); `htmlFormulario` contiene `waCfgAlertasPlantillas` antes de `waCfgPlantillas`.
- `wa-alertas.test.js`: con `urlPlantillas` se genera `a.ajax-link` con `?seccion=plantillas` y la URL escapada; con `sinBoton` hay 0 botones; sin opciones, el texto del aviso es idéntico (CA-04.3).
- Nuevo `wa-config-pagina.test.js` (jsdom o stub de jQuery como en `carga-jquery-diferida`): ejecutar el script 3 veces y luego un clic en guardar produce 1 petición (CA-06.3); un solo `#waModalFeriados`; marcado del menú; `data-seccion` llama a `irAPlantillas`.
- Novedades: `Tests/Notas` y `Test_Notas*` sin fijar la versión.

**QA manual**: lista de 10 comprobaciones (7 secciones, feriados, concurrencia con 2 sesiones, historial), consola sin errores en F5 y en AJAX, enlace pegado por un no administrador → "No tienes permisos suficientes...".

## 9. Riesgos y consecuencias
- [+] Configuración global fuera de la Consulta. Un solo punto de entrada con doble control. Corrige el fallo latente de Feriados tras navegar.
- [−] El cambio en `Layout.js` (403) afecta a todas las pantallas que devuelven 403 a un `.load` (por ejemplo, Dashboard). [Probable] Es una mejora, pero QA debe probar una pantalla ajena.
- [−] Se pierde la apertura rápida desde la Consulta: el administrador navega (mitigado por el indicador enlace y "Revisar plantillas").
- [Especulando] Si IIS tiene `httpErrors` personalizados para 403, puede sustituir el cuerpo en carga directa: `TrySkipIisCustomErrors` lo evita. Se verifica en el entorno de pruebas.
- [−] Desaparece la API pública `WAConfigPanel.abrir`: no la consume ningún otro módulo según el `grep` del repositorio.

ADR listo para aprobación del dueño.

## Aprobación del dueño (09/12/2026)

APROBADO, incluidos los tres puntos: aviso estándar de "sin permiso" en Layout.js para cualquier módulo con 403, eliminación de la ventana rápida de configuración en la Consulta y control en el servidor como patrón nuevo de Opciones.
