<?php
/**
 * Isolated smoke and behavior checks. Run with: php tests/run.php
 */

define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );

$_SERVER['REQUEST_METHOD'] = 'POST';

$test_state = array(
	'queried_object'        => null,
	'translated_taxonomies' => array( 'category', 'product_cat' ),
	'term_translations'     => array(
		10 => array(
			'en' => 10,
			'zh' => 20,
			'de' => 30,
			'ja' => 40,
		),
		11 => array(
			'en' => 11,
			'zh' => 21,
		),
		1267 => array(
			'en' => 1267,
			'fr' => 3678,
			'it' => 4484,
			'tr' => 3832,
			'vi' => 4054,
		),
	),
	'post_translations'     => array(
		100 => array(
			'en' => 100,
			'fr' => 101,
		),
	),
	'terms'                 => array(),
	'term_links'            => array(),
	'term_link_errors'      => array(),
	'term_link_throws'      => array(),
	'pll_term_throws'       => array(),
	'posts'                 => array(),
	'post_links'            => array(),
	'default_language'      => 'en',
	'is_singular'           => false,
	'translation_calls'     => array(),
	'pll_get_term_calls'    => 0,
	'pll_get_post_calls'    => 0,
	'default_language_calls'=> 0,
	'get_permalink_calls'   => 0,
	'get_term_link_calls'   => 0,
	'languages_list_calls'  => 0,
	'get_term_calls'        => 0,
	'options'               => array(
		'tib_loop_card_reuse' => array( 'enabled' => 1, 'templates' => array( 110933, 110934 ) ),
		'tib_loop_carousel_initial_display' => array( 'enabled' => 1, 'templates' => array( 111025, 112228 ) ),
	),
	'get_option_calls'      => array(),
	'transients'            => array(),
	'filters'               => array(),
	'actions'               => array(),
	'is_admin'              => false,
	'registered_settings'   => array(),
	'settings_sections'     => array(),
	'settings_fields'       => array(),
	'options_pages'         => array(),
	'menu_pages'            => array(),
	'submenu_pages'         => array(),
	'admin_page_title'      => '',
	'settings_errors'       => array(),
	'settings_error_calls'  => array(),
	'settings_group_calls'  => array(),
	'settings_page_calls'   => array(),
	'enqueued_scripts'      => array(),
	'archive_type'          => '',
	'current_post_id'        => 0,
	'add_option_calls'       => array(),
	'fail_add_option'        => false,
	'concurrent_option'      => null,
	'get_queried_calls'      => 0,
	'get_the_id_calls'       => 0,
	'get_current_calls'      => 0,
	'get_main_id_calls'      => 0,
	'current_user_can'       => true,
	'nonce_valid'            => true,
	'public_taxonomies'      => array( 'category', 'post_tag', 'product_cat' ),
	'taxonomy_labels'        => array( 'category' => 'Categories', 'post_tag' => 'Tags', 'product_cat' => 'Product categories' ),
	'term_taxonomy_ids'      => array(
		'category'    => array( 101, 102 ),
		'post_tag'    => array( 301 ),
		'product_cat' => array( 201 ),
	),
	'get_terms_error_taxonomy'       => '',
	'get_terms_invalid_taxonomy'     => '',
	'pll_translated_taxonomy_throws' => '',
	'conditions_regenerate_calls'    => 0,
	'conditions_regenerate_throws'   => false,
	'conditions_query_args'          => array(),
	'recount_calls'                  => array(),
	'redirects'                      => array(),
	'wp_die_calls'                   => array(),
	'nonce_checks'                   => array(),
	'ajax_nonce_checks'              => array(),
	'json_errors'                    => array(),
	'removed_actions'                => array(),
);

class WP_Term {
	public $term_id;
	public $taxonomy;
	public $parent;
	public $count;

	public function __construct( $term_id, $taxonomy, $parent = 0, $count = 0 ) {
		$this->term_id  = $term_id;
		$this->taxonomy = $taxonomy;
		$this->parent   = $parent;
		$this->count    = $count;
	}
}

class WP_Post {
	public $ID;
	public $post_type;
	public $post_status;

	public function __construct( $post_id, $post_type = 'post', $post_status = 'publish' ) {
		$this->ID        = $post_id;
		$this->post_type = $post_type;
		$this->post_status = $post_status;
	}
}

class Test_Widget {
	private $name;
	private $template_id;

	public function __construct( $name, $template_id = 0 ) {
		$this->name        = $name;
		$this->template_id = $template_id;
	}

	public function get_name() {
		return $this->name;
	}

	public function get_settings( $key ) {
		return 'template_id' === $key ? $this->template_id : null;
	}
}

class Test_Throwing_Name_Widget {
	public function get_name() {
		throw new RuntimeException( 'Elementor widget name unavailable' );
	}
}

class Test_Throwing_Settings_Widget {
	public function get_name() {
		return 'template';
	}

	public function get_settings( $key ) {
		unset( $key );
		throw new RuntimeException( 'Elementor widget settings unavailable' );
	}
}

abstract class Test_Elementor_Document {
	private $main_id;

	public function __construct( $main_id ) {
		$this->main_id = $main_id;
	}

	public function get_main_id() {
		global $test_state;

		++$test_state['get_main_id_calls'];
		return $this->main_id;
	}
}

class Test_Loop_Document extends Test_Elementor_Document {
	public static function get_type() { return 'loop-item'; }
}

class Test_Archive_Document extends Test_Elementor_Document {
	public static function get_type() { return 'archive'; }
}

class Test_Atomic_Loop_Context {
	public static $active = false;
	public static $throws = false;

	public static function is_v4_collection_loop_active() {
		if ( self::$throws ) {
			throw new RuntimeException( 'Atomic Loop context unavailable' );
		}
		return self::$active;
	}
}

class Test_Malformed_Type_Document extends Test_Elementor_Document {
	public static function get_type() { return array( 'loop-item' ); }
}

class Test_Throwing_Type_Document extends Test_Elementor_Document {
	public static function get_type() {
		throw new RuntimeException( 'Elementor document type unavailable' );
	}
}

class Test_Throwing_Id_Document extends Test_Elementor_Document {
	public static function get_type() {
		return 'loop-item';
	}

	public function get_main_id() {
		throw new RuntimeException( 'Elementor document ID unavailable' );
	}
}

class Test_Documents_Manager {
	public $current;

	public function get_current() {
		global $test_state;

		++$test_state['get_current_calls'];
		return $this->current;
	}
}

class Test_Throwing_Documents_Manager {
	public function get_current() {
		throw new RuntimeException( 'Elementor documents manager unavailable' );
	}
}

class Test_Elementor_Plugin {
	public static $instance;
	public static $throw_on_instance = false;
	public $documents;

	public function __construct() { $this->documents = new Test_Documents_Manager(); }
	public static function instance() {
		if ( self::$throw_on_instance ) {
			throw new RuntimeException( 'Elementor plugin instance unavailable' );
		}
		return self::$instance;
	}
}

class_alias( 'Test_Elementor_Plugin', 'Elementor\Plugin' );
Test_Elementor_Plugin::$instance = new Test_Elementor_Plugin();

class Test_Conditions_Cache {
	public function regenerate() {
		global $test_state;

		++$test_state['conditions_regenerate_calls'];

		if ( $test_state['conditions_regenerate_throws'] ) {
			throw new RuntimeException( 'Conditions cache unavailable' );
		}

		$query_args = array(
			'post_type' => array( 'elementor_library' ),
			'meta_key'  => '_elementor_conditions',
		);

		$test_state['conditions_query_args'] = apply_filters(
			'elementor/theme/conditions/cache/regenerate/query_args',
			$query_args
		);

		return $this;
	}
}

class_alias(
	'Test_Conditions_Cache',
	'ElementorPro\Modules\ThemeBuilder\Classes\Conditions_Cache'
);

class WP_Error {
	private $code;
	private $message;

	public function __construct( $code = '', $message = '' ) {
		$this->code    = $code;
		$this->message = $message;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}
}

class Test_WordPress_Denial extends RuntimeException {}
class Test_Redirect extends RuntimeException {}
class Test_Ajax_Response extends RuntimeException {}

function add_filter( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
	global $test_state;

	$callback_key = is_array( $callback )
		? implode( '::', array_map( 'strval', $callback ) )
		: (string) $callback;

	$test_state['filters'][ $hook_name ][ $priority ][ $callback_key ] = array(
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);

	return true;
}

function has_filter( $hook_name, $callback = false ) {
	global $test_state;

	if ( empty( $test_state['filters'][ $hook_name ] ) ) {
		return false;
	}

	if ( false === $callback ) {
		return true;
	}

	$callback_key = is_array( $callback )
		? implode( '::', array_map( 'strval', $callback ) )
		: (string) $callback;

	foreach ( $test_state['filters'][ $hook_name ] as $priority => $callbacks ) {
		if ( isset( $callbacks[ $callback_key ] ) ) {
			return $priority;
		}
	}

	return false;
}

function remove_filter( $hook_name, $callback, $priority = 10 ) {
	global $test_state;

	$callback_key = is_array( $callback )
		? implode( '::', array_map( 'strval', $callback ) )
		: (string) $callback;

	if ( ! isset( $test_state['filters'][ $hook_name ][ $priority ][ $callback_key ] ) ) {
		return false;
	}

	unset( $test_state['filters'][ $hook_name ][ $priority ][ $callback_key ] );

	if ( empty( $test_state['filters'][ $hook_name ][ $priority ] ) ) {
		unset( $test_state['filters'][ $hook_name ][ $priority ] );
	}

	if ( empty( $test_state['filters'][ $hook_name ] ) ) {
		unset( $test_state['filters'][ $hook_name ] );
	}

	return true;
}

function apply_filters( $hook_name, $value ) {
	global $test_state;

	if ( empty( $test_state['filters'][ $hook_name ] ) ) {
		return $value;
	}

	ksort( $test_state['filters'][ $hook_name ] );

	foreach ( $test_state['filters'][ $hook_name ] as $callbacks ) {
		foreach ( $callbacks as $registered ) {
			$value = call_user_func( $registered['callback'], $value );
		}
	}

	return $value;
}

function get_option( $option_name, $default = false ) {
	global $test_state;
	$test_state['get_option_calls'][] = $option_name;

	return array_key_exists( $option_name, $test_state['options'] )
		? $test_state['options'][ $option_name ]
		: $default;
}

function add_option( $option_name, $value = '', $deprecated = '', $autoload = null ) {
	global $test_state;

	$test_state['add_option_calls'][] = compact( 'option_name', 'value', 'deprecated', 'autoload' );

	if ( $test_state['fail_add_option'] ) {
		if ( null !== $test_state['concurrent_option'] ) {
			$test_state['options'][ $option_name ] = $test_state['concurrent_option'];
		}
		return false;
	}

	if ( array_key_exists( $option_name, $test_state['options'] ) ) {
		return false;
	}

	$test_state['options'][ $option_name ] = $value;
	return true;
}

