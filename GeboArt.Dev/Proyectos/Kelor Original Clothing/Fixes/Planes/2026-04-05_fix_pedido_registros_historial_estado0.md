---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - Fix Pedido_Registros historial sin carga (estado 0)

## Objetivo
Corregir en backend la carga de `Pedidos/Pedido_Registros` cuando el historial se consulta con `ESTADO=0` (Todos), para que devuelva pedidos del vendedor no-admin dentro del rango de fecha.

## Contexto confirmado en EXPLORE
1. El historial abre con `Cargar_Tabla_Pedidos(0)`.
2. El endpoint `PEDIDOS_PEDIDO_CONSULTA_VENDEDOR_ESTADO_FECHA_WEB` para no-admin no tiene rama explicita para `ESTADO <= 0`; cae en la consulta por estado exacto.
3. Ese comportamiento provoca lista vacia cuando el SP no interpreta `0` como "todos".

## Plan de implementacion
1. Ajustar `PedidosController`:
- En `PEDIDOS_PEDIDO_CONSULTA_VENDEDOR_ESTADO_FECHA_WEB`, agregar rama no-admin para `ESTADO <= 0`.
- Esa rama debe consultar `PEDIDOS_PEDIDO_VENDEDOR_CONSULTA_TODOS_WEB(vendedorId)`.
- Aplicar filtro por fecha en C# con `IsPedidoFechaDentroRango`.
- Mantener normalizacion de montos/estado y orden descendente por `CODIGO_ID`.
2. Conservar sin cambios los caminos actuales de `ESTADO == 8` y resto de estados para no romper reglas ya existentes.
3. Validar compilacion del backend con `dotnet build KelorMVC.sln -c Debug --no-restore --nologo`.

## Validacion esperada
1. Historial (`ESTADO=0`) vuelve a mostrar pedidos del vendedor.
2. Filtros por estado (`2/4/5/6`) siguen funcionando como antes.
3. Sin regresion para admin.