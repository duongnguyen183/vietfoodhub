<?php
/**
 * Translation draft preview, metabox and recovery information.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-visible recovery checklist; no automatic unlocking or data writes.
 *
 * @param int   $source_id Source post ID.
 * @param mixed $target_lang Destination language slug.
 */
function vfhc_td_render_recovery( $source_id, $target_lang ) {
	if ( ! current_user_can( 'edit_post', $source_id ) ) {
		return;
	}
	$status = vfhc_td_lock_status( $source_id, $target_lang );
	if ( ! $status ) {
		return;
	}
	echo '<div class="notice notice-warning inline"><p><strong>Translation creation requires review.</strong> Lock state: ' . esc_html( $status['state'] );
	if ( $status['started_gmt'] ) {
		echo ' · Started (UTC): ' . esc_html( $status['started_gmt'] );
	}
	echo '.</p>';
	if ( $status['new_post_id'] ) {
		echo '<p>Recorded Draft #' . esc_html( (string) $status['new_post_id'] ) . ' · ' . esc_html( $status['post_exists'] ? $status['post_status'] : 'post not found' ) . '.</p>';
		if ( $status['post_exists'] && current_user_can( 'edit_post', $status['new_post_id'] ) ) {
			$url = get_edit_post_link( $status['new_post_id'], 'raw' );
			if ( $url ) {
				echo '<p><a href="' . esc_url( $url ) . '">Inspect partially created Draft</a></p>';
			}
		}
	}
	if ( $status['linked_id'] ) {
		echo '<p>Polylang currently links to post #' . esc_html( (string) $status['linked_id'] ) . '.</p>';
	}
	if ( $status['error'] ) {
		echo '<p>Last error: ' . esc_html( $status['error'] ) . '</p>';
	}
	echo '<p><strong>Recovery:</strong> Inspect the source, recorded Draft, its language, Region/related Dish, and Polylang pair first. Never click Create again while this lock exists. Do not delete the Draft automatically. If the attempt has finished or been manually reconciled, an administrator can remove only the verified lock option using WP-CLI:</p>';
	echo '<p><code>wp option get ' . esc_html( $status['option'] ) . ' --format=json</code></p>';
	echo '<p><code>wp option delete ' . esc_html( $status['option'] ) . '</code></p>';
	echo '<p class="description">The delete command is for after manual verification, not an automatic recovery step. This screen performs no writes.</p></div>';
}

/** Gutenberg-compatible info-only metabox, never contains a nested form. */
add_action( 'add_meta_boxes', 'vfhc_td_add_metabox' );
/**
 * Add metabox for VietFoodHub.
 */
function vfhc_td_add_metabox() {
	foreach ( vfhc_td_post_types() as $type ) {
		// Place next to editorial metaboxes in Gutenberg's main Meta Boxes area.
		add_meta_box( 'vfhc-translation-workflow', 'Translation Workflow · VI/EN', 'vfhc_td_metabox', $type, 'normal', 'high' );
	}
}
/**
 * Render the translation draft actions for the source post.
 *
 * @param mixed $post Post being edited.
 */
function vfhc_td_metabox( $post ) {
	$plan = vfhc_td_plan( $post->ID );
	vfhc_td_render_recovery( $post->ID, $plan['target_lang'] );
	if ( $plan['existing_id'] && ! $plan['errors'] ) {
		$linked_id = $plan['existing_id'];
		$url       = get_edit_post_link( $linked_id, 'raw' );
		echo '<p><strong>Already linked · ' . esc_html( strtoupper( $plan['target_lang'] ) ) . '</strong></p>';
		echo '<p>' . esc_html( get_the_title( $linked_id ) ) . ' <span class="description">(#' . esc_html( (string) $linked_id ) . ' · ' . esc_html( get_post_status( $linked_id ) ) . ')</span></p>';
		if ( $url ) {
			echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">Open linked translation</a></p>';
		}
		echo '<p class="description">A translation is already connected. No new Draft will be created.</p>';
		return;
	}
	echo '<p class="description">Creates a new, incomplete Draft only after a separate preview and confirmation. No automatic translation or media copying.</p>';
	if ( $plan['errors'] ) {
		foreach ( $plan['errors'] as $error ) {
			echo '<p style="color:#b32d2e">' . esc_html( $error ) . '</p>';
		}
		return;
	}
	$url = add_query_arg(
		array(
			'page'   => 'vfhc-translation-preview',
			'source' => $post->ID,
		),
		admin_url( 'tools.php' )
	);
	echo '<p>Missing <strong>' . esc_html( strtoupper( $plan['target_lang'] ) ) . '</strong> translation.</p>';
	echo '<p><a class="button button-secondary" href="' . esc_url( $url ) . '">Review translation draft plan</a></p>';
}

add_action( 'admin_menu', 'vfhc_td_preview_menu' );
/**
 * Register the translation draft preview screen.
 */