function is_admin() {
	global $test_state;

	return $test_state['is_admin'];
}

function is_category() {
	global $test_state;

	return 'category' === $test_state['archive_type'];
}

function is_tag() {
	global $test_state;

	return 'tag' === $test_state['archive_type'];
}

function is_tax() {
	global $test_state;

	return 'tax' === $test_state['archive_type'];
}

function add_action( $hook_name, $callback, $priority = 10, $accepted_args = 1 ) {
	global $test_state;

	$callback_key = is_array( $callback )
		? implode( '::', array_map( 'strval', $callback ) )
		: (string) $callback;

	$test_state['actions'][ $hook_name ][ $priority ][ $callback_key ] = array(
		'callback'      => $callback,
		'priority'      => $priority,
		'accepted_args' => $accepted_args,
	);
}

function get_current_user_id() {
	return 1;
}

function set_transient( $key, $value, $expiration ) {
	global $test_state;
	unset( $expiration );
	$test_state['transients'][ $key ] = $value;
	return true;
}

function get_transient( $key ) {
	global $test_state;
	return $test_state['transients'][ $key ] ?? false;
}

function has_action( $hook_name, $callback = false ) {
	global $test_state;

	if ( empty( $test_state['actions'][ $hook_name ] ) ) {
		return false;
	}

	if ( false === $callback ) {
		return true;
	}

	$callback_key = is_array( $callback )
		? implode( '::', array_map( 'strval', $callback ) )
		: (string) $callback;

	foreach ( $test_state['actions'][ $hook_name ] as $priority => $callbacks ) {
		if ( isset( $callbacks[ $callback_key ] ) ) {
			return $priority;
		}
	}

	return false;
}

function remove_action( $hook_name, $callback, $priority = 10 ) {
	global $test_state;

	$callback_key = is_array( $callback )
		? implode( '::', array_map( 'strval', $callback ) )
		: (string) $callback;

	$test_state['removed_actions'][] = compact( 'hook_name', 'callback_key', 'priority' );

	if ( ! isset( $test_state['actions'][ $hook_name ][ $priority ][ $callback_key ] ) ) {
		return false;
	}

	unset( $test_state['actions'][ $hook_name ][ $priority ][ $callback_key ] );

	if ( empty( $test_state['actions'][ $hook_name ][ $priority ] ) ) {
		unset( $test_state['actions'][ $hook_name ][ $priority ] );
	}

	if ( empty( $test_state['actions'][ $hook_name ] ) ) {
		unset( $test_state['actions'][ $hook_name ] );
	}

	return true;
}

function plugin_basename( $file ) {
	return basename( $file );
}

function esc_html__( $text, $domain ) {
	unset( $domain );

	return $text;
}

function __( $text, $domain ) {
	unset( $domain );

	return $text;
}

function esc_html( $value ) {
	return (string) $value;
}

function esc_attr( $value ) {
	return (string) $value;
}

function esc_url( $value ) {
	return (string) $value;
}

function wp_unslash( $value ) {
	return $value;
}

function checked( $checked, $current = true, $echo = true ) {
	$result = (string) $checked === (string) $current ? ' checked="checked"' : '';
	if ( $echo ) {
		echo $result;
	}
	return $result;
}

function register_setting( $group, $option_name, $args ) {
	global $test_state;

	$test_state['registered_settings'][ $option_name ] = array(
		'group' => $group,
		'args'  => $args,
	);
}

function add_settings_section( $section_id, $title, $callback, $page ) {
	global $test_state;

	$test_state['settings_sections'][ $section_id ] = compact( 'title', 'callback', 'page' );
}

function add_settings_field( $field_id, $title, $callback, $page, $section ) {
	global $test_state;

	$test_state['settings_fields'][ $field_id ] = compact( 'title', 'callback', 'page', 'section' );
}

function add_options_page( $page_title, $menu_title, $capability, $menu_slug, $callback ) {
	global $test_state;

	$test_state['options_pages'][] = compact(
		'page_title',
		'menu_title',
		'capability',
		'menu_slug',
		'callback'
	);
}

function add_menu_page( $page_title, $menu_title, $capability, $menu_slug, $callback = '', $icon_url = '', $position = null ) {
	global $test_state;

	$test_state['menu_pages'][] = compact( 'page_title', 'menu_title', 'capability', 'menu_slug', 'callback', 'icon_url', 'position' );
	return 'toplevel_page_' . $menu_slug;
}

function add_submenu_page( $parent_slug, $page_title, $menu_title, $capability, $menu_slug, $callback = '' ) {
	global $test_state;

	$test_state['submenu_pages'][] = compact( 'parent_slug', 'page_title', 'menu_title', 'capability', 'menu_slug', 'callback' );
	return $parent_slug . '_page_' . $menu_slug;
}

function get_admin_page_title() {
	global $test_state;

	return $test_state['admin_page_title'];
}

function add_settings_error( $setting, $code, $message, $type = 'error' ) {
	global $test_state;

	$test_state['settings_errors'][] = compact( 'setting', 'code', 'message', 'type' );
}

function settings_errors( $setting = '', $sanitize = false, $hide_on_update = false ) {
	global $test_state;

	$test_state['settings_error_calls'][] = compact( 'setting', 'sanitize', 'hide_on_update' );
	foreach ( $test_state['settings_errors'] as $error ) {
		if ( '' === $setting || $setting === $error['setting'] ) {
			echo '<div class="notice notice-' . esc_attr( $error['type'] ) . '"><p>' . esc_html( $error['message'] ) . '</p></div>';
		}
	}
}

function settings_fields( $group ) {
	global $test_state;

	$test_state['settings_group_calls'][] = $group;
	echo '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '" />';
	echo '<input type="hidden" name="_wp_http_referer" value="/wp-admin/options-general.php?page=polylang-elementor-archive-bridge" />';
}

function do_settings_sections( $page ) {
	global $test_state;

	$test_state['settings_page_calls'][] = $page;
	foreach ( $test_state['settings_sections'] as $section_id => $section ) {
		if ( $page !== $section['page'] ) {
			continue;
		}
		echo '<h2>' . esc_html( $section['title'] ) . '</h2>';
		call_user_func( $section['callback'], array( 'id' => $section_id ) );
		foreach ( $test_state['settings_fields'] as $field ) {
			if ( $page === $field['page'] && $section_id === $field['section'] ) {
				call_user_func( $field['callback'] );
			}
		}
	}
}

function render_registered_category( $page ) {
	global $test_state;

	foreach ( $test_state['options_pages'] as $submenu ) {
		if ( $submenu['menu_slug'] !== $page ) {
			continue;
		}
		$test_state['admin_page_title'] = $submenu['page_title'];
		ob_start();
		try {
			call_user_func( $submenu['callback'] );
			return ob_get_contents();
		} finally {
			ob_end_clean();
		}
	}
	throw new RuntimeException( 'Unknown category page: ' . $page );
}

/** Emulate core options.php: update the submitted group's allowlist, null for absent fields. */
function submit_registered_category( $group, $posted ) {
	global $test_state;

	$written = array();
	foreach ( $test_state['registered_settings'] as $option => $registered ) {
		if ( $registered['group'] !== $group ) {
			continue;
		}
		$value = null;
		if ( isset( $posted[ $option ] ) ) {
			$value = $posted[ $option ];
			if ( ! is_array( $value ) ) {
				$value = trim( $value );
			}
			$value = wp_unslash( $value );
		}
		$test_state['options'][ $option ] = call_user_func( $registered['args']['sanitize_callback'], $value );
		$written[] = $option;
	}
	return $written;
}

function plugins_url( $path, $file ) {
	unset( $file );

	return 'https://example.test/plugins/polylang-elementor-archive-bridge/' . ltrim( $path, '/' );
}

function wp_enqueue_script( $handle, $src, $dependencies, $version, $in_footer ) {
	global $test_state;

	$test_state['enqueued_scripts'][ $handle ] = compact(
		'src',
		'dependencies',
		'version',
		'in_footer'
	);
}

function current_user_can( $capability ) {
	global $test_state;

	return 'manage_options' === $capability && $test_state['current_user_can'];
}

function check_admin_referer( $action ) {
	global $test_state;

	$test_state['nonce_checks'][] = $action;

	if ( ! $test_state['nonce_valid'] ) {
		throw new Test_WordPress_Denial( 'Invalid nonce' );
	}

	return 1;
}

function check_ajax_referer( $action, $query_arg = false ) {
	global $test_state;

	$test_state['ajax_nonce_checks'][] = compact( 'action', 'query_arg' );

	if ( ! $test_state['nonce_valid'] ) {
		throw new Test_WordPress_Denial( 'Invalid AJAX nonce' );
	}

	return 1;
}

function wp_send_json_error( $data = null, $status_code = null ) {
	global $test_state;

	$test_state['json_errors'][] = compact( 'data', 'status_code' );
	throw new Test_Ajax_Response( 'JSON error' );
}

function wp_die( $message = '', $title = '', $args = array() ) {
	global $test_state;

	$test_state['wp_die_calls'][] = compact( 'message', 'title', 'args' );
	throw new Test_WordPress_Denial( (string) $message );
}

function admin_url( $path = '' ) {
	return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
}

function add_query_arg( $args, $url ) {
	$separator = false === strpos( $url, '?' ) ? '?' : '&';

	return $url . $separator . http_build_query( $args );
}

function wp_safe_redirect( $url ) {
	global $test_state;

	$test_state['redirects'][] = $url;
	throw new Test_Redirect( $url );
}

function wp_nonce_field( $action ) {
	echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( $action ) . '" />';
}

function submit_button( $text = 'Save Changes', $type = 'primary', $name = 'submit', $wrap = true, $other_attributes = array() ) {
	$attributes = '';
	foreach ( $other_attributes as $attribute => $value ) {
		$attributes .= ' ' . esc_attr( $attribute ) . '="' . esc_attr( $value ) . '"';
	}
	$button = '<button type="submit" class="button ' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '"' . $attributes . '>' . esc_html( $text ) . '</button>';
	echo $wrap ? '<p class="submit">' . $button . '</p>' : $button;
}

function absint( $value ) {
	return abs( (int) $value );
}

function sanitize_key( $key ) {
	return strtolower( preg_replace( '/[^a-z0-9_\\-]/', '', (string) $key ) );
}

function sanitize_text_field( $value ) {
	return trim( (string) $value );
}

function taxonomy_exists( $taxonomy ) {
	return in_array( $taxonomy, array( 'category', 'post_tag', 'product_cat' ), true );
}

function pll_is_translated_taxonomy( $taxonomy ) {
	global $test_state;

	if ( $taxonomy === $test_state['pll_translated_taxonomy_throws'] ) {
		throw new RuntimeException( 'Polylang taxonomy discovery unavailable' );
	}

	return in_array( $taxonomy, $test_state['translated_taxonomies'], true );
}

