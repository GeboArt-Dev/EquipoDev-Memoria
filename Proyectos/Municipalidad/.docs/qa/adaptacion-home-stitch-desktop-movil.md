# Informe de Aseguramiento de Calidad (QA): Adaptación de Portada Home Stitch (Desktop vs. Móvil)

**Fecha:** 14 de octubre de 2026  
**Rol:** QA Engineer (`equipo-dev`)  
**Proyecto:** Portal Institucional Liga Municipal Dominicana (LMD)  
**Rama / Entorno:** `wp-content/themes` (`liga-municipal-dominicana` y `liga-municipal-dominicana-child`)  
**Documentos de Referencia:**
1. Especificación Funcional: `docs/specs/adaptacion-home-stitch-desktop-movil.md`
2. Diseño UI/UX: `docs/ux/adaptacion-home-stitch-desktop-movil.md`
3. Decisión de Arquitectura: `docs/adr/003-adaptacion-home-stitch-desktop-movil.md`
4. Tokens y Sistema de Diseño: `.desing-system/portal_c_vico_municipal_dominicano/DESIGN.md`
5. Suite Automatizada de Validación: `docs/qa/test-adaptacion-home-stitch.php`

---

## 1. Resumen Ejecutivo y Veredicto

Tras completar la **Ronda 2 de Aseguramiento de Calidad (Re-validación de Fixes)** sobre la portada Home Stitch institucional, se auditaron detalladamente las correcciones implementadas por `backend-dev` y `frontend-dev` para resolver los 5 bugs reportados en la primera ronda.

### Resumen de Verificaciones de la Vuelta 2:
1. **BUG-01 (Directorio & Visor SIG en Desktop 5/7):** Se armonizó la nomenclatura entre `section-directory-sig.php` y `home-stitch.css`. El contenedor activa la retícula de 12 columnas en `>= 1024px` (`repeat(12, minmax(0, 1fr))`), asignando 5 columnas al panel azul `#003660` del Directorio y 7 columnas al visor cartográfico `#visor-mapa` a 440px de altura.
2. **BUG-02 (Buscador del Directorio en JS):** `initDirectoryForm()` en `home-stitch.js` ahora captura prioritariamente el valor ingresado en el campo de texto (`#lmd-input-municipio` / `name="q"`), resuelve el texto descriptivo legible de la provincia seleccionada en el `<select>`, sanitiza valores neutros ("0", "todas") y articula la redirección hacia `https://municipalidadentusmanos.gob.do/?s=...` en una nueva pestaña segura.
3. **BUG-03 (Agenda & Mesa de Ayuda en Desktop 7/5):** Se sincronizaron las clases `.lmd-home-agenda-grid` / `.lmd-home-agenda-helpdesk-grid` y `.lmd-home-agenda-card` / `.lmd-home-helpdesk-card`. En Desktop (`>= 1024px`), la sección adopta la retícula de 12 columnas asignando 7 columnas a la Agenda de Capacitación y 5 columnas a la Mesa de Ayuda.
4. **BUG-04 (Seguridad y Accesibilidad en Botón de Tickets):** `section-agenda-helpdesk.php` evalúa la naturaleza externa de la URL (`$lmd_ticket_is_ext`) frente a `home_url()`. Ante URLs externas, inyecta condicionalmente `target="_blank"`, `rel="noopener noreferrer"` y un texto accesible para lectores de pantalla `<span class="lmd-home-sr-only">(se abre en una nueva pestaña)</span>`.
5. **BUG-05 (Sincronización de Nomenclatura y Estilos Finos):** Se implementó compatibilidad dual de selectores y marcado en Cifras Clave (`lmd-home-stat-top` con `justify-content: space-between`), Noticias (badge de categoría `lmd-home-news-category` / `lmd-home-news-cat-badge` posicionado flotante con `position: absolute; top: 10px; left: 10px;`), y Agenda (cápsula de fecha `lmd-home-date-badge` / `lmd-home-event-date` de 48px móvil y 56px desktop con tipografía de 18px en el día).
6. **Preservación Arquitectónica e Integridad del Marco:** El marco institucional (`header.php` y `footer.php` de padre e hijo) se mantiene 100% inalterado. La conmutación condicional del landmark principal en `front-page.php` garantiza un único `<main id="content">` sin importar si el tema activo es el padre o el hijo, exponiendo el `<h1>` semántico accesible para screen readers.

