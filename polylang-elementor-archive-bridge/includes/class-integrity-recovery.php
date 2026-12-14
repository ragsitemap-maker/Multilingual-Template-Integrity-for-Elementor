<?php
/**
 * Rebuild taxonomy Archive language links from current-site Polylang authority.
 *
 * @package Polylang_Elementor_Archive_Bridge
 */

namespace Polylang_Elementor_Archive_Bridge;

defined( 'ABSPATH' ) || exit;

/**
 * Builds selected taxonomy graphs and transactionally reconciles exact edges.
 */
final class Integrity_Recovery {

	const LANGUAGE_TAXONOMY              = 'term_language';
	const TRANSLATION_TAXONOMY           = 'term_translations';
	const MAX_GROUP_DESCRIPTION_BYTES    = 262144;
	const MAX_MEMBERSHIP_EDGES           = 250000;
	const MAX_COMPONENT_MEMBERSHIP_EDGES = 25000;
	const WRITE_BATCH_SIZE                = 200;

	/**
	 * Discover public taxonomies currently translated by Polylang.
	 *
	 * @return array<string, string> Taxonomy name to display label.
	 */
	public static function get_recoverable_taxonomies() {
		if ( ! function_exists( 'get_taxonomies' ) || ! function_exists( 'pll_is_translated_taxonomy' ) ) {
			return array();
		}

		$registered = get_taxonomies( array( 'public' => true ), 'objects' );
		if ( ! is_array( $registered ) ) {
			return array();
		}

		$recoverable = array();
		foreach ( $registered as $taxonomy_name => $taxonomy ) {
			if ( ! is_string( $taxonomy_name ) || ! preg_match( '/^[a-z0-9_-]{1,32}$/D', $taxonomy_name ) || ! is_object( $taxonomy ) || empty( $taxonomy->public ) ) {
				continue;
			}
			try {
				if ( ! pll_is_translated_taxonomy( $taxonomy_name ) ) {
					continue;
				}
			} catch ( \Throwable $throwable ) {
				continue;
			}

			$label = isset( $taxonomy->labels->name ) && is_string( $taxonomy->labels->name ) && '' !== trim( $taxonomy->labels->name )
				? $taxonomy->labels->name
				: $taxonomy_name;
			$recoverable[ $taxonomy_name ] = $label;
		}

		ksort( $recoverable );
		return $recoverable;
	}