function get_taxonomies( $args = array(), $output = 'names' ) {
	global $test_state;

	unset( $args );
	if ( 'objects' !== $output ) {
		return $test_state['public_taxonomies'];
	}
	$objects = array();
	foreach ( $test_state['public_taxonomies'] as $taxonomy ) {
		$objects[ $taxonomy ] = (object) array(
			'public' => true,
			'labels' => (object) array( 'name' => $test_state['taxonomy_labels'][ $taxonomy ] ),
		);
	}
	return $objects;
}

function get_terms( $args = array() ) {
	global $test_state;

	$taxonomy = isset( $args['taxonomy'] ) ? $args['taxonomy'] : '';

	if ( $taxonomy === $test_state['get_terms_error_taxonomy'] ) {
		return new WP_Error( 'term_discovery_failed', 'Term discovery failed' );
	}

	if ( $taxonomy === $test_state['get_terms_invalid_taxonomy'] ) {
		return array( 0 );
	}

	return isset( $test_state['term_taxonomy_ids'][ $taxonomy ] )
		? $test_state['term_taxonomy_ids'][ $taxonomy ]
		: array();
}

function wp_update_term_count_now( $term_taxonomy_ids, $taxonomy ) {
	global $test_state;

	$test_state['recount_calls'][] = array(
		'taxonomy'          => $taxonomy,
		'term_taxonomy_ids' => $term_taxonomy_ids,
	);

	return true;
}

function pll_languages_list( $args = array() ) {
	global $test_state;

	unset( $args );
	++$test_state['languages_list_calls'];

	return array( 'en', 'zh', 'de', 'ja' );
}

function pll_get_term_translations( $term_id ) {
	global $test_state;

	if ( ! isset( $test_state['translation_calls'][ $term_id ] ) ) {
		$test_state['translation_calls'][ $term_id ] = 0;
	}

	++$test_state['translation_calls'][ $term_id ];

	foreach ( $test_state['term_translations'] as $translations ) {
		if ( in_array( (int) $term_id, $translations, true ) ) {
			return $translations;
		}
	}

	return array();
}

function pll_get_term( $term_id, $language_slug = '' ) {
	global $test_state;

	++$test_state['pll_get_term_calls'];

	if ( in_array( $language_slug, $test_state['pll_term_throws'], true ) ) {
		throw new RuntimeException( 'Polylang term lookup unavailable' );
	}

	foreach ( $test_state['term_translations'] as $translations ) {
		if ( in_array( (int) $term_id, $translations, true ) ) {
			return isset( $translations[ $language_slug ] )
				? $translations[ $language_slug ]
				: 0;
		}
	}

	return 0;
}

function pll_get_post( $post_id, $language_slug = '' ) {
	global $test_state;

	++$test_state['pll_get_post_calls'];

	foreach ( $test_state['post_translations'] as $translations ) {
		if ( in_array( (int) $post_id, $translations, true ) ) {
			return isset( $translations[ $language_slug ] )
				? $translations[ $language_slug ]
				: 0;
		}
	}

	return 0;
}

function pll_default_language( $value = 'slug' ) {
	global $test_state;

	++$test_state['default_language_calls'];

	return 'slug' === $value ? $test_state['default_language'] : null;
}

function get_term( $term_id, $taxonomy ) {
	global $test_state;

	++$test_state['get_term_calls'];
	$key = $taxonomy . ':' . (int) $term_id;

	return isset( $test_state['terms'][ $key ] )
		? $test_state['terms'][ $key ]
		: new WP_Error();
}

function get_term_link( $term, $taxonomy = '' ) {
	global $test_state;

	++$test_state['get_term_link_calls'];

	if ( ! $term instanceof WP_Term ) {
		return new WP_Error();
	}

	$taxonomy = '' !== $taxonomy ? $taxonomy : $term->taxonomy;
	$key      = $taxonomy . ':' . (int) $term->term_id;

	if ( in_array( $key, $test_state['term_link_throws'], true ) ) {
		throw new RuntimeException( 'Term link unavailable' );
	}

	if ( in_array( $key, $test_state['term_link_errors'], true ) ) {
		return new WP_Error();
	}

	return isset( $test_state['term_links'][ $key ] )
		? $test_state['term_links'][ $key ]
		: '';
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

function get_queried_object() {
	global $test_state;

	++$test_state['get_queried_calls'];
	return $test_state['queried_object'];
}

function is_singular() {
	global $test_state;

	return $test_state['is_singular'];
}

function get_post( $post_id ) {
	global $test_state;

	return isset( $test_state['posts'][ (int) $post_id ] )
		? $test_state['posts'][ (int) $post_id ]
		: null;
}

function is_post_publicly_viewable( $post ) {
	return $post instanceof WP_Post && 'publish' === $post->post_status;
}

function get_permalink( $post ) {
	global $test_state;

	++$test_state['get_permalink_calls'];

	$post_id = $post instanceof WP_Post ? $post->ID : (int) $post;

	return isset( $test_state['post_links'][ $post_id ] )
		? $test_state['post_links'][ $post_id ]
		: '';
}

function get_the_ID() {
	global $test_state;

	++$test_state['get_the_id_calls'];
	return $test_state['current_post_id'];
}

require dirname( __DIR__ ) . '/polylang-elementor-archive-bridge/polylang-elementor-archive-bridge.php';

use Polylang_Elementor_Archive_Bridge\Plugin;

function assert_same( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		fwrite(
			STDERR,
			sprintf(
				"FAIL: %s (expected %s, got %s)\n",
				$label,
				var_export( $expected, true ),
				var_export( $actual, true )
			)
		);
		exit( 1 );
	}

	echo "PASS: {$label}\n";
}

function is_filter_registered( $hook_name ) {
	global $test_state;

	return ! empty( $test_state['filters'][ $hook_name ] );
}

function is_action_registered( $hook_name ) {
	global $test_state;

	return ! empty( $test_state['actions'][ $hook_name ] );
}

function registered_callback_count( $registry, $hook_name ) {
	if ( empty( $registry[ $hook_name ] ) ) {
		return 0;
	}

	$count = 0;

	foreach ( $registry[ $hook_name ] as $callbacks ) {
		$count += count( $callbacks );
	}

	return $count;
}

assert_same( false, class_exists( '\\Template_Integrity_Loop_Reuse\\Module', false ), 'retired Grid module is not loaded even with enabled legacy settings' );
assert_same( false, class_exists( '\\Template_Integrity_Loop_Carousel\\Module', false ), 'retired Carousel module is not loaded even with enabled legacy settings' );

assert_same(
	false,
	Plugin::is_conditions_cache_protection_enabled(),
	'missing cache-protection option defaults to disabled'
);
assert_same(
	false,
	is_filter_registered( 'elementor/theme/conditions/cache/regenerate/query_args' ),
	'cache-protection filter is not registered by default'
);
assert_same(
	false,
	is_action_registered( 'wp_ajax_' . Plugin::WPFC_DATABASE_FIX_ACTION ),
	'WP Fastest Cache manual cleanup guard is absent when the vendor endpoint is absent'
);

add_action( 'wp_ajax_' . Plugin::WPFC_DATABASE_FIX_ACTION, 'wpfc_db_fix_callback', 10 );
add_action( Plugin::WPFC_AUTO_CLEANUP_HOOK, 'execute_auto_cleanup', 10 );
Plugin::install_wpfc_integrity_guard();
assert_same(
	true,
	isset( $test_state['actions'][ 'wp_ajax_' . Plugin::WPFC_DATABASE_FIX_ACTION ][0][ Plugin::class . '::block_unsafe_wpfc_database_cleanup' ] ),
	'WP Fastest Cache manual cleanup guard runs before the vendor callback'
);
assert_same( false, is_action_registered( Plugin::WPFC_AUTO_CLEANUP_HOOK ), 'known destructive WP Fastest Cache scheduled callback is removed' );

$_GET['type'] = 'post_revisions';
Plugin::block_unsafe_wpfc_database_cleanup();
assert_same( array(), $test_state['json_errors'], 'safe WP Fastest Cache cleanup types pass through' );

$_GET['type']  = 'orphaned_term_relationships';
$_GET['nonce'] = 'valid';
try {
	Plugin::block_unsafe_wpfc_database_cleanup();
} catch ( Test_Ajax_Response $exception ) {
	unset( $exception );
}
assert_same( 1, count( $test_state['json_errors'] ), 'known destructive manual cleanup type is blocked' );
assert_same( 409, $test_state['json_errors'][0]['status_code'], 'blocked cleanup returns a conflict response' );
assert_same( 'wpfc', $test_state['ajax_nonce_checks'][0]['action'], 'cleanup guard verifies the vendor action-specific nonce' );
unset( $_GET['type'], $_GET['nonce'] );
assert_same(
	false,
	Plugin::is_nested_loop_conditions_protection_enabled(),
	'missing nested-loop option defaults to disabled'
);
assert_same(
	false,
	is_action_registered( 'elementor/editor/after_enqueue_scripts' ),
	'nested-loop editor hook is not registered by default'
);
assert_same(
	false,
	Plugin::is_language_switcher_fallback_enabled(),
	'missing language-switcher fallback option defaults to disabled'
);
assert_same(
	false,
	is_filter_registered( 'pll_the_language_link' ),
	'language-switcher fallback filter is not registered by default'
);
assert_same(
	true,
	Plugin::is_archive_acf_term_correction_enabled(),
	'missing Archive ACF option is provisioned as enabled'
);
assert_same(
	1,
	$test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ],
	'first bootstrap stores the Archive ACF enabled default'
);
assert_same( 1, count( $test_state['add_option_calls'] ), 'missing Archive ACF option is added only once' );
assert_same( true, $test_state['add_option_calls'][0]['autoload'], 'Archive ACF default is explicitly autoloaded' );
Plugin::is_archive_acf_term_correction_enabled();
assert_same( 1, count( $test_state['add_option_calls'] ), 'existing Archive ACF option does not call add_option again' );

$add_calls_before = count( $test_state['add_option_calls'] );
$test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ] = 'invalid';
assert_same( false, Plugin::is_archive_acf_term_correction_enabled(), 'malformed Archive ACF option remains disabled' );
assert_same( 'invalid', $test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ], 'malformed Archive ACF option is not overwritten' );
assert_same( $add_calls_before, count( $test_state['add_option_calls'] ), 'malformed Archive ACF option is not re-provisioned' );

unset(
	$test_state['actions']['elementor/frontend/widget/before_render'],
	$test_state['actions']['elementor/frontend/widget/after_render'],
	$test_state['filters']['acf/pre_load_post_id']
);
Plugin::boot();
assert_same( false, is_action_registered( 'elementor/frontend/widget/before_render' ), 'disabled Archive ACF feature does not register before_render' );
assert_same( false, is_action_registered( 'elementor/frontend/widget/after_render' ), 'disabled Archive ACF feature does not register after_render' );
assert_same( false, is_filter_registered( 'acf/pre_load_post_id' ), 'disabled Archive ACF feature does not register its ACF filter' );
assert_same( true, is_filter_registered( 'elementor/theme/get_location_templates/condition_sub_id' ), 'disabling Archive ACF leaves the legacy condition mapping active' );

