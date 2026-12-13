---
tags: [Smart Logic Solutions, fix]
---
# Fix - Textos del conteo ciego (v2.15.1)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `fix/136-textos-conteo` (base v2.15.0), issue #136.

## Problemas
1. `Cierre_Caja.js` concatenaba `MSG_CONTEO.SE_VERA` (singular) tras «Los montos de los mensajeros»: «se verá».
2. Los diálogos SweetAlert «Confirmar conteo» y «Corregir conteo» partían el texto del botón en dos líneas (el estilo global fija `.sweet-alert` en 320 px y los botones en `flex:1`).

## Solución
- Nuevo `MSG_CONTEO.MONTOS_MENSAJEROS_OCULTOS` en `Cierre_Caja_Reglas.js` («se verán»), usado en `Cierre_Caja.js`. No quedan otras concatenaciones de `SE_VERA` con sujeto plural (el resto usa el mensaje completo).
- Los dos `swal` usan `customClass: "swal-conteo"`; la vista `Cierre_Caja.cshtml` define ancho `min(440px, 94vw)` y `white-space: nowrap` solo para esa clase.
- Novedad 2.15.1 (Corregido, Interno), clave NOVEDADES `2026-12-v2151`, README actualizado.

## Pruebas
2 pruebas JS nuevas en `Tests/CierreCaja/cierre-caja-conteo-ciego-revision.test.js`. `node --test Tests`: 620 pass, 0 fail.
