<?php
/**
 * SCF field validation, language-safe selection and search alias normalization.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Language-safe searchable Post Object query is registered in recipe-link-workflow.php. */
/** Show an actionable SCF field error instead of silently changing the relation to 0. */
add_filter(
	'acf/validate_value/key=field_vfh_related_dish',
	function ( $valid, $value ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$recipe_id = 0;
		// Read-only SCF validation context; the update_value hook separately verifies the real post ID.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Validation only, never writes this submitted ID.
		if ( isset( $_POST['post_ID'] ) ) {
			$recipe_id = is_scalar( $_POST['post_ID'] ) ? absint( wp_unslash( $_POST['post_ID'] ) ) : 0;
		} elseif ( isset( $GLOBALS['post']->ID ) ) {
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			$recipe_id = absint( $GLOBALS['post']->ID );
		}
		$result = vfhc_validate_recipe_dish_relation( $recipe_id, $value );
		return is_wp_error( $result ) ? $result->get_error_message() : true;
	},
	10,
	2
);

/** Defense-in-depth: do not persist invalid cross-language/invalid Dish IDs via SCF. */
add_filter(
	'acf/update_value/key=field_vfh_related_dish',
	function ( $value, $post_id ) {
		$recipe_id = vfhc_post_id_from_context( $post_id );
		if ( true === vfhc_validate_recipe_dish_relation( $recipe_id, $value ) ) {
			return vfhc_post_id_from_context( $value );
		}
		// Keep a previously valid relation when a bad request bypasses UI validation.
		$previous = $recipe_id ? get_post_meta( $recipe_id, 'vfh_related_dish', true ) : 0;
		return true === vfhc_validate_recipe_dish_relation( $recipe_id, $previous ) ? absint( $previous ) : 0;
	},
	10,
	2
);

/** Only offer same-language published Dishes inside a Homepage's slider. */
add_filter(
	'acf/fields/post_object/query/key=field_vfh_slide_dish',
	function ( $args, $field, $post_id ) {
		$page_id             = vfhc_post_id_from_context( $post_id );
		$lang                = $page_id && function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $page_id, 'slug' ) : false;
		$args['post_type']   = array( 'vfh_dish' );
		$args['post_status'] = array( 'publish' );
		if ( $lang ) {
			$args['lang']             = $lang;
			$args['suppress_filters'] = false;
		}
		return $args;
	},
	10,
	3
);

/**
 * Protect optional search aliases from HTML, overlong input and broad imports.
 * Empty remains an empty value; no published Post data is modified by registration.
 *
 * @param mixed $value Editor text.
 * @return string[] Clean alias lines.
 */
function vfhc_search_alias_lines( $value ) {
	if ( ! is_string( $value ) || '' === trim( $value ) ) {
		return array();
	}
	$lines = preg_split( '/\r\n|\r|\n/u', $value );
	if ( ! is_array( $lines ) ) {
		return array();
	}
	$clean = array();
	foreach ( $lines as $line ) {
		$line = trim( sanitize_text_field( $line ) );
		if ( '' !== $line ) {
			$clean[] = $line;
		}
	}
	return $clean;
}

/**
 * WordPress character length independent of optional mbstring extension.
 *
 * @param string $value UTF-8 string.
 * @return int Unicode character count.
 */
function vfhc_search_alias_length( $value ) {
	$chars = preg_split( '//u', $value, -1, PREG_SPLIT_NO_EMPTY );
	return is_array( $chars ) ? count( $chars ) : PHP_INT_MAX;
}

add_filter(
	'acf/validate_value/name=vfh_search_aliases',
	static function ( $valid, $value ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$aliases = vfhc_search_alias_lines( $value );
		if ( count( $aliases ) > 12 ) {
			return 'Enter at most 12 search aliases (one per line).';
		}
		foreach ( $aliases as $alias ) {
			if ( vfhc_search_alias_length( $alias ) > 100 ) {
				return 'Each search alias must contain no more than 100 characters.';
			}
		}
		return true;
	},
	10,
	2
);

add_filter(
	'acf/update_value/name=vfh_search_aliases',
	static function ( $value ) {
		$aliases    = array_slice( vfhc_search_alias_lines( $value ), 0, 12 );
		$normalized = array_map(
			static function ( $alias ) {
				$characters = preg_split( '//u', $alias, 101, PREG_SPLIT_NO_EMPTY );
				return is_array( $characters ) ? implode( '', array_slice( $characters, 0, 100 ) ) : '';
			},
			$aliases
		);
		return implode( "\n", $normalized );
	}
);