$test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ] = 0;
assert_same( false, Plugin::is_archive_acf_term_correction_enabled(), 'unchecked Archive ACF option is disabled' );
Plugin::boot();
assert_same( false, is_action_registered( 'elementor/frontend/widget/before_render' ), 'unchecked Archive ACF option keeps before_render unregistered' );
assert_same( false, is_action_registered( 'elementor/frontend/widget/after_render' ), 'unchecked Archive ACF option keeps after_render unregistered' );
assert_same( false, is_filter_registered( 'acf/pre_load_post_id' ), 'unchecked Archive ACF option keeps the ACF filter unregistered' );

unset( $test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ] );
$test_state['fail_add_option']   = true;
$test_state['concurrent_option'] = 1;
$add_calls_before                = count( $test_state['add_option_calls'] );
assert_same( true, Plugin::is_archive_acf_term_correction_enabled(), 'add_option race remains enabled for the current request' );
assert_same( $add_calls_before + 1, count( $test_state['add_option_calls'] ), 'add_option race attempts one provision' );
Plugin::is_archive_acf_term_correction_enabled();
assert_same( $add_calls_before + 1, count( $test_state['add_option_calls'] ), 'concurrently stored option prevents another add attempt' );
$test_state['fail_add_option']   = false;
$test_state['concurrent_option'] = null;
Plugin::boot();
assert_same( true, is_filter_registered( 'acf/pre_load_post_id' ), 'enabled Archive ACF feature restores its runtime hooks' );

$test_state['options'][ Plugin::OPTION_CACHE_PROTECTION ] = 'invalid';
assert_same(
	false,
	Plugin::is_conditions_cache_protection_enabled(),
	'malformed cache-protection option remains disabled'
);

$test_state['options'][ Plugin::OPTION_CACHE_PROTECTION ] = '1';
assert_same(
	true,
	Plugin::is_conditions_cache_protection_enabled(),
	'checked cache-protection option is enabled'
);

Plugin::boot();
assert_same(
	true,
	is_filter_registered( 'elementor/theme/conditions/cache/regenerate/query_args' ),
	'enabled cache protection registers the dedicated Elementor filter'
);
Plugin::boot();
assert_same(
	1,
	registered_callback_count(
		$test_state['filters'],
		'elementor/theme/get_location_templates/condition_sub_id'
	),
	'repeated bootstrap does not duplicate the runtime filter'
);
assert_same(
	1,
	registered_callback_count(
		$test_state['filters'],
		'elementor/theme/conditions/cache/regenerate/query_args'
	),
	'repeated bootstrap does not duplicate the cache-protection filter'
);

assert_same(
	1,
	registered_callback_count( $test_state['filters'], 'acf/pre_load_post_id' ),
	'ACF term identity filter is registered once'
);
$acf_filter_callbacks = array_values( $test_state['filters']['acf/pre_load_post_id'][20] );
assert_same(
	20,
	$acf_filter_callbacks[0]['priority'],
	'ACF term identity filter runs after Elementor Pro priority 10'
);
assert_same(
	2,
	$acf_filter_callbacks[0]['accepted_args'],
	'ACF term identity filter receives preload and original object ID'
);
assert_same( 1, registered_callback_count( $test_state['actions'], 'elementor/frontend/widget/before_render' ), 'Template widget context starts once' );
$template_before_callbacks = array_values( $test_state['actions']['elementor/frontend/widget/before_render'][20] );
assert_same( 20, $template_before_callbacks[0]['priority'], 'Template context starts after Template ID translation' );
assert_same( false, is_action_registered( 'elementor/template-library/before_get_source_data' ), 'disproved Template source hook is not registered' );
assert_same( 1, registered_callback_count( $test_state['actions'], 'elementor/frontend/widget/after_render' ), 'Template widget context ends once' );

$cache_query_args = array(
	'post_type' => array( 'elementor_library' ),
	'meta_key'  => '_elementor_conditions',
);
$protected_args   = $cache_query_args;
$protected_args['lang'] = '';
assert_same(
	$protected_args,
	Plugin::include_all_languages_in_conditions_cache( $cache_query_args ),
	'enabled callback adds an empty language argument'
);
assert_same(
	0,
	$test_state['languages_list_calls'],
	'cache protection checks general Polylang API availability without listing languages'
);

$test_state['options'][ Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK ] = 'invalid';
assert_same(
	false,
	Plugin::is_language_switcher_fallback_enabled(),
	'malformed language-switcher fallback option remains disabled'
);
$test_state['options'][ Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK ] = '1';
assert_same(
	true,
	Plugin::is_language_switcher_fallback_enabled(),
	'checked language-switcher fallback option is enabled'
);
Plugin::boot();
assert_same(
	1,
	registered_callback_count( $test_state['filters'], 'pll_the_language_link' ),
	'enabled language-switcher fallback registers one Polylang filter'
);
$language_link_callbacks = array_values( $test_state['filters']['pll_the_language_link'][20] );
assert_same( 3, $language_link_callbacks[0]['accepted_args'], 'language-switcher filter receives URL, slug, and locale' );
assert_same(
	'not-an-array',
	Plugin::include_all_languages_in_conditions_cache( 'not-an-array' ),
	'cache-protection callback safely preserves malformed input'
);
assert_same( 0, Plugin::sanitize_cache_protection_option( 0 ), 'unchecked setting sanitizes to zero' );
assert_same( 0, Plugin::sanitize_cache_protection_option( 'invalid' ), 'malformed setting sanitizes to zero' );
assert_same( 1, Plugin::sanitize_cache_protection_option( '1' ), 'checked setting sanitizes to one' );
assert_same( 0, Plugin::sanitize_nested_loop_protection_option( 0 ), 'unchecked nested-loop setting sanitizes to zero' );
assert_same( 0, Plugin::sanitize_nested_loop_protection_option( 'invalid' ), 'malformed nested-loop setting sanitizes to zero' );
assert_same( 1, Plugin::sanitize_nested_loop_protection_option( '1' ), 'checked nested-loop setting sanitizes to one' );
assert_same( 0, Plugin::sanitize_archive_acf_term_correction_option( 0 ), 'unchecked Archive ACF setting sanitizes to zero' );
assert_same( 0, Plugin::sanitize_archive_acf_term_correction_option( 'invalid' ), 'malformed Archive ACF setting sanitizes to zero' );
assert_same( 1, Plugin::sanitize_archive_acf_term_correction_option( '1' ), 'checked Archive ACF setting sanitizes to one' );
assert_same( 0, Plugin::sanitize_language_switcher_fallback_option( 0 ), 'unchecked language-switcher setting sanitizes to zero' );
assert_same( 0, Plugin::sanitize_language_switcher_fallback_option( 'invalid' ), 'malformed language-switcher setting sanitizes to zero' );
assert_same( 1, Plugin::sanitize_language_switcher_fallback_option( '1' ), 'checked language-switcher setting sanitizes to one' );

$test_state['options'][ Plugin::OPTION_NESTED_LOOP_PROTECTION ] = 'invalid';
assert_same(
	false,
	Plugin::is_nested_loop_conditions_protection_enabled(),
	'malformed nested-loop option remains disabled'
);

$test_state['options'][ Plugin::OPTION_NESTED_LOOP_PROTECTION ] = '1';
Plugin::boot();
assert_same(
	true,
	Plugin::is_nested_loop_conditions_protection_enabled(),
	'checked nested-loop option is enabled'
);
assert_same(
	true,
	is_action_registered( 'elementor/editor/after_enqueue_scripts' ),
	'enabled nested-loop protection registers the Elementor editor hook'
);

Plugin::enqueue_nested_loop_conditions_protection_script();
assert_same(
	array( 'jquery', 'elementor-pro' ),
	$test_state['enqueued_scripts'][ Plugin::NESTED_LOOP_SCRIPT_HANDLE ]['dependencies'],
	'nested-loop guard loads after jQuery and Elementor Pro'
);
assert_same(
	Plugin::VERSION,
	$test_state['enqueued_scripts'][ Plugin::NESTED_LOOP_SCRIPT_HANDLE ]['version'],
	'nested-loop guard uses the plugin version'
);
assert_same(
	true,
	$test_state['enqueued_scripts'][ Plugin::NESTED_LOOP_SCRIPT_HANDLE ]['in_footer'],
	'nested-loop guard loads in the editor footer'
);

$test_state['is_admin'] = true;
Plugin::boot();
assert_same( true, is_action_registered( 'admin_init' ), 'admin bootstrap registers settings initialization' );
assert_same( true, is_action_registered( 'admin_menu' ), 'admin bootstrap registers settings page' );
assert_same(
	true,
	is_action_registered( 'admin_post_' . Plugin::ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY ),
	'admin bootstrap registers the Safe Rebuild handler'
);
assert_same(
	1,
	registered_callback_count( $test_state['actions'], 'admin_init' ),
	'repeated bootstrap does not duplicate the settings hook'
);
assert_same(
	1,
	registered_callback_count(
		$test_state['actions'],
		'admin_post_' . Plugin::ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY
	),
	'repeated bootstrap does not duplicate the Safe Rebuild handler'
);

Plugin::register_settings_page();
assert_same( array(), $test_state['menu_pages'], 'plugin has no top-level menu registration' );
assert_same( 1, count( $test_state['options_pages'] ), 'plugin has exactly one Settings entry' );
$menu_page = $test_state['options_pages'][0];
assert_same( 'Multilingual Template Integrity for Elementor', $menu_page['page_title'], 'Settings page retains the product title' );
assert_same( 'Multilingual Template', $menu_page['menu_title'], 'Settings submenu uses the short admin name' );
assert_same( 'manage_options', $menu_page['capability'], 'Settings page capability remains unchanged' );
assert_same( Plugin::SETTINGS_PAGE, $menu_page['menu_slug'], 'Settings page slug remains the technical identity' );
assert_same( array( Plugin::class, 'render_settings_page' ), $menu_page['callback'], 'Settings page callback remains unchanged' );
assert_same( array(), $test_state['submenu_pages'], 'single screen has no separate submenus' );
$assets_before = $test_state['enqueued_scripts'];
Plugin::enqueue_admin_tabs( 'dashboard' );
Plugin::enqueue_admin_tabs( 'toplevel_page_' . Plugin::SETTINGS_PAGE );
assert_same( $assets_before, $test_state['enqueued_scripts'], 'other admin screens do not load tabs' );
$test_state['current_user_can'] = false;
Plugin::enqueue_admin_tabs( 'settings_page_' . Plugin::SETTINGS_PAGE );
assert_same( $assets_before, $test_state['enqueued_scripts'], 'unauthorized users do not load tabs' );
$test_state['current_user_can'] = true;
Plugin::enqueue_admin_tabs( 'settings_page_' . Plugin::SETTINGS_PAGE );
assert_same( Plugin::VERSION, $test_state['enqueued_scripts']['peab-admin-tabs']['version'], 'tab asset follows product version' );
assert_same( array(), $test_state['enqueued_scripts']['peab-admin-tabs']['dependencies'], 'tabs need no external libraries' );
assert_same( true, $test_state['enqueued_scripts']['peab-admin-tabs']['in_footer'], 'tabs load after page markup' );
$existing_action_links = array( '<a href="https://example.test/activate">Activate</a>' );
assert_same(
	array_merge( array( '<a href="https://example.test/wp-admin/options-general.php?page=' . Plugin::SETTINGS_PAGE . '">Settings</a>' ), $existing_action_links ),
	Plugin::add_settings_action_link( $existing_action_links ),
	'Plugins Settings link opens the Settings page and preserves existing action links'
);

