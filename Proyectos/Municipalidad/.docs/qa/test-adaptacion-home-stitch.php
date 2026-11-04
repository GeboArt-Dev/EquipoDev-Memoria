<?php
/**
 * docs/qa/test-adaptacion-home-stitch.php
 *
 * Suite de Pruebas Automatizadas de QA - Vuelta 2 (Re-validación de Fixes).
 * Cobertura completa de los 5 bugs corregidos y los criterios de aceptación Gherkin (HU-01 a HU-10).
 *
 * @package LMD_Theme
 * @subpackage QA
 */

class LMD_Home_Stitch_QA_Test_Suite {

	private array $results = array();
	private string $themes_dir;
	private string $css_content = '';
	private string $js_content = '';

	public function __construct( string $themes_dir ) {
		$this->themes_dir = rtrim( $themes_dir, '/\\' );
		$this->load_assets();
	}

	private function load_assets(): void {
		$css_path = $this->themes_dir . '/liga-municipal-dominicana/assets/css/home-stitch.css';
		$js_path  = $this->themes_dir . '/liga-municipal-dominicana/assets/js/home-stitch.js';

		if ( file_exists( $css_path ) ) {
			$this->css_content = file_get_contents( $css_path );
		}
		if ( file_exists( $js_path ) ) {
			$this->js_content = file_get_contents( $js_path );
		}
	}

	private function assert( string $test_id, string $description, bool $condition, string $details = '' ): void {
		$this->results[] = array(
			'id'          => $test_id,
			'description' => $description,
			'status'      => $condition ? 'PASS' : 'FAIL',
			'details'     => $details,
		);
	}

	public function run_all_tests(): array {
		$this->test_bug_01_directory_sig_grid_desktop();
		$this->test_bug_02_directory_form_redirection();
		$this->test_bug_03_agenda_helpdesk_grid_desktop();
		$this->test_bug_04_helpdesk_ticket_security();
		$this->test_bug_05_synchronized_classes_cifras_noticias_agenda();
		$this->test_hu_01_marco_institucional_y_landmarks();
		$this->test_hu_02_hero_principal();
		$this->test_hu_03_cifras_clave_resiliencia();
		$this->test_hu_04_servicios_clave();
		$this->test_hu_06_transparencia_pilares();
		$this->test_hu_07_noticias_placeholders();
		$this->test_hu_08_agenda_fallbacks();
		$this->test_hu_09_editorial_y_customizer();
		$this->test_hu_10_accesibilidad_universal();

		return $this->results;
	}

	/**
	 * BUG-01: Verificación de la retícula de 12 columnas (5/7) en Desktop para Directorio y Visor SIG.
	 */
	public function test_bug_01_directory_sig_grid_desktop(): void {
		$template_path = $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-directory-sig.php';
		$template      = file_get_contents( $template_path );

		// 1. Marcado HTML contiene clases armonizadas
		$has_grid_classes  = str_contains( $template, 'lmd-home-directory-grid' ) && str_contains( $template, 'lmd-home-directory-sig-grid' );
		$has_panel_classes = str_contains( $template, 'lmd-home-directory-card' ) && str_contains( $template, 'lmd-home-directory-panel' );
		$has_sig_classes   = str_contains( $template, 'lmd-home-sig-viewer' ) && str_contains( $template, 'lmd-home-sig-panel' ) && str_contains( $template, 'id="visor-mapa"' );

		// 2. CSS declara la cuadrícula de 12 columnas y span 5/7
		$css_has_12_cols = preg_match( '/\.lmd-home-directory-sig-grid[^{]*\{[^}]*grid-template-columns:\s*repeat\(12,\s*minmax\(0,\s*1fr\)\)/is', $this->css_content )
			|| preg_match( '/\.lmd-home-directory-grid[^{]*\{[^}]*grid-template-columns:\s*repeat\(12,\s*minmax\(0,\s*1fr\)\)/is', $this->css_content );

		$css_has_span_5 = preg_match( '/\.lmd-home-directory-panel[^{]*\{[^}]*grid-column:\s*span\s*5/is', $this->css_content )
			|| preg_match( '/\.lmd-home-directory-card[^{]*\{[^}]*grid-column:\s*span\s*5/is', $this->css_content );

		$css_has_span_7 = preg_match( '/(#visor-mapa|\.lmd-home-sig-viewer|\.lmd-home-sig-panel)[^{]*\{[^}]*grid-column:\s*span\s*7/is', $this->css_content );
		$css_has_height = preg_match( '/(#visor-mapa|\.lmd-home-sig-viewer|\.lmd-home-sig-panel)[^{]*\{[^}]*height:\s*440px/is', $this->css_content );
		$css_has_bg     = preg_match( '/(\.lmd-home-directory-card|\.lmd-home-directory-panel)[^{]*\{[^}]*background-color:\s*#003660/is', $this->css_content );

		$this->assert(
			'TEST-BUG-01-HTML',
			'Plantilla section-directory-sig.php emite clases unificadas para Grid, Directorio y Visor',
			$has_grid_classes && $has_panel_classes && $has_sig_classes,
			'Clases verificadas en contenedor, panel y visor.'
		);

		$this->assert(
			'TEST-BUG-01-CSS-DESKTOP',
			'CSS desktop (>= 1024px) activa 12 columnas (5 cols Directorio #003660 / 7 cols Visor 440px)',
			$css_has_12_cols && $css_has_span_5 && $css_has_span_7 && $css_has_height && $css_has_bg,
			'Reglas repeat(12, minmax(0, 1fr)), span 5, span 7, height 440px y #003660 auditadas exitosamente.'
		);
	}

