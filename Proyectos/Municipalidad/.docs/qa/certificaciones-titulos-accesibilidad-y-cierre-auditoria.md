# QA: Certificaciones, títulos, accesibilidad y cierre de auditoría

**Veredicto: RECHAZADO**  
**Alcance:** validación estática de los cambios implementados para el ADR 001. No se ejecutó WordPress ni pruebas de navegador.

## Resultados por criterio

| Historia | Resultado | Evidencia / brecha |
|---|---|---|
| HU-1: Consulta de certificaciones | RECHAZADO | Footer padre light/dark ahora incluye un solo `<details>` y una sola llamada al partial; se evita el render/query duplicado entre variantes. Sin embargo, `stamps.php` y `[certificaciones]` aún consultan con `posts_per_page => -1`. No se implementó máximo ni paginación, por lo que el criterio funcional no está cubierto. |
| HU-2: Presentación segura de títulos | PARCIAL | Las salidas textuales PHP de títulos y breadcrumbs revisadas usan `esc_html()`. El organigrama ahora crea los elementos de título con `textContent` antes de serializarlos. No se pudo validar el DOM ni el comportamiento real con títulos de prueba. |
| HU-3: Verificación de staging | PENDIENTE | No se confirmaron tema, plugins, roles/capabilities, filtros de título, uso del shortcode ni permisos efectivos en staging. |
| HU-4: Cierre de auditoría | PENDIENTE | La auditoría previa sigue incompleta; faltan la validación final del candidato de cardinalidad, el critic final aceptado y validadores oficiales en entorno compatible. |
| HU-5: Metadatos SEO (opcional) | NO EVALUADO | No se renderizaron páginas para comprobar duplicación con SiteSEO. |
| HU-6: Accesibilidad (opcional) | PARCIAL | Los enlaces sociales de ambos footers tienen `aria-label`; sus iconos decorativos tienen `aria-hidden`. El disclosure nativo y el foco visible están en la fuente. No se ejecutó evaluación WCAG 2.1 AA con teclado, lector de pantalla o navegador. |

## Comprobaciones realizadas

- Diagnósticos del editor: sin errores en los PHP, JavaScript y CSS modificados.
- `git diff --check`: pasó.
- Búsqueda estática: no quedan las ramas/IDs del acordeón doble anterior ni interpolaciones directas de `d.data.name` o `staff.name` en el HTML del organigrama.
- `php -l`: no se pudo ejecutar; el CLI `php` no está en `PATH`.
- Suite automatizada: no existe en el repositorio.
- WordPress aislado, navegador, pruebas de escritura y mediciones de rendimiento: no ejecutados.

## Bloqueo y siguiente paso

Para reanudar QA de HU-1, el dueño debe aprobar si el listado debe preservar todos los certificados en una vista, limitar el número mostrado o paginar, además del orden. No fijar un máximo arbitrario ni ocultar contenido sin aprobación. Una vez decidido, Backend/Frontend debe implementar ese comportamiento y QA debe repetir la prueba con fixtures pequeños en WordPress aislado. Después se requiere validación autorizada en staging para HU-3/HU-4 y evaluación WCAG del alcance acordado.

**No hay vulnerabilidades confirmadas por esta QA; el rechazo indica criterios de aceptación pendientes, no una conclusión de explotación.**