Plugin::register_settings();
$expected_option_owners = array(
	Plugin::OPTION_CACHE_PROTECTION => array( Plugin::SETTINGS_GROUP, Plugin::SETTINGS_PAGE ),
	Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK => array( Plugin::SETTINGS_GROUP, Plugin::SETTINGS_PAGE ),
	Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION => array( Plugin::SETTINGS_GROUP_TEMPLATE, Plugin::SETTINGS_PAGE_TEMPLATE ),
	Plugin::OPTION_NESTED_LOOP_PROTECTION => array( Plugin::SETTINGS_GROUP_TEMPLATE, Plugin::SETTINGS_PAGE_TEMPLATE ),
);
assert_same( 4, count( $test_state['registered_settings'] ), 'only the four retained integrity options are registered' );
foreach ( $expected_option_owners as $option => $owner ) {
	assert_same( $owner[0], $test_state['registered_settings'][ $option ]['group'], 'option saves only with its category group: ' . $option );
	assert_same( $owner[1], $test_state['settings_fields'][ $option ]['page'], 'option control renders only on its category page: ' . $option );
	assert_same( $owner[1], $test_state['settings_sections'][ $test_state['settings_fields'][ $option ]['section'] ]['page'], 'field and section page ownership match: ' . $option );
}
assert_same(
	Plugin::SETTINGS_GROUP,
	$test_state['registered_settings'][ Plugin::OPTION_CACHE_PROTECTION ]['group'],
	'cache-protection option uses the dedicated settings group'
);
assert_same(
	0,
	$test_state['registered_settings'][ Plugin::OPTION_CACHE_PROTECTION ]['args']['default'],
	'registered cache-protection setting defaults to zero'
);
assert_same(
	0,
	$test_state['registered_settings'][ Plugin::OPTION_NESTED_LOOP_PROTECTION ]['args']['default'],
	'registered nested-loop setting defaults to zero'
);
assert_same(
	true,
	isset( $test_state['settings_sections'][ Plugin::SETTINGS_SECTION ] ),
	'cache-protection settings section is registered'
);
assert_same(
	true,
	isset( $test_state['settings_fields'][ Plugin::OPTION_CACHE_PROTECTION ] ),
	'cache-protection checkbox field is registered'
);
assert_same(
	true,
	isset( $test_state['settings_sections'][ Plugin::SETTINGS_SECTION_NESTED_LOOP ] ),
	'nested-loop settings section is registered'
);
assert_same(
	true,
	isset( $test_state['settings_fields'][ Plugin::OPTION_NESTED_LOOP_PROTECTION ] ),
	'nested-loop checkbox field is registered'
);
assert_same(
	1,
	$test_state['registered_settings'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ]['args']['default'],
	'registered Archive ACF setting defaults to one'
);
assert_same(
	true,
	isset( $test_state['settings_sections'][ Plugin::SETTINGS_SECTION_ARCHIVE_ACF ] ),
	'Archive ACF settings section is registered independently'
);
assert_same(
	Plugin::SETTINGS_SECTION_ARCHIVE_ACF,
	$test_state['settings_fields'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ]['section'],
	'Archive ACF checkbox belongs to its independent section'
);
assert_same(
	0,
	$test_state['registered_settings'][ Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK ]['args']['default'],
	'registered language-switcher fallback setting defaults to zero'
);
assert_same(
	true,
	isset( $test_state['settings_sections'][ Plugin::SETTINGS_SECTION_LANGUAGE_SWITCHER ] ),
	'language-switcher fallback settings section is registered independently'
);
assert_same(
	Plugin::SETTINGS_SECTION_LANGUAGE_SWITCHER,
	$test_state['settings_fields'][ Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK ]['section'],
	'language-switcher fallback checkbox belongs to its independent section'
);

ob_start();
Plugin::render_rebuild_tool();
$rebuild_tool = ob_get_clean();
assert_same( true, false !== strpos( $rebuild_tool, 'admin-post.php' ), 'Safe Rebuild uses the dedicated admin-post endpoint' );
assert_same( true, false !== strpos( $rebuild_tool, Plugin::ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY ), 'Safe Rebuild submits the dedicated action' );
assert_same( true, false !== strpos( $rebuild_tool, 'Rebuild Selected Taxonomy Language Links' ), 'integrity recovery renders a selection-scoped action button' );
assert_same( true, false !== strpos( $rebuild_tool, 'value="category" checked="checked"' ), 'category is the only default-checked taxonomy' );
assert_same( true, false !== strpos( $rebuild_tool, 'value="product_cat"' ), 'another public Polylang-translated taxonomy is selectable' );
assert_same( false, false !== strpos( $rebuild_tool, 'value="post_tag"' ), 'a public but untranslated taxonomy is excluded' );
assert_same( 1, substr_count( $rebuild_tool, 'checked="checked"' ), 'taxonomy selection does not silently opt in more than category' );
assert_same( true, false !== strpos( $rebuild_tool, 'saved Display Conditions are not rewritten' ), 'integrity recovery preserves saved Elementor conditions' );

$selected_taxonomies = Plugin::sanitize_recovery_taxonomy_selection( array( 'product_cat', 'category' ) );
assert_same( array( 'category', 'product_cat' ), $selected_taxonomies, 'submitted taxonomy selection is allowlisted and normalized' );
$duplicate_taxonomies = Plugin::sanitize_recovery_taxonomy_selection( array( 'category', 'category' ) );
assert_same( true, is_wp_error( $duplicate_taxonomies ), 'duplicate taxonomy selections are rejected' );
assert_same( 'peab_recovery_invalid_taxonomy_selection', $duplicate_taxonomies->get_error_code(), 'duplicate selection uses the strict input error' );
$nested_taxonomies = Plugin::sanitize_recovery_taxonomy_selection( array( array( 'category' ) ) );
assert_same( true, is_wp_error( $nested_taxonomies ), 'nested taxonomy input is rejected' );
$unknown_taxonomies = Plugin::sanitize_recovery_taxonomy_selection( array( 'private_taxonomy' ) );
assert_same( true, is_wp_error( $unknown_taxonomies ), 'unknown taxonomy input is rejected' );

$_GET[ Plugin::REBUILD_NOTICE_QUERY_ARG ] = 'unknown';
ob_start();
Plugin::render_rebuild_notice();
$rebuild_notice = ob_get_clean();
assert_same( '', $rebuild_notice, 'unknown Safe Rebuild status renders no notice' );
$_GET[ Plugin::REBUILD_NOTICE_QUERY_ARG ] = 'restored';
$test_state['transients']['peab_recovery_result_1'] = array(
	'status' => 'restored', 'term_count' => 4, 'verified_term_count' => 4, 'inserted_count' => 7, 'removed_count' => 1,
	'taxonomy_results' => array( 'category' => array( 'term_count' => 4, 'recoverable_term_count' => 4, 'missing_count' => 7, 'remove_count' => 1, 'unmapped_count' => 0, 'conflict_count' => 0 ) ),
);
ob_start();
Plugin::render_rebuild_notice();
$rebuild_notice = ob_get_clean();
assert_same( true, false !== strpos( $rebuild_notice, 'Verified terms: 4 / 4' ), 'successful recovery shows exact verified coverage' );
assert_same( false, false !== strpos( $rebuild_notice, 'Clear any external page cache' ), 'recovery does not present page-cache clearing as source repair' );

$test_state['settings_errors'] = array(
	array( 'setting' => 'general', 'type' => 'success', 'message' => 'Settings saved.' ),
	array( 'setting' => Plugin::OPTION_CACHE_PROTECTION, 'type' => 'error', 'message' => 'Cache protection validation feedback.' ),
	array( 'setting' => Plugin::OPTION_NESTED_LOOP_PROTECTION, 'type' => 'error', 'message' => 'Template protection validation feedback.' ),
);
$seeded_options = array(
	Plugin::OPTION_CACHE_PROTECTION => 1,
	Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK => 1,
	Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION => 1,
	Plugin::OPTION_NESTED_LOOP_PROTECTION => 1,
	'tib_loop_card_reuse' => array( 'enabled' => 1, 'templates' => array( 110933, 110934 ) ),
	'tib_loop_carousel_initial_display' => array( 'enabled' => 1, 'templates' => array( 111025, 112228 ) ),
);
$test_state['options'] = array_merge( $test_state['options'], $seeded_options );
$options_before_page = $test_state['options'];
$transients_before_page = $test_state['transients'];
$page_html = render_registered_category( Plugin::SETTINGS_PAGE );
assert_same( 1, substr_count( $page_html, '<h1>Multilingual Template Integrity for Elementor</h1>' ), 'one product heading' );
assert_same( 2, substr_count( $page_html, 'action="options.php"' ), 'two independent settings forms' );
assert_same( 1, substr_count( $page_html, 'Settings saved.' ), 'core feedback rendered once' );
assert_same( true, false !== strpos( $page_html, 'Cache protection validation feedback.' ), 'unfiltered cache validation feedback' );
assert_same( true, false !== strpos( $page_html, 'Template protection validation feedback.' ), 'unfiltered template validation feedback' );
$panel_pages = array( 'multilingual-integrity' => Plugin::SETTINGS_PAGE, 'template-protection' => Plugin::SETTINGS_PAGE_TEMPLATE, 'taxonomy-recovery' => null );
foreach ( $panel_pages as $id => $page ) {
	assert_same( 1, preg_match( '/<section id="' . $id . '"[^>]*>(.*?)<\/section>/s', $page_html, $matches ), 'tab has one persistent panel: ' . $id );
	$panel = $matches[1];
	assert_same( true, false !== strpos( $page_html, 'href="#' . $id . '"' ), 'no-JS anchor reaches panel' );
	assert_same( 'taxonomy-recovery' === $id, false !== strpos( $panel, 'Verified terms: 4 / 4' ), 'recovery result appears only in recovery panel' );
	assert_same( 'taxonomy-recovery' === $id, false !== strpos( $panel, 'name="' . Plugin::REBUILD_TAXONOMIES_FIELD . '[]"' ), 'manual recovery only in recovery panel' );
	foreach ( $expected_option_owners as $option => $owner ) {
		$pattern = '/<input\b(?=[^>]*\btype="checkbox")(?=[^>]*\bname="' . preg_quote( $option, '/' ) . '")[^>]*>/s';
		assert_same( $owner[1] === $page ? 1 : 0, preg_match_all( $pattern, $panel ), 'control belongs only to its form: ' . $option );
	}
}
assert_same( false, false !== strpos( $page_html, 'tib_loop_' ), 'retired controls absent' );
assert_same( false, false !== strpos( $page_html, ' hidden' ), 'no-JS panels remain visible' );
assert_same( array( Plugin::SETTINGS_GROUP, Plugin::SETTINGS_GROUP_TEMPLATE ), $test_state['settings_group_calls'], 'only two independent save groups' );
assert_same( array( Plugin::SETTINGS_PAGE, Plugin::SETTINGS_PAGE_TEMPLATE ), $test_state['settings_page_calls'], 'each section rendered once' );
foreach ( $test_state['settings_error_calls'] as $notice_call ) {
	assert_same( array( 'setting' => '', 'sanitize' => false, 'hide_on_update' => false ), $notice_call, 'native feedback unchanged' );
}
assert_same( $options_before_page, $test_state['options'], 'opening page preserves options' );
assert_same( $transients_before_page, $test_state['transients'], 'opening page does not invoke recovery' );
$test_state['current_user_can'] = false;
$page_effects_before_denial = array( $test_state['settings_error_calls'], $test_state['settings_group_calls'], $test_state['settings_page_calls'], $test_state['transients'] );
assert_same( '', render_registered_category( Plugin::SETTINGS_PAGE ), 'unauthorized screen discloses nothing' );
assert_same( $page_effects_before_denial, array( $test_state['settings_error_calls'], $test_state['settings_group_calls'], $test_state['settings_page_calls'], $test_state['transients'] ), 'unauthorized screen has no effects' );
assert_same( $options_before_page, $test_state['options'], 'denied access preserves options' );
$test_state['current_user_can'] = true;
$test_state['settings_errors'] = array();
unset( $_GET[ Plugin::REBUILD_NOTICE_QUERY_ARG ] );