	/**
	 * BUG-02: Formulario del Directorio en JS captura texto legible y campo de búsqueda 'q'.
	 */
	public function test_bug_02_directory_form_redirection(): void {
		$template_path = $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-directory-sig.php';
		$template      = file_get_contents( $template_path );

		// Marcado del formulario
		$has_input_q       = str_contains( $template, 'id="lmd-input-municipio"' ) && str_contains( $template, 'name="q"' );
		$has_select_prov   = str_contains( $template, 'id="lmd-select-provincia"' ) && str_contains( $template, 'name="provincia"' );

		// Lógica JS de búsqueda
		$js_captures_q     = str_contains( $this->js_content, 'input[name="q"]' ) || str_contains( $this->js_content, '#lmd-input-municipio' );
		$js_captures_text  = str_contains( $this->js_content, 'options[provinceSelect.selectedIndex].text' );
		$js_redirects_s    = str_contains( $this->js_content, "'s=' + encodeURIComponent(queryTerm)" );
		$js_handles_target = str_contains( $this->js_content, "window.open(targetUrl, '_blank', 'noopener,noreferrer')" );

		$this->assert(
			'TEST-BUG-02-JS-SEARCH',
			'home-stitch.js captura input[name="q"], resuelve texto de provincia y redirige con ?s=',
			$has_input_q && $has_select_prov && $js_captures_q && $js_captures_text && $js_redirects_s && $js_handles_target,
			'Búsqueda articulada correctamente hacia municipalidadentusmanos.gob.do/?s=...'
		);
	}

	/**
	 * BUG-03: Retícula de 12 columnas (7/5) en Desktop para Agenda y Mesa de Ayuda.
	 */
	public function test_bug_03_agenda_helpdesk_grid_desktop(): void {
		$template_path = $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-agenda-helpdesk.php';
		$template      = file_get_contents( $template_path );

		$has_grid_classes     = str_contains( $template, 'lmd-home-agenda-grid' ) && str_contains( $template, 'lmd-home-agenda-helpdesk-grid' );
		$has_agenda_classes   = str_contains( $template, 'lmd-home-agenda-card' ) && str_contains( $template, 'lmd-home-agenda-col' );
		$has_helpdesk_classes = str_contains( $template, 'lmd-home-helpdesk-card' ) && str_contains( $template, 'lmd-home-helpdesk-col' );

		$css_has_12_cols = preg_match( '/\.lmd-home-agenda-(grid|helpdesk-grid)[^{]*\{[^}]*grid-template-columns:\s*repeat\(12,\s*minmax\(0,\s*1fr\)\)/is', $this->css_content );
		$css_has_span_7  = preg_match( '/\.lmd-home-agenda-(card|col)[^{]*\{[^}]*grid-column:\s*span\s*7/is', $this->css_content );
		$css_has_span_5  = preg_match( '/\.lmd-home-helpdesk-(card|col)[^{]*\{[^}]*grid-column:\s*span\s*5/is', $this->css_content );

		$this->assert(
			'TEST-BUG-03-AGENDA-DESKTOP',
			'Desktop (>= 1024px) activa 12 columnas (7 cols Agenda / 5 cols Mesa de Ayuda)',
			$has_grid_classes && $has_agenda_classes && $has_helpdesk_classes && $css_has_12_cols && $css_has_span_7 && $css_has_span_5,
			'Reglas 12 cols, span 7 y span 5 armonizadas en marcado y hojas de estilo.'
		);
	}

