<?php
/**
 * Uninstall KitFields.
 *
 * Removes only the plugin's own settings and helper options/transients.
 * Content data — post meta, term meta, user meta and global values stored as
 * kitfields_opt_{page}_{field} options — is intentionally kept, so that
 * reinstalling the plugin restores access to everything that was entered.
 *
 * @package KitFields
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Clean up KitFields data for the current site.
 */
function kitfields_uninstall_site() {
	global $wpdb;

	$option_names = array(
		'kitfields_field_groups',
		'kitfields_post_types',
		'kitfields_taxonomies',
		'kitfields_options_pages',
		'kitfields_flush_rewrite',
	);

	foreach ( $option_names as $option_name ) {
		delete_option( $option_name );
	}

	// Global field values, flash messages and draft transients belong to the plugin.
	$like_opt       = $wpdb->esc_like( 'kitfields_opt_' ) . '%';
	$like_transient = $wpdb->esc_like( '_transient_kitfields_' ) . '%';
	$like_timeout   = $wpdb->esc_like( '_transient_timeout_kitfields_' ) . '%';

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$like_opt,
			$like_transient,
			$like_timeout
		)
	);

	wp_cache_flush();
}

if ( is_multisite() ) {
	$kitfields_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $kitfields_sites as $kitfields_site_id ) {
		switch_to_blog( (int) $kitfields_site_id );
		kitfields_uninstall_site();
		restore_current_blog();
	}
} else {
	kitfields_uninstall_site();
}
