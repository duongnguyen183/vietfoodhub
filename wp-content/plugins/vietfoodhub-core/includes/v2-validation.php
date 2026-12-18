<?php
/**
 * Validation for Atlas fields without automatic data migration.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accept term_12 / vfh_region_12 / raw numeric IDs.
 *
 * @param mixed $value Term identifier from WordPress or SCF.
 */
function vfhc_v2_term_id( $value ) {
	if ( is_object( $value ) && isset( $value->term_id ) ) {
		return absint( $value->term_id );
	}
	if ( is_numeric( $value ) ) {
		return absint( $value );
	}
	if ( is_string( $value ) && preg_match( '/^(?:term|vfh_region)_(\d+)$/', $value, $m ) ) {
		return absint( $m[1] );
	}
	return 0;
}

/**
 * Resolve the term ID from the current editor request.
 */
function vfhc_v2_editor_term_id() {
	if ( function_exists( 'acf_get_form_data' ) ) {
		$id = vfhc_v2_term_id( acf_get_form_data( 'post_id' ) );
		if ( $id ) {
			return $id;
		}
	}
	foreach ( array( 'tag_ID', 'term_id' ) as $key ) {
		// Read-only taxonomy editor ID used for SCF value validation; no term is saved here.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- SCF owns the term save and nonce verification.
		if ( isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ) {
			return vfhc_v2_term_id( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
	}
	return 0;
}

/**
 * Validate a referenced Dish against its source content.
 *
 * @param string $source_type Source post type.
 * @param int    $source_id Source post ID.
 * @param mixed  $dish_value Submitted Dish reference.
 * @return true|WP_Error.
 */
function vfhc_v2_validate_dish_reference( $source_type, $source_id, $dish_value ) {
	if ( empty( $dish_value ) ) {
		return true; } // Optional curator selections.
	$dish_id = vfhc_post_id_from_context( $dish_value );
	if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || 'publish' !== get_post_status( $dish_id ) ) {
		return new WP_Error( 'vfh_v2_dish', 'Choose an existing published Dish.' );
	}
	if ( 'page' === $source_type ) {
		$source_id = vfhc_post_id_from_context( $source_id );
		if ( ! $source_id || ! in_array( $source_id, vfhc_v2_home_ids(), true ) ) {
			return new WP_Error( 'vfh_v2_home', 'These selections belong to a static Homepage VI/EN, not an ordinary Page.' );
		}
		$source_lang = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $source_id, 'slug' ) : '';
	} elseif ( 'term' === $source_type ) {
		$source_id = vfhc_v2_term_id( $source_id );
		$term      = $source_id ? get_term( $source_id, 'vfh_region' ) : null;
		if ( ! $term || is_wp_error( $term ) || 'vfh_region' !== $term->taxonomy ) {
			return new WP_Error( 'vfh_v2_region', 'Create and assign a Region language before choosing a spotlight Dish.' );
		}
		if ( ! has_term( $source_id, 'vfh_region', $dish_id ) ) {
			return new WP_Error( 'vfh_v2_region_relation', 'The spotlight Dish must belong to this exact Region term.' );
		}
		$source_lang = function_exists( 'pll_get_term_language' ) ? pll_get_term_language( $source_id, 'slug' ) : '';
	} else {
		return new WP_Error( 'vfh_v2_source', 'Invalid curator source.' );
	}
	if ( function_exists( 'pll_get_post_language' ) ) {
		$dish_lang = pll_get_post_language( $dish_id, 'slug' );
		if ( ! in_array( $source_lang, array( 'vi', 'en' ), true ) || $dish_lang !== $source_lang ) {
			return new WP_Error( 'vfh_v2_lang', 'Select a Dish in the SAME language as this Homepage or Region.' );
		}
	}
	return true;
}

/**
 * Validate the canonical region key for a Region term.
 *
 * @param int    $term_id Region term ID.
 * @param string $key Canonical region key.
 * @return true|WP_Error.
 */
