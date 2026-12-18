<?php
/**
 * Plugin Name: VietFoodHub Core
 * Description: VietFoodHub content domain, SCF editors, Polylang, Atlas, Geo and read-only APIs.
 * Version: 0.1.11.35
 * Requires at least: 6.5
 * Requires PHP: 8.0
 * Requires Plugins: secure-custom-fields
 * Text Domain: vietfoodhub-core
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'vfhc_register_content' );
/**
 * Register the Dish and Recipe post types and Dish taxonomies.
 */
function vfhc_register_content() {
	register_post_type(
		'vfh_dish',
		array(
			'labels'       => array(
				'name'          => __( 'Dishes', 'vietfoodhub-core' ),
				'singular_name' => __( 'Dish', 'vietfoodhub-core' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'dishes' ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'menu_icon'    => 'dashicons-carrot',
		)
	);
	register_post_type(
		'vfh_recipe',
		array(
			'labels'       => array(
				'name'          => __( 'Recipes', 'vietfoodhub-core' ),
				'singular_name' => __( 'Recipe', 'vietfoodhub-core' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => true,
			'rewrite'      => array( 'slug' => 'recipes' ),
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'menu_icon'    => 'dashicons-food',
		)
	);
	register_taxonomy(
		'vfh_dish_category',
		array( 'vfh_dish' ),
		array(
			'labels'       => array( 'name' => __( 'Dish categories', 'vietfoodhub-core' ) ),
			'hierarchical' => true,
			'public'       => true,
			'show_in_rest' => true,
			'rewrite'      => array( 'slug' => 'food-categories' ),
		)
	);
	register_taxonomy(
		'vfh_region',
		array( 'vfh_dish' ),
		array(
			'labels'       => array( 'name' => __( 'Vietnamese regions', 'vietfoodhub-core' ) ),
			'hierarchical' => true,
			'public'       => true,
			'show_in_rest' => true,
			'rewrite'      => array( 'slug' => 'regions' ),
		)
	);
}
register_activation_hook(
	__FILE__,
	function () {
		vfhc_register_content();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/**
 * SCF owns the editing and validation UI. No parallel native-meta metabox.
 * Field definitions and current validation handlers live in includes/.
 */
require_once __DIR__ . '/includes/multilingual.php';
require_once __DIR__ . '/includes/editorial-validation.php';
require_once __DIR__ . '/includes/scf-fields.php';
// Recipe-to-Dish selection and linked draft creation.
require_once __DIR__ . '/includes/recipe-link-workflow.php';
// Additional SCF fields and validation.
require_once __DIR__ . '/includes/v2-schema.php';
require_once __DIR__ . '/includes/v2-validation.php';
// Show non-blocking editorial readiness checks in post editors.
require_once __DIR__ . '/includes/editorial-readiness.php';
require_once __DIR__ . '/includes/editorial-readiness-admin.php';
// Preview and create VI/EN translation drafts on request.
require_once __DIR__ . '/includes/translation-drafts.php';
// Read-only media overview; images are edited through SCF.
require_once __DIR__ . '/includes/editorial-media.php';
require_once __DIR__ . '/includes/editorial-media-admin.php';
// Editing-only Recipe UI: field and storage definitions remain owned by SCF.
require_once __DIR__ . '/includes/recipe-editor-ux.php';
require_once __DIR__ . '/includes/dish-editor-ux.php';
// Representative Dish location shared by both translations.
require_once __DIR__ . '/includes/dish-geographic-origin.php';
// Choose and order the approved food Atlas dishes without changing post content.
require_once __DIR__ . '/includes/home-atlas-selection.php';
// Read-only data access for frontend templates.
require_once __DIR__ . '/includes/public-read-api.php';
// Normalize Recipe data and resolve Dish–Recipe relations.
require_once __DIR__ . '/includes/recipe-read-model.php';
// Public archive query rules.
require_once __DIR__ . '/includes/query-routing.php';

// Frontend SEO metadata and query rules.
require_once __DIR__ . '/includes/seo-foundation.php';

// Recipe structured data and breadcrumbs.
require_once __DIR__ . '/includes/seo-structured-data.php';
