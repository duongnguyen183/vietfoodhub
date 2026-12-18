<?php
/**
 * Read-only translation preflight, duplicate detection and recovery state.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Return the other supported language, not the logged-in user's UI locale.
 *
 * @param string $language Source language slug.
 */
function vfhc_td_other_language( $language ) {
	return 'vi' === $language ? 'en' : ( 'en' === $language ? 'vi' : '' );
}

/**
 * Get the post types supported by translation drafts.
 */
function vfhc_td_post_types() {
	return array( 'vfh_dish', 'vfh_recipe' );
}

/**
 * All candidate scanning is read-only; never treat a same-name Dish alone as proof of duplication.
 *
 * @param int   $source_id Source post ID.
 * @param mixed $target_lang Destination language slug.
 */
function vfhc_td_conflicting_candidates( $source_id, $target_lang ) {
	$type           = get_post_type( $source_id );
	$ids            = get_posts(
		array(
			'post_type'        => $type,
			'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ),
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'suppress_filters' => true, // Inspect every language; filter explicitly via Polylang.
			'no_found_rows'    => true,
		)
	);
	$candidate_slug = 'vfh-translation-' . $target_lang . '-' . ( 'vfh_dish' === $type ? 'dish' : 'recipe' ) . '-' . $source_id;
	$strong         = array();
	$weak           = array();
	$source_title   = trim( (string) get_the_title( $source_id ) );
	$source_local   = 'vfh_dish' === $type ? trim( (string) get_post_meta( $source_id, 'vfh_local_name', true ) ) : '';
	foreach ( (array) $ids as $id ) {
		$id = absint( $id );
		if ( ! $id || $id === $source_id || pll_get_post_language( $id, 'slug' ) !== $target_lang ) {
			continue;
		}
		$p = get_post( $id );
		if ( ! $p ) {
			continue;
		}
		$reason = array();
		if ( $p->post_name === $candidate_slug ) {
			$reason[] = 'reserved translation slug';
		}
		if ( absint( get_post_meta( $id, '_vfhc_td_source_id', true ) ) === $source_id ) {
			$reason[] = 'existing translation source marker';
		}
		if ( $reason ) {
			$strong[] = array(
				'id'     => $id,
				'reason' => implode( ', ', $reason ),
			);
			continue;
		}
		// Weak matches are shown for manual review, but not assumed duplicates solely by name.
		if ( '' !== $source_title && trim( (string) $p->post_title ) === $source_title ) {
			$weak[] = array(
				'id'     => $id,
				'reason' => 'matching source title; review manually',
			);
		} elseif ( '' !== $source_local && trim( (string) get_post_meta( $id, 'vfh_local_name', true ) ) === $source_local ) {
			$weak[] = array(
				'id'     => $id,
				'reason' => 'shared Vietnamese name; may be legitimate',
			);
		}
	}
	return array(
		'strong' => $strong,
		'review' => $weak,
	);
}

/**
 * Read-only preflight used by both the preview and the POST handler.
 * Returns a plan with blocking issues and (separately) review-only candidates.
 *
 * @param int $source_id Source post ID.
 */
