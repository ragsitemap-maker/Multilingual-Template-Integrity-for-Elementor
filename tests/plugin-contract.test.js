'use strict';

const assert = require( 'node:assert/strict' );
const fs = require( 'node:fs' );

const plugin = fs.readFileSync(
	'polylang-elementor-archive-bridge/polylang-elementor-archive-bridge.php',
	'utf8'
);
const integrityRecovery = fs.readFileSync(
	'polylang-elementor-archive-bridge/includes/class-integrity-recovery.php',
	'utf8'
);
const wordpressReadme = fs.readFileSync( 'polylang-elementor-archive-bridge/readme.txt', 'utf8' );
const publicReadme = fs.readFileSync( 'README.md', 'utf8' );
const publicReadmeZhTw = fs.readFileSync( 'README.zh-TW.md', 'utf8' );
const nestedLoopScript = fs.readFileSync(
	'polylang-elementor-archive-bridge/assets/js/nested-loop-conditions-save-protection.js',
	'utf8'
);

const fullName = 'Multilingual Template Integrity for Elementor';
const tagline = 'Protects multilingual Elementor template integrity, Polylang language links and template editing.';
const currentWordpressReadme = wordpressReadme.split( '== Changelog ==' )[0];

for ( const retiredPath of [
	'polylang-elementor-archive-bridge/modules/loop-card-reuse/bootstrap.php',
	'polylang-elementor-archive-bridge/modules/loop-card-reuse/class-context.php',
	'polylang-elementor-archive-bridge/modules/loop-card-reuse/class-native-skin.php',
	'polylang-elementor-archive-bridge/modules/loop-card-reuse/class-prepared-elements.php',
	'polylang-elementor-archive-bridge/modules/loop-card-reuse/class-prepared-settings.php',
	'polylang-elementor-archive-bridge/modules/loop-card-reuse/class-request-memo.php',
	'polylang-elementor-archive-bridge/modules/loop-carousel/bootstrap.php',
	'polylang-elementor-archive-bridge/modules/loop-carousel/assets/initial-layout.css',
	'tests/loop-card-reuse.php',
	'tests/loop-card-reuse-host-removal.php',
	'tests/loop-card-preparation.php',
	'tests/loop-carousel-initial-display.php',
	'tools/diagnostics/tib-loop-native-router.php',
	'tools/diagnostics/tib-loop-http-comparison.mjs'
] ) {
	assert.equal( fs.existsSync( retiredPath ), false, `Retired Loop owner remains: ${ retiredPath }` );
}
assert.doesNotMatch( plugin, /Template_Integrity_Loop_|modules\/loop-|SETTINGS_(?:GROUP|PAGE)_LOOP|render_loop_settings_page|tib_loop_card_reuse|tib_loop_carousel_initial_display|peab_loop_settings|Loop Rendering/ );
assert.doesNotMatch( currentWordpressReadme, /^= (?:Experimental )?Loop (?:Grid Render Reuse|Carousel Initial Display)/m );

