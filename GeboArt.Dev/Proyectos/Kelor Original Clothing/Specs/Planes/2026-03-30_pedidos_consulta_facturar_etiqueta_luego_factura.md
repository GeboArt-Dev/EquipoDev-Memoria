---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Workplan - Pedido Consulta: Etiqueta -> Factura

Fecha: 2026-03-30
Responsable: Codex
Estado: Completado

## Objetivo
Al presionar **Ver** y luego **Facturar** en `Pedidos_Consulta`, para tipos `ENVIOS`, `DELIVERY` y `DELIVERY_PAGADA`, el flujo debe mostrar e imprimir:
1. Etiqueta
2. Factura

## Alcance
- Archivo: `backend/CapaPresentacionAdmin/Views/Pedidos/_PedidoConsultaLegacy.cshtml`
- Flujos:
  - Pendiente Delivery/Envios
  - Pendiente Delivery/Envios Página
  - Agregar (tipos de envío/delivery)

## Plan de ejecución
1. Explorar funciones `Facturar_*` y `Imprimir_*` para detectar disparo paralelo.
2. Implementar una secuencia controlada que espere cierre del modal de etiqueta antes de abrir factura.
3. Ajustar CTA `Imprimir` de etiqueta para cerrar modal y activar siguiente paso.
4. Verificar por búsqueda que ya no existan llamados paralelos en los flujos objetivo.
5. Commit y push a rama activa (PR #45).

## Criterios de aceptación
- No se abre factura antes que etiqueta.
- Al cerrar o imprimir etiqueta, se abre factura automáticamente.
- Aplica a `ENVIOS`, `DELIVERY`, `DELIVERY_PAGADA` en `Pedido_Consulta`.