// This mirrors the core allowlist algorithm, including absent fields and injected sibling-page fields.
$save_cases = array(
	array( Plugin::SETTINGS_GROUP, array( Plugin::OPTION_CACHE_PROTECTION => '0', Plugin::OPTION_NESTED_LOOP_PROTECTION => '0' ), array( Plugin::OPTION_CACHE_PROTECTION => 0, Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK => 0 ) ),
	array( Plugin::SETTINGS_GROUP_TEMPLATE, array( Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION => '0', Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK => '0' ), array( Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION => 0, Plugin::OPTION_NESTED_LOOP_PROTECTION => 0 ) ),
);
foreach ( $save_cases as $save_case ) {
	$test_state['options'] = $options_before_page;
	$expected_options = array_replace( $options_before_page, $save_case[2] );
	$posted = array_merge( $save_case[1], array(
		'tib_loop_card_reuse' => array( 'enabled' => '0', 'templates' => '110935' ),
		'tib_loop_carousel_initial_display' => array( 'enabled' => '0', 'templates' => '111026' ),
	) );
	$written = submit_registered_category( $save_case[0], $posted );
	$expected_written = array_keys( $save_case[2] );
	sort( $written );
	sort( $expected_written );
	assert_same( $expected_written, $written, 'core save allowlist contains exactly category-owned options' );
	assert_same( $expected_options, $test_state['options'], 'unchecked and absent owned fields disable only the submitted category; sibling fields are ignored' );
}
$test_state['options'] = $options_before_page;
assert_same( array(), submit_registered_category( 'peab_loop_settings', array(
	'tib_loop_card_reuse' => array( 'enabled' => '0', 'templates' => 'invalid-id' ),
	'tib_loop_carousel_initial_display' => array( 'enabled' => '0', 'templates' => 'invalid-id' ),
) ), 'retired Loop group has no settings allowlist and writes no options' );
assert_same( $options_before_page, $test_state['options'], 'submitting the retired Loop group leaves all saved values untouched' );
$test_state['settings_errors'] = array();

$test_state['conditions_regenerate_calls'] = 0;
$test_state['conditions_query_args']       = array();
$test_state['recount_calls']               = array();
$rebuild_result = Plugin::rebuild_archive_integrity();
assert_same( true, is_wp_error( $rebuild_result ), 'missing database owner blocks source recovery' );
assert_same( 'peab_recovery_unavailable', $rebuild_result->get_error_code(), 'missing database owner uses the safe unavailable result' );
assert_same( 0, $test_state['conditions_regenerate_calls'], 'source recovery never rewrites the healthy Elementor cache' );
assert_same( array(), $test_state['recount_calls'], 'blocked recovery performs no recount write' );

$test_state['current_user_can']             = false;
$test_state['conditions_regenerate_calls']  = 0;
$test_state['recount_calls']                = array();
try {
	Plugin::handle_rebuild_archive_integrity();
} catch ( Test_WordPress_Denial $exception ) {
	unset( $exception );
}
assert_same( 0, $test_state['conditions_regenerate_calls'], 'unauthorized recovery performs no Elementor cache write' );
assert_same( array(), $test_state['recount_calls'], 'unauthorized recovery performs no term recount write' );

$test_state['current_user_can'] = true;
$test_state['nonce_valid']      = true;
$_SERVER['REQUEST_METHOD']      = 'GET';
try {
	Plugin::handle_rebuild_archive_integrity();
} catch ( Test_WordPress_Denial $exception ) {
	unset( $exception );
}
assert_same( 0, $test_state['conditions_regenerate_calls'], 'non-POST recovery performs no Elementor cache write' );
assert_same( array(), $test_state['recount_calls'], 'non-POST recovery performs no term recount write' );

$_SERVER['REQUEST_METHOD'] = 'POST';
$test_state['nonce_valid']      = false;
try {
	Plugin::handle_rebuild_archive_integrity();
} catch ( Test_WordPress_Denial $exception ) {
	unset( $exception );
}
assert_same( 0, $test_state['conditions_regenerate_calls'], 'invalid nonce performs no Elementor cache write' );
assert_same( array(), $test_state['recount_calls'], 'invalid nonce performs no term recount write' );

$test_state['nonce_valid'] = true;
try {
	Plugin::handle_rebuild_archive_integrity();
} catch ( Test_Redirect $exception ) {
	unset( $exception );
}
assert_same(
	'https://example.test/wp-admin/options-general.php?page=' . Plugin::SETTINGS_PAGE . '&' . Plugin::REBUILD_NOTICE_QUERY_ARG . '=blocked#taxonomy-recovery',
	end( $test_state['redirects'] ),
	'blocked recovery handler redirects only to its recovery category with a whitelisted blocked notice'
);

$test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ] = 1;

$test_state['options'][ Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK ] = 1;
ob_start();
Plugin::render_language_switcher_fallback_field();
$language_switcher_field = ob_get_clean();
assert_same( true, false !== strpos( $language_switcher_field, 'type="hidden"' ), 'language-switcher field submits zero when unchecked' );
assert_same( true, false !== strpos( $language_switcher_field, 'checked="checked"' ), 'language-switcher field renders checked when enabled' );
$test_state['options'][ Plugin::OPTION_LANGUAGE_SWITCHER_FALLBACK ] = 0;
ob_start();
Plugin::render_language_switcher_fallback_field();
$language_switcher_field = ob_get_clean();
assert_same( false, false !== strpos( $language_switcher_field, 'checked="checked"' ), 'language-switcher field renders unchecked when disabled' );
ob_start();
Plugin::render_archive_acf_term_correction_field();
$archive_acf_field = ob_get_clean();
assert_same( true, false !== strpos( $archive_acf_field, 'type="hidden"' ), 'Archive ACF field submits zero when unchecked' );
assert_same( true, false !== strpos( $archive_acf_field, 'checked="checked"' ), 'Archive ACF field renders checked by default' );
$test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ] = 0;
ob_start();
Plugin::render_archive_acf_term_correction_field();
$archive_acf_field = ob_get_clean();
assert_same( false, false !== strpos( $archive_acf_field, 'checked="checked"' ), 'Archive ACF field renders unchecked when disabled' );
$test_state['options'][ Plugin::OPTION_ARCHIVE_ACF_TERM_CORRECTION ] = 1;

$test_state['terms']['category:1267'] = new WP_Term( 1267, 'category', 0, 0 );
$test_state['terms']['category:3678'] = new WP_Term( 3678, 'category', 0, 0 );
$test_state['terms']['category:4484'] = new WP_Term( 4484, 'category', 0, 0 );
$test_state['terms']['category:3832'] = new WP_Term( 3832, 'category', 0, 0 );
$test_state['terms']['category:4054'] = new WP_Term( 4054, 'category', 0, 0 );
$test_state['term_links']['category:1267'] = 'https://example.test/company/newsroom/';
$test_state['term_links']['category:3678'] = 'https://example.test/fr/entreprise/espace-presse/';
$test_state['term_links']['category:4484'] = 'https://example.test/it/azienda/newsroom/';
$test_state['term_links']['category:3832'] = 'https://example.test/tr/kurumsal/basin-odasi/';
$test_state['term_links']['category:4054'] = 'https://example.test/vi/cong-ty/phong-tin-tuc/';
$test_state['queried_object'] = $test_state['terms']['category:1267'];

$queried_calls_before = $test_state['get_queried_calls'];
assert_same(
	'https://example.test/fr/existing-translation/',
	Plugin::resolve_language_switcher_fallback_url(
		'https://example.test/fr/existing-translation/',
		'fr',
		'fr_FR'
	),
	'existing Polylang translation URL passes through unchanged'
);
assert_same(
	$queried_calls_before,
	$test_state['get_queried_calls'],
	'existing translation URL does not inspect fallback query context'
);

$newsroom_language_links = array(
	'fr' => 'https://example.test/fr/entreprise/espace-presse/',
	'it' => 'https://example.test/it/azienda/newsroom/',
	'tr' => 'https://example.test/tr/kurumsal/basin-odasi/',
	'vi' => 'https://example.test/vi/cong-ty/phong-tin-tuc/',
);

foreach ( $newsroom_language_links as $language_slug => $expected_url ) {
	assert_same(
		$expected_url,
		Plugin::resolve_language_switcher_fallback_url( null, $language_slug, $language_slug . '_' . strtoupper( $language_slug ) ),
		'empty Newsroom translation uses the linked zero-count ' . $language_slug . ' term'
	);
}

$test_state['term_link_errors'][] = 'category:3678';
assert_same(
	'https://example.test/company/newsroom/',
	Plugin::resolve_language_switcher_fallback_url( null, 'fr', 'fr_FR' ),
	'broken target term link falls back to the default-language term in the same group'
);
$test_state['term_link_errors'] = array();

$test_state['pll_term_throws'][] = 'fr';
assert_same(
	'https://example.test/company/newsroom/',
	Plugin::resolve_language_switcher_fallback_url( null, 'fr', 'fr_FR' ),
	'throwing target term lookup falls back to the default-language term'
);
$test_state['pll_term_throws'] = array();

