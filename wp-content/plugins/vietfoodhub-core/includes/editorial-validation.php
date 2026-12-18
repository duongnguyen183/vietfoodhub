<?php
/**
 * Defensive selection rules for the v0.1.5 homepage; no edits to other posts are made.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether enabled is active.
 *
 * @param mixed $value Stored selection flag.
 */
function vfhc_is_enabled( $value ) {
	return in_array( $value, array( 1, '1', true ), true );
}

/**
 * Validate a homepage selection before saving.
 *
 * @param int    $post_id Post ID.
 * @param string $key Field key.
 * @param mixed  $value Submitted selection value.
 * @return true|WP_Error.
 */
function vfhc_validate_home_selection( $post_id, $key, $value ) {
	$post_id = vfhc_post_id_from_context( $post_id );
	if ( ! in_array( $key, array( 'vfh_home_hero', 'vfh_home_featured' ), true ) || ! vfhc_is_enabled( $value ) ) {
		return true;
	}
	if ( ! $post_id || 'vfh_dish' !== get_post_type( $post_id ) ) {
		return new WP_Error( 'vfh_selection_context', 'Save this Dish first, then select its Homepage role.' );
	}
	// Reserve slots for non-trash drafts too: they cannot create a conflict on publication.
	$lang = '';
	if ( function_exists( 'pll_get_post_language' ) ) {
		$lang = pll_get_post_language( $post_id, 'slug' );
		if ( ! in_array( $lang, array( 'vi', 'en' ), true ) ) {
			return new WP_Error( 'vfh_selection_language', 'Assign the Dish language (VI or EN) before selecting Hero or Featured.' );
		}
	}
	$args = array(
		'post_type'        => 'vfh_dish',
		'post_status'      => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'posts_per_page'   => -1,
		'fields'           => 'ids',
		'no_found_rows'    => true,
		'suppress_filters' => false,
		'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Uniqueness check requires the stored editorial flag across eligible posts; retain all statuses.
			array(
				'key'     => $key,
				'value'   => '1',
				'compare' => '=',
			),
		),
	);
	if ( $lang ) {
		$args['lang'] = $lang;
	}
	$selected = get_posts( $args );
	$others   = array();
	foreach ( $selected as $candidate ) {
		$id = vfhc_post_id_from_context( $candidate );
		if ( $post_id !== $id ) {
			$others[] = $id;
		}
	}
	$limit = 'vfh_home_hero' === $key ? 1 : 3;
	if ( count( $others ) >= $limit ) {
		$msg = 1 === $limit ? 'A Hero is already selected for this language. Uncheck that Dish first.' : 'Three Featured Dishes are already selected for this language. Uncheck one first.';
		return new WP_Error( 'vfh_selection_limit', $msg );
	}
	$opposite     = 'vfh_home_hero' === $key ? 'vfh_home_featured' : 'vfh_home_hero';
	$other_active = vfhc_is_enabled( get_post_meta( $post_id, $opposite, true ) );
	// In a single SCF save, use submitted values instead of stale DB values.
	// Read-only comparison during SCF validation; the SCF save endpoint owns nonce verification.
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- Reading editor values for validation only; no mutation here.
	if ( isset( $_POST['acf'] ) && is_array( $_POST['acf'] ) ) {
		$values = map_deep( wp_unslash( $_POST['acf'] ), 'sanitize_text_field' );
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$opposite_field = 'vfh_home_hero' === $opposite ? 'field_vfh_home_hero' : 'field_vfh_home_featured';
		if ( array_key_exists( $opposite_field, $values ) ) {
			$other_active = vfhc_is_enabled( $values[ $opposite_field ] );
		}
	}
	if ( $other_active ) {
		return new WP_Error( 'vfh_selection_overlap', 'The same Dish cannot be both Hero and Featured. Uncheck its other role first.' );
	}
	return true;
}

/** SCF/ACF and both block/classic editors supply different form ID contexts. */
function vfhc_editor_post_id() {
	foreach ( array( 'post_ID', '_acf_post_id', 'post_id' ) as $param ) {
		// Read-only editor context resolution; the actual SCF update callback gets its own post ID.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- No post write is performed here.
		if ( isset( $_POST[ $param ] ) && is_string( $_POST[ $param ] ) ) {
			$id = vfhc_post_id_from_context( sanitize_text_field( wp_unslash( $_POST[ $param ] ) ) );
			// phpcs:enable WordPress.Security.NonceVerification.Missing
			if ( $id ) {
				return $id;
			}
		}
	}
	if ( function_exists( 'acf_get_form_data' ) ) {
		$id = vfhc_post_id_from_context( acf_get_form_data( 'post_id' ) );
		if ( $id ) {
			return $id;
		}
	}
	return isset( $GLOBALS['post']->ID ) ? absint( $GLOBALS['post']->ID ) : 0;
}

