<?php
/**
 * Uninstall: keeps all data unless the site owner opted in to deletion. On
 * a multisite network every site is checked, each by its own opt-in.
 *
 * @package DragonPhpCompatibilityChecker
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$dragonphpcompatibilitychecker_cleanup = static function (): void {
	global $wpdb;

	// Only a value that says yes counts: the words false, no and off are truthy strings.
	$opt_in = get_option( 'dragonphpcompatibilitychecker_delete_data_on_uninstall' );
	if ( is_string( $opt_in ) ) {
		$opt_in = strtolower( $opt_in );
	}
	if ( ! in_array( $opt_in, array( true, 1, '1', 'true', 'yes', 'on' ), true ) ) {
		return;
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Uninstall cleanup, explicitly opted in.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'dpcc_findings' ) );

	foreach ( array(
		'dragonphpcompatibilitychecker_scan',
		'dragonphpcompatibilitychecker_index',
		'dragonphpcompatibilitychecker_index_sum',
		'dragonphpcompatibilitychecker_site_php',
		'dragonphpcompatibilitychecker_db_version',
		'dragonphpcompatibilitychecker_version',
		'dragonphpcompatibilitychecker_lock',
		'dragonphpcompatibilitychecker_review_prompt',
		'dragonphpcompatibilitychecker_delete_data_on_uninstall',
	) as $option ) {
		delete_option( $option );
	}

	delete_transient( 'dragonphpcompatibilitychecker_table_checked' );
	delete_transient( 'dragonphpcompatibilitychecker_table_failed' );

	// The settings notice is one transient per user: its value and its timeout rows.
	foreach ( array( '_transient_', '_transient_timeout_' ) as $prefix ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup, explicitly opted in.
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s',
				$wpdb->options,
				$wpdb->esc_like( $prefix . 'dragonphpcompatibilitychecker_settings_notice_' ) . '%'
			)
		);
	}
};

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $dragonphpcompatibilitychecker_site_id ) {
		switch_to_blog( (int) $dragonphpcompatibilitychecker_site_id );
		$dragonphpcompatibilitychecker_cleanup();
		restore_current_blog();
	}
} else {
	$dragonphpcompatibilitychecker_cleanup();
}