$test_state['terms']['category:11'] = new WP_Term( 11, 'category', 0, 0 );
$test_state['term_links']['category:11'] = 'https://example.test/current-category/';
$test_state['queried_object']   = $test_state['terms']['category:11'];
$test_state['default_language'] = 'pt';
assert_same(
	'https://example.test/current-category/',
	Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' ),
	'missing target and default terms preserve the current taxonomy permalink'
);
$test_state['default_language'] = 'en';

$queried_calls_before = $test_state['get_queried_calls'];
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, array( 'fr' ), 'fr_FR' ),
	'non-string language slug fails open'
);
assert_same(
	$queried_calls_before,
	$test_state['get_queried_calls'],
	'invalid language slug fails before reading query context'
);
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, 'fr', array( 'fr_FR' ) ),
	'non-string locale fails open'
);
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, 'fr<script>', 'fr_FR' ),
	'language slug with invalid lexical characters fails open'
);
$malformed_upstream = array( 'unexpected' );
assert_same(
	$malformed_upstream,
	Plugin::resolve_language_switcher_fallback_url( $malformed_upstream, 'fr', 'fr_FR' ),
	'malformed non-empty upstream payload preserves its original type and value'
);

$test_state['posts'][100] = new WP_Post( 100, 'post', 'publish' );
$test_state['posts'][101] = new WP_Post( 101, 'post', 'publish' );
$test_state['post_links'][100] = 'https://example.test/news/default-language-article/';
$test_state['post_links'][101] = 'https://example.test/fr/news/article-francais/';
$test_state['queried_object'] = $test_state['posts'][101];
$test_state['is_singular'] = true;
assert_same(
	'https://example.test/news/default-language-article/',
	Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' ),
	'missing singular translation uses the public default-language group member'
);

$test_state['posts'][100] = new WP_Post( 100, 'post', 'draft' );
assert_same(
	'https://example.test/fr/news/article-francais/',
	Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' ),
	'unpublished default-language member preserves the current public article'
);
$test_state['posts'][100] = new WP_Post( 100, 'post', 'publish' );

$test_state['posts'][200] = new WP_Post( 200, 'page', 'publish' );
$test_state['post_links'][200] = 'https://example.test/current-page-without-group/';
$test_state['queried_object'] = $test_state['posts'][200];
assert_same(
	'https://example.test/current-page-without-group/',
	Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' ),
	'missing default group member preserves the current public singular item'
);

$test_state['posts'][200] = new WP_Post( 200, 'page', 'draft' );
$test_state['queried_object'] = $test_state['posts'][200];
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' ),
	'non-public singular item fails open when no public default member exists'
);
$test_state['posts'][200] = new WP_Post( 200, 'page', 'publish' );
$test_state['queried_object'] = $test_state['posts'][101];

$add_option_calls_before = count( $test_state['add_option_calls'] );
$first_fallback = Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' );
$second_fallback = Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' );
assert_same( $first_fallback, $second_fallback, 're-entered fallback resolution is deterministic' );
assert_same( $add_option_calls_before, count( $test_state['add_option_calls'] ), 'fallback resolution performs no option writes' );

$test_state['is_singular'] = false;
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, 'it', 'it_IT' ),
	'non-singular post context remains under Polylang native fallback behavior'
);
$test_state['queried_object'] = new WP_Term( 50, 'post_tag', 0, 0 );
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, 'fr', 'fr_FR' ),
	'taxonomy not managed by Polylang remains under native fallback behavior'
);
$test_state['queried_object'] = new stdClass();
assert_same(
	null,
	Plugin::resolve_language_switcher_fallback_url( null, 'fr', 'fr_FR' ),
	'unsupported queried object remains under Polylang native fallback behavior'
);
assert_same( false, is_filter_registered( 'pll_translation_url' ), 'SEO translation URL filter is not registered' );
assert_same( false, is_filter_registered( 'pll_hide_archive_translation_url' ), 'archive hreflang visibility filter is not registered' );
assert_same( false, is_action_registered( 'template_redirect' ), 'language fallback does not register a redirect action' );

$test_state['get_queried_calls'] = 0;
$test_state['get_the_id_calls']  = 0;
$test_state['get_current_calls'] = 0;
assert_same( 'options', Plugin::normalize_archive_term_post_id( 'options', 'options' ), 'non-candidate ACF identity returns immediately' );
assert_same( 0, $test_state['get_queried_calls'], 'non-candidate path does not inspect the queried object' );
assert_same( 0, $test_state['get_the_id_calls'], 'non-candidate path does not read the current post' );
assert_same( 0, $test_state['get_current_calls'], 'non-candidate path does not inspect Elementor documents' );

$test_state['archive_type']   = 'category';
$test_state['queried_object'] = new WP_Term( 123, 'category' );
$archive_term                 = new WP_Term( 123, 'category' );
assert_same(
	'term_123',
	Plugin::normalize_archive_term_post_id( 123, $archive_term ),
	'integer archive term ID is normalized for ACF'
);
assert_same(
	'term_123',
	Plugin::normalize_archive_term_post_id( '123', $archive_term ),
	'decimal-string archive term ID is normalized for ACF'
);

$test_state['archive_type'] = 'tag';
assert_same(
	'term_123',
	Plugin::normalize_archive_term_post_id( 123, $archive_term ),
	'tag archive uses the same term identity correction'
);
$test_state['archive_type'] = 'tax';
assert_same(
	'term_123',
	Plugin::normalize_archive_term_post_id( 123, $archive_term ),
	'custom taxonomy archive uses the same term identity correction'
);

$test_state['archive_type'] = '';
assert_same(
	123,
	Plugin::normalize_archive_term_post_id( 123, $archive_term ),
	'non-taxonomy archive leaves the preload unchanged'
);

$test_state['archive_type'] = 'category';
assert_same(
	123,
	Plugin::normalize_archive_term_post_id( 123, new WP_Post( 123 ) ),
	'post object remains unchanged'
);
assert_same(
	'options',
	Plugin::normalize_archive_term_post_id( 'options', 'options' ),
	'options object ID remains unchanged'
);
assert_same(
	'user_7',
	Plugin::normalize_archive_term_post_id( 'user_7', 'user_7' ),
	'user object ID remains unchanged'
);
assert_same(
	'comment_9',
	Plugin::normalize_archive_term_post_id( 'comment_9', 'comment_9' ),
	'comment object ID remains unchanged'
);

$test_state['queried_object'] = new WP_Term( 123, 'category' );
assert_same(
	456,
	Plugin::normalize_archive_term_post_id( 456, new WP_Term( 456, 'category' ) ),
	'different taxonomy-loop term remains unchanged'
);
assert_same(
	123,
	Plugin::normalize_archive_term_post_id( 123, new WP_Term( 123, 'post_tag' ) ),
	'different taxonomy remains unchanged'
);
assert_same(
	456,
	Plugin::normalize_archive_term_post_id( 456, $archive_term ),
	'different preload ID remains unchanged'
);

$invalid_bare_ids = array( 123.0, '123.0', -123, '-123', '1.23e2', '', 0, '0', true, false, ' 123', '+123' );
foreach ( $invalid_bare_ids as $invalid_bare_id ) {
	assert_same(
		$invalid_bare_id,
		Plugin::normalize_archive_term_post_id( $invalid_bare_id, $archive_term ),
		'invalid bare term ID shape remains unchanged: ' . var_export( $invalid_bare_id, true )
	);
}

assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, $archive_term ),
	'null preload remains unchanged for an upstream fix'
);
assert_same(
	'term_123',
	Plugin::normalize_archive_term_post_id( 'term_123', $archive_term ),
	'already normalized term ID remains unchanged'
);
$upstream_term = new WP_Term( 123, 'category' );
assert_same(
	$upstream_term,
	Plugin::normalize_archive_term_post_id( $upstream_term, $archive_term ),
	'upstream WP_Term result remains the same object'
);
assert_same(
	'custom_object_123',
	Plugin::normalize_archive_term_post_id( 'custom_object_123', $archive_term ),
	'other valid object ID remains unchanged'
);

$test_state['queried_object'] = null;
assert_same(
	123,
	Plugin::normalize_archive_term_post_id( 123, $archive_term ),
	'missing queried object fails open'
);
$test_state['queried_object'] = new WP_Post( 123 );
assert_same(
	123,
	Plugin::normalize_archive_term_post_id( 123, $archive_term ),
	'non-term queried object fails open'
);

$test_state['archive_type']    = 'category';
$test_state['queried_object']  = new WP_Term( 1330, 'category' );
$test_state['current_post_id'] = 77370;
$template_widget               = new Test_Widget( 'template', 109458 );
Test_Elementor_Plugin::$instance->documents->current = new Test_Loop_Document( 109458 );
Plugin::enter_template_widget_context( $template_widget );
$test_state['get_queried_calls'] = 0;
$test_state['get_the_id_calls']  = 0;
$test_state['get_current_calls'] = 0;
$test_state['get_main_id_calls'] = 0;
assert_same(
	'term_1330',
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'directly embedded Loop Item Template uses the Archive term'
);
assert_same( 1, $test_state['get_queried_calls'], 'embedded candidate reads the queried term once' );
assert_same( 1, $test_state['get_the_id_calls'], 'embedded candidate reads the current post once' );
assert_same( 1, $test_state['get_current_calls'], 'embedded candidate reads the Elementor document once' );
assert_same( 1, $test_state['get_main_id_calls'], 'embedded candidate reads the document main ID once' );
assert_same( false, class_exists( '\ElementorPro\Modules\CollectionLoop\Utils\Loop_Iteration_Context', false ), 'legacy Pro without Atomic context keeps the embedded correction' );
class_alias( 'Test_Atomic_Loop_Context', '\ElementorPro\Modules\CollectionLoop\Utils\Loop_Iteration_Context' );
Test_Atomic_Loop_Context::$active = true;
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'real Atomic iteration inside the same document keeps the post identity' );
assert_same( 'term_upstream', Plugin::normalize_archive_term_post_id( 'term_upstream', 77370 ), 'Atomic iteration preserves an upstream value' );
assert_same( 'term_1330', Plugin::normalize_archive_term_post_id( 1330, new WP_Term( 1330, 'category' ) ), 'Atomic context does not change the independent WP_Term preview correction' );
foreach ( array( null, 1, 'false' ) as $invalid_loop_context ) {
	Test_Atomic_Loop_Context::$active = $invalid_loop_context;
	assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'untrusted Atomic context result fails open' );
}
Test_Atomic_Loop_Context::$throws = true;
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing Atomic context fails open' );
Test_Atomic_Loop_Context::$throws = false;
Test_Atomic_Loop_Context::$active = false;
assert_same( 'term_1330', Plugin::normalize_archive_term_post_id( null, 77370 ), 'leaving Atomic iteration restores the bare embedded correction' );
$ordinary_nested_widget = new Test_Widget( 'heading', 0 );
Plugin::leave_template_widget_context( $ordinary_nested_widget );
assert_same(
	'term_1330',
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'an ordinary nested widget after_render does not pop the Template context'
);
assert_same(
	'term_1330',
	Plugin::normalize_archive_term_post_id( null, '77370' ),
	'decimal-string current post ID uses the Archive term in the same exact context'
);
assert_same(
	'term_upstream',
	Plugin::normalize_archive_term_post_id( 'term_upstream', 77370 ),
	'correct upstream output passes through inside embedded Loop Item Template'
);
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77371 ),
	'post ID different from get_the_ID remains unchanged'
);

