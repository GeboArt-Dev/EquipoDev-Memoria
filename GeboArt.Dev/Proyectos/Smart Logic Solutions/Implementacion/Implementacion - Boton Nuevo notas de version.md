---
tags: [SLS, implementacion]
---
# Implementacion - Boton Nuevo notas de version (v2.2.0)
Enlace: [[SLS]]

- Pie del menu (`Views/Shared/_Menu.cshtml`): boton "Nuevo" destellante + "SLS vX.Y.Z" clicable; abren modal con notas (Nuevo/Mejorado/Corregido).
- Datos y logica: `Js/Notas_Version.js` (un objeto por version). Sin notas de la version actual no se muestra nada.
- Persistencia: progreso por usuario del servidor, clave `notas-<version>` (Ayuda/Recorrido y Recorrido_Completar); sobrevive a dispositivos y reaparece al cambiar AppVersion.
- CSS en `CSS/Entrenamiento.css` con `prefers-reduced-motion`.
- Aviso automatico de Tutor.js se mantiene; texto corregido a "Inicio E.".
- Causa probable de que no saliera el aviso: ver informe (SLS_ACTUANDO, despliegue/cache, fallo silencioso del endpoint).
- Tests: Test_Notas001_*, Tests/Notas (node); CI glob ampliado.

## Correcciones tras review
- SLS_ACTUANDO: no consulta ni marca visto (abrir notas sigue posible).
- "SLS vX.Y.Z" siempre visible; deshabilitado si no hay notas o sin JS.
- Test C# ya no depende de AppVersion (exige entrada 2.2.0).
- Foco vuelve a la version al cerrar el modal.
- Campo `audiencia` (2.2.0: Cliente, Interno) en `debeDestellar(version, veces, lista, tipo)`; tests node.
- Etiquetas unificadas en un solo cambio en Tutor.js y Notas_Version.js.

## Segunda correccion (prueba del dueno)
- Version vuelve a ser texto plano; pastilla "Nuevo" ambar con icono fa-gift, pulso+escala 1.5 s, reduced-motion sin animacion.
- Sin `audiencia` en 2.2.0; fail-open si Recorrido falla; en "Actuar como" se muestra sin marcar visto.
- Layout carga Notas_Version.js y Entrenamiento.css con hash de archivo (`VersionArchivosFilter.Archivo`), no solo AppVersion (misma version redesplegada = cache vieja).
- Captura: scratchpad/boton-nuevo/pie.png

## Tercera correccion (ajustes del dueno)
- Pastilla con los valores exactos del dueno (21px, 0.6rem), icono fa-circle-info (FA 6.5.1), pulso escala 1.15.
- El clic llama `SLS_Tutor.mostrarNovedades({forzar:true})`: mismo modal "Hicimos cambios en SLS" con enlaces a tutoriales; seccion superior desde Notas_Version.js (Nuevo/Mejorado/Corregido) para tipos no Delivery, o CAMBIOS si no hay nota/Delivery.
- Clave unica `SLS_Tutor.claveNovedades()`: `notas-<version>` si hay nota (no Delivery), si no la `novedades-...` previa. Aviso automatico y pastilla la comparten; evento `sls:novedades-vistas` oculta la pastilla. Con SLS_ACTUANDO no se marca visto.
- Modal propio de Notas_Version.js eliminado.
- PNG: scratchpad/boton-nuevo/pie.png y modal.png

## Cuarta correccion (boton circular)
- Causa de "no destella": con "Efectos de animacion" desactivados en Windows aplica prefers-reduced-motion y la regla anterior ponia `animation: none`; ademas el halo de 14px se recortaba por el overflow del pie/sidebar.
- Ahora: circulo 24px solo icono fa-circle-info, siempre visible; sin movimiento en reduced-motion se usa `sls-nuevo-brillo` (solo box-shadow, sin transform); halo <= 6px con padding vertical en el pie.
- Tooltip Bootstrap (hover/focus) + aria-label; si no hay nota de la version queda estatico y abre CAMBIOS. Tras ver las notas pierde la clase de animacion (sigue visible).
- PNG: scratchpad/boton-nuevo/pie-destella.png, pie-visto.png, pie-tooltip.png

## Quinta correccion (dos estados + punto rojo)
- Icono fa-info (i sola, negrita). Base discreta (#343a40, borde #6c757d, icono #ced4da, hover/focus #f8f9fa). Clase `.sls-notas-nuevo-btn--nuevo`: degradado amarillo, halo (reduced-motion: solo brillo) y punto rojo #fa5252 via ::after. Se quita con `sls:novedades-vistas`/clic.
- aria-label y tooltip: "hay novedades sin leer" solo en estado nuevo (`textoBoton`).
- PNG: scratchpad/boton-nuevo/pie-nuevo(.png, -3x), pie-visto(.png, -3x)
