<?php
/**
 * Bilingual Dish title search and authorized Atlas AJAX responses.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Search matches Dish TITLES only. WP_Query `s` also searches full post bodies,
 * which returned unrelated foods when a common ingredient was mentioned.
 * `remove_accents` is WordPress core and folds Vietnamese accents (e.g. ga/gà).
 *
 * @param string $title Post title.
 */
function vfhc_atlas_v204_normalize_title( $title ) {
	$title = (string) $title;
	$title = function_exists( 'remove_accents' ) ? remove_accents( $title ) : $title;
	$title = function_exists( 'mb_strtolower' ) ? mb_strtolower( $title, 'UTF-8' ) : strtolower( $title );
	$title = preg_replace( '/\s+/u', ' ', $title );
	return trim( is_string( $title ) ? $title : '' );
}

/**
 * Match against both translations without opening Draft body content.
 *
 * @param mixed $vi_id Vietnamese post ID.
 * @param mixed $needle Normalized search text.
 */
function vfhc_atlas_v204_title_matches( $vi_id, $needle ) {
	if ( '' === $needle ) {
		return true;
	}
	$vi_title = vfhc_atlas_v204_normalize_title( get_the_title( $vi_id ) );
	if ( false !== strpos( $vi_title, $needle ) ) {
		return true;
	}
	$en_id = function_exists( 'pll_get_post' ) ? absint( pll_get_post( $vi_id, 'en' ) ) : 0;
	return $en_id && false !== strpos( vfhc_atlas_v204_normalize_title( get_the_title( $en_id ) ), $needle );
}

/**
 * Search by VI/EN TITLE, canonicalize by VI ID, then paginate results.
 *
 * @param string $region Canonical region key.
 * @param string $query Search text.
 * @param int    $page Requested page number.
 */
function vfhc_atlas_v201_find_dishes( $region, $query, $page = 1 ) {
	if ( ! in_array( $region, array( 'north', 'central', 'south' ), true ) ) {
		return array(
			'results'  => array(),
			'has_more' => false,
			'total'    => 0,
		);
	}
	$terms    = get_terms(
		array(
			'taxonomy'   => 'vfh_region',
			'hide_empty' => false,
			'number'     => 0,
			'lang'       => '',
		)
	);
	$term_ids = array();
	if ( is_array( $terms ) && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( vfhc_atlas_v2_term_region( $term ) === $region ) {
				$term_ids[] = (int) $term->term_id;
			}
		}
	}
	if ( ! $term_ids ) {
		return array(
			'results'  => array(),
			'has_more' => false,
			'total'    => 0,
		); }
	$needle = vfhc_atlas_v204_normalize_title( $query );
	// Exact title matching (VI+EN), including Vietnamese accent folding.
	// WP_Query's `s` is unsuitable because it also searches body/excerpt.
	// Fetch in bounded batches so adding many dishes does not load all post
	// objects/IDs into one query. Object cache avoids redoing title matching
	// for repeated AJAX searches; WP's posts/terms last-changed tokens invalidate it.
	$cacheable  = function_exists( 'wp_cache_get_last_changed' );
	$last_posts = $cacheable ? wp_cache_get_last_changed( 'posts' ) : '';
	$last_terms = $cacheable ? wp_cache_get_last_changed( 'terms' ) : '';
	$cache_key  = 'atlas_' . md5( $region . '|' . $needle . '|' . $last_posts . '|' . $last_terms );
	$ids        = $cacheable ? wp_cache_get( $cache_key, 'vfhc_atlas_search' ) : false;
	if ( ! is_array( $ids ) ) {
		$matches     = array();
		$batch_size  = 100;
		$page_number = 1;
		do {
			$posts       = new WP_Query(
				array(
					'post_type'           => 'vfh_dish',
					'post_status'         => array( 'publish', 'draft', 'pending', 'future' ),
					'posts_per_page'      => $batch_size,
					'paged'               => $page_number,
					'fields'              => 'ids',
					'no_found_rows'       => true,
					'ignore_sticky_posts' => true,
					'orderby'             => 'ID',
					'order'               => 'ASC',
					'lang'                => 'vi',
					'suppress_filters'    => false,
					'tax_query'           => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Atlas curator searches a specific region in batches of 100 IDs.
						array(
							'taxonomy' => 'vfh_region',
							'field'    => 'term_id',
							'terms'    => $term_ids,
						),
					),
				)
			);
			$batch       = (array) $posts->posts;
			$batch_count = count( $batch );
			foreach ( $batch as $post_id ) {
				$vi_id = vfhc_atlas_v2_vi_id( $post_id );
				if ( ! $vi_id || isset( $matches[ $vi_id ] ) ) {
					continue;
				}
				if ( vfhc_atlas_v2_region( $vi_id ) !== $region ) {
					continue;
				}
				if ( ! vfhc_atlas_v204_title_matches( $vi_id, $needle ) ) {
					continue;
				}
				$matches[ $vi_id ] = $vi_id;
			}
			++$page_number;
		} while ( $batch_count === $batch_size );
		$ids = array_values( $matches );
		usort(
			$ids,
			function ( $a, $b ) {
				$comparison = strnatcasecmp( get_the_title( $a ), get_the_title( $b ) );
				return $comparison ? $comparison : $a - $b;
			}
		);
		if ( $cacheable ) {
			wp_cache_set( $cache_key, $ids, 'vfhc_atlas_search', 120 ); }
	}
	$total    = count( $ids );
	$per_page = 12;
	$page     = max( 1, min( 500, absint( $page ) ) );
	$results  = array();
	foreach ( array_slice( $ids, ( $page - 1 ) * $per_page, $per_page ) as $vi_id ) {
		$dish = vfhc_atlas_v2_dish( $vi_id );
		if ( $dish ) {
			$results[] = $dish;
		}
	}
	return array(
		'results'  => $results,
		'has_more' => $page * $per_page < $total,
		'total'    => $total,
	);
}

add_action(
	'wp_ajax_vfhc_atlas_v2_search',
	function () {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Permission denied.' ), 403 );
		}
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_send_json_error( array( 'message' => 'POST required.' ), 405 );
		}
		check_ajax_referer( 'vfhc_atlas_v2_search', 'nonce' );
		if ( ! isset( $_POST['region'] ) || ! is_string( $_POST['region'] ) || ( isset( $_POST['query'] ) && ! is_string( $_POST['query'] ) ) || ( isset( $_POST['page'] ) && ( ! is_string( $_POST['page'] ) || ! ctype_digit( wp_unslash( $_POST['page'] ) ) ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Reject malformed page numbers before integer conversion.
			wp_send_json_error( array( 'message' => 'Invalid search parameters.' ), 400 );
		}
		$region = isset( $_POST['region'] ) ? sanitize_key( wp_unslash( $_POST['region'] ) ) : '';
		if ( ! in_array( $region, array( 'north', 'central', 'south' ), true ) ) {
			wp_send_json_error( array( 'message' => 'Invalid region.' ), 400 );
		}
		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : '';
		$query = function_exists( 'mb_substr' ) ? mb_substr( $query, 0, 80 ) : substr( $query, 0, 80 );
		$page  = isset( $_POST['page'] ) ? absint( wp_unslash( $_POST['page'] ) ) : 1;
		wp_send_json_success( vfhc_atlas_v201_find_dishes( $region, $query, $page ) );
	}
);