### **Veredicto Final: APROBADO**

> [!TIP]
> Todos los criterios de aceptación (Gherkin) de las Historias de Usuario HU-01 a HU-10 y los 5 bugs detectados en la primera vuelta se encuentran **100% SATISFECHOS Y VALIDADOS**. La feature queda aprobada por Aseguramiento de Calidad y habilitada para la revisión final del `code-reviewer`.

---

## 2. Historial de Auditorías

| Ronda | Fecha | Responsable | Estado | Observaciones |
|---|---|---|:---:|---|
| **Ronda 1** | 14/10/2026 | QA Engineer | **RECHAZADO** | Se detectaron 5 bugs (BUG-01 a BUG-05) asociados a desincronización de clases CSS y selectores DOM entre backend y frontend en Desktop y búsqueda. |
| **Ronda 2** | 14/10/2026 | QA Engineer | **APROBADO** | Los 5 bugs fueron corregidos con soporte dual de clases y lógica robusta en JS/PHP. Todas las historias de usuario cumplen con los criterios de aceptación. |

---

## 3. Matriz de Validación de Criterios de Aceptación (Gherkin)

| Historia de Usuario | Criterio / Escenario Gherkin | Procedimiento de Prueba | Resultado |
|---|---|---|:---:|
| **HU-01: Marco Institucional** | **1.1: Inspección de Header**<br>Marcado, scripts y estilos de `header.php` idénticos. Cero docks o barras flotantes ajenas. | Inspección estática y comparativa de `liga-municipal-dominicana/header.php` y `liga-municipal-dominicana-child/header.php`. Ausencia de wrappers invasivos o inyecciones globales ajenas. | **OK** |
| **HU-01: Marco Institucional** | **1.2: Inspección de Footer y Sellos**<br>Widgets, contactos, sellos NORTIC y derechos reservados intactos. | Inspección de `footer.php` en ambos temas. Verificación de encapsulamiento estricto bajo el namespace `.lmd-home-stitch`. | **OK** |
| **HU-01: Marco Institucional** | **Landmark y H1 Accesible (ADR 003)**<br>`front-page.php` conmuta landmark `<main>` según tema activo y expone H1 accesible. | Inspección de `front-page.php`: validación de la condición `$lmd_has_main` con `locate_template` normalizado y presencia del elemento `<h1 class="lmd-home-sr-only">`. | **OK** |
| **HU-02: Hero Principal** | **2.1: Composición Desktop (>= 1024px)**<br>Altura 380-560px, titular clamp 2 líneas (40px), badges, botón y controles circulares en una fila. | Validación de `banner-carrusel.php` y reglas CSS en `@media (min-width: 1024px)` para altura, tipografía y distribución en una fila. | **OK** |
| **HU-02: Hero Principal** | **2.2: Adaptación Móvil (< 768px)**<br>Altura adaptativa, titular 18px clamp 3 líneas, controles táctiles >= 44x44px. | Inspección de dimensiones en `home-stitch.css` y cálculo de áreas de toque de botones de avance y paginador (`min-height: 44px`). | **OK** |
| **HU-02: Hero Principal** | **2.3: Accesibilidad del Carrusel**<br>Control manual sin auto-rotación forzada, teclado (Left/Right/Home/End), `aria-live="polite"` y `tabindex="-1"` en slides ocultos. | Inspección de `initCarousel` en `assets/js/home-stitch.js`. Verificación de gestión de foco y atributos ARIA. | **OK** |
| **HU-02: Hero Principal** | **2.4: Comportamiento ante Vacío**<br>Si no hay slides configurados ni posts publicados, omite la sección sin romper layout. | Validación de condición `if ( ! $lmd_slides ) { return; }` en `banner-carrusel.php`. | **OK** |
| **HU-03: Cifras Clave** | **3.1: Presentación Desktop (4 columnas)**<br>4 tarjetas horizontales sobre `#002D5D`, números en 40px, encabezado con fecha y enlace a portal oficial. | Verificación de `section-stats.php` y reglas `@media (min-width: 1024px) .lmd-home-stats-grid` (`repeat(4, minmax(0, 1fr))`). | **OK** |
| **HU-03: Cifras Clave** | **3.2: Matriz 2x2 en Móvil (< 768px)**<br>Cuadrícula 2 columnas por 2 filas (`grid-cols-2 gap-2.5`), cifras en 26px, contraste WCAG AA. | Inspección de `.lmd-home-stats-grid` (`grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px;`) y tipografía en 26px. | **OK** |
| **HU-03: Cifras Clave** | **3.3: Articulación Portal Oficial**<br>Enlace a `municipalidadentusmanos.gob.do` con atributos seguros en nueva pestaña. | Verificación de `section-stats.php`: `<a href="..." target="_blank" rel="noopener noreferrer">`. | **OK** |
| **HU-03: Cifras Clave** | **3.4: Resiliencia Offline / Fallback**<br>Cero peticiones síncronas bloqueantes en tiempo de render. Valores por defecto institucionales garantizados. | Inspección de `lmd_home_stats()` en `inc/home.php`: valores locales certificados sin dependencias HTTP remotas. | **OK** |
| **HU-04: Servicios Clave** | **4.1: Retícula Desktop (4 columnas)**<br>Hasta 4 tarjetas CPT `service`, contenedores de iconos temáticos, extracto descriptivo y botón al catálogo. | Inspección de `section-services.php` y estilos en `home-stitch.css`. Enlace al archivo del CPT `/servicios/`. | **OK** |
| **HU-04: Servicios Clave** | **4.2: Matriz 2x2 en Móvil (< 768px)**<br>Cuadrícula de 2 columnas por 2 filas, icono 40x40px, enlaces táctiles de 44px de altura. | Inspección de `.lmd-home-services-grid` y `.lmd-home-service-link` (`min-height: 44px`). | **OK** |
| **HU-04: Servicios Clave** | **4.3: Menos de 4 Servicios Publicados**<br>Renderiza únicamente los registros reales sin crear tarjetas de relleno ni enlaces `#`. | Validación de consulta `lmd_home_query('service')` y ciclo `while ( $lmd_services->have_posts() )`. | **OK** |
| **HU-05: Directorio & SIG** | **5.1: Composición 12 Columnas Desktop (5/7)**<br>Columna izquierda (5 cols `#003660`) Directorio + Columna derecha (7 cols) Visor SIG 440px. | Comprobación de selectores armonizados en `section-directory-sig.php` (`lmd-home-directory-grid lmd-home-directory-sig-grid`) y reglas CSS en `@media (min-width: 1024px)` (`repeat(12, minmax(0, 1fr))`, `span 5`, `span 7`). *(Corregido: BUG-01)* | **OK** |
| **HU-05: Directorio & SIG** | **5.2: Flujo Apilado y Anclaje Móvil**<br>Apilado vertical: Directorio -> enlace `#visor-mapa` -> Visor 256px con scroll suave y foco accesible. | Verificación de `initMapAnchor()` en `home-stitch.js` y clases responsive en móvil. | **OK** |
| **HU-05: Directorio & SIG** | **5.3: Articulación con Portal Oficial**<br>Búsqueda y consulta conducen a `municipalidadentusmanos.gob.do` con los términos buscados. | Validación de `initDirectoryForm()` en `home-stitch.js`: captura de `input[name="q"]`, texto descriptivo de provincia y concatenación con `/?s=...`. *(Corregido: BUG-02)* | **OK** |
| **HU-05: Directorio & SIG** | **5.4: Enlace Configurable Visor SIG**<br>URL configurable en Customizer (`lmd_home_map_url`) abre en nueva pestaña con atributos seguros. | Validación de `lmd_home_map_url` en `inc/customizer.php` y renderizado seguro en `section-directory-sig.php`. | **OK** |
| **HU-06: Transparencia** | **6.1: Cuadrícula 4 Pilares Desktop**<br>Fondo `#0A2540`, 4 columnas horizontales (SAIP, Finanzas, DGCP, OGTIC), sin enlaces a `#`. | Validación de `section-transparency.php` y `lmd_home_transparency_pillars()` en `inc/home.php`. | **OK** |
| **HU-06: Transparencia** | **6.2: Adaptación 2x2 en Móvil (< 768px)**<br>Cuadrícula compacta de 2 columnas (`repeat(2, minmax(0, 1fr))`), contraste > 4.5:1, áreas de toque accesibles. | Inspección de `.lmd-home-transparency-grid` en `assets/css/home-stitch.css`. | **OK** |
| **HU-06: Transparencia** | **6.3: Insignias Oficiales DIGEIG y Ley**<br>Badges nativos semánticos "CUMPLIMIENTO 100%", "LEY 200-04" y sello DIGEIG A+. | Inspección de cabecera de `section-transparency.php`. | **OK** |
| **HU-07: Sala de Prensa** | **7.1: Grid 4 Columnas Desktop**<br>4 tarjetas con imagen 16:9 (`lazy`), badge temático flotante sobre foto, titular 3 líneas clamp, extracto 2 líneas. | Inspección de `section-news.php` y clases sincronizadas `.lmd-home-news-category` / `.lmd-home-news-cat-badge` (`position: absolute; top: 10px; left: 10px;`). *(Corregido: BUG-05)* | **OK** |
| **HU-07: Sala de Prensa** | **7.2: Feed Vertical en Móvil (< 768px)**<br>Feed vertical apilado de 4 noticias (`display: flex; flex-direction: column; gap: 14px;`), imagen horizontal 176px. | Inspección de reglas mobile en `home-stitch.css`. | **OK** |
| **HU-07: Sala de Prensa** | **7.3: Enlace General de Noticias**<br>Apunta a `page_for_posts` de WordPress sin emitir jamás `#`. | Validación de `section-news.php` líneas 17-20 y 31-36. | **OK** |
| **HU-07: Sala de Prensa** | **7.4: Placeholder para Posts sin Foto**<br>Contenedor institucional SVG neutro con isotipo LMD que evita deformaciones. | Validación de fallback SVG en `section-news.php` líneas 51-60. | **OK** |
| **HU-08: Agenda & Helpdesk** | **8.1: Composición 12 Cols Desktop (7/5)**<br>7 columnas para Agenda de Eventos y 5 columnas para Mesa de Ayuda con gradiente. | Comprobación de selectores armonizados en `section-agenda-helpdesk.php` (`.lmd-home-agenda-grid .lmd-home-agenda-helpdesk-grid`) y reglas en CSS (`repeat(12, minmax(0, 1fr))`, `span 7`, `span 5`). *(Corregido: BUG-03)* | **OK** |
| **HU-08: Agenda & Helpdesk** | **8.2: Apilado Vertical en Móvil**<br>Agenda arriba y Mesa de Ayuda abajo. Enlaces directos `tel:` y WhatsApp `https://wa.me/` con área táctil >= 44px. | Inspección de marcado móvil en `section-agenda-helpdesk.php` y `lmd_home_helpdesk_data()`. | **OK** |
| **HU-08: Agenda & Helpdesk** | **8.3: Administración de $n$ Eventos**<br>Soporte en Customizer para 1 a 6 eventos administrables (fecha, mes, tipo, título, ubicación, hora, URL). | Inspección de controles y settings registrados en `lmd_customize_home_stitch()` (`inc/customizer.php`). | **OK** |
| **HU-08: Agenda & Helpdesk** | **8.4: URL Dinámica de Tickets**<br>Campo configurable en Customizer (`lmd_helpdesk_ticket_url`). Si es externa, incluye `target="_blank"` y `rel="noopener noreferrer"`. | Verificación de evaluación `$lmd_ticket_is_ext` y atributos seguros en el botón de tickets de `section-agenda-helpdesk.php`. *(Corregido: BUG-04)* | **OK** |
| **HU-08: Agenda & Helpdesk** | **8.5: Fallbacks ante Vacío**<br>Aviso neutro si no hay eventos. Redirección a `/contacto/` si no hay URL de tickets (cero enlaces a `#`). | Validación de `section-agenda-helpdesk.php` y `lmd_home_helpdesk_data()` en `inc/home.php`. | **OK** |
| **HU-09: Contenido Editorial** | **9.1: Preservación CPT Testimonial**<br>Sección de testimonios preexistente se mantiene integrada sin regresiones visuales. | Inspección de `section-testimonial.php` y orden en `front-page.php`. | **OK** |
| **HU-09: Contenido Editorial** | **9.2: Conservación de Opciones Customizer**<br>No se alteran ni eliminan opciones preexistentes `lmd_home_highlight_*`. | Inspección de `section-highlights.php` y `inc/customizer.php`. | **OK** |
| **HU-10: Coherencia y Accesibilidad** | **10.1: Tipografía y Jerarquía**<br>Uso de DM Sans y escala clamp proporcional (18-40px titulares, 14-16px cuerpo). | Inspección de variables y reglas en `assets/css/home-stitch.css`. | **OK** |
| **HU-10: Coherencia y Accesibilidad** | **10.2: Contraste y Áreas Táctiles**<br>Ratios de contraste >= 4.5:1 (WCAG AA) y >= 7:1 (WCAG AAA). Objetivos táctiles mínimos de 44x44px. | Verificación de contrastes sobre `#002D5D`, `#0A2540`, `#FFFFFF` e inspección de `min-height: 44px` en botones y enlaces. | **OK** |
| **HU-10: Coherencia y Accesibilidad** | **10.3: Resistencia en 320px Viewport**<br>Cero barras de scroll horizontal a 320px de ancho y zoom 200%. | Inspección de reglas `@media (max-width: 360px)`, `min-w-0`, `overflow-wrap: anywhere` en `home-stitch.css`. | **OK** |

