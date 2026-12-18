<?php
/**
 * Read-only media overview for saved Dish and Recipe content.
 * Does not register save handlers or mutate posts, attachments, SCF or options.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Safe normalization for SCF image/post-object ID, array, WP_Post, and empty value.
 *
 * @param mixed $value SCF image or post-object value.
 */
function vfhc_mo_id( $value ) {
	if ( is_object( $value ) ) {
		return absint( $value->ID ?? 0 );
	}
	if ( is_array( $value ) ) {
		return absint( $value['ID'] ?? $value['id'] ?? 0 );
	}
	return is_numeric( $value ) ? absint( $value ) : 0;
}

/**
 * A reading only: data returned by SCF may be false when the raw meta is valid.
 *
 * @param string $name SCF field name.
 * @param int    $post_id Post ID.
 */
function vfhc_mo_field( $name, $post_id ) {
	return function_exists( 'get_field' ) ? get_field( $name, $post_id ) : false;
}

/**
 * Get the language assigned to a post.
 *
 * @param int $id Post ID.
 */
function vfhc_mo_language( $id ) {
	return function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $id, 'slug' ) : '';
}

/**
 * Return a normalized media record, including an absent or invalid attachment.
 * Never use the attachment's language metadata as a hard language guarantee.
 *
 * @param int $id Attachment ID.
 */
function vfhc_mo_attachment( $id ) {
	$id     = vfhc_mo_id( $id );
	$record = array(
		'id'          => $id,
		'status'      => 'missing',
		'alt'         => '',
		'alt_missing' => false,
		'preview'     => '',
		'dimensions'  => '',
		'mime'        => '',
		'edit_url'    => '',
		'notes'       => array(),
	);
	if ( ! $id ) {
		return $record;
	}
	$post = get_post( $id );
	if ( ! $post || 'attachment' !== $post->post_type || ! wp_attachment_is_image( $id ) ) {
		$record['status']  = 'error';
		$record['notes'][] = 'The stored ID does not resolve to an image attachment.';
		return $record;
	}
	$record['status']      = 'pass';
	$record['mime']        = (string) get_post_mime_type( $id );
	$record['alt']         = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
	$record['alt_missing'] = '' === trim( wp_strip_all_tags( $record['alt'] ) );
	$src                   = wp_get_attachment_image_src( $id, 'thumbnail' );
	if ( is_array( $src ) && ! empty( $src[0] ) ) {
		$record['preview'] = (string) $src[0];
	} else {
		$record['notes'][] = 'WordPress could not resolve a thumbnail preview; check the attachment.';
	}
	$metadata = wp_get_attachment_metadata( $id );
	if ( is_array( $metadata ) && ! empty( $metadata['width'] ) && ! empty( $metadata['height'] ) ) {
		$record['dimensions'] = absint( $metadata['width'] ) . ' × ' . absint( $metadata['height'] ) . ' px';
	}
	if ( current_user_can( 'edit_post', $id ) ) {
		$record['edit_url'] = (string) get_edit_post_link( $id, 'raw' );
	}
	// Imported photo provenance is optional; ordinary uploads remain valid.
	foreach ( array( 'vfh834d', 'vfh824c' ) as $prefix ) {
		$marker = (string) get_post_meta( $id, '_' . $prefix . '_asset_id', true );
		if ( '' === $marker ) {
			continue;
		}
		$record['asset_key']  = $marker;
		$record['asset_lang'] = (string) get_post_meta( $id, '_' . $prefix . '_lang', true );
		$sha                  = (string) get_post_meta( $id, '_' . $prefix . '_sha256', true );
		if ( preg_match( '/^[a-f0-9]{64}$/i', $sha ) ) {
			$file = get_attached_file( $id );
			if ( $file && is_file( $file ) && is_readable( $file ) ) {
				// Avoid unexpectedly hashing very large attachments on admin page load.
				if ( filesize( $file ) <= 15 * 1024 * 1024 ) {
					if ( ! hash_equals( strtolower( $sha ), strtolower( (string) hash_file( 'sha256', $file ) ) ) ) {
						$record['status']  = 'warning';
						$record['notes'][] = 'Importer SHA-256 differs from current attachment file; review any intentional re-encoding.';
					}
				} else {
					$record['notes'][] = 'Large file: importer checksum was not re-calculated.';
				}
			} else {
				$record['notes'][] = 'Importer checksum could not be checked against a local file (possible media offload).';
			}
		}
		break;
	}
	return $record;
}

/**
 * Imported media may declare a language; a mismatch needs review, not a forced replacement.
 *
 * @param mixed  $record Normalized media record.
 * @param string $lang Language slug.
 */
function vfhc_mo_check_language( $record, $lang ) {
	if ( ! empty( $record['asset_lang'] ) && in_array( $lang, array( 'vi', 'en' ), true ) &&
		in_array( $record['asset_lang'], array( 'vi', 'en' ), true ) && $record['asset_lang'] !== $lang ) {
		if ( 'error' !== $record['status'] ) {
			$record['status'] = 'warning';
		}
		$record['notes'][] = 'Importer attachment language differs from this post; sharing may be intentional, review localized alt text.';
	}
	return $record;
}

