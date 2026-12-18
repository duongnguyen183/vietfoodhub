<?php
/**
 * Shared read-only Media Library image resolver.
 *
 * The published post is always the source of localized alt text. Artwork IDs
 * may be shared by VI/EN translations; no attachment metadata is modified.
 * Image priority: own Featured Image, related Dish Featured Image, related
 * Dish's curated SCF Atlas Artwork, then an explicitly handled legacy fallback.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize Secure Custom Fields image return values to an actual image attachment ID.
 *
 * @param mixed $value Raw SCF image field value.
 */
function vfh_media_valid_image_id( $value ) {
	if ( $value instanceof WP_Post ) {
		$value = $value->ID;
	}
	if ( is_array( $value ) ) {
		$value = $value['ID'] ?? ( $value['id'] ?? 0 );
	}
	$id = is_scalar( $value ) ? absint( $value ) : 0;
	return $id && wp_attachment_is_image( $id ) && wp_get_attachment_image_src( $id, 'large' ) ? $id : 0;
}

/**
 * Read artwork from a Dish, falling back to the published translation's artwork.
 *
 * @param int $dish_id Dish post ID.
 */
function vfh_media_dish_artwork_id( $dish_id ) {
	$dish_id = absint( $dish_id );
	if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || 'publish' !== get_post_status( $dish_id ) ) {
		return 0;
	}
	$art = vfh_media_valid_image_id( vfh_field( 'vfh_atlas_artwork', $dish_id ) );
	if ( $art ) {
		return $art;
	}
	if ( ! function_exists( 'pll_get_post' ) || ! function_exists( 'pll_get_post_language' ) ) {
		return 0;
	}
	$language       = pll_get_post_language( $dish_id, 'slug' );
	$other_language = 'vi' === $language ? 'en' : ( 'en' === $language ? 'vi' : '' );
	if ( ! $other_language ) {
		return 0;
	}
	$partner = absint( pll_get_post( $dish_id, $other_language ) );
	if ( ! $partner || 'vfh_dish' !== get_post_type( $partner ) || 'publish' !== get_post_status( $partner ) ) {
		return 0;
	}
	return vfh_media_valid_image_id( vfh_field( 'vfh_atlas_artwork', $partner ) );
}

/**
 * Resolve image priority without modifying WordPress image fields or content.
 *
 * @param int $post_id Post ID.
 * @return array{id:int,origin:string} Empty id when there is no valid Media image.
 */
function vfh_media_resolve( $post_id ) {
	$post_id = absint( $post_id );
	$type    = get_post_type( $post_id );
	if ( ! $post_id || ! in_array( $type, array( 'vfh_dish', 'vfh_recipe' ), true ) || 'publish' !== get_post_status( $post_id ) ) {
		return array(
			'id'     => 0,
			'origin' => 'none',
		);
	}
	$own = vfh_media_valid_image_id( get_post_thumbnail_id( $post_id ) );
	if ( $own ) {
		return array(
			'id'     => $own,
			'origin' => 'featured',
		); }
	$dish_id = 'vfh_recipe' === $type && function_exists( 'vfh_dish_id' ) ? vfh_dish_id( $post_id ) : $post_id;
	if ( ! $dish_id ) {
		return array(
			'id'     => 0,
			'origin' => 'none',
		); }
	if ( $dish_id !== $post_id ) {
		$dish_featured = vfh_media_valid_image_id( get_post_thumbnail_id( $dish_id ) );
		if ( $dish_featured ) {
			return array(
				'id'     => $dish_featured,
				'origin' => 'dish_featured',
			); }
	}
	$art = vfh_media_dish_artwork_id( $dish_id );
	return $art ? array(
		'id'     => $art,
		'origin' => 'atlas_artwork',
	) : array(
		'id'     => 0,
		'origin' => 'none',
	);
}

