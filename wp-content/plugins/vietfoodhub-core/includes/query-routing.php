<?php
/**
 * Query policy for public Dish / Recipe archives.
 * Kept byte-for-byte from Core v0.1.11.19 to preserve WordPress routing.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_search() ) {
			$query->set( 'post_type', array( 'vfh_dish', 'vfh_recipe' ) );
		}
		if ( $query->is_post_type_archive( array( 'vfh_dish', 'vfh_recipe' ) ) ) {
			$query->set( 'posts_per_page', 12 );
		}
	}
);

/**
 * Preserve old Dish archive filter links without invoking taxonomy routing.
 *
 * Before R15.1 the public archive used `vfh_region` as a GET parameter, which
 * collides with the query var registered for the taxonomy of the same name.
 * Normalizing only that archive's known filter values prevents a 404, without
 * changing taxonomy term routes or the registered taxonomy query var.
 *
 * @param array $query_vars Parsed WordPress query variables.
 * @return array
 */
function vfhc_legacy_dish_region_request( $query_vars ) {
	if ( ! is_array( $query_vars ) || ! isset( $query_vars['post_type'], $query_vars['vfh_region'] ) ) {
		return $query_vars;
	}

	if ( 'vfh_dish' !== $query_vars['post_type'] ) {
		return $query_vars;
	}

	// Only archive filter values are normalized. Taxonomy term URLs stay intact.
	$legacy_region = isset( $_GET['vfh_region'] ) && is_string( $_GET['vfh_region'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public filter.
		? sanitize_key( wp_unslash( $_GET['vfh_region'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only public filter.
	if ( in_array( $legacy_region, array( 'all', 'north', 'central', 'south' ), true ) ) {
		unset( $query_vars['vfh_region'] );
	}

	return $query_vars;
}
add_filter( 'request', 'vfhc_legacy_dish_region_request' );
