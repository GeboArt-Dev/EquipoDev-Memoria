---
tags: [smart-logic-solutions, review]
---
# Review - 214 celulares internacionales

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] - fix: [[Proyectos/Smart Logic Solutions/Fixes/Fix - 214 celulares internacionales]]
Veredicto del reviewer: CAMBIOS REQUERIDOS (1 bloqueante, 2 mayores, 3 menores). Todos corregidos en la misma rama, sin commit.

| # | Severidad | Hallazgo | Correccion |
|---|---|---|---|
| 1 | Bloqueante | `SinCoordinar.cs` (`E164Valido`) y `WA_Sin_Coordinar.js` (`E164`) solo aceptaban NANP: un 351939213660 quedaba "Celular no valido" y sin Contactar; `slice(1)` fijo en tabla y modal rompia el numero. | Regex `^(1[2-9]\d{9}\|[2-9]\d{7,14})` (C# con `\z`). Helper `numeroDeE164` (NANP sin el 1; internacional con `+`) usado en `WA_Sin_Coordinar.js` y `WA_Sin_Coordinar_Vista.js`. Pruebas C# `Cel214 11` y JS `celulares-sin-coordinar-214.test.js`; el caso `8095551234` del test viejo de enlacesContacto ya es E.164 valido de 10 digitos y se quito de los invalidos. |
| 2 | Mayor | `Mensajero.js` armaba `tel:` con `replace(/\D/g,'')` y perdia el `+`. | `replace(/[^\d+]/g,'')` (`tel:+351...`). No hay otros `tel:` ni `wa.me` que quiten el prefijo (el de Sin coordinar ya usa `+`/E.164). Prueba JS. |
| 3 | Mayor | Rama atrasada respecto de origin/development (#212: migracion 045, nota 2.20.6, README, BotWebhookPanelTests). | Stash etiquetado, fast-forward a origin/development, apply y resolucion de conflictos: nota 2.20.6, migracion 045 y sus tests intactas; nuestra nota queda 2.20.8 y NOVEDADES v2208 (Cliente e Interno); README con v2.20.8 y conteo real (C# 2759, JS 1000). Stash borrado por etiqueta. |
| 4 | Menor | Comentario del `046...down.sql` decia "no hace nada" y hace THROW 51431; el down no era copia exacta de la 019 (faltaba `DECLARE @i INT = 1;`). | Comentario corregido y cuerpo identico al de la 019 (verificado con diff y ejecutado). |
| 5 | Menor | `formatTelefono` (Global.js) y `formatoCelular` (WA_Traza.js) reformateaban valores con `+` (p. ej. +5078123456 salia 507-812-3456). | Si empieza por `+` se devuelve tal cual. Prueba con +5078123456. |
| 6 | Menor | Faltaba el script manual de casos SQL. | `mssql_database/tests/046_celulares_internacionales_casos.sql` (@BD_ESPERADA, 38 casos RD/NANP/internacionales/invalidos/tab-CR-LF, sin escribir datos). Ejecutado en LocalDB: OK 38; up, down y up de nuevo tambien. |

Verificacion final: MSBuild Debug 0 errores; tests C# del CI 2759/2759; node --test 1000/1000; DbMigrator validate OK.

## Segunda revisión
- Los 6 hallazgos de la primera revisión están corregidos.
- La regex `^(1[2-9]\d{9}|[2-9]\d{7,14})` se acepta.
- Hallazgo menor: faltaban casos inválidos en el test de `enlacesContacto` (`0351939213660` y `1234567`); ya añadidos y corregidos.
- La versión queda en 2.20.8 porque #213 se fusiona antes con la 2.20.7. Si se fusiona después, hay que renumerar a 2.20.7.