function vfhc_td_plan( $source_id ) {
	$source_id = absint( $source_id );
	$plan      = array(
		'source_id'   => $source_id,
		'type'        => '',
		'source_lang' => '',
		'target_lang' => '',
		'existing_id' => 0,
		'errors'      => array(),
		'review'      => array(),
		'copy'        => array(),
		'translate'   => array(),
		'region_id'   => 0,
		'target_dish' => 0,
		'source_dish' => 0,
		'atlas'       => '',
		'local_name'  => '',
		'times'       => array(),
		'reference'   => array(),
		'ready'       => false,
	);
	$post      = $source_id ? get_post( $source_id ) : false;
	if ( ! $post || ! in_array( $post->post_type, vfhc_td_post_types(), true ) || in_array( $post->post_status, array( 'auto-draft', 'trash', 'inherit' ), true ) ) {
		$plan['errors'][] = 'Open a saved Dish or Recipe that is not in Trash.';
		return $plan;
	}
	$plan['type']     = $post->post_type;
	$post_type_object = get_post_type_object( $post->post_type );
	if ( ! current_user_can( 'edit_post', $source_id ) || ! $post_type_object || ! current_user_can( $post_type_object->cap->create_posts ) ) {
		$plan['errors'][] = 'Your account needs permission to edit this post and create a Draft of the same type.';
		return $plan;
	}
	if ( ! function_exists( 'pll_get_post_language' ) || ! function_exists( 'pll_get_post_translations' ) ||
		! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_get_post' ) ||
		! function_exists( 'pll_get_term' ) || ! function_exists( 'vfhc_save_translation_pair_safely' ) ) {
		$plan['errors'][] = 'Required Polylang APIs are unavailable.';
		return $plan;
	}
	if ( ! function_exists( 'vfhc_scf_ready' ) || ! vfhc_scf_ready() ) {
		$plan['errors'][] = 'Secure Custom Fields is not active.';
		return $plan;
	}
	$source_lang         = pll_get_post_language( $source_id, 'slug' );
	$target_lang         = vfhc_td_other_language( $source_lang );
	$plan['source_lang'] = $source_lang;
	$plan['target_lang'] = $target_lang;
	if ( ! $target_lang ) {
		$plan['errors'][] = 'Assign either Vietnamese (vi) or English (en) to the source post.';
		return $plan;
	}
	$configured = function_exists( 'pll_languages_list' ) ? pll_languages_list( array( 'fields' => 'slug' ) ) : array();
	if ( ! in_array( $source_lang, (array) $configured, true ) || ! in_array( $target_lang, (array) $configured, true ) ) {
		$plan['errors'][] = 'Both vi and en must be configured in Polylang.';
		return $plan;
	}
	$pairs = pll_get_post_translations( $source_id );
	if ( ! is_array( $pairs ) ) {
		$pairs = array();
	}
	if ( isset( $pairs[ $source_lang ] ) && absint( $pairs[ $source_lang ] ) !== $source_id ) {
		$plan['errors'][] = 'The source is attached to an inconsistent Polylang translation group.';
		return $plan;
	}
	$direct_target = absint( pll_get_post( $source_id, $target_lang ) );
	$group_target  = absint( $pairs[ $target_lang ] ?? 0 );
	if ( $direct_target && $group_target && $direct_target !== $group_target ) {
		$plan['errors'][] = 'Polylang APIs disagree on the destination translation ID.';
		return $plan;
	}
	$existing = $direct_target ? $direct_target : $group_target;
	if ( $existing ) {
		if ( get_post_type( $existing ) !== $post->post_type || pll_get_post_language( $existing, 'slug' ) !== $target_lang ) {
			$plan['errors'][] = 'The linked destination post has an unexpected type or language; review manually.';
		} elseif ( ! current_user_can( 'edit_post', $existing ) ) {
			$plan['errors'][] = 'A translation already exists but cannot be edited by this account.';
		} else {
			$plan['existing_id'] = $existing;
		}
		return $plan;
	}
	$plan['translate'] = array( 'Title, excerpt and article body', 'Hero image, captions and image alt text' );
	if ( 'vfh_dish' === $post->post_type ) {
		$plan['local_name'] = trim( (string) get_post_meta( $source_id, 'vfh_local_name', true ) );
		$plan['atlas']      = absint( get_post_meta( $source_id, 'vfh_atlas_artwork', true ) );
		$terms              = wp_get_post_terms( $source_id, 'vfh_region' );
		if ( is_wp_error( $terms ) || ! is_array( $terms ) || 1 !== count( $terms ) ) {
			$plan['errors'][] = 'Select exactly one Region on the source Dish before creating a translation.';
		} else {
			$source_term    = $terms[0];
			$target_term_id = absint( pll_get_term( $source_term->term_id, $target_lang ) );
			$target_term    = $target_term_id ? get_term( $target_term_id, 'vfh_region' ) : false;
			if ( ! $target_term || is_wp_error( $target_term ) || 'vfh_region' !== $target_term->taxonomy ||
				! function_exists( 'pll_get_term_language' ) || pll_get_term_language( $target_term_id, 'slug' ) !== $target_lang ||
				( function_exists( 'pll_get_term_translations' ) && absint( ( pll_get_term_translations( $target_term_id ) ? pll_get_term_translations( $target_term_id ) : array() )[ $source_lang ] ?? 0 ) !== (int) $source_term->term_id ) ) {
				$plan['errors'][] = 'No valid reciprocal translated Region term exists for ' . $target_lang . '.';
			} else {
				$plan['region_id'] = $target_term_id;
				$region_source_key = (string) get_term_meta( $source_term->term_id, 'vfh_atlas_region_key', true );
				$region_target_key = (string) get_term_meta( $target_term_id, 'vfh_atlas_region_key', true );
				if ( '' !== $region_source_key && '' !== $region_target_key && $region_target_key !== $region_source_key ) {
					$plan['errors'][] = 'The translated Region has a different Atlas region identity.';
				}
			}
		}
		$raw = get_field( 'vfh_ingredient_stories', $source_id );
		foreach ( is_array( $raw ) ? $raw : array() as $row ) {
			$key = $row['vfh_ingredient_key'] ?? '';
			if ( is_string( $key ) && preg_match( '/^[a-z][a-z0-9_]{1,39}$/', $key ) ) {
				$plan['reference'][] = $key;
			}
		}
		$plan['reference']   = array_values( array_unique( $plan['reference'] ) );
		$plan['copy']        = array( 'Vietnamese/local dish name (if present)', 'Atlas artwork (if present)', 'Region: translated term #' . $plan['region_id'] );
		$plan['translate'][] = 'Cultural story, ingredient labels/notes and any source quotes';
		$plan['translate'][] = 'Ingredient-story rows are NOT precreated: required translated labels/notes must be entered by an editor';
	} else {
		$dish_id             = absint( get_post_meta( $source_id, 'vfh_related_dish', true ) );
		$plan['source_dish'] = $dish_id;
		if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || pll_get_post_language( $dish_id, 'slug' ) !== $source_lang ||
			is_wp_error( vfhc_validate_recipe_dish_relation( $source_id, $dish_id ) ) ) {
			$plan['errors'][] = 'Source Recipe must link to a valid Dish in the same language.';
		} else {
			$target_dish = absint( pll_get_post( $dish_id, $target_lang ) );
			if ( ! $target_dish || 'vfh_dish' !== get_post_type( $target_dish ) || pll_get_post_language( $target_dish, 'slug' ) !== $target_lang ||
				in_array( get_post_status( $target_dish ), array( 'trash', 'auto-draft' ), true ) ) {
				$plan['errors'][] = 'Create or repair the translated Dish before creating the Recipe translation.';
			} else {
				$plan['target_dish'] = $target_dish;
			}
		}
		foreach ( array( 'vfh_prep', 'vfh_cook', 'vfh_servings' ) as $key ) {
			$raw = get_post_meta( $source_id, $key, true );
			if ( '' === (string) $raw ) {
				continue;
			}
			if ( ! is_numeric( $raw ) || (float) $raw < 0 || (float) (int) $raw !== (float) $raw ||
				( 'vfh_servings' === $key && (int) $raw < 1 ) ) {
				$plan['errors'][] = 'Invalid numeric Recipe field: ' . $key . '.';
			} else {
				$plan['times'][ $key ] = (int) $raw;
			}
		}
		$ingredients         = get_field( 'vfh_ingredients', $source_id );
		$steps               = get_field( 'vfh_steps', $source_id );
		$plan['reference']   = array(
			'ingredient_count' => count( (array) $ingredients ),
			'step_count'       => count( (array) $steps ),
		);
		$plan['copy']        = array( 'Recipe time/servings numbers when valid', 'Related Dish: translated post #' . $plan['target_dish'] );
		$plan['translate'][] = 'Ingredient lines, structured ingredient names/units, recipe steps and cooking notes';
		$plan['translate'][] = 'Required ingredient and step repeater rows are NOT precreated in the Draft';
	}
	$matches = vfhc_td_conflicting_candidates( $source_id, $target_lang );
	foreach ( $matches['strong'] as $match ) {
		$plan['errors'][] = 'Possible existing unlinked translation #' . $match['id'] . ' (' . $match['reason'] . '); review manually.';
	}
	foreach ( $matches['review'] as $match ) {
		$plan['review'][] = 'Potential same-name candidate #' . $match['id'] . ' (' . $match['reason'] . ').';
	}
	// Weak matches require manual review too: never auto-create over an ambiguous candidate.
	if ( $plan['review'] ) {
		$plan['errors'][] = 'Review candidate posts before creating: same-name candidates exist in the destination language.';
	}
	$plan['ready'] = empty( $plan['errors'] );
	return $plan;
}