/**
 * Compare raw and SCF-formatted values even if one is empty or false.
 *
 * @param mixed $raw Raw stored image value.
 * @param mixed $formatted SCF-formatted image value.
 */
function vfhc_mo_compare_image( $raw, $formatted ) {
	if ( ! function_exists( 'get_field' ) ) {
		$record = vfhc_mo_attachment( $raw );
		if ( 'pass' === $record['status'] ) {
			$record['status'] = 'warning';
		}
		$record['raw_id']   = vfhc_mo_id( $raw );
		$record['scf_id']   = 0;
		$record['mismatch'] = null;
		$record['notes'][]  = 'Secure Custom Fields is unavailable; formatted value could not be checked.';
		return $record;
	}
	$raw_id       = vfhc_mo_id( $raw );
	$formatted_id = vfhc_mo_id( $formatted );
	$mismatch     = $raw_id !== $formatted_id;
	$record       = vfhc_mo_attachment( $raw_id ? $raw_id : $formatted_id );
	if ( $mismatch ) {
		$record['status']  = 'error';
		$record['notes'][] = 'SCF raw postmeta and get_field() disagree; re-check this image after Save/Reload.';
	} elseif ( 'missing' === $record['status'] ) {
		$record['status']  = 'warning';
		$record['notes'][] = 'No image assigned to this ingredient.';
	}
	$record['raw_id']   = $raw_id;
	$record['scf_id']   = $formatted_id;
	$record['mismatch'] = $mismatch;
	return $record;
}

/**
 * All saved Dish ingredient rows, keyed by *stable key*, never by assumed translation row index.
 * Raw repeater count lets us detect the historical situation where get_field() returns false.
 *
 * @param int $post_id Post ID.
 */
function vfhc_mo_ingredients( $post_id ) {
	$scf_rows  = vfhc_mo_field( 'vfh_ingredient_stories', $post_id );
	$scf_rows  = is_array( $scf_rows ) ? array_values( $scf_rows ) : array();
	$raw_count = get_post_meta( $post_id, 'vfh_ingredient_stories', true );
	$raw_count = is_numeric( $raw_count ) ? max( 0, (int) $raw_count ) : 0;
	$total     = min( 100, max( count( $scf_rows ), $raw_count ) );
	$rows      = array();
	$seen      = array();
	for ( $i = 0; $i < $total; $i++ ) {
		$row     = isset( $scf_rows[ $i ] ) && is_array( $scf_rows[ $i ] ) ? $scf_rows[ $i ] : array();
		$prefix  = 'vfh_ingredient_stories_' . $i . '_';
		$raw_key = trim( (string) get_post_meta( $post_id, $prefix . 'vfh_ingredient_key', true ) );
		$scf_key = trim( (string) ( $row['vfh_ingredient_key'] ?? '' ) );
		$key     = $scf_key ? $scf_key : $raw_key;
		$label   = trim( (string) ( $row['vfh_ingredient_label'] ?? get_post_meta( $post_id, $prefix . 'vfh_ingredient_label', true ) ) );
		$raw     = get_post_meta( $post_id, $prefix . 'vfh_ingredient_image', true );
		$scf     = $row['vfh_ingredient_image'] ?? false;
		$media   = vfhc_mo_check_language( vfhc_mo_compare_image( $raw, $scf ), vfhc_mo_language( $post_id ) );
		if ( $raw_key !== $scf_key ) {
			$media['status']  = 'error';
			$media['notes'][] = 'Raw and SCF-formatted stable ingredient keys disagree.';
		}
		if ( '' === $key ) {
			$media['status']  = 'error';
			$media['notes'][] = 'Ingredient has no stable key.';
		} elseif ( isset( $seen[ $key ] ) ) {
			$media['status']  = 'error';
			$media['notes'][] = 'Duplicate stable ingredient key.';
		}
		$seen[ $key ] = true;
		$rows[]       = array(
			'index' => $i,
			'key'   => $key,
			'label' => $label,
			'media' => $media,
		);
	}
	return $rows;
}

/**
 * Linked translation; ensure the other post really has the expected type and language.
 *
 * @param int    $post_id Post ID.
 * @param string $type Expected post type slug.
 * @param string $lang Language slug.
 */
function vfhc_mo_translation( $post_id, $type, $lang ) {
	if ( ! function_exists( 'pll_get_post_translations' ) || ! in_array( $lang, array( 'vi', 'en' ), true ) ) {
		return 0;
	}
	$target = 'vi' === $lang ? 'en' : 'vi';
	$pairs  = pll_get_post_translations( $post_id );
	$id     = is_array( $pairs ) ? absint( $pairs[ $target ] ?? 0 ) : 0;
	if ( ! $id || get_post_type( $id ) !== $type || vfhc_mo_language( $id ) !== $target || ! current_user_can( 'edit_post', $id ) ) {
		return 0;
	}
	return $id;
}

/**
 * Look up an existing same-language Recipe; never synthesize a Recipe relation.
 *
 * @param int    $dish_id Dish post ID.
 * @param string $lang Language slug.
 */
