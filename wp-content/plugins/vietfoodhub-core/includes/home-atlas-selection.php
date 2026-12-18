<?php
/**
 * Homepage Atlas v2.1: review-first curated bilingual WordPress Dish posts.
 * No fixed R2 inventory is required. Until initial Apply, no dishes are selected.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Identify legacy bilingual Region terms without requiring an SCF migration.
 * The configured identity always wins; the slug fallback is intentionally limited
 * to the six established Region slugs (never guesses from translated labels).
 *
 * @param mixed $term Region term to normalize.
 */
function vfhc_atlas_v2_term_region( $term ) {
	if ( ! is_object( $term ) || empty( $term->term_id ) ) {
		return '';
	}
	$term_id = absint( $term->term_id );
	$key     = function_exists( 'get_field' ) ? (string) get_field( 'vfh_atlas_region_key', 'term_' . $term_id ) : '';
	if ( ! in_array( $key, array( 'north', 'central', 'south' ), true ) && function_exists( 'get_term_meta' ) ) {
		$key = (string) get_term_meta( $term_id, 'vfh_atlas_region_key', true );
	}
	if ( in_array( $key, array( 'north', 'central', 'south' ), true ) ) {
		return $key;
	}
	$known_slugs = array(
		'mien-bac'         => 'north',
		'northern-vietnam' => 'north',
		'north'            => 'north',
		'mien-trung'       => 'central',
		'central-vietnam'  => 'central',
		'central'          => 'central',
		'mien-nam'         => 'south',
		'southern-vietnam' => 'south',
		'south'            => 'south',
	);
	return $known_slugs[ (string) ( $term->slug ?? '' ) ] ?? '';
}

/**
 * Read the reviewed Region identity, accepting established legacy slugs.
 *
 * @param int $post_id Post ID.
 */
function vfhc_atlas_v2_region( $post_id ) {
	$terms = wp_get_post_terms( absint( $post_id ), 'vfh_region' );
	if ( is_wp_error( $terms ) || ! is_array( $terms ) ) {
		return '';
	}
	$found = array();
	foreach ( $terms as $term ) {
		$key = vfhc_atlas_v2_term_region( $term );
		if ( $key ) {
			$found[ $key ] = true;
		}
	}
	return 1 === count( $found ) ? (string) key( $found ) : '';
}

/**
 * The canonical selection ID is always the Vietnamese Dish post ID.
 *
 * @param int $post_id Post ID.
 */
function vfhc_atlas_v2_vi_id( $post_id ) {
	$post_id = absint( $post_id );
	if ( ! $post_id || 'vfh_dish' !== get_post_type( $post_id ) || ! function_exists( 'pll_get_post' ) ) {
		return 0;
	}
	$vi_id = absint( pll_get_post( $post_id, 'vi' ) );
	// Show an untranslated VI Dish as "Not ready" rather than hiding it.
	if ( ! $vi_id && function_exists( 'pll_get_post_language' ) && 'vi' === pll_get_post_language( $post_id, 'slug' ) ) {
		$vi_id = $post_id;
	}
	return $vi_id && 'vfh_dish' === get_post_type( $vi_id ) ? $vi_id : 0;
}

require_once __DIR__ . '/atlas-media.php';
/**
 * Resolve one canonical Dish, including a clear admin-only eligibility reason.
 *
 * @param int $post_id Post ID.
 */
