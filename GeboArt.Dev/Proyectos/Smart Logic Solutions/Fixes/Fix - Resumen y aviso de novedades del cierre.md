---
tags: [Smart Logic Solutions, fix]
---
# Fix - Resumen y aviso de novedades del cierre (v2.17.2, issue 136)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Origen: rediseño ADR 015 (ver Dev - Rediseño Cierre de caja frontend y UX - Rediseño Cierre de caja).

## 1. Resumen fijo sin espacio en 768-1279 px
- Causa: aside `col-lg-4` (1/3 de la fila, ~330 px a 992-1279 px con el menú lateral) no aloja las tablas Contado/Efectivo/Transferencias/Total; scroll horizontal y montos partidos.
- Solución: breakpoint `xl`. Aside `col-xl-4 d-none d-xl-block`, columna principal `col-12 col-xl-8`, resumen en línea `d-none d-sm-block d-xl-none` (576-1199 px, ancho completo). Móvil (<576) sin cambios (barra inferior). Sin CSS nuevo.
- Prueba: Tests/CierreCaja/cierre-caja-resumen-ancho.test.js (estática) y RD8 actualizada.

## 2. Aviso de novedades omitía notas
- Causa: Tutor.js usaba una sola clave `notas-<versión actual>` (progreso por usuario en servidor, endpoint Ayuda/Recorrido), sin mirar notas anteriores.
- Solución: `Notas_Version.notasRecientes` (misma versión menor X.Y hasta la actual, con puntos para el tipo `para`, máx. 5) y `notasPendientes` (filtra las vistas). Tutor consulta cada clave, muestra las no vistas con título por versión y al cerrar completa todas. El botón «Nuevo» (forzar) muestra las mismas notas.
- Decisión: tope por versión menor y 5 evita saturar a usuarios nuevos; si una consulta falla no se muestra aviso.
- Novedad 2.17.2 (Interno) y clave `2026-12-v2172`. Pruebas: 793 JS en verde; C# sin cambios (2491).