function vfhc_v2_validate_region_key( $term_id, $key ) {
	if ( '' === (string) $key || null === $key ) {
		return true; } // Existing terms remain editable; audit warns until configured.
	if ( ! in_array( $key, array( 'north', 'central', 'south' ), true ) ) {
		return new WP_Error( 'vfh_v2_key', 'Atlas identity must be north, central, or south.' );
	}
	$term_id = vfhc_v2_term_id( $term_id );
	if ( ! $term_id ) {
		return new WP_Error( 'vfh_v2_term_first', 'Save the Region term first, then choose Atlas identity.' );
	}
	$term = get_term( $term_id, 'vfh_region' );
	if ( ! $term || is_wp_error( $term ) || 'vfh_region' !== $term->taxonomy ) {
		return new WP_Error( 'vfh_v2_key_context', 'Atlas identity can only be set on a Region term.' );
	}
	$lang = function_exists( 'pll_get_term_language' ) ? pll_get_term_language( $term_id, 'slug' ) : '';
	if ( function_exists( 'pll_get_term_language' ) && ! in_array( $lang, array( 'vi', 'en' ), true ) ) {
		return new WP_Error( 'vfh_v2_key_language', 'Assign a VI or EN language to the Region first.' );
	}
	$terms = get_terms(
		array(
			'taxonomy'   => 'vfh_region',
			'hide_empty' => false,
			'number'     => 0,
			'lang'       => '',
		)
	);
	if ( is_wp_error( $terms ) ) {
		return $terms;
	}
	foreach ( (array) $terms as $other ) {
		if ( (int) $other->term_id === $term_id ) {
			continue;
		}
		if ( (string) get_term_meta( $other->term_id, 'vfh_atlas_region_key', true ) !== $key ) {
			continue;
		}
		if ( ! function_exists( 'pll_get_term_language' ) || pll_get_term_language( $other->term_id, 'slug' ) === $lang ) {
			return new WP_Error( 'vfh_v2_duplicate_region', 'Another Region in this language already uses the chosen Atlas identity.' );
		}
	}
	if ( function_exists( 'pll_get_term_translations' ) ) {
		$pairs = pll_get_term_translations( $term_id );
		foreach ( (array) $pairs as $partner ) {
			$partner = absint( $partner );
			if ( ! $partner || $partner === $term_id ) {
				continue;
			}
			$existing = get_term_meta( $partner, 'vfh_atlas_region_key', true );
			if ( $existing && $existing !== $key ) {
				return new WP_Error( 'vfh_v2_pair_region', 'The linked translation already has a different Atlas identity.' );
			}
		}
	}
	return true;
}

/**
 * Validate the submitted structured ingredient rows.
 *
 * @param array $rows Submitted ingredient rows.
 * @return true|WP_Error.
 */
function vfhc_v2_validate_ingredient_rows( $rows ) {
	if ( ! is_array( $rows ) ) {
		return empty( $rows ) ? true : new WP_Error( 'vfh_v2_rows', 'Ingredient stories must be a repeater.' );
	}
	unset( $rows['acfcloneindex'] );
	$seen = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			return new WP_Error( 'vfh_v2_row', 'Ingredient story row is malformed.' );
		}
		$key   = trim( (string) ( $row['field_vfh_ingredient_key'] ?? $row['vfh_ingredient_key'] ?? '' ) );
		$label = trim( (string) ( $row['field_vfh_ingredient_label'] ?? $row['vfh_ingredient_label'] ?? '' ) );
		$note  = trim( (string) ( $row['field_vfh_ingredient_note'] ?? $row['vfh_ingredient_note'] ?? '' ) );
		$image = $row['field_vfh_ingredient_image'] ?? $row['vfh_ingredient_image'] ?? 0;
		if ( ! preg_match( '/^[a-z0-9_]{2,40}$/', $key ) ) {
			return new WP_Error( 'vfh_v2_ingredient_key', 'Use a unique lowercase ASCII key (2–40 characters; letters, digits, underscores).' );
		}
		if ( isset( $seen[ $key ] ) ) {
			return new WP_Error( 'vfh_v2_ingredient_duplicate', 'Duplicate ingredient keys are not allowed in one Dish.' );
		}
		if ( '' === $label || '' === $note ) {
			return new WP_Error( 'vfh_v2_ingredient_content', 'Each ingredient story needs a translated label and explanatory note.' );
		}
		if ( $image && ( ! absint( $image ) || ! wp_attachment_is_image( absint( $image ) ) ) ) {
			return new WP_Error( 'vfh_v2_image', 'Choose a valid Media Library image.' );
		}
		$seen[ $key ] = true;
	}
	return true;
}

/**
 * Validate an optional HTTPS URL.
 *
 * @param mixed $value Submitted URL.
 */
function vfhc_v2_validate_https( $value ) {
	if ( ! $value ) {
		return true;
	}
	return is_string( $value ) && filter_var( $value, FILTER_VALIDATE_URL ) && 'https' === strtolower( (string) wp_parse_url( $value, PHP_URL_SCHEME ) )
		? true : new WP_Error( 'vfh_v2_https', 'Story source URL must be a valid HTTPS URL.' );
}

