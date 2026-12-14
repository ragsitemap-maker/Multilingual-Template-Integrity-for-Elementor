<?php
/** Verify the ACF correction silently fails open when Elementor is absent. */

define( 'ABSPATH', __DIR__ );
$test_option_reads = array();

class WP_Term {
	public $term_id;
	public $taxonomy;

	public function __construct( $term_id, $taxonomy ) {
		$this->term_id  = $term_id;
		$this->taxonomy = $taxonomy;
	}
}

class Test_Missing_Elementor_Widget {
	public function get_name() {
		return 'template';
	}

	public function get_settings( $key ) {
		return 'template_id' === $key ? 42 : null;
	}
}

function add_action() {}
function add_filter() {}
function plugin_basename( $file ) { return basename( $file ); }
function __( $text, $domain ) { unset( $domain ); return $text; }
function is_admin() { return false; }
function is_category() { return true; }
function is_tag() { return false; }
function is_tax() { return false; }
function get_the_ID() { return 99; }
function get_queried_object() { return new WP_Term( 7, 'category' ); }
function sanitize_key( $key ) { return strtolower( preg_replace( '/[^a-z0-9_\\-]/', '', (string) $key ) ); }
function get_option( $name, $default = false ) {
	global $test_option_reads;
	$test_option_reads[] = $name;
	if ( in_array( $name, array( 'tib_loop_card_reuse', 'tib_loop_carousel_initial_display' ), true ) ) {
		return array( 'enabled' => 1, 'templates' => array( 42 ) );
	}
	return in_array( $name, array( 'peab_enable_archive_acf_term_correction', 'peab_enable_shared_megamenu_widgets' ), true ) ? 1 : $default;
}

set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);

require dirname( __DIR__ ) . '/polylang-elementor-archive-bridge/polylang-elementor-archive-bridge.php';

use Polylang_Elementor_Archive_Bridge\Plugin;

foreach ( array( '\\Template_Integrity_Loop_Reuse\\Module', '\\Template_Integrity_Loop_Carousel\\Module' ) as $retired_class ) {
	if ( class_exists( $retired_class, false ) ) {
		fwrite( STDERR, "FAIL: retired Loop module was loaded from enabled legacy settings\n" );
		exit( 1 );
	}
}

if ( class_exists( '\\Elementor\\Plugin', false ) ) {
	fwrite( STDERR, "FAIL: Elementor class unexpectedly exists\n" );
	exit( 1 );
}

if ( class_exists( '\\Polylang_Elementor_Archive_Bridge\\Shared_Mega_Menu_Widgets', false ) ) {
	fwrite( STDERR, "FAIL: retired Max Mega Menu owner was loaded from a legacy option\n" );
	exit( 1 );
}

Plugin::enter_template_widget_context( new Test_Missing_Elementor_Widget() );
$actual = Plugin::normalize_archive_term_post_id( null, 99 );

if ( null !== $actual ) {
	fwrite( STDERR, "FAIL: missing Elementor class did not preserve preload\n" );
	exit( 1 );
}

class WP_Error {
	private $code;

	public function __construct( $code = '', $message = '' ) {
		unset( $message );
		$this->code = $code;
	}

	public function get_error_code() {
		return $this->code;
	}
}

$language_link = Plugin::resolve_language_switcher_fallback_url( null, 'fr', 'fr_FR' );

if ( null !== $language_link ) {
	fwrite( STDERR, "FAIL: missing Polylang APIs did not preserve language link\n" );
	exit( 1 );
}

$rebuild_result = Plugin::rebuild_archive_integrity();

if ( ! $rebuild_result instanceof WP_Error || 'peab_recovery_unavailable' !== $rebuild_result->get_error_code() ) {
	fwrite( STDERR, "FAIL: missing Polylang database recovery APIs did not return a safe unavailable result\n" );
	exit( 1 );
}

if ( array_intersect( array( 'tib_loop_card_reuse', 'tib_loop_carousel_initial_display' ), $test_option_reads ) ) {
	fwrite( STDERR, "FAIL: an integrity fallback path read retired Loop settings\n" );
	exit( 1 );
}

restore_error_handler();
echo "PASS: missing Elementor and Polylang APIs preserve upstream values and block integrity recovery\n";
