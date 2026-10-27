---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix AGREGAR: eliminar dependencia TELEFONO y unificar a CELULAR

## Contexto
En `Pedido Consulta V2 -> AGREGAR`, al abrir/procesar pedidos aparece:
`Invalid column name ''TELEFONO''`.

Flujos involucrados:
- `PEDIDOS_CARRITO_CONSULTAR_AGREGAR_WEB`
- `PEDIDOS_PEDIDO_MODIFICAR_LOCAL_WEB`
- `PEDIDOS_PEDIDO_MODIFICAR_RECOGIDA_WEB`
- `PEDIDOS_PEDIDO_MODIFICAR_ENVIO_WEB`
- `PEDIDOS_PEDIDO_MODIFICAR_DELIVERY_WEB`
- `PEDIDOS_PEDIDO_MODIFICAR_CONSULTA_WEB`

## EXPLORE
1. Validar rutas JS/Controller usadas por AGREGAR.
2. Confirmar que C# llama SPs y el error proviene de SQL runtime.

## PLAN
1. Crear script SQL de correccion para SPs objetivo:
   - reemplazo de referencias `TELEFONO` por `CELULAR` (acotado a PEDIDOS_WEB/CLIENTE).
   - conversión segura `CREATE PROCEDURE -> ALTER PROCEDURE`.
2. Agregar validacion final que falle si persisten referencias `TELEFONO` en los objetivos.
3. Dejar mensaje claro de ejecución.

## IMPLEMENT
- Archivo SQL nuevo en `backend/Database`.
- Ajuste reforzado:
  - además de los SP objetivo, ahora toma dependencias SQL (`P/V/FN/IF/TF`) y triggers sobre `PEDIDOS_WEB`/`CLIENTE`.
  - reemplaza tokens de `TELEFONO` -> `CELULAR` sin fallback.
  - valida pendientes y falla explícitamente si aún quedan referencias.

## COMMIT + PR
- Commit en rama activa y push a PR #47.