	/**
	 * Rebuild every selected term relationship supported by a forced structural mapping.
	 *
	 * Terms, group descriptions, posts, parent links, and Elementor data are never
	 * rewritten. Existing relationship rows are evidence to reconcile, not evidence
	 * for choosing a translation group.
	 *
	 * @param array<int, string>|null $taxonomies Selected taxonomy names; null preserves the category-only contract.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function run( $taxonomies = null ) {
		global $wpdb;

		if ( ! self::runtime_is_available( $wpdb ) ) {
			return new \WP_Error(
				'peab_recovery_unavailable',
				__( 'Polylang or a required WordPress database API is unavailable.', 'polylang-elementor-archive-bridge' )
			);
		}

		$taxonomies = self::normalize_selected_taxonomies( $taxonomies );
		if ( is_wp_error( $taxonomies ) ) {
			return $taxonomies;
		}

		$plan = self::analyze( $wpdb, $taxonomies );
		if ( is_wp_error( $plan ) ) {
			return $plan;
		}

		if ( 0 === $plan['missing_count'] && 0 === $plan['remove_count'] ) {
			$result = self::result_from_plan( $plan, 0, 0 );
			self::prime_selected_term_cache( $plan );
			self::verify_polylang_term_apis( $plan, $result );
			return $result;
		}

		$lock_name        = 'peab_integrity_' . substr( hash( 'sha256', (string) $wpdb->prefix ), 0, 24 );
		$lock_held        = false;
		$transaction_open = false;
		$locked           = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', $lock_name ) );

		if ( '1' !== (string) $locked ) {
			return new \WP_Error(
				'peab_recovery_locked',
				__( 'Another integrity recovery is already running.', 'polylang-elementor-archive-bridge' )
			);
		}

		$lock_held = true;

		try {
			if ( ! self::supports_transactions( $wpdb ) ) {
				return new \WP_Error(
					'peab_recovery_non_transactional',
					__( 'The term relationship table does not support transactional recovery.', 'polylang-elementor-archive-bridge' )
				);
			}

			if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
				return new \WP_Error(
					'peab_recovery_transaction_failed',
					__( 'The integrity recovery transaction could not be started.', 'polylang-elementor-archive-bridge' )
				);
			}

			$transaction_open = true;
			$locked_plan      = self::analyze( $wpdb, $taxonomies );

			if (
				is_wp_error( $locked_plan )
				|| $locked_plan['fingerprint'] !== $plan['fingerprint']
				|| $locked_plan['selected'] !== $plan['selected']
				|| $locked_plan['resolution_tiers'] !== $plan['resolution_tiers']
				|| $locked_plan['shadowed_candidate_group_ids'] !== $plan['shadowed_candidate_group_ids']
			) {
				self::rollback( $wpdb, $transaction_open );
				return new \WP_Error(
					'peab_recovery_stale_snapshot',
					__( 'Polylang relationship data changed during recovery. Nothing was committed.', 'polylang-elementor-archive-bridge' )
				);
			}

			$table = self::quoted_table( $wpdb->term_relationships );
			if ( '' === $table ) {
				self::rollback( $wpdb, $transaction_open );
				return new \WP_Error( 'peab_recovery_invalid_table', __( 'The WordPress term relationship table name is invalid.', 'polylang-elementor-archive-bridge' ) );
			}

			$removed = self::delete_edges_in_batches( $wpdb, $table, $locked_plan['remove_edges'] );
			if ( is_wp_error( $removed ) ) {
				self::rollback( $wpdb, $transaction_open );
				return $removed;
			}

			$inserted = self::insert_edges_in_batches( $wpdb, $table, $locked_plan['missing_edges'] );
			if ( is_wp_error( $inserted ) ) {
				self::rollback( $wpdb, $transaction_open );
				return $inserted;
			}

			$verified = self::verify_relationship_rows( $wpdb, $locked_plan );
			if ( is_wp_error( $verified ) ) {
				self::rollback( $wpdb, $transaction_open );
				return $verified;
			}

			if ( false === $wpdb->query( 'COMMIT' ) ) {
				self::rollback( $wpdb, $transaction_open );
				return new \WP_Error(
					'peab_recovery_commit_failed',
					__( 'The integrity recovery transaction could not be committed.', 'polylang-elementor-archive-bridge' )
				);
			}

			$transaction_open = false;
			self::refresh_touched_relationship_state( array_merge( $locked_plan['remove_edges'], $locked_plan['missing_edges'] ) );
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
			$lock_held = false;

			$locked_plan['shadowed_orphan_group_ids'] = $verified['shadowed_orphan_group_ids'];
			$result = self::result_from_plan( $locked_plan, $inserted, $removed );
			self::prime_selected_term_cache( $locked_plan );
			self::verify_polylang_term_apis( $locked_plan, $result );
			return $result;
		} catch ( \Throwable $throwable ) {
			self::rollback( $wpdb, $transaction_open );
			return new \WP_Error(
				'peab_recovery_failed',
				__( 'Polylang integrity recovery did not complete.', 'polylang-elementor-archive-bridge' )
			);
		} finally {
			if ( $lock_held ) {
				$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
			}
		}
	}

	/**
	 * Build the expected and actual Polylang relationship graph with four bulk reads.
	 *
	 * @param object                  $wpdb       WordPress database owner.
	 * @param array<int, string>|null $taxonomies Selected taxonomy names; null preserves the category-only contract.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function analyze( $wpdb, $taxonomies = null ) {
		$taxonomies = self::normalize_selected_taxonomies( $taxonomies );
		if ( is_wp_error( $taxonomies ) ) {
			return $taxonomies;
		}

		$tables = array(
			'terms'              => self::quoted_table( $wpdb->terms ),
			'term_taxonomy'      => self::quoted_table( $wpdb->term_taxonomy ),
			'term_relationships' => self::quoted_table( $wpdb->term_relationships ),
		);

		if ( in_array( '', $tables, true ) ) {
			return new \WP_Error( 'peab_recovery_invalid_table', __( 'A required WordPress table name is invalid.', 'polylang-elementor-archive-bridge' ) );
		}

		$language_rows = $wpdb->get_results(
			"SELECT t.slug, tt.term_taxonomy_id FROM {$tables['terms']} t INNER JOIN {$tables['term_taxonomy']} tt ON tt.term_id = t.term_id WHERE tt.taxonomy = 'term_language' ORDER BY t.slug, tt.term_taxonomy_id",
			ARRAY_A
		);
		$group_rows = $wpdb->get_results(
			"SELECT tt.term_id, tt.term_taxonomy_id, tt.description FROM {$tables['term_taxonomy']} tt WHERE tt.taxonomy = 'term_translations' ORDER BY tt.term_taxonomy_id",
			ARRAY_A
		);
		$taxonomy_placeholders = implode( ', ', array_fill( 0, count( $taxonomies ), '%s' ) );
		$term_rows = $wpdb->get_results(
			self::prepare(
				$wpdb,
				"SELECT tt.term_id, tt.term_taxonomy_id, tt.taxonomy FROM {$tables['term_taxonomy']} tt WHERE tt.taxonomy IN ({$taxonomy_placeholders}) ORDER BY tt.taxonomy, tt.term_id, tt.term_taxonomy_id",
				$taxonomies
			),
			ARRAY_A
		);
		$relationship_rows = $wpdb->get_results(
			self::prepare(
				$wpdb,
				"SELECT tr.object_id, tr.term_taxonomy_id, relation_tt.taxonomy, object_tt.taxonomy AS object_taxonomy FROM {$tables['term_relationships']} tr INNER JOIN {$tables['term_taxonomy']} object_tt ON object_tt.term_id = tr.object_id AND object_tt.taxonomy IN ({$taxonomy_placeholders}) INNER JOIN {$tables['term_taxonomy']} relation_tt ON relation_tt.term_taxonomy_id = tr.term_taxonomy_id WHERE relation_tt.taxonomy IN ('term_language', 'term_translations') ORDER BY object_tt.taxonomy, tr.object_id, tr.term_taxonomy_id",
				$taxonomies
			),
			ARRAY_A
		);

		if ( ! is_array( $language_rows ) || ! is_array( $group_rows ) || ! is_array( $term_rows ) || ! is_array( $relationship_rows ) ) {
			return new \WP_Error( 'peab_recovery_read_failed', __( 'Polylang relationship evidence could not be read.', 'polylang-elementor-archive-bridge' ) );
		}

		$language_taxonomy_ids = array();
		foreach ( $language_rows as $row ) {
			if ( ! isset( $row['slug'] ) || ! is_string( $row['slug'] ) || ! self::is_positive_integer( $row['term_taxonomy_id'] ) ) {
				return new \WP_Error( 'peab_recovery_invalid_language', __( 'A Polylang language definition is invalid.', 'polylang-elementor-archive-bridge' ) );
			}
			$language_taxonomy_ids[ (int) $row['term_taxonomy_id'] ] = true;
		}

		try {
			$model_languages = PLL()->model->get_languages_list();
		} catch ( \Throwable $throwable ) {
			return new \WP_Error( 'peab_recovery_invalid_language', __( 'Polylang language definitions could not be read.', 'polylang-elementor-archive-bridge' ) );
		}

		if ( ! is_array( $model_languages ) || empty( $model_languages ) ) {
			return new \WP_Error( 'peab_recovery_invalid_language', __( 'Polylang language definitions could not be read.', 'polylang-elementor-archive-bridge' ) );
		}

		$languages                  = array();
		$used_language_taxonomy_ids = array();
		foreach ( $model_languages as $language ) {
			$slug  = isset( $language->slug ) ? $language->slug : '';
			$tt_id = isset( $language->tl_term_taxonomy_id ) ? $language->tl_term_taxonomy_id : 0;
			if ( ! is_string( $slug ) || ! preg_match( '/^[a-z0-9_-]+$/D', $slug ) || ! self::is_positive_integer( $tt_id ) || ! isset( $language_taxonomy_ids[ (int) $tt_id ] ) || isset( $languages[ $slug ] ) || isset( $used_language_taxonomy_ids[ (int) $tt_id ] ) ) {
				return new \WP_Error( 'peab_recovery_invalid_language', __( 'Polylang language definitions disagree with live language terms.', 'polylang-elementor-archive-bridge' ) );
			}
			$languages[ $slug ] = (int) $tt_id;
			$used_language_taxonomy_ids[ (int) $tt_id ] = true;
		}
		ksort( $languages );

		$term_ids            = array();
		$term_definitions    = array();
		$term_taxonomy_names = array();
		$taxonomy_term_counts = array_fill_keys( $taxonomies, 0 );
		foreach ( $term_rows as $row ) {
			if ( ! self::is_positive_integer( $row['term_id'] ) || ! self::is_positive_integer( $row['term_taxonomy_id'] ) || ! isset( $row['taxonomy'] ) || ! is_string( $row['taxonomy'] ) || ! isset( $taxonomy_term_counts[ $row['taxonomy'] ] ) ) {
				return new \WP_Error( 'peab_recovery_invalid_term', __( 'A selected taxonomy term definition is invalid.', 'polylang-elementor-archive-bridge' ) );
			}
			$term_id = (int) $row['term_id'];
			if ( isset( $term_definitions[ $term_id ] ) ) {
				return new \WP_Error( 'peab_recovery_shared_term_identity', __( 'A term ID is shared by multiple selected taxonomy definitions and cannot be recovered safely.', 'polylang-elementor-archive-bridge' ) );
			}
			$term_ids[ $term_id ]         = true;
			$term_definitions[ $term_id ] = array(
				'taxonomy' => $row['taxonomy'],
				'tt_id'    => (int) $row['term_taxonomy_id'],
			);
			$term_taxonomy_names[ $term_id ] = $row['taxonomy'];
			++$taxonomy_term_counts[ $row['taxonomy'] ];
		}
		ksort( $term_ids, SORT_NUMERIC );

		$actual = array();
		foreach ( $relationship_rows as $row ) {
			if ( ! self::is_positive_integer( $row['object_id'] ) || ! self::is_positive_integer( $row['term_taxonomy_id'] ) || ! isset( $row['taxonomy'], $row['object_taxonomy'] ) || ! in_array( $row['taxonomy'], array( self::LANGUAGE_TAXONOMY, self::TRANSLATION_TAXONOMY ), true ) || ! isset( $term_taxonomy_names[ (int) $row['object_id'] ] ) || $term_taxonomy_names[ (int) $row['object_id'] ] !== $row['object_taxonomy'] ) {
				return new \WP_Error( 'peab_recovery_invalid_relationship', __( 'A Polylang relationship row is invalid.', 'polylang-elementor-archive-bridge' ) );
			}
			$actual[ (int) $row['object_id'] ][ $row['taxonomy'] ][ (int) $row['term_taxonomy_id'] ] = true;
		}

		$valid_groups        = array();
		$term_candidates     = array();
		$membership_count    = 0;
		$stale_count         = 0;
		$relevant_group_count = 0;
		$issues              = array();

		foreach ( $group_rows as $row ) {
			$group_id = isset( $row['term_taxonomy_id'] ) && self::is_positive_integer( $row['term_taxonomy_id'] ) ? (int) $row['term_taxonomy_id'] : 0;
			if ( ! $group_id || ! isset( $row['term_id'], $row['description'] ) || ! self::is_positive_integer( $row['term_id'] ) || ! is_string( $row['description'] ) ) {
				++$relevant_group_count;
				++$stale_count;
				$issues[] = array( 'group' => $group_id, 'reason' => 'invalid_group_row', 'taxonomy' => '', 'terms' => array() );
				continue;
			}
			if ( self::MAX_GROUP_DESCRIPTION_BYTES < strlen( $row['description'] ) ) {
				++$relevant_group_count;
				++$stale_count;
				$issues[] = array( 'group' => $group_id, 'reason' => 'group_description_too_large', 'taxonomy' => '', 'terms' => array() );
				continue;
			}

			$members = self::parse_translation_map( $row['description'] );
			if ( false === $members || count( $members ) > count( $languages ) ) {
				++$relevant_group_count;
				++$stale_count;
				$issues[] = array( 'group' => $group_id, 'reason' => 'invalid_translation_map', 'taxonomy' => '', 'terms' => array() );
				continue;
			}

			$valid                = true;
			$selected_member_count = 0;
			$group_taxonomy       = '';
			foreach ( $members as $language_slug => $term_id ) {
				if ( ! isset( $languages[ $language_slug ] ) ) {
					$valid = false;
				}
				if ( ! isset( $term_ids[ $term_id ] ) ) {
					$valid = false;
					continue;
				}
				++$selected_member_count;
				$member_taxonomy = $term_taxonomy_names[ $term_id ];
				if ( '' === $group_taxonomy ) {
					$group_taxonomy = $member_taxonomy;
				} elseif ( $group_taxonomy !== $member_taxonomy ) {
					$valid          = false;
					$group_taxonomy = 'mixed';
				}
			}
			if ( 0 === $selected_member_count ) {
				continue;
			}
			++$relevant_group_count;
			if ( ! $valid ) {
				++$stale_count;
				$issues[] = array( 'group' => $group_id, 'reason' => 'invalid_selected_taxonomy_group', 'taxonomy' => $group_taxonomy, 'terms' => array_values( $members ) );
				continue;
			}

			$membership_count += count( $members );
			if ( self::MAX_MEMBERSHIP_EDGES < $membership_count ) {
				return new \WP_Error( 'peab_recovery_capacity_exceeded', __( 'The Polylang translation graph exceeds the safe recovery capacity.', 'polylang-elementor-archive-bridge' ) );
			}
			$valid_groups[ $group_id ] = $members;
			foreach ( $members as $language_slug => $term_id ) {
				$term_candidates[ $term_id ][ $group_id ] = $language_slug;
			}
		}
		ksort( $valid_groups, SORT_NUMERIC );

		$selected         = array();
		$resolution_tiers = array();
		$shadowed         = array();
		$conflict_terms   = array();
		$unmapped_terms   = array();
		$visited_terms    = array();
		$component_count  = 0;

		foreach ( array_keys( $term_ids ) as $term_id ) {
			if ( empty( $term_candidates[ $term_id ] ) ) {
				$unmapped_terms[ $term_id ] = true;
				$issues[] = array( 'group' => 0, 'reason' => 'term_without_valid_translation_map', 'taxonomy' => $term_taxonomy_names[ $term_id ], 'terms' => array( (int) $term_id ) );
				continue;
			}
			if ( isset( $visited_terms[ $term_id ] ) ) {
				continue;
			}

			++$component_count;
			$component = self::collect_component( (int) $term_id, $term_candidates, $valid_groups, $visited_terms );
			if ( self::MAX_COMPONENT_MEMBERSHIP_EDGES < $component['membership_count'] ) {
				foreach ( $component['terms'] as $component_term_id ) {
					$conflict_terms[ $component_term_id ] = true;
				}
				$issues[] = array( 'group' => 0, 'reason' => 'component_capacity_exceeded', 'taxonomy' => $term_taxonomy_names[ $term_id ], 'terms' => $component['terms'] );
				continue;
			}

			$resolved = self::resolve_component( $component, $term_candidates, $valid_groups );
			if ( ! $resolved['resolved'] ) {
				foreach ( $component['terms'] as $component_term_id ) {
					$conflict_terms[ $component_term_id ] = true;
				}
				$issues[] = array( 'group' => 0, 'reason' => $resolved['reason'], 'taxonomy' => $term_taxonomy_names[ $term_id ], 'terms' => $component['terms'] );
				continue;
			}

			foreach ( $resolved['selected'] as $component_term_id => $selection ) {
				$selection['taxonomy'] = $term_taxonomy_names[ $component_term_id ];
				$selected[ $component_term_id ] = $selection;
				$resolution_tiers[ $component_term_id ] = 1 === count( $term_candidates[ $component_term_id ] ) ? 'unique_mapping' : 'structural_closure';
			}
			foreach ( $resolved['shadowed_group_ids'] as $shadowed_group_id ) {
				$shadowed[ $shadowed_group_id ] = true;
			}
		}

		ksort( $selected, SORT_NUMERIC );
		ksort( $resolution_tiers, SORT_NUMERIC );
		$shadowed_candidate_group_ids = array_map( 'intval', array_keys( $shadowed ) );
		sort( $shadowed_candidate_group_ids, SORT_NUMERIC );

		$missing_edges                  = array();
		$remove_edges                   = array();
		$correct_count                  = 0;
		$expected_language_taxonomy_ids = array();
		foreach ( $selected as $term_id => $selection ) {
			$expected_language_taxonomy_ids[ $term_id ] = $languages[ $selection['language'] ];
			$expected = array(
				self::LANGUAGE_TAXONOMY    => $languages[ $selection['language'] ],
				self::TRANSLATION_TAXONOMY => $selection['group'],
			);
			foreach ( $expected as $taxonomy => $expected_tt_id ) {
				$existing = isset( $actual[ $term_id ][ $taxonomy ] ) ? $actual[ $term_id ][ $taxonomy ] : array();
				foreach ( array_keys( $existing ) as $existing_tt_id ) {
					if ( (int) $existing_tt_id !== (int) $expected_tt_id ) {
						$remove_edges[] = array( 'object_id' => (int) $term_id, 'term_taxonomy_id' => (int) $existing_tt_id, 'taxonomy' => $taxonomy, 'object_taxonomy' => $selection['taxonomy'] );
					}
				}
				if ( isset( $existing[ $expected_tt_id ] ) ) {
					++$correct_count;
				} else {
					$missing_edges[] = array( 'object_id' => (int) $term_id, 'term_taxonomy_id' => (int) $expected_tt_id, 'taxonomy' => $taxonomy, 'object_taxonomy' => $selection['taxonomy'] );
				}
			}
		}

		self::sort_edges( $missing_edges );
		self::sort_edges( $remove_edges );

		$selected_groups = array();
		$tier_counts     = array( 'unique_mapping' => 0, 'structural_closure' => 0 );
		foreach ( $selected as $term_id => $selection ) {
			$selected_groups[ $selection['group'] ] = true;
			++$tier_counts[ $resolution_tiers[ $term_id ] ];
		}

		$shadowed_orphan_group_ids = self::find_shadowed_orphans( $shadowed_candidate_group_ids, $valid_groups, $actual );
		$taxonomy_results          = array();
		foreach ( $taxonomies as $taxonomy ) {
			$taxonomy_results[ $taxonomy ] = array(
				'term_count'             => (int) $taxonomy_term_counts[ $taxonomy ],
				'recoverable_term_count' => 0,
				'missing_count'          => 0,
				'remove_count'           => 0,
				'correct_count'          => 0,
				'conflict_count'         => 0,
				'unmapped_count'         => 0,
			);
		}
		foreach ( $selected as $selection ) {
			++$taxonomy_results[ $selection['taxonomy'] ]['recoverable_term_count'];
		}
		foreach ( $missing_edges as $edge ) {
			++$taxonomy_results[ $edge['object_taxonomy'] ]['missing_count'];
		}
		foreach ( $remove_edges as $edge ) {
			++$taxonomy_results[ $edge['object_taxonomy'] ]['remove_count'];
		}
		foreach ( $selected as $term_id => $selection ) {
			foreach ( array( self::LANGUAGE_TAXONOMY => $languages[ $selection['language'] ], self::TRANSLATION_TAXONOMY => $selection['group'] ) as $relationship_taxonomy => $expected_tt_id ) {
				if ( isset( $actual[ $term_id ][ $relationship_taxonomy ][ $expected_tt_id ] ) ) {
					++$taxonomy_results[ $selection['taxonomy'] ]['correct_count'];
				}
			}
		}
		foreach ( array_keys( $conflict_terms ) as $term_id ) {
			++$taxonomy_results[ $term_taxonomy_names[ $term_id ] ]['conflict_count'];
		}
		foreach ( array_keys( $unmapped_terms ) as $term_id ) {
			++$taxonomy_results[ $term_taxonomy_names[ $term_id ] ]['unmapped_count'];
		}
		$category_result = isset( $taxonomy_results['category'] ) ? $taxonomy_results['category'] : array(
			'term_count' => 0, 'recoverable_term_count' => 0, 'missing_count' => 0,
		);

		return array(
			'fingerprint'                     => self::build_fingerprint( $languages, $valid_groups, $term_definitions, $actual ),
			'taxonomies'                      => array_values( $taxonomies ),
			'taxonomy_results'                => $taxonomy_results,
			'missing_edges'                   => $missing_edges,
			'remove_edges'                    => $remove_edges,
			'remove_count'                    => count( $remove_edges ),
			'missing_count'                   => count( $missing_edges ),
			'correct_count'                   => $correct_count,
			'conflict_count'                  => count( $conflict_terms ),
			'stale_count'                     => $stale_count,
			'group_count'                     => $relevant_group_count,
			'valid_group_count'               => count( $valid_groups ),
			'component_count'                 => $component_count,
			'term_count'                      => count( $term_ids ),
			'category_term_count'             => $category_result['term_count'],
			'recoverable_group_count'         => count( $selected_groups ),
			'recoverable_term_count'          => count( $selected ),
			'category_recoverable_term_count' => $category_result['recoverable_term_count'],
			'category_missing_count'          => $category_result['missing_count'],
			'unmapped_count'                  => count( $unmapped_terms ),
			'selected'                        => $selected,
			'resolution_tiers'                => $resolution_tiers,
			'tier_counts'                     => $tier_counts,
			'expected_language_taxonomy_ids'  => $expected_language_taxonomy_ids,
			'shadowed_candidate_group_ids'    => $shadowed_candidate_group_ids,
			'shadowed_orphan_group_ids'       => $shadowed_orphan_group_ids,
			'issues'                          => $issues,
		);
	}

	/** Collect one connected term/group component. */
	private static function collect_component( $start_term, $term_candidates, $groups, &$visited_terms ) {
		$term_queue       = array( $start_term );
		$group_queue      = array();
		$component_terms  = array();
		$component_groups = array();
		$membership_count = 0;

		while ( $term_queue || $group_queue ) {
			while ( $term_queue ) {
				$term_id = (int) array_pop( $term_queue );
				if ( isset( $component_terms[ $term_id ] ) ) {
					continue;
				}
				$component_terms[ $term_id ] = true;
				$visited_terms[ $term_id ]    = true;
				foreach ( array_keys( $term_candidates[ $term_id ] ) as $group_id ) {
					if ( ! isset( $component_groups[ $group_id ] ) ) {
						$group_queue[] = (int) $group_id;
					}
				}
			}
			while ( $group_queue ) {
				$group_id = (int) array_pop( $group_queue );
				if ( isset( $component_groups[ $group_id ] ) ) {
					continue;
				}
				$component_groups[ $group_id ] = true;
				$membership_count += count( $groups[ $group_id ] );
				foreach ( $groups[ $group_id ] as $member_id ) {
					if ( ! isset( $component_terms[ $member_id ] ) ) {
						$term_queue[] = (int) $member_id;
					}
				}
			}
		}

		$terms    = array_map( 'intval', array_keys( $component_terms ) );
		$group_ids = array_map( 'intval', array_keys( $component_groups ) );
		sort( $terms, SORT_NUMERIC );
		sort( $group_ids, SORT_NUMERIC );
		return array( 'terms' => $terms, 'groups' => $group_ids, 'membership_count' => $membership_count );
	}

