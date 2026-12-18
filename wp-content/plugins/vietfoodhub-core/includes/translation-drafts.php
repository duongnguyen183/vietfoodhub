<?php
/**
 * Opt-in VI/EN translation draft creation without continuous synchronization.
 * Preview and editor metabox perform no writes. A nonce-protected admin-post
 * request is the *only* route that may create a translation.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/translation-draft-plan.php';
require_once __DIR__ . '/translation-draft-admin.php';
/** POST-only creation; idempotent via the Polylang pair + a durable atomic option lock. */
add_action( 'admin_post_vfhc_create_translation_draft', 'vfhc_td_handle_create' );
/**
 * Handle create for VietFoodHub.
 *
 * @throws RuntimeException When creating or linking the Draft fails.
 */
function vfhc_td_handle_create() {
	if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		wp_die( 'POST required.', '', array( 'response' => 405 ) );
	}
	$source_id = isset( $_POST['source'] ) && is_string( $_POST['source'] ) && ctype_digit( wp_unslash( $_POST['source'] ) ) ? absint( wp_unslash( $_POST['source'] ) ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Validate the raw digit-only ID; the ID is needed to verify the action-specific nonce before any write.
	if ( ! $source_id || ! current_user_can( 'edit_post', $source_id ) ) {
		wp_die( 'Insufficient permission.' );
	}
	$expected_type     = isset( $_POST['expected_type'] ) && is_string( $_POST['expected_type'] ) ? sanitize_key( wp_unslash( $_POST['expected_type'] ) ) : '';
	$expected_src_lang = isset( $_POST['expected_source_lang'] ) && is_string( $_POST['expected_source_lang'] ) ? sanitize_key( wp_unslash( $_POST['expected_source_lang'] ) ) : '';
	$expected_dst_lang = isset( $_POST['expected_target_lang'] ) && is_string( $_POST['expected_target_lang'] ) ? sanitize_key( wp_unslash( $_POST['expected_target_lang'] ) ) : '';
	check_admin_referer( 'vfhc_create_translation_' . $source_id . '_' . $expected_dst_lang );
	$plan = vfhc_td_plan( $source_id );
	if ( $plan['existing_id'] && ! $plan['errors'] ) {
		wp_safe_redirect( get_edit_post_link( $plan['existing_id'], 'raw' ) );
		exit;
	}
	if ( ! $plan['ready'] || $plan['type'] !== $expected_type || $plan['source_lang'] !== $expected_src_lang || $plan['target_lang'] !== $expected_dst_lang ) {
		wp_die( 'Translation preflight changed or failed. No Draft was created. Return to the source and review the plan.' );
	}
	// add_option uses a unique option_name; it provides an atomic lock across requests.
	$lock_name = 'vfhc_td_lock_' . $source_id . '_' . $plan['target_lang'];
	$lock      = array(
		'source'      => $source_id,
		'target'      => $plan['target_lang'],
		'started_gmt' => gmdate( 'c' ),
		'new_post_id' => 0,
		'state'       => 'starting',
	);
	if ( ! add_option( $lock_name, $lock, '', false ) ) {
		$again = vfhc_td_plan( $source_id );
		if ( $again['existing_id'] && ! $again['errors'] ) {
			wp_safe_redirect( get_edit_post_link( $again['existing_id'], 'raw' ) );
			exit;
		}
		$prior    = get_option( $lock_name );
		$prior_id = is_array( $prior ) ? absint( $prior['new_post_id'] ?? 0 ) : 0;
		wp_die( esc_html( 'Creation is locked or a previous attempt was interrupted. ' . ( $prior_id ? 'New Draft ID: #' . $prior_id . '. ' : '' ) . 'Return to Tools → Translation Draft to inspect the recovery checklist. Do not retry automatically or delete a partially created Draft.' ) );
	}
	$new_id   = 0;
	$complete = false;
	$failure  = '';
	try {
		$fresh = vfhc_td_plan( $source_id ); // Must refresh after acquiring the lock.
		if ( $fresh['existing_id'] || ! $fresh['ready'] ) {
			throw new RuntimeException( 'Preflight changed after acquiring lock.' );
		}
		$type        = $fresh['type'];
		$placeholder = 'en' === $fresh['target_lang'] ? 'English translation draft' : 'Bản nháp dịch tiếng Việt';
		$slug        = 'vfh-translation-' . $fresh['target_lang'] . '-' . ( 'vfh_dish' === $type ? 'dish' : 'recipe' ) . '-' . $source_id;
		$new_id      = wp_insert_post(
			array(
				'post_type'    => $type,
				'post_status'  => 'draft',
				'post_author'  => get_current_user_id(),
				'post_title'   => $placeholder . ' #' . $source_id,
				'post_name'    => $slug,
				'post_content' => '',
				'post_excerpt' => '',
				'meta_input'   => array(
					'_vfhc_td_source_id'   => $source_id,
					'_vfhc_td_target_lang' => $fresh['target_lang'],
				),
			),
			true
		);
		if ( is_wp_error( $new_id ) || ! $new_id ) {
			$failure = is_wp_error( $new_id ) ? $new_id->get_error_message() : 'wp_insert_post returned empty ID';
			$new_id  = 0;
			throw new RuntimeException( $failure );
		}
		$new_id              = absint( $new_id );
		$lock['new_post_id'] = $new_id;
		$lock['state']       = 'draft-created';
		update_option( $lock_name, $lock, false );
		pll_set_post_language( $new_id, $fresh['target_lang'] );
		if ( pll_get_post_language( $new_id, 'slug' ) !== $fresh['target_lang'] || 'draft' !== get_post_status( $new_id ) ) {
			throw new RuntimeException( 'Language or status verification failed after Draft creation.' );
		}
		// Only these safe, invariant fields are copied. No repeater rows or media are copied.
		if ( 'vfh_dish' === $type ) {
			$assigned = wp_set_object_terms( $new_id, array( $fresh['region_id'] ), 'vfh_region' );
			if ( is_wp_error( $assigned ) ) {
				throw new RuntimeException( 'Failed to assign translated Region.' );
			}
			if ( '' !== $fresh['local_name'] && ! update_field( 'field_vfh_local_name', $fresh['local_name'], $new_id ) ) {
				throw new RuntimeException( 'Could not copy local name.' );
			}
			if ( ! empty( $fresh['atlas'] ) && ! update_field( 'field_vfh_atlas_artwork', $fresh['atlas'], $new_id ) ) {
				throw new RuntimeException( 'Could not copy Atlas key.' );
			}
		} else {
			$relation = vfhc_validate_recipe_dish_relation( $new_id, $fresh['target_dish'] );
			if ( is_wp_error( $relation ) ) {
				throw new RuntimeException( $relation->get_error_message() );
			}
			if ( ! update_field( 'field_vfh_related_dish', $fresh['target_dish'], $new_id ) ) {
				throw new RuntimeException( 'Could not set related Dish.' );
			}
			foreach ( array( 'vfh_prep', 'vfh_cook', 'vfh_servings' ) as $field ) {
				if ( array_key_exists( $field, $fresh['times'] ) && ! update_field( 'field_' . $field, $fresh['times'][ $field ], $new_id ) ) {
					throw new RuntimeException( 'Could not copy numerical field ' . $field . '.' );
				}
			}
		}
		// Connect the pair only after the destination identity and technical fields are set.
		$vi_id  = 'vi' === $fresh['source_lang'] ? $source_id : $new_id;
		$en_id  = 'en' === $fresh['source_lang'] ? $source_id : $new_id;
		$linked = vfhc_save_translation_pair_safely( $vi_id, $en_id, 'post' );
		if ( is_wp_error( $linked ) ) {
			throw new RuntimeException( $linked->get_error_message() );
		}
		$source_pair = pll_get_post_translations( $source_id );
		$dest_pair   = pll_get_post_translations( $new_id );
		if ( absint( $source_pair[ $fresh['target_lang'] ] ?? 0 ) !== $new_id ||
			absint( $dest_pair[ $fresh['source_lang'] ] ?? 0 ) !== $source_id ||
			'draft' !== get_post_status( $new_id ) || get_post_thumbnail_id( $new_id ) ) {
			throw new RuntimeException( 'Post-link verification failed; inspect the new Draft before retrying.' );
		}
		$new_post = get_post( $new_id );
		if ( ! $new_post || trim( (string) $new_post->post_content ) !== '' || trim( (string) $new_post->post_excerpt ) !== '' ||
			get_post_meta( $new_id, 'vfh_ingredient_stories', true ) !== '' ||
			get_post_meta( $new_id, 'vfh_ingredients', true ) !== '' ||
			get_post_meta( $new_id, 'vfh_steps', true ) !== '' ) {
			throw new RuntimeException( 'Unexpected content was copied into the target Draft; review manually.' );
		}
		$complete = true;
	} catch ( Throwable $e ) {
		$failure = $e->getMessage();
	}
	if ( $complete ) {
		delete_option( $lock_name );
		$edit = get_edit_post_link( $new_id, 'raw' );
		wp_safe_redirect( $edit ? add_query_arg( 'vfhc_td_created', '1', $edit ) : admin_url( 'edit.php?post_type=' . $plan['type'] ) );
		exit;
	}
	// Clear lock only if nothing was created. Retain it with the created ID on partial failure.
	if ( ! $new_id ) {
		delete_option( $lock_name ); } else {
		$lock['state'] = 'partial-failure';
		$lock['error'] = $failure;
		update_option( $lock_name, $lock, false );
		}
		wp_die(
			esc_html(
				'Translation Draft creation stopped: ' . $failure . '. ' .
				( $new_id ? 'Partially created Draft ID #' . $new_id . '. ' : 'No new Draft. ' ) .
				'Do not repeat Create until you inspect the Polylang mapping and the lock option ' . $lock_name . '.'
			)
		);
}

add_action( 'admin_notices', 'vfhc_td_created_notice' );
/**
 * Display the translation draft creation notice.
 */
function vfhc_td_created_notice() {
	if ( ! isset( $_GET['vfhc_td_created'] ) || ! is_string( $_GET['vfhc_td_created'] ) || '1' !== sanitize_text_field( wp_unslash( $_GET['vfhc_td_created'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice flag; no state mutation.
		return;
	}
	if ( ! isset( $_GET['post'] ) || ! is_string( $_GET['post'] ) || ! ctype_digit( wp_unslash( $_GET['post'] ) ) || ! current_user_can( 'edit_post', absint( wp_unslash( $_GET['post'] ) ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Validate the raw digit-only ID before integer conversion; this is a read-only capability-checked view. Read-only notice requires edit_post capability for the target.
		return;
	}
	echo '<div class="notice notice-success is-dismissible"><p>Translation Draft created and linked. Translate the title, article, ingredient stories/steps and select localized images before publishing.</p></div>';
}
