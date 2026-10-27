---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - Fix SQL invalid column CODIGO al agregar item en Pedido_Registro

## Objetivo
Corregir el error `Invalid column name ''CODIGO''` al agregar productos en `Pedidos/Pedido_Registro`.

## Hallazgo (EXPLORE)
1. El flujo de agregar item usa `/Pedidos_Carrito/PEDIDOS_CARRITO_OPERACION_WEB`.
2. El SP `dbo.PEDIDOS_CARRITO_OPERACION_WEB` llama a `dbo.DESCRIPCION_PRODUCTO(@PRODUCTO_CODIGO)`.
3. `dbo.DESCRIPCION_PRODUCTO` (y `dbo.DESCRIPCION_PRODUCTO_SIN_SIZE`) tienen join legacy:
   - `INNER JOIN PRODUCTO_COLOR C ON P.COLOR=C.CODIGO`
4. En la tabla real `PRODUCTO_COLOR` no existe `CODIGO`; la PK vigente es `CODIGO_ID`.
5. Eso dispara exactamente el error mostrado en UI.

## Implementacion
1. Alterar funciones SQL:
- `dbo.DESCRIPCION_PRODUCTO`
- `dbo.DESCRIPCION_PRODUCTO_SIN_SIZE`
2. Cambiar join a:
- `INNER JOIN PRODUCTO_COLOR C ON C.CODIGO_ID = P.COLOR`
3. Mantener el formato de descripcion actual para no impactar UI.
4. Validar con ejecucion directa de:
- `SELECT dbo.DESCRIPCION_PRODUCTO(<codigo_producto_valido>)`
- `EXEC dbo.PEDIDOS_CARRITO_OPERACION_WEB ...` con datos de prueba no destructivos.

## Resultado esperado
- Agregar item en `Pedido_Registro` deja de mostrar `Invalid column name ''CODIGO''`.