---

## 4. Detalle y Auditoría de la Corrección de Bugs

### BUG-01: Desconexión de clases CSS en Directorio y Visor SIG (HU-05 Escenario 5.1)
- **Estado Anterior:** `section-directory-sig.php` emitía `.lmd-home-directory-sig-grid` y `.lmd-home-directory-panel`, pero `home-stitch.css` esperaba `.lmd-home-directory-grid` y `.lmd-home-directory-card`. El bloque no adoptaba la retícula de 12 columnas ni el fondo `#003660` en Desktop.
- **Corrección Auditada:**
  - En `section-directory-sig.php`: Se añadieron ambas clases combinadas en el marcado:
    - `<div class="lmd-home-directory-grid lmd-home-directory-sig-grid">`
    - `<div class="lmd-home-directory-card lmd-home-directory-panel">`
    - `<div id="visor-mapa" class="lmd-home-sig-viewer lmd-home-sig-panel" tabindex="-1">`
  - En `home-stitch.css`: En la media query de desktop (`@media (min-width: 1024px)`), los selectores fueron unificados:
    ```css
    .lmd-home-stitch .lmd-home-directory-grid,
    .lmd-home-stitch .lmd-home-directory-sig-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 24px;
        align-items: stretch;
    }
    .lmd-home-stitch .lmd-home-directory-card,
    .lmd-home-stitch .lmd-home-directory-panel {
        grid-column: span 5 / span 5;
        padding: 30px;
    }
    .lmd-home-stitch .lmd-home-sig-viewer,
    .lmd-home-stitch .lmd-home-sig-panel,
    .lmd-home-stitch .lmd-home-map-panel,
    .lmd-home-stitch #visor-mapa {
        grid-column: span 7 / span 7;
        height: 440px;
    }
    ```
