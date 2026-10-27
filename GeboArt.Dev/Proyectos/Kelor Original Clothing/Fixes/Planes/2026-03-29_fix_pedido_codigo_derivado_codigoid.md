---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - Corregir incongruencia CODIGO vs CODIGO_ID en pedidos

## Hallazgo
Existe una ruta de negocio (`PEDIDOS_PEDIDO_ASIGNAR_CODIGO_CONSECUTIVO_WEB` + SP `PEDIDOS_PEDIDO_ASIGNAR_CODIGO_CONSECUTIVO_FINAL_WEB`) que reasigna `CODIGO` con una secuencia comercial distinta, rompiendo la regla `CODIGO = ''P'' + CODIGO_ID`.

## Objetivo
Garantizar que el backend siempre mantenga:
- `CODIGO = 'P' + CAST(CODIGO_ID AS varchar)`

## Implementacion
1. Reemplazar en `CD_Pedidos` la asignacion de consecutivo por una asignacion derivada de ID.
2. Mantener sincronia en tablas relacionadas al renombrar codigo:
   - `PEDIDOS_WEB.CODIGO`
   - `PEDIDOS_CARRITO_WEB.CODIGO_R`
   - `APP_PEDIDO_CARRITO_VINCULO.CODIGO_PEDIDO` (si existe)
3. Asegurar en `PEDIDOS_PEDIDO_BORRADOR_INICIAR_WEB` que el pedido recien creado quede normalizado al codigo derivado.
4. Agregar script SQL para normalizar registros historicos desalineados.
5. Compilar `CapaDatos`, `CapaNegocio`, `CapaPresentacionTienda` para validar impacto.

## Criterios de aceptacion
- Pedido nuevo: `CODIGO` coincide con `P + CODIGO_ID`.
- Pedido existente con mismatch: puede normalizarse sin romper detalle ni vinculo carrito.
- No quedan rutas backend activas que asignen un `CODIGO` distinto al derivado por ID.
