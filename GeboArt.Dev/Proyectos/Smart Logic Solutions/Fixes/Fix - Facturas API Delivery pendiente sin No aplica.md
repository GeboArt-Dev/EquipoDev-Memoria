---
tags: [smart-logic-solutions, fix]
---
# Fix - Facturas API Delivery pendiente sin No aplica

[[Proyectos/Smart Logic Solutions/Inicio]]

Versión: 2.9.1 (parche). Rama `fix/wa-api-delivery-pendiente`. Veredicto QA: APROBADO.

## Causa raíz
En Inicio > Facturas API, `WA_Api.htmlCelda` mostraba «No aplica» siempre que la fila no traía `DELIVERY_CODIGO_ID`. Ese id lo calcula `sp_Api_Factura_Listar_Admin` (migración 023) solo con `ESTADO >= 2`, así que una factura Delivery (`TIPO_FACTURA = 2`) aún Pendiente quedaba igual que un Envío, aunque el bot la coordinará al recibirse en almacén.

## Fix
- `Js/WhatsAppBot/WA_Api.js`: nueva `esDelivery(row)` (`TIPO_FACTURA` 2; 1 = Envío). Envío conserva «No aplica»; Delivery sin id muestra chip gris «Por recibir» con título «El bot le escribirá cuando se reciba en almacén» (y texto oculto accesible).
- `CSS/WhatsAppBot/WhatsAppBot.css`: `.wa-por-recibir` comparte el estilo gris (contraste >= 4.5:1) de `.wa-no-aplica`.
- Filtros sin cambios: «Todas» la muestra; los filtros del bot no la incluyen.
- `Notas_Version.js` 2.9.1 (corregido, Interno, con «Dónde:», 97 caracteres) y clave del Tutor `2026-12-v291`.

## Verificación
- Campo confirmado: `sp_Api_Factura_Listar_Admin` (023 up, línea 401) devuelve `FA.TIPO_FACTURA`; `Api_Factura.TIPO_FACTURA` es int; `Factura_API.js` pinta 1 = Envío, otro = Delivery; los SQL de asignación usan 1 = Envío, 2 = Delivery.
- Tests (`Tests/WhatsAppBot/wa-api.test.js`): Envío = «No aplica» (3 modos); Delivery pendiente = «Por recibir» sin «No aplica», chip ni esqueleto; `coincideFila` TODAS true y SIN_WHATSAPP false.
- `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot`: 355 pasan, 0 fallan.
- C#: no compilado (sin `packages/` en el worktree). Revisión estática: los tests que leen `Notas_Version.js` (límite de 120, anticipo, bot, notas 2.3.0) y la clave del Tutor (`v2[5-9]\d`) no se rompen con la entrada 2.9.1.
