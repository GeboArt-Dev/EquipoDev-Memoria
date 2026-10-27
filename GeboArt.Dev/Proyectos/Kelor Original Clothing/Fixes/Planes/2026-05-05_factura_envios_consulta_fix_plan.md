---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix consulta Factura_Envios por transacciones finalizadas/bloqueadas

## Objetivo
Replicar en `/Factura_Envios/Consulta` la logica robusta ya aplicada en `/Factura_Delivery/Consulta` para evitar exclusiones por formato/normalizacion de fecha y estado.

## Hallazgos (Explore)
- `Factura_Envios/Consulta` usa:
  - `FACTURA_ENVIO_BUSCAR_CLIENTE_RANGO_FECHA_WEB`
  - `FACTURA_ENVIO_BUSCAR_CLIENTE_RANGO_FECHA_ESTADO_WEB`
- Los SP de Envios actuales usan `CONVERT(DATETIME, ..., 103)` y comparacion de estado sin normalizacion completa.
- Los SP de Delivery ya usan `TRY_CONVERT(date, LTRIM(RTRIM(...)), 103)` y normalizacion de estado con `UPPER(LTRIM(RTRIM(...)))`.

## Implementacion
1. Actualizar `DataBaseMs/store procedure/dbo.FACTURA_ENVIO_BUSCAR_CLIENTE_RANGO_FECHA_WEB.StoredProcedure.sql`:
   - reemplazar filtro de fecha por `TRY_CONVERT` con trim.
2. Actualizar `DataBaseMs/store procedure/dbo.FACTURA_ENVIO_BUSCAR_CLIENTE_RANGO_FECHA_ESTADO_WEB.StoredProcedure.sql`:
   - reemplazar filtro de fecha por `TRY_CONVERT` con trim.
   - normalizar estado con `CASE` + `UPPER(LTRIM(RTRIM(...)))` en ambos lados.
3. Agregar migracion SQL para despliegue de ambos `ALTER PROCEDURE` en ambiente real.

## Verificacion
- Validar sintaxis SQL local (revision estatica).
- Verificar diff de archivos para asegurar alcance minimo.

## Riesgos controlados
- Cambio solo en capa SQL de consulta; no toca flujo de anular/modificar.
- Mantiene interfaz/parametros de SP existentes.
