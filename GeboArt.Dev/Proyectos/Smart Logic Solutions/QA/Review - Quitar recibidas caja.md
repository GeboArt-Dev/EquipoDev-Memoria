---
tags: [SLS, review]
issue: 145
fecha: 2026-12-14
veredicto: APROBADO
---
# Review - Quitar recibidas caja (#145)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix - Quitar recibidas caja · QA - Quitar recibidas caja

## Veredicto: APROBADO (0 bloqueantes, 1 mayor de proceso, 2 menores)
- Regla 50 (049 up.sql:57-67) correcta: solo Quitar + DELIVERY; bloquea asignación RECIBIDA, orden RECIBIDA o CAJA_RECEPCION_ORDEN de la asignación actual. Recepción de una asignación anterior no bloquea.
- Rendimiento: índice único UX_CAJA_RECEPCION_ORDEN_ASIGNACION; la masiva pasa @FUNCION='1' y descarta la rama 50.
- Diff contra la 048 mínimo; el down restaura la 048 textualmente (diff vacío). sp_Factura_Funciones_Asignacion sin cambios: rechaza y hace ROLLBACK antes de Quitar.
- UI sin XSS (Swal con text:). notas-version.test.js coherente sin fijar versión. CI añade Quitar145Tests.cs.
- Pruebas: C# 2783/0, JS 1086/0.

## Hallazgos
- **[Mayor, proceso]** Versión 2.21.3 depende de que la rama 2.21.2 (#222) se fusione antes; si no, renumerar a 2.21.2. Conflictos esperables en README, Notas_Version.js y Tutor.js.
- [Menor] Almacen_Devoluciones_Reglas.js:73-79: el aviso previo no mira TIPO (la regla 50 es solo DELIVERY). Corregido en esta misma rama.
- [Menor, previo] Global.js:58: el aviso se cierra solo a los 2 s (timer 2000); un mensaje largo apenas se lee. Fuera de alcance.
