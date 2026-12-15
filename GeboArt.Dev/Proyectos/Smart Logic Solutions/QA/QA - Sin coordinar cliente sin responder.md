---
tags: [smart-logic-solutions, qa]
---
# QA - Hotfix #212 Sin coordinar: cliente sin responder (v2.12.7)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Worktree hotfix-212 (base production 2.12.6), cambios sin commit.

## Ejecución
- JS (`node --test` con los directorios del workflow): 602 pasan, 0 fallan.
- C# (`Tests/bin/WhatsAppUnitTests.exe`, más reciente que las fuentes y los DLL): 2279 APROBADOS, 0 FALLIDOS (SC19 a SC23 incluidos).
- SQL: revisión manual; no se ejecutó contra ninguna base.

## Tabla de verificación
| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| 1. CONTACTANDO/EN_CONVERSACION con último bot >= N min y sin entrante posterior aparece con motivo "Cliente sin responder" | SC19 (WHERE de la 045), SC20 (constructor: Motivo/SinCoordUtc), JS motivo/filtro/textoDesde; revisión manual del SQL | OK |
| 2. Cliente respondió después, o no pasaron N min: no aparece | SC19 (entrante nulo o < ultimo bot; ultimo bot <= límite); revisión manual de NULLs | OK |
| 3. SIN_COORDINACION y gestionadas hoy sin cambios | SC16 relajado, SC20 (filas normales), contadores JS; tercer conjunto del SP idéntico a la 040 | OK |
| 4. N configurable 1..1440 (defecto 5), validación y auditoría | SC19 (columna, CHECK, SP con hist), SC21 (validador), SC22, SC23 (controlador), wa-config-sin-respuesta.test.js | OK |
| 5. Sin "Marcar como gestionada" | JS htmlAcciones; SP 040 ya responde 51207 si no es SIN_COORDINACION | OK |
| 6. Refresco ~60 s sin perder filtros | JS (cargar(silencioso) en alTick; sin esqueleto, sin solape, omite con menú abierto); aplicar() conserva est.filtros | OK |
| 7. Migración 045 repetible, con compuerta, down restaura 040 | SC19; el cuerpo del down es idéntico al de la 040; 045 libre (production llega a 040, development a 044) | OK |
| 8. Novedades 2.12.7, clave Tutor, README | Notas_Version.js (105 y 97 car., "Dónde:", Interno), Tutor.js `2026-12-v2127`, README (2279, registro); tests Notas incluidos en los JS | OK |

## Revisión manual del SQL
- NULLs: MAX sobre VALUES ignora NULL; si ambos son NULL, ULTIMO_BOT_UTC es NULL y la fila se excluye. ULTIMO_ENTRANTE_UTC NULL cuenta como sin respuesta (correcto). Un entrante igual al último bot cuenta como respondido (borde aceptable).
- Duplicados: es un único SELECT con OR sobre ESTADO_ORDEN, una fila por orden; no puede cumplir ambas ramas (estados excluyentes). TOP(@Max+1) se aplica una vez sobre el conjunto unido y ordenado, así que el truncado es consistente.
- Rendimiento: filtro por ESTADO_ORDEN con índice IX_SLS_WA_ORDEN_ESTADO, LEFT JOIN por PK a conversación, CROSS APPLY sobre 2 valores; razonable. El sondeo cada 60 s por usuario añade carga leve.
- Sin respuesta calculado con SYSUTCDATETIME, el mismo reloj que la cabecera.

## Bugs encontrados
Ninguno bloqueante.

Observaciones (severidad baja, no bloquean):
1. ORDER BY del SP usa COALESCE(SIN_COORD_UTC, ULTIMO_BOT_UTC): si una orden CONTACTANDO conserva un SIN_COORD_UTC viejo de un ciclo anterior, el orden SQL difiere del de la UI. Sin efecto visible: el servidor reordena en C# y fija SinCoordUtc = UltimoBotUtc para esas filas, pero el TOP(@Max+1) podría recortar con otro criterio solo si hay más de 1000 filas.
2. No hay tope de antigüedad: una orden CONTACTANDO abandonada permanece en la lista hasta que cambie de estado o el cliente responda. Es coherente con el criterio, pero conviene que el dueño lo sepa.
3. Los casos SQL manuales y la migración 045 no se probaron contra una base; queda como verificación en development antes de pasar a production.

## Veredicto
**APROBADO**
