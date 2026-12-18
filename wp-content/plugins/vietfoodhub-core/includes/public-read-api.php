<?php
/**
 * Public read models (R2 v1.0).
 *
 * Stable, read-only arrays for Theme integrations. The Homepage Atlas consumes
 * vfhc_get_atlas_view_data(); internal Curator helpers remain Core-owned.
 * No post/meta/option writes, no hidden migration and no caching across requests.
 * Callers must escape text/URLs when rendering HTML.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Schema version for consumers. Bump only for a breaking shape change. */
function vfhc_read_api_version() {
	return '1.0';
}

/**
 * SCF read adapter. Explicit fallback is safe for data written before SCF
 * registration; a value of 0 is meaningful and must not be overwritten.
 *
 * @param int    $post_id WordPress post ID.
 * @param string $field SCF field name, never untrusted free-form input.
 * @return mixed.
 */
function vfhc_read_api_field( $post_id, $field ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || ! is_string( $field ) || ! preg_match( '/^vfh_[a-z0-9_]+$/', $field ) ) {
		return null;
	}
	$value = function_exists( 'get_field' ) ? get_field( $field, $post_id ) : null;
	if ( null === $value || false === $value ) {
		$value = get_post_meta( $post_id, $field, true );
	}
	return $value;
}

/**
 * Normalize a post-object ID regardless of SCF return_format.
 *
 * @param mixed $value SCF post-object value.
 */
function vfhc_read_api_post_id( $value ) {
	if ( is_array( $value ) && isset( $value['ID'] ) ) {
		return absint( $value['ID'] );
	}
	return vfhc_post_id_from_context( $value );
}

/**
 * Language of a post; blank if Polylang is not active or unassigned.
 *
 * @param int $post_id Post ID.
 */
function vfhc_read_api_language( $post_id ) {
	return function_exists( 'pll_get_post_language' )
		? (string) pll_get_post_language( absint( $post_id ), 'slug' ) : '';
}

/**
 * Read a public Dish without switching language or editing its geography.
 *
 * @param int $post_id Post ID.
 * @return array|null Published Dish view data, otherwise null.
 */
function vfhc_get_dish_view_data( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'vfh_dish' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return null;
	}
	$language   = vfhc_read_api_language( $post_id );
	$vi_id      = function_exists( 'pll_get_post' ) ? absint( pll_get_post( $post_id, 'vi' ) ) : 0;
	$en_id      = function_exists( 'pll_get_post' ) ? absint( pll_get_post( $post_id, 'en' ) ) : 0;
	$artwork    = vfhc_read_api_field( $post_id, 'vfh_atlas_artwork' );
	$artwork_id = vfhc_read_api_post_id( $artwork );
	$image      = get_post_thumbnail_id( $post_id );
	$geo        = vfhc_geo_origin_for_dish( $post_id );
	return array(
		'id'                => $post_id,
		'language'          => $language,
		'vi_id'             => $vi_id,
		'en_id'             => $en_id,
		'title'             => get_the_title( $post_id ),
		'excerpt'           => get_the_excerpt( $post_id ),
		'url'               => (string) get_permalink( $post_id ),
		'region'            => vfhc_atlas_v2_region( $post_id ),
		'featured_image_id' => absint( $image ),
		'atlas_artwork_id'  => $artwork_id,
		'geo'               => $geo,
	);
}

/**
 * Read a public Recipe, exposing the actual same-language Dish link only.
 *
 * Ingredient and step arrays intentionally stay in SCF's original schema;
 * normalization of those user-authored rows belongs to R4.
 *
 * @param int $post_id Post ID.
 * @return array|null Published Recipe view data, otherwise null.
 */
function vfhc_get_recipe_view_data( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'vfh_recipe' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return null;
	}
	$dish_id        = vfhc_read_api_post_id( vfhc_read_api_field( $post_id, 'vfh_related_dish' ) );
	$relation_valid = $dish_id && 'publish' === get_post_status( $dish_id )
		&& true === vfhc_validate_recipe_dish_relation( $post_id, $dish_id );
	$ingredients    = vfhc_read_api_field( $post_id, 'vfh_ingredients' );
	$steps          = vfhc_read_api_field( $post_id, 'vfh_steps' );
	$prep           = vfhc_read_api_field( $post_id, 'vfh_prep' );
	$cook           = vfhc_read_api_field( $post_id, 'vfh_cook' );
	$servings       = vfhc_read_api_field( $post_id, 'vfh_servings' );
	return array(
		'id'                => $post_id,
		'language'          => vfhc_read_api_language( $post_id ),
		'title'             => get_the_title( $post_id ),
		'excerpt'           => get_the_excerpt( $post_id ),
		'url'               => (string) get_permalink( $post_id ),
		'featured_image_id' => absint( get_post_thumbnail_id( $post_id ) ),
		'related_dish_id'   => $relation_valid ? $dish_id : 0,
		'relation_valid'    => (bool) $relation_valid,
		'prep_minutes'      => is_numeric( $prep ) ? max( 0, (int) $prep ) : 0,
		'cook_minutes'      => is_numeric( $cook ) ? max( 0, (int) $cook ) : 0,
		'servings'          => is_numeric( $servings ) ? max( 1, (int) $servings ) : 1,
		'ingredients'       => is_array( $ingredients ) ? array_values( $ingredients ) : array(),
		'steps'             => is_array( $steps ) ? array_values( $steps ) : array(),
	);
}

/**
 * Versioned name for existing canonical VI/EN Geographic Origin reader.
 *
 * @param int $dish_id Dish post ID.
 * @return array Same keys as vfhc_geo_origin_for_dish(): verified, canonical_id,.
 *               place, latitude, longitude.
 */
function vfhc_get_geo_origin( $dish_id ) {
	return vfhc_geo_origin_for_dish( $dish_id );
}

/**
 * Public Atlas read model. Curation order and Hero selections are unchanged;
 * ineligible or no-longer-published dishes are never emitted as public cards.
 * Does not write stage/active options or modify selected Dish IDs.
 *
 * @return array|null v1 view data or null before a curated configuration exists.
 */
function vfhc_get_atlas_view_data() {
	$config = vfhc_atlas_v2_config();
	if ( ! is_array( $config ) ) {
		return null;
	}
	$regions = array();
	foreach ( array( 'north', 'central', 'south' ) as $region ) {
		$cards        = array();
		$selected_ids = isset( $config['regions'][ $region ] ) && is_array( $config['regions'][ $region ] )
			? $config['regions'][ $region ] : array();
		foreach ( $selected_ids as $id ) {
			$dish = vfhc_atlas_v2_dish( absint( $id ) );
			if ( ! is_array( $dish ) || empty( $dish['eligible'] ) || $region !== $dish['region'] ) {
				continue;
			}
			$dish['geo'] = vfhc_get_geo_origin( $dish['id'] );
			$cards[]     = $dish;
		}
		$hero_id            = absint( $config['heroes'][ $region ] ?? 0 );
		$visible            = array_column( $cards, 'id' );
		$regions[ $region ] = array(
			'hero_id' => in_array( $hero_id, $visible, true ) ? $hero_id : 0,
			'dishes'  => $cards,
		);
	}
	return array(
		'schema_version' => vfhc_read_api_version(),
		'regions'        => $regions,
	);
}
