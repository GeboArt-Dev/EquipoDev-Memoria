# ADR 003: Adaptación de Portada Home Stitch: Desktop vs. Móvil

**Estado:** Propuesto para revisión — **ADR listo para aprobación del dueño**.  
**Fecha:** 14 de octubre de 2026.  
**Autor:** Arquitecto de Software (`equipo-dev`).  
**Proyecto:** Portal Institucional Liga Municipal Dominicana (LMD).  
**Repositorio:** `wp-content/themes` (`liga-municipal-dominicana` y `liga-municipal-dominicana-child`).  
**Entradas obligatorias:**
- Especificación aprobada: `docs/specs/adaptacion-home-stitch-desktop-movil.md`
- Diseño UI/UX completado: `docs/ux/adaptacion-home-stitch-desktop-movil.md`
- Sistema de diseño de referencia: `.desing-system/portal_c_vico_municipal_dominicano/DESIGN.md` y exportaciones Stitch (`inicio_desktop...` e `inicio_m_vil...`)
- Reglas y convenciones: `AGENTS.md`, `CLAUDE.md` y ADR base `docs/adr/002-home-stitch-y-paginas-interiores.md`.

---

## 1. Contexto y Alcance

Este registro arquitectónico (ADR) define la solución técnica para implementar la adaptación de la portada Stitch en versiones escritorio y móvil dentro del marco institucional de la Liga Municipal Dominicana, cubriendo las 10 historias de usuario formalmente aprobadas en `docs/specs/adaptacion-home-stitch-desktop-movil.md`:

- **HU-01 (MUST):** Conservación 100% intacta del marco institucional (Header y Footer) del tema padre y de las sobrescrituras del tema hijo, sin dock móvil ni barras flotantes.
- **HU-02 (MUST):** Hero principal y carrusel de noticias destacadas responsive (380-560px desktop vs. 400px móvil adaptativo) con controles manuales accesibles.
- **HU-03 (MUST):** Franja de Cifras Clave del impacto territorial (158 municipios, 235 distritos, 98.4% transparencia, +1,420 obras) sobre fondo azul marino (`#002D5D`), en 4 columnas (desktop) vs. matriz 2x2 (móvil), articulada con `municipalidadentusmanos.gob.do`.
- **HU-04 (MUST):** Servicios Clave a Gobiernos Locales (CPT `service`) en 4 columnas (desktop) vs. matriz 2x2 (móvil) con contenedores cromáticos temáticos.
- **HU-05 (MUST):** Directorio Nacional de Gobiernos Locales articulado con `municipalidadentusmanos.gob.do` y Visor Geográfico SIG en módulo de 12 columnas (5/7 en desktop) vs. flujo apilado con ancla suave `#visor-mapa` en móvil.
- **HU-06 (MUST):** Portal de Transparencia, Rendición de Cuentas y Datos Abiertos (4 pilares institucionales: SAIP, Finanzas, DGCP, OGTIC) sobre fondo azul oscuro (`#0A2540`), en 4 columnas (desktop) vs. 2 columnas (móvil), con sellos oficiales de Ley 200-04 y DIGEIG A+.
- **HU-07 (MUST):** Sala de Prensa y Noticias Municipales (`WP_Query post`) en cuadrícula de 4 columnas (desktop) vs. feed vertical apilado (`space-y-3.5`) en móvil.
- **HU-08 (MUST):** Agenda Institucional administrable ($n$ eventos en Customizer) y Mesa de Ayuda a Gobiernos Locales con canales directos y botón dinámico de radicación de tickets (`lmd_helpdesk_ticket_url`) en cuadrícula 12 columnas (7/5 en desktop) vs. apilado vertical en móvil.
- **HU-09 (MUST):** Preservación armónica de contenidos editoriales preexistentes (CPT `testimonial` y opciones `lmd_home_highlight_*`).
- **HU-10 (MUST):** Coherencia de diseño visual con tokens DM Sans, WCAG 2.1 AA/AAA, contraste >= 4.5:1, áreas táctiles >= 44x44px y resistencia estricta a 320px de ancho viewport.

---

## 2. Decisión Arquitectónica

Se adopta una arquitectura basada en **renderizado PHP en servidor**, modularización mediante **template parts dedicados** en el tema padre, **persistencia nativa en el Customizer de WordPress**, **aislamiento CSS estricto** bajo el namespace `.lmd-home-stitch` y **scripts nativos progresivos sin frameworks externos**, garantizando que el marco original (Header, Footer, menús, scripts de OGTIC/SDD y sellos NORTIC) no sufra ninguna alteración.

### 2.1. Landmark y Encapsulamiento Padre/Hijo (`front-page.php`)

