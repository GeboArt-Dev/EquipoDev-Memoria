---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# 2026-05-16 - Fix destino etiqueta envio nacional whatsapp

## Explore
- Verificado flujo de impresion en Pedido_Consulta V3 y origen de `Destino` en etiqueta grande.
- Verificado armado de `Pedidos` desde checkout (flujo WhatsApp/Envio Nacional) y consulta `PEDIDOS_PEDIDO_BUSCAR_WEB`.

## Plan
1. Endurecer resolucion de provincia para insercion de pedidos `ENVIOS`:
   - si `request.PROVINCIA` no resuelve a `PROVINCIA.CODIGO_ID`, bloquear insercion de pedido admin con mensaje claro.
2. Quitar dependencia de `DIRECCION` para `Destino` en renderer de etiqueta `ENVIOS`.
3. Agregar fallback en lectura `PEDIDOS_PEDIDO_BUSCAR_WEB` para historicos:
   - `PROVINCIA = COALESCE(PR.DESCRIPCION, P.PROVINCIA_ID)`.
4. Documentar en `backend/README.TECNICO.md`.

## Implement
- Pendiente

## Validacion
- Pendiente (sin build completo por limitaciones del entorno)