/**
 * Delegate actual transparency detection to the Core's Atlas rule when active.
 * A header-only fallback is retained for a standalone/deactivated Core; it
 * cannot distinguish opaque RGBA from real alpha pixels.
 * null means unavailable/unknown; no attachment meta or transient is written.
 *
 * @param int $attachment_id Image attachment ID.
 * @return bool|null true if image declares transparency, false when opaque.
 */
function vfh_media_attachment_has_alpha( $attachment_id ) {
	static $results = array();
	$attachment_id  = absint( $attachment_id );
	// One canonical rule with the Atlas Curator, including opaque RGBA files.
	if ( function_exists( 'vfhc_media_attachment_has_transparency' ) ) {
		return vfhc_media_attachment_has_transparency( $attachment_id );
	}
	if ( isset( $results[ $attachment_id ] ) ) {
		return $results[ $attachment_id ];
	}
	// An explicit return value of 'unknown' is cached with array_key_exists.
	if ( array_key_exists( $attachment_id, $results ) ) {
		return null;
	}
	$path = $attachment_id ? get_attached_file( $attachment_id ) : false;
	if ( ! is_string( $path ) || ! is_readable( $path ) ) {
		$results[ $attachment_id ] = null;
		return null;
	}
	$mime      = (string) get_post_mime_type( $attachment_id );
	$cache_key = 'alpha_' . md5( $attachment_id . '|' . $path . '|' . (int) filemtime( $path ) . '|' . (int) filesize( $path ) . '|' . $mime );
	if ( function_exists( 'wp_cache_get' ) ) {
		$cached = wp_cache_get( $cache_key, 'vfh_media_alpha' );
		if ( in_array( $cached, array( 'yes', 'no', 'unknown' ), true ) ) {
			$results[ $attachment_id ] = 'unknown' === $cached ? null : 'yes' === $cached;
			return $results[ $attachment_id ];
		}
	}
	if ( in_array( $mime, array( 'image/jpeg', 'image/bmp' ), true ) ) {
		$results[ $attachment_id ] = false;
		if ( function_exists( 'wp_cache_set' ) ) {
			wp_cache_set( $cache_key, 'no', 'vfh_media_alpha', 86400 ); }
		return false;
	}
	if ( ! in_array( $mime, array( 'image/png', 'image/webp', 'image/gif' ), true ) ) {
		$results[ $attachment_id ] = null;
		return null;
	}
	// Bounded read: no decoding a full image on every WordPress page view.
	$bytes = @file_get_contents( $path, false, null, 0, 65536 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Bounded 64 KiB read of a readable local attachment; this is not an HTTP request.
	if ( ! is_string( $bytes ) || strlen( $bytes ) < 26 ) {
		$results[ $attachment_id ] = null;
		return null;
	}
	$alpha = null;
	if ( 'image/png' === $mime && 0 === strpos( $bytes, "\x89PNG\r\n\x1a\n" ) ) {
		$kind  = ord( $bytes[25] ); // IHDR color type: 4=gray+alpha; 6=RGBA.
		$alpha = in_array( $kind, array( 4, 6 ), true ) || ( in_array( $kind, array( 0, 2, 3 ), true ) && false !== strpos( $bytes, 'tRNS' ) );
	} elseif ( 'image/webp' === $mime && 'RIFF' === substr( $bytes, 0, 4 ) && 'WEBP' === substr( $bytes, 8, 4 ) ) {
		$chunk = substr( $bytes, 12, 4 );
		if ( 'VP8X' === $chunk && strlen( $bytes ) >= 21 ) {
			$alpha = ( ord( $bytes[20] ) & 0x10 ) !== 0; // Extended WebP ALPHA feature flag.
		} elseif ( 'VP8L' === $chunk && strlen( $bytes ) >= 25 && "\x2f" === $bytes[20] ) {
			$alpha = ( ord( $bytes[24] ) & 0x10 ) !== 0; // Lossless WebP alpha_used flag.
		} elseif ( 'VP8 ' === $chunk ) {
			$alpha = false; // Lossy simple WebP is opaque.
		}
	} elseif ( 'image/gif' === $mime && 0 === strpos( $bytes, 'GIF8' ) ) {
		// Palette transparency uses a Graphics Control Extension with flag bit 0.
		$alpha = false !== strpos( $bytes, "\x21\xf9\x04" ) &&
			( ord( $bytes[ strpos( $bytes, "\x21\xf9\x04" ) + 3 ] ) & 1 ) !== 0;
	}
	$results[ $attachment_id ] = $alpha;
	if ( function_exists( 'wp_cache_set' ) ) {
		wp_cache_set( $cache_key, null === $alpha ? 'unknown' : ( $alpha ? 'yes' : 'no' ), 'vfh_media_alpha', 86400 );
	}
	return $alpha;
}

/**
 * An editor can explicitly set _vfh_image_presentation to photo/cutout.
 * Otherwise prefer the actual file's transparency and only fall back to
 * the known Atlas artwork role when the original image is unavailable.
 *
 * @param int   $attachment_id Image attachment ID.
 * @param mixed $origin Image source classification.
 */
function vfh_media_presentation_type( $attachment_id, $origin = '' ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id ) {
		return 'photo';
	}
	$explicit = get_post_meta( $attachment_id, '_vfh_image_presentation', true );
	if ( in_array( $explicit, array( 'photo', 'cutout' ), true ) ) {
		return $explicit;
	}
	$alpha = vfh_media_attachment_has_alpha( $attachment_id );
	if ( true === $alpha ) {
		return 'cutout';
	}
	if ( false === $alpha ) {
		return 'photo';
	}
	return 'atlas_artwork' === $origin ? 'cutout' : 'photo';
}

