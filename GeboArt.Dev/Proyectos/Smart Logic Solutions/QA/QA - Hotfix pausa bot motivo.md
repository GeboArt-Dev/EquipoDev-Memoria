---
tags: [smart-logic-solutions, qa]
---
# QA - Hotfix pausa bot motivo

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama `fix/pausa-bot-motivo` (worktree `D:\GeboArt.Dev\SLS-hotfix-pausa-bot`, base `origin/production` ab30740, VERSION 2.12.2). Fecha: 2026-12-13.

## Alcance verificado
- `git diff origin/production`: 4 archivos modificados + 1 test nuevo sin seguimiento; nada de development.
  - `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Listas_Ruta.js` (+2/-1)
  - `CapaPresentacionAdmin/Js/Notas_Version.js` (nota 2.12.3, Interno, Corregido)
  - `CapaPresentacionAdmin/Js/Tutor.js:8` (`Interno: '2026-12-v2123'`)
  - `README.md` (entrada v2.12.3)
  - `Tests/WhatsAppBot/wa-listas-pausa-foco.test.js` (nuevo)
- `packages/` ignorada por git; `git status` limpio salvo lo anterior.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| El modal "Listas por ruta" se abre con `{ focus: false }` (el SweetAlert de pausar recibe foco) | `wa-listas-pausa-foco.test.js` caso 1 | OK |
| Pausar sigue pidiendo motivo con SweetAlert tipo input | `wa-listas-pausa-foco.test.js` caso 2 | OK |
| El test de regresión falla sin el fix | Revertir `WA_Listas_Ruta.js` a `origin/production`: caso 1 FALLA, caso 2 pasa; restaurado | OK |
| La instancia se crea por primera vez con las opciones | Revisión estática (abajo) | OK |
| Notas/versión coherentes tras el bump del CI | Tests de notas + simulación del script | OK |
| Clave NOVEDADES válida para las regex de los tests | C# y JS en verde | OK |

## Ejecución de la suite
- `node --test` con los mismos globs del CI (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja): 544 pasan, 0 fallan.
- MSBuild `SLS_MVC.sln /p:Configuration=Debug`: compila sin errores.
- Tests C# (`WhatsAppUnitTests.exe` compilado con los 38 archivos de la lista del CI, ejecutado desde `Tests/bin`, luego eliminada): 2078 APROBADOS, 0 FALLIDOS.

## Instancia del modal (getOrCreateInstance)
- `#waModalListas` solo se crea en `WA_Listas.js:75` (`htmlModal`) y `WA_Listas_Ruta.js:124-128` (`asegurarModal`), con `tabindex="-1"` y sin `data-bs-toggle` ni `data-bs-target` ni `data-bs-focus`.
- La única llamada que crea la instancia es `WA_Listas_Ruta.js:151`. `cerrarParaTraza` (l.158-162) usa `getInstance(...).hide()`; `WA_Panel.js` no instancia este modal. Al reabrir tras el historial se reutiliza la instancia ya creada con `focus:false`.

## Versiones (scripts/bump-version.ps1 + workflow)
- El workflow ejecuta `bump-version.ps1 -Apply -Push` al hacer push a la rama desplegada.
- `git describe --tags --abbrev=0` desde production devuelve `v2.12.2`. Los tags v2.13 a v2.15.1 no son alcanzables desde production y no cuentan.
- `VERSION` 2.12.2 es igual al último tag, así que se aplica el caso C (cálculo automático). Un commit `fix:` en `v2.12.2..HEAD` da parche y el resultado es **2.12.3**. El tag `v2.12.3` no existe en el remoto.
- Coincide con la nota 2.12.3 de `Notas_Version.js` y del README.
- Los tests de notas no fijan versión. `Test_Notas003` solo exige que VERSION sea SemVer y coincida con `Web.config`. Las pruebas pasan antes del bump (VERSION 2.12.2, nota vigente 2.12.2) y pasarán después (2.12.3, la nota 2.12.3 es la vigente).
- Condición: el script solo mira asuntos de commit. Con merge normal el commit `fix:` de la rama queda en el rango. Con squash, el título del PR debe empezar por `fix:`. Si no, el bump es `none` y la nota 2.12.3 quedaría sin versión.

## Cobertura de Tutor/NOVEDADES
- `Interno: '2026-12-v2123'` cumple las regex de `BotWebhookPanelTests.cs:710` (`2\d{3,}`), `Liquidacion/pago-liquidacion-gestion.test.js:137` (`2\d{2,}`) y `WhatsAppUnitTests.cs:2960` y `3120` (cambió respecto de la clave anterior). Todos en verde.

## Bugs / hallazgos
Ningún bug bloqueante en el código.

| # | Severidad | Hallazgo |
|---|---|---|
| 1 | Menor (observación) | Con `focus:false` el modal pierde la retención de foco con Tab (WCAG 2.4.3/2.1.2 recomendable). Hay precedente en `WA_Panel.js:290` y `WA_Config_Panel.js:392`, y el `shown.bs.modal` enfoca el título (`WA_Listas_Ruta.js:128`). Se acepta. |
| 2 | Proceso (a decidir por el dueño) | La rama sale de production y el PR iría a production, lo que contradice la regla "a production solo PR con head development". Requiere autorización explícita del dueño por la urgencia. |
| 3 | Proceso | Al integrar development en production habrá conflictos en `VERSION`, `Web.config` (AppVersion), `Notas_Version.js`, `Tutor.js` y `README.md`: development ya está en 2.15.1 y la nota 2.12.3 queda fuera de orden. Hay que portar el fix y la nota a development. |
| 4 | Limitación de QA | El comportamiento real (escribir en el input y pulsar "Sí, pausar") no se probó en navegador: sin staging ni navegador en este entorno. La cobertura es estática (regex) y la regresión se confirmó revirtiendo el archivo. Probar en staging tras el despliegue. |

## Veredicto final
**APROBADO** (con las condiciones 2, 3 y 4 anotadas para el dueño y el orquestador).
