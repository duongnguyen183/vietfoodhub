<?php
/**
 * Editor-reviewed representative location for each Dish translation pair.
 * The VI Dish is canonical. Its EN translation never writes geographic values.
 * A representative place is not a claim of exclusive historical origin.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve the canonical Vietnamese Dish; don't silently copy records.
 *
 * @param int $post_id Post ID.
 */
function vfhc_geo_canonical_dish_id( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'vfh_dish' !== get_post_type( $post_id ) ) {
		return 0;
	}
	if ( ! function_exists( 'pll_get_post_language' ) ) {
		return $post_id;
	}
	$language = (string) pll_get_post_language( $post_id, 'slug' );
	if ( 'vi' === $language ) {
		return $post_id;
	}
	if ( 'en' !== $language || ! function_exists( 'pll_get_post' ) ) {
		return 0;
	}
	$vi_id = absint( pll_get_post( $post_id, 'vi' ) );
	return $vi_id && 'vfh_dish' === get_post_type( $vi_id ) && 'vi' === pll_get_post_language( $vi_id, 'slug' ) ? $vi_id : 0;
}

/**
 * Read from SCF when available; allow WordPress meta as a safe read fallback.
 *
 * @param int    $post_id Post ID.
 * @param string $name SCF field name.
 */
function vfhc_geo_field( $post_id, $name ) {
	if ( ! $post_id ) {
		return '';
	}
	$value = function_exists( 'get_field' ) ? get_field( $name, $post_id ) : null;
	if ( null === $value || false === $value ) {
		$value = get_post_meta( $post_id, $name, true );
	}
	return is_scalar( $value ) ? trim( (string) $value ) : '';
}

/**
 * Coordinates must be finite and within the mainland Vietnam editorial map extent.
 *
 * @param float $lat Latitude in decimal degrees.
 * @param float $lng Longitude in decimal degrees.
 */
function vfhc_geo_coordinates_valid( $lat, $lng ) {
	if ( ! is_scalar( $lat ) || ! is_scalar( $lng ) || '' === trim( (string) $lat ) || '' === trim( (string) $lng ) ) {
		return false;
	}
	if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
		return false;
	}
	$lat = (float) $lat;
	$lng = (float) $lng;
	return is_finite( $lat ) && is_finite( $lng ) && $lat >= 8.3 && $lat <= 23.5 && $lng >= 102.0 && $lng <= 110.0;
}

/**
 * Read-only model for frontend and the EN editor. Never writes to either language.
 *
 * @param int $post_id Post ID.
 */
function vfhc_geo_origin_for_dish( $post_id ) {
	$canonical = vfhc_geo_canonical_dish_id( $post_id );
	$result    = array(
		'verified'     => false,
		'canonical_id' => $canonical,
		'place'        => '',
		'latitude'     => null,
		'longitude'    => null,
	);
	if ( ! $canonical ) {
		return $result;
	}
	$place           = sanitize_text_field( vfhc_geo_field( $canonical, 'vfh_dish_place' ) );
	$result['place'] = $place;
	if ( 'verified' !== vfhc_geo_field( $canonical, 'vfh_geo_status' ) ) {
		return $result;
	}
	$lat = vfhc_geo_field( $canonical, 'vfh_geo_latitude' );
	$lng = vfhc_geo_field( $canonical, 'vfh_geo_longitude' );
	if ( '' === $place || ! vfhc_geo_coordinates_valid( $lat, $lng ) ) {
		return $result;
	}
	$result['verified']  = true;
	$result['latitude']  = round( (float) $lat, 6 );
	$result['longitude'] = round( (float) $lng, 6 );
	return $result;
}

