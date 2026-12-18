<?php
/**
 * Collection search normalization, ranking, indexing and cache invalidation.
 *
 * @package VietFoodHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accents/case/punctuation are ignored for Vietnamese and English searches.
 *
 * @param mixed $value Title or search text to normalize.
 */
function vfh_collection_normalize( $value ) {
	$value = remove_accents( (string) $value );
	$value = str_replace( array( 'Đ', 'đ' ), array( 'D', 'd' ), $value );
	$value = strtolower( $value );
	return trim( (string) preg_replace( '/[^\p{L}\p{N}]+/u', ' ', $value ) );
}

/**
 * Normalize a title or query to searchable words, preserving duplicates.
 * Unicode combining marks are removed before WordPress accent folding.
 *
 * @param mixed $value Raw text.
 * @return string[] Words in their original order (duplicates preserved).
 */
function vfh_collection_search_words( $value ) {
	$value      = preg_replace( '/\p{M}+/u', '', (string) $value );
	$normalized = vfh_collection_normalize( null === $value ? '' : $value );
	return '' === $normalized ? array() : explode( ' ', $normalized );
}

/**
 * Kept for backwards compatibility with R15.2 template helpers/tests.
 *
 * @param mixed $value Raw title or search string.
 * @return string[] Unique normalized words.
 */
function vfh_collection_dish_words( $value ) {
	return array_values( array_unique( vfh_collection_search_words( $value ) ) );
}

/**
 * Fold only explicitly reviewed English food plurals; no blanket s-removal.
 * The key and value are individual *whole* words, never substrings.
 *
 * @param string $word Normalized word.
 * @return string Canonical word.
 */
function vfh_collection_search_canonical_word( $word ) {
	static $plurals = array(
		'cakes'     => 'cake',
		'pancakes'  => 'pancake',
		'noodles'   => 'noodle',
		'dumplings' => 'dumpling',
		'rolls'     => 'roll',
		'crepes'    => 'crepe',
		'soups'     => 'soup',
	);
	return isset( $plurals[ $word ] ) ? $plurals[ $word ] : $word;
}

/**
 * Canonical tokens for word-aware AND matching and phrase ranking.
 *
 * @param mixed $value Raw title or search query.
 * @return string[] Canonical words in original order.
 */
function vfh_collection_search_tokens( $value ) {
	return array_map( 'vfh_collection_search_canonical_word', vfh_collection_search_words( $value ) );
}

/**
 * Bound public GET input by Unicode characters, not byte length.
 *
 * @param mixed $value Untrusted text.
 * @return string Safe, bounded search text.
 */
function vfh_collection_search_text( $value ) {
	if ( ! is_string( $value ) ) {
		return '';
	}
	$value      = trim( sanitize_text_field( $value ) );
	$characters = preg_split( '//u', $value, 101, PREG_SPLIT_NO_EMPTY );
	if ( false === $characters ) {
		return '';
	}
	return implode( '', array_slice( $characters, 0, 100 ) );
}

/**
 * Return 0 for exact title, 1 for continuous phrase, 2 for same-title
 * word-aware AND, 3 for terms across linked titles, 4/5 for curated aliases,
 * or null for no match.
 *
 * @param array    $titles Ordered array of title token arrays (locale first).
 * @param string[] $query Query tokens, including repeated words.
 * @param array    $aliases Optional independent alias token arrays.
 * @return int|null Match tier.
 */
function vfh_collection_search_match_tier( $titles, $query, $aliases = array() ) {
	if ( ! $query ) {
		return null;
	}
	$all_words = array();
	foreach ( $titles as $tokens ) {
		$all_words = array_merge( $all_words, $tokens );
		if ( $tokens === $query ) {
			return 0;
		}
	}
	// A phrase is contiguous, in one title, with no accidental substring match.
	foreach ( $titles as $tokens ) {
		$limit = count( $tokens ) - count( $query );
		for ( $start = 0; $start <= $limit; $start++ ) {
			if ( array_slice( $tokens, $start, count( $query ) ) === $query ) {
				return 1;
			}
		}
	}
	foreach ( $titles as $tokens ) {
		if ( ! array_diff( $query, $tokens ) ) {
			return 2;
		}
	}
	if ( ! array_diff( $query, $all_words ) ) {
		return 3;
	}
	// Aliases always rank below linked title matches. Do not combine tokens
	// from unrelated aliases, or create accidental category/substr matches.
	foreach ( $aliases as $alias_tokens ) {
		$alias_match = vfh_collection_search_match_tier( array( $alias_tokens ), $query );
		if ( null !== $alias_match ) {
			return $alias_match <= 1 ? 4 : 5;
		}
	}
	return null;
}

/**
 * Invalidate both locales and old-format indexes after a change.
 *
 * @param string $type CPT slug.
 */
function vfh_collection_invalidate_search_index( $type ) {
	if ( ! in_array( $type, array( 'vfh_dish', 'vfh_recipe' ), true ) ) {
		return;
	}
	foreach ( array( 'vi', 'en' ) as $language ) {
		delete_transient( 'vfh_r154_search_' . $type . '_' . $language );
		delete_transient( 'vfh_r153_search_' . $type . '_' . $language );
		delete_transient( 'vfh_r101_titles_' . $type . '_' . $language );
		delete_transient( 'vfh_r152_words_' . $type . '_' . $language );
	}
}

