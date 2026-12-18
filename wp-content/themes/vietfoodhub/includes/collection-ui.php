<?php
/**
 * Collection modules and localized display helpers.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/collection-search.php';
require_once __DIR__ . '/collection-query.php';
require_once __DIR__ . '/collection-admin.php';

/**
 * Format duration in user-facing Vietnamese/English; never invent missing values.
 *
 * @param mixed  $minutes Stored duration in minutes.
 * @param string $lang Language slug.
 */
function vfh_collection_duration( $minutes, $lang = '' ) {
	$minutes = max( 0, (int) $minutes );
	if ( ! $minutes ) {
		return '';
	}
	$lang         = $lang ? $lang : vfh_lang();
	$hours        = intdiv( $minutes, 60 );
	$remainder    = $minutes % 60;
	$hour_label   = 'vi' === $lang ? 'giờ' : 'hr';
	$minute_label = 'vi' === $lang ? 'phút' : 'min';
	return trim( ( $hours ? $hours . ' ' . $hour_label . ' ' : '' ) . ( $remainder ? $remainder . ' ' . $minute_label : '' ) );
}

/**
 * Display the native Vietnamese name prominently on EN collection cards.
 *
 * @param string $title Post title.
 * @param mixed  $vietnamese Local Vietnamese Dish name.
 * @param string $language Content language slug.
 */
function vfh_collection_dish_names( $title, $vietnamese, $language ) {
	$title      = trim( (string) $title );
	$vietnamese = trim( (string) $vietnamese );
	if ( 'en' !== $language || '' === $vietnamese ) {
		return array( $title, '' );
	}
	if ( false === strpos( $title, '—' ) ) {
		return array( $vietnamese, vfh_collection_normalize( $title ) !== vfh_collection_normalize( $vietnamese ) ? $title : '' );
	}
	$parts  = explode( '—', $title, 2 );
	$second = trim( $parts[1] );
	$first  = trim( $parts[0] );
	// Don't discard place names and context from editorial titles that differ.
	if ( vfh_collection_normalize( $first ) !== vfh_collection_normalize( $vietnamese ) ) {
		return array( $vietnamese, $title );
	}
	return array( $vietnamese, $second );
}

/**
 * Pair the culturally meaningful Vietnamese Dish name with Recipe copy on EN.
 *
 * @param int $recipe_id Recipe post ID.
 */
function vfh_collection_recipe_names( $recipe_id ) {
	$title = get_the_title( $recipe_id );
	if ( 'en' !== vfh_lang() ) {
		// Reviewed editorial titles use exactly one spaced em dash. Never alter the stored title.
		if ( 1 === substr_count( $title, ' — ' ) ) {
			$parts = array_map( 'trim', explode( ' — ', $title, 2 ) );
			if ( '' !== $parts[0] && '' !== $parts[1] ) {
				return $parts;
			}
		}
		return array( $title, '' );
	}
	$dish_id = function_exists( 'vfh_dish_id' ) ? vfh_dish_id( $recipe_id ) : 0;
	$vi      = $dish_id && function_exists( 'vfh_dish_local_name' ) ? trim( (string) vfh_dish_local_name( $dish_id ) ) : '';
	return '' !== $vi ? array( $vi, $title ) : array( $title, '' );
}
