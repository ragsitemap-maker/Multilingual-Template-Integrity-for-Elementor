<?php
/** Verify bounded, transactional, structure-only selected-taxonomy recovery. */

define( 'ABSPATH', __DIR__ );
define( 'ARRAY_A', 'ARRAY_A' );

$test_state = array(
	'cache_deletes'     => array(),
	'terms_last_changed'=> 0,
	'recounts'          => array(),
	'cache_primes'      => 0,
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
}

function __( $text, $domain ) {
	unset( $domain );
	return $text;
}

function is_wp_error( $value ) {
	return $value instanceof WP_Error;
}

function pll_is_translated_taxonomy( $taxonomy ) {
	return in_array( $taxonomy, array( 'category', 'product_cat' ), true );
}

function get_taxonomies( $args = array(), $output = 'names' ) {
	unset( $args );
	$objects = array(
		'category'    => (object) array( 'public' => true, 'labels' => (object) array( 'name' => 'Categories' ) ),
		'product_cat' => (object) array( 'public' => true, 'labels' => (object) array( 'name' => 'Product categories' ) ),
	);
	return 'objects' === $output ? $objects : array_keys( $objects );
}

function PLL() {
	global $wpdb;
	$languages = array();
	foreach ( $wpdb->languages as $slug => $tt_id ) {
		$languages[] = (object) array( 'slug' => $slug, 'tl_term_taxonomy_id' => $tt_id );
	}
	return (object) array( 'model' => new class( $languages ) {
		private $languages;
		public function __construct( $languages ) {
			$this->languages = $languages;
		}
		public function get_languages_list() {
			return $this->languages;
		}
	} );
}

function pll_get_term_language( $term_id ) {
	global $wpdb;
	$tt_id = $wpdb->relationship_for( $term_id, 'term_language' );
	return $tt_id ? array_search( $tt_id, $wpdb->languages, true ) : false;
}

function pll_get_term_translations( $term_id ) {
	global $wpdb;
	$group_id = $wpdb->relationship_for( $term_id, 'term_translations' );
	if ( ! $group_id || ! isset( $wpdb->groups[ $group_id ] ) ) {
		return false;
	}
	foreach ( $wpdb->groups[ $group_id ] as $language => $member_id ) {
		if ( pll_get_term_language( $member_id ) !== $language ) {
			return false;
		}
	}
	return $wpdb->groups[ $group_id ];
}

function get_terms( $args ) {
	global $test_state;
	++$test_state['cache_primes'];
	return $args['include'];
}

function wp_cache_delete( $object_id, $group ) {
	global $test_state;
	$test_state['cache_deletes'][] = compact( 'object_id', 'group' );
	return true;
}

function wp_cache_set_terms_last_changed() {
	global $test_state;
	++$test_state['terms_last_changed'];
}

function wp_update_term_count_now( $term_taxonomy_ids, $taxonomy ) {
	global $test_state;
	$test_state['recounts'][] = compact( 'term_taxonomy_ids', 'taxonomy' );
	return true;
}

final class Test_WPDB {
	public $prefix             = 'wp_';
	public $terms              = 'wp_terms';
	public $term_taxonomy      = 'wp_term_taxonomy';
	public $term_relationships = 'wp_term_relationships';
	public $engine             = 'InnoDB';
	public $languages          = array();
	public $categories         = array();
	public $product_categories = array();
	public $groups             = array();
	public $extra_group_rows   = array();
	public $relationships      = array();
	public $sql_count          = 0;
	public $read_count         = 0;
	public $insert_batches     = 0;
	public $delete_batches     = 0;
	public $fail_insert_batch  = 0;
	public $relationship_revision = 0;
	public $transaction_elapsed = 0.0;
	private $snapshot          = null;
	private $transaction_started = 0.0;
	private $relationship_cache_revision = -1;
	private $relationship_cache = array();
	private $term_taxonomy_map = null;

