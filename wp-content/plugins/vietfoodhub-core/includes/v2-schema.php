<?php
/**
 * Additional SCF fields for the culinary Atlas.
 * Existing field keys and Homepage v1 rendering are intentionally unchanged.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Resolve both Polylang-translated static Homepage pages for the SCF location rule. */
function vfhc_v2_home_ids() {
	if ( 'page' !== get_option( 'show_on_front' ) ) {
		return array();
	}
	$front = absint( get_option( 'page_on_front' ) );
	if ( ! $front || 'page' !== get_post_type( $front ) ) {
		return array();
	}
	$ids = array( $front );
	if ( function_exists( 'pll_get_post' ) ) {
		foreach ( array( 'vi', 'en' ) as $language ) {
			$translated = absint( pll_get_post( $front, $language ) );
			if ( $translated && 'page' === get_post_type( $translated ) ) {
				$ids[] = $translated;
			}
		}
	}
	return array_values( array_unique( $ids ) );
}

/** Location rule hides v2 editorial fields on unrelated Page edit screens. */
add_filter(
	'acf/location/rule_types',
	function ( $choices ) {
		$choices['VietFoodHub']['vfh_v2_home'] = 'VietFoodHub static Homepage (VI/EN)';
		return $choices;
	}
);
add_filter(
	'acf/location/rule_values/vfh_v2_home',
	function ( $choices ) {
		$choices['yes'] = 'Homepage or linked translation';
		return $choices;
	}
);
add_filter(
	'acf/location/rule_match/vfh_v2_home',
	function ( $previous_match, $rule, $options ) {
		$id      = isset( $options['post_id'] ) ? vfhc_post_id_from_context( $options['post_id'] ) : 0;
		$is_home = $id && in_array( $id, vfhc_v2_home_ids(), true );
		return '!=' === ( $rule['operator'] ?? '==' ) ? ! $is_home : $is_home;
	},
	10,
	3
);

add_action( 'acf/init', 'vfhc_register_v2_groups', 15 );
/**
 * Register groups for VietFoodHub.
 */
function vfhc_register_v2_groups() {
	if ( ! vfhc_scf_ready() ) {
		return;
	}
	acf_add_local_field_group(
		array(
			'key'      => 'group_vfh_v2_home',
			'title'    => 'VietFoodHub v2 — Living Atlas Homepage (VI/EN)',
			'fields'   => array(
				array(
					'key'   => 'field_vfh_home_atlas_kicker',
					'name'  => 'vfh_home_atlas_kicker',
					'label' => 'Atlas eyebrow',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_vfh_home_atlas_title',
					'name'  => 'vfh_home_atlas_title',
					'label' => 'Atlas title',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_vfh_home_atlas_intro',
					'name'  => 'vfh_home_atlas_intro',
					'label' => 'Atlas introduction',
					'type'  => 'textarea',
					'rows'  => 3,
				),
				array(
					'key'           => 'field_vfh_home_inside_dish',
					'name'          => 'vfh_home_inside_dish',
					'label'         => 'Inside the Dish — spotlight Dish',
					'type'          => 'post_object',
					'post_type'     => array( 'vfh_dish' ),
					'return_format' => 'id',
					'allow_null'    => 1,
					'multiple'      => 0,
					'instructions'  => 'Optional. Select a published Dish in this Homepage language. Configure its ingredient stories on the Dish.',
				),
				array(
					'key'   => 'field_vfh_home_inside_title',
					'name'  => 'vfh_home_inside_title',
					'label' => 'Inside the Dish heading',
					'type'  => 'text',
				),
				array(
					'key'           => 'field_vfh_home_story_dish',
					'name'          => 'vfh_home_story_dish',
					'label'         => 'Beyond the Plate — story Dish',
					'type'          => 'post_object',
					'post_type'     => array( 'vfh_dish' ),
					'return_format' => 'id',
					'allow_null'    => 1,
					'multiple'      => 0,
					'instructions'  => 'Optional; does not create a separate Story post type.',
				),
				array(
					'key'   => 'field_vfh_home_closing_title',
					'name'  => 'vfh_home_closing_title',
					'label' => 'Closing headline',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_vfh_home_closing_intro',
					'name'  => 'vfh_home_closing_intro',
					'label' => 'Closing introduction',
					'type'  => 'textarea',
					'rows'  => 3,
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'vfh_v2_home',
						'operator' => '==',
						'value'    => 'yes',
					),
				),
			),
			'position' => 'normal',
		)
	);
	acf_add_local_field_group(
		array(
			'key'      => 'group_vfh_v2_region',
			'title'    => 'VietFoodHub v2 — Flavor Atlas Region',
			'fields'   => array(
				array(
					'key'          => 'field_vfh_atlas_region_key',
					'name'         => 'vfh_atlas_region_key',
					'label'        => 'Atlas region identity',
					'type'         => 'select',
					'allow_null'   => 1,
					'required'     => 0,
					'choices'      => array(
						'north'   => 'North / Bắc',
						'central' => 'Central / Trung',
						'south'   => 'South / Nam',
					),
					'instructions' => 'For Living Atlas, configure one of each per language. Empty existing terms are allowed during migration but will be flagged by I1 Audit.',
				),
				array(
					'key'   => 'field_vfh_atlas_region_intro',
					'name'  => 'vfh_atlas_region_intro',
					'label' => 'Atlas introduction for this language',
					'type'  => 'textarea',
					'rows'  => 3,
				),
				array(
					'key'           => 'field_vfh_atlas_spotlight_dish',
					'name'          => 'vfh_atlas_spotlight_dish',
					'label'         => 'Atlas spotlight Dish',
					'type'          => 'post_object',
					'post_type'     => array( 'vfh_dish' ),
					'return_format' => 'id',
					'allow_null'    => 1,
					'multiple'      => 0,
					'instructions'  => 'Must be a published Dish in this term language, assigned to this specific Region.',
				),
				array(
					'key'           => 'field_vfh_atlas_hero_image',
					'name'          => 'vfh_atlas_hero_image',
					'label'         => 'Atlas image override',
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'instructions'  => 'Optional; uses Media Library attachment ID.',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'taxonomy',
						'operator' => '==',
						'value'    => 'vfh_region',
					),
				),
			),
		)
	);
	// Dish fields live in group_vfh_dish (scf-fields.php) as of Dish Editor v1.0.
	// Keep all original field keys; never register a second copy here.
}
