<?php
/**
 * Language-safe Recipe-to-Dish selection and draft creation.
 * SCF keeps ownership of field storage. This module never updates Published data.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Use the post's assigned Polylang language (never guess from title or UI locale).
 *
 * @param int $post_id Post ID.
 */
function vfhc_recipe_link_language( $post_id ) {
	$id = vfhc_post_id_from_context( $post_id );
	if ( ! $id || ! function_exists( 'pll_get_post_language' ) ) {
		return '';
	}
	$lang = pll_get_post_language( $id, 'slug' );
	return in_array( $lang, array( 'vi', 'en' ), true ) ? $lang : '';
}

/**
 * ACF/SCF Post Object supplies an AJAX Select2 search by default.
 * Never return a mixed-language list, even on an unsaved/language-less Recipe.
 *
 * @param array $args SCF post-object query arguments.
 * @param mixed $field SCF field definition.
 * @param int   $post_id Post ID.
 */
function vfhc_recipe_link_search_query( $args, $field, $post_id ) {
	$lang                   = vfhc_recipe_link_language( $post_id );
	$args['post_type']      = array( 'vfh_dish' );
	$args['post_status']    = array( 'publish' );
	$args['posts_per_page'] = min( 20, max( 1, absint( $args['posts_per_page'] ?? 20 ) ) );
	if ( $lang ) {
		$args['lang']             = $lang;
		$args['suppress_filters'] = false; // Required for Polylang's WP_Query language filter.
	} else {
		$args['post__in'] = array( 0 ); // Fail closed rather than offering the wrong language.
	}
	return $args;
}
add_filter( 'acf/fields/post_object/query/key=field_vfh_related_dish', 'vfhc_recipe_link_search_query', 10, 3 );

/**
 * Publication requires a *persisted* relation. Gutenberg may save SCF metaboxes
 * in a different request from the REST post status update. Saving Draft first
 * prevents publishing a post whose relation is still only in an unsaved form.
 *
 * @param int $recipe_id Recipe post ID.
 * @return true|WP_Error.
 */
function vfhc_recipe_link_publish_validation( $recipe_id ) {
	$recipe_id = absint( $recipe_id );
	if ( ! $recipe_id || 'vfh_recipe' !== get_post_type( $recipe_id ) ) {
		return new WP_Error( 'vfhc_recipe_link_save_draft', 'Save this Recipe as a Draft before publishing, then select its Related Dish and save again.' );
	}
	$recipe_lang = vfhc_recipe_link_language( $recipe_id );
	if ( ! $recipe_lang ) {
		return new WP_Error( 'vfhc_recipe_link_no_language', 'Assign the Recipe language (VI or EN) in Polylang and save the Draft before publishing.' );
	}
	$dish_id = absint( get_post_meta( $recipe_id, 'vfh_related_dish', true ) );
	if ( ! $dish_id ) {
		return new WP_Error( 'vfhc_recipe_link_missing', 'Select a Related Dish in the same language and Save Draft before publishing.' );
	}
	if ( 'publish' !== get_post_status( $dish_id ) ) {
		return new WP_Error( 'vfhc_recipe_link_dish_unpublished', 'The Related Dish must be published before this Recipe can be published.' );
	}
	return vfhc_validate_recipe_dish_relation( $recipe_id, $dish_id );
}

/**
 * Existing published posts are never downgraded by unrelated editing.
 *
 * @param string $status Requested post status.
 * @param int    $recipe_id Recipe post ID.
 */
function vfhc_recipe_link_needs_publish_guard( $status, $recipe_id = 0 ) {
	$recipe_id       = absint( $recipe_id );
	$previous_status = $recipe_id ? get_post_status( $recipe_id ) : false;
	return in_array( $status, array( 'publish', 'future', 'private' ), true ) &&
		! in_array( $previous_status, array( 'publish', 'future', 'private' ), true );
}

/**
 * Gutenberg/REST: return a real WP_Error rather than silently changing status.
 *
 * @param mixed $prepared Prepared REST post data.
 * @param mixed $request REST request.
 */