	public static function small() {
		$db = new self();
		$db->languages = array( 'en' => 9001, 'zh' => 9002, 'de' => 9003, 'fr' => 9004 );
		$db->categories = array( 10, 20, 30 );
		$db->groups = array(
			100 => array( 'de' => 30, 'en' => 10, 'zh' => 20 ),
			103 => array( 'en' => 10 ),
		);
		$db->relationships = array(
			array( 'object_id' => 10, 'term_taxonomy_id' => 9001, 'taxonomy' => 'term_language' ),
			array( 'object_id' => 10, 'term_taxonomy_id' => 103, 'taxonomy' => 'term_translations' ),
			array( 'object_id' => 20, 'term_taxonomy_id' => 9002, 'taxonomy' => 'term_language' ),
			array( 'object_id' => 20, 'term_taxonomy_id' => 100, 'taxonomy' => 'term_translations' ),
		);
		return $db;
	}

	public static function ambiguous() {
		$db = new self();
		$db->languages  = array( 'en' => 9001, 'zh' => 9002 );
		$db->categories = array( 1, 2, 3 );
		$db->groups = array(
			100 => array( 'en' => 1, 'zh' => 2 ),
			101 => array( 'en' => 2, 'zh' => 3 ),
			102 => array( 'en' => 3, 'zh' => 1 ),
		);
		return $db;
	}

	public static function multiple_taxonomies() {
		$db = new self();
		$db->languages          = array( 'en' => 9001, 'zh' => 9002 );
		$db->categories         = array( 10, 20 );
		$db->product_categories = array( 110, 120 );
		$db->groups             = array(
			100 => array( 'en' => 10, 'zh' => 20 ),
			200 => array( 'en' => 110, 'zh' => 120 ),
		);
		$db->relationships = array(
			array( 'object_id' => 10, 'term_taxonomy_id' => 9001, 'taxonomy' => 'term_language' ),
			array( 'object_id' => 10, 'term_taxonomy_id' => 100, 'taxonomy' => 'term_translations' ),
			array( 'object_id' => 110, 'term_taxonomy_id' => 9001, 'taxonomy' => 'term_language' ),
		);
		return $db;
	}

	public function taxonomy_for_term( $term_id ) {
		if ( null === $this->term_taxonomy_map ) {
			$this->term_taxonomy_map = array();
			foreach ( $this->categories as $category_id ) {
				$this->term_taxonomy_map[ (int) $category_id ] = 'category';
			}
			foreach ( $this->product_categories as $product_category_id ) {
				$this->term_taxonomy_map[ (int) $product_category_id ] = isset( $this->term_taxonomy_map[ (int) $product_category_id ] ) ? 'shared' : 'product_cat';
			}
		}
		return isset( $this->term_taxonomy_map[ (int) $term_id ] ) ? $this->term_taxonomy_map[ (int) $term_id ] : '';
	}

	public static function large_site_scale() {
		$db = new self();
		for ( $i = 1; $i <= 13; ++$i ) {
			$db->languages[ sprintf( 'l%02d', $i ) ] = 9000 + $i;
		}
		$db->categories = range( 1, 924 );
		$term_id = 1;
		for ( $group_index = 0; $group_index < 7; ++$group_index ) {
			$members = array();
			for ( $language_index = 1; $language_index <= 13; ++$language_index ) {
				$members[ sprintf( 'l%02d', $language_index ) ] = $term_id++;
			}
			$db->groups[ 1000 + $group_index ] = $members;
		}
		for ( $overlap = 1; $overlap <= 17; ++$overlap ) {
			$group_index    = ( $overlap - 1 ) % 7;
			$language_index = (int) floor( ( $overlap - 1 ) / 7 ) + 1;
			$overlap_term   = ( $group_index * 13 ) + $language_index;
			$db->groups[ 2000 + $overlap ] = array( sprintf( 'l%02d', $language_index ) => $overlap_term );
		}
		while ( $term_id <= 924 ) {
			$db->groups[ 3000 + $term_id ] = array( 'l01' => $term_id );
			++$term_id;
		}
		for ( $correct_term = 1; $correct_term <= 41; ++$correct_term ) {
			$language_index = ( ( $correct_term - 1 ) % 13 ) + 1;
			$group_index    = (int) floor( ( $correct_term - 1 ) / 13 );
			$db->relationships[] = array( 'object_id' => $correct_term, 'term_taxonomy_id' => 9000 + $language_index, 'taxonomy' => 'term_language' );
			$db->relationships[] = array( 'object_id' => $correct_term, 'term_taxonomy_id' => 1000 + $group_index, 'taxonomy' => 'term_translations' );
		}
		for ( $wrong_term = 42; $wrong_term <= 45; ++$wrong_term ) {
			$db->relationships[] = array( 'object_id' => $wrong_term, 'term_taxonomy_id' => 2001 + ( $wrong_term - 42 ), 'taxonomy' => 'term_translations' );
		}
		return $db;
	}

