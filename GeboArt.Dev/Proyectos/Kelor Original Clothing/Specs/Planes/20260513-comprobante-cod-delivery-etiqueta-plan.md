---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - Comprobante COD Delivery + Etiqueta Delivery

## Objetivo
Alinear la informacion de direccion en:
1) Frontend checkout web COD (comprobante en navegador)
2) Correo de comprobante COD enviado desde backend
3) Backend Admin /Pedidos/Pedido_Consulta -> Imprimir Etiqueta Grande Delivery

## Alcance confirmado
- Flujo: Continuar por la web -> Entrega a domicilio -> Pago contra entrega
- No tocar flujos WhatsApp ni Envio Nacional fuera de lo estrictamente necesario.

## Diagnostico
- Frontend `CartCheckoutView.tsx` guarda en `paymentReceipt.destination` solo `destinationName` en varios caminos.
- Backend `TiendaController.ResolverDestinoComprobante(...)` para DELIVERY depende de segmentos dentro de `DIRECCION` y no usa `PROVINCIA` (zona) como fallback en ese flujo, por eso puede quedar incompleto.
- Etiqueta V3 Delivery (`pedido-consulta.v3.print.js` + `_PedidoConsultaV3PrintTemplates.cshtml`) imprime solo `Destino` en una fila, sin separar zona/sector/direccion ni respetar orden requerido.

## Implementacion propuesta
1. Frontend
- Agregar helper para componer destino de comprobante delivery: `Zona + Sector + Direccion completa`.
- Aplicarlo al set de `paymentReceipt` del flujo COD (sin fallback artificial, solo composicion deterministica desde datos existentes).

2. Backend correo comprobante COD
- Ajustar `ResolverDestinoComprobante(...)` para DELIVERY usando:
  - Zona: `PROVINCIA` como fallback cuando no viene en `DIRECCION` segmentada.
  - Sector: `TERMINAL`/`DESTINO` disponible en parametros.
  - Direccion completa: valor de `DIRECCION` cuando no existe segmento etiquetado.
- Actualizar llamadas desde `TIENDA_ORDEN_PEDIDO_INSERTAR_DELIVERY_WEB` para pasar la zona (`objeto.PROVINCIA`) y mantener sector (`objeto.TERMINAL`).

3. Backend etiqueta grande delivery (Pedido_Consulta V3)
- En template, cambiar filas para delivery:
  - Telefono
  - Zona
  - Sector (renombrar donde hoy dice Destino)
  - Direccion completa
  - Nota
- En JS de impresion, mapear esos campos con prioridad en datos reales del pedido.
- Mantener comportamiento existente en Envio Nacional y Retiro en tienda.

4. Documentacion
- Actualizar `frontend/README.TECNICO.md` y `backend/README.TECNICO.md` con entrada nueva (fecha actual) describiendo el ajuste.

## Validacion
- Verificar build estatico/lint puntual de frontend si aplica.
- Verificacion por lectura de codigo en backend:
  - Correo COD usa `Destination` compuesto.
  - Etiqueta Delivery renderiza orden de campos solicitado.