foreach ( array(
	'field_vfh_home_hero'     => 'vfh_home_hero',
	'field_vfh_home_featured' => 'vfh_home_featured',
) as $field_key => $meta_key ) {
	add_filter(
		'acf/validate_value/key=' . $field_key,
		function ( $valid, $value ) use ( $meta_key ) {
			if ( true !== $valid ) {
				return $valid;
			}
			$id    = vfhc_editor_post_id();
			$check = vfhc_validate_home_selection( $id, $meta_key, $value );
			return is_wp_error( $check ) ? $check->get_error_message() : true;
		},
		10,
		2
	);

	add_filter(
		'acf/update_value/key=' . $field_key,
		function ( $value, $post_id ) use ( $meta_key ) {
			if ( ! vfhc_is_enabled( $value ) ) {
				return $value;
			}
			$id    = vfhc_post_id_from_context( $post_id );
			$check = vfhc_validate_home_selection( $id, $meta_key, $value );
			// Reject invalid programmatic updates too, while retaining the previous editor choice.
			return is_wp_error( $check ) ? ( $id ? get_post_meta( $id, $meta_key, true ) : 0 ) : $value;
		},
		10,
		2
	);
}

/**
 * Validate the VI/EN Homepage slider before SCF stores repeater rows.
 * Rows intentionally remain on their own translated Homepage page.
 *
 * @param int   $page_id Homepage post ID.
 * @param array $rows Submitted homepage slider rows.
 * @return true|WP_Error.
 */
function vfhc_validate_slider_rows( $page_id, $rows ) {
	$page_id = vfhc_post_id_from_context( $page_id );
	if ( ! is_array( $rows ) ) {
		return empty( $rows ) ? true : new WP_Error( 'vfh_slider_type', 'Hero slides must be an SCF repeater.' );
	}
	// Gutenberg/SCF may include a non-content clone row; ignore it.
	unset( $rows['acfcloneindex'] );
	if ( count( $rows ) > 3 ) {
		return new WP_Error( 'vfh_slider_max', 'Use at most 3 Hero slides per Homepage.' );
	}
	if ( ! $rows ) {
		return true; } // Empty means legacy Hero + Featured fallback.
	if ( ! $page_id || 'page' !== get_post_type( $page_id ) ) {
		return new WP_Error( 'vfh_slider_page', 'Save the Homepage page first, then configure Hero slides.' );
	}
	$lang = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( $page_id, 'slug' ) : '';
	if ( function_exists( 'pll_get_post_language' ) && ! in_array( $lang, array( 'vi', 'en' ), true ) ) {
		return new WP_Error( 'vfh_slider_lang', 'Assign the Homepage language (VI or EN) first.' );
	}
	$seen = array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			return new WP_Error( 'vfh_slider_row', 'Hero slide row is malformed.' );
		}
		$dish    = $row['field_vfh_slide_dish'] ?? $row['vfh_slide_dish'] ?? 0;
		$dish_id = vfhc_post_id_from_context( $dish );
		if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || 'publish' !== get_post_status( $dish_id ) ) {
			return new WP_Error( 'vfh_slider_dish', 'Every Hero slide must reference a published Dish.' );
		}
		if ( isset( $seen[ $dish_id ] ) ) {
			return new WP_Error( 'vfh_slider_duplicate', 'Each Hero slide must use a different Dish.' );
		}
		$seen[ $dish_id ] = true;
		if ( $lang && function_exists( 'pll_get_post_language' ) && pll_get_post_language( $dish_id, 'slug' ) !== $lang ) {
			return new WP_Error( 'vfh_slider_mismatch', 'Each slide Dish must belong to the same language as its Homepage.' );
		}
	}
	return true;
}
add_filter(
	'acf/validate_value/key=field_vfh_hero_slides',
	function ( $valid, $rows ) {
		if ( true !== $valid ) {
			return $valid;
		}
		$result = vfhc_validate_slider_rows( vfhc_editor_post_id(), $rows );
		return is_wp_error( $result ) ? $result->get_error_message() : true;
	},
	10,
	2
);
