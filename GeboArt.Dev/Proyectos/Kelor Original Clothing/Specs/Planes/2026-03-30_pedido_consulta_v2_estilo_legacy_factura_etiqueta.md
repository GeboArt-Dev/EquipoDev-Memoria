---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-03-30 - Pedido Consulta V2: adoptar estilo Legacy exacto en factura/etiqueta

## Objetivo
Aplicar en `Pedido Consulta V2` el mismo estilo visual Legacy para la vista previa e impresion de:
- Etiqueta
- Factura

## EXPLORE
1. Localizar template V2 actual de impresion.
2. Localizar estructura Legacy (HTML + estilos inline + assets).
3. Verificar IDs consumidos por `pedido-consulta.v2.print.js`.

## PLAN
1. Rehacer el contenido de `FormModal_Etiqueta_V2` con estructura Legacy equivalente:
   - tabla logo + QR
   - bloque entregas/whatsapp/telefonos
   - direccion y redes
   - datos del cliente/destino/nota y totales
2. Rehacer el contenido de `FormModal_Factura_V2` con estructura Legacy equivalente:
   - logo vertical + direccion + separadores
   - redes (whatsapp/facebook)
   - cabecera de factura (FN, fecha, cliente, celular, destino, vendedor)
   - tabla de detalle + resumen de montos y cantidad
3. Ajustar `pedido-consulta.v2.print.js`:
   - llenar nuevos elementos/ids del template legacy V2
   - setear assets legacy (logo, whatsapp, facebook, instagram, entregas)
   - mantener secuencia actual: etiqueta -> factura
4. Ajustar CSS de impresion en `printDomById` para no imponer estilo moderno y respetar layout legacy.

## IMPLEMENT
- Archivos objetivo:
  - `backend/CapaPresentacionAdmin/Views/Pedidos/_PedidoConsultaV2PrintTemplates.cshtml`
  - `backend/CapaPresentacionAdmin/Scripts/Pedidos/pedido-consulta.v2.print.js`

## Validacion
1. Build rapido de `CapaPresentacionAdmin`.
2. Verificar que no se rompan IDs usados en JS.

## COMMIT + PR
1. Commit en rama actual.
2. Push y crear/actualizar PR.