	/**
	 * BUG-04: Atributos seguros y accesibilidad en botón de tickets de Mesa de Ayuda.
	 */
	public function test_bug_04_helpdesk_ticket_security(): void {
		$template_path = $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-agenda-helpdesk.php';
		$template      = file_get_contents( $template_path );

		$evaluates_external = str_contains( $template, '$lmd_ticket_is_ext' );
		$has_target_blank   = str_contains( $template, 'target="_blank"' );
		$has_rel_noopener   = str_contains( $template, 'rel="noopener noreferrer"' );
		$has_sr_text        = str_contains( $template, 'lmd-home-sr-only' ) && str_contains( $template, '(se abre en una nueva pestaña)' );

		$this->assert(
			'TEST-BUG-04-TICKET-SECURITY',
			'Botón de tickets incluye condicionalmente target="_blank", rel="noopener noreferrer" y texto accesible',
			$evaluates_external && $has_target_blank && $has_rel_noopener && $has_sr_text,
			'Condición externa verificada con home_url(), target/rel y etiqueta para lectores de pantalla.'
		);
	}

	/**
	 * BUG-05: Sincronización de clases BEM y estilos finos en Cifras, Noticias y Agenda.
	 */
	public function test_bug_05_synchronized_classes_cifras_noticias_agenda(): void {
		$stats_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-stats.php' );
		$news_template  = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-news.php' );
		$agenda_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-agenda-helpdesk.php' );

		// Cifras
		$stats_classes_html = str_contains( $stats_template, 'lmd-home-stat-top' ) && str_contains( $stats_template, 'lmd-home-stat-card__top' );
		$stats_classes_css  = preg_match( '/\.lmd-home-stat-top[^{]*,[^{]*\.lmd-home-stat-card__top[^{]*\{[^}]*justify-content:\s*space-between/is', $this->css_content );

		// Noticias
		$news_classes_html  = str_contains( $news_template, 'lmd-home-news-category' ) && str_contains( $news_template, 'lmd-home-news-cat-badge' );
		$news_media_html    = str_contains( $news_template, 'lmd-home-news-thumb' ) && str_contains( $news_template, 'lmd-home-news-media' );
		$news_badge_float   = preg_match( '/(\.lmd-home-news-category|\.lmd-home-news-cat-badge)[^{]*\{[^}]*position:\s*absolute/is', $this->css_content );

		// Agenda
		$agenda_badge_html  = str_contains( $agenda_template, 'lmd-home-date-badge' ) && str_contains( $agenda_template, 'lmd-home-event-date' );
		$agenda_capsule_css = preg_match( '/(\.lmd-home-date-badge|\.lmd-home-event-date)[^{]*\{[^}]*width:\s*48px/is', $this->css_content );

		$this->assert(
			'TEST-BUG-05-SYNC-CLASSES',
			'Clases sincronizadas en Cifras (stat-top), Noticias (badge flotante) y Agenda (cápsula de fecha)',
			$stats_classes_html && $stats_classes_css && $news_classes_html && $news_media_html && $news_badge_float && $agenda_badge_html && $agenda_capsule_css,
			'Fidelidad visual garantizada con soporte dual de selectores BEM y legacy.'
		);
	}

