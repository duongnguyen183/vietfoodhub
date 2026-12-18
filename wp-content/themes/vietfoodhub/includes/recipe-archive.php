<?php
/**
 * VietFoodHub Recipe archive editorial utilities.
 * Read-only: no media uploads, post edits or meta writes.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Give editors' WordPress Featured Images priority. If none exists, use the
 * related published Dish artwork from WordPress Media Library.
 * If no image exists, the common fallback.svg is used. No metadata writes.
 *
 * @param int    $recipe_id Recipe post ID.
 * @param string $css_class CSS class for the archive image.
 * @param bool   $eager Whether the image should load eagerly.
 * @param string $sizes Responsive image sizes attribute.
 */
function vfh_recipe_archive_image( $recipe_id, $css_class = '', $eager = false, $sizes = '(max-width:700px) 88vw, 420px' ) {
	$recipe_id     = absint( $recipe_id );
	$resolved      = function_exists( 'vfh_media_resolve' ) ? vfh_media_resolve( $recipe_id ) : array( 'id' => 0 );
	$attachment_id = absint( $resolved['id'] ?? 0 );
	$attributes    = array(
		'class'    => $css_class,
		'loading'  => $eager ? 'eager' : 'lazy',
		'decoding' => 'async',
		'sizes'    => $sizes,
		'alt'      => get_the_title( $recipe_id ),
	);
	if ( $eager ) {
		$attributes['fetchpriority'] = 'high';
	}
	if ( $attachment_id ) {
		$type         = vfh_media_presentation_type( $attachment_id, (string) ( $resolved['origin'] ?? '' ) );
		$square_sizes = 'cutout' === $type && 'vfh-recipes-item__img' === $css_class ? vfh_media_recipe_card_sizes() : '';
		$photo_html   = vfh_media_responsive_image( $attachment_id, 'large', $attributes, $square_sizes );
		if ( $photo_html ) {
			return array(
				'html' => $photo_html,
				'type' => $type,
			);
		}
	}
	return array(
		'html' => vfh_image( $recipe_id, $css_class, $eager ),
		'type' => 'placeholder',
	);
}

/**
 * The Recipe main visual (MV) is owned by the Recipe's Featured Image.
 * Existing published Recipes without a Featured Image still use the older
 * Media Resolver fallback, avoiding broken hero images during gradual editing.
 * This never modifies attachment or post metadata.
 *
 * @param int    $recipe_id Recipe post ID.
 * @param string $css_class CSS class for the Recipe main image.
 * @param string $sizes Responsive image sizes attribute.
 * @return array{html:string,type:string}.
 */
function vfh_recipe_main_visual_image( $recipe_id, $css_class = '', $sizes = '(max-width:740px) 86vw, 520px' ) {
	$recipe_id = absint( $recipe_id );
	$featured  = $recipe_id && function_exists( 'vfh_media_valid_image_id' )
		? vfh_media_valid_image_id( get_post_thumbnail_id( $recipe_id ) ) : 0;
	if ( $featured ) {
		$markup = wp_get_attachment_image(
			$featured,
			'large',
			false,
			array(
				'class'         => $css_class,
				'loading'       => 'eager',
				'decoding'      => 'async',
				'fetchpriority' => 'high',
				'sizes'         => $sizes,
				'alt'           => get_the_title( $recipe_id ),
			)
		);
		if ( $markup ) {
			return array(
				'html' => $markup,
				'type' => vfh_media_presentation_type( $featured, 'featured' ),
			);
		}
	}
	return vfh_recipe_archive_image( $recipe_id, $css_class, true, $sizes );
}

/**
 * Pick real Media Library art from the *already filtered, ready* first-page
 * archive query. A decorative picture is not an editorial Featured Recipe:
 * it has no link, does not change the 12-card grid and writes no data.
 * Return 0 if no eligible image exists instead of manufacturing a visual.
 *
 * @param WP_Post[] $posts The main query's existing posts; no new SQL query.
 * @param string    $language Current archive language.
 * @return int Recipe ID that has a valid resolved attachment, or 0.
 */
