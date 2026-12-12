---
tags: [Smart Logic Solutions, fix]
---
# Fix - Avisos plantillas en pausa

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] - issue #114, rama `fix/114-avisos-plantillas-pausa` (commits 704c902 y merge 6cfafa8, PR #126 hacia development; versión prevista v2.11.10, porque #116 ocupó la v2.11.9).

## Síntoma
En la Consulta de Entrega Domicilio aparecen avisos amarillos "Plantilla en pausa" de `delivery_coordination_first` y `delivery_coordination_reminder`, fijos (sin cerrar) y de plantillas que ya no se usan (Pendiente de eliminar en Meta; las `_v2` están En uso).

## Causa raíz
- `sp_SLS_WA_Alertas_Listar` (migración 025) emite un `PLANTILLA_PAUSA` por cada plantilla con pausa, sin mirar si el bot aún la usa.
- `CN_WhatsAppBot.AlertasAsync` devolvía esa lista tal cual; la lógica "En uso" (`SelectorPlantilla`) y el estado en Meta solo se aplicaban en `PlantillasAsync`.
- `WA_Alertas.htmlAlertas` no tenía botón de cierre ni memoria de descarte.

## Corrección (parche mínimo, sin migración)
- `SelectorPlantilla.FiltrarAlertasPausa` (regla final tras revisión): se omite el aviso solo si la plantilla está PENDING_DELETION (o DELETED) en Meta, o si otra plantilla del mismo paso está En uso. Una plantilla PENDING o REJECTED que es la única de su paso sigue avisando. Plantillas desconocidas y otros avisos no se tocan.
- `CN_WhatsAppBot.AlertasAsync`: la lectura de plantillas va en try/catch; si falla o lanza una excepción, devuelve los avisos completos (no se pierden CALIDAD, SIN_ENVIO_POSIBLE, etc.).
- `WA_Alertas.js`: botón de cerrar solo en avisos de plantilla en pausa; descarte en `localStorage` con clave plantilla + fecha de pausa (`Desde`); vuelve si cambia la fecha; al pintar se limpian las claves de descarte que ya no corresponden a ningún aviso actual (tolerante a fallos). Handlers en `WA_Panel.js` y `WA_Config_Panel.js` (`cerrarAlerta`): el foco pasa al siguiente botón de cerrar o al contenedor (`#waAlertas`, `#waCfgAlertasPlantillas`, con `tabindex="-1"`).
- Novedad interna en `Notas_Version.js` (Dónde: Entrega Domicilio y Opciones > Bot WhatsApp > Plantillas) y clave `2026-12-v21110` en `Tutor.js`; el test de `wa-primer-aviso-rapido` ya no fija la clave; README actualizado.

## Pruebas
- Desarrollo: `Test_Alertas_Pausa_Solo_Plantillas_En_Uso` (incluye excepción al leer plantillas) y pruebas nuevas en `wa-alertas.test.js` (cierre, descarte, limpieza de claves).
- QA: `Test_Alertas_Pausa_Casos_Limite_QA114` (ajustada a la regla final: REJECTED/PENDING única avisa; con otra en uso no) y `wa-alertas-qa114.test.js`.
- Resultado: 1982 C# y 430 JS en verde; tras fusionar development, 2001 C# y 446 JS (los tests de la clave de novedades aceptan patch de dos cifras); compilación Debug sin errores.

## Limitación conocida
La fecha de descarte es `ACTUALIZADO_UTC` de la plantilla: si otra acción la actualiza (p. ej. comprobar en Meta), el aviso puede reaparecer una vez.
