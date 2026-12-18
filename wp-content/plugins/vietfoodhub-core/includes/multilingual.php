<?php
/**
 * Shared integrity guards for Polylang and SCF relations.
 * These helpers never auto-translate or overwrite a user's content.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve WordPress / SCF post identifiers, including "post_123".
 *
 * @param mixed $value WordPress or SCF post identifier.
 */
function vfhc_post_id_from_context( $value ) {
	if ( is_object( $value ) && isset( $value->ID ) ) {
		return absint( $value->ID );
	}
	if ( is_numeric( $value ) ) {
		return absint( $value );
	}
	if ( is_string( $value ) && preg_match( '/^post_(\d+)$/', $value, $matches ) ) {
		return absint( $matches[1] );
	}
	return 0;
}

/**
 * Validate a Recipe's related Dish and language.
 *
 * @param int $recipe_id Recipe post ID.
 * @param int $dish_id Dish post ID.
 * @return true|WP_Error Reject known language mismatches and unassigned target languages.
 * New, as-yet-unassigned Recipes are checked once their language is available.
 */
function vfhc_validate_recipe_dish_relation( $recipe_id, $dish_id ) {
	$recipe_id = vfhc_post_id_from_context( $recipe_id );
	$dish_id   = vfhc_post_id_from_context( $dish_id );
	if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) ) {
		return new WP_Error( 'vfh_invalid_dish', __( 'Select an existing VietFoodHub Dish.', 'vietfoodhub-core' ) );
	}
	if ( $recipe_id && 'vfh_recipe' !== get_post_type( $recipe_id ) ) {
		return new WP_Error( 'vfh_invalid_recipe', __( 'The current post must be a VietFoodHub Recipe.', 'vietfoodhub-core' ) );
	}
	if ( function_exists( 'pll_get_post_language' ) ) {
		$dish_lang   = pll_get_post_language( $dish_id, 'slug' );
		$recipe_lang = $recipe_id ? pll_get_post_language( $recipe_id, 'slug' ) : false;
		if ( ! $dish_lang ) {
			return new WP_Error( 'vfh_dish_language_missing', __( 'Assign a language to the Dish before linking it.', 'vietfoodhub-core' ) );
		}
		if ( $recipe_lang && $recipe_lang !== $dish_lang ) {
			return new WP_Error( 'vfh_language_mismatch', __( 'Recipe and related Dish must use the same language (VI with VI, EN with EN).', 'vietfoodhub-core' ) );
		}
	}
	return true;
}

/**
 * Link translation pairs only if existing Polylang groups do not contradict them.
 *
 * @param mixed $vi_id Vietnamese post ID.
 * @param mixed $en_id English post ID.
 * @param mixed $kind Expected content type.
 * @return true|WP_Error.
 */
function vfhc_save_translation_pair_safely( $vi_id, $en_id, $kind ) {
	$vi_id = absint( $vi_id );
	$en_id = absint( $en_id );
	if ( ! $vi_id || ! $en_id || $vi_id === $en_id ) {
		return new WP_Error( 'vfh_invalid_pair', 'Translation pair must have two distinct IDs.' );
	}
	$is_term   = 'term' === $kind;
	$get_lang  = $is_term ? 'pll_get_term_language' : 'pll_get_post_language';
	$get_pair  = $is_term ? 'pll_get_term_translations' : 'pll_get_post_translations';
	$save_pair = $is_term ? 'pll_save_term_translations' : 'pll_save_post_translations';
	if ( ! function_exists( $get_lang ) || ! function_exists( $save_pair ) || ! function_exists( $get_pair ) ) {
		return new WP_Error( 'vfh_polylang_unavailable', 'Polylang translation API is unavailable.' );
	}
	if ( 'vi' !== $get_lang( $vi_id, 'slug' ) || 'en' !== $get_lang( $en_id, 'slug' ) ) {
		return new WP_Error( 'vfh_pair_language', 'Translation pair languages are not VI and EN.' );
	}
	if ( $is_term ) {
		$vi_term = get_term( $vi_id );
		$en_term = get_term( $en_id );
		if ( ! $vi_term || ! $en_term || is_wp_error( $vi_term ) || is_wp_error( $en_term ) || $vi_term->taxonomy !== $en_term->taxonomy ) {
			return new WP_Error( 'vfh_pair_type', 'Translation terms must use the same taxonomy.' );
		}
	} elseif ( get_post_type( $vi_id ) !== get_post_type( $en_id ) ) {
		return new WP_Error( 'vfh_pair_type', 'Translation posts must use the same post type.' );
	}
	foreach ( array( $vi_id, $en_id ) as $id ) {
		$existing = $get_pair( $id );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}
		if ( ( isset( $existing['vi'] ) && (int) $existing['vi'] !== $vi_id ) ||
			( isset( $existing['en'] ) && (int) $existing['en'] !== $en_id ) ) {
			return new WP_Error( 'vfh_pair_conflict', 'An existing translation group links to a different post/term; no changes made.' );
		}
	}
	$save_pair(
		array(
			'vi' => $vi_id,
			'en' => $en_id,
		)
	);
	$linked = $get_pair( $vi_id );
	if ( ! is_array( $linked ) || (int) ( $linked['vi'] ?? 0 ) !== $vi_id || (int) ( $linked['en'] ?? 0 ) !== $en_id ) {
		return new WP_Error( 'vfh_pair_not_saved', 'Translation pair could not be verified after saving.' );
	}
	return true;
}
