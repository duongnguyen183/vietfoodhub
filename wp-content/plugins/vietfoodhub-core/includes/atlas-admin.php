<?php
/**
 * Atlas curation screen, confirmed changes and admin assets.
 *
 * @package VietFoodHubCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=vfh_dish', 'Homepage Atlas', 'Homepage Atlas', 'edit_others_posts', 'vfh-home-atlas', 'vfhc_atlas_v2_admin_page' );
	}
);

/**
 * Render a curated Dish row in the Atlas editor.
 *
 * @param mixed  $dish Resolved Dish record.
 * @param string $region Canonical region key.
 * @param mixed  $hero Regional hero selection.
 */
function vfhc_atlas_v2_admin_row( $dish, $region, $hero ) {
	$id = absint( $dish['id'] );
	echo '<li class="vfhc-curated-row" data-id="' . esc_attr( $id ) . '">';
	echo '<input type="hidden" name="vfhc_atlas_v2_ids[' . esc_attr( $region ) . '][]" value="' . esc_attr( $id ) . '">';
	echo '<button type="button" class="vfhc-curated-drag" title="Drag to reorder" aria-label="Drag to reorder: ' . esc_attr( $dish['vi'] ) . '" aria-describedby="vfhc-curated-sort-help"><svg viewBox="0 0 24 24" width="18" height="20" aria-hidden="true" focusable="false" fill="currentColor"><circle cx="8" cy="5" r="1.5"/><circle cx="16" cy="5" r="1.5"/><circle cx="8" cy="12" r="1.5"/><circle cx="16" cy="12" r="1.5"/><circle cx="8" cy="19" r="1.5"/><circle cx="16" cy="19" r="1.5"/></svg></button>';
	if ( $dish['image_url'] ) {
		echo '<img src="' . esc_url( $dish['image_url'] ) . '" width="48" height="48" alt="">';
	} else {
		echo '<span class="vfhc-curated-thumb-placeholder dashicons dashicons-format-image" aria-hidden="true"></span>';
	}
		echo '<span class="vfhc-curated-name"><strong>' . esc_html( $dish['vi'] ) . '</strong><small>' . esc_html( $dish['en'] ) . '</small>';
	if ( ! $dish['eligible'] ) {
			echo '<small class="vfhc-curated-warning">' . esc_html( $dish['reason'] ) . '</small>';
	}
		echo '</span><label class="vfhc-curated-hero"><input type="radio" name="vfhc_atlas_v2_hero[' . esc_attr( $region ) . ']" value="' . esc_attr( $id ) . '" ' . checked( $id, $hero, false ) . '> Hero</label>';
		$icons = array(
			'up'     => array( 'Move up', 'M12 19V5m-6 6 6-6 6 6' ),
			'down'   => array( 'Move down', 'M12 5v14m-6-6 6 6 6-6' ),
			'remove' => array( 'Remove dish', 'M18 6 6 18M6 6l12 12' ),
		);
		echo '<div class="vfhc-curated-actions">';
		foreach ( $icons as $action => $icon ) {
			echo '<button type="button" class="vfhc-curated-control vfhc-curated-' . esc_attr( $action ) . '" aria-label="' . esc_attr( $icon[0] . ': ' . $dish['vi'] ) . '" title="' . esc_attr( $icon[0] ) . '"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( $icon[1] ) . '"></path></svg></button>';
		}
		echo '</div></li>';
}

/**
 * Render the Atlas curation screen and handle confirmed submissions.
 */
