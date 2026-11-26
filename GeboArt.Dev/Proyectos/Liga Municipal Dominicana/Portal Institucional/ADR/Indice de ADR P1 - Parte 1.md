---
tags: [portal-institucional-lmd, adr, indice]
fecha: 2026-11-21
historia: HU-PR3
estado: "propuesto→aprobado por autonomía"
---
# Índice de ADR P1 - Parte 1

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Specs: [[Indice de Specs P1]] · Marco: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] · Entorno: [[Decision - Entorno Aislado Local 2026-11-21]] · Autonomía: [[Decision - Autonomia de Ejecucion 2026-11-19]]

Los ADR de la Parte 1 cubren las Specs 1, 2, 3 y 7 del índice de Specs. Los marcados como "aprobado por autonomía" quedan listos para backend-dev, frontend-dev y qa-engineer.

| ADR | Spec | UX | Historias | CA | Sprint | Depende de |
|---|---|---|---|---|---|---|
| [[ADR 001 - frontera-padre-hijo-y-opciones-del-tema]] | [[Spec - frontera-padre-hijo-y-opciones-del-tema]] | No aplica | HU-10.1 a HU-10.4, HU-18.5 | CA-03, CA-04, CA-05 | S4 (HU-18.5 en S8) | Runner del ADR 004 |
| [[ADR 002 - integridad-de-datos-sellos-y-directorio]] | [[Spec - integridad-de-datos-sellos-y-directorio]] | [[UX - integridad-de-datos-sellos-y-directorio]] | HU-11.1 a HU-11.4, HU-12.1 a HU-12.3, HU-19.1, HU-19.2 | CA-01, CA-02, CA-06, CA-07, CA-08 | S4 a S8 | ADR 001, ADR 004 (secretos), HU-03.1 |
| [[ADR 003 - activos-base-y-portada-d4]] | [[Spec - activos-base-y-portada-d4]] | [[UX - activos-base-y-portada-d4]] | HU-13.1 a HU-13.3, HU-14.1 a HU-14.4, HU-18.4 | CA-10, CA-11, CA-18 | S4 a S6 (HU-14.3 y HU-18.4 en S8) | ADR 001, ADR 002 |
| [[ADR 004 - seguridad-pruebas-y-artefacto-de-release]] | [[Spec - seguridad-pruebas-y-artefacto-de-release]] | No aplica | HU-16.1 a HU-16.3, HU-11.5, HU-18.1, HU-18.2, HU-T8 | CA-09, CA-19, CA-20 | S3 a S8 | — |

**Cobertura:** 14 de los 20 CA (CA-01 a CA-11 y CA-18 a CA-20). Los ADR de la Parte 2 cubren CA-12 a CA-17.

**Orden de arranque recomendado:**
1. ADR 004, tarea 1 (runner en lmd.local, S3).
2. ADR 001, tareas 1 a 7.
3. ADR 003, tareas 1 y 2, y ADR 002, tareas 1 a 3 (S4).
4. El resto según el sprint de cada tarea.

## Decisiones de equipo del ciclo aplicadas
| Decisión | Dónde |
|---|---|
| Fecha "21 de noviembre de 2026" con `datetime` ISO | `lmd_time()` y `lmd_fecha_texto()` (ADR 001 §5.1); sellos y chips (ADR 002); noticias y Dato (ADR 003). Resuelve la pregunta 2 de la UX de integridad |
| Carrusel sin autoplay por defecto y Pausa obligatoria si se activa | Opción `portada.noticias.carrusel_autoplay` (ADR 001 §5.2) y `carousel.js` (ADR 003 §5.4). Resuelve la pregunta 1 de la UX de portada |
| Nueva opción `paginas.cookies` | Ruta canónica `enlaces_legales.cookies_page_id`, con **alias** `lmd_get_option( 'paginas.cookies' )` (ADR 001 §5.2) |
| 5 redes visibles en móvil | El esquema tiene exactamente 5 redes (ADR 001 §5.2). Su presentación la define el ADR de pie (Parte 2) |
| Banner con Aceptar/Rechazar y `role=region` | Punto de inserción `lmd_after_header` (ADR 001 §5.1). El diseño lo da el ADR de medición (Parte 2) |