Se mantiene y refuerza el contrato arquitectónico establecido en el ADR 002:
1. `front-page.php` resuelve dinámicamente si el Header invocado por `locate_template( 'header.php' )` pertenece al tema hijo conocido (`liga-municipal-dominicana-child/header.php`) mediante comparación de rutas normalizadas (`wp_normalize_path`).
2. **Tema hijo activo:** El hijo ya abre `<main id="content" ...>` al final de su `header.php` y lo cierra al inicio de su `footer.php`. En este caso, `front-page.php` abre un `<div class="lmd-home-stitch">` y lo cierra antes de `get_footer()`, preservando la validez del árbol de accesibilidad y el skip-link nativo.
3. **Tema padre activo:** El padre no abre dicho landmark en su `header.php`. Por ende, `front-page.php` abre `<main id="content" class="lmd-home-stitch">` y lo cierra antes de `get_footer()`.
4. **H1 Semántico:** Se ubica inmediatamente al inicio del contenedor un encabezado de nivel 1 accesible para tecnologías asistivas: `<h1 class="lmd-home-sr-only"><?php echo esc_html( sprintf( __( 'Inicio — %s', 'lmd-theme' ), get_bloginfo( 'name' ) ) ); ?></h1>`.
5. **Orden canónico de secciones:**
   ```
   1. template-parts/banners/banner-carrusel.php       (Hero principal / carrusel)
   2. template-parts/home/section-stats.php            (Cifras clave territoriales)
   3. template-parts/home/section-services.php         (Servicios clave CPT 'service')
   4. template-parts/home/section-directory-sig.php    (Directorio nacional & Visor SIG)
   5. template-parts/home/section-transparency.php     (Transparencia y 4 pilares)
   6. template-parts/home/section-news.php             (Noticias y sala de prensa)
   7. template-parts/home/section-agenda-helpdesk.php  (Agenda $n$ eventos & Mesa de Ayuda)
   8. template-parts/home/section-highlights.php       (Destacados editoriales preexistentes)
   9. template-parts/home/section-testimonial.php      (Testimonios preexistentes CPT)
   ```

### 2.2. Aislamiento de Recursos (CSS / JS)

1. **Carga condicional en `inc/assets.php`:**
   - La función `lmd_enqueue_home_stitch_assets()` permanece enganchada a `wp_enqueue_scripts` con prioridad **30**.
   - Se ejecuta únicamente si `is_front_page()` es verdadero; en cualquier otra vista retorna inmediatamente.
   - Dependencias de estilo: `lmd-main` y, si está registrado en tiempo de ejecución, `lmd-child-style`.
   - Versión de archivos mediante `filemtime` para control de caché sin consultas remotas.
2. **Namespace CSS `.lmd-home-stitch`:**
   - Todo selector en `assets/css/home-stitch.css` debe comenzar por `.lmd-home-stitch` o una clase hija `.lmd-home-*`.
   - Queda estrictamente prohibido declarar reglas globales para `body`, `html`, `header`, `footer`, selectores universales no acotados o pseudo-clases `:has()` que impacten elementos fuera del contenedor.
   - Declaración de variables CSS semánticas según `DESIGN.md`: `--lmd-home-primary: #001938`, `--lmd-home-primary-container: #002D5D`, `--lmd-home-gov-blue-dark: #0A2540`, `--lmd-home-secondary: #BB001E`, `--lmd-home-canvas: #F4F6F9`, `--lmd-home-surface: #FFFFFF`.
3. **JavaScript Progresivo y Accesible (`assets/js/home-stitch.js`):**
   - Sin librerías externas (ni dependencias de jQuery o Bootstrap JS).
   - Compatible con DOM listo (`DOMContentLoaded` o ejecución diferida).
   - Control de carrusel accesible con anuncio de posición en vivo (`aria-live="polite"`).
   - Gestión accesible del ancla suave móvil hacia `#visor-mapa` transfiriendo el foco al contenedor de destino.
   - Filtrado en cliente para el selector de provincias y ayuntamientos del Directorio.

### 2.3. Componentes Afectados y Archivos del Repositorio

