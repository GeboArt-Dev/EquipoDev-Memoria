---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix recuperacion RECOGIDA facturada en Lista de Pedidos

## Contexto
Caso reportado: pedido `P49611`, tipo `RECOGIDA`, estado `FINALIZADO`, con `NFACTURA=FRL9739`.
Al recuperar desde `/Pedidos/Pedido_Registros > Lista de Pedidos`, devuelve mensaje de bloqueo legado:
"No se puede editar un pedido Local Finalizado, Delivery o Envio Asignadado."

## EXPLORE
1. Buscar el texto de error en frontend/backend.
2. Trazar endpoint llamado por `PedidoApiModificarEstado`.
3. Verificar regla actual en `CD_Pedidos` y confirmar si el bloqueo proviene de SP DB.

## PLAN
1. Mover la logica de recuperacion de estado a regla explicita en C# para este endpoint:
   - Bloquear solo `TIPO_PEDIDO = LOCAL` con `NFACTURA` no vacio.
   - Permitir `RECOGIDA`, `ENVIOS`, `DELIVERY`, `DELIVERY_PAGADA` aunque tengan `NFACTURA`.
2. Evitar depender de mensaje/regla del SP legado para `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`.
3. Actualizar estado de recuperacion directamente con SQL en `PEDIDOS_WEB` a `ESTADO_ID = 7` (INICIADO_PENDIENTE) usando columnas reales.
4. Mantener validaciones de codigo obligatorio y mensaje funcional.

## IMPLEMENT
- Archivo:
  - `backend/CapaDatos/CD_Pedidos.cs`
- Metodo objetivo:
  - `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`

## Validacion
1. Build de `CapaDatos`.
2. Verificar diff y commit sin incluir cambios ajenos.

## COMMIT + PR
1. Commit en rama activa.
2. Push y actualizar PR abierta.
