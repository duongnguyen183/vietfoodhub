<?php
/**
 * VietFoodHub field definitions, compatible with Secure Custom Fields (SCF).
 * Field keys are stable: changing them would break SCF reference meta and migrations.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether the SCF field API is available.
 */
function vfhc_scf_ready() {
	return function_exists( 'acf_add_local_field_group' ) && function_exists( 'get_field' ) && function_exists( 'update_field' );
}

add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'activate_plugins' ) || vfhc_scf_ready() ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>VietFoodHub Core:</strong> Install and activate <strong>Secure Custom Fields (SCF)</strong> to edit Dish and Recipe fields. This is NOT Smart Custom Fields or ACF.</p></div>';
	}
);

add_action( 'acf/init', 'vfhc_register_scf_groups' );
/**
 * Register scf groups for VietFoodHub.
 */
function vfhc_register_scf_groups() {
	if ( ! vfhc_scf_ready() ) {
		return;
	}
	// Dish Editor v1.1: clean, content-first field group; existing field keys are
	// reused verbatim so SCF reference meta and stored values remain valid.
	// WordPress remains the sole editor for title, story, excerpt, featured image,
	// region taxonomy and Polylang translation relationships.
	acf_add_local_field_group(
		array(
			'key'                   => 'group_vfh_dish',
			'title'                 => 'VietFoodHub — Dish editor',
			'fields'                => array(
				array(
					'key'     => 'field_vfh_ui_dish_section_details',
					'label'   => '01 · Dish details',
					'type'    => 'message',
					'message' => '',
				),
				array(
					'key'     => 'field_vfh_ui_dish_context',
					'label'   => 'Content check',
					'type'    => 'message',
					'message' => '',
				),
				array(
					'key'          => 'field_vfh_local_name',
					'name'         => 'vfh_local_name',
					'label'        => 'Vietnamese name',
					'type'         => 'text',
					'instructions' => '',
					'placeholder'  => 'e.g. Bún bò Huế',
				),
				array(
					'key'          => 'field_vfh_dish_search_aliases',
					'name'         => 'vfh_search_aliases',
					'label'        => 'Search aliases (optional)',
					'type'         => 'textarea',
					'rows'         => 4,
					'new_lines'    => '',
					'required'     => 0,
					'instructions' => 'Enter one genuine alternative name or commonly used search phrase per line, in either language. Maximum 12 lines, 100 characters each. Do not add broad categories or unrelated terms.',
					'placeholder'  => "e.g. Vietnamese savory pancake\nBanh xeo",
				),
				array(
					'key'           => 'field_vfh_atlas_artwork',
					'name'          => 'vfh_atlas_artwork',
					'label'         => 'Atlas artwork',
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'instructions'  => 'Transparent PNG or WebP, at least 512 × 512 px. Shared by the VI/EN pair.',
				),

				array(
					'key'          => 'field_vfh_ui_dish_geo_section',
					'label'        => 'Geographic origin (optional)',
					'type'         => 'accordion',
					'open'         => 0,
					'multi_expand' => 1,
				),
				array(
					'key'          => 'field_vfh_dish_place',
					'name'         => 'vfh_dish_place',
					'label'        => 'Representative place name',
					'type'         => 'text',
					'placeholder'  => 'e.g. Hà Nội / Hanoi',
					'instructions' => 'Localize the label separately on VI and EN. A verified coordinate is shared from the Vietnamese Dish.',
				),
				array(
					'key'     => 'field_vfh_ui_dish_geo_help',
					'label'   => 'Location on the map',
					'type'    => 'message',
					'message' => '',
				),
				array(
					'key'           => 'field_vfh_geo_status',
					'name'          => 'vfh_geo_status',
					'label'         => 'Map location status',
					'type'          => 'select',
					'choices'       => array(
						'region'   => 'Region only (default)',
						'verified' => 'Verified representative place',
					),
					'default_value' => 'region',
					'allow_null'    => 0,
					'ui'            => 0,
					'instructions'  => 'Verified means an editor reviewed the location. No address or city is inferred automatically.',
				),
				array(
					'key'         => 'field_vfh_geo_latitude',
					'name'        => 'vfh_geo_latitude',
					'label'       => 'Latitude',
					'type'        => 'number',
					'min'         => 8.3,
					'max'         => 23.5,
					'step'        => 'any',
					'placeholder' => '21.0285',
					'wrapper'     => array( 'width' => '50' ),
				),
				array(
					'key'         => 'field_vfh_geo_longitude',
					'name'        => 'vfh_geo_longitude',
					'label'       => 'Longitude',
					'type'        => 'number',
					'min'         => 102,
					'max'         => 110,
					'step'        => 'any',
					'placeholder' => '105.8542',
					'wrapper'     => array( 'width' => '50' ),
				),
				array(
					'key'          => 'field_vfh_geo_source_url',
					'name'         => 'vfh_geo_source_url',
					'label'        => 'Location reference URL (optional)',
					'type'         => 'url',
					'placeholder'  => 'https://...',
					'instructions' => 'Source used to review representative city or coordinates. Use an HTTPS link.',
				),
				array(
					'key'      => 'field_vfh_ui_dish_geo_end',
					'label'    => '',
					'type'     => 'accordion',
					'endpoint' => 1,
				),

				array(
					'key'     => 'field_vfh_ui_dish_section_ingredients',
					'label'   => '02 · Key ingredients',
					'type'    => 'message',
					'message' => '',
				),
				array(
					'key'          => 'field_vfh_ingredient_stories',
					'name'         => 'vfh_ingredient_stories',
					'label'        => 'Key ingredients',
					'type'         => 'repeater',
					'layout'       => 'block',
					'collapsed'    => '',
					'button_label' => 'Add ingredient',
					'min'          => 0,
					'instructions' => '',
					'sub_fields'   => array(
						array(
							'key'         => 'field_vfh_ingredient_label',
							'name'        => 'vfh_ingredient_label',
							'label'       => 'Ingredient',
							'type'        => 'text',
							'required'    => 1,
							'placeholder' => 'e.g. Lemongrass',
						),
						array(
							'key'         => 'field_vfh_ingredient_note',
							'name'        => 'vfh_ingredient_note',
							'label'       => 'Why it matters',
							'type'        => 'textarea',
							'rows'        => 3,
							'required'    => 1,
							'placeholder' => 'One short, useful detail',
						),
						array(
							'key'           => 'field_vfh_ingredient_image',
							'name'          => 'vfh_ingredient_image',
							'label'         => 'Image',
							'type'          => 'image',
							'return_format' => 'id',
							'preview_size'  => 'medium',
						),
						array(
							'key'          => 'field_vfh_ui_dish_ingredient_advanced',
							'label'        => 'Advanced · Ingredient ID',
							'type'         => 'accordion',
							'open'         => 0,
							'multi_expand' => 1,
						),
						array(
							'key'          => 'field_vfh_ingredient_key',
							'name'         => 'vfh_ingredient_key',
							'label'        => 'Ingredient ID',
							'type'         => 'text',
							'required'     => 0,
							'instructions' => '',
							'placeholder'  => '',
						),
						array(
							'key'      => 'field_vfh_ui_dish_ingredient_advanced_end',
							'label'    => '',
							'type'     => 'accordion',
							'endpoint' => 1,
						),
					),
				),

				array(
					'key'          => 'field_vfh_ui_dish_credits',
					'label'        => '03 · Sources & credits (optional)',
					'type'         => 'accordion',
					'open'         => 0,
					'multi_expand' => 1,
				),
				array(
					'key'   => 'field_vfh_story_quote',
					'name'  => 'vfh_story_quote',
					'label' => 'Quote',
					'type'  => 'textarea',
					'rows'  => 3,
				),
				array(
					'key'   => 'field_vfh_story_credit',
					'name'  => 'vfh_story_credit',
					'label' => 'Credit',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_vfh_story_source_url',
					'name'  => 'vfh_story_source_url',
					'label' => 'Source URL (HTTPS)',
					'type'  => 'url',
				),
				array(
					'key'      => 'field_vfh_ui_dish_credits_end',
					'label'    => '',
					'type'     => 'accordion',
					'endpoint' => 1,
				),

			),
			'location'              => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'vfh_dish',
					),
				),
			),
			'show_in_rest'          => 1,
			'position'              => 'normal',
			'menu_order'            => 0,
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'field',
		)
	);
	// Recipe Editor UX v1.0: one continuous, task-ordered form. The saved field
	// keys, field names, return formats and validation rules are unchanged.
	acf_add_local_field_group(
		array(
			'key'                   => 'group_vfh_recipe',
			'title'                 => 'VietFoodHub — Recipe editor',
			'fields'                => array(
				array(
					'key'     => 'field_vfh_ui_recipe_tab_essentials',
					'label'   => '01 · Recipe basics',
					'type'    => 'message',
					'message' => 'Enter preparation time, cooking time and servings. Featured Image is managed in the WordPress sidebar.',
				),
				array(
					'key'     => 'field_vfh_ui_recipe_basics_help',
					'label'   => 'Before you start',
					'type'    => 'message',
					'message' => 'Title, summary and Featured Image are edited in WordPress. Use the Languages sidebar to manage VI/EN.',
				),
				array(
					'key'          => 'field_vfh_recipe_search_aliases',
					'name'         => 'vfh_search_aliases',
					'label'        => 'Search aliases (optional)',
					'type'         => 'textarea',
					'rows'         => 4,
					'new_lines'    => '',
					'required'     => 0,
					'instructions' => 'Enter one genuine alternative recipe name per line. Maximum 12 lines, 100 characters each. No ingredients or broad categories.',
					'placeholder'  => "e.g. How to make banh xeo\nVietnamese savory pancake recipe",
				),
				array(
					'key'           => 'field_vfh_related_dish',
					'name'          => 'vfh_related_dish',
					'label'         => 'Related Dish',
					'type'          => 'post_object',
					'post_type'     => array( 'vfh_dish' ),
					'post_status'   => array( 'publish' ),
					'taxonomy'      => array(),
					'return_format' => 'id',
					'multiple'      => 0,
					'allow_null'    => 1,
					'required'      => 0,
					'ui'            => 1,
					'instructions'  => 'Search for a published Dish in the SAME language as this Recipe. Required before publishing; save this Recipe as a Draft after choosing its Dish, then Publish.',
				),
				array(
					'key'           => 'field_vfh_prep',
					'name'          => 'vfh_prep',
					'label'         => 'Preparation (min)',
					'type'          => 'number',
					'min'           => 0,
					'step'          => 1,
					'default_value' => 0,
					'wrapper'       => array( 'width' => '33.33' ),
				),
				array(
					'key'           => 'field_vfh_cook',
					'name'          => 'vfh_cook',
					'label'         => 'Cooking (min)',
					'type'          => 'number',
					'min'           => 0,
					'step'          => 1,
					'default_value' => 0,
					'wrapper'       => array( 'width' => '33.33' ),
				),
				array(
					'key'           => 'field_vfh_servings',
					'name'          => 'vfh_servings',
					'label'         => 'Servings',
					'type'          => 'number',
					'min'           => 1,
					'step'          => 1,
					'default_value' => 2,
					'wrapper'       => array( 'width' => '33.33' ),
				),
				array(
					'key'     => 'field_vfh_ui_recipe_tab_ingredients',
					'label'   => '02 · Ingredients',
					'type'    => 'message',
					'message' => 'Enter one readable ingredient per row. Drag to change the order.',
				),
				array(
					'key'          => 'field_vfh_ingredients',
					'name'         => 'vfh_ingredients',
					'label'        => 'Ingredient list',
					'type'         => 'repeater',
					'layout'       => 'block',
					'collapsed'    => 'field_vfh_ingredient_name',
					'button_label' => 'Add ingredient',
					'min'          => 0,
					'sub_fields'   => array(
						// Four visible columns; the legacy display line stays registered and is submitted invisibly for compatibility.
						array(
							'key'         => 'field_vfh_ingredient_name',
							'name'        => 'vfh_ingredient_name',
							'label'       => 'Ingredient',
							'type'        => 'text',
							'wrapper'     => array( 'width' => '44' ),
							'placeholder' => 'e.g. Minced pork',
						),
						array(
							'key'         => 'field_vfh_ingredient_quantity',
							'name'        => 'vfh_ingredient_quantity',
							'label'       => 'Qty',
							'type'        => 'number',
							'min'         => 0,
							'step'        => 'any',
							'wrapper'     => array( 'width' => '14' ),
							'placeholder' => '400',
						),
						array(
							'key'         => 'field_vfh_ingredient_unit',
							'name'        => 'vfh_ingredient_unit',
							'label'       => 'Unit',
							'type'        => 'text',
							'wrapper'     => array( 'width' => '14' ),
							'placeholder' => 'g / ml / pcs',
						),
						array(
							'key'         => 'field_vfh_recipe_ingredient_note',
							'name'        => 'vfh_ingredient_note',
							'label'       => 'Note',
							'type'        => 'text',
							'wrapper'     => array( 'width' => '28' ),
							'placeholder' => 'Optional prep note',
						),
						array(
							'key'           => 'field_vfh_ingredient_scalable',
							'name'          => 'vfh_ingredient_scalable',
							'label'         => 'Scale with servings',
							'type'          => 'true_false',
							'default_value' => 0,
							'wrapper'       => array( 'width' => '100' ),
						),
						// Keep the original saved line in the SCF form for safe save/reload, but hide its UI in Recipe Editor.
						array(
							'key'         => 'field_vfh_ingredient_item',
							'name'        => 'vfh_ingredient_item',
							'label'       => 'Original saved line',
							'type'        => 'text',
							'required'    => 0,
							'wrapper'     => array( 'width' => '100' ),
							'placeholder' => 'Existing text, or enter a name above to generate this automatically',
						),
					),
				),
				array(
					'key'     => 'field_vfh_ui_recipe_tab_method',
					'label'   => '03 · Cooking steps',
					'type'    => 'message',
					'message' => 'One action per step, in the order it is prepared.',
				),
				array(
					'key'          => 'field_vfh_steps',
					'name'         => 'vfh_steps',
					'label'        => 'Method',
					'type'         => 'repeater',
					'layout'       => 'block',
					'collapsed'    => 'field_vfh_step_instruction',
					'button_label' => 'Add step',
					'min'          => 0,
					'sub_fields'   => array(
						array(
							'key'      => 'field_vfh_step_instruction',
							'name'     => 'vfh_step_instruction',
							'label'    => 'Instruction',
							'type'     => 'textarea',
							'rows'     => 3,
							'required' => 1,
						),
					),
				),
				array(
					'key'          => 'field_vfh_ui_recipe_tab_notes',
					'label'        => '04 · Tips and substitutions (optional)',
					'type'         => 'accordion',
					'open'         => 0,
					'multi_expand' => 1,
				),
				array(
					'key'   => 'field_vfh_cooking_tips',
					'name'  => 'vfh_cooking_tips',
					'label' => 'Cooking tips',
					'type'  => 'textarea',
					'rows'  => 3,
				),
				array(
					'key'          => 'field_vfh_ingredient_substitutes',
					'name'         => 'vfh_ingredient_substitutes',
					'label'        => 'Ingredient substitutes',
					'type'         => 'textarea',
					'rows'         => 3,
					'instructions' => 'Optional suggestions for readers outside Vietnam.',
				),
				array(
					'key'      => 'field_vfh_ui_recipe_notes_end',
					'label'    => '',
					'type'     => 'accordion',
					'endpoint' => 1,
				),
			),
			'location'              => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'vfh_recipe',
					),
				),
			),
			'show_in_rest'          => 1,
			'menu_order'            => 0,
			'position'              => 'normal',
			'style'                 => 'default',
			'label_placement'       => 'top',
			'instruction_placement' => 'field',
		)
	);
	acf_add_local_field_group(
		array(
			'key'      => 'group_vfh_term_photo',
			'title'    => 'VietFoodHub — Taxonomy card image',
			'fields'   => array(
				array(
					'key'           => 'field_vfh_term_image',
					'name'          => 'vfh_term_image',
					'label'         => 'Card image (Media Library)',
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'library'       => 'all',
					'instructions'  => 'Set separately for each translated category / region. Cropping is handled in CSS.',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'taxonomy',
						'operator' => '==',
						'value'    => 'vfh_dish_category',
					),
				),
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
	// Optional per-region display rank. A VI rank automatically applies to its
	// linked EN translation, unless the EN term has its own explicit rank.
	acf_add_local_field_group(
		array(
			'key'      => 'group_vfh_region_order',
			'title'    => 'VietFoodHub — Region display order',
			'fields'   => array(
				array(
					'key'          => 'field_vfh_region_order',
					'name'         => 'vfh_region_order',
					'label'        => 'Homepage order',
					'type'         => 'number',
					'min'          => 1,
					'max'          => 99,
					'step'         => 1,
					'instructions' => 'Optional. Set 1=North, 2=Central, 3=South on Vietnamese terms; English translations inherit unless overridden. Empty = term creation order.',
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
	acf_add_local_field_group(
		array(
			'key'      => 'group_vfh_homepage_visual',
			'title'    => 'VietFoodHub — Homepage content (VI/EN)',
			'fields'   => array(
				array(
					'key'          => 'field_vfh_hero_slides',
					'name'         => 'vfh_hero_slides',
					'label'        => 'Homepage Hero Slider — ordered slides (1–3)',
					'type'         => 'repeater',
					'layout'       => 'block',
					'button_label' => 'Add Hero slide',
					'max'          => 3,
					'min'          => 0,
					'instructions' => 'Set separately on VI and EN Homepage pages. Select 1–3 published Dishes in this page language; order rows by dragging. Leave empty to use the existing Hero + Featured Dishes automatically. EN can inherit VI Dish order when left empty.',
					'sub_fields'   => array(
						array(
							'key'           => 'field_vfh_slide_dish',
							'name'          => 'vfh_slide_dish',
							'label'         => 'Dish (current language)',
							'type'          => 'post_object',
							'post_type'     => array( 'vfh_dish' ),
							'return_format' => 'id',
							'allow_null'    => 0,
							'multiple'      => 0,
							'required'      => 1,
						),
						array(
							'key'          => 'field_vfh_slide_eyebrow',
							'name'         => 'vfh_slide_eyebrow',
							'label'        => 'Eyebrow',
							'type'         => 'text',
							'instructions' => 'Optional. This language only.',
						),
						array(
							'key'          => 'field_vfh_slide_heading',
							'name'         => 'vfh_slide_heading',
							'label'        => 'Headline',
							'type'         => 'text',
							'instructions' => 'Optional. First slide defaults to current Homepage heading, later slides to Dish title.',
						),
						array(
							'key'   => 'field_vfh_slide_accent',
							'name'  => 'vfh_slide_accent',
							'label' => 'Headline accent (italic)',
							'type'  => 'text',
						),
						array(
							'key'   => 'field_vfh_slide_description',
							'name'  => 'vfh_slide_description',
							'label' => 'Short introduction',
							'type'  => 'textarea',
							'rows'  => 3,
						),
						array(
							'key'          => 'field_vfh_slide_cta',
							'name'         => 'vfh_slide_cta',
							'label'        => 'Button text',
							'type'         => 'text',
							'instructions' => 'Button always links to the selected Dish in the current language.',
						),
						array(
							'key'           => 'field_vfh_slide_image',
							'name'          => 'vfh_slide_image',
							'label'         => 'Hero image override',
							'type'          => 'image',
							'return_format' => 'id',
							'preview_size'  => 'medium',
							'instructions'  => 'Optional Media Library image. Leave empty to use the selected Dish featured image.',
						),
					),
				),
				array(
					'key'           => 'field_vfh_story_image',
					'name'          => 'vfh_story_image',
					'label'         => 'Story section image',
					'type'          => 'image',
					'return_format' => 'id',
					'preview_size'  => 'medium',
					'instructions'  => 'Set on the VI/EN Homepage page. If empty, the Featured Dish image is used.',
				),
				array(
					'key'          => 'field_vfh_hero_top',
					'name'         => 'vfh_hero_top',
					'label'        => 'Hero headline — first line',
					'type'         => 'text',
					'instructions' => 'Optional: edit separately on the VI and EN Homepage pages. Empty = translated default.',
				),
				array(
					'key'          => 'field_vfh_hero_italic',
					'name'         => 'vfh_hero_italic',
					'label'        => 'Hero headline — accent',
					'type'         => 'text',
					'instructions' => 'Optional. Empty = translated default.',
				),
				array(
					'key'          => 'field_vfh_hero_intro',
					'name'         => 'vfh_hero_intro',
					'label'        => 'Hero introduction',
					'type'         => 'textarea',
					'rows'         => 3,
					'instructions' => 'Editorial content of the Homepage in this language. Empty = translated default.',
				),
				array(
					'key'          => 'field_vfh_story_kicker',
					'name'         => 'vfh_story_kicker',
					'label'        => 'Story eyebrow',
					'type'         => 'text',
					'instructions' => 'Optional. Empty = translated default.',
				),
				array(
					'key'          => 'field_vfh_story_title',
					'name'         => 'vfh_story_title',
					'label'        => 'Story heading',
					'type'         => 'text',
					'instructions' => 'Optional. Empty = translated default.',
				),
				array(
					'key'          => 'field_vfh_story_em',
					'name'         => 'vfh_story_em',
					'label'        => 'Story heading — accent',
					'type'         => 'text',
					'instructions' => 'Optional. Empty = translated default.',
				),
				array(
					'key'          => 'field_vfh_story_text',
					'name'         => 'vfh_story_text',
					'label'        => 'Story paragraph',
					'type'         => 'textarea',
					'rows'         => 4,
					'instructions' => 'Optional. Use a different text in each translated Homepage.',
				),
			),
			'location' => array(
				array(
					array(
						'param'    => 'post_type',
						'operator' => '==',
						'value'    => 'page',
					),
				),
			),
		)
	);
}

require_once __DIR__ . '/scf-field-validation.php';
