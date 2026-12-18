<?php
/**
 * Read-only editorial readiness checks.
 * Consumes only saved WordPress, SCF and Polylang data. NO write/update calls.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize SCF image and post-object return formats (ID, array or object).
 *
 * @param mixed $value SCF image or post-object value.
 */
function vfhc_er_id( $value ) {
	if ( is_object( $value ) ) {
		return absint( $value->ID ?? 0 );
	}
	if ( is_array( $value ) ) {
		return absint( $value['ID'] ?? $value['id'] ?? 0 );
	}
	return is_numeric( $value ) ? absint( $value ) : 0;
}

/**
 * Nonempty human text (does not validate culinary facts).
 *
 * @param mixed $value Content to check for nonempty text.
 */
function vfhc_er_has_text( $value ) {
	return is_scalar( $value ) && '' !== trim( wp_strip_all_tags( (string) $value ) );
}

/**
 * Read an SCF value only when the plugin API is available.
 *
 * @param string $name SCF field name.
 * @param int    $post_id Post ID.
 */
function vfhc_er_field( $name, $post_id ) {
	return function_exists( 'get_field' ) ? get_field( $name, $post_id ) : null;
}

/**
 * Register a stable, machine-readable check; the results are informational only.
 *
 * @param array $checks Editorial check records.
 * @param mixed $code Stable check identifier.
 * @param mixed $group Check group identifier.
 * @param mixed $ok Whether the check passes.
 * @param mixed $severity Check severity.
 * @param mixed $label Display label.
 * @param mixed $fix Suggested editorial action.
 * @param mixed $details Additional check details.
 */
function vfhc_er_add( &$checks, $code, $group, $ok, $severity, $label, $fix, $details = '' ) {
	$checks[] = array(
		'code'     => $code,
		'group'    => $group,
		'severity' => $ok ? 'pass' : $severity,
		'label'    => $label,
		'fix'      => $ok ? '' : $fix,
		'details'  => $details,
	);
}

/**
 * Return a per-post report. This function does not update or publish anything.
 *
 * @param int $post_id Saved Dish or Recipe post ID.
 * @return array{post_id:int, post_type:string,language:string,status:string,counts:array,checks:array,unsaved:bool}.
 */
