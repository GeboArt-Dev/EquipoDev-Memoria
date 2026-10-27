---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix recuperacion pedidos facturados (solo LOCAL)

## Contexto
En `/Pedidos/Pedido_Registros` (Lista de Pedidos), actualmente se bloquea la recuperacion/edicion de pedidos facturados para tipos no-LOCAL (Delivery/Envio). La regla requerida es:
- Bloquear unicamente pedidos `LOCAL` cuando ya tienen `NFACTURA`.
- Permitir recuperacion para los demas tipos.
- Mantener flujo existente: al completar recuperado no-local, cae en `Pedidos Consulta -> AGREGAR` con resaltado amarillo (ya implementado previamente).

## EXPLORE (sin cambios)
1. Revisar flujo frontend que llama `PedidoApiModificarEstado`.
2. Revisar backend `PedidosController -> CN_Pedidos -> CD_Pedidos` para `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`.
3. Identificar validacion de facturado previa y su mensaje.

## PLAN
1. Reemplazar el chequeo generico `PedidoEstaFacturado(...)` por un chequeo de regla real para recuperacion/edicion:
   - Consultar `PEDIDOS_WEB` por `CODIGO`.
   - Leer `TIPO_PEDIDO` y `NFACTURA`.
   - Bloquear solo si `TIPO_PEDIDO = 'LOCAL'` y `NFACTURA` tiene valor.
2. Aplicar la misma regla en los metodos que hoy comparten el bloqueo de facturado:
   - `PEDIDOS_PEDIDO_MODIFICAR_ESTADO_WEB`
   - `PEDIDOS_PEDIDO_VER_MODIFICAR_WEB`
   - `PEDIDOS_PEDIDO_MODIFICAR_LOCAL_WEB`
3. Conservar mensajes claros de bloqueo sin mencionar Delivery/Envio.
4. Compilar `CapaDatos` para validar que no rompe.

## IMPLEMENT
1. Editar `backend/CapaDatos/CD_Pedidos.cs`:
   - Crear helper de bloqueo `PedidoEsLocalFacturadoNoEditable(...)`.
   - Reemplazar llamadas existentes.
2. Ejecutar build de `CapaDatos`.

## COMMIT + PR
1. Revisar `git diff` solo de archivos esperados.
2. Commit con mensaje explicito de regla.
3. Push a rama activa.
4. Actualizar PR abierta (o crear PR si no existe).

## Riesgos y mitigacion
- Riesgo: que `TIPO_PEDIDO` venga con variacion de formato.
  - Mitigacion: normalizar (`Trim`, `ToUpperInvariant`) antes de comparar.
- Riesgo: codigo pedido inexistente.
  - Mitigacion: no bloquear por helper y dejar que el flujo normal de SP responda.
