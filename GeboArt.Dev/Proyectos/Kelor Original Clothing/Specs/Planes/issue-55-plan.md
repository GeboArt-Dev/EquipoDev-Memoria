---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Issue 55 - Correo facturacion envio nacional

Fecha: 2026-04-02
Owner: Codex
Scope: backend

## Contexto
Problema reportado al facturar un pedido de envio nacional desde Consulta de pedido:
1. El logo de la tienda no carga en el correo.
2. El monto pagado llega como RD$0.00 aunque el pedido fue facturado.

## Diagnostico (EXPLORE)
- El endpoint `PEDIDOS_PEDIDO_FINALIZADO_ENVIO_WEB` envia correo usando datos de:
  - `FACTURA_ENVIO_BUSCAR_WEB(NormalizeText(objeto.CODIGO))`.
- En el flujo de UI, el payload de `objeto` para facturar envia principalmente:
  - `CODIGO`, `HORA`, `CORREO`, `CELULAR`.
  - No envia `TOTAL` ni `CLIENTE`.
- Si no se encuentra la factura con ese lookup, el correo usa fallback `objeto.TOTAL` (normalmente 0), lo que produce `RD$0.00`.
- El logo se resuelve con `EMAIL_BRAND_LOGO_PATH` default SVG (`/assets/brand/logo_dark_kelor.svg`), que puede fallar en clientes de correo o por host de origen no publico.

## Plan (PLAN)
1. Ajustar resolucion de factura para el correo de envio nacional:
   - Reconsultar pedido por `CODIGO` tras finalizar.
   - Obtener `NFACTURA` del pedido actualizado.
   - Buscar factura por `NFACTURA` (y fallback por codigo de pedido solo como respaldo).
   - Calcular monto de correo priorizando `factura.TOTAL` y luego datos del pedido actualizado.
2. Endurecer resolucion de logo para correos:
   - Permitir URL configurable directa (`EMAIL_BRAND_LOGO_URL`).
   - Si no existe, usar path configurable con default raster (`/Imagenes/LogoKelor.jpg`).
   - Resolver URL absoluta contra base publica, no host interno.
3. Validar con build de solucion.
4. Commit y PR con referencia a `#55`.

## Riesgos y mitigaciones
- Riesgo: cambios de fallback impacten otros correos.
  - Mitigacion: limitar cambios de logica de monto al flujo de envio nacional.
- Riesgo: logo no disponible en alguna instalacion.
  - Mitigacion: mantener configurabilidad por parametros (`EMAIL_BRAND_LOGO_URL` / `EMAIL_BRAND_LOGO_PATH`) y fallback absoluto.