function vfh_recipe_archive_hero_art_id( $posts, $language ) {
	foreach ( (array) $posts as $post ) {
		if ( ! $post instanceof WP_Post || 'vfh_recipe' !== get_post_type( $post->ID ) || 'publish' !== get_post_status( $post->ID ) ) {
			continue;
		}
		if ( function_exists( 'pll_get_post_language' ) && pll_get_post_language( $post->ID, 'slug' ) !== $language ) {
			continue;
		}
		$resolved = function_exists( 'vfh_media_resolve' ) ? vfh_media_resolve( $post->ID ) : array();
		if ( ! empty( $resolved['id'] ) ) {
			return (int) $post->ID;
		}
	}
	return 0;
}

/**
 * R12.1 permanent Recipes Signature Hero artwork, independent of main query.
 * These are explicit canonical Dish identifiers, not search results or mutable
 * archive order. No attachment IDs or theme options are written to WordPress.
 *
 * Primary lookup: published VI post_name, with narrow editorial aliases.
 * Localized published counterparts are resolved through Polylang, while art
 * can be shared between translations through the existing Media Resolver.
 *
 * @param string $language Content language slug.
 * @return array<int,array{key:string,html:string}> Only available cutouts.
 */
function vfh_recipe_signature_dishes( $language ) {
	static $cache = array();
	$language     = 'en' === $language ? 'en' : 'vi';
	if ( isset( $cache[ $language ] ) ) {
		return $cache[ $language ];
	}
	$selections = array(
		'pho' => array( 'pho-bo', 'pho-bo-ha-noi' ),
		'hue' => array( 'bun-bo-hue' ),
		'com' => array( 'com-tam', 'com-tam-sai-gon', 'com-tam-suon-nuong' ),
	);
	$items      = array();
	foreach ( $selections as $key => $slugs ) {
		$canonical_id = 0;
		// A native VI slug is stable across Polylang language-switching and
		// is safer than localized post titles or attachment numeric IDs.
		foreach ( $slugs as $slug ) {
			$matches = get_posts(
				array(
					'post_type'        => 'vfh_dish',
					'post_status'      => 'publish',
					'name'             => $slug,
					'lang'             => 'vi',
					'suppress_filters' => false,
					'posts_per_page'   => 1,
					'fields'           => 'ids',
					'no_found_rows'    => true,
				)
			);
			if ( $matches ) {
				$canonical_id = absint( $matches[0] );
				break;
			}
		}
		// LocalWP imports may suffix translated slugs. A bounded exact
		// title-key fallback accepts ONLY the reviewed canonical aliases.
		if ( ! $canonical_id ) {
			static $vi_dish_ids = null;
			if ( null === $vi_dish_ids ) {
				$vi_dish_ids = get_posts(
					array(
						'post_type'        => 'vfh_dish',
						'post_status'      => 'publish',
						'lang'             => 'vi',
						'suppress_filters' => false,
						'posts_per_page'   => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded canonical Vietnamese Dish fallback; IDs only and reused within the request.
						'fields'           => 'ids',
						'no_found_rows'    => true,
						'orderby'          => 'ID',
						'order'            => 'ASC',
					)
				);
			}
			foreach ( (array) $vi_dish_ids as $id ) {
				if ( in_array( sanitize_title( get_the_title( $id ) ), $slugs, true ) ) {
					$canonical_id = absint( $id );
					break;
				}
			}
		}
		if ( ! $canonical_id || 'publish' !== get_post_status( $canonical_id ) ) {
			continue;
		}
		$localized_id = $canonical_id;
		if ( 'en' === $language && function_exists( 'pll_get_post' ) ) {
			$translated = absint( pll_get_post( $canonical_id, 'en' ) );
			if ( $translated && 'vfh_dish' === get_post_type( $translated ) && 'publish' === get_post_status( $translated ) ) {
				$localized_id = $translated;
			}
		}
		// The Atlas SCF Artwork is curated as a food cutout, not a Recipe
		// photography slot. Reject unknown/opaque photos rather than allowing
		// a rectangular photo to break the three-cutout composition.
		$art_id = function_exists( 'vfh_media_dish_artwork_id' )
			? absint( vfh_media_dish_artwork_id( $localized_id ) ) : 0;
		if ( ! $art_id ) {
			continue;
		}
		$type = function_exists( 'vfh_media_presentation_type' )
			? vfh_media_presentation_type( $art_id, 'atlas_artwork' ) : 'photo';
		if ( 'cutout' !== $type ) {
			continue;
		}
		$items[] = array(
			'key' => $key,
			'id'  => $art_id,
		);
	}
	$artwork = $items;
	$items   = array();
	foreach ( $artwork as $art ) {
		$key   = $art['key'];
		$attrs = array(
			'class'    => 'vfh-recipes-signature__img',
			'alt'      => '', // Decorative composition: main H1 already identifies the section.
			'loading'  => 'eager',
			'decoding' => 'async',
			'sizes'    => 'pho' === $key
				? '(max-width:699px) 48vw, (max-width:1024px) 30vw, 350px'
				: '(max-width:699px) 37vw, (max-width:1024px) 23vw, 245px',
		);
		if ( 'pho' === $key ) {
			$attrs['fetchpriority'] = 'high';
		}
		// Incomplete compositions can enlarge a remaining slot. Use the full
		// stage height as a safe bound; for the complete hero use slot heights.
		$square_sizes = '(max-width:350px) 158px, (max-width:699px) min(46vw, 202px), (max-width:850px) 244px, (max-width:1159px) 284px, 314px';
		if ( 3 === count( $artwork ) ) {
			$square_sizes = 'pho' === $key
				? '(max-width:350px) 158px, (max-width:699px) min(46vw, 202px), (max-width:850px) 244px, (max-width:1159px) 284px, 314px'
				: '(max-width:350px) 103px, (max-width:699px) min(30vw, 132px), (max-width:850px) 159px, (max-width:1159px) 185px, 205px';
		}
		$html = vfh_media_responsive_image( $art['id'], 'large', $attrs, $square_sizes );
		if ( $html ) {
			$items[] = array(
				'key'  => $key,
				'html' => $html,
			); }
	}
	$cache[ $language ] = $items;
	return $items;
}

