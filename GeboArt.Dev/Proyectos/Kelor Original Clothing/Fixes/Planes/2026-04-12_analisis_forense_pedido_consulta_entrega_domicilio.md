---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-04-12 - Analisis forense de visibilidad en Pedido_Consulta (ENTREGA A DOMICILIO)

## Objetivo
Explicar por que no se ven en `ENTREGA A DOMICILIO` los pedidos:
- P49724, P49723, P49722, P49721, P49720, P49719, P49716, P49715, P49714, P49713, P49712, P49711
Y por que `P49718`, `P49717` no salen en boards pendientes.

## Datos observados (BD real)
- `P49723, P49722, P49716, P49715, P49714, P49713, P49712, P49711` => `ESTADO_ID=2`, `TIPO_PEDIDO=DELIVERY`.
- `P49721, P49720, P49719` => `ESTADO_ID=1`, `TIPO_PEDIDO=DELIVERY`, con detalle existente en `PEDIDOS_CARRITO_WEB`.
- `P49718, P49717` => `ESTADO_ID=1`, `TIPO_PEDIDO=RECOGIDA`, con detalle existente.
- `P49724` => actualmente `ESTADO_ID=4 (AGREGAR)`, `TIPO_PEDIDO=DELIVERY`.

## Reglas actuales del sistema
1. Board `ENTREGA A DOMICILIO`:
   - Consume `ESTADO=2`, `TIPO=1`.
   - Frontend filtra solo filas cuyo `TIPO_PEDIDO` contiene `DELIVERY`.
2. Board local pendiente:
   - Solo `LOCAL/RECOGIDA` en estado pendiente (`ESTADO_ID=2` o descripcion pendiente/en proceso).
   - `RECOGIDA + INICIADO` queda fuera.
3. Flujo de checkout (tienda) inserta pedidos en `ESTADO_ID=1` y luego intenta mover a pendiente con SP `...CONTINUAR...`.

## Causa raiz tecnica principal (directa)
En `CarritoController` (pickup y no-pickup):
- Se llama a `...CONTINUAR...` para mover a pendiente.
- Si el primer sync de carrito no inserta lineas, ese `CONTINUAR` falla y el pedido queda en `INICIADO`.
- Luego se hace retry de sync, pero no se reintenta `CONTINUAR` despues del retry exitoso.
Resultado: pedidos con detalle existente pueden quedar en `ESTADO_ID=1` y no entrar al flujo pendiente esperado.

## Impacto por codigo
- `P49721, P49720, P49719`: quedan en `INICIADO` por la condicion anterior.
- `P49718, P49717`: mismo patron + `TIPO=RECOGIDA`, no pasan ni board entrega ni local pendiente.
- `P49724`: no entra a entrega porque hoy esta en `ESTADO_ID=4`, cae en `AGREGAR`.

## Solucion directa propuesta (sin fallback)
1. Reordenar flujo en checkout:
   - Sync carrito.
   - Si lineas = 0, retry sync.
   - Ejecutar `...CONTINUAR...` despues de tener resultado final de sync.
2. Si `CONTINUAR` se ejecuto antes de retry y retry inserto lineas, reintentar `CONTINUAR` una vez.
3. Aplicar en ambos caminos:
   - pickup (`PEDIDOS_PEDIDO_CONTINUAR_LOCAL_DELIVERY_WEB`)
   - no-pickup (`PEDIDOS_PEDIDO_CONTINUAR_LOCAL_DELIVERY_WEB` / `PEDIDOS_PEDIDO_ENVIO_INICIADO_CONTINUAR_WEB`)

## Resultado esperado
- Pedidos web confirmados no se quedan en `INICIADO` por desorden de pasos.
- Menos necesidad de reglas compensatorias en `Pedido_Consulta`.
- `RECOGIDA` seguira fuera de ENTREGA (correcto), pero podra entrar al pendiente local si llega a estado pendiente.

## IMPLEMENT (aplicado)
- Archivo modificado:
  - `backend/CapaPresentacionTienda/Controllers/CarritoController.cs`
- Cambios directos:
  1. **Pickup web**:
     - Se movio la llamada a `PEDIDOS_PEDIDO_CONTINUAR_LOCAL_DELIVERY_WEB` para ejecutarse **despues** de resolver sync final (incluyendo retry si aplica).
     - Si el primer `CONTINUAR` falla y ya hay lineas (`pickupCartLinesInserted > 0`), se reintenta `CONTINUAR` una sola vez.
  2. **No-pickup web (DELIVERY/ENVIOS)**:
     - Se movio la llamada a `PEDIDOS_PEDIDO_ENVIO_INICIADO_CONTINUAR_WEB` / `PEDIDOS_PEDIDO_CONTINUAR_LOCAL_DELIVERY_WEB` para ejecutarse **despues** del sync final.
     - Si `CONTINUAR` falla con lineas disponibles (`adminCartLinesInserted > 0`), se reintenta una vez.
  3. Se agrego telemetria diagnostica:
     - `pickupAdminPedidoContinueRetried`
     - `webAdminPedidoContinueRetried`

## Verificacion
- Intento de build local:
  - `dotnet build CapaPresentacionTienda/CapaPresentacionTienda.csproj -c Debug --no-restore --nologo`
  - Resultado: no ejecutable en este entorno por falta de `Microsoft.WebApplication.targets` (toolchain de ASP.NET clásico).