/**
 * Is the requested translation a reciprocal, published same-CPT partner?
 * Never infer translations by similar titles.
 *
 * @param int    $id Post in the current locale.
 * @param int    $partner Candidate partner ID.
 * @param string $type Supported post type.
 * @param string $language Current locale.
 * @return bool Translation is safe to index.
 */
function vfh_collection_search_valid_partner( $id, $partner, $type, $language ) {
	$other = 'en' === $language ? 'vi' : 'en';
	return $partner > 0 && $partner !== $id
		&& get_post_type( $partner ) === $type
		&& 'publish' === get_post_status( $partner )
		&& ( ! function_exists( 'pll_get_post_language' ) || pll_get_post_language( $partner, 'slug' ) === $other )
		&& function_exists( 'pll_get_post' )
		&& absint( pll_get_post( $partner, $language ) ) === $id;
}

/**
 * Parse editorial SCF aliases from stored post meta, without auto-generating
 * synonyms. Each line is one independent alternative name, never a category.
 *
 * @param int $post_id Published Post ID.
 * @return array<int,array<int,string>> Tokenized aliases.
 */
function vfh_collection_search_aliases( $post_id ) {
	$raw = get_post_meta( $post_id, 'vfh_search_aliases', true );
	if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
		return array();
	}
	$lines   = preg_split( '/\r\n|\r|\n/u', $raw );
	$aliases = array();
	$seen    = array();
	foreach ( array_slice( is_array( $lines ) ? $lines : array(), 0, 48 ) as $line ) {
		$line   = vfh_collection_search_text( $line );
		$tokens = vfh_collection_search_tokens( $line );
		if ( ! $tokens ) {
			continue;
		}
		$key = implode( ' ', $tokens );
		if ( isset( $seen[ $key ] ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$aliases[]    = $tokens;
		if ( count( $aliases ) >= 12 ) {
			break;
		}
	}
	return $aliases;
}

/**
 * Build the bounded per-CPT and per-language title/alias index on cache miss.
 * Polylang's own translation APIs resolve group links; the result is cached.
 * No content, relationship or database records are modified.
 *
 * @param string $type CPT slug.
 * @param string $language Locale slug.
 * @return array{entries:array,lookup:array} Search index.
 */
function vfh_collection_search_build_index( $type, $language ) {
	$index = array(
		'entries' => array(),
		'lookup'  => array(),
	);
	global $wpdb;
	$join   = '';
	$params = array();
	if ( function_exists( 'pll_get_post_language' ) && taxonomy_exists( 'language' ) ) {
		$lang_term = get_term_by( 'slug', $language, 'language' );
		$term_id   = $lang_term && ! is_wp_error( $lang_term ) ? absint( $lang_term->term_taxonomy_id ) : 0;
		$join      = ' INNER JOIN ' . $wpdb->term_relationships . ' AS vfh_idx_lang ON vfh_idx_lang.object_id = p.ID AND vfh_idx_lang.term_taxonomy_id = %d';
		$params[]  = $term_id; // Missing locale term fails closed.
	}
	$params[] = $type;
	$offset   = 0;
	$batch    = 250;
	do {
		$batch_params = array_merge( $params, array( $batch, $offset ) );
		// Fixed WordPress table identifiers and optional %d language JOIN.
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- All external SQL values are prepared.
		$items = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Index rebuild on cache miss; batched prepared SQL, resulting search index is cached.
			$wpdb->prepare(
				'SELECT p.ID, p.post_title FROM ' . $wpdb->posts . ' AS p' . $join
				. " WHERE p.post_type = %s AND p.post_status = 'publish' ORDER BY p.ID ASC LIMIT %d OFFSET %d",
				$batch_params
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
		$count = is_array( $items ) ? count( $items ) : 0;
		// Prime metadata for both locales in one batch, rather than doing one
		// postmeta query per published Dish/Recipe and translation.
		$partners = array();
		$meta_ids = array();
		foreach ( (array) $items as $item ) {
			$id         = absint( $item->ID );
			$meta_ids[] = $id;
			if ( function_exists( 'pll_get_post' ) ) {
				$other      = 'en' === $language ? 'vi' : 'en';
				$partner_id = absint( pll_get_post( $id, $other ) );
				if ( vfh_collection_search_valid_partner( $id, $partner_id, $type, $language ) ) {
					$partners[ $id ] = $partner_id;
					$meta_ids[]      = $partner_id;
				}
			}
		}
		if ( $meta_ids ) {
			update_meta_cache( 'post', array_values( array_unique( $meta_ids ) ) );
		}
		foreach ( (array) $items as $item ) {
			$id      = absint( $item->ID );
			$titles  = array( vfh_collection_search_tokens( $item->post_title ) );
			$aliases = vfh_collection_search_aliases( $id );
			if ( isset( $partners[ $id ] ) ) {
				$partner_id = $partners[ $id ];
				$titles[]   = vfh_collection_search_tokens( get_the_title( $partner_id ) );
				$aliases    = array_merge( $aliases, vfh_collection_search_aliases( $partner_id ) );
			}
			$index['entries'][ $id ] = array(
				'titles'  => $titles,
				'aliases' => $aliases,
				'sort'    => vfh_collection_normalize( $item->post_title ),
			);
			$all_words               = array_unique( array_merge( ...array_merge( $titles, $aliases ) ) );
			foreach ( $all_words as $word ) {
				$index['lookup'][ $word ][] = $id;
			}
		}
		$offset += $batch;
	} while ( $batch === $count );
	return $index;
}

/**
 * Return ranked published post IDs for the current language.
 * The ID=0 sentinel prevents WordPress post__in=[] from returning all posts.
 *
 * @param string $type One of the two collection CPT slugs.
 * @param mixed  $query_text Untrusted search query.
 * @param string $language Explicit locale or empty for current locale.
 * @return int[] Ranked IDs or array(0) for no matches.
 */
function vfh_collection_search_ids( $type, $query_text, $language = '' ) {
	if ( ! in_array( $type, array( 'vfh_dish', 'vfh_recipe' ), true ) ) {
		return array( 0 );
	}
	$query = vfh_collection_search_tokens( vfh_collection_search_text( $query_text ) );
	if ( ! $query ) {
		return array( 0 );
	}
	if ( ! in_array( $language, array( 'vi', 'en' ), true ) ) {
		$language = vfh_lang();
	}
	$key   = 'vfh_r154_search_' . $type . '_' . $language;
	$index = get_transient( $key );
	if ( ! is_array( $index ) || ! isset( $index['entries'], $index['lookup'] ) ) {
		$index = vfh_collection_search_build_index( $type, $language );
		set_transient( $key, $index, 6 * HOUR_IN_SECONDS );
	}
	$ids = null;
	foreach ( array_unique( $query ) as $word ) {
		if ( ! isset( $index['lookup'][ $word ] ) ) {
			return array( 0 );
		}
		$ids = null === $ids ? $index['lookup'][ $word ] : array_intersect( $ids, $index['lookup'][ $word ] );
		if ( ! $ids ) {
			return array( 0 );
		}
	}
	$ranked = array();
	foreach ( array_unique( $ids ) as $id ) {
		$id   = absint( $id );
		$info = $index['entries'][ $id ] ?? null;
		if ( ! $info ) {
			continue;
		}
		$tier = vfh_collection_search_match_tier( $info['titles'], $query, $info['aliases'] ?? array() );
		if ( null !== $tier ) {
			$ranked[] = array(
				'id'   => $id,
				'tier' => $tier,
				'sort' => $info['sort'],
			);
		}
	}
	usort(
		$ranked,
		static function ( $left, $right ) {
			if ( $left['tier'] !== $right['tier'] ) {
				return $left['tier'] <=> $right['tier'];
			}
			$name_order = strcmp( $left['sort'], $right['sort'] );
			return 0 !== $name_order ? $name_order : $left['id'] <=> $right['id'];
		}
	);
	$matched = array_column( $ranked, 'id' );
	return $matched ? $matched : array( 0 );
}

/**
 * SCF stores aliases after the usual save_post hooks. Post-meta hooks ensure
 * both locale indexes are refreshed as soon as the new alias is written.
 *
 * @param int    $meta_id Meta row ID.
 * @param int    $post_id Updated post ID.
 * @param string $meta_key Meta name.
 */
function vfh_collection_alias_meta_changed( $meta_id, $post_id, $meta_key ) {
	if ( 'vfh_search_aliases' === $meta_key ) {
		vfh_collection_invalidate_search_index( get_post_type( $post_id ) );
	}
}
add_action( 'added_post_meta', 'vfh_collection_alias_meta_changed', 10, 3 );
add_action( 'updated_post_meta', 'vfh_collection_alias_meta_changed', 10, 3 );
add_action( 'deleted_post_meta', 'vfh_collection_alias_meta_changed', 10, 3 );

add_action(
	'save_post_vfh_dish',
	static function () {
		vfh_collection_invalidate_search_index( 'vfh_dish' );
	}
);
add_action(
	'save_post_vfh_recipe',
	static function () {
		vfh_collection_invalidate_search_index( 'vfh_recipe' );
	}
);
add_action(
	'transition_post_status',
	static function ( $new_status, $old_status, $post ) {
		if ( $new_status !== $old_status && $post instanceof WP_Post ) {
			vfh_collection_invalidate_search_index( $post->post_type );
		}
	},
	10,
	3
);
add_action(
	'before_delete_post',
	static function ( $id ) {
		vfh_collection_invalidate_search_index( get_post_type( $id ) );
	}
);
add_action(
	'set_object_terms',
	static function ( $id, $terms, $tt_ids, $taxonomy ) {
		if ( in_array( $taxonomy, array( 'language', 'post_translations' ), true ) ) {
			vfh_collection_invalidate_search_index( get_post_type( $id ) );
		}
	},
	10,
	4
);