/**
 * Region label refers to the related published Dish, not unverified Recipe tags.
 *
 * @param int $recipe_id Recipe post ID.
 */
function vfh_recipe_archive_region( $recipe_id ) {
	$dish_id = function_exists( 'vfh_dish_id' ) ? vfh_dish_id( $recipe_id ) : 0;
	if ( ! $dish_id || ! function_exists( 'vfhc_atlas_v2_region' ) ) {
		return '';
	}
	$region = vfhc_atlas_v2_region( $dish_id );
	return in_array( $region, array( 'north', 'central', 'south' ), true ) ? $region : '';
}

/** Apply language-safe search and region filters to the MAIN Recipe archive. */
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'vfh_recipe' ) ) {
			return;
		}
		// Exactly 12 catalogue Recipes per page; the independent hero does not consume a slot.
		$query->set( 'posts_per_page', 12 );
		$search   = isset( $_GET['vfh_recipe_q'] ) && is_string( $_GET['vfh_recipe_q'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only Recipe search.
		? vfh_collection_search_text( sanitize_text_field( wp_unslash( $_GET['vfh_recipe_q'] ) ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only filter.
		$language = $query->get( 'lang' );
		if ( ! in_array( $language, array( 'vi', 'en' ), true ) ) {
			$language = vfh_lang();
		}
		if ( '' !== $search ) {
			$query->set( 'post__in', vfh_collection_search_ids( 'vfh_recipe', $search, $language ) );
		}
		$sort = isset( $_GET['vfh_recipe_sort'] ) && is_string( $_GET['vfh_recipe_sort'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only sort.
			? sanitize_key( wp_unslash( $_GET['vfh_recipe_sort'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only sort.
		$sort = in_array( $sort, array( 'quickest', 'newest' ), true ) ? $sort : ( $search ? 'relevance' : 'newest' );
		$query->set( 'vfh_recipe_sort', $sort );
		if ( 'relevance' === $sort && $search ) {
			$query->set( 'orderby', 'post__in' );
		} else {
			$query->set( 'orderby', 'date' );
			$query->set( 'order', 'DESC' );
		}
		$query->set( 'vfh_recipe_archive_ready', true );
		$region = isset( $_GET['vfh_recipe_region'] ) && is_string( $_GET['vfh_recipe_region'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only region filter.
		? sanitize_key( wp_unslash( $_GET['vfh_recipe_region'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only filter.
		if ( ! in_array( $region, array( 'north', 'central', 'south' ), true ) ) {
			return;
		}
		$query->set( 'vfh_recipe_region', $region );
	}
);


/** Apply exactly the same readiness SQL as the Featured selector and Admin. */
add_filter(
	'posts_where',
	function ( $where, $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->get( 'vfh_recipe_archive_ready' ) ) {
			return $where;
		}
		$language = $query->get( 'lang' );
		if ( ! in_array( $language, array( 'vi', 'en' ), true ) ) {
			$language = vfh_lang();
		}
		return $where . ' AND ' . vfh_collection_recipe_readiness_sql( $GLOBALS['wpdb']->posts, $language );
	},
	20,
	2
);

/** Related Dish must belong to exactly one canonical Region before filtering. */
add_filter(
	'posts_where',
	function ( $where, $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'vfh_recipe' ) ) {
			return $where;
		}
		$region = $query->get( 'vfh_recipe_region' );
		if ( ! in_array( $region, array( 'north', 'central', 'south' ), true ) ) {
			return $where;
		}
		global $wpdb;
		// The region is an allowed fixed key; the shared fragment prepares all integer term IDs.
		// $wpdb supplies the table names and the meta key is %s-prepared.
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared -- Reviewed internal region SQL predicate and prepared meta key.
		$where .= $wpdb->prepare(
			' AND EXISTS (SELECT 1 FROM ' . $wpdb->postmeta . ' AS vfh_region_link'
			. ' INNER JOIN ' . $wpdb->posts . ' AS vfh_dish ON vfh_dish.ID = CAST(vfh_region_link.meta_value AS UNSIGNED)'
			. ' WHERE vfh_region_link.post_id = ' . $wpdb->posts . '.ID'
			. ' AND vfh_region_link.meta_key = %s AND ' . vfh_collection_dish_region_clause( 'vfh_dish', $region ) . ')',
			'vfh_related_dish'
		);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared
		return $where;
	},
	21,
	2
);

/** Sort complete Recipes by total preparation + cooking minutes. */
add_filter(
	'posts_orderby',
	function ( $orderby, $query ) {
		if ( is_admin() || ! $query->is_main_query() || 'quickest' !== $query->get( 'vfh_recipe_sort' ) ) {
			return $orderby;
		}
		global $wpdb;
		return "( COALESCE( ( SELECT CAST(meta_value AS UNSIGNED) FROM {$wpdb->postmeta} AS vp
                WHERE vp.post_id = {$wpdb->posts}.ID AND vp.meta_key = 'vfh_prep' LIMIT 1 ), 0 )
            + COALESCE( ( SELECT CAST(meta_value AS UNSIGNED) FROM {$wpdb->postmeta} AS vc
                WHERE vc.post_id = {$wpdb->posts}.ID AND vc.meta_key = 'vfh_cook' LIMIT 1 ), 0 ) ) ASC,
            {$wpdb->posts}.post_title ASC, {$wpdb->posts}.ID ASC";
	},
	10,
	2
);