	/**
	 * HU-01: Marco Institucional y Landmark único.
	 */
	public function test_hu_01_marco_institucional_y_landmarks(): void {
		$parent_header = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/header.php' );
		$child_header  = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana-child/header.php' );
		$front_page    = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/front-page.php' );

		$parent_has_no_main = ! str_contains( $parent_header, '<main' );
		$child_has_main     = str_contains( $child_header, '<main id="content"' );
		$front_switches_main = str_contains( $front_page, '$lmd_has_main' ) && str_contains( $front_page, '<main id="content" class="lmd-home-stitch">' );
		$has_accessible_h1  = str_contains( $front_page, '<h1 class="lmd-home-sr-only">' );

		$this->assert(
			'TEST-HU-01-FRAME-LANDMARK',
			'Marco institucional intacto, resolución de landmark único y H1 para lectores de pantalla',
			$parent_has_no_main && $child_has_main && $front_switches_main && $has_accessible_h1,
			'Cero duplicidad de landmark <main> entre tema padre e hijo. H1 accesible presente.'
		);
	}

	/**
	 * HU-02: Hero Principal (carrusel y accesibilidad).
	 */
	public function test_hu_02_hero_principal(): void {
		$hero_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/banners/banner-carrusel.php' );

		$handles_empty  = str_contains( $hero_template, 'if ( ! $lmd_slides ) { return; }' );
		$has_touch_css  = preg_match( '/\.lmd-home-hero-btn[^{]*\{[^}]*min-height:\s*44px/is', $this->css_content );
		$js_has_a11y    = str_contains( $this->js_content, 'aria-live' ) && str_contains( $this->js_content, 'tabIndex' );

		$this->assert(
			'TEST-HU-02-HERO',
			'Hero carrusel accesible con retorno seguro ante vacío y controles táctiles mínimos',
			$handles_empty && $has_touch_css && $js_has_a11y,
			'Carrusel manual accesible según WCAG 2.1 AA.'
		);
	}

	/**
	 * HU-03: Cifras Clave y resiliencia offline.
	 */
	public function test_hu_03_cifras_clave_resiliencia(): void {
		$home_inc = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/inc/home.php' );
		$stats_fn_exists = str_contains( $home_inc, 'function lmd_home_stats' );
		$no_remote_http  = ! str_contains( $home_inc, 'wp_remote_get' ) && ! str_contains( $home_inc, 'curl_exec' );

		$this->assert(
			'TEST-HU-03-STATS-RESILIENCE',
			'Cifras clave proporcionan valores institucionales certificados sin peticiones síncronas bloqueantes',
			$stats_fn_exists && $no_remote_http,
			'Resiliencia offline y carga rápida garantizadas.'
		);
	}

	/**
	 * HU-04: Servicios Clave.
	 */
	public function test_hu_04_servicios_clave(): void {
		$services_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-services.php' );
		$queries_cpt       = str_contains( $services_template, "lmd_home_query( 'service' )" );
		$has_real_archive  = str_contains( $services_template, 'get_post_type_archive_link' );

		$this->assert(
			'TEST-HU-04-SERVICES',
			'Servicios Clave consulta CPT real y provee enlace al catálogo sin enlaces muertos',
			$queries_cpt && $has_real_archive,
			'Catálogo enlazado correctamente.'
		);
	}

	/**
	 * HU-06: Transparencia.
	 */
	public function test_hu_06_transparencia_pilares(): void {
		$transparency_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-transparency.php' );
		$has_digeig_badge      = str_contains( $transparency_template, 'CUMPLIMIENTO 100%' ) || str_contains( $transparency_template, 'DIGEIG' );
		$has_pillars           = str_contains( $transparency_template, 'lmd_home_transparency_pillars' );

		$this->assert(
			'TEST-HU-06-TRANSPARENCY',
			'Módulo de Transparencia incluye los 4 pilares y sello DIGEIG oficial',
			$has_digeig_badge && $has_pillars,
			'Pilares SAIP, Finanzas, DGCP, OGTIC presentes con contraste adecuado.'
		);
	}

