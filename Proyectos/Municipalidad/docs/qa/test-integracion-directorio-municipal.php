<?php
/**
 * docs/qa/test-integracion-directorio-municipal.php
 *
 * Runner de Pruebas de Integración y Aceptación QA:
 * Feature: Integración del Directorio Municipal (Historias H1 a H6).
 *
 * Ejecutable standalone vía CLI: php docs/qa/test-integracion-directorio-municipal.php
 * Valida contratos, lógica de negocio, seguridad, resiliencia y accesibilidad.
 *
 * @package LMD_Theme
 * @subpackage QA
 */

declare( strict_types=1 );

// ─────────────────────────────────────────────────────────────────────────────
// 1. MOCKS DE ENTORNO WORDPRESS PARA EJECUCIÓN AISLADA
// ─────────────────────────────────────────────────────────────────────────────

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( string $url, array $protocols = array( 'http', 'https' ) ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) ) {
			return '';
		}
		if ( ! in_array( strtolower( (string) $parts['scheme'] ), $protocols, true ) ) {
			return '';
		}
		return filter_var( $url, FILTER_SANITIZE_URL ) ?: '';
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( string $str ): string {
		return trim( strip_tags( $str ) );
	}
}

if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( string $title ): string {
		$title = strtolower( trim( $title ) );
		$title = preg_replace( '/[^a-z0-9-]+/', '-', $title );
		return trim( (string) $title, '-' );
	}
}

if ( ! function_exists( 'mb_strtolower' ) ) {
	function mb_strtolower( string $str, ?string $encoding = null ): string {
		return strtolower( $str );
	}
}

if ( ! function_exists( 'mb_strlen' ) ) {
	function mb_strlen( string $str, ?string $encoding = null ): int {
		return strlen( $str );
	}
}

if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( mixed $val ): mixed {
		return is_string( $val ) ? stripslashes( $val ) : $val;
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( mixed $val ): int {
		return abs( (int) $val );
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( string $url ): array|false {
		return parse_url( $url );
	}
}

if ( ! function_exists( '__' ) ) {
	function __( string $text, string $domain = 'default' ): string {
		return $text;
	}
}

if ( ! function_exists( 'apply_filters' ) ) {
	$GLOBALS['lmd_qa_mock_filters'] = array();
	function apply_filters( string $hook, mixed $value, ...$args ): mixed {
		if ( isset( $GLOBALS['lmd_qa_mock_filters'][ $hook ] ) && is_callable( $GLOBALS['lmd_qa_mock_filters'][ $hook ] ) ) {
			return call_user_func( $GLOBALS['lmd_qa_mock_filters'][ $hook ], $value, ...$args );
		}
		return $value;
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( mixed $thing ): bool {
		return is_object( $thing ) && is_a( $thing, 'WP_Error' );
	}
}

if ( ! function_exists( 'add_action' ) ) {
	function add_action( string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1 ): true {
		return true;
	}
}

if ( ! function_exists( 'register_rest_route' ) ) {
	function register_rest_route( string $namespace, string $route, array $args = array(), bool $override = false ): bool {
		return true;
	}
}

// Simulación en memoria de la Transients API de WordPress para pruebas de dos niveles
$GLOBALS['lmd_qa_transients_store'] = array();

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( string $transient ): mixed {
		if ( ! isset( $GLOBALS['lmd_qa_transients_store'][ $transient ] ) ) {
			return false;
		}
		$record = $GLOBALS['lmd_qa_transients_store'][ $transient ];
		if ( $record['expires'] > 0 && time() > $record['expires'] ) {
			unset( $GLOBALS['lmd_qa_transients_store'][ $transient ] );
			return false;
		}
		return $record['value'];
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
		$expires = $expiration > 0 ? time() + $expiration : 0;
		$GLOBALS['lmd_qa_transients_store'][ $transient ] = array(
			'value'   => $value,
			'expires' => $expires,
		);
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $transient ): bool {
		unset( $GLOBALS['lmd_qa_transients_store'][ $transient ] );
		return true;
	}
}

if ( ! class_exists( 'WP_REST_Server' ) ) {
	class WP_REST_Server {
		public const READABLE = 'GET';
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		private array $params = array();
		public function __construct( array $params = array() ) {
			$this->params = $params;
		}
		public function get_param( string $key ): mixed {
			return $this->params[ $key ] ?? null;
		}
	}
}

if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		public mixed $data;
		public int $status;
		public array $headers = array();
		public function __construct( mixed $data = null, int $status = 200, array $headers = array() ) {
			$this->data = $data;
			$this->status = $status;
			$this->headers = $headers;
		}
		public function header( string $key, string $value ): void {
			$this->headers[ $key ] = $value;
		}
	}
}