	public static function linear_scale( $category_count ) {
		$db = new self();
		for ( $i = 1; $i <= 13; ++$i ) {
			$db->languages[ sprintf( 'l%02d', $i ) ] = 9000 + $i;
		}
		$db->categories = range( 1, $category_count );
		$group_id = 1000;
		for ( $first_term = 1; $first_term <= $category_count; $first_term += 13 ) {
			$members = array();
			for ( $offset = 0; $offset < 13 && $first_term + $offset <= $category_count; ++$offset ) {
				$members[ sprintf( 'l%02d', $offset + 1 ) ] = $first_term + $offset;
			}
			$db->groups[ $group_id++ ] = $members;
		}
		return $db;
	}

	public function relationship_for( $term_id, $taxonomy ) {
		if ( $this->relationship_cache_revision !== $this->relationship_revision ) {
			$this->relationship_cache = array();
			foreach ( $this->relationships as $edge ) {
				$this->relationship_cache[ (int) $edge['object_id'] ][ $edge['taxonomy'] ] = (int) $edge['term_taxonomy_id'];
			}
			$this->relationship_cache_revision = $this->relationship_revision;
		}
		return isset( $this->relationship_cache[ (int) $term_id ][ $taxonomy ] ) ? $this->relationship_cache[ (int) $term_id ][ $taxonomy ] : 0;
	}

	public function prepare( $query ) {
		$args = func_get_args();
		array_shift( $args );
		$index = 0;
		return preg_replace_callback(
			'/%[ds]/',
			function ( $match ) use ( $args, &$index ) {
				$value = $args[ $index++ ];
				return '%d' === $match[0] ? (string) (int) $value : "'" . str_replace( "'", "''", (string) $value ) . "'";
			},
			$query
		);
	}

	public function get_var( $query ) {
		++$this->sql_count;
		if ( false !== strpos( $query, 'GET_LOCK' ) || false !== strpos( $query, 'RELEASE_LOCK' ) ) {
			return '1';
		}
		return null;
	}

	public function get_row( $query, $output ) {
		unset( $query, $output );
		++$this->sql_count;
		return array( 'Engine' => $this->engine );
	}