| Archivo | Operación | Responsabilidad Técnica |
|---|---|---|
| `liga-municipal-dominicana/front-page.php` | Modificar | Secuencia canónica de secciones y landmark condicional padre/hijo. |
| `liga-municipal-dominicana/inc/customizer.php` | Modificar | Registro de opciones para Cifras Clave, Directorio/SIG, Transparencia, Agenda ($n$ eventos) y Mesa de Ayuda (URL de tickets). |
| `liga-municipal-dominicana/inc/home.php` | Modificar | Helpers de extracción y validación de datos, control de contingencia offline, transients versionados y ganchos de invalidación en `save_post` / `before_delete_post`. |
| `liga-municipal-dominicana/inc/assets.php` | Mantener / Ajustar | Garantizar encolado exclusivo de `home-stitch.css` y `home-stitch.js` en prioridad 30 para portada. |
| `liga-municipal-dominicana/template-parts/banners/banner-carrusel.php` | Modificar | Adaptación de altura (380-560px vs. 400px), tipografía clamp y controles táctiles de 44x44px. |
| `liga-municipal-dominicana/template-parts/home/section-stats.php` | **Crear** | Franja de cifras territoriales sobre `#002D5D` (4 cols desktop vs. 2x2 móvil) con enlace de auditoría a `municipalidadentusmanos.gob.do`. |
| `liga-municipal-dominicana/template-parts/home/section-services.php` | Modificar | Cuadrícula de servicios CPT `service` (4 cols desktop vs. 2x2 móvil) con contenedores de iconos temáticos cromáticos. |
| `liga-municipal-dominicana/template-parts/home/section-directory-sig.php` | **Crear** | Módulo unificado de Directorio y Visor SIG (12 cols 5/7 en desktop vs. apilado móvil con ancla `#visor-mapa`). Sustituye limpiamente a `section-map.php`. |
| `liga-municipal-dominicana/template-parts/home/section-map.php` | Deprecar / Redirigir | Redirige internamente a `section-directory-sig.php` para retrocompatibilidad de llamadas directas. |
| `liga-municipal-dominicana/template-parts/home/section-transparency.php` | **Crear** | Sección de Transparencia y 4 pilares sobre `#0A2540` con insignias oficiales (4 cols desktop vs. 2 cols móvil). |
| `liga-municipal-dominicana/template-parts/home/section-news.php` | Modificar | Sala de prensa: cuadrícula 4 cols en desktop vs. feed vertical apilado en móvil (`space-y-3.5`) con imagen de 176px. |
| `liga-municipal-dominicana/template-parts/home/section-agenda-helpdesk.php` | **Crear** | Composición 12 cols (7/5 en desktop vs. apilado móvil) de Agenda dinámica ($n$ eventos) y Mesa de Ayuda con botón de tickets configurable. |
| `liga-municipal-dominicana/template-parts/home/section-contact.php` | Mantener / Deprecar | Mantenido como partial secundario; su funcionalidad se consolida en `section-agenda-helpdesk.php`. |
| `liga-municipal-dominicana/template-parts/home/section-highlights.php` | Modificar | Armonización responsive de los 3 destacados editoriales preexistentes. |
| `liga-municipal-dominicana/template-parts/home/section-testimonial.php` | Modificar | Armonización estética del CPT `testimonial` dentro del contenedor general. |
| `liga-municipal-dominicana/assets/css/home-stitch.css` | Modificar | Reglas CSS aisladas para todas las nuevas cuadrículas 2x2, feed vertical, módulo 12 cols, tokens y breakpoints. |
| `liga-municipal-dominicana/assets/js/home-stitch.js` | Modificar | Carrusel accesible, navegación suave con ancla accesible `#visor-mapa` y selector interactivo del Directorio. |

---

## 3. Alternativas Descartadas

### Alternativa 1: Solicitud remota bloqueante en tiempo real (`wp_remote_get`) a `municipalidadentusmanos.gob.do` durante el render
- **Motivo de descarte:** Viola la regla fundamental de rendimiento y resiliencia de `CLAUDE.md`: *"no hacer solicitudes remotas durante el render"*. Si el portal externo experimenta latencia de red, error 500 o indisponibilidad temporal, penalizaría de forma crítica el Time To First Byte (TTFB) de la portada de la LMD e impediría el renderizado de la página para los ciudadanos.
- **Solución elegida:** Persistencia en opciones locales del Customizer con valores oficiales certificados por defecto, complementados con un transient versionado (`lmd_home_stats_v1`) y enlace externo de auditoría (`target="_blank" rel="noopener noreferrer"`). En tiempo de ejecución, el servidor sirve los datos en 0ms sin dependencias de red síncronas.

### Alternativa 2: Inyección de Tailwind CDN en el tema para replicar directamente los mockups de Stitch
- **Motivo de descarte:** Viola las políticas de seguridad y operaciones (`CLAUDE.md`) y las buenas prácticas de WordPress. Cargar Tailwind Play CDN en producción descarga megabytes de scripts innecesarios, degrada el rendimiento de carga y colisiona catastróficamente con los estilos preexistentes de Bootstrap 5.2.1 y SDD/OGTIC en el marco institucional.
- **Solución elegida:** CSS nativo purificado, estructurado y encapsulado en `assets/css/home-stitch.css`, utilizando variables locales `--lmd-home-*` y selectores con prefijo `.lmd-home-*`.

### Alternativa 3: Implementación de un motor interno de Helpdesk / Ticketing dentro de la base de datos de WordPress
- **Motivo de descarte:** Declarado explícitamente como **WON'T** en la especificación aprobada por el dueño. Crear tablas personalizadas o CPTs de tickets, formularios de carga y flujos de soporte en WordPress añade una deuda técnica y de mantenimiento inmanejable para una institución pública que ya cuenta con mesas de ayuda y canales oficiales establecidos.
- **Solución elegida:** Desacoplamiento mediante un campo de enlace dinámico en el Customizer (`lmd_helpdesk_ticket_url`) que apunta a la plataforma oficial de tickets, con fallback automático al formulario de contacto institucional del portal.

### Alternativa 4: Creación de una base de datos relacional local de los 393 territorios (CPT `ayuntamiento`)
- **Motivo de descarte:** Redundante y proclive a desactualización administrativa. El Estado dominicano dispone del portal especializado `municipalidadentusmanos.gob.do` para consultar la información legal, presupuestaria y de autoridades de cada ayuntamiento.
- **Solución elegida:** Un listado estructurado de Provincias y Municipios en PHP/JS que redirige de manera verificada a la ficha correspondiente del ayuntamiento en `municipalidadentusmanos.gob.do`, articulando el Directorio de la portada con el sistema nacional oficial.

---

## 4. Contratos de Datos, Endpoints y Modelos

### 4.1. Opciones del Customizer (`inc/customizer.php`)

Todas las opciones residen bajo paneles y secciones semánticas en el Personalizador de WordPress con callbacks de sanitización rigurosas:

