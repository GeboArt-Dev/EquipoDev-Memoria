---
tipo: ux
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, ux]
adaptado: 2026-10-26
---

# Workplan: Mover acciones principales al resumen lateral (Pedido_Registros)

## Objetivo
Reubicar `Completar`, `Guardar` y `Cancelar` desde el bloque superior al panel de resumen lateral para forzar revisión visual del pedido antes de confirmar.

## Metodologia
1. EXPLORE
- Identificar origen de botones y dependencias JS por ID.

2. PLAN
- Remover botonera principal del header top.
- Reubicar botonera en `_PedidoRegistrosStatePanel` debajo de `Convertir/Quitar Por Mayor`.
- Mantener IDs existentes (`btnPrepararPedidoHeader`, `btnGuardarPedidoHeader`, `btnCancelarPedidoHeader`) para no romper eventos.

3. IMPLEMENT
- Editar parciales de vista.
- Ajustar estilos del stack lateral si es necesario.

4. COMMIT + PR
- Commit + push en rama actual.
- Actualizar PR abierto.

## Criterio de aceptacion
- Botones principales ya no se ven en la parte superior.
- Botones principales aparecen en el resumen lateral, debajo de botones por mayor.
- Funcionalidad de click/disabled se mantiene intacta.