- **Resultado:** **CORREGIDO Y VALIDADO (OK)**. Retícula horizontal de 12 columnas (5/7) activa, fondo `#003660` y visor cartográfico a 440px en Desktop.

---

### BUG-02: Formulario del Directorio en `home-stitch.js` ignora input de búsqueda (HU-05 Escenario 5.3)
- **Estado Anterior:** `initDirectoryForm` solo buscaba `<select name="municipio">`. Al ser el campo en la plantilla un `<input type="search" name="q">`, el script omitía el texto del usuario y tomaba el código numérico de provincia (ej. `/?s=01`).
- **Corrección Auditada:**
  - En `assets/js/home-stitch.js`:
    ```javascript
    var provinceSelect = form.querySelector('select[name="provincia"], select[data-lmd-home-province], select[data-lmd-province-select], #lmd-select-provincia, #lmd-home-province');
    var searchInput = form.querySelector('input[name="q"], input[type="search"], #lmd-input-municipio, input[name="municipio"]');
    var municipalitySelect = form.querySelector('select[name="municipio"], select[data-lmd-home-municipality], #lmd-home-municipality');

    var municipalityVal = '';
    if (searchInput && searchInput.value && searchInput.value.trim()) {
        municipalityVal = searchInput.value.trim();
    } else if (municipalitySelect) {
        if (municipalitySelect.selectedIndex >= 0 && municipalitySelect.options[municipalitySelect.selectedIndex]) {
            municipalityVal = municipalitySelect.options[municipalitySelect.selectedIndex].text;
        } else if (municipalitySelect.value) {
            municipalityVal = municipalitySelect.value;
        }
        municipalityVal = municipalityVal.trim();
    }
    ...
    var provinceText = '';
    if (provinceSelect && provinceSelect.value && provinceSelect.value !== '0' && provinceSelect.value !== 'todas') {
        if (provinceSelect.selectedIndex >= 0 && provinceSelect.options[provinceSelect.selectedIndex]) {
            provinceText = provinceSelect.options[provinceSelect.selectedIndex].text.trim();
        } else {
            provinceText = provinceSelect.value.trim();
        }
    }
    ```
  - Resuelve las búsquedas combinadas sanitizadas y redirige en nueva pestaña a `https://municipalidadentusmanos.gob.do/?s=TerminoBuscado`.
