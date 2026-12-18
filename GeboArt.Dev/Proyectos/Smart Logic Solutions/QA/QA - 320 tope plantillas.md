---
tags: [smart-logic-solutions, qa]
---
# QA - 320 tope plantillas (v2.33.11)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Ejecución: MSBuild Debug OK; DbMigrator validate OK (incluye 071); csc exactamente como el CI: **3451 aprobados, 0 fallidos** (16 líneas C320/131047 en verde, 10 casos C320 01-09 propios); node --test (misma lista del CI): **1390 pass, 0 fail** (incluye tope-plantillas-320.test.js).

| Criterio | Test asociado | Resultado |
|---|---|---|
| 1 Todo entrante registra/actualiza contacto | C320 04/05 + ProcesadorEntrada (ContactosWa) | OK |
| 2 Aviso exacto, una sola vez, sin insistir | C320 04 (texto M15 idéntico al pedido, verificado en código) | OK |
| 3 Teléfono en 5 formatos, normalizado 1+10, cruce y vinculación múltiple | C320 01/02/05 + verificación manual | OK |
| 4 <23 h texto normal, si no plantilla | C320 03/06/07/07b | OK |
| 5 131047 -> plantilla automática | C320 08 | OK |
| 6 Notificación Interno (usadas/quedan de 250/ahorradas) | C320 09 + tope-plantillas-320.test.js | OK |
| 7 Pruebas normalización, 23 h, 131047, varias órdenes | C320 01-08 | OK |
| Versión 2.33.11 (VERSION, Web.config), Notas_Version (Interno, sin llaves duplicadas), Tutor NOVEDADES, README | revisión + tests Notas | OK |
| Migración 071 idempotente + down con compuerta; test en csc del workflow | revisión + DbMigrator validate | OK |

Casos borde verificados a mano: 11 dígitos sin 1 -> sin teléfono (no se inventa); +34/+44 -> sin teléfono; "Orden 123456789012" -> sin teléfono; orden ya cargada (tieneOrdenActiva) -> solo registra contacto, sin aviso ni vinculación.

## Hallazgos (no bloqueantes)
- Baja: con dos teléfonos en un texto ("Pedro 809-123-4567 y 829-555-1234") se toma el primero y el nombre queda "Pedro y" (sobra la conjunción). Sin impacto funcional.
- Info: el aviso puede repetirse una vez si el cliente da después un teléfono distinto sin orden (regla DebeAvisarRegistro, intencional según comentario).

## Veredicto: **APROBADO**