```php
// ─── 1. Sección: Cifras Clave (Métricas Territoriales) ─────────────────────────
$wp_customize->add_section( 'lmd_home_stats', array(
    'title'    => __( 'Home — Cifras Clave del Territorio', 'lmd-theme' ),
    'priority' => 180,
) );

$stats_defaults = array(
    'lmd_stats_municipios'    => '158',
    'lmd_stats_distritos'     => '235',
    'lmd_stats_transparencia' => '98.4%',
    'lmd_stats_obras'         => '+1,420',
    'lmd_stats_cutoff_date'   => 'Primer trimestre 2026',
    'lmd_stats_verify_url'    => 'https://municipalidadentusmanos.gob.do',
);

foreach ( $stats_defaults as $key => $default ) {
    $sanitize = ( 'lmd_stats_verify_url' === $key ) ? 'esc_url_raw' : 'sanitize_text_field';
    $wp_customize->add_setting( $key, array(
        'default'           => $default,
        'sanitize_callback' => $sanitize,
    ) );
}

// ─── 2. Sección: Directorio y Visor SIG ───────────────────────────────────────
$wp_customize->add_section( 'lmd_home_directory_sig', array(
    'title'    => __( 'Home — Directorio y Visor SIG', 'lmd-theme' ),
    'priority' => 195,
) );

$wp_customize->add_setting( 'lmd_home_directory_url', array(
    'default'           => 'https://municipalidadentusmanos.gob.do',
    'sanitize_callback' => 'esc_url_raw',
) );

$wp_customize->add_setting( 'lmd_home_map_url', array(
    'default'           => 'https://sig.lmd.gob.do',
    'sanitize_callback' => 'esc_url_raw',
) );

// ─── 3. Sección: Transparencia y 4 Pilares ────────────────────────────────────
$wp_customize->add_section( 'lmd_home_transparency', array(
    'title'    => __( 'Home — Transparencia y Datos Abiertos', 'lmd-theme' ),
    'priority' => 200,
) );

$transparency_pillars = array(
    'saip'    => 'https://saip.gob.do',
    'finance' => '/transparencia/presupuesto/',
    'dgcp'    => 'https://comprasdominicana.gob.do',
    'datos'   => 'https://datos.gob.do',
);

foreach ( $transparency_pillars as $pillar => $default_url ) {
    $wp_customize->add_setting( "lmd_transparency_{$pillar}_url", array(
        'default'           => $default_url,
        'sanitize_callback' => 'esc_url_raw',
    ) );
}

// ─── 4. Sección: Agenda Administrable ($n$ eventos) ───────────────────────────
$wp_customize->add_section( 'lmd_home_agenda', array(
    'title'    => __( 'Home — Agenda de Capacitación y Asambleas', 'lmd-theme' ),
    'priority' => 205,
) );

$wp_customize->add_setting( 'lmd_home_agenda_count', array(
    'default'           => 3,
    'sanitize_callback' => 'absint',
) );
$wp_customize->add_control( 'lmd_home_agenda_count', array(
    'label'       => __( 'Cantidad de eventos a mostrar', 'lmd-theme' ),
    'description' => __( 'Entre 1 y 6 eventos en la portada.', 'lmd-theme' ),
    'section'     => 'lmd_home_agenda',
    'type'        => 'number',
    'input_attrs' => array( 'min' => 1, 'max' => 6, 'step' => 1 ),
) );

for ( $i = 1; $i <= 6; $i++ ) {
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_day", array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_month", array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_type", array(
        'default'           => 'Taller Presencial',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_title", array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_location", array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_time", array(
        'default'           => '',
        'sanitize_callback' => 'sanitize_text_field',
    ) );
    $wp_customize->add_setting( "lmd_home_agenda_{$i}_url", array(
        'default'           => '',
        'sanitize_callback' => 'esc_url_raw',
    ) );
}

// ─── 5. Sección: Mesa de Ayuda y Botón de Tickets ─────────────────────────────
$wp_customize->add_section( 'lmd_home_helpdesk', array(
    'title'    => __( 'Home — Mesa de Ayuda a Gobiernos Locales', 'lmd-theme' ),
    'priority' => 210,
) );

$wp_customize->add_setting( 'lmd_helpdesk_ticket_url', array(
    'default'           => '',
    'sanitize_callback' => 'esc_url_raw',
) );
$wp_customize->add_setting( 'lmd_helpdesk_ticket_label', array(
    'default'           => __( 'Crear Ticket de Asistencia Técnica', 'lmd-theme' ),
    'sanitize_callback' => 'sanitize_text_field',
) );
```

### 4.2. Helpers de Datos en `inc/home.php`

#### 1. Helper de Cifras Clave (`lmd_home_stats()`)
```php
/**
 * Retorna las cifras territoriales oficiales con control de resiliencia y verificación.
 *
 * @return array{municipios: string, distritos: string, transparencia: string, obras: string, cutoff_date: string, verify_url: string}
 */
function lmd_home_stats(): array {
    $verify_url = lmd_home_url( get_theme_mod( 'lmd_stats_verify_url', 'https://municipalidadentusmanos.gob.do' ) );
    if ( empty( $verify_url ) ) {
        $verify_url = 'https://municipalidadentusmanos.gob.do';
    }

    $stats = array(
        'municipios'    => trim( (string) get_theme_mod( 'lmd_stats_municipios', '158' ) ),
        'distritos'     => trim( (string) get_theme_mod( 'lmd_stats_distritos', '235' ) ),
        'transparencia' => trim( (string) get_theme_mod( 'lmd_stats_transparencia', '98.4%' ) ),
        'obras'         => trim( (string) get_theme_mod( 'lmd_stats_obras', '+1,420' ) ),
        'cutoff_date'   => trim( (string) get_theme_mod( 'lmd_stats_cutoff_date', 'Primer trimestre 2026' ) ),
        'verify_url'    => $verify_url,
    );

    return apply_filters( 'lmd_home_stats_data', $stats );
}
```

