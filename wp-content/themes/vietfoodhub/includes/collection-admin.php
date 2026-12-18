<?php
/**
 * Featured Recipe settings and authorized form submission.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Appearance > Collection Feature: separate manually curated VI and EN hero picks. */
add_action(
	'admin_menu',
	function () {
		add_theme_page( 'Collection Feature', 'Collection Feature', 'edit_theme_options', 'vfh-collection-featured', 'vfh_collection_featured_admin_page' );
	}
);
/**
 * Render the Featured Recipe settings screen.
 */
function vfh_collection_featured_admin_page() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$stored = get_option( 'vfh_collection_featured_recipes', array() );
	echo '<div class="wrap"><h1>VietFoodHub — Featured Recipes</h1>';
	echo '<p>Choose a complete, published Recipe independently for Vietnamese and English. The choice adds a separate editorial feature within the Recipes Catalog on the first unfiltered page. The fixed Signature Hero and 12-card listing do not change.</p>';
	if ( isset( $_GET['saved'] ) && '1' === $_GET['saved'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success notice.
		echo '<div class="notice notice-success is-dismissible"><p>Featured selections saved.</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<input type="hidden" name="action" value="vfh_save_collection_featured">';
	wp_nonce_field( 'vfh_save_collection_featured', 'vfh_featured_nonce' );
	echo '<table class="form-table" role="presentation">';
	foreach ( array(
		'vi' => 'Vietnamese',
		'en' => 'English',
	) as $language => $name ) {
		echo '<tr><th scope="row"><label for="vfh-featured-' . esc_attr( $language ) . '">' . esc_html( $name ) . ' Featured Recipe</label></th><td>';
		echo '<select name="featured[' . esc_attr( $language ) . ']" id="vfh-featured-' . esc_attr( $language ) . '" style="min-width:320px;max-width:100%">';
		echo '<option value="0">No featured Recipe (neutral archive hero)</option>';
		$ids = vfh_collection_ready_recipe_ids( $language, 500 );
		foreach ( $ids as $id ) {
			if ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $id, 'slug' ) !== $language ) {
				continue;
			}
			// The bounded SQL query already applied canonical readiness.
			echo '<option value="' . esc_attr( $id ) . '" ' . selected( absint( $stored[ $language ] ?? 0 ), $id, false ) . '>' . esc_html( get_the_title( $id ) ) . ' (#' . esc_html( $id ) . ')</option>';
		}
		echo '</select><p class="description">Showing up to 500 eligible Recipes. Only published Recipes with excerpt, duration, servings and a valid same-language Dish link appear.</p></td></tr>';
	}
	echo '</table>';
	submit_button( 'Save Featured Recipes' );
	echo '<hr><h2>Published Recipes requiring editorial attention</h2>';
	global $wpdb;
	$all_ready_clause = vfh_collection_recipe_readiness_sql( 'vfh_ready_recipe', '' );
	// The only variable SQL fragment is the fixed internal readiness predicate.
	// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Shared reviewed SQL fragment and prepared integer LIMIT.
	$incomplete = array_map(
		'absint',
		(array) $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Capability-protected bounded editorial report must show current readiness; prepared SQL with shared predicate.
			$wpdb->prepare(
				'SELECT vfh_ready_recipe.ID FROM ' . $wpdb->posts . ' AS vfh_ready_recipe'
				. " WHERE vfh_ready_recipe.post_type = 'vfh_recipe' AND vfh_ready_recipe.post_status = 'publish'"
				. ' AND NOT ' . $all_ready_clause . ' ORDER BY vfh_ready_recipe.post_title ASC LIMIT %d',
				100
			)
		)
	);
	// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
	if ( ! $incomplete ) {
		echo '<p>All published Recipes have the required archive fields.</p>';
	} else {
		echo '<p>Up to 100 incomplete Published Recipes are shown. They are excluded from collection cards and counts until completed. They remain Published and may still be accessible directly or in sitemaps. Review them in WordPress; this setting does not change their status.</p><ul class="ul-disc">';
		foreach ( $incomplete as $id ) {
			echo '<li><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . ' (#' . esc_html( $id ) . ')</a></li>';
		}
		echo '</ul>';
	}
		echo '</form></div>';
}
add_action(
	'admin_post_vfh_save_collection_featured',
	function () {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'vietfoodhub' ) );
		}
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( esc_html__( 'POST required.', 'vietfoodhub' ), '', array( 'response' => 405 ) );
		}
		check_admin_referer( 'vfh_save_collection_featured', 'vfh_featured_nonce' );
		if ( ! isset( $_POST['featured'] ) || ! is_array( $_POST['featured'] ) ) {
			wp_die( esc_html__( 'Invalid featured selection. Nothing was saved.', 'vietfoodhub' ), '', array( 'response' => 400 ) );
		}
		$submitted = wp_unslash( $_POST['featured'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each required ID is validated as a digit-only string before any write.
		$clean     = array();
		foreach ( array( 'vi', 'en' ) as $language ) {
			if ( ! isset( $submitted[ $language ] ) || ! is_string( $submitted[ $language ] ) || ! ctype_digit( $submitted[ $language ] ) ) {
				wp_die( esc_html__( 'Invalid featured selection. Nothing was saved.', 'vietfoodhub' ), '', array( 'response' => 400 ) );
			}
			$id = absint( $submitted[ $language ] );
			if ( $id && ( ! vfh_collection_recipe_ready( $id ) || ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $id, 'slug' ) !== $language ) ) ) {
				wp_die( esc_html__( 'The selected Recipe is no longer eligible. Nothing was saved.', 'vietfoodhub' ), '', array( 'response' => 400 ) );
			}
			$clean[ $language ] = $id;
		}
		update_option( 'vfh_collection_featured_recipes', $clean, false );
		wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'themes.php?page=vfh-collection-featured' ) ) );
		exit;
	}
);