/**
 * Read-only recovery state; never clear a lock or change a partially created Draft.
 *
 * @param int   $source_id Source post ID.
 * @param mixed $target_lang Destination language slug.
 */
function vfhc_td_lock_status( $source_id, $target_lang ) {
	$source_id = absint( $source_id );
	if ( ! $source_id || ! in_array( $target_lang, array( 'vi', 'en' ), true ) ) {
		return null;
	}
	$name = 'vfhc_td_lock_' . $source_id . '_' . $target_lang;
	$lock = get_option( $name, false );
	if ( ! is_array( $lock ) ) {
		return null;
	}
	$new_id    = absint( $lock['new_post_id'] ?? 0 );
	$post      = $new_id ? get_post( $new_id ) : null;
	$linked_id = function_exists( 'pll_get_post' ) ? absint( pll_get_post( $source_id, $target_lang ) ) : 0;
	return array(
		'option'      => $name,
		'source_id'   => $source_id,
		'target_lang' => $target_lang,
		'state'       => sanitize_key( $lock['state'] ?? 'unknown' ),
		'started_gmt' => sanitize_text_field( $lock['started_gmt'] ?? '' ),
		'new_post_id' => $new_id,
		'post_exists' => (bool) $post,
		'post_status' => $post ? $post->post_status : '',
		'linked_id'   => $linked_id,
		'error'       => sanitize_text_field( $lock['error'] ?? '' ),
	);
}
