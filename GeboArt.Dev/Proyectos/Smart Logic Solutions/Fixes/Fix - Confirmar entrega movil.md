---
tags: [smart-logic-solutions, fix]
---
# Fix - Confirmar entrega movil (#301)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Versión: 2.33.2 (parche) · Fecha: 2026-12-16 · Rama: claude/fix-301-confirmar-entrega-fc0575 (commit 805232c)

## Síntoma
En la app del mensajero (`/Delivery/Home`, Mis entregas), la ventana «Entregar factura» dejaba los botones «Cancelar» y «Confirmar entrega» pegados al fondo. En iPhone con Safari (navegación privada) quedaban fuera de pantalla y no se podía confirmar la entrega.

## Causa raíz
En `CSS/Mensajero/Mensajero.css` (≤575px), `#MJ_Entregar` usaba `.modal-dialog{min-height:100%}`, `.modal-content{min-height:100vh}` y `.modal-body{flex:1}`. El cuerpo crecía y empujaba el pie al fondo del viewport; en iOS Safari 100vh es mayor que el área visible.

## Arreglo
- Se quitan alturas de pantalla y `flex:1`; `align-items:flex-start`. El pie queda justo bajo el contenido y se desplaza con él.
- Aplicado a `#MJ_Entregar` y `#MJ_Devolver` (No entregada). Botones del pie con 44px mínimo. CSS limitado por id a la app del mensajero.
- Novedad 2.33.2 en `Notas_Version.js` (Delivery, Interno), NOVEDADES `2026-12-v2332` en `Tutor.js`, README.
- Prueba nueva `Tests/Mensajero/mensajero-pie-modales.test.js` (4 casos). Suite JS: 1359/1359.

## QA y revisión
- QA: APROBADO (criterios por lectura de CSS y pruebas).
- Reviewer: APROBADO, 2 menores: Devolver pasa a ancho completo en móvil (confirmar visualmente); regex de la prueba ampliada a Devolver (corregido).

## Pendiente
- Prueba visual en development.slsrd.com a 375×667 y 390×844 tras desplegar.

## Aprendizaje
Evitar `100vh` y pies empujados con `flex:1` en modales móviles: en iOS Safari el pie puede quedar fuera de pantalla. Preferir pie en flujo bajo el contenido.
