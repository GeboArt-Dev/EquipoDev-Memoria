---
tags: [smart-logic-solutions, qa]
---
# QA - Facturas ya pagadas con pago parcial (issue #294, v2.32.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Fix: [[Proyectos/Smart Logic Solutions/Fixes/Fix - Facturas ya pagadas con pago parcial]]

## Ronda 1

Alcance: rama fix/294-facturas-ya-pagadas (sin commit). Revisión de git diff y git status, compilación, pruebas C# y node, y SQL real en LocalDB sobre una copia desechable de qa062_q (con la 062; luego borrada).

### Verificación

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| Pago parcial cuenta (1,800 con PAGO 1,500 suma 1) | P-01 (SQL) y "la orden con pago parcial cuenta" (JS) | OK |
| Sin pago no cuenta | P-01 y "la orden sin pago no cuenta" | OK |
| Pagada completa cuenta | P-01 y "la orden pagada completa cuenta" | OK |
| Monto, TOTAL_RECOLECTADO y TOTAL_ENTREGAR sin cambios | P-02 (PAGO 2000, recolectado 2000, entregar 1600) y aserciones sobre el up | OK |
| Reimpresión de liquidaciones nuevas (columna CON_PAGO_PREVIO) | P-04 y prueba de Entrega_Liquidacion.js | OK |
| Reimpresión de liquidaciones viejas o servidor sin la 063 (sin columna, conserva conteo anterior) | prueba "contarConPagoPrevio devuelve null" y `bool?` en la entidad | OK |
| Marca por fila «Pagada» / RECOLECTAR intacta | P-05 y prueba de celdaTotal (parcial sigue RECOLECTAR, TOTAL 300, FACTURA_PAGADA 0) | OK |
| Migración reversible y repetible (up, up, down, down, up) | migracion_063.ps1 | OK |
| La columna nueva va al final | P-06 | OK |

### Ejecución

- Diff de los 3 SP contra las copias pre063: solo cambian el conteo `@Del_Pagadas` (PAGO > 0) y la columna final CON_PAGO_PREVIO; nacionales con 1 fijo. CONCEPTO, FACTURA_PAGADA, monto y totales intactos.
- MSBuild Debug de SLS_MVC.sln: sin errores.
- Pruebas JS con las carpetas del CI: 1330 pasan, 0 fallan (11 nuevas en Tests/Liquidacion, ya cubiertas por el glob del CI).
- Pruebas C# (el comando del desarrollador, 3293/0) reportadas por el dev; no se añadió código C# con lógica, solo una propiedad `bool?`.
- LocalDB: migracion_063.ps1 sobre base nueva: 8 OK, 0 FALLAS; casos SQL P-01 a P-06: 6 OK.
- Base desechable borrada.

### Bugs encontrados

Ninguno bloqueante ni mayor.

Observaciones menores (no bloquean):
- `CANT_FACTURAS_PAGADAS` persistido en liquidaciones ya guardadas no se recalcula: la reimpresión con el servidor nuevo usa CON_PAGO_PREVIO en vivo (PAGO actual de la orden), coherente con el resto de la reimpresión.
- Falta la prueba en navegador con GERIS KIDS en development (esperado: cantidad 1); es paso posterior al despliegue.

### Veredicto

**APROBADO**