/** Only the VI editor owns geographic verification. Translation may edit its local place label. */
function vfhc_geo_is_readonly_translation() {
	if ( ! function_exists( 'vfhc_dish_ux_post_id' ) || ! function_exists( 'pll_get_post_language' ) ) {
		return false;
	}
	$id = vfhc_dish_ux_post_id();
	return $id && 'en' === pll_get_post_language( $id, 'slug' );
}
foreach ( array( 'field_vfh_geo_status', 'field_vfh_geo_latitude', 'field_vfh_geo_longitude', 'field_vfh_geo_source_url' ) as $field_key ) {
	add_filter(
		'acf/prepare_field/key=' . $field_key,
		function ( $field ) {
			return vfhc_geo_is_readonly_translation() ? false : $field;
		}
	);
}
add_filter(
	'acf/prepare_field/key=field_vfh_ui_dish_geo_help',
	function ( $field ) {
		if ( ! function_exists( 'vfhc_dish_ux_screen' ) || ! vfhc_dish_ux_screen() ) {
			return $field;
		}
		if ( vfhc_geo_is_readonly_translation() ) {
			$id        = vfhc_dish_ux_post_id();
			$geo       = vfhc_geo_origin_for_dish( $id );
			$canonical = $geo['canonical_id'];
			$status    = $geo['verified'] ? 'Verified representative place' : 'Region only (no verified point)';
			$message   = '<p><strong>Geographic coordinates are shared from the Vietnamese Dish.</strong> This English page can set its translated Place name above, but does not change the shared coordinates.</p>';
			$message  .= '<p>Status: ' . esc_html( $status ) . '</p>';
			if ( $geo['verified'] ) {
				$message .= '<p>' . esc_html( $geo['place'] ) . ' · ' . esc_html( (string) $geo['latitude'] ) . ', ' . esc_html( (string) $geo['longitude'] ) . '</p>';
			}
			if ( $canonical && current_user_can( 'edit_post', $canonical ) ) {
				$message .= '<p><a href="' . esc_url( get_edit_post_link( $canonical ) ) . '">Edit geographic origin on Vietnamese Dish</a></p>';
			} else {
				$message .= '<p>Link a Vietnamese translation before adding a verified location.</p>';
			}
			$field['message'] = $message;
		} else {
			$field['message'] = '<p>Optional. Choose a representative place reviewed by an editor, not a claim that the dish is exclusive to this city. Coordinates are shared with the linked English Dish. Without verification, the Homepage connector stays on the regional marker.</p>';
		}
		return $field;
	}
);

/**
 * Validate the complete reviewed point BEFORE ACF writes any values.
 *
 * @param string $status Review or media status key.
 * @param float  $lat Latitude in decimal degrees.
 * @param float  $lng Longitude in decimal degrees.
 * @param mixed  $place Representative location name.
 */
function vfhc_geo_validate_submission( $status, $lat, $lng, $place ) {
	if ( 'verified' !== $status ) {
		return true;
	}
	if ( ! is_scalar( $place ) || '' === trim( sanitize_text_field( (string) $place ) ) ) {
		return 'Enter a representative Place name before marking this location verified.';
	}
	if ( ! vfhc_geo_coordinates_valid( $lat, $lng ) ) {
		return 'Verified place requires latitude 8.3–23.5 and longitude 102–110. Use decimal degrees (e.g. 21.0285, 105.8542).';
	}
	return true;
}
add_filter(
	'acf/validate_value/key=field_vfh_geo_status',
	function ( $valid, $status ) {
		if ( true !== $valid ) {
			return $valid;
		}
		if ( vfhc_geo_is_readonly_translation() ) {
			return $valid;
		}
		$posted = isset( $_POST['acf'] ) && is_array( $_POST['acf'] ) ? map_deep( wp_unslash( $_POST['acf'] ), 'sanitize_text_field' ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- SCF validates nonce.
		$id     = function_exists( 'vfhc_dish_ux_post_id' ) ? vfhc_dish_ux_post_id() : 0;
		$lat    = $posted['field_vfh_geo_latitude'] ?? vfhc_geo_field( $id, 'vfh_geo_latitude' );
		$lng    = $posted['field_vfh_geo_longitude'] ?? vfhc_geo_field( $id, 'vfh_geo_longitude' );
		$place  = $posted['field_vfh_dish_place'] ?? vfhc_geo_field( $id, 'vfh_dish_place' );
		return vfhc_geo_validate_submission( (string) $status, $lat, $lng, $place );
	},
	10,
	2
);

foreach ( array( 'field_vfh_geo_latitude', 'field_vfh_geo_longitude' ) as $field_key ) {
	add_filter(
		'acf/validate_value/key=' . $field_key,
		function ( $valid, $value ) use ( $field_key ) {
			if ( true !== $valid || '' === (string) $value || null === $value ) {
				return $valid;
			}
			if ( ! is_numeric( $value ) ) {
				return 'Enter a decimal number.';
			}
			$num = (float) $value;
			$lat = 'field_vfh_geo_latitude' === $field_key;
			return is_finite( $num ) && $num >= ( $lat ? 8.3 : 102.0 ) && $num <= ( $lat ? 23.5 : 110.0 )
			? true : ( $lat ? 'Latitude must be between 8.3 and 23.5.' : 'Longitude must be between 102 and 110.' );
		},
		10,
		2
	);
}

/** Only HTTPS evidence URLs are accepted; never fetch remote content in Admin. */
add_filter(
	'acf/validate_value/key=field_vfh_geo_source_url',
	function ( $valid, $value ) {
		if ( true !== $valid || ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
			return $valid;
		}
		return 0 === stripos( trim( (string) $value ), 'https://' ) && filter_var( trim( (string) $value ), FILTER_VALIDATE_URL )
		? true : 'Use an HTTPS URL for a location reference.';
	},
	10,
	2
);