	/** Resolve a component using forced propagation only. */
	private static function resolve_component( $component, $term_candidates, $groups ) {
		$active_groups   = array_fill_keys( $component['groups'], true );
		$selected_groups = array();
		$assigned        = array();
		$remaining       = array();
		$queue           = array();
		$queue_index     = 0;

		foreach ( $component['terms'] as $term_id ) {
			$remaining[ $term_id ] = count( $term_candidates[ $term_id ] );
			if ( 1 === $remaining[ $term_id ] ) {
				$queue[] = (int) key( $term_candidates[ $term_id ] );
			}
		}

		while ( isset( $queue[ $queue_index ] ) ) {
			$group_id = (int) $queue[ $queue_index++ ];
			if ( ! isset( $active_groups[ $group_id ] ) || isset( $selected_groups[ $group_id ] ) ) {
				continue;
			}
			foreach ( $groups[ $group_id ] as $term_id ) {
				if ( isset( $assigned[ $term_id ] ) && $assigned[ $term_id ]['group'] !== $group_id ) {
					return array( 'resolved' => false, 'reason' => 'component_forced_conflict' );
				}
				if ( ! isset( $term_candidates[ $term_id ][ $group_id ] ) ) {
					return array( 'resolved' => false, 'reason' => 'component_forced_conflict' );
				}
			}

			$selected_groups[ $group_id ] = true;
			$competing_groups = array();
			foreach ( $groups[ $group_id ] as $language_slug => $term_id ) {
				$assigned[ $term_id ] = array( 'language' => $language_slug, 'group' => $group_id );
				foreach ( array_keys( $term_candidates[ $term_id ] ) as $competing_group_id ) {
					if ( (int) $competing_group_id !== $group_id ) {
						$competing_groups[ $competing_group_id ] = true;
					}
				}
			}

			foreach ( array_keys( $competing_groups ) as $competing_group_id ) {
				if ( ! isset( $active_groups[ $competing_group_id ] ) ) {
					continue;
				}
				if ( isset( $selected_groups[ $competing_group_id ] ) ) {
					return array( 'resolved' => false, 'reason' => 'component_forced_conflict' );
				}
				unset( $active_groups[ $competing_group_id ] );
				foreach ( $groups[ $competing_group_id ] as $affected_term_id ) {
					--$remaining[ $affected_term_id ];
					if ( isset( $assigned[ $affected_term_id ] ) ) {
						if ( ! isset( $active_groups[ $assigned[ $affected_term_id ]['group'] ] ) ) {
							return array( 'resolved' => false, 'reason' => 'component_forced_conflict' );
						}
						continue;
					}
					if ( 0 === $remaining[ $affected_term_id ] ) {
						return array( 'resolved' => false, 'reason' => 'component_forced_conflict' );
					}
					if ( 1 === $remaining[ $affected_term_id ] ) {
						foreach ( array_keys( $term_candidates[ $affected_term_id ] ) as $remaining_group_id ) {
							if ( isset( $active_groups[ $remaining_group_id ] ) ) {
								$queue[] = (int) $remaining_group_id;
								break;
							}
						}
					}
				}
			}
		}

		if ( count( $assigned ) !== count( $component['terms'] ) ) {
			return array( 'resolved' => false, 'reason' => 'component_requires_branching' );
		}

		ksort( $assigned, SORT_NUMERIC );
		$shadowed = array();
		foreach ( $component['groups'] as $group_id ) {
			if ( isset( $selected_groups[ $group_id ] ) ) {
				continue;
			}
			$is_shadowed = true;
			foreach ( $groups[ $group_id ] as $term_id ) {
				if ( ! isset( $assigned[ $term_id ] ) || $assigned[ $term_id ]['group'] === $group_id ) {
					$is_shadowed = false;
					break;
				}
			}
			if ( $is_shadowed ) {
				$shadowed[] = (int) $group_id;
			}
		}
		sort( $shadowed, SORT_NUMERIC );
		return array( 'resolved' => true, 'selected' => $assigned, 'shadowed_group_ids' => $shadowed );
	}