#### 2. Helper de Agenda Dinámica (`lmd_home_agenda_events()`)
```php
/**
 * Retorna el listado de eventos dinámicos configurados en el Customizer.
 *
 * @return array<int, array{day: string, month: string, type: string, title: string, location: string, time: string, url: string}>
 */
function lmd_home_agenda_events(): array {
    $count = absint( get_theme_mod( 'lmd_home_agenda_count', 3 ) );
    $count = max( 1, min( 6, $count ) );
    $events = array();

    for ( $i = 1; $i <= $count; $i++ ) {
        $title = trim( (string) get_theme_mod( "lmd_home_agenda_{$i}_title", '' ) );
        $day   = trim( (string) get_theme_mod( "lmd_home_agenda_{$i}_day", '' ) );
        if ( '' === $title && '' === $day ) {
            continue;
        }

        $events[] = array(
            'day'      => $day ?: '--',
            'month'    => trim( (string) get_theme_mod( "lmd_home_agenda_{$i}_month", '' ) ) ?: 'PRÓX',
            'type'     => trim( (string) get_theme_mod( "lmd_home_agenda_{$i}_type", __( 'Taller Presencial', 'lmd-theme' ) ) ),
            'title'    => $title ?: __( 'Actividad institucional convocada', 'lmd-theme' ),
            'location' => trim( (string) get_theme_mod( "lmd_home_agenda_{$i}_location", __( 'Sede Central LMD', 'lmd-theme' ) ) ),
            'time'     => trim( (string) get_theme_mod( "lmd_home_agenda_{$i}_time", '' ) ),
            'url'      => lmd_home_url( get_theme_mod( "lmd_home_agenda_{$i}_url", '' ) ),
        );
    }

    return $events;
}
```

#### 3. Helper de Mesa de Ayuda (`lmd_home_helpdesk_data()`)
```php
/**
 * Retorna la configuración de canales de la Mesa de Ayuda y el botón dinámico de tickets.
 *
 * @return array{phone: string, phone_href: string, whatsapp_href: string, ticket_url: string, ticket_label: string}
 */
function lmd_home_helpdesk_data(): array {
    $mods       = get_theme_mods();
    $phone_raw  = isset( $mods['lmd_contact_phone'] ) ? trim( (string) $mods['lmd_contact_phone'] ) : '809-533-3141';
    $phone_num  = preg_replace( '/\D/', '', $phone_raw );
    $phone_href = $phone_num ? 'tel:' . ( str_starts_with( $phone_raw, '+' ) ? '+' : '' ) . $phone_num : 'tel:8095333141';

    $wa_raw   = isset( $mods['lmd_social_whatsapp'] ) ? trim( (string) $mods['lmd_social_whatsapp'] ) : '';
    $wa_num   = preg_replace( '/\D/', '', $wa_raw );
    $wa_href  = $wa_num ? 'https://wa.me/' . $wa_num : 'https://wa.me/18295005631';

    $ticket_url = lmd_home_url( get_theme_mod( 'lmd_helpdesk_ticket_url', '' ) );
    if ( empty( $ticket_url ) ) {
        // Fallback seguro al formulario oficial de contacto; nunca '#'
        $ticket_url = home_url( '/contacto/' );
    }

    return array(
        'phone'        => $phone_raw,
        'phone_href'   => $phone_href,
        'whatsapp_href'=> $wa_href,
        'ticket_url'   => $ticket_url,
        'ticket_label' => trim( (string) get_theme_mod( 'lmd_helpdesk_ticket_label', __( 'Crear Ticket de Asistencia Técnica', 'lmd-theme' ) ) ),
    );
}
```

