---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan Detallado - Ajuste breakpoint iPad landscape (`/Pedidos/Pedido_Registros`)

Fecha: 2026-03-28

## Problema observado
- En iPad Pro landscape (1366x1024) persiste solapamiento en cabecera/toolbar aunque no haya overlay de scroll.
- Causa: el breakpoint actual (`1199.98px`) se evalua sobre viewport total, pero el layout real pierde ancho por el menu lateral fijo.

## Solucion
1. Extender el breakpoint responsive principal de `1199.98px` a `1399.98px`.
2. Mantener `sticky` del resumen solo desde `min-width: 1400px`.

## Efecto esperado
- En 1366x1024 se activa layout "tablet":
  - cabecera apilada,
  - botoneras sin solaparse,
  - toolbar de catalogo en 2 columnas para modos.
- En desktop grande (>1400px) se conserva layout lateral sticky.
