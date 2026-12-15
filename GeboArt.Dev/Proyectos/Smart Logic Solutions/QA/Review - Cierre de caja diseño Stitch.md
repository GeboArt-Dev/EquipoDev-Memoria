---
tags: [smart-logic-solutions, review]
---
# Review - Cierre de caja diseño Stitch (issue #192, ADR 017)

Índice: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[ADR 017 - Cierre de caja diseño Stitch]] · Spec: [[Spec - Cierre de caja diseño Stitch]] · UX: [[UX - Cierre de caja diseño Stitch]] · Dev: [[Dev - Cierre de caja diseño Stitch]] · QA: [[QA - Cierre de caja diseño Stitch]]

Fecha: 13/12/2026. Worktree `agent-a44daec6e0ab4b675`, rama `feat/192-cierre-caja-stitch`, diff sin commit contra `origin/development` (v2.18.2).

## Veredicto: APROBADO (LISTO PARA MERGE)
0 bloqueantes, 3 menores, 3 sugerencias.

## Verificación ejecutada por el revisor
| Comprobación | Resultado |
|---|---|
| `node --test` (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | 871 pasan, 0 fallan |
| `Tests/bin/WhatsAppUnitTests.exe` (incluye el análisis Razor) | 2547 aprobadas, 0 fallidas |
| Ids retirados frente a referencias en JS y pruebas | Solo `ccSec1/4/6Estado` y `ccSec4/6Titulo` (según el ADR); sin referencias colgantes ni ids duplicados |
| Secretos y `.html()` sin escapar en lo añadido | Ninguno |

## Cumplimiento del ADR
- D1 solo frontend: sí.
- D2 ids `ccSecN` conservados; insignias solo en [2, 3, 5].
- D5 encadenado sin apilar: la ventana se abre solo si la confirmación tiene éxito; Guardar y Corregir se ejecutan en `hidden.bs.modal` (T-NOAPILA1-3, T-EQ ×4).
- D6 espejo de notas en los dos sentidos; `leerCampos` lee solo el campo del resumen.
- D7 «n / 500» con `R.largoObservacion`, la misma medida que `textoValido`.
- D9 gancho `alCargarLista`: se llama tanto si la lista carga como si falla.

## Seguridad
- XSS: el texto dinámico nuevo pasa por `esc()` o `.text()`.
- Conteo a ciegas: no aparece el esperado ni la diferencia en el DOM, `data-*` ni `aria-*`.
- No cambian el antiforgery (`postJson`) ni las llamadas AJAX.

## Hallazgos
| # | Severidad | Ubicación | Hallazgo | Corrección |
|---|---|---|---|---|
| R1 | Menor | `Js/Cierre_Caja/Cierre_Caja.js:1445-1510` | Bootstrap 5.3 ignora `Modal.hide()` durante la transición: un clic en Guardar o Corregir durante el fundido de entrada deja `valPendiente` guardado y luego «Cerrar» ejecuta la acción; reabrir durante el fundido de salida borra el `valPendiente`. | Flag `valMostrada` (true en `shown.bs.modal`, false en `Validacion_Oculta`); guardas en `Validacion_Guardar`, `Validacion_Corregir` y `Abrir_Validacion`; prueba con un stub de `hide` que no haga nada. |
| R2 | Menor | `Views/Cierre_Caja/Cierre_Caja.cshtml:155,162,169` | `aria-describedby` repite el nombre accesible de la pestaña: el lector lo lee dos veces. | Quitarlo de los 3 `role=tab` y anotar la desviación del ADR. |
| R3 | Menor | `README.md:829` | La descripción de `Abrir_Validacion` es incorrecta. | «Repinta la comparativa y el espejo de notas y abre la ventana de validación.» |
| R4 | Sugerencia | `Tests/Notas/notas-version.test.js:302` | La ventana posicional `slice(0, 12)` se romperá en cada versión. | Afirmar sobre la versión en lugar de la posición. |
| R5 | Sugerencia | `Js/Cierre_Caja/Cierre_Caja.js:57-59` | `valAbierta` no está declarado. | Añadir `valAbierta: false`. |
| R6 | Sugerencia | `Cierre_Caja.js`, `Despues_De_Conteo` | Si `#btnGuardarCierre` está desactivado, el foco se pierde. | Respaldo a `#ccSec2Titulo`. |

## Pendientes, que no dependen del código
- Q4 en el navegador (360/768/1280, lector de pantalla, pila de capas).
- Que el dueño confirme «Conteo pendiente» y «Total declarado».
- Orden frente a la entrega 2 del #136 (versión 2.19.0 o 2.20.0).

## Revalidación 13/12/2026
Veredicto: **APROBADO (LISTO PARA MERGE)**. Pruebas repetidas por el revisor: 874 de 874 en JS (CI) y 2547 aprobadas, 0 fallidas, en C# (exe compilado después de la última versión de la vista).

| # | Estado | Evidencia |
|---|---|---|
| R1 | Corregido | `valMostrada` (se pone a true en `Validacion_Mostrada`, desde `shown.bs.modal`) bloquea Guardar y Corregir durante la entrada; `valAbierta` impide reabrir durante la salida sin borrar `valPendiente`; los dos se ponen a false en `Validacion_Oculta`. T-REV1 prueba la transición con `diferirShown`. |
| R2 | Corregido | Las 3 pestañas ya no llevan `aria-describedby` (T-REV2). |
| R3 | Corregido | README: «Repinta la comparativa y el espejo de notas y abre la ventana de validación». |
| R4 | Corregido | Se mantienen las afirmaciones sobre las 2 notas y el punto Interno, y se fijan las versiones históricas 2.16.2 y 2.12.6, sin depender de la posición. |
| R5 | Corregido | `valAbierta: false` y `valMostrada: false` declarados. |
| R6 | Corregido | `Enfocar_Guardar`: si `#btnGuardarCierre` está desactivado, el foco va a `#ccSec2Titulo` (T-REV3). |

Sin regresiones. Detalle cosmético: «paso 2» en el texto de T-REV3 y en el comentario de `Enfocar_Guardar` debería decir «paso 1», y el comentario de «Guardar…» está encima de `Validacion_Mostrada`.