function vfhc_recipe_link_rest_pre_insert( $prepared, $request ) {
	if ( is_wp_error( $prepared ) ) {
		return $prepared;
	}
	$id     = absint( $request['id'] ?? 0 );
	$status = isset( $prepared->post_status ) ? $prepared->post_status : ( $request['status'] ?? '' );
	if ( ! vfhc_recipe_link_needs_publish_guard( $status, $id ) ) {
		return $prepared;
	}
	$result = vfhc_recipe_link_publish_validation( $id );
	if ( is_wp_error( $result ) ) {
		return new WP_Error( $result->get_error_code(), $result->get_error_message(), array( 'status' => 400 ) );
	}
	return $prepared;
}
add_filter( 'rest_pre_insert_vfh_recipe', 'vfhc_recipe_link_rest_pre_insert', 10, 2 );

/**
 * Non-REST publish attempts (Classic Editor, WP-CLI, third-party plugins) are
 * prevented as well; WP's insert-data filter must return an array, not WP_Error.
 *
 * @param array $data Post data about to be inserted.
 * @param mixed $postarr Original post data.
 */
function vfhc_recipe_link_insert_guard( $data, $postarr ) {
	if ( 'vfh_recipe' !== ( $data['post_type'] ?? '' ) ) {
		return $data;
	}
	$id = absint( $postarr['ID'] ?? 0 );
	if ( ! vfhc_recipe_link_needs_publish_guard( $data['post_status'] ?? '', $id ) ) {
		return $data;
	}
	$result = vfhc_recipe_link_publish_validation( $id );
	if ( ! is_wp_error( $result ) ) {
		return $data;
	}
	$data['post_status'] = 'draft';
	if ( is_admin() && get_current_user_id() ) {
		set_transient( 'vfhc_recipe_link_notice_' . get_current_user_id(), $result->get_error_message(), 60 );
	}
	return $data;
}
add_filter( 'wp_insert_post_data', 'vfhc_recipe_link_insert_guard', 20, 2 );

add_action(
	'admin_notices',
	function () {
		if ( ! get_current_user_id() ) {
			return;
		}
		$key    = 'vfhc_recipe_link_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! $notice ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error is-dismissible"><p><strong>Recipe not published:</strong> ' . esc_html( $notice ) . '</p></div>';
	}
);

/**
 * Find an existing same-language Recipe; avoid creating a second link by accident.
 *
 * @param int $dish_id Dish post ID.
 */
function vfhc_recipe_link_find_existing( $dish_id ) {
	$dish_id = absint( $dish_id );
	$lang    = vfhc_recipe_link_language( $dish_id );
	if ( ! $lang ) {
		return 0;
	}
	$ids = get_posts(
		array(
			'post_type'        => 'vfh_recipe',
			'post_status'      => array( 'publish', 'draft', 'pending', 'future', 'private' ),
			'posts_per_page'   => 1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'meta_key'         => 'vfh_related_dish', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Existing linked Recipe lookup needs the persisted Dish relationship; limit one ID.
			'meta_value'       => (string) $dish_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Exact relationship value in the existing bounded lookup.
			'lang'             => $lang,
			'suppress_filters' => false,
		)
	);
	return absint( $ids[0] ?? 0 );
}

/**
 * Minimal action in the Dish editor; does not create anything on page load.
 *
 * @param mixed $post Post being edited.
 */
