<?php
/**
 * docs/qa/test-directory-backend.php
 *
 * Suite de Pruebas Unitarias y de Integración Backend:
 * Directorio Municipal (ADR 001 - Tareas 1.1 a 1.6).
 *
 * Puede ejecutarse standalone vía CLI: php docs/qa/test-directory-backend.php
 *
 * @package LMD_Theme
 * @subpackage QA
 */

declare( strict_types=1 );

// Mocks mínimos de funciones de WordPress en entorno CLI aislado si no está cargado WP.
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
	function apply_filters( string $hook, mixed $value, ...$args ): mixed {
		return $value;
	}
}

if ( ! function_exists( 'is_wp_error' ) ) {
	function is_wp_error( mixed $thing ): bool {
		return false;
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

if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( string $transient ): mixed {
		return false;
	}
}

if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( string $transient, mixed $value, int $expiration = 0 ): bool {
		return true;
	}
}

if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( string $transient ): bool {
		return true;
	}
}

if ( ! function_exists( 'wp_remote_get' ) ) {
	function wp_remote_get( string $url, array $args = array() ): array|object {
		return array( 'response' => array( 'code' => 503 ), 'body' => '' );
	}
}

if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( mixed $response ): int {
		return is_array( $response ) && isset( $response['response']['code'] ) ? (int) $response['response']['code'] : 500;
	}
}

if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( mixed $response ): string {
		return is_array( $response ) && isset( $response['body'] ) ? (string) $response['body'] : '';
	}
}

if ( ! function_exists( 'wp_remote_retrieve_header' ) ) {
	function wp_remote_retrieve_header( mixed $response, string $header ): string {
		return '';
	}
}

if ( ! function_exists( 'wp_json_encode' ) ) {
	function wp_json_encode( mixed $data, int $options = 0, int $depth = 512 ): string|false {
		return json_encode( $data, $options, $depth );
	}
}

if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {}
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
	}
}

// Cargar el módulo backend a verificar.
$base_dir = dirname( __DIR__, 2 );
$api_file = $base_dir . '/liga-municipal-dominicana/inc/directory-api.php';
if ( ! file_exists( $api_file ) ) {
	echo "[ERROR] No se encontró el archivo {$api_file}\n";
	exit( 1 );
}

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', $base_dir );
}

require_once $api_file;

/**
 * Runner de pruebas unitarias Backend para el Directorio Municipal.
 */
class LMD_Directory_Backend_Test_Suite {

	private int $passed = 0;
	private int $failed = 0;
	private array $log = array();

	private function assert( string $id, string $desc, bool $condition, string $details = '' ): void {
		if ( $condition ) {
			$this->passed++;
			$this->log[] = "[PASS] [{$id}] {$desc}";
		} else {
			$this->failed++;
			$this->log[] = "[FAIL] [{$id}] {$desc} - Detalle: {$details}";
		}
	}

	public function run(): void {
		$this->test_gov_url_validation();
		$this->test_entity_normalization();
		$this->test_mock_fixtures_coverage();
		$this->test_mock_upstream_filtering();
		$this->test_theme_integration_registration();

		echo "\n======================================================\n";
		echo "RESULTADOS SUITE BACKEND DIRECTORIO MUNICIPAL\n";
		echo "======================================================\n";
		foreach ( $this->log as $entry ) {
			echo $entry . "\n";
		}
		echo "------------------------------------------------------\n";
		echo "Total: " . ( $this->passed + $this->failed ) . " | Pasaron: {$this->passed} | Fallaron: {$this->failed}\n";
		echo "======================================================\n\n";

		if ( $this->failed > 0 ) {
			exit( 1 );
		}
	}