function vfhc_get_readiness_report( $post_id ) {
	$post_id = absint( $post_id );
	$post    = $post_id ? get_post( $post_id ) : null;
	$type    = $post ? $post->post_type : '';
	$checks  = array();
	$lang    = '';
	$unsaved = ! $post || 'auto-draft' === $post->post_status;

	if ( ! $post || ! in_array( $type, array( 'vfh_dish', 'vfh_recipe' ), true ) ) {
		vfhc_er_add( $checks, 'invalid_post', 'basics', false, 'error', 'Dish / Recipe post not found', 'Open a saved Dish or Recipe before running this check.' );
		return vfhc_er_finish( $post_id, $type, '', $checks, true );
	}
	if ( $unsaved ) {
		vfhc_er_add( $checks, 'save_first', 'basics', false, 'warning', 'Save Draft once to check', 'Save a Draft, then refresh this editor to review saved content.' );
		return vfhc_er_finish( $post_id, $type, '', $checks, true );
	}

	vfhc_er_add( $checks, 'title', 'basics', vfhc_er_has_text( $post->post_title ), 'error', 'Title', 'Add a useful title in the WordPress editor.' );
	vfhc_er_add( $checks, 'excerpt', 'basics', vfhc_er_has_text( $post->post_excerpt ), 'warning', 'Short summary', 'Add a concise excerpt for editorial previews and cards.' );
	$scf = function_exists( 'get_field' );
	vfhc_er_add( $checks, 'scf_available', 'basics', $scf, 'warning', 'Secure Custom Fields available', 'Activate Secure Custom Fields to inspect stored custom fields.' );

	$has_pll = function_exists( 'pll_get_post_language' ) && function_exists( 'pll_get_post_translations' );
	vfhc_er_add( $checks, 'polylang_available', 'translation', $has_pll, 'warning', 'Polylang available', 'Activate Polylang to check VI/EN relationships.' );
	if ( $has_pll ) {
		$lang = (string) pll_get_post_language( $post_id, 'slug' );
		vfhc_er_add( $checks, 'language', 'translation', in_array( $lang, array( 'vi', 'en' ), true ), 'error', 'Post language', 'Assign the correct Vietnamese or English language in Polylang.' );
		$translations = (array) pll_get_post_translations( $post_id );
		$partner_lang = 'vi' === $lang ? 'en' : ( 'en' === $lang ? 'vi' : '' );
		$partner_id   = $partner_lang ? absint( $translations[ $partner_lang ] ?? 0 ) : 0;
		$partner      = $partner_id ? get_post( $partner_id ) : null;
		$partner_ok   = $partner && $partner->post_type === $type && function_exists( 'pll_get_post_language' ) && pll_get_post_language( $partner_id, 'slug' ) === $partner_lang;
		vfhc_er_add( $checks, 'translation_partner', 'translation', $partner_ok, $partner_id && ! $partner_ok ? 'error' : 'warning', 'VI/EN translation partner', 'Link the corresponding Dish or Recipe of the other language in Polylang.' );
	} else {
		$partner_id = 0;
		$partner    = null;
	}

	$hero_id = get_post_thumbnail_id( $post_id );
	$hero_ok = $hero_id && wp_attachment_is_image( $hero_id );
	vfhc_er_add( $checks, 'featured_image', 'media', $hero_ok, $hero_id ? 'error' : 'warning', 'Featured Image', $hero_id ? 'Replace the invalid image reference.' : 'Choose a Featured Image in the editor.' );
	if ( $hero_ok ) {
		vfhc_er_add( $checks, 'hero_alt', 'media', vfhc_er_has_text( get_post_meta( $hero_id, '_wp_attachment_image_alt', true ) ), 'info', 'Featured Image alt text', 'Add a meaningful alt text in Media Library (in the appropriate language).' );
	}

	if ( 'vfh_dish' === $type ) {
		vfhc_er_add( $checks, 'dish_story', 'basics', vfhc_er_has_text( $post->post_content ), 'error', 'Dish Story', 'Write the story in WordPress content.' );
		$terms = wp_get_post_terms( $post_id, 'vfh_region' );
		if ( is_wp_error( $terms ) ) {
			$terms = array();
		}
		vfhc_er_add( $checks, 'region', 'taxonomy', ! empty( $terms ), 'warning', 'Region', 'Select the relevant Vietnamese Region taxonomy term.' );
		if ( $terms && $has_pll && function_exists( 'pll_get_term_language' ) && in_array( $lang, array( 'vi', 'en' ), true ) ) {
			$mismatched = array();
			foreach ( $terms as $term ) {
				if ( pll_get_term_language( $term->term_id, 'slug' ) !== $lang ) {
					$mismatched[] = $term->name;
				}
			}
			vfhc_er_add( $checks, 'region_language', 'taxonomy', empty( $mismatched ), 'error', 'Region language', 'Assign Region terms in the same language as the Dish.', implode( ', ', $mismatched ) );
		}
		$art    = $scf ? vfhc_er_id( vfhc_er_field( 'vfh_atlas_artwork', $post_id ) ) : 0;
		$art_ok = $art && ( ! function_exists( 'vfhc_atlas_v201_valid_cutout' ) || vfhc_atlas_v201_valid_cutout( $art ) );
		vfhc_er_add(
			$checks,
			'atlas_artwork',
			'media',
			(bool) $art_ok,
			'warning',
			'Atlas artwork',
			'Choose a transparent PNG/WebP cutout of at least 512 × 512 px in the Dish Editor.'
		);
		if ( $scf ) {
			$rows = vfhc_er_field( 'vfh_ingredient_stories', $post_id );
			$rows = is_array( $rows ) ? array_values( $rows ) : array();
			vfhc_er_add( $checks, 'story_rows', 'ingredients', count( $rows ) > 0, 'warning', 'Ingredient stories', 'Add ingredient stories when the Dish includes an Inside the Dish section.' );
			$keys           = array();
			$issues         = array();
			$missing_images = array();
			$bad_images     = array();
			foreach ( $rows as $index => $row ) {
				$row_no = $index + 1;
				if ( ! is_array( $row ) ) {
					$issues[] = '#' . $row_no . ': invalid row';
					continue;
				}
				$key = trim( (string) ( $row['vfh_ingredient_key'] ?? '' ) );
				if ( ! preg_match( '/^[a-z0-9_]{2,40}$/', $key ) ) {
					$issues[] = '#' . $row_no . ': invalid key';
				}
				if ( '' !== $key && isset( $keys[ $key ] ) ) {
					$issues[] = '#' . $row_no . ': duplicate key ' . $key;
				}
				if ( '' !== $key ) {
					$keys[ $key ] = true;
				}
				if ( ! vfhc_er_has_text( $row['vfh_ingredient_label'] ?? '' ) || ! vfhc_er_has_text( $row['vfh_ingredient_note'] ?? '' ) ) {
					$issues[] = '#' . $row_no . ': label/note incomplete';
				}
				$image = vfhc_er_id( $row['vfh_ingredient_image'] ?? 0 );
				$meta  = get_post_meta( $post_id, 'vfh_ingredient_stories_' . $index . '_vfh_ingredient_image', true );
				if ( $image && wp_attachment_is_image( $image ) ) {
					continue;
				}
				if ( $image || vfhc_er_id( $meta ) ) {
					$bad_images[] = '#' . $row_no;
				} else {
					$missing_images[] = '#' . $row_no;
				}
			}
			vfhc_er_add( $checks, 'story_row_content', 'ingredients', empty( $issues ), 'error', 'Ingredient keys, labels and notes', 'Fix the listed rows; stable lowercase keys must be unique.', implode( '; ', $issues ) );
			if ( $rows ) {
				vfhc_er_add( $checks, 'story_images', 'media', empty( $bad_images ), 'error', 'Ingredient image references', 'Re-select invalid images and save/reload the editor.', implode( ', ', $bad_images ) );
				vfhc_er_add( $checks, 'story_images_missing', 'media', empty( $missing_images ), 'warning', 'Ingredient images complete', 'Add an image to each story row if the Dish uses ingredient switching.', implode( ', ', $missing_images ) );
			}
			if ( $has_pll && $partner && 'vfh_dish' === $partner->post_type ) {
				$partner_rows = vfhc_er_field( 'vfh_ingredient_stories', $partner_id );
				$partner_keys = array();
				foreach ( (array) $partner_rows as $row ) {
					if ( is_array( $row ) && isset( $row['vfh_ingredient_key'] ) ) {
						$partner_keys[] = (string) $row['vfh_ingredient_key'];
					}
				}
				$our_keys = array_keys( $keys );
				sort( $our_keys );
				sort( $partner_keys );
				vfhc_er_add( $checks, 'translated_story_keys', 'translation', $our_keys === $partner_keys, 'warning', 'VI/EN ingredient key sets', 'Review key names across translations; order may differ.' );
			}
		}
		$source_url = $scf ? vfhc_er_field( 'vfh_story_source_url', $post_id ) : '';
		if ( $source_url ) {
			vfhc_er_add( $checks, 'story_source_https', 'extras', function_exists( 'vfhc_v2_validate_https' ) ? ! is_wp_error( vfhc_v2_validate_https( $source_url ) ) : 0 === strpos( (string) $source_url, 'https://' ), 'warning', 'Story source URL uses HTTPS', 'Use a valid verified HTTPS source URL.' );
		}
	} else { // Recipe.
		$related     = $scf ? vfhc_er_id( vfhc_er_field( 'vfh_related_dish', $post_id ) ) : vfhc_er_id( get_post_meta( $post_id, 'vfh_related_dish', true ) );
		$dish        = $related ? get_post( $related ) : null;
		$relation_ok = $dish && 'vfh_dish' === $dish->post_type;
		vfhc_er_add( $checks, 'related_dish', 'relationship', $relation_ok, 'error', 'Related Dish', 'Link an existing Dish in the Recipe basic details.' );
		if ( $relation_ok && $has_pll && in_array( $lang, array( 'vi', 'en' ), true ) ) {
			vfhc_er_add( $checks, 'related_dish_language', 'relationship', pll_get_post_language( $related, 'slug' ) === $lang, 'error', 'Related Dish language', 'Choose the Dish in the same language as the Recipe.' );
		}
		if ( $scf ) {
			foreach ( array(
				'vfh_prep' => 'Preparation time',
				'vfh_cook' => 'Cooking time',
			) as $field => $label ) {
				$v     = vfhc_er_field( $field, $post_id );
				$valid = '' !== (string) $v && null !== $v && is_numeric( $v ) && (float) $v >= 0;
				vfhc_er_add( $checks, $field, 'recipe', $valid, 'error', $label, 'Enter a nonnegative number of minutes.' );
				if ( $valid && 0.0 === (float) $v ) {
					vfhc_er_add( $checks, $field . '_zero', 'recipe', false, 'info', $label . ' is zero', 'Review whether zero minutes is intentional.' );
				}
			}
			$servings       = vfhc_er_field( 'vfh_servings', $post_id );
			$valid_servings = is_numeric( $servings ) && (int) $servings > 0 && (float) (int) $servings === (float) $servings;
			vfhc_er_add( $checks, 'servings', 'recipe', $valid_servings, 'error', 'Base servings', 'Enter a positive whole number.' );
			$items = vfhc_er_field( 'vfh_ingredients', $post_id );
			$items = is_array( $items ) ? array_values( $items ) : array();
			vfhc_er_add( $checks, 'ingredient_rows', 'ingredients', count( $items ) > 0, 'error', 'Recipe ingredients', 'Add at least one ingredient.' );
			$bad_items             = array();
			$structured            = 0;
			$incomplete_structured = array();
			foreach ( $items as $i => $row ) {
				if ( ! is_array( $row ) || ! vfhc_er_has_text( $row['vfh_ingredient_item'] ?? '' ) ) {
					$bad_items[] = '#' . ( $i + 1 );
				}
				if ( is_array( $row ) ) {
					$name    = vfhc_er_has_text( $row['vfh_ingredient_name'] ?? '' );
					$qty     = $row['vfh_ingredient_quantity'] ?? '';
					$has_qty = '' !== (string) $qty && null !== $qty;
					if ( $name || $has_qty ) {
						++$structured;
						if ( ! $name || ! $has_qty || ! is_numeric( $qty ) || (float) $qty < 0 ) {
							$incomplete_structured[] = '#' . ( $i + 1 );
						}
					}
				}
			}
			vfhc_er_add( $checks, 'ingredient_rows_valid', 'ingredients', empty( $bad_items ), 'error', 'Ingredient row text', 'Fill in each ingredient line.', implode( ', ', $bad_items ) );
			if ( $structured ) {
				vfhc_er_add( $checks, 'structured_scaling', 'ingredients', empty( $incomplete_structured ) && count( $items ) === $structured, 'warning', 'Structured serving amounts', 'Complete name and numeric quantity in all rows before using serving scaling.', implode( ', ', $incomplete_structured ) );
			}
			$steps = vfhc_er_field( 'vfh_steps', $post_id );
			$steps = is_array( $steps ) ? array_values( $steps ) : array();
			vfhc_er_add( $checks, 'step_rows', 'recipe', count( $steps ) > 0, 'error', 'Cooking steps', 'Add at least one cooking step.' );
			$bad_steps = array();
			foreach ( $steps as $i => $row ) {
				if ( ! is_array( $row ) || ! vfhc_er_has_text( $row['vfh_step_instruction'] ?? '' ) ) {
					$bad_steps[] = '#' . ( $i + 1 );
				}
			}
			vfhc_er_add( $checks, 'step_rows_valid', 'recipe', empty( $bad_steps ), 'error', 'Step descriptions', 'Fill in each cooking step.', implode( ', ', $bad_steps ) );
		}
	}

	return vfhc_er_finish( $post_id, $type, $lang, $checks, false );
}

/**
 * Summarize, never mutate.
 *
 * @param int    $post_id Post ID.
 * @param string $type Expected post type slug.
 * @param string $lang Language slug.
 * @param array  $checks Editorial check records.
 * @param mixed  $unsaved Whether the post has unsaved changes.
 */
function vfhc_er_finish( $post_id, $type, $lang, $checks, $unsaved ) {
	$counts = array(
		'pass'    => 0,
		'warning' => 0,
		'error'   => 0,
		'info'    => 0,
	);
	foreach ( $checks as $check ) {
		if ( isset( $counts[ $check['severity'] ] ) ) {
			++$counts[ $check['severity'] ]; }
	}
	$status = $unsaved ? 'in_progress' : ( $counts['error'] ? 'needs_attention' : ( $counts['warning'] ? 'in_progress' : 'ready_for_review' ) );
	return array(
		'post_id'   => $post_id,
		'post_type' => $type,
		'language'  => $lang,
		'status'    => $status,
		'counts'    => $counts,
		'checks'    => $checks,
		'unsaved'   => $unsaved,
	);
}
