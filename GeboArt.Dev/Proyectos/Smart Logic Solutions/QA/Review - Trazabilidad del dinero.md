---
tags: [Smart Logic Solutions, review]
fecha: 2026-12-12
issue: 124
veredicto: APROBADO
---
# Review - Trazabilidad del dinero (#124)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[ADR 013 - Trazabilidad del dinero]] · QA: [[QA - Trazabilidad del dinero]]

**Veredicto: APROBADO** (0 bloqueantes, 3 importantes, 8 menores). Revisor de solo lectura; informe guardado por el orquestador.

Verificado por el revisor: C# 2112/0, node 586/0, down 034 idéntico a referencias pre034, migraciones 001-033 sin cambios.

## Importantes
1. **Orden de candados al rehacer con anulación de cobro** (`034...up.sql:2373-2380`): toma `CIERRE_CAJA|<fecha recepción>` después de `PENDIENTES` → posible interbloqueo (51132, sin corrupción). Arreglo: eliminar ese candado (el interno solo exige el de `@DIA`).
2. **Rehacer con anulación no aplica el límite de 31 días (51181)** (`034...up.sql:2178-2203`). Arreglo: validar tras la línea 2192 y añadir caso SQL.
3. **README sin pasos de despliegue** (ADR §11.1): copia de seguridad, 033 antes que 034, asignar «Cierre de caja» a receptores, desplegar tras guardar el cierre del día, reversión bloqueada por 51397.

## Menores
1. H-1 de QA: no administrador lista/ve recepciones de otros días (`Cierre_CajaController.cs:190-205`). Forzar hoy si no es admin.
2. Guardar/Rehacer leen `fn_Cierre_Caja_Ordenes` dos veces → recepción intermedia provoca 51133. Volcar a temporal una vez.
3. Recepción individual con `FECHA_ASIGNACION` NULL siempre da 51174 (`034...up.sql:1075-1080`).
4. Vista exige `FACTURA_DELIVERY_RECIBIR` + «Cierre de caja»; servidor solo «Cierre de caja». Unificar.
5. `PracticaFilter.cs:36` lista acción eliminada; faltan 3 consultas POST nuevas en `CONSULTAS_POST`.
6. Código muerto en `CN/CD_Factura_Asignacion` y 4 SP antiguas → issue aparte.
7. `ReglasRecepcion.cs:201-205` comentario «2 líneas» vs código 4.
8. README v2.14.0 sin conteo JS (586).

## Sin hallazgos
Autorización en servidor y 403 de consultas de administrador, ejecutor de sesión, SQL parametrizado/TVP, escape de texto en JS, auditoría sin claves, un puntero de cierre por orden, D-T1..D-T6, XACT_ABORT, compuertas de la 034, reglas de novedades y versión.

## Registro
- 2026-12-12: revisión inicial APROBADO; correcciones pedidas a dev (importantes 1-3 y menores 1-5, 7, 8; el 6 va a issue aparte).
- 2026-12-12: correcciones aplicadas (importantes 1-3, menores 1-5, 7, 8). C# 2114/0, node 586/0, casos 034 84/0, integración 031/033/034 en verde, migración 031 26/0. Decisiones de dev: el administrador recibe sin `FACTURA_DELIVERY_RECIBIR` (regla única); tope de 4 líneas de reemplazo.
