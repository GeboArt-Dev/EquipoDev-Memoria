---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - Consulta de Pedido sin impresiones automaticas

Fecha: 2026-04-01
Modulo: Pedido_Consulta (V2 + flujo legacy de respaldo)

## Objetivo
Al presionar **Facturar**, el sistema no debe imprimir automaticamente ni etiqueta ni factura. El flujo debe terminar en una funcion central de facturacion por modalidad y dejar la impresion solo para accion manual del usuario.

## Hallazgos de EXPLORE
- En `Views/Pedidos/_PedidoConsultaLegacy.cshtml` existen llamadas directas a impresion tras facturar:
  - `Imprimir_Etiqueta_Factura_RECOGIDA_LOCAL(...)`
  - `Imprimir_Factura_RECOGIDA_LOCAL(...)`
  - `Ejecutar_Secuencia_Etiqueta_Factura_Pedido(...)` (encadena etiqueta + factura)
- En `Scripts/Pedidos/pedido-consulta.v2.detail.js`, el boton Facturar de pendientes dispara `startFacturacionPreviewFlow(...)` tras facturacion exitosa.
- El ticket en V2 ya esta en boton manual (`pedidoConsultaV2TicketPrintBtn`).

## Cambios a implementar
1. Crear/usar `Facturar_ModalidadCorrespondiente(tipoFactura, codigoPedido, esPagina)` en legacy como punto de cierre del flujo de facturacion sin impresion automatica.
2. Reemplazar en legacy todas las llamadas post-factura que imprimen automaticamente por `Facturar_ModalidadCorrespondiente(...)`.
3. Mantener compatibilidad dejando `Ejecutar_Secuencia_Etiqueta_Factura_Pedido(...)` como alias de la nueva funcion (sin imprimir).
4. En V2, remover el inicio automatico del preview de etiqueta/factura al facturar y finalizar con mensaje + refresh de tableros.
5. Verificar por busqueda que no queden llamadas de impresion automatica dentro de acciones de facturar/procesar.

## Criterios de aceptacion
- Facturar no abre ni ejecuta impresion de etiqueta/factura automaticamente.
- El flujo de facturacion finaliza correctamente por modalidad.
- El ticket se mantiene solo por accion manual en boton Imprimir.
- No se introducen cambios en carpetas excluidas de commit (`backend/Database`, `.workplans`).
