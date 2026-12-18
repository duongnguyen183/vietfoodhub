<?php
/**
 * Read-only Recipe and BreadcrumbList structured data for VietFoodHub.
 * No editor fields, persistence, routing, robots or sitemap changes.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accept only absolute HTTP(S) URLs with a host and no credentials.
 * LocalWP URLs remain valid for local verification.
 *
 * @param mixed $value Candidate URL.
 * @return string
 */
function vfhc_schema_url( $value ) {
	if ( ! is_string( $value ) || '' === $value ) {
		return '';
	}
	$url   = esc_url_raw( $value, array( 'http', 'https' ) );
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! in_array( $parts['scheme'] ?? '', array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	return $url;
}

/**
 * Validate an actual non-negative integral SCF number without absint coercion.
 * Missing or malformed values are not invented. Zero means not displayed.
 *
 * @param mixed $value Raw numeric SCF field value.
 * @return int|null
 */
function vfhc_schema_integer( $value ) {
	if ( ! is_numeric( $value ) ) {
		return null;
	}
	$number = (float) $value;
	if ( ! is_finite( $number ) || $number < 0 || $number > 1000000 || floor( $number ) !== $number ) {
		return null;
	}
	return (int) $number;
}

/**
 * Format the normalized ingredient exactly as the Recipe detail template does.
 *
 * @param array $record Normalized read-model record.
 * @return string
 */
function vfhc_schema_ingredient( $record ) {
	if ( empty( $record['structured'] ) ) {
		return trim( (string) ( $record['legacy'] ?? '' ) );
	}
	$amount = rtrim( rtrim( number_format( (float) $record['quantity'], 4, '.', '' ), '0' ), '.' );
	$amount = '' === $amount ? '0' : $amount;
	$note   = (string) ( $record['note'] ?? '' );
	return trim( $amount . ' ' . $record['unit'] . ' · ' . $record['name'] ) . ( '' !== $note ? ' (' . $note . ')' : '' );
}

/**
 * Use the existing display Media Resolver, never a placeholder or guessed URL.
 * Fail closed if the active Theme does not expose the resolver contract.
 * Read metadata only; do not render image markup or inspect pixel data.
 *
 * @param int $recipe_id Recipe ID.
 * @return string
 */
function vfhc_schema_recipe_image( $recipe_id ) {
	if ( ! function_exists( 'vfh_media_resolve' ) ) {
		return '';
	}
	$resolved = vfh_media_resolve( $recipe_id );
	$id       = absint( $resolved['id'] ?? 0 );
	if ( ! $id || ! wp_attachment_is_image( $id ) || ! in_array( get_post_mime_type( $id ), array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif', 'image/gif' ), true ) ) {
		return '';
	}
	$image = wp_get_attachment_image_src( $id, 'full' );
	if ( ! is_array( $image ) || empty( $image[1] ) || empty( $image[2] ) ) {
		return '';
	}
	$url = vfhc_schema_url( $image[0] );
	if ( preg_match( '/\.svgz?$/i', (string) wp_parse_url( $url, PHP_URL_PATH ) ) ) {
		return '';
	}
	return $url;
}

/**
 * Build a graph only for eligible public Recipes. Breadcrumbs describe the
 * existing collection-to-detail navigation, not an invented taxonomy path.
 *
 * @return array Empty graph for any unsupported or incomplete request.
 */
function vfhc_schema_recipe_graph() {
	if ( ! vfhc_seo_enabled() || ! is_singular( 'vfh_recipe' ) || is_search() || (int) get_query_var( 'page' ) > 1 || ! apply_filters( 'vfhc_recipe_schema_enabled', true ) ) {
		return array();
	}
	$post = get_queried_object();
	if ( ! $post instanceof WP_Post || 'vfh_recipe' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return array();
	}
	$id       = (int) $post->ID;
	$language = vfhc_read_api_language( $id );
	if ( ! in_array( $language, array( 'vi', 'en' ), true ) || vfhc_seo_language() !== $language ) {
		return array();
	}
	$dish_id = vfhc_read_api_post_id( vfhc_read_api_field( $id, 'vfh_related_dish' ) );
	$dish    = get_post( $dish_id );
	if ( ! $dish_id || ! $dish instanceof WP_Post || 'vfh_dish' !== $dish->post_type || 'publish' !== $dish->post_status || '' !== $dish->post_password || vfhc_read_api_language( $dish_id ) !== $language || true !== vfhc_validate_recipe_dish_relation( $id, $dish_id ) ) {
		return array();
	}
	// Use raw SCF values: the generic view model has display defaults for servings.
	$prep     = vfhc_schema_integer( vfhc_read_api_field( $id, 'vfh_prep' ) );
	$cook     = vfhc_schema_integer( vfhc_read_api_field( $id, 'vfh_cook' ) );
	$servings = vfhc_schema_integer( vfhc_read_api_field( $id, 'vfh_servings' ) );
	if ( ! $servings || ( ! $prep && ! $cook ) || '' === trim( $post->post_excerpt ) ) {
		return array();
	}
	$name        = vfhc_seo_description_text( get_the_title( $id ) );
	$description = vfhc_seo_description_text( get_the_excerpt( $post ) );
	$url         = vfhc_schema_url( wp_get_canonical_url( $post ) );
	$archive     = vfhc_schema_url( get_post_type_archive_link( 'vfh_recipe' ) );
	if ( '' === $name || '' === $description || '' === $url || '' === $archive || $url === $archive ) {
		return array();
	}
	$ingredients = array();
	foreach ( vfhc_read_api_recipe_ingredient_records( $id ) as $record ) {
		$text = vfhc_schema_ingredient( $record );
		if ( '' === $text ) {
			return array();
		}
		$ingredients[] = $text;
	}
	$steps = array();
	foreach ( vfhc_read_api_recipe_step_texts( $id ) as $text ) {
		if ( '' === trim( $text ) ) {
			return array();
		}
		$steps[] = array(
			'@type' => 'HowToStep',
			'text'  => $text,
		);
	}
	if ( ! $ingredients || ! $steps ) {
		return array();
	}
	$image = vfhc_schema_recipe_image( $id );
	if ( '' === $image ) {
		return array();
	}
	$recipe = array(
		'@type'              => 'Recipe',
		'@id'                => $url . '#recipe',
		'url'                => $url,
		'mainEntityOfPage'   => $url,
		'name'               => $name,
		'description'        => $description,
		'image'              => array( $image ),
		'inLanguage'         => $language,
		'recipeYield'        => (string) $servings,
		'recipeIngredient'   => $ingredients,
		'recipeInstructions' => $steps,
	);
	if ( $prep ) {
		$recipe['prepTime'] = 'PT' . $prep . 'M';
	}
	if ( $cook ) {
		$recipe['cookTime'] = 'PT' . $cook . 'M';
	}
	if ( $prep && $cook ) {
		$recipe['totalTime'] = 'PT' . ( $prep + $cook ) . 'M';
	}
	$breadcrumbs = array(
		'@type'           => 'BreadcrumbList',
		'@id'             => $url . '#breadcrumb',
		'itemListElement' => array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => 'vi' === $language ? 'Công thức' : 'Recipes',
				'item'     => $archive,
			),
			array(
				'@type'    => 'ListItem',
				'position' => 2,
				'name'     => $name,
				'item'     => $url,
			),
		),
	);
	return array(
		'@context' => 'https://schema.org',
		'@graph'   => array( $recipe, $breadcrumbs ),
	);
}

/**
 * Emit at most one owned graph. The existing SEO provider guard and a specific
 * opt-out support other integrations. No executable JS or asset is enqueued.
 */
function vfhc_schema_head() {
	static $emitted = false;
	if ( $emitted ) {
		return;
	}
	$graph = vfhc_schema_recipe_graph();
	if ( ! $graph ) {
		return;
	}
	$json = wp_json_encode( $graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( false === $json ) {
		return;
	}
	// JSON_HEX_TAG prevents a literal closing script tag in user-authored data.
	echo '<script type="application/ld+json" id="vfhc-recipe-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode with HTML-safe hex flags, not HTML text.
	$emitted = true;
}
add_action( 'wp_head', 'vfhc_schema_head', 10 );