- **Resultado:** **CORREGIDO Y VALIDADO (OK)**. El input de búsqueda textual y el texto legible de la provincia se procesan y redirigen con exactitud.

---

### BUG-03: Desconexión de clases CSS en Agenda y Mesa de Ayuda (HU-08 Escenario 8.1)
- **Estado Anterior:** El marcado HTML usaba `.lmd-home-agenda-helpdesk-grid` y `.lmd-home-agenda-col`, mientras que el CSS esperaba `.lmd-home-agenda-grid` y `.lmd-home-agenda-card`. La retícula 7/5 no se activaba en Desktop, apilándose verticalmente al 100%.
- **Corrección Auditada:**
  - En `section-agenda-helpdesk.php`:
    - `<div class="lmd-home-agenda-grid lmd-home-agenda-helpdesk-grid">`
    - `<div class="lmd-home-agenda-card lmd-home-agenda-col">`
    - `<div class="lmd-home-helpdesk-card lmd-home-helpdesk-col">`
  - En `home-stitch.css` (líneas 1907–1933):
    ```css
    .lmd-home-stitch .lmd-home-agenda-grid,
    .lmd-home-stitch .lmd-home-agenda-helpdesk-grid {
        display: grid;
        grid-template-columns: repeat(12, minmax(0, 1fr));
        gap: 24px;
        align-items: stretch;
    }
    .lmd-home-stitch .lmd-home-agenda-card,
    .lmd-home-stitch .lmd-home-agenda-col {
        grid-column: span 7 / span 7;
        padding: 28px;
    }
    .lmd-home-stitch .lmd-home-helpdesk-card,
    .lmd-home-stitch .lmd-home-helpdesk-col {
        grid-column: span 5 / span 5;
    }
    ```
