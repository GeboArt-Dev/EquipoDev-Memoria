---
tags: [portal-institucional-lmd, adr, indice]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
---
# Índice de ADR P1 - Parte 2 (ADR 005 a 007)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Specs: [[Indice de Specs P1]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido]] · Medición: [[Matriz de Eventos de Medicion]] · Autonomía: [[Decision - Autonomia de Ejecucion 2026-11-19]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]]

La parte 1 (ADR 001 a 004) cubre las Specs 1, 2, 3 y 7. Los nombres de esas notas se asumen con el patrón `ADR <NNN> - <slug de la Spec>` `[Probable]`.

| ADR | Spec | UX | Historias | Sprint | CA | Archivos nuevos clave |
|---|---|---|---|---|---|---|
| [[ADR 005 - cabecera-pie-migas-y-herramientas]] | [[Spec - cabecera-pie-migas-y-herramientas]] | [[UX - cabecera-pie-migas-y-herramientas]] | HU-15.2, HU-20.2, HU-15.3, HU-20.3, HU-18.3, HU-20.4 | S5-S7 (HU-20.4 en S9) | CA-17, CA-05 (axe) | `inc/breadcrumbs.php`, `inc/navigation.php`, `inc/class-lmd-menu-walker.php`, `template-parts/header/site-header.php`, `template-parts/footer/site-footer.php`, `components/{migas,toolbar,page-tools}.php`, `assets/js/{header,toolbar}.js`, `assets/css/print.css` |
| [[ADR 006 - seo-busqueda-y-mapa-del-sitio]] | [[Spec - seo-busqueda-y-mapa-del-sitio]] | [[UX - seo-busqueda-y-mapa-del-sitio]] | HU-15.1, HU-15.4, HU-15.5 | S6-S7 | CA-14, CA-15, CA-16 | `inc/{seo,search,sitemap,sitemap-tree}.php`, `search.php`, `searchform.php`, `page-mapa-del-sitio.php`, `template-parts/search/*` |
| [[ADR 007 - medicion-ga4-y-consentimiento]] | [[Spec - medicion-ga4-y-consentimiento]] | [[UX - medicion-ga4-y-consentimiento]] | HU-17.1, HU-17.2, HU-17.3, HU-17.4 | S6-S7 (HU-17.4 en S9) | CA-12, CA-13 | `inc/privacy.php`, `components/consentimiento.php`, `assets/js/{consent,medicion}.js` |

**Cobertura de la parte 2:** CA-12, CA-13, CA-14, CA-15, CA-16, CA-17 y la parte axe de CA-05 (7 de 7 asignados a las Specs 4-6).

## Dependencias con la parte 1
| Necesita | De | Para |
|---|---|---|
| `lmd_get_option()`, esquema `lmd_portal_options` con `paginas.cookies`, `lmd_main_open( $args )`, `lmd_skip_link()`, `inc/template-tags.php` | ADR 001 (frontera y opciones) | Los tres ADR |
| `lmd_get_sellos_vigentes()`, `stamps.php` reescrito, `lmd_lugar`, DS-05 (`codigo_one`), `meta.frescura` | ADR 002 (integridad, sellos y directorio) | ADR 005 pie, ADR 006 JSON-LD, ADR 007 eventos del directorio |
| `tokens.css`, `assets.php` reescrito, sprite, SRI de `official-header`, `rem` en el CSS, `id="territorio"`, `lmd_home_sections` | ADR 003 (activos y portada D4) | ADR 005 cabecera y barra, ADR 006 enlace "Explorar los municipios" |
| Arnés PHPUnit, `tests/js/`, exclusión de `tests/` del artefacto | ADR 004 (seguridad, pruebas y artefacto) | Casos PHPUnit 15-17; mientras tanto, `wp eval-file` en `lmd.local` |

## Decisiones tomadas por autonomía en esta parte
1. 5 redes en todos los anchos; placa blanca bajo el logo provisional del pie.
2. Ventanillas e Instituciones como ubicaciones de menú; Portales como lista fija del Kit.
3. Acordeones del pie por mejora progresiva, no `<details>` (desviación justificada del marco §2.3).
4. Un único bloque JSON-LD `@graph` por página (incluye `BreadcrumbList`).
5. `/sitemap.xml` con 301 propio en `parse_request`; proveedor `users` del sitemap desactivado.
6. Búsqueda con alcance `page` + `post` + `service`, 10 por página; consulta vacía sin SQL; error con 503.
7. Banner renderizado en servidor y gobernado en cliente (caché de página intacta); `medicion.js` solo tras consentimiento; duración de la decisión 180 días por defecto.
8. El término de búsqueda no se envía a GA4 ni redactado; `page_title` y `page_location` saneados.

## Pendientes para otros roles
- **product-owner**: ajustar en [[Spec - medicion-ga4-y-consentimiento]] las etiquetas de HU-17.1 ("Aceptar"/"Rechazar") y el criterio 3 de HU-17.3 (el término no se envía). Sin ese ajuste, QA cerrará esos criterios por la versión más estricta de ADR 007.
- **Comunicaciones**: listado de Ventanillas e Instituciones; paquete de marca (HU-T6).
- **Jurídica**: textos del banner y duración de la decisión (HU-04.1).
- **Dueño (Nivel 3)**: página `mapa-del-sitio` en producción, propiedad GA4 y constante, inventario de plugins SEO y de analítica (HU-01.1).

Las tres notas se marcan "propuesto→aprobado por autonomía". `Inicio.md` no se modificó (ver informe).