	public function get_results( $query, $output ) {
		unset( $output );
		++$this->sql_count;
		++$this->read_count;

		if ( false !== strpos( $query, 'SELECT t.slug, tt.term_taxonomy_id' ) ) {
			$rows = array();
			foreach ( $this->languages as $slug => $tt_id ) {
				$rows[] = array( 'slug' => 'pll_' . $slug, 'term_taxonomy_id' => (string) $tt_id );
			}
			return $rows;
		}
		if ( false !== strpos( $query, 'SELECT tt.term_id, tt.term_taxonomy_id, tt.description' ) ) {
			$rows = array();
			foreach ( $this->groups as $group_id => $members ) {
				$rows[] = array( 'term_id' => (string) ( 500000 + $group_id ), 'term_taxonomy_id' => (string) $group_id, 'description' => serialize( $members ) );
			}
			return array_merge( $rows, $this->extra_group_rows );
		}
		if ( false !== strpos( $query, 'SELECT tt.term_id, tt.term_taxonomy_id, tt.taxonomy' ) ) {
			$rows = array();
			foreach ( array( 'category' => $this->categories, 'product_cat' => $this->product_categories ) as $taxonomy => $term_ids ) {
				if ( false === strpos( $query, "'{$taxonomy}'" ) ) {
					continue;
				}
				foreach ( $term_ids as $term_id ) {
					$rows[] = array( 'term_id' => (string) $term_id, 'term_taxonomy_id' => (string) $term_id, 'taxonomy' => $taxonomy );
				}
			}
			return $rows;
		}
		if ( false !== strpos( $query, "taxonomy IN ('term_language', 'term_translations')" ) ) {
			$rows = array();
			foreach ( $this->relationships as $relationship ) {
				$row = $relationship;
				if ( false !== strpos( $query, 'object_tt.taxonomy AS object_taxonomy' ) ) {
					$object_taxonomy = $this->taxonomy_for_term( $row['object_id'] );
					if ( ! $object_taxonomy || false === strpos( $query, "'{$object_taxonomy}'" ) ) {
						continue;
					}
					$row['object_taxonomy'] = $object_taxonomy;
				}
				$rows[] = $row;
			}
			if ( preg_match( '/object_id IN \(([^)]+)\)/', $query, $matches ) ) {
				$ids = array_fill_keys( array_map( 'intval', explode( ',', $matches[1] ) ), true );
				$rows = array_values( array_filter( $rows, function ( $row ) use ( $ids ) { return isset( $ids[ (int) $row['object_id'] ] ); } ) );
			}
			usort( $rows, function ( $left, $right ) {
				return array( (int) $left['object_id'], (int) $left['term_taxonomy_id'] ) <=> array( (int) $right['object_id'], (int) $right['term_taxonomy_id'] );
			} );
			return $rows;
		}
		return null;
	}

	public function query( $query ) {
		++$this->sql_count;
		if ( 'START TRANSACTION' === $query ) {
			$this->snapshot = $this->relationships;
			$this->transaction_started = microtime( true );
			return true;
		}
		if ( 'ROLLBACK' === $query ) {
			if ( is_array( $this->snapshot ) ) {
				$this->relationships = $this->snapshot;
			}
			$this->snapshot = null;
			++$this->relationship_revision;
			return true;
		}
		if ( 'COMMIT' === $query ) {
			$this->snapshot = null;
			$this->transaction_elapsed = microtime( true ) - $this->transaction_started;
			return true;
		}
		if ( 0 === strpos( $query, 'DELETE FROM `wp_term_relationships`' ) ) {
			++$this->delete_batches;
			preg_match_all( '/\(([0-9]+),\s*([0-9]+)\)/', $query, $matches, PREG_SET_ORDER );
			$affected = 0;
			foreach ( $matches as $pair ) {
				foreach ( $this->relationships as $index => $relationship ) {
					if ( (int) $relationship['object_id'] === (int) $pair[1] && (int) $relationship['term_taxonomy_id'] === (int) $pair[2] ) {
						array_splice( $this->relationships, $index, 1 );
						++$affected;
						break;
					}
				}
			}
			++$this->relationship_revision;
			return $affected;
		}
		if ( 0 === strpos( $query, 'INSERT INTO `wp_term_relationships`' ) ) {
			++$this->insert_batches;
			if ( 0 < $this->fail_insert_batch && $this->insert_batches === $this->fail_insert_batch ) {
				return false;
			}
			preg_match_all( '/\(([0-9]+),\s*([0-9]+),\s*0\)/', $query, $matches, PREG_SET_ORDER );
			foreach ( $matches as $triple ) {
				$tt_id = (int) $triple[2];
				$this->relationships[] = array(
					'object_id'        => (int) $triple[1],
					'term_taxonomy_id' => $tt_id,
					'taxonomy'         => in_array( $tt_id, $this->languages, true ) ? 'term_language' : 'term_translations',
				);
			}
			++$this->relationship_revision;
			return count( $matches );
		}
		return false;
	}
}

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: {$message}\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

require dirname( __DIR__ ) . '/polylang-elementor-archive-bridge/includes/class-integrity-recovery.php';

use Polylang_Elementor_Archive_Bridge\Integrity_Recovery;

