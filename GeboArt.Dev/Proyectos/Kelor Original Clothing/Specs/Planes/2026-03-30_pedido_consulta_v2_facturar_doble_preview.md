---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Consulta V2 flujo facturar con doble vista previa

## EXPLORE
- Revisar flujo actual en `pedido-consulta.v2.detail.js` para boton Facturar.
- Revisar templates existentes de impresion V2.

## PLAN
1. Crear templates V2 para dos vistas previas:
   - Etiqueta (con botones Imprimir / Cancelar).
   - Factura (con botones Imprimir / Cancelar).
2. Implementar en `pedido-consulta.v2.print.js` un flujo encadenado:
   - abrir vista previa de etiqueta.
   - tras Imprimir o Cancelar, abrir vista previa de factura.
   - tras Imprimir o Cancelar, finalizar flujo.
3. Integrar `pedido-consulta.v2.detail.js` para que al facturar exitosamente ejecute el flujo de previews y luego refresque.
4. Validar sintaxis JS.
5. Commit + push al PR #44.

## IMPLEMENT
- En ejecucion.

## COMMIT + PR
- En ejecucion.