function vfhc_recipe_link_dish_metabox( $post ) {
	if ( ! current_user_can( 'edit_post', $post->ID ) ) {
		return;
	}
	$lang = vfhc_recipe_link_language( $post->ID );
	if ( ! $lang || ! function_exists( 'pll_set_post_language' ) || ! vfhc_scf_ready() ) {
		echo '<p>Assign and save the Dish language (VI/EN), and enable SCF/Polylang first.</p>';
		return;
	}
	$existing = vfhc_recipe_link_find_existing( $post->ID );
	if ( $existing ) {
		echo '<p>Recipe already linked to this Dish.</p>';
		if ( current_user_can( 'edit_post', $existing ) ) {
			echo '<p><a class="button" href="' . esc_url( get_edit_post_link( $existing ) ) . '">Edit linked Recipe</a></p>';
		}
		return;
	}
	if ( 'publish' !== get_post_status( $post->ID ) ) {
		echo '<p>Publish the Dish before creating its Recipe Draft.</p>';
		return;
	}
	$type = get_post_type_object( 'vfh_recipe' );
	if ( ! $type || ! current_user_can( $type->cap->create_posts ) ) {
		return;
	}
	echo '<p>Create a Recipe Draft in <strong>' . esc_html( strtoupper( $lang ) ) . '</strong>. The Related Dish is selected automatically.</p>';
	// Do not nest <form> inside WordPress's editor form. JS submits an independent POST.
	$nonce = wp_create_nonce( 'vfhc_create_recipe_from_dish_' . $post->ID );
	echo '<p><button type="button" class="button button-primary" data-vfhc-create-recipe="1" data-dish-id="' . esc_attr( $post->ID ) .
		'" data-nonce="' . esc_attr( $nonce ) . '" data-endpoint="' . esc_url( admin_url( 'admin-post.php' ) ) . '">Create linked Recipe Draft</button></p>';
}
add_action(
	'add_meta_boxes_vfh_dish',
	function () {
		add_meta_box( 'vfhc-recipe-link', 'Recipe connection', 'vfhc_recipe_link_dish_metabox', 'vfh_dish', 'side', 'default' );
	}
);

/** Explicit POST, capability + nonce + language checks; never publish by itself. */
function vfhc_recipe_link_create_from_dish() {
	if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		wp_die( 'POST required.', '', array( 'response' => 405 ) );
	}
	$dish_id = isset( $_POST['dish_id'] ) && is_string( $_POST['dish_id'] ) && ctype_digit( wp_unslash( $_POST['dish_id'] ) ) ? absint( wp_unslash( $_POST['dish_id'] ) ) : 0; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing -- Validate the raw digit-only ID; the ID is needed to verify the action-specific nonce before any write.
	if ( ! $dish_id || 'vfh_dish' !== get_post_type( $dish_id ) || ! current_user_can( 'edit_post', $dish_id ) ) {
		wp_die( 'Invalid or inaccessible Dish.' );
	}
	check_admin_referer( 'vfhc_create_recipe_from_dish_' . $dish_id );
	$recipe_type = get_post_type_object( 'vfh_recipe' );
	if ( ! $recipe_type || ! current_user_can( $recipe_type->cap->create_posts ) || ! vfhc_scf_ready() || ! function_exists( 'pll_set_post_language' ) ) {
		wp_die( 'Recipe creation requires permissions, SCF and Polylang.' );
	}
	$lang = vfhc_recipe_link_language( $dish_id );
	if ( ! $lang || 'publish' !== get_post_status( $dish_id ) ) {
		wp_die( 'The Dish must be published and assigned to VI or EN.' );
	}
	$existing = vfhc_recipe_link_find_existing( $dish_id );
	if ( $existing ) {
		if ( ! current_user_can( 'edit_post', $existing ) ) {
			wp_die( 'A linked Recipe already exists but cannot be edited by this account.' );
		}
		wp_safe_redirect( get_edit_post_link( $existing, '' ) );
		exit;
	}
	$recipe_id = wp_insert_post(
		array(
			'post_type'   => 'vfh_recipe',
			'post_status' => 'draft',
			'post_author' => get_current_user_id(),
			'post_title'  => 'Recipe Draft — ' . get_the_title( $dish_id ),
		),
		true
	);
	if ( is_wp_error( $recipe_id ) || ! $recipe_id ) {
		wp_die( 'Could not create Recipe Draft. No Dish data was changed.' );
	}
	pll_set_post_language( $recipe_id, $lang );
	update_field( 'field_vfh_related_dish', $dish_id, $recipe_id );
	$linked = absint( get_post_meta( $recipe_id, 'vfh_related_dish', true ) );
	if ( $linked !== $dish_id || vfhc_recipe_link_language( $recipe_id ) !== $lang ) {
		wp_die( 'Draft #' . absint( $recipe_id ) . ' was created but its language/Related Dish could not be verified. Inspect the Draft before retrying; nothing was published.' );
	}
	wp_safe_redirect( get_edit_post_link( $recipe_id, '' ) );
	exit;
}
add_action( 'admin_post_vfhc_create_recipe_from_dish', 'vfhc_recipe_link_create_from_dish' );
