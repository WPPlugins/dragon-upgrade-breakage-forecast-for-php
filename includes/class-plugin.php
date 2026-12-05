<?php
/**
 * Main plugin class.
 *
 * @package DragonPhpCompatibilityChecker
 */

namespace DragonPhpCompatibilityChecker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton that wires the plugin's hooks.
 */
final class Plugin {
	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get or create the instance.
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->init_hooks();
		}
		return self::$instance;
	}

	/**
	 * Register hooks. Runs on plugins_loaded.
	 */
	private function init_hooks(): void {
		Installer::maybe_upgrade();

		if ( is_admin() ) {
			Admin::instance()->init_hooks();
		}

		add_filter( 'site_status_tests', array( __NAMESPACE__ . '\Site_Health', 'register' ) );

		// Outside is_admin(): a scan run from WP-CLI fires scan_finished too.
		( new Review_Prompt() )->init_hooks();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'upgrade-breakage-forecast-for-php', __NAMESPACE__ . '\CLI' );
		}
	}
}
