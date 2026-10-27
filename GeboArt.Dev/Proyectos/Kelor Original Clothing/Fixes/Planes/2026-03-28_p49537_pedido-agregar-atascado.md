---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan de corrección: Pedido P49537 atascado en AGREGAR

Fecha: 2026-03-28
Modulo: `/Pedidos/Pedido_Consulta` (V2 + bridge legacy)
Pedido afectado: `P49537`

## 1) Exploración (sin cambios)

### Hallazgos validados
- En BD, `P49537` existe en `PEDIDOS_WEB` con:
  - `ESTADO_ID = 4` (`AGREGAR`)
  - `TIPO_PEDIDO = DELIVERY`
  - Montos válidos (`MONTO/COSTO/SUBTOTAL/IMPUESTO/DESCUENTO/TOTAL` no nulos).
- El proceso SQL de salida desde AGREGAR funciona para este pedido:
  - `EXEC PEDIDOS_PEDIDO_MODIFICAR_DELIVERY_WEB 'P49537'` dentro de transacción de prueba cambia a estado `5` y genera `NFACTURA`.
  - Con `ROLLBACK`, el pedido vuelve a estado `4`.
- Por tanto, el bloqueo no está en la lógica principal de BD para este caso, sino en capa web (frontend/bridge).

### Riesgos detectados en frontend
- V2 obtiene fila con `state.table.row($(this).closest("tr")).data()`:
  - En modo responsive (fila hija), puede devolver `undefined` y no ejecutar acciones.
- `Mostrar_Producto_Pedido_Agregar` en legacy usa `.toFixed()` directo sobre campos del JSON:
  - Si llega valor no numérico o `undefined` en algún escenario, puede romper el modal.
- `Proceso_Agregar` no maneja explícitamente tipo desconocido y no contempla `DELIVERY_PAGADA`.

## 2) Plan de implementación

1. Robustecer recuperación de fila en acciones `Ver/Imprimir` de V2 para responsive.
2. Endurecer modal legacy AGREGAR con parseo numérico seguro antes de `toFixed()`.
3. Endurecer render de productos en AGREGAR con precio seguro para evitar crash por datos incompletos.
4. Completar `Proceso_Agregar`:
   - aceptar `DELIVERY_PAGADA` como rama delivery.
   - mostrar advertencia explícita para tipo no soportado (evitar “no hace nada”).
5. Verificar compilación de `CapaPresentacionAdmin`.
6. Commit con mensaje claro y preparar PR.

## 3) Criterios de validación
- En `/Pedidos/Pedido_Consulta` > chip `AGREGAR`, `Ver` funciona también en tabla responsive.
- Al abrir AGREGAR no se producen errores JS por montos/productos.
- Al pulsar `Modificar` en pedido DELIVERY/DELIVERY_PAGADA no queda en limbo silencioso.
- Si llega tipo inesperado, aparece mensaje de advertencia claro.

## 4) Impacto esperado
- Desbloquea casos como `P49537` que hoy quedan operativamente “atascados”.
- Reduce incidencias intermitentes en móvil/tablet por filas colapsadas.
- Evita fallos silenciosos por datos parciales en payload.