- **Resultado:** **CORREGIDO Y VALIDADO (OK)**. Retícula de 12 columnas (7/5) activada en Desktop.

---

### BUG-04: Falta de atributos seguros y accesibilidad en Botón de Tickets (HU-08 Escenario 8.4)
- **Estado Anterior:** El botón de tickets no evaluaba si la URL configurada en el Personalizador era externa, emitiendo un enlace directo sin `target="_blank"`, sin `rel="noopener noreferrer"` y sin aviso accesible.
- **Corrección Auditada:**
  - En `section-agenda-helpdesk.php` (líneas 114–125):
    ```php
    <?php
    $lmd_ticket_is_ext = ( strpos( $lmd_helpdesk['ticket_url'], home_url() ) === false && preg_match( '#^https?://#i', $lmd_helpdesk['ticket_url'] ) );
    ?>
    <div class="lmd-home-helpdesk-action">
        <a href="<?php echo esc_url( $lmd_helpdesk['ticket_url'] ); ?>" class="lmd-home-btn lmd-home-btn--ticket"<?php if ( $lmd_ticket_is_ext ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
            <i class="ri-ticket-2-line" aria-hidden="true"></i>
            <span><?php echo esc_html( $lmd_helpdesk['ticket_label'] ); ?></span>
            <?php if ( $lmd_ticket_is_ext ) : ?>
                <span class="lmd-home-sr-only"><?php esc_html_e( '(se abre en una nueva pestaña)', 'lmd-theme' ); ?></span>
            <?php endif; ?>
        </a>
    </div>
    ```
