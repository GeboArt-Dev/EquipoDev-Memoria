---
tags: [smart-logic-solutions, fix]
---
# Fix - 211 registro orden consola

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Issue #211, rama `fix/211-registro-orden-consola`, versión de la nota 2.21.1 (sobre 2.21.0 de #202).

## RCA
En `Home_Empresas.js`, tras guardar, se llamaba `.modal("hide")` y luego se comprobaba `hasClass("show")` para decidir si esperar `hidden.bs.modal`. Bootstrap quita `show` al instante, la comprobación daba falso, la etiqueta se abría de inmediato y el formulario se destruía (dispose + contenedor vaciado) con la animación en curso: `Cannot read properties of null (reading 'style')` en `_hideModal`. Mismo patrón en Entrega a domicilio y Envío nacional. `HE_Cambiar_Tipo_Factura` ya esperaba `hidden.bs.modal` (sin cambio).

## Corrección
- Nuevo `Js/Home_E/Home_Empresas_Cierre.js` con `HE_Cierre.alCerrar($modal, accion)`: guarda si estaba abierto antes de cerrar, cierra y ejecuta la acción una sola vez en `hidden.bs.modal` (respaldo 800 ms).
- Ambos guardados lo usan; se quitó el `.modal("hide")` previo. Cargado en `Home_Empresas.cshtml` y registrado en el csproj.
- Tutor: clave `2026-12-v2211` en los tres tipos (se quitó de una prueba la comparación contra Cliente) (la expresión de Anticipo 003 queda original).

## Pruebas
10 JS nuevas en `Tests/Ordenes/cierre-modal.test.js` y `cierre-modal-bordes.test.js` (el glob del CI ya recoge `Tests/Ordenes`). Totales: C# 2779, JS 1080, todo en verde; MSBuild Debug sin errores.

## Versión
2.21.1: #202 entra primero como 2.21.0.
