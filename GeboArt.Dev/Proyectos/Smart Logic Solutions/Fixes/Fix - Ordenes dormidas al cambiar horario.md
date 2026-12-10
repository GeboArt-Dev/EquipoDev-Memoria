---
tags: [smart-logic-solutions, fix, qa]
---
# Fix - Ordenes dormidas al cambiar horario

[[Proyectos/Smart Logic Solutions/Inicio]] - relacionado: [[Fixes/Fix - Facturas API Delivery pendiente sin No aplica]]

Versión 2.9.1 (parche), rama `fix/wa-api-delivery-pendiente`. Veredicto QA del lote 024 + interruptores: **APROBADO**.

Causa: en producción una orden siguió dormida hasta las 10:30 tras mover el inicio a las 08:15 (PROXIMA_REVISION_UTC quedó fijada con el horario anterior).

## Alcance verificado
- Migración `024_despertar_ordenes_cambio_horario` (up/down) y casos `mssql_database/tests/024_..._casos.sql`: `sp_SLS_WA_Config_Guardar` despierta NUEVA/PROGRAMADA con revisión futura si cambian VENTANA_INICIO, RUTAS_SALIDA, MARGEN_ENVIO_MIN, CORTE_MIN o VENTANA_FIN.
- C# VP-13 / VP-14 (`Tests/WhatsAppBot/BotVentanaPruebaTests.cs`).
- CSS: los `form-switch` de Opciones > Bot WhatsApp se dibujan como interruptor (`WhatsAppBot.css`, `switch-css.test.js`).
- Notas_Version 2.9.1 (3 puntos corregidos), clave NOVEDADES Interno `2026-12-v291`, README.

## Verificación
| Verificación | Resultado |
|---|---|
| MSBuild Debug SLS_MVC.sln | OK, 0 errores |
| Suite C# (csc, como CI) | 1650 aprobadas / 0 fallidas |
| node --test Etiquetas, Notas, Liquidacion, WhatsAppBot | 359 / 0 |
| Diff cuerpo Config_Guardar 023 vs 024 | solo el cambio previsto: DECLARE @cambioHorario (+4 líneas) y UPDATE condicional (+4 líneas) |
| Cuerpo del down vs 023 | idéntico línea a línea |
| LocalDB `sls023_vh`: casos 023 antes de 024 | OK |
| 024 up, casos 024 | OK (C1 despierta PROGRAMADA; C2 sin cambio de horario no despierta nada; C3 ENTREGADA conserva su revisión) |
| Casos 023 con 024 aplicada | OK (despertar de la ventana de pruebas intacto) |
| 024 down; casos 024 (compuerta 51219 esperada); casos 023 | OK; down repetido: 51291; up repetido: sin error |
| 024 up de nuevo y casos 024 y 023 | OK ambos |
| Notas 2.9.1 | 97, 98 y 116 caracteres (<=120), todas con "Dónde:" |
| README | 1650 C# (líneas 69 y 217), 359 JS y entrada v2.9.1 con los 3 cambios: coinciden con lo ejecutado |

## Bugs
Ninguno bloqueante.
- Observación menor (no bloquea): la nota dice "pedidos programados"; el despertar también cubre NUEVA.
- Nota de proceso: los casos SQL traen `@BD_ESPERADA` con marcador; para ejecutarlos hay que sustituir solo la línea de la declaración (reemplazar también la comparación anula la guarda).

## Veredicto
**APROBADO**
