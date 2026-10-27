---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-31 - AGREGAR: reglas de resaltado por producto

## Contexto
En `Pedido Consulta V2 -> AGREGAR` se estan sombreando en amarillo productos no modificados.

## Reglas solicitadas
1. Item no modificado: color normal.
2. Item nuevo (no existia en carrito actual): amarillo.
3. Item existente con cambio de cantidad: amarillo + `cantidad vieja -> nueva`.
4. Item eliminado: no mostrar.

## Implementacion
- Ajuste en `pedido-consulta.v2.detail.js`:
  - No asumir `D=0` cuando el campo viene vacio.
  - Resaltar solo cuando `D` existe y marca nuevo, o cuando hay cambio de cantidad con historico valido.
  - Mostrar detalle de cantidades solo para cambios reales de cantidad.
  - Filtrar items con `CANTIDAD <= 0` en AGREGAR.