	private function test_gov_url_validation(): void {
		// URLs gubernamentales legítimas.
		$url1 = lmd_directory_validate_gov_url( 'https://municipalidadentusmanos.gob.do/entidad/cabral' );
		$this->assert( 'SEC-01', 'URL oficial de municipalidadentusmanos.gob.do aceptada', ! empty( $url1 ) && str_contains( $url1, 'municipalidadentusmanos.gob.do' ) );

		$url2 = lmd_directory_validate_gov_url( 'https://sig.lmd.gob.do/mapa' );
		$this->assert( 'SEC-02', 'URL de subdominio institucional .gob.do aceptada', ! empty( $url2 ) && str_contains( $url2, 'sig.lmd.gob.do' ) );

		// Intento de SSRF / Spoofing de dominio gubernamental.
		$url_spoof = lmd_directory_validate_gov_url( 'https://gob.do.attacker.com/payload' );
		$this->assert( 'SEC-03', 'Dominio falso atacante gob.do.attacker.com rechazado', '' === $url_spoof );

		// Dominio no gubernamental genérico.
		$url_ext = lmd_directory_validate_gov_url( 'https://wikipedia.org/wiki/Cabral' );
		$this->assert( 'SEC-04', 'Dominio no gubernamental externo rechazado', '' === $url_ext );

		// Esquemas inseguros o peligrosos (javascript:, data:).
		$url_xss = lmd_directory_validate_gov_url( 'javascript:alert(1)' );
		$this->assert( 'SEC-05', 'Esquema javascript: estrictamente rechazado', '' === $url_xss );

		$url_empty = lmd_directory_validate_gov_url( '' );
		$this->assert( 'SEC-06', 'Cadena vacía produce cadena vacía', '' === $url_empty );
	}

	private function test_entity_normalization(): void {
		// Ayuntamiento con campos estándar.
		$raw_ayun = array(
			'id'        => 'ayun-01',
			'nombre'    => 'Ayuntamiento Municipal de Cabral',
			'tipo'      => 'ayuntamiento',
			'municipio' => 'Cabral',
			'provincia' => 'Barahona',
			'cod_prov'  => '04',
			'link'      => 'https://municipalidadentusmanos.gob.do/entidad/cabral',
		);
		$norm_ayun = lmd_directory_normalize_entity( $raw_ayun );
		$this->assert( 'NORM-01', 'Normalización de tipo ayuntamiento', 'ayuntamiento' === $norm_ayun['tipo'] && 'Ayuntamiento' === $norm_ayun['tipo_label'] );
		$this->assert( 'NORM-02', 'Normalización de ficha verificada has_ficha true', true === $norm_ayun['has_ficha'] && ! empty( $norm_ayun['ficha_url'] ) );
		$this->assert( 'NORM-03', 'Normalización de códigos provinciales', '04' === $norm_ayun['provincia_id'] && 'Barahona' === $norm_ayun['provincia_nombre'] );

		// Junta de Distrito Municipal con campos alternativos (classification, title, cabecera).
		$raw_junta = array(
			'code'           => 'junta-cachon-99',
			'title'          => 'Junta del Distrito Municipal de El Cachón',
			'classification' => 'Junta de Distrito Municipal',
			'cabecera'       => 'Barahona',
			'province_id'    => '04',
			'province_name'  => 'Barahona',
			'ficha_url'      => 'https://municipalidadentusmanos.gob.do/entidad/el-cachon',
		);
		$norm_junta = lmd_directory_normalize_entity( $raw_junta );
		$this->assert( 'NORM-04', 'Detección automática de tipo junta_distrito', 'junta_distrito' === $norm_junta['tipo'] && 'Junta D.M.' === $norm_junta['tipo_label'] );
		$this->assert( 'NORM-05', 'Mapeo de atributos alternativos (title, cabecera, code)', 'junta-cachon-99' === $norm_junta['id'] && 'Barahona' === $norm_junta['municipio'] );

		// Caso sin ficha o enlace no gubernamental -> has_ficha false.
		$raw_sin_ficha = array(
			'id'        => 'ent-03',
			'nombre'    => 'Junta Distrital Sin Ficha',
			'tipo'      => 'junta_distrito',
			'ficha_url' => 'http://inseguro.com/no-es-gob',
		);
		$norm_sin_ficha = lmd_directory_normalize_entity( $raw_sin_ficha );
		$this->assert( 'NORM-06', 'Entidad con URL no válida queda has_ficha = false', false === $norm_sin_ficha['has_ficha'] && '' === $norm_sin_ficha['ficha_url'] );
	}