$wpdb = Test_WPDB::small();
$plan = Integrity_Recovery::analyze( $wpdb );
assert_same( false, is_wp_error( $plan ), 'valid evidence produces a recovery plan' );
assert_same( 4, $wpdb->read_count, 'analysis uses exactly four bulk reads' );
assert_same( 3, $plan['missing_count'], 'only exact missing category edges enter the write set' );
assert_same( 1, $plan['remove_count'], 'the shadowed singleton relationship is replaced' );
assert_same( 3, $plan['correct_count'], 'existing correct edges remain classified as correct' );
assert_same( array( 'unique_mapping' => 2, 'structural_closure' => 1 ), $plan['tier_counts'], 'overlap is resolved by a forced structural closure' );
assert_same( array( 103 ), $plan['shadowed_candidate_group_ids'], 'the losing singleton is marked as shadowed' );
assert_same( array(), $plan['shadowed_orphan_group_ids'], 'a still-linked shadowed group is not yet called orphaned' );
assert_same( 3, $plan['recoverable_term_count'], 'a partial-language group is valid without a full-language heuristic' );
assert_same( array( 'category' ), $plan['taxonomies'], 'no-argument analysis preserves the category-only compatibility contract' );
assert_same( 3, $plan['taxonomy_results']['category']['term_count'], 'category compatibility result is derived from the taxonomy aggregate' );

$wpdb = Test_WPDB::multiple_taxonomies();
$multi_plan = Integrity_Recovery::analyze( $wpdb, array( 'product_cat', 'category' ) );
assert_same( false, is_wp_error( $multi_plan ), 'multiple selected taxonomies share one recovery plan' );
assert_same( 4, $wpdb->read_count, 'multiple taxonomies still use exactly four bulk reads' );
assert_same( array( 'category', 'product_cat' ), $multi_plan['taxonomies'], 'selected taxonomies are normalized deterministically' );
assert_same( 4, $multi_plan['recoverable_term_count'], 'all selected taxonomy terms are resolved in one graph pass' );
assert_same( 2, $multi_plan['taxonomy_results']['category']['recoverable_term_count'], 'category receives an isolated aggregate' );
assert_same( 2, $multi_plan['taxonomy_results']['product_cat']['recoverable_term_count'], 'product taxonomy receives an isolated aggregate' );
assert_same( 5, $multi_plan['missing_count'], 'multi-taxonomy plan computes one exact combined write set' );

$wpdb = Test_WPDB::multiple_taxonomies();
$category_before = array_values( array_filter( $wpdb->relationships, function ( $edge ) use ( $wpdb ) {
	return 'category' === $wpdb->taxonomy_for_term( $edge['object_id'] );
} ) );
$product_only = Integrity_Recovery::run( array( 'product_cat' ) );
assert_same( 'restored', $product_only['status'], 'one explicitly selected non-category taxonomy can be restored' );
$category_after = array_values( array_filter( $wpdb->relationships, function ( $edge ) use ( $wpdb ) {
	return 'category' === $wpdb->taxonomy_for_term( $edge['object_id'] );
} ) );
assert_same( $category_before, $category_after, 'unselected taxonomy relationships remain untouched' );
assert_same( array( 'product_cat' ), $product_only['taxonomies'], 'result identifies the exact selected taxonomy' );

$wpdb = Test_WPDB::multiple_taxonomies();
$wpdb->groups = array( 300 => array( 'en' => 10, 'zh' => 120 ) );
$cross_taxonomy = Integrity_Recovery::analyze( $wpdb, array( 'category', 'product_cat' ) );
assert_same( 1, $cross_taxonomy['stale_count'], 'a translation group spanning selected taxonomies is rejected' );
assert_same( 0, $cross_taxonomy['recoverable_term_count'], 'cross-taxonomy evidence is never guessed' );
assert_same( 'invalid_selected_taxonomy_group', $cross_taxonomy['issues'][0]['reason'], 'cross-taxonomy evidence has a specific audit reason' );

$wpdb = Test_WPDB::multiple_taxonomies();
$wpdb->product_categories = array( 10, 120 );
$shared_identity = Integrity_Recovery::analyze( $wpdb, array( 'category', 'product_cat' ) );
assert_same( true, is_wp_error( $shared_identity ), 'a shared term identity blocks the whole selected run' );
assert_same( 'peab_recovery_shared_term_identity', $shared_identity->get_error_code(), 'shared term identity uses the safe blocking code' );

