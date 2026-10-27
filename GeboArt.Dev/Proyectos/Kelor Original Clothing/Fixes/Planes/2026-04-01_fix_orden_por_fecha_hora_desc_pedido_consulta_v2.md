---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Workplan - Pedido Consulta V2 orden por fecha/hora descendente

## Objetivo
Asegurar que el board ordene realmente por `FECHA + HORA` descendente y no dependa de parseos ambiguos del navegador.

## EXPLORE
1. Revisar `pedido-consulta.v2.tables.js`:
- `parseTimeParts`
- `parseRowTimestamp`
- `sortRowsByRecency`
2. Confirmar formatos esperados (`dd/MM/yyyy`, hora con `AM/PM` y variantes `A/P`).

## PLAN
1. Robustecer parser de hora para:
- 24h: `HH:mm[:ss]`
- 12h: `h:mm[:ss] AM/PM`
- variaciones legacy: `A` / `P` y sin espacio.
2. Parsear fecha de forma explícita (`dd/MM/yyyy`, `yyyy-MM-dd`).
3. Ordenar por timestamp DESC y usar `CODIGO_ID` como desempate.

## IMPLEMENT
1. Editar `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.tables.js`.
2. Mantener lógica actual de filtros y render sin cambios adicionales.

## COMMIT + PR
1. Commit en rama actual.
2. Push para actualizar PR abierto.