	private function test_mock_fixtures_coverage(): void {
		$fixtures = lmd_directory_get_mock_fixtures();

		$this->assert( 'MOCK-01', 'Catálogo de provincias contiene exactamente 32 demarcaciones', 32 === count( $fixtures['provincias'] ) );
		$this->assert( 'MOCK-02', 'Distrito Nacional posee código "01"', '01' === $fixtures['provincias'][0]['id'] && 'Distrito Nacional' === $fixtures['provincias'][0]['nombre'] );
		$this->assert( 'MOCK-03', 'Santo Domingo posee código "32"', '32' === $fixtures['provincias'][31]['id'] && 'Santo Domingo' === $fixtures['provincias'][31]['nombre'] );

		// Cobertura de entidades requeridas por ADR 001 y H1-H4.
		$has_ayun     = false;
		$has_junta    = false;
		$has_no_ficha = false;
		$sc_count     = 0;

		foreach ( $fixtures['entidades'] as $ent ) {
			if ( 'ayuntamiento' === $ent['tipo'] ) {
				$has_ayun = true;
			}
			if ( 'junta_distrito' === $ent['tipo'] ) {
				$has_junta = true;
			}
			if ( false === $ent['has_ficha'] ) {
				$has_no_ficha = true;
			}
			if ( '21' === $ent['provincia_id'] ) {
				$sc_count++;
			}
		}

		$this->assert( 'MOCK-04', 'Mock fixtures incluye al menos un Ayuntamiento', $has_ayun );
		$this->assert( 'MOCK-05', 'Mock fixtures incluye al menos una Junta de Distrito', $has_junta );
		$this->assert( 'MOCK-06', 'Mock fixtures incluye caso sin ficha oficial verificada', $has_no_ficha );
		$this->assert( 'MOCK-07', 'Mock fixtures incluye homónimos territoriales en San Cristóbal (cód 21)', $sc_count >= 2 );
	}

	private function test_mock_upstream_filtering(): void {
		// Prueba de filtrado de provincias.
		$res_prov = lmd_directory_mock_upstream_provider( null, 'provincias', array() );
		$this->assert( 'UP-01', 'Proveedor simulado responde provincias con status success', 'success' === $res_prov['status'] && 32 === count( $res_prov['provincias'] ) );

		// Prueba de filtrado por provincia '04' (Barahona).
		$res_barahona = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'provincia' => '04' ) );
		$all_barahona = true;
		foreach ( $res_barahona['entidades'] as $e ) {
			if ( '04' !== $e['provincia_id'] ) {
				$all_barahona = false;
			}
		}
		$this->assert( 'UP-02', 'Filtrado por provincia 04 solo entrega entidades de Barahona', $all_barahona && count( $res_barahona['entidades'] ) > 0 );

		// Búsqueda textual por "Cabral".
		$res_cabral = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'q' => 'Cabral' ) );
		$this->assert( 'UP-03', 'Búsqueda por término textual Cabral devuelve coincidencia precisa', count( $res_cabral['entidades'] ) >= 1 && str_contains( $res_cabral['entidades'][0]['nombre'], 'Cabral' ) );

		// Paginación.
		$res_paged = lmd_directory_mock_upstream_provider( null, 'entidades', array( 'page' => 1, 'per_page' => 2 ) );
		$this->assert( 'UP-04', 'Paginación per_page=2 entrega exactamente 2 items', 2 === count( $res_paged['entidades'] ) );
		$this->assert( 'UP-05', 'Metadatos de paginación calculados correctamente', 2 === $res_paged['pagination']['per_page'] && 1 === $res_paged['pagination']['current_page'] && true === $res_paged['pagination']['has_more'] );
	}

	private function test_theme_integration_registration(): void {
		$base = dirname( __DIR__, 2 ) . '/liga-municipal-dominicana';

		// 1. Registro en functions.php.
		$functions_content = (string) file_get_contents( $base . '/functions.php' );
		$this->assert( 'INT-01', 'inc/directory-api.php cargado en functions.php', str_contains( $functions_content, 'directory-api.php' ) );

		// 2. Inyección en inc/assets.php.
		$assets_content = (string) file_get_contents( $base . '/inc/assets.php' );
		$this->assert( 'INT-02', 'lmdDirectorySettings localizado en assets.php', str_contains( $assets_content, 'lmdDirectorySettings' ) );
		$this->assert( 'INT-03', 'Endpoints REST y nonce inyectados en assets.php', str_contains( $assets_content, 'provinciasEndpoint' ) && str_contains( $assets_content, 'wp_create_nonce' ) );

		// 3. Fallback canónico e integración en inc/home.php.
		$home_content = (string) file_get_contents( $base . '/inc/home.php' );
		$this->assert( 'INT-04', 'lmd_home_provinces() consulta lmd_directory_get_cached_provinces_map', str_contains( $home_content, 'lmd_directory_get_cached_provinces_map' ) );
		$this->assert( 'INT-05', 'lmd_home_provinces() conserva las 32 demarcaciones estáticas de fallback', str_contains( $home_content, "'32' => 'Santo Domingo'" ) );
	}
}

// Ejecutar la suite.
$suite = new LMD_Directory_Backend_Test_Suite();
$suite->run();