$invalid_selection = Integrity_Recovery::analyze( Test_WPDB::small(), array( 'post_tag' ) );
assert_same( true, is_wp_error( $invalid_selection ), 'an unavailable taxonomy selection is rejected before evidence reads' );
assert_same( 'peab_recovery_invalid_taxonomy_selection', $invalid_selection->get_error_code(), 'invalid selection uses the strict selection error' );

$wpdb = Test_WPDB::small();
$test_state['cache_deletes']      = array();
$test_state['terms_last_changed'] = 0;
$test_state['recounts']           = array();
$test_state['cache_primes']       = 0;
$result = Integrity_Recovery::run();
assert_same( false, is_wp_error( $result ), 'recoverable edges commit successfully' );
assert_same( 'restored', $result['status'], 'all selected category relationships are reconciled' );
assert_same( 3, $result['inserted_count'], 'the transaction inserts exactly the missing set' );
assert_same( 1, $result['removed_count'], 'the transaction removes exactly the disproven edge' );
assert_same( array( 103 ), $result['shadowed_orphan_group_ids'], 'post-write zero-edge validation reports the orphan singleton' );
assert_same( 3, $result['verified_category_count'], 'public Polylang APIs verify every selected category' );
assert_same( 6, count( $wpdb->relationships ), 'every selected category has one language and one group edge' );
assert_same( 16, $wpdb->sql_count, 'write run stays at the exact 14 plus two batch-query bound' );
assert_same( 4, count( $test_state['cache_deletes'] ), 'only changed relationship caches are invalidated' );
assert_same( 1, $test_state['terms_last_changed'], 'successful repair advances term cache generation once' );
assert_same( 2, count( $test_state['recounts'] ), 'only touched Polylang taxonomies are recounted' );

$before_sql = $wpdb->sql_count;
$second = Integrity_Recovery::run();
assert_same( 'unchanged', $second['status'], 'idempotent rerun reports unchanged' );
assert_same( 0, $second['inserted_count'], 'idempotent rerun inserts nothing' );
assert_same( 0, $second['removed_count'], 'idempotent rerun removes nothing' );
assert_same( 4, $wpdb->sql_count - $before_sql, 'idempotent analysis performs only four bulk reads' );
assert_same( 1, $test_state['terms_last_changed'], 'idempotent rerun performs no cache generation write' );

$wpdb = Test_WPDB::small();
$wpdb->fail_insert_batch = 1;
$before = $wpdb->relationships;
$failed = Integrity_Recovery::run();
assert_same( true, is_wp_error( $failed ), 'injected batch insert failure returns an error' );
assert_same( 'peab_recovery_insert_failed', $failed->get_error_code(), 'batch failure uses the exact error code' );
assert_same( $before, $wpdb->relationships, 'transaction rollback prevents partial repair' );

$wpdb = Test_WPDB::small();
$wpdb->engine = 'MyISAM';
$blocked = Integrity_Recovery::run();
assert_same( true, is_wp_error( $blocked ), 'non-transactional storage blocks recovery' );
assert_same( 'peab_recovery_non_transactional', $blocked->get_error_code(), 'non-transactional storage fails before writes' );
assert_same( 0, $wpdb->insert_batches, 'non-transactional storage performs zero inserts' );

$wpdb = Test_WPDB::ambiguous();
$ambiguous = Integrity_Recovery::analyze( $wpdb );
assert_same( 0, $ambiguous['recoverable_term_count'], 'a branch-only component is not guessed' );
assert_same( 3, $ambiguous['conflict_count'], 'the whole unresolved component is counted once by term' );
assert_same( 0, $ambiguous['missing_count'], 'ambiguous categories never enter the write set' );
assert_same( 0, $ambiguous['remove_count'], 'ambiguous categories never schedule destructive replacement' );
$unchanged = Integrity_Recovery::run();
assert_same( 'partial', $unchanged['status'], 'unresolved categories cannot be reported as restored' );
assert_same( 0, count( $wpdb->relationships ), 'ambiguous groups are zero-write' );

