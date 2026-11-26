---
tags: [portal-institucional-lmd, aprendizaje]
---
# Inventario del diseno inicial (commit 58b2e4e)

Origen: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]]. Rama `test-78ab576eca74bb38715e4aa9e5ca830e850d0840`, base `58b2e4e918714d8308bbab48740d3c46e1f28f0b` (2026-11-22, "docs(tema): README del panel Portal LMD, migracion y version 2.0.0-dev"). Solo lectura; sin secretos.

## Estructura
- Padre `liga-municipal-dominicana` v2.0.0-dev: front-page.php, header/footer/page/single/archive/home/404, `inc/` (assets, home, customizer, options, post-types, patterns, shortcodes, theme-setup, directory-api, cli, upgrade, navwalker Bootstrap), `template-parts/` (banners, cards, certifications, components, footer, gallery, header, home), `assets/{css,js,img}`, `tests/`.
- Hijo `liga-municipal-dominicana-child` v2.0.0-alpha.1: reescribe header, footer, index, page, single, 404, searchform; su functions.php solo encola style.css (ADR 001: la logica vive en el padre). Sobrescribe header/footer, no la portada (front-page.php es del padre).
- No existe `theme.json` ni carpeta `patterns/`. No es tema de bloques.

## Carga de recursos (inc/assets.php)
- CDN: Bootstrap 5.2.1 (CSS y JS), ssd-lib de opticrd (CSS), Remixicon 2.5.0, official-header@latest de opticrd (JS), highlight.js (condicional).
- Portada: Tailwind por CDN (`cdn.tailwindcss.com`) con configuracion de colores inline, Google Fonts DM Sans y Material Symbols Outlined, mas `home-portal.css` y `home-portal.js` locales. (La rama anterior mencionaba Poppins; aqui la fuente es DM Sans.)
- Locales: header/footer/layout/components/main/slideshow/banner/carta-compromiso/home-portal .css; main, main-2, slideshow, organigrama, carta-compromiso, home-portal .js.
- Mucho estilo inline con `!important` en las plantillas de portada.

## Soporte del tema
- add_theme_support: title-tag, html5 (search-form, gallery, caption), post-thumbnails, custom-logo. Sin editor styles, sin wide/align, sin block-templates.
- Menus: `primary`, `footer_conocenos`. Sidebar `sidebar-1`.
- Patrones de bloque registrados (inc/patterns.php): `lmd/pilares-institucionales`, `lmd/banner-organigrama`, `lmd/organigrama-interactivo`.
- CPT: service, testimonial, certificacion, lmd_organigrama, lmd_carta_reporte (+ taxonomia lmd_reporte_year). Shortcodes: certificaciones, lmd_organigrama, lmd_carta_compromiso.
- Customizer (inc/customizer.php) y opciones propias; sin ACF.

## Portada (front-page.php) en orden
1. h1 oculto (sr-only) "Inicio - nombre del sitio".
2. Hero carrusel (banners/banner-carrusel): slides de `lmd_home_slides()` = slides personalizados del Customizer (hasta 5: imagen, titulo, enlace, boton) completados con entradas de una categoria; si hay menos de 2, FALLBACK HARDCODEADO de 4 noticias (TC uso de suelo, Asamblea, DIGEIG 98.4%, Aceras y Contenes) con imagen remota de googleusercontent y enlace `#`. Etiqueta "Destacado Oficial" fija.
3. Estadisticas (home/section-stats): 4 cifras del Customizer (municipios 158, distritos 235, transparencia 98.4%, obras +1,420, fecha de corte) con textos descriptivos hardcodeados e i18n; URL de verificacion en mod.
4. Servicios (section-services): CPT `service` (lmd_home_query) y, si falta, 4 tarjetas fallback hardcodeadas: Asistencia Tecnica, Capacitacion ICAM, Asesoria Legal, SISMAP Municipal; archivo del CPT para "Ver catalogo".
5. Directorio y SIG (section-directory-sig): titulo y textos hardcodeados; select de provincias desde cache de la API del directorio o fallback estatico de 32 demarcaciones; URLs del directorio y del mapa SIG en Customizer (por defecto municipalidadentusmanos.gob.do y sig.lmd.gob.do); capas del visor y "393 Territorios" hardcodeados.
6. Transparencia (section-transparency): 4 pilares (SAIP, presupuesto, compras, datos abiertos) con titulos/descripciones hardcodeados y URLs en Customizer con valores por defecto; sellos "CUMPLIMIENTO 100%", "DIGEIG Evaluado A+" hardcodeados.
7. Noticias (section-news): posts de WordPress (lmd_home_query 'post', cache transitoria 12 h); encabezados hardcodeados; categoria desde el post; enlace a la pagina de noticias.
8. Agenda y Mesa de ayuda (section-agenda-helpdesk): eventos de hasta N entradas del Customizer (titulo, dia, mes, tipo, lugar, hora, URL); mesa de ayuda con telefono/WhatsApp/ticket de Customizer y textos hardcodeados.
9. Sellos de certificacion (certifications/stamps): CPT `certificacion` con meta iframe_url, tooltip, verificacion_url (iframes).
Existen section-contact, highlights, map y testimonial en template-parts/home pero NO se incluyen en front-page.php.

## Origen del contenido, resumen
Hardcodeado: titulares, descripciones, etiquetas y el fallback del hero y de servicios. Customizer (theme_mods): hero, cifras, agenda, mesa de ayuda, URLs. CPT/posts: noticias, servicios, certificaciones, testimonios. API externa/cache: provincias del directorio. No hay ACF ni bloques en la portada.

## Plugins en wp-content/plugins (presencia, no estado activo)
elementor, elementor-pro, essential-addons, exclusive-addons, smart-slider-3, draw-attention, ninja-tables, pdf-viewer-for-elementor, wpforms, wpforo, siteseo(+pro), google-site-kit, gosmtp(+pro), really-simple-ssl, wp-accessibility, userway, user-role-editor, aryo-activity-log, wp-socializer, whitehall-plugin y otros de imagenes. El estado activo no se verifico (requiere BD).

## Verificacion
- `php -l` sobre los 71 PHP de la rama: 0 errores (PHP 8.4.28 de Local).
- Local `http://localhost:10011/` responde 200 (117 KB) con esta rama; sin avisos de PHP en el HTML; titulo "Liga Municipal Dominicana - Por la transparencia y transformacion territorial". Es una verificacion de lectura, no QA.
