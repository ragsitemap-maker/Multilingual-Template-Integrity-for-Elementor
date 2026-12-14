<?php
/**
 * Plugin Name: Multilingual Template Integrity for Elementor
 * Description: Protects multilingual Elementor template integrity, Polylang language links and template editing.
 * Version: 1.17.4
 * Author: ragsitemap-maker
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Text Domain: polylang-elementor-archive-bridge
 */

namespace Polylang_Elementor_Archive_Bridge;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-integrity-recovery.php';

/**
 * Resolve an Elementor taxonomy condition against the current Polylang term.
 *
 * Elementor stores a Theme Builder condition as a path such as:
 * include/archive/category/123
 *
 * Immediately before checking the last segment, Elementor exposes the
 * `elementor/theme/get_location_templates/condition_sub_id` filter. Returning
 * the matching current term, parent, or ancestor ID makes Elementor perform
 * its normal condition check without changing the saved template or metadata.
 */
final class Plugin {

	const VERSION           = '1.17.4';
	const MODE_EXACT        = 'exact';
	const MODE_DIRECT_CHILD = 'direct_child';
	const MODE_ANY_CHILD    = 'any_child';

	const OPTION_CACHE_PROTECTION             = 'peab_protect_conditions_cache';
	const OPTION_NESTED_LOOP_PROTECTION       = 'peab_protect_nested_loop_conditions';
	const OPTION_ARCHIVE_ACF_TERM_CORRECTION  = 'peab_enable_archive_acf_term_correction';
	const OPTION_LANGUAGE_SWITCHER_FALLBACK   = 'peab_enable_language_switcher_fallback';
	const SETTINGS_GROUP                      = 'peab_settings';
	const SETTINGS_PAGE                       = 'polylang-elementor-archive-bridge';
	const SETTINGS_GROUP_TEMPLATE             = 'peab_template_settings';
	const SETTINGS_PAGE_TEMPLATE              = 'polylang-elementor-archive-bridge-templates';
	const SETTINGS_SECTION                    = 'peab_conditions_cache';
	const SETTINGS_SECTION_NESTED_LOOP        = 'peab_nested_loop_conditions';
	const SETTINGS_SECTION_ARCHIVE_ACF        = 'peab_archive_acf_term_correction';
	const SETTINGS_SECTION_LANGUAGE_SWITCHER  = 'peab_language_switcher_fallback';
	const ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY = 'peab_rebuild_archive_integrity';
	const REBUILD_NONCE_ACTION                  = 'peab_rebuild_archive_integrity';
	const REBUILD_NOTICE_QUERY_ARG              = 'peab_rebuild_status';
	const REBUILD_TAXONOMIES_FIELD               = 'peab_recovery_taxonomies';
	const WPFC_DATABASE_FIX_ACTION               = 'wpfc_db_fix';
	const WPFC_AUTO_CLEANUP_HOOK                 = 'wpfc_db_auto_cleanup';
	const NESTED_LOOP_SCRIPT_HANDLE             = 'peab-nested-loop-conditions-save-protection';

	/**
	 * Candidate term sets cached for the duration of the request.
	 *
	 * @var array<string, int[]>
	 */
	private static $candidate_sets = array();

	/**
	 * Candidate translation groups cached for the duration of the request.
	 *
	 * @var array<string, int[]>
	 */
	private static $translation_groups = array();

	/**
	 * Archive term contexts owned by currently rendering Template widgets.
	 *
	 * @var array<int, array{widget_hash: string, template_id: int, term_id: int, taxonomy: string}>
	 */
	private static $template_archive_contexts = array();

	/**
	 * Register runtime mapping, optional cache protection, and admin settings.
	 *
	 * Priority 20 allows another integration to normalize the ID first while
	 * this plugin still verifies membership in the queried term's group.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'plugins_loaded', array( __CLASS__, 'install_wpfc_integrity_guard' ), PHP_INT_MAX );

		if ( self::is_archive_acf_term_correction_enabled() ) {
			add_action(
				'elementor/frontend/widget/before_render',
				array( __CLASS__, 'enter_template_widget_context' ),
				20,
				1
			);

			add_action(
				'elementor/frontend/widget/after_render',
				array( __CLASS__, 'leave_template_widget_context' ),
				100,
				1
			);

			add_filter(
				'acf/pre_load_post_id',
				array( __CLASS__, 'normalize_archive_term_post_id' ),
				20,
				2
			);
		}

		add_filter(
			'elementor/theme/get_location_templates/condition_sub_id',
			array( __CLASS__, 'map_condition_term_id' ),
			20,
			2
		);

		if ( self::is_language_switcher_fallback_enabled() ) {
			add_filter(
				'pll_the_language_link',
				array( __CLASS__, 'resolve_language_switcher_fallback_url' ),
				20,
				3
			);
		}

		if ( self::is_conditions_cache_protection_enabled() ) {
			add_filter(
				'elementor/theme/conditions/cache/regenerate/query_args',
				array( __CLASS__, 'include_all_languages_in_conditions_cache' )
			);
		}

		if ( self::is_nested_loop_conditions_protection_enabled() ) {
			add_action(
				'elementor/editor/after_enqueue_scripts',
				array( __CLASS__, 'enqueue_nested_loop_conditions_protection_script' ),
				100
			);
		}

		if ( is_admin() ) {
			add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
			add_action( 'admin_menu', array( __CLASS__, 'register_settings_page' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_tabs' ) );
			add_action(
				'admin_post_' . self::ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY,
				array( __CLASS__, 'handle_rebuild_archive_integrity' )
			);
			add_filter(
				'plugin_action_links_' . plugin_basename( __FILE__ ),
				array( __CLASS__, 'add_settings_action_link' )
			);
		}
	}

	/**
	 * Capture a taxonomy Archive context for an Elementor Template widget.
	 *
	 * Priority 20 runs after Connect Polylang Elementor translates template_id.
	 * Only a real taxonomy Archive term creates a context frame.
	 *
	 * @param mixed $widget Elementor widget instance.
	 * @return void
	 */
	public static function enter_template_widget_context( $widget ) {
		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) {
			return;
		}

		try {
			if ( 'template' !== $widget->get_name() ) {
				return;
			}
		} catch ( \Throwable $throwable ) {
			return;
		}

		if (
			! method_exists( $widget, 'get_settings' )
			|| ( ! is_category() && ! is_tag() && ! is_tax() )
		) {
			return;
		}

		$queried_term = get_queried_object();

		try {
			$template_id = $widget->get_settings( 'template_id' );
		} catch ( \Throwable $throwable ) {
			return;
		}

		if (
			! $queried_term instanceof \WP_Term
			|| 0 >= (int) $queried_term->term_id
			|| '' === (string) $queried_term->taxonomy
			|| ! self::is_bare_positive_integer( $template_id )
		) {
			return;
		}

		$template_id = (int) $template_id;

