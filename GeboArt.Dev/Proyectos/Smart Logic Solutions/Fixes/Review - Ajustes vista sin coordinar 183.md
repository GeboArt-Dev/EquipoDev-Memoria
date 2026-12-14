---
tags: [Smart Logic Solutions, review]
---
# Review - Ajustes vista sin coordinar (#183)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fecha: 13/12/2026 · Rama: fix/183-sin-coordinar-ajustes

**Veredicto: APROBADO, sin hallazgos bloqueantes.**

## Pruebas (ejecutadas por el revisor)
- `node --test` con las carpetas del CI: 737 de 737.
- MSBuild Release sin errores.
- C#, compilado con el mismo csc y la misma lista de archivos que el CI: 2484 de 2484. Pasan SC06 (coma final), SC11 (nombre con `|`) y SC16 (novedades).

## Los 6 puntos
1. **Menú que salta:** `.dropdown-menu.show` pasa de `slideIn` a `fadeInMenu` (solo opacidad) en Layout.css y site-styles.min.css. Ya no pisa el transform de Popper. Afecta a todos los menús, pero solo quita el deslizamiento. `@keyframes slideIn` sigue definido, así que no quedan referencias rotas.
2. **Botón de ayuda encima del menú:** el menú de `#waScPagina` tiene z-index 1060 y el botón `.sls-ayuda-boton` 1040. Ningún contenedor limita ese valor.
3. **Coma final:** `SinCoordinar.cs` aplica `Trim().TrimEnd(',')`.
4. **Nombre con `|`:** `TraductorErroresBot.Gestionada()` corta en la última barra (`LastIndexOf('|')`).
5. **Conexión al salir de la vista:** `cargar()` y `alCambiarEstado` se cortan con `!vivo()`, `partial-loaded.waScNav` llama a `detener()` y `detener()` libera ese evento.
6. **ADR 016:** tiene la nota sobre `SUBMOTIVO='SIN_WHATSAPP'`.

## Otros
- **Seguridad:** sin entradas nuevas, sin secretos y sin HTML sin escapar.
- **Restricciones:** no se tocaron VERSION, Web.config ni migraciones.
- **Novedades:** nota 2.16.3 solo para Interno, clave de Tutor `2026-12-v2163` y README con la entrada v2.16.3.
- **Commit:** debe ser de tipo `fix:` para que el CI saque la 2.16.3.