function vfhc_td_preview_menu() {
	add_management_page( 'Translation Draft Preview', 'Translation Draft', 'edit_posts', 'vfhc-translation-preview', 'vfhc_td_preview_page' );
}
/**
 * Render the translation draft plan and recovery information.
 */
function vfhc_td_preview_page() {
	$id = isset( $_GET['source'] ) && is_string( $_GET['source'] ) && ctype_digit( wp_unslash( $_GET['source'] ) ) ? absint( wp_unslash( $_GET['source'] ) ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Recommended -- Validate the raw digit-only ID before integer conversion; this is a read-only capability-checked view. Read-only preview; edit_post capability checked before building the plan.
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'You cannot preview this post.', 'vietfoodhub-core' ) );
	}
	$plan = vfhc_td_plan( $id );
	echo '<div class="wrap"><h1>Review Translation Draft Plan</h1>';
	echo '<p><strong>Source:</strong> #' . esc_html( (string) $id ) . ' · ' . esc_html( $plan['type'] ) . ' · ' . esc_html( strtoupper( $plan['source_lang'] ) ) .
		' → ' . esc_html( strtoupper( $plan['target_lang'] ) ) . '</p>';
	vfhc_td_render_recovery( $id, $plan['target_lang'] );
	if ( $plan['existing_id'] && ! $plan['errors'] ) {
		$linked_id = $plan['existing_id'];
		$url       = get_edit_post_link( $linked_id, 'raw' );
		echo '<div class="notice notice-success inline"><p><strong>Translation already linked.</strong> ' . esc_html( strtoupper( $plan['target_lang'] ) ) . ': ' .
			esc_html( get_the_title( $linked_id ) ) . ' (#' . esc_html( (string) $linked_id ) . ' · ' . esc_html( get_post_status( $linked_id ) ) . ')</p></div>';
		if ( $url ) {
			echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '">Open existing translation</a></p>';
		}
		$return = get_edit_post_link( $id, 'raw' );
		if ( $return ) {
			echo '<p><a href="' . esc_url( $return ) . '">← Back to source editor</a></p>';
		}
		echo '</div>';
		return;
	}
	echo '<p><strong>Target status:</strong> Draft only. No prose, images, quotes or Recipe instructions will be copied.</p>';
	foreach ( $plan['errors'] as $error ) {
		echo '<div class="notice notice-error inline"><p>' . esc_html( $error ) . '</p></div>';
	}
	echo '<h2>Allowlisted fields copied once</h2><ul class="ul-disc">';
	foreach ( $plan['copy'] as $entry ) {
		echo '<li>' . esc_html( $entry ) . '</li>';
	}
	echo '</ul><h2>Editor translation tasks</h2><ul class="ul-disc">';
	foreach ( $plan['translate'] as $entry ) {
		echo '<li>' . esc_html( $entry ) . '</li>';
	}
	echo '</ul>';
	if ( $plan['reference'] ) {
		echo '<h2>Read-only source reference</h2>';
		if ( 'vfh_dish' === $plan['type'] ) {
			echo '<p>Ingredient stable keys (not written as incomplete repeater rows): ' . esc_html( implode( ', ', $plan['reference'] ) ) . '</p>';
		} else {
			echo '<p>Source Recipe has ' . esc_html( (string) $plan['reference']['ingredient_count'] ) . ' ingredient rows and ' .
				esc_html( (string) $plan['reference']['step_count'] ) . ' cooking steps. Translate them manually.</p>';
		}
	}
	if ( $plan['ready'] && ! $plan['existing_id'] && ! vfhc_td_lock_status( $id, $plan['target_lang'] ) ) {
		echo '<form action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" method="post">';
		echo '<input type="hidden" name="action" value="vfhc_create_translation_draft">';
		echo '<input type="hidden" name="source" value="' . esc_attr( (string) $id ) . '">';
		echo '<input type="hidden" name="expected_type" value="' . esc_attr( $plan['type'] ) . '">';
		echo '<input type="hidden" name="expected_source_lang" value="' . esc_attr( $plan['source_lang'] ) . '">';
		echo '<input type="hidden" name="expected_target_lang" value="' . esc_attr( $plan['target_lang'] ) . '">';
		wp_nonce_field( 'vfhc_create_translation_' . $id . '_' . $plan['target_lang'] );
		submit_button(
			'Create ' . ( 'en' === $plan['target_lang'] ? 'English' : 'Vietnamese' ) . ' Draft',
			'primary',
			'submit',
			false,
			array( 'onclick' => 'this.disabled=true;this.form.submit();' )
		);
		echo '</form><p class="description">This action creates one new WordPress Draft and links the Polylang pair; it does not publish or synchronize future edits.</p>';
	}
	$return = get_edit_post_link( $id, 'raw' );
	if ( $return ) {
		echo '<p><a href="' . esc_url( $return ) . '">← Back to source editor</a></p>';
	}
	echo '</div>';
}
