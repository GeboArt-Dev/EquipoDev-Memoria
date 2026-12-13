---
tags: [Smart Logic Solutions, dev]
tipo: dev
proyecto: Smart Logic Solutions
feature: vista-seguimiento-ordenes-sin-coordinar
issue: 165
fecha: 2026-12-13
---

# Dev - Vista seguimiento ordenes sin coordinar (frontend)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR 016 §7.2 (F-1 a F-9) · UX de la misma feature. Worktree `SLS-wt-165`, rama `feat/165-vista-sin-coordinar` (sin commit).

## Entregado
| Tarea | Archivo |
|---|---|
| F-1 lógica pura UMD | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Sin_Coordinar.js` |
| F-2 vista, DOM, hub, modales | `Views/WhatsAppBot/Sin_Coordinar.cshtml`, `Js/WhatsAppBot/WA_Sin_Coordinar_Vista.js` |
| F-3 URLs `whatsapp_bot` | `Views/Shared/_ConfiguracionRutas.cshtml` |
| F-4 menú "Sin coordinar" | `Views/Shared/_Menu.cshtml` |
| F-5 estilos `wa-sc-*` | `CSS/WhatsAppBot/WhatsAppBot.css` |
| F-6 conflictos de Gestionar | `WA_Sin_Coordinar_Vista.js` + `WASinCoordinar.mensajeConflicto` |
| F-7 tarjeta del umbral (entregada) | `Js/WhatsAppBot/WA_Config_Por_Vencer.js`, `Views/WhatsAppBot/Configuracion_Bot.cshtml` |
| F-8 novedades 2.12.6 | `Js/Notas_Version.js`, `Js/Tutor.js` (`Interno: '2026-12-v2126'`) |
| F-9 pruebas node | `Tests/WhatsAppBot/wa-sin-coordinar.test.js`, `wa-config-por-vencer.test.js`, `Tests/Notas/notas-version.test.js` |
| Contrato | `Tests/WhatsAppBot/Fixtures/contrato_cliente_servidor.json` (`_externos`: lecturas nuevas del cliente) |

## Decisiones
- Sin librerías nuevas (Bootstrap 5, jQuery, DataTables, Font Awesome, SignalR 2.4.3 ya presentes). Sin gráficos: contadores en texto.
- El menú "Acciones" de cada fila usa `data-wa-sc="historial"` (no `data-wa-traza`) para devolver el foco al botón "Acciones" al cerrar el Historial; la factura y la pestaña "Gestionadas hoy" sí usan `data-wa-traza` (lo atiende `WAPanel`).
- El formulario de Completar datos reutiliza `WATraza.htmlFormDatos` con id `waScFormDatos` para no activar el submit global de `WA_Panel` (`#waFormDatos`).
- La vista define `puedeAsignar_Delivery`, `puedeModificar_Delivery`, `puedeConsultar_Delivery` y `esAdministrador_Bot` desde `ViewBag` (los usa `WAPanel` en el Historial).
- Hub `sinCoordinarHub` con `WAListas.crearTiempoReal` (anti-rebote 2 s, resincroniza al conectar y reconectar). Tick de 60 s solo recalcula en el cliente; con foco o menú abierto actualiza solo los textos visibles. Recarga al cambiar el día de RD.
- Reloj: `WASinCoordinar.relojServidor(AhoraUtc, recibido)`; el reloj del puesto no cuenta.
- Anuncios `aria-live`: como máximo uno cada 5 s, agrupados.
- Tras guardar el umbral se hace `location.reload()` (ADR 2.6, `ROWVERSION`).

## Contrato consumido (según ADR §5.3/§5.4)
`sinCoordinarListar` (GET, `{success,data}` PascalCase), `sinCoordinarToken` (`{token, expiraEl}`), `marcarGestionada` (`codigoId`, `nota`; `YA_GESTIONADA` usa `message` del servidor), `completarDatos` (sin cambios), `configPorVencer` (`{horas}`), `configPorVencerGuardar` (`horas`; `errores.horas`). `CelularE164` = 11 dígitos; `tel:+E164` y `https://wa.me/E164`.

## Pruebas
`node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot Tests/Mensajero Tests/Recogida Tests/Recepcion Tests/CierreCaja` -> 592 pruebas, 0 fallos. `node --check` de la vista OK. No se ejecutó MSBuild (lo hace backend).

## Pendientes / avisos
- No se pudo ejecutar `validar-nota.mjs` (el skill `release-notes` no está en esta máquina): las 3 líneas de 2.12.6 se revisaron a mano (108, 104 y 117 caracteres, con "Dónde:", sin términos prohibidos).
- Backend debe registrar en `CapaPresentacionAdmin.csproj`: `Views\WhatsAppBot\Sin_Coordinar.cshtml`, `Js\WhatsAppBot\WA_Sin_Coordinar.js`, `WA_Sin_Coordinar_Vista.js`, `WA_Config_Por_Vencer.js`.
- Verificación visual en development (2 puestos, móvil < 576 px, teclado) queda para QA: no se probó en navegador.
- El C# `Test_Notas` debe verificar el texto exacto del punto "nuevo" de 2.12.6; la nota incluye además un punto "mejorado" (umbral) y uno "corregido" (celular sin WhatsApp).
- `README.md` lo actualiza QA.
