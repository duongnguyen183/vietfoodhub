<?php
/**
 * Atlas cutout validation and shared image transparency checks.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read alpha information from the file header if the host cannot decode images.
 * A declared alpha channel is only a best-effort fallback: an opaque RGBA image
 * may advertise alpha without containing any transparent pixels.
 *
 * @param mixed $path Local image file path.
 * @param mixed $mime Image MIME type.
 * @return bool|null Whether alpha is declared, or null if the format is unknown.
 */
function vfhc_media_file_declares_alpha( $path, $mime ) {
	$bytes = @file_get_contents( $path, false, null, 0, 65536 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- The caller supplies a verified readable local attachment path. Bounded 64 KiB local attachment header read; HTTP API is not applicable.
	if ( ! is_string( $bytes ) || strlen( $bytes ) < 26 ) {
		return null;
	}
	if ( 'image/png' === $mime && "\x89PNG\r\n\x1a\n" === substr( $bytes, 0, 8 ) ) {
		$type = ord( $bytes[25] );
		if ( 4 === $type || 6 === $type ) {
			return true;
		}
		// tRNS is a PNG chunk, not a substring within arbitrary IDAT contents.
		$offset = 8;
		$length = strlen( $bytes );
		while ( $offset + 12 <= $length ) {
			$chunk_length = unpack( 'N', substr( $bytes, $offset, 4 ) )[1];
			$chunk_type   = substr( $bytes, $offset + 4, 4 );
			if ( 'tRNS' === $chunk_type ) {
				return true;
			}
			if ( 'IDAT' === $chunk_type || 'IEND' === $chunk_type ) {
				break;
			}
			if ( $chunk_length > $length - $offset - 12 ) {
				break;
			}
			$offset += 12 + $chunk_length;
		}
		return false;
	}
	if ( 'image/webp' === $mime && 'RIFF' === substr( $bytes, 0, 4 ) && 'WEBP' === substr( $bytes, 8, 4 ) ) {
		$type = substr( $bytes, 12, 4 );
		if ( 'VP8X' === $type && strlen( $bytes ) >= 21 ) {
			return 0 !== ( ord( $bytes[20] ) & 0x10 );
		}
		if ( 'VP8L' === $type && strlen( $bytes ) >= 25 && "\x2f" === $bytes[20] ) {
			return 0 !== ( ord( $bytes[24] ) & 0x10 );
		}
		if ( 'VP8 ' === $type ) {
			return false;
		}
	}
	if ( 'image/gif' === $mime && 'GIF8' === substr( $bytes, 0, 4 ) ) {
		$pos = strpos( $bytes, "\x21\xf9\x04" );
		return false !== $pos && isset( $bytes[ $pos + 3 ] ) && 0 !== ( ord( $bytes[ $pos + 3 ] ) & 1 );
	}
	if ( 'image/jpeg' === $mime || 'image/bmp' === $mime ) {
		return false;
	}
	return null;
}

/**
 * Shared Core/Theme content transparency check. Inspect real alpha pixels when
 * GD/Imagick is available; only use binary alpha declarations as a fallback.
 * No WordPress metadata is modified, and the result may be unknown (null).
 *
 * @param mixed $path Local image file path.
 * @param mixed $mime Image MIME type.
 * @return bool|null true for transparency, false for opaque, null if unreadable.
 */
function vfhc_media_file_has_transparency( $path, $mime ) {
	if ( ! in_array( $mime, array( 'image/png', 'image/webp', 'image/gif', 'image/jpeg', 'image/bmp' ), true ) ) {
		return null;
	}
	if ( 'image/jpeg' === $mime || 'image/bmp' === $mime ) {
		return false;
	}
	if ( class_exists( 'Imagick' ) ) {
		try {
			$image = new Imagick();
			$image->readImage( $path );
			$has_alpha = (bool) $image->getImageAlphaChannel();
			if ( ! $has_alpha ) {
				$image->clear();
				return false;
			}
			$range   = $image->getImageChannelRange( Imagick::CHANNEL_ALPHA );
			$quantum = $image->getQuantumRange();
			$image->clear();
			if ( isset( $range['minima'], $range['maxima'] ) ) {
				$minimum = (float) $range['minima'];
				$maximum = (float) $range['maxima'];
				// Certain Imagick builds return invalid alpha-channel sentinels
				// (min=1e37, max=-1e-37); allow GD/header fallback instead.
				if ( is_finite( $minimum ) && is_finite( $maximum ) && $minimum >= 0 && $minimum <= $maximum ) {
					// Some builds normalize the alpha channel to 0..1.
					$opaque = $maximum <= 1.0
						? 1.0 : (float) ( $quantum['quantumRangeLong'] ?? $quantum['quantumRangeString'] ?? $maximum );
					if ( $opaque > 0 && $minimum <= $opaque ) {
						return $minimum < $opaque * 0.999;
					}
				}
			}
		} catch ( Throwable $exception ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Intentional GD/header fallback if Imagick fails.
			/* Fall through to GD or header. */ }
	}
	$loader = array(
		'image/png'  => 'imagecreatefrompng',
		'image/webp' => 'imagecreatefromwebp',
		'image/gif'  => 'imagecreatefromgif',
	)[ $mime ];
	if ( function_exists( $loader ) ) {
		$image = @$loader( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( $image ) {
			$width             = imagesx( $image );
			$height            = imagesy( $image );
			$truecolor         = imageistruecolor( $image );
			$transparent_index = $truecolor ? -1 : imagecolortransparent( $image );
			$found             = false;
			// A corner-only scan misses holes and cutouts away from the edges.
			for ( $y = 0; $y < $height && ! $found; ++$y ) {
				for ( $x = 0; $x < $width; ++$x ) {
					$color = imagecolorat( $image, $x, $y );
					if ( $truecolor ? 0 !== ( $color & 0x7F000000 )
						: ( $color === $transparent_index || imagecolorsforindex( $image, $color )['alpha'] > 0 ) ) {
						$found = true;
						break;
					}
				}
			}
			unset( $image );
			return $found;
		}
	}
	return vfhc_media_file_declares_alpha( $path, $mime );
}

/**
 * One shared attachment-level contract used by the Atlas Curator and Theme.
 *
 * @param int $attachment_id Attachment ID.
 */
function vfhc_media_attachment_has_transparency( $attachment_id ) {
	static $runtime = array();
	$attachment_id  = absint( $attachment_id );
	if ( array_key_exists( $attachment_id, $runtime ) ) {
		return $runtime[ $attachment_id ];
	}
	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		$runtime[ $attachment_id ] = null;
		return null;
	}
	$mime = (string) get_post_mime_type( $attachment_id );
	$path = get_attached_file( $attachment_id );
	if ( ! is_string( $path ) || ! is_file( $path ) || ! is_readable( $path ) ) {
		$runtime[ $attachment_id ] = null;
		return null;
	}
	// v2 key invalidates the earlier header-only and four-corner caches.
	$cache_key = 'vfhc_alpha_v2_' . md5( $attachment_id . '|' . $path . '|' . filemtime( $path ) . '|' . filesize( $path ) . '|' . $mime );
	$cached    = function_exists( 'get_transient' ) ? get_transient( $cache_key ) : false;
	if ( is_array( $cached ) && isset( $cached['result'] ) ) {
		$runtime[ $attachment_id ] = 'unknown' === $cached['result'] ? null : 'yes' === $cached['result'];
		return $runtime[ $attachment_id ];
	}
	$value = vfhc_media_file_has_transparency( $path, $mime );
	if ( function_exists( 'set_transient' ) ) {
		set_transient( $cache_key, array( 'result' => null === $value ? 'unknown' : ( $value ? 'yes' : 'no' ) ), 7 * DAY_IN_SECONDS );
	}
	$runtime[ $attachment_id ] = $value;
	return $value;
}

/**
 * Atlas cutouts must contain transparency and be at least 512 × 512 pixels.
 *
 * @param int $attachment_id Attachment ID.
 */
function vfhc_atlas_v201_valid_cutout( $attachment_id ) {
	$attachment_id = absint( $attachment_id );
	if ( ! $attachment_id || ! wp_attachment_is_image( $attachment_id ) ) {
		return false;
	}
	if ( ! in_array( get_post_mime_type( $attachment_id ), array( 'image/png', 'image/webp' ), true ) ) {
		return false;
	}
	$metadata = wp_get_attachment_metadata( $attachment_id );
	if ( absint( $metadata['width'] ?? 0 ) < 512 || absint( $metadata['height'] ?? 0 ) < 512 ) {
		return false;
	}
	return true === vfhc_media_attachment_has_transparency( $attachment_id );
}

/**
 * Compatibility for callers that inspect an original file directly.
 *
 * @param mixed $path Local image file path.
 * @param mixed $mime Image MIME type.
 */
function vfhc_atlas_v201_cutout_has_alpha( $path, $mime ) {
	return true === vfhc_media_file_has_transparency( $path, $mime );
}