		self::$template_archive_contexts[] = array(
			'widget_hash' => spl_object_hash( $widget ),
			'template_id' => $template_id,
			'term_id'     => (int) $queried_term->term_id,
			'taxonomy'    => (string) $queried_term->taxonomy,
		);
	}

	/**
	 * End the Archive context owned by an Elementor Template widget.
	 *
	 * @param mixed $widget Elementor widget instance.
	 * @return void
	 */
	public static function leave_template_widget_context( $widget ) {
		if ( empty( self::$template_archive_contexts ) ) {
			return;
		}

		if ( ! is_object( $widget ) || ! method_exists( $widget, 'get_name' ) ) {
			self::$template_archive_contexts = array();
			return;
		}

		try {
			if ( 'template' !== $widget->get_name() ) {
				return;
			}
		} catch ( \Throwable $throwable ) {
			self::$template_archive_contexts = array();
			return;
		}

		$context = array_pop( self::$template_archive_contexts );

		if ( $context['widget_hash'] !== spl_object_hash( $widget ) ) {
			self::$template_archive_contexts = array();
		}
	}

	/**
	 * Correct ACF identity for a Loop Item embedded as a Template widget.
	 *
	 * Runtime evidence showed Elementor's ACF provider treats any current
	 * loop-item document as an active Post Loop and passes get_the_ID(). When a
	 * Template widget directly embeds that same Loop Item document outside a
	 * real iteration, use the captured Archive term. Classic nested Loops have
	 * a different document ID; Atomic Loops expose their iteration context.
	 * Both pass through unchanged during real iterations.
	 *
	 * The original strict WP_Term-to-bare-ID preview correction is retained as
	 * a separate exact branch.
	 *
	 * @param mixed $preload A value returned by an earlier pre-load filter.
	 * @param mixed $post_id The original object ID passed to ACF.
	 * @return mixed
	 */
	public static function normalize_archive_term_post_id( $preload, $post_id ) {
		$has_template_context = ! empty( self::$template_archive_contexts );
		$is_embedded_candidate = $has_template_context
			&& null === $preload
			&& self::is_bare_positive_integer( $post_id );
		$is_preview_candidate = $post_id instanceof \WP_Term
			&& self::is_bare_positive_integer( $preload );

		if ( ! $is_embedded_candidate && ! $is_preview_candidate ) {
			return $preload;
		}

		if ( ! is_category() && ! is_tag() && ! is_tax() ) {
			return $preload;
		}

		$queried_term = get_queried_object();

		if ( ! $queried_term instanceof \WP_Term ) {
			return $preload;
		}

		if ( $is_embedded_candidate ) {
			$current_post_id = get_the_ID();

			if (
				self::is_bare_positive_integer( $current_post_id )
				&& (int) $post_id === (int) $current_post_id
			) {
				$context  = end( self::$template_archive_contexts );
				$document = self::get_current_elementor_document_identity();

				if (
					(int) $queried_term->term_id === $context['term_id']
					&& (string) $queried_term->taxonomy === $context['taxonomy']
					&& 'loop-item' === $document['type']
					&& $context['template_id'] === $document['id']
				) {
					try {
						$loop_context = '\ElementorPro\Modules\CollectionLoop\Utils\Loop_Iteration_Context';

						if (
							class_exists( $loop_context )
							&& (
								! is_callable( array( $loop_context, 'is_v4_collection_loop_active' ) )
								|| false !== $loop_context::is_v4_collection_loop_active()
							)
						) {
							return $preload;
						}
					} catch ( \Throwable $throwable ) {
						return $preload;
					}

					return 'term_' . $context['term_id'];
				}
			}
		}

		if (
			! $is_preview_candidate
			|| (int) $queried_term->term_id !== (int) $post_id->term_id
			|| $queried_term->taxonomy !== $post_id->taxonomy
			|| (int) $preload !== (int) $post_id->term_id
		) {
			return $preload;
		}

		return 'term_' . (int) $post_id->term_id;
	}

	/**
	 * Read the current Elementor document type and main ID without mutating it.
	 *
	 * @return array{type: string, id: int}
	 */
	private static function get_current_elementor_document_identity() {
		$identity = array( 'type' => '', 'id' => 0 );

		if ( ! class_exists( '\Elementor\Plugin', false ) ) {
			return $identity;
		}

		try {
			$elementor = \Elementor\Plugin::instance();

			if ( ! is_object( $elementor ) || ! isset( $elementor->documents ) ) {
				return $identity;
			}

			$documents = $elementor->documents;

			if ( ! is_object( $documents ) || ! method_exists( $documents, 'get_current' ) ) {
				return $identity;
			}

			$document = $documents->get_current();

			if (
				! is_object( $document )
				|| ! method_exists( $document, 'get_type' )
				|| ! method_exists( $document, 'get_main_id' )
			) {
				return $identity;
			}

			$document_type = $document::get_type();

			if ( ! is_string( $document_type ) ) {
				return $identity;
			}

			$document_id = $document->get_main_id();

			if ( ! self::is_bare_positive_integer( $document_id ) ) {
				return $identity;
			}

			$identity['type'] = $document_type;
			$identity['id']   = (int) $document_id;
		} catch ( \Throwable $throwable ) {
			return array( 'type' => '', 'id' => 0 );
		}

		return $identity;
	}

	/**
	 * Check an exact bare positive integer shape.
	 *
	 * @param mixed $value Candidate object ID.
	 * @return bool
	 */
	private static function is_bare_positive_integer( $value ) {
		if ( is_int( $value ) ) {
			return 0 < $value;
		}

		return is_string( $value )
			&& '' !== $value
			&& 1 === preg_match( '/^[0-9]+$/D', $value )
			&& 0 < (int) $value;
	}

	/**
	 * Determine whether the optional conditions cache protection is enabled.
	 *
	 * Missing, malformed, or unchecked options are always treated as disabled.
	 *
	 * @return bool
	 */
	public static function is_conditions_cache_protection_enabled() {
		$value = get_option( self::OPTION_CACHE_PROTECTION, 0 );

		return 1 === $value || '1' === $value;
	}

	/**
	 * Determine whether nested Loop conditions-save protection is enabled.
	 *
	 * Missing, malformed, or unchecked options are always treated as disabled.
	 *
	 * @return bool
	 */
	public static function is_nested_loop_conditions_protection_enabled() {
		$value = get_option( self::OPTION_NESTED_LOOP_PROTECTION, 0 );

		return 1 === $value || '1' === $value;
	}

	/**
	 * Determine whether Polylang switcher fallback correction is enabled.
	 *
	 * Missing, malformed, or unchecked options are always treated as disabled.
	 *
	 * @return bool
	 */
	public static function is_language_switcher_fallback_enabled() {
		$value = get_option( self::OPTION_LANGUAGE_SWITCHER_FALLBACK, 0 );

		return 1 === $value || '1' === $value;
	}

	/**
	 * Determine whether Archive ACF term correction is enabled.
	 *
	 * A unique sentinel distinguishes a missing option from malformed stored
	 * data. Provision the default once as an autoloaded option so an upgraded
	 * site does not query a permanently missing option on every request.
	 *
	 * @return bool
	 */
	public static function is_archive_acf_term_correction_enabled() {
		$missing = new \stdClass();
		$value   = get_option( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION, $missing );

		if ( $missing === $value ) {
			add_option( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION, 1, '', true );
			return true;
		}

		return 1 === $value || '1' === $value;
	}

	/**
	 * Load the guard only inside the Elementor editor.
	 *
	 * The Elementor Pro dependency ensures its AJAX facade exists before the
	 * guard attempts to wrap addRequest().
	 *
	 * @return void
	 */
	public static function enqueue_nested_loop_conditions_protection_script() {
		wp_enqueue_script(
			self::NESTED_LOOP_SCRIPT_HANDLE,
			plugins_url( 'assets/js/nested-loop-conditions-save-protection.js', __FILE__ ),
			array( 'jquery', 'elementor-pro' ),
			self::VERSION,
			true
		);
	}

	/**
	 * Prevent Polylang from limiting Elementor's cache rebuild to one language.
	 *
	 * This callback runs only on Elementor's dedicated conditions cache query
	 * arguments filter and only when the feature was enabled during bootstrap.
	 *
	 * @param mixed $query_args Elementor conditions cache query arguments.
	 * @return mixed
	 */
	public static function include_all_languages_in_conditions_cache( $query_args ) {
		/*
		 * This feature needs Polylang's language layer, not its term mapping
		 * service. Use the public general API only as a capability marker;
		 * do not call it because the language list itself is unnecessary.
		 */
		if (
			! is_array( $query_args )
			|| ! function_exists( 'pll_languages_list' )
		) {
			return $query_args;
		}

		$query_args['lang'] = '';

		return $query_args;
	}

	/**
	 * Rebuild selected taxonomy Archive language links from current Polylang data.
	 *
	 * With no argument, the compatibility contract remains category-only.
	 *
	 * @return array<string, int|string>|\WP_Error
	 */
	public static function rebuild_archive_integrity( $taxonomies = null ) {
		return Integrity_Recovery::run( $taxonomies );
	}

	/**
	 * Remove the known WP Fastest Cache scheduled callback after all plugins load.
	 *
	 * The scheduled event may remain visible in WP-Cron, but its destructive
	 * callback cannot run while this bridge is active. Unknown future entry
	 * points are not claimed as protected.
	 *
	 * @return void
	 */
	public static function install_wpfc_integrity_guard() {
		$manual_hook  = 'wp_ajax_' . self::WPFC_DATABASE_FIX_ACTION;
		$manual_guard = array( __CLASS__, 'block_unsafe_wpfc_database_cleanup' );

		if (
			function_exists( 'has_action' )
			&& false !== has_action( $manual_hook )
			&& false === has_action( $manual_hook, $manual_guard )
		) {
			add_action( $manual_hook, $manual_guard, 0 );
		}

		if ( function_exists( 'remove_action' ) ) {
			remove_action( self::WPFC_AUTO_CLEANUP_HOOK, 'execute_auto_cleanup', 10 );
		}
	}

	/**
	 * Block the two known WP Fastest Cache cleanup modes that use post-only logic.
	 *
	 * @return void
	 */
	public static function block_unsafe_wpfc_database_cleanup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! isset( $_GET['type'] ) || ! is_string( $_GET['type'] ) ) {
			return;
		}

		$type = sanitize_key( wp_unslash( $_GET['type'] ) );

		if ( ! in_array( $type, array( 'all_warnings', 'orphaned_term_relationships' ), true ) ) {
			return;
		}

		check_ajax_referer( 'wpfc', 'nonce' );

		wp_send_json_error(
			array(
				'code'    => 'peab_unsafe_term_relationship_cleanup_blocked',
				'message' => __( 'Template Integrity blocked a cleanup mode that can delete valid non-post taxonomy relationships.', 'polylang-elementor-archive-bridge' ),
			),
			409
		);
	}

	/**
	 * Process the administrator-only Archive integrity rebuild request.
	 *
	 * @return void
	 */
	public static function handle_rebuild_archive_integrity() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You are not allowed to rebuild Archive integrity.', 'polylang-elementor-archive-bridge' ),
				esc_html__( 'Forbidden', 'polylang-elementor-archive-bridge' ),
				array( 'response' => 403 )
			);
		}

		if (
			! isset( $_SERVER['REQUEST_METHOD'] )
			|| 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) )
		) {
			wp_die(
				esc_html__( 'Archive integrity rebuild requires a POST request.', 'polylang-elementor-archive-bridge' ),
				esc_html__( 'Method Not Allowed', 'polylang-elementor-archive-bridge' ),
				array( 'response' => 405 )
			);
		}

		check_admin_referer( self::REBUILD_NONCE_ACTION );

		$selection = self::sanitize_recovery_taxonomy_selection( isset( $_POST[ self::REBUILD_TAXONOMIES_FIELD ] ) ? $_POST[ self::REBUILD_TAXONOMIES_FIELD ] : null ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated element-by-element below.
		$result    = is_wp_error( $selection ) ? $selection : self::rebuild_archive_integrity( $selection );
		$status = is_array( $result ) && isset( $result['status'] ) ? sanitize_key( $result['status'] ) : 'failed';

		if ( is_wp_error( $result ) ) {
			$status = in_array( $result->get_error_code(), array( 'peab_recovery_unavailable', 'peab_recovery_invalid_taxonomy_selection', 'peab_recovery_shared_term_identity', 'peab_recovery_locked', 'peab_recovery_non_transactional', 'peab_recovery_capacity_exceeded' ), true )
				? 'blocked'
				: 'failed';
		}
		set_transient(
			'peab_recovery_result_' . get_current_user_id(),
			is_array( $result ) ? $result : array( 'status' => $status, 'error_code' => $result->get_error_code() ),
			10 * MINUTE_IN_SECONDS
		);

		$redirect_url = add_query_arg(
			array( self::REBUILD_NOTICE_QUERY_ARG => $status ),
			admin_url( 'options-general.php?page=' . self::SETTINGS_PAGE )
		);
		$redirect_url .= '#taxonomy-recovery';

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Validate an administrator taxonomy selection against the live allowlist.
	 *
	 * @param mixed $value Raw submitted checkbox collection.
	 * @return array<int, string>|\WP_Error
	 */
	public static function sanitize_recovery_taxonomy_selection( $value ) {
		if ( ! is_array( $value ) || empty( $value ) ) {
			return new \WP_Error( 'peab_recovery_invalid_taxonomy_selection', __( 'Select at least one available taxonomy.', 'polylang-elementor-archive-bridge' ) );
		}

		$available = Integrity_Recovery::get_recoverable_taxonomies();
		$selected  = array();
		foreach ( $value as $raw_taxonomy ) {
			if ( ! is_string( $raw_taxonomy ) ) {
				return new \WP_Error( 'peab_recovery_invalid_taxonomy_selection', __( 'The selected taxonomy list is invalid.', 'polylang-elementor-archive-bridge' ) );
			}
			$taxonomy = wp_unslash( $raw_taxonomy );
			if ( ! is_string( $taxonomy ) || ! preg_match( '/^[a-z0-9_-]{1,32}$/D', $taxonomy ) || isset( $selected[ $taxonomy ] ) || ! isset( $available[ $taxonomy ] ) ) {
				return new \WP_Error( 'peab_recovery_invalid_taxonomy_selection', __( 'The selected taxonomy list is invalid or no longer available.', 'polylang-elementor-archive-bridge' ) );
			}
			$selected[ $taxonomy ] = true;
		}

		$taxonomies = array_keys( $selected );
		sort( $taxonomies, SORT_STRING );
		return $taxonomies;
	}

	/**
	 * Normalize the checkbox value to a boolean-like integer.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public static function sanitize_cache_protection_option( $value ) {
		return in_array( $value, array( 1, '1', true ), true ) ? 1 : 0;
	}

	/**
	 * Normalize the nested Loop protection checkbox value.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public static function sanitize_nested_loop_protection_option( $value ) {
		return in_array( $value, array( 1, '1', true ), true ) ? 1 : 0;
	}

	/**
	 * Normalize the Archive ACF correction checkbox value.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public static function sanitize_archive_acf_term_correction_option( $value ) {
		return in_array( $value, array( 1, '1', true ), true ) ? 1 : 0;
	}

	/**
	 * Normalize the language switcher fallback checkbox value.
	 *
	 * @param mixed $value Submitted option value.
	 * @return int
	 */
	public static function sanitize_language_switcher_fallback_option( $value ) {
		return in_array( $value, array( 1, '1', true ), true ) ? 1 : 0;
	}

	/**
	 * Register every category's settings, including on options.php save requests.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_CACHE_PROTECTION,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_cache_protection_option' ),
				'default'           => 0,
				'show_in_rest'      => false,
			)
		);

		register_setting(
			self::SETTINGS_GROUP_TEMPLATE,
			self::OPTION_NESTED_LOOP_PROTECTION,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_nested_loop_protection_option' ),
				'default'           => 0,
				'show_in_rest'      => false,
			)
		);

		register_setting(
			self::SETTINGS_GROUP_TEMPLATE,
			self::OPTION_ARCHIVE_ACF_TERM_CORRECTION,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_archive_acf_term_correction_option' ),
				'default'           => 1,
				'show_in_rest'      => false,
			)
		);

		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_LANGUAGE_SWITCHER_FALLBACK,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( __CLASS__, 'sanitize_language_switcher_fallback_option' ),
				'default'           => 0,
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			self::SETTINGS_SECTION,
			esc_html__( 'Conditions Cache Protection', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_cache_protection_section' ),
			self::SETTINGS_PAGE
		);

		add_settings_field(
			self::OPTION_CACHE_PROTECTION,
			esc_html__( 'Cache protection', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_cache_protection_field' ),
			self::SETTINGS_PAGE,
			self::SETTINGS_SECTION
		);

		add_settings_section(
			self::SETTINGS_SECTION_NESTED_LOOP,
			esc_html__( 'Nested Loop Conditions Save Protection', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_nested_loop_protection_section' ),
			self::SETTINGS_PAGE_TEMPLATE
		);

		add_settings_field(
			self::OPTION_NESTED_LOOP_PROTECTION,
			esc_html__( 'Nested Loop save protection', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_nested_loop_protection_field' ),
			self::SETTINGS_PAGE_TEMPLATE,
			self::SETTINGS_SECTION_NESTED_LOOP
		);

		add_settings_section(
			self::SETTINGS_SECTION_ARCHIVE_ACF,
			esc_html__( 'Archive Template ACF Term Correction', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_archive_acf_term_correction_section' ),
			self::SETTINGS_PAGE_TEMPLATE
		);

		add_settings_field(
			self::OPTION_ARCHIVE_ACF_TERM_CORRECTION,
			esc_html__( 'Archive ACF term correction', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_archive_acf_term_correction_field' ),
			self::SETTINGS_PAGE_TEMPLATE,
			self::SETTINGS_SECTION_ARCHIVE_ACF
		);

		add_settings_section(
			self::SETTINGS_SECTION_LANGUAGE_SWITCHER,
			esc_html__( 'Polylang Language Switcher Fallback Integrity', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_language_switcher_fallback_section' ),
			self::SETTINGS_PAGE
		);

		add_settings_field(
			self::OPTION_LANGUAGE_SWITCHER_FALLBACK,
			esc_html__( 'Language switcher fallback', 'polylang-elementor-archive-bridge' ),
			array( __CLASS__, 'render_language_switcher_fallback_field' ),
			self::SETTINGS_PAGE,
			self::SETTINGS_SECTION_LANGUAGE_SWITCHER
		);
	}

	/**
	 * Add the plugin page under the WordPress Settings menu.
	 *
	 * @return void
	 */
	public static function register_settings_page() {
		add_options_page(
			esc_html__( 'Multilingual Template Integrity for Elementor', 'polylang-elementor-archive-bridge' ),
			esc_html__( 'Multilingual Template', 'polylang-elementor-archive-bridge' ),
			'manage_options',
			self::SETTINGS_PAGE,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Load local tab behavior only on the plugin's administrator screen.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public static function enqueue_admin_tabs( $hook ) {
		if ( 'settings_page_' . self::SETTINGS_PAGE !== $hook || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_script( 'peab-admin-tabs', plugins_url( 'assets/js/admin-tabs.js', __FILE__ ), array(), self::VERSION, true );
	}

	/** Render all categories once; without JavaScript their anchors remain usable. */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$tabs = array(
			'multilingual-integrity' => __( 'Multilingual Integrity', 'polylang-elementor-archive-bridge' ),
			'template-protection'    => __( 'Template Protection', 'polylang-elementor-archive-bridge' ),
			'taxonomy-recovery'      => __( 'Taxonomy Recovery', 'polylang-elementor-archive-bridge' ),
		);
		?>
		<div class="wrap" id="peab-admin-tabs">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php settings_errors(); ?>
			<nav class="nav-tab-wrapper" aria-label="<?php echo esc_attr( __( 'Plugin features', 'polylang-elementor-archive-bridge' ) ); ?>">
				<?php foreach ( $tabs as $id => $label ) : ?>
					<a class="nav-tab" id="peab-tab-<?php echo esc_attr( $id ); ?>" href="#<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<section id="multilingual-integrity" aria-labelledby="peab-tab-multilingual-integrity">
				<h2><?php echo esc_html__( 'Polylang Taxonomy Condition Mapping', 'polylang-elementor-archive-bridge' ); ?></h2>
				<p><?php echo esc_html__( 'Always active when Elementor Pro and Polylang are available. Explicitly linked taxonomy translations share the matching Display Condition without duplicating templates or rewriting saved conditions. This automatic mapping has no enable switch.', 'polylang-elementor-archive-bridge' ); ?></p>
				<?php self::render_category_settings_form( self::SETTINGS_PAGE, self::SETTINGS_GROUP ); ?>
			</section>
			<section id="template-protection" aria-labelledby="peab-tab-template-protection">
				<?php self::render_category_settings_form( self::SETTINGS_PAGE_TEMPLATE, self::SETTINGS_GROUP_TEMPLATE ); ?>
			</section>
			<section id="taxonomy-recovery" aria-labelledby="peab-tab-taxonomy-recovery">
				<?php self::render_rebuild_notice(); ?>
				<p><?php echo esc_html__( 'While this plugin is active, it automatically blocks the known unsafe WP Fastest Cache all_warnings and orphaned_term_relationships cleanup requests and removes its known scheduled database-cleanup callback. This protection requires no switch; unknown future cleanup entry points are outside its scope.', 'polylang-elementor-archive-bridge' ); ?></p>
				<?php self::render_rebuild_tool(); ?>
			</section>
		</div>
		<?php
	}

	/** Render one independent Settings API form, preserving its option allowlist. */
	private static function render_category_settings_form( $page, $group ) {
		?>
		<form action="options.php" method="post">
			<?php
			settings_fields( $group );
			do_settings_sections( $page );
			submit_button();
			?>
		</form>
		<?php
	}

	/**
	 * Render a whitelisted result notice after an Archive integrity rebuild.
	 *
	 * @return void
	 */
	public static function render_rebuild_notice() {
		$status = '';

		if (
			isset( $_GET[ self::REBUILD_NOTICE_QUERY_ARG ] )
			&& is_string( $_GET[ self::REBUILD_NOTICE_QUERY_ARG ] )
		) {
			$status = sanitize_key( wp_unslash( $_GET[ self::REBUILD_NOTICE_QUERY_ARG ] ) );
		}

		$stored = get_transient( 'peab_recovery_result_' . get_current_user_id() );
		if ( ! is_array( $stored ) || ! isset( $stored['status'] ) || $status !== $stored['status'] ) {
			return;
		}
		$notices = array(
			'restored' => array(
				'class'   => 'notice notice-success',
				'message' => __( 'Selected taxonomy Archive language links were rebuilt and verified through Polylang.', 'polylang-elementor-archive-bridge' ),
			),
			'unchanged' => array(
				'class'   => 'notice notice-success',
				'message' => __( 'All selected taxonomy language links are already correct and verified. No source data was written.', 'polylang-elementor-archive-bridge' ),
			),
			'partial' => array(
				'class'   => 'notice notice-warning',
				'message' => __( 'Taxonomy Archive recovery could not be fully verified. Review the unresolved taxonomy terms below.', 'polylang-elementor-archive-bridge' ),
			),
			'blocked' => array(
				'class'   => 'notice notice-error',
				'message' => __( 'Polylang integrity recovery was blocked before its first source write. Check Polylang, database transaction support, and concurrent operations.', 'polylang-elementor-archive-bridge' ),
			),
			'failed' => array(
				'class'   => 'notice notice-error',
				'message' => __( 'Polylang integrity recovery failed and its transaction was rolled back. No partial relationship repair was committed.', 'polylang-elementor-archive-bridge' ),
			),
		);

		if ( ! isset( $notices[ $status ] ) ) {
			return;
		}

		printf(
			'<div class="%1$s"><p>%2$s</p></div>',
			esc_attr( $notices[ $status ]['class'] ),
				esc_html( $notices[ $status ]['message'] )
		);
		if ( isset( $stored['term_count'] ) ) {
			printf(
				'<div class="notice notice-info"><p>%1$s</p></div>',
				esc_html( sprintf(
					/* translators: 1: verified terms, 2: total terms, 3: inserted links, 4: replaced links, 5: unresolved terms. */
					__( 'Verified terms: %1$d / %2$d. Added links: %3$d. Replaced incorrect links: %4$d. Unresolved terms: %5$d.', 'polylang-elementor-archive-bridge' ),
					(int) ( $stored['verified_term_count'] ?? 0 ),
					(int) $stored['term_count'],
					(int) ( $stored['inserted_count'] ?? 0 ),
					(int) ( $stored['removed_count'] ?? 0 ),
					(int) ( $stored['unmapped_count'] ?? 0 ) + (int) ( $stored['conflict_count'] ?? 0 ) + count( $stored['verification_failed_terms'] ?? array() )
				) )
			);
		}
		foreach ( $stored['taxonomy_results'] ?? array() as $taxonomy => $taxonomy_result ) {
			if ( ! is_string( $taxonomy ) || ! is_array( $taxonomy_result ) ) {
				continue;
			}
			printf(
				'<div class="notice notice-info"><p>%1$s</p></div>',
				esc_html( sprintf(
					/* translators: 1: taxonomy name, 2: recoverable terms, 3: total terms, 4: missing links, 5: incorrect links, 6: unresolved terms. */
					__( '%1$s: recoverable %2$d / %3$d; missing links %4$d; incorrect links %5$d; unresolved terms %6$d.', 'polylang-elementor-archive-bridge' ),
					$taxonomy,
					(int) ( $taxonomy_result['recoverable_term_count'] ?? 0 ),
					(int) ( $taxonomy_result['term_count'] ?? 0 ),
					(int) ( $taxonomy_result['missing_count'] ?? 0 ),
					(int) ( $taxonomy_result['remove_count'] ?? 0 ),
					(int) ( $taxonomy_result['unmapped_count'] ?? 0 ) + (int) ( $taxonomy_result['conflict_count'] ?? 0 )
				) )
			);
		}
		if ( isset( $stored['tier_counts'], $stored['shadowed_orphan_group_ids'] ) ) {
			printf(
				'<div class="notice notice-info"><p>%1$s</p></div>',
				esc_html( sprintf(
					/* translators: 1: uniquely mapped categories, 2: structurally resolved categories, 3: retained orphan group IDs. */
					__( 'Directly unique: %1$d. Resolved by structural closure: %2$d. Retained orphan groups: %3$s.', 'polylang-elementor-archive-bridge' ),
					(int) ( $stored['tier_counts']['unique_mapping'] ?? 0 ),
					(int) ( $stored['tier_counts']['structural_closure'] ?? 0 ),
					$stored['shadowed_orphan_group_ids'] ? implode( ', ', array_map( 'intval', $stored['shadowed_orphan_group_ids'] ) ) : __( 'none', 'polylang-elementor-archive-bridge' )
				) )
			);
		}
		$unresolved_refs = array();
		foreach ( $stored['issues'] ?? array() as $issue ) {
			if ( in_array( $issue['reason'] ?? '', array( 'term_without_valid_translation_map', 'component_requires_branching', 'component_forced_conflict', 'component_capacity_exceeded' ), true ) ) {
				foreach ( $issue['terms'] ?? array() as $term_id ) {
					$reference = (string) ( $issue['taxonomy'] ?? '' ) . '#' . (int) $term_id;
					$unresolved_refs[ $reference ] = true;
				}
			}
		}
		foreach ( $stored['verification_failed_terms'] ?? array() as $failed_term ) {
			if ( is_array( $failed_term ) && isset( $failed_term['taxonomy'], $failed_term['term_id'] ) ) {
				$reference = (string) $failed_term['taxonomy'] . '#' . (int) $failed_term['term_id'];
				$unresolved_refs[ $reference ] = true;
			}
		}
		if ( $unresolved_refs ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Unresolved taxonomy terms:', 'polylang-elementor-archive-bridge' ) . ' ' . esc_html( implode( ', ', array_keys( $unresolved_refs ) ) ) . '</p></div>';
		}
	}

	/**
	 * Render the standalone, administrator-only integrity recovery form.
	 *
	 * @return void
	 */
	public static function render_rebuild_tool() {
		$taxonomies = Integrity_Recovery::get_recoverable_taxonomies();
		?>
		<hr />
		<h2><?php echo esc_html__( 'Rebuild Taxonomy Archive Language Links', 'polylang-elementor-archive-bridge' ); ?></h2>
		<p>
			<?php
			echo esc_html__(
				'Choose public taxonomies currently translated by Polylang. The recovery reconnects only structurally provable language links in one transaction; unresolved groups are not guessed, and shadowed orphan groups are reported but never deleted. Posts, term content, parent links, Elementor Templates, and saved Display Conditions are not rewritten.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input
				type="hidden"
				name="action"
				value="<?php echo esc_attr( self::ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY ); ?>"
			/>
			<?php
			wp_nonce_field( self::REBUILD_NONCE_ACTION );
			if ( $taxonomies ) {
				echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Taxonomies to rebuild', 'polylang-elementor-archive-bridge' ) . '</legend>';
				foreach ( $taxonomies as $taxonomy => $label ) {
					printf(
						'<label style="display:block;margin:6px 0"><input type="checkbox" name="%1$s[]" value="%2$s"%3$s /> %4$s <code>%2$s</code></label>',
						esc_attr( self::REBUILD_TAXONOMIES_FIELD ),
						esc_attr( $taxonomy ),
						checked( 'category', $taxonomy, false ),
						esc_html( $label )
					);
				}
				echo '</fieldset>';
			} else {
				echo '<p class="notice notice-warning inline">' . esc_html__( 'No public Polylang-translated taxonomy is currently available.', 'polylang-elementor-archive-bridge' ) . '</p>';
			}
			submit_button(
				esc_html__( 'Rebuild Selected Taxonomy Language Links', 'polylang-elementor-archive-bridge' ),
				'secondary',
				'submit',
				false,
				$taxonomies ? array() : array( 'disabled' => 'disabled' )
			);
			?>
		</form>
		<?php
	}

	/**
	 * Explain the optional module's scope.
	 *
	 * @return void
	 */
	public static function render_cache_protection_section() {
		echo '<p>' . esc_html__(
			'Use this for Polylang language-filtered cache rebuilds: saving one Theme Builder Template makes Templates from other admin languages disappear from Elementor\'s condition results. If the problem happens specifically after Edit Loop Template and Save & Back, use Nested Loop Conditions Save Protection on the Template Protection page.',
			'polylang-elementor-archive-bridge'
		) . '</p>';
	}

	/**
	 * Render the disabled-by-default checkbox.
	 *
	 * @return void
	 */
	public static function render_cache_protection_field() {
		$enabled = self::is_conditions_cache_protection_enabled();
		?>
		<input
			type="hidden"
			name="<?php echo esc_attr( self::OPTION_CACHE_PROTECTION ); ?>"
			value="0"
		/>
		<label for="<?php echo esc_attr( self::OPTION_CACHE_PROTECTION ); ?>">
			<input
				type="checkbox"
				id="<?php echo esc_attr( self::OPTION_CACHE_PROTECTION ); ?>"
				name="<?php echo esc_attr( self::OPTION_CACHE_PROTECTION ); ?>"
				value="1"
				<?php checked( $enabled ); ?>
			/>
			<?php
			echo esc_html__(
				'Protect Theme Builder Display Conditions during cache rebuilds.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</label>
		<p class="description">
			<?php
			echo esc_html__(
				'When enabled, Elementor includes templates from every language instead of only the current admin language. After enabling it, re-save any Theme Builder Display Conditions once to rebuild the cache. Leave disabled if you have never seen this issue.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Explain the nested Loop editor race and the feature boundary.
	 *
	 * @return void
	 */
	public static function render_nested_loop_protection_section() {
		echo '<p>' . esc_html__(
			'Enable this if editing a Loop Item through a Loop Grid inside another Elementor Template causes the outer Template\'s Display Conditions to disappear after Save & Back. This protection does not block Loop content saves.',
			'polylang-elementor-archive-bridge'
		) . '</p>';
	}

	/**
	 * Render the disabled-by-default nested Loop protection checkbox.
	 *
	 * @return void
	 */
	public static function render_nested_loop_protection_field() {
		$enabled = self::is_nested_loop_conditions_protection_enabled();
		?>
		<input
			type="hidden"
			name="<?php echo esc_attr( self::OPTION_NESTED_LOOP_PROTECTION ); ?>"
			value="0"
		/>
		<label for="<?php echo esc_attr( self::OPTION_NESTED_LOOP_PROTECTION ); ?>">
			<input
				type="checkbox"
				id="<?php echo esc_attr( self::OPTION_NESTED_LOOP_PROTECTION ); ?>"
				name="<?php echo esc_attr( self::OPTION_NESTED_LOOP_PROTECTION ); ?>"
				value="1"
				<?php checked( $enabled ); ?>
			/>
			<?php
			echo esc_html__(
				'Prevent Loop Item saves from queueing an empty Theme Builder Conditions request.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</label>
		<p class="description">
			<?php
			echo esc_html__(
				'Disabled by default. The guard runs only in the Elementor editor and only while the current document is a Loop Item. Conditions already deleted before enabling this setting must be recreated once.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Explain the directly embedded Loop Item ACF correction.
	 *
	 * @return void
	 */
	public static function render_archive_acf_term_correction_section() {
		echo '<p>' . esc_html__(
			'Use this when a Template widget directly embeds a Loop Item Template on a taxonomy Archive and ACF otherwise reads the current post instead of the queried term.',
			'polylang-elementor-archive-bridge'
		) . '</p>';
	}

	/**
	 * Render the enabled-by-default Archive ACF correction checkbox.
	 *
	 * @return void
	 */
	public static function render_archive_acf_term_correction_field() {
		$enabled = self::is_archive_acf_term_correction_enabled();
		?>
		<input
			type="hidden"
			name="<?php echo esc_attr( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION ); ?>"
			value="0"
		/>
		<label for="<?php echo esc_attr( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION ); ?>">
			<input
				type="checkbox"
				id="<?php echo esc_attr( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION ); ?>"
				name="<?php echo esc_attr( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION ); ?>"
				value="1"
				<?php checked( $enabled ); ?>
			/>
			<?php
			echo esc_html__(
				'Use the queried taxonomy term for ACF fields in directly embedded Loop Item Templates.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</label>
		<p class="description">
			<?php
			echo esc_html__(
				'Enabled by default. Disable it if this site does not use this Archive structure or if you need to stop the compatibility correction. If Elementor Pro already supplies the correct value, the correction remains checked but silently does nothing.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Explain the Polylang language switcher fallback boundary.
	 *
	 * @return void
	 */
	public static function render_language_switcher_fallback_section() {
		echo '<p>' . esc_html__(
			'Use this when Polylang sends an empty translated taxonomy Archive or an untranslated singular item to a language home page. This correction changes only existing language-switcher links.',
			'polylang-elementor-archive-bridge'
		) . '</p>';
	}

	/**
	 * Render the disabled-by-default language switcher fallback checkbox.
	 *
	 * @return void
	 */
	public static function render_language_switcher_fallback_field() {
		$enabled = self::is_language_switcher_fallback_enabled();
		?>
		<input
			type="hidden"
			name="<?php echo esc_attr( self::OPTION_LANGUAGE_SWITCHER_FALLBACK ); ?>"
			value="0"
		/>
		<label for="<?php echo esc_attr( self::OPTION_LANGUAGE_SWITCHER_FALLBACK ); ?>">
			<input
				type="checkbox"
				id="<?php echo esc_attr( self::OPTION_LANGUAGE_SWITCHER_FALLBACK ); ?>"
				name="<?php echo esc_attr( self::OPTION_LANGUAGE_SWITCHER_FALLBACK ); ?>"
				value="1"
				<?php checked( $enabled ); ?>
			/>
			<?php
			echo esc_html__(
				'Keep empty translated Archives on their translated term and missing singular translations on the primary-language item.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</label>
		<p class="description">
			<?php
			echo esc_html__(
				'Disabled by default. Existing translation links always win. This feature does not change content queries, redirects, canonical URLs, hreflang, sitemaps, or the posts displayed by an Archive Template.',
				'polylang-elementor-archive-bridge'
			);
			?>
		</p>
		<?php
	}

	/**
	 * Add a direct link from the Plugins screen to this plugin's settings.
	 *
	 * @param string[] $links Existing plugin action links.
	 * @return string[]
	 */
	public static function add_settings_action_link( $links ) {
		$settings_link = sprintf(
			'<a href="%1$s">%2$s</a>',
			esc_url( admin_url( 'options-general.php?page=' . self::SETTINGS_PAGE ) ),
			esc_html__( 'Settings', 'polylang-elementor-archive-bridge' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Supply a content-preserving URL before Polylang falls back to a language home page.
	 *
	 * Existing translation URLs pass through unchanged. Empty taxonomy Archive
	 * URLs may use an explicitly linked target-language term even when it has no
	 * posts. Empty singular URLs may use the public default-language member of
	 * the same Polylang translation group. This filter does not participate in
	 * Polylang's translation URL or hreflang pipeline.
	 *
	 * @param mixed $url           Upstream language-switcher URL.
	 * @param mixed $language_slug Target Polylang language slug.
	 * @param mixed $locale        Target locale.
	 * @return mixed
	 */
	public static function resolve_language_switcher_fallback_url( $url, $language_slug, $locale ) {
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}

		if (
			! in_array( $url, array( null, false, '' ), true )
			|| ! is_string( $language_slug )
			|| '' === $language_slug
			|| sanitize_key( $language_slug ) !== $language_slug
			|| ! is_string( $locale )
			|| '' === $locale
			|| ! function_exists( 'get_queried_object' )
		) {
			return $url;
		}

		try {
			$queried_object = get_queried_object();
		} catch ( \Throwable $throwable ) {
			return $url;
		}

		if ( $queried_object instanceof \WP_Term ) {
			return self::resolve_term_switcher_fallback_url(
				$url,
				$queried_object,
				$language_slug
			);
		}

		if (
			$queried_object instanceof \WP_Post
			&& function_exists( 'is_singular' )
		) {
			try {
				if ( is_singular() ) {
					return self::resolve_post_switcher_fallback_url( $url, $queried_object );
				}
			} catch ( \Throwable $throwable ) {
				return $url;
			}
		}

		return $url;
	}

	/**
	 * Resolve a translated taxonomy term without using its post count.
	 *
	 * @param mixed    $upstream_url Upstream empty URL.
	 * @param \WP_Term $current_term Current queried term.
	 * @param string   $target_slug  Target language slug.
	 * @return mixed
	 */
	private static function resolve_term_switcher_fallback_url( $upstream_url, $current_term, $target_slug ) {
		if (
			! function_exists( 'pll_get_term' )
			|| ! function_exists( 'pll_is_translated_taxonomy' )
		) {
			return $upstream_url;
		}

		try {
			if ( ! pll_is_translated_taxonomy( $current_term->taxonomy ) ) {
				return $upstream_url;
			}
		} catch ( \Throwable $throwable ) {
			return $upstream_url;
		}

		$target_url = self::get_translated_term_link(
			$current_term->term_id,
			$current_term->taxonomy,
			$target_slug
		);

		if ( '' !== $target_url ) {
			return $target_url;
		}

		$default_slug = self::get_default_language_slug();

		if ( '' !== $default_slug && $target_slug !== $default_slug ) {
			$default_url = self::get_translated_term_link(
				$current_term->term_id,
				$current_term->taxonomy,
				$default_slug
			);

			if ( '' !== $default_url ) {
				return $default_url;
			}
		}

		$current_url = self::get_term_permalink( $current_term, $current_term->taxonomy );

		return '' !== $current_url ? $current_url : $upstream_url;
	}

	/**
	 * Resolve the public default-language member of a singular translation group.
	 *
	 * @param mixed    $upstream_url Upstream empty URL.
	 * @param \WP_Post $current_post Current queried post.
	 * @return mixed
	 */
	private static function resolve_post_switcher_fallback_url( $upstream_url, $current_post ) {
		if ( ! function_exists( 'pll_get_post' ) ) {
			return $upstream_url;
		}

		$default_slug = self::get_default_language_slug();

		if ( '' === $default_slug ) {
			return $upstream_url;
		}

		try {
			$default_post_id = absint( pll_get_post( $current_post->ID, $default_slug ) );
		} catch ( \Throwable $throwable ) {
			$default_post_id = 0;
		}

		if ( 0 < $default_post_id && function_exists( 'get_post' ) ) {
			try {
				$default_post = get_post( $default_post_id );
			} catch ( \Throwable $throwable ) {
				$default_post = null;
			}

			$default_url = self::get_public_post_permalink( $default_post );

			if ( '' !== $default_url ) {
				return $default_url;
			}
		}

		$current_url = self::get_public_post_permalink( $current_post );

		return '' !== $current_url ? $current_url : $upstream_url;
	}

	/**
	 * Get one translated term's canonical WordPress permalink.
	 *
	 * @param mixed  $source_term_id Source term ID.
	 * @param string $taxonomy       Expected taxonomy.
	 * @param string $language_slug  Requested language slug.
	 * @return string
	 */
	private static function get_translated_term_link( $source_term_id, $taxonomy, $language_slug ) {
		try {
			$translated_term_id = absint( pll_get_term( $source_term_id, $language_slug ) );
		} catch ( \Throwable $throwable ) {
			return '';
		}

		if ( 0 === $translated_term_id || ! function_exists( 'get_term' ) ) {
			return '';
		}

		try {
			$translated_term = get_term( $translated_term_id, $taxonomy );
		} catch ( \Throwable $throwable ) {
			return '';
		}

		if (
			! $translated_term instanceof \WP_Term
			|| $taxonomy !== $translated_term->taxonomy
		) {
			return '';
		}

		return self::get_term_permalink( $translated_term, $taxonomy );
	}

	/**
	 * Get a usable term permalink without leaking WordPress errors.
	 *
	 * @param \WP_Term $term     Term object.
	 * @param string   $taxonomy Expected taxonomy.
	 * @return string
	 */
	private static function get_term_permalink( $term, $taxonomy ) {
		if ( ! function_exists( 'get_term_link' ) ) {
			return '';
		}

		try {
			$term_url = get_term_link( $term, $taxonomy );
		} catch ( \Throwable $throwable ) {
			return '';
		}

		if (
			( function_exists( 'is_wp_error' ) && is_wp_error( $term_url ) )
			|| ! is_string( $term_url )
			|| '' === $term_url
		) {
			return '';
		}

		return $term_url;
	}

	/**
	 * Get the Polylang default language slug when the public API is available.
	 *
	 * @return string
	 */
	private static function get_default_language_slug() {
		if ( ! function_exists( 'pll_default_language' ) ) {
			return '';
		}

		try {
			$default_slug = pll_default_language( 'slug' );
		} catch ( \Throwable $throwable ) {
			return '';
		}

		return is_string( $default_slug )
			&& '' !== $default_slug
			&& sanitize_key( $default_slug ) === $default_slug
			? $default_slug
			: '';
	}

	/**
	 * Get a permalink only for a publicly viewable post.
	 *
	 * @param mixed $post Candidate post object.
	 * @return string
	 */
	private static function get_public_post_permalink( $post ) {
		if (
			! $post instanceof \WP_Post
			|| ! function_exists( 'is_post_publicly_viewable' )
			|| ! function_exists( 'get_permalink' )
		) {
			return '';
		}

		try {
			if ( ! is_post_publicly_viewable( $post ) ) {
				return '';
			}

			$post_url = get_permalink( $post );
		} catch ( \Throwable $throwable ) {
			return '';
		}

		return is_string( $post_url ) && '' !== $post_url ? $post_url : '';
	}

	/**
	 * Map the saved condition term to the current translated archive term.
	 *
	 * @param mixed $sub_id           Saved Elementor condition object ID.
	 * @param mixed $parsed_condition Parsed Elementor condition components.
	 * @return mixed
	 */
	public static function map_condition_term_id( $sub_id, $parsed_condition ) {
		$source_term_id = absint( $sub_id );

		if (
			0 === $source_term_id
			|| ! is_array( $parsed_condition )
			|| ! function_exists( 'pll_get_term_translations' )
		) {
			return $sub_id;
		}

		$condition_name = isset( $parsed_condition['sub_name'] )
			? sanitize_key( $parsed_condition['sub_name'] )
			: '';
		$condition      = self::resolve_taxonomy_condition( $condition_name );

		if ( null === $condition ) {
			return $sub_id;
		}

		$taxonomy = $condition['taxonomy'];
		$mode     = $condition['mode'];

		if (
			function_exists( 'pll_is_translated_taxonomy' )
			&& ! pll_is_translated_taxonomy( $taxonomy )
		) {
			return $sub_id;
		}

		$queried_term = get_queried_object();

		if (
			! $queried_term instanceof \WP_Term
			|| $taxonomy !== $queried_term->taxonomy
		) {
			return $sub_id;
		}

		$candidate_ids = self::get_candidate_term_ids( $queried_term, $taxonomy, $mode );

		foreach ( $candidate_ids as $candidate_id ) {
			if ( in_array( $source_term_id, self::get_translation_group( $candidate_id, $taxonomy ), true ) ) {
				return $candidate_id;
			}
		}

		return $sub_id;
	}

	/**
	 * Resolve an Elementor condition name to a taxonomy and comparison mode.
	 *
	 * @param string $condition_name Elementor parsed sub-condition name.
	 * @return array{taxonomy: string, mode: string}|null
	 */
	private static function resolve_taxonomy_condition( $condition_name ) {
		if ( '' === $condition_name ) {
			return null;
		}

		if ( taxonomy_exists( $condition_name ) ) {
			return array(
				'taxonomy' => $condition_name,
				'mode'     => self::MODE_EXACT,
			);
		}

		$prefixes = array(
			'any_child_of_' => self::MODE_ANY_CHILD,
			'child_of_'     => self::MODE_DIRECT_CHILD,
		);

		foreach ( $prefixes as $prefix => $mode ) {
			if ( 0 !== strpos( $condition_name, $prefix ) ) {
				continue;
			}

			$taxonomy = substr( $condition_name, strlen( $prefix ) );

			if ( '' !== $taxonomy && taxonomy_exists( $taxonomy ) ) {
				return array(
					'taxonomy' => $taxonomy,
					'mode'     => $mode,
				);
			}
		}

		return null;
	}

	/**
	 * Build the term IDs Elementor can legitimately compare for this request.
	 *
	 * @param \WP_Term $queried_term Current queried term.
	 * @param string   $taxonomy     Resolved taxonomy.
	 * @param string   $mode         Comparison mode.
	 * @return int[]
	 */
	private static function get_candidate_term_ids( $queried_term, $taxonomy, $mode ) {
		$current_term_id = absint( $queried_term->term_id );
		$cache_key       = $taxonomy . ':' . $current_term_id . ':' . $mode;

		if ( isset( self::$candidate_sets[ $cache_key ] ) ) {
			return self::$candidate_sets[ $cache_key ];
		}

		if ( self::MODE_EXACT === $mode ) {
			self::$candidate_sets[ $cache_key ] = array( $current_term_id );

			return self::$candidate_sets[ $cache_key ];
		}

		$parent_id = absint( $queried_term->parent );

		if ( 0 === $parent_id ) {
			self::$candidate_sets[ $cache_key ] = array();

			return self::$candidate_sets[ $cache_key ];
		}

		if ( self::MODE_DIRECT_CHILD === $mode ) {
			$parent = get_term( $parent_id, $taxonomy );

			self::$candidate_sets[ $cache_key ] = $parent instanceof \WP_Term
				? array( $parent_id )
				: array();

			return self::$candidate_sets[ $cache_key ];
		}

		$candidate_ids = array();
		$visited_ids   = array();

		while ( 0 < $parent_id && ! isset( $visited_ids[ $parent_id ] ) ) {
			$visited_ids[ $parent_id ] = true;
			$parent                    = get_term( $parent_id, $taxonomy );

			if ( ! $parent instanceof \WP_Term ) {
				break;
			}

			$candidate_ids[] = $parent_id;
			$parent_id       = absint( $parent->parent );
		}

		self::$candidate_sets[ $cache_key ] = $candidate_ids;

		return self::$candidate_sets[ $cache_key ];
	}

	/**
	 * Get a Polylang translation group once per candidate term per request.
	 *
	 * @param int    $term_id  Candidate term ID.
	 * @param string $taxonomy Candidate taxonomy.
	 * @return int[]
	 */
	private static function get_translation_group( $term_id, $taxonomy ) {
		$cache_key = $taxonomy . ':' . $term_id;

		if ( ! isset( self::$translation_groups[ $cache_key ] ) ) {
			$translations = pll_get_term_translations( $term_id );

			self::$translation_groups[ $cache_key ] = is_array( $translations )
				? array_map( 'absint', array_values( $translations ) )
				: array();
		}

		return self::$translation_groups[ $cache_key ];
	}
}

Plugin::boot();
