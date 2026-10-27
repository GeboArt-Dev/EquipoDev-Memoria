---
tags: [kelor, aprendizaje]
tipo: aprendizaje
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Aprendizaje: precio del carrito por sesión y cobro en servidor

Feature: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/Specs/Spec - precio-nivel-cliente-carrito]] → [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 013 - precio-nivel-cliente-carrito]] → [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - precio-nivel-cliente-carrito]] (APROBADO ronda 2; code-reviewer APROBADO). Versión 1.1.0.

## Decisiones clave
- El precio del carrito lo decide el servidor con el **cliente autenticado del JWT** (`PricingClientResolver`), nunca con el código del carrito (`CT…`) ni con un `CLIENTE_ID` del request. Sin sesión → PRECIO1.
- Política global de ofertas en el admin (`OFFER_PRICE_POLICY`: MIN por defecto, MAX, OFERTA). Una sola fórmula (`TIENDA_PRECIO_FINAL` en SQL = `OfferPricePolicy.Combine` en C#); el frontend no calcula precios (`PRECIO_FINAL` manda).
- Ofertas web vigentes = `PAGINA = 1` (publicada en la web) y `FECHA_FINAL` (VARCHAR `dd/MM/yyyy`) futura.
- Fix C-5: lo cobrado/guardado (subtotal, envío, cupón, total) lo calcula siempre el servidor (`CheckoutAmounts`); si el request difiere → `PRECIO_CAMBIADO`. Envío estricto por defecto (`CHECKOUT_REQUIRE_SERVER_SHIPPING` solo se relaja con "false").

## Patrones del defecto (para no repetirlos)
- Mover la autoridad del precio al servidor sin pasarle la identidad de la sesión hace que todos paguen PRECIO1: el código del carrito no es el cliente.
- Había 4 fórmulas de oferta distintas en capas distintas: centralizar en un único sitio.
- La BD de desarrollo tenía funciones desactualizadas respecto a `DataBaseMs/functions` (ej. `PRODUCTO_PRECIO_CLIENTE_TIENDA` daba PRECIO4 a invitados): verificar siempre la definición desplegada.
- Nunca aceptar importes del navegador para cobrar; el request solo sirve para detectar discrepancias.

## Pendientes abiertos (fixes posteriores)
- Cupón: validarlo contra la sesión y marcarlo como usado al pagar (B-4).
- Token de purga de caché escrito en código y en `Web.config` versionados (`TiendaCacheNotificador`): sacarlo y rotarlo.
- C-2: `SyncCheckoutCartToCliente` y contra entrega vacían el carrito del `CLIENTE_ID` del request sin verificar la sesión.
- Registro web de cliente existente duplica filas en `CLIENTE` (caso 18492019391).

Proyecto: [[KOC]]