	/** Parse the serialized Polylang language-to-term map safely. */
	private static function parse_translation_map( $serialized ) {
		try {
			$members = @unserialize( trim( $serialized ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- invalid legacy rows are classified as stale evidence.
		} catch ( \Throwable $throwable ) {
			return false;
		}
		if ( ! is_array( $members ) || empty( $members ) ) {
			return false;
		}
		$normalized = array();
		foreach ( $members as $language_slug => $term_id ) {
			if ( ! is_string( $language_slug ) || ! preg_match( '/^[a-z0-9_-]+$/D', $language_slug ) || ! self::is_positive_integer( $term_id ) ) {
				return false;
			}
			$normalized[ $language_slug ] = (int) $term_id;
		}
		if ( count( $normalized ) !== count( array_unique( $normalized ) ) ) {
			return false;
		}
		ksort( $normalized );
		return $normalized;
	}

	/** Delete exact relationship pairs in bounded batches. */
	private static function delete_edges_in_batches( $wpdb, $table, $edges ) {
		$removed = 0;
		foreach ( array_chunk( $edges, self::WRITE_BATCH_SIZE ) as $batch ) {
			$tuples = array();
			$args   = array();
			foreach ( $batch as $edge ) {
				$tuples[] = '(%d, %d)';
				$args[]   = $edge['object_id'];
				$args[]   = $edge['term_taxonomy_id'];
			}
			$sql      = self::prepare( $wpdb, "DELETE FROM {$table} WHERE (object_id, term_taxonomy_id) IN (" . implode( ', ', $tuples ) . ')', $args );
			$affected = $wpdb->query( $sql );
			if ( count( $batch ) !== $affected ) {
				return new \WP_Error( 'peab_recovery_delete_failed', __( 'Incorrect Polylang category relationships could not be replaced exactly. Nothing was committed.', 'polylang-elementor-archive-bridge' ) );
			}
			$removed += $affected;
		}
		return $removed;
	}

	/** Insert exact relationship pairs in bounded batches. */
	private static function insert_edges_in_batches( $wpdb, $table, $edges ) {
		$inserted = 0;
		foreach ( array_chunk( $edges, self::WRITE_BATCH_SIZE ) as $batch ) {
			$values = array();
			$args   = array();
			foreach ( $batch as $edge ) {
				$values[] = '(%d, %d, 0)';
				$args[]   = $edge['object_id'];
				$args[]   = $edge['term_taxonomy_id'];
			}
			$sql      = self::prepare( $wpdb, "INSERT INTO {$table} (object_id, term_taxonomy_id, term_order) VALUES " . implode( ', ', $values ), $args );
			$affected = $wpdb->query( $sql );
			if ( count( $batch ) !== $affected ) {
				return new \WP_Error( 'peab_recovery_insert_failed', __( 'Missing Polylang relationships could not be restored exactly. Nothing was committed.', 'polylang-elementor-archive-bridge' ) );
			}
			$inserted += $affected;
		}
		return $inserted;
	}

	/** Verify selected relationship rows with one targeted bulk read. */
	private static function verify_relationship_rows( $wpdb, $plan ) {
		if ( empty( $plan['selected'] ) ) {
			return array( 'shadowed_orphan_group_ids' => array() );
		}
		$relationship_table = self::quoted_table( $wpdb->term_relationships );
		$taxonomy_table     = self::quoted_table( $wpdb->term_taxonomy );
		$placeholders       = implode( ', ', array_fill( 0, count( $plan['selected'] ), '%d' ) );
		$sql                = self::prepare(
			$wpdb,
			"SELECT tr.object_id, tr.term_taxonomy_id, tt.taxonomy FROM {$relationship_table} tr INNER JOIN {$taxonomy_table} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.taxonomy IN ('term_language', 'term_translations') AND tr.object_id IN ({$placeholders}) ORDER BY tr.object_id, tr.term_taxonomy_id",
			array_map( 'intval', array_keys( $plan['selected'] ) )
		);
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		if ( ! is_array( $rows ) ) {
			return new \WP_Error( 'peab_recovery_verification_failed', __( 'Post-write relationship verification failed. Nothing was committed.', 'polylang-elementor-archive-bridge' ) );
		}

		$actual = array();
		foreach ( $rows as $row ) {
			if ( ! self::is_positive_integer( $row['object_id'] ) || ! self::is_positive_integer( $row['term_taxonomy_id'] ) || ! isset( $row['taxonomy'] ) ) {
				return new \WP_Error( 'peab_recovery_verification_failed', __( 'Post-write relationship verification failed. Nothing was committed.', 'polylang-elementor-archive-bridge' ) );
			}
			$actual[ (int) $row['object_id'] ][ $row['taxonomy'] ][ (int) $row['term_taxonomy_id'] ] = true;
		}

		foreach ( $plan['selected'] as $term_id => $selection ) {
			$actual_languages = array_map( 'intval', array_keys( isset( $actual[ $term_id ][ self::LANGUAGE_TAXONOMY ] ) ? $actual[ $term_id ][ self::LANGUAGE_TAXONOMY ] : array() ) );
			$actual_groups    = array_map( 'intval', array_keys( isset( $actual[ $term_id ][ self::TRANSLATION_TAXONOMY ] ) ? $actual[ $term_id ][ self::TRANSLATION_TAXONOMY ] : array() ) );
			sort( $actual_languages, SORT_NUMERIC );
			sort( $actual_groups, SORT_NUMERIC );
			if ( array( (int) $plan['expected_language_taxonomy_ids'][ $term_id ] ) !== $actual_languages || array( (int) $selection['group'] ) !== $actual_groups ) {
				return new \WP_Error( 'peab_recovery_verification_failed', __( 'Post-write relationship verification failed. Nothing was committed.', 'polylang-elementor-archive-bridge' ) );
			}
		}

		return array( 'shadowed_orphan_group_ids' => self::find_shadowed_orphans_from_selected_actual( $plan, $actual ) );
	}

	/** Find structurally shadowed groups that have no current relationship edge. */
	private static function find_shadowed_orphans( $candidate_ids, $groups, $actual ) {
		$orphans = array();
		foreach ( $candidate_ids as $group_id ) {
			$has_edge = false;
			foreach ( $groups[ $group_id ] as $term_id ) {
				if ( isset( $actual[ $term_id ][ self::TRANSLATION_TAXONOMY ][ $group_id ] ) ) {
					$has_edge = true;
					break;
				}
			}
			if ( ! $has_edge ) {
				$orphans[] = (int) $group_id;
			}
		}
		sort( $orphans, SORT_NUMERIC );
		return $orphans;
	}

	/** Find shadowed orphan groups from the targeted post-write row set. */
	private static function find_shadowed_orphans_from_selected_actual( $plan, $actual ) {
		$orphans = array();
		foreach ( $plan['shadowed_candidate_group_ids'] as $group_id ) {
			$has_edge = false;
			foreach ( $actual as $taxonomies ) {
				if ( isset( $taxonomies[ self::TRANSLATION_TAXONOMY ][ $group_id ] ) ) {
					$has_edge = true;
					break;
				}
			}
			if ( ! $has_edge ) {
				$orphans[] = (int) $group_id;
			}
		}
		sort( $orphans, SORT_NUMERIC );
		return $orphans;
	}

	/** Build a stable incremental fingerprint without serializing the evidence set. */
	private static function build_fingerprint( $languages, $groups, $terms, $actual ) {
		$context = hash_init( 'sha256' );
		foreach ( $languages as $slug => $tt_id ) {
			self::hash_tuple( $context, array( 'language', $slug, $tt_id ) );
		}
		foreach ( $groups as $group_id => $members ) {
			foreach ( $members as $slug => $term_id ) {
				self::hash_tuple( $context, array( 'member', $group_id, $slug, $term_id ) );
			}
		}
		ksort( $terms, SORT_NUMERIC );
		foreach ( $terms as $term_id => $definition ) {
			self::hash_tuple( $context, array( 'term', $definition['taxonomy'], $term_id, $definition['tt_id'] ) );
		}
		ksort( $actual, SORT_NUMERIC );
		foreach ( $actual as $term_id => $taxonomies ) {
			ksort( $taxonomies );
			foreach ( $taxonomies as $taxonomy => $tt_ids ) {
				$ids = array_map( 'intval', array_keys( $tt_ids ) );
				sort( $ids, SORT_NUMERIC );
				foreach ( $ids as $tt_id ) {
					self::hash_tuple( $context, array( 'relationship', $term_id, $taxonomy, $tt_id ) );
				}
			}
		}
		return hash_final( $context );
	}

	/** Add one unambiguous tuple to a hash context. */
	private static function hash_tuple( $context, $values ) {
		foreach ( $values as $value ) {
			$string = (string) $value;
			hash_update( $context, pack( 'N', strlen( $string ) ) . $string );
		}
	}

	/** Prepare a dynamic SQL statement. */
	private static function prepare( $wpdb, $sql, $args ) {
		return call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $sql ), $args ) );
	}

	/** Sort relationship edges deterministically. */
	private static function sort_edges( &$edges ) {
		usort(
			$edges,
			function ( $left, $right ) {
				if ( $left['object_id'] === $right['object_id'] ) {
					return $left['term_taxonomy_id'] <=> $right['term_taxonomy_id'];
				}
				return $left['object_id'] <=> $right['object_id'];
			}
		);
	}

	/** Normalize and revalidate a taxonomy selection against the live allowlist. */
	private static function normalize_selected_taxonomies( $taxonomies ) {
		$default_selection = null === $taxonomies;
		if ( $default_selection ) {
			$taxonomies = array( 'category' );
		}
		if ( ! is_array( $taxonomies ) || empty( $taxonomies ) ) {
			return new \WP_Error( 'peab_recovery_invalid_taxonomy_selection', __( 'Select at least one available taxonomy.', 'polylang-elementor-archive-bridge' ) );
		}

		$available  = self::get_recoverable_taxonomies();
		$normalized = array();
		foreach ( $taxonomies as $taxonomy ) {
			if ( ! is_string( $taxonomy ) || ! preg_match( '/^[a-z0-9_-]{1,32}$/D', $taxonomy ) || isset( $normalized[ $taxonomy ] ) || ! isset( $available[ $taxonomy ] ) ) {
				if ( $default_selection ) {
					return new \WP_Error( 'peab_recovery_unavailable', __( 'Category recovery is not available in the current Polylang configuration.', 'polylang-elementor-archive-bridge' ) );
				}
				return new \WP_Error( 'peab_recovery_invalid_taxonomy_selection', __( 'The selected taxonomy list is invalid or no longer available.', 'polylang-elementor-archive-bridge' ) );
			}
			$normalized[ $taxonomy ] = true;
		}

		$names = array_keys( $normalized );
		sort( $names, SORT_STRING );
		return $names;
	}

	/** Check the minimum runtime contract. */
	private static function runtime_is_available( $wpdb ) {
		return is_object( $wpdb )
			&& isset( $wpdb->prefix, $wpdb->terms, $wpdb->term_taxonomy, $wpdb->term_relationships )
			&& method_exists( $wpdb, 'prepare' )
			&& method_exists( $wpdb, 'get_var' )
			&& method_exists( $wpdb, 'get_row' )
			&& method_exists( $wpdb, 'get_results' )
			&& method_exists( $wpdb, 'query' )
			&& function_exists( 'get_taxonomies' )
			&& function_exists( 'pll_is_translated_taxonomy' )
			&& function_exists( 'PLL' )
			&& function_exists( 'is_wp_error' );
	}

	/** Require a transactional relationship table before any source write. */
	private static function supports_transactions( $wpdb ) {
		$row = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS WHERE Name = %s', $wpdb->term_relationships ), ARRAY_A );
		return is_array( $row ) && isset( $row['Engine'] ) && 'innodb' === strtolower( (string) $row['Engine'] );
	}

	/** Roll back an open transaction and clear the caller flag. */
	private static function rollback( $wpdb, &$transaction_open ) {
		if ( $transaction_open ) {
			$wpdb->query( 'ROLLBACK' );
			$transaction_open = false;
		}
	}

	/** Invalidate only caches and counts touched by changed source edges. */
	private static function refresh_touched_relationship_state( $edges ) {
		$counts = array();
		foreach ( $edges as $edge ) {
			if ( function_exists( 'wp_cache_delete' ) ) {
				wp_cache_delete( $edge['object_id'], $edge['taxonomy'] . '_relationships' );
			}
			$counts[ $edge['taxonomy'] ][ $edge['term_taxonomy_id'] ] = true;
		}
		if ( function_exists( 'wp_cache_set_terms_last_changed' ) ) {
			wp_cache_set_terms_last_changed();
		}
		if ( function_exists( 'wp_update_term_count_now' ) ) {
			foreach ( $counts as $taxonomy => $tt_ids ) {
				wp_update_term_count_now( array_map( 'intval', array_keys( $tt_ids ) ), $taxonomy );
			}
		}
	}

	/** Prime selected terms in one bulk operation when available. */
	private static function prime_selected_term_cache( $plan ) {
		if ( ! function_exists( 'get_terms' ) || empty( $plan['selected'] ) ) {
			return;
		}
		get_terms(
			array(
				'taxonomy'               => $plan['taxonomies'],
				'include'                => array_map( 'intval', array_keys( $plan['selected'] ) ),
				'hide_empty'             => false,
				'fields'                 => 'ids',
				'update_term_meta_cache' => false,
			)
		);
	}

	/** Convert a verified plan into the public result contract. */
	private static function result_from_plan( $plan, $inserted, $removed ) {
		$unresolved = (int) $plan['conflict_count'] + (int) $plan['unmapped_count'];
		$status     = 0 < $unresolved ? 'partial' : ( 0 < $inserted + $removed ? 'restored' : 'unchanged' );
		return array(
			'status'                          => $status,
			'inserted_count'                  => (int) $inserted,
			'removed_count'                   => (int) $removed,
			'missing_count'                   => (int) $plan['missing_count'],
			'correct_count'                   => (int) $plan['correct_count'],
			'conflict_count'                  => (int) $plan['conflict_count'],
			'stale_count'                     => (int) $plan['stale_count'],
			'group_count'                     => (int) $plan['group_count'],
			'valid_group_count'               => (int) $plan['valid_group_count'],
			'component_count'                 => (int) $plan['component_count'],
			'term_count'                      => (int) $plan['term_count'],
			'unmapped_count'                  => (int) $plan['unmapped_count'],
			'taxonomies'                      => $plan['taxonomies'],
			'taxonomy_results'                => $plan['taxonomy_results'],
			'category_term_count'             => (int) $plan['category_term_count'],
			'recoverable_group_count'         => (int) $plan['recoverable_group_count'],
			'recoverable_term_count'          => (int) $plan['recoverable_term_count'],
			'category_recoverable_term_count' => (int) $plan['category_recoverable_term_count'],
			'category_missing_count'          => (int) $plan['category_missing_count'],
			'tier_counts'                     => $plan['tier_counts'],
			'shadowed_candidate_group_ids'    => $plan['shadowed_candidate_group_ids'],
			'shadowed_orphan_group_ids'       => $plan['shadowed_orphan_group_ids'],
			'issues'                          => $plan['issues'],
		);
	}

	/** Verify Polylang's public term APIs after commit and cache refresh. */
	private static function verify_polylang_term_apis( $plan, &$result ) {
		$result['verified_term_count']       = 0;
		$result['verified_category_count']   = 0;
		$result['verification_failed_terms'] = array();
		if ( ! function_exists( 'pll_get_term_language' ) || ! function_exists( 'pll_get_term_translations' ) ) {
			$result['status']                    = 'partial';
			foreach ( $plan['selected'] as $term_id => $selection ) {
				$result['verification_failed_terms'][] = array( 'taxonomy' => $selection['taxonomy'], 'term_id' => (int) $term_id );
			}
			return;
		}

		$selected_groups = array();
		foreach ( $plan['selected'] as $term_id => $selection ) {
			$selected_groups[ $selection['group'] ][ $selection['language'] ] = (int) $term_id;
		}
		foreach ( $plan['selected'] as $term_id => $selection ) {
			try {
				$language     = pll_get_term_language( $term_id );
				$translations = pll_get_term_translations( $term_id );
			} catch ( \Throwable $throwable ) {
				$language     = false;
				$translations = false;
			}
			if ( $language !== $selection['language'] || ! is_array( $translations ) || array_intersect_assoc( $selected_groups[ $selection['group'] ], $translations ) !== $selected_groups[ $selection['group'] ] ) {
				$result['verification_failed_terms'][] = array( 'taxonomy' => $selection['taxonomy'], 'term_id' => (int) $term_id );
				continue;
			}
			++$result['verified_term_count'];
			if ( 'category' === $selection['taxonomy'] ) {
				++$result['verified_category_count'];
			}
		}
		if ( $result['verification_failed_terms'] ) {
			$result['status'] = 'partial';
		}
	}

	/** Validate a decimal positive integer without coercing malformed input. */
	private static function is_positive_integer( $value ) {
		if ( is_int( $value ) ) {
			return 0 < $value;
		}
		return is_string( $value ) && 1 === preg_match( '/^[1-9][0-9]*$/D', $value );
	}

	/** Quote a trusted WordPress table identifier after lexical validation. */
	private static function quoted_table( $table ) {
		return is_string( $table ) && preg_match( '/^[A-Za-z0-9_]+$/D', $table ) ? '`' . $table . '`' : '';
	}
}