function vfhc_mo_related_recipe( $dish_id, $lang ) {
	if ( ! in_array( $lang, array( 'vi', 'en' ), true ) ) {
		return 0;
	}
	$recipes = get_posts(
		array(
			'post_type'        => 'vfh_recipe',
			'post_status'      => array( 'publish', 'draft', 'pending', 'private' ),
			'meta_key'         => 'vfh_related_dish', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded relationship lookup for editorial media; capability and language checked before returning.
			'meta_value'       => (string) $dish_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Exact stored Dish relationship.
			'numberposts'      => 20,
			'suppress_filters' => true,
		)
	);
	foreach ( (array) $recipes as $recipe ) {
		if ( is_object( $recipe ) && current_user_can( 'edit_post', $recipe->ID ) && vfhc_mo_language( $recipe->ID ) === $lang ) {
			return (int) $recipe->ID;
		}
	}
	return 0;
}

/**
 * Read-only report for saved content. Must not be exposed to unprivileged users.
 * The metabox validates `edit_post` before calling this function as well.
 *
 * @param int $post_id Post ID.
 */
function vfhc_get_media_report( $post_id ) {
	$post_id = absint( $post_id );
	$post    = $post_id ? get_post( $post_id ) : null;
	if ( ! $post || ! in_array( $post->post_type, array( 'vfh_dish', 'vfh_recipe' ), true ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return array( 'valid' => false );
	}
	$type   = $post->post_type;
	$lang   = vfhc_mo_language( $post_id );
	$report = array(
		'valid'       => true,
		'post_id'     => $post_id,
		'type'        => $type,
		'lang'        => $lang,
		'unsaved'     => 'auto-draft' === $post->post_status,
		'hero'        => vfhc_mo_check_language( vfhc_mo_attachment( get_post_thumbnail_id( $post_id ) ), $lang ),
		'ingredients' => array(),
		'atlas'       => null,
		'translation' => null,
		'related'     => null,
	);
	if ( $report['unsaved'] ) {
		return $report;
	}
	if ( 'vfh_dish' === $type ) {
		$report['ingredients'] = vfhc_mo_ingredients( $post_id );
		$artwork               = vfhc_mo_check_language(
			vfhc_mo_compare_image(
				get_post_meta( $post_id, 'vfh_atlas_artwork', true ),
				vfhc_mo_field( 'vfh_atlas_artwork', $post_id )
			),
			$lang
		);
		$report['atlas']       = array(
			'key'      => '',
			'override' => $artwork,
			'mode'     => ( $artwork['raw_id'] || $artwork['scf_id'] ) ? 'media_override' : 'not_configured',
		);
		$recipe_id             = vfhc_mo_related_recipe( $post_id, $lang );
		if ( $recipe_id ) {
			$report['related'] = array(
				'id'   => $recipe_id,
				'type' => 'vfh_recipe',
				'lang' => $lang,
				'hero' => vfhc_mo_check_language( vfhc_mo_attachment( get_post_thumbnail_id( $recipe_id ) ), $lang ),
			);
		}
	} else {
		$raw               = vfhc_mo_id( get_post_meta( $post_id, 'vfh_related_dish', true ) );
		$field             = vfhc_mo_id( vfhc_mo_field( 'vfh_related_dish', $post_id ) );
		$dish_id           = $raw ? $raw : $field;
		$dish              = $dish_id ? get_post( $dish_id ) : null;
		$valid             = $dish && 'vfh_dish' === $dish->post_type && current_user_can( 'edit_post', $dish_id ) && ( '' === $lang || vfhc_mo_language( $dish_id ) === $lang );
		$report['related'] = array(
			'id'       => $dish_id,
			'type'     => 'vfh_dish',
			'lang'     => $dish_id ? vfhc_mo_language( $dish_id ) : '',
			'valid'    => (bool) $valid,
			'mismatch' => $raw !== $field,
			'hero'     => $valid ? vfhc_mo_check_language( vfhc_mo_attachment( get_post_thumbnail_id( $dish_id ) ), $lang ) : null,
		);
	}
	$partner_id = vfhc_mo_translation( $post_id, $type, $lang );
	if ( $partner_id ) {
		$translation = array(
			'id'          => $partner_id,
			'lang'        => vfhc_mo_language( $partner_id ),
			'hero'        => vfhc_mo_check_language( vfhc_mo_attachment( get_post_thumbnail_id( $partner_id ) ), vfhc_mo_language( $partner_id ) ),
			'ingredients' => 'vfh_dish' === $type ? vfhc_mo_ingredients( $partner_id ) : array(),
		);
		if ( 'vfh_dish' === $type ) {
			$ours   = array();
			$theirs = array();
			foreach ( $report['ingredients'] as $row ) {
				if ( '' !== $row['key'] ) {
					$ours[] = $row['key'];
				}
			}
			foreach ( $translation['ingredients'] as $row ) {
				if ( '' !== $row['key'] ) {
					$theirs[] = $row['key'];
				}
			}
			sort( $ours );
			sort( $theirs );
			$translation['keys_match'] = $ours === $theirs;
		}
		$report['translation'] = $translation;
	}
	return $report;
}