assert.match( plugin, /^ \* Plugin Name: Multilingual Template Integrity for Elementor\r?$/m );
assert.match( plugin, /^ \* Description: Protects multilingual Elementor template integrity, Polylang language links and template editing\.\r?$/m );
assert.match( plugin, /^ \* Version: 1\.17\.4\r?$/m );
assert.match( plugin, /const VERSION\s*=\s*'1\.17\.4';/ );
assert.match(
	plugin,
	/add_options_page\([\s\S]*?esc_html__\( 'Multilingual Template Integrity for Elementor[^']*',[\s\S]*?esc_html__\( 'Multilingual Template',/
);
assert.doesNotMatch( plugin, /add_menu_page\s*\(|admin\.php\?page=/ );
assert.match( plugin, /'settings_page_'/ );
assert.match( plugin, /settings_errors\(\)/ );
assert.match( plugin, /get_admin_page_title\(\)/ );
assert.match( plugin, /'plugin_action_links_' \. plugin_basename\( __FILE__ \)/ );
for ( const [ name, value ] of Object.entries( {
	SETTINGS_PAGE: 'polylang-elementor-archive-bridge',
	SETTINGS_PAGE_TEMPLATE: 'polylang-elementor-archive-bridge-templates',
	SETTINGS_GROUP: 'peab_settings',
	SETTINGS_GROUP_TEMPLATE: 'peab_template_settings'
} ) ) {
	assert.match( plugin, new RegExp( `const ${ name }\\s*=\\s*'${ value }';` ) );
}

assert.equal( publicReadme.split( /\r?\n/ )[0], `# ${ fullName }` );
assert.equal( publicReadmeZhTw.split( /\r?\n/ )[0], `# ${ fullName }` );
assert.equal( wordpressReadme.split( /\r?\n/ )[0], `=== ${ fullName } ===` );
assert.match( publicReadme, new RegExp( tagline.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) ) );
assert.match( publicReadme, /Formerly Polylang Elementor Archive Bridge\./ );
assert.match( publicReadmeZhTw, /保護 Elementor 多語範本完整性、Polylang 語言連結與範本編輯。/ );
assert.match( publicReadmeZhTw, /原名 Polylang Elementor Archive Bridge。/ );
assert.match( publicReadme.replace( /\*\*/g, '' ), /Settings > Multilingual Template/ );
assert.doesNotMatch( publicReadme, /Settings > (?:Template Integrity|Archive Bridge)/ );
assert.match( publicReadmeZhTw, /設定[^\n]*Multilingual Template/ );
assert.doesNotMatch( publicReadmeZhTw, /設定 > (?:Template Integrity|Archive Bridge)/ );
assert.match( publicReadme, /Version `1\.17\.4`/ );
assert.match( publicReadmeZhTw, /`1\.17\.4`/ );
for ( const title of [ 'Multilingual Integrity', 'Template Protection', 'Taxonomy Recovery' ] ) {
	for ( const document of [ publicReadme, publicReadmeZhTw, currentWordpressReadme ] ) {
		assert.ok( document.includes( title ), `Current navigation is missing ${ title }` );
	}
}

assert.match( wordpressReadme, /^Stable tag: 1\.17\.4\r?$/m );
assert.match( wordpressReadme, /= 1\.17\.4 =/ );
assert.match( wordpressReadme, /= 1\.16\.6 =/ );
assert.match( wordpressReadme, /= 1\.16\.5 =/ );
assert.match( wordpressReadme, /= 1\.16\.4 =/ );
assert.match( wordpressReadme, /= 1\.16\.3 =/ );
assert.match( wordpressReadme, /= 1\.16\.1 =/ );
assert.match( wordpressReadme, /= 1\.16\.0 =/ );
assert.match( wordpressReadme, /= 1\.15\.2 =/ );
assert.match( wordpressReadme, /^Tags: elementor, templates, theme builder, polylang, acf\r?$/m );
assert.match( wordpressReadme, /= 1\.14\.0 =/ );
assert.match( wordpressReadme, /= 1\.13\.9 =/ );
assert.match( wordpressReadme, /= 1\.13\.8 =/ );
assert.match( wordpressReadme, /= 1\.13\.7 =/ );
assert.match( wordpressReadme, /= 1\.13\.6 =/ );
assert.match( wordpressReadme, /= 1\.13\.5 =/ );
assert.match( wordpressReadme, /= 1\.13\.4 =/ );
assert.match( wordpressReadme, /= 1\.13\.3 =/ );
assert.match( wordpressReadme, /= 1\.13\.2 =/ );
assert.match( wordpressReadme, /= 1\.13\.1 =/ );
assert.match( wordpressReadme, /= 1\.13\.0 =/ );
assert.match( wordpressReadme, /= 1\.12\.1 =/ );
assert.match( wordpressReadme, /= 1\.12\.0 =/ );
assert.match( wordpressReadme, /= 1\.11\.0 =/ );
assert.match( wordpressReadme, /= 1\.10\.0 =/ );
assert.match( wordpressReadme, /= 1\.9\.0 =/ );
assert.match( wordpressReadme, /= 1\.7\.0 =/ );
assert.match( wordpressReadme, /= 1\.6\.0 =/ );
assert.match( currentWordpressReadme.replace( /\*\*/g, '' ), /Settings > Multilingual Template/ );
assert.doesNotMatch( currentWordpressReadme, /Settings > (?:Template Integrity|Archive Bridge)/ );
assert.match( currentWordpressReadme, /Formerly Polylang Elementor Archive Bridge\./ );
assert.match( wordpressReadme, /Later runtime evidence showed this path was still incomplete\./ );
assert.match( wordpressReadme, /runtime evidence disproved that preview-query hook/ );

assert.match( plugin, /^ \* Text Domain: polylang-elementor-archive-bridge\r?$/m );
assert.match( plugin, /namespace Polylang_Elementor_Archive_Bridge;/ );
assert.match( plugin, /const SETTINGS_PAGE\s*=\s*'polylang-elementor-archive-bridge';/ );
assert.match( plugin, /const SETTINGS_GROUP\s*=\s*'peab_settings';/ );
assert.match( plugin, /const OPTION_CACHE_PROTECTION\s*=\s*'peab_protect_conditions_cache';/ );
assert.match( plugin, /const OPTION_NESTED_LOOP_PROTECTION\s*=\s*'peab_protect_nested_loop_conditions';/ );
assert.match( plugin, /const OPTION_ARCHIVE_ACF_TERM_CORRECTION\s*=\s*'peab_enable_archive_acf_term_correction';/ );
assert.match( plugin, /const OPTION_LANGUAGE_SWITCHER_FALLBACK\s*=\s*'peab_enable_language_switcher_fallback';/ );
assert.match( plugin, /const SETTINGS_SECTION\s*=\s*'peab_conditions_cache';/ );
assert.match( plugin, /const SETTINGS_SECTION_NESTED_LOOP\s*=\s*'peab_nested_loop_conditions';/ );
assert.match( plugin, /const SETTINGS_SECTION_ARCHIVE_ACF\s*=\s*'peab_archive_acf_term_correction';/ );
assert.match( plugin, /const SETTINGS_SECTION_LANGUAGE_SWITCHER\s*=\s*'peab_language_switcher_fallback';/ );
assert.match( plugin, /const ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY\s*=\s*'peab_rebuild_archive_integrity';/ );
assert.match( plugin, /const REBUILD_NONCE_ACTION\s*=\s*'peab_rebuild_archive_integrity';/ );
assert.match( plugin, /const REBUILD_NOTICE_QUERY_ARG\s*=\s*'peab_rebuild_status';/ );
assert.match( plugin, /const REBUILD_TAXONOMIES_FIELD\s*=\s*'peab_recovery_taxonomies';/ );
assert.match( plugin, /const WPFC_DATABASE_FIX_ACTION\s*=\s*'wpfc_db_fix';/ );
assert.match( plugin, /const WPFC_AUTO_CLEANUP_HOOK\s*=\s*'wpfc_db_auto_cleanup';/ );
assert.match( plugin, /const NESTED_LOOP_SCRIPT_HANDLE\s*=\s*'peab-nested-loop-conditions-save-protection';/ );
assert.match( nestedLoopScript, /__peabNestedLoopConditionsGuardBooted/ );
assert.match( nestedLoopScript, /__peabNestedLoopConditionsGuardInstalled/ );
assert.match( nestedLoopScript, /elementor:init\.peabNestedLoopConditions/ );

assert.match(
	plugin,
	/if \( self::is_archive_acf_term_correction_enabled\(\) \) \{[\s\S]*?'elementor\/frontend\/widget\/before_render'[\s\S]*?'elementor\/frontend\/widget\/after_render'[\s\S]*?'acf\/pre_load_post_id'[\s\S]*?\}/
);
assert.match( plugin, /OPTION_ARCHIVE_ACF_TERM_CORRECTION[\s\S]{0,500}?'default'\s*=>\s*1/ );
assert.match( plugin, /add_option\( self::OPTION_ARCHIVE_ACF_TERM_CORRECTION, 1, '', true \)/ );
assert.match( plugin, /class_exists\( '\\Elementor\\Plugin', false \)/ );
assert.match( plugin, /catch \( \\Throwable \$throwable \)/ );
assert.match( plugin, /! is_string\( \$document_type \)/ );
assert.doesNotMatch( plugin, /ELEMENTOR_PRO_VERSION|version_compare\s*\(/ );
assert.doesNotMatch( plugin, /update_option\(\s*self::OPTION_ARCHIVE_ACF_TERM_CORRECTION/ );
assert.match( plugin, /'acf\/pre_load_post_id'[\s\S]*?normalize_archive_term_post_id[\s\S]*?20,[\s\S]*?2/ );
assert.match( plugin, /public static function normalize_archive_term_post_id\( \$preload, \$post_id \)/ );
assert.match( plugin, /preg_match\( '\/\^\[0-9\]\+\$\/D', \$value \)/ );
assert.match( plugin, /'elementor\/frontend\/widget\/before_render'/ );
assert.doesNotMatch( plugin, /'elementor\/template-library\/before_get_source_data'/ );
assert.match( plugin, /'elementor\/frontend\/widget\/after_render'/ );
assert.match( plugin, /null === \$preload/ );
assert.match( plugin, /'loop-item' === \$document\['type'\]/ );
assert.match( plugin, /\$context\['template_id'\] === \$document\['id'\]/ );
assert.match( plugin, /private static \$template_archive_contexts = array\(\);/ );
assert.doesNotMatch( plugin, /'elementor_library' === \$post_id->post_type/ );
assert.doesNotMatch( plugin, /switch_to_query|restore_current_query/ );
assert.doesNotMatch( plugin, /peab_bridge_archive_acf_term_context/ );
assert.match( plugin, /get_option\(\s*self::OPTION_NESTED_LOOP_PROTECTION,\s*0\s*\)/ );
assert.match( plugin, /'elementor\/editor\/after_enqueue_scripts'/ );
assert.match( plugin, /array\(\s*'jquery',\s*'elementor-pro'\s*\)/ );
assert.match( plugin, /plugins_url\(\s*'assets\/js\/nested-loop-conditions-save-protection\.js',\s*__FILE__\s*\)/ );
assert.match(
	plugin,
	/if \( self::is_language_switcher_fallback_enabled\(\) \) \{[\s\S]*?'pll_the_language_link'[\s\S]*?resolve_language_switcher_fallback_url[\s\S]*?20,[\s\S]*?3/
);
assert.match( plugin, /OPTION_LANGUAGE_SWITCHER_FALLBACK[\s\S]{0,500}?'default'\s*=>\s*0/ );
assert.doesNotMatch( plugin, /add_option\(\s*self::OPTION_LANGUAGE_SWITCHER_FALLBACK/ );
assert.match( plugin, /public static function resolve_language_switcher_fallback_url\( \$url, \$language_slug, \$locale \)/ );
assert.match( plugin, /pll_get_term\( \$source_term_id, \$language_slug \)/ );
assert.match( plugin, /pll_get_post\( \$current_post->ID, \$default_slug \)/ );
assert.doesNotMatch( plugin, /add_filter\(\s*'pll_translation_url'/ );
assert.doesNotMatch( plugin, /add_filter\(\s*'pll_hide_archive_translation_url'/ );
assert.doesNotMatch( plugin, /add_action\(\s*'template_redirect'/ );
assert.match( publicReadme, /Polylang Language Switcher Fallback Integrity/ );
assert.match( publicReadmeZhTw, /Polylang 語言選單 Fallback Integrity/ );
assert.match( wordpressReadme, /existing Polylang language-switcher links/ );

const retiredRuntimePath = 'polylang-elementor-archive-bridge/includes/class-shared-mega-menu-widgets.php';
const retiredTestPath = 'tests/shared-mega-menu-widgets.php';
assert.equal( fs.existsSync( retiredRuntimePath ), false );
assert.equal( fs.existsSync( retiredTestPath ), false );
assert.doesNotMatch( plugin, /Shared_Mega_Menu_Widgets|shared_megamenu|Max Mega Menu/ );
assert.doesNotMatch( publicReadme, /^### Multilingual Integrity for Max Mega Menu$/m );
assert.doesNotMatch( publicReadmeZhTw, /^### Multilingual Integrity for Max Mega Menu$/m );
assert.doesNotMatch( currentWordpressReadme, /^= Multilingual Integrity for Max Mega Menu =$/m );
assert.match( plugin, /'admin_post_' \. self::ADMIN_ACTION_REBUILD_ARCHIVE_INTEGRITY/ );
assert.match( plugin, /public static function rebuild_archive_integrity\( \$taxonomies = null \)/ );
assert.match( plugin, /return Integrity_Recovery::run\( \$taxonomies \);/ );
assert.match( plugin, /current_user_can\( 'manage_options' \)/ );
assert.match( plugin, /'POST' !== strtoupper\(/ );
assert.match( plugin, /check_admin_referer\( self::REBUILD_NONCE_ACTION \)/ );
assert.match( plugin, /render_rebuild_tool\(\)/ );
assert.match( plugin, /Rebuild Selected Taxonomy Language Links/ );
assert.match( plugin, /Integrity_Recovery::get_recoverable_taxonomies\(\)/ );
assert.match( plugin, /sanitize_recovery_taxonomy_selection/ );
assert.match( publicReadme, /Rebuild Selected Taxonomy Archive Language Links/ );
assert.match( publicReadmeZhTw, /重建選取的 Taxonomy Archive 多語系連結/ );
assert.match( wordpressReadme, /Rebuild Selected Taxonomy Archive Language Links/ );
assert.doesNotMatch( plugin, /\$wpdb->term_relationships/ );
assert.doesNotMatch( plugin, /wp_set_object_terms\s*\(/ );
assert.doesNotMatch( plugin, /update_post_meta\([\s\S]{0,120}_elementor_conditions/ );
assert.doesNotMatch( plugin, /wpfc_clear_all_cache/ );

assert.match( integrityRecovery, /final class Integrity_Recovery/ );
assert.match( integrityRecovery, /public static function get_recoverable_taxonomies\(\)/ );
assert.match( integrityRecovery, /get_taxonomies\( array\( 'public' => true \), 'objects' \)/ );
assert.match( integrityRecovery, /object_tt\.taxonomy IN/ );
assert.match( integrityRecovery, /'taxonomy_results'/ );
assert.match( integrityRecovery, /peab_recovery_shared_term_identity/ );
assert.match( integrityRecovery, /SELECT GET_LOCK\(%s, 0\)/ );
assert.match( integrityRecovery, /START TRANSACTION/ );
assert.match( integrityRecovery, /INSERT INTO \{\$table\} \(object_id, term_taxonomy_id, term_order\)/ );
assert.match( integrityRecovery, /DELETE FROM \{\$table\} WHERE \(object_id, term_taxonomy_id\) IN/ );
assert.match( integrityRecovery, /ROLLBACK/ );
assert.match( integrityRecovery, /COMMIT/ );
assert.match( integrityRecovery, /allowed_classes' => false/ );
assert.match( integrityRecovery, /const MAX_GROUP_DESCRIPTION_BYTES\s*=\s*262144/ );
assert.match( integrityRecovery, /const MAX_MEMBERSHIP_EDGES\s*=\s*250000/ );
assert.match( integrityRecovery, /const MAX_COMPONENT_MEMBERSHIP_EDGES\s*=\s*25000/ );
assert.match( integrityRecovery, /const WRITE_BATCH_SIZE\s*=\s*200/ );
assert.match( integrityRecovery, /'structural_closure'/ );
assert.match( integrityRecovery, /'shadowed_orphan_group_ids'/ );
assert.match( integrityRecovery, /hash_init\( 'sha256' \)/ );
assert.doesNotMatch( integrityRecovery, /dominant_count|full_groups|only_singleton_alternatives/ );
assert.doesNotMatch( integrityRecovery, /INSERT IGNORE/i );
assert.doesNotMatch( integrityRecovery, /get_posts|WP_Query|post_parent|term_taxonomy\.parent/ );
assert.doesNotMatch( integrityRecovery, /UPDATE\s+/i );
assert.doesNotMatch( integrityRecovery, /Conditions_Cache|_elementor_conditions|wpfc_clear_all_cache/ );
assert.match( plugin, /'wp_ajax_' \. self::WPFC_DATABASE_FIX_ACTION/ );
assert.match( plugin, /block_unsafe_wpfc_database_cleanup/ );
assert.match( plugin, /remove_action\( self::WPFC_AUTO_CLEANUP_HOOK, 'execute_auto_cleanup', 10 \)/ );

process.stdout.write( 'All plugin contract checks passed.\n' );

assert.doesNotMatch( plugin, /add_submenu_page\s*\(|render_template_settings_page|render_recovery_page|SETTINGS_PAGE_RECOVERY/ );
