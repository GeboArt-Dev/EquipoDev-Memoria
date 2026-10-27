---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Fix pickup - codigo de retiro no encontrado en Factura Recogida Local

Fecha: 2026-04-02
Owner: Codex
Scope: backend

## EXPLORE (hallazgos)
- El mensaje "No hay un codigo de retiro activo para esta factura" viene de `CD_Factura_Recogida.FACTURA_RECOGIDA_LOCAL_PICKUP_CODIGO_VALIDAR_WEB` cuando no existe un registro activo en `APP_FACTURA_RECOGIDA_PICKUP_CODE` para `FACTURA_CODIGO`.
- En `PedidosController.PEDIDOS_PEDIDO_FINALIZADO_RECOGIDA_WEB`, el codigo inicial se crea usando:
  - `facturaCodigo = objeto.CODIGO`.
- En ese flujo `objeto.CODIGO` corresponde al codigo del pedido en Consulta, no necesariamente al numero de factura (`NFACTURA`).
- Si el codigo se guarda con clave de pedido y luego se valida desde Factura Recogida (clave factura), el backend no encuentra codigo activo.

## PLAN
1. Resolver la fuente correcta del codigo de factura al finalizar Recogida:
   - Reconsultar el pedido por codigo luego de finalizar.
   - Priorizar `NFACTURA` como `facturaCodigo` para crear/marcar/enviar pickup code.
   - Mantener fallback seguro si no hay `NFACTURA`.
2. Reusar la factura real resuelta para obtener `CLIENTE_ID` y correo.
3. Validar compilacion de proyectos backend afectados (`CapaEntidad`, `CapaDatos`, `CapaNegocio` o solucion completa si el entorno lo permite).
4. Commit y PR.

## Riesgo
- Si hay instalaciones donde pedido y factura comparten codigo, el cambio no altera comportamiento.
- Si son distintos (caso reportado), alinea generacion y validacion del codigo de retiro.