#### 4. Helper de Transparencia (`lmd_home_transparency_pillars()`)
```php
/**
 * Retorna los 4 pilares de transparencia con sus etiquetas, descripciones y URLs seguras.
 *
 * @return array<string, array{tag: string, title: string, text: string, cta: string, url: string, icon: string}>
 */
function lmd_home_transparency_pillars(): array {
    $fallback_base = home_url( '/transparencia/' );

    $pillars = array(
        'saip' => array(
            'tag'   => 'SAIP',
            'title' => __( 'Acceso a la Información', 'lmd-theme' ),
            'text'  => __( 'Solicita documentos y resoluciones oficiales en línea.', 'lmd-theme' ),
            'cta'   => __( 'Iniciar solicitud', 'lmd-theme' ),
            'url'   => lmd_home_url( get_theme_mod( 'lmd_transparency_saip_url', 'https://saip.gob.do' ) ) ?: 'https://saip.gob.do',
            'icon'  => 'ri-question-answer-line',
        ),
        'finance' => array(
            'tag'   => 'FINANZAS',
            'title' => __( 'Presupuesto y Ejecución', 'lmd-theme' ),
            'text'  => __( 'Informes trimestrales y balances financieros auditados.', 'lmd-theme' ),
            'cta'   => __( 'Ver balances', 'lmd-theme' ),
            'url'   => lmd_home_url( get_theme_mod( 'lmd_transparency_finance_url', $fallback_base ) ) ?: $fallback_base,
            'icon'  => 'ri-wallet-3-line',
        ),
        'dgcp' => array(
            'tag'   => 'DGCP',
            'title' => __( 'Compras y Contrataciones', 'lmd-theme' ),
            'text'  => __( 'Licitaciones y procesos en el portal transaccional del Estado.', 'lmd-theme' ),
            'cta'   => __( 'Consultar procesos', 'lmd-theme' ),
            'url'   => lmd_home_url( get_theme_mod( 'lmd_transparency_dgcp_url', 'https://comprasdominicana.gob.do' ) ) ?: 'https://comprasdominicana.gob.do',
            'icon'  => 'ri-shopping-bag-3-line',
        ),
        'datos' => array(
            'tag'   => 'OGTIC',
            'title' => __( 'Datos Abiertos', 'lmd-theme' ),
            'text'  => __( 'Catálogo de datasets cívicos y territoriales descargables.', 'lmd-theme' ),
            'cta'   => __( 'Explorar catálogo', 'lmd-theme' ),
            'url'   => lmd_home_url( get_theme_mod( 'lmd_transparency_datos_url', 'https://datos.gob.do' ) ) ?: 'https://datos.gob.do',
            'icon'  => 'ri-database-2-line',
        ),
    );

    return $pillars;
}
```

#### 5. Listado Oficial de Provincias y Redirección del Directorio (`lmd_home_directory_dataset()`)
```php
/**
 * Retorna las 31 provincias dominicanas y el Distrito Nacional para el formulario del Directorio.
 *
 * @return array<string, string> Código y nombre de provincia.
 */
function lmd_home_provinces(): array {
    return array(
        '01' => 'Distrito Nacional', '02' => 'Azua', '03' => 'Baoruco', '04' => 'Barahona',
        '05' => 'Dajabón', '06' => 'Duarte', '07' => 'Elías Piña', '08' => 'El Seibo',
        '09' => 'Espaillat', '10' => 'Independencia', '11' => 'La Altagracia', '12' => 'La Romana',
        '13' => 'La Vega', '14' => 'María Trinidad Sánchez', '15' => 'Monte Cristi', '16' => 'Pedernales',
        '17' => 'Peravia', '18' => 'Puerto Plata', '19' => 'Hermanas Mirabal', '20' => 'Samaná',
        '21' => 'San Cristóbal', '22' => 'San Juan', '23' => 'San Pedro de Macorís', '24' => 'Sánchez Ramírez',
        '25' => 'Santiago', '26' => 'Santiago Rodríguez', '27' => 'Valverde', '28' => 'Monseñor Nouel',
        '29' => 'Monte Plata', '30' => 'Hato Mayor', '31' => 'San José de Ocoa', '32' => 'Santo Domingo'
    );
}
```

### 4.3. Estrategia de Caching e Invalidación

- **Transients versionados:**
  - `lmd_home_stitch_services_v2` (CPT `service`, límite 4, TTL 12h).
  - `lmd_home_stitch_news_v2` (Post type `post`, límite 4, TTL 12h).
  - `lmd_home_testimonial` (CPT `testimonial`, límite 1, TTL 12h).
- **Invalidación dirigida en `inc/home.php`:**
  - Enganches a `save_post`, `before_delete_post`, `trashed_post`, `untrashed_post`.
  - Comprueba si el `$post_id` es revisión o autosave antes de operar.
  - Elimina únicamente la clave del tipo de post afectado:
    ```php
    function lmd_home_clear_cache( $post_id ): void {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
            return;
        }
        $keys = array(
            'service'     => 'lmd_home_stitch_services_v2',
            'post'        => 'lmd_home_stitch_news_v2',
            'testimonial' => 'lmd_home_testimonial',
        );
        $type = get_post_type( $post_id );
        if ( isset( $keys[ $type ] ) ) {
            delete_transient( $keys[ $type ] );
        }
    }
    ```
- **Sin mutación de cursor:** Las consultas recuperadas desde transient se clonan antes de usarse (`$query = clone $cached_query; $query->rewind_posts();`) para evitar efectos colaterales de puntero interno.

---

## 5. Seguridad y Gobernanza de Datos

1. **Autenticación y Autorización:**
   - La visualización de la portada es 100% pública (solo lectura, sin sesiones requeridas).
   - La edición de opciones de Customizer se delega enteramente en la capability nativa de WordPress `edit_theme_options`, verificando nonces del Personalizador en cada guardado.
2. **Validación y Sanitización de Entradas:**
   - URLs: Se filtran estrictamente a través de `lmd_home_url()` que valida esquema (`http`, `https`), rechaza credenciales embebidas (`user:pass@`), descarta fragmentos `#` solos, esquemas peligrosos (`javascript:`, `data:`) y URLs malformadas.
   - Teléfonos: Sanitización de dígitos para el enlace `tel:` (`preg_replace( '/\D/', '', $phone )`).
   - Textos y etiquetas: Pasados por `sanitize_text_field()` o `sanitize_textarea_field()`.
   - Números: Validados mediante `absint()`.