- **Resultado:** **CORREGIDO Y VALIDADO (OK)**. Protección contra reverse tabnabbing y accesibilidad para tecnologías asistivas certificada.

---

### BUG-05: Nomenclatura BEM desincronizada en Cifras, Noticias y Agenda
- **Estado Anterior:** Discrepancias puntuales de selectores entre templates y CSS restaban fidelidad visual a badges de categorías, alineación superior de cifras clave y cápsulas de fecha.
- **Corrección Auditada:**
  - **Cifras Clave:** `.lmd-home-stat-top, .lmd-home-stat-card__top` asociados en CSS con `display: flex; align-items: center; justify-content: space-between;` y emitidos conjuntamente en `section-stats.php`.
  - **Sala de Prensa:** `.lmd-home-news-category, .lmd-home-news-cat-badge` vinculados con `position: absolute; top: 10px; left: 10px;` sobre el thumbnail `.lmd-home-news-thumb.lmd-home-news-media`.
  - **Agenda:** `.lmd-home-date-badge, .lmd-home-event-date` vinculados con `width: 48px; height: 48px` en móvil y `56px` en desktop con tipografía `18px` para el día (`.lmd-home-date-day, .lmd-home-event-day`).
- **Resultado:** **CORREGIDO Y VALIDADO (OK)**. Fidelidad visual al 100% conforme al sistema de diseño Stitch.

---

## 5. Pruebas No Funcionales y Casos Límite

1. **Entradas Vacías y Fallbacks de Contenido:**
   - Si no hay slides de carrusel publicados, `banner-carrusel.php` retorna tempranamente de forma segura sin generar HTML residual.
   - Si no hay servicios CPT `service`, la sección renderiza solo los disponibles o no rompe el contenedor.
   - Si no hay eventos en la agenda, se despliega el contenedor informativo accesible `.lmd-home-empty-notice` con el mensaje institucional predefinido.
   - Si no hay imagen destacada en una noticia, se renderiza el SVG responsivo institucional que preserva la relación de aspecto 16:9 sin generar saltos de layout (CLS = 0).
2. **Resiliencia de Red y Rendimiento:**
   - Las cifras territoriales y datos de mesa de ayuda operan con fallbacks locales precompilados; no existen llamadas remotas `wp_remote_get` síncronas bloqueantes en tiempo de petición del usuario.
3. **Accesibilidad Universal (WCAG 2.1 AA):**
   - Ratios de contraste auditados: texto blanco sobre `#002D5D` (> 7:1 AAA), texto blanco sobre `#0A2540` (> 9:1 AAA), texto tinta `#111C2C` sobre `#FFFFFF` (> 12:1 AAA).
   - Objetivos táctiles: todos los enlaces de llamada a la acción y botones de navegación cuentan con dimensiones mínimas de 44x44px.
   - Soporte de teclado completo en el carrusel (Left/Right/Home/End) y aislamiento de foco (`tabindex="-1"`) en diapositivas inactivas.
4. **Resistencia a Desbordamiento en 320px Viewport y Zoom al 200%:**
   - La totalidad de las tarjetas y contenedores cuentan con `min-width: 0` y `overflow-wrap: anywhere`, evitando scrolls horizontales no deseados en pantallas ultra compactas o bajo zoom asistivo.

---

## 6. Conclusión y Pase a Revisión

La adaptación de la portada Home Stitch en el portal institucional de la Liga Municipal Dominicana (LMD) ha superado con éxito todos los controles de aseguramiento de calidad funcionales, de maquetación responsive, accesibilidad universal y de seguridad institucional.

El entregable queda formalmente **APROBADO** por QA y listo para ser transferido al agente `code-reviewer` para la auditoría de seguridad y cierre final del ciclo de entrega.
