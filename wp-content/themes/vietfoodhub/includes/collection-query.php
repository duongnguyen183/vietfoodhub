<?php
/**
 * Collection routing, region filtering, Recipe readiness and featured selection.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Recover an out-of-range paginated collection URL *before* WordPress turns
 * it into an HTTP 404. Redirect to page 1, preserving only reviewed GET keys.
 *
 * @param mixed    $preempt Existing pre-handle result.
 * @param WP_Query $query Main query.
 * @return mixed Unchanged unless a redirect was sent.
 */
function vfh_collection_recover_stale_page( $preempt, $query ) {
	if ( false !== $preempt || is_admin() || ! $query->is_main_query() ) {
		return $preempt;
	}
	$type = $query->get( 'post_type' );
	if ( ! in_array( $type, array( 'vfh_dish', 'vfh_recipe' ), true ) || ! $query->is_post_type_archive( $type ) ) {
		return $preempt;
	}
	$page = max( 1, (int) $query->get( 'paged' ) );
	// A valid archive with zero matching posts is an empty collection, not a 404.
	// This matters for Recipe because its search runs on the main WP_Query.
	if ( 1 === $page && empty( $query->posts ) ) {
		return true;
	}
	if ( $page <= 1 || $page <= max( 1, (int) $query->max_num_pages ) ) {
		return $preempt;
	}
	$args = array();
	if ( 'vfh_dish' === $type ) {
		if ( isset( $_GET['vfh_dish_q'] ) && is_string( $_GET['vfh_dish_q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query.
			$args['vfh_dish_q'] = vfh_collection_search_text( sanitize_text_field( wp_unslash( $_GET['vfh_dish_q'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive redirect; no state mutation.
		}
		$region = 'all';
		if ( isset( $_GET['vfh_region_filter'] ) && is_string( $_GET['vfh_region_filter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query.
			$region = sanitize_key( wp_unslash( $_GET['vfh_region_filter'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive redirect.
		} elseif ( isset( $_GET['vfh_region'] ) && is_string( $_GET['vfh_region'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy read-only query.
			$region = sanitize_key( wp_unslash( $_GET['vfh_region'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Legacy read-only archive redirect.
		}
		if ( in_array( $region, array( 'north', 'central', 'south' ), true ) ) {
			$args['vfh_region_filter'] = $region;
		}
	} else {
		if ( isset( $_GET['vfh_recipe_q'] ) && is_string( $_GET['vfh_recipe_q'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query.
			$args['vfh_recipe_q'] = vfh_collection_search_text( sanitize_text_field( wp_unslash( $_GET['vfh_recipe_q'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive redirect.
		}
		$region = isset( $_GET['vfh_recipe_region'] ) && is_string( $_GET['vfh_recipe_region'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query.
			? sanitize_key( wp_unslash( $_GET['vfh_recipe_region'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive redirect.
		if ( in_array( $region, array( 'north', 'central', 'south' ), true ) ) {
			$args['vfh_recipe_region'] = $region;
		}
		$sort = isset( $_GET['vfh_recipe_sort'] ) && is_string( $_GET['vfh_recipe_sort'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only query.
			? sanitize_key( wp_unslash( $_GET['vfh_recipe_sort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only archive redirect.
		if ( in_array( $sort, array( 'newest', 'quickest' ), true ) ) {
			$args['vfh_recipe_sort'] = $sort;
		}
	}
	$url = get_post_type_archive_link( $type );
	if ( $url ) {
		$url = add_query_arg( array_filter( $args ), $url );
		wp_safe_redirect( $url . ( 'vfh_dish' === $type ? '#vfh-flavor-collection' : '#recipes-list' ), 302 );
		exit;
	}
	return $preempt;
}
add_filter( 'pre_handle_404', 'vfh_collection_recover_stale_page', 10, 2 );

/** Map existing VI/EN Region terms to their single reviewed region identity. */
function vfh_collection_region_terms() {
	static $map = null;
	if ( null !== $map ) {
		return $map;
	}
	$map   = array(
		'north'   => array(),
		'central' => array(),
		'south'   => array(),
	);
	$terms = get_terms(
		array(
			'taxonomy'   => 'vfh_region',
			'hide_empty' => false,
			'lang'       => '',
		)
	);
	if ( is_wp_error( $terms ) || ! is_array( $terms ) || ! function_exists( 'vfhc_atlas_v2_term_region' ) ) {
		return $map;
	}
	foreach ( $terms as $term ) {
		$region = vfhc_atlas_v2_term_region( $term );
		if ( isset( $map[ $region ] ) ) {
			$map[ $region ][] = absint( $term->term_taxonomy_id );
		}
	}
	foreach ( $map as $region => $ids ) {
		$map[ $region ] = array_values( array_unique( array_filter( $ids ) ) );
	}
	return $map;
}

/**
 * A Dish must belong to exactly one recognized *region*, regardless of how
 * many translated Region terms it has. Reuse this in the live main grid, its
 * count/pagination, the Hero, and Recipe region filtering.
 *
 * @param string $alias Whitelisted SQL table alias.
 * @param mixed  $requested Requested canonical region or all.
 */
function vfh_collection_dish_region_clause( $alias, $requested = 'all' ) {
	global $wpdb;
	$alias           = 'vfh_dish' === $alias ? 'vfh_dish' : $wpdb->posts;
	$conditions      = array();
	$terms_by_region = vfh_collection_region_terms();
	foreach ( array( 'north', 'central', 'south' ) as $region ) {
		$ids = $terms_by_region[ $region ];
		if ( ! $ids ) {
			$conditions[ $region ] = '0';
			continue;
		}
		$holders = implode( ', ', array_fill( 0, count( $ids ), '%d' ) );
		// Only fixed region names, a whitelisted table alias and $wpdb table identifiers form the SQL structure.
		// Region taxonomy IDs remain integers passed to $wpdb->prepare() via %d placeholders.
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Fixed SQL identifiers and prepared integer term IDs.
		$conditions[ $region ] = $wpdb->prepare(
			'EXISTS ( SELECT 1 FROM ' . $wpdb->term_relationships . ' AS vfh_term_' . $region
			. ' WHERE vfh_term_' . $region . '.object_id = ' . $alias . '.ID'
			. ' AND vfh_term_' . $region . '.term_taxonomy_id IN (' . $holders . ') )',
			$ids
		);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	}
	$exactly_one = '( (' . implode( ') + (', $conditions ) . ') ) = 1';
	return 'all' !== $requested && isset( $conditions[ $requested ] )
		? '(' . $exactly_one . ' AND ' . $conditions[ $requested ] . ')'
		: '(' . $exactly_one . ')';
}

/**
 * Stable dishes for the archive Hero; independent of search, pagination, and current filters.
 *
 * @param string $language Content language slug.
 */
function vfh_collection_dish_hero( $language ) {
	$language = 'en' === $language ? 'en' : 'vi';
	$entries  = array();
	$slugs    = array(
		'north'   => 'banh-cuon',
		'central' => 'bun-bo-hue',
		'south'   => 'banh-cong',
	);
	$valid    = static function ( $id, $locale, $region ) {
		return $id && 'vfh_dish' === get_post_type( $id ) && 'publish' === get_post_status( $id )
			&& ( ! function_exists( 'pll_get_post_language' ) || pll_get_post_language( $id, 'slug' ) === $locale )
			&& function_exists( 'vfhc_atlas_v2_region' ) && vfhc_atlas_v2_region( $id ) === $region;
	};
	foreach ( $slugs as $region => $slug ) {
		$id = 0;
		// Exact, reviewed VI slug lookup: do not rely on localized title ordering
		// or the current archive's language/region SQL filters. Validate every result.
		$canonical_posts = get_posts(
			array(
				'post_type'        => 'vfh_dish',
				'post_status'      => 'publish',
				'name'             => $slug,
				'lang'             => '',
				'suppress_filters' => true,
				'posts_per_page'   => 5,
				'fields'           => 'ids',
				'no_found_rows'    => true,
			)
		);
		foreach ( $canonical_posts as $canonical_id ) {
			$canonical_id = absint( $canonical_id );
			if ( ! $valid( $canonical_id, 'vi', $region ) ) {
				continue;
			}
			$localized_id = 'vi' === $language ? $canonical_id : ( function_exists( 'pll_get_post' ) ? absint( pll_get_post( $canonical_id, $language ) ) : 0 );
			if ( $valid( $localized_id, $language, $region ) ) {
				$id = $localized_id;
				break;
			}
		}
		if ( ! $id ) {
			// Missing/invalid translation or renamed slug: select only a valid local Dish.
			$posts = get_posts(
				array(
					'post_type'                     => 'vfh_dish',
					'post_status'                   => 'publish',
					'posts_per_page'                => 5,
					'fields'                        => 'ids',
					'orderby'                       => 'title',
					'order'                         => 'ASC',
					'lang'                          => $language,
					'suppress_filters'              => false,
					'vfh_dish_archive_valid_region' => $region,
				)
			);
			foreach ( $posts as $post_id ) {
				$post_id = absint( $post_id );
				if ( $valid( $post_id, $language, $region ) ) {
					$id = $post_id;
					break;
				}
			}
		}
		if ( $id ) {
			$entries[] = array(
				'id'     => $id,
				'region' => $region,
			);
		}
	}
	return $entries;
}

/** Filter valid Dish regions in SQL, *before* LIMIT and found_posts. */
add_filter(
	'posts_where',
	function ( $where, $query ) {
		$region = $query->get( 'vfh_dish_archive_valid_region' );
		if ( ! in_array( $region, array( 'all', 'north', 'central', 'south' ), true ) ) {
			return $where;
		}
		return $where . ' AND ' . vfh_collection_dish_region_clause( $GLOBALS['wpdb']->posts, $region );
	},
	10,
	2
);

/**
 * Canonical Recipe readiness predicate for both archive SQL and Admin/Featured.
 * Operates on raw scalar SCF metadata (not formatted get_field values).
 * The same predicate is used to count cards, pick Featured and audit records.
 * No post is modified; incomplete Published Recipes remain public by URL.
 *
 * @param string $alias Whitelisted SQL table alias.
 * @param string $language Content language slug.
 */
function vfh_collection_recipe_readiness_sql( $alias, $language = '' ) {
	global $wpdb;
	$alias     = 'vfh_ready_recipe' === $alias ? 'vfh_ready_recipe' : $wpdb->posts;
	$m         = $wpdb->postmeta;
	$p         = $wpdb->posts;
	$pred      = "{$alias}.post_type = 'vfh_recipe' AND {$alias}.post_status = 'publish' AND TRIM({$alias}.post_excerpt) <> ''";
	$pred     .= " AND EXISTS (SELECT 1 FROM {$m} AS vs WHERE vs.post_id = {$alias}.ID AND vs.meta_key = 'vfh_servings' AND CAST(vs.meta_value AS UNSIGNED) > 0)";
	$pred     .= " AND (EXISTS (SELECT 1 FROM {$m} AS vp WHERE vp.post_id = {$alias}.ID AND vp.meta_key = 'vfh_prep' AND CAST(vp.meta_value AS UNSIGNED) > 0)";
	$pred     .= " OR EXISTS (SELECT 1 FROM {$m} AS vc WHERE vc.post_id = {$alias}.ID AND vc.meta_key = 'vfh_cook' AND CAST(vc.meta_value AS UNSIGNED) > 0))";
	$link_pred = "EXISTS (SELECT 1 FROM {$m} AS vr INNER JOIN {$p} AS vd ON vd.ID = CAST(vr.meta_value AS UNSIGNED)"
		. " WHERE vr.post_id = {$alias}.ID AND vr.meta_key = 'vfh_related_dish'"
		. " AND vd.post_type = 'vfh_dish' AND vd.post_status = 'publish'";
	if ( function_exists( 'pll_get_post_language' ) && taxonomy_exists( 'language' ) ) {
		if ( in_array( $language, array( 'vi', 'en' ), true ) ) {
			$term = get_term_by( 'slug', $language, 'language' );
			$ttid = $term && ! is_wp_error( $term ) ? absint( $term->term_taxonomy_id ) : 0;
			// The alias is one of two hard-coded SQL identifiers; the term taxonomy ID uses %d.
			// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Safe fixed alias and $wpdb table name; term ID is prepared.
			$pred .= $wpdb->prepare(
				' AND EXISTS (SELECT 1 FROM ' . $wpdb->term_relationships
				. ' AS vrl WHERE vrl.object_id = ' . $alias . '.ID AND vrl.term_taxonomy_id = %d)',
				$ttid
			);
			// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
			$link_pred .= $wpdb->prepare(
				' AND EXISTS (SELECT 1 FROM ' . $wpdb->term_relationships
				. ' AS vdl WHERE vdl.object_id = vd.ID AND vdl.term_taxonomy_id = %d)',
				$ttid
			);
		} else {
			// When reporting all locales, require Recipe and Dish to share the
			// same actual Polylang language taxonomy relationship.
			$link_pred .= ' AND EXISTS (SELECT 1 FROM ' . $wpdb->term_relationships . ' AS vrl'
				. ' INNER JOIN ' . $wpdb->term_taxonomy . " AS vlt ON vlt.term_taxonomy_id = vrl.term_taxonomy_id AND vlt.taxonomy = 'language'"
				. ' INNER JOIN ' . $wpdb->term_relationships . ' AS vdl'
				. ' ON vdl.term_taxonomy_id = vrl.term_taxonomy_id AND vdl.object_id = vd.ID'
				. ' WHERE vrl.object_id = ' . $alias . '.ID)';
		}
	}
	return '(' . $pred . ' AND ' . $link_pred . '))';
}

/**
 * Test exactly the same database readiness predicate as archive SQL.
 *
 * @param int $id Recipe post ID.
 */
function vfh_collection_recipe_ready( $id ) {
	$id = absint( $id );
	if ( ! $id ) {
		return false;
	}
	global $wpdb;
	$lang = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'slug' ) : '';
	// The shared predicate returns only constant SQL, whitelisted aliases, and prepared taxonomy IDs.
	// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Immutable readiness SQL fragment; only the post ID is externally supplied and %d-prepared.
	return (bool) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh readiness check uses the same prepared SQL predicate as the archive; stale results could expose ineligible content.
		$wpdb->prepare(
			'SELECT 1 FROM ' . $wpdb->posts . ' AS vfh_ready_recipe WHERE vfh_ready_recipe.ID = %d AND '
			. vfh_collection_recipe_readiness_sql( 'vfh_ready_recipe', $lang ) . ' LIMIT 1',
			$id
		)
	);
	// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
}

/**
 * Bounded shared SQL source for the Featured selector and the default state.
 *
 * @param string $language Content language slug.
 * @param int    $limit Maximum number of Recipe IDs.
 */
function vfh_collection_ready_recipe_ids( $language, $limit = 200 ) {
	global $wpdb;
	$limit = max( 1, min( 500, absint( $limit ) ) );
	$sql   = 'SELECT vfh_ready_recipe.ID FROM ' . $wpdb->posts . ' AS vfh_ready_recipe WHERE '
		. vfh_collection_recipe_readiness_sql( 'vfh_ready_recipe', $language )
		. ' ORDER BY vfh_ready_recipe.post_title ASC, vfh_ready_recipe.ID ASC LIMIT %d';
	// SQL is built from the same immutable readiness predicate and a prepared %d LIMIT.
	return array_map( 'absint', (array) $wpdb->get_col( $wpdb->prepare( $sql, $limit ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Internal table identifiers and shared readiness predicate; integer LIMIT is prepared. Fresh bounded eligibility selection.
}

/**
 * Featured is editorial: an unset/invalid choice shows a neutral archive hero.
 *
 * @param string $language Content language slug.
 */
function vfh_collection_featured_recipe( $language ) {
	$stored = get_option( 'vfh_collection_featured_recipes', array() );
	$chosen = absint( is_array( $stored ) ? ( $stored[ $language ] ?? 0 ) : 0 );
	if ( ! $chosen || ! vfh_collection_recipe_ready( $chosen ) ) {
		return 0;
	}
	return function_exists( 'pll_get_post_language' ) && pll_get_post_language( $chosen, 'slug' ) !== $language ? 0 : $chosen;
}
