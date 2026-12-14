---
tags: [Smart Logic Solutions, qa]
tipo: qa
issue: 183
relacionado: 165
vuelta: 1
fecha: 2026-12-13
veredicto: RECHAZADO
---

# QA - Ajustes vista sin coordinar (issue #183, vuelta 1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 016 - Vista seguimiento ordenes sin coordinar|ADR 016]] · QA previo: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/QA - Vista seguimiento ordenes sin coordinar|QA - Vista seguimiento ordenes sin coordinar]]

Worktree `D:\GeboArt.Dev\SLS-wt-183`, rama `fix/183-sin-coordinar-ajustes` sobre development v2.16.2.

## Ejecución

| Comprobación | Resultado |
|---|---|
| `MSBuild SLS_MVC.sln /p:Configuration=Debug` | OK, 0 errores (5 proyectos) |
| Pruebas C# (pasos del CI: csc + `WhatsAppUnitTests.exe`) | **FALLA: 2482 aprobadas, 2 fallidas** (ver Bug 1) |
| `node --test Tests/` | OK, 737 de 737 |

## Tabla de verificación

| Criterio Gherkin (issue #183) | Test asociado | Resultado |
|---|---|---|
| 1. El menú Acciones se abre junto a su botón, sin saltos | `wa-sin-coordinar-ajustes-183.test.js` (animación solo `opacity` en `Layout.css` y `site-styles.min.css`, keyframes sin `transform`) + revisión de CSS | OK |
| 2. Ninguna opción queda tapada por el botón flotante | Mismo archivo (`#waScPagina .dropdown-menu` z-index 1060 > `.sls-ayuda-boton` 1040) | OK |
| 3. Datos que faltan sin coma final | `Test_SC06` caso `CLIENTE,CELULAR,` → `CLIENTE,CELULAR` | OK |
| 4. "Ya gestionada" con nombre y hora aunque el nombre tenga `\|` | `Test_SC11` caso `Ana\|B\|2026-12-13T14:05:00` (corte en la última barra) | OK |
| 5. Al salir de la vista se corta la conexión y no hay más peticiones | `wa-sin-coordinar-ajustes-183.test.js` (3 pruebas: `cargar`, `alCambiarEstado`, `partial-loaded`) | OK |
| 6. Tests en verde y novedades actualizadas | Suite C# completa | **FALLA** (Bug 1) |
| 6b. ADR refleja la regla `SIN_WHATSAPP` por submotivo | Revisión documental (§5.2 nota, bullets del frontend) | OK con observación (Obs. 2) |

## Revisión de CSS y Popper (puntos 1 y 2)

- **Causa original (confirmada):** `.dropdown-menu.show { animation: slideIn }` con keyframes que animan `transform: translateY(10px → 0)`. Popper posiciona el menú con `transform: translate(x, y)` en línea. Durante los 0,2 s de la animación el `transform` del keyframe prevalece sobre el de Popper y el menú se ve arriba a la izquierda y luego salta. El fix cambia la animación a `fadeInMenu` (solo `opacity`), así que Popper ya no se pisa. Aplicado en la fuente `Layout.css` y en el bundle `site-styles.min.css` (ambos con `.dropdown-menu.show{animation:.2s ease-out fadeInMenu}` y sin `slideIn`). `@keyframes slideIn` queda definido pero sin uso.
- **Strategy fixed:** `WA_Sin_Coordinar_Vista.js` crea el `Dropdown` con `popperConfig` `strategy: "fixed"`, de modo que el menú no queda recortado por el `overflow` de la tabla. El fix no interfiere: Popper sigue escribiendo `position`/`transform` y `data-popper-placement` en línea.
- **Z-index:** el dropdown de Bootstrap trae `z-index: 1000` (`Site.css`). El botón flotante `.sls-ayuda-boton` (`SLS_Modulos_Comunes.css`) es `position: fixed; z-index: 1040`. Con 1000 el botón tapaba el menú abierto hacia abajo. Con `#waScPagina .dropdown-menu { z-index: 1060 }` queda por encima del botón (1040), del backdrop (1050) y del modal (1055). No se encontró en `#layoutSidenav_content` ni en `#main-content` ningún `transform`, `isolation` ni `z-index` que cree un contexto de apilamiento que anule el 1060. El selector está acotado a `#waScPagina`, así que el resto de menús no cambia de capa.
- **Otros dropdowns del sitio:** la regla global solo cambia el keyframe. Posicionamiento, `z-index` y `data-popper-placement` no se alteran. Efecto colateral: todos los dropdowns pasan de "deslizar y aparecer" a "aparecer" (cosmético). Ninguno se rompe.
- **Limitación:** no se hizo verificación visual en navegador desde este rol (sin entorno desplegado). La conclusión se apoya en el análisis de CSS y en las pruebas estáticas. Se recomienda una prueba en development tras el despliegue.

## Revisión del punto 5

`cargar()` y `alCambiarEstado` comprueban `vivo()` y llaman a `detener()`. `partial-loaded.waScNav` corta la vista al terminar la navegación AJAX. `detener()` limpia tick y temporizadores, llama a `est.rt.detener()` (que invalida generación, temporizadores de recarga, reintento y renovación y cierra el hub), incrementa `est.peticion` y libera los eventos. Si se vuelve a entrar a la vista, la línea 21 detiene la instancia anterior. Sin hallazgos.

## Novedades y versión

- `Notas_Version.js`: nota `2.16.3` (corregido, `para: ["Interno"]`, "Dónde:", 108 caracteres, sin términos prohibidos). OK.
- `Tutor.js`: `NOVEDADES.Interno` pasa a `2026-12-v2163`. OK.
- `VERSION` y `Web.config` no se tocaron (2.16.2); el CI sube a 2.16.3. OK.
- Las pruebas JS nuevas no fijan el número de versión (buscan la nota por texto). OK.
- Obs. 1: la nota solo cubre los puntos 1 y 2; el punto 3 (coma final) es visible para el usuario y no está en la nota. Menor.

## Bugs encontrados

### Bug 1 (Alta, bloqueante, rol backend): `Test_SC16_Novedades` en C# falla y rompe el CI

- **Pasos:** compilar y ejecutar `Tests/WhatsAppUnitTests.exe` como en `.github/workflows/backend-iis-deploy.yml`.
- **Esperado:** 2484 de 2484 en verde (cifra que declara el README).
- **Obtenido:** `RESULTADOS QA: 2482 APROBADOS, 2 FALLIDOS`, código de salida 1, y el job del CI falla en `Build solution and run WhatsApp unit tests`.
  - `[FAIL] SC16: la nota mas reciente trae en Nuevo el punto de ordenes sin coordinar para Interno`. La prueba toma la primera nota (`NOTAS[0]`) y exige el punto en Nuevo. Ahora la primera es la 2.16.3, con `nuevo: []`.
  - `[FAIL] SC16: la clave NOVEDADES.Interno de Tutor.js cambio para mostrar el aviso de nuevo`. Exige `Interno: '2026-12-v2162'` y la clave ahora es `2026-12-v2163`.
- **Causa:** `Tests/WhatsAppBot/BotSinCoordinarTests.cs` (`Test_SC16_Novedades`, líneas ~499-510) no se actualizó. El equivalente JS (`notas-version.test.js`) sí. El fix de `BotSinCoordinarTests.cs` solo añadió los casos SC06 y SC11.
- **Corrección esperada:** en SC16, localizar la nota que contiene el punto (no la primera), comprobar que está entre las más recientes y aceptar la clave vigente `2026-12-v2163`. No fijar el número de versión. Revisar también que el conteo de pruebas del README (2484) siga cuadrando tras el cambio.
- **Severidad:** Alta. Bloquea el pipeline y el despliegue.

### Observaciones (no bloqueantes)

- **Obs. 2 (Baja, documentación, ADR 016):** la nota de §5.2 dice que `SIN_WHATSAPP` es solo `O.SUBMOTIVO = 'SIN_WHATSAPP'`. En la misma §5.2 la columna `SIN_WHATSAPP` de la lista sigue escrita con `ISNULL(C.SIN_WHATSAPP,0) | CASE ...`, y el primer bullet del frontend dice "`SLS_WA_CONVERSACION.SIN_WHATSAPP = 1` o `SUBMOTIVO`". El texto que prevalece está aclarado más abajo (el bullet [Probable] de la sección del frontend), pero el ADR conserva dos versiones. La migración 040 implementa solo `SUBMOTIVO`. Conviene alinear esas dos líneas. No afecta al código.
- **Obs. 3 (Baja):** el README ya trae el registro v2.16.3 y el conteo 2484, pero faltan los apartados `### 📦 Nuevas Capacidades y Cambios` y `### 🔧 Referencia Técnica de Funciones y Hooks`. Se completan al aprobar, no se añaden con la feature rechazada.

## Veredicto final

**RECHAZADO.** Los criterios 1 a 5 están cubiertos y OK. El criterio 6 ("tests en verde") falla: 2 pruebas C# de `Test_SC16_Novedades` rompen la suite del CI. Vuelve al paso 5 (backend-dev) para actualizar esas dos aserciones.