/** Validate field values on editor submit; preserve existing data when simple fields are changed programmatically. */
foreach ( array(
	'field_vfh_home_inside_dish'     => 'page',
	'field_vfh_home_story_dish'      => 'page',
	'field_vfh_atlas_spotlight_dish' => 'term',
) as $field_key => $source_type ) {
	add_filter(
		'acf/validate_value/key=' . $field_key,
		function ( $valid, $value ) use ( $source_type ) {
			if ( true !== $valid ) {
				return $valid;
			}
			$source = 'page' === $source_type ? vfhc_editor_post_id() : vfhc_v2_editor_term_id();
			$check  = vfhc_v2_validate_dish_reference( $source_type, $source, $value );
			return is_wp_error( $check ) ? $check->get_error_message() : true;
		},
		10,
		2
	);
	add_filter(
		'acf/update_value/key=' . $field_key,
		function ( $value, $post_id, $field ) use ( $source_type ) {
			$source_id = 'page' === $source_type ? vfhc_post_id_from_context( $post_id ) : vfhc_v2_term_id( $post_id );
			$check     = vfhc_v2_validate_dish_reference( $source_type, $source_id, $value );
			if ( true === $check ) {
				return $value ? vfhc_post_id_from_context( $value ) : '';
			}
			$meta_key = $field['name'] ?? '';
			$old      = 'page' === $source_type ? get_post_meta( $source_id, $meta_key, true ) : get_term_meta( $source_id, $meta_key, true );
			return true === vfhc_v2_validate_dish_reference( $source_type, $source_id, $old ) ? $old : '';
		},
		10,
		3
	);
	add_filter(
		'acf/fields/post_object/query/key=' . $field_key,
		function ( $args, $field, $post_id ) use ( $source_type ) {
			$source_id           = 'page' === $source_type ? vfhc_post_id_from_context( $post_id ) : vfhc_v2_term_id( $post_id );
			$args['post_type']   = array( 'vfh_dish' );
			$args['post_status'] = array( 'publish' );
			$lang                = 'page' === $source_type
			? ( $source_id && function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $source_id, 'slug' ) : '' )
			: ( $source_id && function_exists( 'pll_get_term_language' ) ? pll_get_term_language( $source_id, 'slug' ) : '' );
			if ( $lang ) {
				$args['lang']             = $lang;
				$args['suppress_filters'] = false;
			}
			if ( 'term' === $source_type && $source_id ) {
				$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Region-scoped SCF selector must filter on the registered taxonomy.
					array(
						'taxonomy' => 'vfh_region',
						'field'    => 'term_id',
						'terms'    => array( $source_id ),
					),
				);
			}
			return $args;
		},
		10,
		3
	);
}

add_filter(
	'acf/validate_value/key=field_vfh_atlas_region_key',
	function ( $valid, $value ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$check = vfhc_v2_validate_region_key( vfhc_v2_editor_term_id(), $value );
		return is_wp_error( $check ) ? $check->get_error_message() : true;
	},
	10,
	2
);
add_filter(
	'acf/update_value/key=field_vfh_atlas_region_key',
	function ( $value, $post_id ) {
		$term_id = vfhc_v2_term_id( $post_id );
		if ( true === vfhc_v2_validate_region_key( $term_id, $value ) ) {
			return $value;
		}
		return get_term_meta( $term_id, 'vfh_atlas_region_key', true );
	},
	10,
	2
);

add_filter(
	'acf/validate_value/key=field_vfh_ingredient_stories',
	function ( $valid, $rows ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$check = vfhc_v2_validate_ingredient_rows( $rows );
		return is_wp_error( $check ) ? $check->get_error_message() : true;
	},
	10,
	2
);
add_filter(
	'acf/validate_value/key=field_vfh_story_source_url',
	function ( $valid, $value ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$check = vfhc_v2_validate_https( $value );
		return is_wp_error( $check ) ? $check->get_error_message() : true;
	},
	10,
	2
);
add_filter(
	'acf/update_value/key=field_vfh_story_source_url',
	function ( $value, $post_id ) {
		if ( true === vfhc_v2_validate_https( $value ) ) {
			return $value;
		}
		$id = vfhc_post_id_from_context( $post_id );
		return get_post_meta( $id, 'vfh_story_source_url', true );
	},
	10,
	2
);
foreach ( array( 'field_vfh_atlas_hero_image', 'field_vfh_ingredient_image' ) as $field_key ) {
	add_filter(
		'acf/validate_value/key=' . $field_key,
		function ( $valid, $value ) {
			if ( true !== $valid ) {
				return $valid;
			}
			return ! $value || wp_attachment_is_image( absint( $value ) ) ? true : 'Select a valid image attachment.';
		},
		10,
		2
	);
}