3. **Escape Contextual en Salidas:**
   - Atributos HTML: `esc_attr()` y `esc_url()`.
   - Textos simples: `esc_html()`.
   - Extractos editoriales: `wp_kses_post()` o `the_excerpt()`.
   - Vínculos externos: Inclusión obligatoria de `target="_blank"` con `rel="noopener noreferrer"`.
4. **Resistencia a Ataques de Inyección y Supply Chain:**
   - Prohibido el uso de `eval()`, scripts externos en tiempo de ejecución o inyección de CSS arbitrario.
   - Cero consultas SQL directas (`$wpdb`); uso exclusivo de `WP_Query` y APIs nativas de WordPress.

---

## 6. Plan de Implementación Ordenado

El plan de tareas está distribuido entre `backend-dev` y `frontend-dev` con dependencias secuenciales claras:

```mermaid
flowchart TD
    T1[Tarea 1: Backend Dev - Customizer inc/customizer.php] --> T2[Tarea 2: Backend Dev - Helpers y Caching inc/home.php]
    T2 --> T3[Tarea 3: Backend Dev - Template Parts en template-parts/home/]
    T3 --> T4[Tarea 4: Frontend Dev - Estilos CSS en assets/css/home-stitch.css]
    T3 --> T5[Tarea 5: Frontend Dev - Interactividad JS en assets/js/home-stitch.js]
    T4 --> T6[Tarea 6: Backend/Frontend - Integración front-page.php y Verificación php -l]
```

### Tarea 1: Opciones del Personalizador en `inc/customizer.php`
- **Asignado a:** `backend-dev`
- **Archivos:** `liga-municipal-dominicana/inc/customizer.php`
- **Detalle:**
  1. Registrar sección `lmd_home_stats` para Cifras Clave (municipios, distritos, transparencia, obras, fecha y URL de verificación).
  2. Registrar sección `lmd_home_directory_sig` para URL del Directorio y URL del Visor SIG.
  3. Registrar sección `lmd_home_transparency` con las 4 URLs de pilares (SAIP, Finanzas, DGCP, OGTIC).
  4. Registrar sección `lmd_home_agenda` con selector de $n$ eventos y campos dinámicos para hasta 6 eventos (día, mes, tipo, título, lugar, hora y URL).
  5. Registrar sección `lmd_home_helpdesk` con URL y texto del botón dinámico de tickets.
  6. Aplicar `sanitize_callback` estricto en cada control.

### Tarea 2: Helpers de Portada, Resiliencia y Caching en `inc/home.php`
- **Asignado a:** `backend-dev`
- **Archivos:** `liga-municipal-dominicana/inc/home.php`
- **Detalle:**
  1. Actualizar transient keys a `_v2` para invalidación limpia de caché.
  2. Implementar helper `lmd_home_stats()` con control de resiliencia y filtro `lmd_home_stats_data`.
  3. Implementar helper `lmd_home_agenda_events()` para iterar los $n$ eventos dinámicos.
  4. Implementar helper `lmd_home_helpdesk_data()` para consolidar teléfonos, WhatsApp y ticket URL.
  5. Implementar helper `lmd_home_transparency_pillars()` para los 4 pilares con iconos y tags.
  6. Implementar array de provincias dominicanas `lmd_home_provinces()`.
  7. Asegurar PHPDoc completo y tipado estricto en cada función.

### Tarea 3: Creación y Refactorización de Template Parts
- **Asignado a:** `backend-dev`
- **Archivos:**
  - `liga-municipal-dominicana/template-parts/home/section-stats.php` (Nuevo)
  - `liga-municipal-dominicana/template-parts/home/section-services.php` (Modificar)
  - `liga-municipal-dominicana/template-parts/home/section-directory-sig.php` (Nuevo)
  - `liga-municipal-dominicana/template-parts/home/section-transparency.php` (Nuevo)
  - `liga-municipal-dominicana/template-parts/home/section-news.php` (Modificar)
  - `liga-municipal-dominicana/template-parts/home/section-agenda-helpdesk.php` (Nuevo)
  - `liga-municipal-dominicana/template-parts/banners/banner-carrusel.php` (Modificar)
  - `liga-municipal-dominicana/template-parts/home/section-highlights.php` (Modificar)
  - `liga-municipal-dominicana/template-parts/home/section-testimonial.php` (Modificar)
- **Detalle:**
  1. Maquetar `section-stats.php` con clases semánticas para cuadrícula 4 cols / matriz 2x2 y enlace externo seguro.
  2. Actualizar `section-services.php` aplicando clases temáticas rotativas para los iconos de 48px/40px y estructura 2x2 móvil.
  3. Crear `section-directory-sig.php` con formulario de provincias/municipios y visor geográfico con `id="visor-mapa"`.
  4. Crear `section-transparency.php` con cabecera de cumplimiento 100% Ley 200-04, sello DIGEIG y los 4 pilares.
  5. Modificar `section-news.php` agregando el feed vertical apilado móvil (`space-y-3.5`) y placeholder SVG para entradas sin fotografía.
  6. Crear `section-agenda-helpdesk.php` con el renderizado dinámico de $n$ eventos y la tarjeta gradiente de Mesa de Ayuda con enlaces directos `tel:`, WhatsApp y botón dinámico de tickets.
  7. Ajustar `banner-carrusel.php` con tipografía clamp, altura responsiva y objetivos táctiles de 44x44px.

