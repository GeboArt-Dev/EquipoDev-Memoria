---
tags: [smart-logic-solutions, dev]
---
# Dev - Cierre de caja diseño Stitch (issue 192, ADR 017)

Índice: [[Proyectos/Smart Logic Solutions/Inicio]]

Worktree: `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)\.claude\worktrees\agent-a44daec6e0ab4b675`, rama `feat/192-cierre-caja-stitch`, fast-forward a `origin/development` (v2.18.2). Sin commit ni push.

## Archivos tocados
- Vista: `CapaPresentacionAdmin/Views/Cierre_Caja/Cierre_Caja.cshtml` (reescrita: 3 pasos en pestañas, resumen fijo, modal de validación, barra y offcanvas móviles).
- JS: `Cierre_Caja.js`, `Cierre_Caja_Reglas.js`, `Cierre_Caja_Contador.js`, `Cierre_Caja_Retiro.js` (gancho `alCargarLista`).
- Novedades: `Notas_Version.js` (entrada 2.19.0, validada con `validar-nota.mjs`, 0 infracciones), `Tutor.js` (`Interno: '2026-12-v2190'`).
- README: registro de cambios v2.19.0 y sección 20 de decisiones de diseño.
- Tests: nuevo `Tests/CierreCaja/cierre-caja-stitch.test.js` (39); expectativas ajustadas en contador, conteo-ciego, pantalla, rediseno, resumen-ancho; `entorno.js` (`conBootstrap`); `Tests/Recepcion/cierre-fecha-recepcion.test.js` (E6, sin onclick); `Tests/Notas/notas-version.test.js` (ventana de 8 a 12 notas).
- No se tocó `VERSION`, `Web.config`, `.csproj` (sin archivos nuevos servidos), servidor, contratos ni BD.

## Resultados
- JS (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): 871 pass, 0 fail.
- MSBuild Debug (con restore de paquetes): exit 0.
- C# (WhatsAppUnitTests, incluye análisis Razor de vistas): 2547 aprobados, 0 fallidos.

## Desviaciones y criterios
- `aria-describedby="ccPasoNSub ccSecXEstado"` en las pestañas, literal al ADR (lectura duplicada posible).
- `#btnVerDesgloseOp`: texto fijo «Ver desglose» y `aria-label` estático (evita desajuste WCAG 2.5.3).
- Encabezado de operaciones `h3`; tras confirmar en caso `vista` el foco va a `#ccExisteTitulo`.
- `modern-web-guidance` (F0): solo consultas de búsqueda y legacy-scan al final; hallazgos menores (slice().sort, JSON clone) no aplicados por compatibilidad con el stack.

## Pendiente
- F9: revisión manual en navegador a 360/768/1280 px y con lector de pantalla (no realizada).
- QA Q3/Q4.
- Orden de entrega frente a #136 entrega 2 y número final de versión (2.19.0 propuesto) al fusionar.
- Confirmar «Conteo pendiente» (provisional) y «Total declarado».

## Correcciones de la revisión (R1 a R6)
- R2, desviación del ADR: se quita `aria-describedby="ccPasoNSub ccSecXEstado"` de las 3 pestañas `role=tab` porque repetía el nombre accesible (lectura doble). Sustituye a la desviación «literal al ADR» anotada arriba.
- R1: flag `valMostrada` (true en `shown.bs.modal` vía `Validacion_Mostrada`, false en `Validacion_Oculta`); guardas en `Validacion_Guardar`, `Validacion_Corregir` y `Abrir_Validacion` (`valAbierta`). Prueba T-REV1 con `hide` que no hace nada; el stub `conBootstrap` dispara `shown` al instante salvo `reg.diferirShown`.
- R3: README describe `Abrir_Validacion` como «Repinta la comparativa y el espejo de notas y abre la ventana de validación.»
- R4: la prueba de «Sin coordinar» afirma sus versiones históricas (2.16.2 y 2.12.6) en vez de una ventana posicional.
- R5: `valAbierta: false` y `valMostrada: false` declarados en G.
- R6: `Enfocar_Guardar` enfoca `#ccSec2Titulo` (ya con `tabindex="-1"`) si `#btnGuardarCierre` está desactivado.
- Resultados: JS 874 pass / 0 fail; MSBuild exit 0; C# 2547 / 0.
