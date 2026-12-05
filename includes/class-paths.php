<?php
/**
 * Plugin directory locations.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The only place the plugin directory constants are read.
 */
final class Paths {
	/**
	 * Plugins directory, normalised, no trailing slash.
	 */
	public static function plugins_root(): string {
		return untrailingslashit( wp_normalize_path( WP_PLUGIN_DIR ) );
	}

	/**
	 * Must-use plugins directory, normalised, no trailing slash.
	 */
	public static function mu_plugins_root(): string {
		return untrailingslashit( wp_normalize_path( WPMU_PLUGIN_DIR ) );
	}
}