function vfhc_atlas_v2_admin_page() {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( 'Permission denied.' );
	}
	$notice     = '';
	$error      = '';
	$active     = vfhc_atlas_v2_config();
	$stage      = vfhc_atlas_v201_stage();
	$backup     = get_option( 'vfhc_home_atlas_curated_v2_previous', false );
	$compatible = function_exists( 'vfh_atlas_home_dishes' ) && defined( 'VFH_ATLAS_CURATOR_VERSION' ) && VFH_ATLAS_CURATOR_VERSION >= 300;
	if ( 'POST' === sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		check_admin_referer( 'vfhc_atlas_v2_save' );
		$ids    = isset( $_POST['vfhc_atlas_v2_ids'] ) ? map_deep( wp_unslash( $_POST['vfhc_atlas_v2_ids'] ), 'sanitize_text_field' ) : array();
		$heroes = isset( $_POST['vfhc_atlas_v2_hero'] ) ? map_deep( wp_unslash( $_POST['vfhc_atlas_v2_hero'] ), 'sanitize_text_field' ) : array();
		if ( isset( $_POST['vfhc_atlas_v201_save_stage'] ) ) {
			$valid = vfhc_atlas_v2_validate( $ids, $heroes );
			if ( is_wp_error( $valid ) ) {
				$error = $valid->get_error_message();
			} else {
				update_option( 'vfhc_home_atlas_curated_v2_draft', $valid, false );
				$stage  = $valid;
				$notice = 'Selection saved as a draft. The homepage has not changed.';
			}
		} elseif ( isset( $_POST['vfhc_atlas_v201_activate'] ) ) {
			// A deliberate confirmation is required on the server, even if the
			// client-side dialog is bypassed or JavaScript is disabled.
			if ( ! $compatible ) {
				$error = 'Update the VietFoodHub Theme before applying a selection.';
			} elseif ( ! isset( $_POST['vfhc_atlas_v201_confirm'] ) || ! is_scalar( $_POST['vfhc_atlas_v201_confirm'] ) || '1' !== sanitize_text_field( wp_unslash( $_POST['vfhc_atlas_v201_confirm'] ) ) ) {
				$error = 'Please confirm the homepage changes before applying.';
			} else {
				// Validate directly from the submitted rows. Saving a draft is
				// optional; Apply can safely save and activate in one step.
				$valid = vfhc_atlas_v2_validate( $ids, $heroes );
				if ( is_wp_error( $valid ) ) {
					$error = $valid->get_error_message();
				} elseif ( $active && $valid === $active ) {
					$stage = $valid;
					update_option( 'vfhc_home_atlas_curated_v2_draft', $valid, false );
					$notice = 'This selection is already live. No changes were made.';
				} else {
						update_option(
							'vfhc_home_atlas_curated_v2_previous',
							$active ? array(
								'mode'   => 'curated',
								'config' => $active,
							) : array( 'mode' => 'empty' ),
							false
						);
						update_option( 'vfhc_home_atlas_curated_v2_draft', $valid, false );
						update_option( 'vfhc_home_atlas_curated_v2', $valid, false );
						$active = $valid;
						$stage  = $valid;
						$backup = get_option( 'vfhc_home_atlas_curated_v2_previous', false );
						$notice = 'Selection applied. Your homepage now uses these dishes.';
				}
			}
		} elseif ( isset( $_POST['vfhc_atlas_v201_restore'] ) ) {
			if ( ! is_array( $backup ) || ! in_array( $backup['mode'] ?? '', array( 'empty', 'curated' ), true ) ) {
				$error = 'No previous selection to restore.';
			} elseif ( 'empty' === $backup['mode'] ) {
				delete_option( 'vfhc_home_atlas_curated_v2' );
				$active = false;
				$notice = 'Cleared the homepage Atlas selection.';
				delete_option( 'vfhc_home_atlas_curated_v2_previous' );
				$backup = false;
			} else {
				$old_active = $active;
				$previous   = $backup['config'] ?? array();
				if ( ! is_array( $previous ) || 2 !== (int) ( $previous['version'] ?? 0 ) ) {
					$error = 'The previous selection is invalid.';
				} else {
					// Validate restored content again; a translation or asset may
					// have been unpublished since the previous selection was live.
					$recheck = vfhc_atlas_v2_validate( $previous['regions'] ?? array(), $previous['heroes'] ?? array() );
					if ( is_wp_error( $recheck ) ) {
						$error = 'Previous selection is no longer eligible: ' . $recheck->get_error_message();
					} else {
						update_option( 'vfhc_home_atlas_curated_v2', $previous, false );
						$active = $previous;
						update_option(
							'vfhc_home_atlas_curated_v2_previous',
							$old_active ? array(
								'mode'   => 'curated',
								'config' => $old_active,
							) : array( 'mode' => 'empty' ),
							false
						);
						$backup = get_option( 'vfhc_home_atlas_curated_v2_previous', false );
						$notice = 'Previous homepage selection restored.';
					}
				}
			}
		}
	}
	// If no draft is saved yet, showing the active selection is non-mutating.
	$view   = $stage ? $stage : ( $active ? $active : array(
		'regions' => array(),
		'heroes'  => array(),
	) );
	$labels = array(
		'north'   => 'Northern Vietnam',
		'central' => 'Central Vietnam',
		'south'   => 'Southern Vietnam',
	);
	echo '<div class="wrap vfhc-curated"><h1>Homepage Atlas</h1>';
	echo '<p class="description">Choose dishes, reorder them, and apply when ready. Save draft if you want to keep a complete selection for later.</p>';
	if ( ! $compatible ) {
		echo '<div class="notice notice-warning inline"><p><strong>Theme update required:</strong> Activate a VietFoodHub Theme with Homepage Atlas Curator support before applying a selection.</p></div>';
	}
	if ( ! $active ) {
		echo '<div class="notice notice-info inline"><p><strong>No live selection yet.</strong> Select published dishes in all three regions, then Apply to show them on the homepage.</p></div>';
	}
	if ( $notice ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
	}
	if ( $error ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}
	echo '<p id="vfhc-curated-sort-help" class="screen-reader-text">Drag a handle to reorder. Keyboard users can use Move up and Move down buttons.</p>';
	echo '<p id="vfhc-curated-sort-status" class="screen-reader-text" role="status" aria-live="polite"></p>';
	echo '<form method="post" class="vfhc-curated-form">';
	wp_nonce_field( 'vfhc_atlas_v2_save' );
	echo '<div class="vfhc-curated-tabs" role="tablist" aria-label="Region">';
	foreach ( $labels as $key => $label ) {
		$amount = count( $view['regions'][ $key ] ?? array() );
		echo '<button type="button" class="vfhc-curated-tab" id="vfh-tab-' . esc_attr( $key ) . '" data-tab="' . esc_attr( $key ) . '" role="tab" aria-controls="vfh-panel-' . esc_attr( $key ) . '" aria-selected="' . ( 'north' === $key ? 'true' : 'false' ) . '">' . esc_html( $label ) . ' <span data-tab-count="' . esc_attr( $key ) . '">' . esc_html( (string) $amount ) . '</span></button>';
	}
	echo '</div><div class="vfhc-curated-grid">';
	foreach ( $labels as $region => $label ) {
		$ids  = isset( $view['regions'][ $region ] ) && is_array( $view['regions'][ $region ] ) ? $view['regions'][ $region ] : array();
		$hero = absint( $view['heroes'][ $region ] ?? 0 );
		echo '<section class="vfhc-curated-region" id="vfh-panel-' . esc_attr( $region ) . '" role="tabpanel" aria-labelledby="vfh-tab-' . esc_attr( $region ) . '" data-region="' . esc_attr( $region ) . '"' . ( 'north' === $region ? '' : ' hidden' ) . '><header><h2>' . esc_html( $label ) . '</h2><span class="vfhc-curated-count">' . count( $ids ) . ' / 8</span></header>';
		// One searchable combobox, not two permanently visible selection panels.
		echo '<div class="vfhc-curated-workspace"><div class="vfhc-curated-search">';
		echo '<label for="vfhc-search-' . esc_attr( $region ) . '">Add dishes</label>';
		echo '<div class="vfhc-curated-dropdown-wrap"><div class="vfhc-curated-query-row">';
		echo '<span class="dashicons dashicons-search" aria-hidden="true"></span>';
		echo '<input type="search" id="vfhc-search-' . esc_attr( $region ) . '" placeholder="Select dishes or type to search…" class="regular-text vfhc-curated-query" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-haspopup="listbox" aria-controls="vfh-results-' . esc_attr( $region ) . '">';
		echo '<button type="button" class="vfhc-curated-open" aria-label="Show available dishes" aria-controls="vfh-results-' . esc_attr( $region ) . '" aria-expanded="false"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>';
		echo '</div><div class="vfhc-curated-popover" hidden>';
		echo '<p class="vfhc-curated-search-status" role="status" aria-live="polite">Choose dishes from your library</p>';
		echo '<div class="vfhc-curated-results" id="vfh-results-' . esc_attr( $region ) . '" role="listbox" aria-multiselectable="true" aria-label="Available dishes"></div>';
		echo '<button class="button vfhc-curated-more" type="button" hidden>Show more dishes</button></div></div></div>';
		echo '<div class="vfhc-curated-selected"><div class="vfhc-curated-panel-heading"><span class="vfhc-curated-panel-label">Selected for homepage</span><span class="vfhc-curated-sort-hint" aria-hidden="true">Drag to reorder · Hero appears first on homepage</span></div><ol class="vfhc-curated-list" aria-label="Selected dishes in ' . esc_attr( $label ) . '">';
		foreach ( $ids as $id ) {
			$dish = vfhc_atlas_v2_dish( $id );
			if ( $dish ) {
				vfhc_atlas_v2_admin_row( $dish, $region, $hero ); } else {
				echo '<li class="notice notice-error inline">Dish #' . esc_html( absint( $id ) ) . ' is unavailable. Re-select an eligible Dish.</li>';
				}
		}
		echo '</ol></div></div></section>';
	}
	echo '</div><div class="vfhc-curated-preview" id="vfhc-curated-preview" hidden aria-live="polite"></div>';
	echo '<div class="vfhc-curated-save"><button type="button" class="button vfhc-curated-preview-button">Preview selection</button>';
	submit_button( 'Save draft', 'secondary', 'vfhc_atlas_v201_save_stage', false );
	echo '<input type="hidden" name="vfhc_atlas_v201_confirm" value="0" class="vfhc-curated-confirm-value">';
	submit_button( 'Apply to homepage', 'primary', 'vfhc_atlas_v201_activate', false );
	echo '<a class="button" target="_blank" rel="noopener noreferrer" href="' . esc_url( home_url( '/' ) ) . '">View live homepage</a></div></form>';
	// The form is never submitted as an Apply action until this dialog is
	// explicitly confirmed. The server also enforces the confirmation value.
	echo '<dialog class="vfhc-curated-apply-dialog" aria-labelledby="vfhc-apply-title" aria-describedby="vfhc-apply-message">';
	echo '<h2 id="vfhc-apply-title">Apply this selection to your homepage?</h2>';
	echo '<p id="vfhc-apply-message">This will replace the dishes currently shown on the homepage. You can restore the previous selection if needed.</p>';
	echo '<div class="vfhc-curated-apply-summary" role="status"></div>';
	echo '<div class="vfhc-curated-dialog-actions"><button type="button" class="button vfhc-curated-apply-cancel">Keep editing</button><button type="button" class="button button-primary vfhc-curated-apply-confirm">Confirm &amp; apply</button></div>';
	echo '</dialog>';
	if ( is_array( $backup ) ) {
		echo '<form method="post" class="vfhc-curated-restore">';
		wp_nonce_field( 'vfhc_atlas_v2_save' );
		submit_button( 'Restore previous live selection', 'secondary', 'vfhc_atlas_v201_restore', false );
		echo '</form>';
	}
	echo '</div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'vfh_dish_page_vfh-home-atlas' !== $hook ) {
			return;
		}
		$plugin_file = dirname( __DIR__ ) . '/vietfoodhub-core.php';
		wp_enqueue_style( 'vfhc-home-atlas', plugins_url( 'assets/admin/home-atlas.css', $plugin_file ), array(), '0.1.11.22' );
		wp_enqueue_script( 'vfhc-home-atlas', plugins_url( 'assets/admin/home-atlas.js', $plugin_file ), array(), '0.1.11.22', true );
		wp_localize_script(
			'vfhc-home-atlas',
			'vfhAtlasCurator',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'vfhc_atlas_v2_search' ),
			)
		);
	}
);
