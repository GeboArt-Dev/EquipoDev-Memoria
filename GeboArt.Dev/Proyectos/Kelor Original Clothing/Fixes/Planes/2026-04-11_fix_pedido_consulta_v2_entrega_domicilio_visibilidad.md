---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-11 - Fix visibilidad ENTREGA A DOMICILIO en Pedido_Consulta V2

## EXPLORE
- Se confirmo en BD que los codigos `P49724..P49711` existen y su estado/tipo es compatible con el board de entrega a domicilio.
- El backend en `PEDIDOS_PEDIDO_CONSULTA_ESTADO_WEB(TIPO=1, ESTADO=2)` excluye `VENDEDOR_ID=25`, por lo que pedidos web quedan fuera del flujo principal.
- El frontend intenta compensar con un segundo fetch (`delivery_pagina`, `ESTADO=6`) y mezcla posterior; este doble flujo hace la visibilidad fragil.

## PLAN
1. Ajustar filtro backend para que en `ESTADO=2` el board `TIPO=1` acepte tambien `VENDEDOR_ID=25`.
2. Mantener exclusion de `VENDEDOR_ID=25` para otros estados en `TIPO=1`.
3. Eliminar en frontend V2 el merge secundario desde `delivery_pagina` y dejar una sola fuente de verdad.
4. Deshabilitar board interno `delivery_pagina` en permisos V2 para evitar consultas redundantes.
5. Compilar backend y verificar cambios.

## IMPLEMENT
- Archivo: `backend/CapaPresentacionAdmin/Controllers/PedidosController.cs`
  - En `TIPO=1`, el filtro de `VENDEDOR_ID != "25"` ahora se aplica solo cuando `ESTADO != 2`.
  - Para `ESTADO=2`, se incluyen tambien pedidos web (`VENDEDOR_ID=25`) en la consulta principal del board.
- Archivo: `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.tables.js`
  - Se elimino el merge secundario desde `delivery_pagina` al finalizar refresh.
  - `delivery_pagina` queda deshabilitado en permisos (`state.allowedBoards.delivery_pagina = false`) para evitar doble flujo.
- Verificacion ejecutada:
  - `dotnet build KelorMVC.sln -c Debug --no-restore --nologo` (fallo por tipo de proyecto website en entorno sin ASP.NET compiler de .NET Framework).
  - `dotnet build CapaPresentacionAdmin/CapaPresentacionAdmin.csproj -c Debug --no-restore --nologo` (fallo por ausencia de `Microsoft.WebApplication.targets` en el entorno).

## RESULTADO ESPERADO
- `P49724, P49723, P49722, P49721, P49720, P49719, P49716, P49715, P49714, P49713, P49712, P49711` visibles en `ENTREGA A DOMICILIO`.
- Menor complejidad: sin dependencia de merge interno adicional para pendientes.