/**
 * Render through WordPress with a measured contained-image slot when the
 * actual attachment is square. Keep native auto sizes for other images.
 * No synthetic URLs, metadata writes, or global filter changes.
 *
 * @param int    $attachment_id Image attachment ID.
 * @param string $size WordPress image size.
 * @param array  $attributes Standard WordPress image attributes.
 * @param string $square_sizes Responsive sizes for a square contained image.
 * @return string Image markup or empty string.
 */
function vfh_media_responsive_image( $attachment_id, $size, $attributes, $square_sizes = '' ) {
	if ( '' === $square_sizes ) {
		return wp_get_attachment_image( $attachment_id, $size, false, $attributes );
	}
	$source = wp_get_attachment_image_src( $attachment_id, $size );
	if ( ! $source || empty( $source[1] ) || (int) $source[1] !== (int) $source[2] ) {
		return wp_get_attachment_image( $attachment_id, $size, false, $attributes );
	}
	$attributes['sizes'] = $square_sizes;
	if ( 'lazy' !== ( $attributes['loading'] ?? '' ) ) {
		return wp_get_attachment_image( $attachment_id, $size, false, $attributes );
	}
	// WordPress 6.7+ auto sizes measure the whole element box, not its
	// object-fit:contain content. Limit the override to this one render.
	$disable_auto = static function () {
		return false;
	};
	add_filter( 'wp_img_tag_add_auto_sizes', $disable_auto, PHP_INT_MAX );
	try {
		return wp_get_attachment_image( $attachment_id, $size, false, $attributes );
	} finally {
		remove_filter( 'wp_img_tag_add_auto_sizes', $disable_auto, PHP_INT_MAX );
	}
}

/**
 * Square Recipe card content width: grid slot, media aspect ratio and padding.
 * Mirrors recipe-archive.css and the shared .container breakpoints.
 *
 * @return string Responsive sizes attribute.
 */
function vfh_media_recipe_card_sizes() {
	return '(max-width:350px) calc(60vw - 40px), (max-width:620px) calc(55vw - 38px), (max-width:699px) calc(55vw - 43px), (max-width:1099px) calc(40vw - 44px), (max-width:1159px) calc(40vw - 49px), (max-width:1296px) calc(26.67vw - 46px), 300px';
}