function vfhc_atlas_v2_dish( $post_id ) {
	$vi_id = vfhc_atlas_v2_vi_id( $post_id );
	if ( ! $vi_id ) {
		return null;
	}
	$en_id     = absint( pll_get_post( $vi_id, 'en' ) );
	$region    = vfhc_atlas_v2_region( $vi_id );
	$en_region = $en_id ? vfhc_atlas_v2_region( $en_id ) : '';
	// Atlas artwork is a first-class Media Library field, not a fixed R2 code.
	// One valid attachment may be shared across the Vietnamese and English posts.
	$image_id      = 0;
	$invalid_image = false;
	foreach ( array_filter( array( $vi_id, $en_id ) ) as $id ) {
		$candidate = function_exists( 'get_field' ) ? get_field( 'vfh_atlas_artwork', $id ) : get_post_meta( $id, 'vfh_atlas_artwork', true );
		$candidate = is_array( $candidate ) ? ( $candidate['ID'] ?? 0 ) : $candidate;
		$candidate = absint( $candidate );
		if ( ! $candidate ) {
			continue;
		}
		if ( vfhc_atlas_v201_valid_cutout( $candidate ) ) {
			$image_id = $candidate;
			break;
		}
		$invalid_image = true;
	}
	$reason = '';
	if ( 'publish' !== get_post_status( $vi_id ) ) {
		$reason = 'Publish the Vietnamese Dish first.';
	} elseif ( ! $en_id || 'vfh_dish' !== get_post_type( $en_id ) || 'publish' !== get_post_status( $en_id ) ) {
		$reason = 'Publish the linked English translation first.';
	} elseif ( ! $region || $region !== $en_region ) {
			$reason = 'Set the same Atlas region on both translations.';
	} elseif ( ! $image_id ) {
			$reason = $invalid_image ? 'Use a transparent PNG/WebP cutout (minimum 512×512 px).' : 'Upload a transparent PNG/WebP Atlas image (minimum 512×512 px).';
	}
			$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'thumbnail' ) : '';
			return array(
				'id'        => $vi_id,
				'en_id'     => $en_id,
				'region'    => $region,
				'vi'        => get_the_title( $vi_id ),
				'en'        => $en_id ? get_the_title( $en_id ) : '',
				'image_id'  => $image_id,
				'image_url' => $image_url ? $image_url : '',
				'eligible'  => '' === $reason,
				'reason'    => $reason,
			);
}

/** The separate option never overwrites the original v1 settings. */
function vfhc_atlas_v2_config() {
	$stored = get_option( 'vfhc_home_atlas_curated_v2', false );
	if ( ! is_array( $stored ) || 2 !== (int) ( $stored['version'] ?? 0 ) ) {
		return false;
	}
	return $stored;
}

/**
 * Validate posts and translation/region/image status on every write.
 *
 * @param mixed $submitted Submitted Atlas selection.
 * @param mixed $heroes Submitted regional hero IDs.
 */
function vfhc_atlas_v2_validate( $submitted, $heroes ) {
	if ( ! is_array( $submitted ) || ! is_array( $heroes ) ) {
		return new WP_Error( 'invalid_payload', 'Invalid selection. Nothing was saved.' );
	}
	$regions = array( 'north', 'central', 'south' );
	$output  = array(
		'version' => 2,
		'regions' => array(),
		'heroes'  => array(),
	);
	$global  = array();
	foreach ( $regions as $region ) {
		$raw_ids = isset( $submitted[ $region ] ) && is_array( $submitted[ $region ] ) ? $submitted[ $region ] : array();
		if ( count( $raw_ids ) < 1 || count( $raw_ids ) > 8 ) {
			return new WP_Error( 'invalid_count', sprintf( 'Select 1–8 dishes for %s.', ucfirst( $region ) ) );
		}
		$output['regions'][ $region ] = array();
		foreach ( $raw_ids as $raw_id ) {
			if ( ! is_scalar( $raw_id ) || ! ctype_digit( (string) $raw_id ) ) {
				return new WP_Error( 'bad_id', 'Invalid Dish ID.' );
			}
			$id = absint( $raw_id );
			if ( ! $id || isset( $global[ $id ] ) ) {
				return new WP_Error( 'duplicate', 'A Dish may only appear once.' );
			}
			$dish = vfhc_atlas_v2_dish( $id );
			if ( ! $dish || $id !== $dish['id'] || ! $dish['eligible'] || $dish['region'] !== $region ) {
				return new WP_Error( 'ineligible', sprintf( 'Dish #%d cannot be selected for %s. Check publication, translation, image and region.', $id, ucfirst( $region ) ) );
			}
			$global[ $id ]                  = true;
			$output['regions'][ $region ][] = $id;
		}
		$hero = isset( $heroes[ $region ] ) && is_scalar( $heroes[ $region ] ) ? absint( $heroes[ $region ] ) : 0;
		if ( ! in_array( $hero, $output['regions'][ $region ], true ) ) {
			return new WP_Error( 'invalid_hero', sprintf( 'Choose a featured dish for %s.', ucfirst( $region ) ) );
		}
		$output['heroes'][ $region ] = $hero;
	}
	return $output;
}

/** Staging does not affect the public homepage until Activate is explicitly pressed. */
function vfhc_atlas_v201_stage() {
	$saved = get_option( 'vfhc_home_atlas_curated_v2_draft', false );
	return is_array( $saved ) && 2 === (int) ( $saved['version'] ?? 0 ) ? $saved : false;
}

require_once __DIR__ . '/atlas-search.php';
require_once __DIR__ . '/atlas-admin.php';