### Tarea 4: Estilos Encapsulados en `assets/css/home-stitch.css`
- **Asignado a:** `frontend-dev`
- **Archivos:** `liga-municipal-dominicana/assets/css/home-stitch.css`
- **Detalle:**
  1. Declarar tokens institucionales `--lmd-home-*` y reglas tipográficas DM Sans según `DESIGN.md`.
  2. Implementar reglas responsive para cuadrículas 2x2 en móvil:
     - `.lmd-home-stats-grid` (`grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;` en móvil; 4 cols en desktop).
     - `.lmd-home-services-grid` (2x2 en móvil; 4 cols en desktop).
     - `.lmd-home-transparency-grid` (2 cols en móvil; 4 cols en desktop).
  3. Implementar feed vertical de noticias en móvil (`.lmd-home-news-feed` apilado con imagen horizontal de 176px).
  4. Maquetar retículas de 12 columnas para Desktop:
     - Directorio (5 cols) / Visor SIG (7 cols).
     - Agenda (7 cols) / Mesa de Ayuda (5 cols).
  5. Asegurar contrastes WCAG AA/AAA (textos sobre `#002D5D`, `#0A2540`, `#FFFFFF`).
  6. Garantizar áreas táctiles mínimas de 44x44px en botones, controles de carrusel y enlaces.
  7. Probar resistencia de desbordamiento horizontal a 320px de ancho (`min-w-0`, `overflow-wrap: anywhere`).

### Tarea 5: Interactividad Accesible en `assets/js/home-stitch.js`
- **Asignado a:** `frontend-dev`
- **Archivos:** `liga-municipal-dominicana/assets/js/home-stitch.js`
- **Detalle:**
  1. Reforzar el carrusel manual accesible: actualizar contador textual, estado `aria-current`, `aria-hidden` y tabulación inert en slides ocultos.
  2. Implementar navegación suave con ancla accesible: al pulsar *"Ver Mapa Interactivo"* (`#visor-mapa`), realizar scroll suave y colocar foco accesible en el visor geográfico.
  3. Conectar la interactividad del selector de Provincias y Ayuntamientos del Directorio Nacional para redirigir de forma transparente hacia la búsqueda en `municipalidadentusmanos.gob.do`.

### Tarea 6: Integración en `front-page.php` y Verificación de No Regresión
- **Asignado a:** `backend-dev` y `frontend-dev`
- **Archivos:** `liga-municipal-dominicana/front-page.php`
- **Detalle:**
  1. Integrar la llamada secuencial de todos los template parts en `front-page.php`.
  2. Confirmar que el landmark condicional padre/hijo no se altere.
  3. Ejecutar lint de sintaxis PHP (`php -l`) en todos los archivos modificados.
  4. Comparar hashes de `header.php` y `footer.php` en ambos temas para certificar cero alteraciones en el marco institucional.

---

## 7. Riesgos y Consecuencias

| Riesgo Identificado | Probabilidad | Impacto | Estrategia de Mitigación Arquitectónica |
|---|---|---|---|
| **Interferencia de estilos heredados de Bootstrap 5 o SDD/OGTIC sobre los nuevos bloques** | Media | Medio | Todo el CSS se encuentra aislado bajo el selector calificado `.lmd-home-stitch`, reseteando márgenes y propiedades conflictivas de Bootstrap (`.card`, `.btn`, etc.) mediante especificidad local limpia sin usar `!important` desmedido. |
| **Lentitud o indisponibilidad del portal externo `municipalidadentusmanos.gob.do`** | Baja | Alto | No se realizan consultas HTTP síncronas en tiempo de render. Los datos oficiales residen cacheados y configurados en servidor con fallback institucional permanente. |
| **Administrador editorial registra 0 eventos en Customizer** | Media | Bajo | El helper `lmd_home_agenda_events()` detecta la ausencia de eventos y renderiza un aviso institucional neutro sin romper la simetría ni el layout de la sección. |
| **Texto de noticia o título municipal extremadamente extenso en pantallas estrechas (320px)** | Alta | Medio | Implementación obligatoria de `line-clamp` (2 y 3 líneas), `min-w-0` y `overflow-wrap: anywhere` en todos los titulares y bajadas. |
| **Regresión en landmark de temas hijos no previstos** | Baja | Bajo | El contrato de landmark se valida expresamente contra `liga-municipal-dominicana-child/header.php`. Si se añadieran nuevos hijos en el futuro, el tema padre garantiza un `<main id="content">` estándar válido. |

---

## 8. Conclusión

El diseño técnico propuesto responde con exactitud a la especificación aprobada y al diseño UI/UX, garantiza cero alteraciones en el Header y Footer oficiales del Estado, resuelve con elegancia la maquetación 2x2 en móvil y la cuadrícula de 12 columnas en escritorio, proporciona robustez ante contingencias de red externa mediante almacenamiento en caché desacoplado y ofrece una experiencia de administración sencilla y flexible en el Personalizador de WordPress.

**ADR listo para aprobación del dueño**.