## Ajustes al ADR-Hibrido (justificados en cada ADR)
| Ajuste | ADR | Motivo |
|---|---|---|
| Sin `@layer` en P1 | 003 §2 | Las capas pierden frente al SDD y Bootstrap, que no van en capa (CSS Cascade 5) `[Seguro]` |
| Poppins solo en el subconjunto `latin` | 003 §2 | El español está cubierto en U+0000-00FF `[Seguro]` |
| Errores normalizados en `rest_post_dispatch` (no en `rest_request_after_callbacks`) | 002 §4 | Un único punto que también recibe los errores de validación y de ruta `[Probable]` |
| CPT `certificacion` no público | 002 §5.4 | Hoy expone los sellos vencidos por URL y por REST `[Seguro]` |
| Traza de los indicadores como instantánea JSON en `post_content` | 002 §5.3 | Revisión determinista, sin depender del orden de `revisions_enabled` `[Probable]` |
| Migración en simulación por defecto (`--ejecutar` para escribir) | 001 §5.3 | Más seguro que un `--dry-run` opcional |
| Release P1 = 2.0.0 (prereleases `2.0.0-alpha.N`) | 004 §2 | Cambios incompatibles de configuración y de contenido público (SemVer) |
| Runner PHP sin Composer en lmd.local; PHPUnit opcional | 004 §2 | Cubre CA-19 con la autorización vigente |
| Transparencia con `home_url( '/transparencia/' )`, sin opción nueva | 003 §4 | Es una ruta del mismo sitio, no un dato editorial |

## Hallazgos nuevos no recogidos en el ADR-Hibrido
- `[Seguro]` Con el hijo activo, `archive.php`, `home.php` y `page-quienes-somos.php` del padre generan **`<main>` anidados**: la cabecera del hijo abre uno y la plantilla abre otro (ADR 001).
- `[Seguro]` El CPT `certificacion` es público y está en REST (ADR 002).
- `[Seguro]` El padre no tiene `single.php` (ADR 001).
- `[Seguro]` Terceros adicionales: `d3js.org` en el organigrama, `<script>` de Bootstrap sueltos en 3 template parts, y un `@import` de Google Fonts en `components.css` (ADR 003).
- `[Seguro]` Hay valores por defecto inventados en la mesa de ayuda (`inc/home.php:223-229`) (ADR 002).
- `[Seguro]` El plugin `wp-accessibility` está instalado en lmd.local y puede duplicar la barra de herramientas y el contraste (ADR 002 y ADR 003).
- `[Seguro]` La raíz WordPress de lmd.local está un nivel `app/public` por debajo de la ruta registrada en la Decisión de entorno (ADR 001 §0).

## Fe de erratas
- ADR 002 §5.7, prueba 1: la ruta `GET /lmd/v1/salud/metm` la registra **el tema** con `register_rest_route`, no el núcleo.
- ADR 002 §5.6: los metadatos `_lmd_page_maintenance_*` se conservan. Si en el futuro se decide borrarlos, se hará con un subcomando propio de `wp lmd`, en Nivel 3.

## Coordinación con la Parte 2
| Contrato que la Parte 2 debe respetar | Origen |
|---|---|
| `lmd_breadcrumbs()` y `lmd_toolbar()` cargan `template-parts/components/{migas,toolbar}.php`; la Parte 2 rellena esos template parts | ADR 001 §5.1 |
| La barra de herramientas se coloca en la portada después de Territorio, con `lmd_toolbar( array( 'contexto' => 'portada' ) )` | ADR 003 §5.3 |
| El script inline del `<head>` es `lmd_print_head_bootstrap()`, con `wp_head` prioridad 0; la Parte 2 lo extiende para las preferencias | ADR 003 §5.1 |
| El contenedor de sellos del pie solo se imprime si `lmd_get_sellos_vigentes()` no está vacío | ADR 002 §5.4 |
| Remix Icon como fuente se retira cuando el ADR de cabecera sustituya las clases `ri-*` por `lmd_icon()` | ADR 003 §5.1 |
| Metadatos, OG y canonical pasan a `wp_head` en el ADR de SEO; `search.php` la crea la Spec de SEO | ADR 001 §5.4 |
| Los controles del Customizer para `medicion.*` los define el ADR de medición; los settings ya existen | ADR 001 §5.2 |
| `lmd_official_header_enabled`, el logo y el estilo de cabecera y pie los resuelve el ADR de cabecera y pie | ADR 001 §5.2 |

## Preguntas abiertas que no bloquean el inicio
- **HU-03.1 (contrato con METM):** cabecera de autenticación (por defecto `bearer`), parámetros sin duplicar, `codigo_oficial` y hosts de ficha. Cada punto se puede configurar por constante, sin cambiar código.
- **Q4:** responsable de los indicadores y de verificar los sellos (capacidad `edit_pages` provisional).
- **Q9:** formato numérico de las cifras (`number_format_i18n` provisional).
- **Comunicaciones:** regla de "sin lugar, fuera de la portada" (filtro `lmd_home_requiere_lugar`).
- **Spec 1:** dominios de correo admitidos (filtro `lmd_portal_correo_dominios`) y roles con acceso al panel.
- **Frase del hero A o B:** sin decisión, se publica solo el H1.
