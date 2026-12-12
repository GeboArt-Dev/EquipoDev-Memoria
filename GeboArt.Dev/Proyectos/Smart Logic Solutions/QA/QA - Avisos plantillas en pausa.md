---
tags: [Smart Logic Solutions, qa]
---
# QA - Avisos plantillas en pausa

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] - Fix: [[Fixes/Fix - Avisos plantillas en pausa]] - issue #114, rama `fix/114-avisos-plantillas-pausa` (sin commit).

## Ejecucion
- Compilacion `SLS_MVC.sln` Debug: OK, 0 errores.
- C# (csc Roslyn con los mismos archivos del workflow): **1980 aprobados, 0 fallidos** (1975 del dev + 5 asserts de QA).
- JS (`node --test` con las mismas carpetas del workflow): **428 aprobados, 0 fallidos** (423 del dev + 5 de QA).
- Tests de QA agregados (solo en `Tests/`): `Test_Alertas_Pausa_Casos_Limite_QA114` en `BotPlantillasSiNoTests.cs` y `Tests/WhatsAppBot/wa-alertas-qa114.test.js`.

## Verificacion
| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| 1. Pausada reemplazada por "En uso" del mismo paso, o no permitida por Meta (pendiente de eliminar / rechazada) no avisa | `Test_Alertas_Pausa_Solo_Plantillas_En_Uso` (v1 vs v2, PENDING_DELETION); QA: rechazada, y 2 pausadas + 1 en uso | OK |
| 2. Pausada que sigue en uso / sin reemplazo avisa | mismo test (`unica_t4`, `first_v2` pausada); QA: 2 pausadas del mismo paso sin ninguna en uso avisan las dos | OK |
| 3. Otros tipos y desconocidas intactos; si falla la lectura, avisos completos | mismo test (`desconocida`, CALIDAD, lectura nula); QA: detalle nulo, UMBRAL_BAJAS, y sin avisos de pausa no se leen plantillas | OK |
| 4a. Boton de cerrar solo en avisos de pausa; descarte por plantilla+fecha; vuelve si cambia la fecha | `wa-alertas.test.js` (3 nuevos); QA: clave con caracteres raros, fecha null, un cierre no oculta otro, clave ajena al prefijo rechazada | OK |
| 4b. Tolera localStorage roto | `Si el almacenamiento falla el aviso se muestra igual` | OK |
| 4c. Funciona en Consulta y en pantalla de plantillas | QA: cableado estatico de `#waAlertas` (WA_Panel.js) y `#waCfgAlertasPlantillas` (WA_Config_Panel.js); sin prueba de navegador | OK (estatico) |
| 5. Novedades coherentes con AGENTS.md; tests sin fijar version | `Notas_Version.js` 2.11.9 (Interno, "Dónde:", <120 car.), `Tutor.js` clave `2026-12-v2119`, README; tests de notas en verde y sin version fija | OK (ver H-2) |

## Visual / accesibilidad (cambio acotado)
Boton `btn-close` con `aria-label="Cerrar aviso"` y objetivo tactil `wa-btn-44`; los avisos mantienen `role` alert/status. No hay pantallas analiticas nuevas; la prueba visual en navegador no se ejecuto.

## Casos limite revisados
- XSS: nombre `"><img onerror=...>` queda escapado en el atributo `data-wa-alerta-cerrar` (sin `<`, `>` ni comillas sueltas).
- `descartar` solo escribe claves con prefijo `sls:wa-alerta-cerrada:` (no toca otras claves de localStorage).
- Varias pausadas del mismo paso: si hay una "En uso" ninguna avisa; si no la hay, todas avisan.

## Hallazgos (sin bloqueantes)
- H-1 (Menor): si el nombre de la plantilla contiene `:` el filtro parte el detalle en el primer `:`; los nombres de Meta solo admiten minusculas, digitos y guion bajo, por lo que no aplica hoy.
- H-2 (Menor): el README cambio retroactivamente la entrada v2.11.8 ("1969 de C# y 420 de JS" a "1975 de C# y 420 de JS") y las cifras de v2.11.9 (1975/423) quedan 5 y 5 por debajo tras los tests de QA (ahora 1980 C# y 428 JS, ya que el CI cuenta 1980). Ajustar README (linea "La suite contiene", paso de CI y registro) antes del commit; no afecta a la lógica.
- H-3 (Menor): la nota "Dónde:" cita solo la Consulta; el cierre tambien existe en la pantalla de plantillas.
- H-4 (Info, limitacion ya documentada): la fecha de descarte es `ACTUALIZADO_UTC`; una actualizacion de la plantilla puede hacer reaparecer el aviso una vez.
- Pendiente manual: probar en navegador (/Home/Home_Administrador y Opciones > Plantillas) que el boton cierra y persiste tras recargar.

## Veredicto final
**APROBADO**