Test_Elementor_Plugin::$instance->documents->current = new Test_Loop_Document( 109945 );
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'real nested Post Loop document ID remains unchanged'
);
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, new WP_Term( 2184, 'product_cat' ) ),
	'real nested Taxonomy Loop term remains unchanged'
);

Test_Elementor_Plugin::$instance->documents->current = new Test_Archive_Document( 109458 );
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'non-Loop Elementor document remains unchanged'
);

$stable_elementor = Test_Elementor_Plugin::$instance;
$stable_documents = $stable_elementor->documents;
set_error_handler(
	function ( $severity, $message, $file, $line ) {
		throw new ErrorException( $message, 0, $severity, $file, $line );
	}
);
Test_Elementor_Plugin::$instance = null;
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'non-object Elementor instance fails open without warnings' );
Test_Elementor_Plugin::$instance = (object) array( 'documents' => array() );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'malformed Elementor documents property fails open without warnings' );
Test_Elementor_Plugin::$instance = (object) array( 'documents' => new stdClass() );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'documents manager without get_current fails open without warnings' );
Test_Elementor_Plugin::$instance = $stable_elementor;
$stable_elementor->documents->current = new stdClass();
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'document without identity methods fails open without warnings' );
$stable_elementor->documents->current = new Test_Malformed_Type_Document( 109458 );
$main_id_calls_before = $test_state['get_main_id_calls'];
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'malformed document type fails open without warnings' );
assert_same( $main_id_calls_before, $test_state['get_main_id_calls'], 'malformed document type returns before reading its main ID' );
$stable_elementor->documents->current = new Test_Loop_Document( array( 109458 ) );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'malformed document ID fails open without warnings' );
$resource_document_id = fopen( 'php://memory', 'r' );
$stable_elementor->documents->current = new Test_Loop_Document( $resource_document_id );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'resource document ID fails open without warnings' );
fclose( $resource_document_id );
$stable_elementor->documents->current = new Test_Throwing_Type_Document( 109458 );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing document type API fails open without warnings' );
$stable_elementor->documents->current = new Test_Throwing_Id_Document( 109458 );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing document ID API fails open without warnings' );
$stable_elementor->documents = new Test_Throwing_Documents_Manager();
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing documents manager fails open without warnings' );
$stable_elementor->documents = $stable_documents;
Test_Elementor_Plugin::$throw_on_instance = true;
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing Elementor instance API fails open without warnings' );
Test_Elementor_Plugin::$throw_on_instance = false;
restore_error_handler();

Test_Elementor_Plugin::$instance->documents->current = new Test_Loop_Document( 109458 );
$test_state['queried_object'] = new WP_Term( 1331, 'category' );
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'queried term different from captured Archive term remains unchanged'
);
$test_state['queried_object'] = new WP_Term( 1330, 'post_tag' );
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'queried taxonomy different from captured Archive taxonomy remains unchanged'
);
$test_state['queried_object'] = new WP_Term( 1330, 'category' );

$nested_template_widget = new Test_Widget( 'template', 110399 );
Plugin::enter_template_widget_context( $nested_template_widget );
Test_Elementor_Plugin::$instance->documents->current = new Test_Loop_Document( 110399 );
assert_same(
	'term_1330',
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'nested directly embedded Loop Item Template uses its own exact Template ID'
);
Plugin::leave_template_widget_context( $nested_template_widget );
Test_Elementor_Plugin::$instance->documents->current = new Test_Loop_Document( 109458 );
assert_same(
	'term_1330',
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'leaving nested Template restores outer exact Template context'
);
Plugin::leave_template_widget_context( $template_widget );
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'Archive term context does not leak after Template rendering'
);

Plugin::enter_template_widget_context( new Test_Widget( 'template', array( 109458 ) ) );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'array Template ID cannot create a context' );
Plugin::enter_template_widget_context( new Test_Widget( 'template', new stdClass() ) );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'object Template ID cannot create a context' );
$resource_template_id = fopen( 'php://memory', 'r' );
Plugin::enter_template_widget_context( new Test_Widget( 'template', $resource_template_id ) );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'resource Template ID cannot create a context' );
fclose( $resource_template_id );
Plugin::enter_template_widget_context( new Test_Throwing_Name_Widget() );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing widget name API fails open' );
Plugin::enter_template_widget_context( new Test_Throwing_Settings_Widget() );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing widget settings API fails open' );

Plugin::enter_template_widget_context( $template_widget );
Plugin::leave_template_widget_context( new Test_Throwing_Name_Widget() );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'throwing after_render widget clears captured context' );
Plugin::enter_template_widget_context( $template_widget );
Plugin::leave_template_widget_context( new Test_Widget( 'template', 109458 ) );
assert_same( null, Plugin::normalize_archive_term_post_id( null, 77370 ), 'mismatched Template widget identity clears captured context' );

$ordinary_widget = new Test_Widget( 'heading', 109458 );
Plugin::enter_template_widget_context( $ordinary_widget );
assert_same(
	null,
	Plugin::normalize_archive_term_post_id( null, 77370 ),
	'non-Template widget cannot create an Archive context'
);
Plugin::leave_template_widget_context( $ordinary_widget );

$test_state['archive_type']   = '';
$test_state['queried_object'] = null;

$category_condition = array(
	'type'     => 'include',
	'name'     => 'archive',
	'sub_name' => 'category',
	'sub_id'   => '10',
);

$test_state['queried_object'] = new WP_Term( 20, 'category' );
assert_same( 20, Plugin::map_condition_term_id( '10', $category_condition ), 'translated category maps to current ID' );

$exclude_category_condition         = $category_condition;
$exclude_category_condition['type'] = 'exclude';
assert_same( 20, Plugin::map_condition_term_id( '10', $exclude_category_condition ), 'exclude condition maps through the same native checker' );

$test_state['queried_object'] = new WP_Term( 10, 'category' );
assert_same( 10, Plugin::map_condition_term_id( '10', $category_condition ), 'source category remains matched' );

$test_state['queried_object'] = new WP_Term( 99, 'category' );
assert_same( '10', Plugin::map_condition_term_id( '10', $category_condition ), 'unrelated category does not match' );

$test_state['queried_object'] = new WP_Term( 20, 'product_cat' );
assert_same( '10', Plugin::map_condition_term_id( '10', $category_condition ), 'different taxonomy does not match' );

$test_state['queried_object'] = null;
assert_same( '10', Plugin::map_condition_term_id( '10', $category_condition ), 'non-term request is unchanged' );

$post_condition = array(
	'type'     => 'include',
	'name'     => 'singular',
	'sub_name' => 'post',
	'sub_id'   => '10',
);

$test_state['queried_object'] = new WP_Term( 20, 'category' );
assert_same( '10', Plugin::map_condition_term_id( '10', $post_condition ), 'non-taxonomy condition is unchanged' );

$tag_condition = array(
	'type'     => 'exclude',
	'name'     => 'archive',
	'sub_name' => 'post_tag',
	'sub_id'   => '10',
);

$test_state['queried_object'] = new WP_Term( 20, 'post_tag' );
assert_same( '10', Plugin::map_condition_term_id( '10', $tag_condition ), 'taxonomy excluded from Polylang is unchanged' );

$test_state['terms']['category:20'] = new WP_Term( 20, 'category', 0 );
$test_state['terms']['category:21'] = new WP_Term( 21, 'category', 20 );
$test_state['terms']['category:22'] = new WP_Term( 22, 'category', 21 );

$direct_child_condition = array(
	'type'     => 'include',
	'name'     => 'post_archive',
	'sub_name' => 'child_of_category',
	'sub_id'   => '10',
);

$test_state['queried_object'] = new WP_Term( 21, 'category', 20 );
assert_same( 20, Plugin::map_condition_term_id( '10', $direct_child_condition ), 'direct child maps translated parent ID' );

$test_state['queried_object'] = new WP_Term( 22, 'category', 21 );
assert_same( '10', Plugin::map_condition_term_id( '10', $direct_child_condition ), 'grandchild does not pass direct-child mapping' );

$any_child_condition = array(
	'type'     => 'include',
	'name'     => 'post_archive',
	'sub_name' => 'any_child_of_category',
	'sub_id'   => '10',
);

$test_state['queried_object'] = new WP_Term( 22, 'category', 21 );
assert_same( 20, Plugin::map_condition_term_id( '10', $any_child_condition ), 'any-child maps matching translated ancestor ID' );

$translation_calls_before = $test_state['translation_calls'];
$get_term_calls_before     = $test_state['get_term_calls'];
assert_same( 20, Plugin::map_condition_term_id( '10', $any_child_condition ), 'cached any-child mapping remains stable' );
assert_same( $translation_calls_before, $test_state['translation_calls'], 'translation groups are request-cached' );
assert_same( $get_term_calls_before, $test_state['get_term_calls'], 'ancestor candidate set is request-cached' );

$exclude_any_child_condition         = $any_child_condition;
$exclude_any_child_condition['type'] = 'exclude';
assert_same( 20, Plugin::map_condition_term_id( '10', $exclude_any_child_condition ), 'exclude any-child uses the same native operand mapping' );

$test_state['queried_object'] = new WP_Term( 20, 'category', 0 );
assert_same( '10', Plugin::map_condition_term_id( '10', $any_child_condition ), 'root term has no ancestors for any-child' );

$test_state['terms']['category:32'] = new WP_Term( 32, 'category', 33 );
$test_state['terms']['category:33'] = new WP_Term( 33, 'category', 32 );
$test_state['queried_object']       = new WP_Term( 31, 'category', 32 );
$cycle_calls_before                 = $test_state['get_term_calls'];
assert_same( '10', Plugin::map_condition_term_id( '10', $any_child_condition ), 'hierarchy cycle safely falls back' );
assert_same( 2, $test_state['get_term_calls'] - $cycle_calls_before, 'hierarchy cycle traversal terminates' );

foreach ( array( 'tib_loop_card_reuse', 'tib_loop_carousel_initial_display' ) as $retired_option ) {
	assert_same( false, in_array( $retired_option, $test_state['get_option_calls'], true ), 'retired Loop option is never read: ' . $retired_option );
	assert_same( $seeded_options[ $retired_option ], $test_state['options'][ $retired_option ], 'retired Loop setting remains untouched: ' . $retired_option );
	assert_same( false, isset( $test_state['registered_settings'][ $retired_option ] ), 'retired Loop option has no sanitizer or registration: ' . $retired_option );
}

echo "All behavior checks passed.\n";