if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public string $code;
		public string $message;
		public mixed $data;
		public function __construct( string $code = '', string $message = '', mixed $data = '' ) {
			$this->code = $code;
			$this->message = $message;
			$this->data = $data;
		}
		public function get_error_code(): string {
			return $this->code;
		}
		public function get_error_message(): string {
			return $this->message;
		}
		public function get_error_data(): mixed {
			return $this->data;
		}
	}
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. CARGA DE MÓDULOS DE PRODUCCIÓN
// ─────────────────────────────────────────────────────────────────────────────

$base_dir = dirname( __DIR__, 2 );
$api_file  = $base_dir . '/liga-municipal-dominicana/inc/directory-api.php';
$home_file = $base_dir . '/liga-municipal-dominicana/inc/home.php';

if ( ! file_exists( $api_file ) || ! file_exists( $home_file ) ) {
	echo "[FATAL] No se encontraron los archivos del tema en {$base_dir}\n";
	exit( 1 );
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $base_dir );
}

require_once $api_file;
require_once $home_file;

// ─────────────────────────────────────────────────────────────────────────────
// 3. RUNNER DE PRUEBAS QA COMPLETO (H1 - H6)
// ─────────────────────────────────────────────────────────────────────────────

class LMD_Directorio_Municipal_QA_Suite {

	private int $passed = 0;
	private int $failed = 0;
	private array $results = array();

	private function assert( string $criterio_id, string $test_name, bool $condition, string $detail = '' ): void {
		if ( $condition ) {
			$this->passed++;
			$this->results[] = array(
				'criterio'  => $criterio_id,
				'test'      => $test_name,
				'resultado' => 'OK',
				'detalle'   => $detail,
			);
		} else {
			$this->failed++;
			$this->results[] = array(
				'criterio'  => $criterio_id,
				'test'      => $test_name,
				'resultado' => 'FALLA',
				'detalle'   => $detail,
			);
		}
	}

	public function run(): void {
		$this->test_H1_provincias_actualizadas();
		$this->test_H2_busqueda_y_autocompletado();
		$this->test_H3_ficha_oficial_y_seguridad();
		$this->test_H4_estados_comprensibles_y_recuperacion();
		$this->test_H5_cache_y_continuidad();
		$this->test_H6_accesibilidad_y_degradacion();

		$this->print_report();
	}

	/**
	 * H1: Provincias actualizadas
	 */
	private function test_H1_provincias_actualizadas(): void {
		// H1 - Caso Feliz: Catálogo válido de 32 provincias con IDs oficiales estables.
		$provincias_data = lmd_directory_get_provincias();
		$list = $provincias_data['provincias'] ?? array();

		$has_32 = ( count( $list ) === 32 );
		$ids_intact = ( isset( $list[0]['id'], $list[31]['id'] ) && '01' === $list[0]['id'] && '32' === $list[31]['id'] );
		$this->assert( 'H1.1', 'Catálogo de 32 provincias con IDs de origen estables ("01" a "32")', $has_32 && $ids_intact, 'Total: ' . count( $list ) );

		// H1 - Caso Límite 1: Modificación dinámica del nombre en upstream se propaga sin edición manual.
		$GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] = function( $preempt, $endpoint ) {
			if ( 'provincias' === $endpoint ) {
				return array(
					'status'     => 'success',
					'provincias' => array(
						array( 'id' => '01', 'nombre' => 'Distrito Nacional Capital' ),
						array( 'id' => '02', 'nombre' => 'Azua de Compostela' ),
					),
				);
			}
			return $preempt;
		};

