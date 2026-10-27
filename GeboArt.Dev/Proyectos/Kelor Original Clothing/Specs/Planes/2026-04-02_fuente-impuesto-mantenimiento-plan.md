---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan: Fuente única de tasa de impuesto (Mantenimiento > Impuesto)

Fecha: 2026-04-02
Proyecto: kelororiginalclothing.com

## Contexto
Se detectó que en el flujo web->admin de pedidos el campo `IMPUESTO` se estaba derivando por diferencia de totales, en lugar de usar la tasa definida en `Impuestos` (mantenimiento), que es la fuente de negocio esperada.

## Objetivo
Asegurar que la tasa de impuesto usada para pedidos web que terminan en `PEDIDOS_WEB` provenga de la configuración de `Impuestos` asignada a los productos.

## Alcance técnico
1. **CapaDatos/Impuestos**
   - Corregir mapeo de lectura para poblar `Impuestos.ITBIS` al consultar impuestos.
2. **CarritoController (flujo checkout/confirmación web)**
   - Centralizar resolución de líneas de orden usadas en sync admin.
   - Calcular impuesto desde `PRODUCTO.IMPUESTO -> IMPUESTOS.ITBIS`.
   - Reemplazar cálculo por diferencia (`total - subtotal - envío + descuento`) en los puntos que alimentan `PEDIDOS_PEDIDO_CONTINUAR_*`.
   - Mantener consistencia de totales en payload de continuación.

## Criterio de validación
- El `IMPUESTO` enviado a `PEDIDOS_PEDIDO_CONTINUAR_LOCAL_DELIVERY_WEB` y `PEDIDOS_PEDIDO_ENVIO_INICIADO_CONTINUAR_WEB` proviene del rate de `Impuestos` por producto.
- Si no se puede resolver la tasa para una línea, se usa fallback seguro sin romper el flujo.
- No se tocan archivos en `backend/Database` para esta implementación.

## Riesgos
- Dependencia de estructura real de datos de `IMPUESTOS.ITBIS`.
- Diferencias entre precio neto vs precio con impuesto incluido en órdenes legacy.

## Mitigación
- Cálculo de impuesto no bloqueante con fallback.
- Normalización y límites para evitar negativos e inconsistencias numéricas.