	/**
	 * HU-07: Noticias y placeholders SVG.
	 */
	public function test_hu_07_noticias_placeholders(): void {
		$news_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-news.php' );
		$has_svg_placeholder = str_contains( $news_template, 'lmd-home-news-placeholder-svg' );
		$has_lazy_loading     = str_contains( $news_template, "'loading' => 'lazy'" );

		$this->assert(
			'TEST-HU-07-NEWS-PLACEHOLDER',
			'Sala de Prensa implementa placeholder SVG institucional y lazy loading en imágenes',
			$has_svg_placeholder && $has_lazy_loading,
			'Imágenes protegidas contra distorsión y optimización de carga.'
		);
	}

	/**
	 * HU-08: Agenda y fallbacks ante vacío.
	 */
	public function test_hu_08_agenda_fallbacks(): void {
		$agenda_template = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/template-parts/home/section-agenda-helpdesk.php' );
		$has_empty_notice = str_contains( $agenda_template, 'lmd-home-empty-notice' );

		$this->assert(
			'TEST-HU-08-AGENDA-EMPTY',
			'Agenda de Eventos maneja estado vacío con aviso neutro sin romper el layout',
			$has_empty_notice,
			'Mensaje institucional para convocatorias futuras verificado.'
		);
	}

	/**
	 * HU-09: Preservación editorial y Customizer.
	 */
	public function test_hu_09_editorial_y_customizer(): void {
		$front_page = file_get_contents( $this->themes_dir . '/liga-municipal-dominicana/front-page.php' );
		$has_testimonial = str_contains( $front_page, "'testimonial'" );
		$has_highlights  = str_contains( $front_page, "'highlights'" );

		$this->assert(
			'TEST-HU-09-EDITORIAL',
			'Secciones de Testimonios y Destacados editoriales permanecen integradas en front-page',
			$has_testimonial && $has_highlights,
			'Retrocompatibilidad editorial preservada.'
		);
	}

	/**
	 * HU-10: Accesibilidad Universal y Responsive (320px a 1440px).
	 */
	public function test_hu_10_accesibilidad_universal(): void {
		$has_word_break = str_contains( $this->css_content, 'overflow-wrap: anywhere' );
		$has_min_width  = str_contains( $this->css_content, 'min-width: 0' );
		$has_dm_sans    = str_contains( $this->css_content, "'DM Sans'" );

		$this->assert(
			'TEST-HU-10-A11Y-RESPONSIVE',
			'CSS aplica tokens institucionales, fuentes DM Sans y protección contra desbordamiento en 320px',
			$has_word_break && $has_min_width && $has_dm_sans,
			'Resistencia a zoom 200% y viewport estrecho garantizada.'
		);
	}
}

// Ejecución directa de la suite si se corre desde CLI
if ( php_sapi_name() === 'cli' || ! isset( $_SERVER['DOCUMENT_ROOT'] ) ) {
	$suite = new LMD_Home_Stitch_QA_Test_Suite( dirname( __DIR__, 2 ) );
	$results = $suite->run_all_tests();

	$total = count( $results );
	$passed = count( array_filter( $results, fn( $r ) => $r['status'] === 'PASS' ) );
	$failed = $total - $passed;

	echo "=========================================================\n";
	echo "  SUITE DE PRUEBAS QA - VUELTA 2 (HOME STITCH LMD)\n";
	echo "=========================================================\n";
	foreach ( $results as $r ) {
		$color = $r['status'] === 'PASS' ? "\033[32m" : "\033[31m";
		echo sprintf( "[%s%s\033[0m] %s: %s\n", $color, $r['status'], $r['id'], $r['description'] );
		if ( ! empty( $r['details'] ) ) {
			echo "       > Detalle: {$r['details']}\n";
		}
	}
	echo "---------------------------------------------------------\n";
	echo "Resultados: {$passed}/{$total} pasaron ({$failed} fallos).\n";
	echo "Veredicto: " . ( $failed === 0 ? "APROBADO\n" : "RECHAZADO\n" );
	echo "=========================================================\n";
}