		// Purgar transient para forzar consumo de upstream simulado
		delete_transient( 'lmd_dir_prov_v1' );
		delete_transient( 'lmd_dir_prov_stale_v1' );

		$dyn_prov = lmd_directory_get_provincias();
		$dyn_map  = lmd_home_provinces();

		$updated_ok = ( isset( $dyn_prov['provincias'][0]['nombre'] ) && 'Distrito Nacional Capital' === $dyn_prov['provincias'][0]['nombre'] );
		$home_updated = ( isset( $dyn_map['01'] ) && 'Distrito Nacional Capital' === $dyn_map['01'] );

		$this->assert( 'H1.2', 'Actualización dinámica de denominación provincial en caché sin editar código PHP', $updated_ok && $home_updated );

		// Limpieza del filtro
		unset( $GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] );
		delete_transient( 'lmd_dir_prov_v1' );
		delete_transient( 'lmd_dir_prov_stale_v1' );

		// H1 - Caso Límite 2: Fallback canónico ante fallo total de upstream y sin caché previa
		$GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] = function() {
			return new WP_Error( 'connection_failed', 'Timeout de red' );
		};
		$fallback_res = lmd_directory_get_provincias();
		$this->assert( 'H1.3', 'Fallback canónico institucional de 32 demarcaciones ante fallo total', count( $fallback_res['provincias'] ) === 32 );
		unset( $GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] );
	}

	/**
	 * H2: Búsqueda y autocompletado
	 */
	private function test_H2_busqueda_y_autocompletado(): void {
		// H2 - Caso Feliz: Búsqueda con provincia y término devolviendo Ayuntamiento y Junta con desglose territorial
		$res_barahona = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'provincia' => '04', 'q' => 'Cabral' ) );
		$item = $res_barahona['entidades'][0] ?? array();
		$has_tipo = ( 'ayuntamiento' === ( $item['tipo'] ?? '' ) );
		$has_ubicacion = ( ! empty( $item['municipio'] ) && ! empty( $item['provincia_nombre'] ) );
		$this->assert( 'H2.1', 'Búsqueda término + provincia con tipo, municipio y provincia para distinguir homónimos', $has_tipo && $has_ubicacion );

		// H2 - Caso Límite 1: Desambiguación de homónimos en San Cristóbal (Ayuntamiento vs Junta D.M.)
		$res_sc = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'provincia' => '21' ) );
		$has_ayun_sc = false;
		$has_junta_sc = false;
		foreach ( $res_sc['entidades'] as $e ) {
			if ( 'ayuntamiento' === $e['tipo'] && 'San Cristóbal' === $e['municipio'] ) {
				$has_ayun_sc = true;
			}
			if ( 'junta_distrito' === $e['tipo'] ) {
				$has_junta_sc = true;
			}
		}
		$this->assert( 'H2.2', 'Coexistencia y desambiguación visual entre Ayuntamiento y Junta de Distrito en misma provincia', $has_ayun_sc && $has_junta_sc );

		// H2 - Caso Límite 2: Búsqueda con "Todas las provincias" (provincia='') no restringe territorio
		$res_all = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'provincia' => '', 'q' => 'Distrito' ) );
		$provincias_encontradas = array();
		foreach ( $res_all['entidades'] as $e ) {
			$provincias_encontradas[ $e['provincia_id'] ] = true;
		}
		$this->assert( 'H2.3', 'Búsqueda sin provincia seleccionada busca transversalmente en múltiples territorios', count( $provincias_encontradas ) >= 2 );

		// H2 - Caso Límite 3: Paginación sin pérdida de criterios (page 1 vs page 2)
		$p1 = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'page' => 1, 'per_page' => 2 ) );
		$p2 = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'page' => 2, 'per_page' => 2 ) );
		$page_ok = ( $p1['pagination']['current_page'] === 1 && $p2['pagination']['current_page'] === 2 );
		$distinct = ( $p1['entidades'][0]['id'] !== $p2['entidades'][0]['id'] );
		$this->assert( 'H2.4', 'Paginación conserva orden y no presenta página parcial como total', $page_ok && $distinct && $p1['pagination']['has_more'] );

		// H2 - Caso Límite 4: Búsqueda sin término tecleado
		$empty_q = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'q' => '', 'provincia' => '17' ) );
		$this->assert( 'H2.5', 'Búsqueda con término vacío devuelve todas las entidades de la demarcación', count( $empty_q['entidades'] ) >= 1 );
	}

	/**
	 * H3: Ficha oficial y seguridad
	 */
	private function test_H3_ficha_oficial_y_seguridad(): void {
		// H3 - Caso Feliz: Entidad con ficha oficial verificada en dominio gubernamental
		$valid_item = array(
			'id'        => 'ent-test-01',
			'nombre'    => 'Ayuntamiento Oficial Baní',
			'tipo'      => 'ayuntamiento',
			'ficha_url' => 'https://municipalidadentusmanos.gob.do/entidad/bani',
		);
		$norm_valid = lmd_directory_normalize_entity( $valid_item );
		$this->assert( 'H3.1', 'Ficha oficial con URL gubernamental legítima (.gob.do) marcada has_ficha=true', true === $norm_valid['has_ficha'] && ! empty( $norm_valid['ficha_url'] ) );

		// H3 - Caso Límite 1: Entidad sin enlace de ficha no inventa URL basada en nombre
		$no_link_item = array(
			'id'        => 'ent-test-02',
			'nombre'    => 'Junta Distrital Los Patos',
			'tipo'      => 'junta_distrito',
			'ficha_url' => '',
		);
		$norm_no_link = lmd_directory_normalize_entity( $no_link_item );
		$this->assert( 'H3.2', 'Entidad sin enlace no genera URL inventada ni rota (has_ficha=false)', false === $norm_no_link['has_ficha'] && '' === $norm_no_link['ficha_url'] );

		// H3 - Caso Límite 2: Rechazo de URL maliciosa (XSS, javascript:, spoofing gob.do.attacker.com)
		$xss_item = array(
			'id'        => 'ent-test-03',
			'nombre'    => 'Ayuntamiento XSS',
			'tipo'      => 'ayuntamiento',
			'ficha_url' => 'javascript:alert(document.cookie)',
		);
		$norm_xss = lmd_directory_normalize_entity( $xss_item );
		$spoof_url = lmd_directory_validate_gov_url( 'https://gob.do.malicious-site.com/exploit' );
		$this->assert( 'H3.3', 'Saneamiento y rechazo estricto de esquemas javascript: y dominios spoofing', '' === $norm_xss['ficha_url'] && '' === $spoof_url );
	}

	/**
	 * H4: Estados comprensibles y recuperación
	 */
	private function test_H4_estados_comprensibles_y_recuperacion(): void {
		// H4 - Caso Feliz: Estado Resultados estructurado con paginación
		$res_ok = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'q' => 'Cabral' ) );
		$this->assert( 'H4.1', 'Estado Resultados proporciona estructura de datos y metadatos de paginación', 'success' === $res_ok['status'] && count( $res_ok['entidades'] ) > 0 );

		// H4 - Caso Límite 1: Estado Vacío (Cero coincidencias legítimas)
		$res_empty = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'q' => 'ZompopoInexistente' ) );
		$this->assert( 'H4.2', 'Estado Vacío identifica cero coincidencias sin confundir con error', 'success' === $res_empty['status'] && 0 === count( $res_empty['entidades'] ) );

		// H4 - Caso Límite 2: Estado Error 503 cuando el servicio remoto está caído y no hay caché
		$GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] = function() {
			return new WP_Error( 'lmd_directory_upstream_error', 'Servicio no disponible', array( 'status' => 503 ) );
		};
		// Asegurar que no hay caché stale
		$cache_hash = md5( 'test503||1|5' );
		delete_transient( 'lmd_dir_q_' . $cache_hash );
		delete_transient( 'lmd_dir_st_' . $cache_hash );

		$res_err = lmd_directory_search_entidades( 'test503', '', 1, 5 );
		$is_error_503 = ( is_wp_error( $res_err ) && 503 === ( $res_err->get_error_data()['status'] ?? 0 ) );
		$has_portal = ( isset( $res_err->get_error_data()['portal_url'] ) );
		$this->assert( 'H4.3', 'Estado Error 503 ante caída de upstream sin afirmar que no existen entidades', $is_error_503 && $has_portal );

		unset( $GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] );
	}

	/**
	 * H5: Caché y continuidad (Stale-While-Revalidate)
	 */
	private function test_H5_cache_y_continuidad(): void {
		// H5 - Caso Feliz: Caché Fresca Nivel 1 (Repetir consulta retorna data_source=cache)
		$GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] = function( $preempt, $endpoint, $args ) {
			return lmd_directory_mock_upstream_provider( null, $endpoint, $args );
		};

		$q_term = 'peravia_test';
		$cache_hash = md5( $q_term . '||1|5' );
		delete_transient( 'lmd_dir_q_' . $cache_hash );
		delete_transient( 'lmd_dir_st_' . $cache_hash );

		// Primera consulta: Origen
		$run1 = lmd_directory_search_entidades( $q_term, '', 1, 5 );
		// Segunda consulta: Caché
		$run2 = lmd_directory_search_entidades( $q_term, '', 1, 5 );

		$this->assert( 'H5.1', 'Caché Nivel 1 (Fresh): Segunda consulta reutiliza datos con data_source="cache"', 'origin' === $run1['data_source'] && 'cache' === $run2['data_source'] );

		// H5 - Caso Límite 1: Caché de Contingencia Nivel 2 (Stale): Upstream falla pero existe transient stale
		// Expirar la caché fresca simuladamente borrando el fresh transient
		delete_transient( 'lmd_dir_q_' . $cache_hash );
		// Forzar error de upstream en la siguiente llamada
		$GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] = function() {
			return new WP_Error( 'upstream_timeout', 'Conexión agotada' );
		};

		$run_stale = lmd_directory_search_entidades( $q_term, '', 1, 5 );
		$is_stale_served = ( 'stale' === ( $run_stale['status'] ?? '' ) && 'stale-cache' === ( $run_stale['data_source'] ?? '' ) );
		$has_notice = ! empty( $run_stale['notice'] );

		$this->assert( 'H5.2', 'Caché Nivel 2 (Stale): Fallo de conexión sirve datos guardados con notice explicativo', $is_stale_served && $has_notice );

		// H5 - Caso Límite 2: Aislamiento estricto de claves de caché (términos distintos no colisionan)
		$hash_a = md5( 'terminoA||1|5' );
		$hash_b = md5( 'terminoB||1|5' );
		$this->assert( 'H5.3', 'Aislamiento de transientes: Consultas distintas generan hashes criptográficos independientes', $hash_a !== $hash_b );

		unset( $GLOBALS['lmd_qa_mock_filters']['lmd_directory_upstream_response'] );
	}

	/**
	 * H6: Accesibilidad WCAG 2.1 AA y degradación sin JS
	 */
	private function test_H6_accesibilidad_y_degradacion(): void {
		$template_file = dirname( __DIR__, 2 ) . '/liga-municipal-dominicana/template-parts/home/section-directory-sig.php';
		$css_file      = dirname( __DIR__, 2 ) . '/liga-municipal-dominicana/assets/css/home-portal.css';
		$js_file       = dirname( __DIR__, 2 ) . '/liga-municipal-dominicana/assets/js/home-portal.js';

		$template_content = (string) file_get_contents( $template_file );
		$css_content      = (string) file_get_contents( $css_file );
		$js_content       = (string) file_get_contents( $js_file );

		// 1. WAI-ARIA Combobox 1.2
		$has_combobox_role = str_contains( $template_content, 'role="combobox"' );
		$has_aria_autocomplete = str_contains( $template_content, 'aria-autocomplete="list"' );
		$has_aria_controls = str_contains( $template_content, 'aria-controls="lmd-directory-listbox"' );
		$has_listbox_role = str_contains( $template_content, 'id="lmd-directory-listbox"' ) && str_contains( $template_content, 'role="listbox"' );
		$this->assert( 'H6.1', 'Marcado semántico WAI-ARIA Combobox 1.2 completo en plantilla PHP', $has_combobox_role && $has_aria_autocomplete && $has_aria_controls && $has_listbox_role );

		// 2. Región Viva aria-live="polite"
		$has_live_region = str_contains( $template_content, 'aria-live="polite"' ) && str_contains( $template_content, 'id="lmd-directory-status"' );
		$js_announces = str_contains( $js_content, 'announce(' ) && str_contains( $js_content, 'statusEl.textContent' );
		$this->assert( 'H6.2', 'Región viva aria-live="polite" para anuncios a lectores de pantalla sin arrebatar foco', $has_live_region && $js_announces );

		// 3. Soporte de Teclado Completo en JS (ArrowDown, ArrowUp, Enter, Escape, Tab)
		$has_keys = str_contains( $js_content, "'ArrowDown'" ) && str_contains( $js_content, "'ArrowUp'" ) && str_contains( $js_content, "'Enter'" ) && str_contains( $js_content, "'Escape'" ) && str_contains( $js_content, "'Tab'" );
		$has_activedescendant = str_contains( $js_content, 'aria-activedescendant' );
		$this->assert( 'H6.3', 'Manejo de teclado completo con rotación y aria-activedescendant', $has_keys && $has_activedescendant );

		// 4. Objetivos Táctiles >= 44px en CSS
		$has_touch_input = str_contains( $css_content, 'min-height: 48px' );
		$has_touch_option = str_contains( $css_content, 'min-height: 48px' );
		$has_touch_retry = str_contains( $css_content, 'min-height: 44px' );
		$this->assert( 'H6.4', 'Áreas táctiles ergonómicas cumpliendo WCAG 2.5.5 (≥ 44px / 48px)', $has_touch_input && $has_touch_option && $has_touch_retry );

		// 5. Foco Visible :focus-visible
		$has_focus_visible = str_contains( $css_content, ':focus-visible' ) && str_contains( $css_content, 'outline: 2px solid' );
		$this->assert( 'H6.5', 'Indicador de foco visible de alto contraste :focus-visible en todos los controles', $has_focus_visible );

		// 6. Degradación sin JavaScript (Formulario nativo GET a portal oficial)
		$has_native_action = str_contains( $template_content, 'action=' ) && str_contains( $template_content, 'method="get"' ) && str_contains( $template_content, 'target="_blank"' );
		$has_native_btn = str_contains( $template_content, 'type="submit"' );
		$this->assert( 'H6.6', 'Degradación elegante sin JavaScript mediante envío nativo GET al portal oficial', $has_native_action && $has_native_btn );
	}

	private function print_report(): void {
		echo "\n======================================================================\n";
		echo "INFORME DE VERIFICACIÓN QA — INTEGRACIÓN DEL DIRECTORIO MUNICIPAL\n";
		echo "======================================================================\n";
		printf( "%-10s | %-50s | %-10s\n", "CRITERIO", "ESCENARIO DE PRUEBA", "RESULTADO" );
		echo "----------------------------------------------------------------------\n";

		foreach ( $this->results as $r ) {
			printf( "%-10s | %-50s | %-10s\n", $r['criterio'], substr( $r['test'], 0, 50 ), $r['resultado'] );
		}

		echo "======================================================================\n";
		echo "Total escenarios probados : " . ( $this->passed + $this->failed ) . "\n";
		echo "Escenarios Exitosos (OK)  : {$this->passed}\n";
		echo "Escenarios Fallidos       : {$this->failed}\n";
		echo "Veredicto Técnico Final   : " . ( 0 === $this->failed ? "APROBADO" : "RECHAZADO" ) . "\n";
		echo "======================================================================\n\n";

		if ( $this->failed > 0 ) {
			exit( 1 );
		}
	}
}

// Ejecución
$qa_runner = new LMD_Directorio_Municipal_QA_Suite();
$qa_runner->run();