$wpdb = Test_WPDB::small();
$wpdb->extra_group_rows[] = array( 'term_id' => '999999', 'term_taxonomy_id' => '999', 'description' => str_repeat( 'x', 262145 ) );
$oversized = Integrity_Recovery::analyze( $wpdb );
assert_same( 1, $oversized['stale_count'], 'oversized serialized descriptions are rejected before decoding' );

$wpdb = Test_WPDB::large_site_scale();
$started = microtime( true );
$large = Integrity_Recovery::run();
$elapsed = microtime( true ) - $started;
assert_same( false, is_wp_error( $large ), '924-category fixture completes successfully' );
assert_same( 'restored', $large['status'], '924-category fixture is fully restored' );
assert_same( 924, $large['recoverable_term_count'], 'all 924 category terms are selected structurally' );
assert_same( 17, $large['tier_counts']['structural_closure'], 'all 17 known overlap terms use structural closure' );
assert_same( 17, count( $large['shadowed_orphan_group_ids'] ), 'all 17 losing singleton groups are reported and retained' );
assert_same( 1766, $large['inserted_count'], 'large fixture inserts the known missing relationship set' );
assert_same( 4, $large['removed_count'], 'large fixture removes the four disproven relationships' );
assert_same( 9, $wpdb->insert_batches, '1766 inserts are split into batches of at most 200' );
assert_same( 1, $wpdb->delete_batches, 'four exact removals use one bounded batch' );
assert_same( 24, $wpdb->sql_count, '924-category write run meets the 24-statement bound' );
assert_same( true, $wpdb->transaction_elapsed < 3.0, '924-category transaction completes within three seconds' );
assert_same( true, $elapsed < 10.0, '924-category fixture completes within the ten-second run budget' );

$wpdb = Test_WPDB::linear_scale( 5000 );
$started = microtime( true );
$five_thousand = Integrity_Recovery::analyze( $wpdb );
$five_thousand_elapsed = microtime( true ) - $started;
assert_same( 5000, $five_thousand['recoverable_term_count'], '5,000-category linear profile selects every term' );
unset( $five_thousand, $wpdb );
gc_collect_cycles();

$memory_before = memory_get_usage( true );
$wpdb = Test_WPDB::linear_scale( 10000 );
$started = microtime( true );
$ten_thousand = Integrity_Recovery::analyze( $wpdb );
$ten_thousand_elapsed = microtime( true ) - $started;
$analysis_memory = memory_get_usage( true ) - $memory_before;
assert_same( 10000, $ten_thousand['recoverable_term_count'], '10,000-category linear profile selects every term' );
assert_same( true, $ten_thousand_elapsed < 10.0, '10,000-category analysis completes within ten seconds' );
assert_same( true, $ten_thousand_elapsed <= max( 0.05, $five_thousand_elapsed ) * 2.5, 'doubling the linear profile stays within 2.5x analysis time' );
assert_same( true, $analysis_memory < 128 * 1024 * 1024, '10,000-category analysis stays within 128 MiB additional memory' );
unset( $ten_thousand, $wpdb );
gc_collect_cycles();

$memory_before = memory_get_usage( true );
$wpdb = Test_WPDB::linear_scale( 10000 );
$started = microtime( true );
$ten_thousand_run = Integrity_Recovery::run();
$ten_thousand_run_elapsed = microtime( true ) - $started;
$run_memory = memory_get_usage( true ) - $memory_before;
assert_same( false, is_wp_error( $ten_thousand_run ), '10,000-category request completes successfully' );
assert_same( 10000, $ten_thousand_run['verified_category_count'], '10,000-category request verifies every public API result' );
assert_same( true, $wpdb->transaction_elapsed < 10.0, '10,000-category transaction completes within ten seconds' );
assert_same( true, $ten_thousand_run_elapsed < 30.0, '10,000-category request completes within thirty seconds' );
assert_same( true, $run_memory < 128 * 1024 * 1024, '10,000-category request stays within 128 MiB additional memory' );

echo "All integrity recovery checks passed.\n";
