---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-03-30 - Fix Pedido Consulta V2 botón Ver (bridge legacy)

## Contexto
En `/Pedidos/Pedido_Consulta` (UI nueva V2), al hacer clic en `pedido-v2-view` se muestra: `No se pudo ejecutar ver en este momento. Intenta nuevamente.`

## Objetivo
Garantizar que el botón **Ver** siempre pueda ejecutar la función correcta del flujo legacy, incluso en escenarios donde DataTables entregue la fila en modo responsive/child o el bridge no esté expuesto al `window` en el primer intento.

## Alcance
- Frontend Admin solamente:
  - `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.tables.js`
  - `backend/CapaPresentacionAdmin/Views/Pedidos/_PedidoConsultaLegacy.cshtml`

## Plan detallado
1. Confirmar el punto exacto del warning en `executeView` y las condiciones de entrada (`row` nulo / funciones no resueltas).
2. Fortalecer resolución de fila en V2:
   - Agregar recuperación por `CODIGO` visible cuando `DataTable.row(...).data()` devuelva nulo.
3. Fortalecer resolución de función de vista:
   - Incluir fallback al `viewFn` del board seleccionado cuando la fila no traiga metadatos.
4. Exponer un bridge explícito reusable desde legacy:
   - Crear `window.PedidoConsultaLegacyEnsureBridge()` que reexponga handlers `Mostrar_Producto_*` e `Imprimir_Tikect`.
   - Ejecutar dicho bridge al cargar legacy.
5. Invocar ese bridge desde V2 antes de resolver función y en el reintento.
6. Verificación técnica:
   - Revisar diff y ejecutar build de `CapaPresentacionAdmin`.

## Criterios de aceptación
- En V2, al hacer clic en **Ver**, abre el modal esperado y no aparece el warning.
- No se introducen fallbacks de campos inexistentes; solo robustez de bridge/evento UI.
- Build de `CapaPresentacionAdmin` compila sin errores.
